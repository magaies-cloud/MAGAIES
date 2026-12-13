<?php
/**
 * Flexible Dual-Provider SMS OTP Gateway Service (Primary + Automatic Backup Failover)
 * Supports:
 *  - datasoft    : DataSoft Bulk SMS System (https://www.datasoftsd.com/webacc.aspx)
 *  - traccar     : Traccar SMS Gateway (Android app using local SIM — free gateway)
 *  - smsgate     : SMSGate / capcom6 Android SMS Gateway (local or api.sms-gate.app)
 *  - twilio      : Twilio Programmable SMS REST API
 *  - custom_http : Any HTTP/REST SMS Gateway (Msegat, Taqnyat, Unifonic, local providers)
 *  - test_log    : Local test mode (records delivery in DB for SaaS Admin verification only)
 */
class SmsService {
    const SETTING_KEY = 'sms_otp_config';
    const TEST_LOG_KEY = 'sms_otp_test_logs';
    const SECRET_MASK = '********';

    public static function defaultConfig(): array {
        return [
            'enabled' => false,
            'provider' => 'datasoft',        // Primary provider
            'backup_provider' => 'none',     // Secondary SMS failover ('none' | 'traccar' | 'datasoft' | 'smsgate' | 'twilio' | 'custom_http' | 'test_log')
            'auto_failover' => true,         // Allow SMS as automatic failover if WhatsApp/Email fail
            'sender_id' => 'Magaiees',
            // DataSoft Bulk SMS (Sudan — https://www.datasoftsd.com/webacc.aspx)
            'datasoft_url' => 'https://www.datasoftsd.com/webacc.aspx',
            'datasoft_user' => '',
            'datasoft_pwd' => '',
            'datasoft_sender' => 'Magaiees',
            // Traccar SMS Gateway (Android app — free via SIM)
            'traccar_url' => '',
            'traccar_token' => '',
            // SMSGate (capcom6 Android SMS Gateway — local or cloud api.sms-gate.app)
            'smsgate_url' => 'https://api.sms-gate.app/3rdparty/v1/message',
            'smsgate_username' => '',
            'smsgate_password' => '',
            // Twilio
            'twilio_sid' => '',
            'twilio_token' => '',
            'twilio_from' => '',
            // Custom HTTP / REST API
            'custom_url' => '',
            'custom_method' => 'POST',
            'custom_content_type' => 'json',
            'custom_headers' => '',
            'custom_body_template' => '{"to":"{{phone}}","message":"{{message}}","sender":"{{sender}}","otp":"{{otp}}"}'
        ];
    }

    public static function getConfig(PDO $pdo): array {
        $defaults = self::defaultConfig();
        try {
            $stmt = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
            $stmt->execute([self::SETTING_KEY]);
            $raw = $stmt->fetchColumn();
            if ($raw) {
                $parsed = json_decode((string)$raw, true);
                if (is_array($parsed)) {
                    $cfg = array_merge($defaults, $parsed);
                    $cfg['enabled'] = !empty($cfg['enabled']);
                    $cfg['auto_failover'] = array_key_exists('auto_failover', $parsed) ? !empty($parsed['auto_failover']) : true;
                    return $cfg;
                }
            }
        } catch (\Throwable $e) {}
        return $defaults;
    }

    public static function getSafePublicConfig(PDO $pdo): array {
        $cfg = self::getConfig($pdo);
        return [
            'enabled' => !empty($cfg['enabled']),
            'provider' => (string)($cfg['provider'] ?? 'datasoft'),
            'backup_provider' => (string)($cfg['backup_provider'] ?? 'none'),
            'auto_failover' => !empty($cfg['auto_failover'])
        ];
    }

    public static function getAdminConfig(PDO $pdo): array {
        $cfg = self::getConfig($pdo);
        $secretFields = ['datasoft_pwd', 'traccar_token', 'smsgate_password', 'twilio_token'];
        $safe = $cfg;
        foreach ($secretFields as $sf) {
            $hasVal = trim((string)($cfg[$sf] ?? '')) !== '';
            $safe['has_' . $sf] = $hasVal;
            $safe[$sf] = $hasVal ? self::SECRET_MASK : '';
        }
        $safe['test_logs'] = self::getTestLogs($pdo);
        return $safe;
    }

    public static function saveConfig(PDO $pdo, array $input): array {
        $existing = self::getConfig($pdo);
        $defaults = self::defaultConfig();
        $allowedProviders = ['datasoft', 'traccar', 'smsgate', 'twilio', 'custom_http', 'test_log'];
        $provider = strtolower(trim((string)($input['provider'] ?? $existing['provider'] ?? 'datasoft')));
        if (!in_array($provider, $allowedProviders, true)) {
            $provider = 'datasoft';
        }

        $allowedBackups = array_merge(['none'], $allowedProviders);
        $backupProvider = strtolower(trim((string)($input['backup_provider'] ?? $existing['backup_provider'] ?? 'none')));
        if (!in_array($backupProvider, $allowedBackups, true) || $backupProvider === $provider) {
            $backupProvider = 'none';
        }

        $method = strtoupper(trim((string)($input['custom_method'] ?? $existing['custom_method'] ?? 'POST')));
        if (!in_array($method, ['POST', 'GET'], true)) $method = 'POST';

        $contentType = strtolower(trim((string)($input['custom_content_type'] ?? $existing['custom_content_type'] ?? 'json')));
        if (!in_array($contentType, ['json', 'form'], true)) $contentType = 'json';

        $secretFields = ['datasoft_pwd', 'traccar_token', 'smsgate_password', 'twilio_token'];
        $cfg = array_merge($defaults, [
            'enabled' => !empty($input['enabled']),
            'provider' => $provider,
            'backup_provider' => $backupProvider,
            'auto_failover' => array_key_exists('auto_failover', $input) ? !empty($input['auto_failover']) : !empty($existing['auto_failover']),
            'sender_id' => trim((string)($input['sender_id'] ?? $existing['sender_id'] ?? 'Magaiees')),
            'datasoft_url' => trim((string)($input['datasoft_url'] ?? $existing['datasoft_url'] ?? $defaults['datasoft_url'])),
            'datasoft_user' => trim((string)($input['datasoft_user'] ?? $existing['datasoft_user'] ?? '')),
            'datasoft_sender' => substr(trim((string)($input['datasoft_sender'] ?? $existing['datasoft_sender'] ?? 'Magaiees')), 0, 11),
            'traccar_url' => trim((string)($input['traccar_url'] ?? $existing['traccar_url'] ?? '')),
            'smsgate_url' => trim((string)($input['smsgate_url'] ?? $existing['smsgate_url'] ?? $defaults['smsgate_url'])),
            'smsgate_username' => trim((string)($input['smsgate_username'] ?? $existing['smsgate_username'] ?? '')),
            'twilio_sid' => trim((string)($input['twilio_sid'] ?? $existing['twilio_sid'] ?? '')),
            'twilio_from' => trim((string)($input['twilio_from'] ?? $existing['twilio_from'] ?? '')),
            'custom_url' => trim((string)($input['custom_url'] ?? $existing['custom_url'] ?? '')),
            'custom_method' => $method,
            'custom_content_type' => $contentType,
            'custom_headers' => trim((string)($input['custom_headers'] ?? $existing['custom_headers'] ?? '')),
            'custom_body_template' => trim((string)($input['custom_body_template'] ?? $existing['custom_body_template'] ?? $defaults['custom_body_template']))
        ]);

        foreach ($secretFields as $sf) {
            if (!array_key_exists($sf, $input)) {
                $cfg[$sf] = (string)($existing[$sf] ?? '');
                continue;
            }
            $incoming = trim((string)$input[$sf]);
            if ($incoming === self::SECRET_MASK || ($incoming === '' && !empty($input['keep_secrets']))) {
                $cfg[$sf] = (string)($existing[$sf] ?? '');
            } else {
                $cfg[$sf] = $incoming;
            }
        }

        $json = json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $stmt = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $stmt->execute([self::SETTING_KEY, $json]);
        return self::getAdminConfig($pdo);
    }

    public static function getTestLogs(PDO $pdo): array {
        try {
            $stmt = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
            $stmt->execute([self::TEST_LOG_KEY]);
            $raw = $stmt->fetchColumn();
            $arr = $raw ? json_decode((string)$raw, true) : [];
            return is_array($arr) ? $arr : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private static function appendTestLog(PDO $pdo, string $phone, string $message, string $purpose): void {
        try {
            $logs = self::getTestLogs($pdo);
            array_unshift($logs, [
                'time' => date('Y-m-d H:i:s'),
                'phone' => $phone,
                'purpose' => $purpose,
                'message' => $message
            ]);
            $logs = array_slice($logs, 0, 10);
            $json = json_encode($logs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $stmt = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmt->execute([self::TEST_LOG_KEY, $json]);
        } catch (\Throwable $e) {}
    }

    public static function formatPhoneE164(string $phone): string {
        $p = strtr(trim($phone), [
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9'
        ]);
        if (function_exists('normalizePhoneNumber')) {
            $p = normalizePhoneNumber($p);
        }
        $digits = preg_replace('/\D+/', '', $p);
        if (strpos($digits, '00') === 0) {
            $digits = substr($digits, 2);
        }
        // Normalize Sudan local 09xxxxxxxx / 01xxxxxxxx or 9-digit 9xxxxxxxx / 1xxxxxxxx -> 249...
        if (strlen($digits) === 10 && ($digits[0] === '0') && ($digits[1] === '9' || $digits[1] === '1')) {
            $digits = '249' . substr($digits, 1);
        } elseif (strlen($digits) === 9 && ($digits[0] === '9' || $digits[0] === '1')) {
            $digits = '249' . $digits;
        }
        if ($digits === '') return '';
        return '+' . $digits;
    }

    private static function mergeOverrideConfig(array $saved, ?array $override): array {
        if (!is_array($override)) return $saved;
        $merged = array_merge($saved, $override);
        foreach (['datasoft_pwd', 'traccar_token', 'smsgate_password', 'twilio_token'] as $sf) {
            $v = trim((string)($override[$sf] ?? ''));
            if ($v === '' || $v === self::SECRET_MASK) {
                $merged[$sf] = (string)($saved[$sf] ?? '');
            }
        }
        return $merged;
    }

    public static function sendOTP(PDO $pdo, string $phone, string $otp, string $purpose = 'التسجيل', ?array $overrideConfig = null, bool $forceAllow = false): array {
        $message = "منظومة السيطرة: رمز التحقق (OTP) لـ {$purpose} هو {$otp}. صالح لمدة 15 دقيقة، لا تشاركه مع أحد.";
        return self::sendMessage($pdo, $phone, $message, $otp, $purpose, $overrideConfig, $forceAllow);
    }

    public static function sendMessage(PDO $pdo, string $phone, string $message, string $otp = '', string $purpose = 'التحقق', ?array $overrideConfig = null, bool $forceAllow = false): array {
        try {
            $cfg = self::mergeOverrideConfig(self::getConfig($pdo), $overrideConfig);
            if (!$forceAllow && empty($cfg['enabled'])) {
                return ['success' => false, 'disabled' => true, 'error' => 'خدمة الرسائل النصية (SMS) غير مفعّلة حالياً من لوحة الإدارة.'];
            }

            $e164 = self::formatPhoneE164($phone);
            $plainDigits = ltrim($e164, '+');
            if (strlen($plainDigits) < 9) {
                return ['success' => false, 'permanent' => true, 'error' => 'رقم الهاتف غير مكتمل أو غير صالح لإرسال رسالة SMS.'];
            }

            $primary = strtolower(trim((string)($cfg['provider'] ?? 'datasoft')));
            $backup = strtolower(trim((string)($cfg['backup_provider'] ?? 'none')));

            $resPrimary = self::dispatchProvider($pdo, $primary, $cfg, $e164, $plainDigits, $message, $otp, $purpose);
            if (!empty($resPrimary['success'])) {
                return $resPrimary;
            }

            // Dual-Gateway Automatic Failover (e.g. DataSoft -> Traccar SMS Gateway or vice versa)
            if ($backup !== '' && $backup !== 'none' && $backup !== $primary && empty($overrideConfig['skip_backup'])) {
                $resBackup = self::dispatchProvider($pdo, $backup, $cfg, $e164, $plainDigits, $message, $otp, $purpose);
                if (!empty($resBackup['success'])) {
                    $resBackup['sms_backup_used'] = true;
                    $resBackup['primary_error'] = $resPrimary['error'] ?? '';
                    return $resBackup;
                }
                return [
                    'success' => false,
                    'provider' => $primary,
                    'backup_provider' => $backup,
                    'error' => ($resPrimary['error'] ?? 'فشل البوابة الأساسية') . ' | الاحتياطية (' . $backup . '): ' . ($resBackup['error'] ?? 'فشل')
                ];
            }

            return $resPrimary;
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'تعذر إرسال رسالة SMS: ' . $e->getMessage()];
        }
    }

    private static function dispatchProvider(PDO $pdo, string $provider, array $cfg, string $e164, string $plainDigits, string $message, string $otp, string $purpose): array {
        if ($provider === 'test_log') {
            self::appendTestLog($pdo, $e164, $message, $purpose);
            return [
                'success' => true,
                'verified_delivery' => true,
                'provider' => 'test_log',
                'test_mode' => true,
                'message' => 'تم تسجيل رسالة الـ SMS بنجاح في سجل الاختبار المحلي (لوحة الأدمن).'
            ];
        }
        if ($provider === 'datasoft') {
            return self::sendViaDataSoft($cfg, $plainDigits, $message);
        }
        if ($provider === 'traccar') {
            return self::sendViaTraccar($cfg, $e164, $message);
        }
        if ($provider === 'smsgate') {
            return self::sendViaSmsGate($cfg, $e164, $message);
        }
        if ($provider === 'twilio') {
            return self::sendViaTwilio($cfg, $e164, $message);
        }
        if ($provider === 'custom_http') {
            return self::sendViaCustomHttp($cfg, $e164, $plainDigits, $message, $otp);
        }
        return ['success' => false, 'error' => 'مزوّد الـ SMS المختار غير معروف: ' . $provider];
    }

    private static function execCurl(string $url, string $method, array $headers, $body = null, ?string $basicAuth = null): array {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'code' => 0, 'error' => 'إضافة cURL غير مفعّلة على السيرفر.', 'response' => ''];
        }
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_HTTPHEADER => $headers
        ];
        if (strtoupper($method) === 'POST') {
            $opts[CURLOPT_POST] = true;
            if ($body !== null) {
                $opts[CURLOPT_POSTFIELDS] = $body;
            }
        }
        if ($basicAuth !== null && $basicAuth !== '') {
            $opts[CURLOPT_USERPWD] = $basicAuth;
        }
        // Allow local LAN Android gateways with self-signed/plain HTTP cleanly
        $host = strtolower((string)(parse_url($url, PHP_URL_HOST) ?? ''));
        if ($host === 'localhost' || $host === '127.0.0.1' || preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/', $host)) {
            $opts[CURLOPT_SSL_VERIFYPEER] = false;
            $opts[CURLOPT_SSL_VERIFYHOST] = false;
        }
        curl_setopt_array($ch, $opts);
        $resp = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp === false || $err !== '') {
            return ['ok' => false, 'code' => $code, 'error' => $err ?: 'فشل الاتصال ببوابة الـ SMS.', 'response' => ''];
        }
        return ['ok' => ($code >= 200 && $code < 300), 'code' => $code, 'error' => '', 'response' => (string)$resp];
    }

    /**
     * DataSoft Bulk SMS System HTTP API
     * Endpoint: https://www.datasoftsd.com/webacc.aspx?user=...&pwd=...&smstext=...&Sender=...&Nums=249...
     * Output: OK | Invalid | rejected
     */
    private static function sendViaDataSoft(array $cfg, string $plainDigits, string $message): array {
        $baseUrl = trim((string)($cfg['datasoft_url'] ?? ''));
        if ($baseUrl === '') $baseUrl = 'https://www.datasoftsd.com/webacc.aspx';
        $user = trim((string)($cfg['datasoft_user'] ?? ''));
        $pwd = trim((string)($cfg['datasoft_pwd'] ?? ''));
        $sender = substr(trim((string)($cfg['datasoft_sender'] ?? $cfg['sender_id'] ?? 'Magaiees')), 0, 11);

        if ($user === '' || $pwd === '') {
            return ['success' => false, 'provider' => 'datasoft', 'error' => 'يرجى إدخال اسم المستخدم وكلمة المرور لبوابة DataSoft في لوحة الأدمن.'];
        }
        // DataSoft requires digits without '+' or '00', e.g. 2499xxxxxxxx
        $nums = ltrim(preg_replace('/\D+/', '', $plainDigits), '0');
        $sep = (strpos($baseUrl, '?') !== false) ? '&' : '?';
        $query = http_build_query([
            'user' => $user,
            'pwd' => $pwd,
            'smstext' => $message,
            'Sender' => $sender,
            'Nums' => $nums
        ], '', '&', PHP_QUERY_RFC3986);
        $url = rtrim($baseUrl, '?&') . $sep . $query;

        $res = self::execCurl($url, 'GET', ['Accept: text/plain, */*', 'Accept-Charset: utf-8']);
        $body = trim(strip_tags((string)$res['response']));
        $low = strtolower($body);

        if ($res['ok'] && ($low === 'ok' || strpos($low, 'ok') === 0)) {
            return ['success' => true, 'verified_delivery' => true, 'provider' => 'datasoft', 'gateway_response' => $body];
        }
        if (strpos($low, 'invalid') !== false) {
            return ['success' => false, 'provider' => 'datasoft', 'error' => 'بيانات دخول بوابة DataSoft (اسم المستخدم أو كلمة المرور) غير صحيحة (Invalid).'];
        }
        if (strpos($low, 'rejected') !== false) {
            return ['success' => false, 'provider' => 'datasoft', 'error' => 'رصيد النقاط في بوابة DataSoft غير كافٍ لإرسال الرسالة (rejected).'];
        }
        $snippet = trim(substr($body, 0, 180));
        return ['success' => false, 'provider' => 'datasoft', 'error' => $res['error'] ?: ("فشل إرسال DataSoft (HTTP {$res['code']})" . ($snippet !== '' ? ": {$snippet}" : ''))];
    }

    private static function sendViaTraccar(array $cfg, string $e164, string $message): array {
        $url = trim((string)($cfg['traccar_url'] ?? ''));
        $token = trim((string)($cfg['traccar_token'] ?? ''));
        if ($url === '') {
            return ['success' => false, 'provider' => 'traccar', 'error' => 'يرجى إدخال رابط بوابة Traccar SMS Gateway في لوحة الأدمن.'];
        }
        $payload = json_encode(['to' => $e164, 'message' => $message], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $headers = ['Content-Type: application/json; charset=UTF-8', 'Accept: application/json'];
        if ($token !== '') {
            $headers[] = 'Authorization: ' . $token;
        }
        $res = self::execCurl($url, 'POST', $headers, $payload);
        if ($res['ok']) {
            return ['success' => true, 'verified_delivery' => true, 'provider' => 'traccar'];
        }
        $snippet = trim(substr((string)$res['response'], 0, 180));
        return ['success' => false, 'provider' => 'traccar', 'error' => $res['error'] ?: ("فشل بوابة Traccar (HTTP {$res['code']})" . ($snippet !== '' ? ": {$snippet}" : ''))];
    }

    private static function sendViaSmsGate(array $cfg, string $e164, string $message): array {
        $url = trim((string)($cfg['smsgate_url'] ?? ''));
        if ($url === '') $url = 'https://api.sms-gate.app/3rdparty/v1/message';
        $user = trim((string)($cfg['smsgate_username'] ?? ''));
        $pass = trim((string)($cfg['smsgate_password'] ?? ''));
        if ($user === '' || $pass === '') {
            return ['success' => false, 'provider' => 'smsgate', 'error' => 'يرجى إدخال اسم المستخدم وكلمة المرور لتطبيق SMSGate في لوحة الأدمن.'];
        }
        $payload = json_encode([
            'message' => $message,
            'phoneNumbers' => [$e164]
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $headers = ['Content-Type: application/json; charset=UTF-8', 'Accept: application/json'];
        $res = self::execCurl($url, 'POST', $headers, $payload, $user . ':' . $pass);
        if ($res['ok']) {
            return ['success' => true, 'verified_delivery' => true, 'provider' => 'smsgate'];
        }
        $snippet = trim(substr((string)$res['response'], 0, 180));
        return ['success' => false, 'provider' => 'smsgate', 'error' => $res['error'] ?: ("فشل بوابة SMSGate (HTTP {$res['code']})" . ($snippet !== '' ? ": {$snippet}" : ''))];
    }

    private static function sendViaTwilio(array $cfg, string $e164, string $message): array {
        $sid = trim((string)($cfg['twilio_sid'] ?? ''));
        $token = trim((string)($cfg['twilio_token'] ?? ''));
        $from = trim((string)($cfg['twilio_from'] ?? ''));
        if ($sid === '' || $token === '' || $from === '') {
            return ['success' => false, 'provider' => 'twilio', 'error' => 'يرجى استكمال بيانات Twilio (Account SID و Auth Token ورقم/اسم المرسل).'];
        }
        $url = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($sid) . '/Messages.json';
        $body = http_build_query(['To' => $e164, 'From' => $from, 'Body' => $message]);
        $headers = ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'];
        $res = self::execCurl($url, 'POST', $headers, $body, $sid . ':' . $token);
        if ($res['ok']) {
            return ['success' => true, 'verified_delivery' => true, 'provider' => 'twilio'];
        }
        $parsed = json_decode((string)$res['response'], true);
        $msg = is_array($parsed) && !empty($parsed['message']) ? (string)$parsed['message'] : ($res['error'] ?: "Twilio HTTP {$res['code']}");
        return ['success' => false, 'provider' => 'twilio', 'error' => 'فشل إرسال Twilio: ' . $msg];
    }

    private static function sendViaCustomHttp(array $cfg, string $e164, string $plainDigits, string $message, string $otp): array {
        $rawUrl = trim((string)($cfg['custom_url'] ?? ''));
        if ($rawUrl === '' || !preg_match('#^https?://#i', $rawUrl)) {
            return ['success' => false, 'provider' => 'custom_http', 'error' => 'يرجى إدخال رابط HTTP/HTTPS صحيح لبوابة الـ SMS المخصصة.'];
        }
        $sender = trim((string)($cfg['sender_id'] ?? 'Magaiees'));
        $method = strtoupper(trim((string)($cfg['custom_method'] ?? 'POST')));
        $ctype = strtolower(trim((string)($cfg['custom_content_type'] ?? 'json')));

        $url = strtr($rawUrl, [
            '{{phone}}' => rawurlencode($e164),
            '{{phone_no_plus}}' => rawurlencode($plainDigits),
            '{{message}}' => rawurlencode($message),
            '{{otp}}' => rawurlencode($otp),
            '{{sender}}' => rawurlencode($sender)
        ]);

        $headers = ['Accept: application/json, text/plain, */*'];
        $rawHeaders = trim((string)($cfg['custom_headers'] ?? ''));
        $hasContentType = false;
        if ($rawHeaders !== '') {
            $decodedH = json_decode($rawHeaders, true);
            if (is_array($decodedH)) {
                foreach ($decodedH as $hk => $hv) {
                    if (strtolower((string)$hk) === 'content-type') $hasContentType = true;
                    $headers[] = trim((string)$hk) . ': ' . trim((string)$hv);
                }
            } else {
                foreach (preg_split('/\r?\n/', $rawHeaders) as $line) {
                    $line = trim($line);
                    if ($line === '' || strpos($line, ':') === false) continue;
                    if (stripos($line, 'content-type:') === 0) $hasContentType = true;
                    $headers[] = $line;
                }
            }
        }

        $body = null;
        if ($method === 'POST') {
            $tpl = trim((string)($cfg['custom_body_template'] ?? ''));
            if ($tpl === '') {
                $tpl = '{"to":"{{phone}}","message":"{{message}}","sender":"{{sender}}","otp":"{{otp}}"}';
            }
            if ($ctype === 'json') {
                if (!$hasContentType) $headers[] = 'Content-Type: application/json; charset=UTF-8';
                $esc = function(string $v): string {
                    $j = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    return substr((string)$j, 1, -1);
                };
                $body = strtr($tpl, [
                    '{{phone}}' => $esc($e164),
                    '{{phone_no_plus}}' => $esc($plainDigits),
                    '{{message}}' => $esc($message),
                    '{{otp}}' => $esc($otp),
                    '{{sender}}' => $esc($sender)
                ]);
            } else {
                if (!$hasContentType) $headers[] = 'Content-Type: application/x-www-form-urlencoded';
                $body = strtr($tpl, [
                    '{{phone}}' => rawurlencode($e164),
                    '{{phone_no_plus}}' => rawurlencode($plainDigits),
                    '{{message}}' => rawurlencode($message),
                    '{{otp}}' => rawurlencode($otp),
                    '{{sender}}' => rawurlencode($sender)
                ]);
            }
        }

        $res = self::execCurl($url, $method, $headers, $body);
        if ($res['ok']) {
            return ['success' => true, 'verified_delivery' => true, 'provider' => 'custom_http', 'gateway_response' => substr((string)$res['response'], 0, 200)];
        }
        $snippet = trim(substr((string)$res['response'], 0, 180));
        return ['success' => false, 'provider' => 'custom_http', 'error' => $res['error'] ?: ("فشل بوابة الـ SMS المخصصة (HTTP {$res['code']})" . ($snippet !== '' ? ": {$snippet}" : ''))];
    }
}
