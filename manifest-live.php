<?php
/**
 * AL-SAYTARA ERP 2027 — Zero-Cache Dynamic Web App Manifest Endpoint (v231)
 * Bypasses Nginx static .json 30-day cache headers completely so Chrome/Edge Desktop
 * and Android ALWAYS read the latest 24K icon, start_url (./index.php, zero 302 redirect),
 * launch_handler (focus-existing), and app identity immediately.
 */
@ini_set('display_errors', '0');
if (!headers_sent()) {
    header('Content-Type: application/manifest+json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
    header('X-Content-Type-Options: nosniff');
}
$manifestFile = __DIR__ . '/manifest.json';
if (is_file($manifestFile)) {
    readfile($manifestFile);
    exit;
}
http_response_code(404);
echo '{}';
