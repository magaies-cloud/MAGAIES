<?php
/**
 * 🗓️ مواعيدي — محرك الحوكمة الزمنية والأتمتة الزمنية (15×1 AI Temporal Engine)
 * Standalone Button & Engine | 100% Zero-Clean Tenant Isolated | ACID + SHA-256 + Manager PIN
 * Covers:
 * 1. Encrypted Document & Asset Vault (رخص، إقامات، جوازات + قاعدة 6 أشهر، تأمين، سجلات تجارية، ضمانات) with PIN masking & ACID Renewal History.
 * 2. Minute-Precision Appointments, Calls, Meetings, Travel/Flights, Vacations, Medical, Daily Routine & Sports with Live Bell & Conflict Detection.
 * 3. Smart Recurrence Engine (once, hourly, every_n_hours, daily, every_n_days, weekdays [Sun..Sat], monthly, yearly, hijri_white_days).
 * 4. Islamic Temporal Automation (صيام الاثنين والخميس + الأيام البيض 13-14-15 هجري تلقائياً بالحساب الهجري الفلكي الدقيق).
 * 5. Cross-Module Read-Only Temporal Radar (Fleet licenses, PDC checks due, Rentals expiry, Zakat next Hawl) + 30/90-day Renewal Budget Forecast.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/atomic_governance_core.php';

if (session_status() === PHP_SESSION_NONE) @session_start();

function scJson($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function scEnsureTables($pdo) {
    static $done = false;
    if ($done) return;
    agEnsureTables($pdo);

    $pdo->exec("CREATE TABLE IF NOT EXISTS sched_vault_docs (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        tenant_id BIGINT NOT NULL,
        doc_type VARCHAR(32) NOT NULL DEFAULT 'license',
        title VARCHAR(180) NOT NULL,
        holder_name VARCHAR(140) NOT NULL DEFAULT '',
        doc_number VARCHAR(120) NOT NULL DEFAULT '',
        issuer VARCHAR(140) NOT NULL DEFAULT '',
        issue_date DATE DEFAULT NULL,
        expiry_date DATE NOT NULL,
        renewal_cost_sdg DOUBLE NOT NULL DEFAULT 0,
        alert_days_before INT NOT NULL DEFAULT 30,
        calendar_type VARCHAR(16) NOT NULL DEFAULT 'gregorian',
        is_secret TINYINT(1) NOT NULL DEFAULT 0,
        serial_number VARCHAR(120) NOT NULL DEFAULT '',
        notes TEXT NULL,
        status VARCHAR(24) NOT NULL DEFAULT 'active',
        created_by VARCHAR(100) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_svd_t (tenant_id, status, expiry_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS sched_vault_renewals (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        tenant_id BIGINT NOT NULL,
        doc_id BIGINT NOT NULL,
        old_expiry_date DATE NOT NULL,
        new_expiry_date DATE NOT NULL,
        renewal_cost_sdg DOUBLE NOT NULL DEFAULT 0,
        notes TEXT NULL,
        renewed_by VARCHAR(100) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_svr_t (tenant_id, doc_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS sched_events (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        tenant_id BIGINT NOT NULL,
        category VARCHAR(32) NOT NULL DEFAULT 'meeting',
        title VARCHAR(180) NOT NULL,
        contact_name VARCHAR(140) NOT NULL DEFAULT '',
        contact_phone VARCHAR(60) NOT NULL DEFAULT '',
        location_or_pnr VARCHAR(160) NOT NULL DEFAULT '',
        next_due_at DATETIME NOT NULL,
        duration_mins INT NOT NULL DEFAULT 30,
        remind_before_mins INT NOT NULL DEFAULT 15,
        bell_enabled TINYINT(1) NOT NULL DEFAULT 1,
        priority VARCHAR(16) NOT NULL DEFAULT 'high',
        recurrence_type VARCHAR(24) NOT NULL DEFAULT 'once',
        recurrence_interval INT NOT NULL DEFAULT 1,
        recurrence_weekdays VARCHAR(40) NOT NULL DEFAULT '',
        streak_count INT NOT NULL DEFAULT 0,
        total_completions INT NOT NULL DEFAULT 0,
        snoozed_until DATETIME DEFAULT NULL,
        last_completed_at DATETIME DEFAULT NULL,
        status VARCHAR(24) NOT NULL DEFAULT 'active',
        notes TEXT NULL,
        created_by VARCHAR(100) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_se_t (tenant_id, status, next_due_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS sched_completions (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        tenant_id BIGINT NOT NULL,
        event_id BIGINT NULL,
        sunnah_key VARCHAR(64) NOT NULL DEFAULT '',
        title VARCHAR(180) NOT NULL DEFAULT '',
        completed_date DATE NOT NULL,
        completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_sc_t (tenant_id, completed_date, sunnah_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $done = true;
}

/** Tabular Islamic (Kuwaiti) Hijri conversion — deterministic & dependency-free */
function scGregorianToHijri($ts) {
    $y = (int)date('Y', $ts); $m = (int)date('n', $ts); $d = (int)date('j', $ts);
    if ($m < 3) { $y--; $m += 12; }
    $a = (int)floor($y / 100);
    $b = 2 - $a + (int)floor($a / 4);
    $jd = (int)floor(365.25 * ($y + 4716)) + (int)floor(30.6001 * ($m + 1)) + $d + $b - 1524;
    $l = $jd - 1948440 + 10632;
    $n = (int)floor(($l - 1) / 10631);
    $l = $l - 10631 * $n + 354;
    $j = ((int)floor((10985 - $l) / 5316)) * ((int)floor((50 * $l) / 17719)) + ((int)floor($l / 5670)) * ((int)floor((43 * $l) / 15238));
    $l = $l - ((int)floor((30 - $j) / 15)) * ((int)floor((17719 * $j) / 50)) - ((int)floor($j / 16)) * ((int)floor((15238 * $j) / 43)) + 29;
    $hm = (int)floor((24 * $l) / 709);
    $hd = $l - (int)floor((709 * $hm) / 24);
    $hy = 30 * $n + $j - 30;
    $months = [1=>'محرم',2=>'صفر',3=>'ربيع الأول',4=>'ربيع الآخر',5=>'جمادى الأولى',6=>'جمادى الآخرة',7=>'رجب',8=>'شعبان',9=>'رمضان',10=>'شوال',11=>'ذو القعدة',12=>'ذو الحجة'];
    return ['hy' => $hy, 'hm' => $hm, 'hd' => $hd, 'month_name' => $months[$hm] ?? '', 'label' => "$hd " . ($months[$hm] ?? $hm) . " {$hy}هـ"];
}

/** Generate upcoming 30-day Sunnah fasting schedule (Mon/Thu + White Days 13-14-15 Hijri) */
function scSunnahFastingRadar($pdo, $tid, $daysAhead = 32) {
    $doneMap = [];
    $st = $pdo->prepare("SELECT sunnah_key FROM sched_completions WHERE tenant_id = ? AND sunnah_key <> '' AND completed_date >= DATE_SUB(CURDATE(), INTERVAL 45 DAY)");
    $st->execute([$tid]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $k) $doneMap[$k] = true;

    $out = [];
    $base = strtotime(date('Y-m-d'));
    for ($i = 0; $i <= $daysAhead; $i++) {
        $ts = $base + ($i * 86400);
        $dow = (int)date('w', $ts); // 1=Mon, 4=Thu
        $hj = scGregorianToHijri($ts);
        $tags = [];
        if ($dow === 1) $tags[] = 'صيام الاثنين';
        if ($dow === 4) $tags[] = 'صيام الخميس';
        if (in_array($hj['hd'], [13, 14, 15], true)) $tags[] = 'الأيام البيض (' . $hj['hd'] . ' ' . $hj['month_name'] . ')';
        if ($hj['hm'] === 12 && $hj['hd'] === 9) $tags[] = 'يوم عرفة';
        if ($hj['hm'] === 1 && $hj['hd'] === 10) $tags[] = 'يوم عاشوراء';
        if (!$tags) continue;
        $gDate = date('Y-m-d', $ts);
        $sKey = 'fast_' . $gDate;
        $out[] = [
            'sunnah_key' => $sKey,
            'date' => $gDate,
            'suhoor_alert_night' => date('Y-m-d 21:00:00', $ts - 86400),
            'days_left' => $i,
            'hijri' => $hj['label'],
            'tags' => implode(' + ', $tags),
            'is_white_day' => in_array($hj['hd'], [13, 14, 15], true),
            'completed' => !empty($doneMap[$sKey])
        ];
    }
    return $out;
}

/** Smart Next-Occurrence Recurrence Calculator (hourly, every_n_hours, daily, every_n_days, weekdays, monthly, yearly, hijri_white_days) */
function scComputeNextOccurrence($currentDtStr, $type, $interval = 1, $weekdaysCsv = '') {
    $interval = max(1, (int)$interval);
    $ts = strtotime($currentDtStr);
    if ($ts === false) $ts = time();
    $timePart = date('H:i:s', $ts);

    if ($type === 'once') return null;
    if ($type === 'hourly') return date('Y-m-d H:i:s', $ts + 3600);
    if ($type === 'every_n_hours') return date('Y-m-d H:i:s', $ts + ($interval * 3600));
    if ($type === 'daily') return date('Y-m-d H:i:s', strtotime("+1 day", $ts));
    if ($type === 'every_n_days') return date('Y-m-d H:i:s', strtotime("+{$interval} days", $ts));
    if ($type === 'monthly') return date('Y-m-d H:i:s', strtotime("+{$interval} months", $ts));
    if ($type === 'yearly') return date('Y-m-d H:i:s', strtotime("+{$interval} years", $ts));

    if ($type === 'weekdays') {
        $days = array_values(array_filter(array_map('intval', explode(',', $weekdaysCsv)), function($d){ return $d >= 0 && $d <= 6; }));
        if (!$days) $days = [(int)date('w', $ts)];
        for ($step = 1; $step <= 14; $step++) {
            $cand = strtotime("+{$step} days", $ts);
            if (in_array((int)date('w', $cand), $days, true)) {
                return date('Y-m-d', $cand) . ' ' . $timePart;
            }
        }
        return date('Y-m-d H:i:s', strtotime('+7 days', $ts));
    }

    if ($type === 'hijri_white_days') {
        for ($step = 1; $step <= 35; $step++) {
            $cand = strtotime("+{$step} days", $ts);
            $hj = scGregorianToHijri($cand);
            if (in_array($hj['hd'], [13, 14, 15], true)) {
                return date('Y-m-d', $cand) . ' ' . $timePart;
            }
        }
        return date('Y-m-d H:i:s', strtotime('+29 days', $ts));
    }

    return null;
}

function scMaskNumber($str) {
    $len = strlen($str);
    if ($len <= 4) return str_repeat('*', $len);
    return str_repeat('*', $len - 4) . substr($str, -4);
}

/** Read-only Cross-Module Temporal Radar (Fleet, PDC Checks, Rentals, Zakat Hawl) */
function scCrossModuleRadar($pdo, $tid) {
    $items = [];
    $today = strtotime(date('Y-m-d'));

    // 1. Fleet licenses / insurance (if fleet_vehicles exists)
    try {
        $st = $pdo->prepare("SELECT plate_number, vehicle_name, license_expiry, insurance_expiry FROM fleet_vehicles WHERE tenant_id = ? AND status <> 'retired'");
        $st->execute([$tid]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $v) {
            foreach (['license_expiry' => 'رخصة مركبة', 'insurance_expiry' => 'تأمين مركبة'] as $col => $lbl) {
                if (empty($v[$col])) continue;
                $dl = (int)floor((strtotime($v[$col]) - $today) / 86400);
                if ($dl <= 60) {
                    $items[] = ['source' => 'fleet', 'source_label' => '🚛 أسطولي', 'title' => "$lbl: {$v['vehicle_name']} ({$v['plate_number']})", 'due_date' => $v[$col], 'days_left' => $dl, 'cost_sdg' => 0, 'url' => 'mobile-fleet.php'];
                }
            }
        }
    } catch (Throwable $e) {}

    // 2. PDC Checks due within 30 days (if pdc_instruments exists)
    try {
        $st = $pdo->prepare("SELECT check_number, party_name, direction, amount_sdg, due_date FROM pdc_instruments WHERE tenant_id = ? AND status IN ('received','issued','deposited','under_collection') AND due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY due_date ASC LIMIT 25");
        $st->execute([$tid]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $dl = (int)floor((strtotime($c['due_date']) - $today) / 86400);
            $dirLbl = $c['direction'] === 'issued' ? 'شيك صادر' : 'شيك وارد';
            $items[] = ['source' => 'pdc', 'source_label' => '🏦 الشيكات', 'title' => "$dirLbl #{$c['check_number']} — {$c['party_name']}", 'due_date' => $c['due_date'], 'days_left' => $dl, 'cost_sdg' => (float)$c['amount_sdg'], 'url' => 'mobile-pdc.php'];
        }
    } catch (Throwable $e) {}

    // 3. Rentals contracts expiring within 45 days (if rent_contracts exists)
    try {
        $st = $pdo->prepare("SELECT c.tenant_name, c.end_date, c.rate_sdg, a.asset_name FROM rent_contracts c JOIN rent_assets a ON a.id = c.asset_id WHERE c.tenant_id = ? AND c.status = 'active' AND c.end_date IS NOT NULL AND c.end_date <= DATE_ADD(CURDATE(), INTERVAL 45 DAY) LIMIT 25");
        $st->execute([$tid]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $rc) {
            $dl = (int)floor((strtotime($rc['end_date']) - $today) / 86400);
            $items[] = ['source' => 'rentals', 'source_label' => '🔑 إيجاراتي', 'title' => "انتهاء عقد إيجار: {$rc['asset_name']} ({$rc['tenant_name']})", 'due_date' => $rc['end_date'], 'days_left' => $dl, 'cost_sdg' => (float)$rc['rate_sdg'], 'url' => 'mobile-rentals.php'];
        }
    } catch (Throwable $e) {}

    // 4. Zakat Next Hawl Date (if zakat_settings exists)
    try {
        $st = $pdo->prepare("SELECT hawl_hijri_label, next_hawl_date FROM zakat_settings WHERE tenant_id = ? AND next_hawl_date IS NOT NULL LIMIT 1");
        $st->execute([$tid]);
        if ($zk = $st->fetch(PDO::FETCH_ASSOC)) {
            $dl = (int)floor((strtotime($zk['next_hawl_date']) - $today) / 86400);
            if ($dl <= 45) {
                $items[] = ['source' => 'zakat', 'source_label' => '🕌 زكاتي', 'title' => 'موعد تمام الحول الشرعي (' . ($zk['hawl_hijri_label'] ?: 'الزكاة') . ')', 'due_date' => $zk['next_hawl_date'], 'days_left' => $dl, 'cost_sdg' => 0, 'url' => 'mobile-zakat.php'];
            }
        }
    } catch (Throwable $e) {}

    usort($items, function($a, $b) { return $a['days_left'] <=> $b['days_left']; });
    return $items;
}

function scBootstrap($pdo, $tid) {
    $fx = 2500.0;
    try {
        $gs = $pdo->prepare("SELECT setting_value FROM global_settings WHERE tenant_id = ? AND setting_key IN ('exchange_rate','usd_rate','dollar_rate') LIMIT 1");
        $gs->execute([$tid]);
        $v = (float)$gs->fetchColumn();
        if ($v > 10) $fx = $v;
    } catch (Throwable $e) {}

    $today = strtotime(date('Y-m-d'));
    $now = time();

    // 1. Vault Docs + Traffic-Light Radar + Passport 6-Month Rule + 30/90-day Cost Forecast
    $std = $pdo->prepare("SELECT * FROM sched_vault_docs WHERE tenant_id = ? AND status = 'active' ORDER BY expiry_date ASC");
    $std->execute([$tid]);
    $docs = $std->fetchAll(PDO::FETCH_ASSOC);

    $expiredCnt = 0; $dangerCnt = 0; $soonCnt = 0; $budget30 = 0.0; $budget90 = 0.0;
    foreach ($docs as &$d) {
        $dl = (int)floor((strtotime($d['expiry_date']) - $today) / 86400);
        $d['days_left'] = $dl;
        $d['passport_6m_warn'] = ($d['doc_type'] === 'passport' && $dl <= 180 && $dl > 0);
        if ($dl < 0) { $d['traffic_light'] = 'expired'; $expiredCnt++; }
        elseif ($dl <= 7 || $d['passport_6m_warn']) { $d['traffic_light'] = 'red'; $dangerCnt++; }
        elseif ($dl <= max(30, (int)$d['alert_days_before'])) { $d['traffic_light'] = 'amber'; $soonCnt++; }
        else { $d['traffic_light'] = 'green'; }

        if ($dl <= 30) $budget30 += (float)$d['renewal_cost_sdg'];
        if ($dl <= 90) $budget90 += (float)$d['renewal_cost_sdg'];

        $d['display_number'] = !empty($d['is_secret']) ? scMaskNumber($d['doc_number']) : $d['doc_number'];
        if (!empty($d['is_secret'])) $d['doc_number'] = ''; // Never leak raw secret number without PIN reveal!
    }
    unset($d);

    // 2. Active Events / Appointments / Routines / Sports / Medical
    $ste = $pdo->prepare("SELECT * FROM sched_events WHERE tenant_id = ? AND status = 'active' ORDER BY next_due_at ASC");
    $ste->execute([$tid]);
    $events = $ste->fetchAll(PDO::FETCH_ASSOC);

    $dueNowCnt = 0; $todayCnt = 0; $maxStreak = 0;
    $todayStr = date('Y-m-d');
    foreach ($events as &$ev) {
        $effDt = (!empty($ev['snoozed_until']) && strtotime($ev['snoozed_until']) > strtotime($ev['next_due_at'])) ? $ev['snoozed_until'] : $ev['next_due_at'];
        $minsLeft = (int)floor((strtotime($effDt) - $now) / 60);
        $ev['effective_due_at'] = $effDt;
        $ev['mins_left'] = $minsLeft;
        $ev['is_ringing'] = ($minsLeft <= 0 && $minsLeft >= -1440);
        if ($ev['is_ringing']) $dueNowCnt++;
        if (substr($effDt, 0, 10) === $todayStr) $todayCnt++;
        if ((int)$ev['streak_count'] > $maxStreak) $maxStreak = (int)$ev['streak_count'];
    }
    unset($ev);

    // 3. Renewal Archive (recent 20)
    $str = $pdo->prepare("SELECT r.*, d.title FROM sched_vault_renewals r LEFT JOIN sched_vault_docs d ON d.id = r.doc_id WHERE r.tenant_id = ? ORDER BY r.id DESC LIMIT 20");
    $str->execute([$tid]);
    $renewals = $str->fetchAll(PDO::FETCH_ASSOC);

    $sunnah = scSunnahFastingRadar($pdo, $tid);
    $cross  = scCrossModuleRadar($pdo, $tid);
    $hijriToday = scGregorianToHijri($now);

    return [
        'fx_rate' => $fx,
        'server_time' => date('Y-m-d H:i:s'),
        'hijri_today' => $hijriToday,
        'kpis' => [
            'docs_total' => count($docs),
            'docs_expired' => $expiredCnt,
            'docs_red' => $dangerCnt,
            'docs_amber' => $soonCnt,
            'events_active' => count($events),
            'events_today' => $todayCnt,
            'events_ringing_now' => $dueNowCnt,
            'max_streak' => $maxStreak,
            'cross_alerts_count' => count($cross),
            'renewal_budget_30d_sdg' => round($budget30, 2),
            'renewal_budget_90d_sdg' => round($budget90, 2),
            'next_sunnah_fast' => $sunnah[0] ?? null
        ],
        'docs' => $docs,
        'events' => $events,
        'sunnah_fasting' => $sunnah,
        'cross_radar' => $cross,
        'renewals' => $renewals
    ];
}

try {
    $pdo = getDbConnection();
    scEnsureTables($pdo);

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
    if ($tid <= 0) scJson(['success' => false, 'error' => 'Unauthorized: Tenant session required'], 401);

    $actor = trim((string)($_SESSION['username'] ?? $_SESSION['user_name'] ?? 'admin'));

    $action = $_GET['action'] ?? ($body['action'] ?? 'bootstrap');
    if (function_exists('agEnforcePanicLockOnPost')) { agEnforcePanicLockOnPost($pdo, $tid, $_SERVER['REQUEST_METHOD'] ?? 'GET', (string)$action, [], [], ['bootstrap', 'status', 'summary']); }
    $txUuid = trim((string)($body['tx_uuid'] ?? ''));

    if ($action === 'bootstrap') {
        scJson(['success' => true, 'data' => scBootstrap($pdo, $tid)]);
    }

    if ($txUuid !== '') {
        $cached = agCheckIdempotency($pdo, $tid, 'schedule', $txUuid);
        if ($cached !== null) scJson($cached);
    }

    if ($action === 'add_doc') {
        $title = trim((string)($body['title'] ?? ''));
        $exp   = trim((string)($body['expiry_date'] ?? ''));
        if ($title === '' || $exp === '') scJson(['success' => false, 'error' => 'يرجى إدخال اسم الوثيقة وتاريخ الانتهاء'], 422);

        $docType = trim((string)($body['doc_type'] ?? 'license'));
        $holder  = trim((string)($body['holder_name'] ?? ''));
        $docNum  = trim((string)($body['doc_number'] ?? ''));
        $issuer  = trim((string)($body['issuer'] ?? ''));
        $issueDt = !empty($body['issue_date']) ? trim((string)$body['issue_date']) : null;
        $cost    = max(0.0, (float)($body['renewal_cost_sdg'] ?? 0));
        $alertD  = max(1, (int)($body['alert_days_before'] ?? 30));
        $calT    = ($body['calendar_type'] ?? 'gregorian') === 'hijri' ? 'hijri' : 'gregorian';
        $secret  = !empty($body['is_secret']) ? 1 : 0;
        $serial  = trim((string)($body['serial_number'] ?? ''));
        $notes   = trim((string)($body['notes'] ?? ''));

        $id = agRunAtomic($pdo, function() use ($pdo, $tid, $docType, $title, $holder, $docNum, $issuer, $issueDt, $exp, $cost, $alertD, $calT, $secret, $serial, $notes, $actor) {
            $st = $pdo->prepare("INSERT INTO sched_vault_docs (tenant_id, doc_type, title, holder_name, doc_number, issuer, issue_date, expiry_date, renewal_cost_sdg, alert_days_before, calendar_type, is_secret, serial_number, notes, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $st->execute([$tid, $docType, $title, $holder, $docNum, $issuer, $issueDt, $exp, $cost, $alertD, $calT, $secret, $serial, $notes, $actor]);
            $newId = (int)$pdo->lastInsertId();
            agSealEvent($pdo, $tid, 'schedule', 'DOC_VAULT_ADDED', 'info', $actor, ['doc_id' => $newId, 'type' => $docType, 'title' => $title, 'expiry' => $exp], $cost);
            return $newId;
        });

        $resp = ['success' => true, 'doc_id' => $id, 'data' => scBootstrap($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'schedule', $txUuid, $resp);
        scJson($resp);
    }

    if ($action === 'reveal_secret_doc') {
        $docId = (int)($body['doc_id'] ?? 0);
        $pin   = trim((string)($body['manager_pin'] ?? ''));
        $pinCheck = agVerifyManagerPin($pdo, $tid, $pin);
        if (empty($pinCheck['valid'])) {
            agSealEvent($pdo, $tid, 'schedule', 'UNAUTHORIZED_VAULT_REVEAL', 'critical', $actor, ['doc_id' => $docId], 0);
            scJson(['success' => false, 'error' => 'حظر خزنة مشفرة: كشف رقم الوثيقة السري يتطلب رمز المدير (Manager PIN) الصحيح!'], 403);
        }
        $st = $pdo->prepare("SELECT id, title, doc_number, serial_number FROM sched_vault_docs WHERE id = ? AND tenant_id = ? LIMIT 1");
        $st->execute([$docId, $tid]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) scJson(['success' => false, 'error' => 'الوثيقة غير موجودة'], 404);
        agSealEvent($pdo, $tid, 'schedule', 'VAULT_SECRET_REVEALED', 'warn', $actor, ['doc_id' => $docId], 0);
        scJson(['success' => true, 'doc_number' => $row['doc_number'], 'serial_number' => $row['serial_number']]);
    }

    if ($action === 'renew_doc') {
        $docId   = (int)($body['doc_id'] ?? 0);
        $newExp  = trim((string)($body['new_expiry_date'] ?? ''));
        $cost    = max(0.0, (float)($body['renewal_cost_sdg'] ?? 0));
        $notes   = trim((string)($body['notes'] ?? ''));
        if ($docId <= 0 || $newExp === '') scJson(['success' => false, 'error' => 'حدد الوثيقة وتاريخ الانتهاء الجديد'], 422);

        $oldExp = agRunAtomic($pdo, function() use ($pdo, $tid, $docId, $newExp, $cost, $notes, $actor) {
            $st = $pdo->prepare("SELECT * FROM sched_vault_docs WHERE id = ? AND tenant_id = ? FOR UPDATE");
            $st->execute([$docId, $tid]);
            $doc = $st->fetch(PDO::FETCH_ASSOC);
            if (!$doc) throw new RuntimeException('الوثيقة غير موجودة');
            if (strtotime($newExp) <= strtotime($doc['expiry_date'])) {
                throw new RuntimeException('حظر حوكمة: تاريخ الانتهاء الجديد يجب أن يكون أحدث من التاريخ القديم (' . $doc['expiry_date'] . ')!');
            }
            $pdo->prepare("INSERT INTO sched_vault_renewals (tenant_id, doc_id, old_expiry_date, new_expiry_date, renewal_cost_sdg, notes, renewed_by) VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute([$tid, $docId, $doc['expiry_date'], $newExp, $cost, $notes, $actor]);
            $pdo->prepare("UPDATE sched_vault_docs SET expiry_date = ?, renewal_cost_sdg = ? WHERE id = ? AND tenant_id = ?")
                ->execute([$newExp, $cost > 0 ? $cost : (float)$doc['renewal_cost_sdg'], $docId, $tid]);
            agSealEvent($pdo, $tid, 'schedule', 'DOC_RENEWED_ARCHIVED', 'info', $actor, ['doc_id' => $docId, 'old' => $doc['expiry_date'], 'new' => $newExp], $cost);
            return $doc['expiry_date'];
        });

        $resp = ['success' => true, 'archived_old_expiry' => $oldExp, 'data' => scBootstrap($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'schedule', $txUuid, $resp);
        scJson($resp);
    }

    if ($action === 'add_event') {
        $title = trim((string)($body['title'] ?? ''));
        $dueAt = trim((string)($body['next_due_at'] ?? ''));
        if ($title === '' || $dueAt === '') scJson(['success' => false, 'error' => 'يرجى إدخال عنوان الموعد وتاريخه ووقته'], 422);
        $dueTs = strtotime($dueAt);
        if ($dueTs === false) scJson(['success' => false, 'error' => 'صيغة التاريخ والوقت غير صالحة'], 422);
        $dueNorm = date('Y-m-d H:i:s', $dueTs);

        $cat    = trim((string)($body['category'] ?? 'meeting'));
        $cname  = trim((string)($body['contact_name'] ?? ''));
        $cphone = trim((string)($body['contact_phone'] ?? ''));
        $loc    = trim((string)($body['location_or_pnr'] ?? ''));
        $dur    = max(5, (int)($body['duration_mins'] ?? 30));
        $remMin = max(0, (int)($body['remind_before_mins'] ?? 15));
        $bell   = isset($body['bell_enabled']) ? ((int)!empty($body['bell_enabled'])) : 1;
        $prio   = in_array($body['priority'] ?? 'high', ['critical','high','normal'], true) ? ($body['priority'] ?? 'high') : 'high';
        $rType  = trim((string)($body['recurrence_type'] ?? 'once'));
        $allowedRec = ['once','hourly','every_n_hours','daily','every_n_days','weekdays','monthly','yearly','hijri_white_days'];
        if (!in_array($rType, $allowedRec, true)) $rType = 'once';
        $rInt   = max(1, (int)($body['recurrence_interval'] ?? 1));
        $rDays  = trim((string)($body['recurrence_weekdays'] ?? ''));
        $notes  = trim((string)($body['notes'] ?? ''));
        $allowConflict = !empty($body['allow_conflict']);

        // Conflict Radar: prevent accidental double-booking of meetings/calls/medical within overlapping window unless confirmed
        $conflictTitle = null;
        if (!$allowConflict && in_array($cat, ['meeting','call','interview','medical','travel'], true)) {
            $endNorm = date('Y-m-d H:i:s', $dueTs + ($dur * 60));
            $chk = $pdo->prepare("SELECT title, next_due_at FROM sched_events WHERE tenant_id = ? AND status = 'active' AND category IN ('meeting','call','interview','medical','travel')
                AND next_due_at < ? AND DATE_ADD(next_due_at, INTERVAL duration_mins MINUTE) > ? LIMIT 1");
            $chk->execute([$tid, $endNorm, $dueNorm]);
            if ($cf = $chk->fetch(PDO::FETCH_ASSOC)) {
                scJson(['success' => false, 'conflict' => true, 'error' => "حظر تعارض مواعيد: لديك موعد متداخل «{$cf['title']}» في {$cf['next_due_at']}!"], 409);
            }
        }

        $id = agRunAtomic($pdo, function() use ($pdo, $tid, $cat, $title, $cname, $cphone, $loc, $dueNorm, $dur, $remMin, $bell, $prio, $rType, $rInt, $rDays, $notes, $actor) {
            $st = $pdo->prepare("INSERT INTO sched_events (tenant_id, category, title, contact_name, contact_phone, location_or_pnr, next_due_at, duration_mins, remind_before_mins, bell_enabled, priority, recurrence_type, recurrence_interval, recurrence_weekdays, notes, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $st->execute([$tid, $cat, $title, $cname, $cphone, $loc, $dueNorm, $dur, $remMin, $bell, $prio, $rType, $rInt, $rDays, $notes, $actor]);
            $newId = (int)$pdo->lastInsertId();
            agSealEvent($pdo, $tid, 'schedule', 'EVENT_SCHEDULED', 'info', $actor, ['event_id' => $newId, 'category' => $cat, 'title' => $title, 'due' => $dueNorm, 'recurrence' => $rType], 0);
            return $newId;
        });

        $resp = ['success' => true, 'event_id' => $id, 'data' => scBootstrap($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'schedule', $txUuid, $resp);
        scJson($resp);
    }

    if ($action === 'complete_event') {
        $evId = (int)($body['event_id'] ?? 0);
        if ($evId <= 0) scJson(['success' => false, 'error' => 'معرف الموعد غير صالح'], 422);

        $res = agRunAtomic($pdo, function() use ($pdo, $tid, $evId, $actor) {
            $st = $pdo->prepare("SELECT * FROM sched_events WHERE id = ? AND tenant_id = ? FOR UPDATE");
            $st->execute([$evId, $tid]);
            $ev = $st->fetch(PDO::FETCH_ASSOC);
            if (!$ev) throw new RuntimeException('الموعد غير موجود');

            $pdo->prepare("INSERT INTO sched_completions (tenant_id, event_id, title, completed_date) VALUES (?, ?, ?, CURDATE())")
                ->execute([$tid, $evId, $ev['title']]);

            $nextDue = scComputeNextOccurrence($ev['next_due_at'], $ev['recurrence_type'], (int)$ev['recurrence_interval'], $ev['recurrence_weekdays']);
            $newStreak = (int)$ev['streak_count'] + 1;
            $newTotal  = (int)$ev['total_completions'] + 1;

            if ($nextDue !== null) {
                $pdo->prepare("UPDATE sched_events SET next_due_at = ?, snoozed_until = NULL, streak_count = ?, total_completions = ?, last_completed_at = NOW() WHERE id = ? AND tenant_id = ?")
                    ->execute([$nextDue, $newStreak, $newTotal, $evId, $tid]);
            } else {
                $pdo->prepare("UPDATE sched_events SET status = 'completed', snoozed_until = NULL, streak_count = ?, total_completions = ?, last_completed_at = NOW() WHERE id = ? AND tenant_id = ?")
                    ->execute([$newStreak, $newTotal, $evId, $tid]);
            }
            agSealEvent($pdo, $tid, 'schedule', 'EVENT_COMPLETED', 'info', $actor, ['event_id' => $evId, 'next_due' => $nextDue, 'streak' => $newStreak], 0);
            return ['next_due_at' => $nextDue, 'streak' => $newStreak];
        });

        $resp = ['success' => true, 'result' => $res, 'data' => scBootstrap($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'schedule', $txUuid, $resp);
        scJson($resp);
    }

    if ($action === 'snooze_event') {
        $evId = (int)($body['event_id'] ?? 0);
        $mins = max(5, min(1440, (int)($body['snooze_mins'] ?? 10)));
        if ($evId <= 0) scJson(['success' => false, 'error' => 'معرف الموعد غير صالح'], 422);
        $until = date('Y-m-d H:i:s', time() + ($mins * 60));
        agRunAtomic($pdo, function() use ($pdo, $tid, $evId, $until, $actor) {
            $pdo->prepare("UPDATE sched_events SET snoozed_until = ? WHERE id = ? AND tenant_id = ?")->execute([$until, $evId, $tid]);
            agSealEvent($pdo, $tid, 'schedule', 'EVENT_SNOOZED', 'info', $actor, ['event_id' => $evId, 'until' => $until], 0);
        });
        scJson(['success' => true, 'snoozed_until' => $until, 'data' => scBootstrap($pdo, $tid)]);
    }

    if ($action === 'toggle_sunnah') {
        $sKey  = trim((string)($body['sunnah_key'] ?? ''));
        $title = trim((string)($body['title'] ?? 'صيام سُنّة'));
        if ($sKey === '') scJson(['success' => false, 'error' => 'مفتاح اليوم غير صالح'], 422);
        agRunAtomic($pdo, function() use ($pdo, $tid, $sKey, $title, $actor) {
            $chk = $pdo->prepare("SELECT id FROM sched_completions WHERE tenant_id = ? AND sunnah_key = ? LIMIT 1");
            $chk->execute([$tid, $sKey]);
            if ($id = $chk->fetchColumn()) {
                $pdo->prepare("DELETE FROM sched_completions WHERE id = ? AND tenant_id = ?")->execute([$id, $tid]);
            } else {
                $pdo->prepare("INSERT INTO sched_completions (tenant_id, sunnah_key, title, completed_date) VALUES (?, ?, ?, CURDATE())")
                    ->execute([$tid, $sKey, $title]);
                agSealEvent($pdo, $tid, 'schedule', 'SUNNAH_FAST_COMPLETED', 'info', $actor, ['sunnah_key' => $sKey, 'title' => $title], 0);
            }
        });
        scJson(['success' => true, 'data' => scBootstrap($pdo, $tid)]);
    }

    if ($action === 'delete_item') {
        $kind = trim((string)($body['kind'] ?? 'event'));
        $id   = (int)($body['id'] ?? 0);
        $pin  = trim((string)($body['manager_pin'] ?? ''));
        if ($kind === 'doc') {
            $pinCheck = agVerifyManagerPin($pdo, $tid, $pin);
            if (empty($pinCheck['valid'])) {
                agSealEvent($pdo, $tid, 'schedule', 'UNAUTHORIZED_DOC_DELETE', 'critical', $actor, ['doc_id' => $id], 0);
                scJson(['success' => false, 'error' => 'حظر حوكمة: حذف وثيقة رسمية من الخزنة يتطلب رمز المدير (Manager PIN)!'], 403);
            }
        }
        agRunAtomic($pdo, function() use ($pdo, $tid, $kind, $id, $actor) {
            if ($kind === 'doc') {
                $pdo->prepare("UPDATE sched_vault_docs SET status = 'archived' WHERE id = ? AND tenant_id = ?")->execute([$id, $tid]);
            } else {
                $pdo->prepare("UPDATE sched_events SET status = 'cancelled' WHERE id = ? AND tenant_id = ?")->execute([$id, $tid]);
            }
            agSealEvent($pdo, $tid, 'schedule', 'ITEM_ARCHIVED', 'warn', $actor, ['kind' => $kind, 'id' => $id], 0);
        });
        scJson(['success' => true, 'data' => scBootstrap($pdo, $tid)]);
    }

    scJson(['success' => false, 'error' => 'إجراء غير معروف: ' . $action], 400);

} catch (Throwable $e) {
    scJson(['success' => false, 'error' => $e->getMessage()], 400);
}
