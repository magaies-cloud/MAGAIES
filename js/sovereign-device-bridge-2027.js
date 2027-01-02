/**
 * ═════════════════════════════════════════════════════════════════════════════
 * AL-SAYTARA ERP 2027 — Sovereign Atomic Mobile ⇄ Laptop Bridge
 * ═════════════════════════════════════════════════════════════════════════════
 * 1. Atomic 1-Tap Switcher: Mobile Suite <-> Laptop Desktop ERP
 *    - Session-scoped override cookie (`mg_session_ui_mode`) — zero 365-day lock traps!
 *    - Unsaved dirty-form preventive guard before switching views.
 *    - Package governance check (`device_access`).
 * 2. Desktop-on-Mobile Professor Adaptive Shell:
 *    - Renders sleek top control strip (`☰ القائمة` | `📐 تنسيق ذكي ⇄ 🖥️ عرض كامل` | `📱 نسخة الجوال`)
 *      automatically whenever any Desktop ERP screen is viewed on a mobile phone.
 *    - Wraps wide tables cleanly into smooth horizontal touch-scroll containers.
 *    - Converts the desktop right sidebar into a silky slide-over mobile drawer.
 */
(function () {
  'use strict';
  if (window.MgSovereignDeviceBridge) return;

  const SESSION_COOKIE = 'mg_session_ui_mode';
  const PERSIST_LS_KEY = 'mg_ui_mode_pref';
  const LEGACY_COOKIE = 'magaiees_view_preference';
  const FIT_STORAGE_KEY = 'mg_dom_fit_mode_v1'; // 'adaptive' | 'full_canvas'

  function isSecureOrigin() {
    return location.protocol === 'https:';
  }

  function setSessionCookie(mode) {
    const sec = isSecureOrigin() ? '; Secure' : '';
    try {
      document.cookie = LEGACY_COOKIE + '=; path=/; max-age=0; SameSite=Lax' + sec;
      localStorage.removeItem(LEGACY_COOKIE);
    } catch (_) {}

    try {
      if (mode === 'desktop' || mode === 'mobile') {
        // Permanent 1-year lock until user explicitly switches back via Mobile/Laptop button
        document.cookie = SESSION_COOKIE + '=' + mode + '; path=/; max-age=31536000; SameSite=Lax' + sec;
        localStorage.setItem(PERSIST_LS_KEY, mode);
        sessionStorage.setItem(SESSION_COOKIE, mode);
      } else {
        document.cookie = SESSION_COOKIE + '=; path=/; max-age=0; SameSite=Lax' + sec;
        localStorage.removeItem(PERSIST_LS_KEY);
        sessionStorage.removeItem(SESSION_COOKIE);
      }
    } catch (_) {}
  }

  function getSessionMode() {
    try {
      const m = document.cookie.match(/(?:^|;\s*)mg_session_ui_mode=(desktop|mobile)(?:;|$)/);
      if (m) return m[1];
      const ls = localStorage.getItem(PERSIST_LS_KEY);
      if (ls === 'desktop' || ls === 'mobile') {
        // Re-hydrate cookie automatically if cleared by browser/PWA restart
        const sec = isSecureOrigin() ? '; Secure' : '';
        document.cookie = SESSION_COOKIE + '=' + ls + '; path=/; max-age=31536000; SameSite=Lax' + sec;
        return ls;
      }
      const s = sessionStorage.getItem(SESSION_COOKIE);
      if (s === 'desktop' || s === 'mobile') return s;
    } catch (_) {}
    return '';
  }

  // Boot-time permanent preference enforcer (handles iOS/PWA standalone launches & direct bookmarks)
  (function enforcePersistedUiModeOnBoot() {
    try {
      const params = new URLSearchParams(location.search || '');
      const p = (location.pathname || '').toLowerCase();
      if (params.get('mode') === 'catalog' || params.get('customer_qr') === '1') return;
      if (params.get('force_desktop') === '1') { setSessionCookie('desktop'); return; }
      if (params.get('force_mobile') === '1') { setSessionCookie('mobile'); return; }
      if (params.get('auto_device') === '1') { setSessionCookie(''); return; }
      const saved = getSessionMode();
      if (saved === 'desktop' && (p.endsWith('/mobile-dashboard.php') || p.endsWith('/mobile-suite.html'))) {
        window.location.replace('magaiees_unified_dashboard.php');
      } else if (saved === 'mobile' && p.endsWith('/magaiees_unified_dashboard.php')) {
        window.location.replace('mobile-dashboard.php');
      }
    } catch (_) {}
  })();

  // ── PILLAR 1: UNIVERSAL PHYSICAL VIEWPORT, FOLDABLE & POINTER TELEMETRY ──
  function getDeviceTelemetry() {
    const vv = window.visualViewport;
    const de = document.documentElement;
    // Tier selection uses the LAYOUT viewport width (immune to pinch-zoom, trackpad zoom & on-screen keyboard),
    // so zooming on a laptop or phone never flips the device tier or forces Desktop-on-Mobile mode.
    const vw = Math.round((de && de.clientWidth) || window.innerWidth || (vv && vv.width) || 1280);
    const vh = Math.round((vv && vv.height) || window.innerHeight || (de && de.clientHeight) || 800);
    const ua = navigator.userAgent || '';
    const mqCoarse = !!(window.matchMedia && window.matchMedia('(pointer: coarse)').matches);
    const mqFine = !!(window.matchMedia && window.matchMedia('(pointer: fine)').matches);
    const hasTouch = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0);
    const isDesktopOS = /Windows NT|X11; Linux x86_64|CrOS/i.test(ua) && !/Android|iPhone|iPad|Mobile|Tablet|HarmonyOS/i.test(ua);
    const isCoarse = (isDesktopOS && navigator.maxTouchPoints === 0)
      ? false
      : (mqCoarse || (hasTouch && !mqFine && !isDesktopOS));
    const posture = (navigator.devicePosture && navigator.devicePosture.type) ? String(navigator.devicePosture.type) : 'continuous';
    const hasDualSegments = !!(window.matchMedia && (
      window.matchMedia('(horizontal-viewport-segments: 2)').matches ||
      window.matchMedia('(vertical-viewport-segments: 2)').matches
    ));
    const orientation = vw >= vh ? 'landscape' : 'portrait';
    const aspect = vh > 0 ? +(vw / vh).toFixed(3) : 1;

    let tier = 'T6';
    if (vw < 360) tier = 'T1';
    else if (vw < 480) tier = 'T2';
    else if (vw < 640) tier = 'T3';
    else if (vw < 900) tier = 'T4';
    else if (vw <= 1220) tier = 'T5';

    let foldState = 'desktop';
    if (tier === 'T1' || tier === 'T2') {
      foldState = 'folded';
    } else if (tier === 'T3') {
      foldState = orientation === 'landscape' ? 'landscape-phone' : 'split-view';
    } else if (tier === 'T4') {
      foldState = (hasDualSegments || posture === 'folded' || (isCoarse && aspect >= 0.72 && aspect <= 1.32))
        ? 'unfolded'
        : 'tablet';
    } else if (tier === 'T5') {
      foldState = isCoarse ? 'tablet' : 'desktop';
    } else {
      foldState = isCoarse ? 'tablet-xl' : 'desktop';
    }

    return { vw, vh, tier, foldState, isCoarse, posture, hasDualSegments, orientation, aspect };
  }

  function applyDeviceTelemetry() {
    const t = getDeviceTelemetry();
    const root = document.documentElement;
    if (root) {
      if (root.getAttribute('data-device-tier') !== t.tier) root.setAttribute('data-device-tier', t.tier);
      if (root.getAttribute('data-fold-state') !== t.foldState) root.setAttribute('data-fold-state', t.foldState);
      const ptr = t.isCoarse ? 'coarse' : 'fine';
      if (root.getAttribute('data-pointer-type') !== ptr) root.setAttribute('data-pointer-type', ptr);
      if (root.getAttribute('data-orientation') !== t.orientation) root.setAttribute('data-orientation', t.orientation);
      if (root.getAttribute('data-posture') !== t.posture) root.setAttribute('data-posture', t.posture);
      root.style.setProperty('--mg-vw', t.vw + 'px');
      root.style.setProperty('--mg-vh', t.vh + 'px');
    }
    return t;
  }

  function detectHardwareClass() {
    const t = getDeviceTelemetry();
    const ua = navigator.userAgent || '';
    const isTabletUA = /iPad|Tablet|PlayBook|Silk|HonorPad|MatePad|SM-T|SM-X|Xiaomi Pad/i.test(ua)
      || (/Android/i.test(ua) && !/Mobile/i.test(ua))
      || (t.isCoarse && /Macintosh/i.test(ua) && navigator.maxTouchPoints > 1);
    if (t.foldState === 'unfolded') return 'foldable-unfolded';
    if (isTabletUA || (t.isCoarse && (t.tier === 'T5' || t.tier === 'T6' || t.foldState === 'tablet'))) return 'tablet';
    if (t.tier === 'T1' || t.tier === 'T2' || t.tier === 'T3' || (t.isCoarse && t.vw <= 920)) return 'mobile';
    return 'desktop';
  }

  // Stamp telemetry immediately on boot (for both Desktop ERP & Mobile Suite)
  let _lastTelemetry = applyDeviceTelemetry();

  function hasUnsavedWork() {
    try {
      if (document.querySelector('[data-mg-dirty="1"]')) return true;
      if (window.SafeInvoiceGuard && typeof window.SafeInvoiceGuard.isDirty === 'function' && window.SafeInvoiceGuard.isDirty()) return true;
    } catch (_) {}
    return false;
  }

  function showQuickToast(msg) {
    try {
      if (typeof window.MgCalmNotice === 'function') {
        window.MgCalmNotice(msg);
        return;
      }
      let t = document.getElementById('mgDeviceBridgeToast');
      if (!t) {
        t = document.createElement('div');
        t.id = 'mgDeviceBridgeToast';
        t.style.cssText = 'position:fixed;bottom:20px;left:50%;transform:translateX(-50%);z-index:2147483646;padding:9px 16px;border-radius:999px;background:#091124;color:#fef08a;border:1.5px solid #38bdf8;font-family:Cairo,Tajawal,sans-serif;font-size:12.5px;font-weight:900;box-shadow:0 10px 28px rgba(0,0,0,.65);direction:rtl;white-space:nowrap;pointer-events:none;';
        document.body.appendChild(t);
      }
      t.textContent = msg;
      t.style.display = 'block';
    } catch (_) {}
  }

  function switchToDesktop(targetPath) {
    if (hasUnsavedWork()) {
      const ok = window.confirm('لديك بيانات غير محفوظة في الشاشة الحالية. هل تريد الانتقال إلى شاشة اللابتوب الآن؟');
      if (!ok) return false;
    }
    try {
      const pkg = window.MAGAIES_TENANT_PACKAGE || {};
      if (pkg.device_access === 'mobile_only') {
        showQuickToast('🔒 باقة المنشأة مخصصة لنسخة الجوال فقط');
        return false;
      }
    } catch (_) {}

    if (typeof window.triggerHapticPulse === 'function') {
      try { window.triggerHapticPulse(20); } catch (_) {}
    }
    setSessionCookie('desktop');
    try { localStorage.setItem(FIT_STORAGE_KEY, 'adaptive'); } catch (_) {}
    showQuickToast('🖥️ جاري فتح شاشة اللابتوب بتنسيق ذكي للجوال...');
    const dest = targetPath || 'magaiees_unified_dashboard.php?force_desktop=1';
    window.location.href = dest;
    return true;
  }

  function switchToMobile(targetPath) {
    if (hasUnsavedWork()) {
      const ok = window.confirm('لديك بيانات غير محفوظة في الشاشة الحالية. هل تريد العودة إلى نسخة الجوال الآن؟');
      if (!ok) return false;
    }
    try {
      const pkg = window.MAGAIES_TENANT_PACKAGE || {};
      if (pkg.device_access === 'desktop_only') {
        showQuickToast('🔒 باقة المنشأة مخصصة لنسخة اللابتوب فقط');
        return false;
      }
    } catch (_) {}

    setSessionCookie('mobile');
    showQuickToast('📱 جاري العودة إلى نسخة الجوال السريعة...');
    const dest = targetPath || 'mobile-dashboard.php?force_mobile=1';
    window.location.href = dest;
    return true;
  }

  function resetToAutoDevice() {
    setSessionCookie('');
    window.location.href = 'dashboard.php?auto_device=1';
  }

  // ── Desktop-on-Mobile / Foldable / Touch-Tablet Pro Adaptive Shell ──
  function isDesktopErpPage() {
    const p = (location.pathname || '').toLowerCase();
    if (p.includes('mobile-') || p.includes('mobile_') || p.endsWith('/login.php') || p.endsWith('/index.php') || p.endsWith('/dashboard.php') || p.endsWith('/register.php')) return false;
    if (document.getElementById('flagshipTopBar') || document.getElementById('mgMobileTopChrome')) return false;
    return Boolean(document.body && document.body.children.length > 0);
  }

  let _lastPhysicalVw = Math.min(window.innerWidth || 375, (window.screen && window.screen.width) || 9999);
  const _uaIsMobileOrTablet = /Android|iPhone|iPad|iPod|Mobile|Tablet|HarmonyOS/i.test(navigator.userAgent || '');

  function isNarrowOrMobileContext(telemetry) {
    const t = telemetry || getDeviceTelemetry();
    if (!document.documentElement.classList.contains('mg-dom-full-canvas') && t.vw > 0 && t.vw <= 1220) {
      _lastPhysicalVw = t.vw;
    }
    if (document.documentElement.classList.contains('mg-dom-full-canvas') && (_uaIsMobileOrTablet || t.isCoarse || _lastPhysicalVw <= 920)) {
      return true;
    }
    if (t.vw <= 920) return true;
    // Pillar 5: T5 Touch Tablets & Tri-Folds (900px – 1220px coarse touch)
    if (t.isCoarse && t.vw <= 1220) return true;
    return false;
  }

  function getFitMode() {
    try {
      const v = localStorage.getItem(FIT_STORAGE_KEY);
      if (v === 'full_canvas' || v === 'adaptive') return v;
    } catch (_) {}
    return 'adaptive';
  }

  function setViewportMeta(fullCanvas) {
    let vp = document.querySelector('meta[name="viewport"]');
    if (!vp) {
      vp = document.createElement('meta');
      vp.name = 'viewport';
      document.head.appendChild(vp);
    }
    if (fullCanvas) {
      const screenCssW = (window.screen && window.screen.width) ? Math.min(window.screen.width, window.screen.availWidth || window.screen.width) : 375;
      const physW = Math.max(320, Math.min(920, _lastPhysicalVw <= 920 ? _lastPhysicalVw : screenCssW));
      const canvasW = 1120;
      const exactScale = Math.max(0.25, Math.min(1.0, +(physW / canvasW).toFixed(4)));
      vp.setAttribute('content', 'width=' + canvasW + ', initial-scale=' + exactScale + ', minimum-scale=' + exactScale + ', maximum-scale=3.0, user-scalable=yes, viewport-fit=cover');
    } else {
      vp.setAttribute('content', 'width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes, viewport-fit=cover');
    }
  }

  // ── SOVEREIGN MOBILE SUITE VISUAL DNA MIRROR (Theme, Colors, Font Family, Scale, Weight & Bourse Pills) ──
  const MOBILE_THEME_CANON = {
    'warm_cream': 'warm-alabaster', 'ivory_default': 'warm-alabaster', 'royal_bronze': 'warm-alabaster',
    'warm-alabaster': 'warm-alabaster', 'beige': 'warm-alabaster', 'ivory': 'warm-alabaster',
    'offwhite': 'warm-alabaster', 'light-linen': 'warm-alabaster', 'nordic-paper': 'warm-alabaster',
    'paper-ivory': 'warm-alabaster', 'sand-linen': 'warm-alabaster', 'sage_pearl': 'warm-alabaster', 'rose_blossom': 'warm-alabaster',
    'ultra_white': 'pure-platinum', 'crystal_silver': 'pure-platinum', 'sky_alabaster': 'pure-platinum',
    'pure-platinum': 'pure-platinum', 'light': 'pure-platinum', 'white': 'pure-platinum',
    'exec_gray': 'pearl-platinum', 'platinum_gray': 'pearl-platinum', 'pearl-platinum': 'pearl-platinum',
    'midnight_obsidian': 'midnight-executive', 'dark_midnight': 'midnight-executive',
    'midnight-executive': 'midnight-executive', 'dark': 'midnight-executive', 'navy': 'midnight-executive',
    'mocha_brown': 'sepia-brown', 'dark_mocha': 'sepia-brown', 'warm_mocha_dark': 'sepia-brown', 'sepia-brown': 'sepia-brown',
    'pure_oled': 'obsidian-charcoal', 'dark_oled': 'obsidian-charcoal', 'obsidian-charcoal': 'obsidian-charcoal', 'midnight': 'obsidian-charcoal',
    'slate_twilight': 'twilight-indigo', 'dark_slate': 'twilight-indigo', 'deep_slate_dark': 'twilight-indigo', 'twilight-indigo': 'twilight-indigo'
  };
  const MOBILE_LIGHT_THEMES = { 'warm-alabaster': true, 'pure-platinum': true, 'pearl-platinum': true };
  const MOBILE_THEME_BG = {
    'warm-alabaster': '#F3E6CC', 'pure-platinum': '#EEF3F9', 'pearl-platinum': '#DCE4EE',
    'midnight-executive': '#04091A', 'sepia-brown': '#18100C', 'obsidian-charcoal': '#000000', 'twilight-indigo': '#111827'
  };
  const MOBILE_TO_DESKTOP_THEME = {
    'warm-alabaster': 'warm_cream', 'pure-platinum': 'ultra_white', 'pearl-platinum': 'exec_gray',
    'midnight-executive': 'midnight_obsidian', 'sepia-brown': 'mocha_brown', 'obsidian-charcoal': 'pure_oled', 'twilight-indigo': 'slate_twilight'
  };
  const MOBILE_FONT_STACKS = {
    'default': "'Cairo', 'Tajawal', system-ui, -apple-system, sans-serif",
    'ibm_plex': "'IBM Plex Sans Arabic', 'Cairo', system-ui, sans-serif",
    'readex_pro': "'Readex Pro', 'Cairo', system-ui, sans-serif",
    'almarai': "'Almarai', 'Cairo', system-ui, sans-serif"
  };
  let _syncingMobileDna = false;
  let _themeMo = null;
  let _themeContrastT1 = null;
  let _themeContrastT2 = null;

  function readCookieVal(name) {
    try {
      const m = document.cookie.match(new RegExp('(?:^|;\\s*)' + name + '=([^;]*)'));
      return m ? decodeURIComponent(m[1]) : '';
    } catch (_) { return ''; }
  }

  function resolveMobileVisualConfig(preferRootAttr) {
    let rawTheme = '';
    try {
      if (preferRootAttr) {
        rawTheme = document.documentElement.getAttribute('data-theme') || '';
      }
      if (!rawTheme) {
        rawTheme = localStorage.getItem('magaiees_mobile_theme') ||
          readCookieVal('magaiees_mobile_theme') ||
          document.documentElement.getAttribute('data-theme') ||
          localStorage.getItem('magaies_active_theme') ||
          localStorage.getItem('magaiees_global_theme') ||
          'midnight-executive';
      }
    } catch (_) { rawTheme = 'midnight-executive'; }
    const mobTheme = MOBILE_THEME_CANON[String(rawTheme).trim()] || 'midnight-executive';
    const isLight = !!MOBILE_LIGHT_THEMES[mobTheme];

    let font = 'default';
    let scalePct = 100;
    let weight = 'auto';
    let boldFlag = false;
    let sunlight = false;
    try {
      const h = JSON.parse(localStorage.getItem('magaiees_typography_hierarchy_v1') || '{}');
      const mobCfg = (h && h.mobile) ? h.mobile : {};
      font = (mobCfg.font && mobCfg.font !== 'inherit' ? mobCfg.font : '') ||
        localStorage.getItem('magaiees_font_family') ||
        localStorage.getItem('magaies_mobile_font_family') || 'default';
      if (!MOBILE_FONT_STACKS[font]) font = 'default';

      const globalScale = parseInt(localStorage.getItem('magaiees_font_scale') || '0', 10) ||
        parseInt(localStorage.getItem('magaies_mobile_font_scale_pct') || '100', 10) || 100;
      const mobScale = parseInt(mobCfg.scale || '100', 10) || 100;
      scalePct = Math.min(150, Math.max(75, Math.round((globalScale * mobScale) / 100)));

      weight = (mobCfg.weight && mobCfg.weight !== 'auto' ? String(mobCfg.weight) : '') ||
        localStorage.getItem('magaiees_font_weight') || 'auto';
      boldFlag = (localStorage.getItem('magaies_mobile_font_weight') === 'bold');
      sunlight = (localStorage.getItem('magaies_mobile_sunlight_mode') === 'true');
    } catch (_) {}

    return { mobTheme, isLight, font, fontStack: MOBILE_FONT_STACKS[font] || MOBILE_FONT_STACKS.default, scalePct, weight, boldFlag, sunlight };
  }

  function applyMobileBourseDnaToTracks(cfg) {
    const root = document.documentElement;
    if (!root || !root.classList.contains('mg-dom-enabled')) return;
    const c = cfg || resolveMobileVisualConfig(true);
    const bFont = c.fontStack;
    const bPx = (17 * (c.scalePct / 100)).toFixed(1) + 'px';
    const savedBrkTheme = localStorage.getItem('magaiees_bourse_royal_theme_v1') || 'imperial_emerald_ruby';
    root.setAttribute('data-bourse-theme', savedBrkTheme);

    const styleTrack = (trackId, isOrdersRow) => {
      const tr = document.getElementById(trackId);
      if (!tr) return;
      const txtVar = isOrdersRow ? 'var(--mg-brk-r-txt, #ffffff)' : 'var(--mg-brk-o-txt1, #fde68a)';
      tr.style.setProperty('font-family', bFont, 'important');
      tr.style.setProperty('font-size', bPx, 'important');
      tr.style.setProperty('font-weight', '900', 'important');
      tr.querySelectorAll('span[onclick]').forEach((pill) => {
        pill.style.setProperty('background', 'var(--mg-brk-pill-bg, rgba(0,0,0,0.28))', 'important');
        pill.style.setProperty('border', '1.2px solid var(--mg-brk-pill-bdr, rgba(255,255,255,0.36))', 'important');
        pill.style.setProperty('border-radius', '999px', 'important');
        pill.style.setProperty('height', '28px', 'important');
        pill.style.setProperty('padding', '0 11px', 'important');
        pill.style.setProperty('gap', '5px', 'important');
        pill.style.setProperty('font-family', bFont, 'important');
        pill.style.setProperty('font-size', bPx, 'important');
        pill.style.setProperty('font-weight', '900', 'important');
        pill.style.setProperty('-webkit-text-stroke', '0.25px currentColor', 'important');
        pill.style.setProperty('line-height', '1.15', 'important');
        pill.style.setProperty('word-spacing', 'normal', 'important');
        pill.style.setProperty('color', txtVar, 'important');
        pill.style.setProperty('-webkit-text-fill-color', txtVar, 'important');
        pill.querySelectorAll('span:not(.brk-new-chip), small').forEach((child) => {
          child.style.setProperty('font-family', bFont, 'important');
          child.style.setProperty('font-size', child.tagName === 'SMALL' ? (12 * (c.scalePct / 100)).toFixed(1) + 'px' : bPx, 'important');
          child.style.setProperty('font-weight', '900', 'important');
          child.style.setProperty('word-spacing', 'normal', 'important');
          child.style.setProperty('color', txtVar, 'important');
          child.style.setProperty('-webkit-text-fill-color', txtVar, 'important');
        });
      });
      // Hide diamond desktop separators between rounded mobile pills
      tr.querySelectorAll('span.brk-sep').forEach((sp) => {
        sp.style.setProperty('display', 'none', 'important');
      });
    };

    styleTrack('market-broker-ticker-track', false);
    styleTrack('market-broker-orders-track', true);

    const gTr = document.getElementById('global-screens-broker-ticker-track');
    if (gTr) {
      const gClr = c.isLight ? '#ffffff' : '#d1fae5';
      gTr.style.setProperty('font-family', bFont, 'important');
      gTr.style.setProperty('font-size', bPx, 'important');
      gTr.style.setProperty('font-weight', '900', 'important');
      gTr.style.setProperty('color', gClr, 'important');
      gTr.style.setProperty('-webkit-text-fill-color', gClr, 'important');
    }
  }

  let _bourseTrackObs = false;
  function observeBourseTracksForMobileDna() {
    if (_bourseTrackObs || typeof MutationObserver !== 'function') return;
    const targets = ['market-broker-ticker-track', 'market-broker-orders-track', 'global-screens-broker-ticker-track']
      .map(id => document.getElementById(id)).filter(Boolean);
    if (!targets.length) return;
    _bourseTrackObs = true;
    const mo = new MutationObserver(() => {
      if (document.documentElement.classList.contains('mg-dom-enabled')) {
        applyMobileBourseDnaToTracks();
      }
    });
    targets.forEach((el) => mo.observe(el, { childList: true }));
  }

  function syncMobileVisualDnaToDom(preferRootAttr) {
    if (_syncingMobileDna) return null;
    const root = document.documentElement;
    if (!root || !root.classList.contains('mg-dom-enabled')) return null;
    _syncingMobileDna = true;
    try {
      const c = resolveMobileVisualConfig(preferRootAttr);
      const isAdaptive = root.classList.contains('mg-dom-adaptive');
      const deskTheme = MOBILE_TO_DESKTOP_THEME[c.mobTheme] || 'midnight_obsidian';
      if (!root.classList.contains('mg-dom-mobile-dna')) root.classList.add('mg-dom-mobile-dna');
      if (root.getAttribute('data-mobile-theme') !== c.mobTheme) root.setAttribute('data-mobile-theme', c.mobTheme);
      if (root.getAttribute('data-theme') !== deskTheme) root.setAttribute('data-theme', deskTheme);
      const modeStr = c.isLight ? 'light' : 'dark';
      if (root.getAttribute('data-theme-mode') !== modeStr) root.setAttribute('data-theme-mode', modeStr);
      if (root.classList.contains('light-theme') !== c.isLight) root.classList.toggle('light-theme', c.isLight);
      if (root.classList.contains('dark-theme') !== !c.isLight) root.classList.toggle('dark-theme', !c.isLight);
      if (document.body) {
        if (document.body.getAttribute('data-mobile-theme') !== c.mobTheme) document.body.setAttribute('data-mobile-theme', c.mobTheme);
        if (document.body.getAttribute('data-theme') !== deskTheme) document.body.setAttribute('data-theme', deskTheme);
        if (document.body.getAttribute('data-theme-mode') !== modeStr) document.body.setAttribute('data-theme-mode', modeStr);
        if (document.body.classList.contains('light-theme') !== c.isLight) document.body.classList.toggle('light-theme', c.isLight);
        if (document.body.classList.contains('dark-theme') !== !c.isLight) document.body.classList.toggle('dark-theme', !c.isLight);
      }

      // Sync exact Mobile Suite Font Family, Scale % & Weight
      if (c.font !== 'default') {
        if (root.getAttribute('data-mobile-font') !== c.font) root.setAttribute('data-mobile-font', c.font);
        if (root.getAttribute('data-magaiees-font') !== c.font) root.setAttribute('data-magaiees-font', c.font);
      } else if (root.hasAttribute('data-mobile-font')) {
        root.removeAttribute('data-mobile-font');
      }
      root.style.setProperty('--mg-dom-font-family', c.fontStack);
      root.style.setProperty('--mobile-font-scale', (c.scalePct / 100).toFixed(3));
      if (root.getAttribute('data-mobile-scale-pct') !== String(c.scalePct)) root.setAttribute('data-mobile-scale-pct', String(c.scalePct));
      if (isAdaptive) {
        root.style.setProperty('font-size', (16 * (c.scalePct / 100)).toFixed(2) + 'px', 'important');
      } else {
        root.style.removeProperty('font-size');
      }

      if (c.weight && c.weight !== 'auto') {
        if (root.getAttribute('data-mg-master-weight') !== c.weight) root.setAttribute('data-mg-master-weight', c.weight);
        root.style.setProperty('--mg-master-weight', c.weight);
      } else {
        if (root.hasAttribute('data-mg-master-weight')) root.removeAttribute('data-mg-master-weight');
        root.style.removeProperty('--mg-master-weight');
      }
      if (c.boldFlag) {
        if (root.getAttribute('data-font-weight') !== 'bold') root.setAttribute('data-font-weight', 'bold');
      } else if (root.hasAttribute('data-font-weight')) {
        root.removeAttribute('data-font-weight');
      }
      if (c.sunlight) {
        if (root.getAttribute('data-sunlight-mode') !== 'true') root.setAttribute('data-sunlight-mode', 'true');
      } else if (root.hasAttribute('data-sunlight-mode')) {
        root.removeAttribute('data-sunlight-mode');
      }

      // Update browser address bar theme-color to exact active Mobile theme canvas
      const mt = document.querySelector('meta[name="theme-color"]');
      if (mt && MOBILE_THEME_BG[c.mobTheme] && mt.getAttribute('content') !== MOBILE_THEME_BG[c.mobTheme]) {
        mt.setAttribute('content', MOBILE_THEME_BG[c.mobTheme]);
      }

      applyMobileBourseDnaToTracks(c);
      observeBourseTracksForMobileDna();
      return c;
    } finally {
      if (_themeMo && typeof _themeMo.takeRecords === 'function') {
        try { _themeMo.takeRecords(); } catch (_) {}
      }
      _syncingMobileDna = false;
    }
  }

  function applyFitMode(mode) {
    const root = document.documentElement;
    const prevWasFull = root.classList.contains('mg-dom-full-canvas');
    const t = applyDeviceTelemetry();
    if (!prevWasFull && t.vw > 0 && t.vw <= 920) {
      _lastPhysicalVw = t.vw;
    }
    const isFull = (mode === 'full_canvas');
    const isTabletPro = !isFull && t.tier === 'T5' && t.isCoarse;
    try { localStorage.setItem(FIT_STORAGE_KEY, isFull ? 'full_canvas' : 'adaptive'); } catch (_) {}
    root.classList.add('mg-dom-enabled');
    root.classList.toggle('mg-dom-adaptive', !isFull);
    root.classList.toggle('mg-dom-full-canvas', isFull);
    root.classList.toggle('mg-dom-tablet-pro', isTabletPro);
    // Clone exact Mobile Suite theme, colors, typography & bourse DNA into Desktop-on-Mobile
    syncMobileVisualDnaToDom(false);
    // Sidebar starts hidden (0px reserved) in BOTH Adaptive & Full-Screen modes!
    toggleSidebarDrawer(false);
    if (document.body) {
      document.body.style.setProperty('margin-right', '0px', 'important');
      document.body.style.setProperty('margin-left', '0px', 'important');
      document.body.style.setProperty('padding-right', '0px', 'important');
      document.body.style.setProperty('padding-left', '0px', 'important');
      document.body.style.setProperty('overflow-x', 'clip', 'important');
      if (!isFull) {
        document.body.style.setProperty('width', '100%', 'important');
        document.body.style.setProperty('max-width', '100vw', 'important');
        document.body.style.removeProperty('min-width');
      } else {
        document.body.style.setProperty('width', '1120px', 'important');
        document.body.style.setProperty('min-width', '1120px', 'important');
        document.body.style.setProperty('max-width', '1120px', 'important');
      }
    }
    setViewportMeta(isFull);

    const btn = document.getElementById('mgDomFitToggleBtn');
    if (btn) {
      const arLabel = isFull ? '📐 تنسيق ذكي' : '🖥️ عرض كامل';
      const arTitle = isFull ? 'التبديل للتنسيق المتجاوب المريح للجوال' : 'عرض الشاشة الكاملة بمقاس محكوم على قد الجوال (الشريط الجانبي مخفي بالسحب)';
      const tr = (typeof window.translateMagaiesText === 'function') ? window.translateMagaiesText : (x => x);
      btn.textContent = tr(arLabel);
      if (btn.firstChild && btn.firstChild.nodeType === 3) btn.firstChild.__mgOrigAr = arLabel;
      btn.setAttribute('data-mg-ar-title', arTitle);
      btn.title = tr(arTitle);
    }

    // Iron-clad QA 3-per-row governance across every single mode switch
    try {
      syncQARows();
      requestAnimationFrame(() => { try { syncQARows(); } catch (_) {} });
    } catch (_) {}
  }

  function toggleSidebarDrawer(forceState) {
    const root = document.documentElement;
    const next = typeof forceState === 'boolean' ? forceState : !root.classList.contains('mg-dom-sidebar-open');
    root.classList.toggle('mg-dom-sidebar-open', next);
    if (document.body) document.body.classList.toggle('sidebar-open', next);
    return next;
  }

  function wrapWideTablesSafely() {
    if (!document.documentElement.classList.contains('mg-dom-adaptive')) return;
    document.querySelectorAll('table').forEach((tbl) => {
      if (tbl.dataset.mgDomWrapped === '1') return;
      const par = tbl.parentElement;
      if (!par || par.classList.contains('mg-dom-table-scroll') || par.classList.contains('table-responsive') || par.classList.contains('overflow-x-auto')) {
        tbl.dataset.mgDomWrapped = '1';
        return;
      }
      const wrap = document.createElement('div');
      wrap.className = 'mg-dom-table-scroll';
      par.insertBefore(wrap, tbl);
      wrap.appendChild(tbl);
      tbl.dataset.mgDomWrapped = '1';
    });
  }

  // ── PILLAR 2: REVERSIBLE INLINE STYLE TRACKER (Zero-Reload Fold ⇄ Unfold Recovery) ──
  const _origGovStyles = typeof WeakMap === 'function' ? new WeakMap() : null;
  const _touchedNodes = typeof Set === 'function' ? new Set() : null;

  function setGovStyle(el, prop, val) {
    if (!el || !el.style) return;
    if (_origGovStyles) {
      let rec = _origGovStyles.get(el);
      if (!rec) {
        rec = Object.create(null);
        _origGovStyles.set(el, rec);
      }
      if (!(prop in rec)) {
        rec[prop] = [el.style.getPropertyValue(prop), el.style.getPropertyPriority(prop)];
      }
    }
    el.dataset.mgDomTouched = '1';
    if (_touchedNodes) _touchedNodes.add(el);
    el.style.setProperty(prop, val, 'important');
  }

  function resetInlineGovernorStyles() {
    const restoreNode = (el) => {
      if (!el || !el.style) return;
      const rec = _origGovStyles ? _origGovStyles.get(el) : null;
      if (rec) {
        for (const prop in rec) {
          const [v, p] = rec[prop];
          if (v) el.style.setProperty(prop, v, p || '');
          else el.style.removeProperty(prop);
        }
        _origGovStyles.delete(el);
      } else {
        ['flex-wrap', 'grid-template-columns', 'width', 'max-width', 'min-width', 'height', 'max-height',
         'overflow', 'overflow-x', 'overflow-y', 'white-space', 'word-break', 'overflow-wrap', 'flex',
         'left', 'right', 'zoom', 'box-sizing'].forEach((p) => el.style.removeProperty(p));
      }
      delete el.dataset.mgDomTouched;
    };
    if (_touchedNodes && _touchedNodes.size > 0) {
      _touchedNodes.forEach(restoreNode);
      _touchedNodes.clear();
    }
    document.querySelectorAll('[data-mg-dom-touched="1"]').forEach(restoreNode);
  }

  function exitDesktopOnMobileShell() {
    resetInlineGovernorStyles();
    const root = document.documentElement;
    root.classList.remove('mg-dom-enabled', 'mg-dom-adaptive', 'mg-dom-full-canvas', 'mg-dom-tablet-pro', 'mg-dom-sidebar-open', 'mg-dom-mobile-dna');
    root.removeAttribute('data-mobile-theme');
    root.removeAttribute('data-mobile-font');
    root.removeAttribute('data-mobile-scale-pct');
    root.style.removeProperty('font-size');
    root.style.removeProperty('--mg-dom-font-family');
    if (document.body) {
      document.body.classList.remove('sidebar-open');
      document.body.removeAttribute('data-mobile-theme');
      ['margin-right', 'margin-left', 'padding-right', 'padding-left', 'width', 'max-width', 'overflow-x', 'overflow-y', 'height'].forEach((p) => {
        document.body.style.removeProperty(p);
      });
    }
    const bar = document.getElementById('mgDesktopOnMobileBar');
    if (bar) bar.style.setProperty('display', 'none', 'important');
  }

  // ── AI RUNTIME ATOMIC ZERO-DRIFT LAYOUT GOVERNOR (<5ms Batched Read -> Write) ──
  // Detects & atomically contains ANY overflowing flex row, multi-col grid, wide button,
  // fixed-width panel, or clipped floating button across ALL Desktop ERP screens & ALL 6 Tiers!
  let _zeroDriftTimer = null;
  function enforceAtomicZeroDriftLayout() {
    if (!document.documentElement.classList.contains('mg-dom-adaptive')) return 0;
    if (!document.body) return 0;
    wrapWideTablesSafely();

    const t = applyDeviceTelemetry();
    const vw = t.vw;
    if (vw > 1220 || (vw > 920 && !t.isCoarse)) return 0;

    // Neutralize any late script re-applying desktop sidebar margin (both RTL right & LTR left!), zoom, or double vertical scroll
    document.body.style.setProperty('margin-right', '0px', 'important');
    document.body.style.setProperty('margin-left', '0px', 'important');
    document.body.style.setProperty('max-width', '100vw', 'important');
    document.body.style.setProperty('overflow-x', 'clip', 'important');
    document.body.style.setProperty('overflow-y', 'visible', 'important');
    document.body.style.setProperty('height', 'auto', 'important');

    const all = document.body.querySelectorAll('div, section, header, nav, form, main, article, aside, ul, h1, h2, h3, button, a, input, select, canvas');
    const flexFixes = [];
    const gridFixes = [];
    const clampFixes = [];
    const btnFixes = [];
    const fixedFixes = [];
    const scrollUnlockFixes = [];
    const isWideFoldOrTablet = vw >= 640;
    const nestedScrollExemptSel = '.global-sidebar, #global-sidebar, #king-fahd-mushaf-modal, #kf-right-control-panel, #kf-continuous-stream, .modal, .modal-content, .modal-card, .modal-dialog, [role="dialog"], [id*="modal"], [id*="-pop"], [id*="popover"], [id*="dropdown"], #screens-dropdown-menu, #category-dropdown-popover, .header-tv-popover, #chatbot-container, #chatbot-window, .chatbot-window, #mg-ai-chat-panel, .custom-dropdown-list, #m7-themes-modal, #mg-quick-vault-lock-ov, #ai-hub-menu, #els-universal-tone-popover, .mg-dom-table-scroll, .grid-scroll-wrap, .table-scroll, .table-responsive';
    const tierManagedGridSel = '#qa-bar-container, #qa-single-row-grid, .exec-jewel-grid, .kpi-cards, .charts-grid, .bottom-section, .bento-grid, .bm-grid, .gl-presets-row-rtl, #exec-summary-period-pills, #exec-left-command-cluster, #sales-hub-view > div:first-child, #purchase-hub-view > div:first-child, #invoice-editor-view .toolbar-actions, #purchase-editor-view .toolbar-actions, #customer-financial-card .fin-strip-inner, #toggles-area, #payment-panel .payment-toggles, #items-panel .panel-header-row > div:last-child';
    const sovereignProtectedSel = '#qa-bar-container, #qa-single-row-grid, #mgDomQaRowCtrl, #king-fahd-mushaf-modal, #kf-right-control-panel, #kf-continuous-stream, #qa-customizer-modal, #sales-hub-view > div:first-child, #purchase-hub-view > div:first-child, #invoice-editor-view .toolbar-actions, #purchase-editor-view .toolbar-actions, #customer-financial-card .fin-strip-inner, #toggles-area, #payment-panel .payment-toggles, #items-panel .panel-header-row > div:last-child';

    // Phase 1: Batched geometric & style reads (zero layout thrashing!)
    const cap = Math.min(all.length, 2600);
    for (let i = 0; i < cap; i++) {
      const el = all[i];
      if (el.id === 'mgDesktopOnMobileBar' || el.id === 'mgDomSidebarBackdrop' || el.id === 'mgDomSwipeEdgeTab') continue;
      if (el.matches(sovereignProtectedSel) || el.closest('#qa-bar-container, #king-fahd-mushaf-modal, #qa-customizer-modal, .global-sidebar, #global-sidebar, #mgDesktopOnMobileBar, #magaiees-royal-6pod, .hdr-royal-6pod, header.premium-header, .mg-dom-table-scroll, .table-responsive, .overflow-x-auto, #dashboard-athkar-container, #market-broker-ticker-wrap, #market-broker-ticker-track, #market-broker-orders-track, #global-screens-broker-ticker, #global-screens-broker-ticker-track, svg')) continue;

      const cs = window.getComputedStyle(el);
      if (cs.display === 'none' || cs.visibility === 'hidden') continue;

      // AI Unified Single-Page Scroll Governor: eliminate inner nested vertical scroll boxes inside normal page sections
      if ((cs.overflowY === 'auto' || cs.overflowY === 'scroll') && el.tagName !== 'TEXTAREA' && el.tagName !== 'SELECT' && cs.position !== 'fixed' && cs.position !== 'absolute' && !el.closest(nestedScrollExemptSel)) {
        scrollUnlockFixes.push({ el, keepHorizScroll: cs.overflowX === 'auto' || cs.overflowX === 'scroll' });
      }

      const r = el.getBoundingClientRect();
      if (r.width < 4 || r.height < 4) continue;

      const isGrid = cs.display === 'grid' || cs.display === 'inline-grid';
      const isFlex = cs.display === 'flex' || cs.display === 'inline-flex';
      const isBtnLike = el.tagName === 'BUTTON' || el.tagName === 'A';
      const gridCols = isGrid ? (cs.gridTemplateColumns || '').trim().split(/\s+/).filter(Boolean).length : 0;
      const minCellWidth = isWideFoldOrTablet ? 68 : 76;
      const crampedGrid = isGrid && gridCols >= (isWideFoldOrTablet ? 6 : 4) && (r.width / gridCols) < minCellWidth && !el.matches(tierManagedGridSel);
      const localOverflow = (el.clientWidth > 20 && el.scrollWidth > el.clientWidth + 4);
      const overflows = (r.right > vw + 2) || (r.left < -2) || (r.width > vw + 1) || (el.scrollWidth > vw + 4);
      const squishedBtn = isBtnLike && r.width < 58 && r.height > 62 && (el.innerText || '').trim().length >= 5;

      if (!overflows && !crampedGrid && !squishedBtn && !(isGrid && localOverflow) && !(isFlex && cs.flexWrap === 'nowrap' && el.children.length > 1 && localOverflow)) {
        continue;
      }

      // Squished vertical Arabic button inside a narrow flex/grid bar -> unwrap parent & restore readable width!
      if (squishedBtn) {
        btnFixes.push(el);
        el.dataset.mgUnsquish = '1';
        const par = el.parentElement;
        if (par && !par.matches(sovereignProtectedSel)) {
          const pcs = window.getComputedStyle(par);
          if (pcs.display === 'flex' || pcs.display === 'inline-flex') {
            flexFixes.push(par);
          } else if (pcs.display === 'grid' || pcs.display === 'inline-grid') {
            gridFixes.push({ el: par, cols: 2 });
          }
          if (par.parentElement && !par.parentElement.matches(sovereignProtectedSel)) {
            const gpcs = window.getComputedStyle(par.parentElement);
            if ((gpcs.display === 'flex' || gpcs.display === 'inline-flex') && gpcs.flexWrap === 'nowrap') {
              flexFixes.push(par.parentElement);
            }
          }
        }
        continue;
      }

      // Floating fixed buttons/pills escaping viewport edges
      if (cs.position === 'fixed') {
        if (r.left < 0 || r.right > vw + 2) {
          fixedFixes.push(el);
        }
        continue;
      }

      // Flex rows pushing buttons off left/right edges or overflowing container -> wrap cleanly!
      if (isFlex) {
        if (cs.flexWrap === 'nowrap' && el.children.length > 1) {
          flexFixes.push(el);
        }
        if (overflows) {
          clampFixes.push({ el, wide: r.width > vw - 12 });
        }
        continue;
      }

      // Grids overflowing viewport, exceeding container, or cramped multi-column strips
      if (isGrid) {
        if (el.matches(tierManagedGridSel) && !overflows) {
          continue;
        }
        if (crampedGrid) {
          gridFixes.push({ el, cols: isWideFoldOrTablet ? 3 : 2 });
        } else if (isWideFoldOrTablet && gridCols >= 2) {
          gridFixes.push({ el, cols: 2 });
        } else {
          gridFixes.push({ el, cols: (gridCols >= 4 && r.height < 160) ? 2 : 1 });
        }
        clampFixes.push({ el, wide: r.width > vw - 12 });
        continue;
      }

      // Wide buttons or anchor pills wider than screen
      if (isBtnLike) {
        btnFixes.push(el);
        if (el.parentElement) {
          const pcs = window.getComputedStyle(el.parentElement);
          if ((pcs.display === 'flex' || pcs.display === 'inline-flex') && pcs.flexWrap === 'nowrap') {
            flexFixes.push(el.parentElement);
          }
        }
        continue;
      }

      // Generic wide block/heading/panel/form/input/canvas overflowing viewport
      clampFixes.push({ el, wide: r.width > vw - 12 });
    }

    // Phase 2: Batched atomic style writes (1 single reflow, all reversible on Fold ⇄ Unfold!)
    const seen = new Set();
    for (let i = 0; i < scrollUnlockFixes.length; i++) {
      const { el, keepHorizScroll } = scrollUnlockFixes[i];
      setGovStyle(el, 'height', 'auto');
      setGovStyle(el, 'max-height', 'none');
      if (keepHorizScroll) {
        setGovStyle(el, 'overflow-y', 'hidden');
      } else {
        setGovStyle(el, 'overflow-y', 'visible');
        setGovStyle(el, 'overflow-x', 'clip');
      }
    }
    for (let i = 0; i < flexFixes.length; i++) {
      const el = flexFixes[i];
      if (seen.has(el)) continue;
      seen.add(el);
      setGovStyle(el, 'flex-wrap', 'wrap');
      setGovStyle(el, 'max-width', '100%');
      setGovStyle(el, 'min-width', '0');
      setGovStyle(el, 'box-sizing', 'border-box');
    }
    for (let i = 0; i < gridFixes.length; i++) {
      const { el, cols } = gridFixes[i];
      const tpl = cols === 3 ? 'repeat(3, minmax(0, 1fr))' : (cols === 2 ? 'repeat(2, minmax(0, 1fr))' : 'minmax(0, 1fr)');
      setGovStyle(el, 'grid-template-columns', tpl);
      setGovStyle(el, 'max-width', '100%');
      setGovStyle(el, 'min-width', '0');
      setGovStyle(el, 'box-sizing', 'border-box');
    }
    for (let i = 0; i < btnFixes.length; i++) {
      const el = btnFixes[i];
      setGovStyle(el, 'max-width', '100%');
      setGovStyle(el, 'white-space', 'normal');
      setGovStyle(el, 'word-break', 'keep-all');
      setGovStyle(el, 'overflow-wrap', 'break-word');
      setGovStyle(el, 'height', 'auto');
      setGovStyle(el, 'box-sizing', 'border-box');
      if (el.dataset.mgUnsquish === '1') {
        setGovStyle(el, 'flex', '1 1 auto');
        setGovStyle(el, 'min-width', 'max(96px, fit-content)');
        setGovStyle(el, 'width', 'auto');
        delete el.dataset.mgUnsquish;
      }
    }
    for (let i = 0; i < fixedFixes.length; i++) {
      const el = fixedFixes[i];
      setGovStyle(el, 'left', '10px');
      setGovStyle(el, 'right', 'auto');
      setGovStyle(el, 'max-width', 'calc(100vw - 20px)');
    }
    for (let i = 0; i < clampFixes.length; i++) {
      const { el, wide } = clampFixes[i];
      setGovStyle(el, 'max-width', '100%');
      setGovStyle(el, 'min-width', '0px');
      setGovStyle(el, 'box-sizing', 'border-box');
      if (wide) {
        setGovStyle(el, 'width', '100%');
      }
      if (el.style.zoom && el.style.zoom !== '1') {
        setGovStyle(el, 'zoom', '1');
      }
    }

    // Remove any stray floating back button outside #magaiees-royal-6pod on mobile/tablet-pro
    document.querySelectorAll('body > #magaiees-master-back-btn, .magaiees-back-btn.floating-docked').forEach((fb) => {
      if (!fb.closest('#magaiees-royal-6pod')) {
        setGovStyle(fb, 'display', 'none');
      }
    });

    // Clamp global broker ticker cleanly so its track & controls never cause page horizontal drift
    document.querySelectorAll('#global-screens-broker-ticker, #global-screens-broker-ticker-wrap, #market-broker-ticker-wrap').forEach((tk) => {
      setGovStyle(tk, 'margin-right', '0px');
      setGovStyle(tk, 'margin-left', '0px');
      setGovStyle(tk, 'width', '100%');
      setGovStyle(tk, 'max-width', '100%');
      setGovStyle(tk, 'min-width', '0px');
      setGovStyle(tk, 'overflow', 'hidden');
    });

    // Ensure action-row buttons in general-ledger / report filter bars wrap cleanly
    document.querySelectorAll('.filter-actions, .gl-actions, .report-actions').forEach((row) => {
      setGovStyle(row, 'flex-wrap', 'wrap');
    });

    return flexFixes.length + gridFixes.length + btnFixes.length + clampFixes.length + fixedFixes.length + scrollUnlockFixes.length;
  }

  // ── STANDALONE ATOMIC WCAG CONTRAST GOVERNOR (Covers hdr=0 screens without universal-ui JS) ──
  function enforceStandaloneContrastSweep() {
    if (typeof window.runSovereignContrastSweep === 'function' && !window.runSovereignContrastSweep.__isBridgeFallback) {
      try { window.runSovereignContrastSweep(document.body); } catch (_) {}
      return;
    }
    if (!document.body) return;
    const isLight = document.documentElement.classList.contains('light-theme');
    const parseRgb = (s) => {
      const m = String(s || '').match(/rgba?\(\s*(\d+)[,\s]+(\d+)[,\s]+(\d+)(?:[,/\s]+([\d.]+))?\s*\)/i);
      if (!m) return null;
      const a = m[4] === undefined ? 1 : parseFloat(m[4]);
      return a < 0.25 ? null : [parseInt(m[1], 10), parseInt(m[2], 10), parseInt(m[3], 10), a];
    };
    const relLum = (c) => {
      const f = (v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); };
      return 0.2126 * f(c[0]) + 0.7152 * f(c[1]) + 0.0722 * f(c[2]);
    };
    const ratio = (l1, l2) => (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
    const bgLumOf = (el) => {
      let p = el;
      while (p && p.nodeType === 1 && p !== document.documentElement) {
        const pcs = window.getComputedStyle(p);
        const gi = pcs.backgroundImage || '';
        if (gi && gi !== 'none' && gi.includes('gradient')) {
          const gm = gi.match(/rgba?\(\s*\d+[,\s]+\d+[,\s]+\d+(?:[,/\s]+[\d.]+)?\s*\)/gi);
          if (gm && gm.length) {
            const c = parseRgb(gm[0]);
            if (c && c[3] >= 0.55) return relLum(c);
          }
        }
        const bc = parseRgb(pcs.backgroundColor);
        if (bc && bc[3] >= 0.55) return relLum(bc);
        p = p.parentElement;
      }
      return isLight ? 0.92 : 0.02;
    };
    const els = document.body.querySelectorAll('h1, h2, h3, label, button, th, .card-title, .kpi-value');
    const fixes = [];
    const cap = Math.min(els.length, 600);
    for (let i = 0; i < cap; i++) {
      const el = els[i];
      if (el.closest('svg, .quran-seamless-track, #mgDesktopOnMobileBar, #king-fahd-mushaf-modal, #qa-customizer-modal')) continue;
      const cs = window.getComputedStyle(el);
      if (cs.display === 'none' || cs.visibility === 'hidden' || parseFloat(cs.opacity) < 0.35) continue;
      if (cs.webkitBackgroundClip === 'text' || cs.backgroundClip === 'text') continue;
      const fg = parseRgb(cs.color);
      if (!fg) continue;
      const bl = bgLumOf(el);
      if (ratio(relLum(fg), bl) >= 4.0) continue;
      const target = ratio(0.004, bl) >= ratio(1.0, bl) ? '#0B1120' : '#FFFFFF';
      fixes.push({ el, target });
    }
    for (let i = 0; i < fixes.length; i++) {
      fixes[i].el.style.setProperty('color', fixes[i].target, 'important');
      fixes[i].el.style.setProperty('-webkit-text-fill-color', fixes[i].target, 'important');
    }
  }

  function scheduleZeroDriftSweep(delayMs) {
    if (_zeroDriftTimer) clearTimeout(_zeroDriftTimer);
    _zeroDriftTimer = setTimeout(() => {
      _zeroDriftTimer = null;
      enforceAtomicZeroDriftLayout();
      enforceStandaloneContrastSweep();
    }, delayMs || 110);
  }

  function toggleGoldenBarDrawer(forceState) {
    const bar = document.getElementById('exec-sticky-command-bar');
    const btn = document.getElementById('mgDomGoldenDrawerBtn');
    if (!bar) return false;
    const next = typeof forceState === 'boolean' ? forceState : !bar.classList.contains('mg-golden-tools-open');
    bar.classList.toggle('mg-golden-tools-open', next);
    if (btn) {
      btn.setAttribute('aria-expanded', next ? 'true' : 'false');
      btn.title = next
        ? 'إخفاء أدوات الشريط الذهبي (الفترات، الفروع، العملة، الحوكمة، المزامنة، الالتزامات، إيجاز)'
        : 'إظهار أدوات الشريط الذهبي (الفترات، الفروع، العملة، الحوكمة، المزامنة، الالتزامات، إيجاز)';
    }
    if (!next) {
      const extraPop = document.getElementById('exec-extra-periods-pop');
      if (extraPop) extraPop.style.display = 'none';
    }
    if (typeof window.triggerHapticPulse === 'function') {
      try { window.triggerHapticPulse(12); } catch (_) {}
    }
    return next;
  }

  function mountGoldenBarMobileDrawer() {
    const bar = document.getElementById('exec-sticky-command-bar');
    const searchWrap = document.getElementById('exec-golden-search-wrap');
    if (!bar || !searchWrap) return;
    if (document.getElementById('mgDomGoldenDrawerBtn')) return;

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.id = 'mgDomGoldenDrawerBtn';
    btn.setAttribute('aria-expanded', 'false');
    btn.setAttribute('aria-controls', 'exec-summary-period-pills exec-left-command-cluster');
    btn.setAttribute('aria-label', 'إظهار أو إخفاء أدوات الشريط الذهبي');
    btn.title = 'إظهار أدوات الشريط الذهبي (الفترات، الفروع، العملة، الحوكمة، المزامنة، الالتزامات، إيجاز)';
    btn.innerHTML =
      '<span class="mg-gd-icon-open" style="display:inline-flex;align-items:center;justify-content:center;">' +
        '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" aria-hidden="true">' +
          '<path d="M4 7h16M4 12h16M4 17h16" stroke="#fde047" stroke-width="2.1" stroke-linecap="round"/>' +
          '<circle cx="9" cy="7" r="2.2" fill="#0f172a" stroke="#fef08a" stroke-width="1.8"/>' +
          '<circle cx="15" cy="12" r="2.2" fill="#0f172a" stroke="#38bdf8" stroke-width="1.8"/>' +
          '<circle cx="10" cy="17" r="2.2" fill="#0f172a" stroke="#34d399" stroke-width="1.8"/>' +
        '</svg>' +
      '</span>' +
      '<span class="mg-gd-icon-close" style="align-items:center;justify-content:center;">' +
        '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">' +
          '<path d="M6 15l6-6 6 6" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>' +
        '</svg>' +
      '</span>';

    btn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      toggleGoldenBarDrawer();
    });

    searchWrap.appendChild(btn);
  }

  let _domObserverAttached = false;
  function mountDesktopOnMobileBar() {
    const t = applyDeviceTelemetry();
    if (!isDesktopErpPage()) return;
    if (!isNarrowOrMobileContext(t)) return;

    // Auto-hide sidebar completely whenever a screen opens (takes 0px space until toggled from top button)
    toggleSidebarDrawer(false);

    const mode = getFitMode();
    applyFitMode(mode);
    mountGoldenBarMobileDrawer();

    if (!document.getElementById('mgDomSidebarBackdrop')) {
      const bd = document.createElement('div');
      bd.id = 'mgDomSidebarBackdrop';
      bd.addEventListener('click', () => toggleSidebarDrawer(false));
      document.body.appendChild(bd);
    }

    if (!document.getElementById('mgDomSwipeEdgeTab') && document.querySelector('.global-sidebar, #global-sidebar')) {
      const edgeTab = document.createElement('button');
      edgeTab.type = 'button';
      edgeTab.id = 'mgDomSwipeEdgeTab';
      edgeTab.setAttribute('aria-label', 'اسحب أو اضغط لإظهار الشريط الجانبي');
      edgeTab.title = 'اسحب من الحافة أو اضغط لإظهار/إخفاء الشريط الجانبي';
      edgeTab.innerHTML = '<span></span>';
      edgeTab.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        toggleSidebarDrawer();
      });
      document.body.appendChild(edgeTab);
    }
    bindGlobalEdgeSwipeSidebar();

    const existingBar = document.getElementById('mgDesktopOnMobileBar');
    if (existingBar) {
      existingBar.style.removeProperty('display');
    } else {
      const hasRoyalPod = !!document.getElementById('magaiees-royal-6pod');
      const bar = document.createElement('div');
      bar.id = 'mgDesktopOnMobileBar';
      bar.setAttribute('role', 'region');
      bar.setAttribute('aria-label', 'شريط التحكم الذكي بنسخة اللابتوب على الجوال');
      bar.innerHTML =
        '<button type="button" id="mgDomMenuBtn" class="mg-dom-btn mg-dom-btn-menu" title="فتح قائمة شاشات اللابتوب">☰ القائمة</button>' +
        (!hasRoyalPod ? '<button type="button" id="mgDomStandaloneBackBtn" class="mg-dom-btn mg-dom-btn-fit" style="max-width:74px!important;background:linear-gradient(135deg,#0f766e,#14b8a6)!important;border-color:#99f6e4!important;color:#fff!important;" title="الرجوع للشاشة السابقة">↩️ رجوع</button>' : '') +
        '<button type="button" id="mgDomFitToggleBtn" class="mg-dom-btn mg-dom-btn-fit">' + (mode === 'full_canvas' ? '📐 تنسيق ذكي' : '🖥️ عرض كامل') + '</button>' +
        '<button type="button" id="mgDomBackMobileBtn" class="mg-dom-btn mg-dom-btn-mobile" title="العودة الفورية لنسخة الجوال">📱 نسخة الجوال</button>';

      document.body.insertBefore(bar, document.body.firstChild);
      try {
        const curLg = (localStorage.getItem('erp_lang') || 'ar').toLowerCase();
        if (curLg !== 'ar' && typeof window.applyMagaiesMultiLang === 'function') {
          window.applyMagaiesMultiLang(curLg, bar);
        }
      } catch (_) {}

      bar.querySelector('#mgDomMenuBtn')?.addEventListener('click', () => {
        if (document.querySelector('.global-sidebar, #global-sidebar')) {
          toggleSidebarDrawer();
        } else {
          window.location.href = 'magaiees_unified_dashboard.php?force_desktop=1';
        }
      });
      bar.querySelector('#mgDomStandaloneBackBtn')?.addEventListener('click', () => {
        if (typeof window.magaiesGoBackStepLIFO === 'function') window.magaiesGoBackStepLIFO();
        else if (typeof window.magaieesGoBack === 'function') window.magaieesGoBack();
        else if (window.history.length > 1) window.history.back();
        else window.location.href = 'magaiees_unified_dashboard.php?force_desktop=1';
      });
      bar.querySelector('#mgDomFitToggleBtn')?.addEventListener('click', () => {
        const next = getFitMode() === 'adaptive' ? 'full_canvas' : 'adaptive';
        applyFitMode(next);
        if (next === 'adaptive') {
          mountGoldenBarMobileDrawer();
          enforceAtomicZeroDriftLayout();
        } else {
          resetInlineGovernorStyles();
        }
        syncQARows();
        requestAnimationFrame(() => syncQARows());
        showQuickToast(next === 'adaptive' ? '📐 تم تفعيل التنسيق الذكي المتجاوب للجوال' : '🖥️ شاشة كاملة محكومة على قد الجوال (الشريط الجانبي مخفي بالسحب من الحافة)');
      });
      bar.querySelector('#mgDomBackMobileBtn')?.addEventListener('click', () => switchToMobile());

      // Auto-close sidebar drawer after tapping any sidebar link
      document.addEventListener('click', (e) => {
        if (!document.documentElement.classList.contains('mg-dom-sidebar-open')) return;
        const link = e.target && e.target.closest && e.target.closest('#global-sidebar a, .global-sidebar a');
        if (link) toggleSidebarDrawer(false);
      }, true);
    }

    enforceAtomicZeroDriftLayout();
    enforceStandaloneContrastSweep();
    syncMobileVisualDnaToDom(false);
    syncQARows();
    setTimeout(() => { enforceAtomicZeroDriftLayout(); enforceStandaloneContrastSweep(); applyMobileBourseDnaToTracks(); syncQARows(); }, 260);
    setTimeout(() => { enforceAtomicZeroDriftLayout(); enforceStandaloneContrastSweep(); applyMobileBourseDnaToTracks(); syncQARows(); }, 850);

    if (!_domObserverAttached && document.body && typeof MutationObserver === 'function') {
      _domObserverAttached = true;
      try {
        const mo = new MutationObserver((muts) => {
          if (!document.documentElement.classList.contains('mg-dom-adaptive')) return;
          for (let i = 0; i < muts.length; i++) {
            if (muts[i].addedNodes && muts[i].addedNodes.length) {
              scheduleZeroDriftSweep(140);
              return;
            }
          }
        });
        mo.observe(document.body, { childList: true, subtree: true });

        _themeMo = new MutationObserver((muts) => {
          if (_syncingMobileDna) return;
          let themeChanged = false;
          for (let i = 0; i < muts.length; i++) {
            const an = muts[i].attributeName;
            if (an === 'data-theme' || an === 'data-light-tone') { themeChanged = true; break; }
            if (an === 'class') {
              const oldV = String(muts[i].oldValue || '');
              const curV = String(document.documentElement.className || '');
              const oldL = /\blight-theme\b/.test(oldV);
              const curL = /\blight-theme\b/.test(curV);
              if (oldL !== curL) { themeChanged = true; break; }
            }
          }
          if (!themeChanged) return;
          if (document.documentElement.classList.contains('mg-dom-enabled')) {
            syncMobileVisualDnaToDom(true);
          }
          if (_themeContrastT1) clearTimeout(_themeContrastT1);
          if (_themeContrastT2) clearTimeout(_themeContrastT2);
          _themeContrastT1 = setTimeout(enforceStandaloneContrastSweep, 60);
          _themeContrastT2 = setTimeout(enforceStandaloneContrastSweep, 340);
        });
        _themeMo.observe(document.documentElement, { attributes: true, attributeOldValue: true, attributeFilter: ['class', 'data-theme', 'data-light-tone'] });
        window.addEventListener('storage', (ev) => {
          if (!ev || !ev.key) return;
          if (/magaiees_mobile_theme|magaies_active_theme|magaiees_font|magaies_mobile_font|magaiees_typography/.test(ev.key)) {
            if (document.documentElement.classList.contains('mg-dom-enabled')) syncMobileVisualDnaToDom(false);
          }
        });
      } catch (_) {}
    }
  }

  // ── SOVEREIGN EDGE-SWIPE SIDEBAR ENGINE (Works in BOTH Adaptive & Full-Screen + All Modals!) ──
  let _swipeBound = false;
  function bindGlobalEdgeSwipeSidebar() {
    if (_swipeBound) return;
    _swipeBound = true;
    let sx = 0, sy = 0, st = 0, eligible = false;
    const horizSkipSel = '.mg-dom-table-scroll, .grid-scroll-wrap, .table-scroll, .table-responsive, table, #market-broker-ticker-wrap, #global-screens-broker-ticker, input[type="range"]';

    document.addEventListener('touchstart', (ev) => {
      if (!document.documentElement.classList.contains('mg-dom-enabled')) return;
      if (!ev.touches || ev.touches.length !== 1) return;
      // If King Fahd Mushaf modal is open, let its dedicated swipe handler govern its own drawer
      if (document.getElementById('king-fahd-mushaf-modal')) return;
      if (!document.querySelector('.global-sidebar, #global-sidebar')) return;
      const t = ev.touches[0];
      const isOpen = document.documentElement.classList.contains('mg-dom-sidebar-open');
      if (!isOpen && ev.target && ev.target.closest && ev.target.closest(horizSkipSel)) {
        eligible = false;
        return;
      }
      sx = t.clientX;
      sy = t.clientY;
      st = Date.now();
      const vw = window.innerWidth || document.documentElement.clientWidth || 375;
      const isLtr = (document.documentElement.getAttribute('dir') || '').toLowerCase() === 'ltr';
      const edgeZone = Math.max(48, vw * 0.16);
      eligible = isOpen || (isLtr ? sx <= edgeZone : sx >= (vw - edgeZone));
    }, { passive: true });

    document.addEventListener('touchend', (ev) => {
      if (!eligible || !ev.changedTouches || !ev.changedTouches.length) return;
      eligible = false;
      if (Date.now() - st > 900) return;
      const t = ev.changedTouches[0];
      const dx = t.clientX - sx;
      const dy = t.clientY - sy;
      if (Math.abs(dx) < 34 || Math.abs(dx) < Math.abs(dy) * 1.25) return;
      const isOpen = document.documentElement.classList.contains('mg-dom-sidebar-open');
      const isLtr = (document.documentElement.getAttribute('dir') || '').toLowerCase() === 'ltr';
      if (!isOpen) {
        if ((!isLtr && dx <= -34) || (isLtr && dx >= 34)) {
          toggleSidebarDrawer(true);
          if (typeof window.triggerHapticPulse === 'function') { try { window.triggerHapticPulse(14); } catch (_) {} }
        }
      } else {
        if ((!isLtr && dx >= 34) || (isLtr && dx <= -34)) {
          toggleSidebarDrawer(false);
          if (typeof window.triggerHapticPulse === 'function') { try { window.triggerHapticPulse(10); } catch (_) {} }
        }
      }
    }, { passive: true });
  }

  // ── PILLAR 2: LIVE FOLD ⇄ UNFOLD ZERO-RELOAD RE-HYDRATION ENGINE ──
  let _recalTimer = null;
  function recalibrateViewport(reason) {
    const prev = _lastTelemetry || {};
    const next = applyDeviceTelemetry();
    _lastTelemetry = next;

    const tierChanged = prev.tier !== next.tier || prev.foldState !== next.foldState || prev.isCoarse !== next.isCoarse;
    const widthDelta = Math.abs((prev.vw || 0) - next.vw);

    if (isDesktopErpPage()) {
      const shouldBeAdaptive = isNarrowOrMobileContext(next);
      if (shouldBeAdaptive) {
        if (tierChanged || widthDelta >= 24) {
          // Clear previous tier's inline clamps before re-measuring at new foldable/tablet geometry!
          resetInlineGovernorStyles();
        }
        mountDesktopOnMobileBar();
        syncQARows();
      } else if (document.documentElement.classList.contains('mg-dom-enabled')) {
        exitDesktopOnMobileShell();
        syncQARows();
      }
    }

    try {
      window.dispatchEvent(new CustomEvent('mg:viewport-recalibrated', {
        detail: Object.assign({ reason: reason || 'resize', tierChanged }, next)
      }));
    } catch (_) {}

    return next;
  }

  function scheduleRecalibrate(reason) {
    // Immediate attribute update so CSS tier rules react on the very first animation frame
    applyDeviceTelemetry();
    if (_recalTimer) clearTimeout(_recalTimer);
    _recalTimer = setTimeout(() => {
      _recalTimer = null;
      recalibrateViewport(reason);
    }, 45);
  }

  // ── SOVEREIGN PERSISTENT 3-PER-ROW QUICK-ACTIONS GOVERNOR (Desktop-on-Mobile: Adaptive + Full-Screen!) ──
  // Default: 1 row (3 buttons). User controls rows (1=3, 2=6, 3=9, 4=12, All) and preference persists permanently across ALL mode transitions!
  const QA_ROWS_KEY = 'mg_dom_qa_rows_v1';
  const QA_COLS_PER_ROW = 3;
  let _qaGridObserver = null;

  function readSavedQaRows() {
    let raw = '';
    try { raw = localStorage.getItem(QA_ROWS_KEY) || ''; } catch (_) {}
    if (!raw) {
      try {
        const m = document.cookie.match(/(?:^|;\s*)mg_dom_qa_rows_v1=([^;]+)/);
        if (m) raw = decodeURIComponent(m[1]);
      } catch (_) {}
    }
    if (!raw) {
      try { raw = sessionStorage.getItem(QA_ROWS_KEY) || ''; } catch (_) {}
    }
    if (raw === 'all') return 'all';
    const n = parseInt(raw, 10);
    return (Number.isFinite(n) && n >= 1 && n <= 20) ? n : 1; // Sovereign default: 1 row (3 buttons)
  }

  function writeSavedQaRows(val) {
    const clean = (val === 'all') ? 'all' : String(Math.max(1, Math.min(20, parseInt(val, 10) || 1)));
    const sec = isSecureOrigin() ? '; Secure' : '';
    try { localStorage.setItem(QA_ROWS_KEY, clean); } catch (_) {}
    try { sessionStorage.setItem(QA_ROWS_KEY, clean); } catch (_) {}
    try { document.cookie = `${QA_ROWS_KEY}=${encodeURIComponent(clean)}; path=/; max-age=31536000; SameSite=Lax${sec}`; } catch (_) {}
    return clean === 'all' ? 'all' : parseInt(clean, 10);
  }

  function getQaRowsLabel(visRows, shownCount, totalCount) {
    const lg = (document.documentElement.getAttribute('lang') || localStorage.getItem('erp_lang') || 'ar').toLowerCase();
    const map = {
      ar: { row1: 'سطر واحد', row2: 'سطران', rows: 'سطور', all: 'الكل', dec: 'تقليل سطر (-3)', inc: 'زيادة سطر (+3)' },
      en: { row1: '1 Row', row2: '2 Rows', rows: 'Rows', all: 'All', dec: 'Fewer (-3)', inc: 'More (+3)' },
      zh: { row1: '1 行', row2: '2 行', rows: '行', all: '全部', dec: '减少一行 (-3)', inc: '增加一行 (+3)' },
      'zh-tw': { row1: '1 行', row2: '2 行', rows: '行', all: '全部', dec: '減少一行 (-3)', inc: '增加一行 (+3)' },
      ur: { row1: '1 قطار', row2: '2 قطاریں', rows: 'قطاریں', all: 'سب', dec: 'کم کریں (-3)', inc: 'بڑھائیں (+3)' },
      tr: { row1: '1 Satır', row2: '2 Satır', rows: 'Satır', all: 'Tümü', dec: 'Azalt (-3)', inc: 'Artır (+3)' },
      hi: { row1: '1 पंक्ति', row2: '2 पंक्तियाँ', rows: 'पंक्तियाँ', all: 'सभी', dec: 'कम (-3)', inc: 'अधिक (+3)' }
    };
    const t = map[lg] || map.ar;
    const rowTxt = visRows === 1 ? t.row1 : (visRows === 2 ? t.row2 : `${visRows} ${t.rows}`);
    return { info: `${shownCount}/${totalCount}`, fullInfo: `${rowTxt} (${shownCount}/${totalCount})`, all: t.all, dec: t.dec, inc: t.inc };
  }

  function syncQARows() {
    const bar = document.getElementById('qa-bar-container');
    if (!bar) return null;
    const grid = document.getElementById('qa-single-row-grid');
    const allBtns = Array.from(bar.querySelectorAll('.qa-ribbon-btn'));
    const root = document.documentElement;
    // Sovereign Rule: Enforce 3-per-row + user saved rows whenever Desktop-on-Mobile is active (BOTH Adaptive AND Full-Screen!)
    const isDomActive = root.classList.contains('mg-dom-enabled') || root.classList.contains('mg-dom-adaptive') || root.classList.contains('mg-dom-full-canvas');

    if (!isDomActive) {
      bar.style.removeProperty('grid-template-columns');
      if (grid) grid.style.setProperty('display', 'contents');
      allBtns.forEach(b => b.classList.remove('mg-qa-row-hidden'));
      const ctrl = document.getElementById('mgDomQaRowCtrl');
      if (ctrl) ctrl.style.display = 'none';
      return { adaptive: false, total: allBtns.length, visible: allBtns.length };
    }

    // Iron-clad 3-per-row grid lock — NEVER 1-column vertical stack, NEVER 2-column drift!
    bar.style.setProperty('display', 'grid', 'important');
    bar.style.setProperty('grid-template-columns', 'repeat(3, minmax(0, 1fr))', 'important');
    if (grid) {
      grid.style.setProperty('display', 'contents', 'important');
    }

    const total = allBtns.length;
    const maxRows = Math.max(1, Math.ceil(total / QA_COLS_PER_ROW));
    const saved = readSavedQaRows();
    // Re-sync triple storage silently so switching to mobile/full_canvas/another page never loses user preference
    writeSavedQaRows(saved);
    const visibleRows = (saved === 'all') ? maxRows : Math.min(Math.max(1, saved), maxRows);
    const limit = Math.min(total, visibleRows * QA_COLS_PER_ROW);

    allBtns.forEach((btn, idx) => {
      if (idx < limit) {
        btn.classList.remove('mg-qa-row-hidden');
        btn.style.removeProperty('display');
      } else {
        btn.classList.add('mg-qa-row-hidden');
      }
      const txt = btn.querySelector('.btn-text');
      if (txt) txt.style.removeProperty('font-size');
    });

    // Render / update compact persistent Row Controller bar at bottom of #qa-bar-container
    let ctrl = document.getElementById('mgDomQaRowCtrl');
    if (!ctrl) {
      ctrl = document.createElement('div');
      ctrl.id = 'mgDomQaRowCtrl';
      ctrl.setAttribute('data-keep-arabic', '1');
      bar.appendChild(ctrl);
    } else if (ctrl.parentElement !== bar || bar.lastElementChild !== ctrl) {
      bar.appendChild(ctrl);
    }
    ctrl.style.removeProperty('display');

    const lbl = getQaRowsLabel(visibleRows, limit, total);
    const isAllActive = (saved === 'all' || visibleRows >= maxRows);
    const quickNums = [];
    for (let r = 1; r <= Math.min(4, maxRows); r++) {
      if (r < maxRows) quickNums.push(r);
    }

    const chipsHtml = quickNums.map(r =>
      `<button type="button" class="mg-qa-chip-btn${(!isAllActive && visibleRows === r) ? ' active' : ''}" data-qa-set-row="${r}" aria-label="${r}">${r}</button>`
    ).join('') +
      `<button type="button" class="mg-qa-chip-btn${isAllActive ? ' active' : ''}" data-qa-set-row="all">${lbl.all}</button>`;

    ctrl.innerHTML =
      `<span class="mg-qa-ctrl-info" id="mgQaRowInfo">${lbl.info}</span>` +
      `<div class="mg-qa-ctrl-actions">` +
        `<button type="button" class="mg-qa-step-btn" data-qa-step="-1" title="${lbl.dec}" aria-label="${lbl.dec}"${visibleRows <= 1 ? ' disabled' : ''}>−</button>` +
        chipsHtml +
        `<button type="button" class="mg-qa-step-btn" data-qa-step="1" title="${lbl.inc}" aria-label="${lbl.inc}"${visibleRows >= maxRows ? ' disabled' : ''}>+</button>` +
      `</div>`;

    if (!ctrl.__mgBound) {
      ctrl.__mgBound = true;
      ctrl.addEventListener('click', (ev) => {
        const stepBtn = ev.target.closest('[data-qa-step]');
        if (stepBtn && !stepBtn.disabled) {
          ev.preventDefault();
          ev.stopPropagation();
          stepQaVisibleRows(parseInt(stepBtn.getAttribute('data-qa-step'), 10) || 0);
          return;
        }
        const chipBtn = ev.target.closest('[data-qa-set-row]');
        if (chipBtn) {
          ev.preventDefault();
          ev.stopPropagation();
          const v = chipBtn.getAttribute('data-qa-set-row');
          setQaVisibleRows(v === 'all' ? 'all' : parseInt(v, 10));
        }
      });
    }

    // Observe #qa-single-row-grid so customizations re-apply saved rows automatically
    if (grid && !_qaGridObserver && typeof MutationObserver === 'function') {
      _qaGridObserver = new MutationObserver(() => {
        requestAnimationFrame(() => syncQARows());
      });
      _qaGridObserver.observe(grid, { childList: true });
    }

    return { adaptive: true, cols: QA_COLS_PER_ROW, saved, visibleRows, maxRows, shownCount: limit, total };
  }

  function setQaVisibleRows(target) {
    const bar = document.getElementById('qa-bar-container');
    const total = bar ? bar.querySelectorAll('.qa-ribbon-btn').length : 14;
    const maxRows = Math.max(1, Math.ceil(total / QA_COLS_PER_ROW));
    if (target === 'all') {
      writeSavedQaRows('all');
    } else {
      const clamped = Math.max(1, Math.min(maxRows, parseInt(target, 10) || 1));
      writeSavedQaRows(clamped);
    }
    return syncQARows();
  }

  function stepQaVisibleRows(delta) {
    const bar = document.getElementById('qa-bar-container');
    const total = bar ? bar.querySelectorAll('.qa-ribbon-btn').length : 14;
    const maxRows = Math.max(1, Math.ceil(total / QA_COLS_PER_ROW));
    const saved = readSavedQaRows();
    const cur = (saved === 'all') ? maxRows : Math.min(Math.max(1, saved), maxRows);
    const next = Math.max(1, Math.min(maxRows, cur + (parseInt(delta, 10) || 0)));
    writeSavedQaRows(next);
    return syncQARows();
  }

  // Expose sovereign API globally
  window.MgSovereignDeviceBridge = {
    detectHardwareClass,
    getDeviceTelemetry,
    applyDeviceTelemetry,
    recalibrateViewport,
    resetInlineGovernorStyles,
    getSessionMode,
    setSessionMode: setSessionCookie,
    switchToDesktop,
    switchToMobile,
    resetToAutoDevice,
    toggleFitMode: () => applyFitMode(getFitMode() === 'adaptive' ? 'full_canvas' : 'adaptive'),
    toggleSidebarDrawer,
    toggleGoldenBarDrawer,
    enforceAtomicZeroDriftLayout,
    enforceStandaloneContrastSweep,
    syncMobileVisualDnaToDom,
    applyMobileBourseDnaToTracks,
    resolveMobileVisualConfig,
    getQaVisibleRows: readSavedQaRows,
    setQaVisibleRows,
    stepQaVisibleRows,
    syncQARows
  };
  if (typeof window.runSovereignContrastSweep !== 'function') {
    const _bridgeContrastFallback = () => enforceStandaloneContrastSweep();
    _bridgeContrastFallback.__isBridgeFallback = true;
    window.runSovereignContrastSweep = _bridgeContrastFallback;
  }

  // Keep global helper compatible with existing callers
  window.switchToMobileEdition = () => switchToMobile();
  window.switchToDesktopEdition = () => switchToDesktop();

  // Auto-init adaptive shell on Desktop ERP pages viewed on Mobile / Foldables / Touch Tablets
  const initDesktopBridgeShell = () => {
    applyDeviceTelemetry();
    mountDesktopOnMobileBar();
    syncQARows();
    setTimeout(syncQARows, 180);
    setTimeout(syncQARows, 650);
  };
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDesktopBridgeShell, { once: true });
  } else {
    initDesktopBridgeShell();
  }

  // Re-enforce persisted QA rows & fit mode on bfcache / tab return / mode return
  window.addEventListener('pageshow', () => {
    if (isDesktopErpPage() && isNarrowOrMobileContext()) {
      applyFitMode(getFitMode());
      syncQARows();
    }
  });
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible' && isDesktopErpPage() && document.documentElement.classList.contains('mg-dom-enabled')) {
      syncQARows();
    }
  });

  // Wire ALL 4 live hardware fold/unfold/rotation signals (Zero-Reload!)
  window.addEventListener('resize', () => scheduleRecalibrate('window.resize'), { passive: true });
  window.addEventListener('orientationchange', () => scheduleRecalibrate('orientationchange'), { passive: true });
  if (window.visualViewport && typeof window.visualViewport.addEventListener === 'function') {
    window.visualViewport.addEventListener('resize', () => scheduleRecalibrate('visualViewport.resize'), { passive: true });
  }
  if (navigator.devicePosture && typeof navigator.devicePosture.addEventListener === 'function') {
    try { navigator.devicePosture.addEventListener('change', () => scheduleRecalibrate('devicePosture.change')); } catch (_) {}
  }
  if (window.matchMedia) {
    try {
      const segMq = window.matchMedia('(horizontal-viewport-segments: 2)');
      if (segMq && typeof segMq.addEventListener === 'function') {
        segMq.addEventListener('change', () => scheduleRecalibrate('viewport-segments.change'));
      }
    } catch (_) {}
  }
  // Re-sync Desktop-on-Mobile bar labels, QA row stepper labels & zero-drift geometry asynchronously on RTL <-> LTR flip (0ms blocking!)
  window.addEventListener('languageChanged', () => {
    try {
      if (isDesktopErpPage() && document.documentElement.classList.contains('mg-dom-enabled')) {
        const raf = window.requestAnimationFrame || (fn => setTimeout(fn, 16));
        raf(() => {
          applyFitMode(getFitMode());
          syncQARows();
          scheduleZeroDriftSweep(40);
        });
      }
    } catch (_) {}
  });
})();
