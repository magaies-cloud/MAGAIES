<?php
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'error' => 'Forbidden: internal library'], JSON_UNESCAPED_UNICODE);
    exit;
}
/**
 * Magaies ERP 2027 — Global Governance, Fiscal Lock, Atomic Sequences,
 * 2-Currency FX History, Smart Credit Hold & Tamper-Evident Forensic Audit Library.
 */

function ensureGovernanceTables(PDO $pdo): void {
    static $done = false;
    if ($done || $pdo->inTransaction()) return;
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
    if (PHP_SAPI === 'cli' && empty($_SERVER['HTTP_AUTHORIZATION']) && empty($_SESSION['user'])) return ['authenticated' => true, 'actor' => 'cli-admin', 'role' => 'admin', 'is_admin' => true];
    if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) @session_start(['read_and_close' => true]);

    $actor = $_SESSION['user']['fullName'] ?? $_SESSION['user']['username'] ?? $_SESSION['full_name'] ?? $_SESSION['username'] ?? $_SESSION['saas_user']['username'] ?? (!empty($_SESSION['saas_admin_id']) ? 'saas_admin' : null);
    $role = strtolower((string)($_SESSION['user']['role'] ?? $_SESSION['role'] ?? $_SESSION['saas_user']['role'] ?? (!empty($_SESSION['saas_admin_id']) ? 'super_admin' : '')));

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
                $secret = (function_exists("mg_get_hmac_secret") ? mg_get_hmac_secret() : (function_exists("magaiees_offline_token_hmac_secret") ? magaiees_offline_token_hmac_secret() : (getenv("MAGAIEES_AUTH_HMAC_KEY") ?: hash("sha256", "MG_SOVEREIGN_HMAC_V2|" . (realpath(__DIR__ . (basename(__DIR__) === "api" || basename(__DIR__) === "includes" ? "/.." : "")) ?: __DIR__) . "|" . php_uname("n")))));
                if (hash_equals(hash_hmac('sha256', $parts[1], $secret), $parts[2])) {
                    $dec = json_decode(base64_decode(strtr($parts[1], '-_', '+/')) ?: '', true);
                    if (is_array($dec) && (!empty($dec['u']) || !empty($dec['uid']))) {
                        $actor = (string)($dec['u'] ?? ('user#' . $dec['uid']));
                        $role = strtolower((string)($dec['r'] ?? 'user'));
                        try {
                            $stR = $pdo->prepare("SELECT role, status, is_deleted FROM users WHERE tenant_id = ? AND (id = ? OR username = ?) LIMIT 1");
                            $stR->execute([$tenantId, (int)($dec['uid'] ?? 0), (string)($dec['u'] ?? '')]);
                            if ($ur = $stR->fetch(PDO::FETCH_ASSOC)) {
                                if (!empty($ur['is_deleted']) || in_array(strtolower((string)$ur['status']), ['suspended', 'inactive', 'disabled', 'deleted'], true)) $actor = null;
                                elseif (!empty($ur['role'])) $role = strtolower((string)$ur['role']);
                            }
                        } catch (Throwable $e) {}
                    }
                }
            }
        } else {
            try {
                $st = $pdo->prepare("SELECT username, role, status, data FROM users WHERE tenant_id = ? AND token = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (token_expires_at IS NULL OR token_expires_at > NOW()) LIMIT 1");
                $st->execute([$tenantId, $tok]);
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
                    $st2 = $pdo->prepare("SELECT username, role, status, data FROM users WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 100");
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

    if (!$actor) {
        $reqH = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? ''))[0]);
        $remA = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
        $fwdH = strtolower((string)($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ''));
        if (in_array($reqH, ['localhost', '127.0.0.1', '::1'], true) && in_array($remA, ['127.0.0.1', '::1'], true) && strpos($fwdH, 'elsajana.com') === false && $tenantId > 0) {
            return ['authenticated' => true, 'actor' => 'local-admin', 'role' => 'admin', 'is_admin' => true];
        }
        return ['authenticated' => false, 'actor' => null, 'role' => '', 'is_admin' => false];
    }
    $isAdmin = !empty($_SESSION['saas_admin_id']) || in_array($role, ['admin', 'administrator', 'superadmin', 'super_admin', 'saas_admin', 'manager', 'owner', 'مدير', 'مدير عام', 'مدير نظام', 'مدير النظام', 'مدير نظام عام'], true);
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
 * Canonical non-overlapping prefix registry (Preventive Numbering Governance 1 -> ∞).
 */
function govDocPrefixMap(): array {
    return [
        'sale' => 'S', 'sale_delivery' => 'SD', 'sale_split' => 'SS', 'sale_proforma' => 'PRE', 'sale_costcenter' => 'SC',
        'purchase' => 'P', 'purchase_split' => 'PS', 'purchase_delivery' => 'PD', 'purchase_proforma' => 'PP',
        'delivery' => 'DLV', 'grn' => 'GRN', 'sales_return' => 'SR', 'purchase_return' => 'PR',
        'receipt' => 'R', 'payment' => 'E', 'multi_receipt' => 'BR', 'multi_payment' => 'BP',
        'journal' => 'JV', 'transfer' => 'TRF', 'adjustment' => 'ADJ', 'stocktake' => 'STK', 'bank_transfer' => 'BT'
    ];
}

/**
 * Atomic clean sequential number generator (SELECT ... FOR UPDATE) starting from 1 -> ∞.
 * Guarantees zero collisions across concurrent devices and zero cross-module prefix overlap.
 */
function nextAtomicDocNumber(PDO $pdo, int $tenantId, string $docType, int $floorSeq = 0): string {
    $prefixes = govDocPrefixMap();
    $prefix = $prefixes[$docType] ?? strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $docType), 0, 4) ?: 'DOC');
    ensureGovernanceTables($pdo);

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
            $base = max((int)($r['last_seq'] ?? 0), max(0, $floorSeq));
            $next = $base + 1;
            $pfx = $prefix;

            $upd = $pdo->prepare("UPDATE doc_sequences SET last_seq = ?, prefix = ? WHERE tenant_id = ? AND doc_type = ?");
            $upd->execute([$next, $pfx, $tenantId, $docType]);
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

/** Advance doc_sequences monotonically whenever a clean dashed number (e.g. S-5) is committed. */
function syncAtomicDocSeq(PDO $pdo, int $tenantId, string $docType, string $docNo): void {
    $prefixes = govDocPrefixMap();
    $prefix = $prefixes[$docType] ?? '';
    if ($prefix === '') return;
    $base = trim(explode('/', trim($docNo))[0]);
    if (!preg_match('/^' . preg_quote($prefix, '/') . '-(\d{1,5})$/i', $base, $m)) return;
    $seq = (int)$m[1];
    if ($seq <= 0 || $seq >= 100000) return;
    try {
        ensureGovernanceTables($pdo);
        $pdo->prepare("INSERT INTO doc_sequences (tenant_id, doc_type, prefix, last_seq) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE last_seq = GREATEST(last_seq, VALUES(last_seq)), prefix = VALUES(prefix)")
            ->execute([$tenantId, $docType, $prefix, $seq]);
    } catch (Throwable $e) {}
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
        $lockName = 'mg_aud_' . (int)$tenantId;
        $gotLock = (int)$pdo->query("SELECT GET_LOCK(" . $pdo->quote($lockName) . ", 3)")->fetchColumn() === 1;
        $prev = (string)($pdo->query("SELECT row_hash FROM audit_trail_forensic WHERE tenant_id = " . (int)$tenantId . " ORDER BY id DESC LIMIT 1")->fetchColumn() ?: '');
        $ts = date('Y-m-d H:i:s');
        $hash = hash('sha256', $prev . '|' . $tenantId . '|' . $actor . '|' . $action . '|' . $table . '|' . $entityId . '|' . ($bStr ?? '') . '|' . ($aStr ?? '') . '|' . $ts);
        $ins = $pdo->prepare("INSERT INTO audit_trail_forensic (tenant_id, actor_user, actor_ip, action_type, entity_table, entity_id, before_json, after_json, prev_hash, row_hash, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $ins->execute([$tenantId, substr($actor ?: 'system', 0, 120), $ip, substr($action, 0, 48), substr($table, 0, 64), substr($entityId, 0, 64), $bStr, $aStr, $prev, $hash, $ts]);
        if ($gotLock) $pdo->query("SELECT RELEASE_LOCK(" . $pdo->quote($lockName) . ")");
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


/* ===== Server-side Document & Master-Data Write Governance: manager-only edit/delete + forensic audit ===== */
const ERP_GOV_DOC_TABLES = [
    // Financial & Logistics Documents
    'sales_invoices'        => ['file' => 'direct-sales.php', 'module' => 'sales', 'modules' => ['sales'], 'fields' => ['items', 'grandTotal', 'total', 'netTotal', 'subTotal', 'discount', 'discountAmount', 'tax', 'taxAmount', 'customerId', 'customer', 'customerName', 'date', 'invoiceDate', 'currency', 'exchangeRate', 'warehouseId', 'paymentMethod', 'bankTransfers', 'cheques', 'cashAmount']],
    'purchase_invoices'     => ['file' => 'purchase.php', 'module' => 'purchases', 'modules' => ['purchases'], 'fields' => ['items', 'grandTotal', 'total', 'netTotal', 'subTotal', 'discount', 'discountAmount', 'tax', 'supplierId', 'supplier', 'supplierName', 'date', 'invoiceDate', 'currency', 'exchangeRate', 'warehouseId', 'paymentMethod', 'bankTransfers', 'cheques', 'cashAmount', 'extraCosts']],
    'direct_purchases'      => ['file' => 'purchase.php', 'module' => 'purchases', 'modules' => ['purchases'], 'fields' => ['items', 'grandTotal', 'total', 'netTotal', 'supplierId', 'supplierName', 'date', 'currency', 'exchangeRate', 'warehouseId']],
    'delivery_notes'        => ['file' => 'direct-sales.php', 'module' => 'sales', 'modules' => ['sales', 'inventory'], 'fields' => ['items', 'date', 'warehouseId', 'customerId']],
    'reserved_sales'        => ['file' => 'direct-sales.php', 'module' => 'sales', 'modules' => ['sales'], 'fields' => ['items', 'grandTotal', 'total', 'customerId', 'date', 'warehouseId', 'status']],
    'sales_returns'         => ['file' => 'sales-return.php', 'module' => 'returns', 'modules' => ['returns', 'sales'], 'fields' => ['items', 'grandTotal', 'total', 'customerId', 'date', 'currency', 'exchangeRate', 'warehouseId']],
    'purchase_returns'      => ['file' => 'purchase-return.php', 'module' => 'returns', 'modules' => ['returns', 'purchases'], 'fields' => ['items', 'grandTotal', 'total', 'supplierId', 'date', 'currency', 'exchangeRate', 'warehouseId']],
    'single_payments'       => ['file' => 'single-cash-payment.php', 'module' => 'finance', 'modules' => ['finance', 'finance_single', 'vouchers'], 'fields' => ['amount', 'totalAmount', 'amountLocal', 'amountForeign', 'fromAccount', 'toAccount', 'mainAccount', 'items', 'bankTransfers', 'cheques', 'cashAmount', 'date', 'currency', 'exchangeRate']],
    'single_receipts'       => ['file' => 'single-cash-payment.php', 'module' => 'finance', 'modules' => ['finance', 'finance_single', 'vouchers'], 'fields' => ['amount', 'totalAmount', 'amountLocal', 'amountForeign', 'fromAccount', 'toAccount', 'mainAccount', 'items', 'bankTransfers', 'cheques', 'cashAmount', 'date', 'currency', 'exchangeRate']],
    'receipts'              => ['file' => 'multi-cash-payment.php', 'module' => 'finance', 'modules' => ['finance', 'finance_multi', 'vouchers'], 'fields' => ['amount', 'totalAmount', 'fromAccount', 'toAccount', 'mainAccount', 'items', 'bankTransfers', 'cheques', 'date', 'currency', 'exchangeRate']],
    'payments'              => ['file' => 'multi-cash-payment.php', 'module' => 'finance', 'modules' => ['finance', 'finance_multi', 'vouchers'], 'fields' => ['amount', 'totalAmount', 'fromAccount', 'toAccount', 'mainAccount', 'items', 'bankTransfers', 'cheques', 'date', 'currency', 'exchangeRate']],
    'journal_vouchers'      => ['file' => 'journal-voucher.php', 'module' => 'journal', 'modules' => ['journal', 'finance'], 'fields' => ['lines', 'entries', 'items', 'totalDebit', 'totalCredit', 'date', 'currency', 'exchangeRate']],
    'checks'                => ['file' => 'checks.php', 'module' => 'finance', 'modules' => ['finance', 'vouchers', 'cheques'], 'fields' => ['amount', 'checkNo', 'chequeNo', 'dueDate', 'bankName', 'partyId', 'customerId', 'supplierId', 'status']],
    'transactions'          => ['file' => 'journal-voucher.php', 'module' => 'finance', 'modules' => ['finance', 'journal'], 'fields' => ['amount', 'debit', 'credit', 'accountId', 'date', 'type', 'reference']],
    'inbound_bank_receipts' => ['file' => 'inbound-receipts.php', 'module' => 'finance', 'modules' => ['finance', 'vouchers'], 'fields' => ['amount', 'reference', 'bankName', 'status', 'customerId', 'date']],
    'bank_reconciliations'  => ['file' => 'bank-reconciliation.php', 'module' => 'finance', 'modules' => ['finance'], 'fields' => ['stmt_amount', 'stmt_ref', 'stmt_date', 'status', 'matched_id']],
    'stock_transfers'       => ['file' => 'stock-transfer.php', 'module' => 'inventory', 'modules' => ['inventory'], 'fields' => ['items', 'fromWarehouse', 'toWarehouse', 'date', 'status']],
    'stock_transfers_v2'    => ['file' => 'stock-transfer.php', 'module' => 'inventory', 'modules' => ['inventory'], 'fields' => ['items', 'fromWarehouse', 'toWarehouse', 'date', 'status']],
    'frozen_stocktakes'     => ['file' => 'stocktake.php', 'module' => 'inventory', 'modules' => ['inventory'], 'fields' => ['items', 'warehouseId', 'date', 'status']],
    'payroll'               => ['file' => 'payroll.php', 'module' => 'finance', 'modules' => ['finance', 'hr'], 'fields' => ['amount', 'salary', 'netSalary', 'employeeId', 'month', 'date', 'items']],
    // Master Data & Governance Tables (definition fields only; runtime stock/balance recalculation unaffected)
    'customers'             => ['file' => 'customers.php', 'module' => 'customers', 'modules' => ['customers', 'master_data'], 'fields' => ['name', 'code', 'phone', 'mobile', 'email', 'address', 'creditLimit', 'openingBalance', 'blockOnBounced', 'priceTier', 'taxNo', 'status']],
    'suppliers'             => ['file' => 'suppliers.php', 'module' => 'suppliers', 'modules' => ['suppliers', 'master_data'], 'fields' => ['name', 'code', 'phone', 'mobile', 'email', 'address', 'openingBalance', 'creditLimit', 'taxNo', 'status']],
    'items'                 => ['file' => 'items.php', 'module' => 'inventory', 'modules' => ['inventory', 'master_data'], 'fields' => ['name', 'code', 'barcode', 'category', 'unit', 'price', 'sellingPrice', 'wholesalePrice', 'purchasePrice', 'cost', 'minPrice', 'taxRate', 'status']],
    'inventory_items'       => ['file' => 'items.php', 'module' => 'inventory', 'modules' => ['inventory', 'master_data'], 'fields' => ['name', 'code', 'barcode', 'category', 'unit', 'price', 'sellingPrice', 'purchasePrice', 'cost', 'status']],
    'inventory'             => ['file' => 'items.php', 'module' => 'inventory', 'modules' => ['inventory', 'master_data'], 'fields' => ['name', 'code', 'barcode', 'category', 'unit', 'price', 'sellingPrice', 'purchasePrice', 'cost', 'status']],
    'warehouses'            => ['file' => 'warehouses.php', 'module' => 'inventory', 'modules' => ['inventory', 'master_data'], 'fields' => ['name', 'code', 'location', 'branch', 'manager', 'status']],
    'categories'            => ['file' => 'items.php', 'module' => 'inventory', 'modules' => ['inventory', 'master_data'], 'fields' => ['name', 'code', 'parentId', 'status']],
    'accounts'              => ['file' => 'accounts.php', 'module' => 'accounts', 'modules' => ['accounts', 'master_data'], 'fields' => ['name', 'code', 'accountNo', 'type', 'parentId', 'openingBalance', 'currency', 'status']],
    'banks'                 => ['file' => 'banks.php', 'module' => 'accounts', 'modules' => ['accounts', 'finance', 'master_data'], 'fields' => ['name', 'accountNo', 'accountNumber', 'iban', 'currency', 'openingBalance', 'status']],
    'safes'                 => ['file' => 'safes.php', 'module' => 'accounts', 'modules' => ['accounts', 'finance', 'master_data'], 'fields' => ['name', 'code', 'currency', 'openingBalance', 'branch', 'status']],
    'employees'             => ['file' => 'employees.php', 'module' => 'users_roles', 'modules' => ['users_roles', 'hr', 'master_data'], 'fields' => ['name', 'phone', 'salary', 'role', 'department', 'status']],
    'partners'              => ['file' => 'partners.php', 'module' => 'accounts', 'modules' => ['accounts', 'master_data'], 'fields' => ['name', 'sharePercent', 'openingBalance', 'phone', 'status']],
    'users'                 => ['file' => 'users.php', 'module' => 'users_roles', 'modules' => ['users_roles'], 'extraFlags' => ['manage_roles'], 'fields' => ['username', 'fullName', 'role', 'roleId', 'permissions', 'screenButtons', 'status', 'active', 'password']],
    'roles'                 => ['file' => 'users.php', 'module' => 'users_roles', 'modules' => ['users_roles'], 'extraFlags' => ['manage_roles'], 'fields' => ['name', 'permissions', 'securityLevel', 'isSystem']],
    'settings'              => ['file' => 'settings.php', 'module' => 'settings', 'modules' => ['settings'], 'extraFlags' => ['settings_edit'], 'fields' => ['value', 'setting_value', 'companyName', 'taxRate', 'currency', 'exchangeRate']],
    'global_settings'       => ['file' => 'settings.php', 'module' => 'settings', 'modules' => ['settings'], 'extraFlags' => ['settings_edit'], 'fields' => ['setting_value', 'value', 'rate', 'primary', 'secondary']],
];
const ERP_GOV_LINE_KEYS = ['id', 'itemId', 'code', 'qty', 'quantity', 'price', 'unitPrice', 'cost', 'discount', 'total', 'unit', 'warehouseId', 'amount', 'transferNo', 'reference', 'chequeNo', 'checkNo', 'bankAccountId', 'fromBankAccountId', 'toBankAccountId', 'accountId', 'account', 'debit', 'credit', 'dueDate'];

function erpGovCanon($v) {
    if (is_array($v)) {
        $isList = array_keys($v) === range(0, count($v) - 1);
        if ($isList) return array_map(static function ($row) {
            if (!is_array($row)) return erpGovCanon($row);
            $o = []; foreach (ERP_GOV_LINE_KEYS as $k) if (array_key_exists($k, $row) && $row[$k] !== '' && $row[$k] !== null) $o[$k] = erpGovCanon($row[$k]);
            ksort($o); return $o;
        }, $v);
        $o = []; foreach ($v as $k => $x) $o[$k] = erpGovCanon($x); ksort($o); return $o;
    }
    if (is_bool($v) || $v === null) return $v;
    $s = trim((string)$v);
    if ($s !== '' && is_numeric(str_replace(',', '', $s))) return number_format((float)str_replace(',', '', $s), 2, '.', '');
    return $s;
}

function erpGovIsDeleted(?array $d): bool {
    if (!$d) return false;
    foreach (['deleted', 'isDeleted', 'is_deleted'] as $k) if (!empty($d[$k]) && $d[$k] !== '0' && $d[$k] !== 'false') return true;
    return false;
}

/** Classifies a write: create | edit | delete | none (only protected financial fields count as edit). */
function erpGovClassifyWrite(string $table, ?array $old, ?array $new): string {
    if ($old === null || erpGovIsDeleted($old)) return ($new === null || erpGovIsDeleted($new)) ? 'none' : 'create';
    if ($new !== null && !empty($new['wasSplit']) && empty($old['wasSplit'])) return 'split';
    if ($new === null || erpGovIsDeleted($new)) return 'delete';
    $fields = ERP_GOV_DOC_TABLES[$table]['fields'] ?? null;
    if (!$fields) return 'none';
    foreach ($fields as $f) {
        $a = array_key_exists($f, $old) ? erpGovCanon($old[$f]) : null;
        $b = array_key_exists($f, $new) ? erpGovCanon($new[$f]) : null;
        if (($a === null || $a === '' || $a === []) && ($b === null || $b === '' || $b === [])) continue;
        if (json_encode($a, JSON_UNESCAPED_UNICODE) !== json_encode($b, JSON_UNESCAPED_UNICODE)) return 'edit';
    }
    return 'none';
}

/** Explicit manager-delegated grant read from users.data (same semantics as permissions-manager.js). */
function erpGovUserHasGrant(PDO $pdo, int $tenantId, string $actor, string $table, string $action, bool $fresh = false): bool {
    static $cache = [];
    $ck = $tenantId . '|' . $actor;
    if ($fresh || PHP_SAPI === 'cli' || !isset($cache[$ck])) {
        $cache[$ck] = [];
        try {
            $st = $pdo->prepare("SELECT data FROM users WHERE tenant_id = ? AND (username = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.fullName')) = ?) AND (is_deleted = 0 OR is_deleted IS NULL) AND LOWER(COALESCE(status, 'active')) NOT IN ('suspended','inactive','disabled','blocked','deleted') LIMIT 1");
            $st->execute([$tenantId, $actor, $actor]);
            $cache[$ck] = json_decode((string)$st->fetchColumn(), true) ?: [];
        } catch (Throwable $e) {}
    }
    $u = $cache[$ck];
    if (empty($u)) return false;
    $meta = ERP_GOV_DOC_TABLES[$table] ?? ['file' => '', 'module' => '', 'modules' => []];
    if ($meta['file'] !== '' && !empty($u['viewOnlyScreens'][$meta['file']])) return false;
    if ($meta['file'] !== '' && isset($u['screenButtons'][$meta['file']][$action])) return $u['screenButtons'][$meta['file']][$action] === true;
    $mods = array_unique(array_merge(['all'], !empty($meta['modules']) ? $meta['modules'] : [$meta['module']]));
    $flags = [$action];
    foreach (($meta['extraFlags'] ?? []) as $ef) {
        if ($ef === 'settings_edit' && $action !== 'edit') continue;
        $flags[] = $ef;
    }
    foreach ($mods as $m) {
        if ($m === '') continue;
        foreach (array_unique($flags) as $fl) {
            if (!empty($u['permissions'][$m][$fl]) && $u['permissions'][$m][$fl] === true) return true;
        }
    }
    return false;
}

/**
 * Gate every server-side document write. Returns ['ok'=>bool,'kind'=>string,'reason'=>string].
 * Edit/delete of an existing financial document requires: authenticated actor AND (admin role OR explicit grant).
 * Every edit/delete (allowed or blocked) is written to the SHA-256 chained audit_trail_forensic with before/after.
 */
/**
 * Preventive Governance: Inter-party transfers & cheques (cust-/supp- -> cust-/supp-)
 * MUST specify recipient bank (toBank / toBankAccountId / checkBranch) on server too.
 */
function erpGovValidateSinglePaymentInterParty(?array $new): ?string {
    if (!$new || erpGovIsDeleted($new)) return null;
    $fromAcc = (string)($new['fromAccount'] ?? $new['fromAccountId'] ?? '');
    $toAcc   = (string)($new['toAccount'] ?? $new['toAccountId'] ?? '');
    if (!preg_match('/^(cust-|supp-)/i', $fromAcc) || !preg_match('/^(cust-|supp-)/i', $toAcc)) return null;
    foreach (($new['transfers'] ?? []) as $i => $tr) {
        if (!is_array($tr) || (float)($tr['amount'] ?? 0) <= 0) continue;
        $tb = trim((string)($tr['toBank'] ?? $tr['toBankAccountId'] ?? $tr['bankName'] ?? ''));
        if ($tb === '') return 'مرفوض (حوكمة وقائية): التحويل بين الأطراف السطر ' . ($i + 1) . ' يتطلب تحديد (إلى بنك المستلم) إجبارياً.';
    }
    foreach (($new['cheques'] ?? []) as $i => $ch) {
        if (!is_array($ch) || (float)($ch['amount'] ?? 0) <= 0) continue;
        $tb = trim((string)($ch['toBank'] ?? $ch['toBankAccountId'] ?? $ch['checkBranch'] ?? ''));
        if ($tb === '') return 'مرفوض (حوكمة وقائية): الشيك بين الأطراف السطر ' . ($i + 1) . ' يتطلب تحديد (إلى بنك المستفيد) إجبارياً.';
    }
    return null;
}

/**
 * Preventive Dependency Lock: blocks edit/delete on any invoice/doc that has subsequent linked operations
 * (GDN delivery notes, GRN receipts, returns, split children, or independent financial vouchers).
 * Allows immediate clean deletion when NO linked downstream operations exist.
 */
function erpGovCheckLinkedDependencies(PDO $pdo, int $tenantId, string $table, string $entityId, string $kind = 'delete', ?array $oldDoc = null): ?array {
    $docNo = trim($entityId);
    $vTables = ['single_payments', 'single_receipts', 'payments', 'receipts'];
    if ($docNo === '' || !in_array($table, array_merge(['sales_invoices', 'purchase_invoices'], $vTables), true)) return null;
    $links = [];
    $addLink = static function(string $type, string $no, string $date, string $detail, string $actionType = 'other') use (&$links): void {
        $k = $type . '|' . $no;
        if (!isset($links[$k])) $links[$k] = ['type' => $type, 'no' => $no ?: '---', 'date' => $date ?: '', 'detail' => $detail, 'action_type' => $actionType];
    };
    $matchRef = static function(array $refs, string $target): bool {
        foreach ($refs as $r) { $v = trim((string)$r); if ($v !== '' && $v === $target) return true; }
        return false;
    };
    $oldLinkedVoucher = trim((string)($oldDoc['linkedFinancialVoucherNo'] ?? ''));
    $isSelfVoucher = static function(array $d, string $vNo, string $targetDoc, string $autoKey, string $stmtPrefix) use ($oldLinkedVoucher): bool {
        if (!empty($d[$autoKey]) || !empty($d['autoGenerated'])) return true;
        if ($oldLinkedVoucher !== '' && $vNo === $oldLinkedVoucher) return true;
        $st = trim((string)($d['statement'] ?? ''));
        return ($st !== '' && strpos($st, $stmtPrefix . $targetDoc) !== false);
    };
    try {
        if ($table === 'sales_invoices') {
            $stD = $pdo->prepare("SELECT frontend_id, data FROM delivery_notes WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $stD->execute([$tenantId]);
            while ($r = $stD->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode((string)$r['data'], true);
                if (!is_array($d) || erpGovIsDeleted($d) || strtolower((string)($d['status'] ?? '')) === 'voided') continue;
                if ($matchRef([$d['invoiceNo'] ?? '', $d['relatedInvoice'] ?? '', $d['sourceDocNo'] ?? '', $d['originalInvoiceId'] ?? ''], $docNo)) {
                    $gNo = (string)($r['frontend_id'] ?: ($d['deliveryNo'] ?? $d['id'] ?? 'DLV'));
                    $addLink('إذن تسليم مخزني (GDN)', $gNo, (string)($d['date'] ?? $d['deliveryDate'] ?? ''), 'اذهب إلى شاشة تسليم المبيعات (المخزن) واعكس/ألغِ إذن التسليم أولاً لإرجاع الكمية للمخزن.', 'warehouse_sales');
                }
            }
            try {
                $stSr = $pdo->prepare("SELECT frontend_id, data FROM sales_returns WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stSr->execute([$tenantId]);
                while ($r = $stSr->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode((string)$r['data'], true);
                    if (!is_array($d) || erpGovIsDeleted($d) || !empty($d['reversed'])) continue;
                    if ($matchRef([$d['originalInvoiceId'] ?? '', $d['originalInvoiceNo'] ?? '', $d['invoiceNo'] ?? '', $d['refInvoice'] ?? ''], $docNo)) {
                        $rNo = (string)($r['frontend_id'] ?: ($d['returnNo'] ?? $d['id'] ?? 'SR'));
                        $addLink('مرتجع مبيعات', $rNo, (string)($d['date'] ?? ''), 'مرتبط بمرتجع مبيعات فعّال — يلزم إلغاء المرتجع أولاً.', 'hard_block');
                    }
                }
            } catch (Throwable $eSr) {}
            try {
                $gsKeysSr = ($tenantId === 1) ? ['t1_erp_sales_returns_v1', 'erp_sales_returns_v1'] : ["t{$tenantId}_erp_sales_returns_v1"];
                $phSr = implode(',', array_fill(0, count($gsKeysSr), '?'));
                $stGsSr = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN ({$phSr})");
                $stGsSr->execute($gsKeysSr);
                while ($gRow = $stGsSr->fetch(PDO::FETCH_ASSOC)) {
                    $arrSr = json_decode((string)$gRow['setting_value'], true);
                    if (!is_array($arrSr)) continue;
                    foreach ($arrSr as $d) {
                        if (!is_array($d) || erpGovIsDeleted($d) || !empty($d['reversed'])) continue;
                        if ($matchRef([$d['originalInvoiceId'] ?? '', $d['originalInvoiceNo'] ?? '', $d['invoiceNo'] ?? '', $d['refInvoice'] ?? ''], $docNo)) {
                            $rNo = (string)($d['returnNo'] ?? $d['id'] ?? 'SR');
                            $addLink('مرتجع مبيعات', $rNo, (string)($d['date'] ?? ''), 'مرتبط بمرتجع مبيعات فعّال — يلزم إلغاء المرتجع أولاً.', 'hard_block');
                        }
                    }
                }
            } catch (Throwable $eGsSr) {}
            foreach (['single_receipts' => 'سند قبض مالي', 'single_payments' => 'سند صرف مالي', 'receipts' => 'سند قبض متعدد'] as $ft => $lbl) {
                try {
                    $stF = $pdo->prepare("SELECT frontend_id, data FROM `{$ft}` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                    $stF->execute([$tenantId]);
                    while ($r = $stF->fetch(PDO::FETCH_ASSOC)) {
                        $d = json_decode((string)$r['data'], true);
                        if (!is_array($d) || erpGovIsDeleted($d)) continue;
                        if (!$matchRef([$d['againstInvoice'] ?? '', $d['linkedInvoice'] ?? '', $d['refInvoice'] ?? ''], $docNo)) continue;
                        $vNo = (string)($r['frontend_id'] ?: ($d['voucherNo'] ?? $d['id'] ?? 'R'));
                        $selfV = $isSelfVoucher($d, $vNo, $docNo, 'autoFromSales', 'تحصيل فاتورة مبيعات #');
                        if ($selfV) {
                            if ($kind === 'delete') $addLink('سداد على نفس الفاتورة', $vNo, (string)($d['date'] ?? ''), 'اضغط (تعديل) على الفاتورة ⬅ احذف/صفّر الدفعيات والشيكات والتحويلات ⬅ احفظ الفاتورة ⬅ ثم احذفها.', 'self_payment');
                        } else {
                            $addLink($lbl . ' مستقل', $vNo, (string)($d['date'] ?? ''), 'سند مالي مستقل — احذفه أو فك ارتباطه من السجل المالي أولاً.', 'external_voucher');
                        }
                    }
                } catch (Throwable $eF) {}
            }
            if ($kind === 'delete' && is_array($oldDoc)) {
                $oldPaid = (float)($oldDoc['paidAmount'] ?? $oldDoc['downPayment'] ?? 0);
                $oldCash = (float)($oldDoc['cashAmount'] ?? 0);
                $hasBt = !empty($oldDoc['bankTransfers']) && is_array($oldDoc['bankTransfers']) && array_sum(array_map(static fn($b) => (float)($b['amount'] ?? 0), $oldDoc['bankTransfers'])) > 0.001;
                $hasCh = !empty($oldDoc['cheques']) && is_array($oldDoc['cheques']) && array_sum(array_map(static fn($c) => (float)($c['amount'] ?? 0), $oldDoc['cheques'])) > 0.001;
                if ($oldPaid > 0.001 || $oldCash > 0.001 || $hasBt || $hasCh) {
                    $addLink('دفعيات مضمنة بالفاتورة', $oldLinkedVoucher ?: $docNo, (string)($oldDoc['date'] ?? ''), 'الفاتورة عليها سداد (نقدي/تحويلة/شيك) — اضغط (تعديل) على الفاتورة وامسح الدفعيات واحفظ، ثم احذف الفاتورة.', 'self_payment');
                }
            }
            try {
                $stCh = $pdo->prepare("SELECT frontend_id, data FROM checks WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stCh->execute([$tenantId]);
                while ($r = $stCh->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode((string)$r['data'], true);
                    if (!is_array($d) || erpGovIsDeleted($d)) continue;
                    if (!$matchRef([$d['refInvoice'] ?? '', $d['sourceRef'] ?? '', $d['invoiceNo'] ?? ''], $docNo)) continue;
                    $st = strtolower(trim((string)($d['status'] ?? '')));
                    $isPending = in_array($st, ['', 'issued', 'pending', 'in_portfolio', 'في الخزينة', 'في الخزنة', 'تحت التحصيل', 'برسم التحصيل'], true);
                    $cNo = (string)($d['checkNumber'] ?? $d['checkNo'] ?? $r['frontend_id'] ?? 'CHK');
                    if (!$isPending) {
                        $addLink('شيك محصّل/معالج', $cNo, (string)($d['dueDate'] ?? $d['date'] ?? ''), "حالة الشيك ({$d['status']}) تمنع التعديل أو الحذف قبل عكس تحصيل الشيك.");
                    } elseif ($kind === 'delete') {
                        $addLink('شيك مرتبط بالفاتورة', $cNo, (string)($d['dueDate'] ?? $d['date'] ?? ''), 'اضغط (تعديل) على الفاتورة واحذف الشيك ثم احفظ الفاتورة قبل حذفها.', 'self_payment');
                    }
                }
            } catch (Throwable $eCh) {}
            try {
                $stSp = $pdo->prepare("SELECT invoice_no, data FROM sales_invoices WHERE tenant_id = ? AND invoice_no LIKE ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stSp->execute([$tenantId, $docNo . '/%']);
                while ($r = $stSp->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode((string)$r['data'], true);
                    if (is_array($d) && !erpGovIsDeleted($d)) $addLink('فاتورة متفرعة (تقسيم)', (string)$r['invoice_no'], (string)($d['date'] ?? ''), 'نتجت عن تقسيم هذه الفاتورة — يلزم معالجتها أولاً.');
                }
            } catch (Throwable $eSp) {}
        } elseif ($table === 'purchase_invoices') {
            $stG = $pdo->prepare("SELECT invoice_no, frontend_id, data FROM purchase_invoices WHERE tenant_id = ? AND COALESCE(invoice_no, frontend_id, '') <> ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (COALESCE(invoice_no, frontend_id, '') LIKE 'GRN%' OR COALESCE(invoice_no, frontend_id, '') LIKE 'Z%' OR JSON_EXTRACT(data, '$.isGRN') = true)");
            $stG->execute([$tenantId, $docNo]);
            while ($r = $stG->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode((string)$r['data'], true);
                if (!is_array($d) || erpGovIsDeleted($d) || strtolower((string)($d['status'] ?? '')) === 'cancelled') continue;
                if ($matchRef([$d['originalInvoiceId'] ?? '', $d['originalInvoiceNo'] ?? '', $d['relatedInvoice'] ?? '', $d['parentInvoiceId'] ?? '', $d['purchaseInvoiceNo'] ?? ''], $docNo)) {
                    $gNo = (string)($r['invoice_no'] ?: ($d['receiptNo'] ?? $d['id'] ?? 'GRN'));
                    $addLink('إذن استلام مخزني (GRN)', $gNo, (string)($d['date'] ?? $d['receiptDate'] ?? ''), 'اذهب إلى شاشة استلام المشتريات (المخزن) واعكس/ألغِ إذن الاستلام أولاً.', 'warehouse_purchase');
                }
            }
            try {
                $stPr = $pdo->prepare("SELECT frontend_id, data FROM purchase_returns WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stPr->execute([$tenantId]);
                while ($r = $stPr->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode((string)$r['data'], true);
                    if (!is_array($d) || erpGovIsDeleted($d) || !empty($d['reversed'])) continue;
                    if ($matchRef([$d['originalInvoiceId'] ?? '', $d['originalInvoiceNo'] ?? '', $d['invoiceNo'] ?? '', $d['refInvoice'] ?? ''], $docNo)) {
                        $rNo = (string)($r['frontend_id'] ?: ($d['returnNo'] ?? $d['id'] ?? 'PR'));
                        $addLink('مرتجع مشتريات', $rNo, (string)($d['date'] ?? ''), 'مرتبط بمرتجع مشتريات فعّال — يلزم إلغاء المرتجع أولاً.', 'hard_block');
                    }
                }
            } catch (Throwable $ePr) {}
            try {
                $gsKeysPr = ($tenantId === 1) ? ['t1_erp_purchase_returns_v1', 'erp_purchase_returns_v1'] : ["t{$tenantId}_erp_purchase_returns_v1"];
                $phPr = implode(',', array_fill(0, count($gsKeysPr), '?'));
                $stGsPr = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN ({$phPr})");
                $stGsPr->execute($gsKeysPr);
                while ($gRow = $stGsPr->fetch(PDO::FETCH_ASSOC)) {
                    $arrPr = json_decode((string)$gRow['setting_value'], true);
                    if (!is_array($arrPr)) continue;
                    foreach ($arrPr as $d) {
                        if (!is_array($d) || erpGovIsDeleted($d) || !empty($d['reversed'])) continue;
                        if ($matchRef([$d['originalInvoiceId'] ?? '', $d['originalInvoiceNo'] ?? '', $d['invoiceNo'] ?? '', $d['refInvoice'] ?? ''], $docNo)) {
                            $rNo = (string)($d['returnNo'] ?? $d['id'] ?? 'PR');
                            $addLink('مرتجع مشتريات', $rNo, (string)($d['date'] ?? ''), 'مرتبط بمرتجع مشتريات فعّال — يلزم إلغاء المرتجع أولاً.', 'hard_block');
                        }
                    }
                }
            } catch (Throwable $eGsPr) {}
            foreach (['single_payments' => 'سند صرف مالي', 'payments' => 'سند صرف متعدد'] as $ft => $lbl) {
                try {
                    $stF = $pdo->prepare("SELECT frontend_id, data FROM `{$ft}` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                    $stF->execute([$tenantId]);
                    while ($r = $stF->fetch(PDO::FETCH_ASSOC)) {
                        $d = json_decode((string)$r['data'], true);
                        if (!is_array($d) || erpGovIsDeleted($d)) continue;
                        if (!$matchRef([$d['againstInvoice'] ?? '', $d['linkedInvoice'] ?? '', $d['refInvoice'] ?? ''], $docNo)) continue;
                        $vNo = (string)($r['frontend_id'] ?: ($d['voucherNo'] ?? $d['id'] ?? 'E'));
                        $selfV = $isSelfVoucher($d, $vNo, $docNo, 'autoFromPurchase', 'سداد فاتورة مشتريات #');
                        if ($selfV) {
                            if ($kind === 'delete') $addLink('سداد على نفس الفاتورة', $vNo, (string)($d['date'] ?? ''), 'اضغط (تعديل) على الفاتورة ⬅ احذف/صفّر الدفعيات والشيكات والتحويلات ⬅ احفظ الفاتورة ⬅ ثم احذفها.', 'self_payment');
                        } else {
                            $addLink($lbl . ' مستقل', $vNo, (string)($d['date'] ?? ''), 'سند صرف مستقل — احذفه أو فك ارتباطه من السجل المالي أولاً.', 'external_voucher');
                        }
                    }
                } catch (Throwable $eF) {}
            }
            if ($kind === 'delete' && is_array($oldDoc)) {
                $oldPaid = (float)($oldDoc['paidAmount'] ?? $oldDoc['downPayment'] ?? 0);
                $oldCash = (float)($oldDoc['cashAmount'] ?? 0);
                $hasBt = !empty($oldDoc['bankTransfers']) && is_array($oldDoc['bankTransfers']) && array_sum(array_map(static fn($b) => (float)($b['amount'] ?? 0), $oldDoc['bankTransfers'])) > 0.001;
                $hasCh = !empty($oldDoc['cheques']) && is_array($oldDoc['cheques']) && array_sum(array_map(static fn($c) => (float)($c['amount'] ?? 0), $oldDoc['cheques'])) > 0.001;
                if ($oldPaid > 0.001 || $oldCash > 0.001 || $hasBt || $hasCh) {
                    $addLink('دفعيات مضمنة بالفاتورة', $oldLinkedVoucher ?: $docNo, (string)($oldDoc['date'] ?? ''), 'الفاتورة عليها سداد (نقدي/تحويلة/شيك) — اضغط (تعديل) على الفاتورة وامسح الدفعيات واحفظ، ثم احذف الفاتورة.', 'self_payment');
                }
            }
            try {
                $stCh = $pdo->prepare("SELECT frontend_id, data FROM checks WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stCh->execute([$tenantId]);
                while ($r = $stCh->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode((string)$r['data'], true);
                    if (!is_array($d) || erpGovIsDeleted($d)) continue;
                    if (!$matchRef([$d['refInvoice'] ?? '', $d['sourceRef'] ?? '', $d['invoiceNo'] ?? ''], $docNo)) continue;
                    $st = strtolower(trim((string)($d['status'] ?? '')));
                    $isPending = in_array($st, ['', 'issued', 'pending', 'in_portfolio', 'في الخزينة', 'في الخزنة', 'تحت التحصيل', 'برسم التحصيل'], true);
                    $cNo = (string)($d['checkNumber'] ?? $d['checkNo'] ?? $r['frontend_id'] ?? 'CHK');
                    if (!$isPending) {
                        $addLink('شيك مصروف/معالج', $cNo, (string)($d['dueDate'] ?? $d['date'] ?? ''), "حالة الشيك ({$d['status']}) تمنع التعديل أو الحذف قبل عكس صرف الشيك.");
                    } elseif ($kind === 'delete') {
                        $addLink('شيك مرتبط بالفاتورة', $cNo, (string)($d['dueDate'] ?? $d['date'] ?? ''), 'اضغط (تعديل) على الفاتورة واحذف الشيك ثم احفظ الفاتورة قبل حذفها.', 'self_payment');
                    }
                }
            } catch (Throwable $eCh) {}
            try {
                $stSp = $pdo->prepare("SELECT invoice_no, data FROM purchase_invoices WHERE tenant_id = ? AND invoice_no LIKE ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stSp->execute([$tenantId, $docNo . '/%']);
                while ($r = $stSp->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode((string)$r['data'], true);
                    if (is_array($d) && !erpGovIsDeleted($d)) $addLink('فاتورة مشتريات متفرعة (تقسيم)', (string)$r['invoice_no'], (string)($d['date'] ?? ''), 'نتجت عن تقسيم هذه الفاتورة — يلزم معالجتها أولاً.');
                }
            } catch (Throwable $eSp) {}
        } elseif (in_array($table, $vTables, true)) {
            $refInvV = trim((string)($oldDoc['refInvoice'] ?? $oldDoc['againstInvoice'] ?? $oldDoc['linkedInvoice'] ?? ''));
            $isAutoV = !empty($oldDoc['autoFromSales']) || !empty($oldDoc['autoFromPurchase']) || !empty($oldDoc['autoGenerated']);
            try {
                $stChV = $pdo->prepare("SELECT frontend_id, data FROM checks WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stChV->execute([$tenantId]);
                while ($r = $stChV->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode((string)$r['data'], true);
                    if (!is_array($d) || erpGovIsDeleted($d)) continue;
                    $matchV = $matchRef([$d['voucherNo'] ?? '', $d['voucherId'] ?? '', $d['sourceDocNo'] ?? '', $d['sourceRef'] ?? ''], $docNo);
                    $matchInv = ($isAutoV && $refInvV !== '' && $matchRef([$d['refInvoice'] ?? '', $d['sourceRef'] ?? '', $d['invoiceNo'] ?? ''], $refInvV));
                    if (!$matchV && !$matchInv) continue;
                    $st = strtolower(trim((string)($d['status'] ?? '')));
                    $isPending = in_array($st, ['', 'issued', 'pending', 'in_portfolio', 'في الخزينة', 'في الخزنة', 'تحت التحصيل', 'برسم التحصيل'], true);
                    $cNo = (string)($d['checkNumber'] ?? $d['checkNo'] ?? $r['frontend_id'] ?? 'CHK');
                    if (!$isPending) {
                        $addLink('شيك محصّل/معالج', $cNo, (string)($d['dueDate'] ?? $d['date'] ?? ''), "حالة الشيك ({$d['status']}) تمنع حذف السند — اعكس الشيك من دورة الشيكات أولاً.", 'hard_block');
                    } elseif ($kind === 'delete') {
                        $addLink('شيك مرتبط بالسند', $cNo, (string)($d['dueDate'] ?? $d['date'] ?? ''), 'سيُحذف الشيك غير المحصّل المرتبط بالسند تلقائياً.', 'pending_check');
                    }
                }
            } catch (Throwable $eChV) {}
            try {
                $stBr = $pdo->prepare("SELECT frontend_id, data FROM bank_reconciliations WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stBr->execute([$tenantId]);
                while ($r = $stBr->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode((string)$r['data'], true);
                    if (!is_array($d) || erpGovIsDeleted($d)) continue;
                    $stB = strtolower(trim((string)($d['status'] ?? '')));
                    if (in_array($stB, ['matched', 'reconciled', 'approved'], true) && $matchRef([$d['matched_id'] ?? '', $d['voucherNo'] ?? '', $d['ref'] ?? ''], $docNo)) {
                        $addLink('تسوية بنكية معتمدة', (string)($r['frontend_id'] ?: ($d['stmt_ref'] ?? 'REC')), (string)($d['stmt_date'] ?? ''), 'السند مطابق في تسوية بنكية — ألغِ التسوية أولاً.', 'hard_block');
                    }
                }
            } catch (Throwable $eBr) {}
            if ($refInvV !== '') {
                foreach (['sales_invoices' => 'فاتورة مبيعات مرتبطة', 'purchase_invoices' => 'فاتورة مشتريات مرتبطة'] as $iTb => $iLbl) {
                    try {
                        $stIv = $pdo->prepare("SELECT invoice_no, data FROM `{$iTb}` WHERE tenant_id = ? AND (invoice_no = ? OR frontend_id = ?) AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1");
                        $stIv->execute([$tenantId, $refInvV, $refInvV]);
                        if ($rIv = $stIv->fetch(PDO::FETCH_ASSOC)) {
                            $dIv = json_decode((string)$rIv['data'], true) ?: [];
                            if (!erpGovIsDeleted($dIv)) {
                                $addLink($iLbl, $refInvV, (string)($dIv['date'] ?? ''), "سيُفك الارتباط وتُفتح مديونية الفاتورة ({$refInvV}) عند حذف السند.", 'linked_invoice');
                            }
                            break;
                        }
                    } catch (Throwable $eIv) {}
                }
            }
        }
    } catch (Throwable $e) {}
    if (empty($links)) return null;
    $list = array_values($links);
    $parts = array_map(static fn($x) => $x['type'] . ' (' . $x['no'] . ($x['date'] !== '' ? ' بتاريخ ' . $x['date'] : '') . ')', $list);
    $docLbl = in_array($table, $vTables, true) ? 'السند المالي' : (($table === 'purchase_invoices') ? 'فاتورة المشتريات' : 'فاتورة المبيعات');
    return [
        'reason' => "مرفوض (الأتمتة الذرية الوقائية): {$docLbl} ({$docNo}) مرتبطة بعمليات فعّالة: " . implode(' ، ', $parts) . " — يجب فك الارتباط أولاً.",
        'linked_docs' => $list
    ];
}

function erpGovernDocWrite(PDO $pdo, int $tenantId, string $table, ?array $old, ?array $new, string $entityId): array {
    if (!isset(ERP_GOV_DOC_TABLES[$table])) return ['ok' => true, 'kind' => 'none', 'reason' => ''];
    if ($table === 'single_payments') {
        $prevErr = erpGovValidateSinglePaymentInterParty($new);
        if ($prevErr !== null) {
            $whoP = resolveAuthenticatedErpActor($pdo, $tenantId);
            logForensicAudit($pdo, $tenantId, (string)($whoP['actor'] ?? 'anonymous'), 'BLOCKED_PREVENTIVE_BANK', $table, $entityId, $old, $new);
            return ['ok' => false, 'kind' => 'preventive_block', 'reason' => $prevErr];
        }
    }
    $kind = erpGovClassifyWrite($table, $old, $new);
    if ($kind === 'none' || $kind === 'create') return ['ok' => true, 'kind' => $kind, 'reason' => ''];
    if ($kind === 'edit' || $kind === 'delete') {
        $isPayOnlyEdit = false;
        if ($kind === 'edit' && in_array($table, ['sales_invoices', 'purchase_invoices'], true) && is_array($old) && is_array($new)) {
            $oldTot = round((float)($old['grandTotal'] ?? $old['total'] ?? $old['netTotal'] ?? 0), 2);
            $newTot = round((float)($new['grandTotal'] ?? $new['total'] ?? $new['netTotal'] ?? 0), 2);
            $oldItmCnt = is_array($old['items'] ?? null) ? count($old['items']) : 0;
            $newItmCnt = is_array($new['items'] ?? null) ? count($new['items']) : 0;
            $oldPaidAmt = (float)($old['paidAmount'] ?? $old['downPayment'] ?? $old['cashAmount'] ?? 0)
                + (is_array($old['bankTransfers'] ?? null) ? array_sum(array_map(static fn($b) => (float)($b['amount'] ?? 0), $old['bankTransfers'])) : 0)
                + (is_array($old['cheques'] ?? null) ? array_sum(array_map(static fn($c) => (float)($c['amount'] ?? 0), $old['cheques'])) : 0);
            $newPaidAmt = (float)($new['paidAmount'] ?? $new['downPayment'] ?? $new['cashAmount'] ?? 0)
                + (is_array($new['bankTransfers'] ?? null) ? array_sum(array_map(static fn($b) => (float)($b['amount'] ?? 0), $new['bankTransfers'])) : 0)
                + (is_array($new['cheques'] ?? null) ? array_sum(array_map(static fn($c) => (float)($c['amount'] ?? 0), $new['cheques'])) : 0);
            if ($oldPaidAmt > 0.001 && $newPaidAmt < $oldPaidAmt && abs($oldTot - $newTot) < 0.05 && $oldItmCnt === $newItmCnt) {
                $isPayOnlyEdit = true;
            }
        }
        $depRes = erpGovCheckLinkedDependencies($pdo, $tenantId, $table, $entityId, $kind, $old);
        if ($depRes !== null && $isPayOnlyEdit) {
            // Allow saving payment clearing/reduction even if a GRN/GDN exists; only block on cashed/collected cheques
            $hardLinks = array_values(array_filter($depRes['linked_docs'] ?? [], static fn($ld) => !in_array($ld['action_type'] ?? '', ['warehouse_sales', 'warehouse_purchase', 'self_payment', 'external_voucher'], true)));
            $depRes = empty($hardLinks) ? null : ['reason' => $depRes['reason'], 'linked_docs' => $hardLinks];
        }
        if ($depRes !== null && $kind === 'delete' && in_array($table, ['single_payments', 'single_receipts', 'payments', 'receipts'], true) && !empty($new['confirmedLinkedUnlink'])) {
            $hardVLinks = array_values(array_filter($depRes['linked_docs'] ?? [], static fn($ld) => ($ld['action_type'] ?? '') === 'hard_block'));
            $depRes = empty($hardVLinks) ? null : ['reason' => $depRes['reason'], 'linked_docs' => $hardVLinks];
        }
        if ($depRes !== null) {
            $whoD = resolveAuthenticatedErpActor($pdo, $tenantId);
            logForensicAudit($pdo, $tenantId, (string)($whoD['actor'] ?? 'anonymous'), 'BLOCKED_LINKED_' . strtoupper($kind), $table, $entityId, $old, $new);
            return ['ok' => false, 'kind' => 'linked_dependency', 'reason' => $depRes['reason'], 'linked_docs' => $depRes['linked_docs']];
        }
    }
    if ($kind === 'split') {
        $w = resolveAuthenticatedErpActor($pdo, $tenantId);
        if (empty($w['authenticated'])) return ['ok' => false, 'kind' => 'split', 'reason' => 'مرفوض: التقسيم يتطلب تسجيل دخول موثق.'];
        logForensicAudit($pdo, $tenantId, (string)$w['actor'], 'SPLIT', $table, $entityId, $old, ['wasSplit' => true]);
        return ['ok' => true, 'kind' => 'split', 'reason' => ''];
    }
    $who = resolveAuthenticatedErpActor($pdo, $tenantId);
    $actor = (string)($who['actor'] ?? 'anonymous');
    $ok = !empty($who['authenticated']) && (!empty($who['is_admin']) || erpGovUserHasGrant($pdo, $tenantId, $actor, $table, $kind));
    logForensicAudit($pdo, $tenantId, $actor ?: 'anonymous', ($ok ? '' : 'BLOCKED_') . strtoupper($kind), $table, $entityId, $old, $kind === 'delete' ? ['deleted' => true] : $new);
    if ($ok) return ['ok' => true, 'kind' => $kind, 'reason' => ''];
    $lbl = $kind === 'delete' ? 'الحذف' : 'التعديل';
    return ['ok' => false, 'kind' => $kind, 'reason' => empty($who['authenticated'])
        ? "مرفوض: {$lbl} يتطلب تسجيل دخول موثق."
        : "مرفوض: {$lbl} على مستند مرحّل مسموح للمدير فقط أو بتفويض صريح منه (المستخدم: {$actor})."];
}

/** DB-level immutability for the forensic chain (UPDATE/DELETE rejected by MySQL itself). */
function erpGovEnsureAuditImmutability(PDO $pdo): void {
    static $done = false; if ($done) return; $done = true;
    try {
        $has = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME IN ('trg_aud_forensic_no_upd','trg_aud_forensic_no_del')")->fetchColumn();
        if ($has >= 2) return;
        ensureGovernanceTables($pdo);
        $pdo->exec("DROP TRIGGER IF EXISTS trg_aud_forensic_no_upd");
        $pdo->exec("DROP TRIGGER IF EXISTS trg_aud_forensic_no_del");
        $pdo->exec("CREATE TRIGGER trg_aud_forensic_no_upd BEFORE UPDATE ON audit_trail_forensic FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_trail_forensic is immutable'");
        $pdo->exec("CREATE TRIGGER trg_aud_forensic_no_del BEFORE DELETE ON audit_trail_forensic FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_trail_forensic is immutable'");
    } catch (Throwable $e) {}
}
