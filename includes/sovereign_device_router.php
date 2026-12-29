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
            header('Accept-CH: Sec-CH-UA-Mobile, Sec-CH-UA-Platform, Sec-CH-UA-Model, Viewport-Width');
            header('Vary: User-Agent, Sec-CH-UA-Mobile, Viewport-Width', false);
        }
    }
}

if (!function_exists('mg_detect_device_class')) {
    /**
     * Returns 'mobile', 'tablet', or 'desktop' based on Client Hints + User-Agent.
     * Supports Foldables (iPhone Duo/Fold, Honor Magic V, Samsung Z Fold/Flip, Huawei Mate X/XT,
     * Xiaomi Mix Fold), Tablets (iPad Mini/Air/Pro, Honor Pad, Galaxy Tab, MatePad, Xiaomi Pad),
     * and Compact/Rugged Phones (Alcatel, Cat, Tecno, Infinix).
     */
    function mg_detect_device_class(): string {
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        $chMobile = trim((string)($_SERVER['HTTP_SEC_CH_UA_MOBILE'] ?? ''));
        $chPlatform = strtolower(trim((string)($_SERVER['HTTP_SEC_CH_UA_PLATFORM'] ?? ''), " \t\n\r\0\x0B\"'"));
        $chModel = strtolower(trim((string)($_SERVER['HTTP_SEC_CH_UA_MODEL'] ?? ''), " \t\n\r\0\x0B\"'"));

        // 1. Explicit tablet detection (iPad, Honor Pad, MatePad, Galaxy Tab, Xiaomi Pad, Android Tablet without Mobile)
        $isTabletUa = (bool)preg_match('/(ipad|tablet|playbook|silk|matepad|honorpad|sm-t\d+|sm-x\d+|mediapad|lenovo tab|mi pad|redmi pad)|(android(?!.*mobile))/i', $ua)
            || (bool)preg_match('/(ipad|tab|pad)/i', $chModel);
        if ($isTabletUa) {
            return 'tablet';
        }

        // 2. Explicit phone/foldable/mobile detection via Client Hints or UA
        if ($chMobile === '?1' || $chPlatform === 'ios') {
            return 'mobile';
        }
        if ($chPlatform === 'android' || $chPlatform === 'harmonyos') {
            return stripos($ua, 'mobile') !== false ? 'mobile' : 'tablet';
        }
        if (preg_match('/(iphone|ipod|android.*mobile|windows phone|blackberry|iemobile|opera mini|mobile|mobi|samsungbrowser|huawei|honor|harmonyos|xiaomi|redmi|poco|oppo|vivo|oneplus|pixel|realme|infinix|tecno|alcatel|tcl|cat s\d+|fold|flip|magic v|mate x)/i', $ua)) {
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
     * Persists explicit user UI mode choice (`desktop`, `mobile`, or '' to clear).
     * Permanent 1-year cookie: once user taps Laptop or Mobile on their device,
     * that choice stays locked across reloads, links, and browser restarts until
     * they explicitly switch back.
     */
    function mg_set_session_ui_mode(string $mode): void {
        if (headers_sent()) return;
        $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
            || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

        // Always retire legacy view cookie so mg_session_ui_mode is the single canonical source of truth
        @setcookie('magaiees_view_preference', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => false,
            'samesite' => 'Lax',
        ]);

        if ($mode === 'desktop' || $mode === 'mobile') {
            @setcookie('mg_session_ui_mode', $mode, [
                'expires'  => time() + 31536000, // Persistent 1-year lock until user explicitly switches back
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

if (!function_exists('mg_resolve_target_ui_mode')) {
    /**
     * Resolves canonical target UI ('desktop' or 'mobile'):
     * 1. Saved explicit user preference ALWAYS wins permanently until switched back.
     * 2. If no saved preference exists, auto-detects real device hardware dynamically.
     */
    function mg_resolve_target_ui_mode(): string {
        $saved = mg_get_session_ui_mode();
        if ($saved === 'desktop' || $saved === 'mobile') {
            return $saved;
        }
        $dev = mg_detect_device_class();
        return ($dev === 'mobile' || $dev === 'tablet') ? 'mobile' : 'desktop';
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
