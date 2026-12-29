<?php
/**
 * ═════════════════════════════════════════════════════════════════════════════
 * AL-SAYTARA ERP 2027 — Sovereign Atomic Dynamic Device Router
 * ═════════════════════════════════════════════════════════════════════════════
 * - Automatic dynamic hardware/client-hints detection on main entry URLs:
 *     * Phone / Mobile / Tablet -> mobile-dashboard.php
 *     * Laptop / Desktop PC     -> magaiees_unified_dashboard.php
 * - Zero 365-day stale cookie traps: manual switches use a session-scoped
 *   cookie (`mg_session_ui_mode=desktop|mobile`) that expires cleanly on
 *   session end or fresh entry via the main link (`dashboard.php`).
 * - Infinite redirect loop guard + safe query string preservation.
 */

if (!function_exists('mg_emit_device_client_hints')) {
    function mg_emit_device_client_hints(): void {
        if (!headers_sent()) {
            header('Accept-CH: Sec-CH-UA-Mobile, Sec-CH-UA-Platform, Sec-CH-UA-Model');
            header('Vary: User-Agent, Sec-CH-UA-Mobile', false);
        }
    }
}

if (!function_exists('mg_detect_device_class')) {
    /**
     * Returns 'mobile', 'tablet', or 'desktop' based on Client Hints + User-Agent.
     */
    function mg_detect_device_class(): string {
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        $chMobile = trim((string)($_SERVER['HTTP_SEC_CH_UA_MOBILE'] ?? ''));
        $chPlatform = strtolower(trim((string)($_SERVER['HTTP_SEC_CH_UA_PLATFORM'] ?? ''), " \t\n\r\0\x0B\"'"));

        // 1. Explicit tablet detection (iPad, Android Tablet without Mobile, Kindle/PlayBook)
        $isTabletUa = (bool)preg_match('/(ipad|tablet|playbook|silk)|(android(?!.*mobile))/i', $ua);
        if ($isTabletUa) {
            return 'tablet';
        }

        // 2. Explicit phone/mobile detection via Client Hints or UA
        if ($chMobile === '?1' || $chPlatform === 'ios') {
            return 'mobile';
        }
        if ($chPlatform === 'android') {
            return stripos($ua, 'mobile') !== false ? 'mobile' : 'tablet';
        }
        if (preg_match('/(iphone|ipod|android.*mobile|windows phone|blackberry|iemobile|opera mini|mobile|mobi|samsungbrowser|huawei|honor|harmonyos|xiaomi|redmi|poco|oppo|vivo|oneplus|pixel|realme|infinix|tecno)/i', $ua)) {
            return 'mobile';
        }

        // 3. Explicit desktop OS detection
        if (in_array($chPlatform, ['windows', 'macos', 'chrome os', 'linux'], true)
            || preg_match('/(windows nt|macintosh|x11; linux x86_64|x11; ubuntu|cros)/i', $ua)) {
            return 'desktop';
        }

        // Unknown / CLI fallback defaults to desktop
        return 'desktop';
    }
}

if (!function_exists('mg_set_session_ui_mode')) {
    /**
     * Sets a session-scoped UI mode override (`desktop`, `mobile`, or '' to clear).
     * Also expires any legacy 365-day `magaiees_view_preference` cookie to eliminate stale traps.
     */
    function mg_set_session_ui_mode(string $mode): void {
        if (headers_sent()) return;
        $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
            || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

        // Always expire legacy 1-year sticky cookie so clean visits auto-detect accurately
        @setcookie('magaiees_view_preference', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => false,
            'samesite' => 'Lax',
        ]);

        if ($mode === 'desktop' || $mode === 'mobile') {
            @setcookie('mg_session_ui_mode', $mode, [
                'expires'  => 0, // Session-only: never permanently traps future visits
                'path'     => '/',
                'secure'   => $isHttps,
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
            $_COOKIE['mg_session_ui_mode'] = $mode;
        } else {
            @setcookie('mg_session_ui_mode', '', [
                'expires'  => time() - 3600,
                'path'     => '/',
                'secure'   => $isHttps,
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
            unset($_COOKIE['mg_session_ui_mode']);
        }
    }
}

if (!function_exists('mg_get_session_ui_mode')) {
    function mg_get_session_ui_mode(): string {
        $m = strtolower(trim((string)($_COOKIE['mg_session_ui_mode'] ?? '')));
        return ($m === 'desktop' || $m === 'mobile') ? $m : '';
    }
}

if (!function_exists('mg_build_clean_query')) {
    /**
     * Preserves safe incoming query params while optionally adding/removing routing flags.
     */
    function mg_build_clean_query(array $add = [], array $remove = []): string {
        $params = $_GET;
        foreach ($remove as $k) {
            unset($params[$k]);
        }
        foreach ($add as $k => $v) {
            if ($v === null || $v === '') unset($params[$k]);
            else $params[$k] = $v;
        }
        return $params ? ('?' . http_build_query($params)) : '';
    }
}

if (!function_exists('mg_is_authenticated_cookie_present')) {
    function mg_is_authenticated_cookie_present(): bool {
        $hasToken = !empty($_COOKIE['saas_token']) || !empty($_COOKIE['authToken']) || !empty($_COOKIE['mg_device_auth']);
        $hasActive = (!empty($_COOKIE['session_active']) && $_COOKIE['session_active'] === 'true') || $hasToken;
        return $hasToken && $hasActive;
    }
}
