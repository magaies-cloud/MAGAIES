/**
 * ═══════════════════════════════════════════════════════════════════════════
 * ✨ AL-SAYTARA SPARKLING ICON — UNIVERSAL FIRST-OPEN AUTO-INSTALL ENGINE (2027)
 * ═══════════════════════════════════════════════════════════════════════════
 * Installs / prompts the sparkling Al-Saytara icon (alsaytara-glow) onto the
 * Home Screen (Android / iPhone / iPad) or Desktop (Windows / Mac / Linux)
 * right from the VERY FIRST OPEN so users launch the icon instead of the link.
 *
 * Platform Behavior:
 * 1. Already installed (standalone PWA): stays completely silent (0 UI clutter).
 * 2. Local Windows XAMPP (localhost): silently places the sparkling .lnk shortcut
 *    directly onto Desktop on first open via api/install_desktop_icon.php.
 * 3. Android / Windows / Mac / ChromeOS (Chrome, Edge, Samsung Internet, Brave):
 *    Captures `beforeinstallprompt` immediately & shows the sparkling 1-tap
 *    First-Open Install Banner + smart first-neutral-tap native install prompt.
 * 4. iOS Safari (iPhone / iPad): shows the sparkling Al-Saytara card with visual
 *    2-step arrow instructions to Share -> Add to Home Screen.
 * 5. WhatsApp / Facebook / Instagram In-App WebViews: offers 1-tap "Open in Chrome"
 *    (Android intent://) or Safari guidance so installation succeeds on first try.
 * 6. Non-PWA Desktop Browsers (Firefox / Safari macOS): offers 1-click sparkling
 *    desktop shortcut (.url / .webloc) + address-bar install guidance.
 */
(function () {
    'use strict';

    if (window.__SAYTARA_AUTO_INSTALL_INIT__) return;
    window.__SAYTARA_AUTO_INSTALL_INIT__ = true;

    // Never run inside embedded iframes or seamless radio carrier child frames
    if (window.self !== window.top) return;

    const ICON_192 = 'assets/logo_obsidian_24k_192.png?v=2027_24k_v12';
    const ICON_256 = 'assets/logo_obsidian_24k.png?v=2027_24k_v12';
    const ICON_512 = 'assets/logo_obsidian_24k.png?v=2027_24k_v12';
    const ICON_ICO = 'assets/logo_obsidian_24k.ico?v=2027_24k_v12';
    const MANIFEST_URL = 'manifest.json?v=2027_24k_v12';
    const INSTALLED_KEY = 'saytara_pwa_installed_v3';
    const DISMISS_SESSION_KEY = 'saytara_install_dismissed_session';
    const LOCAL_DESK_KEY = 'saytara_local_desk_ico_v2';

    const ua = navigator.userAgent || '';
    const isIOS = (/iPhone|iPad|iPod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)) && !window.MSStream;
    const isAndroid = /Android/i.test(ua);
    const isMobile = isIOS || isAndroid || /Mobile|Tablet|Mobi/i.test(ua);
    const isMac = /Macintosh|Mac OS X/i.test(ua) && !isIOS;
    const isLocalhost = /^(localhost|127\.0\.0\.1|::1)$/i.test(location.hostname || '');
    const isInAppBrowser = /FBAN|FBAV|Instagram|WhatsApp|Line\/|Snapchat|Twitter|MicroMessenger|;\s*wv\)/i.test(ua);
    const isStandalone = (function () {
        try {
            return window.matchMedia('(display-mode: standalone)').matches
                || window.matchMedia('(display-mode: window-controls-overlay)').matches
                || window.matchMedia('(display-mode: fullscreen)').matches
                || window.matchMedia('(display-mode: minimal-ui)').matches
                || (window.navigator.standalone === true);
        } catch (_) { return false; }
    })();

    // Ensure sparkling manifest + icons exist in <head> on every page
    function ensureSparklingHeadMeta() {
        try {
            const head = document.head || document.documentElement;
            if (!head) return;
            if (!document.querySelector('link[rel="manifest"]')) {
                const ml = document.createElement('link');
                ml.rel = 'manifest';
                ml.href = MANIFEST_URL;
                head.appendChild(ml);
            }
            const apple = document.querySelector('link[rel="apple-touch-icon"]');
            if (apple) {
                apple.href = ICON_192;
            } else {
                const al = document.createElement('link');
                al.rel = 'apple-touch-icon';
                al.setAttribute('sizes', '180x180');
                al.href = ICON_192;
                head.appendChild(al);
            }
            if (!document.querySelector('meta[name="apple-mobile-web-app-capable"]')) {
                const m1 = document.createElement('meta');
                m1.name = 'apple-mobile-web-app-capable';
                m1.content = 'yes';
                head.appendChild(m1);
            }
            const titleMeta = document.querySelector('meta[name="apple-mobile-web-app-title"]');
            if (titleMeta) titleMeta.content = 'السيطرة';
            else {
                const m2 = document.createElement('meta');
                m2.name = 'apple-mobile-web-app-title';
                m2.content = 'السيطرة';
                head.appendChild(m2);
            }
        } catch (_) {}
    }
    ensureSparklingHeadMeta();

    // Already running inside the installed standalone app -> persist flag and stop
    if (isStandalone) {
        try {
            localStorage.setItem(INSTALLED_KEY, '1');
            localStorage.setItem('magaiees_pwa_installed', '1');
        } catch (_) {}
        return;
    }

    // Register Service Worker early so Chrome/Edge/Android fire beforeinstallprompt on the VERY first visit
    if ('serviceWorker' in navigator) {
        const regSw = function () {
            try {
                (window.__mgSwRegPromise = window.__mgSwRegPromise || navigator.serviceWorker.register('./sw-live.php?v=2027_01_01_v230', { scope: './', updateViaCache: 'none' })).catch(function () {});
            } catch (_) {}
        };
        if (document.readyState === 'complete' || document.readyState === 'interactive') regSw();
        else window.addEventListener('DOMContentLoaded', regSw, { once: true });
    }

    let deferredPrompt = window.__magaiesDeferredPwaPrompt || (window.PWAManager && window.PWAManager.deferredPrompt) || null;
    let promptResolved = false;

    function getCurrentAppUrl() {
        try {
            const origin = location.origin;
            const path = location.pathname || '/';
            const dir = path.substring(0, path.lastIndexOf('/') + 1);
            return origin + dir;
        } catch (_) {
            return location.href;
        }
    }

    function getCurrentSubdomain() {
        try {
            const u = JSON.parse(localStorage.getItem('user') || '{}');
            if (u && u.subdomain) return String(u.subdomain).trim();
            const saved = localStorage.getItem('magaiees_last_subdomain');
            if (saved) return String(saved).trim();
            const parts = (location.hostname || '').toLowerCase().split('.');
            if (parts.length > 2 && parts[0] !== 'www') return parts[0];
        } catch (_) {}
        return '';
    }

    function showSparklingToast(msg) {
        try {
            if (typeof window.showModernToast === 'function') {
                window.showModernToast(msg, 'success', 4800);
                return;
            }
            if (typeof window.showToast === 'function') {
                window.showToast(msg, 'success', 4800);
                return;
            }
            const t = document.createElement('div');
            t.style.cssText = 'position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:2147483647;background:linear-gradient(135deg,#022c22,#065f46);border:2px solid #fbbf24;color:#fef9c3;padding:12px 20px;border-radius:16px;font-family:Cairo,Tajawal,system-ui,sans-serif;font-weight:900;font-size:13.5px;direction:rtl;box-shadow:0 18px 45px rgba(0,0,0,0.75),0 0 24px rgba(251,191,36,0.45);max-width:92vw;text-align:center;';
            t.textContent = msg;
            (document.body || document.documentElement).appendChild(t);
            setTimeout(function () { try { t.remove(); } catch (_) {} }, 5000);
        } catch (_) {}
    }

    function injectStyles() {
        if (document.getElementById('saytara-auto-install-css')) return;
        const st = document.createElement('style');
        st.id = 'saytara-auto-install-css';
        st.textContent = `
            @keyframes saytaraGlowFloat {
                0%, 100% { transform: translateY(0) scale(1); filter: drop-shadow(0 0 10px rgba(251,191,36,0.85)); }
                50% { transform: translateY(-2px) scale(1.06); filter: drop-shadow(0 0 20px rgba(253,224,71,1)); }
            }
            @keyframes saytaraSheenSweep {
                0% { transform: translateX(140%) skewX(-24deg); }
                100% { transform: translateX(-140%) skewX(-24deg); }
            }
            @keyframes saytaraBarEnter {
                from { opacity: 0; transform: translate(-50%, 24px) scale(0.96); }
                to { opacity: 1; transform: translate(-50%, 0) scale(1); }
            }
            #saytara-first-open-install-bar {
                position: fixed !important;
                bottom: 14px !important;
                left: 50% !important;
                transform: translateX(-50%) !important;
                z-index: 2147483644 !important;
                width: min(560px, calc(100vw - 20px)) !important;
                background: linear-gradient(135deg, rgba(4, 9, 26, 0.98) 0%, rgba(15, 23, 42, 0.98) 55%, rgba(28, 18, 4, 0.98) 100%) !important;
                border: 2px solid #fbbf24 !important;
                border-radius: 20px !important;
                padding: 11px 14px !important;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.88), 0 0 32px rgba(251, 191, 36, 0.38), inset 0 1px 0 rgba(254, 240, 138, 0.32) !important;
                direction: rtl !important;
                font-family: 'Cairo', 'Tajawal', system-ui, -apple-system, sans-serif !important;
                color: #ffffff !important;
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                gap: 11px !important;
                box-sizing: border-box !important;
                overflow: hidden !important;
                animation: saytaraBarEnter 0.32s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
            }
            #saytara-first-open-install-bar::before {
                content: '' !important;
                position: absolute !important;
                inset: 0 !important;
                width: 45% !important;
                background: linear-gradient(90deg, transparent, rgba(254, 240, 138, 0.16), transparent) !important;
                pointer-events: none !important;
                animation: saytaraSheenSweep 3.4s infinite linear !important;
            }
            .saytara-inst-icon-wrap {
                position: relative !important;
                width: 64px !important;
                height: 64px !important;
                border-radius: 16px !important;
                background: #000000 !important;
                border: 2.2px solid #fde047 !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                flex-shrink: 0 !important;
                overflow: hidden !important;
                box-shadow: 0 0 24px rgba(251, 191, 36, 0.72) !important;
            }
            .saytara-inst-icon-wrap img {
                width: 100% !important;
                height: 100% !important;
                object-fit: contain !important;
                background: #000000 !important;
            }
            .saytara-inst-copy {
                flex: 1 !important;
                min-width: 0 !important;
                text-align: right !important;
            }
            .saytara-inst-title {
                font-size: 13.8px !important;
                font-weight: 900 !important;
                color: #fef08a !important;
                -webkit-text-fill-color: #fef08a !important;
                line-height: 1.28 !important;
                margin: 0 0 2px !important;
            }
            .saytara-inst-sub {
                font-size: 11.4px !important;
                font-weight: 700 !important;
                color: #e2e8f0 !important;
                -webkit-text-fill-color: #e2e8f0 !important;
                line-height: 1.38 !important;
                margin: 0 !important;
            }
            .saytara-inst-actions {
                display: flex !important;
                align-items: center !important;
                gap: 6px !important;
                flex-shrink: 0 !important;
            }
            .saytara-inst-cta {
                background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 52%, #d97706 100%) !important;
                color: #020617 !important;
                -webkit-text-fill-color: #020617 !important;
                border: 1.5px solid #fef9c3 !important;
                border-radius: 12px !important;
                padding: 9px 14px !important;
                font-family: inherit !important;
                font-size: 12.6px !important;
                font-weight: 900 !important;
                cursor: pointer !important;
                white-space: nowrap !important;
                box-shadow: 0 4px 18px rgba(251, 191, 36, 0.55) !important;
                text-decoration: none !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 5px !important;
            }
            .saytara-inst-close {
                width: 30px !important;
                height: 30px !important;
                border-radius: 9px !important;
                background: rgba(255, 255, 255, 0.1) !important;
                border: 1px solid rgba(255, 255, 255, 0.22) !important;
                color: #cbd5e1 !important;
                -webkit-text-fill-color: #cbd5e1 !important;
                font-size: 13px !important;
                font-weight: 900 !important;
                cursor: pointer !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                flex-shrink: 0 !important;
            }
            @media (max-width: 560px) {
                #saytara-first-open-install-bar {
                    flex-wrap: wrap !important;
                    padding: 10px 12px !important;
                    bottom: max(10px, env(safe-area-inset-bottom)) !important;
                }
                .saytara-inst-actions {
                    width: 100% !important;
                    justify-content: space-between !important;
                    margin-top: 4px !important;
                }
                .saytara-inst-cta {
                    flex: 1 !important;
                    padding: 10px 12px !important;
                    font-size: 13px !important;
                }
            }
        `;
        (document.head || document.documentElement).appendChild(st);
    }

    function removeInstallBar() {
        const el = document.getElementById('saytara-first-open-install-bar');
        if (el) el.remove();
        const modal = document.getElementById('saytara-install-guide-modal');
        if (modal) modal.remove();
    }

    function dismissInstallBar() {
        try { sessionStorage.setItem(DISMISS_SESSION_KEY, '1'); } catch (_) {}
        removeInstallBar();
    }

    function downloadDesktopShortcutFile() {
        const targetUrl = getCurrentAppUrl();
        const icoUrl = targetUrl + 'assets/logo_obsidian_24k.ico';
        if (isMac) {
            const webloc = '<?xml version="1.0" encoding="UTF-8"?>\n<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">\n<plist version="1.0"><dict><key>URL</key><string>' + targetUrl + '</string></dict></plist>';
            const blob = new Blob([webloc], { type: 'application/octet-stream' });
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'AlSaytara-ERP.webloc';
            document.body.appendChild(a);
            a.click();
            setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
            showSparklingToast('✨ تم تنزيل اختصار Mac — اسحبه إلى سطح المكتب للفتح المباشر!');
        } else {
            // Self-contained 1-click Windows Desktop Shortcut Installer: drops crisp 24K .lnk directly onto Desktop + OneDrive Desktop
            const safeUrl = targetUrl.replace(/'/g, "''");
            const safeIco = icoUrl.replace(/'/g, "''");
            const psCmd = [
                "$d=Join-Path $env:LOCALAPPDATA 'AlSaytaraERP'; New-Item -ItemType Directory -Path $d -Force | Out-Null;",
                "$ico=Join-Path $d 'logo_obsidian_24k.ico'; try{Invoke-WebRequest -UseBasicParsing -Uri '" + safeIco + "' -OutFile $ico}catch{};",
                "$exe=''; foreach($c in @('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe','C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',(Join-Path $env:LOCALAPPDATA 'Google\\Chrome\\Application\\chrome.exe'),'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe','C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe')){if(Test-Path $c){$exe=$c;break}};",
                "$w=New-Object -ComObject WScript.Shell; $desks=@([Environment]::GetFolderPath('Desktop'),(Join-Path $env:USERPROFILE 'Desktop')) | Where-Object {$_ -and (Test-Path $_)} | Select-Object -Unique;",
                "foreach($dk in $desks){ $s=$w.CreateShortcut((Join-Path $dk 'Al-Saytara ERP.lnk')); if($exe){$s.TargetPath=$exe; $s.Arguments='--app=" + safeUrl + "'}else{$s.TargetPath='" + safeUrl + "'}; if(Test-Path $ico){$s.IconLocation=$ico+',0'}; $s.Description='Al-Saytara ERP'; $s.Save(); };",
                "Start-Process 'ie4uinit.exe' '-show' -WindowStyle Hidden -ErrorAction SilentlyContinue"
            ].join(' ');
            const cmdLines = [
                '@echo off',
                'title Al-Saytara ERP Desktop Installer',
                'powershell -NoProfile -ExecutionPolicy Bypass -Command "' + psCmd.replace(/"/g, '\\"') + '"',
                'exit /b 0'
            ].join('\r\n');
            const blob = new Blob([cmdLines], { type: 'application/octet-stream' });
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'Install-AlSaytara-Desktop-Icon.cmd';
            document.body.appendChild(a);
            a.click();
            setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
            showSparklingToast('✨ اضغط مرتين على الملف المُنزَّل (Install-AlSaytara-Desktop-Icon.cmd) لتنزل أيقونة السيطرة 24K فوراً على سطح المكتب!');
        }
    }

    function showVisualInstallGuideModal() {
        const existing = document.getElementById('saytara-install-guide-modal');
        if (existing) existing.remove();

        const modal = document.createElement('div');
        modal.id = 'saytara-install-guide-modal';
        modal.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.86);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,Tajawal,system-ui,sans-serif;';
        modal.onclick = function (ev) { if (ev.target === modal) modal.remove(); };

        let stepsHtml = '';
        if (isIOS) {
            stepsHtml = `
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                    <span style="width:26px;height:26px;border-radius:50%;background:#0284c7;color:#fff;font-weight:900;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">1</span>
                    <span>اضغط زر <b>المشاركة (Share ⎙)</b> أسفل شاشة Safari</span>
                </div>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                    <span style="width:26px;height:26px;border-radius:50%;background:#f59e0b;color:#020617;font-weight:900;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">2</span>
                    <span>اختر <b>«إضافة إلى الشاشة الرئيسية»</b> (Add to Home Screen)</span>
                </div>
                <div style="display:flex;align-items:center;gap:10px;">
                    <span style="width:26px;height:26px;border-radius:50%;background:#10b981;color:#fff;font-weight:900;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">3</span>
                    <span>اضغط <b>«إضافة»</b> وستنزل أيقونة السيطرة المتلألئة مباشرة على شاشة الآيفون</span>
                </div>`;
        } else if (isMobile) {
            stepsHtml = `
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                    <span style="width:26px;height:26px;border-radius:50%;background:#0284c7;color:#fff;font-weight:900;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">1</span>
                    <span>اضغط على قائمة المتصفح <b>(⋮)</b> في أعلى أو أسفل الشاشة</span>
                </div>
                <div style="display:flex;align-items:center;gap:10px;">
                    <span style="width:26px;height:26px;border-radius:50%;background:#10b981;color:#fff;font-weight:900;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">2</span>
                    <span>اختر <b>«تثبيت التطبيق»</b> أو <b>«إضافة إلى الشاشة الرئيسية»</b> لتنزل الأيقونة فوراً</span>
                </div>`;
        } else {
            stepsHtml = `
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                    <span style="width:26px;height:26px;border-radius:50%;background:#0284c7;color:#fff;font-weight:900;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">1</span>
                    <span>في شريط العنوان أعلى المتصفح (يمين أو يسار الرابط) اضغط أيقونة التثبيت <b>(🖥️↓ أو ⊕)</b> ثم اضغط <b>«تثبيت / Install»</b></span>
                </div>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                    <span style="width:26px;height:26px;border-radius:50%;background:#f59e0b;color:#020617;font-weight:900;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">2</span>
                    <span>أو اضغط القائمة <b>(⋮)</b> أعلى المتصفح ← <b>«البث والحفظ والمشاركة»</b> ← <b>«تثبيت الصفحة كتطبيق»</b> لتنزل الأيقونة السوداء المتلألئة مباشرة على سطح المكتب</span>
                </div>
                <div style="display:flex;align-items:center;gap:10px;">
                    <span style="width:26px;height:26px;border-radius:50%;background:#10b981;color:#fff;font-weight:900;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">3</span>
                    <span>إذا كنت مثبتاً نسخة قديمة سابقاً: احذفها أولاً من سطح المكتب أو <b>chrome://apps</b> ثم حدّث الصفحة</span>
                </div>`;
        }

        const desktopAction = !isMobile
            ? '<button type="button" id="saytara-guide-dl-btn" style="width:100%;margin-top:12px;padding:11px;border-radius:12px;border:1.5px solid #fef08a;background:linear-gradient(135deg,#f59e0b,#d97706);color:#020617;font-family:inherit;font-size:13.5px;font-weight:900;cursor:pointer;">💻 مثبّت سطح المكتب الفوري (ينشئ الأيقونة 24K مباشرة)</button>'
            : '';

        modal.innerHTML = `
            <div style="width:100%;max-width:450px;background:linear-gradient(160deg,#04091a,#0f172a);border:2px solid #fbbf24;border-radius:22px;padding:20px;color:#fff;box-shadow:0 24px 65px rgba(0,0,0,0.92),0 0 35px rgba(251,191,36,0.35);position:relative;text-align:center;">
                <button type="button" id="saytara-guide-close-x" style="position:absolute;top:12px;left:12px;width:30px;height:30px;border-radius:8px;border:1px solid rgba(255,255,255,0.22);background:rgba(255,255,255,0.08);color:#fff;font-weight:900;cursor:pointer;">✕</button>
                <div style="width:92px;height:92px;margin:0 auto 12px;border-radius:22px;background:#000000;border:2.4px solid #fde047;display:flex;align-items:center;justify-content:center;overflow:hidden;box-shadow:0 0 34px rgba(251,191,36,0.72);">
                    <img src="${ICON_256}" alt="السيطرة" style="width:100%;height:100%;object-fit:contain;background:#000000;">
                </div>
                <h3 style="margin:0 0 4px;font-size:16.5px;font-weight:900;color:#fef08a;">✨ تثبيت أيقونة السيطرة المتلألئة على سطح المكتب</h3>
                <p style="margin:0 0 12px;font-size:12px;color:#cbd5e1;font-weight:700;">لتنزل الأيقونة الكبيرة المتلألئة مباشرة على سطح المكتب وتعمل بدل الرابط</p>
                <div id="saytara-guide-live-native-slot" style="margin-bottom:10px;display:none;">
                    <button type="button" id="saytara-guide-instant-btn" style="width:100%;padding:12px;border-radius:13px;border:2px solid #fef08a;background:linear-gradient(135deg,#10b981,#059669);color:#ffffff;font-family:inherit;font-size:14px;font-weight:900;cursor:pointer;box-shadow:0 0 22px rgba(16,185,129,0.55);">⚡ تثبيت فوري الآن على سطح المكتب</button>
                </div>
                <div style="background:rgba(30,41,59,0.75);border:1px solid rgba(251,191,36,0.3);border-radius:14px;padding:13px;text-align:right;font-size:12.6px;line-height:1.65;color:#f8fafc;">
                    ${stepsHtml}
                </div>
                ${desktopAction}
                <button type="button" id="saytara-guide-ok-btn" style="width:100%;margin-top:10px;padding:10px;border-radius:12px;border:1px solid rgba(56,189,248,0.5);background:rgba(14,165,233,0.2);color:#e0f2fe;font-family:inherit;font-size:13px;font-weight:900;cursor:pointer;">تم ✓</button>
            </div>`;
        (document.body || document.documentElement).appendChild(modal);
        const closeFn = function () { modal.remove(); };
        const xBtn = document.getElementById('saytara-guide-close-x');
        const okBtn = document.getElementById('saytara-guide-ok-btn');
        const dlBtn = document.getElementById('saytara-guide-dl-btn');
        if (xBtn) xBtn.onclick = closeFn;
        if (okBtn) okBtn.onclick = closeFn;
        if (dlBtn) dlBtn.onclick = function () { downloadDesktopShortcutFile(); closeFn(); };
        const liveSlot = document.getElementById('saytara-guide-live-native-slot');
        const instantBtn = document.getElementById('saytara-guide-instant-btn');
        if (liveSlot && instantBtn && getActiveDeferredPrompt()) {
            liveSlot.style.display = 'block';
            instantBtn.onclick = function () { closeFn(); triggerInstantInstall(); };
        }
    }

    function getActiveDeferredPrompt() {
        return deferredPrompt
            || window.__magaiesDeferredPwaPrompt
            || (window.PWAManager && window.PWAManager.deferredPrompt)
            || (window.MagaiesOffline && window.MagaiesOffline.deferredPrompt)
            || null;
    }

    function clearAllDeferredPrompts() {
        deferredPrompt = null;
        window.__magaiesDeferredPwaPrompt = null;
        if (window.PWAManager) window.PWAManager.deferredPrompt = null;
        if (window.MagaiesOffline) window.MagaiesOffline.deferredPrompt = null;
    }

    function triggerInstantInstall() {
        // 1. MUST invoke prompt() SYNCHRONOUSLY inside user click (zero awaits beforehand!) so Chrome/Edge Desktop never drops user activation
        const promptEv = getActiveDeferredPrompt();
        if (promptEv && typeof promptEv.prompt === 'function') {
            try {
                const pRet = promptEv.prompt();
                Promise.resolve(pRet).then(function () {
                    return promptEv.userChoice;
                }).then(function (choice) {
                    clearAllDeferredPrompts();
                    if (choice && choice.outcome === 'accepted') {
                        promptResolved = true;
                        try {
                            localStorage.setItem(INSTALLED_KEY, '1');
                            localStorage.setItem('magaiees_pwa_installed', '1');
                        } catch (_) {}
                        removeInstallBar();
                        showSparklingToast('🎉 تم تثبيت أيقونة السيطرة المتلألئة بنجاح على سطح المكتب / الشاشة الرئيسية!');
                    }
                }).catch(function () {
                    clearAllDeferredPrompts();
                    showVisualInstallGuideModal();
                });
                return true;
            } catch (_) {
                clearAllDeferredPrompts();
            }
        }

        // 2. Android In-App Browser (WhatsApp / Facebook): open directly in Chrome for instant 1-tap install
        if (isAndroid && isInAppBrowser) {
            try {
                const cleanUrl = location.href.replace(/^https?:\/\//i, '');
                const scheme = location.protocol === 'https:' ? 'https' : 'http';
                location.href = 'intent://' + cleanUrl + '#Intent;scheme=' + scheme + ';package=com.android.chrome;end';
                return true;
            } catch (_) {}
        }

        // 3. Local Windows Laptop (XAMPP localhost): create real glowing .lnk directly on Desktop
        if (isLocalhost && !isMobile) {
            fetch('api/install_desktop_icon.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ env: 'auto', subdomain: getCurrentSubdomain() })
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (res && res.success) {
                    try { localStorage.setItem(LOCAL_DESK_KEY, '1'); } catch (_) {}
                    removeInstallBar();
                    showSparklingToast('✨ تم وضع أيقونة السيطرة المتلألئة على سطح المكتب مباشرة بنجاح!');
                } else {
                    showVisualInstallGuideModal();
                }
            }).catch(function () {
                showVisualInstallGuideModal();
            });
            return true;
        }

        // 4. Non-localhost Windows Desktop when Chrome/Edge hasn't armed beforeinstallprompt:
        //    ZERO extra modal steps — 1 click immediately triggers the 1-Click Windows 24K Desktop Icon Installer!
        if (!isMobile && !isMac && !isLocalhost) {
            downloadDesktopShortcutFile();
            return true;
        }

        // 5. iOS Safari or macOS fallback -> clear visual guide
        showVisualInstallGuideModal();
        return false;
    }

    function renderFirstOpenInstallBar() {
        if (isStandalone || promptResolved) return;
        try {
            if (sessionStorage.getItem(DISMISS_SESSION_KEY) === '1') return;
        } catch (_) {}
        if (!document.body) return;

        injectStyles();
        let bar = document.getElementById('saytara-first-open-install-bar');
        const hasNativePrompt = !!getActiveDeferredPrompt();

        let title = isMobile ? '✨ تثبيت أيقونة السيطرة المتلألئة' : '✨ تثبيت أيقونة السيطرة على سطح المكتب';
        let sub = isMobile
            ? 'ثبّت الأيقونة على شاشة الجوال الآن لتفتح النظام مباشرة بدل الرابط'
            : (hasNativePrompt
                ? 'بضغطة واحدة تنزل الأيقونة الكبيرة المتلألئة فوراً على سطح المكتب وتفتح النظام مباشرة'
                : 'ثبّت الأيقونة الكبيرة المتلألئة على سطح المكتب لتفتح النظام مباشرة بدل الرابط');
        let ctaLabel = hasNativePrompt
            ? (isMobile ? '⚡ تثبيت الأيقونة الآن' : '⚡ تثبيت فوري على سطح المكتب')
            : (isIOS ? '📲 إضافة للشاشة الرئيسية' : (isAndroid && isInAppBrowser ? '🌐 فتح في Chrome وتثبيت' : (isMobile ? '📲 تثبيت التطبيق' : '💻 تثبيت على سطح المكتب')));

        if (isAndroid && isInAppBrowser && !hasNativePrompt) {
            sub = 'افتح الرابط في Chrome لتنزل أيقونة السيطرة المتلألئة مباشرة على شاشة الجوال';
        } else if (isIOS) {
            sub = 'أضف أيقونة السيطرة المتلألئة لشاشة الآيفون بضغطتين لتعمل محل الرابط';
        }

        if (bar) {
            const btn = bar.querySelector('.saytara-inst-cta');
            const subEl = bar.querySelector('.saytara-inst-sub');
            const titleEl = bar.querySelector('.saytara-inst-title');
            if (btn) btn.textContent = ctaLabel;
            if (subEl) subEl.textContent = sub;
            if (titleEl) titleEl.textContent = title;
            return;
        }

        bar = document.createElement('div');
        bar.id = 'saytara-first-open-install-bar';
        bar.setAttribute('role', 'dialog');
        bar.setAttribute('aria-label', 'تثبيت أيقونة السيطرة');
        bar.innerHTML = `
            <div class="saytara-inst-icon-wrap">
                <img src="${ICON_256}" alt="السيطرة">
            </div>
            <div class="saytara-inst-copy">
                <div class="saytara-inst-title">${title}</div>
                <div class="saytara-inst-sub">${sub}</div>
            </div>
            <div class="saytara-inst-actions">
                <button type="button" class="saytara-inst-cta">${ctaLabel}</button>
                <button type="button" class="saytara-inst-close" title="لاحقاً">✕</button>
            </div>
        `;
        document.body.appendChild(bar);
        const ctaBtn = bar.querySelector('.saytara-inst-cta');
        const closeBtn = bar.querySelector('.saytara-inst-close');
        if (ctaBtn) ctaBtn.addEventListener('click', function (ev) { ev.stopPropagation(); triggerInstantInstall(); });
        if (closeBtn) closeBtn.addEventListener('click', function (ev) { ev.stopPropagation(); dismissInstallBar(); });
    }

    // Capture native Chromium install prompt IMMEDIATELY (never consume on random clicks; keep ready for CTA click!)
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        window.__magaiesDeferredPwaPrompt = e;
        if (window.PWAManager) window.PWAManager.deferredPrompt = e;
        if (window.MagaiesOffline) window.MagaiesOffline.deferredPrompt = e;
        // Browser confirms app is NOT currently installed -> clear any stale installed flag
        try { localStorage.removeItem(INSTALLED_KEY); } catch (_) {}
        if (document.body) {
            renderFirstOpenInstallBar();
            const liveSlot = document.getElementById('saytara-guide-live-native-slot');
            const instantBtn = document.getElementById('saytara-guide-instant-btn');
            if (liveSlot && instantBtn) {
                liveSlot.style.display = 'block';
                instantBtn.onclick = function () {
                    const m = document.getElementById('saytara-install-guide-modal');
                    if (m) m.remove();
                    triggerInstantInstall();
                };
            }
        } else {
            document.addEventListener('DOMContentLoaded', renderFirstOpenInstallBar, { once: true });
        }
    });

    // Listen for confirmed OS installation
    window.addEventListener('appinstalled', function () {
        promptResolved = true;
        clearAllDeferredPrompts();
        if (window.PWAManager) window.PWAManager.isStandalone = true;
        try {
            localStorage.setItem(INSTALLED_KEY, '1');
            localStorage.setItem('magaiees_pwa_installed', '1');
        } catch (_) {}
        removeInstallBar();
        showSparklingToast('🎉 تم تثبيت أيقونة السيطرة المتلألئة بنجاح! يمكنك الفتح منها مباشرة لاحقاً.');
    });

    // Auto-run on first open
    function bootFirstOpenInstall() {
        if (isStandalone || promptResolved) return;

        // 1. Local Windows Laptop: auto-drop glowing .lnk directly on Desktop on first open; if backend drop fails, fall back to bar
        if (isLocalhost && !isMobile) {
            let alreadyLocalDone = false;
            try { alreadyLocalDone = localStorage.getItem(LOCAL_DESK_KEY) === '1'; } catch (_) {}
            if (!alreadyLocalDone) {
                fetch('api/install_desktop_icon.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ env: 'auto', subdomain: getCurrentSubdomain() })
                }).then(function (r) { return r.json(); }).then(function (res) {
                    if (res && res.success) {
                        try { localStorage.setItem(LOCAL_DESK_KEY, '1'); } catch (_) {}
                        showSparklingToast('✨ تم وضع أيقونة السيطرة المتلألئة على سطح المكتب تلقائياً!');
                    } else {
                        renderFirstOpenInstallBar();
                    }
                }).catch(function () {
                    renderFirstOpenInstallBar();
                });
                return;
            }
        }

        // 2. Skip auto-banner ONLY if already confirmed installed on this browser (beforeinstallprompt still overrides this if uninstalled!)
        let alreadyInstalled = false;
        try { alreadyInstalled = localStorage.getItem(INSTALLED_KEY) === '1'; } catch (_) {}
        if (alreadyInstalled && !getActiveDeferredPrompt()) return;

        // 3. Show sparkling first-open install bar (give Chromium Desktop ~2.2s to fire beforeinstallprompt first so 1-click native install is immediately armed!)
        const delayMs = (getActiveDeferredPrompt() || isIOS || isInAppBrowser) ? 250 : (isMobile ? 1100 : 2200);
        setTimeout(function () {
            if (!isStandalone && !promptResolved) {
                renderFirstOpenInstallBar();
            }
        }, delayMs);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootFirstOpenInstall, { once: true });
    } else {
        bootFirstOpenInstall();
    }

    window.SaytaraAutoInstall = {
        trigger: triggerInstantInstall,
        showBar: renderFirstOpenInstallBar,
        showGuide: showVisualInstallGuideModal,
        dismiss: dismissInstallBar,
        isStandalone: isStandalone
    };
})();
