<?php
/**
 * AL-SAYTARA ERP 2027 — Zero-Cache Dynamic Service Worker Endpoint (v223)
 * Bypasses Nginx static .js 30-day cache headers completely so phones ALWAYS receive the latest SW immediately.
 */
@ini_set('display_errors', '0');
if (!headers_sent()) {
    header('Content-Type: application/javascript; charset=UTF-8');
    header('Service-Worker-Allowed: /');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
    header('X-Content-Type-Options: nosniff');
}
$swFile = __DIR__ . '/sw.js';
if (is_file($swFile)) {
    readfile($swFile);
    exit;
}
http_response_code(404);
echo '// sw.js not found';
