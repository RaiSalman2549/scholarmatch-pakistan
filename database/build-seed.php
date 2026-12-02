<?php
declare(strict_types=1);
// Reproducible SQL generator. Never connects to the database or changes existing data.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$providers=[
 1 => ['Higher Education Commission','https://www.hec.gov.pk'],
 2 => ['Pakistan Bait-ul-Mal','https://pbm.gov.pk'],
 5 => ['Lahore University of Management Sciences','https://lums.edu.pk'],
 6 => ['National University of Sciences and Technology','https://nust.edu.pk'],
 12 => ['Government of Punjab','https://punjab.gov.pk'],
 13 => ['Balochistan Education Endowment Fund','https://beef.org.pk'],
];
// name, provider, type, official source, supported summary, benefits, institution restriction
$records=[
 3 => ['HEC Undergraduate Scholarships for Gilgit-Baltistan',1,3,'https://www.hec.gov.pk/english/scholarshipsgrants/USP-GB/Pages/Eligibility-Criteria.aspx','Support for students from Gilgit-Baltistan pursuing four-year BS study in Pakistan. Confirm domicile, admission, institution and test requirements for the relevant intake.','Undergraduate support subject to the current award conditions.',null],
 5 => ['Pakistan Bait-ul-Mal Education Assistance',2,1,'https://pbm.gov.pk/Project-Scholarships.html','Education assistance for deserving students in public-sector institutions. Private, self-finance and recipients of other government assistance are excluded by the official form.','Educational assistance assessed by Pakistan Bait-ul-Mal.',null],
 9 => ['LUMS National Outreach Programme Scholarship',5,1,'https://nop.lums.edu.pk/faqs-nop','A pathway for talented students with financial constraints to LUMS undergraduate admission and support. Coaching participation does not guarantee admission or an award.','Tuition and related living or academic support for qualifying NOP scholars.',5],
 11 => ['NUST Need Based Financial Aid',6,1,'https://nust.edu.pk/admissions/scholarships/need-based-financial-aid/','Support for financially challenged students admitted to NUST on merit. Assessment considers income, assets, dependants and expenses.','Scholarship and interest-free financing options under NUST policy.',6],
 19 => ['Chief Minister Honhaar Scholarship Programme',12,3,'https://punjab.gov.pk/node/6433','Undergraduate tuition support for selected disciplines and participating institutions. Rules vary by phase and cohort; older cohort criteria must not be treated as a new call.','Tuition support under the applicable Honhaar phase and cohort.',null],
 20 => ['BEEF Partially Funded Annual Scholarship — BS',13,3,'https://beef.org.pk/partially-funded-annual-scholarship-schemes-within-balochistan/','Support for BS and professional programmes within Balochistan, based on institutional merit lists and annual policy. Special quotas are separate schemes.','Partial financial assistance under the annual BEEF scheme.',null],
];
function sql_value(mixed $v): string { return $v===null ? 'NULL' : "'" . str_replace(["\\","'"],["\\\\","''"],(string)$v) . "'"; }
function insert_sql(string $table,array $row): string { return 'INSERT INTO ' . $table . ' (' . implode(',',array_keys($row)) . ') VALUES (' . implode(',',array_map('sql_value',array_values($row))) . ");\n"; }
$sql="-- Official programme catalogue. No currently open cycle is asserted. Import once after schema.sql.\nUSE scholarmatch_pakistan;\nSTART TRANSACTION;\n";
foreach ($providers as $i=>$p) $sql.=insert_sql('providers',['id'=>$i,'name'=>$p[0],'website'=>$p[1]]);
foreach (['scholarship_types'=>['Need-based','Merit-based','Government-funded','University-funded','Private organisation','Interest-free loan'], 'education_levels'=>['Undergraduate','Associate degree','Postgraduate'], 'fields_of_study'=>['Computer Science & IT','Engineering','Business & Economics','Medicine & Health','Natural Sciences','Social Sciences','Arts & Humanities','Education','Agriculture'], 'domiciles'=>['Punjab','Sindh','Khyber Pakhtunkhwa','Balochistan','Gilgit-Baltistan','Azad Jammu & Kashmir','Islamabad Capital Territory'], 'required_documents'=>['Academic transcript','Enrolment or admission letter','Income evidence','Domicile certificate','Provider application form','Fee statement','Disability certificate','Orphan status evidence']] as $table=>$values) foreach ($values as $i=>$name) $sql.=insert_sql($table,['id'=>$i+1,'name'=>$name]);
foreach ($records as $i=>$r) {
    [$name,$provider,$type,$source,$summary,$benefits,$institution]=$r; $id=$i;
    $sql.=insert_sql('scholarships',['id'=>$id,'name'=>$name,'provider_id'=>$provider,'type_id'=>$type,'short_description'=>$summary,'description'=>$summary . ' This catalogue entry documents the programme. It is not an announcement of a current intake. Review the official source and contact the provider before preparing an application.','benefits'=>$benefits,'procedure_text'=>'Open the official source. Confirm that a current intake exists and review the complete eligibility and document checklist. Follow the provider or university financial-aid office instructions. ScholarMatch does not accept applications.','instructions'=>'Verification Required: dates, numerical thresholds, documents and full selection conditions must be confirmed for the current intake. Do not send fees or identity documents to unofficial contacts.','source_url'=>$source,'featured'=>in_array($id,[9,11,19]) ? 1 : 0,'is_verified'=>0,'source_checked_date'=>'2026-10-13','last_verified_date'=>null,'verification_note'=>'Official programme source reviewed 13 October 2026. Current intake and complete criteria are not verified.','institution_provider_id'=>$institution,'gender'=>'any','institution_type'=>in_array($id,[3,5]) ? 'public' : 'any','min_year'=>null]);
    $sql.=insert_sql('scholarship_education_levels',['scholarship_id'=>$id,'education_level_id'=>1]);
    if ($id===3) $sql.=insert_sql('scholarship_domiciles',['scholarship_id'=>$id,'domicile_id'=>5]);
}
$sql.=insert_sql('system_settings',['setting_key'=>'ai_enabled','value'=>'0']);
$sql.="COMMIT;\n";
file_put_contents(__DIR__ . '/seed.sql',$sql);
echo 'Generated ' . count($records) . " programme records.\n";
