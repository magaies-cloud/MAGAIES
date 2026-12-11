<?php
/**
 * MAGAIES 24/7 Alert Engine Scheduler (strictly tenant-isolated)
 * Usage (CLI): php api/cron/alerts_engine.php            -> evaluate all tenants & send WhatsApp to checked slots
 *              php api/cron/alerts_engine.php --dry-run  -> evaluate & print the WhatsApp queue without sending
 * HTTP access requires CRON_ALERTS_SECRET env var via X-Cron-Secret header (zero hardcoded secrets).
 */
if (php_sapi_name() !== 'cli') {
    $cronSecret = trim((string)(getenv('CRON_ALERTS_SECRET') ?: ''));
    $provided = trim((string)($_SERVER['HTTP_X_CRON_SECRET'] ?? ''));
    if ($cronSecret === '' || $provided === '' || !hash_equals($cronSecret, $provided)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => false, 'error' => 'Forbidden'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
if (in_array('--dry-run', $argv ?? [], true)) define('MAGAIES_ALERTS_DRY_RUN', 1);

$lockFile = sys_get_temp_dir() . '/magaies_alerts_engine.lock';
$lock = @fopen($lockFile, 'c');
if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) { echo "already running\n"; exit; }

set_time_limit(300);
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../alarm_engine_lib.php';

$GLOBAL_TENANT_ID = 0;
$tenants = [];
try {
    $tenants = $pdo->query("SELECT DISTINCT tenant_id FROM alert_settings WHERE is_enabled = 1 AND tenant_id > 0")->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $e) {
    echo "alert_settings unavailable: " . $e->getMessage() . "\n";
    exit;
}
foreach ($tenants as $tid) {
    $GLOBAL_TENANT_ID = intval($tid);
    $t0 = microtime(true);
    runAlertEngine($pdo);
    echo "tenant {$GLOBAL_TENANT_ID}: done in " . round(microtime(true) - $t0, 2) . "s\n";
}
echo "tenants processed: " . count($tenants) . "\n";
