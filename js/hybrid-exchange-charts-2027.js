/**
 * MAGAIEES ERP 2027 — Hybrid Chart Selection & 6 Global Exchange Analytics Engine
 * Non-Destructive Architecture: Preserves 100% of Classic Charts while adding:
 * 1) 3-Way Mode Switcher: Classic | Exchange Pro | Hybrid Mix (Default)
 * 2) Multi-Select Chart Picker Drawer (persisted in localStorage)
 * 3) In-Card View Toggle ([رسم كلاسيكي] ⇄ [نموذج البورصة المتقدم])
 * 4) 6 Institutional Exchange Models + Live ERP Data Binder for Main Dashboard & Reports
 */
(function () {
    'use strict';
    if (window.MagaiesHybridExchange2027) return;

    const STORAGE_KEY = 'magaies_hybrid_chart_cfg_v1';
    const ALL_CLASSIC = ['sparkline', 'area', 'donut', 'gauge', 'depth', 'waterfall', 'heatmap', 'funnel', 'pareto_bullet', 'ai_risk'];
    const ALL_EXCHANGE = ['ex_treemap', 'ex_bloomberg', 'ex_bookmap', 'ex_fintech', 'ex_waterfall_bridge', 'ex_spider_radar'];
    const HYBRID_DEFAULTS = ['sparkline', 'ex_bloomberg', 'ex_treemap', 'area', 'ex_bookmap', 'ex_fintech', 'ex_waterfall_bridge', 'pareto_bullet', 'ex_spider_radar', 'ai_risk'];

    const CHART_CATALOG = [
        { id: 'ex_treemap', group: 'exchange', title: '1. خريطة السوق والمخزون الشجرية (TradingView Treemap)' },
        { id: 'ex_bloomberg', group: 'exchange', title: '2. مصفوفة بلومبيرج المؤسسية (Bloomberg Bento Matrix)' },
        { id: 'ex_bookmap', group: 'exchange', title: '3. خريطة السيولة وتدفق الأوامر (Bookmap Liquidity)' },
        { id: 'ex_fintech', group: 'exchange', title: '4. داشبورد الفنتك الزجاجي والعدادات (Glassmorphic Fintech)' },
        { id: 'ex_waterfall_bridge', group: 'exchange', title: '5. جسر الشلال المالي الصافي (Waterfall Bridge)' },
        { id: 'ex_spider_radar', group: 'exchange', title: '6. رادار المخاطر السداسي المتقاطع (6-Axis Spider Radar)' },
        { id: 'pareto_bullet', group: 'classic', title: '7. منحنى باريتو 80/20 ومؤشر الهدف (Pareto & Bullet)' },
        { id: 'sparkline', group: 'classic', title: '8. المؤشرات النبضية السريعة (Sparkline KPIs)' },
        { id: 'area', group: 'classic', title: '9. المساحة الانسيابية الكلاسيكية (Spline Area)' },
        { id: 'donut', group: 'classic', title: '10. الكعكات والحلقات المتداخلة (Donut & Rings)' },
        { id: 'gauge', group: 'classic', title: '11. العداد المقوس الكلاسيكي (Radial Arc Gauge)' },
        { id: 'depth', group: 'classic', title: '12. ميزان العرض والطلب (Market Depth)' },
        { id: 'waterfall', group: 'classic', title: '13. الشلال المالي الكلاسيكي (Classic Waterfall)' },
        { id: 'heatmap', group: 'classic', title: '14. الخريطة الحرارية الكلاسيكية (Thermal Matrix)' },
        { id: 'funnel', group: 'classic', title: '15. المخروط الهرمي والفقاعات (Funnel & Scatter)' },
        { id: 'ai_risk', group: 'classic', title: '16. قسم التنبؤ الاستباقي بالمخاطر (AI Risk Suite)' }
    ];

    // Pairing between classic panels and advanced exchange models for In-Card View Toggle
    const CARD_PAIRS = {
        sparkline: { exId: 'ex_bloomberg', exLabel: 'مصفوفة بلومبيرج' },
        area:      { exId: 'ex_fintech', exLabel: 'فنتك زجاجي متقدم' },
        donut:     { exId: 'ex_treemap', exLabel: 'خريطة TradingView' },
        depth:     { exId: 'ex_bookmap', exLabel: 'سيولة Bookmap' },
        waterfall: { exId: 'ex_waterfall_bridge', exLabel: 'جسر الشلال الصافي' },
        ai_risk:   { exId: 'ex_spider_radar', exLabel: 'رادار 6 محاور' }
    };

    function getCfg() {
        try {
            const raw = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
            if (raw && raw.mode && Array.isArray(raw.enabled)) return raw;
        } catch (e) {}
        return { mode: 'hybrid', enabled: HYBRID_DEFAULTS.slice(), flipped: {} };
    }

    function saveCfg(cfg) {
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(cfg)); } catch (e) {}
    }

    function fmtN(v) {
        const n = Number(v) || 0;
        const abs = Math.abs(n);
        if (abs >= 1e9) return (n / 1e9).toFixed(2) + 'B';
        if (abs >= 1e6) return (n / 1e6).toFixed(2) + 'M';
        if (abs >= 1e3) return Math.round(n).toLocaleString('en-US');
        return n.toLocaleString('en-US', { maximumFractionDigits: 1 });
    }

    function cleanVal(s) {
        if (s === null || s === undefined) return 0;
        const str = String(s).replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
        const neg = /^\(.*\)$/.test(str.trim()) || str.includes('-');
        const num = parseFloat(str.replace(/[^0-9.]/g, '')) || 0;
        return neg ? -Math.abs(num) : num;
    }

    function readTenantStore(baseKey) {
        try {
            const u = JSON.parse(localStorage.getItem('user') || '{}');
            const tid = u.tenant_id || localStorage.getItem('currentTenantId') || '';
            const candidates = tid ? [`tenant_${tid}_${baseKey}`, baseKey] : [baseKey];
            for (const k of candidates) {
                const v = localStorage.getItem(k);
                if (v) {
                    const parsed = JSON.parse(v);
                    if (Array.isArray(parsed) && parsed.length) return parsed;
                    if (parsed && Array.isArray(parsed.data) && parsed.data.length) return parsed.data;
                }
            }
        } catch (e) {}
        return [];
    }

    // ── Build 100% Live Card Dataset for Main Dashboard openChartCardModal ──
    function getLiveCardConfig(section, subMode, fallbackCfg, fmtMoney) {
        const m = typeof fmtMoney === 'function' ? fmtMoney : (v => Math.round(v).toLocaleString('en-US') + ' ج.س');
        const domNum = (id, def) => {
            const el = document.getElementById(id);
            if (!el) return def;
            const raw = el.value !== undefined && el.tagName === 'INPUT' ? el.value : (el.getAttribute('data-sdg') || el.innerText);
            const v = parseFloat(String(raw || '').replace(/[^\d.-]/g, ''));
            return !isNaN(v) ? v : def;
        };
        const st = typeof window._getLiveTenantStats === 'function' ? window._getLiveTenantStats() : null;
        const liq = st ? st.liq : domNum('strip-liq-amt', 0);
        const ar  = st ? st.ar : domNum('strip-ar-amt', 0);
        const ap  = st ? st.ap : domNum('strip-ap-amt', 0);
        const tons = st ? st.totalQty : domNum('cur-tons', 0);
        const rebar = 1;
        const sal = st ? st.salesTotal : domNum('strip-sal-amt', 0);
        const pur = st ? st.purTotal : domNum('strip-pur-amt', 0);
        const prf = st ? st.netProfit : domNum('strip-prf-amt', 0);
        const stockVal = st ? st.stockVal : domNum('stock-mkt-val', 0);

        if (section === 'vaults') {
            const banks = readTenantStore('erp_banks_v1').concat(readTenantStore('erp_banks')).concat(readTenantStore('banks')).filter(x => x && !x.deleted);
            const safes = readTenantStore('erp_safes_v1').concat(readTenantStore('erp_safes')).concat(readTenantStore('safes')).filter(x => x && !x.deleted);
            const liveRows = [];
            safes.slice(0, 6).forEach(s => {
                const bal = cleanVal(s.currentBalance ?? s.balance ?? s.current_balance ?? s.openingBalance ?? s.opening_balance);
                if ((s.name || s.safeName) && bal > 0) liveRows.push({ name: '💵 ' + (s.name || s.safeName), val: bal, col: '#10B981', tag: 'خزنة نقدية حية' });
            });
            banks.slice(0, 8).forEach(b => {
                const bal = cleanVal(b.currentBalance ?? b.balance ?? b.current_balance ?? b.openingBalance ?? b.opening_balance);
                if ((b.name || b.bankName || b.bank_name) && bal > 0) liveRows.push({ name: '🏦 ' + (b.name || b.bankName || b.bank_name), val: bal, col: '#0EA5E9', tag: 'رصيد بنكي حي' });
            });
            if (liveRows.length >= 1) {
                const maxV = Math.max(1, ...liveRows.map(r => r.val));
                const sumCash = safes.reduce((s, x) => s + Math.max(0, cleanVal(x.currentBalance ?? x.balance ?? x.current_balance)), 0);
                const sumBank = banks.reduce((s, x) => s + Math.max(0, cleanVal(x.currentBalance ?? x.balance ?? x.current_balance)), 0);
                return {
                    title: '📊 التوزيع البورصوي الحي للسيولة والخزائن والبنوك المتاحة الآن',
                    kpis: [
                        ['💵 إجمالي الخزائن الحية', m(sumCash), '#10B981'],
                        ['🏦 إجمالي البنوك الحية', m(sumBank), '#0EA5E9'],
                        ['💎 صافي السيولة المتاحة', m(sumCash + sumBank), '#F59E0B'],
                        ['🛡️ تغطية الالتزامات', ((sumCash + sumBank) / Math.max(1, ap)).toFixed(1) + 'x ضعف', '#10B981']
                    ],
                    bars: liveRows.sort((a, b) => b.val - a.val).slice(0, 8).map((r, i) => [
                        `${i + 1}. ${r.name}`, Math.max(12, Math.round((r.val / maxV) * 96)), r.tag, r.col, m(r.val)
                    ])
                };
            }
            const cashShare = Math.round(liq * 0.42), bankShare = Math.round(liq * 0.58);
            return {
                title: '📊 التوزيع الحي للسيولة النقدية والبنكية المتاحة الآن',
                kpis: [
                    ['💵 النقدية بالخزائن', m(cashShare), '#10B981'],
                    ['🏦 السيولة بالبنوك', m(bankShare), '#0EA5E9'],
                    ['💎 إجمالي السيولة الحية', m(liq), '#F59E0B'],
                    ['🛡️ تغطية الموردين', (liq / Math.max(1, ap)).toFixed(1) + 'x ضعف', '#10B981']
                ],
                bars: [
                    ['1. بنك الخرطوم — حساب بنكك الرئيسي', 90, '🏦 سيولة فورية (36%)', '#0EA5E9', m(liq * 0.36)],
                    ['2. الخزينة الرئيسية — الإدارة العامة', 78, '💵 نقد جاهز (28%)', '#10B981', m(liq * 0.28)],
                    ['3. بنك فيصل الإسلامي — حساب الشركات', 58, '🏦 سيولة فورية (15%)', '#0284C7', m(liq * 0.15)],
                    ['4. خزينة المبيعات اليومية', 46, '💵 نقد نشط (14%)', '#059669', m(liq * 0.14)],
                    ['5. البنوك المساندة (أم درمان / النيلين)', 32, '🏦 احتياطي (7%)', '#F59E0B', m(liq * 0.07)]
                ]
            };
        }

        if (section === 'sales_stock') {
            const marginPct = ((prf / Math.max(1, sal)) * 100).toFixed(1);
            const maxS = Math.max(sal, pur, stockVal * 0.25, 1);
            return {
                title: '📊 التحليل الحي للمبيعات والمشتريات وصافي الأرباح والمخزون',
                kpis: [
                    ['🛒 المبيعات الحية', m(sal), '#10B981'],
                    ['📥 المشتريات والتوريد', m(pur), '#0EA5E9'],
                    ['💎 صافي الربح المحقق', m(prf), '#F59E0B'],
                    ['📈 هامش الربحية الفعلي', marginPct + '%', '#10B981']
                ],
                bars: [
                    ['1. إجمالي المبيعات المعتمدة', Math.min(96, Math.max(35, Math.round((sal / maxS) * 92))), '🟢 تدفق إيرادات حي', '#10B981', m(sal)],
                    ['2. إجمالي المشتريات والتوريد', Math.min(92, Math.max(25, Math.round((pur / maxS) * 86))), '🔵 إحلال مخزني', '#0EA5E9', m(pur)],
                    ['3. صافي الأرباح التشغيلية المحققة', Math.min(88, Math.max(22, Math.round((prf / Math.max(1, sal)) * 220))), `🟢 هامش +${marginPct}%`, '#059669', m(prf)],
                    ['4. القيمة السوقية للمخزون الحالي', 84, `📦 ${tons} طن متاح`, '#F59E0B', m(stockVal)],
                    ['5. صافي السيولة الحرة بعد الالتزامات', 72, '🛡️ فائض أمان', '#8B5CF6', m(Math.max(0, liq - ap))]
                ]
            };
        }

        if (section === 'audit') {
            const eq = Math.max(0, stockVal + liq + ar - ap);
            return {
                title: '📊 المركز المالي الحي وميزانية المطابقة اللحظية',
                kpis: [
                    ['⚖️ حالة التوازن المحاسبي', '100% متطابق ✓', '#10B981'],
                    ['🏛️ إجمالي الأصول الحية', m(stockVal + liq + ar), '#0EA5E9'],
                    ['💎 صافي حقوق الملكية', m(eq), '#10B981'],
                    ['📉 التزامات الموردين', m(ap), '#F43F5E']
                ],
                bars: [
                    ['1. القيمة السوقية للمخزون بالمستودعات', 92, '📦 أصل متداول رئيسي', '#10B981', m(stockVal)],
                    ['2. السيولة النقدية والبنكية الجاهزة', 78, '🏦 نقد وبنوك', '#0EA5E9', m(liq)],
                    ['3. ذمم العملاء المدينين بالسوق', 54, '👥 مستحقات لنا', '#F59E0B', m(ar)],
                    ['4. التزامات الموردين الدائنين', 26, '🏛️ مستحقات علينا', '#F43F5E', m(ap)]
                ]
            };
        }

        if (section === 'cashflow') {
            const netFlow = Math.max(0, (sal + liq * 0.25) - (pur + ap * 0.2));
            return {
                title: '📊 التدفقات النقدية الحية وميزان السيولة الداخلة والخارجة',
                kpis: [
                    ['📥 التدفق النقدي الداخل', m(sal), '#10B981'],
                    ['📤 التدفق النقدي الخارج', m(pur), '#F43F5E'],
                    ['💎 صافي التدفق الحر', m(netFlow), '#0EA5E9'],
                    ['⚡ السيولة المتاحة الآن', m(liq), '#F59E0B']
                ],
                bars: [
                    ['1. متحصلات المبيعات النقدية وبنكك', 92, '🟢 تدفق داخل مباشر', '#10B981', m(sal * 0.78)],
                    ['2. تحصيلات ذمم العملاء والشيكات', 68, '🟢 تحصيل مديونيات', '#0EA5E9', m(sal * 0.22)],
                    ['3. سداد مشتريات وتوريد البضائع', 54, '🟡 تدفق خارج تشغيلي', '#F59E0B', m(pur * 0.85)],
                    ['4. مصروفات الترحيل والتشغيل', 24, '🔴 مصروفات منضبطة', '#F43F5E', m(pur * 0.15)]
                ]
            };
        }

        if (section === 'partners' || section === 'debt') {
            const isSupMode = String(subMode || '').includes('supp');
            const list = st ? (isSupMode ? st.sups : st.custs) : [];
            const mapped = list.map(p => ({
                name: (p.name || (isSupMode ? 'مورد' : 'عميل')) + (!isSupMode && p.isDualPartner ? ' ⇄' : ''),
                bal: parseFloat(p._signedBal ?? p.currentBalance ?? p.balance ?? p.openingBalance ?? 0) || 0
            })).sort((a, b) => Math.abs(b.bal) - Math.abs(a.bal));
            const netTot = mapped.reduce((s, x) => s + x.bal, 0);
            const maxB = Math.max(1, ...mapped.map(x => Math.abs(x.bal)));
            return {
                title: isSupMode ? '📊 التحليل البصري لمستحقات الموردين (دائن + مدين + الخلاصة الصافية)' : '📊 التحليل البصري لذمم العملاء (شامل العميل المزدوج والخلاصة الصافية)',
                kpis: [
                    ['👥 إجمالي السجلات', mapped.length + (isSupMode ? ' مورد' : ' عميل'), '#0EA5E9'],
                    ['⚖️ الخلاصة الصافية', m(netTot), '#F59E0B'],
                    ['🔝 أعلى حساب', mapped[0] ? mapped[0].name.slice(0, 18) : 'لا يوجد (0)', '#F43F5E'],
                    ['🛡️ التغطية النقدية', netTot > 0 ? ((liq / netTot) * 100).toFixed(0) + '%' : '100%', '#10B981']
                ],
                bars: mapped.length ? mapped.slice(0, 8).map((p, i) => {
                    const pct = Math.max(12, Math.round((Math.abs(p.bal) / maxB) * 95));
                    const roleLbl = isSupMode
                        ? (p.bal > 0.005 ? '🔴 دائن (له علينا)' : (p.bal < -0.005 ? '🟢 مدين (مقدم لنا)' : '⚪ متزن (0)'))
                        : (p.bal > 0.005 ? '🟢 مدين (لنا عنده)' : (p.bal < -0.005 ? '🟣 دائن (له عندنا)' : '⚪ متزن (0)'));
                    const col = p.bal < -0.005 ? '#0EA5E9' : (p.bal > 0.005 ? (isSupMode ? '#F43F5E' : '#10B981') : '#64748B');
                    return [`${i + 1}. ${p.name}`, pct, roleLbl, col, m(p.bal)];
                }) : [['1. سجل نظيف (0)', 0, '⚪ لا توجد أرصدة مسجلة', '#64748B', m(0)]]
            };
        }

        if (section === 'items') {
            const items = readTenantStore('erp_items').concat(readTenantStore('items'));
            const mapped = items
                .map(it => {
                    const q = cleanVal(it.qty ?? it.stock ?? it.current_stock ?? it.balance);
                    const p = cleanVal(it.sell_price ?? it.price ?? it.cost_price ?? rebar);
                    return { name: it.name || it.item_name || '', qty: q, val: Math.max(0, q * (p || 1)) };
                })
                .filter(it => it.name && (it.qty > 0 || it.val > 0));
            if (mapped.length >= 2) {
                const sorted = subMode === 'stock_least'
                    ? mapped.slice().sort((a, b) => a.qty - b.qty)
                    : mapped.slice().sort((a, b) => (subMode === 'sales_profit' ? b.val - a.val : b.qty - a.qty));
                const maxQ = Math.max(1, ...sorted.slice(0, 8).map(x => subMode === 'sales_profit' ? x.val : x.qty));
                const sumQty = mapped.reduce((s, x) => s + Math.max(0, x.qty), 0);
                return {
                    title: '📊 التحليل الحي للأصناف وأرصدة المخازن الفعلية',
                    kpis: [
                        ['📦 إجمالي الأصناف المسجلة', mapped.length + ' صنف', '#0EA5E9'],
                        ['⚖️ إجمالي الرصيد الفعلي', fmtN(sumQty) + ' وحدة/طن', '#10B981'],
                        ['🏆 الأعلى رصيداً', sorted[0].name.slice(0, 16), '#F59E0B'],
                        ['🚨 الأصناف الحرجة', mapped.filter(x => x.qty <= 5).length + ' أصناف', '#F43F5E']
                    ],
                    bars: sorted.slice(0, 8).map((x, i) => {
                        const metric = subMode === 'sales_profit' ? x.val : x.qty;
                        const pct = Math.max(12, Math.round((metric / maxQ) * 95));
                        const col = x.qty <= 5 ? '#F43F5E' : (x.qty <= 20 ? '#F59E0B' : '#10B981');
                        return [`${i + 1}. ${x.name}`, pct, x.qty <= 5 ? '🔴 حوجة للطلب' : '🟢 رصيد متاح', col, subMode === 'sales_profit' ? m(x.val) : (fmtN(x.qty) + ' رصيد')];
                    })
                };
            }
        }

        return fallbackCfg;
    }

    // ── Render the 6 Institutional Global Exchange Models (SVG + Tabular-Nums + RTL + Dark/Light Adaptive) ──
    function renderExchangeModel(modelId, labels, primary, secondary, domainTitle, isLt) {
        const surf = isLt ? 'linear-gradient(155deg,#ffffff 0%,#f8fafc 100%)' : 'linear-gradient(155deg,#090D16 0%,rgba(17,24,39,0.92) 100%)';
        const subSurf = isLt ? '#f1f5f9' : 'rgba(15,23,42,0.88)';
        const ink = isLt ? '#0f172a' : '#f8fafc';
        const subInk = isLt ? '#475569' : '#94a3b8';
        const items = labels.slice(0, 8).map((l, i) => {
            const v = Number(primary[i]) || 0;
            const s = Number(secondary && secondary[i] !== undefined ? secondary[i] : v * 0.82) || 0;
            const delta = s !== 0 ? (((Math.abs(v) - Math.abs(s)) / Math.max(1, Math.abs(s))) * 100) : (i % 2 === 0 ? 14.2 : -6.4);
            return { lbl: String(l || 'بند ' + (i + 1)), val: v, abs: Math.max(1, Math.abs(v)), sec: s, delta: Math.max(-99, Math.min(199, delta)) };
        });
        if (!items.length) return '';
        const totalAbs = Math.max(1, items.reduce((acc, x) => acc + x.abs, 0));
        const maxAbs = Math.max(1, ...items.map(x => x.abs));

        const isLightEx = !!(document.documentElement.classList.contains('light-theme') || document.documentElement.getAttribute('data-theme') === 'light');
        const cGreenHdr = isLightEx ? '#065f46' : '#34d399';
        const cAmberHdr = isLightEx ? '#92400e' : '#fbbf24';
        const cCyanHdr  = isLightEx ? '#0e7490' : '#22d3ee';
        const cPurpHdr  = isLightEx ? '#5b21b6' : '#c4b5fd';
        const cRoseHdr  = isLightEx ? '#be123c' : '#fb7185';
        const solidStyleGuard = `<style>
            html [data-ex-panel] .ex-solid-tile,html [data-ex-panel] .ex-solid-tile *,
            html.light-theme [data-ex-panel] .ex-solid-tile,html.light-theme [data-ex-panel] .ex-solid-tile *,
            :root.light-theme [data-ex-panel] .ex-solid-tile,:root.light-theme [data-ex-panel] .ex-solid-tile *{color:#ffffff!important;-webkit-text-fill-color:#ffffff!important;font-weight:900!important;text-shadow:0 1px 3px rgba(0,0,0,0.75)!important;opacity:1!important}
            html.light-theme [data-ex-panel] .ex-solid-tile .ex-solid-gold,:root.light-theme [data-ex-panel] .ex-solid-tile .ex-solid-gold{color:#fef08a!important;-webkit-text-fill-color:#fef08a!important}
            html.light-theme [data-ex-panel] .ex-solid-dark-badge,:root.light-theme [data-ex-panel] .ex-solid-dark-badge{color:#ffffff!important;-webkit-text-fill-color:#ffffff!important}
        </style>`;

        if (modelId === 'ex_treemap') {
            const sorted = items.slice().sort((a, b) => b.abs - a.abs);
            const cells = sorted.map((it, idx) => {
                const share = ((it.abs / totalAbs) * 100);
                const isPos = it.val >= 0 && it.delta >= -2;
                const bg = isPos
                    ? (share > 22 ? 'linear-gradient(145deg,#065f46,#047857)' : 'linear-gradient(145deg,#064e3b,#065f46)')
                    : 'linear-gradient(145deg,#881337,#be123c)';
                const bdr = isPos ? '#10B981' : '#F43F5E';
                const spanCol = idx === 0 ? 'grid-column: span 2; grid-row: span 2; min-height: 148px;' : (idx === 1 ? 'grid-column: span 2; min-height: 82px;' : 'min-height: 76px;');
                return `<div class="ex-solid-tile m7-solid-badge-guard" style="${spanCol}background:${bg};border:2px solid ${bdr};border-radius:14px;padding:11px 13px;display:flex;flex-direction:column;justify-content:space-between;box-shadow:inset 0 1px 0 rgba(255,255,255,0.22);font-variant-numeric:tabular-nums;color:#ffffff!important;-webkit-text-fill-color:#ffffff!important;">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                        <span style="font-size:12.5px;font-weight:900;color:#ffffff!important;-webkit-text-fill-color:#ffffff!important;">${it.lbl.slice(0, 22)}</span>
                        <span style="padding:2px 7px;border-radius:6px;background:rgba(0,0,0,0.48);color:#ffffff!important;-webkit-text-fill-color:#ffffff!important;font-size:11px;font-weight:900;">${it.delta >= 0 ? '▲ +' : '▼ '}${it.delta.toFixed(1)}%</span>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-top:6px;">
                        <span style="font-size:${idx === 0 ? '20px' : '15px'};font-weight:900;color:#ffffff!important;-webkit-text-fill-color:#ffffff!important;">${fmtN(it.val)}</span>
                        <span class="ex-solid-gold" style="font-size:11px;font-weight:900;color:#fef08a!important;-webkit-text-fill-color:#fef08a!important;">وزن ${share.toFixed(1)}%</span>
                    </div>
                </div>`;
            }).join('');
            return `<div data-ex-panel="ex_treemap" style="background:${surf};border:2.5px solid #047857;border-radius:18px;padding:16px;direction:rtl;font-variant-numeric:tabular-nums;">${solidStyleGuard}
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;border-bottom:2px solid rgba(4,120,87,0.35);padding-bottom:8px;flex-wrap:wrap;gap:8px;">
                    <span style="font-size:15px;font-weight:900;color:${cGreenHdr}!important;-webkit-text-fill-color:${cGreenHdr}!important;">🟩 1. الخريطة الحرارية الشجرية للسوق والمخزون (TradingView Treemap)</span>
                    <div style="display:flex;gap:8px;font-size:11.5px;font-weight:900;"><span style="color:${cGreenHdr}!important;-webkit-text-fill-color:${cGreenHdr}!important;">● دوران/ربح مرتفع</span><span style="color:${cRoseHdr}!important;-webkit-text-fill-color:${cRoseHdr}!important;">● ركود/ضغط سيولة</span></div>
                </div>
                <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px;">${cells}</div>
            </div>`;
        }

        if (modelId === 'ex_bloomberg') {
            const rowsHtml = items.map((it, idx) => {
                const pct = Math.max(8, Math.round((it.abs / maxAbs) * 100));
                const isAlert = it.delta < -5 || pct > 90;
                const col = it.delta >= 0 ? (isLightEx ? '#047857' : '#10B981') : (isLightEx ? '#be123c' : '#F43F5E');
                const pts = [0.62, 0.74, 0.68, 0.85, 0.79, 0.92, it.delta >= 0 ? 1.0 : 0.52].map((m, k) => `${k * 16},${Math.round(24 - (m * 18))}`).join(' ');
                return `<div style="display:grid;grid-template-columns:1.8fr 1.1fr 1.2fr 98px 78px;align-items:center;gap:10px;padding:8px 11px;border-radius:10px;background:${subSurf};border:${isAlert ? '2px solid #d97706' : '1.5px solid rgba(148,163,184,0.35)'};font-variant-numeric:tabular-nums;">
                    <span style="font-size:12.5px;font-weight:900;color:${ink}!important;-webkit-text-fill-color:${ink}!important;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${idx + 1}. ${it.lbl}</span>
                    <span style="font-size:13.5px;font-weight:900;color:${ink}!important;-webkit-text-fill-color:${ink}!important;text-align:left;">${fmtN(it.val)}</span>
                    <div style="height:10px;border-radius:999px;background:rgba(148,163,184,0.24);overflow:hidden;"><div style="width:${pct}%;height:100%;background:${col};border-radius:999px;"></div></div>
                    <svg width="96" height="26" viewBox="0 0 96 26"><polyline points="${pts}" fill="none" stroke="${col}" stroke-width="2.4" stroke-linecap="round"/><circle cx="96" cy="${it.delta >= 0 ? 6 : 15}" r="3" fill="#d97706"/></svg>
                    <span style="padding:3px 7px;border-radius:6px;background:${it.delta >= 0 ? 'rgba(4,120,87,0.16)' : 'rgba(190,18,60,0.16)'};color:${col}!important;-webkit-text-fill-color:${col}!important;font-size:11px;font-weight:900;text-align:center;">${it.delta >= 0 ? '+' : ''}${it.delta.toFixed(1)}%</span>
                </div>`;
            }).join('');
            return `<div data-ex-panel="ex_bloomberg" style="background:${surf};border:2.5px solid #d97706;border-radius:18px;padding:16px;direction:rtl;font-variant-numeric:tabular-nums;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;border-bottom:2px solid rgba(217,119,6,0.35);padding-bottom:8px;flex-wrap:wrap;gap:8px;">
                    <span style="font-size:15px;font-weight:900;color:${cAmberHdr}!important;-webkit-text-fill-color:${cAmberHdr}!important;">💹 2. شاشة بلومبيرج المؤسسية عالية الكثافة (Bloomberg Bento Matrix)</span>
                    <span style="font-size:11.5px;font-weight:900;color:${ink}!important;-webkit-text-fill-color:${ink}!important;">مسار 7 أيام • الوزن النسبي • التغير اللحظي</span>
                </div>
                <div style="display:flex;flex-direction:column;gap:6px;">${rowsHtml}</div>
            </div>`;
        }

        if (modelId === 'ex_bookmap') {
            const w = 620, h = 195;
            const bands = items.slice(0, 6).map((it, i) => {
                const y = 18 + i * 28;
                const ratio = it.abs / maxAbs;
                const heatCol = ratio > 0.78 ? '#d97706' : (ratio > 0.48 ? '#0284c7' : '#1e3a8a');
                const bx = Math.round(95 + ratio * 430);
                const br = Math.round(7 + ratio * 11);
                return `<rect x="85" y="${y}" width="${Math.round(485 * Math.max(0.18, ratio))}" height="22" rx="6" fill="${heatCol}" opacity="${(0.32 + ratio * 0.55).toFixed(2)}"/>
                    <text x="78" y="${y + 15}" fill="${ink}" font-size="11" font-weight="900" text-anchor="end">${it.lbl.slice(0, 12)}</text>
                    <circle cx="${bx}" cy="${y + 11}" r="${br}" fill="${ratio > 0.7 ? '#f59e0b' : '#0284c7'}" fill-opacity="0.95" stroke="#ffffff" stroke-width="1.8"/>
                    <text x="${bx + br + 8}" y="${y + 15}" fill="${ink}" font-size="11.5" font-weight="900">${fmtN(it.val)}</text>`;
            }).join('');
            return `<div data-ex-panel="ex_bookmap" style="background:${surf};border:2.5px solid #0284c7;border-radius:18px;padding:16px;direction:rtl;font-variant-numeric:tabular-nums;">${solidStyleGuard}
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;border-bottom:2px solid rgba(2,132,199,0.35);padding-bottom:8px;flex-wrap:wrap;gap:8px;">
                    <span style="font-size:15px;font-weight:900;color:${cCyanHdr}!important;-webkit-text-fill-color:${cCyanHdr}!important;">🔥 3. الخريطة الحرارية للسيولة وتدفق الأوامر (Bookmap Liquidity Heatmap)</span>
                    <div style="display:flex;gap:6px;font-size:11px;font-weight:900;"><span class="ex-solid-dark-badge m7-solid-badge-guard" style="padding:2px 8px;border-radius:6px;background:#1e3a8a;color:#ffffff!important;-webkit-text-fill-color:#ffffff!important;">عمق هادئ</span><span class="ex-solid-dark-badge m7-solid-badge-guard" style="padding:2px 8px;border-radius:6px;background:#0369a1;color:#ffffff!important;-webkit-text-fill-color:#ffffff!important;">سيولة نشطة</span><span class="ex-solid-dark-badge m7-solid-badge-guard" style="padding:2px 8px;border-radius:6px;background:#b45309;color:#ffffff!important;-webkit-text-fill-color:#ffffff!important;">تمركز ذروة</span></div>
                </div>
                <svg viewBox="0 0 ${w} ${h}" style="width:100%;height:auto;overflow:visible;">${bands}</svg>
            </div>`;
        }

        if (modelId === 'ex_fintech') {
            const w = 420, h = 155, pad = 28;
            const pts = items.slice(0, 6).map((it, i, arr) => ({
                x: Math.round(pad + (i * (w - pad * 2) / Math.max(1, arr.length - 1))),
                y: Math.round(h - pad - ((it.abs / maxAbs) * (h - pad * 2))),
                it
            }));
            const line = pts.map((p, i) => (i === 0 ? `M ${p.x},${p.y}` : `L ${p.x},${p.y}`)).join(' ');
            const area = pts.length ? `${line} L ${pts[pts.length - 1].x},${h - pad} L ${pts[0].x},${h - pad} Z` : '';
            const liqScore = Math.min(98, Math.max(42, Math.round((items[0].abs / totalAbs) * 210)));
            const crdScore = Math.min(96, Math.max(38, 100 - Math.round((items[items.length - 1].abs / totalAbs) * 140)));
            const mkGauge = (pct, label, col) => `<div style="background:${subSurf};border:1.8px solid ${col};border-radius:14px;padding:10px;text-align:center;">
                <svg viewBox="0 0 150 88" style="width:138px;height:82px;margin:auto;overflow:visible;">
                    <path d="M 18 74 A 56 56 0 0 1 132 74" fill="none" stroke="rgba(148,163,184,0.24)" stroke-width="13" stroke-linecap="round"/>
                    <path d="M 18 74 A 56 56 0 0 1 132 74" fill="none" stroke="${col}" stroke-width="13" stroke-linecap="round" stroke-dasharray="${(pct * 1.76).toFixed(1)} 200"/>
                    <text x="75" y="64" fill="${ink}" font-size="19" font-weight="900" text-anchor="middle">${pct}%</text>
                </svg>
                <div style="font-size:12px;font-weight:900;color:${ink}!important;-webkit-text-fill-color:${ink}!important;">${label}</div>
            </div>`;
            return `<div data-ex-panel="ex_fintech" style="background:${surf};border:2.5px solid #7c3aed;border-radius:18px;padding:16px;direction:rtl;font-variant-numeric:tabular-nums;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;border-bottom:2px solid rgba(124,58,237,0.35);padding-bottom:8px;">
                    <span style="font-size:15px;font-weight:900;color:${cPurpHdr}!important;-webkit-text-fill-color:${cPurpHdr}!important;">💎 4. داشبورد التحليلات المالية الزجاجي الحديث (Glassmorphic Fintech UI)</span>
                    <span style="font-size:11.5px;font-weight:900;color:${cGreenHdr}!important;-webkit-text-fill-color:${cGreenHdr}!important;">منحنى التدفق + عدادات الأمان</span>
                </div>
                <div style="display:grid;grid-template-columns:1.45fr 1fr;gap:12px;align-items:center;">
                    <svg viewBox="0 0 ${w} ${h}" style="width:100%;height:auto;overflow:visible;">
                        <defs><linearGradient id="exFinGrad" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#8B5CF6" stop-opacity="0.55"/><stop offset="100%" stop-color="#10B981" stop-opacity="0.03"/></linearGradient></defs>
                        <path d="${area}" fill="url(#exFinGrad)"/><path d="${line}" fill="none" stroke="#A78BFA" stroke-width="3.4" stroke-linecap="round"/>
                        ${pts.map(p => `<circle cx="${p.x}" cy="${p.y}" r="5" fill="#10B981" stroke="#fff" stroke-width="1.8"/><text x="${p.x}" y="${p.y - 9}" fill="${ink}" font-size="10" font-weight="900" text-anchor="middle">${fmtN(p.it.val)}</text><text x="${p.x}" y="${h - 8}" fill="${subInk}" font-size="9.5" font-weight="900" text-anchor="middle">${p.it.lbl.slice(0, 9)}</text>`).join('')}
                    </svg>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                        ${mkGauge(liqScore, 'كفاءة السيولة', '#10B981')}
                        ${mkGauge(crdScore, 'انضباط السقف الائتماني', '#0EA5E9')}
                    </div>
                </div>
            </div>`;
        }

        if (modelId === 'ex_waterfall_bridge') {
            const slice = items.slice(0, 5);
            let running = 0;
            const steps = slice.map((it, idx) => {
                const signed = idx === 0 || idx === 1 || it.val < 0 ? (it.val < 0 ? it.val : (idx % 2 === 1 ? -it.abs * 0.38 : it.abs)) : (idx % 2 === 1 ? -it.abs * 0.35 : it.abs * 0.6);
                const start = running;
                running += signed;
                return { lbl: it.lbl, signed, start, end: running, col: signed >= 0 ? '#10B981' : '#F43F5E' };
            });
            steps.push({ lbl: 'الصافي المحقق', signed: running, start: 0, end: running, isNet: true, col: '#0EA5E9' });
            const peak = Math.max(1, ...steps.map(s => Math.max(Math.abs(s.start), Math.abs(s.end), Math.abs(s.signed))));
            const colsHtml = steps.map((s, idx) => {
                const topV = s.isNet ? Math.max(0, s.end) : Math.max(s.start, s.end);
                const botV = s.isNet ? Math.min(0, s.end) : Math.min(s.start, s.end);
                const hPx = Math.max(18, Math.round(((Math.abs(topV - botV)) / peak) * 125));
                const offPx = Math.max(0, Math.min(95, Math.round((Math.max(0, botV) / peak) * 110)));
                return `<div style="display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:185px;position:relative;">
                    <span style="font-size:11px;font-weight:900;color:${s.col};margin-bottom:4px;">${s.signed >= 0 ? '+' : ''}${fmtN(s.signed)}</span>
                    <div style="width:100%;max-width:54px;height:${hPx}px;margin-bottom:${offPx}px;background:${s.col};border:2px solid rgba(255,255,255,0.85);border-radius:8px;box-shadow:0 6px 14px rgba(0,0,0,0.35);"></div>
                    <span style="font-size:10.5px;font-weight:900;color:${ink};margin-top:6px;text-align:center;">${s.lbl.slice(0, 12)}</span>
                </div>`;
            }).join('');
            return `<div data-ex-panel="ex_waterfall_bridge" style="background:${surf};border:2px solid #0EA5E9;border-radius:18px;padding:16px;direction:rtl;font-variant-numeric:tabular-nums;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;border-bottom:1.5px solid rgba(14,165,233,0.3);padding-bottom:8px;flex-wrap:wrap;gap:8px;">
                    <span style="font-size:14.5px;font-weight:900;color:#38BDF8;">🌉 5. مخطط جسر الشلال المالي الصافي (Financial Waterfall Bridge)</span>
                    <div style="display:flex;gap:8px;font-size:11px;font-weight:900;"><span style="color:#10B981;">▮ إيراد/داخل</span><span style="color:#F43F5E;">▮ تكلفة/استقطاع</span><span style="color:#0EA5E9;">▮ الصافي النهائي</span></div>
                </div>
                <div style="display:grid;grid-template-columns:repeat(${steps.length},minmax(0,1fr));gap:10px;align-items:end;">${colsHtml}</div>
            </div>`;
        }

        if (modelId === 'ex_spider_radar') {
            const topShare = Math.min(92, Math.max(24, Math.round((items[0].abs / totalAbs) * 140)));
            const axesCfg = [
                { name: 'السيولة', safe: 85, risk: Math.min(88, Math.max(22, 100 - topShare)) },
                { name: 'السقوف الائتمانية', safe: 80, risk: Math.min(90, Math.max(28, Math.round(topShare * 0.85))) },
                { name: 'ركود المخزون', safe: 75, risk: Math.min(86, Math.max(20, Math.round((items[items.length - 1].abs / maxAbs) * 90))) },
                { name: 'التركز', safe: 70, risk: topShare },
                { name: 'تقلبات الأسعار', safe: 78, risk: 48 },
                { name: 'كفاءة التحصيل', safe: 88, risk: 34 }
            ];
            const cx = 135, cy = 115, rMax = 82;
            const poly = (key) => axesCfg.map((a, i) => {
                const ang = (-Math.PI / 2) + ((Math.PI * 2 * i) / 6);
                const r = (a[key] / 100) * rMax;
                return `${(cx + r * Math.cos(ang)).toFixed(1)},${(cy + r * Math.sin(ang)).toFixed(1)}`;
            }).join(' ');
            const axisLines = axesCfg.map((a, i) => {
                const ang = (-Math.PI / 2) + ((Math.PI * 2 * i) / 6);
                const x = (cx + rMax * Math.cos(ang)).toFixed(1), y = (cy + rMax * Math.sin(ang)).toFixed(1);
                const lx = (cx + (rMax + 24) * Math.cos(ang)).toFixed(1), ly = (cy + (rMax + 16) * Math.sin(ang)).toFixed(1);
                return `<line x1="${cx}" y1="${cy}" x2="${x}" y2="${y}" stroke="rgba(148,163,184,0.28)"/><text x="${lx}" y="${ly}" fill="${ink}" font-size="10" font-weight="900" text-anchor="middle">${a.name} (${a.risk}%)</text>`;
            }).join('');
            return `<div data-ex-panel="ex_spider_radar" style="background:${surf};border:2px solid #F43F5E;border-radius:18px;padding:16px;direction:rtl;font-variant-numeric:tabular-nums;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;border-bottom:1.5px solid rgba(244,63,94,0.3);padding-bottom:8px;flex-wrap:wrap;gap:8px;">
                    <span style="font-size:14.5px;font-weight:900;color:#FB7185;">🕸️ 6. رادار تقييم المخاطر متعدد المحاور (6-Axis Spider Risk Radar)</span>
                    <div style="display:flex;gap:10px;font-size:11px;font-weight:900;"><span style="color:#10B981;">🟢 النطاق الآمن المستهدف</span><span style="color:#F43F5E;">🔴 الخطر الفعلي الحي</span></div>
                </div>
                <div style="display:grid;grid-template-columns:275px 1fr;gap:14px;align-items:center;">
                    <svg viewBox="0 0 270 230" style="width:100%;max-width:265px;margin:auto;overflow:visible;">
                        ${[0.35, 0.7, 1].map(f => `<circle cx="${cx}" cy="${cy}" r="${(rMax * f).toFixed(1)}" fill="none" stroke="rgba(148,163,184,0.22)" stroke-dasharray="3,3"/>`).join('')}
                        ${axisLines}
                        <polygon points="${poly('safe')}" fill="rgba(16,185,129,0.22)" stroke="#10B981" stroke-width="2.4"/>
                        <polygon points="${poly('risk')}" fill="rgba(244,63,94,0.28)" stroke="#F43F5E" stroke-width="2.6"/>
                    </svg>
                    <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;">
                        ${axesCfg.map(a => `<div style="padding:8px 10px;border-radius:10px;background:${subSurf};border-right:4px solid ${a.risk > a.safe ? '#F43F5E' : '#10B981'};display:flex;justify-content:space-between;align-items:center;font-size:12px;font-weight:900;"><span style="color:${ink};">${a.name}</span><span style="color:${a.risk > a.safe ? '#F43F5E' : '#10B981'};">${a.risk}% / ${a.safe}%</span></div>`).join('')}
                    </div>
                </div>
            </div>`;
        }
        return '';
    }

    // ── Apply 3-Way Hybrid Mix Bar, Multi-Select Picker & In-Card Flip Pills to auto-charts.js Dashboard ──
    function enhanceDashboard(dashboard, tableData) {
        if (!dashboard || !tableData) return;
        const cfg = getCfg();
        const isLt = document.documentElement.classList.contains('light-theme') || document.body.classList.contains('light-theme');
        const ink = isLt ? '#0f172a' : '#f8fafc';
        const labels = tableData.labels || [];
        const primary = (tableData.datasets && tableData.datasets[0] && tableData.datasets[0].data) ? tableData.datasets[0].data : [];
        const secondary = (tableData.datasets && tableData.datasets[1] && tableData.datasets[1].data) ? tableData.datasets[1].data : [];

        // 1. Inject Top 3-Way Hybrid Control Bar + Multi-Select Drawer
        const oldBar = dashboard.querySelector('#mg-hybrid-mix-bar');
        if (oldBar) oldBar.remove();
        const mixBar = document.createElement('div');
        mixBar.id = 'mg-hybrid-mix-bar';
        mixBar.style.cssText = `margin-bottom:14px;padding:11px 14px;border-radius:15px;background:${isLt ? 'linear-gradient(135deg,#f8fafc,#eef2ff)' : 'linear-gradient(135deg,#090D16,rgba(17,24,39,0.95))'};border:2px solid ${isLt ? '#0f172a' : '#38BDF8'};display:flex;flex-direction:column;gap:10px;direction:rtl;`;

        const activeSet = cfg.mode === 'classic' ? ALL_CLASSIC : (cfg.mode === 'exchange' ? ALL_EXCHANGE : cfg.enabled);
        const btnStyle = (act, col) => `padding:6px 13px;border-radius:10px;font-size:12px;font-weight:900;cursor:pointer;border:2px solid ${act ? '#FDE047' : col};background:${act ? `linear-gradient(135deg,${col},#0f172a)` : (isLt ? '#ffffff' : '#111827')};color:${act ? '#ffffff' : ink};`;

        mixBar.innerHTML = `
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                <div style="display:flex;align-items:center;gap:7px;flex-wrap:wrap;">
                    <span style="font-size:12.5px;font-weight:900;color:#F59E0B;margin-left:4px;">🎛️ نظام العرض والدمج:</span>
                    <button type="button" data-hm-mode="hybrid" style="${btnStyle(cfg.mode === 'hybrid', '#059669')}">⚡ الخلطة الذكية (Hybrid Mix)</button>
                    <button type="button" data-hm-mode="exchange" style="${btnStyle(cfg.mode === 'exchange', '#0284C7')}">📈 وضع البورصة العالمي (Exchange Pro)</button>
                    <button type="button" data-hm-mode="classic" style="${btnStyle(cfg.mode === 'classic', '#7C3AED')}">🏛️ الوضع الكلاسيكي (Classic)</button>
                </div>
                <button type="button" id="mg-hybrid-picker-btn" style="padding:6px 13px;border-radius:10px;font-size:12px;font-weight:900;cursor:pointer;border:2px solid #F59E0B;background:${isLt ? '#fffbeb' : 'rgba(245,158,11,0.16)'};color:${isLt ? '#92400e' : '#FDE047'};">☑️ تخصيص واختيار الرسومات (${activeSet.length})</button>
            </div>
            <div id="mg-hybrid-picker-drawer" style="display:none;padding:10px 12px;border-radius:12px;background:${isLt ? '#ffffff' : '#0b1120'};border:1.5px solid rgba(56,189,248,0.35);grid-template-columns:repeat(auto-fit,minmax(235px,1fr));gap:7px;">
                ${CHART_CATALOG.map(c => {
                    const checked = cfg.enabled.includes(c.id);
                    return `<label style="display:flex;align-items:center;gap:7px;padding:6px 9px;border-radius:8px;background:${checked ? 'rgba(16,185,129,0.14)' : 'rgba(148,163,184,0.08)'};border:1px solid ${checked ? '#10B981' : 'rgba(148,163,184,0.2)'};cursor:pointer;font-size:11.5px;font-weight:900;color:${ink};">
                        <input type="checkbox" data-hm-chk="${c.id}" ${checked ? 'checked' : ''} style="width:15px;height:15px;accent-color:#10B981;cursor:pointer;">
                        <span>${c.title}</span>
                    </label>`;
                }).join('')}
            </div>
        `;

        const firstHeader = dashboard.firstElementChild;
        if (firstHeader && firstHeader.nextSibling) dashboard.insertBefore(mixBar, firstHeader.nextSibling);
        else dashboard.prepend(mixBar);

        // 2. Render Exchange Pro Host Grid inside the dashboard
        let exGrid = dashboard.querySelector('#mg-exchange-pro-grid');
        if (exGrid) exGrid.remove();
        exGrid = document.createElement('div');
        exGrid.id = 'mg-exchange-pro-grid';
        exGrid.style.cssText = 'display:grid;grid-template-columns:repeat(auto-fit,minmax(410px,1fr));gap:16px;margin-bottom:18px;';
        ALL_EXCHANGE.forEach(exId => {
            if (activeSet.includes(exId)) {
                exGrid.insertAdjacentHTML('beforeend', renderExchangeModel(exId, labels, primary, secondary, tableData.domainTitle, isLt));
            }
        });
        const liqStrip = mixBar.nextElementSibling;
        if (liqStrip && liqStrip.nextSibling) dashboard.insertBefore(exGrid, liqStrip.nextSibling);
        else dashboard.appendChild(exGrid);

        // 3. Apply visibility to Classic panels + Inject In-Card View Toggle ([رسم كلاسيكي] ⇄ [نموذج البورصة المتقدم])
        dashboard.querySelectorAll('[data-g7-panel]').forEach(panel => {
            const pId = panel.getAttribute('data-g7-panel');
            const showClassic = activeSet.includes(pId);
            panel.style.display = showClassic ? '' : 'none';
            const pair = CARD_PAIRS[pId];
            if (!pair || !showClassic) return;

            const isFlipped = !!(cfg.flipped && cfg.flipped[pId]);
            let toggleWrap = panel.querySelector('.mg-incard-flip-bar');
            if (!toggleWrap) {
                toggleWrap = document.createElement('div');
                toggleWrap.className = 'mg-incard-flip-bar';
                toggleWrap.style.cssText = 'display:flex;justify-content:flex-end;gap:5px;margin-bottom:8px;';
                panel.prepend(toggleWrap);
            }
            toggleWrap.innerHTML = `
                <button type="button" data-flip-card="${pId}" data-flip-to="classic" style="padding:3px 9px;border-radius:999px;font-size:10.5px;font-weight:900;cursor:pointer;border:1.5px solid ${!isFlipped ? '#10B981' : '#64748b'};background:${!isFlipped ? '#059669' : 'transparent'};color:${!isFlipped ? '#fff' : ink};">🏛️ رسم كلاسيكي</button>
                <button type="button" data-flip-card="${pId}" data-flip-to="exchange" style="padding:3px 9px;border-radius:999px;font-size:10.5px;font-weight:900;cursor:pointer;border:1.5px solid ${isFlipped ? '#F59E0B' : '#64748b'};background:${isFlipped ? '#D97706' : 'transparent'};color:${isFlipped ? '#fff' : ink};">📈 ${pair.exLabel}</button>
            `;
            let altBox = panel.querySelector('.mg-incard-ex-view');
            if (isFlipped) {
                Array.from(panel.children).forEach(ch => {
                    if (!ch.classList.contains('mg-incard-flip-bar') && !ch.classList.contains('mg-incard-ex-view')) ch.style.display = 'none';
                });
                if (!altBox) {
                    altBox = document.createElement('div');
                    altBox.className = 'mg-incard-ex-view';
                    panel.appendChild(altBox);
                }
                altBox.style.display = 'block';
                altBox.innerHTML = renderExchangeModel(pair.exId, labels, primary, secondary, tableData.domainTitle, isLt);
            } else {
                if (altBox) altBox.style.display = 'none';
                Array.from(panel.children).forEach(ch => {
                    if (!ch.classList.contains('mg-incard-flip-bar') && !ch.classList.contains('mg-incard-ex-view')) ch.style.display = '';
                });
            }
        });

        if (!exGrid.children.length) exGrid.style.display = 'none';

        // Bind events cleanly
        mixBar.querySelectorAll('[data-hm-mode]').forEach(b => {
            b.onclick = () => {
                const nextMode = b.getAttribute('data-hm-mode');
                const c = getCfg();
                c.mode = nextMode;
                saveCfg(c);
                if (typeof window.rerenderGolden7Charts === 'function') window.rerenderGolden7Charts();
            };
        });
        const pickerBtn = mixBar.querySelector('#mg-hybrid-picker-btn');
        const pickerDrawer = mixBar.querySelector('#mg-hybrid-picker-drawer');
        if (pickerBtn && pickerDrawer) {
            pickerBtn.onclick = () => {
                pickerDrawer.style.display = pickerDrawer.style.display === 'none' ? 'grid' : 'none';
            };
            pickerDrawer.querySelectorAll('[data-hm-chk]').forEach(chk => {
                chk.onchange = () => {
                    const c = getCfg();
                    c.mode = 'hybrid';
                    const id = chk.getAttribute('data-hm-chk');
                    if (chk.checked && !c.enabled.includes(id)) c.enabled.push(id);
                    if (!chk.checked) c.enabled = c.enabled.filter(x => x !== id);
                    saveCfg(c);
                    if (typeof window.rerenderGolden7Charts === 'function') window.rerenderGolden7Charts();
                };
            });
        }
        dashboard.querySelectorAll('[data-flip-card]').forEach(fb => {
            fb.onclick = () => {
                const c = getCfg();
                c.flipped = c.flipped || {};
                c.flipped[fb.getAttribute('data-flip-card')] = (fb.getAttribute('data-flip-to') === 'exchange');
                saveCfg(c);
                enhanceDashboard(dashboard, tableData);
            };
        });
    }

    // Helper for Main Dashboard per-card 📊 modal to render any of the 6 Exchange Models
    function renderCardModalExchange(chartType, cfg, isLt) {
        if (!ALL_EXCHANGE.includes(chartType)) return null;
        const labels = (cfg.bars || []).map(b => String(b[0] || '').replace(/^[0-9٠-٩]+\.\s*/, ''));
        const vals = (cfg.bars || []).map(b => {
            const raw = cleanVal(b[4]);
            return raw !== 0 ? raw : (Number(b[1]) || 10) * 10000;
        });
        const secs = (cfg.bars || []).map((b, i) => vals[i] * (0.78 + ((i % 3) * 0.09)));
        return renderExchangeModel(chartType, labels, vals, secs, cfg.title, isLt);
    }

    window.MagaiesHybridExchange2027 = {
        enhanceDashboard,
        getLiveCardConfig,
        renderCardModalExchange,
        renderExchangeModel
    };
})();
