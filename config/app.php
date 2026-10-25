<?php
declare(strict_types=1);
$root = dirname(__DIR__);
if (is_file($root . '/.env')) {
    foreach (file($root . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        if (preg_match('/^[A-Z_]+$/', $key) && getenv($key) === false) putenv($key . '=' . trim($value, " \t\"'"));
    }
}
return [
    'env' => getenv('APP_ENV') ?: 'production',
    'url' => rtrim(getenv('APP_URL') ?: 'http://localhost/scholarmatch-pakistan/public', '/'),
    'timezone' => getenv('APP_TIMEZONE') ?: 'Asia/Karachi',
    'db' => ['host'=>getenv('DB_HOST') ?: '127.0.0.1', 'port'=>getenv('DB_PORT') ?: '3306', 'name'=>getenv('DB_NAME') ?: 'scholarmatch_pakistan', 'user'=>getenv('DB_USER') ?: 'root', 'pass'=>getenv('DB_PASS') ?: ''],
    'ai' => ['provider'=>getenv('AI_PROVIDER') ?: 'off', 'model'=>getenv('AI_MODEL') ?: '', 'key'=>getenv('AI_API_KEY') ?: ''],
    'weights' => ['academic'=>25, 'field'=>20, 'financial'=>20, 'domicile'=>15, 'education'=>10, 'preference'=>10],
];
