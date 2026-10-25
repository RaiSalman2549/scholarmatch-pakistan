<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require dirname(__DIR__) . '/includes/bootstrap.php';
$passed = 0; $failed = 0;
function check(bool $condition, string $name): void {
    global $passed,$failed;
    if ($condition) { $passed++; echo "PASS $name\n"; }
    else { $failed++; echo "FAIL $name\n"; }
}
function rejects(callable $fn, string $name): void {
    try { $fn(); check(false,$name); } catch (InvalidArgumentException|DomainException $e) { check(true,$name); }
}
$fixture = [
    'id'=>1001,'name'=>'Fictional QA Scholarship','record_status'=>'active','is_verified'=>1,
    'opening_date'=>'2026-01-01','closing_date'=>'2026-12-31','min_marks'=>70,'min_cgpa'=>null,'cgpa_scale'=>null,
    'income_limit'=>50000,'gender'=>'female','institution_type'=>'public','type_id'=>1,
    'education_levels'=>[['id'=>1]],'fields'=>[['id'=>1]],'domiciles'=>[['id'=>1]],
    'disability_required'=>0,'orphan_required'=>0,'minority_required'=>0,'eligible_degree'=>'','min_year'=>null,'max_year'=>null
];
$engine = new MatchingService();
$profiles = require __DIR__ . '/profiles.php';
foreach ($profiles as [$name,$profile,$overrides,$eligibility,$score]) {
    $result = $engine->evaluate(array_replace($fixture,$overrides),$profile,'2026-10-17');
    check($result['eligibility']===$eligibility && $result['score']===$score, "$name: $eligibility / $score");
}
$base=$profiles[0][1];
check($engine->evaluate($fixture,$base,'2027-01-01')['eligibility']==='Not Eligible','Expired deadline rejects');
check($engine->evaluate(array_replace($fixture,['record_status'=>'archived']),$base,'2026-10-17')['eligibility']==='Not Eligible','Archived record rejects');
check($engine->evaluate(array_replace($fixture,['closing_date'=>null]),$base,'2026-10-17')['eligibility']==='Potentially Eligible','Unknown deadline needs confirmation');
check($engine->evaluate(array_replace($fixture,['min_cgpa'=>3,'cgpa_scale'=>4]),array_replace($base,['marks'=>60,'cgpa'=>3.4,'cgpa_scale'=>4]),'2026-10-17')['eligibility']==='Eligible','Alternative comparable CGPA can qualify');
check(scholarship_status($fixture,'2026-01-01')==='Open','Opening boundary inclusive');
check(scholarship_status($fixture,'2026-12-31')==='Open','Closing boundary inclusive');
check(scholarship_status($fixture,'2025-12-31')==='Upcoming','Future window upcoming');
check(scholarship_status($fixture,'2027-01-01')==='Closed','Past window closed');
check(scholarship_status(array_replace($fixture,['is_verified'=>0]),'2026-10-17')==='Dates unconfirmed','Unverified window never advertised open');
check(days_left(date('Y-m-d'))===0,'Today countdown is zero');
rejects(fn()=>new MatchingService(['academic'=>100]),'Weight categories validated');
rejects(fn()=>new MatchingService(array_replace(app_config()['weights'],['academic'=>26])),'Weights must sum to 100');
rejects(fn()=>ProfileValidator::validate(['marks'=>101]),'Percentage over 100 rejected');
rejects(fn()=>ProfileValidator::validate(['study_year'=>1.5]),'Fractional study year rejected');
rejects(fn()=>ProfileValidator::validate(['cgpa'=>4.2,'cgpa_scale'=>4]),'CGPA over scale rejected');
rejects(fn()=>ProfileValidator::validate(['income'=>-1]),'Negative income rejected');
rejects(fn()=>ProfileValidator::validate(['education_id'=>[1]]),'Array input rejected');
rejects(fn()=>ProfileValidator::validate(['gender'=>'unknown-value']),'Invalid enum rejected');
rejects(fn()=>ProfileValidator::validate(['open_only'=>['1']]),'Malformed checkbox rejected');
rejects(fn()=>ProfileValidator::validate(['marks'=>'1e999']),'Non-finite number rejected');
check(ProfileValidator::validate([])['marks']===null,'Optional missing data preserved as unknown');
check(e('<script>"x"</script>')==='&lt;script&gt;&quot;x&quot;&lt;/script&gt;','HTML and attribute escaping');
check(!safe_url('javascript:alert(1)') && !safe_url('data:text/html,attack'),'Unsafe URL schemes rejected');
check(safe_url('https://www.hec.gov.pk'),'HTTPS source accepted');
$_SESSION=[]; $token=csrf_token(); check(strlen($token)===64,'CSRF token generated');
check_csrf(['csrf'=>$token]); check(true,'Correct CSRF accepted');
rejects(fn()=>check_csrf(['csrf'=>'bad']),'Wrong CSRF rejected');
rejects(fn()=>check_csrf(['csrf'=>['bad']]),'Array CSRF rejected');
check(password_input(['password'=>'  secure password  '],'password')==='  secure password  ','Passwords preserve whitespace');
$temporary = tempnam(sys_get_temp_dir(),'smqa');
try {
    file_put_contents($temporary, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    check(UploadService::validate($temporary,'logo.png',filesize($temporary))==='png','Real PNG accepted');
    rejects(fn()=>UploadService::validate($temporary,'logo.php',filesize($temporary)),'Executable extension rejected');
    rejects(fn()=>UploadService::validate($temporary,'logo.png',3000000),'Oversized upload rejected');
    file_put_contents($temporary,'<?php echo "not an image";');
    rejects(fn()=>UploadService::validate($temporary,'logo.png',filesize($temporary)),'Fake image MIME rejected');
} finally { unlink($temporary); }
echo "\n$passed passed, $failed failed.\n"; exit($failed ? 1 : 0);
