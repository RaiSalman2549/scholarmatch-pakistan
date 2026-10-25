<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require dirname(__DIR__) . '/includes/bootstrap.php';
try {
    foreach (['pdo_mysql','mbstring','fileinfo','openssl'] as $extension) {
        if (!extension_loaded($extension)) throw new RuntimeException("Enable PHP extension: $extension");
    }
    $c = app_config()['db'];
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $c['name'])) throw new RuntimeException('DB_NAME may contain letters, numbers and underscores only.');
    $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$c['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$c['name']}`");
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    if ($tables) {
        if (!in_array('scholarships', $tables, true) || !in_array('admin_users', $tables, true)) throw new RuntimeException('The selected database contains other tables. Use a new empty database; nothing has been overwritten.');
        echo "Database already contains ScholarMatch tables. Existing data preserved.\n";
    } else {
        $schema = file_get_contents(ROOT . '/database/schema.sql');
        $schema = preg_replace('/^CREATE DATABASE[^;]+;\s*USE[^;]+;/i', '', $schema);
        $pdo->exec($schema);
        $seed = preg_replace('/^USE scholarmatch_pakistan;\s*$/m', '', file_get_contents(ROOT . '/database/seed.sql'));
        $pdo->exec($seed);
        echo "Installed 17 tables and 20 source-backed programme records. No current application windows are asserted.\n";
    }
    echo "Database: {$c['name']}\nNext: php bin/admin.php create your-email@example.com\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Installation failed: ' . $exception->getMessage() . "\n"); exit(1);
}
