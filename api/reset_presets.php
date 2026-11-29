<?php
require 'db.php';
header('Content-Type: text/plain; charset=UTF-8');
if (session_status() === PHP_SESSION_NONE) @session_start();

$isAuthedReset = !empty($_SESSION['user']) || !empty($_SESSION['admin_id']) || !empty($_SESSION['user_id']);
if (!$isAuthedReset && !empty($_COOKIE['saas_token'])) {
    try {
        $st = $pdo->prepare("SELECT id FROM users WHERE token = ? AND (status IS NULL OR status != 'suspended') LIMIT 1");
        $st->execute([trim((string)$_COOKIE['saas_token'])]);
        if ($st->fetch()) $isAuthedReset = true;
    } catch (Throwable $e) {}
}
if (!$isAuthedReset) { http_response_code(401); exit('Unauthorized'); }

try {
    $tenantId = resolveCurrentTenantId($pdo);
    if ($tenantId <= 0) { http_response_code(401); exit('Unauthorized'); }
    $prefix = 'tenant_' . $tenantId . '_';
    $stmt = $pdo->prepare("DELETE FROM global_settings WHERE setting_key LIKE ? OR setting_key LIKE ?");
    $stmt->execute([$prefix . 'balances_preset_%', $prefix . 'gl_preset_%']);
    $count = $stmt->rowCount();
    echo "تم بنجاح فك القفل ومسح جميع التنسيقات المحفوظة.\n";
    echo "عدد السجلات التي تم مسحها: " . $count . "\n";
    echo "يمكنك الآن الذهاب لضبط 'افتراضي 1' من جديد.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
