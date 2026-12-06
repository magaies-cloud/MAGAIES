<?php
if (!headers_sent() && stripos($_SERVER['SERVER_SOFTWARE'] ?? '', 'nginx') === false && extension_loaded('zlib') && !ini_get('zlib.output_compression') && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) {
    @ob_start('ob_gzhandler');
}
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../db_bridge.php';
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: private, no-cache');
header('Vary: Accept-Encoding, Authorization, X-Tenant-Id');

getDBConnection();
global $GLOBAL_TENANT_ID;
$resolvedAuthTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo) : 0;
$tenant_id = $resolvedAuthTid > 0 ? $resolvedAuthTid : (!empty($GLOBAL_TENANT_ID) ? (int)$GLOBAL_TENANT_ID : 0);
if ($tenant_id <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized: Tenant session required'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmtVerifyTenant = $pdo->prepare('SELECT id FROM tenants WHERE id = ? LIMIT 1');
    $stmtVerifyTenant->execute([$tenant_id]);
    if (!$stmtVerifyTenant->fetchColumn()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Invalid tenant scope'], JSON_UNESCAPED_UNICODE);
        exit;
    }
} catch (Exception $e) {}

try {
    // Instant 2G ETag Fingerprint (<2ms via indexed tenant_id+updated_at) — returns 304 (0 bytes) when unchanged
    if (empty($_GET['nocache']) && empty($_GET['force'])) {
        try {
            $fpSql = "SELECT CONCAT_WS('|',
                (SELECT CONCAT(COUNT(*),':',COALESCE(MAX(updated_at),'0')) FROM items WHERE tenant_id = ?),
                (SELECT CONCAT(COUNT(*),':',COALESCE(MAX(updated_at),'0')) FROM warehouses WHERE tenant_id = ?),
                (SELECT CONCAT(COUNT(*),':',COALESCE(MAX(updated_at),'0')) FROM customers WHERE tenant_id = ?),
                (SELECT CONCAT(COUNT(*),':',COALESCE(MAX(updated_at),'0')) FROM suppliers WHERE tenant_id = ?),
                (SELECT CONCAT(COUNT(*),':',COALESCE(MAX(updated_at),'0')) FROM banks WHERE tenant_id = ?),
                (SELECT CONCAT(COUNT(*),':',COALESCE(MAX(updated_at),'0')) FROM safes WHERE tenant_id = ?),
                (SELECT CONCAT(COUNT(*),':',COALESCE(MAX(updated_at),'0')) FROM accounts WHERE tenant_id = ?),
                (SELECT CONCAT(COUNT(*),':',COALESCE(MAX(updated_at),'0')) FROM users WHERE tenant_id = ?)
            ) AS fp";
            $stFp = $pdo->prepare($fpSql);
            $stFp->execute([$tenant_id, $tenant_id, $tenant_id, $tenant_id, $tenant_id, $tenant_id, $tenant_id, $tenant_id]);
            $fpVal = (string)$stFp->fetchColumn();
            if ($fpVal !== '') {
                $etag = '"md-' . $tenant_id . '-' . substr(md5($fpVal), 0, 16) . '"';
                header('ETag: ' . $etag);
                $inm = trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
                if ($inm === $etag || $inm === 'W/' . $etag) {
                    http_response_code(304);
                    exit;
                }
            }
        } catch (Exception $eFp) {}
    }

    $response = [];

    // 1. Units (Strictly tenant-scoped; legacy key only for Tenant 12)
    $tUnitsKey = 'tenant_' . $tenant_id . '_erp_global_units_v1';
    if ((int)$tenant_id === 12) {
        $stmtUnits = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'erp_global_units_v1') ORDER BY (setting_key = ?) DESC LIMIT 1");
        $stmtUnits->execute([$tUnitsKey, $tUnitsKey]);
    } else {
        $stmtUnits = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
        $stmtUnits->execute([$tUnitsKey]);
    }
    $unitsVal = $stmtUnits->fetchColumn();
    $response['units'] = $unitsVal ? json_decode($unitsVal, true) : ((int)$tenant_id === 12 ? ['قطعة', 'كرتونة', 'طن', 'متر'] : []);

    // 2. Categories (Strictly tenant-scoped; legacy key only for Tenant 12)
    $tCatsKey = 'tenant_' . $tenant_id . '_erp_categories_v1';
    if ((int)$tenant_id === 12) {
        $stmtCats = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'erp_categories_v1') ORDER BY (setting_key = ?) DESC LIMIT 1");
        $stmtCats->execute([$tCatsKey, $tCatsKey]);
    } else {
        $stmtCats = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
        $stmtCats->execute([$tCatsKey]);
    }
    $catsVal = $stmtCats->fetchColumn();
    $response['categories'] = $catsVal ? json_decode($catsVal, true) : ((int)$tenant_id === 12 ? ['عام'] : []);

    // 3. Items (Strictly isolated by tenant_id)
    $stmtItems = $pdo->prepare("SELECT data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
    $stmtItems->execute([$tenant_id]);
    $items = [];
    while ($row = $stmtItems->fetch(PDO::FETCH_ASSOC)) {
        if (!empty($row['data'])) {
            $d = json_decode($row['data'], true);
            if ($d && empty($d['deleted'])) $items[] = $d;
        }
    }
    $response['items'] = $items;

    // 4. Warehouses
    $stmtWh = $pdo->prepare("SELECT data FROM warehouses WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
    $stmtWh->execute([$tenant_id]);
    $whs = [];
    while ($row = $stmtWh->fetch(PDO::FETCH_ASSOC)) {
        if (!empty($row['data'])) {
            $d = json_decode($row['data'], true);
            if ($d && empty($d['deleted'])) $whs[] = $d;
        }
    }
    $response['warehouses'] = $whs;

    // 5. Customers (with automatic gap-aware receiptCodeNum 1..infinity assignment & statementPin preservation)
    $stmtCust = $pdo->prepare("SELECT id, data FROM customers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id ASC");
    $stmtCust->execute([$tenant_id]);
    $custRows = $stmtCust->fetchAll(PDO::FETCH_ASSOC);
    $usedCodeNums = [];
    $usedPins = [];
    $custs = [];
    foreach ($custRows as $row) {
        if (!empty($row['data'])) {
            $d = json_decode($row['data'], true);
            if ($d && empty($d['deleted'])) {
                $codeNum = isset($d['receiptCodeNum']) ? (int)$d['receiptCodeNum'] : 0;
                if ($codeNum >= 1 && !isset($usedCodeNums[$codeNum])) {
                    $usedCodeNums[$codeNum] = true;
                    $d['receiptCodeNum'] = $codeNum;
                } else {
                    $d['receiptCodeNum'] = 0;
                }
                if (empty($d['statementAccessMode']) || !in_array($d['statementAccessMode'], ['disabled', 'balance_only', 'detailed'], true)) {
                    $d['statementAccessMode'] = (isset($d['allowStatementRequest']) && !$d['allowStatementRequest']) ? 'disabled' : 'detailed';
                }
                $d['allowStatementRequest'] = ($d['statementAccessMode'] !== 'disabled');
                $pinStr = isset($d['statementPin']) ? preg_replace('/[^0-9]/', '', trim((string)$d['statementPin'])) : '';
                if ($pinStr !== '' && !isset($usedPins[$pinStr])) {
                    $usedPins[$pinStr] = true;
                    $d['statementPin'] = $pinStr;
                } else {
                    $d['statementPin'] = '';
                }
                $d['_db_row_id'] = (int)$row['id'];
                $custs[] = $d;
            }
        }
    }
    $nextCodeCandidate = 1;
    foreach ($custs as &$cItem) {
        $dbRowId = $cItem['_db_row_id'] ?? 0;
        unset($cItem['_db_row_id']);
        $needsUpdate = false;
        if (empty($cItem['receiptCodeNum']) || $cItem['receiptCodeNum'] < 1) {
            while (isset($usedCodeNums[$nextCodeCandidate])) {
                $nextCodeCandidate++;
            }
            $cItem['receiptCodeNum'] = $nextCodeCandidate;
            $usedCodeNums[$nextCodeCandidate] = true;
            $needsUpdate = true;
        }
        if (empty($cItem['statementPin'])) {
            for ($att = 0; $att < 500; $att++) {
                $candP = (string)random_int(100, 999);
                if (!isset($usedPins[$candP])) {
                    $cItem['statementPin'] = $candP;
                    $usedPins[$candP] = true;
                    $needsUpdate = true;
                    break;
                }
            }
        }
        if ($needsUpdate && $dbRowId > 0) {
            $updC = $pdo->prepare("UPDATE customers SET data = ? WHERE id = ?");
            $updC->execute([json_encode($cItem, JSON_UNESCAPED_UNICODE), $dbRowId]);
        }
    }
    unset($cItem);
    $response['customers'] = $custs;

    // 6. Suppliers (with gap-aware receiptCodeNum & allowStatementRequest / statementAccessMode / statementPin support)
    $stmtSupp = $pdo->prepare("SELECT id, data FROM suppliers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id ASC");
    $stmtSupp->execute([$tenant_id]);
    $suppRows = $stmtSupp->fetchAll(PDO::FETCH_ASSOC);
    $supps = [];
    foreach ($suppRows as $row) {
        if (!empty($row['data'])) {
            $d = json_decode($row['data'], true);
            if ($d && empty($d['deleted'])) {
                $codeNum = isset($d['receiptCodeNum']) ? (int)$d['receiptCodeNum'] : 0;
                if ($codeNum >= 1 && !isset($usedCodeNums[$codeNum])) {
                    $usedCodeNums[$codeNum] = true;
                    $d['receiptCodeNum'] = $codeNum;
                } else {
                    $d['receiptCodeNum'] = 0;
                }
                if (empty($d['statementAccessMode']) || !in_array($d['statementAccessMode'], ['disabled', 'balance_only', 'detailed'], true)) {
                    $d['statementAccessMode'] = (isset($d['allowStatementRequest']) && !$d['allowStatementRequest']) ? 'disabled' : 'detailed';
                }
                $d['allowStatementRequest'] = ($d['statementAccessMode'] !== 'disabled');
                $pinStr = isset($d['statementPin']) ? preg_replace('/[^0-9]/', '', trim((string)$d['statementPin'])) : '';
                if ($pinStr !== '' && !isset($usedPins[$pinStr])) {
                    $usedPins[$pinStr] = true;
                    $d['statementPin'] = $pinStr;
                } else {
                    $d['statementPin'] = '';
                }
                $d['_db_row_id'] = (int)$row['id'];
                $supps[] = $d;
            }
        }
    }
    foreach ($supps as &$sItem) {
        $dbRowId = $sItem['_db_row_id'] ?? 0;
        unset($sItem['_db_row_id']);
        $needsUpdate = false;
        if (empty($sItem['receiptCodeNum']) || $sItem['receiptCodeNum'] < 1) {
            while (isset($usedCodeNums[$nextCodeCandidate])) {
                $nextCodeCandidate++;
            }
            $sItem['receiptCodeNum'] = $nextCodeCandidate;
            $usedCodeNums[$nextCodeCandidate] = true;
            $needsUpdate = true;
        }
        if (empty($sItem['statementPin'])) {
            for ($att = 0; $att < 500; $att++) {
                $candP = (string)random_int(100, 999);
                if (!isset($usedPins[$candP])) {
                    $sItem['statementPin'] = $candP;
                    $usedPins[$candP] = true;
                    $needsUpdate = true;
                    break;
                }
            }
        }
        if ($needsUpdate && $dbRowId > 0) {
            $updS = $pdo->prepare("UPDATE suppliers SET data = ? WHERE id = ?");
            $updS->execute([json_encode($sItem, JSON_UNESCAPED_UNICODE), $dbRowId]);
        }
    }
    unset($sItem);
    $response['suppliers'] = $supps;

    // 6b. WhatsApp Statement Admin Policy
    $defaultPolicy = [
        'masterMode' => 'per_account', // 'per_account' | 'force_detailed_all' | 'force_balance_only_all' | 'force_disabled_all'
        'phoneVerification' => 'phone_or_pin', // 'any_phone_with_code' | 'registered_if_set' | 'strict_registered_only' | 'phone_or_pin' | 'pin_always'
        'statementScope' => 'all', // 'all' | 'last_20' | 'last_50' | 'current_month'
        'voucherCompanyName' => '',
        'voucherLogoImage' => '',
        'voucherStampText' => 'ختم مصادقة مالية إلكترونية',
        'voucherStampImage' => '',
        'includeInvoiceItems' => true,
        'notifyAdminOnRequest' => true
    ];
    try {
        $tPolKey = 'tenant_' . $tenant_id . '_erp_whatsapp_statement_policy_v1';
        if ((int)$tenant_id === 12) {
            $stmtPol = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'erp_whatsapp_statement_policy_v1') ORDER BY (setting_key = ?) DESC LIMIT 1");
            $stmtPol->execute([$tPolKey, $tPolKey]);
        } else {
            $stmtPol = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
            $stmtPol->execute([$tPolKey]);
        }
        $polVal = $stmtPol->fetchColumn();
        $parsedPol = $polVal ? json_decode($polVal, true) : null;
        $mergedPol = is_array($parsedPol) ? array_merge($defaultPolicy, $parsedPol) : $defaultPolicy;
        if (!empty($mergedPol['voucherStampImage']) && strlen((string)$mergedPol['voucherStampImage']) < 150) {
            $mergedPol['voucherStampImage'] = '';
        }
        if (!empty($mergedPol['voucherLogoImage']) && strlen((string)$mergedPol['voucherLogoImage']) < 100) {
            $mergedPol['voucherLogoImage'] = '';
        }
        if (empty($mergedPol['voucherCompanyName'])) {
            try {
                $stmtSet = $pdo->prepare("SELECT data FROM settings WHERE tenant_id = ? ORDER BY id DESC LIMIT 1");
                $stmtSet->execute([$tenant_id]);
                $rawSet = $stmtSet->fetchColumn();
                if ($rawSet) {
                    $setDec = json_decode((string)$rawSet, true);
                    if (is_array($setDec) && !empty($setDec['companyName'])) {
                        $mergedPol['voucherCompanyName'] = trim((string)$setDec['companyName']);
                    }
                }
            } catch (Exception $e) {}
        }
        $response['whatsapp_statement_policy'] = $mergedPol;
    } catch (Exception $e) {
        $response['whatsapp_statement_policy'] = $defaultPolicy;
    }

    // 7. Banks (Strictly user-created company bank cards only — exclude legacy auto-seeded demo BNK-01..06 / 1234567..6789012)
    $stmtBanks = $pdo->prepare("SELECT data FROM banks WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
    $stmtBanks->execute([$tenant_id]);
    $banks = [];
    $fakeSeedAccs = ['1234567', '2345678', '3456789', '4567890', '5678901', '6789012'];
    while ($row = $stmtBanks->fetch(PDO::FETCH_ASSOC)) {
        if (!empty($row['data'])) {
            $d = json_decode($row['data'], true);
            if ($d && empty($d['deleted'])) {
                $bid = (string)($d['id'] ?? '');
                $bAccNo = (string)($d['accountNumber'] ?? '');
                if (preg_match('/^bank-00[1-6]$/i', $bid) && in_array($bAccNo, $fakeSeedAccs, true)) continue;
                $banks[] = $d;
            }
        }
    }
    $response['banks'] = $banks;
    $sudanDirFile = __DIR__ . '/../includes/sudan-banks-directory.php';
    if (file_exists($sudanDirFile)) {
        require_once $sudanDirFile;
        $response['sudan_banks_directory'] = getSudanBanksDirectoryFromDB($pdo);
    }

    // 8. Safes
    $stmtSafes = $pdo->prepare("SELECT data FROM safes WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
    $stmtSafes->execute([$tenant_id]);
    $safes = [];
    while ($row = $stmtSafes->fetch(PDO::FETCH_ASSOC)) {
        if (!empty($row['data'])) {
            $d = json_decode($row['data'], true);
            if ($d && empty($d['deleted'])) $safes[] = $d;
        }
    }
    $response['safes'] = $safes;

    // 9. Cost Centers (Tenant-scoped)
    $tCcKey = 'tenant_' . $tenant_id . '_erp_cost_centers_v1';
    if ((int)$tenant_id === 12) {
        $stmtCc = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'erp_cost_centers_v1', 'erp_jobs_v1') ORDER BY FIELD(setting_key, ?, 'erp_cost_centers_v1', 'erp_jobs_v1') LIMIT 1");
        $stmtCc->execute([$tCcKey, $tCcKey]);
    } else {
        $stmtCc = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
        $stmtCc->execute([$tCcKey]);
    }
    $ccVal = $stmtCc->fetchColumn();
    $response['cost_centers'] = $ccVal ? json_decode($ccVal, true) : [];

    // 10. Currency Rates (Strictly tenant-scoped; legacy key only for Tenant 12)
    $tCrKey = 'tenant_' . $tenant_id . '_erp_currency_rates_v1';
    if ((int)$tenant_id === 12) {
        $stmtCr = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'erp_currency_rates_v1') ORDER BY (setting_key = ?) DESC LIMIT 1");
        $stmtCr->execute([$tCrKey, $tCrKey]);
    } else {
        $stmtCr = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
        $stmtCr->execute([$tCrKey]);
    }
    $crVal = $stmtCr->fetchColumn();
    $response['currency_rates'] = $crVal ? json_decode($crVal, true) : [];

    // 11. Employees (Strictly from employees table; fallback to users ONLY for legacy Tenant 12 so new tenants start 00 clean)
    $employeesList = [];
    try {
        $stmtEmp = $pdo->prepare("SELECT data FROM employees WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $stmtEmp->execute([$tenant_id]);
        while ($row = $stmtEmp->fetch(PDO::FETCH_ASSOC)) {
            if (!empty($row['data'])) {
                $d = json_decode($row['data'], true);
                if ($d && empty($d['deleted'])) $employeesList[] = $d;
            }
        }
    } catch (Exception $eEmp) {}
    if (empty($employeesList) && (int)$tenant_id === 12) {
        $stmtUsers = $pdo->prepare("SELECT data, username, search_name, role, status, frontend_id, id FROM users WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $stmtUsers->execute([$tenant_id]);
        while ($row = $stmtUsers->fetch(PDO::FETCH_ASSOC)) {
            if (!empty($row['data'])) {
                $d = json_decode($row['data'], true);
                if ($d && empty($d['deleted'])) {
                    if (empty($d['name'])) $d['name'] = $row['search_name'] ?: $row['username'];
                    if (empty($d['id'])) $d['id'] = $row['frontend_id'] ?: ('EMP-' . $row['id']);
                    $employeesList[] = $d;
                }
            }
        }
    }
    $response['employees'] = $employeesList;

    // 12. Accounts (General Ledger / Chart of Accounts — Tenant 12 auto-seeds; new/reset tenants stay 00 clean until created)
    try {
        require_once __DIR__ . '/coa_seed_lib.php';
        $stmtAcc = $pdo->prepare("SELECT data FROM accounts WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id ASC");
        $stmtAcc->execute([$tenant_id]);
        $baseAccs = [];
        while ($ar = $stmtAcc->fetch(PDO::FETCH_ASSOC)) {
            if (!empty($ar['data'])) {
                $ad = json_decode($ar['data'], true);
                if ($ad && empty($ad['deleted'])) $baseAccs[] = $ad;
            }
        }
        if (empty($baseAccs) && (int)$tenant_id === 12) {
            $baseAccs = ensureTenantChartOfAccounts($pdo, (int)$tenant_id);
        }
        $response['accounts'] = empty($baseAccs) ? [] : computeAutomatedCoaBalances($pdo, (int)$tenant_id, $baseAccs);
    } catch(Exception $ex) {
        $response['accounts'] = [];
    }

    $payload = json_encode([
        'success' => true,
        'status' => 'success',
        'tenant_id' => $tenant_id,
        'customers' => $response['customers'] ?? [],
        'suppliers' => $response['suppliers'] ?? [],
        'data' => $response
    ], JSON_UNESCAPED_UNICODE);
    $etag = '"' . md5($payload) . '"';
    header('ETag: ' . $etag);
    header('Cache-Control: private, max-age=30, must-revalidate');
    header('Vary: Accept-Encoding, Authorization, X-Tenant-Id');
    if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
        http_response_code(304);
        exit;
    }
    echo $payload;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}