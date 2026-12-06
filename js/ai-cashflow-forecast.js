/* محرك التنبؤ بالتدفق النقدي 90 يوماً + رصد الاختناقات (يعمل محلياً على بيانات الشركة الحالية فقط) */
(function () {
    const FAKE_SEED_ACCS = new Set(['1234567', '2345678', '3456789', '4567890', '5678901', '6789012']);
    const DAY = 86400000;
    const num = (v) => { const n = parseFloat(String(v ?? '').replace(/,/g, '')); return isFinite(n) ? n : 0; };
    const rd = (k) => {
        try {
            const tk = typeof window.getTenantKey === 'function' ? window.getTenantKey(k) : k;
            const raw = localStorage.getItem(tk) || (tk !== k ? '[]' : localStorage.getItem(k)) || '[]';
            const a = JSON.parse(raw);
            return (Array.isArray(a) ? a : Object.values(a || {})).filter(x => x && !x.deleted && !x.isDeleted && !x.is_deleted);
        } catch (e) { return []; }
    };
    const dOf = (x) => { const t = new Date(x?.date || x?.invoiceDate || x?.createdAt || '').getTime(); return isNaN(t) ? null : t; };
    const invTotal = (x) => num(x.grandTotal ?? x.totalAmount ?? x.total ?? x.netTotal ?? x.amount);
    const isMyRealBank = (b) => {
        const id = String(b.id || '');
        if (!id || id === 'bank-group' || b.isInactive) return false;
        if (/^bank-00[1-6]$/i.test(id) && FAKE_SEED_ACCS.has(String(b.accountNumber || ''))) return false;
        return String(b.type || '').toLowerCase() !== 'safe';
    };
    const chequeDir = (c) => {
        const s = [c.type, c.direction, c.checkType, c.chequeType, c.kind, c.category].map(v => String(v || '').toLowerCase()).join(' ');
        if (/pay|out|issued|صادر|مدفوع|لنا عليه|علينا/.test(s)) return -1;
        if (/rec|in|incoming|وارد|مقبوض|تحصيل/.test(s)) return 1;
        if (/^supp-/i.test(String(c.toAccount || c.partyId || ''))) return -1;
        return 1;
    };
    const chequeOpen = (c) => !/(محصل|مصروف|paid|cleared|collected|مرتجع|مرتد|bounced|rejected|ملغ|cancel)/i.test(String(c.status || ''));

    function compute(opts = {}) {
        const horizon = opts.horizon || 90, now = Date.now(), from = now - 90 * DAY;
        const safes = rd('erp_safes_v1'), banks = rd('erp_banks_v1');
        let cashSafes = 0, cashBanks = 0;
        safes.forEach(s => { cashSafes += num(s.currentBalance ?? s.balance ?? s.openingBalance); });
        banks.forEach(b => {
            const v = num(b.currentBalance ?? b.balance ?? b.openingBalance);
            if (String(b.type || '').toLowerCase() === 'safe') cashSafes += v; else if (isMyRealBank(b)) cashBanks += v;
        });
        const opening = cashSafes + cashBanks;

        const sales = rd('erp_sales_invoices_v1').filter(x => !x.wasSplit);
        const purch = rd('erp_purchase_invoices_v1');
        let s90 = 0, p90 = 0, sDays = new Set(), firstTs = now;
        sales.forEach(x => { const t = dOf(x); if (t && t >= from && t <= now) { s90 += invTotal(x); sDays.add(new Date(t).toDateString()); firstTs = Math.min(firstTs, t); } });
        purch.forEach(x => { const t = dOf(x); if (t && t >= from && t <= now) { p90 += invTotal(x); firstTs = Math.min(firstTs, t); } });
        const spanDays = Math.max(14, Math.round((now - firstTs) / DAY) || 90);
        const growth = Math.max(-0.3, Math.min(0.3, num(opts.monthlyGrowth)));
        const dIn = s90 / spanDays, dOut = p90 / spanDays;

        const events = [];
        rd('erp_checks_v1').forEach(c => {
            if (!chequeOpen(c)) return;
            const t = new Date(c.dueDate || c.due_date || c.checkDate || '').getTime();
            if (isNaN(t)) return;
            const dd = Math.max(0, Math.floor((t - now) / DAY));
            if (dd > horizon) return;
            const amt = num(c.amount ?? c.value);
            if (amt > 0) events.push({ day: dd, amt: amt * chequeDir(c), label: `شيك ${c.checkNo || c.chequeNo || c.number || ''} ${c.partyName || c.customerName || c.supplierName || c.bankName || ''}`.trim(), date: new Date(t).toISOString().slice(0, 10) });
        });

        const series = [];
        let bal = opening, minBal = opening, minDay = 0, firstNeg = -1;
        for (let d = 1; d <= horizon; d++) {
            const g = Math.pow(1 + growth, d / 30);
            bal += dIn * g - dOut * g;
            events.filter(e => e.day === d || (d === 1 && e.day === 0)).forEach(e => { bal += e.amt; });
            series.push(Math.round(bal));
            if (bal < minBal) { minBal = bal; minDay = d; }
            if (firstNeg < 0 && bal < 0) firstNeg = d;
        }
        const buffer = dOut * 14;
        const risk = firstNeg > 0 ? 'red' : (minBal < buffer ? 'amber' : 'green');
        const dateAt = (d) => new Date(now + d * DAY).toISOString().slice(0, 10);
        return {
            opening, cashSafes, cashBanks, dIn, dOut, spanDays, growth, events: events.sort((a, b) => a.day - b.day),
            series, minBal, minDay, minDate: dateAt(minDay), firstNeg, firstNegDate: firstNeg > 0 ? dateAt(firstNeg) : '',
            b30: series[29] ?? bal, b60: series[59] ?? bal, b90: series[89] ?? bal, buffer, risk, dateAt
        };
    }

    let chart = null;
    function render(boxId, opts = {}) {
        const box = document.getElementById(boxId);
        if (!box) return null;
        const r = compute(opts), f = (n) => Math.round(n).toLocaleString('en-US'), cur = opts.currency || 'SDG';
        const col = { red: '#ef4444', amber: '#f59e0b', green: '#10b981' }[r.risk];
        const msg = r.risk === 'red' ? `🚨 اختناق نقدي متوقع بتاريخ ${r.firstNegDate} (بعد ${r.firstNeg} يوماً) — الرصيد سيصبح سالباً`
            : r.risk === 'amber' ? `⚠️ السيولة ستنخفض إلى ${f(r.minBal)} ${cur} بتاريخ ${r.minDate} — أقل من هامش الأمان (${f(r.buffer)} = 14 يوم مدفوعات)`
            : `✅ لا اختناق متوقع خلال 90 يوماً — أدنى رصيد ${f(r.minBal)} ${cur} بتاريخ ${r.minDate}`;
        const evRows = r.events.slice(0, 8).map(e => `<tr><td>${e.date}</td><td>${e.label || 'شيك'}</td><td style="color:${e.amt < 0 ? '#ef4444' : '#10b981'};font-weight:900;">${e.amt < 0 ? '▼ ' : '▲ '}${f(Math.abs(e.amt))}</td></tr>`).join('') || '<tr><td colspan="3" style="opacity:.7;">لا توجد شيكات مفتوحة مستحقة خلال 90 يوماً</td></tr>';
        box.innerHTML = `
            <div style="border:2px solid ${col};border-radius:12px;padding:10px 14px;margin-bottom:10px;font-weight:900;color:${col};background:rgba(0,0,0,.12);">${msg}</div>
            <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-bottom:10px;">
                ${[['السيولة الآن (خزن + بنوكي)', r.opening], ['بعد 30 يوماً', r.b30], ['بعد 60 يوماً', r.b60], ['بعد 90 يوماً', r.b90]].map(([l, v]) => `<div style="border:1px solid rgba(148,163,184,.35);border-radius:10px;padding:8px;text-align:center;"><div style="font-size:.78rem;opacity:.85;font-weight:800;">${l}</div><div style="font-size:1.2rem;font-weight:900;color:${v < 0 ? '#ef4444' : 'inherit'};">${f(v)}</div></div>`).join('')}
            </div>
            <div style="height:220px;position:relative;margin-bottom:10px;"><canvas id="${boxId}-chart"></canvas></div>
            <table style="width:100%;font-size:.82rem;"><thead><tr><th>الاستحقاق</th><th>الشيك</th><th>الأثر</th></tr></thead><tbody>${evRows}</tbody></table>
            <div style="font-size:.74rem;opacity:.8;margin-top:8px;line-height:1.6;">الافتراضات: متوسط تحصيل يومي ${f(r.dIn)} ومتوسط سداد يومي ${f(r.dOut)} (من آخر ${r.spanDays} يوماً من فواتير المبيعات والمشتريات)، اتجاه شهري ${Math.round(r.growth * 100)}%، الشيكات المفتوحة في تواريخ استحقاقها، والبنوك من بطاقة بنوكك فقط.</div>`;
        const cv = document.getElementById(boxId + '-chart');
        if (cv && typeof Chart !== 'undefined') {
            if (chart) chart.destroy();
            chart = new Chart(cv.getContext('2d'), {
                type: 'line',
                data: { labels: r.series.map((_, i) => r.dateAt(i + 1).slice(5)), datasets: [
                    { label: 'الرصيد النقدي المتوقع', data: r.series, borderColor: col, backgroundColor: 'rgba(56,189,248,.08)', borderWidth: 2.5, pointRadius: 0, tension: .3, fill: true },
                    { label: 'هامش الأمان', data: r.series.map(() => Math.round(r.buffer)), borderColor: '#f59e0b', borderDash: [6, 4], borderWidth: 1.5, pointRadius: 0 },
                    { label: 'صفر', data: r.series.map(() => 0), borderColor: '#ef4444', borderWidth: 1, pointRadius: 0 }
                ] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { labels: { font: { family: 'Cairo', size: 11 } } } }, scales: { x: { ticks: { maxTicksLimit: 10 } } } }
            });
        }
        if (r.risk === 'red' && typeof window.showToast === 'function' && !sessionStorage.getItem('mg_cf_alert_' + r.firstNegDate)) {
            sessionStorage.setItem('mg_cf_alert_' + r.firstNegDate, '1');
            window.showToast(msg, 'error');
        }
        return r;
    }
    window.MagaiesCashForecast = { compute, render };
})();
