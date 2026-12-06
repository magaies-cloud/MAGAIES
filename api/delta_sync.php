<?php
/**
 * Magaies ERP 2027 — True Delta Sync & Idempotent Mutation API
 * - Strict zero-trust tenant authentication (fail-closed HTTP 401)
 * - Non-blocking session_start(['read_and_close' => true]) + Gzip compression
 * - GET  ?action=pull&since=<ISO|MYSQL>&tables=sales_invoices,...&limit=200
 * - POST ?action=push { idempotency_key, table, op, record_id, data }
 *   with sync_idempotency_keys replay protection + erpGovernDocWrite() enforcement
 */
ini_set('display_errors', '0');
error_reporting(E_ALL);

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    @session_start(['read_and_close' => true]);
}

if (
    !headers_sent()
    && stripos($_SERVER['SERVER_SOFTWARE'] ?? '', 'nginx') === false
    && extension_loaded('zlib')
    && !ini_get('zlib.output_compression')
    && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false
    && !in_array('ob_gzhandler', ob_list_handlers(), true)
) {
    @ob_start('ob_gzhandler');
}

if (!headers_sent()) {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, Idempotency-Key, X-Idempotency-Key, X-Tenant-Id, X-Requested-With');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/erp_governance_lib.php';

function deltaSyncRespond(array $payload, int $status = 200): void {
    if (!headers_sent()) {
        http_response_code($status);
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function deltaSyncEnsureIdempotencyTable(PDO $pdo): void {
    static $ready = false;
    if ($ready) return;
    $ready = true;
    $pdo->exec("CREATE TABLE IF NOT EXISTS sync_idempotency_keys (
        tenant_id INT NOT NULL,
        idempotency_key VARCHAR(128) NOT NULL,
        response_json LONGTEXT NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (tenant_id, idempotency_key),
        KEY idx_sync_idem_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function deltaSyncWhitelist(): array {
    return [
        'sales_invoices'    => true,
        'purchase_invoices' => true,
        'customers'         => true,
        'suppliers'         => true,
        'items'             => true,
        'single_payments'   => true,
        'single_receipts'   => true,
        'payments'          => true,
        'receipts'          => true,
        'journal_vouchers'  => true,
        'checks'            => true,
        'delivery_notes'    => true,
        'warehouses'        => true,
        'accounts'          => true,
        'safes'             => true,
        'banks'             => true,
        'categories'        => true,
        'partners'          => true,
        'employees'         => true,
        'reserved_sales'    => true,
        'payroll'           => true,
        'inventory'         => true,
    ];
}

function deltaSyncTableColumns(PDO $pdo, string $table): array {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll(PDO::FETCH_COLUMN);
        $cache[$table] = array_flip($cols ?: []);
    } catch (Throwable $e) {
        $cache[$table] = [];
    }
    return $cache[$table];
}

function deltaSyncNormalizeSince(?string $raw): string {
    $raw = trim((string)$raw);
    if ($raw === '' || $raw === '0') {
        return '1970-01-01 00:00:00';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $raw)) {
        return $raw;
    }
    $ts = strtotime($raw);
    if ($ts === false || $ts <= 0) {
        return '1970-01-01 00:00:00';
    }
    return date('Y-m-d H:i:s', $ts);
}

function deltaSyncRowIsDeleted(array $row, ?array $decoded): bool {
    if (!empty($row['is_deleted']) && (int)$row['is_deleted'] === 1) return true;
    if (is_array($decoded)) {
        foreach (['deleted', 'isDeleted', 'is_deleted'] as $k) {
            if (!empty($decoded[$k]) && $decoded[$k] !== '0' && $decoded[$k] !== 'false') return true;
        }
    }
    return false;
}

// Parse JSON body early if POST
$rawBody = '';
$inputData = null;
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'POST') {
    $rawBody = (string)file_get_contents('php://input');
    if ($rawBody !== '') {
        $decoded = json_decode($rawBody, true);
        if (is_array($decoded)) {
            $inputData = $decoded;
        }
    }
}

// Strict fail-closed authentication
$tenantId = (int)resolveCurrentTenantId($pdo, is_array($inputData) ? $inputData : null);
if ($tenantId <= 0) {
    deltaSyncRespond([
        'success' => false,
        'error' => 'Unauthorized: tenant authentication required',
    ], 401);
}

$action = strtolower(trim((string)($_GET['action'] ?? ($inputData['action'] ?? ($method === 'POST' ? 'push' : 'pull')))));
$whitelist = deltaSyncWhitelist();

// =========================================================================
// GET ?action=pull&since=<ISO_OR_MYSQL_TS>&tables=sales_invoices,...
// =========================================================================
if ($action === 'pull') {
    if ($method !== 'GET' && $method !== 'POST') {
        deltaSyncRespond(['success' => false, 'error' => 'Method not allowed'], 405);
    }

    $sinceRaw = (string)($_GET['since'] ?? ($inputData['since'] ?? ''));
    $since = deltaSyncNormalizeSince($sinceRaw);

    $tablesParam = $_GET['tables'] ?? ($inputData['tables'] ?? 'sales_invoices,purchase_invoices,customers,suppliers,items');
    $reqTables = is_array($tablesParam)
        ? $tablesParam
        : array_filter(array_map('trim', explode(',', (string)$tablesParam)));

    $validTables = [];
    foreach ($reqTables as $t) {
        $t = strtolower(trim((string)$t));
        if ($t !== '' && isset($whitelist[$t])) {
            $validTables[$t] = true;
        }
    }
    $validTables = array_keys($validTables);
    if (empty($validTables)) {
        deltaSyncRespond(['success' => false, 'error' => 'No valid whitelisted tables specified'], 400);
    }

    $limit = (int)($_GET['limit'] ?? ($inputData['limit'] ?? 200));
    if ($limit < 1) $limit = 1;
    if ($limit > 500) $limit = 500;
    $afterId = max(0, (int)($_GET['after_id'] ?? ($inputData['after_id'] ?? 0)));

    $serverTime = (string)$pdo->query("SELECT DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')")->fetchColumn();
    if ($serverTime === '') $serverTime = date('Y-m-d H:i:s');

    $tablesOut = [];
    $changedMap = [];
    $deletedMap = [];
    $anyHasMore = false;

    foreach ($validTables as $tbl) {
        $cols = deltaSyncTableColumns($pdo, $tbl);
        if (empty($cols) || !isset($cols['tenant_id']) || !isset($cols['data'])) {
            continue;
        }
        $hasUpdated = isset($cols['updated_at']);
        $hasCreated = isset($cols['created_at']);
        $hasFrontendId = isset($cols['frontend_id']);
        $hasIsDeleted = isset($cols['is_deleted']);

        if ($hasUpdated && $hasCreated) {
            $tsExpr = "COALESCE(updated_at, created_at)";
        } elseif ($hasUpdated) {
            $tsExpr = "updated_at";
        } elseif ($hasCreated) {
            $tsExpr = "created_at";
        } else {
            continue;
        }

        $selectCols = [
            'id',
            $hasFrontendId ? 'frontend_id' : 'NULL AS frontend_id',
            'data',
            $hasIsDeleted ? 'is_deleted' : '0 AS is_deleted',
            "{$tsExpr} AS sync_ts",
        ];

        $fetchLimit = $limit + 1;
        $whereSql = "tenant_id = ? AND ({$tsExpr} > ?" . ($afterId > 0 ? " OR ({$tsExpr} = ? AND id > ?)" : "") . ")";
        $params = [$tenantId, $since];
        if ($afterId > 0) {
            $params[] = $since;
            $params[] = $afterId;
        }
        $sql = "SELECT " . implode(', ', $selectCols) . " FROM `{$tbl}` WHERE {$whereSql} ORDER BY {$tsExpr} ASC, id ASC LIMIT {$fetchLimit}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $hasMore = count($rows) > $limit;
        if ($hasMore) {
            array_pop($rows);
            $anyHasMore = true;
        }

        $changed = [];
        $deletedIds = [];
        $lastTs = $since;
        $lastId = $afterId;

        foreach ($rows as $row) {
            $decoded = json_decode((string)($row['data'] ?? ''), true);
            $rid = trim((string)($row['frontend_id'] ?? ''));
            if ($rid === '' && is_array($decoded) && isset($decoded['id']) && $decoded['id'] !== '') {
                $rid = (string)$decoded['id'];
            }
            if ($rid === '') {
                $rid = (string)$row['id'];
            }
            $rowTs = (string)($row['sync_ts'] ?? '');
            if ($rowTs !== '') $lastTs = $rowTs;
            $lastId = (int)$row['id'];

            if (deltaSyncRowIsDeleted($row, is_array($decoded) ? $decoded : null)) {
                $deletedIds[] = $rid;
            } else {
                $item = is_array($decoded) ? $decoded : ['raw' => $row['data']];
                if (!isset($item['id']) || $item['id'] === '') {
                    $item['id'] = $rid;
                }
                $item['_db_id'] = (int)$row['id'];
                $item['_frontend_id'] = $rid;
                $item['_updated_at'] = $rowTs;
                $changed[] = $item;
            }
        }

        $tablesOut[$tbl] = [
            'changed'     => $changed,
            'deleted_ids' => $deletedIds,
            'has_more'    => $hasMore,
            'next_since'  => $lastTs,
            'next_id'     => $lastId,
            'count'       => count($changed) + count($deletedIds),
        ];
        $changedMap[$tbl] = $changed;
        $deletedMap[$tbl] = $deletedIds;
    }

    deltaSyncRespond([
        'success'     => true,
        'tenant_id'   => $tenantId,
        'since'       => $since,
        'server_time' => $serverTime,
        'has_more'    => $anyHasMore,
        'tables'      => $tablesOut,
        'changed'     => $changedMap,
        'deleted_ids' => $deletedMap,
    ], 200);
}

// =========================================================================
// POST ?action=push { idempotency_key, table, op, record_id, data }
// =========================================================================
if ($action === 'push') {
    if ($method !== 'POST') {
        deltaSyncRespond(['success' => false, 'error' => 'POST method required for push'], 405);
    }
    if (!is_array($inputData)) {
        deltaSyncRespond(['success' => false, 'error' => 'Invalid JSON payload'], 400);
    }

    $idemKey = trim((string)($inputData['idempotency_key']
        ?? $_SERVER['HTTP_IDEMPOTENCY_KEY']
        ?? $_SERVER['HTTP_X_IDEMPOTENCY_KEY']
        ?? ''));
    if ($idemKey === '' || strlen($idemKey) > 128) {
        deltaSyncRespond(['success' => false, 'error' => 'Valid idempotency_key (1-128 chars) is required'], 400);
    }

    $table = strtolower(trim((string)($inputData['table'] ?? '')));
    if ($table === '' || !isset($whitelist[$table])) {
        deltaSyncRespond(['success' => false, 'error' => 'Invalid or non-whitelisted table'], 400);
    }

    $op = strtolower(trim((string)($inputData['op'] ?? 'upsert')));
    if (!in_array($op, ['create', 'upsert', 'update', 'edit', 'delete'], true)) {
        deltaSyncRespond(['success' => false, 'error' => 'Invalid op (expected create|upsert|update|edit|delete)'], 400);
    }

    $data = isset($inputData['data']) && is_array($inputData['data']) ? $inputData['data'] : [];
    $recordId = trim((string)($inputData['record_id'] ?? ($data['id'] ?? '')));
    if ($recordId === '') {
        if ($op === 'delete') {
            deltaSyncRespond(['success' => false, 'error' => 'record_id is required for delete'], 400);
        }
        $recordId = 'ds_' . bin2hex(random_bytes(8));
    }

    $cols = deltaSyncTableColumns($pdo, $table);
    if (empty($cols) || !isset($cols['tenant_id']) || !isset($cols['data'])) {
        deltaSyncRespond(['success' => false, 'error' => 'Target table schema incompatible with delta sync'], 400);
    }

    deltaSyncEnsureIdempotencyTable($pdo);
    if (function_exists('ensureGovernanceTables')) {
        ensureGovernanceTables($pdo);
    }

    try {
        $pdo->beginTransaction();

        // 1. Check idempotency key under row lock (zero duplicate rows on 2G retry!)
        $chkStmt = $pdo->prepare("SELECT response_json FROM sync_idempotency_keys WHERE tenant_id = ? AND idempotency_key = ? FOR UPDATE");
        $chkStmt->execute([$tenantId, $idemKey]);
        $cachedJson = $chkStmt->fetchColumn();
        if ($cachedJson !== false && $cachedJson !== null) {
            $pdo->commit();
            $cachedResp = json_decode((string)$cachedJson, true);
            if (!is_array($cachedResp)) $cachedResp = ['success' => true];
            $cachedResp['idempotent_replay'] = true;
            deltaSyncRespond($cachedResp, 200);
        }

        // 2. Locate existing row scoped strictly to tenant_id
        $hasFrontendId = isset($cols['frontend_id']);
        $hasIsDeleted  = isset($cols['is_deleted']);
        $hasUpdatedAt  = isset($cols['updated_at']);

        $existingRow = null;
        if ($hasFrontendId && ctype_digit($recordId)) {
            $sel = $pdo->prepare("SELECT * FROM `{$table}` WHERE tenant_id = ? AND (frontend_id = ? OR id = ?) LIMIT 1 FOR UPDATE");
            $sel->execute([$tenantId, $recordId, (int)$recordId]);
            $existingRow = $sel->fetch(PDO::FETCH_ASSOC) ?: null;
        } elseif ($hasFrontendId) {
            $sel = $pdo->prepare("SELECT * FROM `{$table}` WHERE tenant_id = ? AND frontend_id = ? LIMIT 1 FOR UPDATE");
            $sel->execute([$tenantId, $recordId]);
            $existingRow = $sel->fetch(PDO::FETCH_ASSOC) ?: null;
        } elseif (ctype_digit($recordId)) {
            $sel = $pdo->prepare("SELECT * FROM `{$table}` WHERE tenant_id = ? AND id = ? LIMIT 1 FOR UPDATE");
            $sel->execute([$tenantId, (int)$recordId]);
            $existingRow = $sel->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        $oldData = null;
        if ($existingRow && isset($existingRow['data'])) {
            $decOld = json_decode((string)$existingRow['data'], true);
            if (is_array($decOld)) {
                $oldData = $decOld;
                if (!empty($existingRow['is_deleted']) && (int)$existingRow['is_deleted'] === 1) {
                    $oldData['deleted'] = true;
                }
            }
        }

        $isDelete = ($op === 'delete');
        $newDataForGov = null;
        if (!$isDelete) {
            $newDataForGov = $data;
            if (!isset($newDataForGov['id']) || $newDataForGov['id'] === '') {
                $newDataForGov['id'] = $recordId;
            }
        }

        // 3. Enforce manager-only ERP Document Write Governance on any edit/delete
        $gov = erpGovernDocWrite($pdo, $tenantId, $table, $oldData, $newDataForGov, $recordId);
        if (empty($gov['ok'])) {
            // No ERP row was modified; commit so the forensic BLOCKED_* audit entry is preserved
            if ($pdo->inTransaction()) $pdo->commit();
            deltaSyncRespond([
                'success'            => false,
                'governance_blocked' => true,
                'kind'               => $gov['kind'] ?? $op,
                'error'              => $gov['reason'] ?? 'Forbidden by ERP governance policy',
            ], 403);
        }

        $serverTime = (string)$pdo->query("SELECT DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')")->fetchColumn();
        if ($serverTime === '') $serverTime = date('Y-m-d H:i:s');

        $dbId = $existingRow ? (int)$existingRow['id'] : 0;

        // 4. Apply mutation
        if ($isDelete) {
            if ($existingRow) {
                $mergedDel = is_array($oldData) ? $oldData : ['id' => $recordId];
                $mergedDel['deleted'] = true;
                $mergedDel['deletedAt'] = $serverTime;
                $sets = ['data = ?'];
                $vals = [json_encode($mergedDel, JSON_UNESCAPED_UNICODE)];
                if ($hasIsDeleted) {
                    $sets[] = 'is_deleted = 1';
                }
                if ($hasUpdatedAt) {
                    $sets[] = 'updated_at = NOW()';
                }
                $vals[] = $tenantId;
                $vals[] = $dbId;
                $pdo->prepare("UPDATE `{$table}` SET " . implode(', ', $sets) . " WHERE tenant_id = ? AND id = ?")->execute($vals);
            }
        } else {
            $payload = $newDataForGov;
            unset($payload['deleted'], $payload['isDeleted'], $payload['is_deleted']);
            $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE);

            if ($existingRow) {
                $sets = ['data = ?'];
                $vals = [$payloadJson];
                if ($hasIsDeleted) {
                    $sets[] = 'is_deleted = 0';
                }
                if ($hasUpdatedAt) {
                    $sets[] = 'updated_at = NOW()';
                }
                if (isset($cols['invoice_no']) && isset($payload['invoiceNo'])) {
                    $sets[] = 'invoice_no = ?';
                    $vals[] = (string)$payload['invoiceNo'];
                }
                if (isset($cols['total_val']) && (isset($payload['grandTotal']) || isset($payload['total']))) {
                    $sets[] = 'total_val = ?';
                    $vals[] = (float)($payload['grandTotal'] ?? $payload['total'] ?? 0);
                }
                if (isset($cols['date_val']) && !empty($payload['date'])) {
                    $sets[] = 'date_val = ?';
                    $vals[] = substr((string)$payload['date'], 0, 10);
                }
                if (isset($cols['status_val']) && isset($payload['status'])) {
                    $sets[] = 'status_val = ?';
                    $vals[] = (string)$payload['status'];
                }
                if (isset($cols['search_name']) && isset($payload['name'])) {
                    $sets[] = 'search_name = ?';
                    $vals[] = (string)$payload['name'];
                }
                $vals[] = $tenantId;
                $vals[] = $dbId;
                $pdo->prepare("UPDATE `{$table}` SET " . implode(', ', $sets) . " WHERE tenant_id = ? AND id = ?")->execute($vals);
            } else {
                $insCols = ['tenant_id', 'data'];
                $insMarks = ['?', '?'];
                $insVals = [$tenantId, $payloadJson];
                if ($hasFrontendId) {
                    $insCols[] = 'frontend_id';
                    $insMarks[] = '?';
                    $insVals[] = $recordId;
                }
                if ($hasIsDeleted) {
                    $insCols[] = 'is_deleted';
                    $insMarks[] = '0';
                }
                if ($hasUpdatedAt) {
                    $insCols[] = 'updated_at';
                    $insMarks[] = 'NOW()';
                }
                if (isset($cols['invoice_no'])) {
                    $insCols[] = 'invoice_no';
                    $insMarks[] = '?';
                    $insVals[] = (string)($payload['invoiceNo'] ?? $payload['invoice_no'] ?? $recordId);
                }
                if (isset($cols['total_val']) && (isset($payload['grandTotal']) || isset($payload['total']))) {
                    $insCols[] = 'total_val';
                    $insMarks[] = '?';
                    $insVals[] = (float)($payload['grandTotal'] ?? $payload['total'] ?? 0);
                }
                if (isset($cols['date_val']) && !empty($payload['date'])) {
                    $insCols[] = 'date_val';
                    $insMarks[] = '?';
                    $insVals[] = substr((string)$payload['date'], 0, 10);
                }
                if (isset($cols['status_val']) && isset($payload['status'])) {
                    $insCols[] = 'status_val';
                    $insMarks[] = '?';
                    $insVals[] = (string)$payload['status'];
                }
                if (isset($cols['search_name']) && isset($payload['name'])) {
                    $insCols[] = 'search_name';
                    $insMarks[] = '?';
                    $insVals[] = (string)$payload['name'];
                }
                $sqlIns = "INSERT INTO `{$table}` (" . implode(', ', $insCols) . ") VALUES (" . implode(', ', $insMarks) . ")";
                $pdo->prepare($sqlIns)->execute($insVals);
                $dbId = (int)$pdo->lastInsertId();
            }
        }

        // 5. Build and persist idempotent response atomically
        $resp = [
            'success'           => true,
            'idempotent_replay' => false,
            'idempotency_key'   => $idemKey,
            'tenant_id'         => $tenantId,
            'table'             => $table,
            'op'                => $op,
            'record_id'         => $recordId,
            'db_id'             => $dbId,
            'server_time'       => $serverTime,
        ];
        $respJson = json_encode($resp, JSON_UNESCAPED_UNICODE);

        $pdo->prepare("INSERT INTO sync_idempotency_keys (tenant_id, idempotency_key, response_json) VALUES (?, ?, ?)")
            ->execute([$tenantId, $idemKey, $respJson]);

        if ($pdo->inTransaction()) $pdo->commit();
        deltaSyncRespond($resp, 200);
    } catch (PDOException $pe) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        // Concurrent duplicate idempotency_key race -> replay committed response cleanly
        if ((string)$pe->getCode() === '23000') {
            try {
                $sel = $pdo->prepare("SELECT response_json FROM sync_idempotency_keys WHERE tenant_id = ? AND idempotency_key = ? LIMIT 1");
                $sel->execute([$tenantId, $idemKey]);
                $cached = $sel->fetchColumn();
                if ($cached !== false && $cached !== null) {
                    $cachedResp = json_decode((string)$cached, true) ?: ['success' => true];
                    $cachedResp['idempotent_replay'] = true;
                    deltaSyncRespond($cachedResp, 200);
                }
            } catch (Throwable $e2) {}
        }
        deltaSyncRespond(['success' => false, 'error' => 'Database error during delta push'], 500);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        deltaSyncRespond(['success' => false, 'error' => 'Delta push failed'], 500);
    }
}

deltaSyncRespond(['success' => false, 'error' => 'Unknown action (use pull or push)'], 400);
