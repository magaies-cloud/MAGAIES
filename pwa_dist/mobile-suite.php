<?php
/**
 * PWA Dist Mobile Suite Gateway — Prevents Nginx *.html -> *.php 404 on /pwa_dist/mobile-suite.html
 */
$params = $_GET;
if (empty($params['force_desktop']) && empty($params['force_mobile'])) {
    $params['force_mobile'] = '1';
}
$qs = $params ? ('?' . http_build_query($params)) : '';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Location: ../mobile-dashboard.php' . $qs, true, 302);
exit;
