/**
 * MAGAIEES ERP 2027 — World-Class Mobile General Ledger & General Balances Engine
 * تقارير الأرصدة العامة + دفتر الأستاذ العام (كشف الحساب الاحترافي) للجوال
 * Features: 3-Mode Live Currency (SDG | USD | BOTH), Fintech Cards & Compact Table Toggle,
 * Instant Search/Filters/Date Range, Printable A4 Statement, Direct WhatsApp Share, 100% Live Canonical DB Parity.
 */
(function () {
  if (window.MgMobileLedgerPro2027) return;

  const LS_CUR_MODE = 'mg_mob_ledger_cur_mode_v1';
  const LS_VIEW_MODE = 'mg_mob_ledger_view_mode_v1';
  const LS_TPL_MODE = 'mg_mob_ledger_tpl_v1';
  const LS_TPL_CANON = 'selected_ledger_template_id';
  const LS_WA_TPL_MODE = 'mg_mob_wa_ledger_tpl_v1';
  const LS_DISPATCH_LOG = 'mg_mob_ledger_dispatch_audit_v1';
  const LS_AUTO_SCHED = 'mg_mob_ledger_auto_sched_v1';
  const LS_GOV_CACHE = 'mg_mob_ledger_gov_status_v1';
  const LS_ATT_CACHE = 'mg_mob_ledger_att_cache_v1';
  const MOBILE_BALANCED_TPL_IDS = ['tpl_01', 'tpl_05', 'tpl_06', 'tpl_02', 'tpl_03', 'tpl_04'];

  function normAr(s) {
    return String(s ?? '')
      .toLowerCase()
      .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
      .replace(/[أإآ]/g, 'ا')
      .replace(/ة/g, 'ه')
      .replace(/ى/g, 'ي')
      .replace(/\s+/g, ' ')
      .trim();
  }

  function readSavedWaTemplate() {
    try {
      const tid = resolveCurrentTid();
      return (tid && localStorage.getItem('tenant_' + tid + '_' + LS_WA_TPL_MODE)) || localStorage.getItem(LS_WA_TPL_MODE) || '';
    } catch (_) { return ''; }
  }

  function persistWaTemplate(codeId) {
    const val = String(codeId || 'tpl_01');
    try {
      const tid = resolveCurrentTid();
      if (tid) localStorage.setItem('tenant_' + tid + '_' + LS_WA_TPL_MODE, val);
      localStorage.setItem(LS_WA_TPL_MODE, val);
    } catch (_) {}
  }

  function resolveCurrentTid() {
    try {
      const u = JSON.parse(localStorage.getItem('user') || '{}');
      return String((window.SERVER_TENANT && window.SERVER_TENANT.id) || u.tenant_id || localStorage.getItem('currentTenantId') || '').trim();
    } catch (_) { return ''; }
  }

  function hasLocalSavedTemplate() {
    try {
      const tid = resolveCurrentTid();
      return !!(
        (tid && (localStorage.getItem('tenant_' + tid + '_' + LS_TPL_CANON) || localStorage.getItem('tenant_' + tid + '_' + LS_TPL_MODE))) ||
        localStorage.getItem(LS_TPL_CANON) ||
        localStorage.getItem(LS_TPL_MODE)
      );
    } catch (_) { return false; }
  }

  function readSavedTemplate() {
    try {
      const tid = resolveCurrentTid();
      if (tid) {
        const tCanon = localStorage.getItem('tenant_' + tid + '_' + LS_TPL_CANON);
        if (tCanon) return tCanon;
        const tSaved = localStorage.getItem('tenant_' + tid + '_' + LS_TPL_MODE);
        if (tSaved) return tSaved;
      }
      const gCanon = localStorage.getItem(LS_TPL_CANON);
      if (gCanon) return gCanon;
      const gSaved = localStorage.getItem(LS_TPL_MODE);
      if (gSaved) return gSaved;
      const ck = (typeof document !== 'undefined' && document.cookie) ? document.cookie.match(/(?:^|;\s*)mg_ledger_tpl=([a-z0-9_\-]+)/i) : null;
      if (ck && ck[1]) return ck[1];
    } catch (_) {}
    return 'tpl_01';
  }

  function persistDefaultTemplate(tplCodeOrId) {
    const val = String(tplCodeOrId || 'tpl_01');
    try {
      const tid = resolveCurrentTid();
      if (tid) {
        localStorage.setItem('tenant_' + tid + '_' + LS_TPL_CANON, val);
        localStorage.setItem('tenant_' + tid + '_' + LS_TPL_MODE, val);
      }
      localStorage.setItem(LS_TPL_CANON, val);
      localStorage.setItem(LS_TPL_MODE, val);
      if (typeof document !== 'undefined') {
        document.cookie = 'mg_ledger_tpl=' + encodeURIComponent(val) + ';path=/;max-age=31536000;SameSite=Lax';
      }
    } catch (_) {}
    try {
      if (typeof fetch === 'function' && navigator.onLine !== false) {
        const tok = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || localStorage.getItem('erp_token') || '';
        const tid = resolveCurrentTid();
        const hdrs = { 'Content-Type': 'application/json', Accept: 'application/json' };
        if (tok) hdrs['Authorization'] = 'Bearer ' + tok;
        if (tid) hdrs['X-Tenant-Id'] = tid;
        fetch('api/mobile_api.php?action=save_ledger_template', {
          method: 'POST', credentials: 'same-origin', headers: hdrs,
          body: JSON.stringify({ template: val, selected_ledger_template_id: val })
        }).catch(() => {});
      }
    } catch (_) {}
  }

  const initCur = localStorage.getItem(LS_CUR_MODE) || 'BOTH';
  const st = {
    mode: 'balances', // 'balances' | 'ledger' | 'stock' | 'alerts'
    currency: (initCur === 'SDG' || initCur === 'USD') ? initCur : 'BOTH',
    view: localStorage.getItem(LS_VIEW_MODE) || 'cards',
    template: readSavedTemplate(),
    waTemplate: readSavedWaTemplate(),
    tplGalleryOpen: false,
    selectorOpen: false,
    selectorTab: 'all',
    m12Mode: initCur === 'SDG' ? 'local' : (initCur === 'USD' ? 'foreign' : 'both'),
    filtersOpen: false,
    compactReport: false,
    accDropOpen: false,
    accSearchActive: false,
    ledgerAccSearch: '',
    ledgerSearch: '',
    ledgerCat: 'ALL',
    category: 'ALL',
    nature: 'ALL',
    stockFilter: 'ALL',
    warehouseFilter: 'ALL',
    alertFilter: 'ALL',
    search: '',
    selectedId: '',
    datePreset: 'ALL',
    dateFrom: '',
    dateTo: '',
    shareMode: 'screen', // 'screen' | 'pdf' | 'text'
    sharePdfLayout: 'mobile', // 'mobile' | 'a4'
    lastDisplayRows: [],
    lastActiveAccId: '',
    govFetchedFor: {},
    govStatusMap: {},
    schedMap: {},
    attMap: {},
    loading: false,
    db: null
  };

  let _searchDebounceTimer = null;

  function getActiveDB() {
    if (st.db) return st.db;
    if (window.MAGAIEES_REAL_DB) {
      if (window.MAGAIEES_REAL_DB.default_ledger_template && !hasLocalSavedTemplate()) {
        st.template = String(window.MAGAIEES_REAL_DB.default_ledger_template);
      }
      return window.MAGAIEES_REAL_DB;
    }
    try {
      const tid = resolveCurrentTid();
      const raw = tid ? localStorage.getItem('tenant_' + tid + '_magaiees_mobile_live_cache') : null;
      if (raw) { const parsed = JSON.parse(raw); if (parsed && parsed.success) { st.db = parsed; return parsed; } }
    } catch (_) {}
    return {};
  }

  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  const num = (v) => { const n = Number(v || 0); return isFinite(n) ? n : 0; };
  const fmtSdg = (v) => Math.round(Math.abs(num(v))).toLocaleString('en-US') + ' ج.س';
  const fmtUsd = (v) => '$' + Math.abs(num(v)).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  // Crisp 15px-16px Vector SVG Icons (Zero Bulky Text Buttons!)
  const SVG_ICO = {
    pdf: `<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M8 14h2a1.5 1.5 0 0 1 0 3H8v-3zm5 0h1.5a1.5 1.5 0 0 1 0 3H13v-3z" stroke-width="1.6"/></svg>`,
    wa: `<svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38a9.9 9.9 0 0 0 4.74 1.2h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.85 9.85 0 0 0 12.04 2zm5.79 14.02c-.24.68-1.42 1.3-1.95 1.38-.5.08-1.13.11-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.18-4.94-4.38-.14-.2-1.18-1.57-1.18-2.99s.75-2.12 1.01-2.41c.26-.29.58-.36.77-.36h.55c.18 0 .42-.07.65.5.24.58.82 2 .89 2.14.07.14.12.31.02.5-.1.2-.14.31-.29.48-.14.17-.31.38-.44.51-.14.14-.29.3-.12.59.17.29.74 1.22 1.59 1.98 1.09.97 2.01 1.27 2.3 1.42.29.14.46.12.63-.07.17-.19.72-.84.91-1.13.19-.29.38-.24.65-.14.26.1 1.68.79 1.97.94.29.14.48.22.55.34.07.12.07.7-.17 1.38z"/></svg>`,
    refresh: `<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><polyline points="21 3 21 9 15 9"/></svg>`,
    balances: `<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><circle cx="4" cy="6" r="1.2" fill="currentColor"/><circle cx="4" cy="12" r="1.2" fill="currentColor"/><circle cx="4" cy="18" r="1.2" fill="currentColor"/></svg>`,
    ledger: `<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>`,
    search: `<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7.5"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>`,
    expand: `<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>`,
    collapse: `<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><polyline points="4 14 10 14 10 20"/><polyline points="20 10 14 10 14 4"/><line x1="14" y1="10" x2="21" y2="3"/><line x1="3" y1="21" x2="10" y2="14"/></svg>`,
    table: `<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="3" y1="15" x2="21" y2="15"/><line x1="12" y1="9" x2="12" y2="21"/></svg>`,
    cards: `<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="6" rx="2"/><rect x="3" y="14" width="18" height="6" rx="2"/></svg>`,
    print: `<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>`,
    close: `<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>`
  };

  function actionButtonsHtml(accId) {
    const idEsc = esc(accId);
    return `<div class="mgl-act-grp">
      <button type="button" class="mgl-act-ico mgl-act-pdf" onclick="event.stopPropagation();window.MgMobileLedgerPro2027.printStatement('${idEsc}')" title="طباعة / PDF" aria-label="PDF">${SVG_ICO.pdf}</button>
      <button type="button" class="mgl-act-ico mgl-act-wa" onclick="event.stopPropagation();window.MgMobileLedgerPro2027.shareAccountWhatsApp('${idEsc}')" title="إرسال عبر واتساب" aria-label="واتساب">${SVG_ICO.wa}</button>
    </div>`;
  }

  /**
   * Universal E.164 WhatsApp Phone Normalizer (Fixes "تعذر لرمز الدولة أو خطأ" across Sudan 249, Oman 968, KSA 966, UAE 971, Egypt 20, Arabic numerals, invisible marks, multi-number fields, 00 prefix, & trunk 0 after country code).
   */
  function normalizeSingleWhatsAppPhone(raw) {
    let s = String(raw || '')
      .replace(/[\u200B-\u200F\u202A-\u202E\u2066-\u2069\uFEFF]/g, '')
      .trim();
    if (!s) return '';
    // Convert Arabic-Indic (٠-٩) & Persian (۰-۹) digits to ASCII 0-9
    s = s.replace(/[٠-٩]/g, ch => String(ch.charCodeAt(0) - 0x0660))
         .replace(/[۰-۹]/g, ch => String(ch.charCodeAt(0) - 0x06F0));
    const hadPlus = s.startsWith('+');
    let d = s.replace(/\D/g, '');
    if (!d || /^(\d)\1{6,}$/.test(d)) return '';
    // Strip international 00 prefix (00249... -> 249...)
    while (d.startsWith('00')) d = d.slice(2);
    if (!d) return '';
    // Strip accidental trunk '0' immediately after common Arab country codes (e.g. 2490912... -> 249912...)
    const ccZeroFixes = [
      ['2490', '249'], ['9660', '966'], ['9710', '971'], ['9680', '968'],
      ['9740', '974'], ['9650', '965'], ['9730', '973'], ['9620', '962'],
      ['9670', '967'], ['200', '20']
    ];
    for (const [bad, good] of ccZeroFixes) {
      if (d.startsWith(bad) && d.length >= bad.length + 7) {
        d = good + d.slice(bad.length);
        break;
      }
    }
    const knownCC = /^(249|966|971|968|974|965|973|962|967|963|961|964|20|212|213|216|218|251|254|90|44|1)/;
    if (hadPlus && d.length >= 10 && d.length <= 15) return d;
    if (knownCC.test(d) && d.length >= 11 && d.length <= 15) return d;
    // Detect local formats without country code:
    // 1) Sudan 10-digit local (09xxxxxxxx / 01xxxxxxxx) -> 249xxxxxxxxx
    if (/^0[19]\d{8}$/.test(d)) return '249' + d.slice(1);
    // 2) Sudan 9-digit without leading 0 (9xxxxxxxx / 1xxxxxxxx) -> 249xxxxxxxxx
    if (/^[19]\d{8}$/.test(d)) return '249' + d;
    // 3) Egypt 11-digit local (010/011/012/015xxxxxxxx) -> 201xxxxxxxxx
    if (/^01[0125]\d{8}$/.test(d)) return '20' + d.slice(1);
    // 4) KSA/UAE 10-digit local (05xxxxxxxx) -> 9665xxxxxxxx
    if (/^05\d{8}$/.test(d)) return '966' + d.slice(1);
    // 5) Oman 8-digit local (9xxxxxxx / 7xxxxxxx / 2xxxxxxx) -> 968xxxxxxxx
    if (/^[279]\d{7}$/.test(d)) return '968' + d;
    // 6) Generic single leading 0 (8-10 digits) -> default Sudan 249
    if (/^0\d{7,9}$/.test(d)) return '249' + d.slice(1);
    return (d.length >= 10 && d.length <= 15) ? d : '';
  }

  function normalizeWhatsAppPhone(raw) {
    const str = String(raw || '').trim();
    if (!str) return '';
    // Handle multi-phone strings stored in ERP fields (e.g. "0912345678 / 0123456789" or "0912345678, 0991122334")
    const parts = str.split(/[\/,|،;\n]+|\s+-\s+/);
    for (const part of parts) {
      const cleaned = normalizeSingleWhatsAppPhone(part);
      if (cleaned) return cleaned;
    }
    return normalizeSingleWhatsAppPhone(str);
  }
  window.mgNormalizeWhatsAppPhone = normalizeWhatsAppPhone;

  function getRate() {
    const dbR = num(st.db?.currency_rate_usd || st.db?.currencyRateUSD || window.MAGAIEES_REAL_DB?.currency_rate_usd || window.MAGAIEES_REAL_DB?.currencyRateUSD);
    if (dbR > 1) return dbR;
    const fxR = num(window.MgMobileGovBourse2027?.getEffectiveRate?.() || window.SuiteFXManager?.currentRate || localStorage.getItem('erp_rate_usd'));
    return fxR > 1 ? fxR : 6000;
  }

  function fmtCur(sdgVal, usdVal, showSign = false) {
    const r = getRate();
    const s = num(sdgVal);
    const u = (usdVal !== undefined && usdVal !== null && isFinite(Number(usdVal))) ? num(usdVal) : (s / r);
    const sign = showSign ? (s > 0.005 ? '+' : (s < -0.005 ? '−' : '')) : '';
    if (st.currency === 'SDG') return `<span class="mgl-v-main">${sign}${fmtSdg(s)}</span>`;
    if (st.currency === 'USD') return `<span class="mgl-v-main">${sign}${fmtUsd(u)}</span>`;
    return `<span class="mgl-v-main">${sign}${fmtSdg(s)}</span><span class="mgl-v-sub">${sign}${fmtUsd(u)}</span>`;
  }

  function fmtCurPlain(sdgVal, usdVal) {
    const r = getRate();
    const s = num(sdgVal);
    const u = (usdVal !== undefined && usdVal !== null) ? num(usdVal) : (s / r);
    if (st.currency === 'SDG') return fmtSdg(s);
    if (st.currency === 'USD') return fmtUsd(u);
    return `${fmtSdg(s)} (${fmtUsd(u)})`;
  }

  function collectAllAccounts() {
    const db = getActiveDB();
    const r = getRate();
    const list = [];
    const pushArr = (arr, cat, catLabel, icon, accent, invertSign) => {
      if (!Array.isArray(arr)) return;
      arr.forEach((a) => {
        if (!a) return;
        const rawSdg = num(a.balance_sdg !== undefined ? a.balance_sdg : (a.balanceSdg !== undefined ? a.balanceSdg : a.balance));
        // Signed accounting balance (debit positive, credit negative)
        const signedSdg = invertSign ? -Math.abs(rawSdg) * (rawSdg < 0 ? -1 : 1) : rawSdg;
        const signedUsd = signedSdg / r;
        const rawPhone = String(a.phone || a.whatsapp || a.mobile || a.tel || a.phone_number || a.phone1 || a.wa_phone || a.contact_phone || '').trim();
        const rawEmail = String(a.email || a.mail || a.contact_email || '').trim();
        const rawCreditLimit = num(a.creditLimit ?? a.credit_limit ?? a.creditLimitSdg ?? 0);
        list.push({
          id: String(a.id || a.code || a.name),
          code: String(a.code || a.id || ''),
          name: String(a.name || 'حساب'),
          phone: rawPhone,
          email: rawEmail,
          creditLimit: rawCreditLimit,
          cat, catLabel, icon, accent,
          signedSdg, signedUsd,
          absSdg: Math.abs(signedSdg),
          absUsd: Math.abs(signedUsd),
          nature: signedSdg > 0.005 ? 'debit' : (signedSdg < -0.005 ? 'credit' : 'zero'),
          natureTxt: signedSdg > 0.005 ? 'مدين (لنا)' : (signedSdg < -0.005 ? 'دائن (علينا)' : 'صفري (مسدد)'),
          movements: Array.isArray(a.movements) ? a.movements : []
        });
      });
    };
    pushArr(db.customers, 'customer', 'عميل', '👤', '#0ea5e9', false);
    pushArr(db.suppliers, 'vendor', 'مورد', '🏭', '#f59e0b', true);
    pushArr(db.banks, 'bank', 'بنك', '🏦', '#10b981', false);
    pushArr(db.safes, 'safe', 'خزينة', '💰', '#8b5cf6', false);
    return list;
  }

  async function refreshLiveFromDB(silent = false) {
    if (st.loading) return;
    st.loading = true;
    try {
      const tok = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || localStorage.getItem('erp_token') || '';
      const tid = resolveCurrentTid();
      const hdrs = { Accept: 'application/json' };
      if (tok) hdrs['Authorization'] = 'Bearer ' + tok;
      if (tid) hdrs['X-Tenant-Id'] = tid;
      const res = await fetch('api/mobile_api.php?action=get_full_mobile_data&_t=' + Date.now(), { credentials: 'same-origin', cache: 'no-store', headers: hdrs });
      const json = await res.json().catch(() => null);
      if (json && json.success) {
        st.db = json;
        window.MAGAIEES_REAL_DB = json;
        // Hydrate server-locked default template if local storage had none (e.g. fresh device/cleared cache)
        if (json.default_ledger_template) {
          if (!hasLocalSavedTemplate()) {
            st.template = String(json.default_ledger_template);
            try {
              if (tid) {
                localStorage.setItem('tenant_' + tid + '_' + LS_TPL_CANON, st.template);
                localStorage.setItem('tenant_' + tid + '_' + LS_TPL_MODE, st.template);
              }
              localStorage.setItem(LS_TPL_CANON, st.template);
              localStorage.setItem(LS_TPL_MODE, st.template);
            } catch (_) {}
          }
        }
        if (!silent && typeof window.showFloatingToast === 'function') window.showFloatingToast('🔄 تم تحديث الأرصدة والأستاذ العام من قاعدة البيانات الحية');
      }
    } catch (_) {}
    st.loading = false;
    renderModal();
  }

  function injectStyles() {
    if (document.getElementById('mgMobLedgerPro2027Css')) return;
    const s = document.createElement('style');
    s.id = 'mgMobLedgerPro2027Css';
    s.textContent = `
      /* ═══ FULL-SCREEN 25% AUTO-HIDE CHROME SHEET (100% OPERATIONS AREA ON SWIPE-UP!) ═══ */
      #mgLedgerProModal{position:fixed;inset:0;width:100%;height:100%;height:100dvh;max-height:100dvh;z-index:99998;background:rgba(2,6,23,.92);display:none;align-items:stretch;justify-content:center;direction:rtl;font-family:Cairo,Tajawal,sans-serif;overscroll-behavior:contain}
      #mgLedgerProModal.open{display:flex}
      .mgl-sheet{position:relative;width:100%;max-width:560px;height:100%;max-height:100dvh;background:#070e1d;color:#f8fafc;border-radius:0;border-top:2px solid #38bdf8;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 -10px 36px rgba(0,0,0,.6)}
      @media(min-width:600px){#mgLedgerProModal{align-items:center;padding:12px}.mgl-sheet{height:94dvh;max-height:94dvh;border-radius:22px;border:2px solid #38bdf8}}

      /* COLLAPSIBLE TOP DECK (HEADER + TOP OPTIONS BAR — HIDES ON SWIPE UP, SHOWS ONLY ON 25% PULL DOWN!) */
      .mgl-top-deck{flex:0 0 auto;z-index:30;background:rgba(9,18,37,.98);border-bottom:1px solid rgba(148,163,184,.24);display:flex;flex-direction:column}
      .mgl-opt-dock{padding:4px 8px 5px;display:flex;flex-direction:column;gap:4px;border-top:1px solid rgba(148,163,184,.12)}

      /* ULTRA-SLIM 30px EXECUTIVE HEADER */
      .mgl-hdr{padding:3px 8px;display:flex;align-items:center;justify-content:space-between;gap:4px;min-height:30px}
      .mgl-hdr-r{display:flex;align-items:center;gap:4px;min-width:0;flex:1}
      .mgl-hdr-l{display:flex;align-items:center;gap:4px;flex-shrink:0}
      .mgl-live-dot{width:6px;height:6px;border-radius:999px;flex-shrink:0}
      .mgl-live-dot.on{background:#10b981;box-shadow:0 0 6px #10b981}
      .mgl-live-dot.off{background:#f59e0b}
      .mgl-title{font-size:11.6px;font-weight:900;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:#f8fafc;letter-spacing:-.01em}
      .mgl-ico-btn{border:1.1px solid rgba(148,163,184,.34);background:#132444;color:#f8fafc;border-radius:7px;width:24px;height:24px;padding:0;display:inline-flex;align-items:center;justify-content:center;font-size:11px;font-weight:900;cursor:pointer;flex-shrink:0;font-family:inherit}
      .mgl-ico-btn:active{transform:scale(.93)}
      .mgl-ico-ref{background:#0369a1;border-color:#38bdf8;color:#fff}
      .mgl-ico-sw{background:rgba(14,165,233,.2);border-color:rgba(56,189,248,.62);color:#7dd3fc;width:auto!important;padding:0 7px!important;gap:3px;font-size:9.8px!important;white-space:nowrap}
      .mgl-ico-close{background:#dc2626;border-color:#f87171;color:#fff;border-radius:999px}
      .mgl-cur-pill{border:1.1px solid #10b981;background:linear-gradient(135deg,#065f46,#0f766e);color:#fff;border-radius:7px;height:22px;padding:0 5.5px;display:inline-flex;align-items:center;gap:2px;font-size:9.3px;font-weight:900;cursor:pointer;white-space:nowrap;flex-shrink:0;font-family:Outfit,Cairo,sans-serif}
      .mgl-cur-pill.mgl-cur-sdg{background:linear-gradient(135deg,#b45309,#d97706);border-color:#fde047}
      .mgl-cur-pill.mgl-cur-usd{background:linear-gradient(135deg,#0369a1,#1d4ed8);border-color:#7dd3fc}

      /* TINY ICON-ONLY ACTION BUTTONS (PDF & WHATSAPP SVGS — ZERO BULKY TEXT!) */
      .mgl-act-grp{display:inline-flex;align-items:center;gap:4px;flex-shrink:0}
      .mgl-act-ico{width:26px;height:26px;border-radius:7px;border:1.1px solid;padding:0;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0}
      .mgl-act-ico:active{transform:scale(.92)}
      .mgl-act-pdf{background:rgba(220,38,38,.18);border-color:rgba(248,113,113,.65);color:#fecaca!important}
      .mgl-act-wa{background:rgba(22,163,74,.22);border-color:rgba(74,222,128,.65);color:#86efac!important}
      .mgl-r-sheet .mgl-act-pdf,.mgl-c10-sheet .mgl-act-pdf{background:rgba(255,255,255,.16);border-color:rgba(255,255,255,.45);color:#ffffff!important}
      .mgl-r-sheet .mgl-act-wa,.mgl-c10-sheet .mgl-act-wa{background:#16a34a;border-color:#86efac;color:#ffffff!important}
      html[data-theme-mode="light"] .mgl-act-pdf{background:#fee2e2!important;border-color:#dc2626!important;color:#b91c1c!important}
      html[data-theme-mode="light"] .mgl-act-wa{background:#dcfce7!important;border-color:#16a34a!important;color:#15803d!important}
      html[data-theme-mode="light"] .mgl-r-hdr .mgl-act-pdf,html[data-theme-mode="light"] .mgl-c10-hdr .mgl-act-pdf{background:rgba(255,255,255,.2)!important;border-color:rgba(255,255,255,.65)!important;color:#ffffff!important}
      html[data-theme-mode="light"] .mgl-r-hdr .mgl-act-wa,html[data-theme-mode="light"] .mgl-c10-hdr .mgl-act-wa{background:#16a34a!important;border-color:#bbf7d0!important;color:#ffffff!important}

      /* FULL-HEIGHT OPERATIONS SCROLLER (EXPANDS TO 100% WHEN TOP DECK HIDES!) */
      .mgl-scroll{flex:1 1 0%;min-height:0;overflow-y:auto;overflow-x:hidden;-webkit-overflow-scrolling:touch;overscroll-behavior:contain;touch-action:pan-y}
      .mgl-body{width:100%;display:block;padding:6px 8px calc(52px + env(safe-area-inset-bottom,0px))}
      .mgl-body-inner{display:flex;flex-direction:column;gap:6px;width:100%;min-width:0}
      .mgl-body-inner > *{width:100%;min-width:0;max-width:100%;flex-shrink:0;box-sizing:border-box}

      /* SINGLE-LINE 5-COLUMN TEXT-ONLY CATEGORY BAR (ZERO EMOJIS!) */
      .mgl-cat-bar{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:3px;width:100%}
      .mgl-cat-pill{border:1.1px solid rgba(148,163,184,.28);background:#0f1d36;color:#cbd5e1;padding:3.5px 2px;border-radius:7px;font-size:9.8px;font-weight:900;text-align:center;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;cursor:pointer;font-family:inherit;line-height:1.2}
      .mgl-cat-pill.active{background:linear-gradient(135deg,#0284c7,#2563eb);color:#fff!important;border-color:#38bdf8;box-shadow:0 2px 8px rgba(2,132,199,.35)}

      /* ULTRA-SLEEK COMPACT ACCOUNT BALANCE ROW (RED − / GREEN + DUAL CURRENCY) */
      .mgl-acc-list{display:flex;flex-direction:column;gap:4.5px;width:100%}
      .mgl-acc-row{background:#0d1a33;border:1.2px solid rgba(148,163,184,.22);border-right:3.5px solid #475569;border-radius:11px;padding:7px 8.5px;display:flex;align-items:center;justify-content:space-between;gap:7px;cursor:pointer}
      .mgl-acc-row:active{opacity:.88}
      .mgl-acc-row.is-debit{border-right-color:#f43f5e}
      .mgl-acc-row.is-credit{border-right-color:#10b981}
      .mgl-acc-info{min-width:0;flex:1;display:grid;gap:1.5px}
      .mgl-acc-nm{font-size:12.4px;font-weight:900;color:#f8fafc;line-height:1.28;word-break:break-word}
      .mgl-acc-meta{font-size:9.5px;color:#94a3b8;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
      .mgl-acc-right{display:flex;align-items:center;gap:6px;flex-shrink:0}
      .mgl-acc-amts{text-align:left;font-family:Outfit,Cairo,monospace;font-variant-numeric:tabular-nums;line-height:1.22}
      .mgl-acc-sdg{display:block;font-size:12px;font-weight:900}
      .mgl-acc-usd{display:block;font-size:10.2px;font-weight:800;opacity:.9}
      .mgl-bal-dr{color:#fb7185!important}
      .mgl-bal-cr{color:#34d399!important}
      .mgl-bal-zr{color:#94a3b8!important}

      /* COMPACT CONTROLS ROW (ACCOUNT + PERIOD + FILTER) */
      .mgl-ctrl-row{display:flex;gap:4px;align-items:center;width:100%;min-width:0}
      .mgl-acc-sel{flex:1 1 auto;min-width:0;padding:3px 7px!important;font-size:10.8px!important;height:27px}
      .mgl-per-sel{flex:0 0 auto;width:auto;max-width:98px;padding:3px 5px!important;font-size:10.2px!important;height:27px}
      .mgl-flt-btn{border:1.1px solid rgba(148,163,184,.36);background:#101f3a;color:#e2e8f0;border-radius:7px;width:27px;height:27px;flex-shrink:0;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
      .mgl-flt-btn.active{background:#0284c7;border-color:#38bdf8;color:#fff}
      .mgl-flt-drawer{background:#0d1a33;border:1.2px solid rgba(56,189,248,.35);border-radius:9px;padding:5px;display:flex;flex-direction:column;gap:5px}
      .mgl-custom-dates{display:grid;grid-template-columns:1fr 1fr;gap:4px;background:#0d1a33;border:1.2px solid rgba(56,189,248,.38);border-radius:9px;padding:5px}
      .mgl-custom-dates label{font-size:9px;font-weight:900;color:#7dd3fc;display:block;margin-bottom:1px}

      .mgl-kpi-row{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:4px}
      .mgl-kpi{background:#0d1930;border:1.2px solid rgba(148,163,184,.22);border-radius:10px;padding:4.5px 4px;text-align:center;display:grid;gap:1px;min-width:0}
      .mgl-kpi small{font-size:8.8px;font-weight:900;opacity:.9}
      .mgl-v-main{display:block;font-size:clamp(9.8px,2.8vw,11.4px);font-weight:900;font-family:Outfit,Cairo,monospace;font-variant-numeric:tabular-nums;line-height:1.18;word-break:break-word}
      .mgl-v-sub{display:block;font-size:9.2px;font-weight:800;font-family:Outfit,monospace;opacity:.84;color:#38bdf8}
      .mgl-chips{display:flex;gap:4px;overflow-x:auto;scrollbar-width:none;padding-bottom:1px}
      .mgl-chips::-webkit-scrollbar{display:none}
      .mgl-chip{border:1.2px solid rgba(148,163,184,.28);background:#111f3a;color:#e2e8f0;padding:3px 7.5px;border-radius:999px;font-size:9.8px;font-weight:900;white-space:nowrap;cursor:pointer;font-family:inherit}
      .mgl-chip.active{background:#0284c7;color:#fff;border-color:#38bdf8}
      .mgl-inp{width:100%;padding:4px 8px;border-radius:8px;border:1.2px solid rgba(148,163,184,.36);background:#0c172c;color:#fff;font-family:inherit;font-size:11px;font-weight:800;box-sizing:border-box}
      .mgl-card{background:#0f1c36;border:1.2px solid rgba(148,163,184,.24);border-radius:12px;padding:8px 9px;display:grid;gap:5px}
      .mgl-pill{display:inline-flex;align-items:center;gap:3px;padding:2px 6px;border-radius:999px;font-size:9.5px;font-weight:900}
      .mgl-tbl-wrap{width:100%;max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch;touch-action:pan-x pan-y;border-radius:11px;border:1.3px solid rgba(148,163,184,.25);background:#0b1528}
      .mgl-tbl{width:100%;border-collapse:collapse;font-size:10.8px;text-align:right}
      .mgl-tbl th{background:#152544;color:#e2e8f0;padding:6px 5px;font-weight:900;white-space:nowrap;border-bottom:1.4px solid rgba(148,163,184,.28)}
      .mgl-tbl td{padding:6px 5px;border-bottom:1px solid rgba(148,163,184,.14);font-weight:800;vertical-align:middle}
      .mgl-btn{border:none;border-radius:8px;padding:4px 7px;font-family:inherit;font-size:10px;font-weight:900;color:#fff;cursor:pointer;display:inline-flex;align-items:center;gap:3px}
      .mgl-hero{background:linear-gradient(135deg,#0f2347,#0b1730);border:1.5px solid #38bdf8;border-radius:12px;padding:8px;display:grid;gap:5px}

      /* Light Mode Royal Contrast */
      html[data-theme-mode="light"] .mgl-sheet,html[data-mode="light"] .mgl-sheet,html.light-theme .mgl-sheet{background:#f5efe4!important;color:#0f172a!important}
      html[data-theme-mode="light"] .mgl-top-deck,html[data-mode="light"] .mgl-top-deck,html.light-theme .mgl-top-deck{background:#efe5d3!important;border-bottom-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mgl-opt-dock,html[data-mode="light"] .mgl-opt-dock,html.light-theme .mgl-opt-dock{border-top-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mgl-title,html[data-mode="light"] .mgl-title,html.light-theme .mgl-title{color:#090d16!important}
      html[data-theme-mode="light"] .mgl-ico-sw,html[data-mode="light"] .mgl-ico-sw,html.light-theme .mgl-ico-sw{background:#e0f2fe!important;color:#0369a1!important;border-color:#0284c7!important}
      html[data-theme-mode="light"] .mgl-cat-pill,html[data-mode="light"] .mgl-cat-pill,html.light-theme .mgl-cat-pill{background:#ffffff!important;color:#0f172a!important;border-color:#94a3b8!important}
      html[data-theme-mode="light"] .mgl-acc-row,html[data-mode="light"] .mgl-acc-row,html.light-theme .mgl-acc-row{background:#ffffff!important;border-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mgl-acc-nm,html[data-mode="light"] .mgl-acc-nm,html.light-theme .mgl-acc-nm{color:#0f172a!important}
      html[data-theme-mode="light"] .mgl-acc-meta,html[data-mode="light"] .mgl-acc-meta,html.light-theme .mgl-acc-meta{color:#475569!important}
      html[data-theme-mode="light"] .mgl-bal-dr,html[data-mode="light"] .mgl-bal-dr,html.light-theme .mgl-bal-dr{color:#dc2626!important}
      html[data-theme-mode="light"] .mgl-bal-cr,html[data-mode="light"] .mgl-bal-cr,html.light-theme .mgl-bal-cr{color:#059669!important}
      html[data-theme-mode="light"] .mgl-flt-btn,html[data-mode="light"] .mgl-flt-btn,html.light-theme .mgl-flt-btn{background:#ffffff!important;color:#0f172a!important;border-color:#64748b!important}
      html[data-theme-mode="light"] .mgl-flt-btn.active,html[data-mode="light"] .mgl-flt-btn.active,html.light-theme .mgl-flt-btn.active{background:#0284c7!important;color:#ffffff!important;border-color:#0369a1!important}
      html[data-theme-mode="light"] .mgl-flt-drawer,html[data-mode="light"] .mgl-flt-drawer,html.light-theme .mgl-flt-drawer,
      html[data-theme-mode="light"] .mgl-custom-dates,html[data-mode="light"] .mgl-custom-dates,html.light-theme .mgl-custom-dates{background:#ffffff!important;border-color:#94a3b8!important}
      html[data-theme-mode="light"] .mgl-custom-dates label,html[data-mode="light"] .mgl-custom-dates label,html.light-theme .mgl-custom-dates label{color:#0369a1!important}
      html[data-theme-mode="light"] .mgl-card,html[data-mode="light"] .mgl-card,html.light-theme .mgl-card,
      html[data-theme-mode="light"] .mgl-kpi,html[data-mode="light"] .mgl-kpi,html.light-theme .mgl-kpi,
      html[data-theme-mode="light"] .mgl-hero,html[data-mode="light"] .mgl-hero,html.light-theme .mgl-hero,
      html[data-theme-mode="light"] .mgl-tbl-wrap,html[data-mode="light"] .mgl-tbl-wrap,html.light-theme .mgl-tbl-wrap{background:#ffffff!important;color:#0f172a!important;border-color:#94a3b8!important}
      html[data-theme-mode="light"] .mgl-inp,html[data-mode="light"] .mgl-inp,html.light-theme .mgl-inp{background:#ffffff!important;color:#0f172a!important;border-color:#64748b!important}
      html[data-theme-mode="light"] .mgl-chip,html[data-mode="light"] .mgl-chip,html.light-theme .mgl-chip{background:#ffffff!important;color:#0f172a!important;border-color:#94a3b8!important}
      html[data-theme-mode="light"] .mgl-chip.active,html[data-mode="light"] .mgl-chip.active,html.light-theme .mgl-chip.active{background:#0284c7!important;color:#ffffff!important}
      html[data-theme-mode="light"] .mgl-tbl th,html[data-mode="light"] .mgl-tbl th,html.light-theme .mgl-tbl th{background:#e2e8f0!important;color:#0f172a!important}
      html[data-theme-mode="light"] .mgl-v-sub,html[data-mode="light"] .mgl-v-sub,html.light-theme .mgl-v-sub{color:#0369a1!important}

      /* Dual-Currency Hero Summary Bar */
      .mgl-dual-hero{display:grid;grid-template-columns:1fr auto 1fr;gap:6px;align-items:stretch}
      .mgl-dual-hero.single-cur{grid-template-columns:1fr auto}
      .mgl-dh-pane{background:rgba(15,23,42,.72);border:1.3px solid rgba(148,163,184,.28);border-radius:11px;padding:6px 8px;display:grid;gap:3px;min-width:0}
      .mgl-dh-pane.sdg{border-color:rgba(245,158,11,.5)}
      .mgl-dh-pane.usd{border-color:rgba(56,189,248,.5)}
      .mgl-dh-ttl{font-size:9.2px;font-weight:900;opacity:.85;display:flex;justify-content:space-between}
      .mgl-dh-row{display:flex;justify-content:space-between;font-size:10px;font-weight:800;gap:4px}
      .mgl-dh-bal{font-size:11.5px;font-weight:900;font-family:Outfit,monospace;padding-top:3px;border-top:1px dashed rgba(148,163,184,.26);display:flex;justify-content:space-between;align-items:center;gap:4px}
      .mgl-dh-mid{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:5px 6px;border-radius:10px;background:linear-gradient(180deg,rgba(245,158,11,.22),rgba(217,119,6,.12));border:1.4px solid rgba(251,191,36,.6);text-align:center;min-width:54px}
      .mgl-dh-mid small{font-size:8px;color:#fde68a;font-weight:900}
      .mgl-dh-mid b{font-size:11px;color:#fbbf24;font-family:Outfit,monospace;font-weight:900}

      /* SCHOOL 1: Swiss Bridge Dual-Currency Ledger */
      .mgl-sw-wrap{display:flex;flex-direction:column;gap:8px;width:100%;min-width:0}
      .mgl-sw-row{background:#0c172c;border:1.4px solid rgba(148,163,184,.26);border-radius:14px;overflow:hidden;display:grid}
      .mgl-sw-row.opening{border-color:rgba(245,158,11,.65)}
      .mgl-sw-top{background:#122240;padding:5.5px 9px;display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap;border-bottom:1px solid rgba(148,163,184,.18)}
      .mgl-sw-desc{padding:5px 9px 6px;font-size:11.5px;font-weight:900;line-height:1.4;border-bottom:1px solid rgba(148,163,184,.15);color:#f8fafc}
      .mgl-sw-body{display:grid;grid-template-columns:1fr 60px 1fr;align-items:stretch}
      .mgl-sw-body.single-cur{grid-template-columns:1fr 62px}
      .mgl-sw-side{padding:6px 7px;display:grid;gap:3px;min-width:0}
      .mgl-sw-side.sdg{background:rgba(245,158,11,.04)}
      .mgl-sw-side.usd{background:rgba(56,189,248,.05)}
      .mgl-sw-shd{font-size:8.8px;font-weight:900;opacity:.82;margin-bottom:1px;display:flex;justify-content:space-between}
      .mgl-sw-kv{display:flex;justify-content:space-between;align-items:center;font-size:10.3px;font-weight:800;gap:4px}
      .mgl-sw-kv b{font-family:Outfit,monospace;font-size:11px;font-weight:900}
      .mgl-sw-bal{margin-top:2px;padding-top:3px;border-top:1px dashed rgba(148,163,184,.25);display:flex;justify-content:space-between;align-items:center;font-size:10px;font-weight:900}
      .mgl-sw-bal b{font-family:Outfit,monospace;font-size:11.3px}
      .mgl-sw-bridge{background:linear-gradient(180deg,rgba(245,158,11,.22),rgba(217,119,6,.1));border-right:1.4px solid rgba(251,191,36,.45);border-left:1.4px solid rgba(251,191,36,.45);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:4px 3px;text-align:center;gap:1px}
      .mgl-sw-bridge small{font-size:8px;color:#fde68a;font-weight:900}
      .mgl-sw-bridge b{font-size:11px;color:#fbbf24;font-family:Outfit,monospace;font-weight:900}
      .mgl-sw-bridge span{font-size:7.6px;opacity:.85;color:#fcd34d}
      .mgl-c-dr{color:#fb7185}.mgl-c-cr{color:#34d399}.mgl-c-bl{color:#38bdf8}.mgl-c-au{color:#fbbf24}
      .mgl-hero-sub{font-size:10.4px;font-weight:900;color:#bae6fd}

      /* SCHOOL 2: Private Banking Fintech Cards */
      .mgl-pf-wrap{display:flex;flex-direction:column;gap:8px;width:100%;min-width:0}
      .mgl-pf-card{background:linear-gradient(155deg,#101d38,#0a1326);border:1.4px solid rgba(148,163,184,.28);border-right:4px solid #38bdf8;border-radius:15px;padding:9px 10px;display:grid;gap:6px;box-shadow:0 6px 18px rgba(0,0,0,.24)}
      .mgl-pf-card.debit{border-right-color:#f43f5e}
      .mgl-pf-card.credit{border-right-color:#10b981}
      .mgl-pf-card.opening{border-right-color:#f59e0b}
      .mgl-pf-head{display:flex;align-items:center;justify-content:space-between;gap:5px;flex-wrap:wrap}
      .mgl-pf-ratepill{background:linear-gradient(135deg,rgba(245,158,11,.26),rgba(180,83,9,.22));border:1.3px solid rgba(251,191,36,.65);color:#fde68a;padding:2px 8px;border-radius:999px;font-size:9.6px;font-weight:900;font-family:Outfit,Cairo,monospace}
      .mgl-pf-vaults{display:grid;grid-template-columns:1fr auto 1fr;gap:6px;align-items:stretch}
      .mgl-pf-vaults.single-cur{grid-template-columns:1fr}
      .mgl-pf-v{background:rgba(2,6,23,.55);border:1.3px solid rgba(148,163,184,.24);border-radius:11px;padding:7px 8px;display:grid;gap:4px;min-width:0}
      .mgl-pf-v.sdg{border-top:2.5px solid #f59e0b}
      .mgl-pf-v.usd{border-top:2.5px solid #38bdf8}
      .mgl-pf-vbal{background:rgba(56,189,248,.11);border:1px solid rgba(56,189,248,.32);border-radius:9px;padding:4px 6px;display:flex;justify-content:space-between;align-items:center;font-size:10px;font-weight:900}
      .mgl-pf-vbal b{font-family:Outfit,monospace;font-size:11.2px}
      .mgl-pf-vsep{display:flex;align-items:center;justify-content:center;font-size:11px;color:#fbbf24;font-weight:900}

      /* SCHOOL 3: Classic 9-Column Accountant Matrix */
      .mgl-cm-hint{font-size:9.6px;font-weight:900;color:#7dd3fc;background:rgba(2,132,199,.14);border:1px solid rgba(56,189,248,.38);border-radius:9px;padding:4px 9px;display:flex;justify-content:space-between;align-items:center}
      .mgl-cm-wrap{width:100%;max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch;touch-action:pan-x pan-y;border-radius:13px;border:1.5px solid rgba(148,163,184,.34);background:#091224}
      .mgl-cm-tbl{width:100%;min-width:620px;border-collapse:collapse;font-size:10.3px;text-align:center}
      .mgl-cm-tbl.single-cur{min-width:100%}
      .mgl-cm-tbl th{padding:6px 5px;font-weight:900;border:1px solid rgba(148,163,184,.22);white-space:nowrap}
      .mgl-cm-tbl td{padding:6px 5px;border:1px solid rgba(148,163,184,.16);font-weight:800;font-family:Outfit,Cairo,monospace;vertical-align:middle}
      .mgl-cm-tbl .th-sdg{background:#2d1f0a;color:#fcd34d}
      .mgl-cm-tbl .th-fx{background:#78350f;color:#fef08a;border-left:2px solid #f59e0b;border-right:2px solid #f59e0b}
      .mgl-cm-tbl .th-usd{background:#0c2742;color:#7dd3fc}
      .mgl-cm-tbl .td-fx{background:rgba(245,158,11,.13);color:#fbbf24;font-weight:900;border-left:2px solid rgba(251,191,36,.5);border-right:2px solid rgba(251,191,36,.5)}
      .mgl-cm-tbl .td-sticky{position:sticky;right:0;z-index:2;background:#0d1a33;text-align:right;min-width:128px;max-width:160px;font-family:Cairo,sans-serif;border-left:2px solid rgba(56,189,248,.45)}
      .mgl-cm-tbl thead .td-sticky{z-index:4;background:#15284a;color:#f8fafc}
      .mgl-cm-tbl tfoot td{background:#132342;font-weight:900;border-top:2px solid #38bdf8}

      /* Light Mode Overrides for Schools 1-3 & Global WCAG AAA Tokens */
      html[data-theme-mode="light"] .mgl-c-dr,html[data-mode="light"] .mgl-c-dr,html.light-theme .mgl-c-dr{color:#b91c1c!important}
      html[data-theme-mode="light"] .mgl-c-cr,html[data-mode="light"] .mgl-c-cr,html.light-theme .mgl-c-cr{color:#047857!important}
      html[data-theme-mode="light"] .mgl-c-bl,html[data-mode="light"] .mgl-c-bl,html.light-theme .mgl-c-bl{color:#0369a1!important}
      html[data-theme-mode="light"] .mgl-c-au,html[data-mode="light"] .mgl-c-au,html.light-theme .mgl-c-au{color:#92400e!important}
      html[data-theme-mode="light"] .mgl-hero-sub,html[data-mode="light"] .mgl-hero-sub,html.light-theme .mgl-hero-sub{color:#0369a1!important}
      html[data-theme-mode="light"] .mgl-dh-ttl,html[data-mode="light"] .mgl-dh-ttl,html.light-theme .mgl-dh-ttl{opacity:1!important;color:#08205b!important}
      html[data-theme-mode="light"] .mgl-dh-pane,html[data-mode="light"] .mgl-dh-pane,html.light-theme .mgl-dh-pane,
      html[data-theme-mode="light"] .mgl-sw-row,html[data-mode="light"] .mgl-sw-row,html.light-theme .mgl-sw-row,
      html[data-theme-mode="light"] .mgl-pf-card,html[data-mode="light"] .mgl-pf-card,html.light-theme .mgl-pf-card,
      html[data-theme-mode="light"] .mgl-cm-wrap,html[data-mode="light"] .mgl-cm-wrap,html.light-theme .mgl-cm-wrap{background:#ffffff!important;color:#090d16!important;border-color:#94a3b8!important}
      html[data-theme-mode="light"] .mgl-sw-top,html[data-mode="light"] .mgl-sw-top,html.light-theme .mgl-sw-top{background:#f1f5f9!important;color:#090d16!important}
      html[data-theme-mode="light"] .mgl-sw-desc,html[data-mode="light"] .mgl-sw-desc,html.light-theme .mgl-sw-desc{color:#090d16!important}
      html[data-theme-mode="light"] .mgl-sw-bridge,html[data-mode="light"] .mgl-sw-bridge,html.light-theme .mgl-sw-bridge,
      html[data-theme-mode="light"] .mgl-dh-mid,html[data-mode="light"] .mgl-dh-mid,html.light-theme .mgl-dh-mid{background:#fef3c7!important;border-color:#d97706!important}
      html[data-theme-mode="light"] .mgl-sw-bridge small,html[data-mode="light"] .mgl-sw-bridge small,html.light-theme .mgl-sw-bridge small,
      html[data-theme-mode="light"] .mgl-sw-bridge b,html[data-mode="light"] .mgl-sw-bridge b,html.light-theme .mgl-sw-bridge b,
      html[data-theme-mode="light"] .mgl-sw-bridge span,html[data-mode="light"] .mgl-sw-bridge span,html.light-theme .mgl-sw-bridge span,
      html[data-theme-mode="light"] .mgl-dh-mid small,html[data-mode="light"] .mgl-dh-mid small,html.light-theme .mgl-dh-mid small,
      html[data-theme-mode="light"] .mgl-dh-mid b,html[data-mode="light"] .mgl-dh-mid b,html.light-theme .mgl-dh-mid b{color:#78350f!important}
      html[data-theme-mode="light"] .mgl-pf-v,html[data-mode="light"] .mgl-pf-v,html.light-theme .mgl-pf-v{background:#f8fafc!important;color:#0f172a!important;border-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mgl-pf-ratepill,html[data-mode="light"] .mgl-pf-ratepill,html.light-theme .mgl-pf-ratepill{background:#fef3c7!important;color:#92400e!important;border-color:#d97706!important}
      html[data-theme-mode="light"] .mgl-cm-tbl .td-sticky,html[data-mode="light"] .mgl-cm-tbl .td-sticky,html.light-theme .mgl-cm-tbl .td-sticky{background:#f8fafc!important;color:#0f172a!important}
      html[data-theme-mode="light"] .mgl-cm-tbl thead .td-sticky,html[data-mode="light"] .mgl-cm-tbl thead .td-sticky,html.light-theme .mgl-cm-tbl thead .td-sticky{background:#e2e8f0!important;color:#0f172a!important}
      html[data-theme-mode="light"] .mgl-cm-tbl .th-sdg,html[data-mode="light"] .mgl-cm-tbl .th-sdg,html.light-theme .mgl-cm-tbl .th-sdg{background:#fef3c7!important;color:#78350f!important}
      html[data-theme-mode="light"] .mgl-cm-tbl .th-fx,html[data-mode="light"] .mgl-cm-tbl .th-fx,html.light-theme .mgl-cm-tbl .th-fx{background:#fde68a!important;color:#78350f!important}
      html[data-theme-mode="light"] .mgl-cm-tbl .th-usd,html[data-mode="light"] .mgl-cm-tbl .th-usd,html.light-theme .mgl-cm-tbl .th-usd{background:#e0f2fe!important;color:#075985!important}
      html[data-theme-mode="light"] .mgl-cm-tbl .td-fx,html[data-mode="light"] .mgl-cm-tbl .td-fx,html.light-theme .mgl-cm-tbl .td-fx{background:#fffbeb!important;color:#b45309!important}
      html[data-theme-mode="light"] .mgl-cm-tbl tfoot td,html[data-mode="light"] .mgl-cm-tbl tfoot td,html.light-theme .mgl-cm-tbl tfoot td{background:#e2e8f0!important;color:#0f172a!important}
      html[data-theme-mode="light"] .mgl-c-dr,html[data-mode="light"] .mgl-c-dr,html.light-theme .mgl-c-dr{color:#be123c!important}
      html[data-theme-mode="light"] .mgl-c-cr,html[data-mode="light"] .mgl-c-cr,html.light-theme .mgl-c-cr{color:#047857!important}
      html[data-theme-mode="light"] .mgl-c-bl,html[data-mode="light"] .mgl-c-bl,html.light-theme .mgl-c-bl{color:#0369a1!important}
      html[data-theme-mode="light"] .mgl-c-au,html[data-mode="light"] .mgl-c-au,html.light-theme .mgl-c-au{color:#b45309!important}
      html[data-theme-mode="light"] .mgl-cm-hint,html[data-mode="light"] .mgl-cm-hint,html.light-theme .mgl-cm-hint{background:#e0f2fe!important;color:#0369a1!important}

      /* ═══ COMPACT REPORT FORMAT TRIGGER & CRYSTAL-CLEAR 16-REPORT SELECTOR SHEET ═══ */
      .mgl-tpl-bar{display:flex;align-items:center;gap:4px}
      .mgl-tpl-trigger{flex:1;min-width:0;border:1.3px solid rgba(251,191,36,.72);background:linear-gradient(135deg,#08205b,#0f4c5c);color:#ffffff!important;border-radius:8px;padding:3px 7px;height:27px;font-family:inherit;font-size:10.5px;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:4px;text-align:right}
      .mgl-tpl-trigger:active{transform:scale(.99)}
      .mgl-tpl-trigger .trg-main{display:flex;align-items:center;gap:4px;min-width:0;overflow:hidden}
      .mgl-tpl-trigger .trg-txt{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:#ffffff!important}
      .mgl-tpl-trigger .trg-num{background:#fde047;color:#08205b!important;padding:1px 5px;border-radius:999px;font-size:9px;font-family:Cairo,Outfit,sans-serif;font-weight:900;flex-shrink:0}
      .mgl-tpl-trigger .trg-caret{font-size:10px;color:#fde047!important;flex-shrink:0}
      .mgl-exp-btn{border:1.1px solid rgba(56,189,248,.48);background:#0f1d38;color:#7dd3fc;border-radius:7px;width:27px;height:27px;flex-shrink:0;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
      .mgl-exp-btn.active{background:#0284c7;color:#fff;border-color:#fde047}

      .mgl-sel-backdrop{position:fixed;inset:0;height:100%;height:100dvh;z-index:100005;background:rgba(2,6,23,.84);display:flex;align-items:flex-end;justify-content:center;direction:rtl}
      .mgl-sel-sheet{width:100%;max-width:560px;height:88dvh;max-height:88dvh;background:#081226;color:#f8fafc;border-radius:20px 20px 0 0;border-top:3px solid #f59e0b;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 -14px 40px rgba(0,0,0,.65)}
      .mgl-sel-hdr{flex:0 0 auto;padding:10px 12px;background:linear-gradient(135deg,#0d2147,#09162e);border-bottom:1.5px solid rgba(148,163,184,.25);display:grid;gap:8px}
      .mgl-sel-top{display:flex;align-items:center;justify-content:space-between;gap:8px}
      .mgl-sel-tabs{display:grid;grid-template-columns:repeat(3,1fr);gap:5px;background:rgba(15,23,42,.85);border:1.4px solid rgba(148,163,184,.3);border-radius:11px;padding:3px}
      .mgl-sel-tab{border:none;background:transparent;color:#cbd5e1;font-family:inherit;font-size:10.5px;font-weight:900;padding:6.5px 4px;border-radius:8px;cursor:pointer;line-height:1.2}
      .mgl-sel-tab.active{background:linear-gradient(135deg,#0284c7,#059669);color:#fff!important;box-shadow:0 3px 10px rgba(2,132,199,.42)}
      .mgl-sel-list{flex:1 1 0%;min-height:0;overflow-y:auto;-webkit-overflow-scrolling:touch;overscroll-behavior:contain;padding:10px 11px calc(28px + env(safe-area-inset-bottom,0px));display:flex;flex-direction:column;gap:7px}
      .mgl-sel-item{width:100%;flex-shrink:0;border:1.8px solid rgba(148,163,184,.34);background:#0f1d38;color:#f8fafc;border-radius:14px;padding:10px 11px;cursor:pointer;display:grid;gap:5px;font-family:inherit;text-align:right}
      .mgl-sel-item.active{background:linear-gradient(135deg,#092a66,#0c4a49);border-color:#fde047;box-shadow:0 5px 16px rgba(2,132,199,.4)}
      .mgl-swatches{display:flex;gap:3px;height:5px;border-radius:999px;overflow:hidden}
      .mgl-swatches span{flex:1;display:block;border-radius:999px}
      .mgl-sel-row1{display:flex;align-items:center;justify-content:space-between;gap:6px}
      .mgl-sel-ord{display:inline-flex;align-items:center;gap:5px;font-size:12.8px;font-weight:900;color:#fde047;line-height:1.3}
      .mgl-sel-num{background:rgba(56,189,248,.22);color:#7dd3fc;border:1px solid rgba(56,189,248,.5);border-radius:8px;padding:1px 7px;font-size:10.5px;font-family:Outfit,monospace;font-weight:900;flex-shrink:0}
      .mgl-sel-item.active .mgl-sel-num{background:#fde047;color:#08205b;border-color:#fde047}
      .mgl-sel-name{font-size:12.5px;font-weight:900;color:#ffffff;line-height:1.35}
      .mgl-sel-badge{font-size:9.6px;font-weight:900;padding:2px 8px;border-radius:999px;background:rgba(245,158,11,.18);color:#fcd34d;border:1px solid rgba(245,158,11,.45);white-space:nowrap}
      .mgl-sel-badge.fx{background:rgba(16,185,129,.2);color:#34d399;border-color:rgba(16,185,129,.5)}
      .mgl-sel-check{display:inline-flex;align-items:center;gap:3px;background:#10b981;color:#fff!important;padding:2px 9px;border-radius:999px;font-size:10px;font-weight:900;flex-shrink:0}
      .mgl-sel-sub{font-size:10.5px;color:#cbd5e1;line-height:1.35}
      html[data-theme-mode="light"] .mgl-exp-btn,html[data-mode="light"] .mgl-exp-btn,html.light-theme .mgl-exp-btn{background:#ffffff!important;color:#0369a1!important;border-color:#0284c7!important}
      html[data-theme-mode="light"] .mgl-exp-btn.active,html[data-mode="light"] .mgl-exp-btn.active,html.light-theme .mgl-exp-btn.active{background:#0284c7!important;color:#ffffff!important}
      html[data-theme-mode="light"] .mgl-sel-sheet,html[data-mode="light"] .mgl-sel-sheet,html.light-theme .mgl-sel-sheet{background:#f8fafc!important;color:#0f172a!important}
      html[data-theme-mode="light"] .mgl-sel-hdr,html[data-mode="light"] .mgl-sel-hdr,html.light-theme .mgl-sel-hdr{background:#e2e8f0!important;border-bottom-color:#94a3b8!important;color:#0f172a!important}
      html[data-theme-mode="light"] .mgl-sel-tabs,html[data-mode="light"] .mgl-sel-tabs,html.light-theme .mgl-sel-tabs{background:#cbd5e1!important}
      html[data-theme-mode="light"] .mgl-sel-tab,html[data-mode="light"] .mgl-sel-tab,html.light-theme .mgl-sel-tab{color:#0f172a!important}
      html[data-theme-mode="light"] .mgl-sel-item,html[data-mode="light"] .mgl-sel-item,html.light-theme .mgl-sel-item{background:#ffffff!important;color:#0f172a!important;border-color:#94a3b8!important}
      html[data-theme-mode="light"] .mgl-sel-ord,html[data-mode="light"] .mgl-sel-ord,html.light-theme .mgl-sel-ord{color:#08205b!important}
      html[data-theme-mode="light"] .mgl-sel-name,html[data-mode="light"] .mgl-sel-name,html.light-theme .mgl-sel-name{color:#0f172a!important}
      html[data-theme-mode="light"] .mgl-sel-sub,html[data-mode="light"] .mgl-sel-sub,html.light-theme .mgl-sel-sub{color:#334155!important}
      html[data-theme-mode="light"] .mgl-sel-item.active,html[data-mode="light"] .mgl-sel-item.active,html.light-theme .mgl-sel-item.active{background:linear-gradient(135deg,#08205b,#047857)!important;color:#ffffff!important;border-color:#f59e0b!important}
      html[data-theme-mode="light"] .mgl-sel-item.active .mgl-sel-ord,html[data-mode="light"] .mgl-sel-item.active .mgl-sel-ord,html.light-theme .mgl-sel-item.active .mgl-sel-ord{color:#fde047!important}
      html[data-theme-mode="light"] .mgl-sel-item.active .mgl-sel-name,html[data-mode="light"] .mgl-sel-item.active .mgl-sel-name,html.light-theme .mgl-sel-item.active .mgl-sel-name{color:#ffffff!important}
      html[data-theme-mode="light"] .mgl-sel-item.active .mgl-sel-sub,html[data-mode="light"] .mgl-sel-item.active .mgl-sel-sub,html.light-theme .mgl-sel-item.active .mgl-sel-sub{color:#e2e8f0!important}
      html[data-theme-mode="light"] .mgl-sel-num,html[data-mode="light"] .mgl-sel-num,html.light-theme .mgl-sel-num{background:#e0f2fe!important;color:#0369a1!important}
      html[data-theme-mode="light"] .mgl-sel-badge,html[data-mode="light"] .mgl-sel-badge,html.light-theme .mgl-sel-badge{background:#fef3c7!important;color:#92400e!important}
      html[data-theme-mode="light"] .mgl-sel-badge.fx,html[data-mode="light"] .mgl-sel-badge.fx,html.light-theme .mgl-sel-badge.fx{background:#d1fae5!important;color:#065f46!important}

      /* ═══ ZERO-FADE ULTRA-HIGH CONTRAST UPGRADES (WCAG AAA) ═══ */
      .mgl-ico-close{width:28px!important;height:28px!important;box-shadow:0 2px 10px rgba(220,38,38,.5)}
      .mgl-acc-meta{color:#cbd5e1!important;font-weight:800!important}
      .mgl-dh-ttl,.mgl-dh-row{color:#f1f5f9!important;opacity:1!important}
      .mgl-hero{background:linear-gradient(135deg,#0c2147,#091630);border:1.8px solid #38bdf8;color:#ffffff}
      html[data-theme-mode="light"] .mgl-acc-meta,html[data-mode="light"] .mgl-acc-meta{color:#1e293b!important}
      html[data-theme-mode="light"] .mgl-dh-ttl,html[data-mode="light"] .mgl-dh-ttl,
      html[data-theme-mode="light"] .mgl-dh-row,html[data-mode="light"] .mgl-dh-row{color:#090d16!important}
      html[data-theme-mode="light"] .mgl-hero,html[data-mode="light"] .mgl-hero{background:#ffffff!important;color:#090d16!important;border-color:#08205b!important}

      .mgl-srch-wrap{position:relative;display:flex;align-items:center;gap:4px;width:100%}
      .mgl-srch-clr{position:absolute;left:6px;top:50%;transform:translateY(-50%);width:22px;height:22px;border-radius:999px;border:none;background:#475569;color:#ffffff;font-size:11px;font-weight:900;cursor:pointer;display:none;align-items:center;justify-content:center;padding:0}
      .mgl-srch-clr.show{display:inline-flex}

      /* ═══ UNIFIED ACCOUNT SELECTOR + EMBEDDED LENS SEARCH (ZERO KEYBOARD DROP!) ═══ */
      .mgl-uacc-wrap{position:relative;flex:1 1 auto;min-width:0}
      .mgl-uacc-box{display:flex;align-items:center;gap:0;width:100%;height:33px;border-radius:10px;border:1.8px solid #38bdf8;background:#0d1c38;color:#ffffff;overflow:hidden;box-shadow:0 2px 10px rgba(2,132,199,.22)}
      .mgl-uacc-box.is-open{border-color:#fde047;box-shadow:0 0 0 2px rgba(253,224,71,.28)}
      .mgl-uacc-main{flex:1 1 auto;min-width:0;height:100%;border:none;background:transparent;color:#ffffff;padding:0 9px;display:flex;align-items:center;justify-content:space-between;gap:6px;cursor:pointer;font-family:inherit;font-size:12.2px;font-weight:900;text-align:right}
      .mgl-uacc-nm{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#ffffff;font-weight:900}
      .mgl-uacc-caret{color:#fde047;font-size:11px;flex-shrink:0;transition:transform .16s}
      .mgl-uacc-box.is-open .mgl-uacc-caret{transform:rotate(180deg)}
      .mgl-uacc-lens{width:34px;height:100%;flex-shrink:0;border:none;border-right:1.5px solid rgba(56,189,248,.42);background:linear-gradient(135deg,#0369a1,#1d4ed8);color:#ffffff;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;padding:0}
      .mgl-uacc-lens:active{opacity:.88}
      .mgl-uacc-sbar{display:none;align-items:center;width:100%;height:100%;gap:0}
      .mgl-uacc-box.is-searching .mgl-uacc-main,.mgl-uacc-box.is-searching .mgl-uacc-lens{display:none}
      .mgl-uacc-box.is-searching .mgl-uacc-sbar{display:flex}
      .mgl-uacc-inp{flex:1 1 auto;min-width:0;height:100%;border:none;background:transparent;color:#ffffff;padding:0 9px;font-family:inherit;font-size:12.4px;font-weight:900;outline:none}
      .mgl-uacc-inp::placeholder{color:#cbd5e1;font-weight:700}
      .mgl-uacc-go{height:100%;padding:0 10px;border:none;background:linear-gradient(135deg,#059669,#0284c7);color:#ffffff;font-family:inherit;font-size:11px;font-weight:900;cursor:pointer;flex-shrink:0;white-space:nowrap}
      .mgl-uacc-x{width:30px;height:100%;border:none;background:#dc2626;color:#ffffff;font-size:12px;font-weight:900;cursor:pointer;flex-shrink:0;display:inline-flex;align-items:center;justify-content:center}

      /* ELEGANT ZEBRA NAMES-ONLY DROPDOWN (BEIGE/WHITE IN LIGHT, DEEP NAVY ZEBRA IN DARK) */
      .mgl-uacc-drop{display:none;position:relative;margin-top:4px;max-height:245px;overflow-y:auto;-webkit-overflow-scrolling:touch;border-radius:13px;border:2px solid #38bdf8;background:#0a152a;box-shadow:0 14px 34px rgba(0,0,0,.62);z-index:45;overflow-x:hidden}
      .mgl-uacc-drop.open{display:block}
      .mgl-uacc-dhead{position:sticky;top:0;z-index:2;background:#08205b;color:#fde047;padding:5.5px 10px;font-size:10.4px;font-weight:900;display:flex;align-items:center;justify-content:space-between;border-bottom:1.5px solid #38bdf8}
      .mgl-uacc-item{width:100%;border:none;border-bottom:1px solid rgba(148,163,184,.2);padding:9px 11px;display:flex;align-items:center;justify-content:space-between;gap:8px;cursor:pointer;font-family:Cairo,Tajawal,sans-serif;text-align:right;background:#0c1933;color:#ffffff}
      .mgl-uacc-item:nth-child(even){background:#142647}
      .mgl-uacc-item.active{background:linear-gradient(135deg,#08205b,#065f46)!important;color:#ffffff!important;border-right:4px solid #fde047}
      .mgl-uacc-item:active{filter:brightness(1.12)}
      .mgl-uacc-inm{font-size:13px;font-weight:900;color:#ffffff;line-height:1.3;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
      .mgl-uacc-tag{font-size:9.5px;font-weight:900;padding:2px 7px;border-radius:999px;background:rgba(56,189,248,.22);color:#bae6fd;border:1px solid rgba(56,189,248,.5);flex-shrink:0}
      .mgl-uacc-item.active .mgl-uacc-tag{background:#fde047;color:#090d16;border-color:#fde047}
      html[data-theme-mode="light"] .mgl-uacc-box,html[data-mode="light"] .mgl-uacc-box{background:#ffffff!important;border-color:#08205b!important;color:#090d16!important}
      html[data-theme-mode="light"] .mgl-uacc-main,html[data-mode="light"] .mgl-uacc-main,
      html[data-theme-mode="light"] .mgl-uacc-nm,html[data-mode="light"] .mgl-uacc-nm,
      html[data-theme-mode="light"] .mgl-uacc-inp,html[data-mode="light"] .mgl-uacc-inp{color:#090d16!important}
      html[data-theme-mode="light"] .mgl-uacc-inp::placeholder,html[data-mode="light"] .mgl-uacc-inp::placeholder{color:#475569!important}
      html[data-theme-mode="light"] .mgl-uacc-caret,html[data-mode="light"] .mgl-uacc-caret{color:#08205b!important}
      html[data-theme-mode="light"] .mgl-uacc-drop,html[data-mode="light"] .mgl-uacc-drop{background:#ffffff!important;border-color:#08205b!important;box-shadow:0 12px 30px rgba(15,23,42,.24)!important}
      html[data-theme-mode="light"] .mgl-uacc-item,html[data-mode="light"] .mgl-uacc-item{background:#ffffff!important;color:#090d16!important;border-bottom-color:#e2d7c3!important}
      html[data-theme-mode="light"] .mgl-uacc-item:nth-child(even),html[data-mode="light"] .mgl-uacc-item:nth-child(even){background:#f6efe0!important}
      html[data-theme-mode="light"] .mgl-uacc-inm,html[data-mode="light"] .mgl-uacc-inm{color:#090d16!important}
      html[data-theme-mode="light"] .mgl-uacc-item.active .mgl-uacc-inm,html[data-mode="light"] .mgl-uacc-item.active .mgl-uacc-inm{color:#ffffff!important}
      html[data-theme-mode="light"] .mgl-uacc-tag,html[data-mode="light"] .mgl-uacc-tag{background:#e0f2fe!important;color:#08205b!important;border-color:#0284c7!important}

      /* ═══ FLAGSHIP MODEL #1 (tpl_01): SMART 4-COLUMN COLOR-CODED LEDGER ═══ */
      .mgl-4c-shell{display:flex;flex-direction:column;gap:8px;width:100%;min-width:0}
      .mgl-4c-headbar{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:0;background:linear-gradient(135deg,#08205b,#0d3b9e);color:#ffffff;border:1.8px solid #fde047;border-radius:12px;overflow:hidden;text-align:center}
      .mgl-4c-headbar.single-cur{grid-template-columns:repeat(2,minmax(0,1fr))}
      .mgl-4c-headbar > div{padding:6.5px 3px;font-size:9.8px;font-weight:900;border-left:1px solid rgba(255,255,255,.22);line-height:1.25}
      .mgl-4c-headbar > div:last-child{border-left:none}
      .mgl-4c-legend{display:flex;align-items:center;justify-content:center;gap:12px;flex-wrap:wrap;padding:4px 8px;border-radius:9px;background:#0f1f3d;border:1.2px solid #2d4672;font-size:10px;font-weight:900;color:#ffffff}
      .mgl-4c-list{display:flex;flex-direction:column;gap:7px;width:100%;min-width:0}
      .mgl-4c-card{background:#0b1528;color:#ffffff;border:1.8px solid #2e4874;border-right:4.5px solid #38bdf8;border-radius:14px;overflow:hidden;display:grid;box-shadow:0 5px 16px rgba(0,0,0,.28);cursor:pointer}
      .mgl-4c-card:nth-child(even){background:#101f3a}
      .mgl-4c-card.is-cr{border-right-color:#10b981}
      .mgl-4c-card.is-dr{border-right-color:#f43f5e}
      .mgl-4c-card.is-op{border-right-color:#f59e0b}
      .mgl-4c-crown{background:#081224;padding:6px 9px;border-bottom:1.4px solid #263d66;display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap}
      .mgl-4c-dt{font-size:11px;font-weight:900;color:#ffffff;font-family:Outfit,Cairo,monospace;display:inline-flex;align-items:center;gap:5px}
      .mgl-4c-ref{background:#172e57;color:#bae6fd;border:1px solid #38bdf8;padding:1px 7px;border-radius:999px;font-size:9.8px;font-weight:900;font-family:Outfit,monospace}
      .mgl-4c-fx{background:linear-gradient(135deg,#78350f,#b45309);color:#ffffff;border:1.4px solid #fde047;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:900;font-family:Outfit,Cairo,monospace;white-space:nowrap}
      .mgl-4c-narr{padding:7px 9px;border-bottom:1.4px solid #233960;display:grid;gap:3px}
      .mgl-4c-desc{font-size:12px;font-weight:900;color:#ffffff;line-height:1.48;word-break:break-word}
      .mgl-4c-party{font-size:10.4px;font-weight:800;color:#bae6fd;line-height:1.35}
      .mgl-4c-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));align-items:stretch}
      .mgl-4c-grid.single-cur{grid-template-columns:repeat(2,minmax(0,1fr))}
      .mgl-4c-cell{padding:7px 3px;border-left:1.3px solid #263d66;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;text-align:center;min-width:0;overflow:hidden}
      .mgl-4c-cell:last-child{border-left:none}
      .mgl-4c-cell.mv-cr{background:rgba(16,185,129,.14)}
      .mgl-4c-cell.mv-dr{background:rgba(244,63,94,.14)}
      .mgl-4c-cell.bal-s{background:rgba(245,158,11,.1)}
      .mgl-4c-cell.bal-u{background:rgba(14,165,233,.12)}
      .mgl-4c-clbl{font-size:8.6px;font-weight:900;color:#e2e8f0;line-height:1.15;white-space:nowrap}
      .mgl-4c-val{font-family:Outfit,Cairo,monospace;font-variant-numeric:tabular-nums;font-weight:900;font-size:clamp(9.8px,2.75vw,12px);line-height:1.18;white-space:nowrap;max-width:100%}
      .mgl-4c-val.lg{font-size:clamp(8.5px,2.25vw,10.5px);letter-spacing:-.02em}
      .mgl-4c-badge{display:inline-flex;align-items:center;gap:2px;font-size:8.8px;font-weight:900;padding:1px 5px;border-radius:999px;line-height:1.15;white-space:nowrap}
      .mgl-4c-badge.cr{background:#065f46;color:#6ee7b7;border:1px solid #10b981}
      .mgl-4c-badge.dr{background:#881337;color:#fecdd3;border:1px solid #f43f5e}
      .mgl-4c-badge.bs{background:rgba(253,224,71,.18);color:#fde047}
      .mgl-4c-badge.bu{background:rgba(56,189,248,.18);color:#7dd3fc}
      .mgl-4c-vcr{color:#34d399!important}
      .mgl-4c-vdr{color:#fb7185!important}
      .mgl-4c-vbs{color:#fde047!important}
      .mgl-4c-vbu{color:#38bdf8!important}

      /* 4-Column Flagship Footer (Totals + IFRS FX Revaluation) */
      .mgl-4c-foot{background:#091733;border:2px solid #fde047;border-radius:14px;overflow:hidden;color:#ffffff;display:grid}
      .mgl-4c-fhd{background:linear-gradient(135deg,#08205b,#065f46);color:#ffffff;padding:7px 10px;font-size:11.2px;font-weight:900;display:flex;align-items:center;justify-content:space-between;border-bottom:1.5px solid #fde047}
      .mgl-4c-fgrid{display:grid;grid-template-columns:1fr 1fr}
      .mgl-4c-fgrid.single-cur{grid-template-columns:1fr}
      .mgl-4c-fcol{padding:8px 9px;display:grid;gap:4.5px;border-left:1.5px solid rgba(253,224,71,.35)}
      .mgl-4c-fcol:last-child{border-left:none}
      .mgl-4c-frow{display:flex;justify-content:space-between;align-items:center;gap:4px;font-size:10.6px;font-weight:900;color:#ffffff}
      .mgl-4c-fnet{margin-top:2px;padding-top:5px;border-top:1.5px dashed #fde047;display:flex;justify-content:space-between;align-items:center;gap:4px;font-size:11.4px;font-weight:900}
      .mgl-4c-freval{background:rgba(245,158,11,.22);border-top:1.5px solid #fde047;padding:7px 10px;display:flex;justify-content:space-between;align-items:center;gap:6px;flex-wrap:wrap;font-size:10.6px;font-weight:900;color:#fef08a}

      /* LIGHT MODE ULTRA-HIGH CONTRAST FOR 4-COLUMN REPORT */
      html[data-theme-mode="light"] .mgl-4c-legend,html[data-mode="light"] .mgl-4c-legend{background:#f6efe0!important;border-color:#b45309!important;color:#090d16!important}
      html[data-theme-mode="light"] .mgl-4c-card,html[data-mode="light"] .mgl-4c-card{background:#ffffff!important;color:#090d16!important;border-color:#94a3b8!important}
      html[data-theme-mode="light"] .mgl-4c-card:nth-child(even),html[data-mode="light"] .mgl-4c-card:nth-child(even){background:#faf5eb!important}
      html[data-theme-mode="light"] .mgl-4c-crown,html[data-mode="light"] .mgl-4c-crown{background:#edf2fb!important;border-bottom-color:#94a3b8!important}
      html[data-theme-mode="light"] .mgl-4c-dt,html[data-mode="light"] .mgl-4c-dt,
      html[data-theme-mode="light"] .mgl-4c-desc,html[data-mode="light"] .mgl-4c-desc{color:#090d16!important}
      html[data-theme-mode="light"] .mgl-4c-party,html[data-mode="light"] .mgl-4c-party{color:#0369a1!important}
      html[data-theme-mode="light"] .mgl-4c-ref,html[data-mode="light"] .mgl-4c-ref{background:#dbeafe!important;color:#08205b!important;border-color:#2563eb!important}
      html[data-theme-mode="light"] .mgl-4c-fx,html[data-mode="light"] .mgl-4c-fx{background:#fef3c7!important;color:#451a03!important;border-color:#b45309!important}
      html[data-theme-mode="light"] .mgl-4c-narr,html[data-mode="light"] .mgl-4c-narr,
      html[data-theme-mode="light"] .mgl-4c-cell,html[data-mode="light"] .mgl-4c-cell{border-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mgl-4c-cell.mv-cr,html[data-mode="light"] .mgl-4c-cell.mv-cr{background:#ecfdf5!important}
      html[data-theme-mode="light"] .mgl-4c-cell.mv-dr,html[data-mode="light"] .mgl-4c-cell.mv-dr{background:#fff1f2!important}
      html[data-theme-mode="light"] .mgl-4c-cell.bal-s,html[data-mode="light"] .mgl-4c-cell.bal-s{background:#fefce8!important}
      html[data-theme-mode="light"] .mgl-4c-cell.bal-u,html[data-mode="light"] .mgl-4c-cell.bal-u{background:#f0f9ff!important}
      html[data-theme-mode="light"] .mgl-4c-clbl,html[data-mode="light"] .mgl-4c-clbl{color:#1e293b!important}
      html[data-theme-mode="light"] .mgl-4c-vcr,html[data-mode="light"] .mgl-4c-vcr{color:#047857!important}
      html[data-theme-mode="light"] .mgl-4c-vdr,html[data-mode="light"] .mgl-4c-vdr{color:#b91c1c!important}
      html[data-theme-mode="light"] .mgl-4c-vbs,html[data-mode="light"] .mgl-4c-vbs{color:#08205b!important}
      html[data-theme-mode="light"] .mgl-4c-vbu,html[data-mode="light"] .mgl-4c-vbu{color:#0369a1!important}
      html[data-theme-mode="light"] .mgl-4c-badge.cr,html[data-mode="light"] .mgl-4c-badge.cr{background:#dcfce7!important;color:#065f46!important;border-color:#16a34a!important}
      html[data-theme-mode="light"] .mgl-4c-badge.dr,html[data-mode="light"] .mgl-4c-badge.dr{background:#fee2e2!important;color:#991b1b!important;border-color:#dc2626!important}
      html[data-theme-mode="light"] .mgl-4c-badge.bs,html[data-mode="light"] .mgl-4c-badge.bs{background:#e0e7ff!important;color:#08205b!important}
      html[data-theme-mode="light"] .mgl-4c-badge.bu,html[data-mode="light"] .mgl-4c-badge.bu{background:#dbeafe!important;color:#0369a1!important}
      html[data-theme-mode="light"] .mgl-4c-foot,html[data-mode="light"] .mgl-4c-foot{background:#ffffff!important;color:#090d16!important;border-color:#08205b!important}
      html[data-theme-mode="light"] .mgl-4c-fcol,html[data-mode="light"] .mgl-4c-fcol{border-left-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mgl-4c-frow,html[data-mode="light"] .mgl-4c-frow,
      html[data-theme-mode="light"] .mgl-4c-fnet,html[data-mode="light"] .mgl-4c-fnet{color:#090d16!important}
      html[data-theme-mode="light"] .mgl-4c-freval,html[data-mode="light"] .mgl-4c-freval{background:#fef3c7!important;color:#451a03!important;border-top-color:#b45309!important}

      /* ═══ EXECUTIVE AI & ATOMIC GOVERNANCE STRIP + DIGITAL VERIFICATION SEAL ═══ */
      .mgl-gov-strip{background:linear-gradient(135deg,#0c1c3b,#0a162d);border:1.5px solid #38bdf8;border-radius:12px;padding:7px 9px;display:grid;gap:6px;color:#ffffff}
      .mgl-gov-ai{font-size:10.6px;font-weight:900;line-height:1.45;color:#ffffff;display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap}
      .mgl-gov-risk{padding:2px 8px;border-radius:999px;font-size:9.8px;font-weight:900;white-space:nowrap}
      .mgl-gov-risk.ok{background:#065f46;color:#6ee7b7;border:1px solid #10b981}
      .mgl-gov-risk.warn{background:#78350f;color:#fef08a;border:1px solid #f59e0b}
      .mgl-gov-risk.crit{background:#7f1d1d;color:#fecaca;border:1px solid #f43f5e}
      .mgl-gov-actions{display:flex;gap:5px;flex-wrap:wrap}
      .mgl-gov-btn{flex:1 1 auto;border:1.3px solid rgba(56,189,248,.55);background:#12284e;color:#ffffff;border-radius:9px;padding:5px 7px;font-family:inherit;font-size:10px;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:4px;white-space:nowrap}
      .mgl-gov-btn.seal{border-color:#fde047;background:#1f2937;color:#fde047}
      .mgl-seal-bar{margin-top:4px;background:#08142b;border:1.5px dashed #f59e0b;border-radius:11px;padding:6.5px 9px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;font-size:9.8px;font-weight:900;color:#ffffff}
      .mgl-seal-code{font-family:Outfit,monospace;background:#fde047;color:#090d16;padding:1.5px 7px;border-radius:6px;font-weight:900}
      html[data-theme-mode="light"] .mgl-gov-strip,html[data-mode="light"] .mgl-gov-strip{background:#f8fafc!important;border-color:#08205b!important;color:#090d16!important}
      html[data-theme-mode="light"] .mgl-gov-ai,html[data-mode="light"] .mgl-gov-ai{color:#090d16!important}
      html[data-theme-mode="light"] .mgl-gov-btn,html[data-mode="light"] .mgl-gov-btn{background:#ffffff!important;color:#08205b!important;border-color:#0284c7!important}
      html[data-theme-mode="light"] .mgl-gov-btn.seal,html[data-mode="light"] .mgl-gov-btn.seal{background:#fef3c7!important;color:#451a03!important;border-color:#b45309!important}
      html[data-theme-mode="light"] .mgl-seal-bar,html[data-mode="light"] .mgl-seal-bar{background:#f8fafc!important;color:#090d16!important;border-color:#08205b!important}

      /* ═══ FREE-ZOOM & PAN INTERACTIVE PDF / REPORT VIEWER (#mgPdfFreeViewer) ═══ */
      #mgPdfFreeViewer{position:fixed;inset:0;width:100%;height:100%;height:100dvh;z-index:2147483644;background:#020617;color:#ffffff;display:none;flex-direction:column;direction:rtl;font-family:Cairo,Tajawal,sans-serif;overscroll-behavior:contain}
      #mgPdfFreeViewer.open{display:flex}
      .mgpdf-bar{flex:0 0 auto;background:linear-gradient(135deg,#08142c,#0f2247);border-bottom:2px solid #38bdf8;padding:calc(6px + env(safe-area-inset-top,0px)) 8px 6px;display:flex;flex-direction:column;gap:5px;z-index:10}
      .mgpdf-row1{display:flex;align-items:center;justify-content:space-between;gap:6px}
      .mgpdf-ttl{font-size:12.2px;font-weight:900;color:#fde047;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;flex:1;min-width:0}
      .mgpdf-row2{display:flex;align-items:center;justify-content:space-between;gap:4px;flex-wrap:wrap}
      .mgpdf-grp{display:inline-flex;align-items:center;gap:4px}
      .mgpdf-btn{height:30px;padding:0 9px;border-radius:9px;border:1.4px solid rgba(148,163,184,.5);background:#16284a;color:#ffffff;font-family:inherit;font-size:11px;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:4px;white-space:nowrap}
      .mgpdf-btn:active{transform:scale(.95)}
      .mgpdf-btn-close{background:#dc2626;border-color:#fca5a5;color:#ffffff}
      .mgpdf-btn-pri{background:linear-gradient(135deg,#0284c7,#2563eb);border-color:#7dd3fc;color:#ffffff}
      .mgpdf-btn-wa{background:linear-gradient(135deg,#16a34a,#059669);border-color:#86efac;color:#ffffff}
      .mgpdf-btn-mode.on{background:#fde047;border-color:#f59e0b;color:#090d16}
      .mgpdf-zpct{min-width:48px;text-align:center;font-family:Outfit,monospace;font-size:11px;color:#fde047}
      .mgpdf-hint{background:#0c2344;border-bottom:1.2px solid #38bdf8;color:#ffffff;font-size:10.4px;font-weight:800;text-align:center;padding:4px 8px;flex:0 0 auto}
      .mgpdf-stage{flex:1 1 0%;min-height:0;overflow:auto;-webkit-overflow-scrolling:touch;background:#1e293b;padding:12px;position:relative;touch-action:pan-x pan-y;direction:ltr}
      .mgpdf-canvas-box{position:relative;margin:0 auto;transform-origin:top left}
      .mgpdf-paper{background:#ffffff;color:#090d16;border-radius:10px;box-shadow:0 12px 38px rgba(0,0,0,.55);padding:14px;box-sizing:border-box;direction:rtl;transform-origin:top left;will-change:transform}

      /* ═══ EXECUTIVE 3-OPTION SHARE HUB (#mgWaMobileShareModal) + DRILL/AUDIT/ANALYTICS MODALS ═══ */
      #mgWaMobileShareModal,#mgTxDrillModal,#mgGovAuditModal,#mgLedgerAnalyticsModal{position:fixed;inset:0;width:100%;height:100%;height:100dvh;z-index:2147483645;background:rgba(2,6,23,.88);display:none;align-items:flex-end;justify-content:center;direction:rtl;font-family:Cairo,Tajawal,sans-serif}
      #mgWaMobileShareModal.open,#mgTxDrillModal.open,#mgGovAuditModal.open,#mgLedgerAnalyticsModal.open{display:flex}
      .mgwa-sheet{width:100%;max-width:520px;max-height:92dvh;background:#081226;color:#ffffff;border-radius:22px 22px 0 0;border-top:3px solid #16a34a;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 -16px 46px rgba(0,0,0,.75)}
      @media(min-width:600px){#mgWaMobileShareModal,#mgTxDrillModal,#mgGovAuditModal,#mgLedgerAnalyticsModal{align-items:center;padding:12px}.mgwa-sheet{border-radius:22px;border:2px solid #16a34a;max-height:90dvh}}
      .mgwa-hdr{flex:0 0 auto;padding:10px 12px;background:linear-gradient(135deg,#064e3b,#08205b);border-bottom:1.8px solid #34d399;display:flex;align-items:center;justify-content:space-between;gap:8px;color:#ffffff}
      .mgwa-body{flex:1 1 0%;min-height:0;overflow-y:auto;-webkit-overflow-scrolling:touch;padding:10px 12px calc(20px + env(safe-area-inset-bottom,0px));display:flex;flex-direction:column;gap:10px}
      .mgsh-modes{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}
      .mgsh-mode{border:1.8px solid #334e7d;background:#0f1f3d;color:#ffffff;border-radius:13px;padding:8px 5px;cursor:pointer;font-family:inherit;display:flex;flex-direction:column;align-items:center;gap:3px;text-align:center}
      .mgsh-mode .ico{font-size:18px;line-height:1}
      .mgsh-mode .ttl{font-size:10.6px;font-weight:900;line-height:1.22}
      .mgsh-mode .sub{font-size:8.8px;font-weight:800;color:#bae6fd;line-height:1.15}
      .mgsh-mode.active{background:linear-gradient(135deg,#065f46,#08205b);border-color:#fde047;box-shadow:0 4px 16px rgba(16,185,129,.42)}
      .mgsh-mode.active .sub{color:#fde047}
      .mgwa-preview-frame{border:2px solid #34d399;border-radius:14px;background:#0b1426;padding:8px;max-height:220px;overflow-y:auto;-webkit-overflow-scrolling:touch;position:relative}
      .mgsh-channels{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}
      .mgsh-ch-btn{padding:11px 10px;border-radius:13px;border:1.6px solid;font-family:inherit;font-size:12px;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:7px;color:#ffffff}
      .mgsh-ch-btn:active{transform:scale(.97)}
      .mgsh-ch-wa{background:linear-gradient(135deg,#16a34a,#059669);border-color:#86efac;grid-column:1 / -1;font-size:13px;box-shadow:0 6px 18px rgba(22,163,74,.4)}
      .mgsh-ch-mail{background:linear-gradient(135deg,#0284c7,#1d4ed8);border-color:#7dd3fc}
      .mgsh-ch-native{background:linear-gradient(135deg,#7c3aed,#4f46e5);border-color:#c4b5fd}
      .mgsh-ch-save{background:#16284a;border-color:#38bdf8}
      .mgsh-ch-copy{background:#1e293b;border-color:#94a3b8}

      /* ═══ IN-REPORT SMART AGING BAR (0-30/31-60/61-90/+90) & CREDIT LIMIT GAUGE ═══ */
      .mgl-aging-card{margin-top:6px;background:#0b172e;border:1.6px solid #38bdf8;border-radius:13px;padding:8px 10px;display:grid;gap:7px;color:#ffffff}
      .mgl-aging-hd{display:flex;justify-content:space-between;align-items:center;gap:6px;flex-wrap:wrap;font-size:10.6px;font-weight:900;color:#fde047}
      .mgl-aging-bar{display:flex;width:100%;height:9px;border-radius:999px;overflow:hidden;background:#1e293b;border:1px solid #475569}
      .mgl-ag-seg{height:100%;transition:width .25s ease}
      .mgl-ag-0{background:#10b981}.mgl-ag-31{background:#38bdf8}.mgl-ag-61{background:#f59e0b}.mgl-ag-90{background:#f43f5e}
      .mgl-aging-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:4px}
      .mgl-ag-box{background:#122343;border:1.2px solid #2c4673;border-top:3px solid;border-radius:9px;padding:5px 3px;text-align:center;display:grid;gap:1.5px;min-width:0}
      .mgl-ag-box.b0{border-top-color:#10b981}.mgl-ag-box.b31{border-top-color:#38bdf8}.mgl-ag-box.b61{border-top-color:#f59e0b}.mgl-ag-box.b90{border-top-color:#f43f5e}
      .mgl-ag-box small{font-size:8.6px;font-weight:900;color:#e2e8f0;white-space:nowrap}
      .mgl-ag-box b{font-family:Outfit,Cairo,monospace;font-size:clamp(8.8px,2.3vw,10.6px);font-weight:900;color:#ffffff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
      .mgl-ag-box span{font-size:8.2px;font-weight:900;color:#bae6fd;font-family:Outfit,monospace}
      .mgl-cr-wrap{padding-top:6px;border-top:1px dashed #334e7d;display:grid;gap:4px}
      .mgl-cr-row{display:flex;justify-content:space-between;align-items:center;gap:6px;font-size:10px;font-weight:900;color:#ffffff;flex-wrap:wrap}
      .mgl-cr-track{width:100%;height:8px;border-radius:999px;background:#1e293b;overflow:hidden;border:1px solid #475569}
      .mgl-cr-fill{height:100%;border-radius:999px}
      .mgl-cr-fill.ok{background:linear-gradient(90deg,#059669,#10b981)}
      .mgl-cr-fill.warn{background:linear-gradient(90deg,#d97706,#f59e0b)}
      .mgl-cr-fill.over{background:linear-gradient(90deg,#dc2626,#f43f5e)}

      /* LIVE CUSTOMER CONFIRMATION BADGE & DRILL-DOWN ATTACHMENTS & OFF-SCREEN ANALYTICS */
      .mgl-conf-pill{display:inline-flex;align-items:center;gap:4px;padding:2.5px 8px;border-radius:999px;font-size:9.6px;font-weight:900;white-space:nowrap}
      .mgl-conf-pill.confirmed{background:#065f46;color:#d1fae5;border:1.2px solid #10b981}
      .mgl-conf-pill.disputed{background:#78350f;color:#fef08a;border:1.2px solid #f59e0b}
      .mgl-conf-pill.sched{background:#1e3a8a;color:#dbeafe;border:1.2px solid #38bdf8}
      .mgl-att-box{background:#0f1f3d;border:1.5px solid #38bdf8;border-radius:12px;padding:9px;display:grid;gap:7px}
      .mgl-att-thumb{width:100%;max-height:170px;object-fit:contain;border-radius:9px;background:#ffffff;border:1.5px solid #94a3b8;cursor:pointer}
      .mgl-rec-grid{display:grid;grid-template-columns:1fr 1fr;gap:6px}
      .mgl-rec-card{background:#0f1f3d;border:1.4px solid #334e7d;border-radius:11px;padding:8px 9px;display:grid;gap:2px}
      .mgl-rec-card small{font-size:9.6px;font-weight:900;color:#bae6fd}
      .mgl-rec-card b{font-size:13.5px;font-weight:900;font-family:Outfit,Cairo,monospace;color:#ffffff}
      .mgl-spark-box{background:#0b172e;border:1.5px solid #38bdf8;border-radius:13px;padding:9px 10px;display:grid;gap:6px}

      html[data-theme-mode="light"] .mgwa-sheet,html[data-mode="light"] .mgwa-sheet{background:#ffffff!important;color:#090d16!important}
      html[data-theme-mode="light"] .mgsh-mode,html[data-mode="light"] .mgsh-mode{background:#f8fafc!important;color:#090d16!important;border-color:#94a3b8!important}
      html[data-theme-mode="light"] .mgsh-mode .sub,html[data-mode="light"] .mgsh-mode .sub{color:#0369a1!important}
      html[data-theme-mode="light"] .mgsh-mode.active,html[data-mode="light"] .mgsh-mode.active{background:linear-gradient(135deg,#065f46,#08205b)!important;color:#ffffff!important;border-color:#f59e0b!important}
      html[data-theme-mode="light"] .mgsh-mode.active .sub,html[data-mode="light"] .mgsh-mode.active .sub{color:#fde047!important}
      html[data-theme-mode="light"] .mgsh-ch-save,html[data-mode="light"] .mgsh-ch-save,
      html[data-theme-mode="light"] .mgsh-ch-copy,html[data-mode="light"] .mgsh-ch-copy{background:#e2e8f0!important;color:#090d16!important;border-color:#64748b!important}
      html[data-theme-mode="light"] .mgl-aging-card,html[data-mode="light"] .mgl-aging-card,
      html[data-theme-mode="light"] .mgl-spark-box,html[data-mode="light"] .mgl-spark-box,
      html[data-theme-mode="light"] .mgl-att-box,html[data-mode="light"] .mgl-att-box{background:#ffffff!important;color:#090d16!important;border-color:#08205b!important}
      html[data-theme-mode="light"] .mgl-aging-hd,html[data-mode="light"] .mgl-aging-hd{color:#08205b!important}
      html[data-theme-mode="light"] .mgl-ag-box,html[data-mode="light"] .mgl-ag-box,
      html[data-theme-mode="light"] .mgl-rec-card,html[data-mode="light"] .mgl-rec-card{background:#f8fafc!important;border-color:#94a3b8!important}
      html[data-theme-mode="light"] .mgl-ag-box small,html[data-mode="light"] .mgl-ag-box small,
      html[data-theme-mode="light"] .mgl-ag-box b,html[data-mode="light"] .mgl-ag-box b,
      html[data-theme-mode="light"] .mgl-cr-row,html[data-mode="light"] .mgl-cr-row,
      html[data-theme-mode="light"] .mgl-rec-card b,html[data-mode="light"] .mgl-rec-card b{color:#090d16!important}
      html[data-theme-mode="light"] .mgl-ag-box span,html[data-mode="light"] .mgl-ag-box span,
      html[data-theme-mode="light"] .mgl-rec-card small,html[data-mode="light"] .mgl-rec-card small{color:#0369a1!important}
      html[data-theme-mode="light"] .mgl-conf-pill.confirmed,html[data-mode="light"] .mgl-conf-pill.confirmed{background:#dcfce7!important;color:#065f46!important}
      html[data-theme-mode="light"] .mgl-conf-pill.disputed,html[data-mode="light"] .mgl-conf-pill.disputed{background:#fef3c7!important;color:#78350f!important}
      html[data-theme-mode="light"] .mgl-conf-pill.sched,html[data-mode="light"] .mgl-conf-pill.sched{background:#dbeafe!important;color:#08205b!important}
    `;
    document.head.appendChild(s);
  }

  function filterMovementsByDate(movs) {
    if (!Array.isArray(movs) || st.datePreset === 'ALL') return movs || [];
    const today = new Date().toISOString().slice(0, 10);
    let from = st.dateFrom || '';
    let to = st.dateTo || '9999-12-31';
    if (st.datePreset === 'TODAY') { from = today; to = today; }
    else if (st.datePreset === 'WEEK') { const d = new Date(); d.setDate(d.getDate() - 7); from = d.toISOString().slice(0, 10); to = today; }
    else if (st.datePreset === 'MONTH') { from = today.slice(0, 7) + '-01'; to = today; }
    else if (st.datePreset === 'YEAR') { from = today.slice(0, 4) + '-01-01'; to = today; }
    return movs.filter((m) => {
      if (m.type === 'opening') return true;
      const dt = String(m.date || '').slice(0, 10);
      if (from && dt < from) return false;
      if (to && dt > to) return false;
      return true;
    });
  }

  function fmtAccountSignAmt(a) {
    // Red (−) = debit (مطلوب / عليه), Green (+) = credit (له), Gray = zero
    const isDr = a.nature === 'debit';
    const isCr = a.nature === 'credit';
    const sign = isDr ? '−' : (isCr ? '+' : '');
    const cls = isDr ? 'mgl-bal-dr' : (isCr ? 'mgl-bal-cr' : 'mgl-bal-zr');
    const sdgTxt = `${sign}${fmtSdg(a.absSdg)}`;
    const usdTxt = `${sign}${fmtUsd(a.absUsd)}`;
    if (st.currency === 'SDG') return `<div class="mgl-acc-amts ${cls}"><span class="mgl-acc-sdg">${sdgTxt}</span></div>`;
    if (st.currency === 'USD') return `<div class="mgl-acc-amts ${cls}"><span class="mgl-acc-sdg">${usdTxt}</span></div>`;
    return `<div class="mgl-acc-amts ${cls}"><span class="mgl-acc-sdg">${sdgTxt}</span><span class="mgl-acc-usd">${usdTxt}</span></div>`;
  }

  function renderBalancesView(allAccounts) {
    const q = normAr(st.search);
    const filtered = allAccounts.filter((a) => {
      if (st.category !== 'ALL' && a.cat !== st.category) return false;
      if (q && !normAr(`${a.name} ${a.code} ${a.phone}`).includes(q)) return false;
      return true;
    });

    const totDebitSdg = filtered.reduce((s, a) => s + (a.signedSdg > 0 ? a.signedSdg : 0), 0);
    const totCreditSdg = filtered.reduce((s, a) => s + (a.signedSdg < 0 ? Math.abs(a.signedSdg) : 0), 0);
    const liqSdg = allAccounts.filter(a => a.cat === 'bank' || a.cat === 'safe').reduce((s, a) => s + a.signedSdg, 0);

    // Compact summary strip (scrolls smoothly up out of view as you read accounts!)
    const kpis = `
      <div class="mgl-kpi-row">
        <div class="mgl-kpi" style="border-color:rgba(244,63,94,.42)"><small class="mgl-bal-dr">مطلوب (−)</small><div class="mgl-bal-dr">${fmtCur(totDebitSdg)}</div></div>
        <div class="mgl-kpi" style="border-color:rgba(16,185,129,.42)"><small class="mgl-bal-cr">لهم (+)</small><div class="mgl-bal-cr">${fmtCur(totCreditSdg)}</div></div>
        <div class="mgl-kpi" style="border-color:rgba(56,189,248,.42)"><small style="color:#38bdf8">السيولة</small>${fmtCur(liqSdg)}</div>
      </div>`;

    // Text-only single-line categories (الكل | العملاء | الموردون | البنوك | الخزن) + slim search inside 25% auto-hide top deck
    const topBar = `
      <div class="mgl-cat-bar" role="tablist">
        ${[['ALL', 'الكل'], ['customer', 'العملاء'], ['vendor', 'الموردون'], ['bank', 'البنوك'], ['safe', 'الخزن']].map(([k, l]) =>
          `<button type="button" class="mgl-cat-pill ${st.category === k ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setCategory('${k}')">${l}</button>`
        ).join('')}
      </div>
      <div style="display:flex;gap:4px;align-items:center">
        <div class="mgl-srch-wrap">
          <input type="search" id="mglBalSearchInp" class="mgl-inp" style="height:29px;padding-left:28px" value="${esc(st.search)}" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" oninput="window.MgMobileLedgerPro2027.setSearch(this.value)" placeholder="ابحث بالاسم (مثل: محمد علي) أو الكود أو الهاتف...">
          <button type="button" id="mglBalSearchClr" class="mgl-srch-clr ${st.search ? 'show' : ''}" onclick="window.MgMobileLedgerPro2027.clearSearch()" aria-label="مسح البحث">✕</button>
        </div>
        <button type="button" class="mgl-flt-btn" onclick="window.MgMobileLedgerPro2027.toggleView()" title="${st.view === 'cards' ? 'عرض جدول' : 'عرض بطاقات'}">${st.view === 'cards' ? SVG_ICO.table : SVG_ICO.cards}</button>
      </div>`;

    let body = '';
    if (!filtered.length) {
      body = `<div class="mgl-card" style="text-align:center;padding:24px;opacity:.8">لا توجد حسابات مطابقة للبحث.</div>`;
    } else if (st.view === 'table') {
      body = `<div class="mgl-tbl-wrap"><table class="mgl-tbl">
        <thead><tr><th>الحساب</th><th style="text-align:left">الرصيد (ج.س / $)</th><th style="width:36px;text-align:center"></th></tr></thead>
        <tbody>${filtered.map((a) => `<tr style="cursor:pointer" onclick="window.MgMobileLedgerPro2027.openLedger('${esc(a.id)}')">
          <td><div style="font-weight:900">${esc(a.name)}</div><div style="font-size:9.3px;opacity:.68">${esc(a.code)}${a.movements.length ? ' • ' + a.movements.length + ' حركة' : ''}</div></td>
          <td style="text-align:left">${fmtAccountSignAmt(a)}</td>
          <td style="text-align:center"><button type="button" class="mgl-act-ico mgl-act-wa" onclick="event.stopPropagation();window.MgMobileLedgerPro2027.shareAccountWhatsApp('${esc(a.id)}')" title="واتساب">${SVG_ICO.wa}</button></td>
        </tr>`).join('')}</tbody>
      </table></div>`;
    } else {
      body = `<div class="mgl-acc-list">${filtered.map((a) => {
        const cls = a.nature === 'debit' ? 'is-debit' : (a.nature === 'credit' ? 'is-credit' : '');
        return `<div class="mgl-acc-row ${cls}" onclick="window.MgMobileLedgerPro2027.openLedger('${esc(a.id)}')">
          <div class="mgl-acc-info">
            <div class="mgl-acc-nm">${esc(a.name)}</div>
            <div class="mgl-acc-meta">${esc(a.code)}${a.phone ? ' • ' + esc(a.phone) : ''}${a.movements.length ? ' • ' + a.movements.length + ' حركة' : ''}</div>
          </div>
          <div class="mgl-acc-right">
            ${fmtAccountSignAmt(a)}
            <button type="button" class="mgl-act-ico mgl-act-wa" onclick="event.stopPropagation();window.MgMobileLedgerPro2027.shareAccountWhatsApp('${esc(a.id)}')" title="إرسال عبر واتساب" aria-label="واتساب">${SVG_ICO.wa}</button>
          </div>
        </div>`;
      }).join('')}</div>`;
    }
    return { topBar, body: kpis + body };
  }

  const fmtNumSdg = (v) => Math.round(Math.abs(num(v))).toLocaleString('en-US');
  const fmtNumUsd = (v) => Math.abs(num(v)).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const fmtSignedSdg = (v) => (num(v) < -0.005 ? '−' : (num(v) > 0.005 ? '' : '')) + fmtNumSdg(v);
  const fmtSignedUsd = (v) => (num(v) < -0.005 ? '−$' : '$') + fmtNumUsd(v);
  const balTagAr = (v) => (num(v) > 0.005 ? 'مدين' : (num(v) < -0.005 ? 'دائن' : 'متزن'));

  function resolveRowParties(m, acc, dSdg, cSdg) {
    const accName = String((acc && acc.name) || 'الحساب').trim();
    const explicitFrom = String(m.fromParty || m.fromAccount || m.from || '').trim();
    const explicitTo = String(m.toParty || m.toAccount || m.to || '').trim();
    if (explicitFrom && explicitTo) return { fromParty: explicitFrom, toParty: explicitTo };
    const t = String(m.type || 'entry');
    if (t === 'opening') return { fromParty: explicitFrom || 'الرصيد المرحّل من الفترة السابقة', toParty: explicitTo || accName };
    if (t === 'invoice') return { fromParty: explicitFrom || 'حساب المبيعات / المستودع', toParty: explicitTo || accName };
    if (t === 'receipt') return { fromParty: explicitFrom || accName, toParty: explicitTo || 'الخزينة / البنك' };
    if (t === 'purchase') return { fromParty: explicitFrom || accName, toParty: explicitTo || 'حساب المشتريات / المستودع' };
    if (t === 'payment') return { fromParty: explicitFrom || 'الخزينة / البنك', toParty: explicitTo || accName };
    if (t === 'sales_return') return { fromParty: explicitFrom || accName, toParty: explicitTo || 'حساب مرتجع المبيعات' };
    if (t === 'purchase_return') return { fromParty: explicitFrom || 'حساب مرتجع المشتريات', toParty: explicitTo || accName };
    if (t === 'journal') return { fromParty: explicitFrom || (dSdg >= cSdg ? 'قيد يومية عام' : accName), toParty: explicitTo || (dSdg >= cSdg ? accName : 'قيد يومية عام') };
    return {
      fromParty: explicitFrom || (cSdg > dSdg ? accName : 'الحساب المقابل'),
      toParty: explicitTo || (cSdg > dSdg ? 'الحساب المقابل' : accName)
    };
  }

  /**
   * Pure Dual-Currency Ledger Row Normalizer (computes historical USD rate per row + Local/Foreign running balances + Parties + FX Revaluation).
   */
  function normalizeLedgerRows(movs, fallbackRate, acc) {
    const baseR = num(fallbackRate) > 1 ? num(fallbackRate) : getRate();
    const sorted = (Array.isArray(movs) ? movs.slice() : []).sort((a, b) => {
      if ((a && a.type) === 'opening' && (b && b.type) !== 'opening') return -1;
      if ((b && b.type) === 'opening' && (a && a.type) !== 'opening') return 1;
      return String((a && a.date) || '').localeCompare(String((b && b.date) || ''));
    });

    let runSdg = 0, runUsd = 0;
    let openSdg = 0, openUsd = 0;
    let totDebitSdg = 0, totCreditSdg = 0, totDebitUsd = 0, totCreditUsd = 0;
    let rateSum = 0, rateCnt = 0;

    const rows = sorted.map((m) => {
      const txRate = (num(m.rate || m.exchangeRate || m.usdRate) > 1 && num(m.rate || m.exchangeRate || m.usdRate) < 200000)
        ? num(m.rate || m.exchangeRate || m.usdRate)
        : baseR;
      const dSdg = m.debitSdg !== undefined ? num(m.debitSdg) : (num(m.debitUsd) * txRate);
      const cSdg = m.creditSdg !== undefined ? num(m.creditSdg) : (num(m.creditUsd) * txRate);
      const dUsd = m.debitUsd !== undefined ? num(m.debitUsd) : (dSdg / Math.max(1, txRate));
      const cUsd = m.creditUsd !== undefined ? num(m.creditUsd) : (cSdg / Math.max(1, txRate));

      runSdg = Math.round((runSdg + (dSdg - cSdg)) * 100) / 100;
      runUsd = Math.round((runUsd + (dUsd - cUsd)) * 100) / 100;

      if (m.type === 'opening') {
        openSdg += (dSdg - cSdg);
        openUsd += (dUsd - cUsd);
      } else {
        totDebitSdg += dSdg;
        totCreditSdg += cSdg;
        totDebitUsd += dUsd;
        totCreditUsd += cUsd;
      }
      rateSum += txRate;
      rateCnt++;

      const rawDate = String(m.date || '').slice(0, 10);
      const refStr = String(m.ref || '').trim();
      const typeLbl = String(m.typeLabel || (m.type === 'opening' ? 'رصيد افتتاحي' : 'قيد أستاذ')).trim();
      const rawDesc = String(m.desc || m.description || '').trim();
      const fullDesc = rawDesc || (refStr ? `${typeLbl} رقم #${refStr}` : typeLbl);
      const parties = resolveRowParties(m, acc, dSdg, cSdg);

      const attUrl = String(m.attachment || m.attachmentUrl || m.receiptImage || m.receipt_image || m.bankakImage || m.imageUrl || m.image || '').trim();
      const txKey = `${refStr || typeLbl}|${rawDate || 'op'}|${Math.round(dSdg)}|${Math.round(cSdg)}`;

      return {
        date: (m.type === 'opening' || rawDate === '0000-00-00' || !rawDate) ? 'افتتاحي' : rawDate,
        rawDate,
        ref: refStr,
        txKey,
        attachment: attUrl,
        type: String(m.type || 'entry'),
        typeLabel: typeLbl,
        desc: fullDesc,
        fromParty: parties.fromParty,
        toParty: parties.toParty,
        rate: Math.round(txRate * 100) / 100,
        debitSdg: Math.round(dSdg * 100) / 100,
        creditSdg: Math.round(cSdg * 100) / 100,
        runningSdg: runSdg,
        debitUsd: Math.round(dUsd * 100) / 100,
        creditUsd: Math.round(cUsd * 100) / 100,
        runningUsd: runUsd
      };
    });

    const revaluedCloseSdg = Math.round((runUsd * baseR) * 100) / 100;
    const fxRevalDiffSdg = Math.round((revaluedCloseSdg - runSdg) * 100) / 100;

    return {
      rows,
      summary: {
        openSdg: Math.round(openSdg * 100) / 100,
        openUsd: Math.round(openUsd * 100) / 100,
        totDebitSdg: Math.round(totDebitSdg * 100) / 100,
        totCreditSdg: Math.round(totCreditSdg * 100) / 100,
        totDebitUsd: Math.round(totDebitUsd * 100) / 100,
        totCreditUsd: Math.round(totCreditUsd * 100) / 100,
        closeSdg: runSdg,
        closeUsd: runUsd,
        revaluedCloseSdg,
        fxRevalDiffSdg,
        avgRate: rateCnt > 0 ? Math.round((rateSum / rateCnt) * 100) / 100 : baseR
      }
    };
  }

  /**
   * Curated 6-Model Executive General Ledger Registry (Zero Redundancy, WCAG AAA Ultra-High Contrast):
   *  1. tpl_01: ⚡ الميزان الذكي المدمج (4 أعمدة بالألوان — التقرير الأساسي الرائد)
   *  2. tpl_02: 👑 الملكي الكحلي الشامل الموحّد (يدمج #4 + #5 + #6 + #7)
   *  3. tpl_03: 🖤 الأسود والذهبي VIP (الفخامة التنفيذية)
   *  4. tpl_04: 🤍 الأبيض النهاري الرسمي فائق الوضوح
   *  5. tpl_05: 🛡️ بطاقات التدقيق التنفيذي وفروقات الصرف (يدمج #1 + #2 + #9 + #13 + #16)
   *  6. tpl_06: 🦓 الزيبرا المحاسبي المضغوط (طابقان بالتظليل المتناوب)
   */
  const REPORT_ORDINALS_AR = [
    'التقرير الأول', 'التقرير الثاني', 'التقرير الثالث',
    'التقرير الرابع', 'التقرير الخامس', 'التقرير السادس'
  ];

  const LEGACY_TPL_MAP = {
    swiss_bridge: 'tpl_01',
    private_fintech: 'tpl_05',
    classic_matrix: 'tpl_06',
    royal_comprehensive: 'tpl_02',
    royal_statement_v2: 'tpl_02',
    royal_top_balance: 'tpl_02',
    royal_gold_column: 'tpl_02',
    sudan_official: 'tpl_02',
    obsidian_gold_vip: 'tpl_03',
    vip_gold: 'tpl_03',
    royal_stacked_report: 'tpl_05',
    crystal_clarity_white: 'tpl_04',
    mfx_m11_executive: 'tpl_01',
    mfx_m12_switcher: 'tpl_01',
    mfx_m13_dual_wings: 'tpl_05',
    mfx_m14_zebra_grid: 'tpl_06',
    mfx_m15_modern_clean: 'tpl_01',
    mfx_m16_fx_reval: 'tpl_05',
    mobile_fx_11: 'tpl_01',
    mobile_fx_12: 'tpl_01',
    mobile_fx_13: 'tpl_05',
    mobile_fx_14: 'tpl_06',
    mobile_fx_15: 'tpl_01',
    mobile_fx_16: 'tpl_05',
    tpl_07: 'tpl_02',
    tpl_08: 'tpl_03',
    tpl_09: 'tpl_05',
    tpl_10: 'tpl_04',
    tpl_11: 'tpl_01',
    tpl_12: 'tpl_01',
    tpl_13: 'tpl_05',
    tpl_14: 'tpl_06',
    tpl_15: 'tpl_01',
    tpl_16: 'tpl_05'
  };

  function reportOrdinalLabel(num) {
    const idx = Math.max(0, Number(num || 1) - 1);
    return REPORT_ORDINALS_AR[idx] || (`التقرير (${num})`);
  }

  function govAuthHeaders(isJson = false) {
    const tok = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || localStorage.getItem('erp_token') || '';
    const tid = resolveCurrentTid();
    const h = { Accept: 'application/json' };
    if (isJson) h['Content-Type'] = 'application/json';
    if (tok) h['Authorization'] = 'Bearer ' + tok;
    if (tid) h['X-Tenant-Id'] = tid;
    return h;
  }

  function buildLiveVerifyUrl(sigCode) {
    try {
      const origin = (typeof window !== 'undefined' && window.location && /^https?:/i.test(window.location.origin)) ? window.location.origin : '';
      const path = (typeof window !== 'undefined' && window.location && window.location.pathname) ? window.location.pathname.replace(/[^/]*$/, '') : '/';
      return `${origin}${path}verify_statement.php?sig=${encodeURIComponent(sigCode)}`;
    } catch (_) {
      return `verify_statement.php?sig=${encodeURIComponent(sigCode)}`;
    }
  }

  function readScopedJson(key, fallback) {
    try {
      const tid = resolveCurrentTid();
      const raw = localStorage.getItem((tid ? 'tenant_' + tid + '_' : '') + key);
      return raw ? JSON.parse(raw) : fallback;
    } catch (_) { return fallback; }
  }

  function writeScopedJson(key, val) {
    try {
      const tid = resolveCurrentTid();
      localStorage.setItem((tid ? 'tenant_' + tid + '_' : '') + key, JSON.stringify(val));
    } catch (_) {}
  }

  function computeStatementSeal(acc, summary, rowsCount) {
    const co = getCompanyTitleSafe();
    let issuer = 'الإدارة المالية';
    try {
      const u = JSON.parse(localStorage.getItem('user') || '{}');
      issuer = u.full_name || u.name || u.username || issuer;
    } catch (_) {}
    const now = new Date();
    const ts = now.toISOString().replace('T', ' ').slice(0, 16);
    const raw = `${co}|${acc.id}|${acc.code}|${Math.round(summary.closeSdg)}|${Math.round(summary.closeUsd * 100)}|${rowsCount}|${ts.slice(0, 10)}`;
    let h = 2166136261;
    for (let i = 0; i < raw.length; i++) {
      h ^= raw.charCodeAt(i);
      h = Math.imul(h, 16777619);
    }
    const hex = (h >>> 0).toString(16).toUpperCase().padStart(8, '0');
    const code = `SIG-${hex.slice(0, 4)}-${hex.slice(4, 8)}`;
    return { code, issuer, ts, company: co, verifyUrl: buildLiveVerifyUrl(code) };
  }

  function registerStatementSealLive(acc, summary, rowsCount, periodLabel) {
    const seal = computeStatementSeal(acc, summary, rowsCount);
    if (typeof fetch !== 'function' || navigator.onLine === false) return Promise.resolve(seal);
    return fetch('api/statement_governance.php?action=register_seal', {
      method: 'POST',
      credentials: 'same-origin',
      headers: govAuthHeaders(true),
      body: JSON.stringify({
        sig_code: seal.code,
        account_id: acc.id,
        account_code: acc.code,
        account_name: acc.name,
        company_name: seal.company,
        issuer_name: seal.issuer,
        signed_sdg: acc.signedSdg,
        signed_usd: acc.signedUsd,
        nature_txt: acc.natureTxt,
        rows_count: rowsCount,
        fx_rate: getRate(),
        period_label: periodLabel || 'كل الفترات',
        issued_at: seal.ts
      })
    }).then(r => r.json()).then(j => {
      if (j && j.success && j.verify_url) seal.verifyUrl = j.verify_url;
      return seal;
    }).catch(() => seal);
  }

  function getCachedAccountGov(accId) {
    const id = String(accId || '');
    if (!id) return null;
    if (st.govStatusMap[id] !== undefined) return st.govStatusMap[id];
    const all = readScopedJson(LS_GOV_CACHE, {});
    return all[id] || null;
  }

  function getCachedAccountSched(accId) {
    const id = String(accId || '');
    if (!id) return null;
    if (st.schedMap[id] !== undefined) return st.schedMap[id];
    const all = readScopedJson(LS_AUTO_SCHED, {});
    return all[id] || null;
  }

  function resolveRowAttachment(accId, row) {
    if (!row) return null;
    if (row.attachment) return { url: row.attachment, mime: /\.pdf(\?|$)/i.test(row.attachment) ? 'application/pdf' : 'image/jpeg' };
    const id = String(accId || '');
    const map = st.attMap[id] || readScopedJson(LS_ATT_CACHE, {})[id] || {};
    const hit = (row.txKey && map[row.txKey]) || (row.ref && map[row.ref]);
    if (!hit) return null;
    return typeof hit === 'string' ? { url: hit, mime: 'image/jpeg' } : hit;
  }

  function fetchAccountGovernanceStatus(accId, force = false) {
    const id = String(accId || '');
    if (!id || typeof fetch !== 'function' || navigator.onLine === false) return;
    const last = st.govFetchedFor[id] || 0;
    if (!force && (Date.now() - last) < 25000) return;
    st.govFetchedFor[id] = Date.now();
    fetch(`api/statement_governance.php?action=account_status&account_id=${encodeURIComponent(id)}&_t=${Date.now()}`, {
      credentials: 'same-origin',
      headers: govAuthHeaders(false)
    }).then(r => r.json()).then((j) => {
      if (!j || !j.success) return;
      const prevSeal = JSON.stringify(st.govStatusMap[id] || null);
      const prevSched = JSON.stringify(st.schedMap[id] || null);
      st.govStatusMap[id] = j.latest_seal || null;
      st.schedMap[id] = j.schedule || null;
      st.attMap[id] = j.attachments || {};
      const gAll = readScopedJson(LS_GOV_CACHE, {}); gAll[id] = st.govStatusMap[id]; writeScopedJson(LS_GOV_CACHE, gAll);
      const sAll = readScopedJson(LS_AUTO_SCHED, {}); sAll[id] = st.schedMap[id]; writeScopedJson(LS_AUTO_SCHED, sAll);
      const aAll = readScopedJson(LS_ATT_CACHE, {}); aAll[id] = st.attMap[id]; writeScopedJson(LS_ATT_CACHE, aAll);
      if (st.mode === 'ledger' && st.selectedId === id && (prevSeal !== JSON.stringify(st.govStatusMap[id]) || prevSched !== JSON.stringify(st.schedMap[id]))) {
        updateBodyOnly();
      }
    }).catch(() => {});
  }

  function computeNextScheduleDate(freq) {
    const d = new Date();
    if (freq === 'weekly_thu') {
      const diff = (4 - d.getDay() + 7) % 7 || 7;
      d.setDate(d.getDate() + diff);
      return d.toISOString().slice(0, 10);
    }
    if (freq === 'weekly_sat') {
      const diff = (6 - d.getDay() + 7) % 7 || 7;
      d.setDate(d.getDate() + diff);
      return d.toISOString().slice(0, 10);
    }
    if (freq === 'monthly_end') {
      const last = new Date(d.getFullYear(), d.getMonth() + 1, 0);
      return last.toISOString().slice(0, 10);
    }
    if (freq === 'monthly_1') {
      const next1 = new Date(d.getFullYear(), d.getMonth() + 1, 1);
      return next1.toISOString().slice(0, 10);
    }
    return '';
  }

  /**
   * FIFO Aging Buckets (0–30 / 31–60 / 61–90 / +90 days) & Credit Limit Consumption Gauge
   * Rendered directly INSIDE the report body (tpl_01..tpl_06 + A4 + Mobile exports).
   */
  function computeAgingAndCredit(acc, rows, curRate) {
    const todayMs = Date.now();
    const rate = curRate > 1 ? curRate : getRate();
    const debitLots = [];
    let totalCreditSdg = 0;
    (Array.isArray(rows) ? rows : []).forEach((r) => {
      if (r.creditSdg > 0.005) totalCreditSdg += r.creditSdg;
      if (r.debitSdg > 0.005) {
        const ms = (r.rawDate && r.rawDate !== '0000-00-00') ? Date.parse(r.rawDate) : NaN;
        const ageDays = isFinite(ms) ? Math.max(0, Math.floor((todayMs - ms) / 86400000)) : 95;
        debitLots.push({ amt: r.debitSdg, ageDays });
      }
    });
    // FIFO offset oldest debits by total credits
    let remCredit = totalCreditSdg;
    const buckets = { b0: 0, b31: 0, b61: 0, b90: 0 };
    debitLots.forEach((lot) => {
      let unpaid = lot.amt;
      if (remCredit > 0) {
        const used = Math.min(remCredit, unpaid);
        unpaid -= used;
        remCredit -= used;
      }
      if (unpaid <= 0.01) return;
      if (lot.ageDays <= 30) buckets.b0 += unpaid;
      else if (lot.ageDays <= 60) buckets.b31 += unpaid;
      else if (lot.ageDays <= 90) buckets.b61 += unpaid;
      else buckets.b90 += unpaid;
    });

    const totalUnpaid = buckets.b0 + buckets.b31 + buckets.b61 + buckets.b90;
    const pct = (v) => totalUnpaid > 0.01 ? Math.round((v / totalUnpaid) * 100) : 0;

    // Resolve credit limit in SDG (if stored in USD-scale < 200000 while SDG balance is huge, keep clear)
    let limitSdg = num(acc && acc.creditLimit);
    if (limitSdg > 0 && limitSdg < 100000 && Math.abs(num(acc && acc.signedSdg)) > limitSdg * 10 && rate > 100) {
      limitSdg = Math.round(limitSdg * rate);
    }
    const exposureSdg = Math.max(0, num(acc && acc.signedSdg));
    const limitPct = limitSdg > 0 ? Math.round((exposureSdg / limitSdg) * 100) : 0;
    return {
      buckets,
      totalUnpaid,
      p0: pct(buckets.b0),
      p31: pct(buckets.b31),
      p61: pct(buckets.b61),
      p90: pct(buckets.b90),
      limitSdg,
      exposureSdg,
      limitPct,
      rate
    };
  }

  function renderReportAgingCreditBlock(acc, rows, curRate) {
    if (!acc || (acc.cat !== 'customer' && acc.cat !== 'vendor')) return '';
    const ag = computeAgingAndCredit(acc, rows, curRate);
    const fmtBucket = (v) => st.currency === 'USD'
      ? ('$' + fmtNumUsd(v / Math.max(1, ag.rate)))
      : (fmtNumSdg(v) + ' ج.س');

    const limBarHtml = ag.limitSdg > 0 ? (() => {
      const clamped = Math.min(100, ag.limitPct);
      const cls = ag.limitPct >= 95 ? 'over' : (ag.limitPct >= 70 ? 'warn' : 'ok');
      const statusTxt = ag.limitPct > 100 ? `⚠️ تجاوز السقف (${ag.limitPct}%)` : `مستهلك ${ag.limitPct}% من السقف`;
      return `<div class="mgl-cr-wrap">
        <div class="mgl-cr-row">
          <span>🛡️ سقف الائتمان المعتمد: <b style="font-family:Outfit,monospace">${fmtNumSdg(ag.limitSdg)} ج.س</b></span>
          <span style="color:${cls === 'over' ? '#fb7185' : (cls === 'warn' ? '#fbbf24' : '#34d399')}">${statusTxt}</span>
        </div>
        <div class="mgl-cr-track"><div class="mgl-cr-fill ${cls}" style="width:${clamped}%"></div></div>
      </div>`;
    })() : '';

    return `<div class="mgl-aging-card">
      <div class="mgl-aging-hd">
        <span>⏳ أعمار الذمم والتحصيل (Aging Analysis)</span>
        <span style="font-family:Outfit,Cairo,monospace">${ag.totalUnpaid > 1 ? ('المستحق: ' + fmtBucket(ag.totalUnpaid)) : '✓ لا توجد ذمم متأخرة'}</span>
      </div>
      <div class="mgl-aging-bar">
        <div class="mgl-ag-seg mgl-ag-0" style="width:${ag.p0}%"></div>
        <div class="mgl-ag-seg mgl-ag-31" style="width:${ag.p31}%"></div>
        <div class="mgl-ag-seg mgl-ag-61" style="width:${ag.p61}%"></div>
        <div class="mgl-ag-seg mgl-ag-90" style="width:${ag.p90}%"></div>
      </div>
      <div class="mgl-aging-grid">
        <div class="mgl-ag-box b0"><small>0–30 يوم</small><b>${fmtBucket(ag.buckets.b0)}</b><span>${ag.p0}%</span></div>
        <div class="mgl-ag-box b31"><small>31–60 يوم</small><b>${fmtBucket(ag.buckets.b31)}</b><span>${ag.p31}%</span></div>
        <div class="mgl-ag-box b61"><small>61–90 يوم</small><b>${fmtBucket(ag.buckets.b61)}</b><span>${ag.p61}%</span></div>
        <div class="mgl-ag-box b90"><small>+90 يوم</small><b>${fmtBucket(ag.buckets.b90)}</b><span>${ag.p90}%</span></div>
      </div>
      ${limBarHtml}
    </div>`;
  }

  function buildBalanceSparklineSvg(rows) {
    const pts = (Array.isArray(rows) ? rows : []).map(r => num(r.runningSdg));
    if (pts.length < 2) {
      return `<div style="text-align:center;padding:12px;font-size:11px;font-weight:800">يلزم حركتان على الأقل لرسم منحنى اتجاه الرصيد</div>`;
    }
    const w = 320, h = 88, padX = 10, padY = 12;
    const minV = Math.min(...pts);
    const maxV = Math.max(...pts);
    const span = Math.max(1, maxV - minV);
    const coords = pts.map((v, i) => {
      const x = padX + (i / (pts.length - 1)) * (w - padX * 2);
      const y = h - padY - ((v - minV) / span) * (h - padY * 2);
      return [Math.round(x * 10) / 10, Math.round(y * 10) / 10];
    });
    const linePts = coords.map(([x, y]) => `${x},${y}`).join(' ');
    const areaPts = `${padX},${h - padY} ${linePts} ${w - padX},${h - padY}`;
    const startV = pts[0], endV = pts[pts.length - 1];
    const trendingDown = endV < startV;
    const strokeCol = trendingDown ? '#10b981' : (endV > startV ? '#f43f5e' : '#38bdf8');
    const lastPt = coords[coords.length - 1];
    return `<svg viewBox="0 0 ${w} ${h}" width="100%" height="92" style="display:block;overflow:visible">
      <defs>
        <linearGradient id="mgSparkGrad" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="${strokeCol}" stop-opacity="0.38"/>
          <stop offset="100%" stop-color="${strokeCol}" stop-opacity="0.02"/>
        </linearGradient>
      </defs>
      <line x1="${padX}" y1="${padY}" x2="${w - padX}" y2="${padY}" stroke="rgba(148,163,184,.25)" stroke-dasharray="3 3"/>
      <line x1="${padX}" y1="${h / 2}" x2="${w - padX}" y2="${h / 2}" stroke="rgba(148,163,184,.22)" stroke-dasharray="3 3"/>
      <line x1="${padX}" y1="${h - padY}" x2="${w - padX}" y2="${h - padY}" stroke="rgba(148,163,184,.3)"/>
      <polygon points="${areaPts}" fill="url(#mgSparkGrad)"/>
      <polyline points="${linePts}" fill="none" stroke="${strokeCol}" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
      <circle cx="${coords[0][0]}" cy="${coords[0][1]}" r="3.8" fill="#fde047" stroke="#08205b" stroke-width="1.5"/>
      <circle cx="${lastPt[0]}" cy="${lastPt[1]}" r="4.6" fill="${strokeCol}" stroke="#ffffff" stroke-width="1.8"/>
    </svg>`;
  }

  function renderDigitalSealFooter(acc, summary, rowsCount) {
    const seal = computeStatementSeal(acc, summary, rowsCount);
    const gov = getCachedAccountGov(acc.id);
    const confTag = gov && gov.confirm_status === 'confirmed'
      ? ` • <span style="color:#10b981">✅ مصادَق عليه من العميل (${esc(String(gov.confirmed_at || '').slice(0, 10))})</span>`
      : (gov && gov.confirm_status === 'disputed' ? ' • <span style="color:#f59e0b">⚠️ ملاحظة عميل قيد المراجعة</span>' : '');
    return `<div class="mgl-seal-bar">
      <span>🔒 موثّق ذرياً • المُصدِر: <b>${esc(seal.issuer)}</b> • ${esc(seal.ts)}${confTag}</span>
      <span class="mgl-seal-code">${esc(seal.code)}</span>
    </div>`;
  }

  function buildExecutiveInsights(acc, rows, sum, curRate) {
    const todayMs = Date.now();
    let lastDateStr = '';
    let lastCreditDateStr = '';
    rows.forEach((r) => {
      if (r.rawDate && r.rawDate !== '0000-00-00') {
        if (!lastDateStr || r.rawDate > lastDateStr) lastDateStr = r.rawDate;
        if (r.creditSdg > 0.01 && (!lastCreditDateStr || r.rawDate > lastCreditDateStr)) lastCreditDateStr = r.rawDate;
      }
    });
    const daysSince = (dStr) => {
      if (!dStr) return null;
      const ms = Date.parse(dStr);
      if (!isFinite(ms)) return null;
      return Math.max(0, Math.floor((todayMs - ms) / 86400000));
    };
    const daysSincePay = daysSince(lastCreditDateStr);
    const daysSinceMove = daysSince(lastDateStr);
    const payRatio = sum.totDebitSdg > 1 ? Math.min(100, Math.round((sum.totCreditSdg / sum.totDebitSdg) * 100)) : (sum.totCreditSdg > 1 ? 100 : 0);
    const fxDiff = Math.round(num(sum.fxRevalDiffSdg));

    let riskCls = 'ok';
    let riskLabel = '✓ وضع سليم ومستقر';
    if (acc.signedSdg > 1000 && daysSincePay !== null && daysSincePay >= 45) {
      riskCls = 'crit';
      riskLabel = `⚠️ تنبيه وقائي: تأخر سداد (${daysSincePay} يوم)`;
    } else if (acc.signedSdg > 1000 && daysSincePay !== null && daysSincePay >= 25) {
      riskCls = 'warn';
      riskLabel = `⏳ متابعة تحصيل (${daysSincePay} يوم)`;
    } else if (Math.abs(fxDiff) > Math.max(50000, Math.abs(acc.signedSdg) * 0.12)) {
      riskCls = 'warn';
      riskLabel = '💱 فارق صرف ملحوظ';
    }

    const insightParts = [];
    if (daysSincePay !== null) insightParts.push(`آخر سداد: قبل ${daysSincePay} يوم`);
    else if (daysSinceMove !== null) insightParts.push(`آخر حركة: قبل ${daysSinceMove} يوم`);
    if (sum.totDebitSdg > 1) insightParts.push(`نسبة السداد: ${payRatio}%`);
    if (Math.abs(fxDiff) >= 10) insightParts.push(`أثر الصرف: ${fxDiff > 0 ? '+' : '−'}${fmtNumSdg(Math.abs(fxDiff))} ج.س`);

    const dispatchCount = readDispatchLog(acc.id).length;
    return {
      riskCls,
      riskLabel,
      summaryLine: insightParts.length ? insightParts.join(' • ') : `إجمالي الحركات المسجلة: ${rows.length} قيد موثّق`,
      dispatchCount,
      fxDiff,
      curRate
    };
  }

  function renderExecutiveGovStrip(acc, rows, sum, curRate) {
    const ins = buildExecutiveInsights(acc, rows, sum, curRate);
    const gov = getCachedAccountGov(acc.id);
    const sched = getCachedAccountSched(acc.id);
    const todayStr = new Date().toISOString().slice(0, 10);
    const confPill = gov && gov.confirm_status === 'confirmed'
      ? `<span class="mgl-conf-pill confirmed">✅ مصادَق عليه من العميل (${esc(String(gov.confirmed_at || '').slice(0, 10))})</span>`
      : (gov && gov.confirm_status === 'disputed'
        ? `<span class="mgl-conf-pill disputed" onclick="window.MgMobileLedgerPro2027.openGovSealModal('${esc(acc.id)}')" style="cursor:pointer">⚠️ ملاحظة عميل للمراجعة</span>`
        : '');
    const schedDue = sched && sched.freq && sched.freq !== 'off' && sched.next_run_date && sched.next_run_date <= todayStr;
    const schedPill = sched && sched.freq && sched.freq !== 'off'
      ? `<span class="mgl-conf-pill sched" onclick="window.MgMobileLedgerPro2027.openReconciliationAndScheduleModal('${esc(acc.id)}')" style="cursor:pointer">${schedDue ? '⏰ إرسال مجدول مستحق اليوم!' : '⏰ مجدول: ' + esc(sched.next_run_date)}</span>`
      : '';

    return `<div class="mgl-gov-strip">
      <div class="mgl-gov-ai">
        <span>🧠 ${esc(ins.summaryLine)}</span>
        <span class="mgl-gov-risk ${ins.riskCls}">${esc(ins.riskLabel)}</span>
      </div>
      ${(confPill || schedPill) ? `<div style="display:flex;gap:5px;flex-wrap:wrap">${confPill}${schedPill}</div>` : ''}
      <div class="mgl-gov-actions">
        <button type="button" class="mgl-gov-btn seal" onclick="window.MgMobileLedgerPro2027.openGovSealModal('${esc(acc.id)}')">🔐 الختم والمصادقة</button>
        <button type="button" class="mgl-gov-btn" onclick="window.MgMobileLedgerPro2027.openReconciliationAndScheduleModal('${esc(acc.id)}')">📊 التسوية والجدولة</button>
        <button type="button" class="mgl-gov-btn" onclick="window.MgMobileLedgerPro2027.openDispatchAuditModal('${esc(acc.id)}')">📜 السجل (${ins.dispatchCount})</button>
        <button type="button" class="mgl-gov-btn" onclick="window.MgMobileLedgerPro2027.openWhatsAppSheet('${esc(acc.id)}')">📤 مشاركة</button>
      </div>
    </div>`;
  }

  const LEDGER_TEMPLATES = [
    {
      id: 'smart_4col_ledger',
      codeId: 'tpl_01',
      num: 1,
      group: 'core',
      badge: 'الأساسي • 4 أعمدة',
      swatch: ['#08205b', '#10b981', '#f43f5e', '#fde047'],
      icon: '⚡',
      shortName: 'الميزان الذكي المدمج (4 أعمدة)',
      name: 'التقرير الأول: الميزان الذكي المدمج (4 أعمدة بالألوان — الأساسي الشافي)',
      school: 'التاريخ وسعر الصرف فوق + البيان كاملاً + 4 أعمدة فقط (معاملة محلي/أجنبي ملوّنة + رصيد محلي/أجنبي)',
      subtitle: '4 أعمدة بالألوان (+ له / − عليه) بلا سكرول',
      hasOwnHero: false,
      printTheme: 'royal_navy',
      render(ctx) {
        const { rows, summary } = ctx;
        const cur = ctx.currency || 'BOTH';
        const showSdg = cur !== 'USD';
        const showUsd = cur !== 'SDG';
        const isBoth = cur === 'BOTH';
        const fitCls = (s) => (String(s || '').length >= 11 ? 'lg' : '');

        const headBar = `<div class="mgl-4c-headbar ${isBoth ? '' : 'single-cur'}">
          ${showSdg ? '<div>معاملة محلي<br><span style="color:#fde047;font-size:8.6px">(ج.س)</span></div>' : ''}
          ${showUsd ? '<div>معاملة أجنبي<br><span style="color:#7dd3fc;font-size:8.6px">($ USD)</span></div>' : ''}
          ${showSdg ? '<div>رصيد محلي<br><span style="color:#fde047;font-size:8.6px">(ج.س)</span></div>' : ''}
          ${showUsd ? '<div>رصيد أجنبي<br><span style="color:#7dd3fc;font-size:8.6px">($ USD)</span></div>' : ''}
        </div>
        <div class="mgl-4c-legend">
          <span class="mgl-4c-vcr">▲ + أخضر = له (دائن)</span>
          <span class="mgl-4c-vdr">▼ − أحمر = عليه (مدين)</span>
          <span style="font-size:9.3px">👆 اضغط أي حركة للتفاصيل</span>
        </div>`;

        const cardsHtml = rows.map((row, idx) => {
          const isOpen = row.type === 'opening';
          const isCr = row.creditSdg > row.debitSdg + 0.005 || (row.creditUsd > row.debitUsd + 0.005 && row.debitSdg <= 0.005);
          const isDr = !isCr && (row.debitSdg > 0.005 || row.debitUsd > 0.005);
          const cardCls = isOpen ? 'is-op' : (isCr ? 'is-cr' : (isDr ? 'is-dr' : ''));
          const mvCellCls = isCr ? 'mv-cr' : (isDr ? 'mv-dr' : '');
          const mvValCls = isCr ? 'mgl-4c-vcr' : (isDr ? 'mgl-4c-vdr' : '');
          const mvBadge = isCr
            ? '<span class="mgl-4c-badge cr">+ له</span>'
            : (isDr ? '<span class="mgl-4c-badge dr">− عليه</span>' : '<span class="mgl-4c-badge bs">قيد</span>');

          const mvSdgAmt = isCr ? row.creditSdg : row.debitSdg;
          const mvUsdAmt = isCr ? row.creditUsd : row.debitUsd;
          const mvSdgTxt = mvSdgAmt > 0.005 ? ((isCr ? '+' : '−') + fmtNumSdg(mvSdgAmt)) : '—';
          const mvUsdTxt = mvUsdAmt > 0.005 ? ((isCr ? '+$' : '−$') + fmtNumUsd(mvUsdAmt)) : '—';
          const balSdgTxt = fmtSignedSdg(row.runningSdg);
          const balUsdTxt = fmtSignedUsd(row.runningUsd);
          const balSdgTag = row.runningSdg > 0.005 ? 'عليه' : (row.runningSdg < -0.005 ? 'له' : 'متزن');
          const balUsdTag = row.runningUsd > 0.005 ? 'عليه' : (row.runningUsd < -0.005 ? 'له' : 'متزن');
          const showParties = row.fromParty && row.toParty && row.fromParty !== row.toParty;

          return `<div class="mgl-4c-card ${cardCls}" onclick="window.MgMobileLedgerPro2027.openRowDrillDown(${idx})">
            <div class="mgl-4c-crown">
              <div class="mgl-4c-dt">
                <span>📅 ${esc(row.date)}</span>
                ${row.ref ? `<span class="mgl-4c-ref">#${esc(row.ref)}</span>` : `<span class="mgl-4c-ref">${esc(row.typeLabel)}</span>`}
              </div>
              <span class="mgl-4c-fx">💱 الصرف: ${Math.round(row.rate).toLocaleString('en-US')}</span>
            </div>
            <div class="mgl-4c-narr">
              <div class="mgl-4c-desc">${esc(row.desc)}</div>
              ${showParties ? `<div class="mgl-4c-party">من: <b>${esc(row.fromParty)}</b> ⬅ إلى: <b>${esc(row.toParty)}</b></div>` : ''}
            </div>
            <div class="mgl-4c-grid ${isBoth ? '' : 'single-cur'}">
              ${showSdg ? `<div class="mgl-4c-cell ${mvCellCls}">
                <span class="mgl-4c-clbl">معاملة محلي</span>
                <span class="mgl-4c-val ${mvValCls} ${fitCls(mvSdgTxt)}">${mvSdgTxt}</span>
                ${mvBadge}
              </div>` : ''}
              ${showUsd ? `<div class="mgl-4c-cell ${mvCellCls}">
                <span class="mgl-4c-clbl">معاملة أجنبي</span>
                <span class="mgl-4c-val ${mvValCls} ${fitCls(mvUsdTxt)}">${mvUsdTxt}</span>
                ${mvBadge}
              </div>` : ''}
              ${showSdg ? `<div class="mgl-4c-cell bal-s">
                <span class="mgl-4c-clbl">رصيد محلي</span>
                <span class="mgl-4c-val mgl-4c-vbs ${fitCls(balSdgTxt)}">${balSdgTxt}</span>
                <span class="mgl-4c-badge bs">${balSdgTag}</span>
              </div>` : ''}
              ${showUsd ? `<div class="mgl-4c-cell bal-u">
                <span class="mgl-4c-clbl">رصيد أجنبي</span>
                <span class="mgl-4c-val mgl-4c-vbu ${fitCls(balUsdTxt)}">${balUsdTxt}</span>
                <span class="mgl-4c-badge bu">${balUsdTag}</span>
              </div>` : ''}
            </div>
          </div>`;
        }).join('');

        const diff = Math.round(num(summary.fxRevalDiffSdg));
        const diffLbl = Math.abs(diff) >= 10
          ? `${diff > 0 ? '+' : '−'}${fmtNumSdg(Math.abs(diff))} ج.س (${diff > 0 ? 'فارق ارتفاع صرف' : 'فارق انخفاض صرف'})`
          : '0 ج.س (متطابق تماماً عند السعر الحالي)';

        const footer = `<div class="mgl-4c-foot">
          <div class="mgl-4c-fhd">
            <span>🏁 المطابقة الختامية الشاملة (${rows.length} حركة)</span>
            <span>💱 متوسط الصرف: ${Math.round(summary.avgRate).toLocaleString('en-US')}</span>
          </div>
          <div class="mgl-4c-fgrid ${isBoth ? '' : 'single-cur'}">
            ${showSdg ? `<div class="mgl-4c-fcol">
              <div class="mgl-4c-frow"><span>▲ إجمالي له (محلي)</span><b class="mgl-4c-vcr" style="font-family:Outfit,monospace">+${fmtNumSdg(summary.totCreditSdg)}</b></div>
              <div class="mgl-4c-frow"><span>▼ إجمالي عليه (محلي)</span><b class="mgl-4c-vdr" style="font-family:Outfit,monospace">−${fmtNumSdg(summary.totDebitSdg)}</b></div>
              <div class="mgl-4c-fnet"><span>صافي المحلي (ج.س)</span><b class="mgl-4c-vbs" style="font-family:Outfit,monospace">${fmtSignedSdg(summary.closeSdg)}</b></div>
            </div>` : ''}
            ${showUsd ? `<div class="mgl-4c-fcol">
              <div class="mgl-4c-frow"><span>▲ إجمالي له (أجنبي)</span><b class="mgl-4c-vcr" style="font-family:Outfit,monospace">+$${fmtNumUsd(summary.totCreditUsd)}</b></div>
              <div class="mgl-4c-frow"><span>▼ إجمالي عليه (أجنبي)</span><b class="mgl-4c-vdr" style="font-family:Outfit,monospace">−$${fmtNumUsd(summary.totDebitUsd)}</b></div>
              <div class="mgl-4c-fnet"><span>صافي الأجنبي ($)</span><b class="mgl-4c-vbu" style="font-family:Outfit,monospace">${fmtSignedUsd(summary.closeUsd)}</b></div>
            </div>` : ''}
          </div>
          <div class="mgl-4c-freval">
            <span>⚖️ فرق تقييم العملة IFRS (مقابل ${Math.round(ctx.rate).toLocaleString('en-US')}):</span>
            <span style="font-family:Outfit,Cairo,monospace">${esc(diffLbl)}</span>
          </div>
        </div>${typeof ctx.sealFooterHtml === 'function' ? ctx.sealFooterHtml() : ''}`;

        return `<div class="mgl-4c-shell">${headBar}<div class="mgl-4c-list">${cardsHtml}</div>${footer}</div>`;
      }
    }
  ];

  function findTemplate(idOrCode) {
    const raw = String(idOrCode || '').trim();
    if (!raw) return null;
    const direct = LEDGER_TEMPLATES.find(t => t.id === raw || t.codeId === raw);
    if (direct) return direct;
    const mapped = LEGACY_TPL_MAP[raw];
    if (mapped) return LEDGER_TEMPLATES.find(t => t.codeId === mapped || t.id === mapped) || LEDGER_TEMPLATES[0];
    return null;
  }

  function getActiveTemplate() {
    return findTemplate(st.template) || LEDGER_TEMPLATES[0];
  }

  function cleanShortName(t) {
    return String((t && t.shortName) || '').replace(/^\s*\d+\s*[\.\-\)]\s*/, '').trim() || String((t && t.name) || 'تقرير');
  }

  function renderTemplateSelectorSheet() {
    const activeTpl = getActiveTemplate();
    const sorted = LEDGER_TEMPLATES.slice().sort((a, b) => (a.num || 99) - (b.num || 99));

    return `
      <div id="mglTplSelectorSheet" class="mgl-sel-backdrop" onclick="if(event.target===this)window.MgMobileLedgerPro2027.closeTemplateSelector()">
        <div class="mgl-sel-sheet" role="dialog" aria-modal="true" aria-label="اختيار شكل التقرير">
          <div class="mgl-sel-hdr">
            <div class="mgl-sel-top">
              <div>
                <b style="font-size:13.8px">📑 نخبة تقارير دفتر الأستاذ (${sorted.length} تقارير مصممة للجوال)</b>
                <div style="font-size:10.8px;font-weight:800">المختار حالياً: <b style="color:#fde047">${esc(reportOrdinalLabel(activeTpl.num))} — ${esc(cleanShortName(activeTpl))}</b></div>
              </div>
              <button type="button" class="mgl-ico-btn mgl-ico-close" onclick="window.MgMobileLedgerPro2027.closeTemplateSelector()" aria-label="إغلاق">${SVG_ICO.close}</button>
            </div>
          </div>
          <div class="mgl-sel-list">
            ${sorted.map((t) => {
              const isAct = (t.codeId === activeTpl.codeId || t.id === activeTpl.id);
              const isFx = t.group === 'mobile_fx' || t.codeId === 'tpl_01';
              const numPad = String(t.num || 0).padStart(2, '0');
              const ordLbl = reportOrdinalLabel(t.num);
              const sw = Array.isArray(t.swatch) && t.swatch.length ? t.swatch : ['#08205b', '#10b981', '#f43f5e', '#fde047'];
              return `
                <button type="button" class="mgl-sel-item ${isAct ? 'active' : ''}" data-tpl-code="${esc(t.codeId)}" data-tpl-id="${esc(t.id)}" onclick="window.MgMobileLedgerPro2027.setTemplate('${esc(t.codeId)}')">
                  <div class="mgl-swatches">${sw.map(c => `<span style="background:${c}"></span>`).join('')}</div>
                  <div class="mgl-sel-row1">
                    <div class="mgl-sel-ord">
                      <span class="mgl-sel-num">${numPad}</span>
                      <span>${t.icon}</span>
                      <span>${esc(ordLbl)}</span>
                    </div>
                    ${isAct ? '<span class="mgl-sel-check">✓ المختار</span>' : `<span class="mgl-sel-badge ${isFx ? 'fx' : ''}">${esc(t.badge || t.subtitle)}</span>`}
                  </div>
                  <div class="mgl-sel-name">${esc(cleanShortName(t))}</div>
                  <div class="mgl-sel-sub">${esc(t.subtitle || t.school || '')}</div>
                </button>`;
            }).join('')}
          </div>
        </div>
      </div>`;
  }

  function getLedgerAccountPool(allAccounts) {
    const byCat = allAccounts.filter((a) => st.ledgerCat === 'ALL' || a.cat === st.ledgerCat);
    const base = (byCat.length ? byCat : allAccounts).slice().sort((a, b) => String(a.name || '').localeCompare(String(b.name || ''), 'ar'));
    const aq = normAr(st.ledgerAccSearch);
    if (!aq) return base;
    return base.filter((a) => normAr(`${a.name} ${a.code} ${a.phone}`).includes(aq));
  }

  function buildUnifiedAccountDropItemsHtml(allAccounts) {
    const matches = getLedgerAccountPool(allAccounts);
    const qTxt = st.ledgerAccSearch.trim();
    const headTxt = qTxt ? `نتائج البحث عن «${esc(qTxt)}» (${matches.length})` : `جميع الحسابات (${matches.length} حساب) — اضغط للاختيار`;
    if (!matches.length) {
      return `<div class="mgl-uacc-dhead"><span>${headTxt}</span><button type="button" style="border:none;background:transparent;color:#fde047;font-weight:900;cursor:pointer" onclick="window.MgMobileLedgerPro2027.closeAccountDropdown()">✕</button></div>
        <div style="text-align:center;padding:16px;font-size:12px;font-weight:900">لا توجد حسابات مطابقة لهذا الاسم</div>`;
    }
    return `<div class="mgl-uacc-dhead"><span>${headTxt}</span><button type="button" style="border:none;background:transparent;color:#fde047;font-weight:900;cursor:pointer;font-size:12px" onclick="window.MgMobileLedgerPro2027.closeAccountDropdown()">✕ إغلاق</button></div>` +
      matches.map((a) => {
        const isSel = a.id === st.selectedId;
        return `<button type="button" class="mgl-uacc-item ${isSel ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.pickUnifiedAccount('${esc(a.id)}')">
          <span class="mgl-uacc-inm">${isSel ? '✓ ' : ''}${esc(a.name)}</span>
          <span class="mgl-uacc-tag">${esc(a.catLabel)}</span>
        </button>`;
      }).join('');
  }

  function renderLedgerView(allAccounts) {
    const sortedBase = allAccounts.filter((a) => st.ledgerCat === 'ALL' || a.cat === st.ledgerCat);
    const basePool = sortedBase.length ? sortedBase : allAccounts;
    const acc = basePool.find(a => a.id === st.selectedId) || allAccounts.find(a => a.id === st.selectedId) || basePool[0] || null;
    if (acc && st.selectedId !== acc.id) st.selectedId = acc.id;

    const activeTpl = getActiveTemplate();
    const presetLabels = { ALL: 'كل الفترات', TODAY: 'اليوم', WEEK: 'آخر 7 أيام', MONTH: 'هذا الشهر', YEAR: 'هذا العام', CUSTOM: 'فترة مخصصة' };
    const periodLabel = presetLabels[st.datePreset] || 'كل الفترات';
    const hasExtraFilter = st.ledgerCat !== 'ALL' || !!st.ledgerSearch.trim();

    // 1. Report Format Selector Bar + Filter & Full-View Icons
    const templateTrigger = `
      <div class="mgl-tpl-bar">
        <button type="button" id="mglTplDropdownBtn" class="mgl-tpl-trigger" onclick="window.MgMobileLedgerPro2027.openTemplateSelector()" title="${esc(activeTpl.name)}">
          <span class="trg-main">
            <span class="trg-num">${esc(reportOrdinalLabel(activeTpl.num))}</span>
            <span class="trg-txt">${esc(cleanShortName(activeTpl))}</span>
          </span>
          <span class="trg-caret">▾</span>
        </button>
        <button type="button" class="mgl-flt-btn ${(st.filtersOpen || hasExtraFilter) ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.toggleFilters()" title="تصنيف وبحث داخل الحركات" aria-label="تصنيف وبحث">${SVG_ICO.search}</button>
        <button type="button" class="mgl-exp-btn ${st.compactReport ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.toggleCompactReport()" title="${st.compactReport ? 'إظهار شريط الحساب والفترة' : 'تكبير التقرير كاملاً'}" aria-label="تكبير التقرير">${st.compactReport ? SVG_ICO.collapse : SVG_ICO.expand}</button>
      </div>`;

    // 2. SINGLE UNIFIED ACCOUNT SELECTOR + EMBEDDED CORNER LENS SEARCH (ZERO KEYBOARD DROP!)
    const picker = st.compactReport ? '' : `
      <div style="display:flex;flex-direction:column;gap:4px;width:100%;min-width:0">
        <div class="mgl-ctrl-row">
          <div class="mgl-uacc-wrap">
            <div id="mglUnifiedAccBox" class="mgl-uacc-box ${st.accDropOpen ? 'is-open' : ''} ${st.accSearchActive ? 'is-searching' : ''}">
              <button type="button" class="mgl-uacc-main" onclick="window.MgMobileLedgerPro2027.toggleAccountDropdown()" title="اضغط لعرض قائمة الأسماء">
                <span class="mgl-uacc-nm" id="mglUnifiedAccLabel">👤 ${acc ? esc(acc.name) : 'اختر الحساب'}</span>
                <span class="mgl-uacc-caret">▾</span>
              </button>
              <button type="button" class="mgl-uacc-lens" onclick="window.MgMobileLedgerPro2027.enterAccountSearchMode()" title="اضغط للبحث بالاسم في نفس الخانة" aria-label="بحث بالاسم">${SVG_ICO.search}</button>
              <div class="mgl-uacc-sbar">
                <input type="text" inputmode="search" id="mglUnifiedSearchInp" class="mgl-uacc-inp" value="${esc(st.ledgerAccSearch)}" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" placeholder="اكتب الاسم (مثل: محمد علي)..." oninput="window.MgMobileLedgerPro2027.onUnifiedSearchInput(this.value)" onkeydown="if(event.key==='Enter'){event.preventDefault();window.MgMobileLedgerPro2027.commitUnifiedSearch();}">
                <button type="button" class="mgl-uacc-go" onclick="window.MgMobileLedgerPro2027.commitUnifiedSearch()">بحث</button>
                <button type="button" class="mgl-uacc-x" onclick="window.MgMobileLedgerPro2027.exitAccountSearchMode()" aria-label="إغلاق البحث">✕</button>
              </div>
            </div>
          </div>
          <select class="mgl-inp mgl-per-sel" style="height:33px" aria-label="الفترة الزمنية" onchange="window.MgMobileLedgerPro2027.setDatePreset(this.value)">
            <option value="ALL" ${st.datePreset === 'ALL' ? 'selected' : ''}>كل الفترات</option>
            <option value="TODAY" ${st.datePreset === 'TODAY' ? 'selected' : ''}>اليوم</option>
            <option value="WEEK" ${st.datePreset === 'WEEK' ? 'selected' : ''}>7 أيام</option>
            <option value="MONTH" ${st.datePreset === 'MONTH' ? 'selected' : ''}>هذا الشهر</option>
            <option value="YEAR" ${st.datePreset === 'YEAR' ? 'selected' : ''}>هذا العام</option>
            <option value="CUSTOM" ${st.datePreset === 'CUSTOM' ? 'selected' : ''}>فترة مخصصة</option>
          </select>
        </div>
        <div id="mglAccDropList" class="mgl-uacc-drop ${(st.accDropOpen || st.accSearchActive) ? 'open' : ''}">${(st.accDropOpen || st.accSearchActive) ? buildUnifiedAccountDropItemsHtml(allAccounts) : ''}</div>
        ${st.datePreset === 'CUSTOM' ? `<div class="mgl-custom-dates">
          <div><label>من تاريخ</label><input type="date" class="mgl-inp" value="${esc(st.dateFrom)}" onchange="window.MgMobileLedgerPro2027.setCustomDates(this.value, null)"></div>
          <div><label>إلى تاريخ</label><input type="date" class="mgl-inp" value="${esc(st.dateTo)}" onchange="window.MgMobileLedgerPro2027.setCustomDates(null, this.value)"></div>
        </div>` : ''}
        ${st.filtersOpen ? `<div class="mgl-flt-drawer">
          <div class="mgl-cat-bar" role="tablist">
            ${[['ALL', 'الكل'], ['customer', 'العملاء'], ['vendor', 'الموردون'], ['bank', 'البنوك'], ['safe', 'الخزن']].map(([k, l]) =>
              `<button type="button" class="mgl-cat-pill ${st.ledgerCat === k ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setLedgerCat('${k}')">${l}</button>`
            ).join('')}
          </div>
          <input type="search" id="mglLedgerSearchInp" class="mgl-inp" style="height:31px" value="${esc(st.ledgerSearch)}" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" oninput="window.MgMobileLedgerPro2027.setLedgerSearch(this.value)" placeholder="ابحث داخل الحركات برقم التحويلة أو الفاتورة أو البيان...">
        </div>` : ''}
      </div>`;

    if (!acc) return { topBar: templateTrigger + picker, body: `<div class="mgl-card" style="text-align:center;padding:24px;font-weight:900">لا توجد حسابات لعرض دفتر الأستاذ بعد.</div>` };

    const r = getRate();
    const dateFiltered = filterMovementsByDate(acc.movements);
    const normalized = normalizeLedgerRows(dateFiltered, r, acc);
    const q = normAr(st.ledgerSearch);
    const displayRows = q
      ? normalized.rows.filter(row => normAr(`${row.date} ${row.ref} ${row.typeLabel} ${row.desc} ${row.fromParty} ${row.toParty}`).includes(q))
      : normalized.rows;
    const sum = normalized.summary;

    // Cache current rows for instant Tap-to-Drill-Down
    st.lastDisplayRows = displayRows;
    st.lastActiveAccId = acc.id;

    const showSdg = st.currency !== 'USD';
    const showUsd = st.currency !== 'SDG';
    const isBoth = st.currency === 'BOTH';
    const accBalCls = acc.nature === 'debit' ? 'mgl-bal-dr' : (acc.nature === 'credit' ? 'mgl-bal-cr' : 'mgl-bal-zr');
    const accBalSign = acc.nature === 'debit' ? '−' : (acc.nature === 'credit' ? '+' : '');

    // 3. Crisp High-Contrast Hero Summary (Models #1, #5, #6; Models #2, #3, #4 render their own Royal/VIP/White headers)
    const hero = activeTpl.hasOwnHero ? '' : `
      <div class="mgl-hero">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px">
          <div style="min-width:0;flex:1">
            <div style="font-size:14px;font-weight:900;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(acc.name)}</div>
            <div class="mgl-hero-sub">${esc(acc.code)} • ${displayRows.length} حركة • ${esc(periodLabel)}</div>
          </div>
          ${actionButtonsHtml(acc.id)}
        </div>
        <div class="mgl-dual-hero ${isBoth ? '' : 'single-cur'}">
          ${showSdg ? `<div class="mgl-dh-pane sdg">
            <div class="mgl-dh-ttl"><span>🇸🇩 المحلي</span><span>ج.س</span></div>
            <div class="mgl-dh-row"><span>▼ عليه (مدين)</span><b class="mgl-c-dr" style="font-family:Outfit,monospace">${fmtNumSdg(sum.totDebitSdg)}</b></div>
            <div class="mgl-dh-row"><span>▲ له (دائن)</span><b class="mgl-c-cr" style="font-family:Outfit,monospace">${fmtNumSdg(sum.totCreditSdg)}</b></div>
            <div class="mgl-dh-bal"><span>الرصيد</span><b class="${accBalCls}">${accBalSign}${fmtNumSdg(acc.absSdg)}</b></div>
          </div>` : ''}
          ${isBoth ? `<div class="mgl-dh-mid">
            <small>سعر اليوم</small>
            <b>${Math.round(r).toLocaleString('en-US')}</b>
            <small>ج.س / $</small>
          </div>` : ''}
          ${showUsd ? `<div class="mgl-dh-pane usd">
            <div class="mgl-dh-ttl"><span>🇺🇸 الأجنبي</span><span>USD</span></div>
            <div class="mgl-dh-row"><span>▼ عليه (مدين)</span><b class="mgl-c-dr" style="font-family:Outfit,monospace">$${fmtNumUsd(sum.totDebitUsd)}</b></div>
            <div class="mgl-dh-row"><span>▲ له (دائن)</span><b class="mgl-c-cr" style="font-family:Outfit,monospace">$${fmtNumUsd(sum.totCreditUsd)}</b></div>
            <div class="mgl-dh-bal"><span>الرصيد</span><b class="${accBalCls}">${accBalSign}$${fmtNumUsd(acc.absUsd)}</b></div>
          </div>` : ''}
          ${!isBoth ? `<div class="mgl-dh-mid">
            <small>السعر</small>
            <b>${Math.round(r).toLocaleString('en-US')}</b>
            <small>ج.س/$</small>
          </div>` : ''}
        </div>
      </div>`;

    fetchAccountGovernanceStatus(acc.id, false);
    const govStrip = renderExecutiveGovStrip(acc, displayRows, sum, r);
    const agingFooterHtml = () => renderReportAgingCreditBlock(acc, displayRows, r);
    const sealFooterHtml = () => renderReportAgingCreditBlock(acc, displayRows, r) + renderDigitalSealFooter(acc, sum, displayRows.length);

    const tplCtx = {
      acc,
      rows: displayRows,
      summary: sum,
      rate: r,
      currency: st.currency,
      periodLabel,
      dateFrom: st.dateFrom,
      dateTo: st.dateTo,
      m12Mode: st.m12Mode,
      agingFooterHtml,
      sealFooterHtml,
      h: { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd, balTagAr }
    };
    const bodyHtml = displayRows.length || activeTpl.hasOwnHero
      ? activeTpl.render(tplCtx)
      : `<div class="mgl-card" style="text-align:center;padding:22px;font-weight:900">لا توجد حركات مالية مطابقة في الفترة المحددة لهذا الحساب.</div>`;

    return { topBar: templateTrigger + picker, body: hero + govStrip + bodyHtml };
  }

  function collectSmartAlerts(allAccounts) {
    const db = getActiveDB();
    const r = getRate();
    const alerts = [];
    // 1. Liquidity alerts (Safes & Banks)
    const liqAccs = allAccounts.filter(a => a.cat === 'bank' || a.cat === 'safe');
    const totalLiq = liqAccs.reduce((s, a) => s + a.signedSdg, 0);
    if (liqAccs.length && totalLiq <= 0) {
      alerts.push({ sev: 'critical', domain: 'السيولة', icon: '💧', title: 'انخفاض حرج في إجمالي السيولة (البنوك والخزن)', detail: `الرصيد المجمع الحالي: ${fmtCurPlain(totalLiq)} — يُنصح بمراجعة التحصيلات فوراً.`, actionLabel: '📊 فحص السيولة', action: `window.MgMobileLedgerPro2027.setCategory('bank');window.MgMobileLedgerPro2027.openBalances()` });
    }
    liqAccs.filter(a => a.signedSdg < -0.005).slice(0, 4).forEach(a => {
      alerts.push({ sev: 'critical', domain: 'السيولة', icon: '🏦', title: `عجز / سحب على المكشوف: ${a.name}`, detail: `الرصيد بالسالب: −${fmtCurPlain(a.absSdg, a.absUsd)}`, actionLabel: '📖 الكشف', action: `window.MgMobileLedgerPro2027.openLedger('${esc(a.id)}')` });
    });
    // 2. Credit Limit & Overdue Debt Alerts
    const aging = Array.isArray(db.aging_debtors) ? db.aging_debtors : [];
    aging.filter(x => num(x.daysOverdue) >= 60).slice(0, 6).forEach(x => {
      alerts.push({ sev: num(x.daysOverdue) >= 90 ? 'critical' : 'warning', domain: 'الديون', icon: '⏳', title: `مديونية متأخرة (${x.daysOverdue} يوم): ${x.name}`, detail: `المبلغ المستحق: ${fmtCurPlain(x.amountSdg, x.amountUsd)}`, actionLabel: '📖 الكشف', action: `window.MgMobileLedgerPro2027.openLedger('${esc(x.id)}')`, waId: x.id });
    });
    // 3. Warehouse & Critical Stock Alerts
    const items = Array.isArray(db.items) ? db.items : [];
    const lowItems = items.filter(it => { const q = num(it.stock ?? it.quantity ?? it.qty); const min = num(it.minStock ?? it.min_stock ?? it.reorderLevel ?? 5); return q <= min; });
    if (lowItems.length) {
      const zeroCnt = lowItems.filter(it => num(it.stock ?? it.quantity ?? it.qty) <= 0).length;
      alerts.push({ sev: zeroCnt > 0 ? 'critical' : 'warning', domain: 'المخازن', icon: '📦', title: `${lowItems.length} صنف تحت حد الأمان (${zeroCnt} نافد تماماً)`, detail: lowItems.slice(0, 3).map(x => `${x.name || x.item_name} (${num(x.stock ?? x.quantity ?? x.qty)})`).join(' • '), actionLabel: '📦 تقرير المخازن', action: `window.MgMobileLedgerPro2027.setStockFilter('low');window.MgMobileLedgerPro2027.openStock()` });
    }
    // 4. Cheques Portfolio Alerts
    const chqs = Array.isArray(db.cheques_portfolio) ? db.cheques_portfolio : [];
    if (chqs.length) {
      const chqSdg = chqs.reduce((s, c) => s + num(c.amountSdg || (num(c.amountUsd) * r)), 0);
      alerts.push({ sev: 'warning', domain: 'الشيكات', icon: '🧾', title: `${chqs.length} شيك تحت التحصيل / الاستحقاق`, detail: `إجمالي محفظة الشيكات: ${fmtCurPlain(chqSdg)}`, actionLabel: '📊 الأرصدة', action: `window.MgMobileLedgerPro2027.openBalances()` });
    }
    // 5. Sales & Profit Pulse + Server Real Alerts
    const kpi = db.kpis || {};
    const daySalesUsd = num(kpi.dailySalesUsd || db.comparator?.todaySalesUsd);
    if (daySalesUsd > 0) {
      alerts.push({ sev: 'info', domain: 'المبيعات', icon: '🚀', title: 'ملخص مبيعات اليوم الحية', detail: `إجمالي المبيعات: ${fmtCurPlain(daySalesUsd * r, daySalesUsd)} | الربح: ${fmtCurPlain(num(kpi.dailyProfitUsd) * r, num(kpi.dailyProfitUsd))}`, actionLabel: '📊 الأرصدة', action: `window.MgMobileLedgerPro2027.openBalances()` });
    }
    if (Array.isArray(db.real_alerts)) {
      db.real_alerts.slice(0, 6).forEach(ra => {
        alerts.push({ sev: ra.severity === 'high' || ra.type === 'danger' ? 'critical' : (ra.type === 'warning' ? 'warning' : 'info'), domain: ra.category || 'النظام', icon: '🔔', title: ra.title || ra.message || 'تنبيه نظام', detail: ra.desc || ra.subtitle || '', actionLabel: '📊 استعراض', action: `window.MgMobileLedgerPro2027.openBalances()` });
      });
    }
    return alerts;
  }

  function renderStockView() {
    const db = getActiveDB();
    const items = Array.isArray(db.items) ? db.items : [];
    const warehouses = Array.isArray(db.warehouses) ? db.warehouses : [];
    const q = normAr(st.search);
    const mapped = items.map(it => {
      const qty = num(it.stock ?? it.quantity ?? it.qty ?? 0);
      const min = num(it.minStock ?? it.min_stock ?? it.reorderLevel ?? 5);
      const cost = num(it.costPrice ?? it.purchasePrice ?? it.cost ?? 0);
      const sell = num(it.salePrice ?? it.sellingPrice ?? it.price ?? 0);
      const valSdg = Math.max(0, qty) * (cost > 0 ? cost : sell);
      const whName = String(it.warehouseName || it.warehouse || 'المخزن الرئيسي');
      const status = qty <= 0 ? 'zero' : (qty <= min ? 'low' : 'ok');
      return { id: String(it.id || it.code || it.name), code: String(it.code || ''), name: String(it.name || it.item_name || 'صنف'), unit: String(it.unit || 'وحدة'), category: String(it.category || ''), whName, qty, min, cost, sell, valSdg, status };
    });
    const filtered = mapped.filter(it => {
      if (st.stockFilter !== 'ALL' && it.status !== st.stockFilter) return false;
      if (st.warehouseFilter !== 'ALL' && it.whName !== st.warehouseFilter) return false;
      if (q && !normAr(`${it.name} ${it.code} ${it.category} ${it.whName}`).includes(q)) return false;
      return true;
    });
    const totQty = filtered.reduce((s, x) => s + Math.max(0, x.qty), 0);
    const totVal = filtered.reduce((s, x) => s + x.valSdg, 0);
    const lowCnt = mapped.filter(x => x.status !== 'ok').length;

    const kpis = `<div class="mgl-kpi-row">
      <div class="mgl-kpi" style="border-color:rgba(56,189,248,.45)"><small style="color:#38bdf8">الأصناف</small><span class="mgl-v-main">${filtered.length}</span><span class="mgl-v-sub">كمية: ${Math.round(totQty).toLocaleString('en-US')}</span></div>
      <div class="mgl-kpi" style="border-color:rgba(16,185,129,.45)"><small style="color:#34d399">قيمة المخزون</small>${fmtCur(totVal)}</div>
      <div class="mgl-kpi" style="border-color:rgba(244,63,94,.45)"><small style="color:#fb7185">تحت الأمان</small><span class="mgl-v-main" style="color:#fb7185">${lowCnt}</span><span class="mgl-v-sub">حرج</span></div>
    </div>`;

    const topBar = `
      <div style="display:flex;gap:4px;align-items:center">
        <div class="mgl-srch-wrap">
          <input type="search" id="mglStockSearchInp" class="mgl-inp" style="height:29px;padding-left:28px" value="${esc(st.search)}" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" oninput="window.MgMobileLedgerPro2027.setSearch(this.value)" placeholder="ابحث بالصنف أو الكود أو التصنيف...">
          <button type="button" id="mglStockSearchClr" class="mgl-srch-clr ${st.search ? 'show' : ''}" onclick="window.MgMobileLedgerPro2027.clearSearch()" aria-label="مسح البحث">✕</button>
        </div>
        <button type="button" class="mgl-flt-btn" onclick="window.MgMobileLedgerPro2027.toggleView()" title="${st.view === 'cards' ? 'عرض جدول' : 'عرض بطاقات'}" aria-label="تبديل العرض">${st.view === 'cards' ? SVG_ICO.table : SVG_ICO.cards}</button>
        <button type="button" class="mgl-act-ico mgl-act-pdf" style="width:27px;height:27px" onclick="window.MgMobileLedgerPro2027.printStock()" title="معاينة / طباعة PDF جرد المخازن" aria-label="PDF">${SVG_ICO.pdf}</button>
      </div>
      <div class="mgl-chips">
        ${[['ALL', `الكل (${mapped.length})`], ['low', 'منخفض'], ['zero', 'نافد (0)'], ['ok', 'متوفر']].map(([k, l]) =>
          `<button type="button" class="mgl-chip ${st.stockFilter === k ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setStockFilter('${k}')">${l}</button>`
        ).join('')}
      </div>
      ${warehouses.length > 1 ? `<div class="mgl-chips"><button type="button" class="mgl-chip ${st.warehouseFilter === 'ALL' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setWarehouse('ALL')">كل المخازن</button>${warehouses.map(w => `<button type="button" class="mgl-chip ${st.warehouseFilter === (w.name || w) ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setWarehouse('${esc(w.name || w)}')">${esc(w.name || w)}</button>`).join('')}</div>` : ''}`;

    if (!filtered.length) return { topBar, body: kpis + `<div class="mgl-card" style="text-align:center;padding:22px;opacity:.8">لا توجد أصناف مطابقة في المخازن حالياً.</div>` };
    if (st.view === 'table') {
      return { topBar, body: kpis + `<div class="mgl-tbl-wrap"><table class="mgl-tbl">
        <thead><tr><th>الصنف</th><th>الكمية</th><th>السعر</th><th>القيمة</th></tr></thead>
        <tbody>${filtered.slice(0, 120).map(it => `<tr>
          <td><div style="font-weight:900">${esc(it.name)}</div><div style="font-size:9.5px;opacity:.7">${esc(it.code)} • ${esc(it.whName)}</div></td>
          <td style="color:${it.status === 'zero' ? '#fb7185' : (it.status === 'low' ? '#fbbf24' : '#34d399')}">${it.qty.toLocaleString('en-US')} ${esc(it.unit)}</td>
          <td>${fmtCur(it.sell || it.cost)}</td>
          <td>${fmtCur(it.valSdg)}</td>
        </tr>`).join('')}</tbody></table></div>` };
    }
    return { topBar, body: kpis + filtered.slice(0, 100).map(it => {
      const col = it.status === 'zero' ? '#ef4444' : (it.status === 'low' ? '#f59e0b' : '#10b981');
      const stLbl = it.status === 'zero' ? 'نافد' : (it.status === 'low' ? 'منخفض' : 'متوفر');
      return `<div class="mgl-card" style="border-right:4px solid ${col}">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
          <div><b style="font-size:13px">${esc(it.name)}</b><div style="font-size:10.5px;opacity:.75">${esc(it.code)} • ${esc(it.whName)}${it.category ? ' • ' + esc(it.category) : ''}</div></div>
          <div style="text-align:left"><span class="mgl-pill" style="background:${col}22;color:${col}">${stLbl}: ${it.qty.toLocaleString('en-US')} ${esc(it.unit)}</span></div>
        </div>
        <div style="display:flex;justify-content:space-between;padding-top:4px;border-top:1px solid rgba(148,163,184,.14);font-size:11px">
          <div><small style="opacity:.7;display:block">سعر البيع / التكلفة</small>${fmtCur(it.sell || it.cost)}</div>
          <div style="text-align:left"><small style="opacity:.7;display:block">إجمالي القيمة</small>${fmtCur(it.valSdg)}</div>
        </div>
      </div>`;
    }).join('') };
  }

  function renderAlertsView(allAccounts) {
    const allAlerts = collectSmartAlerts(allAccounts);
    const filtered = allAlerts.filter(a => st.alertFilter === 'ALL' || a.sev === st.alertFilter);
    const critCnt = allAlerts.filter(a => a.sev === 'critical').length;
    const warnCnt = allAlerts.filter(a => a.sev === 'warning').length;
    const topBar = `
      <div class="mgl-chips">
        ${[['ALL', `الكل (${allAlerts.length})`], ['critical', `حرج (${critCnt})`], ['warning', `تحذير (${warnCnt})`], ['info', 'نبض المبيعات']].map(([k, l]) =>
          `<button type="button" class="mgl-chip ${st.alertFilter === k ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setAlertFilter('${k}')">${l}</button>`
        ).join('')}
      </div>`;
    const kpis = `
      <div class="mgl-kpi-row">
        <div class="mgl-kpi" style="border-color:rgba(244,63,94,.5)"><small style="color:#fb7185">حرج وفوري</small><span class="mgl-v-main" style="color:#fb7185">${critCnt}</span></div>
        <div class="mgl-kpi" style="border-color:rgba(245,158,11,.5)"><small style="color:#fbbf24">تحذيرات</small><span class="mgl-v-main" style="color:#fbbf24">${warnCnt}</span></div>
        <div class="mgl-kpi" style="border-color:rgba(16,185,129,.5)"><small style="color:#34d399">الاتصال</small><span class="mgl-v-main" style="color:${navigator.onLine ? '#34d399' : '#fbbf24'}">${navigator.onLine ? 'حي متصل' : 'أوفلاين'}</span></div>
      </div>`;
    if (!filtered.length) return { topBar, body: kpis + `<div class="mgl-card" style="text-align:center;padding:24px;border-color:#10b981"><b style="color:#34d399">✓ الوضع المالي والتشغيلي مستقر 100% — لا توجد تنبيهات حرجة حالياً</b></div>` };
    return { topBar, body: kpis + filtered.map(al => {
      const col = al.sev === 'critical' ? '#ef4444' : (al.sev === 'warning' ? '#f59e0b' : '#10b981');
      return `<div class="mgl-card" style="border-right:4px solid ${col}">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px">
          <b style="font-size:12.5px">${al.icon} ${esc(al.title)}</b>
          <span class="mgl-pill" style="background:${col}22;color:${col}">${esc(al.domain)}</span>
        </div>
        ${al.detail ? `<div style="font-size:11.5px;opacity:.85;line-height:1.45">${esc(al.detail)}</div>` : ''}
        <div style="display:flex;align-items:center;gap:6px">
          <button type="button" class="mgl-btn" style="background:#0284c7" onclick="${al.action}">${al.actionLabel || 'فتح'}</button>
          ${al.waId ? `<button type="button" class="mgl-act-ico mgl-act-wa" onclick="window.MgMobileLedgerPro2027.shareAccountWhatsApp('${esc(al.waId)}')" title="إرسال تذكير واتساب" aria-label="واتساب">${SVG_ICO.wa}</button>` : ''}
        </div>
      </div>`;
    }).join('') };
  }

  function syncAlertsBellBadge(allAccountsArg) {
    try {
      const badge = document.getElementById('mgSmartAlertsBellBadge');
      if (!badge) return;
      const accs = Array.isArray(allAccountsArg) ? allAccountsArg : collectAllAccounts();
      const allAl = collectSmartAlerts(accs);
      const critCnt = allAl.filter(x => x.sev === 'critical').length;
      const warnCnt = allAl.filter(x => x.sev === 'warning').length;
      const total = critCnt + warnCnt;
      if (total > 0) {
        badge.textContent = total > 99 ? '99+' : String(total);
        badge.classList.toggle('is-critical', critCnt > 0);
        badge.style.display = 'inline-flex';
      } else {
        badge.style.display = 'none';
      }
    } catch (_) {}
  }

  function resetBodyScrollTop() {
    requestAnimationFrame(() => {
      const sc = document.querySelector('#mgLedgerProModal .mgl-scroll');
      if (sc) sc.scrollTop = 0;
    });
  }

  /**
   * Non-destructive body-only update: NEVER destroys focused search <input> nodes so the mobile keyboard NEVER disappears while typing!
   */
  function updateBodyOnly() {
    const bodyInner = document.getElementById('mglBodyInner');
    if (!bodyInner) { renderModal(); return; }
    const allAccounts = collectAllAccounts();
    const rawView = st.mode === 'balances' ? renderBalancesView(allAccounts)
      : (st.mode === 'ledger' ? renderLedgerView(allAccounts)
      : (st.mode === 'stock' ? renderStockView() : renderAlertsView(allAccounts)));
    bodyInner.innerHTML = (rawView && typeof rawView === 'object') ? (rawView.body || '') : String(rawView || '');
  }

  function readDispatchLog(accId) {
    try {
      const tid = resolveCurrentTid();
      const raw = localStorage.getItem((tid ? 'tenant_' + tid + '_' : '') + LS_DISPATCH_LOG) || '[]';
      const arr = JSON.parse(raw);
      if (!Array.isArray(arr)) return [];
      return accId ? arr.filter(x => String(x.accId) === String(accId)) : arr;
    } catch (_) { return []; }
  }

  function logStatementDispatch(acc, mode, channel, target) {
    if (!acc) return;
    try {
      const r = getRate();
      const norm = normalizeLedgerRows(filterMovementsByDate(acc.movements), r, acc);
      const seal = computeStatementSeal(acc, norm.summary, norm.rows.length);
      const entry = {
        ts: seal.ts,
        accId: acc.id,
        accName: acc.name,
        accCode: acc.code,
        mode,
        channel,
        target: target || 'مشاركة مباشرة',
        balSdg: Math.round(acc.signedSdg),
        balUsd: Math.round(acc.signedUsd * 100) / 100,
        sealCode: seal.code,
        issuer: seal.issuer
      };
      const tid = resolveCurrentTid();
      const k = (tid ? 'tenant_' + tid + '_' : '') + LS_DISPATCH_LOG;
      const arr = readDispatchLog();
      arr.unshift(entry);
      localStorage.setItem(k, JSON.stringify(arr.slice(0, 120)));
    } catch (_) {}
  }

  /**
   * Non-destructive unified account dropdown filter: NEVER rebuilds #mglUnifiedSearchInp so the mobile keyboard NEVER disappears while typing!
   */
  function updateUnifiedAccountDropOnly() {
    const drop = document.getElementById('mglAccDropList');
    const box = document.getElementById('mglUnifiedAccBox');
    if (!drop) return;
    const allAccounts = collectAllAccounts();
    const shouldOpen = Boolean(st.accDropOpen || st.accSearchActive);
    drop.classList.toggle('open', shouldOpen);
    if (box) {
      box.classList.toggle('is-open', shouldOpen);
      box.classList.toggle('is-searching', Boolean(st.accSearchActive));
    }
    if (shouldOpen) {
      drop.innerHTML = buildUnifiedAccountDropItemsHtml(allAccounts);
    } else {
      drop.innerHTML = '';
    }
  }

  function renderModal(resetScroll = false) {
    injectStyles();
    let m = document.getElementById('mgLedgerProModal');
    if (!m) {
      m = document.createElement('div');
      m.id = 'mgLedgerProModal';
      m.addEventListener('click', (e) => { if (e.target === m) window.MgMobileLedgerPro2027.close(); });
      document.body.appendChild(m);
    }
    const prevScroll = (!resetScroll && m.querySelector('.mgl-scroll')) ? m.querySelector('.mgl-scroll').scrollTop : 0;
    const wasChromeHidden = (!resetScroll && m.querySelector('.mgl-sheet')) ? m.querySelector('.mgl-sheet').classList.contains('mg-sc-chrome-hidden') : false;
    const allAccounts = collectAllAccounts();
    syncAlertsBellBadge(allAccounts);

    const titleMap = {
      balances: 'أرصدة الحسابات',
      ledger: 'دفتر الأستاذ',
      stock: 'أرصدة المخازن',
      alerts: 'التنبيهات الذكية'
    };
    const curLabelMap = { BOTH: '$ ⇄ ج.س', SDG: 'ج.س', USD: '$' };
    const curBtnHtml = st.mode === 'alerts' ? '' : `
      <button type="button" class="mgl-cur-pill mgl-cur-${st.currency.toLowerCase()}" onclick="window.MgMobileLedgerPro2027.cycleCurrency()" title="اضغط للتبديل بين الجنيه والدولار وكليهما (سعر الصرف: ${Math.round(getRate()).toLocaleString('en-US')})">${curLabelMap[st.currency] || '$ ⇄ ج.س'}</button>`;
    const modeSwitchHtml = st.mode === 'ledger'
      ? `<button type="button" class="mgl-ico-btn mgl-ico-sw" onclick="window.MgMobileLedgerPro2027.openBalances()" title="عرض أرصدة الحسابات" aria-label="أرصدة الحسابات">${SVG_ICO.balances}<span>أرصدة الحسابات</span></button>`
      : (st.mode === 'balances'
        ? `<button type="button" class="mgl-ico-btn mgl-ico-sw" onclick="window.MgMobileLedgerPro2027.openLedger()" title="دفتر الأستاذ العام" aria-label="دفتر الأستاذ">${SVG_ICO.ledger}<span>دفتر الأستاذ</span></button>`
        : '');

    const rawView = st.mode === 'balances' ? renderBalancesView(allAccounts)
      : (st.mode === 'ledger' ? renderLedgerView(allAccounts)
      : (st.mode === 'stock' ? renderStockView() : renderAlertsView(allAccounts)));
    const topBarHtml = (rawView && typeof rawView === 'object') ? (rawView.topBar || '') : '';
    const bodyContent = (rawView && typeof rawView === 'object') ? (rawView.body || '') : String(rawView || '');

    m.innerHTML = `<div class="mgl-sheet ${wasChromeHidden ? 'mg-sc-chrome-hidden' : ''}" data-mg-auto-chrome-scope="1">
      <div class="mgl-top-deck" data-mg-auto-chrome-bar="1">
        <div class="mgl-hdr">
          <div class="mgl-hdr-r">
            <span class="mgl-live-dot ${navigator.onLine ? 'on' : 'off'}" title="${navigator.onLine ? 'متصل حي' : 'أوفلاين'}"></span>
            <b class="mgl-title">${titleMap[st.mode] || 'دفتر الأستاذ'}</b>
            <button type="button" class="mgl-ico-btn mgl-ico-ref" style="${st.loading ? 'opacity:.6' : ''}" onclick="window.MgMobileLedgerPro2027.refresh()" title="تحديث من قاعدة البيانات" aria-label="تحديث">${SVG_ICO.refresh}</button>
            ${curBtnHtml}
          </div>
          <div class="mgl-hdr-l">
            ${modeSwitchHtml}
            <button type="button" class="mgl-ico-btn mgl-ico-close" onclick="window.MgMobileLedgerPro2027.close()" title="إغلاق والرجوع" aria-label="إغلاق">${SVG_ICO.close}</button>
          </div>
        </div>
        ${topBarHtml ? `<div class="mgl-opt-dock">${topBarHtml}</div>` : ''}
      </div>
      <button type="button" class="mgl-reveal-handle" data-mg-auto-chrome-handle="1" aria-label="إظهار الخيارات" title="اسحب 25% للأسفل أو اضغط لإظهار الشريط والخيارات"><span></span></button>
      <button type="button" data-mg-auto-chrome-close="1" aria-label="إغلاق ورجوع" title="إغلاق التقرير">✕ إغلاق</button>
      <div class="mgl-scroll"><div class="mgl-body"><div class="mgl-body-inner" id="mglBodyInner">${bodyContent}</div></div></div>
    </div>${(st.mode === 'ledger' && st.selectorOpen) ? renderTemplateSelectorSheet() : ''}`;

    const sheetEl = m.querySelector('.mgl-sheet');
    const scrollEl = m.querySelector('.mgl-scroll');
    if (sheetEl && window.MgMobileTopChrome && typeof window.MgMobileTopChrome.syncScopedChrome === 'function') {
      requestAnimationFrame(() => window.MgMobileTopChrome.syncScopedChrome(sheetEl));
    }
    if (scrollEl) {
      if (resetScroll) resetBodyScrollTop();
      else if (prevScroll > 0) scrollEl.scrollTop = prevScroll;
    }
  }

  function injectLauncherButtons() {
    const pageLedgers = document.getElementById('pageLedgers');
    if (pageLedgers && !document.getElementById('mgProLedgerLauncherBar')) {
      const box = document.createElement('div');
      box.id = 'mgProLedgerLauncherBar';
      box.style.cssText = 'display:grid;grid-template-columns:1fr 1fr;gap:5px;padding:2px 0';
      box.innerHTML = `
        <button type="button" onclick="window.MgMobileLedgerPro2027.openLedger()" style="height:26px;padding:0 6px;border-radius:8px;border:1px solid #38bdf8;background:linear-gradient(135deg,#0369a1,#1d4ed8);color:#fff;font-family:Cairo,sans-serif;font-size:10px;font-weight:900;cursor:pointer;line-height:1">دفتر الأستاذ</button>
        <button type="button" onclick="window.MgMobileLedgerPro2027.openBalances()" style="height:26px;padding:0 6px;border-radius:8px;border:1px solid #10b981;background:linear-gradient(135deg,#065f46,#047857);color:#fff;font-family:Cairo,sans-serif;font-size:10px;font-weight:900;cursor:pointer;line-height:1">الأرصدة</button>
      `;
      const firstChild = pageLedgers.firstElementChild;
      if (firstChild && firstChild.nextSibling) pageLedgers.insertBefore(box, firstChild.nextSibling);
      else pageLedgers.prepend(box);
    }

    const pageAlerts = document.getElementById('pageAlerts');
    if (pageAlerts && !document.getElementById('mgProAlertsLauncherBtn')) {
      const ab = document.createElement('button');
      ab.id = 'mgProAlertsLauncherBtn';
      ab.type = 'button';
      ab.onclick = () => window.MgMobileLedgerPro2027.openAlerts();
      ab.style.cssText = 'width:100%;height:26px;padding:0 8px;border-radius:8px;border:1px solid #f59e0b;background:linear-gradient(135deg,#b45309,#dc2626);color:#fff;font-family:Cairo,sans-serif;font-size:10px;font-weight:900;cursor:pointer;margin-bottom:2px';
      ab.textContent = 'التنبيهات الذكية الشاملة';
      const fc = pageAlerts.firstElementChild;
      if (fc && fc.nextSibling) pageAlerts.insertBefore(ab, fc.nextSibling);
      else pageAlerts.prepend(ab);
    }
  }

  function toPublicMeta(t) {
    return {
      id: t.id,
      codeId: t.codeId,
      num: t.num,
      group: t.group || 'core',
      badge: t.badge || t.subtitle || '',
      icon: t.icon,
      shortName: t.shortName,
      name: t.name,
      school: t.school,
      subtitle: t.subtitle,
      swatch: t.swatch || []
    };
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // LAZY HTML2PDF LOADER + FREE-ZOOM PDF VIEWER + EXECUTIVE 3-MODE SHARE HUB
  // ═══════════════════════════════════════════════════════════════════════════
  let _html2pdfPromise = null;
  function ensureHtml2Pdf() {
    if (window.html2pdf) return Promise.resolve(window.html2pdf);
    if (_html2pdfPromise) return _html2pdfPromise;
    _html2pdfPromise = new Promise((resolve, reject) => {
      const existing = document.querySelector('script[src*="html2pdf"]');
      if (existing) {
        const wait = setInterval(() => {
          if (window.html2pdf) { clearInterval(wait); resolve(window.html2pdf); }
        }, 80);
        setTimeout(() => { clearInterval(wait); window.html2pdf ? resolve(window.html2pdf) : reject(new Error('html2pdf timeout')); }, 12000);
        return;
      }
      const s = document.createElement('script');
      s.src = 'js/html2pdf.bundle.min.js?v=2027_12_27_gl21';
      s.async = true;
      s.onload = () => window.html2pdf ? resolve(window.html2pdf) : reject(new Error('html2pdf unavailable'));
      s.onerror = () => { _html2pdfPromise = null; reject(new Error('Failed to load html2pdf')); };
      document.head.appendChild(s);
    });
    return _html2pdfPromise;
  }

  function getCompanyTitleSafe() {
    try {
      const u = JSON.parse(localStorage.getItem('user') || '{}');
      return u.company_name || u.tenant_name || 'منظومة السيطرة ERP';
    } catch (_) {
      return 'منظومة السيطرة ERP';
    }
  }

  function isLightModeActive() {
    const d = document.documentElement;
    return d.getAttribute('data-theme-mode') === 'light' || d.getAttribute('data-mode') === 'light' || d.classList.contains('light-theme');
  }

  function notifyToast(msg) {
    if (typeof window.showFloatingToast === 'function') {
      try { window.showFloatingToast(msg); return; } catch (_) {}
    }
    let t = document.getElementById('mglQuickToast');
    if (!t) {
      t = document.createElement('div');
      t.id = 'mglQuickToast';
      t.style.cssText = 'position:fixed;bottom:78px;left:50%;transform:translateX(-50%);z-index:2147483647;background:#0f172a;color:#ffffff;border:1.8px solid #38bdf8;border-radius:12px;padding:8px 14px;font-family:Cairo,Tajawal,sans-serif;font-size:12px;font-weight:900;box-shadow:0 12px 28px rgba(0,0,0,.55);max-width:92vw;text-align:center';
      document.body.appendChild(t);
    }
    t.textContent = msg;
    t.style.display = 'block';
    clearTimeout(t._tm);
    t._tm = setTimeout(() => { t.style.display = 'none'; }, 2800);
  }

  function resolvePreferredMobileWaTemplate() {
    return getActiveTemplate() || LEDGER_TEMPLATES[0];
  }

  function buildAccountA4StatementHtml(acc) {
    const r = getRate();
    const norm = normalizeLedgerRows(filterMovementsByDate(acc.movements), r, acc);
    const activeTpl = getActiveTemplate();
    const isObs = activeTpl.printTheme === 'obsidian_gold';
    const isRoyal = activeTpl.printTheme === 'royal_navy' || activeTpl.printTheme === 'royal_gold';
    const hdBg = isObs ? '#070b14' : (isRoyal ? '#08205b' : '#f8fafc');
    const hdColor = (isObs || isRoyal) ? '#ffffff' : '#090d16';
    const hdAccent = (isObs || isRoyal) ? '#fde047' : '#08205b';
    const co = getCompanyTitleSafe();
    const dt = new Date().toLocaleDateString('ar-EG');
    const seal = computeStatementSeal(acc, norm.summary, norm.rows.length);
    return `<div style="font-family:Cairo,Tahoma,sans-serif;color:#090d16;font-size:11.5px;direction:rtl;background:#ffffff">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;background:${hdBg};color:${hdColor};border-bottom:3px solid ${hdAccent};border-radius:12px;padding:12px 14px;margin-bottom:10px">
        <div>
          <div style="font-size:10.5px;font-weight:900">${esc(co)} • ${esc(dt)}</div>
          <h2 style="margin:2px 0 0;font-size:15px;color:${hdAccent}">🏛️ دفتر الأستاذ العام — ${esc(acc.name)} (${esc(acc.code)})</h2>
          <div style="margin-top:3px;font-size:11px;font-weight:800">التقرير: <b>${esc(cleanShortName(activeTpl))}</b> • التصنيف: ${esc(acc.catLabel)}</div>
        </div>
        <div style="text-align:left;font-size:11.5px;white-space:nowrap;font-weight:900">
          <div>الرصيد المحلي: <b style="color:${hdAccent}">${fmtSignedSdg(acc.signedSdg)} ج.س</b> (${esc(acc.natureTxt)})</div>
          <div>الرصيد الأجنبي: <b style="color:${hdAccent}">${fmtSignedUsd(acc.signedUsd)}</b> • الصرف: <b>${Math.round(r).toLocaleString('en-US')}</b></div>
        </div>
      </div>
      <table style="width:100%;border-collapse:collapse;margin-top:8px;font-size:10.8px;text-align:center;color:#090d16">
        <thead>
          <tr>
            <th rowspan="2" style="border:1px solid #94a3b8;padding:6px;background:#08205b;color:#ffffff">م</th>
            <th rowspan="2" style="border:1px solid #94a3b8;padding:6px;background:#08205b;color:#ffffff">التاريخ</th>
            <th rowspan="2" style="border:1px solid #94a3b8;padding:6px;background:#08205b;color:#ffffff">البيان والمرجع</th>
            <th colspan="3" style="border:1px solid #94a3b8;padding:6px;background:#fef3c7;color:#451a03">العملة المحلية (ج.س)</th>
            <th rowspan="2" style="border:1px solid #d97706;padding:6px;background:#fde047;color:#090d16">💱 سعر $</th>
            <th colspan="3" style="border:1px solid #94a3b8;padding:6px;background:#dbeafe;color:#08205b">العملة الأجنبية ($)</th>
          </tr>
          <tr>
            <th style="border:1px solid #94a3b8;padding:5px;background:#fef3c7;color:#451a03">مدين محلي</th>
            <th style="border:1px solid #94a3b8;padding:5px;background:#fef3c7;color:#451a03">دائن محلي</th>
            <th style="border:1px solid #94a3b8;padding:5px;background:#fef3c7;color:#451a03">رصيد محلي</th>
            <th style="border:1px solid #94a3b8;padding:5px;background:#dbeafe;color:#08205b">مدين أجنبي</th>
            <th style="border:1px solid #94a3b8;padding:5px;background:#dbeafe;color:#08205b">دائن أجنبي</th>
            <th style="border:1px solid #94a3b8;padding:5px;background:#dbeafe;color:#08205b">رصيد أجنبي</th>
          </tr>
        </thead>
        <tbody>
          ${norm.rows.map((row, i) => `<tr style="background:${i % 2 === 1 ? '#f8fafc' : '#ffffff'}">
            <td style="border:1px solid #cbd5e1;padding:5.5px;font-weight:900">${i + 1}</td>
            <td style="border:1px solid #cbd5e1;padding:5.5px;white-space:nowrap;font-weight:900">${esc(row.date)}</td>
            <td style="border:1px solid #cbd5e1;padding:5.5px;text-align:right;font-weight:900">${esc(row.desc)}${row.ref ? ' (#' + esc(row.ref) + ')' : ''}</td>
            <td style="border:1px solid #cbd5e1;padding:5.5px;color:#b91c1c;font-weight:900">${row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—'}</td>
            <td style="border:1px solid #cbd5e1;padding:5.5px;color:#047857;font-weight:900">${row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—'}</td>
            <td style="border:1px solid #cbd5e1;padding:5.5px;color:#08205b;font-weight:900">${fmtSignedSdg(row.runningSdg)}</td>
            <td style="border:1px solid #d97706;padding:5.5px;background:#fffbeb;font-weight:900;color:#451a03">${Math.round(row.rate).toLocaleString('en-US')}</td>
            <td style="border:1px solid #cbd5e1;padding:5.5px;color:#b91c1c;font-weight:900">${row.debitUsd > 0.005 ? ('$' + fmtNumUsd(row.debitUsd)) : '—'}</td>
            <td style="border:1px solid #cbd5e1;padding:5.5px;color:#047857;font-weight:900">${row.creditUsd > 0.005 ? ('$' + fmtNumUsd(row.creditUsd)) : '—'}</td>
            <td style="border:1px solid #cbd5e1;padding:5.5px;color:#0369a1;font-weight:900">${fmtSignedUsd(row.runningUsd)}</td>
          </tr>`).join('')}
        </tbody>
        <tfoot>
          <tr>
            <td colspan="3" style="border:1px solid #94a3b8;border-top:2.5px solid #090d16;padding:7px;background:#e2e8f0;text-align:right;font-weight:900">🏁 الإجمالي والرصيد الختامي (${norm.rows.length} حركة)</td>
            <td style="border:1px solid #94a3b8;border-top:2.5px solid #090d16;padding:7px;background:#e2e8f0;font-weight:900;color:#b91c1c">${fmtNumSdg(norm.summary.totDebitSdg)}</td>
            <td style="border:1px solid #94a3b8;border-top:2.5px solid #090d16;padding:7px;background:#e2e8f0;font-weight:900;color:#047857">${fmtNumSdg(norm.summary.totCreditSdg)}</td>
            <td style="border:1px solid #94a3b8;border-top:2.5px solid #090d16;padding:7px;background:#e2e8f0;font-weight:900;color:#08205b">${fmtSignedSdg(norm.summary.closeSdg)}</td>
            <td style="border:1px solid #d97706;border-top:2.5px solid #090d16;padding:7px;background:#fef3c7;font-weight:900;color:#451a03">${Math.round(norm.summary.avgRate).toLocaleString('en-US')}</td>
            <td style="border:1px solid #94a3b8;border-top:2.5px solid #090d16;padding:7px;background:#e2e8f0;font-weight:900;color:#b91c1c">$${fmtNumUsd(norm.summary.totDebitUsd)}</td>
            <td style="border:1px solid #94a3b8;border-top:2.5px solid #090d16;padding:7px;background:#e2e8f0;font-weight:900;color:#047857">$${fmtNumUsd(norm.summary.totCreditUsd)}</td>
            <td style="border:1px solid #94a3b8;border-top:2.5px solid #090d16;padding:7px;background:#e2e8f0;font-weight:900;color:#0369a1">${fmtSignedUsd(norm.summary.closeUsd)}</td>
          </tr>
        </tfoot>
      </table>
      ${(() => {
        if (acc.cat !== 'customer' && acc.cat !== 'vendor') return '';
        const ag = computeAgingAndCredit(acc, norm.rows, r);
        const limTxt = ag.limitSdg > 0 ? ` • سقف الائتمان: ${fmtNumSdg(ag.limitSdg)} ج.س (${ag.limitPct}%)` : '';
        return `<div style="margin-top:8px;padding:7px 10px;border:1.2px solid #08205b;border-radius:10px;background:#f8fafc;color:#090d16;font-size:10px;font-weight:900">
          <div style="display:flex;justify-content:space-between;margin-bottom:5px"><span>⏳ أعمار الذمم (0–30 / 31–60 / 61–90 / +90 يوماً)${limTxt}</span><span>المستحق: ${fmtNumSdg(ag.totalUnpaid)} ج.س</span></div>
          <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px;text-align:center">
            <div style="border:1px solid #10b981;border-radius:7px;padding:4px;background:#ecfdf5">0–30: <b>${fmtNumSdg(ag.buckets.b0)}</b> (${ag.p0}%)</div>
            <div style="border:1px solid #0284c7;border-radius:7px;padding:4px;background:#f0f9ff">31–60: <b>${fmtNumSdg(ag.buckets.b31)}</b> (${ag.p31}%)</div>
            <div style="border:1px solid #d97706;border-radius:7px;padding:4px;background:#fffbeb">61–90: <b>${fmtNumSdg(ag.buckets.b61)}</b> (${ag.p61}%)</div>
            <div style="border:1px solid #dc2626;border-radius:7px;padding:4px;background:#fff1f2">+90: <b>${fmtNumSdg(ag.buckets.b90)}</b> (${ag.p90}%)</div>
          </div>
        </div>`;
      })()}
      <div style="margin-top:8px;padding:7px 10px;border:1.5px dashed #08205b;border-radius:10px;background:#f8fafc;display:flex;justify-content:space-between;align-items:center;font-size:10px;font-weight:900;color:#090d16">
        <span>🔒 كشف حساب موثّق ذرياً • المُصدِر: ${esc(seal.issuer)} • ${esc(seal.ts)}</span>
        <span style="background:#08205b;color:#fde047;padding:2px 8px;border-radius:6px;font-family:Outfit,monospace">${esc(seal.code)}</span>
      </div>
    </div>`;
  }

  function resolveCaptureShellBg(tpl) {
    if (tpl && tpl.codeId === 'tpl_03') return '#050811';
    if (tpl && tpl.codeId === 'tpl_04') return '#ffffff';
    if (tpl && tpl.codeId === 'tpl_02') return '#f0f6ff';
    return isLightModeActive() ? '#f8fafc' : '#070e1d';
  }

  /**
   * Captures the EXACT currently viewed report screen with its true theme colors, layout & digital verification seal!
   */
  function buildAccountMobileBalancedHtml(acc, tplCodeOverride) {
    const r = getRate();
    const dateFiltered = filterMovementsByDate(acc.movements);
    const normalized = normalizeLedgerRows(dateFiltered, r, acc);
    const tpl = findTemplate(tplCodeOverride) || getActiveTemplate();
    const presetLabels = { ALL: 'كل الفترات', TODAY: 'اليوم', WEEK: 'آخر 7 أيام', MONTH: 'هذا الشهر', YEAR: 'هذا العام', CUSTOM: 'فترة مخصصة' };
    const periodLabel = presetLabels[st.datePreset] || 'كل الفترات';
    const sum = normalized.summary;
    const co = getCompanyTitleSafe();
    const dt = new Date().toLocaleDateString('ar-EG');
    const shellBg = resolveCaptureShellBg(tpl);
    const shellFg = (shellBg === '#ffffff' || shellBg === '#f0f6ff' || shellBg === '#f8fafc') ? '#090d16' : '#ffffff';
    const showSdg = st.currency !== 'USD';
    const showUsd = st.currency !== 'SDG';
    const isBoth = st.currency === 'BOTH';
    const accBalCls = acc.nature === 'debit' ? 'mgl-bal-dr' : (acc.nature === 'credit' ? 'mgl-bal-cr' : 'mgl-bal-zr');
    const accBalSign = acc.nature === 'debit' ? '−' : (acc.nature === 'credit' ? '+' : '');
    const agingFooterHtml = () => renderReportAgingCreditBlock(acc, normalized.rows, r);
    const sealFooterHtml = () => renderReportAgingCreditBlock(acc, normalized.rows, r) + renderDigitalSealFooter(acc, sum, normalized.rows.length);

    const tplCtx = {
      acc,
      rows: normalized.rows,
      summary: sum,
      rate: r,
      currency: st.currency,
      periodLabel,
      dateFrom: st.dateFrom,
      dateTo: st.dateTo,
      m12Mode: st.m12Mode,
      agingFooterHtml,
      sealFooterHtml,
      h: { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd, balTagAr }
    };

    const banner = tpl.hasOwnHero ? '' : `<div style="background:linear-gradient(135deg,#08205b,#065f46);color:#ffffff;border-radius:12px;padding:9px 11px;display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:7px;border-bottom:2.5px solid #fde047">
      <div style="min-width:0">
        <div style="font-size:10px;color:#fde047;font-weight:900">🏛️ ${esc(co)} • كشف حساب رسمي للجوال</div>
        <div style="font-size:13.5px;font-weight:900;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(acc.name)} (${esc(acc.code)})</div>
        <div style="font-size:9.8px;color:#f1f5f9;font-weight:800">${esc(cleanShortName(tpl))} • ${esc(periodLabel)}</div>
      </div>
      <div style="text-align:left;flex-shrink:0;font-size:10.2px;font-weight:900">
        <div style="color:#6ee7b7">${esc(dt)}</div>
        <div>الصرف: <b style="color:#fde047">${Math.round(r).toLocaleString('en-US')}</b></div>
      </div>
    </div>`;

    const hero = tpl.hasOwnHero ? '' : `<div class="mgl-hero" style="margin-bottom:7px">
      <div class="mgl-dual-hero ${isBoth ? '' : 'single-cur'}">
        ${showSdg ? `<div class="mgl-dh-pane sdg">
          <div class="mgl-dh-ttl"><span>🇸🇩 المحلي</span><span>ج.س</span></div>
          <div class="mgl-dh-row"><span>▼ عليه</span><b class="mgl-c-dr" style="font-family:Outfit,monospace">${fmtNumSdg(sum.totDebitSdg)}</b></div>
          <div class="mgl-dh-row"><span>▲ له</span><b class="mgl-c-cr" style="font-family:Outfit,monospace">${fmtNumSdg(sum.totCreditSdg)}</b></div>
          <div class="mgl-dh-bal"><span>الرصيد</span><b class="${accBalCls}">${accBalSign}${fmtNumSdg(acc.absSdg)}</b></div>
        </div>` : ''}
        ${isBoth ? `<div class="mgl-dh-mid"><small>سعر اليوم</small><b>${Math.round(r).toLocaleString('en-US')}</b><small>ج.س / $</small></div>` : ''}
        ${showUsd ? `<div class="mgl-dh-pane usd">
          <div class="mgl-dh-ttl"><span>🇺🇸 الأجنبي</span><span>USD</span></div>
          <div class="mgl-dh-row"><span>▼ عليه</span><b class="mgl-c-dr" style="font-family:Outfit,monospace">$${fmtNumUsd(sum.totDebitUsd)}</b></div>
          <div class="mgl-dh-row"><span>▲ له</span><b class="mgl-c-cr" style="font-family:Outfit,monospace">$${fmtNumUsd(sum.totCreditUsd)}</b></div>
          <div class="mgl-dh-bal"><span>الرصيد</span><b class="${accBalCls}">${accBalSign}$${fmtNumUsd(acc.absUsd)}</b></div>
        </div>` : ''}
      </div>
    </div>`;

    let rendered = '';
    try {
      rendered = normalized.rows.length || tpl.hasOwnHero
        ? tpl.render(tplCtx)
        : `<div class="mgl-card" style="text-align:center;padding:18px;font-weight:900">لا توجد حركات مالية في الفترة المحددة.</div>`;
    } catch (_) {
      rendered = `<div class="mgl-card" style="text-align:center;padding:18px">تعذر رسم النموذج المختار.</div>`;
    }

    return `<div class="mg-mobile-card-root" style="width:100%;background:${shellBg};color:${shellFg};padding:8px;border-radius:14px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;box-sizing:border-box">
      <style>.mg-mobile-card-root .mgl-act-ico,.mg-mobile-card-root .mgl-act-row,.mg-mobile-card-root .mgl-cm-hint,.mg-mobile-card-root .mgl-gov-strip{display:none!important}.mg-mobile-card-root .mgl-tbl-wrap,.mg-mobile-card-root .mgl-r-tblwrap,.mg-mobile-card-root .mgl-vip-tblwrap{overflow:visible!important}</style>
      ${banner}${hero}${rendered}
    </div>`;
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // INTERACTIVE FREE-ZOOM & PAN PDF VIEWER (window.MgMobilePdfViewer)
  // 2-Finger Pinch Zoom (30%–400%), 1-Finger 4-Way Pan, Double-Tap Zoom,
  // Real PDF Export, Mobile/A4 Toggle, Persistent Close Button!
  // ═══════════════════════════════════════════════════════════════════════════
  const pdfState = {
    open: false,
    title: 'معاينة التقرير PDF',
    filename: 'report.pdf',
    mode: 'a4', // 'a4' | 'mobile'
    a4Html: '',
    mobileHtml: '',
    baseWidth: 820,
    scale: 1,
    fitScale: 1,
    onWhatsApp: null,
    accountId: ''
  };

  function applyPdfTransform(centerAnchor) {
    const stage = document.getElementById('mgPdfStage');
    const box = document.getElementById('mgPdfCanvasBox');
    const paper = document.getElementById('mgPdfPaper');
    const pctEl = document.getElementById('mgPdfZoomPct');
    if (!stage || !box || !paper) return;

    const prevScale = Number(paper.dataset.curScale || pdfState.scale || 1);
    const s = Math.max(0.30, Math.min(4.0, pdfState.scale));
    pdfState.scale = s;

    const baseW = pdfState.baseWidth;
    paper.style.width = baseW + 'px';
    paper.style.transform = `scale(${s})`;
    paper.dataset.curScale = String(s);

    const naturalH = Math.max(paper.scrollHeight || paper.offsetHeight || 520, 260);
    box.style.width = Math.ceil(baseW * s) + 'px';
    box.style.height = Math.ceil(naturalH * s) + 'px';

    if (pctEl) pctEl.textContent = Math.round(s * 100) + '%';

    if (centerAnchor && prevScale > 0) {
      const ratio = s / prevScale;
      const targetL = (stage.scrollLeft + centerAnchor.x) * ratio - centerAnchor.x;
      const targetT = (stage.scrollTop + centerAnchor.y) * ratio - centerAnchor.y;
      stage.scrollLeft = Math.max(0, targetL);
      stage.scrollTop = Math.max(0, targetT);
    }
  }

  function computeFitScale() {
    const stage = document.getElementById('mgPdfStage');
    const availW = Math.max(240, (stage ? stage.clientWidth : window.innerWidth) - 24);
    const fit = Math.min(1.15, Math.max(0.34, availW / pdfState.baseWidth));
    pdfState.fitScale = fit;
    return fit;
  }

  function renderPdfStageContent(resetZoom) {
    const paper = document.getElementById('mgPdfPaper');
    const stage = document.getElementById('mgPdfStage');
    const btnMob = document.getElementById('mgPdfModeMobBtn');
    const btnA4 = document.getElementById('mgPdfModeA4Btn');
    if (!paper) return;

    const isMob = pdfState.mode === 'mobile' && !!pdfState.mobileHtml;
    pdfState.baseWidth = isMob ? 412 : (pdfState.customWidth || 820);
    paper.style.background = isMob ? (isLightModeActive() ? '#f8fafc' : '#081326') : '#ffffff';
    paper.style.padding = isMob ? '4px' : '16px';
    paper.innerHTML = isMob ? pdfState.mobileHtml : pdfState.a4Html;

    if (btnMob) btnMob.classList.toggle('on', isMob);
    if (btnA4) btnA4.classList.toggle('on', !isMob);

    requestAnimationFrame(() => {
      const fit = computeFitScale();
      if (resetZoom) pdfState.scale = fit;
      applyPdfTransform();
      if (resetZoom && stage) {
        stage.scrollTop = 0;
        stage.scrollLeft = 0;
      }
    });
  }

  function bindPdfStageGestures(stage) {
    if (!stage || stage.__mgPdfGesturesBound) return;
    stage.__mgPdfGesturesBound = true;

    let pinchStartDist = 0;
    let pinchStartScale = 1;
    let lastTapTime = 0;
    let lastTapX = 0;
    let lastTapY = 0;
    let touchMoved = false;

    const getTouchDist = (t0, t1) => Math.hypot(t1.clientX - t0.clientX, t1.clientY - t0.clientY);

    stage.addEventListener('touchstart', (ev) => {
      if (ev.touches.length === 2) {
        pinchStartDist = getTouchDist(ev.touches[0], ev.touches[1]);
        pinchStartScale = pdfState.scale;
        touchMoved = true;
      } else if (ev.touches.length === 1) {
        pinchStartDist = 0;
        touchMoved = false;
      }
    }, { passive: true });

    stage.addEventListener('touchmove', (ev) => {
      if (ev.touches.length === 2 && pinchStartDist > 8) {
        ev.preventDefault();
        const curDist = getTouchDist(ev.touches[0], ev.touches[1]);
        const rect = stage.getBoundingClientRect();
        const midX = ((ev.touches[0].clientX + ev.touches[1].clientX) / 2) - rect.left;
        const midY = ((ev.touches[0].clientY + ev.touches[1].clientY) / 2) - rect.top;
        pdfState.scale = Math.max(0.30, Math.min(4.0, pinchStartScale * (curDist / pinchStartDist)));
        applyPdfTransform({ x: midX, y: midY });
      } else if (ev.touches.length === 1) {
        touchMoved = true;
      }
    }, { passive: false });

    stage.addEventListener('touchend', (ev) => {
      if (ev.touches.length < 2) pinchStartDist = 0;
      if (!touchMoved && ev.changedTouches && ev.changedTouches.length === 1 && ev.touches.length === 0) {
        const now = Date.now();
        const t = ev.changedTouches[0];
        if (now - lastTapTime < 300 && Math.hypot(t.clientX - lastTapX, t.clientY - lastTapY) < 28) {
          const rect = stage.getBoundingClientRect();
          const anchor = { x: t.clientX - rect.left, y: t.clientY - rect.top };
          const target = Math.abs(pdfState.scale - pdfState.fitScale) < 0.14
            ? Math.min(2.4, Math.max(1.45, pdfState.fitScale * 2.1))
            : pdfState.fitScale;
          pdfState.scale = target;
          applyPdfTransform(anchor);
          lastTapTime = 0;
        } else {
          lastTapTime = now;
          lastTapX = t.clientX;
          lastTapY = t.clientY;
        }
      }
    }, { passive: true });

    stage.addEventListener('wheel', (ev) => {
      if (!ev.ctrlKey) return;
      ev.preventDefault();
      const rect = stage.getBoundingClientRect();
      const factor = ev.deltaY < 0 ? 1.12 : 0.89;
      pdfState.scale = Math.max(0.30, Math.min(4.0, pdfState.scale * factor));
      applyPdfTransform({ x: ev.clientX - rect.left, y: ev.clientY - rect.top });
    }, { passive: false });
  }

  function ensurePdfViewerDom() {
    injectStyles();
    let v = document.getElementById('mgPdfFreeViewer');
    if (v) return v;
    v = document.createElement('div');
    v.id = 'mgPdfFreeViewer';
    document.body.appendChild(v);
    return v;
  }

  window.MgMobilePdfViewer = {
    open(opts = {}) {
      const v = ensurePdfViewerDom();
      pdfState.open = true;
      pdfState.title = String(opts.title || 'معاينة التقرير PDF');
      pdfState.filename = String(opts.filename || 'report.pdf').replace(/[^\w\u0600-\u06FF\-\.]+/g, '_');
      if (!pdfState.filename.endsWith('.pdf')) pdfState.filename += '.pdf';
      pdfState.a4Html = String(opts.a4Html || opts.html || '<p style="text-align:center;padding:20px">لا يوجد محتوى للعرض</p>');
      pdfState.mobileHtml = String(opts.mobileHtml || '');
      pdfState.customWidth = Number(opts.baseWidth || 0) || (opts.isThermal ? 340 : 820);
      pdfState.mode = (opts.defaultMode === 'mobile' && pdfState.mobileHtml) ? 'mobile' : 'a4';
      pdfState.onWhatsApp = typeof opts.onWhatsApp === 'function' ? opts.onWhatsApp : null;
      pdfState.accountId = String(opts.accountId || '');

      const hasBothModes = Boolean(pdfState.mobileHtml && pdfState.a4Html);
      const hasWa = Boolean(pdfState.onWhatsApp || pdfState.accountId);

      v.innerHTML = `
        <div class="mgpdf-bar">
          <div class="mgpdf-row1">
            <div class="mgpdf-ttl">📄 ${esc(pdfState.title)}</div>
            <div class="mgpdf-grp">
              ${hasWa ? `<button type="button" class="mgpdf-btn mgpdf-btn-wa" onclick="window.MgMobilePdfViewer.triggerWhatsApp()">💬 واتساب</button>` : ''}
              <button type="button" class="mgpdf-btn mgpdf-btn-close" onclick="window.MgMobilePdfViewer.close()">✕ إغلاق</button>
            </div>
          </div>
          <div class="mgpdf-row2">
            <div class="mgpdf-grp">
              <button type="button" class="mgpdf-btn" onclick="window.MgMobilePdfViewer.zoomBy(-0.22)" aria-label="تصغير">➖</button>
              <button type="button" id="mgPdfZoomPct" class="mgpdf-btn mgpdf-zpct" onclick="window.MgMobilePdfViewer.fit()" title="اضغط لملاءمة الشاشة">100%</button>
              <button type="button" class="mgpdf-btn" onclick="window.MgMobilePdfViewer.zoomBy(0.22)" aria-label="تكبير">➕</button>
              <button type="button" class="mgpdf-btn" onclick="window.MgMobilePdfViewer.fit()">↔ ملاءمة</button>
            </div>
            <div class="mgpdf-grp">
              ${hasBothModes ? `<button type="button" id="mgPdfModeMobBtn" class="mgpdf-btn mgpdf-btn-mode ${pdfState.mode === 'mobile' ? 'on' : ''}" onclick="window.MgMobilePdfViewer.setMode('mobile')">📱 الجوال</button><button type="button" id="mgPdfModeA4Btn" class="mgpdf-btn mgpdf-btn-mode ${pdfState.mode === 'a4' ? 'on' : ''}" onclick="window.MgMobilePdfViewer.setMode('a4')">📄 A4</button>` : ''}
              <button type="button" id="mgPdfSaveBtn" class="mgpdf-btn mgpdf-btn-pri" onclick="window.MgMobilePdfViewer.downloadPdf()">⬇️ حفظ PDF</button>
              <button type="button" class="mgpdf-btn" onclick="window.MgMobilePdfViewer.printNative()">🖨️ طباعة</button>
            </div>
          </div>
        </div>
        <div class="mgpdf-hint">👌 كبّر وصغّر بإصبعين أو بالأزرار (+ / −) • حرّك يميناً ويساراً وأعلى وأسفل بحرية كاملة</div>
        <div id="mgPdfStage" class="mgpdf-stage">
          <div id="mgPdfCanvasBox" class="mgpdf-canvas-box">
            <div id="mgPdfPaper" class="mgpdf-paper"></div>
          </div>
        </div>`;

      v.classList.add('open');
      bindPdfStageGestures(document.getElementById('mgPdfStage'));
      renderPdfStageContent(true);
    },
    close() {
      pdfState.open = false;
      document.getElementById('mgPdfFreeViewer')?.classList.remove('open');
    },
    setMode(m) {
      if (m !== 'mobile' && m !== 'a4') return;
      pdfState.mode = m;
      renderPdfStageContent(true);
    },
    zoomBy(delta) {
      const stage = document.getElementById('mgPdfStage');
      const anchor = stage ? { x: stage.clientWidth / 2, y: stage.clientHeight / 2 } : null;
      pdfState.scale = Math.max(0.30, Math.min(4.0, pdfState.scale + Number(delta || 0)));
      applyPdfTransform(anchor);
    },
    fit() {
      pdfState.scale = computeFitScale();
      applyPdfTransform();
      const stage = document.getElementById('mgPdfStage');
      if (stage) { stage.scrollLeft = 0; stage.scrollTop = 0; }
    },
    triggerWhatsApp() {
      if (typeof pdfState.onWhatsApp === 'function') {
        pdfState.onWhatsApp();
      } else if (pdfState.accountId) {
        window.MgMobileLedgerPro2027.openWhatsAppSheet(pdfState.accountId);
      }
    },
    async downloadPdf() {
      const btn = document.getElementById('mgPdfSaveBtn');
      const prevTxt = btn ? btn.textContent : '';
      if (btn) { btn.disabled = true; btn.textContent = '⏳ جاري التجهيز...'; }
      try {
        const html2pdf = await ensureHtml2Pdf();
        const isMob = pdfState.mode === 'mobile' && !!pdfState.mobileHtml;
        const wPx = isMob ? 412 : (pdfState.customWidth || 820);
        const mobBg = isMob ? resolveCaptureShellBg(getActiveTemplate()) : '#ffffff';
        const host = document.createElement('div');
        host.style.cssText = `position:fixed;left:-10000px;top:0;width:${wPx}px;z-index:-1;background:${mobBg};padding:${isMob ? '4px' : '14px'};box-sizing:border-box;direction:rtl`;
        host.innerHTML = isMob ? pdfState.mobileHtml : pdfState.a4Html;
        document.body.appendChild(host);
        await new Promise(r => setTimeout(r, 90));
        const opt = isMob
          ? {
              margin: 4,
              filename: pdfState.filename.replace(/\.pdf$/i, '_mobile.pdf'),
              image: { type: 'jpeg', quality: 0.96 },
              html2canvas: { scale: 2, useCORS: true, width: wPx, windowWidth: wPx, backgroundColor: mobBg },
              jsPDF: { unit: 'mm', format: [115, Math.max(170, Math.ceil((host.scrollHeight || 600) * 0.285) + 12)], orientation: 'portrait' }
            }
          : {
              margin: 7,
              filename: pdfState.filename,
              image: { type: 'jpeg', quality: 0.96 },
              html2canvas: { scale: 2, useCORS: true, width: wPx, windowWidth: wPx, backgroundColor: '#ffffff' },
              jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };
        await html2pdf().set(opt).from(host).save();
        host.remove();
        notifyToast('✅ تم حفظ ملف PDF بنجاح');
      } catch (err) {
        notifyToast('⚠️ تعذر التصدير المباشر — سيتم فتح نافذة الطباعة الحرة');
        this.printNative();
      } finally {
        if (btn) { btn.disabled = false; btn.textContent = prevTxt || '⬇️ حفظ PDF'; }
      }
    },
    printNative() {
      const isMob = pdfState.mode === 'mobile' && !!pdfState.mobileHtml;
      const bodyHtml = isMob ? pdfState.mobileHtml : pdfState.a4Html;
      const w = window.open('', '_blank');
      if (!w) { window.print(); return; }
      w.document.write(`<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=0.25, maximum-scale=5.0, user-scalable=yes">
        <title>${esc(pdfState.title)}</title>
        <style>
          body{font-family:Cairo,Tajawal,Tahoma,sans-serif;margin:0;padding:12px;background:#fff;color:#090d16}
          .no-print{position:sticky;top:0;z-index:99;display:flex;justify-content:space-between;align-items:center;gap:8px;background:#08205b;color:#fff;padding:8px 12px;border-radius:10px;margin-bottom:12px}
          .no-print button{border:none;border-radius:8px;padding:7px 14px;font-family:inherit;font-size:12px;font-weight:900;cursor:pointer}
          .np-close{background:#dc2626;color:#fff}.np-print{background:#0284c7;color:#fff}
          @media print{.no-print{display:none!important}body{padding:0}}
        </style></head><body>
        <div class="no-print">
          <button type="button" class="np-close" onclick="window.close()">✕ إغلاق والرجوع</button>
          <span style="font-size:12px;font-weight:900;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${esc(pdfState.title)}</span>
          <button type="button" class="np-print" onclick="window.print()">🖨️ طباعة / PDF</button>
        </div>
        ${bodyHtml}
      </body></html>`);
      w.document.close();
    }
  };

  // ═══════════════════════════════════════════════════════════════════════════
  // EXECUTIVE 3-OPTION SHARE HUB (#mgWaMobileShareModal)
  // 1) Current Screen (exact active design & colors)
  // 2) Verified PDF (Mobile-Balanced or Official A4)
  // 3) Classic Formatted Text (+ Atomic Digital Seal)
  // Channels: WhatsApp (SVG), Email (SVG), System Share/Telegram, Save, Copy
  // ═══════════════════════════════════════════════════════════════════════════
  const waShareState = {
    accountId: '',
    tplCode: ''
  };

  const CH_SVG = {
    wa: '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M12.03 2C6.51 2 2.04 6.47 2.04 11.98c0 1.76.46 3.48 1.34 4.99L2 22l5.17-1.35a9.95 9.95 0 0 0 4.86 1.24h.01c5.51 0 9.98-4.47 9.98-9.98A9.97 9.97 0 0 0 12.03 2zm5.82 14.12c-.25.7-1.45 1.33-2 1.42-.52.08-1.18.11-1.91-.12-.44-.14-1.01-.33-1.74-.64-3.06-1.32-5.06-4.41-5.21-4.61-.15-.2-1.24-1.65-1.24-3.15s.78-2.23 1.06-2.54c.28-.3.61-.38.81-.38h.59c.19 0 .44-.07.69.53.25.61.86 2.11.94 2.26.08.15.13.33.03.53-.1.2-.15.33-.3.51-.15.18-.32.4-.46.53-.15.15-.31.32-.13.62.18.3.79 1.31 1.7 2.12 1.17 1.04 2.15 1.36 2.45 1.51.3.15.48.13.66-.08.18-.2.76-.89.96-1.19.2-.3.4-.25.68-.15.28.1 1.77.84 2.08.99.3.15.51.23.58.35.08.13.08.73-.17 1.43z"/></svg>',
    email: '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/></svg>',
    share: '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"/><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"/></svg>',
    download: '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>',
    copy: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>'
  };

  function buildWhatsAppTextForAccount(acc) {
    const r = getRate();
    const norm = normalizeLedgerRows(filterMovementsByDate(acc.movements), r, acc);
    const seal = computeStatementSeal(acc, norm.summary, norm.rows.length);
    const co = getCompanyTitleSafe();
    const sign = acc.nature === 'debit' ? '−' : (acc.nature === 'credit' ? '+' : '');
    const lines = [
      `🏛️ *${co} — كشف حساب موثّق*`,
      `👤 الحساب: *${acc.name}* (${acc.code})`,
      `🇸🇩 الرصيد المحلي: *${sign}${fmtNumSdg(acc.absSdg)} ج.س* (${acc.natureTxt})`,
      `🇺🇸 الرصيد الأجنبي: *${sign}$${fmtNumUsd(acc.absUsd)}*`,
      `💱 سعر الصرف الحالي: ${Math.round(r).toLocaleString('en-US')} ج.س`,
      `──────────`
    ];
    norm.rows.slice(-10).forEach((row) => {
      const mvLbl = row.creditSdg >= row.debitSdg
        ? `+ له: ${fmtNumSdg(row.creditSdg)} ج.س ($${fmtNumUsd(row.creditUsd)})`
        : `− عليه: ${fmtNumSdg(row.debitSdg)} ج.س ($${fmtNumUsd(row.debitUsd)})`;
      lines.push(`• ${row.date} | ${row.desc}${row.ref ? ' #' + row.ref : ''} | صرف ${Math.round(row.rate)} | ${mvLbl} | الرصيد: ${fmtSignedSdg(row.runningSdg)} ج.س (${fmtSignedUsd(row.runningUsd)})`);
    });
    lines.push(`──────────`);
    lines.push(`🔐 رمز التحقق الذري: *${seal.code}*`);
    lines.push(`🕒 ${seal.ts} • المُصدِر: ${seal.issuer}`);
    return lines.join('\n');
  }

  function copyTextSafe(text) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      return navigator.clipboard.writeText(text).catch(() => {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.cssText = 'position:fixed;left:-9999px;top:0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (_) {}
        ta.remove();
      });
    }
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.cssText = 'position:fixed;left:-9999px;top:0';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); } catch (_) {}
    ta.remove();
    return Promise.resolve();
  }

  function renderWaMobileShareSheet() {
    injectStyles();
    let m = document.getElementById('mgWaMobileShareModal');
    if (!m) {
      m = document.createElement('div');
      m.id = 'mgWaMobileShareModal';
      m.addEventListener('click', (e) => { if (e.target === m) window.MgMobileLedgerPro2027.closeWhatsAppSheet(); });
      document.body.appendChild(m);
    }
    const acc = collectAllAccounts().find(a => a.id === String(waShareState.accountId));
    if (!acc) return;

    const activeTpl = getActiveTemplate();
    waShareState.tplCode = activeTpl.codeId;
    const mode = st.shareMode || 'screen';
    const pdfLayout = st.sharePdfLayout || 'mobile';
    const phoneVal = normalizeWhatsAppPhone(acc.phone);
    const emailVal = String(acc.email || '').trim();

    let previewTitle = '';
    let previewInner = '';
    if (mode === 'screen') {
      previewTitle = `📱 معاينة الشاشة الحالية كما هي (${cleanShortName(activeTpl)}) بألوانها الكاملة`;
      previewInner = buildAccountMobileBalancedHtml(acc, activeTpl.codeId);
    } else if (mode === 'pdf') {
      previewTitle = pdfLayout === 'a4'
        ? '📄 معاينة ملف PDF الرسمي (جدول A4 موثّق بالختم الذري)'
        : `📄 معاينة ملف PDF الموزون للجوال (${cleanShortName(activeTpl)})`;
      previewInner = pdfLayout === 'a4'
        ? `<div style="zoom:.46;background:#ffffff;color:#090d16;padding:10px;border-radius:10px">${buildAccountA4StatementHtml(acc)}</div>`
        : buildAccountMobileBalancedHtml(acc, activeTpl.codeId);
    } else {
      previewTitle = '💬 معاينة التقرير التقليدي النصي (مع الختم الذري)';
      previewInner = `<pre style="margin:0;white-space:pre-wrap;font-family:Cairo,Tajawal,sans-serif;font-size:11.2px;font-weight:800;line-height:1.55;color:#ffffff;background:#091529;padding:10px;border-radius:10px;border:1px solid #334e7d">${esc(buildWhatsAppTextForAccount(acc))}</pre>`;
    }

    const pdfToggleHtml = mode === 'pdf' ? `
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:5px">
        <button type="button" class="mgl-gov-btn ${pdfLayout === 'mobile' ? 'seal' : ''}" onclick="window.MgMobileLedgerPro2027.setSharePdfLayout('mobile')">📱 PDF موزون للجوال</button>
        <button type="button" class="mgl-gov-btn ${pdfLayout === 'a4' ? 'seal' : ''}" onclick="window.MgMobileLedgerPro2027.setSharePdfLayout('a4')">📑 PDF جدول A4 رسمي</button>
      </div>` : '';

    m.innerHTML = `<div class="mgwa-sheet">
      <div class="mgwa-hdr">
        <div style="min-width:0">
          <div style="font-size:13.8px;font-weight:900;color:#fde047">📤 مركز الإرسال والمشاركة الذكي</div>
          <div style="font-size:10.6px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(acc.name)} (${esc(acc.code)}) • ${esc(cleanShortName(activeTpl))}</div>
        </div>
        <button type="button" class="mgl-ico-btn mgl-ico-close" onclick="window.MgMobileLedgerPro2027.closeWhatsAppSheet()" aria-label="إغلاق">✕</button>
      </div>
      <div class="mgwa-body">
        <div style="font-size:11px;font-weight:900">1️⃣ اختر صيغة التقرير للإرسال:</div>
        <div class="mgsh-modes">
          <button type="button" class="mgsh-mode ${mode === 'screen' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setShareMode('screen')">
            <span class="ico">📱</span>
            <span class="ttl">نفس الشاشة الحالية</span>
            <span class="sub">بنفس الألوان والتصميم</span>
          </button>
          <button type="button" class="mgsh-mode ${mode === 'pdf' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setShareMode('pdf')">
            <span class="ico">📄</span>
            <span class="ttl">ملف PDF موثّق</span>
            <span class="sub">جوال أو A4 بالختم</span>
          </button>
          <button type="button" class="mgsh-mode ${mode === 'text' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setShareMode('text')">
            <span class="ico">💬</span>
            <span class="ttl">التقرير التقليدي</span>
            <span class="sub">نص منسّق فوري</span>
          </button>
        </div>

        ${pdfToggleHtml}

        <div style="display:grid;gap:4px">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;font-size:10.4px;font-weight:900">
            <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(previewTitle)}</span>
            <button type="button" style="border:1.3px solid #38bdf8;background:#08205b;color:#fde047;border-radius:8px;padding:2.5px 8px;font-size:9.8px;font-weight:900;cursor:pointer;font-family:inherit;flex-shrink:0" onclick="window.MgMobileLedgerPro2027.previewSelectedWaInPdfViewer()">🔍 تكبير حر</button>
          </div>
          <div class="mgwa-preview-frame" id="mgWaPreviewFrame">${previewInner}</div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
          <div style="display:grid;gap:3px">
            <label for="mgWaPhoneInp" style="font-size:10px;font-weight:900">📞 رقم الواتساب (اختياري):</label>
            <input id="mgWaPhoneInp" type="tel" class="mgl-inp" style="height:33px;direction:ltr;text-align:left;font-family:Outfit,monospace;font-size:12px" value="${esc(phoneVal)}" placeholder="249XXXXXXXXX">
          </div>
          <div style="display:grid;gap:3px">
            <label for="mgWaEmailInp" style="font-size:10px;font-weight:900">📧 البريد الإلكتروني (اختياري):</label>
            <input id="mgWaEmailInp" type="email" class="mgl-inp" style="height:33px;direction:ltr;text-align:left;font-family:Outfit,monospace;font-size:11.5px" value="${esc(emailVal)}" placeholder="client@email.com">
          </div>
        </div>

        <div style="font-size:11px;font-weight:900">2️⃣ اختر قناة الإرسال:</div>
        <div class="mgsh-channels" id="mgShChannelBtns">
          <button type="button" class="mgsh-ch-btn mgsh-ch-wa" data-ch="whatsapp" onclick="window.MgMobileLedgerPro2027.executeShareChannel('whatsapp')">
            ${CH_SVG.wa}<span>إرسال عبر واتساب</span>
          </button>
          <button type="button" class="mgsh-ch-btn mgsh-ch-mail" data-ch="email" onclick="window.MgMobileLedgerPro2027.executeShareChannel('email')">
            ${CH_SVG.email}<span>الإيميل</span>
          </button>
          <button type="button" class="mgsh-ch-btn mgsh-ch-native" data-ch="native" onclick="window.MgMobileLedgerPro2027.executeShareChannel('native')">
            ${CH_SVG.share}<span>مشاركة / تيليجرام</span>
          </button>
          <button type="button" class="mgsh-ch-btn mgsh-ch-save" data-ch="download" onclick="window.MgMobileLedgerPro2027.executeShareChannel('download')">
            ${CH_SVG.download}<span>حفظ بالجهاز</span>
          </button>
          <button type="button" class="mgsh-ch-btn mgsh-ch-copy" data-ch="copy" onclick="window.MgMobileLedgerPro2027.executeShareChannel('copy')">
            ${CH_SVG.copy}<span>نسخ النص الموثّق</span>
          </button>
        </div>
      </div>
    </div>`;

    m.classList.add('open');
  }

  function triggerBlobDownload(blob, filename) {
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    setTimeout(() => { a.remove(); URL.revokeObjectURL(url); }, 1500);
  }

  async function renderOffscreenMobileNode(acc, tplCode) {
    const tpl = findTemplate(tplCode) || getActiveTemplate();
    const bg = resolveCaptureShellBg(tpl);
    const host = document.createElement('div');
    host.style.cssText = `position:fixed;left:-10000px;top:0;width:412px;z-index:-1;background:${bg};padding:4px;box-sizing:border-box;direction:rtl`;
    host.innerHTML = buildAccountMobileBalancedHtml(acc, tpl.codeId);
    document.body.appendChild(host);
    await new Promise(r => setTimeout(r, 90));
    return { host, bg };
  }

  async function generateShareBlob(acc, mode, pdfLayout) {
    const safeName = (acc.name || acc.code || 'ledger').replace(/[^\w\u0600-\u06FF]+/g, '_');
    const activeTpl = getActiveTemplate();
    if (mode === 'screen') {
      const html2pdf = await ensureHtml2Pdf();
      const { host, bg } = await renderOffscreenMobileNode(acc, activeTpl.codeId);
      const canvas = await html2pdf().from(host).set({
        html2canvas: { scale: 2, useCORS: true, width: 412, windowWidth: 412, backgroundColor: bg }
      }).toCanvas().get('canvas');
      host.remove();
      const blob = await new Promise(res => canvas.toBlob(res, 'image/png', 0.96));
      if (!blob) throw new Error('Image generation failed');
      const filename = `كشف_حساب_${safeName}.png`;
      return { blob, file: new File([blob], filename, { type: 'image/png' }), filename };
    }
    if (mode === 'pdf') {
      const html2pdf = await ensureHtml2Pdf();
      if (pdfLayout === 'a4') {
        const host = document.createElement('div');
        host.style.cssText = 'position:fixed;left:-10000px;top:0;width:820px;z-index:-1;background:#ffffff;padding:14px;box-sizing:border-box;direction:rtl';
        host.innerHTML = buildAccountA4StatementHtml(acc);
        document.body.appendChild(host);
        await new Promise(r => setTimeout(r, 90));
        const pdfBlob = await html2pdf().from(host).set({
          margin: 7,
          image: { type: 'jpeg', quality: 0.96 },
          html2canvas: { scale: 2, useCORS: true, width: 820, windowWidth: 820, backgroundColor: '#ffffff' },
          jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
        }).outputPdf('blob');
        host.remove();
        const filename = `كشف_حساب_A4_${safeName}.pdf`;
        return { blob: pdfBlob, file: new File([pdfBlob], filename, { type: 'application/pdf' }), filename };
      }
      const { host, bg } = await renderOffscreenMobileNode(acc, activeTpl.codeId);
      const hMm = Math.max(170, Math.ceil((host.scrollHeight || 620) * 0.285) + 12);
      const pdfBlob = await html2pdf().from(host).set({
        margin: 4,
        image: { type: 'jpeg', quality: 0.96 },
        html2canvas: { scale: 2, useCORS: true, width: 412, windowWidth: 412, backgroundColor: bg },
        jsPDF: { unit: 'mm', format: [115, hMm], orientation: 'portrait' }
      }).outputPdf('blob');
      host.remove();
      const filename = `كشف_حساب_جوال_${safeName}.pdf`;
      return { blob: pdfBlob, file: new File([pdfBlob], filename, { type: 'application/pdf' }), filename };
    }
    const text = buildWhatsAppTextForAccount(acc);
    const blob = new Blob([text], { type: 'text/plain;charset=utf-8' });
    const filename = `كشف_حساب_${safeName}.txt`;
    return { blob, file: new File([blob], filename, { type: 'text/plain;charset=utf-8' }), filename, text };
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // ATOMIC GOVERNANCE, DRILL-DOWN ATTACHMENT VIEWER & OFF-SCREEN ANALYTICS MODALS
  // (#mgTxDrillModal / #mgGovAuditModal / #mgLedgerAnalyticsModal)
  // ═══════════════════════════════════════════════════════════════════════════
  function openRowDrillDownModal(rowIdx) {
    const idx = Number(rowIdx);
    const row = Array.isArray(st.lastDisplayRows) ? st.lastDisplayRows[idx] : null;
    const acc = collectAllAccounts().find(a => a.id === String(st.lastActiveAccId || st.selectedId));
    if (!row || !acc) return;

    injectStyles();
    let m = document.getElementById('mgTxDrillModal');
    if (!m) {
      m = document.createElement('div');
      m.id = 'mgTxDrillModal';
      m.addEventListener('click', (e) => { if (e.target === m) window.MgMobileLedgerPro2027.closeRowDrillDown(); });
      document.body.appendChild(m);
    }

    const curRate = getRate();
    const isCr = row.creditSdg > 0.005 || row.creditUsd > 0.005;
    const isDr = !isCr && (row.debitSdg > 0.005 || row.debitUsd > 0.005);
    const mvSdg = isCr ? row.creditSdg : row.debitSdg;
    const mvUsd = isCr ? row.creditUsd : row.debitUsd;
    const signedMvUsd = isCr ? row.creditUsd : -row.debitUsd;
    const fxDeltaSdg = Math.round((curRate - row.rate) * signedMvUsd);
    const mvTitle = isCr ? '▲ معاملة دائن (+ له)' : (isDr ? '▼ معاملة مدين (− عليه)' : '⚖️ رصيد افتتاحي');
    const mvColor = isCr ? '#10b981' : (isDr ? '#f43f5e' : '#f59e0b');
    const att = resolveRowAttachment(acc.id, row);
    const singleTxt = [
      `📄 *تفاصيل قيد محاسبي موثّق — ${acc.name}*`,
      `📅 التاريخ: ${row.date}${row.ref ? ' • المرجع: #' + row.ref : ''}`,
      `📝 البيان: ${row.desc}`,
      (row.fromParty || row.toParty) ? `🔄 من: ${row.fromParty || '—'} ⬅ إلى: ${row.toParty || '—'}` : '',
      `💰 القيمة (${mvTitle}): ${fmtNumSdg(mvSdg)} ج.س | $${fmtNumUsd(mvUsd)}`,
      `💱 سعر الصرف وقت القيد: ${Math.round(row.rate).toLocaleString('en-US')} ج.س`,
      `📊 الرصيد بعد الحركة: ${fmtSignedSdg(row.runningSdg)} ج.س (${fmtSignedUsd(row.runningUsd)})`
    ].filter(Boolean).join('\n');

    m.dataset.copyText = singleTxt;
    m.dataset.phone = normalizeWhatsAppPhone(acc.phone);
    m.dataset.rowIdx = String(idx);
    m.dataset.accId = acc.id;
    m.dataset.txKey = row.txKey || row.ref || String(idx);
    m.dataset.attUrl = att ? att.url : '';
    m.dataset.attMime = att ? att.mime : '';

    const attSectionHtml = `<div class="mgl-att-box">
      <div style="display:flex;justify-content:space-between;align-items:center;font-size:11px;font-weight:900">
        <span>📎 المستند والمرفق الأصلي للقيد</span>
        <span style="font-size:9.6px;color:${att ? '#34d399' : '#fbbf24'}">${att ? '✓ مرفق أصلي متوفر' : 'معاينة السند / إرفاق صورة'}</span>
      </div>
      ${att ? (
        /pdf/i.test(att.mime || '')
          ? `<div style="padding:10px;background:#08205b;color:#fde047;border-radius:9px;text-align:center;font-size:11.5px;font-weight:900">📄 مرفق PDF أصلي مرتبط بهذا القيد</div>`
          : `<img class="mgl-att-thumb" src="${esc(att.url)}" alt="صورة الإشعار أو الفاتورة الأصلية" onclick="window.MgMobileLedgerPro2027.viewDrillAttachmentFull()">`
      ) : ''}
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
        ${att
          ? `<button type="button" class="mgl-gov-btn seal" onclick="window.MgMobileLedgerPro2027.viewDrillAttachmentFull()">🖼️ عرض الصورة بتكبير حر</button>`
          : `<button type="button" class="mgl-gov-btn seal" onclick="window.MgMobileLedgerPro2027.previewDrillVoucherDoc()">🧾 معاينة السند / الفاتورة</button>`}
        <label class="mgl-gov-btn" style="cursor:pointer;margin:0">
          <span>📷 ${att ? 'تحديث صورة الإشعار' : 'إرفاق صورة إشعار'}</span>
          <input type="file" accept="image/*,application/pdf" style="display:none" onchange="window.MgMobileLedgerPro2027.uploadDrillAttachment(this)">
        </label>
        ${att ? `<button type="button" class="mgl-gov-btn" style="grid-column:1/-1" onclick="window.MgMobileLedgerPro2027.previewDrillVoucherDoc()">🧾 معاينة نسخة السند / الفاتورة المحاسبية</button>` : ''}
      </div>
    </div>`;

    m.innerHTML = `<div class="mgwa-sheet" style="border-top-color:${mvColor}">
      <div class="mgwa-hdr" style="background:linear-gradient(135deg,#08205b,#1e3a8a);border-bottom-color:${mvColor}">
        <div style="min-width:0">
          <div style="font-size:13.5px;font-weight:900;color:#fde047">🔍 تدقيق تفاصيل القيد #${row.ref ? esc(row.ref) : (idx + 1)}</div>
          <div style="font-size:10.5px;font-weight:800">${esc(acc.name)} • ${esc(row.date)}</div>
        </div>
        <button type="button" class="mgl-ico-btn mgl-ico-close" onclick="window.MgMobileLedgerPro2027.closeRowDrillDown()" aria-label="إغلاق">✕</button>
      </div>
      <div class="mgwa-body">
        <div style="background:${mvColor}22;border:1.6px solid ${mvColor};border-radius:12px;padding:9px 11px;display:grid;gap:4px">
          <div style="display:flex;justify-content:space-between;align-items:center;font-size:11.5px;font-weight:900">
            <span>${mvTitle}</span>
            <span style="background:#08205b;color:#fde047;padding:2px 8px;border-radius:999px;font-size:10px">${esc(row.typeLabel)}</span>
          </div>
          <div style="font-size:13px;font-weight:900;line-height:1.5">${esc(row.desc)}</div>
          ${(row.fromParty || row.toParty) ? `<div style="font-size:11px;font-weight:800">من: <b>${esc(row.fromParty || '—')}</b> ⬅ إلى: <b>${esc(row.toParty || '—')}</b></div>` : ''}
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:7px">
          <div class="mgl-card" style="text-align:center">
            <small style="font-size:10px;font-weight:900">قيمة المعاملة (محلي)</small>
            <b style="font-size:15px;font-family:Outfit,monospace;color:${mvColor}">${isCr ? '+' : (isDr ? '−' : '')}${fmtNumSdg(mvSdg)} ج.س</b>
          </div>
          <div class="mgl-card" style="text-align:center">
            <small style="font-size:10px;font-weight:900">قيمة المعاملة (أجنبي)</small>
            <b style="font-size:15px;font-family:Outfit,monospace;color:${mvColor}">${isCr ? '+' : (isDr ? '−' : '')}$${fmtNumUsd(mvUsd)}</b>
          </div>
          <div class="mgl-card" style="text-align:center">
            <small style="font-size:10px;font-weight:900">الرصيد بعد القيد (محلي)</small>
            <b style="font-size:13.5px;font-family:Outfit,monospace">${fmtSignedSdg(row.runningSdg)} ج.س</b>
          </div>
          <div class="mgl-card" style="text-align:center">
            <small style="font-size:10px;font-weight:900">الرصيد بعد القيد (أجنبي)</small>
            <b style="font-size:13.5px;font-family:Outfit,monospace">${fmtSignedUsd(row.runningUsd)}</b>
          </div>
        </div>

        <div class="mgl-card" style="border-color:#f59e0b">
          <div style="display:flex;justify-content:space-between;font-size:11px;font-weight:900">
            <span>💱 سعر الصرف التاريخي وقت القيد:</span>
            <b style="font-family:Outfit,monospace">${Math.round(row.rate).toLocaleString('en-US')} ج.س</b>
          </div>
          <div style="display:flex;justify-content:space-between;font-size:11px;font-weight:900">
            <span>📈 سعر الصرف الحالي بالنظام:</span>
            <b style="font-family:Outfit,monospace">${Math.round(curRate).toLocaleString('en-US')} ج.س</b>
          </div>
          <div style="display:flex;justify-content:space-between;font-size:11px;font-weight:900;padding-top:4px;border-top:1px dashed rgba(148,163,184,.4)">
            <span>⚖️ أثر تغيّر الصرف على هذا القيد:</span>
            <b style="font-family:Outfit,monospace">${fxDeltaSdg === 0 ? '0 ج.س (ثابت)' : (fxDeltaSdg > 0 ? '+' : '−') + fmtNumSdg(Math.abs(fxDeltaSdg)) + ' ج.س'}</b>
          </div>
        </div>

        ${attSectionHtml}

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:7px">
          <button type="button" class="mgsh-ch-btn mgsh-ch-wa" style="grid-column:auto;font-size:12px" onclick="window.MgMobileLedgerPro2027.shareDrillRowWhatsApp()">
            ${CH_SVG.wa}<span>إرسال القيد واتساب</span>
          </button>
          <button type="button" class="mgsh-ch-btn mgsh-ch-save" style="font-size:12px" onclick="window.MgMobileLedgerPro2027.copyDrillRowText()">
            ${CH_SVG.copy}<span>نسخ القيد</span>
          </button>
        </div>
      </div>
    </div>`;

    m.classList.add('open');
  }

  /**
   * Dedicated Off-Screen Modal (#mgLedgerAnalyticsModal) keeping the main ledger screen spacious & uncluttered:
   *  1) Opening vs Closing Period Reconciliation (تسوية الرصيد الافتتاحي مقابل الختامي)
   *  2) High-Contrast SVG Balance Trend Sparkline (منحنى اتجاه الرصيد)
   *  3) Automated Recurring Dispatch Scheduler (جدولة الإرسال التلقائي الدوري عبر واتساب/الإيميل)
   */
  function renderReconciliationAndScheduleModal(accId) {
    const acc = collectAllAccounts().find(a => a.id === String(accId || st.selectedId));
    if (!acc) return;
    injectStyles();
    let m = document.getElementById('mgLedgerAnalyticsModal');
    if (!m) {
      m = document.createElement('div');
      m.id = 'mgLedgerAnalyticsModal';
      m.addEventListener('click', (e) => { if (e.target === m) window.MgMobileLedgerPro2027.closeReconciliationModal(); });
      document.body.appendChild(m);
    }

    const r = getRate();
    const norm = normalizeLedgerRows(filterMovementsByDate(acc.movements), r, acc);
    const sum = norm.summary;
    const rows = norm.rows;
    const deltaSdg = Math.round((sum.closeSdg - sum.openSdg) * 100) / 100;
    const deltaUsd = Math.round((sum.closeUsd - sum.openUsd) * 100) / 100;
    const trendTxt = deltaSdg < -1 ? '📉 الرصيد يتناقص (تحصيل إيجابي)' : (deltaSdg > 1 ? '📈 الرصيد يتصاعد خلال الفترة' : '⚖️ الرصيد ثابت ومستقر');
    const trendCol = deltaSdg < -1 ? '#10b981' : (deltaSdg > 1 ? '#f43f5e' : '#38bdf8');
    const firstDt = rows.length ? rows[0].date : '—';
    const lastDt = rows.length ? rows[rows.length - 1].date : '—';
    const peakSdg = rows.length ? Math.max(...rows.map(x => Math.abs(x.runningSdg))) : 0;

    const sched = getCachedAccountSched(acc.id) || { freq: 'off', channel: 'whatsapp', format_mode: 'screen', target: normalizeWhatsAppPhone(acc.phone) || acc.email || '', next_run_date: '' };

    m.innerHTML = `<div class="mgwa-sheet" style="border-top-color:#38bdf8">
      <div class="mgwa-hdr" style="background:linear-gradient(135deg,#08205b,#0369a1);border-bottom-color:#fde047">
        <div style="min-width:0">
          <div style="font-size:13.8px;font-weight:900;color:#fde047">📊 التسوية الافتتاحية والمنحنى والجدولة التلقائية</div>
          <div style="font-size:10.6px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(acc.name)} (${esc(acc.code)})</div>
        </div>
        <button type="button" class="mgl-ico-btn mgl-ico-close" onclick="window.MgMobileLedgerPro2027.closeReconciliationModal()" aria-label="إغلاق">✕</button>
      </div>
      <div class="mgwa-body">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;flex-wrap:wrap">
          <b style="font-size:12px">1️⃣ تسوية الرصيد الافتتاحي مقابل الختامي</b>
          <span style="background:${trendCol}22;color:${trendCol};border:1.2px solid ${trendCol};padding:2px 8px;border-radius:999px;font-size:10px;font-weight:900">${trendTxt}</span>
        </div>
        <div class="mgl-rec-grid">
          <div class="mgl-rec-card" style="border-right:3.5px solid #f59e0b">
            <small>📌 الرصيد الافتتاحي</small>
            <b>${fmtSignedSdg(sum.openSdg)} ج.س</b>
            <small style="font-family:Outfit,monospace">${fmtSignedUsd(sum.openUsd)}</small>
          </div>
          <div class="mgl-rec-card" style="border-right:3.5px solid #f43f5e">
            <small>▼ إجمالي المدين (+ عليه)</small>
            <b class="mgl-c-dr">${fmtNumSdg(sum.totDebitSdg)} ج.س</b>
            <small style="font-family:Outfit,monospace">$${fmtNumUsd(sum.totDebitUsd)}</small>
          </div>
          <div class="mgl-rec-card" style="border-right:3.5px solid #10b981">
            <small>▲ إجمالي الدائن (− له)</small>
            <b class="mgl-c-cr">${fmtNumSdg(sum.totCreditSdg)} ج.س</b>
            <small style="font-family:Outfit,monospace">$${fmtNumUsd(sum.totCreditUsd)}</small>
          </div>
          <div class="mgl-rec-card" style="border-right:3.5px solid #38bdf8">
            <small>🏁 الرصيد الختامي الصافي</small>
            <b>${fmtSignedSdg(sum.closeSdg)} ج.س</b>
            <small style="font-family:Outfit,monospace">${fmtSignedUsd(sum.closeUsd)} (Δ ${deltaSdg >= 0 ? '+' : '−'}${fmtNumSdg(Math.abs(deltaSdg))})</small>
          </div>
        </div>

        <div class="mgl-spark-box">
          <div style="display:flex;justify-content:space-between;align-items:center;font-size:11px;font-weight:900">
            <span>📈 منحنى اتجاه الرصيد (${rows.length} حركة)</span>
            <span style="font-size:10px;font-family:Outfit,Cairo,monospace">أعلى ذروة: ${fmtNumSdg(peakSdg)} ج.س</span>
          </div>
          ${buildBalanceSparklineSvg(rows)}
          <div style="display:flex;justify-content:space-between;font-size:9.8px;font-weight:900;font-family:Outfit,Cairo,monospace">
            <span>البداية: ${esc(firstDt)}</span>
            <span>صافي التغيّر ($): ${deltaUsd >= 0 ? '+' : '−'}$${fmtNumUsd(Math.abs(deltaUsd))}</span>
            <span>الختام: ${esc(lastDt)}</span>
          </div>
        </div>

        <div class="mgl-card" style="border-color:#10b981;gap:8px">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;flex-wrap:wrap">
            <b style="font-size:12px">⏰ 2️⃣ جدولة الإرسال التلقائي الدوري</b>
            ${sched.freq && sched.freq !== 'off' ? `<span class="mgl-conf-pill sched">الموعد القادم: ${esc(sched.next_run_date || computeNextScheduleDate(sched.freq))}</span>` : '<span style="font-size:10px;font-weight:900">غير مفعّلة</span>'}
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
            <div style="display:grid;gap:3px">
              <label for="mgSchedFreq" style="font-size:10px;font-weight:900">التكرار الدوري:</label>
              <select id="mgSchedFreq" class="mgl-inp" style="height:34px">
                <option value="off" ${sched.freq === 'off' ? 'selected' : ''}>⛔ إيقاف الجدولة</option>
                <option value="weekly_thu" ${sched.freq === 'weekly_thu' ? 'selected' : ''}>📅 أسبوعياً (كل خميس)</option>
                <option value="weekly_sat" ${sched.freq === 'weekly_sat' ? 'selected' : ''}>📅 أسبوعياً (كل سبت)</option>
                <option value="monthly_end" ${sched.freq === 'monthly_end' ? 'selected' : ''}>🗓️ شهرياً (نهاية الشهر)</option>
                <option value="monthly_1" ${sched.freq === 'monthly_1' ? 'selected' : ''}>🗓️ شهرياً (يوم 1)</option>
              </select>
            </div>
            <div style="display:grid;gap:3px">
              <label for="mgSchedChannel" style="font-size:10px;font-weight:900">قناة الإرسال:</label>
              <select id="mgSchedChannel" class="mgl-inp" style="height:34px">
                <option value="whatsapp" ${sched.channel !== 'email' ? 'selected' : ''}>🟢 واتساب</option>
                <option value="email" ${sched.channel === 'email' ? 'selected' : ''}>📧 البريد الإلكتروني</option>
              </select>
            </div>
            <div style="display:grid;gap:3px">
              <label for="mgSchedFormat" style="font-size:10px;font-weight:900">صيغة التقرير:</label>
              <select id="mgSchedFormat" class="mgl-inp" style="height:34px">
                <option value="screen" ${sched.format_mode === 'screen' ? 'selected' : ''}>📱 نفس الشاشة الحالية</option>
                <option value="pdf" ${sched.format_mode === 'pdf' ? 'selected' : ''}>📄 ملف PDF موثّق</option>
                <option value="text" ${sched.format_mode === 'text' ? 'selected' : ''}>💬 التقرير التقليدي</option>
              </select>
            </div>
            <div style="display:grid;gap:3px">
              <label for="mgSchedTarget" style="font-size:10px;font-weight:900">رقم/إيميل المستلم:</label>
              <input id="mgSchedTarget" type="text" class="mgl-inp" style="height:34px;direction:ltr;text-align:left;font-family:Outfit,monospace" value="${esc(sched.target || normalizeWhatsAppPhone(acc.phone) || acc.email || '')}" placeholder="249... أو email">
            </div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:7px">
            <button type="button" id="mgSaveSchedBtn" class="mgsh-ch-btn mgsh-ch-wa" style="grid-column:auto;font-size:11.8px" onclick="window.MgMobileLedgerPro2027.saveAccountAutoSchedule('${esc(acc.id)}')">💾 حفظ الجدولة</button>
            <button type="button" class="mgsh-ch-btn mgsh-ch-mail" style="font-size:11.8px" onclick="window.MgMobileLedgerPro2027.closeReconciliationModal();window.MgMobileLedgerPro2027.openWhatsAppSheet('${esc(acc.id)}')">📤 إرسال الآن</button>
          </div>
        </div>
      </div>
    </div>`;

    m.classList.add('open');
  }

  function openGovAuditContainer(title, subtitle, bodyHtml) {
    injectStyles();
    let m = document.getElementById('mgGovAuditModal');
    if (!m) {
      m = document.createElement('div');
      m.id = 'mgGovAuditModal';
      m.addEventListener('click', (e) => { if (e.target === m) window.MgMobileLedgerPro2027.closeGovAuditModal(); });
      document.body.appendChild(m);
    }
    m.innerHTML = `<div class="mgwa-sheet" style="border-top-color:#f59e0b">
      <div class="mgwa-hdr" style="background:linear-gradient(135deg,#08205b,#451a03);border-bottom-color:#fde047">
        <div style="min-width:0">
          <div style="font-size:13.8px;font-weight:900;color:#fde047">${title}</div>
          <div style="font-size:10.5px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(subtitle)}</div>
        </div>
        <button type="button" class="mgl-ico-btn mgl-ico-close" onclick="window.MgMobileLedgerPro2027.closeGovAuditModal()" aria-label="إغلاق">✕</button>
      </div>
      <div class="mgwa-body">${bodyHtml}</div>
    </div>`;
    m.classList.add('open');
    return m;
  }

  window.MgMobileLedgerPro2027 = {
    close() {
      st.selectorOpen = false;
      st.accDropOpen = false;
      st.accSearchActive = false;
      document.getElementById('mgLedgerProModal')?.classList.remove('open');
    },
    openBalances() {
      st.mode = 'balances';
      st.q = '';
      st.cat = 'ALL';
      st.selectorOpen = false;
      st.accDropOpen = false;
      st.accSearchActive = false;
      renderModal(true);
      document.getElementById('mgLedgerProModal')?.classList.add('open');
      if (!st.db && !window.MAGAIEES_REAL_DB) refreshLiveFromDB(true);
    },
    openLedger(accountId) {
      st.mode = 'ledger';
      st.selectorOpen = false;
      st.compactReport = false;
      st.accDropOpen = false;
      st.accSearchActive = false;
      st.ledgerAccSearch = '';
      st.q = '';
      st.dateFrom = '';
      st.dateTo = '';
      st.filtersOpen = false;
      st.selectedId = accountId ? String(accountId) : '';
      renderModal(true);
      document.getElementById('mgLedgerProModal')?.classList.add('open');
      if (!st.db && !window.MAGAIEES_REAL_DB) refreshLiveFromDB(true);
    },
    openStock() {
      st.mode = 'stock';
      st.stockFilter = 'ALL';
      st.warehouseFilter = 'ALL';
      st.q = '';
      st.selectorOpen = false;
      renderModal(true);
      document.getElementById('mgLedgerProModal')?.classList.add('open');
      if (!st.db && !window.MAGAIEES_REAL_DB && navigator.onLine) refreshLiveFromDB(true);
    },
    openAlerts() {
      st.mode = 'alerts';
      st.selectorOpen = false;
      renderModal(true);
      document.getElementById('mgLedgerProModal')?.classList.add('open');
      if (!st.db && !window.MAGAIEES_REAL_DB && navigator.onLine) refreshLiveFromDB(true);
    },
    setStockFilter(f) { st.stockFilter = f || 'ALL'; renderModal(); },
    setWarehouse(w) { st.warehouseFilter = w || 'ALL'; renderModal(); },
    setAlertFilter(f) { st.alertFilter = f || 'ALL'; renderModal(); },
    toggleFilters() {
      st.filtersOpen = !st.filtersOpen;
      renderModal();
      if (st.filtersOpen) {
        setTimeout(() => { document.getElementById('mglLedgerSearchInp')?.focus(); }, 60);
      }
    },
    toggleCompactReport() {
      st.compactReport = !st.compactReport;
      st.accDropOpen = false;
      st.accSearchActive = false;
      renderModal(true);
    },
    syncAlertsBellBadge() { syncAlertsBellBadge(); },
    printStock() {
      const db = getActiveDB();
      const items = Array.isArray(db.items) ? db.items : [];
      const dt = new Date().toLocaleDateString('ar-EG');
      const co = getCompanyTitleSafe();
      const html = `<div style="font-family:Cairo,Tahoma,sans-serif;color:#090d16;direction:rtl">
        <div style="background:#08205b;color:#fff;padding:12px 14px;border-radius:12px;border-bottom:3px solid #fde047;margin-bottom:10px;display:flex;justify-content:space-between;align-items:center">
          <div><div style="font-size:10px;font-weight:800">${esc(co)}</div><h2 style="margin:2px 0 0;font-size:15px;color:#fde047">📦 تقرير جرد المخازن والأصناف</h2></div>
          <div style="font-size:11px;font-weight:900">${esc(dt)} • ${items.length} صنف</div>
        </div>
        <table style="width:100%;border-collapse:collapse;font-size:11.5px;color:#090d16">
          <thead><tr>
            <th style="border:1px solid #94a3b8;padding:6px;background:#e2e8f0;text-align:right">الصنف</th>
            <th style="border:1px solid #94a3b8;padding:6px;background:#e2e8f0">الكمية</th>
            <th style="border:1px solid #94a3b8;padding:6px;background:#e2e8f0">الوحدة</th>
            <th style="border:1px solid #94a3b8;padding:6px;background:#e2e8f0">السعر</th>
            <th style="border:1px solid #94a3b8;padding:6px;background:#e2e8f0">القيمة</th>
          </tr></thead>
          <tbody>${items.map(it => {
            const q = num(it.stock ?? it.quantity ?? it.qty);
            const pr = num(it.salePrice ?? it.costPrice ?? it.price);
            return `<tr>
              <td style="border:1px solid #cbd5e1;padding:6px;text-align:right;font-weight:800">${esc(it.name || it.item_name)}</td>
              <td style="border:1px solid #cbd5e1;padding:6px;text-align:center;font-weight:900">${q}</td>
              <td style="border:1px solid #cbd5e1;padding:6px;text-align:center">${esc(it.unit || '')}</td>
              <td style="border:1px solid #cbd5e1;padding:6px;text-align:center">${fmtCurPlain(pr)}</td>
              <td style="border:1px solid #cbd5e1;padding:6px;text-align:center;font-weight:900">${fmtCurPlain(Math.max(0, q) * pr)}</td>
            </tr>`;
          }).join('')}</tbody>
        </table>
      </div>`;
      window.MgMobilePdfViewer.open({
        title: 'تقرير جرد المخازن والأصناف',
        filename: 'stock_inventory_report.pdf',
        a4Html: html,
        baseWidth: 760
      });
    },
    refresh() { refreshLiveFromDB(false); },
    cycleCurrency() {
      const next = st.currency === 'BOTH' ? 'SDG' : (st.currency === 'SDG' ? 'USD' : 'BOTH');
      this.setCurrency(next);
      const lbl = next === 'SDG' ? '🇸🇩 العملة المحلية فقط (ج.س)' : (next === 'USD' ? '🇺🇸 الدولار فقط ($)' : '💱 العملتان معاً (ج.س + $)');
      if (typeof window.showFloatingToast === 'function') window.showFloatingToast(lbl);
    },
    setCurrency(c) {
      st.currency = (c === 'SDG' || c === 'USD') ? c : 'BOTH';
      st.m12Mode = st.currency === 'SDG' ? 'local' : (st.currency === 'USD' ? 'foreign' : 'both');
      try { localStorage.setItem(LS_CUR_MODE, st.currency); } catch (_) {}
      renderModal();
    },
    setModel12Currency(m) {
      st.m12Mode = (m === 'local' || m === 'foreign') ? m : 'both';
      st.currency = st.m12Mode === 'local' ? 'SDG' : (st.m12Mode === 'foreign' ? 'USD' : 'BOTH');
      try { localStorage.setItem(LS_CUR_MODE, st.currency); } catch (_) {}
      renderModal();
    },
    openTemplateSelector() {
      st.selectorOpen = true;
      st.accDropOpen = false;
      st.accSearchActive = false;
      renderModal();
    },
    closeTemplateSelector() {
      st.selectorOpen = false;
      renderModal();
    },
    setSelectorTab(tab) {
      st.selectorTab = (tab === 'core' || tab === 'mobile_fx') ? tab : 'all';
      renderModal();
    },
    setTemplate(tplIdOrCode) {
      const found = findTemplate(tplIdOrCode);
      if (found) {
        st.template = found.codeId;
        st.tplGalleryOpen = false;
        st.selectorOpen = false;
        persistDefaultTemplate(found.codeId);
        renderModal(true);
        if (typeof window.showFloatingToast === 'function') {
          window.showFloatingToast(`📑 ${reportOrdinalLabel(found.num)}: «${cleanShortName(found)}»`);
        }
        return true;
      }
      return false;
    },
    toggleTemplateGallery() {
      st.selectorOpen = !st.selectorOpen;
      st.tplGalleryOpen = st.selectorOpen;
      renderModal();
    },
    getTemplates() {
      return LEDGER_TEMPLATES.map(toPublicMeta);
    },
    registerTemplate(tpl) {
      if (!tpl || !tpl.id || typeof tpl.render !== 'function') return false;
      const idx = LEDGER_TEMPLATES.findIndex(x => x.id === tpl.id || (tpl.codeId && x.codeId === tpl.codeId));
      const assignedNum = idx >= 0
        ? (tpl.num || LEDGER_TEMPLATES[idx].num || (idx + 1))
        : (tpl.num || (LEDGER_TEMPLATES.length + 1));
      const enriched = Object.assign({}, tpl, {
        num: assignedNum,
        codeId: tpl.codeId || ('tpl_' + String(assignedNum).padStart(2, '0')),
        group: tpl.group || 'core',
        badge: tpl.badge || tpl.subtitle || 'نموذج احترافي'
      });
      if (idx >= 0) LEDGER_TEMPLATES[idx] = enriched;
      else LEDGER_TEMPLATES.push(enriched);
      if (document.getElementById('mgLedgerProModal')?.classList.contains('open') && st.mode === 'ledger') {
        renderModal();
      }
      return true;
    },
    normalizeLedgerRows,
    setLedgerCat(c) { st.ledgerCat = c || 'ALL'; renderModal(); },

    // ─── UNIFIED ACCOUNT COMBOBOX + EMBEDDED CORNER LENS SEARCH (ZERO KEYBOARD DROP) ───
    toggleAccountDropdown() {
      st.accSearchActive = false;
      st.ledgerAccSearch = '';
      st.accDropOpen = !st.accDropOpen;
      updateUnifiedAccountDropOnly();
    },
    closeAccountDropdown() {
      st.accDropOpen = false;
      st.accSearchActive = false;
      st.ledgerAccSearch = '';
      const inp = document.getElementById('mglUnifiedSearchInp');
      if (inp) { inp.value = ''; inp.blur(); }
      updateUnifiedAccountDropOnly();
    },
    enterAccountSearchMode() {
      st.accSearchActive = true;
      st.accDropOpen = true;
      st.ledgerAccSearch = '';
      updateUnifiedAccountDropOnly();
      setTimeout(() => {
        const inp = document.getElementById('mglUnifiedSearchInp');
        if (inp) {
          inp.value = '';
          inp.focus();
          try { inp.setSelectionRange(0, 0); } catch (_) {}
        }
      }, 30);
    },
    exitAccountSearchMode() {
      st.accSearchActive = false;
      st.accDropOpen = false;
      st.ledgerAccSearch = '';
      clearTimeout(_searchDebounceTimer);
      const inp = document.getElementById('mglUnifiedSearchInp');
      if (inp) { inp.value = ''; inp.blur(); }
      updateUnifiedAccountDropOnly();
    },
    onUnifiedSearchInput(val) {
      st.ledgerAccSearch = String(val || '');
      st.accDropOpen = true;
      clearTimeout(_searchDebounceTimer);
      _searchDebounceTimer = setTimeout(() => { updateUnifiedAccountDropOnly(); }, 150);
    },
    commitUnifiedSearch() {
      clearTimeout(_searchDebounceTimer);
      const inp = document.getElementById('mglUnifiedSearchInp');
      if (inp) st.ledgerAccSearch = String(inp.value || '');
      const pool = getLedgerAccountPool(collectAllAccounts());
      const q = normAr(st.ledgerAccSearch);
      if (!pool.length) {
        notifyToast('⚠️ لم يتم العثور على حساب مطابق بهذا الاسم');
        updateUnifiedAccountDropOnly();
        return;
      }
      const exact = q ? pool.find(a => normAr(a.name) === q || normAr(a.code) === q) : null;
      const target = exact || pool[0];
      this.pickUnifiedAccount(target.id);
    },
    pickUnifiedAccount(id) {
      clearTimeout(_searchDebounceTimer);
      st.selectedId = String(id || '');
      st.accDropOpen = false;
      st.accSearchActive = false;
      st.ledgerAccSearch = '';
      const inp = document.getElementById('mglUnifiedSearchInp');
      if (inp) { inp.value = ''; inp.blur(); }
      renderModal(true);
    },
    // Non-destructive debounced search inside ledger movements (NEVER kills keyboard!)
    setLedgerSearch(q) {
      st.ledgerSearch = String(q || '');
      clearTimeout(_searchDebounceTimer);
      _searchDebounceTimer = setTimeout(() => { updateBodyOnly(); }, 180);
    },
    // Legacy aliases forwarding safely to unified combobox
    setLedgerAccountSearch(q) { this.onUnifiedSearchInput(q); },
    clearLedgerAccountSearch() { this.exitAccountSearchMode(); },
    pickSearchedAccount(id) { this.pickUnifiedAccount(id); },

    toggleView() {
      st.view = st.view === 'cards' ? 'table' : 'cards';
      try { localStorage.setItem(LS_VIEW_MODE, st.view); } catch (_) {}
      renderModal();
    },
    setCategory(c) { st.category = c || 'ALL'; renderModal(); },
    setNature(n) { st.nature = n || 'ALL'; renderModal(); },
    // Non-destructive debounced search in Balances / Stock (NEVER kills keyboard!)
    setSearch(q) {
      st.search = String(q || '');
      const hasQ = Boolean(st.search.trim());
      const balClr = document.getElementById('mglBalSearchClr');
      const stkClr = document.getElementById('mglStockSearchClr');
      if (balClr) balClr.classList.toggle('show', hasQ);
      if (stkClr) stkClr.classList.toggle('show', hasQ);
      clearTimeout(_searchDebounceTimer);
      _searchDebounceTimer = setTimeout(() => { updateBodyOnly(); }, 180);
    },
    clearSearch() {
      st.search = '';
      clearTimeout(_searchDebounceTimer);
      const inp = document.getElementById('mglBalSearchInp') || document.getElementById('mglStockSearchInp');
      const balClr = document.getElementById('mglBalSearchClr');
      const stkClr = document.getElementById('mglStockSearchClr');
      if (inp) { inp.value = ''; inp.focus(); }
      if (balClr) balClr.classList.remove('show');
      if (stkClr) stkClr.classList.remove('show');
      updateBodyOnly();
    },
    selectAccount(id) { this.pickUnifiedAccount(id); },
    setDatePreset(p) { st.datePreset = p || 'ALL'; renderModal(); },
    setCustomDates(from, to) { if (from !== null) st.dateFrom = from; if (to !== null) st.dateTo = to; renderModal(); },
    actionButtonsHtml,
    normalizeWhatsAppPhone,

    // ─── ATOMIC GOVERNANCE & DRILL-DOWN PUBLIC METHODS ───
    openRowDrillDown(rowIdx) { openRowDrillDownModal(rowIdx); },
    closeRowDrillDown() { document.getElementById('mgTxDrillModal')?.classList.remove('open'); },
    shareDrillRowWhatsApp() {
      const m = document.getElementById('mgTxDrillModal');
      if (!m) return;
      const txt = m.dataset.copyText || '';
      const phone = m.dataset.phone || '';
      const url = phone
        ? `https://api.whatsapp.com/send?phone=${phone}&text=${encodeURIComponent(txt)}`
        : `https://api.whatsapp.com/send?text=${encodeURIComponent(txt)}`;
      window.open(url, '_blank', 'noopener');
    },
    copyDrillRowText() {
      const m = document.getElementById('mgTxDrillModal');
      if (!m) return;
      copyTextSafe(m.dataset.copyText || '').then(() => notifyToast('✅ تم نسخ تفاصيل القيد بنجاح'));
    },
    viewDrillAttachmentFull() {
      const m = document.getElementById('mgTxDrillModal');
      if (!m) return;
      const url = m.dataset.attUrl || '';
      const mime = m.dataset.attMime || '';
      if (!url) { notifyToast('⚠️ لا يوجد مرفق محفوظ لهذا القيد'); return; }
      if (/pdf/i.test(mime) || /\.pdf(\?|$)/i.test(url)) {
        window.open(url, '_blank', 'noopener');
        return;
      }
      window.MgMobilePdfViewer.open({
        title: '🖼️ معاينة المرفق الأصلي للقيد',
        filename: 'receipt_attachment.pdf',
        a4Html: `<div style="text-align:center;background:#ffffff;padding:10px;border-radius:10px"><img src="${esc(url)}" alt="المرفق الأصلي" style="max-width:100%;height:auto;border-radius:8px;border:1.5px solid #94a3b8"></div>`,
        baseWidth: 700
      });
    },
    previewDrillVoucherDoc() {
      const m = document.getElementById('mgTxDrillModal');
      if (!m) return;
      const idx = Number(m.dataset.rowIdx || 0);
      const row = Array.isArray(st.lastDisplayRows) ? st.lastDisplayRows[idx] : null;
      const acc = collectAllAccounts().find(a => a.id === String(m.dataset.accId || st.lastActiveAccId || st.selectedId));
      if (!row || !acc) return;
      const isCr = row.creditSdg > 0.005 || row.creditUsd > 0.005;
      const mvSdg = isCr ? row.creditSdg : row.debitSdg;
      const mvUsd = isCr ? row.creditUsd : row.debitUsd;
      const co = getCompanyTitleSafe();
      const docHtml = `<div style="font-family:Cairo,Tahoma,sans-serif;color:#090d16;direction:rtl;border:2px solid #08205b;border-radius:14px;overflow:hidden">
        <div style="background:linear-gradient(135deg,#08205b,#065f46);color:#ffffff;padding:14px 16px;border-bottom:3px solid #fde047;display:flex;justify-content:space-between;align-items:center">
          <div><div style="font-size:11px;color:#fde047;font-weight:900">${esc(co)}</div><h2 style="margin:3px 0 0;font-size:17px">🧾 مستند قيد: ${esc(row.typeLabel)}</h2></div>
          <div style="text-align:left;font-size:12px;font-weight:900"><div>المرجع: #${esc(row.ref || (idx + 1))}</div><div>التاريخ: ${esc(row.date)}</div></div>
        </div>
        <div style="padding:16px;display:grid;gap:10px;font-size:13px">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;background:#f8fafc;border:1.5px solid #cbd5e1;border-radius:10px;padding:10px">
            <div><b>الحساب:</b> ${esc(acc.name)} (${esc(acc.code)})</div>
            <div><b>سعر الصرف وقت القيد:</b> ${Math.round(row.rate).toLocaleString('en-US')} ج.س</div>
            <div><b>من حساب / طرف:</b> ${esc(row.fromParty || '—')}</div>
            <div><b>إلى حساب / طرف:</b> ${esc(row.toParty || '—')}</div>
          </div>
          <div style="background:#fffbeb;border:1.5px solid #d97706;border-radius:10px;padding:11px"><b>البيان التفصيلي:</b><div style="margin-top:4px;font-size:14px;font-weight:900">${esc(row.desc)}</div></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;text-align:center">
            <div style="background:${isCr ? '#ecfdf5' : '#fff1f2'};border:2px solid ${isCr ? '#10b981' : '#f43f5e'};border-radius:10px;padding:10px">
              <div style="font-size:11px;font-weight:900">القيمة بالعملة المحلية (${isCr ? '+ له' : '− عليه'})</div>
              <div style="font-size:19px;font-weight:900;font-family:Outfit,monospace;color:${isCr ? '#047857' : '#b91c1c'}">${fmtNumSdg(mvSdg)} ج.س</div>
            </div>
            <div style="background:${isCr ? '#ecfdf5' : '#fff1f2'};border:2px solid ${isCr ? '#10b981' : '#f43f5e'};border-radius:10px;padding:10px">
              <div style="font-size:11px;font-weight:900">القيمة بالعملة الأجنبية</div>
              <div style="font-size:19px;font-weight:900;font-family:Outfit,monospace;color:${isCr ? '#047857' : '#b91c1c'}">$${fmtNumUsd(mvUsd)}</div>
            </div>
          </div>
          <div style="background:#f1f5f9;border-radius:10px;padding:9px 12px;display:flex;justify-content:space-between;font-weight:900">
            <span>الرصيد بعد هذا القيد:</span>
            <span style="font-family:Outfit,monospace">${fmtSignedSdg(row.runningSdg)} ج.س | ${fmtSignedUsd(row.runningUsd)}</span>
          </div>
        </div>
      </div>`;
      window.MgMobilePdfViewer.open({
        title: `مستند ${row.typeLabel} #${row.ref || (idx + 1)}`,
        filename: `voucher_${row.ref || (idx + 1)}.pdf`,
        a4Html: docHtml,
        baseWidth: 740
      });
    },
    uploadDrillAttachment(inputEl) {
      const file = inputEl && inputEl.files && inputEl.files[0];
      if (!file) return;
      if (file.size > 5 * 1024 * 1024) {
        notifyToast('⚠️ حجم الملف يتجاوز 5 ميجابايت');
        return;
      }
      const m = document.getElementById('mgTxDrillModal');
      if (!m) return;
      const accId = m.dataset.accId || st.selectedId;
      const txKey = m.dataset.txKey || '';
      const rowIdx = Number(m.dataset.rowIdx || 0);
      const reader = new FileReader();
      reader.onload = async () => {
        const dataUrl = String(reader.result || '');
        if (!dataUrl) return;
        notifyToast('⏳ جاري حفظ المرفق وربطه بالقيد...');
        let savedUrl = dataUrl;
        let savedMime = file.type || 'image/jpeg';
        try {
          if (typeof fetch === 'function' && navigator.onLine !== false) {
            const res = await fetch('api/statement_governance.php?action=attach_receipt', {
              method: 'POST',
              credentials: 'same-origin',
              headers: govAuthHeaders(true),
              body: JSON.stringify({ account_id: accId, tx_key: txKey, data_url: dataUrl })
            });
            const j = await res.json().catch(() => null);
            if (j && j.success && j.url) {
              savedUrl = j.url;
              savedMime = j.mime || savedMime;
            }
          }
        } catch (_) {}
        if (!st.attMap[accId]) st.attMap[accId] = {};
        st.attMap[accId][txKey] = { url: savedUrl, mime: savedMime };
        const aAll = readScopedJson(LS_ATT_CACHE, {});
        if (!aAll[accId]) aAll[accId] = {};
        aAll[accId][txKey] = { url: savedUrl, mime: savedMime };
        writeScopedJson(LS_ATT_CACHE, aAll);
        notifyToast('✅ تم ربط المرفق بالقيد بنجاح');
        openRowDrillDownModal(rowIdx);
      };
      reader.readAsDataURL(file);
    },
    openReconciliationAndScheduleModal(accId) {
      renderReconciliationAndScheduleModal(accId);
    },
    closeReconciliationModal() {
      document.getElementById('mgLedgerAnalyticsModal')?.classList.remove('open');
    },
    async saveAccountAutoSchedule(accId) {
      const acc = collectAllAccounts().find(a => a.id === String(accId || st.selectedId));
      if (!acc) return;
      const freq = document.getElementById('mgSchedFreq')?.value || 'off';
      const channel = document.getElementById('mgSchedChannel')?.value || 'whatsapp';
      const format_mode = document.getElementById('mgSchedFormat')?.value || 'screen';
      const target = String(document.getElementById('mgSchedTarget')?.value || '').trim();
      const next_run_date = computeNextScheduleDate(freq);
      const schedObj = { freq, channel, format_mode, target, next_run_date };
      const btn = document.getElementById('mgSaveSchedBtn');
      const prevTxt = btn ? btn.textContent : '';
      if (btn) { btn.disabled = true; btn.textContent = '⏳ جاري الحفظ...'; }

      st.schedMap[acc.id] = schedObj;
      const sAll = readScopedJson(LS_AUTO_SCHED, {});
      sAll[acc.id] = schedObj;
      writeScopedJson(LS_AUTO_SCHED, sAll);

      try {
        if (typeof fetch === 'function' && navigator.onLine !== false) {
          await fetch('api/statement_governance.php?action=save_schedule', {
            method: 'POST',
            credentials: 'same-origin',
            headers: govAuthHeaders(true),
            body: JSON.stringify(Object.assign({ account_id: acc.id, account_name: acc.name }, schedObj))
          });
        }
      } catch (_) {}

      if (btn) { btn.disabled = false; btn.textContent = prevTxt; }
      if (st.mode === 'ledger') updateBodyOnly();
      renderReconciliationAndScheduleModal(acc.id);
      notifyToast(freq === 'off' ? '⛔ تم إيقاف الجدولة التلقائية لهذا الحساب' : `✅ تم حفظ الجدولة التلقائية (الموعد القادم: ${next_run_date})`);
    },
    closeGovAuditModal() { document.getElementById('mgGovAuditModal')?.classList.remove('open'); },
    openGovSealModal(accId) {
      const acc = collectAllAccounts().find(a => a.id === String(accId || st.selectedId));
      if (!acc) return;
      const r = getRate();
      const norm = normalizeLedgerRows(filterMovementsByDate(acc.movements), r, acc);
      const presetLabels = { ALL: 'كل الفترات', TODAY: 'اليوم', WEEK: 'آخر 7 أيام', MONTH: 'هذا الشهر', YEAR: 'هذا العام', CUSTOM: 'فترة مخصصة' };
      const periodLabel = presetLabels[st.datePreset] || 'كل الفترات';
      const seal = computeStatementSeal(acc, norm.summary, norm.rows.length);
      const co = getCompanyTitleSafe();
      const gov = getCachedAccountGov(acc.id);
      const qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=176x176&margin=6&data=${encodeURIComponent(seal.verifyUrl)}`;
      const confirmMsg = [
        `🔐 *طلب مصادقة رصيد رسمي — ${co}*`,
        `السادة / *${acc.name}* (${acc.code})`,
        `نفيدكم بأن رصيد حسابكم لدينا حتى تاريخ *${new Date().toLocaleDateString('ar-EG')}* هو:`,
        `🇸🇩 المحلي: *${fmtSignedSdg(acc.signedSdg)} ج.س* (${acc.natureTxt})`,
        `🇺🇸 الأجنبي: *${fmtSignedUsd(acc.signedUsd)}*`,
        `🔏 رمز الختم الذري: *${seal.code}*`,
        `🔗 للمعاينة والمصادقة الإلكترونية بنقرة واحدة:`,
        seal.verifyUrl
      ].join('\n');

      const confStatusCard = gov && gov.confirm_status === 'confirmed'
        ? `<div class="mgl-card" style="border-color:#10b981;background:rgba(16,185,129,.16);text-align:center;gap:3px">
            <b style="color:#34d399;font-size:12.5px">✅ مصادَق عليه رسمياً من العميل</b>
            <div style="font-size:10.8px;font-weight:800">المصادِق: ${esc(gov.confirmed_by || 'العميل')} • ${esc(gov.confirmed_at || '')}</div>
          </div>`
        : (gov && gov.confirm_status === 'disputed'
          ? `<div class="mgl-card" style="border-color:#f59e0b;background:rgba(245,158,11,.16);gap:4px">
              <b style="color:#fbbf24;font-size:12px">⚠️ ملاحظة مسجّلة من العميل للمراجعة</b>
              <div style="font-size:11px;font-weight:800">${esc(gov.confirm_note || 'طلب مراجعة رصيد')}</div>
              <div style="font-size:10px;font-weight:800">${esc(gov.confirmed_by || '')} • ${esc(gov.confirmed_at || '')}</div>
            </div>`
          : `<div class="mgl-card" style="border-color:#38bdf8;text-align:center;font-size:11px;font-weight:900">⏳ بانتظار مصادقة العميل عبر الرابط الحي أو مسح الـ QR</div>`);

      const bodyHtml = `
        <div style="display:flex;flex-direction:column;align-items:center;gap:8px;text-align:center">
          <div style="background:#ffffff;padding:10px;border-radius:14px;border:2.5px solid #fde047;display:inline-flex">
            <img src="${qrUrl}" alt="QR التحقق الذري الحي" width="168" height="168" style="display:block;border-radius:6px">
          </div>
          <div class="mgl-seal-code" style="font-size:14px;padding:4px 12px">${esc(seal.code)}</div>
          <div style="font-size:10.6px;font-weight:800;line-height:1.5">
            <div>المُصدِر المعتمد: <b>${esc(seal.issuer)}</b> • <span style="font-family:Outfit,monospace">${esc(seal.ts)}</span></div>
            <div>الرصيد الموثّق: <b>${fmtSignedSdg(acc.signedSdg)} ج.س</b> | <b>${fmtSignedUsd(acc.signedUsd)}</b></div>
          </div>
        </div>
        ${confStatusCard}
        <div style="display:grid;gap:7px">
          <button type="button" class="mgsh-ch-btn mgsh-ch-wa" style="grid-column:auto" onclick="window.MgMobileLedgerPro2027.sendBalanceConfirmationWa('${esc(acc.id)}')">
            ${CH_SVG.wa}<span>إرسال رابط المصادقة الحي للعميل (واتساب)</span>
          </button>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
            <button type="button" class="mgsh-ch-btn mgsh-ch-mail" style="font-size:11.5px" onclick="window.open('${esc(seal.verifyUrl)}','_blank','noopener')">🌐 فتح صفحة التحقق</button>
            <button type="button" class="mgsh-ch-btn mgsh-ch-save" style="font-size:11.5px" onclick="window.MgMobileLedgerPro2027.refreshGovSealStatus('${esc(acc.id)}')">🔄 تحديث المصادقة</button>
          </div>
          <button type="button" class="mgsh-ch-btn mgsh-ch-copy" onclick="window.MgMobileLedgerPro2027.copyGovSealText()">
            ${CH_SVG.copy}<span>نسخ رابط التحقق ونص المصادقة</span>
          </button>
        </div>`;

      const m = openGovAuditContainer('🔐 الختم الذري وبوابة المصادقة الحية QR', `${acc.name} (${acc.code})`, bodyHtml);
      m.dataset.confirmMsg = confirmMsg;
      m.dataset.phone = normalizeWhatsAppPhone(acc.phone);
      registerStatementSealLive(acc, norm.summary, norm.rows.length, periodLabel);
      fetchAccountGovernanceStatus(acc.id, true);
    },
    refreshGovSealStatus(accId) {
      notifyToast('🔄 جاري فحص حالة مصادقة العميل من الخادم...');
      fetchAccountGovernanceStatus(accId, true);
      setTimeout(() => { this.openGovSealModal(accId); }, 650);
    },
    sendBalanceConfirmationWa(accId) {
      const m = document.getElementById('mgGovAuditModal');
      const acc = collectAllAccounts().find(a => a.id === String(accId || st.selectedId));
      const msg = m?.dataset.confirmMsg || '';
      const phone = m?.dataset.phone || (acc ? normalizeWhatsAppPhone(acc.phone) : '');
      if (acc) {
        const norm = normalizeLedgerRows(filterMovementsByDate(acc.movements), getRate(), acc);
        registerStatementSealLive(acc, norm.summary, norm.rows.length, st.datePreset);
        logStatementDispatch(acc, 'confirmation', 'whatsapp', phone || 'مصادقة رصيد');
        if (st.mode === 'ledger') updateBodyOnly();
      }
      const url = phone
        ? `https://api.whatsapp.com/send?phone=${phone}&text=${encodeURIComponent(msg)}`
        : `https://api.whatsapp.com/send?text=${encodeURIComponent(msg)}`;
      window.open(url, '_blank', 'noopener');
      notifyToast('✅ تم توثيق الختم على الخادم وفتح واتساب برابط المصادقة');
    },
    copyGovSealText() {
      const m = document.getElementById('mgGovAuditModal');
      copyTextSafe(m?.dataset.confirmMsg || '').then(() => notifyToast('✅ تم نسخ رابط التحقق الذري ونص المصادقة'));
    },
    openDispatchAuditModal(accId) {
      const acc = collectAllAccounts().find(a => a.id === String(accId || st.selectedId));
      if (!acc) return;
      const logs = readDispatchLog(acc.id);
      const modeMap = { screen: '📱 نفس الشاشة', pdf: '📄 ملف PDF', text: '💬 نص تقليدي', confirmation: '🔐 طلب مصادقة' };
      const chMap = { whatsapp: '🟢 واتساب', email: '📧 إيميل', native: '📤 مشاركة عامة', download: '⬇️ حفظ', copy: '📋 نسخ' };
      const bodyHtml = !logs.length
        ? `<div class="mgl-card" style="text-align:center;padding:20px;display:grid;gap:10px">
            <b style="font-size:13px">لا توجد عمليات إرسال مسجلة لهذا الحساب بعد</b>
            <span style="font-size:11px;font-weight:800">كل كشف ترسله عبر الواتساب أو الإيميل أو PDF يُسجَّل هنا تلقائياً بالوقت والرصيد والختم الذري.</span>
            <button type="button" class="mgsh-ch-btn mgsh-ch-wa" style="grid-column:auto" onclick="window.MgMobileLedgerPro2027.closeGovAuditModal();window.MgMobileLedgerPro2027.openWhatsAppSheet('${esc(acc.id)}')">📤 إرسال كشف الآن</button>
          </div>`
        : `<div style="display:grid;gap:7px">
            ${logs.slice(0, 25).map(l => `<div class="mgl-card" style="border-right:4px solid #10b981;gap:4px">
              <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;flex-wrap:wrap;font-size:11px;font-weight:900">
                <span>${esc(chMap[l.channel] || l.channel)} • ${esc(modeMap[l.mode] || l.mode)}</span>
                <span class="mgl-seal-code">${esc(l.sealCode || 'SIG')}</span>
              </div>
              <div style="font-size:10.5px;font-weight:800">🕒 ${esc(l.ts)} • المستلم: <b>${esc(l.target || '—')}</b> • المُصدِر: ${esc(l.issuer || '')}</div>
              <div style="font-size:10.5px;font-weight:900;font-family:Outfit,Cairo,monospace">الرصيد لحظة الإرسال: ${fmtSignedSdg(l.balSdg)} ج.س | ${fmtSignedUsd(l.balUsd)}</div>
            </div>`).join('')}
          </div>`;
      openGovAuditContainer(`📜 سجل إرسال وحوكمة الكشوفات (${logs.length})`, `${acc.name} (${acc.code})`, bodyHtml);
    },

    // ─── EXECUTIVE 3-OPTION SHARE HUB PUBLIC METHODS ───
    openWhatsAppSheet(id) {
      const acc = collectAllAccounts().find(a => a.id === String(id)) || collectAllAccounts().find(a => a.id === String(st.selectedId));
      if (!acc) { notifyToast('⚠️ اختر حساباً أولاً'); return; }
      waShareState.accountId = acc.id;
      waShareState.tplCode = getActiveTemplate().codeId;
      renderWaMobileShareSheet();
    },
    closeWhatsAppSheet() {
      document.getElementById('mgWaMobileShareModal')?.classList.remove('open');
    },
    setShareMode(mode) {
      st.shareMode = (mode === 'pdf' || mode === 'text') ? mode : 'screen';
      renderWaMobileShareSheet();
    },
    setSharePdfLayout(layout) {
      st.sharePdfLayout = layout === 'a4' ? 'a4' : 'mobile';
      renderWaMobileShareSheet();
    },
    selectWaTemplate(codeId) {
      const found = findTemplate(codeId);
      if (!found) return;
      waShareState.tplCode = found.codeId;
      st.waTemplate = found.codeId;
      persistWaTemplate(found.codeId);
      renderWaMobileShareSheet();
    },
    previewSelectedWaInPdfViewer() {
      const acc = collectAllAccounts().find(a => a.id === String(waShareState.accountId));
      if (!acc) return;
      const activeTpl = getActiveTemplate();
      window.MgMobilePdfViewer.open({
        title: `معاينة الكشف — ${acc.name}`,
        filename: `statement_${acc.code || acc.id}.pdf`,
        mobileHtml: buildAccountMobileBalancedHtml(acc, activeTpl.codeId),
        a4Html: buildAccountA4StatementHtml(acc),
        defaultMode: (st.shareMode === 'pdf' && st.sharePdfLayout === 'a4') ? 'a4' : 'mobile',
        accountId: acc.id,
        onWhatsApp: () => this.openWhatsAppSheet(acc.id)
      });
    },
    async executeShareChannel(channel) {
      const acc = collectAllAccounts().find(a => a.id === String(waShareState.accountId));
      if (!acc) return;
      const normForSeal = normalizeLedgerRows(filterMovementsByDate(acc.movements), getRate(), acc);
      registerStatementSealLive(acc, normForSeal.summary, normForSeal.rows.length, st.datePreset);
      const mode = st.shareMode || 'screen';
      const pdfLayout = st.sharePdfLayout || 'mobile';
      const phone = normalizeWhatsAppPhone(document.getElementById('mgWaPhoneInp')?.value || acc.phone);
      const email = String(document.getElementById('mgWaEmailInp')?.value || acc.email || '').trim();
      const textBody = buildWhatsAppTextForAccount(acc);
      const subject = `كشف حساب موثّق — ${acc.name} (${acc.code})`;
      const btn = document.querySelector(`#mgShChannelBtns [data-ch="${channel}"]`);
      const origHtml = btn ? btn.innerHTML : '';

      if (channel === 'copy') {
        await copyTextSafe(textBody);
        logStatementDispatch(acc, mode, 'copy', 'الحافظة');
        if (st.mode === 'ledger') updateBodyOnly();
        notifyToast('✅ تم نسخ التقرير الموثّق بالختم الذري');
        return;
      }

      if (mode === 'text') {
        if (channel === 'whatsapp') {
          logStatementDispatch(acc, 'text', 'whatsapp', phone || 'اختيار من واتساب');
          if (st.mode === 'ledger') updateBodyOnly();
          const url = phone
            ? `https://api.whatsapp.com/send?phone=${phone}&text=${encodeURIComponent(textBody)}`
            : `https://api.whatsapp.com/send?text=${encodeURIComponent(textBody)}`;
          window.open(url, '_blank', 'noopener');
          notifyToast('✅ تم فتح واتساب بالتقرير النصي الموثّق');
          return;
        }
        if (channel === 'email') {
          logStatementDispatch(acc, 'text', 'email', email || 'الإيميل');
          if (st.mode === 'ledger') updateBodyOnly();
          window.location.href = `mailto:${encodeURIComponent(email)}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(textBody)}`;
          notifyToast('📧 تم فتح تطبيق البريد الإلكتروني بالكشف الموثّق');
          return;
        }
        if (channel === 'download') {
          const { blob, filename } = await generateShareBlob(acc, 'text', pdfLayout);
          triggerBlobDownload(blob, filename);
          logStatementDispatch(acc, 'text', 'download', filename);
          if (st.mode === 'ledger') updateBodyOnly();
          notifyToast('✅ تم حفظ الكشف النصي بالجهاز');
          return;
        }
        if (navigator.share) {
          try {
            await navigator.share({ title: subject, text: textBody });
            logStatementDispatch(acc, 'text', 'native', 'مشاركة عامة');
            if (st.mode === 'ledger') updateBodyOnly();
            return;
          } catch (err) {
            if (err && err.name === 'AbortError') return;
          }
        }
        await copyTextSafe(textBody);
        notifyToast('📋 تم نسخ التقرير — الصقه في أي تطبيق مراسلة');
        return;
      }

      if (btn) { btn.disabled = true; btn.innerHTML = '⏳ جاري تجهيز النسخة الموثّقة...'; }
      try {
        const { blob, file, filename } = await generateShareBlob(acc, mode, pdfLayout);
        const modeLabel = mode === 'screen' ? `نفس الشاشة (${cleanShortName(getActiveTemplate())})` : `ملف PDF (${pdfLayout === 'a4' ? 'A4' : 'جوال'})`;
        const shortSummary = `📄 ${subject} — ${modeLabel}\n🇸🇩 المحلي: ${fmtSignedSdg(acc.signedSdg)} ج.س | 🇺🇸 الأجنبي: ${fmtSignedUsd(acc.signedUsd)}`;

        if (channel === 'download') {
          triggerBlobDownload(blob, filename);
          logStatementDispatch(acc, mode, 'download', filename);
          if (st.mode === 'ledger') updateBodyOnly();
          notifyToast(`✅ تم حفظ ${modeLabel} بنجاح`);
          return;
        }

        if (navigator.canShare && navigator.canShare({ files: [file] })) {
          await navigator.share({ files: [file], title: subject, text: shortSummary });
          logStatementDispatch(acc, mode, channel, channel === 'email' ? (email || 'الإيميل') : (phone || 'مشاركة مباشرة'));
          if (st.mode === 'ledger') updateBodyOnly();
          notifyToast(`✅ تم إرسال ${modeLabel} بنجاح وتوثيقه في السجل`);
          return;
        }

        triggerBlobDownload(blob, filename);
        if (channel === 'email') {
          logStatementDispatch(acc, mode, 'email', email || filename);
          if (st.mode === 'ledger') updateBodyOnly();
          window.location.href = `mailto:${encodeURIComponent(email)}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(shortSummary + '\n\n(مرفق ملف الكشف المحفوظ: ' + filename + ')')}`;
          notifyToast('📥 تم حفظ الملف وفتح الإيميل — أرفق الملف في الرسالة');
        } else {
          logStatementDispatch(acc, mode, 'whatsapp', phone || filename);
          if (st.mode === 'ledger') updateBodyOnly();
          const url = phone
            ? `https://api.whatsapp.com/send?phone=${phone}&text=${encodeURIComponent(shortSummary)}`
            : `https://api.whatsapp.com/send?text=${encodeURIComponent(shortSummary)}`;
          window.open(url, '_blank', 'noopener');
          notifyToast('📥 تم حفظ نسخة الشاشة/PDF — أرفقها مباشرة في واتساب');
        }
      } catch (err) {
        if (err && err.name === 'AbortError') return;
        notifyToast('⚠️ تعذر تجهيز الملف — يمكنك الإرسال بالتقرير النصي المباشر');
      } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = origHtml; }
      }
    },
    async sendWaMobileImage() { st.shareMode = 'screen'; return this.executeShareChannel('whatsapp'); },
    async sendWaMobilePdf() { st.shareMode = 'pdf'; return this.executeShareChannel('whatsapp'); },
    sendWaMobileText() { st.shareMode = 'text'; return this.executeShareChannel('whatsapp'); },
    shareAccountWhatsApp(id) { this.openWhatsAppSheet(id); },
    printStatement(id) {
      const acc = collectAllAccounts().find(a => a.id === String(id)) || collectAllAccounts().find(a => a.id === String(st.selectedId));
      if (!acc) return;
      const a4Html = buildAccountA4StatementHtml(acc);
      const mobileHtml = buildAccountMobileBalancedHtml(acc, getActiveTemplate().codeId);
      window.MgMobilePdfViewer.open({
        title: `دفتر الأستاذ — ${acc.name}`,
        filename: `ledger_${acc.code || acc.id}.pdf`,
        a4Html,
        mobileHtml,
        defaultMode: 'mobile',
        accountId: acc.id,
        onWhatsApp: () => this.openWhatsAppSheet(acc.id)
      });
    }
  };

  // Unified Non-Destructive 6-Flagship-Model Template Registry (tpl_01..tpl_06 + legacy alias map)
  window.LedgerTemplateRegistry = {
    getAll() { return LEDGER_TEMPLATES.map(toPublicMeta); },
    getByGroup(group) {
      if (!group || group === 'all') return LEDGER_TEMPLATES.map(toPublicMeta);
      return LEDGER_TEMPLATES.filter(t => (t.group || 'core') === group).map(toPublicMeta);
    },
    getById(idOrCode) { return findTemplate(idOrCode) || null; },
    register(tpl) { return window.MgMobileLedgerPro2027.registerTemplate(tpl); },
    getSelectedId() { const a = getActiveTemplate(); return a ? a.codeId : 'tpl_01'; },
    setSelectedId(idOrCode) { return window.MgMobileLedgerPro2027.setTemplate(idOrCode); }
  };

  const boot = () => {
    injectLauncherButtons();
    syncAlertsBellBadge();
    setTimeout(() => { injectLauncherButtons(); syncAlertsBellBadge(); }, 1600);
    setTimeout(syncAlertsBellBadge, 4500);
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
