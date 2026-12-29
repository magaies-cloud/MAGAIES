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

  function detectHardwareClass() {
    const ua = navigator.userAgent || '';
    const touch = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0);
    const w = Math.min(window.innerWidth || screen.width || 1280, screen.width || window.innerWidth || 1280);
    const isTablet = /iPad|Tablet|PlayBook|Silk/i.test(ua) || (/Android/i.test(ua) && !/Mobile/i.test(ua)) || (touch && /Macintosh/i.test(ua) && navigator.maxTouchPoints > 1);
    if (isTablet) return 'tablet';
    const isPhone = /iPhone|iPod|Android.*Mobile|Windows Phone|BlackBerry|IEMobile|Opera Mini|Mobile|Mobi/i.test(ua)
      || (touch && w <= 820 && !/Windows NT|X11; Linux x86_64|CrOS/i.test(ua));
    if (isPhone) return 'mobile';
    return 'desktop';
  }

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

  // ── Desktop-on-Mobile Adaptive Shell (Runs ONLY on Desktop ERP pages, NEVER on Mobile Suite) ──
  function isDesktopErpPage() {
    const p = (location.pathname || '').toLowerCase();
    if (p.includes('mobile-') || p.includes('mobile_')) return false;
    if (document.getElementById('flagshipTopBar') || document.getElementById('mgMobileTopChrome')) return false;
    return Boolean(document.querySelector('header.premium-header, #global-sidebar, .global-sidebar, .dash-main'));
  }

  function isNarrowOrMobileContext() {
    const hw = detectHardwareClass();
    const w = window.innerWidth || document.documentElement.clientWidth || 1280;
    return hw === 'mobile' || w <= 920;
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
      vp.setAttribute('content', 'width=1180, initial-scale=0.34, minimum-scale=0.25, maximum-scale=3.0, user-scalable=yes');
    } else {
      vp.setAttribute('content', 'width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes, viewport-fit=cover');
    }
  }

  function applyFitMode(mode) {
    const root = document.documentElement;
    const isFull = (mode === 'full_canvas');
    try { localStorage.setItem(FIT_STORAGE_KEY, isFull ? 'full_canvas' : 'adaptive'); } catch (_) {}
    root.classList.add('mg-dom-enabled');
    root.classList.toggle('mg-dom-adaptive', !isFull);
    root.classList.toggle('mg-dom-full-canvas', isFull);
    if (document.body) {
      if (!isFull) {
        document.body.style.setProperty('margin-right', '0px', 'important');
        document.body.style.setProperty('padding-right', '0px', 'important');
        document.body.style.setProperty('width', '100%', 'important');
      } else {
        document.body.style.removeProperty('margin-right');
        document.body.style.removeProperty('padding-right');
        document.body.style.removeProperty('width');
      }
    }
    setViewportMeta(isFull);

    const btn = document.getElementById('mgDomFitToggleBtn');
    if (btn) {
      btn.textContent = isFull ? '📐 تنسيق ذكي' : '🖥️ عرض كامل';
      btn.title = isFull ? 'التبديل للتنسيق المتجاوب المريح للجوال' : 'عرض كامل شاشة اللابتوب مع إمكانية التكبير باللمس';
    }
  }

  function toggleSidebarDrawer(forceState) {
    const root = document.documentElement;
    const next = typeof forceState === 'boolean' ? forceState : !root.classList.contains('mg-dom-sidebar-open');
    root.classList.toggle('mg-dom-sidebar-open', next);
    if (document.body) document.body.classList.toggle('sidebar-open', next);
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

  function mountDesktopOnMobileBar() {
    if (!isDesktopErpPage()) return;
    if (!isNarrowOrMobileContext() && getSessionMode() !== 'desktop') return;
    // Only render mobile-on-desktop bar on narrow viewports or real mobile devices
    if (!isNarrowOrMobileContext()) return;

    const mode = getFitMode();
    applyFitMode(mode);
    mountGoldenBarMobileDrawer();

    if (!document.getElementById('mgDomSidebarBackdrop')) {
      const bd = document.createElement('div');
      bd.id = 'mgDomSidebarBackdrop';
      bd.addEventListener('click', () => toggleSidebarDrawer(false));
      document.body.appendChild(bd);
    }

    if (!document.getElementById('mgDesktopOnMobileBar')) {
      const bar = document.createElement('div');
      bar.id = 'mgDesktopOnMobileBar';
      bar.setAttribute('role', 'region');
      bar.setAttribute('aria-label', 'شريط التحكم الذكي بنسخة اللابتوب على الجوال');
      bar.innerHTML =
        '<button type="button" id="mgDomMenuBtn" class="mg-dom-btn mg-dom-btn-menu" title="فتح قائمة شاشات اللابتوب">☰ القائمة</button>' +
        '<button type="button" id="mgDomFitToggleBtn" class="mg-dom-btn mg-dom-btn-fit">' + (mode === 'full_canvas' ? '📐 تنسيق ذكي' : '🖥️ عرض كامل') + '</button>' +
        '<button type="button" id="mgDomBackMobileBtn" class="mg-dom-btn mg-dom-btn-mobile" title="العودة الفورية لنسخة الجوال">📱 نسخة الجوال</button>';

      document.body.insertBefore(bar, document.body.firstChild);

      bar.querySelector('#mgDomMenuBtn')?.addEventListener('click', () => toggleSidebarDrawer());
      bar.querySelector('#mgDomFitToggleBtn')?.addEventListener('click', () => {
        const next = getFitMode() === 'adaptive' ? 'full_canvas' : 'adaptive';
        applyFitMode(next);
        if (next === 'adaptive') {
          mountGoldenBarMobileDrawer();
          wrapWideTablesSafely();
        }
        showQuickToast(next === 'adaptive' ? '📐 تم تفعيل التنسيق الذكي المتجاوب للجوال' : '🖥️ تم تفعيل عرض شاشة اللابتوب الكاملة (اسحب وكبّر بإصبعين)');
      });
      bar.querySelector('#mgDomBackMobileBtn')?.addEventListener('click', () => switchToMobile());

      // Auto-close sidebar drawer after tapping any sidebar link
      document.addEventListener('click', (e) => {
        if (!document.documentElement.classList.contains('mg-dom-sidebar-open')) return;
        const link = e.target && e.target.closest && e.target.closest('#global-sidebar a, .global-sidebar a');
        if (link) toggleSidebarDrawer(false);
      }, true);
    }

    wrapWideTablesSafely();
    setTimeout(wrapWideTablesSafely, 700);
  }

  // Expose sovereign API globally
  window.MgSovereignDeviceBridge = {
    detectHardwareClass,
    getSessionMode,
    setSessionMode: setSessionCookie,
    switchToDesktop,
    switchToMobile,
    resetToAutoDevice,
    toggleFitMode: () => applyFitMode(getFitMode() === 'adaptive' ? 'full_canvas' : 'adaptive'),
    toggleSidebarDrawer,
    toggleGoldenBarDrawer
  };

  // Keep global helper compatible with existing callers
  window.switchToMobileEdition = () => switchToMobile();
  window.switchToDesktopEdition = () => switchToDesktop();

  // Auto-init adaptive shell on Desktop ERP pages viewed on Mobile
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountDesktopOnMobileBar, { once: true });
  } else {
    mountDesktopOnMobileBar();
  }
  window.addEventListener('resize', () => {
    if (isDesktopErpPage() && isNarrowOrMobileContext()) {
      mountDesktopOnMobileBar();
    }
  }, { passive: true });
})();
