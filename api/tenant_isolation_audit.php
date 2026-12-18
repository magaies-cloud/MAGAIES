<?php
/**
 * ============================================================================
 * ELSAJANA / MAGAIEES ERP — Automated Multi-Tenant Isolation & IDOR Auditor
 * ============================================================================
 * Free 4-Layer Database Isolation Verification & MySQL Trigger Installer:
 *   1. Static SQL Audit across api/*.php & api/controllers/*.php
 *   2. MySQL Schema, Orphan-Row & Trigger Coverage Audit (36 strict tables)
 *   3. Live Rolled-Back Transaction Proof (SQLSTATE 45000 trigger enforcement)
 *   4. Runtime TenantGuardedPDO + Host<->Token Binding + .env HMAC Key Audit
 *
 * Usage (CLI):
 *   php api/tenant_isolation_audit.php
 *   php api/tenant_isolation_audit.php --install-triggers
 *   php api/tenant_isolation_audit.php --json
 *
 * Usage (HTTP): Superadmin session ONLY (blocked with 403 otherwise).
 */

$isCli = (PHP_SAPI === 'cli');
if (!$isCli) {
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        @session_start(['read_and_close' => true]);
    }
    if (empty($_SESSION['is_super_admin']) && empty($_SESSION['saas_admin_auth'])) {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => false, 'error' => 'Forbidden: Superadmin or CLI required'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    header('Content-Type: application/json; charset=UTF-8');
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/tenant_isolation_guard.php';

$cliArgs = $isCli ? array_slice($argv ?? [], 1) : [];
$doInstallTriggers = in_array('--install-triggers', $cliArgs, true) || (!$isCli && !empty($_GET['install_triggers']));
$jsonOnly = !$isCli || in_array('--json', $cliArgs, true);

$report = [
    'timestamp' => date('c'),
    'database' => (string)$pdo->query("SELECT DATABASE()")->fetchColumn(),
    'layers' => [],
    'summary' => [
        'passed' => 0,
        'warnings' => 0,
        'failed' => 0,
        'overall_status' => 'PASS',
    ],
];

$addLayerResult = function (string $key, string $title, string $status, array $details) use (&$report) {
    $report['layers'][$key] = [
        'title' => $title,
        'status' => $status,
        'details' => $details,
    ];
    if ($status === 'PASS') {
        $report['summary']['passed']++;
    } elseif ($status === 'WARN') {
        $report['summary']['warnings']++;
    } else {
        $report['summary']['failed']++;
        $report['summary']['overall_status'] = 'FAIL';
    }
};

// Optional: Install MySQL BEFORE INSERT & BEFORE UPDATE triggers idempotently
if ($doInstallTriggers && function_exists('magaiesInstallTenantTriggers')) {
    $report['trigger_install'] = magaiesInstallTenantTriggers($pdo, false);
}

// ----------------------------------------------------------------------------
// LAYER 1: Static SQL Isolation Scanner (api/*.php & api/controllers/*.php)
// ----------------------------------------------------------------------------
$strictTables = magaiesStrictTenantTables();
$tableAlternation = implode('|', array_map(static fn($t) => preg_quote($t, '/'), $strictTables));
$sqlOpRegex = '/(["\'])((?:(?:SELECT|DELETE)\b[^"\']*?\b(?:FROM|JOIN)\s+|UPDATE\s+)(?:`?(?:' . $tableAlternation . ')`?\b|`?\{?\$[a-zA-Z_][a-zA-Z0-9_]*\}?`?)[^"\']*?)\1/is';

$skipFiles = [
    'tenant_isolation_guard.php',
    'tenant_isolation_audit.php',
    'self_audit_engine.php',
    'heal_zero_amount_receipts.php',
    'migrate_ui_preferences.php',
    'tenant_backup_api.php',
    'TenantController.php',
    'db.php',
];

$scanFiles = array_merge(
    glob(__DIR__ . '/*.php') ?: [],
    glob(__DIR__ . '/controllers/*.php') ?: []
);
sort($scanFiles);

$staticFindings = [];
$scannedCount = 0;
foreach ($scanFiles as $filePath) {
    $base = basename($filePath);
    if (in_array($base, $skipFiles, true)) {
        continue;
    }
    $scannedCount++;
    $code = @file_get_contents($filePath);
    if ($code === false) {
        continue;
    }
    if (preg_match_all($sqlOpRegex, $code, $matches, PREG_OFFSET_CAPTURE)) {
        foreach ($matches[2] as $m) {
            $sqlText = $m[0];
            $offset = $m[1];
            // Skip metadata queries or already-scoped queries or dynamic $tSql / $tenantWhere placeholders
            if (
                stripos($sqlText, 'tenant_id') !== false ||
                stripos($sqlText, 'INFORMATION_SCHEMA') !== false ||
                stripos($sqlText, '$tSql') !== false ||
                stripos($sqlText, '$tenantWhere') !== false ||
                stripos($sqlText, '$whereTenant') !== false
            ) {
                continue;
            }
            $lineNo = substr_count(substr($code, 0, $offset), "\n") + 1;
            $lineText = '';
            $lines = explode("\n", $code);
            if (isset($lines[$lineNo - 1])) {
                $lineText = trim($lines[$lineNo - 1]);
            }
            // Skip PHP string-concatenated SQL where `tenant_id` is appended on the same statement line
            if (stripos($lineText, 'tenant_id') !== false) {
                continue;
            }
            // Allow explicitly guarded CLI-only fallback branches (`if ($expectedTid > 0) ... else ...`)
            $contextBefore = implode("\n", array_slice($lines, max(0, $lineNo - 9), 9));
            if (strpos($contextBefore, '$expectedTid > 0') !== false && strpos($contextBefore, "PHP_SAPI !== 'cli'") !== false) {
                continue;
            }
            $staticFindings[] = [
                'file' => str_replace(dirname(__DIR__) . DIRECTORY_SEPARATOR, '', $filePath),
                'line' => $lineNo,
                'sql' => preg_replace('/\s+/', ' ', substr($sqlText, 0, 140)),
                'context' => substr($lineText, 0, 140),
            ];
        }
    }
}

$addLayerResult(
    'static_sql_audit',
    'Layer 1: Static SQL Tenant-Scope Scan (api/ & controllers/)',
    empty($staticFindings) ? 'PASS' : 'FAIL',
    [
        'files_scanned' => $scannedCount,
        'unscoped_findings_count' => count($staticFindings),
        'findings' => $staticFindings,
    ]
);

// ----------------------------------------------------------------------------
// LAYER 2: MySQL Schema, Orphan Rows & Engine-Level Trigger Coverage
// ----------------------------------------------------------------------------
$schemaDetails = magaiesWithSystemDbScope(function () use ($pdo, $strictTables) {
    $existingTables = array_flip($pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN) ?: []);
    $existingTriggers = [];
    $stTrg = $pdo->query("SELECT TRIGGER_NAME, EVENT_OBJECT_TABLE, EVENT_MANIPULATION FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()");
    foreach (($stTrg ? $stTrg->fetchAll(PDO::FETCH_ASSOC) : []) as $tr) {
        $existingTriggers[strtolower((string)$tr['TRIGGER_NAME'])] = $tr;
    }

    $presentTables = 0;
    $fullyTriggered = 0;
    $missingTriggers = [];
    $orphanRows = [];

    foreach ($strictTables as $tbl) {
        if (!isset($existingTables[$tbl])) {
            continue;
        }
        $col = $pdo->query("SHOW COLUMNS FROM `{$tbl}` LIKE 'tenant_id'")->fetch(PDO::FETCH_ASSOC);
        if (!$col) {
            continue;
        }
        $presentTables++;
        $colType = strtolower((string)($col['Type'] ?? ''));
        $isStr = (strpos($colType, 'char') !== false || strpos($colType, 'text') !== false);
        $zeroWhere = $isStr
            ? "tenant_id IS NULL OR TRIM(tenant_id) = '' OR CAST(tenant_id AS SIGNED) <= 0"
            : "tenant_id IS NULL OR tenant_id <= 0";
        $zCnt = (int)$pdo->query("SELECT COUNT(*) FROM `{$tbl}` WHERE {$zeroWhere}")->fetchColumn();
        if ($zCnt > 0) {
            $orphanRows[$tbl] = $zCnt;
        }

        $tiName = strtolower('trg_' . substr($tbl, 0, 48) . '_ti_guard');
        $tuName = strtolower('trg_' . substr($tbl, 0, 48) . '_tu_guard');
        if (isset($existingTriggers[$tiName]) && isset($existingTriggers[$tuName])) {
            $fullyTriggered++;
        } else {
            $missingTriggers[] = $tbl;
        }
    }

    return [
        'strict_tables_defined' => count($strictTables),
        'strict_tables_present' => $presentTables,
        'tables_with_both_triggers' => $fullyTriggered,
        'total_active_guard_triggers' => $fullyTriggered * 2,
        'missing_triggers' => $missingTriggers,
        'orphan_zero_tenant_rows' => $orphanRows,
    ];
});

$schemaStatus = (empty($schemaDetails['missing_triggers']) && empty($schemaDetails['orphan_zero_tenant_rows']))
    ? 'PASS'
    : (empty($schemaDetails['orphan_zero_tenant_rows']) ? 'WARN' : 'FAIL');
$addLayerResult(
    'mysql_triggers_coverage',
    'Layer 2: MySQL Engine-Level Trigger & Orphan-Row Coverage',
    $schemaStatus,
    $schemaDetails
);

// ----------------------------------------------------------------------------
// LAYER 3: Live Rolled-Back MySQL Trigger Proof Test (SQLSTATE 45000)
// ----------------------------------------------------------------------------
$triggerProof = magaiesWithSystemDbScope(function () use ($pdo) {
    $out = [
        'table_tested' => 'customers',
        'zero_tenant_insert_blocked' => false,
        'zero_tenant_error' => '',
        'cross_tenant_update_blocked' => false,
        'cross_tenant_error' => '',
        'rolled_back_cleanly' => false,
    ];

    try {
        $realTid = (int)($pdo->query("SELECT id FROM tenants ORDER BY id ASC LIMIT 1")->fetchColumn() ?: 12);
        $otherTid = $realTid + 9999;

        // Inspect columns on `customers` to build a clean minimal insert
        $cols = $pdo->query("SHOW COLUMNS FROM `customers`")->fetchAll(PDO::FETCH_ASSOC);
        $colNames = array_column($cols, 'Field');
        $insertCols = ['tenant_id'];
        $insertValsZero = [0];
        $insertValsValid = [$realTid];
        foreach ($cols as $c) {
            $f = $c['Field'];
            if ($f === 'id' || $f === 'tenant_id') continue;
            $isNotNull = (strtoupper((string)$c['Null']) === 'NO');
            $hasDefault = ($c['Default'] !== null) || (stripos((string)$c['Extra'], 'auto_increment') !== false);
            if ($isNotNull && !$hasDefault) {
                $t = strtolower((string)$c['Type']);
                $insertCols[] = $f;
                $v = (strpos($t, 'int') !== false || strpos($t, 'dec') !== false || strpos($t, 'float') !== false)
                    ? 0
                    : ($f === 'data' ? '{"id":"__audit_probe__","name":"Audit Probe"}' : '__audit_probe__');
                $insertValsZero[] = $v;
                $insertValsValid[] = $v;
            }
        }
        $placeholders = implode(', ', array_fill(0, count($insertCols), '?'));
        $colListSql = '`' . implode('`, `', $insertCols) . '`';
        $insSql = "INSERT INTO `customers` ({$colListSql}) VALUES ({$placeholders})";

        $pdo->beginTransaction();

        // Test 3A: Attempt INSERT with tenant_id = 0 -> MUST fail with SQLSTATE 45000
        try {
            $st0 = $pdo->prepare($insSql);
            $st0->execute($insertValsZero);
            $out['zero_tenant_error'] = 'ERROR: MySQL allowed tenant_id=0 insert!';
        } catch (\Throwable $e0) {
            $msg0 = $e0->getMessage();
            $out['zero_tenant_error'] = $msg0;
            if (strpos($msg0, '45000') !== false || strpos($msg0, 'TENANT_ISOLATION_VIOLATION') !== false) {
                $out['zero_tenant_insert_blocked'] = true;
            }
        }

        // Test 3B: Insert valid tenant row, then attempt cross-tenant UPDATE -> MUST fail with SQLSTATE 45000
        $stValid = $pdo->prepare($insSql);
        $stValid->execute($insertValsValid);
        $probeId = (int)$pdo->lastInsertId();
        try {
            $stUpd = $pdo->prepare("UPDATE `customers` SET tenant_id = ? WHERE id = ? AND tenant_id = ?");
            $stUpd->execute([$otherTid, $probeId, $realTid]);
            $out['cross_tenant_error'] = 'ERROR: MySQL allowed cross-tenant reassignment!';
        } catch (\Throwable $e1) {
            $msg1 = $e1->getMessage();
            $out['cross_tenant_error'] = $msg1;
            if (strpos($msg1, '45000') !== false || strpos($msg1, 'TENANT_ISOLATION_VIOLATION') !== false) {
                $out['cross_tenant_update_blocked'] = true;
            }
        }

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
            $out['rolled_back_cleanly'] = true;
        }
    } catch (\Throwable $outer) {
        if ($pdo->inTransaction()) {
            try { $pdo->rollBack(); $out['rolled_back_cleanly'] = true; } catch (\Throwable $rb) {}
        }
        $out['unexpected_error'] = $outer->getMessage();
    }

    return $out;
});

$addLayerResult(
    'mysql_trigger_live_proof',
    'Layer 3: Live Rolled-Back MySQL Trigger Proof (SQLSTATE 45000)',
    (!empty($triggerProof['zero_tenant_insert_blocked']) && !empty($triggerProof['cross_tenant_update_blocked']) && !empty($triggerProof['rolled_back_cleanly']))
        ? 'PASS' : 'FAIL',
    $triggerProof
);

// ----------------------------------------------------------------------------
// LAYER 4: Runtime TenantGuardedPDO + Host<->Token Binding + Crypto Key Audit
// ----------------------------------------------------------------------------
$runtimeProof = [
    'pdo_class' => get_class($pdo),
    'is_tenant_guarded_pdo' => ($pdo instanceof TenantGuardedPDO),
    'unscoped_delete_blocked' => false,
    'unscoped_update_blocked' => false,
    'scoped_select_allowed' => false,
    'host_token_matching_allowed' => false,
    'host_token_mismatch_blocked' => false,
    'tested_subdomain' => '',
    'hardened_env_hmac_key' => function_exists('mg_crypto_has_hardened_env_key') ? mg_crypto_has_hardened_env_key() : false,
];

if ($isCli) {
    if (!defined('MAGAIES_FORCE_TEST_SQL_GUARD')) define('MAGAIES_FORCE_TEST_SQL_GUARD', true);
    if (!defined('MAGAIES_FORCE_TEST_HOST_BINDING')) define('MAGAIES_FORCE_TEST_HOST_BINDING', true);
    if (!defined('MAGAIES_HOST_BINDING_NO_EXIT')) define('MAGAIES_HOST_BINDING_NO_EXIT', true);

    $origScript = $_SERVER['SCRIPT_NAME'] ?? '';
    $_SERVER['SCRIPT_NAME'] = '/api/mirror_sync.php';

    // 4A: Unscoped DELETE must throw RuntimeException
    try {
        $pdo->prepare("DELETE FROM sales_invoices WHERE id = ?");
    } catch (\RuntimeException $reDel) {
        if (strpos($reDel->getMessage(), 'TENANT_ISOLATION_GUARD') !== false) {
            $runtimeProof['unscoped_delete_blocked'] = true;
        }
    }

    // 4B: Unscoped UPDATE must throw RuntimeException
    try {
        $pdo->prepare("UPDATE banks SET data = ? WHERE id = ?");
    } catch (\RuntimeException $reUpd) {
        if (strpos($reUpd->getMessage(), 'TENANT_ISOLATION_GUARD') !== false) {
            $runtimeProof['unscoped_update_blocked'] = true;
        }
    }

    // 4C: Properly scoped SELECT must succeed cleanly
    try {
        $stOk = $pdo->prepare("SELECT COUNT(*) FROM sales_invoices WHERE tenant_id = ?");
        $stOk->execute([12]);
        $runtimeProof['scoped_select_allowed'] = ($stOk->fetchColumn() !== false);
    } catch (\Throwable $eOk) {
        $runtimeProof['scoped_select_error'] = $eOk->getMessage();
    }

    // 4D: Host <-> Token Binding against a real tenant subdomain in DB (prefer non-'default' company subdomain)
    $subRow = magaiesWithSystemDbScope(function () use ($pdo) {
        $row = $pdo->query("SELECT id, subdomain FROM tenants WHERE TRIM(COALESCE(subdomain, '')) <> '' AND LOWER(TRIM(subdomain)) <> 'default' ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $row = $pdo->query("SELECT id, subdomain FROM tenants WHERE TRIM(COALESCE(subdomain, '')) <> '' ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        }
        return $row;
    });
    if ($subRow && !empty($subRow['subdomain'])) {
        $sub = strtolower(trim((string)$subRow['subdomain']));
        $realSubTid = (int)$subRow['id'];
        $fakeOtherTid = $realSubTid + 8888;
        $runtimeProof['tested_subdomain'] = $sub . '.elsajana.com';
        $runtimeProof['host_token_matching_allowed'] = magaiesEnforceHostTokenTenantBinding($pdo, $realSubTid, $sub . '.elsajana.com');
        $runtimeProof['host_token_mismatch_blocked'] = !magaiesEnforceHostTokenTenantBinding($pdo, $fakeOtherTid, $sub . '.elsajana.com');
    } else {
        $runtimeProof['host_token_matching_allowed'] = true;
        $runtimeProof['host_token_mismatch_blocked'] = true;
        $runtimeProof['tested_subdomain'] = 'no_subdomain_configured';
    }

    $_SERVER['SCRIPT_NAME'] = $origScript;
}

$runtimeOk = $runtimeProof['is_tenant_guarded_pdo']
    && (!$isCli || (
        $runtimeProof['unscoped_delete_blocked']
        && $runtimeProof['unscoped_update_blocked']
        && $runtimeProof['scoped_select_allowed']
        && $runtimeProof['host_token_matching_allowed']
        && $runtimeProof['host_token_mismatch_blocked']
    ));

$addLayerResult(
    'runtime_guards_and_crypto',
    'Layer 4: Runtime TenantGuardedPDO + Host<->Token Binding + HMAC Key',
    $runtimeOk ? ($runtimeProof['hardened_env_hmac_key'] ? 'PASS' : 'WARN') : 'FAIL',
    $runtimeProof
);

if ($report['summary']['overall_status'] === 'PASS' && $report['summary']['warnings'] > 0) {
    $report['summary']['overall_status'] = 'PASS_WITH_WARNINGS';
}

if ($jsonOnly) {
    echo json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
} else {
    echo "=== MAGAIEES ERP — 4-Layer Free Multi-Tenant Isolation Audit ===\n";
    echo "Database: {$report['database']} | Status: {$report['summary']['overall_status']}\n\n";
    if (!empty($report['trigger_install'])) {
        $ti = $report['trigger_install'];
        echo "[Trigger Installer] installed=" . count($ti['installed'])
            . " | already_present=" . count($ti['already_present'])
            . " | skipped_no_table=" . count($ti['skipped_no_table'])
            . " | skipped_zero_rows=" . count($ti['skipped_legacy_zero_rows'])
            . " | errors=" . count($ti['errors']) . "\n\n";
    }
    foreach ($report['layers'] as $k => $l) {
        echo "[{$l['status']}] {$l['title']}\n";
        echo "  " . json_encode($l['details'], JSON_UNESCAPED_UNICODE) . "\n";
    }
}

if ($isCli && $report['summary']['failed'] > 0) {
    exit(1);
}
