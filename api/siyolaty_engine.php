<?php
// MAGAIEES ERP 2027 - Siyolaty (سيولتي) Executive Cashflow Sankey, River Flow, Balance Sheet, 30/60/90-Day AI Forecast & Profit-vs-Cash Detector
// Unites: Monarch Money (Sankey Cashflow + Privacy % Share + Fixed Assets) + Toshl (River Flow & Budget Dam + Gold/FX) + Bluecoins (True Double-Entry Balance Sheet & Profit-vs-Cash Separation) + Wallet (30/60/90-Day AI Shortfall Curve & What-If Simulator) + Money Lover (Spending Velocity Pacing Gauge)
@ini_set('display_errors', '0');
@date_default_timezone_set('Africa/Khartoum');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/atomic_governance_core.php';
$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (!$pdo) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'تعذر الاتصال بقاعدة البيانات'], JSON_UNESCAPED_UNICODE);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawBody = ($method === 'POST') ? file_get_contents('php://input') : '';
$jsonBody = (!empty($rawBody)) ? (json_decode($rawBody, true) ?: []) : [];
$action = (string)($_GET['action'] ?? $_POST['action'] ?? $jsonBody['action'] ?? 'bootstrap');

$activeTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $jsonBody) : 0;
if ($activeTid <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'يلزم تسجيل الدخول للمنشأة أولاً'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }
if (function_exists("agEnforcePanicLockOnPost")) { agEnforcePanicLockOnPost($pdo, $activeTid, $method, $action, [], [], ["bootstrap", "status", "summary"]); }

// Ensure Siyolaty Fixed Assets / Planned Obligations table (100% zero-clean per tenant!)
$stamp = sys_get_temp_dir() . '/magaies_siyolaty_v1.stamp';
if (!file_exists($stamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS siyolaty_positions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            pos_type ENUM('liquid_cash','fixed_asset','receivable_ar','payable_ap','planned_bill') NOT NULL DEFAULT 'liquid_cash',
            title VARCHAR(180) NOT NULL,
            amount_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            due_date DATE NULL,
            is_reversed TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_sy_tenant (tenant_id, pos_type, is_reversed)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stamp, (string)time());
    } catch (Throwable $e) {}
}

if ($action === 'add_position') {
    $txUuid = (string)($jsonBody['tx_uuid'] ?? '');
    if ($rep = agCheckIdempotency($pdo, $activeTid, 'siyolaty', $txUuid)) { echo json_encode($rep, JSON_UNESCAPED_UNICODE); exit; }
    $pType = in_array($jsonBody['pos_type'] ?? '', ['liquid_cash','fixed_asset','receivable_ar','payable_ap','planned_bill'], true) ? $jsonBody['pos_type'] : 'liquid_cash';
    $title = trim((string)($jsonBody['title'] ?? 'بند مالي')) ?: 'بند مالي';
    $amt = round((float)($jsonBody['amount_sdg'] ?? 0), 2);
    $due = trim((string)($jsonBody['due_date'] ?? '')) ?: null;
    if ($amt <= 0) { echo json_encode(['success' => false, 'error' => 'أدخل مبلغاً صحيحاً (> 0)'], JSON_UNESCAPED_UNICODE); exit; }
    $res = agRunAtomic($pdo, function() use ($pdo, $activeTid, $pType, $title, $amt, $due) {
        $pdo->prepare("INSERT INTO siyolaty_positions (tenant_id, pos_type, title, amount_sdg, due_date) VALUES (?, ?, ?, ?, ?)")->execute([$activeTid, $pType, $title, $amt, $due]);
        $nid = (int)$pdo->lastInsertId();
        $seal = agSealEvent($pdo, $activeTid, 'siyolaty', 'position_added_' . $pType, 'info', 'إدارة السيولة', 'تسجيل مركز مالي [' . $pType . ']: ' . $title, $amt);
        return ['success' => true, 'id' => $nid, 'governance_seal' => $seal];
    });
    agSaveIdempotency($pdo, $activeTid, 'siyolaty', $txUuid, $res);
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'reverse_position') {
    $id = (int)($jsonBody['id'] ?? 0);
    agRunAtomic($pdo, function() use ($pdo, $activeTid, $id) {
        $pdo->prepare("UPDATE siyolaty_positions SET is_reversed = 1 WHERE id = ? AND tenant_id = ?")->execute([$id, $activeTid]);
        agSealEvent($pdo, $activeTid, 'siyolaty', 'position_reversed', 'warn', 'إدارة السيولة', 'عكس مركز مالي #' . $id, 0);
    });
    echo json_encode(['success' => true]);
    exit;
}

// Aggregate real live data across Cashier, Takeed, Makhzani, Masroofy, and ERP tables for THIS tenant!
$fxRate = 2600.0;
try {
    $stFx = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'usd_exchange_rate', 'exchange_rate') LIMIT 1");
    $stFx->execute(['tenant_' . $activeTid . '_exchange_rate']);
    if ($vFx = (float)$stFx->fetchColumn()) { if ($vFx > 0) $fxRate = $vFx; }
} catch (Throwable $e) {}
$goldGramUsd = 85.0; // Benchmark 24K gram USD anchor

// 1. Sales Revenue, COGS, Paid Cash/Bank & Credit AR (this month)
$salesRev = 0.0; $salesCogs = 0.0; $salesPaid = 0.0; $salesAr = 0.0;
try {
    $stS = $pdo->prepare("SELECT data, total_val FROM sales_invoices WHERE tenant_id = ? AND is_deleted = 0 AND DATE_FORMAT(date_val,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m')");
    $stS->execute([$activeTid]);
    while ($rs = $stS->fetch(PDO::FETCH_ASSOC)) {
        $ds = json_decode((string)$rs['data'], true) ?: [];
        $tot = (float)($ds['totalAmount'] ?? $rs['total_val'] ?? 0);
        $salesRev += $tot;
        $salesCogs += (float)($ds['cogsAmount'] ?? 0);
        $paid = isset($ds['paidAmount']) ? (float)$ds['paidAmount'] : $tot;
        $salesPaid += $paid;
        $salesAr += max(0.0, (float)($ds['remainingAmount'] ?? ($tot - $paid)));
    }
} catch (Throwable $e) {}

// 2. Bank Confirmed Harvest from Ta'keed (Exclude capture_mode='cashier_pos' already counted in salesPaid to prevent Double-Counting!)
$takeedBankConfirmed = 0.0; $takeedPending = 0.0;
try {
    $stTk = $pdo->prepare("SELECT verify_state, COALESCE(SUM(amount),0) as s FROM takeed_receipt_meta WHERE tenant_id = ? AND verify_state != 'duplicate_blocked' AND capture_mode != 'cashier_pos' GROUP BY verify_state");
    $stTk->execute([$activeTid]);
    while ($rt = $stTk->fetch(PDO::FETCH_ASSOC)) {
        if (in_array($rt['verify_state'], ['bank_confirmed','erp_posted'], true)) $takeedBankConfirmed += (float)$rt['s'];
        else $takeedPending += (float)$rt['s'];
    }
} catch (Throwable $e) {}

// 3. Warehouse Inventory Valuation from items / Makhzani
$stockValuation = 0.0;
try {
    $stIt = $pdo->prepare("SELECT data FROM items WHERE tenant_id = ? AND is_deleted = 0");
    $stIt->execute([$activeTid]);
    while ($ri = $stIt->fetchColumn()) {
        $di = json_decode((string)$ri, true) ?: [];
        $q = isset($di['quantity']) ? (float)$di['quantity'] : 0.0;
        if (!isset($di['quantity']) && !empty($di['stock'][0])) $q = (float)($di['stock'][0]['qty'] ?? $di['stock'][0]['quantity'] ?? 0);
        $c = (float)($di['avgCost'] ?? $di['costPrice'] ?? $di['sellPrice'] ?? $di['price'] ?? 0);
        if ($q > 0 && $c > 0) $stockValuation += ($q * $c);
    }
} catch (Throwable $e) {}

// 4. Operating Expenses & Budget Dam from Masroofy
$opexMonth = 0.0; $budgetCap = 0.0; $recurring30d = 0.0;
try {
    $stM = $pdo->prepare("SELECT entry_kind, COALESCE(SUM(amount_sdg),0) as s FROM masroofy_entries WHERE tenant_id = ? AND DATE_FORMAT(entry_date,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m') GROUP BY entry_kind");
    $stM->execute([$activeTid]);
    while ($rm = $stM->fetch(PDO::FETCH_ASSOC)) {
        if ($rm['entry_kind'] === 'expense') $opexMonth += (float)$rm['s'];
    }
    $stBc = $pdo->prepare("SELECT COALESCE(SUM(monthly_limit_sdg + rollover_carry_sdg),0) FROM masroofy_budgets WHERE tenant_id = ?");
    $stBc->execute([$activeTid]);
    $budgetCap = (float)$stBc->fetchColumn();

    $stRc = $pdo->prepare("SELECT COALESCE(SUM(amount_sdg),0) FROM masroofy_entries WHERE tenant_id = ? AND is_recurring = 1");
    $stRc->execute([$activeTid]);
    $recurring30d = (float)$stRc->fetchColumn();
} catch (Throwable $e) {}

// 5. Custom Siyolaty Positions (Liquid Safes/Banks, Fixed Assets, AR, AP, Planned Bills)
$stP = $pdo->prepare("SELECT * FROM siyolaty_positions WHERE tenant_id = ? AND is_reversed = 0 ORDER BY id DESC");
$stP->execute([$activeTid]);
$positions = $stP->fetchAll(PDO::FETCH_ASSOC);
$extraLiquid = 0.0; $fixedAssets = 0.0; $extraAr = 0.0; $payablesAp = 0.0; $plannedBills = 0.0;
foreach ($positions as $p) {
    $v = (float)$p['amount_sdg'];
    if ($p['pos_type'] === 'liquid_cash') $extraLiquid += $v;
    elseif ($p['pos_type'] === 'fixed_asset') $fixedAssets += $v;
    elseif ($p['pos_type'] === 'receivable_ar') $extraAr += $v;
    elseif ($p['pos_type'] === 'payable_ap') $payablesAp += $v;
    elseif ($p['pos_type'] === 'planned_bill') $plannedBills += $v;
}

// Derived Double-Entry Balance Sheet & Profit-vs-Cash Gap
$liquidNow = round(max(0.0, $extraLiquid + $salesPaid + $takeedBankConfirmed - $opexMonth), 2);
$totalAr = round($salesAr + $extraAr + $takeedPending, 2);
$totalAssets = round($liquidNow + $stockValuation + $totalAr + $fixedAssets, 2);
$totalLiabilities = round($payablesAp + $plannedBills, 2);
$netWorthSdg = round($totalAssets - $totalLiabilities, 2);

$bookProfit = round($salesRev - $salesCogs - $opexMonth, 2);
$cashMovementNet = round($salesPaid - $opexMonth, 2);
$profitCashGap = round($bookProfit - $cashMovementNet, 2);

// Money Lover Spending Velocity Pacing
$dayOfMonth = max(1, (int)date('j'));
$daysInMonth = max(28, (int)date('t'));
$timeElapsedPct = round(($dayOfMonth / $daysInMonth) * 100, 1);
$budgetUsedPct = ($budgetCap > 0) ? round(($opexMonth / $budgetCap) * 100, 1) : 0.0;
$dailyBurn = round($opexMonth / $dayOfMonth, 2);

// Wallet 30 / 60 / 90-Day Predictive Cashflow Horizon & What-If Simulator
$whatIfPurchase = max(0.0, (float)($_GET['what_if'] ?? $jsonBody['what_if'] ?? 0));
$monthlyObligationBurn = max($dailyBurn * 30, $recurring30d + $plannedBills);
$proj30 = round($liquidNow - $whatIfPurchase - $monthlyObligationBurn + ($totalAr * 0.5), 2);
$proj60 = round($proj30 - $monthlyObligationBurn + ($totalAr * 0.3), 2);
$proj90 = round($proj60 - $monthlyObligationBurn, 2);

// ============================================================================
// WORLD-CLASS 30-DAY AI DAILY CASHFLOW & LIQUIDITY GAP RADAR (Treasury + PDC + «طلب» COD)
// ============================================================================
function siyolatyBuild30DayRadar(PDO $pdo, int $tid, float $openingCash, float $dailyBurn): array {
    $todayTs = strtotime(date('Y-m-d'));
    $daysMap = [];
    for ($d = 0; $d < 30; $d++) {
        $dt = date('Y-m-d', $todayTs + ($d * 86400));
        $daysMap[$dt] = ['day' => $d + 1, 'date' => $dt, 'inflows_sdg' => 0.0, 'outflows_sdg' => round($dailyBurn, 2), 'events' => []];
    }

    // 1. Incoming & Outgoing PDC Cheques due in next 30 days
    $pdcInTot = 0.0; $pdcOutTot = 0.0;
    try {
        $stP = $pdo->prepare("SELECT instrument_type, amount_sdg, paid_sdg, due_date, party_name, check_no FROM pdc_instruments WHERE tenant_id = ? AND status IN ('in_vault','under_collection') AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 29 DAY)");
        $stP->execute([$tid]);
        while ($pr = $stP->fetch(PDO::FETCH_ASSOC)) {
            $dt = substr((string)$pr['due_date'], 0, 10);
            if (!isset($daysMap[$dt])) continue;
            $amt = round(max(0.0, (float)$pr['amount_sdg'] - (float)($pr['paid_sdg'] ?? 0)), 2);
            if ($amt <= 0) continue;
            if ($pr['instrument_type'] === 'incoming_check') {
                $daysMap[$dt]['inflows_sdg'] = round($daysMap[$dt]['inflows_sdg'] + $amt, 2);
                $pdcInTot += $amt;
                $daysMap[$dt]['events'][] = "شيك وارد #{$pr['check_no']} (+{$amt})";
            } elseif (in_array($pr['instrument_type'], ['outgoing_check', 'promissory_note'], true)) {
                $daysMap[$dt]['outflows_sdg'] = round($daysMap[$dt]['outflows_sdg'] + $amt, 2);
                $pdcOutTot += $amt;
                $daysMap[$dt]['events'][] = "شيك/كمبيالة صادر #{$pr['check_no']} (-{$amt})";
            }
        }
    } catch (Throwable $e) {}

    // 2. «طلب» Online Store COD Receivables with Couriers (expected settlement in +3 days)
    $storeCodTot = 0.0;
    try {
        $stC = $pdo->prepare("SELECT COALESCE(SUM(grand_total_sdg),0) FROM store_orders WHERE tenant_id = ? AND pay_method = 'cod' AND payment_status = 'cod_with_courier' AND order_status IN ('shipped','delivered')");
        $stC->execute([$tid]);
        $storeCodTot = round((float)$stC->fetchColumn(), 2);
        if ($storeCodTot > 0) {
            $codDt = date('Y-m-d', $todayTs + (3 * 86400));
            if (isset($daysMap[$codDt])) {
                $daysMap[$codDt]['inflows_sdg'] = round($daysMap[$codDt]['inflows_sdg'] + $storeCodTot, 2);
                $daysMap[$codDt]['events'][] = "تحصيل عهد COD «طلب» (+{$storeCodTot})";
            }
        }
    } catch (Throwable $e) {}

    // 3. Project BOQ Unreleased Claims Receivable (expected in +10 days)
    $projClaimsTot = 0.0;
    try {
        $stB = $pdo->prepare("SELECT COALESCE(SUM(net_payable_sdg),0) FROM proj_boq_claims WHERE tenant_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stB->execute([$tid]);
        $projClaimsTot = round((float)$stB->fetchColumn(), 2);
        if ($projClaimsTot > 0) {
            $clDt = date('Y-m-d', $todayTs + (10 * 86400));
            if (isset($daysMap[$clDt])) {
                $daysMap[$clDt]['inflows_sdg'] = round($daysMap[$clDt]['inflows_sdg'] + $projClaimsTot, 2);
                $daysMap[$clDt]['events'][] = "مستخلصات مشاريعي (+{$projClaimsTot})";
            }
        }
    } catch (Throwable $e) {}

    $running = round($openingCash, 2);
    $firstGapDay = null; $firstGapDate = null; $minBal = $running; $timeline = [];
    foreach ($daysMap as $dt => $row) {
        $running = round($running + $row['inflows_sdg'] - $row['outflows_sdg'], 2);
        $row['ending_balance_sdg'] = $running;
        if ($running < $minBal) $minBal = $running;
        if ($running < 0 && $firstGapDay === null) {
            $firstGapDay = $row['day'];
            $firstGapDate = $dt;
        }
        $timeline[] = $row;
    }

    $earlyWarn14 = ($firstGapDay !== null && $firstGapDay <= 14);
    if ($earlyWarn14) {
        agSealEvent($pdo, $tid, 'siyolaty', 'liquidity_gap_14d_warning', 'critical', 'رادار السيولة 30 يوم', "🚨 إنذار فجوة سيولة مبكر: متوقع عجز نقدي في اليوم {$firstGapDay} ({$firstGapDate}) بحد أدنى " . number_format($minBal, 0) . " ج.س!", abs($minBal));
    }

    return [
        'opening_cash_sdg' => round($openingCash, 2),
        'daily_burn_sdg' => round($dailyBurn, 2),
        'pdc_incoming_30d' => round($pdcInTot, 2),
        'pdc_outgoing_30d' => round($pdcOutTot, 2),
        'store_cod_expected' => $storeCodTot,
        'project_claims_expected' => $projClaimsTot,
        'ending_day30_sdg' => $running,
        'min_balance_30d_sdg' => round($minBal, 2),
        'has_liquidity_gap' => ($firstGapDay !== null),
        'early_warning_14d' => $earlyWarn14,
        'first_gap_day' => $firstGapDay,
        'first_gap_date' => $firstGapDate,
        'timeline_30d' => $timeline
    ];
}

$radar30d = siyolatyBuild30DayRadar($pdo, $activeTid, (float)($liquidNow ?? 0), (float)($dailyBurn ?? 0));
if ($action === 'forecast_30d_radar') {
    echo json_encode(['success' => true, 'radar_30d' => $radar30d], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'success' => true,
    'tenant_id' => $activeTid,
    'fx_rate' => $fxRate,
    'gold_gram_sdg' => round($goldGramUsd * $fxRate, 2),
    'balance_sheet' => [
        'liquid_cash' => $liquidNow,
        'inventory_value' => round($stockValuation, 2),
        'receivables_ar' => $totalAr,
        'fixed_assets' => round($fixedAssets, 2),
        'total_assets' => $totalAssets,
        'total_liabilities' => $totalLiabilities,
        'net_worth_sdg' => $netWorthSdg,
        'net_worth_usd' => round($netWorthSdg / $fxRate, 2),
        'net_worth_gold_g' => round(($netWorthSdg / $fxRate) / $goldGramUsd, 2)
    ],
    'sankey_river' => [
        'inflow_revenue' => round($salesRev, 2),
        'cogs_stream' => round($salesCogs, 2),
        'opex_stream' => round($opexMonth, 2),
        'upcoming_reserved' => round($plannedBills + $recurring30d, 2),
        'retained_net' => round(max(0.0, $salesRev - $salesCogs - $opexMonth), 2)
    ],
    'profit_vs_cash_detector' => [
        'book_profit' => $bookProfit,
        'actual_cash_net' => $cashMovementNet,
        'gap_amount' => $profitCashGap,
        'locked_in_inventory' => round($stockValuation, 2),
        'locked_in_receivables' => $totalAr
    ],
    'pacing_gauge' => [
        'time_elapsed_pct' => $timeElapsedPct,
        'budget_used_pct' => $budgetUsedPct,
        'daily_burn_sdg' => $dailyBurn,
        'pacing_status' => ($budgetCap > 0 && $budgetUsedPct > $timeElapsedPct + 10) ? 'fast_burn_warning' : 'healthy_pace'
    ],
    'forecast_horizon' => [
        'what_if_deal' => $whatIfPurchase,
        'day_30_sdg' => $proj30,
        'day_60_sdg' => $proj60,
        'day_90_sdg' => $proj90,
        'shortfall_alert' => ($proj30 < 0 || $proj60 < 0 || $proj90 < 0 || !empty($radar30d['has_liquidity_gap']))
    ],
    'radar_30d' => $radar30d,
    'governance_chain' => agVerifyChainIntegrity($pdo, $activeTid),
    'positions' => $positions
], JSON_UNESCAPED_UNICODE);
