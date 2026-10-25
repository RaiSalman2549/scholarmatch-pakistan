<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
try {
    $records = db()->query("SELECT id,updated_at FROM scholarships WHERE record_status='active'")->fetchAll();
    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach (['home','scholarships','matcher','deadlines','how-it-works','about','faq','contact','privacy','disclaimer'] as $route) echo '<url><loc>' . e(page_url($route)) . '</loc></url>';
    foreach ($records as $record) echo '<url><loc>' . e(page_url('scholarship', ['id'=>$record['id']])) . '</loc><lastmod>' . e(substr($record['updated_at'], 0, 10)) . '</lastmod></url>';
    echo '</urlset>';
} catch (Throwable $exception) { error_log((string)$exception); http_response_code(503); echo 'Sitemap temporarily unavailable.'; }
