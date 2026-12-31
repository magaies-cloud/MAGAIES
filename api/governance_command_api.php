<?php
// MAGAIEES ERP 2027 - Unified Owner Governance Command Center API (5-Suite SHA-256 Chain + Instant WhatsApp Alerts)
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
$action = (string)($_GET['action'] ?? $_POST['action'] ?? $jsonBody['action'] ?? 'dashboard');

$activeTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $jsonBody) : 0;
if ($activeTid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'يلزم تسجيل الدخول للمنشأة أولاً'], JSON_UNESCAPED_UNICODE); exit; }
if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }
agEnsureTables($pdo);

if ($action === 'allowed_mobile_modules') {
    $slugs = ['cashier', 'store', 'takeed', 'makhzani', 'masroofy', 'siyolaty', 'governance', 'vansales', 'procurement', 'pricing', 'fleet', 'pdc', 'jv', 'labor', 'projects', 'mfg', 'rentals', 'zakat', 'schedule', 'crm', 'bookings'];
    $baseSlugs = ['cashier', 'takeed', 'makhzani', 'masroofy', 'siyolaty', 'governance', 'vansales'];
    $smartSlugs = ['store', 'procurement', 'pricing', 'fleet', 'pdc', 'jv', 'labor', 'projects', 'mfg', 'rentals', 'zakat', 'schedule', 'crm', 'bookings'];
    $allMob = array_map(function($s){ return 'mobile_' . $s; }, $slugs);
    $allDesk = array_map(function($s){ return 'desk_' . $s; }, $slugs);
    $allowedMob = $allMob;
    $allowedDesk = $allDesk;
    try {
        $stPm = $pdo->prepare("SELECT allowed_modules FROM tenant_package_matrix WHERE tenant_id = ? LIMIT 1");
        $stPm->execute([$activeTid]);
        $raw = $stPm->fetchColumn();
        $dec = $raw ? json_decode((string)$raw, true) : null;
        if (is_array($dec)) {
            $baseMob = array_map(function($s){ return 'mobile_' . $s; }, $baseSlugs);
            $smartMob = array_map(function($s){ return 'mobile_' . $s; }, $smartSlugs);
            $hasBaseM = in_array('sys_opt_configured', $dec, true) || count(array_intersect($baseMob, $dec)) > 0;
            $hasSmartM = in_array('sys_opt_configured', $dec, true) || count(array_intersect($smartMob, $dec)) > 0;
            $allowedMob = array_values(array_unique(array_merge(
                $hasBaseM ? array_values(array_intersect($baseMob, $dec)) : $baseMob,
                $hasSmartM ? array_values(array_intersect($smartMob, $dec)) : $smartMob
            )));

            // Independent Laptop/Desktop Entitlements (desk_*) — falls back to allDesk until explicitly configured via dual_platform_configured
            $hasDeskCfg = in_array('dual_platform_configured', $dec, true) || count(array_intersect($allDesk, $dec)) > 0;
            if ($hasDeskCfg) {
                $allowedDesk = array_values(array_intersect($allDesk, $dec));
            }
        }
    } catch (Throwable $e) {}
    echo json_encode([
        'success' => true,
        'allowed_mobile_modules' => $allowedMob,
        'allowed_desktop_modules' => $allowedDesk
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'save_manager_pin') {
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));
    if ($pin !== '' && !preg_match('/^\d{4,8}$/', $pin)) { echo json_encode(['success' => false, 'error' => 'رمز المدير يجب أن يكون من 4 إلى 8 أرقام فقط'], JSON_UNESCAPED_UNICODE); exit; }
    $enabled = agSetManagerPin($pdo, $activeTid, $pin);
    $seal = agSealEvent($pdo, $activeTid, 'governance', 'manager_pin_updated', 'warn', 'المالك', $enabled ? 'تفعيل/تحديث قفل رمز المدير السري (Salted SHA-256)' : 'تعطيل قفل رمز المدير السري', 0);
    echo json_encode(['success' => true, 'pin_configured' => $enabled, 'seal' => $seal], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'save_owner_wa') {
    $phone = preg_replace('/[^\d]/', '', (string)($jsonBody['owner_wa_phone'] ?? ''));
    if ($phone !== '' && strlen($phone) < 9) { echo json_encode(['success' => false, 'error' => 'رقم الواتساب يجب أن يكون بصيغة دولية صحيحة (9 أرقام فأكثر)'], JSON_UNESCAPED_UNICODE); exit; }
    $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
        ->execute(['tenant_' . $activeTid . '_gov_owner_wa', $phone]);
    $seal = agSealEvent($pdo, $activeTid, 'governance', 'owner_wa_updated', 'info', 'المالك', 'تحديث رقم واتساب إنذار الحوكمة إلى: ' . ($phone ?: 'معطّل'), 0);
    echo json_encode(['success' => true, 'owner_wa_phone' => $phone, 'seal' => $seal], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'test_wa_alert') {
    $phone = agGetOwnerAlertPhone($pdo, $activeTid);
    if ($phone === '') { echo json_encode(['success' => false, 'error' => 'احفظ رقم واتساب المالك أولاً قبل اختبار الإنذار الفوري'], JSON_UNESCAPED_UNICODE); exit; }
    $seal = agSealEvent($pdo, $activeTid, 'governance', 'owner_wa_test', 'critical', 'اختبار المالك', 'اختبار حي لنظام إنذار الحوكمة الذرية الفوري عبر الواتساب', 0);
    $stW = $pdo->prepare("SELECT wa_dispatched FROM magaies_atomic_gov_chain WHERE tenant_id = ? AND seal_hash = ? ORDER BY id DESC LIMIT 1");
    $stW->execute([$activeTid, $seal]);
    $dispatched = (int)$stW->fetchColumn() === 1;
    $waText = "🚨 اختبار غرفة الحوكمة الذرية — السيطرة ERP | ختم مشفر: #$seal";
    echo json_encode(['success' => true, 'dispatched_via_gateway' => $dispatched, 'seal' => $seal, 'wa_link' => 'https://wa.me/' . $phone . '?text=' . rawurlencode($waText)], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'ergonomics_profile') {
    $uid = (int)($_SESSION['user_id'] ?? $jsonBody['user_id'] ?? 0);
    $key = 'tenant_' . $activeTid . '_u_' . $uid . '_mobile_ergo_v2';
    if ($method === 'POST') {
        $rawPct = (float)($jsonBody['reveal_pct'] ?? 0.35);
        if (!in_array($rawPct, [0.25, 0.35, 0.45], true)) {
            $rawPct = ($rawPct <= 0.29) ? 0.25 : (($rawPct >= 0.40) ? 0.45 : 0.35);
        }
        $hand = (string)($jsonBody['hand_mode'] ?? 'right');
        if (!in_array($hand, ['right', 'left', 'both'], true)) $hand = 'right';
        $idleMin = max(0, min(30, (int)($jsonBody['auto_draft_idle_min'] ?? 3)));
        $compactHdr = isset($jsonBody['compact_header']) ? (bool)$jsonBody['compact_header'] : true;
        $prof = [
            'reveal_pct' => $rawPct,
            'hand_mode' => $hand,
            'auto_draft_idle_min' => $idleMin,
            'compact_header' => $compactHdr,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
            ->execute([$key, json_encode($prof, JSON_UNESCAPED_UNICODE)]);
        echo json_encode(['success' => true, 'profile' => $prof], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $stE = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
    $stE->execute([$key]);
    $dec = json_decode((string)$stE->fetchColumn(), true);
    $prof = is_array($dec) ? array_merge(['reveal_pct' => 0.35, 'hand_mode' => 'right', 'auto_draft_idle_min' => 3, 'compact_header' => true], $dec)
        : ['reveal_pct' => 0.35, 'hand_mode' => 'right', 'auto_draft_idle_min' => 3, 'compact_header' => true];
    echo json_encode(['success' => true, 'profile' => $prof], JSON_UNESCAPED_UNICODE);
    exit;
}

// DASHBOARD: Full 5-Suite Chain Verification + Per-Module Integrity Score + Filterable Timeline
$modFilter = trim((string)($_GET['module'] ?? 'all'));
$sevFilter = trim((string)($_GET['severity'] ?? 'all'));
$chain = agVerifyChainIntegrity($pdo, $activeTid);

$mods = ['cashier' => 'كاشير POS', 'takeed' => 'تأكيد', 'makhzani' => 'مخزني والمندوب', 'vansales' => 'المخزن المتحرك (الشاحنة)', 'procurement' => 'الدرع الذكي للمشتريات', 'pricing' => 'درع التسعير الذكي', 'fleet' => 'أسطولي الذكي (الأسطول والوقود)', 'pdc' => 'درع الشيكات والكمبيالات', 'jv' => 'ميزان الشراكات والحاويات', 'labor' => 'أجور العمال (المقاولات والورش)', 'projects' => 'مشاريعي (المقاولات والعمارات)', 'mfg' => 'مصنعي (التصنيع والخلطات والتقطيع)', 'rentals' => 'إيجاراتي (الأملاك والمعدات)', 'zakat' => 'زكاتي (الزكاة وتطهير الأموال)', 'schedule' => 'مواعيدي (الحوكمة الزمنية والوثائق)', 'crm' => 'عملائي (العلاقات ومتابعة التجارة)', 'bookings' => 'حجوزاتي (الحجوزات والخدمات)', 'masroofy' => 'مصروفي', 'siyolaty' => 'سيولتي'];
$modStats = [];
foreach ($mods as $k => $lbl) {
    $modStats[$k] = ['key' => $k, 'label' => $lbl, 'total' => 0, 'critical' => 0, 'warn' => 0, 'wa_alerts' => 0, 'score' => 100];
}

$stAll = $pdo->prepare("SELECT module_name, severity, wa_dispatched FROM magaies_atomic_gov_chain WHERE tenant_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$stAll->execute([$activeTid]);
$totCrit = 0; $totWarn = 0; $totWa = 0;
while ($r = $stAll->fetch(PDO::FETCH_ASSOC)) {
    $m = (string)$r['module_name'];
    if ($r['severity'] === 'critical') $totCrit++;
    elseif ($r['severity'] === 'warn') $totWarn++;
    if (!empty($r['wa_dispatched'])) $totWa++;
    if (isset($modStats[$m])) {
        $modStats[$m]['total']++;
        if ($r['severity'] === 'critical') $modStats[$m]['critical']++;
        elseif ($r['severity'] === 'warn') $modStats[$m]['warn']++;
        if (!empty($r['wa_dispatched'])) $modStats[$m]['wa_alerts']++;
    }
}
foreach ($modStats as &$ms) {
    $ms['score'] = max(40, 100 - ($ms['critical'] * 10) - ($ms['warn'] * 3));
}
unset($ms);

$sql = "SELECT id, module_name, event_type, severity, actor_name, amount_sdg, details, prev_hash, seal_hash, wa_dispatched, created_at FROM magaies_atomic_gov_chain WHERE tenant_id = ?";
$args = [$activeTid];
if ($modFilter !== '' && $modFilter !== 'all') { $sql .= " AND module_name = ?"; $args[] = $modFilter; }
if (in_array($sevFilter, ['info', 'warn', 'critical'], true)) { $sql .= " AND severity = ?"; $args[] = $sevFilter; }
$sql .= " ORDER BY id DESC LIMIT 120";
$stL = $pdo->prepare($sql);
$stL->execute($args);
$logs = $stL->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'success' => true,
    'tenant_id' => $activeTid,
    'owner_wa_phone' => agGetOwnerAlertPhone($pdo, $activeTid),
    'manager_pin_configured' => agHasManagerPin($pdo, $activeTid),
    'chain_integrity' => $chain,
    'global_score' => $chain['intact'] ? max(45, 100 - ($totCrit * 6) - ($totWarn * 2)) : 0,
    'summary' => ['total_blocks' => $chain['checked_blocks'], 'critical_30d' => $totCrit, 'warn_30d' => $totWarn, 'wa_alerts_30d' => $totWa],
    'modules' => array_values($modStats),
    'events' => $logs
], JSON_UNESCAPED_UNICODE);
