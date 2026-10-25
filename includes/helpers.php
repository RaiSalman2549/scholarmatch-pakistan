<?php
declare(strict_types=1);
function e(mixed $v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return app_config()['url'] . '/' . ltrim($path, '/'); }
function asset_url(string $path): string { return url($path) . '?v=' . filemtime(ROOT . '/public/' . $path); }
function page_url(string $page, array $params = []): string { return url('index.php?' . http_build_query(['page'=>$page] + $params)); }
function redirect(string $path): never { header('Location: ' . page_url($path), true, 303); exit; }
function json_response(array $data, int $status = 200): never { http_response_code($status); header('Content-Type: application/json; charset=utf-8'); echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR); exit; }
function flash(string $message, string $type = 'success'): void { $_SESSION['flash'] = [$message, $type]; }
function date_label(?string $date): string { return $date ? date('d M Y', strtotime($date)) : 'Dates unconfirmed'; }
function days_left(?string $date): ?int { return $date ? (int)(new DateTimeImmutable('today'))->diff(new DateTimeImmutable($date))->format('%r%a') : null; }
function scholarship_status(array $s, ?string $today = null): string {
    $today ??= date('Y-m-d');
    if (($s['record_status'] ?? '') === 'archived') return 'Archived';
    if (!empty($s['closing_date']) && $s['closing_date'] < $today) return 'Closed';
    if (!empty($s['opening_date']) && $s['opening_date'] > $today) return 'Upcoming';
    if (empty($s['is_verified']) || empty($s['opening_date']) || empty($s['closing_date'])) return 'Dates unconfirmed';
    return 'Open';
}
function badge_class(string $s): string { return match($s) {'Open','Eligible'=>'success','Closed','Not Eligible'=>'danger','Upcoming','Potentially Eligible'=>'warning',default=>'neutral'}; }
function money(mixed $n): string { return $n === null || $n === '' ? 'Not specified' : 'PKR ' . number_format((float)$n); }
function safe_url(string $url): bool { return filter_var($url, FILTER_VALIDATE_URL) !== false && in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['https','http'], true); }
function lines(string $v): array { return array_values(array_filter(array_map('trim', preg_split('/\R/u', $v) ?: []))); }
function names(array $items): string { return implode(', ', array_column($items, 'name')) ?: 'All / not restricted'; }
function setting(string $key, string $default = ''): string { $q=db()->prepare('SELECT value FROM system_settings WHERE setting_key=?'); $q->execute([$key]); $v=$q->fetchColumn(); return $v === false ? $default : (string)$v; }
function activity(string $action, ?int $id = null): void { $q=db()->prepare('INSERT INTO admin_activity_logs (admin_id,action,scholarship_id) VALUES (?,?,?)'); $q->execute([$_SESSION['admin_id'] ?? null, $action, $id]); }
function request_data(): array {
    if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 20000) throw new InvalidArgumentException('Request is too large.');
        $v=json_decode(file_get_contents('php://input'), true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($v)) throw new InvalidArgumentException('Invalid request.');
        return $v;
    }
    return $_POST;
}
function scalar_input(array $data, string $key, string $default = ''): string {
    $v=$data[$key] ?? $default;
    if (!is_scalar($v) && $v !== null) throw new InvalidArgumentException('Invalid ' . str_replace('_',' ',$key) . '.');
    return trim((string)$v);
}
function password_input(array $data, string $key): string {
    $value = $data[$key] ?? '';
    if (!is_string($value) || strlen($value) > 72 || str_contains($value, "\0")) throw new InvalidArgumentException('Invalid password.');
    return $value;
}
