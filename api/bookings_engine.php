<?php
/**
 * 📅 حجوزاتي — محرك الحجوزات والمواعيد المدفوعة والخدمات (20×1 AI Booking & Queue Engine)
 * Standalone Button & Engine | 100% Zero-Clean Tenant Isolated | ACID + FOR UPDATE + SHA-256 + Manager PIN
 * Covers: Clinics, Consultancies, Car Washes, Service Centers, Salons & Courts.
 * Features: Live ERP Customers Pull, Service Catalog (Duration + Buffer + Peak Price),
 * Multi-Resource Zero-Overlap HARD BLOCK, Walk-in Queue Token (#Q-001), Deposit Vault,
 * No-Show Strike Radar (Mandatory Deposit after >=2 No-Shows), Session Punch-Card Packages,
 * Technician/Doctor Commission Calculator, PIN-Gated Discounts/Refunds & WhatsApp Ready Alerts.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/atomic_governance_core.php';

if (session_status() === PHP_SESSION_NONE) @session_start();

function bkJson($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function bkEnsureTables($pdo) {
    static $done = false;
    if ($done) return;
    agEnsureTables($pdo);

    $pdo->exec("CREATE TABLE IF NOT EXISTS bk_services (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        tenant_id BIGINT NOT NULL,
        category VARCHAR(32) NOT NULL DEFAULT 'service_center',
        service_name VARCHAR(180) NOT NULL,
        duration_mins INT NOT NULL DEFAULT 30,
        buffer_mins INT NOT NULL DEFAULT 10,
        price_sdg DOUBLE NOT NULL DEFAULT 0,
        peak_price_sdg DOUBLE NOT NULL DEFAULT 0,
        deposit_required_sdg DOUBLE NOT NULL DEFAULT 0,
        commission_pct DOUBLE NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_bks_t (tenant_id, is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS bk_resources (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        tenant_id BIGINT NOT NULL,
        resource_name VARCHAR(160) NOT NULL,
        resource_type VARCHAR(32) NOT NULL DEFAULT 'provider',
        commission_pct DOUBLE NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_bkr_t (tenant_id, is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS bk_packages (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        tenant_id BIGINT NOT NULL,
        customer_key VARCHAR(120) NOT NULL DEFAULT '',
        customer_name VARCHAR(180) NOT NULL,
        customer_phone VARCHAR(60) NOT NULL DEFAULT '',
        package_name VARCHAR(180) NOT NULL,
        service_id BIGINT NULL,
        total_sessions INT NOT NULL DEFAULT 5,
        used_sessions INT NOT NULL DEFAULT 0,
        price_paid_sdg DOUBLE NOT NULL DEFAULT 0,
        expires_on DATE DEFAULT NULL,
        status VARCHAR(24) NOT NULL DEFAULT 'active',
        created_by VARCHAR(100) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_bkp_t (tenant_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS bk_appointments (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        tenant_id BIGINT NOT NULL,
        booking_mode VARCHAR(20) NOT NULL DEFAULT 'appointment',
        token_no VARCHAR(24) NOT NULL DEFAULT '',
        service_id BIGINT NOT NULL,
        resource_id BIGINT NULL,
        customer_key VARCHAR(120) NOT NULL DEFAULT '',
        customer_name VARCHAR(180) NOT NULL,
        customer_phone VARCHAR(60) NOT NULL DEFAULT '',
        intake_note VARCHAR(255) NOT NULL DEFAULT '',
        start_at DATETIME NOT NULL,
        end_at DATETIME NOT NULL,
        buffer_end_at DATETIME NOT NULL,
        is_peak TINYINT(1) NOT NULL DEFAULT 0,
        base_price_sdg DOUBLE NOT NULL DEFAULT 0,
        discount_sdg DOUBLE NOT NULL DEFAULT 0,
        deposit_sdg DOUBLE NOT NULL DEFAULT 0,
        paid_total_sdg DOUBLE NOT NULL DEFAULT 0,
        commission_sdg DOUBLE NOT NULL DEFAULT 0,
        package_id BIGINT NULL,
        status VARCHAR(24) NOT NULL DEFAULT 'booked',
        receipt_ref VARCHAR(80) NOT NULL DEFAULT '',
        notes TEXT NULL,
        created_by VARCHAR(100) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_bka_t (tenant_id, status, start_at),
        INDEX idx_bka_res (tenant_id, resource_id, start_at, buffer_end_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $done = true;
}

function bkNoShowCount($pdo, $tid, $ckey, $cphone) {
    if ($ckey === '' && $cphone === '') return 0;
    if ($ckey !== '') {
        $st = $pdo->prepare("SELECT COUNT(*) FROM bk_appointments WHERE tenant_id = ? AND status = 'no_show' AND customer_key = ?");
        $st->execute([$tid, $ckey]);
        return (int)$st->fetchColumn();
    }
    $st = $pdo->prepare("SELECT COUNT(*) FROM bk_appointments WHERE tenant_id = ? AND status = 'no_show' AND customer_phone = ?");
    $st->execute([$tid, $cphone]);
    return (int)$st->fetchColumn();
}

function bkBootstrap($pdo, $tid, $filterDate = '') {
    $fx = 2500.0;
    try {
        $gs = $pdo->prepare("SELECT setting_value FROM global_settings WHERE tenant_id = ? AND setting_key IN ('exchange_rate','usd_rate','dollar_rate') LIMIT 1");
        $gs->execute([$tid]);
        $v = (float)$gs->fetchColumn();
        if ($v > 10) $fx = $v;
    } catch (Throwable $e) {}

    $sts = $pdo->prepare("SELECT * FROM bk_services WHERE tenant_id = ? AND is_active = 1 ORDER BY id DESC");
    $sts->execute([$tid]);
    $services = $sts->fetchAll(PDO::FETCH_ASSOC);

    $str = $pdo->prepare("SELECT * FROM bk_resources WHERE tenant_id = ? AND is_active = 1 ORDER BY id DESC");
    $str->execute([$tid]);
    $resources = $str->fetchAll(PDO::FETCH_ASSOC);

    $stp = $pdo->prepare("SELECT * FROM bk_packages WHERE tenant_id = ? AND status = 'active' ORDER BY id DESC");
    $stp->execute([$tid]);
    $packages = $stp->fetchAll(PDO::FETCH_ASSOC);

    // Live ERP Customers list (zero duplication!)
    $erpCustomers = [];
    try {
        $stc = $pdo->prepare("SELECT id, data FROM customers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 200");
        $stc->execute([$tid]);
        while ($r = $stc->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($r['data'] ?? '{}', true);
            if (!is_array($d)) continue;
            $erpCustomers[] = [
                'customer_key' => 'cust_' . $r['id'],
                'name' => trim((string)($d['name'] ?? ('عميل #' . $r['id']))),
                'phone' => trim((string)($d['phone'] ?? $d['mobile'] ?? ''))
            ];
        }
    } catch (Throwable $e) {}

    $sql = "SELECT a.*, s.service_name, s.category AS service_category, r.resource_name
            FROM bk_appointments a
            LEFT JOIN bk_services s ON s.id = a.service_id
            LEFT JOIN bk_resources r ON r.id = a.resource_id
            WHERE a.tenant_id = ?";
    $params = [$tid];
    if ($filterDate !== '') {
        $sql .= " AND DATE(a.start_at) = ?";
        $params[] = $filterDate;
    }
    $sql .= " ORDER BY a.start_at DESC LIMIT 150";
    $sta = $pdo->prepare($sql);
    $sta->execute($params);
    $appointments = $sta->fetchAll(PDO::FETCH_ASSOC);

    $todayStr = date('Y-m-d');
    $todayCnt = 0; $inServiceCnt = 0; $waitingQueueCnt = 0; $noShowCnt = 0;
    $depositsHeld = 0.0; $revenueCollected = 0.0; $commissionsByRes = [];

    foreach ($appointments as &$a) {
        $net = max(0.0, (float)$a['base_price_sdg'] - (float)$a['discount_sdg']);
        $a['net_price_sdg'] = round($net, 2);
        $a['balance_due_sdg'] = round(max(0.0, $net - (float)$a['paid_total_sdg']), 2);
        if (substr($a['start_at'], 0, 10) === $todayStr && $a['status'] !== 'cancelled') $todayCnt++;
        if ($a['status'] === 'in_service') $inServiceCnt++;
        if ($a['booking_mode'] === 'walkin' && in_array($a['status'], ['booked','checked_in'], true)) $waitingQueueCnt++;
        if ($a['status'] === 'no_show') $noShowCnt++;
        if (in_array($a['status'], ['booked','checked_in','in_service'], true)) $depositsHeld += (float)$a['deposit_sdg'];
        if ($a['status'] === 'completed') {
            $revenueCollected += (float)$a['paid_total_sdg'];
            $rName = $a['resource_name'] ?: 'عام';
            if (!isset($commissionsByRes[$rName])) $commissionsByRes[$rName] = ['resource_name' => $rName, 'completed_count' => 0, 'revenue_sdg' => 0.0, 'commission_sdg' => 0.0];
            $commissionsByRes[$rName]['completed_count']++;
            $commissionsByRes[$rName]['revenue_sdg'] += (float)$a['paid_total_sdg'];
            $commissionsByRes[$rName]['commission_sdg'] += (float)$a['commission_sdg'];
        }
    }
    unset($a);

    return [
        'fx_rate' => $fx,
        'kpis' => [
            'services_count' => count($services),
            'resources_count' => count($resources),
            'bookings_today' => $todayCnt,
            'in_service_now' => $inServiceCnt,
            'walkin_waiting' => $waitingQueueCnt,
            'no_show_count' => $noShowCnt,
            'deposits_held_sdg' => round($depositsHeld, 2),
            'revenue_collected_sdg' => round($revenueCollected, 2),
            'active_packages' => count($packages)
        ],
        'services' => $services,
        'resources' => $resources,
        'packages' => $packages,
        'erp_customers' => $erpCustomers,
        'appointments' => $appointments,
        'commissions' => array_values($commissionsByRes)
    ];
}

try {
    $pdo = getDbConnection();
    bkEnsureTables($pdo);

    $raw = file_get_contents('php://input');
    $body = json_decode($raw ?: '{}', true);
    if (!is_array($body)) $body = [];
    if (PHP_SAPI === 'cli' && !empty($_REQUEST['__cli_body'])) {
        $cliBody = json_decode($_REQUEST['__cli_body'], true);
        if (is_array($cliBody)) $body = $cliBody;
    }

    $tid = (int)($_SESSION['tenant_id'] ?? 0);
    if ($tid <= 0 && PHP_SAPI === 'cli' && !empty($_REQUEST['__cli_tenant_id'])) {
        $tid = (int)$_REQUEST['__cli_tenant_id'];
    }
    if ($tid <= 0 && function_exists('resolveCurrentTenantId')) {
        $tid = (int)resolveCurrentTenantId($pdo, $body);
    }
    if ($tid <= 0) bkJson(['success' => false, 'error' => 'Unauthorized: Tenant session required'], 401);

    $actor = trim((string)($_SESSION['username'] ?? $_SESSION['user_name'] ?? 'admin'));

    $action = $_GET['action'] ?? ($body['action'] ?? 'bootstrap');
    if (function_exists('agEnforcePanicLockOnPost')) { agEnforcePanicLockOnPost($pdo, $tid, $_SERVER['REQUEST_METHOD'] ?? 'GET', (string)$action, [], [], ['bootstrap', 'status', 'summary']); }
    $txUuid = trim((string)($body['tx_uuid'] ?? ''));

    if ($action === 'bootstrap') {
        $fDate = trim((string)($_GET['date'] ?? ($body['date'] ?? '')));
        bkJson(['success' => true, 'data' => bkBootstrap($pdo, $tid, $fDate)]);
    }

    if ($txUuid !== '') {
        $cached = agCheckIdempotency($pdo, $tid, 'bookings', $txUuid);
        if ($cached !== null) bkJson($cached);
    }

    if ($action === 'add_service') {
        $name = trim((string)($body['service_name'] ?? ''));
        if ($name === '') bkJson(['success' => false, 'error' => 'يرجى إدخال اسم الخدمة'], 422);
        $cat  = trim((string)($body['category'] ?? 'service_center'));
        $dur  = max(5, (int)($body['duration_mins'] ?? 30));
        $buf  = max(0, (int)($body['buffer_mins'] ?? 10));
        $prc  = max(0.0, (float)($body['price_sdg'] ?? 0));
        $peak = max(0.0, (float)($body['peak_price_sdg'] ?? 0));
        $dep  = max(0.0, (float)($body['deposit_required_sdg'] ?? 0));
        $com  = max(0.0, min(100.0, (float)($body['commission_pct'] ?? 0)));

        $id = agRunAtomic($pdo, function() use ($pdo, $tid, $cat, $name, $dur, $buf, $prc, $peak, $dep, $com, $actor) {
            $pdo->prepare("INSERT INTO bk_services (tenant_id, category, service_name, duration_mins, buffer_mins, price_sdg, peak_price_sdg, deposit_required_sdg, commission_pct) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([$tid, $cat, $name, $dur, $buf, $prc, $peak, $dep, $com]);
            $newId = (int)$pdo->lastInsertId();
            agSealEvent($pdo, $tid, 'bookings', 'SERVICE_CREATED', 'info', $actor, ['service_id' => $newId, 'name' => $name, 'dur' => $dur], $prc);
            return $newId;
        });

        $resp = ['success' => true, 'service_id' => $id, 'data' => bkBootstrap($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'bookings', $txUuid, $resp);
        bkJson($resp);
    }

    if ($action === 'add_resource') {
        $name = trim((string)($body['resource_name'] ?? ''));
        if ($name === '') bkJson(['success' => false, 'error' => 'يرجى إدخال اسم المختص أو المنصة/الكرسي'], 422);
        $rtype = trim((string)($body['resource_type'] ?? 'provider'));
        $com   = max(0.0, min(100.0, (float)($body['commission_pct'] ?? 0)));

        $id = agRunAtomic($pdo, function() use ($pdo, $tid, $name, $rtype, $com, $actor) {
            $pdo->prepare("INSERT INTO bk_resources (tenant_id, resource_name, resource_type, commission_pct) VALUES (?, ?, ?, ?)")
                ->execute([$tid, $name, $rtype, $com]);
            $newId = (int)$pdo->lastInsertId();
            agSealEvent($pdo, $tid, 'bookings', 'RESOURCE_CREATED', 'info', $actor, ['resource_id' => $newId, 'name' => $name], 0);
            return $newId;
        });

        $resp = ['success' => true, 'resource_id' => $id, 'data' => bkBootstrap($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'bookings', $txUuid, $resp);
        bkJson($resp);
    }

    if ($action === 'sell_package') {
        $cname = trim((string)($body['customer_name'] ?? ''));
        $pname = trim((string)($body['package_name'] ?? ''));
        $sess  = max(1, (int)($body['total_sessions'] ?? 5));
        $paid  = max(0.0, (float)($body['price_paid_sdg'] ?? 0));
        if ($cname === '' || $pname === '') bkJson(['success' => false, 'error' => 'يرجى إدخال اسم العميل والباقة'], 422);
        $ckey  = trim((string)($body['customer_key'] ?? ''));
        $phone = trim((string)($body['customer_phone'] ?? ''));
        $sid   = !empty($body['service_id']) ? (int)$body['service_id'] : null;
        $exp   = !empty($body['expires_on']) ? trim((string)$body['expires_on']) : date('Y-m-d', strtotime('+90 days'));

        $id = agRunAtomic($pdo, function() use ($pdo, $tid, $ckey, $cname, $phone, $pname, $sid, $sess, $paid, $exp, $actor) {
            $pdo->prepare("INSERT INTO bk_packages (tenant_id, customer_key, customer_name, customer_phone, package_name, service_id, total_sessions, price_paid_sdg, expires_on, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([$tid, $ckey, $cname, $phone, $pname, $sid, $sess, $paid, $exp, $actor]);
            $newId = (int)$pdo->lastInsertId();
            agSealEvent($pdo, $tid, 'bookings', 'PACKAGE_SOLD', 'info', $actor, ['package_id' => $newId, 'customer' => $cname, 'sessions' => $sess], $paid);
            return $newId;
        });

        $resp = ['success' => true, 'package_id' => $id, 'data' => bkBootstrap($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'bookings', $txUuid, $resp);
        bkJson($resp);
    }

    if ($action === 'create_booking') {
        $sid   = (int)($body['service_id'] ?? 0);
        $rid   = !empty($body['resource_id']) ? (int)$body['resource_id'] : null;
        $cname = trim((string)($body['customer_name'] ?? ''));
        if ($sid <= 0 || $cname === '') bkJson(['success' => false, 'error' => 'يرجى اختيار الخدمة واسم العميل'], 422);

        $mode   = ($body['booking_mode'] ?? 'appointment') === 'walkin' ? 'walkin' : 'appointment';
        $ckey   = trim((string)($body['customer_key'] ?? ''));
        $cphone = trim((string)($body['customer_phone'] ?? ''));
        $intake = trim((string)($body['intake_note'] ?? ''));
        $startRaw = trim((string)($body['start_at'] ?? date('Y-m-d H:i:s')));
        $startTs = strtotime($startRaw);
        if ($startTs === false) bkJson(['success' => false, 'error' => 'وقت الحجز غير صالح'], 422);
        $isPeak = !empty($body['is_peak']) ? 1 : 0;
        $dep    = max(0.0, (float)($body['deposit_sdg'] ?? 0));
        $disc   = max(0.0, (float)($body['discount_sdg'] ?? 0));
        $pkgId  = !empty($body['package_id']) ? (int)$body['package_id'] : null;
        $notes  = trim((string)($body['notes'] ?? ''));

        // PIN Gate on Discount
        if ($disc > 0) {
            $pinCheck = agVerifyManagerPin($pdo, $tid, (string)($body['manager_pin'] ?? ''));
            if (empty($pinCheck['valid'])) {
                agSealEvent($pdo, $tid, 'bookings', 'UNAUTHORIZED_DISCOUNT', 'critical', $actor, ['customer' => $cname, 'discount' => $disc], $disc);
                bkJson(['success' => false, 'error' => 'حظر حوكمة: منح خصم على الحجز يتطلب رمز المدير (Manager PIN)!'], 403);
            }
        }

        $res = agRunAtomic($pdo, function() use ($pdo, $tid, $sid, $rid, $mode, $ckey, $cname, $cphone, $intake, $startTs, $isPeak, $dep, $disc, $pkgId, $notes, $actor) {
            $stS = $pdo->prepare("SELECT * FROM bk_services WHERE id = ? AND tenant_id = ? LIMIT 1");
            $stS->execute([$sid, $tid]);
            $svc = $stS->fetch(PDO::FETCH_ASSOC);
            if (!$svc) throw new RuntimeException('الخدمة غير موجودة');

            // No-Show Strike Radar: >= 2 past no-shows require mandatory deposit unless covered by prepaid package!
            $strikes = bkNoShowCount($pdo, $tid, $ckey, $cphone);
            $minDep = (float)$svc['deposit_required_sdg'];
            if ($pkgId === null && $strikes >= 2 && $dep <= 0) {
                agSealEvent($pdo, $tid, 'bookings', 'NOSHOW_DEPOSIT_REQUIRED', 'warn', $actor, ['customer' => $cname, 'strikes' => $strikes], 0);
                throw new RuntimeException("رادار الغياب (No-Show Shield): العميل تغيّب {$strikes} مرات سابقاً — يُحظر الحجز دون عربون مسبق!");
            }
            if ($pkgId === null && $minDep > 0 && $dep < $minDep) {
                throw new RuntimeException('هذه الخدمة تتطلب عربوناً إلزامياً لا يقل عن ' . number_format($minDep, 0) . ' ج.س');
            }

            $dur = (int)$svc['duration_mins'];
            $buf = (int)$svc['buffer_mins'];
            $startStr = date('Y-m-d H:i:s', $startTs);
            $endStr   = date('Y-m-d H:i:s', $startTs + ($dur * 60));
            $bufEnd   = date('Y-m-d H:i:s', $startTs + (($dur + $buf) * 60));

            // Strict Resource Zero-Overlap Lock (ACID FOR UPDATE) including Buffer Time!
            if ($rid !== null && $mode === 'appointment') {
                $chk = $pdo->prepare("SELECT id, customer_name, start_at, buffer_end_at FROM bk_appointments
                    WHERE tenant_id = ? AND resource_id = ? AND status IN ('booked','checked_in','in_service')
                    AND start_at < ? AND buffer_end_at > ? LIMIT 1 FOR UPDATE");
                $chk->execute([$tid, $rid, $bufEnd, $startStr]);
                if ($cf = $chk->fetch(PDO::FETCH_ASSOC)) {
                    throw new RuntimeException("حظر حجز مزدوج (Zero-Overlap): المورد/المختص محجوز للعميل «{$cf['customer_name']}» حتى {$cf['buffer_end_at']} (شامل زمن التجهيز)!");
                }
            }

            // Package Session Deduction (Atomic FOR UPDATE)
            $basePrice = ($isPeak && (float)$svc['peak_price_sdg'] > 0) ? (float)$svc['peak_price_sdg'] : (float)$svc['price_sdg'];
            $paidInit = $dep;
            if ($pkgId !== null) {
                $stP = $pdo->prepare("SELECT * FROM bk_packages WHERE id = ? AND tenant_id = ? AND status = 'active' FOR UPDATE");
                $stP->execute([$pkgId, $tid]);
                $pkg = $stP->fetch(PDO::FETCH_ASSOC);
                if (!$pkg) throw new RuntimeException('الباقة غير موجودة أو منتهية');
                if ((int)$pkg['used_sessions'] >= (int)$pkg['total_sessions']) {
                    throw new RuntimeException('حظر حوكمة: رصيد جلسات الباقة (' . $pkg['package_name'] . ') مستنفد بالكامل!');
                }
                $newUsed = (int)$pkg['used_sessions'] + 1;
                $newPStat = ($newUsed >= (int)$pkg['total_sessions']) ? 'exhausted' : 'active';
                $pdo->prepare("UPDATE bk_packages SET used_sessions = ?, status = ? WHERE id = ? AND tenant_id = ?")
                    ->execute([$newUsed, $newPStat, $pkgId, $tid]);
                $basePrice = 0.0; $paidInit = 0.0;
            }

            // Queue Token for Walk-ins (Q-001, Q-002...)
            $token = '';
            if ($mode === 'walkin') {
                $stQ = $pdo->prepare("SELECT COUNT(*) FROM bk_appointments WHERE tenant_id = ? AND booking_mode = 'walkin' AND DATE(start_at) = DATE(?) FOR UPDATE");
                $stQ->execute([$tid, $startStr]);
                $qNum = (int)$stQ->fetchColumn() + 1;
                $token = 'Q-' . str_pad((string)$qNum, 3, '0', STR_PAD_LEFT);
            }

            // Commission % (resource overrides service if > 0)
            $comPct = (float)$svc['commission_pct'];
            if ($rid !== null) {
                $stR = $pdo->prepare("SELECT commission_pct FROM bk_resources WHERE id = ? AND tenant_id = ? LIMIT 1");
                $stR->execute([$rid, $tid]);
                $rCom = (float)$stR->fetchColumn();
                if ($rCom > 0) $comPct = $rCom;
            }
            $net = max(0.0, $basePrice - $disc);
            $commAmt = round($net * ($comPct / 100.0), 2);

            $pdo->prepare("INSERT INTO bk_appointments (tenant_id, booking_mode, token_no, service_id, resource_id, customer_key, customer_name, customer_phone, intake_note, start_at, end_at, buffer_end_at, is_peak, base_price_sdg, discount_sdg, deposit_sdg, paid_total_sdg, commission_sdg, package_id, status, notes, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'booked', ?, ?)")
                ->execute([$tid, $mode, $token, $sid, $rid, $ckey, $cname, $cphone, $intake, $startStr, $endStr, $bufEnd, $isPeak, $basePrice, $disc, $dep, $paidInit, $commAmt, $pkgId, $notes, $actor]);
            $newId = (int)$pdo->lastInsertId();
            agSealEvent($pdo, $tid, 'bookings', 'BOOKING_CREATED', 'info', $actor, ['booking_id' => $newId, 'mode' => $mode, 'token' => $token, 'customer' => $cname, 'start' => $startStr], $dep);
            return ['booking_id' => $newId, 'token_no' => $token, 'net_price_sdg' => $net, 'commission_sdg' => $commAmt];
        });

        $resp = ['success' => true, 'booking' => $res, 'data' => bkBootstrap($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'bookings', $txUuid, $resp);
        bkJson($resp);
    }

    if ($action === 'update_status') {
        $bid  = (int)($body['booking_id'] ?? 0);
        $stat = trim((string)($body['status'] ?? 'completed'));
        $allowed = ['checked_in','in_service','completed','no_show','cancelled'];
        if ($bid <= 0 || !in_array($stat, $allowed, true)) bkJson(['success' => false, 'error' => 'حالة حجز غير صالحة'], 422);

        $payAmt = max(0.0, (float)($body['collect_payment_sdg'] ?? 0));
        $ref    = trim((string)($body['receipt_ref'] ?? ''));
        $refund = !empty($body['refund_deposit']);

        if ($stat === 'cancelled' && $refund) {
            $pinCheck = agVerifyManagerPin($pdo, $tid, (string)($body['manager_pin'] ?? ''));
            if (empty($pinCheck['valid'])) {
                agSealEvent($pdo, $tid, 'bookings', 'UNAUTHORIZED_DEPOSIT_REFUND', 'critical', $actor, ['booking_id' => $bid], 0);
                bkJson(['success' => false, 'error' => 'حظر حوكمة: رد العربون عند الإلغاء يتطلب رمز المدير (Manager PIN)!'], 403);
            }
        }

        agRunAtomic($pdo, function() use ($pdo, $tid, $bid, $stat, $payAmt, $ref, $refund, $actor) {
            $st = $pdo->prepare("SELECT * FROM bk_appointments WHERE id = ? AND tenant_id = ? FOR UPDATE");
            $st->execute([$bid, $tid]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) throw new RuntimeException('الحجز غير موجود');

            if ($ref !== '') {
                $dup = $pdo->prepare("SELECT id FROM bk_appointments WHERE tenant_id = ? AND receipt_ref = ? AND id <> ? LIMIT 1");
                $dup->execute([$tid, $ref, $bid]);
                if ($dup->fetchColumn()) throw new RuntimeException('حظر تكرار الإيصال: رقم الإيصال (' . $ref . ') مستخدم بالفعل!');
            }

            $net = max(0.0, (float)$row['base_price_sdg'] - (float)$row['discount_sdg']);
            $newPaid = (float)$row['paid_total_sdg'] + $payAmt;
            if ($stat === 'completed' && $payAmt == 0 && $row['package_id'] === null && $newPaid < $net) {
                $newPaid = $net; // Auto-settle remaining balance on checkout if not specified
            }
            if ($stat === 'cancelled' && $refund) {
                $newPaid = 0.0;
            }

            $pdo->prepare("UPDATE bk_appointments SET status = ?, paid_total_sdg = ?, receipt_ref = IF(? <> '', ?, receipt_ref) WHERE id = ? AND tenant_id = ?")
                ->execute([$stat, $newPaid, $ref, $ref, $bid, $tid]);
            $sev = ($stat === 'no_show' || ($stat === 'cancelled' && $refund)) ? 'warn' : 'info';
            agSealEvent($pdo, $tid, 'bookings', 'BOOKING_' . strtoupper($stat), $sev, $actor, ['booking_id' => $bid, 'customer' => $row['customer_name'], 'paid' => $newPaid, 'refund' => $refund], $newPaid);
        });

        $resp = ['success' => true, 'data' => bkBootstrap($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'bookings', $txUuid, $resp);
        bkJson($resp);
    }

    // ========================================================================
    // WORLD-CLASS ANTI-NO-SHOW DEPOSIT SHIELD (Ta'keed Guard + Balanced Deposit JV + 24h Reminders)
    // ========================================================================
    if ($action === 'collect_verified_deposit') {
        require_once __DIR__ . '/atomic_worldclass_lib.php';
        awEnsureErpMirrorTables($pdo);
        $bid = (int)($body['booking_id'] ?? 0);
        $depAmt = round(max(0.0, (float)($body['deposit_sdg'] ?? 0)), 2);
        $bankRef = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($body['bank_ref'] ?? '')));
        $bankKey = substr(preg_replace('/[^a-z0-9_]/', '', strtolower((string)($body['bank_key'] ?? 'bankak'))), 0, 40) ?: 'bankak';
        if ($bid <= 0 || $depAmt <= 0 || strlen($bankRef) < 6) {
            bkJson(['success' => false, 'error' => 'أدخل رقم الحجز ومبلغ العربون ورقم إشعار التحويل البنكي (6 خانات فأكثر)'], 422);
        }

        // Ta'keed Duplicate Bank Ref Guard (HTTP 409)
        $stDup = $pdo->prepare("SELECT branch_name, customer_name FROM takeed_receipt_meta WHERE tenant_id = ? AND transfer_no = ? AND verify_state != 'duplicate_blocked' LIMIT 1");
        $stDup->execute([$tid, $bankRef]);
        if ($dup = $stDup->fetch(PDO::FETCH_ASSOC)) {
            agSealEvent($pdo, $tid, 'bookings', 'duplicate_deposit_ref_blocked', 'critical', $actor, "🚨 درع تأكيد: محاولة استخدام رقم إشعار عربون مكرر ({$bankRef}) في الحجز #{$bid}", $depAmt);
            bkJson(['success' => false, 'error' => "🚨 رفض فوري من درع «تأكيد»: رقم الإشعار ({$bankRef}) مستخدم مسبقاً!"], 409);
        }

        $jvNo = 'JV-BKDEP-' . $bid . '-' . date('His');
        $res = agRunAtomic($pdo, function() use ($pdo, $tid, $bid, $depAmt, $bankRef, $bankKey, $jvNo, $actor) {
            $st = $pdo->prepare("SELECT * FROM bk_appointments WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
            $st->execute([$bid, $tid]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) throw new RuntimeException('الحجز غير موجود');

            $pdo->prepare("INSERT INTO takeed_receipt_meta (tenant_id, transfer_no, bank_key, bank_label, amount, currency, branch_name, cashier_name, shift_name, capture_mode, verify_state, customer_name, notes) VALUES (?, ?, ?, 'تحويل عربون حجز', ?, 'SDG', 'حجوزاتي', ?, 'حجوزات', 'booking_deposit', 'matched_verified', ?, ?)")
                ->execute([$tid, $bankRef, $bankKey, $depAmt, $actor, $row['customer_name'], "عربون تأكيد الحجز #{$bid}"]);

            $newPaid = round((float)$row['paid_total_sdg'] + $depAmt, 2);
            $pdo->prepare("UPDATE bk_appointments SET status = 'confirmed', paid_total_sdg = ?, receipt_ref = ? WHERE id = ? AND tenant_id = ?")
                ->execute([$newPaid, $bankRef, $bid, $tid]);

            // Balanced Double-Entry Booking Deposit JV (Debit == Credit, 0.00 diff!)
            $jvCheck = awPostBalancedJv($pdo, $tid, $jvNo, 'atomic_booking_deposit_2027', [
                ['accountId' => 'bank-001', 'accountName' => 'البنك — تحصيل عربون حجز (تأكيد)', 'debit' => $depAmt, 'credit' => 0],
                ['accountId' => 'liab-booking-deposits', 'accountName' => 'عرابين حجوزات عملاء مقدمة', 'debit' => 0, 'credit' => $depAmt]
            ], "عربون حجز موثّق عبر تأكيد #{$bid} للعميل {$row['customer_name']} ({$bankRef})");

            $seal = agSealEvent($pdo, $tid, 'bookings', 'booking_deposit_verified', 'info', $actor, "توثيق عربون حجز #{$bid} عبر تأكيد ({$bankRef}) بمبلغ " . number_format($depAmt, 2), $depAmt);
            return ['booking_id' => $bid, 'paid_total_sdg' => $newPaid, 'jv_no' => $jvNo, 'jv_check' => $jvCheck, 'seal' => $seal];
        });

        bkJson(array_merge(['success' => true], $res));
    }

    if ($action === 'send_noshow_reminders') {
        $st = $pdo->prepare("SELECT id, customer_name, customer_phone, start_at, paid_total_sdg, base_price_sdg FROM bk_appointments WHERE tenant_id = ? AND status IN ('booked','pending','confirmed') AND start_at BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 48 HOUR) ORDER BY start_at ASC LIMIT 50");
        $st->execute([$tid]);
        $upcoming = $st->fetchAll(PDO::FETCH_ASSOC);
        $links = [];
        foreach ($upcoming as $u) {
            $rem = max(0.0, (float)$u['base_price_sdg'] - (float)$u['paid_total_sdg']);
            $txt = "📅 تذكير بموعدك يا {$u['customer_name']} في ({$u['start_at']})" . ($rem > 0 ? " • المتبقي: " . number_format($rem, 0) . " ج.س" : " • مدفوع ومؤكد ✓");
            $ph = preg_replace('/[^\d]/', '', (string)($u['customer_phone'] ?? ''));
            $links[] = ['booking_id' => (int)$u['id'], 'customer_name' => $u['customer_name'], 'start_at' => $u['start_at'], 'wa_link' => $ph !== '' ? ('https://wa.me/' . $ph . '?text=' . rawurlencode($txt)) : '', 'message' => $txt];
        }
        bkJson(['success' => true, 'reminded_count' => count($links), 'reminders' => $links]);
    }

    bkJson(['success' => false, 'error' => 'إجراء غير معروف: ' . $action], 400);

} catch (Throwable $e) {
    bkJson(['success' => false, 'error' => $e->getMessage()], 400);
}
