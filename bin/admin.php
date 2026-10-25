<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require dirname(__DIR__) . '/includes/bootstrap.php';
try {
    $action = $argv[1] ?? '';
    $email = mb_strtolower(trim($argv[2] ?? ''));
    if (!in_array($action, ['create','reset'], true) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        throw new InvalidArgumentException('Usage: php bin/admin.php create|reset your-email@example.com [--stdin]');
    }
    $q = db()->prepare('SELECT id FROM admin_users WHERE email=?'); $q->execute([$email]); $id = $q->fetchColumn();
    if ($action === 'create' && $id) throw new RuntimeException('This administrator exists. Use reset only if you intend to change its password.');
    if ($action === 'reset' && !$id) throw new RuntimeException('Administrator not found.');
    $password = in_array('--stdin', $argv, true) ? rtrim((string)fgets(STDIN), "\r\n") : bin2hex(random_bytes(12));
    if (strlen($password) < 12 || strlen($password) > 72) throw new InvalidArgumentException('Use a password between 12 and 72 bytes.');
    if ($id) db()->prepare('UPDATE admin_users SET password_hash=?,active=1 WHERE id=?')->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    else { db()->prepare('INSERT INTO admin_users (email,password_hash) VALUES (?,?)')->execute([$email, password_hash($password, PASSWORD_DEFAULT)]); $id = db()->lastInsertId(); }
    clear_login_attempts($email);
    db()->prepare('INSERT INTO admin_activity_logs (admin_id,action) VALUES (?,?)')->execute([$id, 'Administrator ' . ($action === 'create' ? 'created' : 'password reset') . ' through local CLI']);
    echo "Administrator ready: $email\n";
    if (!in_array('--stdin', $argv, true)) echo "Generated password (shown once): $password\nChange it in Admin > Settings after signing in.\n";
} catch (Throwable $exception) { fwrite(STDERR, $exception->getMessage() . "\n"); exit(1); }
