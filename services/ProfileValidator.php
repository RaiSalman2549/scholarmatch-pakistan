<?php
declare(strict_types=1);
final class ProfileValidator {
    public static function validate(array $d): array {
        $out=[];
        foreach (['education_id','field_id','domicile_id','province_id','institution_provider_id','study_year','marks','cgpa','cgpa_scale','income','type_id'] as $key) {
            $v=scalar_input($d,$key); if ($v === '') { $out[$key]=null; continue; }
            if (!is_numeric($v)) throw new InvalidArgumentException('Please enter a valid ' . str_replace('_',' ',$key) . '.');
            $num=(float)$v;
            $max=match($key) {'marks'=>100,'cgpa','cgpa_scale'=>10,'study_year'=>12,'income'=>100000000,default=>100000};
            if (!is_finite($num) || $num<0 || $num>$max || ((str_ends_with($key,'_id') || $key==='study_year') && ($num<1 || floor($num)!==$num))) throw new InvalidArgumentException('Value out of range: ' . str_replace('_',' ',$key));
            $out[$key]=$num;
        }
        if ($out['cgpa'] !== null && ($out['cgpa_scale'] === null || $out['cgpa_scale']<1 || $out['cgpa']>$out['cgpa_scale'])) throw new InvalidArgumentException('Enter a valid CGPA scale at least as large as your CGPA.');
        foreach (['gender'=>['','female','male','other'], 'institution_type'=>['','public','private'], 'disability'=>['','yes','no'], 'orphan'=>['','yes','no'], 'minority'=>['','yes','no']] as $key=>$values) {
            $out[$key]=scalar_input($d,$key); if (!in_array($out[$key],$values,true)) throw new InvalidArgumentException('Invalid ' . $key . '.');
        }
        foreach (['degree','preferred_location','preferred_benefits'] as $key) { $out[$key]=scalar_input($d,$key); if (mb_strlen($out[$key])>150) throw new InvalidArgumentException('Please shorten ' . str_replace('_',' ',$key) . '.'); }
        $open=scalar_input($d,'open_only');
        if (!in_array($open,['','0','1'],true)) throw new InvalidArgumentException('Invalid open-only preference.');
        $out['open_only']=$open==='1';
        return $out;
    }
}
