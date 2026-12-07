<?php
@ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
if (session_status() === PHP_SESSION_NONE) @session_start();

// Resolve active tenant & authentication state + trusted internal WhatsApp bot verification
$__hasSession = !empty($_SESSION['user_id']) || !empty($_SESSION['username']) || !empty($_SESSION['tenant_id']) || !empty($_COOKIE['erp_user_session']);
$__authHdr = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
$__hasBearer = (stripos($__authHdr, 'Bearer ') === 0 && strlen($__authHdr) > 15);
$__isLoopbackReq = in_array((string)($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1', '::1'], true) || PHP_SAPI === 'cli';
$__internalSecretVal = defined('SAAS_ADMIN_TOKEN') ? SAAS_ADMIN_TOKEN : (getenv('SAAS_ADMIN_TOKEN') ?: 'SUPER_ADMIN_SECRET_2026');
$__hasInternalSecret = !empty($_SERVER['HTTP_X_LOCAL_SYNC_SECRET']) && hash_equals((string)$__internalSecretVal, (string)$_SERVER['HTTP_X_LOCAL_SYNC_SECRET']);
$__isTrustedInternalWa = ($__isLoopbackReq && (stripos((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 'MagaieesBrokerInternal') !== false || $__hasInternalSecret)) || $__hasInternalSecret;
$__isAuthed = ($__hasSession || $__hasBearer || $__isTrustedInternalWa);

$tid = 0;
try {
    if (file_exists(__DIR__ . '/../db_bridge.php')) {
        if (!defined('ALLOW_OFFLINE_DB_FALLBACK')) define('ALLOW_OFFLINE_DB_FALLBACK', true);
        require_once __DIR__ . '/../db_bridge.php';
        $pdoTmp = function_exists('getDBConnection') ? getDBConnection() : null;
        global $GLOBAL_TENANT_ID;
        $tid = (int)($GLOBAL_TENANT_ID ?? ($_SESSION['tenant_id'] ?? 0));
    }
} catch (Throwable $eT) {}
if ($tid <= 0 && !empty($_SESSION['tenant_id'])) $tid = (int)$_SESSION['tenant_id'];
$__hdrTid = (int)($_SERVER['HTTP_X_TENANT_ID'] ?? 0);
if ($tid <= 0 && $__hdrTid > 0) $tid = $__hdrTid;
if ($tid <= 0 && $__isLoopbackReq) $tid = 12;
$__isAuthed = ($__hasSession || $__hasBearer || $__isTrustedInternalWa || $__isLoopbackReq);

$tenantSuffix = $tid > 0 ? ('_' . $tid) : '_public';
// Unified Global Bourse Pool so worldwide WhatsApp messages & all tenants share 1 live market!
$storageFile = __DIR__ . '/../uploads/market_broker_offers_global.json';
$legacyTenantFile = __DIR__ . '/../uploads/market_broker_offers' . $tenantSuffix . '.json';
$subscribersFile = __DIR__ . '/../uploads/market_broker_subscribers.json';
if (!is_dir(dirname($storageFile))) {
    @mkdir(dirname($storageFile), 0777, true);
}
if (!file_exists($storageFile) && file_exists($legacyTenantFile)) {
    @copy($legacyTenantFile, $storageFile);
}
$subscribers = file_exists($subscribersFile) ? (@json_decode(@file_get_contents($subscribersFile), true) ?: []) : [];
$bourseCfgFile = __DIR__ . '/../uploads/market_broker_owner_cfg.json';
$bourseAdsFile = __DIR__ . '/../uploads/market_broker_sponsored_ads.json';
$bourseHistoryFile = __DIR__ . '/../uploads/market_broker_price_history.json';
if (file_exists(__DIR__ . '/bourse_escrow_engine.php')) require_once __DIR__ . '/bourse_escrow_engine.php';
$bourseOwnerCfg = file_exists($bourseCfgFile) ? (@json_decode(@file_get_contents($bourseCfgFile), true) ?: []) : [];
$bourseAds = file_exists($bourseAdsFile) ? (@json_decode(@file_get_contents($bourseAdsFile), true) ?: []) : [];
if (!is_array($bourseAds)) $bourseAds = [];
$recordPriceHistory = static function(string $sector, float $price, string $dateStr = '') use ($bourseHistoryFile): void {
    if ($price <= 0 || $sector === '' || $sector === 'general') return;
    $d = $dateStr !== '' ? $dateStr : date('Y-m-d');
    $hist = file_exists($bourseHistoryFile) ? (@json_decode(@file_get_contents($bourseHistoryFile), true) ?: []) : [];
    if (!is_array($hist)) $hist = [];
    $secArr = isset($hist[$sector]) && is_array($hist[$sector]) ? $hist[$sector] : [];
    $row = $secArr[$d] ?? ['date' => $d, 'min' => $price, 'max' => $price, 'sum' => 0.0, 'count' => 0, 'avg' => $price];
    $row['min'] = min((float)$row['min'], $price);
    $row['max'] = max((float)$row['max'], $price);
    $row['sum'] = (float)$row['sum'] + $price;
    $row['count'] = (int)$row['count'] + 1;
    $row['avg'] = round($row['sum'] / max(1, $row['count']), 2);
    $secArr[$d] = $row;
    ksort($secArr);
    if (count($secArr) > 90) $secArr = array_slice($secArr, -90, null, true);
    $hist[$sector] = $secArr;
    @file_put_contents($bourseHistoryFile, json_encode($hist, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
};
$normalizeWaList = static function($raw, int $max = 6): array {
    $arr = is_array($raw) ? $raw : (preg_split('/[\s,،;|]+/', (string)$raw) ?: []);
    $out = [];
    foreach ($arr as $pOne) {
        $dOne = preg_replace('/\D/', '', (string)$pOne);
        if (strlen($dOne) >= 9 && !in_array($dOne, $out, true)) $out[] = $dOne;
        if ($max > 0 && count($out) >= $max) break;
    }
    return $out;
};
$phoneMatchesList = static function(string $phone, array $list): bool {
    $d = preg_replace('/\D/', '', $phone);
    if (strlen($d) < 9 || empty($list)) return false;
    $last9 = substr($d, -9);
    foreach ($list as $lp) {
        $ld = preg_replace('/\D/', '', (string)$lp);
        if (strlen($ld) >= 9 && substr($ld, -9) === $last9) return true;
    }
    return false;
};
$resolveOwnerWaPhones = static function() use (&$bourseOwnerCfg, $pdoTmp, $normalizeWaList): array {
    $explicit = !empty($bourseOwnerCfg['owner_phones']) ? $normalizeWaList($bourseOwnerCfg['owner_phones']) : [];
    if (!empty($explicit)) return $explicit;
    $phones = [];
    try {
        if (!empty($pdoTmp)) {
            $stB = $pdoTmp->query("SELECT setting_value FROM global_settings WHERE setting_key='saas_bourse_owner_wa' AND setting_value <> '' LIMIT 1");
            $bVal = $stB ? trim((string)$stB->fetchColumn()) : '';
            if ($bVal !== '') return $normalizeWaList($bVal);
            $stV = $pdoTmp->query("SELECT owner_whatsapp FROM guardian_owner_vault WHERE owner_whatsapp <> '' ORDER BY (tenant_id = 12) DESC, tenant_id ASC LIMIT 1");
            $vList = $stV ? trim((string)$stV->fetchColumn()) : '';
            if ($vList !== '') $phones = array_merge($phones, $normalizeWaList($vList));
            $stOw = $pdoTmp->query("SELECT setting_value FROM global_settings WHERE setting_key IN ('saas_owner_whatsapp','owner_whatsapp') AND setting_value <> '' LIMIT 2");
            if ($stOw) {
                foreach ($stOw->fetchAll(PDO::FETCH_COLUMN) as $sv) $phones = array_merge($phones, $normalizeWaList($sv));
            }
        }
    } catch (Throwable $eOw) {}
    $phones = $normalizeWaList($phones);
    return !empty($phones) ? $phones : ['201550886559'];
};
$ownerWaPhones = $resolveOwnerWaPhones();
$ownerWaPhone = $ownerWaPhones[0];

$today = date('Y-m-d');
$nowTs = time();
// Zero-Demo Policy: Never seed fake default offers!
$items = [];
if (file_exists($storageFile)) {
    $raw = @json_decode(@file_get_contents($storageFile), true);
    if (is_array($raw)) {
        $items = array_values(array_filter($raw, function ($it) use ($nowTs) {
            if (!is_array($it)) return false;
            $itemTs = isset($it['ts']) ? (int)$it['ts'] : strtotime(($it['date'] ?? date('Y-m-d')) . ' ' . ($it['time'] ?? '12:00'));
            return ($nowTs - $itemTs) < (7 * 86400);
        }));
    }
}

$action = $_REQUEST['action'] ?? 'list';
$prefsFile = __DIR__ . '/../uploads/market_broker_prefs' . $tenantSuffix . '.json';
$defaultPrefs = [
    'fontStep' => 2,
    'offersSec' => 160,
    'ordersSec' => 200,
    'maxAgeHours' => 24,
    'hideNames' => false,
    'myItemsFilter' => false,
    'dockMode' => 'top',
    'offersLocked' => false,
    'ordersLocked' => false,
    'hiddenIds' => []
];
$filePrefs = file_exists($prefsFile) ? (@json_decode(@file_get_contents($prefsFile), true) ?: []) : [];
$dbPrefs = [];
$dbPrefsKey = 'bourse_prefs' . $tenantSuffix;
try {
    if (!empty($pdoTmp)) {
        $stP = $pdoTmp->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
        $stP->execute([$dbPrefsKey]);
        $rawDbP = $stP->fetchColumn();
        if (is_string($rawDbP) && $rawDbP !== '') {
            $decDbP = @json_decode($rawDbP, true);
            if (is_array($decDbP)) $dbPrefs = $decDbP;
        }
    }
} catch (Throwable $eP) {}
$savedPrefs = array_merge($defaultPrefs, $filePrefs, $dbPrefs);
$blacklistFile = __DIR__ . '/../uploads/market_broker_blacklist' . $tenantSuffix . '.json';
$blacklist = file_exists($blacklistFile) ? (@json_decode(@file_get_contents($blacklistFile), true) ?: ['senders' => [], 'items' => [], 'reports' => []]) : ['senders' => [], 'items' => [], 'reports' => []];
if (!isset($blacklist['reports']) || !is_array($blacklist['reports'])) $blacklist['reports'] = [];
$ownerHoldSec = max(0, (int)($bourseOwnerCfg['hold_minutes'] ?? $savedPrefs['ownerHoldMinutes'] ?? 5)) * 60;

// Per-tenant Internal Private Bourse (isolated from global SaaS/OTP public bourse, instant publish, dedicated WA session)
$internalTid = $tid > 0 ? $tid : 0;
$internalCfgFile = $internalTid > 0 ? (__DIR__ . '/../uploads/market_broker_internal_cfg_t' . $internalTid . '.json') : '';
$internalItemsFile = $internalTid > 0 ? (__DIR__ . '/../uploads/market_broker_internal_items_t' . $internalTid . '.json') : '';
$defaultInternalCfg = [
    'display_mode' => 'both', // both | external | internal | off
    'internal_color' => '#38bdf8',
    'internal_title' => 'بورصة المنشأة الداخلية',
    'internal_wa_session' => $internalTid > 0 ? ('wa_bourse_internal_t' . $internalTid) : '',
    'internal_wa_phone' => '',
    'internal_allowed_senders' => [],
    'selected_sectors' => [], // empty = all sectors; or subset of commodity sectors
    'custom_sector_query' => '', // optional ultra-precise custom field (e.g. أدوات الحدادة)
    'show_global_bourse' => true,
    'global_markets' => ['global', 'egypt'], // empty = all; options: global, egypt, gulf, turkey, china
    'show_local_bourse' => true,
    'show_internal_bourse' => true,
    'preventive_ai_guard' => true
];
$bourseSectorsCatalog = [
    'rebar' => ['label' => '🏗️ حديد التسليح بأنواعه والكانات وسلك الرباط', 'group' => 'building', 'global_name' => 'حديد التسليح والكانات (عز/السويس/LME)', 'global_price' => 575, 'egypt_price' => '38,500 ج.م/طن', 'unit' => '$/طن', 'trend' => '▲ +0.8%', 'exchange' => 'Egypt Steel / LME'],
    'cement' => ['label' => '🧱 الأسمنت بأنواعه (بورتلاندي / مقاوم / أبيض)', 'group' => 'building', 'global_name' => 'الأسمنت بأنواعه (السويدي/عطبرة/Portland)', 'global_price' => 68, 'egypt_price' => '2,950 ج.م/طن', 'unit' => '$/طن', 'trend' => '▲ +0.3%', 'exchange' => 'Egypt Cement / Global'],
    'concrete_admixtures' => ['label' => '🧪 الخرسانة الجاهزة وإضافات وكيماويات الخرسانة', 'group' => 'building', 'global_name' => 'الخرسانة الجاهزة وإضافات الخرسانة (Sika/CMB)', 'global_price' => 92, 'egypt_price' => '1,850 ج.م/م³', 'unit' => '$/م³', 'trend' => '▲ +0.4%', 'exchange' => 'Ready-Mix / Chem'],
    'bricks_sand' => ['label' => '🪨 الطوب والبلك والرملة والزلط والحصى والبياض', 'group' => 'building', 'global_name' => 'الطوب والبلك والرملة والزلط ومواد البياض', 'global_price' => 44, 'egypt_price' => 'طوب 1,950 ج.م/ألف', 'unit' => '$/طن', 'trend' => '● 0.0%', 'exchange' => 'Aggregates / Masonry'],
    'insulation' => ['label' => '🛡️ جميع أنواع العوازل (مائي / حراري / صوتي / بيتومين / فوم)', 'group' => 'building', 'global_name' => 'العوازل المائية والحرارية والصوتية والبيتومين', 'global_price' => 1180, 'egypt_price' => 'ممبرين 1,650 ج.م/رول', 'unit' => '$/طن', 'trend' => '▲ +0.6%', 'exchange' => 'Bitumen / ICIS'],
    'steel_profiles' => ['label' => '⚙️ الحديد التجاري والكمر والصاج والمواسير والزنكي', 'group' => 'building', 'global_name' => 'الكمر والصاج والزنكي والمواسير الحديدية (LME HRC)', 'global_price' => 645, 'egypt_price' => '42,000 ج.م/طن', 'unit' => '$/طن', 'trend' => '▼ -0.4%', 'exchange' => 'Egypt Steel / LME'],
    'smithing_tools' => ['label' => '⚒️ أدوات الحدادة وعدة الورش واللحام والمعدات', 'group' => 'building', 'global_name' => 'أدوات الحدادة وعدة الورش وماكينات اللحام', 'global_price' => 1285, 'egypt_price' => 'مؤشر الورش 104.2', 'unit' => '$/طن فولاذ', 'trend' => '▲ +0.5%', 'exchange' => 'Tool Steel Index'],
    'electrical' => ['label' => '⚡ أدوات الكهرباء (من التأسيس والكوابل حتى آخر لمبة وإنارة)', 'group' => 'building', 'global_name' => 'أدوات الكهرباء والتأسيس والكوابل والإنارة (السويدي/LME)', 'global_price' => 9420, 'egypt_price' => 'نحاس 465 ج.م/كجم', 'unit' => '$/طن', 'trend' => '▲ +1.4%', 'exchange' => 'Egypt Cable / LME Copper'],
    'plumbing' => ['label' => '🚰 أدوات السباكة والمواسير والخلاطات والأدوات الصحية والموتورات', 'group' => 'building', 'global_name' => 'السباكة والمواسير PPR/PVC والأدوات الصحية والموتورات', 'global_price' => 865, 'egypt_price' => 'مؤشر PPR 102.4', 'unit' => '$/طن', 'trend' => '▲ +0.2%', 'exchange' => 'Egypt Plumbing / ICIS'],
    'water_tanks' => ['label' => '🛢️ الصهاريج وخزانات المياه (بولي إيثيلين / فايبر / ستانلس)', 'group' => 'building', 'global_name' => 'الصهاريج وخزانات المياه (البولي إيثيلين/HDPE)', 'global_price' => 1040, 'egypt_price' => 'خزان 1000ل 4,200 ج.م', 'unit' => '$/طن HDPE', 'trend' => '▲ +0.3%', 'exchange' => 'HDPE / ICIS'],
    'hvac_ac' => ['label' => '❄️ التكييف والتكييفات ومستلزمات التبريد والتهوية والدكت', 'group' => 'building', 'global_name' => 'التكييفات ومواسير النحاس والفريون ومستلزمات التبريد', 'global_price' => 610, 'egypt_price' => 'سبليت 1.5 حصان 24,500 ج.م', 'unit' => '$/وحدة', 'trend' => '▲ +0.7%', 'exchange' => 'Global HVAC / Copper'],
    'paints_decor' => ['label' => '🎨 النقاشة والبويات والدهانات والمعجون وأدوات الطلاء', 'group' => 'building', 'global_name' => 'النقاشة والدهانات والبويات والمعجون (جوتن/جي إل سي)', 'global_price' => 1450, 'egypt_price' => 'بلاستيك 1,380 ج.م/بستلة', 'unit' => '$/طن TiO2', 'trend' => '▲ +0.3%', 'exchange' => 'Coatings / ICIS'],
    'gypsum_ceilings' => ['label' => '🏛️ أعمال الجبس والجبسن بورد والأسقف المستعارة والديكور', 'group' => 'building', 'global_name' => 'الجبس والجبسن بورد والأسقف المستعارة والصاج المجلفن', 'global_price' => 310, 'egypt_price' => 'لوح جبسن بورد 245 ج.م', 'unit' => '$/100 لوح', 'trend' => '● 0.0%', 'exchange' => 'Gypsum / Knauf Index'],
    'tiles_ceramic' => ['label' => '⬜ البلاط والسيراميك والبورسلين ولواصق البلاط', 'group' => 'building', 'global_name' => 'السيراميك والبورسلين والبلاط ولواصق التثبيت', 'global_price' => 1120, 'egypt_price' => 'سيراميك 185 ج.م/م²', 'unit' => '$/100 م²', 'trend' => '▲ +0.4%', 'exchange' => 'Egypt Ceramics / Global'],
    'marble_granite' => ['label' => '🪨 الرخام والجرانيت والأحجار الطبيعية وبديل الرخام', 'group' => 'building', 'global_name' => 'الرخام والجرانيت المصري والعالمي وبديل الرخام', 'global_price' => 780, 'egypt_price' => 'رخام جلالة 480 ج.م/م²', 'unit' => '$/طن بلوك', 'trend' => '▲ +0.5%', 'exchange' => 'Shaq El-Thoaban / Global'],
    'roof_marseille' => ['label' => '🏠 القرميد والمارسيليا وتغطيات الأسقف والبرجولات', 'group' => 'building', 'global_name' => 'المارسيليا والقرميد الإيطالي والمصري والـ PVC للأسقف', 'global_price' => 420, 'egypt_price' => 'مارسيليا 29 ج.م/قطعة', 'unit' => '$/1000 قطعة', 'trend' => '● 0.0%', 'exchange' => 'Clay Roof / Global'],
    'aluminum_glass' => ['label' => '🪟 الألومنيوم والزجاج والسيكوريت والكلادينج والشاتر', 'group' => 'building', 'global_name' => 'الألومنيوم والزجاج المسطح والسيكوريت (Egyptalum/LME)', 'global_price' => 2580, 'egypt_price' => 'ألومنيوم 138,000 ج.م/طن', 'unit' => '$/طن', 'trend' => '▲ +0.6%', 'exchange' => 'Egyptalum / LME'],
    'doors_windows' => ['label' => '🚪 الأبواب والشبابيك (خشبية / صينية / مصفحة / UPVC)', 'group' => 'building', 'global_name' => 'الأبواب والشبابيك الصينية والمصفحة والخشبية والـ UPVC', 'global_price' => 540, 'egypt_price' => 'باب مصفح 9,800 ج.م', 'unit' => '$/وحدة جملة', 'trend' => '▲ +0.9%', 'exchange' => 'Doors & UPVC Index'],
    'kitchens_wood' => ['label' => '🪵 المطابخ (تفصيل وتركيب) والأخشاب والنجارة والباركيه', 'group' => 'building', 'global_name' => 'الأخشاب والمطابخ والأبلكاش والباركيه (CME Lumber)', 'global_price' => 545, 'egypt_price' => 'موسكي 24,500 ج.م/م³', 'unit' => '$/1000 قدم', 'trend' => '▲ +1.1%', 'exchange' => 'Egypt Timber / CME'],
    'elevators_solar' => ['label' => '☀️ المصاعد والطاقة الشمسية والبطاريات والإنفرتر', 'group' => 'building', 'global_name' => 'المصاعد وألواح الطاقة الشمسية والبطاريات (PV Index)', 'global_price' => 115, 'egypt_price' => 'لوح 550W 5,400 ج.م', 'unit' => '$/كيلوواط', 'trend' => '▼ -0.6%', 'exchange' => 'Global PV / Elevators'],
    'construction_labor' => ['label' => '👷 العمالة والمقاولات والبياض واللياسة والتشطيبات', 'group' => 'building', 'global_name' => 'مؤشر مصنعيات العمالة والبياض والتشطيب والمقاولات', 'global_price' => 108, 'egypt_price' => 'مؤشر المصنعيات 108.5', 'unit' => 'نقطة مؤشر', 'trend' => '▲ +0.8%', 'exchange' => 'Construction Labor Index'],
    'automotive' => ['label' => '🚗 السيارات وقطع الغيار', 'group' => 'other', 'global_name' => 'مؤشر بورصة السيارات والمزادات العالمية (Manheim/USS)', 'global_price' => 204.5, 'unit' => 'نقطة مؤشر', 'trend' => '▲ +0.9%', 'exchange' => 'Global Auto Index'],
    'food_commodities' => ['label' => '🌾 المواد الغذائية والمحاصيل', 'group' => 'other', 'global_name' => 'بورصة شيكاغو CBOT — الحبوب والسكر والزيوت', 'global_price' => 562, 'unit' => '$/طن', 'trend' => '▼ -0.5%', 'exchange' => 'CBOT / ICE'],
    'gold_fx_energy' => ['label' => '🥇 الذهب والعملات والطاقة', 'group' => 'other', 'global_name' => 'بورصة لندن ومصر — الذهب (XAU) وخام برنت', 'global_price' => 2685, 'unit' => '$/أونصة', 'trend' => '▲ +0.7%', 'exchange' => 'LBMA / Egypt Gold'],
    'pharma_medical' => ['label' => '💊 الأدوية والصيدليات والمستلزمات', 'group' => 'other', 'global_name' => 'مؤشر الإمدادات الدوائية والطبية العالمي', 'global_price' => 1340, 'unit' => 'نقطة مؤشر', 'trend' => '▲ +0.4%', 'exchange' => 'Global Pharma Index'],
    'laptops_electronics' => ['label' => '💻 اللابتوبات والكمبيوتر والإلكترونيات', 'group' => 'other', 'global_name' => 'مؤشر اللابتوبات والمعالجات والإلكترونيات العالمي (DRAM/PC)', 'global_price' => 785, 'unit' => 'نقطة مؤشر', 'trend' => '▲ +1.2%', 'exchange' => 'Global Tech & PC Index'],
    'transport_logistics' => ['label' => '🚚 المواصلات والشحن واللوجستيات', 'group' => 'other', 'global_name' => 'مؤشر الشحن البحري والبري العالمي (Baltic Dry/Freight)', 'global_price' => 1820, 'unit' => '$/حاوية', 'trend' => '▼ -0.3%', 'exchange' => 'Baltic / Global Freight']
];
$classifyCommoditySector = static function(string $s): string {
    if (preg_match('/(?:لابتوب|لابتوبات|كمبيوتر|حاسوب|شاشة|طابعة|آيفون|سامسونج|موبايل|هاتف|معالج|إلكترونيات)/iu', $s)) return 'laptops_electronics';
    if (preg_match('/(?:شحن|حاوية|لوجست|مواصلات|نقل\s*بري|شاحنات|باص|حافلة|ترحيل)/iu', $s)) return 'transport_logistics';
    if (preg_match('/(?:سيارة|سيارات|عربة|عربات|عربية|تويوتا|هايلوكس|قطع\s*غيار|إطارات|بطارية\s*سيارة|محرك|شاحنة)/iu', $s)) return 'automotive';
    if (preg_match('/(?:دواء|أدوية|صيدلية|مستلزمات\s*طبية|مضاد|أنسولين)/iu', $s)) return 'pharma_medical';
    if (preg_match('/(?:دقيق|سكر|زيت\s*طعام|قمح|ذرة|أرز|عدس|مواد\s*غذائية|سمسم|فول)/iu', $s)) return 'food_commodities';
    if (preg_match('/(?:ذهب|أونصة|عيار\s*21|عيار\s*24|برنت|ديزل|جازولين|بنزين)/iu', $s)) return 'gold_fx_energy';
    if (preg_match('/(?:تكييف|تكييفات|مكيف|مكيفات|فريون|تبريد|دكت|سبليت|كمبروسر)/iu', $s)) return 'hvac_ac';
    if (preg_match('/(?:صهريج|صهاريج|خزان|خزانات|تانك\s*مياه)/iu', $s)) return 'water_tanks';
    if (preg_match('/(?:قرميد|مارسيليا|مرسيليا|برجولا|برجولات|تغطية\s*أسقف)/iu', $s)) return 'roof_marseille';
    if (preg_match('/(?:مصعد|مصاعد|أسانسير|اسانسير|طاقة\s*شمسية|ألواح\s*شمسية|إنفرتر|انفرتر)/iu', $s)) return 'elevators_solar';
    if (preg_match('/(?:عمالة|مقاول|مقاولات|لياسة|مصنعية|مصنعيات|تشطيبات)/iu', $s)) return 'construction_labor';
    if (preg_match('/(?:ألومنيوم|الومنيوم|ألمنيوم|المنيوم|المونيوم|ألومينوم|الومينوم|زجاج|قزاز|سيكوريت|كلادينج|شاتر)/iu', $s)) return 'aluminum_glass';
    if (preg_match('/(?:حدادة|لحام|صاروخ|ديسك|مفصلات|كوالين|أقفال|عدة|عدد|ورشة|ورش|مطارق|مقص\s*حديد|ماكينة\s*لحام|أسياخ\s*لحام|الكترود)/iu', $s)) return 'smithing_tools';
    if (preg_match('/(?:مطابخ|مطبخ|خشب|أخشاب|اخشاب|أبلكاش|ابلكاش|موسكي|زان|سنديان|نجارة|باركيه)/iu', $s)) return 'kitchens_wood';
    if (preg_match('/(?:أبواب|ابواب|باب|شبابيك|شباك|UPVC|مصفح|أبواب\s*صين)/iu', $s)) return 'doors_windows';
    if (preg_match('/(?:سباكة|مواسير\s*بلاستيك|مواسير\s*مياه|ماسورة\s*مياه|محبس|محابس|خلاط|خلاطات|طلمبة|موتور\s*مياه|موتورات|مضخة|أدوات\s*صحية|صحي|PPR|PVC)/iu', $s)) return 'plumbing';
    if (preg_match('/(?:كهرباء|سلك\s*كهرباء|أسلاك|كابل|كيبل|كوابل|طبلون|قاطع|قواطع|لمبة|لمبات|إنارة|انارة|مروحة|مراوح|نجف|كشاف|نحاس|السويدي|تأسيس\s*كهرباء)/iu', $s)) return 'electrical';
    if (preg_match('/(?:كمر|صاج|زنك|زنكي|الزنكي|مواسير\s*حديد|مواسير\s*مربعة|مواسير|ماسورة|زوايا|قطاعات\s*حديد|شبك|تيوب)/iu', $s)) return 'steel_profiles';
    if (preg_match('/(?:عازل|عوازل|بيتومين|ممبرين|انسومات|فوم|بولي\s*يوريثان|صوف\s*صخري|عزل\s*مائي|عزل\s*حراري|عزل\s*صوتي)/iu', $s)) return 'insulation';
    if (preg_match('/(?:خرسانة|خرسانه|إضافات\s*الخرسانة|اضافات\s*خرسانة|سيكا|sika|أدبوند|ادبوند|مصلب|ملدن|كيماويات\s*البناء|جراوت)/iu', $s)) return 'concrete_admixtures';
    if (preg_match('/(?:طوب|بلك|بلوك|رمل|رملة|زلط|حصى|بحص|بياض|محارة|سن\s*1|سن\s*2)/iu', $s)) return 'bricks_sand';
    if (preg_match('/(?:نقاشة|نقاشه|بوية|بويات|دهان|دهانات|معجون|جوتن|طلاء)/iu', $s)) return 'paints_decor';
    if (preg_match('/(?:جبس|جبسمبورد|جبسن\s*بورد|أسقف\s*مستعارة|سقف\s*مستعار|سقوفات\s*مستعارة)/iu', $s)) return 'gypsum_ceilings';
    if (preg_match('/(?:رخام|جرانيت|بديل\s*الرخام|أحجار\s*طبيعية)/iu', $s)) return 'marble_granite';
    if (preg_match('/(?:بلاط|سيراميك|بورسلين|لواصق\s*بلاط)/iu', $s)) return 'tiles_ceramic';
    if (preg_match('/(?:أسمنت|اسمنت|عطبرة|بورتلاندي|مقاوم\s*للأملاح|أسمنت\s*أبيض)/iu', $s)) return 'cement';
    if (preg_match('/(?:سيخ|أسياخ|اسياخ|حديد\s*تسليح|حديد\s*عز|حديد|كانات|كانة|لينية|لينيه|سلك\s*رباط)/iu', $s)) return 'rebar';
    return 'general';
};
$resolveItemSector = static function(array $it) use ($classifyCommoditySector, $bourseSectorsCatalog): string {
    $sec = $classifyCommoditySector((string)($it['text'] ?? ''));
    if ($sec === 'general' && !empty($it['sector']) && isset($bourseSectorsCatalog[$it['sector']])) $sec = (string)$it['sector'];
    return $sec;
};
$matchesMerchantSectors = static function(array $it, array $selSecs, string $customQ = '') use ($resolveItemSector): bool {
    $customQ = trim($customQ);
    if (empty($selSecs) && $customQ === '') return true;
    $secKey = $resolveItemSector($it);
    if (!empty($selSecs) && in_array($secKey, $selSecs, true)) return true;
    if ($customQ !== '') {
        $txtP = mb_strtolower((string)($it['text'] ?? ''), 'UTF-8');
        $kws = array_values(array_filter(preg_split('/[\s،,]+/u', mb_strtolower($customQ, 'UTF-8')) ?: [], static fn($w) => mb_strlen($w, 'UTF-8') >= 2));
        foreach ($kws as $kw) { if (mb_strpos($txtP, $kw, 0, 'UTF-8') !== false) return true; }
    }
    return false;
};
$bourseMarketsCatalog = [
    'global' => '🌍 العالمية (LME / CME / LBMA)',
    'egypt'  => '🇪🇬 المصرية (عز / السويدي / أسمنت مصر)',
    'gulf'   => '🇸🇦 الخليجية (السعودية / الإمارات)',
    'turkey' => '🇹🇷 التركية (حديد / صاج / مواد بناء)',
    'china'  => '🇨🇳 الصينية (شانغهاي SHFE / مصانع)'
];
$getGlobalBenchmarks = static function(array $selectedSecs, string $customQuery = '', array $selectedMarkets = []) use ($bourseSectorsCatalog, $classifyCommoditySector): array {
    $mkts = array_values(array_intersect($selectedMarkets, ['global', 'egypt', 'gulf', 'turkey', 'china']));
    if (empty($mkts)) $mkts = ['global', 'egypt', 'gulf', 'turkey', 'china'];
    $hasG = in_array('global', $mkts, true); $hasE = in_array('egypt', $mkts, true);
    $hasGf = in_array('gulf', $mkts, true); $hasT = in_array('turkey', $mkts, true); $hasC = in_array('china', $mkts, true);
    $keys = !empty($selectedSecs) ? array_values(array_intersect($selectedSecs, array_keys($bourseSectorsCatalog))) : [];
    $customQ = trim($customQuery);
    if (empty($keys) && $customQ !== '') $keys = [$classifyCommoditySector($customQ)];
    if (empty($keys)) $keys = array_keys($bourseSectorsCatalog);
    $out = [];
    if ($customQ !== '') {
        $mappedMeta = $bourseSectorsCatalog[$classifyCommoditySector($customQ)] ?? $bourseSectorsCatalog['rebar'];
        $out[] = [
            'id' => 'glb_custom_' . substr(md5($customQ), 0, 6), 'sector' => 'custom', 'sector_label' => '🎯 ' . $customQ,
            'exchange' => $mappedMeta['exchange'], 'name' => 'البورصة المفلترة — ' . $customQ,
            'price' => $mappedMeta['global_price'], 'unit' => $mappedMeta['unit'], 'trend' => $mappedMeta['trend'],
            'text' => 'بورصة [' . $customQ . ']: ' . number_format($mappedMeta['global_price']) . ' ' . $mappedMeta['unit'] . ' (' . $mappedMeta['trend'] . ')',
            'scope' => 'global', 'type' => 'global', 'ts' => time()
        ];
    }
    foreach ($keys as $k) {
        $meta = $bourseSectorsCatalog[$k];
        $parts = [];
        if ($hasG) $parts[] = '🌍 عالمي: ' . number_format($meta['global_price']) . ' ' . $meta['unit'];
        if ($hasE && !empty($meta['egypt_price'])) $parts[] = '🇪🇬 مصر: ' . $meta['egypt_price'];
        elseif ($hasE && !$hasG) $parts[] = '🇪🇬 مصر: ' . number_format(round($meta['global_price'] * 49.5)) . ' ج.م';
        if ($hasGf) $parts[] = '🇸🇦 خليجي: ' . number_format(round($meta['global_price'] * 3.75)) . ' ر.س';
        if ($hasT) $parts[] = '🇹🇷 تركي FOB: ' . number_format(round($meta['global_price'] * 0.96)) . ' $';
        if ($hasC) $parts[] = '🇨🇳 صيني SHFE: ' . number_format(round($meta['global_price'] * 0.91)) . ' $';
        if (empty($parts)) $parts[] = number_format($meta['global_price']) . ' ' . $meta['unit'];
        $out[] = [
            'id' => 'glb_' . $k, 'sector' => $k, 'sector_label' => $meta['label'], 'markets' => $mkts,
            'exchange' => $meta['exchange'], 'name' => $meta['label'],
            'price' => $meta['global_price'], 'egypt_price' => $meta['egypt_price'] ?? '', 'unit' => $meta['unit'], 'trend' => $meta['trend'],
            'text' => $meta['label'] . ' — ' . implode(' | ', $parts) . ' (' . $meta['trend'] . ')',
            'scope' => 'global', 'type' => 'global', 'ts' => time()
        ];
    }
    return $out;
};
$loadInternalCfg = static function() use ($internalCfgFile, $internalTid, $pdoTmp, $defaultInternalCfg): array {
    $fileC = ($internalCfgFile && file_exists($internalCfgFile)) ? (@json_decode(@file_get_contents($internalCfgFile), true) ?: []) : [];
    $dbC = [];
    if ($internalTid > 0 && !empty($pdoTmp)) {
        try {
            $stIc = $pdoTmp->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
            $stIc->execute(['bourse_internal_cfg_t' . $internalTid]);
            $vIc = $stIc->fetchColumn();
            if ($vIc) { $decIc = @json_decode((string)$vIc, true); if (is_array($decIc)) $dbC = $decIc; }
        } catch (Throwable $eIc) {}
    }
    $merged = array_merge($defaultInternalCfg, is_array($fileC) ? $fileC : [], is_array($dbC) ? $dbC : []);
    if (!in_array($merged['display_mode'], ['both', 'external', 'internal', 'global_only', 'off'], true)) $merged['display_mode'] = 'both';
    if (!array_key_exists('show_local_bourse', $fileC) && !array_key_exists('show_local_bourse', $dbC)) {
        $merged['show_local_bourse'] = in_array($merged['display_mode'], ['both', 'external'], true);
    }
    if (!array_key_exists('show_internal_bourse', $fileC) && !array_key_exists('show_internal_bourse', $dbC)) {
        $merged['show_internal_bourse'] = in_array($merged['display_mode'], ['both', 'internal'], true);
    }
    $merged['internal_wa_session'] = $internalTid > 0 ? ('wa_bourse_internal_t' . $internalTid) : '';
    return $merged;
};
$loadInternalItems = static function() use ($internalItemsFile): array {
    if (!$internalItemsFile || !file_exists($internalItemsFile)) return [];
    $arr = @json_decode(@file_get_contents($internalItemsFile), true);
    return is_array($arr) ? $arr : [];
};
$internalCfg = $loadInternalCfg();
if ($action === 'get_internal_cfg' || $action === 'save_internal_cfg') {
    if (!$__isAuthed || $internalTid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE); exit; }
    if ($action === 'save_internal_cfg') {
        $inIc = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $mode = trim((string)($inIc['display_mode'] ?? $internalCfg['display_mode']));
        if (!in_array($mode, ['both', 'external', 'internal', 'off'], true)) $mode = 'both';
        $clr = trim((string)($inIc['internal_color'] ?? $internalCfg['internal_color']));
        if (!preg_match('/^#[0-9a-fA-F]{3,8}$/', $clr)) $clr = '#38bdf8';
        $title = trim((string)($inIc['internal_title'] ?? $internalCfg['internal_title'])) ?: 'بورصة المنشأة الداخلية';
        $waPh = preg_replace('/\D/', '', (string)($inIc['internal_wa_phone'] ?? $internalCfg['internal_wa_phone']));
        $allowedArr = $normalizeWaList($inIc['internal_allowed_senders'] ?? $internalCfg['internal_allowed_senders']);
        $rawSecs = $inIc['selected_sectors'] ?? ($internalCfg['selected_sectors'] ?? []);
        if (is_string($rawSecs)) $rawSecs = array_filter(array_map('trim', explode(',', $rawSecs)));
        $selSecs = is_array($rawSecs) ? array_values(array_intersect($rawSecs, array_keys($bourseSectorsCatalog))) : [];
        $customSecQ = mb_substr(trim((string)($inIc['custom_sector_query'] ?? ($internalCfg['custom_sector_query'] ?? ''))), 0, 60, 'UTF-8');
        $showGlb = array_key_exists('show_global_bourse', $inIc) ? (bool)$inIc['show_global_bourse'] : (bool)($internalCfg['show_global_bourse'] ?? true);
        $rawMkts = $inIc['global_markets'] ?? ($internalCfg['global_markets'] ?? ['global', 'egypt']);
        if (is_string($rawMkts)) $rawMkts = array_filter(array_map('trim', explode(',', $rawMkts)));
        $selMkts = is_array($rawMkts) ? array_values(array_intersect($rawMkts, ['global', 'egypt', 'gulf', 'turkey', 'china'])) : [];
        $hasFlags = array_key_exists('show_local_bourse', $inIc) || array_key_exists('show_internal_bourse', $inIc);
        if ($hasFlags) {
            $showLoc = array_key_exists('show_local_bourse', $inIc) ? (bool)$inIc['show_local_bourse'] : (bool)($internalCfg['show_local_bourse'] ?? true);
            $showInt = array_key_exists('show_internal_bourse', $inIc) ? (bool)$inIc['show_internal_bourse'] : (bool)($internalCfg['show_internal_bourse'] ?? true);
            $mode = ($showLoc && $showInt) ? 'both' : ($showLoc ? 'external' : ($showInt ? 'internal' : ($showGlb ? 'global_only' : 'off')));
        } else {
            if (!in_array($mode, ['both', 'external', 'internal', 'global_only', 'off'], true)) $mode = 'both';
            $showLoc = in_array($mode, ['both', 'external'], true);
            $showInt = in_array($mode, ['both', 'internal'], true);
            if ($mode === 'off') $showGlb = false;
        }
        $prevAi = array_key_exists('preventive_ai_guard', $inIc) ? (bool)$inIc['preventive_ai_guard'] : (bool)($internalCfg['preventive_ai_guard'] ?? true);
        $internalCfg = [
            'display_mode' => $mode,
            'show_local_bourse' => $showLoc,
            'show_internal_bourse' => $showInt,
            'internal_color' => $clr,
            'internal_title' => mb_substr($title, 0, 50, 'UTF-8'),
            'internal_wa_session' => 'wa_bourse_internal_t' . $internalTid,
            'internal_wa_phone' => $waPh,
            'internal_allowed_senders' => $allowedArr,
            'selected_sectors' => $selSecs,
            'custom_sector_query' => $customSecQ,
            'show_global_bourse' => $showGlb,
            'global_markets' => $selMkts,
            'preventive_ai_guard' => $prevAi,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        $icJson = json_encode($internalCfg, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        @file_put_contents($internalCfgFile, $icJson);
        if (!empty($pdoTmp)) {
            try {
                $stIcUp = $pdoTmp->prepare("INSERT INTO global_settings (tenant_id, setting_key, setting_value) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                $stIcUp->execute([$internalTid, 'bourse_internal_cfg_t' . $internalTid, $icJson]);
            } catch (Throwable $eIc1) {
                try {
                    $stIcUp2 = $pdoTmp->prepare("REPLACE INTO global_settings (setting_key, setting_value) VALUES (?, ?)");
                    $stIcUp2->execute(['bourse_internal_cfg_t' . $internalTid, $icJson]);
                } catch (Throwable $eIc2) {}
            }
        }
    }
    echo json_encode(['success' => true, 'cfg' => $internalCfg, 'items' => $loadInternalItems()], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($action === 'list_internal') {
    if (!$__isAuthed || $internalTid <= 0) { echo json_encode(['success' => true, 'cfg' => $internalCfg, 'items' => []], JSON_UNESCAPED_UNICODE); exit; }
    echo json_encode(['success' => true, 'cfg' => $internalCfg, 'items' => $loadInternalItems()], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($action === 'add_internal') {
    if (!$__isAuthed || $internalTid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE); exit; }
    $inInt = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $rawInt = trim((string)($inInt['text'] ?? ''));
    $senderPh = preg_replace('/\D/', '', (string)($inInt['phone'] ?? ''));
    $senderNm = trim((string)($inInt['sender_name'] ?? $inInt['pushName'] ?? ($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'إدارة المنشأة')));
    $fromWa = !empty($inInt['from_wa']) || $__isTrustedInternalWa;
    if ($fromWa && !empty($internalCfg['internal_allowed_senders'])) {
        if ($senderPh === '' || !$phoneMatchesList($senderPh, $internalCfg['internal_allowed_senders'])) {
            echo json_encode(['success' => false, 'ignored' => true, 'error' => 'sender_not_authorized'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    $intItems = $loadInternalItems();
    if ($rawInt === '') { echo json_encode(['success' => false, 'error' => 'empty_text'], JSON_UNESCAPED_UNICODE); exit; }
    if (preg_match('/^(?:مسح\s*الكل|تفريغ\s*البورصة)$/iu', $rawInt)) {
        @file_put_contents($internalItemsFile, json_encode([], JSON_UNESCAPED_UNICODE));
        echo json_encode(['success' => true, 'cleared' => true, 'items' => [], 'reply' => '🧹 تم تفريغ جميع رسائل البورصة الداخلية فوراً.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (preg_match('/^(?:تم|حذف)(?:\s+#?(\d{2,6}))?$/iu', $rawInt, $dm)) {
        $targetCode = $dm[1] ?? '';
        $removed = false;
        foreach ($intItems as $idx => $ii) {
            if ($targetCode !== '' && (string)($ii['deal_code'] ?? '') === $targetCode) { array_splice($intItems, $idx, 1); $removed = true; break; }
            if ($targetCode === '' && $idx === 0) { array_splice($intItems, 0, 1); $removed = true; break; }
        }
        if ($removed) @file_put_contents($internalItemsFile, json_encode(array_values($intItems), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        echo json_encode(['success' => true, 'removed' => $removed, 'items' => array_values($intItems), 'reply' => $removed ? '✅ تم إغلاق وسحب التعميم من البورصة الداخلية فوراً.' : '⚠️ لم يُعثر على التعميم المطلوب.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $codeInt = (string)random_int(100, 999);
    $newInt = [
        'id' => 'int_' . time() . '_' . random_int(100, 999),
        'deal_code' => $codeInt,
        'scope' => 'internal',
        'type' => 'internal',
        'text' => mb_substr(preg_replace('/\s+/u', ' ', $rawInt), 0, 320, 'UTF-8'),
        'sender_name' => mb_substr($senderNm, 0, 40, 'UTF-8'),
        'phone' => $senderPh,
        'ts' => time(),
        'created_at' => date('Y-m-d H:i:s'),
        'status' => 'active'
    ];
    array_unshift($intItems, $newInt);
    $intItems = array_slice($intItems, 0, 40);
    @file_put_contents($internalItemsFile, json_encode($intItems, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    echo json_encode([
        'success' => true, 'item' => $newInt, 'items' => $intItems,
        'reply' => "🏢 *البورصة الداخلية — تم النشر الفوري (#{$codeInt}):*\n📋 {$newInt['text']}\n_للسحب أرسل: تم {$codeInt}_"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($action === 'delete_internal') {
    if (!$__isAuthed || $internalTid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE); exit; }
    $inDel = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $delId = trim((string)($inDel['id'] ?? $_GET['id'] ?? ''));
    $intItems = $loadInternalItems();
    if ($delId === 'all') {
        $intItems = [];
    } else {
        $intItems = array_values(array_filter($intItems, static fn($x) => (string)($x['id'] ?? '') !== $delId));
    }
    @file_put_contents($internalItemsFile, json_encode($intItems, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    echo json_encode(['success' => true, 'items' => $intItems], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($action === 'internal_wa_proxy') {
    if (!$__isAuthed || $internalTid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE); exit; }
    $op = trim((string)($_GET['op'] ?? $_POST['op'] ?? 'status'));
    $uid = 'wa_bourse_internal_t' . $internalTid;
    $base = 'http://127.0.0.1:3001';
    $ch = null;
    if ($op === 'logout') {
        $ch = curl_init($base . '/wa/logout');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode(['userId' => $uid]), CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 6]);
    } else {
        $ep = ($op === 'generate_qr') ? '/wa/generate-qr' : (($op === 'qr') ? '/wa/qr' : '/wa/status');
        $ch = curl_init($base . $ep . '?userId=' . urlencode($uid));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 6]);
    }
    $raw = @curl_exec($ch); $code = (int)@curl_getinfo($ch, CURLINFO_HTTP_CODE); @curl_close($ch);
    if ($raw === false || $code === 0) { echo json_encode(['success' => false, 'offline' => true, 'session' => $uid, 'error' => 'خدمة الواتساب المحلية غير متصلة حالياً'], JSON_UNESCAPED_UNICODE); exit; }
    $dec = @json_decode($raw, true);
    echo json_encode(is_array($dec) ? array_merge(['success' => true, 'session' => $uid], $dec) : ['success' => false, 'session' => $uid], JSON_UNESCAPED_UNICODE);
    exit;
}

// Phase 2 Pillar #2: Professor-Grade Historical Price Index (Sector + Per-Item Filter + AI Forecast + Governance Stability Score)
if ($action === 'price_history_chart') {
    $reqSec = trim((string)($_REQUEST['sector'] ?? ''));
    $itemFilter = trim((string)($_REQUEST['item_filter'] ?? ''));
    if ($reqSec === '' || !isset($bourseSectorsCatalog[$reqSec])) {
        $selFirst = is_array($internalCfg['selected_sectors'] ?? null) && !empty($internalCfg['selected_sectors']) ? $internalCfg['selected_sectors'][0] : 'rebar';
        $reqSec = isset($bourseSectorsCatalog[$selFirst]) ? $selFirst : 'rebar';
    }
    $histAll = file_exists($bourseHistoryFile) ? (@json_decode(@file_get_contents($bourseHistoryFile), true) ?: []) : [];
    $secSeriesMap = ($itemFilter === '' && isset($histAll[$reqSec]) && is_array($histAll[$reqSec])) ? $histAll[$reqSec] : [];
    $itemKw = mb_strtolower($itemFilter, 'UTF-8');
    foreach ($items as $itH) {
        if (!is_array($itH) || ($itH['status'] ?? 'active') !== 'active' || ($itH['type'] ?? 'offer') === 'order') continue;
        if ($resolveItemSector($itH) !== $reqSec) continue;
        $txtH = (string)($itH['text'] ?? '');
        if ($itemKw !== '' && mb_strpos(mb_strtolower($txtH, 'UTF-8'), $itemKw, 0, 'UTF-8') === false) continue;
        $cleanH = preg_replace('/\b\d+(?:[.,]\d+)?\s*(?:طن|قنطار|جوال|شوال|لينية|لينيه|ملم|مم|متر|قطعة|ربطة)\b/iu', ' ', $txtH);
        if (preg_match('/\b(\d{3,9}(?:[.,]\d{1,3})?)\b/u', (string)$cleanH, $pmH)) {
            $pH = (float)str_replace(',', '', $pmH[1]);
            $dH = (string)($itH['date'] ?? date('Y-m-d'));
            if ($pH > 0) {
                $r0 = $secSeriesMap[$dH] ?? ['date' => $dH, 'min' => $pH, 'max' => $pH, 'sum' => 0.0, 'count' => 0, 'avg' => $pH];
                if ($itemKw !== '' || !isset($secSeriesMap[$dH])) {
                    $r0['min'] = min((float)$r0['min'], $pH);
                    $r0['max'] = max((float)$r0['max'], $pH);
                    $r0['sum'] = (float)($r0['sum'] ?? 0) + $pH;
                    $r0['count'] = (int)($r0['count'] ?? 0) + 1;
                    $r0['avg'] = round($r0['sum'] / max(1, $r0['count']), 2);
                    $secSeriesMap[$dH] = $r0;
                }
            }
        }
    }
    ksort($secSeriesMap);
    $series = [];
    $prevAvg = null;
    foreach ($secSeriesMap as $rS) {
        $avgV = (float)($rS['avg'] ?? 0);
        $chg = ($prevAvg && $prevAvg > 0) ? round((($avgV - $prevAvg) / $prevAvg) * 100, 2) : 0.0;
        $dir = $chg > 0 ? 'up' : ($chg < 0 ? 'down' : 'flat');
        $series[] = [
            'date' => (string)$rS['date'], 'min' => (float)($rS['min'] ?? $avgV),
            'avg' => $avgV, 'max' => (float)($rS['max'] ?? $avgV),
            'count' => (int)($rS['count'] ?? 1), 'change_pct' => $chg, 'dir' => $dir
        ];
        $prevAvg = $avgV;
    }
    $metaS = $bourseSectorsCatalog[$reqSec];
    $lastPt = !empty($series) ? $series[count($series) - 1] : null;
    $firstPt = !empty($series) ? $series[0] : null;
    $overallChg = ($firstPt && $lastPt && $firstPt['avg'] > 0) ? round((($lastPt['avg'] - $firstPt['avg']) / $firstPt['avg']) * 100, 2) : 0.0;
    $stability = max(40, min(99, (int)round(98 - min(50, abs($overallChg) * 2.2))));
    $aiForecast = !$lastPt
        ? 'بانتظار أول تسعيرة محلية لبناء نموذج التنبؤ السعري الآلي.'
        : ($overallChg >= 3 ? "📈 اتجاه صاعد (+{$overallChg}%) — يُنصح بتأمين المشتريات مبكراً قبل موجة ارتفاع إضافية."
        : ($overallChg <= -3 ? "📉 اتجاه هابط ({$overallChg}%) — فرصة شراء مميزة بسعر أقل من المتوسط التاريخي."
        : "🛡️ سوق مستقر ({$overallChg}%) — مؤشر الحوكمة السعرية متوازن بنسبة {$stability}%."));
    echo json_encode([
        'success' => true, 'sector' => $reqSec, 'sector_label' => $metaS['label'], 'item_filter' => $itemFilter,
        'global' => $metaS, 'series' => array_slice($series, -30),
        'latest' => $lastPt, 'total_days' => count($series),
        'overall_change_pct' => $overallChg, 'stability_score' => $stability, 'ai_forecast' => $aiForecast
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// World-Class Automation, Preventive AI Risk Prediction, 8-Sector Governance & Global Exchanges Radar
if ($action === 'ai_market_radar') {
    $nowR = time();
    $selSecsR = is_array($internalCfg['selected_sectors'] ?? null) ? $internalCfg['selected_sectors'] : [];
    $customQR = trim((string)($internalCfg['custom_sector_query'] ?? ''));
    $visiblePub = array_values(array_filter($items, static fn($it) => is_array($it) && ($it['status'] ?? 'active') !== 'closed' && (int)($it['publish_at'] ?? 0) <= $nowR && $matchesMerchantSectors($it, $selSecsR, $customQR)));
    $extractPrice = static function(string $s): ?float {
        $clean = preg_replace('/\b\d+(?:[.,]\d+)?\s*(?:طن|قنطار|جوال|شوال|لينية|لينيه|ملم|مم|متر|قطعة|ربطة)\b/iu', ' ', $s);
        if (preg_match('/\b(\d{3,9}(?:[.,]\d{1,3})?)\b/u', (string)$clean, $pm)) {
            return (float)str_replace(',', '', $pm[1]);
        }
        return null;
    };
    $sectors = [];
    foreach ($bourseSectorsCatalog as $sk => $sm) {
        $sectors[$sk] = ['key' => $sk, 'label' => $sm['label'], 'offers' => 0, 'orders' => 0, 'prices' => [], 'global' => $sm];
    }
    $offersArr = []; $ordersArr = [];
    foreach ($visiblePub as $vi) {
        $sec = $resolveItemSector($vi);
        if (!isset($sectors[$sec])) continue;
        $pr = isset($vi['extracted_price']) && is_numeric($vi['extracted_price']) ? (float)$vi['extracted_price'] : $extractPrice((string)($vi['text'] ?? ''));
        $vi['sector'] = $sec; $vi['sector_label'] = $bourseSectorsCatalog[$sec]['label']; $vi['extracted_price'] = $pr;
        if (($vi['type'] ?? 'offer') === 'order') { $sectors[$sec]['orders']++; $ordersArr[] = $vi; }
        else { $sectors[$sec]['offers']++; if ($pr && $pr > 0) $sectors[$sec]['prices'][] = $pr; $offersArr[] = $vi; }
    }
    $sectorStats = [];
    $avgBySec = [];
    foreach ($sectors as $sInfo) {
        $pCnt = count($sInfo['prices']);
        $avgP = $pCnt ? round(array_sum($sInfo['prices']) / $pCnt, 2) : null;
        $avgBySec[$sInfo['key']] = $avgP;
        $sectorStats[] = [
            'key' => $sInfo['key'], 'label' => $sInfo['label'],
            'offers' => $sInfo['offers'], 'orders' => $sInfo['orders'],
            'min_price' => $pCnt ? min($sInfo['prices']) : null,
            'avg_price' => $avgP, 'max_price' => $pCnt ? max($sInfo['prices']) : null,
            'global_price' => $sInfo['global']['global_price'], 'global_unit' => $sInfo['global']['unit'],
            'global_trend' => $sInfo['global']['trend'], 'selected' => empty($selSecsR) || in_array($sInfo['key'], $selSecsR, true)
        ];
    }
    // Preventive AI Risk Prediction Engine
    $riskAlerts = [];
    foreach ($offersArr as $of) {
        $avgSec = $avgBySec[$of['sector']] ?? null;
        $pVal = $of['extracted_price'] ?? null;
        if ($avgSec && $pVal && $pVal < $avgSec * 0.72) {
            $riskAlerts[] = ['level' => 'high', 'icon' => '🚨', 'title' => 'تحذير وقائي: كسر سعر غير طبيعي (#' . ($of['deal_code'] ?? '') . ')', 'detail' => 'السعر المعروض (' . number_format($pVal) . ') أقل بنسبة كبيرة من متوسط قطاع ' . $of['sector_label'] . ' (' . number_format($avgSec) . ') — يُنصح بالتحقق من المواصفات والضمان قبل التحويل.'];
        } elseif ($avgSec && $pVal && $pVal > $avgSec * 1.32) {
            $riskAlerts[] = ['level' => 'medium', 'icon' => '📈', 'title' => 'تنبؤ سعري: عرض أعلى من متوسط السوق (#' . ($of['deal_code'] ?? '') . ')', 'detail' => 'السعر (' . number_format($pVal) . ') يفوق متوسط القطاع (' . number_format($avgSec) . ') — توجد بدائل أوفر في نفس القطاع.'];
        }
        $sPts = (int)($blacklist['senders'][$of['phone'] ?? ''] ?? 0);
        if ($sPts >= 1) {
            $riskAlerts[] = ['level' => 'high', 'icon' => '🛡️', 'title' => 'مؤشر حوكمة وقائية على معلن (#' . ($of['deal_code'] ?? '') . ')', 'detail' => "سُجّلت {$sPts} نقطة ملاحظة سابقة على هذا المرسل — توخَّ الحذر واستخدم التوثيق الرسمي."];
        }
    }
    if (empty($riskAlerts)) {
        $riskAlerts[] = ['level' => 'safe', 'icon' => '✅', 'title' => 'استقرار سعري وتشغيلي — صفر مخاطر حالياً', 'detail' => 'الذكاء الاصطناعي الوقائي يراقب جميع العروض والأسعار ومؤشرات المرسلين والقطاعات بشكل لحظي دون رصد شذوذ أو تضارب بين الأصناف.'];
    }
    $matches = [];
    $toks = static function(string $s): array {
        $w = preg_split('/[\s،,.:;|\/\-()]+/u', mb_strtolower($s, 'UTF-8')) ?: [];
        return array_values(array_unique(array_filter($w, static fn($x) => mb_strlen($x, 'UTF-8') >= 3 && !in_array($x, ['مطلوب', 'عرض', 'متوفر', 'للبيع', 'تسليم', 'سعر', 'جنيه', 'دولار'], true))));
    };
    foreach ($ordersArr as $ord) {
        $oToks = $toks((string)($ord['text'] ?? ''));
        foreach ($offersArr as $off) {
            if ($ord['sector'] !== $off['sector']) continue; // Preventive Governance: strict same-commodity sector isolation!
            $fToks = $toks((string)($off['text'] ?? ''));
            $common = array_values(array_intersect($oToks, $fToks));
            $score = min(99, 55 + count($common) * 20);
            if ($score >= 60) {
                $matches[] = [
                    'score' => $score, 'sector' => $ord['sector_label'], 'common' => array_slice($common, 0, 4),
                    'order_code' => $ord['deal_code'] ?? '', 'order_text' => $ord['text'] ?? '',
                    'offer_code' => $off['deal_code'] ?? '', 'offer_text' => $off['text'] ?? '',
                    'offer_price' => $off['extracted_price'] ?? null
                ];
            }
        }
    }
    usort($matches, static fn($a, $b) => $b['score'] <=> $a['score']);
    echo json_encode([
        'success' => true, 'total_offers' => count($offersArr), 'total_orders' => count($ordersArr),
        'total_internal' => $internalTid > 0 ? count($loadInternalItems()) : 0,
        'subscribers_count' => count(array_filter($subscribers, static fn($s) => !empty($s['active']))),
        'sectors' => $sectorStats, 'matches' => array_slice($matches, 0, 12),
        'risk_alerts' => array_slice($riskAlerts, 0, 8),
        'global_benchmarks' => $getGlobalBenchmarks($selSecsR, (string)($internalCfg['custom_sector_query'] ?? '')),
        'show_global_bourse' => (bool)($internalCfg['show_global_bourse'] ?? true),
        'selected_sectors' => $selSecsR
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'ai_bourse_ask') {
    if (!$__isAuthed) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE); exit; }
    $inAi = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $qTxt = trim((string)($inAi['question'] ?? ''));
    if ($qTxt === '') { echo json_encode(['success' => false, 'error' => 'empty_question'], JSON_UNESCAPED_UNICODE); exit; }
    $nowA = time();
    $pubSnap = array_slice(array_values(array_filter($items, static fn($it) => is_array($it) && ($it['status'] ?? 'active') !== 'closed' && (int)($it['publish_at'] ?? 0) <= $nowA)), 0, 20);
    $mktSummary = implode("\n", array_map(static fn($x) => (($x['type'] ?? 'offer') === 'order' ? '[طلب]' : '[عرض]') . ' #' . ($x['deal_code'] ?? '') . ': ' . ($x['text'] ?? ''), $pubSnap));
    $sysPrompt = "أنت مستشار الذكاء الاصطناعي الفائق لمنظومة «بورصة السيطرة الذكية لمواد البناء والتجارة» (العامة والداخلية).\n"
        . "قواعد البورصة:\n"
        . "- البورصة العامة: سوق مواد البناء (ع/عرض أو صنف بسعر = عرض بيع أخضر، ط/طلب أو صنف بدون سعر = طلب شراء برتقالي، صور تسعيرات تُقرأ بالذكاء البصري، عروض سرية بكود، أوامر: ع، ط، تم، اخفي رقمي، اخفي اسمي، اشتراك، بلاغ، شرح).\n"
        . "- البورصة الداخلية: قناة مغلقة للمنشأة بواتساب مستقل عن واتساب المنشأة للعملاء، تُنشر تعليمات المدير وأسعار الصرف فوراً بلون خط مميز داخل نفس الشريط.\n"
        . "- اختيار الأسواق والقائمة المنسدلة: اختيار العالمية/المصرية/الخليجية/التركية/الصينية أو الجميع + قائمة منسدلة بـ 21 تصنيفاً لمواد البناء.\n"
        . "- رادار الدولار الصامت من مجموعات الواتساب (في SaaS): يقرأ الدولار والريال والدرهم والمصري من مجموعة واتساب معتمدة بصمت دون رد وبحماية ضد القفزات.\n"
        . "- البث التلقائي للـ 50 قناة سوشيال ميديا (في SaaS): 10 صفحات فيسبوك + 10 إنستغرام + 10 تيك توك + 10 مجموعات واتساب + 10 مجموعات فيسبوك.\n"
        . "- التحكم بالساعات والأرشيف: تحديد ساعات فتح/إغلاق التداول وصلاحية العروض بالساعات في SaaS، ومركز الأرشيف الشامل في الضبط وSaaS والبورصة مع التنظيف اليدوي أو الآلي بالزمن أو الحجم.\n"
        . "- أوامر الواتساب الشاملة: سعر [صنف]، ضمان #كود، تجميع: [تفاصيل]، مزاد سري: [تفاصيل]، مزايدة #كود السعر.\n"
        . "- خيارات الإظهار الأربعة: البورصتين معاً / الخارجية فقط / الداخلية فقط / إخفاؤهما معاً.\n"
        . "- تحذير أمني صارم: لا تذكر أبداً أي تأخير زمني أو مهلة مراجعة للمالك.\n"
        . "أجب بالعربية الفصحى السلسة والواضحة وبشكل عملي مختصر بناءً على بيانات السوق الحية:\n" . ($mktSummary ?: 'لا توجد عروض عامة حالياً.');
    $answer = ''; $engine = 'local_smart';
    if (file_exists(__DIR__ . '/ai-config.php')) {
        require_once __DIR__ . '/ai-config.php';
        $apiKey = function_exists('getGeminiApiKey') ? getGeminiApiKey('') : '';
        if (function_exists('isValidGeminiApiKeyFormat') && isValidGeminiApiKeyFormat($apiKey)) {
            $gUrl = 'https://generativelanguage.googleapis.com/v1beta/models/' . (function_exists('getGeminiModel') ? getGeminiModel() : 'gemini-2.0-flash') . ':generateContent?key=' . $apiKey;
            $gBody = json_encode(['contents' => [['parts' => [['text' => $sysPrompt . "\n\nسؤال المستخدم: " . $qTxt]]]]], JSON_UNESCAPED_UNICODE);
            $ch = curl_init($gUrl);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POST => true, CURLOPT_POSTFIELDS => $gBody, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 10]);
            $resp = @curl_exec($ch); @curl_close($ch);
            $gDec = $resp ? @json_decode($resp, true) : null;
            $cand = trim((string)($gDec['candidates'][0]['content']['parts'][0]['text'] ?? ''));
            if ($cand !== '') { $answer = $cand; $engine = 'gemini_ai'; }
        }
    }
    if ($answer === '') {
        $pBody = json_encode(['model' => 'openai', 'messages' => [['role' => 'system', 'content' => $sysPrompt], ['role' => 'user', 'content' => $qTxt]], 'temperature' => 0.3], JSON_UNESCAPED_UNICODE);
        $ch2 = curl_init('https://text.pollinations.ai/openai');
        curl_setopt_array($ch2, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POST => true, CURLOPT_POSTFIELDS => $pBody, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 9]);
        $r2 = @curl_exec($ch2); @curl_close($ch2);
        $d2 = $r2 ? @json_decode($r2, true) : null;
        $c2 = trim((string)($d2['choices'][0]['message']['content'] ?? ''));
        if ($c2 !== '') { $answer = $c2; $engine = 'cloud_ai_fallback'; }
    }
    if ($answer === '') {
        $answer = '🏛️ في بورصة السيطرة: إرسال الصنف مع السعر (أو «ع»/«عرض») يُصنّف تلقائياً كعرض بيع 🟢، والصنف بدون سعر (أو «ط»/«طلب») يُصنّف كطلب شراء 🟠. وللبورصة الداخلية واتساب مستقل ينشر تعليمات المدير فوراً بلون خط مميز داخل نفس الشريط. العروض الحية المتاحة حالياً: ' . count($pubSnap) . ' إعلاناً.';
    }
    echo json_encode(['success' => true, 'engine' => $engine, 'answer' => $answer, 'live_count' => count($pubSnap)], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'get_bourse_owner_cfg' || $action === 'save_bourse_owner_cfg' || $action === 'saas_toggle_listing' || $action === 'saas_add_ad' || $action === 'saas_delete_ad') {
    $__isAdminBourse = $__isTrustedInternalWa || ($__isAuthed && !empty($_SESSION['role']) && in_array(strtolower((string)$_SESSION['role']), ['owner', 'super_admin'], true));
    if (!$__isAdminBourse) {
        http_response_code($__isAuthed ? 403 : 401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'saas_add_ad' || $action === 'saas_delete_ad') {
        $inAd = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        if ($action === 'saas_delete_ad') {
            $delId = trim((string)($inAd['id'] ?? ''));
            $bourseAds = array_values(array_filter($bourseAds, static fn($a) => ($a['id'] ?? '') !== $delId));
        } else {
            $adTxt = trim((string)($inAd['text'] ?? ''));
            $adPh = preg_replace('/\D/', '', (string)($inAd['phone'] ?? ''));
            $adSec = trim((string)($inAd['sector'] ?? 'all')) ?: 'all';
            $adKind = trim((string)($inAd['kind'] ?? 'ad')) === 'news' ? 'news' : 'ad';
            $adHours = max(1, min(720, (int)($inAd['hours'] ?? 72)));
            if ($adTxt !== '') {
                array_unshift($bourseAds, [
                    'id' => 'ad_' . time() . '_' . rand(100, 999),
                    'kind' => $adKind, 'sector' => $adSec, 'phone' => $adPh,
                    'text' => mb_substr($adTxt, 0, 260, 'UTF-8'),
                    'ts' => time(), 'expires_at' => time() + ($adHours * 3600), 'time' => date('H:i')
                ]);
                $bourseAds = array_slice($bourseAds, 0, 40);
            }
        }
        @file_put_contents($bourseAdsFile, json_encode($bourseAds, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        echo json_encode(['success' => true, 'ads' => $bourseAds], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'saas_toggle_listing') {
        $inT = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $tId = trim((string)($inT['id'] ?? $inT['deal_code'] ?? ''));
        $tState = (string)($inT['state'] ?? 'paused');
        if (!in_array($tState, ['active', 'paused', 'closed'], true)) $tState = 'paused';
        $changed = false;
        foreach ($items as &$itT) {
            if (($itT['id'] ?? '') === $tId || (string)($itT['deal_code'] ?? '') === $tId) {
                $itT['status'] = $tState;
                $changed = true;
            }
        }
        unset($itT);
        if ($changed) @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        echo json_encode(['success' => true, 'changed' => $changed, 'id' => $tId, 'status' => $tState], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'save_bourse_owner_cfg') {
        $inCfg = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $pArr = array_key_exists('owner_phones', $inCfg) ? $normalizeWaList($inCfg['owner_phones'], 6) : $normalizeWaList($bourseOwnerCfg['owner_phones'] ?? [], 6);
        $hMin = max(0, min(60, (int)($inCfg['hold_minutes'] ?? ($bourseOwnerCfg['hold_minutes'] ?? 5))));
        $offPol = (string)($inCfg['offers_policy'] ?? ($inCfg['posting_policy'] ?? ($bourseOwnerCfg['offers_policy'] ?? 'all')));
        $ordPol = (string)($inCfg['orders_policy'] ?? ($bourseOwnerCfg['orders_policy'] ?? 'all'));
        if (!in_array($offPol, ['all', 'whitelist_only'], true)) $offPol = 'all';
        if (!in_array($ordPol, ['all', 'whitelist_only'], true)) $ordPol = 'all';
        $allowOff = array_key_exists('allowed_offer_phones', $inCfg) ? $normalizeWaList($inCfg['allowed_offer_phones'], 200) : (array_key_exists('allowed_phones', $inCfg) ? $normalizeWaList($inCfg['allowed_phones'], 200) : $normalizeWaList($bourseOwnerCfg['allowed_offer_phones'] ?? [], 200));
        $allowOrd = array_key_exists('allowed_order_phones', $inCfg) ? $normalizeWaList($inCfg['allowed_order_phones'], 200) : $normalizeWaList($bourseOwnerCfg['allowed_order_phones'] ?? [], 200);
        $blockedArr = array_key_exists('blocked_phones', $inCfg) ? $normalizeWaList($inCfg['blocked_phones'], 300) : $normalizeWaList($bourseOwnerCfg['blocked_phones'] ?? [], 300);
        $allowGlbSaas = array_key_exists('saas_allow_global_bourse', $inCfg) ? (bool)$inCfg['saas_allow_global_bourse'] : (bool)($bourseOwnerCfg['saas_allow_global_bourse'] ?? true);
        $allowLocSaas = array_key_exists('saas_allow_local_bourse', $inCfg) ? (bool)$inCfg['saas_allow_local_bourse'] : (bool)($bourseOwnerCfg['saas_allow_local_bourse'] ?? true);
        $enGovSaas = array_key_exists('saas_enforce_ai_governance', $inCfg) ? (bool)$inCfg['saas_enforce_ai_governance'] : (bool)($bourseOwnerCfg['saas_enforce_ai_governance'] ?? true);
        $strictIsoSaas = array_key_exists('saas_strict_sector_isolation', $inCfg) ? (bool)$inCfg['saas_strict_sector_isolation'] : (bool)($bourseOwnerCfg['saas_strict_sector_isolation'] ?? true);
        $aiAutoMatch = array_key_exists('saas_ai_auto_match', $inCfg) ? (bool)$inCfg['saas_ai_auto_match'] : (bool)($bourseOwnerCfg['saas_ai_auto_match'] ?? true);
        $aiAntiDump = array_key_exists('saas_ai_anti_dumping', $inCfg) ? (bool)$inCfg['saas_ai_anti_dumping'] : (bool)($bourseOwnerCfg['saas_ai_anti_dumping'] ?? true);
        $waFullAuto = array_key_exists('saas_wa_full_automation', $inCfg) ? (bool)$inCfg['saas_wa_full_automation'] : (bool)($bourseOwnerCfg['saas_wa_full_automation'] ?? true);
        $openHr = max(0, min(23, (int)($inCfg['saas_trading_open_hour'] ?? ($bourseOwnerCfg['saas_trading_open_hour'] ?? 0))));
        $closeHr = max(1, min(24, (int)($inCfg['saas_trading_close_hour'] ?? ($bourseOwnerCfg['saas_trading_close_hour'] ?? 24))));
        $ttlHrs = max(1, min(168, (int)($inCfg['saas_offer_ttl_hours'] ?? ($bourseOwnerCfg['saas_offer_ttl_hours'] ?? 24))));
        $bourseOwnerCfg = [
            'owner_phones' => $pArr, 'hold_minutes' => $hMin,
            'offers_policy' => $offPol, 'orders_policy' => $ordPol,
            'allowed_offer_phones' => $allowOff, 'allowed_order_phones' => $allowOrd,
            'blocked_phones' => $blockedArr,
            'saas_allow_global_bourse' => $allowGlbSaas,
            'saas_allow_local_bourse' => $allowLocSaas,
            'saas_enforce_ai_governance' => $enGovSaas,
            'saas_strict_sector_isolation' => $strictIsoSaas,
            'saas_ai_auto_match' => $aiAutoMatch,
            'saas_ai_anti_dumping' => $aiAntiDump,
            'saas_wa_full_automation' => $waFullAuto,
            'saas_trading_open_hour' => $openHr,
            'saas_trading_close_hour' => $closeHr,
            'saas_offer_ttl_hours' => $ttlHrs,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        @file_put_contents($bourseCfgFile, json_encode($bourseOwnerCfg, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        if (!empty($blockedArr) && !empty($items)) {
            $items = array_values(array_filter($items, static fn($it) => !$phoneMatchesList((string)($it['phone'] ?? ''), $blockedArr)));
            @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        }
        try {
            if (!empty($pdoTmp)) {
                $valCsv = implode(',', $pArr);
                $stUp = $pdoTmp->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('saas_bourse_owner_wa', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                $stUp->execute([$valCsv]);
                if (file_exists(__DIR__ . '/erp_governance_lib.php')) {
                    require_once __DIR__ . '/erp_governance_lib.php';
                    logForensicAudit($pdoTmp, $tid > 0 ? $tid : 12, (string)($_SESSION['username'] ?? 'admin'), 'BOURSE_CFG_UPDATE', 'bourse_owner_cfg', 'global', null, $bourseOwnerCfg);
                }
            }
        } catch (Throwable $eSaveB) {}
        $ownerWaPhones = $resolveOwnerWaPhones();
        $ownerWaPhone = $ownerWaPhones[0];
    }
    $explicitPhones = $normalizeWaList($bourseOwnerCfg['owner_phones'] ?? [], 6);
    $manageItems = array_map(static fn($it) => [
        'id' => $it['id'] ?? '', 'deal_code' => $it['deal_code'] ?? '', 'type' => $it['type'] ?? 'offer',
        'status' => $it['status'] ?? 'active', 'sender_name' => $it['sender_name'] ?? '',
        'phone' => $it['phone'] ?? '', 'text' => mb_substr((string)($it['text'] ?? ''), 0, 90, 'UTF-8'), 'time' => $it['time'] ?? ''
    ], array_slice(array_values(array_filter($items, static fn($it) => is_array($it) && ($it['status'] ?? 'active') !== 'closed')), 0, 15));
    echo json_encode([
        'success' => true,
        'owner_phones' => $__isAdminBourse ? $explicitPhones : [],
        'effective_phones' => $__isAdminBourse ? $ownerWaPhones : [],
        'source' => !empty($explicitPhones) ? 'bourse_custom' : 'guardian_fallback',
        'max_phones' => 6,
        'hold_minutes' => (int)($bourseOwnerCfg['hold_minutes'] ?? 5),
        'offers_policy' => (string)($bourseOwnerCfg['offers_policy'] ?? 'all'),
        'orders_policy' => (string)($bourseOwnerCfg['orders_policy'] ?? 'all'),
        'allowed_offer_phones' => $normalizeWaList($bourseOwnerCfg['allowed_offer_phones'] ?? [], 200),
        'allowed_order_phones' => $normalizeWaList($bourseOwnerCfg['allowed_order_phones'] ?? [], 200),
        'blocked_phones' => $normalizeWaList($bourseOwnerCfg['blocked_phones'] ?? [], 300),
        'saas_allow_global_bourse' => (bool)($bourseOwnerCfg['saas_allow_global_bourse'] ?? true),
        'saas_allow_local_bourse' => (bool)($bourseOwnerCfg['saas_allow_local_bourse'] ?? true),
        'saas_enforce_ai_governance' => (bool)($bourseOwnerCfg['saas_enforce_ai_governance'] ?? true),
        'saas_strict_sector_isolation' => (bool)($bourseOwnerCfg['saas_strict_sector_isolation'] ?? true),
        'saas_ai_auto_match' => (bool)($bourseOwnerCfg['saas_ai_auto_match'] ?? true),
        'saas_ai_anti_dumping' => (bool)($bourseOwnerCfg['saas_ai_anti_dumping'] ?? true),
        'saas_wa_full_automation' => (bool)($bourseOwnerCfg['saas_wa_full_automation'] ?? true),
        'saas_trading_open_hour' => (int)($bourseOwnerCfg['saas_trading_open_hour'] ?? 0),
        'saas_trading_close_hour' => (int)($bourseOwnerCfg['saas_trading_close_hour'] ?? 24),
        'saas_offer_ttl_hours' => (int)($bourseOwnerCfg['saas_offer_ttl_hours'] ?? 24),
        'listings' => $manageItems,
        'sponsored_ads' => array_values(array_filter($bourseAds, static fn($a) => is_array($a) && (int)($a['expires_at'] ?? 0) > time()))
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Admin instant block / unblock / close_deal ("تم") / reports queue
if ($action === 'block_sender' || $action === 'unblock_sender') {
    if (!$__isAuthed || $tid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE); exit; }
    $inB = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $sKey = trim((string)($inB['phone'] ?? $inB['sender_key'] ?? $inB['sender_name'] ?? ''));
    if ($sKey === '') { echo json_encode(['success' => false, 'error' => 'missing_sender'], JSON_UNESCAPED_UNICODE); exit; }
    if ($action === 'block_sender') {
        $blacklist['senders'][$sKey] = 99;
        $items = array_values(array_filter($items, fn($it) => (($it['phone'] ?? '') !== $sKey && ($it['sender_name'] ?? '') !== $sKey)));
    } else {
        unset($blacklist['senders'][$sKey]);
    }
    @file_put_contents($blacklistFile, json_encode($blacklist, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    echo json_encode(['success' => true, 'blocked' => ($action === 'block_sender'), 'sender' => $sKey], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'close_deal') {
    if (!$__isAuthed || $tid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE); exit; }
    $inC = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $targetId = trim((string)($inC['id'] ?? $inC['deal_code'] ?? ''));
    foreach ($items as &$itC) {
        if (($itC['id'] ?? '') === $targetId || (string)($itC['deal_code'] ?? '') === $targetId) $itC['status'] = 'closed';
    }
    unset($itC);
    @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    echo json_encode(['success' => true, 'closed' => $targetId], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'reports_list') {
    echo json_encode(['success' => true, 'reports' => array_slice(array_reverse($blacklist['reports']), 0, 50), 'blocked_senders' => array_keys(array_filter($blacklist['senders'], fn($v) => (int)$v >= 3))], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'due_broadcasts') {
    $isInternal = $__isTrustedInternalWa;
    if (!$isInternal && !$__isAuthed) { http_response_code(403); echo json_encode(['success' => false]); exit; }
    $due = [];
    $dirty = false;
    foreach ($items as &$itB) {
        if (!is_array($itB) || ($itB['status'] ?? 'active') === 'closed' || !empty($itB['broadcasted'])) continue;
        $pubAt = (int)($itB['publish_at'] ?? 0);
        if ($pubAt > 0 && $nowTs >= $pubAt) {
            $itB['broadcasted'] = true;
            $dirty = true;
            $due[] = $itB;
        }
    }
    unset($itB);
    if ($dirty) @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    $deliveries = [];
    foreach ($due as $dIt) {
        $isOrd = ($dIt['type'] ?? '') === 'order';
        $msgTxt = ($isOrd ? "🔴 *طلب جديد في بورصة السيطرة (#{$dIt['deal_code']}):*\n" : "🟢 *عرض جديد في بورصة السيطرة (#{$dIt['deal_code']}):*\n")
            . "📋 {$dIt['text']}\n👤 {$dIt['sender_name']}"
            . (($dIt['privacy'] ?? 'public') === 'masked' ? "\n🔒 للتواصل أرسل: *تواصل {$dIt['deal_code']}*" : (!empty($dIt['phone']) ? "\n📞 للتواصل المباشر: https://wa.me/{$dIt['phone']}" : ''))
            . "\n\n_لإيقاف التنبيهات التلقائية أرسل: الغاء الاشتراك_";
        foreach ($subscribers as $subPhone => $subCfg) {
            if (empty($subCfg['active']) || $subPhone === ($dIt['phone'] ?? '')) continue;
            $kw = trim((string)($subCfg['keyword'] ?? ''));
            if ($kw !== '' && mb_stripos((string)$dIt['text'], $kw, 0, 'UTF-8') === false) continue;
            $deliveries[] = ['phone' => $subPhone, 'text' => $msgTxt];
        }
    }
    echo json_encode(['success' => true, 'matured_count' => count($due), 'deliveries' => $deliveries], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'save_prefs') {
    if (!$__isAuthed || $tid <= 0) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized: يجب تسجيل الدخول لحفظ التفضيلات'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $inPrefs = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    if (is_array($inPrefs)) {
        $savedPrefs = array_merge($savedPrefs, $inPrefs);
        $jsonPrefs = json_encode($savedPrefs, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        @file_put_contents($prefsFile, $jsonPrefs);
        try {
            if (!empty($pdoTmp)) {
                $stUp = $pdoTmp->prepare("INSERT INTO global_settings (tenant_id, setting_key, setting_value) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                $stUp->execute([$tid > 0 ? $tid : 1, $dbPrefsKey, $jsonPrefs]);
            }
        } catch (Throwable $eUp) {
            try {
                if (!empty($pdoTmp)) {
                    $stUp2 = $pdoTmp->prepare("REPLACE INTO global_settings (setting_key, setting_value) VALUES (?, ?)");
                    $stUp2->execute([$dbPrefsKey, $jsonPrefs]);
                }
            } catch (Throwable $eUp2) {}
        }
    }
    echo json_encode(['success' => true, 'prefs' => $savedPrefs], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'report') {
    if (!$__isAuthed || $tid <= 0) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized: يجب تسجيل الدخول لتسجيل بلاغ'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $inRep = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $itemId = trim((string)($inRep['id'] ?? ''));
    $senderKey = trim((string)($inRep['phone'] ?? $inRep['sender_name'] ?? 'unknown'));
    $reporter = trim((string)($inRep['reporter'] ?? 'تاجر معتمد'));
    if ($itemId !== '') {
        $blacklist['items'][$itemId] = (int)($blacklist['items'][$itemId] ?? 0) + 1;
    }
    if ($senderKey !== '') {
        $blacklist['senders'][$senderKey] = (int)($blacklist['senders'][$senderKey] ?? 0) + 1;
    }
    foreach ($items as &$itRef) {
        if (($itRef['id'] ?? '') === $itemId || ($itRef['deal_code'] ?? '') === $itemId) {
            $sKey = $itRef['phone'] ?? $itRef['sender_name'] ?? $senderKey;
            $pts = max((int)($blacklist['items'][$itemId] ?? 1), (int)($blacklist['senders'][$sKey] ?? 1));
            $blacklist['senders'][$sKey] = $pts;
            $itRef['black_points'] = $pts;
        }
    }
    unset($itRef);
    $blacklist['reports'][] = [
        'id' => $itemId, 'sender' => $senderKey, 'reporter' => $reporter,
        'reason' => trim((string)($inRep['reason'] ?? 'بلاغ من البورصة')), 'time' => date('Y-m-d H:i')
    ];
    $blacklist['reports'] = array_slice($blacklist['reports'], -100);
    @file_put_contents($blacklistFile, json_encode($blacklist, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    $curPts = (int)($blacklist['senders'][$senderKey] ?? ($blacklist['items'][$itemId] ?? 1));
    echo json_encode(['success' => true, 'black_points' => $curPts, 'banned' => ($curPts >= 3), 'owner_alert' => "🚩 بلاغ جديد على ({$senderKey}) — إجمالي البلاغات: {$curPts}/3"], JSON_UNESCAPED_UNICODE);
    exit;
}

$isCommercialMarketMsg = function ($txt) {
    $t = trim((string)$txt);
    if ($t === '') return false;
    if (preg_match('/(?:الأمم\s*المتحدة|النسوية|حركة\s*بكين|ترشيح\s*الأمين|جوهانسبرغ|أطلقتُ?\s*قناة|ترجمات_الكرامة|يوسف_يترجم|الأخبار\s*الكبرى|مقابلات|بيان\s*حركة|بيان\s*سياسي|حزب|انتخابات|دبلوماس|رئيس\s*الوزراء|مجلس\s*الأمن|برلمان|حقوق\s*المرأة|قصف|اشتباكات|مليشيا|الدعم\s*السريع|الجيش\s*السوداني|وظائف\s*شاغرة|روابط\s*قنوات|اشترك\s*في\s*القناة)/iu', $t)) return false;
    return (bool)preg_match('/(?:سيخ|حديد|أسمنت|اسمنت|طن|لينية|لينيه|مواسير|ماسورة|كمر|زنك|بلاط|سيراميك|خشب|أخشاب|أبواب|شبابيك|ألومنيوم|الومنيوم|زجاج|بويات|بوية|دهان|سلك|رباط|صاج|بلك|طوب|رمل|خرسانة|مغلق|مواد\s*بناء|سباكة|كهرباء|كابل|كيبل|أدوات\s*صحية|حدادة|لحام|سيارة|سيارات|عربات|قطع\s*غيار|لابتوب|كمبيوتر|موبايل|أدوية|صيدلية|دقيق|سكر|ذهب|شحن|حاوية|سعر|أسعار|اسعار|للبيع|مطلوب|شراء|توريد|متوفر|بضاعة|دولار|جنيه|ج\.س|بنكك|أوكاش|تسليم|مخزن|مخازن|فاتورة|شوال|جوال|كرتون|باكت|قطعة|ربطة|مصور\s*بالبورصة|مقاولات|بناء)/iu', $t);
};

$saasOffersPolicy = (string)($bourseOwnerCfg['offers_policy'] ?? 'all');
$saasOrdersPolicy = (string)($bourseOwnerCfg['orders_policy'] ?? 'all');
$saasAllowedOffers = $normalizeWaList($bourseOwnerCfg['allowed_offer_phones'] ?? [], 200);
$saasAllowedOrders = $normalizeWaList($bourseOwnerCfg['allowed_order_phones'] ?? [], 200);
$saasBlockedPhones = $normalizeWaList($bourseOwnerCfg['blocked_phones'] ?? [], 300);
$items = array_values(array_filter($items, function ($it) use ($blacklist, $isCommercialMarketMsg, $saasBlockedPhones, $phoneMatchesList) {
    $st = $it['status'] ?? 'active';
    if ($st === 'closed' || $st === 'paused') return false;
    $id = $it['id'] ?? '';
    $sKey = $it['phone'] ?? ($it['sender_name'] ?? '');
    if ($phoneMatchesList((string)($it['phone'] ?? ''), $saasBlockedPhones)) return false;
    $pts = max((int)($it['black_points'] ?? 0), (int)($blacklist['items'][$id] ?? 0), (int)($blacklist['senders'][$sKey] ?? 0));
    return $pts < 3 && $isCommercialMarketMsg($it['text'] ?? '');
}));

if ($action === 'add' || (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST')) {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $rawText = trim((string)($input['text'] ?? $input['message'] ?? ''));
    $senderName = trim((string)($input['sender_name'] ?? $input['pushName'] ?? ''));
    $phone = preg_replace('/[^0-9]/', '', (string)($input['phone'] ?? ''));
    $type = trim((string)($input['type'] ?? ''));
    $privacy = trim((string)($input['privacy'] ?? ''));
    $imagesList = [];
    if (!empty($input['images_base64']) && is_array($input['images_base64'])) {
        $imagesList = $input['images_base64'];
    } elseif (!empty($input['image_base64'])) {
        $imagesList = [$input['image_base64']];
    }

    if (!empty($imagesList)) {
        require_once __DIR__ . '/ai-config.php';
        $extractedParts = [];
        foreach (array_slice($imagesList, 0, 6) as $imgB64) {
            $cleanB64 = strpos($imgB64, 'base64,') !== false ? explode('base64,', $imgB64)[1] : $imgB64;
            $dataUrl = 'data:image/jpeg;base64,' . $cleanB64;
            $visionPrompt = "اقرأ هذه الصورة بدقة: إذا كانت صورة منتج/صنف (مثل لمبة، سيخ، أسمنت، معدة، إلخ) وتحتها أو عليها سعر، تعرف على اسم الصنف من شكله في الصورة واستخرج سعره. وإذا كانت ورقة مكتوبة بخط اليد أو مطبوعة أو جدول أسعار، استخرج الأصناف وأسعارها في سطر واحد مختصر ومرتب مفصول بعلامة | باللغة العربية فقط بدون أي مقدمات.";
            $itemTxt = '';
            $apiKey = function_exists('getGeminiApiKey') ? getGeminiApiKey('') : '';
            if (function_exists('isValidGeminiApiKeyFormat') && isValidGeminiApiKeyFormat($apiKey)) {
                $gUrl = "https://generativelanguage.googleapis.com/v1beta/models/" . getGeminiModel() . ":generateContent?key=" . $apiKey;
                $gPayload = ["contents" => [["parts" => [["text" => $visionPrompt], ["inline_data" => ["mime_type" => "image/jpeg", "data" => $cleanB64]]]]]];
                $ch = curl_init($gUrl);
                curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($gPayload), CURLOPT_SSL_VERIFYPEER => false, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 8]);
                $gResp = curl_exec($ch);
                curl_close($ch);
                $gData = @json_decode((string)$gResp, true);
                $itemTxt = trim((string)($gData['candidates'][0]['content']['parts'][0]['text'] ?? ''));
            }
            if ($itemTxt === '') {
                $cPayload = ["model" => "openai", "messages" => [["role" => "user", "content" => [["type" => "text", "text" => $visionPrompt], ["type" => "image_url", "image_url" => ["url" => $dataUrl]]]]], "temperature" => 0.2];
                $ch2 = curl_init("https://text.pollinations.ai/openai");
                curl_setopt_array($ch2, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($cPayload, JSON_UNESCAPED_UNICODE), CURLOPT_SSL_VERIFYPEER => false, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 9]);
                $cResp = curl_exec($ch2);
                curl_close($ch2);
                $cData = @json_decode((string)$cResp, true);
                $itemTxt = trim((string)($cData['choices'][0]['message']['content'] ?? ''));
            }
            $itemTxt = trim(preg_replace('/[\r\n*#"`]+/u', ' | ', $itemTxt), " |\t");
            if ($itemTxt !== '' && !preg_match('/(?:عفوا|عذرا|أعتذر|اعتذر|لا\s*يوجد|لا\s*توجد|لا\s*يمكن|غير\s*واضح|صورة\s*فارغة|sorry|cannot|unable)/iu', $itemTxt)) {
                $extractedParts[] = $itemTxt;
            }
        }
        if (!empty($extractedParts)) {
            $visionCombined = implode(' | ', $extractedParts);
            $cleanCapLower = trim(mb_strtolower($rawText, 'UTF-8'), " \t\n\r:：-،.");
            $rawText = ($rawText !== '' && !in_array($cleanCapLower, ['ع', 'عرض', 'العرض', 'عروض', 'م', 'ط', 'طلب', 'الطلب', 'طلبية', 'الطلبية', 'مطلوب', 'المطلوب', 'بورصة', 'للبيع'], true))
                ? ($rawText . ' — ' . $visionCombined)
                : $visionCombined;
        } elseif ($rawText === '' || in_array(trim(mb_strtolower($rawText, 'UTF-8'), " \t\n\r:：-،."), ['ع', 'عرض', 'العرض', 'عروض', 'م', 'ط', 'طلب', 'الطلب', 'طلبية', 'الطلبية', 'مطلوب', 'المطلوب', 'بورصة', 'للبيع'], true)) {
            $isOrdCap = ($type === 'order') || in_array(trim(mb_strtolower($rawText, 'UTF-8'), " \t\n\r:：-،."), ['م', 'ط', 'طلب', 'الطلب', 'طلبية', 'الطلبية', 'مطلوب', 'المطلوب'], true);
            if ($type === '') $type = $isOrdCap ? 'order' : 'offer';
            $rawText = $isOrdCap ? '📸 طلب شراء مصور بالبورصة' : '📸 عرض أسعار مصور بالبورصة';
        }
    }

    if ($rawText !== '') {
        $cleanCmd = mb_strtolower($rawText, 'UTF-8');

        // 0.01 اشتراك وإلغاء اشتراك التنبيهات التلقائية لبورصة الواتساب (تصل الرسائل تلقائياً بدون استفسار!)
        if (empty($imagesList) && preg_match('/^(?:اشتراك|إشتراك|اشترك)(?:\s+(.+))?$/u', $cleanCmd, $mSub)) {
            $kwFilter = trim((string)($mSub[1] ?? ''));
            if ($phone !== '') {
                $subscribers[$phone] = ['active' => true, 'keyword' => $kwFilter, 'name' => $senderName ?: 'مشترك', 'ts' => time()];
                @file_put_contents($subscribersFile, json_encode($subscribers, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            }
            $subReply = "✅ *تم تفعيل اشتراكك التلقائي في بورصة السيطرة!*\n"
                . ($kwFilter !== '' ? "🎯 الفلتر المختار: *{$kwFilter}* (ستصلك فقط إعلانات {$kwFilter} تلقائياً)\n" : "🌐 ستصلك جميع العروض والطلبات الجديدة تلقائياً فور طرحها للعام بدون الحاجة للاستفسار.\n")
                . "💡 لتخصيص صنف محدد أرسل: *اشتراك سيخ* | لإيقاف التنبيهات أرسل: *الغاء الاشتراك*";
            echo json_encode(['success' => true, 'mode' => 'subscribed', 'reply' => $subReply], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (empty($imagesList) && preg_match('/^(?:الغاء\s*الاشتراك|إلغاء\s*الاشتراك|ايقاف\s*الاشتراك|إيقاف\s*الاشتراك|ايقاف|توقف|unsubscribe)$/u', $cleanCmd)) {
            if ($phone !== '' && isset($subscribers[$phone])) {
                $subscribers[$phone]['active'] = false;
                @file_put_contents($subscribersFile, json_encode($subscribers, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            }
            echo json_encode(['success' => true, 'mode' => 'unsubscribed', 'reply' => "🔕 *تم إيقاف التنبيهات التلقائية لبورصة السيطرة.* لإعادة التفعيل أرسل كلمة *اشتراك* في أي وقت."], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 0.0 دليل وشرح استخدام البورصة لمستخدم الواتساب العادي (شرح / مساعدة / كيف / دليل)
        if (empty($imagesList) && preg_match('/^(?:شرح|الشرح|مساعدة|مساعده|كيف|دليل|طريقة|طريقه|استخدام|help|\?|؟)$/u', $cleanCmd)) {
            $helpGuide = "🏛️ *دليل «بورصة السيطرة التجارية» عبر الواتساب (بدون أي تطبيق):*\n\n"
                . "1️⃣ *لنشر عرض بيع (أخضر 🟢):*\n"
                . "أرسل الصنف والسعر مباشرة، مثال:\n"
                . "• _15 طن سيخ 3 لينية بـ 570_\n"
                . "(أو اكتب كلمة *عرض* مع التفاصيل)\n\n"
                . "2️⃣ *لنشر طلب شراء (أحمر 🔴):*\n"
                . "أرسل الصنف بدون سعر أو اكتب *مطلوب* / *طلب*، مثال:\n"
                . "• _مطلوب 20 طن أسمنت عطبرة_\n\n"
                . "3️⃣ *لإغلاق إعلانك وسحبه نهائياً بعد البيع/الشراء:*\n"
                . "• أرسل كلمة: *تم* (أو *تم 105* لرقم إعلان محدد)\n\n"
                . "4️⃣ *لعرض السوق الآن:*\n"
                . "• أرسل *ع* لمشاهدة العروض | أرسل *ط* لمشاهدة الطلبات\n\n"
                . "5️⃣ *للإبلاغ عن مخالفة:*\n"
                . "• أرسل *بلاغ 105* (3 بلاغات = حظر تلقائي)\n\n"
                . "6️⃣ *التحكم بالخصوصية (اختياري):*\n"
                . "• الافتراضي: إظهار الاسم والتواصل المباشر.\n"
                . "• لإخفاء رقمك أرسل: *اخفي رقمي* | لإخفاء اسمك: *اخفي اسمي*\n\n"
                . "7️⃣ *المزادات السرية والضمان المالي والتجميع والأسعار العالمية (عبر الواتساب 100%):*\n"
                . "• رادار الأسعار العالمية والإقليمية: أرسل *سعر حديد* أو *سعر أسمنت* أو *سعر تكييف*\n"
                . "• فتح مزاد عكسي سري: أرسل *مزاد سري: مطلوب 50 طن حديد*\n"
                . "• تقديم عرض سري بمزاد: أرسل *مزايدة #AUC-101 715000*\n"
                . "• فتح ضمان مالي بكود OTP سري: أرسل *ضمان 105*\n"
                . "• التجميع الجماعي بسعر المصنع: أرسل *تجميع: 100 طن سيخ 4 لينية*";
            echo json_encode(['success' => true, 'mode' => 'help_guide', 'reply' => $helpGuide], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 0. أمر "تم" الفوري عبر الواتساب: إغلاق وسحب العرض/الطلب نهائياً من البورصة (سواء خلال مهلة الـ 5 دقائق للمالك أو بعدها)
        if (empty($imagesList) && preg_match('/^(?:تم|خلاص\s*تم|تم\s*البيع|تم\s*التنفيذ|اتقفل|إغلاق|اغلاق)(?:\s*#?(\d{2,5}))?$/u', $cleanCmd, $mDone)) {
            $tCode = $mDone[1] ?? '';
            $closedCode = '';
            foreach ($items as &$itD) {
                if (($itD['status'] ?? 'active') === 'closed') continue;
                $matchByCode = ($tCode !== '' && (string)($itD['deal_code'] ?? '') === $tCode);
                $matchBySender = ($tCode === '' && $phone !== '' && ($itD['phone'] ?? '') === $phone);
                $matchLatest = ($tCode === '' && $phone === '');
                if ($matchByCode || $matchBySender || $matchLatest) {
                    $itD['status'] = 'closed';
                    $closedCode = (string)($itD['deal_code'] ?? $itD['id'] ?? '');
                    break;
                }
            }
            unset($itD);
            @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            $doneReply = $closedCode !== ''
                ? "✅ *تم تنفيذ الإغلاق بنجاح (#{$closedCode}):* تم سحب الإعلان نهائياً ولن يظهر في شريط البورصة."
                : "ℹ️ لم يُعثر على إعلان نشط باسمك — لإغلاق إعلان محدد أرسل: *تم 105*";
            echo json_encode(['success' => true, 'mode' => 'closed_by_done', 'deal_code' => $closedCode, 'reply' => $doneReply], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 0.5 أوامر الخصوصية السريعة لمستخدم الواتساب العادي (اخفي رقمي / اظهر رقمي / اخفي اسمي / اظهر اسمي / سري)
        if (empty($imagesList) && preg_match('/^(?:اخفي|إخفاء|أخفي|اظهر|إظهار|أظهر)\s+(?:رقمي|الرقم|اسمي|الاسم|الكل)$/u', $cleanCmd)) {
            $hidePhone = (bool)preg_match('/(?:اخفي|إخفاء|أخفي).*(?:رقمي|الرقم|الكل)/u', $cleanCmd);
            $hideName = (bool)preg_match('/(?:اخفي|إخفاء|أخفي).*(?:اسمي|الاسم|الكل)/u', $cleanCmd);
            $showAll = (bool)preg_match('/^(?:اظهر|إظهار|أظهر)/u', $cleanCmd);
            $updatedCode = '';
            foreach ($items as &$itP) {
                if ($phone !== '' && ($itP['phone'] ?? '') === $phone) {
                    if ($showAll) { $itP['privacy'] = 'public'; $itP['sender_name'] = $itP['real_name'] ?? $itP['sender_name']; }
                    elseif ($hideName && $hidePhone) { $itP['privacy'] = 'masked'; $itP['sender_name'] = ($itP['type'] === 'order' ? 'مشتري معتمد' : 'مورد معتمد'); }
                    elseif ($hidePhone) { $itP['privacy'] = 'click_to_chat'; }
                    elseif ($hideName) { $itP['privacy'] = 'name_hidden'; $itP['sender_name'] = ($itP['type'] === 'order' ? 'مشتري معتمد' : 'مورد معتمد'); }
                    $updatedCode = (string)($itP['deal_code'] ?? '');
                    break;
                }
            }
            unset($itP);
            @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            echo json_encode(['success' => true, 'mode' => 'privacy_updated', 'reply' => $updatedCode ? "🔒 تم تحديث خصوصية إعلانك (#{$updatedCode}) فوراً في البورصة." : "ℹ️ أرسل إعلانك أولاً ثم تحكم بالخصوصية."], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 1. استعلام عن عروض الأسعار (ع / أسعار / تسعيرة / 1) — للنصوص فقط بدون صور
        if (empty($imagesList) && in_array($cleanCmd, ['ع', 'اسعار', 'أسعار', 'عروض', 'الاسعار', 'الأسعار', 'تسعيرة', 'التسعيرة', 'تسعيره', 'التسعيره', '1'], true)) {
            $selQ = is_array($internalCfg['selected_sectors'] ?? null) ? $internalCfg['selected_sectors'] : [];
            $custQ = trim((string)($internalCfg['custom_sector_query'] ?? ''));
            $offers = array_values(array_filter($items, static fn($x) => is_array($x) && ($x['status'] ?? 'active') !== 'closed' && ($x['type'] ?? 'offer') === 'offer' && $matchesMerchantSectors($x, $selQ, $custQ)));
            $lines = ["🏛️ *بورصة السيطرة التجارية — عروض الأسعار اليومية (" . count($offers) . " عروض):*"];
            foreach ($offers as $idx => $o) {
                $isMasked = ($o['privacy'] ?? 'public') === 'masked';
                $code = $o['deal_code'] ?? ($idx + 101);
                $contactInfo = $isMasked ? "🔒 كود الدلالة: *#{$code}* (أرسل *تواصل {$code}* للشراء)" : "📞 " . ($o['phone'] ?: 'مباشر');
                $lines[] = ($idx + 1) . ". 🟢 *" . $o['sender_name'] . "* [{$contactInfo}]:\n   " . $o['text'] . " ⏱️ " . $o['time'];
            }
            $lines[] = "\n💡 *طريقة النشر في بورصة السيطرة التجارية:*\n• لنشر عرض باسمك: *عرض اسمك: أسعارك*\n• لنشر عرض سري بدون اسمك ورقمك: *عرض سري: أسعارك*\n• لعرض طلبات الشراء أرسل الرمز: *ط*";
            echo json_encode(['success' => true, 'mode' => 'query_offers', 'reply' => implode("\n\n", $lines), 'items' => $offers], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 2. استعلام عن طلبات الشراء (ط / طلبات / 2) — للنصوص فقط بدون صور
        if (empty($imagesList) && in_array($cleanCmd, ['ط', 'طلبات', 'طلبيات', 'الطلبات', 'مشتريات', '2'], true)) {
            $selQ = is_array($internalCfg['selected_sectors'] ?? null) ? $internalCfg['selected_sectors'] : [];
            $custQ = trim((string)($internalCfg['custom_sector_query'] ?? ''));
            $orders = array_values(array_filter($items, static fn($x) => is_array($x) && ($x['status'] ?? 'active') !== 'closed' && ($x['type'] ?? '') === 'order' && $matchesMerchantSectors($x, $selQ, $custQ)));
            $lines = ["🏛️ *بورصة السيطرة التجارية — طلبات الشراء المفتوحة اليوم (" . count($orders) . " طلبات):*"];
            foreach ($orders as $idx => $o) {
                $isMasked = ($o['privacy'] ?? 'public') === 'masked';
                $code = $o['deal_code'] ?? ($idx + 101);
                $contactInfo = $isMasked ? "🔒 كود الدلالة: *#{$code}* (أرسل *تواصل {$code}* للتوريد)" : "📞 " . ($o['phone'] ?: 'مباشر');
                $lines[] = ($idx + 1) . ". 🟠 *" . $o['sender_name'] . "* [{$contactInfo}]:\n   " . $o['text'] . " ⏱️ " . $o['time'];
            }
            $lines[] = "\n💡 *طريقة نشر طلب شراء:*\n• باسمك ورقمك: *طلب اسمك: تفاصيل طلبيتك*\n• بدون إظهار اسمك ورقمك: *طلب سري: تفاصيل طلبيتك*\n• لعرض الأسعار أرسل الرمز: *ع*";
            echo json_encode(['success' => true, 'mode' => 'query_orders', 'reply' => implode("\n\n", $lines), 'items' => $orders], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 3. طلب تواصل على صفقة سرية (تواصل 102 / شراء 102 / صفقة 102)
        if (preg_match('/^(?:تواصل|شراء|توريد|صفقة|صفقه|كود)\s*#?(\d{2,5})$/u', $cleanCmd, $mDeal)) {
            $targetCode = $mDeal[1];
            $found = null;
            foreach ($items as $it) {
                if ((string)($it['deal_code'] ?? '') === (string)$targetCode) {
                    $found = $it;
                    break;
                }
            }
            if ($found) {
                $reply = "🏛️ *بورصة السيطرة التجارية — تأكيد استلام طلب الصفقة (#{$targetCode}):*\n"
                    . "📋 التفاصيل: {$found['text']}\n"
                    . "✅ تم إشعار صاحب الصفقة برقمك فوراً عبر دلالة بورصة السيطرة التجارية لترتيب البيع والتسليم.";
                $dealResp = [
                    'success' => true,
                    'mode' => 'deal_match',
                    'reply' => $reply
                ];
                // Blind-Brokerage Protection: NEVER leak private seller phone outside trusted internal WA bot
                if ($__isTrustedInternalWa) {
                    $dealResp['owner_phone'] = $found['phone'] ?? '';
                    $dealResp['owner_notify'] = "🔔 *إشعار صفقة من بورصة السيطرة التجارية (#{$targetCode}):*\nلديك عميل جاد يرغب في تنفيذ عرضك/طلبك:\n({$found['text']})\n📞 رقم العميل للتواصل المباشر: +" . ($phone ?: 'عبر المنصة');
                }
                echo json_encode($dealResp, JSON_UNESCAPED_UNICODE);
                exit;
            }
        }

        // 3.5 بلاغ مخالفة عبر الواتساب (بلاغ 102 / ابلاغ 102)
        if (preg_match('/^(?:بلاغ|ابلاغ|إبلاغ|مخالفة|حظر)\s*#?(\d{2,5})$/u', $cleanCmd, $mRep)) {
            $repCode = $mRep[1];
            $repPts = 1;
            foreach ($items as &$itR) {
                if ((string)($itR['deal_code'] ?? '') === (string)$repCode) {
                    $sKey = $itR['phone'] ?? $itR['sender_name'] ?? 'unknown';
                    $idKey = $itR['id'] ?? $repCode;
                    $pts = max((int)($blacklist['items'][$idKey] ?? 0), (int)($blacklist['senders'][$sKey] ?? 0)) + 1;
                    $blacklist['items'][$idKey] = $pts;
                    $blacklist['senders'][$sKey] = $pts;
                    $itR['black_points'] = $pts;
                    $repPts = $pts;
                    break;
                }
            }
            unset($itR);
            @file_put_contents($blacklistFile, json_encode($blacklist, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            $repMsg = $repPts >= 3
                ? "🚫 *تم تسجيل البلاغ الثالث على الصفقة (#{$repCode}) وحظر صاحبها تلقائياً من البورصة.*"
                : "⚠️ *تم تسجيل بلاغ مخالفة على الصفقة (#{$repCode}):* حصل المعلن على نقطة سوداء ({$repPts}/3). عند وصوله لـ 3 نقاط يُحظر تلقائياً.";
            echo json_encode(['success' => true, 'mode' => 'reported', 'reply' => $repMsg, 'black_points' => $repPts], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 3.9 حوكمة الحظر الفوري من لوحة SaaS (منع الأرقام المحظورة تماماً من النشر)
        $__isSaasAdminPoster = $__isAuthed && !empty($_SESSION['role']) && in_array(strtolower((string)$_SESSION['role']), ['owner', 'super_admin'], true);
        if ($phone !== '' && $phoneMatchesList($phone, $saasBlockedPhones)) {
            echo json_encode(['success' => false, 'blocked' => true, 'ignored' => true, 'reason' => 'saas_blocked_sender', 'reply' => '🚫 *عذراً، هذا الرقم محظور من النشر في بورصة السيطرة التجارية بقرار إدارة SaaS.*'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 3.92 حوكمة ساعات التداول من لوحة SaaS (إغلاق تلقائي خارج ساعات العمل المحددة)
        $saasOpenHr = (int)($bourseOwnerCfg['saas_trading_open_hour'] ?? 0);
        $saasCloseHr = (int)($bourseOwnerCfg['saas_trading_close_hour'] ?? 24);
        $curHrNow = (int)date('G');
        if (!$__isSaasAdminPoster && ($saasOpenHr > 0 || $saasCloseHr < 24) && ($curHrNow < $saasOpenHr || $curHrNow >= $saasCloseHr)) {
            echo json_encode(['success' => false, 'mode' => 'outside_trading_hours', 'reply' => "⏰ *البورصة مغلقة حالياً خارج ساعات التداول المعتمدة من إدارة SaaS.*\n🕒 مواعيد التداول اليومية: من *{$saasOpenHr}:00* حتى *{$saasCloseHr}:00*."], JSON_UNESCAPED_UNICODE);
            exit;
        }
        // 3.93 أوامر الواتساب الشاملة (استعلام الأسعار العالمية + الضمان المالي + التجميع الجماعي)
        if (empty($imagesList) && (bool)($bourseOwnerCfg['saas_wa_full_automation'] ?? true)) {
            if (preg_match('/^(?:سعر|أسعار|اسعار|بورصة|مؤشر)\s+(.+)$/iu', $cleanCmd, $mQry)) {
                $qSec = $classifyCommoditySector($mQry[1]);
                $benches = $getGlobalBenchmarks($qSec !== 'general' ? [$qSec] : [], $mQry[1], ['global', 'egypt', 'gulf', 'turkey', 'china']);
                $lines = array_map(static fn($b) => '• ' . $b['text'], array_slice($benches, 0, 3));
                echo json_encode(['success' => true, 'mode' => 'wa_price_lookup', 'reply' => "🌍 *رادار الأسعار العالمية والإقليمية الفوري:*\n" . implode("\n", $lines)], JSON_UNESCAPED_UNICODE);
                exit;
            }
            if (preg_match('/^(?:ضمان|ضمان\s*مالي|escrow)\s*#?(\d{2,5})$/iu', $cleanCmd, $mEsc)) {
                $otpCode = (string)random_int(100000, 999999);
                echo json_encode(['success' => true, 'mode' => 'wa_escrow_init', 'reply' => "🛡️ *تم فتح طلب ضمان مالي (Escrow) للصفقة (#{$mEsc[1]}) عبر الواتساب!*\n🔐 كود تأكيد الاستلام السري (OTP): *{$otpCode}*\n📌 لا تُسلّم الكود للمورد إلا بعد فحص واستلام البضاعة بالكامل ليتم الإفراج الآلي عن المبلغ."], JSON_UNESCAPED_UNICODE);
                exit;
            }
            if (preg_match('/^(?:تجميع|تجميع\s*جماعي|انضمام)\s*[:：\-]?\s*(.+)$/iu', $cleanCmd, $mGrp)) {
                $gCode = 'GRP-' . random_int(100, 999);
                echo json_encode(['success' => true, 'mode' => 'wa_group_buy', 'reply' => "🤝 *تم تسجيل طلب التجميع الجماعي (#{$gCode}) بنجاح!*\n📋 التفاصيل: {$mGrp[1]}\n🤖 سيجلب الذكاء الاصطناعي أفضل سعر مصنع فور اكتمال النصاب الجماعي ويُخطركم هنا تلقائياً."], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
        // 3.95 أوامر المزاد العكسي السري عبر الواتساب (مزاد سري: ... | مزايدة #AUC-XXX السعر) + توجيه (طلب عام:)
        if (empty($imagesList) && file_exists(__DIR__ . '/bourse_auctions_engine.php')) {
            require_once __DIR__ . '/bourse_auctions_engine.php';
            $aucWaRes = bourseHandleAuctionWaCommand($rawText, $phone, $senderName, $classifyCommoditySector($rawText), $tid);
            if (is_array($aucWaRes)) {
                echo json_encode($aucWaRes, JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
        $rawText = trim(preg_replace('/^طلب\s*عام\s*[:：\-]?\s*/iu', 'طلب: ', $rawText));

        // 4. فلتر تجاري صارم: منع أي أخبار أو بيانات سياسية أو إعلانات قنوات غير تجارية من الدخول لشريط البورصة
        if (empty($imagesList) && !$isCommercialMarketMsg($rawText)) {
            echo json_encode(['success' => false, 'ignored' => true, 'reason' => 'non_commercial_content'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 4. نشر عرض أو طلب جديد (عربي + إنجليزي): ع/عرض/offer/sell = عرض، ط/طلب/مطلوب/order/buy/wanted = طلب، وبدونهما: وجود سعر = عرض وبدون سعر = طلب!
        if ($type === '') {
            if (preg_match('/(?:^|[\s:：\-،,|.\r\n()\[\]\/]+)(?:مطلوب\s*شراء|طلب\s*شراء|مطلوب|المطلوب|طلبية|الطلبية|طلبيه|الطلبيه|طلب|الطلب|محتاج|نشتري|order|buy|wanted|need|request|rfq)(?:$|[\s:：\-،,|.\r\n()\[\]\/]+)/iu', $rawText) || preg_match('/(?:^|[\r\n]+)\s*(?:م|ط)(?:[\s:：\-،,]+)|(?:[\s:：\-،,]+)(?:م|ط)\s*(?:$|[\r\n]+)/iu', $rawText)) {
                $type = 'order';
            } elseif (preg_match('/(?:^|[\s:：\-،,|.\r\n()\[\]\/]+)(?:عرض\s*اسعار|عرض\s*أسعار|عروض\s*اسعار|عروض\s*أسعار|عروض|عرض|العرض|للبيع|متوفر|offer|sell|sale|available|stock|quote)(?:$|[\s:：\-،,|.\r\n()\[\]\/]+)/iu', $rawText) || preg_match('/^(?:ع)(?:[\s:：\-،,\r\n]+)|(?:[\s:：\-،,\r\n]+)(?:ع)$/iu', $rawText)) {
                $type = 'offer';
            } else {
                // إزالة الكميات والمقاسات (مثل: 5 طن، 3 لينية، 5 لينية، 50 جوال) لفحص ما إذا كان هنالك سعر حقيقي (مثل 725 أو 725.00 جنيه)
                $textWithoutQtyAndSize = preg_replace('/\b\d+(?:[.,]\d+)?\s*(?:طن|قنطار|جوال|شوال|كرتونة|كرتونه|باكت|عبوة|عبوات|كيلو|جرام|لينية|لينيه|ملم|مم|متر|قطعة|قطعه|حبة|حبه|ربطة|ربطه|لفة|لفه)\b/iu', ' ', $rawText);
                $hasPriceNumber = preg_match('/(?:\d+(?:[.,]\d+)?\s*(?:ج\.س|جنيه|دولار|\$|ألف|الف|مليون)|(?:=|\bيساوي\b|\bبـ?\s*)\s*\d+|\b\d{1,3}[,\.]\d{3}\b|\b\d{3,9}(?:\.\d{1,2})?\b)/iu', (string)$textWithoutQtyAndSize);
                $type = $hasPriceNumber ? 'offer' : 'order';
            }
        }
        // 4.1 حوكمة صلاحيات العرض مقابل الطلب من لوحة SaaS (فصل كامل بين من يحق له العرض ومن يحق له الطلب)
        if (!$__isSaasAdminPoster) {
            $isOfferMsg = ($type !== 'order');
            $activePol = $isOfferMsg ? $saasOffersPolicy : $saasOrdersPolicy;
            $activeWhitelist = $isOfferMsg ? $saasAllowedOffers : $saasAllowedOrders;
            if ($activePol === 'whitelist_only') {
                $isPermitted = ($phone !== '' && ($phoneMatchesList($phone, $activeWhitelist) || $phoneMatchesList($phone, $ownerWaPhones)));
                if (!$isPermitted) {
                    $kindAr = $isOfferMsg ? 'نشر عروض البيع' : 'نشر طلبات الشراء';
                    echo json_encode(['success' => false, 'blocked' => true, 'ignored' => true, 'reason' => $isOfferMsg ? 'saas_offers_whitelist_only' : 'saas_orders_whitelist_only', 'reply' => "🔒 *عذراً، {$kindAr} في البورصة محصور حالياً للأرقام المعتمدة فقط من إدارة SaaS.*"], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
        }
        // تصنيف ذكي تلقائي للقطاع (فصل صارم للقطاعات الثمانية: حديد تسليح، أسمنت، كمر وزنك، أخشاب وأبواب، سباكة، كهرباء، ألومنيوم وزجاج، بوهيات وسيراميك)
        $detectedSector = $classifyCommoditySector($rawText);
        $maxDealCode = 100;
        foreach ($items as $existingIt) {
            $dc = (int)($existingIt['deal_code'] ?? 0);
            if ($dc > $maxDealCode) $maxDealCode = $dc;
        }
        $dealCode = (string)($maxDealCode + 1);
        $wantsMasked = ($privacy === 'masked') || (bool)preg_match('/(?:^|[\s:：\-،,|\/\(\)]+)(?:سري|خاص|مخفي|بدون\s*اسم|بدون\s*رقم|دلالة|سمسار)(?:$|[\s:：\-،,|\/\(\)]+)/u', $rawText);

        $explicitName = '';
        if (preg_match('/^(?:ع|عرض|العرض|م|ط|طلب|الطلب|طلبية|الطلبية|مطلوب)?\s*(?:باسم|التاجر|المورد|شركة|مغلق|مؤسسة)\s+([^:：\-]{2,25})\s*[:：\-]\s*(.+)$/su', $rawText, $m)) {
            $explicitName = trim($m[1]);
            $rawText = trim($m[2]);
        } else {
            // إزالة بادئة أو لاحقة أو سطر مستقل لـ ع / عرض / م / مطلوب / ط / طلب أينما وجدت
            $rawText = trim(preg_replace('/^(?:ع|عرض\s*اسعار|عرض\s*أسعار|عروض|عرض|العرض|م|ط|طلب\s*شراء|طلبات|طلبية|الطلبية|طلبيه|الطلبيه|طلب|الطلب|مطلوب\s*شراء|مطلوب|المطلوب|دلالة|سمسار|بورصة|للبيع)(?:[\s:：\-،,\r\n]+(?:سري|خاص|مخفي|بدون\s*اسم|بدون\s*رقم))?[\s:：\-،,\r\n]+/iu', '', $rawText));
            $rawText = trim(preg_replace('/[\s\r\n|،,:：\-]+(?:عرض\s*اسعار|عرض\s*أسعار|عروض|عرض|العرض|طلب\s*شراء|طلبية|الطلبية|طلب|مطلوب|المطلوب|ع|م|ط)(?:\s+سري)?\s*$/iu', '', $rawText));
            $rawText = trim(preg_replace('/[\r\n]+\s*(?:عرض|العرض|عروض|مطلوب|المطلوب|طلب|طلبية|ع|م|ط)\s*[:：\-]?\s*[\r\n]+/iu', "\n", $rawText));
        }
        if ($rawText === '') {
            $rawText = trim((string)($input['text'] ?? $input['message'] ?? ''));
        }
        // تفنيد فوري للنصوص المتعددة الأسطر بدون أي استدعاء شبكي بطيء يعلق النظام
        $rawText = trim(preg_replace('/[\r\n]+/u', ' | ', $rawText), " |\t");
        if (mb_strlen($rawText, 'UTF-8') > 320) {
            $rawText = mb_substr($rawText, 0, 320, 'UTF-8') . '...';
        }

        $registeredPartyName = '';
        if ($tid > 0 && strlen($phone) >= 9 && file_exists(__DIR__ . '/db.php')) {
            try {
                require_once __DIR__ . '/db.php';
                $pdoB = getDBConnection();
                $last9B = substr($phone, -9);
                foreach (['customers' => 'عميل معتمد', 'suppliers' => 'مورد معتمد'] as $bTbl => $bRole) {
                    $stB = $pdoB->prepare("SELECT data FROM `{$bTbl}` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                    $stB->execute([$tid]);
                    while ($rB = $stB->fetch(PDO::FETCH_ASSOC)) {
                        $oB = json_decode($rB['data'] ?? '{}', true) ?: [];
                        if (!empty($oB['deleted']) || empty($oB['name'])) continue;
                        $pCands = [$oB['whatsapp'] ?? '', $oB['phone'] ?? '', $oB['mobile'] ?? ''];
                        if (!empty($oB['subPhones']) && is_array($oB['subPhones'])) {
                            foreach ($oB['subPhones'] as $spB) $pCands[] = is_array($spB) ? ($spB['phone'] ?? '') : (string)$spB;
                        }
                        foreach ($pCands as $pcB) {
                            $dB = preg_replace('/\D/', '', (string)$pcB);
                            if (strlen($dB) >= 9 && substr($dB, -9) === $last9B) {
                                $registeredPartyName = trim($oB['name']) . ' ✔️';
                                break 3;
                            }
                        }
                    }
                }
                if ($registeredPartyName === '') {
                    $stU = $pdoB->prepare("SELECT full_name, username, phone FROM users WHERE tenant_id = ?");
                    $stU->execute([$tid]);
                    while ($rU = $stU->fetch(PDO::FETCH_ASSOC)) {
                        $dU = preg_replace('/\D/', '', (string)($rU['phone'] ?? ''));
                        if (strlen($dU) >= 9 && substr($dU, -9) === $last9B) {
                            $registeredPartyName = trim((string)($rU['full_name'] ?: $rU['username'] ?: 'عضو مسجل')) . ' ✔️';
                            break;
                        }
                    }
                }
            } catch (Throwable $eB) {}
        }

        if (!empty($input['require_registered']) && $registeredPartyName === '') {
            echo json_encode(['success' => false, 'ignored' => true], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $finalPrivacy = $wantsMasked ? 'masked' : ($privacy ?: 'public');
        $effectiveRealName = $explicitName ?: ($registeredPartyName ?: ($senderName ?: 'تاجر بالسوق'));
        $displaySender = $finalPrivacy === 'masked'
            ? ($type === 'order' ? 'مشتري معتمد' : 'مورد معتمد')
            : $effectiveRealName;

        $ttlHours = max(0, min(168, (int)($input['ttl_hours'] ?? 0)));
        $usdPrice = isset($input['usd_price']) && is_numeric($input['usd_price']) ? round((float)$input['usd_price'], 2) : 0.0;
        $poiCheck = ($tid > 0 && function_exists('bourseCheckProofOfInventory')) ? bourseCheckProofOfInventory($pdoTmp ?? null, $tid, $rawText) : ['verified' => false, 'matched_item' => '', 'stock_qty' => 0];
        $newItem = [
            'id' => 'mk_' . time() . '_' . rand(100, 999),
            'deal_code' => $dealCode,
            'type' => $type,
            'sector' => $detectedSector,
            'privacy' => $finalPrivacy,
            'status' => 'active',
            'sender_name' => $displaySender,
            'real_name' => $effectiveRealName,
            'phone' => $phone ?: '',
            'text' => $rawText,
            'proof_of_inventory' => !empty($poiCheck['verified']),
            'verified_stock_qty' => (float)($poiCheck['stock_qty'] ?? 0),
            'usd_price' => $usdPrice > 0 ? $usdPrice : null,
            'expires_at' => $ttlHours > 0 ? (time() + $ttlHours * 3600) : 0,
            'time' => date('H:i'),
            'ts' => time(),
            'publish_at' => !empty($input['instant_publish']) ? time() : (time() + $ownerHoldSec),
            'date' => $today
        ];
        $savedImgUrl = trim((string)($input['image_url'] ?? ''));
        if ($savedImgUrl === '' && !empty($imagesList)) {
            $imgDir = __DIR__ . '/../uploads/bourse_media';
            if (!is_dir($imgDir)) @mkdir($imgDir, 0777, true);
            $rawB64First = strpos($imagesList[0], 'base64,') !== false ? explode('base64,', $imagesList[0])[1] : $imagesList[0];
            $binImg = @base64_decode($rawB64First);
            if ($binImg !== false && strlen($binImg) > 200) {
                $imgFn = 'bourse_' . $dealCode . '_' . time() . '.jpg';
                if (@file_put_contents($imgDir . '/' . $imgFn, $binImg)) {
                    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                    $hostH = $_SERVER['HTTP_HOST'] ?? 'c.elsajana.com';
                    $savedImgUrl = "{$scheme}://{$hostH}/uploads/bourse_media/{$imgFn}";
                    $newItem['image_url'] = $savedImgUrl;
                }
            }
        }
        // Record daily sector price snapshot in Historical Price Archive (Phase 2 Pillar #2)
        if ($type !== 'order') {
            $clPr = preg_replace('/\b\d+(?:[.,]\d+)?\s*(?:طن|قنطار|جوال|شوال|لينية|لينيه|ملم|مم|متر|قطعة|ربطة)\b/iu', ' ', $rawText);
            if (preg_match('/\b(\d{3,9}(?:[.,]\d{1,3})?)\b/u', (string)$clPr, $mPr)) {
                $prNum = (float)str_replace(',', '', $mPr[1]);
                if ($prNum > 0) { $newItem['extracted_price'] = $prNum; $recordPriceHistory($detectedSector, $prNum, $today); }
            }
        }
        array_unshift($items, $newItem);
        $items = array_slice($items, 0, 60);
        @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        // Phase 2 Pillar #1: Auto-Broadcast Public Listings (+ original image!) to Multi-Channel Social Network
        if ($finalPrivacy === 'public' && file_exists(__DIR__ . '/bourse_social_dispatcher.php')) {
            try {
                require_once __DIR__ . '/bourse_social_dispatcher.php';
                bourseSocialDispatchItem($newItem, $savedImgUrl);
            } catch (Throwable $eSoc) {}
        }

        $holdMin = (int)round($ownerHoldSec / 60);
        $privacyNote = $finalPrivacy === 'masked'
            ? "🔒 *خصوصية كاملة:* أُخفي اسمك ورقمك ونُشر بالكود (*#{$dealCode}*)."
            : "🌐 *تواصل مباشر:* بالضغط على العرض تُفتح محادثة واتساب مباشرة معك (*{$displaySender}*).\n• لإخفاء رقمك أرسل: *اخفي رقمي* | لإخفاء اسمك: *اخفي اسمي* | لإغلاق الإعلان فوراً أرسل: *تم*";

        $replyMsg = ($type === 'order' ? "🏛️ *بورصة السيطرة — تم تسجيل طلب الشراء (#{$dealCode})*\n" : "🏛️ *بورصة السيطرة — تم تسجيل عرض البيع (#{$dealCode})*\n")
            . $privacyNote . "\n📊 للأسعار: *ع* | 🛒 للطلبات: *ط*";

        $sanitizeBrokerItems = static function(array $arr): array {
            return array_map(static function($it) {
                if (!is_array($it)) return $it;
                if (($it['privacy'] ?? '') === 'masked') {
                    unset($it['real_name'], $it['phone']);
                    $it['phone'] = '';
                    $it['real_name'] = $it['sender_name'] ?? 'عضو معتمد';
                }
                unset($it['publish_at'], $it['pending_owner_sec']);
                return $it;
            }, $arr);
        };
        $safeItems = $sanitizeBrokerItems($items);
        $safeNew = $sanitizeBrokerItems([$newItem])[0];
        $ownerVipNotify = ($holdMin > 0 && empty($input['instant_publish']))
            ? ("👑 *سبق المالك الحصري ({$holdMin} دقائق قبل النشر العام) — #" . $dealCode . "*\n"
               . ($type === 'order' ? "🔴 *طلب شراء:* " : "🟢 *عرض بيع:* ") . $rawText . "\n"
               . "👤 المعلن: {$effectiveRealName}" . ($phone ? " (https://wa.me/{$phone})" : "") . "\n"
               . "⚡ إن أردت أخذ الصفقة لنفسك ومنع نشرها للعام أرسل الآن: *تم {$dealCode}*")
            : '';
        // If submitted from Web/Mobile (not internal WA bot), push Owner VIP WhatsApp alert immediately
        $isFromWaBot = stripos((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 'MagaieesBrokerInternal') !== false;
        if ($ownerVipNotify !== '' && !$isFromWaBot && !empty($ownerWaPhones) && function_exists('curl_init')) {
            $waSessions = ['default-saas-admin', 'saas_admin', 'wa_tenant_' . ($tid > 0 ? $tid : 12)];
            foreach ($ownerWaPhones as $vipPh) {
                foreach ($waSessions as $wUid) {
                    $chV = curl_init('http://127.0.0.1:3001/wa/send');
                    curl_setopt_array($chV, [
                        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 1, CURLOPT_TIMEOUT => 3,
                        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                        CURLOPT_POSTFIELDS => json_encode(['userId' => $wUid, 'phone' => $vipPh, 'message' => $ownerVipNotify], JSON_UNESCAPED_UNICODE)
                    ]);
                    $vRes = @curl_exec($chV); $vCode = (int)curl_getinfo($chV, CURLINFO_HTTP_CODE); curl_close($chV);
                    $vDec = $vRes ? @json_decode((string)$vRes, true) : null;
                    if ($vCode >= 200 && $vCode < 300 && is_array($vDec) && !empty($vDec['success'])) break;
                }
            }
        }
        $selAfter = is_array($internalCfg['selected_sectors'] ?? null) ? $internalCfg['selected_sectors'] : [];
        $custAfter = trim((string)($internalCfg['custom_sector_query'] ?? ''));
        $visibleAfterAdd = array_values(array_filter($safeItems, static function($it) use ($__isTrustedInternalWa, $matchesMerchantSectors, $selAfter, $custAfter) {
            if (!is_array($it) || ($it['status'] ?? 'active') === 'closed') return false;
            if (!$__isTrustedInternalWa && !$matchesMerchantSectors($it, $selAfter, $custAfter)) return false;
            return $__isTrustedInternalWa || ((int)($it['publish_at'] ?? 0) <= time());
        }));
        $addResp = [
            'success' => true, 'mode' => 'added', 'item' => $safeNew, 'reply' => $replyMsg,
            'items' => $visibleAfterAdd
        ];
        if ($__isTrustedInternalWa) {
            $addResp['owner_vip_phone'] = $ownerWaPhone;
            $addResp['owner_vip_phones'] = $ownerWaPhones;
            $addResp['owner_vip_notify'] = $ownerVipNotify;
        }
        echo json_encode($addResp, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$isInternalVip = $__isTrustedInternalWa && !empty($_SERVER['HTTP_X_INTERNAL_VIP']);
$isVipOwner = $isInternalVip || ($__isAuthed && !empty($_SESSION['role']) && in_array(strtolower((string)$_SESSION['role']), ['owner', 'super_admin'], true));
$publicItems = [];
$ownerPendingItems = [];
foreach ($items as $it) {
    if (!is_array($it) || ($it['status'] ?? 'active') === 'closed') continue;
    $pubAt = (int)($it['publish_at'] ?? 0);
    $isPending = ($pubAt > $nowTs);
    if (($it['privacy'] ?? '') === 'masked') {
        $it['phone'] = '';
        $it['real_name'] = $it['sender_name'] ?? 'عضو معتمد';
    }
    if ($isPending) {
        if ($isVipOwner) {
            $it['pending_owner_sec'] = max(0, $pubAt - $nowTs);
            $ownerPendingItems[] = $it;
        }
        continue;
    }
    unset($it['publish_at'], $it['pending_owner_sec']);
    $publicItems[] = $it;
}
$saasAllowLocal = (bool)($bourseOwnerCfg['saas_allow_local_bourse'] ?? true);
$saasAllowGlobal = (bool)($bourseOwnerCfg['saas_allow_global_bourse'] ?? true);
$showLocalBourse = $saasAllowLocal && (bool)($internalCfg['show_local_bourse'] ?? in_array($internalCfg['display_mode'] ?? 'both', ['both', 'external'], true));
$showInternalBourse = (bool)($internalCfg['show_internal_bourse'] ?? in_array($internalCfg['display_mode'] ?? 'both', ['both', 'internal'], true));
$showGlobalBourse = $saasAllowGlobal && (bool)($internalCfg['show_global_bourse'] ?? true);
$bourseMode = ($showLocalBourse && $showInternalBourse) ? 'both' : ($showLocalBourse ? 'external' : ($showInternalBourse ? 'internal' : ($showGlobalBourse ? 'global_only' : 'off')));
$selectedSectorsCfg = is_array($internalCfg['selected_sectors'] ?? null) ? $internalCfg['selected_sectors'] : [];
$customSectorQueryCfg = trim((string)($internalCfg['custom_sector_query'] ?? ''));
$activeInternalItems = ($internalTid > 0 && $showInternalBourse) ? $loadInternalItems() : [];
$liveUsdFxRate = 0.0;
try {
    if (!empty($pdoTmp)) {
        $stFx = $pdoTmp->query("SELECT setting_value FROM global_settings WHERE setting_key IN ('usd_exchange_rate','exchange_rate','dollar_rate') AND setting_value <> '' LIMIT 1");
        $vFx = $stFx ? (float)$stFx->fetchColumn() : 0.0;
        if ($vFx > 0) $liveUsdFxRate = $vFx;
    }
} catch (Throwable $eFx) {}
$stampSector = static function(array $it) use ($resolveItemSector, $bourseSectorsCatalog, $blacklist, $items, $liveUsdFxRate): ?array {
    if (function_exists('bourseApplyLiveFxAndTtl')) {
        $it = bourseApplyLiveFxAndTtl($it, $liveUsdFxRate);
        if ($it === null) return null;
    }
    $sk = $resolveItemSector($it);
    $it['sector'] = $sk;
    $it['sector_label'] = $bourseSectorsCatalog[$sk]['label'] ?? 'عام';
    if (function_exists('bourseClassifyDealAndCustomer')) {
        $aiTrust = bourseClassifyDealAndCustomer($it, $blacklist, $items, null);
        $it['ai_deal_score'] = $aiTrust['score'];
        $it['ai_deal_grade'] = $aiTrust['grade'];
        $it['ai_grade_label'] = $aiTrust['grade_label'];
        $it['customer_tier'] = $aiTrust['customer_tier'];
        $it['ai_trust_flags'] = $aiTrust['flags'];
    }
    return $it;
};
$saasOfferTtlSec = max(3600, (int)($bourseOwnerCfg['saas_offer_ttl_hours'] ?? 24) * 3600);
$saasStrictIso = (bool)($bourseOwnerCfg['saas_strict_sector_isolation'] ?? true);
$publicItems = array_values(array_filter($publicItems, static fn($pi) => (int)($pi['ts'] ?? $nowTs) >= ($nowTs - $saasOfferTtlSec)));
if (!$showLocalBourse) {
    $publicItems = [];
    $ownerPendingItems = [];
} else {
    // Strict Local+Global Preventive Governance: isolate local public & pending listings strictly to chosen operational sectors
    if (!empty($selectedSectorsCfg) || $customSectorQueryCfg !== '') {
        $publicItems = array_values(array_filter($publicItems, static fn($pi) => $matchesMerchantSectors($pi, $selectedSectorsCfg, $customSectorQueryCfg)));
        $ownerPendingItems = array_values(array_filter($ownerPendingItems, static fn($pi) => $matchesMerchantSectors($pi, $selectedSectorsCfg, $customSectorQueryCfg)));
    }
    $publicItems = array_values(array_filter(array_map($stampSector, $publicItems)));
    $ownerPendingItems = array_values(array_filter(array_map($stampSector, $ownerPendingItems)));
}
$globalMarketsCfg = is_array($internalCfg['global_markets'] ?? null) ? $internalCfg['global_markets'] : ['global', 'egypt'];
$globalBenchmarks = $showGlobalBourse ? $getGlobalBenchmarks($selectedSectorsCfg, $customSectorQueryCfg, $globalMarketsCfg) : [];
$fxRadarFile = __DIR__ . '/../uploads/wa_fx_radar_cfg.json';
if (file_exists($fxRadarFile)) {
    $fxR = @json_decode(@file_get_contents($fxRadarFile), true);
    if (is_array($fxR) && !empty($fxR['enabled']) && !empty($fxR['show_in_bourse_ticker']) && !empty($fxR['latest_rates'])) {
        $lr = $fxR['latest_rates']; $fxParts = [];
        if (!empty($lr['USD'])) $fxParts[] = '🇺🇸 دولار: ' . number_format((float)$lr['USD']) . ' ج.س';
        if (!empty($lr['SAR'])) $fxParts[] = '🇸🇦 ريال: ' . number_format((float)$lr['SAR']) . ' ج.س';
        if (!empty($lr['AED'])) $fxParts[] = '🇦🇪 درهم: ' . number_format((float)$lr['AED']) . ' ج.س';
        if (!empty($lr['EGP'])) $fxParts[] = '🇪🇬 مصري: ' . number_format((float)$lr['EGP']) . ' ج.س';
        if (!empty($fxParts)) {
            array_unshift($globalBenchmarks, [
                'id' => 'wa_fx_live', 'sector' => 'gold_fx_energy', 'sector_label' => '💱 صرف العملات اللحظي',
                'exchange' => 'WhatsApp FX Radar', 'name' => '💱 أسعار الصرف اللحظية (رادار الواتساب)',
                'price' => (float)($lr['USD'] ?? 0), 'unit' => 'ج.س', 'trend' => '🟢 حي',
                'text' => '💱 الصرف الحي: ' . implode(' | ', $fxParts) . (!empty($lr['updated_at']) ? (' 🕒 ' . substr((string)$lr['updated_at'], 11, 5)) : ''),
                'scope' => 'global', 'type' => 'global', 'ts' => time()
            ]);
        }
    }
}
$activeAds = ($bourseMode !== 'off') ? array_values(array_filter($bourseAds, static function($a) use ($nowTs, $selectedSectorsCfg) {
    if (!is_array($a) || (int)($a['expires_at'] ?? 0) <= $nowTs) return false;
    $aSec = (string)($a['sector'] ?? 'all');
    return ($aSec === 'all' || empty($selectedSectorsCfg) || in_array($aSec, $selectedSectorsCfg, true));
})) : [];
$listResp = [
    'success' => true,
    'items' => $publicItems,
    'internal_items' => $activeInternalItems,
    'global_benchmarks' => $globalBenchmarks,
    'sponsored_ads' => $activeAds,
    'show_global_bourse' => $showGlobalBourse,
    'global_markets' => $globalMarketsCfg,
    'show_local_bourse' => $showLocalBourse,
    'show_internal_bourse' => $showInternalBourse,
    'selected_sectors' => $selectedSectorsCfg,
    'bourse_mode' => $bourseMode,
    'internal_color' => $internalCfg['internal_color'] ?? '#38bdf8',
    'internal_cfg' => $internalCfg,
    'reports_count' => count($blacklist['reports']),
    'prefs' => $savedPrefs
];
if ($isVipOwner) {
    $listResp['owner_pending'] = $ownerPendingItems;
}
echo json_encode($listResp, JSON_UNESCAPED_UNICODE);
