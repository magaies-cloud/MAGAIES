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

  // ── Sovereign Universal 13-Theme Sales/Purchase 2027 Design DNA + Razor-Sharp Typography + v224 Self-Healer for ALL 25+ Inner Mobile Screens ──
  (function bootUnifiedInnerScreenDesignV224() {
    try {
      if (localStorage.getItem('mg_ui_cache_ver') !== 'v230') {
        localStorage.setItem('mg_ui_cache_ver', 'v230');
        try { sessionStorage.removeItem('mg_sw_reloaded_ts'); } catch (_) {}
        if ('caches' in window) {
          caches.keys().then((ks) => {
            ks.forEach((k) => { if (k.indexOf('v230') === -1) caches.delete(k); });
          }).catch(() => {});
        }
        if ('serviceWorker' in navigator) {
          navigator.serviceWorker.getRegistrations().then((regs) => {
            regs.forEach((r) => {
              const sUrl = (r.active && r.active.scriptURL) || (r.waiting && r.waiting.scriptURL) || (r.installing && r.installing.scriptURL) || '';
              if (sUrl && sUrl.indexOf('sw-live.php') === -1) {
                try { r.unregister(); } catch (_) {}
              }
            });
          }).catch(() => {});
        }
      }
      if ('serviceWorker' in navigator) {
        (window.__mgSwRegPromise = navigator.serviceWorker.register('./sw-live.php?v=2027_01_01_v230', { scope: './', updateViaCache: 'none' }))
          .then((r) => {
            if (r && r.waiting) { try { r.waiting.postMessage({ type: 'SKIP_WAITING' }); } catch (_) {} }
            if (r) r.update().catch(() => {});
          }).catch(() => {});
      }
      const aliases = {
        'warm_cream': 'warm-alabaster', 'ivory': 'warm-alabaster', 'paper-ivory': 'warm-alabaster',
        'ultra_white': 'pure-platinum', 'light': 'pure-platinum', 'exec_gray': 'pearl-platinum',
        'midnight_obsidian': 'midnight-executive', 'dark': 'midnight-executive',
        'obsidian_gold': 'obsidian-gold', 'royal_24k': 'obsidian-gold',
        'emerald_exec': 'emerald-exec', 'emerald-vault': 'emerald-exec',
        'mocha_brown': 'sepia-brown', 'pure_oled': 'obsidian-charcoal', 'slate_twilight': 'twilight-indigo'
      };
      const LIGHT_THEMES = ['warm-alabaster', 'pure-platinum', 'pearl-platinum', 'royal-rose', 'sky-oasis', 'emerald-pearl'];
      // Exact 13-Theme Sales/Purchase 2027 Monochromatic 3-Tier Design DNA (Canvas → Header Crown → Domain Card → Input Field → Net KPI → 3D Keys)
      const SALES_DNA_13 = {
        'midnight-executive': { canvas: '#01030a', hdrBg: 'linear-gradient(135deg,#1d3975 0%,#11234a 58%,#0b1733 100%)', hdrBdr: '#facc15', cardBg: 'linear-gradient(180deg,#091428 0%,#060d1c 100%)', fieldBg: '#122548', bdr: '#38bdf8', txt: '#ffffff', netBg: 'linear-gradient(180deg,#173161 0%,#0e1f40 100%)', netBdr: '#facc15', netTxt: '#fef08a', addBg: 'linear-gradient(180deg,#1d4ed8 0%,#172554 100%)', addBdr: '#93c5fd', addBtm: '#0284c7', addTxt: '#ffffff', keyBg: 'linear-gradient(180deg,#162d57 0%,#0c1a36 100%)', keyBdr: '#7dd3fc', keyBtm: '#0284c7', keyTxt: '#ffffff', oddBg: '#122548', evenBg: '#0b1830', ph: 'rgba(226,232,240,0.72)' },
        'obsidian-gold':      { canvas: '#040301', hdrBg: 'linear-gradient(135deg,#6b4e12 0%,#4a350a 55%,#302205 100%)', hdrBdr: '#fef08a', cardBg: 'linear-gradient(180deg,#241b09 0%,#191306 100%)', fieldBg: '#3d2e10', bdr: '#facc15', txt: '#fef9c3', netBg: 'linear-gradient(180deg,#473611 0%,#2e230a 100%)', netBdr: '#fef08a', netTxt: '#fef9c3', addBg: 'linear-gradient(180deg,#eab308 0%,#a16207 100%)', addBdr: '#fef08a', addBtm: '#ca8a04', addTxt: '#090702', keyBg: 'linear-gradient(180deg,#3b2d12 0%,#221909 100%)', keyBdr: '#facc15', keyBtm: '#ca8a04', keyTxt: '#fef9c3', oddBg: '#3d2e10', evenBg: '#241b09', ph: 'rgba(254,243,199,0.74)' },
        'emerald-exec':       { canvas: '#020806', hdrBg: 'linear-gradient(135deg,#1d5745 0%,#123b2e 58%,#0c271f 100%)', hdrBdr: '#fde68a', cardBg: 'linear-gradient(180deg,#0a201a 0%,#071612 100%)', fieldBg: '#13382d', bdr: '#52b79a', txt: '#ecfdf5', netBg: 'linear-gradient(180deg,#194d3d 0%,#0f3328 100%)', netBdr: '#fde68a', netTxt: '#fef3c7', addBg: 'linear-gradient(180deg,#0d9488 0%,#065f46 100%)', addBdr: '#a7f3d0', addBtm: '#34d399', addTxt: '#ffffff', keyBg: 'linear-gradient(180deg,#164235 0%,#0c261e 100%)', keyBdr: '#6ee7b7', keyBtm: '#0d9488', keyTxt: '#ecfdf5', oddBg: '#13382d', evenBg: '#0a201a', ph: 'rgba(209,250,229,0.72)' },
        'twilight-indigo':    { canvas: '#070a10', hdrBg: 'linear-gradient(135deg,#3b4d6b 0%,#27354c 58%,#1a2436 100%)', hdrBdr: '#fde047', cardBg: 'linear-gradient(180deg,#202c3f 0%,#172130 100%)', fieldBg: '#354764', bdr: '#cbd5e1', txt: '#f8fafc', netBg: 'linear-gradient(180deg,#334155 0%,#1e293b 100%)', netBdr: '#fde047', netTxt: '#fef08a', addBg: 'linear-gradient(180deg,#475569 0%,#334155 100%)', addBdr: '#e2e8f0', addBtm: '#94a3b8', addTxt: '#ffffff', keyBg: 'linear-gradient(180deg,#334155 0%,#1e293b 100%)', keyBdr: '#cbd5e1', keyBtm: '#64748b', keyTxt: '#f8fafc', oddBg: '#384b6a', evenBg: '#243247', ph: 'rgba(226,232,240,0.72)' },
        'sepia-brown':        { canvas: '#080402', hdrBg: 'linear-gradient(135deg,#5e371e 0%,#3f2413 58%,#29160b 100%)', hdrBdr: '#fde68a', cardBg: 'linear-gradient(180deg,#2d190d 0%,#211209 100%)', fieldBg: '#4a2b17', bdr: '#f59e0b', txt: '#fef3c7', netBg: 'linear-gradient(180deg,#422716 0%,#2b180d 100%)', netBdr: '#fde68a', netTxt: '#fef3c7', addBg: 'linear-gradient(180deg,#d97706 0%,#92400e 100%)', addBdr: '#fde68a', addBtm: '#f59e0b', addTxt: '#fffbeb', keyBg: 'linear-gradient(180deg,#3b2314 0%,#24140b 100%)', keyBdr: '#fbbf24', keyBtm: '#b45309', keyTxt: '#fef3c7', oddBg: '#4f2e19', evenBg: '#331d0f', ph: 'rgba(254,243,199,0.74)' },
        'desert-mocha':       { canvas: '#0c0806', hdrBg: 'linear-gradient(135deg,#694b38 0%,#483326 58%,#2f2118 100%)', hdrBdr: '#fed7aa', cardBg: 'linear-gradient(180deg,#33241a 0%,#261a13 100%)', fieldBg: '#523b2c', bdr: '#fdba74', txt: '#ffedd5', netBg: 'linear-gradient(180deg,#4a3528 0%,#33241b 100%)', netBdr: '#fed7aa', netTxt: '#ffedd5', addBg: 'linear-gradient(180deg,#c2410c 0%,#7c2d12 100%)', addBdr: '#fdba74', addBtm: '#ea580c', addTxt: '#fff7ed', keyBg: 'linear-gradient(180deg,#443227 0%,#291e17 100%)', keyBdr: '#fdba74', keyBtm: '#c2410c', keyTxt: '#ffedd5', oddBg: '#573f30', evenBg: '#3a291f', ph: 'rgba(254,243,199,0.74)' },
        'obsidian-charcoal':  { canvas: '#000000', hdrBg: 'linear-gradient(135deg,#3a3a48 0%,#262630 58%,#181820 100%)', hdrBdr: '#fde047', cardBg: 'linear-gradient(180deg,#1e1e26 0%,#16161c 100%)', fieldBg: '#32323e', bdr: '#e4e4e7', txt: '#fafafa', netBg: 'linear-gradient(180deg,#27272a 0%,#18181b 100%)', netBdr: '#fde047', netTxt: '#fef08a', addBg: 'linear-gradient(180deg,#3f3f46 0%,#27272a 100%)', addBdr: '#f4f4f5', addBtm: '#a1a1aa', addTxt: '#ffffff', keyBg: 'linear-gradient(180deg,#27272a 0%,#161618 100%)', keyBdr: '#d4d4d8', keyBtm: '#71717a', keyTxt: '#fafafa', oddBg: '#363644', evenBg: '#22222b', ph: 'rgba(226,232,240,0.72)' },
        'pure-platinum':      { canvas: '#9fb8d8', hdrBg: 'linear-gradient(135deg,#bfd6f2 0%,#a5c3e8 100%)', hdrBdr: '#0c4a6e', cardBg: 'linear-gradient(180deg,#edf4fc 0%,#dfeaf8 100%)', fieldBg: '#ffffff', bdr: '#0f172a', txt: '#020617', netBg: '#ffffff', netBdr: '#047857', netTxt: '#022c22', addBg: 'linear-gradient(180deg,#1e3a8a 0%,#0f172a 100%)', addBdr: '#020617', addBtm: '#020617', addTxt: '#ffffff', keyBg: 'linear-gradient(180deg,#ffffff 0%,#d6e4f5 100%)', keyBdr: '#0f172a', keyBtm: '#020617', keyTxt: '#020617', oddBg: '#ffffff', evenBg: '#e4eef9', ph: 'rgba(15,23,42,0.58)' },
        'pearl-platinum':     { canvas: '#8fa1b8', hdrBg: 'linear-gradient(135deg,#b6c6d9 0%,#9cb0c9 100%)', hdrBdr: '#020617', cardBg: 'linear-gradient(180deg,#e5ecf4 0%,#d4dee9 100%)', fieldBg: '#ffffff', bdr: '#020617', txt: '#020617', netBg: '#ffffff', netBdr: '#020617', netTxt: '#020617', addBg: 'linear-gradient(180deg,#1e293b 0%,#090d16 100%)', addBdr: '#020617', addBtm: '#000000', addTxt: '#fef08a', keyBg: 'linear-gradient(180deg,#ffffff 0%,#cbd5e1 100%)', keyBdr: '#0f172a', keyBtm: '#020617', keyTxt: '#020617', oddBg: '#ffffff', evenBg: '#dce5f0', ph: 'rgba(15,23,42,0.58)' },
        'warm-alabaster':     { canvas: '#cca974', hdrBg: 'linear-gradient(135deg,#dfc08e 0%,#caa46c 100%)', hdrBdr: '#3e2007', cardBg: 'linear-gradient(180deg,#f7ebd4 0%,#ead6b3 100%)', fieldBg: '#ffffff', bdr: '#4a280a', txt: '#1a0b00', netBg: '#ffffff', netBdr: '#3e2007', netTxt: '#140700', addBg: 'linear-gradient(180deg,#7c4a1d 0%,#4a280a 100%)', addBdr: '#2b1402', addBtm: '#1c0b00', addTxt: '#fef08a', keyBg: 'linear-gradient(180deg,#ffffff 0%,#e9d2b0 100%)', keyBdr: '#5a3210', keyBtm: '#2b1402', keyTxt: '#1a0b00', oddBg: '#ffffff', evenBg: '#f1e1c4', ph: 'rgba(74,40,10,0.58)' },
        'royal-rose':         { canvas: '#dfaec0', hdrBg: 'linear-gradient(135deg,#f2c4d6 0%,#e5abc2 100%)', hdrBdr: '#500724', cardBg: 'linear-gradient(180deg,#fff5f8 0%,#fae3ec 100%)', fieldBg: '#ffffff', bdr: '#6b1235', txt: '#2e0214', netBg: '#ffffff', netBdr: '#500724', netTxt: '#2e0214', addBg: 'linear-gradient(180deg,#9d174d 0%,#500724 100%)', addBdr: '#3b0419', addBtm: '#24010e', addTxt: '#fff1f2', keyBg: 'linear-gradient(180deg,#ffffff 0%,#f9d5e4 100%)', keyBdr: '#831843', keyBtm: '#500724', keyTxt: '#2e0214', oddBg: '#ffffff', evenBg: '#fde8f0', ph: 'rgba(107,18,53,0.56)' },
        'sky-oasis':          { canvas: '#a5d4f0', hdrBg: 'linear-gradient(135deg,#bee2f8 0%,#a2d1f0 100%)', hdrBdr: '#082f49', cardBg: 'linear-gradient(180deg,#f2faff 0%,#dff0fc 100%)', fieldBg: '#ffffff', bdr: '#0c4a6e', txt: '#041a2b', netBg: '#ffffff', netBdr: '#082f49', netTxt: '#041a2b', addBg: 'linear-gradient(180deg,#0284c7 0%,#0c4a6e 100%)', addBdr: '#082f49', addBtm: '#041a2b', addTxt: '#ffffff', keyBg: 'linear-gradient(180deg,#ffffff 0%,#d4ecfc 100%)', keyBdr: '#0369a1', keyBtm: '#082f49', keyTxt: '#041a2b', oddBg: '#ffffff', evenBg: '#e4f4fe', ph: 'rgba(12,74,110,0.58)' },
        'emerald-pearl':      { canvas: '#a4d6bc', hdrBg: 'linear-gradient(135deg,#bde8d1 0%,#9fd7ba 100%)', hdrBdr: '#022c22', cardBg: 'linear-gradient(180deg,#f2fcf7 0%,#dcf5e8 100%)', fieldBg: '#ffffff', bdr: '#064e3b', txt: '#011b14', netBg: '#ffffff', netBdr: '#022c22', netTxt: '#011b14', addBg: 'linear-gradient(180deg,#059669 0%,#064e3b 100%)', addBdr: '#022c22', addBtm: '#011710', addTxt: '#ffffff', keyBg: 'linear-gradient(180deg,#ffffff 0%,#cef3e0 100%)', keyBdr: '#047857', keyBtm: '#022c22', keyTxt: '#011b14', oddBg: '#ffffff', evenBg: '#e2f8ec', ph: 'rgba(6,78,59,0.58)' }
      };
      const applySalesDnaToInnerScreen = (forcedTheme) => {
        const ck = (document.cookie.match(/(?:^|;\s*)magaiees_mobile_theme=([^;]+)/) || [])[1];
        let t = forcedTheme || localStorage.getItem('magaiees_mobile_theme') || (ck ? decodeURIComponent(ck) : '') || localStorage.getItem('magaiees_global_theme') || 'midnight-executive';
        if (aliases[t]) t = aliases[t];
        const isLight = LIGHT_THEMES.indexOf(t) !== -1;
        const root = document.documentElement;
        root.setAttribute('data-theme', t);
        root.setAttribute('data-theme-mode', isLight ? 'light' : 'dark');
        root.setAttribute('data-mode', isLight ? 'light' : 'dark');
        const head = document.head || root;
        if (head && !document.getElementById('magaies-ophthalmic-ergo-css') && !document.querySelector('link[href*="ophthalmic-ergonomics-2027.css"]')) {
          const lk = document.createElement('link');
          lk.id = 'magaies-ophthalmic-ergo-css';
          lk.rel = 'stylesheet';
          lk.href = 'css/ophthalmic-ergonomics-2027.css?v=2027_gold_v224';
          head.appendChild(lk);
        }
        if (head && !document.querySelector('link[href*="mobile-light-bold-2027.css"]')) {
          const pal = SALES_DNA_13[t] || SALES_DNA_13['midnight-executive'];
          let st = document.getElementById('mgInnerScreensSalesDnaV224Css');
          if (!st) {
            st = document.createElement('style');
            st.id = 'mgInnerScreensSalesDnaV224Css';
            head.appendChild(st);
          }
          st.textContent = `
            :root {
              --bg:${pal.canvas}; --card:${pal.fieldBg}; --card2:${pal.evenBg}; --surf:${pal.evenBg};
              --inp:${pal.fieldBg}; --bdr:${pal.bdr}; --txt:${pal.txt};
              --bento-canvas-bg:${pal.canvas}; --bento-hdr-bg:${pal.hdrBg}; --bento-hdr-bdr:${pal.hdrBdr};
              --bento-card-bg:${pal.cardBg}; --bento-field-bg:${pal.fieldBg}; --bento-card-bdr:${pal.bdr};
              --pos-net-distinct-bg:${pal.netBg}; --pos-net-distinct-bdr:${pal.netBdr}; --pos-net-distinct-txt:${pal.netTxt};
              --pos-add-btn-bg:${pal.addBg}; --pos-add-btn-bdr:${pal.addBdr}; --pos-add-btn-btm:${pal.addBtm}; --pos-add-btn-txt:${pal.addTxt};
              --pos-key-bg:${pal.keyBg}; --pos-key-bdr:${pal.keyBdr}; --pos-key-btm:${pal.keyBtm}; --pos-key-txt:${pal.keyTxt};
            }
            html body, html body * { text-shadow:none !important; -webkit-text-stroke:0 transparent !important; -webkit-font-smoothing:antialiased !important; text-rendering:geometricPrecision !important; }
            html body { background:${pal.canvas} !important; color:${pal.txt} !important; }
            header.hdr, header.topbar, .top-bar {
              background:${pal.hdrBg} !important;
              border-bottom:2.6px solid ${pal.hdrBdr} !important;
              border-radius:0 0 18px 18px !important;
              box-shadow:0 7px 18px rgba(0,0,0,0.26), inset 0 2px 0 rgba(255,255,255,0.36) !important;
              color:${pal.txt} !important;
            }
            .nav6, .tabs-bar, .sub-bar {
              background:${pal.cardBg} !important;
              border-bottom:2.3px solid ${pal.bdr} !important;
            }
            main.wrap, main.canvas, .app-shell, .container, .pos-layout {
              padding-left:max(env(safe-area-inset-left,0px),7px) !important;
              padding-right:max(env(safe-area-inset-right,0px),7px) !important;
            }
            .card, .panel, section.card, .mbox {
              background:${pal.cardBg} !important;
              border:2.5px solid ${pal.bdr} !important;
              border-radius:16px !important;
              box-shadow:0 4px 12px rgba(0,0,0,0.18), inset 0 1px 0 rgba(255,255,255,0.16) !important;
              color:${pal.txt} !important;
            }
            .kpi, .stat-card, .total-box, .summary-card {
              background:${pal.netBg} !important;
              border:2.5px solid ${pal.netBdr} !important;
              border-radius:15px !important;
              color:${pal.netTxt} !important;
              box-shadow:0 4px 12px rgba(0,0,0,0.20), inset 0 1px 0 rgba(255,255,255,0.20) !important;
            }
            .cline:nth-child(odd), .list-item:nth-child(odd), .row-card:nth-child(odd) {
              background:${pal.oddBg} !important;
              border:2px solid ${pal.bdr} !important;
              border-right:5px solid ${pal.bdr} !important;
              border-radius:14px !important;
            }
            .cline:nth-child(even), .list-item:nth-child(even), .row-card:nth-child(even) {
              background:${pal.evenBg} !important;
              border:2px solid ${pal.bdr} !important;
              border-right:5px solid ${pal.netBdr} !important;
              border-radius:14px !important;
            }
            input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]), select, textarea {
              box-sizing:border-box !important;
              min-width:0 !important;
              background:${pal.fieldBg} !important;
              border:2.6px solid ${pal.bdr} !important;
              color:${pal.txt} !important;
              -webkit-text-fill-color:${pal.txt} !important;
              border-radius:12px !important;
              font-weight:900 !important;
            }
            .sales-input-box input, .sales-input-box select, .input-wrap input, .field-box input {
              border:0 !important; background:transparent !important; box-shadow:none !important;
            }
            input::placeholder, textarea::placeholder {
              color:${pal.ph} !important; -webkit-text-fill-color:${pal.ph} !important; opacity:1 !important; font-weight:700 !important;
            }
            .btn, .ibtn, .ntab, .cchip, button[type="submit"], button.primary, button.save-btn {
              border-width:2.2px !important;
              border-bottom-width:4px !important;
              border-radius:12px !important;
              font-weight:900 !important;
              box-shadow:0 4px 10px rgba(0,0,0,0.20), inset 0 1px 0 rgba(255,255,255,0.22) !important;
              transition:transform 0.08s ease, border-bottom-width 0.08s ease !important;
            }
            .ibtn:not(.on):not(.ret-on), .ntab:not(.on), .cchip:not(.on) {
              background:${pal.keyBg} !important;
              border-color:${pal.keyBdr} !important;
              border-bottom-color:${pal.keyBtm} !important;
              color:${pal.keyTxt} !important;
              -webkit-text-fill-color:${pal.keyTxt} !important;
            }
            .ntab.on, .cchip.on {
              background:${pal.addBg} !important;
              border-color:${pal.addBdr} !important;
              border-bottom-color:${pal.addBtm} !important;
              color:${pal.addTxt} !important;
              -webkit-text-fill-color:${pal.addTxt} !important;
            }
            .btn:active, .ibtn:active, .ntab:active, button[type="submit"]:active {
              transform:translateY(2px) !important;
              border-bottom-width:2px !important;
            }
          `;
        }
      };
      applySalesDnaToInnerScreen();
      window.addEventListener('storage', (ev) => {
        if (ev && (ev.key === 'magaiees_mobile_theme' || ev.key === 'magaiees_global_theme') && ev.newValue) {
          applySalesDnaToInnerScreen(ev.newValue);
        }
      });
    } catch (_) {}
  })();

  // ── Sovereign Universal Multi-Language Boot for ALL 20+ Mobile Sub-Screens & Hubs ──
  (function bootMobileSubScreenLang() {
    try {
      const SUP = ['ar', 'en', 'zh', 'zh-tw', 'ur', 'tr', 'hi'];
      const getLg = () => {
        const m = document.cookie.match(/(?:^|;\s*)erp_lang=(ar|en|zh-tw|zh|ur|tr|hi)(?:;|$)/i);
        let lg = (localStorage.getItem('erp_lang') || (m ? m[1] : 'ar') || 'ar').toLowerCase();
        return SUP.includes(lg) ? lg : 'ar';
      };
      const loadPack = (cb) => {
        if (window.__magaiesLang6PackV5) { if (cb) cb(); return; }
        const ex = document.querySelector('script[src*="lang-6pack.js"]');
        if (ex) { if (cb) ex.addEventListener('load', cb, { once: true }); return; }
        const s = document.createElement('script');
        s.src = 'js/lang-6pack.js?v=2027_v10_atomic_charter';
        s.async = true;
        if (cb) s.onload = cb;
        (document.head || document.documentElement).appendChild(s);
      };
      if (!window.setMagaiesSystemLang) {
        window.setMagaiesSystemLang = function (l) {
          const norm = String(l || 'ar').toLowerCase();
          const valid = SUP.includes(norm) ? norm : 'ar';
          window.__mgAllowLangWrite = true;
          try {
            localStorage.setItem('erp_lang', valid);
            for (let i = 0; i < localStorage.length; i++) {
              const k = localStorage.key(i);
              if (k && /^tenant_\d+_erp_lang$/.test(k)) localStorage.setItem(k, valid);
            }
          } catch (_) {}
          window.__mgAllowLangWrite = false;
          try { document.cookie = 'erp_lang=' + valid + '; path=/; max-age=31536000; SameSite=Lax'; } catch (_) {}
          document.documentElement.setAttribute('lang', valid);
          document.documentElement.setAttribute('dir', (valid === 'ar' || valid === 'ur') ? 'rtl' : 'ltr');
          if (window.__magaiesLang6PackV5 && window.applyMagaiesMultiLang) {
            window.applyMagaiesMultiLang(valid);
            return;
          }
          if (valid !== 'ar') loadPack(() => { if (window.applyMagaiesMultiLang) window.applyMagaiesMultiLang(getLg()); });
        };
      }
      const lg = getLg();
      document.documentElement.setAttribute('lang', lg);
      document.documentElement.setAttribute('dir', (lg === 'ar' || lg === 'ur') ? 'rtl' : 'ltr');
      if (lg !== 'ar') {
        loadPack();
      } else {
        setTimeout(() => loadPack(), 120);
      }
    } catch (_) {}
  })();

  let showViewportPct = 0.25;          // Universal 25% Deliberate Pull Default: 0.25 | 0.35 | 0.45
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
    const _raw = localStorage.getItem('tenant_' + _tid + '_mg_ergo_profile_v2');
    if (_raw) {
      const _p = JSON.parse(_raw);
      if (_p && [0.25, 0.35, 0.45].includes(Number(_p.reveal_pct))) showViewportPct = Number(_p.reveal_pct);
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
    return Math.max(150, Math.round(getVh() * showViewportPct));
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

      /* Always-Accessible Mini Exit/Back Pill when Top Chrome Auto-Hides on Sub-Screens & Reports */
      #mgTopChromeFloatClose {
        position: fixed;
        top: max(env(safe-area-inset-top, 0px), 6px);
        left: 8px;
        z-index: 62;
        height: 30px;
        padding: 0 10px;
        border-radius: 999px;
        border: 1.5px solid rgba(252, 165, 165, 0.85);
        background: rgba(220, 38, 38, 0.94);
        color: #ffffff;
        font-family: 'Cairo', 'Tajawal', system-ui, sans-serif;
        font-size: 11.5px;
        font-weight: 900;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        cursor: pointer;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.42);
        opacity: 0;
        pointer-events: none;
        transform: translate3d(0, -14px, 0) scale(0.88);
        transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.16s ease !important;
      }
      html.mg-top-chrome-hidden.mg-can-quick-back #mgTopChromeFloatClose {
        opacity: 1;
        pointer-events: auto;
        transform: translate3d(0, 0, 0) scale(1);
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

      /* Native-Feel Sovereign Pull-to-Refresh Pill (All 22 Mobile Screens & Standalone PWA) */
      html, body {
        overscroll-behavior-y: contain;
      }
      #mgPullRefreshPill {
        position: fixed;
        top: max(env(safe-area-inset-top, 0px), 8px);
        left: 50%;
        z-index: 2147483642;
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 9px 16px;
        border-radius: 999px;
        background: rgba(15, 23, 42, 0.95);
        color: #f8fafc;
        border: 1.5px solid rgba(56, 189, 248, 0.55);
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.45);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        font-family: system-ui, -apple-system, 'Cairo', Tahoma, sans-serif;
        font-size: 12.5px;
        font-weight: 800;
        white-space: nowrap;
        pointer-events: none;
        opacity: 0;
        transform: translate3d(-50%, -140%, 0) scale(0.86);
        transition: opacity 0.16s ease, background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        will-change: transform, opacity;
        direction: rtl;
      }
      #mgPullRefreshPill.is-anim {
        transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.18s ease, background-color 0.15s ease, border-color 0.15s ease;
      }
      #mgPullRefreshPill.is-ready {
        background: linear-gradient(135deg, #059669, #0284c7);
        border-color: #6ee7b7;
        color: #ffffff;
        box-shadow: 0 10px 28px rgba(16, 185, 129, 0.52);
      }
      #mgPullRefreshPill.is-loading {
        background: linear-gradient(135deg, #0f172a, #0369a1);
        border-color: #38bdf8;
        color: #f8fafc;
        box-shadow: 0 12px 30px rgba(2, 132, 199, 0.48);
      }
      #mgPullRefreshPill.is-offline {
        background: rgba(120, 53, 15, 0.96);
        border-color: #fbbf24;
        color: #fef3c7;
      }
      html[data-theme-mode="light"] #mgPullRefreshPill:not(.is-ready):not(.is-loading):not(.is-offline),
      html[data-mode="light"] #mgPullRefreshPill:not(.is-ready):not(.is-loading):not(.is-offline) {
        background: rgba(255, 255, 255, 0.97);
        color: #0f172a;
        border-color: #0284c7;
        box-shadow: 0 10px 26px rgba(15, 23, 42, 0.18);
      }
      #mgPullRefreshPill .mg-ptr-icon {
        width: 20px;
        height: 20px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        color: #38bdf8;
      }
      #mgPullRefreshPill.is-ready .mg-ptr-icon,
      #mgPullRefreshPill.is-loading .mg-ptr-icon {
        color: #ffffff;
      }
      #mgPullRefreshPill.is-loading .mg-ptr-icon svg {
        animation: mgPtrSpin 0.72s linear infinite;
      }
      @keyframes mgPtrSpin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
      }

      /* Automatic PWA New-Version Update Banner */
      #mgSwUpdateToast {
        position: fixed;
        bottom: calc(env(safe-area-inset-bottom, 0px) + 74px);
        left: 50%;
        transform: translate3d(-50%, 0, 0);
        z-index: 2147483641;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 14px;
        border-radius: 16px;
        background: linear-gradient(135deg, #065f46, #0369a1);
        color: #ffffff;
        border: 1.5px solid #6ee7b7;
        box-shadow: 0 14px 36px rgba(0, 0, 0, 0.45);
        font-family: system-ui, -apple-system, 'Cairo', Tahoma, sans-serif;
        font-size: 12px;
        font-weight: 800;
        max-width: calc(100vw - 24px);
        direction: rtl;
      }
      #mgSwUpdateToast button {
        background: #ffffff;
        color: #065f46;
        border: none;
        border-radius: 10px;
        padding: 6px 12px;
        font-size: 11.5px;
        font-weight: 900;
        cursor: pointer;
        white-space: nowrap;
      }
      /* Universal Scoped 25% Auto-Hide Chrome for Modals & Inner Option Bars (All Screens) */
      [data-mg-auto-chrome-scope] {
        position: relative !important;
      }
      [data-mg-auto-chrome-bar] {
        flex-shrink: 0 !important;
        margin-top: 0 !important;
        opacity: 1 !important;
        transition: margin-top 0.22s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.16s ease !important;
        will-change: margin-top, opacity;
      }
      [data-mg-auto-chrome-scope].mg-sc-chrome-hidden [data-mg-auto-chrome-bar] {
        margin-top: calc((var(--mg-sc-bar-h, 76px) + 2px) * -1) !important;
        opacity: 0 !important;
        pointer-events: none !important;
      }
      [data-mg-auto-chrome-handle] {
        position: absolute !important;
        top: max(env(safe-area-inset-top, 0px), 2px) !important;
        left: 50% !important;
        transform: translate(-50%, -18px) !important;
        z-index: 52 !important;
        padding: 3px 20px 8px !important;
        background: transparent !important;
        border: none !important;
        cursor: pointer !important;
        opacity: 0 !important;
        pointer-events: none !important;
        transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.18s ease !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
      }
      [data-mg-auto-chrome-handle] span {
        display: block;
        width: 44px;
        height: 4px;
        border-radius: 999px;
        background: rgba(148, 163, 184, 0.78);
        box-shadow: 0 1px 6px rgba(0, 0, 0, 0.42);
      }
      html[data-theme-mode="light"] [data-mg-auto-chrome-handle] span,
      html[data-mode="light"] [data-mg-auto-chrome-handle] span {
        background: rgba(15, 23, 42, 0.55);
      }
      [data-mg-auto-chrome-scope].mg-sc-chrome-hidden [data-mg-auto-chrome-handle] {
        opacity: 1 !important;
        pointer-events: auto !important;
        transform: translate(-50%, 0) !important;
      }
      [data-mg-auto-chrome-close] {
        position: absolute !important;
        top: max(env(safe-area-inset-top, 0px), 6px) !important;
        left: 8px !important;
        z-index: 58 !important;
        height: 30px !important;
        padding: 0 10px !important;
        border-radius: 999px !important;
        border: 1.5px solid rgba(252, 165, 165, 0.88) !important;
        background: rgba(220, 38, 38, 0.94) !important;
        color: #ffffff !important;
        font-family: 'Cairo', 'Tajawal', system-ui, sans-serif !important;
        font-size: 11.5px !important;
        font-weight: 900 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 4px !important;
        cursor: pointer !important;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.45) !important;
        opacity: 0 !important;
        pointer-events: none !important;
        transform: translate3d(0, -14px, 0) scale(0.88) !important;
        transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.16s ease !important;
      }
      [data-mg-auto-chrome-scope].mg-sc-chrome-hidden [data-mg-auto-chrome-close] {
        opacity: 1 !important;
        pointer-events: auto !important;
        transform: translate3d(0, 0, 0) scale(1) !important;
      }

      @media print {
        #mgTopChromeHandle, #mgTopChromeFloatClose, #mgEdgeBackPill, #mgPullRefreshPill, #mgSwUpdateToast, [data-mg-auto-chrome-handle], [data-mg-auto-chrome-close] { display: none !important; }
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
      // Absorb immediate top option/tab bar (nav.nav6 / nav.nav5 / nav.tabs) right below header.hdr
      // so BOTH top header & top option buttons hide on swipe-up and reappear ONLY on >=25% downward pull!
      const anchor = slotEl || chromeEl;
      const nextSib = anchor && anchor.nextElementSibling;
      if (nextSib && nextSib.matches && nextSib.matches('nav.nav6, nav.nav5, nav.tabs')) {
        chromeEl.appendChild(nextSib);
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
      handleEl.title = 'اسحب 25% للأسفل أو اضغط لإظهار الشريط العلوي';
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
    if (!document.getElementById('mgTopChromeFloatClose')) {
      const fb = document.createElement('button');
      fb.id = 'mgTopChromeFloatClose';
      fb.type = 'button';
      fb.setAttribute('aria-label', 'خروج ورجوع');
      fb.title = 'رجوع / خروج سريع';
      fb.textContent = '✕ رجوع';
      fb.addEventListener('click', (ev) => {
        ev.stopPropagation();
        if (!performSmartBack()) {
          if (typeof window.switchTab === 'function') window.switchTab('dashboard');
          else window.location.href = 'mobile-dashboard.php';
        }
      });
      document.body.appendChild(fb);
    }
    syncQuickBackVisibility();
    return handleEl;
  }

  function syncQuickBackVisibility() {
    try {
      const p = (window.location.pathname || '').toLowerCase();
      const isMainHub = /(mobile-dashboard\.php|mobile-suite\.(html|php)|mobile_erp_global_suite\.php)$/.test(p);
      const dash = document.getElementById('pageDashboard');
      const onSubTab = Boolean(dash && dash.classList.contains('hidden'));
      const onRailSub = Boolean(window.S && typeof window.S.sec === 'string' && window.S.sec !== 'home');
      const onFintechSub = Boolean(window.F && typeof window.F.t === 'string' && window.F.t !== 'wallet');
      const canQuickBack = (!isMainHub && !isPublicCustomerPortal()) || onSubTab || onRailSub || onFintechSub;
      document.documentElement.classList.toggle('mg-can-quick-back', canQuickBack);
    } catch (_) {}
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
      '.modal-backdrop, .modal, #mgLedgerProModal, [data-mg-auto-chrome-scope], #mgBourseCtrlModal, #mgMobileFxModal, #mgUltimate2027Modal, ' +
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
  function isUserTypingNow() {
    const ae = document.activeElement;
    return Boolean(ae && /^(INPUT|TEXTAREA|SELECT)$/.test(ae.tagName) && ae.type !== 'button' && ae.type !== 'checkbox' && ae.type !== 'radio');
  }

  function setStickyState(nextDetached, nextHidden, instant) {
    if (!hasTopChrome || !chromeEl) return;
    if (nextHidden && (isOverlayOrMenuOpen() || isUserTypingNow())) return;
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
    syncQuickBackVisibility();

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

    if (next && (isOverlayOrMenuOpen() || isUserTypingNow())) return;
    if (next === hidden) return;
    if (next) syncHeight();
    hidden = next;
    downAccum = 0;
    upAccum = 0;
    lockUntil = Date.now() + ANIM_LOCK_MS;
    document.documentElement.classList.toggle('mg-top-chrome-hidden', hidden);
    syncQuickBackVisibility();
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
      // Scrolling up / moving content DOWN -> strict Long Continuous Pull rule (small pulls NEVER reveal!)
      downAccum = 0;
      const inTouchOrMomentum = isTouching || (Date.now() - lastTouchEndTime < 750);

      // During touch & touch momentum, ONLY the strict uninterrupted long touch pull in onTouchMove reveals the bar
      if (inTouchOrMomentum) {
        return;
      }

      // Non-touch (mouse wheel / scrollbar / keyboard): require full continuous long scroll >= showPx within idle window
      upAccum += -dy;
      if (wheelIdleTimer) clearTimeout(wheelIdleTimer);
      wheelIdleTimer = setTimeout(() => { upAccum = 0; }, WHEEL_IDLE_RESET_MS);

      if (hidden && upAccum >= showPx) {
        upAccum = 0;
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
    const customModals = ['mgMobileMasterDataModal', 'mgTxDrillModal', 'mgGovAuditModal', 'mgLedgerAnalyticsModal', 'mgWaMobileShareModal', 'mgPdfFreeViewer', 'mgLedgerProModal', 'mgDefenseShieldModal', 'mgBourseCtrlModal', 'mgMobileFxModal', 'mgUltimate2027Modal', 'mgBiModal', 'mgGuardianDrawerOverlay', 'mgAudioBriefingModal', 'mgInstantSearchModal', 'saytara-official-hub-modal', 'mgVoiceCmdOverlay'];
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
    if (state === 'customModal:mgPdfFreeViewer' && window.MgMobilePdfViewer && typeof window.MgMobilePdfViewer.close === 'function') {
      window.MgMobilePdfViewer.close();
      return true;
    }
    if (state === 'customModal:mgWaMobileShareModal' && window.MgMobileLedgerPro2027 && typeof window.MgMobileLedgerPro2027.closeWhatsAppSheet === 'function') {
      window.MgMobileLedgerPro2027.closeWhatsAppSheet();
      return true;
    }
    if (state === 'customModal:mgMobileMasterDataModal' && window.MgMobileMasterData2027 && typeof window.MgMobileMasterData2027.close === 'function') {
      window.MgMobileMasterData2027.close();
      return true;
    }
    if (state === 'customModal:mgLedgerProModal' && window.MgMobileLedgerPro2027 && typeof window.MgMobileLedgerPro2027.close === 'function') {
      window.MgMobileLedgerPro2027.close();
      return true;
    }
    if (state.startsWith('customModal:')) {
      const m = document.getElementById(state.slice(12));
      if (m) {
        const closeBtn = m.querySelector('[data-close], .close, #m-saytara-close, .mgl-ico-close');
        if (closeBtn) closeBtn.click();
        else { m.classList.remove('open'); m.style.display = 'none'; }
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

  // ── 2B. Native-Feel Pull-to-Refresh & Automatic PWA Update Engine ──
  const PTR_START_PX = 16;
  const PTR_TRIGGER_PX = 82;
  let ptrPillEl = null;
  let ptrArmed = false;
  let ptrActive = false;
  let ptrReady = false;
  let ptrRefreshing = false;
  let ptrStartX = 0;
  let ptrStartY = 0;
  let ptrScroller = null;

  function ensurePtrPill() {
    if (ptrPillEl && document.body.contains(ptrPillEl)) return ptrPillEl;
    ptrPillEl = document.getElementById('mgPullRefreshPill');
    if (!ptrPillEl) {
      ptrPillEl = document.createElement('div');
      ptrPillEl.id = 'mgPullRefreshPill';
      ptrPillEl.setAttribute('role', 'status');
      ptrPillEl.setAttribute('aria-live', 'polite');
      ptrPillEl.innerHTML =
        '<span class="mg-ptr-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><polyline points="21 3 21 9 15 9"/></svg></span>' +
        '<span class="mg-ptr-text">اسحب للأسفل للتحديث</span>';
      document.body.appendChild(ptrPillEl);
    }
    return ptrPillEl;
  }

  function hidePtrPill(animate) {
    if (!ptrPillEl) return;
    ptrPillEl.classList.toggle('is-anim', animate !== false);
    ptrPillEl.classList.remove('is-ready', 'is-loading', 'is-offline');
    ptrPillEl.style.opacity = '0';
    ptrPillEl.style.transform = 'translate3d(-50%, -140%, 0) scale(0.86)';
  }

  function updatePtrPill(pullDy) {
    const pill = ensurePtrPill();
    const ratio = Math.min(1, Math.max(0, pullDy / PTR_TRIGGER_PX));
    const readyNow = pullDy >= PTR_TRIGGER_PX;
    if (readyNow && !ptrReady && navigator.vibrate) {
      try { navigator.vibrate(18); } catch (_) {}
    }
    ptrReady = readyNow;
    const visualY = Math.min(82, Math.round(Math.pow(Math.max(0, pullDy - 10), 0.88) * 1.12));
    const scale = (0.88 + ratio * 0.14).toFixed(3);
    pill.classList.remove('is-anim', 'is-loading', 'is-offline');
    pill.classList.toggle('is-ready', readyNow);
    pill.style.opacity = String(Math.min(0.98, 0.28 + ratio * 0.72));
    pill.style.transform = `translate3d(-50%, ${visualY}px, 0) scale(${scale})`;
    const svg = pill.querySelector('svg');
    if (svg) svg.style.transform = `rotate(${Math.round(ratio * 240)}deg)`;
    const txt = pill.querySelector('.mg-ptr-text');
    if (txt) txt.textContent = readyNow ? '✨ اترك الإصبع للتحديث الآن' : 'اسحب للأسفل للتحديث...';
  }

  function isPtrBlockedTarget(el) {
    if (isOverlayOrMenuOpen()) return true;
    const activeState = getActiveSubPageOrModalState();
    if (activeState && (
      activeState === 'popover' ||
      activeState === 'accountsEngine' ||
      activeState === 'itemSelector' ||
      activeState === 'fxManager' ||
      activeState === 'safeInvoice' ||
      activeState === 'modal' ||
      activeState.indexOf('customModal:') === 0
    )) return true;

    if (!el || el === window || el === document || el === document.documentElement || el === document.body) return false;
    const tag = el.tagName || '';
    if (/^(INPUT|TEXTAREA|SELECT|OPTION)$/.test(tag) || el.isContentEditable) return true;
    if (!el.closest) return false;
    if (el.closest(
      'nav.app-bottom-nav, .rail, .dock, .hscroll, .switcher, .nav6, .nav5, .bnav, ' +
      '.modal-backdrop, .modal, [id^="modalOp"], #mgMobileMasterDataModal, #mgLedgerProModal, #mgPdfFreeViewer, #mgWaMobileShareModal, #mgTxDrillModal, #mgGovAuditModal, #mgLedgerAnalyticsModal, #mgDefenseShieldModal, [data-mg-auto-chrome-scope], .glass-base-modal, #mgBourseCtrlModal, #mgMobileFxModal, ' +
      '#mgUltimate2027Modal, #mgBiModal, #saytara-official-hub-modal, #omniSuggestions, ' +
      '#suiteQuickThemeDrawer, #mobileLangPop, #v14Numpad, #mgMobileBourseWrap, ' +
      '#mgAudioBriefModal, #mgInstantSearchModal, #mgLongPressSheet, #mgVoiceSheet, #mgVoiceCmdOverlay, #mgVoiceWalkieBar, #mgSwUpdateToast'
    )) return true;
    if (hasHorizontalScrollableAncestor(el)) return true;
    return false;
  }

  async function performSmartAppRefresh(fromButton) {
    if (ptrRefreshing) return;
    if (hasUnsavedVisibleInput() && !window.confirm('لديك بيانات مدخلة لم تُحفظ بعد — هل تريد تحديث الشاشة الآن؟')) {
      hidePtrPill(true);
      return;
    }

    ptrRefreshing = true;
    const pill = ensurePtrPill();
    pill.classList.add('is-anim', 'is-loading');
    pill.classList.remove('is-ready', 'is-offline');
    pill.style.opacity = '1';
    pill.style.transform = 'translate3d(-50%, 14px, 0) scale(1)';
    const svg = pill.querySelector('svg');
    if (svg) svg.style.transform = '';
    const txt = pill.querySelector('.mg-ptr-text');
    if (txt) txt.textContent = 'جاري التحديث وجلب آخر إصدار...';
    if (navigator.vibrate) {
      try { navigator.vibrate(14); } catch (_) {}
    }

    if (navigator.onLine === false) {
      pill.classList.remove('is-loading');
      pill.classList.add('is-offline');
      if (txt) txt.textContent = '📡 بدون إنترنت — البيانات المحلية محفوظة بأمان';
      setTimeout(() => {
        ptrRefreshing = false;
        hidePtrPill(true);
      }, 1750);
      return;
    }

    try {
      const updateWork = (async () => {
        try { sessionStorage.clear(); } catch (_) {}
        if ('caches' in window) {
          try {
            const allKeys = await caches.keys();
            await Promise.allSettled(allKeys.map((k) => caches.delete(k)));
          } catch (_) {}
        }
        if ('serviceWorker' in navigator) {
          try {
            if (navigator.serviceWorker.controller) {
              navigator.serviceWorker.controller.postMessage({ type: 'CLEAR_PREFETCH' });
            }
            const regs = await navigator.serviceWorker.getRegistrations();
            await Promise.allSettled(regs.map(async (r) => {
              const sUrl = (r.active && r.active.scriptURL) || '';
              if (sUrl && sUrl.indexOf('sw-live.php') === -1) {
                try { await r.unregister(); } catch (_) {}
                return;
              }
              if (r.waiting) {
                try { r.waiting.postMessage({ type: 'SKIP_WAITING' }); } catch (_) {}
              }
              await r.update();
            }));
            await navigator.serviceWorker.register('./sw-live.php?v=2027_01_01_v214', { scope: './', updateViaCache: 'none' });
          } catch (_) {}
        }
      })();
      await Promise.race([updateWork, new Promise((r) => setTimeout(r, fromButton ? 2200 : 1600))]);
    } catch (_) {}

    try { sessionStorage.setItem('mg_sw_reloaded_ts', String(Date.now())); } catch (_) {}
    if (/mobile-(dashboard|suite)\.(php|html)/i.test(window.location.pathname || '') || document.getElementById('pageDashboard')) {
      window.location.replace('reset-cache.php?_t=' + Date.now());
      return;
    }
    const cleanBase = window.location.pathname + (window.location.search ? window.location.search.replace(/([?&])_v=[^&]*/g, '') : '');
    window.location.replace(cleanBase + (cleanBase.indexOf('?') === -1 ? '?' : '&') + '_v=214_' + Date.now());
  }

  function showSwUpdateBanner(autoReload) {
    if (document.getElementById('mgSwUpdateToast')) return;
    const bar = document.createElement('div');
    bar.id = 'mgSwUpdateToast';
    bar.innerHTML = autoReload
      ? '<span>✨ وصل تحديث جديد للسيطرة — جاري التحديث...</span>'
      : '<span>✨ يتوفر إصدار جديد محدّث من السيطرة</span>' +
        '<button type="button" id="mgSwReloadNowBtn">🔄 تحديث الآن</button>' +
        '<button type="button" id="mgSwDismissBtn" style="background:rgba(255,255,255,0.18);color:#fff;padding:6px 8px">✕</button>';
    document.body.appendChild(bar);
    const reloadBtn = bar.querySelector('#mgSwReloadNowBtn');
    const dismissBtn = bar.querySelector('#mgSwDismissBtn');
    if (reloadBtn) reloadBtn.addEventListener('click', () => { bar.remove(); performSmartAppRefresh(true); });
    if (dismissBtn) dismissBtn.addEventListener('click', () => bar.remove());
  }

  function installSwAutoUpdateWatcher() {
    if (!('serviceWorker' in navigator)) return;
    let hadInitialController = Boolean(navigator.serviceWorker.controller);
    let lastUpdateCheck = 0;

    const quietCheck = () => {
      if (navigator.onLine === false) return;
      const now = Date.now();
      if (now - lastUpdateCheck < 45000) return;
      lastUpdateCheck = now;
      navigator.serviceWorker.getRegistrations().then((regs) => {
        regs.forEach((r) => {
          if (r.waiting) {
            try { r.waiting.postMessage({ type: 'SKIP_WAITING' }); } catch (_) {}
          }
          r.update().catch(() => {});
        });
      }).catch(() => {});
    };

    setTimeout(quietCheck, 2800);
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'visible') quietCheck();
    });
    window.addEventListener('online', quietCheck);

    navigator.serviceWorker.addEventListener('controllerchange', () => {
      if (!hadInitialController) {
        hadInitialController = true;
        return;
      }
      if (ptrRefreshing) return;
      try {
        const lastReload = parseInt(sessionStorage.getItem('mg_sw_reloaded_ts') || '0', 10) || 0;
        if (Date.now() - lastReload < 45000) return;
      } catch (_) {}
      if (!hasUnsavedVisibleInput()) {
        try { sessionStorage.setItem('mg_sw_reloaded_ts', String(Date.now())); } catch (_) {}
        window.location.reload();
        return;
      }
      showSwUpdateBanner(false);
    });
  }

  // Lightweight Auth-Header Bridge for Mobile Sub-Apps (mobile-cashier, mobile-masroofy, mobile-bookings, etc.)
  (function ensureMobileSubAppApiAuth() {
    if (window.__mgMobFetchGuardInstalled || window.__mgSubAppAuthBridge || typeof window.fetch !== 'function') return;
    window.__mgSubAppAuthBridge = true;
    const _orig = window.fetch.bind(window);
    window.fetch = function (input, init) {
      const url = typeof input === 'string' ? input : (input && input.url ? input.url : '');
      const isLocalApi = /^(?:\/?api\/|api_index\.php)/i.test(url) || url.indexOf('/api/') !== -1;
      if (!isLocalApi) return _orig(input, init);
      const opts = Object.assign({}, init || {});
      if (!opts.credentials) opts.credentials = 'same-origin';
      const hdrs = new Headers(opts.headers || (input instanceof Request ? input.headers : undefined));
      try {
        const tok = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || localStorage.getItem('erp_token') || '';
        const uObj = JSON.parse(localStorage.getItem('user') || '{}');
        const tid = String((typeof window.TID !== 'undefined' && window.TID) || uObj.tenant_id || localStorage.getItem('currentTenantId') || '').trim();
        if (tok && !hdrs.has('Authorization')) hdrs.set('Authorization', 'Bearer ' + tok);
        if (tid && tid !== '0' && !hdrs.has('X-Tenant-Id')) hdrs.set('X-Tenant-Id', tid);
      } catch (_) {}
      opts.headers = hdrs;
      return _orig(input, opts);
    };
  })();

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

    // Reset Pull-to-Refresh state
    ptrArmed = false;
    ptrActive = false;
    ptrReady = false;
    ptrScroller = null;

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

    // Arm Pull-to-Refresh ONLY when top chrome is visible (never clashes with 35% top-chrome reveal!) and scrolled to very top
    if (!ptrRefreshing && (!hasTopChrome || !hidden) && !isPtrBlockedTarget(tgt)) {
      const inTopChrome = Boolean(tgt && tgt.closest && tgt.closest('#mgMobileTopChrome'));
      const sc = inTopChrome
        ? (getPrimaryScroller() || document.scrollingElement || document.documentElement)
        : findVerticalScroller(tgt);
      const scTop = getScrollerTop(sc);
      const winTop = window.pageYOffset || document.documentElement.scrollTop || 0;
      if (scTop <= 2 && winTop <= 2) {
        ptrArmed = true;
        ptrStartX = t.clientX;
        ptrStartY = t.clientY;
        ptrScroller = sc;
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
          ptrArmed = false;
          if (ptrActive) { ptrActive = false; ptrReady = false; hidePtrPill(true); }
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

    // ── A2. Native-Feel Pull-to-Refresh (ONLY when top chrome is visible & scrollTop === 0) ──
    if (ptrArmed && !ptrRefreshing && (!hasTopChrome || !hidden)) {
      const scTop = getScrollerTop(ptrScroller);
      const winTop = window.pageYOffset || document.documentElement.scrollTop || 0;
      const ptrDx = curX - ptrStartX;
      const ptrDy = curY - ptrStartY;

      if (scTop > 4 || winTop > 4) {
        ptrArmed = false;
        if (ptrActive) { ptrActive = false; ptrReady = false; hidePtrPill(true); }
      } else if (!ptrActive) {
        if (ptrDy < -8 || (Math.abs(ptrDx) > 14 && Math.abs(ptrDx) > Math.abs(ptrDy) * 0.9)) {
          ptrArmed = false;
        } else if (ptrDy >= PTR_START_PX && ptrDy > Math.abs(ptrDx) * 1.35) {
          ptrActive = true;
          edgeCanceled = true;
        }
      }

      if (ptrActive) {
        if (ptrDy <= 6) {
          ptrReady = false;
          hidePtrPill(false);
        } else {
          updatePtrPill(ptrDy);
        }
        touchLastY = curY;
        touchLastX = curX;
        return;
      }
    }

    // ── B. Vertical Single-Gesture Top Chrome Hide / Strict Long Pull Show ──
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
      // Pulling finger DOWN ("السحب الطويل لأسفل"): require ONE long uninterrupted pull >= 35% (min 220px)
      touchPushUpAccum = 0;
      touchPullDownAccum += stepY;

      if (hidden) {
        const showPx = getShowThresholdPx();
        const netDown = touchStartY !== null ? Math.max(0, curY - touchStartY) : touchPullDownAccum;
        if (touchPullDownAccum >= showPx && netDown >= showPx * 0.85) {
          touchPullDownAccum = 0;
          setHidden(false);
        }
      }
    } else {
      // Pushing finger UP ("الرفع لأعلى"): immediately reset downward pull & re-anchor startY so small oscillations never accumulate
      touchPullDownAccum = 0;
      touchStartY = curY;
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

    if (ptrActive) {
      const shouldRefresh = ptrReady;
      ptrArmed = false;
      ptrActive = false;
      ptrReady = false;
      ptrScroller = null;
      if (shouldRefresh) {
        performSmartAppRefresh(false);
      } else {
        hidePtrPill(true);
      }
    } else {
      ptrArmed = false;
      ptrActive = false;
      ptrReady = false;
      ptrScroller = null;
    }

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
        syncQuickBackVisibility();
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

  // ── 5. Universal Scoped 25% Auto-Hide Chrome for Modals & Inner Screens ──
  // Applies the EXACT same rule as the outer screen to #mgLedgerProModal & ALL [id^="modalOp"] modals:
  //   • Swipe UP (~4.5% vh) -> smoothly hide top header + top option buttons so 100% of screen is operations.
  //   • Small downward pull (< 25% vh) -> stays hidden (strict single-gesture reset on touchend).
  //   • Continuous downward pull >= 25% vh (or 1-tap top grabber pill) -> reveals top header & options cleanly.
  const scopedStateMap = new WeakMap();

  function getScopedState(scopeEl) {
    let st = scopedStateMap.get(scopeEl);
    if (!st) {
      st = { hidden: false, lockUntil: 0, startY: null, lastY: null, lastX: null, pullDown: 0, pushUp: 0, wheelUp: 0, wheelDown: 0, wheelTimer: null };
      scopedStateMap.set(scopeEl, st);
    }
    return st;
  }

  function ensureAutoModalScope(el) {
    if (!el || !el.closest) return null;
    const explicit = el.closest('[data-mg-auto-chrome-scope]');
    if (explicit) return explicit;
    // Auto-enhance operational modals (#modalOpStatement, #modalOpBalanceInquiry, etc.)
    const modalRoot = el.closest('[id^="modalOp"]:not(.hidden)');
    if (!modalRoot) return null;
    const card = modalRoot.firstElementChild;
    if (!card || !card.children || card.children.length < 2) return null;
    const hdr = card.children[0];
    const body = Array.from(card.children).find((ch, idx) => idx > 0 && ch.classList && ch.classList.contains('overflow-y-auto'));
    if (!hdr || !body) return null;
    card.setAttribute('data-mg-auto-chrome-scope', '1');
    hdr.setAttribute('data-mg-auto-chrome-bar', '1');
    if (!card.querySelector(':scope > [data-mg-auto-chrome-handle]')) {
      const hBtn = document.createElement('button');
      hBtn.type = 'button';
      hBtn.setAttribute('data-mg-auto-chrome-handle', '1');
      hBtn.setAttribute('aria-label', 'إظهار الشريط العلوي');
      hBtn.title = 'اسحب 25% للأسفل أو اضغط لإظهار الخيارات';
      hBtn.innerHTML = '<span></span>';
      card.insertBefore(hBtn, body);
    }
    if (!card.querySelector(':scope > [data-mg-auto-chrome-close]')) {
      const cBtn = document.createElement('button');
      cBtn.type = 'button';
      cBtn.setAttribute('data-mg-auto-chrome-close', '1');
      cBtn.setAttribute('aria-label', 'إغلاق ورجوع');
      cBtn.title = 'إغلاق والرجوع للخلف';
      cBtn.textContent = '✕ إغلاق';
      card.insertBefore(cBtn, body);
    }
    syncScopedChrome(card);
    return card;
  }

  function syncScopedChrome(scopeEl) {
    if (!scopeEl) return;
    const bar = scopeEl.querySelector(':scope > [data-mg-auto-chrome-bar]') || scopeEl.querySelector('[data-mg-auto-chrome-bar]');
    if (!bar) return;
    const h = Math.ceil(bar.offsetHeight || bar.getBoundingClientRect().height || 0);
    if (h > 16) scopeEl.style.setProperty('--mg-sc-bar-h', h + 'px');
  }

  function setScopedChromeHidden(scopeEl, nextHidden) {
    if (!scopeEl) return;
    const bar = scopeEl.querySelector(':scope > [data-mg-auto-chrome-bar]') || scopeEl.querySelector('[data-mg-auto-chrome-bar]');
    if (!bar) return;
    const st = getScopedState(scopeEl);
    if (nextHidden) {
      const ae = document.activeElement;
      if (ae && (bar.contains(ae) || scopeEl.contains(ae)) && /^(INPUT|TEXTAREA|SELECT)$/.test(ae.tagName)) return;
      if (scopeEl.querySelector('#mglUnifiedAccBox.is-searching, #mglAccDropList.open')) return;
      syncScopedChrome(scopeEl);
    }
    const isNowHidden = scopeEl.classList.contains('mg-sc-chrome-hidden');
    if (nextHidden === isNowHidden) { st.hidden = nextHidden; return; }
    st.hidden = nextHidden;
    st.pullDown = 0;
    st.pushUp = 0;
    st.wheelUp = 0;
    st.wheelDown = 0;
    st.lockUntil = Date.now() + ANIM_LOCK_MS;
    scopeEl.classList.toggle('mg-sc-chrome-hidden', nextHidden);
    if (!nextHidden) setTimeout(() => syncScopedChrome(scopeEl), ANIM_LOCK_MS + 20);
  }

  function installScopedModalAutoChrome() {
    let activeScope = null;

    document.addEventListener('click', (ev) => {
      const closeHit = ev.target && ev.target.closest && ev.target.closest('[data-mg-auto-chrome-close]');
      if (closeHit) {
        ev.stopPropagation();
        const sc = closeHit.closest('[data-mg-auto-chrome-scope]');
        const modalRoot = closeHit.closest('#mgLedgerProModal, [id^="modalOp"], .modal-backdrop');
        if (modalRoot && modalRoot.id === 'mgLedgerProModal' && window.MgMobileLedgerPro2027) {
          window.MgMobileLedgerPro2027.close();
          return;
        }
        if (modalRoot && modalRoot.id && typeof window.closeModal === 'function') {
          window.closeModal(modalRoot.id);
          return;
        }
        const nativeClose = sc && sc.querySelector('.mgl-ico-close, [onclick*="closeModal"], [onclick*="close()"], [aria-label="إغلاق"]');
        if (nativeClose) nativeClose.click();
        else if (modalRoot) { modalRoot.classList.remove('open'); modalRoot.classList.add('hidden'); }
        return;
      }
      const handleHit = ev.target && ev.target.closest && ev.target.closest('[data-mg-auto-chrome-handle]');
      if (!handleHit) return;
      const sc = handleHit.closest('[data-mg-auto-chrome-scope]');
      if (sc) setScopedChromeHidden(sc, false);
    }, true);

    document.addEventListener('touchstart', (ev) => {
      activeScope = null;
      if (!ev.touches || ev.touches.length !== 1) return;
      const tgt = ev.target;
      if (tgt && tgt.closest && tgt.closest('[data-mg-auto-chrome-bar], [data-mg-auto-chrome-handle], [data-mg-auto-chrome-close], #mglTplSelectorSheet, #mgPdfFreeViewer, #mgWaMobileShareModal')) return;
      const sc = ensureAutoModalScope(tgt);
      if (!sc) return;
      activeScope = sc;
      const st = getScopedState(sc);
      st.hidden = sc.classList.contains('mg-sc-chrome-hidden');
      st.startY = ev.touches[0].clientY;
      st.lastY = ev.touches[0].clientY;
      st.lastX = ev.touches[0].clientX;
      st.pullDown = 0;
      st.pushUp = 0;
    }, { passive: true });

    document.addEventListener('touchmove', (ev) => {
      if (!activeScope || !ev.touches || ev.touches.length !== 1) return;
      const st = getScopedState(activeScope);
      if (st.lastY === null) return;
      const curY = ev.touches[0].clientY;
      const curX = ev.touches[0].clientX;
      const stepY = curY - st.lastY;
      const stepX = Math.abs(curX - st.lastX);
      st.lastY = curY;
      st.lastX = curX;

      if (Date.now() < st.lockUntil) {
        st.pullDown = 0;
        st.pushUp = 0;
        return;
      }
      if (stepX > Math.abs(stepY) * 1.35 || Math.abs(stepY) < 0.5) return;

      st.hidden = activeScope.classList.contains('mg-sc-chrome-hidden');

      if (stepY > 0) {
        // Pulling DOWN: NEVER reveal on small pull; require ONE continuous pull >= 25% of viewport height!
        st.pushUp = 0;
        st.pullDown += stepY;
        if (st.hidden) {
          const showPx = getShowThresholdPx();
          const netDown = st.startY !== null ? Math.max(0, curY - st.startY) : st.pullDown;
          if (st.pullDown >= showPx && netDown >= showPx * 0.85) {
            st.pullDown = 0;
            setScopedChromeHidden(activeScope, false);
          }
        }
      } else {
        // Pushing UP (scrolling content up): reset downward pull & hide bar after ~4.5% vh
        st.pullDown = 0;
        st.startY = curY;
        st.pushUp += -stepY;
        if (!st.hidden && st.pushUp >= getHideThresholdPx()) {
          st.pushUp = 0;
          setScopedChromeHidden(activeScope, true);
        }
      }
    }, { passive: true });

    const resetActiveTouch = () => {
      if (activeScope) {
        const st = getScopedState(activeScope);
        st.startY = null;
        st.lastY = null;
        st.lastX = null;
        st.pullDown = 0;
        st.pushUp = 0;
      }
      activeScope = null;
    };
    document.addEventListener('touchend', resetActiveTouch, { passive: true });
    document.addEventListener('touchcancel', resetActiveTouch, { passive: true });

    document.addEventListener('wheel', (ev) => {
      const tgt = ev.target;
      if (tgt && tgt.closest && tgt.closest('[data-mg-auto-chrome-bar], #mglTplSelectorSheet')) return;
      const sc = ensureAutoModalScope(tgt);
      if (!sc) return;
      const st = getScopedState(sc);
      if (Date.now() < st.lockUntil) return;
      st.hidden = sc.classList.contains('mg-sc-chrome-hidden');
      if (ev.deltaY > 1) {
        st.wheelUp = 0;
        st.wheelDown += ev.deltaY;
        if (st.wheelTimer) clearTimeout(st.wheelTimer);
        st.wheelTimer = setTimeout(() => { st.wheelDown = 0; }, WHEEL_IDLE_RESET_MS);
        if (!st.hidden && st.wheelDown >= getHideThresholdPx()) {
          st.wheelDown = 0;
          setScopedChromeHidden(sc, true);
        }
      } else if (ev.deltaY < -1) {
        st.wheelDown = 0;
        st.wheelUp += -ev.deltaY;
        if (st.wheelTimer) clearTimeout(st.wheelTimer);
        st.wheelTimer = setTimeout(() => { st.wheelUp = 0; }, WHEEL_IDLE_RESET_MS);
        if (st.hidden && st.wheelUp >= getShowThresholdPx()) {
          st.wheelUp = 0;
          setScopedChromeHidden(sc, false);
        }
      }
    }, { passive: true });
  }

  // ── 6. Universal Top-Left Sleek Back Button (←) + Zero-Scroll Single-Screen Calculator Across ALL 25+ Mobile Screens (v218) ──
  function installUnifiedBackAndCalcEngine() {
    try {
      const calcSvg = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2.5" width="16" height="19" rx="3"/><line x1="8" y1="7" x2="16" y2="7"/><circle cx="8.5" cy="12" r="1.15" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.15" fill="currentColor" stroke="none"/><circle cx="15.5" cy="12" r="1.15" fill="currentColor" stroke="none"/><circle cx="8.5" cy="16.5" r="1.15" fill="currentColor" stroke="none"/><circle cx="12" cy="16.5" r="1.15" fill="currentColor" stroke="none"/><circle cx="15.5" cy="16.5" r="1.15" fill="currentColor" stroke="none"/></svg>';
      const backSvg = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>';

      if (!document.getElementById('mgUnivBackCalcCss')) {
        const st = document.createElement('style');
        st.id = 'mgUnivBackCalcCss';
        st.textContent = `
          .mg-univ-tl-cluster { display:inline-flex !important; align-items:center !important; gap:5px !important; flex-shrink:0 !important; margin-inline-start:auto !important; }
          .mg-univ-tl-btn { width:33px !important; height:33px !important; min-width:33px !important; min-height:0 !important; padding:0 !important; border-radius:10.5px !important; border:1.5px solid var(--bdr, rgba(125,211,252,0.65)) !important; background:var(--inp, rgba(15,23,42,0.88)) !important; color:var(--txt, #ffffff) !important; display:inline-flex !important; align-items:center !important; justify-content:center !important; cursor:pointer !important; box-shadow:none !important; }
          #mgUnivCalcModal { position:fixed; inset:0; z-index:2147483635; background:rgba(2,6,23,0.84); display:none; align-items:center; justify-content:center; padding:8px; direction:rtl; font-family:'Cairo','Tajawal',system-ui,sans-serif; }
          #mgUnivCalcModal.open { display:flex; }
          #mgUnivCalcModal .mg-uc-card { width:100%; max-width:390px; max-height:calc(100dvh - 16px); overflow:hidden; background:var(--card,#091428); color:var(--txt,#ffffff); border:1.6px solid var(--bdr,#38bdf8); border-radius:20px; padding:9px; display:flex; flex-direction:column; gap:6px; box-shadow:0 18px 46px rgba(0,0,0,0.65); }
          #mgUnivCalcModal .mg-uc-hdr { display:flex; align-items:center; justify-content:space-between; gap:6px; }
          #mgUnivCalcModal .mg-uc-disp { background:var(--inp,#122548); border:1.5px solid var(--bdr,#38bdf8); border-radius:13px; padding:7px 10px; text-align:left; direction:ltr; }
          #mgUnivCalcModal .mg-uc-expr { font-size:11px; opacity:0.75; min-height:15px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
          #mgUnivCalcModal .mg-uc-val { font-size:24px; font-weight:900; line-height:1.15; overflow-x:auto; white-space:nowrap; font-variant-numeric:tabular-nums; }
          #mgUnivCalcModal .mg-uc-dual { font-size:10.5px; opacity:0.85; font-weight:800; display:flex; justify-content:space-between; margin-top:2px; font-variant-numeric:tabular-nums; }
          #mgUnivCalcModal .mg-uc-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:5px; direction:ltr; }
          #mgUnivCalcModal .mg-uc-key { height:clamp(38px,5.6dvh,46px); min-height:0 !important; border-radius:12px; border:1.5px solid var(--bdr,rgba(125,211,252,0.5)); background:var(--inp,#122548); color:var(--txt,#ffffff); font-size:17px; font-weight:900; cursor:pointer; display:flex; align-items:center; justify-content:center; padding:0; }
          #mgUnivCalcModal .mg-uc-key.op { background:rgba(245,158,11,0.22); border-color:#f59e0b; color:#fde68a; }
          #mgUnivCalcModal .mg-uc-key.eq { background:linear-gradient(135deg,#f59e0b,#d97706); border-color:#fef08a; color:#090702; }
          #mgUnivCalcModal .mg-uc-key.ac { background:rgba(225,29,72,0.25); border-color:#fb7185; color:#ffe4e6; font-size:13px; }
          html[data-theme-mode="light"] #mgUnivCalcModal .mg-uc-key.op { background:#fef3c7; color:#78350f; }
          html[data-theme-mode="light"] #mgUnivCalcModal .mg-uc-key.ac { background:#ffe4e6; color:#9f1239; }
        `;
        document.head.appendChild(st);
      }

      // Universal Calculator Engine (delegates to #accountingNumpadDrawer on mobile-suite.html, self-contained zero-scroll modal on all 24 inner mobile-*.php screens)
      let ucCur = '0', ucPrev = null, ucOp = null, ucWait = false, ucExpr = '', ucMode = 'SDG';
      const getUcRate = () => {
        try {
          if (window.SuiteFXManager && Number(window.SuiteFXManager.currentRate) > 1) return Math.round(Number(window.SuiteFXManager.currentRate));
          const r = parseFloat(localStorage.getItem('magaies_usd_rate') || localStorage.getItem('erp_rate_usd') || '2850');
          return r > 1 ? Math.round(r) : 2850;
        } catch (_) { return 2850; }
      };
      const ucMath = (a, b, op) => {
        let r = b;
        if (op === '+') r = a + b;
        else if (op === '−' || op === '-') r = a - b;
        else if (op === '×' || op === '*') r = a * b;
        else if (op === '÷' || op === '/') r = b === 0 ? 0 : a / b;
        return Math.round(r * 1e9) / 1e9;
      };
      const ucRender = () => {
        const vEl = document.getElementById('mgUcVal');
        const eEl = document.getElementById('mgUcExpr');
        const dEl = document.getElementById('mgUcDual');
        const n = parseFloat(ucCur) || 0;
        const rate = getUcRate();
        if (eEl) eEl.textContent = ucExpr;
        if (vEl) {
          const pts = String(ucCur).split('.');
          const intN = Number(pts[0]);
          const fmt = isNaN(intN) ? ucCur : intN.toLocaleString('en-US') + (pts.length > 1 ? '.' + pts[1] : (String(ucCur).endsWith('.') ? '.' : ''));
          vEl.textContent = (ucMode === 'USD' ? '$ ' : '') + fmt;
        }
        if (dEl) {
          dEl.innerHTML = ucMode === 'USD'
            ? `<span>≈ ${Math.round(n * rate).toLocaleString('en-US')} ج.س</span><span>1$ = ${rate.toLocaleString('en-US')}</span>`
            : `<span>≈ $${(n / rate).toFixed(2)} USD</span><span>1$ = ${rate.toLocaleString('en-US')}</span>`;
        }
      };
      const ensureUnivCalcModal = () => {
        let m = document.getElementById('mgUnivCalcModal');
        if (m) return m;
        m = document.createElement('div');
        m.id = 'mgUnivCalcModal';
        m.innerHTML = `
          <div class="mg-uc-card" onclick="event.stopPropagation()">
            <div class="mg-uc-hdr">
              <span style="font-size:13px;font-weight:900;">الآلة الحاسبة الذكية</span>
              <div style="display:flex;align-items:center;gap:4px;">
                <button type="button" data-uc-cur="SDG" class="mg-univ-tl-btn" style="width:auto!important;padding:0 8px!important;font-size:10.5px;font-weight:900;">ج.س</button>
                <button type="button" data-uc-cur="USD" class="mg-univ-tl-btn" style="width:auto!important;padding:0 8px!important;font-size:10.5px;font-weight:900;">$</button>
                <button type="button" data-uc-close="1" class="mg-univ-tl-btn" title="رجوع" aria-label="إغلاق">${backSvg}</button>
              </div>
            </div>
            <div class="mg-uc-disp">
              <div id="mgUcExpr" class="mg-uc-expr"></div>
              <div id="mgUcVal" class="mg-uc-val">0</div>
              <div id="mgUcDual" class="mg-uc-dual"></div>
            </div>
            <div class="mg-uc-grid">
              <button type="button" class="mg-uc-key ac" data-uc-k="AC">AC</button>
              <button type="button" class="mg-uc-key" data-uc-k="BS">⌫</button>
              <button type="button" class="mg-uc-key op" data-uc-k="%">%</button>
              <button type="button" class="mg-uc-key op" data-uc-k="÷">÷</button>
              <button type="button" class="mg-uc-key" data-uc-k="7">7</button>
              <button type="button" class="mg-uc-key" data-uc-k="8">8</button>
              <button type="button" class="mg-uc-key" data-uc-k="9">9</button>
              <button type="button" class="mg-uc-key op" data-uc-k="×">×</button>
              <button type="button" class="mg-uc-key" data-uc-k="4">4</button>
              <button type="button" class="mg-uc-key" data-uc-k="5">5</button>
              <button type="button" class="mg-uc-key" data-uc-k="6">6</button>
              <button type="button" class="mg-uc-key op" data-uc-k="−">−</button>
              <button type="button" class="mg-uc-key" data-uc-k="1">1</button>
              <button type="button" class="mg-uc-key" data-uc-k="2">2</button>
              <button type="button" class="mg-uc-key" data-uc-k="3">3</button>
              <button type="button" class="mg-uc-key op" data-uc-k="+">+</button>
              <button type="button" class="mg-uc-key" data-uc-k="00" style="font-size:13px;">00</button>
              <button type="button" class="mg-uc-key" data-uc-k="0">0</button>
              <button type="button" class="mg-uc-key" data-uc-k=".">.</button>
              <button type="button" class="mg-uc-key eq" data-uc-k="=">=</button>
            </div>
            <button type="button" data-uc-copy="1" class="mg-uc-key eq" style="width:100%;height:36px;font-size:12.5px;">نسخ الناتج وإغلاق الحاسبة</button>
          </div>`;
        m.addEventListener('click', () => m.classList.remove('open'));
        m.addEventListener('click', (ev) => {
          const closeHit = ev.target.closest('[data-uc-close]');
          if (closeHit) { m.classList.remove('open'); return; }
          const curHit = ev.target.closest('[data-uc-cur]');
          if (curHit) { ucMode = curHit.getAttribute('data-uc-cur'); ucRender(); return; }
          const copyHit = ev.target.closest('[data-uc-copy]');
          if (copyHit) {
            if (ucOp && ucPrev !== null) { ucCur = String(ucMath(ucPrev, parseFloat(ucCur) || 0, ucOp)); ucPrev = null; ucOp = null; ucExpr = ''; }
            try { if (navigator.clipboard) navigator.clipboard.writeText(ucCur).catch(() => {}); } catch (_) {}
            m.classList.remove('open');
            return;
          }
          const kHit = ev.target.closest('[data-uc-k]');
          if (!kHit) return;
          const k = kHit.getAttribute('data-uc-k');
          if (k === 'AC') { ucCur = '0'; ucPrev = null; ucOp = null; ucWait = false; ucExpr = ''; }
          else if (k === 'BS') { if (!ucWait) ucCur = ucCur.length > 1 ? ucCur.slice(0, -1) : '0'; }
          else if (k === '%') { const n = parseFloat(ucCur) || 0; ucCur = String((ucOp && ucPrev !== null && (ucOp === '+' || ucOp === '−')) ? (ucPrev * n) / 100 : n / 100); }
          else if (['+', '−', '×', '÷'].includes(k)) {
            const v = parseFloat(ucCur) || 0;
            if (ucPrev === null) ucPrev = v;
            else if (ucOp && !ucWait) { ucPrev = ucMath(ucPrev, v, ucOp); ucCur = String(ucPrev); }
            ucOp = k; ucWait = true; ucExpr = ucPrev + ' ' + k;
          } else if (k === '=') {
            if (ucOp && ucPrev !== null) {
              const v = parseFloat(ucCur) || 0;
              ucExpr = ucPrev + ' ' + ucOp + ' ' + v + ' =';
              ucCur = String(ucMath(ucPrev, v, ucOp));
              ucPrev = null; ucOp = null; ucWait = true;
            }
          } else {
            if (ucWait) { ucCur = (k === '.' ? '0.' : (k === '00' ? '0' : k)); ucWait = false; }
            else if (ucCur === '0' && k !== '.') ucCur = (k === '00' ? '0' : k);
            else if (!(k === '.' && ucCur.includes('.'))) ucCur += k;
          }
          ucRender();
        });
        document.body.appendChild(m);
        return m;
      };

      window.MgUniversalCalc = {
        open: () => {
          if (typeof window.openAccountingNumpad === 'function' && document.getElementById('accountingNumpadDrawer')) {
            window.openAccountingNumpad(null, 'الآلة الحاسبة المحاسبية');
            return;
          }
          const m = ensureUnivCalcModal();
          ucRender();
          m.classList.add('open');
        },
        close: () => {
          const m = document.getElementById('mgUnivCalcModal');
          if (m) m.classList.remove('open');
        }
      };

      // 1) Standalone inner mobile-*.php screens -> unified sleek top-left [Calc] [← Back] cluster
      const path = (window.location.pathname || '').toLowerCase();
      const isMainHub = /(mobile-dashboard\.php|mobile-suite\.(html|php)|mobile_erp_global_suite\.php)$/.test(path);
      if (!isMainHub && !isPublicCustomerPortal()) {
        const hdr = document.querySelector('header.hdr, header.topbar, .top-bar, header');
        if (hdr && !hdr.querySelector('.mg-univ-tl-cluster')) {
          const cl = document.createElement('div');
          cl.className = 'mg-univ-tl-cluster';
          const cBtn = document.createElement('button');
          cBtn.type = 'button';
          cBtn.className = 'mg-univ-tl-btn';
          cBtn.title = 'الآلة الحاسبة الذكية';
          cBtn.setAttribute('aria-label', 'الآلة الحاسبة');
          cBtn.innerHTML = calcSvg;
          cBtn.addEventListener('click', (e) => { e.stopPropagation(); window.MgUniversalCalc.open(); });

          const bBtn = document.createElement('button');
          bBtn.type = 'button';
          bBtn.className = 'mg-univ-tl-btn mg-univ-back-btn';
          bBtn.title = 'رجوع للرئيسية';
          bBtn.setAttribute('aria-label', 'رجوع');
          bBtn.innerHTML = backSvg;
          bBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (!performSmartBack()) window.location.href = 'mobile-dashboard.php';
          });
          cl.appendChild(cBtn);
          cl.appendChild(bBtn);
          hdr.appendChild(cl);
        }
      }

      // 2) Operational modals inside mobile-suite.html (excluding Sales & Purchases which already have native Row 1 [Calc] [←])
      if (isMainHub) {
        document.querySelectorAll('[id^="modalOp"]:not(#modalOpSales):not(#modalOpPurchase)').forEach((modal) => {
          const closeBtn = modal.querySelector('button[onclick*="closeModal"], button[onclick*="exitToMainDashboard"]');
          if (!closeBtn || closeBtn.getAttribute('data-mg-v218-enhanced')) return;
          closeBtn.setAttribute('data-mg-v218-enhanced', '1');
          const hdrRow = closeBtn.parentElement;
          if (hdrRow && !hdrRow.querySelector('.mg-modal-quick-calc-btn')) {
            const cBtn = document.createElement('button');
            cBtn.type = 'button';
            cBtn.className = 'mg-univ-tl-btn mg-modal-quick-calc-btn';
            cBtn.title = 'الآلة الحاسبة المحاسبية';
            cBtn.setAttribute('aria-label', 'الآلة الحاسبة');
            cBtn.innerHTML = calcSvg;
            cBtn.addEventListener('click', (ev) => { ev.stopPropagation(); window.MgUniversalCalc.open(); });
            hdrRow.insertBefore(cBtn, closeBtn);
          }
          if (closeBtn.textContent.trim() === '✕') {
            closeBtn.innerHTML = backSvg;
            closeBtn.className = 'mg-univ-tl-btn mg-univ-back-btn';
            closeBtn.title = 'رجوع للرئيسية';
          }
        });
      }
    } catch (_) {}
  }

  function init() {
    injectStyles();
    installDirtyFormTracker();
    installSwAutoUpdateWatcher();
    installScopedModalAutoChrome();
    installUnifiedBackAndCalcEngine();

    // Always enable Safe Visual Edge-Swipe Back + Pull-to-Refresh (including Category 2 bottom-nav screens)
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
      ['mobile-sovereign-alerts-2027.js', 'js/mobile-sovereign-alerts-2027.js?v=2027_01_01_v230'],
      ['mobile-governance-parity-2027.js', 'js/mobile-governance-parity-2027.js?v=2027_01_01_v230'],
      ['sovereign-mobile-core-2027.js', 'js/sovereign-mobile-core-2027.js?v=2027_01_01_v218'],
      ['mobile-master-data-2027.js', 'js/mobile-master-data-2027.js?v=2027_01_01_v230'],
      ['mobile-actions-bridge-2027.js', 'js/mobile-actions-bridge-2027.js?v=2027_01_01_v218'],
      ['mobile-worldclass-suite-2027.js', 'js/mobile-worldclass-suite-2027.js?v=2027_01_01_v218'],
      ['sovereign-biometric-guard-2027.js', 'js/sovereign-biometric-guard-2027.js?v=2027_12_27_gl21'],
      ['mobile-voice-command-2027.js', 'js/mobile-voice-command-2027.js?v=2027_12_28_v184'],
      ['sovereign-guardian-hud-2027.js', 'js/sovereign-guardian-hud-2027.js?v=2027_12_27_gl21']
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
    syncScopedChrome,
    revealScopedChrome: (el) => setScopedChromeHidden(el, false),
    hideScopedChrome: (el) => setScopedChromeHidden(el, true),
    smartBack: performSmartBack,
    refresh: performSmartAppRefresh,
    setErgonomicsProfile: (prof) => {
      if (prof && [0.25, 0.35, 0.45].includes(Number(prof.reveal_pct))) {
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
      hidePx: getHideThresholdPx(),
      ptrTriggerPx: PTR_TRIGGER_PX
    })
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
  else init();
})();
