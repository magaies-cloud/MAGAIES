<?php
/**
 * ═════════════════════════════════════════════════════════════════════════════
 * AL-SAYTARA ERP 2027 — Sovereign Global Dual-Currency Engine (عملتان لكل منشأة)
 * ═════════════════════════════════════════════════════════════════════════════
 * Allows the owner of EVERY tenant/company to select ANY 2 distinct currencies
 * (Primary + Secondary) from a 30+ global currency catalog OR custom currency,
 * with exact decimal precision (2 or 3 decimals: OMR/KWD/BHD/JOD/TND/LYD),
 * live exchange rate, adaptive Extra-Zero guard threshold, Arabic Tafqeet units,
 * and SHA-256 atomic governance sealing.
 * Strictly multi-tenant isolated by `tenant_id` (Zero cross-tenant leakage).
 */

if (!function_exists('mgGetGlobalCurrencyCatalog')) {

    function mgGetGlobalCurrencyCatalog(): array {
        return [
            'OMR' => ['code' => 'OMR', 'symbol' => 'ر.ع', 'name_ar' => 'ريال عماني',    'subunit_ar' => 'بيسة',  'decimals' => 3, 'flag' => '🇴🇲', 'default_zero_guard' => 50000],
            'SAR' => ['code' => 'SAR', 'symbol' => 'ر.س', 'name_ar' => 'ريال سعودي',    'subunit_ar' => 'هللة',  'decimals' => 2, 'flag' => '🇸🇦', 'default_zero_guard' => 500000],
            'AED' => ['code' => 'AED', 'symbol' => 'د.إ', 'name_ar' => 'درهم إماراتي',  'subunit_ar' => 'فلس',   'decimals' => 2, 'flag' => '🇦🇪', 'default_zero_guard' => 500000],
            'KWD' => ['code' => 'KWD', 'symbol' => 'د.ك', 'name_ar' => 'دينار كويتي',   'subunit_ar' => 'فلس',   'decimals' => 3, 'flag' => '🇰🇼', 'default_zero_guard' => 50000],
            'QAR' => ['code' => 'QAR', 'symbol' => 'ر.ق', 'name_ar' => 'ريال قطري',     'subunit_ar' => 'درهم',  'decimals' => 2, 'flag' => '🇶🇦', 'default_zero_guard' => 500000],
            'BHD' => ['code' => 'BHD', 'symbol' => 'د.ب', 'name_ar' => 'دينار بحريني',  'subunit_ar' => 'فلس',   'decimals' => 3, 'flag' => '🇧🇭', 'default_zero_guard' => 50000],
            'USD' => ['code' => 'USD', 'symbol' => '$',   'name_ar' => 'دولار أمريكي',  'subunit_ar' => 'سنت',   'decimals' => 2, 'flag' => '🇺🇸', 'default_zero_guard' => 250000],
            'EUR' => ['code' => 'EUR', 'symbol' => '€',   'name_ar' => 'يورو أوروبي',   'subunit_ar' => 'سنت',   'decimals' => 2, 'flag' => '🇪🇺', 'default_zero_guard' => 250000],
            'GBP' => ['code' => 'GBP', 'symbol' => '£',   'name_ar' => 'جنيه إسترليني', 'subunit_ar' => 'بنس',   'decimals' => 2, 'flag' => '🇬🇧', 'default_zero_guard' => 200000],
            'SDG' => ['code' => 'SDG', 'symbol' => 'ج.س', 'name_ar' => 'جنيه سوداني',   'subunit_ar' => 'قرش',   'decimals' => 2, 'flag' => '🇸🇩', 'default_zero_guard' => 50000000],
            'EGP' => ['code' => 'EGP', 'symbol' => 'ج.م', 'name_ar' => 'جنيه مصري',     'subunit_ar' => 'قرش',   'decimals' => 2, 'flag' => '🇪🇬', 'default_zero_guard' => 5000000],
            'JOD' => ['code' => 'JOD', 'symbol' => 'د.أ', 'name_ar' => 'دينار أردني',   'subunit_ar' => 'قرش',   'decimals' => 3, 'flag' => '🇯🇴', 'default_zero_guard' => 150000],
            'IQD' => ['code' => 'IQD', 'symbol' => 'د.ع', 'name_ar' => 'دينار عراقي',   'subunit_ar' => 'فلس',   'decimals' => 2, 'flag' => '🇮🇶', 'default_zero_guard' => 100000000],
            'LYD' => ['code' => 'LYD', 'symbol' => 'د.ل', 'name_ar' => 'دينار ليبي',    'subunit_ar' => 'درهم',  'decimals' => 3, 'flag' => '🇱🇾', 'default_zero_guard' => 500000],
            'TND' => ['code' => 'TND', 'symbol' => 'د.ت', 'name_ar' => 'دينار تونسي',   'subunit_ar' => 'مليم',  'decimals' => 3, 'flag' => '🇹🇳', 'default_zero_guard' => 500000],
            'MAD' => ['code' => 'MAD', 'symbol' => 'د.م', 'name_ar' => 'درهم مغربي',    'subunit_ar' => 'سنتيم', 'decimals' => 2, 'flag' => '🇲🇦', 'default_zero_guard' => 1000000],
            'DZD' => ['code' => 'DZD', 'symbol' => 'د.ج', 'name_ar' => 'دينار جزائري',  'subunit_ar' => 'سنتيم', 'decimals' => 2, 'flag' => '🇩🇿', 'default_zero_guard' => 20000000],
            'YER' => ['code' => 'YER', 'symbol' => 'ر.ي', 'name_ar' => 'ريال يمني',     'subunit_ar' => 'فلس',   'decimals' => 2, 'flag' => '🇾🇪', 'default_zero_guard' => 50000000],
            'SYP' => ['code' => 'SYP', 'symbol' => 'ل.س', 'name_ar' => 'ليرة سورية',    'subunit_ar' => 'قرش',   'decimals' => 2, 'flag' => '🇸🇾', 'default_zero_guard' => 200000000],
            'LBP' => ['code' => 'LBP', 'symbol' => 'ل.ل', 'name_ar' => 'ليرة لبنانية',  'subunit_ar' => 'قرش',   'decimals' => 2, 'flag' => '🇱🇧', 'default_zero_guard' => 500000000],
            'TRY' => ['code' => 'TRY', 'symbol' => '₺',   'name_ar' => 'ليرة تركية',    'subunit_ar' => 'قرش',   'decimals' => 2, 'flag' => '🇹🇷', 'default_zero_guard' => 5000000],
            'CNY' => ['code' => 'CNY', 'symbol' => '¥',   'name_ar' => 'يوان صيني',     'subunit_ar' => 'فن',    'decimals' => 2, 'flag' => '🇨🇳', 'default_zero_guard' => 1000000],
            'INR' => ['code' => 'INR', 'symbol' => '₹',   'name_ar' => 'روبية هندية',   'subunit_ar' => 'بيسة',  'decimals' => 2, 'flag' => '🇮🇳', 'default_zero_guard' => 10000000],
            'PKR' => ['code' => 'PKR', 'symbol' => '₨',   'name_ar' => 'روبية باكستانية','subunit_ar' => 'بيسة', 'decimals' => 2, 'flag' => '🇵🇰', 'default_zero_guard' => 20000000],
            'ETB' => ['code' => 'ETB', 'symbol' => 'Br',  'name_ar' => 'بر إثيوبي',     'subunit_ar' => 'سنت',   'decimals' => 2, 'flag' => '🇪🇹', 'default_zero_guard' => 10000000],
            'KES' => ['code' => 'KES', 'symbol' => 'KSh', 'name_ar' => 'شلن كيني',      'subunit_ar' => 'سنت',   'decimals' => 2, 'flag' => '🇰🇪', 'default_zero_guard' => 10000000],
            'CHF' => ['code' => 'CHF', 'symbol' => 'CHF', 'name_ar' => 'فرنك سويسري',   'subunit_ar' => 'سنتيم', 'decimals' => 2, 'flag' => '🇨🇭', 'default_zero_guard' => 200000],
            'CAD' => ['code' => 'CAD', 'symbol' => 'C$',  'name_ar' => 'دولار كندي',    'subunit_ar' => 'سنت',   'decimals' => 2, 'flag' => '🇨🇦', 'default_zero_guard' => 250000],
            'AUD' => ['code' => 'AUD', 'symbol' => 'A$',  'name_ar' => 'دولار أسترالي', 'subunit_ar' => 'سنت',   'decimals' => 2, 'flag' => '🇦🇺', 'default_zero_guard' => 250000],
            'JPY' => ['code' => 'JPY', 'symbol' => '¥',   'name_ar' => 'ين ياباني',     'subunit_ar' => 'سن',    'decimals' => 0, 'flag' => '🇯🇵', 'default_zero_guard' => 20000000],
            'XAU' => ['code' => 'XAU', 'symbol' => 'غ.ذ', 'name_ar' => 'غرام ذهب 24',   'subunit_ar' => 'ملغ',   'decimals' => 3, 'flag' => '🥇', 'default_zero_guard' => 5000],
        ];
    }

    function mgEnsureDualCurrencyTable(?PDO $pdo): void {
        static $done = false;
        if ($done || !$pdo) return;
        $done = true;
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS tenant_dual_currency_config (
                tenant_id INT NOT NULL PRIMARY KEY,
                primary_code VARCHAR(10) NOT NULL DEFAULT 'SDG',
                primary_symbol VARCHAR(16) NOT NULL DEFAULT 'ج.س',
                primary_name_ar VARCHAR(64) NOT NULL DEFAULT 'جنيه سوداني',
                primary_subunit_ar VARCHAR(32) NOT NULL DEFAULT 'قرش',
                primary_decimals TINYINT(1) NOT NULL DEFAULT 2,
                secondary_code VARCHAR(10) NOT NULL DEFAULT 'USD',
                secondary_symbol VARCHAR(16) NOT NULL DEFAULT '$',
                secondary_name_ar VARCHAR(64) NOT NULL DEFAULT 'دولار أمريكي',
                secondary_subunit_ar VARCHAR(32) NOT NULL DEFAULT 'سنت',
                secondary_decimals TINYINT(1) NOT NULL DEFAULT 2,
                exchange_rate DECIMAL(18,6) NOT NULL DEFAULT 1.000000,
                extra_zero_primary DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                extra_zero_secondary DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                updated_by VARCHAR(120) NOT NULL DEFAULT 'المالك',
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Throwable $e) {}
    }

    function mgGetTenantDualCurrency(?PDO $pdo, int $tid): array {
        $catalog = mgGetGlobalCurrencyCatalog();
        $defaultP = $catalog['SDG'];
        $defaultS = $catalog['USD'];
        $fallback = [
            'configured' => false,
            'tenant_id' => $tid,
            'primary' => $defaultP,
            'secondary' => $defaultS,
            'exchange_rate' => 1.0,
            'extra_zero_primary' => (float)$defaultP['default_zero_guard'],
            'extra_zero_secondary' => (float)$defaultS['default_zero_guard'],
            'pair_label' => $defaultP['code'] . ' / ' . $defaultS['code'],
            'updated_by' => '',
            'updated_at' => null,
        ];

        if (!$pdo || $tid <= 0) return $fallback;
        mgEnsureDualCurrencyTable($pdo);

        try {
            $st = $pdo->prepare("SELECT * FROM tenant_dual_currency_config WHERE tenant_id = ? LIMIT 1");
            $st->execute([$tid]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $pCode = strtoupper(trim((string)$row['primary_code']));
                $sCode = strtoupper(trim((string)$row['secondary_code']));
                $pBase = $catalog[$pCode] ?? ['code' => $pCode, 'symbol' => $row['primary_symbol'], 'name_ar' => $row['primary_name_ar'], 'subunit_ar' => $row['primary_subunit_ar'], 'decimals' => (int)$row['primary_decimals'], 'flag' => '💱', 'default_zero_guard' => 500000];
                $sBase = $catalog[$sCode] ?? ['code' => $sCode, 'symbol' => $row['secondary_symbol'], 'name_ar' => $row['secondary_name_ar'], 'subunit_ar' => $row['secondary_subunit_ar'], 'decimals' => (int)$row['secondary_decimals'], 'flag' => '💱', 'default_zero_guard' => 250000];
                $pMeta = array_merge($pBase, [
                    'code' => $pCode,
                    'symbol' => trim((string)$row['primary_symbol']) ?: $pBase['symbol'],
                    'name_ar' => trim((string)$row['primary_name_ar']) ?: $pBase['name_ar'],
                    'subunit_ar' => trim((string)$row['primary_subunit_ar']) ?: $pBase['subunit_ar'],
                    'decimals' => max(0, min(4, (int)$row['primary_decimals'])),
                ]);
                $sMeta = array_merge($sBase, [
                    'code' => $sCode,
                    'symbol' => trim((string)$row['secondary_symbol']) ?: $sBase['symbol'],
                    'name_ar' => trim((string)$row['secondary_name_ar']) ?: $sBase['name_ar'],
                    'subunit_ar' => trim((string)$row['secondary_subunit_ar']) ?: $sBase['subunit_ar'],
                    'decimals' => max(0, min(4, (int)$row['secondary_decimals'])),
                ]);
                $rate = (float)$row['exchange_rate'];
                if ($rate <= 0) $rate = 1.0;
                $ezP = (float)$row['extra_zero_primary'] > 0 ? (float)$row['extra_zero_primary'] : (float)$pMeta['default_zero_guard'];
                $ezS = (float)$row['extra_zero_secondary'] > 0 ? (float)$row['extra_zero_secondary'] : (float)$sMeta['default_zero_guard'];
                return [
                    'configured' => true,
                    'tenant_id' => $tid,
                    'primary' => $pMeta,
                    'secondary' => $sMeta,
                    'exchange_rate' => $rate,
                    'extra_zero_primary' => $ezP,
                    'extra_zero_secondary' => $ezS,
                    'pair_label' => $pCode . ' / ' . $sCode,
                    'updated_by' => (string)($row['updated_by'] ?? ''),
                    'updated_at' => $row['updated_at'] ?? null,
                ];
            }

            // Legacy bridge: check tenant-scoped global_settings before returning default
            $stG = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN (?, ?, ?)");
            $stG->execute(["tenant_{$tid}_primary_currency", "tenant_{$tid}_secondary_currency", "tenant_{$tid}_exchange_rate"]);
            $map = [];
            while ($r = $stG->fetch(PDO::FETCH_ASSOC)) {
                $map[$r['setting_key']] = trim((string)$r['setting_value']);
            }
            $pCode = strtoupper($map["tenant_{$tid}_primary_currency"] ?? 'SDG');
            $sCode = strtoupper($map["tenant_{$tid}_secondary_currency"] ?? 'USD');
            if ($pCode === $sCode) $sCode = ($pCode === 'USD') ? 'EUR' : 'USD';
            $rate = (float)($map["tenant_{$tid}_exchange_rate"] ?? 0);
            if ($rate <= 0 && function_exists('getActiveExchangeRate')) {
                $rate = (float)getActiveExchangeRate($pdo, $tid);
            }
            if ($rate <= 0) $rate = 1.0;
            $pMeta = $catalog[$pCode] ?? $defaultP;
            $sMeta = $catalog[$sCode] ?? $defaultS;
            return [
                'configured' => !empty($map["tenant_{$tid}_primary_currency"]),
                'tenant_id' => $tid,
                'primary' => $pMeta,
                'secondary' => $sMeta,
                'exchange_rate' => $rate,
                'extra_zero_primary' => (float)$pMeta['default_zero_guard'],
                'extra_zero_secondary' => (float)$sMeta['default_zero_guard'],
                'pair_label' => $pMeta['code'] . ' / ' . $sMeta['code'],
                'updated_by' => '',
                'updated_at' => null,
            ];
        } catch (Throwable $e) {
            return $fallback;
        }
    }

    function mgSaveTenantDualCurrency(PDO $pdo, int $tid, array $input, string $actorName = 'المالك'): array {
        mgEnsureDualCurrencyTable($pdo);
        $catalog = mgGetGlobalCurrencyCatalog();

        $pCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($input['primary_code'] ?? '')));
        $sCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($input['secondary_code'] ?? '')));

        if (strlen($pCode) < 2 || strlen($pCode) > 10 || strlen($sCode) < 2 || strlen($sCode) > 10) {
            return ['success' => false, 'error' => 'يرجى اختيار رمزي عملتين صالحين (مثل OMR و USD أو SAR و USD).'];
        }
        if ($pCode === $sCode) {
            return ['success' => false, 'error' => 'لا يمكن اختيار نفس العملة مرتين — اختر عملتين مختلفتين للمنشأة.'];
        }

        $rate = (float)($input['exchange_rate'] ?? 0);
        if (!is_finite($rate) || $rate <= 0 || $rate > 1000000000) {
            return ['success' => false, 'error' => 'يرجى إدخال سعر صرف صالح وموجب بين العملتين (أكبر من صفر).'];
        }

        $pCat = $catalog[$pCode] ?? ['symbol' => $pCode, 'name_ar' => $pCode, 'subunit_ar' => 'سنت', 'decimals' => 2, 'default_zero_guard' => 500000];
        $sCat = $catalog[$sCode] ?? ['symbol' => $sCode, 'name_ar' => $sCode, 'subunit_ar' => 'سنت', 'decimals' => 2, 'default_zero_guard' => 250000];

        $pSym = mb_substr(trim((string)($input['primary_symbol'] ?? $pCat['symbol'])), 0, 14, 'UTF-8') ?: $pCat['symbol'];
        $pName = mb_substr(trim((string)($input['primary_name_ar'] ?? $pCat['name_ar'])), 0, 60, 'UTF-8') ?: $pCat['name_ar'];
        $pSub = mb_substr(trim((string)($input['primary_subunit_ar'] ?? $pCat['subunit_ar'])), 0, 30, 'UTF-8') ?: $pCat['subunit_ar'];
        $pDec = isset($input['primary_decimals']) ? max(0, min(4, (int)$input['primary_decimals'])) : (int)$pCat['decimals'];

        $sSym = mb_substr(trim((string)($input['secondary_symbol'] ?? $sCat['symbol'])), 0, 14, 'UTF-8') ?: $sCat['symbol'];
        $sName = mb_substr(trim((string)($input['secondary_name_ar'] ?? $sCat['name_ar'])), 0, 60, 'UTF-8') ?: $sCat['name_ar'];
        $sSub = mb_substr(trim((string)($input['secondary_subunit_ar'] ?? $sCat['subunit_ar'])), 0, 30, 'UTF-8') ?: $sCat['subunit_ar'];
        $sDec = isset($input['secondary_decimals']) ? max(0, min(4, (int)$input['secondary_decimals'])) : (int)$sCat['decimals'];

        $ezP = max(0.0, (float)($input['extra_zero_primary'] ?? $pCat['default_zero_guard']));
        $ezS = max(0.0, (float)($input['extra_zero_secondary'] ?? $sCat['default_zero_guard']));

        $started = !$pdo->inTransaction();
        if ($started) $pdo->beginTransaction();
        try {
            $sql = "INSERT INTO tenant_dual_currency_config
                (tenant_id, primary_code, primary_symbol, primary_name_ar, primary_subunit_ar, primary_decimals,
                 secondary_code, secondary_symbol, secondary_name_ar, secondary_subunit_ar, secondary_decimals,
                 exchange_rate, extra_zero_primary, extra_zero_secondary, updated_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                 primary_code = VALUES(primary_code), primary_symbol = VALUES(primary_symbol),
                 primary_name_ar = VALUES(primary_name_ar), primary_subunit_ar = VALUES(primary_subunit_ar),
                 primary_decimals = VALUES(primary_decimals),
                 secondary_code = VALUES(secondary_code), secondary_symbol = VALUES(secondary_symbol),
                 secondary_name_ar = VALUES(secondary_name_ar), secondary_subunit_ar = VALUES(secondary_subunit_ar),
                 secondary_decimals = VALUES(secondary_decimals),
                 exchange_rate = VALUES(exchange_rate),
                 extra_zero_primary = VALUES(extra_zero_primary), extra_zero_secondary = VALUES(extra_zero_secondary),
                 updated_by = VALUES(updated_by)";
            $pdo->prepare($sql)->execute([
                $tid, $pCode, $pSym, $pName, $pSub, $pDec,
                $sCode, $sSym, $sName, $sSub, $sDec,
                round($rate, 6), round($ezP, 2), round($ezS, 2),
                mb_substr($actorName ?: 'المالك', 0, 115, 'UTF-8')
            ]);

            // Mirror cleanly to tenant-scoped global_settings for backward compatibility across legacy screens
            $gs = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $gs->execute(["tenant_{$tid}_primary_currency", $pCode]);
            $gs->execute(["tenant_{$tid}_secondary_currency", $sCode]);
            $gs->execute(["tenant_{$tid}_exchange_rate", (string)round($rate, 6)]);
            $gs->execute(["tenant_{$tid}_dual_currency_json", json_encode([
                'primary' => ['code' => $pCode, 'symbol' => $pSym, 'name_ar' => $pName, 'decimals' => $pDec],
                'secondary' => ['code' => $sCode, 'symbol' => $sSym, 'name_ar' => $sName, 'decimals' => $sDec],
                'exchange_rate' => round($rate, 6)
            ], JSON_UNESCAPED_UNICODE)]);

            $seal = '';
            if (function_exists('agSealEvent')) {
                $seal = agSealEvent(
                    $pdo, $tid, 'governance', 'dual_currency_updated', 'warn',
                    $actorName ?: 'المالك',
                    "💱 اعتماد عملتي المنشأة: الأساسية ({$pName} {$pCode}) + الثانية ({$sName} {$sCode}) بسعر صرف 1 {$sCode} = {$rate} {$pCode}",
                    0.0
                );
            }

            if ($started && $pdo->inTransaction()) $pdo->commit();
            $fresh = mgGetTenantDualCurrency($pdo, $tid);
            return ['success' => true, 'config' => $fresh, 'seal' => $seal];
        } catch (Throwable $e) {
            if ($started && $pdo->inTransaction()) $pdo->rollBack();
            return ['success' => false, 'error' => 'تعذر حفظ إعدادات العملتين: ' . $e->getMessage()];
        }
    }
}

// ── Direct HTTP Endpoint Execution ──
if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    @ini_set('display_errors', '0');
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    if (!defined('ALLOW_OFFLINE_DB_FALLBACK')) {
        define('ALLOW_OFFLINE_DB_FALLBACK', true);
    }
    require_once __DIR__ . '/../db_bridge.php';
    require_once __DIR__ . '/../mobile_auth_guard.php';
    require_once __DIR__ . '/atomic_governance_core.php';

    $pdo = function_exists('getDBConnection') ? getDBConnection() : null;
    $authUser = requireMobileAuth($pdo, true);
    $tid = (int)($authUser['tenant_id'] ?? 0);
    if ($tid <= 0) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'يلزم تسجيل الدخول للمنشأة أولاً'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $rawBody = ($method === 'POST') ? file_get_contents('php://input') : '';
    $body = $rawBody ? (json_decode($rawBody, true) ?: []) : [];
    $action = strtolower(trim((string)($_GET['action'] ?? $_POST['action'] ?? $body['action'] ?? 'get')));

    if ($method === 'POST' && function_exists('agEnforcePanicLockOnPost')) {
        agEnforcePanicLockOnPost($pdo, $tid, $method, $action, [], [], ['get', 'catalog'], (int)($authUser['id'] ?? 0));
    }

    if ($action === 'catalog') {
        echo json_encode(['success' => true, 'catalog' => array_values(mgGetGlobalCurrencyCatalog())], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'get' || $method === 'GET') {
        $cfg = mgGetTenantDualCurrency($pdo, $tid);
        echo json_encode([
            'success' => true,
            'config' => $cfg,
            'catalog' => array_values(mgGetGlobalCurrencyCatalog()),
            'can_edit' => in_array(strtolower((string)($authUser['role'] ?? '')), ['admin', 'owner', 'superadmin', 'manager', 'مدير', 'المالك'], true)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save' && $method === 'POST') {
        $role = strtolower(trim((string)($authUser['role'] ?? '')));
        $allowedRoles = ['admin', 'owner', 'superadmin', 'manager', 'مدير', 'المالك'];
        if (!in_array($role, $allowedRoles, true)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => '🔒 تعديل عملتي المنشأة محصور بصاحب المنشأة أو المدير المعتمد فقط.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (!$pdo) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'تعذر الاتصال بقاعدة البيانات'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $res = mgSaveTenantDualCurrency($pdo, $tid, $body, (string)($authUser['username'] ?? 'المالك'));
        if (empty($res['success'])) http_response_code(422);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'إجراء غير معروف'], JSON_UNESCAPED_UNICODE);
    exit;
}
