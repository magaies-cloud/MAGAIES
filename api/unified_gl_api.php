<?php
/**
 * ⚖️ Unified Financial COA/GL & Automatic Reconciliation API (محرك الأستاذ العام والميزان والمطابقة الآلية 2027)
 * Endpoints:
 *   - ?action=ledger        (Unified General Ledger entries from canonical_gl_engine.php + COA mapping)
 *   - ?action=trial_balance (Unified Trial Balance + COA class summary)
 *   - ?action=reconcile     (Cross-check GL, AR/AP, Treasury & Inventory valuation; flag any variance > 0.01)
 */
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
if (session_status() === PHP_SESSION_NONE) @session_start(['read_and_close' => true]);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/canonical_gl_engine.php';
require_once __DIR__ . '/reconcile_balances_lib.php';

// Strict Auth Guard (active ERP session OR valid Bearer token)
$__hasSession = !empty($_SESSION['user_id']) || !empty($_SESSION['username']) || !empty($_SESSION['tenant_id']) || !empty($_SESSION['mg_tenant_id']) || !empty($_COOKIE['erp_user_session']) || !empty($_COOKIE['saas_token']) || !empty($_COOKIE['mg_device_auth']);
$__authHdr = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
if ($__authHdr === '' && function_exists('apache_request_headers')) {
    $__ah = apache_request_headers();
    $__authHdr = trim((string)($__ah['Authorization'] ?? $__ah['authorization'] ?? ''));
}
$__bearerTok = '';
if (preg_match('/Bearer\s+(\S+)/i', $__authHdr, $__bm)) $__bearerTok = trim($__bm[1]);
$__hasBearer = (strlen($__bearerTok) > 15);
if (!$__hasSession && !$__hasBearer) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized: يجب تسجيل الدخول أولاً'], JSON_UNESCAPED_UNICODE);
    exit;
}

getDBConnection();
global $GLOBAL_TENANT_ID;
$tid = 0;
if ($__hasBearer) {
    try {
        $stTok = $pdo->prepare("SELECT tenant_id FROM users WHERE token = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1");
        $stTok->execute([$__bearerTok]);
        $tokTid = (int)$stTok->fetchColumn();
        if ($tokTid > 0) $tid = $tokTid;
    } catch (Throwable $e) {}
}
if ($tid <= 0 && function_exists('resolveCurrentTenantId')) $tid = (int)resolveCurrentTenantId($pdo);
if ($tid <= 0) $tid = (int)$GLOBAL_TENANT_ID;
if ($tid <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized: tenant required'], JSON_UNESCAPED_UNICODE);
    exit;
}

$action = strtolower(trim((string)($_GET['action'] ?? 'reconcile')));
$accFilter = trim((string)($_GET['account'] ?? ''));
$dateFrom = trim((string)($_GET['from'] ?? ''));
$dateTo = trim((string)($_GET['to'] ?? ''));
$limit = max(0, min(5000, (int)($_GET['limit'] ?? 0)));

// Tenant USD Exchange Rate
$usdRate = 6000.0;
try {
    $tRateKey = 'tenant_rate_' . $tid;
    $tJsonKey = 'tenant_' . $tid . '_erp_currency_rates_v1';
    $fxSt = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN (?, ?, 'currency_rate_usd', 'erp_rate_usd', 'erp_exchange_rate_usd', 'erp_currency_rates_v1') ORDER BY updated_at DESC");
    $fxSt->execute([$tRateKey, $tJsonKey]);
    $fxRows = $fxSt->fetchAll(PDO::FETCH_ASSOC);
    foreach ([$tRateKey, $tJsonKey, 'currency_rate_usd', 'erp_rate_usd', 'erp_exchange_rate_usd', 'erp_currency_rates_v1'] as $pk) {
        foreach ($fxRows as $fr) {
            if (($fr['setting_key'] ?? '') !== $pk) continue;
            $val = $fr['setting_value'] ?? '';
            if (is_numeric($val) && (float)$val > 1) { $usdRate = (float)$val; break 2; }
            $dec = json_decode((string)$val, true);
            if (is_array($dec)) {
                $rc = (float)($dec['USD'] ?? $dec['usd'] ?? $dec['rate'] ?? 0);
                if ($rc > 1) { $usdRate = $rc; break 2; }
            }
        }
    }
} catch (Throwable $e) {}

// Short-lived MySQL metadata invalidation cache (matches api/ar_ap_ledger.php)
$__cacheFile = null;
if (empty($_GET['nocache'])) {
    $__fp = [$tid, $action, $accFilter, $dateFrom, $dateTo, $limit, $usdRate, date('Y-m-d')];
    $__recent = false;
    foreach (['customers','suppliers','safes','banks','accounts','items','sales_invoices','purchase_invoices','sales_returns','purchase_returns','single_payments','single_receipts','receipts','payments','journal_vouchers','safe_transfers','bank_transfers','checks'] as $__t) {
        try {
            $__s = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(MAX(updated_at),'0') AS u, COALESCE(SUM(is_deleted),0) AS d, COALESCE(MAX(id),0) AS m, (MAX(updated_at) >= NOW() - INTERVAL 2 SECOND) AS r FROM `$__t` WHERE tenant_id = ?");
            $__s->execute([$tid]);
            $__r = $__s->fetch(PDO::FETCH_ASSOC);
            $__fp[] = ($__r['c'] ?? 0) . ':' . ($__r['u'] ?? '0') . ':' . ($__r['d'] ?? 0) . ':' . ($__r['m'] ?? 0);
            if (!empty($__r['r'])) $__recent = true;
        } catch (Throwable $e) {
            // Optional table may not exist; skip without breaking cache
        }
    }
    $__dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'magaies_unified_gl_cache';
    if (!is_dir($__dir)) @mkdir($__dir, 0700, true);
    $__cacheFile = $__dir . DIRECTORY_SEPARATOR . 't' . $tid . '_' . md5(json_encode($__fp)) . '.json';
    if (is_file($__cacheFile)) {
        header('X-Unified-GL-Cache: HIT');
        readfile($__cacheFile);
        exit;
    }
    foreach ((glob($__dir . DIRECTORY_SEPARATOR . 't' . $tid . '_*.json') ?: []) as $__old) {
        if (@filemtime($__old) < time() - 1800) @unlink($__old);
    }
    ob_start(static function ($buf) use ($__cacheFile, $__recent) {
        if (!$__recent && strpos($buf, '{"success":true') === 0) @file_put_contents($__cacheFile, $buf, LOCK_EX);
        return $buf;
    });
}
header('X-Unified-GL-Cache: MISS');

// Canonical COA classifier (mirrors js/coa-global-bridge.js)
$resolveCOA = static function (string $canon, string $name = ''): array {
    $idL = mb_strtolower(trim($canon));
    $nmL = mb_strtolower(trim($name));
    $rules = [
        ['1101','11','asset','debit','النقدية بالخزائن','/^(safe-|خزينة|خزنة|الخزينة|صندوق|cash)/iu'],
        ['1102','11','asset','debit','النقدية بالبنوك','/^(bank-|بنك|مصرف|بنكك|فوري)/iu'],
        ['1103','11','asset','debit','ذمم العملاء (المدينون)','/^(cust-|عميل|عملاء|ذمم العملاء|ar-)/iu'],
        ['1104','11','asset','debit','أوراق القبض والشيكات الواردة','/^(cheques-receivable|ar-check|أوراق القبض)/iu'],
        ['1105','11','asset','debit','المخزون السلعي','/^(act-inventory|inv|stock|المخزون)/iu'],
        ['2101','21','liability','credit','ذمم الموردين (الدائنون)','/^(supp-|مورد|موردين|ذمم الموردين|ap-)/iu'],
        ['2102','21','liability','credit','أوراق الدفع والشيكات الصادرة','/^(cheques-payable|ap-check|أوراق الدفع)/iu'],
        ['2103','21','liability','credit','ضريبة القيمة المضافة','/(ضريبة|vat|tax)/iu'],
        ['3103','3','equity','credit','الأرصدة الافتتاحية ورأس المال','/^(eq-opening-balance|رأس المال|رصيد افتتاحي)/iu'],
        ['4101','4','revenue','credit','إيرادات المبيعات','/^(revenue-sales|المبيعات|إيرادات المبيعات)/iu'],
        ['4102','4','revenue','debit','مردودات المبيعات','/^(sales-returns|مرتجع مبيعات)/iu'],
        ['5101','5','expense','debit','تكلفة البضاعة المباعة','/^(exp-cogs|cogs|تكلفة البضاعة)/iu'],
        ['5102','5','expense','debit','المشتريات وتكاليف التوريد','/^(exp-purchases|المشتريات)/iu'],
        ['5203','5','expense','debit','مصروفات عمومية وإدارية','/^(exp-|مصروف|مصاريف)/iu'],
    ];
    foreach ($rules as $r) {
        if (($idL !== '' && preg_match($r[5], $idL)) || ($nmL !== '' && preg_match($r[5], $nmL))) {
            return ['code' => $r[0], 'parent' => $r[1], 'class' => $r[2], 'nature' => $r[3], 'group_name' => $r[4]];
        }
    }
    return ['code' => '5203', 'parent' => '5', 'class' => 'expense', 'nature' => 'debit', 'group_name' => 'مصروفات وحسابات عامة'];
};

// Helper: Compute Inventory Valuation from items table (and stock_ledger if active)
$computeInventoryValuation = static function () use ($pdo, $tid): array {
    $itemsVal = 0.0;
    $itemsQty = 0.0;
    $itemsCount = 0;
    try {
        $st = $pdo->prepare("SELECT data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $st->execute([$tid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode((string)($r['data'] ?? '{}'), true);
            if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
            $itemsCount++;
            $qty = (float)($d['currentStock'] ?? $d['stock'] ?? $d['quantity'] ?? $d['openingStock'] ?? 0);
            $cost = (float)($d['avgCost'] ?? $d['costPrice'] ?? $d['cost'] ?? $d['purchasePrice'] ?? 0);
            if ($qty > 0) $itemsQty += $qty;
            if ($qty > 0 && $cost > 0) $itemsVal += ($qty * $cost);
        }
    } catch (Throwable $e) {}

    $ledgerVal = null;
    $ledgerQty = null;
    try {
        $chk = $pdo->query("SHOW TABLES LIKE 'stock_ledger'")->fetchColumn();
        if ($chk) {
            $stL = $pdo->prepare("SELECT COALESCE(SUM(qty_in - qty_out), 0) AS net_qty, COALESCE(SUM((qty_in - qty_out) * unit_cost), 0) AS net_val, COUNT(*) AS cnt FROM stock_ledger WHERE tenant_id = ?");
            $stL->execute([$tid]);
            $lr = $stL->fetch(PDO::FETCH_ASSOC);
            if ($lr && (int)($lr['cnt'] ?? 0) > 0) {
                $ledgerQty = round((float)$lr['net_qty'], 4);
                $ledgerVal = round((float)$lr['net_val'], 2);
            }
        }
    } catch (Throwable $e) {}

    return [
        'items_count' => $itemsCount,
        'items_qty' => round($itemsQty, 4),
        'items_valuation_sdg' => round($itemsVal, 2),
        'stock_ledger_active' => ($ledgerVal !== null),
        'stock_ledger_qty' => $ledgerQty,
        'stock_ledger_valuation_sdg' => $ledgerVal,
        'variance_sdg' => ($ledgerVal !== null) ? round($itemsVal - $ledgerVal, 2) : 0.0
    ];
};

// ACTION 1: Unified General Ledger (?action=ledger)
if ($action === 'ledger') {
    $gl = mgBuildCanonicalTenantGL($pdo, $tid, $usdRate);
    $accountsMap = $gl['accounts'] ?? [];
    $aliasMap = $gl['accountMap'] ?? [];

    $targetCanon = '';
    if ($accFilter !== '' && strtoupper($accFilter) !== 'ALL') {
        $lo = mb_strtolower($accFilter);
        $cl = preg_replace('/^(cust|supp|bank|safe|exp)-/i', '', $lo);
        $targetCanon = $aliasMap[$lo] ?? $aliasMap[$cl] ?? $accFilter;
    }

    $entries = [];
    $accountSummaries = [];
    $totDr = 0.0;
    $totCr = 0.0;

    foreach ($accountsMap as $canon => $acc) {
        if ($targetCanon !== '' && strcasecmp($canon, $targetCanon) !== 0) continue;
        $coa = $resolveCOA($canon, (string)($acc['name'] ?? ''));
        $movs = $acc['movements'] ?? [];
        $filteredMovs = [];
        $accDr = 0.0;
        $accCr = 0.0;
        foreach ($movs as $m) {
            $d = (string)($m['date'] ?? '');
            if ($dateFrom !== '' && $d !== '' && $d < $dateFrom && ($m['type'] ?? '') !== 'opening') continue;
            if ($dateTo !== '' && $d !== '' && $d > $dateTo) continue;
            $dr = (float)($m['debitSdg'] ?? 0);
            $cr = (float)($m['creditSdg'] ?? 0);
            $accDr += $dr;
            $accCr += $cr;
            $totDr += $dr;
            $totCr += $cr;
            $row = [
                'account' => $canon,
                'accountName' => $acc['name'] ?? $canon,
                'coaCode' => $coa['code'],
                'coaClass' => $coa['class'],
                'date' => $d,
                'time' => $m['time'] ?? '00:00',
                'ref' => $m['ref'] ?? '',
                'type' => $m['type'] ?? '',
                'typeLabel' => $m['typeLabel'] ?? '',
                'description' => $m['desc'] ?? '',
                'debit' => round($dr, 2),
                'credit' => round($cr, 2),
                'debitUsd' => round((float)($m['debitUsd'] ?? 0), 2),
                'creditUsd' => round((float)($m['creditUsd'] ?? 0), 2),
                'runningBalance' => round((float)($m['runningSdg'] ?? 0), 2),
                'runningUsd' => round((float)($m['runningUsd'] ?? 0), 2)
            ];
            $filteredMovs[] = $row;
            $entries[] = $row;
        }
        $accountSummaries[] = [
            'canonicalId' => $canon,
            'name' => $acc['name'] ?? $canon,
            'coaCode' => $coa['code'],
            'coaClass' => $coa['class'],
            'coaGroup' => $coa['group_name'],
            'openingSdg' => round((float)($acc['openingSdg'] ?? 0), 2),
            'debitSdg' => round($accDr, 2),
            'creditSdg' => round($accCr, 2),
            'endingSdg' => round((float)($acc['endingSdg'] ?? 0), 2),
            'endingUsd' => round((float)($acc['endingUsd'] ?? 0), 2),
            'movementsCount' => count($filteredMovs)
        ];
    }

    usort($entries, static function ($a, $b) {
        return strcmp(($a['date'] ?? '') . ' ' . ($a['time'] ?? '00:00'), ($b['date'] ?? '') . ' ' . ($b['time'] ?? '00:00'));
    });
    if ($limit > 0 && count($entries) > $limit) {
        $entries = array_slice($entries, -$limit);
    }

    echo json_encode([
        'success' => true,
        'action' => 'ledger',
        'tenant_id' => $tid,
        'usd_rate' => $usdRate,
        'generated_at' => date('c'),
        'accounts_count' => count($accountSummaries),
        'entries_count' => count($entries),
        'totals' => [
            'debit_sdg' => round($totDr, 2),
            'credit_sdg' => round($totCr, 2),
            'debit_usd' => round($totDr / $usdRate, 2),
            'credit_usd' => round($totCr / $usdRate, 2)
        ],
        'accounts' => $accountSummaries,
        'entries' => $entries
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ACTION 2: Unified Trial Balance + COA Summary (?action=trial_balance)
if ($action === 'trial_balance') {
    $gl = mgBuildCanonicalTenantGL($pdo, $tid, $usdRate);
    $accountsMap = $gl['accounts'] ?? [];

    $tbRows = [];
    $addTb = static function (string $canon, string $name, float $dr, float $cr) use (&$tbRows, $resolveCOA): void {
        if (abs($dr) < 0.005 && abs($cr) < 0.005) return;
        $coa = $resolveCOA($canon, $name);
        if (!isset($tbRows[$canon])) {
            $tbRows[$canon] = [
                'canonicalId' => $canon,
                'name' => $name ?: $canon,
                'coaCode' => $coa['code'],
                'coaClass' => $coa['class'],
                'coaGroup' => $coa['group_name'],
                'debitMovement' => 0.0,
                'creditMovement' => 0.0
            ];
        }
        $tbRows[$canon]['debitMovement'] = round($tbRows[$canon]['debitMovement'] + $dr, 2);
        $tbRows[$canon]['creditMovement'] = round($tbRows[$canon]['creditMovement'] + $cr, 2);
    };

    // Counter-post single-sided canonical accounts (opening balances, sales revenue, purchases, returns) so Double-Entry TB is balanced
    $netOpening = 0.0;
    $salesRevTotal = 0.0;
    $purchasesTotal = 0.0;
    $salesRetTotal = 0.0;
    $purRetTotal = 0.0;

    foreach ($accountsMap as $canon => $acc) {
        $nm = (string)($acc['name'] ?? $canon);
        $op = (float)($acc['openingSdg'] ?? 0);
        if ($op > 0.005) { $addTb($canon, $nm, $op, 0); $netOpening += $op; }
        elseif ($op < -0.005) { $addTb($canon, $nm, 0, abs($op)); $netOpening += $op; }

        foreach (($acc['movements'] ?? []) as $m) {
            $tp = (string)($m['type'] ?? '');
            if ($tp === 'opening') continue;
            $dr = (float)($m['debitSdg'] ?? 0);
            $cr = (float)($m['creditSdg'] ?? 0);
            $addTb($canon, $nm, $dr, $cr);
            if ($tp === 'sale') $salesRevTotal += $dr;
            elseif ($tp === 'purchase') $purchasesTotal += $cr;
            elseif ($tp === 'sales_return') $salesRetTotal += $cr;
            elseif ($tp === 'purchase_return') $purRetTotal += $dr;
        }
    }

    if ($salesRevTotal > 0.005) $addTb('revenue-sales', 'إيرادات المبيعات', 0, $salesRevTotal);
    if ($purchasesTotal > 0.005) $addTb('exp-purchases', 'المشتريات وتكاليف التوريد', $purchasesTotal, 0);
    if ($salesRetTotal > 0.005) $addTb('sales-returns', 'مردودات المبيعات', $salesRetTotal, 0);
    if ($purRetTotal > 0.005) $addTb('exp-purchases', 'المشتريات وتكاليف التوريد', 0, $purRetTotal);

    // Include Opening Inventory value if present
    $invVal = $computeInventoryValuation();
    if ($invVal['items_valuation_sdg'] > 0.005 && $purchasesTotal < 0.005) {
        $addTb('act-inventory', 'المخزون السلعي', $invVal['items_valuation_sdg'], 0);
        $netOpening += $invVal['items_valuation_sdg'];
    }
    if (abs($netOpening) > 0.005) {
        $addTb('eq-opening-balance', 'الأرصدة الافتتاحية ورأس المال', $netOpening < 0 ? abs($netOpening) : 0, $netOpening > 0 ? $netOpening : 0);
    }

    // Balance any residual single-sided journal/opening entry cleanly if needed via suspense audit reporting
    $totMovDr = 0.0; $totMovCr = 0.0; $totBalDr = 0.0; $totBalCr = 0.0;
    $coaSummary = [
        'asset' => ['label' => 'الأصول', 'debit' => 0.0, 'credit' => 0.0, 'net' => 0.0, 'count' => 0],
        'liability' => ['label' => 'الالتزامات', 'debit' => 0.0, 'credit' => 0.0, 'net' => 0.0, 'count' => 0],
        'equity' => ['label' => 'حقوق الملكية', 'debit' => 0.0, 'credit' => 0.0, 'net' => 0.0, 'count' => 0],
        'revenue' => ['label' => 'الإيرادات', 'debit' => 0.0, 'credit' => 0.0, 'net' => 0.0, 'count' => 0],
        'expense' => ['label' => 'المصروفات والتكاليف', 'debit' => 0.0, 'credit' => 0.0, 'net' => 0.0, 'count' => 0],
    ];

    $rowsOut = [];
    foreach ($tbRows as $row) {
        $diff = round($row['debitMovement'] - $row['creditMovement'], 2);
        $balDr = $diff > 0 ? $diff : 0.0;
        $balCr = $diff < 0 ? abs($diff) : 0.0;
        $totMovDr += $row['debitMovement'];
        $totMovCr += $row['creditMovement'];
        $totBalDr += $balDr;
        $totBalCr += $balCr;
        $row['debitBalance'] = round($balDr, 2);
        $row['creditBalance'] = round($balCr, 2);
        $rowsOut[] = $row;

        $cls = $row['coaClass'];
        if (isset($coaSummary[$cls])) {
            $coaSummary[$cls]['debit'] = round($coaSummary[$cls]['debit'] + $balDr, 2);
            $coaSummary[$cls]['credit'] = round($coaSummary[$cls]['credit'] + $balCr, 2);
            $coaSummary[$cls]['net'] = round($coaSummary[$cls]['debit'] - $coaSummary[$cls]['credit'], 2);
            $coaSummary[$cls]['count']++;
        }
    }

    usort($rowsOut, static function ($a, $b) {
        $c = strnatcmp((string)$a['coaCode'], (string)$b['coaCode']);
        return $c !== 0 ? $c : strcmp((string)$a['name'], (string)$b['name']);
    });

    $variance = round(abs($totBalDr - $totBalCr), 2);
    $balanced = ($variance <= 0.01);

    echo json_encode([
        'success' => true,
        'action' => 'trial_balance',
        'tenant_id' => $tid,
        'usd_rate' => $usdRate,
        'generated_at' => date('c'),
        'balanced' => $balanced,
        'variance' => $variance,
        'totals' => [
            'debit_movement' => round($totMovDr, 2),
            'credit_movement' => round($totMovCr, 2),
            'debit_balance' => round($totBalDr, 2),
            'credit_balance' => round($totBalCr, 2)
        ],
        'coa_summary' => $coaSummary,
        'accounts' => $rowsOut
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ACTION 3: Automatic Cross-Ledger Reconciliation (?action=reconcile)
if ($action === 'reconcile') {
    $recSummary = reconcileTenantBalances($pdo, $tid, false);
    $gl = mgBuildCanonicalTenantGL($pdo, $tid, $usdRate);
    $glAccounts = $gl['accounts'] ?? [];
    $invVal = $computeInventoryValuation();

    // Aggregate Canonical GL totals by domain (AR customers, AP suppliers, Treasury safes + banks)
    $glDomain = ['customers' => 0.0, 'suppliers' => 0.0, 'safes' => 0.0, 'banks' => 0.0];
    foreach ($glAccounts as $canon => $acc) {
        $end = (float)($acc['endingSdg'] ?? 0);
        if (strpos($canon, 'cust-') === 0) $glDomain['customers'] += $end;
        elseif (strpos($canon, 'supp-') === 0) $glDomain['suppliers'] += (-$end); // supplier credit-normal
        elseif (strpos($canon, 'safe-') === 0) $glDomain['safes'] += $end;
        elseif (strpos($canon, 'bank-') === 0) $glDomain['banks'] += $end;
    }

    $variances = [];
    $maxVar = 0.0;
    $totalVar = 0.0;

    $checkPair = static function (string $code, string $label, float $expected, float $actual, array $details = []) use (&$variances, &$maxVar, &$totalVar): void {
        $diff = round($actual - $expected, 2);
        $absD = abs($diff);
        if ($absD > 0.01) {
            if ($absD > $maxVar) $maxVar = $absD;
            $totalVar = round($totalVar + $absD, 2);
            $variances[] = [
                'code' => $code,
                'label' => $label,
                'expected' => round($expected, 2),
                'actual' => round($actual, 2),
                'variance' => $diff,
                'details' => $details
            ];
        }
    };

    // 1. Subledger Stored vs Reconciled (AR, AP, Safes, Banks)
    $domainLabels = [
        'customers' => 'ذمم العملاء (AR 1103): الرصيد المخزن مقابل الحركات الفعلية',
        'suppliers' => 'ذمم الموردين (AP 2101): الرصيد المخزن مقابل الحركات الفعلية',
        'safes'     => 'الخزائن النقدية (1101): الرصيد المخزن مقابل الحركات الفعلية',
        'banks'     => 'الحسابات البنكية (1102): الرصيد المخزن مقابل الحركات الفعلية'
    ];
    foreach ($domainLabels as $tbl => $lbl) {
        $info = $recSummary[$tbl] ?? ['oldSum' => 0, 'newSum' => 0, 'changed' => 0, 'topDiffs' => []];
        $checkPair('subledger_' . $tbl, $lbl, (float)$info['newSum'], (float)$info['oldSum'], [
            'changed_accounts' => (int)($info['changed'] ?? 0),
            'top_diffs' => $info['topDiffs'] ?? []
        ]);
        // 2. Canonical GL vs Reconciled Subledger
        $checkPair('gl_vs_' . $tbl, 'الأستاذ العام (GL) مقابل ' . $tbl, (float)$info['newSum'], round($glDomain[$tbl], 2));
    }

    // 3. Inventory Valuation (Items Master vs Stock Ledger when active)
    if ($invVal['stock_ledger_active']) {
        $checkPair('inventory_valuation', 'تقييم المخزون (1105): بطاقات الأصناف مقابل دفتر المخزون', (float)$invVal['stock_ledger_valuation_sdg'], (float)$invVal['items_valuation_sdg']);
    }

    $isBalanced = (count($variances) === 0 && $maxVar <= 0.01);
    echo json_encode([
        'success' => true,
        'action' => 'reconcile',
        'tenant_id' => $tid,
        'usd_rate' => $usdRate,
        'generated_at' => date('c'),
        'status' => $isBalanced ? 'balanced' : 'variance_detected',
        'balanced' => $isBalanced,
        'max_variance' => round($maxVar, 2),
        'total_variance' => round($totalVar, 2),
        'variance_count' => count($variances),
        'badge' => $isBalanced
            ? ['ok' => true, 'label' => 'متطابق 100%', 'sublabel' => 'GL ⇄ AR/AP ⇄ الخزائن ⇄ المخزون', 'color' => '#10b981']
            : ['ok' => false, 'label' => 'تباين مالي (' . count($variances) . ')', 'sublabel' => 'فرق: ' . number_format($maxVar, 2) . ' ج.س', 'color' => '#ef4444'],
        'domains' => [
            'ar_customers' => ['reconciled' => round((float)($recSummary['customers']['newSum'] ?? 0), 2), 'stored' => round((float)($recSummary['customers']['oldSum'] ?? 0), 2), 'gl' => round($glDomain['customers'], 2)],
            'ap_suppliers' => ['reconciled' => round((float)($recSummary['suppliers']['newSum'] ?? 0), 2), 'stored' => round((float)($recSummary['suppliers']['oldSum'] ?? 0), 2), 'gl' => round($glDomain['suppliers'], 2)],
            'treasury_safes' => ['reconciled' => round((float)($recSummary['safes']['newSum'] ?? 0), 2), 'stored' => round((float)($recSummary['safes']['oldSum'] ?? 0), 2), 'gl' => round($glDomain['safes'], 2)],
            'treasury_banks' => ['reconciled' => round((float)($recSummary['banks']['newSum'] ?? 0), 2), 'stored' => round((float)($recSummary['banks']['oldSum'] ?? 0), 2), 'gl' => round($glDomain['banks'], 2)],
            'inventory' => $invVal
        ],
        'variances' => $variances
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid action. Use: ledger, trial_balance, or reconcile'], JSON_UNESCAPED_UNICODE);
