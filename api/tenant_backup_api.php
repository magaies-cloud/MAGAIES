<?php
/**
 * Per-Tenant Isolated SHA-256 Backup & Point-in-Time Restore Engine (2027)
 * Zero-Trust Admin-Only API: exports, verifies, and restores ONE tenant's rows
 * across all tenant-scoped tables without ever reading or mutating any other tenant.
 */
if (!defined('MAGAIES_TENANT_BACKUP_LIB')) {
    define('MAGAIES_TENANT_BACKUP_LIB', true);
}

function magaiesBackupSecret(): string {
    return (string)($_ENV['BACKUP_HMAC_SECRET'] ?? getenv('BACKUP_HMAC_SECRET') ?: ($_ENV['TOKEN_SECRET'] ?? getenv('TOKEN_SECRET') ?: 'MAGAIES_SOVEREIGN_BACKUP_HMAC_2027'));
}

function magaiesDiscoverTenantTables(PDO $pdo): array {
    $sql = "SELECT DISTINCT table_name FROM information_schema.columns
            WHERE table_schema = DATABASE() AND column_name = 'tenant_id'
            AND table_name NOT IN ('audit_trail_forensic','immunity_hash_chain','saas_audit_logs')
            ORDER BY table_name ASC";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN) ?: [];
}

function magaiesComputeBackupHashes(array $payloadCore): array {
    $canon = json_encode($payloadCore, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $sha256 = hash('sha256', $canon);
    $hmac = hash_hmac('sha256', $sha256, magaiesBackupSecret());
    return ['sha256' => $sha256, 'hmac' => $hmac, 'bytes' => strlen($canon)];
}

function magaiesExportTenantBackup(PDO $pdo, int $tenantId, string $actor = 'admin', ?array $onlyTables = null): array {
    $allTables = magaiesDiscoverTenantTables($pdo);
    $tables = $onlyTables ? array_values(array_intersect($allTables, $onlyTables)) : $allTables;
    $dump = [];
    $counts = [];
    $totalRows = 0;

    foreach ($tables as $tbl) {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $tbl)) continue;
        // Exclude generated columns from export so restore INSERT never fails on virtual/stored generated cols
        $colSt = $pdo->prepare("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND (EXTRA NOT LIKE '%GENERATED%' AND GENERATION_EXPRESSION = '') ORDER BY ordinal_position");
        $colSt->execute([$tbl]);
        $cols = $colSt->fetchAll(PDO::FETCH_COLUMN);
        if (!$cols) continue;
        $colSql = implode(',', array_map(fn($c) => "`$c`", $cols));
        $st = $pdo->prepare("SELECT $colSql FROM `$tbl` WHERE tenant_id = ?");
        $st->execute([$tenantId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        if ($rows) {
            $dump[$tbl] = $rows;
            $counts[$tbl] = count($rows);
            $totalRows += count($rows);
        }
    }

    $core = [
        'schema_version' => '2027.1',
        'tenant_id' => $tenantId,
        'exported_at' => gmdate('Y-m-d\TH:i:s\Z'),
        'exported_by' => $actor,
        'table_count' => count($dump),
        'total_rows' => $totalRows,
        'table_counts' => $counts,
        'tables' => $dump,
    ];
    $hashes = magaiesComputeBackupHashes($core);

    if (function_exists('logForensicAudit')) {
        logForensicAudit($pdo, $tenantId, $actor, 'TENANT_BACKUP_EXPORT', 'tenant_backup', "tenant:$tenantId", null, [
            'table_count' => $core['table_count'], 'total_rows' => $totalRows, 'sha256' => $hashes['sha256']
        ]);
    }

    return [
        'manifest' => $core,
        'integrity' => $hashes,
    ];
}

function magaiesVerifyTenantBackup(array $bundle, int $expectedTenantId): array {
    $manifest = $bundle['manifest'] ?? null;
    $integrity = $bundle['integrity'] ?? null;
    if (!is_array($manifest) || !is_array($integrity)) {
        return ['valid' => false, 'code' => 'MALFORMED_BUNDLE', 'error' => 'حزمة النسخة الاحتياطية غير صالحة'];
    }
    $bundleTid = (int)($manifest['tenant_id'] ?? 0);
    if ($bundleTid <= 0 || $bundleTid !== $expectedTenantId) {
        return ['valid' => false, 'code' => 'CROSS_TENANT_RESTORE_BLOCKED', 'error' => 'مرفوض: لا يمكن استرجاع نسخة احتياطية تخص شركة أخرى (عزل صفري)'];
    }
    $recalc = magaiesComputeBackupHashes($manifest);
    if (!hash_equals((string)($integrity['sha256'] ?? ''), $recalc['sha256'])) {
        return ['valid' => false, 'code' => 'SHA256_TAMPER_DETECTED', 'error' => 'تم اكتشاف تعديل أو تلف في محتوى النسخة الاحتياطية (فشل بصمة SHA-256)'];
    }
    if (!hash_equals((string)($integrity['hmac'] ?? ''), $recalc['hmac'])) {
        return ['valid' => false, 'code' => 'HMAC_SIGNATURE_INVALID', 'error' => 'توقيع الحماية HMAC غير مطابق'];
    }
    // Deep row-level tenant ownership check: ensure ZERO rows carry another tenant_id
    foreach (($manifest['tables'] ?? []) as $tbl => $rows) {
        if (!is_array($rows)) continue;
        foreach ($rows as $row) {
            if ((int)($row['tenant_id'] ?? 0) !== $expectedTenantId) {
                return ['valid' => false, 'code' => 'ROW_TENANT_CONTAMINATION', 'error' => "رفض أمني: سجل داخل $tbl لا يطابق رقم الشركة"];
            }
        }
    }
    return [
        'valid' => true,
        'tenant_id' => $bundleTid,
        'table_count' => count($manifest['tables'] ?? []),
        'total_rows' => (int)($manifest['total_rows'] ?? 0),
        'sha256' => $recalc['sha256'],
    ];
}

function magaiesRestoreTenantBackup(PDO $pdo, array $bundle, int $tenantId, string $actor = 'admin', bool $dryRun = true): array {
    $ver = magaiesVerifyTenantBackup($bundle, $tenantId);
    if (!$ver['valid']) {
        return ['status' => 'error', 'verification' => $ver];
    }
    $tables = $bundle['manifest']['tables'] ?? [];
    $allowedTables = array_flip(magaiesDiscoverTenantTables($pdo));
    $summary = ['dry_run' => $dryRun, 'tenant_id' => $tenantId, 'restored_tables' => [], 'restored_rows' => 0, 'sha256' => $ver['sha256']];

    if ($dryRun) {
        foreach ($tables as $tbl => $rows) {
            if (!isset($allowedTables[$tbl])) continue;
            $summary['restored_tables'][$tbl] = count($rows);
            $summary['restored_rows'] += count($rows);
        }
        return ['status' => 'ok', 'summary' => $summary];
    }

    $pdo->beginTransaction();
    try {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        foreach ($tables as $tbl => $rows) {
            if (!isset($allowedTables[$tbl]) || !preg_match('/^[a-zA-Z0-9_]+$/', $tbl)) continue;
            $colSt = $pdo->prepare("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND (EXTRA NOT LIKE '%GENERATED%' AND GENERATION_EXPRESSION = '')");
            $colSt->execute([$tbl]);
            $validCols = array_flip($colSt->fetchAll(PDO::FETCH_COLUMN));

            // Strictly delete ONLY this tenant's rows before reinserting
            $del = $pdo->prepare("DELETE FROM `$tbl` WHERE tenant_id = ?");
            $del->execute([$tenantId]);

            $inserted = 0;
            foreach ($rows as $row) {
                $filtered = array_intersect_key($row, $validCols);
                $filtered['tenant_id'] = $tenantId; // hard pin
                if (!$filtered) continue;
                $cols = array_keys($filtered);
                $colSql = implode(',', array_map(fn($c) => "`$c`", $cols));
                $ph = implode(',', array_fill(0, count($cols), '?'));
                $ins = $pdo->prepare("INSERT INTO `$tbl` ($colSql) VALUES ($ph)");
                $ins->execute(array_values($filtered));
                $inserted++;
            }
            $summary['restored_tables'][$tbl] = $inserted;
            $summary['restored_rows'] += $inserted;
        }
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        $pdo->commit();

        if (function_exists('logForensicAudit')) {
            logForensicAudit($pdo, $tenantId, $actor, 'TENANT_BACKUP_RESTORE', 'tenant_backup', "tenant:$tenantId", null, $summary);
        }
        return ['status' => 'ok', 'summary' => $summary];
    } catch (Throwable $e) {
        try { $pdo->exec("SET FOREIGN_KEY_CHECKS = 1"); } catch (Throwable $ignore) {}
        if ($pdo->inTransaction()) $pdo->rollBack();
        return ['status' => 'error', 'error' => $e->getMessage()];
    }
}

if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    require_once __DIR__ . '/db.php';
    require_once __DIR__ . '/erp_governance_lib.php';
    header('Content-Type: application/json; charset=UTF-8');

    $tid = function_exists('getCurrentTenantId') ? (int)getCurrentTenantId($pdo) : 0;
    if ($tid <= 0) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'error' => 'Unauthorized']);
        exit;
    }
    $actorInfo = resolveAuthenticatedErpActor($pdo, $tid);
    if (empty($actorInfo['is_admin'])) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'error' => 'صلاحية المدير العام مطلوبة لإدارة النسخ الاحتياطي المعزول']);
        exit;
    }
    $actor = (string)($actorInfo['actor'] ?? $actorInfo['username'] ?? 'admin');
    $action = $_GET['action'] ?? $_POST['action'] ?? 'export';
    $raw = file_get_contents('php://input');
    $body = $raw ? (json_decode($raw, true) ?: []) : [];
    if (!empty($body['action'])) $action = (string)$body['action'];

    if ($action === 'export') {
        $only = !empty($body['tables']) && is_array($body['tables']) ? $body['tables'] : null;
        $bundle = magaiesExportTenantBackup($pdo, $tid, $actor, $only);
        echo json_encode(['status' => 'ok', 'backup' => $bundle], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'verify') {
        $bundle = $body['backup'] ?? $body;
        $ver = magaiesVerifyTenantBackup(is_array($bundle) ? $bundle : [], $tid);
        if (!$ver['valid']) http_response_code(422);
        echo json_encode(['status' => $ver['valid'] ? 'ok' : 'error', 'verification' => $ver], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'restore') {
        $bundle = $body['backup'] ?? [];
        $dryRun = !(!empty($body['confirm']) && empty($body['dry_run']));
        $res = magaiesRestoreTenantBackup($pdo, is_array($bundle) ? $bundle : [], $tid, $actor, $dryRun);
        if (($res['status'] ?? '') !== 'ok') http_response_code(422);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error' => 'Unknown action']);
}
