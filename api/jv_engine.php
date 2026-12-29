<?php
// MAGAIEES ERP 2027 - Unified Atomic Mixed-Container Landed Cost & Joint Venture Profit Waterfall Engine (15x1 AI)
// Synthesizes: CargoWise + Magaya + Dynamics 365 + SAP JVA + Oracle JV + NetSuite + Odoo + Cin7 + Unleashed + Juniper Square + TallyPrime + Sage Intacct + Infor Nexus + Descartes + Acumatica
@ini_set('display_errors', '0');
@date_default_timezone_set('Africa/Khartoum');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/atomic_governance_core.php';

$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (!$pdo) { http_response_code(500); echo json_encode(['success' => false, 'error' => 'تعذر الاتصال بقاعدة البيانات'], JSON_UNESCAPED_UNICODE); exit; }

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawBody = ($method === 'POST') ? file_get_contents('php://input') : '';
$jsonBody = (!empty($rawBody)) ? (json_decode($rawBody, true) ?: []) : [];
$action = (string)($_GET['action'] ?? $_POST['action'] ?? $jsonBody['action'] ?? 'bootstrap');

$activeTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $jsonBody) : 0;
if ($activeTid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'يلزم تسجيل الدخول للمنشأة أولاً'], JSON_UNESCAPED_UNICODE); exit; }
if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }
if (function_exists("agEnforcePanicLockOnPost")) { agEnforcePanicLockOnPost($pdo, $activeTid, $method, $action, [], [], ["bootstrap", "status", "summary"]); }
agEnsureTables($pdo);

// Zero-Clean Tenant-Isolated JV & Mixed-Container Tables (5 ACID Tables — Zero demo rows!)
$stamp = sys_get_temp_dir() . '/magaies_jv_v1.stamp';
if (!file_exists($stamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS jv_deals (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            deal_no VARCHAR(60) NOT NULL,
            deal_name VARCHAR(200) NOT NULL,
            deal_type ENUM('mixed_container','trade_deal','crop_season') NOT NULL DEFAULT 'mixed_container',
            partnership_mode ENUM('musharakah','mudarabah') NOT NULL DEFAULT 'musharakah',
            container_size ENUM('20ft','40ft','40ft_hc','truck') NOT NULL DEFAULT '40ft',
            container_no VARCHAR(80) NOT NULL DEFAULT '',
            voyage_stage ENUM('factory','at_sea','at_port','customs','in_warehouse','selling','settled') NOT NULL DEFAULT 'factory',
            port_arrival_date DATE NULL,
            free_days INT NOT NULL DEFAULT 7,
            settlement_currency VARCHAR(10) NOT NULL DEFAULT 'SDG',
            usd_rate DECIMAL(15,4) NOT NULL DEFAULT 2500.0000,
            mudarib_share_pct DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            budget_expenses_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            status ENUM('open','settled') NOT NULL DEFAULT 'open',
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            settled_at DATETIME NULL,
            INDEX idx_jvd_t (tenant_id, status, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS jv_partners (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            deal_id INT NOT NULL,
            partner_name VARCHAR(160) NOT NULL,
            partner_phone VARCHAR(40) NOT NULL DEFAULT '',
            role_type ENUM('capital','mudarib_work','both') NOT NULL DEFAULT 'capital',
            equity_pct DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            capital_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            capital_usd DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            drawings_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            drawings_usd DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_jvp_d (tenant_id, deal_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS jv_container_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            deal_id INT NOT NULL,
            item_db_id INT NOT NULL DEFAULT 0,
            item_name VARCHAR(200) NOT NULL,
            qty DECIMAL(15,3) NOT NULL DEFAULT 1.000,
            unit_name VARCHAR(50) NOT NULL DEFAULT 'كرتونة',
            fob_unit_usd DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
            fob_total_usd DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            fob_total_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            length_cm DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            width_cm DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            height_cm DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            unit_cbm DECIMAL(12,6) NOT NULL DEFAULT 0.000000,
            total_cbm DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
            unit_weight_kg DECIMAL(12,3) NOT NULL DEFAULT 0.000,
            total_weight_kg DECIMAL(14,3) NOT NULL DEFAULT 0.000,
            custom_tariff_pct DECIMAL(6,2) NOT NULL DEFAULT 15.00,
            target_sell_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            allocated_cbm_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            allocated_weight_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            allocated_value_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            allocated_tariff_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            allocated_other_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            landed_total_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            landed_unit_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            landed_unit_usd DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
            posted_to_stock TINYINT(1) NOT NULL DEFAULT 0,
            INDEX idx_jvci_d (tenant_id, deal_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS jv_expenses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            deal_id INT NOT NULL,
            expense_cat ENUM('sea_freight','customs','inland_labor','clearance_demurrage','bank_lc','insurance','other') NOT NULL DEFAULT 'sea_freight',
            alloc_basis ENUM('cbm','weight_kg','value','tariff_pct','qty','hybrid_cbm_kg','equal') NOT NULL DEFAULT 'cbm',
            description VARCHAR(200) NOT NULL,
            currency VARCHAR(10) NOT NULL DEFAULT 'USD',
            fx_rate DECIMAL(15,4) NOT NULL DEFAULT 2500.0000,
            amount_orig DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            amount_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            amount_usd DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            receipt_no VARCHAR(80) NOT NULL DEFAULT '',
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_jve_d (tenant_id, deal_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS jv_ledger (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            deal_id INT NOT NULL,
            entry_type ENUM('sale_revenue','partner_drawing','capital_injection') NOT NULL DEFAULT 'sale_revenue',
            partner_id INT NOT NULL DEFAULT 0,
            description VARCHAR(220) NOT NULL,
            currency VARCHAR(10) NOT NULL DEFAULT 'SDG',
            fx_rate DECIMAL(15,4) NOT NULL DEFAULT 1.0000,
            amount_orig DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            amount_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            amount_usd DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_jvl_d (tenant_id, deal_id, entry_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stamp, (string)time());
    } catch (Throwable $e) {}
}

function jvLoadUsdRate($pdo, $tid) {
    try {
        $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, ?, ?) LIMIT 1");
        $st->execute(['tenant_' . $tid . '_usd_rate', 'tenant_' . $tid . '_exchange_rate', 'usd_rate']);
        $v = (float)$st->fetchColumn();
        return ($v > 1) ? $v : 2500.0;
    } catch (Throwable $e) { return 2500.0; }
}

function jvContainerMaxCbm($sz) {
    return ['20ft' => 33.0, '40ft' => 67.0, '40ft_hc' => 76.0, 'truck' => 45.0][$sz] ?? 67.0;
}

// ============================================================================
// CORE ENGINE: Multi-Driver Mixed-Container Landed Cost + 3-Tier Profit Waterfall (SDG & USD)
// ============================================================================
function jvComputeDealAnalytics($pdo, $tid, $deal, $persistItems = false) {
    $did = (int)$deal['id'];
    $fxDeal = max(1.0, (float)$deal['usd_rate']);

    $stI = $pdo->prepare("SELECT * FROM jv_container_items WHERE tenant_id = ? AND deal_id = ? ORDER BY id ASC");
    $stI->execute([$tid, $did]);
    $items = $stI->fetchAll(PDO::FETCH_ASSOC);

    $stE = $pdo->prepare("SELECT * FROM jv_expenses WHERE tenant_id = ? AND deal_id = ? ORDER BY id ASC");
    $stE->execute([$tid, $did]);
    $expenses = $stE->fetchAll(PDO::FETCH_ASSOC);

    $stP = $pdo->prepare("SELECT * FROM jv_partners WHERE tenant_id = ? AND deal_id = ? ORDER BY id ASC");
    $stP->execute([$tid, $did]);
    $partners = $stP->fetchAll(PDO::FETCH_ASSOC);

    $stL = $pdo->prepare("SELECT * FROM jv_ledger WHERE tenant_id = ? AND deal_id = ? ORDER BY id DESC");
    $stL->execute([$tid, $did]);
    $ledger = $stL->fetchAll(PDO::FETCH_ASSOC);

    // Sum denominators across mixed container
    $sumCbm = 0.0; $sumKg = 0.0; $sumVal = 0.0; $sumTariffW = 0.0; $sumQty = 0.0; $sumHybrid = 0.0;
    $sumFobUsd = 0.0;
    foreach ($items as $it) {
        $cbm = (float)$it['total_cbm'];
        $kg = (float)$it['total_weight_kg'];
        $val = (float)$it['fob_total_sdg'];
        $tw = $val * max(0.0, (float)$it['custom_tariff_pct']);
        $hyb = max($kg, $cbm * 1000.0); // Chargeable Volumetric Weight (1 CBM = 1000 kg sea / W-M rule)
        $sumCbm += $cbm; $sumKg += $kg; $sumVal += $val; $sumTariffW += $tw; $sumQty += (float)$it['qty']; $sumHybrid += $hyb;
        $sumFobUsd += (float)$it['fob_total_usd'];
    }

    // Initialize allocations per item
    $nItems = count($items);
    $alloc = [];
    foreach ($items as $idx => $it) {
        $alloc[$idx] = ['cbm' => 0.0, 'weight' => 0.0, 'value' => 0.0, 'tariff' => 0.0, 'other' => 0.0, 'total_exp' => 0.0];
    }

    // Multi-Driver Allocation: Every expense allocated strictly by its own scientific basis!
    $totExpSdg = 0.0; $totExpUsd = 0.0;
    foreach ($expenses as $ex) {
        $exSdg = (float)$ex['amount_sdg'];
        $totExpSdg += $exSdg;
        $totExpUsd += (float)$ex['amount_usd'];
        if ($nItems <= 0 || $exSdg <= 0) continue;
        $basis = (string)$ex['alloc_basis'];
        foreach ($items as $idx => $it) {
            $share = 0.0;
            if ($basis === 'cbm' && $sumCbm > 0) $share = (float)$it['total_cbm'] / $sumCbm;
            elseif ($basis === 'weight_kg' && $sumKg > 0) $share = (float)$it['total_weight_kg'] / $sumKg;
            elseif ($basis === 'value' && $sumVal > 0) $share = (float)$it['fob_total_sdg'] / $sumVal;
            elseif ($basis === 'tariff_pct' && $sumTariffW > 0) $share = ((float)$it['fob_total_sdg'] * max(0.0, (float)$it['custom_tariff_pct'])) / $sumTariffW;
            elseif ($basis === 'qty' && $sumQty > 0) $share = (float)$it['qty'] / $sumQty;
            elseif ($basis === 'hybrid_cbm_kg' && $sumHybrid > 0) $share = max((float)$it['total_weight_kg'], (float)$it['total_cbm'] * 1000.0) / $sumHybrid;
            else $share = 1.0 / $nItems; // equal fallback

            $part = round($exSdg * $share, 2);
            $alloc[$idx]['total_exp'] += $part;
            if ($basis === 'cbm') $alloc[$idx]['cbm'] += $part;
            elseif ($basis === 'weight_kg') $alloc[$idx]['weight'] += $part;
            elseif ($basis === 'value') $alloc[$idx]['value'] += $part;
            elseif ($basis === 'tariff_pct') $alloc[$idx]['tariff'] += $part;
            else $alloc[$idx]['other'] += $part;
        }
    }

    $shockItems = 0; $totalLandedSdg = 0.0;
    foreach ($items as $idx => &$it) {
        $al = $alloc[$idx];
        $qty = max(0.001, (float)$it['qty']);
        $fobSdg = (float)$it['fob_total_sdg'];
        $landTot = round($fobSdg + $al['total_exp'], 2);
        $landUnit = round($landTot / $qty, 2);
        $landUnitUsd = round($landUnit / $fxDeal, 4);
        $totalLandedSdg += $landTot;

        $it['allocated_cbm_sdg'] = round($al['cbm'], 2);
        $it['allocated_weight_sdg'] = round($al['weight'], 2);
        $it['allocated_value_sdg'] = round($al['value'], 2);
        $it['allocated_tariff_sdg'] = round($al['tariff'], 2);
        $it['allocated_other_sdg'] = round($al['other'], 2);
        $it['allocated_total_sdg'] = round($al['total_exp'], 2);
        $it['landed_total_sdg'] = $landTot;
        $it['landed_unit_sdg'] = $landUnit;
        $it['landed_unit_usd'] = $landUnitUsd;
        $it['cost_shock'] = ((float)$it['target_sell_sdg'] > 0 && $landUnit >= (float)$it['target_sell_sdg']);
        if ($it['cost_shock']) $shockItems++;
        $it['expected_margin_pct'] = ((float)$it['target_sell_sdg'] > 0) ? round((((float)$it['target_sell_sdg'] - $landUnit) / (float)$it['target_sell_sdg']) * 100, 1) : 0.0;

        if ($persistItems) {
            $pdo->prepare("UPDATE jv_container_items SET allocated_cbm_sdg=?, allocated_weight_sdg=?, allocated_value_sdg=?, allocated_tariff_sdg=?, allocated_other_sdg=?, landed_total_sdg=?, landed_unit_sdg=?, landed_unit_usd=? WHERE id=? AND tenant_id=?")
                ->execute([$it['allocated_cbm_sdg'], $it['allocated_weight_sdg'], $it['allocated_value_sdg'], $it['allocated_tariff_sdg'], $it['allocated_other_sdg'], $landTot, $landUnit, $landUnitUsd, $it['id'], $tid]);
        }
    }
    unset($it);

    // Aggregate Ledger Revenues (SDG & USD for Sage FX-Illusion Protection)
    $totRevSdg = 0.0; $totRevUsd = 0.0;
    foreach ($ledger as $lg) {
        if ($lg['entry_type'] === 'sale_revenue') {
            $totRevSdg += (float)$lg['amount_sdg'];
            $totRevUsd += (float)$lg['amount_usd'];
        }
    }

    $totalDealCostSdg = round($sumVal + $totExpSdg, 2);
    $totalDealCostUsd = round($sumFobUsd + $totExpUsd, 2);
    $netProfitSdg = round($totRevSdg - $totalDealCostSdg, 2);
    $netProfitUsd = round($totRevUsd - $totalDealCostUsd, 2);
    $fxIllusionWarning = ($netProfitSdg > 0 && $netProfitUsd < 0); // Sage Intacct FX Paper-Profit Trap!
    $roiPct = ($totalDealCostSdg > 0) ? round(($netProfitSdg / $totalDealCostSdg) * 100, 1) : 0.0;

    // 3-Tier Profit Waterfall (Juniper Square + Sharia Mudarabah Loss Protection + TallyPrime Personal Drawings)
    $sumEquityPct = 0.0; $sumCapSdg = 0.0; $sumCapUsd = 0.0;
    foreach ($partners as $p) {
        $sumEquityPct += (float)$p['equity_pct'];
        $sumCapSdg += (float)$p['capital_sdg'];
        $sumCapUsd += (float)$p['capital_usd'];
    }
    $isMudarabah = ($deal['partnership_mode'] === 'mudarabah');
    $mudaribBonusPct = ($isMudarabah && $netProfitSdg > 0) ? max(0.0, min(90.0, (float)$deal['mudarib_share_pct'])) : 0.0;
    $mudaribPoolSdg = round($netProfitSdg * ($mudaribBonusPct / 100.0), 2);
    $mudaribPoolUsd = round($netProfitUsd * ($mudaribBonusPct / 100.0), 2);
    $remProfitSdg = round($netProfitSdg - $mudaribPoolSdg, 2);
    $remProfitUsd = round($netProfitUsd - $mudaribPoolUsd, 2);

    $mudaribCount = count(array_filter($partners, fn($x) => in_array($x['role_type'], ['mudarib_work', 'both'], true)));
    $waterfall = [];
    foreach ($partners as $p) {
        $capS = (float)$p['capital_sdg'];
        $capU = (float)$p['capital_usd'];
        $drwS = (float)$p['drawings_sdg'];
        $drwU = (float)$p['drawings_usd'];
        $eq = (float)$p['equity_pct'];

        $profitShareS = 0.0; $profitShareU = 0.0;
        if ($netProfitSdg >= 0) {
            $eqRatio = ($sumEquityPct > 0) ? ($eq / $sumEquityPct) : 0.0;
            $bonusS = ($mudaribCount > 0 && in_array($p['role_type'], ['mudarib_work', 'both'], true)) ? ($mudaribPoolSdg / $mudaribCount) : 0.0;
            $bonusU = ($mudaribCount > 0 && in_array($p['role_type'], ['mudarib_work', 'both'], true)) ? ($mudaribPoolUsd / $mudaribCount) : 0.0;
            $profitShareS = round($bonusS + ($remProfitSdg * $eqRatio), 2);
            $profitShareU = round($bonusU + ($remProfitUsd * $eqRatio), 2);
        } else {
            // Sharia Protection Rule for Mudarabah Loss: Financial loss is strictly borne by Capital ratio only! Pure Mudarib (capital=0) loses 0 money!
            if ($isMudarabah) {
                $capRatio = ($sumCapSdg > 0) ? ($capS / $sumCapSdg) : 0.0;
                $profitShareS = round($netProfitSdg * $capRatio, 2);
                $profitShareU = round($netProfitUsd * (($sumCapUsd > 0) ? ($capU / $sumCapUsd) : $capRatio), 2);
            } else {
                $eqRatio = ($sumEquityPct > 0) ? ($eq / $sumEquityPct) : 0.0;
                $profitShareS = round($netProfitSdg * $eqRatio, 2);
                $profitShareU = round($netProfitUsd * $eqRatio, 2);
            }
        }

        $netPayableS = round($capS + $profitShareS - $drwS, 2);
        $netPayableU = round($capU + $profitShareU - $drwU, 2);
        $waCert = "🤝 *شهادة تصفية صفقة/حاوية ({$deal['deal_no']})*\n"
                . "الصفقة: *{$deal['deal_name']}*\n"
                . "الشريك: *{$p['partner_name']}* (نسبة {$eq}%)\n"
                . "رأس المال المدفوع: " . number_format($capS, 2) . " ج.س\n"
                . ($profitShareS >= 0 ? "نصيب الربح: +" : "حصة الخسارة: ") . number_format($profitShareS, 2) . " ج.س\n"
                . "المسحوبات المسبقة: -" . number_format($drwS, 2) . " ج.س\n"
                . "💰 *صافي المستحق الآن:* " . number_format($netPayableS, 2) . " ج.س (" . number_format($netPayableU, 2) . " $)\n"
                . ($deal['seal_hash'] ? "⛓️ الختم الذري: #{$deal['seal_hash']}" : "");

        $waterfall[] = array_merge($p, [
            'profit_share_sdg' => $profitShareS,
            'profit_share_usd' => $profitShareU,
            'net_payable_sdg' => $netPayableS,
            'net_payable_usd' => $netPayableU,
            'wa_cert_link' => ($p['partner_phone'] !== '' ? ('https://wa.me/' . $p['partner_phone']) : 'https://wa.me/') . '?text=' . rawurlencode($waCert)
        ]);
    }

    // Dynamics 365 Demurrage Countdown & CargoWise Container Fill %
    $maxCbm = jvContainerMaxCbm($deal['container_size']);
    $fillPct = ($maxCbm > 0) ? round(($sumCbm / $maxCbm) * 100, 1) : 0.0;
    $demurrageAlert = '';
    if (!empty($deal['port_arrival_date']) && in_array($deal['voyage_stage'], ['at_port', 'customs'], true)) {
        $daysAtPort = (int)floor((time() - strtotime((string)$deal['port_arrival_date'])) / 86400);
        $remFree = (int)$deal['free_days'] - $daysAtPort;
        if ($remFree < 0) $demurrageAlert = "🚨 تجاوز السماح المجاني بالميناء بـ " . abs($remFree) . " أيام (أرضيات متراكمة!)";
        elseif ($remFree <= 2) $demurrageAlert = "⚠️ متبقي {$remFree} يوم فقط قبل بدء غرامة أرضيات الميناء!";
    }
    $budgetOverrun = ((float)$deal['budget_expenses_sdg'] > 0 && $totExpSdg > (float)$deal['budget_expenses_sdg']);

    return [
        'deal' => $deal,
        'summary' => [
            'items_count' => $nItems,
            'total_cbm' => round($sumCbm, 3),
            'max_cbm' => $maxCbm,
            'fill_pct' => $fillPct,
            'total_weight_kg' => round($sumKg, 2),
            'fob_total_sdg' => round($sumVal, 2),
            'fob_total_usd' => round($sumFobUsd, 2),
            'expenses_total_sdg' => round($totExpSdg, 2),
            'expenses_total_usd' => round($totExpUsd, 2),
            'total_landed_sdg' => round($totalDealCostSdg, 2),
            'total_landed_usd' => round($totalDealCostUsd, 2),
            'revenue_sdg' => round($totRevSdg, 2),
            'revenue_usd' => round($totRevUsd, 2),
            'net_profit_sdg' => $netProfitSdg,
            'net_profit_usd' => $netProfitUsd,
            'roi_pct' => $roiPct,
            'sum_equity_pct' => round($sumEquityPct, 2),
            'equity_valid_100' => (abs($sumEquityPct - 100.0) <= 0.05),
            'shock_items_count' => $shockItems,
            'fx_illusion_warning' => $fxIllusionWarning,
            'budget_overrun' => $budgetOverrun,
            'demurrage_alert' => $demurrageAlert
        ],
        'items' => $items,
        'expenses' => $expenses,
        'partners' => $waterfall,
        'ledger' => $ledger
    ];
}

// ============================================================================
// 1. BOOTSTRAP — Full Mixed-Container & JV Deals Dashboard
// ============================================================================
if ($action === 'bootstrap') {
    $usdRate = jvLoadUsdRate($pdo, $activeTid);
    $stD = $pdo->prepare("SELECT * FROM jv_deals WHERE tenant_id = ? ORDER BY id DESC LIMIT 30");
    $stD->execute([$activeTid]);
    $dealRows = $stD->fetchAll(PDO::FETCH_ASSOC);

    $dealsOut = [];
    $openCount = 0; $totLanded = 0.0; $totProfit = 0.0; $totShocks = 0;
    foreach ($dealRows as $dr) {
        $ev = jvComputeDealAnalytics($pdo, $activeTid, $dr, false);
        if ($dr['status'] === 'open') $openCount++;
        $totLanded += (float)$ev['summary']['total_landed_sdg'];
        $totProfit += (float)$ev['summary']['net_profit_sdg'];
        $totShocks += (int)$ev['summary']['shock_items_count'];
        $dealsOut[] = $ev;
    }

    // Tenant inventory items for optional 1-click linking to Makhzani
    $invItems = [];
    try {
        $stInv = $pdo->prepare("SELECT id, data, search_name FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 300");
        $stInv->execute([$activeTid]);
        while ($r = $stInv->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode((string)$r['data'], true) ?: [];
            $nm = trim((string)($d['name'] ?? $r['search_name'] ?? ''));
            if ($nm !== '') $invItems[] = ['db_id' => (int)$r['id'], 'name' => $nm, 'unit' => (string)($d['unit'] ?? 'كرتونة')];
        }
    } catch (Throwable $e) {}

    $alerts = [];
    try {
        $stA = $pdo->prepare("SELECT event_type, severity, actor_name, amount_sdg, details, seal_hash, created_at FROM magaies_atomic_gov_chain WHERE tenant_id = ? AND module_name = 'jv' ORDER BY id DESC LIMIT 20");
        $stA->execute([$activeTid]);
        $alerts = $stA->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}

    echo json_encode([
        'success' => true,
        'usd_rate' => $usdRate,
        'kpis' => [
            'total_deals' => count($dealsOut),
            'open_deals' => $openCount,
            'total_landed_sdg' => round($totLanded, 2),
            'total_profit_sdg' => round($totProfit, 2),
            'cost_shock_items' => $totShocks
        ],
        'deals' => $dealsOut,
        'inventory_items' => $invItems,
        'gov_alerts' => $alerts
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Idempotency guard
$txUuid = trim((string)($jsonBody['tx_uuid'] ?? ''));
if ($method === 'POST' && $txUuid !== '') {
    $cached = agCheckIdempotency($pdo, $activeTid, 'jv', $txUuid);
    if ($cached) { echo json_encode($cached, JSON_UNESCAPED_UNICODE); exit; }
}

function jvLoadOpenDealOrFail($pdo, $tid, $dealId) {
    $st = $pdo->prepare("SELECT * FROM jv_deals WHERE id = ? AND tenant_id = ? LIMIT 1");
    $st->execute([$dealId, $tid]);
    $d = $st->fetch(PDO::FETCH_ASSOC);
    if (!$d) { echo json_encode(['success' => false, 'error' => 'الصفقة أو الحاوية غير موجودة'], JSON_UNESCAPED_UNICODE); exit; }
    if ($d['status'] === 'settled') { echo json_encode(['success' => false, 'blocked' => true, 'error' => '🔒 هذه الصفقة مغلقة ومُصفّاة بختم SHA-256 نهائي ولا يمكن تعديلها!'], JSON_UNESCAPED_UNICODE); exit; }
    return $d;
}

// ============================================================================
// 2. CREATE DEAL / MIXED CONTAINER
// ============================================================================
if ($action === 'create_deal') {
    $name = trim((string)($jsonBody['deal_name'] ?? ''));
    if ($name === '') { echo json_encode(['success' => false, 'error' => 'أدخل اسم الصفقة أو الحاوية'], JSON_UNESCAPED_UNICODE); exit; }
    $dtype = in_array((string)($jsonBody['deal_type'] ?? 'mixed_container'), ['mixed_container','trade_deal','crop_season'], true) ? (string)$jsonBody['deal_type'] : 'mixed_container';
    $pmode = (($jsonBody['partnership_mode'] ?? 'musharakah') === 'mudarabah') ? 'mudarabah' : 'musharakah';
    $csize = in_array((string)($jsonBody['container_size'] ?? '40ft'), ['20ft','40ft','40ft_hc','truck'], true) ? (string)$jsonBody['container_size'] : '40ft';
    $cno = trim((string)($jsonBody['container_no'] ?? ''));
    $stage = in_array((string)($jsonBody['voyage_stage'] ?? 'factory'), ['factory','at_sea','at_port','customs','in_warehouse','selling'], true) ? (string)$jsonBody['voyage_stage'] : 'factory';
    $arrDate = trim((string)($jsonBody['port_arrival_date'] ?? '')) ?: null;
    $freeD = max(1, (int)($jsonBody['free_days'] ?? 7));
    $fx = max(1.0, (float)($jsonBody['usd_rate'] ?? jvLoadUsdRate($pdo, $activeTid)));
    $mudPct = ($pmode === 'mudarabah') ? max(0.0, min(90.0, (float)($jsonBody['mudarib_share_pct'] ?? 0))) : 0.0;
    $budget = max(0.0, (float)($jsonBody['budget_expenses_sdg'] ?? 0));
    $dealNo = 'JV-' . date('ymd-His');

    $seal = agSealEvent($pdo, $activeTid, 'jv', 'deal_created', 'info', 'مدير الصفقات', "فتح صفقة/حاوية {$dealNo} ({$name}) بنظام {$pmode} وحجم {$csize}", 0);
    $pdo->prepare("INSERT INTO jv_deals (tenant_id, deal_no, deal_name, deal_type, partnership_mode, container_size, container_no, voyage_stage, port_arrival_date, free_days, usd_rate, mudarib_share_pct, budget_expenses_sdg, seal_hash)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$activeTid, $dealNo, $name, $dtype, $pmode, $csize, $cno, $stage, $arrDate, $freeD, $fx, $mudPct, $budget, $seal]);
    $did = (int)$pdo->lastInsertId();
    $resp = ['success' => true, 'deal_id' => $did, 'deal_no' => $dealNo, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'jv', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 3. ADD MIXED-CONTAINER CARGO ITEM (CargoWise CBM LxWxH + KG + FOB $ + Descartes HS Tariff %)
// ============================================================================
if ($action === 'add_item') {
    $did = (int)($jsonBody['deal_id'] ?? 0);
    $deal = jvLoadOpenDealOrFail($pdo, $activeTid, $did);
    $itemName = trim((string)($jsonBody['item_name'] ?? ''));
    $qty = max(0.001, (float)($jsonBody['qty'] ?? 0));
    $fobUnitUsd = max(0.0, (float)($jsonBody['fob_unit_usd'] ?? 0));
    if ($itemName === '' || $qty <= 0 || $fobUnitUsd <= 0) {
        echo json_encode(['success' => false, 'error' => 'أدخل اسم الصنف والكمية وسعر الشراء FOB بالدولار'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $itemDbId = (int)($jsonBody['item_db_id'] ?? 0);
    $unitName = trim((string)($jsonBody['unit_name'] ?? 'كرتونة')) ?: 'كرتونة';
    $fx = max(1.0, (float)$deal['usd_rate']);
    $fobTotUsd = round($fobUnitUsd * $qty, 2);
    $fobTotSdg = round($fobTotUsd * $fx, 2);

    $len = max(0.0, (float)($jsonBody['length_cm'] ?? 0));
    $wid = max(0.0, (float)($jsonBody['width_cm'] ?? 0));
    $hei = max(0.0, (float)($jsonBody['height_cm'] ?? 0));
    $unitCbm = ($len > 0 && $wid > 0 && $hei > 0) ? round(($len * $wid * $hei) / 1000000.0, 6) : max(0.0, (float)($jsonBody['unit_cbm'] ?? 0));
    $totCbm = round($unitCbm * $qty, 4);
    $unitKg = max(0.0, (float)($jsonBody['unit_weight_kg'] ?? 0));
    $totKg = round($unitKg * $qty, 3);
    $tariffPct = max(0.0, min(200.0, (float)($jsonBody['custom_tariff_pct'] ?? 15)));
    $targetSell = max(0.0, (float)($jsonBody['target_sell_sdg'] ?? 0));

    $pdo->prepare("INSERT INTO jv_container_items (tenant_id, deal_id, item_db_id, item_name, qty, unit_name, fob_unit_usd, fob_total_usd, fob_total_sdg, length_cm, width_cm, height_cm, unit_cbm, total_cbm, unit_weight_kg, total_weight_kg, custom_tariff_pct, target_sell_sdg)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$activeTid, $did, $itemDbId, $itemName, $qty, $unitName, $fobUnitUsd, $fobTotUsd, $fobTotSdg, $len, $wid, $hei, $unitCbm, $totCbm, $unitKg, $totKg, $tariffPct, $targetSell]);
    $itemRowId = (int)$pdo->lastInsertId();
    $analytics = jvComputeDealAnalytics($pdo, $activeTid, $deal, true);
    $resp = ['success' => true, 'item_id' => $itemRowId, 'unit_cbm' => $unitCbm, 'total_cbm' => $totCbm, 'summary' => $analytics['summary']];
    agSaveIdempotency($pdo, $activeTid, 'jv', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 4. ADD MULTI-DRIVER EXPENSE (Sea->CBM | Customs->Tariff/Value | Inland->KG | LC->Value)
// ============================================================================
if ($action === 'add_expense') {
    $did = (int)($jsonBody['deal_id'] ?? 0);
    $deal = jvLoadOpenDealOrFail($pdo, $activeTid, $did);
    $cat = in_array((string)($jsonBody['expense_cat'] ?? 'sea_freight'), ['sea_freight','customs','inland_labor','clearance_demurrage','bank_lc','insurance','other'], true) ? (string)$jsonBody['expense_cat'] : 'sea_freight';
    $defaultBasis = ['sea_freight'=>'cbm', 'customs'=>'tariff_pct', 'inland_labor'=>'weight_kg', 'clearance_demurrage'=>'hybrid_cbm_kg', 'bank_lc'=>'value', 'insurance'=>'value', 'other'=>'value'][$cat] ?? 'value';
    $basis = in_array((string)($jsonBody['alloc_basis'] ?? $defaultBasis), ['cbm','weight_kg','value','tariff_pct','qty','hybrid_cbm_kg','equal'], true) ? (string)($jsonBody['alloc_basis'] ?? $defaultBasis) : $defaultBasis;
    $desc = trim((string)($jsonBody['description'] ?? '')) ?: $cat;
    $cur = strtoupper(trim((string)($jsonBody['currency'] ?? 'USD')));
    $fx = max(1.0, (float)($jsonBody['fx_rate'] ?? $deal['usd_rate']));
    $orig = (float)($jsonBody['amount'] ?? 0);
    $rcpt = trim((string)($jsonBody['receipt_no'] ?? ''));
    if ($orig <= 0) { echo json_encode(['success' => false, 'error' => 'أدخل قيمة المصروف الصحيحة'], JSON_UNESCAPED_UNICODE); exit; }

    // Preventive Duplicate Expense Receipt Block inside same deal!
    if ($rcpt !== '') {
        $stDup = $pdo->prepare("SELECT id FROM jv_expenses WHERE tenant_id = ? AND deal_id = ? AND receipt_no = ? LIMIT 1");
        $stDup->execute([$activeTid, $did, $rcpt]);
        if ($stDup->fetchColumn()) {
            $seal = agSealEvent($pdo, $activeTid, 'jv', 'duplicate_expense_receipt_blocked', 'critical', 'مراجع الصفقات', "🛑 حظر تكرار إيصال مصروف حاوية ({$rcpt}) في {$deal['deal_no']}", $orig);
            echo json_encode(['success' => false, 'blocked' => true, 'reason' => 'duplicate_receipt', 'error' => "🛑 حظر وقائي: رقم إيصال المصروف ({$rcpt}) مسجل مسبقاً في هذه الحاوية!", 'seal' => $seal], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $amtSdg = ($cur === 'USD') ? round($orig * $fx, 2) : round($orig, 2);
    $amtUsd = ($cur === 'USD') ? round($orig, 2) : round($orig / $fx, 2);
    $seal = agSealEvent($pdo, $activeTid, 'jv', 'expense_allocated', 'info', 'محاسب الحاويات', "مصروف {$desc} ({$cat} / أساس {$basis}) بقيمة " . number_format($amtSdg, 2) . " ج.س على {$deal['deal_no']}", $amtSdg);

    $pdo->prepare("INSERT INTO jv_expenses (tenant_id, deal_id, expense_cat, alloc_basis, description, currency, fx_rate, amount_orig, amount_sdg, amount_usd, receipt_no, seal_hash)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$activeTid, $did, $cat, $basis, $desc, $cur, $fx, $orig, $amtSdg, $amtUsd, $rcpt, $seal]);
    $analytics = jvComputeDealAnalytics($pdo, $activeTid, $deal, true);

    if ($analytics['summary']['budget_overrun']) {
        agSealEvent($pdo, $activeTid, 'jv', 'deal_budget_overrun_alert', 'critical', 'رادار AI', "🚨 تجاوز ميزانية مصاريف {$deal['deal_no']}: الفعلي " . number_format($analytics['summary']['expenses_total_sdg'], 0) . " > الميزانية " . number_format((float)$deal['budget_expenses_sdg'], 0), $analytics['summary']['expenses_total_sdg']);
    }

    $resp = ['success' => true, 'summary' => $analytics['summary'], 'items' => $analytics['items'], 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'jv', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 5. ADD PARTNER (SAP 100% Equity Lock + Mudarabah/Musharakah Role)
// ============================================================================
if ($action === 'add_partner') {
    $did = (int)($jsonBody['deal_id'] ?? 0);
    $deal = jvLoadOpenDealOrFail($pdo, $activeTid, $did);
    $name = trim((string)($jsonBody['partner_name'] ?? ''));
    $phone = preg_replace('/[^\d]/', '', (string)($jsonBody['partner_phone'] ?? ''));
    $role = in_array((string)($jsonBody['role_type'] ?? 'capital'), ['capital','mudarib_work','both'], true) ? (string)$jsonBody['role_type'] : 'capital';
    $eq = max(0.0, min(100.0, (float)($jsonBody['equity_pct'] ?? 0)));
    $cur = strtoupper(trim((string)($jsonBody['currency'] ?? 'SDG')));
    $fx = max(1.0, (float)($jsonBody['fx_rate'] ?? $deal['usd_rate']));
    $capOrig = max(0.0, (float)($jsonBody['capital'] ?? 0));
    if ($name === '') { echo json_encode(['success' => false, 'error' => 'أدخل اسم الشريك'], JSON_UNESCAPED_UNICODE); exit; }

    // Preventive SAP JVA Check: prevent exceeding 100% equity!
    $stSum = $pdo->prepare("SELECT COALESCE(SUM(equity_pct),0) FROM jv_partners WHERE tenant_id = ? AND deal_id = ?");
    $stSum->execute([$activeTid, $did]);
    $curSum = (float)$stSum->fetchColumn();
    if (($curSum + $eq) > 100.05) {
        echo json_encode(['success' => false, 'blocked' => true, 'error' => "🛑 حظر SAP JVA: مجموع نسب الشركاء سيتجاوز 100% (الحالي {$curSum}% + المضاف {$eq}% = " . ($curSum + $eq) . "%)!"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $capSdg = ($cur === 'USD') ? round($capOrig * $fx, 2) : round($capOrig, 2);
    $capUsd = ($cur === 'USD') ? round($capOrig, 2) : round($capOrig / $fx, 2);
    $pdo->prepare("INSERT INTO jv_partners (tenant_id, deal_id, partner_name, partner_phone, role_type, equity_pct, capital_sdg, capital_usd) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$activeTid, $did, $name, $phone, $role, $eq, $capSdg, $capUsd]);
    $pid = (int)$pdo->lastInsertId();
    $seal = agSealEvent($pdo, $activeTid, 'jv', 'partner_added', 'info', 'مدير الشراكات', "إضافة الشريك ({$name}) بنسبة {$eq}% ورأس مال " . number_format($capSdg, 2) . " ج.س في {$deal['deal_no']}", $capSdg);
    $resp = ['success' => true, 'partner_id' => $pid, 'total_equity_pct' => round($curSum + $eq, 2), 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'jv', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 6. RECORD SALE REVENUE OR PARTNER PERSONAL DRAWING (TallyPrime + Sage Dual Currency)
// ============================================================================
if ($action === 'add_ledger_entry') {
    $did = (int)($jsonBody['deal_id'] ?? 0);
    $deal = jvLoadOpenDealOrFail($pdo, $activeTid, $did);
    $etype = in_array((string)($jsonBody['entry_type'] ?? 'sale_revenue'), ['sale_revenue','partner_drawing','capital_injection'], true) ? (string)$jsonBody['entry_type'] : 'sale_revenue';
    $pid = (int)($jsonBody['partner_id'] ?? 0);
    $desc = trim((string)($jsonBody['description'] ?? '')) ?: $etype;
    $cur = strtoupper(trim((string)($jsonBody['currency'] ?? 'SDG')));
    $fx = max(1.0, (float)($jsonBody['fx_rate'] ?? jvLoadUsdRate($pdo, $activeTid)));
    $orig = (float)($jsonBody['amount'] ?? 0);
    if ($orig <= 0) { echo json_encode(['success' => false, 'error' => 'أدخل المبلغ الصحيح'], JSON_UNESCAPED_UNICODE); exit; }
    if ($etype !== 'sale_revenue' && $pid <= 0) { echo json_encode(['success' => false, 'error' => 'اختر الشريك المعني بالمسحوبات أو الزيادة'], JSON_UNESCAPED_UNICODE); exit; }

    $amtSdg = ($cur === 'USD') ? round($orig * $fx, 2) : round($orig, 2);
    $amtUsd = ($cur === 'USD') ? round($orig, 2) : round($orig / $fx, 2);
    $seal = '';

    agRunAtomic($pdo, function() use ($pdo, $activeTid, $did, $deal, $etype, $pid, $desc, $cur, $fx, $orig, $amtSdg, $amtUsd, &$seal) {
        if ($etype === 'partner_drawing') {
            $pdo->prepare("UPDATE jv_partners SET drawings_sdg = drawings_sdg + ?, drawings_usd = drawings_usd + ? WHERE id = ? AND deal_id = ? AND tenant_id = ?")
                ->execute([$amtSdg, $amtUsd, $pid, $did, $activeTid]);
        } elseif ($etype === 'capital_injection') {
            $pdo->prepare("UPDATE jv_partners SET capital_sdg = capital_sdg + ?, capital_usd = capital_usd + ? WHERE id = ? AND deal_id = ? AND tenant_id = ?")
                ->execute([$amtSdg, $amtUsd, $pid, $did, $activeTid]);
        }
        $seal = agSealEvent($pdo, $activeTid, 'jv', $etype, 'info', 'محاسب الشراكات', "حركة ({$etype}) على {$deal['deal_no']}: {$desc} بقيمة " . number_format($amtSdg, 2) . " ج.س", $amtSdg);
        $pdo->prepare("INSERT INTO jv_ledger (tenant_id, deal_id, entry_type, partner_id, description, currency, fx_rate, amount_orig, amount_sdg, amount_usd, seal_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$activeTid, $did, $etype, $pid, $desc, $cur, $fx, $orig, $amtSdg, $amtUsd, $seal]);
    });

    $analytics = jvComputeDealAnalytics($pdo, $activeTid, $deal, false);
    $resp = ['success' => true, 'summary' => $analytics['summary'], 'partners' => $analytics['partners'], 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'jv', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 7. ATOMIC POST MIXED-CONTAINER LANDED COSTS INTO MAKHZANI INVENTORY (Acumatica / Odoo)
// ============================================================================
if ($action === 'post_to_makhzani') {
    $did = (int)($jsonBody['deal_id'] ?? 0);
    $deal = jvLoadOpenDealOrFail($pdo, $activeTid, $did);
    $analytics = jvComputeDealAnalytics($pdo, $activeTid, $deal, true);
    $posted = 0; $seal = '';

    agRunAtomic($pdo, function() use ($pdo, $activeTid, $did, $deal, $analytics, &$posted, &$seal) {
        foreach ($analytics['items'] as $it) {
            if (!empty($it['posted_to_stock'])) continue;
            $dbId = (int)$it['item_db_id'];
            $addQty = (float)$it['qty'];
            $unitLanded = (float)$it['landed_unit_sdg'];
            if ($dbId > 0) {
                $st = $pdo->prepare("SELECT data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
                $st->execute([$dbId, $activeTid]);
                $raw = $st->fetchColumn();
                if ($raw) {
                    $d = json_decode((string)$raw, true) ?: [];
                    $oldQ = isset($d['quantity']) && is_numeric($d['quantity']) ? (float)$d['quantity'] : (float)($d['stock'][0]['qty'] ?? $d['stock'][0]['quantity'] ?? 0);
                    $oldCost = (float)($d['avgCost'] ?? $d['costPrice'] ?? 0);
                    $newQ = round($oldQ + $addQty, 3);
                    $newAvg = ($newQ > 0) ? round((($oldQ * $oldCost) + ($addQty * $unitLanded)) / $newQ, 2) : $unitLanded;
                    $d['quantity'] = $newQ;
                    if (!empty($d['stock']) && is_array($d['stock']) && isset($d['stock'][0])) {
                        $k = isset($d['stock'][0]['qty']) ? 'qty' : 'quantity';
                        $d['stock'][0][$k] = $newQ;
                    }
                    $d['avgCost'] = $newAvg;
                    $d['costPrice'] = $newAvg;
                    $pdo->prepare("UPDATE items SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $dbId, $activeTid]);
                }
            }
            $pdo->prepare("UPDATE jv_container_items SET posted_to_stock = 1 WHERE id = ? AND tenant_id = ?")->execute([$it['id'], $activeTid]);
            $posted++;
        }
        $pdo->prepare("UPDATE jv_deals SET voyage_stage = 'in_warehouse' WHERE id = ? AND tenant_id = ?")->execute([$did, $activeTid]);
        $seal = agSealEvent($pdo, $activeTid, 'jv', 'container_posted_makhzani', 'info', 'أمين المستودع', "ترحيل تكاليف الوصول الذرية لـ {$posted} أصناف من الحاوية {$deal['deal_no']} إلى مخزني", $analytics['summary']['total_landed_sdg']);
    });

    $resp = ['success' => true, 'posted_count' => $posted, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'jv', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 8. FINAL IMMUTABLE SETTLEMENT & WATERFALL LOCK (Manager PIN + 100% Equity Check + SHA-256)
// ============================================================================
if ($action === 'settle_deal') {
    $did = (int)($jsonBody['deal_id'] ?? 0);
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));
    $actor = trim((string)($jsonBody['actor'] ?? 'المدير المالي'));
    $deal = jvLoadOpenDealOrFail($pdo, $activeTid, $did);

    $check = agVerifyManagerPin($pdo, $activeTid, $pin);
    if (empty($check['valid'])) {
        echo json_encode(['success' => false, 'need_pin' => true, 'error' => '🔐 يلزم رمز المدير السري (Manager PIN) لإغلاق وتصفية الصفقة بشكل نهائي!'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $analytics = jvComputeDealAnalytics($pdo, $activeTid, $deal, true);
    if (empty($analytics['partners']) || empty($analytics['summary']['equity_valid_100'])) {
        echo json_encode(['success' => false, 'blocked' => true, 'error' => "🛑 حظر SAP JVA: يجب أن يساوي مجموع نسب الشركاء 100% تماماً قبل التصفية (الحالي: {$analytics['summary']['sum_equity_pct']}%)!"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $netS = $analytics['summary']['net_profit_sdg'];
    $netU = $analytics['summary']['net_profit_usd'];
    $seal = agSealEvent($pdo, $activeTid, 'jv', 'deal_settled_locked', $netS < 0 ? 'critical' : 'info', $actor, "🔒 تصفية وإغلاق نهائي للصفقة {$deal['deal_no']} ({$deal['deal_name']}) | الصافي: " . number_format($netS, 2) . " ج.س (" . number_format($netU, 2) . " $) | الشركاء: " . count($analytics['partners']), abs($netS));
    $pdo->prepare("UPDATE jv_deals SET status = 'settled', voyage_stage = 'settled', settled_at = NOW(), seal_hash = ? WHERE id = ? AND tenant_id = ?")
        ->execute([$seal, $did, $activeTid]);

    $deal['status'] = 'settled';
    $deal['seal_hash'] = $seal;
    $finalAnalytics = jvComputeDealAnalytics($pdo, $activeTid, $deal, false);
    $resp = ['success' => true, 'deal_no' => $deal['deal_no'], 'summary' => $finalAnalytics['summary'], 'partners' => $finalAnalytics['partners'], 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'jv', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'error' => 'إجراء غير معروف في ميزان الشراكات والحاويات'], JSON_UNESCAPED_UNICODE);
