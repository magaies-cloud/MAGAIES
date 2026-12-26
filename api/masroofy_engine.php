<?php
// MAGAIEES ERP 2027 - Masroofy (مصروفي) Unified Visual Expenses, Shared Wallets, Budget Rollover & Recurring Bills Engine
// Unites: Monefy (2-Tap Donut Wheel) + 1Money (Budget Rollover & Multi-Currency) + Cashew (Calendar & Recurring Bills) + Spendee (Shared Branch/Dept Wallets & AI Receipt OCR) + Day-to-Day Expenses (PDF Passbook & Excel) + ERP Cost Centers & Vouchers
@ini_set('display_errors', '0');
@date_default_timezone_set('Africa/Khartoum');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/atomic_governance_core.php';
$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (!$pdo) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'تعذر الاتصال بقاعدة البيانات'], JSON_UNESCAPED_UNICODE);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawBody = ($method === 'POST') ? file_get_contents('php://input') : '';
$jsonBody = (!empty($rawBody)) ? (json_decode($rawBody, true) ?: []) : [];
$action = (string)($_GET['action'] ?? $_POST['action'] ?? $jsonBody['action'] ?? 'bootstrap');

$activeTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $jsonBody) : 0;
if ($activeTid <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'يلزم تسجيل الدخول للمنشأة أولاً'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }
agEnforcePanicLockOnPost($pdo, $activeTid, $method, $action, ['add_entry', 'post_month_to_gl'], ['reverse_entry'], ['bootstrap']);

$stamp = sys_get_temp_dir() . '/magaies_masroofy_v2.stamp';
if (!file_exists($stamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS masroofy_entries (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            entry_kind ENUM('expense','income') NOT NULL DEFAULT 'expense',
            category_key VARCHAR(50) NOT NULL DEFAULT 'ops',
            category_label VARCHAR(120) NOT NULL DEFAULT 'تشغيل ونثريات',
            wallet_name VARCHAR(120) NOT NULL DEFAULT 'محفظة الإدارة العامة',
            cost_center VARCHAR(120) NOT NULL DEFAULT 'الفرع الرئيسي',
            amount_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            currency_orig VARCHAR(10) NOT NULL DEFAULT 'SDG',
            payee_name VARCHAR(160) NULL,
            notes VARCHAR(350) NULL,
            is_recurring TINYINT(1) NOT NULL DEFAULT 0,
            recur_cycle VARCHAR(30) NULL,
            next_due_date DATE NULL,
            entry_date DATE NOT NULL,
            posted_to_gl TINYINT(1) NOT NULL DEFAULT 0,
            actor_name VARCHAR(120) NOT NULL DEFAULT 'المدير المالي',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ms_tenant_dt (tenant_id, entry_date),
            INDEX idx_ms_cat (tenant_id, category_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS masroofy_budgets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            category_key VARCHAR(50) NOT NULL,
            category_label VARCHAR(120) NOT NULL,
            monthly_limit_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            rollover_enabled TINYINT(1) NOT NULL DEFAULT 1,
            rollover_carry_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_msb_cat (tenant_id, category_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stamp, (string)time());
    } catch (Throwable $e) {}
}

$defaultCats = [
    ['key' => 'fuel_freight', 'label' => 'وقود وترحيل', 'color' => '#f59e0b'],
    ['key' => 'salaries',     'label' => 'رواتب وحوافز', 'color' => '#10b981'],
    ['key' => 'rent_util',    'label' => 'إيجار وكهرباء', 'color' => '#38bdf8'],
    ['key' => 'maint',        'label' => 'صيانة وتشغيل', 'color' => '#8b5cf6'],
    ['key' => 'hospitality',  'label' => 'ضيافة وإعاشة', 'color' => '#ec4899'],
    ['key' => 'tax_gov',      'label' => 'رسوم وضرائب', 'color' => '#ef4444'],
    ['key' => 'marketing',    'label' => 'تسويق واتصالات', 'color' => '#14b8a6'],
    ['key' => 'other_exp',    'label' => 'نثريات أخرى', 'color' => '#64748b']
];
$catMap = [];
foreach ($defaultCats as $dc) $catMap[$dc['key']] = $dc;

if ($action === 'reverse_entry') {
    $id = (int)($jsonBody['id'] ?? 0);
    $st = $pdo->prepare("SELECT * FROM masroofy_entries WHERE id = ? AND tenant_id = ? LIMIT 1");
    $st->execute([$id, $activeTid]);
    $orig = $st->fetch(PDO::FETCH_ASSOC);
    if (!$orig) { echo json_encode(['success' => false, 'error' => 'القيد غير موجود'], JSON_UNESCAPED_UNICODE); exit; }
    $stDupRev = $pdo->prepare("SELECT id FROM masroofy_entries WHERE tenant_id = ? AND notes LIKE ? LIMIT 1");
    $stDupRev->execute([$activeTid, '%لإلغاء الحركة #' . $id . ']%']);
    if ($stDupRev->fetchColumn()) { echo json_encode(['success' => false, 'error' => '🛡️ حوكمة وقائية: تم عكس هذه الحركة مسبقاً ولا يمكن عكسها مرتين!'], JSON_UNESCAPED_UNICODE); exit; }
    $revId = agRunAtomic($pdo, function() use ($pdo, $activeTid, $id, $orig) {
        $revKind = ($orig['entry_kind'] === 'income') ? 'expense' : 'income';
        $pdo->prepare("INSERT INTO masroofy_entries (tenant_id, entry_kind, category_key, category_label, wallet_name, cost_center, amount_sdg, currency_orig, payee_name, notes, entry_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE())")
            ->execute([$activeTid, $revKind, $orig['category_key'], $orig['category_label'], $orig['wallet_name'], $orig['cost_center'], $orig['amount_sdg'], $orig['currency_orig'], $orig['payee_name'], '[قيد عكسي غير قابل للمسح لإلغاء الحركة #' . $id . ']']);
        $rid = (int)$pdo->lastInsertId();
        $vNo = 'MS-REV-' . $rid;
        $glRow = ['id' => $vNo, 'voucherNo' => $vNo, 'date' => date('Y-m-d'), 'time' => date('H:i'), 'currency' => 'SDG', 'amount' => (float)$orig['amount_sdg'], 'amountLocal' => (float)$orig['amount_sdg'], 'fromAccount' => $revKind === 'income' ? ('exp-' . $orig['category_key']) : 'safe-001', 'toAccount' => $revKind === 'income' ? 'safe-001' : ('exp-' . $orig['category_key']), 'notes' => 'قيد عكسي آلي (مصروفي #' . $id . ')', 'source' => 'masroofy_auto_gl', 'deleted' => false];
        $tblGl = ($revKind === 'income') ? 'single_receipts' : 'single_payments';
        try { $pdo->prepare("INSERT INTO `$tblGl` (tenant_id, data) VALUES (?, ?)")->execute([$activeTid, json_encode($glRow, JSON_UNESCAPED_UNICODE)]); } catch (Throwable $e) {}
        agSealEvent($pdo, $activeTid, 'masroofy', 'entry_reversed', 'warn', 'المدير المالي', 'قيد عكسي ذري + أستاذ عام للحركة #' . $id . ' (' . $orig['category_label'] . ')', (float)$orig['amount_sdg']);
        return $rid;
    });
    echo json_encode(['success' => true, 'reversed_id' => $revId], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'add_entry') {
    $txUuid = (string)($jsonBody['tx_uuid'] ?? '');
    if ($rep = agCheckIdempotency($pdo, $activeTid, 'masroofy', $txUuid)) { echo json_encode($rep, JSON_UNESCAPED_UNICODE); exit; }
    $kind = (($jsonBody['entry_kind'] ?? 'expense') === 'income') ? 'income' : 'expense';
    $cKey = (string)($jsonBody['category_key'] ?? 'other_exp');
    $cLbl = isset($catMap[$cKey]) ? $catMap[$cKey]['label'] : trim((string)($jsonBody['category_label'] ?? 'تشغيل ونثريات'));
    $wallet = trim((string)($jsonBody['wallet_name'] ?? 'محفظة الإدارة العامة')) ?: 'محفظة الإدارة العامة';
    $cc = trim((string)($jsonBody['cost_center'] ?? 'الفرع الرئيسي')) ?: 'الفرع الرئيسي';
    $amt = round((float)($jsonBody['amount_sdg'] ?? 0), 2);
    $curOrig = strtoupper(trim((string)($jsonBody['currency_orig'] ?? 'SDG'))) ?: 'SDG';
    $payee = trim((string)($jsonBody['payee_name'] ?? ''));
    $notes = trim((string)($jsonBody['notes'] ?? ''));
    $dt = trim((string)($jsonBody['entry_date'] ?? date('Y-m-d'))) ?: date('Y-m-d');
    $isRec = !empty($jsonBody['is_recurring']) ? 1 : 0;
    $cycle = $isRec ? trim((string)($jsonBody['recur_cycle'] ?? 'monthly')) : null;
    $nextDue = $isRec ? date('Y-m-d', strtotime($dt . ($cycle === 'weekly' ? ' +7 days' : ' +1 month'))) : null;

    if ($amt <= 0) { echo json_encode(['success' => false, 'error' => 'أدخل مبلغاً صحيحاً (> 0)'], JSON_UNESCAPED_UNICODE); exit; }
    $strictCap = !empty($jsonBody['strict_budget_lock']);
    $budgetWarn = '';
    if ($kind === 'expense') {
        $stCap = $pdo->prepare("SELECT monthly_limit_sdg, rollover_enabled, rollover_carry_sdg FROM masroofy_budgets WHERE tenant_id = ? AND category_key = ? LIMIT 1");
        $stCap->execute([$activeTid, $cKey]);
        if ($bRow = $stCap->fetch(PDO::FETCH_ASSOC)) {
            $effCap = (float)$bRow['monthly_limit_sdg'] + ($bRow['rollover_enabled'] ? (float)$bRow['rollover_carry_sdg'] : 0.0);
            if ($effCap > 0) {
                $stSp = $pdo->prepare("SELECT COALESCE(SUM(amount_sdg),0) FROM masroofy_entries WHERE tenant_id = ? AND entry_kind='expense' AND category_key = ? AND DATE_FORMAT(entry_date,'%Y-%m') = ?");
                $stSp->execute([$activeTid, $cKey, substr($dt, 0, 7)]);
                $newTot = (float)$stSp->fetchColumn() + $amt;
                if ($newTot > $effCap) {
                    $budgetWarn = 'تجاوز سقف موازنة (' . $cLbl . '): ' . number_format($newTot, 0) . ' من أصل ' . number_format($effCap, 0);
                    if ($strictCap) {
                        agSealEvent($pdo, $activeTid, 'masroofy', 'budget_cap_blocked', 'critical', 'حارس الموازنة', $budgetWarn, $amt);
                        echo json_encode(['success' => false, 'error' => '🛡️ حوكمة الموازنة الوقائية: ' . $budgetWarn], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                }
            }
        }
    }
    $res = agRunAtomic($pdo, function() use ($pdo, $activeTid, $kind, $cKey, $cLbl, $wallet, $cc, $amt, $curOrig, $payee, $notes, $isRec, $cycle, $nextDue, $dt, $budgetWarn) {
        $pdo->prepare("INSERT INTO masroofy_entries (tenant_id, entry_kind, category_key, category_label, wallet_name, cost_center, amount_sdg, currency_orig, payee_name, notes, is_recurring, recur_cycle, next_due_date, entry_date, posted_to_gl) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)")
            ->execute([$activeTid, $kind, $cKey, $cLbl, $wallet, $cc, $amt, $curOrig, $payee ?: null, $notes ?: null, $isRec, $cycle, $nextDue, $dt]);
        $nid = (int)$pdo->lastInsertId();
        $vNo = 'MS-' . $nid;
        $glRow = ['id' => $vNo, 'voucherNo' => $vNo, 'date' => $dt, 'time' => date('H:i'), 'currency' => 'SDG', 'amount' => $amt, 'amountLocal' => $amt, 'fromAccount' => $kind === 'expense' ? 'safe-001' : ('exp-' . $cKey), 'toAccount' => $kind === 'expense' ? ('exp-' . $cKey) : 'safe-001', 'beneficiaryName' => $payee ?: $cLbl, 'notes' => trim($cLbl . ' - ' . $notes), 'source' => 'masroofy_auto_gl', 'deleted' => false];
        $tblGl = ($kind === 'expense') ? 'single_payments' : 'single_receipts';
        try { $pdo->prepare("INSERT INTO `$tblGl` (tenant_id, data) VALUES (?, ?)")->execute([$activeTid, json_encode($glRow, JSON_UNESCAPED_UNICODE)]); } catch (Throwable $e) {}
        $seal = agSealEvent($pdo, $activeTid, 'masroofy', $budgetWarn ? 'budget_overrun' : 'entry_' . $kind, $budgetWarn ? 'warn' : 'info', $wallet, ($budgetWarn ?: ('تسجيل ' . $cLbl . ' في ' . $wallet)) . ' [أستاذ عام #' . $vNo . ']', $amt);
        return ['success' => true, 'id' => $nid, 'gl_voucher_no' => $vNo, 'governance_seal' => $seal, 'budget_warning' => $budgetWarn];
    });
    agSaveIdempotency($pdo, $activeTid, 'masroofy', $txUuid, $res);
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'save_budget') {
    $cKey = (string)($jsonBody['category_key'] ?? 'fuel_freight');
    $cLbl = isset($catMap[$cKey]) ? $catMap[$cKey]['label'] : 'بند موازنة';
    $lim = max(0.0, round((float)($jsonBody['monthly_limit_sdg'] ?? 0), 2));
    $roll = !empty($jsonBody['rollover_enabled']) ? 1 : 0;
    $carry = round((float)($jsonBody['rollover_carry_sdg'] ?? 0), 2);
    $pdo->prepare("INSERT INTO masroofy_budgets (tenant_id, category_key, category_label, monthly_limit_sdg, rollover_enabled, rollover_carry_sdg) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE monthly_limit_sdg = VALUES(monthly_limit_sdg), rollover_enabled = VALUES(rollover_enabled), rollover_carry_sdg = VALUES(rollover_carry_sdg)")
        ->execute([$activeTid, $cKey, $cLbl, $lim, $roll, $carry]);
    echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'post_month_to_gl') {
    $ym = preg_replace('/[^0-9-]/', '', (string)($jsonBody['month'] ?? date('Y-m')));
    $res = agRunAtomic($pdo, function() use ($pdo, $activeTid, $ym) {
        $st = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(amount_sdg),0) FROM masroofy_entries WHERE tenant_id = ? AND DATE_FORMAT(entry_date,'%Y-%m') = ? AND posted_to_gl = 0");
        $st->execute([$activeTid, $ym]);
        [$cnt, $sum] = $st->fetch(PDO::FETCH_NUM);
        $pdo->prepare("UPDATE masroofy_entries SET posted_to_gl = 1 WHERE tenant_id = ? AND DATE_FORMAT(entry_date,'%Y-%m') = ? AND posted_to_gl = 0")->execute([$activeTid, $ym]);
        $seal = agSealEvent($pdo, $activeTid, 'masroofy', 'gl_month_post', 'info', 'الترحيل للأستاذ', 'ترحيل شهر ' . $ym . ' (' . $cnt . ' حركة)', (float)$sum);
        return ['success' => true, 'posted_count' => (int)$cnt, 'posted_sum' => round((float)$sum, 2), 'seal' => $seal];
    });
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

// BOOTSTRAP: Monthly Wheel + Budgets with Rollover + Shared Wallets + Calendar Timeline + Recurring Bills
$month = preg_replace('/[^0-9-]/', '', (string)($_GET['month'] ?? date('Y-m'))) ?: date('Y-m');
$walletFilter = trim((string)($_GET['wallet'] ?? ''));

$sql = "SELECT * FROM masroofy_entries WHERE tenant_id = ? AND DATE_FORMAT(entry_date,'%Y-%m') = ?";
$args = [$activeTid, $month];
if ($walletFilter !== '' && $walletFilter !== 'all') {
    $sql .= " AND wallet_name = ?";
    $args[] = $walletFilter;
}
$sql .= " ORDER BY entry_date DESC, id DESC LIMIT 250";
$stE = $pdo->prepare($sql);
$stE->execute($args);
$entries = $stE->fetchAll(PDO::FETCH_ASSOC);

$stB = $pdo->prepare("SELECT * FROM masroofy_budgets WHERE tenant_id = ?");
$stB->execute([$activeTid]);
$budgetsRaw = $stB->fetchAll(PDO::FETCH_ASSOC);
$budgetByKey = [];
foreach ($budgetsRaw as $br) $budgetByKey[$br['category_key']] = $br;

$totExp = 0.0; $totInc = 0.0;
$spentByCat = []; $byWallet = []; $byDay = [];
foreach ($entries as $e) {
    $a = (float)$e['amount_sdg'];
    if ($e['entry_kind'] === 'income') $totInc += $a;
    else {
        $totExp += $a;
        $ck = $e['category_key'];
        $spentByCat[$ck] = ($spentByCat[$ck] ?? 0.0) + $a;
        $dy = $e['entry_date'];
        $byDay[$dy] = ($byDay[$dy] ?? 0.0) + $a;
    }
    $w = $e['wallet_name'] ?: 'محفظة الإدارة العامة';
    if (!isset($byWallet[$w])) $byWallet[$w] = ['wallet' => $w, 'expense' => 0.0, 'income' => 0.0, 'count' => 0];
    if ($e['entry_kind'] === 'income') $byWallet[$w]['income'] += $a; else $byWallet[$w]['expense'] += $a;
    $byWallet[$w]['count']++;
}

$wheel = [];
$totBudgetCap = 0.0;
foreach ($defaultCats as $dc) {
    $k = $dc['key'];
    $sp = round($spentByCat[$k] ?? 0.0, 2);
    $bRow = $budgetByKey[$k] ?? null;
    $lim = $bRow ? (float)$bRow['monthly_limit_sdg'] : 0.0;
    $carry = ($bRow && $bRow['rollover_enabled']) ? (float)$bRow['rollover_carry_sdg'] : 0.0;
    $effCap = round($lim + $carry, 2);
    $totBudgetCap += $effCap;
    $pct = ($effCap > 0) ? round(($sp / $effCap) * 100, 1) : 0;
    $wheel[] = [
        'key' => $k,
        'label' => $dc['label'],
        'color' => $dc['color'],
        'spent' => $sp,
        'budget_limit' => $lim,
        'rollover_carry' => $carry,
        'effective_cap' => $effCap,
        'usage_pct' => $pct,
        'alert_level' => ($effCap > 0 && $pct >= 100) ? 'over_100' : (($effCap > 0 && $pct >= 80) ? 'warn_80' : 'safe')
    ];
}

$stRec = $pdo->prepare("SELECT * FROM masroofy_entries WHERE tenant_id = ? AND is_recurring = 1 ORDER BY next_due_date ASC LIMIT 30");
$stRec->execute([$activeTid]);
$recurring = $stRec->fetchAll(PDO::FETCH_ASSOC);

$fxRate = 2600.0;
try {
    $stFx = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'usd_exchange_rate', 'exchange_rate') LIMIT 1");
    $stFx->execute(['tenant_' . $activeTid . '_exchange_rate']);
    if ($vFx = (float)$stFx->fetchColumn()) { if ($vFx > 0) $fxRate = $vFx; }
} catch (Throwable $e) {}

echo json_encode([
    'success' => true,
    'tenant_id' => $activeTid,
    'month' => $month,
    'fx_rate' => $fxRate,
    'summary' => [
        'total_expense' => round($totExp, 2),
        'total_income' => round($totInc, 2),
        'net_balance' => round($totInc - $totExp, 2),
        'total_budget_cap' => round($totBudgetCap, 2),
        'entries_count' => count($entries)
    ],
    'wheel_categories' => $wheel,
    'shared_wallets' => array_values($byWallet),
    'calendar_days' => $byDay,
    'recurring_bills' => $recurring,
    'entries' => $entries
], JSON_UNESCAPED_UNICODE);
