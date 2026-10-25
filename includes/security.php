<?php
declare(strict_types=1);
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function check_csrf(array $data): void {
    $token=$_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf'] ?? '');
    if (!is_string($token) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) throw new DomainException('Your session expired. Refresh the page and try again.', 419);
}
function admin_user(): ?array {
    if (empty($_SESSION['admin_id'])) return null;
    if (time() - ($_SESSION['last_active'] ?? 0) > 1800) { unset($_SESSION['admin_id']); return null; }
    $q=db()->prepare('SELECT id,email,role FROM admin_users WHERE id=? AND active=1'); $q->execute([$_SESSION['admin_id']]); $u=$q->fetch();
    if (!$u || $u['role'] !== 'admin') return null;
    $_SESSION['last_active']=time(); return $u;
}
function require_admin(): array { $u=admin_user(); if (!$u) { if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'api.php')) throw new DomainException('Administrator login required.',403); flash('Please sign in to continue.','warning'); redirect('login'); } return $u; }
function clear_login_attempts(string $email): void {
    db()->prepare('DELETE FROM rate_limits WHERE bucket_key=?')->execute([hash('sha256','login-account|' . mb_strtolower(trim($email)))]);
}
function rate_limit(string $bucket, int $limit, int $seconds, string $identity = ''): void {
    $key=hash('sha256', $bucket . '|' . ($identity ?: ($_SERVER['REMOTE_ADDR'] ?? 'cli')));
    $pdo=db(); $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT IGNORE INTO rate_limits (bucket_key,hits,expires_at) VALUES (?,0,DATE_ADD(NOW(), INTERVAL ? SECOND))')->execute([$key,$seconds]);
        $q=$pdo->prepare('SELECT hits,expires_at FROM rate_limits WHERE bucket_key=? FOR UPDATE'); $q->execute([$key]); $r=$q->fetch();
        if (strtotime($r['expires_at']) <= time()) { $pdo->prepare('UPDATE rate_limits SET hits=0,expires_at=DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE bucket_key=?')->execute([$seconds,$key]); $r['hits']=0; }
        if ((int)$r['hits'] >= $limit) { $pdo->commit(); throw new DomainException('Too many requests. Please try again later.',429); }
        $pdo->prepare('UPDATE rate_limits SET hits=hits+1 WHERE bucket_key=?')->execute([$key]); $pdo->commit();
    } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $ex; }
}
