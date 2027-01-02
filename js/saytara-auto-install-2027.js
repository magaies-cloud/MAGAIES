/**
 * ═══════════════════════════════════════════════════════════════════════════
 * ✨ AL-SAYTARA 24K ICON — UNIVERSAL FASTEST-PATH AUTO-INSTALL ENGINE (v231)
 * ═══════════════════════════════════════════════════════════════════════════
 * Engineered from full OS + Chromium + Safari installability anatomy:
 * 1. Already installed (standalone PWA): stays completely silent (0 UI clutter).
 * 2. Local Windows XAMPP (localhost): true 0/1-click direct Desktop .lnk drop via
 *    api/install_desktop_icon.php (UTF-16 safe Arabic/ASCII shortcut + 24K .ico).
 * 3. Chrome / Edge / Brave / Samsung Internet (Windows, Mac, Linux, Android):
 *    Captures `beforeinstallprompt` immediately (0ms), surfaces the 1-click native
 *    install button ("⚡ تثبيت فوري على سطح المكتب") which fires browser-native
 *    install SYNCHRONOUSLY inside click — 0 file downloads, 0 SmartScreen warnings,
 *    crisp 24K 256px/512px icon lands directly on Desktop + Start Menu.
 * 4. Remote Windows Desktop when browser suppresses `beforeinstallprompt`
 *    (already registered in edge://apps or chrome://apps, cooldown, InPrivate, or Firefox):
 *    NEVER silently spams duplicate .cmd downloads. Shows a crystal-clear 2-path card:
 *      (A) Fastest 0-download path: address-bar install icon (🖥️↓) + 1-click copy for edge://apps / chrome://apps
 *      (B) Direct 24K Desktop Installer (.cmd): covers Desktop + OneDrive Desktop, refreshes icon cache,
 *          auto-launches standalone --app= window, and shows a live pointer to the browser Downloads corner.
 * 5. iOS Safari & Android In-App WebViews (WhatsApp/Facebook): direct intent:// Chrome handoff or 2-step guide.
 */
(function () {
    'use strict';

    if (window.__SAYTARA_AUTO_INSTALL_INIT__) return;
    window.__SAYTARA_AUTO_INSTALL_INIT__ = true;

    // Never run inside embedded iframes or seamless radio carrier child frames
    if (window.self !== window.top) return;

    const ICON_192 = 'assets/logo_obsidian_24k_192.png?v=2027_24k_v13';
    const ICON_256 = 'assets/logo_obsidian_24k_256.png?v=2027_24k_v13';
    const ICON_512 = 'assets/logo_obsidian_24k.png?v=2027_24k_v13';
    const ICON_ICO = 'assets/logo_obsidian_24k.ico?v=2027_24k_v13';
    const MANIFEST_URL = 'manifest-live.php?v=2027_24k_v13';
    const SW_URL = './sw-live.php?v=2027_01_01_v234';
    const INSTALLED_KEY = 'saytara_pwa_installed_v5';
    const DISMISS_SESSION_KEY = 'saytara_install_dismissed_session';
    const LOCAL_DESK_KEY = 'saytara_local_desk_ico_v3';
    // Purge any stale v4 flag written by v231b getInstalledRelatedApps() when Desktop icon was missing
    try { localStorage.removeItem('saytara_pwa_installed_v4'); } catch (_) {}

    const ua = navigator.userAgent || '';
    const isIOS = (/iPhone|iPad|iPod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)) && !window.MSStream;
    const isAndroid = /Android/i.test(ua);
    const isMobile = isIOS || isAndroid || /Mobile|Tablet|Mobi/i.test(ua);
    const isMac = /Macintosh|Mac OS X/i.test(ua) && !isIOS;
    const isEdge = /Edg\//i.test(ua);
    const isFirefox = /Firefox\//i.test(ua);
    const isChromiumDesktop = !isMobile && !isFirefox && /Chrome\/|Chromium\/|Edg\//i.test(ua);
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

    // Ensure zero-cache manifest-live.php + crisp 24K icons exist in <head> on every page
    function ensureSparklingHeadMeta() {
        try {
            const head = document.head || document.documentElement;
            if (!head) return;
            const mlExisting = document.querySelector('link[rel="manifest"]');
            if (mlExisting) {
                const curHref = mlExisting.getAttribute('href') || '';
                if (curHref.indexOf('manifest-live.php') === -1) {
                    mlExisting.setAttribute('href', MANIFEST_URL);
                }
            } else {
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

    // Register Service Worker early so Chrome/Edge/Android arm beforeinstallprompt on the VERY first visit
    if ('serviceWorker' in navigator) {
        const regSw = function () {
            try {
                (window.__mgSwRegPromise = window.__mgSwRegPromise || navigator.serviceWorker.register(SW_URL, { scope: './', updateViaCache: 'none' })).catch(function () {});
            } catch (_) {}
        };
        if (document.readyState === 'complete' || document.readyState === 'interactive') regSw();
        else window.addEventListener('DOMContentLoaded', regSw, { once: true });
    }

    let deferredPrompt = window.__magaiesDeferredPwaPrompt || (window.PWAManager && window.PWAManager.deferredPrompt) || null;
    let promptResolved = false;
    let lastCmdDownloadTs = 0;

    function getCurrentAppUrl() {
        try {
            const origin = location.origin;
            const path = location.pathname || '/';
            const dir = path.substring(0, path.lastIndexOf('/') + 1);
            return origin + dir + 'index.php';
        } catch (_) {
            return location.href;
        }
    }

    function getCurrentBaseUrl() {
        try {
            const origin = location.origin;
            const path = location.pathname || '/';
            const dir = path.substring(0, path.lastIndexOf('/') + 1);
            return origin + dir;
        } catch (_) {
            return location.origin + '/';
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
                window.showModernToast(msg, 'success', 5500);
                return;
            }
            if (typeof window.showToast === 'function') {
                window.showToast(msg, 'success', 5500);
                return;
            }
            const t = document.createElement('div');
            t.style.cssText = 'position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:2147483647;background:linear-gradient(135deg,#022c22,#065f46);border:2px solid #fbbf24;color:#fef9c3;padding:12px 20px;border-radius:16px;font-family:Cairo,Tajawal,system-ui,sans-serif;font-weight:900;font-size:13.5px;direction:rtl;box-shadow:0 18px 45px rgba(0,0,0,0.75),0 0 24px rgba(251,191,36,0.45);max-width:92vw;text-align:center;';
            t.textContent = msg;
            (document.body || document.documentElement).appendChild(t);
            setTimeout(function () { try { t.remove(); } catch (_) {} }, 5500);
        } catch (_) {}
    }

    function showDownloadsCornerPointer() {
        try {
            const old = document.getElementById('saytara-dl-pointer');
            if (old) old.remove();
            const box = document.createElement('div');
            box.id = 'saytara-dl-pointer';
            box.style.cssText = 'position:fixed;top:14px;right:16px;z-index:2147483647;max-width:340px;background:linear-gradient(135deg,#04091a,#064e3b);border:2px solid #fde047;border-radius:16px;padding:12px 14px;color:#fef9c3;font-family:Cairo,Tajawal,system-ui,sans-serif;direction:rtl;text-align:right;box-shadow:0 20px 55px rgba(0,0,0,0.92),0 0 26px rgba(251,191,36,0.5);';
            box.innerHTML = `
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:6px;">
                    <span style="font-size:14px;font-weight:900;color:#fde047;">⬆️ تم تنزيل مثبّت الأيقونة 24K</span>
                    <button type="button" onclick="this.closest('#saytara-dl-pointer').remove()" style="width:24px;height:24px;border-radius:7px;border:1px solid rgba(255,255,255,0.25);background:rgba(255,255,255,0.1);color:#fff;font-weight:900;cursor:pointer;">✕</button>
                </div>
                <div style="font-size:12.4px;line-height:1.6;color:#f8fafc;font-weight:700;">
                    افتح ملف <b>Install-AlSaytara-Desktop-Icon.cmd</b> من شريط التنزيلات أعلى المتصفح (أو اضغط <b>Ctrl+J</b>) ← وستنزل أيقونة السيطرة الذهبية 24K فوراً على سطح المكتب وتفتح تلقائياً!
                </div>`;
            (document.body || document.documentElement).appendChild(box);
            setTimeout(function () { try { box.remove(); } catch (_) {} }, 18000);
        } catch (_) {}
    }

    function injectStyles() {
        if (document.getElementById('saytara-auto-install-css')) return;
        const st = document.createElement('style');
        st.id = 'saytara-auto-install-css';
        st.textContent = `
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
                animation: saytaraBarEnter 0.28s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
            }
            #saytara-first-open-install-bar::before {
                content: '' !important;
                position: absolute !important;
                inset: 0 !important;
                width: 45% !important;
                background: linear-gradient(90deg, transparent, rgba(254, 240, 138, 0.14), transparent) !important;
                pointer-events: none !important;
                animation: saytaraSheenSweep 3.8s infinite linear !important;
            }
            .saytara-inst-icon-wrap {
                position: relative !important;
                width: 60px !important;
                height: 60px !important;
                border-radius: 15px !important;
                background: #000000 !important;
                border: 2.2px solid #fde047 !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                flex-shrink: 0 !important;
                overflow: hidden !important;
                box-shadow: 0 0 20px rgba(251, 191, 36, 0.65) !important;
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

    function downloadDesktopShortcutFile(forceDownload) {
        const now = Date.now();
        // Prevent accidental duplicate downloads when clicked rapidly
        if (!forceDownload && (now - lastCmdDownloadTs) < 4000) {
            showDownloadsCornerPointer();
            return;
        }
        lastCmdDownloadTs = now;

        const targetUrl = getCurrentAppUrl();
        const icoUrl = getCurrentBaseUrl() + 'assets/logo_obsidian_24k.ico';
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
            // Self-contained Windows 24K Desktop Icon Installer:
            // - Downloads HD 24K .ico to %LOCALAPPDATA%\AlSaytaraERP\logo_obsidian_24k.ico
            // - Places Al-Saytara ERP.lnk onto Standard Desktop + OneDrive Desktops (ASCII-safe for all Windows locales)
            // - Prefers user's current Chromium browser (Edge or Chrome) in standalone --app= mode
            // - Refreshes Windows Explorer icon cache & immediately launches the app window!
            const safeUrl = targetUrl.replace(/'/g, "''");
            const safeIco = icoUrl.replace(/'/g, "''");
            const browserList = isEdge
                ? "@('C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe','C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe','C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe','C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',(Join-Path $env:LOCALAPPDATA 'Google\\Chrome\\Application\\chrome.exe'))"
                : "@('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe','C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',(Join-Path $env:LOCALAPPDATA 'Google\\Chrome\\Application\\chrome.exe'),'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe','C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe')";
            const psCmd = [
                "$d=Join-Path $env:LOCALAPPDATA 'AlSaytaraERP'; New-Item -ItemType Directory -Path $d -Force | Out-Null;",
                "$ico=Join-Path $d 'logo_obsidian_24k.ico'; try{Invoke-WebRequest -UseBasicParsing -Uri '" + safeIco + "' -OutFile $ico}catch{};",
                "$exe=''; foreach($c in " + browserList + "){if(Test-Path $c){$exe=$c;break}};",
                "$desks=New-Object System.Collections.Generic.List[string];",
                "foreach($cand in @([Environment]::GetFolderPath('Desktop'),(Join-Path $env:USERPROFILE 'Desktop'))){if($cand -and (Test-Path $cand) -and -not $desks.Contains($cand)){$desks.Add($cand)}};",
                "Get-ChildItem $env:USERPROFILE -Directory -Filter 'OneDrive*' -ErrorAction SilentlyContinue | ForEach-Object{$od=Join-Path $_.FullName 'Desktop'; if((Test-Path $od) -and -not $desks.Contains($od)){$desks.Add($od)}};",
                "$w=New-Object -ComObject WScript.Shell;",
                "foreach($dk in $desks){ $s=$w.CreateShortcut((Join-Path $dk 'Al-Saytara ERP.lnk')); if($exe){$s.TargetPath=$exe; $s.Arguments='--app=" + safeUrl + "'}else{$s.TargetPath='" + safeUrl + "'}; if(Test-Path $ico){$s.IconLocation=$ico+',0'}; $s.Description='Al-Saytara ERP'; $s.Save(); };",
                "Start-Process 'ie4uinit.exe' '-show' -WindowStyle Hidden -ErrorAction SilentlyContinue;",
                "if($exe){ Start-Process -FilePath $exe -ArgumentList '--app=" + safeUrl + "' }"
            ].join(' ');
            const cmdLines = [
                '@echo off',
                'title Al-Saytara ERP 24K Desktop Installer',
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
            showDownloadsCornerPointer();
        }
    }

    function showVisualInstallGuideModal() {
        const existing = document.getElementById('saytara-install-guide-modal');
        if (existing) existing.remove();

        const modal = document.createElement('div');
        modal.id = 'saytara-install-guide-modal';
        modal.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.86);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,Tajawal,system-ui,sans-serif;';
        modal.onclick = function (ev) { if (ev.target === modal) modal.remove(); };

        const appsUrl = isEdge ? 'edge://apps' : 'chrome://apps';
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
                    <span>اضغط <b>«إضافة»</b> وستنزل أيقونة السيطرة 24K مباشرة على شاشة الآيفون</span>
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
        } else if (isChromiumDesktop) {
            stepsHtml = `
                <div style="display:flex;align-items:flex-start;gap:10px;margin-bottom:10px;">
                    <span style="width:26px;height:26px;border-radius:50%;background:#10b981;color:#fff;font-weight:900;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">1</span>
                    <span><b>أسرع حل بدون تنزيل ملفات ولا تحذير Keep:</b> المتصفح مسجل لديه نسخة قديمة؛ افتح تبويباً جديداً والصق <b dir="ltr" style="color:#fde047;">${appsUrl}</b> ← بجانب <b>السيطرة</b> اضغط <b>(⋮)</b> واختر <b>«إلغاء التثبيت»</b> (أو <b>«إنشاء اختصار على سطح المكتب»</b>) ← ثم حدّث هذه الصفحة فيعمل زر <b>«⚡ تثبيت فوري»</b> مباشرة!</span>
                </div>
                <button type="button" id="saytara-copy-apps-url-btn" style="width:100%;margin-bottom:10px;padding:8px 10px;border-radius:10px;border:1.5px solid #fde047;background:rgba(251,191,36,0.18);color:#fef08a;font-family:inherit;font-size:12.4px;font-weight:900;cursor:pointer;">📋 نسخ ${appsUrl} (الصقه في تبويب جديد واضغط Enter)</button>
                <div style="display:flex;align-items:flex-start;gap:10px;">
                    <span style="width:26px;height:26px;border-radius:50%;background:#f59e0b;color:#020617;font-weight:900;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">2</span>
                    <span><b>البديل المباشر (مثبّت 24K):</b> اضغط الزر الذهبي أدناه ← إذا ظهر <b>Keep / الاحتفاظ</b> اضغط <b>Keep</b> ← ثم <b>اضغط على الملف المُنزَّل مرة واحدة</b> من شريط التنزيلات بالأعلى فتنزل الأيقونة فوراً وتفتح!</span>
                </div>`;
        } else {
            stepsHtml = `
                <div style="display:flex;align-items:flex-start;gap:10px;">
                    <span style="width:26px;height:26px;border-radius:50%;background:#f59e0b;color:#020617;font-weight:900;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">1</span>
                    <span>اضغط زر <b>«مثبّت سطح المكتب الفوري 24K»</b> أدناه ثم افتح الملف المُنزَّل مرة واحدة لتنزل الأيقونة الذهبية مباشرةً على سطح المكتب.</span>
                </div>`;
        }

        const desktopAction = !isMobile
            ? '<button type="button" id="saytara-guide-dl-btn" style="width:100%;margin-top:12px;padding:12px;border-radius:12px;border:1.5px solid #fef08a;background:linear-gradient(135deg,#f59e0b,#d97706);color:#020617;font-family:inherit;font-size:13.5px;font-weight:900;cursor:pointer;box-shadow:0 6px 20px rgba(245,158,11,0.45);">⬇️ مثبّت سطح المكتب الذكي 24K (بديل مباشر)</button>'
            : '';

        modal.innerHTML = `
            <div style="width:100%;max-width:460px;background:linear-gradient(160deg,#04091a,#0f172a);border:2px solid #fbbf24;border-radius:22px;padding:20px;color:#fff;box-shadow:0 24px 65px rgba(0,0,0,0.92),0 0 35px rgba(251,191,36,0.35);position:relative;text-align:center;">
                <button type="button" id="saytara-guide-close-x" style="position:absolute;top:12px;left:12px;width:30px;height:30px;border-radius:8px;border:1px solid rgba(255,255,255,0.22);background:rgba(255,255,255,0.08);color:#fff;font-weight:900;cursor:pointer;">✕</button>
                <div style="width:88px;height:88px;margin:0 auto 12px;border-radius:22px;background:#000000;border:2.4px solid #fde047;display:flex;align-items:center;justify-content:center;overflow:hidden;box-shadow:0 0 30px rgba(251,191,36,0.7);">
                    <img src="${ICON_256}" alt="السيطرة" style="width:100%;height:100%;object-fit:contain;background:#000000;">
                </div>
                <h3 style="margin:0 0 4px;font-size:16.5px;font-weight:900;color:#fef08a;">✨ تثبيت أيقونة السيطرة 24K على سطح المكتب</h3>
                <p style="margin:0 0 12px;font-size:12px;color:#cbd5e1;font-weight:700;">أسرع مسار معتمد لإنزال الأيقونة الذهبية مباشرةً على سطح المكتب</p>
                <div id="saytara-guide-live-native-slot" style="margin-bottom:10px;display:none;">
                    <button type="button" id="saytara-guide-instant-btn" style="width:100%;padding:12px;border-radius:13px;border:2px solid #fef08a;background:linear-gradient(135deg,#10b981,#059669);color:#ffffff;font-family:inherit;font-size:14px;font-weight:900;cursor:pointer;box-shadow:0 0 22px rgba(16,185,129,0.55);">⚡ تثبيت فوري الآن (بدون تنزيل ملفات)</button>
                </div>
                <div style="background:rgba(30,41,59,0.78);border:1px solid rgba(251,191,36,0.3);border-radius:14px;padding:13px;text-align:right;font-size:12.4px;line-height:1.65;color:#f8fafc;">
                    ${stepsHtml}
                </div>
                ${desktopAction}
                <button type="button" id="saytara-guide-ok-btn" style="width:100%;margin-top:10px;padding:10px;border-radius:12px;border:1px solid rgba(56,189,248,0.5);background:rgba(14,165,233,0.2);color:#e0f2fe;font-family:inherit;font-size:13px;font-weight:900;cursor:pointer;">إغلاق</button>
            </div>`;
        (document.body || document.documentElement).appendChild(modal);
        const closeFn = function () { modal.remove(); };
        const xBtn = document.getElementById('saytara-guide-close-x');
        const okBtn = document.getElementById('saytara-guide-ok-btn');
        const dlBtn = document.getElementById('saytara-guide-dl-btn');
        const copyAppsBtn = document.getElementById('saytara-copy-apps-url-btn');
        if (xBtn) xBtn.onclick = closeFn;
        if (okBtn) okBtn.onclick = closeFn;
        if (dlBtn) dlBtn.onclick = function () { closeFn(); downloadDesktopShortcutFile(true); };
        if (copyAppsBtn) {
            copyAppsBtn.onclick = function () {
                try {
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(appsUrl).then(function () {
                            copyAppsBtn.textContent = '✅ تم النسخ — الصقه في شريط العنوان أعلى المتصفح واضغط Enter';
                        }).catch(function () {});
                    }
                } catch (_) {}
            };
        }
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
                        showSparklingToast('🎉 تم تثبيت أيقونة السيطرة الذهبية 24K بنجاح على سطح المكتب!');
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

        // 3. Local Windows Laptop (XAMPP localhost): true 1-click real 24K .lnk directly on Desktop
        if (isLocalhost && !isMobile) {
            fetch('api/install_desktop_icon.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ env: 'auto', subdomain: getCurrentSubdomain() })
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (res && res.success) {
                    try { localStorage.setItem(LOCAL_DESK_KEY, '1'); } catch (_) {}
                    removeInstallBar();
                    showSparklingToast('✨ تم وضع أيقونة السيطرة 24K على سطح المكتب مباشرة بنجاح!');
                } else {
                    showVisualInstallGuideModal();
                }
            }).catch(function () {
                showVisualInstallGuideModal();
            });
            return true;
        }

        // 4. Non-localhost Windows Desktop when browser suppresses beforeinstallprompt (e.g. old edge://apps registration or Firefox):
        //    ZERO intermediate modal — 1 click immediately triggers the 24K Desktop Installer + updates the bar inline with crisp Arabic guidance!
        if (!isMobile && !isMac && !isLocalhost) {
            downloadDesktopShortcutFile(true);
            const bar = document.getElementById('saytara-first-open-install-bar');
            if (bar) {
                const subEl = bar.querySelector('.saytara-inst-sub');
                const btnEl = bar.querySelector('.saytara-inst-cta');
                if (subEl) subEl.textContent = '⬆️ اضغط Keep (إن ظهرت) ثم افتح الملف المُنزَّل في شريط التنزيلات أعلى المتصفح (Ctrl+J) لتنزل أيقونة السيطرة 24K فوراً!';
                if (btnEl) btnEl.textContent = '⬇️ إعادة تنزيل المثبّت';
            }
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

        let title = isMobile ? '✨ تثبيت أيقونة السيطرة 24K' : '✨ تثبيت أيقونة السيطرة 24K على سطح المكتب';
        let sub = isMobile
            ? 'ثبّت الأيقونة على شاشة الجوال الآن لتفتح النظام مباشرة بدل الرابط'
            : (hasNativePrompt
                ? 'تثبيت فوري بدون تنزيل ملفات — تنزل الأيقونة الذهبية مباشرةً على سطح المكتب'
                : 'خيارات التثبيت المباشر على سطح المكتب (عبر المتصفح أو المثبّت الذكي 24K)');
        let ctaLabel = hasNativePrompt
            ? (isMobile ? '⚡ تثبيت الأيقونة الآن' : '⚡ تثبيت فوري على سطح المكتب')
            : (isIOS ? '📲 إضافة للشاشة الرئيسية' : (isAndroid && isInAppBrowser ? '🌐 فتح في Chrome وتثبيت' : (isMobile ? '📲 تثبيت التطبيق' : '💻 تثبيت على سطح المكتب')));

        if (isAndroid && isInAppBrowser && !hasNativePrompt) {
            sub = 'افتح الرابط في Chrome لتنزل أيقونة السيطرة 24K مباشرة على شاشة الجوال';
        } else if (isIOS) {
            sub = 'أضف أيقونة السيطرة 24K لشاشة الآيفون بضغطتين لتعمل محل الرابط';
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

    // Capture native Chromium install prompt IMMEDIATELY (never consume on random clicks; keep armed for CTA click!)
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        window.__magaiesDeferredPwaPrompt = e;
        if (window.PWAManager) window.PWAManager.deferredPrompt = e;
        if (window.MagaiesOffline) window.MagaiesOffline.deferredPrompt = e;
        // Browser confirms app is NOT currently installed -> clear any stale installed flags
        try {
            localStorage.removeItem(INSTALLED_KEY);
            localStorage.removeItem('magaiees_pwa_installed');
        } catch (_) {}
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
        showSparklingToast('🎉 تم تثبيت أيقونة السيطرة الذهبية 24K بنجاح على سطح المكتب!');
    });

    // Auto-run on first open
    function bootFirstOpenInstall() {
        if (isStandalone || promptResolved) return;

        // 1. Local Windows Laptop: true 0-click auto-drop crisp 24K .lnk directly onto Desktop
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
                        showSparklingToast('✨ تم وضع أيقونة السيطرة 24K على سطح المكتب تلقائياً!');
                    } else {
                        renderFirstOpenInstallBar();
                    }
                }).catch(function () {
                    renderFirstOpenInstallBar();
                });
                return;
            }
        }

        // 2. Skip auto-banner ONLY if already confirmed installed on this browser (beforeinstallprompt always overrides if uninstalled!)
        let alreadyInstalled = false;
        try { alreadyInstalled = localStorage.getItem(INSTALLED_KEY) === '1'; } catch (_) {}
        if (alreadyInstalled && !getActiveDeferredPrompt()) return;

        // 3. On Chrome/Edge Desktop:
        //    - If Chromium fires beforeinstallprompt -> show instantly (60ms) with native 0-download "⚡ تثبيت فوري" button!
        //    - If user already confirmed installation on this version (INSTALLED_KEY === '1') -> stay 100% hidden (step 2 above).
        //    - If INSTALLED_KEY is NOT set yet and beforeinstallprompt did not fire within 1.8s (e.g. an older v10 app is stuck
        //      in edge://apps while the Desktop shortcut was deleted) -> STILL show the recovery/install bar so the user
        //      is never stranded with neither a Desktop icon nor an install bar!
        if (isChromiumDesktop && !isLocalhost) {
            if (getActiveDeferredPrompt()) {
                setTimeout(function () {
                    if (!isStandalone && !promptResolved) renderFirstOpenInstallBar();
                }, 60);
                return;
            }
            let shownFallback = false;
            const showFallbackOnce = function () {
                if (shownFallback || isStandalone || promptResolved) return;
                shownFallback = true;
                renderFirstOpenInstallBar();
            };
            if ('serviceWorker' in navigator && navigator.serviceWorker.ready) {
                navigator.serviceWorker.ready.then(function () {
                    setTimeout(showFallbackOnce, 600);
                }).catch(function () {});
            }
            setTimeout(showFallbackOnce, 1400);
            return;
        }

        // 4. Mobile (iOS / Android) & non-Chromium Desktop (Firefox/Safari): show first-open bar once until installed
        if (getActiveDeferredPrompt() || isIOS || isInAppBrowser) {
            setTimeout(function () {
                if (!isStandalone && !promptResolved) renderFirstOpenInstallBar();
            }, 60);
            return;
        }
        setTimeout(function () {
            if (!isStandalone && !promptResolved) renderFirstOpenInstallBar();
        }, isMobile ? 1200 : 2000);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootFirstOpenInstall, { once: true });
    } else {
        bootFirstOpenInstall();
    }

    window.SaytaraAutoInstall = {
        trigger: triggerInstantInstall,
        downloadInstaller: function () { downloadDesktopShortcutFile(true); },
        showBar: renderFirstOpenInstallBar,
        showGuide: showVisualInstallGuideModal,
        dismiss: dismissInstallBar,
        isStandalone: isStandalone
    };
})();
