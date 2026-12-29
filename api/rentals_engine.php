<?php
// MAGAIEES ERP 2027 - Unified Atomic Property, Shops & Hourly/Daily Equipment Rentals Engine (11x1 AI)
// Synthesizes: AppFolio + Buildium + Yardi + Rentec + MRI + Ejar + Booqable + EZRentOut + Point of Rental + Rentman + Odoo Rental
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

// Zero-Clean Tenant-Isolated Rentals Tables (Zero demo rows!)
$stamp = sys_get_temp_dir() . '/magaies_rentals_v1.stamp';
if (!file_exists($stamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS rent_assets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            asset_code VARCHAR(50) NOT NULL,
            asset_name VARCHAR(180) NOT NULL,
            category ENUM('shop','apartment','warehouse','equipment','vehicle') NOT NULL DEFAULT 'shop',
            location_label VARCHAR(160) NOT NULL DEFAULT '',
            billing_unit ENUM('hour','day','week','month','year') NOT NULL DEFAULT 'month',
            rate_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            deposit_default_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            purchase_cost_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            meter_reading VARCHAR(80) NOT NULL DEFAULT '',
            status ENUM('available','rented','maintenance') NOT NULL DEFAULT 'available',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_ra_t_code (tenant_id, asset_code),
            INDEX idx_ra_t (tenant_id, status, category)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS rent_contracts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            contract_no VARCHAR(60) NOT NULL,
            asset_id INT NOT NULL,
            tenant_name VARCHAR(180) NOT NULL,
            tenant_phone VARCHAR(40) NOT NULL DEFAULT '',
            tenant_id_doc VARCHAR(80) NOT NULL DEFAULT '',
            billing_unit ENUM('hour','day','week','month','year') NOT NULL DEFAULT 'month',
            rate_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            units_booked DECIMAL(10,2) NOT NULL DEFAULT 1.00,
            base_total_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            deposit_held_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            start_dt DATETIME NOT NULL,
            end_dt DATETIME NOT NULL,
            checkout_condition VARCHAR(240) NOT NULL DEFAULT 'سليم 100%',
            checkout_meter VARCHAR(80) NOT NULL DEFAULT '',
            paid_rent_sdg DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            overtime_fee_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            damage_fee_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            utilities_fee_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            deposit_refunded_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            status ENUM('active','returned_closed','cancelled') NOT NULL DEFAULT 'active',
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            closed_at DATETIME NULL,
            INDEX idx_rc_t (tenant_id, status, end_dt),
            INDEX idx_rc_a (tenant_id, asset_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS rent_payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            contract_id INT NOT NULL,
            pay_type ENUM('rent_installment','deposit_in','overtime_damage','deposit_refund') NOT NULL DEFAULT 'rent_installment',
            amount_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            receipt_no VARCHAR(80) NOT NULL DEFAULT '',
            pay_date DATE NOT NULL,
            notes VARCHAR(220) NULL,
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_rp_t_c (tenant_id, contract_id),
            INDEX idx_rp_rcpt (tenant_id, receipt_no)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stamp, (string)time());
    } catch (Throwable $e) {}
}

function rnLoadUsdRate($pdo, $tid) {
    try {
        $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, ?, ?) LIMIT 1");
        $st->execute(['tenant_' . $tid . '_usd_rate', 'tenant_' . $tid . '_exchange_rate', 'usd_rate']);
        $v = (float)$st->fetchColumn();
        return ($v > 1) ? $v : 2500.0;
    } catch (Throwable $e) { return 2500.0; }
}

// ============================================================================
// 1. BOOTSTRAP — Full Property & Equipment Rentals AI Dashboard
// ============================================================================
if ($action === 'bootstrap') {
    $usdRate = rnLoadUsdRate($pdo, $activeTid);
    $stA = $pdo->prepare("SELECT * FROM rent_assets WHERE tenant_id = ? ORDER BY id DESC");
    $stA->execute([$activeTid]);
    $assets = $stA->fetchAll(PDO::FETCH_ASSOC);

    // Revenue per asset for Rentman ROI %
    $revByAsset = [];
    $stRev = $pdo->prepare("SELECT asset_id, COUNT(*) AS cnt, COALESCE(SUM(paid_rent_sdg),0) AS tot_rev FROM rent_contracts WHERE tenant_id = ? AND status <> 'cancelled' GROUP BY asset_id");
    $stRev->execute([$activeTid]);
    while ($r = $stRev->fetch(PDO::FETCH_ASSOC)) $revByAsset[(int)$r['asset_id']] = $r;

    $availCnt = 0; $rentedCnt = 0; $maintCnt = 0;
    foreach ($assets as &$a) {
        if ($a['status'] === 'available') $availCnt++;
        elseif ($a['status'] === 'rented') $rentedCnt++;
        else $maintCnt++;
        $rv = $revByAsset[(int)$a['id']] ?? ['cnt' => 0, 'tot_rev' => 0];
        $a['contracts_count'] = (int)$rv['cnt'];
        $a['lifetime_rev_sdg'] = round((float)$rv['tot_rev'], 2);
        $a['roi_pct'] = ((float)$a['purchase_cost_sdg'] > 0) ? round(((float)$rv['tot_rev'] / (float)$a['purchase_cost_sdg']) * 100, 1) : 0.0;
    }
    unset($a);

    $stC = $pdo->prepare("SELECT c.*, a.asset_code, a.asset_name, a.category FROM rent_contracts c LEFT JOIN rent_assets a ON a.id = c.asset_id WHERE c.tenant_id = ? ORDER BY c.status ASC, c.end_dt ASC LIMIT 80");
    $stC->execute([$activeTid]);
    $contracts = $stC->fetchAll(PDO::FETCH_ASSOC);

    $nowTs = time();
    $totDue = 0.0; $totDepositHeld = 0.0; $expiringSoon = 0; $overdueCnt = 0; $totCollected = 0.0;
    foreach ($contracts as &$c) {
        $totBilled = round((float)$c['base_total_sdg'] + (float)$c['overtime_fee_sdg'] + (float)$c['damage_fee_sdg'] + (float)$c['utilities_fee_sdg'], 2);
        $rem = max(0.0, round($totBilled - (float)$c['paid_rent_sdg'], 2));
        $endTs = strtotime((string)$c['end_dt']);
        $diffHours = round(($endTs - $nowTs) / 3600, 1);
        $diffDays = (int)floor(($endTs - $nowTs) / 86400);
        $isActive = ($c['status'] === 'active');
        $isOverdue = ($isActive && $endTs < $nowTs);
        $isExpiringSoon = ($isActive && !$isOverdue && (($c['billing_unit'] === 'hour' && $diffHours <= 4) || ($c['billing_unit'] !== 'hour' && $diffDays <= 30)));

        $c['total_billed_sdg'] = $totBilled;
        $c['remaining_due_sdg'] = $rem;
        $c['days_left'] = $diffDays;
        $c['hours_left'] = $diffHours;
        $c['is_overdue'] = $isOverdue;
        $c['is_expiring_soon'] = $isExpiringSoon;

        $waTxt = $isOverdue
            ? ("⚠️ *إشعار انتهاء/تأخر عقد إيجار ({$c['contract_no']})*\nالأخ {$c['tenant_name']}، انتهت مدة إيجار ({$c['asset_name']}) بتاريخ {$c['end_dt']}. المتبقي: " . number_format($rem, 0) . " ج.س. يرجى التسوية أو التجديد العاجل.")
            : ("🔑 *تذكير عقد إيجار ({$c['contract_no']})*\nالأخ {$c['tenant_name']}، نذكّركم بقرب استحقاق/انتهاء ({$c['asset_name']}) بتاريخ {$c['end_dt']}. المتبقي: " . number_format($rem, 0) . " ج.س.");
        $c['wa_link'] = ($c['tenant_phone'] !== '' ? ('https://wa.me/' . $c['tenant_phone']) : 'https://wa.me/') . '?text=' . rawurlencode($waTxt);

        $totCollected += (float)$c['paid_rent_sdg'];
        if ($isActive) {
            $totDue += $rem;
            $totDepositHeld += (float)$c['deposit_held_sdg'];
            if ($isOverdue) $overdueCnt++;
            elseif ($isExpiringSoon) $expiringSoon++;
        }
    }
    unset($c);

    $stP = $pdo->prepare("SELECT p.*, c.contract_no, c.tenant_name FROM rent_payments p LEFT JOIN rent_contracts c ON c.id = p.contract_id WHERE p.tenant_id = ? ORDER BY p.id DESC LIMIT 40");
    $stP->execute([$activeTid]);
    $payments = $stP->fetchAll(PDO::FETCH_ASSOC);

    $alerts = [];
    try {
        $stG = $pdo->prepare("SELECT event_type, severity, actor_name, amount_sdg, details, seal_hash, created_at FROM magaies_atomic_gov_chain WHERE tenant_id = ? AND module_name = 'rentals' ORDER BY id DESC LIMIT 20");
        $stG->execute([$activeTid]);
        $alerts = $stG->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}

    $occPct = count($assets) > 0 ? round(($rentedCnt / count($assets)) * 100, 1) : 0.0;
    echo json_encode([
        'success' => true,
        'usd_rate' => $usdRate,
        'kpis' => [
            'assets_count' => count($assets),
            'available_count' => $availCnt,
            'rented_count' => $rentedCnt,
            'occupancy_pct' => $occPct,
            'overdue_count' => $overdueCnt,
            'expiring_soon_count' => $expiringSoon,
            'total_due_sdg' => round($totDue, 2),
            'deposits_held_sdg' => round($totDepositHeld, 2),
            'total_collected_sdg' => round($totCollected, 2)
        ],
        'assets' => $assets,
        'contracts' => $contracts,
        'payments' => $payments,
        'gov_alerts' => $alerts
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Idempotency guard
$txUuid = trim((string)($jsonBody['tx_uuid'] ?? ''));
if ($method === 'POST' && $txUuid !== '') {
    $cached = agCheckIdempotency($pdo, $activeTid, 'rentals', $txUuid);
    if ($cached) { echo json_encode($cached, JSON_UNESCAPED_UNICODE); exit; }
}

// ============================================================================
// 2. SAVE PROPERTY / SHOP / APARTMENT / EQUIPMENT ASSET
// ============================================================================
if ($action === 'save_asset') {
    $code = trim((string)($jsonBody['asset_code'] ?? ''));
    $name = trim((string)($jsonBody['asset_name'] ?? ''));
    $rate = (float)($jsonBody['rate_sdg'] ?? 0);
    if ($code === '' || $name === '' || $rate <= 0) { echo json_encode(['success' => false, 'error' => 'أدخل كود واسم العقار أو المعدة وسعر الإيجار الصحيح'], JSON_UNESCAPED_UNICODE); exit; }
    $cat = in_array((string)($jsonBody['category'] ?? 'shop'), ['shop','apartment','warehouse','equipment','vehicle'], true) ? (string)$jsonBody['category'] : 'shop';
    $unit = in_array((string)($jsonBody['billing_unit'] ?? 'month'), ['hour','day','week','month','year'], true) ? (string)$jsonBody['billing_unit'] : 'month';
    $loc = trim((string)($jsonBody['location_label'] ?? ''));
    $dep = max(0.0, (float)($jsonBody['deposit_default_sdg'] ?? 0));
    $pcost = max(0.0, (float)($jsonBody['purchase_cost_sdg'] ?? 0));
    $meter = trim((string)($jsonBody['meter_reading'] ?? ''));

    $pdo->prepare("INSERT INTO rent_assets (tenant_id, asset_code, asset_name, category, location_label, billing_unit, rate_sdg, deposit_default_sdg, purchase_cost_sdg, meter_reading)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE asset_name=VALUES(asset_name), category=VALUES(category), location_label=VALUES(location_label), billing_unit=VALUES(billing_unit), rate_sdg=VALUES(rate_sdg), deposit_default_sdg=VALUES(deposit_default_sdg), purchase_cost_sdg=VALUES(purchase_cost_sdg), meter_reading=VALUES(meter_reading)")
        ->execute([$activeTid, $code, $name, $cat, $loc, $unit, $rate, $dep, $pcost, $meter]);
    $stId = $pdo->prepare("SELECT id FROM rent_assets WHERE tenant_id = ? AND asset_code = ? LIMIT 1");
    $stId->execute([$activeTid, $code]);
    $aid = (int)$stId->fetchColumn();
    $seal = agSealEvent($pdo, $activeTid, 'rentals', 'asset_registered', 'info', 'مدير الأملاك', "تسجيل أصل للإيجار: {$name} ({$code}) بسعر " . number_format($rate, 0) . " ج.س / {$unit}", 0);
    $resp = ['success' => true, 'asset_id' => $aid, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'rentals', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 3. CREATE RENTAL CONTRACT WITH BOOQABLE DOUBLE-BOOKING HARD BLOCK (ACID FOR UPDATE)
// ============================================================================
if ($action === 'create_contract') {
    $aid = (int)($jsonBody['asset_id'] ?? 0);
    $tName = trim((string)($jsonBody['tenant_name'] ?? ''));
    $tPhone = preg_replace('/[^\d]/', '', (string)($jsonBody['tenant_phone'] ?? ''));
    $tDoc = trim((string)($jsonBody['tenant_id_doc'] ?? ''));
    $units = max(0.5, (float)($jsonBody['units_booked'] ?? 1));
    $dep = max(0.0, (float)($jsonBody['deposit_held_sdg'] ?? 0));
    $initPaid = max(0.0, (float)($jsonBody['initial_paid_sdg'] ?? 0));
    $cond = trim((string)($jsonBody['checkout_condition'] ?? 'سليم 100%')) ?: 'سليم 100%';
    $meter = trim((string)($jsonBody['checkout_meter'] ?? ''));
    $startStr = trim((string)($jsonBody['start_dt'] ?? '')) ?: date('Y-m-d H:i:s');
    $endStr = trim((string)($jsonBody['end_dt'] ?? ''));

    if ($aid <= 0 || $tName === '') { echo json_encode(['success' => false, 'error' => 'اختر الأصل/المعدة وأدخل اسم المستأجر'], JSON_UNESCAPED_UNICODE); exit; }

    $cid = 0; $cNo = 'RNT-' . date('ymd-His'); $seal = ''; $baseTot = 0.0;
    try {
        agRunAtomic($pdo, function() use ($pdo, $activeTid, $aid, $tName, $tPhone, $tDoc, $units, $dep, $initPaid, $cond, $meter, $startStr, $endStr, $jsonBody, $cNo, &$cid, &$seal, &$baseTot) {
            $stA = $pdo->prepare("SELECT * FROM rent_assets WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
            $stA->execute([$aid, $activeTid]);
            $asset = $stA->fetch(PDO::FETCH_ASSOC);
            if (!$asset) throw new RuntimeException('الأصل أو المعدة غير موجودة');

            // BOOQABLE DOUBLE-BOOKING HARD BLOCK!
            if ($asset['status'] !== 'available') {
                $sErr = agSealEvent($pdo, $activeTid, 'rentals', 'double_booking_blocked', 'critical', 'موظف التأجير', "🛑 حظر تأجير مزدوج (Booqable): محاولة تأجير ({$asset['asset_name']}) وحالتها ({$asset['status']}) للمستأجر {$tName}!", 0);
                throw new DomainException("🛑 حظر التأجير المزدوج: ({$asset['asset_name']}) غير متاحة حالياً ({$asset['status']})!|{$sErr}");
            }

            $unit = in_array((string)($jsonBody['billing_unit'] ?? $asset['billing_unit']), ['hour','day','week','month','year'], true) ? (string)($jsonBody['billing_unit'] ?? $asset['billing_unit']) : (string)$asset['billing_unit'];
            $rate = ((float)($jsonBody['rate_sdg'] ?? 0) > 0) ? (float)$jsonBody['rate_sdg'] : (float)$asset['rate_sdg'];
            $baseTot = round($rate * $units, 2);

            $stTs = strtotime($startStr) ?: time();
            if ($endStr === '') {
                $mult = ['hour' => 3600, 'day' => 86400, 'week' => 604800, 'month' => 2592000, 'year' => 31536000][$unit] ?? 86400;
                $endStr = date('Y-m-d H:i:s', $stTs + (int)round($units * $mult));
            }
            $startNorm = date('Y-m-d H:i:s', $stTs);
            $endNorm = date('Y-m-d H:i:s', strtotime($endStr) ?: ($stTs + 86400));

            $seal = agSealEvent($pdo, $activeTid, 'rentals', 'contract_opened', 'info', 'إدارة الإيجارات', "عقد إيجار {$cNo} ({$asset['asset_name']}) للمستأجر {$tName} | {$units} {$unit} = " . number_format($baseTot, 0) . " ج.س | تأمين " . number_format($dep, 0), $baseTot);
            $pdo->prepare("INSERT INTO rent_contracts (tenant_id, contract_no, asset_id, tenant_name, tenant_phone, tenant_id_doc, billing_unit, rate_sdg, units_booked, base_total_sdg, deposit_held_sdg, start_dt, end_dt, checkout_condition, checkout_meter, paid_rent_sdg, seal_hash)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([$activeTid, $cNo, $aid, $tName, $tPhone, $tDoc, $unit, $rate, $units, $baseTot, $dep, $startNorm, $endNorm, $cond, $meter, $initPaid, $seal]);
            $cid = (int)$pdo->lastInsertId();
            $pdo->prepare("UPDATE rent_assets SET status = 'rented' WHERE id = ? AND tenant_id = ?")->execute([$aid, $activeTid]);

            if ($dep > 0) {
                $pdo->prepare("INSERT INTO rent_payments (tenant_id, contract_id, pay_type, amount_sdg, pay_date, notes, seal_hash) VALUES (?, ?, 'deposit_in', ?, CURDATE(), 'وديعة تأمين عقد', ?)")
                    ->execute([$activeTid, $cid, $dep, $seal]);
            }
            if ($initPaid > 0) {
                $pdo->prepare("INSERT INTO rent_payments (tenant_id, contract_id, pay_type, amount_sdg, pay_date, notes, seal_hash) VALUES (?, ?, 'rent_installment', ?, CURDATE(), 'دفعة مقدمة عند التعاقد', ?)")
                    ->execute([$activeTid, $cid, $initPaid, $seal]);
            }
        });
    } catch (DomainException $de) {
        $parts = explode('|', $de->getMessage());
        echo json_encode(['success' => false, 'blocked' => true, 'reason' => 'double_booking', 'error' => $parts[0], 'seal' => $parts[1] ?? ''], JSON_UNESCAPED_UNICODE);
        exit;
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $resp = ['success' => true, 'contract_id' => $cid, 'contract_no' => $cNo, 'base_total_sdg' => $baseTot, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'rentals', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 4. COLLECT RENT INSTALLMENT (Duplicate Receipt Guard + ACID Update)
// ============================================================================
if ($action === 'collect_payment') {
    $cid = (int)($jsonBody['contract_id'] ?? 0);
    $amt = (float)($jsonBody['amount_sdg'] ?? 0);
    $rcpt = trim((string)($jsonBody['receipt_no'] ?? ''));
    $notes = trim((string)($jsonBody['notes'] ?? 'تحصيل دفعة إيجار'));
    if ($cid <= 0 || $amt <= 0) { echo json_encode(['success' => false, 'error' => 'اختر العقد وأدخل المبلغ الصحيح'], JSON_UNESCAPED_UNICODE); exit; }

    if ($rcpt !== '') {
        $stDup = $pdo->prepare("SELECT id FROM rent_payments WHERE tenant_id = ? AND receipt_no = ? LIMIT 1");
        $stDup->execute([$activeTid, $rcpt]);
        if ($stDup->fetchColumn()) {
            $seal = agSealEvent($pdo, $activeTid, 'rentals', 'duplicate_rent_receipt_blocked', 'critical', 'أمين الصندوق', "🛑 حظر تكرار إيصال تحصيل إيجار ({$rcpt})!", $amt);
            echo json_encode(['success' => false, 'blocked' => true, 'reason' => 'duplicate_receipt', 'error' => "🛑 رقم إيصال الإيجار ({$rcpt}) مستخدم مسبقاً!", 'seal' => $seal], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $stC = $pdo->prepare("SELECT * FROM rent_contracts WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stC->execute([$cid, $activeTid]);
    $c = $stC->fetch(PDO::FETCH_ASSOC);
    if (!$c) { echo json_encode(['success' => false, 'error' => 'العقد غير موجود'], JSON_UNESCAPED_UNICODE); exit; }

    $seal = '';
    agRunAtomic($pdo, function() use ($pdo, $activeTid, $cid, $c, $amt, $rcpt, $notes, &$seal) {
        $seal = agSealEvent($pdo, $activeTid, 'rentals', 'rent_collected', 'info', 'أمين الصندوق', "تحصيل إيجار {$c['contract_no']} من ({$c['tenant_name']}) بمبلغ " . number_format($amt, 0) . " ج.س", $amt);
        $pdo->prepare("UPDATE rent_contracts SET paid_rent_sdg = paid_rent_sdg + ?, seal_hash = ? WHERE id = ? AND tenant_id = ?")->execute([$amt, $seal, $cid, $activeTid]);
        $pdo->prepare("INSERT INTO rent_payments (tenant_id, contract_id, pay_type, amount_sdg, receipt_no, pay_date, notes, seal_hash) VALUES (?, ?, 'rent_installment', ?, ?, CURDATE(), ?, ?)")
            ->execute([$activeTid, $cid, $amt, $rcpt, $notes, $seal]);
    });
    $resp = ['success' => true, 'amount_sdg' => $amt, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'rentals', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 5. CHECK-IN / RETURN SETTLEMENT (EZRentOut Overtime + Point of Rental Damage + Buildium Deposit Refund + PIN Gate)
// ============================================================================
if ($action === 'settle_return') {
    $cid = (int)($jsonBody['contract_id'] ?? 0);
    $extraUnits = max(0.0, (float)($jsonBody['overtime_units'] ?? 0));
    $dmgFee = max(0.0, (float)($jsonBody['damage_fee_sdg'] ?? 0));
    $utilFee = max(0.0, (float)($jsonBody['utilities_fee_sdg'] ?? 0));
    $waiveFee = max(0.0, (float)($jsonBody['waive_discount_sdg'] ?? 0));
    $needsMaint = !empty($jsonBody['needs_maintenance']);
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));

    $stC = $pdo->prepare("SELECT * FROM rent_contracts WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stC->execute([$cid, $activeTid]);
    $c = $stC->fetch(PDO::FETCH_ASSOC);
    if (!$c || $c['status'] !== 'active') { echo json_encode(['success' => false, 'error' => 'العقد غير موجود أو مغلق مسبقاً'], JSON_UNESCAPED_UNICODE); exit; }

    // PIN Gate if waiving any rental/damage fee!
    if ($waiveFee > 0) {
        $check = agVerifyManagerPin($pdo, $activeTid, $pin);
        if (empty($check['valid'])) {
            echo json_encode(['success' => false, 'need_pin' => true, 'error' => '🔐 يلزم رمز المدير السري (Manager PIN) لاعتماد أي إعفاء أو خصم عند الإخلاء/الإرجاع!'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $overtimeFee = round($extraUnits * (float)$c['rate_sdg'], 2);
    $totalBilled = max(0.0, round((float)$c['base_total_sdg'] + $overtimeFee + $dmgFee + $utilFee - $waiveFee, 2));
    $unpaidBeforeDep = round($totalBilled - (float)$c['paid_rent_sdg'], 2);
    $depHeld = (float)$c['deposit_held_sdg'];
    // Buildium Deposit Offset: Positive refund = company returns cash to tenant; Negative = tenant still owes balance!
    $depositApplied = max(0.0, min($depHeld, $unpaidBeforeDep));
    $depositRefund = max(0.0, round($depHeld - $depositApplied, 2));
    $finalBalanceOwedByTenant = max(0.0, round($unpaidBeforeDep - $depositApplied, 2));
    $newAssetStatus = $needsMaint ? 'maintenance' : 'available';
    $seal = '';

    agRunAtomic($pdo, function() use ($pdo, $activeTid, $cid, $c, $overtimeFee, $dmgFee, $utilFee, $depositApplied, $depositRefund, $finalBalanceOwedByTenant, $newAssetStatus, &$seal) {
        $sev = ($dmgFee > 0 || $finalBalanceOwedByTenant > 0) ? 'warn' : 'info';
        $det = "إغلاق/إرجاع عقد {$c['contract_no']} ({$c['tenant_name']}): تأخير {$overtimeFee} + تلفيات {$dmgFee} + خدمات {$utilFee} | مسترد من التأمين: {$depositRefund} | متبقي على المستأجر: {$finalBalanceOwedByTenant}";
        $seal = agSealEvent($pdo, $activeTid, 'rentals', 'contract_returned_settled', $sev, 'إدارة الإيجارات', $det, $overtimeFee + $dmgFee + $utilFee);
        $pdo->prepare("UPDATE rent_contracts SET overtime_fee_sdg=?, damage_fee_sdg=?, utilities_fee_sdg=?, paid_rent_sdg=paid_rent_sdg+?, deposit_refunded_sdg=?, status='returned_closed', closed_at=NOW(), seal_hash=? WHERE id=? AND tenant_id=?")
            ->execute([$overtimeFee, $dmgFee, $utilFee, $depositApplied, $depositRefund, $seal, $cid, $activeTid]);
        $pdo->prepare("UPDATE rent_assets SET status = ? WHERE id = ? AND tenant_id = ?")->execute([$newAssetStatus, $c['asset_id'], $activeTid]);
        if ($depositRefund > 0) {
            $pdo->prepare("INSERT INTO rent_payments (tenant_id, contract_id, pay_type, amount_sdg, pay_date, notes, seal_hash) VALUES (?, ?, 'deposit_refund', ?, CURDATE(), 'رد متبقي وديعة التأمين بعد التصفية', ?)")
                ->execute([$activeTid, $cid, $depositRefund, $seal]);
        }
    });

    $resp = [
        'success' => true, 'contract_no' => $c['contract_no'], 'overtime_fee_sdg' => $overtimeFee,
        'deposit_applied_sdg' => $depositApplied, 'deposit_refund_sdg' => $depositRefund,
        'balance_owed_by_tenant_sdg' => $finalBalanceOwedByTenant, 'asset_new_status' => $newAssetStatus, 'seal' => $seal
    ];
    agSaveIdempotency($pdo, $activeTid, 'rentals', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'error' => 'إجراء غير معروف في محرك إيجاراتي'], JSON_UNESCAPED_UNICODE);
