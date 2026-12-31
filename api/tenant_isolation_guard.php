<?php
/**
 * ============================================================================
 * ELSAJANA / MAGAIEES ERP — Free Multi-Layer Database Tenant Isolation Shield
 * ============================================================================
 * 1. TenantGuardedPDO (extends PDO): runtime SQL isolation firewall that blocks
 *    unscoped UPDATE/DELETE (and audits/blocks SELECT) against strict tenant
 *    tables whenever `tenant_id` is missing outside authorized system contexts.
 * 2. Strict Host <-> Token Subdomain Binding: rejects cross-tenant API calls
 *    where a verified token from Company B is sent against Company A's subdomain.
 * 3. MySQL Engine-Level Immutability Triggers (BEFORE INSERT / BEFORE UPDATE):
 *    physically prevents tenant_id <= 0 / NULL inserts and cross-tenant row
 *    reassignment inside MySQL/MariaDB itself (SIGNAL SQLSTATE '45000').
 */

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'error' => 'Forbidden: internal isolation library'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!function_exists('magaiesStrictTenantTables')) {
    /**
     * Authoritative list of strict single-tenant operational & accounting tables.
     * Excludes global/auth/hybrid tables (tenants, users, global_settings,
     * guardian_owner_proposals, ui_preferences, saas_payments, saas_tickets,
     * deleted_tenant_subdomains) to guarantee zero false positives.
     */
    function magaiesStrictTenantTables(): array {
        return [
            'accounts',
            'alert_logs',
            'alert_settings',
            'approval_requests',
            'audit_logs',
            'audit_trail_forensic',
            'bank_reconciliations',
            'banks',
            'categories',
            'checks',
            'cost_centers',
            'customers',
            'delivery_notes',
            'doc_sequences',
            'employees',
            'financial_periods',
            'fiscal_periods',
            'fx_rate_history',
            'gl_entries',
            'inbound_bank_receipts',
            'inventory',
            'inventory_adjustments',
            'items',
            'jobs',
            'journal_vouchers',
            'partners',
            'payments',
            'payroll',
            'purchase_invoices',
            'purchase_receipts',
            'purchase_returns',
            'receipts',
            'reserved_sales',
            'roles',
            'safes',
            'sales_invoices',
            'sales_returns',
            'settings',
            'single_payments',
            'single_receipts',
            'sovereign_sync_epoch',
            'sovereign_sync_events',
            'stock_transfers',
            'suppliers',
            'warehouse_transfers',
            'warehouses',
        ];
    }
}

if (!function_exists('magaiesSystemDbScopeDepth')) {
    function &magaiesSystemDbScopeDepth(): int {
        static $depth = 0;
        return $depth;
    }
}

if (!function_exists('magaiesWithSystemDbScope')) {
    /**
     * Temporarily marks authorized SaaS Admin / migration / audit operations as
     * system-scoped so cross-tenant administrative queries are never blocked.
     */
    function magaiesWithSystemDbScope(callable $fn) {
        $depth = &magaiesSystemDbScopeDepth();
        $depth++;
        try {
            return $fn();
        } finally {
            $depth = max(0, $depth - 1);
        }
    }
}

if (!function_exists('magaiesIsSystemTenantBypassContext')) {
    function magaiesIsSystemTenantBypassContext(): bool {
        if (magaiesSystemDbScopeDepth() > 0) {
            return true;
        }
        if (PHP_SAPI === 'cli' && !defined('MAGAIES_FORCE_TEST_SQL_GUARD')) {
            return true;
        }
        $script = strtolower(basename((string)($_SERVER['SCRIPT_NAME'] ?? '')));
        $systemScripts = [
            'saas-admin.php',
            'deploy_webhook.php',
            'auto_ssl.php',
            'tenant_backup_api.php',
            'self_audit_engine.php',
            'tenant_isolation_audit.php',
            'login.php',
            'register.php',
            'auth.php',
        ];
        if (in_array($script, $systemScripts, true)) {
            return true;
        }
        $uri = strtolower((string)($_SERVER['REQUEST_URI'] ?? ''));
        if ($script === 'api_index.php' && (
            strpos($uri, '/tenants') !== false ||
            strpos($uri, '/saas') !== false ||
            strpos($uri, '/auth') !== false ||
            strpos($uri, '/admin') !== false
        )) {
            return true;
        }
        if (!empty($_SESSION['is_super_admin']) || !empty($_SESSION['saas_admin_auth'])) {
            return true;
        }
        return false;
    }
}

if (!function_exists('magaiesSqlGuardCheck')) {
    /**
     * Inspects SQL statements touching strict tenant tables and blocks/logs
     * unscoped operations missing `tenant_id`.
     */
    function magaiesSqlGuardCheck(string $sql, string $method = 'prepare'): void {
        static $tableRegex = null;
        if (magaiesIsSystemTenantBypassContext()) {
            return;
        }
        // Strip leading whitespace / SQL comments cleanly
        $trimmed = ltrim(preg_replace('/^\s*(?:\/\*.*?\*\/\s*|--[^\n]*\n\s*)+/s', '', $sql));
        if ($trimmed === '') {
            return;
        }
        if (!preg_match('/^(SELECT|UPDATE|DELETE)\b/i', $trimmed, $opMatch)) {
            return;
        }
        $op = strtoupper($opMatch[1]);
        // Never interfere with metadata / schema queries
        if (stripos($trimmed, 'INFORMATION_SCHEMA') !== false || stripos($trimmed, 'SHOW ') === 0) {
            return;
        }
        if ($tableRegex === null) {
            $tableRegex = '/\b(?:FROM|UPDATE|JOIN)\s+`?(' . implode('|', magaiesStrictTenantTables()) . ')`?\b/i';
        }
        if (!preg_match($tableRegex, $trimmed, $tblMatch)) {
            return;
        }
        // Query touches a strict tenant-owned table — check for `tenant_id`
        if (stripos($trimmed, 'tenant_id') !== false) {
            return;
        }

        $table = strtolower($tblMatch[1]);
        $script = (string)($_SERVER['SCRIPT_NAME'] ?? 'unknown');
        $snippet = preg_replace('/\s+/', ' ', substr($trimmed, 0, 180));
        error_log("[TENANT_SQL_GUARD] Unscoped {$op} without tenant_id on `{$table}` via {$method} in {$script}: {$snippet}");

        $mode = strtolower(trim((string)($_ENV['TENANT_SQL_GUARD_MODE'] ?? getenv('TENANT_SQL_GUARD_MODE') ?: 'enforce_writes')));
        $strictSelect = in_array($mode, ['enforce_all', 'strict'], true)
            || ((string)($_ENV['TENANT_SQL_GUARD_STRICT_SELECT'] ?? getenv('TENANT_SQL_GUARD_STRICT_SELECT') ?: '0') === '1');

        if ($mode === 'audit_only' || $mode === 'off') {
            return;
        }

        if ($op === 'UPDATE' || $op === 'DELETE' || ($op === 'SELECT' && $strictSelect)) {
            throw new RuntimeException("TENANT_ISOLATION_GUARD: Blocked unscoped {$op} without tenant_id on protected table `{$table}`");
        }
    }
}

if (!class_exists('TenantGuardedPDO')) {
    class TenantGuardedPDO extends PDO {
        #[\ReturnTypeWillChange]
        public function prepare($query, $options = []) {
            if (is_string($query)) {
                magaiesSqlGuardCheck($query, 'prepare');
            }
            return parent::prepare($query, is_array($options) ? $options : []);
        }

        #[\ReturnTypeWillChange]
        public function query($query, $fetchMode = null, ...$fetchModeArgs) {
            if (is_string($query)) {
                magaiesSqlGuardCheck($query, 'query');
            }
            if ($fetchMode === null) {
                return parent::query($query);
            }
            return parent::query($query, $fetchMode, ...$fetchModeArgs);
        }

        #[\ReturnTypeWillChange]
        public function exec($statement) {
            if (is_string($statement)) {
                magaiesSqlGuardCheck($statement, 'exec');
            }
            return parent::exec($statement);
        }
    }
}

if (!function_exists('magaiesEnforceHostTokenTenantBinding')) {
    /**
     * Strict Host <-> Token Binding:
     * When an HTTP request arrives on a tenant subdomain (e.g., amar.elsajana.com)
     * with an authenticated token belonging to a DIFFERENT tenant_id, blocks API
     * calls with HTTP 403 and prevents cross-tenant data access on web requests.
     *
     * @return bool true if binding is valid (or not a tenant subdomain); false if mismatched on web page
     */
    function magaiesEnforceHostTokenTenantBinding(?PDO $pdoConn, int $tokenTenantId, ?string $rawHost = null): bool {
        if ($tokenTenantId <= 0 || !$pdoConn || (PHP_SAPI === 'cli' && !defined('MAGAIES_FORCE_TEST_HOST_BINDING'))) {
            return true;
        }
        $script = strtolower(basename((string)($_SERVER['SCRIPT_NAME'] ?? '')));
        if (in_array($script, ['login.php', 'register.php', 'saas-admin.php', 'auto_ssl.php', 'deploy_webhook.php'], true)) {
            return true;
        }
        if (!function_exists('magaiesExtractTenantSubdomainFromHost')) {
            return true;
        }
        $sub = magaiesExtractTenantSubdomainFromHost($rawHost);
        if ($sub === '') {
            return true;
        }

        static $subTenantCache = [];
        if (!array_key_exists($sub, $subTenantCache)) {
            $resolvedHostTid = 0;
            try {
                $st = $pdoConn->prepare("SELECT id FROM tenants WHERE LOWER(TRIM(subdomain)) = ? LIMIT 1");
                $st->execute([$sub]);
                $resolvedHostTid = (int)($st->fetchColumn() ?: 0);
            } catch (\Throwable $e) {
                $resolvedHostTid = 0;
            }
            $subTenantCache[$sub] = $resolvedHostTid;
        }

        $hostTid = (int)$subTenantCache[$sub];
        if ($hostTid <= 0 || $hostTid === $tokenTenantId) {
            return true;
        }

        $uri = (string)($_SERVER['REQUEST_URI'] ?? '');
        error_log("[TENANT_HOST_BINDING_BLOCK] Cross-tenant mismatch: subdomain={$sub}(tid={$hostTid}) !== token(tid={$tokenTenantId}) script={$script} uri={$uri}");

        $scriptPath = strtolower((string)($_SERVER['SCRIPT_NAME'] ?? ''));
        $isApi = (strpos($scriptPath, '/api/') !== false || basename($scriptPath) === 'api_index.php');
        if ($isApi && !defined('MAGAIES_HOST_BINDING_NO_EXIT')) {
            if (!headers_sent()) {
                http_response_code(403);
                header('Content-Type: application/json; charset=UTF-8');
                header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            }
            echo json_encode([
                'success' => false,
                'code'    => 'TENANT_HOST_MISMATCH',
                'error'   => 'حماية العزل الأمني: التوكن المستخدم لا يتبع لشركة هذا النطاق الفرعي.'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        return false;
    }
}

if (!function_exists('magaiesInstallTenantTriggers')) {
    /**
     * Installs idempotent MySQL/MariaDB BEFORE INSERT & BEFORE UPDATE triggers on
     * every strict tenant-owned table so the DB engine itself physically rejects
     * NULL/<=0 tenant_id rows and cross-company tenant_id reassignment.
     */
    function magaiesInstallTenantTriggers(PDO $pdoConn, bool $dryRun = false): array {
        return magaiesWithSystemDbScope(function () use ($pdoConn, $dryRun) {
            $result = [
                'installed' => [],
                'already_present' => [],
                'skipped_no_table' => [],
                'skipped_legacy_zero_rows' => [],
                'errors' => [],
            ];

            $existingTables = $pdoConn->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            $tableMap = array_flip($existingTables ?: []);

            $existingTriggers = [];
            try {
                $stTrg = $pdoConn->query("SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()");
                foreach (($stTrg ? $stTrg->fetchAll(PDO::FETCH_COLUMN) : []) as $tn) {
                    $existingTriggers[strtolower((string)$tn)] = true;
                }
            } catch (\Throwable $e) {}

            foreach (magaiesStrictTenantTables() as $tbl) {
                if (!isset($tableMap[$tbl])) {
                    $result['skipped_no_table'][] = $tbl;
                    continue;
                }
                $col = $pdoConn->query("SHOW COLUMNS FROM `{$tbl}` LIKE 'tenant_id'")->fetch(PDO::FETCH_ASSOC);
                if (!$col) {
                    $result['skipped_no_table'][] = $tbl;
                    continue;
                }
                $colType = strtolower((string)($col['Type'] ?? ''));
                $isStringTenantCol = (strpos($colType, 'char') !== false || strpos($colType, 'text') !== false);
                $zeroWhere = $isStringTenantCol
                    ? "tenant_id IS NULL OR TRIM(tenant_id) = '' OR CAST(tenant_id AS SIGNED) <= 0"
                    : "tenant_id IS NULL OR tenant_id <= 0";
                $zeroCnt = (int)$pdoConn->query("SELECT COUNT(*) FROM `{$tbl}` WHERE {$zeroWhere}")->fetchColumn();
                if ($zeroCnt > 0) {
                    $result['skipped_legacy_zero_rows'][$tbl] = $zeroCnt;
                    continue;
                }

                $tiName = 'trg_' . substr($tbl, 0, 48) . '_ti_guard';
                $tuName = 'trg_' . substr($tbl, 0, 48) . '_tu_guard';

                $hasTi = isset($existingTriggers[strtolower($tiName)]);
                $hasTu = isset($existingTriggers[strtolower($tuName)]);

                if ($hasTi && $hasTu) {
                    $result['already_present'][] = $tbl;
                    continue;
                }

                if ($dryRun) {
                    $result['installed'][] = $tbl . ' (dry-run)';
                    continue;
                }

                $tiCond = $isStringTenantCol
                    ? "NEW.tenant_id IS NULL OR TRIM(NEW.tenant_id) = '' OR CAST(NEW.tenant_id AS SIGNED) <= 0"
                    : "NEW.tenant_id IS NULL OR NEW.tenant_id <= 0";
                $tuCond = $isStringTenantCol
                    ? "NEW.tenant_id IS NULL OR TRIM(NEW.tenant_id) = '' OR CAST(NEW.tenant_id AS SIGNED) <= 0 OR (CAST(OLD.tenant_id AS SIGNED) > 0 AND TRIM(NEW.tenant_id) <> TRIM(OLD.tenant_id))"
                    : "NEW.tenant_id IS NULL OR NEW.tenant_id <= 0 OR (OLD.tenant_id > 0 AND NEW.tenant_id <> OLD.tenant_id)";

                try {
                    if (!$hasTi) {
                        $sqlTi = "CREATE TRIGGER `{$tiName}` BEFORE INSERT ON `{$tbl}` FOR EACH ROW "
                            . "BEGIN "
                            . "IF {$tiCond} THEN "
                            . "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TENANT_ISOLATION_VIOLATION: tenant_id must be > 0'; "
                            . "END IF; "
                            . "END";
                        $pdoConn->exec($sqlTi);
                    }
                    if (!$hasTu) {
                        $sqlTu = "CREATE TRIGGER `{$tuName}` BEFORE UPDATE ON `{$tbl}` FOR EACH ROW "
                            . "BEGIN "
                            . "IF {$tuCond} THEN "
                            . "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TENANT_ISOLATION_VIOLATION: cannot clear or reassign tenant_id across companies'; "
                            . "END IF; "
                            . "END";
                        $pdoConn->exec($sqlTu);
                    }
                    $result['installed'][] = $tbl;
                } catch (\Throwable $e) {
                    $result['errors'][$tbl] = $e->getMessage();
                }
            }

            return $result;
        });
    }
}
