/**
 * ═════════════════════════════════════════════════════════════════════════════
 * AL-SAYTARA ERP 2027 — Sovereign Unified Mobile Core (Waves 2 & 4)
 * ═════════════════════════════════════════════════════════════════════════════
 * 1. Sovereign Dual-Currency Engine (عملتان لكل منشأة — أي 2 عملة يختارها المالك)
 * 2. Single Sovereign WAL Outbox (Unified IndexedDB Write-Ahead Log + Dependency Order)
 * 3. Context-Aware Privacy & Whisper Shield (Visual + Voice + Face-Down Flip)
 * 4. Unified Tactile Haptics Engine across ALL 31 mobile screens
 * 5. One-Thumb Omni-Orb + Zero-Anxiety Pulse + Zero-Tap Omni-Lens + L6 What-If Twin
 * 6. PWA Manifest Shortcuts Router (?action=pos|statement|audit|approvals|currencies|twin|voice)
 */
(function () {
  'use strict';
  if (window.__MG_SOVEREIGN_MOBILE_CORE_2027__) return;
  window.__MG_SOVEREIGN_MOBILE_CORE_2027__ = true;

  const qs = (location.search || '').toLowerCase();
  if (qs.includes('mode=catalog') || qs.includes('customer_qr=1')) return;

  const DUAL_API = 'api/sovereign_dual_currency_api.php';
  const TWIN_API = 'api/sovereign_voice_cfo_api.php';
  const WAL_DB = 'MagaiesOfflineIDB_v1';
  const WAL_STORE = 'outbox';

  const DEFAULT_CATALOG = [
    { code: 'OMR', symbol: 'ر.ع', name_ar: 'ريال عماني',    subunit_ar: 'بيسة',  decimals: 3, flag: '🇴🇲', default_zero_guard: 50000 },
    { code: 'SAR', symbol: 'ر.س', name_ar: 'ريال سعودي',    subunit_ar: 'هللة',  decimals: 2, flag: '🇸🇦', default_zero_guard: 500000 },
    { code: 'AED', symbol: 'د.إ', name_ar: 'درهم إماراتي',  subunit_ar: 'فلس',   decimals: 2, flag: '🇦🇪', default_zero_guard: 500000 },
    { code: 'KWD', symbol: 'د.ك', name_ar: 'دينار كويتي',   subunit_ar: 'فلس',   decimals: 3, flag: '🇰🇼', default_zero_guard: 50000 },
    { code: 'QAR', symbol: 'ر.ق', name_ar: 'ريال قطري',     subunit_ar: 'درهم',  decimals: 2, flag: '🇶🇦', default_zero_guard: 500000 },
    { code: 'BHD', symbol: 'د.ب', name_ar: 'دينار بحريني',  subunit_ar: 'فلس',   decimals: 3, flag: '🇧🇭', default_zero_guard: 50000 },
    { code: 'USD', symbol: '$',   name_ar: 'دولار أمريكي',  subunit_ar: 'سنت',   decimals: 2, flag: '🇺🇸', default_zero_guard: 250000 },
    { code: 'EUR', symbol: '€',   name_ar: 'يورو أوروبي',   subunit_ar: 'سنت',   decimals: 2, flag: '🇪🇺', default_zero_guard: 250000 },
    { code: 'GBP', symbol: '£',   name_ar: 'جنيه إسترليني', subunit_ar: 'بنس',   decimals: 2, flag: '🇬🇧', default_zero_guard: 200000 },
    { code: 'SDG', symbol: 'ج.س', name_ar: 'جنيه سوداني',   subunit_ar: 'قرش',   decimals: 2, flag: '🇸🇩', default_zero_guard: 50000000 },
    { code: 'EGP', symbol: 'ج.م', name_ar: 'جنيه مصري',     subunit_ar: 'قرش',   decimals: 2, flag: '🇪🇬', default_zero_guard: 5000000 },
    { code: 'JOD', symbol: 'د.أ', name_ar: 'دينار أردني',   subunit_ar: 'قرش',   decimals: 3, flag: '🇯🇴', default_zero_guard: 150000 },
    { code: 'IQD', symbol: 'د.ع', name_ar: 'دينار عراقي',   subunit_ar: 'فلس',   decimals: 2, flag: '🇮🇶', default_zero_guard: 100000000 },
    { code: 'LYD', symbol: 'د.ل', name_ar: 'دينار ليبي',    subunit_ar: 'درهم',  decimals: 3, flag: '🇱🇾', default_zero_guard: 500000 },
    { code: 'TND', symbol: 'د.ت', name_ar: 'دينار تونسي',   subunit_ar: 'مليم',  decimals: 3, flag: '🇹🇳', default_zero_guard: 500000 },
    { code: 'MAD', symbol: 'د.م', name_ar: 'درهم مغربي',    subunit_ar: 'سنتيم', decimals: 2, flag: '🇲🇦', default_zero_guard: 1000000 },
    { code: 'DZD', symbol: 'د.ج', name_ar: 'دينار جزائري',  subunit_ar: 'سنتيم', decimals: 2, flag: '🇩🇿', default_zero_guard: 20000000 },
    { code: 'YER', symbol: 'ر.ي', name_ar: 'ريال يمني',     subunit_ar: 'فلس',   decimals: 2, flag: '🇾🇪', default_zero_guard: 50000000 },
    { code: 'TRY', symbol: '₺',   name_ar: 'ليرة تركية',    subunit_ar: 'قرش',   decimals: 2, flag: '🇹🇷', default_zero_guard: 5000000 },
    { code: 'CNY', symbol: '¥',   name_ar: 'يوان صيني',     subunit_ar: 'فن',    decimals: 2, flag: '🇨🇳', default_zero_guard: 1000000 },
    { code: 'INR', symbol: '₹',   name_ar: 'روبية هندية',   subunit_ar: 'بيسة',  decimals: 2, flag: '🇮🇳', default_zero_guard: 10000000 },
    { code: 'ETB', symbol: 'Br',  name_ar: 'بر إثيوبي',     subunit_ar: 'سنت',   decimals: 2, flag: '🇪🇹', default_zero_guard: 10000000 },
    { code: 'XAU', symbol: 'غ.ذ', name_ar: 'غرام ذهب 24',   subunit_ar: 'ملغ',   decimals: 3, flag: '🥇', default_zero_guard: 5000 }
  ];

  function getTid() {
    try {
      const u = JSON.parse(localStorage.getItem('user') || '{}');
      return String((typeof window.TID !== 'undefined' && window.TID) || (u && u.tenant_id) || localStorage.getItem('currentTenantId') || (document.cookie.match(/(?:^|;\s*)currentTenantId=(\d+)/) || [])[1] || '0');
    } catch (_) { return '0'; }
  }

  function getToken() {
    try {
      return String(localStorage.getItem('saas_token') || localStorage.getItem('authToken') || localStorage.getItem('token') || '');
    } catch (_) { return ''; }
  }

  function authHeaders(isJson) {
    const h = { Accept: 'application/json' };
    if (isJson) h['Content-Type'] = 'application/json';
    const tok = getToken();
    if (tok) { h.Authorization = 'Bearer ' + tok; h['X-Auth-Token'] = tok; }
    const tid = getTid();
    if (tid && tid !== '0') h['X-Tenant-Id'] = tid;
    return h;
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  }

  // ── 1. Unified Tactile Haptics Engine (All 31 Screens) ──
  const Haptics = {
    tap: () => { if (navigator.vibrate) try { navigator.vibrate(10); } catch (_) {} },
    orb: () => { if (navigator.vibrate) try { navigator.vibrate(16); } catch (_) {} },
    success: () => { if (navigator.vibrate) try { navigator.vibrate([14, 30, 22]); } catch (_) {} },
    warn: () => { if (navigator.vibrate) try { navigator.vibrate([32, 24, 32]); } catch (_) {} },
    error: () => { if (navigator.vibrate) try { navigator.vibrate([55, 35, 55]); } catch (_) {} }
  };
  window.MgHaptics = Haptics;

  function calmToast(msg, tone) {
    let el = document.getElementById('mgSovCoreToast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'mgSovCoreToast';
      el.style.cssText = 'position:fixed;bottom:calc(74px + env(safe-area-inset-bottom,0px));left:50%;transform:translateX(-50%);z-index:2147483630;padding:8px 15px;border-radius:999px;font-family:Cairo,Tajawal,sans-serif;font-weight:900;font-size:.78rem;color:#fff;box-shadow:0 10px 28px rgba(0,0,0,.55);max-width:90vw;text-align:center;direction:rtl;pointer-events:none;transition:opacity .2s;opacity:0';
      document.body.appendChild(el);
    }
    el.style.background = tone === 'err' ? '#b91c1c' : (tone === 'warn' ? '#b45309' : '#0f172a');
    el.style.border = '1.5px solid ' + (tone === 'err' ? '#f87171' : (tone === 'warn' ? '#fbbf24' : '#38bdf8'));
    el.textContent = msg;
    el.style.opacity = '1';
    clearTimeout(el._t);
    el._t = setTimeout(() => { el.style.opacity = '0'; }, 2800);
  }
  window.MgCalmNotice = calmToast;

  // ── 2. Sovereign Dual-Currency Manager (Any 2 Currencies per Tenant) ──
  const K_DUAL = () => 'tenant_' + getTid() + '_dual_currency_v2027';
  let catalogCache = DEFAULT_CATALOG.slice();
  let canEditDual = true;
  let activeDual = {
    configured: false,
    primary: DEFAULT_CATALOG.find((c) => c.code === 'SDG'),
    secondary: DEFAULT_CATALOG.find((c) => c.code === 'USD'),
    exchange_rate: 1.0,
    extra_zero_primary: 50000000,
    extra_zero_secondary: 250000
  };

  function applyDualCurrencyToDom(cfg) {
    if (!cfg || !cfg.primary || !cfg.secondary) return;
    const p = cfg.primary;
    const s = cfg.secondary;
    const rate = Number(cfg.exchange_rate || 1);
    const rateTxt = rate.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: p.decimals ?? 3 });

    // 1. Update known Dual-Currency mobile controls directly by ID
    const priBtnLabels = [
      document.getElementById('finCurBtnSdg'),
      document.getElementById('numpadCurSdg')
    ];
    priBtnLabels.forEach((el) => { if (el) el.textContent = p.symbol + ' ' + p.code; });

    const secBtnLabels = [
      document.getElementById('finCurBtnUsd'),
      document.getElementById('numpadCurUsd')
    ];
    secBtnLabels.forEach((el) => { if (el) el.textContent = s.symbol + ' ' + s.code; });

    const fxBadge = document.getElementById('numpadFxRateBadge');
    if (fxBadge) fxBadge.textContent = `1 ${s.code} = ${rateTxt} ${p.symbol}`;

    const activeSym = document.getElementById('numpadActiveCurSymbol');
    if (activeSym && (activeSym.textContent.trim() === 'ج.س' || activeSym.dataset.dualBound === '1')) {
      activeSym.textContent = p.symbol;
      activeSym.dataset.dualBound = '1';
    }

    // 2. When owner explicitly chose a non-SDG primary currency, dynamically adapt visible static ج.س labels safely
    if (cfg.configured && p.code !== 'SDG' && document.body) {
      const skipTags = new Set(['SCRIPT', 'STYLE', 'TEXTAREA', 'INPUT', 'SELECT', 'OPTION', 'CODE', 'PRE']);
      const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
      let node;
      while ((node = walker.nextNode())) {
        const par = node.parentElement;
        if (!par || skipTags.has(par.tagName) || par.closest('#mgDualCurOverlay')) continue;
        const v = node.nodeValue;
        if (!v) continue;
        if (v.includes('ج.س') || /1\s*USD\s*=\s*[\d,.]+\s*ج\.س/.test(v)) {
          node.nodeValue = v
            .replace(/1\s*USD\s*=\s*[\d,.]+\s*ج\.س/g, `1 ${s.code} = ${rateTxt} ${p.symbol}`)
            .replace(/ج\.س/g, p.symbol);
        }
      }
    }
  }

  let domSyncTimer = null;
  function scheduleDualDomSync() {
    clearTimeout(domSyncTimer);
    domSyncTimer = setTimeout(() => applyDualCurrencyToDom(activeDual), 180);
  }

  function loadCachedDual() {
    try {
      const raw = localStorage.getItem(K_DUAL());
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && parsed.primary && parsed.secondary) activeDual = parsed;
      }
    } catch (_) {}
  }

  function saveCachedDual(cfg) {
    if (!cfg || !cfg.primary || !cfg.secondary) return;
    activeDual = cfg;
    try {
      localStorage.setItem(K_DUAL(), JSON.stringify(cfg));
      localStorage.setItem('tenant_' + getTid() + '_primary_currency', cfg.primary.code);
      localStorage.setItem('tenant_' + getTid() + '_secondary_currency', cfg.secondary.code);
      localStorage.setItem('tenant_' + getTid() + '_exchange_rate', String(cfg.exchange_rate || 1));
    } catch (_) {}
    try {
      window.dispatchEvent(new CustomEvent('mg:dual-currency-changed', { detail: cfg }));
    } catch (_) {}
    updateOrbBadge();
    scheduleDualDomSync();
  }

  async function syncDualFromServer() {
    if (navigator.onLine === false) return activeDual;
    try {
      const res = await fetch(DUAL_API + '?action=get', { credentials: 'same-origin', headers: authHeaders(false) });
      if (!res.ok) return activeDual;
      const j = await res.json();
      if (j && j.success) {
        if (Array.isArray(j.catalog) && j.catalog.length) catalogCache = j.catalog;
        if (typeof j.can_edit === 'boolean') canEditDual = j.can_edit;
        if (j.config) saveCachedDual(j.config);
      }
    } catch (_) {}
    return activeDual;
  }

  function formatDual(amountPrimary) {
    const n = Number(amountPrimary || 0);
    const p = activeDual.primary || DEFAULT_CATALOG[9];
    const s = activeDual.secondary || DEFAULT_CATALOG[6];
    const rate = Math.max(0.000001, Number(activeDual.exchange_rate || 1));
    const pFmt = n.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: p.decimals ?? 2 });
    const sFmt = (n / rate).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: s.decimals ?? 2 });
    return {
      primaryText: pFmt + ' ' + p.symbol,
      secondaryText: sFmt + ' ' + s.symbol,
      combined: pFmt + ' ' + p.symbol + ' (' + sFmt + ' ' + s.symbol + ')'
    };
  }

  window.MgDualCurrency = {
    getActive: () => activeDual,
    getCatalog: () => catalogCache,
    refresh: syncDualFromServer,
    format: formatDual,
    openPicker: () => openDualCurrencyModal()
  };

  // ── 3. Context-Aware Privacy & Whisper Shield (Visual + Voice + Flip) ──
  function isPrivacyOn() {
    try {
      const tid = getTid();
      return document.documentElement.classList.contains('v14-privacy-on') ||
        document.documentElement.classList.contains('privacy-mode') ||
        (document.body && document.body.classList.contains('privacy-mode')) ||
        localStorage.getItem('tenant_' + tid + '_v14_privacy') === '1' ||
        localStorage.getItem('privacyMode') === 'true' ||
        localStorage.getItem('suitePrivacyMode') === '1';
    } catch (_) { return false; }
  }

  function setPrivacy(on) {
    const flag = !!on;
    const tid = getTid();
    document.documentElement.classList.toggle('v14-privacy-on', flag);
    document.documentElement.classList.toggle('privacy-mode', flag);
    if (document.body) document.body.classList.toggle('privacy-mode', flag);
    try {
      localStorage.setItem('tenant_' + tid + '_v14_privacy', flag ? '1' : '0');
      localStorage.setItem('privacyMode', flag ? 'true' : 'false');
      localStorage.setItem('suitePrivacyMode', flag ? '1' : '0');
    } catch (_) {}
    document.querySelectorAll('.kv, #totMain, #totAlt, #profitInfo, #cdsTotal, [data-sensitive-amount]').forEach((el) => {
      if (flag) {
        if (!el.getAttribute('data-v14-orig')) el.setAttribute('data-v14-orig', el.textContent);
        el.textContent = '*****';
        el.setAttribute('data-v14-masked', '1');
      } else if (el.getAttribute('data-v14-masked') === '1') {
        el.textContent = el.getAttribute('data-v14-orig') || el.textContent;
        el.removeAttribute('data-v14-masked');
      }
    });
    if (flag && window.MgVoiceCommand && typeof window.MgVoiceCommand.stop === 'function') {
      try { window.MgVoiceCommand.stop(); } catch (_) {}
    }
    Haptics.tap();
    calmToast(flag ? '👁️ درع الخصوصية الشامل نشط (تم إخفاء الأرقام وكتم الصوت)' : '👁️ تم إيقاف درع الخصوصية');
    try { window.dispatchEvent(new CustomEvent('mg:privacy-changed', { detail: { active: flag } })); } catch (_) {}
  }

  window.MgPrivacyShield = {
    isActive: isPrivacyOn,
    set: setPrivacy,
    toggle: () => setPrivacy(!isPrivacyOn())
  };

  // Context-Aware Face-Down Flip Auto-Shield (Privacy Shield on Flip)
  let flipTriggered = false;
  if (typeof window.DeviceOrientationEvent !== 'undefined') {
    window.addEventListener('deviceorientation', (ev) => {
      if (ev && typeof ev.beta === 'number') {
        if (Math.abs(ev.beta) > 155 && !flipTriggered) {
          flipTriggered = true;
          if (!isPrivacyOn()) setPrivacy(true);
        } else if (Math.abs(ev.beta) < 110) {
          flipTriggered = false;
        }
      }
    }, { passive: true });
  }

  // ── 4. Single Sovereign WAL Outbox (Unified Chronological IndexedDB Queue) ──
  const DEP_PRIORITY = { customer: 1, supplier: 1, item: 1, sales_invoice: 2, purchase_invoice: 2, save_voucher: 3, receipt: 3, payment: 3, delivery: 4 };

  function openWalDb() {
    return new Promise((resolve) => {
      if (!('indexedDB' in window)) return resolve(null);
      try {
        const req = indexedDB.open(WAL_DB, 2);
        req.onupgradeneeded = (e) => {
          const db = e.target.result;
          if (!db.objectStoreNames.contains(WAL_STORE)) db.createObjectStore(WAL_STORE, { keyPath: 'id' });
          if (!db.objectStoreNames.contains('meta')) db.createObjectStore('meta', { keyPath: 'key' });
          if (!db.objectStoreNames.contains('synced_ack')) db.createObjectStore('synced_ack', { keyPath: 'offline_id' });
        };
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => resolve(null);
      } catch (_) { resolve(null); }
    });
  }

  function makeUuid(prefix) {
    return (prefix || 'wal') + '_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
  }

  async function enqueueWal(action, payload, label, endpoint) {
    const id = (payload && (payload.idempotencyKey || payload.offline_id)) || makeUuid('mg_wal');
    const cleanPayload = Object.assign({}, payload || {}, { idempotencyKey: id, offline_id: id });
    const rec = {
      id,
      tenant_id: getTid(),
      endpoint: endpoint || 'api/mirror_sync.php',
      action: String(action || 'save_voucher'),
      priority: DEP_PRIORITY[String(action || '').toLowerCase()] || 3,
      payload: cleanPayload,
      label: label || action,
      createdAt: Date.now(),
      auth_token: getToken()
    };
    const db = await openWalDb();
    if (db) {
      await new Promise((res) => {
        try {
          const tx = db.transaction([WAL_STORE], 'readwrite');
          tx.objectStore(WAL_STORE).put(rec);
          tx.oncomplete = () => res(true);
          tx.onerror = () => res(false);
        } catch (_) { res(false); }
      });
    }
    if ('serviceWorker' in navigator && 'SyncManager' in window) {
      navigator.serviceWorker.ready.then((reg) => reg.sync.register('magaiees-outbox-sync')).catch(() => {});
    }
    updateOrbBadge();
    return rec;
  }

  async function listWal() {
    const db = await openWalDb();
    if (!db) return [];
    const items = await new Promise((res) => {
      try {
        const tx = db.transaction([WAL_STORE], 'readonly');
        const req = tx.objectStore(WAL_STORE).getAll();
        req.onsuccess = () => res(req.result || []);
        req.onerror = () => res([]);
      } catch (_) { res([]); }
    });
    return items.sort((a, b) => ((a.priority || 3) - (b.priority || 3)) || ((a.createdAt || 0) - (b.createdAt || 0)));
  }

  async function postOrQueueWal(action, payload, label, endpoint) {
    const ep = endpoint || 'api/mirror_sync.php';
    const id = (payload && payload.idempotencyKey) || makeUuid('mg_wal');
    const bodyObj = Object.assign({}, payload || {}, { idempotencyKey: id });
    if (navigator.onLine !== false) {
      try {
        const url = ep.includes('?') ? ep : (ep + '?action=' + encodeURIComponent(action));
        const res = await fetch(url, {
          method: 'POST',
          credentials: 'same-origin',
          headers: authHeaders(true),
          body: JSON.stringify(bodyObj)
        });
        const j = await res.json().catch(() => ({ success: false }));
        if (res.ok && (j.success || j.status === 'ok' || j.idempotent_replay)) {
          Haptics.success();
          return j;
        }
        if (res.status >= 400 && res.status < 500) {
          Haptics.warn();
          return j;
        }
      } catch (_) {}
    }
    await enqueueWal(action, bodyObj, label, ep);
    Haptics.warn();
    return { success: true, queued_offline: true, idempotencyKey: id };
  }

  async function flushWal(silent) {
    if (navigator.onLine === false) return { synced: 0, pending: (await listWal()).length };
    const items = await listWal();
    if (!items.length) return { synced: 0, pending: 0 };
    const db = await openWalDb();
    let synced = 0;
    for (const item of items) {
      try {
        const ep = item.endpoint || 'api/mirror_sync.php';
        const url = ep.includes('?') ? ep : (ep + '?action=' + encodeURIComponent(item.action || 'save_voucher'));
        const res = await fetch(url, {
          method: 'POST',
          credentials: 'same-origin',
          headers: authHeaders(true),
          body: JSON.stringify(item.payload || {})
        });
        const j = await res.json().catch(() => ({}));
        if (res.ok && (j.success || j.status === 'ok' || j.idempotent_replay)) {
          synced++;
          if (db) {
            await new Promise((r) => {
              const tx = db.transaction([WAL_STORE], 'readwrite');
              tx.objectStore(WAL_STORE).delete(item.id);
              tx.oncomplete = () => r();
              tx.onerror = () => r();
            });
          }
        }
      } catch (_) {}
    }
    const remaining = (await listWal()).length;
    updateOrbBadge();
    if (synced > 0 && !silent) {
      Haptics.success();
      calmToast('✅ تمت المزامنة الذرية لـ ' + synced + ' عملية أوفلاين بنجاح');
    }
    return { synced, pending: remaining };
  }

  // Migrate any stranded legacy localStorage queues into the single Sovereign WAL automatically
  async function consolidateLegacyQueues() {
    try {
      const legacyKeys = ['magaies_mobile_offline_queue', 'tenant_' + getTid() + '_v14_outbox'];
      for (const k of legacyKeys) {
        const raw = localStorage.getItem(k);
        if (!raw || raw === '[]') continue;
        const arr = JSON.parse(raw);
        if (Array.isArray(arr) && arr.length) {
          for (const op of arr) {
            await enqueueWal(op.action || op.type || 'save_voucher', op.payload || op, op.label || 'عملية أوفلاين مُرحّلة', op.endpoint || 'api/mirror_sync.php');
          }
          localStorage.setItem(k, '[]');
        }
      }
    } catch (_) {}
  }

  window.MgSovereignWAL = {
    enqueue: enqueueWal,
    list: listWal,
    postOrQueue: postOrQueueWal,
    flush: flushWal
  };

  window.addEventListener('online', () => { flushWal(false).catch(() => {}); });

  // ── 5. Styles for One-Thumb Omni-Orb, Zero-Anxiety Pulse, Dual-Currency Picker & L6 Twin ──
  function injectCoreStyles() {
    if (document.getElementById('mgSovCoreCss2027')) return;
    const st = document.createElement('style');
    st.id = 'mgSovCoreCss2027';
    st.textContent = `
      #mgOmniOrb {
        position: fixed;
        bottom: calc(68px + env(safe-area-inset-bottom, 0px));
        left: 12px;
        z-index: 2147483625;
        height: 44px;
        padding: 0 12px;
        border-radius: 999px;
        border: 1.8px solid rgba(56,189,248,.72);
        background: linear-gradient(135deg, rgba(15,23,42,.95), rgba(30,41,59,.95));
        color: #f8fafc;
        font-family: Cairo, Tajawal, sans-serif;
        font-size: .74rem;
        font-weight: 900;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 10px 26px rgba(0,0,0,.45);
        cursor: pointer;
        backdrop-filter: blur(8px);
        direction: rtl;
      }
      #mgOmniOrb .orb-dot {
        width: 9px; height: 9px; border-radius: 999px; background: #10b981;
        box-shadow: 0 0 8px #10b981; flex-shrink: 0;
      }
      #mgOmniOrb .orb-dot.warn { background: #f59e0b; box-shadow: 0 0 8px #f59e0b; }
      #mgOmniOrb .orb-badge {
        background: #f59e0b; color: #0f172a; border-radius: 999px;
        padding: 1px 6px; font-size: .66rem; font-weight: 900; display: none;
      }
      .mg-sov-ov {
        position: fixed; inset: 0; z-index: 2147483632;
        background: rgba(2, 6, 23, .76); backdrop-filter: blur(6px);
        display: none; align-items: flex-end; justify-content: center;
        padding: 10px; direction: rtl; font-family: Cairo, Tajawal, sans-serif;
      }
      .mg-sov-ov.open { display: flex; }
      .mg-sov-sheet {
        width: 100%; max-width: 500px; max-height: 88dvh; overflow-y: auto;
        background: #0b1224; color: #f8fafc;
        border: 2px solid rgba(56,189,248,.65); border-radius: 24px 24px 18px 18px;
        padding: 14px; display: grid; gap: 10px;
        box-shadow: 0 24px 60px rgba(0,0,0,.72);
      }
      html[data-mode="light"] .mg-sov-sheet, html[data-theme-mode="light"] .mg-sov-sheet {
        background: #f8fafc; color: #0f172a; border-color: #0284c7;
      }
      .mg-sov-hdr { display: flex; justify-content: space-between; align-items: center; gap: 8px; border-bottom: 1px solid rgba(148,163,184,.25); padding-bottom: 8px; }
      .mg-sov-x { width: 34px; height: 34px; border-radius: 10px; border: 1px solid rgba(148,163,184,.35); background: transparent; color: inherit; font-weight: 900; cursor: pointer; }
      .mg-sov-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
      .mg-sov-tile {
        padding: 11px 10px; border-radius: 14px; border: 1.5px solid rgba(56,189,248,.35);
        background: rgba(30,41,59,.75); color: inherit; cursor: pointer;
        text-align: right; display: grid; gap: 3px; font-family: inherit;
      }
      html[data-mode="light"] .mg-sov-tile, html[data-theme-mode="light"] .mg-sov-tile { background: #ffffff; border-color: #cbd5e1; }
      .mg-sov-tile b { font-size: .82rem; }
      .mg-sov-tile span { font-size: .69rem; opacity: .8; }
      .mg-sov-inp, .mg-sov-sel {
        width: 100%; padding: 10px 11px; border-radius: 12px;
        border: 1.6px solid rgba(56,189,248,.5); background: #0f172a; color: #fff;
        font-family: inherit; font-size: .86rem; font-weight: 800; outline: none;
      }
      html[data-mode="light"] .mg-sov-inp, html[data-mode="light"] .mg-sov-sel,
      html[data-theme-mode="light"] .mg-sov-inp, html[data-theme-mode="light"] .mg-sov-sel {
        background: #ffffff; color: #0f172a;
      }
      .mg-sov-btn-go {
        width: 100%; padding: 12px; border: none; border-radius: 14px;
        background: linear-gradient(135deg, #059669, #0284c7); color: #fff;
        font-family: inherit; font-size: .88rem; font-weight: 900; cursor: pointer;
      }
      .mg-pulse-bar {
        padding: 10px 12px; border-radius: 14px; display: flex; align-items: center;
        justify-content: space-between; gap: 8px;
        background: linear-gradient(135deg, rgba(16,185,129,.18), rgba(2,132,199,.18));
        border: 1.5px solid rgba(16,185,129,.55);
      }
      @media print { #mgOmniOrb, .mg-sov-ov { display: none !important; } }
    `;
    document.head.appendChild(st);
  }

  // ── 6. One-Thumb Omni-Orb + Zero-Anxiety Pulse Sheet ──
  function ensureOmniOrb() {
    if (document.getElementById('mgOmniOrb')) return;
    const btn = document.createElement('button');
    btn.id = 'mgOmniOrb';
    btn.type = 'button';
    btn.title = 'كرة الإبهام السيادية: عملتا المنشأة، الطمأنينة، الخصوصية، العدسة، ومحاكي ماذا لو';
    btn.innerHTML = '<span class="orb-dot" id="mgOrbDot"></span><span id="mgOrbPair">💱 SDG/USD</span><span class="orb-badge" id="mgOrbWalCnt">0</span>';
    btn.onclick = () => { Haptics.orb(); openOmniHubSheet(); };
    document.body.appendChild(btn);
    updateOrbBadge();
  }

  async function updateOrbBadge() {
    const pairEl = document.getElementById('mgOrbPair');
    const dotEl = document.getElementById('mgOrbDot');
    const cntEl = document.getElementById('mgOrbWalCnt');
    if (pairEl && activeDual && activeDual.primary && activeDual.secondary) {
      pairEl.textContent = (activeDual.primary.flag || '💱') + ' ' + activeDual.primary.code + '/' + activeDual.secondary.code;
    }
    const pending = (await listWal()).length;
    if (cntEl) {
      cntEl.textContent = String(pending);
      cntEl.style.display = pending > 0 ? 'inline-block' : 'none';
    }
    if (dotEl) {
      dotEl.classList.toggle('warn', pending > 0 || navigator.onLine === false);
    }
  }

  async function openOmniHubSheet() {
    let ov = document.getElementById('mgOmniHubOverlay');
    if (!ov) {
      ov = document.createElement('div');
      ov.id = 'mgOmniHubOverlay';
      ov.className = 'mg-sov-ov';
      ov.onclick = (e) => { if (e.target === ov) ov.classList.remove('open'); };
      document.body.appendChild(ov);
    }
    const pending = (await listWal()).length;
    const online = navigator.onLine !== false;
    const priv = isPrivacyOn();
    const p = activeDual.primary || DEFAULT_CATALOG[9];
    const s = activeDual.secondary || DEFAULT_CATALOG[6];
    const pulseColor = !online ? '#f59e0b' : (pending > 0 ? '#38bdf8' : '#10b981');
    const pulseText = !online
      ? '📶 وضع الأوفلاين الذري الآمن — عملياتك محفوظة في السجل الموحّد'
      : (pending > 0 ? `⚡ جاهز لمزامنة ${pending} عملية أوفلاين ذرية` : '🟢 نبضة الطمأنينة: المنظومة متوازنة 0.00 وآمنة 100%');

    ov.innerHTML = `
      <div class="mg-sov-sheet">
        <div class="mg-sov-hdr">
          <div><b style="font-size:.94rem">🧭 نواة الإبهام الواحد السيادية</b><div style="font-size:.7rem;opacity:.8">تحكم كامل بلمسة واحدة • سرعة • راحة نفسية</div></div>
          <button type="button" class="mg-sov-x" id="mgOmniClose">✕</button>
        </div>
        <div class="mg-pulse-bar" style="border-color:${pulseColor}">
          <div style="font-size:.77rem;font-weight:900;line-height:1.45">${pulseText}</div>
          ${pending > 0 ? '<button type="button" id="mgOmniFlushBtn" style="padding:6px 10px;border-radius:10px;border:none;background:#0284c7;color:#fff;font-weight:900;font-size:.72rem;cursor:pointer">مزامنة الآن</button>' : ''}
        </div>
        <div class="mg-sov-grid">
          <button type="button" class="mg-sov-tile" id="mgOmniDualBtn">
            <b>💱 عملتا المنشأة (2)</b>
            <span>${esc(p.flag || '')} ${esc(p.code)} + ${esc(s.flag || '')} ${esc(s.code)} • سعر ${esc(activeDual.exchange_rate)}</span>
          </button>
          <button type="button" class="mg-sov-tile" id="mgOmniVoiceBtn">
            <b>🎙️ البروفيسور الصوتي</b>
            <span>حوار صوتي حي + تنفيذ أوامر فوري</span>
          </button>
          <button type="button" class="mg-sov-tile" id="mgOmniLensBtn">
            <b>📷 العدسة الذكية (Omni-Lens)</b>
            <span>بنكك • باركود • فاتورة مورد • QR</span>
          </button>
          <button type="button" class="mg-sov-tile" id="mgOmniPrivBtn">
            <b>${priv ? '🔓 إظهار الأرقام والصوت' : '👁️ درع الخصوصية الشامل'}</b>
            <span>${priv ? 'الوضع الصامت والمخفي مفعّل الآن' : 'إخفاء الأرقام + كتم الصوت فوراً'}</span>
          </button>
          <button type="button" class="mg-sov-tile" id="mgOmniTwinBtn">
            <b>🔮 محاكي ماذا لو (L6)</b>
            <span>توقّع السيولة 30/60/90 يوماً قبل القرار</span>
          </button>
          <button type="button" class="mg-sov-tile" id="mgOmniVoucherBtn">
            <b>🧾 سند سريع (قبض/صرف)</b>
            <span>إدخال إبهامي فوري بعملتي المنشأة</span>
          </button>
        </div>
      </div>
    `;
    ov.classList.add('open');
    ov.querySelector('#mgOmniClose').onclick = () => ov.classList.remove('open');
    const flushBtn = ov.querySelector('#mgOmniFlushBtn');
    if (flushBtn) flushBtn.onclick = async () => { await flushWal(false); openOmniHubSheet(); };
    ov.querySelector('#mgOmniDualBtn').onclick = () => { ov.classList.remove('open'); openDualCurrencyModal(); };
    ov.querySelector('#mgOmniVoiceBtn').onclick = () => {
      ov.classList.remove('open');
      if (window.MgVoiceCommand && typeof window.MgVoiceCommand.open === 'function') window.MgVoiceCommand.open(true);
      else calmToast('🎙️ البروفيسور الصوتي قيد التحميل...');
    };
    ov.querySelector('#mgOmniLensBtn').onclick = () => { ov.classList.remove('open'); openOmniLensPicker(); };
    ov.querySelector('#mgOmniPrivBtn').onclick = () => { setPrivacy(!isPrivacyOn()); ov.classList.remove('open'); };
    ov.querySelector('#mgOmniTwinBtn').onclick = () => { ov.classList.remove('open'); openDigitalTwinModal(); };
    ov.querySelector('#mgOmniVoucherBtn').onclick = () => { ov.classList.remove('open'); location.href = 'mobile-voucher.php'; };
  }

  // ── 7. Owner 2-Currency Picker Modal (صاحب كل منشأة يختار أي 2 عملة!) ──
  function openDualCurrencyModal() {
    let ov = document.getElementById('mgDualCurOverlay');
    if (!ov) {
      ov = document.createElement('div');
      ov.id = 'mgDualCurOverlay';
      ov.className = 'mg-sov-ov';
      ov.onclick = (e) => { if (e.target === ov) ov.classList.remove('open'); };
      document.body.appendChild(ov);
    }
    const p = activeDual.primary || DEFAULT_CATALOG[9];
    const s = activeDual.secondary || DEFAULT_CATALOG[6];
    const optsHtml = (selectedCode) => catalogCache.map((c) =>
      `<option value="${esc(c.code)}" ${c.code === selectedCode ? 'selected' : ''}>${esc(c.flag || '💱')} ${esc(c.name_ar)} (${esc(c.code)} — ${esc(c.symbol)})</option>`
    ).join('') + '<option value="__CUSTOM__">✨ عملة مخصصة أخرى...</option>';

    ov.innerHTML = `
      <div class="mg-sov-sheet">
        <div class="mg-sov-hdr">
          <div><b style="font-size:.94rem">💱 إعداد عملتي المنشأة (أي 2 عملة)</b><div style="font-size:.7rem;opacity:.8">يختار المالك أي عملتين عالميتين وتُطبّق تلقائياً على التفقيط والصوت والحوكمة</div></div>
          <button type="button" class="mg-sov-x" id="mgDualClose">✕</button>
        </div>
        <div style="display:grid;gap:8px">
          <label style="font-size:.76rem;font-weight:900">1️⃣ العملة الأولى (الأساسية للدفاتر والتقارير)</label>
          <select id="mgDualPrimarySel" class="mg-sov-sel">${optsHtml(p.code)}</select>
          <div id="mgDualPrimaryCustom" style="display:none;grid-template-columns:1fr 1fr 1fr;gap:6px">
            <input id="mgDualPCode" class="mg-sov-inp" placeholder="الرمز (OMR)" maxlength="8">
            <input id="mgDualPSym" class="mg-sov-inp" placeholder="الاختصار (ر.ع)" maxlength="10">
            <input id="mgDualPName" class="mg-sov-inp" placeholder="الاسم بالعربي">
          </div>

          <label style="font-size:.76rem;font-weight:900">2️⃣ العملة الثانية (الموازية للتسعير والتقارير)</label>
          <select id="mgDualSecondarySel" class="mg-sov-sel">${optsHtml(s.code)}</select>
          <div id="mgDualSecondaryCustom" style="display:none;grid-template-columns:1fr 1fr 1fr;gap:6px">
            <input id="mgDualSCode" class="mg-sov-inp" placeholder="الرمز (USD)" maxlength="8">
            <input id="mgDualSSym" class="mg-sov-inp" placeholder="الاختصار ($)" maxlength="10">
            <input id="mgDualSName" class="mg-sov-inp" placeholder="الاسم بالعربي">
          </div>

          <label id="mgDualRateLbl" style="font-size:.76rem;font-weight:900">⚖️ سعر الصرف (كم يساوي 1 ${esc(s.code)} بالـ ${esc(p.code)}؟)</label>
          <input id="mgDualRateInp" type="number" step="any" min="0.000001" class="mg-sov-inp" dir="ltr" style="text-align:center;font-family:monospace;font-size:1rem" value="${esc(activeDual.exchange_rate || 1)}">

          <div id="mgDualPreview" style="padding:9px 11px;border-radius:12px;background:rgba(2,132,199,.16);border:1px solid rgba(56,189,248,.45);font-size:.75rem;line-height:1.55"></div>
          <div id="mgDualMsg" style="font-size:.76rem;font-weight:800;display:none"></div>
          <button type="button" class="mg-sov-btn-go" id="mgDualSaveBtn" ${canEditDual ? '' : 'disabled style="opacity:.5"'}>✅ اعتماد عملتي المنشأة وختمهما تشفيرياً</button>
        </div>
      </div>
    `;
    ov.classList.add('open');

    const pSel = ov.querySelector('#mgDualPrimarySel');
    const sSel = ov.querySelector('#mgDualSecondarySel');
    const pCust = ov.querySelector('#mgDualPrimaryCustom');
    const sCust = ov.querySelector('#mgDualSecondaryCustom');
    const rateInp = ov.querySelector('#mgDualRateInp');
    const rateLbl = ov.querySelector('#mgDualRateLbl');
    const prevEl = ov.querySelector('#mgDualPreview');
    const msgEl = ov.querySelector('#mgDualMsg');

    const resolveChoice = (sel, cId, sId, nId) => {
      if (sel.value === '__CUSTOM__') {
        const code = (ov.querySelector(cId).value || 'CUR').trim().toUpperCase();
        return { code, symbol: (ov.querySelector(sId).value || code).trim(), name_ar: (ov.querySelector(nId).value || code).trim(), subunit_ar: 'سنت', decimals: 2 };
      }
      return catalogCache.find((x) => x.code === sel.value) || DEFAULT_CATALOG[0];
    };

    const refreshPreview = () => {
      pCust.style.display = pSel.value === '__CUSTOM__' ? 'grid' : 'none';
      sCust.style.display = sSel.value === '__CUSTOM__' ? 'grid' : 'none';
      const pMeta = resolveChoice(pSel, '#mgDualPCode', '#mgDualPSym', '#mgDualPName');
      const sMeta = resolveChoice(sSel, '#mgDualSCode', '#mgDualSSym', '#mgDualSName');
      const r = Math.max(0.000001, parseFloat(rateInp.value || '1') || 1);
      rateLbl.textContent = `⚖️ سعر الصرف (1 ${sMeta.name_ar} [${sMeta.code}] = كم ${pMeta.name_ar} [${pMeta.code}]؟)`;
      const sampleTaf = typeof window.alsaytaraTafqeet === 'function' ? window.alsaytaraTafqeet(125.5, pMeta) : '';
      prevEl.innerHTML = `<b>معاينة حية:</b> 100 ${esc(sMeta.symbol)} = <b>${(100 * r).toLocaleString('en-US', { maximumFractionDigits: pMeta.decimals || 2 })} ${esc(pMeta.symbol)}</b>` +
        (sampleTaf ? `<br><span style="color:#38bdf8">التفقيط: ${esc(sampleTaf)}</span>` : '');
    };

    [pSel, sSel, rateInp].forEach((el) => el.addEventListener('input', refreshPreview));
    [pSel, sSel].forEach((el) => el.addEventListener('change', refreshPreview));
    refreshPreview();

    ov.querySelector('#mgDualClose').onclick = () => ov.classList.remove('open');
    ov.querySelector('#mgDualSaveBtn').onclick = async () => {
      const pMeta = resolveChoice(pSel, '#mgDualPCode', '#mgDualPSym', '#mgDualPName');
      const sMeta = resolveChoice(sSel, '#mgDualSCode', '#mgDualSSym', '#mgDualSName');
      const rate = parseFloat(rateInp.value || '0') || 0;
      if (pMeta.code === sMeta.code) {
        Haptics.error();
        msgEl.style.display = 'block'; msgEl.style.color = '#f87171';
        msgEl.textContent = '⚠️ اختر عملتين مختلفتين — لا يمكن تكرار نفس العملة.';
        return;
      }
      if (rate <= 0) {
        Haptics.error();
        msgEl.style.display = 'block'; msgEl.style.color = '#f87171';
        msgEl.textContent = '⚠️ أدخل سعر صرف أكبر من صفر.';
        return;
      }
      const btn = ov.querySelector('#mgDualSaveBtn');
      btn.disabled = true; btn.textContent = '⏳ جاري الاعتماد والختم...';
      try {
        const res = await fetch(DUAL_API, {
          method: 'POST',
          credentials: 'same-origin',
          headers: authHeaders(true),
          body: JSON.stringify({
            action: 'save',
            primary_code: pMeta.code, primary_symbol: pMeta.symbol, primary_name_ar: pMeta.name_ar,
            primary_subunit_ar: pMeta.subunit_ar || 'قرش', primary_decimals: pMeta.decimals ?? 2,
            secondary_code: sMeta.code, secondary_symbol: sMeta.symbol, secondary_name_ar: sMeta.name_ar,
            secondary_subunit_ar: sMeta.subunit_ar || 'سنت', secondary_decimals: sMeta.decimals ?? 2,
            exchange_rate: rate
          })
        });
        const j = await res.json();
        if (j && j.success && j.config) {
          saveCachedDual(j.config);
          Haptics.success();
          calmToast(`✅ تم اعتماد ${pMeta.code} + ${sMeta.code} بنجاح!`);
          ov.classList.remove('open');
        } else {
          Haptics.error();
          msgEl.style.display = 'block'; msgEl.style.color = '#f87171';
          msgEl.textContent = (j && j.error) || 'تعذر حفظ إعدادات العملتين';
        }
      } catch (_) {
        Haptics.error();
        msgEl.style.display = 'block'; msgEl.style.color = '#f87171';
        msgEl.textContent = '📶 تعذر الاتصال بالخادم — تأكد من الشبكة';
      } finally {
        btn.disabled = false; btn.textContent = '✅ اعتماد عملتي المنشأة وختمهما تشفيرياً';
      }
    };
  }

  // ── 8. Zero-Tap Omni-Lens Unified Camera Switcher ──
  function openOmniLensPicker() {
    let ov = document.getElementById('mgOmniLensOverlay');
    if (!ov) {
      ov = document.createElement('div');
      ov.id = 'mgOmniLensOverlay';
      ov.className = 'mg-sov-ov';
      ov.onclick = (e) => { if (e.target === ov) ov.classList.remove('open'); };
      document.body.appendChild(ov);
    }
    ov.innerHTML = `
      <div class="mg-sov-sheet">
        <div class="mg-sov-hdr">
          <b>📷 العدسة الذكية الموحّدة (Omni-Lens)</b>
          <button type="button" class="mg-sov-x" id="mgLensClose">✕</button>
        </div>
        <div class="mg-sov-grid">
          <button type="button" class="mg-sov-tile" onclick="location.href='mobile-takeed.php'"><b>🏦 مسح إشعار بنكك/تحويل</b><span>مطابقة فورية + منع التكرار</span></button>
          <button type="button" class="mg-sov-tile" onclick="location.href='mobile-qr-gun.php'"><b>🔦 عدسة الباركود والـ QR</b><span>مسح ليزري للأصناف والكشوف</span></button>
          <button type="button" class="mg-sov-tile" onclick="location.href='mobile-procurement.php'"><b>📄 تصوير فاتورة مورد (OCR)</b><span>تحويل الفاتورة الورقية لقيد آلي</span></button>
          <button type="button" class="mg-sov-tile" onclick="location.href='mobile_camera_sync.php'"><b>💻 جسر الكاميرا للابتوب</b><span>إرسال فوري لشاشة الحاسوب</span></button>
        </div>
      </div>
    `;
    ov.classList.add('open');
    ov.querySelector('#mgLensClose').onclick = () => ov.classList.remove('open');
  }

  // ── 9. L6 Voice Digital Twin ("ماذا لو؟" 30/60/90-Day Liquidity Simulator) ──
  function openDigitalTwinModal() {
    let ov = document.getElementById('mgTwinOverlay');
    if (!ov) {
      ov = document.createElement('div');
      ov.id = 'mgTwinOverlay';
      ov.className = 'mg-sov-ov';
      ov.onclick = (e) => { if (e.target === ov) ov.classList.remove('open'); };
      document.body.appendChild(ov);
    }
    const p = activeDual.primary || DEFAULT_CATALOG[9];
    ov.innerHTML = `
      <div class="mg-sov-sheet">
        <div class="mg-sov-hdr">
          <div><b style="font-size:.92rem">🔮 التوأم الرقمي — محاكي «ماذا لو؟» (L6)</b><div style="font-size:.7rem;opacity:.8">اختبر قرارك المالي قبل تنفيذه على سيولة 30 / 60 / 90 يوماً</div></div>
          <button type="button" class="mg-sov-x" id="mgTwinClose">✕</button>
        </div>
        <div style="display:grid;gap:7px">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:7px">
            <div><label style="font-size:.72rem;font-weight:800">شراء/صرف مفترض (${esc(p.symbol)})</label><input id="mgTwinBuy" type="number" class="mg-sov-inp" value="0" min="0"></div>
            <div><label style="font-size:.72rem;font-weight:800">تغيّر سعر الصرف (%)</label><input id="mgTwinFx" type="number" class="mg-sov-inp" value="0" step="1"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:7px">
            <div><label style="font-size:.72rem;font-weight:800">تغيّر المبيعات (%)</label><input id="mgTwinSales" type="number" class="mg-sov-inp" value="0" step="1"></div>
            <div><label style="font-size:.72rem;font-weight:800">تعديل الأسعار (%)</label><input id="mgTwinPrice" type="number" class="mg-sov-inp" value="0" step="1"></div>
          </div>
          <button type="button" class="mg-sov-btn-go" id="mgTwinRunBtn">⚡ شغّل المحاكاة الحية الآن</button>
          <div id="mgTwinOut" style="padding:10px;border-radius:14px;background:rgba(15,23,42,.65);border:1px solid rgba(56,189,248,.35);font-size:.78rem;line-height:1.65">اضغط «شغّل المحاكاة» لحساب مدرج السيولة وأثر الشيكات والمصروفات الحقيقية.</div>
        </div>
      </div>
    `;
    ov.classList.add('open');
    ov.querySelector('#mgTwinClose').onclick = () => ov.classList.remove('open');
    ov.querySelector('#mgTwinRunBtn').onclick = async () => {
      const out = ov.querySelector('#mgTwinOut');
      out.textContent = '⏳ جاري تشغيل محاكاة التوأم الرقمي من قاعدة البيانات الحية...';
      try {
        const res = await fetch(TWIN_API, {
          method: 'POST',
          credentials: 'same-origin',
          headers: authHeaders(true),
          body: JSON.stringify({
            action: 'digital_twin_what_if',
            what_if_purchase: Number(ov.querySelector('#mgTwinBuy').value || 0),
            fx_delta_pct: Number(ov.querySelector('#mgTwinFx').value || 0),
            sales_growth_pct: Number(ov.querySelector('#mgTwinSales').value || 0),
            what_if_price_pct: Number(ov.querySelector('#mgTwinPrice').value || 0),
            token: getToken()
          })
        });
        const j = await res.json();
        if (j && j.success && j.twin) {
          const t = j.twin;
          const sym = esc(t.primary_symbol || p.symbol);
          const secSym = esc(t.secondary_symbol || '');
          const riskBadge = t.risk_level === 'SAFE' ? '🟢 آمن ومستقر' : (t.risk_level === 'MODERATE' ? '🟡 يتطلب متابعة' : '🔴 خطر سيولة مرتفع');
          Haptics.success();
          out.innerHTML = `
            <div style="display:flex;justify-content:space-between;margin-bottom:6px"><b>التصنيف الاستراتيجي:</b> <b>${riskBadge}</b></div>
            <div>💰 السيولة بعد القرار: <b>${Number(t.effective_cash || 0).toLocaleString('en-US')} ${sym}</b> (${Number(t.cash_total_secondary || 0).toLocaleString('en-US')} ${secSym})</div>
            <div>⏳ مدرج الأمان (Runway): <b>${t.runway_days >= 999 ? 'مفتوح (آمن)' : t.runway_days + ' يوماً'}</b> | تغطية الالتزامات: <b>${t.coverage_pct}%</b></div>
            <div>📈 توقّع 30 / 60 / 90 يوماً: <b>${Number(t.horizon_30d || 0).toLocaleString('en-US')}</b> ← <b>${Number(t.horizon_60d || 0).toLocaleString('en-US')}</b> ← <b>${Number(t.horizon_90d || 0).toLocaleString('en-US')} ${sym}</b></div>
            <div>🏦 شيكات قادمة (30 يوم): وارد <b>${Number(t.pdc_in_30d || 0).toLocaleString('en-US')}</b> | صادر <b>${Number(t.pdc_out_30d || 0).toLocaleString('en-US')} ${sym}</b></div>
          `;
        } else {
          out.textContent = '⚠️ ' + ((j && j.error) || 'تعذر تشغيل المحاكاة حالياً.');
        }
      } catch (_) {
        out.textContent = '📶 المحاكاة تتطلب اتصالاً بالخادم لجلب الأرصدة الحية.';
      }
    };
  }

  // ── 10. PWA Manifest Shortcuts Router (?action=pos|statement|audit|approvals|currencies|twin|voice) ──
  function handleManifestShortcutAction() {
    try {
      const params = new URLSearchParams(location.search || '');
      const act = (params.get('action') || '').toLowerCase();
      if (!act) return;
      setTimeout(() => {
        if (act === 'pos') {
          if (typeof window.openMobileTab === 'function') window.openMobileTab('pos');
          else location.href = 'mobile-cashier.php';
        } else if (act === 'statement') {
          if (window.MgMobileLedgerPro2027 && typeof window.MgMobileLedgerPro2027.open === 'function') window.MgMobileLedgerPro2027.open();
          else if (typeof window.switchTab === 'function') window.switchTab('ledger');
        } else if (act === 'audit') {
          location.href = 'mobile-makhzani.php';
        } else if (act === 'approvals') {
          location.href = 'mobile-governance-center.php';
        } else if (act === 'currencies') {
          openDualCurrencyModal();
        } else if (act === 'twin') {
          openDigitalTwinModal();
        } else if (act === 'voice') {
          if (window.MgVoiceCommand && typeof window.MgVoiceCommand.open === 'function') window.MgVoiceCommand.open(true);
        }
      }, 450);
    } catch (_) {}
  }

  // ── Bootstrap ──
  function init() {
    loadCachedDual();
    injectCoreStyles();
    ensureOmniOrb();
    scheduleDualDomSync();
    if (typeof MutationObserver !== 'undefined' && document.body) {
      const mo = new MutationObserver(() => {
        if (activeDual && activeDual.configured && activeDual.primary && activeDual.primary.code !== 'SDG') {
          scheduleDualDomSync();
        }
      });
      mo.observe(document.body, { childList: true, subtree: true });
    }
    consolidateLegacyQueues().then(() => updateOrbBadge());
    syncDualFromServer();
    handleManifestShortcutAction();
    if (isPrivacyOn()) {
      document.documentElement.classList.add('v14-privacy-on', 'privacy-mode');
    }
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
