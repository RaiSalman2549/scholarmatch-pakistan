<?php
declare(strict_types=1);
final class MatchingService {
    private array $weights;
    public function __construct(?array $weights = null) {
        $this->weights=$weights ?? app_config()['weights'];
        $keys=array_keys(app_config()['weights']);
        if (array_diff($keys,array_keys($this->weights)) || array_diff(array_keys($this->weights),$keys) || array_filter($this->weights,fn($weight)=>!is_int($weight) || $weight<0 || $weight>100) || array_sum($this->weights)!==100) throw new InvalidArgumentException('Matching weights must contain the six categories and total 100.');
    }
    public function evaluate(array $s, array $p, ?string $today = null): array {
        $today ??= date('Y-m-d'); $matched=[]; $missing=[]; $failed=[]; $earned=array_fill_keys(array_keys($this->weights),0.0);
        $check=function (?bool $pass, string $label, ?string $category=null) use (&$matched,&$missing,&$failed,&$earned): void {
            if ($pass===null) $missing[]=$label; elseif ($pass) { $matched[]=$label; if ($category) $earned[$category]=1; } else $failed[]=$label;
        };
        $check(($s['record_status'] ?? '')==='active','Active scholarship record');
        $check(empty($s['closing_date']) ? null : $s['closing_date'] >= $today,'Application deadline has not passed');
        if (empty($s['is_verified'])) $missing[]='Current scholarship cycle and criteria need official verification';
        if (!empty($s['institution_provider_id'])) $check(empty($p['institution_provider_id']) ? null : (int)$p['institution_provider_id']===(int)$s['institution_provider_id'],'Admission or enrolment at the named institution');
        if (!empty($p['open_only'])) $check(scholarship_status($s,$today)==='Open','A verified application window is open');
        foreach (['education_levels'=>['education_id','education','Education level'], 'fields'=>['field_id','field','Field of study'], 'domiciles'=>['domicile_id','domicile','Domicile']] as $key=>$v) {
            [$profileKey,$category,$label]=$v; $ids=array_map('intval',array_column($s[$key] ?? [],'id'));
            $check(!$ids ? true : (empty($p[$profileKey]) ? null : in_array((int)$p[$profileKey],$ids,true)), $label . (!$ids ? ': no recorded restriction' : ' meets the requirement'),$category);
        }
        $academic=[];
        if (($s['min_marks'] ?? null)!==null) $academic[]=($p['marks'] ?? null)===null ? null : $p['marks'] >= $s['min_marks'];
        if (($s['min_cgpa'] ?? null)!==null) $academic[]=($p['cgpa'] ?? null)===null || (float)($p['cgpa_scale'] ?? 0)!==(float)$s['cgpa_scale'] ? null : $p['cgpa'] >= $s['min_cgpa'];
        // Marks and CGPA are alternate qualifying measures; never invent a conversion.
        $academicPass=!$academic || in_array(true,$academic,true) ? true : (in_array(null,$academic,true) ? null : false);
        $check($academicPass, !$academic ? 'No recorded academic threshold' : 'Minimum marks or comparable CGPA requirement','academic');
        $check(($s['income_limit'] ?? null)===null ? true : (($p['income'] ?? null)===null ? null : $p['income']<=$s['income_limit']), 'Household income meets the recorded limit','financial');
        foreach (['gender'=>'Gender','institution_type'=>'Institution type'] as $key=>$label) if (($s[$key] ?? 'any')!=='any') $check(empty($p[$key]) ? null : $p[$key]===$s[$key],$label . ' restriction');
        foreach (['disability','orphan','minority'] as $key) if (!empty($s[$key . '_required'])) $check(empty($p[$key]) ? null : $p[$key]==='yes',ucfirst($key) . ' category requirement');
        if (!empty($s['eligible_degree'])) $check(empty($p['degree']) ? null : mb_strtolower(trim($p['degree']))===mb_strtolower(trim($s['eligible_degree'])),'Eligible degree: ' . $s['eligible_degree']);
        if (!empty($s['min_year']) || !empty($s['max_year'])) $check(empty($p['study_year']) ? null : $p['study_year']>=($s['min_year'] ?: 1) && $p['study_year']<=($s['max_year'] ?: 12),'Study year requirement');
        if (empty($p['type_id']) || (int)$p['type_id']===(int)$s['type_id']) { $earned['preference']=1; $matched[]='Scholarship type fits your preference'; }
        $score=0; foreach ($earned as $key=>$value) $score+=$this->weights[$key]*$value;
        $status=$failed ? 'Not Eligible' : ($missing ? 'Potentially Eligible' : 'Eligible');
        return ['scholarship'=>$s,'score'=>(int)round($score),'eligibility'=>$status,'matched'=>$matched,'missing'=>$missing,'failed'=>$failed,
            'explanation'=>$status==='Not Eligible' ? 'One or more mandatory requirements do not match.' : ($missing ? 'Recorded criteria align with your profile, but the listed information must be confirmed before applying.' : 'Your profile satisfies every recorded mandatory requirement. Your preferences determine the ranking.'),
            'breakdown'=>array_map(fn($k)=>['category'=>$k,'earned'=>(int)round($earned[$k]*$this->weights[$k]),'maximum'=>$this->weights[$k]],array_keys($earned))];
    }
    public function match(array $scholarships, array $profile): array {
        $suitable=[]; $excluded=[];
        foreach ($scholarships as $s) { $r=$this->evaluate($s,$profile); if ($r['eligibility']==='Not Eligible') $excluded[]=$r; else $suitable[]=$r; }
        usort($suitable,fn($a,$b)=> (($a['eligibility']==='Eligible' ? 0 : 1)<=>($b['eligibility']==='Eligible' ? 0 : 1)) ?: ($b['score']<=>$a['score']) ?: strcmp($a['scholarship']['closing_date'] ?? '9999',$b['scholarship']['closing_date'] ?? '9999') ?: strcmp($a['scholarship']['name'],$b['scholarship']['name']));
        return ['results'=>$suitable,'excluded'=>$excluded,'total'=>count($suitable)];
    }
}
