<?php
// MAGAIEES ERP 2027 - Unified Atomic Dynamic Pricing & Margin Protection Engine
// Synthesizes: Pricefx (FX/What-If/Rollback) + PROS (Tiers & Floor) + Zilliant (Margin Leakage) + Competera (Psychological Rounding) + Revionics (FEFO/Stagnant Markdown) + Omnia/Dealavo Rules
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

// Zero-Clean Tenant-Isolated Pricing Tables (Zero hardcoded demo seeds!)
$stamp = sys_get_temp_dir() . '/magaies_pricing_v1.stamp';
if (!file_exists($stamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS pricing_batches (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            batch_no VARCHAR(60) NOT NULL,
            mode VARCHAR(40) NOT NULL DEFAULT 'fx_reprice',
            category_filter VARCHAR(120) NOT NULL DEFAULT 'all',
            old_usd_rate DECIMAL(15,4) NOT NULL DEFAULT 2500.0000,
            new_usd_rate DECIMAL(15,4) NOT NULL DEFAULT 2500.0000,
            freight_pct DECIMAL(8,2) NOT NULL DEFAULT 0.00,
            target_margin_pct DECIMAL(8,2) NOT NULL DEFAULT 20.00,
            rounding_step INT NOT NULL DEFAULT 100,
            items_count INT NOT NULL DEFAULT 0,
            old_total_val_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            new_total_val_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            status ENUM('applied','rolled_back') NOT NULL DEFAULT 'applied',
            snapshot_json LONGTEXT NOT NULL,
            actor_name VARCHAR(120) NOT NULL DEFAULT 'مدير التسعير',
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            rolled_back_at DATETIME NULL,
            INDEX idx_pb_t (tenant_id, status, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS pricing_category_rules (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            category_name VARCHAR(120) NOT NULL,
            target_margin_pct DECIMAL(8,2) NOT NULL DEFAULT 20.00,
            min_floor_margin_pct DECIMAL(8,2) NOT NULL DEFAULT 8.00,
            wholesale_discount_pct DECIMAL(8,2) NOT NULL DEFAULT 6.00,
            rounding_step INT NOT NULL DEFAULT 100,
            max_daily_change_pct DECIMAL(8,2) NOT NULL DEFAULT 35.00,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_pcr_t_cat (tenant_id, category_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stamp, (string)time());
    } catch (Throwable $e) {}
}

function dpLoadUsdRate($pdo, $tid) {
    try {
        $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, ?, ?) LIMIT 1");
        $st->execute(['tenant_' . $tid . '_usd_rate', 'tenant_' . $tid . '_exchange_rate', 'usd_rate']);
        $v = (float)$st->fetchColumn();
        return ($v > 1) ? $v : 2500.0;
    } catch (Throwable $e) { return 2500.0; }
}

function dpRoundPrice($val, $step) {
    $v = max(0.0, (float)$val);
    $s = (int)$step;
    if ($s <= 0) return round($v, 2);
    return round(ceil($v / $s) * $s, 2);
}

function dpLoadRulesMap($pdo, $tid) {
    $map = [];
    try {
        $st = $pdo->prepare("SELECT * FROM pricing_category_rules WHERE tenant_id = ? ORDER BY category_name ASC");
        $st->execute([$tid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) $map[(string)$r['category_name']] = $r;
    } catch (Throwable $e) {}
    return $map;
}

function dpLoadItems($pdo, $tid, $rulesMap = []) {
    $list = [];
    $st = $pdo->prepare("SELECT id, frontend_id, data, search_name, category_val FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 1000");
    $st->execute([$tid]);
    $todayTs = time();
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        $d = json_decode((string)$r['data'], true) ?: [];
        $name = trim((string)($d['name'] ?? $r['search_name'] ?? ''));
        if ($name === '') continue;
        $qty = 0.0;
        if (isset($d['quantity']) && is_numeric($d['quantity'])) $qty = (float)$d['quantity'];
        elseif (!empty($d['stock']) && is_array($d['stock'])) {
            foreach ($d['stock'] as $sk) $qty += (float)($sk['qty'] ?? $sk['quantity'] ?? 0);
        }
        $cat = trim((string)($d['category'] ?? $r['category_val'] ?? 'عام')) ?: 'عام';
        $cost = (float)($d['avgCost'] ?? $d['costPrice'] ?? $d['buyPrice'] ?? 0);
        $sell = (float)($d['sellPrice'] ?? $d['sellingPrice'] ?? $d['price'] ?? 0);
        $wholesale = (float)($d['wholesalePrice'] ?? 0);
        $floor = (float)($d['floorPrice'] ?? $d['minSellPrice'] ?? 0);
        $rule = $rulesMap[$cat] ?? null;
        $minSafeMargin = $rule ? (float)$rule['min_floor_margin_pct'] : 8.0;
        $marginPct = ($sell > 0 && $cost > 0) ? round((($sell - $cost) / $sell) * 100, 1) : 0.0;
        $markupPct = ($cost > 0 && $sell > 0) ? round((($sell - $cost) / $cost) * 100, 1) : 0.0;

        $expDate = trim((string)($d['expiryDate'] ?? $d['expDate'] ?? ''));
        $daysToExp = null;
        if ($expDate !== '' && strtotime($expDate) !== false) {
            $daysToExp = (int)floor((strtotime($expDate) - $todayTs) / 86400);
        }
        $dailyVel = (float)($d['dailyVelocity'] ?? 0.5);
        $isBelowCost = ($cost > 0 && $sell < $cost);
        $isEroded = ($cost > 0 && ($isBelowCost || $marginPct < $minSafeMargin));
        $isMarkdownCand = (($daysToExp !== null && $daysToExp <= 60 && $qty > 0) || ($qty >= 20 && $dailyVel <= 0.15));

        $list[] = [
            'db_id' => (int)$r['id'],
            'id' => (string)($d['id'] ?? $r['frontend_id'] ?? ('ITM-' . $r['id'])),
            'name' => $name,
            'category' => $cat,
            'unit' => (string)($d['unit'] ?? 'قطعة'),
            'stock' => round($qty, 3),
            'cost' => round($cost, 2),
            'sell_price' => round($sell, 2),
            'wholesale_price' => round($wholesale, 2),
            'floor_price' => round($floor, 2),
            'margin_pct' => $marginPct,
            'markup_pct' => $markupPct,
            'min_safe_margin' => $minSafeMargin,
            'is_below_cost' => $isBelowCost,
            'is_eroded' => $isEroded,
            'expiry_date' => $expDate,
            'days_to_expiry' => $daysToExp,
            'is_markdown_cand' => $isMarkdownCand
        ];
    }
    return $list;
}

// Compute Pricefx What-If + PROS Tiers + Competera Rounding + Dealavo Guard
function dpBuildSimulation($items, $rulesMap, $params) {
    $mode = (string)($params['mode'] ?? 'fx_reprice'); // fx_reprice | cost_margin | percent_shift | rescue_erosion | fefo_markdown
    $catFilter = trim((string)($params['category'] ?? 'all'));
    $oldFx = max(1.0, (float)($params['old_usd_rate'] ?? 2500));
    $newFx = max(1.0, (float)($params['new_usd_rate'] ?? $oldFx));
    $freightPct = (float)($params['freight_pct'] ?? 0);
    $targetMargin = max(0.0, min(90.0, (float)($params['target_margin_pct'] ?? 20)));
    $wholesaleDisc = max(0.0, min(50.0, (float)($params['wholesale_disc_pct'] ?? 6)));
    $floorMargin = max(0.0, min(80.0, (float)($params['floor_margin_pct'] ?? 8)));
    $roundingStep = max(0, (int)($params['rounding_step'] ?? 100));
    $shiftPct = (float)($params['shift_pct'] ?? 0);
    $markdownDisc = max(1.0, min(60.0, (float)($params['markdown_disc_pct'] ?? 12)));
    $filterIds = (!empty($params['item_db_ids']) && is_array($params['item_db_ids'])) ? array_map('intval', $params['item_db_ids']) : [];

    $fxRatio = $newFx / $oldFx;
    $rows = [];
    $oldTotalVal = 0.0; $newTotalVal = 0.0; $belowCostCount = 0; $capWarnCount = 0;

    foreach ($items as $it) {
        if ($catFilter !== '' && $catFilter !== 'all' && $it['category'] !== $catFilter) continue;
        if (!empty($filterIds) && !in_array($it['db_id'], $filterIds, true)) continue;
        if ($mode === 'rescue_erosion' && !$it['is_eroded']) continue;
        if ($mode === 'fefo_markdown' && !$it['is_markdown_cand']) continue;

        $rule = $rulesMap[$it['category']] ?? null;
        $useMargin = ($mode === 'rescue_erosion' && $rule) ? (float)$rule['target_margin_pct'] : $targetMargin;
        $useFloorM = $rule ? (float)$rule['min_floor_margin_pct'] : $floorMargin;
        $useWhDisc = $rule ? (float)$rule['wholesale_discount_pct'] : $wholesaleDisc;
        $useStep = ($roundingStep > 0) ? $roundingStep : ($rule ? (int)$rule['rounding_step'] : 100);
        $maxCap = $rule ? (float)$rule['max_daily_change_pct'] : 50.0;

        $oldSell = (float)$it['sell_price'];
        $baseCost = (float)$it['cost'];
        $replCost = $baseCost;

        if ($mode === 'fx_reprice') {
            $replCost = round($baseCost * $fxRatio * (1.0 + ($freightPct / 100.0)), 2);
            $rawNew = ($oldSell > 0)
                ? ($oldSell * $fxRatio * (1.0 + ($freightPct / 100.0)))
                : ($replCost / max(0.1, (1.0 - ($useMargin / 100.0))));
            // Zilliant Replacement Cost Shield: never let new retail sit below replacement cost + floor margin
            $minByRepl = ($replCost > 0) ? ($replCost / max(0.1, (1.0 - ($useFloorM / 100.0)))) : 0;
            if ($rawNew < $minByRepl) $rawNew = $minByRepl;
        } elseif ($mode === 'cost_margin' || $mode === 'rescue_erosion') {
            $replCost = round($baseCost * (1.0 + ($freightPct / 100.0)), 2);
            if ($replCost <= 0) continue;
            $rawNew = $replCost / max(0.1, (1.0 - ($useMargin / 100.0)));
        } elseif ($mode === 'fefo_markdown') {
            $rawNew = ($oldSell > 0) ? ($oldSell * (1.0 - ($markdownDisc / 100.0))) : ($baseCost * 1.05);
            // Revionics + Dealavo Safe Cash Liquidation: floor at Cost + 3% minimum
            if ($baseCost > 0 && $rawNew < ($baseCost * 1.03)) $rawNew = $baseCost * 1.03;
        } else { // percent_shift
            $rawNew = $oldSell * (1.0 + ($shiftPct / 100.0));
        }

        $newSell = dpRoundPrice($rawNew, $useStep);
        $newWholesale = dpRoundPrice($newSell * (1.0 - ($useWhDisc / 100.0)), $useStep > 0 ? min($useStep, 50) : 0);
        $minFloorCalc = ($replCost > 0) ? dpRoundPrice($replCost / max(0.1, (1.0 - ($useFloorM / 100.0))), $useStep > 0 ? min($useStep, 50) : 0) : round($newSell * 0.9, 2);
        $newFloor = min($newSell, max($replCost, $minFloorCalc));
        if ($newWholesale < $newFloor) $newWholesale = $newFloor;

        $changePct = ($oldSell > 0) ? round((($newSell - $oldSell) / $oldSell) * 100, 1) : 100.0;
        $newMarginPct = ($newSell > 0 && $replCost > 0) ? round((($newSell - $replCost) / $newSell) * 100, 1) : 0.0;
        $belowCost = ($replCost > 0 && $newSell < $replCost);
        $capBreach = (abs($changePct) > $maxCap);
        if ($belowCost) $belowCostCount++;
        if ($capBreach) $capWarnCount++;

        $qty = max(0.0, (float)$it['stock']);
        $oldTotalVal += ($oldSell * $qty);
        $newTotalVal += ($newSell * $qty);

        $rows[] = [
            'db_id' => $it['db_id'],
            'id' => $it['id'],
            'name' => $it['name'],
            'category' => $it['category'],
            'unit' => $it['unit'],
            'stock' => $qty,
            'old_cost' => $baseCost,
            'replacement_cost' => $replCost,
            'old_sell' => $oldSell,
            'new_sell' => $newSell,
            'old_wholesale' => $it['wholesale_price'],
            'new_wholesale' => $newWholesale,
            'old_floor' => $it['floor_price'],
            'new_floor' => $newFloor,
            'change_pct' => $changePct,
            'new_margin_pct' => $newMarginPct,
            'below_cost' => $belowCost,
            'cap_breach' => $capBreach
        ];
    }

    return [
        'mode' => $mode,
        'count' => count($rows),
        'old_total_val_sdg' => round($oldTotalVal, 2),
        'new_total_val_sdg' => round($newTotalVal, 2),
        'net_val_delta_sdg' => round($newTotalVal - $oldTotalVal, 2),
        'below_cost_count' => $belowCostCount,
        'cap_warn_count' => $capWarnCount,
        'rows' => $rows
    ];
}

// ============================================================================
// 1. BOOTSTRAP — Full Dynamic Pricing Shield Dashboard
// ============================================================================
if ($action === 'bootstrap') {
    $usdRate = dpLoadUsdRate($pdo, $activeTid);
    $rulesMap = dpLoadRulesMap($pdo, $activeTid);
    $items = dpLoadItems($pdo, $activeTid, $rulesMap);

    $cats = []; $belowCost = 0; $eroded = []; $markdowns = []; $totMarginSum = 0.0; $marginCnt = 0;
    foreach ($items as $it) {
        $cats[$it['category']] = ($cats[$it['category']] ?? 0) + 1;
        if ($it['is_below_cost']) $belowCost++;
        if ($it['is_eroded']) $eroded[] = $it;
        if ($it['is_markdown_cand']) $markdowns[] = $it;
        if ($it['sell_price'] > 0 && $it['cost'] > 0) { $totMarginSum += $it['margin_pct']; $marginCnt++; }
    }

    $stB = $pdo->prepare("SELECT id, batch_no, mode, category_filter, old_usd_rate, new_usd_rate, freight_pct, target_margin_pct, rounding_step, items_count, old_total_val_sdg, new_total_val_sdg, status, actor_name, seal_hash, created_at, rolled_back_at FROM pricing_batches WHERE tenant_id = ? ORDER BY id DESC LIMIT 30");
    $stB->execute([$activeTid]);
    $batches = $stB->fetchAll(PDO::FETCH_ASSOC);

    $alerts = [];
    try {
        $stA = $pdo->prepare("SELECT event_type, severity, actor_name, amount_sdg, details, seal_hash, created_at FROM magaies_atomic_gov_chain WHERE tenant_id = ? AND module_name = 'pricing' ORDER BY id DESC LIMIT 20");
        $stA->execute([$activeTid]);
        $alerts = $stA->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}

    echo json_encode([
        'success' => true,
        'usd_rate' => $usdRate,
        'kpis' => [
            'total_items' => count($items),
            'below_cost_items' => $belowCost,
            'eroded_items' => count($eroded),
            'markdown_items' => count($markdowns),
            'avg_margin_pct' => $marginCnt > 0 ? round($totMarginSum / $marginCnt, 1) : 0.0,
            'batches_applied' => count(array_filter($batches, fn($b) => $b['status'] === 'applied'))
        ],
        'categories' => array_keys($cats),
        'rules' => array_values($rulesMap),
        'eroded_list' => $eroded,
        'markdown_list' => $markdowns,
        'batches' => $batches,
        'gov_alerts' => $alerts
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 2. SIMULATE BATCH (Pricefx What-If Preview — Zero Writes!)
// ============================================================================
if ($action === 'simulate_batch') {
    $usdRate = dpLoadUsdRate($pdo, $activeTid);
    $rulesMap = dpLoadRulesMap($pdo, $activeTid);
    $items = dpLoadItems($pdo, $activeTid, $rulesMap);
    $params = array_merge(['old_usd_rate' => $usdRate], $jsonBody ?: $_GET);
    $sim = dpBuildSimulation($items, $rulesMap, $params);
    echo json_encode(['success' => true, 'usd_rate' => $usdRate, 'simulation' => $sim], JSON_UNESCAPED_UNICODE);
    exit;
}

// Idempotency guard for POST mutations
$txUuid = trim((string)($jsonBody['tx_uuid'] ?? ''));
if ($method === 'POST' && $txUuid !== '') {
    $cached = agCheckIdempotency($pdo, $activeTid, 'pricing', $txUuid);
    if ($cached) { echo json_encode($cached, JSON_UNESCAPED_UNICODE); exit; }
}

// ============================================================================
// 3. SAVE CATEGORY RULE (Omnia Retail + PROS + Dealavo)
// ============================================================================
if ($action === 'save_category_rule') {
    $cat = trim((string)($jsonBody['category_name'] ?? ''));
    if ($cat === '') { echo json_encode(['success' => false, 'error' => 'حدد اسم التصنيف أولاً'], JSON_UNESCAPED_UNICODE); exit; }
    $targetM = max(1, min(90, (float)($jsonBody['target_margin_pct'] ?? 20)));
    $floorM = max(0, min($targetM, (float)($jsonBody['min_floor_margin_pct'] ?? 8)));
    $whDisc = max(0, min(50, (float)($jsonBody['wholesale_discount_pct'] ?? 6)));
    $step = max(0, (int)($jsonBody['rounding_step'] ?? 100));
    $maxCap = max(5, min(200, (float)($jsonBody['max_daily_change_pct'] ?? 35)));

    $pdo->prepare("INSERT INTO pricing_category_rules (tenant_id, category_name, target_margin_pct, min_floor_margin_pct, wholesale_discount_pct, rounding_step, max_daily_change_pct)
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE target_margin_pct=VALUES(target_margin_pct), min_floor_margin_pct=VALUES(min_floor_margin_pct), wholesale_discount_pct=VALUES(wholesale_discount_pct), rounding_step=VALUES(rounding_step), max_daily_change_pct=VALUES(max_daily_change_pct)")
        ->execute([$activeTid, $cat, $targetM, $floorM, $whDisc, $step, $maxCap]);
    $seal = agSealEvent($pdo, $activeTid, 'pricing', 'category_rule_saved', 'info', 'مدير التسعير', "حفظ قاعدة تسعير للتصنيف ({$cat}): هامش مستهدف {$targetM}% / حد أرضي {$floorM}% / تقريب {$step}", 0);
    $resp = ['success' => true, 'category_name' => $cat, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'pricing', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 4. APPLY BATCH ATOMICALLY (ACID FOR UPDATE + Snapshot + Dealavo Guard + PIN + WhatsApp)
// ============================================================================
if ($action === 'apply_batch') {
    $usdRate = dpLoadUsdRate($pdo, $activeTid);
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));
    $actor = trim((string)($jsonBody['actor'] ?? 'مدير التسعير'));
    $allowBelow = !empty($jsonBody['allow_below_cost']);
    $updateGlobalFx = !empty($jsonBody['update_global_fx']);

    $check = agVerifyManagerPin($pdo, $activeTid, $pin);
    if (empty($check['valid'])) {
        echo json_encode(['success' => false, 'error' => '🔐 رمز المدير السري (Manager PIN) غير صحيح — لا يُسمح بتعديل قائمة الأسعار إلا برمز المدير', 'need_pin' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $rulesMap = dpLoadRulesMap($pdo, $activeTid);
    $items = dpLoadItems($pdo, $activeTid, $rulesMap);
    $params = array_merge(['old_usd_rate' => $usdRate], $jsonBody);
    $sim = dpBuildSimulation($items, $rulesMap, $params);
    if ($sim['count'] <= 0) {
        echo json_encode(['success' => false, 'error' => 'لا توجد أصناف مطابقة لتطبيق دفعة التسعير'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Dealavo Minimum Profit Margin Guard: Hard block selling below cost!
    if ($sim['below_cost_count'] > 0 && !$allowBelow) {
        $seal = agSealEvent($pdo, $activeTid, 'pricing', 'below_cost_reprice_blocked', 'critical', $actor, "🛑 حارس Dealavo منع دفعة تسعير لأن ({$sim['below_cost_count']}) أصناف ستهبط تحت تكلفة الإحلال!", $sim['new_total_val_sdg']);
        echo json_encode(['success' => false, 'blocked' => true, 'below_cost_count' => $sim['below_cost_count'], 'error' => "🛑 حارس الربح (Dealavo): تم إيقاف الدفعة لأن ({$sim['below_cost_count']}) صنفاً سيهبط سعرها تحت التكلفة! عدّل النسبة أو فعّل خيار التجاوز المعتمد.", 'seal' => $seal], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $oldFx = max(1.0, (float)($params['old_usd_rate'] ?? $usdRate));
    $newFx = max(1.0, (float)($params['new_usd_rate'] ?? $oldFx));
    $freightPct = (float)($params['freight_pct'] ?? 0);
    $targetM = (float)($params['target_margin_pct'] ?? 20);
    $step = (int)($params['rounding_step'] ?? 100);
    $catFilter = trim((string)($params['category'] ?? 'all'));
    $batchNo = 'PRC-' . date('ymd-His');

    $snapshot = []; $appliedCount = 0; $batchId = 0; $seal = '';
    agRunAtomic($pdo, function() use ($pdo, $activeTid, $sim, $batchNo, $catFilter, $oldFx, $newFx, $freightPct, $targetM, $step, $actor, $updateGlobalFx, $allowBelow, &$snapshot, &$appliedCount, &$batchId, &$seal) {
        foreach ($sim['rows'] as $row) {
            $st = $pdo->prepare("SELECT data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
            $st->execute([$row['db_id'], $activeTid]);
            $raw = $st->fetchColumn();
            if (!$raw) continue;
            $d = json_decode((string)$raw, true) ?: [];
            $snapshot[] = [
                'db_id' => $row['db_id'],
                'name' => $row['name'],
                'old_sellPrice' => $d['sellPrice'] ?? null,
                'old_sellingPrice' => $d['sellingPrice'] ?? null,
                'old_price' => $d['price'] ?? null,
                'old_wholesalePrice' => $d['wholesalePrice'] ?? null,
                'old_floorPrice' => $d['floorPrice'] ?? null,
                'old_minSellPrice' => $d['minSellPrice'] ?? null,
                'new_sellPrice' => $row['new_sell'],
                'new_wholesalePrice' => $row['new_wholesale'],
                'new_floorPrice' => $row['new_floor']
            ];
            $d['sellPrice'] = $row['new_sell'];
            $d['sellingPrice'] = $row['new_sell'];
            $d['price'] = $row['new_sell'];
            $d['wholesalePrice'] = $row['new_wholesale'];
            $d['floorPrice'] = $row['new_floor'];
            $d['minSellPrice'] = $row['new_floor'];
            $d['lastRepricedAt'] = date('Y-m-d H:i:s');
            $d['lastRepriceBatch'] = $batchNo;
            $pdo->prepare("UPDATE items SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $row['db_id'], $activeTid]);
            $appliedCount++;
        }

        if ($updateGlobalFx && $newFx > 1 && abs($newFx - $oldFx) > 0.01) {
            $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)")
                ->execute(['tenant_' . $activeTid . '_usd_rate', (string)$newFx]);
        }

        $fxJumpPct = abs(($newFx - $oldFx) / max(1, $oldFx)) * 100;
        $sev = ($allowBelow || $appliedCount >= 15 || $fxJumpPct >= 10) ? 'critical' : 'info';
        $details = "تحديث أسعار ذري {$batchNo} ({$sim['mode']}): تم تعديل {$appliedCount} صنفاً | صرف {$oldFx}->{$newFx} | أثر المخزون " . number_format($sim['net_val_delta_sdg'], 2) . " ج.س";
        $seal = agSealEvent($pdo, $activeTid, 'pricing', 'mass_reprice_applied', $sev, $actor, $details, abs($sim['net_val_delta_sdg']));

        $pdo->prepare("INSERT INTO pricing_batches (tenant_id, batch_no, mode, category_filter, old_usd_rate, new_usd_rate, freight_pct, target_margin_pct, rounding_step, items_count, old_total_val_sdg, new_total_val_sdg, status, snapshot_json, actor_name, seal_hash)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'applied', ?, ?, ?)")
            ->execute([$activeTid, $batchNo, $sim['mode'], $catFilter, $oldFx, $newFx, $freightPct, $targetM, $step, $appliedCount, $sim['old_total_val_sdg'], $sim['new_total_val_sdg'], json_encode($snapshot, JSON_UNESCAPED_UNICODE), $actor, $seal]);
        $batchId = (int)$pdo->lastInsertId();
    });

    // Build instant WhatsApp Price List for Customers & Field Reps
    $waText = "📢 *تحديث قائمة الأسعار الرسمية ({$batchNo})*\nالتاريخ: " . date('Y-m-d H:i') . "\n";
    foreach (array_slice($sim['rows'], 0, 25) as $idx => $rw) {
        $waText .= ($idx + 1) . ". {$rw['name']} — قطاعي: " . number_format($rw['new_sell'], 0) . " ج.س | جملة: " . number_format($rw['new_wholesale'], 0) . " ج.س\n";
    }
    if (count($sim['rows']) > 25) $waText .= "... وإجمالي {$appliedCount} صنفاً محدثاً.";

    $resp = [
        'success' => true,
        'batch_id' => $batchId,
        'batch_no' => $batchNo,
        'applied_count' => $appliedCount,
        'net_val_delta_sdg' => $sim['net_val_delta_sdg'],
        'wa_link' => 'https://wa.me/?text=' . rawurlencode($waText),
        'seal' => $seal
    ];
    agSaveIdempotency($pdo, $activeTid, 'pricing', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 5. INSTANT 1-CLICK ATOMIC ROLLBACK (Pricefx Snapshot Restore)
// ============================================================================
if ($action === 'rollback_batch') {
    $batchId = (int)($jsonBody['batch_id'] ?? 0);
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));
    $actor = trim((string)($jsonBody['actor'] ?? 'مدير التسعير'));

    $check = agVerifyManagerPin($pdo, $activeTid, $pin);
    if (empty($check['valid'])) {
        echo json_encode(['success' => false, 'error' => '🔐 رمز المدير السري (Manager PIN) مطلوب للتراجع عن دفعة التسعير', 'need_pin' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stB = $pdo->prepare("SELECT * FROM pricing_batches WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stB->execute([$batchId, $activeTid]);
    $batch = $stB->fetch(PDO::FETCH_ASSOC);
    if (!$batch) { echo json_encode(['success' => false, 'error' => 'دفعة التسعير غير موجودة'], JSON_UNESCAPED_UNICODE); exit; }
    if ($batch['status'] === 'rolled_back') { echo json_encode(['success' => false, 'error' => 'تم التراجع عن هذه الدفعة مسبقاً'], JSON_UNESCAPED_UNICODE); exit; }

    $snapshot = json_decode((string)$batch['snapshot_json'], true) ?: [];
    $restored = 0; $seal = '';
    agRunAtomic($pdo, function() use ($pdo, $activeTid, $batch, $batchId, $snapshot, $actor, &$restored, &$seal) {
        foreach ($snapshot as $sn) {
            $dbId = (int)($sn['db_id'] ?? 0);
            if ($dbId <= 0) continue;
            $st = $pdo->prepare("SELECT data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
            $st->execute([$dbId, $activeTid]);
            $raw = $st->fetchColumn();
            if (!$raw) continue;
            $d = json_decode((string)$raw, true) ?: [];
            foreach (['sellPrice','sellingPrice','price','wholesalePrice','floorPrice','minSellPrice'] as $k) {
                $ok = 'old_' . $k;
                if (array_key_exists($ok, $sn)) {
                    if ($sn[$ok] === null) unset($d[$k]);
                    else $d[$k] = $sn[$ok];
                }
            }
            $pdo->prepare("UPDATE items SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $dbId, $activeTid]);
            $restored++;
        }
        // Restore USD rate if changed in that batch
        if (abs((float)$batch['new_usd_rate'] - (float)$batch['old_usd_rate']) > 0.01) {
            $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)")
                ->execute(['tenant_' . $activeTid . '_usd_rate', (string)$batch['old_usd_rate']]);
        }
        $seal = agSealEvent($pdo, $activeTid, 'pricing', 'mass_reprice_rollback', 'warn', $actor, "⏪ تراجع ذري فوري عن دفعة التسعير {$batch['batch_no']} — تم إرجاع {$restored} صنفاً لأسعارها السابقة", 0);
        $pdo->prepare("UPDATE pricing_batches SET status = 'rolled_back', rolled_back_at = NOW(), seal_hash = ? WHERE id = ? AND tenant_id = ?")
            ->execute([$seal, $batchId, $activeTid]);
    });

    $resp = ['success' => true, 'batch_no' => $batch['batch_no'], 'restored_count' => $restored, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'pricing', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'error' => 'إجراء غير معروف في محرك التسعير الذكي'], JSON_UNESCAPED_UNICODE);
