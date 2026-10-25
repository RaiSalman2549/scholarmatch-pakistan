<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require dirname(__DIR__) . '/includes/bootstrap.php';
if (!str_ends_with(app_config()['db']['name'],'_test')) { fwrite(STDERR,"A dedicated *_test database is required.\n"); exit(1); }
$email='browser-qa@example.test';
$name='FICTIONAL QA — Open undergraduate scholarship';
if (($argv[1] ?? '')==='cleanup') {
    $q=db()->prepare('SELECT id FROM admin_users WHERE email=?'); $q->execute([$email]); $admin=$q->fetchColumn();
    if ($admin) db()->prepare('DELETE FROM admin_activity_logs WHERE admin_id=?')->execute([$admin]);
    db()->prepare('DELETE FROM scholarships WHERE name=?')->execute([$name]);
    db()->prepare('DELETE FROM admin_users WHERE email=?')->execute([$email]);
    @unlink(__DIR__.'/output/ui-account.json'); echo "Removed only the browser QA fixtures.\n"; exit;
}
$q=db()->prepare('SELECT COUNT(*) FROM admin_users WHERE email=?'); $q->execute([$email]);
if ($q->fetchColumn()) { fwrite(STDERR,"Fixture exists. Clean it up first or use its local output file.\n"); exit(1); }
$password=bin2hex(random_bytes(16));
db()->prepare('INSERT INTO admin_users (email,password_hash) VALUES (?,?)')->execute([$email,password_hash($password,PASSWORD_DEFAULT)]);
$_SESSION['admin_id']=(int)db()->lastInsertId();
$id=ScholarshipService::save([
    'name'=>$name,'provider_id'=>1,'type_id'=>1,'short_description'=>'Fictional isolated QA data. Not an actual scholarship call.',
    'description'=>'A disposable programme for testing calendar, dashboard and eligibility workflows in the test database only.',
    'benefits'=>'Fictional tuition assistance','procedure_text'=>'Do not apply. This is a test fixture.',
    'source_url'=>'https://www.hec.gov.pk','education_levels'=>[1],'fields'=>[1],'domiciles'=>[1],
    'documents'=>[1,2,3],'min_marks'=>70,'income_limit'=>50000,'institution_type'=>'public',
    'opening_date'=>date('Y-m-d',strtotime('-3 days')),'closing_date'=>date('Y-m-d',strtotime('+6 days')),
    'last_verified_date'=>date('Y-m-d'),'is_verified'=>1,'featured'=>1,'verification_note'=>'FICTIONAL QA RECORD. Not an official application window.'
]);
if (!is_dir(__DIR__.'/output')) mkdir(__DIR__.'/output',0700,true);
file_put_contents(__DIR__.'/output/ui-account.json',json_encode(['email'=>$email,'password'=>$password,'scholarship_id'=>$id]));
echo "Created isolated browser QA fixture. Credentials are in ignored tests/output/ui-account.json.\n";
