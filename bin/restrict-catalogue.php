<?php
declare(strict_types=1);
// Explicit one-time catalogue change; never run automatically during startup.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require dirname(__DIR__) . '/includes/bootstrap.php';
try {
    $pdo = db();
    $statements = file(ROOT . '/database/seed.sql', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $ids = [];
    foreach ($statements as $sql) {
        if (preg_match("/^INSERT INTO scholarships .*VALUES \('([0-9]+)','([^']+)'/", $sql, $m)) {
            $ids[] = (int)$m[1];
            $check = $pdo->prepare('SELECT name FROM scholarships WHERE id = ?');
            $check->execute([$m[1]]);
            $name = $check->fetchColumn();
            if ($name !== false && $name !== $m[2]) throw new RuntimeException('A catalogue ID has been reused. Review existing records before migration.');
        }
    }
    if ($ids !== [3,5,9,11,19,20]) throw new RuntimeException('Expected the six selected seed programmes.');
    $pdo->beginTransaction();
    $backup = [];
    foreach (['providers','scholarships','scholarship_fields','scholarship_domiciles','scholarship_education_levels','scholarship_documents','admin_activity_logs'] as $table) {
        $backup[$table] = $pdo->query("SELECT * FROM `$table`")->fetchAll();
    }
    $path = ROOT . '/storage/catalogue-backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.json';
    if (file_put_contents($path, json_encode($backup, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), LOCK_EX) === false) throw new RuntimeException('Unable to save catalogue backup.');
    foreach ($statements as $sql) {
        if (str_starts_with($sql, 'INSERT INTO providers ')) {
            $pdo->exec(rtrim($sql, ';') . ' ON DUPLICATE KEY UPDATE name=VALUES(name), website=VALUES(website)');
        } elseif (str_starts_with($sql, 'INSERT INTO scholarships ')) {
            $pdo->exec(rtrim($sql, ';') . ' ON DUPLICATE KEY UPDATE source_url=VALUES(source_url), institution_type=VALUES(institution_type)');
        } elseif (str_starts_with($sql, 'INSERT INTO scholarship_education_levels ') || str_starts_with($sql, 'INSERT INTO scholarship_domiciles ')) {
            $pdo->exec(str_replace('INSERT INTO', 'INSERT IGNORE INTO', $sql));
        }
    }
    $removed = $pdo->exec('DELETE FROM scholarships WHERE id NOT IN (' . implode(',', $ids) . ')');
    $pdo->exec('DELETE FROM providers WHERE id NOT IN (SELECT provider_id FROM scholarships) AND id NOT IN (SELECT institution_provider_id FROM scholarships WHERE institution_provider_id IS NOT NULL)');
    if ((int)$pdo->query('SELECT COUNT(*) FROM scholarships')->fetchColumn() !== 6) throw new RuntimeException('Catalogue count verification failed.');
    $pdo->commit();
    echo "Catalogue now contains exactly 6 programmes; removed $removed other records.\nBackup: $path\n";
    foreach ($pdo->query('SELECT id,name,source_url FROM scholarships ORDER BY id') as $row) echo json_encode($row, JSON_UNESCAPED_SLASHES) . "\n";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, 'Catalogue update failed: ' . $e->getMessage() . "\n");
    exit(1);
}
