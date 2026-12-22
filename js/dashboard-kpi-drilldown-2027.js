// MAGAIES / AL-SAYTARA 2027 — Executive KPI Dynamic Drill-Down Modal (Light & Dark Theme Perfect)
(function (w) {
    'use strict';

    function injectStyles() {
        let st = document.getElementById('dkpi-2027-style');
        const isNew = !st;
        if (isNew) { st = document.createElement('style'); st.id = 'dkpi-2027-style'; }
        st.textContent = `
            #dkpi-overlay { position:fixed; inset:0; z-index:99999; background:rgba(2,6,23,0.82); backdrop-filter:blur(8px); display:none; align-items:center; justify-content:center; padding:10px 14px; direction:rtl; font-family:'Cairo','Tajawal',sans-serif; }
            .dkpi-box { width:100%; max-width:1200px; max-height:94vh; border-radius:18px; display:block; overflow-y:auto; overflow-x:auto; overscroll-behavior:contain; -webkit-overflow-scrolling:touch; background:#0b1224; color:#ffffff; border:2.5px solid #38bdf8; box-shadow:0 28px 70px rgba(0,0,0,0.72); position:relative; transform:scaleX(-1); }
            .dkpi-inner { transform:scaleX(-1); direction:rtl; width:100%; }
            .dkpi-box::-webkit-scrollbar { width:9px; }
            .dkpi-box::-webkit-scrollbar-track { background:rgba(15,23,42,0.75); border-radius:10px; }
            .dkpi-box::-webkit-scrollbar-thumb { background:linear-gradient(180deg,#38bdf8,#0284c7); border-radius:10px; border:2px solid #0b1224; }
            :root.light-theme .dkpi-box { background:var(--lt-card, #ffffff); color:#120500; border-color:var(--lt-border, #b8a287); box-shadow:0 22px 54px rgba(18,5,0,0.22); }
            :root.light-theme .dkpi-box::-webkit-scrollbar-track { background:#efe7da; }
            :root.light-theme .dkpi-box::-webkit-scrollbar-thumb { background:#8d6e4c; border-color:#efe7da; }
            .dkpi-hdr { padding:11px 12px 11px 16px; display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; background:linear-gradient(135deg,#152342,#0b1120); border-bottom:2px solid rgba(56,189,248,0.35); }
            :root.light-theme .dkpi-hdr { background:linear-gradient(135deg, var(--lt-sub-2, #f6ecda), var(--lt-bg, #efe7da)); border-bottom-color:var(--lt-border, #b8a287); }
            .dkpi-title { margin:0; font-size:1.25rem; font-weight:900; color:#ffffff; display:flex; align-items:center; gap:10px; }
            :root.light-theme .dkpi-title { color:#120500; }
            .dkpi-count-pill { font-size:0.84rem; font-weight:900; padding:3px 12px; border-radius:999px; background:rgba(56,189,248,0.2); border:1.5px solid #38bdf8; color:#bae6fd; }
            :root.light-theme .dkpi-count-pill { background:#e0f2fe; border-color:#0284c7; color:#0c4a6e; }
            .dkpi-hdr-acts { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
            .dkpi-btn { border:none; border-radius:10px; padding:7px 14px; font-weight:900; font-size:0.86rem; cursor:pointer; font-family:inherit; display:inline-flex; align-items:center; gap:6px; transition:0.15s; }
            .dkpi-btn-close { background:#e11d48; color:#fff; }
            .dkpi-btn-print { background:#0284c7; color:#fff; }
            .dkpi-btn-cur { background:rgba(251,191,36,0.18); border:1.5px solid #fcd34d; color:#fde68a; }
            :root.light-theme .dkpi-btn-cur { background:#fef3c7; border-color:#d97706; color:#92400e; }
            .dkpi-toolbar { padding:10px 12px 10px 16px; display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; background:rgba(15,23,42,0.65); border-bottom:1px solid rgba(148,163,184,0.2); }
            :root.light-theme .dkpi-toolbar { background:#faf6ef; border-bottom-color:var(--lt-border, #d6c5ad); }
            .dkpi-search { flex:1; min-width:220px; padding:9px 14px; border-radius:11px; border:2px solid rgba(56,189,248,0.35); background:#0b1120; color:#ffffff; font-weight:800; font-size:0.95rem; font-family:inherit; outline:none; }
            .dkpi-search:focus { border-color:#fcd34d; }
            :root.light-theme .dkpi-search { background:#ffffff; color:#120500; border-color:var(--lt-border, #b8a287); }
            .dkpi-pills { display:flex; gap:6px; flex-wrap:wrap; }
            .dkpi-pill { padding:6px 12px; border-radius:9px; border:1.5px solid rgba(148,163,184,0.35); background:rgba(255,255,255,0.06); color:#ffffff; font-weight:800; font-size:0.82rem; cursor:pointer; font-family:inherit; }
            .dkpi-pill.active { background:#0284c7; border-color:#7dd3fc; color:#ffffff; }
            :root.light-theme .dkpi-pill { background:#ffffff; color:#120500; border-color:var(--lt-border, #b8a287); }
            :root.light-theme .dkpi-pill.active { background:#0284c7; color:#ffffff; border-color:#0369a1; }
            .dkpi-summary-row { padding:8px 12px 0 16px; display:grid; grid-template-columns:repeat(auto-fit,minmax(185px,1fr)); gap:8px; }
            .dkpi-sum-card { padding:8px 12px; border-radius:11px; background:#152342; border:1.5px solid rgba(56,189,248,0.28); display:flex; flex-direction:column; gap:2px; }
            :root.light-theme .dkpi-sum-card { background:#f8f5ef; border-color:var(--lt-border, #c8b69e); }
            .dkpi-sum-lbl { font-size:0.78rem; font-weight:800; color:#cbd5e1; }
            :root.light-theme .dkpi-sum-lbl { color:#4b3523; }
            .dkpi-sum-val { font-size:1.06rem; font-weight:900; color:#fcd34d; }
            :root.light-theme .dkpi-sum-val { color:#120500; }
            .dkpi-body { overflow:visible; padding:8px 10px 14px 14px; }
            .dkpi-tbl { width:100%; border-collapse:separate; border-spacing:0 4px; }
            .dkpi-tbl thead th { position:sticky; top:0; z-index:12; padding:10px 12px; font-size:0.9rem; font-weight:900; text-align:right; background:#152342; color:#bae6fd; border-bottom:2.5px solid #38bdf8; white-space:nowrap; box-shadow:0 6px 14px rgba(2,6,23,0.55); }
            :root.light-theme .dkpi-tbl thead th { background:#efe7da; color:#120500; border-bottom:2.5px solid var(--lt-border, #8d6e4c); box-shadow:0 4px 10px rgba(18,5,0,0.12); }
            .dkpi-tbl tbody tr { background:#111c36; transition:background 0.14s; }
            .dkpi-tbl tbody tr:hover { background:#192a4f; }
            :root.light-theme .dkpi-tbl tbody tr { background:#ffffff; }
            :root.light-theme .dkpi-tbl tbody tr:nth-child(even) { background:#faf7f2; }
            :root.light-theme .dkpi-tbl tbody tr:hover { background:#fef3c7; }
            .dkpi-tbl tbody td { padding:8px 12px; font-size:0.95rem; font-weight:800; color:#ffffff; border-top:1px solid rgba(148,163,184,0.16); border-bottom:1px solid rgba(148,163,184,0.16); vertical-align:middle; }
            .dkpi-fab-close { position:fixed; top:16px; left:22px; z-index:100002; border:2px solid #fda4af; background:#e11d48; color:#fff; font-weight:900; font-size:0.86rem; padding:6px 14px; border-radius:999px; cursor:pointer; font-family:inherit; box-shadow:0 6px 18px rgba(225,29,72,0.5); }
            :root.light-theme .dkpi-tbl tbody td { color:#120500; border-color:rgba(141,110,76,0.22); }
            .dkpi-tbl tbody td:first-child { border-radius:0 10px 10px 0; border-right:1px solid rgba(148,163,184,0.16); text-align:center; width:46px; font-weight:900; color:#7dd3fc; }
            :root.light-theme .dkpi-tbl tbody td:first-child { border-right-color:rgba(141,110,76,0.22); color:#0369a1; }
            .dkpi-tbl tbody td:last-child { border-radius:10px 0 0 10px; border-left:1px solid rgba(148,163,184,0.16); }
            :root.light-theme .dkpi-tbl tbody td:last-child { border-left-color:rgba(141,110,76,0.22); }
            .dkpi-name-link { color:#ffffff; text-decoration:none; font-weight:900; font-size:1.01rem; display:inline-block; }
            .dkpi-name-link:hover { color:#fcd34d; text-decoration:underline; }
            :root.light-theme .dkpi-name-link { color:#120500; }
            :root.light-theme .dkpi-name-link:hover { color:#0369a1; }
            .dkpi-sub { display:block; font-size:0.78rem; font-weight:700; color:#cbd5e1; margin-top:2px; }
            :root.light-theme .dkpi-sub { color:#574230; }
            .dkpi-amt { font-size:1.05rem; font-weight:900; color:#34d399; white-space:nowrap; direction:ltr; display:inline-block; }
            .dkpi-amt.is-debt { color:#fcd34d; }
            .dkpi-amt.is-neg { color:#fb7185; }
            :root.light-theme .dkpi-amt { color:#047857; }
            :root.light-theme .dkpi-amt.is-debt { color:#b45309; }
            :root.light-theme .dkpi-amt.is-neg { color:#be123c; }
            .dkpi-usd { display:block; font-size:0.78rem; font-weight:800; color:#7dd3fc; direction:ltr; }
            :root.light-theme .dkpi-usd { color:#0369a1; }
            .dkpi-day-badge { display:inline-flex; align-items:center; justify-content:center; padding:4px 11px; border-radius:999px; font-size:0.84rem; font-weight:900; white-space:nowrap; }
            .dkpi-day-ok { background:rgba(16,185,129,0.2); color:#6ee7b7; border:1px solid #10b981; }
            .dkpi-day-warn { background:rgba(245,158,11,0.22); color:#fde68a; border:1px solid #f59e0b; }
            .dkpi-day-crit { background:rgba(225,29,72,0.24); color:#fda4af; border:1px solid #f43f5e; }
            :root.light-theme .dkpi-day-ok { background:#d1fae5; color:#065f46; border-color:#10b981; }
            :root.light-theme .dkpi-day-warn { background:#fef3c7; color:#92400e; border-color:#d97706; }
            :root.light-theme .dkpi-day-crit { background:#ffe4e6; color:#9f1239; border-color:#e11d48; }
            .dkpi-wa-btn { display:inline-flex; align-items:center; gap:5px; padding:6px 12px; border-radius:9px; background:linear-gradient(135deg,#16a34a,#059669); color:#ffffff !important; text-decoration:none; font-size:0.84rem; font-weight:900; white-space:nowrap; box-shadow:0 3px 10px rgba(22,163,74,0.3); }
            .dkpi-wa-btn:hover { filter:brightness(1.1); transform:translateY(-1px); }
            .dkpi-wa-none { font-size:0.8rem; opacity:0.55; font-weight:800; }
            .dkpi-empty { padding:38px 16px; text-align:center; font-size:1.05rem; font-weight:900; color:#cbd5e1; border-radius:14px; border:1.5px dashed rgba(148,163,184,0.35); }
            :root.light-theme .dkpi-empty { color:#574230; border-color:var(--lt-border, #b8a287); }
            .dkpi-footer { padding:14px 20px; background:linear-gradient(135deg,#152342,#0b1120); border-top:2.5px solid #fcd34d; display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
            :root.light-theme .dkpi-footer { background:linear-gradient(135deg, var(--lt-sub-2, #f6ecda), var(--lt-bg, #efe7da)); border-top-color:var(--lt-border, #8d6e4c); }
            .dkpi-tot-lbl { font-size:1.05rem; font-weight:900; color:#ffffff; }
            :root.light-theme .dkpi-tot-lbl { color:#120500; }
            .dkpi-tot-vals { display:flex; align-items:baseline; gap:12px; flex-wrap:wrap; }
            .dkpi-tot-main { font-size:1.45rem; font-weight:900; color:#fcd34d; }
            :root.light-theme .dkpi-tot-main { color:#120500; }
            .dkpi-tot-sub { font-size:1rem; font-weight:900; color:#7dd3fc; }
            :root.light-theme .dkpi-tot-sub { color:#0369a1; }
            @media (max-width:720px) { .dkpi-box { max-height:94vh; border-radius:14px; } .dkpi-tbl thead th, .dkpi-tbl tbody td { padding:8px 7px; font-size:0.85rem; } .dkpi-tot-main { font-size:1.18rem; } }
        `;
        if (isNew) document.head.appendChild(st);
    }

    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    const num = v => parseFloat(v) || 0;
    const fmtSdg = v => Math.round(num(v)).toLocaleString('en-US') + ' ج.س';
    const fmtUsd = (v, r) => '$' + (num(v) / (r || 1)).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 1 });
    const parseDateMs = s => { if (!s) return 0; const t = Date.parse(s); return isNaN(t) ? 0 : t; };
    const fmtDate = s => { if (!s) return '—'; const d = new Date(s); if (isNaN(d.getTime())) return String(s).slice(0, 10); return d.toISOString().slice(0, 10); };
    const cleanPhone = p => {
        let d = String(p || '').replace(/[^\d]/g, '');
        if (!d) return '';
        if (d.startsWith('00')) d = d.slice(2);
        else if (d.startsWith('0') && d.length === 10) d = '249' + d.slice(1);
        return d.length >= 9 ? d : '';
    };
    const invSdg = (inv, usd) => {
        const hasLoc = inv.totalLocal !== undefined && inv.totalLocal !== null && inv.totalLocal !== '' && Number(inv.totalLocal) !== 0;
        const tot = hasLoc ? num(inv.totalLocal) : num(inv.grandTotal ?? inv.totalAmount ?? inv.total ?? inv.netTotal ?? inv.amount ?? 0);
        const cur = String(inv.currency || 'SDG').toUpperCase();
        const isU = (cur && cur !== 'SDG' && cur !== 'ج.س') && !hasLoc;
        const r = num(inv.exchangeRate) || usd || 1;
        const val = Math.abs(isU ? tot * r : tot);
        const isRet = !!inv.isReturn || String(inv.type || inv.saleType || '').toLowerCase() === 'return';
        return isRet ? -val : val;
    };
    const vchSdg = (v, usd) => {
        if (v.amountSDG !== undefined && v.amountSDG !== null && v.amountSDG !== '') return num(v.amountSDG);
        const cur = String(v.currency || 'SDG').toUpperCase();
        const r = (cur && cur !== 'SDG' && cur !== 'ج.س') ? (num(v.exchangeRate) || usd || 1) : 1;
        return num(v.amount ?? v.total ?? 0) * r;
    };
    const invPaidSdg = (inv, usd) => {
        const p = num(inv.paidAmount ?? inv.cashPaid ?? inv.paid ?? 0);
        const cur = String(inv.currency || 'SDG').toUpperCase();
        const isU = cur && cur !== 'SDG' && cur !== 'ج.س';
        const r = num(inv.exchangeRate) || usd || 1;
        return Math.abs(isU ? p * r : p);
    };
    const isExpense = v => {
        const cat = String(v.category || v.accountType || v.type || '').toLowerCase();
        const txt = String(v.notes || v.description || v.statement || v.accountName || '');
        return cat.includes('exp') || txt.includes('مصروف') || txt.includes('رواتب') || txt.includes('إيجار') || txt.includes('كهرباء');
    };
    function filterPeriod(arr, period) {
        if (!period || period === 'all') return arr;
        const daysMap = { today: 1, day: 1, week: 7, '10d': 10, month: 30, '3m': 90, '6m': 180, '9m': 270, year: 365 };
        const days = daysMap[period];
        if (!days) return arr;
        const now = new Date();
        const todayStr = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
        const cutoff = new Date(now.getTime() - (days * 86400e3));
        const cutoffStr = cutoff.getFullYear() + '-' + String(cutoff.getMonth() + 1).padStart(2, '0') + '-' + String(cutoff.getDate()).padStart(2, '0');
        return arr.filter(x => {
            const dStr = String(x.date || x.invoiceDate || x.createdAt || x.created_at || '').slice(0, 10);
            if (!dStr) return false;
            return days === 1 ? dStr === todayStr : dStr >= cutoffStr;
        });
    }
    function calcPartnerDays(p, invoices, keyId, keyName) {
        let latest = 0;
        const pid = String(p.id || ''), pnm = String(p.name || '').trim();
        (invoices || []).forEach(inv => {
            const mId = pid && String(inv[keyId] || '') === pid;
            const mNm = pnm && String(inv[keyName] || '').trim() === pnm;
            if (mId || mNm) {
                const ts = parseDateMs(inv.date || inv.invoiceDate || inv.createdAt || inv.created_at);
                if (ts > latest) latest = ts;
            }
        });
        if (!latest) latest = parseDateMs(p.lastTransactionDate || p.lastInvoiceDate || p.updatedAt || p.updated_at || p.createdAt || p.created_at);
        if (!latest) return null;
        return Math.max(0, Math.floor((Date.now() - latest) / 86400e3));
    }
    function daysBadgeHtml(days) {
        if (days === null || days === undefined) return '<span class="dkpi-day-badge dkpi-day-ok">سجل حالي</span>';
        const cls = days > 30 ? 'dkpi-day-crit' : (days > 7 ? 'dkpi-day-warn' : 'dkpi-day-ok');
        const txt = days === 0 ? 'اليوم' : (days === 1 ? 'يوم واحد' : (days === 2 ? 'يومان' : (days <= 10 ? days + ' أيام' : days + ' يوماً')));
        return `<span class="dkpi-day-badge ${cls}">⏱️ ${txt}</span>`;
    }

    let curState = { type: 'ar', query: '', period: 'day', roleFilter: 'all', usdOnly: false };

    function getLiveStats() {
        if (typeof w._getLiveTenantStats === 'function') return w._getLiveTenantStats();
        return { usd: 2500, sales: [], purs: [], safes: [], banks: [], custs: [], sups: [], items: [], whs: [], checks: [], recs: [], pays: [], cash: 0, bank: 0, liq: 0, ar: 0, ap: 0, stockVal: 0, checksIn: 0 };
    }

    function buildModel(type, period) {
        const st = getLiveStats();
        const usd = st.usd || 2500;
        const amtHtml = (val, extraCls = '') => curState.usdOnly
            ? `<span class="dkpi-amt ${extraCls}">${fmtUsd(val, usd)}</span><span class="dkpi-usd">${fmtSdg(val)}</span>`
            : `<span class="dkpi-amt ${extraCls}">${fmtSdg(val)}</span><span class="dkpi-usd">≈ ${fmtUsd(val, usd)}</span>`;

        if (type === 'ar' || type === 'debt_aging' || type === 'debt') {
            const allCusts = (st.custs || []).map(c => ({ c, bal: num(c._signedBal ?? c.currentBalance ?? c.balance ?? c.openingBalance ?? 0), isDual: !!c.isDualPartner })).filter(x => Math.abs(x.bal) > 0.005);
            const debitSum = allCusts.filter(x => x.bal > 0.005).reduce((s, x) => s + x.bal, 0);
            const creditSum = allCusts.filter(x => x.bal < -0.005).reduce((s, x) => s + x.bal, 0);
            const netAr = allCusts.reduce((s, x) => s + x.bal, 0);
            const dualCount = allCusts.filter(x => x.isDual).length;
            const rf = curState.roleFilter || 'all';
            const shown = allCusts.filter(x => rf === 'debit' ? x.bal > 0.005 : (rf === 'credit' ? x.bal < -0.005 : (rf === 'dual' ? x.isDual : true)))
                .sort((a, b) => Math.abs(b.bal) - Math.abs(a.bal));
            const rows = shown.map(x => {
                const c = x.c;
                const days = calcPartnerDays(c, st.sales, 'customerId', 'customerName');
                const ph = cleanPhone(c.phone || c.mobile || c.whatsapp || c.tel || '');
                const stBadge = x.bal > 0.005
                    ? `<span class="dkpi-day-badge dkpi-day-ok">🟢 مدين (لنا عنده)</span>`
                    : (x.bal < -0.005 ? `<span class="dkpi-day-badge dkpi-day-warn">🟣 دائن (له عندنا مقدم)</span>` : `<span class="dkpi-day-badge">⚪ متزن (0)</span>`);
                const dualTag = x.isDual ? ` <span class="dkpi-day-badge" style="background:rgba(124,58,237,0.28);color:#e9d5ff;border:1px solid #a78bfa;">⇄ عميل مزدوج</span>` : '';
                const waTxt = x.bal >= 0
                    ? `السلام عليكم ${c.name || ''}\nنذكّركم برصيدكم المدين لدينا البالغ: ${fmtSdg(x.bal)} (${fmtUsd(x.bal, usd)}).`
                    : `السلام عليكم ${c.name || ''}\nرصيدكم الدائن (المقدم) لدينا يبلغ: ${fmtSdg(Math.abs(x.bal))} (${fmtUsd(Math.abs(x.bal), usd)}).`;
                const waHtml = ph ? `<a class="dkpi-wa-btn" href="https://wa.me/${ph}?text=${encodeURIComponent(waTxt)}" target="_blank" rel="noopener">💬 واتساب</a>` : `<span class="dkpi-wa-none">بدون رقم</span>`;
                return {
                    search: `${c.name || ''} ${c.phone || ''} ${c.code || ''} ${x.isDual ? 'مزدوج' : ''}`.toLowerCase(),
                    amount: x.bal,
                    cells: [
                        `<a class="dkpi-name-link" href="general-ledger.php?search=${encodeURIComponent(c.name || '')}">${esc(c.name || 'عميل')}</a>${dualTag}${c.phone ? `<span class="dkpi-sub">📞 ${esc(c.phone)}</span>` : ''}`,
                        stBadge,
                        amtHtml(x.bal, x.bal < -0.005 ? 'is-neg' : 'is-debt'),
                        daysBadgeHtml(days),
                        waHtml
                    ]
                };
            });
            return {
                title: '👥 سجل ذمم العملاء الشامل (مدين + دائن + العميل المزدوج)',
                showPeriod: false,
                rolePills: [['all', `الكل (${allCusts.length})`], ['debit', '🟢 مدين (لنا)'], ['credit', '🟣 دائن (له)'], ['dual', `⇄ مزدوج (${dualCount})`]],
                headers: ['#', 'اسم العميل', 'الحالة المحاسبية', 'الرصيد الصافي', 'آخر حركة', 'الواتساب'],
                summary: [
                    { lbl: `إجمالي العملاء (شامل ${dualCount} مزدوج)`, val: `${allCusts.length} عميل` },
                    { lbl: '🟢 إجمالي المدينين (لنا عندهم)', val: fmtSdg(debitSum) },
                    { lbl: '🟣 إجمالي الدائنين (لهم عندنا)', val: fmtSdg(creditSum) },
                    { lbl: '⚖️ الخلاصة الصافية للعملاء', val: `${fmtSdg(netAr)} (≈ ${fmtUsd(netAr, usd)})` }
                ],
                totalLabel: 'الخلاصة الصافية لذمم العملاء (المدين - الدائن)',
                rows, usd
            };
        }

        if (type === 'ap') {
            const allSups = (st.sups || []).map(s => ({ s, bal: num(s._signedBal ?? s.currentBalance ?? s.balance ?? s.openingBalance ?? 0) })).filter(x => Math.abs(x.bal) > 0.005);
            const credSum = allSups.filter(x => x.bal > 0.005).reduce((a, x) => a + x.bal, 0);
            const debSum = allSups.filter(x => x.bal < -0.005).reduce((a, x) => a + x.bal, 0);
            const netAp = allSups.reduce((a, x) => a + x.bal, 0);
            const credCnt = allSups.filter(x => x.bal > 0.005).length, debCnt = allSups.filter(x => x.bal < -0.005).length;
            const rf = (curState.roleFilter && curState.roleFilter !== 'zero') ? curState.roleFilter : 'all';
            const shown = allSups.filter(x => rf === 'credit' ? x.bal > 0.005 : (rf === 'debit' ? x.bal < -0.005 : true))
                .sort((a, b) => Math.abs(b.bal) - Math.abs(a.bal));
            const rows = shown.map(x => {
                const s = x.s;
                const days = calcPartnerDays(s, st.purs, 'supplierId', 'supplierName');
                const ph = cleanPhone(s.phone || s.mobile || s.whatsapp || s.tel || '');
                const stBadge = x.bal > 0.005
                    ? `<span class="dkpi-day-badge dkpi-day-crit">🔴 دائن (له علينا)</span>`
                    : (x.bal < -0.005 ? `<span class="dkpi-day-badge dkpi-day-ok">🟢 مدين (دفعة مقدمة لنا)</span>` : `<span class="dkpi-day-badge">⚪ متزن (0)</span>`);
                const waTxt = x.bal >= 0
                    ? `السلام عليكم ${s.name || ''}\nبخصوص رصيدكم الدائن المستحق لدينا البالغ: ${fmtSdg(x.bal)} (${fmtUsd(x.bal, usd)}).`
                    : `السلام عليكم ${s.name || ''}\nبخصوص رصيد الدفعة المقدمة (المدين) لنا طرفكم البالغ: ${fmtSdg(Math.abs(x.bal))} (${fmtUsd(Math.abs(x.bal), usd)}).`;
                const waHtml = ph ? `<a class="dkpi-wa-btn" href="https://wa.me/${ph}?text=${encodeURIComponent(waTxt)}" target="_blank" rel="noopener">💬 واتساب</a>` : `<span class="dkpi-wa-none">بدون رقم</span>`;
                return {
                    search: `${s.name || ''} ${s.phone || ''} ${x.bal < 0 ? 'مدين مقدم' : 'دائن'}`.toLowerCase(),
                    amount: x.bal,
                    cells: [
                        `<a class="dkpi-name-link" href="general-ledger.php?search=${encodeURIComponent(s.name || '')}">${esc(s.name || 'مورد')}</a>${s.phone ? `<span class="dkpi-sub">📞 ${esc(s.phone)}</span>` : ''}`,
                        stBadge,
                        amtHtml(x.bal, x.bal >= 0 ? 'is-neg' : 'is-debt'),
                        daysBadgeHtml(days),
                        waHtml
                    ]
                };
            });
            return {
                title: '🚚 سجل مستحقات وأرصدة الموردين الكامل (دائن + مدين + الخلاصة)',
                showPeriod: false,
                rolePills: [['all', `كل الموردين (${allSups.length})`], ['credit', `🔴 دائن (${credCnt})`], ['debit', `🟢 مدين / مقدم (${debCnt})`]],
                headers: ['#', 'اسم المورد', 'الحالة (دائن / مدين)', 'الرصيد (+دائن / -مدين)', 'آخر حركة', 'الواتساب'],
                summary: [
                    { lbl: 'إجمالي الموردين المسجلين', val: `${allSups.length} مورد (دائن ${credCnt} | مدين ${debCnt})` },
                    { lbl: '🔴 إجمالي الدائنين (لهم علينا)', val: fmtSdg(credSum) },
                    { lbl: '🟢 إجمالي المدينين / المقدمات (لنا عندهم)', val: fmtSdg(debSum) },
                    { lbl: '⚖️ الخلاصة الصافية للموردين', val: `${fmtSdg(netAp)} (≈ ${fmtUsd(netAp, usd)})` }
                ],
                totalLabel: 'الخلاصة الصافية لمستحقات الموردين (الدائن - المدين)',
                rows, usd
            };
        }

        if (type === 'liquidity' || type === 'vaults') {
            const safeRows = (st.safes || []).map(s => {
                const raw = num(s.currentBalance ?? s.balance ?? s.openingBalance ?? 0);
                const cur = String(s.currency || 'SDG').toUpperCase();
                const sdg = (cur && cur !== 'SDG' && cur !== 'ج.س') ? raw * usd : raw;
                return {
                    search: `${s.name || ''} خزينة كاش نقدي ${cur}`.toLowerCase(),
                    amount: sdg,
                    cells: [
                        `<span class="dkpi-name-link">💵 ${esc(s.name || 'خزينة نقدية')}</span><span class="dkpi-sub">خزينة كاش • العملة: ${esc(cur)}</span>`,
                        '<span class="dkpi-day-badge dkpi-day-ok">خزينة كاش</span>',
                        amtHtml(sdg, sdg < 0 ? 'is-neg' : '')
                    ]
                };
            }).filter(r => Math.abs(r.amount) > 0.005);
            const bankRows = (st.banks || []).map(b => {
                const raw = num(b.currentBalance ?? b.balance ?? b.openingBalance ?? 0);
                const cur = String(b.currency || 'SDG').toUpperCase();
                const sdg = (cur && cur !== 'SDG' && cur !== 'ج.س') ? raw * usd : raw;
                const acc = b.accountNumber || b.iban || '';
                return {
                    search: `${b.name || ''} بنك ${acc} ${cur}`.toLowerCase(),
                    amount: sdg,
                    cells: [
                        `<span class="dkpi-name-link">🏦 ${esc(b.name || 'حساب بنكي')}</span><span class="dkpi-sub">${acc ? 'رقم الحساب: ' + esc(acc) + ' • ' : ''}حساب بنكي • العملة: ${esc(cur)}</span>`,
                        '<span class="dkpi-day-badge dkpi-day-warn">حساب بنكي</span>',
                        amtHtml(sdg, sdg < 0 ? 'is-neg' : '')
                    ]
                };
            }).filter(r => Math.abs(r.amount) > 0.005);
            const rows = [...safeRows, ...bankRows].sort((a, b) => b.amount - a.amount);
            const cashSum = safeRows.reduce((s, r) => s + r.amount, 0);
            const bankSum = bankRows.reduce((s, r) => s + r.amount, 0);
            return {
                title: '💎 تفاصيل السيولة المتاحة (الخزن النقدية والحسابات البنكية)',
                showPeriod: false,
                headers: ['#', 'اسم الخزينة / البنك', 'النوع', 'الرصيد الحالي'],
                summary: [
                    { lbl: `💵 الكاش في الخزن (${safeRows.length})`, val: fmtSdg(cashSum) },
                    { lbl: `🏦 الأرصدة بالبنوك (${bankRows.length})`, val: fmtSdg(bankSum) },
                    { lbl: '🧾 شيكات برسم التحصيل', val: fmtSdg(st.checksIn || 0) }
                ],
                totalLabel: 'إجمالي السيولة المتاحة (كاش + بنوك)',
                rows, usd
            };
        }

        if (type === 'sales') {
            const list = filterPeriod(st.sales || [], period).slice().sort((a, b) => parseDateMs(b.date || b.invoiceDate || b.createdAt) - parseDateMs(a.date || a.invoiceDate || a.createdAt));
            const rows = list.map(inv => {
                const tot = invSdg(inv, usd);
                const paid = invPaidSdg(inv, usd);
                const rem = Math.max(0, Math.abs(tot) - paid);
                const invNo = inv.invoiceNumber || inv.number || inv.id || '—';
                const cName = inv.customerName || inv.partyName || 'عميل نقدي';
                return {
                    search: `${invNo} ${cName} ${inv.date || ''}`.toLowerCase(),
                    amount: tot,
                    cells: [
                        `<span class="dkpi-name-link">${esc(cName)}</span><span class="dkpi-sub">فاتورة #${esc(invNo)} • ${fmtDate(inv.date || inv.invoiceDate || inv.createdAt)}</span>`,
                        rem > 1 ? `<span class="dkpi-day-badge dkpi-day-warn">آجل: ${fmtSdg(rem)}</span>` : `<span class="dkpi-day-badge dkpi-day-ok">مسددة بالكامل</span>`,
                        amtHtml(tot, tot < 0 ? 'is-neg' : '')
                    ]
                };
            });
            return {
                title: '📈 كشف فواتير المبيعات التفصيلي',
                showPeriod: true,
                headers: ['#', 'العميل ورقم الفاتورة', 'حالة السداد', 'قيمة الفاتورة'],
                summary: [
                    { lbl: 'عدد الفواتير', val: rows.length + ' فاتورة' },
                    { lbl: 'إجمالي المبيعات', val: fmtSdg(rows.reduce((s, r) => s + r.amount, 0)) },
                    { lbl: 'المقابل بالدولار', val: fmtUsd(rows.reduce((s, r) => s + r.amount, 0), usd) }
                ],
                totalLabel: 'إجمالي المبيعات',
                rows, usd
            };
        }

        if (type === 'purchases') {
            const list = filterPeriod(st.purs || [], period).slice().sort((a, b) => parseDateMs(b.date || b.invoiceDate || b.createdAt) - parseDateMs(a.date || a.invoiceDate || a.createdAt));
            const rows = list.map(inv => {
                const tot = invSdg(inv, usd);
                const paid = invPaidSdg(inv, usd);
                const rem = Math.max(0, Math.abs(tot) - paid);
                const invNo = inv.invoiceNumber || inv.number || inv.id || '—';
                const sName = inv.supplierName || inv.partyName || 'مورد نقدي';
                return {
                    search: `${invNo} ${sName} ${inv.date || ''}`.toLowerCase(),
                    amount: tot,
                    cells: [
                        `<span class="dkpi-name-link">${esc(sName)}</span><span class="dkpi-sub">فاتورة شراء #${esc(invNo)} • ${fmtDate(inv.date || inv.invoiceDate || inv.createdAt)}</span>`,
                        rem > 1 ? `<span class="dkpi-day-badge dkpi-day-warn">متبقي: ${fmtSdg(rem)}</span>` : `<span class="dkpi-day-badge dkpi-day-ok">مدفوعة</span>`,
                        amtHtml(tot, 'is-debt')
                    ]
                };
            });
            return {
                title: '🛒 كشف فواتير المشتريات التفصيلي',
                showPeriod: true,
                headers: ['#', 'المورد ورقم الفاتورة', 'حالة السداد', 'قيمة الفاتورة'],
                summary: [
                    { lbl: 'عدد فواتير الشراء', val: rows.length + ' فاتورة' },
                    { lbl: 'إجمالي المشتريات', val: fmtSdg(rows.reduce((s, r) => s + r.amount, 0)) },
                    { lbl: 'المقابل بالدولار', val: fmtUsd(rows.reduce((s, r) => s + r.amount, 0), usd) }
                ],
                totalLabel: 'إجمالي المشتريات',
                rows, usd
            };
        }

        if (type === 'profit') {
            const sales = filterPeriod(st.sales || [], period);
            const costMap = {};
            (st.items || []).forEach(it => {
                if (it && it.id != null) {
                    let c = num(it.costPrice ?? it.cost ?? it.purchasePrice ?? it.avgCost ?? 0);
                    if (c <= 0 && num(it.openingQty) > 0 && num(it.openingValue) > 0) c = num(it.openingValue) / num(it.openingQty);
                    costMap[String(it.id)] = c;
                }
            });
            const rows = sales.map(inv => {
                const rev = invSdg(inv, usd);
                const sign = (!!inv.isReturn || String(inv.type || inv.saleType || '').toLowerCase() === 'return') ? -1 : 1;
                const cur = String(inv.currency || 'SDG').toUpperCase();
                const isU = cur && cur !== 'SDG' && cur !== 'ج.س';
                const r = isU ? (num(inv.exchangeRate) || usd) : 1;
                const cogs = sign * (inv.items || inv.lines || []).reduce((s, ln) => {
                    const q = num(ln.qty ?? ln.quantity ?? 0) * (num(ln.factor) || 1);
                    let c = num(ln.costPrice ?? ln.cost ?? 0);
                    c = c > 0 ? c * r : (costMap[String(ln.itemId || '')] || 0);
                    return s + (q * c);
                }, 0);
                const prf = rev - cogs;
                return {
                    search: `${inv.customerName || ''} ${inv.invoiceNumber || inv.id || ''}`.toLowerCase(),
                    amount: prf,
                    cells: [
                        `<span class="dkpi-name-link">${esc(inv.customerName || 'عميل نقدي')}</span><span class="dkpi-sub">فاتورة #${esc(inv.invoiceNumber || inv.id || '—')} • ${fmtDate(inv.date || inv.invoiceDate)}</span>`,
                        `<span class="dkpi-sub" style="font-size:0.86rem;">مبيعات: ${fmtSdg(rev)} | تكلفة: ${fmtSdg(cogs)}</span>`,
                        amtHtml(prf, prf < 0 ? 'is-neg' : '')
                    ]
                };
            }).sort((a, b) => b.amount - a.amount);
            const expSum = filterPeriod((st.pays || []).filter(isExpense), period).reduce((s, v) => s + vchSdg(v, usd), 0);
            const gross = rows.reduce((s, r) => s + r.amount, 0);
            const netProfit = gross - expSum;
            return {
                title: '🏆 تحليل صافي الأرباح التفصيلي',
                showPeriod: true,
                headers: ['#', 'الفاتورة والعميل', 'المبيعات مقابل التكلفة', 'الربح'],
                summary: [
                    { lbl: 'إجمالي ربح الفواتير', val: fmtSdg(gross) },
                    { lbl: 'المصروفات التشغيلية', val: fmtSdg(expSum) },
                    { lbl: '🏆 الخلاصة الصافية للأرباح', val: fmtSdg(netProfit) }
                ],
                totalLabel: 'الخلاصة الصافية للأرباح (بعد خصم المصروفات)',
                grandOverride: netProfit,
                rows, usd
            };
        }

        if (type === 'expenses') {
            const list = filterPeriod((st.pays || []).filter(isExpense), period).slice().sort((a, b) => parseDateMs(b.date || b.createdAt) - parseDateMs(a.date || a.createdAt));
            const rows = list.map(v => {
                const amt = vchSdg(v, usd);
                const title = v.accountName || v.partyName || v.category || 'مصروف تشغيلي';
                return {
                    search: `${title} ${v.notes || v.description || ''}`.toLowerCase(),
                    amount: amt,
                    cells: [
                        `<span class="dkpi-name-link">${esc(title)}</span><span class="dkpi-sub">${esc(v.notes || v.description || v.statement || '—')}</span>`,
                        `<span class="dkpi-day-badge dkpi-day-warn">${fmtDate(v.date || v.createdAt)}</span>`,
                        amtHtml(amt, 'is-neg')
                    ]
                };
            });
            return {
                title: '📉 كشف المصروفات التشغيلية الكامل',
                showPeriod: true,
                headers: ['#', 'بند المصروف والبيان', 'التاريخ', 'المبلغ'],
                summary: [
                    { lbl: 'عدد سندات المصروفات', val: rows.length + ' سند' },
                    { lbl: 'إجمالي المصروفات', val: fmtSdg(rows.reduce((s, r) => s + r.amount, 0)) }
                ],
                totalLabel: 'إجمالي المصروفات',
                rows, usd
            };
        }

        if (type === 'receipts' || type === 'payments') {
            const isRec = type === 'receipts';
            const src = filterPeriod(isRec ? (st.recs || []) : (st.pays || []), period).slice().sort((a, b) => parseDateMs(b.date || b.createdAt) - parseDateMs(a.date || a.createdAt));
            const rows = src.map(v => {
                const amt = vchSdg(v, usd);
                const who = v.partyName || v.customerName || v.supplierName || v.accountName || (isRec ? 'سند قبض' : 'سند صرف');
                const note = v.notes || v.description || v.statement || v.safeName || v.bankName || '—';
                return {
                    search: `${who} ${note} ${v.voucherNumber || v.id || ''}`.toLowerCase(),
                    amount: amt,
                    cells: [
                        `<span class="dkpi-name-link">${esc(who)}</span><span class="dkpi-sub">${esc(note)}</span>`,
                        `<span class="dkpi-day-badge ${isRec ? 'dkpi-day-ok' : 'dkpi-day-warn'}">${fmtDate(v.date || v.createdAt)}</span>`,
                        amtHtml(amt, isRec ? '' : 'is-neg')
                    ]
                };
            });
            return {
                title: isRec ? '📥 كشف المقبوضات والتحصيل الكامل' : '📤 كشف المدفوعات والمنصرفات الكامل',
                showPeriod: true,
                headers: ['#', isRec ? 'الطرف / العميل والبيان' : 'المستفيد والبيان', 'التاريخ', 'المبلغ'],
                summary: [
                    { lbl: isRec ? 'عدد سندات القبض' : 'عدد سندات الصرف', val: rows.length + ' سند' },
                    { lbl: isRec ? 'إجمالي المقبوضات' : 'إجمالي المدفوعات', val: fmtSdg(rows.reduce((s, r) => s + r.amount, 0)) }
                ],
                totalLabel: isRec ? 'إجمالي المقبوضات' : 'إجمالي المدفوعات',
                rows, usd
            };
        }

        // market_val (القيمة السوقية للمخزون — مطابقة 100% للتقارير المالية والمخزنية بدون خلط السيولة)
        const qtyOf = it => (st.itemStockQty ? st.itemStockQty(it) : num(it.currentStock ?? it.quantity ?? it.qty ?? 0));
        let costTotal = 0;
        const rows = (st.items || []).map(it => {
            const q = Math.max(0, qtyOf(it));
            const price = num(it.sellPrice ?? it.price ?? 0);
            const cost = num(it.costPrice ?? it.cost ?? it.avgCost ?? 0);
            const val = q * price;
            if (q > 0) costTotal += (q * cost);
            return {
                search: `${it.name || ''} ${it.code || ''}`.toLowerCase(),
                amount: val,
                q,
                cells: [
                    `<span class="dkpi-name-link">📦 ${esc(it.name || 'صنف')}</span><span class="dkpi-sub">سعر البيع: ${fmtSdg(price)} • التكلفة: ${fmtSdg(cost)}</span>`,
                    `<span class="dkpi-day-badge ${q > 0 ? 'dkpi-day-ok' : 'dkpi-day-crit'}">${q.toLocaleString('en-US')} وحدة</span>`,
                    amtHtml(val, '')
                ]
            };
        }).filter(r => Math.abs(r.amount) > 0.005).sort((a, b) => Math.abs(b.amount) - Math.abs(a.amount));
        const stockTotal = rows.reduce((s, r) => s + r.amount, 0);
        const expProfit = Math.max(0, stockTotal - costTotal);
        return {
            title: '🏛️ تفصيل القيمة السوقية للمخزون (تقييم البضاعة بسعر البيع اليوم)',
            showPeriod: false,
            headers: ['#', 'الصنف (سعر البيع والتكلفة)', 'الكمية الفعلية', 'القيمة السوقية'],
            summary: [
                { lbl: '📦 الأصناف المتوفرة بالمخازن', val: `${rows.length} صنف` },
                { lbl: '💰 قيمة المخزون بالتكلفة', val: fmtSdg(costTotal) },
                { lbl: '📈 الربح المتوقع عند البيع', val: fmtSdg(expProfit) },
                { lbl: '🏛️ القيمة السوقية للمخزون', val: `${fmtSdg(stockTotal)} (≈ ${fmtUsd(stockTotal, usd)})` }
            ],
            totalLabel: 'إجمالي القيمة السوقية للمخزون (مطابق للتقارير 100%)',
            grandOverride: stockTotal,
            rows, usd
        };
    }

    function renderModal() {
        injectStyles();
        let ov = document.getElementById('dkpi-overlay');
        if (!ov) {
            ov = document.createElement('div');
            ov.id = 'dkpi-overlay';
            ov.addEventListener('click', e => { if (e.target === ov) ov.style.display = 'none'; });
            ov.addEventListener('wheel', e => {
                const bx = ov.querySelector('.dkpi-box');
                if (bx && !bx.contains(e.target)) { bx.scrollTop += e.deltaY; e.preventDefault(); }
            }, { passive: false });
            document.addEventListener('keydown', e => { if (e.key === 'Escape' && ov.style.display === 'flex') ov.style.display = 'none'; });
            document.body.appendChild(ov);
        }
        const m = buildModel(curState.type, curState.period);
        m.rows = (m.rows || []).filter(r => Math.abs(num(r.amount)) > 0.005);
        const q = (curState.query || '').trim().toLowerCase();
        const filtered = q ? m.rows.filter(r => r.search.includes(q)) : m.rows;
        const grand = (!q && typeof m.grandOverride === 'number') ? m.grandOverride : filtered.reduce((s, r) => s + r.amount, 0);

        const periodHtml = m.showPeriod ? `<div class="dkpi-pills">${[
            ['day', 'اليوم'], ['week', 'أسبوع'], ['10d', '10 أيام'], ['month', 'شهر'], ['3m', '3 شهور'], ['6m', '6 شهور'], ['9m', '9 شهور'], ['year', 'سنة'], ['all', 'الكل']
        ].map(([k, lbl]) => `<button type="button" class="dkpi-pill ${curState.period === k ? 'active' : ''}" onclick="window._setDkpiPeriod('${k}')">${lbl}</button>`).join('')}</div>` : '';

        const roleHtml = (m.rolePills && m.rolePills.length) ? `<div class="dkpi-pills">${
            m.rolePills.map(([k, lbl]) => `<button type="button" class="dkpi-pill ${(curState.roleFilter || 'all') === k ? 'active' : ''}" onclick="window._setDkpiRole('${k}')">${lbl}</button>`).join('')
        }</div>` : '';

        const summaryHtml = (m.summary && m.summary.length)
            ? `<div class="dkpi-summary-row">${m.summary.map(s => `<div class="dkpi-sum-card"><span class="dkpi-sum-lbl">${s.lbl}</span><strong class="dkpi-sum-val">${s.val}</strong></div>`).join('')}</div>`
            : '';

        const bodyHtml = filtered.length
            ? `<table class="dkpi-tbl"><thead><tr>${m.headers.map(h => `<th>${h}</th>`).join('')}</tr></thead><tbody>${
                filtered.map((r, idx) => `<tr><td>${idx + 1}</td>${r.cells.map(c => `<td>${c}</td>`).join('')}</tr>`).join('')
            }</tbody></table>`
            : `<div class="dkpi-empty">لا توجد سجلات مطابقة حالياً (0).</div>`;

        const prevScroll = ov.querySelector('.dkpi-box')?.scrollTop || 0;
        ov.innerHTML = `<button type="button" class="dkpi-fab-close" onclick="document.getElementById('dkpi-overlay').style.display='none'" title="إغلاق (Esc)">✕ إغلاق</button>
        <div class="dkpi-box"><div class="dkpi-inner">
            <div class="dkpi-hdr">
                <h3 class="dkpi-title">${m.title} <span class="dkpi-count-pill">${filtered.length} سجل</span></h3>
                <div class="dkpi-hdr-acts">
                    <button type="button" class="dkpi-btn dkpi-btn-cur" onclick="window._toggleDkpiCurrency()">${curState.usdOnly ? '💵 عرض بالجنيه ⇄' : '💲 عرض بالدولار ⇄'}</button>
                    <button type="button" class="dkpi-btn dkpi-btn-print" onclick="window._printDkpiModal()">🖨️ طباعة</button>
                    <button type="button" class="dkpi-btn dkpi-btn-close" onclick="document.getElementById('dkpi-overlay').style.display='none'">✕ إغلاق</button>
                </div>
            </div>
            <div class="dkpi-toolbar">
                <input type="text" id="dkpi-search-input" class="dkpi-search" value="${esc(curState.query)}" oninput="window._setDkpiSearch(this.value)" placeholder="🔍 بحث بالاسم أو الرقم أو الحالة (دائن / مدين / مزدوج)...">
                ${periodHtml}${roleHtml}
            </div>
            ${summaryHtml}
            <div class="dkpi-body">${bodyHtml}</div>
            <div class="dkpi-footer">
                <span class="dkpi-tot-lbl">Σ ${m.totalLabel} (${filtered.length} سجل):</span>
                <div class="dkpi-tot-vals">
                    <strong class="dkpi-tot-main">${curState.usdOnly ? fmtUsd(grand, m.usd) : fmtSdg(grand)}</strong>
                    <span class="dkpi-tot-sub">(${curState.usdOnly ? fmtSdg(grand) : '≈ ' + fmtUsd(grand, m.usd)})</span>
                </div>
            </div>
        </div></div>`;
        ov.style.display = 'flex';
        const newBx = ov.querySelector('.dkpi-box');
        if (newBx && curState._keepScroll) newBx.scrollTop = prevScroll;
        curState._keepScroll = false;
        const inp = document.getElementById('dkpi-search-input');
        if (inp && curState.query) { inp.focus(); inp.setSelectionRange(inp.value.length, inp.value.length); }
    }

    w.openExecutiveKpiModal = function (type) {
        const idxMap = ['day', 'week', '10d', 'month', '3m', '6m', '9m', 'year'];
        const activeP = idxMap[typeof w._execSumPeriodIdx === 'number' ? w._execSumPeriodIdx : 0] || 'day';
        curState = { type: type || 'ar', query: '', period: activeP, roleFilter: 'all', usdOnly: !!(w.displayUSD) };
        renderModal();
    };
    w._setDkpiSearch = function (val) { curState.query = val || ''; renderModal(); };
    w._setDkpiPeriod = function (p) { curState.period = p || 'all'; renderModal(); };
    w._setDkpiRole = function (r) { curState.roleFilter = r || 'all'; renderModal(); };
    w._toggleDkpiCurrency = function () { curState.usdOnly = !curState.usdOnly; curState._keepScroll = true; renderModal(); };
    w._printDkpiModal = function () {
        const box = document.querySelector('#dkpi-overlay .dkpi-box');
        if (!box) return;
        const pw = w.open('', '_blank', 'width=960,height=720');
        if (!pw) return;
        pw.document.write(`<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><title>كشف تفصيلي</title><style>body{font-family:'Cairo','Tajawal',sans-serif;padding:20px;color:#000;}table{width:100%;border-collapse:collapse;margin-top:12px;}th,td{border:1px solid #999;padding:8px 10px;text-align:right;font-size:13px;}th{background:#f1f5f9;font-weight:900;}.dkpi-hdr-acts,.dkpi-toolbar,.dkpi-wa-btn{display:none!important;}.dkpi-footer{margin-top:14px;padding:12px;border:2px solid #000;display:flex;justify-content:space-between;font-weight:900;font-size:16px;}</style></head><body>${box.innerHTML}</body></html>`);
        pw.document.close();
        setTimeout(() => { pw.print(); }, 250);
    };

    // Route legacy debt_aging calls smoothly to the new dynamic modal
    const origOpen = w.openFullCardModal;
    w.openFullCardModal = function (section) {
        if (section === 'debt_aging' || section === 'debt') {
            const isSup = String(w._lastDebtMode || '').includes('supp');
            return w.openExecutiveKpiModal(isSup ? 'ap' : 'ar');
        }
        if (section === 'partners') {
            return w.openExecutiveKpiModal(w._partnersGroupMode === 'supp' ? 'ap' : 'ar');
        }
        if (section === 'vaults') return w.openExecutiveKpiModal('liquidity');
        if (section === 'items') return w.openExecutiveKpiModal('market_val');
        if (typeof origOpen === 'function') return origOpen(section);
    };
})(window);
