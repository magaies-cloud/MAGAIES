/* ELSAJANA / MAGAIEES ERP — Cached Early Core & Sidebar Injector (2027) */
if (window.self !== window.top && !(function(){ try { return !!(window.frameElement && window.frameElement.id === 'elsajana-seamless-carrier'); } catch(_) { return false; } })()) { try { const s = document.createElement('style'); s.textContent = '.global-sidebar,#global-sidebar,.sidebar-panoramic-flyout{display:none!important}body.has-sidebar,html.has-sidebar body{margin-right:0!important;padding-right:0!important}'; (document.head || document.documentElement).appendChild(s); } catch (_) {} }
// ═══════════════════════════════════════════════════════════════════
    // 🛡️ الحماية المطلقة الشاملة لمنع ظهور رسالة المتصفح (Leave Site) نهائياً
    // ═══════════════════════════════════════════════════════════════════
    (function() {
        const cleanBeforeUnload = function(e) {
            if (!e) return;
            try {
                delete e.returnValue;
                e.returnValue = undefined;
            } catch(err) {}
        };

        try {
            const origAEL = EventTarget.prototype.addEventListener;
            EventTarget.prototype.addEventListener = function(type, listener, options) {
                if (type === 'beforeunload') {
                    const safeListener = function(e) {
                        try {
                            if (typeof listener === 'function') listener.call(this, e);
                            else if (listener && typeof listener.handleEvent === 'function') listener.handleEvent(e);
                        } catch(err) {}
                        cleanBeforeUnload(e);
                    };
                    return origAEL.call(this, type, safeListener, options);
                }
                return origAEL.call(this, type, listener, options);
            };
        } catch(e) {}

        try {
            Object.defineProperty(window, 'onbeforeunload', {
                get: function() { return null; },
                set: function() {},
                configurable: false
            });
        } catch(e) {}

        try {
            if (window.BeforeUnloadEvent && window.BeforeUnloadEvent.prototype) {
                window.BeforeUnloadEvent.prototype.preventDefault = function() {};
                Object.defineProperty(window.BeforeUnloadEvent.prototype, 'returnValue', {
                    get: function() { return undefined; },
                    set: function() {},
                    configurable: true
                });
            }
        } catch(e) {}

        window.addEventListener('beforeunload', function(e) {
            e.stopImmediatePropagation();
            cleanBeforeUnload(e);
        }, true);
    })();

    // قراءة الثيم الذي اختاره الباشمهندس مهدي من الشاشة الموحدة وتطبيقه طالما الصفحة تفتح
    // ═══════════════════════════════════════════════════════════════════
    // 🎨 تطبيق فوري ومبكر لأحد السمات السبعة المعتمدة (7 Master Themes)
    // ═══════════════════════════════════════════════════════════════════
    (function initMaster7ThemeEarly() {
        var getCk = function(n) { var m = document.cookie.match(new RegExp("(?:^|; )" + n + "=([^;]*)")); return m ? decodeURIComponent(m[1]) : ""; };
        var isMobNarrow = (window.innerWidth || document.documentElement.clientWidth || 1280) <= 920;
        var mobThemePref = isMobNarrow ? (localStorage.getItem("magaiees_mobile_theme") || getCk("magaiees_mobile_theme") || "") : "";
        var savedTone = getCk("magaies_light_tone") || localStorage.getItem("magaies_light_tone") || localStorage.getItem("pur_light_tone_palette") || "";
        var rawTheme = mobThemePref || getCk("magaies_active_theme") || localStorage.getItem("magaies_active_theme") || localStorage.getItem("magaiees_global_theme") || localStorage.getItem("ui_theme") || "midnight_obsidian";
        var aliasMap = {
            "dark_midnight": "midnight_obsidian", "dark_mocha": "mocha_brown", "dark_oled": "pure_oled", "dark_slate": "slate_twilight",
            "ivory_default": "warm_cream", "royal_bronze": "warm_cream", "platinum_gray": "exec_gray", "crystal_silver": "ultra_white",
            "sage_pearl": "warm_cream", "sky_alabaster": "ultra_white", "rose_blossom": "warm_cream", "warm_mocha_dark": "mocha_brown", "deep_slate_dark": "slate_twilight",
            "warm-alabaster": "warm_cream", "beige": "warm_cream", "ivory": "warm_cream", "light-linen": "warm_cream",
            "pure-platinum": "ultra_white", "offwhite": "ultra_white", "white": "ultra_white", "light": "ultra_white",
            "pearl-platinum": "exec_gray", "nordic-paper": "warm_cream", "solar_contrast": "warm_cream",
            "midnight-executive": "midnight_obsidian", "navy-kohl": "midnight_obsidian", "royal-blue": "midnight_obsidian", "ocean-navy": "midnight_obsidian", "navy": "midnight_obsidian",
            "sepia-brown": "mocha_brown", "desert-mocha": "mocha_brown", "brown": "mocha_brown",
            "obsidian-charcoal": "pure_oled", "midnight": "pure_oled", "black": "pure_oled", "dark": "pure_oled",
            "twilight-indigo": "slate_twilight", "emerald-forest": "slate_twilight", "forest": "slate_twilight",
            "theme-imperial": "midnight_obsidian"
        };
        var activeKey = mobThemePref ? (aliasMap[mobThemePref] || mobThemePref) : ((savedTone && aliasMap[savedTone]) ? aliasMap[savedTone] : (aliasMap[rawTheme] || rawTheme));
        var valid7 = ['warm_cream', 'ultra_white', 'exec_gray', 'midnight_obsidian', 'mocha_brown', 'pure_oled', 'slate_twilight'];
        if (!valid7.includes(activeKey)) activeKey = 'midnight_obsidian';

        var isLight = ['warm_cream', 'ultra_white', 'exec_gray'].includes(activeKey);
        var validTones = ['dark_midnight', 'pure_oled', 'mocha_brown', 'slate_twilight', 'ivory_default', 'royal_bronze', 'platinum_gray', 'crystal_silver', 'sage_pearl', 'sky_alabaster', 'rose_blossom', 'warm_mocha_dark', 'deep_slate_dark'];
        var activeTone = validTones.includes(savedTone) ? savedTone : (isLight ? 'ivory_default' : 'dark_midnight');

        document.documentElement.setAttribute('data-theme', activeKey);
        document.documentElement.setAttribute('data-light-tone', activeTone);
        if (isLight) {
            document.documentElement.classList.add('light-theme');
            document.documentElement.classList.remove('dark-theme');
        } else {
            document.documentElement.classList.remove('light-theme');
            document.documentElement.classList.add('dark-theme');
        }

        document.addEventListener("DOMContentLoaded", function() {
            if (document.body) {
                document.body.setAttribute('data-theme', activeKey);
                document.body.setAttribute('data-light-tone', activeTone);
                if (isLight) {
                    document.body.classList.add('light-theme');
                    document.body.classList.remove('dark-theme');
                } else {
                    document.body.classList.remove('light-theme');
                    document.body.classList.add('dark-theme');
                }
            }
        });
    })();
    
    // رصد وتطبيق كلاس الشريط الجانبي فورا على HTML و Body لمنع اختفاء/تداخل الشاشة خلف الشريط الجانبي عند بداية الفتح
    const pageName = window.location.pathname.split('/').pop().toLowerCase();
    if (pageName !== 'login.php' && pageName !== 'index.php' && pageName !== 'register.php' && !pageName.includes('preview')) {
        document.documentElement.classList.add('has-sidebar');
        if (document.body) {
            document.body.classList.add('has-sidebar');
        } else {
            document.addEventListener("DOMContentLoaded", function() {
                if (document.body) document.body.classList.add('has-sidebar');
            });
        }
    }

    const isReportPage = pageName && pageName !== 'smart_reports_hub.php' && pageName !== 'dashboard-pro.php' && pageName !== 'login.php' && pageName !== 'index.php' && pageName !== 'inventory-report.php' && pageName !== 'analytics.php';
    if (isReportPage) {
        document.documentElement.classList.add('inner-report-page');
    } else if (pageName === 'inventory-report.php') {
        document.documentElement.classList.add('inventory-hub-page');
    } else if (pageName === 'analytics.php') {
        document.documentElement.classList.add('hub-report-page');
    }

    document.addEventListener("DOMContentLoaded", function() {
        if (document.body) {
            const isLight = document.documentElement.classList.contains('light-theme');
            document.body.classList.add(isLight ? 'light-theme' : 'dark-theme');
            const activeTheme = document.documentElement.getAttribute('data-theme');
            if (activeTheme) document.body.setAttribute('data-theme', activeTheme);
            if (document.documentElement.classList.contains('has-sidebar')) {
                document.body.classList.add('has-sidebar');
            }
        }
    });

(function(){
    try {
        var CLEAN_FLAG = 'magaies_natural_screen_fix_20261115_v7';
        var ZOOM_KEYS = ['magaies_global_master_scale_v1','elsajana_global_screen_scale_v15','magaies_erp_global_proportional_scale_v15','elsajana_grn_zoom_scale','magaies_sl_fc1_scale_6_8','magaies_global_font_px','magaies_telescopic_zoom_scale','gl_c1_proportional_zoom','erp_global_6_8_zoom_scale','sales_c1_prop_zoom','pur_c1_prop_zoom','erp_split_zoom_scale_v1','erp_global_laptop_zoom_scale_v1','erp_pa_c15_zoom_scale','magaies_gate_table_scale_v2','erp_gate_table_scale_v1'];
        if (localStorage.getItem(CLEAN_FLAG) !== '1') {
            ZOOM_KEYS.forEach(function(k){ localStorage.removeItem(k); });
            for (var i = localStorage.length - 1; i >= 0; i--) {
                var lk = localStorage.key(i) || '';
                if (/(_zoom_scale|_prop_zoom|_screen_scale|viewport_profile)/i.test(lk)) localStorage.removeItem(lk);
            }
            localStorage.setItem(CLEAN_FLAG, '1');
            // SW cache lifecycle is managed cleanly by sw.js activate
            if ('serviceWorker' in navigator) { navigator.serviceWorker.getRegistrations().then(function(rs){ rs.forEach(function(r){ r.update(); }); }).catch(function(){}); }
        }
        var root = document.documentElement;
        root.style.removeProperty('zoom');
        root.style.removeProperty('--mg-natural-comp-zoom');
        root.style.setProperty('--global-master-scale', '1');
        var chkZoom = function(){
            if (window.__calibrateTrueNatural100Screen) { window.__calibrateTrueNatural100Screen(); return; }
            if (/Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent || '')) return;
            var hud = document.getElementById('mg-chrome-zoom-guide-banner');
            if (hud) { hud.style.display = 'none'; }
        };
        window.addEventListener('DOMContentLoaded', chkZoom, { once: true });
        window.addEventListener('resize', chkZoom, { passive: true });
    } catch(e) {}
})();

// Early sidebar injector - runs BEFORE deferred app.js (340KB)
// This tiny inline script injects the sidebar immediately when body is available
(function(){
    var p = window.location.pathname.split('/').pop().toLowerCase();
    if (p === 'login.php' || p === 'index.php' || p === 'register.php' || p.indexOf('preview') !== -1) return;
    
    var icons = {
        dash: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>',
        pur: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1"/>',
        sal: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>',
        fin: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>',
        inv: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>',
        rep: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>',
        mas: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>',
        alr: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>',
        tol: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z"/>',
        set: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z"/>',
        out: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>',
        brand: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>',
        mob: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>',
        shd: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3l7 3v5.5c0 4.8-3.2 8.3-7 9.5-3.8-1.2-7-4.7-7-9.5V6l7-3z"/>',
        opt: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>'
    };
    var items = [
        ['magaiees_unified_dashboard.php','لوحة التحكم','#22d3ee','dash'],
        ['purchase.php','المشتريات','#fb923c','pur'],
        ['direct-sales.php','المبيعات','#34d399','sal'],
        ['inventory-report.php','تقارير المخازن','#a78bfa','inv'],
        ['vouchers-hub.php','المعاملات المالية','#fbbf24','fin'],
        ['analytics.php','تقارير مالية','#38bdf8','rep'],
        ['system-options-hub.php','خيارات النظام','#10b981','opt'],
        ['master-data.php','البيانات الأساسية','#f472b6','mas'],
        ['alarm.php','التنبيهات','#f87171','alr'],
        ['engineering_tools.php','أدوات مساعدة','#ec4899','tol'],
        ['settings.php','الإعدادات','#a3e635','set'],
        ['mobile-dashboard.php','نسخة الجوال 📱','#38bdf8','mob']
    ];
    var mk = function(ic,c){return '<svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24">'+icons[ic]+'</svg>';};
    var nav = '';
    for(var i=0;i<items.length;i++){
        var it=items[i], ac=(p===it[0]?' active':'');
        if (window.__saasIsItemHidden && window.__saasIsItemHidden(it[0], true)) continue;
        var clk = (it[0] === 'mobile-dashboard.php') ? "event.preventDefault(); if(window.MgSovereignDeviceBridge){window.MgSovereignDeviceBridge.switchToMobile();}else{document.cookie='mg_session_ui_mode=mobile; path=/; max-age=31536000; SameSite=Lax';try{localStorage.setItem('mg_ui_mode_pref','mobile');sessionStorage.setItem('mg_session_ui_mode','mobile');localStorage.removeItem('magaiees_view_preference');}catch(e){} window.location.href='mobile-dashboard.php?force_mobile=1';}" : "window.location.href='"+it[0]+"';";
        nav+='<a href="'+it[0]+'" style="cursor:pointer" data-href="'+it[0]+'" onclick="'+clk+'" class="sidebar-item'+ac+'"><span class="sidebar-icon" style="color:'+it[2]+'">'+mk(it[3],it[2])+'</span><span class="sidebar-text">'+it[1]+'</span></a>';
    }
    // درع السيادة يعمل بصمت كامل في الخلفية لنسخة العميل، وواجهته مدمجة حصراً داخل لوحة SaaS Admin
    // Live SaaS Direct-URL & Protocol Feature Guard
    try {
        if (window.__saasPolicyAppliesToMe && window.__saasPolicyAppliesToMe()) {
            var curFull = p + (window.location.search || '');
            var blockedPage = window.__saasIsItemHidden(p, true) || window.__saasIsItemHidden(curFull, false) || window.__saasIsItemHidden(p, false);
            if (blockedPage && p !== 'magaiees_unified_dashboard.php') {
                window.addEventListener('DOMContentLoaded', function() {
                    var ov = document.createElement('div');
                    ov.style.cssText = 'position:fixed;inset:0;z-index:999999;background:rgba(2,6,23,0.96);display:flex;align-items:center;justify-content:center;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
                    ov.innerHTML = '<div style="max-width:460px;padding:30px;border-radius:18px;background:#0f172a;border:2px solid #f43f5e;text-align:center;color:#fff;"><div style="font-size:2.6rem;margin-bottom:10px;">🔒</div><h2 style="margin:0 0 10px;color:#fda4af;">هذه الشاشة مقفلة من الإدارة المركزية</h2><p style="color:#cbd5e1;font-size:0.95rem;margin-bottom:20px;">تم تقييد الوصول لهذه الشاشة وفق سياسة الحوكمة المعتمدة لحسابك.</p><a href="magaiees_unified_dashboard.php" style="display:inline-block;padding:11px 24px;border-radius:10px;background:#0284c7;color:#fff;font-weight:900;text-decoration:none;">العودة للوحة الرئيسية</a></div>';
                    document.body.appendChild(ov);
                });
            }
            var lockCss = '';
            if (window.__saasIsFeatureLocked('hide_bourse_ticker') || window.__saasIsItemHidden('bourse-control.php', false)) lockCss += '#header-magaiees-bourse-btn,#market-broker-ticker-wrap,#global-screens-broker-ticker,a[href*="bourse-control.php"],[onclick*="bourse-control.php"]{display:none !important;}';
            if (window.__saasIsFeatureLocked('hide_visual_analytics_charts')) lockCss += '#auto-charts-slot,.auto-chart-dashboard,#magaies-g7-host-slot,#els-global-7charts-btn,#auto-charts-toggle-btn{display:none !important;}';
            if (window.__saasIsFeatureLocked('lock_purchase_delete') && p.indexOf('purchase') !== -1) lockCss += '[onclick*="delete" i],[onclick*="Delete"],#btn-delete-invoice,.btn-delete-inv,[data-action="delete"]{display:none !important;}';
            if (window.__saasIsFeatureLocked('lock_sales_delete') && p.indexOf('sales') !== -1) lockCss += '[onclick*="delete" i],[onclick*="Delete"],#btn-delete-invoice,.btn-delete-inv,[data-action="delete"]{display:none !important;}';
            if (window.__saasIsFeatureLocked('lock_voucher_delete') && (p.indexOf('cash-payment') !== -1 || p.indexOf('journal') !== -1 || p.indexOf('posting') !== -1)) lockCss += '[onclick*="delete" i],[onclick*="Delete"],[data-action="delete"]{display:none !important;}';
            if (window.__saasIsFeatureLocked('lock_export_excel')) lockCss += '[onclick*="export" i],[onclick*="Excel" i],[onclick*="CSV" i]{display:none !important;}';

            // Pre-paint CSS & Deep DOM + JS Function Guard for ALL Hub Cards, Tabs, Buttons & Sub-Actions
            var actSelMap = {
                'direct-sales.php?action=new': '[onclick*="openInvoiceEditor(\'pending_delivery\'"],[onclick*="openInvoiceEditor(\'direct\'"],[onclick*="openInvoiceEditor(\'new\'"]',
                'smart-logistics.php?mode=sales': '[onclick*="smart-logistics.php?mode=sales"],[onclick*="sales-delivery.php"],[onclick*="openDeliveryHub"],[onclick*="openSplitInvoiceView"],a[href*="sales-delivery.php"]',
                'direct-sales.php?action=preliminary': '[onclick*="openInvoiceEditor(\'preliminary\'"],[onclick*="openInvoiceEditor(\'proforma\'"]',
                'sales-invoice.php': '[onclick*="sales-invoice.php"],a[href*="sales-invoice.php"]',
                'reserved-sales.php': '[onclick*="reserved-sales.php"],a[href*="reserved-sales.php"]',
                'purchase.php?action=direct': '[onclick*="openPurchaseEditor(\'direct\'"]',
                'smart-logistics.php?mode=purchases': '[onclick*="smart-logistics.php?mode=purchases"],[onclick*="purchase-receipt.php"],a[href*="purchase-receipt.php"]',
                'purchase-return.php': '[onclick*="purchase-return.php"],a[href*="purchase-return.php"]',
                'purchase.php?action=proforma': '[onclick*="openPurchaseEditor(\'proforma\'"],[onclick*="openPurchaseEditor(\'preliminary\'"]',
                'supplier_reliability.php': '[onclick*="supplier_reliability.php"],a[href*="supplier_reliability.php"]',
                'purchase.php?action=ocr': '[onclick*="triggerInvoiceOCR"]',
                'magaiees_unified_dashboard.php?modal=fx': '#global-exchange-rate-box,button[onclick*="openGlobalExchangeRateModal"],a[onclick*="openGlobalExchangeRateModal"],[onclick*="toggleExchangeHistory"]',
                'master-data.php?tab=safes': '.md-tab-btn.tab-safes,#tab-safes',
                'master-data.php?tab=banks': '.md-tab-btn.tab-banks,#tab-banks',
                'master-data.php?tab=customers': '.md-tab-btn.tab-customers,#tab-customers',
                'master-data.php?tab=suppliers': '.md-tab-btn.tab-suppliers,#tab-suppliers',
                'master-data.php?tab=warehouses': '.md-tab-btn.tab-warehouses,#tab-warehouses',
                'master-data.php?tab=items': '.md-tab-btn.tab-items,#tab-items',
                'master-data.php?tab=employees': '.md-tab-btn.tab-employees,#tab-employees',
                'master-data.php?tab=accounts': '.md-tab-btn.tab-accounts,#tab-accounts',
                'master-data.php?tab=costcenters': '.md-tab-btn.tab-costcenters,#tab-costcenters',
                'settings.php?tab=fonts': '[onclick*="switchTab(\'fonts\'"]',
                'settings.php?action=themes': '#magaiees-master-themes-btn,[onclick*="openMaster7ThemesModal"],[onclick*="openUniversalErpTonePopover"]',
                'users-roles.php': '[onclick*="switchTab(\'users\'"],a[href*="users-roles.php"],[onclick*="users-roles.php"]',
                'backup.php': '[onclick*="switchTab(\'system\'"],a[href*="backup.php"],[onclick*="backup.php"]'
            };
            Object.keys(actSelMap).forEach(function(hk){ if (window.__saasIsItemHidden(hk, false)) lockCss += actSelMap[hk] + '{display:none !important;}'; });
            var polObj = window.__SAAS_SCREEN_POLICY || {};
            (polObj.hidden_items || []).concat(polObj.hidden_sidebar || []).forEach(function(rawH){
                var h = String(rawH || '').trim();
                if (!h || h.indexOf('mobile:') === 0) return;
                if (h.indexOf('?') !== -1) {
                    lockCss += 'a[href="' + h + '"],a[href="./' + h + '"],[data-href="' + h + '"]{display:none !important;}';
                } else if (['purchase.php','direct-sales.php','master-data.php','settings.php','engineering_tools.php','alarm.php','balance-sheet.php','posting-accounts.php','magaiees_unified_dashboard.php'].indexOf(h) === -1) {
                    lockCss += 'a[href="' + h + '"],a[href^="' + h + '?"],[data-href="' + h + '"]{display:none !important;}';
                }
            });
            if (lockCss) { var st = document.createElement('style'); st.id = 'mg-saas-deep-gov-css'; st.textContent = lockCss; document.head.appendChild(st); }

            function resolveElGovKey(el) {
                if (!el || !el.getAttribute) return '';
                var dh = (el.getAttribute('data-href') || el.getAttribute('href') || '').trim().replace(/^(\.\/|\/)+/, '');
                if (dh && dh !== '#' && dh.indexOf('javascript:') !== 0) return dh;
                var oc = String(el.getAttribute('onclick') || '');
                if (!oc) return '';
                if (/openInvoiceEditor\(\s*['"](preliminary|proforma)['"]/.test(oc)) return 'direct-sales.php?action=preliminary';
                if (/openInvoiceEditor\(\s*['"](pending_delivery|direct|new)['"]/.test(oc)) return 'direct-sales.php?action=new';
                if (/openDeliveryHub|openSplitInvoiceView/.test(oc)) return 'smart-logistics.php?mode=sales';
                if (/openPurchaseEditor\(\s*['"](proforma|preliminary)['"]/.test(oc)) return 'purchase.php?action=proforma';
                if (/openPurchaseEditor\(\s*['"]direct['"]/.test(oc)) return 'purchase.php?action=direct';
                if (/triggerInvoiceOCR/.test(oc)) return 'purchase.php?action=ocr';
                if (/openTab\([^,]+,\s*['"]tab-([a-z]+)['"]/.test(oc)) return 'master-data.php?tab=' + RegExp.$1;
                var mLoc = oc.match(/(?:location\.href|window\.open)\s*=?\s*\(?\s*['"]([^'"]+\.php[^'"]*)['"]/);
                if (mLoc && mLoc[1]) return mLoc[1].replace(/^(\.\/|\/)+/, '');
                return '';
            }
            function sweepDeepGovDom() {
                if (!document.body) return;
                document.querySelectorAll('a[href],[data-href],button[onclick],[onclick].hub-action-card,[onclick].hub-btn,.md-tab-btn').forEach(function(el){
                    if (el.dataset.mgGovChecked === '1') return;
                    var gk = resolveElGovKey(el);
                    if (!gk) return;
                    var gkBase = gk.split('?')[0];
                    var isHid = window.__saasIsItemHidden(gk, false) || (gk.indexOf('?') === -1 && window.__saasIsItemHidden(gkBase, true));
                    if (isHid) {
                        el.style.setProperty('display', 'none', 'important');
                        el.setAttribute('aria-hidden', 'true');
                        el.onclick = function(ev){ if (ev) { ev.preventDefault(); ev.stopPropagation(); } return false; };
                    }
                    el.dataset.mgGovChecked = '1';
                });
                if (p === 'master-data.php') {
                    var actBtn = document.querySelector('.md-tab-btn.active');
                    if (actBtn && getComputedStyle(actBtn).display === 'none') {
                        var firstVis = Array.from(document.querySelectorAll('.md-tab-btn')).find(function(b){ return getComputedStyle(b).display !== 'none'; });
                        if (firstVis) firstVis.click();
                    }
                }
            }
            function hookRuntimeGovFunctions() {
                if (typeof window.openInvoiceEditor === 'function' && !window.openInvoiceEditor.__mgGovWrapped) {
                    var _origSalesEd = window.openInvoiceEditor;
                    var wSales = function(mode) {
                        var m = String(mode || '');
                        var k = (m === 'preliminary' || m === 'proforma') ? 'direct-sales.php?action=preliminary' : 'direct-sales.php?action=new';
                        if (window.__saasIsItemHidden(k, false)) return false;
                        return _origSalesEd.apply(this, arguments);
                    };
                    wSales.__mgGovWrapped = true; window.openInvoiceEditor = wSales;
                }
                if (typeof window.openPurchaseEditor === 'function' && !window.openPurchaseEditor.__mgGovWrapped) {
                    var _origPurEd = window.openPurchaseEditor;
                    var wPur = function(mode) {
                        var m = String(mode || '');
                        var k = (m === 'proforma' || m === 'preliminary') ? 'purchase.php?action=proforma' : 'purchase.php?action=direct';
                        if (window.__saasIsItemHidden(k, false)) return false;
                        return _origPurEd.apply(this, arguments);
                    };
                    wPur.__mgGovWrapped = true; window.openPurchaseEditor = wPur;
                }
                if (typeof window.triggerInvoiceOCR === 'function' && !window.triggerInvoiceOCR.__mgGovWrapped) {
                    var _origOcr = window.triggerInvoiceOCR;
                    var wOcr = function() { if (window.__saasIsItemHidden('purchase.php?action=ocr', false)) return false; return _origOcr.apply(this, arguments); };
                    wOcr.__mgGovWrapped = true; window.triggerInvoiceOCR = wOcr;
                }
            }
            window.addEventListener('DOMContentLoaded', function(){
                sweepDeepGovDom(); hookRuntimeGovFunctions();
                setTimeout(function(){ sweepDeepGovDom(); hookRuntimeGovFunctions(); }, 250);
                if (window.MutationObserver && document.body) {
                    var govMoTimer = null;
                    var govMo = new MutationObserver(function(){
                        if (govMoTimer) return;
                        govMoTimer = setTimeout(function(){ govMoTimer = null; sweepDeepGovDom(); }, 120);
                    });
                    govMo.observe(document.body, { childList: true, subtree: true });
                }
            });
        }
    } catch(_ge) {}
    var sbLogo3D='<span class="sidebar-logo-icon sb-saytara-3d-wrap" title="السيطرة • AL-SAYTARA"><span id="sb-saytara-active-stage" class="sb-saytara-3d-stage"><span class="sb-holo-ring-outer"></span><span class="sb-holo-core-coin"><span class="sb-gold-face front"><img src="assets/logo_obsidian_24k.png?v=24k_v6" alt="السيطرة" class="sb-holo-logo-img"><span class="sb-gold-sheen"></span></span><span class="sb-gold-face back"><img src="assets/logo_obsidian_24k.png?v=24k_v6" alt="" class="sb-holo-logo-img"><span class="sb-gold-sheen"></span></span></span></span></span>';
    var sbBrandTxt='<span class="sidebar-logo-text sb-holo-brand-lockup"><span class="sb-brand-ar">السيطرة</span><span class="sb-brand-en">AL-SAYTARA</span></span>';
    var html='<aside class="global-sidebar"><div class="sidebar-header">'+sbLogo3D+sbBrandTxt+'</div><nav class="sidebar-nav">'+nav+'</nav><div class="sidebar-footer"><a href="#" onclick="logout();return false;" class="sidebar-item sidebar-logout"><span class="sidebar-icon" style="color:#f87171"><svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24">'+icons.out+'</svg></span><span class="sidebar-text">خروج</span></a></div></aside>';
    
    function inject(){
        if(document.body && !document.querySelector('.global-sidebar')){
            document.body.insertAdjacentHTML('afterbegin',html);
            document.body.classList.add('has-sidebar');
        }
    }
    // Try immediately (body may exist if header.php is included after <body>)
    inject();
    // If body doesn't exist yet, wait for it
    if(!document.body){
        var mo = new MutationObserver(function(m,o){ if(document.body){inject();o.disconnect();} });
        mo.observe(document.documentElement,{childList:true});
    }
})();
(function(){
    try {
        if (document.head && !document.querySelector('link[rel="manifest"]')) {
            var ml = document.createElement('link'); ml.rel = 'manifest'; ml.href = 'manifest.json?v=2027_24k_v12'; document.head.appendChild(ml);
        }
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function(){ (window.__mgSwRegPromise = window.__mgSwRegPromise || navigator.serviceWorker.register('./sw-live.php?v=2027_01_01_v230', { scope: './', updateViaCache: 'none' })).catch(function(){}); }, { once: true });
        }
        // v230 Wave-2 Two-Way Cross-Device Document Lock (Laptop <-> Mobile via api/doc_lock_api.php)
        if (!window.MgDocLock) {
            var __dkLocks = {};
            window.MgDocLock = {
                activeLocks: __dkLocks,
                acquire: function(table, docId) {
                    if (!table || !docId || String(docId) === 'new') return Promise.resolve({ ok: true });
                    var k = table + ':' + docId;
                    return fetch('api/doc_lock_api.php', {
                        method: 'POST', headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'acquire', table: table, doc_id: String(docId), device_type: 'desktop', lock_token: __dkLocks[k] || '' })
                    }).then(function(r){ return r.json().catch(function(){ return { ok: true }; }); }).then(function(j){
                        if (j && j.ok && j.lock_token) __dkLocks[k] = j.lock_token;
                        return j || { ok: true };
                    }).catch(function(){ return { ok: true }; });
                },
                release: function(table, docId) {
                    var k = table + ':' + docId, tok = __dkLocks[k];
                    if (!tok) return;
                    delete __dkLocks[k];
                    try { if (navigator.sendBeacon) navigator.sendBeacon('api/doc_lock_api.php', new Blob([JSON.stringify({ action: 'release', table: table, doc_id: String(docId), lock_token: tok })], { type: 'application/json' })); } catch(_) {}
                }
            };
            window.addEventListener('pagehide', function(){ Object.keys(__dkLocks).forEach(function(k){ var p = k.split(':'); if (p.length >= 2) window.MgDocLock.release(p[0], p.slice(1).join(':')); }); });
        }
        // v228 Silent Runtime Error Telemetry Beacon (Laptop — max 5/session, zero UI lag)
        if (!window.__mgTelemetryBound) {
            window.__mgTelemetryBound = true;
            var __mgErrSent = 0;
            var __mgSendErr = function(msg, ctx) {
                try {
                    if (__mgErrSent >= 5 || !msg || /ResizeObserver|Script error\./i.test(msg)) return;
                    __mgErrSent++;
                    var body = JSON.stringify({ action: 'log_error', platform: 'desktop', category: 'runtime_error', severity: 'error', message: String(msg).slice(0, 480), url: location.pathname, context: ctx || {} });
                    if (navigator.sendBeacon) navigator.sendBeacon('api/sovereign_error_parity_log.php', new Blob([body], { type: 'application/json' }));
                } catch(_) {}
            };
            window.addEventListener('error', function(ev) { if (ev && ev.message) __mgSendErr(ev.message, { file: (ev.filename||'').split('/').pop(), line: ev.lineno }); });
            window.addEventListener('unhandledrejection', function(ev) { var r = ev && ev.reason; var m = (r && r.message) ? r.message : String(r || ''); if (m && !/fetch|NetworkError|AbortError/i.test(m)) __mgSendErr('Promise: ' + m, {}); });
        }
        window.addEventListener('beforeinstallprompt', function(e){ e.preventDefault(); window.__magaiesDeferredPwaPrompt = e; });
    } catch(_) {}
    window.downloadMagaieesDesktopShortcut = function(env) {
        var isLocalHost = /^(localhost|127\.0\.0\.1)$/i.test(location.hostname);
        var dpNow = window.__magaiesDeferredPwaPrompt || (window.PWAManager && window.PWAManager.deferredPrompt) || (window.MagaiesOffline && window.MagaiesOffline.deferredPrompt);
        // On live remote laptop: trigger Chrome/Edge native Desktop PWA install SYNCHRONOUSLY inside click before any async fetch!
        if (!isLocalHost && dpNow && typeof dpNow.prompt === 'function') {
            try {
                dpNow.prompt();
                dpNow.userChoice.finally(function(){
                    window.__magaiesDeferredPwaPrompt = null;
                    if (window.PWAManager) window.PWAManager.deferredPrompt = null;
                    if (window.MagaiesOffline) window.MagaiesOffline.deferredPrompt = null;
                });
                return;
            } catch(_) {}
        }
        var sub = '';
        try { var u = JSON.parse(localStorage.getItem('user') || '{}'); sub = (u.subdomain || localStorage.getItem('magaiees_last_subdomain') || '').trim(); } catch(_) {}
        if (isLocalHost) {
            fetch('api/install_desktop_icon.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ env: env || 'auto', subdomain: sub })
            }).then(function(r){ return r.json(); }).then(function(res){
                if (res && res.success) {
                    var st = document.getElementById('mg-inst-status-banner');
                    if (st) { st.style.display = 'block'; st.innerHTML = '✅ تم وضع أيقونة <b>السيطرة ERP</b> السوداء المتلألئة مباشرة على سطح المكتب بنجاح!'; }
                    if (typeof window.showToast === 'function') window.showToast('✅ تم وضع أيقونة السيطرة المتلألئة على سطح المكتب مباشرة!', 'success', 3800);
                }
            }).catch(function(){});
            return;
        }
        var liveUrl = sub && /^[a-z0-9-]+$/i.test(sub) ? ('https://' + sub + '.elsajana.com/') : (location.origin + '/');
        var localUrl = 'http://localhost/ELSAJANA2/magaies/';
        var targetUrl = (env === 'local') ? localUrl : liveUrl;
        var icoUrl = location.origin + location.pathname.replace(/\/[^\/]*$/, '') + '/assets/alsaytara-glow-2027.ico';
        var fname = (env === 'local') ? 'السيطرة ERP - المحلي.url' : 'السيطرة ERP - الحي.url';
        var content = '[InternetShortcut]\r\nURL=' + targetUrl + '\r\nIconFile=' + icoUrl + '\r\nIconIndex=0\r\n';
        var blob = new Blob([content], { type: 'application/internet-shortcut' });
        var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = fname;
        document.body.appendChild(a); a.click(); setTimeout(function(){ URL.revokeObjectURL(a.href); a.remove(); }, 400);
    };
    window.openMagaieesSmartInstallModal = function() {
        var old = document.getElementById('mg-smart-install-modal'); if (old) { old.remove(); return; }
        var isLocal = /^(localhost|127\.0\.0\.1)$/i.test(location.hostname);
        var dpNow = window.__magaiesDeferredPwaPrompt || (window.PWAManager && window.PWAManager.deferredPrompt) || (window.MagaiesOffline && window.MagaiesOffline.deferredPrompt);
        if (!isLocal && dpNow && typeof dpNow.prompt === 'function') {
            dpNow.prompt();
            dpNow.userChoice.finally(function(){
                window.__magaiesDeferredPwaPrompt = null;
                if (window.PWAManager) window.PWAManager.deferredPrompt = null;
                if (window.MagaiesOffline) window.MagaiesOffline.deferredPrompt = null;
            });
            return;
        }
        if (isLocal) {
            window.downloadMagaieesDesktopShortcut('local');
        } else if (window.SaytaraAutoInstall && typeof window.SaytaraAutoInstall.showGuide === 'function') {
            window.SaytaraAutoInstall.showGuide();
            return;
        }
        var ov = document.createElement('div'); ov.id = 'mg-smart-install-modal';
        ov.style.cssText = 'position:fixed;inset:0;z-index:2147483646;background:rgba(2,6,23,0.82);display:flex;align-items:center;justify-content:center;padding:14px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
        ov.onclick = function(e){ if (e.target === ov) ov.remove(); };
        ov.innerHTML = '<div style="width:100%;max-width:450px;background:linear-gradient(165deg,#0f172a,#070d1e);border:2px solid #fbbf24;border-radius:18px;padding:18px;color:#fff;box-shadow:0 26px 65px rgba(0,0,0,0.92);">'
            + '<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;padding-bottom:10px;border-bottom:1px solid rgba(251,191,36,0.28);">'
            + '<div style="display:flex;align-items:center;gap:10px;"><img src="assets/alsaytara-glow-256.png?v=2027_glow11" style="width:46px;height:46px;border-radius:11px;background:#000;border:1.8px solid #fde047;"><div style="font-size:1.05rem;font-weight:900;color:#fde047;">📲 تثبيت أيقونة السيطرة المتلألئة</div></div>'
            + '<button type="button" onclick="document.getElementById(\'mg-smart-install-modal\').remove()" style="width:30px;height:30px;border-radius:8px;border:1px solid #f87171;background:rgba(239,68,68,0.2);color:#fecaca;font-weight:900;cursor:pointer;">✕</button></div>'
            + '<div id="mg-inst-status-banner" style="display:none;margin-bottom:10px;padding:10px 12px;border-radius:10px;background:rgba(6,95,70,0.85);border:1.5px solid #34d399;color:#ecfdf5;font-size:0.88rem;line-height:1.5;"></div>'
            + '<div style="display:flex;flex-direction:column;gap:10px;">'
            + '<button type="button" onclick="window.downloadMagaieesDesktopShortcut(\'live\')" style="width:100%;padding:12px 14px;border-radius:12px;border:1.8px solid #fbbf24;background:linear-gradient(135deg,#064e3b,#047857);color:#fff;font-family:inherit;font-size:0.93rem;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:space-between;"><span>🌐 وضع أيقونة الحي مباشرة على سطح المكتب</span><span style="font-size:0.78rem;color:#fde047;">elsajana.com</span></button>'
            + '<button type="button" onclick="window.downloadMagaieesDesktopShortcut(\'local\')" style="width:100%;padding:12px 14px;border-radius:12px;border:1.6px solid #38bdf8;background:linear-gradient(135deg,#0c4a6e,#0369a1);color:#fff;font-family:inherit;font-size:0.93rem;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:space-between;"><span>💻 وضع أيقونة المحلي مباشرة على سطح المكتب</span><span style="font-size:0.78rem;color:#bae6fd;">localhost</span></button>'
            + '<button type="button" onclick="window.downloadMagaieesDesktopShortcut(\'both\')" style="width:100%;padding:11px 14px;border-radius:12px;border:1.6px solid #c084fc;background:linear-gradient(135deg,#3b0764,#6d28d9);color:#fff;font-family:inherit;font-size:0.9rem;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;"><span>✨ وضع الأيقونتين معاً (الحي + المحلي) على سطح المكتب</span></button>'
            + '</div></div>';
        document.body.appendChild(ov);
    };

    /* ═══ حارس الأصفار الأنيق الشامل لكل شاشات النظام (تحذيري فقط — لا يمنع ولا يحجب الحفظ مطلقاً) ═══ */
    var _zgTimer = null, _zgHideTimer = null, _zgLastSig = '';
    function _arabicScaleLabel(v) {
        if (v >= 1e12) return (v / 1e12).toFixed(v % 1e12 === 0 ? 0 : 2) + ' تريليون';
        if (v >= 1e9) return (v / 1e9).toFixed(v % 1e9 === 0 ? 0 : 2) + ' مليار';
        if (v >= 1e6) return (v / 1e6).toFixed(v % 1e6 === 0 ? 0 : 2) + ' مليون';
        return v.toLocaleString('en-US');
    }
    window.showMagaiesZeroGuardNotice = function(val, zerosCnt) {
        if (!document.body) return;
        var sig = val + '|' + zerosCnt;
        var bar = document.getElementById('mg-universal-zero-guard-toast');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'mg-universal-zero-guard-toast';
            bar.style.cssText = 'position:fixed;top:14px;left:50%;transform:translateX(-50%);z-index:2147483645;min-width:340px;max-width:min(640px,94vw);background:linear-gradient(135deg,#1c1002 0%,#3b1d04 52%,#170d02 100%);border:2px solid #fbbf24;border-radius:14px;padding:9px 15px;box-shadow:0 16px 40px rgba(0,0,0,0.82),0 0 20px rgba(251,191,36,0.38);direction:rtl;font-family:Cairo,Tajawal,sans-serif;color:#ffffff;display:flex;align-items:center;justify-content:space-between;gap:12px;pointer-events:auto;transition:opacity 0.25s ease;';
            document.body.appendChild(bar);
        }
        _zgLastSig = sig;
        var fmt = Number(val).toLocaleString('en-US', { maximumFractionDigits: 2 });
        bar.innerHTML = '<div style="display:flex;align-items:center;gap:10px;min-width:0;">'
            + '<span style="width:34px;height:34px;border-radius:10px;background:rgba(251,191,36,0.18);border:1.5px solid #fde047;display:inline-flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">🛡️</span>'
            + '<div style="min-width:0;line-height:1.35;">'
            + '<div style="font-size:13.2px;font-weight:900;color:#fde047 !important;-webkit-text-fill-color:#fde047 !important;">تنبيه حارس الأصفار — مبلغ كبير (' + _arabicScaleLabel(val) + ' • ' + zerosCnt + ' أصفار)</div>'
            + '<div style="font-size:12.4px;font-weight:800;color:#ffffff !important;-webkit-text-fill-color:#ffffff !important;">الرقم المدخل: <b style="color:#6ee7b7 !important;-webkit-text-fill-color:#6ee7b7 !important;direction:ltr;display:inline-block;">' + fmt + '</b> — يرجى مراجعة الأصفار (تنبيه فقط ولا يمنع الحفظ ✓)</div>'
            + '</div></div>'
            + '<button type="button" onclick="this.parentElement.style.opacity=\'0\';setTimeout(function(){var b=document.getElementById(\'mg-universal-zero-guard-toast\');if(b)b.style.display=\'none\';},220);" style="background:rgba(255,255,255,0.1);border:1px solid rgba(253,224,71,0.45);color:#fde047 !important;-webkit-text-fill-color:#fde047 !important;width:26px;height:26px;border-radius:7px;font-weight:900;cursor:pointer;flex-shrink:0;">✕</button>';
        bar.style.display = 'flex';
        bar.style.opacity = '1';
        if (_zgHideTimer) clearTimeout(_zgHideTimer);
        _zgHideTimer = setTimeout(function() {
            if (bar) { bar.style.opacity = '0'; setTimeout(function(){ if (bar && bar.style.opacity === '0') bar.style.display = 'none'; }, 240); }
        }, 5500);
    };
    window.checkMagaiesZeroGuardInput = function(t) {
        if (!t || t.tagName !== 'INPUT' || t.readOnly || t.disabled) return;
        var tp = (t.type || 'text').toLowerCase();
        if (tp !== 'text' && tp !== 'number' && tp !== 'tel') return;
        var meta = ((t.id || '') + ' ' + (t.name || '') + ' ' + (t.className || '') + ' ' + (t.placeholder || '')).toLowerCase();
        if (/phone|mobile|whatsapp|barcode|iban|accountno|pin|password|search|date|time|transfer-no|bt-ref|ch-no|cheque-no|ref-input|invoice-no|voucher-no|code/.test(meta)) return;
        var isFin = (tp === 'number') || /amount|price|total|cash|credit|debit|balance|cost|paid|pay|rate|val|مبلغ|سعر|قيمة|اجمالي|مدفوع/.test(meta);
        if (!isFin) return;
        var raw = String(t.value || '').replace(/[,٬\s]/g, '').replace(/[٠-٩]/g, function(d){ return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); });
        if (!raw || !/^\-?\d+(\.\d+)?$/.test(raw)) return;
        var intPart = raw.split('.')[0].replace(/^\-/, '');
        var v = Math.abs(parseFloat(raw) || 0);
        var zMatch = intPart.match(/0/g);
        var zCnt = zMatch ? zMatch.length : 0;
        if (v >= 10000000 || (v >= 1000000 && zCnt >= 6)) {
            if (_zgLastSig !== (v + '|' + zCnt)) window.showMagaiesZeroGuardNotice(v, zCnt);
        }
    };
    document.addEventListener('input', function(ev) {
        var el = ev.target;
        if (!el || el.tagName !== 'INPUT') return;
        if (_zgTimer) clearTimeout(_zgTimer);
        _zgTimer = setTimeout(function(){ window.checkMagaiesZeroGuardInput(el); }, 380);
    }, true);
})();
