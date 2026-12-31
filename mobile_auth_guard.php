<?php
/**
 * ════════════════════════════════════════════════════════════════════════════
 * حارس المصادقة الموحد لشاشات الجوال (Unified Mobile Auth Guard)
 * ────────────────────────────────────────────────────────────────────────────
 * - الباب الرئيسي: أي رابط لنسخة الجوال يتطلب تسجيل الدخول أولاً في المدخل (login.php)
 * - بمجرد الدخول باليوزر والباسورد: تصبح جميع شاشات الجوال والحركات المالية مفتوحة فورياً
 * - يتحقق من هوية المستخدم عبر رمز الدخول (saas_token) المسجّل في جدول users
 *   أو عبر جلسة PHP على السيرفر (PHP Session).
 * - رقم الشركة (tenant_id) يُؤخذ من حساب المستخدم الموثّق فقط.
 * - يرفض الطلبات القادمة من مواقع خارجية مجهولة (فحص Origin) لحماية العمليات.
 * ════════════════════════════════════════════════════════════════════════════
 */

if (!function_exists('mg_is_loopback_request')) {

    function mg_is_loopback_request(): bool {
        if (php_sapi_name() === 'cli') return true;
        // الأنفاق السحابية تحمل ترويسات توجيه خارجية
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_FORWARDED', 'HTTP_CF_RAY'] as $h) {
            if (!empty($_SERVER[$h])) return false;
        }
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        return in_array($ip, ['127.0.0.1', '::1'], true);
    }

    function mg_verify_device_user_in_db(?PDO $pdo, array $verified): ?array {
        if (!$pdo || (class_exists('MagaieesNullSafePDO') && $pdo instanceof MagaieesNullSafePDO)) {
            return $verified;
        }
        try {
            $uid = (int)($verified['id'] ?? 0);
            $tid = (int)($verified['tenant_id'] ?? 0);
            $uname = trim((string)($verified['username'] ?? ''));
            $stmt = $pdo->prepare("SELECT id, tenant_id, username, role, status, is_deleted, data FROM users WHERE tenant_id = ? AND ((? > 0 AND id = ?) OR (? != '' AND LOWER(username) = LOWER(?))) LIMIT 1");
            $stmt->execute([$tid, $uid, $uid, $uname, $uname]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                if (!empty($row['is_deleted'])) return null;
                $rowData = !empty($row['data']) ? (json_decode((string)$row['data'], true) ?: []) : [];
                $colStatus = strtolower(trim((string)($row['status'] ?? 'active')));
                $jsonStatus = strtolower(trim((string)($rowData['status'] ?? 'active')));
                $blocked = ['inactive', 'suspended', 'disabled', 'deleted', 'blocked'];
                if (in_array($colStatus, $blocked, true) || in_array($jsonStatus, $blocked, true)) {
                    return null;
                }
                $dbRole = trim((string)($row['role'] ?? ($rowData['role'] ?? '')));
                if ($dbRole !== '') $verified['role'] = $dbRole;
                $verified['id'] = (int)$row['id'];
                if (!empty($row['username'])) $verified['username'] = (string)$row['username'];
            }
        } catch (Throwable $e) {
            error_log('mobile_auth_guard: device user DB verify skipped: ' . $e->getMessage());
        }
        return $verified;
    }

    function mg_get_hmac_secret(): string {
        $envSecret = getenv('MAGAIEES_AUTH_HMAC_KEY') ?: getenv('APP_KEY') ?: ($_ENV['MAGAIEES_AUTH_HMAC_KEY'] ?? '');
        if (is_string($envSecret) && strlen($envSecret) >= 24) {
            return $envSecret;
        }
        $rootDir = realpath(__DIR__) ?: __DIR__;
        // Deploy-stable seed (never use fileinode of a tracked PHP file, which changes on git reset/deploy and logs out mobile devices)
        $hostSeed = implode('|', [
            $rootDir,
            php_uname('n'),
            (string)(getenv('DB_PASS') ?: getenv('MYSQL_PASSWORD') ?: ''),
            (string)(getenv('DB_NAME') ?: '')
        ]);
        return hash('sha256', 'MG_SOVEREIGN_HMAC_V3|' . $hostSeed);
    }

    function mg_generate_device_token(int $userId, int $tenantId, string $username, string $role = 'admin'): string {
        $payload = json_encode([
            'u'   => $userId,
            't'   => $tenantId,
            'n'   => $username,
            'r'   => $role,
            'exp' => time() + (365 * 86400)
        ], JSON_UNESCAPED_UNICODE);
        $b64 = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $b64, mg_get_hmac_secret());
        return 'MGD1.' . $b64 . '.' . $sig;
    }

    function mg_verify_device_token(string $token): ?array {
        $token = trim($token);
        if (strpos($token, 'MGD1.') !== 0) return null;
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;
        [, $b64, $sig] = $parts;
        $expected = hash_hmac('sha256', $b64, mg_get_hmac_secret());
        if (!hash_equals($expected, $sig)) return null;
        $json = base64_decode(strtr($b64, '-_', '+/'));
        $data = json_decode($json ?: '', true);
        if (!is_array($data) || empty($data['t'])) return null;
        if (!empty($data['exp']) && (int)$data['exp'] < time()) return null;
        return [
            'id'        => (int)($data['u'] ?? 1),
            'tenant_id' => (int)$data['t'],
            'username'  => (string)($data['n'] ?? 'mobile_user'),
            'role'      => (string)($data['r'] ?? 'admin'),
            'source'    => 'device-hmac',
        ];
    }

    function mg_get_request_token(): string {
        $token = $_COOKIE['saas_token'] ?? ($_COOKIE['authToken'] ?? ($_COOKIE['mg_device_auth'] ?? ''));
        if ($token === '' && !empty($_SERVER['HTTP_AUTHORIZATION'])) {
            $token = trim(preg_replace('/^Bearer\s+/i', '', $_SERVER['HTTP_AUTHORIZATION']));
        }
        if ($token === '' && !empty($_SERVER['HTTP_X_AUTH_TOKEN'])) {
            $token = trim($_SERVER['HTTP_X_AUTH_TOKEN']);
        }
        if ($token === '' && !empty($_GET['token'])) {
            $token = trim($_GET['token']);
        }
        if ($token === '' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $rawBody = file_get_contents('php://input');
            if ($rawBody) {
                $parsed = json_decode($rawBody, true);
                if (is_array($parsed) && !empty($parsed['auth_token'])) {
                    $token = trim((string)$parsed['auth_token']);
                }
            }
        }
        return trim(urldecode((string)$token));
    }

    function mg_persist_device_cookie(array $user): void {
        if (headers_sent() || empty($user['tenant_id'])) return;
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443)
            || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
        $devToken = mg_generate_device_token(
            (int)($user['id'] ?? 1),
            (int)$user['tenant_id'],
            (string)($user['username'] ?? 'user'),
            (string)($user['role'] ?? 'admin')
        );
        if (empty($_COOKIE['mg_device_auth']) || $_COOKIE['mg_device_auth'] !== $devToken) {
            @setcookie('mg_device_auth', $devToken, [
                'expires'  => time() + (365 * 86400),
                'path'     => '/',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        if (empty($_COOKIE['currentTenantId']) || (int)$_COOKIE['currentTenantId'] !== (int)$user['tenant_id']) {
            @setcookie('currentTenantId', (string)((int)$user['tenant_id']), [
                'expires'  => time() + (365 * 86400),
                'path'     => '/',
                'secure'   => $isHttps,
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
        }
        if (empty($_COOKIE['session_active']) || $_COOKIE['session_active'] !== 'true') {
            @setcookie('session_active', 'true', [
                'expires'  => time() + (30 * 86400),
                'path'     => '/',
                'secure'   => $isHttps,
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
        }
    }

    /**
     * يرجع بيانات المستخدم الموثّق أو null.
     */
    function mg_authenticate_user(?PDO $pdo = null): ?array {
        $token = mg_get_request_token();

        // 0. فحص التوكن الموقع للجهاز (يعمل حتى لو انتهت جلسة PHP أثناء النوم أو الأوفلاين الطويل)
        if ($token !== '' && strpos($token, 'MGD1.') === 0) {
            $verified = mg_verify_device_token($token);
            if ($verified) {
                $verified = mg_verify_device_user_in_db($pdo, $verified);
                if ($verified) {
                    mg_persist_device_cookie($verified);
                    return $verified;
                }
            }
        }

        // 1. فحص التوكن في قاعدة البيانات جدول users
        if ($token !== '' && $pdo) {
            try {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE token = ? AND (token_expires_at IS NULL OR token_expires_at > NOW()) AND (status = 'active' OR status IS NULL) LIMIT 1");
                $stmt->execute([$token]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row && !empty($row['tenant_id'])) {
                    $user = [
                        'id'        => (int)$row['id'],
                        'tenant_id' => (int)$row['tenant_id'],
                        'username'  => (string)($row['username'] ?? ''),
                        'role'      => (string)($row['role'] ?? ($row['user_type'] ?? 'admin')),
                        'source'    => 'token',
                    ];
                    mg_persist_device_cookie($user);
                    return $user;
                }
            } catch (Exception $e) {
                error_log('mobile_auth_guard: token lookup failed: ' . $e->getMessage());
            }
        }

        // 2. جلسة PHP على السيرفر (موثوقة ومسجلة عند تسجيل الدخول)
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        if (!empty($_SESSION['user']['tenant_id']) && !empty($_SESSION['user']['id'])) {
            $user = [
                'id'        => (int)$_SESSION['user']['id'],
                'tenant_id' => (int)$_SESSION['user']['tenant_id'],
                'username'  => (string)($_SESSION['user']['username'] ?? ''),
                'role'      => (string)($_SESSION['user']['role'] ?? 'admin'),
                'source'    => 'session',
            ];
            mg_persist_device_cookie($user);
            return $user;
        }

        // 2.5 فحص كوكي المصادقة الدائمة للجهاز (mg_device_auth) عند انتهاء جلسة PHP أثناء الأوفلاين
        if (!empty($_COOKIE['mg_device_auth'])) {
            $verified = mg_verify_device_token((string)$_COOKIE['mg_device_auth']);
            if ($verified) {
                $verified = mg_verify_device_user_in_db($pdo, $verified);
                if ($verified) {
                    mg_persist_device_cookie($verified);
                    return $verified;
                }
            }
        }

        // 3. دعم الوضع المحلي الصارم فقط على 127.0.0.1 / ::1 (ممنوع منح admin تلقائياً لأي جهاز خارجي أو على Wi-Fi)
        if (mg_is_loopback_request()) {
            $fallbackTid = !empty($_COOKIE['currentTenantId']) && is_numeric($_COOKIE['currentTenantId']) ? (int)$_COOKIE['currentTenantId'] : 12;
            $fallbackUser = [
                'id'        => 9,
                'tenant_id' => $fallbackTid,
                'username'  => 'admin',
                'role'      => 'admin',
                'source'    => 'loopback-local',
            ];
            mg_persist_device_cookie($fallbackUser);
            return $fallbackUser;
        }

        return null;
    }

    /**
     * يرفض طلبات التعديل القادمة من نطاق مختلف (CSRF).
     */
    function mg_assert_same_origin(): void {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'GET' || $method === 'HEAD' || $method === 'OPTIONS') return;

        // فحص Sec-Fetch-Site في المتصفحات الحديثة لمنع طلبات cross-site حتى لو تم إخفاء Referer
        $secFetchSite = strtolower($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '');
        if ($secFetchSite === 'cross-site') {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => false,
                'error'   => 'تم رفض الطلب لانتهاك سياسة الأمان (Cross-Site Request Blocked).',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $origin = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
        if ($origin === '') {
            // إذا لم يرسل المتصفح Origin أو Referer في طلب تعديل غير محلي، نشترط ترويسة JSON/AJAX أو Sec-Fetch-Site آمن
            if (!mg_is_loopback_request() && !in_array($secFetchSite, ['same-origin', 'same-site', 'none'], true)) {
                $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? ($_SERVER['HTTP_CONTENT_TYPE'] ?? ''));
                if (strpos($contentType, 'application/json') === false && empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                    http_response_code(403);
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode([
                        'success' => false,
                        'error'   => 'تم رفض الطلب لعدم وجود ترويسة مصدر موثوقة (Missing Origin).',
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
            return;
        }

        $originHost = parse_url($origin, PHP_URL_HOST);
        $requestHost = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
        if (!$originHost || strcasecmp($originHost, $requestHost) !== 0) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => false,
                'error'   => 'تم رفض الطلب لأنه صادر من موقع غير مصرّح به.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    /**
     * نقطة الدخول الحارسة: تُرجع المستخدم الموثّق أو تحول فورياً لشاشة الدخول (login.php).
     *
     * @param ?PDO $pdo   اتصال قاعدة البيانات (قد يكون null في وضع الطوارئ/الأوفلاين)
     * @param bool $isApi true لطلبات AJAX (يرجع 401 JSON)، false للصفحة (تحويل لتسجيل الدخول)
     */
    function requireMobileAuth(?PDO $pdo, bool $isApi): array {
        // دعم بيئة سطر الأوامر (CLI) لتشغيل الاختبارات والصيانة التلقائية
        if (php_sapi_name() === 'cli') {
            return [
                'id'        => 9,
                'tenant_id' => 12,
                'username'  => 'CLI',
                'role'      => 'admin',
                'source'    => 'cli'
            ];
        }

        $user = mg_authenticate_user($pdo);

        if (!$user) {
            if (!headers_sent() && !empty($_COOKIE['mg_device_auth'])) {
                $isHttpsClr = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                    || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443)
                    || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
                @setcookie('mg_device_auth', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => $isHttpsClr, 'httponly' => true, 'samesite' => 'Lax']);
                @setcookie('session_active', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => $isHttpsClr, 'httponly' => false, 'samesite' => 'Lax']);
            }
            if ($isApi) {
                http_response_code(401);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode([
                    'success'       => false,
                    'auth_required' => true,
                    'error'         => 'انتهت جلسة الدخول أو غير مسجّل. يرجى تسجيل الدخول مرة أخرى للمتابعة.',
                ], JSON_UNESCAPED_UNICODE);
            } else {
                $scriptName = basename($_SERVER['SCRIPT_NAME'] ?? 'mobile-dashboard.php');
                $qs = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';
                $redirectUrl = $scriptName . $qs;
                header('Location: login.php?redirect=' . rawurlencode($redirectUrl));
            }
            exit;
        }

        if ($isApi) {
            mg_assert_same_origin();
        }

        // حوكمة SaaS الذرية المستقلة لإظهار/إخفاء الـ 20 منظومة (لابتوب لوحده ⇄ جوال لوحده)
        if (!$isApi && $pdo && !empty($user['tenant_id'])) {
            $scriptSlugMap = [
                'mobile-cashier.php' => 'cashier', 'mobile-takeed.php' => 'takeed',
                'mobile-makhzani.php' => 'makhzani', 'mobile-vansales.php' => 'vansales',
                'mobile-masroofy.php' => 'masroofy', 'mobile-siyolaty.php' => 'siyolaty',
                'mobile-governance-center.php' => 'governance', 'mobile-procurement.php' => 'procurement',
                'mobile-pricing.php' => 'pricing', 'mobile-fleet.php' => 'fleet',
                'mobile-pdc.php' => 'pdc', 'mobile-jv.php' => 'jv',
                'mobile-labor.php' => 'labor', 'mobile-projects.php' => 'projects',
                'mobile-mfg.php' => 'mfg', 'mobile-rentals.php' => 'rentals',
                'mobile-zakat.php' => 'zakat', 'mobile-schedule.php' => 'schedule',
                'mobile-crm.php' => 'crm', 'mobile-bookings.php' => 'bookings', 'mobile-store.php' => 'store'
            ];
            $smartNewSlugs = ['store','procurement','pricing','fleet','pdc','jv','labor','projects','mfg','rentals','zakat','schedule','crm','bookings'];
            $curScr = basename($_SERVER['SCRIPT_NAME'] ?? '');
            if (isset($scriptSlugMap[$curScr])) {
                $slug = $scriptSlugMap[$curScr];
                $ua = strtolower((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
                $pref = (string)($_COOKIE['magaiees_view_preference'] ?? '');
                $isMobDev = ($pref === 'mobile') || ($pref !== 'desktop' && preg_match('/android|iphone|ipad|ipod|mobile/i', $ua));
                try {
                    $stPm = $pdo->prepare("SELECT allowed_modules FROM tenant_package_matrix WHERE tenant_id = ? LIMIT 1");
                    $stPm->execute([(int)$user['tenant_id']]);
                    $rawMods = $stPm->fetchColumn();
                    $modsArr = $rawMods ? json_decode((string)$rawMods, true) : null;
                    if (is_array($modsArr)) {
                        $blocked = false;
                        if ($slug === 'store') {
                            $hasStoreCfg = in_array('store_opt_configured', $modsArr, true)
                                || in_array('mobile_store', $modsArr, true)
                                || in_array('desk_store', $modsArr, true);
                            if ($hasStoreCfg) {
                                $blocked = $isMobDev
                                    ? !in_array('mobile_store', $modsArr, true)
                                    : !in_array('desk_store', $modsArr, true);
                            }
                        } elseif ($isMobDev) {
                            $hasMobCfg = in_array('sys_opt_configured', $modsArr, true);
                            if (!$hasMobCfg) { foreach ($modsArr as $mk) { if (strpos((string)$mk, 'mobile_') === 0) { $hasMobCfg = true; break; } } }
                            $isSmartNew = in_array($slug, $smartNewSlugs, true);
                            $hasSmartCfg = in_array('sys_opt_configured', $modsArr, true) || count(array_intersect(array_map(function($s){ return 'mobile_' . $s; }, $smartNewSlugs), $modsArr)) > 0;
                            if ($isSmartNew) { $blocked = $hasSmartCfg && !in_array('mobile_' . $slug, $modsArr, true); }
                            else { $blocked = $hasMobCfg && !in_array('mobile_' . $slug, $modsArr, true); }
                        } else {
                            $hasDeskCfg = in_array('dual_platform_configured', $modsArr, true);
                            if (!$hasDeskCfg) { foreach ($modsArr as $mk) { if (strpos((string)$mk, 'desk_') === 0) { $hasDeskCfg = true; break; } } }
                            if ($hasDeskCfg && !in_array('desk_' . $slug, $modsArr, true)) $blocked = true;
                        }
                        if ($blocked) {
                            http_response_code(403);
                            header('Content-Type: text/html; charset=UTF-8');
                            $platLbl = $isMobDev ? 'الجوال 📱' : 'اللابتوب 💻';
                            $backUrl = $isMobDev ? 'mobile-dashboard.php' : 'system-options-hub.php';
                            echo '<!DOCTYPE html><html lang="ar" dir="rtl"><body style="background:#020617;color:#fff;font-family:Cairo,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;text-align:center;padding:24px"><div style="background:#0f172a;border:2px solid #ef4444;border-radius:20px;padding:26px;max-width:440px"><div style="font-size:2.4rem">🔒</div><h2 style="margin:10px 0">هذه المنظومة غير مفعّلة لمنصة ' . $platLbl . ' في SaaS</h2><p style="color:#94a3b8;font-size:.9rem;margin-bottom:16px">تم تخصيص صلاحية هذه الوحدة بشكل مستقل بين اللابتوب والجوال من لوحة SaaS المركزية.</p><a href="' . $backUrl . '" style="display:inline-block;background:#0284c7;color:#fff;padding:10px 20px;border-radius:12px;text-decoration:none;font-weight:900">↩ العودة للرئيسية</a></div></body></html>';
                            exit;
                        }
                    }
                } catch (Throwable $e) {}
            }
        }

        return $user;
    }
}
