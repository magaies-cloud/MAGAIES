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

  const st = {
    mode: 'balances', // 'balances' | 'ledger' | 'stock' | 'alerts'
    currency: localStorage.getItem(LS_CUR_MODE) || 'BOTH', // 'SDG' | 'USD' | 'BOTH'
    view: localStorage.getItem(LS_VIEW_MODE) || 'cards', // 'cards' | 'table'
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
    if (window.MAGAIEES_REAL_DB) return window.MAGAIEES_REAL_DB;
    try {
      const u = JSON.parse(localStorage.getItem('user') || '{}');
      const tid = String((window.SERVER_TENANT && window.SERVER_TENANT.id) || u.tenant_id || localStorage.getItem('currentTenantId') || '').trim();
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
      const u = (() => { try { return JSON.parse(localStorage.getItem('user') || '{}'); } catch (_) { return {}; } })();
      const tid = String((window.SERVER_TENANT && window.SERVER_TENANT.id) || u.tenant_id || localStorage.getItem('currentTenantId') || '').trim();
      const hdrs = { Accept: 'application/json' };
      if (tok) hdrs['Authorization'] = 'Bearer ' + tok;
      if (tid) hdrs['X-Tenant-Id'] = tid;
      const res = await fetch('api/mobile_api.php?action=get_full_mobile_data&_t=' + Date.now(), { credentials: 'same-origin', cache: 'no-store', headers: hdrs });
      const json = await res.json().catch(() => null);
      if (json && json.success) {
        st.db = json;
        window.MAGAIEES_REAL_DB = json;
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

  function renderLedgerView(allAccounts) {
    const acc = allAccounts.find(a => a.id === st.selectedId) || allAccounts[0] || null;
    if (acc && st.selectedId !== acc.id) st.selectedId = acc.id;

    const picker = `
      <div style="display:grid;gap:6px">
        <div style="display:flex;gap:6px;align-items:center">
          <select class="mgl-inp" style="flex:1" onchange="window.MgMobileLedgerPro2027.selectAccount(this.value)">
            ${allAccounts.length ? allAccounts.map(a => `<option value="${esc(a.id)}" ${acc && a.id === acc.id ? 'selected' : ''}>${a.icon} ${esc(a.name)} — (${a.catLabel}) [${fmtCurPlain(a.absSdg, a.absUsd)}]</option>`).join('') : '<option value="">لا توجد حسابات مسجلة</option>'}
          </select>
          <button type="button" class="mgl-btn" style="background:#334155;padding:8px 10px" onclick="window.MgMobileLedgerPro2027.toggleView()">${st.view === 'cards' ? '📋 جدول' : '🃏 بطاقات'}</button>
        </div>
        <div class="mgl-chips">
          ${[['ALL', 'كل الفترات'], ['TODAY', 'اليوم'], ['WEEK', 'آخر 7 أيام'], ['MONTH', 'هذا الشهر'], ['CUSTOM', 'فترة مخصصة']].map(([k, l]) =>
            `<button type="button" class="mgl-chip ${st.datePreset === k ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setDatePreset('${k}')">${l}</button>`
          ).join('')}
        </div>
        ${st.datePreset === 'CUSTOM' ? `<div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
          <input type="date" class="mgl-inp" value="${esc(st.dateFrom)}" onchange="window.MgMobileLedgerPro2027.setCustomDates(this.value, null)">
          <input type="date" class="mgl-inp" value="${esc(st.dateTo)}" onchange="window.MgMobileLedgerPro2027.setCustomDates(null, this.value)">
        </div>` : ''}
      </div>`;

    if (!acc) return picker + `<div class="mgl-card" style="text-align:center;padding:24px">لا توجد حسابات لعرض دفتر الأستاذ بعد.</div>`;

    const movs = filterMovementsByDate(acc.movements);
    const r = getRate();
    let totD = 0, totC = 0, opSdg = 0;
    movs.forEach((m) => {
      const d = num(m.debitSdg !== undefined ? m.debitSdg : (num(m.debitUsd) * r));
      const c = num(m.creditSdg !== undefined ? m.creditSdg : (num(m.creditUsd) * r));
      if (m.type === 'opening') opSdg += (d - c);
      else { totD += d; totC += c; }
    });
    const endSdg = acc.signedSdg;

    const hero = `
      <div class="mgl-hero">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;flex-wrap:wrap">
          <div>
            <div style="font-size:14.5px;font-weight:900">${acc.icon} ${esc(acc.name)}</div>
            <div style="font-size:10.5px;opacity:.78">${esc(acc.code)} • ${acc.catLabel} • سعر الصرف: ${Math.round(r).toLocaleString('en-US')} ج.س/$</div>
          </div>
          <div style="display:flex;gap:5px">
            <button type="button" class="mgl-btn" style="background:#0284c7" onclick="window.MgMobileLedgerPro2027.printStatement('${esc(acc.id)}')">🖨️ PDF</button>
            <button type="button" class="mgl-btn" style="background:#059669" onclick="window.MgMobileLedgerPro2027.shareAccountWhatsApp('${esc(acc.id)}')">📲 واتساب</button>
          </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:7px">
          <div class="mgl-kpi"><small>الرصيد الافتتاحي</small>${fmtCur(opSdg)}</div>
          <div class="mgl-kpi" style="border-color:#38bdf8"><small>🏁 الرصيد الختامي (${acc.natureTxt})</small><span style="color:${acc.nature === 'debit' ? '#f43f5e' : (acc.nature === 'credit' ? '#10b981' : 'inherit')}">${fmtCur(acc.absSdg, acc.absUsd)}</span></div>
          <div class="mgl-kpi"><small style="color:#fb7185">▲ إجمالي المدين</small>${fmtCur(totD)}</div>
          <div class="mgl-kpi"><small style="color:#34d399">▼ إجمالي الدائن</small>${fmtCur(totC)}</div>
        </div>
      </div>`;

    let listHtml = '';
    if (!movs.length) {
      listHtml = `<div class="mgl-card" style="text-align:center;padding:22px;opacity:.8">لا توجد حركات مالية مسجلة لهذا الحساب في الفترة المحددة.</div>`;
    } else if (st.view === 'table') {
      listHtml = `<div class="mgl-tbl-wrap"><table class="mgl-tbl">
        <thead><tr><th>التاريخ</th><th>البيان / المرجع</th><th>مدين</th><th>دائن</th><th>الرصيد</th></tr></thead>
        <tbody>${movs.map((m) => {
          const dS = num(m.debitSdg !== undefined ? m.debitSdg : (num(m.debitUsd) * r));
          const cS = num(m.creditSdg !== undefined ? m.creditSdg : (num(m.creditUsd) * r));
          const runS = num(m.runningSdg !== undefined ? m.runningSdg : (num(m.balanceUsd) * r));
          return `<tr>
            <td style="white-space:nowrap;font-size:10px">${esc(String(m.date || '').slice(0, 10))}</td>
            <td><div style="font-weight:900">${esc(m.typeLabel || '')}</div><div style="font-size:10px;opacity:.75">${esc(m.desc || m.ref || '')}</div></td>
            <td style="color:#fb7185">${dS > 0.005 ? fmtCur(dS) : '—'}</td>
            <td style="color:#34d399">${cS > 0.005 ? fmtCur(cS) : '—'}</td>
            <td style="color:${runS >= 0 ? '#38bdf8' : '#34d399'}">${fmtCur(runS, undefined, true)}</td>
          </tr>`;
        }).join('')}</tbody>
      </table></div>`;
    } else {
      listHtml = movs.map((m) => {
        const dS = num(m.debitSdg !== undefined ? m.debitSdg : (num(m.debitUsd) * r));
        const cS = num(m.creditSdg !== undefined ? m.creditSdg : (num(m.creditUsd) * r));
        const runS = num(m.runningSdg !== undefined ? m.runningSdg : (num(m.balanceUsd) * r));
        const cls = m.type === 'opening' ? 'opening' : (dS >= cS ? 'debit' : 'credit');
        const amtLabel = dS >= cS ? '▲ مدين' : '▼ دائن';
        const amtColor = dS >= cS ? '#fb7185' : '#34d399';
        const amtVal = dS >= cS ? dS : cS;
        return `<div class="mgl-mov ${cls}">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:6px">
            <div style="display:flex;align-items:center;gap:5px;flex-wrap:wrap">
              <span class="mgl-pill" style="background:rgba(56,189,248,.16);color:#38bdf8">${esc(m.typeLabel || 'قيد')}</span>
              <span style="font-size:10.5px;opacity:.75;font-family:monospace">#${esc(m.ref || '')}</span>
            </div>
            <span style="font-size:10.5px;opacity:.78;font-family:monospace">📅 ${esc(String(m.date || '').slice(0, 10))}</span>
          </div>
          <div style="font-size:12px;font-weight:800;line-height:1.45">${esc(m.desc || m.typeLabel || '')}</div>
          <div style="display:flex;justify-content:space-between;align-items:center;padding-top:5px;border-top:1px solid rgba(148,163,184,.16)">
            <div style="color:${amtColor}"><small style="font-size:10px;display:block">${amtLabel}</small>${fmtCur(amtVal)}</div>
            <div style="text-align:left"><small style="font-size:10px;opacity:.75;display:block">الرصيد بعد الحركة</small><span style="color:${runS >= 0 ? '#38bdf8' : '#34d399'}">${fmtCur(runS, undefined, true)}</span></div>
          </div>
        </div>`;
      }).join('');
    }
    return picker + hero + listHtml;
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
    </div>`;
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

  window.MgMobileLedgerPro2027 = {
    openBalances() {
      st.mode = 'balances';
      renderModal();
      document.getElementById('mgLedgerProModal')?.classList.add('open');
      if (!st.db && !window.MAGAIEES_REAL_DB) refreshLiveFromDB(true);
    },
    openLedger(accountId) {
      st.mode = 'ledger';
      if (accountId) st.selectedId = String(accountId);
      renderModal();
      document.getElementById('mgLedgerProModal')?.classList.add('open');
      if (!st.db && !window.MAGAIEES_REAL_DB) refreshLiveFromDB(true);
    },
    openStock() {
      st.mode = 'stock';
      renderModal();
      document.getElementById('mgLedgerProModal')?.classList.add('open');
      if (!st.db && !window.MAGAIEES_REAL_DB && navigator.onLine) refreshLiveFromDB(true);
    },
    openAlerts() {
      st.mode = 'alerts';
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
      const lines = [
        `📊 *كشف حساب — ${acc.name}* (${acc.code})`,
        `الرصيد النهائي: *${fmtCurPlain(acc.absSdg, acc.absUsd)}* (${acc.natureTxt})`,
        `عدد الحركات: ${acc.movements.length}`,
        `──────────`
      ];
      acc.movements.slice(-8).forEach((m) => {
        const dS = num(m.debitSdg || (num(m.debitUsd) * getRate()));
        const cS = num(m.creditSdg || (num(m.creditUsd) * getRate()));
        const tag = dS >= cS ? 'مدين' : 'دائن';
        lines.push(`• ${String(m.date || '').slice(0, 10)} | ${m.typeLabel || 'قيد'} | ${tag}: ${fmtCurPlain(Math.max(dS, cS))}`);
      });
      const phone = String(acc.phone || '').replace(/\D/g, '');
      const url = `https://wa.me/${phone}?text=${encodeURIComponent(lines.join('\n'))}`;
      window.open(url, '_blank', 'noopener');
    },
    printStatement(id) {
      const acc = collectAllAccounts().find(a => a.id === String(id));
      if (!acc) return;
      const movs = filterMovementsByDate(acc.movements);
      const r = getRate();
      const w = window.open('', '_blank');
      if (!w) return;
      w.document.write(`<html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>كشف حساب - ${esc(acc.name)}</title>
        <style>body{font-family:Cairo,Tahoma,sans-serif;padding:18px;color:#0f172a}h2{margin:0 0 6px}table{width:100%;border-collapse:collapse;margin-top:12px;font-size:12px}th,td{border:1px solid #cbd5e1;padding:6px 8px;text-align:right}th{background:#f1f5f9}</style></head><body>
        <h2>كشف حساب تفصيلي: ${esc(acc.name)} (${esc(acc.code)})</h2>
        <div>الرصيد الختامي: <b>${fmtCurPlain(acc.absSdg, acc.absUsd)}</b> (${acc.natureTxt}) • سعر الدولار: ${Math.round(r).toLocaleString('en-US')} ج.س</div>
        <table><thead><tr><th>التاريخ</th><th>المرجع</th><th>البيان</th><th>مدين</th><th>دائن</th><th>الرصيد</th></tr></thead><tbody>
        ${movs.map(m => {
          const dS = num(m.debitSdg !== undefined ? m.debitSdg : (num(m.debitUsd) * r));
          const cS = num(m.creditSdg !== undefined ? m.creditSdg : (num(m.creditUsd) * r));
          const runS = num(m.runningSdg !== undefined ? m.runningSdg : (num(m.balanceUsd) * r));
          return `<tr><td>${esc(String(m.date || '').slice(0, 10))}</td><td>${esc(m.ref || '')}</td><td>${esc(m.desc || m.typeLabel || '')}</td><td>${dS > 0.005 ? fmtCurPlain(dS) : '—'}</td><td>${cS > 0.005 ? fmtCurPlain(cS) : '—'}</td><td>${fmtCurPlain(runS)}</td></tr>`;
        }).join('')}</tbody></table><script>setTimeout(()=>window.print(),300)<\/script></body></html>`);
      w.document.close();
    }
  };

  const boot = () => {
    injectLauncherButtons();
    setTimeout(injectLauncherButtons, 1500);
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
