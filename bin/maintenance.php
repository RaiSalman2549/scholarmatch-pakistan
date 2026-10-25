<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require dirname(__DIR__) . '/includes/bootstrap.php';
$limits = db()->exec('DELETE FROM rate_limits WHERE expires_at < NOW()');
$logs = db()->exec('DELETE FROM ai_request_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)');
echo "Removed $limits expired rate-limit rows and $logs AI outcome logs older than 30 days.\n";
