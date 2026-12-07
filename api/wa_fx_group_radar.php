<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/db.php';
if (session_status() === PHP_SESSION_NONE) @session_start();

$action = strtolower(trim((string)($_GET['action'] ?? $_POST['action'] ?? 'get_cfg')));
$in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$upDir = realpath(__DIR__ . '/../uploads') ?: (__DIR__ . '/../uploads');
$cfgFile = $upDir . '/wa_fx_radar_cfg.json';

$isLocalLoop = in_array((string)($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1', '::1'], true);
$isAuthed = !empty($_SESSION['user_id']) || !empty($_SESSION['saas_admin_id']) || $isLocalLoop;
if (!$isAuthed) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
}

$defaultCfg = [
    'enabled' => true,
    'mode' => 'auto_apply', // auto_apply | confirm_first
    'sync_erp_rate' => false,
    'show_in_bourse_ticker' => true,
    'group_jids' => [],      // empty = any group if trusted_senders matches, or specific @g.us JIDs / names
    'trusted_senders' => [], // optional whitelist of broker phones (digits)
    'max_jump_pct' => 10.0,
    'min_usd' => 500.0,
    'max_usd' => 20000.0,
    'latest_rates' => ['USD' => 0, 'SAR' => 0, 'AED' => 0, 'EGP' => 0, 'EUR' => 0, 'updated_at' => '', 'source_group' => '', 'source_sender' => '', 'raw_text' => ''],
    'pending_rates' => null,
    'last_guard_alert' => '',
    'history' => []
];

$loadCfg = static function() use ($cfgFile, $defaultCfg): array {
    $d = file_exists($cfgFile) ? (@json_decode(@file_get_contents($cfgFile), true) ?: []) : [];
    return array_merge($defaultCfg, is_array($d) ? $d : []);
};
$saveCfg = static function(array $c) use ($cfgFile): void {
    @file_put_contents($cfgFile, json_encode($c, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
};
$normList = static function($v, bool $digitsOnly = false): array {
    $arr = is_array($v) ? $v : preg_split('/[\s,،;\r\n]+/u', (string)$v);
    $out = [];
    foreach (($arr ?: []) as $item) {
        $s = trim((string)$item);
        if ($digitsOnly) $s = preg_replace('/\D/', '', $s);
        if ($s !== '' && !in_array($s, $out, true)) $out[] = $s;
    }
    return array_slice($out, 0, 20);
};
$phoneMatches = static function(string $ph, array $list): bool {
    $d = preg_replace('/\D/', '', $ph);
    if ($d === '') return false;
    $t = substr($d, -9);
    foreach ($list as $x) {
        $xd = preg_replace('/\D/', '', (string)$x);
        if ($xd !== '' && ($xd === $d || ($t !== '' && substr($xd, -9) === $t))) return true;
    }
    return false;
};
$extractRates = static function(string $raw): array {
    $ar = ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٬'=>'','،'=>''];
    $txt = strtr($raw, $ar);
    $txt = preg_replace('/(?<=\d),(?=\d{3}\b)/', '', $txt);
    $patterns = [
        'USD' => '/(?:الدولار\s*الأمريكي|الدولار|دولار\s*أمريكي|دولار|usd|\$)[^\d\n]{0,28}(\d{3,5}(?:\.\d{1,2})?)/iu',
        'SAR' => '/(?:الريال\s*السعودي|ريال\s*سعودي|الريال|ريال|sar)[^\d\n]{0,28}(\d{2,4}(?:\.\d{1,2})?)/iu',
        'AED' => '/(?:الدرهم\s*الإماراتي|درهم\s*إماراتي|الدرهم|درهم|aed)[^\d\n]{0,28}(\d{2,4}(?:\.\d{1,2})?)/iu',
        'EGP' => '/(?:الجنيه\s*المصري|جنيه\s*مصري|المصري|مصري|egp)[^\d\n]{0,28}(\d{1,4}(?:\.\d{1,2})?)/iu',
        'EUR' => '/(?:اليورو|يورو|eur|€)[^\d\n]{0,28}(\d{3,5}(?:\.\d{1,2})?)/iu',
    ];
    $found = [];
    foreach ($patterns as $code => $rx) {
        if (preg_match($rx, $txt, $m)) {
            $val = round((float)$m[1], 2);
            if ($val > 0) $found[$code] = $val;
        }
    }
    return $found;
};
$syncDbRate = static function(?PDO $p, float $usd): void {
    if (!$p || $usd <= 0) return;
    try {
        foreach (['usd_exchange_rate', 'exchange_rate', 'dollar_rate'] as $k) {
            $st = $p->prepare("UPDATE global_settings SET setting_value = ? WHERE setting_key = ?");
            $st->execute([(string)$usd, $k]);
        }
    } catch (Throwable $e) {}
};

$cfg = $loadCfg();
$pdoObj = isset($pdo) && $pdo instanceof PDO ? $pdo : null;

if ($action === 'save_cfg') {
    $cfg['enabled'] = array_key_exists('enabled', $in) ? (bool)$in['enabled'] : $cfg['enabled'];
    $m = (string)($in['mode'] ?? $cfg['mode']);
    $cfg['mode'] = in_array($m, ['auto_apply', 'confirm_first'], true) ? $m : 'auto_apply';
    $cfg['sync_erp_rate'] = array_key_exists('sync_erp_rate', $in) ? (bool)$in['sync_erp_rate'] : $cfg['sync_erp_rate'];
    $cfg['show_in_bourse_ticker'] = array_key_exists('show_in_bourse_ticker', $in) ? (bool)$in['show_in_bourse_ticker'] : $cfg['show_in_bourse_ticker'];
    if (array_key_exists('group_jids', $in)) $cfg['group_jids'] = $normList($in['group_jids'], false);
    if (array_key_exists('trusted_senders', $in)) $cfg['trusted_senders'] = $normList($in['trusted_senders'], true);
    if (isset($in['max_jump_pct'])) $cfg['max_jump_pct'] = max(1.0, min(50.0, (float)$in['max_jump_pct']));
    if (isset($in['min_usd'])) $cfg['min_usd'] = max(10.0, (float)$in['min_usd']);
    if (isset($in['max_usd'])) $cfg['max_usd'] = max($cfg['min_usd'] + 100.0, (float)$in['max_usd']);
    $saveCfg($cfg);
    echo json_encode(['success' => true, 'cfg' => $cfg], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'approve_pending') {
    if (!empty($cfg['pending_rates']) && is_array($cfg['pending_rates'])) {
        $pr = $cfg['pending_rates'];
        $cfg['latest_rates'] = array_merge($cfg['latest_rates'], $pr);
        $cfg['pending_rates'] = null;
        $cfg['last_guard_alert'] = '';
        if (!empty($cfg['sync_erp_rate']) && (float)($cfg['latest_rates']['USD'] ?? 0) > 0) {
            $syncDbRate($pdoObj, (float)$cfg['latest_rates']['USD']);
        }
        $saveCfg($cfg);
    }
    echo json_encode(['success' => true, 'cfg' => $cfg], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'ingest_group_msg') {
    $isTest = !empty($in['is_test']);
    if (!$isTest && empty($cfg['enabled'])) {
        echo json_encode(['success' => true, 'ignored' => true, 'reason' => 'disabled'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $gJid = trim((string)($in['group_jid'] ?? ''));
    $sender = trim((string)($in['sender_phone'] ?? ''));
    $rawText = trim((string)($in['text'] ?? ''));
    if ($rawText === '') { echo json_encode(['success' => true, 'ignored' => true, 'reason' => 'empty'], JSON_UNESCAPED_UNICODE); exit; }

    if (!$isTest) {
        if (!empty($cfg['group_jids'])) {
            $gMatch = false;
            foreach ($cfg['group_jids'] as $allowG) {
                if ($allowG !== '' && stripos($gJid, $allowG) !== false) { $gMatch = true; break; }
            }
            if (!$gMatch) { echo json_encode(['success' => true, 'ignored' => true, 'reason' => 'group_not_whitelisted'], JSON_UNESCAPED_UNICODE); exit; }
        }
        if (!empty($cfg['trusted_senders']) && !$phoneMatches($sender, $cfg['trusted_senders'])) {
            echo json_encode(['success' => true, 'ignored' => true, 'reason' => 'sender_not_trusted'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $found = $extractRates($rawText);
    if (empty($found)) {
        echo json_encode(['success' => true, 'ignored' => true, 'reason' => 'no_fx_found'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Jump & sanity guard on USD
    $usd = (float)($found['USD'] ?? 0);
    $prevUsd = (float)($cfg['latest_rates']['USD'] ?? 0);
    $guardReason = '';
    if ($usd > 0) {
        if ($usd < (float)$cfg['min_usd'] || $usd > (float)$cfg['max_usd']) {
            $guardReason = "السعر ({$usd}) خارج النطاق المسموح ({$cfg['min_usd']} - {$cfg['max_usd']})";
        } elseif ($prevUsd > 0) {
            $pct = abs($usd - $prevUsd) / $prevUsd * 100.0;
            if ($pct > (float)$cfg['max_jump_pct']) {
                $guardReason = sprintf("قفزة سعرية حادة %.1f%% (من %s إلى %s — الحد الأقصى %.1f%%)", $pct, $prevUsd, $usd, $cfg['max_jump_pct']);
            }
        }
    }

    $snap = array_merge($found, [
        'updated_at' => date('Y-m-d H:i:s'),
        'source_group' => $gJid ?: ($isTest ? 'اختبار يدوي' : 'مجموعة واتساب'),
        'source_sender' => $sender ?: 'صراف معتمد',
        'raw_text' => mb_substr($rawText, 0, 180, 'UTF-8')
    ]);

    if ($guardReason !== '' || $cfg['mode'] === 'confirm_first') {
        $cfg['pending_rates'] = $snap;
        $cfg['last_guard_alert'] = $guardReason !== '' ? ('🛡️ حماية القفزات: ' . $guardReason) : '⏳ بانتظار موافقة المدير على السعر المسحوب';
        $saveCfg($cfg);
        echo json_encode(['success' => true, 'status' => $guardReason !== '' ? 'guarded_pending' : 'pending_confirm', 'rates' => $found, 'alert' => $cfg['last_guard_alert'], 'cfg' => $cfg], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $cfg['latest_rates'] = array_merge($cfg['latest_rates'], $snap);
    $cfg['pending_rates'] = null;
    $cfg['last_guard_alert'] = '';
    array_unshift($cfg['history'], ['ts' => date('Y-m-d H:i'), 'rates' => $found, 'group' => $snap['source_group']]);
    $cfg['history'] = array_slice($cfg['history'], 0, 30);
    if (!empty($cfg['sync_erp_rate']) && $usd > 0) $syncDbRate($pdoObj, $usd);
    $saveCfg($cfg);

    echo json_encode(['success' => true, 'status' => 'applied', 'rates' => $found, 'cfg' => $cfg], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => true, 'cfg' => $cfg], JSON_UNESCAPED_UNICODE);
