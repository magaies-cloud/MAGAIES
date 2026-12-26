/**
 * AL-SAYTARA ERP 2027 — Mobile Golden Top Chrome & Safe Navigation Engine (v2)
 * ═══════════════════════════════════════════════════════════════════════════
 * 1. Works seamlessly across:
 *    - All 4 Mobile Hub UIs (Classic, Zen Global, Side-Rail Pro, Fintech Cards)
 *    - All 15 Operational Mobile Sub-Apps (header.hdr sticky -> zero-CLS slot dock/overlay)
 *    - All 4 Bottom-Nav Mobile Sub-Apps (bookings/crm/schedule/zakat -> Safe Visual Edge-Swipe Back)
 * 2. Golden Intent-Based Single-Gesture Rule (المعادلة الهجينة الذهبية):
 *    - Flex-flow hubs (mobile-suite, mobile-rail-pro):
 *      * HIDE smoothly on upward swipe / scroll down (~4.5% of viewport height) -> full screen for operations.
 *      * SHOW ONLY on ONE continuous downward pull >= 20% of viewport height (Single-Gesture Reset
 *        on touchend: slow intermittent downward reading & thumb micro-rebound NEVER trigger it),
 *        OR arrival at very top from deep scroll, OR 1-tap on the subtle top grabber pill.
 *    - Window-scroll pages (Fintech Cards + 15 Operational Sub-Apps):
 *      * Zero-CLS Slot Physics (#mgTopChromeSlot): header scrolls naturally 1:1 with finger from
 *        scrollY 0..H (zero blank hole!), detaches cleanly off-screen once scrollY > H, stays
 *        strictly hidden on slow downward reading, and slides in as a crisp fixed top bar ONLY on
 *        a continuous >= 20% downward pull (or 1-tap top grabber pill), then re-docks seamlessly at top.
 * 3. Safe 3-Layer Back Navigation while Top Chrome is Hidden:
 *    - Persistent Bottom Nav (Thumb Zone)
 *    - Hardware / OS Back (`popstate`) tab & modal integration respecting `SafeInvoiceGuard`
 *    - Safe Visual Edge-Swipe Back (<= 28px screen edge, >= 28% width, live following arrow,
 *      zero conflict with tables/tickers/forms, cancelable before finger lift, dirty-form guard,
 *      and public-portal isolation so customer QR/catalog pages never jump to staff dashboard).
 */
(function () {
  'use strict';
  if (window.MgMobileTopChrome) return;

  let showViewportPct = 0.20;          // Adaptive Ergonomics: 0.15 | 0.20 (Golden) | 0.25
  const TOP_ARRIVAL_PULL_PCT = 0.10;   // 10% continuous pull when arriving at scrollTop <= 2 from deep scroll
  const HIDE_VIEWPORT_PCT = 0.045;     // ~4.5% of viewport height (~32-40px) to smoothly hide on upward swipe
  const ANIM_LOCK_MS = 280;
  const WHEEL_IDLE_RESET_MS = 260;

  // Safe Visual Edge-Swipe Back constants
  const EDGE_ZONE_PX = 28;             // Only starts from outer 28px left/right screen edge
  const EDGE_COMMIT_PCT = 0.28;        // Must drag >= 28% of screen width horizontally
  const EDGE_MIN_COMMIT_PX = 92;
  const EDGE_HORIZ_RATIO = 2.1;        // Strictly horizontal (|dx| > 2.1 * |dy|)

  // Hydrate saved reveal_pct early so zero-frame delay on first swipe
  try {
    const _u = JSON.parse(localStorage.getItem('user') || '{}');
    const _tid = String((typeof window.TID !== 'undefined' && window.TID) || (_u && _u.tenant_id) || localStorage.getItem('currentTenantId') || '0');
    const _raw = localStorage.getItem('tenant_' + _tid + '_mg_ergo_profile_v1');
    if (_raw) {
      const _p = JSON.parse(_raw);
      if (_p && [0.15, 0.20, 0.25].includes(Number(_p.reveal_pct))) showViewportPct = Number(_p.reveal_pct);
    }
  } catch (_) {}

  let chromeEl = null;
  let slotEl = null;
  let handleEl = null;
  let edgePillEl = null;
  let hasTopChrome = false;
  let hidden = false;
  let detached = false;
  let lastChromeHeight = 96;
  let lockUntil = 0;
  let downAccum = 0;
  let upAccum = 0;
  let wheelIdleTimer = null;
  let lastTouchEndTime = 0;
  let isTouching = false;
  const lastYMap = new WeakMap();

  function getVh() {
    return Math.max(window.innerHeight || document.documentElement.clientHeight || 720, 400);
  }
  function getVw() {
    return Math.max(window.innerWidth || document.documentElement.clientWidth || 360, 300);
  }
  function getShowThresholdPx() {
    return Math.max(96, Math.round(getVh() * showViewportPct));
  }
  function getTopArrivalPullPx() {
    return Math.max(56, Math.round(getVh() * TOP_ARRIVAL_PULL_PCT));
  }
  function getHideThresholdPx() {
    return Math.max(28, Math.round(getVh() * HIDE_VIEWPORT_PCT));
  }
  function isStickyMode() {
    return Boolean(chromeEl && chromeEl.classList.contains('mg-top-chrome-sticky'));
  }

  function injectStyles() {
    if (document.getElementById('mgTopChromeAutoHideCss')) return;
    const st = document.createElement('style');
    st.id = 'mgTopChromeAutoHideCss';
    st.textContent = `
      /* Flex-Flow Top Chrome (Mobile Suite Classic/Zen & Side-Rail Pro) */
      #mgMobileTopChrome {
        position: relative !important;
        z-index: 35 !important;
        flex-shrink: 0 !important;
        width: 100% !important;
        margin-top: 0 !important;
        opacity: 1 !important;
        overflow: visible !important;
        transition: margin-top 0.22s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.16s ease !important;
        will-change: margin-top, opacity;
      }
      #mgMobileTopChrome > header.app-main-header,
      #mgMobileTopChrome > header.topbar,
      #mgMobileTopChrome > header.hdr {
        position: relative !important;
        top: auto !important;
      }
      html.mg-top-chrome-hidden #mgMobileTopChrome:not(.mg-top-chrome-sticky) {
        margin-top: calc((var(--mg-top-chrome-h, 106px) + 2px) * -1) !important;
        opacity: 0 !important;
        pointer-events: none !important;
      }
      html.mg-top-chrome-hidden main.app-main-content,
      html.mg-top-chrome-hidden main.canvas {
        padding-top: max(env(safe-area-inset-top, 0px), 4px) !important;
      }

      /* Zero-CLS Slot Mode (Fintech Cards + 15 Operational Mobile Sub-Apps) */
      #mgTopChromeSlot {
        position: relative !important;
        width: 100% !important;
        min-height: var(--mg-top-chrome-h, auto) !important;
        flex-shrink: 0 !important;
      }
      #mgMobileTopChrome.mg-top-chrome-sticky {
        position: relative !important;
        top: auto !important;
        z-index: 48 !important;
        width: 100% !important;
        margin-top: 0 !important;
        transform: translate3d(0, 0, 0);
        opacity: 1 !important;
        transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.16s ease !important;
        will-change: transform, opacity;
      }
      html.mg-top-chrome-detached #mgMobileTopChrome.mg-top-chrome-sticky {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.38) !important;
      }
      html.mg-top-chrome-detached.mg-top-chrome-hidden #mgMobileTopChrome.mg-top-chrome-sticky {
        transform: translate3d(0, calc(-100% - 6px), 0) !important;
        opacity: 0 !important;
        pointer-events: none !important;
        box-shadow: none !important;
      }
      html.mg-top-chrome-no-anim #mgMobileTopChrome {
        transition: none !important;
      }

      @media (orientation: landscape) and (max-height: 540px) {
        #mgMobileTopChrome:not(.mg-top-chrome-sticky) {
          position: sticky !important;
          top: 0 !important;
          transform: translate3d(0, 0, 0);
          transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.16s ease !important;
        }
        html.mg-top-chrome-hidden #mgMobileTopChrome:not(.mg-top-chrome-sticky) {
          margin-top: 0 !important;
          transform: translate3d(0, calc(-100% - 4px), 0) !important;
        }
      }

      /* Ultra-subtle top edge 1-tap reveal handle visible ONLY while top chrome is hidden */
      #mgTopChromeHandle {
        position: absolute;
        top: max(env(safe-area-inset-top, 0px), 2px);
        left: 50%;
        transform: translate(-50%, -18px);
        z-index: 55;
        padding: 4px 18px 9px;
        background: transparent;
        border: none;
        cursor: pointer;
        opacity: 0;
        pointer-events: none;
        transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.18s ease !important;
        display: flex;
        align-items: center;
        justify-content: center;
      }
      #mgTopChromeHandle.is-fixed {
        position: fixed;
      }
      #mgTopChromeHandle span {
        display: block;
        width: 46px;
        height: 4px;
        border-radius: 999px;
        background: rgba(148, 163, 184, 0.72);
        box-shadow: 0 1px 6px rgba(0, 0, 0, 0.38);
      }
      html[data-theme-mode="light"] #mgTopChromeHandle span,
      html[data-mode="light"] #mgTopChromeHandle span {
        background: rgba(15, 23, 42, 0.5);
      }
      html.mg-top-chrome-hidden #mgTopChromeHandle {
        opacity: 1;
        pointer-events: auto;
        transform: translate(-50%, 0);
      }

      /* Safe Visual Edge-Swipe Back Indicator Pill */
      #mgEdgeBackPill {
        position: fixed;
        top: 50%;
        z-index: 2147483640;
        width: 44px;
        height: 44px;
        border-radius: 999px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        font-weight: 900;
        color: #f8fafc;
        background: rgba(15, 23, 42, 0.92);
        border: 2px solid rgba(56, 189, 248, 0.78);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.45);
        pointer-events: none;
        opacity: 0;
        transform: translate3d(0, -50%, 0) scale(0.65);
        transition: background-color 0.12s ease, border-color 0.12s ease;
        will-change: transform, opacity;
      }
      #mgEdgeBackPill.is-ready {
        background: linear-gradient(135deg, #059669, #0284c7);
        border-color: #6ee7b7;
        box-shadow: 0 0 22px rgba(16, 185, 129, 0.65);
      }
      html[data-theme-mode="light"] #mgEdgeBackPill:not(.is-ready),
      html[data-mode="light"] #mgEdgeBackPill:not(.is-ready) {
        background: rgba(255, 255, 255, 0.95);
        color: #0f172a;
        border-color: #0284c7;
      }
      @media print {
        #mgTopChromeHandle, #mgEdgeBackPill { display: none !important; }
      }
    `;
    document.head.appendChild(st);
  }

  function ensureChromeWrapper() {
    chromeEl = document.getElementById('mgMobileTopChrome');
    if (!chromeEl) {
      const hdr = document.querySelector('header.app-main-header, header.topbar, header.hdr');
      if (!hdr || !hdr.parentNode) return null;
      chromeEl = document.createElement('div');
      chromeEl.id = 'mgMobileTopChrome';
      chromeEl.className = hdr.classList.contains('hdr') ? 'mg-top-chrome mg-top-chrome-sticky' : 'mg-top-chrome';
      hdr.parentNode.insertBefore(chromeEl, hdr);
      chromeEl.appendChild(hdr);
    }

    // For window-scroll sticky pages (Fintech Cards & 15 Operational Sub-Apps),
    // wrap in a zero-CLS #mgTopChromeSlot so detaching to fixed never jumps scrollY or leaves blank gaps.
    if (chromeEl.classList.contains('mg-top-chrome-sticky')) {
      slotEl = document.getElementById('mgTopChromeSlot');
      if (!slotEl && chromeEl.parentNode) {
        slotEl = document.createElement('div');
        slotEl.id = 'mgTopChromeSlot';
        chromeEl.parentNode.insertBefore(slotEl, chromeEl);
        slotEl.appendChild(chromeEl);
      }
    }

    const bourse = document.getElementById('mgMobileBourseWrap');
    if (bourse && bourse.parentNode !== chromeEl) {
      chromeEl.appendChild(bourse);
    }
    return chromeEl;
  }

  function ensureHandle() {
    if (handleEl && document.body.contains(handleEl)) return handleEl;
    handleEl = document.getElementById('mgTopChromeHandle');
    if (!handleEl) {
      handleEl = document.createElement('button');
      handleEl.id = 'mgTopChromeHandle';
      handleEl.type = 'button';
      handleEl.setAttribute('aria-label', 'إظهار الشريط العلوي');
      handleEl.title = 'اسحب 20% للأسفل أو اضغط لإظهار الشريط العلوي';
      handleEl.innerHTML = '<span></span>';
      handleEl.addEventListener('click', () => {
        if (isStickyMode()) {
          const sy = window.pageYOffset || document.documentElement.scrollTop || 0;
          if (sy > lastChromeHeight) setStickyState(true, false, false);
          else setStickyState(false, false, false);
        } else {
          setHidden(false);
        }
      });
      const host = document.querySelector('.mobile-app-wrapper, .main');
      if (host && !isStickyMode()) {
        host.appendChild(handleEl);
      } else {
        handleEl.classList.add('is-fixed');
        document.body.appendChild(handleEl);
      }
    }
    return handleEl;
  }

  function ensureEdgePill() {
    if (edgePillEl && document.body.contains(edgePillEl)) return edgePillEl;
    edgePillEl = document.getElementById('mgEdgeBackPill');
    if (!edgePillEl) {
      edgePillEl = document.createElement('div');
      edgePillEl.id = 'mgEdgeBackPill';
      edgePillEl.setAttribute('aria-hidden', 'true');
      document.body.appendChild(edgePillEl);
    }
    return edgePillEl;
  }

  function syncHeight() {
    if (!hasTopChrome) return;
    if (!chromeEl) chromeEl = ensureChromeWrapper();
    if (!chromeEl) return;
    const h = Math.ceil(chromeEl.offsetHeight || chromeEl.getBoundingClientRect().height || 0);
    if (h > 20) {
      lastChromeHeight = h;
      document.documentElement.style.setProperty('--mg-top-chrome-h', h + 'px');
      if (slotEl) slotEl.style.setProperty('--mg-top-chrome-h', h + 'px');
      const wrap = chromeEl.parentElement;
      if (wrap) wrap.style.setProperty('--mg-top-chrome-h', h + 'px');
    }
  }

  function isOverlayOrMenuOpen() {
    const themeDrawer = document.getElementById('suiteQuickThemeDrawer');
    if (themeDrawer && !themeDrawer.classList.contains('hidden')) return true;
    const langPop = document.getElementById('mobileLangPop');
    if (langPop && langPop.style.display === 'flex') return true;
    const ae = document.activeElement;
    if (ae && chromeEl && chromeEl.contains(ae) && /^(INPUT|TEXTAREA|SELECT)$/.test(ae.tagName)) return true;
    return false;
  }

  function isIgnoredContainer(el) {
    if (!el || el === window || el === document || el === document.documentElement || el === document.body) return false;
    if (!el.closest) return false;
    return Boolean(el.closest(
      '#mgMobileTopChrome, nav.app-bottom-nav, .rail, .dock, .hscroll, .switcher, .nav6, .nav5, .bnav, ' +
      '.modal-backdrop, .modal, #mgBourseCtrlModal, #mgMobileFxModal, #mgUltimate2027Modal, ' +
      '#mgBiModal, #saytara-official-hub-modal, #omniSuggestions, #suiteQuickThemeDrawer, #mobileLangPop, #v14Numpad'
    ));
  }

  function hasHorizontalScrollableAncestor(startEl) {
    let el = startEl;
    while (el && el !== document.body && el !== document.documentElement) {
      if (el.scrollWidth > el.clientWidth + 10) {
        const ox = window.getComputedStyle(el).overflowX;
        if (ox === 'auto' || ox === 'scroll') return true;
      }
      el = el.parentElement;
    }
    return false;
  }

  function getPrimaryScroller() {
    return document.querySelector('main.app-main-content, main.canvas');
  }

  function getScrollerTop(sc) {
    if (!sc || sc === window || sc === document || sc === document.scrollingElement || sc === document.documentElement || sc === document.body) {
      return window.pageYOffset || document.documentElement.scrollTop || 0;
    }
    return sc.scrollTop || 0;
  }

  function rebaselineScrollers() {
    const main = getPrimaryScroller();
    if (main) lastYMap.set(main, main.scrollTop || 0);
    lastYMap.set(window, window.pageYOffset || document.documentElement.scrollTop || 0);
  }

  // Sticky-Slot state machine (zero blank holes, zero layout jump)
  function setStickyState(nextDetached, nextHidden, instant) {
    if (!hasTopChrome || !chromeEl) return;
    if (nextHidden && isOverlayOrMenuOpen()) return;
    if (nextDetached === detached && nextHidden === hidden) return;

    if (instant) {
      document.documentElement.classList.add('mg-top-chrome-no-anim');
    }
    if (!detached && nextDetached) syncHeight();

    detached = nextDetached;
    hidden = nextHidden;
    downAccum = 0;
    upAccum = 0;
    lockUntil = instant ? (Date.now() + 60) : (Date.now() + ANIM_LOCK_MS);

    document.documentElement.classList.toggle('mg-top-chrome-detached', detached);
    document.documentElement.classList.toggle('mg-top-chrome-hidden', hidden);

    if (instant) {
      // Force layout flush before re-enabling transitions so detach/dock has zero slide glitch
      void chromeEl.offsetHeight;
      requestAnimationFrame(() => {
        document.documentElement.classList.remove('mg-top-chrome-no-anim');
      });
    } else {
      setTimeout(() => {
        rebaselineScrollers();
        if (!hidden) syncHeight();
      }, ANIM_LOCK_MS + 20);
    }
  }

  function setHidden(next) {
    if (!hasTopChrome) return;
    if (!chromeEl) chromeEl = ensureChromeWrapper();
    if (!chromeEl) return;

    if (isStickyMode()) {
      const sy = window.pageYOffset || document.documentElement.scrollTop || 0;
      if (next) {
        if (sy >= Math.max(20, lastChromeHeight - 4)) {
          setStickyState(true, true, false);
        }
      } else {
        if (sy > lastChromeHeight) setStickyState(true, false, false);
        else setStickyState(false, false, false);
      }
      return;
    }

    if (next && isOverlayOrMenuOpen()) return;
    if (next === hidden) return;
    if (next) syncHeight();
    hidden = next;
    downAccum = 0;
    upAccum = 0;
    lockUntil = Date.now() + ANIM_LOCK_MS;
    document.documentElement.classList.toggle('mg-top-chrome-hidden', hidden);
    setTimeout(() => {
      rebaselineScrollers();
      if (!hidden) syncHeight();
    }, ANIM_LOCK_MS + 20);
  }

  // ── 1. Scroll Listener (Golden Intent Rule + Zero-CLS Sticky-Slot Docking) ──
  function onScroll(ev) {
    if (!hasTopChrome) return;
    const tgt = ev && ev.target;
    const isWin = !tgt || tgt === document || tgt === document.documentElement || tgt === document.body || tgt === window;
    if (!isWin && isIgnoredContainer(tgt)) return;

    let key, scrollY, maxScroll;
    if (isWin) {
      key = window;
      scrollY = window.pageYOffset || document.documentElement.scrollTop || 0;
      maxScroll = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
    } else {
      if (tgt.scrollHeight <= tgt.clientHeight + 8) return;
      key = tgt;
      scrollY = tgt.scrollTop || 0;
      maxScroll = Math.max(0, tgt.scrollHeight - tgt.clientHeight);
    }

    const prevY = lastYMap.has(key) ? lastYMap.get(key) : scrollY;
    lastYMap.set(key, scrollY);

    // ── Zero-CLS Sticky-Slot boundary management for window-scrolled pages ──
    if (isStickyMode() && isWin) {
      const h = Math.max(40, lastChromeHeight);
      if (!detached && scrollY >= h + 4) {
        // Header has scrolled 1:1 naturally past the top edge -> silently detach off-screen (zero visible jump!)
        setStickyState(true, true, true);
        return;
      }
      if (detached && hidden && scrollY <= h) {
        // Scrolling back up into header's natural top slot -> silently re-dock so header glides in with zero blank hole!
        setStickyState(false, false, true);
        return;
      }
      if (detached && !hidden && scrollY <= 2) {
        // Overlay header reached exact top of page -> dock cleanly into flow
        setStickyState(false, false, true);
        return;
      }
    }

    if (Date.now() < lockUntil) return;

    const dy = scrollY - prevY;
    if (Math.abs(dy) < 1) return;

    const hidePx = getHideThresholdPx();
    const showPx = getShowThresholdPx();

    if (dy > 0) {
      // Scrolling down / swiping content UP -> hide top chrome smoothly
      upAccum = 0;
      downAccum += dy;
      if (isStickyMode()) {
        if (detached && !hidden && downAccum >= hidePx) {
          setStickyState(true, true, false);
        }
      } else if (!hidden && maxScroll > 20 && scrollY >= Math.min(20, hidePx) && downAccum >= hidePx) {
        setHidden(true);
      }
    } else {
      // Scrolling up / moving content DOWN -> strict Golden 20% single-gesture rule
      downAccum = 0;
      const inTouchOrMomentum = isTouching || (Date.now() - lastTouchEndTime < 650);

      if (inTouchOrMomentum) {
        const effStartY = isTouching ? touchStartScrollY : lastGestureStartScrollY;
        const effPull = isTouching ? touchPullDownAccum : lastGesturePullDown;
        if (hidden && scrollY <= 2 && prevY > 2 && effStartY > 40 && effPull >= getTopArrivalPullPx()) {
          setHidden(false);
        }
        return;
      }

      // Non-touch (mouse wheel / scrollbar / keyboard): require 20% continuous scroll within idle window
      upAccum += -dy;
      if (wheelIdleTimer) clearTimeout(wheelIdleTimer);
      wheelIdleTimer = setTimeout(() => { upAccum = 0; }, WHEEL_IDLE_RESET_MS);

      if (hidden && (upAccum >= showPx || (scrollY <= 2 && prevY > 24))) {
        setHidden(false);
      }
    }
  }

  // ── 2. Touch Engine: Single-Gesture 20% Show + ~4.5% Hide + Safe Visual Edge-Swipe Back ──
  let touchLastY = null;
  let touchLastX = null;
  let touchStartX = null;
  let touchStartY = null;
  let touchStartScrollY = 0;
  let touchPullDownAccum = 0;
  let touchPushUpAccum = 0;
  let lastGestureStartScrollY = 0;
  let lastGesturePullDown = 0;
  let touchTargetScroller = null;

  // Edge-Swipe Back state
  let edgeSide = null;       // 'left' | 'right' | null
  let edgeActive = false;    // locked into horizontal back gesture
  let edgeCanceled = false;
  let edgeReady = false;

  function findVerticalScroller(startEl) {
    let el = startEl;
    while (el && el !== document.body && el !== document.documentElement) {
      if (el.scrollHeight > el.clientHeight + 16) {
        const oy = window.getComputedStyle(el).overflowY;
        if (oy === 'auto' || oy === 'scroll') return el;
      }
      el = el.parentElement;
    }
    return getPrimaryScroller() || document.scrollingElement || document.documentElement;
  }

  function isElementVisible(el) {
    if (!el) return false;
    if (el.classList.contains('hidden')) return false;
    const cs = window.getComputedStyle(el);
    return cs.display !== 'none' && cs.visibility !== 'hidden' && cs.opacity !== '0';
  }

  function isPublicCustomerPortal() {
    const qs = (window.location.search || '').toLowerCase();
    if (qs.includes('mode=catalog') || qs.includes('customer_qr=1')) return true;
    // Also verify whether a staff dashboard link or auth token exists
    const hasHomeLink = Boolean(document.querySelector('a[href*="mobile-dashboard.php"], a[href*="mobile-suite"]'));
    let hasStaffToken = false;
    try { hasStaffToken = Boolean(localStorage.getItem('authToken') || localStorage.getItem('saas_token')); } catch (_) {}
    return !hasHomeLink && !hasStaffToken;
  }

  function getActiveSubPageOrModalState() {
    // 1. Popovers & custom drawers
    const langPop = document.getElementById('mobileLangPop');
    if (langPop && langPop.style.display === 'flex') return 'popover';
    const themeDrawer = document.getElementById('suiteQuickThemeDrawer');
    if (themeDrawer && !themeDrawer.classList.contains('hidden')) return 'popover';
    const customModals = ['mgBourseCtrlModal', 'mgMobileFxModal', 'mgUltimate2027Modal', 'mgBiModal', 'saytara-official-hub-modal'];
    for (const id of customModals) {
      const m = document.getElementById(id);
      if (isElementVisible(m)) return 'customModal:' + id;
    }
    // 2. Suite engines & safe invoice modals
    if (window.AccountsListEngine && window.AccountsListEngine.isOpen) return 'accountsEngine';
    if (window.ItemSelectorSheet && window.ItemSelectorSheet.isOpen) return 'itemSelector';
    if (window.SuiteFXManager && window.SuiteFXManager.isOpen) return 'fxManager';
    if (window.SafeInvoiceGuard && window.SafeInvoiceGuard.activeModalId) {
      const sm = document.getElementById(window.SafeInvoiceGuard.activeModalId);
      if (isElementVisible(sm)) return 'safeInvoice';
    }
    const openModalEl = document.querySelector('.modal-backdrop:not(.hidden), [id^="modalOp"]:not(.hidden), .glass-base-modal:not(.hidden), .modal.open');
    if (isElementVisible(openModalEl)) return 'modal';

    // 3. Non-home tab in Mobile Suite / Rail Pro / Fintech Cards
    const dash = document.getElementById('pageDashboard');
    if (dash && dash.classList.contains('hidden')) return 'suiteTab';
    if (window.S && typeof window.S.sec === 'string' && window.S.sec !== 'home' && typeof window.go === 'function') return 'railSec';
    if (window.F && typeof window.F.t === 'string' && window.F.t !== 'wallet' && typeof window.tab === 'function') return 'fintechTab';

    // 4. Standalone staff sub-screen (skip public customer catalog/QR portals)
    const p = (window.location.pathname || '').toLowerCase();
    const isMainHub = /(mobile-dashboard\.php|mobile-suite\.(html|php)|mobile_erp_global_suite\.php|mobile-rail-pro\.php|mobile-fintech-cards\.php)$/.test(p);
    if (!isMainHub && !isPublicCustomerPortal()) return 'subScreen';

    // 5. On main home or public portal with top chrome hidden -> edge swipe reveals top chrome safely
    if (hasTopChrome && hidden) return 'revealChrome';
    return null;
  }

  function hasUnsavedVisibleInput() {
    const dirtyEls = document.querySelectorAll('[data-mg-dirty="1"]');
    for (let i = 0; i < dirtyEls.length; i++) {
      const el = dirtyEls[i];
      if (isElementVisible(el) && String(el.value || '').trim() !== '') return true;
    }
    return false;
  }

  function performSmartBack() {
    const state = getActiveSubPageOrModalState();
    if (!state) return false;

    if (state === 'popover') {
      const lp = document.getElementById('mobileLangPop');
      if (lp && lp.style.display === 'flex') { lp.style.display = 'none'; return true; }
      const td = document.getElementById('suiteQuickThemeDrawer');
      if (td && !td.classList.contains('hidden')) { td.classList.add('hidden'); return true; }
    }
    if (state.startsWith('customModal:')) {
      const m = document.getElementById(state.slice(12));
      if (m) {
        const closeBtn = m.querySelector('[data-close], .close, #m-saytara-close');
        if (closeBtn) closeBtn.click();
        else m.style.display = 'none';
        return true;
      }
    }
    if (state === 'accountsEngine' && window.AccountsListEngine) {
      window.AccountsListEngine.hide();
      return true;
    }
    if (state === 'itemSelector' && window.ItemSelectorSheet) {
      window.ItemSelectorSheet.hide();
      return true;
    }
    if (state === 'fxManager' && window.SuiteFXManager) {
      window.SuiteFXManager.closeModal();
      return true;
    }
    if (state === 'safeInvoice' && window.SafeInvoiceGuard) {
      const id = window.SafeInvoiceGuard.activeModalId;
      if (window.SafeInvoiceGuard.hasUnsavedChanges && typeof window.SafeInvoiceGuard.showExitConfirmation === 'function') {
        window.SafeInvoiceGuard.showExitConfirmation(id);
      } else if (typeof window.SafeInvoiceGuard.forceClose === 'function') {
        window.SafeInvoiceGuard.forceClose(id);
      }
      return true;
    }
    if (state === 'modal') {
      const openModalEl = document.querySelector('.modal-backdrop:not(.hidden), [id^="modalOp"]:not(.hidden), .glass-base-modal:not(.hidden), .modal.open');
      if (openModalEl) {
        if (openModalEl.id && typeof window.closeModal === 'function') {
          window.closeModal(openModalEl.id);
        } else {
          openModalEl.classList.remove('open');
          openModalEl.classList.add('hidden');
        }
        return true;
      }
    }
    if (state === 'suiteTab' && typeof window.switchTab === 'function') {
      window.switchTab('dashboard');
      setHidden(false);
      return true;
    }
    if (state === 'railSec' && typeof window.go === 'function') {
      window.go('home');
      setHidden(false);
      return true;
    }
    if (state === 'fintechTab' && typeof window.tab === 'function') {
      window.tab('wallet');
      setHidden(false);
      return true;
    }
    if (state === 'subScreen') {
      // Loss-aversion guard: confirm if user typed unsaved values into a visible input/textarea
      if (hasUnsavedVisibleInput() && !window.confirm('لديك بيانات مدخلة لم تُحفظ بعد — هل تريد الرجوع للشاشة الرئيسية؟')) {
        return false;
      }
      const homeLink = document.querySelector('a[href*="mobile-dashboard.php"]');
      if (homeLink && homeLink.getAttribute('href')) {
        window.location.href = homeLink.getAttribute('href');
      } else if (window.history.length > 1 && document.referrer && document.referrer.indexOf(window.location.origin) === 0) {
        window.history.back();
      } else {
        window.location.href = 'mobile-dashboard.php';
      }
      return true;
    }
    if (state === 'revealChrome') {
      setHidden(false);
      return true;
    }
    return false;
  }

  function hideEdgePill() {
    if (!edgePillEl) return;
    edgePillEl.style.opacity = '0';
    edgePillEl.style.transform = 'translate3d(0, -50%, 0) scale(0.65)';
    edgePillEl.classList.remove('is-ready');
  }

  function updateEdgePill(side, dragPx, commitPx) {
    const pill = ensureEdgePill();
    const ratio = Math.min(1, Math.max(0, dragPx / commitPx));
    const offset = Math.min(54, Math.round(dragPx * 0.45));
    const readyNow = ratio >= 1;
    if (readyNow && !edgeReady && navigator.vibrate) {
      try { navigator.vibrate(12); } catch (_) {}
    }
    edgeReady = readyNow;
    pill.textContent = side === 'left' ? '→' : '←';
    pill.style.left = side === 'left' ? '6px' : 'auto';
    pill.style.right = side === 'right' ? '6px' : 'auto';
    const tx = side === 'left' ? offset : -offset;
    pill.style.opacity = String(Math.min(0.96, 0.25 + ratio * 0.75));
    pill.style.transform = `translate3d(${tx}px, -50%, 0) scale(${(0.75 + ratio * 0.28).toFixed(3)})`;
    pill.classList.toggle('is-ready', readyNow);
  }

  function onTouchStart(ev) {
    if (!ev.touches || ev.touches.length !== 1) return;
    const t = ev.touches[0];
    isTouching = true;
    touchStartX = t.clientX;
    touchStartY = t.clientY;
    touchLastX = t.clientX;
    touchLastY = t.clientY;
    touchPullDownAccum = 0;
    touchPushUpAccum = 0;

    // Reset edge-swipe state
    edgeSide = null;
    edgeActive = false;
    edgeCanceled = false;
    edgeReady = false;

    const tgt = ev.target;
    const tag = tgt && tgt.tagName ? tgt.tagName : '';
    const isField = /^(INPUT|TEXTAREA|SELECT)$/.test(tag);

    // Safe Edge Zone check for Visual Edge-Swipe Back (works on all hubs, sub-apps, and modals)
    const vw = getVw();
    if (!isField && !hasHorizontalScrollableAncestor(tgt) && !(tgt && tgt.closest && tgt.closest('#mgMobileBourseWrap, #v14Numpad'))) {
      if (t.clientX <= EDGE_ZONE_PX && getActiveSubPageOrModalState()) {
        edgeSide = 'left';
      } else if (t.clientX >= vw - EDGE_ZONE_PX && getActiveSubPageOrModalState()) {
        edgeSide = 'right';
      }
    }

    if (!hasTopChrome || isIgnoredContainer(tgt)) {
      touchLastY = null;
      touchTargetScroller = null;
      touchStartScrollY = 0;
      return;
    }

    touchTargetScroller = findVerticalScroller(tgt);
    touchStartScrollY = getScrollerTop(touchTargetScroller);
  }

  function onTouchMove(ev) {
    if (!ev.touches || ev.touches.length !== 1) return;
    const curY = ev.touches[0].clientY;
    const curX = ev.touches[0].clientX;

    // ── A. Safe Visual Edge-Swipe Back ──
    if (edgeSide && !edgeCanceled && touchStartX !== null && touchStartY !== null) {
      const totalDx = curX - touchStartX;
      const totalDy = curY - touchStartY;
      const inwardDx = edgeSide === 'left' ? totalDx : -totalDx;

      if (!edgeActive) {
        if (Math.abs(totalDy) > 16 && Math.abs(totalDy) * EDGE_HORIZ_RATIO > Math.abs(totalDx)) {
          edgeCanceled = true;
        } else if (inwardDx >= 14 && inwardDx > Math.abs(totalDy) * EDGE_HORIZ_RATIO) {
          edgeActive = true;
        }
      }

      if (edgeActive) {
        const commitPx = Math.max(EDGE_MIN_COMMIT_PX, Math.round(getVw() * EDGE_COMMIT_PCT));
        if (inwardDx <= 4) {
          edgeReady = false;
          hideEdgePill();
        } else {
          updateEdgePill(edgeSide, inwardDx, commitPx);
        }
        return;
      }
    }

    // ── B. Vertical Single-Gesture Top Chrome Hide / 20% Show ──
    if (!hasTopChrome || touchLastY === null) return;
    const stepY = curY - touchLastY; // > 0 = pulling finger DOWN; < 0 = pushing finger UP
    const stepX = Math.abs(curX - touchLastX);
    touchLastY = curY;
    touchLastX = curX;

    if (Date.now() < lockUntil) {
      touchPullDownAccum = 0;
      touchPushUpAccum = 0;
      return;
    }
    if (stepX > Math.abs(stepY) * 1.35 || Math.abs(stepY) < 0.5) return;

    if (stepY > 0) {
      // Pulling finger DOWN ("السحب لأسفل"): require continuous 20% of viewport height in ONE gesture
      touchPushUpAccum = 0;
      touchPullDownAccum += stepY;

      if (hidden) {
        const showPx = getShowThresholdPx();
        const scTop = getScrollerTop(touchTargetScroller);
        const arrivedAtTop = (touchStartScrollY > 40 && scTop <= 2 && touchPullDownAccum >= getTopArrivalPullPx());
        if (touchPullDownAccum >= showPx || arrivedAtTop) {
          touchPullDownAccum = 0;
          setHidden(false);
        }
      }
    } else {
      // Pushing finger UP ("الرفع لأعلى"): immediately reset downward pull accumulator & hide cleanly
      touchPullDownAccum = 0;
      touchPushUpAccum += -stepY;
      if (!hidden && touchPushUpAccum >= getHideThresholdPx()) {
        if (isStickyMode()) {
          // Only hide via slide when detached (scrolled past top slot); otherwise native 1:1 scroll hides it
          if (detached) {
            touchPushUpAccum = 0;
            setStickyState(true, true, false);
          }
        } else {
          touchPushUpAccum = 0;
          setHidden(true);
        }
      }
    }
  }

  function onTouchEnd() {
    isTouching = false;
    lastTouchEndTime = Date.now();

    if (edgeActive) {
      const shouldCommit = edgeReady;
      hideEdgePill();
      edgeSide = null;
      edgeActive = false;
      edgeCanceled = false;
      edgeReady = false;
      if (shouldCommit) {
        performSmartBack();
      }
    } else {
      edgeSide = null;
      edgeCanceled = false;
      edgeReady = false;
    }

    // Snapshot for inertial top-of-page arrival only; single-gesture touch accumulators ALWAYS reset on finger lift
    lastGestureStartScrollY = touchStartScrollY;
    lastGesturePullDown = touchPullDownAccum;

    touchLastY = null;
    touchLastX = null;
    touchStartX = null;
    touchStartY = null;
    touchStartScrollY = 0;
    touchPullDownAccum = 0;
    touchPushUpAccum = 0;
    touchTargetScroller = null;
  }

  function onWheel(ev) {
    if (!hasTopChrome) return;
    if (Date.now() < lockUntil) return;
    if (isIgnoredContainer(ev.target)) return;

    if (ev.deltaY < -1) {
      downAccum = 0;
      upAccum += -ev.deltaY;
      if (wheelIdleTimer) clearTimeout(wheelIdleTimer);
      wheelIdleTimer = setTimeout(() => { upAccum = 0; }, WHEEL_IDLE_RESET_MS);
      if (hidden && upAccum >= getShowThresholdPx()) {
        upAccum = 0;
        setHidden(false);
      }
    } else if (ev.deltaY > 1) {
      upAccum = 0;
      downAccum += ev.deltaY;
      if (wheelIdleTimer) clearTimeout(wheelIdleTimer);
      wheelIdleTimer = setTimeout(() => { downAccum = 0; }, WHEEL_IDLE_RESET_MS);
      if (!hidden && downAccum >= getHideThresholdPx()) {
        if (isStickyMode()) {
          if (detached) { downAccum = 0; setStickyState(true, true, false); }
        } else {
          downAccum = 0;
          setHidden(true);
        }
      }
    }
  }

  // ── 3. Lightweight Loss-Aversion Dirty Input Tracker (for Sub-Apps) ──
  function installDirtyFormTracker() {
    document.addEventListener('input', (ev) => {
      const el = ev.target;
      if (!el || !/^(INPUT|TEXTAREA)$/.test(el.tagName)) return;
      if (el.type === 'search' || el.type === 'checkbox' || el.type === 'radio' || el.type === 'hidden') return;
      const meta = ((el.id || '') + ' ' + (el.name || '') + ' ' + (el.placeholder || '')).toLowerCase();
      if (/search|filter|query|بحث|فلتر/.test(meta)) return;
      if (String(el.value || '').trim() !== '') el.setAttribute('data-mg-dirty', '1');
      else el.removeAttribute('data-mg-dirty');
    }, true);

    document.addEventListener('submit', () => {
      document.querySelectorAll('[data-mg-dirty="1"]').forEach((el) => el.removeAttribute('data-mg-dirty'));
    }, true);
  }

  // ── 4. Hardware Back (`popstate`) Tab Integration for Mobile Suite ──
  function installTabBackHistoryBridge() {
    const dash = document.getElementById('pageDashboard');
    if (!dash) return;
    let tabHistoryPushed = false;

    const wrapSwitchTab = () => {
      if (typeof window.switchTab !== 'function' || window.switchTab.__mgGoldenWrapped) return;
      const orig = window.switchTab;
      const wrapped = function (tabId) {
        const res = orig.apply(this, arguments);
        if (hidden) setHidden(false);
        if (tabId && tabId !== 'dashboard' && !tabHistoryPushed) {
          try {
            history.pushState({ mgSuiteTab: tabId }, '', window.location.href);
            tabHistoryPushed = true;
          } catch (_) {}
        } else if (tabId === 'dashboard') {
          tabHistoryPushed = false;
        }
        return res;
      };
      wrapped.__mgGoldenWrapped = true;
      window.switchTab = wrapped;
    };

    wrapSwitchTab();
    setTimeout(wrapSwitchTab, 400);
    setTimeout(wrapSwitchTab, 1200);

    window.addEventListener('popstate', () => {
      setTimeout(() => {
        const openModal = document.querySelector('.modal-backdrop:not(.hidden), [id^="modalOp"]:not(.hidden), .glass-base-modal:not(.hidden)');
        if (openModal && isElementVisible(openModal)) return;
        if (dash.classList.contains('hidden') && typeof window.switchTab === 'function') {
          tabHistoryPushed = false;
          window.switchTab('dashboard');
          setHidden(false);
        }
      }, 0);
    });
  }

  function init() {
    injectStyles();
    installDirtyFormTracker();

    // Always enable Safe Visual Edge-Swipe Back (including Category 2 bottom-nav screens without sticky headers)
    document.addEventListener('touchstart', onTouchStart, { passive: true });
    document.addEventListener('touchmove', onTouchMove, { passive: true });
    document.addEventListener('touchend', onTouchEnd, { passive: true });
    document.addEventListener('touchcancel', onTouchEnd, { passive: true });

    // Enable Golden Top Chrome Auto-Hide when a supported header exists
    if (ensureChromeWrapper()) {
      hasTopChrome = true;
      ensureHandle();
      syncHeight();
      rebaselineScrollers();
      installTabBackHistoryBridge();

      if ('ResizeObserver' in window) {
        try {
          const ro = new ResizeObserver(() => syncHeight());
          ro.observe(chromeEl);
        } catch (_) {}
      }

      chromeEl.addEventListener('transitionend', (ev) => {
        if (ev.target === chromeEl && (ev.propertyName === 'margin-top' || ev.propertyName === 'transform')) {
          rebaselineScrollers();
          if (!hidden) syncHeight();
        }
      }, { passive: true });

      document.addEventListener('scroll', onScroll, { passive: true, capture: true });
      window.addEventListener('scroll', onScroll, { passive: true });
      document.addEventListener('wheel', onWheel, { passive: true });
      window.addEventListener('resize', syncHeight, { passive: true });
      window.addEventListener('orientationchange', () => setTimeout(syncHeight, 150), { passive: true });

      // Restore top chrome cleanly when switching bottom/side navigation tabs
      document.addEventListener('click', (ev) => {
        const navHit = ev.target && ev.target.closest && ev.target.closest('nav.app-bottom-nav, .rail-btn, .dk-btn');
        if (navHit && hidden) setHidden(false);
      }, true);

      setTimeout(syncHeight, 350);
      setTimeout(syncHeight, 1400);
    }
    // Bootstrap Action Bridge, Wave 1 (UX/Auto-Draft), Wave 2 (Biometric), Wave 3 (Voice) & 7-Pillar Guardian HUD
    const waveMods = [
      ['mobile-actions-bridge-2027.js', 'js/mobile-actions-bridge-2027.js?v=2027_12_26_g7'],
      ['mobile-worldclass-suite-2027.js', 'js/mobile-worldclass-suite-2027.js?v=2027_12_26_g7'],
      ['sovereign-biometric-guard-2027.js', 'js/sovereign-biometric-guard-2027.js?v=2027_12_26_g7'],
      ['mobile-voice-command-2027.js', 'js/mobile-voice-command-2027.js?v=2027_12_26_g7'],
      ['sovereign-guardian-hud-2027.js', 'js/sovereign-guardian-hud-2027.js?v=2027_12_26_g7']
    ];
    waveMods.forEach(([needle, src]) => {
      if (!document.querySelector('script[src*="' + needle + '"]')) {
        const s = document.createElement('script');
        s.src = src;
        s.defer = true;
        document.body.appendChild(s);
      }
    });
  }

  window.MgMobileTopChrome = {
    syncHeight,
    show: () => setHidden(false),
    hide: () => setHidden(true),
    isHidden: () => hidden,
    smartBack: performSmartBack,
    setErgonomicsProfile: (prof) => {
      if (prof && [0.15, 0.20, 0.25].includes(Number(prof.reveal_pct))) {
        showViewportPct = Number(prof.reveal_pct);
      }
      if (handleEl) {
        const pct = Math.round(showViewportPct * 100);
        handleEl.title = 'اسحب ' + pct + '% للأسفل أو اضغط لإظهار الشريط العلوي';
      }
    },
    clearDirtyFlags: () => {
      document.querySelectorAll('[data-mg-dirty="1"]').forEach((el) => el.removeAttribute('data-mg-dirty'));
    },
    getThresholds: () => ({
      showPct: showViewportPct,
      showPx: getShowThresholdPx(),
      hidePct: HIDE_VIEWPORT_PCT,
      hidePx: getHideThresholdPx()
    })
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
  else init();
})();
