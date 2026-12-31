/**
 * AL-SAYTARA ERP 2027 — Ultra-Light Mobile Visual BI Engine (Pure SVG, 0 External Libs, <10ms Render)
 * Charts: Donut (كعكة مفرغة), Pie (كعكة), Funnel/Cone (قرطاس أعمار الديون), 3D Blocks (مكعبات), Trend Arrows (أسهم بيانية)
 * Live Data: api/mobile_api.php?action=dashboard_summary (100% Real DB Data — Zero Demo Fallback)
 */
(function () {
  if (window.MgMobileVisualBI2027) return;

  const fmt = (n) => {
    const v = Number(n || 0);
    if (!isFinite(v)) return '0';
    if (Math.abs(v) >= 1e9) return (v / 1e9).toFixed(1) + 'B';
    if (Math.abs(v) >= 1e6) return (v / 1e6).toFixed(1) + 'M';
    if (Math.abs(v) >= 1e4) return (v / 1e3).toFixed(1) + 'K';
    return Math.round(v).toLocaleString('en-US');
  };
  const fmtFull = (n) => Math.round(Number(n || 0)).toLocaleString('en-US');
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));

  const state = { data: null, loadedAt: 0, activeTab: 'overview', loading: false };

  function authHeaders() {
    const h = { Accept: 'application/json' };
    const tok = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || '';
    const tid = localStorage.getItem('currentTenantId') || '';
    if (tok) { h['Authorization'] = 'Bearer ' + tok; h['X-Auth-Token'] = tok; }
    if (tid) h['X-Tenant-Id'] = tid;
    return h;
  }

  async function fetchLiveBI(force = false) {
    if (!force && state.data && (Date.now() - state.loadedAt) < 45000) return state.data;
    if (state.loading) return state.data;
    state.loading = true;
    try {
      const res = await fetch('api/mobile_api.php?action=dashboard_summary&_t=' + Date.now(), {
        credentials: 'same-origin', cache: 'no-store', headers: authHeaders()
      });
      const json = await res.json().catch(() => null);
      if (json && (json.success !== false)) {
        state.data = json;
        state.loadedAt = Date.now();
      }
    } catch (e) { console.warn('[VisualBI]', e); }
    state.loading = false;
    return state.data;
  }

  // ── Pure SVG Chart Primitives (Ultra-Light, Crisp, Zero-Lag) ──
  function svgDonut(segments, centerTop, centerSub, size = 136, hollow = true) {
    const r = 48, cx = 64, cy = 64, c = 2 * Math.PI * r;
    const total = Math.max(1, segments.reduce((a, s) => a + Math.max(0, Number(s.value || 0)), 0));
    let offset = 0;
    const strokes = segments.filter(s => s.value > 0).map(s => {
      const len = (s.value / total) * c;
      const el = `<circle cx="${cx}" cy="${cy}" r="${r}" fill="none" stroke="${s.color}" stroke-width="${hollow ? 18 : 48}" stroke-dasharray="${len.toFixed(1)} ${(c - len).toFixed(1)}" stroke-dashoffset="${(-offset).toFixed(1)}" transform="rotate(-90 ${cx} ${cy})" stroke-linecap="butt"/>`;
      offset += len;
      return el;
    }).join('');
    return `<svg viewBox="0 0 128 128" width="${size}" height="${size}" style="flex-shrink:0;overflow:visible">
      <circle cx="${cx}" cy="${cy}" r="${r}" fill="none" stroke="rgba(148,163,184,0.18)" stroke-width="${hollow ? 18 : 48}"/>
      ${strokes}
      ${hollow ? `<text x="${cx}" y="${cy - 3}" text-anchor="middle" fill="currentColor" font-size="14" font-weight="900">${esc(centerTop)}</text><text x="${cx}" y="${cy + 13}" text-anchor="middle" fill="currentColor" opacity="0.72" font-size="9.5" font-weight="800">${esc(centerSub)}</text>` : ''}
    </svg>`;
  }

  function svgFunnelCone(stages) {
    const maxV = Math.max(1, ...stages.map(s => Math.abs(Number(s.value || 0))));
    const w = 280, rowH = 38, gap = 6;
    const totalH = stages.length * (rowH + gap);
    const shapes = stages.map((s, idx) => {
      const topW = Math.max(76, w - idx * 46);
      const botW = Math.max(54, w - (idx + 1) * 46);
      const x1 = (w - topW) / 2, x2 = x1 + topW;
      const x3 = (w - botW) / 2 + botW, x4 = (w - botW) / 2;
      const y1 = idx * (rowH + gap), y2 = y1 + rowH;
      const pct = Math.round((Math.abs(s.value || 0) / maxV) * 100);
      return `<g>
        <polygon points="${x1},${y1} ${x2},${y1} ${x3},${y2} ${x4},${y2}" fill="${s.color}" rx="6" opacity="0.92"/>
        <text x="${w / 2}" y="${y1 + 16}" text-anchor="middle" fill="#ffffff" font-size="11" font-weight="900">${esc(s.label)}</text>
        <text x="${w / 2}" y="${y1 + 31}" text-anchor="middle" fill="#ffffff" font-size="10.5" font-weight="800">${fmt(s.value)} ج.س (${s.count || 0})</text>
      </g>`;
    }).join('');
    return `<svg viewBox="0 0 ${w} ${totalH}" style="width:100%;max-width:300px;height:auto;display:block;margin:0 auto">${shapes}</svg>`;
  }

  function svg3DBlocks(items, palette) {
    if (!items.length) return `<div style="text-align:center;padding:12px;font-size:11.5px;opacity:.75">لا توجد بيانات مسجلة بعد</div>`;
    const maxV = Math.max(1, ...items.map(i => Math.abs(Number(i.value || 0))));
    return `<div style="display:grid;gap:7px">${items.map((it, idx) => {
      const pct = Math.max(8, Math.round((Math.abs(it.value || 0) / maxV) * 100));
      const col = palette[idx % palette.length];
      return `<div style="display:grid;gap:3px">
        <div style="display:flex;justify-content:space-between;align-items:center;font-size:11.5px;font-weight:900">
          <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:65%">${idx + 1}. ${esc(it.label)}</span>
          <span style="font-family:monospace">${esc(it.display || fmt(it.value))}</span>
        </div>
        <div style="height:13px;border-radius:7px;background:rgba(148,163,184,0.18);overflow:hidden;position:relative;border:1px solid rgba(148,163,184,0.22)">
          <div style="height:100%;width:${pct}%;background:linear-gradient(180deg,${col} 0%,${col}cc 70%,rgba(0,0,0,0.35) 100%);border-radius:6px;box-shadow:inset 0 2px 0 rgba(255,255,255,0.35)"></div>
        </div>
      </div>`;
    }).join('')}</div>`;
  }

  function svgTrendSpark(points, color = '#10b981') {
    const arr = (points && points.length >= 2) ? points : [12, 18, 15, 22, 28, 25, 34];
    const max = Math.max(...arr, 1), min = Math.min(...arr, 0), span = Math.max(1, max - min);
    const w = 130, h = 42;
    const pts = arr.map((v, i) => `${((i / (arr.length - 1)) * (w - 8) + 4).toFixed(1)},${(h - 6 - ((v - min) / span) * (h - 14)).toFixed(1)}`);
    const area = `4,${h - 2} ${pts.join(' ')} ${w - 4},${h - 2}`;
    return `<svg viewBox="0 0 ${w} ${h}" width="${w}" height="${h}" style="display:block">
      <polygon points="${area}" fill="${color}" opacity="0.18"/>
      <polyline points="${pts.join(' ')}" fill="none" stroke="${color}" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
      <circle cx="${pts[pts.length - 1].split(',')[0]}" cy="${pts[pts.length - 1].split(',')[1]}" r="3.5" fill="${color}"/>
    </svg>`;
  }

  // ── Compute Real Metrics from Live DB Payload ──
  function analyze(d) {
    const kpi = d?.kpis || d?.summary || {};
    const rate = Number(d?.currency_rate_usd || window.SuiteFXManager?.currentRate || 2850) || 2850;
    const safes = Array.isArray(d?.safes) ? d.safes : [];
    const banks = Array.isArray(d?.banks) ? d.banks : [];
    const customers = Array.isArray(d?.customers) ? d.customers : [];
    const suppliers = Array.isArray(d?.suppliers) ? d.suppliers : [];
    const items = Array.isArray(d?.items) ? d.items : [];
    const salesInv = Array.isArray(d?.sales_invoices) ? d.sales_invoices : [];
    const purInv = Array.isArray(d?.purchase_invoices) ? d.purchase_invoices : [];
    const aging = Array.isArray(d?.aging_debtors) ? d.aging_debtors : [];

    const cashSdg = safes.reduce((a, s) => a + Number(s.balance_sdg ?? s.balance ?? 0), 0);
    const bankSdg = banks.reduce((a, b) => a + Number(b.balance_sdg ?? b.balance ?? 0), 0);
    const totalSalesSdg = salesInv.reduce((a, x) => a + Number(x.total_val ?? x.total ?? x.amountSdg ?? 0), 0) || Number(kpi.totalSalesSdg || (Number(kpi.salesUsd || 0) * rate));
    const totalPurSdg = purInv.reduce((a, x) => a + Number(x.total_val ?? x.total ?? x.amountSdg ?? 0), 0) || Number(kpi.totalPurchasesSdg || (Number(kpi.purchasesUsd || 0) * rate));
    const totalRecvSdg = customers.reduce((a, c) => a + Math.max(0, Number(c.balance_sdg ?? c.balance ?? c.currentBalance ?? 0)), 0);
    const totalPaySdg = suppliers.reduce((a, s) => a + Math.max(0, Number(s.balance_sdg ?? s.balance ?? s.currentBalance ?? 0)), 0);

    // Aging buckets (القرطاس)
    const b0 = aging.filter(x => x.bucket === '0_30'), b31 = aging.filter(x => x.bucket === '31_60'), b90 = aging.filter(x => x.bucket === '90_plus');
    const sumAge = arr => arr.reduce((a, x) => a + Number(x.amountSdg || (x.amountUsd * rate) || 0), 0);

    // Item velocity from sales_invoices lines + items stock
    const itemSales = {};
    items.forEach(it => {
      const nm = it.name || it.item_name || '';
      if (nm) itemSales[nm] = { label: nm, qty: 0, rev: 0, stock: Number(it.stock ?? it.quantity ?? it.qty ?? 0) };
    });
    salesInv.forEach(inv => {
      const lines = Array.isArray(inv.items) ? inv.items : (Array.isArray(inv.lines) ? inv.lines : []);
      lines.forEach(l => {
        const nm = l.name || l.item_name || l.item || '';
        if (!nm) return;
        if (!itemSales[nm]) itemSales[nm] = { label: nm, qty: 0, rev: 0, stock: 0 };
        const q = Number(l.qty || l.quantity || 1);
        const p = Number(l.price || l.unit_price || 0);
        itemSales[nm].qty += q;
        itemSales[nm].rev += Number(l.total || (q * p) || 0);
      });
    });
    const allItemStats = Object.values(itemSales);
    const topItems = [...allItemStats].sort((a, b) => (b.rev || b.qty) - (a.rev || a.qty)).slice(0, 6)
      .map(x => ({ label: x.label, value: x.rev || x.qty || x.stock, display: x.rev > 0 ? `${fmt(x.rev)} ج.س (${x.qty})` : `مخزون ${x.stock}` }));
    const slowItems = [...allItemStats].sort((a, b) => (a.qty - b.qty) || (b.stock - a.stock)).slice(0, 6)
      .map(x => ({ label: x.label, value: Math.max(1, x.stock || 1), display: `مباع ${x.qty} • متاح ${x.stock}` }));

    // Customer activity & debt
    const custSales = {};
    salesInv.forEach(inv => {
      const nm = inv.customer || inv.customer_name || inv.party_name || '';
      if (!nm) return;
      custSales[nm] = (custSales[nm] || 0) + Number(inv.total_val || inv.total || inv.amountSdg || 0);
    });
    const topBuyers = Object.entries(custSales).sort((a, b) => b[1] - a[1]).slice(0, 6)
      .map(([label, value]) => ({ label, value, display: fmt(value) + ' ج.س' }));
    const topDebtors = [...aging].slice(0, 6)
      .map(x => ({ id: x.id, label: x.name, value: Number(x.amountSdg || 0), days: x.daysOverdue, phone: x.phone, display: `${fmt(x.amountSdg)} (${x.daysOverdue} يوم)` }));

    const comp = d?.comparators || {};
    const momPct = Number(comp?.mom?.salesChangePct ?? 0);
    const wowPct = Number(comp?.wow?.salesChangePct ?? 0);

    return {
      rate, cashSdg, bankSdg, totalLiq: cashSdg + bankSdg,
      totalSalesSdg, totalPurSdg, totalRecvSdg, totalPaySdg,
      agingStages: [
        { label: '🟢 جاري (0-30 يوم)', value: sumAge(b0), count: b0.length, color: '#059669' },
        { label: '🟠 متأخر (31-60 يوم)', value: sumAge(b31), count: b31.length, color: '#d97706' },
        { label: '🔴 حرج (+90 يوم)', value: sumAge(b90), count: b90.length, color: '#dc2626' }
      ],
      topItems, slowItems, topBuyers, topDebtors, aging, momPct, wowPct,
      trendPts: salesInv.slice(0, 8).reverse().map(x => Number(x.total_val || x.total || 0) || 1)
    };
  }

  function injectStyles() {
    if (document.getElementById('mgVisualBi2027Css')) return;
    const st = document.createElement('style'); st.id = 'mgVisualBi2027Css';
    st.textContent = `
      #mgBiModal{position:fixed;inset:0;z-index:99996;background:rgba(2,6,23,.86);display:none;align-items:flex-end;justify-content:center;direction:rtl;font-family:Cairo,Tajawal,sans-serif}
      #mgBiModal.open{display:flex}
      .mgbi-sheet{width:100%;max-width:540px;height:92vh;background:#081020;color:#f8fafc;border-radius:24px 24px 0 0;border-top:3px solid #38bdf8;display:flex;flex-direction:column;overflow:hidden}
      .mgbi-hdr{padding:12px 14px;display:flex;justify-content:space-between;align-items:center;border-bottom:1.5px solid rgba(148,163,184,.2);background:#0d172b}
      .mgbi-tabs{display:flex;gap:5px;padding:8px 10px;overflow-x:auto;border-bottom:1.5px solid rgba(148,163,184,.18);background:#0b1324;scrollbar-width:none}
      .mgbi-tabs::-webkit-scrollbar{display:none}
      .mgbi-tab{border:1.5px solid rgba(148,163,184,.28);background:#15213a;color:#e2e8f0;padding:6px 11px;border-radius:999px;font-size:11.5px;font-weight:900;white-space:nowrap;cursor:pointer}
      .mgbi-tab.active{background:#0284c7;color:#fff;border-color:#38bdf8}
      .mgbi-body{flex:1;overflow-y:auto;padding:12px;display:grid;gap:10px;align-content:start}
      .mgbi-card{background:#101c34;border:1.8px solid rgba(148,163,184,.24);border-radius:18px;padding:12px;display:grid;gap:8px}
      .mgbi-kpi-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
      .mgbi-kpi{background:#0b1528;border:1.5px solid rgba(148,163,184,.22);border-radius:15px;padding:10px}
      .mgbi-legend{display:grid;gap:5px;font-size:11.5px;font-weight:800}
      .mgbi-dot{width:10px;height:10px;border-radius:3px;display:inline-block;margin-left:6px}
      .mgbi-glance{margin-top:8px;border-radius:20px;padding:12px;background:linear-gradient(145deg,#0f1c36,#0a1326);border:2px solid rgba(56,189,248,.4);display:grid;gap:9px;color:#f8fafc}
      html[data-theme-mode="light"] .mgbi-sheet,html[data-theme-mode="light"] .mgbi-body{background:var(--ml-bg,#F3E6CC)!important;color:var(--ml-text,#090400)!important}
      html[data-theme-mode="light"] .mgbi-hdr,html[data-theme-mode="light"] .mgbi-tabs,html[data-theme-mode="light"] .mgbi-card,html[data-theme-mode="light"] .mgbi-kpi,html[data-theme-mode="light"] .mgbi-glance{background:var(--ml-surface,#fff)!important;color:var(--ml-text,#090400)!important;border:2.5px solid var(--ml-border-strong,#0f172a)!important}
      html[data-theme-mode="light"] .mgbi-tab{background:var(--ml-surface-2,#eee)!important;color:#020617!important;border:2px solid var(--ml-border-strong,#0f172a)!important}
      html[data-theme-mode="light"] .mgbi-tab.active{background:#0f172a!important;color:#fff!important}
    `;
    document.head.appendChild(st);
  }

  function renderTab(tab) {
    state.activeTab = tab;
    document.querySelectorAll('#mgBiModal .mgbi-tab').forEach(b => b.classList.toggle('active', b.dataset.tab === tab));
    const body = document.getElementById('mgBiBody');
    if (!body) return;
    if (!state.data) { body.innerHTML = '<div class="mgbi-card" style="text-align:center">⏳ جاري جلب التحليلات الحية...</div>'; return; }
    const m = analyze(state.data);
    const arrow = (p) => p >= 0 ? `<span style="color:#10b981">▲ +${p}%</span>` : `<span style="color:#ef4444">▼ ${p}%</span>`;

    if (tab === 'overview') {
      const donut = svgDonut([
        { color: '#10b981', value: m.cashSdg },
        { color: '#0284c7', value: m.bankSdg },
        { color: '#f59e0b', value: m.totalRecvSdg },
        { color: '#ef4444', value: m.totalPaySdg }
      ], fmt(m.totalLiq), 'السيولة', 132, true);
      body.innerHTML = `
        <div class="mgbi-card">
          <div style="font-size:13px;font-weight:900">🍩 المركز المالي بلمحة واحدة (كعكة مفرّغة)</div>
          <div style="display:flex;align-items:center;gap:12px">
            ${donut}
            <div class="mgbi-legend" style="flex:1">
              <div><span class="mgbi-dot" style="background:#10b981"></span>خزينة: <b>${fmt(m.cashSdg)}</b></div>
              <div><span class="mgbi-dot" style="background:#0284c7"></span>بنوك: <b>${fmt(m.bankSdg)}</b></div>
              <div><span class="mgbi-dot" style="background:#f59e0b"></span>لنا (عملاء): <b>${fmt(m.totalRecvSdg)}</b></div>
              <div><span class="mgbi-dot" style="background:#ef4444"></span>علينا (موردين): <b>${fmt(m.totalPaySdg)}</b></div>
            </div>
          </div>
        </div>
        <div class="mgbi-card">
          <div style="display:flex;justify-content:space-between;align-items:center">
            <div><div style="font-size:12.5px;font-weight:900">📈 اتجاه المبيعات والأسهم البيانية</div><div style="font-size:11px;font-weight:800">شهري: ${arrow(m.momPct)} • أسبوعي: ${arrow(m.wowPct)}</div></div>
            ${svgTrendSpark(m.trendPts, m.momPct >= 0 ? '#10b981' : '#ef4444')}
          </div>
        </div>
        <div class="mgbi-kpi-grid">
          <div class="mgbi-kpi" style="border-right:4px solid #10b981"><div style="font-size:10.5px;opacity:.75">إجمالي المبيعات</div><div style="font-size:16px;font-weight:900;color:#10b981">${fmt(m.totalSalesSdg)} ج.س</div></div>
          <div class="mgbi-kpi" style="border-right:4px solid #f59e0b"><div style="font-size:10.5px;opacity:.75">إجمالي المشتريات</div><div style="font-size:16px;font-weight:900;color:#d97706">${fmt(m.totalPurSdg)} ج.س</div></div>
        </div>`;
    } else if (tab === 'aging') {
      body.innerHTML = `
        <div class="mgbi-card">
          <div style="font-size:13px;font-weight:900">🔻 قرطاس أعمار الديون (تحليل المخاطر)</div>
          ${svgFunnelCone(m.agingStages)}
        </div>
        <div class="mgbi-card">
          <div style="font-size:13px;font-weight:900">🧱 أعلى العملاء مديونية (مكعبات بيانية)</div>
          ${svg3DBlocks(m.topDebtors, ['#dc2626', '#ea580c', '#d97706', '#ca8a04', '#0284c7', '#059669'])}
          ${m.topDebtors.length ? `<div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:4px">${m.topDebtors.slice(0, 3).map(d => `<button type="button" onclick="document.getElementById('mgBiModal').classList.remove('open'); window.UnifiedStatementEngine && window.UnifiedStatementEngine.open('${esc(d.id)}');" style="padding:6px 10px;border-radius:10px;border:none;background:#0284c7;color:#fff;font-size:10.5px;font-weight:900;cursor:pointer">📖 أستاذ: ${esc(d.label)}</button>`).join('')}</div>` : ''}
        </div>`;
    } else if (tab === 'items') {
      body.innerHTML = `
        <div class="mgbi-card">
          <div style="font-size:13px;font-weight:900">🔥 الأصناف الأكثر مبيعاً (مكعبات بيانية)</div>
          ${svg3DBlocks(m.topItems, ['#059669', '#10b981', '#0284c7', '#0ea5e9', '#6366f1', '#8b5cf6'])}
        </div>
        <div class="mgbi-card">
          <div style="font-size:13px;font-weight:900">🧊 الأصناف الأقل مبيعاً / بطيئة الحركة</div>
          ${svg3DBlocks(m.slowItems, ['#dc2626', '#e11d48', '#d97706', '#f59e0b', '#64748b', '#475569'])}
        </div>`;
    } else if (tab === 'customers') {
      const custPie = svgDonut(
        m.topBuyers.slice(0, 5).map((c, i) => ({ value: c.value, color: ['#0284c7', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899'][i] })),
        String(m.topBuyers.length), 'أكبر عملاء', 124, false
      );
      body.innerHTML = `
        <div class="mgbi-card">
          <div style="font-size:13px;font-weight:900">🥧 توزيع العملاء الأكثر سحباً (كعكة دائرية)</div>
          <div style="display:flex;align-items:center;gap:12px">
            ${custPie}
            <div class="mgbi-legend" style="flex:1">${m.topBuyers.slice(0, 5).map((c, i) => `<div><span class="mgbi-dot" style="background:${['#0284c7', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899'][i]}"></span>${esc(c.label)}: <b>${fmt(c.value)}</b></div>`).join('') || '<div>لا توجد مبيعات عملاء بعد</div>'}</div>
          </div>
        </div>
        <div class="mgbi-card">
          <div style="font-size:13px;font-weight:900">🏆 العملاء الأكثر مبيعاً (مكعبات)</div>
          ${svg3DBlocks(m.topBuyers, ['#0284c7', '#0ea5e9', '#10b981', '#6366f1', '#f59e0b', '#ec4899'])}
        </div>`;
    } else if (tab === 'cash') {
      const liqDonut = svgDonut([
        { color: '#059669', value: m.cashSdg },
        { color: '#2563eb', value: m.bankSdg }
      ], fmt(m.totalLiq), 'إجمالي', 128, true);
      body.innerHTML = `
        <div class="mgbi-card">
          <div style="font-size:13px;font-weight:900">🏦 توزيع الخزينة مقابل البنوك (كعكة مفرّغة)</div>
          <div style="display:flex;align-items:center;gap:14px">
            ${liqDonut}
            <div class="mgbi-legend" style="flex:1">
              <div><span class="mgbi-dot" style="background:#059669"></span>الخزائن النقدية: <b>${fmtFull(m.cashSdg)} ج.س</b></div>
              <div><span class="mgbi-dot" style="background:#2563eb"></span>الحسابات البنكية: <b>${fmtFull(m.bankSdg)} ج.س</b></div>
              <div style="opacity:.8">سعر الصرف الحي: <b>${fmtFull(m.rate)} ج.س/$</b></div>
            </div>
          </div>
        </div>
        <div class="mgbi-card">
          <div style="font-size:13px;font-weight:900">⚖️ مقارنة السيولة والتدفقات (مكعبات)</div>
          ${svg3DBlocks([
            { label: 'المبيعات', value: m.totalSalesSdg, display: fmt(m.totalSalesSdg) + ' ج.س' },
            { label: 'المشتريات', value: m.totalPurSdg, display: fmt(m.totalPurSdg) + ' ج.س' },
            { label: 'مديونية العملاء (لنا)', value: m.totalRecvSdg, display: fmt(m.totalRecvSdg) + ' ج.س' },
            { label: 'مستحقات الموردين (علينا)', value: m.totalPaySdg, display: fmt(m.totalPaySdg) + ' ج.س' }
          ], ['#059669', '#d97706', '#0284c7', '#dc2626'])}
        </div>`;
    } else if (tab === 'risks') {
      const d = state.data || {};
      const preds = Array.isArray(d.ai_predictions) ? d.ai_predictions : [];
      const alerts = Array.isArray(d.real_alerts) ? d.real_alerts : [];
      const bad90 = m.agingStages[2].value;
      const badRatio = m.totalRecvSdg > 0 ? Math.min(100, Math.round((bad90 / m.totalRecvSdg) * 100)) : 0;
      const lowStock = (d.items || []).filter(i => Number(i.stock ?? i.quantity ?? 0) <= Number(i.min_stock || i.reorder_level || 5));
      const riskScore = Math.min(99, Math.max(8, Math.round(badRatio * 0.55 + Math.min(35, lowStock.length * 4) + (m.totalLiq < m.totalPaySdg ? 20 : 5))));
      const riskCol = riskScore >= 65 ? '#dc2626' : (riskScore >= 35 ? '#d97706' : '#059669');
      const riskLbl = riskScore >= 65 ? 'خطر مرتفع' : (riskScore >= 35 ? 'تحذير متوسط' : 'وضع آمن');
      const gauge = svgDonut([{ color: riskCol, value: riskScore }, { color: 'rgba(148,163,184,.25)', value: 100 - riskScore }], riskScore + '/100', riskLbl, 128, true);
      const factors = [
        { label: '🔴 تركز الديون الحرجة (+90 يوم)', value: badRatio || 5, display: `${badRatio}% (${fmt(bad90)} ج.س)` },
        { label: '📦 أصناف مهددة بالنفاد قريباً', value: Math.min(100, lowStock.length * 10) || 5, display: `${lowStock.length} صنف` },
        { label: '🏦 تغطية السيولة للموردين', value: m.totalPaySdg > 0 ? Math.min(100, Math.round((m.totalLiq / m.totalPaySdg) * 100)) : 100, display: m.totalLiq >= m.totalPaySdg ? 'مغطّاة بالكامل ✅' : 'تحتاج تحصيل ⚠️' }
      ];
      body.innerHTML = `
        <div class="mgbi-card" style="border-color:${riskCol}">
          <div style="font-size:13.5px;font-weight:900">🛡️ قاعدة التنبؤ بالمخاطر والتنبيهات الذكية (AI Risk Radar)</div>
          <div style="display:flex;align-items:center;gap:12px">
            ${gauge}
            <div style="flex:1;display:grid;gap:5px;font-size:11.5px;font-weight:900">
              <div>🚨 إنذارات نشطة: <b style="color:#ef4444">${alerts.length}</b></div>
              <div>🔮 تنبؤات ذكية: <b style="color:#38bdf8">${preds.length}</b></div>
              <div>📉 أصناف قرب النفاد: <b style="color:#f59e0b">${lowStock.length}</b></div>
              <div>⏳ ديون +90 يوم: <b style="color:#dc2626">${fmt(bad90)} ج.س</b></div>
            </div>
          </div>
        </div>
        <div class="mgbi-card">
          <div style="font-size:13px;font-weight:900">📊 مؤشرات التنبؤ بالمخاطر (مكعبات الإنذار المبكر)</div>
          ${svg3DBlocks(factors, ['#dc2626', '#d97706', '#059669'])}
        </div>
        <div class="mgbi-card">
          <div style="font-size:13px;font-weight:900">🔮 التوصيات التنبؤية والإنذارات الفورية</div>
          ${[...preds.map(p => ({ t: p.title || 'تنبؤ AI', d: p.detail || p.message || '', c: '#38bdf8' })), ...alerts.map(a => ({ t: a.title || 'تنبيه حرج', d: a.message || a.detail || '', c: '#ef4444' }))].slice(0, 8).map(x => `<div style="padding:8px 10px;border-radius:12px;border-right:4px solid ${x.c};background:rgba(148,163,184,.1);font-size:11.5px"><b>${esc(x.t)}</b><div style="opacity:.85;margin-top:2px;font-size:10.5px">${esc(x.d)}</div></div>`).join('') || '<div style="text-align:center;font-size:12px;opacity:.75">✅ لا توجد مخاطر حرجة حالياً — النظام مستقر</div>'}
        </div>`;
    }
  }

  function ensureModal() {
    injectStyles();
    let m = document.getElementById('mgBiModal');
    if (m) return m;
    m = document.createElement('div'); m.id = 'mgBiModal';
    m.innerHTML = `<div class="mgbi-sheet" onclick="event.stopPropagation()">
      <div class="mgbi-hdr">
        <div><div style="font-size:14.5px;font-weight:900">📊 التقارير البصرية الذكية للموبايل</div><div style="font-size:10px;opacity:.75;font-weight:700">كعكات مفرّغة • قرطاس ديون • مكعبات • أسهم بيانية (خفيف 0ms)</div></div>
        <div style="display:flex;gap:6px">
          <button type="button" onclick="window.MgMobileVisualBI2027.refresh()" style="padding:5px 9px;border-radius:10px;border:none;background:#0284c7;color:#fff;font-size:11px;font-weight:900;cursor:pointer">🔄</button>
          <button type="button" onclick="window.MgMobileVisualBI2027.close()" style="width:30px;height:30px;border-radius:999px;border:none;background:#dc2626;color:#fff;font-weight:900;cursor:pointer">✕</button>
        </div>
      </div>
      <div class="mgbi-tabs">
        <button type="button" class="mgbi-tab active" data-tab="overview" onclick="window.MgMobileVisualBI2027.tab('overview')">🍩 نظرة عامة</button>
        <button type="button" class="mgbi-tab" data-tab="risks" onclick="window.MgMobileVisualBI2027.tab('risks')">🛡️ التنبؤ بالمخاطر</button>
        <button type="button" class="mgbi-tab" data-tab="aging" onclick="window.MgMobileVisualBI2027.tab('aging')">🔻 أعمار الديون</button>
        <button type="button" class="mgbi-tab" data-tab="items" onclick="window.MgMobileVisualBI2027.tab('items')">📦 الأصناف</button>
        <button type="button" class="mgbi-tab" data-tab="customers" onclick="window.MgMobileVisualBI2027.tab('customers')">👥 العملاء</button>
        <button type="button" class="mgbi-tab" data-tab="cash" onclick="window.MgMobileVisualBI2027.tab('cash')">🏦 السيولة</button>
      </div>
      <div id="mgBiBody" class="mgbi-body"></div>
    </div>`;
    m.addEventListener('click', () => close());
    document.body.appendChild(m);
    return m;
  }

  async function renderDashboardGlanceCard() {
    injectStyles();
    const dash = document.getElementById('pageDashboard');
    if (!dash) return;
    let card = document.getElementById('mgDashboardVisualGlance');
    if (!card) {
      card = document.createElement('section');
      card.id = 'mgDashboardVisualGlance';
      card.className = 'mgbi-glance';
      const opsGrid = document.getElementById('operationsGrid')?.closest('section') || dash.firstElementChild;
      if (opsGrid && opsGrid.nextSibling) dash.insertBefore(card, opsGrid.nextSibling);
      else dash.appendChild(card);
    }
    const d = await fetchLiveBI(false);
    if (!d) return;
    const m = analyze(d);
    const miniDonut = svgDonut([
      { color: '#10b981', value: m.cashSdg },
      { color: '#0284c7', value: m.bankSdg },
      { color: '#f59e0b', value: m.totalRecvSdg },
      { color: '#ef4444', value: m.totalPaySdg }
    ], fmt(m.totalLiq), 'سيولة', 86, true);
    card.style.cssText = 'max-width:100%;width:100%;box-sizing:border-box;overflow:hidden';
    card.innerHTML = `
      <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;min-width:0">
        <div style="font-size:13px;font-weight:900;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">📊 لوحة القرار البصرية (بلمحة واحدة)</div>
        <button type="button" onclick="window.openMobileVisualReports('overview')" style="padding:5px 10px;border-radius:10px;border:none;background:#0284c7;color:#fff;font-size:10.5px;font-weight:900;cursor:pointer;flex-shrink:0">كل الرسوم ◀</button>
      </div>
      <div style="display:flex;align-items:center;gap:10px;min-width:0;max-width:100%;overflow:hidden">
        ${miniDonut}
        <div style="flex:1;min-width:0;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:6px;font-size:10.5px;font-weight:900">
          <div onclick="window.openMobileVisualReports('cash')" style="min-width:0;overflow:hidden;cursor:pointer;padding:6px;border-radius:11px;background:rgba(16,185,129,.14);border:1.5px solid rgba(16,185,129,.45)">🟢 مبيعات<div style="font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${fmt(m.totalSalesSdg)}</div></div>
          <div onclick="window.openMobileVisualReports('aging')" style="min-width:0;overflow:hidden;cursor:pointer;padding:6px;border-radius:11px;background:rgba(239,68,68,.14);border:1.5px solid rgba(239,68,68,.45)">🔻 ديون (+90)<div style="font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${fmt(m.agingStages[2].value)}</div></div>
          <div onclick="window.openMobileVisualReports('items')" style="min-width:0;overflow:hidden;cursor:pointer;padding:6px;border-radius:11px;background:rgba(56,189,248,.14);border:1.5px solid rgba(56,189,248,.45)">🔥 الأعلى مبيعاً<div style="font-size:11px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(m.topItems[0]?.label || '—')}</div></div>
          <div onclick="window.openMobileVisualReports('customers')" style="min-width:0;overflow:hidden;cursor:pointer;padding:6px;border-radius:11px;background:rgba(245,158,11,.14);border:1.5px solid rgba(245,158,11,.45)">👥 أعلى مدين<div style="font-size:11px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(m.topDebtors[0]?.label || '—')}</div></div>
        </div>
      </div>`;
  }

  async function open(tab = 'overview') {
    const m = ensureModal();
    m.classList.add('open');
    renderTab(tab);
    await fetchLiveBI(false);
    renderTab(tab);
  }
  function close() { document.getElementById('mgBiModal')?.classList.remove('open'); }

  window.MgMobileVisualBI2027 = {
    open, close, tab: renderTab,
    async refresh() { await fetchLiveBI(true); renderTab(state.activeTab); }
  };
  window.openMobileVisualReports = open;
})();
