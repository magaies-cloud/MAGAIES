<?php
/**
 * ═════════════════════════════════════════════════════════════════════════════
 * 🌐 MAGAIEES ERP 2027 — SHARED ATOMIC WORLD-CLASS LIBRARY (8-Wave Core)
 * ═════════════════════════════════════════════════════════════════════════════
 * Shared Zero-Duplication Atomic Utilities:
 *  - Defensive Multi-Schema Column Discovery
 *  - Strict Double-Entry Balanced Journal Voucher Poster (`Debit == Credit`, 0.00 diff)
 *  - Safe Tenant-Isolated Item Loader & WAC Stock Mutator
 */
if (!function_exists('awTableCols')) {
    function awTableCols(PDO $pdo, string $table): array {
        static $cache = [];
        if (isset($cache[$table])) return $cache[$table];
        $cols = [];
        try {
            $st = $pdo->query("SHOW COLUMNS FROM `{$table}`");
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) $cols[strtolower((string)$r['Field'])] = true;
        } catch (Throwable $e) {}
        return $cache[$table] = $cols;
    }

    function awEnsureErpMirrorTables(PDO $pdo): void {
        static $done = false;
        if ($done) return;
        if ($pdo->inTransaction()) return; // CRITICAL: Never run MySQL DDL inside an active transaction (causes implicit commit)
        $done = true;
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS global_settings (id INT AUTO_INCREMENT PRIMARY KEY, setting_key VARCHAR(190) NOT NULL, setting_value LONGTEXT NULL, UNIQUE KEY uq_gs_key (setting_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $pdo->exec("CREATE TABLE IF NOT EXISTS items (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, data LONGTEXT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX idx_aw_itm_t (tenant_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $pdo->exec("CREATE TABLE IF NOT EXISTS journal_vouchers (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, data LONGTEXT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX idx_aw_jv_t (tenant_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $pdo->exec("CREATE TABLE IF NOT EXISTS sales_invoices (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, data LONGTEXT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX idx_aw_si_t (tenant_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $pdo->exec("CREATE TABLE IF NOT EXISTS purchase_invoices (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, data LONGTEXT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX idx_aw_pi_t (tenant_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $pdo->exec("CREATE TABLE IF NOT EXISTS takeed_receipt_meta (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, transfer_no VARCHAR(100) NOT NULL, bank_key VARCHAR(40) NOT NULL DEFAULT 'bankak', bank_label VARCHAR(120) NOT NULL DEFAULT 'تحويل بنكي', amount DECIMAL(15,2) NOT NULL DEFAULT 0.00, currency VARCHAR(16) NOT NULL DEFAULT 'SDG', branch_name VARCHAR(120) NOT NULL DEFAULT 'الفرع الرئيسي', cashier_name VARCHAR(120) NOT NULL DEFAULT 'النظام', shift_name VARCHAR(80) NOT NULL DEFAULT 'عام', capture_mode VARCHAR(40) NOT NULL DEFAULT 'system', verify_state VARCHAR(40) NOT NULL DEFAULT 'pending_bank', customer_name VARCHAR(160) NULL, notes VARCHAR(400) NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX idx_aw_tk_t (tenant_id, transfer_no)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Throwable $e) {}
    }

    function awLoadItemsSafe(PDO $pdo, int $tid): array {
        awEnsureErpMirrorTables($pdo);
        $cols = awTableCols($pdo, 'items');
        $hasDel = isset($cols['is_deleted']);
        $sql = "SELECT id, data" . (isset($cols['frontend_id']) ? ", frontend_id" : "") . (isset($cols['search_name']) ? ", search_name" : "") . (isset($cols['search_barcode']) ? ", search_barcode" : "") . (isset($cols['category_val']) ? ", category_val" : "")
            . " FROM items WHERE tenant_id = ?" . ($hasDel ? " AND (is_deleted = 0 OR is_deleted IS NULL)" : "") . " ORDER BY id DESC LIMIT 600";
        $st = $pdo->prepare($sql);
        $st->execute([$tid]);
        $out = [];
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode((string)$r['data'], true);
            if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
            $nm = trim((string)($d['name'] ?? $r['search_name'] ?? ''));
            if ($nm === '') continue;
            $qty = 0.0;
            if (isset($d['quantity']) && is_numeric($d['quantity'])) $qty = (float)$d['quantity'];
            elseif (!empty($d['stock']) && is_array($d['stock'])) {
                foreach ($d['stock'] as $sk) $qty += (float)($sk['qty'] ?? $sk['quantity'] ?? 0);
            }
            $price = round((float)($d['sellPrice'] ?? $d['sellingPrice'] ?? $d['price'] ?? 0), 2);
            $cost = round((float)($d['avgCost'] ?? $d['costPrice'] ?? $d['buyPrice'] ?? $d['purchasePrice'] ?? 0), 2);
            $out[] = [
                'db_id' => (int)$r['id'],
                'id' => (string)($d['id'] ?? $r['frontend_id'] ?? ('ITM-' . $r['id'])),
                'name' => $nm,
                'barcode' => (string)($d['barcode'] ?? $r['search_barcode'] ?? ''),
                'category' => (string)($d['category'] ?? $r['category_val'] ?? 'عام'),
                'unit' => (string)($d['unit'] ?? 'قطعة'),
                'stock' => round($qty, 3),
                'cost' => $cost,
                'price' => $price,
                'sell_price' => $price,
                'wholesale_price' => round((float)($d['wholesalePrice'] ?? $d['minSellPrice'] ?? $price), 2),
                'min_stock' => (float)($d['minStock'] ?? $d['lowStockAlert'] ?? 5),
                'units' => (!empty($d['unitsArray']) && is_array($d['unitsArray'])) ? $d['unitsArray'] : [['name' => ($d['unit'] ?? 'قطعة'), 'factor' => 1, 'price' => $price]],
                'variants' => (!empty($d['variants']) && is_array($d['variants'])) ? $d['variants'] : [],
                'image' => (string)($d['image'] ?? '')
            ];
        }
        return $out;
    }

    function awPostBalancedJv(PDO $pdo, int $tid, string $jvNo, string $source, array $entries, string $notes, float $fxRate = 2600.0): array {
        awEnsureErpMirrorTables($pdo);
        $clean = [];
        foreach ($entries as $ln) {
            $dr = round(max(0.0, (float)($ln['debit'] ?? $ln['debitLocal'] ?? 0)), 2);
            $cr = round(max(0.0, (float)($ln['credit'] ?? $ln['creditLocal'] ?? 0)), 2);
            if ($dr <= 0 && $cr <= 0) continue;
            $clean[] = [
                'accountId' => (string)($ln['accountId'] ?? 'exp-general'),
                'accountName' => (string)($ln['accountName'] ?? $ln['accountId'] ?? 'حساب عام'),
                'debit' => $dr, 'credit' => $cr,
                'debitLocal' => $dr, 'creditLocal' => $cr,
                'description' => (string)($ln['description'] ?? $notes)
            ];
        }
        $chk = agVerifyDoubleEntryStrict($clean, 0.005);
        if (!$chk['balanced'] || $chk['debit'] <= 0) {
            throw new RuntimeException("خرق قانون القيد المزدوج الذري ({$jvNo}): مدين={$chk['debit']} دائن={$chk['credit']}");
        }
        $doc = [
            'id' => $jvNo, 'voucherNo' => $jvNo,
            'date' => date('Y-m-d'), 'time' => date('H:i'),
            'source' => $source, 'currency' => 'SDG', 'exchangeRate' => max(1.0, $fxRate),
            'totalDebit' => $chk['debit'], 'totalCredit' => $chk['credit'],
            'entries' => $clean, 'notes' => $notes, 'isPosted' => true, 'deleted' => false
        ];
        $cols = awTableCols($pdo, 'journal_vouchers');
        $json = json_encode($doc, JSON_UNESCAPED_UNICODE);
        if (isset($cols['voucher_no'])) {
            $pdo->prepare("INSERT INTO journal_vouchers (tenant_id, voucher_no, data) VALUES (?, ?, ?)")->execute([$tid, $jvNo, $json]);
        } else {
            $pdo->prepare("INSERT INTO journal_vouchers (tenant_id, data) VALUES (?, ?)")->execute([$tid, $json]);
        }
        return ['jv_no' => $jvNo, 'debit' => $chk['debit'], 'credit' => $chk['credit'], 'diff' => $chk['diff']];
    }
}
