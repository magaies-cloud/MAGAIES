<?php
// MAGAIEES ERP 2027 - Unified Atomic Light Manufacturing, BOM Formulas & 1D/2D Material Cutting Optimization Engine (15x1 AI)
// Synthesizes: Katana + MRPeasy + Odoo MRP + Cin7 + Fishbowl + Unleashed + CutList 2D + SmartCut 1D + MaxCut + Optitex + BatchMaster + Craftybase + Prodsmart + InFlow + NetSuite WIP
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

// Zero-Clean Tenant-Isolated Manufacturing Tables (Zero demo rows!)
$stamp = sys_get_temp_dir() . '/magaies_mfg_v1.stamp';
if (!file_exists($stamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS mfg_boms (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            bom_code VARCHAR(60) NOT NULL,
            bom_name VARCHAR(200) NOT NULL,
            mfg_type ENUM('formula_batch','cutting_1d','cutting_2d','assembly') NOT NULL DEFAULT 'formula_batch',
            output_item_db_id INT NOT NULL DEFAULT 0,
            output_item_name VARCHAR(200) NOT NULL,
            output_unit VARCHAR(50) NOT NULL DEFAULT 'قطعة',
            std_output_qty DECIMAL(15,3) NOT NULL DEFAULT 1.000,
            std_yield_pct DECIMAL(6,2) NOT NULL DEFAULT 100.00,
            std_labor_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            std_overhead_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            ingredients_json LONGTEXT NOT NULL,
            notes VARCHAR(255) NULL,
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_mb_t (tenant_id, mfg_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS mfg_work_orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            wo_no VARCHAR(60) NOT NULL,
            bom_id INT NOT NULL DEFAULT 0,
            bom_name VARCHAR(200) NOT NULL,
            mfg_type VARCHAR(30) NOT NULL DEFAULT 'formula_batch',
            output_item_db_id INT NOT NULL DEFAULT 0,
            output_item_name VARCHAR(200) NOT NULL,
            batch_lot_no VARCHAR(80) NOT NULL DEFAULT '',
            expiry_date DATE NULL,
            planned_qty DECIMAL(15,3) NOT NULL DEFAULT 1.000,
            produced_good_qty DECIMAL(15,3) NOT NULL DEFAULT 0.000,
            scrap_qty DECIMAL(15,3) NOT NULL DEFAULT 0.000,
            raw_materials_json LONGTEXT NOT NULL,
            std_raw_cost_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            actual_raw_cost_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            labor_cost_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            overhead_cost_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            byproduct_credit_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            total_mfg_cost_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            unit_cogs_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            variance_pct DECIMAL(8,2) NOT NULL DEFAULT 0.00,
            variance_flagged TINYINT(1) NOT NULL DEFAULT 0,
            status ENUM('completed','reversed') NOT NULL DEFAULT 'completed',
            operator_name VARCHAR(120) NOT NULL DEFAULT 'مشرف التصنيع',
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_mwo_t (tenant_id, status, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS mfg_cut_plans (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            plan_no VARCHAR(60) NOT NULL,
            cut_mode ENUM('1d_bar','2d_sheet') NOT NULL DEFAULT '1d_bar',
            material_name VARCHAR(180) NOT NULL,
            stock_len_cm DECIMAL(10,2) NOT NULL DEFAULT 600.00,
            stock_wid_cm DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            kerf_mm DECIMAL(6,2) NOT NULL DEFAULT 3.00,
            unit_stock_cost_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            bars_needed INT NOT NULL DEFAULT 0,
            utilization_pct DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            waste_pct DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            total_cost_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            plan_layout_json LONGTEXT NOT NULL,
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_mcp_t (tenant_id, cut_mode, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stamp, (string)time());
    } catch (Throwable $e) {}
}

function mfgLoadUsdRate($pdo, $tid) {
    try {
        $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, ?, ?) LIMIT 1");
        $st->execute(['tenant_' . $tid . '_usd_rate', 'tenant_' . $tid . '_exchange_rate', 'usd_rate']);
        $v = (float)$st->fetchColumn();
        return ($v > 1) ? $v : 2500.0;
    } catch (Throwable $e) { return 2500.0; }
}

require_once __DIR__ . '/atomic_worldclass_lib.php';

function mfgLoadItems($pdo, $tid) {
    return awLoadItemsSafe($pdo, (int)$tid);
}

// ============================================================================
// AI 1D LINEAR CUTTING OPTIMIZER (First-Fit Decreasing — Steel, Aluminum, Pipes, Timber)
// ============================================================================
function mfgOptimize1D($stockLenCm, $kerfMm, $cuts, $unitCost) {
    $kerfCm = max(0.0, (float)$kerfMm) / 10.0;
    $pieces = [];
    foreach ($cuts as $c) {
        $len = (float)($c['length_cm'] ?? 0);
        $q = max(1, min(500, (int)($c['qty'] ?? 1)));
        $lbl = trim((string)($c['label'] ?? ($len . 'سم')));
        if ($len <= 0 || $len > $stockLenCm) continue;
        for ($i = 0; $i < $q; $i++) $pieces[] = ['len' => $len, 'label' => $lbl];
    }
    if (empty($pieces)) return ['error' => 'أدخل أطوالاً صالحة أصغر من طول السيخ/العود الخام'];
    usort($pieces, fn($a, $b) => $b['len'] <=> $a['len']); // FFD descending!

    $bars = []; // each bar: ['used'=>float, 'cuts'=>[]]
    foreach ($pieces as $p) {
        $placed = false;
        foreach ($bars as &$bar) {
            $add = $p['len'] + (!empty($bar['cuts']) ? $kerfCm : 0.0);
            if (($bar['used'] + $add) <= ($stockLenCm + 0.001)) {
                $bar['used'] = round($bar['used'] + $add, 2);
                $bar['cuts'][] = $p['len'];
                $placed = true;
                break;
            }
        }
        unset($bar);
        if (!$placed) {
            $bars[] = ['used' => round($p['len'], 2), 'cuts' => [$p['len']]];
        }
    }

    $totalRaw = count($bars) * $stockLenCm;
    $totalUseful = array_sum(array_column($pieces, 'len'));
    $usableOffcuts = [];
    foreach ($bars as $idx => &$bar) {
        $rem = max(0.0, round($stockLenCm - $bar['used'], 2));
        $bar['bar_no'] = $idx + 1;
        $bar['remnant_cm'] = $rem;
        $bar['usable_offcut'] = ($rem >= 30.0);
        if ($rem >= 30.0) $usableOffcuts[] = ['bar_no' => $idx + 1, 'remnant_cm' => $rem];
    }
    unset($bar);

    $utilPct = ($totalRaw > 0) ? round(($totalUseful / $totalRaw) * 100, 1) : 0.0;
    $wastePct = round(100.0 - $utilPct, 1);
    $totCost = round(count($bars) * (float)$unitCost, 2);
    return [
        'mode' => '1d_bar', 'stock_len_cm' => $stockLenCm, 'pieces_count' => count($pieces),
        'bars_needed' => count($bars), 'utilization_pct' => $utilPct, 'waste_pct' => $wastePct,
        'usable_offcuts_count' => count($usableOffcuts), 'usable_offcuts' => $usableOffcuts,
        'total_cost_sdg' => $totCost, 'cost_per_piece_avg' => count($pieces) > 0 ? round($totCost / count($pieces), 2) : 0,
        'layout' => $bars
    ];
}

// ============================================================================
// AI 2D SHEET / FABRIC ROLL CUTTING OPTIMIZER (Guillotine Shelf-Packing + Auto-Rotation)
// ============================================================================
function mfgOptimize2D($sheetL, $sheetW, $kerfMm, $cuts, $unitCost) {
    $kerfCm = max(0.0, (float)$kerfMm) / 10.0;
    $rects = [];
    foreach ($cuts as $c) {
        $l = (float)($c['length_cm'] ?? 0);
        $w = (float)($c['width_cm'] ?? 0);
        $q = max(1, min(300, (int)($c['qty'] ?? 1)));
        if ($l <= 0 || $w <= 0) continue;
        $fitsNormal = ($l <= $sheetL && $w <= $sheetW);
        $fitsRot = ($w <= $sheetL && $l <= $sheetW);
        if (!$fitsNormal && !$fitsRot) continue;
        for ($i = 0; $i < $q; $i++) $rects[] = ['l' => $l, 'w' => $w, 'area' => $l * $w];
    }
    if (empty($rects)) return ['error' => 'أدخل مقاسات قطع صالحة أصغر من أبعاد اللوح/الرول الخام'];
    usort($rects, fn($a, $b) => max($b['l'], $b['w']) <=> max($a['l'], $a['w']));

    // Shelf-packing across sheets
    $sheets = []; // each sheet: ['used_h'=>0, 'shelves'=>[['h'=>0,'used_w'=>0,'rects'=>[]]]]
    foreach ($rects as $r) {
        $placed = false;
        foreach ($sheets as &$sh) {
            foreach ($sh['shelves'] as &$sf) {
                // Try normal then rotated
                foreach ([[$r['l'], $r['w']], [$r['w'], $r['l']]] as [$rw, $rh]) {
                    $addW = $rw + (!empty($sf['rects']) ? $kerfCm : 0.0);
                    if ($rh <= $sf['h'] && ($sf['used_w'] + $addW) <= ($sheetL + 0.001)) {
                        $sf['used_w'] = round($sf['used_w'] + $addW, 2);
                        $sf['rects'][] = "{$rw}×{$rh}";
                        $placed = true;
                        break 3;
                    }
                }
            }
            unset($sf);
            // Try opening a new shelf on this sheet
            foreach ([[$r['l'], $r['w']], [$r['w'], $r['l']]] as [$rw, $rh]) {
                $addH = $rh + (!empty($sh['shelves']) ? $kerfCm : 0.0);
                if ($rw <= $sheetL && ($sh['used_h'] + $addH) <= ($sheetW + 0.001)) {
                    $sh['used_h'] = round($sh['used_h'] + $addH, 2);
                    $sh['shelves'][] = ['h' => $rh, 'used_w' => $rw, 'rects' => ["{$rw}×{$rh}"]];
                    $placed = true;
                    break 2;
                }
            }
        }
        unset($sh);
        if (!$placed) {
            $rw = ($r['l'] <= $sheetL && $r['w'] <= $sheetW) ? $r['l'] : $r['w'];
            $rh = ($r['l'] <= $sheetL && $r['w'] <= $sheetW) ? $r['w'] : $r['l'];
            $sheets[] = ['used_h' => $rh, 'shelves' => [['h' => $rh, 'used_w' => $rw, 'rects' => ["{$rw}×{$rh}"]]]];
        }
    }

    $totalRawArea = count($sheets) * ($sheetL * $sheetW);
    $totalUsefulArea = array_sum(array_column($rects, 'area'));
    $utilPct = ($totalRawArea > 0) ? round(($totalUsefulArea / $totalRawArea) * 100, 1) : 0.0;
    $wastePct = round(100.0 - $utilPct, 1);
    $totCost = round(count($sheets) * (float)$unitCost, 2);
    foreach ($sheets as $i => &$sh) { $sh['sheet_no'] = $i + 1; }
    unset($sh);

    return [
        'mode' => '2d_sheet', 'stock_len_cm' => $sheetL, 'stock_wid_cm' => $sheetW, 'pieces_count' => count($rects),
        'bars_needed' => count($sheets), 'utilization_pct' => $utilPct, 'waste_pct' => $wastePct,
        'total_cost_sdg' => $totCost, 'cost_per_piece_avg' => count($rects) > 0 ? round($totCost / count($rects), 2) : 0,
        'layout' => $sheets
    ];
}

// ============================================================================
// 1. BOOTSTRAP — Full Light Manufacturing, BOMs, Work Orders & Cut Plans Dashboard
// ============================================================================
if ($action === 'bootstrap') {
    $usdRate = mfgLoadUsdRate($pdo, $activeTid);
    $items = mfgLoadItems($pdo, $activeTid);
    $itemsById = [];
    foreach ($items as $it) $itemsById[$it['db_id']] = $it;

    $stB = $pdo->prepare("SELECT * FROM mfg_boms WHERE tenant_id = ? ORDER BY id DESC LIMIT 60");
    $stB->execute([$activeTid]);
    $boms = [];
    while ($b = $stB->fetch(PDO::FETCH_ASSOC)) {
        $ings = json_decode((string)$b['ingredients_json'], true) ?: [];
        $estRaw = 0.0; $canProduce = true;
        foreach ($ings as &$ig) {
            $dbId = (int)($ig['item_db_id'] ?? 0);
            $liveCost = isset($itemsById[$dbId]) ? (float)$itemsById[$dbId]['cost'] : (float)($ig['unit_cost'] ?? 0);
            $liveStock = isset($itemsById[$dbId]) ? (float)$itemsById[$dbId]['stock'] : 0.0;
            $ig['live_cost'] = $liveCost;
            $ig['live_stock'] = $liveStock;
            if ($dbId > 0 && $liveStock < (float)$ig['std_qty']) $canProduce = false;
            $estRaw += ((float)$ig['std_qty'] * $liveCost);
        }
        unset($ig);
        $totEst = round($estRaw + (float)$b['std_labor_sdg'] + (float)$b['std_overhead_sdg'], 2);
        $b['ingredients'] = $ings;
        $b['est_raw_cost_sdg'] = round($estRaw, 2);
        $b['est_unit_cogs_sdg'] = round($totEst / max(0.001, (float)$b['std_output_qty']), 2);
        $b['stock_ready'] = $canProduce;
        $boms[] = $b;
    }

    $stW = $pdo->prepare("SELECT * FROM mfg_work_orders WHERE tenant_id = ? ORDER BY id DESC LIMIT 50");
    $stW->execute([$activeTid]);
    $wos = $stW->fetchAll(PDO::FETCH_ASSOC);

    $stC = $pdo->prepare("SELECT * FROM mfg_cut_plans WHERE tenant_id = ? ORDER BY id DESC LIMIT 30");
    $stC->execute([$activeTid]);
    $cutPlans = $stC->fetchAll(PDO::FETCH_ASSOC);

    $totMfgVal = 0.0; $varAlerts = 0; $totGood = 0.0; $totScrap = 0.0;
    foreach ($wos as $w) {
        if ($w['status'] !== 'completed') continue;
        $totMfgVal += (float)$w['total_mfg_cost_sdg'];
        if (!empty($w['variance_flagged'])) $varAlerts++;
        $totGood += (float)$w['produced_good_qty'];
        $totScrap += (float)$w['scrap_qty'];
    }

    $alerts = [];
    try {
        $stG = $pdo->prepare("SELECT event_type, severity, actor_name, amount_sdg, details, seal_hash, created_at FROM magaies_atomic_gov_chain WHERE tenant_id = ? AND module_name = 'mfg' ORDER BY id DESC LIMIT 20");
        $stG->execute([$activeTid]);
        $alerts = $stG->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}

    echo json_encode([
        'success' => true,
        'usd_rate' => $usdRate,
        'kpis' => [
            'boms_count' => count($boms),
            'completed_wos' => count(array_filter($wos, fn($x) => $x['status'] === 'completed')),
            'total_mfg_cost_sdg' => round($totMfgVal, 2),
            'variance_alerts' => $varAlerts,
            'scrap_rate_pct' => ($totGood + $totScrap > 0) ? round(($totScrap / ($totGood + $totScrap)) * 100, 1) : 0.0,
            'cut_plans_count' => count($cutPlans)
        ],
        'items' => $items,
        'boms' => $boms,
        'work_orders' => $wos,
        'cut_plans' => $cutPlans,
        'gov_alerts' => $alerts
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 2. 1D / 2D AI CUTTING OPTIMIZER (SmartCut 1D + CutList 2D + Save Plan)
// ============================================================================
if ($action === 'optimize_cut') {
    $mode = (($jsonBody['cut_mode'] ?? '1d_bar') === '2d_sheet') ? '2d_sheet' : '1d_bar';
    $matName = trim((string)($jsonBody['material_name'] ?? ($mode === '1d_bar' ? 'سيخ / ألمنيوم' : 'لوح خشب / قماش')));
    $len = max(10.0, (float)($jsonBody['stock_len_cm'] ?? ($mode === '1d_bar' ? 600 : 244)));
    $wid = max(0.0, (float)($jsonBody['stock_wid_cm'] ?? ($mode === '2d_sheet' ? 122 : 0)));
    $kerf = max(0.0, (float)($jsonBody['kerf_mm'] ?? 3.0));
    $unitCost = max(0.0, (float)($jsonBody['unit_stock_cost_sdg'] ?? 0));
    $cuts = is_array($jsonBody['cuts'] ?? null) ? $jsonBody['cuts'] : [];
    $save = !empty($jsonBody['save_plan']);

    $res = ($mode === '2d_sheet') ? mfgOptimize2D($len, max(10.0, $wid), $kerf, $cuts, $unitCost) : mfgOptimize1D($len, $kerf, $cuts, $unitCost);
    if (!empty($res['error'])) { echo json_encode(['success' => false, 'error' => $res['error']], JSON_UNESCAPED_UNICODE); exit; }

    $planId = 0; $planNo = '';
    if ($save) {
        $planNo = 'CUT-' . date('ymd-His');
        $seal = agSealEvent($pdo, $activeTid, 'mfg', 'cut_plan_optimized', 'info', 'فني التقطيع', "خطة قص {$planNo} ({$mode} / {$matName}): {$res['bars_needed']} عود/لوح | استغلال {$res['utilization_pct']}% | هالك {$res['waste_pct']}%", $res['total_cost_sdg']);
        $pdo->prepare("INSERT INTO mfg_cut_plans (tenant_id, plan_no, cut_mode, material_name, stock_len_cm, stock_wid_cm, kerf_mm, unit_stock_cost_sdg, bars_needed, utilization_pct, waste_pct, total_cost_sdg, plan_layout_json, seal_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$activeTid, $planNo, $mode, $matName, $len, $wid, $kerf, $unitCost, $res['bars_needed'], $res['utilization_pct'], $res['waste_pct'], $res['total_cost_sdg'], json_encode($res['layout'], JSON_UNESCAPED_UNICODE), $seal]);
        $planId = (int)$pdo->lastInsertId();
    }
    echo json_encode(['success' => true, 'plan_id' => $planId, 'plan_no' => $planNo, 'result' => $res], JSON_UNESCAPED_UNICODE);
    exit;
}

// Idempotency guard
$txUuid = trim((string)($jsonBody['tx_uuid'] ?? ''));
if ($method === 'POST' && $txUuid !== '') {
    $cached = agCheckIdempotency($pdo, $activeTid, 'mfg', $txUuid);
    if ($cached) { echo json_encode($cached, JSON_UNESCAPED_UNICODE); exit; }
}

// ============================================================================
// 3. CREATE BOM / FORMULA / RECIPE (Odoo + BatchMaster + MRPeasy)
// ============================================================================
if ($action === 'create_bom') {
    $name = trim((string)($jsonBody['bom_name'] ?? ''));
    $outId = (int)($jsonBody['output_item_db_id'] ?? 0);
    $outName = trim((string)($jsonBody['output_item_name'] ?? $name));
    $rawIngs = is_array($jsonBody['ingredients'] ?? null) ? $jsonBody['ingredients'] : [];
    if ($name === '' || empty($rawIngs)) { echo json_encode(['success' => false, 'error' => 'أدخل اسم الوصفة/الخلطة وخامة واحدة على الأقل'], JSON_UNESCAPED_UNICODE); exit; }

    $mtype = in_array((string)($jsonBody['mfg_type'] ?? 'formula_batch'), ['formula_batch','cutting_1d','cutting_2d','assembly'], true) ? (string)$jsonBody['mfg_type'] : 'formula_batch';
    $outUnit = trim((string)($jsonBody['output_unit'] ?? 'قطعة')) ?: 'قطعة';
    $outQty = max(0.001, (float)($jsonBody['std_output_qty'] ?? 1));
    $yield = max(10.0, min(100.0, (float)($jsonBody['std_yield_pct'] ?? 100)));
    $labor = max(0.0, (float)($jsonBody['std_labor_sdg'] ?? 0));
    $over = max(0.0, (float)($jsonBody['std_overhead_sdg'] ?? 0));
    $notes = trim((string)($jsonBody['notes'] ?? ''));

    $cleanIngs = [];
    foreach ($rawIngs as $ig) {
        $q = (float)($ig['std_qty'] ?? $ig['qty'] ?? 0);
        $inm = trim((string)($ig['item_name'] ?? ''));
        if ($q <= 0 || $inm === '') continue;
        $cleanIngs[] = ['item_db_id' => (int)($ig['item_db_id'] ?? 0), 'item_name' => $inm, 'std_qty' => round($q, 4), 'unit' => (string)($ig['unit'] ?? 'وحدة'), 'unit_cost' => round((float)($ig['unit_cost'] ?? 0), 2)];
    }
    if (empty($cleanIngs)) { echo json_encode(['success' => false, 'error' => 'أضف خامة صالحة بكمية أكبر من الصفر'], JSON_UNESCAPED_UNICODE); exit; }

    $code = 'BOM-' . date('ymd-His');
    $seal = agSealEvent($pdo, $activeTid, 'mfg', 'bom_created', 'info', 'مهندس الإنتاج', "اعتماد وصفة تصنيع {$code} ({$name}) لإنتاج {$outQty} {$outUnit} من " . count($cleanIngs) . " خامات", 0);
    $pdo->prepare("INSERT INTO mfg_boms (tenant_id, bom_code, bom_name, mfg_type, output_item_db_id, output_item_name, output_unit, std_output_qty, std_yield_pct, std_labor_sdg, std_overhead_sdg, ingredients_json, notes, seal_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$activeTid, $code, $name, $mtype, $outId, $outName, $outUnit, $outQty, $yield, $labor, $over, json_encode($cleanIngs, JSON_UNESCAPED_UNICODE), $notes ?: null, $seal]);
    $bid = (int)$pdo->lastInsertId();
    $resp = ['success' => true, 'bom_id' => $bid, 'bom_code' => $code, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'mfg', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 4. EXECUTE WORK ORDER ATOMICALLY (ACID Raw Deduct + Finished COGS Add + Variance/Theft Guard >+10% PIN)
// ============================================================================
if ($action === 'execute_work_order') {
    $bomId = (int)($jsonBody['bom_id'] ?? 0);
    $batches = max(0.01, (float)($jsonBody['batches_count'] ?? 1));
    $stB = $pdo->prepare("SELECT * FROM mfg_boms WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stB->execute([$bomId, $activeTid]);
    $bom = $stB->fetch(PDO::FETCH_ASSOC);
    if (!$bom) { echo json_encode(['success' => false, 'error' => 'وصفة التصنيع (BOM) غير موجودة'], JSON_UNESCAPED_UNICODE); exit; }

    $ings = json_decode((string)$bom['ingredients_json'], true) ?: [];
    $actualOverrides = is_array($jsonBody['actual_qtys'] ?? null) ? $jsonBody['actual_qtys'] : []; // map index or db_id => actual qty
    $plannedQty = round((float)$bom['std_output_qty'] * $batches, 3);
    $goodQty = isset($jsonBody['produced_good_qty']) && is_numeric($jsonBody['produced_good_qty']) ? (float)$jsonBody['produced_good_qty'] : $plannedQty;
    $scrapQty = max(0.0, (float)($jsonBody['scrap_qty'] ?? 0));
    if ($goodQty <= 0) { echo json_encode(['success' => false, 'error' => 'يجب أن تكون الكمية السليمة المنتجة أكبر من الصفر'], JSON_UNESCAPED_UNICODE); exit; }

    $laborCost = isset($jsonBody['labor_cost_sdg']) && is_numeric($jsonBody['labor_cost_sdg']) ? max(0.0, (float)$jsonBody['labor_cost_sdg']) : round((float)$bom['std_labor_sdg'] * $batches, 2);
    $overCost = isset($jsonBody['overhead_cost_sdg']) && is_numeric($jsonBody['overhead_cost_sdg']) ? max(0.0, (float)$jsonBody['overhead_cost_sdg']) : round((float)$bom['std_overhead_sdg'] * $batches, 2);
    $byCredit = max(0.0, (float)($jsonBody['byproduct_credit_sdg'] ?? 0));
    $lotNo = trim((string)($jsonBody['batch_lot_no'] ?? '')) ?: ('LOT-' . date('ymd-Hi'));
    $expDate = trim((string)($jsonBody['expiry_date'] ?? '')) ?: null;
    $operator = trim((string)($jsonBody['operator_name'] ?? 'مشرف التصنيع'));
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));

    // Pre-check raw materials availability & Unleashed Standard vs Actual Variance!
    $stdRawCost = 0.0; $actRawCost = 0.0; $rawPlan = []; $shortages = [];
    foreach ($ings as $idx => $ig) {
        $dbId = (int)($ig['item_db_id'] ?? 0);
        $stdQ = round((float)$ig['std_qty'] * $batches, 4);
        $actQ = isset($actualOverrides[$idx]) && is_numeric($actualOverrides[$idx]) ? max(0.0, (float)$actualOverrides[$idx]) : (isset($actualOverrides[(string)$dbId]) && is_numeric($actualOverrides[(string)$dbId]) ? max(0.0, (float)$actualOverrides[(string)$dbId]) : $stdQ);
        $unitCost = (float)($ig['unit_cost'] ?? 0);
        if ($dbId > 0) {
            $stI = $pdo->prepare("SELECT data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1");
            $stI->execute([$dbId, $activeTid]);
            $raw = $stI->fetchColumn();
            if ($raw) {
                $d = json_decode((string)$raw, true) ?: [];
                $curQ = isset($d['quantity']) && is_numeric($d['quantity']) ? (float)$d['quantity'] : (float)($d['stock'][0]['qty'] ?? $d['stock'][0]['quantity'] ?? 0);
                $liveCost = (float)($d['avgCost'] ?? $d['costPrice'] ?? $d['buyPrice'] ?? $unitCost);
                if ($liveCost > 0) $unitCost = $liveCost;
                if ($curQ + 0.0001 < $actQ) $shortages[] = "{$ig['item_name']} (المتاح {$curQ} والمطلوب {$actQ})";
            }
        }
        $stdRawCost += ($stdQ * $unitCost);
        $actRawCost += ($actQ * $unitCost);
        $rawPlan[] = ['item_db_id' => $dbId, 'item_name' => $ig['item_name'], 'std_qty' => $stdQ, 'actual_qty' => $actQ, 'unit_cost' => round($unitCost, 2)];
    }

    // PREVENTIVE SHIELD 1 (Katana Negative Stock Block): Never manufacture with missing raw materials!
    if (!empty($shortages)) {
        echo json_encode(['success' => false, 'blocked' => true, 'reason' => 'insufficient_raw_stock', 'error' => '🛑 حظر التصنيع بالسالب (Katana): نقص خامات في «مخزني»: ' . implode('، ', $shortages)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // PREVENTIVE SHIELD 2 (Unleashed Raw-Material Theft / Excess Waste Guard > +10%): Requires Manager PIN!
    $varPct = ($stdRawCost > 0) ? round((($actRawCost - $stdRawCost) / $stdRawCost) * 100, 1) : 0.0;
    $varFlagged = ($varPct > 10.0) ? 1 : 0;
    if ($varFlagged) {
        $check = ($pin !== '') ? agVerifyManagerPin($pdo, $activeTid, $pin) : ['valid' => false];
        if (empty($check['valid'])) {
            $seal = agSealEvent($pdo, $activeTid, 'mfg', 'raw_material_waste_blocked', 'critical', $operator, "🛑 رادار هدر/سرقة خامات (Unleashed): أمر تصنيع ({$bom['bom_name']}) يستهلك خامات أكثر من الوصفة المعيارية بنسبة +{$varPct}%!", $actRawCost);
            echo json_encode(['success' => false, 'blocked' => true, 'need_pin' => true, 'reason' => 'raw_variance_exceeded', 'variance_pct' => $varPct, 'error' => "🛑 حظر وقائي (كاشف هدر الخامات): الاستهلاك الفعلي يزيد عن الوصفة المعيارية بـ +{$varPct}%! يلزم رمز المدير السري (Manager PIN).", 'seal' => $seal], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // True Manufacturing Unit COGS (MRPeasy + NetSuite WIP)
    $totCost = max(0.0, round($actRawCost + $laborCost + $overCost - $byCredit, 2));
    $unitCogs = round($totCost / max(0.001, $goodQty), 2);
    $woNo = 'WO-' . date('ymd-His');
    $woId = 0; $seal = '';

    agRunAtomic($pdo, function() use ($pdo, $activeTid, $woNo, $bomId, $bom, $lotNo, $expDate, $plannedQty, $goodQty, $scrapQty, $rawPlan, $stdRawCost, $actRawCost, $laborCost, $overCost, $byCredit, $totCost, $unitCogs, $varPct, $varFlagged, $operator, &$woId, &$seal) {
        // 1. Deduct raw materials atomically FOR UPDATE
        foreach ($rawPlan as $rp) {
            if ($rp['item_db_id'] <= 0 || $rp['actual_qty'] <= 0) continue;
            $stI = $pdo->prepare("SELECT data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
            $stI->execute([$rp['item_db_id'], $activeTid]);
            $raw = $stI->fetchColumn();
            if (!$raw) continue;
            $d = json_decode((string)$raw, true) ?: [];
            $oldQ = isset($d['quantity']) && is_numeric($d['quantity']) ? (float)$d['quantity'] : (float)($d['stock'][0]['qty'] ?? $d['stock'][0]['quantity'] ?? 0);
            $newQ = round($oldQ - $rp['actual_qty'], 3);
            if ($newQ < -0.0001) throw new RuntimeException("رصيد الخامة ({$rp['item_name']}) غير كافٍ لحظة التنفيذ");
            $d['quantity'] = $newQ;
            if (!empty($d['stock']) && is_array($d['stock']) && isset($d['stock'][0])) {
                $k = isset($d['stock'][0]['qty']) ? 'qty' : 'quantity';
                $d['stock'][0][$k] = $newQ;
            }
            $pdo->prepare("UPDATE items SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $rp['item_db_id'], $activeTid]);
        }

        // 2. Add produced finished goods to items with weighted avgCost + Batch/FEFO
        $outDbId = (int)$bom['output_item_db_id'];
        if ($outDbId > 0) {
            $stO = $pdo->prepare("SELECT data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
            $stO->execute([$outDbId, $activeTid]);
            $rawO = $stO->fetchColumn();
            if ($rawO) {
                $d = json_decode((string)$rawO, true) ?: [];
                $oldQ = isset($d['quantity']) && is_numeric($d['quantity']) ? (float)$d['quantity'] : (float)($d['stock'][0]['qty'] ?? $d['stock'][0]['quantity'] ?? 0);
                $oldC = (float)($d['avgCost'] ?? $d['costPrice'] ?? 0);
                $newQ = round($oldQ + $goodQty, 3);
                $newAvg = ($newQ > 0) ? round((($oldQ * $oldC) + ($goodQty * $unitCogs)) / $newQ, 2) : $unitCogs;
                $d['quantity'] = $newQ;
                if (!empty($d['stock']) && is_array($d['stock']) && isset($d['stock'][0])) {
                    $k = isset($d['stock'][0]['qty']) ? 'qty' : 'quantity';
                    $d['stock'][0][$k] = $newQ;
                }
                $d['avgCost'] = $newAvg;
                $d['costPrice'] = $newAvg;
                $d['lastBatchLot'] = $lotNo;
                if ($expDate) $d['expiryDate'] = $expDate;
                $pdo->prepare("UPDATE items SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $outDbId, $activeTid]);
            }
        }

        $sev = $varFlagged ? 'warn' : 'info';
        $det = "إتمام أمر تصنيع {$woNo} ({$bom['bom_name']}): إنتاج {$goodQty} قطعة بتكلفة وحدة " . number_format($unitCogs, 2) . " ج.س | تشغيلة {$lotNo}" . ($varFlagged ? " (هدر +{$varPct}% معتمد بـ PIN)" : '');
        $seal = agSealEvent($pdo, $activeTid, 'mfg', $varFlagged ? 'work_order_waste_override' : 'work_order_completed', $sev, $operator, $det, $totCost);

        $pdo->prepare("INSERT INTO mfg_work_orders (tenant_id, wo_no, bom_id, bom_name, mfg_type, output_item_db_id, output_item_name, batch_lot_no, expiry_date, planned_qty, produced_good_qty, scrap_qty, raw_materials_json, std_raw_cost_sdg, actual_raw_cost_sdg, labor_cost_sdg, overhead_cost_sdg, byproduct_credit_sdg, total_mfg_cost_sdg, unit_cogs_sdg, variance_pct, variance_flagged, operator_name, seal_hash)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$activeTid, $woNo, $bomId, $bom['bom_name'], $bom['mfg_type'], $outDbId, $bom['output_item_name'], $lotNo, $expDate, $plannedQty, $goodQty, $scrapQty, json_encode($rawPlan, JSON_UNESCAPED_UNICODE), round($stdRawCost, 2), round($actRawCost, 2), $laborCost, $overCost, $byCredit, $totCost, $unitCogs, $varPct, $varFlagged, $operator, $seal]);
        $woId = (int)$pdo->lastInsertId();

        // 3. Strict Double-Entry Manufacturing WIP Journal Posting (Debit == Credit, 0.00 diff!)
        if ($totCost > 0 || $actRawCost > 0) {
            $jvEntries = [];
            if ($totCost > 0) $jvEntries[] = ['accountId' => 'asset-finished-goods', 'accountName' => 'مخزون الإنتاج التام — مصنعي', 'debit' => $totCost, 'credit' => 0, 'description' => "إنتاج تام {$woNo} ({$bom['output_item_name']}) تشغيلة {$lotNo}"];
            if ($byCredit > 0) $jvEntries[] = ['accountId' => 'asset-byproduct', 'accountName' => 'مخزون المخلفات القابلة للبيع', 'debit' => $byCredit, 'credit' => 0, 'description' => "وفر مخلفات {$woNo}"];
            if ($actRawCost > 0) $jvEntries[] = ['accountId' => 'asset-raw-materials', 'accountName' => 'مخزون المواد الخام — مصنعي', 'debit' => 0, 'credit' => round($actRawCost, 2), 'description' => "صرف خامات {$woNo}"];
            if ($laborCost > 0) $jvEntries[] = ['accountId' => 'exp-mfg-labor', 'accountName' => 'عمالة التصنيع المباشرة (محمّلة)', 'debit' => 0, 'credit' => $laborCost, 'description' => "تحميل عمالة {$woNo}"];
            if ($overCost > 0) $jvEntries[] = ['accountId' => 'exp-mfg-overhead', 'accountName' => 'مصاريف التشغيل والورشة (محمّلة)', 'debit' => 0, 'credit' => $overCost, 'description' => "تحميل كهرباء/ورشة {$woNo}"];
            if (!empty($jvEntries)) {
                awPostBalancedJv($pdo, $activeTid, 'JV-MFG-' . $woNo, 'atomic_mfg_wip_2027', $jvEntries, "قيد تحويل تصنيع ذري {$woNo} ({$bom['bom_name']})", mfgLoadUsdRate($pdo, $activeTid));
            }
        }
    });

    $resp = ['success' => true, 'wo_id' => $woId, 'wo_no' => $woNo, 'jv_no' => ($totCost > 0 || $actRawCost > 0) ? ('JV-MFG-' . $woNo) : null, 'batch_lot_no' => $lotNo, 'total_mfg_cost_sdg' => $totCost, 'unit_cogs_sdg' => $unitCogs, 'variance_pct' => $varPct, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'mfg', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 5. ATOMIC WORK ORDER REVERSAL / DISASSEMBLY (Cin7 + Manager PIN + Balanced Reversal JV)
// ============================================================================
if ($action === 'reverse_work_order') {
    $woId = (int)($jsonBody['wo_id'] ?? 0);
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));
    $check = agVerifyManagerPin($pdo, $activeTid, $pin);
    if (empty($check['valid'])) {
        echo json_encode(['success' => false, 'need_pin' => true, 'error' => '🔐 يلزم رمز المدير السري (Manager PIN) لعكس/تفكيك أمر التصنيع!'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $st = $pdo->prepare("SELECT * FROM mfg_work_orders WHERE id = ? AND tenant_id = ? LIMIT 1");
    $st->execute([$woId, $activeTid]);
    $wo = $st->fetch(PDO::FETCH_ASSOC);
    if (!$wo || $wo['status'] === 'reversed') { echo json_encode(['success' => false, 'error' => 'أمر التصنيع غير موجود أو تم عكسه مسبقاً'], JSON_UNESCAPED_UNICODE); exit; }

    $rawPlan = json_decode((string)$wo['raw_materials_json'], true) ?: [];
    $seal = '';
    agRunAtomic($pdo, function() use ($pdo, $activeTid, $woId, $wo, $rawPlan, &$seal) {
        foreach ($rawPlan as $rp) {
            if ((int)$rp['item_db_id'] <= 0) continue;
            $stI = $pdo->prepare("SELECT data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
            $stI->execute([$rp['item_db_id'], $activeTid]);
            if ($raw = $stI->fetchColumn()) {
                $d = json_decode((string)$raw, true) ?: [];
                $oldQ = isset($d['quantity']) && is_numeric($d['quantity']) ? (float)$d['quantity'] : (float)($d['stock'][0]['qty'] ?? $d['stock'][0]['quantity'] ?? 0);
                $newQ = round($oldQ + (float)$rp['actual_qty'], 3);
                $d['quantity'] = $newQ;
                if (!empty($d['stock']) && is_array($d['stock']) && isset($d['stock'][0])) { $k = isset($d['stock'][0]['qty']) ? 'qty' : 'quantity'; $d['stock'][0][$k] = $newQ; }
                $pdo->prepare("UPDATE items SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $rp['item_db_id'], $activeTid]);
            }
        }
        if ((int)$wo['output_item_db_id'] > 0) {
            $stO = $pdo->prepare("SELECT data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
            $stO->execute([$wo['output_item_db_id'], $activeTid]);
            if ($rawO = $stO->fetchColumn()) {
                $d = json_decode((string)$rawO, true) ?: [];
                $oldQ = isset($d['quantity']) && is_numeric($d['quantity']) ? (float)$d['quantity'] : (float)($d['stock'][0]['qty'] ?? $d['stock'][0]['quantity'] ?? 0);
                $newQ = max(0.0, round($oldQ - (float)$wo['produced_good_qty'], 3));
                $d['quantity'] = $newQ;
                if (!empty($d['stock']) && is_array($d['stock']) && isset($d['stock'][0])) { $k = isset($d['stock'][0]['qty']) ? 'qty' : 'quantity'; $d['stock'][0][$k] = $newQ; }
                $pdo->prepare("UPDATE items SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $wo['output_item_db_id'], $activeTid]);
            }
        }
        $totCost = round((float)$wo['total_mfg_cost_sdg'], 2);
        $actRaw = round((float)$wo['actual_raw_cost_sdg'], 2);
        $labC = round((float)$wo['labor_cost_sdg'], 2);
        $ovhC = round((float)$wo['overhead_cost_sdg'], 2);
        $byC = round((float)$wo['byproduct_credit_sdg'], 2);
        if ($totCost > 0 || $actRaw > 0) {
            $revEntries = [];
            if ($actRaw > 0) $revEntries[] = ['accountId' => 'asset-raw-materials', 'accountName' => 'استرداد خامات — عكس تصنيع', 'debit' => $actRaw, 'credit' => 0];
            if ($labC > 0) $revEntries[] = ['accountId' => 'exp-mfg-labor', 'accountName' => 'عكس عمالة تصنيع', 'debit' => $labC, 'credit' => 0];
            if ($ovhC > 0) $revEntries[] = ['accountId' => 'exp-mfg-overhead', 'accountName' => 'عكس مصاريف ورشة', 'debit' => $ovhC, 'credit' => 0];
            if ($totCost > 0) $revEntries[] = ['accountId' => 'asset-finished-goods', 'accountName' => 'عكس إنتاج تام', 'debit' => 0, 'credit' => $totCost];
            if ($byC > 0) $revEntries[] = ['accountId' => 'asset-byproduct', 'accountName' => 'عكس مخلفات', 'debit' => 0, 'credit' => $byC];
            if (!empty($revEntries)) {
                awPostBalancedJv($pdo, $activeTid, 'JV-MFG-REV-' . $wo['wo_no'], 'atomic_mfg_rev_2027', $revEntries, "قيد عكسي لتفكيك أمر التصنيع {$wo['wo_no']}", mfgLoadUsdRate($pdo, $activeTid));
            }
        }
        $seal = agSealEvent($pdo, $activeTid, 'mfg', 'work_order_reversed', 'warn', 'المدير التنفيذي', "⏪ عكس/تفكيك أمر التصنيع {$wo['wo_no']} ({$wo['bom_name']}) واستعادة الخامات للمخزن", $totCost);
        $pdo->prepare("UPDATE mfg_work_orders SET status = 'reversed', seal_hash = ? WHERE id = ? AND tenant_id = ?")->execute([$seal, $woId, $activeTid]);
    });

    $resp = ['success' => true, 'wo_no' => $wo['wo_no'], 'reversal_jv_no' => 'JV-MFG-REV-' . $wo['wo_no'], 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'mfg', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 6. WORLD-CLASS MRP SIMULATOR ("هل المواد تكفي لإنتاج X وحدة؟") + AUTO-RFQ FOR SHORTAGES
// ============================================================================
if ($action === 'mrp_simulate') {
    $bomId = (int)($jsonBody['bom_id'] ?? $_GET['bom_id'] ?? 0);
    $targetUnits = max(0.01, (float)($jsonBody['target_units'] ?? $_GET['target_units'] ?? 1));
    $stB = $pdo->prepare("SELECT * FROM mfg_boms WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stB->execute([$bomId, $activeTid]);
    $bom = $stB->fetch(PDO::FETCH_ASSOC);
    if (!$bom) { echo json_encode(['success' => false, 'error' => 'الوصفة غير موجودة'], JSON_UNESCAPED_UNICODE); exit; }

    $stdOut = max(0.001, (float)$bom['std_output_qty']);
    $factor = $targetUnits / $stdOut;
    $items = mfgLoadItems($pdo, $activeTid);
    $byId = []; foreach ($items as $it) $byId[$it['db_id']] = $it;
    $ings = json_decode((string)$bom['ingredients_json'], true) ?: [];

    $maxUnits = PHP_FLOAT_MAX;
    $lines = []; $shortages = []; $estShortCost = 0.0; $estTotalCost = 0.0;
    foreach ($ings as $ig) {
        $dbId = (int)($ig['item_db_id'] ?? 0);
        $perStd = (float)($ig['std_qty'] ?? 0);
        $req = round($perStd * $factor, 3);
        $avail = isset($byId[$dbId]) ? (float)$byId[$dbId]['stock'] : 0.0;
        $uCost = isset($byId[$dbId]) && $byId[$dbId]['cost'] > 0 ? (float)$byId[$dbId]['cost'] : (float)($ig['unit_cost'] ?? 0);
        $short = max(0.0, round($req - $avail, 3));
        if ($perStd > 0) $maxUnits = min($maxUnits, floor(($avail / $perStd) * $stdOut * 100) / 100);
        $estTotalCost += ($req * $uCost);
        $estShortCost += ($short * $uCost);
        $row = ['item_db_id' => $dbId, 'item_name' => $ig['item_name'], 'unit' => $ig['unit'] ?? 'وحدة', 'required_qty' => $req, 'available_qty' => $avail, 'shortage_qty' => $short, 'unit_cost' => round($uCost, 2), 'shortage_cost' => round($short * $uCost, 2)];
        $lines[] = $row;
        if ($short > 0) $shortages[] = $row;
    }
    if ($maxUnits === PHP_FLOAT_MAX) $maxUnits = 0.0;
    $estTotalCost += ((float)$bom['std_labor_sdg'] + (float)$bom['std_overhead_sdg']) * $factor;

    echo json_encode([
        'success' => true, 'bom_id' => $bomId, 'bom_name' => $bom['bom_name'],
        'target_units' => $targetUnits, 'can_produce_now' => empty($shortages),
        'max_producible_units' => round($maxUnits, 2),
        'est_total_cost_sdg' => round($estTotalCost, 2),
        'est_unit_cost_sdg' => round($estTotalCost / $targetUnits, 2),
        'est_shortage_purchase_cost' => round($estShortCost, 2),
        'ingredients' => $lines, 'shortages' => $shortages
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'mrp_create_rfq') {
    $bomId = (int)($jsonBody['bom_id'] ?? 0);
    $shortages = is_array($jsonBody['shortages'] ?? null) ? $jsonBody['shortages'] : [];
    if (empty($shortages)) { echo json_encode(['success' => false, 'error' => 'لا توجد نواقص لإنشاء طلب شراء'], JSON_UNESCAPED_UNICODE); exit; }
    $pdo->exec("CREATE TABLE IF NOT EXISTS procurement_rfqs (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, rfq_no VARCHAR(50) NOT NULL, title VARCHAR(200) NOT NULL, items_json LONGTEXT NOT NULL, status VARCHAR(30) DEFAULT 'open', created_by VARCHAR(100) DEFAULT 'محرك MRP', seal_hash VARCHAR(32) NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX idx_pr_t (tenant_id, status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $rfqNo = 'RFQ-MRP-' . date('ymd-His');
    $title = trim((string)($jsonBody['title'] ?? ("توريد نواقص تصنيع BOM #{$bomId}")));
    $totEst = 0.0;
    foreach ($shortages as $s) $totEst += (float)($s['shortage_cost'] ?? ((float)($s['shortage_qty'] ?? 0) * (float)($s['unit_cost'] ?? 0)));
    $seal = agSealEvent($pdo, $activeTid, 'mfg', 'mrp_auto_rfq', 'info', 'محرك MRP الذكي', "إنشاء طلب عرض أسعار تلقائي {$rfqNo} لنواقص تصنيع ({$title}) بـ " . count($shortages) . " صنف", $totEst);
    $pdo->prepare("INSERT INTO procurement_rfqs (tenant_id, rfq_no, title, items_json, status, created_by, seal_hash) VALUES (?, ?, ?, ?, 'open', 'محرك MRP', ?)")
        ->execute([$activeTid, $rfqNo, $title, json_encode($shortages, JSON_UNESCAPED_UNICODE), $seal]);
    echo json_encode(['success' => true, 'rfq_id' => (int)$pdo->lastInsertId(), 'rfq_no' => $rfqNo, 'est_cost' => round($totEst, 2), 'seal' => $seal], JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 7. BATCH / LOT TRACEABILITY & RECALL VAULT (Katana + BatchMaster)
// ============================================================================
if ($action === 'trace_lot') {
    $lot = trim((string)($_GET['lot'] ?? $jsonBody['lot'] ?? ''));
    if ($lot === '') { echo json_encode(['success' => false, 'error' => 'أدخل رقم التشغيلة (Batch/Lot) للبحث'], JSON_UNESCAPED_UNICODE); exit; }
    $st = $pdo->prepare("SELECT * FROM mfg_work_orders WHERE tenant_id = ? AND batch_lot_no LIKE ? ORDER BY id DESC LIMIT 20");
    $st->execute([$activeTid, '%' . $lot . '%']);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) $r['raw_materials'] = json_decode((string)$r['raw_materials_json'], true) ?: [];
    unset($r);
    echo json_encode(['success' => true, 'lot_query' => $lot, 'count' => count($rows), 'batches' => $rows], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'error' => 'إجراء غير معروف في محرك مصنعي'], JSON_UNESCAPED_UNICODE);
