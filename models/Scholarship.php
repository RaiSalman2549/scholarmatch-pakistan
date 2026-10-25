<?php
declare(strict_types=1);
final class Scholarship {
    private const JOINS = ' FROM scholarships s JOIN providers p ON p.id=s.provider_id JOIN scholarship_types t ON t.id=s.type_id ';
    private const SELECT = 'SELECT s.*,p.name provider_name,p.logo provider_logo,t.name type_name';
    public static function lookups(): array {
        $out=[];
        foreach (['providers','scholarship_types','education_levels','fields_of_study','domiciles','required_documents'] as $table) $out[$table]=db()->query("SELECT * FROM $table ORDER BY name")->fetchAll();
        return $out;
    }
    public static function find(int $id, bool $admin = false): ?array {
        $q=db()->prepare(self::SELECT . self::JOINS . 'WHERE s.id=?' . ($admin ? '' : " AND s.record_status='active'")); $q->execute([$id]); $s=$q->fetch(); return $s ? self::hydrate($s) : null;
    }
    public static function hydrate(array $s): array {
        foreach (['fields'=>['scholarship_fields','fields_of_study','field_id'], 'domiciles'=>['scholarship_domiciles','domiciles','domicile_id'], 'education_levels'=>['scholarship_education_levels','education_levels','education_level_id'], 'documents'=>['scholarship_documents','required_documents','document_id']] as $key=>$map) {
            [$pivot,$table,$fk]=$map; $q=db()->prepare("SELECT x.id,x.name FROM $table x JOIN $pivot j ON j.$fk=x.id WHERE j.scholarship_id=? ORDER BY x.name"); $q->execute([$s['id']]); $s[$key]=$q->fetchAll();
        }
        $s['status']=scholarship_status($s); $s['remaining_days']=days_left($s['closing_date']); return $s;
    }
    public static function search(array $filters = [], bool $admin = false): array {
        $where=[]; $params=[];
        if (!$admin) $where[]="s.record_status='active'";
        elseif (in_array($filters['record_status'] ?? '', ['active','archived'], true)) { $where[]='s.record_status=?'; $params[]=$filters['record_status']; }
        $keyword=scalar_input($filters,'q');
        if ($keyword !== '') { $where[]='(s.name LIKE ? OR p.name LIKE ? OR s.short_description LIKE ?)'; $v='%' . mb_substr($keyword,0,120) . '%'; array_push($params,$v,$v,$v); }
        foreach (['provider'=>'provider_id','type'=>'type_id','gender'=>'gender','institution'=>'institution_type'] as $key=>$col) {
            $v=scalar_input($filters,$key); if ($v !== '') { $where[]="(s.$col=?" . (in_array($key,['gender','institution']) ? " OR s.$col='any'" : '') . ')'; $params[]=$v; }
        }
        foreach (['field'=>['scholarship_fields','field_id'], 'domicile'=>['scholarship_domiciles','domicile_id'], 'education'=>['scholarship_education_levels','education_level_id']] as $key=>$map) {
            $v=scalar_input($filters,$key); if ($v !== '') { [$table,$fk]=$map; $where[]="(NOT EXISTS (SELECT 1 FROM $table j WHERE j.scholarship_id=s.id) OR EXISTS (SELECT 1 FROM $table j WHERE j.scholarship_id=s.id AND j.$fk=?))"; $params[]=$v; }
        }
        $status=scalar_input($filters,'status');
        $where[]=match($status) {
            'open'=>"s.is_verified=1 AND s.opening_date<=CURDATE() AND s.closing_date>=CURDATE()",
            'upcoming'=>"s.opening_date>CURDATE() AND (s.closing_date IS NULL OR s.closing_date>=CURDATE())",
            'closed'=>"s.closing_date<CURDATE()",
            'unconfirmed'=>"(s.is_verified=0 OR s.opening_date IS NULL OR s.closing_date IS NULL) AND (s.opening_date IS NULL OR s.opening_date<=CURDATE()) AND (s.closing_date IS NULL OR s.closing_date>=CURDATE())",
            default=>'1=1'
        };
        if (!empty($filters['featured'])) $where[]='s.featured=1';
        if (isset($filters['ids'])) {
            $ids=array_slice(array_values(array_filter(array_map('intval', explode(',',scalar_input($filters,'ids'))),fn($n)=>$n>0)),0,100);
            if (!$ids) $where[]='1=0'; else { $where[]='s.id IN (' . implode(',',array_fill(0,count($ids),'?')) . ')'; array_push($params,...$ids); }
        }
        $sql=self::JOINS . ' WHERE ' . implode(' AND ',$where);
        $q=db()->prepare('SELECT COUNT(*)' . $sql); $q->execute($params); $total=(int)$q->fetchColumn();
        $size=max(1,min(100,(int)($filters['per_page'] ?? 9))); $pages=max(1,(int)ceil($total/$size)); $page=max(1,min($pages,(int)($filters['p'] ?? 1))); $offset=($page-1)*$size;
        $sort=match($filters['sort'] ?? '') {'name'=>'s.name ASC','verified'=>'s.last_verified_date DESC,s.id DESC','newest'=>'s.created_at DESC,s.id DESC',default=>'s.closing_date IS NULL,s.closing_date ASC,s.name ASC'};
        $q=db()->prepare(self::SELECT . $sql . " ORDER BY $sort LIMIT $size OFFSET $offset"); $q->execute($params);
        return ['items'=>array_map([self::class,'hydrate'],$q->fetchAll()),'total'=>$total,'page'=>$page,'pages'=>$pages];
    }
    public static function allActive(): array {
        return array_map([self::class,'hydrate'],db()->query(self::SELECT . self::JOINS . " WHERE s.record_status='active'")->fetchAll());
    }
    public static function calendar(array $filters, string $monthStart, string $monthEnd): array {
        $where=["s.record_status='active'",'s.closing_date IS NOT NULL','(s.closing_date BETWEEN ? AND ? OR s.closing_date>=CURDATE())'];
        $params=[$monthStart,$monthEnd];
        foreach (['provider'=>'provider_id','type'=>'type_id'] as $key=>$column) {
            $value=scalar_input($filters,$key);
            if ($value!=='') { $where[]="s.$column=?"; $params[]=$value; }
        }
        $query=db()->prepare('SELECT s.id,s.name,s.opening_date,s.closing_date,s.record_status,s.is_verified,p.name provider_name' . self::JOINS . ' WHERE ' . implode(' AND ',$where) . ' ORDER BY s.closing_date,s.name');
        $query->execute($params);
        return array_map(function(array $record): array {
            $record['status']=scholarship_status($record);
            $record['remaining_days']=days_left($record['closing_date']);
            return $record;
        },$query->fetchAll());
    }
}
