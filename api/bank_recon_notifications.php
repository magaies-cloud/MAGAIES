<?php
// Read-only, tenant-scoped feed of inbound WhatsApp bank notifications for automated bank reconciliation.
@ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/../db_bridge.php';
$pdo = getDBConnection();
if (!$pdo) { http_response_code(500); echo json_encode(['success' => false, 'error' => 'DB connection failed']); exit; }
$tid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo) : 0;
if (session_status() === PHP_SESSION_ACTIVE) @session_write_close();
if ($tid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized: Tenant context required'], JSON_UNESCAPED_UNICODE); exit; }
$re = '/^\d{4}-\d{2}-\d{2}$/';
$from = preg_match($re, $_GET['from'] ?? '') ? $_GET['from'] : null;
$to = preg_match($re, $_GET['to'] ?? '') ? $_GET['to'] : null;
$sql = "SELECT id, customer_id, customer_name, bank_name, bank_code, transfer_no, receipt_date, amount, currency, status, issue_reason, voucher_no, source, created_at
        FROM inbound_bank_receipts WHERE tenant_id = ? AND status <> 'duplicate_rejected' AND amount > 0";
$p = [(string)$tid];
// Widen by 3 days so the ±2-day fallback matcher can see edge rows; exact range filtering happens client-side.
if ($from) { $sql .= " AND COALESCE(NULLIF(receipt_date,''), DATE(created_at)) >= DATE_SUB(?, INTERVAL 3 DAY)"; $p[] = $from; }
if ($to) { $sql .= " AND COALESCE(NULLIF(receipt_date,''), DATE(created_at)) <= DATE_ADD(?, INTERVAL 3 DAY)"; $p[] = $to; }
$sql .= " ORDER BY id ASC LIMIT 20000";
try {
    $st = $pdo->prepare($sql);
    $st->execute($p);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        $r['date'] = (!empty($r['receipt_date']) && preg_match($re, $r['receipt_date'])) ? $r['receipt_date'] : substr((string)$r['created_at'], 0, 10);
        $r['amount'] = (float)$r['amount'];
    }
    unset($r);
    echo json_encode(['success' => true, 'tenant_id' => $tid, 'count' => count($rows), 'data' => $rows], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Query failed'], JSON_UNESCAPED_UNICODE);
}
