<?php
declare(strict_types=1);
// Fictional fixtures only. Never import these requirements into the public catalogue.
$base = ['education_id'=>1,'field_id'=>1,'domicile_id'=>1,'province_id'=>1,'study_year'=>2,'marks'=>80,'cgpa'=>null,'cgpa_scale'=>null,'income'=>30000,'gender'=>'female','institution_type'=>'public','disability'=>'no','orphan'=>'no','minority'=>'no','degree'=>'BS Computer Science','type_id'=>1,'institution_provider_id'=>null,'open_only'=>false];
return [
    ['Complete eligible profile', $base, [], 'Eligible', 100],
    ['Academic threshold failed', array_replace($base,['marks'=>55]), [], 'Not Eligible', 75],
    ['Income over ceiling', array_replace($base,['income'=>80000]), [], 'Not Eligible', 80],
    ['Domicile mismatch', array_replace($base,['domicile_id'=>2]), [], 'Not Eligible', 85],
    ['Education mismatch', array_replace($base,['education_id'=>3]), [], 'Not Eligible', 90],
    ['Field mismatch', array_replace($base,['field_id'=>2]), [], 'Not Eligible', 80],
    ['Missing academic record', array_replace($base,['marks'=>null]), [], 'Potentially Eligible', 75],
    ['Missing income', array_replace($base,['income'=>null]), [], 'Potentially Eligible', 80],
    ['Different type preference', array_replace($base,['type_id'=>2]), [], 'Eligible', 90],
    ['Gender restriction mismatch', array_replace($base,['gender'=>'male']), [], 'Not Eligible', 100],
    ['CGPA scale incomparable', array_replace($base,['marks'=>null,'cgpa'=>4.2,'cgpa_scale'=>5]), ['min_marks'=>null,'min_cgpa'=>3,'cgpa_scale'=>4], 'Potentially Eligible', 75],
    ['Compatible CGPA succeeds', array_replace($base,['marks'=>null,'cgpa'=>3.5,'cgpa_scale'=>4]), ['min_marks'=>null,'min_cgpa'=>3,'cgpa_scale'=>4], 'Eligible', 100],
    ['Required disability absent', $base, ['disability_required'=>1], 'Not Eligible', 100],
    ['Unknown orphan status', array_replace($base,['orphan'=>'']), ['orphan_required'=>1], 'Potentially Eligible', 100],
    ['Unverified programme', $base, ['is_verified'=>0], 'Potentially Eligible', 100],
    ['Private institution rejected', array_replace($base,['institution_type'=>'private']), [], 'Not Eligible', 100],
    ['Named institution missing', $base, ['institution_provider_id'=>5], 'Potentially Eligible', 100],
    ['Study year restriction', array_replace($base,['study_year'=>1]), ['min_year'=>2], 'Not Eligible', 100],
    ['Different degree', array_replace($base,['degree'=>'BBA']), ['eligible_degree'=>'BS Computer Science'], 'Not Eligible', 100],
    ['Unverified open-only rejected', array_replace($base,['open_only'=>true]), ['is_verified'=>0], 'Not Eligible', 100],
];
