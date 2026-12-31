<?php
/**
 * ============================================================================
 * MAGAIEES ERP 2027 — Unified Sovereign Real-Time Synchronization Core (PHP)
 * النواة البرمجية الموحدة للتزامن اللحظي بين اللابتوب والجوال ونسخة اللابتوب بالجوال
 * ============================================================================
 * - Single monotonic per-tenant epoch counter (`sovereign_sync_epoch.seq_version`)
 * - Ring-buffered per-tenant mutation feed (`sovereign_sync_events`)
 * - Strictly tenant-isolated (Zero cross-tenant leak, X-Tenant-Id spoof firewall)
 * - Ultra-lightweight (<200B) micro-pulse for 2G/low-bandwidth networks
 * - Delta-only sync (`action=delta`) + optional short-lived SSE (`action=stream`)
 * - Dual-mode: safe to `require_once` from any API engine OR call over HTTP
 */

if (!function_exists('mgRtAllowedTablesMap')) {
    function mgRtAllowedTablesMap(): array {
        return [
            'customers'             => 'erp_customers_v1',
            'suppliers'             => 'erp_suppliers_v1',
            'items'                 => 'erp_items_v1',
            'inventory'             => 'erp_inventory_v1',
            'sales_invoices'        => 'erp_sales_invoices_v1',
            'purchase_invoices'     => 'erp_purchase_invoices_v1',
            'purchase_receipts'     => 'erp_purchase_receipts_v1',
            'purchase_returns'      => 'erp_purchase_returns_v1',
            'sales_returns'         => 'erp_sales_returns_v1',
            'delivery_notes'        => 'erp_delivery_notes_v1',
            'reserved_sales'        => 'erp_reserved_sales_v1',
            'receipts'              => 'erp_receipts_v1',
            'payments'              => 'erp_payments_v1',
            'single_receipts'       => 'erp_single_receipts_v1',
            'single_payments'       => 'erp_single_payments_v1',
            'journal_vouchers'      => 'erp_journal_vouchers_v1',
            'warehouses'            => 'erp_warehouses_v1',
            'banks'                 => 'erp_banks_v1',
            'safes'                 => 'erp_safes_v1',
            'accounts'              => 'erp_accounts_v1',
            'categories'            => 'erp_categories_v1',
            'checks'                => 'erp_checks_v1',
            'partners'              => 'erp_partners_v1',
            'employees'             => 'erp_employees_v1',
            'payroll'               => 'erp_payroll_v1',
            'financial_periods'     => 'erp_financial_periods_v1',
            'jobs'                  => 'erp_jobs_v1',
            'inventory_adjustments' => 'erp_inventory_adjustments_v1',
            'warehouse_transfers'   => 'erp_warehouse_transfers_v1',
            'stock_transfers'       => 'erp_stock_transfers_v1',
            'cost_centers'          => 'erp_cost_centers_v1',
            'roles'                 => 'erp_roles_v1',
            'audit_logs'            => 'erp_audit_logs',
        ];
    }

    function mgRtNormalizeClientMode(?string $raw = null): string {
        $v = strtolower(trim((string)($raw ?? ($_SERVER['HTTP_X_CLIENT_MODE'] ?? ''))));
        if (in_array($v, ['laptop', 'mobile', 'desktop_on_mobile', 'mobile_engine', 'erp', 'offline_flush'], true)) {
            return $v;
        }
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        if ($ua !== '' && preg_match('/Mobile|Android|iPhone|iPad|iPod/i', $ua)) {
            return 'mobile';
        }
        return 'erp';
    }

    function mgRtEnsureTables(?PDO $pdo): void {
        static $ensured = false;
        if ($ensured || !$pdo) return;
        if ($pdo->inTransaction()) return; // Never execute MySQL DDL inside an active transaction
        $ensured = true;
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS sovereign_sync_epoch (
                tenant_id INT NOT NULL,
                seq_version BIGINT NOT NULL DEFAULT 0,
                last_table VARCHAR(64) DEFAULT '',
                last_source VARCHAR(48) DEFAULT '',
                last_actor VARCHAR(120) DEFAULT '',
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (tenant_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $pdo->exec("CREATE TABLE IF NOT EXISTS sovereign_sync_events (
                id BIGINT NOT NULL AUTO_INCREMENT,
                tenant_id INT NOT NULL,
                seq_version BIGINT NOT NULL,
                table_name VARCHAR(64) NOT NULL,
                doc_id VARCHAR(128) DEFAULT '',
                op_type VARCHAR(24) DEFAULT 'upsert',
                source_client VARCHAR(48) DEFAULT 'erp',
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_sse_tenant_seq (tenant_id, seq_version),
                KEY idx_sse_tenant_time (tenant_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Throwable $e) {
            $ensured = false;
        }
    }

    function mgRtPublishMutation(?PDO $pdo, int $tid, string $table, string $docId = '', string $op = 'upsert', string $source = '', string $actor = ''): int {
        if (!$pdo || $tid <= 0) return 0;
        mgRtEnsureTables($pdo);
        $cleanTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table) ?: 'erp';
        $cleanDocId = mb_substr(trim($docId), 0, 120, 'UTF-8');
        $cleanOp = preg_replace('/[^a-zA-Z0-9_]/', '', $op) ?: 'upsert';
        $cleanSrc = mgRtNormalizeClientMode($source !== '' ? $source : null);
        $cleanActor = mb_substr(trim($actor !== '' ? $actor : 'النظام'), 0, 110, 'UTF-8');

        try {
            $stUp = $pdo->prepare("INSERT INTO sovereign_sync_epoch (tenant_id, seq_version, last_table, last_source, last_actor)
                VALUES (?, 1, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    seq_version = seq_version + 1,
                    last_table = VALUES(last_table),
                    last_source = VALUES(last_source),
                    last_actor = VALUES(last_actor),
                    updated_at = CURRENT_TIMESTAMP");
            $stUp->execute([$tid, $cleanTable, $cleanSrc, $cleanActor]);

            $stSeq = $pdo->prepare("SELECT seq_version FROM sovereign_sync_epoch WHERE tenant_id = ? LIMIT 1");
            $stSeq->execute([$tid]);
            $seq = (int)$stSeq->fetchColumn();

            $stEv = $pdo->prepare("INSERT INTO sovereign_sync_events (tenant_id, seq_version, table_name, doc_id, op_type, source_client) VALUES (?, ?, ?, ?, ?, ?)");
            $stEv->execute([$tid, $seq, $cleanTable, $cleanDocId, $cleanOp, $cleanSrc]);

            // Periodic ring-buffer pruning every 50 mutations (keeps table razor-fast)
            if ($seq > 500 && ($seq % 50) === 0) {
                $cutoff = $seq - 500;
                $pdo->prepare("DELETE FROM sovereign_sync_events WHERE tenant_id = ? AND seq_version <= ?")->execute([$tid, $cutoff]);
            }
            return $seq;
        } catch (Throwable $e) {
            return 0;
        }
    }

    function mgRtPublishBatch(?PDO $pdo, int $tid, array $tables, string $source = '', string $actor = ''): int {
        if (!$pdo || $tid <= 0 || empty($tables)) return 0;
        $uniqueTables = array_values(array_unique(array_filter(array_map(function ($t) {
            return preg_replace('/[^a-zA-Z0-9_]/', '', (string)$t);
        }, $tables))));
        if (empty($uniqueTables)) return 0;

        mgRtEnsureTables($pdo);
        $cleanSrc = mgRtNormalizeClientMode($source !== '' ? $source : null);
        $cleanActor = mb_substr(trim($actor !== '' ? $actor : 'النظام'), 0, 110, 'UTF-8');
        $lastTbl = end($uniqueTables);

        try {
            $stUp = $pdo->prepare("INSERT INTO sovereign_sync_epoch (tenant_id, seq_version, last_table, last_source, last_actor)
                VALUES (?, 1, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    seq_version = seq_version + 1,
                    last_table = VALUES(last_table),
                    last_source = VALUES(last_source),
                    last_actor = VALUES(last_actor),
                    updated_at = CURRENT_TIMESTAMP");
            $stUp->execute([$tid, $lastTbl, $cleanSrc, $cleanActor]);

            $stSeq = $pdo->prepare("SELECT seq_version FROM sovereign_sync_epoch WHERE tenant_id = ? LIMIT 1");
            $stSeq->execute([$tid]);
            $seq = (int)$stSeq->fetchColumn();

            $stEv = $pdo->prepare("INSERT INTO sovereign_sync_events (tenant_id, seq_version, table_name, doc_id, op_type, source_client) VALUES (?, ?, ?, '', 'batch', ?)");
            foreach ($uniqueTables as $tbl) {
                $stEv->execute([$tid, $seq, $tbl, $cleanSrc]);
            }

            if ($seq > 500 && ($seq % 50) === 0) {
                $cutoff = $seq - 500;
                $pdo->prepare("DELETE FROM sovereign_sync_events WHERE tenant_id = ? AND seq_version <= ?")->execute([$tid, $cutoff]);
            }
            return $seq;
        } catch (Throwable $e) {
            return 0;
        }
    }

    function mgRtGetPulse(?PDO $pdo, int $tid, int $since = 0): array {
        if (!$pdo || $tid <= 0) {
            return ['success' => false, 'error' => 'Unauthorized tenant'];
        }
        mgRtEnsureTables($pdo);
        $seq = 0;
        $lastTable = '';
        $lastSource = '';
        $updatedAt = null;
        try {
            $st = $pdo->prepare("SELECT seq_version, last_table, last_source, updated_at FROM sovereign_sync_epoch WHERE tenant_id = ? LIMIT 1");
            $st->execute([$tid]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $seq = (int)$row['seq_version'];
                $lastTable = (string)($row['last_table'] ?? '');
                $lastSource = (string)($row['last_source'] ?? '');
                $updatedAt = $row['updated_at'] ?? null;
            }
        } catch (Throwable $e) {}

        $changed = ($seq > $since);
        $changedTables = [];
        $events = [];
        if ($changed) {
            try {
                $stEv = $pdo->prepare("SELECT seq_version, table_name, doc_id, op_type, source_client, created_at
                    FROM sovereign_sync_events
                    WHERE tenant_id = ? AND seq_version > ?
                    ORDER BY seq_version ASC, id ASC
                    LIMIT 60");
                $stEv->execute([$tid, $since]);
                while ($ev = $stEv->fetch(PDO::FETCH_ASSOC)) {
                    $tn = (string)$ev['table_name'];
                    if ($tn !== '' && !in_array($tn, $changedTables, true)) {
                        $changedTables[] = $tn;
                    }
                    $events[] = [
                        'seq' => (int)$ev['seq_version'],
                        'table' => $tn,
                        'doc_id' => (string)($ev['doc_id'] ?? ''),
                        'op' => (string)($ev['op_type'] ?? 'upsert'),
                        'source' => (string)($ev['source_client'] ?? 'erp'),
                        'at' => (string)($ev['created_at'] ?? ''),
                    ];
                }
            } catch (Throwable $e) {}
        }

        $recentAlerts = 0;
        try {
            $stAl = $pdo->prepare("SELECT COUNT(*) FROM alert_logs WHERE tenant_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
            $stAl->execute([$tid]);
            $recentAlerts = (int)$stAl->fetchColumn();
        } catch (Throwable $e) {}

        return [
            'success'        => true,
            'tenant_id'      => $tid,
            'seq'            => $seq,
            'since'          => $since,
            'changed'        => $changed,
            'changed_tables' => $changedTables,
            'events'         => $events,
            'last_table'     => $lastTable,
            'last_source'    => $lastSource,
            'updated_at'     => $updatedAt,
            'recent_alerts'  => $recentAlerts,
            'server_ts'      => time(),
        ];
    }

    function mgRtGetDelta(?PDO $pdo, int $tid, int $since = 0): array {
        $pulse = mgRtGetPulse($pdo, $tid, $since);
        if (empty($pulse['success'])) return $pulse;

        $map = mgRtAllowedTablesMap();
        $tablesData = [];
        $mobileModulesTriggered = [];

        foreach ($pulse['changed_tables'] as $tbl) {
            if (isset($map[$tbl])) {
                $frontendKey = $map[$tbl];
                try {
                    $st = $pdo->prepare("SELECT data FROM `{$tbl}` WHERE tenant_id = ?");
                    $st->execute([$tid]);
                    $rows = [];
                    while ($raw = $st->fetchColumn()) {
                        $dec = json_decode((string)$raw, true);
                        if (is_array($dec)) $rows[] = $dec;
                    }
                    $tablesData[$frontendKey] = $rows;
                    // Mirror legacy key alias for sales/purchases/audit
                    if ($tbl === 'sales_invoices') $tablesData['erp_sales_v1'] = $rows;
                    if ($tbl === 'purchase_invoices') $tablesData['erp_purchases_v1'] = $rows;
                    if ($tbl === 'audit_logs') $tablesData['erp_audit_logs_v1'] = $rows;
                } catch (Throwable $e) {}
            } else {
                // Mobile engine module event (e.g., cashier, procurement, vansales, storefront)
                $mobileModulesTriggered[] = $tbl;
                // Automatically hydrate items + journal_vouchers + sales_invoices when mobile module seals an accounting event
                foreach (['items', 'journal_vouchers', 'sales_invoices', 'purchase_invoices'] as $coreTbl) {
                    $fk = $map[$coreTbl];
                    if (isset($tablesData[$fk])) continue;
                    try {
                        $stC = $pdo->prepare("SELECT data FROM `{$coreTbl}` WHERE tenant_id = ?");
                        $stC->execute([$tid]);
                        $cRows = [];
                        while ($raw = $stC->fetchColumn()) {
                            $dec = json_decode((string)$raw, true);
                            if (is_array($dec)) $cRows[] = $dec;
                        }
                        $tablesData[$fk] = $cRows;
                    } catch (Throwable $e) {}
                }
            }
        }

        $pulse['tables_data'] = $tablesData;
        $pulse['mobile_modules'] = $mobileModulesTriggered;
        return $pulse;
    }
}

// ----------------------------------------------------------------------------
// Direct HTTP Endpoint Execution (strictly guarded so `require_once` never echoes)
// ----------------------------------------------------------------------------
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_write_close();
    }
    require_once __DIR__ . '/../db_bridge.php';

    $pdo = getDBConnection();
    $rawBody = file_get_contents('php://input');
    $input = $rawBody ? (json_decode($rawBody, true) ?: []) : [];
    $tid = ($pdo instanceof PDO && function_exists('resolveCurrentTenantId'))
        ? (int)resolveCurrentTenantId($pdo, is_array($input) ? $input : null)
        : 0;

    if (!($pdo instanceof PDO)) {
        http_response_code(503);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => false, 'error' => 'قاعدة البيانات غير متاحة مؤقتاً'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($tid <= 0) {
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => false, 'error' => 'غير مصرح: يرجى تسجيل الدخول للوصول إلى نواة التزامن اللحظي'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Cross-Tenant Header Spoof Firewall
    $hdrTid = (int)($_SERVER['HTTP_X_TENANT_ID'] ?? 0);
    if ($hdrTid > 0 && $hdrTid !== $tid) {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => false, 'error' => 'مرفوض: تعارض معرف المنشأة بين التوكن والترويسة (عزل سيادي)'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $action = strtolower(trim((string)($_GET['action'] ?? ($input['action'] ?? 'pulse'))));
    $since = max(0, (int)($_GET['since'] ?? ($input['since'] ?? 0)));

    if ($action === 'stream') {
        header('Content-Type: text/event-stream; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('X-Accel-Buffering: no');
        @ini_set('output_buffering', 'off');
        @ini_set('zlib.output_compression', '0');
        while (ob_get_level() > 0) @ob_end_flush();

        $deadline = microtime(true) + 15.0;
        $emitted = false;
        while (microtime(true) < $deadline && !connection_aborted()) {
            $pulse = mgRtGetPulse($pdo, $tid, $since);
            if (!empty($pulse['changed'])) {
                echo "event: sync\n";
                echo "id: " . (int)$pulse['seq'] . "\n";
                echo "data: " . json_encode($pulse, JSON_UNESCAPED_UNICODE) . "\n\n";
                @flush();
                $emitted = true;
                break;
            }
            usleep(1000000); // 1s cadence, short 15s max lifetime to protect PHP-FPM workers
        }
        if (!$emitted) {
            echo "event: heartbeat\ndata: " . json_encode(['seq' => $since, 'ts' => time()]) . "\n\n";
            @flush();
        }
        exit;
    }

    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    if ($action === 'publish' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $tbl = (string)($input['table'] ?? 'erp');
        $docId = (string)($input['doc_id'] ?? '');
        $op = (string)($input['op'] ?? 'upsert');
        $src = (string)($input['source'] ?? mgRtNormalizeClientMode());
        $actor = (string)($input['actor'] ?? '');
        $newSeq = mgRtPublishMutation($pdo, $tid, $tbl, $docId, $op, $src, $actor);
        echo json_encode([
            'success' => $newSeq > 0,
            'tenant_id' => $tid,
            'seq' => $newSeq,
            'table' => $tbl,
            'source' => mgRtNormalizeClientMode($src),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'delta') {
        echo json_encode(mgRtGetDelta($pdo, $tid, $since), JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Default: ultra-lightweight micro-pulse
    echo json_encode(mgRtGetPulse($pdo, $tid, $since), JSON_UNESCAPED_UNICODE);
    exit;
}
