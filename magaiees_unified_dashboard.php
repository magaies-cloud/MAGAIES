<?php if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); } ?>
<?php
// ═════════════════════════════════════════════════════════════════════
// 🌐 SOVEREIGN ATOMIC DEVICE ROUTER (Unified Link Architecture 2027)
// ═════════════════════════════════════════════════════════════════════
require_once __DIR__ . '/includes/sovereign_device_router.php';
mg_emit_device_client_hints();

$forceDesktop = isset($_GET['force_desktop']) && $_GET['force_desktop'] === '1';
$forceMobile  = isset($_GET['force_mobile']) && $_GET['force_mobile'] === '1';
$deviceClass  = mg_detect_device_class();
$sessionMode  = mg_get_session_ui_mode();

if ($forceMobile) {
    mg_set_session_ui_mode('mobile');
    $mq = mg_build_clean_query(['force_mobile' => '1'], ['force_desktop']);
    header("Location: mobile-dashboard.php{$mq}");
    exit;
}

if ($forceDesktop) {
    mg_set_session_ui_mode('desktop');
} elseif ($sessionMode === 'desktop') {
    // Permanently locked to Laptop mode (on Phone or Laptop) until user clicks Mobile Switcher
} elseif ($sessionMode === 'mobile') {
    $mq = mg_build_clean_query([], ['force_desktop', 'force_mobile']);
    header("Location: mobile-dashboard.php{$mq}");
    exit;
} elseif ($deviceClass !== 'desktop') {
    // No saved preference yet + Phone/Tablet -> auto-open Mobile view
    $mq = mg_build_clean_query([], ['force_desktop', 'force_mobile']);
    header("Location: mobile-dashboard.php{$mq}");
    exit;
}

if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}
$page_title = 'لوحة التحكم';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
<script src="js/lang.js?v=<?= @filemtime(__DIR__ . '/js/lang.js') ?: '2027' ?>"></script>
<script>
(function(){
    var l = localStorage.getItem('erp_lang') || 'ar';
    if(l==='en') {
        document.documentElement.setAttribute('dir','ltr');
        document.documentElement.setAttribute('lang','en');
    }
    try {
        var _ssoP = new URLSearchParams(window.location.search);
        if (_ssoP.has('sso_token')) {
            var _sTok = _ssoP.get('sso_token');
            localStorage.setItem('authToken', _sTok);
            localStorage.setItem('saas_token', _sTok);
            if (_ssoP.has('sso_user')) {
                var _rawU = _ssoP.get('sso_user');
                localStorage.setItem('user', _rawU);
                try {
                    var _pU = JSON.parse(_rawU);
                    if (_pU && _pU.tenant_id) {
                        var _sTid = String(_pU.tenant_id);
                        var _pTid = localStorage.getItem('magaies_last_active_tenant_id') || localStorage.getItem('currentTenantId') || '';
                        if (_pTid !== _sTid || _sTid !== '12') {
                            for (var _di = localStorage.length - 1; _di >= 0; _di--) {
                                var _dk = localStorage.key(_di);
                                if (!_dk || _dk === 'erp_theme' || _dk === 'erp_lang' || _dk === 'authToken' || _dk === 'saas_token' || _dk === 'user') continue;
                                if (/^(erp_|magaies_local_|magaies_cached_|magaies_mobile_offline_queue|magaies_offline_queue|magaies_dirty_keys|magaiees_state_v1|magaies_state_v1|sl_|tenant_\d+_)/.test(_dk) && _dk.indexOf('tenant_' + _sTid + '_') !== 0) localStorage.removeItem(_dk);
                            }
                        }
                        localStorage.setItem('currentTenantId', _sTid);
                        localStorage.setItem('magaies_last_active_tenant_id', _sTid);
                        document.cookie = "currentTenantId=" + encodeURIComponent(_sTid) + "; path=/; max-age=2592000; SameSite=Lax";
                        document.cookie = "mg_tenant_id=" + encodeURIComponent(_sTid) + "; path=/; max-age=2592000; SameSite=Lax";
                    }
                    if (_pU && _pU.subdomain) {
                        document.cookie = "currentSubdomain=" + encodeURIComponent(_pU.subdomain) + "; path=/; max-age=2592000; SameSite=Lax";
                    }
                    if (_pU && _pU.company_name) {
                        localStorage.setItem('companyName', _pU.company_name);
                    }
                } catch (e) {}
            }
            document.cookie = "session_active=true; path=/; max-age=2592000; SameSite=Lax";
            document.cookie = "saas_token=" + encodeURIComponent(_sTok) + "; path=/; max-age=2592000; SameSite=Lax";
            sessionStorage.setItem('session_active', 'true');
            sessionStorage.setItem('dashboard_unlocked', '1');
            _ssoP.delete('sso_token');
            _ssoP.delete('sso_user');
            var _cleanQ = _ssoP.toString();
            if (window.history && window.history.replaceState) {
                window.history.replaceState({}, document.title, window.location.pathname + (_cleanQ ? '?' + _cleanQ : ''));
            }
        }
    } catch (e) {}
    var _earlyTok = localStorage.getItem('authToken') || localStorage.getItem('saas_token');
    var _isLocalHost = (location.hostname === 'localhost' || location.hostname === '127.0.0.1');
    if (!_earlyTok || _earlyTok === 'magaiees-direct-access-token') {
        if (!_isLocalHost) {
            localStorage.removeItem('authToken');
            localStorage.removeItem('saas_token');
            window.location.replace('login.php');
        }
    }
    // Sovereign Atomic Device Check (Session-Only Override — Zero Stale 365-Day Trap)
    var ua = navigator.userAgent || '';
    var isTouch = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0);
    // Desktop OS detection matches sovereign-device-bridge-2027.js: touch-screen Windows/ChromeOS laptops stay on Laptop UI,
    // while iPadOS (Macintosh UA + multi-touch) is still treated as a tablet.
    var isMacDesktop = /Macintosh/i.test(ua) && !(navigator.maxTouchPoints > 1);
    var isLaptopOrPC = (isMacDesktop || /Windows NT|X11; Linux x86_64|CrOS/i.test(ua)) && !/Android|iPhone|iPad|iPod|Mobile/i.test(ua);
    var params = new URLSearchParams(window.location.search);
    var sessCookieMatch = document.cookie.match(/(?:^|;\s*)mg_session_ui_mode=(desktop|mobile)(?:;|$)/);
    var sessMode = (sessCookieMatch ? sessCookieMatch[1] : '') || (function(){ try { return sessionStorage.getItem('mg_session_ui_mode') || ''; } catch(_) { return ''; } })();

    if (params.get('force_desktop') === '1') {
        document.cookie = 'mg_session_ui_mode=desktop; path=/; max-age=31536000; SameSite=Lax';
        try { sessionStorage.setItem('mg_session_ui_mode', 'desktop'); localStorage.removeItem('magaiees_view_preference'); } catch(_) {}
    } else if (params.get('force_mobile') === '1') {
        document.cookie = 'mg_session_ui_mode=mobile; path=/; max-age=31536000; SameSite=Lax';
        try { sessionStorage.setItem('mg_session_ui_mode', 'mobile'); } catch(_) {}
        window.location.replace('mobile-dashboard.php?force_mobile=1');
    } else if (!isLaptopOrPC && sessMode !== 'desktop') {
        var screenWidth = window.innerWidth || document.documentElement.clientWidth || screen.width;
        var isMobile = /Mobile|Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Samsung|Huawei|Honor|HarmonyOS|Xiaomi|POCO|Redmi|OPPO|vivo|OnePlus|Pixel/i.test(ua) || (isTouch && screenWidth <= 820);
        if (isMobile) {
            window.location.replace('mobile-dashboard.php');
        }
    }
})();
function switchToMobileEdition() {
    if (window.MgSovereignDeviceBridge) { window.MgSovereignDeviceBridge.switchToMobile(); return; }
    document.cookie = 'mg_session_ui_mode=mobile; path=/; max-age=31536000; SameSite=Lax';
    try { sessionStorage.setItem('mg_session_ui_mode', 'mobile'); localStorage.removeItem('magaiees_view_preference'); } catch(_) {}
    window.location.href = 'mobile-dashboard.php?force_mobile=1';
}
</script>

<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes, viewport-fit=cover">
    
    <!-- PWA & Native Standalone Configuration (v221 Instant Desktop Install + Large Sparkling Icon) -->
    <script>window.addEventListener('beforeinstallprompt',function(e){e.preventDefault();window.__magaiesDeferredPwaPrompt=e;});</script>
    <link rel="manifest" href="manifest-live.php?v=2027_24k_v13">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="السيطرة">
    <link rel="apple-touch-icon" sizes="180x180" href="assets/logo_obsidian_24k_192.png?v=2027_24k_v13">
    <link rel="icon" type="image/png" sizes="192x192" href="assets/logo_obsidian_24k_192.png?v=2027_24k_v13">
    <link rel="icon" type="image/png" sizes="256x256" href="assets/logo_obsidian_24k_256.png?v=2027_24k_v13">
    <link rel="icon" type="image/png" sizes="512x512" href="assets/logo_obsidian_24k.png?v=2027_24k_v13">
    <link rel="icon" type="image/x-icon" href="assets/logo_obsidian_24k.ico?v=2027_24k_v13">
    <link rel="shortcut icon" href="assets/logo_obsidian_24k.ico?v=2027_24k_v13">
    <meta name="theme-color" content="#000000">
    <script src="js/saytara-auto-install-2027.js?v=2027_01_01_v231c" defer></script>

    <link rel="stylesheet" href="css/local-fonts.css?v=2027">
    <title>السيطرة ERP - التحكم المتكاملة | الشاشة العالمية الموحدة</title>
    <link rel="stylesheet" href="css/tailwind.min.css">
    <style>.text-\[10\.5px\]{font-size:10.5px}</style>
    <link rel="preload" href="css/design-system.css?v=20260723_v14" as="style">
    <link rel="stylesheet" href="css/design-system.css?v=20260723_v14">
    <link rel="stylesheet" href="css/theme.css?v=<?php echo file_exists('css/theme.css') ? filemtime('css/theme.css') : '12'; ?>">
    <link rel="stylesheet" href="css/components.css?v=20260723_v14">
    <link rel="stylesheet" href="css/unified-brain.css?v=<?= @filemtime(__DIR__ . '/css/unified-brain.css') ?: '2027' ?>">
    <script src="js/pwa-manager.js?v=2027_01_01_v231" defer></script>
    <script defer src="js/vendor/chart.umd.min.js"></script>
<link rel="stylesheet" href="css/screens/magaiees_unified_dashboard-s1.css?v=<?= @filemtime(__DIR__ . '/css/screens/magaiees_unified_dashboard-s1.css') ?: '2027' ?>">
    <link rel="stylesheet" id="magaies-dashboard-core-css" href="css/screens/dashboard-core-2027.css?v=<?= @filemtime(__DIR__ . '/css/screens/dashboard-core-2027.css') ?: '2027' ?>">
    
    <link rel="stylesheet" href="css/all.min.css?v=2027">

    <link rel="stylesheet" id="dashboard-purchase-constitution-2027-style" href="css/screens/magaiees_unified_dashboard-s2.css?v=<?= @filemtime(__DIR__ . '/css/screens/magaiees_unified_dashboard-s2.css') ?: '2027' ?>">
</head>
<body>

    <!-- Ambient Animated Background -->
    <div class="ambient-bg">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
    </div>

    <div class="dash-main">

        <!-- Unified Premium Header -->
                <?php $header_theme_class = 'header-theme-dashboard'; ?>
        <?php include 'includes/header.php'; ?>

        <div id="market-broker-ticker-wrap" style="display:flex;flex-direction:column;gap:1px;margin:0;">
            <div class="mkt-broker-row" id="market-broker-offers-row">
                <div style="flex:1;min-width:0;display:flex;align-items:center;overflow:hidden;position:relative;direction:rtl;">
                    <div id="market-broker-ticker-track"></div>
                </div>
                <button type="button" onclick="openMarketBrokerQuickPostModal('offer')" title="تحكم شريط العروض العلوي: جدول العروض + إضافة عرض سعر + السرعة + القفل" style="width:15px;height:15px;min-width:15px;padding:0;border-radius:3px;background:#0f4c3a;color:#ffffff!important;-webkit-text-fill-color:#ffffff!important;border:1px solid rgba(245,208,97,0.45);font-size:8.5px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;z-index:6;">🎛️</button>
            </div>
            <div class="mkt-broker-row" id="market-broker-orders-row" style="padding:0 !important;gap:0 !important;">
                <div style="flex:1;min-width:0;display:flex;align-items:center;overflow:hidden;position:relative;direction:rtl;">
                    <div id="market-broker-orders-track"></div>
                </div>
                <button type="button" onclick="openMarketBrokerQuickPostModal('order')" title="تحكم شريط الطلبات السفلي: جدول الطلبات + إضافة طلب شراء + السرعة + القفل" style="width:15px;height:15px;min-width:15px;margin:0 3px;padding:0;border-radius:3px;background:#1e293b;color:#ffffff!important;-webkit-text-fill-color:#ffffff!important;border:1px solid rgba(255,255,255,0.3);font-size:8.5px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;z-index:6;">🎛️</button>
            </div>
        </div>

        <!-- Ultra Premium World-Class 2-Row Command Matrix (Screens + Customize(12) + 12 Equal Luminous Shortcuts = 14 Equal Cells in 2 Rows of 7) -->
        <div class="glass-panel" id="qa-bar-container" style="margin-bottom: 14px; position: relative;" oncontextmenu="if(!event.target.closest('button, a')){ openQACustomizer(event); return false; }">
            <!-- 1. Screens Master Button -->
            <button id="screens-dropdown-btn" onclick="toggleScreensDropdown(event)" class="qa-master-btn qa-ribbon-btn" style="--btn-border-color: #a855f7; --btn-glow-color: rgba(168, 85, 247, 0.55); border-bottom: 3.5px solid #a855f7 !important;">
                <span class="btn-text" style="color: #fff;">الشاشات</span>
                <i class="fa-solid fa-chevron-down" id="screens-chevron" style="font-size: 0.72rem; transition: transform 0.3s ease; color: #c084fc;"></i>
            </button>

            <!-- 2. Customize (12) Master Button -->
            <button onclick="openQACustomizer(event)" class="qa-master-btn qa-ribbon-btn" style="--btn-border-color: #f59e0b; --btn-glow-color: rgba(245, 158, 11, 0.55); border-bottom: 3.5px solid #f59e0b !important;" title="تخصيص الـ 12 زر في الصفين">
                <span class="btn-text" id="qa-customizer-btn-label" style="color: #ffffff;">تخصيص (12)</span>
            </button>

            <!-- 3. 12 Customizable Quick Action Buttons (5 in Row 1 + 7 in Row 2) -->
            <div id="qa-single-row-grid" style="display: contents;"></div>
        </div>

        <!-- Categorized Navigation Hub Bar ("تجميع حسب الاختصاصات") -->
        <div class="glass-panel" id="category-hubs-container" style="display: none !important; padding: 14px 18px; border-radius: 18px; border: 1.5px solid rgba(56, 189, 248, 0.25); background: linear-gradient(135deg, rgba(15, 23, 42, 0.9), rgba(30, 41, 59, 0.8)); margin-bottom: 14px; position: relative;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                <div style="font-weight: 900; font-size: 0.9rem; color: #38bdf8; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-layer-group text-sky-400" style="font-size: 1.1rem;"></i> الشاشات والتقارير مجمعة حسب الاختصاص والقطاع 📂
                    <span style="font-size: 0.72rem; font-weight: 700; color: #94a3b8; margin-right: 6px;">(اختر أي تخصص لتنسدل لك قائمه المخصصة فوراً)</span>
                </div>
            </div>
            
            <!-- 7 Domain Specialty Buttons Grid -->
            <div id="category-hubs-grid" style="display: flex; gap: 10px; width: 100%; overflow-x: auto; padding-bottom: 8px; scrollbar-width: none; -ms-overflow-style: none;">
                <!-- Rendered dynamically by renderCategoryHubs() -->
            </div>
        </div>

        <!-- Floating Popover Container for Domain Dropdowns -->
        <div id="category-dropdown-popover" style="display: none; position: fixed; width: 380px; max-width: 94vw; background: var(--bg-color, #070a12) !important; border: 2px solid #38bdf8; border-radius: 18px; box-shadow: 0 25px 95px rgba(0,0,0,0.99), 0 0 45px rgba(56, 189, 248, 0.55); z-index: 999999; padding: 14px; direction: rtl;">
            <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 8px; margin-bottom: 10px; border-bottom: 1px solid rgba(255,255,255,0.12);">
                <div id="cat-popover-title" style="font-size: 0.95rem; font-weight: 900; color: #38bdf8; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-briefcase"></i> قائمة الاختصاص
                </div>
                <button onclick="closeCategoryDropdown()" style="background: rgba(248, 113, 113, 0.25); border: 1.5px solid #f87171; color: #f87171; border-radius: 10px; padding: 4px 12px; font-size: 0.82rem; font-weight: 900; cursor: pointer; display: flex; align-items: center; gap: 4px; transition: all 0.2s;" onmouseover="this.style.background='rgba(248,113,113,0.4)';" onmouseout="this.style.background='rgba(248,113,113,0.25)';">
                    <span>إغلاق</span> &times;
                </button>
            </div>
            <div id="cat-popover-list" style="max-height: 420px; overflow-y: auto; display: flex; flex-direction: column; gap: 8px; padding-left: 4px;">
                <!-- Rendered via JS -->
            </div>
        </div>

        <!-- 100% OPAQUE Floating Popover Menu for Uncustomized Screens (Zero Transparency, Covers Top Bar) -->
        <div id="screens-dropdown-menu" style="display: none; position: fixed; width: 500px; max-width: 96vw; background: var(--bg-color, #070a12) !important; border: 2px solid #a855f7; border-radius: 18px; box-shadow: 0 25px 95px rgba(0,0,0,0.99), 0 0 45px rgba(168, 85, 247, 0.55); z-index: 999999; padding: 14px; direction: rtl;">
            <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 8px; margin-bottom: 8px; border-bottom: 1px solid rgba(255,255,255,0.12);">
                <div style="font-size: 0.98rem; font-weight: 900; color: #c084fc; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-desktop" style="font-size: 1.1rem; color: #a855f7;"></i> بقية الشاشات (غير المخصصة)
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span id="screens-count-badge" style="background: rgba(168, 85, 247, 0.35); color: #e9d5ff; border: 1px solid #c084fc; font-size: 0.75rem; padding: 2px 10px; border-radius: 10px; font-weight: 900;">0</span>
                    <button onclick="toggleScreensDropdown(event)" style="background: rgba(248, 113, 113, 0.25); border: 1.5px solid #f87171; color: #f87171; border-radius: 10px; padding: 5px 14px; font-size: 0.88rem; font-weight: 900; cursor: pointer; transition: all 0.2s ease; box-shadow: 0 4px 12px rgba(248,113,113,0.3); display: flex; align-items: center; gap: 6px;" title="إغلاق القائمة" onmouseover="this.style.background='rgba(248,113,113,0.4)'; this.style.transform='scale(1.05)';" onmouseout="this.style.background='rgba(248,113,113,0.25)'; this.style.transform='scale(1)';">
                        <span>إغلاق</span>
                        <i class="fa-solid fa-xmark" style="font-size: 1rem;"></i>
                    </button>
                </div>
            </div>
            <div style="margin-bottom: 8px;">
                <input type="text" id="screens-search-input" oninput="filterScreensDropdown()" placeholder="🔍 ابحث عن أي شاشة..." style="width: 100%; box-sizing: border-box; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.22); border-radius: 8px; padding: 6px 12px; color: #fff; font-size: 0.82rem; font-family: 'Tajawal', sans-serif; outline: none;">
            </div>
            
            <!-- Compact Sorting Controls Bar -->
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; gap: 6px; background: rgba(255,255,255,0.03); padding: 4px 10px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.08);">
                <div style="font-size: 0.75rem; font-weight: 800; color: #c084fc; display: flex; align-items: center; gap: 5px;">
                    <i class="fa-solid fa-arrow-down-short-wide"></i> ترتيب:
                </div>
                <div style="display: flex; gap: 4px;">
                    <button onclick="sortScreensDropdown('default')" id="sort-btn-default" style="background: rgba(168, 85, 247, 0.35); border: 1px solid #c084fc; color: #ffffff; font-size: 0.72rem; font-weight: 800; padding: 3px 10px; border-radius: 6px; cursor: pointer; transition: all 0.2s ease;">الافتراضي</button>
                    <button onclick="sortScreensDropdown('alphabetical')" id="sort-btn-alphabetical" style="background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.15); color: #94a3b8; font-size: 0.72rem; font-weight: 800; padding: 3px 10px; border-radius: 6px; cursor: pointer; transition: all 0.2s ease;">أبجديًا (أ-ي)</button>
                    <button onclick="sortScreensDropdown('category')" id="sort-btn-category" style="background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.15); color: #94a3b8; font-size: 0.72rem; font-weight: 800; padding: 3px 10px; border-radius: 6px; cursor: pointer; transition: all 0.2s ease;">حسب الفئة</button>
                </div>
            </div>

            <div id="screens-dropdown-list" style="max-height: calc(100vh - 140px); overflow-y: auto; display: flex; flex-direction: column; gap: 8px; padding-left: 4px;">
                <!-- Rendered dynamically via JS -->
            </div>
        </div>

        <div id="new-unified-dashboard-design" class="space-y-5 pb-10">
            <!-- الشريط الموحد الشامل المثبت في الأعلى (الفترات الزمنية + العملة + الصرف + المحاور البروفيسور + الإيجاز الذكي في سطر واحد + 10 مؤشرات بخط مكبر وارتفاع أوضح) -->
            <!-- Dashboard sticky orange bar & harvest strip CSS loaded from cached css/screens/dashboard-core-2027.css -->
            <div id="exec-sticky-command-placeholder" style="display:none;height:60px;"></div>
            <div id="exec-sticky-command-bar">
                <div id="exec-summary-period-pills" class="flex items-center gap-1.5 shrink-0">
                    <button type="button" id="exec-golden-right-mic-btn" onclick="startLiveDashVoiceAdvisor()" class="exec-royal-action" style="width:38px;min-width:38px;padding:0!important;background:linear-gradient(135deg,#7c2d12,#dc2626);border:1.5px solid #fde047;color:#fff!important;" title="الحوار والأوامر الصوتية الفورية في يمين الشريط الذهبي"><svg width="16" height="16" viewBox="0 0 24 24" fill="none"><rect x="9" y="3" width="6" height="11" rx="3" fill="#fde047"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5v3.5M8.5 21h7" stroke="#ffffff" stroke-width="2.1" stroke-linecap="round"/></svg></button>
                    <button type="button" onclick="cycleExecutiveSummaryPeriod(0)" class="exec-period-pill active-period">اليوم</button>
                    <button type="button" onclick="cycleExecutiveSummaryPeriod(1)" class="exec-period-pill exec-period-extra">أسبوع</button>
                    <button type="button" onclick="cycleExecutiveSummaryPeriod(2)" class="exec-period-pill exec-period-extra">10 أيام</button>
                    <button type="button" onclick="cycleExecutiveSummaryPeriod(3)" class="exec-period-pill">شهر</button>
                    <button type="button" onclick="cycleExecutiveSummaryPeriod(4)" class="exec-period-pill exec-period-extra">3 شهور</button>
                    <button type="button" onclick="cycleExecutiveSummaryPeriod(5)" class="exec-period-pill exec-period-extra">6 شهور</button>
                    <button type="button" onclick="cycleExecutiveSummaryPeriod(6)" class="exec-period-pill exec-period-extra">9 شهور</button>
                    <button type="button" onclick="cycleExecutiveSummaryPeriod(7)" class="exec-period-pill">سنة</button>
                    <button type="button" id="exec-more-periods-btn" onclick="window.toggleExecExtraPeriodsMenu && window.toggleExecExtraPeriodsMenu(event,this)" class="exec-period-pill" title="الفترات الإضافية (أسبوع، 10 أيام، 3 شهور، 6 شهور، 9 شهور)" style="padding:0 10px;border-color:#38bdf8;">فترات ▾</button>
                    <button type="button" id="exec-branches-switch-btn" onclick="if(window.openGoldenBranchSwitcherModal){window.openGoldenBranchSwitcherModal();}else{window.location.href='branch-management.php';}" class="exec-royal-action" style="padding:4px 10px!important;background:linear-gradient(135deg,#1e293b,#334155);border:1.5px solid #fde047;color:#fef08a!important;-webkit-text-fill-color:#fef08a!important;cursor:pointer;" title="إدارة الفروع المستقلة والتنقل بينها والتقارير المجمعة">الفروع</button>
                    <button type="button" onclick="toggleCurrency()" id="currency-btn" class="exec-royal-action" style="padding:4px 10px!important;background:linear-gradient(135deg,#0c2461,#1e3a8a)!important;border:1.5px solid #fde047!important;color:#fde047!important;-webkit-text-fill-color:#fde047!important;" title="اضغط لتحويل كامل أرقام وبطاقات الشاشة لحظياً بين الجنيه والدولار"><span id="currency-btn-txt">جنيه</span></button>
                </div>

                <!-- حقل الكتابة والبحث والاستعلام الذكي الصافي في المنتصف تماماً (6 أزرار يميناً و6 أزرار يساراً بتوازن هندسي متماثل) -->
                <div id="exec-golden-search-wrap" style="flex:1 1 auto; width:auto; max-width:none; min-width:220px; position:relative; margin:0 6px; display:flex; align-items:center; align-self:center;">
                    <div id="exec-golden-search-box" class="holo-dramatic-search-box" style="display:flex; align-items:center; gap:6px; width:100%; height:44px; margin:auto 0; padding:0 9px; border-radius:12px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" style="flex-shrink:0;"><circle cx="11" cy="11" r="7" stroke="#0f172a" stroke-width="2.7"/><path d="M20 20l-4.2-4.2" stroke="#1e3a8a" stroke-width="2.7" stroke-linecap="round"/></svg>
                        <input id="dash-golden-instant-search" type="search" autocomplete="off" placeholder="" aria-label="حقل البحث والاستعلام الذكي" oninput="window.runGoldenInstantSearch && window.runGoldenInstantSearch(this.value, this)" onfocus="if(this.value.trim() && window.runGoldenInstantSearch)window.runGoldenInstantSearch(this.value, this)" onkeydown="if(event.key==='Escape'){var d=document.getElementById('dash-omni-search-pop');if(d)d.style.display='none';}else if(event.key==='Enter'&&window.openSmartOmniInquiry){window.openSmartOmniInquiry();}" style="width:100%; flex:1 1 auto; height:100%; background:transparent !important; border:none !important; outline:none !important; box-shadow:none !important; color:#000000 !important; -webkit-text-fill-color:#000000 !important; caret-color:#000000 !important; font-family:'Cairo','Tajawal',sans-serif !important; font-size:17px !important; font-weight:900 !important; min-height:0 !important; padding:0 5px !important;" />
                        <button type="button" id="omni-voice-mic-btn" class="omni-inner-hd-btn" onclick="window.startOmniVoiceDictation && window.startOmniVoiceDictation(this)" title="البحث الصوتي الفوري بالمايك" style="width:31px; height:31px; min-width:31px; min-height:31px !important; padding:0; border-radius:8px; background:linear-gradient(145deg,#991b1b,#dc2626); border:2px solid #450a0a; box-shadow:inset 0 0 0 1px #fde047, 0 1px 3px rgba(15,23,42,0.38); display:inline-flex; align-items:center; justify-content:center; cursor:pointer; flex-shrink:0;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none"><rect x="9" y="2.8" width="6" height="11.2" rx="3" fill="#fde047" stroke="#450a0a" stroke-width="0.8"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5v3.5M8.2 21h7.6" stroke="#ffffff" stroke-width="2.3" stroke-linecap="round"/></svg></button>
                        <button type="button" class="omni-inner-hd-btn" onclick="window.openSmartOmniInquiry && window.openSmartOmniInquiry()" title="استعلام فوري شامل" style="width:31px; height:31px; min-width:31px; min-height:31px !important; padding:0; border-radius:8px; background:linear-gradient(145deg,#1e3a8a,#0f172a); border:2px solid #020617; box-shadow:inset 0 0 0 1px #7dd3fc, 0 1px 3px rgba(15,23,42,0.38); display:inline-flex; align-items:center; justify-content:center; cursor:pointer; flex-shrink:0;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="#fde047" stroke-width="2.2"/><circle cx="11.5" cy="13.5" r="3" stroke="#7dd3fc" stroke-width="2.2"/><path d="M14 16l2.5 2.5" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round"/></svg></button>
                        <button type="button" class="omni-inner-hd-btn" onclick="window.openGoldenQrOcrScanner && window.openGoldenQrOcrScanner()" title="مسح QR أو إشعار بنكي بالذكاء الاصطناعي" style="width:31px; height:31px; min-width:31px; min-height:31px !important; padding:0; border-radius:8px; background:linear-gradient(145deg,#065f46,#022c22); border:2px solid #022c22; box-shadow:inset 0 0 0 1px #6ee7b7, 0 1px 3px rgba(15,23,42,0.38); display:inline-flex; align-items:center; justify-content:center; cursor:pointer; flex-shrink:0;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none"><rect x="3" y="3" width="7" height="7" rx="1.3" stroke="#fde047" stroke-width="2.3"/><rect x="14" y="3" width="7" height="7" rx="1.3" stroke="#fde047" stroke-width="2.3"/><rect x="3" y="14" width="7" height="7" rx="1.3" stroke="#fde047" stroke-width="2.3"/><path d="M14 14h3v3h-3zM18 18h3v3h-3zM18 14h3M14 18v3" stroke="#6ee7b7" stroke-width="2.3" stroke-linecap="round"/></svg></button>
                    </div>
                </div>

                <div id="exec-left-command-cluster" class="flex items-center gap-1.5 shrink-0">
                    <button type="button" id="exec-governance-center-btn" onclick="window.openGoldenGovernanceModal && window.openGoldenGovernanceModal()" class="exec-royal-action" style="padding:4px 9px!important;background:linear-gradient(135deg,#3b0764,#6d28d9);border:1.5px solid #c4b5fd;color:#fff!important;-webkit-text-fill-color:#fff!important;cursor:pointer;" title="مركز الحوكمة والرقابة وفصل المهام والسجل الرقابي">الحوكمة</button>
                    <button type="button" id="exec-offline-sync-btn" onclick="window.openGoldenOfflineSyncInspector && window.openGoldenOfflineSyncInspector()" class="exec-royal-action" style="padding:4px 9px!important;background:linear-gradient(135deg,#0c4a6e,#0284c7);border:1.5px solid #7dd3fc;color:#fff!important;-webkit-text-fill-color:#fff!important;cursor:pointer;" title="إدارة الاتصال الهجين وحالة المزامنة السحابية وسجل الأوفلاين"><span id="exec-offline-sync-txt">المزامنة</span></button>
                    <button type="button" id="exec-calm-pulse-badge" onclick="if(window.openExecutiveObligationsRadarModal){window.openExecutiveObligationsRadarModal(this);}" class="exec-royal-action" style="padding:4px 9px!important;background:linear-gradient(135deg,#065f46,#047857);border:1.5px solid #6ee7b7;color:#fff!important;-webkit-text-fill-color:#fff!important;cursor:pointer;" title="رادار الالتزامات والاستحقاقات وتواريخ السداد والتنبؤ بالمخاطر">التزام</button>
                    <button type="button" id="prof-zen-btn" onclick="toggleProfZenMode()" class="exec-royal-action" style="padding:4px 11px!important;background:linear-gradient(135deg,#4f46e5,#312e81);border:1.5px solid #c7d2fe;color:#fff!important;-webkit-text-fill-color:#fff!important;" title="وضع التركيز الهادئ: طي الأقسام السفلية لراحة العين">تركيز</button>
                    <button type="button" id="exec-smart-briefing-btn" onclick="if(window.openSmartExecutiveBriefingModal){window.openSmartExecutiveBriefingModal();}else{speakExecutiveDashboardBriefing();}" class="exec-royal-action" style="padding:4px 11px!important;background:linear-gradient(135deg,#581c87,#7e22ce);border:1.5px solid #f0abfc;color:#fff!important;-webkit-text-fill-color:#fff!important;" title="الإيجاز الذكي: ملخص تنفيذي مرئي وصوتي فوري لأداء المنشأة">إيجاز</button>
                    <span id="hdr-usd" style="display:none;"><?= number_format((float)($systemUsdRate ?? 5999), 0) ?></span>
                    <span id="hdr-rebar" style="display:none;">420,000</span>
                    <span id="hdr-rebar-unit" style="display:none;">ج.س</span>
                </div>
            </div>
            <script>
                (function(){
                    document.documentElement.classList.add('prof-ux-2027');
                    window.toggleProfZenMode = function() {
                        const z = document.documentElement.classList.toggle('prof-zen-mode');
                        const zb = document.getElementById('prof-zen-btn');
                        if (zb) zb.innerHTML = z ? 'الأقسام' : 'تركيز';
                    };
                    window.updateCalmPulseBadge = function() {
                        const cb = document.getElementById('exec-calm-pulse-badge');
                        if (!cb) return;
                        const liq = parseFloat(document.getElementById('strip-liq-amt')?.getAttribute('data-sdg') || '0') || 0;
                        const ap = parseFloat(document.getElementById('strip-ap-amt')?.getAttribute('data-sdg') || '0') || 0;
                        const ratio = ap > 0 ? (liq / ap) : (liq > 0 ? 2 : 1);
                        cb.textContent = 'التزام';
                        if (ratio >= 1.5) cb.style.background = 'linear-gradient(135deg,#065f46,#047857)';
                        else if (ratio >= 0.8) cb.style.background = 'linear-gradient(135deg,#b45309,#92400e)';
                        else cb.style.background = 'linear-gradient(135deg,#be123c,#881337)';
                    };
                    setTimeout(window.updateCalmPulseBadge, 200);
                })();
            </script>
            <script defer src="js/golden-omni-governance-2027.js?v=<?= @filemtime(__DIR__ . '/js/golden-omni-governance-2027.js') ?: '2027_omni1' ?>"></script>
            <div id="dash-today-harvest-strip" class="bento-card" style="padding: 12px 16px; border-radius: 18px; border: 1.5px solid rgba(56,189,248,0.45); background: linear-gradient(180deg, rgba(9,15,29,0.98) 0%, rgba(4,8,18,0.99) 100%); box-shadow: 0 18px 42px rgba(0,0,0,0.68), inset 0 1px 2px rgba(255,255,255,0.18);">
                <div class="exec-jewel-grid num-font">
                    <button type="button" onclick="openExecutiveKpiModal('sales')" class="inner-box exec-jewel-btn text-right cursor-pointer" style="--jewel-accent: #0284c7; --jewel-glow: rgba(56,189,248,0.78); --jewel-bg: linear-gradient(165deg, rgba(14,165,233,0.16), rgba(15,23,42,0.96));">
                        <span class="exec-jewel-lbl"><span>📈 المبيعات</span><small style="font-size:10px;color:#38bdf8;">مؤشر حي</small></span>
                        <strong class="exec-jewel-val text-amber-300" id="strip-sal-amt" data-sdg="0">0 <small class="exec-unit-tag">ج.س</small></strong>
                    </button>
                    <button type="button" onclick="openExecutiveKpiModal('purchases')" class="inner-box exec-jewel-btn text-right cursor-pointer" style="--jewel-accent: #d97706; --jewel-glow: rgba(245,158,11,0.75); --jewel-bg: linear-gradient(165deg, rgba(251,191,36,0.15), rgba(15,23,42,0.96));">
                        <span class="exec-jewel-lbl"><span>🛒 المشتريات</span><small style="font-size:10px;color:#fbbf24;">توريد</small></span>
                        <strong class="exec-jewel-val text-amber-300" id="strip-pur-amt" data-sdg="0">0 <small class="exec-unit-tag">ج.س</small></strong>
                    </button>
                    <button type="button" onclick="openExecutiveKpiModal('liquidity')" class="inner-box exec-jewel-btn text-right cursor-pointer" style="--jewel-accent: #059669; --jewel-glow: rgba(52,211,153,0.75); --jewel-bg: linear-gradient(165deg, rgba(52,211,153,0.16), rgba(15,23,42,0.96));">
                        <span class="exec-jewel-lbl"><span>💎 السيولة</span><small style="font-size:10px;color:#6ee7b7;">خزن وبنوك</small></span>
                        <strong class="exec-jewel-val text-emerald-300" id="strip-liq-amt" data-sdg="0">0 <small class="exec-unit-tag">ج.س</small></strong>
                    </button>
                    <button type="button" onclick="openExecutiveKpiModal('profit')" class="inner-box exec-jewel-btn text-right cursor-pointer" id="strip-prf-card" style="--jewel-accent: #15803d; --jewel-glow: rgba(16,185,129,0.8); --jewel-bg: linear-gradient(165deg, rgba(16,185,129,0.18), rgba(15,23,42,0.96));">
                        <span class="exec-jewel-lbl" id="strip-prf-lbl"><span>🏆 الأرباح</span><small style="font-size:10px;color:#4ade80;">صافي</small></span>
                        <strong class="exec-jewel-val text-emerald-400" id="strip-prf-amt" data-sdg="0">0 <small class="exec-unit-tag">ج.س</small></strong>
                    </button>
                    <button type="button" onclick="openExecutiveKpiModal('expenses')" class="inner-box exec-jewel-btn text-right cursor-pointer" style="--jewel-accent: #e11d48; --jewel-glow: rgba(244,63,94,0.75); --jewel-bg: linear-gradient(165deg, rgba(244,63,94,0.16), rgba(15,23,42,0.96));">
                        <span class="exec-jewel-lbl" id="strip-exp-lbl"><span>📉 المصروفات</span><small style="font-size:10px;color:#fda4af;">تشغيل</small></span>
                        <strong class="exec-jewel-val text-rose-300" id="strip-exp-amt" data-sdg="0">0 <small class="exec-unit-tag">ج.س</small></strong>
                    </button>
                    <button type="button" onclick="openExecutiveKpiModal('market_val')" title="القيمة السوقية للمخزون = تقييم البضاعة الفعلية في المخازن بسعر البيع اليوم (مطابق للتقارير المالية والمخزنية)" class="inner-box exec-jewel-btn text-right cursor-pointer" style="--jewel-accent: #1d4ed8; --jewel-glow: rgba(14,165,233,0.8); --jewel-bg: linear-gradient(165deg, rgba(14,165,233,0.16), rgba(15,23,42,0.96));">
                        <span class="exec-jewel-lbl"><span>🏛️ القيمة السوقية</span><small style="font-size:10px;color:#7dd3fc;">مخزون</small></span>
                        <strong class="exec-jewel-val text-sky-300" id="stock-mkt-val" data-sdg="0">0 <small class="exec-unit-tag">ج.س</small></strong>
                    </button>
                    <button type="button" onclick="openExecutiveKpiModal('receipts')" class="inner-box exec-jewel-btn text-right cursor-pointer" style="--jewel-accent: #0f766e; --jewel-glow: rgba(20,184,166,0.75); --jewel-bg: linear-gradient(165deg, rgba(20,184,166,0.16), rgba(15,23,42,0.96));">
                        <span class="exec-jewel-lbl"><span>📥 المقبوضات</span><small style="font-size:10px;color:#5eead4;">تحصيل</small></span>
                        <strong class="exec-jewel-val text-emerald-300" id="strip-in-amt" data-sdg="0">0 <small class="exec-unit-tag">ج.س</small></strong>
                    </button>
                    <button type="button" onclick="openExecutiveKpiModal('payments')" class="inner-box exec-jewel-btn text-right cursor-pointer" style="--jewel-accent: #c2410c; --jewel-glow: rgba(249,115,22,0.75); --jewel-bg: linear-gradient(165deg, rgba(249,115,22,0.16), rgba(15,23,42,0.96));">
                        <span class="exec-jewel-lbl"><span>📤 المدفوعات</span><small style="font-size:10px;color:#fb7185;">منصرف</small></span>
                        <strong class="exec-jewel-val text-rose-400" id="strip-out-amt" data-sdg="0">0 <small class="exec-unit-tag">ج.س</small></strong>
                    </button>
                    <button type="button" onclick="openExecutiveKpiModal('ap')" title="مجموع المبالغ التي يريدها منا الموردون كلهم" class="inner-box exec-jewel-btn text-right cursor-pointer" style="--jewel-accent: #7c3aed; --jewel-glow: rgba(168,85,247,0.75); --jewel-bg: linear-gradient(165deg, rgba(168,85,247,0.16), rgba(15,23,42,0.96));">
                        <span class="exec-jewel-lbl-ap"><span>🚚 مستحقات الموردين</span><small style="font-size:10px;color:#d8b4fe;">التزامات</small></span>
                        <strong class="exec-jewel-val text-amber-300" id="strip-ap-amt" data-sdg="0">0 <small class="exec-unit-tag">ج.س</small></strong>
                    </button>
                    <button type="button" onclick="openExecutiveKpiModal('ar')" title="مجموع المبالغ التي نريدها من العملاء كلهم" class="inner-box exec-jewel-btn text-right cursor-pointer" style="--jewel-accent: #047857; --jewel-glow: rgba(52,211,153,0.75); --jewel-bg: linear-gradient(165deg, rgba(52,211,153,0.16), rgba(15,23,42,0.96));">
                        <span class="exec-jewel-lbl"><span>👥 ديون العملاء</span><small style="font-size:10px;color:#4ade80;">لنا بالسوق</small></span>
                        <strong class="exec-jewel-val text-emerald-300" id="strip-ar-amt" data-sdg="0">0 <small class="exec-unit-tag">ج.س</small></strong>
                    </button>
                </div>
            </div>

            <!-- 3. الصف الأول (توزيع بانورامي مريح مقسوم على بطاقتين عريضتين 6 + 6 لكسر التماثل الممل) -->
            <section id="sec-calm" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- البطاقة اليمنى العريضة (6 أعمدة): صافي السيولة النقدية والبنكية المتاحة الآن -->
                <div class="lg:col-span-6 bento-card p-5 flex flex-col justify-between">
                    <div>
                        <div class="dash-card-hdr-row flex items-center justify-between gap-1.5 mb-2">
                            <div class="dash-card-hdr-lead flex items-center gap-1.5 min-w-0 flex-1">
                                <button type="button" onclick="openFullCardModal('vaults')" title="عرض كشف جميع الخزن والحسابات البنكية بالكامل" class="dash-hdr-mini-btn rounded-lg bg-emerald-500/25 hover:bg-emerald-500/45 border-2 border-emerald-400 text-white font-black flex items-center justify-center cursor-pointer shrink-0 shadow">+</button>
                                <button type="button" onclick="openChartCardModal('vaults')" title="عرض الرسوم البيانية الشاملة لكل الخزن والبنوك والسيولة" class="dash-hdr-mini-btn rounded-lg bg-amber-500/25 hover:bg-amber-500/45 border-2 border-amber-400 text-amber-300 font-black flex items-center justify-center cursor-pointer shrink-0 shadow">📊</button>
                                <span class="dash-card-hdr-title font-black text-emerald-300 flex-1" id="dash-liq-card-title">صافي السيولة النقدية والبنكية المتاحة</span>
                            </div>
                            <div class="dash-card-hdr-trail flex items-center gap-1 shrink-0">
                                <button type="button" id="dash-liq-period-btn" onclick="toggleLiquidityPeriod()" class="px-1.5 py-0.5 rounded-lg bg-slate-900 border border-emerald-400/50 text-[10px] font-black cursor-pointer whitespace-nowrap" style="color:#fde68a!important;-webkit-text-fill-color:#fde68a!important;">📅 اليوم ⇄</button>
                                <span title="نسبة نمو السيولة النقدية والبنكية مقارنة بالفترة السابقة" class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-500/20 text-emerald-300 shrink-0 whitespace-nowrap" id="dash-liq-card-badge">نمو +12.4% ▲</span>
                            </div>
                        </div>
                        <div class="grid grid-cols-4 gap-1.5 mb-2" style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:5px;">
                            <button type="button" onclick="switchLiquidityCardView('overview', this)" class="radar-glow-btn active-radar-tab py-1 px-1.5 rounded-lg bg-emerald-600 text-white text-[11px] font-black text-center whitespace-nowrap">💵 السيولة المتاحة</button>
                            <button type="button" onclick="switchLiquidityCardView('banks', this)" class="radar-glow-btn py-1 px-1.5 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">🏦 تفصيل البنوك</button>
                            <button type="button" onclick="switchLiquidityCardView('coverage', this)" class="radar-glow-btn py-1 px-1.5 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">🧾 تغطية الشيكات</button>
                            <button type="button" onclick="switchLiquidityCardView('ai_cash', this)" class="radar-glow-btn py-1 px-1.5 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">🤖 التنبؤ النقدي</button>
                        </div>
                    </div>
                    <div class="my-2 num-font flex items-center justify-between">
                        <div>
                            <div class="text-4xl font-black text-white flex items-baseline flex-wrap gap-2" id="main-liquidity">0 <span class="text-base font-bold text-emerald-400">ج.س</span> <span style="font-size:16px;font-weight:900;color:#fde68a;">(≈ $0 دولار)</span></div>
                            <div class="text-[11px] font-bold text-emerald-400 mt-1" id="main-liquidity-sub">✓ المنشأة جاهزة — أرصدة حية تبدأ من الصفر</div>
                        </div>
                        <svg width="56" height="56" viewBox="0 0 36 36" class="-rotate-90 shrink-0"><circle cx="18" cy="18" r="15.5" fill="none" stroke="rgba(16,185,129,0.18)" stroke-width="3.6"/><circle cx="18" cy="18" r="15.5" fill="none" stroke="#10b981" stroke-width="3.6" stroke-dasharray="0, 100" stroke-linecap="round"/></svg>
                    </div>
                    <div id="dash-liq-bottom-boxes" class="grid grid-cols-3 gap-2.5 pt-3 border-t border-white/10 text-xs num-font">
                        <div class="inner-box p-2.5 flex items-center justify-between"><span class="text-slate-300">💵 الصندوق:</span><strong class="text-emerald-300 text-sm font-extrabold" id="sub-cash">0</strong></div>
                        <div class="inner-box p-2.5 flex items-center justify-between"><span class="text-slate-300">💳 البنوك:</span><strong class="text-sky-300 text-sm font-extrabold" id="sub-bank">0</strong></div>
                        <div class="inner-box p-2.5 flex items-center justify-between"><span class="text-slate-300">🧾 شيكات بالتحصيل:</span><strong class="text-amber-300 text-sm font-extrabold" id="sub-checks-in">0</strong></div>
                    </div>
                </div>

                <!-- البطاقة اليسرى العريضة (6 أعمدة): إجمالي المبيعات والأرباح + رصيد المخازن والأوزان والتنبيهات -->
                <div class="lg:col-span-6 bento-card p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-1.5 mb-2">
                            <div class="flex items-center gap-1.5 min-w-0 flex-1">
                                <button type="button" onclick="openFullCardModal('sales_stock')" title="عرض تفاصيل المبيعات والمشتريات والأرباح والأوزان بالكامل" class="w-7 h-7 rounded-lg bg-sky-500/25 hover:bg-sky-500/45 border-2 border-sky-400 text-white font-black text-lg flex items-center justify-center cursor-pointer shrink-0 shadow">+</button>
                                <button type="button" onclick="openChartCardModal('sales_stock')" title="عرض الرسم البياني للمبيعات والمشتريات والأرباح والمخازن" class="w-7 h-7 rounded-lg bg-amber-500/25 hover:bg-amber-500/45 border-2 border-amber-400 text-amber-300 font-black text-sm flex items-center justify-center cursor-pointer shrink-0 shadow">📊</button>
                                <span class="font-black text-sky-300 whitespace-nowrap flex-1" style="font-size:calc(1.21875rem * var(--mg-lvl-titles-scale, 1))!important;line-height:1.2;">المبيعات والمشتريات والأرباح</span>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <span onclick="switchSalesProfitCardView('strategy', document.getElementById('btn-card2-strategy'))" title="اضغط لعرض حماية هامش الربح ومعدل دوران المخزون وأثر العملة" id="dash-profit-turnover-badge" class="px-2.5 py-0.5 rounded-full text-xs font-black bg-emerald-500/20 text-emerald-300 cursor-pointer hover:bg-emerald-500/35 whitespace-nowrap">🛡️ مؤشر حي • دوران 0.0x</span>
                            </div>
                        </div>
                        <div class="grid grid-cols-7 gap-1 mb-2" style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:3px;">
                            <button type="button" onclick="switchSalesProfitCardView('hour', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-[10.5px] font-bold text-center whitespace-nowrap">⏱️ الساعة</button>
                            <button type="button" onclick="switchSalesProfitCardView('day', this)" class="radar-glow-btn active-radar-tab py-1 px-1 rounded-lg bg-sky-600 text-white text-[10.5px] font-black text-center whitespace-nowrap">📅 اليوم</button>
                            <button type="button" onclick="switchSalesProfitCardView('month', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-[10.5px] font-bold text-center whitespace-nowrap">📆 الشهر</button>
                            <button type="button" onclick="switchSalesProfitCardView('year', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-[10.5px] font-bold text-center whitespace-nowrap">🏆 السنة</button>
                            <button type="button" id="btn-card2-purchases" onclick="switchSalesProfitCardView('purchases', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-emerald-600 text-white text-[10.5px] font-black text-center whitespace-nowrap">🛒 المشتريات</button>
                            <button type="button" onclick="switchSalesProfitCardView('warehouses', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-[10.5px] font-bold text-center whitespace-nowrap">⚖️ المخازن</button>
                            <button type="button" id="btn-card2-strategy" onclick="switchSalesProfitCardView('strategy', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-amber-600 text-white text-[10.5px] font-black text-center whitespace-nowrap">🧠 سلوكيات</button>
                        </div>
                    </div>
                    <div id="dash-sales-profit-mid" class="grid grid-cols-3 gap-3 my-2 num-font">
                        <div class="inner-box p-3">
                            <span class="text-xs text-slate-300 block mb-1" id="lbl-card2-box1">إجمالي مبيعات اليوم</span>
                            <div class="text-xl font-black text-white" id="main-sales">0 <span class="text-xs text-sky-400">ج.س</span></div>
                        </div>
                        <div class="inner-box p-3">
                            <span class="text-xs text-slate-300 block mb-1" id="lbl-card2-box2">صافي أرباح اليوم</span>
                            <div class="text-xl font-black text-emerald-400" id="main-profit">0 <span class="text-xs text-emerald-300">ج.س</span></div>
                        </div>
                        <div class="inner-box p-3">
                            <span class="text-xs text-slate-300 block mb-1" id="lbl-card2-box3">النقد المحصل اليوم</span>
                            <div class="text-xl font-black text-amber-400" id="main-tons-box">0 <span class="text-xs font-bold text-amber-200">ج.س</span> <span id="main-tons" style="display:none">0</span></div>
                        </div>
                    </div>
                    <div id="dash-sales-profit-bot" class="grid grid-cols-3 gap-3 pt-2.5 border-t border-white/10 text-xs num-font">
                        <div class="inner-box p-2.5 flex items-center justify-between"><span class="text-slate-300">مبيعات آجلة اليوم:</span><strong class="text-rose-400 font-bold" id="sub-sales-cash">0 ج.س</strong></div>
                        <div class="inner-box p-2.5 flex items-center justify-between"><span class="text-slate-300">الفواتير والأصناف اليوم:</span><strong class="text-amber-300 font-bold" id="main-bars-bundles">0 فاتورة (0 صنف)</strong></div>
                        <div class="inner-box p-2.5 flex items-center justify-between"><span class="text-slate-300">الوحدات المباعة اليوم:</span><strong class="text-sky-300 font-bold" id="sub-hourly-profit">0 وحدة</strong></div>
                    </div>
                </div>
            </section>

            <!-- 3B. الصف الثاني (توزيع متوازن يضع بطاقة الكعكات المفرغة في منتصف الشاشة تماماً: 4.5 يمين + 3 وسط + 4.5 يسار) -->
            <section id="sec-global-ai-innovations" class="grid grid-cols-1 gap-5">
                <!-- 1. يمين (4.5 وحدة): تحليل الأصناف (الأكثر مبيعاً | الأقل مبيعاً | الأعلى ربحاً | الأقل ربحاً) في سطر واحد و4 أصناف كبيرة -->
                <div class="bento-card p-4 flex flex-col justify-between">
                    <div class="mb-2">
                        <div class="flex items-center gap-1.5 mb-2">
                            <button type="button" onclick="openFullCardModal('items')" title="اضغط لعرض قائمة كل الأصناف بالكامل" class="w-7 h-7 rounded-lg bg-emerald-500/25 hover:bg-emerald-500/45 border-2 border-emerald-400 text-white font-black text-lg flex items-center justify-center cursor-pointer shrink-0 shadow">+</button>
                            <button type="button" onclick="openChartCardModal('items')" title="عرض التحليل البياني البصري للأصناف والمخزون (أعمدة ومقارنات)" class="w-7 h-7 rounded-lg bg-amber-500/25 hover:bg-amber-500/45 border-2 border-amber-400 text-amber-300 font-black text-sm flex items-center justify-center cursor-pointer shrink-0 shadow">📊</button>
                            <h2 class="font-black text-white whitespace-nowrap flex-1" id="dash-items-radar-title" style="font-size:calc(1.125rem * var(--mg-lvl-titles-scale, 1))!important;line-height:1.25;">الأصناف الـ 6 الأكثر مبيعاً وربحاً</h2>
                            <button type="button" id="dash-items-group-toggle" onclick="toggleItemsGroup()" class="radar-glow-btn mr-auto rounded-lg bg-slate-900 hover:bg-slate-800 font-black cursor-pointer shrink-0 shadow" style="color:#fde68a!important;-webkit-text-fill-color:#fde68a!important;font-size:calc(0.65625rem * var(--mg-lvl-details-scale, 1))!important;padding:2px 7px!important;min-height:26px!important;">⇄ المخزن</button>
                        </div>
                        <div id="dash-items-tabs-sales" class="grid grid-cols-4 gap-1.5" style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:5px;">
                            <button type="button" onclick="switchItemsRadar('top_sell', this)" class="radar-glow-btn active-radar-tab py-1.5 px-1 rounded-lg bg-emerald-600 text-white text-[11px] font-black text-center whitespace-nowrap">الأكثر مبيعاً</button>
                            <button type="button" onclick="switchItemsRadar('low_sell', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">الأقل مبيعاً</button>
                            <button type="button" onclick="switchItemsRadar('top_profit', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">الأعلى ربحاً</button>
                            <button type="button" onclick="switchItemsRadar('low_profit', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">الأقل ربحاً</button>
                        </div>
                        <div id="dash-items-tabs-stock" class="grid grid-cols-5 gap-1" style="display:none;grid-template-columns:repeat(5,minmax(0,1fr));gap:3px;">
                            <button type="button" onclick="switchItemsRadar('stock_most', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-emerald-600 text-white text-[10.5px] font-black text-center whitespace-nowrap">📦 الأكثر بالمخزن</button>
                            <button type="button" onclick="switchItemsRadar('stock_least', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-slate-800 text-slate-200 text-[10.5px] font-bold text-center whitespace-nowrap">📉 الأقل بالمخزن</button>
                            <button type="button" onclick="switchItemsRadar('stock_alerts', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-rose-600 text-white text-[10.5px] font-black text-center whitespace-nowrap">🚨 حوجة الطلب</button>
                            <button type="button" onclick="switchItemsRadar('stock_days', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-slate-800 text-slate-200 text-[10.5px] font-bold text-center whitespace-nowrap">⏳ أيام الكفاية</button>
                            <button type="button" onclick="switchItemsRadar('stock_transit', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-slate-800 text-slate-200 text-[10.5px] font-bold text-center whitespace-nowrap">🚚 بالطريق</button>
                        </div>
                    </div>
                    <div id="dash-top-items-list" class="gap-1.5 text-sm num-font flex-1 flex flex-col justify-center">
                        <div class="inner-box p-4 text-center text-xs text-slate-400 font-bold">📭 لا توجد أصناف أو مبيعات مسجلة حتى الآن</div>
                    </div>
                </div>

                <!-- 2. وسط الشاشة تماماً (3 وحدات): الكعكات المفرغة والرسوم البيانية للحصص والسيولة بدون أي تكرار -->
                <div id="dash-center-chart-card" class="bento-card p-4 flex flex-col justify-between">
                    <div class="mb-1.5">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <button type="button" onclick="openFullCardModal('donuts')" title="توسيع نافذة الرسوم والنسب" class="w-7 h-7 rounded-lg bg-sky-500/25 hover:bg-sky-500/45 border-2 border-sky-400 text-white font-black text-lg flex items-center justify-center cursor-pointer shrink-0 shadow">+</button>
                                <button type="button" onclick="openChartCardModal('items', 'horizontal', window._centerChartMode || 'sales_share')" title="عرض الرسم البياني التفصيلي للحصص والنسب" class="w-7 h-7 rounded-lg bg-amber-500/25 hover:bg-amber-500/45 border-2 border-amber-400 text-amber-300 font-black text-sm flex items-center justify-center cursor-pointer shrink-0 shadow">📊</button>
                                <h2 class="font-black whitespace-nowrap text-amber-300" id="dash-center-chart-title" style="font-size:calc(1rem * var(--mg-lvl-titles-scale, 1))!important;">رسوم الحصص والسيولة</h2>
                            </div>
                        </div>
                        <div class="grid grid-cols-4 gap-1" style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:4px;">
                            <button type="button" onclick="switchCenterChartCard('donuts', this)" class="radar-glow-btn active-radar-tab py-1 px-1 rounded-lg bg-sky-600 text-white text-xs font-black text-center whitespace-nowrap">🍩 النسب</button>
                            <button type="button" onclick="switchCenterChartCard('sales_share', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-xs font-bold text-center whitespace-nowrap">📊 المبيعات</button>
                            <button type="button" onclick="switchCenterChartCard('profit_share', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-xs font-bold text-center whitespace-nowrap">💎 الأرباح</button>
                            <button type="button" onclick="switchCenterChartCard('wh_share', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-emerald-600 text-white text-xs font-black text-center whitespace-nowrap">🏛️ المخازن</button>
                        </div>
                    </div>
                    <div id="dash-center-chart-body" class="flex-1 flex flex-col justify-between gap-2.5 my-1 num-font">
                        <div class="grid grid-cols-2 gap-2.5 items-center">
                            <div class="inner-box p-2.5 flex flex-col items-center">
                                <div class="relative w-24 h-24 flex items-center justify-center">
                                    <svg class="w-full h-full -rotate-90" viewBox="0 0 42 42"><circle cx="21" cy="21" r="15.915" fill="transparent" stroke="rgba(148,163,184,0.18)" stroke-width="5.2"/></svg>
                                    <div class="absolute text-center"><span class="text-sm font-black text-white block">0%</span><span class="text-xs font-bold text-emerald-300">السيولة</span></div>
                                </div>
                                <div class="flex flex-wrap justify-center gap-1.5 mt-1.5 text-xs font-black"><span class="text-emerald-400">●بنك 0%</span><span class="text-sky-400">●خزنة 0%</span></div>
                            </div>
                            <div class="inner-box p-2.5 flex flex-col items-center">
                                <div class="relative w-24 h-24 flex items-center justify-center">
                                    <svg class="w-full h-full -rotate-90" viewBox="0 0 42 42"><circle cx="21" cy="21" r="15.915" fill="transparent" stroke="rgba(148,163,184,0.18)" stroke-width="5.2"/></svg>
                                    <div class="absolute text-center"><span class="text-sm font-black text-white block">0%</span><span class="text-xs font-bold text-sky-300">نقدي</span></div>
                                </div>
                                <div class="flex flex-wrap justify-center gap-1.5 mt-1.5 text-xs font-black"><span class="text-sky-400">●نقد 0%</span><span class="text-purple-400">●آجل 0%</span></div>
                            </div>
                        </div>
                        <div class="inner-box p-3 flex flex-col justify-center gap-2">
                            <div class="space-y-2 text-xs font-black">
                                <div><div class="flex justify-between mb-1"><span class="text-slate-300">🏦 سيولة البنوك والخزائن الجاهزة</span><span class="text-emerald-300">0%</span></div><div class="w-full h-2 bg-slate-800 rounded-full overflow-hidden"><div class="h-full bg-emerald-500 rounded-full" style="width:0%"></div></div></div>
                                <div><div class="flex justify-between mb-1"><span class="text-slate-300">⚡ كفاءة التحصيل النقدي الفوري</span><span class="text-sky-300">0%</span></div><div class="w-full h-2 bg-slate-800 rounded-full overflow-hidden"><div class="h-full bg-sky-500 rounded-full" style="width:0%"></div></div></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. يسار (4.5 وحدة مساوية لليمين): رادار التنبؤ الذكي الثلاثي (السيولة | الأصناف | الموردين) -->
                <div class="bento-card p-5 flex flex-col justify-between">
                    <div class="mb-2.5">
                        <div class="flex items-center justify-between gap-1.5 mb-2">
                            <div class="flex items-center gap-1.5 min-w-0 flex-1">
                                <button type="button" onclick="openFullCardModal('forecast')" title="توسيع نافذة التنبؤ الذكي بالكامل" class="w-7 h-7 rounded-lg bg-emerald-500/25 hover:bg-emerald-500/45 border-2 border-emerald-400 text-white font-black text-lg flex items-center justify-center cursor-pointer shrink-0 shadow">+</button>
                                <button type="button" onclick="openChartCardModal('forecast')" title="عرض الرسوم البيانية للتنبؤ الذكي" class="w-7 h-7 rounded-lg bg-amber-500/25 hover:bg-amber-500/45 border-2 border-amber-400 text-amber-300 font-black text-sm flex items-center justify-center cursor-pointer shrink-0 shadow">📊</button>
                                <h2 class="font-black text-white whitespace-nowrap flex-1" id="dash-forecast-radar-title" style="font-size:calc(1.125rem * var(--mg-lvl-titles-scale, 1))!important;line-height:1.25;">التنبؤ الذكي والتنبيهات الحيوية</h2>
                            </div>
                            <button onclick="speakExecutiveDashboardBriefing()" class="radar-glow-btn rounded-lg bg-emerald-500/20 border border-emerald-400/50 text-emerald-300 font-black cursor-pointer shrink-0" style="font-size:calc(0.6875rem * var(--mg-lvl-details-scale, 1))!important;padding:2px 8px!important;min-height:28px!important;">🔊 إيجاز صوتي</button>
                        </div>
                        <div class="grid grid-cols-5 gap-1" style="display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:4px;">
                            <button type="button" onclick="switchForecastRadar('liquidity', this)" class="radar-glow-btn active-radar-tab py-1 px-1 rounded-lg bg-emerald-600 text-white text-[11px] font-black text-center whitespace-nowrap">💵 السيولة</button>
                            <button type="button" onclick="switchForecastRadar('items', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">🏗️ الأصناف</button>
                            <button type="button" onclick="switchForecastRadar('suppliers', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">🚚 الموردين</button>
                            <button type="button" onclick="switchForecastRadar('customers', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">👥 العملاء</button>
                            <button type="button" onclick="switchForecastRadar('vital_alerts', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-rose-600 text-white text-[11px] font-black text-center whitespace-nowrap">🚨 منبهات</button>
                        </div>
                    </div>
                    <div id="dash-forecast-list" class="gap-1.5 text-sm num-font flex-1 flex flex-col justify-between">
                        <div class="inner-box py-2 px-3 flex items-center justify-between gap-2">
                            <span class="text-slate-200 font-bold truncate" style="font-size:calc(0.78125rem * var(--mg-lvl-details-scale, 1))!important;">📈 سيولة متوقعة نهاية الشهر:</span>
                            <strong class="text-emerald-400 font-black shrink-0" style="font-size:calc(0.78125rem * var(--mg-lvl-tables-scale, 1))!important;" id="ai-forecast-liq">0 ج.س</strong>
                        </div>
                        <div class="inner-box py-2 px-3 flex items-center justify-between gap-2">
                            <span class="text-slate-200 font-bold truncate" style="font-size:calc(0.78125rem * var(--mg-lvl-details-scale, 1))!important;">🛡️ فحص الانحرافات السعرية:</span>
                            <strong class="text-sky-300 font-black shrink-0" style="font-size:calc(0.78125rem * var(--mg-lvl-tables-scale, 1))!important;">0 انحراف ✓</strong>
                        </div>
                        <div class="inner-box py-2 px-3 flex items-center justify-between gap-2">
                            <span class="text-slate-200 font-bold truncate" style="font-size:calc(0.78125rem * var(--mg-lvl-details-scale, 1))!important;">⚡ تغطية الالتزامات والتعادل:</span>
                            <strong class="text-amber-300 font-black shrink-0" style="font-size:calc(0.78125rem * var(--mg-lvl-tables-scale, 1))!important;">0 التزامات</strong>
                        </div>
                        <div class="inner-box py-2 px-3 flex items-center justify-between gap-2">
                            <span class="text-slate-200 font-bold truncate" style="font-size:calc(0.78125rem * var(--mg-lvl-details-scale, 1))!important;">📦 كفاية المخزون الاستراتيجي:</span>
                            <strong class="text-emerald-300 font-black shrink-0" style="font-size:calc(0.78125rem * var(--mg-lvl-tables-scale, 1))!important;">0 صنف مسجل</strong>
                        </div>
                        <div class="inner-box py-2 px-3 flex items-center justify-between gap-2">
                            <span class="text-slate-200 font-bold truncate" style="font-size:calc(0.78125rem * var(--mg-lvl-details-scale, 1))!important;">🎯 تحصيل الديون المتوقع (7 أيام):</span>
                            <strong class="text-sky-300 font-black shrink-0" style="font-size:calc(0.78125rem * var(--mg-lvl-tables-scale, 1))!important;">0 ج.س</strong>
                        </div>
                    </div>
                </div>
            </section>
            <!-- 4. الطبقة الثانية: بطاقات العملاء والموردين متجاورة جنباً إلى جنب (رادار دوريات الشراء + أعمار الديون والسقوفات) -->
            <section id="sec-flow" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div class="lg:col-span-6 bento-card p-5 flex flex-col justify-between">
                    <div class="mb-2">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-1.5 min-w-0 flex-1">
                                <button type="button" onclick="openFullCardModal('partners')" title="اضغط لعرض قائمة كل الشركات والعملاء بالكامل" class="w-7 h-7 rounded-lg bg-sky-500/25 hover:bg-sky-500/45 border-2 border-sky-400 text-white font-black text-lg flex items-center justify-center cursor-pointer shrink-0 shadow">+</button>
                                <button type="button" onclick="openChartCardModal('partners')" title="عرض التحليل البياني البصري للعملاء والموردين والدوريات" class="w-7 h-7 rounded-lg bg-amber-500/25 hover:bg-amber-500/45 border-2 border-amber-400 text-amber-300 font-black text-sm flex items-center justify-center cursor-pointer shrink-0 shadow">📊</button>
                                <h2 class="font-black text-white whitespace-nowrap flex-1" id="dash-partners-radar-title" style="font-size:calc(1.1875rem * var(--mg-lvl-titles-scale, 1))!important;line-height:1.2;">رادار دوريات شراء العملاء</h2>
                            </div>
                            <button type="button" id="dash-partners-group-toggle" onclick="togglePartnersGroup()" class="px-3 py-1 rounded-lg bg-amber-600 text-white text-xs font-black cursor-pointer shrink-0" style="background:#d97706!important;color:#fff!important;-webkit-text-fill-color:#fff!important;">⇄ الموردين</button>
                        </div>
                        <div id="dash-partners-tabs-cust" class="grid grid-cols-5 gap-1" style="display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:4px;margin-top:8px;">
                            <button type="button" onclick="switchPartnersRadar('freq_alert', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-rose-600 text-white text-[11px] font-black text-center whitespace-nowrap">🔔 دوريات الشراء</button>
                            <button type="button" onclick="switchPartnersRadar('top_cust', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">🏆 الأكثر شراءً</button>
                            <button type="button" onclick="switchPartnersRadar('low_cust', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">📉 الأقل شراءً</button>
                            <button type="button" onclick="switchPartnersRadar('profit_cust', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">⚠️ المعرض للتوقف</button>
                            <button type="button" onclick="switchPartnersRadar('behavior_cust', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-amber-600 text-white text-[11px] font-black text-center whitespace-nowrap">🧠 سلوك وتوقعات</button>
                        </div>
                        <div id="dash-partners-tabs-supp" class="grid grid-cols-5 gap-1" style="display:none;grid-template-columns:repeat(5,minmax(0,1fr));gap:4px;margin-top:8px;">
                            <button type="button" onclick="switchPartnersRadar('supp_cycle', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-emerald-600 text-white text-[11px] font-black text-center whitespace-nowrap">🔔 دوريات التوريد</button>
                            <button type="button" onclick="switchPartnersRadar('top_supp', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">🏆 الأكثر توريداً</button>
                            <button type="button" onclick="switchPartnersRadar('low_supp', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">📉 الأقل توريداً</button>
                            <button type="button" onclick="switchPartnersRadar('best_supp', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">⚠️ المعرض للانقطاع</button>
                            <button type="button" onclick="switchPartnersRadar('behavior_supp', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-amber-600 text-white text-[11px] font-black text-center whitespace-nowrap">🧠 التزام الموردين</button>
                        </div>
                    </div>
                    <div id="dash-partners-radar-list" class="flex flex-col gap-2 justify-center text-sm num-font flex-1">
                        <div class="inner-box p-4 text-center text-xs text-slate-400 font-bold">📭 لا توجد دوريات عملاء أو موردين مسجلة بعد</div>
                    </div>
                </div>
                <div class="lg:col-span-6 bento-card p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-1.5 min-w-0 flex-1">
                                <button type="button" onclick="openFullCardModal('debt')" title="اضغط لعرض قائمة كل أعمار الديون والسقوفات والربحية والشيكات بالكامل" class="w-7 h-7 rounded-lg bg-rose-500/25 hover:bg-rose-500/45 border-2 border-rose-400 text-white font-black text-lg flex items-center justify-center cursor-pointer shrink-0 shadow">+</button>
                                <button type="button" onclick="openChartCardModal('debt')" title="عرض التحليل البياني البصري الشامل لأعمار الديون والربحية والشيكات" class="w-7 h-7 rounded-lg bg-amber-500/25 hover:bg-amber-500/45 border-2 border-amber-400 text-amber-300 font-black text-sm flex items-center justify-center cursor-pointer shrink-0 shadow">📊</button>
                                <h2 class="font-black text-white whitespace-nowrap flex-1" id="dash-debt-aging-title" style="font-size:calc(1.1875rem * var(--mg-lvl-titles-scale, 1))!important;line-height:1.2;">سجل الديون والسقوفات والأرباح</h2>
                            </div>
                            <button type="button" id="dash-debt-group-toggle" onclick="toggleDebtGroup()" class="radar-glow-btn px-3 py-1 rounded-lg bg-amber-600 text-white text-xs font-black cursor-pointer shrink-0" style="background:#d97706!important;color:#fff!important;-webkit-text-fill-color:#fff!important;">⇄ الموردين</button>
                        </div>
                        <div id="dash-debt-tabs-row" class="grid grid-cols-4 gap-1.5 mb-2" style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px;">
                            <button type="button" onclick="switchDebtView('aging', this)" class="radar-glow-btn active-radar-tab py-1.5 px-2 rounded-lg bg-rose-600 text-white text-xs font-black text-center whitespace-nowrap">⏳ أعمار الديون</button>
                            <button type="button" onclick="switchDebtView('limits', this)" class="radar-glow-btn py-1.5 px-2 rounded-lg bg-slate-800 text-slate-200 text-xs font-bold text-center whitespace-nowrap">🛡️ سقف الائتمان</button>
                            <button type="button" onclick="switchDebtView('profit_checks', this)" class="radar-glow-btn py-1.5 px-2 rounded-lg bg-slate-800 text-slate-200 text-xs font-bold text-center whitespace-nowrap">💎 صافي الربحية</button>
                            <button type="button" onclick="switchDebtView('checks', this)" class="radar-glow-btn py-1.5 px-2 rounded-lg bg-slate-800 text-slate-200 text-xs font-bold text-center whitespace-nowrap">🧾 الشيكات</button>
                        </div>
                        <div id="dash-debt-tabs-supp" class="grid grid-cols-5 gap-1 mb-2" style="display:none;grid-template-columns:repeat(5,minmax(0,1fr));gap:4px;">
                            <button type="button" onclick="switchDebtView('supp_aging', this)" class="radar-glow-btn active-radar-tab py-1.5 px-1 rounded-lg bg-rose-600 text-white text-[11px] font-black text-center whitespace-nowrap" title="مديونية الموردين التي يطالبوننا بسدادها ومواعيدها">⏳ المديونية</button>
                            <button type="button" onclick="switchDebtView('supp_limits', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap" title="سقوفات الائتمان المسموح لنا بالسحب الآجل بها من كل مورد">🛡️ السقوفات</button>
                            <button type="button" onclick="switchDebtView('supp_profit', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap" title="الخصم المكتسب والربح المتحقق لنا من مشتريات كل مورد">💎 الخصم والربح</button>
                            <button type="button" onclick="switchDebtView('supp_checks', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap" title="الشيكات الصادرة منا للموردين">🧾 الشيكات</button>
                            <button type="button" onclick="switchDebtView('supp_prices', this)" class="radar-glow-btn py-1.5 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap" title="مقارنة أسعار الموردين لمعرفة الأرخص">⚖️ مقارنة الأسعار</button>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5 mb-2 num-font">
                            <div class="inner-box py-1.5 px-2.5 border-r-4 border-r-sky-400 flex items-center justify-between"><div><span class="text-[11px] text-slate-300 font-bold block">لنا بالسوق (المدينون - ذمم العملاء)</span><strong class="text-lg font-black text-sky-400" id="card-ar">0</strong><span class="text-[10px] text-emerald-400 font-bold block">سجل نظيف 0 متأخرات ✓</span></div><span class="text-xl">👥</span></div>
                            <div class="inner-box py-1.5 px-2.5 border-r-4 border-r-rose-500 flex items-center justify-between"><div><span class="text-[11px] text-slate-300 font-bold block">علينا للموردين (الدائنون - التزامات)</span><strong class="text-lg font-black text-rose-400" id="card-ap">0</strong><span class="text-[10px] text-emerald-400 font-bold block">0 التزامات قائمة ✓</span></div><span class="text-xl">🏛️</span></div>
                        </div>
                    </div>
                    <div id="dash-debt-aging-box" class="space-y-1.5 inner-box p-2.5 num-font text-sm flex-1 flex flex-col justify-center">
                        <div class="text-center text-xs text-slate-400 font-bold py-6">✅ لا توجد ديون أو سقوفات معلقة حالياً (0 ج.س)</div>
                    </div>
                </div>
            </section>
            <!-- 5. الطبقة الثالثة: غرفة القيادة وميزان التدقيق + الرادار والأذونات + حاسبة أوزان السجانة -->
            <section id="sec-ops-audit" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div class="lg:col-span-4 bento-card p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-1.5 min-w-0 flex-1">
                                <button type="button" onclick="openFullCardModal('audit')" title="عرض غرف القيادة وميزانية المطابقة بالكامل" class="w-7 h-7 rounded-lg bg-emerald-500/25 hover:bg-emerald-500/45 border-2 border-emerald-400 text-white font-black text-lg flex items-center justify-center cursor-pointer shrink-0 shadow">+</button>
                                <button type="button" onclick="openChartCardModal('audit')" title="عرض الرسم البياني للمركز المالي وميزانية المطابقة" class="w-7 h-7 rounded-lg bg-amber-500/25 hover:bg-amber-500/45 border-2 border-amber-400 text-amber-300 font-black text-sm flex items-center justify-center cursor-pointer shrink-0 shadow">📊</button>
                                <h2 class="font-black text-white whitespace-nowrap flex-1" style="font-size:calc(1.125rem * var(--mg-lvl-titles-scale, 1))!important;">غرف القيادة وميزانية المطابقة</h2>
                            </div>
                            <span class="px-2 py-0.5 rounded-lg bg-emerald-500/20 text-emerald-300 text-[10.5px] font-black shrink-0">متطابق 100% ✓</span>
                        </div>
                        <div class="grid grid-cols-4 gap-1 mb-2.5" style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:4px;">
                            <button type="button" onclick="switchAuditCommandView('trial', this)" class="radar-glow-btn active-radar-tab py-1 px-1 rounded-lg bg-emerald-600 text-white text-[11px] font-black text-center whitespace-nowrap">⚖️ المطابقة</button>
                            <button type="button" onclick="switchAuditCommandView('pnl', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">📊 الدخل والربح</button>
                            <button type="button" onclick="switchAuditCommandView('balance', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">🏛️ الميزانية</button>
                            <button type="button" onclick="switchAuditCommandView('ai_audit', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">🤖 تدقيق ذكي</button>
                        </div>
                        <table class="w-full text-right text-sm num-font">
                            <thead>
                                <tr class="text-slate-300 border-b border-white/15"><th class="pb-2.5">البند المحاسبي / المخزني</th><th class="pb-2.5">الرصيد الدفتري</th><th class="pb-2.5">الفعلي / التدقيق</th></tr>
                            </thead>
                            <tbody id="dash-audit-command-tbody" class="divide-y divide-white/10">
                                <tr><td class="py-3 font-bold text-white">صافي السيولة بالخزائن والبنوك</td><td class="py-3 font-extrabold text-emerald-300" id="aud-liq">0</td><td class="py-3"><span class="px-2 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 font-bold text-xs">متطابق 100% ✓</span></td></tr>
                                <tr><td class="py-3 font-bold text-white">المخزون السلعي بالمستودعات</td><td class="py-3 font-extrabold text-amber-300" id="aud-stock">0</td><td class="py-3"><span class="px-2 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 font-bold text-xs">سجل صفري ✓</span></td></tr>
                                <tr><td class="py-3 font-bold text-white">إجمالي ذمم العملاء (المدينون)</td><td class="py-3 font-extrabold text-sky-300" id="aud-ar">0</td><td class="py-3"><span class="px-2 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 font-bold text-xs">مؤكد بالقيود ✓</span></td></tr>
                                <tr><td class="py-3 font-bold text-white">التزامات الموردين (الدائنون)</td><td class="py-3 font-extrabold text-rose-400" id="aud-ap">0</td><td class="py-3"><span class="px-2 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 font-bold text-xs">مؤكد بالقيود ✓</span></td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-2.5 pt-2.5 border-t border-white/15 flex flex-col gap-2 num-font">
                        <div class="inner-box p-2.5 flex flex-col gap-1.5">
                            <div class="flex items-center justify-between text-xs font-black">
                                <span class="text-amber-300">📊 هيكل الملاءة وتغطية الأصول للالتزامات</span>
                                <span class="text-emerald-400" id="aud-safety-pct">0%</span>
                            </div>
                            <div class="w-full h-3 rounded-full overflow-hidden flex border border-white/20 bg-slate-800/60"></div>
                            <div class="flex justify-between text-[11px] font-bold text-slate-300">
                                <span>🟢 مخزون 0%</span><span>🔵 سيولة 0%</span><span>🟡 عملاء 0%</span><span>🔴 التزامات 0%</span>
                            </div>
                        </div>
                        <div class="inner-box p-2 border-r-4 border-r-emerald-400 text-xs font-bold text-slate-200 leading-relaxed" id="aud-summary-note">
                            💡 <strong class="text-emerald-300">خلاصة المطابقة الذكية:</strong> السجل المحاسبي مهيأ ونظيف بالكامل بـ <strong class="text-amber-300">0 فروقات دفترية</strong>.
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" onclick="window.location.href='direct-sales.php'" class="py-2 px-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-xs cursor-pointer">🛒 شاشة المبيعات</button>
                            <button type="button" onclick="window.location.href='posting-accounts.php'" class="py-2 px-3 rounded-xl bg-sky-500 hover:bg-sky-400 text-slate-950 font-extrabold text-xs cursor-pointer">📑 ترحيل الحسابات</button>
                        </div>
                    </div>
                </div>
                <div class="lg:col-span-4 bento-card p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-1.5 min-w-0 flex-1">
                                <button type="button" onclick="openFullCardModal('live_radar')" title="توسيع الرادار المحاسبي الحي والأذونات" class="w-7 h-7 rounded-lg bg-sky-500/25 hover:bg-sky-500/45 border-2 border-sky-400 text-white font-black text-lg flex items-center justify-center cursor-pointer shrink-0 shadow">+</button>
                                <button type="button" onclick="openChartCardModal('live_radar')" title="عرض الرسم البياني للحركات اليومية والأذونات" class="w-7 h-7 rounded-lg bg-amber-500/25 hover:bg-amber-500/45 border-2 border-amber-400 text-amber-300 font-black text-sm flex items-center justify-center cursor-pointer shrink-0 shadow">📊</button>
                                <h2 class="font-black text-white whitespace-nowrap flex-1" style="font-size:calc(1.15625rem * var(--mg-lvl-titles-scale, 1))!important;">الرادار المحاسبي الحي</h2>
                            </div>
                            <span class="text-xs text-emerald-300 font-bold shrink-0">طباعة فورية 🖨️</span>
                        </div>
                        <div class="grid grid-cols-4 gap-1 mb-2.5" style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:4px;">
                            <button type="button" onclick="switchLiveRadarFeed('all', this)" class="radar-glow-btn active-radar-tab py-1 px-1 rounded-lg bg-sky-600 text-white text-[11px] font-black text-center whitespace-nowrap">⚡ الكل</button>
                            <button type="button" onclick="switchLiveRadarFeed('sales', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">🛒 المبيعات</button>
                            <button type="button" onclick="switchLiveRadarFeed('purchases', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">🚚 التوريد</button>
                            <button type="button" onclick="switchLiveRadarFeed('vouchers', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">🧾 السندات</button>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5 mb-2.5 num-font">
                            <div class="inner-box p-2.5 flex items-center justify-between"><span class="text-xs text-slate-300">رصيد الخزينة اللحظي:</span><strong id="radar-cash-now" class="text-sm font-black text-emerald-400">0</strong></div>
                            <div class="inner-box p-2.5 flex items-center justify-between"><span class="text-xs text-slate-300">رصيد المخزون اللحظي:</span><strong id="radar-stock-now" class="text-sm font-black text-amber-400">0</strong></div>
                        </div>
                        <div id="radar-feed" class="space-y-2.5 pl-1 num-font">
                            <div class="inner-box p-4 text-center text-xs text-slate-400 font-bold">📭 لا توجد حركات محاسبية أو سندات مسجلة حتى الآن</div>
                        </div>
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-white/15">
                        <div class="flex items-center justify-between mb-2">
                            <h3 class="text-sm font-extrabold text-amber-300">📦 أذونات لم تُستلم وتنبيهات المهام</h3>
                            <span id="pending-badge" class="px-2 py-0.5 rounded-md bg-rose-500/20 text-rose-300 text-xs font-bold">يتطلب إجراء</span>
                        </div>
                        <div id="alerts-list" class="space-y-2 text-sm">
                            <div class="inner-box p-3 text-center text-xs text-slate-400 font-bold">✅ لا توجد أذونات استلام معلقة أو مهام متأخرة حالياً</div>
                        </div>
                    </div>
                </div>
                <div class="lg:col-span-4 bento-card p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-1.5 min-w-0 flex-1">
                                <button type="button" onclick="openFullCardModal('cashflow')" title="توسيع مؤشرات التدفق والمبيعات والمخزون بالكامل" class="w-7 h-7 rounded-lg bg-emerald-500/25 hover:bg-emerald-500/45 border-2 border-emerald-400 text-white font-black text-lg flex items-center justify-center cursor-pointer shrink-0 shadow">+</button>
                                <button type="button" onclick="openChartCardModal('cashflow')" title="عرض الرسم البياني لمؤشرات التدفق والمبيعات والمخزون" class="w-7 h-7 rounded-lg bg-amber-500/25 hover:bg-amber-500/45 border-2 border-amber-400 text-amber-300 font-black text-sm flex items-center justify-center cursor-pointer shrink-0 shadow">📊</button>
                                <h2 class="font-black text-white whitespace-nowrap flex-1" style="font-size:calc(1.09375rem * var(--mg-lvl-titles-scale, 1))!important;">مؤشرات التدفق والمبيعات والمخزون</h2>
                            </div>
                            <span class="px-2 py-0.5 rounded-lg inner-box text-[10.5px] text-emerald-300 font-black shrink-0">🤖 ذكاء حي</span>
                        </div>
                        <div class="grid grid-cols-4 gap-1 mb-2" style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:4px;">
                            <button type="button" onclick="switchCashflowCardView('kpis', this)" class="radar-glow-btn active-radar-tab py-1 px-1 rounded-lg bg-emerald-600 text-white text-[11px] font-black text-center whitespace-nowrap">💧 الكفاءة</button>
                            <button type="button" onclick="switchCashflowCardView('ccc', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">🔄 دورة النقد</button>
                            <button type="button" onclick="switchCashflowCardView('ai_cf', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">💸 المصروفات</button>
                            <button type="button" onclick="switchCashflowCardView('stress', this)" class="radar-glow-btn py-1 px-1 rounded-lg bg-slate-800 text-slate-200 text-[11px] font-bold text-center whitespace-nowrap">🛡️ التحوط</button>
                        </div>
                    </div>
                    <div id="dash-cashflow-kpis-box" class="grid grid-cols-2 gap-2.5 my-1 num-font flex-1">
                        <div class="inner-box p-3 flex items-center justify-between"><span class="text-sm font-bold text-white">🟢 التدفق النقدي</span><strong class="text-base font-black text-emerald-300">0%</strong></div>
                        <div class="inner-box p-3 flex items-center justify-between"><span class="text-sm font-bold text-white">🟢 سيولة المبيعات</span><strong class="text-base font-black text-emerald-300">0%</strong></div>
                        <div class="inner-box p-3 flex items-center justify-between"><span class="text-sm font-bold text-white">🟡 وفرة المخزون</span><strong class="text-base font-black text-amber-300">0%</strong></div>
                        <div class="inner-box p-3 flex items-center justify-between"><span class="text-sm font-bold text-white">🟡 سعة المخازن</span><strong class="text-base font-black text-amber-300">0%</strong></div>
                        <div class="inner-box p-3 flex items-center justify-between"><span class="text-sm font-bold text-white">🟢 كفاءة التحصيل</span><strong class="text-base font-black text-emerald-300">0%</strong></div>
                        <div class="inner-box p-3 flex items-center justify-between"><span class="text-sm font-bold text-white">🟢 دوران البضاعة</span><strong class="text-base font-black text-sky-300">0x</strong></div>
                        <div class="inner-box p-3 flex items-center justify-between"><span class="text-sm font-bold text-white">🟢 تغطية الشيكات</span><strong class="text-base font-black text-emerald-300">0%</strong></div>
                        <div class="inner-box p-3 flex items-center justify-between"><span class="text-sm font-bold text-white">🟢 هامش الأمان</span><strong class="text-base font-black text-emerald-300">0%</strong></div>
                    </div>
                    <div class="inner-box p-2.5 mt-2 flex flex-col gap-1.5 num-font">
                        <div class="flex items-center justify-between text-xs font-black">
                            <span class="text-sky-300">📈 منحنى صافي التدفق ودوران النقدية (7 أيام)</span>
                            <span class="text-emerald-400">0%</span>
                        </div>
                        <svg viewBox="0 0 320 54" style="width:100%;height:50px;overflow:visible;">
                            <line x1="4" y1="44" x2="316" y2="44" stroke="rgba(148,163,184,0.35)" stroke-width="2" stroke-dasharray="4 4"/>
                        </svg>
                        <div class="text-[11px] font-bold text-slate-300">⚡ بانتظار تسجيل أول حركات مبيعات أو قبض لتفعيل المنحنى الذكي تلقائياً.</div>
                    </div>
                    <div class="grid grid-cols-3 gap-2 mt-3 pt-3 border-t border-white/10 text-xs num-font">
                        <div class="inner-box p-2.5"><span class="text-slate-300 block text-xs mb-1">1. التدفقات الداخلة</span><strong class="text-emerald-400 text-sm font-black" id="cf-in-val">0</strong></div>
                        <div class="inner-box p-2.5"><span class="text-slate-300 block text-xs mb-1">2. التدفقات الخارجة</span><strong class="text-rose-400 text-sm font-black" id="cf-out-val">0</strong></div>
                        <div class="inner-box p-2.5"><span class="text-slate-300 block text-xs mb-1">3. صافي المركز المالي</span><strong class="text-amber-300 text-sm font-black" id="net-worth-val">0</strong></div>
                    </div>
                    <div style="display:none" aria-hidden="true"><input id="sajana-tons" type="hidden" value="0"><input id="sajana-amount" type="hidden" value="0"><span id="res-comm"></span><span id="res-weight"></span><span id="res-bundles"></span></div>
                </div>
            </section>
            <!-- 5.5 المنظومة العالمية للتحليل البياني البصري التلقائي ورادار التنبؤ بالذكاء الاصطناعي للمخاطر -->
            <div id="auto-charts-slot" class="w-full mt-4"></div>
            <div id="curtain-drawer" style="display:none!important;" aria-hidden="true">
                <input id="cur-liq" type="hidden" value="0">
                <input id="cur-usd" type="hidden" value="0">
                <input id="cur-ar" type="hidden" value="0">
                <input id="cur-ap" type="hidden" value="0">
                <input id="cur-tons" type="hidden" value="0">
                <input id="cur-rebar" type="hidden" value="0">
            </div>

            <!-- 7. نافذة طباعة الفاتورة الفورية -->
            <div id="print-modal" class="fixed inset-0 bg-black/75 z-50 hidden items-center justify-center p-4">
                <div class="bg-white text-slate-900 rounded-2xl max-w-md w-full p-6 shadow-2xl num-font">
                    <div class="text-center border-b-2 border-slate-200 pb-3 mb-4">
                        <h2 class="text-xl font-black text-emerald-800">نظام السيطرة ERP</h2>
                        <p class="text-xs text-slate-500" id="prt-type">فاتورة مبيعات وأوزان معتمدة</p>
                    </div>
                    <div class="space-y-2 text-xs mb-4">
                        <div class="flex justify-between"><span>العميل / الجهة:</span><strong id="prt-client">-</strong></div>
                        <div class="flex justify-between"><span>الوزن الفعلي بالطن:</span><strong id="prt-tons">-</strong></div>
                        <div class="flex justify-between"><span>العدد المعادل (تجاري 135):</span><strong id="prt-bars">-</strong></div>
                        <div class="flex justify-between"><span>عدد الشيلات (15/شيلة):</span><strong id="prt-bundles">-</strong></div>
                        <div class="flex justify-between text-sm border-t pt-2 mt-2"><span>الإجمالي الكلي:</span><strong class="text-emerald-700 font-black" id="prt-total">-</strong></div>
                    </div>
                    <div class="flex gap-2">
                        <button onclick="window.print()" class="flex-1 py-2.5 rounded-xl bg-emerald-600 text-white font-bold text-xs">🖨️ طباعة الآن</button>
                        <button onclick="closePrintModal()" class="px-4 py-2.5 rounded-xl bg-slate-200 text-slate-800 font-bold text-xs">إغلاق</button>
                    </div>
                </div>
            </div>

            <!-- Hidden Legacy DOM Hooks -->
            <div style="display:none;" aria-hidden="true">
                <span id="current-scope-label"></span><span id="dash-live-fx-badge"></span><button id="dash-cur-toggle-btn"></button><span id="dash-top-jobs-count"></span>
                <span id="kpi-sales-title"></span><span id="kpi-sales"></span><span id="kpi-vault-liquidity"></span><span id="kpi-liquidity"></span><span id="kpi-monthly-profit"></span><span id="kpi-inventory"></span><span id="kpi-warehouses-count"></span><span id="kpi-alerts"></span>
                <span id="cf-summary-in"></span><span id="cf-summary-out"></span><span id="cf-summary-net"></span>
                <canvas id="customersChart"></canvas><canvas id="cashflowChart"></canvas><canvas id="categoryChart"></canvas><canvas id="inventoryChart"></canvas><canvas id="warehousesChart"></canvas>
                <table><tbody id="recent-transactions-tbody"></tbody></table><div id="pending-deliveries-list"></div><div id="low-stock-list"></div><div id="dashboard-jobs-list"></div>
            </div>
            <!-- 8. المحرك البرمجي الشامل -->
<script src="js/screens/magaiees_unified_dashboard-j1.js?v=<?= @filemtime(__DIR__ . '/js/screens/magaiees_unified_dashboard-j1.js') ?: '2027' ?>"></script>
        </div>
    </div>

    <!-- Dual-Tab Notifications & Alerts Control Modal Overlay -->
    <div id="notifications-dropdown" style="display:none; position:fixed; top:0; left:0; width: 100%; height:100vh; background:rgba(5,3,8,0.85);  z-index:9999; justify-content:center; align-items:center; opacity:0; transition: opacity 0.3s ease;" onclick="toggleNotifications()">
        <div class="glass-panel" style="width:95%; max-width:640px; max-height:85vh; overflow-y:auto; padding:22px; border:2px solid rgba(244,63,94,0.3); border-radius:24px; position:relative; box-shadow: 0 25px 60px rgba(0,0,0,0.7); background: rgba(14, 8, 28, 0.95);" onclick="event.stopPropagation()">
            
            <!-- Modal Header & Tabs -->
            <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:12px; margin-bottom:15px; flex-wrap:wrap; gap:8px;">
                <div style="display:flex; gap:8px;">
                    <button type="button" id="notif-tab-live-btn" onclick="switchModalNotifTab('LIVE')" style="padding:8px 14px; border-radius:12px; font-size:0.85rem; font-weight:800; border:1px solid #f43f5e; background:rgba(244,63,94,0.25); color:#fff; cursor:pointer; display:flex; align-items:center; gap:6px;">
                        <i class="fa-solid fa-bell text-rose-400"></i> الإنذارات النشطة
                    </button>
                    <button type="button" id="notif-tab-ctrl-btn" onclick="switchModalNotifTab('CTRL')" style="padding:8px 14px; border-radius:12px; font-size:0.85rem; font-weight:800; border:1px solid rgba(255,255,255,0.1); background:rgba(255,255,255,0.05); color:#94a3b8; cursor:pointer; display:flex; align-items:center; gap:6px;">
                        <i class="fa-solid fa-sliders text-amber-400"></i> 🎛️ التحكم في التنبيهات (On/Off)
                    </button>
                </div>
                <button type="button" onclick="toggleNotifications()" style="background:none; border:none; color:#94a3b8; font-size:1.3rem; cursor:pointer; padding:4px 8px; font-weight:900;">✕</button>
            </div>

            <!-- Tab 1: Live Alerts List -->
            <div id="modal-tab-live">
                <div id="notif-list" style="display:flex; flex-direction:column; gap:10px;">
                    <div style="color:var(--text-secondary); text-align:center; font-size:0.85rem; padding:15px;">جاري تحميل التنبيهات...</div>
                </div>
            </div>

            <!-- Tab 2: Quick Rules Control Panel -->
            <div id="modal-tab-ctrl" style="display:none;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; gap:8px; flex-wrap:wrap;">
                    <span style="font-size:0.8rem; color:#cbd5e1; font-weight:700;">🎛️ يمكنك تفعيل أو إيقاف أي تنبيه بنقرة واحدة:</span>
                    <a href="alarm.php" style="font-size:0.75rem; color:#38bdf8; text-decoration:none; font-weight:800; background:rgba(56,189,248,0.1); padding:4px 10px; border-radius:8px; border:1px solid rgba(56,189,248,0.25);">مركز التخصيص المتقدم ↗</a>
                </div>
                <div style="margin-bottom:10px;">
                    <input type="text" id="modal-rules-search" oninput="filterModalRules(this.value)" placeholder="🔍 ابحث عن أي تنبيه أو شرط..." style="width:100%; box-sizing:border-box; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.15); border-radius:10px; padding:7px 12px; color:#fff; font-size:0.8rem; outline:none; font-family:'Tajawal', sans-serif;">
                </div>
                <div id="modal-rules-list" style="display:flex; flex-direction:column; gap:8px; max-height:480px; overflow-y:auto; padding-right:4px;">
                    <div style="text-align:center; color:#94a3b8; font-size:0.85rem; padding:15px;">جاري تحميل قواعد التنبيهات...</div>
                </div>
            </div>

        </div>
    </div>

    <!-- Scripts -->
    <script defer src="js/localforage.min.js"></script>
    <script defer src="js/app.js?v=<?php echo filemtime('js/app.js'); ?>"></script>
<script src="js/screens/magaiees_unified_dashboard-j2.js?v=<?= @filemtime(__DIR__ . '/js/screens/magaiees_unified_dashboard-j2.js') ?: '2027' ?>"></script>

        <!-- AI CFO Modal -->
        <div id="aiCFO-modal" class="modal-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 10000; align-items: center; justify-content: center; direction: rtl;">
            <div class="glass-panel" style="width: 90%; max-width: 600px; max-height: 80vh; overflow-y: auto; padding: 25px; position: relative;">
                <button onclick="document.getElementById('aiCFO-modal').style.display='none'" style="position: absolute; top: 15px; left: 15px; background: none; border: none; color: #f43f5e; font-size: 1.5rem; cursor: pointer;">&times;</button>
                <h3 style="color: #0ea5e9; margin-bottom: 20px; font-weight: 800; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 10px;">
                    <span style="font-size: 1.5rem;">🤖</span> تقرير المستشار المالي (AI CFO)
                </h3>
                <div id="aiCFO-content" style="color: #e2e8f0; line-height: 1.8; font-size: 1.05rem;">
                    جاري تحليل بيانات الشركة واستخراج التقرير... يرجى الانتظار ⏳
                </div>
            </div>
        </div>

<script src="js/screens/magaiees_unified_dashboard-j3.js?v=<?= @filemtime(__DIR__ . '/js/screens/magaiees_unified_dashboard-j3.js') ?: '2027' ?>"></script>
    
        <!-- Client Support Tickets FAB (Removed as per user request to integrate into AI menu) -->

        <!-- Client Support Modal -->
        <div id="client-support-modal" class="modal-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7);  z-index: 10000; align-items: center; justify-content: center; padding: 20px; box-sizing: border-box;">
            <div class="glass-panel" style="width: 100%; max-width: 600px; max-height: 90vh; display: flex; flex-direction: column; padding: 0; overflow: hidden; border-radius: 20px;">
                <div style="padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; justify-content: space-between; align-items: center; background: rgba(0,0,0,0.2);">
                    <h3 style="margin: 0; font-size: 1.2rem; display: flex; align-items: center; gap: 10px; color: white;">
                        <i class="fa-solid fa-headset" style="color: #60a5fa;"></i> مركز الدعم الفني
                    </h3>
                    <button onclick="closeClientSupportModal()" style="background: transparent; border: none; color: #ef4444; cursor: pointer; display: flex; align-items: center; justify-content: center; padding: 5px; border-radius: 50%; transition: background 0.2s;" onmouseover="this.style.backgroundColor='rgba(239, 68, 68, 0.1)'" onmouseout="this.style.backgroundColor='transparent'">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>
                
                <div style="display: flex; border-bottom: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.1);">
                    <button onclick="switchSupportTab('list')" id="tab-btn-list" style="flex: 1; padding: 15px; background: transparent; border: none; color: white; cursor: pointer; border-bottom: 2px solid #3b82f6; font-weight: bold; outline: none; transition: all 0.2s;">تذاكري</button>
                    <button onclick="switchSupportTab('new')" id="tab-btn-new" style="flex: 1; padding: 15px; background: transparent; border: none; color: #94a3b8; cursor: pointer; border-bottom: 2px solid transparent; font-weight: bold; outline: none; transition: all 0.2s;">تذكرة جديدة</button>
                </div>

                <!-- Tab: Ticket List -->
                <div id="support-tab-list" style="padding: 20px; overflow-y: auto; flex: 1; min-height: 300px;">
                    <div id="client-tickets-container" style="display: flex; flex-direction: column; gap: 10px;">
                        <!-- Tickets load here -->
                    </div>
                </div>

                <!-- Tab: New Ticket -->
                <div id="support-tab-new" style="padding: 20px; display: none; overflow-y: auto; flex: 1; min-height: 300px;">
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 8px; color: #cbd5e1; font-size: 0.9rem;">عنوان المشكلة / الطلب</label>
                        <input type="text" id="new-ticket-subject" placeholder="مثال: مشكلة في طباعة الفاتورة" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.3); color: white; outline: none; box-sizing: border-box; font-family: inherit;">
                    </div>
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 8px; color: #cbd5e1; font-size: 0.9rem;">التفاصيل</label>
                        <textarea id="new-ticket-message" rows="5" placeholder="اشرح المشكلة بالتفصيل لمساعدتنا في حلها بسرعة..." style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.3); color: white; outline: none; box-sizing: border-box; resize: vertical; font-family: inherit;"></textarea>
                    </div>
                    <button onclick="submitNewClientTicket()" style="width: 100%; padding: 14px; background: linear-gradient(135deg, #3b82f6, #8b5cf6); color: white; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; transition: opacity 0.2s; font-family: inherit;" onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">إرسال التذكرة</button>
                </div>
                
                <!-- Tab: Ticket Conversation -->
                <div id="support-tab-chat" style="padding: 0; display: none; flex-direction: column; flex: 1; min-height: 300px;">
                    <div style="padding: 15px; background: rgba(0,0,0,0.2); border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; gap: 10px;">
                        <button onclick="switchSupportTab('list')" style="background: rgba(255,255,255,0.1); border: none; border-radius: 6px; color: white; width: 30px; height: 30px; cursor: pointer; display: flex; align-items: center; justify-content: center;"><i class="fa-solid fa-arrow-right"></i></button>
                        <h4 id="chat-ticket-subject" style="margin: 0; color: white; flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">...</h4>
                    </div>
                    <div id="chat-messages-container" style="flex: 1; padding: 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 15px; min-height: 250px;">
                        <!-- Messages -->
                    </div>
                    <div style="padding: 15px; background: rgba(0,0,0,0.2); border-top: 1px solid rgba(255,255,255,0.1); display: flex; gap: 10px;">
                        <input type="hidden" id="chat-ticket-id">
                        <input type="text" id="chat-reply-input" placeholder="اكتب ردك هنا..." style="flex: 1; padding: 12px 15px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.3); color: white; outline: none; font-family: inherit;" onkeypress="if(event.key==='Enter') sendClientReply()">
                        <button onclick="sendClientReply()" style="background: #10b981; color: white; border: none; border-radius: 50%; width: 45px; height: 45px; cursor: pointer; display: flex; align-items: center; justify-content: center; flex-shrink: 0; padding-right: 5px; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.1)'" onmouseout="this.style.transform='scale(1)'">
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" style="transform: rotate(180deg); pointer-events: none;">
                                <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z" style="pointer-events: none;"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <script>
        function openClientSupportModal() {
            document.getElementById('client-support-modal').style.display = 'flex';
            switchSupportTab('list');
            loadClientTickets();
        }

        function closeClientSupportModal() {
            document.getElementById('client-support-modal').style.display = 'none';
        }

        function switchSupportTab(tab) {
            document.getElementById('support-tab-list').style.display = tab === 'list' ? 'block' : 'none';
            document.getElementById('support-tab-new').style.display = tab === 'new' ? 'block' : 'none';
            document.getElementById('support-tab-chat').style.display = tab === 'chat' ? 'flex' : 'none';
            
            document.getElementById('tab-btn-list').style.borderBottomColor = tab === 'list' ? '#3b82f6' : 'transparent';
            document.getElementById('tab-btn-list').style.color = tab === 'list' ? 'white' : '#94a3b8';
            document.getElementById('tab-btn-new').style.borderBottomColor = tab === 'new' ? '#3b82f6' : 'transparent';
            document.getElementById('tab-btn-new').style.color = tab === 'new' ? 'white' : '#94a3b8';
        }

        async function loadClientTickets() {
            const container = document.getElementById('client-tickets-container');
            container.innerHTML = '<div style="text-align:center; padding: 20px; color: #94a3b8;"><i class="fa-solid fa-circle-notch fa-spin"></i> جاري التحميل...</div>';
            try {
                const res = await fetch('api_index.php?r=client-tickets', {
                    headers: { 'Authorization': 'Bearer ' + localStorage.getItem('authToken') }
                });
                const data = await res.json();
                if (data.success) {
                    if (data.tickets.length === 0) {
                        container.innerHTML = '<div style="text-align:center; padding: 30px; color: #64748b;"><i class="fa-solid fa-inbox" style="font-size: 3rem; margin-bottom: 15px; opacity: 0.5;"></i><br>لا توجد تذاكر حالية</div>';
                        return;
                    }
                    container.innerHTML = '';
                    data.tickets.forEach(tk => {
                        let statusColor = '#f59e0b'; let statusText = 'مفتوحة';
                        if (tk.status === 'in_progress') { statusColor = '#38bdf8'; statusText = 'قيد المعالجة'; }
                        if (tk.status === 'closed') { statusColor = '#10b981'; statusText = 'مغلقة'; }
                        
                        container.innerHTML += `
                            <div onclick="openClientTicketChat(${tk.id}, '${tk.subject.replace(/'/g, "\\'")}')" style="background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.05); padding: 15px; border-radius: 12px; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.05)'" onmouseout="this.style.background='rgba(0,0,0,0.3)'">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                    <strong style="color: white; font-size: 1.05rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 70%;">${tk.subject}</strong>
                                    <span style="background: ${statusColor}20; color: ${statusColor}; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: bold; border: 1px solid ${statusColor}40;">${statusText}</span>
                                </div>
                                <div style="color: #64748b; font-size: 0.8rem; display: flex; justify-content: space-between;">
                                    <span>تذكرة #${tk.id}</span>
                                    <span style="direction: ltr;">${new Date(tk.created_at).toLocaleString('ar-SA')}</span>
                                </div>
                            </div>
                        `;
                    });
                }
            } catch (e) {
                container.innerHTML = '<div style="text-align:center; color: #ef4444;">❌ خطأ في تحميل التذاكر</div>';
            }
        }

        async function submitNewClientTicket() {
            const subject = document.getElementById('new-ticket-subject').value.trim();
            const message = document.getElementById('new-ticket-message').value.trim();
            if (!subject || !message) {
                if (typeof showToast === 'function') showToast('يرجى كتابة عنوان وتفاصيل المشكلة', 'warning');
                else alert('يرجى كتابة عنوان وتفاصيل المشكلة');
                return;
            }
            try {
                const res = await fetch('api_index.php?r=client-tickets', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + localStorage.getItem('authToken') },
                    body: JSON.stringify({ subject, message })
                });
                const data = await res.json();
                if (data.success) {
                    document.getElementById('new-ticket-subject').value = '';
                    document.getElementById('new-ticket-message').value = '';
                    switchSupportTab('list');
                    loadClientTickets();
                    if (typeof showToast === 'function') showToast('✅ تم فتح التذكرة وإرسالها للدعم الفني', 'success');
                }
            } catch (e) {}
        }

        async function openClientTicketChat(id, subject) {
            document.getElementById('chat-ticket-id').value = id;
            document.getElementById('chat-ticket-subject').innerText = subject;
            switchSupportTab('chat');
            
            const container = document.getElementById('chat-messages-container');
            container.innerHTML = '<div style="text-align:center; padding: 20px; color: #94a3b8;"><i class="fa-solid fa-circle-notch fa-spin"></i> جاري التحميل...</div>';
            
            try {
                const res = await fetch(`api_index.php?r=client-tickets&a=replies&id=${id}`, {
                    headers: { 'Authorization': 'Bearer ' + localStorage.getItem('authToken') }
                });
                const data = await res.json();
                if (data.success) {
                    container.innerHTML = '';
                    data.replies.forEach(rep => {
                        const isClient = rep.sender === 'client';
                        const align = isClient ? 'flex-start' : 'flex-end';
                        const bg = isClient ? '#3b82f6' : 'rgba(255,255,255,0.1)';
                        const color = isClient ? 'white' : '#cbd5e1';
                        const radius = isClient ? '15px 15px 0 15px' : '15px 15px 15px 0';
                        const name = isClient ? 'أنت' : 'الدعم الفني';
                        const icon = isClient ? 'fa-user' : 'fa-headset';
                        
                        container.innerHTML += `
                            <div style="align-self: ${align}; max-width: 85%; display: flex; flex-direction: column; gap: 5px;">
                                <span style="font-size: 0.75rem; color: #64748b; margin: 0 5px; align-self: ${align}; display: flex; align-items: center; gap: 5px;"><i class="fa-solid ${icon}"></i> ${name}</span>
                                <div style="background: ${bg}; color: ${color}; padding: 12px 18px; border-radius: ${radius}; font-size: 0.95rem; line-height: 1.6; border: 1px solid rgba(255,255,255,0.05);">
                                    ${rep.message.replace(/\n/g, '<br>')}
                                </div>
                                <span style="font-size: 0.7rem; color: #475569; align-self: ${align}; direction: ltr;">${new Date(rep.created_at).toLocaleString('ar-SA')}</span>
                            </div>
                        `;
                    });
                    if (data.replies.length === 0) {
                        container.innerHTML = '<div style="text-align:center; padding: 20px; color: #64748b;">لا توجد ردود حتى الآن</div>';
                    }
                    setTimeout(() => container.scrollTop = container.scrollHeight, 100);
                }
            } catch (e) {
                container.innerHTML = '<div style="text-align:center; color: #ef4444;">❌ خطأ في تحميل الردود</div>';
            }
        }

        async function sendClientReply() {
            const id = document.getElementById('chat-ticket-id').value;
            const input = document.getElementById('chat-reply-input');
            const message = input.value.trim();
            if (!message) return;
            
            input.disabled = true;
            try {
                const res = await fetch('api_index.php?r=client-tickets&a=reply', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + localStorage.getItem('authToken') },
                    body: JSON.stringify({ id, message })
                });
                const data = await res.json();
                if (data.success) {
                    input.value = '';
                    openClientTicketChat(id, document.getElementById('chat-ticket-subject').innerText);
                } else {
                    if (typeof showToast === 'function') showToast(data.error || 'خطأ في إرسال الرد', 'error');
                    else alert(data.error || 'خطأ في إرسال الرد');
                }
            } catch (e) {
                console.error("Reply Error: ", e);
                alert("حدث خطأ غير متوقع: " + e.message);
            }
            input.disabled = false;
            input.focus();
        }
        </script>
<script defer src="js/magaies-offline-sync.js?v=20261014"></script>
<script defer src="js/unified-brain.js?v=20260722"></script>
<script defer src="js/dashboard-zero-demo-live-2027.js?v=<?= @filemtime(__DIR__ . '/js/dashboard-zero-demo-live-2027.js') ?: '2027' ?>"></script>
<script defer src="js/dashboard-kpi-drilldown-2027.js?v=<?= @filemtime(__DIR__ . '/js/dashboard-kpi-drilldown-2027.js') ?: '2027' ?>"></script>
</body>
</html>
