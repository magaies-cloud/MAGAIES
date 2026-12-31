<?php
/**
 * 🤝 عملائي — محرك علاقات العملاء المصغّر ومتابعة التجارة (15×1 AI Mini-CRM)
 * Standalone Button & Engine | 100% Zero-Clean Tenant Isolated | ACID + SHA-256 + Manager PIN
 * Features:
 * 1. Adaptive Inactive/Churn Customer Radar: Configurable threshold (e.g., 17 / 20 / 30 / 60 days) + Per-Customer Cycle + Auto-Cadence AI from `sales_invoices` & `customers` + RFM VIP Score + Expected Monthly Loss.
 * 2. Quick Order & Wishlist Log (سجل الطلبات المختصر) with LIVE Klaviyo Back-in-Stock Auto-Matcher against `items` stock (instantly highlights "البضاعة وصلت المخزن!" when item stock >= requested qty).
 * 3. Pipedrive "No Request Without Next Step" & Overdue-Promise Red Alarm.
 * 4. Call / WhatsApp Contact Log & Follow-Up Scheduler + 1-Click Win-Back & Stock-Ready WhatsApp Templates.
 * 5. Atomic Governance (agRunAtomic + SHA-256 Seal + Idempotency + Manager PIN on destructive archive).
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/atomic_governance_core.php';

if (session_status() === PHP_SESSION_NONE) @session_start();

function crmJson($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function crmEnsureTables($pdo) {
    static $done = false;
    if ($done) return;
    agEnsureTables($pdo);

    $pdo->exec("CREATE TABLE IF NOT EXISTS crm_settings (
        tenant_id BIGINT PRIMARY KEY,
        default_inactive_days INT NOT NULL DEFAULT 30,
        warn_days INT NOT NULL DEFAULT 15,
        vip_min_spend_sdg DOUBLE NOT NULL DEFAULT 5000000,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS crm_customer_profiles (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        tenant_id BIGINT NOT NULL,
        customer_key VARCHAR(120) NOT NULL,
        customer_name VARCHAR(180) NOT NULL,
        phone VARCHAR(60) NOT NULL DEFAULT '',
        custom_cycle_days INT NOT NULL DEFAULT 0,
        vip_tier VARCHAR(16) NOT NULL DEFAULT 'standard',
        favorite_items VARCHAR(255) NOT NULL DEFAULT '',
        last_purchase_override DATE DEFAULT NULL,
        last_contacted_at DATETIME DEFAULT NULL,
        next_followup_at DATETIME DEFAULT NULL,
        notes TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_ccp_t (tenant_id, customer_key),
        INDEX idx_ccp_t (tenant_id, next_followup_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS crm_requests (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        tenant_id BIGINT NOT NULL,
        customer_key VARCHAR(120) NOT NULL DEFAULT '',
        customer_name VARCHAR(180) NOT NULL,
        customer_phone VARCHAR(60) NOT NULL DEFAULT '',
        item_name VARCHAR(200) NOT NULL,
        item_db_id BIGINT NULL,
        qty DOUBLE NOT NULL DEFAULT 1,
        estimated_price_sdg DOUBLE NOT NULL DEFAULT 0,
        request_kind VARCHAR(24) NOT NULL DEFAULT 'wishlist',
        promised_date DATE DEFAULT NULL,
        next_followup_at DATETIME DEFAULT NULL,
        status VARCHAR(24) NOT NULL DEFAULT 'open',
        notified_stock_at DATETIME DEFAULT NULL,
        notes TEXT NULL,
        created_by VARCHAR(100) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_cr_t (tenant_id, status, promised_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS crm_touchpoints (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        tenant_id BIGINT NOT NULL,
        customer_key VARCHAR(120) NOT NULL,
        customer_name VARCHAR(180) NOT NULL,
        channel VARCHAR(24) NOT NULL DEFAULT 'call',
        outcome VARCHAR(40) NOT NULL DEFAULT 'connected',
        summary VARCHAR(300) NOT NULL DEFAULT '',
        next_followup_at DATETIME DEFAULT NULL,
        created_by VARCHAR(100) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_ct_t (tenant_id, customer_key, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $done = true;
}

function crmLoadSettings($pdo, $tid) {
    $st = $pdo->prepare("SELECT * FROM crm_settings WHERE tenant_id = ? LIMIT 1");
    $st->execute([$tid]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) return ['tenant_id' => $tid, 'default_inactive_days' => 30, 'warn_days' => 15, 'vip_min_spend_sdg' => 5000000.0];
    return [
        'tenant_id' => $tid,
        'default_inactive_days' => max(1, (int)$row['default_inactive_days']),
        'warn_days' => max(1, (int)$row['warn_days']),
        'vip_min_spend_sdg' => max(0.0, (float)$row['vip_min_spend_sdg'])
    ];
}

function crmBootstrap($pdo, $tid, $overrideDays = 0) {
    $settings = crmLoadSettings($pdo, $tid);
    $inactiveThreshold = $overrideDays > 0 ? $overrideDays : $settings['default_inactive_days'];
    $warnThreshold = min($settings['warn_days'], max(1, (int)floor($inactiveThreshold * 0.6)));

    $fx = 2500.0;
    try {
        $gs = $pdo->prepare("SELECT setting_value FROM global_settings WHERE tenant_id = ? AND setting_key IN ('exchange_rate','usd_rate','dollar_rate') LIMIT 1");
        $gs->execute([$tid]);
        $v = (float)$gs->fetchColumn();
        if ($v > 10) $fx = $v;
    } catch (Throwable $e) {}

    // 1. Live Stock Map from `items` (for Back-in-Stock auto-matcher)
    $itemsById = []; $itemsByName = [];
    try {
        $st = $pdo->prepare("SELECT id, data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $st->execute([$tid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($r['data'] ?? '{}', true);
            if (!is_array($d)) continue;
            $name = trim((string)($d['name'] ?? $d['item_name'] ?? ''));
            $qty = (float)($d['quantity'] ?? $d['qty'] ?? $d['stock'] ?? 0);
            $price = (float)($d['sell_price'] ?? $d['price'] ?? 0);
            $rec = ['id' => (int)$r['id'], 'name' => $name, 'qty' => $qty, 'price' => $price];
            $itemsById[(int)$r['id']] = $rec;
            if ($name !== '') $itemsByName[mb_strtolower($name, 'UTF-8')] = $rec;
        }
    } catch (Throwable $e) {}

    // 2. Load CRM Profiles (custom cycles, manual contacts, followups)
    $profiles = [];
    $stp = $pdo->prepare("SELECT * FROM crm_customer_profiles WHERE tenant_id = ?");
    $stp->execute([$tid]);
    foreach ($stp->fetchAll(PDO::FETCH_ASSOC) as $pr) $profiles[$pr['customer_key']] = $pr;

    // 3. Load Live Customers from ERP `customers`
    $custMap = [];
    try {
        $st = $pdo->prepare("SELECT id, data, created_at FROM customers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $st->execute([$tid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($r['data'] ?? '{}', true);
            if (!is_array($d)) continue;
            $key = 'cust_' . $r['id'];
            $name = trim((string)($d['name'] ?? ('عميل #' . $r['id'])));
            $custMap[$key] = [
                'customer_key' => $key,
                'name' => $name,
                'phone' => trim((string)($d['phone'] ?? $d['mobile'] ?? '')),
                'balance_sdg' => (float)($d['balance'] ?? $d['debt'] ?? 0),
                'invoice_dates' => [],
                'total_spend_sdg' => 0.0,
                'invoice_count' => 0,
                'last_item' => ''
            ];
        }
    } catch (Throwable $e) {}

    // Merge manual CRM-only profiles (for prospects/walk-in buyers not yet in ERP customers)
    foreach ($profiles as $k => $pr) {
        if (!isset($custMap[$k])) {
            $custMap[$k] = [
                'customer_key' => $k,
                'name' => $pr['customer_name'],
                'phone' => $pr['phone'],
                'balance_sdg' => 0.0,
                'invoice_dates' => [],
                'total_spend_sdg' => 0.0,
                'invoice_count' => 0,
                'last_item' => ''
            ];
        }
    }

    // 4. Scan Live `sales_invoices` to compute exact Last Purchase Date, Total Spend, Frequency & Avg Gap
    $nameToKey = [];
    foreach ($custMap as $k => $cm) $nameToKey[mb_strtolower($cm['name'], 'UTF-8')] = $k;

    try {
        $st = $pdo->prepare("SELECT id, data, created_at FROM sales_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 1500");
        $st->execute([$tid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($r['data'] ?? '{}', true);
            if (!is_array($d)) continue;
            $cId = (int)($d['customer_id'] ?? $d['customerId'] ?? 0);
            $cName = trim((string)($d['customer_name'] ?? $d['customerName'] ?? $d['customer'] ?? ''));
            $key = ($cId > 0 && isset($custMap['cust_' . $cId])) ? ('cust_' . $cId) : ($nameToKey[mb_strtolower($cName, 'UTF-8')] ?? '');
            if ($key === '') continue;
            $dtRaw = trim((string)($d['date'] ?? $d['invoice_date'] ?? substr((string)$r['created_at'], 0, 10)));
            $ts = strtotime($dtRaw);
            if ($ts === false) continue;
            $tot = (float)($d['total'] ?? $d['grand_total'] ?? $d['net_total'] ?? 0);
            $custMap[$key]['invoice_dates'][] = $ts;
            $custMap[$key]['total_spend_sdg'] += $tot;
            $custMap[$key]['invoice_count']++;
            if ($custMap[$key]['last_item'] === '' && !empty($d['items']) && is_array($d['items'])) {
                $first = $d['items'][0];
                $custMap[$key]['last_item'] = trim((string)($first['name'] ?? $first['item_name'] ?? ''));
            }
        }
    } catch (Throwable $e) {}

    // 5. Evaluate Adaptive Inactivity & RFM VIP Radar per Customer
    $todayTs = strtotime(date('Y-m-d'));
    $radar = [];
    $inactiveCnt = 0; $warnCnt = 0; $vipAtRisk = 0; $estMonthlyLoss = 0.0;

    foreach ($custMap as $k => $c) {
        $pr = $profiles[$k] ?? null;
        $dates = $c['invoice_dates'];
        if ($pr && !empty($pr['last_purchase_override'])) {
            $dates[] = strtotime($pr['last_purchase_override']);
        }
        rsort($dates);
        $lastTs = $dates[0] ?? null;
        $daysSince = ($lastTs !== null) ? max(0, (int)floor(($todayTs - $lastTs) / 86400)) : null;

        // Auto-Cadence AI: average gap between invoices if >= 2 invoices
        $autoGap = 0;
        if (count($dates) >= 2) {
            $gaps = [];
            for ($i = 0; $i < count($dates) - 1; $i++) {
                $g = (int)floor(($dates[$i] - $dates[$i + 1]) / 86400);
                if ($g > 0) $gaps[] = $g;
            }
            if ($gaps) $autoGap = max(1, (int)round(array_sum($gaps) / count($gaps)));
        }

        $customCycle = $pr ? (int)$pr['custom_cycle_days'] : 0;
        // Effective threshold: user filter override OR per-customer custom cycle OR adaptive cadence (1.5x avg gap) OR tenant default
        $effThreshold = $overrideDays > 0
            ? $overrideDays
            : ($customCycle > 0 ? $customCycle : ($autoGap > 0 ? min($inactiveThreshold, (int)ceil($autoGap * 1.5)) : $inactiveThreshold));

        $status = 'new';
        if ($daysSince !== null) {
            if ($daysSince >= $effThreshold) { $status = 'inactive'; $inactiveCnt++; }
            elseif ($daysSince >= max(1, (int)floor($effThreshold * 0.65))) { $status = 'cooling'; $warnCnt++; }
            else { $status = 'active'; }
        }

        $avgOrder = $c['invoice_count'] > 0 ? ($c['total_spend_sdg'] / $c['invoice_count']) : 0.0;
        $isVip = ($c['total_spend_sdg'] >= $settings['vip_min_spend_sdg']) || ($pr && $pr['vip_tier'] === 'vip');
        if ($isVip && $status === 'inactive') $vipAtRisk++;
        if ($status === 'inactive' && $avgOrder > 0) $estMonthlyLoss += $avgOrder;

        $radar[] = [
            'customer_key' => $k,
            'name' => $c['name'],
            'phone' => $pr && $pr['phone'] !== '' ? $pr['phone'] : $c['phone'],
            'balance_sdg' => round($c['balance_sdg'], 2),
            'invoice_count' => $c['invoice_count'],
            'total_spend_sdg' => round($c['total_spend_sdg'], 2),
            'avg_order_sdg' => round($avgOrder, 2),
            'last_purchase_date' => $lastTs ? date('Y-m-d', $lastTs) : null,
            'days_since_purchase' => $daysSince,
            'auto_cadence_days' => $autoGap,
            'custom_cycle_days' => $customCycle,
            'effective_threshold_days' => $effThreshold,
            'status' => $status,
            'is_vip' => $isVip,
            'favorite_items' => ($pr && $pr['favorite_items'] !== '') ? $pr['favorite_items'] : $c['last_item'],
            'last_contacted_at' => $pr['last_contacted_at'] ?? null,
            'next_followup_at' => $pr['next_followup_at'] ?? null
        ];
    }

    // Sort: inactive VIP first, then highest days_since_purchase
    usort($radar, function($a, $b) {
        $pMap = ['inactive' => 0, 'cooling' => 1, 'active' => 2, 'new' => 3];
        $pa = $pMap[$a['status']] ?? 9; $pb = $pMap[$b['status']] ?? 9;
        if ($pa !== $pb) return $pa <=> $pb;
        if ($a['is_vip'] !== $b['is_vip']) return $b['is_vip'] <=> $a['is_vip'];
        return ((int)($b['days_since_purchase'] ?? -1)) <=> ((int)($a['days_since_purchase'] ?? -1));
    });

    // 6. Quick Orders & Wishlist Requests + LIVE Back-in-Stock Matcher against `items`
    $str = $pdo->prepare("SELECT * FROM crm_requests WHERE tenant_id = ? AND status IN ('open','stock_ready','ordered') ORDER BY id DESC");
    $str->execute([$tid]);
    $requests = $str->fetchAll(PDO::FETCH_ASSOC);

    $stockReadyCnt = 0; $overdueReqCnt = 0; $noNextStepCnt = 0;
    foreach ($requests as &$req) {
        $liveStock = 0.0; $matchedItem = null;
        if (!empty($req['item_db_id']) && isset($itemsById[(int)$req['item_db_id']])) {
            $matchedItem = $itemsById[(int)$req['item_db_id']];
        } else {
            $needle = mb_strtolower(trim($req['item_name']), 'UTF-8');
            if (isset($itemsByName[$needle])) {
                $matchedItem = $itemsByName[$needle];
            } else {
                foreach ($itemsByName as $iname => $irec) {
                    if ($needle !== '' && (mb_strpos($iname, $needle) !== false || mb_strpos($needle, $iname) !== false)) {
                        $matchedItem = $irec; break;
                    }
                }
            }
        }
        if ($matchedItem) $liveStock = (float)$matchedItem['qty'];
        $req['live_stock_qty'] = $liveStock;
        $req['stock_arrived'] = ($liveStock >= (float)$req['qty'] && $liveStock > 0);
        if ($req['stock_arrived']) $stockReadyCnt++;

        $req['is_overdue'] = (!empty($req['promised_date']) && strtotime($req['promised_date']) < $todayTs);
        if ($req['is_overdue']) $overdueReqCnt++;
        $req['missing_next_step'] = empty($req['next_followup_at']);
        if ($req['missing_next_step']) $noNextStepCnt++;
    }
    unset($req);

    // 7. Recent Touchpoints (Calls / WhatsApp / Visits)
    $stt = $pdo->prepare("SELECT * FROM crm_touchpoints WHERE tenant_id = ? ORDER BY id DESC LIMIT 40");
    $stt->execute([$tid]);
    $touchpoints = $stt->fetchAll(PDO::FETCH_ASSOC);

    return [
        'fx_rate' => $fx,
        'settings' => $settings,
        'active_threshold_days' => $inactiveThreshold,
        'kpis' => [
            'customers_tracked' => count($radar),
            'inactive_count' => $inactiveCnt,
            'cooling_count' => $warnCnt,
            'vip_at_risk' => $vipAtRisk,
            'est_monthly_loss_sdg' => round($estMonthlyLoss, 2),
            'open_requests' => count($requests),
            'stock_arrived_matches' => $stockReadyCnt,
            'overdue_requests' => $overdueReqCnt,
            'missing_next_step' => $noNextStepCnt
        ],
        'radar' => $radar,
        'requests' => $requests,
        'touchpoints' => $touchpoints
    ];
}

try {
    $pdo = getDbConnection();
    crmEnsureTables($pdo);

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
    if ($tid <= 0) crmJson(['success' => false, 'error' => 'Unauthorized: Tenant session required'], 401);

    $actor = trim((string)($_SESSION['username'] ?? $_SESSION['user_name'] ?? 'admin'));

    $action = $_GET['action'] ?? ($body['action'] ?? 'bootstrap');
    if (function_exists('agEnforcePanicLockOnPost')) { agEnforcePanicLockOnPost($pdo, $tid, $_SERVER['REQUEST_METHOD'] ?? 'GET', (string)$action, [], [], ['bootstrap', 'status', 'summary']); }
    $txUuid = trim((string)($body['tx_uuid'] ?? ''));

    if ($action === 'bootstrap') {
        $days = (int)($_GET['days'] ?? ($body['days'] ?? 0));
        crmJson(['success' => true, 'data' => crmBootstrap($pdo, $tid, $days)]);
    }

    if ($txUuid !== '') {
        $cached = agCheckIdempotency($pdo, $tid, 'crm', $txUuid);
        if ($cached !== null) crmJson($cached);
    }

    if ($action === 'save_settings') {
        $inact = max(1, min(365, (int)($body['default_inactive_days'] ?? 30)));
        $warn  = max(1, min($inact, (int)($body['warn_days'] ?? (int)floor($inact * 0.6))));
        $vip   = max(0.0, (float)($body['vip_min_spend_sdg'] ?? 5000000));

        agRunAtomic($pdo, function() use ($pdo, $tid, $inact, $warn, $vip, $actor) {
            $pdo->prepare("INSERT INTO crm_settings (tenant_id, default_inactive_days, warn_days, vip_min_spend_sdg) VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE default_inactive_days=VALUES(default_inactive_days), warn_days=VALUES(warn_days), vip_min_spend_sdg=VALUES(vip_min_spend_sdg)")
                ->execute([$tid, $inact, $warn, $vip]);
            agSealEvent($pdo, $tid, 'crm', 'CRM_SETTINGS_UPDATED', 'info', $actor, ['inactive_days' => $inact, 'warn_days' => $warn], 0);
        });

        $resp = ['success' => true, 'data' => crmBootstrap($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'crm', $txUuid, $resp);
        crmJson($resp);
    }

    if ($action === 'upsert_profile') {
        $key   = trim((string)($body['customer_key'] ?? ''));
        $name  = trim((string)($body['customer_name'] ?? ''));
        if ($name === '') crmJson(['success' => false, 'error' => 'يرجى إدخال اسم العميل'], 422);
        if ($key === '') $key = 'crm_' . substr(md5($name . microtime(true)), 0, 10);

        $phone = trim((string)($body['phone'] ?? ''));
        $cyc   = max(0, min(365, (int)($body['custom_cycle_days'] ?? 0)));
        $tier  = ($body['vip_tier'] ?? 'standard') === 'vip' ? 'vip' : 'standard';
        $fav   = trim((string)($body['favorite_items'] ?? ''));
        $lastP = !empty($body['last_purchase_override']) ? trim((string)$body['last_purchase_override']) : null;
        $nextF = !empty($body['next_followup_at']) ? date('Y-m-d H:i:s', strtotime((string)$body['next_followup_at'])) : null;
        $notes = trim((string)($body['notes'] ?? ''));

        agRunAtomic($pdo, function() use ($pdo, $tid, $key, $name, $phone, $cyc, $tier, $fav, $lastP, $nextF, $notes, $actor) {
            $pdo->prepare("INSERT INTO crm_customer_profiles (tenant_id, customer_key, customer_name, phone, custom_cycle_days, vip_tier, favorite_items, last_purchase_override, next_followup_at, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE customer_name=VALUES(customer_name), phone=VALUES(phone), custom_cycle_days=VALUES(custom_cycle_days), vip_tier=VALUES(vip_tier),
                favorite_items=VALUES(favorite_items), last_purchase_override=COALESCE(VALUES(last_purchase_override), last_purchase_override), next_followup_at=VALUES(next_followup_at), notes=VALUES(notes)")
                ->execute([$tid, $key, $name, $phone, $cyc, $tier, $fav, $lastP, $nextF, $notes]);
            agSealEvent($pdo, $tid, 'crm', 'PROFILE_UPSERTED', 'info', $actor, ['key' => $key, 'name' => $name, 'cycle' => $cyc], 0);
        });

        $resp = ['success' => true, 'customer_key' => $key, 'data' => crmBootstrap($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'crm', $txUuid, $resp);
        crmJson($resp);
    }

    if ($action === 'add_request') {
        $cname = trim((string)($body['customer_name'] ?? ''));
        $iname = trim((string)($body['item_name'] ?? ''));
        if ($cname === '' || $iname === '') crmJson(['success' => false, 'error' => 'يرجى إدخال اسم العميل واسم البضاعة المطلوبة'], 422);

        $ckey  = trim((string)($body['customer_key'] ?? ''));
        $phone = trim((string)($body['customer_phone'] ?? ''));
        $itemId = !empty($body['item_db_id']) ? (int)$body['item_db_id'] : null;
        $qty   = max(0.01, (float)($body['qty'] ?? 1));
        $estP  = max(0.0, (float)($body['estimated_price_sdg'] ?? 0));
        $rkind = in_array($body['request_kind'] ?? 'wishlist', ['wishlist','quick_order','special_import'], true) ? ($body['request_kind'] ?? 'wishlist') : 'wishlist';
        $prom  = !empty($body['promised_date']) ? trim((string)$body['promised_date']) : date('Y-m-d', strtotime('+3 days'));
        $nextF = !empty($body['next_followup_at']) ? date('Y-m-d H:i:s', strtotime((string)$body['next_followup_at'])) : date('Y-m-d 10:00:00', strtotime('+1 day'));
        $notes = trim((string)($body['notes'] ?? ''));

        $id = agRunAtomic($pdo, function() use ($pdo, $tid, $ckey, $cname, $phone, $iname, $itemId, $qty, $estP, $rkind, $prom, $nextF, $notes, $actor) {
            $st = $pdo->prepare("INSERT INTO crm_requests (tenant_id, customer_key, customer_name, customer_phone, item_name, item_db_id, qty, estimated_price_sdg, request_kind, promised_date, next_followup_at, notes, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $st->execute([$tid, $ckey, $cname, $phone, $iname, $itemId, $qty, $estP, $rkind, $prom, $nextF, $notes, $actor]);
            $newId = (int)$pdo->lastInsertId();
            agSealEvent($pdo, $tid, 'crm', 'CUSTOMER_REQUEST_LOGGED', 'info', $actor, ['req_id' => $newId, 'customer' => $cname, 'item' => $iname, 'qty' => $qty], $estP * $qty);
            return $newId;
        });

        $resp = ['success' => true, 'request_id' => $id, 'data' => crmBootstrap($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'crm', $txUuid, $resp);
        crmJson($resp);
    }

    if ($action === 'update_request_status') {
        $reqId = (int)($body['request_id'] ?? 0);
        $stat  = trim((string)($body['status'] ?? 'delivered'));
        $allowed = ['open','stock_ready','ordered','delivered','cancelled'];
        if ($reqId <= 0 || !in_array($stat, $allowed, true)) crmJson(['success' => false, 'error' => 'حالة طلب غير صالحة'], 422);

        if ($stat === 'cancelled' && !empty($body['require_pin'])) {
            $pinCheck = agVerifyManagerPin($pdo, $tid, (string)($body['manager_pin'] ?? ''));
            if (empty($pinCheck['valid'])) {
                agSealEvent($pdo, $tid, 'crm', 'UNAUTHORIZED_REQ_CANCEL', 'critical', $actor, ['req_id' => $reqId], 0);
                crmJson(['success' => false, 'error' => 'حظر حوكمة: إلغاء الطلب يتطلب رمز المدير (Manager PIN)!'], 403);
            }
        }

        agRunAtomic($pdo, function() use ($pdo, $tid, $reqId, $stat, $actor) {
            $st = $pdo->prepare("SELECT * FROM crm_requests WHERE id = ? AND tenant_id = ? FOR UPDATE");
            $st->execute([$reqId, $tid]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) throw new RuntimeException('الطلب غير موجود');
            $pdo->prepare("UPDATE crm_requests SET status = ?, notified_stock_at = IF(?='stock_ready', NOW(), notified_stock_at) WHERE id = ? AND tenant_id = ?")
                ->execute([$stat, $stat, $reqId, $tid]);
            agSealEvent($pdo, $tid, 'crm', 'REQUEST_STATUS_' . strtoupper($stat), 'info', $actor, ['req_id' => $reqId, 'customer' => $row['customer_name']], 0);
        });

        $resp = ['success' => true, 'data' => crmBootstrap($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'crm', $txUuid, $resp);
        crmJson($resp);
    }

    if ($action === 'log_touchpoint') {
        $ckey  = trim((string)($body['customer_key'] ?? ''));
        $cname = trim((string)($body['customer_name'] ?? ''));
        if ($ckey === '' || $cname === '') crmJson(['success' => false, 'error' => 'بيانات العميل مطلوبة'], 422);
        $chan  = in_array($body['channel'] ?? 'call', ['call','whatsapp','visit','sms'], true) ? ($body['channel'] ?? 'call') : 'call';
        $outc  = trim((string)($body['outcome'] ?? 'connected'));
        $sum   = trim((string)($body['summary'] ?? ''));
        $nextF = !empty($body['next_followup_at']) ? date('Y-m-d H:i:s', strtotime((string)$body['next_followup_at'])) : null;

        $id = agRunAtomic($pdo, function() use ($pdo, $tid, $ckey, $cname, $chan, $outc, $sum, $nextF, $actor) {
            $pdo->prepare("INSERT INTO crm_touchpoints (tenant_id, customer_key, customer_name, channel, outcome, summary, next_followup_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([$tid, $ckey, $cname, $chan, $outc, $sum, $nextF, $actor]);
            $newId = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO crm_customer_profiles (tenant_id, customer_key, customer_name, last_contacted_at, next_followup_at) VALUES (?, ?, ?, NOW(), ?)
                ON DUPLICATE KEY UPDATE last_contacted_at=NOW(), next_followup_at=COALESCE(VALUES(next_followup_at), next_followup_at)")
                ->execute([$tid, $ckey, $cname, $nextF]);
            agSealEvent($pdo, $tid, 'crm', 'TOUCHPOINT_LOGGED', 'info', $actor, ['tp_id' => $newId, 'customer' => $cname, 'channel' => $chan, 'outcome' => $outc], 0);
            return $newId;
        });

        $resp = ['success' => true, 'touchpoint_id' => $id, 'data' => crmBootstrap($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'crm', $txUuid, $resp);
        crmJson($resp);
    }

    // ========================================================================
    // WORLD-CLASS AUTOMATED WIN-BACK FLOWS (HubSpot + «طلب» Store Coupon Synergy)
    // ========================================================================
    if ($action === 'launch_winback') {
        $ckey = trim((string)($body['customer_key'] ?? ''));
        $cname = trim((string)($body['customer_name'] ?? 'عميلنا العزيز'));
        $cphone = preg_replace('/[^0-9+]/', '', (string)($body['customer_phone'] ?? ''));
        $dormantDays = max(1, (int)($body['dormant_days'] ?? 30));
        $discPct = max(1.0, min(40.0, (float)($body['discount_pct'] ?? 10.0)));
        if ($ckey === '' || $cname === '') crmJson(['success' => false, 'error' => 'حدد بيانات العميل المنقطع لإطلاق حملة الاسترجاع'], 422);

        $pdo->exec("CREATE TABLE IF NOT EXISTS crm_winback_campaigns (
            id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, campaign_no VARCHAR(60) NOT NULL,
            customer_key VARCHAR(120) NOT NULL, customer_name VARCHAR(160) NOT NULL, customer_phone VARCHAR(60) NULL,
            dormant_days INT DEFAULT 30, coupon_code VARCHAR(48) NOT NULL, discount_pct DECIMAL(6,2) DEFAULT 10.00,
            wa_dispatched TINYINT(1) DEFAULT 0, status ENUM('sent','redeemed') DEFAULT 'sent',
            recovered_revenue_sdg DECIMAL(15,2) DEFAULT 0.00, seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX idx_cwb_t (tenant_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS store_coupons (
            id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, code VARCHAR(48) NOT NULL,
            coupon_type ENUM('pct','fixed','free_ship','bogo_2_1') NOT NULL DEFAULT 'pct',
            discount_value DECIMAL(15,2) NOT NULL DEFAULT 0.00, min_order_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            max_discount_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00, usage_limit INT NOT NULL DEFAULT 0,
            used_count INT NOT NULL DEFAULT 0, expires_at DATE NULL, is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_sfc_code (tenant_id, code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $code = 'WB' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $expDate = date('Y-m-d', strtotime('+14 days'));
        $campNo = 'WB-' . date('ymd-His');

        $campId = agRunAtomic($pdo, function() use ($pdo, $tid, $campNo, $ckey, $cname, $cphone, $dormantDays, $code, $discPct, $expDate, $actor) {
            // Mint single-use Margin-Safe Coupon directly in «طلب» store_coupons!
            $pdo->prepare("INSERT INTO store_coupons (tenant_id, code, coupon_type, discount_value, min_order_sdg, usage_limit, expires_at, is_active) VALUES (?, ?, 'pct', ?, 0, 1, ?, 1)")
                ->execute([$tid, $code, $discPct, $expDate]);
            $seal = agSealEvent($pdo, $tid, 'crm', 'winback_coupon_minted', 'info', $actor, "إطلاق حملة استرجاع {$campNo} للعميل المنقطع ({$cname} - {$dormantDays} يوم) بكوبون «طلب» شخصي [{$code}] خصم {$discPct}%", 0);
            $pdo->prepare("INSERT INTO crm_winback_campaigns (tenant_id, campaign_no, customer_key, customer_name, customer_phone, dormant_days, coupon_code, discount_pct, wa_dispatched, status, seal_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 'sent', ?)")
                ->execute([$tid, $campNo, $ckey, $cname, $cphone ?: null, $dormantDays, $code, $discPct, $seal]);
            return (int)$pdo->lastInsertId();
        });

        $msg = "👋 اشتقنا لك يا {$cname}! خصم خاص *{$discPct}%* على طلبك القادم من متجرنا عبر «طلب» باستخدام الكود الشخصي: *{$code}* (صالح حتى {$expDate})";
        $waLink = $cphone !== '' ? ('https://wa.me/' . preg_replace('/[^\d]/', '', $cphone) . '?text=' . rawurlencode($msg)) : '';
        crmJson(['success' => true, 'campaign_id' => $campId, 'campaign_no' => $campNo, 'coupon_code' => $code, 'expires_at' => $expDate, 'wa_link' => $waLink, 'message' => $msg]);
    }

    if ($action === 'winback_roi_report') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS crm_winback_campaigns (
            id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, campaign_no VARCHAR(60) NOT NULL,
            customer_key VARCHAR(120) NOT NULL, customer_name VARCHAR(160) NOT NULL, customer_phone VARCHAR(60) NULL,
            dormant_days INT DEFAULT 30, coupon_code VARCHAR(48) NOT NULL, discount_pct DECIMAL(6,2) DEFAULT 10.00,
            wa_dispatched TINYINT(1) DEFAULT 0, status ENUM('sent','redeemed') DEFAULT 'sent',
            recovered_revenue_sdg DECIMAL(15,2) DEFAULT 0.00, seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX idx_cwb_t (tenant_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $st = $pdo->prepare("SELECT * FROM crm_winback_campaigns WHERE tenant_id = ? ORDER BY id DESC LIMIT 50");
        $st->execute([$tid]);
        $camps = $st->fetchAll(PDO::FETCH_ASSOC);
        $totalRev = 0.0; $redeemed = 0;
        foreach ($camps as &$cp) {
            try {
                $stO = $pdo->prepare("SELECT COALESCE(SUM(grand_total_sdg),0) FROM store_orders WHERE tenant_id = ? AND coupon_code = ? AND order_status NOT IN ('cancelled','returned')");
                $stO->execute([$tid, $cp['coupon_code']]);
                $rev = round((float)$stO->fetchColumn(), 2);
                if ($rev > 0 && $cp['status'] !== 'redeemed') {
                    $pdo->prepare("UPDATE crm_winback_campaigns SET status = 'redeemed', recovered_revenue_sdg = ? WHERE id = ? AND tenant_id = ?")->execute([$rev, (int)$cp['id'], $tid]);
                    $cp['status'] = 'redeemed'; $cp['recovered_revenue_sdg'] = $rev;
                }
            } catch (Throwable $e) {}
            if ($cp['status'] === 'redeemed') { $redeemed++; $totalRev += (float)$cp['recovered_revenue_sdg']; }
        }
        unset($cp);
        $conv = count($camps) > 0 ? round(($redeemed / count($camps)) * 100, 1) : 0.0;
        crmJson(['success' => true, 'campaigns_count' => count($camps), 'redeemed_count' => $redeemed, 'conversion_pct' => $conv, 'recovered_revenue_sdg' => round($totalRev, 2), 'campaigns' => $camps]);
    }

    crmJson(['success' => false, 'error' => 'إجراء غير معروف: ' . $action], 400);

} catch (Throwable $e) {
    crmJson(['success' => false, 'error' => $e->getMessage()], 400);
}
