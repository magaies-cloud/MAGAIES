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
    // Async server-side sync so chosen default persists permanently even across new devices/cache clears!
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

  const st = {
    mode: 'balances', // 'balances' | 'ledger' | 'stock' | 'alerts'
    currency: localStorage.getItem(LS_CUR_MODE) || 'BOTH', // 'SDG' | 'USD' | 'BOTH'
    view: localStorage.getItem(LS_VIEW_MODE) || 'cards', // 'cards' | 'table'
    template: readSavedTemplate(),
    tplGalleryOpen: false,
    selectorOpen: false,
    selectorTab: 'all', // 'all' | 'core' | 'mobile_fx'
    m12Mode: 'both', // 'local' | 'foreign' | 'both'
    ledgerSearch: '',
    ledgerCat: 'ALL',
    category: 'ALL', // 'ALL' | 'customer' | 'vendor' | 'bank' | 'safe'
    nature: 'ALL', // 'ALL' | 'debit' | 'credit' | 'zero'
    stockFilter: 'ALL', // 'ALL' | 'low' | 'zero' | 'ok'
    warehouseFilter: 'ALL',
    alertFilter: 'ALL', // 'ALL' | 'critical' | 'warning' | 'info'
    search: '',
    selectedId: '',
    datePreset: 'ALL', // 'ALL' | 'TODAY' | 'WEEK' | 'MONTH' | 'CUSTOM'
    dateFrom: '',
    dateTo: '',
    loading: false,
    db: null
  };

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
        list.push({
          id: String(a.id || a.code || a.name),
          code: String(a.code || a.id || ''),
          name: String(a.name || 'حساب'),
          phone: String(a.phone || ''),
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
      #mgLedgerProModal{position:fixed;inset:0;z-index:99998;background:rgba(2,6,23,.88);backdrop-filter:blur(6px);display:none;align-items:flex-end;justify-content:center;direction:rtl;font-family:Cairo,Tajawal,sans-serif}
      #mgLedgerProModal.open{display:flex}
      .mgl-sheet{width:100%;max-width:560px;height:95vh;background:#070e1d;color:#f8fafc;border-radius:24px 24px 0 0;border-top:3px solid #38bdf8;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 -12px 40px rgba(0,0,0,.6)}
      .mgl-hdr{padding:11px 13px;background:linear-gradient(135deg,#0c1931,#091225);border-bottom:1.5px solid rgba(148,163,184,.22);display:grid;gap:8px}
      .mgl-top-row{display:flex;justify-content:space-between;align-items:center;gap:6px}
      .mgl-seg{display:flex;background:rgba(15,23,42,.85);border:1.5px solid rgba(148,163,184,.28);border-radius:12px;padding:3px;gap:3px}
      .mgl-seg button{flex:1;border:none;background:transparent;color:#cbd5e1;font-family:inherit;font-size:11.5px;font-weight:900;padding:6px 8px;border-radius:9px;cursor:pointer;transition:.15s}
      .mgl-seg button.active{background:linear-gradient(135deg,#0284c7,#2563eb);color:#fff;box-shadow:0 3px 10px rgba(37,99,235,.4)}
      .mgl-cur-seg button.active{background:linear-gradient(135deg,#059669,#0d9488);color:#fff}
      .mgl-body{flex:1;overflow-y:auto;padding:11px 12px 24px;display:grid;gap:10px;align-content:start}
      .mgl-kpi-row{display:grid;grid-template-columns:repeat(3,1fr);gap:7px}
      .mgl-kpi{background:#0d1930;border:1.5px solid rgba(148,163,184,.22);border-radius:14px;padding:8px 6px;text-align:center;display:grid;gap:2px}
      .mgl-kpi small{font-size:10px;font-weight:800;opacity:.82}
      .mgl-v-main{display:block;font-size:12.5px;font-weight:900;font-family:Outfit,Cairo,monospace;line-height:1.25}
      .mgl-v-sub{display:block;font-size:10.5px;font-weight:800;font-family:Outfit,monospace;opacity:.82;color:#38bdf8}
      .mgl-chips{display:flex;gap:5px;overflow-x:auto;scrollbar-width:none;padding-bottom:2px}
      .mgl-chips::-webkit-scrollbar{display:none}
      .mgl-chip{border:1.5px solid rgba(148,163,184,.28);background:#111f3a;color:#e2e8f0;padding:5px 10px;border-radius:999px;font-size:11px;font-weight:900;white-space:nowrap;cursor:pointer;font-family:inherit}
      .mgl-chip.active{background:#0284c7;color:#fff;border-color:#38bdf8}
      .mgl-inp{width:100%;padding:8px 11px;border-radius:12px;border:1.5px solid rgba(148,163,184,.35);background:#0c172c;color:#fff;font-family:inherit;font-size:12.5px;font-weight:800}
      .mgl-card{background:#0f1c36;border:1.5px solid rgba(148,163,184,.24);border-radius:16px;padding:11px;display:grid;gap:7px;transition:transform .12s}
      .mgl-card:active{transform:scale(.99)}
      .mgl-mov{background:#0d1930;border:1.5px solid rgba(148,163,184,.22);border-right:4px solid #38bdf8;border-radius:14px;padding:10px 11px;display:grid;gap:5px}
      .mgl-mov.debit{border-right-color:#f43f5e}
      .mgl-mov.credit{border-right-color:#10b981}
      .mgl-mov.opening{border-right-color:#f59e0b}
      .mgl-pill{display:inline-flex;align-items:center;gap:3px;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:900}
      .mgl-tbl-wrap{overflow-x:auto;border-radius:14px;border:1.5px solid rgba(148,163,184,.25);background:#0b1528}
      .mgl-tbl{width:100%;border-collapse:collapse;font-size:11px;text-align:right}
      .mgl-tbl th{background:#152544;color:#e2e8f0;padding:8px 6px;font-weight:900;white-space:nowrap;border-bottom:1.5px solid rgba(148,163,184,.28)}
      .mgl-tbl td{padding:7px 6px;border-bottom:1px solid rgba(148,163,184,.14);font-weight:800;vertical-align:middle}
      .mgl-btn{border:none;border-radius:10px;padding:6px 10px;font-family:inherit;font-size:11px;font-weight:900;color:#fff;cursor:pointer;display:inline-flex;align-items:center;gap:4px}
      .mgl-hero{background:linear-gradient(135deg,#0f2347,#0b1730);border:2px solid #38bdf8;border-radius:18px;padding:12px;display:grid;gap:8px}
      /* Light Mode Royal Contrast */
      html[data-theme-mode="light"] .mgl-sheet,html[data-mode="light"] .mgl-sheet,html.light-theme .mgl-sheet{background:#f5efe4!important;color:#0f172a!important}
      html[data-theme-mode="light"] .mgl-hdr,html[data-mode="light"] .mgl-hdr,html.light-theme .mgl-hdr{background:#efe5d3!important;border-bottom-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mgl-card,html[data-mode="light"] .mgl-card,html.light-theme .mgl-card,
      html[data-theme-mode="light"] .mgl-mov,html[data-mode="light"] .mgl-mov,html.light-theme .mgl-mov,
      html[data-theme-mode="light"] .mgl-kpi,html[data-mode="light"] .mgl-kpi,html.light-theme .mgl-kpi,
      html[data-theme-mode="light"] .mgl-hero,html[data-mode="light"] .mgl-hero,html.light-theme .mgl-hero,
      html[data-theme-mode="light"] .mgl-tbl-wrap,html[data-mode="light"] .mgl-tbl-wrap,html.light-theme .mgl-tbl-wrap{background:#ffffff!important;color:#0f172a!important;border-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mgl-inp,html[data-mode="light"] .mgl-inp,html.light-theme .mgl-inp{background:#ffffff!important;color:#0f172a!important;border-color:#94a3b8!important}
      html[data-theme-mode="light"] .mgl-seg,html[data-mode="light"] .mgl-seg,html.light-theme .mgl-seg{background:#e2e8f0!important}
      html[data-theme-mode="light"] .mgl-seg button,html[data-mode="light"] .mgl-seg button,html.light-theme .mgl-seg button{color:#1e293b!important}
      html[data-theme-mode="light"] .mgl-seg button.active,html[data-mode="light"] .mgl-seg button.active,html.light-theme .mgl-seg button.active{color:#ffffff!important}
      html[data-theme-mode="light"] .mgl-chip,html[data-mode="light"] .mgl-chip,html.light-theme .mgl-chip{background:#ffffff!important;color:#0f172a!important;border-color:#94a3b8!important}
      html[data-theme-mode="light"] .mgl-chip.active,html[data-mode="light"] .mgl-chip.active,html.light-theme .mgl-chip.active{background:#0284c7!important;color:#ffffff!important}
      html[data-theme-mode="light"] .mgl-tbl th,html[data-mode="light"] .mgl-tbl th,html.light-theme .mgl-tbl th{background:#e2e8f0!important;color:#0f172a!important}
      html[data-theme-mode="light"] .mgl-v-sub,html[data-mode="light"] .mgl-v-sub,html.light-theme .mgl-v-sub{color:#0369a1!important}

      /* ═══ MULTI-SCHOOL GENERAL LEDGER TEMPLATE PICKER & 10 WORLD-CLASS MODELS ═══ */
      .mgl-tpl-box{background:linear-gradient(135deg,rgba(14,165,233,.11),rgba(245,158,11,.08)),#0b1528;border:1.6px solid rgba(56,189,248,.42);border-radius:16px;padding:9px;display:grid;gap:7px}
      .mgl-tpl-hd{display:flex;align-items:center;justify-content:space-between;gap:6px;font-size:10.8px;font-weight:900;color:#7dd3fc}
      .mgl-tpl-rail{display:flex;gap:5px;overflow-x:auto;scrollbar-width:none;padding:2px 0;-webkit-overflow-scrolling:touch}
      .mgl-tpl-rail::-webkit-scrollbar{display:none}
      .mgl-tpl-pill{border:1.5px solid rgba(148,163,184,.34);background:#101d38;color:#e2e8f0;border-radius:999px;padding:5px 10px;font-size:10.5px;font-weight:900;white-space:nowrap;cursor:pointer;display:inline-flex;align-items:center;gap:4px;font-family:inherit;transition:.14s;flex-shrink:0}
      .mgl-tpl-pill.active{background:linear-gradient(135deg,#0284c7,#0f766e);color:#fff;border-color:#fde047;box-shadow:0 4px 12px rgba(2,132,199,.42)}
      .mgl-tpl-gallery{display:grid;grid-template-columns:1fr 1fr;gap:6px;padding-top:4px;border-top:1px dashed rgba(148,163,184,.28)}
      .mgl-tpl-gcard{border:1.6px solid rgba(148,163,184,.32);background:#0f1d38;color:#f8fafc;border-radius:13px;padding:7px 8px;cursor:pointer;display:grid;gap:4px;font-family:inherit;text-align:right;transition:.14s}
      .mgl-tpl-gcard.active{background:linear-gradient(135deg,#07255c,#0f5f58);border-color:#fde047;box-shadow:0 5px 14px rgba(2,132,199,.42)}
      .mgl-swatches{display:flex;gap:3px;height:6px;border-radius:999px;overflow:hidden}
      .mgl-swatches span{flex:1;display:block;border-radius:999px}
      html[data-theme-mode="light"] .mgl-tpl-pill,html[data-mode="light"] .mgl-tpl-pill,html.light-theme .mgl-tpl-pill,
      html[data-theme-mode="light"] .mgl-tpl-gcard,html[data-mode="light"] .mgl-tpl-gcard,html.light-theme .mgl-tpl-gcard{background:#f8fafc!important;color:#0f172a!important;border-color:#94a3b8!important}
      html[data-theme-mode="light"] .mgl-tpl-pill.active,html[data-mode="light"] .mgl-tpl-pill.active,html.light-theme .mgl-tpl-pill.active,
      html[data-theme-mode="light"] .mgl-tpl-gcard.active,html[data-mode="light"] .mgl-tpl-gcard.active,html.light-theme .mgl-tpl-gcard.active{background:linear-gradient(135deg,#0284c7,#047857)!important;color:#ffffff!important;border-color:#0f172a!important}

      /* Dual-Currency Hero Summary Bar */
      .mgl-dual-hero{display:grid;grid-template-columns:1fr auto 1fr;gap:6px;align-items:stretch}
      .mgl-dh-pane{background:rgba(15,23,42,.72);border:1.4px solid rgba(148,163,184,.28);border-radius:13px;padding:7px 8px;display:grid;gap:4px}
      .mgl-dh-pane.sdg{border-color:rgba(245,158,11,.5)}
      .mgl-dh-pane.usd{border-color:rgba(56,189,248,.5)}
      .mgl-dh-ttl{font-size:9.5px;font-weight:900;opacity:.85;display:flex;justify-content:space-between}
      .mgl-dh-row{display:flex;justify-content:space-between;font-size:10px;font-weight:800}
      .mgl-dh-bal{font-size:12px;font-weight:900;font-family:Outfit,monospace;padding-top:3px;border-top:1px dashed rgba(148,163,184,.26);display:flex;justify-content:space-between;align-items:center}
      .mgl-dh-mid{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:5px 6px;border-radius:12px;background:linear-gradient(180deg,rgba(245,158,11,.22),rgba(217,119,6,.12));border:1.5px solid rgba(251,191,36,.6);text-align:center;min-width:62px}
      .mgl-dh-mid small{font-size:8.2px;color:#fde68a;font-weight:900}
      .mgl-dh-mid b{font-size:11.5px;color:#fbbf24;font-family:Outfit,monospace;font-weight:900}

      /* SCHOOL 1: Swiss Bridge Dual-Currency Ledger (Zero Horizontal Scroll!) */
      .mgl-sw-wrap{display:grid;gap:8px}
      .mgl-sw-row{background:#0c172c;border:1.5px solid rgba(148,163,184,.26);border-radius:15px;overflow:hidden;display:grid}
      .mgl-sw-row.opening{border-color:rgba(245,158,11,.65)}
      .mgl-sw-top{background:#122240;padding:6px 9px;display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap;border-bottom:1px solid rgba(148,163,184,.18)}
      .mgl-sw-desc{padding:5px 9px 6px;font-size:11.5px;font-weight:900;line-height:1.4;border-bottom:1px solid rgba(148,163,184,.15);color:#f8fafc}
      .mgl-sw-body{display:grid;grid-template-columns:1fr 64px 1fr;align-items:stretch}
      .mgl-sw-side{padding:6px 7px;display:grid;gap:3px}
      .mgl-sw-side.sdg{background:rgba(245,158,11,.04)}
      .mgl-sw-side.usd{background:rgba(56,189,248,.05)}
      .mgl-sw-shd{font-size:8.8px;font-weight:900;opacity:.8;margin-bottom:1px;display:flex;justify-content:space-between}
      .mgl-sw-kv{display:flex;justify-content:space-between;align-items:center;font-size:10.3px;font-weight:800;gap:4px}
      .mgl-sw-kv b{font-family:Outfit,monospace;font-size:11px;font-weight:900}
      .mgl-sw-bal{margin-top:2px;padding-top:3px;border-top:1px dashed rgba(148,163,184,.25);display:flex;justify-content:space-between;align-items:center;font-size:10px;font-weight:900}
      .mgl-sw-bal b{font-family:Outfit,monospace;font-size:11.5px}
      .mgl-sw-bridge{background:linear-gradient(180deg,rgba(245,158,11,.22),rgba(217,119,6,.1));border-right:1.5px solid rgba(251,191,36,.45);border-left:1.5px solid rgba(251,191,36,.45);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:4px 3px;text-align:center;gap:1px}
      .mgl-sw-bridge small{font-size:8px;color:#fde68a;font-weight:900}
      .mgl-sw-bridge b{font-size:11.2px;color:#fbbf24;font-family:Outfit,monospace;font-weight:900}
      .mgl-sw-bridge span{font-size:7.8px;opacity:.8;color:#fcd34d}
      .mgl-c-dr{color:#fb7185}.mgl-c-cr{color:#34d399}.mgl-c-bl{color:#38bdf8}.mgl-c-au{color:#fbbf24}

      /* SCHOOL 2: Private Banking Fintech Cards */
      .mgl-pf-wrap{display:grid;gap:9px}
      .mgl-pf-card{background:linear-gradient(155deg,#101d38,#0a1326);border:1.5px solid rgba(148,163,184,.28);border-right:4.5px solid #38bdf8;border-radius:18px;padding:10px 11px;display:grid;gap:7px;box-shadow:0 8px 22px rgba(0,0,0,.28)}
      .mgl-pf-card.debit{border-right-color:#f43f5e}
      .mgl-pf-card.credit{border-right-color:#10b981}
      .mgl-pf-card.opening{border-right-color:#f59e0b}
      .mgl-pf-head{display:flex;align-items:center;justify-content:space-between;gap:5px;flex-wrap:wrap}
      .mgl-pf-ratepill{background:linear-gradient(135deg,rgba(245,158,11,.26),rgba(180,83,9,.22));border:1.4px solid rgba(251,191,36,.65);color:#fde68a;padding:2px 8px;border-radius:999px;font-size:9.8px;font-weight:900;font-family:Outfit,Cairo,monospace}
      .mgl-pf-vaults{display:grid;grid-template-columns:1fr auto 1fr;gap:6px;align-items:stretch}
      .mgl-pf-v{background:rgba(2,6,23,.55);border:1.4px solid rgba(148,163,184,.24);border-radius:13px;padding:7px 8px;display:grid;gap:4px}
      .mgl-pf-v.sdg{border-top:2.5px solid #f59e0b}
      .mgl-pf-v.usd{border-top:2.5px solid #38bdf8}
      .mgl-pf-vbal{background:rgba(56,189,248,.11);border:1px solid rgba(56,189,248,.32);border-radius:9px;padding:4px 6px;display:flex;justify-content:space-between;align-items:center;font-size:10px;font-weight:900}
      .mgl-pf-vbal b{font-family:Outfit,monospace;font-size:11.2px}
      .mgl-pf-vsep{display:flex;align-items:center;justify-content:center;font-size:11px;color:#fbbf24;font-weight:900}

      /* SCHOOL 3: Classic 9-Column Dual-Currency Accountant Matrix */
      .mgl-cm-hint{font-size:9.8px;font-weight:900;color:#7dd3fc;background:rgba(2,132,199,.14);border:1px solid rgba(56,189,248,.38);border-radius:10px;padding:4px 9px;display:flex;justify-content:space-between;align-items:center}
      .mgl-cm-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch;border-radius:15px;border:1.6px solid rgba(148,163,184,.34);background:#091224}
      .mgl-cm-tbl{width:100%;min-width:680px;border-collapse:collapse;font-size:10.5px;text-align:center}
      .mgl-cm-tbl th{padding:6px 5px;font-weight:900;border:1px solid rgba(148,163,184,.22);white-space:nowrap}
      .mgl-cm-tbl td{padding:6px 5px;border:1px solid rgba(148,163,184,.16);font-weight:800;font-family:Outfit,Cairo,monospace;vertical-align:middle}
      .mgl-cm-tbl .th-sdg{background:#2d1f0a;color:#fcd34d}
      .mgl-cm-tbl .th-fx{background:#78350f;color:#fef08a;border-left:2px solid #f59e0b;border-right:2px solid #f59e0b}
      .mgl-cm-tbl .th-usd{background:#0c2742;color:#7dd3fc}
      .mgl-cm-tbl .td-fx{background:rgba(245,158,11,.13);color:#fbbf24;font-weight:900;border-left:2px solid rgba(251,191,36,.5);border-right:2px solid rgba(251,191,36,.5)}
      .mgl-cm-tbl .td-sticky{position:sticky;right:0;z-index:2;background:#0d1a33;text-align:right;min-width:138px;max-width:165px;font-family:Cairo,sans-serif;border-left:2px solid rgba(56,189,248,.45)}
      .mgl-cm-tbl thead .td-sticky{z-index:4;background:#15284a;color:#f8fafc}
      .mgl-cm-tbl tfoot td{background:#132342;font-weight:900;border-top:2px solid #38bdf8}

      /* Light Mode Overrides for ALL 3 Schools */
      html[data-theme-mode="light"] .mgl-tpl-box,html[data-mode="light"] .mgl-tpl-box,html.light-theme .mgl-tpl-box{background:#ffffff!important;border-color:#0284c7!important}
      html[data-theme-mode="light"] .mgl-tpl-hd,html[data-mode="light"] .mgl-tpl-hd,html.light-theme .mgl-tpl-hd{color:#0369a1!important}
      html[data-theme-mode="light"] .mgl-tpl-card,html[data-mode="light"] .mgl-tpl-card,html.light-theme .mgl-tpl-card{background:#f8fafc!important;color:#0f172a!important;border-color:#94a3b8!important}
      html[data-theme-mode="light"] .mgl-tpl-card.active,html[data-mode="light"] .mgl-tpl-card.active,html.light-theme .mgl-tpl-card.active{background:linear-gradient(135deg,#0284c7,#047857)!important;color:#ffffff!important;border-color:#0f172a!important}
      html[data-theme-mode="light"] .mgl-dh-pane,html[data-mode="light"] .mgl-dh-pane,html.light-theme .mgl-dh-pane,
      html[data-theme-mode="light"] .mgl-sw-row,html[data-mode="light"] .mgl-sw-row,html.light-theme .mgl-sw-row,
      html[data-theme-mode="light"] .mgl-pf-card,html[data-mode="light"] .mgl-pf-card,html.light-theme .mgl-pf-card,
      html[data-theme-mode="light"] .mgl-cm-wrap,html[data-mode="light"] .mgl-cm-wrap,html.light-theme .mgl-cm-wrap{background:#ffffff!important;color:#0f172a!important;border-color:#94a3b8!important}
      html[data-theme-mode="light"] .mgl-sw-top,html[data-mode="light"] .mgl-sw-top,html.light-theme .mgl-sw-top{background:#f1f5f9!important;color:#0f172a!important}
      html[data-theme-mode="light"] .mgl-sw-desc,html[data-mode="light"] .mgl-sw-desc,html.light-theme .mgl-sw-desc{color:#0f172a!important}
      html[data-theme-mode="light"] .mgl-sw-bridge,html[data-mode="light"] .mgl-sw-bridge,html.light-theme .mgl-sw-bridge,
      html[data-theme-mode="light"] .mgl-dh-mid,html[data-mode="light"] .mgl-dh-mid,html.light-theme .mgl-dh-mid{background:#fef3c7!important;border-color:#d97706!important}
      html[data-theme-mode="light"] .mgl-sw-bridge small,html[data-mode="light"] .mgl-sw-bridge small,html.light-theme .mgl-sw-bridge small,
      html[data-theme-mode="light"] .mgl-sw-bridge b,html[data-mode="light"] .mgl-sw-bridge b,html.light-theme .mgl-sw-bridge b,
      html[data-theme-mode="light"] .mgl-sw-bridge span,html[data-mode="light"] .mgl-sw-bridge span,html.light-theme .mgl-sw-bridge span,
      html[data-theme-mode="light"] .mgl-dh-mid small,html[data-mode="light"] .mgl-dh-mid small,html.light-theme .mgl-dh-mid small,
      html[data-theme-mode="light"] .mgl-dh-mid b,html[data-mode="light"] .mgl-dh-mid b,html.light-theme .mgl-dh-mid b{color:#92400e!important}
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

      /* ═══ COMPACT HEADER DROPDOWN TRIGGER & CATEGORIZED 16-MODEL BOTTOM-SHEET SELECTOR ═══ */
      .mgl-tpl-bar{display:flex;align-items:center;justify-content:space-between;gap:6px;background:linear-gradient(135deg,#0c1e3e,#0a162d);border:1.6px solid rgba(56,189,248,.52);border-radius:14px;padding:6px 8px}
      .mgl-tpl-trigger{flex:1;min-width:0;border:1.5px solid rgba(251,191,36,.65);background:linear-gradient(135deg,#08205b,#0f4c5c);color:#fff;border-radius:11px;padding:7px 10px;font-family:inherit;font-size:11.6px;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:6px;box-shadow:0 4px 12px rgba(2,132,199,.32);text-align:right}
      .mgl-tpl-trigger:active{transform:scale(.99)}
      .mgl-tpl-trigger .trg-main{display:flex;align-items:center;gap:6px;min-width:0;flex-wrap:wrap;line-height:1.25}
      .mgl-tpl-trigger .trg-num{background:#fde047;color:#08205b;padding:1px 6px;border-radius:999px;font-size:10px;font-family:Outfit,monospace;font-weight:900;flex-shrink:0}
      .mgl-tpl-trigger .trg-caret{font-size:12px;color:#fde047;flex-shrink:0}
      .mgl-tpl-lock-tag{font-size:9.5px;font-weight:900;color:#34d399;white-space:nowrap;flex-shrink:0}

      .mgl-sel-backdrop{position:fixed;inset:0;z-index:100005;background:rgba(2,6,23,.82);backdrop-filter:blur(5px);display:flex;align-items:flex-end;justify-content:center;direction:rtl}
      .mgl-sel-sheet{width:100%;max-width:560px;max-height:84vh;background:#081226;color:#f8fafc;border-radius:22px 22px 0 0;border-top:3px solid #f59e0b;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 -14px 40px rgba(0,0,0,.65)}
      .mgl-sel-hdr{padding:11px 13px;background:linear-gradient(135deg,#0d2147,#09162e);border-bottom:1.5px solid rgba(148,163,184,.25);display:grid;gap:8px}
      .mgl-sel-top{display:flex;align-items:center;justify-content:space-between;gap:8px}
      .mgl-sel-tabs{display:grid;grid-template-columns:repeat(3,1fr);gap:5px;background:rgba(15,23,42,.85);border:1.4px solid rgba(148,163,184,.3);border-radius:12px;padding:3px}
      .mgl-sel-tab{border:none;background:transparent;color:#cbd5e1;font-family:inherit;font-size:10.5px;font-weight:900;padding:7px 4px;border-radius:9px;cursor:pointer;transition:.14s;line-height:1.2}
      .mgl-sel-tab.active{background:linear-gradient(135deg,#0284c7,#059669);color:#fff;box-shadow:0 3px 10px rgba(2,132,199,.42)}
      .mgl-sel-list{flex:1;overflow-y:auto;padding:10px 12px 22px;display:grid;gap:7px;align-content:start}
      .mgl-sel-item{width:100%;border:1.6px solid rgba(148,163,184,.28);background:#0f1d38;color:#f8fafc;border-radius:14px;padding:9px 10px;cursor:pointer;display:grid;gap:5px;font-family:inherit;text-align:right;transition:.13s}
      .mgl-sel-item.active{background:linear-gradient(135deg,#092a66,#0c4a49);border-color:#fde047;box-shadow:0 5px 16px rgba(2,132,199,.38)}
      .mgl-sel-row1{display:flex;align-items:center;justify-content:space-between;gap:6px}
      .mgl-sel-title{display:flex;align-items:center;gap:6px;font-size:12px;font-weight:900;flex-wrap:wrap}
      .mgl-sel-num{background:rgba(56,189,248,.18);color:#7dd3fc;border:1px solid rgba(56,189,248,.45);border-radius:8px;padding:1px 6px;font-size:10px;font-family:Outfit,monospace;font-weight:900}
      .mgl-sel-item.active .mgl-sel-num{background:#fde047;color:#08205b;border-color:#fde047}
      .mgl-sel-badge{font-size:9.3px;font-weight:900;padding:2px 7px;border-radius:999px;background:rgba(245,158,11,.16);color:#fcd34d;border:1px solid rgba(245,158,11,.42);white-space:nowrap}
      .mgl-sel-badge.fx{background:rgba(16,185,129,.18);color:#34d399;border-color:rgba(16,185,129,.48)}
      .mgl-sel-check{display:inline-flex;align-items:center;gap:3px;background:#10b981;color:#fff;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:900;flex-shrink:0}
      .mgl-sel-sub{font-size:10.2px;opacity:.82;line-height:1.35}
      html[data-theme-mode="light"] .mgl-tpl-bar,html[data-mode="light"] .mgl-tpl-bar,html.light-theme .mgl-tpl-bar{background:#f8fafc!important;border-color:#0284c7!important}
      html[data-theme-mode="light"] .mgl-tpl-lock-tag,html[data-mode="light"] .mgl-tpl-lock-tag,html.light-theme .mgl-tpl-lock-tag{color:#047857!important}
      html[data-theme-mode="light"] .mgl-sel-sheet,html[data-mode="light"] .mgl-sel-sheet,html.light-theme .mgl-sel-sheet{background:#f8fafc!important;color:#0f172a!important}
      html[data-theme-mode="light"] .mgl-sel-hdr,html[data-mode="light"] .mgl-sel-hdr,html.light-theme .mgl-sel-hdr{background:#eef2f7!important;border-bottom-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mgl-sel-tabs,html[data-mode="light"] .mgl-sel-tabs,html.light-theme .mgl-sel-tabs{background:#e2e8f0!important}
      html[data-theme-mode="light"] .mgl-sel-tab,html[data-mode="light"] .mgl-sel-tab,html.light-theme .mgl-sel-tab{color:#1e293b!important}
      html[data-theme-mode="light"] .mgl-sel-tab.active,html[data-mode="light"] .mgl-sel-tab.active,html.light-theme .mgl-sel-tab.active{color:#ffffff!important}
      html[data-theme-mode="light"] .mgl-sel-item,html[data-mode="light"] .mgl-sel-item,html.light-theme .mgl-sel-item{background:#ffffff!important;color:#0f172a!important;border-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mgl-sel-item.active,html[data-mode="light"] .mgl-sel-item.active,html.light-theme .mgl-sel-item.active{background:linear-gradient(135deg,#08205b,#047857)!important;color:#ffffff!important;border-color:#f59e0b!important}
      html[data-theme-mode="light"] .mgl-sel-num,html[data-mode="light"] .mgl-sel-num,html.light-theme .mgl-sel-num{background:#e0f2fe!important;color:#0369a1!important}
      html[data-theme-mode="light"] .mgl-sel-badge,html[data-mode="light"] .mgl-sel-badge,html.light-theme .mgl-sel-badge{background:#fef3c7!important;color:#92400e!important}
      html[data-theme-mode="light"] .mgl-sel-badge.fx,html[data-mode="light"] .mgl-sel-badge.fx,html.light-theme .mgl-sel-badge.fx{background:#d1fae5!important;color:#065f46!important}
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
    return movs.filter((m) => {
      if (m.type === 'opening') return true;
      const dt = String(m.date || '').slice(0, 10);
      if (from && dt < from) return false;
      if (to && dt > to) return false;
      return true;
    });
  }

  function renderBalancesView(allAccounts) {
    const q = st.search.trim().toLowerCase();
    const filtered = allAccounts.filter((a) => {
      if (st.category !== 'ALL' && a.cat !== st.category) return false;
      if (st.nature !== 'ALL' && a.nature !== st.nature) return false;
      if (q && !`${a.name} ${a.code} ${a.phone} ${a.catLabel}`.toLowerCase().includes(q)) return false;
      return true;
    });

    const totDebitSdg = filtered.reduce((s, a) => s + (a.signedSdg > 0 ? a.signedSdg : 0), 0);
    const totCreditSdg = filtered.reduce((s, a) => s + (a.signedSdg < 0 ? Math.abs(a.signedSdg) : 0), 0);
    const liqSdg = allAccounts.filter(a => a.cat === 'bank' || a.cat === 'safe').reduce((s, a) => s + a.signedSdg, 0);

    const kpis = `
      <div class="mgl-kpi-row">
        <div class="mgl-kpi" style="border-color:rgba(244,63,94,.45)"><small style="color:#fb7185">📈 إجمالي المدين (لنا)</small>${fmtCur(totDebitSdg)}</div>
        <div class="mgl-kpi" style="border-color:rgba(245,158,11,.45)"><small style="color:#fbbf24">📉 إجمالي الدائن (علينا)</small>${fmtCur(totCreditSdg)}</div>
        <div class="mgl-kpi" style="border-color:rgba(16,185,129,.45)"><small style="color:#34d399">💎 السيولة (بنوك+خزن)</small>${fmtCur(liqSdg)}</div>
      </div>`;

    const filters = `
      <div style="display:flex;gap:6px;align-items:center">
        <input type="search" class="mgl-inp" value="${esc(st.search)}" oninput="window.MgMobileLedgerPro2027.setSearch(this.value)" placeholder="🔍 ابحث بالاسم أو الكود أو الهاتف...">
        <button type="button" class="mgl-btn" style="background:#334155;padding:8px 10px;flex-shrink:0" onclick="window.MgMobileLedgerPro2027.toggleView()">${st.view === 'cards' ? '📋 جدول' : '🃏 بطاقات'}</button>
      </div>
      <div class="mgl-chips">
        ${[['ALL', `الكل (${allAccounts.length})`], ['customer', '👥 العملاء'], ['vendor', '🏭 الموردون'], ['bank', '🏦 البنوك'], ['safe', '💰 الخزن']].map(([k, l]) =>
          `<button type="button" class="mgl-chip ${st.category === k ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setCategory('${k}')">${l}</button>`
        ).join('')}
      </div>
      <div class="mgl-chips">
        ${[['ALL', 'كل الحالات'], ['debit', '🔴 مدين (لنا)'], ['credit', '🟢 دائن (علينا)'], ['zero', '⚪ صفري']].map(([k, l]) =>
          `<button type="button" class="mgl-chip ${st.nature === k ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setNature('${k}')">${l}</button>`
        ).join('')}
      </div>`;

    let body = '';
    if (!filtered.length) {
      body = `<div class="mgl-card" style="text-align:center;padding:24px;opacity:.8">لا توجد حسابات مطابقة للبحث — المنشأة نظيفة أو جرّب تغيير الفلتر.</div>`;
    } else if (st.view === 'table') {
      body = `<div class="mgl-tbl-wrap"><table class="mgl-tbl">
        <thead><tr><th>الحساب</th><th>النوع</th><th>الرصيد</th><th>الحالة</th><th>كشف</th></tr></thead>
        <tbody>${filtered.map((a) => `<tr>
          <td><div style="font-weight:900">${esc(a.name)}</div><div style="font-size:9.5px;opacity:.7">${esc(a.code)}</div></td>
          <td><span class="mgl-pill" style="background:${a.accent}22;color:${a.accent}">${a.icon} ${a.catLabel}</span></td>
          <td style="color:${a.nature === 'debit' ? '#f43f5e' : (a.nature === 'credit' ? '#10b981' : 'inherit')}">${fmtCur(a.absSdg, a.absUsd)}</td>
          <td><span style="font-size:10px">${a.natureTxt}</span></td>
          <td><button type="button" class="mgl-btn" style="background:#0284c7;padding:4px 8px" onclick="window.MgMobileLedgerPro2027.openLedger('${esc(a.id)}')">📖</button></td>
        </tr>`).join('')}</tbody>
      </table></div>`;
    } else {
      body = filtered.map((a) => {
        const badgeBg = a.nature === 'debit' ? 'rgba(244,63,94,.16);color:#fb7185' : (a.nature === 'credit' ? 'rgba(16,185,129,.16);color:#34d399' : 'rgba(148,163,184,.18);color:#94a3b8');
        return `<div class="mgl-card" style="border-right:4px solid ${a.accent}">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
            <div>
              <div style="display:flex;align-items:center;gap:5px;flex-wrap:wrap">
                <b style="font-size:13.5px">${a.icon} ${esc(a.name)}</b>
                <span class="mgl-pill" style="background:${a.accent}22;color:${a.accent}">${a.catLabel}</span>
              </div>
              <div style="font-size:10.5px;opacity:.72;margin-top:2px">${esc(a.code)}${a.phone ? ' • 📞 ' + esc(a.phone) : ''} • ${a.movements.length} حركة</div>
            </div>
            <div style="text-align:left">
              <div style="color:${a.nature === 'debit' ? '#f43f5e' : (a.nature === 'credit' ? '#10b981' : 'inherit')}">${fmtCur(a.absSdg, a.absUsd)}</div>
              <span class="mgl-pill" style="margin-top:3px;background:${badgeBg}">${a.natureTxt}</span>
            </div>
          </div>
          <div style="display:flex;gap:6px;padding-top:4px;border-top:1px solid rgba(148,163,184,.14)">
            <button type="button" class="mgl-btn" style="flex:1;justify-content:center;background:linear-gradient(135deg,#0284c7,#2563eb)" onclick="window.MgMobileLedgerPro2027.openLedger('${esc(a.id)}')">📖 كشف الحساب (الأستاذ العام)</button>
            ${a.phone ? `<button type="button" class="mgl-btn" style="background:#059669" onclick="window.MgMobileLedgerPro2027.shareAccountWhatsApp('${esc(a.id)}')">💬 واتساب</button>` : ''}
          </div>
        </div>`;
      }).join('');
    }
    return kpis + filters + body;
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

      return {
        date: (m.type === 'opening' || rawDate === '0000-00-00' || !rawDate) ? 'افتتاحي' : rawDate,
        rawDate,
        ref: refStr,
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
   * Unified Multi-School General Ledger Template Registry (tpl_01..tpl_10 Core + tpl_11..tpl_16 Multi-Currency Mobile)
   */
  const LEDGER_TEMPLATES = [
    {
      id: 'swiss_bridge',
      codeId: 'tpl_01',
      num: 1,
      group: 'core',
      badge: 'جسر سويسري',
      swatch: ['#0c172c', '#f59e0b', '#38bdf8', '#10b981'],
      icon: '🏦',
      shortName: '1. الميزان السويسري',
      name: 'نموذج «الميزان السويسري المزدوج» (الجسر الوسطي)',
      school: 'المدرسة السويسرية المصرفية — بلا سكرول أفقي',
      subtitle: 'محلي ⟷ دولار ⟷ أجنبي',
      render(ctx) {
        const { rows, summary } = ctx;
        const rowsHtml = rows.map((row) => `
          <div class="mgl-sw-row ${row.type === 'opening' ? 'opening' : ''}">
            <div class="mgl-sw-top">
              <div style="display:flex;align-items:center;gap:5px;flex-wrap:wrap">
                <span class="mgl-pill" style="background:rgba(56,189,248,.16);color:#38bdf8">${esc(row.typeLabel)}</span>
                ${row.ref ? `<span style="font-size:10px;opacity:.8;font-family:Outfit,monospace">#${esc(row.ref)}</span>` : ''}
              </div>
              <span style="font-size:10.5px;font-family:Outfit,monospace;font-weight:900;opacity:.9">📅 ${esc(row.date)}</span>
            </div>
            <div class="mgl-sw-desc">${esc(row.desc)}</div>
            <div class="mgl-sw-body">
              <div class="mgl-sw-side sdg">
                <div class="mgl-sw-shd"><span>🇸🇩 محلي (ج.س)</span><span>${balTagAr(row.runningSdg)}</span></div>
                <div class="mgl-sw-kv"><span>مدين محلي</span><b class="mgl-c-dr">${row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—'}</b></div>
                <div class="mgl-sw-kv"><span>دائن محلي</span><b class="mgl-c-cr">${row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—'}</b></div>
                <div class="mgl-sw-bal"><span>رصيد محلي</span><b class="mgl-c-bl">${fmtSignedSdg(row.runningSdg)}</b></div>
              </div>
              <div class="mgl-sw-bridge" title="سعر الدولار في ذلك اليوم">
                <small>💱 سعر</small>
                <b>${Math.round(row.rate).toLocaleString('en-US')}</b>
                <span>ج.س / $</span>
              </div>
              <div class="mgl-sw-side usd">
                <div class="mgl-sw-shd"><span>🇺🇸 أجنبي ($)</span><span>${balTagAr(row.runningUsd)}</span></div>
                <div class="mgl-sw-kv"><span>مدين أجنبي</span><b class="mgl-c-dr">${row.debitUsd > 0.005 ? ('$' + fmtNumUsd(row.debitUsd)) : '—'}</b></div>
                <div class="mgl-sw-kv"><span>دائن أجنبي</span><b class="mgl-c-cr">${row.creditUsd > 0.005 ? ('$' + fmtNumUsd(row.creditUsd)) : '—'}</b></div>
                <div class="mgl-sw-bal"><span>رصيد أجنبي</span><b class="mgl-c-bl">${fmtSignedUsd(row.runningUsd)}</b></div>
              </div>
            </div>
          </div>`).join('');

        const footer = `
          <div class="mgl-sw-row" style="border:2px solid #38bdf8">
            <div class="mgl-sw-top" style="background:linear-gradient(135deg,#0369a1,#0f766e);color:#fff">
              <b style="font-size:11px">🏁 إجماليات الفترة والرصيد الختامي المزدوج</b>
              <span style="font-size:10px">${rows.length} قيد</span>
            </div>
            <div class="mgl-sw-body">
              <div class="mgl-sw-side sdg">
                <div class="mgl-sw-kv"><span>مجموع مدين</span><b class="mgl-c-dr">${fmtNumSdg(summary.totDebitSdg)}</b></div>
                <div class="mgl-sw-kv"><span>مجموع دائن</span><b class="mgl-c-cr">${fmtNumSdg(summary.totCreditSdg)}</b></div>
                <div class="mgl-sw-bal"><span>ختامي محلي</span><b class="mgl-c-bl">${fmtSignedSdg(summary.closeSdg)}</b></div>
              </div>
              <div class="mgl-sw-bridge">
                <small>متوسط</small>
                <b>${Math.round(summary.avgRate).toLocaleString('en-US')}</b>
                <span>ج.س/$</span>
              </div>
              <div class="mgl-sw-side usd">
                <div class="mgl-sw-kv"><span>مجموع مدين</span><b class="mgl-c-dr">$${fmtNumUsd(summary.totDebitUsd)}</b></div>
                <div class="mgl-sw-kv"><span>مجموع دائن</span><b class="mgl-c-cr">$${fmtNumUsd(summary.totCreditUsd)}</b></div>
                <div class="mgl-sw-bal"><span>ختامي أجنبي</span><b class="mgl-c-bl">${fmtSignedUsd(summary.closeUsd)}</b></div>
              </div>
            </div>
          </div>`;
        return `<div class="mgl-sw-wrap">${rowsHtml}${footer}</div>`;
      }
    },
    {
      id: 'private_fintech',
      codeId: 'tpl_02',
      num: 2,
      group: 'core',
      badge: 'بنك خاص',
      swatch: ['#101d38', '#38bdf8', '#fbbf24', '#10b981'],
      icon: '💳',
      shortName: '2. البنك الخاص',
      name: 'نموذج «بطاقات البنك الخاص الفاخرة» (Fintech)',
      school: 'مدرسة التكنولوجيا المالية للجوال (Private Banking)',
      subtitle: 'بطاقات فاخرة بوضوح فائق',
      render(ctx) {
        const { rows } = ctx;
        return `<div class="mgl-pf-wrap">${rows.map((row) => {
          const cls = row.type === 'opening' ? 'opening' : (row.debitSdg >= row.creditSdg ? 'debit' : 'credit');
          return `
          <div class="mgl-pf-card ${cls}">
            <div class="mgl-pf-head">
              <div style="display:flex;align-items:center;gap:5px;flex-wrap:wrap">
                <span style="font-size:10.5px;font-family:Outfit,monospace;font-weight:900">📅 ${esc(row.date)}</span>
                <span class="mgl-pill" style="background:rgba(56,189,248,.16);color:#38bdf8">${esc(row.typeLabel)}</span>
                ${row.ref ? `<span style="font-size:10px;opacity:.75;font-family:Outfit,monospace">#${esc(row.ref)}</span>` : ''}
              </div>
              <span class="mgl-pf-ratepill">💱 دولار اليوم: ${Math.round(row.rate).toLocaleString('en-US')} ج.س</span>
            </div>
            <div style="font-size:12px;font-weight:900;line-height:1.45">${esc(row.desc)}</div>
            <div class="mgl-pf-vaults">
              <div class="mgl-pf-v sdg">
                <div style="font-size:9.2px;font-weight:900;color:#fbbf24">🇸🇩 الجانب المحلي (ج.س)</div>
                <div class="mgl-sw-kv"><span>مدين محلي</span><b class="mgl-c-dr">${row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—'}</b></div>
                <div class="mgl-sw-kv"><span>دائن محلي</span><b class="mgl-c-cr">${row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—'}</b></div>
                <div class="mgl-pf-vbal"><span>رصيد محلي</span><b class="mgl-c-bl">${fmtSignedSdg(row.runningSdg)}</b></div>
              </div>
              <div class="mgl-pf-vsep" title="جسر سعر الدولار اليومي">⇄</div>
              <div class="mgl-pf-v usd">
                <div style="font-size:9.2px;font-weight:900;color:#38bdf8">🇺🇸 الجانب الأجنبي ($)</div>
                <div class="mgl-sw-kv"><span>مدين أجنبي</span><b class="mgl-c-dr">${row.debitUsd > 0.005 ? ('$' + fmtNumUsd(row.debitUsd)) : '—'}</b></div>
                <div class="mgl-sw-kv"><span>دائن أجنبي</span><b class="mgl-c-cr">${row.creditUsd > 0.005 ? ('$' + fmtNumUsd(row.creditUsd)) : '—'}</b></div>
                <div class="mgl-pf-vbal"><span>رصيد أجنبي</span><b class="mgl-c-bl">${fmtSignedUsd(row.runningUsd)}</b></div>
              </div>
            </div>
          </div>`;
        }).join('')}</div>`;
      }
    },
    {
      id: 'classic_matrix',
      codeId: 'tpl_03',
      num: 3,
      group: 'core',
      badge: 'جدول 9 أعمدة',
      swatch: ['#2d1f0a', '#78350f', '#0c2742', '#38bdf8'],
      icon: '📊',
      shortName: '3. الجدول الكلاسيكي',
      name: 'نموذج «الجدول المحاسبي الكلاسيكي» (9 أعمدة)',
      school: 'مدرسة دفاتر الأستاذ المطبوعة مع تجميد البيان',
      subtitle: 'جدول 9 أعمدة كامل',
      render(ctx) {
        const { rows, summary } = ctx;
        return `
          <div class="mgl-cm-hint">
            <span>📊 دفتر أستاذ 9 أعمدة (جسر الدولار في المنتصف)</span>
            <span>↔️ اسحب أفقياً</span>
          </div>
          <div class="mgl-cm-wrap">
            <table class="mgl-cm-tbl">
              <thead>
                <tr>
                  <th rowspan="2" class="td-sticky">التاريخ والبيان</th>
                  <th colspan="3" class="th-sdg">🇸🇩 العملة المحلية (ج.س)</th>
                  <th rowspan="2" class="th-fx">💱 سعر<br>الدولار</th>
                  <th colspan="3" class="th-usd">🇺🇸 العملة الأجنبية ($)</th>
                </tr>
                <tr>
                  <th class="th-sdg">مدين محلي</th>
                  <th class="th-sdg">دائن محلي</th>
                  <th class="th-sdg">رصيد محلي</th>
                  <th class="th-usd">مدين أجنبي</th>
                  <th class="th-usd">دائن أجنبي</th>
                  <th class="th-usd">رصيد أجنبي</th>
                </tr>
              </thead>
              <tbody>
                ${rows.map((row) => `<tr>
                  <td class="td-sticky">
                    <div style="font-size:9.3px;opacity:.78;font-family:Outfit,monospace">📅 ${esc(row.date)}${row.ref ? ' • #' + esc(row.ref) : ''}</div>
                    <div style="font-size:10.3px;font-weight:900;line-height:1.3">${esc(row.desc)}</div>
                  </td>
                  <td class="mgl-c-dr">${row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—'}</td>
                  <td class="mgl-c-cr">${row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—'}</td>
                  <td class="mgl-c-bl" style="font-weight:900">${fmtSignedSdg(row.runningSdg)}</td>
                  <td class="td-fx">${Math.round(row.rate).toLocaleString('en-US')}</td>
                  <td class="mgl-c-dr">${row.debitUsd > 0.005 ? ('$' + fmtNumUsd(row.debitUsd)) : '—'}</td>
                  <td class="mgl-c-cr">${row.creditUsd > 0.005 ? ('$' + fmtNumUsd(row.creditUsd)) : '—'}</td>
                  <td class="mgl-c-bl" style="font-weight:900">${fmtSignedUsd(row.runningUsd)}</td>
                </tr>`).join('')}
              </tbody>
              <tfoot>
                <tr>
                  <td class="td-sticky">🏁 الإجمالي والختامي (${rows.length})</td>
                  <td class="mgl-c-dr">${fmtNumSdg(summary.totDebitSdg)}</td>
                  <td class="mgl-c-cr">${fmtNumSdg(summary.totCreditSdg)}</td>
                  <td class="mgl-c-bl">${fmtSignedSdg(summary.closeSdg)}</td>
                  <td class="td-fx">${Math.round(summary.avgRate).toLocaleString('en-US')}</td>
                  <td class="mgl-c-dr">$${fmtNumUsd(summary.totDebitUsd)}</td>
                  <td class="mgl-c-cr">$${fmtNumUsd(summary.totCreditUsd)}</td>
                  <td class="mgl-c-bl">${fmtSignedUsd(summary.closeUsd)}</td>
                </tr>
              </tfoot>
            </table>
          </div>`;
      }
    }
  ];

  function findTemplate(idOrCode) {
    const key = String(idOrCode || '').trim();
    if (!key) return null;
    return LEDGER_TEMPLATES.find(t => t.id === key || t.codeId === key) || null;
  }

  function getActiveTemplate() {
    return findTemplate(st.template) || LEDGER_TEMPLATES[0];
  }

  function cleanShortName(t) {
    return String((t && t.shortName) || '').replace(/^\s*\d+\s*[\.\-\)]\s*/, '').trim() || String((t && t.name) || 'قالب');
  }

  function renderTemplateSelectorSheet() {
    const activeTpl = getActiveTemplate();
    const coreTpls = LEDGER_TEMPLATES.filter(t => (t.group || 'core') === 'core');
    const fxTpls = LEDGER_TEMPLATES.filter(t => t.group === 'mobile_fx');
    const list = st.selectorTab === 'core' ? coreTpls : (st.selectorTab === 'mobile_fx' ? fxTpls : LEDGER_TEMPLATES);

    return `
      <div id="mglTplSelectorSheet" class="mgl-sel-backdrop" onclick="if(event.target===this)window.MgMobileLedgerPro2027.closeTemplateSelector()">
        <div class="mgl-sel-sheet" role="dialog" aria-modal="true" aria-label="اختيار قالب دفتر الأستاذ العام">
          <div class="mgl-sel-hdr">
            <div class="mgl-sel-top">
              <div>
                <b style="font-size:13.5px">🎨 اختيار قالب دفتر الأستاذ (${LEDGER_TEMPLATES.length} نموذجاً)</b>
                <div style="font-size:10px;opacity:.82">القالب المثبت حالياً: <b style="color:#fde047">(${activeTpl.num}) ${esc(cleanShortName(activeTpl))}</b> • يُحفظ تلقائياً</div>
              </div>
              <button type="button" class="mgl-btn" style="background:#dc2626;border-radius:999px;padding:6px 10px" onclick="window.MgMobileLedgerPro2027.closeTemplateSelector()">✕</button>
            </div>
            <div class="mgl-sel-tabs" role="tablist">
              <button type="button" class="mgl-sel-tab ${st.selectorTab === 'all' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setSelectorTab('all')">الكل (${LEDGER_TEMPLATES.length})</button>
              <button type="button" class="mgl-sel-tab ${st.selectorTab === 'core' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setSelectorTab('core')">النماذج الأساسية (${coreTpls.length})</button>
              <button type="button" class="mgl-sel-tab ${st.selectorTab === 'mobile_fx' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setSelectorTab('mobile_fx')">متعددة العملات للجوال (${fxTpls.length})</button>
            </div>
          </div>
          <div class="mgl-sel-list">
            ${list.map((t) => {
              const isAct = (t.codeId === activeTpl.codeId || t.id === activeTpl.id);
              const isFx = t.group === 'mobile_fx';
              const numPad = String(t.num || 0).padStart(2, '0');
              const sw = Array.isArray(t.swatch) && t.swatch.length ? t.swatch : ['#0c172c', '#f59e0b', '#38bdf8', '#10b981'];
              return `
                <button type="button" class="mgl-sel-item ${isAct ? 'active' : ''}" data-tpl-code="${esc(t.codeId)}" data-tpl-id="${esc(t.id)}" onclick="window.MgMobileLedgerPro2027.setTemplate('${esc(t.codeId)}')">
                  <div class="mgl-swatches">${sw.map(c => `<span style="background:${c}"></span>`).join('')}</div>
                  <div class="mgl-sel-row1">
                    <div class="mgl-sel-title">
                      <span class="mgl-sel-num">${numPad}</span>
                      <span>${t.icon}</span>
                      <span>${esc(cleanShortName(t))}</span>
                      <span class="mgl-sel-badge ${isFx ? 'fx' : ''}">${esc(t.badge || t.subtitle)}</span>
                    </div>
                    ${isAct ? '<span class="mgl-sel-check">✓ المثبت</span>' : ''}
                  </div>
                  <div class="mgl-sel-sub">${esc(t.name)} — ${esc(t.subtitle)}</div>
                </button>`;
            }).join('')}
          </div>
        </div>
      </div>`;
  }

  function renderLedgerView(allAccounts) {
    const filteredAccs = allAccounts.filter((a) => st.ledgerCat === 'ALL' || a.cat === st.ledgerCat);
    const accPool = filteredAccs.length ? filteredAccs : allAccounts;
    const acc = accPool.find(a => a.id === st.selectedId) || accPool[0] || null;
    if (acc && st.selectedId !== acc.id) st.selectedId = acc.id;

    const activeTpl = getActiveTemplate();
    const presetLabels = { ALL: 'جميع الفترات (مفتوحة)', TODAY: 'اليوم', WEEK: 'آخر 7 أيام', MONTH: 'هذا الشهر', CUSTOM: 'فترة مخصصة' };
    const periodLabel = presetLabels[st.datePreset] || 'جميع الفترات';

    // 1. Compact High-Contrast Report Header Template Dropdown Trigger (zero report width stolen!)
    const templateTrigger = `
      <div class="mgl-tpl-bar">
        <button type="button" id="mglTplDropdownBtn" class="mgl-tpl-trigger" onclick="window.MgMobileLedgerPro2027.openTemplateSelector()" title="${esc(activeTpl.name)}">
          <span class="trg-main">
            <span class="trg-num">القالب (${activeTpl.num})</span>
            <span>${activeTpl.icon} ${esc(cleanShortName(activeTpl))}</span>
          </span>
          <span class="trg-caret">▾</span>
        </button>
        <span class="mgl-tpl-lock-tag" title="مثبّت دائماً في الجهاز والسيرفر حتى تغييره يدوياً">🔒 مثبت (${LEDGER_TEMPLATES.length})</span>
      </div>`;

    // 2. Account Picker (choose person/account, date period & search inside statement)
    const picker = `
      <div style="display:grid;gap:6px">
        <div class="mgl-chips">
          ${[['ALL', `الكل (${allAccounts.length})`], ['customer', '👥 العملاء'], ['vendor', '🏭 الموردون'], ['bank', '🏦 البنوك'], ['safe', '💰 الخزن']].map(([k, l]) =>
            `<button type="button" class="mgl-chip ${st.ledgerCat === k ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setLedgerCat('${k}')">${l}</button>`
          ).join('')}
        </div>
        <div style="display:flex;gap:6px;align-items:center">
          <select class="mgl-inp" style="flex:1" onchange="window.MgMobileLedgerPro2027.selectAccount(this.value)">
            ${accPool.length ? accPool.map(a => `<option value="${esc(a.id)}" ${acc && a.id === acc.id ? 'selected' : ''}>${a.icon} ${esc(a.name)} — (${a.catLabel}) [${fmtCurPlain(a.absSdg, a.absUsd)}]</option>`).join('') : '<option value="">لا توجد حسابات مسجلة</option>'}
          </select>
        </div>
        <div style="display:flex;gap:6px;align-items:center">
          <input type="search" id="mglLedgerSearchInp" class="mgl-inp" value="${esc(st.ledgerSearch)}" oninput="window.MgMobileLedgerPro2027.setLedgerSearch(this.value)" placeholder="🔎 ابحث داخل الكشف برقم الفاتورة أو التحويل أو البيان...">
        </div>
        <div class="mgl-chips">
          ${[['ALL', 'كل الفترات'], ['TODAY', 'اليوم'], ['WEEK', 'آخر 7 أيام'], ['MONTH', 'هذا الشهر'], ['CUSTOM', '📅 فترة مخصصة']].map(([k, l]) =>
            `<button type="button" class="mgl-chip ${st.datePreset === k ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setDatePreset('${k}')">${l}</button>`
          ).join('')}
        </div>
        ${st.datePreset === 'CUSTOM' ? `<div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
          <input type="date" class="mgl-inp" value="${esc(st.dateFrom)}" onchange="window.MgMobileLedgerPro2027.setCustomDates(this.value, null)">
          <input type="date" class="mgl-inp" value="${esc(st.dateTo)}" onchange="window.MgMobileLedgerPro2027.setCustomDates(null, this.value)">
        </div>` : ''}
      </div>`;

    if (!acc) return templateTrigger + picker + `<div class="mgl-card" style="text-align:center;padding:24px">لا توجد حسابات لعرض دفتر الأستاذ بعد.</div>`;

    const r = getRate();
    const dateFiltered = filterMovementsByDate(acc.movements);
    const normalized = normalizeLedgerRows(dateFiltered, r, acc);
    const q = st.ledgerSearch.trim().toLowerCase();
    const displayRows = q
      ? normalized.rows.filter(row => `${row.date} ${row.ref} ${row.typeLabel} ${row.desc} ${row.fromParty} ${row.toParty}`.toLowerCase().includes(q))
      : normalized.rows;
    const sum = normalized.summary;

    // 3. Executive Twin-Currency Hero Header (Shown for Models #1–#3 & #11–#16; Models #4–#10 render their own full-bleed Royal/VIP/Crystal headers!)
    const hero = activeTpl.hasOwnHero ? '' : `
      <div class="mgl-hero">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;flex-wrap:wrap">
          <div>
            <div style="font-size:14.5px;font-weight:900">${acc.icon} ${esc(acc.name)}</div>
            <div style="font-size:10.2px;opacity:.8">${esc(acc.code)} • ${acc.catLabel} • ${displayRows.length} حركة معروضة</div>
          </div>
          <div style="display:flex;gap:5px">
            <button type="button" class="mgl-btn" style="background:#0284c7" onclick="window.MgMobileLedgerPro2027.printStatement('${esc(acc.id)}')">🖨️ PDF</button>
            <button type="button" class="mgl-btn" style="background:#059669" onclick="window.MgMobileLedgerPro2027.shareAccountWhatsApp('${esc(acc.id)}')">📲 واتساب</button>
          </div>
        </div>

        <div class="mgl-dual-hero">
          <div class="mgl-dh-pane sdg">
            <div class="mgl-dh-ttl"><span>🇸🇩 الإجمالي المحلي</span><span>ج.س</span></div>
            <div class="mgl-dh-row"><span>مدين محلي</span><b class="mgl-c-dr" style="font-family:Outfit,monospace">${fmtNumSdg(sum.totDebitSdg)}</b></div>
            <div class="mgl-dh-row"><span>دائن محلي</span><b class="mgl-c-cr" style="font-family:Outfit,monospace">${fmtNumSdg(sum.totCreditSdg)}</b></div>
            <div class="mgl-dh-bal"><span>الرصيد</span><b class="mgl-c-bl">${fmtSignedSdg(acc.signedSdg)}</b></div>
          </div>
          <div class="mgl-dh-mid">
            <small>💱 سعر اليوم</small>
            <b>${Math.round(r).toLocaleString('en-US')}</b>
            <small>ج.س / $</small>
          </div>
          <div class="mgl-dh-pane usd">
            <div class="mgl-dh-ttl"><span>🇺🇸 الإجمالي الأجنبي</span><span>USD</span></div>
            <div class="mgl-dh-row"><span>مدين أجنبي</span><b class="mgl-c-dr" style="font-family:Outfit,monospace">$${fmtNumUsd(sum.totDebitUsd)}</b></div>
            <div class="mgl-dh-row"><span>دائن أجنبي</span><b class="mgl-c-cr" style="font-family:Outfit,monospace">$${fmtNumUsd(sum.totCreditUsd)}</b></div>
            <div class="mgl-dh-bal"><span>الرصيد</span><b class="mgl-c-bl">${fmtSignedUsd(acc.signedUsd)}</b></div>
          </div>
        </div>
      </div>`;

    const tplCtx = {
      acc,
      rows: displayRows,
      summary: sum,
      rate: r,
      periodLabel,
      dateFrom: st.dateFrom,
      dateTo: st.dateTo,
      m12Mode: st.m12Mode,
      h: { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd, balTagAr }
    };
    const bodyHtml = displayRows.length || activeTpl.hasOwnHero
      ? activeTpl.render(tplCtx)
      : `<div class="mgl-card" style="text-align:center;padding:22px;opacity:.85">لا توجد حركات مالية مطابقة في الفترة المحددة لهذا الحساب.</div>`;

    return templateTrigger + picker + hero + bodyHtml;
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
    const q = st.search.trim().toLowerCase();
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
      if (q && !`${it.name} ${it.code} ${it.category} ${it.whName}`.toLowerCase().includes(q)) return false;
      return true;
    });
    const totQty = filtered.reduce((s, x) => s + Math.max(0, x.qty), 0);
    const totVal = filtered.reduce((s, x) => s + x.valSdg, 0);
    const lowCnt = mapped.filter(x => x.status !== 'ok').length;

    const kpis = `<div class="mgl-kpi-row">
      <div class="mgl-kpi" style="border-color:rgba(56,189,248,.45)"><small style="color:#38bdf8">📦 عدد الأصناف</small><span class="mgl-v-main">${filtered.length}</span><span class="mgl-v-sub">كمية: ${Math.round(totQty).toLocaleString('en-US')}</span></div>
      <div class="mgl-kpi" style="border-color:rgba(16,185,129,.45)"><small style="color:#34d399">💎 قيمة المخزون</small>${fmtCur(totVal)}</div>
      <div class="mgl-kpi" style="border-color:rgba(244,63,94,.45)"><small style="color:#fb7185">⚠️ تحت الأمان</small><span class="mgl-v-main" style="color:#fb7185">${lowCnt}</span><span class="mgl-v-sub">صنف حرج</span></div>
    </div>`;

    const controls = `
      <div style="display:flex;gap:6px;align-items:center">
        <input type="search" class="mgl-inp" value="${esc(st.search)}" oninput="window.MgMobileLedgerPro2027.setSearch(this.value)" placeholder="🔍 ابحث بالصنف أو الكود أو التصنيف...">
        <button type="button" class="mgl-btn" style="background:#334155;padding:8px 10px;flex-shrink:0" onclick="window.MgMobileLedgerPro2027.toggleView()">${st.view === 'cards' ? '📋 جدول' : '🃏 بطاقات'}</button>
        <button type="button" class="mgl-btn" style="background:#0284c7;padding:8px 10px;flex-shrink:0" onclick="window.MgMobileLedgerPro2027.printStock()">🖨️</button>
      </div>
      <div class="mgl-chips">
        ${[['ALL', `كل الأصناف (${mapped.length})`], ['low', '🟠 منخفض'], ['zero', '🔴 نافد (0)'], ['ok', '🟢 متوفر']].map(([k, l]) =>
          `<button type="button" class="mgl-chip ${st.stockFilter === k ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setStockFilter('${k}')">${l}</button>`
        ).join('')}
      </div>
      ${warehouses.length > 1 ? `<div class="mgl-chips"><button type="button" class="mgl-chip ${st.warehouseFilter === 'ALL' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setWarehouse('ALL')">🏭 كل المخازن</button>${warehouses.map(w => `<button type="button" class="mgl-chip ${st.warehouseFilter === (w.name || w) ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setWarehouse('${esc(w.name || w)}')">${esc(w.name || w)}</button>`).join('')}</div>` : ''}`;

    if (!filtered.length) return kpis + controls + `<div class="mgl-card" style="text-align:center;padding:22px;opacity:.8">لا توجد أصناف مطابقة في المخازن حالياً.</div>`;
    if (st.view === 'table') {
      return kpis + controls + `<div class="mgl-tbl-wrap"><table class="mgl-tbl">
        <thead><tr><th>الصنف</th><th>الكمية</th><th>السعر</th><th>القيمة</th></tr></thead>
        <tbody>${filtered.slice(0, 120).map(it => `<tr>
          <td><div style="font-weight:900">${esc(it.name)}</div><div style="font-size:9.5px;opacity:.7">${esc(it.code)} • ${esc(it.whName)}</div></td>
          <td style="color:${it.status === 'zero' ? '#fb7185' : (it.status === 'low' ? '#fbbf24' : '#34d399')}">${it.qty.toLocaleString('en-US')} ${esc(it.unit)}</td>
          <td>${fmtCur(it.sell || it.cost)}</td>
          <td>${fmtCur(it.valSdg)}</td>
        </tr>`).join('')}</tbody></table></div>`;
    }
    return kpis + controls + filtered.slice(0, 100).map(it => {
      const col = it.status === 'zero' ? '#ef4444' : (it.status === 'low' ? '#f59e0b' : '#10b981');
      const stLbl = it.status === 'zero' ? '🔴 نافد' : (it.status === 'low' ? '🟠 منخفض' : '🟢 متوفر');
      return `<div class="mgl-card" style="border-right:4px solid ${col}">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
          <div><b style="font-size:13px">📦 ${esc(it.name)}</b><div style="font-size:10.5px;opacity:.75">${esc(it.code)} • ${esc(it.whName)}${it.category ? ' • ' + esc(it.category) : ''}</div></div>
          <div style="text-align:left"><span class="mgl-pill" style="background:${col}22;color:${col}">${stLbl}: ${it.qty.toLocaleString('en-US')} ${esc(it.unit)}</span></div>
        </div>
        <div style="display:flex;justify-content:space-between;padding-top:4px;border-top:1px solid rgba(148,163,184,.14);font-size:11px">
          <div><small style="opacity:.7;display:block">سعر البيع / التكلفة</small>${fmtCur(it.sell || it.cost)}</div>
          <div style="text-align:left"><small style="opacity:.7;display:block">إجمالي القيمة</small>${fmtCur(it.valSdg)}</div>
        </div>
      </div>`;
    }).join('');
  }

  function renderAlertsView(allAccounts) {
    const allAlerts = collectSmartAlerts(allAccounts);
    const filtered = allAlerts.filter(a => st.alertFilter === 'ALL' || a.sev === st.alertFilter);
    const critCnt = allAlerts.filter(a => a.sev === 'critical').length;
    const warnCnt = allAlerts.filter(a => a.sev === 'warning').length;
    const header = `
      <div class="mgl-kpi-row">
        <div class="mgl-kpi" style="border-color:rgba(244,63,94,.5)"><small style="color:#fb7185">🔴 حرج وفوري</small><span class="mgl-v-main" style="color:#fb7185">${critCnt}</span></div>
        <div class="mgl-kpi" style="border-color:rgba(245,158,11,.5)"><small style="color:#fbbf24">🟠 تحذيرات</small><span class="mgl-v-main" style="color:#fbbf24">${warnCnt}</span></div>
        <div class="mgl-kpi" style="border-color:rgba(16,185,129,.5)"><small style="color:#34d399">📡 حالة الاتصال</small><span class="mgl-v-main" style="color:${navigator.onLine ? '#34d399' : '#fbbf24'}">${navigator.onLine ? 'حي متصل' : 'أوفلاين'}</span></div>
      </div>
      <div class="mgl-chips">
        ${[['ALL', `الكل (${allAlerts.length})`], ['critical', `🔴 حرج (${critCnt})`], ['warning', `🟠 تحذير (${warnCnt})`], ['info', '🟢 نبض المبيعات']].map(([k, l]) =>
          `<button type="button" class="mgl-chip ${st.alertFilter === k ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setAlertFilter('${k}')">${l}</button>`
        ).join('')}
      </div>`;
    if (!filtered.length) return header + `<div class="mgl-card" style="text-align:center;padding:24px;border-color:#10b981"><b style="color:#34d399">✅ الوضع المالي والتشغيلي مستقر 100% — لا توجد تنبيهات حرجة حالياً</b></div>`;
    return header + filtered.map(al => {
      const col = al.sev === 'critical' ? '#ef4444' : (al.sev === 'warning' ? '#f59e0b' : '#10b981');
      return `<div class="mgl-card" style="border-right:4px solid ${col}">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px">
          <b style="font-size:12.5px">${al.icon} ${esc(al.title)}</b>
          <span class="mgl-pill" style="background:${col}22;color:${col}">${esc(al.domain)}</span>
        </div>
        ${al.detail ? `<div style="font-size:11.5px;opacity:.85;line-height:1.45">${esc(al.detail)}</div>` : ''}
        <div style="display:flex;gap:6px">
          <button type="button" class="mgl-btn" style="background:#0284c7" onclick="${al.action}">${al.actionLabel || 'فتح'}</button>
          ${al.waId ? `<button type="button" class="mgl-btn" style="background:#059669" onclick="window.MgMobileLedgerPro2027.shareAccountWhatsApp('${esc(al.waId)}')">💬 تذكير واتساب</button>` : ''}
        </div>
      </div>`;
    }).join('');
  }

  function renderModal() {
    injectStyles();
    let m = document.getElementById('mgLedgerProModal');
    if (!m) {
      m = document.createElement('div');
      m.id = 'mgLedgerProModal';
      m.addEventListener('click', (e) => { if (e.target === m) m.classList.remove('open'); });
      document.body.appendChild(m);
    }
    const allAccounts = collectAllAccounts();
    const alertCnt = collectSmartAlerts(allAccounts).filter(x => x.sev === 'critical' || x.sev === 'warning').length;
    const titleMap = { balances: 'تقرير الأرصدة العامة الشامل', ledger: 'دفتر الأستاذ العام — كشف الحساب', stock: 'تقارير المخازن والأصناف الحية', alerts: 'مركز التنبيهات الذكية الشامل' };
    const content = st.mode === 'balances' ? renderBalancesView(allAccounts)
      : (st.mode === 'ledger' ? renderLedgerView(allAccounts)
      : (st.mode === 'stock' ? renderStockView() : renderAlertsView(allAccounts)));

    m.innerHTML = `<div class="mgl-sheet">
      <div class="mgl-hdr">
        <div class="mgl-top-row">
          <div>
            <b style="font-size:13.5px">🏛️ ${titleMap[st.mode] || 'التقارير الاحترافية'}</b>
            <div style="font-size:9.5px;opacity:.75">${navigator.onLine ? '🟢 متصل حي مع السيرفر' : '🟠 وضع أوفلاين (نسخة معزولة)'} • سعر الصرف: ${Math.round(getRate()).toLocaleString('en-US')} ج.س</div>
          </div>
          <div style="display:flex;gap:5px">
            <button type="button" class="mgl-btn" style="background:#0284c7" onclick="window.MgMobileLedgerPro2027.refresh()">🔄 ${st.loading ? '...' : 'تحديث'}</button>
            <button type="button" class="mgl-btn" style="background:#dc2626;border-radius:999px;padding:6px 10px" onclick="document.getElementById('mgLedgerProModal').classList.remove('open')">✕</button>
          </div>
        </div>
        <div class="mgl-seg">
          <button type="button" class="${st.mode === 'balances' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.openBalances()">📊 الأرصدة</button>
          <button type="button" class="${st.mode === 'ledger' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.openLedger()">📖 الأستاذ</button>
          <button type="button" class="${st.mode === 'stock' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.openStock()">📦 المخازن</button>
          <button type="button" class="${st.mode === 'alerts' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.openAlerts()">🔔 التنبيهات${alertCnt ? ` (${alertCnt})` : ''}</button>
        </div>
        <div class="mgl-seg mgl-cur-seg" title="التحويل اللحظي بين العملات">
          <button type="button" class="${st.currency === 'SDG' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setCurrency('SDG')">ج.س (محلي)</button>
          <button type="button" class="${st.currency === 'USD' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setCurrency('USD')">$ (دولار)</button>
          <button type="button" class="${st.currency === 'BOTH' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setCurrency('BOTH')">ج.س + $ (كليهما)</button>
        </div>
      </div>
      <div class="mgl-body">${content}</div>
    </div>${(st.mode === 'ledger' && st.selectorOpen) ? renderTemplateSelectorSheet() : ''}`;
  }

  function injectLauncherButtons() {
    const pageLedgers = document.getElementById('pageLedgers');
    if (pageLedgers && !document.getElementById('mgProLedgerLauncherBar')) {
      const box = document.createElement('div');
      box.id = 'mgProLedgerLauncherBar';
      box.style.cssText = 'display:grid;grid-template-columns:1fr 1fr;gap:7px;padding:4px 0';
      box.innerHTML = `
        <button type="button" onclick="window.MgMobileLedgerPro2027.openBalances()" style="padding:10px 8px;border-radius:15px;border:2px solid #10b981;background:linear-gradient(135deg,#065f46,#047857);color:#fff;font-family:Cairo,sans-serif;font-size:12px;font-weight:900;cursor:pointer">📊 الأرصدة العامة (ج.س ⇄ $)</button>
        <button type="button" onclick="window.MgMobileLedgerPro2027.openLedger()" style="padding:10px 8px;border-radius:15px;border:2px solid #38bdf8;background:linear-gradient(135deg,#0369a1,#1d4ed8);color:#fff;font-family:Cairo,sans-serif;font-size:12px;font-weight:900;cursor:pointer">📖 دفتر الأستاذ الاحترافي</button>
        <button type="button" onclick="window.MgMobileLedgerPro2027.openStock()" style="padding:10px 8px;border-radius:15px;border:2px solid #a855f7;background:linear-gradient(135deg,#6b21a8,#7e22ce);color:#fff;font-family:Cairo,sans-serif;font-size:12px;font-weight:900;cursor:pointer">📦 تقارير المخازن والأصناف</button>
        <button type="button" onclick="window.MgMobileLedgerPro2027.openAlerts()" style="padding:10px 8px;border-radius:15px;border:2px solid #f59e0b;background:linear-gradient(135deg,#b45309,#dc2626);color:#fff;font-family:Cairo,sans-serif;font-size:12px;font-weight:900;cursor:pointer">🔔 التنبيهات الذكية الشاملة</button>
      `;
      const firstChild = pageLedgers.firstElementChild;
      if (firstChild && firstChild.nextSibling) pageLedgers.insertBefore(box, firstChild.nextSibling);
      else pageLedgers.prepend(box);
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

  window.MgMobileLedgerPro2027 = {
    openBalances() {
      st.mode = 'balances';
      st.selectorOpen = false;
      renderModal();
      document.getElementById('mgLedgerProModal')?.classList.add('open');
      if (!st.db && !window.MAGAIEES_REAL_DB) refreshLiveFromDB(true);
    },
    openLedger(accountId) {
      st.mode = 'ledger';
      st.selectorOpen = false;
      if (accountId) st.selectedId = String(accountId);
      renderModal();
      document.getElementById('mgLedgerProModal')?.classList.add('open');
      if (!st.db && !window.MAGAIEES_REAL_DB) refreshLiveFromDB(true);
    },
    openStock() {
      st.mode = 'stock';
      st.selectorOpen = false;
      renderModal();
      document.getElementById('mgLedgerProModal')?.classList.add('open');
      if (!st.db && !window.MAGAIEES_REAL_DB && navigator.onLine) refreshLiveFromDB(true);
    },
    openAlerts() {
      st.mode = 'alerts';
      st.selectorOpen = false;
      renderModal();
      document.getElementById('mgLedgerProModal')?.classList.add('open');
      if (!st.db && !window.MAGAIEES_REAL_DB && navigator.onLine) refreshLiveFromDB(true);
    },
    setStockFilter(f) { st.stockFilter = f || 'ALL'; renderModal(); },
    setWarehouse(w) { st.warehouseFilter = w || 'ALL'; renderModal(); },
    setAlertFilter(f) { st.alertFilter = f || 'ALL'; renderModal(); },
    printStock() {
      const db = getActiveDB();
      const items = Array.isArray(db.items) ? db.items : [];
      const w = window.open('', '_blank');
      if (!w) return;
      w.document.write(`<html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>تقرير المخازن والأصناف</title><style>body{font-family:Cairo,Tahoma,sans-serif;padding:16px}table{width:100%;border-collapse:collapse;font-size:12px}th,td{border:1px solid #cbd5e1;padding:6px;text-align:right}th{background:#f1f5f9}</style></head><body><h2>📦 تقرير أرصدة المخازن والأصناف</h2><table><thead><tr><th>الصنف</th><th>الكمية</th><th>الوحدة</th><th>السعر</th><th>القيمة</th></tr></thead><tbody>${items.map(it => { const q = num(it.stock ?? it.quantity ?? it.qty); const pr = num(it.salePrice ?? it.costPrice ?? it.price); return `<tr><td>${esc(it.name || it.item_name)}</td><td>${q}</td><td>${esc(it.unit || '')}</td><td>${fmtCurPlain(pr)}</td><td>${fmtCurPlain(Math.max(0, q) * pr)}</td></tr>`; }).join('')}</tbody></table><script>setTimeout(()=>window.print(),300)<\/script></body></html>`);
      w.document.close();
    },
    refresh() { refreshLiveFromDB(false); },
    setCurrency(c) {
      st.currency = (c === 'SDG' || c === 'USD') ? c : 'BOTH';
      try { localStorage.setItem(LS_CUR_MODE, st.currency); } catch (_) {}
      renderModal();
    },
    setModel12Currency(m) {
      st.m12Mode = (m === 'local' || m === 'foreign') ? m : 'both';
      renderModal();
    },
    openTemplateSelector() {
      st.selectorOpen = true;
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
        renderModal();
        if (typeof window.showFloatingToast === 'function') {
          window.showFloatingToast(`🔒 تم تثبيت القالب (${found.num}): «${cleanShortName(found)}» كافتراضي دائم`);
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
        group: tpl.group || (assignedNum >= 11 ? 'mobile_fx' : 'core'),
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
    setLedgerSearch(q) {
      st.ledgerSearch = String(q || '');
      renderModal();
      const inp = document.getElementById('mglLedgerSearchInp');
      if (inp) { inp.focus(); inp.setSelectionRange(inp.value.length, inp.value.length); }
    },
    toggleView() {
      st.view = st.view === 'cards' ? 'table' : 'cards';
      try { localStorage.setItem(LS_VIEW_MODE, st.view); } catch (_) {}
      renderModal();
    },
    setCategory(c) { st.category = c || 'ALL'; renderModal(); },
    setNature(n) { st.nature = n || 'ALL'; renderModal(); },
    setSearch(q) {
      st.search = String(q || '');
      renderModal();
      const inp = document.querySelector('#mgLedgerProModal input[type="search"]');
      if (inp) { inp.focus(); inp.setSelectionRange(inp.value.length, inp.value.length); }
    },
    selectAccount(id) { st.selectedId = String(id || ''); renderModal(); },
    setDatePreset(p) { st.datePreset = p || 'ALL'; renderModal(); },
    setCustomDates(from, to) { if (from !== null) st.dateFrom = from; if (to !== null) st.dateTo = to; renderModal(); },
    shareAccountWhatsApp(id) {
      const acc = collectAllAccounts().find(a => a.id === String(id));
      if (!acc) return;
      const norm = normalizeLedgerRows(filterMovementsByDate(acc.movements), getRate(), acc);
      const lines = [
        `🏛️ *دفتر الأستاذ العام — ${acc.name}* (${acc.code})`,
        `🇸🇩 الرصيد المحلي: *${fmtSignedSdg(acc.signedSdg)} ج.س* (${acc.natureTxt})`,
        `🇺🇸 الرصيد الأجنبي: *${fmtSignedUsd(acc.signedUsd)}*`,
        `💱 سعر الدولار اليوم: ${Math.round(getRate()).toLocaleString('en-US')} ج.س`,
        `──────────`
      ];
      norm.rows.slice(-8).forEach((row) => {
        const mvLbl = row.debitSdg >= row.creditSdg
          ? `مدين: ${fmtNumSdg(row.debitSdg)} ج.س ($${fmtNumUsd(row.debitUsd)})`
          : `دائن: ${fmtNumSdg(row.creditSdg)} ج.س ($${fmtNumUsd(row.creditUsd)})`;
        lines.push(`• ${row.date} | ${row.desc} | سعر ${Math.round(row.rate)} | ${mvLbl} | الرصيد: ${fmtSignedSdg(row.runningSdg)} ج.س (${fmtSignedUsd(row.runningUsd)})`);
      });
      const phone = String(acc.phone || '').replace(/\D/g, '');
      const url = `https://wa.me/${phone}?text=${encodeURIComponent(lines.join('\n'))}`;
      window.open(url, '_blank', 'noopener');
    },
    printStatement(id) {
      const acc = collectAllAccounts().find(a => a.id === String(id));
      if (!acc) return;
      const r = getRate();
      const norm = normalizeLedgerRows(filterMovementsByDate(acc.movements), r, acc);
      const activeTpl = getActiveTemplate();
      const isObs = activeTpl.printTheme === 'obsidian_gold';
      const isRoyal = activeTpl.printTheme === 'royal_navy' || activeTpl.printTheme === 'royal_gold';
      const hdBg = isObs ? '#0b1020' : (isRoyal ? '#08205b' : '#f8fafc');
      const hdColor = (isObs || isRoyal) ? '#ffffff' : '#0f172a';
      const hdAccent = (isObs || isRoyal) ? '#fde047' : '#0284c7';
      const w = window.open('', '_blank');
      if (!w) return;
      w.document.write(`<html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>دفتر الأستاذ العام - ${esc(acc.name)}</title>
        <style>
          body{font-family:Cairo,Tahoma,sans-serif;padding:16px;color:#0f172a;font-size:11.5px}
          .hd{display:flex;justify-content:space-between;align-items:center;background:${hdBg};color:${hdColor};border-bottom:3px solid ${hdAccent};border-radius:12px;padding:11px 14px;margin-bottom:10px}
          table{width:100%;border-collapse:collapse;margin-top:10px;font-size:10.8px;text-align:center}
          th,td{border:1px solid #cbd5e1;padding:5px 6px}
          .th-sdg{background:#fef3c7;color:#78350f}.th-fx{background:#fde68a;color:#78350f;border-left:2px solid #d97706;border-right:2px solid #d97706}
          .th-usd{background:#e0f2fe;color:#075985}.td-fx{background:#fffbeb;font-weight:900;color:#b45309;border-left:2px solid #d97706;border-right:2px solid #d97706}
          .td-desc{text-align:right;font-weight:700}.dr{color:#be123c}.cr{color:#047857}.bl{color:#0369a1;font-weight:900}
          tfoot td{background:#f1f5f9;font-weight:900;border-top:2px solid #0f172a}
        </style></head><body>
        <div class="hd">
          <div>
            <h2 style="margin:0;color:${hdAccent}">🏛️ دفتر الأستاذ العام — ${esc(acc.name)} (${esc(acc.code)})</h2>
            <div style="opacity:.88;margin-top:3px">النموذج المعتمد: <b>${esc(activeTpl.name)}</b> • التصنيف: ${esc(acc.catLabel)}</div>
          </div>
          <div style="text-align:left">
            <div>الرصيد المحلي: <b style="color:${hdAccent}">${fmtSignedSdg(acc.signedSdg)} ج.س</b> (${esc(acc.natureTxt)})</div>
            <div>الرصيد الأجنبي: <b style="color:${hdAccent}">${fmtSignedUsd(acc.signedUsd)}</b> • سعر اليوم: <b>${Math.round(r).toLocaleString('en-US')}</b></div>
          </div>
        </div>
        <table>
          <thead>
            <tr>
              <th rowspan="2">م</th>
              <th rowspan="2">التاريخ</th>
              <th rowspan="2">البيان والمرجع</th>
              <th colspan="3" class="th-sdg">العملة المحلية (ج.س)</th>
              <th rowspan="2" class="th-fx">💱 سعر الدولار</th>
              <th colspan="3" class="th-usd">العملة الأجنبية ($)</th>
            </tr>
            <tr>
              <th class="th-sdg">مدين محلي</th><th class="th-sdg">دائن محلي</th><th class="th-sdg">رصيد محلي</th>
              <th class="th-usd">مدين أجنبي</th><th class="th-usd">دائن أجنبي</th><th class="th-usd">رصيد أجنبي</th>
            </tr>
          </thead>
          <tbody>
            ${norm.rows.map((row, i) => `<tr>
              <td>${i + 1}</td>
              <td style="white-space:nowrap">${esc(row.date)}</td>
              <td class="td-desc">${esc(row.desc)}${row.ref ? ' (#' + esc(row.ref) + ')' : ''}</td>
              <td class="dr">${row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—'}</td>
              <td class="cr">${row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—'}</td>
              <td class="bl">${fmtSignedSdg(row.runningSdg)}</td>
              <td class="td-fx">${Math.round(row.rate).toLocaleString('en-US')}</td>
              <td class="dr">${row.debitUsd > 0.005 ? ('$' + fmtNumUsd(row.debitUsd)) : '—'}</td>
              <td class="cr">${row.creditUsd > 0.005 ? ('$' + fmtNumUsd(row.creditUsd)) : '—'}</td>
              <td class="bl">${fmtSignedUsd(row.runningUsd)}</td>
            </tr>`).join('')}
          </tbody>
          <tfoot>
            <tr>
              <td colspan="3" class="td-desc">🏁 الإجمالي والرصيد الختامي (${norm.rows.length} حركة)</td>
              <td class="dr">${fmtNumSdg(norm.summary.totDebitSdg)}</td>
              <td class="cr">${fmtNumSdg(norm.summary.totCreditSdg)}</td>
              <td class="bl">${fmtSignedSdg(norm.summary.closeSdg)}</td>
              <td class="td-fx">${Math.round(norm.summary.avgRate).toLocaleString('en-US')}</td>
              <td class="dr">$${fmtNumUsd(norm.summary.totDebitUsd)}</td>
              <td class="cr">$${fmtNumUsd(norm.summary.totCreditUsd)}</td>
              <td class="bl">${fmtSignedUsd(norm.summary.closeUsd)}</td>
            </tr>
          </tfoot>
        </table><script>setTimeout(()=>window.print(),300)<\/script></body></html>`);
      w.document.close();
    }
  };

  // Unified Non-Destructive 16-Model Template Registry (tpl_01..tpl_10 Core + tpl_11..tpl_16 Multi-Currency Mobile)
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
    setTimeout(injectLauncherButtons, 1500);
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
