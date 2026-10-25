<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
require dirname(__DIR__).'/includes/bootstrap.php';
$failures=[]; $checked=[]; $assets=[]; $passed=0;
function fetch_audit(string $address): array {
    $handle=curl_init($address);
    curl_setopt_array($handle,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>15,CURLOPT_HEADER=>true,CURLOPT_ENCODING=>'gzip']);
    $raw=curl_exec($handle);
    if ($raw===false) throw new RuntimeException(curl_error($handle));
    $code=curl_getinfo($handle,CURLINFO_HTTP_CODE); $size=curl_getinfo($handle,CURLINFO_HEADER_SIZE); curl_close($handle);
    return [$code,substr($raw,$size),substr($raw,0,$size)];
}
$queue=[page_url('home')];
$calendarMonths=[date('Y-m'),date('Y-m',strtotime('first day of last month')),date('Y-m',strtotime('first day of next month'))];
try {
    while ($queue) {
        $address=array_shift($queue);
        if (isset($checked[$address])) continue;
        $checked[$address]=true;
        [$status,$html]=fetch_audit($address);
        if ($status!==200) { $failures[]="$status $address"; continue; }
        $passed++;
        $document=new DOMDocument(); @$document->loadHTML($html);
        foreach ($document->getElementsByTagName('a') as $link) {
            $href=$link->getAttribute('href');
            parse_str((string)parse_url($href,PHP_URL_QUERY),$parameters);
            // Month navigation is intentionally unbounded; sample the adjacent months.
            if (($parameters['page'] ?? '')==='deadlines' && isset($parameters['month']) && !in_array($parameters['month'],$calendarMonths,true)) continue;
            if (str_starts_with($href,url('index.php?')) && !str_contains($href,'page=admin') && !str_contains($href,'#') && !isset($checked[$href])) $queue[]=$href;
        }
        foreach (['script'=>'src','link'=>'href','img'=>'src'] as $tag=>$attribute) foreach ($document->getElementsByTagName($tag) as $node) {
            $href=$node->getAttribute($attribute);
            if (str_starts_with($href,url('assets/'))) $assets[$href]=true;
        }
        if (count($checked)>150) throw new RuntimeException('Unexpected navigation loop; audit stopped.');
    }
    foreach (['assets/vendor/fonts/bootstrap-icons.woff2','assets/vendor/fonts/bootstrap-icons.woff','assets/vendor/chart.umd.min.js','sitemap.php','robots.txt'] as $asset) $assets[url($asset)]=true;
    foreach (array_keys($assets) as $address) {
        [$status,$body]=fetch_audit($address);
        if ($status!==200 || strlen($body)<10) $failures[]="Missing/empty asset: $address"; else $passed++;
    }
    foreach (['.env','.env.example','.htaccess','../config/app.php','../database/seed.sql','../storage/php-error.log','../bin/admin.php','missing-page-for-qa'] as $path) {
        [$status,$body]=fetch_audit(url($path));
        if (!in_array($status,[403,404],true)) $failures[]="Sensitive/missing path returned $status: $path"; else $passed++;
    }
    [$status,$body,$headers]=fetch_audit(asset_url('assets/style.css'));
    if (!str_contains(strtolower($headers),'content-encoding: gzip')) $failures[]='Apache CSS compression missing'; else $passed++;
    echo count($checked).' public navigation URLs and '.count($assets)." local assets checked.\n";
} catch (Throwable $exception) { $failures[]=$exception->getMessage(); }
foreach ($failures as $failure) echo "FAIL $failure\n";
echo "$passed passed, ".count($failures)." failed.\n";
exit($failures?1:0);
