<?php
declare(strict_types=1);
final class ScholarshipService {
    public static function save(array $d, ?array $upload = null): int {
        $id=(int)($d['id'] ?? 0); $previous=$id ? Scholarship::find($id,true) : null;
        if ($id && !$previous) throw new InvalidArgumentException('Scholarship not found.');
        $v=[];
        foreach (['name'=>200,'short_description'=>500,'description'=>15000,'benefits'=>5000,'procedure_text'=>8000,'instructions'=>5000,'source_url'=>1000,'application_url'=>1000,'contact_info'=>500,'eligible_degree'=>200,'verification_note'=>500] as $key=>$max) {
            $v[$key]=scalar_input($d,$key); if (mb_strlen($v[$key])>$max) throw new InvalidArgumentException(ucfirst(str_replace('_',' ',$key)) . ' is too long.');
        }
        foreach (['name','short_description','description','benefits','procedure_text','source_url'] as $key) if ($v[$key]==='') throw new InvalidArgumentException('Complete ' . str_replace('_',' ',$key) . '.');
        foreach (['source_url','application_url'] as $key) if ($v[$key]!=='' && !safe_url($v[$key])) throw new InvalidArgumentException('Use a valid HTTP or HTTPS URL.');
        $lookups=Scholarship::lookups();
        $v['institution_provider_id']=scalar_input($d,'institution_provider_id')==='' ? null : (int)scalar_input($d,'institution_provider_id');
        if ($v['institution_provider_id']!==null && !in_array($v['institution_provider_id'],array_map('intval',array_column($lookups['providers'],'id')),true)) throw new InvalidArgumentException('Select a valid required institution.');
        foreach (['provider_id'=>'providers','type_id'=>'scholarship_types'] as $key=>$table) { $v[$key]=(int)scalar_input($d,$key); if (!in_array($v[$key],array_map('intval',array_column($lookups[$table],'id')),true)) throw new InvalidArgumentException('Choose a valid ' . str_replace('_id','',$key) . '.'); }
        foreach (['min_marks'=>100,'min_cgpa'=>10,'cgpa_scale'=>10,'income_limit'=>100000000,'min_year'=>12,'max_year'=>12] as $key=>$max) {
            $s=scalar_input($d,$key); $v[$key]=$s==='' ? null : (float)$s;
            if ($s!=='' && (!is_numeric($s) || !is_finite($v[$key]) || $v[$key]<0 || $v[$key]>$max || (in_array($key,['min_year','max_year'],true) && ($v[$key]<1 || floor($v[$key])!==$v[$key])))) throw new InvalidArgumentException('Invalid ' . str_replace('_',' ',$key) . '.');
        }
        if ($v['min_cgpa']!==null && ($v['cgpa_scale']===null || $v['cgpa_scale']<1 || $v['min_cgpa']>$v['cgpa_scale'])) throw new InvalidArgumentException('Set a valid CGPA scale.');
        if ($v['max_year']!==null && $v['min_year']!==null && $v['max_year']<$v['min_year']) throw new InvalidArgumentException('Maximum study year must follow minimum year.');
        foreach (['opening_date','closing_date','last_verified_date'] as $key) {
            $raw=scalar_input($d,$key); $date=DateTimeImmutable::createFromFormat('!Y-m-d',$raw);
            if ($raw!=='' && (!$date || $date->format('Y-m-d')!==$raw)) throw new InvalidArgumentException('Enter a valid date.'); $v[$key]=$raw ?: null;
        }
        if ($v['opening_date'] && $v['closing_date'] && $v['closing_date']<$v['opening_date']) throw new InvalidArgumentException('Closing date must follow the opening date.');
        if ($v['last_verified_date'] && $v['last_verified_date']>date('Y-m-d')) throw new InvalidArgumentException('Verification date cannot be in the future.');
        foreach (['gender'=>['any','female','male','other'],'institution_type'=>['any','public','private'],'record_status'=>['active','archived']] as $key=>$values) { $v[$key]=scalar_input($d,$key,$values[0]); if (!in_array($v[$key],$values,true)) throw new InvalidArgumentException('Invalid ' . $key); }
        foreach (['disability_required','orphan_required','minority_required','featured','is_verified'] as $key) $v[$key]=empty($d[$key]) ? 0 : 1;
        if ($v['is_verified'] && (!$v['last_verified_date'] || !$v['opening_date'] || !$v['closing_date'])) throw new InvalidArgumentException('A verified cycle needs opening, closing and verification dates.');
        $relations=['fields'=>['scholarship_fields','field_id','fields_of_study'],'domiciles'=>['scholarship_domiciles','domicile_id','domiciles'],'education_levels'=>['scholarship_education_levels','education_level_id','education_levels'],'documents'=>['scholarship_documents','document_id','required_documents']];
        $sets=[];
        foreach ($relations as $key=>$map) {
            if (!is_array($d[$key] ?? [])) throw new InvalidArgumentException('Invalid eligibility selection.');
            foreach ($d[$key] ?? [] as $selected) if (!is_scalar($selected) || !ctype_digit((string)$selected)) throw new InvalidArgumentException('Invalid eligibility selection.');
            $sets[$key]=array_unique(array_map('intval',$d[$key] ?? []));
            if (array_diff($sets[$key],array_map('intval',array_column($lookups[$map[2]],'id')))) throw new InvalidArgumentException('Unknown eligibility option.');
        }
        $newLogo=$upload ? UploadService::store($upload) : null; $v['logo']=$newLogo ?? ($previous['logo'] ?? null);
        $pdo=db(); $pdo->beginTransaction();
        try {
            if ($id) { $q=$pdo->prepare('UPDATE scholarships SET ' . implode(',',array_map(fn($k)=>"$k=?",array_keys($v))) . ' WHERE id=?'); $q->execute([...array_values($v),$id]); }
            else { $q=$pdo->prepare('INSERT INTO scholarships (' . implode(',',array_keys($v)) . ') VALUES (' . implode(',',array_fill(0,count($v),'?')) . ')'); $q->execute(array_values($v)); $id=(int)$pdo->lastInsertId(); }
            foreach ($relations as $key=>$map) { [$table,$fk]=$map; $pdo->prepare("DELETE FROM $table WHERE scholarship_id=?")->execute([$id]); $q=$pdo->prepare("INSERT INTO $table (scholarship_id,$fk) VALUES (?,?)"); foreach ($sets[$key] as $value) $q->execute([$id,$value]); }
            activity($previous ? 'Edited scholarship' : 'Created scholarship',$id); $pdo->commit();
        } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); if ($newLogo) @unlink(ROOT . '/public/' . $newLogo); throw $ex; }
        return $id;
    }
}
