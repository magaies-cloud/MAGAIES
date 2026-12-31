<?php
// MAGAIEES ERP 2027 - Unified Atomic Projects & Small Contracting Costing, BOQ, Subcontractors & AI EAC Engine (10x1 AI)
// Synthesizes: Procore + Buildertrend + CoConstruct + Houzz Pro + Knowify + JobTread + Sage 100 + Jobber + Autodesk EAC + Odoo Auto-Labor Link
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

// Zero-Clean Tenant-Isolated Projects Tables (5 ACID Tables — Zero demo seeds!)
$stamp = sys_get_temp_dir() . '/magaies_projects_v1.stamp';
if (!file_exists($stamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS proj_projects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            proj_code VARCHAR(60) NOT NULL,
            project_name VARCHAR(180) NOT NULL,
            owner_name VARCHAR(160) NOT NULL DEFAULT '',
            owner_phone VARCHAR(40) NOT NULL DEFAULT '',
            project_type ENUM('building','workshop_job','renovation','infrastructure') NOT NULL DEFAULT 'building',
            contract_value_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            change_orders_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            estimated_cost_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            completion_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            usd_rate DECIMAL(15,4) NOT NULL DEFAULT 2500.0000,
            start_date DATE NULL,
            target_end_date DATE NULL,
            status ENUM('active','handover','closed_locked') NOT NULL DEFAULT 'active',
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            closed_at DATETIME NULL,
            INDEX idx_pp_t (tenant_id, status, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS proj_expenses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            project_id INT NOT NULL,
            cost_cat ENUM('materials','labor_manual','subcontractor','equipment_transport','permits_overhead') NOT NULL DEFAULT 'materials',
            boq_stage VARCHAR(80) NOT NULL DEFAULT 'هيكل وخرسانة',
            subcontractor_id INT NOT NULL DEFAULT 0,
            description VARCHAR(220) NOT NULL,
            supplier_name VARCHAR(160) NOT NULL DEFAULT '',
            receipt_no VARCHAR(80) NOT NULL DEFAULT '',
            currency VARCHAR(10) NOT NULL DEFAULT 'SDG',
            fx_rate DECIMAL(15,4) NOT NULL DEFAULT 1.0000,
            amount_orig DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            amount_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            retention_held_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            exp_date DATE NOT NULL,
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_pe_p (tenant_id, project_id, cost_cat),
            INDEX idx_pe_rcpt (tenant_id, project_id, receipt_no)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS proj_subcontractors (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            project_id INT NOT NULL,
            sub_name VARCHAR(160) NOT NULL,
            trade_type VARCHAR(80) NOT NULL DEFAULT 'سباكة / كهرباء',
            phone VARCHAR(40) NOT NULL DEFAULT '',
            agreed_amount_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            retention_pct DECIMAL(5,2) NOT NULL DEFAULT 5.00,
            paid_net_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            retention_held_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            status ENUM('active','completed') NOT NULL DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ps_p (tenant_id, project_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS proj_receipts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            project_id INT NOT NULL,
            entry_type ENUM('owner_payment','change_order') NOT NULL DEFAULT 'owner_payment',
            milestone_label VARCHAR(140) NOT NULL DEFAULT 'دفعة مستخلص',
            amount_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            ref_no VARCHAR(80) NOT NULL DEFAULT '',
            entry_date DATE NOT NULL,
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_pr_p (tenant_id, project_id, entry_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stamp, (string)time());
    } catch (Throwable $e) {}
}

function pjLoadUsdRate($pdo, $tid) {
    try {
        $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, ?, ?) LIMIT 1");
        $st->execute(['tenant_' . $tid . '_usd_rate', 'tenant_' . $tid . '_exchange_rate', 'usd_rate']);
        $v = (float)$st->fetchColumn();
        return ($v > 1) ? $v : 2500.0;
    } catch (Throwable $e) { return 2500.0; }
}

// Compute Real-Time Job Costing + Auto-Linked Labor Logs + AI EAC Forecast + Cash Position (Over/Underbilling)
function pjComputeProject($pdo, $tid, $proj) {
    $pid = (int)$proj['id'];
    $pName = (string)$proj['project_name'];

    $stE = $pdo->prepare("SELECT * FROM proj_expenses WHERE tenant_id = ? AND project_id = ? ORDER BY exp_date DESC, id DESC");
    $stE->execute([$tid, $pid]);
    $expenses = $stE->fetchAll(PDO::FETCH_ASSOC);

    $stS = $pdo->prepare("SELECT * FROM proj_subcontractors WHERE tenant_id = ? AND project_id = ? ORDER BY id DESC");
    $stS->execute([$tid, $pid]);
    $subs = $stS->fetchAll(PDO::FETCH_ASSOC);

    $stR = $pdo->prepare("SELECT * FROM proj_receipts WHERE tenant_id = ? AND project_id = ? ORDER BY entry_date DESC, id DESC");
    $stR->execute([$tid, $pid]);
    $receipts = $stR->fetchAll(PDO::FETCH_ASSOC);

    // AUTOMATIC ZERO-DOUBLE-ENTRY LINK TO «👷 أجور العمال» (labor_logs where project_site matches project_name or proj_code!)
    $autoLaborSdg = 0.0; $autoLaborLogs = 0;
    try {
        $stL = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(net_earned_sdg),0) AS tot FROM labor_logs WHERE tenant_id = ? AND (project_site = ? OR project_site = ?)");
        $stL->execute([$tid, $pName, (string)$proj['proj_code']]);
        $lr = $stL->fetch(PDO::FETCH_ASSOC) ?: [];
        $autoLaborLogs = (int)($lr['cnt'] ?? 0);
        $autoLaborSdg = round((float)($lr['tot'] ?? 0), 2);
    } catch (Throwable $e) {}

    $cats = ['materials' => 0.0, 'labor_manual' => 0.0, 'subcontractor' => 0.0, 'equipment_transport' => 0.0, 'permits_overhead' => 0.0];
    $stageMap = []; $directExpSdg = 0.0; $retTotal = 0.0;
    foreach ($expenses as $e) {
        $amt = (float)$e['amount_sdg'];
        $directExpSdg += $amt;
        $retTotal += (float)$e['retention_held_sdg'];
        $c = (string)$e['cost_cat'];
        if (isset($cats[$c])) $cats[$c] += $amt;
        $stg = (string)$e['boq_stage'];
        $stageMap[$stg] = ($stageMap[$stg] ?? 0.0) + $amt;
    }

    $ownerPaidSdg = 0.0; $changeOrdersSdg = 0.0;
    foreach ($receipts as $r) {
        if ($r['entry_type'] === 'owner_payment') $ownerPaidSdg += (float)$r['amount_sdg'];
        elseif ($r['entry_type'] === 'change_order') $changeOrdersSdg += (float)$r['amount_sdg'];
    }

    $revisedContract = round((float)$proj['contract_value_sdg'] + $changeOrdersSdg, 2);
    $totalActualCost = round($directExpSdg + $autoLaborSdg, 2);
    $estCost = (float)$proj['estimated_cost_sdg'];
    $compPct = max(0.0, min(100.0, (float)$proj['completion_pct']));

    // Sage 100 Project Cash Position: Owner Paid - Actual Spent (+ means self-funded surplus, - means contractor funding from own pocket!)
    $cashPosition = round($ownerPaidSdg - $totalActualCost, 2);
    $ownerBalanceDue = round($revisedContract - $ownerPaidSdg, 2);
    $currentProfit = round($revisedContract - $totalActualCost, 2);
    $currentMarginPct = ($revisedContract > 0) ? round(($currentProfit / $revisedContract) * 100, 1) : 0.0;

    // Autodesk AI EAC (Estimate at Completion): If completion >= 10%, forecast final cost = Actual / (Completion/100)
    $eacCost = ($compPct >= 10.0 && $totalActualCost > 0) ? round($totalActualCost / ($compPct / 100.0), 2) : max($estCost, $totalActualCost);
    $eacProfit = round($revisedContract - $eacCost, 2);
    $eacMarginPct = ($revisedContract > 0) ? round(($eacProfit / $revisedContract) * 100, 1) : 0.0;
    $budgetOverrun = ($estCost > 0 && $totalActualCost > $estCost);
    $aiLossForecast = ($revisedContract > 0 && $compPct >= 15.0 && $eacProfit < 0);

    $aiStatus = '✅ مسار المشروع مربح وتحت السيطرة';
    if ($aiLossForecast) $aiStatus = '🚨 إنذار AI EAC: بوتيرة الصرف الحالية سينتهي المشروع بخسارة متوقعة (' . number_format($eacProfit, 0) . ' ج.س) — أوقف النزيف أو ارفع أمر تغيير!';
    elseif ($budgetOverrun) $aiStatus = '⚠️ تجاوز المصروف الفعلي ميزانية المقايسة التقديرية بـ ' . number_format($totalActualCost - $estCost, 0) . ' ج.س';
    elseif ($cashPosition < 0) $aiStatus = '💸 عجز تمويلي (Underbilling): أنت تصرف من جيبك (' . number_format(abs($cashPosition), 0) . ' ج.س) — اطلب مستخلصاً من المالك فوراً!';

    // Jobber Owner Statement WhatsApp Link
    $waOwner = "🏗️ *كشف موقف مشروع ({$proj['proj_code']})*\n"
             . "المشروع: *{$pName}*\nالمالك: {$proj['owner_name']}\n"
             . "قيمة العقد الأصلي: " . number_format((float)$proj['contract_value_sdg'], 0) . " ج.س\n"
             . ($changeOrdersSdg > 0 ? ("أوامر التغيير المعتمدة: +" . number_format($changeOrdersSdg, 0) . " ج.س\n") : '')
             . "إجمالي العقد المعدّل: *" . number_format($revisedContract, 0) . " ج.س*\n"
             . "إجمالي المقبوضات حتى الآن: " . number_format($ownerPaidSdg, 0) . " ج.س\n"
             . "نسبة الإنجاز الحالية: *{$compPct}%*\n"
             . "💰 *المتبقي بذمة المالك:* *" . number_format($ownerBalanceDue, 0) . " ج.س*";

    return [
        'project' => $proj,
        'summary' => [
            'revised_contract_sdg' => $revisedContract,
            'change_orders_sdg' => round($changeOrdersSdg, 2),
            'owner_paid_sdg' => round($ownerPaidSdg, 2),
            'owner_balance_due_sdg' => $ownerBalanceDue,
            'materials_sdg' => round($cats['materials'], 2),
            'labor_manual_sdg' => round($cats['labor_manual'], 2),
            'auto_labor_sdg' => $autoLaborSdg,
            'auto_labor_logs' => $autoLaborLogs,
            'total_labor_sdg' => round($cats['labor_manual'] + $autoLaborSdg, 2),
            'subcontractor_sdg' => round($cats['subcontractor'], 2),
            'equipment_sdg' => round($cats['equipment_transport'], 2),
            'overhead_sdg' => round($cats['permits_overhead'], 2),
            'retention_held_sdg' => round($retTotal, 2),
            'total_actual_cost_sdg' => $totalActualCost,
            'cash_position_sdg' => $cashPosition,
            'current_profit_sdg' => $currentProfit,
            'current_margin_pct' => $currentMarginPct,
            'ai_eac_cost_sdg' => $eacCost,
            'ai_eac_profit_sdg' => $eacProfit,
            'ai_eac_margin_pct' => $eacMarginPct,
            'budget_overrun' => $budgetOverrun,
            'ai_loss_forecast' => $aiLossForecast,
            'ai_status' => $aiStatus,
            'wa_owner_link' => ($proj['owner_phone'] !== '' ? ('https://wa.me/' . $proj['owner_phone']) : 'https://wa.me/') . '?text=' . rawurlencode($waOwner)
        ],
        'stages' => $stageMap,
        'expenses' => $expenses,
        'subcontractors' => $subs,
        'receipts' => $receipts
    ];
}

// ============================================================================
// 1. BOOTSTRAP — Full Projects & Contracting AI Dashboard
// ============================================================================
if ($action === 'bootstrap') {
    $usdRate = pjLoadUsdRate($pdo, $activeTid);
    $stP = $pdo->prepare("SELECT * FROM proj_projects WHERE tenant_id = ? ORDER BY id DESC LIMIT 40");
    $stP->execute([$activeTid]);
    $rows = $stP->fetchAll(PDO::FETCH_ASSOC);

    $out = []; $totContract = 0.0; $totSpent = 0.0; $totPaid = 0.0; $lossRisk = 0;
    foreach ($rows as $r) {
        $c = pjComputeProject($pdo, $activeTid, $r);
        $totContract += $c['summary']['revised_contract_sdg'];
        $totSpent += $c['summary']['total_actual_cost_sdg'];
        $totPaid += $c['summary']['owner_paid_sdg'];
        if ($c['summary']['ai_loss_forecast']) $lossRisk++;
        $out[] = $c;
    }

    $alerts = [];
    try {
        $stG = $pdo->prepare("SELECT event_type, severity, actor_name, amount_sdg, details, seal_hash, created_at FROM magaies_atomic_gov_chain WHERE tenant_id = ? AND module_name = 'projects' ORDER BY id DESC LIMIT 20");
        $stG->execute([$activeTid]);
        $alerts = $stG->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}

    echo json_encode([
        'success' => true,
        'usd_rate' => $usdRate,
        'kpis' => [
            'projects_count' => count($out),
            'total_contracts_sdg' => round($totContract, 2),
            'total_spent_sdg' => round($totSpent, 2),
            'total_owner_paid_sdg' => round($totPaid, 2),
            'net_cash_position_sdg' => round($totPaid - $totSpent, 2),
            'ai_loss_risk_count' => $lossRisk
        ],
        'projects' => $out,
        'gov_alerts' => $alerts
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Idempotency guard
$txUuid = trim((string)($jsonBody['tx_uuid'] ?? ''));
if ($method === 'POST' && $txUuid !== '') {
    $cached = agCheckIdempotency($pdo, $activeTid, 'projects', $txUuid);
    if ($cached) { echo json_encode($cached, JSON_UNESCAPED_UNICODE); exit; }
}

function pjLoadActiveOrFail($pdo, $tid, $pid) {
    $st = $pdo->prepare("SELECT * FROM proj_projects WHERE id = ? AND tenant_id = ? LIMIT 1");
    $st->execute([$pid, $tid]);
    $p = $st->fetch(PDO::FETCH_ASSOC);
    if (!$p) { echo json_encode(['success' => false, 'error' => 'المشروع غير موجود'], JSON_UNESCAPED_UNICODE); exit; }
    if ($p['status'] === 'closed_locked') { echo json_encode(['success' => false, 'blocked' => true, 'error' => '🔒 هذا المشروع مغلق ومختوم نهائياً ولا يمكن تعديله!'], JSON_UNESCAPED_UNICODE); exit; }
    return $p;
}

// ============================================================================
// 2. CREATE PROJECT / BUILDING / WORKSHOP JOB
// ============================================================================
if ($action === 'create_project') {
    $name = trim((string)($jsonBody['project_name'] ?? ''));
    if ($name === '') { echo json_encode(['success' => false, 'error' => 'أدخل اسم المشروع أو العمارة'], JSON_UNESCAPED_UNICODE); exit; }
    $owner = trim((string)($jsonBody['owner_name'] ?? 'مالك المشروع'));
    $phone = preg_replace('/[^\d]/', '', (string)($jsonBody['owner_phone'] ?? ''));
    $ptype = in_array((string)($jsonBody['project_type'] ?? 'building'), ['building','workshop_job','renovation','infrastructure'], true) ? (string)$jsonBody['project_type'] : 'building';
    $cVal = max(0.0, (float)($jsonBody['contract_value_sdg'] ?? 0));
    $estC = max(0.0, (float)($jsonBody['estimated_cost_sdg'] ?? 0));
    $comp = max(0.0, min(100.0, (float)($jsonBody['completion_pct'] ?? 0)));
    $fx = pjLoadUsdRate($pdo, $activeTid);
    $code = 'PRJ-' . date('ymd-His');

    $seal = agSealEvent($pdo, $activeTid, 'projects', 'project_created', 'info', 'مهندس المشروع', "فتح مشروع {$code} ({$name}) — المالك: {$owner} | العقد: " . number_format($cVal, 0) . " ج.س", $cVal);
    $pdo->prepare("INSERT INTO proj_projects (tenant_id, proj_code, project_name, owner_name, owner_phone, project_type, contract_value_sdg, estimated_cost_sdg, completion_pct, usd_rate, start_date, seal_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?)")
        ->execute([$activeTid, $code, $name, $owner, $phone, $ptype, $cVal, $estC, $comp, $fx, $seal]);
    $pid = (int)$pdo->lastInsertId();
    $resp = ['success' => true, 'project_id' => $pid, 'proj_code' => $code, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'projects', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 3. ADD SUBCONTRACTOR CONTRACT WITH RETENTION (Houzz Pro)
// ============================================================================
if ($action === 'add_subcontractor') {
    $pid = (int)($jsonBody['project_id'] ?? 0);
    $proj = pjLoadActiveOrFail($pdo, $activeTid, $pid);
    $name = trim((string)($jsonBody['sub_name'] ?? ''));
    $agreed = (float)($jsonBody['agreed_amount_sdg'] ?? 0);
    if ($name === '' || $agreed <= 0) { echo json_encode(['success' => false, 'error' => 'أدخل اسم مقاول الباطن وقيمة الاتفاق'], JSON_UNESCAPED_UNICODE); exit; }
    $trade = trim((string)($jsonBody['trade_type'] ?? 'سباكة / كهرباء'));
    $phone = preg_replace('/[^\d]/', '', (string)($jsonBody['phone'] ?? ''));
    $retPct = max(0.0, min(30.0, (float)($jsonBody['retention_pct'] ?? 5.0)));

    $pdo->prepare("INSERT INTO proj_subcontractors (tenant_id, project_id, sub_name, trade_type, phone, agreed_amount_sdg, retention_pct) VALUES (?, ?, ?, ?, ?, ?, ?)")
        ->execute([$activeTid, $pid, $name, $trade, $phone, $agreed, $retPct]);
    $sid = (int)$pdo->lastInsertId();
    $seal = agSealEvent($pdo, $activeTid, 'projects', 'subcontractor_added', 'info', 'مهندس المشروع', "تعاقد باطن ({$name} / {$trade}) في {$proj['proj_code']} بقيمة " . number_format($agreed, 0) . " ج.س وضمان {$retPct}%", $agreed);
    $resp = ['success' => true, 'subcontractor_id' => $sid, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'projects', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 4. LOG PROJECT EXPENSE (Materials / Subcontractor Cap + Retention / Equipment) + DUPLICATE RECEIPT BLOCK
// ============================================================================
if ($action === 'log_expense') {
    $pid = (int)($jsonBody['project_id'] ?? 0);
    $proj = pjLoadActiveOrFail($pdo, $activeTid, $pid);
    $cat = in_array((string)($jsonBody['cost_cat'] ?? 'materials'), ['materials','labor_manual','subcontractor','equipment_transport','permits_overhead'], true) ? (string)$jsonBody['cost_cat'] : 'materials';
    $stage = trim((string)($jsonBody['boq_stage'] ?? 'هيكل وخرسانة')) ?: 'هيكل وخرسانة';
    $subId = (int)($jsonBody['subcontractor_id'] ?? 0);
    $desc = trim((string)($jsonBody['description'] ?? ''));
    $supp = trim((string)($jsonBody['supplier_name'] ?? ''));
    $rcpt = trim((string)($jsonBody['receipt_no'] ?? ''));
    $cur = strtoupper(trim((string)($jsonBody['currency'] ?? 'SDG')));
    $fx = ($cur === 'USD') ? max(1.0, (float)($jsonBody['fx_rate'] ?? pjLoadUsdRate($pdo, $activeTid))) : 1.0;
    $orig = (float)($jsonBody['amount'] ?? 0);
    $eDate = trim((string)($jsonBody['exp_date'] ?? '')) ?: date('Y-m-d');
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));

    if ($desc === '' || $orig <= 0) { echo json_encode(['success' => false, 'error' => 'أدخل بيان المصروف والمبلغ الصحيح'], JSON_UNESCAPED_UNICODE); exit; }
    $amtSdg = round($orig * $fx, 2);

    // PREVENTIVE SHIELD 1 (JobTread): Duplicate Material/Expense Receipt HARD BLOCK inside same project!
    if ($rcpt !== '') {
        $stDup = $pdo->prepare("SELECT id FROM proj_expenses WHERE tenant_id = ? AND project_id = ? AND receipt_no = ? LIMIT 1");
        $stDup->execute([$activeTid, $pid, $rcpt]);
        if ($stDup->fetchColumn()) {
            $seal = agSealEvent($pdo, $activeTid, 'projects', 'duplicate_proj_receipt_blocked', 'critical', 'مراقب الموقع', "🛑 حظر تكرار فاتورة مواد/مصروف ({$rcpt}) في المشروع {$proj['proj_code']}!", $amtSdg);
            echo json_encode(['success' => false, 'blocked' => true, 'reason' => 'duplicate_receipt', 'error' => "🛑 حظر وقائي: رقم الفاتورة ({$rcpt}) مصروف مسبقاً على هذا المشروع!", 'seal' => $seal], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // PREVENTIVE SHIELD 2 (Houzz Pro): Subcontractor Overpayment Cap + Auto-Retention Calculation!
    $retHeld = 0.0;
    if ($cat === 'subcontractor' && $subId > 0) {
        $stSub = $pdo->prepare("SELECT * FROM proj_subcontractors WHERE id = ? AND project_id = ? AND tenant_id = ? LIMIT 1");
        $stSub->execute([$subId, $pid, $activeTid]);
        $sub = $stSub->fetch(PDO::FETCH_ASSOC);
        if ($sub) {
            $alreadyGross = (float)$sub['paid_net_sdg'] + (float)$sub['retention_held_sdg'];
            if (($alreadyGross + $amtSdg) > ((float)$sub['agreed_amount_sdg'] + 0.01)) {
                $check = ($pin !== '') ? agVerifyManagerPin($pdo, $activeTid, $pin) : ['valid' => false];
                if (empty($check['valid'])) {
                    $seal = agSealEvent($pdo, $activeTid, 'projects', 'subcontractor_overpay_blocked', 'critical', 'مراقب الموقع', "🛑 حظر تجاوز عقد مقاول الباطن ({$sub['sub_name']}) في {$proj['proj_code']}: المطلوب " . number_format($alreadyGross + $amtSdg, 0) . " > العقد " . number_format((float)$sub['agreed_amount_sdg'], 0), $amtSdg);
                    echo json_encode(['success' => false, 'blocked' => true, 'need_pin' => true, 'reason' => 'subcontractor_overpay', 'error' => "🛑 حظر وقائي: إجمالي الدفعات سيتجاوز قيمة عقد مقاول الباطن ({$sub['sub_name']})! يلزم Manager PIN.", 'seal' => $seal], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
            $retHeld = round($amtSdg * ((float)$sub['retention_pct'] / 100.0), 2);
        }
    }

    $netPaid = round($amtSdg - $retHeld, 2);
    $seal = '';
    agRunAtomic($pdo, function() use ($pdo, $activeTid, $pid, $proj, $cat, $stage, $subId, $desc, $supp, $rcpt, $cur, $fx, $orig, $amtSdg, $retHeld, $netPaid, $eDate, &$seal) {
        if ($cat === 'subcontractor' && $subId > 0) {
            $pdo->prepare("UPDATE proj_subcontractors SET paid_net_sdg = paid_net_sdg + ?, retention_held_sdg = retention_held_sdg + ? WHERE id = ? AND tenant_id = ?")
                ->execute([$netPaid, $retHeld, $subId, $activeTid]);
        }
        $seal = agSealEvent($pdo, $activeTid, 'projects', 'project_expense_logged', 'info', 'مهندس الموقع', "مصروف ({$cat} / {$stage}) على {$proj['proj_code']}: {$desc} بمبلغ " . number_format($amtSdg, 0) . " ج.س" . ($retHeld > 0 ? " (حجز ضمان {$retHeld})" : ''), $amtSdg);
        $pdo->prepare("INSERT INTO proj_expenses (tenant_id, project_id, cost_cat, boq_stage, subcontractor_id, description, supplier_name, receipt_no, currency, fx_rate, amount_orig, amount_sdg, retention_held_sdg, exp_date, seal_hash)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$activeTid, $pid, $cat, $stage, $subId, $desc, $supp, $rcpt, $cur, $fx, $orig, $amtSdg, $retHeld, $eDate, $seal]);
    });

    $calc = pjComputeProject($pdo, $activeTid, $proj);
    if ($calc['summary']['ai_loss_forecast']) {
        agSealEvent($pdo, $activeTid, 'projects', 'ai_eac_loss_forecast_alert', 'critical', 'رادار AI EAC', "🚨 إنذار AI EAC للمشروع {$proj['proj_code']}: التوقع عند التسليم خسارة (" . number_format($calc['summary']['ai_eac_profit_sdg'], 0) . " ج.س)!", abs($calc['summary']['ai_eac_profit_sdg']));
    }
    $resp = ['success' => true, 'retention_held_sdg' => $retHeld, 'net_paid_sdg' => $netPaid, 'summary' => $calc['summary'], 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'projects', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 5. RECORD OWNER PROGRESS PAYMENT / BUILDERTREND CHANGE ORDER / COMPLETION % UPDATE
// ============================================================================
if ($action === 'log_owner_entry') {
    $pid = (int)($jsonBody['project_id'] ?? 0);
    $proj = pjLoadActiveOrFail($pdo, $activeTid, $pid);
    $etype = (($jsonBody['entry_type'] ?? 'owner_payment') === 'change_order') ? 'change_order' : 'owner_payment';
    $label = trim((string)($jsonBody['milestone_label'] ?? ($etype === 'change_order' ? 'أمر تغيير إضافي' : 'دفعة مستخلص من المالك')));
    $amt = (float)($jsonBody['amount_sdg'] ?? 0);
    $ref = trim((string)($jsonBody['ref_no'] ?? ''));
    $compPct = isset($jsonBody['completion_pct']) && is_numeric($jsonBody['completion_pct']) ? max(0.0, min(100.0, (float)$jsonBody['completion_pct'])) : null;
    if ($amt <= 0 && $compPct === null) { echo json_encode(['success' => false, 'error' => 'أدخل المبلغ أو نسبة الإنجاز الجديدة'], JSON_UNESCAPED_UNICODE); exit; }

    $seal = '';
    agRunAtomic($pdo, function() use ($pdo, $activeTid, $pid, $proj, $etype, $label, $amt, $ref, $compPct, &$seal) {
        if ($amt > 0) {
            $seal = agSealEvent($pdo, $activeTid, 'projects', $etype, 'info', 'إدارة العقود', ($etype === 'change_order' ? "أمر تغيير معتمد (+) " : "مقبوض مستخلص من المالك ") . "في {$proj['proj_code']}: {$label} بمبلغ " . number_format($amt, 0) . " ج.س", $amt);
            $pdo->prepare("INSERT INTO proj_receipts (tenant_id, project_id, entry_type, milestone_label, amount_sdg, ref_no, entry_date, seal_hash) VALUES (?, ?, ?, ?, ?, ?, CURDATE(), ?)")
                ->execute([$activeTid, $pid, $etype, $label, $amt, $ref, $seal]);
            if ($etype === 'change_order') {
                $pdo->prepare("UPDATE proj_projects SET change_orders_sdg = change_orders_sdg + ? WHERE id = ? AND tenant_id = ?")->execute([$amt, $pid, $activeTid]);
            }
        }
        if ($compPct !== null) {
            $pdo->prepare("UPDATE proj_projects SET completion_pct = ? WHERE id = ? AND tenant_id = ?")->execute([$compPct, $pid, $activeTid]);
        }
    });

    $stRef = $pdo->prepare("SELECT * FROM proj_projects WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stRef->execute([$pid, $activeTid]);
    $calc = pjComputeProject($pdo, $activeTid, $stRef->fetch(PDO::FETCH_ASSOC));
    $resp = ['success' => true, 'summary' => $calc['summary'], 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'projects', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 6. FINAL PIN-LOCKED PROJECT HANDOVER & CLOSE
// ============================================================================
if ($action === 'close_project') {
    $pid = (int)($jsonBody['project_id'] ?? 0);
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));
    $proj = pjLoadActiveOrFail($pdo, $activeTid, $pid);
    $check = agVerifyManagerPin($pdo, $activeTid, $pin);
    if (empty($check['valid'])) {
        echo json_encode(['success' => false, 'need_pin' => true, 'error' => '🔐 يلزم رمز المدير السري (Manager PIN) لإغلاق وتسليم المشروع نهائياً!'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $calc = pjComputeProject($pdo, $activeTid, $proj);
    $seal = agSealEvent($pdo, $activeTid, 'projects', 'project_closed_locked', 'info', 'المدير التنفيذي', "🔒 تسليم وإغلاق نهائي للمشروع {$proj['proj_code']} ({$proj['project_name']}) | صافي الربح: " . number_format($calc['summary']['current_profit_sdg'], 0) . " ج.س", abs($calc['summary']['current_profit_sdg']));
    $pdo->prepare("UPDATE proj_projects SET status = 'closed_locked', completion_pct = 100, closed_at = NOW(), seal_hash = ? WHERE id = ? AND tenant_id = ?")->execute([$seal, $pid, $activeTid]);
    $resp = ['success' => true, 'proj_code' => $proj['proj_code'], 'summary' => $calc['summary'], 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'projects', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 7. WORLD-CLASS BOQ PROGRESS BILLING, RETENTION HOLDBACK & EVM RADAR (Procore)
// ============================================================================
require_once __DIR__ . '/atomic_worldclass_lib.php';
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS proj_boq_claims (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT NOT NULL,
        project_id INT NOT NULL,
        claim_no VARCHAR(60) NOT NULL,
        period_label VARCHAR(140) NOT NULL,
        physical_progress_pct DECIMAL(6,2) NOT NULL DEFAULT 0.00,
        gross_work_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        retention_pct DECIMAL(6,2) NOT NULL DEFAULT 10.00,
        retention_held_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        advance_deduct_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        net_payable_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
        jv_no VARCHAR(80) NULL,
        retention_released TINYINT(1) NOT NULL DEFAULT 0,
        release_jv_no VARCHAR(80) NULL,
        seal_hash VARCHAR(32) NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_pbc_t (tenant_id, project_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Throwable $e) {}

if ($action === 'issue_boq_claim') {
    $pid = (int)($jsonBody['project_id'] ?? 0);
    $proj = pjLoadActiveOrFail($pdo, $activeTid, $pid);
    $label = trim((string)($jsonBody['period_label'] ?? 'مستخلص جاري')) ?: 'مستخلص جاري';
    $gross = round(max(0.0, (float)($jsonBody['gross_work_sdg'] ?? 0)), 2);
    $retPct = max(0.0, min(30.0, (float)($jsonBody['retention_pct'] ?? 10.0)));
    $advDeduct = round(max(0.0, (float)($jsonBody['advance_deduct_sdg'] ?? 0)), 2);
    $physPct = max(0.0, min(100.0, (float)($jsonBody['physical_progress_pct'] ?? $proj['completion_pct'] ?? 0)));
    if ($gross <= 0) { echo json_encode(['success' => false, 'error' => 'أدخل قيمة الأعمال المنجزة في المستخلص'], JSON_UNESCAPED_UNICODE); exit; }

    $retHeld = round($gross * ($retPct / 100.0), 2);
    $netPay = round(max(0.0, $gross - $retHeld - $advDeduct), 2);
    $claimNo = 'CLM-' . date('ymd-His');
    $jvNo = 'JV-' . $claimNo;
    $claimId = 0; $seal = '';
    awEnsureErpMirrorTables($pdo);

    agRunAtomic($pdo, function() use ($pdo, $activeTid, $pid, $proj, $claimNo, $label, $physPct, $gross, $retPct, $retHeld, $advDeduct, $netPay, $jvNo, &$claimId, &$seal) {
        // Strict Balanced Double-Entry Progress Billing JV (Debit == Credit, 0.00 diff!)
        $entries = [];
        if ($netPay > 0) $entries[] = ['accountId' => 'cust-proj-' . $pid, 'accountName' => 'ذمة المالك / مستخلصات (' . $proj['project_name'] . ')', 'debit' => $netPay, 'credit' => 0];
        if ($retHeld > 0) $entries[] = ['accountId' => 'asset-proj-retention', 'accountName' => 'حجز ضمان الأعمال لدى المالك (' . $retPct . '%)', 'debit' => $retHeld, 'credit' => 0];
        if ($advDeduct > 0) $entries[] = ['accountId' => 'liab-proj-advance', 'accountName' => 'استقطاع دفعة مقدمة مقاولات', 'debit' => $advDeduct, 'credit' => 0];
        $entries[] = ['accountId' => 'rev-contracting', 'accountName' => 'إيرادات مستخلصات المقاولات', 'debit' => 0, 'credit' => $gross];
        awPostBalancedJv($pdo, $activeTid, $jvNo, 'atomic_boq_claim_2027', $entries, "إصدار مستخلص أعمال {$claimNo} للمشروع {$proj['proj_code']} (ضمان {$retPct}%)");

        $seal = agSealEvent($pdo, $activeTid, 'projects', 'boq_claim_issued', 'info', 'مهندس المستخلصات', "إصدار مستخلص {$claimNo} ({$label}) بقيمة " . number_format($gross, 2) . " (صافي مستحق: " . number_format($netPay, 2) . " | حجز ضمان: " . number_format($retHeld, 2) . ")", $gross);
        $pdo->prepare("INSERT INTO proj_boq_claims (tenant_id, project_id, claim_no, period_label, physical_progress_pct, gross_work_sdg, retention_pct, retention_held_sdg, advance_deduct_sdg, net_payable_sdg, jv_no, seal_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$activeTid, $pid, $claimNo, $label, $physPct, $gross, $retPct, $retHeld, $advDeduct, $netPay, $jvNo, $seal]);
        $claimId = (int)$pdo->lastInsertId();
        $pdo->prepare("UPDATE proj_projects SET completion_pct = GREATEST(completion_pct, ?) WHERE id = ? AND tenant_id = ?")->execute([$physPct, $pid, $activeTid]);
    });

    echo json_encode(['success' => true, 'claim_id' => $claimId, 'claim_no' => $claimNo, 'jv_no' => $jvNo, 'gross_work_sdg' => $gross, 'retention_held_sdg' => $retHeld, 'net_payable_sdg' => $netPay, 'seal' => $seal], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'release_retention') {
    $claimId = (int)($jsonBody['claim_id'] ?? 0);
    $destAcc = trim((string)($jsonBody['dest_account'] ?? 'bank-001')) ?: 'bank-001';
    $st = $pdo->prepare("SELECT * FROM proj_boq_claims WHERE id = ? AND tenant_id = ? LIMIT 1");
    $st->execute([$claimId, $activeTid]);
    $cl = $st->fetch(PDO::FETCH_ASSOC);
    if (!$cl) { echo json_encode(['success' => false, 'error' => 'المستخلص غير موجود'], JSON_UNESCAPED_UNICODE); exit; }
    if (!empty($cl['retention_released'])) { echo json_encode(['success' => false, 'error' => 'تم الإفراج عن ضمان الأعمال لهذا المستخلص مسبقاً'], JSON_UNESCAPED_UNICODE); exit; }
    $retAmt = round((float)$cl['retention_held_sdg'], 2);
    if ($retAmt <= 0) { echo json_encode(['success' => false, 'error' => 'لا يوجد مبلغ ضمان محجوز'], JSON_UNESCAPED_UNICODE); exit; }
    $relJv = 'JV-REL-' . $cl['claim_no'];
    $seal = '';
    awEnsureErpMirrorTables($pdo);
    agRunAtomic($pdo, function() use ($pdo, $activeTid, $claimId, $cl, $destAcc, $retAmt, $relJv, &$seal) {
        awPostBalancedJv($pdo, $activeTid, $relJv, 'atomic_retention_release_2027', [
            ['accountId' => $destAcc, 'accountName' => 'تحصيل الإفراج عن ضمان الأعمال', 'debit' => $retAmt, 'credit' => 0],
            ['accountId' => 'asset-proj-retention', 'accountName' => 'إقفال حجز ضمان الأعمال', 'debit' => 0, 'credit' => $retAmt]
        ], "الإفراج وتحصيل ضمان الأعمال للمستخلص {$cl['claim_no']}");
        $seal = agSealEvent($pdo, $activeTid, 'projects', 'retention_released', 'info', 'الإدارة المالية', "الإفراج عن ضمان أعمال المستخلص {$cl['claim_no']} بمبلغ " . number_format($retAmt, 2), $retAmt);
        $pdo->prepare("UPDATE proj_boq_claims SET retention_released = 1, release_jv_no = ? WHERE id = ? AND tenant_id = ?")->execute([$relJv, $claimId, $activeTid]);
    });
    echo json_encode(['success' => true, 'release_jv_no' => $relJv, 'released_amount_sdg' => $retAmt, 'seal' => $seal], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'evm_radar') {
    $pid = (int)($_GET['project_id'] ?? $jsonBody['project_id'] ?? 0);
    $st = $pdo->prepare("SELECT * FROM proj_projects WHERE tenant_id = ?" . ($pid > 0 ? " AND id = ?" : "") . " ORDER BY id DESC");
    $st->execute($pid > 0 ? [$activeTid, $pid] : [$activeTid]);
    $projs = $st->fetchAll(PDO::FETCH_ASSOC);
    $out = [];
    foreach ($projs as $p) {
        $calc = pjComputeProject($pdo, $activeTid, $p);
        $s = $calc['summary'];
        $bac = max(1.0, (float)($s['revised_contract_sdg'] ?? $s['total_contract_value_sdg'] ?? $p['contract_value_sdg'] ?? 1));
        $physPct = max(0.0, min(100.0, (float)($p['completion_pct'] ?? 0)));
        $ev = round($bac * ($physPct / 100.0), 2);
        $ac = round((float)($s['total_actual_cost_sdg'] ?? $s['total_spent_sdg'] ?? 0), 2);
        $costPct = round(($ac / $bac) * 100, 1);
        $cpi = ($ac > 0) ? round($ev / $ac, 2) : 1.0;
        $cv = round($ev - $ac, 2);
        $overrunGap = round($costPct - $physPct, 1);
        $overrunAlert = ($overrunGap > 5.0);
        if ($overrunAlert) {
            agSealEvent($pdo, $activeTid, 'projects', 'evm_cost_overrun_alert', 'critical', 'رادار EVM', "🚨 إنذار تجاوز الميزانية (EVM) للمشروع {$p['proj_code']}: الصرف الفعلي {$costPct}% يتجاوز الإنجاز الميداني {$physPct}% بفجوة +{$overrunGap}% (CPI={$cpi})!", abs($cv));
        }
        $out[] = [
            'project_id' => (int)$p['id'], 'proj_code' => $p['proj_code'], 'project_name' => $p['project_name'],
            'bac_sdg' => round($bac, 2), 'physical_progress_pct' => $physPct, 'actual_cost_pct' => $costPct,
            'earned_value_ev' => $ev, 'actual_cost_ac' => $ac, 'cost_variance_cv' => $cv,
            'cpi' => $cpi, 'overrun_gap_pct' => $overrunGap, 'overrun_alert' => $overrunAlert
        ];
    }
    echo json_encode(['success' => true, 'evm_projects' => $out], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'error' => 'إجراء غير معروف في محرك مشاريعي والمقاولات'], JSON_UNESCAPED_UNICODE);
