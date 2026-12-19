/* ELSAJANA / MAGAIEES ERP — Deferred Header Widgets & Turbo Navigation (2027) */
(function(){
                    function isForcedStars(){
                        try {
                            var u = JSON.parse(localStorage.getItem('user') || '{}');
                            if (u && u.userType !== 'admin' && u.role !== 'admin' && u.dataMasking && u.dataMasking.forcePrivacyStars) return true;
                        } catch(_) {}
                        return false;
                    }
                    function syncPrivacyBadge(on){
                        document.documentElement.classList.toggle('privacy-stars-mode', !!on);
                        var ic = document.querySelector('#header-privacy-title-btn .header-page-title-icon');
                        if (ic) ic.textContent = on ? '🙈' : (ic.getAttribute('data-orig-icon') || '🎛️');
                    }
                    window.toggleGlobalPrivacyStars = function(force){
                        if (isForcedStars()) { syncPrivacyBadge(true); if (typeof window.showToast === 'function') window.showToast('🔒 الأرقام الحساسة محجوبة إجبارياً بصلاحيات الإدارة', 'warning', 2200); return; }
                        var next = (typeof force === 'boolean') ? force : !document.documentElement.classList.contains('privacy-stars-mode');
                        try { localStorage.setItem('magaies_privacy_stars', next ? '1' : '0'); } catch(_) {}
                        syncPrivacyBadge(next);
                        if (typeof window.showToast === 'function') window.showToast(next ? '🙈 تم إخفاء الأرقام المالية (*****)' : '👁️ تم إظهار الأرقام المالية', 'info', 2000);
                    };
                    try { if (isForcedStars() || localStorage.getItem('magaies_privacy_stars') === '1') syncPrivacyBadge(true); } catch(_) {}
                })();

window.setMagaieesBourseStripChoice = function(mode) {
    var showAny = (mode !== 'none'), showRow1 = (mode === 'both' || mode === 'row1'), showRow2 = (mode === 'both' || mode === 'row2');
    localStorage.setItem('magaiees_hide_broker_ticker', showAny ? '0' : '1');
    if (showAny && (localStorage.getItem('magaiees_bourse_display_mode') === 'off' || showRow2)) localStorage.setItem('magaiees_bourse_display_mode', 'both');
    try {
        var pr = JSON.parse(localStorage.getItem('magaiees_broker_prefs_v2') || '{}') || {};
        pr.offersLocked = !showRow1; pr.ordersLocked = !showRow2;
        var js = JSON.stringify(pr);
        localStorage.setItem('magaiees_broker_prefs_v2', js);
        document.cookie = 'magaiees_broker_prefs_v2=' + encodeURIComponent(js) + '; path=/; max-age=31536000; SameSite=Lax';
        fetch('api/market_broker_ticker.php?action=save_prefs', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: js }).catch(function(){});
        if (showAny && showRow2) fetch('api/market_broker_ticker.php?action=save_internal_cfg', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ display_mode: 'both', show_local: true }) }).catch(function(){});
    } catch(_) {}
    try { sessionStorage.removeItem('magaies_broker_ticker_cache_v1'); } catch(_) {}
    var dashWrap = document.getElementById('market-broker-ticker-wrap');
    if (dashWrap) {
        window._userManuallyClosedBroker = !showAny;
        dashWrap.classList.toggle('is-broker-hidden', !showAny);
        dashWrap.style.setProperty('display', showAny ? 'flex' : 'none', 'important');
        var r1 = document.getElementById('market-broker-offers-row'), r2 = document.getElementById('market-broker-orders-row');
        if (r1) { r1.classList.toggle('is-row-hidden', !showRow1); r1.style.setProperty('display', showRow1 ? 'flex' : 'none', 'important'); }
        if (r2) { r2.classList.toggle('is-row-hidden', !showRow2); r2.style.setProperty('display', showRow2 ? 'flex' : 'none', 'important'); }
        window._lastBrokerSig = '';
        if (showAny && typeof window.loadMarketBrokerTicker === 'function') window.loadMarketBrokerTicker();
    } else { window.toggleMagaieesBourseGlobal(showAny); }
    var m = document.getElementById('magaies-bourse-quick-choice-modal'); if (m) m.remove();
};
window.openMagaieesBourseQuickMenu = function() {
    var old = document.getElementById('magaies-bourse-quick-choice-modal'); if (old) { old.remove(); return; }
    var dashWrap = document.getElementById('market-broker-ticker-wrap');
    var allHidden = localStorage.getItem('magaiees_hide_broker_ticker') === '1' || (dashWrap && (dashWrap.classList.contains('is-broker-hidden') || window.getComputedStyle(dashWrap).display === 'none'));
    var pr = {}; try { pr = JSON.parse(localStorage.getItem('magaiees_broker_prefs_v2') || '{}') || {}; } catch(_) {}
    var r1On = !allHidden && !pr.offersLocked, r2On = !allHidden && !pr.ordersLocked;
    var curMode = allHidden ? 'none' : (r1On && r2On ? 'both' : (r1On ? 'row1' : (r2On ? 'row2' : 'none')));
    var ov = document.createElement('div'); ov.id = 'magaies-bourse-quick-choice-modal';
    ov.style.cssText = 'position:fixed;inset:0;z-index:2147483640;background:rgba(2,6,23,0.78);display:flex;align-items:center;justify-content:center;padding:14px;direction:rtl;font-family:Tajawal,Cairo,sans-serif;';
    ov.onclick = function(ev){ if (ev.target === ov) ov.remove(); };
    var mkBtn = function(k, ico, ttl, bg, brd) {
        var act = (curMode === k);
        return '<button type="button" onclick="window.setMagaieesBourseStripChoice(\'' + k + '\')" style="width:100%;padding:12px 14px;border-radius:12px;border:' + (act ? '2.5px solid #fde047' : '1.6px solid ' + brd) + ';background:' + bg + ';color:#fff;font-family:inherit;font-size:0.95rem;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:10px;box-shadow:0 6px 16px rgba(0,0,0,0.35);"><span style="display:inline-flex;align-items:center;gap:8px;"><span>' + ico + '</span><span>' + ttl + '</span></span><span style="font-size:0.8rem;padding:2px 9px;border-radius:999px;background:' + (act ? '#fde047;color:#0f172a' : 'rgba(255,255,255,0.14);color:#cbd5e1') + ';">' + (act ? '✓ نشط الآن' : 'اختيار') + '</span></button>';
    };
    ov.innerHTML = '<div style="width:100%;max-width:440px;background:linear-gradient(165deg,#0f172a,#070d1e);border:2px solid #38bdf8;border-radius:20px;padding:18px;color:#fff;box-shadow:0 26px 65px rgba(0,0,0,0.9);"><div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;padding-bottom:10px;border-bottom:1px solid rgba(56,189,248,0.25);"><div style="font-size:1.05rem;font-weight:900;color:#fde047;">🏛️ التحكم في شريطي بورصة السيطرة</div><button type="button" onclick="document.getElementById(\'magaies-bourse-quick-choice-modal\').remove()" style="width:30px;height:30px;border-radius:8px;border:1px solid #f87171;background:rgba(239,68,68,0.2);color:#fecaca;font-weight:900;cursor:pointer;">✕</button></div><div style="display:flex;flex-direction:column;gap:9px;">' + mkBtn('both', '🟢🟠', 'إظهار الشريطين معاً (الأول + الثاني)', 'linear-gradient(135deg,#065f46,#047857)', '#34d399') + mkBtn('row1', '🟢', 'إظهار الشريط الأول فقط (العروض والداخلية)', 'linear-gradient(135deg,#0369a1,#1e3a8a)', '#38bdf8') + mkBtn('row2', '🟠', 'إظهار الشريط الثاني فقط (طلبات الشراء)', 'linear-gradient(135deg,#b45309,#78350f)', '#fbbf24') + mkBtn('none', '🙈', 'إخفاء شريطي البورصة بالكامل', 'linear-gradient(135deg,#881337,#4c0519)', '#fb7185') + '<a href="bourse-control.php" style="margin-top:4px;width:100%;padding:10px 14px;border-radius:11px;border:1.5px solid rgba(56,189,248,0.45);background:rgba(15,23,42,0.9);color:#7dd3fc;text-decoration:none;font-size:0.88rem;font-weight:900;display:flex;align-items:center;justify-content:center;gap:7px;box-sizing:border-box;">⚙️ فتح مركز تحكم البورصة الشامل للمنشأة</a></div></div>';
    document.body.appendChild(ov);
};
window.toggleMagaieesBourseGlobal = function(forceState) {
                var dashWrap = document.getElementById('market-broker-ticker-wrap');
                if (dashWrap) {
                    var isHidden = dashWrap.classList.contains('is-broker-hidden') || dashWrap.style.display === 'none' || window.getComputedStyle(dashWrap).display === 'none';
                    var nextShow = (typeof forceState === 'boolean') ? forceState : isHidden;
                    window._userManuallyClosedBroker = !nextShow;
                    localStorage.setItem('magaiees_hide_broker_ticker', nextShow ? '0' : '1');
                    if (nextShow && localStorage.getItem('magaiees_bourse_display_mode') === 'off') localStorage.setItem('magaiees_bourse_display_mode', 'both');
                    dashWrap.classList.toggle('is-broker-hidden', !nextShow);
                    dashWrap.style.setProperty('display', nextShow ? 'flex' : 'none', 'important');
                    if (nextShow) {
                        ['market-broker-offers-row','market-broker-orders-row'].forEach(function(rid){
                            var r = document.getElementById(rid);
                            if (r) { r.classList.remove('is-row-hidden'); r.style.setProperty('display', 'flex', 'important'); }
                        });
                    }
                    return nextShow;
                }
                var gBar = document.getElementById('global-screens-broker-ticker');
                var wantShow = (typeof forceState === 'boolean') ? forceState : !gBar;
                if (!wantShow) {
                    localStorage.setItem('magaiees_hide_broker_ticker', '1');
                    if (gBar) gBar.remove();
                    return false;
                }
                localStorage.setItem('magaiees_hide_broker_ticker', '0');
                localStorage.setItem('magaiees_bourse_force_open', '1');
                if (localStorage.getItem('magaiees_bourse_display_mode') === 'off') localStorage.setItem('magaiees_bourse_display_mode', 'both');
                try { sessionStorage.removeItem('magaies_broker_ticker_cache_v1'); } catch(_) {}
                if (typeof window.renderGlobalScreensBrokerBar === 'function') window.renderGlobalScreensBrokerBar(true);
                return true;
            };

// ═══════════════════════════════════════════════════════════════════
// 🎨 MASTER 7 THEMES JAVASCRIPT CONTROLLER & CASCADE GUARD
// ═══════════════════════════════════════════════════════════════════
const MASTER_7_THEMES_INFO = {
    'warm_cream': { name: 'ورق سيبيا وبيج دافئ (Beige)', isLight: true },
    'ultra_white': { name: 'أبيض مكتبي ناصع (Ultra White)', isLight: true },
    'exec_gray': { name: 'رمادي تنفيذي بارد (Exec Gray)', isLight: true },
    'midnight_obsidian': { name: 'كحلي فاحم ملكي (Midnight Navy)', isLight: false },
    'mocha_brown': { name: 'بني ملكي دافئ (Mocha Brown)', isLight: false },
    'pure_oled': { name: 'سواد مطلق فاحم (Pure OLED Black)', isLight: false },
    'slate_twilight': { name: 'سليت فحمي مسائي (Twilight Slate)', isLight: false }
};

const MASTER_7_THEME_ALIASES = {
    "dark_midnight": "midnight_obsidian", "dark_mocha": "mocha_brown", "dark_oled": "pure_oled", "dark_slate": "slate_twilight",
    "ivory_default": "warm_cream", "royal_bronze": "warm_cream", "platinum_gray": "exec_gray", "crystal_silver": "ultra_white",
    "sage_pearl": "warm_cream", "sky_alabaster": "ultra_white", "rose_blossom": "warm_cream", "warm_mocha_dark": "warm_cream", "deep_slate_dark": "exec_gray",
    "warm_cream": "warm_cream", "beige": "warm_cream", "warm-alabaster": "warm_cream", "light": "warm_cream",
    "ultra_white": "ultra_white", "pure-platinum": "ultra_white", "white": "ultra_white",
    "exec_gray": "exec_gray", "pearl-platinum": "exec_gray",
    "midnight_obsidian": "midnight_obsidian", "midnight-executive": "midnight_obsidian", "navy-kohl": "midnight_obsidian", "navy": "midnight_obsidian", "dark": "midnight_obsidian",
    "mocha_brown": "mocha_brown", "sepia-brown": "mocha_brown", "desert-mocha": "mocha_brown", "brown": "mocha_brown",
    "pure_oled": "pure_oled", "obsidian-charcoal": "pure_oled", "midnight": "pure_oled", "black": "pure_oled",
    "slate_twilight": "slate_twilight", "twilight-indigo": "slate_twilight", "slate": "slate_twilight"
};

function normalizeMaster7ThemeKey(k) {
    if (!k) return 'warm_cream';
    return MASTER_7_THEME_ALIASES[k] || (MASTER_7_THEMES_INFO[k] ? k : 'warm_cream');
}

// Ensure inline style overrides stay last WITHOUT detaching <link rel="stylesheet"> (avoids Chrome FOUC flicker)
function ensureMaster7OverrideLast() {
    var moveStyle = function(id) {
        var el = document.getElementById(id);
        if (el && el.tagName === 'STYLE' && document.body && document.body.lastElementChild !== el) {
            document.body.appendChild(el);
        }
    };
    moveStyle('pur-clean-theme-style');
    moveStyle('global-zero-lag-css');
}
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        ensureMaster7OverrideLast();
        var ckT = (document.cookie.match(/(?:^|; )magaies_light_tone=([^;]*)/)||[])[1] || "";
        var cur = normalizeMaster7ThemeKey(decodeURIComponent(ckT) || document.documentElement.getAttribute("data-light-tone") || document.documentElement.getAttribute("data-theme") || localStorage.getItem("magaies_active_theme"));
        applyMasterTheme(cur, false);
    });
} else {
    ensureMaster7OverrideLast();
}

function openMaster7ThemesModal() {
    var modal = document.getElementById('master7ThemesModal');
    if (!modal) return;
    modal.style.display = 'flex';
    syncMaster7ThemeActiveUI();
}

function closeMaster7ThemesModal() {
    var modal = document.getElementById('master7ThemesModal');
    if (modal) modal.style.display = 'none';
}

function filterMaster7ThemeCategory(cat) {
    document.querySelectorAll('.m7-tab-btn').forEach(b => b.classList.remove('active'));
    var activeBtn = document.querySelector('.m7-tab-btn[data-cat="' + cat + '"]');
    if (activeBtn) activeBtn.classList.add('active');

    document.querySelectorAll('.m7-theme-card').forEach(card => {
        if (cat === 'all' || card.getAttribute('data-cat') === cat) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
        }
    });
}

function applyMasterTheme(themeKey, notify = true) {
    var rawInput = themeKey;
    themeKey = normalizeMaster7ThemeKey(themeKey);
    var isLight = MASTER_7_THEMES_INFO[themeKey].isLight;
    var validLightTones = ['ivory_default', 'royal_bronze', 'platinum_gray', 'crystal_silver', 'sage_pearl', 'sky_alabaster', 'rose_blossom', 'warm_mocha_dark', 'deep_slate_dark'];
    var directToneMap = {
        'exec_gray': 'platinum_gray', 'executive-gray': 'platinum_gray', 'gray': 'platinum_gray',
        'ultra_white': 'crystal_silver', 'ultra-white': 'crystal_silver', 'light': 'crystal_silver',
        'warm_cream': 'ivory_default', 'warm-cream': 'ivory_default', 'cream': 'ivory_default'
    };
    var ckTone = (document.cookie.match(/(?:^|; )magaies_light_tone=([^;]*)/)||[])[1] || "";
    var storedTone = decodeURIComponent(ckTone) || localStorage.getItem('magaies_light_tone') || localStorage.getItem('pur_light_tone_palette') || '';
    var activeTone = validLightTones.includes(rawInput)
        ? rawInput
        : (isLight
            ? ((notify && directToneMap[rawInput]) ? directToneMap[rawInput] : (validLightTones.includes(storedTone) ? storedTone : (directToneMap[themeKey] || 'ivory_default')))
            : 'dark_midnight');

    // Apply to DOM
    document.documentElement.setAttribute('data-theme', themeKey);
    document.documentElement.setAttribute('data-light-tone', activeTone);
    if (document.body) {
        document.body.setAttribute('data-theme', themeKey);
        document.body.setAttribute('data-light-tone', activeTone);
    }

    if (isLight) {
        document.documentElement.classList.add('light-theme');
        document.documentElement.classList.remove('dark-theme');
        if (document.body) {
            document.body.classList.add('light-theme');
            document.body.classList.remove('dark-theme');
        }
    } else {
        document.documentElement.classList.remove('light-theme');
        document.documentElement.classList.add('dark-theme');
        if (document.body) {
            document.body.classList.remove('light-theme');
            document.body.classList.add('dark-theme');
        }
    }

    ensureMaster7OverrideLast();

    // Save across all unified keys for complete ecosystem consistency (Cookie first + Quota-safe localStorage)
    try {
        document.cookie = 'magaies_light_tone=' + encodeURIComponent(activeTone) + '; path=/; max-age=315360000; SameSite=Lax';
        document.cookie = 'magaies_active_theme=' + encodeURIComponent(themeKey) + '; path=/; max-age=315360000; SameSite=Lax';
    } catch(e) {}
    var _saveKey = function(k, v) {
        try { localStorage.setItem(k, v); } catch(_e) {
            try { ['erp_items_v1','erp_global_units_v1','erp_auto_backups','erp_audit_logs'].forEach(function(rk){ localStorage.removeItem(rk); }); localStorage.setItem(k, v); } catch(_e2) {}
        }
    };
    _saveKey('magaies_light_tone', activeTone);
    _saveKey('pur_light_tone_palette', activeTone);
    _saveKey('magaies_active_theme', themeKey);
    _saveKey('magaiees_global_theme', themeKey);
    _saveKey('magaiees_mobile_theme', themeKey);
    _saveKey('ui_theme', themeKey);
    _saveKey('erp_theme', isLight ? 'light' : 'dark');

    syncMaster7ThemeActiveUI();

    // Broadcast event
    if (notify) {
        window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: themeKey, tone: activeTone, isLight: isLight } }));
    }
}

// 1-Step Return Pill when navigated from purchase-receipt.php (?from=purchase-receipt.php)
document.addEventListener('DOMContentLoaded', function() {
    try {
        var params = new URLSearchParams(window.location.search);
        var fromGrn = params.get('from') === 'purchase-receipt.php';
        if (fromGrn && !document.getElementById('magaies-grn-return-one-step-btn')) {
            var retBtn = document.createElement('button');
            retBtn.type = 'button';
            retBtn.id = 'magaies-grn-return-one-step-btn';
            retBtn.innerHTML = '↩️ رجوع خطوة واحدة إلى شاشة استلام البضائع';
            retBtn.style.cssText = 'position:fixed; bottom:20px; left:24px; z-index:999990; padding:10px 18px; border-radius:14px; font-family:Cairo,Tajawal,sans-serif; font-size:0.95rem; font-weight:900; cursor:pointer; display:inline-flex; align-items:center; gap:8px; background:linear-gradient(135deg,#f59e0b 0%,#d97706 100%); color:#000000; -webkit-text-fill-color:#000000; border:2.5px solid #78350f; box-shadow:0 10px 26px rgba(0,0,0,0.35), inset 0 2px 0 rgba(255,255,255,0.65); transition:transform 0.18s ease;';
            retBtn.onclick = function() {
                if (window.history.length > 1 && document.referrer && document.referrer.indexOf('purchase-receipt.php') !== -1) {
                    window.history.back();
                } else {
                    window.location.href = 'purchase-receipt.php';
                }
            };
            document.body.appendChild(retBtn);
        }
    } catch (_e) {}
});

function syncMaster7ThemeActiveUI() {
    var cur = normalizeMaster7ThemeKey(
        document.documentElement.getAttribute('data-theme') || 
        localStorage.getItem('magaies_active_theme') || 
        'warm_cream'
    );

    var info = MASTER_7_THEMES_INFO[cur] || MASTER_7_THEMES_INFO['warm_cream'];
    var lbl = document.getElementById('m7CurrentThemeLabel');
    if (lbl) lbl.textContent = info.name;

    document.querySelectorAll('.m7-theme-card').forEach(card => {
        var k = card.getAttribute('data-key');
        var tag = card.querySelector('.m7-active-tag');
        if (k === cur) {
            card.classList.add('active-card');
            if (tag) tag.style.display = 'inline-block';
        } else {
            card.classList.remove('active-card');
            if (tag) tag.style.display = 'none';
        }
    });
}

// Global keyboard shortcut: Alt + T opens Themes Modal
window.addEventListener('keydown', function(e) {
    if (e.altKey && (e.key === 't' || e.key === 'T' || e.key === 'ف')) {
        e.preventDefault();
        openMaster7ThemesModal();
    }
});

(function() {
    var __mgBoot = window.__MG_HDR_SYNC_BOOT || {};
    var srvTenantId  = Number(__mgBoot.tenantId || 0);
    var srvSyncSig   = String(__mgBoot.syncSig || '0');
    var srvCustomers = Array.isArray(__mgBoot.customers) ? __mgBoot.customers : [];
    var srvBanks     = Array.isArray(__mgBoot.banks) ? __mgBoot.banks : [];
    var srvReceipts  = Array.isArray(__mgBoot.receipts) ? __mgBoot.receipts : [];

    function mergeArrayIntoLocal(baseKey, serverItems, idField, altIdField) {
        if (!Array.isArray(serverItems) || serverItems.length === 0) return;
        var tId = '';
        try {
            var u = JSON.parse(localStorage.getItem('user') || '{}');
            tId = String(u.tenant_id || localStorage.getItem('currentTenantId') || '').trim();
        } catch(e) {}
        if (!tId || !srvTenantId || tId !== String(srvTenantId)) return;

        var tenantKey = 'tenant_' + tId + '_' + baseKey;
        var localArr = [];
        try {
            localArr = JSON.parse(localStorage.getItem(tenantKey) || '[]');
            if (!Array.isArray(localArr)) localArr = [];
        } catch(e) { localArr = []; }

        var indexMap = {};
        for (var i = 0; i < localArr.length; i++) {
            var item = localArr[i];
            if (!item) continue;
            var k1 = item[idField] ? String(item[idField]) : '';
            var k2 = (altIdField && item[altIdField]) ? String(item[altIdField]) : '';
            if (k1) indexMap[k1] = i;
            if (k2) indexMap[k2] = i;
        }

        var changed = false;
        for (var j = 0; j < serverItems.length; j++) {
            var sItem = serverItems[j];
            if (!sItem) continue;
            var sk1 = sItem[idField] ? String(sItem[idField]) : '';
            var sk2 = (altIdField && sItem[altIdField]) ? String(sItem[altIdField]) : '';
            var existingIdx = (sk1 && indexMap[sk1] !== undefined) ? indexMap[sk1] : ((sk2 && indexMap[sk2] !== undefined) ? indexMap[sk2] : -1);
            if (existingIdx > -1) {
                localArr[existingIdx] = Object.assign({}, localArr[existingIdx], sItem);
                changed = true;
            } else {
                indexMap[sk1 || sk2] = localArr.length;
                localArr.push(sItem);
                changed = true;
            }
        }

        if (changed) {
            var jsonStr = JSON.stringify(localArr);
            try { localStorage.setItem(tenantKey, jsonStr); } catch(e) {}
        }
    }

    var lastSig = '';
    var hasLocalReceipts = false;
    try {
        lastSig = sessionStorage.getItem('erp_hdr_sync_sig') || '';
        hasLocalReceipts = !!localStorage.getItem('erp_receipts_v1');
    } catch(e) {}

    var needsSync = (lastSig !== srvSyncSig) || !hasLocalReceipts || /account-statement\.php/i.test(window.location.pathname);
    if (needsSync) {
        mergeArrayIntoLocal('erp_customers_v1', srvCustomers, 'id', 'name');
        mergeArrayIntoLocal('erp_banks_v1', srvBanks, 'id', 'name');
        mergeArrayIntoLocal('erp_receipts_v1', srvReceipts, 'voucherNo', 'id');
        try { sessionStorage.setItem('erp_hdr_sync_sig', srvSyncSig); } catch(e) {}
    }

    document.addEventListener('DOMContentLoaded', function() {
        var runRebuild = function() {
            if (typeof window.rebuildGLFromAllTables === 'function') {
                try { window.rebuildGLFromAllTables(false); } catch(e) {}
            }
            if (typeof window.buildAccountsList === 'function') {
                try { window.buildAccountsList(); } catch(e) {}
            }
            if (typeof window.extractFilters === 'function') {
                try { window.extractFilters(); } catch(e) {}
            }
        };
        if (!window.__elsajanaC15HeaderInheritanceBound) {
            window.__elsajanaC15HeaderInheritanceBound = true;
            try {
                // 1. حقن القالب الهندسي السيادي الموحد لتنصيف الشاشة بالليزر بعد الشريط الجانبي (الهامش الأيمن === الهامش الأيسر) وتوحيد الخطوط (+2)
                if (!document.getElementById('magaies-sovereign-edge-to-edge-css')) {
                    var sovStyle = document.createElement('style');
                    sovStyle.id = 'magaies-sovereign-edge-to-edge-css';
                    var rootSel = '#pur-proportional-root, #sales-proportional-root, #grn-proportional-root, #scp-proportional-root, #mcp-proportional-root, #pa-proportional-root, #mb-proportional-root, #dmr-proportional-root, #gl-proportional-root, #md-proportional-root, #sl-main-wrapper, #main-content, .dash-main, .pos-wrapper, .sgl-master-container, .report-master-container, .report-container, main.md-content-area, .md-content-area, .main-container, .page-container, .page-wrapper, .dashboard-container, .dashboard-wrapper, .alarm-master-wrapper, .alarm-main, .audit-page-wrap, .audit-container, .backup-container, .barcode-container, .bs-wrap, .br-wrap, .bc-wrap, .ent-wrap, .pkg-shell, .sc-wrap, .gov-wrap, .cashflow-container, .checks-wrapper, .crs-wrap, .dr-wrap, .goods-ai-shell, .money-ai-shell, .guardian-shell, .jobs-wrapper, .jv-master-wrap, .md-container, .next-gen-master-wrapper, .price-variance-wrapper, .profitability-container, .sa-wrap, .seasonal-master-wrapper, .split-layout-wrapper, .steel-master-wrapper, .tools-master-wrapper, .transfer-container, .ub-page-container, .verify-wrap, .view-container, .workspace, .vouchers-container, .hub-container, .analytics-container, .eng-container, .settings-container, .statement-container, .report-wrapper, .content-wrapper, .main-wrapper, body.has-sidebar > main, body.has-sidebar > .container';
                    sovStyle.textContent =
                        ':root { --global-master-scale: 1; --global-master-font-px: 16px; --sb-collapsed: 62px; --sb-expanded: 240px; --magaies-100w-px: 100%; --ophth-unified-w: 100%; --erp-ergo-max-w: 100%; --erp-ergo-wide-w: 100%; --erp-ergo-pad-x: 10px; --erp-ergo-gap: 5px; --erp-ergo-vpad: 2px; --erp-ergo-grid-min-h: auto; }\n' +
                        '#dash-fc1-smart-ai-command-bar, #curtain-drawer, #desktop-sync-shield-btn, #header-mobile-quick-btn, #magaiees-top-mobile-btn, .msg-quartet-shield, .msg-quartet-mobile { display: none !important; }\n' +
                        'html { box-sizing: border-box !important; width: 100% !important; max-width: 100% !important; min-width: 0 !important; margin: 0 !important; padding: 0 !important; overflow-x: clip !important; overflow-y: auto !important; height: auto !important; }\n' +
                        'body { box-sizing: border-box !important; width: auto !important; min-width: 100% !important; max-width: none !important; min-height: 100vh !important; height: auto !important; margin: 0 !important; padding: 0 !important; display: flex !important; flex-direction: column !important; align-items: stretch !important; justify-content: flex-start !important; overflow-x: hidden !important; overflow-y: visible !important; overscroll-behavior-y: auto !important; }\n' +
                        'html.has-sidebar body:not(.no-sidebar), body.has-sidebar:not(.no-sidebar), html.has-sidebar body.sidebar-open:not(.no-sidebar), body.has-sidebar.sidebar-open:not(.no-sidebar) { margin-right: var(--sb-collapsed, 62px) !important; margin-left: 0 !important; padding-inline: 0 !important; width: auto !important; min-width: calc(100% - var(--sb-collapsed, 62px)) !important; max-width: none !important; transition: none !important; }\n' +
                        rootSel + ' { box-sizing: border-box !important; width: 100% !important; min-width: 0 !important; max-width: 100% !important; margin-left: 0 !important; margin-right: 0 !important; margin-inline: 0 !important; left: 0 !important; right: 0 !important; transform-origin: top center !important; }\n' +
                        'html[data-ergo-resolved="desktop_comfort"] #purchase-editor-view, html[data-ergo-resolved="portrait_tall"] #purchase-editor-view { min-height: calc(100dvh - 38px) !important; height: auto !important; }\n' +
                        'html[data-ergo-resolved="desktop_comfort"] #items-grid-wrapper, html[data-ergo-resolved="desktop_comfort"] .table-responsive, html[data-ergo-resolved="desktop_comfort"] .master-pane, html[data-ergo-resolved="desktop_comfort"] #print-container { min-height: var(--erp-ergo-grid-min-h, 58dvh) !important; }\n' +
                        'html[data-ergo-resolved="portrait_tall"] #items-grid-wrapper, html[data-ergo-resolved="portrait_tall"] .table-responsive, html[data-ergo-resolved="portrait_tall"] .master-pane, html[data-ergo-resolved="portrait_tall"] #print-container { min-height: var(--erp-ergo-grid-min-h, 70dvh) !important; }\n' +
                        'html[data-ergo-resolved="desktop_comfort"] tr td, html[data-ergo-resolved="desktop_comfort"] .account-block, html[data-ergo-resolved="desktop_comfort"] .section-block-card { padding-top: calc(6px + var(--erp-ergo-vpad, 0px)); padding-bottom: calc(6px + var(--erp-ergo-vpad, 0px)); }\n' +
                        '#purchase-editor-view, #purchase-hub-view, #new-unified-dashboard-design { width: 100% !important; max-width: 100% !important; margin-inline: auto !important; }\n' +
                        '@media screen and (max-height: 500px) and (orientation: landscape) { body.landscape-clean-100dvh header.premium-header { display: none !important; height: 0 !important; } body.landscape-clean-100dvh .dash-main { min-height: 100dvh !important; padding-top: 2px !important; } }\n';
                    (document.body || document.head).appendChild(sovStyle);
                }

                var MASTER_SCALE_KEY = 'magaies_global_master_scale_v1';
                var c15Key = 'elsajana_global_screen_scale_v15';
                var mdScaleKey = 'magaies_erp_global_proportional_scale_v15';
                var grnScaleKey = 'elsajana_grn_zoom_scale';
                var slFc1Key = 'magaies_sl_fc1_scale_6_8';
                var GLOBAL_FONT_KEY = 'magaies_global_font_px';
                var viewportBc = ('BroadcastChannel' in window) ? new BroadcastChannel('magaies_global_viewport_font_singleton_v1') : null;
                var ALL_SCREEN_ROOTS_SEL = '#pur-proportional-root, #sales-proportional-root, #grn-proportional-root, #scp-proportional-root, #mcp-proportional-root, #pa-proportional-root, #mb-proportional-root, #dmr-proportional-root, #gl-proportional-root, #md-proportional-root, #sl-main-wrapper, #main-content, body > .dash-main, body > .pos-wrapper, body > .sgl-master-container, body > .report-master-container, body > .report-container, body > .hub-container, body > .vouchers-container, body > .main-container, body > .page-container, body > .page-wrapper, body > .dashboard-container, body > .dashboard-wrapper, body > .analytics-container, body > .eng-container, body > .settings-container, body > .settings-layout, body > .alarm-master-wrapper, body > .alarm-main, body > .audit-page-wrap, body > .audit-container, body > .backup-container, body > .barcode-container, body > .bs-wrap, body > .br-wrap, body > .bc-wrap, body > .ent-wrap, body > .pkg-shell, body > .sc-wrap, body > .gov-wrap, body > .md-content-area, body > .cashflow-container, body > .checks-wrapper, body > .crs-wrap, body > .dr-wrap, body > .goods-ai-shell, body > .money-ai-shell, body > .guardian-shell, body > .jobs-wrapper, body > .jv-master-wrap, body > .md-container, body > .next-gen-master-wrapper, body > .price-variance-wrapper, body > .profitability-container, body > .sa-wrap, body > .seasonal-master-wrapper, body > .split-layout-wrapper, body > .steel-master-wrapper, body > .tools-master-wrapper, body > .transfer-container, body > .ub-page-container, body > .verify-wrap, body > .view-container, body > .workspace, body > .statement-container, body > .report-wrapper, body > .content-wrapper, body > .main-wrapper, body > main, body > .container, .dash-main, #purchase-editor-view, .dashboard-container, .dashboard-wrapper, .alarm-master-wrapper, .vouchers-container, .hub-container, .analytics-container, .eng-container, .settings-container, .main-container, .page-container, .br-wrap, .bc-wrap, .ent-wrap, .pkg-shell, .sc-wrap, .gov-wrap, main';

                window.applyGlobalSovereignMasterScale = function(s, skipSave) {
                    var val = parseFloat(s);
                    if (isNaN(val) || val < 0.25 || val > 10.0) return;
                    val = Math.round(val * 100) / 100;
                    document.documentElement.style.setProperty('--global-master-scale', String(val));
                    document.documentElement.style.setProperty('--grn-zoom-scale', String(val));
                    document.documentElement.style.setProperty('--elsajana-global-scale', String(val));
                    document.documentElement.style.setProperty('--md-c1-zoom-scale', String(val));

                    if (!skipSave) {
                        try {
                            localStorage.setItem(MASTER_SCALE_KEY, String(val));
                            localStorage.setItem(c15Key, String(val));
                            localStorage.setItem(mdScaleKey, String(val));
                            localStorage.setItem(grnScaleKey, String(val));
                            localStorage.setItem(slFc1Key, String(val));
                            if (viewportBc) viewportBc.postMessage({ type: 'SCALE_SYNC', scale: val });
                        } catch (e) {}
                    }

                    if (document.body) {
                        if (val > 1.02) document.body.setAttribute('data-zoomed-high', '1');
                        else document.body.removeAttribute('data-zoomed-high');
                    }

                    var mainEl = document.querySelector(ALL_SCREEN_ROOTS_SEL);
                    if (mainEl) {
                        mainEl.style.boxSizing = 'border-box';
                        mainEl.style.setProperty('min-width', '0', 'important');
                        mainEl.style.setProperty('margin-inline', '0', 'important');
                        mainEl.style.setProperty('margin-left', '0', 'important');
                        mainEl.style.setProperty('margin-right', '0', 'important');
                        var supportsZoom = (typeof CSS !== 'undefined' && CSS.supports && CSS.supports('zoom', '0.9'));
                        if (Math.abs(val - 1) < 0.01) {
                            mainEl.style.setProperty('width', '100%', 'important');
                            mainEl.style.setProperty('max-width', '100%', 'important');
                            mainEl.style.transformOrigin = 'top center';
                            mainEl.style.removeProperty('transform');
                            mainEl.style.removeProperty('zoom');
                            mainEl.style.marginBottom = '';
                        } else if (supportsZoom) {
                            // Standard CSS zoom keeps width:100% + max-width:100% strictly flush edge-to-edge (0px empty margins) at every zoom 70%-120%
                            mainEl.style.setProperty('width', '100%', 'important');
                            mainEl.style.setProperty('max-width', '100%', 'important');
                            mainEl.style.transformOrigin = 'top center';
                            mainEl.style.removeProperty('transform');
                            mainEl.style.marginBottom = '';
                            mainEl.style.setProperty('zoom', String(val), 'important');
                        } else {
                            // Non-zoom fallback: compensate width by 100%/val so scaled box still fills 100% with 0px empty margins
                            mainEl.style.removeProperty('zoom');
                            mainEl.style.setProperty('width', (100 / val).toFixed(4) + '%', 'important');
                            mainEl.style.setProperty('max-width', 'none', 'important');
                            mainEl.style.transformOrigin = (document.documentElement.dir === 'ltr') ? 'top left' : 'top right';
                            mainEl.style.setProperty('transform', 'scale(' + val + ')', 'important');
                            var mh = mainEl.offsetHeight || window.innerHeight;
                            mainEl.style.marginBottom = val < 1 ? Math.round((val - 1) * mh) + 'px' : '';
                        }
                    }
                    if (typeof window.renderSettingsErgoStudio === 'function') {
                        try { window.renderSettingsErgoStudio(); } catch (_) {}
                    }
                    if (!skipSave && document.body) {
                        var zb = document.getElementById('magaies-telescopic-zoom-hud');
                        if (!zb) {
                            zb = document.createElement('button');
                            zb.id = 'magaies-telescopic-zoom-hud';
                            zb.type = 'button';
                            zb.title = 'انقر لإعادة مقاس الشاشة الطبيعي (100% = 0)';
                            zb.style.cssText = 'position:fixed;bottom:18px;right:82px;z-index:2147483000;padding:6px 14px;border-radius:999px;background:linear-gradient(135deg,#0f172a,#1e293b);color:#fde047;border:2px solid #38bdf8;font-family:Tajawal,Cairo,sans-serif;font-size:0.86rem;font-weight:900;cursor:pointer;box-shadow:0 8px 24px rgba(0,0,0,0.65);transition:opacity 0.25s;';
                            zb.onclick = function() { window.setMagaiesScreenZoomStep(0); zb.style.display = 'none'; };
                            document.body.appendChild(zb);
                        }
                        zb.textContent = '🖥️ مقاس الشاشة: ' + Math.round(val * 100) + '% ↺';
                        zb.style.display = Math.abs(val - 1) < 0.01 ? 'none' : 'inline-flex';
                    }
                };

                window.setMagaiesScreenZoomStep = function(stepInt, skipToast) {
                    var st = Math.max(-15, Math.min(10, parseInt(stepInt, 10) || 0));
                    try { localStorage.setItem('magaies_screen_zoom_step_v1', String(st)); } catch (_) {}
                    var scaleVal = Math.round((1 + (st * 0.02)) * 1000) / 1000;
                    window.applyGlobalSovereignMasterScale(scaleVal, false);
                    var badge = document.getElementById('cfg-screen-step-badge');
                    var rng = document.getElementById('cfg-screen-step-range');
                    if (rng && String(rng.value) !== String(st)) rng.value = String(st);
                    if (badge) badge.textContent = (st > 0 ? ('+' + st + ' تكبير') : (st < 0 ? (st + ' تصغير') : '0 (الوضع الطبيعي 100%)')) + ' — ' + Math.round(scaleVal * 100) + '%';
                    if (window.MagaieesDisplaySync && typeof window.MagaieesDisplaySync.scheduleCloudSave === 'function') {
                        window.MagaieesDisplaySync.scheduleCloudSave(!skipToast);
                    }
                    if (!skipToast && typeof window.showToast === 'function') window.showToast('🖥️ تم ضبط وحفظ مقاس الشاشة: ' + (st > 0 ? '+' + st : st) + ' (' + Math.round(scaleVal * 100) + '%)', 'success', 1800);
                };

                if (viewportBc) {
                    viewportBc.onmessage = function(ev) {
                        if (ev && ev.data && ev.data.type === 'SCALE_SYNC' && typeof ev.data.scale === 'number') {
                            window.applyGlobalSovereignMasterScale(ev.data.scale, true);
                        }
                    };
                }

                try {
                    if (!localStorage.getItem('magaies_ophthalmic_gold_v31_clean')) {
                        [MASTER_SCALE_KEY, c15Key, mdScaleKey, grnScaleKey, slFc1Key, GLOBAL_FONT_KEY, 'magaies_dim_global', 'magaies_telescopic_zoom_scale'].forEach(function(k) { localStorage.removeItem(k); });
                        Object.keys(localStorage).forEach(function(k) { if (k.indexOf('magaies_dim_page_') === 0 || /(_zoom_scale|_prop_zoom|_screen_scale|erp_zoom)/i.test(k)) localStorage.removeItem(k); });
                        localStorage.setItem('magaies_ophthalmic_gold_v31_clean', '1');
                        document.documentElement.style.zoom = '';
                        if (document.body) { document.body.style.zoom = ''; document.body.style.transform = ''; }
                        if ('caches' in window) caches.keys().then(function(ks) { ks.forEach(function(n) { caches.delete(n); }); });
                        if ('serviceWorker' in navigator) navigator.serviceWorker.getRegistrations().then(function(rs) { rs.forEach(function(r) { r.update(); }); });
                    }
                } catch (_) {}
                var savedZoomStep = 0;
                try { savedZoomStep = Math.max(-15, Math.min(10, parseInt(localStorage.getItem('magaies_screen_zoom_step_v1') || '0', 10) || 0)); } catch (_) {}
                window.applyGlobalSovereignMasterScale(Math.round((1 + (savedZoomStep * 0.02)) * 1000) / 1000, true);

                // Live Zoom Percentage HUD Indicator on Ctrl + Mouse Wheel / Ctrl + +/-/0 across all screens
                (function initLiveZoomHudBadge() {
                    if (window.__magaiesLiveZoomHudBound) return;
                    window.__magaiesLiveZoomHudBound = true;
                    var hudTimer = null, baseDpr = window.devicePixelRatio || 1;
                    try { var sDpr = parseFloat(sessionStorage.getItem('magaies_base_dpr') || '0'); if (sDpr > 0) baseDpr = sDpr; else sessionStorage.setItem('magaies_base_dpr', String(baseDpr)); } catch (_) {}
                    function calcZoomPct() {
                        var z = 100;
                        try {
                            if (window.outerWidth && window.innerWidth && window.innerWidth > 100) {
                                var r = Math.round((window.outerWidth / window.innerWidth) * 100);
                                if (r >= 25 && r <= 500) z = r;
                            } else if (window.devicePixelRatio && baseDpr > 0) {
                                z = Math.round((window.devicePixelRatio / baseDpr) * 100);
                            }
                        } catch (_) {}
                        return z;
                    }
                    function showZoomHud(pct) {
                        var el = document.getElementById('magaies-live-zoom-hud');
                        if (!el) {
                            el = document.createElement('div');
                            el.id = 'magaies-live-zoom-hud';
                            el.style.cssText = 'position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:2147483647;background:rgba(15,23,42,0.94);color:#fde047;border:2px solid #38bdf8;border-radius:999px;padding:7px 20px;font-family:Cairo,Tajawal,sans-serif;font-size:1.05rem;font-weight:900;box-shadow:0 12px 32px rgba(0,0,0,0.65);pointer-events:none;transition:opacity 0.22s ease;direction:rtl;display:flex;align-items:center;gap:8px;';
                            (document.body || document.documentElement).appendChild(el);
                        }
                        el.innerHTML = '<span>🔍</span><span>نسبة التكبير:</span><strong style="color:#ffffff;font-family:Inter,monospace;direction:ltr;">' + pct + '%</strong>';
                        el.style.opacity = '1';
                        clearTimeout(hudTimer);
                        hudTimer = setTimeout(function() { if (el) el.style.opacity = '0'; }, 1500);
                    }
                    var lastShownPct = calcZoomPct();
                    window.addEventListener('wheel', function(e) {
                        if (e.ctrlKey) {
                            setTimeout(function() { var p = calcZoomPct(); lastShownPct = p; showZoomHud(p); }, 45);
                            return;
                        }
                        var ae = document.activeElement;
                        if (ae && ae.tagName === 'INPUT' && ae.type === 'number') {
                            try { ae.blur(); } catch (_) {}
                        }
                    }, { passive: true });
                    window.addEventListener('keydown', function(e) {
                        if (e.ctrlKey && (e.key === '+' || e.key === '=' || e.key === '-' || e.key === '_' || e.key === '0')) {
                            setTimeout(function() { var p = calcZoomPct(); lastShownPct = p; showZoomHud(p); }, 55);
                        }
                    }, { passive: true });
                    window.addEventListener('resize', function() {
                        var p = calcZoomPct();
                        if (Math.abs(p - lastShownPct) >= 2) { lastShownPct = p; showZoomHud(p); }
                    }, { passive: true });
                })();

                if (!window.ElsajanaUniversalUI2027 && !document.querySelector('script[src*="elsajana-universal-ui-2027.js"]')) {
                    var _ergoScr = document.createElement('script');
                    _ergoScr.defer = true;
                    _ergoScr.src = (__mgBoot.universalUiSrc || 'js/elsajana-universal-ui-2027.js?v=2027');
                    (document.head || document.documentElement).appendChild(_ergoScr);
                }
            } catch (e) {}
        }
        if (/account-statement\.php/i.test(window.location.pathname)) {
            runRebuild();
        } else if (needsSync && /general-ledger|preview-ledger|mainbalances-report/i.test(window.location.pathname)) {
            if (typeof window.requestIdleCallback === 'function') {
                window.requestIdleCallback(runRebuild, { timeout: 600 });
            } else {
                setTimeout(runRebuild, 120);
            }
        }
                if (!window.__magaiesUniversalPermGuard) {
            window.__magaiesUniversalPermGuard = true;
            try {
                var _curPg = (window.location.pathname.split('/').pop() || '').trim();
                if (_curPg && _curPg !== 'login.php' && _curPg !== 'index.php' && _curPg !== 'magaiees_unified_dashboard.php' && window.MagaieesPermissions && typeof window.MagaieesPermissions.getCurrentUser === 'function') {
                    var _uPerm = window.MagaieesPermissions.getCurrentUser();
                    if (_uPerm && typeof window.MagaieesPermissions.canUserAccessScreen === 'function' && !window.MagaieesPermissions.canUserAccessScreen(_curPg, _uPerm)) {
                        alert('⛔ عفواً، ليس لديك صلاحية معتمدة للدخول إلى هذه الشاشة أو التقرير (' + _curPg + ').');
                        window.location.replace('magaiees_unified_dashboard.php');
                        return;
                    }
                    if (_uPerm && typeof window.MagaieesPermissions.enforceScreenSecurity === 'function') {
                        window.MagaieesPermissions.enforceScreenSecurity(_uPerm);
                    }
                }
            } catch (_ep) {}
        }
        // Global Magaiees Bourse Ticker across all screens — Instant Open/Close (فتح ⇄ قفل) + 3 Independent Layers + Ads
        window.renderGlobalScreensBrokerBar = function(forceRefresh) {
            var existing = document.getElementById('global-screens-broker-ticker');
            if (existing) existing.remove();
            var oldReopen = document.getElementById('global-screens-broker-reopen');
            if (oldReopen) oldReopen.remove();
            if (document.getElementById('market-broker-ticker-wrap')) return;
            var mountReopenBtn = function() {
                if (document.getElementById('global-screens-broker-reopen')) return;
                var rb = document.createElement('button');
                rb.id = 'global-screens-broker-reopen';
                rb.type = 'button';
                rb.title = 'إعادة فتح شريط بورصة السيطرة';
                rb.style.cssText = 'position:fixed;bottom:10px;left:14px;z-index:9991;padding:6px 13px;border-radius:999px;background:linear-gradient(135deg,#0c4a6e,#0284c7);border:1.8px solid #fde047;color:#fde047;font-weight:900;font-size:12px;cursor:pointer;box-shadow:0 4px 16px rgba(0,0,0,0.45);display:inline-flex;align-items:center;gap:6px;';
                rb.innerHTML = '🏛️ فتح البورصة';
                rb.onclick = function() { window.toggleMagaieesBourseGlobal(true); };
                document.body.appendChild(rb);
            };
            if (localStorage.getItem('magaiees_hide_broker_ticker') === '1') { mountReopenBtn(); return; }
            var renderItems = function(res) {
                var forceOpen = localStorage.getItem('magaiees_bourse_force_open') === '1';
                var bMode = forceOpen ? 'both' : ((res && res.bourse_mode) || localStorage.getItem('magaiees_bourse_display_mode') || 'both');
                var showLoc = forceOpen ? true : ((res && typeof res.show_local_bourse === 'boolean') ? res.show_local_bourse : (bMode === 'both' || bMode === 'external'));
                var showInt = forceOpen ? true : ((res && typeof res.show_internal_bourse === 'boolean') ? res.show_internal_bourse : (bMode === 'both' || bMode === 'internal'));
                var showGlb = forceOpen ? true : ((res && typeof res.show_global_bourse === 'boolean') ? res.show_global_bourse : (bMode !== 'off'));
                if (bMode === 'off' || (!showLoc && !showInt && !showGlb)) {
                    localStorage.setItem('magaiees_hide_broker_ticker', '1');
                    mountReopenBtn();
                    return;
                }
                var intClr = (res && res.internal_color) || localStorage.getItem('magaiees_bourse_internal_color') || '#38bdf8';
                var extArr = showLoc && res && Array.isArray(res.items) ? res.items : [];
                var intArr = showInt && res && Array.isArray(res.internal_items) ? res.internal_items : [];
                var glbArr = showGlb && res && Array.isArray(res.global_benchmarks) ? res.global_benchmarks : [];
                var adsArr = res && Array.isArray(res.sponsored_ads) ? res.sponsored_ads.map(function(a){ return Object.assign({ scope: 'ad', type: 'ad' }, a); }) : [];
                var combined = adsArr.slice();
                var maxL = Math.max(extArr.length, intArr.length, glbArr.length);
                for (var ci = 0; ci < maxL; ci++) {
                    if (intArr[ci]) combined.push(Object.assign({ scope: 'internal' }, intArr[ci]));
                    if (glbArr[ci]) combined.push(Object.assign({ scope: 'global', type: 'global' }, glbArr[ci]));
                    if (extArr[ci]) combined.push(extArr[ci]);
                }
                var listArr = combined.length ? combined : [{ type: showInt && !showLoc ? 'internal' : 'offer', scope: showInt && !showLoc ? 'internal' : 'external', text: showInt && !showLoc ? 'البورصة الداخلية جاهزة — أرسل تنويهات وتعليمات المنشأة من واتساب الداخلية أو لوحة التحكم' : 'أرسل عرضك أو طلبك عبر واتساب البورصة لينشر هنا تلقائياً', ts: Math.floor(Date.now() / 1000) }];
                var dock = localStorage.getItem('magaiees_broker_dock_mode') === 'bottom' ? 'bottom' : 'top';
                var bar = document.createElement('div');
                bar.id = 'global-screens-broker-ticker';
                bar.style.cssText = dock === 'bottom'
                    ? 'position:fixed;bottom:2px;left:10px;right:calc(var(--sb-collapsed, 62px) + 10px);z-index:9990;box-sizing:border-box;background:linear-gradient(135deg,#0f2140 0%,#162f59 50%,#0e1e3a 100%);border:1px solid rgba(245,208,97,0.45);border-radius:5px;padding:1px 8px;display:flex;align-items:center;justify-content:space-between;gap:5px;direction:rtl;color:#f8fafc;font-family:\'Readex Pro\',\'IBM Plex Sans Arabic\',sans-serif;font-size:12.5px;font-weight:700;letter-spacing:0;word-spacing:0.24em;font-variant-numeric:tabular-nums;-webkit-font-smoothing:antialiased;line-height:1.05;box-shadow:0 2px 8px rgba(0,0,0,0.45);overflow:hidden;'
                    : 'margin:1px 76px 1px 14px;width:auto;max-width:calc(100% - 90px);box-sizing:border-box;background:linear-gradient(135deg,#0f2140 0%,#162f59 50%,#0e1e3a 100%);border:1px solid rgba(245,208,97,0.45);border-radius:5px;padding:1px 8px;display:flex;align-items:center;justify-content:space-between;gap:5px;direction:rtl;color:#f8fafc;font-family:\'Readex Pro\',\'IBM Plex Sans Arabic\',sans-serif;font-size:12.5px;font-weight:700;letter-spacing:0;word-spacing:0.24em;font-variant-numeric:tabular-nums;-webkit-font-smoothing:antialiased;line-height:1.05;box-shadow:0 2px 8px rgba(0,0,0,0.35);overflow:hidden;';
                var sliceArr = listArr.slice(0, 14);
                if (sliceArr.length % 2 !== 0 && sliceArr.length > 0) sliceArr = sliceArr.concat(sliceArr);
                var txt = sliceArr.map(function(it, idx){
                    var isAd = (it.scope === 'ad' || it.type === 'ad');
                    var isInt = !isAd && (it.scope === 'internal' || it.type === 'internal');
                    var isGlb = !isAd && (it.scope === 'global' || it.type === 'global');
                    var clr = (idx % 2 === 0) ? '#f5d061' : '#cfefff';
                    var ageM = (!isGlb && !isAd && it.ts && Number(it.ts) > 1000000000) ? Math.max(0, (Date.now() - Number(it.ts) * 1000) / 60000) : 999;
                    var nBadgeStyle = ageM <= 90
                        ? 'background:#b91c1c!important;border:1px solid rgba(255,255,255,0.5)!important;'
                        : (ageM <= 180 ? 'background:#c2410c!important;border:1px solid rgba(255,255,255,0.5)!important;' : 'background:#15803d!important;border:1px solid rgba(255,255,255,0.5)!important;');
                    var nBadge = ageM <= 270 ? '<span style="' + nBadgeStyle + 'color:#fff!important;-webkit-text-fill-color:#fff!important;padding:0 6px;border-radius:999px;font-size:11px;font-weight:900;line-height:1.05;margin-left:5px;display:inline-flex;align-items:center;">جديد</span>' : '';
                    var lbl = isAd
                        ? (it.kind === 'news' ? '📺 خبر: ' : '📢 إعلان: ')
                        : (isInt ? '🏢 داخلي: ' : (isGlb ? '🌍 عالمي: ' : (it.type === 'order' ? '🟠 طلب: ' : '🟢 عرض: ')));
                    var safeTxt = String(it.text || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                    return '<span style="color:' + clr + '!important;-webkit-text-fill-color:' + clr + '!important;">' + nBadge + lbl + safeTxt + '</span>';
                }).join(' <span style="color:rgba(255,255,255,0.45);">❖</span> ');
                if (!document.getElementById('mkt-global-marquee-kf')) {
                    var stKf = document.createElement('style'); stKf.id = 'mkt-global-marquee-kf';
                    stKf.textContent = '@keyframes mktGlobalMarquee{0%{transform:translate3d(0,0,0)}100%{transform:translate3d(50%,0,0)}}#global-screens-broker-ticker-track{display:inline-flex!important;width:max-content!important;gap:22px!important;white-space:nowrap!important;animation:mktGlobalMarquee var(--mkt-dur, 120s) linear infinite!important;}#global-screens-broker-ticker:hover #global-screens-broker-ticker-track,#global-screens-broker-ticker.is-paused #global-screens-broker-ticker-track{animation-play-state:paused!important;}';
                    document.head.appendChild(stKf);
                }
                window.applyGlobalBrokerTickerSpeed = function(pxPerSec) {
                    var spd = Number(pxPerSec || localStorage.getItem('magaiees_broker_speed_px') || 48);
                    if (!isFinite(spd) || spd < 15) spd = 15;
                    if (spd > 180) spd = 180;
                    localStorage.setItem('magaiees_broker_speed_px', String(Math.round(spd)));
                    var tr = document.getElementById('global-screens-broker-ticker-track');
                    if (tr) {
                        var halfW = Math.max(800, Math.round((tr.scrollWidth || 3000) / 2));
                        var dur = Math.max(20, Math.round(halfW / spd));
                        tr.style.setProperty('--mkt-dur', dur + 's');
                    }
                    var lblSpd = document.getElementById('global-broker-spd-lbl');
                    if (lblSpd) lblSpd.textContent = Math.round(spd);
                };
                var curSpd = Math.round(Number(localStorage.getItem('magaiees_broker_speed_px') || 48));
                bar.innerHTML = '<a href="bourse-control.php" style="color:#fde047;flex-shrink:0;text-decoration:none;" title="فتح لوحة تحكم ودستور البورصة">🏛️ بورصة السيطرة:</a><div style="overflow:hidden;white-space:nowrap;flex:1;direction:rtl;"><div id="global-screens-broker-ticker-track"><span>' + txt + '</span><span style="color:#fb923c;">❖</span><span>' + txt + '</span></div></div>'
                    + '<div style="display:flex;gap:3px;flex-shrink:0;align-items:center;">'
                    + '<button type="button" onclick="window.applyGlobalBrokerTickerSpeed(Math.max(18,(Number(localStorage.getItem(\'magaiees_broker_speed_px\')||48)-12)))" style="padding:1px 6px;border-radius:5px;background:#0f172a;color:#34d399;border:1px solid #10b981;font-size:10.5px;font-weight:900;cursor:pointer;" title="تبطيء سرعة الشريط">🐢−</button>'
                    + '<span id="global-broker-spd-lbl" style="font-size:10px;color:#cbd5e1;min-width:20px;text-align:center;" title="السرعة (بكسل/ثانية)">' + curSpd + '</span>'
                    + '<button type="button" onclick="window.applyGlobalBrokerTickerSpeed(Math.min(160,(Number(localStorage.getItem(\'magaiees_broker_speed_px\')||48)+12)))" style="padding:1px 6px;border-radius:5px;background:#0f172a;color:#38bdf8;border:1px solid #0284c7;font-size:10.5px;font-weight:900;cursor:pointer;" title="تسريع الشريط">🐇+</button>'
                    + '<button type="button" onclick="var b=document.getElementById(\'global-screens-broker-ticker\');if(b){b.classList.toggle(\'is-paused\');this.textContent=b.classList.contains(\'is-paused\')?\'▶️\':\'⏸️\';}" style="padding:1px 5px;border-radius:5px;background:#1e293b;color:#fde047;border:1px solid #64748b;font-size:10.5px;font-weight:900;cursor:pointer;" title="إيقاف مؤقت / تشغيل">⏸️</button>'
                    + '<a href="bourse-control.php" style="padding:1px 6px;border-radius:5px;background:#0369a1;color:#fff;border:1px solid #38bdf8;font-size:10.5px;font-weight:900;text-decoration:none;" title="إعدادات البورصة العامة والداخلية والدستور">⚙️ تحكم</a>'
                    + '<button type="button" onclick="var d=localStorage.getItem(\'magaiees_broker_dock_mode\')===\'bottom\'?\'top\':\'bottom\';localStorage.setItem(\'magaiees_broker_dock_mode\',d);window.renderGlobalScreensBrokerBar(false);" style="padding:1px 6px;border-radius:5px;background:#1e293b;color:#fde047;border:1px solid #f59e0b;font-size:10.5px;font-weight:900;cursor:pointer;" title="تبديل الموقع أعلى/أسفل">📍</button>'
                    + '<button type="button" onclick="window.toggleMagaieesBourseGlobal(false);" style="padding:1px 6px;border-radius:5px;background:#881337;color:#fecdd3;border:1px solid #f43f5e;font-size:10.5px;font-weight:900;cursor:pointer;" title="إغلاق مؤقت لشريط البورصة">🙈</button>'
                    + '</div>';
                var hdr = document.querySelector('.unified-header');
                if (dock === 'top' && hdr && hdr.parentNode) hdr.parentNode.insertBefore(bar, hdr.nextSibling);
                else document.body.appendChild(bar);
                requestAnimationFrame(function(){ window.applyGlobalBrokerTickerSpeed(curSpd); });
            };
            try {
                var cRaw = !forceRefresh && sessionStorage.getItem('magaies_broker_ticker_cache_v1');
                if (cRaw) {
                    var cObj = JSON.parse(cRaw);
                    if (cObj && cObj.ts && (Date.now() - cObj.ts) < 60000 && cObj.res) { renderItems(cObj.res); return; }
                }
            } catch(_) {}
            var __runBrokerFetch = function() {
                fetch('api/market_broker_ticker.php?action=list&_t=' + Date.now(), { cache: 'no-store', priority: 'low' }).then(function(r){ return r.json(); }).then(function(res){
                    try { sessionStorage.setItem('magaies_broker_ticker_cache_v1', JSON.stringify({ ts: Date.now(), res: res })); } catch(_) {}
                    renderItems(res);
                }).catch(function(){});
            };
            if (forceRefresh) { __runBrokerFetch(); }
            else if (typeof window.requestIdleCallback === 'function') { window.requestIdleCallback(__runBrokerFetch, { timeout: 1400 }); }
            else { setTimeout(__runBrokerFetch, 850); }
        };
        window.toggleMagaieesBourseGlobal = function(forceOpen) {
            if (typeof forceOpen !== 'boolean' && typeof window.openMagaieesBourseQuickMenu === 'function') { window.openMagaieesBourseQuickMenu(); return true; }
            var dashWrap = document.getElementById('market-broker-ticker-wrap');
            if (dashWrap) { if (typeof window.setMagaieesBourseStripChoice === 'function') window.setMagaieesBourseStripChoice(forceOpen ? 'both' : 'none'); return !!forceOpen; }
            var gBar = document.getElementById('global-screens-broker-ticker');
            var shouldOpen = (typeof forceOpen === 'boolean') ? forceOpen : !gBar;
            sessionStorage.removeItem('magaies_broker_ticker_cache_v1');
            if (!shouldOpen) {
                localStorage.setItem('magaiees_hide_broker_ticker', '1');
                if (gBar) gBar.remove();
                window.renderGlobalScreensBrokerBar(false);
            } else {
                localStorage.setItem('magaiees_hide_broker_ticker', '0');
                localStorage.setItem('magaiees_broker_all_screens', '1');
                if (localStorage.getItem('magaiees_bourse_display_mode') === 'off') {
                    localStorage.setItem('magaiees_bourse_display_mode', 'both');
                    fetch('api/market_broker_ticker.php?action=save_internal_cfg', {
                        method: 'POST', headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ display_mode: 'both', show_global_bourse: true, show_local_bourse: true, show_internal_bourse: true })
                    }).finally(function(){ window.renderGlobalScreensBrokerBar(true); });
                } else {
                    window.renderGlobalScreensBrokerBar(true);
                }
            }
        };
        if (!document.getElementById('market-broker-ticker-wrap') && localStorage.getItem('magaiees_broker_all_screens') !== '0') {
            window.renderGlobalScreensBrokerBar();
        }
    });
})();
        // Legacy SW full-cache wipe removed to keep instant offline/desktop cache warm
        (function(){
            const resyncAllMainScreens = () => {
                try {
                    if (typeof window.applyGridSettings === 'function') window.applyGridSettings();
                    if (typeof window.autoFitGridCells === 'function') window.autoFitGridCells();
                    if (typeof window.recalcAll === 'function') window.recalcAll();
                    if (typeof window.formatGrandTotalsDualSdgUsd === 'function') window.formatGrandTotalsDualSdgUsd();
                    if (typeof window.alignGrandTotalUnderTotalColumn === 'function') window.alignGrandTotalUnderTotalColumn();
                    if (typeof window.syncTotalsVisibility === 'function') window.syncTotalsVisibility();
                } catch(_) {}
            };
            window.addEventListener('pageshow', (e) => {
                if (e && e.persisted) {
                    if (typeof window.loadData === 'function') { try { window.loadData(); } catch(_) {} }
                    if (typeof window.refreshBalances === 'function') { try { window.refreshBalances(); } catch(_) {} }
                }
                setTimeout(resyncAllMainScreens, 50);
            });
            window.addEventListener('load', () => setTimeout(resyncAllMainScreens, 100));
        })();

// ═══════════════════════════════════════════════════════════════════════════
// ⚡ ZERO-LAG SCREEN NAVIGATION ACCELERATOR (Hover/Touch Prefetch + Progress Bar)
// ═══════════════════════════════════════════════════════════════════════════
(function initMagaiesTurboNavigation() {
    if (window.__MAGAIES_TURBO_NAV_INIT) return;
    window.__MAGAIES_TURBO_NAV_INIT = true;

    var prefetchedAt = Object.create(null);
    var inFlight = 0;
    var hoverTimer = null;
    var PREFETCH_TTL_MS = 20000;
    var BLOCKED_RE = /(?:login\.php|logout|saas-admin\.php|deploy_webhook|auto_ssl|api\/|api_index|delete=|remove=|wipe=|reset=|action=(?:delete|save|post|export|print))/i;

    function isSaveDataOr2G() {
        try {
            var c = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
            if (!c) return false;
            return !!(c.saveData || /(?:^|slow-)2g/i.test(String(c.effectiveType || '')));
        } catch (_) { return false; }
    }

    function resolveEligibleUrl(el) {
        if (!el) return null;
        var a = el.closest ? el.closest('a[href], [data-href]') : null;
        if (!a) return null;
        if (a.target === '_blank' || a.hasAttribute('download')) return null;
        var rawHref = a.getAttribute('href') || a.getAttribute('data-href') || '';
        if (!rawHref || rawHref === '#' || rawHref.indexOf('javascript:') === 0 || rawHref.indexOf('mailto:') === 0 || rawHref.indexOf('tel:') === 0) return null;
        if (BLOCKED_RE.test(rawHref)) return null;
        try {
            var u = new URL(rawHref, window.location.href);
            if (u.origin !== window.location.origin) return null;
            if (!/\.php$/i.test(u.pathname)) return null;
            if (u.pathname === window.location.pathname && u.search === window.location.search) return null;
            if (BLOCKED_RE.test(u.pathname + u.search)) return null;
            return u.href;
        } catch (_) { return null; }
    }

    function warmPrefetchUrl(href) {
        if (!href || isSaveDataOr2G()) return;
        if (navigator.onLine === false) return;
        var now = Date.now();
        if (prefetchedAt[href] && (now - prefetchedAt[href]) < PREFETCH_TTL_MS) return;
        if (inFlight >= 2) return;
        prefetchedAt[href] = now;
        inFlight++;
        try {
            fetch(href, {
                method: 'GET',
                credentials: 'same-origin',
                priority: 'low',
                headers: { 'X-Magaies-Prefetch': '1', 'Accept': 'text/html' }
            }).catch(function(){ delete prefetchedAt[href]; }).finally(function(){ inFlight = Math.max(0, inFlight - 1); });
        } catch (_) {
            inFlight = Math.max(0, inFlight - 1);
        }
    }

    function showNavProgressBar() {
        try {
            var bar = document.getElementById('mg-nav-progress-bar');
            if (!bar && document.body) {
                bar = document.createElement('div');
                bar.id = 'mg-nav-progress-bar';
                document.body.appendChild(bar);
            }
            if (bar) {
                bar.classList.remove('is-done');
                void bar.offsetWidth;
                bar.classList.add('is-active');
                clearTimeout(bar._t);
                bar._t = setTimeout(function() { bar.classList.remove('is-active'); }, 9000);
            }
        } catch (_) {}
    }

    // Hover debounce (55ms) warms the screen in SW cache while pointer moves to click
    document.addEventListener('pointerenter', function(e) {
        var href = resolveEligibleUrl(e.target);
        if (!href) return;
        clearTimeout(hoverTimer);
        hoverTimer = setTimeout(function() { warmPrefetchUrl(href); }, 55);
    }, true);

    document.addEventListener('pointerleave', function(e) {
        if (hoverTimer && e.target && e.target.closest && e.target.closest('a[href], [data-href]')) {
            clearTimeout(hoverTimer);
            hoverTimer = null;
        }
    }, true);

    // Pointerdown / Touchstart starts warming ~100ms BEFORE click completes
    document.addEventListener('pointerdown', function(e) {
        if (e.button && e.button !== 0) return;
        var href = resolveEligibleUrl(e.target);
        if (href) warmPrefetchUrl(href);
    }, { capture: true, passive: true });

    // Instant tactile top progress bar on actual navigation click
    document.addEventListener('click', function(e) {
        if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || (e.button && e.button !== 0)) return;
        var href = resolveEligibleUrl(e.target);
        if (href) showNavProgressBar();
    }, false);

    window.addEventListener('pageshow', function() {
        var bar = document.getElementById('mg-nav-progress-bar');
        if (bar) { bar.classList.remove('is-active'); bar.classList.add('is-done'); }
    });

    window.__magaiesClearPrefetchCache = function() {
        prefetchedAt = Object.create(null);
        try { if ('caches' in window) caches.delete('saytara-prefetch-warm-v1'); } catch (_) {}
    };
})();
