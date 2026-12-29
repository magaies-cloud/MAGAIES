<?php
// MAGAIEES ERP 2027 - Unified Atomic PDC, Promissory Notes, Bounced Checks & AI Debt Aging Shield (12x1 + Sudan/MENA)
// Synthesizes: SAP Treasury + Oracle NetSuite + Kyriba AI + TallyPrime + Odoo + Zoho + Sage Intacct + Focus 9 + Onyx Pro + Al-Ameen + HighRadius AI + QuickBooks Positive Pay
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

// Zero-Clean Tenant-Isolated PDC Tables (Zero demo seeds!)
$stamp = sys_get_temp_dir() . '/magaies_pdc_v1.stamp';
if (!file_exists($stamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS pdc_checkbooks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            bank_name VARCHAR(140) NOT NULL,
            account_ref VARCHAR(80) NOT NULL DEFAULT '',
            serial_from BIGINT NOT NULL,
            serial_to BIGINT NOT NULL,
            last_used_serial BIGINT NOT NULL DEFAULT 0,
            currency VARCHAR(10) NOT NULL DEFAULT 'SDG',
            status ENUM('active','exhausted','closed') NOT NULL DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_pcb_t (tenant_id, bank_name, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS pdc_instruments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            doc_no VARCHAR(60) NOT NULL,
            instrument_type ENUM('outgoing_check','incoming_check','promissory_note','security_check') NOT NULL DEFAULT 'outgoing_check',
            check_no VARCHAR(80) NOT NULL,
            bank_name VARCHAR(140) NOT NULL DEFAULT 'خزينة الكمبيالات',
            party_type ENUM('customer','supplier','other') NOT NULL DEFAULT 'customer',
            party_id VARCHAR(100) NOT NULL DEFAULT '',
            party_name VARCHAR(180) NOT NULL,
            party_phone VARCHAR(40) NOT NULL DEFAULT '',
            currency VARCHAR(10) NOT NULL DEFAULT 'SDG',
            fx_rate DECIMAL(15,4) NOT NULL DEFAULT 1.0000,
            amount_orig DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            amount_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            paid_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            issue_date DATE NOT NULL,
            due_date DATE NOT NULL,
            status ENUM('in_vault','under_collection','cleared','endorsed','bounced','replaced','cancelled') NOT NULL DEFAULT 'in_vault',
            endorsed_to_name VARCHAR(180) NULL,
            endorsed_at DATETIME NULL,
            bounce_reason VARCHAR(255) NULL,
            bounce_fee_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            bounced_at DATETIME NULL,
            replaced_by_id INT NULL,
            series_group VARCHAR(60) NULL,
            notes VARCHAR(255) NULL,
            positive_pay_hash VARCHAR(32) NOT NULL,
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_pdc_t_bank_no (tenant_id, bank_name, check_no),
            INDEX idx_pdc_t_due (tenant_id, status, due_date),
            INDEX idx_pdc_t_party (tenant_id, party_name, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS pdc_events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            instrument_id INT NOT NULL,
            event_type VARCHAR(48) NOT NULL,
            amount_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            actor_name VARCHAR(120) NOT NULL DEFAULT 'النظام',
            details VARCHAR(300) NOT NULL,
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_pe_t_i (tenant_id, instrument_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stamp, (string)time());
    } catch (Throwable $e) {}
}

function pdcLoadUsdRate($pdo, $tid) {
    try {
        $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, ?, ?) LIMIT 1");
        $st->execute(['tenant_' . $tid . '_usd_rate', 'tenant_' . $tid . '_exchange_rate', 'usd_rate']);
        $v = (float)$st->fetchColumn();
        return ($v > 1) ? $v : 2500.0;
    } catch (Throwable $e) { return 2500.0; }
}

function pdcPositivePayHash($tid, $bank, $checkNo, $amountSdg, $dueDate, $partyName) {
    return strtoupper(substr(hash('sha256', 'PP2027|' . $tid . '|' . trim($bank) . '|' . trim($checkNo) . '|' . round((float)$amountSdg, 2) . '|' . trim($dueDate) . '|' . trim($partyName)), 0, 20));
}

function pdcLoadBankBalances($pdo, $tid) {
    $banks = [];
    foreach (['banks', 'bank_accounts', 'safes'] as $tbl) {
        try {
            $st = $pdo->prepare("SELECT id, data FROM $tbl WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 100");
            $st->execute([$tid]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode((string)$r['data'], true) ?: [];
                $nm = trim((string)($d['name'] ?? $d['bankName'] ?? $d['accountName'] ?? ''));
                if ($nm === '') continue;
                $bal = (float)($d['balance_sdg'] ?? $d['balance'] ?? $d['currentBalance'] ?? 0);
                if (!isset($banks[$nm])) $banks[$nm] = ['name' => $nm, 'actual_balance_sdg' => round($bal, 2), 'source' => $tbl];
            }
        } catch (Throwable $e) {}
    }
    return $banks;
}

function pdcLoadParties($pdo, $tid) {
    $parties = [];
    foreach (['customers' => 'customer', 'suppliers' => 'supplier'] as $tbl => $ptype) {
        try {
            $st = $pdo->prepare("SELECT id, frontend_id, data FROM $tbl WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 400");
            $st->execute([$tid]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode((string)$r['data'], true) ?: [];
                $nm = trim((string)($d['name'] ?? ''));
                if ($nm === '') continue;
                $parties[] = [
                    'type' => $ptype,
                    'id' => (string)($d['id'] ?? $r['frontend_id'] ?? ($ptype . '-' . $r['id'])),
                    'name' => $nm,
                    'phone' => preg_replace('/[^\d]/', '', (string)($d['phone'] ?? $d['whatsapp'] ?? $d['mobile'] ?? '')),
                    'credit_limit' => (float)($d['creditLimit'] ?? $d['credit_limit'] ?? 0),
                    'balance_sdg' => round((float)($d['balance_sdg'] ?? $d['balance'] ?? 0), 2)
                ];
            }
        } catch (Throwable $e) {}
    }
    return $parties;
}

// ============================================================================
// 1. BOOTSTRAP — Full 12x1 PDC + Bounced Checks + Debt Aging + AI Coverage Radar
// ============================================================================
if ($action === 'bootstrap') {
    $usdRate = pdcLoadUsdRate($pdo, $activeTid);
    $banksMap = pdcLoadBankBalances($pdo, $activeTid);
    $parties = pdcLoadParties($pdo, $activeTid);
    $partyMap = [];
    foreach ($parties as $p) $partyMap[mb_strtolower($p['name'], 'UTF-8')] = $p;

    $stCB = $pdo->prepare("SELECT * FROM pdc_checkbooks WHERE tenant_id = ? ORDER BY id DESC");
    $stCB->execute([$activeTid]);
    $checkbooks = $stCB->fetchAll(PDO::FETCH_ASSOC);

    $stI = $pdo->prepare("SELECT * FROM pdc_instruments WHERE tenant_id = ? ORDER BY due_date ASC, id DESC LIMIT 500");
    $stI->execute([$activeTid]);
    $rows = $stI->fetchAll(PDO::FETCH_ASSOC);

    $today = date('Y-m-d');
    $todayTs = strtotime($today);
    $d7Ts = strtotime('+7 days', $todayTs);
    $d30Ts = strtotime('+30 days', $todayTs);

    $kpis = [
        'outgoing_active_sdg' => 0.0, 'incoming_active_sdg' => 0.0,
        'due_today_count' => 0, 'due_7d_outgoing_sdg' => 0.0, 'due_7d_incoming_sdg' => 0.0,
        'bounced_count' => 0, 'bounced_total_sdg' => 0.0,
        'security_count' => 0, 'security_total_sdg' => 0.0,
        'overdue_debt_sdg' => 0.0, 'deficit_banks_count' => 0
    ];

    $bankCoverage = [];
    foreach ($banksMap as $bn => $bi) {
        $bankCoverage[$bn] = ['bank_name' => $bn, 'actual_balance_sdg' => $bi['actual_balance_sdg'], 'out_7d_sdg' => 0.0, 'out_30d_sdg' => 0.0, 'out_all_sdg' => 0.0, 'in_7d_sdg' => 0.0, 'projected_7d_sdg' => $bi['actual_balance_sdg'], 'projected_all_sdg' => $bi['actual_balance_sdg'], 'deficit_7d' => false];
    }

    // Debt Aging Buckets (0-30, 31-60, 61-90, +90) + HighRadius AI Party Risk & Debt Consumption
    $agingBuckets = ['b0_30' => 0.0, 'b31_60' => 0.0, 'b61_90' => 0.0, 'b90_plus' => 0.0];
    $partyRisk = []; // party_name => metrics
    $calendar = ['overdue_bounced' => [], 'due_today' => [], 'due_7d' => [], 'due_30d' => [], 'security' => []];
    $tamperBroken = 0;

    foreach ($rows as &$r) {
        $amt = (float)$r['amount_sdg'];
        $paid = (float)$r['paid_sdg'];
        $rem = max(0.0, round($amt + (float)$r['bounce_fee_sdg'] - $paid, 2));
        $dueTs = strtotime((string)$r['due_date']);
        $daysDiff = (int)floor(($dueTs - $todayTs) / 86400); // negative = overdue!
        $daysOverdue = ($daysDiff < 0) ? abs($daysDiff) : 0;

        // Verify QuickBooks Positive Pay anti-tamper hash live!
        $expHash = pdcPositivePayHash($activeTid, $r['bank_name'], $r['check_no'], $amt, $r['due_date'], $r['party_name']);
        $r['tamper_ok'] = hash_equals($expHash, (string)$r['positive_pay_hash']);
        if (!$r['tamper_ok']) $tamperBroken++;

        $r['remaining_sdg'] = $rem;
        $r['days_until_due'] = $daysDiff;
        $r['days_overdue'] = $daysOverdue;
        $r['amortization_pct'] = ($amt > 0) ? min(100, round(($paid / $amt) * 100, 1)) : 0.0;

        // Zoho Books WhatsApp Reminder Link
        $waTxt = ($r['status'] === 'bounced')
            ? ("⚠️ *إشعار شيك مرتد / راجع*\nالأخ/السادة {$r['party_name']}، نفيدكم بارتداد الورقة رقم ({$r['check_no']}) بمبلغ " . number_format($rem, 2) . " ج.س المستحقة بتاريخ {$r['due_date']}. يرجى المراجعة والتسوية العاجلة.")
            : ("📅 *تذكير ودي بموعد استحقاق*\nالأخ/السادة {$r['party_name']}، نذكّركم بقرب موعد استحقاق الورقة رقم ({$r['check_no']}) بمبلغ " . number_format($rem, 2) . " ج.س بتاريخ {$r['due_date']}. شاكرين تعاونكم.");
        $r['wa_link'] = ($r['party_phone'] !== '' ? ('https://wa.me/' . $r['party_phone']) : 'https://wa.me/') . '?text=' . rawurlencode($waTxt);

        $isActive = in_array($r['status'], ['in_vault', 'under_collection'], true);
        $isBounced = ($r['status'] === 'bounced');
        $isSecurity = ($r['instrument_type'] === 'security_check');
        $isOutgoing = ($r['instrument_type'] === 'outgoing_check');
        $isIncoming = in_array($r['instrument_type'], ['incoming_check', 'promissory_note'], true);

        // Party Risk & Debt Consumption Tracking (HighRadius AI)
        $pk = mb_strtolower((string)$r['party_name'], 'UTF-8');
        if (!isset($partyRisk[$pk])) {
            $pm = $partyMap[$pk] ?? null;
            $partyRisk[$pk] = [
                'party_name' => $r['party_name'], 'party_type' => $r['party_type'], 'phone' => $r['party_phone'],
                'credit_limit' => $pm ? (float)$pm['credit_limit'] : 0.0,
                'total_instruments' => 0, 'bounced_count' => 0, 'bounced_sdg' => 0.0,
                'active_debt_sdg' => 0.0, 'paid_sdg' => 0.0, 'max_overdue_days' => 0,
                'aging_0_30' => 0.0, 'aging_31_60' => 0.0, 'aging_61_90' => 0.0, 'aging_90p' => 0.0
            ];
        }
        $partyRisk[$pk]['total_instruments']++;
        $partyRisk[$pk]['paid_sdg'] += $paid;
        if ($isBounced) {
            $partyRisk[$pk]['bounced_count']++;
            $partyRisk[$pk]['bounced_sdg'] += $rem;
        }

        if ($isSecurity) {
            if ($isActive) {
                $kpis['security_count']++;
                $kpis['security_total_sdg'] += $amt;
                $calendar['security'][] = $r;
            }
            continue; // Focus 9 rule: Security checks NEVER pollute liquidity coverage!
        }

        if ($isBounced) {
            $kpis['bounced_count']++;
            $kpis['bounced_total_sdg'] += $rem;
            $calendar['overdue_bounced'][] = $r;
        }

        if ($isIncoming && ($isActive || $isBounced) && $rem > 0) {
            $kpis['incoming_active_sdg'] += $rem;
            $partyRisk[$pk]['active_debt_sdg'] += $rem;
            if ($daysOverdue > $partyRisk[$pk]['max_overdue_days']) $partyRisk[$pk]['max_overdue_days'] = $daysOverdue;
            if ($daysOverdue > 0 || $isBounced) {
                $kpis['overdue_debt_sdg'] += $rem;
                $ageD = max($daysOverdue, 1);
                if ($ageD <= 30) { $agingBuckets['b0_30'] += $rem; $partyRisk[$pk]['aging_0_30'] += $rem; }
                elseif ($ageD <= 60) { $agingBuckets['b31_60'] += $rem; $partyRisk[$pk]['aging_31_60'] += $rem; }
                elseif ($ageD <= 90) { $agingBuckets['b61_90'] += $rem; $partyRisk[$pk]['aging_61_90'] += $rem; }
                else { $agingBuckets['b90_plus'] += $rem; $partyRisk[$pk]['aging_90p'] += $rem; }
            }
        }

        if ($isActive) {
            $bn = (string)$r['bank_name'];
            if (!isset($bankCoverage[$bn])) {
                $bankCoverage[$bn] = ['bank_name' => $bn, 'actual_balance_sdg' => 0.0, 'out_7d_sdg' => 0.0, 'out_30d_sdg' => 0.0, 'out_all_sdg' => 0.0, 'in_7d_sdg' => 0.0, 'projected_7d_sdg' => 0.0, 'projected_all_sdg' => 0.0, 'deficit_7d' => false];
            }
            if ($isOutgoing) {
                $kpis['outgoing_active_sdg'] += $rem;
                $bankCoverage[$bn]['out_all_sdg'] += $rem;
                if ($dueTs <= $d7Ts) { $kpis['due_7d_outgoing_sdg'] += $rem; $bankCoverage[$bn]['out_7d_sdg'] += $rem; }
                if ($dueTs <= $d30Ts) $bankCoverage[$bn]['out_30d_sdg'] += $rem;
            } elseif ($isIncoming && $dueTs <= $d7Ts) {
                $kpis['due_7d_incoming_sdg'] += $rem;
                $bankCoverage[$bn]['in_7d_sdg'] += $rem;
            }

            if ($daysDiff < 0) $calendar['overdue_bounced'][] = $r;
            elseif ($daysDiff === 0) { $kpis['due_today_count']++; $calendar['due_today'][] = $r; }
            elseif ($daysDiff <= 7) $calendar['due_7d'][] = $r;
            elseif ($daysDiff <= 30) $calendar['due_30d'][] = $r;
        }
    }
    unset($r);

    // Finalize Kyriba + Tally Projected Bank Coverage & Deficit Alerts
    foreach ($bankCoverage as &$bc) {
        $bc['projected_7d_sdg'] = round($bc['actual_balance_sdg'] - $bc['out_7d_sdg'], 2);
        $bc['projected_all_sdg'] = round($bc['actual_balance_sdg'] - $bc['out_all_sdg'], 2);
        $bc['deficit_7d'] = ($bc['out_7d_sdg'] > 0 && $bc['projected_7d_sdg'] < 0);
        if ($bc['deficit_7d']) $kpis['deficit_banks_count']++;
    }
    unset($bc);

    // Finalize HighRadius AI Risk Score & Debt Consumption Leaderboard
    $debtRiskList = [];
    foreach ($partyRisk as $pr) {
        $bounceRate = ($pr['total_instruments'] > 0) ? round(($pr['bounced_count'] / $pr['total_instruments']) * 100, 1) : 0.0;
        $debtConsPct = ($pr['credit_limit'] > 0) ? round(($pr['active_debt_sdg'] / $pr['credit_limit']) * 100, 1) : 0.0;
        $score = min(100, ($pr['bounced_count'] * 35) + ($pr['max_overdue_days'] > 60 ? 30 : ($pr['max_overdue_days'] > 30 ? 15 : 0)) + ($debtConsPct > 90 ? 20 : 0));
        $tier = ($pr['bounced_count'] >= 2 || $score >= 70) ? 'blacklisted' : (($pr['bounced_count'] === 1 || $score >= 30) ? 'warning' : 'trusted');
        $advice = ($tier === 'blacklisted') ? '🚫 حظر AI: عميل متكرر الارتداد — يُمنع قبول شيك آجل إلا بـ Manager PIN'
            : (($tier === 'warning') ? '⚠️ تحذير AI: سجل ارتداد/تأخر — يُنصح بتحصيل كاش أو ضمان قوي'
            : '✅ سجل سداد والتزام ممتاز');
        $pr['bounce_rate_pct'] = $bounceRate;
        $pr['debt_consumption_pct'] = $debtConsPct;
        $pr['ai_risk_score'] = $score;
        $pr['tier'] = $tier;
        $pr['ai_advice'] = $advice;
        $debtRiskList[] = $pr;
    }
    usort($debtRiskList, fn($a, $b) => $b['ai_risk_score'] <=> $a['ai_risk_score']);

    $alerts = [];
    try {
        $stA = $pdo->prepare("SELECT event_type, severity, actor_name, amount_sdg, details, seal_hash, created_at FROM magaies_atomic_gov_chain WHERE tenant_id = ? AND module_name = 'pdc' ORDER BY id DESC LIMIT 25");
        $stA->execute([$activeTid]);
        $alerts = $stA->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}

    echo json_encode([
        'success' => true,
        'usd_rate' => $usdRate,
        'kpis' => $kpis,
        'positive_pay_intact' => ($tamperBroken === 0),
        'positive_pay_broken' => $tamperBroken,
        'bank_coverage' => array_values($bankCoverage),
        'aging_buckets' => $agingBuckets,
        'debt_risk_list' => $debtRiskList,
        'calendar' => $calendar,
        'checkbooks' => $checkbooks,
        'instruments' => $rows,
        'parties' => $parties,
        'gov_alerts' => $alerts
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Idempotency guard for POST mutations
$txUuid = trim((string)($jsonBody['tx_uuid'] ?? ''));
if ($method === 'POST' && $txUuid !== '') {
    $cached = agCheckIdempotency($pdo, $activeTid, 'pdc', $txUuid);
    if ($cached) { echo json_encode($cached, JSON_UNESCAPED_UNICODE); exit; }
}

// ============================================================================
// 2. REGISTER CHECKBOOK VAULT (Onyx Pro Serial Control)
// ============================================================================
if ($action === 'register_checkbook') {
    $bank = trim((string)($jsonBody['bank_name'] ?? ''));
    $from = (int)($jsonBody['serial_from'] ?? 0);
    $to = (int)($jsonBody['serial_to'] ?? 0);
    $acc = trim((string)($jsonBody['account_ref'] ?? ''));
    $cur = strtoupper(trim((string)($jsonBody['currency'] ?? 'SDG')));
    if ($bank === '' || $from <= 0 || $to < $from) {
        echo json_encode(['success' => false, 'error' => 'أدخل اسم البنك ونطاق أرقام دفتر الشيكات بشكل صحيح'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $pdo->prepare("INSERT INTO pdc_checkbooks (tenant_id, bank_name, account_ref, serial_from, serial_to, last_used_serial, currency) VALUES (?, ?, ?, ?, ?, ?, ?)")
        ->execute([$activeTid, $bank, $acc, $from, $to, $from - 1, $cur]);
    $cbId = (int)$pdo->lastInsertId();
    $seal = agSealEvent($pdo, $activeTid, 'pdc', 'checkbook_registered', 'info', 'أمين الخزينة', "تسجيل دفتر شيكات {$bank} من رقم {$from} إلى {$to}", 0);
    $resp = ['success' => true, 'checkbook_id' => $cbId, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'pdc', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 3. CREATE INSTRUMENT OR AUTO-INSTALLMENT SERIES (Onyx + HighRadius AI + Kyriba + Al-Ameen + Positive Pay)
// ============================================================================
if ($action === 'create_instrument') {
    $type = in_array((string)($jsonBody['instrument_type'] ?? 'outgoing_check'), ['outgoing_check','incoming_check','promissory_note','security_check'], true) ? (string)$jsonBody['instrument_type'] : 'outgoing_check';
    $bank = trim((string)($jsonBody['bank_name'] ?? '')) ?: ($type === 'promissory_note' ? 'خزينة الكمبيالات' : 'بنك غير محدد');
    $checkNo = trim((string)($jsonBody['check_no'] ?? ''));
    $partyType = in_array((string)($jsonBody['party_type'] ?? 'customer'), ['customer','supplier','other'], true) ? (string)$jsonBody['party_type'] : 'customer';
    $partyId = trim((string)($jsonBody['party_id'] ?? ''));
    $partyName = trim((string)($jsonBody['party_name'] ?? ''));
    $partyPhone = preg_replace('/[^\d]/', '', (string)($jsonBody['party_phone'] ?? ''));
    $cur = strtoupper(trim((string)($jsonBody['currency'] ?? 'SDG')));
    $usdRate = pdcLoadUsdRate($pdo, $activeTid);
    $fx = ($cur === 'USD') ? max(1.0, (float)($jsonBody['fx_rate'] ?? $usdRate)) : 1.0;
    $totalOrig = (float)($jsonBody['amount'] ?? 0);
    $issueDate = trim((string)($jsonBody['issue_date'] ?? '')) ?: date('Y-m-d');
    $firstDue = trim((string)($jsonBody['due_date'] ?? '')) ?: date('Y-m-d', strtotime('+30 days'));
    $instCount = max(1, min(36, (int)($jsonBody['installments_count'] ?? 1)));
    $notes = trim((string)($jsonBody['notes'] ?? ''));
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));
    $actor = trim((string)($jsonBody['actor'] ?? 'مسؤول الخزينة'));

    if ($checkNo === '' || $partyName === '' || $totalOrig <= 0) {
        echo json_encode(['success' => false, 'error' => 'أدخل رقم الشيك/الكمبيالة واسم الطرف والمبلغ الصحيح'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // PREVENTIVE SHIELD 1 (HighRadius AI Blacklist): Block incoming PDC/Note from customer with >=2 bounced checks unless Manager PIN!
    if (in_array($type, ['incoming_check', 'promissory_note'], true)) {
        $stB = $pdo->prepare("SELECT COUNT(*) FROM pdc_instruments WHERE tenant_id = ? AND party_name = ? AND status = 'bounced'");
        $stB->execute([$activeTid, $partyName]);
        $priorBounces = (int)$stB->fetchColumn();
        if ($priorBounces >= 2) {
            $check = ($pin !== '') ? agVerifyManagerPin($pdo, $activeTid, $pin) : ['valid' => false];
            if (empty($check['valid'])) {
                $seal = agSealEvent($pdo, $activeTid, 'pdc', 'blacklisted_customer_pdc_blocked', 'critical', $actor, "🚫 حظر AI (HighRadius): محاولة قبول ورقة آجلة من العميل ({$partyName}) الذي لديه ({$priorBounces}) شيكات راجعة مسبقاً!", round($totalOrig * $fx, 2));
                echo json_encode(['success' => false, 'blocked' => true, 'need_pin' => true, 'reason' => 'high_bounce_risk', 'prior_bounces' => $priorBounces, 'error' => "🚫 حظر ذكي (HighRadius AI): العميل ({$partyName}) ارتدّت له {$priorBounces} شيكات سابقاً! يلزم رمز المدير السري (Manager PIN) للموافقة الاستثنائية.", 'seal' => $seal], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    }

    // Build single or N auto-installment rows (Al-Ameen Auto-Split Generator)
    $perOrig = round($totalOrig / $instCount, 2);
    $seriesGroup = ($instCount > 1) ? ('SER-' . date('ymd-His')) : null;
    $planned = [];
    for ($i = 0; $i < $instCount; $i++) {
        $cNo = ($instCount === 1) ? $checkNo : (ctype_digit($checkNo) ? (string)((int)$checkNo + $i) : ($checkNo . '-' . ($i + 1)));
        $dDate = ($i === 0) ? $firstDue : date('Y-m-d', strtotime("+{$i} month", strtotime($firstDue)));
        $amtO = ($i === $instCount - 1) ? round($totalOrig - ($perOrig * ($instCount - 1)), 2) : $perOrig;
        $amtS = round($amtO * $fx, 2);
        $planned[] = ['check_no' => $cNo, 'due_date' => $dDate, 'amount_orig' => $amtO, 'amount_sdg' => $amtS];
    }

    // PREVENTIVE SHIELD 2 (Onyx Pro): Check duplicate check_no on same bank before inserting!
    foreach ($planned as $pl) {
        $stDup = $pdo->prepare("SELECT id FROM pdc_instruments WHERE tenant_id = ? AND bank_name = ? AND check_no = ? LIMIT 1");
        $stDup->execute([$activeTid, $bank, $pl['check_no']]);
        if ($stDup->fetchColumn()) {
            $seal = agSealEvent($pdo, $activeTid, 'pdc', 'duplicate_check_no_blocked', 'critical', $actor, "🛑 حظر تكرار رقم شيك (Onyx): الرقم ({$pl['check_no']}) مسجل مسبقاً على ({$bank})!", $pl['amount_sdg']);
            echo json_encode(['success' => false, 'blocked' => true, 'reason' => 'duplicate_check_no', 'error' => "🛑 حظر وقائي: رقم الشيك/الكمبيالة ({$pl['check_no']}) مسجل مسبقاً على ({$bank})!", 'seal' => $seal], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // Kyriba Pre-Bounce Liquidity Check on Outgoing Checks due within 7 days!
    $preBounceWarn = '';
    if ($type === 'outgoing_check') {
        $banksMap = pdcLoadBankBalances($pdo, $activeTid);
        $bankBal = isset($banksMap[$bank]) ? (float)$banksMap[$bank]['actual_balance_sdg'] : null;
        if ($bankBal !== null) {
            $stOut7 = $pdo->prepare("SELECT COALESCE(SUM(amount_sdg - paid_sdg),0) FROM pdc_instruments WHERE tenant_id = ? AND bank_name = ? AND instrument_type = 'outgoing_check' AND status IN ('in_vault','under_collection') AND due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)");
            $stOut7->execute([$activeTid, $bank]);
            $existOut7 = (float)$stOut7->fetchColumn();
            $add7 = 0.0;
            foreach ($planned as $pl) { if (strtotime($pl['due_date']) <= strtotime('+7 days')) $add7 += $pl['amount_sdg']; }
            if ($add7 > 0 && ($bankBal - ($existOut7 + $add7)) < 0) {
                $shortfall = round(($existOut7 + $add7) - $bankBal, 2);
                $preBounceWarn = "🚨 تحذير ارتداد مبكر (Kyriba): رصيد ({$bank}) الحالي ينقصه " . number_format($shortfall, 2) . " ج.س لتغطية شيكات الأسبوع القادم!";
            }
        }
    }

    $createdIds = []; $seal = '';
    agRunAtomic($pdo, function() use ($pdo, $activeTid, $type, $bank, $partyType, $partyId, $partyName, $partyPhone, $cur, $fx, $issueDate, $seriesGroup, $notes, $planned, $actor, $preBounceWarn, &$createdIds, &$seal) {
        $totSdg = array_sum(array_column($planned, 'amount_sdg'));
        $sev = ($preBounceWarn !== '') ? 'critical' : 'info';
        $det = ($preBounceWarn !== '')
            ? ($preBounceWarn . " | شيك {$planned[0]['check_no']} للطرف {$partyName}")
            : ("إصدار/استلام " . count($planned) . " ورقة ({$type}) — الطرف: {$partyName} | البنك: {$bank} | الإجمالي: " . number_format($totSdg, 2) . " ج.س");
        $seal = agSealEvent($pdo, $activeTid, 'pdc', $preBounceWarn ? 'pre_bounce_deficit_alert' : 'pdc_created', $sev, $actor, $det, $totSdg);

        foreach ($planned as $idx => $pl) {
            $docNo = 'PDC-' . date('ymd-His') . '-' . ($idx + 1);
            $ppHash = pdcPositivePayHash($activeTid, $bank, $pl['check_no'], $pl['amount_sdg'], $pl['due_date'], $partyName);
            $pdo->prepare("INSERT INTO pdc_instruments (tenant_id, doc_no, instrument_type, check_no, bank_name, party_type, party_id, party_name, party_phone, currency, fx_rate, amount_orig, amount_sdg, issue_date, due_date, series_group, notes, positive_pay_hash, seal_hash)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([$activeTid, $docNo, $type, $pl['check_no'], $bank, $partyType, $partyId, $partyName, $partyPhone, $cur, $fx, $pl['amount_orig'], $pl['amount_sdg'], $issueDate, $pl['due_date'], $seriesGroup, $notes ?: null, $ppHash, $seal]);
            $nid = (int)$pdo->lastInsertId();
            $createdIds[] = $nid;
            $pdo->prepare("INSERT INTO pdc_events (tenant_id, instrument_id, event_type, amount_sdg, actor_name, details, seal_hash) VALUES (?, ?, 'created', ?, ?, ?, ?)")
                ->execute([$activeTid, $nid, $pl['amount_sdg'], $actor, "تسجيل الورقة {$pl['check_no']} باستحقاق {$pl['due_date']}", $seal]);

            // Update Onyx checkbook last_used_serial if numeric and within a registered checkbook
            if ($type === 'outgoing_check' && ctype_digit($pl['check_no'])) {
                $num = (int)$pl['check_no'];
                $pdo->prepare("UPDATE pdc_checkbooks SET last_used_serial = GREATEST(last_used_serial, ?), status = IF(? >= serial_to, 'exhausted', status) WHERE tenant_id = ? AND bank_name = ? AND ? BETWEEN serial_from AND serial_to")
                    ->execute([$num, $num, $activeTid, $bank, $num]);
            }
        }
    });

    $resp = ['success' => true, 'created_ids' => $createdIds, 'count' => count($createdIds), 'pre_bounce_warning' => $preBounceWarn, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'pdc', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 4. ATOMIC LIFECYCLE TRANSITIONS (SAP + Odoo Endorse/Bounce + Partial Debt Amortization + Replace/Cancel PIN)
// ============================================================================
if ($action === 'transition_status') {
    $id = (int)($jsonBody['instrument_id'] ?? 0);
    $op = (string)($jsonBody['operation'] ?? ''); // deposit_bank | clear | partial_pay | endorse | bounce | replace | cancel
    $actor = trim((string)($jsonBody['actor'] ?? 'مسؤول الخزينة'));
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));

    $st = $pdo->prepare("SELECT * FROM pdc_instruments WHERE id = ? AND tenant_id = ? LIMIT 1");
    $st->execute([$id, $activeTid]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) { echo json_encode(['success' => false, 'error' => 'الورقة المالية غير موجودة'], JSON_UNESCAPED_UNICODE); exit; }

    // PIN Gate for sensitive mutations (cancel / replace)
    if (in_array($op, ['cancel', 'replace'], true)) {
        $check = agVerifyManagerPin($pdo, $activeTid, $pin);
        if (empty($check['valid'])) {
            echo json_encode(['success' => false, 'need_pin' => true, 'error' => '🔐 يلزم رمز المدير السري (Manager PIN) لإلغاء أو استبدال الشيك/الكمبيالة!'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $seal = ''; $newStatus = $row['status']; $newId = 0; $msg = '';
    agRunAtomic($pdo, function() use ($pdo, $activeTid, $id, $row, $op, $jsonBody, $actor, &$seal, &$newStatus, &$newId, &$msg) {
        $pdo->prepare("SELECT id FROM pdc_instruments WHERE id = ? AND tenant_id = ? FOR UPDATE")->execute([$id, $activeTid]);
        $amt = (float)$row['amount_sdg'];
        $paid = (float)$row['paid_sdg'];
        $fee = (float)$row['bounce_fee_sdg'];

        if ($op === 'deposit_bank') {
            $newStatus = 'under_collection';
            $msg = "إيداع الورقة ({$row['check_no']}) للتحصيل في ({$row['bank_name']})";
            $seal = agSealEvent($pdo, $activeTid, 'pdc', 'pdc_deposited', 'info', $actor, $msg, $amt);
            $pdo->prepare("UPDATE pdc_instruments SET status='under_collection', seal_hash=? WHERE id=? AND tenant_id=?")->execute([$seal, $id, $activeTid]);
        } elseif ($op === 'clear') {
            $newStatus = 'cleared';
            $fullPay = round($amt + $fee, 2);
            $msg = "✅ تحصيل/صرف نهائي للورقة ({$row['check_no']}) — {$row['party_name']} بمبلغ " . number_format($fullPay, 2) . " ج.س";
            $seal = agSealEvent($pdo, $activeTid, 'pdc', 'pdc_cleared', 'info', $actor, $msg, $fullPay);
            $pdo->prepare("UPDATE pdc_instruments SET status='cleared', paid_sdg=?, seal_hash=? WHERE id=? AND tenant_id=?")->execute([$fullPay, $seal, $id, $activeTid]);
        } elseif ($op === 'partial_pay') {
            $payAmt = max(0.0, (float)($jsonBody['pay_amount_sdg'] ?? 0));
            if ($payAmt <= 0) throw new RuntimeException('أدخل مبلغ السداد الجزئي الصحيح');
            $newPaid = round($paid + $payAmt, 2);
            $totalDue = round($amt + $fee, 2);
            $newStatus = ($newPaid >= $totalDue - 0.01) ? 'cleared' : $row['status'];
            $msg = "💵 استهلاك/سداد جزئي على ({$row['check_no']}) بقيمة " . number_format($payAmt, 2) . " ج.س (إجمالي المسدد: " . number_format($newPaid, 2) . " من " . number_format($totalDue, 2) . ")";
            $seal = agSealEvent($pdo, $activeTid, 'pdc', 'pdc_partial_payment', 'info', $actor, $msg, $payAmt);
            $pdo->prepare("UPDATE pdc_instruments SET paid_sdg=?, status=?, seal_hash=? WHERE id=? AND tenant_id=?")->execute([$newPaid, $newStatus, $seal, $id, $activeTid]);
        } elseif ($op === 'endorse') {
            $toName = trim((string)($jsonBody['endorsed_to_name'] ?? ''));
            if ($toName === '') throw new RuntimeException('أدخل اسم المورد أو المستفيد الذي ظُهّر له الشيك');
            $newStatus = 'endorsed';
            $msg = "🔄 تظهير الشيك الوارد ({$row['check_no']}) من ({$row['party_name']}) إلى المورد ({$toName}) بمبلغ " . number_format($amt, 2) . " ج.س";
            $seal = agSealEvent($pdo, $activeTid, 'pdc', 'pdc_endorsed', 'info', $actor, $msg, $amt);
            $pdo->prepare("UPDATE pdc_instruments SET status='endorsed', endorsed_to_name=?, endorsed_at=NOW(), seal_hash=? WHERE id=? AND tenant_id=?")->execute([$toName, $seal, $id, $activeTid]);
        } elseif ($op === 'bounce') {
            $reason = trim((string)($jsonBody['bounce_reason'] ?? 'عدم كفاية الرصيد (NSF)'));
            $bFee = max(0.0, (float)($jsonBody['bounce_fee_sdg'] ?? 0));
            $newStatus = 'bounced';
            $msg = "🚨 شيك راجع/مرتد! الورقة ({$row['check_no']}) — {$row['party_name']} ({$row['bank_name']}) بمبلغ " . number_format($amt, 2) . " ج.س | السبب: {$reason}";
            $seal = agSealEvent($pdo, $activeTid, 'pdc', 'pdc_bounced_alert', 'critical', $actor, $msg, $amt);
            $pdo->prepare("UPDATE pdc_instruments SET status='bounced', bounce_reason=?, bounce_fee_sdg=?, bounced_at=NOW(), seal_hash=? WHERE id=? AND tenant_id=?")->execute([$reason, $bFee, $seal, $id, $activeTid]);
        } elseif ($op === 'replace') {
            $newChk = trim((string)($jsonBody['new_check_no'] ?? ''));
            $newDue = trim((string)($jsonBody['new_due_date'] ?? ''));
            if ($newChk === '' || $newDue === '') throw new RuntimeException('أدخل رقم الورقة البديلة وتاريخ استحقاقها الجديد');
            $remAmt = max(1.0, round($amt + $fee - $paid, 2));
            $ppHash = pdcPositivePayHash($activeTid, $row['bank_name'], $newChk, $remAmt, $newDue, $row['party_name']);
            $msg = "♻️ استبدال الورقة ({$row['check_no']}) بالورقة الجديدة ({$newChk}) بتاريخ استحقاق {$newDue}";
            $seal = agSealEvent($pdo, $activeTid, 'pdc', 'pdc_replaced', 'warn', $actor, $msg, $remAmt);
            $docNo = 'PDC-REP-' . date('ymd-His');
            $pdo->prepare("INSERT INTO pdc_instruments (tenant_id, doc_no, instrument_type, check_no, bank_name, party_type, party_id, party_name, party_phone, currency, fx_rate, amount_orig, amount_sdg, issue_date, due_date, notes, positive_pay_hash, seal_hash)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'SDG', 1, ?, ?, CURDATE(), ?, ?, ?, ?)")
                ->execute([$activeTid, $docNo, $row['instrument_type'], $newChk, $row['bank_name'], $row['party_type'], $row['party_id'], $row['party_name'], $row['party_phone'], $remAmt, $remAmt, $newDue, "بديل الورقة #{$row['check_no']}", $ppHash, $seal]);
            $newId = (int)$pdo->lastInsertId();
            $newStatus = 'replaced';
            $pdo->prepare("UPDATE pdc_instruments SET status='replaced', replaced_by_id=?, seal_hash=? WHERE id=? AND tenant_id=?")->execute([$newId, $seal, $id, $activeTid]);
        } elseif ($op === 'cancel') {
            $newStatus = 'cancelled';
            $msg = "🗑️ إلغاء الورقة ({$row['check_no']}) باعتماد المدير السري";
            $seal = agSealEvent($pdo, $activeTid, 'pdc', 'pdc_cancelled', 'warn', $actor, $msg, $amt);
            $pdo->prepare("UPDATE pdc_instruments SET status='cancelled', seal_hash=? WHERE id=? AND tenant_id=?")->execute([$seal, $id, $activeTid]);
        } else {
            throw new RuntimeException('عملية غير معروفة');
        }
        $pdo->prepare("INSERT INTO pdc_events (tenant_id, instrument_id, event_type, amount_sdg, actor_name, details, seal_hash) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$activeTid, $id, $op, $amt, $actor, $msg, $seal]);
    });

    $resp = ['success' => true, 'status' => $newStatus, 'replaced_by_id' => $newId, 'message' => $msg, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'pdc', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'error' => 'إجراء غير معروف في درع الشيكات والكمبيالات'], JSON_UNESCAPED_UNICODE);
