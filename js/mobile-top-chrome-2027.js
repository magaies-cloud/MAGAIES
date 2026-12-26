/**
 * AL-SAYTARA ERP 2027 — Mobile Compact Top Chrome & Smart Auto-Hide Engine
 * - Unifies Header + Bourse Ticker inside #mgMobileTopChrome across all 4 Mobile UIs
 *   (Classic, Zen Global, Side-Rail Pro, Fintech Cards).
 * - Smoothly hides the top zone (Header + Bourse) when scrolling down / swiping up
 *   ("الطلوع لأعلى") to maximize usable screen space.
 * - Instantly reveals it on a slight pull-down / upward scroll ("السحب لتحت قليلاً")
 *   or 1-tap on the subtle top grabber handle, with zero reflow jitter or oscillation.
 */
(function () {
  'use strict';
  if (window.MgMobileTopChrome) return;

  const HIDE_SCROLL_MIN = 14;
  const HIDE_DOWN_DELTA = 10;
  const SHOW_UP_DELTA = 6;
  const TOUCH_SHOW_DELTA = 10;
  const TOUCH_HIDE_DELTA = 20;
  const ANIM_LOCK_MS = 270;

  let chromeEl = null;
  let handleEl = null;
  let hidden = false;
  let lockUntil = 0;
  let downAccum = 0;
  let upAccum = 0;
  let lastHeight = 106;
  const lastYMap = new WeakMap();

  function injectStyles() {
    if (document.getElementById('mgTopChromeAutoHideCss')) return;
    const st = document.createElement('style');
    st.id = 'mgTopChromeAutoHideCss';
    st.textContent = `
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
      #mgMobileTopChrome > header.app-main-header {
        position: relative !important;
        top: auto !important;
      }
      html.mg-top-chrome-hidden #mgMobileTopChrome {
        margin-top: calc((var(--mg-top-chrome-h, 106px) + 2px) * -1) !important;
        opacity: 0 !important;
        pointer-events: none !important;
      }
      html.mg-top-chrome-hidden main.app-main-content,
      html.mg-top-chrome-hidden main.canvas {
        padding-top: max(env(safe-area-inset-top, 0px), 4px) !important;
      }

      /* Window-scroll Sticky Mode (Fintech Cards & Short Landscape Viewports) */
      #mgMobileTopChrome.mg-top-chrome-sticky {
        position: sticky !important;
        top: 0 !important;
        z-index: 35 !important;
        width: 100% !important;
        transform: translate3d(0, 0, 0);
        transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.18s ease !important;
        will-change: transform, opacity;
      }
      html.mg-top-chrome-hidden #mgMobileTopChrome.mg-top-chrome-sticky {
        margin-top: 0 !important;
        transform: translate3d(0, calc(-100% - 4px), 0) !important;
        opacity: 0 !important;
        pointer-events: none !important;
      }
      @media (orientation: landscape) and (max-height: 540px) {
        #mgMobileTopChrome {
          position: sticky !important;
          top: 0 !important;
          transform: translate3d(0, 0, 0);
          transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.18s ease !important;
        }
        html.mg-top-chrome-hidden #mgMobileTopChrome {
          margin-top: 0 !important;
          transform: translate3d(0, calc(-100% - 4px), 0) !important;
        }
      }

      /* Ultra-subtle top edge pull/tap handle visible ONLY while top chrome is hidden */
      #mgTopChromeHandle {
        position: absolute;
        top: max(env(safe-area-inset-top, 0px), 2px);
        left: 50%;
        transform: translate(-50%, -18px);
        z-index: 36;
        padding: 4px 16px 8px;
        background: transparent;
        border: none;
        cursor: pointer;
        opacity: 0;
        pointer-events: none;
        transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.2s ease !important;
        display: flex;
        align-items: center;
        justify-content: center;
      }
      #mgTopChromeHandle.is-fixed {
        position: fixed;
      }
      #mgTopChromeHandle span {
        display: block;
        width: 44px;
        height: 4px;
        border-radius: 999px;
        background: rgba(148, 163, 184, 0.65);
        box-shadow: 0 1px 6px rgba(0, 0, 0, 0.35);
      }
      html[data-theme-mode="light"] #mgTopChromeHandle span,
      html[data-mode="light"] #mgTopChromeHandle span {
        background: rgba(15, 23, 42, 0.45);
      }
      html.mg-top-chrome-hidden #mgTopChromeHandle {
        opacity: 1;
        pointer-events: auto;
        transform: translate(-50%, 0);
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
      handleEl.setAttribute('aria-label', 'إظهار الشريط العلوي والبورصة');
      handleEl.title = 'اسحب للأسفل أو اضغط لإظهار الشريط العلوي والبورصة';
      handleEl.innerHTML = '<span></span>';
      handleEl.addEventListener('click', () => setHidden(false));
      const host = document.querySelector('.mobile-app-wrapper, .main');
      if (host) {
        host.appendChild(handleEl);
      } else {
        handleEl.classList.add('is-fixed');
        document.body.appendChild(handleEl);
      }
    }
    return handleEl;
  }

  function syncHeight() {
    if (!chromeEl) chromeEl = ensureChromeWrapper();
    if (!chromeEl) return;
    const h = Math.round(chromeEl.offsetHeight || chromeEl.getBoundingClientRect().height || 0);
    if (h > 20) {
      lastHeight = h;
      document.documentElement.style.setProperty('--mg-top-chrome-h', h + 'px');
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
      '#mgMobileTopChrome, nav.app-bottom-nav, .rail, .dock, .hscroll, .switcher, ' +
      '.modal-backdrop, #mgBourseCtrlModal, #mgMobileFxModal, #mgUltimate2027Modal, ' +
      '#mgBiModal, #saytara-official-hub-modal, #omniSuggestions, #suiteQuickThemeDrawer, #mobileLangPop, #v14Numpad'
    ));
  }

  function getPrimaryScroller() {
    return document.querySelector('main.app-main-content, main.canvas');
  }

  function rebaselineScrollers() {
    const main = getPrimaryScroller();
    if (main) lastYMap.set(main, main.scrollTop || 0);
    lastYMap.set(window, window.pageYOffset || document.documentElement.scrollTop || 0);
  }

  function setHidden(next) {
    if (!chromeEl) chromeEl = ensureChromeWrapper();
    if (!chromeEl) return;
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

  function onScroll(ev) {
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

    if (Date.now() < lockUntil) return;

    const dy = scrollY - prevY;
    if (Math.abs(dy) < 1) return;

    if (dy > 0) {
      // Scrolling down / swiping content UP ("الطلوع لأعلى") -> hide top chrome
      upAccum = 0;
      downAccum += dy;
      if (!hidden && maxScroll > 24 && scrollY >= HIDE_SCROLL_MIN && downAccum >= HIDE_DOWN_DELTA) {
        setHidden(true);
      }
    } else {
      // Scrolling up / pulling content DOWN ("السحب لتحت قليلاً") -> show top chrome immediately
      downAccum = 0;
      upAccum += -dy;
      if (hidden && (upAccum >= SHOW_UP_DELTA || scrollY <= 12)) {
        setHidden(false);
      }
    }
  }

  let touchLastY = null;
  let touchLastX = null;
  let touchPullDownAccum = 0;
  let touchPushUpAccum = 0;
  let touchTargetScroller = null;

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

  function onTouchStart(ev) {
    if (!ev.touches || ev.touches.length !== 1) return;
    if (isIgnoredContainer(ev.target)) {
      touchLastY = null;
      return;
    }
    touchLastY = ev.touches[0].clientY;
    touchLastX = ev.touches[0].clientX;
    touchPullDownAccum = 0;
    touchPushUpAccum = 0;
    touchTargetScroller = findVerticalScroller(ev.target);
  }

  function onTouchMove(ev) {
    if (touchLastY === null || !ev.touches || ev.touches.length !== 1) return;
    const curY = ev.touches[0].clientY;
    const curX = ev.touches[0].clientX;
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
      touchPushUpAccum = 0;
      touchPullDownAccum += stepY;
      if (hidden && touchPullDownAccum >= TOUCH_SHOW_DELTA) {
        touchPullDownAccum = 0;
        setHidden(false);
      }
    } else {
      touchPullDownAccum = 0;
      touchPushUpAccum += -stepY;
      if (!hidden && touchPushUpAccum >= TOUCH_HIDE_DELTA) {
        const isSticky = chromeEl && chromeEl.classList.contains('mg-top-chrome-sticky');
        const sc = touchTargetScroller;
        const canScroll = sc && (sc.scrollHeight - sc.clientHeight > 16);
        const curTop = sc ? (sc === document.scrollingElement || sc === document.documentElement ? (window.pageYOffset || sc.scrollTop || 0) : (sc.scrollTop || 0)) : 0;
        if (!isSticky || (canScroll && curTop >= 10)) {
          touchPushUpAccum = 0;
          setHidden(true);
        }
      }
    }
  }

  function onTouchEnd() {
    touchLastY = null;
    touchLastX = null;
    touchPullDownAccum = 0;
    touchPushUpAccum = 0;
    touchTargetScroller = null;
  }

  function onWheel(ev) {
    if (Date.now() < lockUntil) return;
    if (isIgnoredContainer(ev.target)) return;
    if (hidden && ev.deltaY < -4) {
      setHidden(false);
    } else if (!hidden && ev.deltaY > 14 && !(chromeEl && chromeEl.classList.contains('mg-top-chrome-sticky'))) {
      setHidden(true);
    }
  }

  function init() {
    injectStyles();
    if (!ensureChromeWrapper()) return;
    ensureHandle();
    syncHeight();
    rebaselineScrollers();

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

    // Capturing scroll listener catches main.app-main-content, main.canvas, inner lists, and window
    document.addEventListener('scroll', onScroll, { passive: true, capture: true });
    window.addEventListener('scroll', onScroll, { passive: true });
    document.addEventListener('touchstart', onTouchStart, { passive: true });
    document.addEventListener('touchmove', onTouchMove, { passive: true });
    document.addEventListener('touchend', onTouchEnd, { passive: true });
    document.addEventListener('touchcancel', onTouchEnd, { passive: true });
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

  window.MgMobileTopChrome = {
    syncHeight,
    show: () => setHidden(false),
    hide: () => setHidden(true),
    isHidden: () => hidden
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
  else init();
})();
