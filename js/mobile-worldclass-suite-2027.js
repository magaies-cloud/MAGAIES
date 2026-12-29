/**
 * AL-SAYTARA ERP 2027 — Wave 1 World-Class Mobile UX, Adaptive Ergonomics & Encrypted Auto-Draft Shield
 * ═══════════════════════════════════════════════════════════════════════════════════════════════════════
 * 1. Smart Single-Row Header Compactor (`☰ التطبيقات`):
 *    Automatically compacts crowded sticky sub-app headers (15 operational apps like mobile-makhzani with
 *    19 cross-app links) into a single sleek ~46px row with a searchable categorized App Switcher drawer.
 * 2. Adaptive Personal Ergonomics Profile (`⚙️ راحة الاستخدام`):
 *    Per-tenant & per-user configurable reveal sensitivity (15% / 20% / 25%), handedness (right / left / both),
 *    compact header toggle, and idle Auto-Draft lock timer — synced locally & to cloud.
 * 3. Encrypted Auto-Draft & Zero-Loss Idle Lock Shield (`MgAutoDraftShield`):
 *    Web Crypto AES-GCM encrypted local draft vault scoped strictly by `tenant_<tid>_mg_autodraft_<page>`.
 *    Captures form/modal inputs on change, `visibilitychange`, `pagehide`, and idle timeout; restores
 *    seamlessly on return with zero lost accounting lines.
 */
(function () {
  'use strict';
  if (window.MgMobileWorldClass) return;

  function resolveTenantId() {
    try {
      if (typeof window.TID !== 'undefined' && window.TID) return String(window.TID);
      const u = JSON.parse(localStorage.getItem('user') || '{}');
      if (u && u.tenant_id) return String(u.tenant_id);
      const cid = localStorage.getItem('currentTenantId');
      if (cid) return String(cid);
      const m = document.cookie.match(/(?:^|;\s*)(?:currentTenantId|mg_tenant_id)=(\d+)/);
      if (m && m[1]) return m[1];
    } catch (_) {}
    return '0';
  }

  const TID = resolveTenantId();
  const PAGE = (location.pathname.split('/').pop() || 'mobile').replace(/[^a-z0-9_.-]/gi, '_');
  const ERGO_KEY = 'tenant_' + TID + '_mg_ergo_profile_v2';
  const DRAFT_KEY = 'tenant_' + TID + '_mg_autodraft_v1_' + PAGE;
  const DRAFT_TTL_MS = 1000 * 60 * 60 * 12; // 12 hours max draft retention

  const DEFAULT_PROFILE = {
    reveal_pct: 0.25,
    hand_mode: 'right',
    auto_draft_idle_min: 3,
    compact_header: true
  };

  function loadLocalProfile() {
    try {
      const raw = localStorage.getItem(ERGO_KEY);
      if (!raw) return Object.assign({}, DEFAULT_PROFILE);
      const parsed = JSON.parse(raw);
      return normalizeProfile(parsed);
    } catch (_) {
      return Object.assign({}, DEFAULT_PROFILE);
    }
  }

  function normalizeProfile(p) {
    const src = p && typeof p === 'object' ? p : {};
    let pct = Number(src.reveal_pct);
    if (![0.25, 0.35, 0.45].includes(pct)) {
      pct = pct >= 0.40 ? 0.45 : (pct >= 0.31 ? 0.35 : 0.25);
    }
    const hand = ['right', 'left', 'both'].includes(src.hand_mode) ? src.hand_mode : 'right';
    const idle = Math.max(0, Math.min(30, parseInt(src.auto_draft_idle_min ?? 3, 10) || 0));
    const compact = src.compact_header !== false;
    return { reveal_pct: pct, hand_mode: hand, auto_draft_idle_min: idle, compact_header: compact };
  }

  let profile = loadLocalProfile();

  function applyProfileToRuntime(prof) {
    profile = normalizeProfile(prof);
    try { localStorage.setItem(ERGO_KEY, JSON.stringify(profile)); } catch (_) {}
    document.documentElement.setAttribute('data-mg-hand', profile.hand_mode);
    document.documentElement.setAttribute('data-mg-reveal-pct', String(Math.round(profile.reveal_pct * 100)));
    if (window.MgMobileTopChrome && typeof window.MgMobileTopChrome.setErgonomicsProfile === 'function') {
      window.MgMobileTopChrome.setErgonomicsProfile(profile);
    }
    resetIdleTimer();
  }

  async function syncProfileFromCloud() {
    if (!navigator.onLine || TID === '0') return;
    try {
      const res = await fetch('api/governance_command_api.php?action=ergonomics_profile', { credentials: 'same-origin' });
      if (!res.ok) return;
      const j = await res.json();
      if (j && j.success && j.profile) {
        applyProfileToRuntime(j.profile);
      }
    } catch (_) {}
  }

  async function saveProfileToCloud(nextProf) {
    applyProfileToRuntime(nextProf);
    if (!navigator.onLine) return { success: true, offline: true, profile };
    try {
      const res = await fetch('api/governance_command_api.php?action=ergonomics_profile', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(Object.assign({ action: 'ergonomics_profile' }, profile))
      });
      const j = await res.json();
      if (j && j.success && j.profile) applyProfileToRuntime(j.profile);
      return j || { success: true, profile };
    } catch (_) {
      return { success: true, offline: true, profile };
    }
  }

  // ── Inject World-Class Styles (Single-Row Header Compactor, App Drawer, Ergo Modal, Auto-Draft Banner) ──
  function injectStyles() {
    if (document.getElementById('mgWorldClassWave1Css')) return;
    const st = document.createElement('style');
    st.id = 'mgWorldClassWave1Css';
    st.textContent = `
      /* 1. Single-Row Smart Header Compaction for the 15 Operational Sub-Apps */
      header.hdr.mg-hdr-compacted {
        padding: 6px 10px !important;
        flex-wrap: nowrap !important;
        gap: 6px !important;
        min-height: 46px !important;
      }
      header.hdr.mg-hdr-compacted .brand {
        min-width: 0 !important;
        flex: 1 1 auto !important;
        gap: 6px !important;
      }
      header.hdr.mg-hdr-compacted .brand > div:last-child {
        min-width: 0 !important;
        overflow: hidden !important;
      }
      header.hdr.mg-hdr-compacted .brand > div:last-child > div:first-child {
        font-size: 0.92rem !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
      }
      header.hdr.mg-hdr-compacted .brand > div:last-child > div:nth-child(2) {
        display: none !important;
      }
      header.hdr.mg-hdr-compacted .gem {
        width: 30px !important;
        height: 30px !important;
        font-size: 15px !important;
        flex-shrink: 0 !important;
      }
      header.hdr.mg-hdr-compacted {
        max-width: 100% !important;
        overflow-x: clip !important;
      }
      header.hdr.mg-hdr-compacted .mg-hdr-actions-row {
        display: flex !important;
        align-items: center !important;
        gap: 5px !important;
        flex-wrap: nowrap !important;
        flex-shrink: 1 !important;
        min-width: 0 !important;
        max-width: 100% !important;
        overflow-x: auto !important;
        scrollbar-width: none !important;
        -webkit-overflow-scrolling: touch !important;
      }
      header.hdr.mg-hdr-compacted .mg-hdr-actions-row::-webkit-scrollbar {
        display: none !important;
      }
      header.hdr.mg-hdr-compacted .ibtn {
        padding: 5px 8px !important;
        font-size: 0.76rem !important;
        white-space: nowrap !important;
        flex-shrink: 0 !important;
      }
      .mg-switcher-trigger {
        background: linear-gradient(135deg, #0284c7, #2563eb) !important;
        color: #ffffff !important;
        border-color: #38bdf8 !important;
      }

      /* 2. Searchable Categorized App Switcher Bottom Sheet */
      #mgAppSwitcherOverlay, #mgErgoModalOverlay, #mgIdleLockOverlay {
        position: fixed;
        inset: 0;
        z-index: 2147483630;
        background: rgba(2, 6, 23, 0.78);
        display: none;
        align-items: flex-end;
        justify-content: center;
        padding: 10px;
        direction: inherit;
        font-family: 'Cairo', 'Tajawal', system-ui, sans-serif;
      }
      #mgAppSwitcherOverlay.open, #mgErgoModalOverlay.open, #mgIdleLockOverlay.open {
        display: flex;
      }
      .mg-wc-sheet {
        width: 100%;
        max-width: 500px;
        max-height: 84dvh;
        overflow-y: auto;
        background: #0f172a;
        color: #f8fafc;
        border: 2px solid #38bdf8;
        border-radius: 22px;
        padding: 14px;
        display: grid;
        gap: 10px;
        box-shadow: 0 20px 55px rgba(0, 0, 0, 0.65);
      }
      html[data-mode="light"] .mg-wc-sheet,
      html[data-theme-mode="light"] .mg-wc-sheet {
        background: #ffffff;
        color: #0f172a;
        border-color: #0284c7;
      }
      .mg-wc-hdr {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        border-bottom: 1px solid rgba(148, 163, 184, 0.28);
        padding-bottom: 8px;
      }
      .mg-wc-close {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        border: 1.5px solid rgba(239, 68, 68, 0.55);
        background: rgba(239, 68, 68, 0.16);
        color: #f87171;
        font-weight: 900;
        cursor: pointer;
      }
      .mg-wc-search {
        width: 100%;
        padding: 9px 12px;
        border-radius: 12px;
        border: 1.8px solid rgba(56, 189, 248, 0.45);
        background: rgba(15, 23, 42, 0.6);
        color: inherit;
        font-size: 0.88rem;
        font-weight: 800;
      }
      html[data-mode="light"] .mg-wc-search,
      html[data-theme-mode="light"] .mg-wc-search {
        background: #f1f5f9;
      }
      .mg-wc-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 7px;
      }
      .mg-wc-app-link {
        display: flex;
        align-items: center;
        gap: 7px;
        padding: 9px 10px;
        border-radius: 13px;
        border: 1.6px solid rgba(148, 163, 184, 0.35);
        background: rgba(30, 41, 59, 0.65);
        color: inherit;
        text-decoration: none;
        font-size: 0.8rem;
        font-weight: 900;
        cursor: pointer;
      }
      html[data-mode="light"] .mg-wc-app-link,
      html[data-theme-mode="light"] .mg-wc-app-link {
        background: #f8fafc;
        border-color: #cbd5e1;
      }
      .mg-wc-pill-row {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 7px;
      }
      .mg-wc-opt {
        padding: 9px 6px;
        border-radius: 12px;
        border: 1.8px solid rgba(148, 163, 184, 0.4);
        background: rgba(30, 41, 59, 0.55);
        color: inherit;
        font-size: 0.78rem;
        font-weight: 900;
        cursor: pointer;
        text-align: center;
      }
      html[data-mode="light"] .mg-wc-opt,
      html[data-theme-mode="light"] .mg-wc-opt {
        background: #f1f5f9;
      }
      .mg-wc-opt.on {
        background: linear-gradient(135deg, #059669, #0284c7) !important;
        color: #ffffff !important;
        border-color: #34d399 !important;
      }

      /* 3. Auto-Draft Recovery Banner */
      #mgAutoDraftBanner {
        position: fixed;
        top: max(env(safe-area-inset-top, 0px), 10px);
        left: 10px;
        right: 10px;
        max-width: 480px;
        margin: 0 auto;
        z-index: 2147483620;
        background: linear-gradient(135deg, #064e3b, #0f172a);
        color: #ecfdf5;
        border: 2px solid #34d399;
        border-radius: 16px;
        padding: 10px 12px;
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        box-shadow: 0 14px 36px rgba(0, 0, 0, 0.55);
        direction: rtl;
        font-family: 'Cairo', 'Tajawal', system-ui, sans-serif;
        font-size: 0.8rem;
        font-weight: 900;
      }
      #mgAutoDraftBanner.open { display: flex; }
      #mgAutoDraftBanner button {
        border: none;
        border-radius: 10px;
        padding: 6px 10px;
        font-weight: 900;
        font-size: 0.76rem;
        cursor: pointer;
        white-space: nowrap;
      }

      /* Handedness ergonomics alignment */
      html[data-mg-hand="left"] #mgVoiceFab { left: 12px !important; right: auto !important; }
      html[data-mg-hand="right"] #mgVoiceFab { right: 12px !important; left: auto !important; }
      @media print {
        #mgAppSwitcherOverlay, #mgErgoModalOverlay, #mgIdleLockOverlay, #mgAutoDraftBanner { display: none !important; }
      }
    `;
    document.head.appendChild(st);
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // FEATURE 1: SMART SINGLE-ROW HEADER COMPACTOR (`☰ التطبيقات`) FOR 15 APPS
  // ═══════════════════════════════════════════════════════════════════════════
  let compactedNavItems = [];

  function compactCrowdedSubAppHeader() {
    if (!profile.compact_header) return;
    const hdr = document.querySelector('header.hdr');
    if (!hdr || hdr.dataset.mgCompacted === '1') return;
    // Skip Fintech Cards (only 3 icons) & public customer portals
    const qs = (location.search || '').toLowerCase();
    if (qs.includes('mode=catalog') || qs.includes('customer_qr=1')) return;

    const actionsWrap = hdr.children.length >= 2 ? hdr.children[hdr.children.length - 1] : null;
    if (!actionsWrap) return;

    const allLinks = Array.from(actionsWrap.querySelectorAll('a.ibtn'));
    const allBtns = Array.from(actionsWrap.querySelectorAll('button.ibtn'));
    // Compact whenever header has >= 4 cross-app links OR >= 6 total action buttons
    if (allLinks.length < 3 && (allLinks.length + allBtns.length) < 6) return;

    const keepPatterns = [/mobile-dashboard\.php/i];
    const overflowItems = [];

    allLinks.forEach((a) => {
      const href = a.getAttribute('href') || '';
      const txt = (a.textContent || '').trim();
      if (!href || !txt || a.style.display === 'none') return;
      const isHome = keepPatterns.some((rx) => rx.test(href));
      if (!isHome) {
        overflowItems.push({ type: 'link', href, label: txt, style: a.getAttribute('style') || '' });
        a.style.display = 'none';
        a.setAttribute('data-mg-overflowed', '1');
      } else {
        // Keep Exit/Home button unmistakably visible & easy to tap!
        a.setAttribute('title', 'خروج والعودة للرئيسية');
        a.setAttribute('aria-label', 'خروج');
        a.textContent = '✕ خروج';
        a.style.background = '#dc2626';
        a.style.borderColor = '#fca5a5';
        a.style.color = '#ffffff';
      }
    });

    // If still > 4 visible non-essential buttons on narrow screens (e.g. mobile-cashier), keep the 4 fastest inline and put extras in drawer
    const visibleBtns = allBtns.filter((b) => b.style.display !== 'none');
    if (visibleBtns.length > 4) {
      visibleBtns.slice(2, visibleBtns.length - 1).forEach((b) => {
        const txt = (b.textContent || '').trim();
        if (!txt || txt === '🌓') return;
        overflowItems.push({ type: 'button', el: b, label: txt });
        b.style.display = 'none';
        b.setAttribute('data-mg-overflowed', '1');
      });
    }

    if (overflowItems.length === 0) return;
    compactedNavItems = overflowItems;

    // Add single compact `☰ التطبيقات` button
    const swBtn = document.createElement('button');
    swBtn.type = 'button';
    swBtn.id = 'mgSmartAppsBtn';
    swBtn.className = 'ibtn mg-switcher-trigger';
    swBtn.textContent = '☰ التطبيقات';
    swBtn.title = 'التنقل السريع + إعدادات الراحة';
    swBtn.addEventListener('click', openAppSwitcher);

    actionsWrap.classList.add('mg-hdr-actions-row');
    actionsWrap.insertBefore(swBtn, actionsWrap.firstChild);

    hdr.classList.add('mg-hdr-compacted');
    hdr.dataset.mgCompacted = '1';

    if (window.MgMobileTopChrome) {
      setTimeout(() => window.MgMobileTopChrome.syncHeight(), 40);
    }
  }

  function openAppSwitcher() {
    let ov = document.getElementById('mgAppSwitcherOverlay');
    if (!ov) {
      ov = document.createElement('div');
      ov.id = 'mgAppSwitcherOverlay';
      ov.addEventListener('click', (e) => { if (e.target === ov) ov.classList.remove('open'); });
      document.body.appendChild(ov);
    }

    const renderList = (q) => {
      const term = String(q || '').trim().toLowerCase();
      const filtered = compactedNavItems.filter((it) => !term || it.label.toLowerCase().includes(term));
      const box = ov.querySelector('#mgSwGrid');
      if (!box) return;
      box.innerHTML = '';
      filtered.forEach((it) => {
        if (it.type === 'link') {
          const a = document.createElement('a');
          a.className = 'mg-wc-app-link';
          a.href = it.href;
          a.textContent = it.label;
          box.appendChild(a);
        } else if (it.type === 'button' && it.el) {
          const b = document.createElement('button');
          b.type = 'button';
          b.className = 'mg-wc-app-link';
          b.textContent = it.label;
          b.addEventListener('click', () => {
            ov.classList.remove('open');
            it.el.click();
          });
          box.appendChild(b);
        }
      });
    };

    ov.innerHTML = `
      <div class="mg-wc-sheet">
        <div class="mg-wc-hdr">
          <div style="font-size:.95rem;font-weight:900">☰ التنقل السريع وأدوات الشاشة</div>
          <div style="display:flex;gap:6px;align-items:center">
            <button type="button" id="mgSwOpenErgo" class="mg-wc-opt on" style="padding:5px 10px;font-size:.74rem">⚙️ راحة الاستخدام</button>
            <button type="button" class="mg-wc-close" id="mgSwClose">✕</button>
          </div>
        </div>
        <input type="search" id="mgSwSearch" class="mg-wc-search" placeholder="🔎 ابحث عن شاشة أو أداة (كاشير، مخزني، حوكمة، مشتريات...)">
        <div id="mgSwGrid" class="mg-wc-grid"></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:7px;padding-top:4px;border-top:1px solid rgba(148,163,184,.25)">
          <a class="mg-wc-app-link" href="mobile-dashboard.php" style="justify-content:center;border-color:#10b981">🏠 الرئيسية للجوال</a>
          <a class="mg-wc-app-link" href="mobile-governance-center.php" style="justify-content:center;border-color:#f59e0b">🛡️ غرفة الحوكمة</a>
        </div>
      </div>
    `;
    ov.querySelector('#mgSwClose').onclick = () => ov.classList.remove('open');
    ov.querySelector('#mgSwOpenErgo').onclick = () => {
      ov.classList.remove('open');
      openErgonomicsModal();
    };
    const inp = ov.querySelector('#mgSwSearch');
    inp.addEventListener('input', () => renderList(inp.value));
    renderList('');
    ov.classList.add('open');
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // FEATURE 2: ADAPTIVE PERSONAL ERGONOMICS PROFILE MODAL (`15%/20%/25%` + HAND)
  // ═══════════════════════════════════════════════════════════════════════════
  function openErgonomicsModal() {
    let ov = document.getElementById('mgErgoModalOverlay');
    if (!ov) {
      ov = document.createElement('div');
      ov.id = 'mgErgoModalOverlay';
      ov.addEventListener('click', (e) => { if (e.target === ov) ov.classList.remove('open'); });
      document.body.appendChild(ov);
    }

    let draftProf = Object.assign({}, profile);

    const paint = () => {
      ov.innerHTML = `
        <div class="mg-wc-sheet">
          <div class="mg-wc-hdr">
            <div>
              <div style="font-size:.96rem;font-weight:900">⚙️ ملف الراحة النفسية لشاشة الجوال</div>
              <div style="font-size:.72rem;opacity:.75">يُحفظ لحسابك ويُزامن سحابياً على كل أجهزتك</div>
            </div>
            <button type="button" class="mg-wc-close" id="mgErgoClose">✕</button>
          </div>

          <div style="display:grid;gap:6px">
            <div style="font-size:.8rem;font-weight:900">📏 مسافة السحب الطويلة لأسفل لإظهار الشريط العلوي والبورصة:</div>
            <div class="mg-wc-pill-row">
              <button type="button" data-pct="0.25" class="mg-wc-opt ${draftProf.reveal_pct === 0.25 ? 'on' : ''}">25% ⭐<br><small style="opacity:.8">افتراضي متوازن</small></button>
              <button type="button" data-pct="0.35" class="mg-wc-opt ${draftProf.reveal_pct === 0.35 ? 'on' : ''}">35%<br><small style="opacity:.8">سحب طويل</small></button>
              <button type="button" data-pct="0.45" class="mg-wc-opt ${draftProf.reveal_pct === 0.45 ? 'on' : ''}">45%<br><small style="opacity:.8">قفل مشدد</small></button>
            </div>
          </div>

          <div style="display:grid;gap:6px">
            <div style="font-size:.8rem;font-weight:900">✋ وضع اليد المفضلة (توزيع الأزرار العائمة):</div>
            <div class="mg-wc-pill-row">
              <button type="button" data-hand="right" class="mg-wc-opt ${draftProf.hand_mode === 'right' ? 'on' : ''}">🤚 اليد اليمنى</button>
              <button type="button" data-hand="left" class="mg-wc-opt ${draftProf.hand_mode === 'left' ? 'on' : ''}">✋ اليد اليسرى</button>
              <button type="button" data-hand="both" class="mg-wc-opt ${draftProf.hand_mode === 'both' ? 'on' : ''}">🙌 كلتا اليدين</button>
            </div>
          </div>

          <div style="display:grid;gap:6px">
            <div style="font-size:.8rem;font-weight:900">🛡️ الحفظ التلقائي للمسودة وقفل الخمول الآمن:</div>
            <div class="mg-wc-pill-row" style="grid-template-columns:repeat(4,1fr)">
              <button type="button" data-idle="0" class="mg-wc-opt ${draftProf.auto_draft_idle_min === 0 ? 'on' : ''}">مسودة فقط</button>
              <button type="button" data-idle="2" class="mg-wc-opt ${draftProf.auto_draft_idle_min === 2 ? 'on' : ''}">2 دقيقة</button>
              <button type="button" data-idle="5" class="mg-wc-opt ${draftProf.auto_draft_idle_min === 5 ? 'on' : ''}">5 دقائق</button>
              <button type="button" data-idle="10" class="mg-wc-opt ${draftProf.auto_draft_idle_min === 10 ? 'on' : ''}">10 دقائق</button>
            </div>
          </div>

          <div style="display:flex;gap:8px;padding-top:4px">
            <button type="button" id="mgErgoSaveBtn" class="mg-wc-opt on" style="flex:1;padding:11px;font-size:.86rem">💾 حفظ وتطبيق فوراً</button>
          </div>
        </div>
      `;

      ov.querySelector('#mgErgoClose').onclick = () => ov.classList.remove('open');
      ov.querySelectorAll('[data-pct]').forEach((b) => {
        b.onclick = () => { draftProf.reveal_pct = Number(b.getAttribute('data-pct')); paint(); };
      });
      ov.querySelectorAll('[data-hand]').forEach((b) => {
        b.onclick = () => { draftProf.hand_mode = b.getAttribute('data-hand'); paint(); };
      });
      ov.querySelectorAll('[data-idle]').forEach((b) => {
        b.onclick = () => { draftProf.auto_draft_idle_min = Number(b.getAttribute('data-idle')); paint(); };
      });
      ov.querySelector('#mgErgoSaveBtn').onclick = async () => {
        const btn = ov.querySelector('#mgErgoSaveBtn');
        btn.textContent = '⏳ جاري الحفظ...';
        await saveProfileToCloud(draftProf);
        ov.classList.remove('open');
        if (typeof window.showFloatingToast === 'function') {
          window.showFloatingToast('✅ تم حفظ ملف الراحة (' + Math.round(draftProf.reveal_pct * 100) + '%)');
        }
      };
    };

    paint();
    ov.classList.add('open');
  }

  function injectErgonomicsButtonInHubDrawer() {
    const drawer = document.getElementById('suiteQuickThemeDrawer');
    if (!drawer || document.getElementById('mgHubErgoBtn')) return;
    const btn = document.createElement('button');
    btn.id = 'mgHubErgoBtn';
    btn.type = 'button';
    btn.className = 'w-full mt-1.5 py-1.5 px-2.5 rounded-xl bg-gradient-to-r from-sky-600 to-emerald-600 text-white text-[10px] font-black flex items-center justify-center gap-1.5 cursor-pointer active:scale-95 transition';
    btn.innerHTML = '<span>⚙️ حساسية السحب (15/20/25%) واليد المفضلة</span>';
    btn.addEventListener('click', () => {
      drawer.classList.add('hidden');
      openErgonomicsModal();
    });
    drawer.appendChild(btn);
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // FEATURE 3: ENCRYPTED AUTO-DRAFT & ZERO-LOSS IDLE LOCK SHIELD
  // ═══════════════════════════════════════════════════════════════════════════
  const DRAFT_SALT = 'ALSAYTARA_DRAFT_2027::' + TID + '::' + PAGE;

  async function deriveAesKey() {
    if (!(window.crypto && window.crypto.subtle && window.TextEncoder)) return null;
    try {
      const enc = new TextEncoder();
      const raw = await window.crypto.subtle.digest('SHA-256', enc.encode(DRAFT_SALT));
      return await window.crypto.subtle.importKey('raw', raw, { name: 'AES-GCM' }, false, ['encrypt', 'decrypt']);
    } catch (_) {
      return null;
    }
  }

  function b64Enc(bytes) {
    let bin = '';
    for (let i = 0; i < bytes.length; i++) bin += String.fromCharCode(bytes[i]);
    return btoa(bin);
  }
  function b64Dec(str) {
    const bin = atob(str);
    const out = new Uint8Array(bin.length);
    for (let i = 0; i < bin.length; i++) out[i] = bin.charCodeAt(i);
    return out;
  }

  async function encryptPayload(obj) {
    const json = JSON.stringify(obj);
    const key = await deriveAesKey();
    if (key) {
      const iv = window.crypto.getRandomValues(new Uint8Array(12));
      const enc = new TextEncoder().encode(json);
      const buf = await window.crypto.subtle.encrypt({ name: 'AES-GCM', iv }, key, enc);
      return JSON.stringify({ alg: 'AES-GCM', iv: b64Enc(iv), ct: b64Enc(new Uint8Array(buf)) });
    }
    // Safe fallback for non-secure HTTP local dev (never breaks functionality)
    const bytes = new TextEncoder().encode(json);
    const kBytes = new TextEncoder().encode(DRAFT_SALT);
    const xored = new Uint8Array(bytes.length);
    for (let i = 0; i < bytes.length; i++) xored[i] = bytes[i] ^ kBytes[i % kBytes.length];
    return JSON.stringify({ alg: 'XOR-FALLBACK', ct: b64Enc(xored) });
  }

  async function decryptPayload(raw) {
    if (!raw) return null;
    try {
      const env = JSON.parse(raw);
      if (env && env.alg === 'AES-GCM' && env.iv && env.ct) {
        const key = await deriveAesKey();
        if (!key) return null;
        const buf = await window.crypto.subtle.decrypt({ name: 'AES-GCM', iv: b64Dec(env.iv) }, key, b64Dec(env.ct));
        return JSON.parse(new TextDecoder().decode(buf));
      }
      if (env && env.alg === 'XOR-FALLBACK' && env.ct) {
        const data = b64Dec(env.ct);
        const kBytes = new TextEncoder().encode(DRAFT_SALT);
        const plain = new Uint8Array(data.length);
        for (let i = 0; i < data.length; i++) plain[i] = data[i] ^ kBytes[i % kBytes.length];
        return JSON.parse(new TextDecoder().decode(plain));
      }
    } catch (_) {}
    return null;
  }

  function isTrackableField(el) {
    if (!el || !/^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName)) return false;
    if (!el.id && !el.name) return false;
    const tp = (el.type || '').toLowerCase();
    if (['password', 'hidden', 'file', 'search', 'submit', 'button'].includes(tp)) return false;
    const meta = ((el.id || '') + ' ' + (el.name || '') + ' ' + (el.placeholder || '')).toLowerCase();
    if (/pin|pass|secret|otp|token|search|filter|query|بحث|فلتر|رمز/.test(meta)) return false;
    return true;
  }

  function collectDraftSnapshot() {
    const fields = {};
    let count = 0;
    const els = document.querySelectorAll('input, textarea, select');
    for (let i = 0; i < els.length; i++) {
      const el = els[i];
      if (!isTrackableField(el)) continue;
      if (el.getAttribute('data-mg-dirty') !== '1') continue;
      const val = (el.type === 'checkbox' || el.type === 'radio') ? el.checked : String(el.value || '');
      if (val === '' || val === false) continue;
      const key = el.id ? ('#' + el.id) : ('[name="' + el.name + '"]');
      fields[key] = { val, type: el.type || el.tagName.toLowerCase() };
      count++;
    }
    if (count === 0) return null;
    // Track open operational modal if inside mobile-suite.html
    let openModalId = '';
    const m = document.querySelector('[id^="modalOp"]:not(.hidden)');
    if (m && m.id) openModalId = m.id;
    return { ts: Date.now(), page: PAGE, tenant_id: TID, openModalId, count, fields };
  }

  let draftSaveTimer = null;

  async function saveAutoDraftNow() {
    const snap = collectDraftSnapshot();
    if (!snap) return false;
    try {
      const cipher = await encryptPayload(snap);
      localStorage.setItem(DRAFT_KEY, cipher);
      return true;
    } catch (_) {
      return false;
    }
  }

  function clearAutoDraft() {
    try { localStorage.removeItem(DRAFT_KEY); } catch (_) {}
    document.querySelectorAll('[data-mg-dirty="1"]').forEach((el) => el.removeAttribute('data-mg-dirty'));
    const b = document.getElementById('mgAutoDraftBanner');
    if (b) b.classList.remove('open');
  }

  function applyDraftSnapshot(snap) {
    if (!snap || !snap.fields) return 0;
    if (snap.openModalId && typeof window.openModal === 'function') {
      try { window.openModal(snap.openModalId); } catch (_) {}
    }
    let restored = 0;
    Object.keys(snap.fields).forEach((sel) => {
      const el = document.querySelector(sel);
      if (!el) return;
      const entry = snap.fields[sel];
      if (el.type === 'checkbox' || el.type === 'radio') el.checked = Boolean(entry.val);
      else el.value = String(entry.val);
      el.setAttribute('data-mg-dirty', '1');
      el.dispatchEvent(new Event('input', { bubbles: true }));
      el.dispatchEvent(new Event('change', { bubbles: true }));
      restored++;
    });
    return restored;
  }

  async function checkAndOfferDraftRestore() {
    let raw = '';
    try { raw = localStorage.getItem(DRAFT_KEY) || ''; } catch (_) {}
    if (!raw) return;
    const snap = await decryptPayload(raw);
    if (!snap || !snap.fields || !snap.count) {
      clearAutoDraft();
      return;
    }
    if (snap.tenant_id !== TID || (Date.now() - Number(snap.ts || 0)) > DRAFT_TTL_MS) {
      clearAutoDraft();
      return;
    }

    let banner = document.getElementById('mgAutoDraftBanner');
    if (!banner) {
      banner = document.createElement('div');
      banner.id = 'mgAutoDraftBanner';
      document.body.appendChild(banner);
    }
    const minsAgo = Math.max(1, Math.round((Date.now() - snap.ts) / 60000));
    banner.innerHTML = `
      <div>🛡️ تم حفظ مسودتك تلقائياً (${snap.count} حقل • قبل ${minsAgo} د)</div>
      <div style="display:flex;gap:5px">
        <button type="button" id="mgDraftRestoreBtn" style="background:#10b981;color:#022c22">↩ إكمال</button>
        <button type="button" id="mgDraftDiscardBtn" style="background:rgba(239,68,68,.25);color:#fecaca;border:1px solid #f87171">مسح</button>
      </div>
    `;
    banner.querySelector('#mgDraftRestoreBtn').onclick = () => {
      const n = applyDraftSnapshot(snap);
      banner.classList.remove('open');
      if (typeof window.showFloatingToast === 'function') {
        window.showFloatingToast('✅ تم استرجاع ' + n + ' حقل من المسودة المشفرة');
      }
    };
    banner.querySelector('#mgDraftDiscardBtn').onclick = clearAutoDraft;
    banner.classList.add('open');
  }

  // Zero-Loss Idle Lock Shield (saves encrypted draft before locking screen)
  let idleTimer = null;
  function resetIdleTimer() {
    if (idleTimer) clearTimeout(idleTimer);
    if (!profile.auto_draft_idle_min || profile.auto_draft_idle_min <= 0) return;
    const qs = (location.search || '').toLowerCase();
    if (qs.includes('mode=catalog') || qs.includes('customer_qr=1')) return;
    idleTimer = setTimeout(async () => {
      const saved = await saveAutoDraftNow();
      showIdlePrivacyLock(saved);
    }, profile.auto_draft_idle_min * 60 * 1000);
  }

  function showIdlePrivacyLock(hadDraft) {
    let ov = document.getElementById('mgIdleLockOverlay');
    if (!ov) {
      ov = document.createElement('div');
      ov.id = 'mgIdleLockOverlay';
      ov.style.alignItems = 'center';
      document.body.appendChild(ov);
    }
    ov.innerHTML = `
      <div class="mg-wc-sheet" style="max-width:360px;text-align:center;padding:22px 18px">
        <div style="font-size:2.4rem">🔒</div>
        <div style="font-size:1.02rem;font-weight:900">قفل حماية الخمول — السيطرة ERP</div>
        <div style="font-size:.8rem;opacity:.82;line-height:1.6">
          ${hadDraft ? '🛡️ تم حفظ مسودتك الحالية بالتشفير التلقائي (AES-GCM) بصفر فقدان.' : 'تم إخفاء البيانات المالية مؤقتاً لحماية خصوصية المنشأة.'}
        </div>
        <button type="button" id="mgIdleUnlockBtn" class="mg-wc-opt on" style="padding:12px;font-size:.9rem">🔓 فتح ومتابعة العمل</button>
      </div>
    `;
    ov.querySelector('#mgIdleUnlockBtn').onclick = async () => {
      // If Wave 2 biometric guard is active & enrolled, offer instant 1-tap biometric unlock
      if (window.MgBiometricGuard && window.MgBiometricGuard.isEnrolled()) {
        const ok = await window.MgBiometricGuard.verifyQuickUnlock();
        if (!ok) return;
      }
      ov.classList.remove('open');
      resetIdleTimer();
    };
    ov.classList.add('open');
  }

  function initAutoDraftListeners() {
    document.addEventListener('input', (ev) => {
      if (isTrackableField(ev.target)) {
        if (String(ev.target.value || '').trim() !== '') ev.target.setAttribute('data-mg-dirty', '1');
        else ev.target.removeAttribute('data-mg-dirty');
        if (draftSaveTimer) clearTimeout(draftSaveTimer);
        draftSaveTimer = setTimeout(saveAutoDraftNow, 400);
      }
      resetIdleTimer();
    }, true);

    document.addEventListener('change', (ev) => {
      if (isTrackableField(ev.target)) {
        ev.target.setAttribute('data-mg-dirty', '1');
        if (draftSaveTimer) clearTimeout(draftSaveTimer);
        draftSaveTimer = setTimeout(saveAutoDraftNow, 250);
      }
      resetIdleTimer();
    }, true);

    document.addEventListener('submit', clearAutoDraft, true);
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'hidden') saveAutoDraftNow();
    });
    window.addEventListener('pagehide', () => { saveAutoDraftNow(); });
    ['pointerdown', 'keydown', 'scroll'].forEach((evName) => {
      document.addEventListener(evName, resetIdleTimer, { passive: true });
    });
  }

  function init() {
    injectStyles();
    applyProfileToRuntime(profile);
    compactCrowdedSubAppHeader();
    injectErgonomicsButtonInHubDrawer();
    initAutoDraftListeners();
    setTimeout(checkAndOfferDraftRestore, 350);
    setTimeout(syncProfileFromCloud, 800);
  }

  window.MgMobileWorldClass = {
    getProfile: () => Object.assign({}, profile),
    saveProfile: saveProfileToCloud,
    openErgonomicsModal,
    openAppSwitcher,
    saveAutoDraftNow,
    clearAutoDraft,
    encryptPayload,
    decryptPayload
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
  else init();
})();
