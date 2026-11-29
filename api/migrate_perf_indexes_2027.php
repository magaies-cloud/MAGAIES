<?php
/**
 * Phase 3 Featherweight 2G Performance Composite Covering Indexes (Idempotent)
 * Accelerates Account Statement, General Ledger, Purchases, Sales & Financial Reports to <1ms index seeks.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../db_bridge.php';
$pdo = getDBConnection();

$indexes = [
    ['sales_invoices',    'idx_perf_sales_t_del_date',    '(tenant_id, is_deleted, date_val)'],
    ['sales_invoices',    'idx_perf_sales_t_cust_date',   '(tenant_id, customer_id_val, date_val)'],
    ['purchase_invoices', 'idx_perf_purch_t_del_date',    '(tenant_id, is_deleted, date_val)'],
    ['purchase_invoices', 'idx_perf_purch_t_supp_date',   '(tenant_id, supplier_id_val, date_val)'],
    ['gl_entries',        'idx_perf_gl_t_del_date',       '(tenant_id, is_deleted, date_val)'],
    ['gl_entries',        'idx_perf_gl_t_acct_date',      '(tenant_id, account_id_val, date_val)'],
    ['payments',          'idx_perf_pay_t_del_date',      '(tenant_id, is_deleted, date_val)'],
    ['receipts',          'idx_perf_rec_t_del_date',      '(tenant_id, is_deleted, date_val)'],
    ['single_payments',   'idx_perf_sp_t_del_date',       '(tenant_id, is_deleted, date_val)'],
    ['journal_vouchers',  'idx_perf_jv_t_del_date',       '(tenant_id, is_deleted, date_val)'],
];

$created = 0; $skipped = 0; $errors = [];
foreach ($indexes as [$tbl, $idxName, $cols]) {
    try {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?");
        $chk->execute([$tbl, $idxName]);
        if ((int)$chk->fetchColumn() > 0) { $skipped++; continue; }
        $pdo->exec("ALTER TABLE `$tbl` ADD INDEX `$idxName` $cols");
        $created++;
    } catch (Throwable $e) {
        $errors[] = "$tbl.$idxName: " . $e->getMessage();
    }
}
echo json_encode(['status' => 'ok', 'created' => $created, 'skipped' => $skipped, 'errors' => $errors], JSON_UNESCAPED_UNICODE) . "\n";
