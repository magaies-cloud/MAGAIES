<?php
// MAGAIEES ERP 2027 - Unified Atomic Daily Labor, Piece-Rate, Workshop Attendance, Advances & Weekly Pay Run Engine (10x1 AI)
// Synthesizes: ClockShark + BusyBusy + Procore + Connecteam + Homebase + Odoo Piece-Rate QC + QuickBooks Time + Deputy + Gusto + ADP Pay Run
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

// Zero-Clean Tenant-Isolated Labor Tables (Zero demo rows!)
$stamp = sys_get_temp_dir() . '/magaies_labor_v1.stamp';
if (!file_exists($stamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS labor_workers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            worker_code VARCHAR(40) NOT NULL,
            worker_name VARCHAR(160) NOT NULL,
            phone VARCHAR(40) NOT NULL DEFAULT '',
            trade_role VARCHAR(80) NOT NULL DEFAULT 'عامل / صنايعي',
            pay_model ENUM('daily','hourly','piece_rate','lump_sum') NOT NULL DEFAULT 'daily',
            base_rate_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            overtime_mult DECIMAL(5,2) NOT NULL DEFAULT 1.50,
            piece_unit VARCHAR(50) NOT NULL DEFAULT 'قطعة',
            default_project VARCHAR(140) NOT NULL DEFAULT 'الورشة الرئيسية',
            status ENUM('active','suspended') NOT NULL DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_lw_t_code (tenant_id, worker_code),
            INDEX idx_lw_t (tenant_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS labor_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            worker_id INT NOT NULL,
            work_date DATE NOT NULL,
            project_site VARCHAR(140) NOT NULL DEFAULT 'الورشة الرئيسية',
            pay_model ENUM('daily','hourly','piece_rate','lump_sum') NOT NULL DEFAULT 'daily',
            day_fraction DECIMAL(5,2) NOT NULL DEFAULT 1.00,
            hours_regular DECIMAL(8,2) NOT NULL DEFAULT 8.00,
            hours_overtime DECIMAL(8,2) NOT NULL DEFAULT 0.00,
            pieces_good DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            pieces_defective DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            delay_minutes INT NOT NULL DEFAULT 0,
            delay_penalty_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            gross_earned_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            net_earned_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            settlement_id INT NOT NULL DEFAULT 0,
            notes VARCHAR(240) NULL,
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ll_t_w (tenant_id, worker_id, work_date, settlement_id),
            INDEX idx_ll_proj (tenant_id, project_site)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS labor_advances (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            worker_id INT NOT NULL,
            adv_date DATE NOT NULL,
            adv_type ENUM('cash_advance','meals_transport','tool_deduct') NOT NULL DEFAULT 'cash_advance',
            amount_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            overdrawn_approved TINYINT(1) NOT NULL DEFAULT 0,
            settlement_id INT NOT NULL DEFAULT 0,
            notes VARCHAR(220) NULL,
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_la_t_w (tenant_id, worker_id, settlement_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS labor_settlements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            run_no VARCHAR(60) NOT NULL,
            worker_id INT NOT NULL,
            worker_name VARCHAR(160) NOT NULL,
            period_label VARCHAR(120) NOT NULL DEFAULT '',
            logs_count INT NOT NULL DEFAULT 0,
            pieces_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            gross_earned_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            delay_penalties_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            advances_deducted_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            net_paid_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            actor_name VARCHAR(120) NOT NULL DEFAULT 'أمين الصندوق',
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ls_t (tenant_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stamp, (string)time());
    } catch (Throwable $e) {}
}

function lbLoadUsdRate($pdo, $tid) {
    try {
        $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, ?, ?) LIMIT 1");
        $st->execute(['tenant_' . $tid . '_usd_rate', 'tenant_' . $tid . '_exchange_rate', 'usd_rate']);
        $v = (float)$st->fetchColumn();
        return ($v > 1) ? $v : 2500.0;
    } catch (Throwable $e) { return 2500.0; }
}

function lbWorkerBalance($pdo, $tid, $wid) {
    $stE = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(gross_earned_sdg),0) AS gross, COALESCE(SUM(delay_penalty_sdg),0) AS pen, COALESCE(SUM(net_earned_sdg),0) AS net, COALESCE(SUM(pieces_good),0) AS pg, COALESCE(SUM(pieces_defective),0) AS pd, COALESCE(SUM(delay_minutes),0) AS dm FROM labor_logs WHERE tenant_id = ? AND worker_id = ? AND settlement_id = 0");
    $stE->execute([$tid, $wid]);
    $e = $stE->fetch(PDO::FETCH_ASSOC) ?: [];
    $stA = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(amount_sdg),0) AS adv FROM labor_advances WHERE tenant_id = ? AND worker_id = ? AND settlement_id = 0");
    $stA->execute([$tid, $wid]);
    $a = $stA->fetch(PDO::FETCH_ASSOC) ?: [];
    $netEarned = round((float)($e['net'] ?? 0), 2);
    $openAdv = round((float)($a['adv'] ?? 0), 2);
    return [
        'unpaid_logs' => (int)($e['cnt'] ?? 0),
        'gross_earned_sdg' => round((float)($e['gross'] ?? 0), 2),
        'delay_penalties_sdg' => round((float)($e['pen'] ?? 0), 2),
        'net_earned_sdg' => $netEarned,
        'open_advances_sdg' => $openAdv,
        'net_due_now_sdg' => round($netEarned - $openAdv, 2),
        'pieces_good' => round((float)($e['pg'] ?? 0), 2),
        'pieces_defective' => round((float)($e['pd'] ?? 0), 2),
        'delay_minutes' => (int)($e['dm'] ?? 0)
    ];
}

// ============================================================================
// 1. BOOTSTRAP — Full Labor, Workshop Piece-Rate, Advances & AI Productivity Dashboard
// ============================================================================
if ($action === 'bootstrap') {
    $usdRate = lbLoadUsdRate($pdo, $activeTid);
    $stW = $pdo->prepare("SELECT * FROM labor_workers WHERE tenant_id = ? ORDER BY id DESC");
    $stW->execute([$activeTid]);
    $workers = $stW->fetchAll(PDO::FETCH_ASSOC);

    $totUnpaidNet = 0.0; $totOpenAdv = 0.0; $totNetPayable = 0.0; $totDefects = 0.0;
    foreach ($workers as &$w) {
        $b = lbWorkerBalance($pdo, $activeTid, (int)$w['id']);
        // Lifetime quality & productivity score (AI Workshop Radar)
        $stLife = $pdo->prepare("SELECT COUNT(*) AS days, COALESCE(SUM(pieces_good),0) AS pg, COALESCE(SUM(pieces_defective),0) AS pd, COALESCE(SUM(delay_minutes),0) AS dm FROM labor_logs WHERE tenant_id = ? AND worker_id = ?");
        $stLife->execute([$activeTid, $w['id']]);
        $lf = $stLife->fetch(PDO::FETCH_ASSOC) ?: [];
        $pg = (float)($lf['pg'] ?? 0); $pd = (float)($lf['pd'] ?? 0);
        $qualPct = ($pg + $pd > 0) ? round(($pg / ($pg + $pd)) * 100, 1) : 100.0;
        $aiScore = max(20, min(100, round($qualPct - min(30, ((int)($lf['dm'] ?? 0)) / 10.0), 1)));
        $w = array_merge($w, $b, [
            'lifetime_days' => (int)($lf['days'] ?? 0),
            'quality_pct' => $qualPct,
            'ai_productivity_score' => $aiScore
        ]);
        $totUnpaidNet += $b['net_earned_sdg'];
        $totOpenAdv += $b['open_advances_sdg'];
        $totNetPayable += $b['net_due_now_sdg'];
        $totDefects += $b['pieces_defective'];
    }
    unset($w);

    // Procore Project / Site Costing Summary
    $stP = $pdo->prepare("SELECT project_site, COUNT(*) AS logs_cnt, COUNT(DISTINCT worker_id) AS workers_cnt, COALESCE(SUM(net_earned_sdg),0) AS total_labor_sdg, COALESCE(SUM(pieces_good),0) AS total_pieces, COALESCE(SUM(pieces_defective),0) AS total_defects FROM labor_logs WHERE tenant_id = ? GROUP BY project_site ORDER BY total_labor_sdg DESC LIMIT 30");
    $stP->execute([$activeTid]);
    $projects = $stP->fetchAll(PDO::FETCH_ASSOC);

    $stL = $pdo->prepare("SELECT l.*, w.worker_name, w.trade_role, w.piece_unit FROM labor_logs l LEFT JOIN labor_workers w ON w.id = l.worker_id WHERE l.tenant_id = ? ORDER BY l.work_date DESC, l.id DESC LIMIT 60");
    $stL->execute([$activeTid]);
    $logs = $stL->fetchAll(PDO::FETCH_ASSOC);

    $stA = $pdo->prepare("SELECT a.*, w.worker_name FROM labor_advances a LEFT JOIN labor_workers w ON w.id = a.worker_id WHERE a.tenant_id = ? ORDER BY a.id DESC LIMIT 40");
    $stA->execute([$activeTid]);
    $advances = $stA->fetchAll(PDO::FETCH_ASSOC);

    $stS = $pdo->prepare("SELECT * FROM labor_settlements WHERE tenant_id = ? ORDER BY id DESC LIMIT 40");
    $stS->execute([$activeTid]);
    $settlements = $stS->fetchAll(PDO::FETCH_ASSOC);

    $alerts = [];
    try {
        $stG = $pdo->prepare("SELECT event_type, severity, actor_name, amount_sdg, details, seal_hash, created_at FROM magaies_atomic_gov_chain WHERE tenant_id = ? AND module_name = 'labor' ORDER BY id DESC LIMIT 20");
        $stG->execute([$activeTid]);
        $alerts = $stG->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}

    echo json_encode([
        'success' => true,
        'usd_rate' => $usdRate,
        'kpis' => [
            'workers_count' => count($workers),
            'unpaid_earned_sdg' => round($totUnpaidNet, 2),
            'open_advances_sdg' => round($totOpenAdv, 2),
            'net_payroll_due_sdg' => round($totNetPayable, 2),
            'defects_count' => round($totDefects, 1),
            'projects_count' => count($projects)
        ],
        'workers' => $workers,
        'projects' => $projects,
        'logs' => $logs,
        'advances' => $advances,
        'settlements' => $settlements,
        'gov_alerts' => $alerts
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Idempotency guard
$txUuid = trim((string)($jsonBody['tx_uuid'] ?? ''));
if ($method === 'POST' && $txUuid !== '') {
    $cached = agCheckIdempotency($pdo, $activeTid, 'labor', $txUuid);
    if ($cached) { echo json_encode($cached, JSON_UNESCAPED_UNICODE); exit; }
}

// ============================================================================
// 2. REGISTER WORKER / CRAFTSPERSON
// ============================================================================
if ($action === 'save_worker') {
    $name = trim((string)($jsonBody['worker_name'] ?? ''));
    $rate = (float)($jsonBody['base_rate_sdg'] ?? 0);
    if ($name === '' || $rate <= 0) { echo json_encode(['success' => false, 'error' => 'أدخل اسم العامل والأجر الأساسي الصحيح'], JSON_UNESCAPED_UNICODE); exit; }
    $code = trim((string)($jsonBody['worker_code'] ?? '')) ?: ('WRK-' . date('His') . '-' . rand(10, 99));
    $phone = preg_replace('/[^\d]/', '', (string)($jsonBody['phone'] ?? ''));
    $trade = trim((string)($jsonBody['trade_role'] ?? 'صنايعي')) ?: 'صنايعي';
    $model = in_array((string)($jsonBody['pay_model'] ?? 'daily'), ['daily','hourly','piece_rate','lump_sum'], true) ? (string)$jsonBody['pay_model'] : 'daily';
    $otMult = max(1.0, min(3.0, (float)($jsonBody['overtime_mult'] ?? 1.5)));
    $pUnit = trim((string)($jsonBody['piece_unit'] ?? 'قطعة')) ?: 'قطعة';
    $proj = trim((string)($jsonBody['default_project'] ?? 'الورشة الرئيسية')) ?: 'الورشة الرئيسية';

    $pdo->prepare("INSERT INTO labor_workers (tenant_id, worker_code, worker_name, phone, trade_role, pay_model, base_rate_sdg, overtime_mult, piece_unit, default_project)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE worker_name=VALUES(worker_name), phone=VALUES(phone), trade_role=VALUES(trade_role), pay_model=VALUES(pay_model), base_rate_sdg=VALUES(base_rate_sdg), overtime_mult=VALUES(overtime_mult), piece_unit=VALUES(piece_unit), default_project=VALUES(default_project)")
        ->execute([$activeTid, $code, $name, $phone, $trade, $model, $rate, $otMult, $pUnit, $proj]);
    $stId = $pdo->prepare("SELECT id FROM labor_workers WHERE tenant_id = ? AND worker_code = ? LIMIT 1");
    $stId->execute([$activeTid, $code]);
    $wid = (int)$stId->fetchColumn();
    $seal = agSealEvent($pdo, $activeTid, 'labor', 'worker_registered', 'info', 'مشرف الموقع', "تسجيل العامل {$name} ({$trade}) بنظام {$model} وأجر " . number_format($rate, 0) . " ج.س", 0);
    $resp = ['success' => true, 'worker_id' => $wid, 'worker_code' => $code, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'labor', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 3. LOG DAILY ATTENDANCE / HOURLY OVERTIME / PIECE-RATE QC / PRODUCTION DELAY
// ============================================================================
if ($action === 'log_work') {
    $wid = (int)($jsonBody['worker_id'] ?? 0);
    $stW = $pdo->prepare("SELECT * FROM labor_workers WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stW->execute([$wid, $activeTid]);
    $w = $stW->fetch(PDO::FETCH_ASSOC);
    if (!$w) { echo json_encode(['success' => false, 'error' => 'العامل غير موجود'], JSON_UNESCAPED_UNICODE); exit; }

    $wDate = trim((string)($jsonBody['work_date'] ?? '')) ?: date('Y-m-d');
    $proj = trim((string)($jsonBody['project_site'] ?? '')) ?: (string)$w['default_project'];
    $model = in_array((string)($jsonBody['pay_model'] ?? $w['pay_model']), ['daily','hourly','piece_rate','lump_sum'], true) ? (string)($jsonBody['pay_model'] ?? $w['pay_model']) : (string)$w['pay_model'];
    $rate = (float)($jsonBody['override_rate_sdg'] ?? 0) > 0 ? (float)$jsonBody['override_rate_sdg'] : (float)$w['base_rate_sdg'];
    $otMult = max(1.0, (float)$w['overtime_mult']);

    // PREVENTIVE ANTI-GHOST GUARD (QuickBooks Time): Block duplicate daily attendance for same worker on same day!
    if ($model === 'daily') {
        $stDup = $pdo->prepare("SELECT id FROM labor_logs WHERE tenant_id = ? AND worker_id = ? AND work_date = ? AND pay_model = 'daily' LIMIT 1");
        $stDup->execute([$activeTid, $wid, $wDate]);
        if ($stDup->fetchColumn()) {
            $seal = agSealEvent($pdo, $activeTid, 'labor', 'duplicate_attendance_blocked', 'critical', 'مشرف الموقع', "🛑 حظر حضور مكرر/عامل وهمي: محاولة تسجيل يومية ثانية للعامل ({$w['worker_name']}) بتاريخ {$wDate}!", $rate);
            echo json_encode(['success' => false, 'blocked' => true, 'reason' => 'duplicate_attendance', 'error' => "🛑 حظر وقائي (منع العامل الوهمي): تم تسجيل حضور ({$w['worker_name']}) ليوم {$wDate} مسبقاً!", 'seal' => $seal], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $dayFrac = max(0.25, min(2.0, (float)($jsonBody['day_fraction'] ?? 1.0)));
    $hReg = max(0.0, (float)($jsonBody['hours_regular'] ?? 8.0));
    $hOt = max(0.0, (float)($jsonBody['hours_overtime'] ?? 0.0));
    $pGood = max(0.0, (float)($jsonBody['pieces_good'] ?? 0.0));
    $pDef = max(0.0, (float)($jsonBody['pieces_defective'] ?? 0.0));
    $delayMin = max(0, (int)($jsonBody['delay_minutes'] ?? 0));
    $delayPen = max(0.0, (float)($jsonBody['delay_penalty_sdg'] ?? 0.0));
    $notes = trim((string)($jsonBody['notes'] ?? ''));

    // Compute exact Gross Earned across all 4 wage models!
    if ($model === 'daily') {
        $hourlyEq = $rate / 8.0;
        $gross = round(($rate * $dayFrac) + ($hOt * $hourlyEq * $otMult), 2);
    } elseif ($model === 'hourly') {
        $gross = round(($hReg * $rate) + ($hOt * $rate * $otMult), 2);
    } elseif ($model === 'piece_rate') {
        // Odoo QC Rule: Pay ONLY on GOOD pieces (pieces_defective earns 0!)
        $gross = round($pGood * $rate, 2);
    } else { // lump_sum
        $gross = round((float)($jsonBody['lump_amount_sdg'] ?? $rate), 2);
    }
    $net = max(0.0, round($gross - $delayPen, 2));

    $highDefect = ($pGood + $pDef > 0 && ($pDef / ($pGood + $pDef)) > 0.15);
    $sev = $highDefect ? 'warn' : 'info';
    $det = "تسجيل عمل ({$model}) للعامل {$w['worker_name']} في ({$proj}) بتاريخ {$wDate} | صافي: " . number_format($net, 0) . " ج.س" . ($pGood > 0 ? " | سليم {$pGood} / تالف {$pDef}" : '') . ($delayPen > 0 ? " | خصم تأخير -{$delayPen}" : '');
    $seal = agSealEvent($pdo, $activeTid, 'labor', $highDefect ? 'high_defect_production' : 'work_logged', $sev, 'مشرف الموقع', $det, $net);

    $pdo->prepare("INSERT INTO labor_logs (tenant_id, worker_id, work_date, project_site, pay_model, day_fraction, hours_regular, hours_overtime, pieces_good, pieces_defective, delay_minutes, delay_penalty_sdg, gross_earned_sdg, net_earned_sdg, notes, seal_hash)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$activeTid, $wid, $wDate, $proj, $model, $dayFrac, $hReg, $hOt, $pGood, $pDef, $delayMin, $delayPen, $gross, $net, $notes ?: null, $seal]);
    $lid = (int)$pdo->lastInsertId();

    $resp = ['success' => true, 'log_id' => $lid, 'gross_earned_sdg' => $gross, 'net_earned_sdg' => $net, 'high_defect_warn' => $highDefect, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'labor', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 4. BULK CREW 1-TOUCH CHECK-IN (BusyBusy — Clocks in Entire Crew in 1 Atomic Call!)
// ============================================================================
if ($action === 'bulk_checkin') {
    $ids = (!empty($jsonBody['worker_ids']) && is_array($jsonBody['worker_ids'])) ? array_map('intval', $jsonBody['worker_ids']) : [];
    $wDate = trim((string)($jsonBody['work_date'] ?? '')) ?: date('Y-m-d');
    $proj = trim((string)($jsonBody['project_site'] ?? '')) ?: 'الورشة الرئيسية';
    $dayFrac = max(0.25, min(2.0, (float)($jsonBody['day_fraction'] ?? 1.0)));
    if (empty($ids)) { echo json_encode(['success' => false, 'error' => 'اختر عاملاً واحداً على الأقل للتحضير الجماعي'], JSON_UNESCAPED_UNICODE); exit; }

    $added = 0; $skipped = 0; $totAmt = 0.0;
    agRunAtomic($pdo, function() use ($pdo, $activeTid, $ids, $wDate, $proj, $dayFrac, &$added, &$skipped, &$totAmt) {
        foreach ($ids as $wid) {
            $stW = $pdo->prepare("SELECT * FROM labor_workers WHERE id = ? AND tenant_id = ? AND status = 'active' LIMIT 1");
            $stW->execute([$wid, $activeTid]);
            $w = $stW->fetch(PDO::FETCH_ASSOC);
            if (!$w) continue;
            $stDup = $pdo->prepare("SELECT id FROM labor_logs WHERE tenant_id = ? AND worker_id = ? AND work_date = ? AND pay_model = 'daily' LIMIT 1");
            $stDup->execute([$activeTid, $wid, $wDate]);
            if ($stDup->fetchColumn()) { $skipped++; continue; }
            $amt = round((float)$w['base_rate_sdg'] * $dayFrac, 2);
            $pdo->prepare("INSERT INTO labor_logs (tenant_id, worker_id, work_date, project_site, pay_model, day_fraction, hours_regular, gross_earned_sdg, net_earned_sdg, notes) VALUES (?, ?, ?, ?, 'daily', ?, 8, ?, ?, 'تحضير جماعي')")
                ->execute([$activeTid, $wid, $wDate, $proj, $dayFrac, $amt, $amt]);
            $added++; $totAmt += $amt;
        }
        if ($added > 0) agSealEvent($pdo, $activeTid, 'labor', 'bulk_crew_checkin', 'info', 'مشرف الموقع', "تحضير جماعي ({$proj}) بتاريخ {$wDate}: {$added} عامل بإجمالي " . number_format($totAmt, 0) . " ج.س", $totAmt);
    });
    $resp = ['success' => true, 'checked_in' => $added, 'skipped_duplicate' => $skipped, 'total_sdg' => round($totAmt, 2)];
    agSaveIdempotency($pdo, $activeTid, 'labor', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 5. RECORD CASH ADVANCE / WEEKLY DRAWING WITH HOMEBASE EARNED-WAGE CAP GUARD
// ============================================================================
if ($action === 'log_advance') {
    $wid = (int)($jsonBody['worker_id'] ?? 0);
    $amt = (float)($jsonBody['amount_sdg'] ?? 0);
    $advType = in_array((string)($jsonBody['adv_type'] ?? 'cash_advance'), ['cash_advance','meals_transport','tool_deduct'], true) ? (string)$jsonBody['adv_type'] : 'cash_advance';
    $aDate = trim((string)($jsonBody['adv_date'] ?? '')) ?: date('Y-m-d');
    $notes = trim((string)($jsonBody['notes'] ?? ''));
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));

    if ($wid <= 0 || $amt <= 0) { echo json_encode(['success' => false, 'error' => 'اختر العامل وأدخل مبلغ السلفة/المسحوبات الصحيح'], JSON_UNESCAPED_UNICODE); exit; }
    $stW = $pdo->prepare("SELECT * FROM labor_workers WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stW->execute([$wid, $activeTid]);
    $w = $stW->fetch(PDO::FETCH_ASSOC);
    if (!$w) { echo json_encode(['success' => false, 'error' => 'العامل غير موجود'], JSON_UNESCAPED_UNICODE); exit; }

    // PREVENTIVE SHIELD (Homebase Earned-Wage Cap): Block advance exceeding unpaid earned balance unless Manager PIN!
    $bal = lbWorkerBalance($pdo, $activeTid, $wid);
    $available = (float)$bal['net_due_now_sdg'];
    $overdrawn = ($advType !== 'tool_deduct' && $amt > ($available + 0.01));
    if ($overdrawn) {
        $check = ($pin !== '') ? agVerifyManagerPin($pdo, $activeTid, $pin) : ['valid' => false];
        if (empty($check['valid'])) {
            $seal = agSealEvent($pdo, $activeTid, 'labor', 'overdrawn_advance_blocked', 'critical', 'أمين الصندوق', "🛑 حظر سلفة مكشوفة (Homebase): العامل ({$w['worker_name']}) طلب سلفة " . number_format($amt, 0) . " ج.س بينما رصيده المستحق " . number_format($available, 0) . " ج.س فقط!", $amt);
            echo json_encode(['success' => false, 'blocked' => true, 'need_pin' => true, 'reason' => 'exceeds_earned', 'available_earned_sdg' => $available, 'error' => "🛑 حظر وقائي: مبلغ السلفة (" . number_format($amt, 0) . ") أكبر من استحقاق العامل الحالي (" . number_format($available, 0) . " ج.س)! يلزم رمز المدير السري (Manager PIN).", 'seal' => $seal], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $sev = $overdrawn ? 'warn' : 'info';
    $seal = agSealEvent($pdo, $activeTid, 'labor', $overdrawn ? 'advance_pin_override' : 'advance_logged', $sev, 'أمين الصندوق', "سلفة/مسحوبات ({$advType}) للعامل {$w['worker_name']} بمبلغ " . number_format($amt, 0) . " ج.س" . ($overdrawn ? ' (تجاوز معتمد بـ PIN)' : ''), $amt);
    $pdo->prepare("INSERT INTO labor_advances (tenant_id, worker_id, adv_date, adv_type, amount_sdg, overdrawn_approved, notes, seal_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$activeTid, $wid, $aDate, $advType, $amt, $overdrawn ? 1 : 0, $notes ?: null, $seal]);
    $aid = (int)$pdo->lastInsertId();
    $newBal = lbWorkerBalance($pdo, $activeTid, $wid);
    $resp = ['success' => true, 'advance_id' => $aid, 'new_due_now_sdg' => $newBal['net_due_now_sdg'], 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'labor', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 6. ATOMIC WEEKLY / THURSDAY PAY RUN SETTLEMENT (ADP Lock + WhatsApp Pay Slip + Manager PIN)
// ============================================================================
if ($action === 'settle_payroll') {
    $wid = (int)($jsonBody['worker_id'] ?? 0); // 0 = Settle ALL workers with open activity!
    $period = trim((string)($jsonBody['period_label'] ?? '')) ?: ('تصفية أسبوع ' . date('Y-m-d'));
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));
    $actor = trim((string)($jsonBody['actor'] ?? 'أمين الصندوق'));

    $check = agVerifyManagerPin($pdo, $activeTid, $pin);
    if (empty($check['valid'])) {
        echo json_encode(['success' => false, 'need_pin' => true, 'error' => '🔐 يلزم رمز المدير السري (Manager PIN) لاعتماد تصفية وصرفية الأجور!'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $targetWorkers = [];
    if ($wid > 0) {
        $st = $pdo->prepare("SELECT * FROM labor_workers WHERE id = ? AND tenant_id = ? LIMIT 1");
        $st->execute([$wid, $activeTid]);
        if ($r = $st->fetch(PDO::FETCH_ASSOC)) $targetWorkers[] = $r;
    } else {
        $st = $pdo->prepare("SELECT * FROM labor_workers WHERE tenant_id = ? ORDER BY id ASC");
        $st->execute([$activeTid]);
        $targetWorkers = $st->fetchAll(PDO::FETCH_ASSOC);
    }

    $slips = []; $totalDisbursed = 0.0;
    agRunAtomic($pdo, function() use ($pdo, $activeTid, $targetWorkers, $period, $actor, &$slips, &$totalDisbursed) {
        $runNo = 'PAY-' . date('ymd-His');
        foreach ($targetWorkers as $w) {
            $id = (int)$w['id'];
            // Lock open rows FOR UPDATE to prevent any concurrent double-payout!
            $pdo->prepare("SELECT id FROM labor_logs WHERE tenant_id = ? AND worker_id = ? AND settlement_id = 0 FOR UPDATE")->execute([$activeTid, $id]);
            $pdo->prepare("SELECT id FROM labor_advances WHERE tenant_id = ? AND worker_id = ? AND settlement_id = 0 FOR UPDATE")->execute([$activeTid, $id]);
            $bal = lbWorkerBalance($pdo, $activeTid, $id);
            if ($bal['unpaid_logs'] === 0 && $bal['open_advances_sdg'] <= 0) continue;

            $seal = agSealEvent($pdo, $activeTid, 'labor', 'payroll_settled', 'info', $actor, "تصفية صرفية {$runNo} للعامل {$w['worker_name']} ({$period}): مستحق " . number_format($bal['net_earned_sdg'], 0) . " - سلف " . number_format($bal['open_advances_sdg'], 0) . " = صافي " . number_format($bal['net_due_now_sdg'], 0) . " ج.س", max(0, $bal['net_due_now_sdg']));
            $pdo->prepare("INSERT INTO labor_settlements (tenant_id, run_no, worker_id, worker_name, period_label, logs_count, pieces_total, gross_earned_sdg, delay_penalties_sdg, advances_deducted_sdg, net_paid_sdg, actor_name, seal_hash)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([$activeTid, $runNo, $id, $w['worker_name'], $period, $bal['unpaid_logs'], $bal['pieces_good'], $bal['gross_earned_sdg'], $bal['delay_penalties_sdg'], $bal['open_advances_sdg'], $bal['net_due_now_sdg'], $actor, $seal]);
            $sid = (int)$pdo->lastInsertId();
            $pdo->prepare("UPDATE labor_logs SET settlement_id = ? WHERE tenant_id = ? AND worker_id = ? AND settlement_id = 0")->execute([$sid, $activeTid, $id]);
            $pdo->prepare("UPDATE labor_advances SET settlement_id = ? WHERE tenant_id = ? AND worker_id = ? AND settlement_id = 0")->execute([$sid, $activeTid, $id]);

            $waTxt = "👷 *قسيمة تصفية الأجور ({$runNo})*\nالعامل: *{$w['worker_name']}* ({$period})\n"
                   . "إجمالي الاستحقاق ({$bal['unpaid_logs']} سجل): " . number_format($bal['gross_earned_sdg'], 0) . " ج.س\n"
                   . ($bal['delay_penalties_sdg'] > 0 ? ("خصم تأخير الإنتاج: -" . number_format($bal['delay_penalties_sdg'], 0) . " ج.س\n") : '')
                   . "السُلف والمسحوبات المخصومة: -" . number_format($bal['open_advances_sdg'], 0) . " ج.س\n"
                   . "💰 *الصافي المستلم الآن:* *" . number_format($bal['net_due_now_sdg'], 0) . " ج.س*\n⛓️ ختم: #{$seal}";
            $slips[] = [
                'settlement_id' => $sid, 'run_no' => $runNo, 'worker_name' => $w['worker_name'],
                'net_paid_sdg' => $bal['net_due_now_sdg'], 'advances_deducted_sdg' => $bal['open_advances_sdg'],
                'wa_link' => ($w['phone'] !== '' ? ('https://wa.me/' . $w['phone']) : 'https://wa.me/') . '?text=' . rawurlencode($waTxt),
                'seal' => $seal
            ];
            $totalDisbursed += $bal['net_due_now_sdg'];
        }
    });

    if (empty($slips)) { echo json_encode(['success' => false, 'error' => 'لا توجد يوميات أو سُلف غير مصفّاة للصرف حالياً'], JSON_UNESCAPED_UNICODE); exit; }
    $resp = ['success' => true, 'settled_workers' => count($slips), 'total_net_paid_sdg' => round($totalDisbursed, 2), 'slips' => $slips];
    agSaveIdempotency($pdo, $activeTid, 'labor', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'error' => 'إجراء غير معروف في محرك يومياتي للعمالة والورش'], JSON_UNESCAPED_UNICODE);
