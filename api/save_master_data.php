<?php
@ini_set('display_errors', '0');
$rawBodyMaster = file_get_contents('php://input');
$__earlyInput = json_decode($rawBodyMaster, true);
$__earlyType = is_array($__earlyInput) ? ($__earlyInput['type'] ?? $__earlyInput['action'] ?? null) : null;
$__earlyTid = 12;
if (!empty($_SERVER['HTTP_X_TENANT_ID']) && is_numeric($_SERVER['HTTP_X_TENANT_ID']) && (int)$_SERVER['HTTP_X_TENANT_ID'] >= 1) {
    $__earlyTid = (int)$_SERVER['HTTP_X_TENANT_ID'];
} elseif (is_array($__earlyInput) && !empty($__earlyInput['tenant_id']) && is_numeric($__earlyInput['tenant_id']) && (int)$__earlyInput['tenant_id'] >= 1) {
    $__earlyTid = (int)$__earlyInput['tenant_id'];
} elseif (!empty($_GET['tenant_id']) && is_numeric($_GET['tenant_id']) && (int)$_GET['tenant_id'] >= 1) {
    $__earlyTid = (int)$_GET['tenant_id'];
} elseif (!empty($_COOKIE['currentTenantId']) && is_numeric($_COOKIE['currentTenantId']) && (int)$_COOKIE['currentTenantId'] >= 1) {
    $__earlyTid = (int)$_COOKIE['currentTenantId'];
}
$__masterHost = strtolower($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
$__isLocalMasterEnv = (strpos($__masterHost, 'elsajana.com') === false) && (strpos($__masterHost, 'localhost') !== false || strpos($__masterHost, '127.0.0.1') !== false || strpos($__masterHost, '192.168.') === 0 || (bool)stristr(PHP_OS, 'WIN'));
if (getenv('MAGAIEES_ALLOW_LOCAL_CLOUD_MIRROR') === '1' && $__isLocalMasterEnv && empty($_SERVER['HTTP_X_FORWARDED_FROM_LOCAL']) && $__earlyType && !in_array($__earlyType, ['check_entity_usage', 'check_item_usage'], true)) {
    register_shutdown_function(function() use ($rawBodyMaster, &$tenant_id, $__earlyTid, &$pdo) {
        try {
            $fwdTid = (!empty($tenant_id) && (int)$tenant_id >= 1) ? (int)$tenant_id : (int)$__earlyTid;
            // ONLY mirror to elsajana.com when operating on Tenant 12 (Company C)
            if ($fwdTid !== 12) return;
            if (function_exists('finishClientResponseEarly')) {
                finishClientResponseEarly();
            } elseif (function_exists('fastcgi_finish_request')) {
                @fastcgi_finish_request();
            }
            $fwdSecret = (function_exists("mg_get_hmac_secret") ? mg_get_hmac_secret() : (function_exists("magaiees_offline_token_hmac_secret") ? magaiees_offline_token_hmac_secret() : (getenv("MAGAIEES_AUTH_HMAC_KEY") ?: hash("sha256", "MG_SOVEREIGN_HMAC_V2|" . (realpath(__DIR__ . (basename(__DIR__) === "api" || basename(__DIR__) === "includes" ? "/.." : "")) ?: __DIR__) . "|" . php_uname("n")))));
            $fwdB64 = rtrim(strtr(base64_encode(json_encode(['t' => $fwdTid, 'u' => 1, 'exp' => time() + 300])), '+/', '-_'), '=');
            $fwdTok = 'MGD1.' . $fwdB64 . '.' . hash_hmac('sha256', $fwdB64, $fwdSecret);
            $ch = curl_init('https://elsajana.com/api/save_master_data.php?tenant_id=' . $fwdTid);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $rawBodyMaster);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $fwdTok,
                'X-Forwarded-From-Local: 1',
                'X-Tenant-Id: ' . $fwdTid
            ]);
            curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
            curl_setopt($ch, CURLOPT_TIMEOUT, 6);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_exec($ch);
            curl_close($ch);
        } catch (Throwable $e) {}
    });
} else {
    register_shutdown_function(function() use (&$pdo) {
        try {
            if ($pdo instanceof PDO && $pdo->inTransaction()) {
                $statusCode = http_response_code();
                if ($statusCode >= 200 && $statusCode < 300) {
                    $pdo->commit();
                } else {
                    $pdo->rollBack();
                }
            }
        } catch (Throwable $e) {}
    });
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/check_entity_usage.php';
require_once __DIR__ . '/erp_governance_lib.php';
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

getDBConnection();
global $GLOBAL_TENANT_ID;
$resolvedAuthTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $__earlyInput) : 0;
$tenant_id = $resolvedAuthTid > 0 ? $resolvedAuthTid : (!empty($GLOBAL_TENANT_ID) ? (int)$GLOBAL_TENANT_ID : 0);
if ($tenant_id <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized: Tenant session required'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Verify tenant_id exists in tenants table to prevent Foreign Key constraint failures
try {
    $stmtVerifyTenant = $pdo->prepare('SELECT id FROM tenants WHERE id = ? LIMIT 1');
    $stmtVerifyTenant->execute([$tenant_id]);
    if (!$stmtVerifyTenant->fetchColumn()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Invalid tenant scope'], JSON_UNESCAPED_UNICODE);
        exit;
    }
} catch (Exception $e) {}

$input = $__earlyInput;
$type = $__earlyType;
if (!$input || !$type) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid payload'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Server-Side RBAC Guard: protect user/role administration & critical deletions from non-admin users
$__adminOnlyMasterTypes = ['save_user', 'save_employee', 'users', 'users_bulk', 'employees_bulk', 'delete_user', 'delete_employee', 'toggle_user_status', 'update_user_status', 'delete_account'];
$__deleteMasterTypes = ['delete_item', 'delete_warehouse', 'delete_customer', 'delete_supplier', 'delete_bank', 'delete_safe', 'delete_unit', 'delete_cost_center', 'delete_category'];
if (in_array($type, $__adminOnlyMasterTypes, true) || in_array($type, $__deleteMasterTypes, true)) {
    $__rbacActor = resolveAuthenticatedErpActor($pdo, (int)$tenant_id);
    if (!empty($__rbacActor['authenticated']) && empty($__rbacActor['is_admin'])) {
        if (in_array($type, $__adminOnlyMasterTypes, true)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'rbac_denied' => true, 'error' => 'صلاحية مدير النظام مطلوبة لإدارة المستخدمين والصلاحيات وشجرة الحسابات.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        // Check granular delete permission if stored on user record
        $__canDel = false;
        try {
            $stP = $pdo->prepare("SELECT data FROM users WHERE tenant_id = ? AND LOWER(TRIM(username)) = LOWER(TRIM(?)) LIMIT 1");
            $stP->execute([$tenant_id, (string)$__rbacActor['actor']]);
            $uDat = json_decode((string)$stP->fetchColumn(), true) ?: [];
            $perms = $uDat['permissions'] ?? [];
            if (is_array($perms) && (!empty($perms['master_data']['delete']) || !empty($perms['all']['delete']))) {
                $__canDel = true;
            }
        } catch (Throwable $eP) {}
        if (!$__canDel) {
            http_response_code(403);
            echo json_encode(['success' => false, 'rbac_denied' => true, 'error' => 'غير مصرح بحذف البيانات الأساسية — الصلاحية محجوبة خادمياً.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    } elseif (empty($__rbacActor['authenticated']) && in_array($type, $__deleteMasterTypes, true)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'rbac_denied' => true, 'error' => 'مرفوض: الحذف يتطلب تسجيل دخول موثق.'], JSON_UNESCAPED_UNICODE);
        exit;
    } elseif (empty($__rbacActor['authenticated']) && !$__isLocalMasterEnv && in_array($type, $__adminOnlyMasterTypes, true)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized: Admin authentication required'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$data = $input['data'] ?? $input['customer'] ?? null;

// Bulk soft-delete RBAC (same grant as delete_* types; fail-closed for unauthenticated callers). Skips only offending records.
$__bulkDelTables = ['items_bulk' => 'items', 'warehouses_bulk' => 'warehouses', 'customers_bulk' => 'customers', 'suppliers_bulk' => 'suppliers', 'banks_bulk' => 'banks', 'safes_bulk' => 'safes'];
$__govBlockedMaster = [];
if (isset($__bulkDelTables[$type]) && is_array($data)) {
    $__bulkCanDel = null;
    foreach ($data as $__bk => $__bItem) {
        if (!is_array($__bItem) || empty($__bItem['deleted']) || $__bItem['deleted'] === 'false' || $__bItem['deleted'] === '0' || !isset($__bItem['id'])) continue;
        $__bTbl = $__bulkDelTables[$type];
        $__stB = $pdo->prepare("SELECT data FROM `$__bTbl` WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
        $__stB->execute([$tenant_id, (string)$__bItem['id'], (string)$__bItem['id']]);
        $__bOldRaw = $__stB->fetchColumn();
        if ($__bOldRaw === false || erpGovIsDeleted(json_decode((string)$__bOldRaw, true) ?: null)) continue; // new or already-deleted: no-op resync
        if ($__bulkCanDel === null) {
            $__bActor = resolveAuthenticatedErpActor($pdo, (int)$tenant_id);
            $__bulkCanDel = !empty($__bActor['authenticated']) && !empty($__bActor['is_admin']);
            if (!$__bulkCanDel && !empty($__bActor['authenticated'])) {
                try {
                    $stP = $pdo->prepare("SELECT data FROM users WHERE tenant_id = ? AND LOWER(TRIM(username)) = LOWER(TRIM(?)) LIMIT 1");
                    $stP->execute([$tenant_id, (string)$__bActor['actor']]);
                    $perms = (json_decode((string)$stP->fetchColumn(), true) ?: [])['permissions'] ?? [];
                    $__bulkCanDel = is_array($perms) && (!empty($perms['master_data']['delete']) || !empty($perms['all']['delete']));
                } catch (Throwable $eP) {}
            }
            $__bulkDelReason = empty($__bActor['authenticated']) ? 'مرفوض: الحذف يتطلب تسجيل دخول موثق.' : 'غير مصرح بحذف البيانات الأساسية — الصلاحية محجوبة خادمياً.';
        }
        if (!$__bulkCanDel) {
            $__govBlockedMaster[] = ['table' => $__bTbl, 'id' => (string)$__bItem['id'], 'kind' => 'delete', 'error' => $__bulkDelReason];
            unset($data[$__bk]);
        }
    }
}

function normalizeArabicNameStrict($str) {
    $s = trim((string)$str);
    if ($s === '') return '';
    $s = mb_strtolower($s, 'UTF-8');
    $s = str_replace(['أ','إ','آ','ٱ'], 'ا', $s);
    $s = str_replace(['ة'], 'ه', $s);
    $s = str_replace(['ى'], 'ي', $s);
    $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $s);
    $s = preg_replace('/\s+/u', ' ', $s);
    return trim($s);
}

function isDuplicateNameDB($pdo, $tenant_id, $table, $name, $currentId) {
    $normTarget = normalizeArabicNameStrict($name);
    if ($normTarget === '') return false;
    $currentId = trim((string)$currentId);
    $stmt = $pdo->prepare("SELECT id, frontend_id, data FROM `$table` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
    $stmt->execute([$tenant_id]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $obj = json_decode($row['data'] ?? '', true) ?: [];
        if (!empty($obj['deleted']) && $obj['deleted'] !== 'false' && $obj['deleted'] !== '0') continue;
        $rowId = trim((string)($obj['id'] ?? $row['frontend_id'] ?? $row['id'] ?? ''));
        if ($currentId !== '' && $rowId === $currentId) continue;
        $rowName = (string)($obj['name'] ?? $obj['bankName'] ?? $obj['safeName'] ?? $obj['warehouseName'] ?? $obj['fullName'] ?? '');
        if ($rowName !== '' && normalizeArabicNameStrict($rowName) === $normTarget) return true;
    }
    return false;
}

function deleteEntityByTenantSafe(PDO $pdo, string $table, int $tenant_id, string $strId, string $name = '', string $extraCol = ''): int {
    $conds = ["frontend_id = ?", "JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?"];
    $params = [$tenant_id, $strId, $strId];
    if ($strId !== '' && ctype_digit($strId)) {
        $conds[] = "id = ?";
        $params[] = (int)$strId;
    }
    if ($extraCol !== '' && $name !== '') {
        $conds[] = "`$extraCol` = ?";
        $params[] = $name;
    }
    if ($name !== '') {
        $conds[] = "JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?";
        $params[] = $name;
    }
    $sql = "DELETE FROM `$table` WHERE tenant_id = ? AND (" . implode(' OR ', $conds) . ")";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->rowCount();
}

function mgGetTenantUsdRateForMaster(PDO $pdo, int $tenantId): float {
    $fallback = 6000.0;
    try {
        $tRateKey = 'tenant_rate_' . $tenantId;
        $tJsonKey = 'tenant_' . $tenantId . '_erp_currency_rates_v1';
        $tSetKey  = 'tenant_' . $tenantId . '_erp_settings_v1';
        $st = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN (?, ?, ?, 'currency_rate_usd', 'erp_rate_usd', 'erp_exchange_rate_usd', 'erp_currency_rates_v1') ORDER BY updated_at DESC");
        $st->execute([$tRateKey, $tJsonKey, $tSetKey]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ([$tRateKey, $tJsonKey, $tSetKey, 'currency_rate_usd', 'erp_rate_usd', 'erp_exchange_rate_usd', 'erp_currency_rates_v1'] as $prefK) {
            foreach ($rows as $r) {
                if (($r['setting_key'] ?? '') !== $prefK) continue;
                $v = $r['setting_value'] ?? '';
                if (is_numeric($v) && (float)$v > 1) return (float)$v;
                $dec = json_decode((string)$v, true);
                if (is_array($dec)) {
                    $cand = (float)($dec['USD'] ?? $dec['usd'] ?? $dec['rateUSD'] ?? $dec['usd_rate'] ?? $dec['rate'] ?? 0);
                    if ($cand > 1) return $cand;
                }
            }
        }
    } catch (Throwable $e) {}
    return $fallback;
}

function mgResolveMasterOpeningDualPHP(array $row, string $kind, float $sysUsd = 6000.0): array {
    $isSup = ($kind === 'supplier');
    $cur = strtoupper(trim((string)($row['currency'] ?? 'SDG'))) ?: 'SDG';
    $isForeign = ($cur !== 'SDG' && $cur !== 'ج.س');
    $savedRate = (float)($row['exchangeRate'] ?? $row['exRate'] ?? $row['rate'] ?? 0);
    $exRate = $isForeign ? ($savedRate > 1 ? $savedRate : ($sysUsd > 1 ? $sysUsd : 1.0)) : 1.0;

    $isV2 = ((int)($row['_openingBaseVersion'] ?? 0) >= 2) || array_key_exists('openingDebitFc', $row) || array_key_exists('openingCreditFc', $row);
    $opD = (float)($row['openingDebit'] ?? 0);
    $opC = (float)($row['openingCredit'] ?? 0);
    $hasRawOp = (isset($row['openingBalance']) && $row['openingBalance'] !== '' && $row['openingBalance'] !== null)
             || (isset($row['opening_balance']) && $row['opening_balance'] !== '' && $row['opening_balance'] !== null);
    $rawOp = (isset($row['openingBalance']) && $row['openingBalance'] !== '' && $row['openingBalance'] !== null)
        ? (float)$row['openingBalance']
        : ((isset($row['opening_balance']) && $row['opening_balance'] !== '' && $row['opening_balance'] !== null) ? (float)$row['opening_balance'] : 0.0);

    $baseD = 0.0; $baseC = 0.0; $entD = 0.0; $entC = 0.0;
    if ($isV2) {
        $baseD = round($opD, 2);
        $baseC = round($opC, 2);
        if ($baseD == 0.0 && $baseC == 0.0 && $hasRawOp && $rawOp != 0.0) {
            $netD = $isSup ? -$rawOp : $rawOp;
            if ($netD >= 0) $baseD = round($netD, 2); else $baseC = round(abs($netD), 2);
        }
        if ($isForeign && $exRate > 1) {
            $entD = array_key_exists('openingDebitFc', $row) ? round((float)$row['openingDebitFc'], 2) : round($baseD / $exRate, 2);
            $entC = array_key_exists('openingCreditFc', $row) ? round((float)$row['openingCreditFc'], 2) : round($baseC / $exRate, 2);
        } else {
            $entD = $baseD; $entC = $baseC;
        }
    } elseif ($isForeign && $exRate > 1) {
        $hasFc = array_key_exists('openingBalanceFc', $row) && $row['openingBalanceFc'] !== '' && $row['openingBalanceFc'] !== null;
        $opFc = $hasFc ? (float)$row['openingBalanceFc'] : 0.0;
        $hasDC = ($opD > 0 || $opC > 0);
        $rawMatchesFc = $hasFc && abs($rawOp - ($opFc * $exRate)) <= max(1.0, abs($rawOp) * 0.01);
        $rawMatchesDc = $hasDC && $hasRawOp && abs(abs($rawOp) - abs($opD - $opC) * $exRate) <= max(1.0, abs($rawOp) * 0.02);
        if ($hasDC && ($rawMatchesFc || $rawMatchesDc)) {
            $entD = round($opD, 2); $entC = round($opC, 2);
            $baseD = round($opD * $exRate, 2); $baseC = round($opC * $exRate, 2);
        } elseif ($hasFc && $rawMatchesFc) {
            $netFcD = $isSup ? -$opFc : $opFc;
            $netSdgD = $isSup ? -$rawOp : $rawOp;
            if ($netFcD >= 0) $entD = round($netFcD, 2); else $entC = round(abs($netFcD), 2);
            if ($netSdgD >= 0) $baseD = round($netSdgD, 2); else $baseC = round(abs($netSdgD), 2);
        } else {
            $netD = $hasDC ? ($opD - $opC) : ($isSup ? -$rawOp : $rawOp);
            if ($netD >= 0) $baseD = round($netD, 2); else $baseC = round(abs($netD), 2);
            $entD = round($baseD / $exRate, 2); $entC = round($baseC / $exRate, 2);
        }
    } else {
        $netD = ($opD > 0 || $opC > 0) ? ($opD - $opC) : ($isSup ? -$rawOp : $rawOp);
        if ($netD >= 0) $baseD = round($netD, 2); else $baseC = round(abs($netD), 2);
        $entD = $baseD; $entC = $baseC;
    }

    return [
        'currency' => $cur,
        'isForeign' => $isForeign,
        'exRate' => $exRate,
        'baseDebitSdg' => $baseD,
        'baseCreditSdg' => $baseC,
        'baseSdgSigned' => $isSup ? round($baseC - $baseD, 2) : round($baseD - $baseC, 2),
        'enteredDebit' => $entD,
        'enteredCredit' => $entC,
        'enteredSigned' => $isSup ? round($entC - $entD, 2) : round($entD - $entC, 2),
    ];
}

function mgNormalizeMasterOpeningForSave(array $data, string $kind, PDO $pdo, int $tenantId, ?array $prevObj = null): array {
    $isSup = ($kind === 'supplier');
    $sysUsd = mgGetTenantUsdRateForMaster($pdo, $tenantId);
    $cur = strtoupper(trim((string)($data['currency'] ?? 'SDG'))) ?: 'SDG';
    $isForeign = ($cur !== 'SDG' && $cur !== 'ج.س');
    $exRate = (float)($data['exRate'] ?? $data['exchangeRate'] ?? $data['rate'] ?? 0);
    if (!$isForeign) {
        $exRate = 1.0;
    } elseif ($exRate <= 1.0) {
        $exRate = $sysUsd > 1.0 ? $sysUsd : 6000.0;
    }
    $data['currency'] = $cur;
    $data['exRate'] = $exRate;
    $data['exchangeRate'] = $exRate;

    $isV2In = ((int)($data['_openingBaseVersion'] ?? 0) >= 2) || array_key_exists('openingDebitFc', $data) || array_key_exists('openingCreditFc', $data);
    $hasFcIn = array_key_exists('openingBalanceFc', $data) && $data['openingBalanceFc'] !== '' && $data['openingBalanceFc'] !== null;

    // Legacy / raw API caller creating a brand-new foreign-currency account with unconverted openingBalance (no _openingBaseVersion & no openingBalanceFc)
    if ($isForeign && $exRate > 1 && !$isV2In && !$hasFcIn && $prevObj === null) {
        $rawOp = (float)($data['openingBalance'] ?? ($data['opening_balance'] ?? 0));
        $opDIn = (float)($data['openingDebit'] ?? 0);
        $opCIn = (float)($data['openingCredit'] ?? 0);
        if ($opDIn > 0 || $opCIn > 0) {
            $entD = round($opDIn, 2);
            $entC = round($opCIn, 2);
        } else {
            $netFcD = $isSup ? -$rawOp : $rawOp;
            $entD = $netFcD >= 0 ? round($netFcD, 2) : 0.0;
            $entC = $netFcD < 0 ? round(abs($netFcD), 2) : 0.0;
        }
        $baseD = round($entD * $exRate, 2);
        $baseC = round($entC * $exRate, 2);
        $baseSigned = $isSup ? round($baseC - $baseD, 2) : round($baseD - $baseC, 2);
        $entSigned  = $isSup ? round($entC - $entD, 2) : round($entD - $entC, 2);
    } else {
        $res = mgResolveMasterOpeningDualPHP($data, $kind, $sysUsd);
        $entD = $res['enteredDebit'];
        $entC = $res['enteredCredit'];
        if ($isForeign && $exRate > 1 && $isV2In) {
            // Re-derive base SDG deterministically from exact FC * exRate so rounding stays 100% consistent
            $baseD = round($entD * $exRate, 2);
            $baseC = round($entC * $exRate, 2);
        } else {
            $baseD = $res['baseDebitSdg'];
            $baseC = $res['baseCreditSdg'];
        }
        $baseSigned = $isSup ? round($baseC - $baseD, 2) : round($baseD - $baseC, 2);
        $entSigned  = $isSup ? round($entC - $entD, 2) : round($entD - $entC, 2);
    }

    $data['openingDebit'] = $baseD;
    $data['openingCredit'] = $baseC;
    $data['openingDebitFc'] = $entD;
    $data['openingCreditFc'] = $entC;
    $data['openingBalanceFc'] = $entSigned;
    $data['openingBalance'] = $baseSigned;
    $data['opening_balance'] = $baseSigned;
    $data['_openingBaseVersion'] = 2;

    if ($prevObj !== null && empty($data['_forceBalanceOverride'])) {
        if (isset($prevObj['currentBalance']) && is_numeric($prevObj['currentBalance'])) {
            $oldRes = mgResolveMasterOpeningDualPHP($prevObj, $kind, $sysUsd);
            $oldOp = $oldRes['baseSdgSigned'];
            $data['currentBalance'] = round((float)$prevObj['currentBalance'] + ($baseSigned - $oldOp), 2);
            $data['balance'] = $data['currentBalance'];
        }
    } elseif ($prevObj === null) {
        $data['currentBalance'] = $baseSigned;
        $data['balance'] = $baseSigned;
    }

    return $data;
}

try {
    if ($pdo instanceof PDO && !$pdo->inTransaction() && !in_array($type, ['check_entity_usage', 'check_item_usage'], true)) {
        $pdo->beginTransaction();
    }
    switch ($type) {
        // --- 1. Global Settings Collections (Tenant-scoped) ---
        case 'units':
            if (is_array($data)) {
                $cleanUnits = array_values(array_unique(array_filter($data, function($v) { return is_string($v) && trim($v) !== ''; })));
                $unitsJson = json_encode($cleanUnits, JSON_UNESCAPED_UNICODE);
                $tUnitsKey = 'tenant_' . $tenant_id . '_erp_global_units_v1';
                $stmt = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
                $stmt->execute([$tUnitsKey, $unitsJson]);
                if ((int)$tenant_id === 12) {
                    $stmt->execute(['erp_global_units_v1', $unitsJson]);
                }
            }
            break;

        case 'categories':
            if (is_array($data)) {
                $cleanCats = array_values(array_unique(array_filter($data, function($v) { return is_string($v) && trim($v) !== ''; })));
                $catsJson = json_encode($cleanCats, JSON_UNESCAPED_UNICODE);
                $tCatsKey = 'tenant_' . $tenant_id . '_erp_categories_v1';
                $stmt = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
                $stmt->execute([$tCatsKey, $catsJson]);
                if ((int)$tenant_id === 12) {
                    $stmt->execute(['erp_categories_v1', $catsJson]);
                }
            }
            break;

        case 'cost_centers':
        case 'jobs':
            if (is_array($data)) {
                $ccJson = json_encode($data, JSON_UNESCAPED_UNICODE);
                $tCcKey = 'tenant_' . $tenant_id . '_erp_cost_centers_v1';
                $stmt = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
                $stmt->execute([$tCcKey, $ccJson]);
                if ((int)$tenant_id === 12) {
                    $stmt->execute(['erp_cost_centers_v1', $ccJson]);
                    $stmt->execute(['erp_jobs_v1', $ccJson]);
                }
            }
            break;

        case 'master_audit_log':
            if (is_array($data)) {
                unset($data['_crdtOfflinePending']);
                $auditJson = json_encode(array_slice(array_values($data), 0, 500), JSON_UNESCAPED_UNICODE);
                $tAudKey = 'tenant_' . $tenant_id . '_erp_master_audit_log_v1';
                $stmt = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
                for ($__aTry = 0; $__aTry < 3; $__aTry++) {
                    try {
                        $stmt->execute([$tAudKey, $auditJson]);
                        if ((int)$tenant_id === 12) {
                            $stmt->execute(['erp_master_audit_log_v1', $auditJson]);
                        }
                        break;
                    } catch (PDOException $__aEx) {
                        if ($__aTry < 2 && in_array((int)($__aEx->errorInfo[1] ?? 0), [1213, 1205], true)) { usleep(40000); continue; }
                        throw $__aEx;
                    }
                }
            }
            break;

        case 'currency_rates':
            if (is_array($data)) {
                $crJson = json_encode($data, JSON_UNESCAPED_UNICODE);
                $tCrKey = 'tenant_' . $tenant_id . '_erp_currency_rates_v1';
                $stmt = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
                $stmt->execute([$tCrKey, $crJson]);
                if ((int)$tenant_id === 12) {
                    $stmt->execute(['erp_currency_rates_v1', $crJson]);
                }
            }
            break;

        case 'whatsapp_statement_policy':
            if (is_array($data)) {
                $tPolKey = 'tenant_' . $tenant_id . '_erp_whatsapp_statement_policy_v1';
                $existingPol = [];
                try {
                    if ((int)$tenant_id === 12) {
                        $stmtEx = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'erp_whatsapp_statement_policy_v1') ORDER BY (setting_key = ?) DESC LIMIT 1");
                        $stmtEx->execute([$tPolKey, $tPolKey]);
                    } else {
                        $stmtEx = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
                        $stmtEx->execute([$tPolKey]);
                    }
                    $rawEx = $stmtEx->fetchColumn();
                    if ($rawEx) {
                        $decEx = json_decode((string)$rawEx, true);
                        if (is_array($decEx)) $existingPol = $decEx;
                    }
                } catch (Exception $e) {}

                $forceClearStamp = !empty($data['_forceClearStamp']);
                $forceClearLogo = !empty($data['_forceClearLogo']);
                unset($data['_forceClearStamp'], $data['_forceClearLogo']);

                $mergedPol = array_merge($existingPol, $data);
                if (!$forceClearStamp && empty($data['voucherStampImage']) && !empty($existingPol['voucherStampImage']) && strlen((string)$existingPol['voucherStampImage']) > 150) {
                    $mergedPol['voucherStampImage'] = $existingPol['voucherStampImage'];
                }
                if (isset($mergedPol['voucherStampImage']) && strlen((string)$mergedPol['voucherStampImage']) < 150) {
                    $mergedPol['voucherStampImage'] = '';
                }
                if (!$forceClearLogo && empty($data['voucherLogoImage']) && !empty($existingPol['voucherLogoImage']) && strlen((string)$existingPol['voucherLogoImage']) > 100) {
                    $mergedPol['voucherLogoImage'] = $existingPol['voucherLogoImage'];
                }
                if (isset($mergedPol['voucherLogoImage']) && strlen((string)$mergedPol['voucherLogoImage']) < 100) {
                    $mergedPol['voucherLogoImage'] = '';
                }

                $polJson = json_encode($mergedPol, JSON_UNESCAPED_UNICODE);
                $stmt = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
                $stmt->execute([$tPolKey, $polJson]);
                if ((int)$tenant_id === 12) {
                    $stmt->execute(['erp_whatsapp_statement_policy_v1', $polJson]);
                }
                $data = $mergedPol;
            }
            break;

        // --- 2. Check Entity Usage (Unified for all entities) ---
        case 'check_entity_usage':
        case 'check_item_usage':
            if ($data && (isset($data['id']) || isset($data['name']))) {
                $entType = $data['entity_type'] ?? ($type === 'check_item_usage' ? 'item' : 'item');
                $entId = (string)($data['id'] ?? '');
                $entName = (string)($data['name'] ?? '');
                $usageResult = checkEntityUsageInDatabase($pdo, $tenant_id, $entType, $entId, $entName, $data);
                echo json_encode([
                    'success' => true,
                    'type' => 'check_entity_usage',
                    'entity_type' => $entType,
                    'id' => $entId,
                    'name' => $entName,
                    'is_used' => $usageResult['is_used'],
                    'can_delete' => $usageResult['can_delete'],
                    'usage_count' => $usageResult['usage_count'],
                    'usages' => $usageResult['usages'],
                    'message' => $usageResult['is_used']
                        ? 'هذا المكون مستخدم في سندات أو سجلات مسجلة بالنظام ولا يمكن حذفه نهائياً.'
                        : 'هذا المكون غير مستخدم في أي سند أو حركة، ويمكن حذفه نهائياً من قاعدة البيانات.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            break;

        // --- 3. Items ---
        case 'save_item':
            if ($data && isset($data['id'])) {
                $itemId = (string)$data['id'];
                $itemName = $data['name'] ?? '';
                if (isDuplicateNameDB($pdo, $tenant_id, 'items', $itemName, $itemId)) {
                    echo json_encode(['success' => false, 'error' => 'الاسم موجود مسبقاً، يرجى اختيار اسم آخر لتجنب التكرار.']);
                    exit;
                }
                $data['deleted'] = 0;
                $jsonData = json_encode($data, JSON_UNESCAPED_UNICODE);

                $stmtCheck = $pdo->prepare("SELECT id, data FROM items WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                $stmtCheck->execute([$tenant_id, $itemId, $itemId]);
                $existRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                $existingId = $existRow ? $existRow['id'] : false;

                if ($existingId) {
                    if (empty($data['_forceStockOverride'])) {
                        $prevIt = json_decode($existRow['data'] ?? '{}', true) ?: [];
                        foreach (['stock','currentStock','quantity','reservedStock','damagedStock','warehouseStocks','averageCost','averageCostFc','lastPurchaseCost','lastPurchaseCostFc'] as $pk) {
                            if (isset($prevIt[$pk]) && (!isset($data[$pk]) || $data[$pk] === '' || $data[$pk] === [] || (is_numeric($prevIt[$pk]) && abs((float)$prevIt[$pk]) > 0 && empty($data[$pk])))) {
                                $data[$pk] = $prevIt[$pk];
                            } elseif (in_array($pk, ['stock','currentStock','quantity','reservedStock','damagedStock'], true) && isset($prevIt[$pk]) && empty($data['_allowStockEdit'])) {
                                $data[$pk] = $prevIt[$pk];
                            }
                        }
                        if (!empty($prevIt['costPrice']) && (empty($data['costPrice']) || (float)$data['costPrice'] <= 0)) $data['costPrice'] = $prevIt['costPrice'];
                        if (!empty($prevIt['purchasePrice']) && (empty($data['purchasePrice']) || (float)$data['purchasePrice'] <= 0)) $data['purchasePrice'] = $prevIt['purchasePrice'];
                        $jsonData = json_encode($data, JSON_UNESCAPED_UNICODE);
                    }
                    $stmtUp = $pdo->prepare("UPDATE items SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                    $stmtUp->execute([$jsonData, $existingId, $tenant_id]);
                } else {
                    $stmtIns = $pdo->prepare("INSERT INTO items (tenant_id, data) VALUES (?, ?)");
                    $stmtIns->execute([$tenant_id, $jsonData]);
                }
            }
            break;

        case 'delete_item':
            if ($data && (isset($data['id']) || isset($data['name']))) {
                $itemId = (string)($data['id'] ?? '');
                $itemName = (string)($data['name'] ?? '');

                // Security check
                $usageResult = checkEntityUsageInDatabase($pdo, $tenant_id, 'item', $itemId, $itemName, $data);
                if ($usageResult['is_used']) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'type' => 'delete_item',
                        'can_delete' => false,
                        'is_used' => true,
                        'usage_count' => $usageResult['usage_count'],
                        'usages' => $usageResult['usages'],
                        'error' => 'لا يمكن حذف هذا الصنف نهائياً لأنه مستخدم في سندات أو فواتير مسجلة في النظام.'
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                // Hard delete from database (strict-mode safe without nonexistent search_name)
                deleteEntityByTenantSafe($pdo, 'items', (int)$tenant_id, $itemId, $itemName);
                if ($pdo instanceof PDO && $pdo->inTransaction()) { $pdo->commit(); }

                echo json_encode([
                    'success' => true,
                    'type' => 'delete_item',
                    'can_delete' => true,
                    'is_used' => false,
                    'message' => 'تم حذف الصنف نهائياً من قاعدة البيانات بنجاح ولا يمكن استرجاعه.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            break;

        case 'items_bulk':
            if (is_array($data)) {
                foreach ($data as $item) {
                    if (!$item || !isset($item['id'])) continue;
                    $itemId = (string)$item['id'];
                    $item['deleted'] = !empty($item['deleted']) ? 1 : 0;
                    $jsonData = json_encode($item, JSON_UNESCAPED_UNICODE);

                    $stmtCheck = $pdo->prepare("SELECT id FROM items WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                    $stmtCheck->execute([$tenant_id, $itemId, $itemId]);
                    $existingId = $stmtCheck->fetchColumn();

                    if ($existingId) {
                        $stmtUp = $pdo->prepare("UPDATE items SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                        $stmtUp->execute([$jsonData, $existingId, $tenant_id]);
                    } else {
                        $stmtIns = $pdo->prepare("INSERT INTO items (tenant_id, data) VALUES (?, ?)");
                        $stmtIns->execute([$tenant_id, $jsonData]);
                    }
                }
            }
            break;

        // --- 4. Warehouses ---
        case 'save_warehouse':
            if ($data && isset($data['id'])) {
                $whId = (string)$data['id'];
                $whName = $data['name'] ?? '';
                if (isDuplicateNameDB($pdo, $tenant_id, 'warehouses', $whName, $whId)) {
                    echo json_encode(['success' => false, 'error' => 'الاسم موجود مسبقاً، يرجى اختيار اسم آخر لتجنب التكرار.']);
                    exit;
                }
                $data['deleted'] = 0;
                $jsonData = json_encode($data, JSON_UNESCAPED_UNICODE);
                $stmtCheck = $pdo->prepare("SELECT id FROM warehouses WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                $stmtCheck->execute([$tenant_id, $whId, $whId]);
                $existingId = $stmtCheck->fetchColumn();
                if ($existingId) {
                    $stmtUp = $pdo->prepare("UPDATE warehouses SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                    $stmtUp->execute([$jsonData, $existingId, $tenant_id]);
                } else {
                    $stmtIns = $pdo->prepare("INSERT INTO warehouses (tenant_id, data) VALUES (?, ?)");
                    $stmtIns->execute([$tenant_id, $jsonData]);
                }
            }
            break;

        case 'warehouses_bulk':
        case 'warehouses':
            if (is_array($data)) {
                foreach ($data as $item) {
                    if (!$item || !isset($item['id'])) continue;
                    $whId = (string)$item['id'];
                    $item['deleted'] = !empty($item['deleted']) ? 1 : 0;
                    $jsonData = json_encode($item, JSON_UNESCAPED_UNICODE);
                    $stmtCheck = $pdo->prepare("SELECT id FROM warehouses WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                    $stmtCheck->execute([$tenant_id, $whId, $whId]);
                    $existingId = $stmtCheck->fetchColumn();
                    if ($existingId) {
                        $stmtUp = $pdo->prepare("UPDATE warehouses SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                        $stmtUp->execute([$jsonData, $existingId, $tenant_id]);
                    } else {
                        $stmtIns = $pdo->prepare("INSERT INTO warehouses (tenant_id, data) VALUES (?, ?)");
                        $stmtIns->execute([$tenant_id, $jsonData]);
                    }
                }
            }
            break;

        case 'delete_warehouse':
            if ($data && (isset($data['id']) || isset($data['name']))) {
                $whId = (string)($data['id'] ?? '');
                $whName = (string)($data['name'] ?? '');

                // Security check
                $usageResult = checkEntityUsageInDatabase($pdo, $tenant_id, 'warehouse', $whId, $whName, $data);
                if ($usageResult['is_used']) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'type' => 'delete_warehouse',
                        'can_delete' => false,
                        'is_used' => true,
                        'usage_count' => $usageResult['usage_count'],
                        'usages' => $usageResult['usages'],
                        'error' => 'لا يمكن حذف هذا المخزن نهائياً لأنه مدرج في سندات أو فواتير أو حركات مسجلة بالنظام.'
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                // Hard delete from database
                $numWhId = ctype_digit($whId) ? (int)$whId : -1;
                $stmtDel = $pdo->prepare("DELETE FROM warehouses WHERE tenant_id = ? AND (frontend_id = ? OR id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?)");
                $stmtDel->execute([$tenant_id, $whId, $numWhId, $whId]);
                if ($pdo instanceof PDO && $pdo->inTransaction()) { $pdo->commit(); }

                echo json_encode([
                    'success' => true,
                    'type' => 'delete_warehouse',
                    'can_delete' => true,
                    'is_used' => false,
                    'message' => 'تم حذف المخزن نهائياً من قاعدة البيانات بنجاح ولا يمكن استرجاعه.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            break;

        // --- 5. Customers ---
        case 'save_customer':
            if ($data && isset($data['id'])) {
                $cId = (string)$data['id'];
                $cName = $data['name'] ?? '';
                if (isDuplicateNameDB($pdo, $tenant_id, 'customers', $cName, $cId)) {
                    echo json_encode(['success' => false, 'error' => 'الاسم موجود مسبقاً، يرجى اختيار اسم آخر لتجنب التكرار.']);
                    exit;
                }

                // Normalize requested statementPin (Password)
                $rawPin = trim((string)($data['statementPin'] ?? ''));
                $rawPin = strtr($rawPin, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']);
                $reqPin = preg_replace('/[^0-9]/', '', $rawPin);

                // Validate unique statementPin across Customers & Suppliers (and maintain background receiptCodeNum)
                $stmtAllCust = $pdo->prepare("SELECT frontend_id, customer_id, data FROM customers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stmtAllCust->execute([$tenant_id]);
                $usedCodeNums = [];
                $usedPins = [];
                $reqCodeNum = isset($data['receiptCodeNum']) ? (int)$data['receiptCodeNum'] : 0;
                $reqCodeWord = trim((string)($data['receiptCodeWord'] ?? ''));

                while ($cRow = $stmtAllCust->fetch(PDO::FETCH_ASSOC)) {
                    $cObj = json_decode($cRow['data'], true) ?: [];
                    if (!empty($cObj['deleted'])) continue;
                    $otherId = (string)($cObj['id'] ?? $cRow['frontend_id'] ?? $cRow['customer_id'] ?? '');
                    if ($otherId === $cId) continue;

                    $otherNum = isset($cObj['receiptCodeNum']) ? (int)$cObj['receiptCodeNum'] : 0;
                    if ($otherNum >= 1) {
                        $usedCodeNums[$otherNum] = $cObj['name'] ?? 'عميل آخر';
                    }
                    $otherPinRaw = trim((string)($cObj['statementPin'] ?? ''));
                    $otherPinRaw = strtr($otherPinRaw, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']);
                    $otherPin = preg_replace('/[^0-9]/', '', $otherPinRaw);
                    if ($otherPin !== '') {
                        $usedPins[$otherPin] = $cObj['name'] ?? 'عميل آخر';
                        if ($reqPin !== '' && $otherPin === $reqPin) {
                            echo json_encode(['success' => false, 'error' => 'الرقم السري / الباسورد (' . $reqPin . ') مسجل مسبقاً باسم العميل: ' . ($cObj['name'] ?? '') . ' — يرجى اختيار باسورد آخر أو توليد رقم جديد.']);
                            exit;
                        }
                    }
                }

                $stmtAllSupp = $pdo->prepare("SELECT frontend_id, supplier_id, data FROM suppliers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stmtAllSupp->execute([$tenant_id]);
                while ($sRow = $stmtAllSupp->fetch(PDO::FETCH_ASSOC)) {
                    $sObj = json_decode($sRow['data'], true) ?: [];
                    if (!empty($sObj['deleted'])) continue;
                    $otherNum = isset($sObj['receiptCodeNum']) ? (int)$sObj['receiptCodeNum'] : 0;
                    if ($otherNum >= 1) {
                        $usedCodeNums[$otherNum] = $sObj['name'] ?? 'مورد آخر';
                    }
                    $otherPinRaw = trim((string)($sObj['statementPin'] ?? ''));
                    $otherPinRaw = strtr($otherPinRaw, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']);
                    $otherPin = preg_replace('/[^0-9]/', '', $otherPinRaw);
                    if ($otherPin !== '') {
                        $usedPins[$otherPin] = $sObj['name'] ?? 'مورد آخر';
                        if ($reqPin !== '' && $otherPin === $reqPin) {
                            echo json_encode(['success' => false, 'error' => 'الرقم السري / الباسورد (' . $reqPin . ') مسجل مسبقاً باسم المورد: ' . ($sObj['name'] ?? '') . ' — يرجى اختيار باسورد آخر أو توليد رقم جديد.']);
                            exit;
                        }
                    }
                }

                if ($reqCodeNum < 1 || isset($usedCodeNums[$reqCodeNum])) {
                    $cand = 1;
                    while (isset($usedCodeNums[$cand])) {
                        $cand++;
                    }
                    $data['receiptCodeNum'] = $cand;
                } else {
                    $data['receiptCodeNum'] = $reqCodeNum;
                }
                $data['receiptCodeWord'] = $reqCodeWord;

                if ($reqPin === '') {
                    for ($att = 0; $att < 900; $att++) {
                        $candPin = (string)random_int(100, 999);
                        if (!isset($usedPins[$candPin])) {
                            $reqPin = $candPin;
                            break;
                        }
                    }
                    if ($reqPin === '') {
                        $seqPin = 100;
                        while (isset($usedPins[(string)$seqPin])) {
                            $seqPin++;
                        }
                        $reqPin = (string)$seqPin;
                    }
                }
                $data['statementPin'] = $reqPin;
                $mode = trim((string)($data['statementAccessMode'] ?? ''));
                if (!in_array($mode, ['disabled', 'balance_only', 'detailed'], true)) {
                    $mode = (isset($data['allowStatementRequest']) && !$data['allowStatementRequest']) ? 'disabled' : 'detailed';
                }
                $data['statementAccessMode'] = $mode;
                $data['allowStatementRequest'] = ($mode !== 'disabled');

                foreach (['phone', 'whatsapp'] as $pf) {
                    if (!empty($data[$pf])) {
                        $data[$pf] = preg_replace('/^(00|\+)?2449([19]\d{8})$/', '${1}249$2', trim((string)$data[$pf]));
                    }
                }
                if (empty($data['whatsapp']) && !empty($data['phone'])) $data['whatsapp'] = $data['phone'];
                if (isset($data['creditLimit']) && !isset($data['credit_limit'])) $data['credit_limit'] = (float)$data['creditLimit'];
                if (isset($data['credit_limit']) && !isset($data['creditLimit'])) $data['creditLimit'] = (float)$data['credit_limit'];
                if (!isset($data['balance_type'])) $data['balance_type'] = 'debit';
                $data['deleted'] = 0;
                $stmtCheck = $pdo->prepare("SELECT id, data FROM customers WHERE tenant_id = ? AND (frontend_id = ? OR customer_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                $stmtCheck->execute([$tenant_id, $cId, $cId, $cId]);
                $existRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                $existingId = $existRow ? $existRow['id'] : false;
                $prevObjC = $existingId ? (json_decode($existRow['data'] ?? '{}', true) ?: []) : null;
                $data = mgNormalizeMasterOpeningForSave($data, 'customer', $pdo, (int)$tenant_id, $prevObjC);
                $jsonData = json_encode($data, JSON_UNESCAPED_UNICODE);
                if ($existingId) {
                    $stmtUp = $pdo->prepare("UPDATE customers SET customer_id = ?, data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                    $stmtUp->execute([$cId, $jsonData, $existingId, $tenant_id]);
                } else {
                    $stmtIns = $pdo->prepare("INSERT INTO customers (tenant_id, customer_id, data) VALUES (?, ?, ?)");
                    $stmtIns->execute([$tenant_id, $cId, $jsonData]);
                }
                $__pendingWelcomeEntity = [
                    'entity_type' => 'customer',
                    'entity' => $data,
                    'prev_entity' => $prevObjC,
                    'is_new' => !$existingId
                ];
            }
            break;

        case 'customers_bulk':
        case 'customers':
            if (is_array($data)) {
                foreach ($data as $item) {
                    if (!$item || !isset($item['id'])) continue;
                    $cId = (string)$item['id'];
                    $rawPin = trim((string)($item['statementPin'] ?? ''));
                    $rawPin = strtr($rawPin, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']);
                    $item['statementPin'] = preg_replace('/[^0-9]/', '', $rawPin);
                    $mode = trim((string)($item['statementAccessMode'] ?? ''));
                    if (!in_array($mode, ['disabled', 'balance_only', 'detailed'], true)) {
                        $mode = (isset($item['allowStatementRequest']) && !$item['allowStatementRequest']) ? 'disabled' : 'detailed';
                    }
                    $item['statementAccessMode'] = $mode;
                    $item['allowStatementRequest'] = ($mode !== 'disabled');
                    $item['deleted'] = !empty($item['deleted']) ? 1 : 0;
                    $jsonData = json_encode($item, JSON_UNESCAPED_UNICODE);

                    $stmtCheck = $pdo->prepare("SELECT id FROM customers WHERE tenant_id = ? AND (frontend_id = ? OR customer_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                    $stmtCheck->execute([$tenant_id, $cId, $cId, $cId]);
                    $existingId = $stmtCheck->fetchColumn();

                    if ($existingId) {
                        $stmtUp = $pdo->prepare("UPDATE customers SET customer_id = ?, data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                        $stmtUp->execute([$cId, $jsonData, $existingId, $tenant_id]);
                    } else {
                        $stmtIns = $pdo->prepare("INSERT INTO customers (tenant_id, customer_id, data) VALUES (?, ?, ?)");
                        $stmtIns->execute([$tenant_id, $cId, $jsonData]);
                    }
                }
            }
            break;

        case 'delete_customer':
            if ($data && (isset($data['id']) || isset($data['name']))) {
                $cId = (string)($data['id'] ?? '');
                $cName = (string)($data['name'] ?? '');

                // Security check
                $usageResult = checkEntityUsageInDatabase($pdo, $tenant_id, 'customer', $cId, $cName, $data);
                if ($usageResult['is_used']) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'type' => 'delete_customer',
                        'can_delete' => false,
                        'is_used' => true,
                        'usage_count' => $usageResult['usage_count'],
                        'usages' => $usageResult['usages'],
                        'error' => 'لا يمكن حذف هذا العميل نهائياً لأنه مدرج في سندات أو فواتير أو قيود مسجلة بالنظام.'
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                // Hard delete from database (strict-mode safe without nonexistent search_name)
                deleteEntityByTenantSafe($pdo, 'customers', (int)$tenant_id, $cId, $cName);
                if ($pdo instanceof PDO && $pdo->inTransaction()) { $pdo->commit(); }

                echo json_encode([
                    'success' => true,
                    'type' => 'delete_customer',
                    'can_delete' => true,
                    'is_used' => false,
                    'message' => 'تم حذف العميل نهائياً من قاعدة البيانات بنجاح ولا يمكن استرجاعه.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            break;

        // --- 6. Suppliers ---
        case 'save_supplier':
            if ($data && isset($data['id'])) {
                $sId = (string)$data['id'];
                $sName = $data['name'] ?? '';
                if (isDuplicateNameDB($pdo, $tenant_id, 'suppliers', $sName, $sId)) {
                    echo json_encode(['success' => false, 'error' => 'الاسم موجود مسبقاً، يرجى اختيار اسم آخر لتجنب التكرار.']);
                    exit;
                }

                // Normalize requested statementPin (Password)
                $rawPin = trim((string)($data['statementPin'] ?? ''));
                $rawPin = strtr($rawPin, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']);
                $reqPin = preg_replace('/[^0-9]/', '', $rawPin);

                // Validate unique statementPin across Customers & Suppliers (and maintain background receiptCodeNum)
                $usedCodeNums = [];
                $usedPins = [];
                $reqCodeNum = isset($data['receiptCodeNum']) ? (int)$data['receiptCodeNum'] : 0;
                $reqCodeWord = trim((string)($data['receiptCodeWord'] ?? ''));

                $stmtAllCust = $pdo->prepare("SELECT frontend_id, customer_id, data FROM customers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stmtAllCust->execute([$tenant_id]);
                while ($cRow = $stmtAllCust->fetch(PDO::FETCH_ASSOC)) {
                    $cObj = json_decode($cRow['data'], true) ?: [];
                    if (!empty($cObj['deleted'])) continue;
                    $otherNum = isset($cObj['receiptCodeNum']) ? (int)$cObj['receiptCodeNum'] : 0;
                    if ($otherNum >= 1) {
                        $usedCodeNums[$otherNum] = $cObj['name'] ?? 'عميل آخر';
                    }
                    $otherPinRaw = trim((string)($cObj['statementPin'] ?? ''));
                    $otherPinRaw = strtr($otherPinRaw, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']);
                    $otherPin = preg_replace('/[^0-9]/', '', $otherPinRaw);
                    if ($otherPin !== '') {
                        $usedPins[$otherPin] = $cObj['name'] ?? 'عميل آخر';
                        if ($reqPin !== '' && $otherPin === $reqPin) {
                            echo json_encode(['success' => false, 'error' => 'الرقم السري / الباسورد (' . $reqPin . ') مسجل مسبقاً باسم العميل: ' . ($cObj['name'] ?? '') . ' — يرجى اختيار باسورد آخر أو توليد رقم جديد.']);
                            exit;
                        }
                    }
                }

                $stmtAllSupp = $pdo->prepare("SELECT frontend_id, supplier_id, data FROM suppliers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stmtAllSupp->execute([$tenant_id]);
                while ($sRow = $stmtAllSupp->fetch(PDO::FETCH_ASSOC)) {
                    $sObj = json_decode($sRow['data'], true) ?: [];
                    if (!empty($sObj['deleted'])) continue;
                    $otherId = (string)($sObj['id'] ?? $sRow['frontend_id'] ?? $sRow['supplier_id'] ?? '');
                    if ($otherId === $sId) continue;

                    $otherNum = isset($sObj['receiptCodeNum']) ? (int)$sObj['receiptCodeNum'] : 0;
                    if ($otherNum >= 1) {
                        $usedCodeNums[$otherNum] = $sObj['name'] ?? 'مورد آخر';
                    }
                    $otherPinRaw = trim((string)($sObj['statementPin'] ?? ''));
                    $otherPinRaw = strtr($otherPinRaw, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']);
                    $otherPin = preg_replace('/[^0-9]/', '', $otherPinRaw);
                    if ($otherPin !== '') {
                        $usedPins[$otherPin] = $sObj['name'] ?? 'مورد آخر';
                        if ($reqPin !== '' && $otherPin === $reqPin) {
                            echo json_encode(['success' => false, 'error' => 'الرقم السري / الباسورد (' . $reqPin . ') مسجل مسبقاً باسم المورد: ' . ($sObj['name'] ?? '') . ' — يرجى اختيار باسورد آخر أو توليد رقم جديد.']);
                            exit;
                        }
                    }
                }

                if ($reqCodeNum < 1 || isset($usedCodeNums[$reqCodeNum])) {
                    $cand = 1;
                    while (isset($usedCodeNums[$cand])) {
                        $cand++;
                    }
                    $data['receiptCodeNum'] = $cand;
                } else {
                    $data['receiptCodeNum'] = $reqCodeNum;
                }
                $data['receiptCodeWord'] = $reqCodeWord;

                if ($reqPin === '') {
                    for ($att = 0; $att < 900; $att++) {
                        $candPin = (string)random_int(100, 999);
                        if (!isset($usedPins[$candPin])) {
                            $reqPin = $candPin;
                            break;
                        }
                    }
                    if ($reqPin === '') {
                        $seqPin = 100;
                        while (isset($usedPins[(string)$seqPin])) {
                            $seqPin++;
                        }
                        $reqPin = (string)$seqPin;
                    }
                }
                $data['statementPin'] = $reqPin;
                $mode = trim((string)($data['statementAccessMode'] ?? ''));
                if (!in_array($mode, ['disabled', 'balance_only', 'detailed'], true)) {
                    $mode = (isset($data['allowStatementRequest']) && !$data['allowStatementRequest']) ? 'disabled' : 'detailed';
                }
                $data['statementAccessMode'] = $mode;
                $data['allowStatementRequest'] = ($mode !== 'disabled');
                foreach (['phone', 'whatsapp'] as $pf) {
                    if (!empty($data[$pf])) {
                        $data[$pf] = preg_replace('/^(00|\+)?2449([19]\d{8})$/', '${1}249$2', trim((string)$data[$pf]));
                    }
                }
                if (empty($data['whatsapp']) && !empty($data['phone'])) $data['whatsapp'] = $data['phone'];
                if (isset($data['creditLimit']) && !isset($data['credit_limit'])) $data['credit_limit'] = (float)$data['creditLimit'];
                if (isset($data['credit_limit']) && !isset($data['creditLimit'])) $data['creditLimit'] = (float)$data['credit_limit'];
                if (!isset($data['balance_type'])) $data['balance_type'] = 'credit';
                $data['deleted'] = 0;
                $sPhoneVal = trim((string)($data['phone'] ?? $data['whatsapp'] ?? ''));
                $stmtCheck = $pdo->prepare("SELECT id, data FROM suppliers WHERE tenant_id = ? AND (frontend_id = ? OR supplier_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                $stmtCheck->execute([$tenant_id, $sId, $sId, $sId]);
                $existRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                $existingId = $existRow ? $existRow['id'] : false;
                $prevObjS = $existingId ? (json_decode($existRow['data'] ?? '{}', true) ?: []) : null;
                $data = mgNormalizeMasterOpeningForSave($data, 'supplier', $pdo, (int)$tenant_id, $prevObjS);
                $jsonData = json_encode($data, JSON_UNESCAPED_UNICODE);
                if ($existingId) {
                    $stmtUp = $pdo->prepare("UPDATE suppliers SET supplier_id = ?, data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                    $stmtUp->execute([$sId, $jsonData, $existingId, $tenant_id]);
                } else {
                    $stmtIns = $pdo->prepare("INSERT INTO suppliers (tenant_id, supplier_id, data) VALUES (?, ?, ?)");
                    $stmtIns->execute([$tenant_id, $sId, $jsonData]);
                }
                $__pendingWelcomeEntity = [
                    'entity_type' => 'supplier',
                    'entity' => $data,
                    'prev_entity' => $prevObjS,
                    'is_new' => !$existingId
                ];
            }
            break;

        case 'suppliers_bulk':
        case 'suppliers':
            if (is_array($data)) {
                foreach ($data as $item) {
                    if (!$item || !isset($item['id'])) continue;
                    $sId = (string)$item['id'];
                    $sNameVal = trim((string)($item['name'] ?? ''));
                    $sPhoneVal = trim((string)($item['phone'] ?? $item['whatsapp'] ?? ''));
                    $rawPin = trim((string)($item['statementPin'] ?? ''));
                    $rawPin = strtr($rawPin, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']);
                    $item['statementPin'] = preg_replace('/[^0-9]/', '', $rawPin);
                    $mode = trim((string)($item['statementAccessMode'] ?? ''));
                    if (!in_array($mode, ['disabled', 'balance_only', 'detailed'], true)) {
                        $mode = (isset($item['allowStatementRequest']) && !$item['allowStatementRequest']) ? 'disabled' : 'detailed';
                    }
                    $item['statementAccessMode'] = $mode;
                    $item['allowStatementRequest'] = ($mode !== 'disabled');
                    $item['deleted'] = !empty($item['deleted']) ? 1 : 0;
                    $jsonData = json_encode($item, JSON_UNESCAPED_UNICODE);

                    $stmtCheck = $pdo->prepare("SELECT id FROM suppliers WHERE tenant_id = ? AND (frontend_id = ? OR supplier_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                    $stmtCheck->execute([$tenant_id, $sId, $sId, $sId]);
                    $existingId = $stmtCheck->fetchColumn();

                    if ($existingId) {
                        $stmtUp = $pdo->prepare("UPDATE suppliers SET supplier_id = ?, data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                        $stmtUp->execute([$sId, $jsonData, $existingId, $tenant_id]);
                    } else {
                        $stmtIns = $pdo->prepare("INSERT INTO suppliers (tenant_id, supplier_id, data) VALUES (?, ?, ?)");
                        $stmtIns->execute([$tenant_id, $sId, $jsonData]);
                    }
                }
            }
            break;

        case 'delete_supplier':
            if ($data && (isset($data['id']) || isset($data['name']))) {
                $sId = (string)($data['id'] ?? '');
                $sName = (string)($data['name'] ?? '');

                // Security check
                $usageResult = checkEntityUsageInDatabase($pdo, $tenant_id, 'supplier', $sId, $sName, $data);
                if ($usageResult['is_used']) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'type' => 'delete_supplier',
                        'can_delete' => false,
                        'is_used' => true,
                        'usage_count' => $usageResult['usage_count'],
                        'usages' => $usageResult['usages'],
                        'error' => 'لا يمكن حذف هذا المورد نهائياً لأنه مدرج في سندات أو فواتير أو قيود مسجلة بالنظام.'
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                // Hard delete from database
                $numSupId = ctype_digit($sId) ? (int)$sId : -1;
                $stmtDel = $pdo->prepare("DELETE FROM suppliers WHERE tenant_id = ? AND (frontend_id = ? OR id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?)");
                $stmtDel->execute([$tenant_id, $sId, $numSupId, $sName, $sId]);
                if ($pdo instanceof PDO && $pdo->inTransaction()) { $pdo->commit(); }

                echo json_encode([
                    'success' => true,
                    'type' => 'delete_supplier',
                    'can_delete' => true,
                    'is_used' => false,
                    'message' => 'تم حذف المورد نهائياً من قاعدة البيانات بنجاح ولا يمكن استرجاعه.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            break;

        // --- 7. Banks ---
        case 'save_bank':
            if ($data && isset($data['id'])) {
                $bId = (string)$data['id'];
                $bOfficial = trim((string)($data['bankName'] ?? ($data['name'] ?? '')));
                $bBranch = trim((string)($data['branch'] ?? ''));
                $bAcc = trim((string)($data['glAccount'] ?? ($data['accountNumber'] ?? '')));
                $bShort = trim((string)($data['shortName'] ?? ''));
                $normBank = function($s) { return mb_strtolower(trim(preg_replace('/\s+/u', ' ', str_replace(['أ','إ','آ','ة'], ['ا','ا','ا','ه'], (string)$s))), 'UTF-8'); };
                $stDup = $pdo->prepare("SELECT data FROM banks WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stDup->execute([$tenant_id]);
                while ($rDup = $stDup->fetch(PDO::FETCH_ASSOC)) {
                    $dDup = json_decode($rDup['data'] ?? '{}', true);
                    if (!$dDup || !empty($dDup['deleted']) || (string)($dDup['id'] ?? '') === $bId) continue;
                    $exOff = $normBank($dDup['bankName'] ?? ($dDup['name'] ?? ''));
                    $exBr  = $normBank($dDup['branch'] ?? '');
                    $exAcc = $normBank($dDup['glAccount'] ?? ($dDup['accountNumber'] ?? ''));
                    $exSh  = $normBank($dDup['shortName'] ?? ($dDup['name'] ?? ''));
                    if ($exOff === $normBank($bOfficial) && $exBr === $normBank($bBranch) && $exAcc === $normBank($bAcc)) {
                        echo json_encode(['success' => false, 'error' => 'نفس البنك ونفس الفرع ونفس رقم الحساب مسجل مسبقاً.']);
                        exit;
                    }
                    if ($bShort !== '' && $exSh === $normBank($bShort)) {
                        echo json_encode(['success' => false, 'error' => 'هذا الاسم المختصر مستخدم في حساب بنكي آخر.']);
                        exit;
                    }
                }
                $data['deleted'] = 0;
                $stmtCheck = $pdo->prepare("SELECT id, data FROM banks WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                $stmtCheck->execute([$tenant_id, $bId, $bId]);
                $existRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                $existingId = $existRow ? $existRow['id'] : false;
                $prevObjB = $existingId ? (json_decode($existRow['data'] ?? '{}', true) ?: []) : null;
                $data = mgNormalizeMasterOpeningForSave($data, 'bank', $pdo, (int)$tenant_id, $prevObjB);
                $jsonData = json_encode($data, JSON_UNESCAPED_UNICODE);
                if ($existingId) {
                    $stmtUp = $pdo->prepare("UPDATE banks SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                    $stmtUp->execute([$jsonData, $existingId, $tenant_id]);
                } else {
                    $stmtIns = $pdo->prepare("INSERT INTO banks (tenant_id, data) VALUES (?, ?)");
                    $stmtIns->execute([$tenant_id, $jsonData]);
                }
            }
            break;

        case 'save_sudan_banks_directory':
            if ($data && isset($data['banks']) && is_array($data['banks'])) {
                $cleanDir = [];
                foreach ($data['banks'] as $sb) {
                    $nm = trim((string)($sb['name'] ?? ''));
                    if ($nm === '') continue;
                    $cleanDir[] = [
                        'code' => trim((string)($sb['code'] ?? '')),
                        'name' => $nm,
                        'bban_pattern' => trim((string)($sb['bban_pattern'] ?? '')),
                        'app' => trim((string)($sb['app'] ?? $nm))
                    ];
                }
                if (count($cleanDir) > 0) {
                    $jsonDir = json_encode($cleanDir, JSON_UNESCAPED_UNICODE);
                    $stDir = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('erp_sudan_banks_directory_v1', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                    $stDir->execute([$jsonDir]);
                }
            }
            break;

        case 'banks_bulk':
        case 'banks':
            if (is_array($data)) {
                foreach ($data as $item) {
                    if (!$item || !isset($item['id'])) continue;
                    $bId = (string)$item['id'];
                    $item['deleted'] = !empty($item['deleted']) ? 1 : 0;
                    $jsonData = json_encode($item, JSON_UNESCAPED_UNICODE);
                    $stmtCheck = $pdo->prepare("SELECT id FROM banks WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                    $stmtCheck->execute([$tenant_id, $bId, $bId]);
                    $existingId = $stmtCheck->fetchColumn();
                    if ($existingId) {
                        $stmtUp = $pdo->prepare("UPDATE banks SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                        $stmtUp->execute([$jsonData, $existingId, $tenant_id]);
                    } else {
                        $stmtIns = $pdo->prepare("INSERT INTO banks (tenant_id, data) VALUES (?, ?)");
                        $stmtIns->execute([$tenant_id, $jsonData]);
                    }
                }
            }
            break;

        case 'delete_bank':
            if ($data && (isset($data['id']) || isset($data['name']))) {
                $bId = (string)($data['id'] ?? '');
                $bName = (string)($data['name'] ?? '');

                // Security check
                $usageResult = checkEntityUsageInDatabase($pdo, $tenant_id, 'bank', $bId, $bName, $data);
                if ($usageResult['is_used']) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'type' => 'delete_bank',
                        'can_delete' => false,
                        'is_used' => true,
                        'usage_count' => $usageResult['usage_count'],
                        'usages' => $usageResult['usages'],
                        'error' => 'لا يمكن حذف هذا البنك نهائياً لأنه مدرج في سندات أو فواتير أو حركات دفع/قبض مسجلة بالنظام.'
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                // Hard delete from database
                $numBankId = ctype_digit($bId) ? (int)$bId : -1;
                $stmtDel = $pdo->prepare("DELETE FROM banks WHERE tenant_id = ? AND (frontend_id = ? OR id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?)");
                $stmtDel->execute([$tenant_id, $bId, $numBankId, $bId]);
                if ($pdo instanceof PDO && $pdo->inTransaction()) { $pdo->commit(); }

                echo json_encode([
                    'success' => true,
                    'type' => 'delete_bank',
                    'can_delete' => true,
                    'is_used' => false,
                    'message' => 'تم حذف البنك نهائياً من قاعدة البيانات بنجاح ولا يمكن استرجاعه.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            break;

        // --- 8. Safes ---
        case 'save_safe':
            if ($data && isset($data['id'])) {
                $sId = (string)$data['id'];
                $sName = $data['name'] ?? '';
                if (isDuplicateNameDB($pdo, $tenant_id, 'safes', $sName, $sId)) {
                    echo json_encode(['success' => false, 'error' => 'الاسم موجود مسبقاً، يرجى اختيار اسم آخر لتجنب التكرار.']);
                    exit;
                }
                $data['deleted'] = 0;
                $stmtCheck = $pdo->prepare("SELECT id, data FROM safes WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                $stmtCheck->execute([$tenant_id, $sId, $sId]);
                $existRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                $existingId = $existRow ? $existRow['id'] : false;
                $prevObjSf = $existingId ? (json_decode($existRow['data'] ?? '{}', true) ?: []) : null;
                $data = mgNormalizeMasterOpeningForSave($data, 'safe', $pdo, (int)$tenant_id, $prevObjSf);
                $jsonData = json_encode($data, JSON_UNESCAPED_UNICODE);
                if ($existingId) {
                    $stmtUp = $pdo->prepare("UPDATE safes SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                    $stmtUp->execute([$jsonData, $existingId, $tenant_id]);
                } else {
                    $stmtIns = $pdo->prepare("INSERT INTO safes (tenant_id, data) VALUES (?, ?)");
                    $stmtIns->execute([$tenant_id, $jsonData]);
                }
            }
            break;

        case 'safes_bulk':
        case 'safes':
            if (is_array($data)) {
                foreach ($data as $item) {
                    if (!$item || !isset($item['id'])) continue;
                    $sId = (string)$item['id'];
                    $item['deleted'] = !empty($item['deleted']) ? 1 : 0;
                    $jsonData = json_encode($item, JSON_UNESCAPED_UNICODE);
                    $stmtCheck = $pdo->prepare("SELECT id FROM safes WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                    $stmtCheck->execute([$tenant_id, $sId, $sId]);
                    $existingId = $stmtCheck->fetchColumn();
                    if ($existingId) {
                        $stmtUp = $pdo->prepare("UPDATE safes SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                        $stmtUp->execute([$jsonData, $existingId, $tenant_id]);
                    } else {
                        $stmtIns = $pdo->prepare("INSERT INTO safes (tenant_id, data) VALUES (?, ?)");
                        $stmtIns->execute([$tenant_id, $jsonData]);
                    }
                }
            }
            break;

        case 'delete_safe':
            if ($data && (isset($data['id']) || isset($data['name']))) {
                $sId = (string)($data['id'] ?? '');
                $sName = (string)($data['name'] ?? '');

                // Security check
                $usageResult = checkEntityUsageInDatabase($pdo, $tenant_id, 'safe', $sId, $sName, $data);
                if ($usageResult['is_used']) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'type' => 'delete_safe',
                        'can_delete' => false,
                        'is_used' => true,
                        'usage_count' => $usageResult['usage_count'],
                        'usages' => $usageResult['usages'],
                        'error' => 'لا يمكن حذف هذه الخزينة نهائياً لأنها مدرجة في سندات أو فواتير أو حركات نقدية مسجلة بالنظام.'
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                // Hard delete from database
                $numSafeId = ctype_digit($sId) ? (int)$sId : -1;
                $stmtDel = $pdo->prepare("DELETE FROM safes WHERE tenant_id = ? AND (frontend_id = ? OR id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?)");
                $stmtDel->execute([$tenant_id, $sId, $numSafeId, $sId]);
                if ($pdo instanceof PDO && $pdo->inTransaction()) { $pdo->commit(); }

                echo json_encode([
                    'success' => true,
                    'type' => 'delete_safe',
                    'can_delete' => true,
                    'is_used' => false,
                    'message' => 'تم حذف الخزينة نهائياً من قاعدة البيانات بنجاح ولا يمكن استرجاعها.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            break;

        // --- 9. Employees / Users ---
        case 'save_employee':
        case 'save_user':
            if ($data && isset($data['id'])) {
                $uId = (string)$data['id'];
                $uName = $data['username'] ?? $data['name'] ?? '';
                if (empty($uName)) {
                    $uName = $data['fullName'] ?? ('user_' . $uId);
                }
                if (isDuplicateNameDB($pdo, $tenant_id, 'users', $uName, $uId)) {
                    echo json_encode(['success' => false, 'error' => 'الاسم موجود مسبقاً، يرجى اختيار اسم آخر لتجنب التكرار.']);
                    exit;
                }
                $uRole = $data['role'] ?? (($data['userType'] ?? '') === 'admin' ? 'admin' : 'cashier');
                $uStatus = $data['status'] ?? 'active';
                $rawPass = !empty($data['password']) ? trim($data['password']) : '123456';
                $hashedPass = password_hash($rawPass, PASSWORD_DEFAULT);
                $data['deleted'] = 0;
                $dataToSave = $data;
                unset($dataToSave['password']);
                $jsonData = json_encode($dataToSave, JSON_UNESCAPED_UNICODE);

                $stmtCheck = $pdo->prepare("SELECT id, password FROM users WHERE tenant_id = ? AND (frontend_id = ? OR id = ? OR LOWER(TRIM(username)) = LOWER(TRIM(?)) OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) ORDER BY (LOWER(TRIM(username)) = LOWER(TRIM(?))) DESC, id ASC LIMIT 1");
                $stmtCheck->execute([$tenant_id, $uId, $uId, $uName, $uId, $uName]);
                $existingRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);

                if ($existingRow) {
                    if (!empty($data['password'])) {
                        $stmtUp = $pdo->prepare("UPDATE users SET data = ?, username = COALESCE(NULLIF(username, ''), ?), password = ?, role = ?, status = ?, updated_at = NOW() WHERE id = ?");
                        $stmtUp->execute([$jsonData, $uName, $hashedPass, $uRole, $uStatus, $existingRow['id']]);
                    } else {
                        $passSql = empty($existingRow['password']) ? ", password = " . $pdo->quote($hashedPass) : "";
                        $stmtUp = $pdo->prepare("UPDATE users SET data = ?, username = COALESCE(NULLIF(username, ''), ?){$passSql}, role = ?, status = ?, updated_at = NOW() WHERE id = ?");
                        $stmtUp->execute([$jsonData, $uName, $uRole, $uStatus, $existingRow['id']]);
                    }
                } else {
                    $stmtIns = $pdo->prepare("INSERT INTO users (tenant_id, data, username, password, role, status) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmtIns->execute([$tenant_id, $jsonData, $uName, $hashedPass, $uRole, $uStatus]);
                }
                if ($pdo instanceof PDO && $pdo->inTransaction()) { $pdo->commit(); }
                echo json_encode(['success' => true, 'id' => $uId], JSON_UNESCAPED_UNICODE);
                exit;
            }
            break;

        case 'delete_user':
        case 'delete_employee':
            if ($data && (isset($data['id']) || isset($data['username']))) {
                $uId = (string)($data['id'] ?? '');
                $uName = (string)($data['username'] ?? $data['name'] ?? '');

                if (in_array(strtolower($uName), ['admin', 'c']) || $uId === 'u_admin_default') {
                    echo json_encode([
                        'success' => false,
                        'is_used' => true,
                        'can_delete' => false,
                        'message' => 'لا يمكن حذف الحساب السيادي للنظام.'
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                $usageResult = checkEntityUsageInDatabase($pdo, $tenant_id, 'user', $uId, $uName, $data);
                if ($usageResult['is_used']) {
                    echo json_encode([
                        'success' => false,
                        'type' => 'delete_user',
                        'can_delete' => false,
                        'is_used' => true,
                        'usage_count' => $usageResult['usage_count'],
                        'usages' => $usageResult['usages'],
                        'message' => 'لا يمكن حذف هذا المستخدم نهائياً نظراً لوجود عمليات أو فواتير أو سندات مرتبطة به في النظام. يمكنك بدلاً من ذلك تعطيل حسابه لمنعه من الدخول والعمل.'
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                $numUsrId = ctype_digit($uId) ? (int)$uId : -1;
                $stmtDel = $pdo->prepare("DELETE FROM users WHERE tenant_id = ? AND (frontend_id = ? OR id = ? OR username = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?)");
                $stmtDel->execute([$tenant_id, $uId, $numUsrId, $uName, $uId]);
                if ($pdo instanceof PDO && $pdo->inTransaction()) { $pdo->commit(); }

                echo json_encode([
                    'success' => true,
                    'type' => 'delete_user',
                    'can_delete' => true,
                    'is_used' => false,
                    'message' => 'تم حذف المستخدم نهائياً بنجاح.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            break;

        case 'toggle_user_status':
        case 'update_user_status':
            if ($data && isset($data['id'])) {
                $uId = (string)$data['id'];
                $newStatus = ($data['status'] === 'inactive') ? 'inactive' : 'active';
                $numUsrId = ctype_digit($uId) ? (int)$uId : -1;
                $stmtCheck = $pdo->prepare("SELECT id, data FROM users WHERE tenant_id = ? AND (frontend_id = ? OR id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                $stmtCheck->execute([$tenant_id, $uId, $numUsrId, $uId]);
                $userRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                if ($userRow) {
                    $uData = json_decode($userRow['data'] ?? '{}', true) ?: [];
                    $uData['status'] = $newStatus;
                    $updatedJson = json_encode($uData, JSON_UNESCAPED_UNICODE);
                    $stmtUp = $pdo->prepare("UPDATE users SET status = ?, data = ?, updated_at = NOW() WHERE id = ?");
                    $stmtUp->execute([$newStatus, $updatedJson, $userRow['id']]);
                }
                if ($pdo instanceof PDO && $pdo->inTransaction()) { $pdo->commit(); }
                echo json_encode(['success' => true, 'status' => $newStatus], JSON_UNESCAPED_UNICODE);
                exit;
            }
            break;

        case 'employees_bulk':
        case 'users_bulk':
        case 'users':
            if (is_array($data)) {
                foreach ($data as $item) {
                    if (!$item || !isset($item['id'])) continue;
                    $uId = (string)$item['id'];
                    $uName = $item['username'] ?? $item['name'] ?? '';
                    if (empty($uName)) {
                        $uName = $item['fullName'] ?? ('user_' . $uId);
                    }
                    $uRole = $item['role'] ?? (($item['userType'] ?? '') === 'admin' ? 'admin' : 'cashier');
                    $uStatus = $item['status'] ?? 'active';
                    $item['deleted'] = !empty($item['deleted']) ? 1 : 0;
                    $rawPass = !empty($item['password']) ? trim($item['password']) : '123456';
                    $hashedPass = password_hash($rawPass, PASSWORD_DEFAULT);
                    $itemToSave = $item;
                    unset($itemToSave['password']);
                    $jsonData = json_encode($itemToSave, JSON_UNESCAPED_UNICODE);

                    $numUsrId = ctype_digit($uId) ? (int)$uId : -1;
                    $stmtCheck = $pdo->prepare("SELECT id, password FROM users WHERE tenant_id = ? AND (frontend_id = ? OR id = ? OR LOWER(TRIM(username)) = LOWER(TRIM(?)) OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) ORDER BY (LOWER(TRIM(username)) = LOWER(TRIM(?))) DESC, id ASC LIMIT 1");
                    $stmtCheck->execute([$tenant_id, $uId, $numUsrId, $uName, $uId, $uName]);
                    $existingRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                    if ($existingRow) {
                        if (!empty($item['password'])) {
                            $stmtUp = $pdo->prepare("UPDATE users SET data = ?, username = COALESCE(NULLIF(username, ''), ?), password = ?, role = ?, status = ?, updated_at = NOW() WHERE id = ?");
                            $stmtUp->execute([$jsonData, $uName, $hashedPass, $uRole, $uStatus, $existingRow['id']]);
                        } else {
                            $passSql = empty($existingRow['password']) ? ", password = " . $pdo->quote($hashedPass) : "";
                            $stmtUp = $pdo->prepare("UPDATE users SET data = ?, username = COALESCE(NULLIF(username, ''), ?){$passSql}, role = ?, status = ?, updated_at = NOW() WHERE id = ?");
                            $stmtUp->execute([$jsonData, $uName, $uRole, $uStatus, $existingRow['id']]);
                        }
                    } else {
                        $stmtIns = $pdo->prepare("INSERT INTO users (tenant_id, data, username, password, role, status) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmtIns->execute([$tenant_id, $jsonData, $uName, $hashedPass, $uRole, $uStatus]);
                    }
                }
            }
            break;

        // --- 10. Units ---
        case 'delete_unit':
            if ($data && (isset($data['name']) || isset($data['id']))) {
                $unitName = (string)($data['name'] ?? $data['id'] ?? '');

                // Security check
                $usageResult = checkEntityUsageInDatabase($pdo, $tenant_id, 'unit', $unitName, $unitName, $data);
                if ($usageResult['is_used']) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'type' => 'delete_unit',
                        'can_delete' => false,
                        'is_used' => true,
                        'usage_count' => $usageResult['usage_count'],
                        'usages' => $usageResult['usages'],
                        'error' => 'لا يمكن حذف هذه الوحدة نهائياً لأنها مستخدمة في بطاقات أصناف أو فواتير أو سندات مسجلة بالنظام.'
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                // Remove unit from tenant-scoped settings
                $tUnitsKey = 'tenant_' . $tenant_id . '_erp_global_units_v1';
                $stmt = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'erp_global_units_v1') ORDER BY (setting_key = ?) DESC LIMIT 1");
                $stmt->execute([$tUnitsKey, $tUnitsKey]);
                $cur = json_decode($stmt->fetchColumn() ?: '[]', true) ?: [];
                $newUnits = array_values(array_filter($cur, function($u) use ($unitName) {
                    return trim($u) !== trim($unitName);
                }));
                $newUnitsJson = json_encode($newUnits, JSON_UNESCAPED_UNICODE);
                $stmtUp = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
                $stmtUp->execute([$tUnitsKey, $newUnitsJson]);
                if ((int)$tenant_id === 12) {
                    $stmtUp->execute(['erp_global_units_v1', $newUnitsJson]);
                }

                if ($pdo instanceof PDO && $pdo->inTransaction()) $pdo->commit();
                echo json_encode([
                    'success' => true,
                    'type' => 'delete_unit',
                    'can_delete' => true,
                    'is_used' => false,
                    'message' => 'تم حذف الوحدة نهائياً من قاعدة البيانات بنجاح.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            break;

        // --- 11. Cost Centers ---
        case 'delete_cost_center':
            if ($data && (isset($data['id']) || isset($data['name']))) {
                $ccId = (string)($data['id'] ?? '');
                $ccName = (string)($data['name'] ?? '');

                // Security check
                $usageResult = checkEntityUsageInDatabase($pdo, $tenant_id, 'cost_center', $ccId, $ccName, $data);
                if ($usageResult['is_used']) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'type' => 'delete_cost_center',
                        'can_delete' => false,
                        'is_used' => true,
                        'usage_count' => $usageResult['usage_count'],
                        'usages' => $usageResult['usages'],
                        'error' => 'لا يمكن حذف مركز التكلفة هذا نهائياً لأنه مدرج في سندات أو فواتير أو قيود مسجلة بالنظام.'
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                // Remove from tenant-scoped settings
                $tCcKey = 'tenant_' . $tenant_id . '_erp_cost_centers_v1';
                $stmt = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'erp_cost_centers_v1') ORDER BY (setting_key = ?) DESC LIMIT 1");
                $stmt->execute([$tCcKey, $tCcKey]);
                $cur = json_decode($stmt->fetchColumn() ?: '[]', true) ?: [];
                $newCC = array_values(array_filter($cur, function($c) use ($ccId, $ccName) {
                    if (is_array($c)) {
                        if ($ccId && ($c['id'] ?? '') === $ccId) return false;
                        if ($ccName && ($c['name'] ?? '') === $ccName) return false;
                    }
                    return true;
                }));
                $newCcJson = json_encode($newCC, JSON_UNESCAPED_UNICODE);
                $stmtUp = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
                $stmtUp->execute([$tCcKey, $newCcJson]);
                if ((int)$tenant_id === 12) {
                    $stmtUp->execute(['erp_cost_centers_v1', $newCcJson]);
                }

                if ($pdo instanceof PDO && $pdo->inTransaction()) $pdo->commit();
                echo json_encode([
                    'success' => true,
                    'type' => 'delete_cost_center',
                    'can_delete' => true,
                    'is_used' => false,
                    'message' => 'تم حذف مركز التكلفة نهائياً من قاعدة البيانات بنجاح.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            break;

        // --- 12. Categories ---
        case 'delete_category':
            if ($data && (isset($data['name']) || isset($data['id']))) {
                $catName = (string)($data['name'] ?? $data['id'] ?? '');

                // Security check
                $usageResult = checkEntityUsageInDatabase($pdo, $tenant_id, 'category', $catName, $catName, $data);
                if ($usageResult['is_used']) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'type' => 'delete_category',
                        'can_delete' => false,
                        'is_used' => true,
                        'usage_count' => $usageResult['usage_count'],
                        'usages' => $usageResult['usages'],
                        'error' => 'لا يمكن حذف هذه الفئة نهائياً لأنها مرتبطة بأصناف مسجلة بالنظام.'
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                // Remove category from tenant-scoped settings
                $tCatsKey = 'tenant_' . $tenant_id . '_erp_categories_v1';
                $stmt = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'erp_categories_v1') ORDER BY (setting_key = ?) DESC LIMIT 1");
                $stmt->execute([$tCatsKey, $tCatsKey]);
                $cur = json_decode($stmt->fetchColumn() ?: '[]', true) ?: [];
                $newCats = array_values(array_filter($cur, function($c) use ($catName) {
                    return trim($c) !== trim($catName);
                }));
                $newCatsJson = json_encode($newCats, JSON_UNESCAPED_UNICODE);
                $stmtUp = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
                $stmtUp->execute([$tCatsKey, $newCatsJson]);
                if ((int)$tenant_id === 12) {
                    $stmtUp->execute(['erp_categories_v1', $newCatsJson]);
                }

                if ($pdo instanceof PDO && $pdo->inTransaction()) $pdo->commit();
                echo json_encode([
                    'success' => true,
                    'type' => 'delete_category',
                    'can_delete' => true,
                    'is_used' => false,
                    'message' => 'تم حذف الفئة نهائياً من قاعدة البيانات بنجاح.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            break;
        // --- 13. Chart of Accounts (شجرة الحسابات) ---
        case 'save_account':
            if ($data && isset($data['id'])) {
                $aId = (string)$data['id'];
                $aName = trim((string)($data['name'] ?? ''));
                $aCode = trim((string)($data['code'] ?? ''));
                if ($aName === '' || $aCode === '') {
                    echo json_encode(['success' => false, 'error' => 'يرجى إدخال كود واسم الحساب'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                $data['deleted'] = 0;
                $stmtChk = $pdo->prepare("SELECT id, data FROM accounts WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.code')) = ?) LIMIT 1");
                $stmtChk->execute([$tenant_id, $aId, $aId, $aCode]);
                $existRow = $stmtChk->fetch(PDO::FETCH_ASSOC);
                if ($existRow) {
                    if (empty($data['_forceBalanceOverride'])) {
                        $prevA = json_decode($existRow['data'] ?? '{}', true) ?: [];
                        if (isset($prevA['currentBalance']) && is_numeric($prevA['currentBalance'])) {
                            $oldOp = (float)($prevA['openingBalance'] ?? 0);
                            $newOp = (float)($data['openingBalance'] ?? $oldOp);
                            $data['currentBalance'] = round((float)$prevA['currentBalance'] + ($newOp - $oldOp), 2);
                        }
                    }
                    $data['deleted'] = 0;
                    $pdo->prepare("UPDATE accounts SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([json_encode($data, JSON_UNESCAPED_UNICODE), $existRow['id'], $tenant_id]);
                } else {
                    $data['deleted'] = 0;
                    $data['currentBalance'] = (float)($data['currentBalance'] ?? ($data['openingBalance'] ?? 0));
                    $pdo->prepare("INSERT INTO accounts (tenant_id, data) VALUES (?, ?)")->execute([$tenant_id, json_encode($data, JSON_UNESCAPED_UNICODE)]);
                }
            }
            break;

        case 'delete_account':
            if ($data && (isset($data['id']) || isset($data['code']))) {
                $aId = (string)($data['id'] ?? '');
                $aName = (string)($data['name'] ?? '');
                $stSys = $pdo->prepare("SELECT id, data FROM accounts WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                $stSys->execute([$tenant_id, $aId, $aId]);
                $aRow = $stSys->fetch(PDO::FETCH_ASSOC);
                if ($aRow) {
                    $ad = json_decode($aRow['data'] ?? '{}', true) ?: [];
                    if (!empty($ad['isSystem'])) {
                        http_response_code(400);
                        echo json_encode(['success' => false, 'can_delete' => false, 'error' => 'لا يمكن حذف حساب رئيسي نظامي من شجرة الحسابات.'], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                    if (abs((float)($ad['currentBalance'] ?? 0)) > 0.009) {
                        http_response_code(400);
                        echo json_encode(['success' => false, 'can_delete' => false, 'error' => 'لا يمكن حذف حساب لديه رصيد مالي نشط.'], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                    // Block deleting accounts that have historical GL or journal entries even if net balance is 0
                    $aCodeChk = trim((string)($ad['code'] ?? ($data['code'] ?? '')));
                    $aNameChk = trim((string)($ad['name'] ?? $aName));
                    try {
                        $stGl = $pdo->prepare("SELECT COUNT(*) FROM gl_entries WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (JSON_UNQUOTE(JSON_EXTRACT(data, '$.accountId')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.accountCode')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.accountName')) = ?)");
                        $stGl->execute([$tenant_id, $aId, $aCodeChk, $aNameChk]);
                        if ((int)$stGl->fetchColumn() > 0) {
                            http_response_code(400);
                            echo json_encode(['success' => false, 'can_delete' => false, 'error' => 'لا يمكن حذف هذا الحساب لوجود قيود يومية/أستاذ تاريخية مسجلة عليه في النظام.'], JSON_UNESCAPED_UNICODE);
                            exit;
                        }
                    } catch (Throwable $eGl) {}
                    $pdo->prepare("DELETE FROM accounts WHERE id = ? AND tenant_id = ?")->execute([$aRow['id'], $tenant_id]);
                }
                if ($pdo instanceof PDO && $pdo->inTransaction()) $pdo->commit();
                echo json_encode(['success' => true, 'type' => 'delete_account', 'can_delete' => true, 'message' => 'تم حذف الحساب من شجرة الحسابات بنجاح.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            break;
    }

    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->commit();
    }
    $__welcomeStatus = null;
    if (!empty($__pendingWelcomeEntity) && is_array($__pendingWelcomeEntity) && file_exists(__DIR__ . '/inbound/governance_core.php')) {
        require_once __DIR__ . '/inbound/governance_core.php';
        if (function_exists('dispatchRoyalEntityWelcomeServerSide')) {
            $__welcomeStatus = dispatchRoyalEntityWelcomeServerSide($pdo, (int)$tenant_id, $__pendingWelcomeEntity);
        }
    }
    echo json_encode(['success' => true, 'type' => $type, 'data' => $data, 'tenant_id' => $tenant_id, 'atomic_committed' => true, 'governance_blocked' => $__govBlockedMaster, 'welcome_status' => $__welcomeStatus], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[SAVE_MASTER_500] type=' . ($type ?? 'null') . ' tid=' . ($tenant_id ?? 0) . ' err=' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage(), 'rolled_back' => true], JSON_UNESCAPED_UNICODE);
}