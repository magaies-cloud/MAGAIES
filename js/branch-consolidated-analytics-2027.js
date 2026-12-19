// AL-SAYTARA 2027 — Consolidated Multi-Branch Executive Command, AI Analytics, 4-Mode Visual Charts & Risk Radar
(function (window) {
    'use strict';

    let _lastData = null;
    let _isUsd = false;
    let _chartMode = 'bars'; // bars | line | donut | radar
    let _chartMetric = 'all'; // all | sales | purchases | liquidity | safes_cash | banks_cash | net_profit | expenses | ar | ap | receipts | payments | stock_val

    const METRIC_DEFS = [
        { k: 'sales', lbl: 'إجمالي المبيعات', col: '#38bdf8' },
        { k: 'purchases', lbl: 'إجمالي المشتريات', col: '#818cf8' },
        { k: 'liquidity', lbl: 'إجمالي السيولة', col: '#34d399' },
        { k: 'safes_cash', lbl: 'السيولة النقدية بالخزن', col: '#10b981' },
        { k: 'banks_cash', lbl: 'السيولة البنكية', col: '#22d3ee' },
        { k: 'net_profit', lbl: 'صافي الأرباح', col: '#fde047' },
        { k: 'expenses', lbl: 'إجمالي المصروفات', col: '#fb923c' },
        { k: 'ar', lbl: 'ديون العملاء بالسوق', col: '#f59e0b' },
        { k: 'ap', lbl: 'مستحقات الموردين', col: '#fb7185' },
        { k: 'receipts', lbl: 'إجمالي المقبوضات', col: '#4ade80' },
        { k: 'payments', lbl: 'إجمالي الدفعيات', col: '#f472b6' },
        { k: 'stock_val', lbl: 'القيمة المخزنية', col: '#c084fc' }
    ];

    function getMobileVisCfg() {
        try { return Object.assign({ kpis: true, summary: true, charts: true, matrix12: true, items: true, customers: true, cockpit: true }, JSON.parse(localStorage.getItem('magaies_mobile_branch_cards_cfg') || '{}')); }
        catch (_) { return { kpis: true, summary: true, charts: true, matrix12: true, items: true, customers: true, cockpit: true }; }
    }

    window.setBranchChartMetric = function (mk) {
        _chartMetric = mk;
        if (_lastData) renderVisualChartBox(_lastData);
    };

    window.toggleMobileBranchSection = function (secKey, checked) {
        const cfg = getMobileVisCfg();
        cfg[secKey] = !!checked;
        localStorage.setItem('magaies_mobile_branch_cards_cfg', JSON.stringify(cfg));
        if (_lastData) window.renderBranchConsolidatedSuite(_lastData);
    };

    window.toggleMobileBranchCustomizer = function () {
        const dr = document.getElementById('bm-mobile-customizer-drawer');
        if (!dr) return;
        if (dr.style.display === 'block') { dr.style.display = 'none'; return; }
        const cfg = getMobileVisCfg();
        const opts = [
            { k: 'kpis', t: 'البطاقات المالية الـ 12' },
            { k: 'matrix12', t: 'التحليل البياني البصري الشامل بين الفروع (12 مجالاً)' },
            { k: 'charts', t: 'استوديو الرسوم البيانية ورادار المخاطر' },
            { k: 'summary', t: 'بطاقتا صافي الأرباح ومجموع المبيعات والمشتريات' },
            { k: 'items', t: 'الأصناف الأكثر مبيعاً والأكثر ربحاً' },
            { k: 'customers', t: 'رادار دوريات العملاء وسجل الديون والسقوفات' },
            { k: 'cockpit', t: 'غرفة القيادة والرادار المحاسبي والتنبؤ الذكي AI' }
        ];
        dr.style.display = 'block';
        dr.innerHTML = `<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
            <strong style="color:#5eead4;">📱 تخصيص واختصار ما يظهر على شاشة الجوال واللوحة (يُحفظ تلقائياً):</strong>
            <button type="button" class="bm-btn" style="height:26px;padding:0 10px;font-size:0.75rem;background:#334155;" onclick="document.getElementById('bm-mobile-customizer-drawer').style.display='none'">إغلاق ✕</button>
        </div><div style="display:flex;flex-wrap:wrap;gap:8px;">` + opts.map(o => `<label style="display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:8px;background:rgba(15,23,42,0.75);border:1px solid #14b8a6;font-size:0.82rem;cursor:pointer;">
            <input type="checkbox" ${cfg[o.k] !== false ? 'checked' : ''} onchange="window.toggleMobileBranchSection('${o.k}', this.checked)"> ${o.t}
        </label>`).join('') + `</div>`;
    };

    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    function getRate() {
        const hdrEl = document.getElementById('global-exchange-rate-val');
        const hVal = hdrEl ? parseFloat(String(hdrEl.textContent || '').replace(/,/g, '')) : 0;
        return hVal > 1 ? hVal : ((_lastData && Number(_lastData.usd_rate) > 1) ? Number(_lastData.usd_rate) : 2500);
    }
    function fmtM(n) {
        const raw = Number(n) || 0;
        if (_isUsd) {
            const u = raw / Math.max(1, getRate());
            return '$ ' + u.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 1 });
        }
        return Math.round(raw).toLocaleString('en-US') + ' ج.س';
    }

    window.toggleBranchConsolidatedCurrency = function () {
        _isUsd = !_isUsd;
        const btn = document.getElementById('bm-curr-toggle-btn');
        if (btn) btn.innerHTML = _isUsd ? '💵 العرض: دولار ($) ⇄ جنيه' : '🇸🇩 العرض: جنيه (ج.س) ⇄ دولار';
        if (_lastData) window.renderBranchConsolidatedSuite(_lastData);
    };

    window.setBranchChartMode = function (mode) {
        _chartMode = mode;
        if (_lastData) renderVisualChartBox(_lastData);
    };

    window.drillBranchKpi = function (field, title, color) {
        if (!_lastData) return;
        const box = document.getElementById('bm-kpi-drilldown-bar');
        if (!box) return;
        const tot = Math.max(1, Math.abs(Number((_lastData.consolidated || {})[field]) || 0));
        const cards = (_lastData.branches || []).map(b => {
            const v = Number(b[field]) || 0;
            const pct = Math.min(100, Math.round((Math.abs(v) / tot) * 100));
            return `<div class="bm-box" style="padding:8px 12px;border-color:${color};">
                <div style="display:flex;justify-content:space-between;font-size:0.84rem;font-weight:900;">
                    <span>${b.is_hq ? '👑 ' : '🏢 '}${esc(b.name)}</span>
                    <span style="color:${color};">${fmtM(v)} (${pct}%)</span>
                </div>
                <div style="height:6px;border-radius:4px;background:rgba(148,163,184,0.2);margin-top:6px;overflow:hidden;">
                    <div style="width:${pct}%;height:100%;background:${color};"></div>
                </div>
            </div>`;
        }).join('');
        box.style.display = 'block';
        box.innerHTML = `<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
            <strong style="color:${color};font-size:0.94rem;">🔍 التفصيل الفرعي المجمع لـ: ${esc(title)} (الإجمالي: ${fmtM((_lastData.consolidated || {})[field])})</strong>
            <button type="button" class="bm-btn" style="height:26px;padding:0 10px;font-size:0.75rem;background:#334155;" onclick="document.getElementById('bm-kpi-drilldown-bar').style.display='none'">إغلاق ✕</button>
        </div><div class="bm-grid">${cards}</div>`;
    };

    function renderVisualChartBox(d) {
        const mount = document.getElementById('bm-multi-chart-svg-mount');
        if (!mount) return;
        ['bars', 'line', 'donut', 'radar'].forEach(m => {
            const b = document.getElementById('bm-ch-btn-' + m);
            if (b) b.style.background = (_chartMode === m) ? 'linear-gradient(135deg,#0284c7,#2563eb)' : 'rgba(15,23,42,0.85)';
        });

        const branches = d.branches || [];
        const c = d.consolidated || {};
        const an = d.analytics || {};

        if (_chartMode === 'bars') {
            if (!branches.length) { mount.innerHTML = '<div style="padding:20px;opacity:0.7;">لا توجد بيانات فروع للعرض.</div>'; return; }
            if (_chartMetric !== 'all') {
                const md = METRIC_DEFS.find(x => x.k === _chartMetric) || METRIC_DEFS[0];
                const maxSingle = Math.max(1, ...branches.map(b => Math.abs(Number(b[md.k]) || 0)));
                const bwS = Math.max(340, branches.length * 115);
                const singleBars = branches.map((b, idx) => {
                    const x0 = 40 + idx * 105;
                    const v = Number(b[md.k]) || 0;
                    const h = Math.round((Math.abs(v) / maxSingle) * 140);
                    return `<g>
                        <rect x="${x0}" y="${170 - h}" width="46" height="${Math.max(4, h)}" rx="6" fill="${md.col}"><title>${esc(b.name)}: ${fmtM(v)}</title></rect>
                        <text x="${x0 + 23}" y="${Math.max(14, 164 - h)}" text-anchor="middle" fill="${md.col}" font-size="10" font-weight="900">${esc(fmtM(v))}</text>
                        <text x="${x0 + 23}" y="192" text-anchor="middle" fill="currentColor" font-size="10.5" font-weight="900">${esc((b.name || '').slice(0, 14))}</text>
                    </g>`;
                }).join('');
                mount.innerHTML = `<div style="font-size:0.82rem;text-align:center;color:${md.col};margin-bottom:4px;">مقارنة الفروع في: <strong>${md.lbl}</strong></div>
                <div style="overflow-x:auto;"><svg viewBox="0 0 ${bwS} 205" style="width:100%;min-width:320px;height:210px;"><line x1="20" y1="170" x2="${bwS - 15}" y2="170" stroke="rgba(148,163,184,0.35)" stroke-width="1.5"/>${singleBars}</svg></div>`;
                return;
            }
            const maxV = Math.max(1, ...branches.map(b => Math.max(b.sales || 0, b.purchases || 0, b.liquidity || 0, Math.max(0, b.net_profit || 0))));
            const bw = Math.max(340, branches.length * 145);
            const barsSvg = branches.map((b, idx) => {
                const x0 = 35 + idx * 135;
                const hSal = Math.round(((b.sales || 0) / maxV) * 145);
                const hPur = Math.round(((b.purchases || 0) / maxV) * 145);
                const hLiq = Math.round(((b.liquidity || 0) / maxV) * 145);
                const hPrf = Math.round((Math.max(0, b.net_profit || 0) / maxV) * 145);
                const lbl = esc((b.name || '').slice(0, 16));
                return `<g>
                    <rect x="${x0}" y="${170 - hSal}" width="20" height="${Math.max(3, hSal)}" rx="4" fill="#38bdf8"><title>مبيعات: ${fmtM(b.sales)}</title></rect>
                    <rect x="${x0 + 23}" y="${170 - hPur}" width="20" height="${Math.max(3, hPur)}" rx="4" fill="#a78bfa"><title>مشتريات: ${fmtM(b.purchases)}</title></rect>
                    <rect x="${x0 + 46}" y="${170 - hLiq}" width="20" height="${Math.max(3, hLiq)}" rx="4" fill="#34d399"><title>سيولة: ${fmtM(b.liquidity)}</title></rect>
                    <rect x="${x0 + 69}" y="${170 - hPrf}" width="20" height="${Math.max(3, hPrf)}" rx="4" fill="#fbbf24"><title>ربح: ${fmtM(b.net_profit)}</title></rect>
                    <text x="${x0 + 45}" y="192" text-anchor="middle" fill="currentColor" font-size="11" font-weight="900">${lbl}</text>
                </g>`;
            }).join('');
            mount.innerHTML = `<div style="font-size:0.78rem;display:flex;gap:12px;justify-content:center;margin-bottom:6px;flex-wrap:wrap;">
                <span style="color:#38bdf8;">■ المبيعات</span><span style="color:#a78bfa;">■ المشتريات</span><span style="color:#34d399;">■ السيولة</span><span style="color:#fbbf24;">■ صافي الربح</span>
            </div>
            <div style="overflow-x:auto;"><svg viewBox="0 0 ${bw} 205" style="width:100%;min-width:340px;height:210px;">
                <line x1="20" y1="170" x2="${bw - 15}" y2="170" stroke="rgba(148,163,184,0.35)" stroke-width="1.5"/>
                ${barsSvg}
            </svg></div>`;
            return;
        }

        if (_chartMode === 'line') {
            const tl = (an.timeline && an.timeline.length) ? an.timeline : branches.map(b => ({ date: (b.name || '').slice(0, 10), sales: b.sales || 0, purchases: b.purchases || 0 }));
            if (!tl.length) { mount.innerHTML = '<div style="padding:20px;opacity:0.7;">لا توجد سلسلة زمنية بعد.</div>'; return; }
            const maxY = Math.max(1, ...tl.map(p => Math.max(p.sales || 0, p.purchases || 0)));
            const stepX = tl.length > 1 ? (460 / (tl.length - 1)) : 0;
            const ptsSal = tl.map((p, i) => `${35 + i * stepX},${165 - Math.round(((p.sales || 0) / maxY) * 135)}`).join(' ');
            const ptsPur = tl.map((p, i) => `${35 + i * stepX},${165 - Math.round(((p.purchases || 0) / maxY) * 135)}`).join(' ');
            const lbls = tl.map((p, i) => `<text x="${35 + i * stepX}" y="190" text-anchor="middle" fill="currentColor" font-size="9.5" font-weight="800">${esc(String(p.date).slice(-5))}</text>`).join('');
            mount.innerHTML = `<div style="font-size:0.78rem;display:flex;gap:14px;justify-content:center;margin-bottom:6px;"><span style="color:#38bdf8;">● منحنى التدفق والمبيعات</span><span style="color:#f472b6;">● منحنى المشتريات</span></div>
            <svg viewBox="0 0 530 205" style="width:100%;height:210px;">
                <line x1="25" y1="165" x2="505" y2="165" stroke="rgba(148,163,184,0.35)" stroke-width="1.5"/>
                <polyline fill="none" stroke="#38bdf8" stroke-width="3" points="${ptsSal}"/>
                <polyline fill="none" stroke="#f472b6" stroke-width="2.5" stroke-dasharray="5,3" points="${ptsPur}"/>
                ${lbls}
            </svg>`;
            return;
        }

        if (_chartMode === 'donut') {
            const slices = [
                { lbl: 'سيولة الخزن', val: Math.max(0, c.safes_cash || 0), col: '#34d399' },
                { lbl: 'سيولة البنوك', val: Math.max(0, c.banks_cash || 0), col: '#38bdf8' },
                { lbl: 'قيمة المخزون', val: Math.max(0, c.stock_val || 0), col: '#a78bfa' },
                { lbl: 'ديون العملاء', val: Math.max(0, c.ar || 0), col: '#fbbf24' }
            ];
            const sum = Math.max(1, slices.reduce((s, x) => s + x.val, 0));
            let acc = 0;
            const r = 62, circ = 2 * Math.PI * r;
            const arcs = slices.map(sl => {
                const frac = sl.val / sum;
                const len = frac * circ;
                const off = -acc * circ;
                acc += frac;
                return `<circle cx="95" cy="95" r="${r}" fill="transparent" stroke="${sl.col}" stroke-width="24" stroke-dasharray="${len} ${circ}" stroke-dashoffset="${off}" transform="rotate(-90 95 95)"/>`;
            }).join('');
            const leg = slices.map(sl => `<div style="display:flex;justify-content:space-between;gap:10px;font-size:0.82rem;margin-bottom:5px;">
                <span><span style="color:${sl.col};">●</span> ${sl.lbl}</span><strong>${fmtM(sl.val)} (${Math.round((sl.val / sum) * 100)}%)</strong>
            </div>`).join('');
            mount.innerHTML = `<div style="display:flex;align-items:center;justify-content:space-around;flex-wrap:wrap;gap:12px;">
                <svg viewBox="0 0 190 190" style="width:175px;height:175px;">${arcs}<text x="95" y="99" text-anchor="middle" fill="currentColor" font-size="11" font-weight="900">توزيع الأصول</text></svg>
                <div style="min-width:210px;">${leg}</div>
            </div>`;
            return;
        }

        // Radar spider chart (5 axes)
        const ar = an.accounting_radar || {};
        const rk = an.risk_radar || {};
        const axes = [
            { lbl: 'الأمان المالي', v: rk.safety_score_pct || 85 },
            { lbl: 'التحصيل', v: Math.min(100, ar.collection_rate_pct || 80) },
            { lbl: 'تغطية السيولة', v: Math.min(100, ar.liquidity_ap_coverage_pct || 90) },
            { lbl: 'هامش الربح', v: Math.max(15, Math.min(100, (ar.profit_margin_pct || 20) * 2.5)) },
            { lbl: 'ضبط المصروف', v: Math.max(10, 100 - (ar.expense_ratio_pct || 15)) }
        ];
        const cx = 135, cy = 102, rad = 72;
        const poly = axes.map((ax, i) => {
            const ang = (-Math.PI / 2) + (i * 2 * Math.PI / axes.length);
            const rr = (Math.max(8, Math.min(100, ax.v)) / 100) * rad;
            return `${(cx + rr * Math.cos(ang)).toFixed(1)},${(cy + rr * Math.sin(ang)).toFixed(1)}`;
        }).join(' ');
        const spokes = axes.map((ax, i) => {
            const ang = (-Math.PI / 2) + (i * 2 * Math.PI / axes.length);
            const x2 = cx + rad * Math.cos(ang), y2 = cy + rad * Math.sin(ang);
            const lx = cx + (rad + 26) * Math.cos(ang), ly = cy + (rad + 18) * Math.sin(ang);
            return `<line x1="${cx}" y1="${cy}" x2="${x2}" y2="${y2}" stroke="rgba(148,163,184,0.3)"/><text x="${lx}" y="${ly}" text-anchor="middle" fill="currentColor" font-size="10" font-weight="900">${ax.lbl} (${Math.round(ax.v)}%)</text>`;
        }).join('');
        mount.innerHTML = `<svg viewBox="0 0 270 205" style="width:100%;height:210px;">
            <circle cx="${cx}" cy="${cy}" r="${rad}" fill="none" stroke="rgba(148,163,184,0.22)"/>
            <circle cx="${cx}" cy="${cy}" r="${rad * 0.6}" fill="none" stroke="rgba(148,163,184,0.18)"/>
            ${spokes}
            <polygon points="${poly}" fill="rgba(52,211,153,0.28)" stroke="#34d399" stroke-width="2.4"/>
        </svg>`;
    }

    window.renderBranchConsolidatedSuite = function (d) {
        _lastData = d;
        const c = d.consolidated || {};
        const an = d.analytics || {};
        const vis = getMobileVisCfg();
        const kpiMount = document.getElementById('bm-12-kpis-mount');
        if (kpiMount) kpiMount.style.display = vis.kpis !== false ? 'grid' : 'none';
        if (kpiMount && vis.kpis !== false) {
            const kpis = [
                { f: 'sales', t: '📈 إجمالي المبيعات المجمعة', v: c.sales, sub: `${c.sales_count || 0} فاتورة مبيعات`, col: '#38bdf8' },
                { f: 'purchases', t: '🛒 إجمالي المشتريات المجمعة', v: c.purchases, sub: `${c.purchases_count || 0} فاتورة مشتريات`, col: '#818cf8' },
                { f: 'liquidity', t: '💰 إجمالي السيولة في كل الفروع', v: c.liquidity, sub: 'مجموع الخزن + البنوك الفعلي', col: '#34d399' },
                { f: 'safes_cash', t: '🗄️ السيولة النقدية بالخزن', v: c.safes_cash, sub: `${c.safes_count || 0} خزنة مستقلة`, col: '#10b981' },
                { f: 'banks_cash', t: '🏦 السيولة البنكية (بنكك والبنوك)', v: c.banks_cash, sub: `${c.banks_count || 0} حساب بنكي`, col: '#22d3ee' },
                { f: 'net_profit', t: '🏆 صافي الأرباح المجمعة', v: c.net_profit, sub: `هامش الربح: ${(an.accounting_radar && an.accounting_radar.profit_margin_pct) || 0}%`, col: '#fde047' },
                { f: 'expenses', t: '🧾 إجمالي المصروفات المجمعة', v: c.expenses, sub: `نسبة المصروف: ${(an.accounting_radar && an.accounting_radar.expense_ratio_pct) || 0}%`, col: '#fb923c' },
                { f: 'ar', t: '👥 ديون العملاء لنا بالسوق', v: c.ar, sub: `${c.ar_customers_count || 0} عميل مدين عبر الفروع`, col: '#f59e0b' },
                { f: 'ap', t: '🏭 مستحقات الموردين علينا', v: c.ap, sub: `${c.ap_suppliers_count || 0} مورد دائن عبر الفروع`, col: '#fb7185' },
                { f: 'receipts', t: '📥 إجمالي المقبوضات والتحصيلات', v: c.receipts, sub: `كفاءة التحصيل: ${(an.accounting_radar && an.accounting_radar.collection_rate_pct) || 100}%`, col: '#4ade80' },
                { f: 'payments', t: '📤 إجمالي الدفعيات والمدفوعات', v: c.payments, sub: 'مدفوعات الموردين والمصروفات', col: '#f472b6' },
                { f: 'stock_val', t: '📦 إجمالي القيمة المخزنية', v: c.stock_val, sub: `${c.items_count || 0} بطاقة صنف في الفروع`, col: '#c084fc' }
            ];
            kpiMount.innerHTML = kpis.map(k => `<div class="bm-kpi" onclick="window.drillBranchKpi('${k.f}','${k.t}','${k.col}')" style="border-color:${k.col};cursor:pointer;transition:transform 0.15s;" title="اضغط لعرض تفصيل وحصة كل فرع">
                <div class="lbl">${k.t}</div>
                <div class="val" style="color:${k.col};">${fmtM(k.v)}</div>
                <div style="font-size:0.74rem;opacity:0.8;margin-top:3px;">${esc(k.sub)} • <span style="text-decoration:underline;">تفصيل الفروع</span></div>
            </div>`).join('');
        }

        const suiteMount = document.getElementById('bm-executive-ai-analytics-suite');
        if (!suiteMount) return;

        const ar = an.accounting_radar || {};
        const fc = an.ai_forecast_30d || {};
        const rk = an.risk_radar || {};

        const renderItemRows = (arr, valKey, col) => (arr && arr.length)
            ? arr.map((it, idx) => `<div style="display:flex;justify-content:space-between;align-items:center;padding:6px 8px;border-bottom:1px solid rgba(148,163,184,0.16);font-size:0.82rem;">
                <div><strong>#${idx + 1} ${esc(it.name)}</strong> <span style="font-size:0.72rem;padding:1px 6px;border-radius:5px;background:rgba(56,189,248,0.16);color:#38bdf8;">${esc(it.branch)}</span></div>
                <div style="color:${col};font-weight:900;">${fmtM(it[valKey])} <span style="font-size:0.73rem;opacity:0.75;">(${Math.round(it.qty || 0)} وحدة)</span></div>
            </div>`).join('')
            : `<div style="padding:12px;font-size:0.82rem;opacity:0.75;">لا توجد حركات أصناف مسجلة في الفروع المختارة بعد.</div>`;

        const custRows = (an.customer_buying_radar && an.customer_buying_radar.length)
            ? an.customer_buying_radar.map(cu => `<div style="display:flex;justify-content:space-between;align-items:center;padding:6px 8px;border-bottom:1px solid rgba(148,163,184,0.16);font-size:0.82rem;">
                <div><strong>👤 ${esc(cu.name)}</strong> <span style="font-size:0.72rem;opacity:0.8;">[${esc(cu.branch)} • ${cu.orders} فواتير]</span></div>
                <strong style="color:#38bdf8;">${fmtM(cu.total_bought)}</strong>
            </div>`).join('')
            : `<div style="padding:12px;font-size:0.82rem;opacity:0.75;">لا توجد دوريات شراء عملاء مسجلة بعد.</div>`;

        const debtRows = (an.debt_ceiling_register && an.debt_ceiling_register.length)
            ? an.debt_ceiling_register.map(dc => {
                const danger = dc.ceiling > 0 && dc.usage_pct >= 90;
                return `<div style="display:flex;justify-content:space-between;align-items:center;padding:6px 8px;border-bottom:1px solid rgba(148,163,184,0.16);font-size:0.82rem;">
                    <div><strong>${esc(dc.name)}</strong> <span style="font-size:0.72rem;opacity:0.8;">(${esc(dc.branch)})</span></div>
                    <div style="color:${danger ? '#fb7185' : '#fbbf24'};font-weight:900;">${fmtM(dc.debt)}${dc.ceiling > 0 ? ` / سقف ${fmtM(dc.ceiling)} (${dc.usage_pct}%)` : ''}</div>
                </div>`;
            }).join('')
            : `<div style="padding:12px;font-size:0.82rem;opacity:0.75;">صفر مديونيات متعثرة أو تجاوزات سقوفات حالياً ✓</div>`;

        const alertRows = (an.vital_alerts && an.vital_alerts.length)
            ? an.vital_alerts.map(al => `<div style="padding:7px 10px;border-radius:8px;margin-bottom:6px;background:${al.level === 'critical' ? 'rgba(244,63,94,0.16)' : 'rgba(245,158,11,0.14)'};border:1px solid ${al.level === 'critical' ? '#fb7185' : '#fbbf24'};font-size:0.81rem;">
                <strong>${al.level === 'critical' ? '🚨' : '⚠️'} [${esc(al.branch)}]:</strong> ${esc(al.msg)}
            </div>`).join('')
            : `<div style="padding:10px;border-radius:8px;background:rgba(16,185,129,0.15);border:1px solid #10b981;color:#34d399;font-size:0.83rem;">✅ جميع الفروع المختارة في النطاق الأخضر الآمن — لا توجد إنذارات حرجة.</div>`;

        const riskBar = (lbl, val) => {
            const col = val >= 65 ? '#fb7185' : (val >= 35 ? '#fbbf24' : '#34d399');
            return `<div style="margin-bottom:8px;">
                <div style="display:flex;justify-content:space-between;font-size:0.8rem;margin-bottom:3px;"><span>${lbl}</span><strong style="color:${col};">${val}%</strong></div>
                <div style="height:7px;border-radius:4px;background:rgba(148,163,184,0.2);overflow:hidden;"><div style="width:${Math.min(100, val)}%;height:100%;background:${col};"></div></div>
            </div>`;
        };

        const branchesList = d.branches || [];
        const matrix12Html = vis.matrix12 === false ? '' : `
            <div class="bm-box" style="border-color:#fde047;margin-top:14px;">
                <div style="font-weight:900;font-size:0.98rem;color:#fde047;margin-bottom:10px;">📊 التحليل البياني البصري الشامل للمقارنة بين الفروع في كافة الـ 12 مجالاً مالياً ومخزنياً</div>
                <div class="bm-grid" style="grid-template-columns:repeat(auto-fit,minmax(310px,1fr));">
                    ${METRIC_DEFS.map(md => {
                        const totM = Math.max(1, branchesList.reduce((s, b) => s + Math.abs(Number(b[md.k]) || 0), 0));
                        const brBars = branchesList.length ? branchesList.map(b => {
                            const val = Number(b[md.k]) || 0;
                            const pct = Math.min(100, Math.round((Math.abs(val) / totM) * 100));
                            return `<div style="margin-bottom:5px;">
                                <div style="display:flex;justify-content:space-between;font-size:0.76rem;"><span>${b.is_hq ? '👑 ' : '🏢 '}${esc(b.name)}</span><strong style="color:${md.col};">${fmtM(val)} (${pct}%)</strong></div>
                                <div style="height:6px;border-radius:4px;background:rgba(148,163,184,0.18);overflow:hidden;"><div style="width:${pct}%;height:100%;background:${md.col};"></div></div>
                            </div>`;
                        }).join('') : '<div style="font-size:0.76rem;opacity:0.7;">لا توجد فروع مفعّلة للمقارنة.</div>';
                        return `<div style="padding:9px 11px;border-radius:10px;background:rgba(15,23,42,0.55);border:1px solid ${md.col};">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;border-bottom:1px dashed rgba(148,163,184,0.2);padding-bottom:4px;">
                                <strong style="font-size:0.84rem;color:${md.col};">${md.lbl}</strong>
                                <span style="font-size:0.82rem;font-weight:900;">${fmtM(c[md.k] || 0)}</span>
                            </div>
                            ${brBars}
                        </div>`;
                    }).join('')}
                </div>
            </div>`;

        const metricPills = [{ k: 'all', lbl: 'كل المؤشرات' }].concat(METRIC_DEFS).map(m =>
            `<button type="button" onclick="window.setBranchChartMetric('${m.k}')" style="padding:3px 8px;border-radius:7px;border:1px solid ${_chartMetric === m.k ? '#fde047' : 'rgba(148,163,184,0.3)'};background:${_chartMetric === m.k ? '#0284c7' : 'rgba(15,23,42,0.7)'};color:#fff;font-family:inherit;font-size:0.73rem;font-weight:900;cursor:pointer;">${m.lbl}</button>`
        ).join('');

        suiteMount.innerHTML = `
            ${matrix12Html}
            <div style="display:${vis.summary !== false ? 'block' : 'none'};">
            <!-- A. Dual Executive Summary Cards: Net Profit + Cash/Bank Liquidity & Combined Sales/Purchases -->
            <div class="bm-grid" style="grid-template-columns:repeat(auto-fit,minmax(340px,1fr));margin-top:16px;">
                <div class="bm-box" style="border-color:#10b981;">
                    <div style="font-weight:900;font-size:0.96rem;color:#34d399;margin-bottom:8px;">💎 بطاقة صافي الأرباح والسيولة النقدية والبنكية الموحدة</div>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;text-align:center;">
                        <div style="padding:8px;border-radius:8px;background:rgba(16,185,129,0.12);"><div style="font-size:0.75rem;opacity:0.85;">صافي الأرباح</div><div style="font-size:1.05rem;font-weight:900;color:#fde047;">${fmtM(c.net_profit)}</div></div>
                        <div style="padding:8px;border-radius:8px;background:rgba(52,211,153,0.12);"><div style="font-size:0.75rem;opacity:0.85;">النقدية بالخزن</div><div style="font-size:1.05rem;font-weight:900;color:#34d399;">${fmtM(c.safes_cash)}</div></div>
                        <div style="padding:8px;border-radius:8px;background:rgba(56,189,248,0.12);"><div style="font-size:0.75rem;opacity:0.85;">السيولة البنكية</div><div style="font-size:1.05rem;font-weight:900;color:#38bdf8;">${fmtM(c.banks_cash)}</div></div>
                    </div>
                </div>
                <div class="bm-box" style="border-color:#38bdf8;">
                    <div style="font-weight:900;font-size:0.96rem;color:#38bdf8;margin-bottom:8px;">⚖️ بطاقة مجموع المبيعات والمشتريات وصافي التدفق النقدي</div>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;text-align:center;">
                        <div style="padding:8px;border-radius:8px;background:rgba(56,189,248,0.12);"><div style="font-size:0.75rem;opacity:0.85;">مجموع المبيعات</div><div style="font-size:1.05rem;font-weight:900;color:#38bdf8;">${fmtM(c.sales)}</div></div>
                        <div style="padding:8px;border-radius:8px;background:rgba(129,140,248,0.12);"><div style="font-size:0.75rem;opacity:0.85;">مجموع المشتريات</div><div style="font-size:1.05rem;font-weight:900;color:#a5b4fc;">${fmtM(c.purchases)}</div></div>
                        <div style="padding:8px;border-radius:8px;background:rgba(251,191,36,0.12);"><div style="font-size:0.75rem;opacity:0.85;">مؤشر صافي التدفق</div><div style="font-size:1.05rem;font-weight:900;color:${(ar.net_cashflow || 0) >= 0 ? '#34d399' : '#fb7185'};">${fmtM(ar.net_cashflow || 0)}</div></div>
                    </div>
                </div>
            </div>
            </div>

            <!-- B. Multi-Mode Visual Chart Studio + Sovereign Risk Radar -->
            <div class="bm-grid" style="display:${vis.charts !== false ? 'grid' : 'none'};grid-template-columns:repeat(auto-fit,minmax(380px,1fr));margin-top:12px;">
                <div class="bm-box" style="border-color:#fbbf24;">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;margin-bottom:6px;">
                        <strong style="font-size:0.95rem;color:#fde047;">📊 استوديو التحليل البياني الدقيق للفروع (4 أنماط)</strong>
                        <div style="display:flex;gap:4px;flex-wrap:wrap;">
                            <button type="button" id="bm-ch-btn-bars" class="bm-btn" style="height:28px;padding:0 9px;font-size:0.75rem;" onclick="window.setBranchChartMode('bars')">📊 أعمدة</button>
                            <button type="button" id="bm-ch-btn-line" class="bm-btn" style="height:28px;padding:0 9px;font-size:0.75rem;" onclick="window.setBranchChartMode('line')">📈 منحنى التدفق</button>
                            <button type="button" id="bm-ch-btn-donut" class="bm-btn" style="height:28px;padding:0 9px;font-size:0.75rem;" onclick="window.setBranchChartMode('donut')">🍩 دائري نسبي</button>
                            <button type="button" id="bm-ch-btn-radar" class="bm-btn" style="height:28px;padding:0 9px;font-size:0.75rem;" onclick="window.setBranchChartMode('radar')">🕸️ راداري</button>
                        </div>
                    </div>
                    <div style="display:flex;gap:4px;flex-wrap:wrap;margin-bottom:8px;">${metricPills}</div>
                    <div id="bm-multi-chart-svg-mount"></div>
                </div>

                <div class="bm-box" style="border-color:#fb7185;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                        <strong style="font-size:0.95rem;color:#fda4af;">🛡️ رادار المخاطر السيادي عبر الفروع (Risk Radar)</strong>
                        <span style="padding:3px 10px;border-radius:8px;background:rgba(16,185,129,0.2);border:1px solid #10b981;color:#34d399;font-size:0.8rem;">درجة الأمان: ${rk.safety_score_pct || 92}%</span>
                    </div>
                    ${riskBar('مخاطر انكشاف ديون السوق (AR Exposure)', rk.ar_exposure_risk || 0)}
                    ${riskBar('مخاطر تغطية مستحقات الموردين (AP Coverage)', rk.ap_coverage_risk || 0)}
                    ${riskBar('مؤشر استنزاف المصروفات التشغيلية', rk.expense_burn_risk || 0)}
                    ${riskBar('مخاطر عجز التدفق النقدي (Cashflow Deficit)', rk.cashflow_deficit_risk || 0)}
                </div>
            </div>

            <!-- C. Top Selling Items & Most Profitable Items Across Branches -->
            <div class="bm-grid" style="display:${vis.items !== false ? 'grid' : 'none'};grid-template-columns:repeat(auto-fit,minmax(360px,1fr));margin-top:12px;">
                <div class="bm-box" style="border-color:#38bdf8;">
                    <div style="font-weight:900;font-size:0.95rem;color:#38bdf8;margin-bottom:6px;">🔥 الأصناف الأكثر مبيعاً عبر الفروع المختارة</div>
                    ${renderItemRows(an.top_items_sold, 'revenue', '#38bdf8')}
                </div>
                <div class="bm-box" style="border-color:#34d399;">
                    <div style="font-weight:900;font-size:0.95rem;color:#34d399;margin-bottom:6px;">💎 الأصناف الأكثر ربحاً عبر الفروع المختارة</div>
                    ${renderItemRows(an.top_items_profit, 'profit', '#34d399')}
                </div>
            </div>

            <!-- D. Customer Periodicity/Buying Radar + Debt & Credit Ceilings Register -->
            <div class="bm-grid" style="display:${vis.customers !== false ? 'grid' : 'none'};grid-template-columns:repeat(auto-fit,minmax(360px,1fr));margin-top:12px;">
                <div class="bm-box" style="border-color:#a78bfa;">
                    <div style="font-weight:900;font-size:0.95rem;color:#c084fc;margin-bottom:6px;">🎯 رادار الدوريات وشراء العملاء عبر الفروع</div>
                    ${custRows}
                </div>
                <div class="bm-box" style="border-color:#f59e0b;">
                    <div style="font-weight:900;font-size:0.95rem;color:#fbbf24;margin-bottom:6px;">📒 سجل الديون والسقوفات الائتمانية والأرباح</div>
                    ${debtRows}
                </div>
            </div>

            <!-- E. Synchronized Command Cockpit + Live Accounting Radar + AI 30-Day Forecast & Vital Alerts -->
            <div class="bm-grid" style="display:${vis.cockpit !== false ? 'grid' : 'none'};grid-template-columns:repeat(auto-fit,minmax(360px,1fr));margin-top:12px;">
                <div class="bm-box" style="border-color:#22d3ee;">
                    <div style="font-weight:900;font-size:0.95rem;color:#22d3ee;margin-bottom:8px;">🧭 غرفة القيادة المتزامنة والرادار المحاسبي الحي ومؤشر التدفق</div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:0.83rem;">
                        <div style="padding:8px;border-radius:8px;background:rgba(15,23,42,0.55);">رأس المال العامل الصافي:<br><strong style="color:#34d399;font-size:0.98rem;">${fmtM(ar.working_capital || 0)}</strong></div>
                        <div style="padding:8px;border-radius:8px;background:rgba(15,23,42,0.55);">تغطية السيولة للموردين:<br><strong style="color:#38bdf8;font-size:0.98rem;">${ar.liquidity_ap_coverage_pct || 100}%</strong></div>
                        <div style="padding:8px;border-radius:8px;background:rgba(15,23,42,0.55);">معدل كفاءة التحصيل:<br><strong style="color:#fde047;font-size:0.98rem;">${ar.collection_rate_pct || 100}%</strong></div>
                        <div style="padding:8px;border-radius:8px;background:rgba(15,23,42,0.55);">هامش الربح الصافي:<br><strong style="color:#c084fc;font-size:0.98rem;">${ar.profit_margin_pct || 0}%</strong></div>
                    </div>
                </div>
                <div class="bm-box" style="border-color:#c084fc;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                        <strong style="font-size:0.95rem;color:#e879f9;">🤖 التنبؤ الذكي AI (30 يوماً) والتنبيهات الحيوية للفروع</strong>
                        <span style="font-size:0.76rem;color:#34d399;">ثقة التنبؤ: ${fc.confidence_pct || 94}%</span>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:6px;margin-bottom:10px;text-align:center;font-size:0.78rem;">
                        <div style="padding:6px;border-radius:8px;background:rgba(168,85,247,0.14);">مبيعات متوقعة<br><strong style="color:#38bdf8;">${fmtM(fc.projected_sales || 0)}</strong></div>
                        <div style="padding:6px;border-radius:8px;background:rgba(168,85,247,0.14);">أرباح متوقعة<br><strong style="color:#fde047;">${fmtM(fc.projected_profit || 0)}</strong></div>
                        <div style="padding:6px;border-radius:8px;background:rgba(168,85,247,0.14);">سيولة متوقعة<br><strong style="color:#34d399;">${fmtM(fc.projected_liquidity || 0)}</strong></div>
                    </div>
                    ${alertRows}
                </div>
            </div>
        `;
        renderVisualChartBox(d);
    };
})(window);
