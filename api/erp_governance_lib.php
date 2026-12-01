<?php
/**
 * Magaies ERP 2027 — Global Governance, Fiscal Lock, Atomic Sequences,
 * 2-Currency FX History, Smart Credit Hold & Tamper-Evident Forensic Audit Library.
 */

function ensureGovernanceTables(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $done = true;

    $ddls = [
        "CREATE TABLE IF NOT EXISTS fiscal_periods (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            period_key VARCHAR(16) NOT NULL,
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            status ENUM('open','locked') NOT NULL DEFAULT 'open',
            locked_by VARCHAR(120) DEFAULT NULL,
            locked_at DATETIME DEFAULT NULL,
            notes VARCHAR(255) DEFAULT NULL,
            UNIQUE KEY uq_fp_tenant_key (tenant_id, period_key),
            KEY idx_fp_range (tenant_id, status, start_date, end_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS doc_sequences (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            doc_type VARCHAR(32) NOT NULL,
            prefix VARCHAR(16) NOT NULL,
            last_seq INT NOT NULL DEFAULT 0,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_seq_tenant_type (tenant_id, doc_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS fx_rate_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            base_currency VARCHAR(8) NOT NULL DEFAULT 'SDG',
            quote_currency VARCHAR(8) NOT NULL DEFAULT 'USD',
            rate DECIMAL(18,6) NOT NULL,
            recorded_by VARCHAR(120) DEFAULT 'system',
            recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_fx_tenant_date (tenant_id, recorded_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS audit_trail_forensic (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            actor_user VARCHAR(120) NOT NULL,
            actor_ip VARCHAR(64) DEFAULT '',
            action_type VARCHAR(48) NOT NULL,
            entity_table VARCHAR(64) NOT NULL,
            entity_id VARCHAR(64) NOT NULL,
            before_json LONGTEXT DEFAULT NULL,
            after_json LONGTEXT DEFAULT NULL,
            prev_hash VARCHAR(64) DEFAULT '',
            row_hash VARCHAR(64) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_aud_tenant_time (tenant_id, created_at),
            KEY idx_aud_entity (tenant_id, entity_table, entity_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS approval_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            req_code VARCHAR(32) NOT NULL,
            category VARCHAR(48) NOT NULL,
            entity_ref VARCHAR(64) DEFAULT '',
            requested_by VARCHAR(120) NOT NULL,
            amount DECIMAL(18,2) DEFAULT 0,
            reason VARCHAR(255) DEFAULT '',
            payload_json LONGTEXT DEFAULT NULL,
            status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
            decided_by VARCHAR(120) DEFAULT NULL,
            decided_at DATETIME DEFAULT NULL,
            decision_note VARCHAR(255) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_appr_code (tenant_id, req_code),
            KEY idx_appr_status (tenant_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS bank_reconciliations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            bank_id VARCHAR(64) NOT NULL,
            stmt_date DATE NOT NULL,
            stmt_ref VARCHAR(128) DEFAULT '',
            stmt_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
            direction ENUM('in','out') NOT NULL DEFAULT 'in',
            matched_source VARCHAR(64) DEFAULT NULL,
            matched_id VARCHAR(64) DEFAULT NULL,
            status ENUM('unmatched','matched','disputed') NOT NULL DEFAULT 'unmatched',
            notes VARCHAR(255) DEFAULT '',
            reconciled_by VARCHAR(120) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_br_tenant_bank (tenant_id, bank_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    ];

    foreach ($ddls as $sql) {
        try { $pdo->exec($sql); } catch (Throwable $e) {}
    }
}

/**
 * Sanctioned ERP Actor Resolver (#21): checks PHP Session, Bearer header, or signed cookies
 * (MGD1. HMAC / users.token) — rejecting suspended/inactive users.
 */
function resolveAuthenticatedErpActor(PDO $pdo, int $tenantId): array {
    if (PHP_SAPI === 'cli') return ['authenticated' => true, 'actor' => 'cli-admin', 'role' => 'admin', 'is_admin' => true];
    if (session_status() === PHP_SESSION_NONE) @session_start();

    $actor = $_SESSION['user']['fullName'] ?? $_SESSION['user']['username'] ?? $_SESSION['username'] ?? $_SESSION['saas_user']['username'] ?? null;
    $role = strtolower((string)($_SESSION['user']['role'] ?? $_SESSION['role'] ?? $_SESSION['saas_user']['role'] ?? ''));

    $tok = '';
    $authHdr = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if ($authHdr === '' && function_exists('apache_request_headers')) {
        $ah = apache_request_headers();
        $authHdr = (string)($ah['Authorization'] ?? $ah['authorization'] ?? '');
    }
    if ($authHdr !== '') $tok = trim(preg_replace('/^Bearer\s+/i', '', $authHdr));
    if ($tok === '') $tok = trim((string)($_SERVER['HTTP_X_AUTH_TOKEN'] ?? $_COOKIE['saas_token'] ?? $_COOKIE['authToken'] ?? $_COOKIE['mg_device_auth'] ?? ''));

    if (!$actor && $tok !== '') {
        if (strpos($tok, 'MGD1.') === 0) {
            $parts = explode('.', $tok);
            if (count($parts) === 3) {
                $secret = getenv('MAGAIEES_AUTH_HMAC_KEY') ?: 'ELSAJANA_MAGAIEES_PERSISTENT_MOBILE_SYNC_KEY_2026';
                if (hash_equals(hash_hmac('sha256', $parts[1], $secret), $parts[2])) {
                    $dec = json_decode(base64_decode(strtr($parts[1], '-_', '+/')) ?: '', true);
                    if (is_array($dec) && (!empty($dec['u']) || !empty($dec['uid']))) {
                        $actor = (string)($dec['u'] ?? ('user#' . $dec['uid']));
                        $role = strtolower((string)($dec['r'] ?? 'admin'));
                    }
                }
            }
        } else {
            try {
                $st = $pdo->prepare("SELECT username, role, status, data FROM users WHERE token = ? AND (token_expires_at IS NULL OR token_expires_at > NOW()) LIMIT 1");
                $st->execute([$tok]);
                if ($u = $st->fetch(PDO::FETCH_ASSOC)) {
                    $ud = json_decode((string)($u['data'] ?? '{}'), true) ?: [];
                    $stVal = strtolower((string)($u['status'] ?? $ud['status'] ?? 'active'));
                    if (!in_array($stVal, ['suspended', 'inactive', 'disabled', 'deleted'], true)) {
                        $actor = (string)($ud['fullName'] ?? $u['username']);
                        $role = strtolower((string)($u['role'] ?? $ud['role'] ?? 'user'));
                    }
                }
            } catch (Throwable $e) {}
            if (!$actor) {
                try {
                    $st2 = $pdo->prepare("SELECT username, role, status, data FROM users WHERE tenant_id = ? LIMIT 100");
                    $st2->execute([$tenantId]);
                    foreach ($st2->fetchAll(PDO::FETCH_ASSOC) as $u) {
                        $ud = json_decode((string)($u['data'] ?? '{}'), true) ?: [];
                        if (($ud['token'] ?? '') === $tok || ($ud['apiToken'] ?? '') === $tok) {
                            $stVal = strtolower((string)($u['status'] ?? $ud['status'] ?? 'active'));
                            if (!in_array($stVal, ['suspended', 'inactive', 'disabled', 'deleted'], true)) {
                                $actor = (string)($ud['fullName'] ?? $u['username']);
                                $role = strtolower((string)($u['role'] ?? $ud['role'] ?? 'user'));
                            }
                            break;
                        }
                    }
                } catch (Throwable $e) {}
            }
        }
    }

    if (!$actor) return ['authenticated' => false, 'actor' => null, 'role' => '', 'is_admin' => false];
    $isAdmin = in_array($role, ['admin', 'superadmin', 'manager', 'owner', 'مدير', 'مدير النظام', 'مدير نظام عام'], true);
    return ['authenticated' => true, 'actor' => $actor, 'role' => $role, 'is_admin' => $isAdmin];
}

/**
 * Throws RuntimeException if $docDate falls inside a locked fiscal period for $tenantId.
 */
function assertFiscalPeriodOpen(PDO $pdo, int $tenantId, ?string $docDate): void {
    if (!$docDate) return;
    $d = substr(trim($docDate), 0, 10);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return;
    ensureGovernanceTables($pdo);
    $st = $pdo->prepare("SELECT period_key, locked_by FROM fiscal_periods WHERE tenant_id = ? AND status = 'locked' AND ? BETWEEN start_date AND end_date LIMIT 1");
    $st->execute([$tenantId, $d]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        throw new RuntimeException("الفترة المحاسبية ({$row['period_key']}) مقفلة نهائياً بواسطة ({$row['locked_by']}) — لا يمكن إضافة أو تعديل أو حذف مستند بتاريخ {$d}.");
    }
    // Also check legacy financial_periods table for full split-brain consistency
    try {
        $st2 = $pdo->prepare("SELECT id FROM financial_periods WHERE tenant_id = ? AND is_closed = 1 AND ? BETWEEN start_date AND end_date LIMIT 1");
        $st2->execute([$tenantId, $d]);
        $fpId = $st2->fetchColumn();
        if ($fpId) {
            throw new RuntimeException("الفترة المالية (#{$fpId}) مقفلة نهائياً — لا يمكن الترحيل أو التعديل بتاريخ {$d}.");
        }
    } catch (PDOException $pe) {
        // Ignore missing table/column in legacy financial_periods
    } catch (RuntimeException $re) {
        throw $re;
    } catch (Throwable $e) {}
}

/**
 * Atomic clean sequential number generator (SELECT ... FOR UPDATE) starting from 1.
 */
function nextAtomicDocNumber(PDO $pdo, int $tenantId, string $docType): string {
    $prefixes = [
        'sale' => 'S', 'delivery' => 'DLV', 'purchase' => 'P', 'grn' => 'GRN',
        'sales_return' => 'SR', 'purchase_return' => 'PR', 'receipt' => 'REC',
        'payment' => 'PAY', 'journal' => 'JV', 'transfer' => 'TRF', 'stocktake' => 'STK'
    ];
    $prefix = $prefixes[$docType] ?? strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $docType), 0, 4) ?: 'DOC');
    ensureGovernanceTables($pdo);

    // Pre-seed row outside transaction to prevent InnoDB gap-lock deadlocks under high peak concurrency
    try {
        $ins = $pdo->prepare("INSERT IGNORE INTO doc_sequences (tenant_id, doc_type, prefix, last_seq) VALUES (?, ?, ?, 0)");
        $ins->execute([$tenantId, $docType, $prefix]);
    } catch (Throwable $eSeed) {}

    $attempts = 0;
    while ($attempts < 5) {
        $attempts++;
        $ownTx = !$pdo->inTransaction();
        if ($ownTx) $pdo->beginTransaction();
        try {
            $sel = $pdo->prepare("SELECT last_seq, prefix FROM doc_sequences WHERE tenant_id = ? AND doc_type = ? FOR UPDATE");
            $sel->execute([$tenantId, $docType]);
            $r = $sel->fetch(PDO::FETCH_ASSOC);
            if (!$r) {
                $pdo->prepare("INSERT IGNORE INTO doc_sequences (tenant_id, doc_type, prefix, last_seq) VALUES (?, ?, ?, 0)")->execute([$tenantId, $docType, $prefix]);
                $sel->execute([$tenantId, $docType]);
                $r = $sel->fetch(PDO::FETCH_ASSOC);
            }
            $next = ((int)($r['last_seq'] ?? 0)) + 1;
            $pfx = $r['prefix'] ?: $prefix;

            $upd = $pdo->prepare("UPDATE doc_sequences SET last_seq = ? WHERE tenant_id = ? AND doc_type = ?");
            $upd->execute([$next, $tenantId, $docType]);
            if ($ownTx) $pdo->commit();
            return $pfx . '-' . $next;
        } catch (Throwable $e) {
            if ($ownTx && $pdo->inTransaction()) $pdo->rollBack();
            $msg = $e->getMessage();
            if ($attempts < 5 && (strpos($msg, '1213') !== false || strpos($msg, '1205') !== false || stripos($msg, 'Deadlock') !== false)) {
                usleep(25000 * $attempts);
                continue;
            }
            throw $e;
        }
    }
    throw new RuntimeException('Failed to allocate atomic sequence after retries');
}

/**
 * 2-Currency Exchange Rate History (strictly Primary + Secondary currency chosen at setup).
 */
function recordTwoCurrencyRate(PDO $pdo, int $tenantId, float $rate, string $base = 'SDG', string $quote = 'USD', string $actor = 'system'): array {
    ensureGovernanceTables($pdo);
    if ($rate <= 0) throw new InvalidArgumentException('سعر الصرف يجب أن يكون أكبر من صفر.');
    $base = strtoupper(substr($base, 0, 8));
    $quote = strtoupper(substr($quote, 0, 8));
    $st = $pdo->prepare("INSERT INTO fx_rate_history (tenant_id, base_currency, quote_currency, rate, recorded_by) VALUES (?, ?, ?, ?, ?)");
    $st->execute([$tenantId, $base, $quote, $rate, $actor]);
    // Sync single canonical key in global_settings for this tenant
    try {
        $g = $pdo->prepare("SELECT setting_value FROM global_settings WHERE tenant_id = ? AND setting_key = 'erp_currency_config_v1' LIMIT 1");
        $g->execute([$tenantId]);
        $cfg = json_decode((string)$g->fetchColumn(), true) ?: [];
        $cfg['primary'] = $base;
        $cfg['secondary'] = $quote;
        $cfg['rate'] = $rate;
        $cfg['updatedAt'] = date('c');
        $up = $pdo->prepare("INSERT INTO global_settings (tenant_id, setting_key, setting_value) VALUES (?, 'erp_currency_config_v1', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $up->execute([$tenantId, json_encode($cfg, JSON_UNESCAPED_UNICODE)]);
    } catch (Throwable $e) {}
    return ['base' => $base, 'quote' => $quote, 'rate' => $rate, 'recorded_at' => date('Y-m-d H:i:s')];
}

function getTwoCurrencyConfig(PDO $pdo, int $tenantId): array {
    ensureGovernanceTables($pdo);
    $base = 'SDG'; $quote = 'USD'; $rate = 0.0;
    try {
        $st = $pdo->prepare("SELECT base_currency, quote_currency, rate FROM fx_rate_history WHERE tenant_id = ? ORDER BY id DESC LIMIT 1");
        $st->execute([$tenantId]);
        if ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $base = $r['base_currency']; $quote = $r['quote_currency']; $rate = (float)$r['rate'];
        }
        if ($rate <= 0) {
            $gs = $pdo->prepare("SELECT setting_value FROM global_settings WHERE tenant_id = ? AND setting_key IN ('erp_currency_config_v1','erp_exchange_rate','usd_rate') LIMIT 3");
            $gs->execute([$tenantId]);
            foreach ($gs->fetchAll(PDO::FETCH_COLUMN) as $v) {
                $d = json_decode((string)$v, true);
                if (is_array($d) && !empty($d['rate'])) { $rate = (float)$d['rate']; $base = $d['primary'] ?? $base; $quote = $d['secondary'] ?? $quote; break; }
                if (is_numeric($v) && (float)$v > 0) { $rate = (float)$v; break; }
            }
        }
    } catch (Throwable $e) {}
    return ['primary' => $base, 'secondary' => $quote, 'rate' => $rate > 0 ? $rate : 3500.0, 'max_currencies' => 2];
}

/**
 * Tamper-evident Forensic Audit Trail (Before & After JSON + IP + SHA-256 hash chain).
 */
function logForensicAudit(PDO $pdo, int $tenantId, string $actor, string $action, string $table, string $entityId, $before = null, $after = null): void {
    try {
        ensureGovernanceTables($pdo);
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? 'cli');
        $ip = substr(explode(',', (string)$ip)[0], 0, 64);
        $bStr = $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE) : null;
        $aStr = $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE) : null;
        $prev = (string)($pdo->query("SELECT row_hash FROM audit_trail_forensic WHERE tenant_id = " . (int)$tenantId . " ORDER BY id DESC LIMIT 1")->fetchColumn() ?: '');
        $ts = date('Y-m-d H:i:s');
        $hash = hash('sha256', $prev . '|' . $tenantId . '|' . $actor . '|' . $action . '|' . $table . '|' . $entityId . '|' . ($bStr ?? '') . '|' . ($aStr ?? '') . '|' . $ts);
        $ins = $pdo->prepare("INSERT INTO audit_trail_forensic (tenant_id, actor_user, actor_ip, action_type, entity_table, entity_id, before_json, after_json, prev_hash, row_hash, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $ins->execute([$tenantId, substr($actor ?: 'system', 0, 120), $ip, substr($action, 0, 48), substr($table, 0, 64), substr($entityId, 0, 64), $bStr, $aStr, $prev, $hash, $ts]);
    } catch (Throwable $e) {}
}

/**
 * Smart Credit Hold (#18): checks customer creditLimit + bounced checks before credit sales.
 */
function checkSmartCreditHold(PDO $pdo, int $tenantId, $customerId, float $newCreditSdg, ?string $approvalCode = null, ?string $customerName = null): array {
    if ($newCreditSdg <= 0.01 || (empty($customerId) && empty($customerName))) return ['allowed' => true];
    ensureGovernanceTables($pdo);
    $cidStr = trim((string)$customerId);
    $cnameStr = trim((string)($customerName ?: $customerId));
    $numCid = ctype_digit($cidStr) ? (int)$cidStr : -1;
    $st = $pdo->prepare("SELECT id, data FROM customers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (frontend_id = ? OR customer_id = ? OR id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?) LIMIT 1");
    $st->execute([$tenantId, $cidStr, $cidStr, $numCid, $cidStr, $cnameStr]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) return ['allowed' => true];
    $c = json_decode((string)$row['data'], true) ?: [];
    $limit = (float)($c['creditLimit'] ?? $c['credit_limit'] ?? 0);
    $curBal = (float)($c['currentBalance'] ?? $c['balance'] ?? 0);
    $projected = $curBal + $newCreditSdg;

    // Check bounced / returned checks AND pending post-dated checks exposure for this customer
    $bouncedCount = 0;
    $pendingChecksSdg = 0.0;
    try {
        $cs = $pdo->prepare("SELECT data FROM checks WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $cs->execute([$tenantId]);
        $cIdStr = (string)($c['id'] ?? $cidStr);
        $cNmStr = trim((string)($c['name'] ?? ''));
        foreach ($cs->fetchAll(PDO::FETCH_COLUMN) as $raw) {
            $ch = json_decode((string)$raw, true);
            if (!is_array($ch) || !empty($ch['deleted'])) continue;
            $matchesC = ((string)($ch['customerId'] ?? $ch['partyId'] ?? '') === $cIdStr) || ((string)($ch['customerId'] ?? $ch['partyId'] ?? '') === $cidStr) || ($cNmStr !== '' && trim((string)($ch['partyName'] ?? $ch['customerName'] ?? '')) === $cNmStr);
            if (!$matchesC) continue;
            $stVal = mb_strtolower(trim((string)($ch['status'] ?? '')));
            if (in_array($stVal, ['bounced', 'returned', 'rejected', 'مرتد', 'مرتجع', 'مرفوض'], true)) {
                $bouncedCount++;
            } elseif (in_array($stVal, ['pending', 'under_collection', 'تحت التحصيل', 'مؤجل'], true)) {
                $chAmt = (float)($ch['amountLocal'] ?? $ch['amountSdg'] ?? $ch['amount'] ?? 0);
                $chRate = (float)($ch['exchangeRate'] ?? 1);
                $chCur = strtoupper((string)($ch['currency'] ?? 'SDG'));
                if ($chCur !== 'SDG' && $chRate > 1 && empty($ch['amountLocal']) && empty($ch['amountSdg'])) $chAmt *= $chRate;
                $pendingChecksSdg += max(0.0, $chAmt);
            }
        }
    } catch (Throwable $e) {}

    $projected = $curBal + $pendingChecksSdg + $newCreditSdg;
    $violated = ($limit > 0 && $projected > $limit + 0.01) || ($bouncedCount > 0 && !empty($c['blockOnBounced']));
    if (!$violated) return ['allowed' => true, 'projected' => $projected, 'limit' => $limit, 'bounced' => $bouncedCount, 'pending_checks' => $pendingChecksSdg];

    // Check one-time server-verified manager approval code (scoped to this customer and consumed upon use)
    if ($approvalCode) {
        $codeClean = trim($approvalCode);
        $ap = $pdo->prepare("SELECT id, entity_ref FROM approval_requests WHERE tenant_id = ? AND req_code = ? AND status = 'approved' LIMIT 1");
        $ap->execute([$tenantId, $codeClean]);
        $apRow = $ap->fetch(PDO::FETCH_ASSOC);
        if ($apRow && (empty($apRow['entity_ref']) || $apRow['entity_ref'] === $cidStr || $apRow['entity_ref'] === ($c['id'] ?? '') || $apRow['entity_ref'] === ($c['name'] ?? ''))) {
            try { $pdo->prepare("UPDATE approval_requests SET status = 'used', decided_at = NOW() WHERE id = ?")->execute([$apRow['id']]); } catch (Throwable $eU) {}
            return ['allowed' => true, 'approved_override' => $codeClean];
        }
    }

    $msg = $bouncedCount > 0
        ? "إيقاف ائتمان تلقائي: لدى العميل ({$c['name']}) عدد {$bouncedCount} شيك مرتد — يتطلب موافقة مدير معتمدة."
        : "إيقاف ائتمان تلقائي: الرصيد المتوقع (" . number_format($projected, 0) . ") يتجاوز السقف الائتماني (" . number_format($limit, 0) . ") للعميل ({$c['name']}) — يتطلب موافقة مدير.";
    return ['allowed' => false, 'reason' => $msg, 'projected' => $projected, 'limit' => $limit, 'bounced' => $bouncedCount, 'pending_checks' => $pendingChecksSdg];
}
