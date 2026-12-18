<?php
/**
 * CLI-Only Self-Healer for recent stuck `zero_amount` inbound bank receipts.
 * Safely re-runs performBackendReceiptOCR() after OCR engine / OpenCV upgrades.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

@set_time_limit(120);
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        echo "HEAL_FATAL: {$e['message']} in {$e['file']}:{$e['line']}\n";
    }
});

define('INBOUND_RECEIPTS_LIB_ONLY', true);
require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/inbound_receipts.php';
@ini_set('display_errors', '1');
@error_reporting(E_ALL);

$pdo = getDBConnection();
if (!$pdo) {
    echo "HEAL_SKIP: no DB connection\n";
    exit(0);
}

try {
    $stmt = $pdo->query("SELECT id, tenant_id, customer_name, amount, transfer_no, status, issue_reason, created_at
        FROM inbound_bank_receipts
        WHERE status != 'duplicate_rejected'
          AND (amount <= 0 OR issue_reason IN ('zero_amount', 'blurry'))
          AND receipt_image IS NOT NULL AND receipt_image != ''
          AND created_at >= DATE_SUB(NOW(), INTERVAL 72 HOUR)
        ORDER BY id DESC
        LIMIT 8");
    $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    if (empty($rows)) {
        echo "HEAL_OK: 0 stuck zero_amount receipts in last 7d\n";
        exit(0);
    }
    $healed = 0;
    foreach ($rows as $r) {
        $id = (int)$r['id'];
        $res = performBackendReceiptOCR($pdo, $id, false, ['is_refresh' => true]);
        $newAmt = (float)($res['data']['amount'] ?? 0);
        $newStatus = (string)($res['data']['status'] ?? '');
        $newRef = (string)($res['data']['transfer_no'] ?? '');
        $errMsg = (string)($res['error'] ?? '');
        if ($newAmt > 0) $healed++;
        echo "HEAL_ROW id={$id} tenant={$r['tenant_id']} old_amt={$r['amount']} -> new_amt={$newAmt} ref={$newRef} status={$newStatus}" . ($errMsg !== '' ? " err={$errMsg}" : '') . "\n";
    }
    echo "HEAL_DONE: healed {$healed}/" . count($rows) . " recent zero_amount receipt(s)\n";
} catch (Throwable $e) {
    echo "HEAL_ERR: " . $e->getMessage() . "\n";
}
