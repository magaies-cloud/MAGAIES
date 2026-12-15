<?php
/**
 * CLI-Only Self-Healer for recent stuck `zero_amount` pending inbound bank receipts.
 * Safely re-runs performBackendReceiptOCR() after OCR engine / OpenCV upgrades.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

@set_time_limit(90);
define('INBOUND_RECEIPTS_LIB_ONLY', true);
require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/inbound_receipts.php';

$pdo = getDBConnection();
if (!$pdo) {
    echo "HEAL_SKIP: no DB connection\n";
    exit(0);
}

try {
    $stmt = $pdo->query("SELECT id, tenant_id, customer_name, amount, transfer_no, issue_reason, created_at
        FROM inbound_bank_receipts
        WHERE status = 'pending'
          AND (amount <= 0 OR issue_reason = 'zero_amount')
          AND receipt_image IS NOT NULL AND receipt_image != ''
          AND created_at >= DATE_SUB(NOW(), INTERVAL 72 HOUR)
        ORDER BY id DESC
        LIMIT 12");
    $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    if (empty($rows)) {
        echo "HEAL_OK: 0 stuck zero_amount receipts in last 72h\n";
        exit(0);
    }
    $healed = 0;
    foreach ($rows as $r) {
        $id = (int)$r['id'];
        $res = performBackendReceiptOCR($pdo, $id, false, ['is_refresh' => true]);
        $newAmt = (float)($res['data']['amount'] ?? 0);
        $newStatus = (string)($res['data']['status'] ?? '');
        $newRef = (string)($res['data']['transfer_no'] ?? '');
        if ($newAmt > 0) $healed++;
        echo "HEAL_ROW id={$id} tenant={$r['tenant_id']} old_amt={$r['amount']} -> new_amt={$newAmt} ref={$newRef} status={$newStatus}\n";
    }
    echo "HEAL_DONE: healed {$healed}/" . count($rows) . " recent zero_amount receipt(s)\n";
} catch (Throwable $e) {
    echo "HEAL_ERR: " . $e->getMessage() . "\n";
}
