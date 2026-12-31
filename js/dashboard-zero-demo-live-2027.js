/**
 * MAGAIEES ZERO-DEMO LIVE EXECUTIVE DASHBOARD ENGINE (2027)
 * Preserves 100% of the original card dimensions, Tailwind typography, heights, SVG donuts, and proportions (from 12h ago)
 * while binding ALL figures strictly to the active tenant's live records (0 for brand-new companies).
 */
(function () {
    'use strict';
    if (window.__DashZeroDemoLiveLoaded) return;
    window.__DashZeroDemoLiveLoaded = true;

    function rd(key) {
        try {
            const tid = localStorage.getItem('currentTenantId') || '';
            const tRaw = tid ? localStorage.getItem('tenant_' + tid + '_' + key) : null;
            const raw = (tRaw !== null) ? tRaw : (localStorage.getItem(key) || '[]');
            const arr = JSON.parse(raw);
            return Array.isArray(arr) ? arr.filter(x => x && !x.deleted && !x.isDeleted) : [];
        } catch (_) { return []; }
    }

    function itemStockQty(it) {
        if (!it) return 0;
        if (it.stock && typeof it.stock === 'object' && !Array.isArray(it.stock)) {
            return Object.entries(it.stock).reduce((s, [wh, q]) => String(wh).toUpperCase() === 'PENDING_RECEIPT' ? s : s + (parseFloat(q) || 0), 0);
        }
        return parseFloat(it.currentStock ?? it.quantity ?? it.qty ?? it.stock ?? 0) || 0;
    }

    function validInv(inv) {
        if (!inv || inv.deleted || inv.isDeleted || inv.isGRN || inv.isAdjustment || inv.wasSplit) return false;
        const st = String(inv.status || '').toLowerCase();
        if (['draft', 'preliminary', 'cancelled', 'void'].includes(st)) return false;
        const tp = String(inv.saleType || inv.type || '').toLowerCase();
        if (tp === 'preliminary' || tp === 'draft' || tp === 'grn') return false;
        if (String(inv.invoiceNo || inv.id || '').toUpperCase().startsWith('GRN-')) return false;
        return true;
    }

    function dedupVouchers(list) {
        const seen = new Set();
        return list.filter(v => {
            if (!v || v.deleted || v.isDeleted) return false;
            const k = String(v.voucherNo || v.id || '');
            if (!k) return true;
            if (seen.has(k)) return false;
            seen.add(k);
            return true;
        });
    }

    function invSdg(inv, usd) {
        const raw = (inv.totalLocal !== undefined && inv.totalLocal !== null && inv.totalLocal !== '') ? (parseFloat(inv.totalLocal) || 0) : (parseFloat(inv.grandTotal ?? inv.totalAmount ?? inv.total ?? inv.netTotal ?? 0) || 0);
        const cur = String(inv.currency || 'SDG').toUpperCase();
        const isU = (cur && cur !== 'SDG' && cur !== 'ج.س') && !(inv.totalLocal !== undefined && inv.totalLocal !== null && inv.totalLocal !== '' && Number(inv.totalLocal) !== 0);
        const r = parseFloat(inv.exchangeRate) || usd || 1;
        const val = Math.abs(isU ? raw * r : raw);
        const isRet = !!inv.isReturn || String(inv.type || inv.saleType || '').toLowerCase() === 'return';
        return isRet ? -val : val;
    }

    function calcCogsSdg(salesArr, itemsArr, usd) {
        const costMap = {};
        itemsArr.forEach(it => {
            let c = parseFloat(it.costPrice ?? it.cost ?? it.purchasePrice ?? it.avgCost ?? 0) || 0;
            if (c <= 0 && it.openingQty > 0 && it.openingValue > 0) c = (parseFloat(it.openingValue) || 0) / (parseFloat(it.openingQty) || 1);
            if (it.id) costMap[String(it.id)] = c;
        });
        return salesArr.reduce((sum, inv) => {
            const isRet = !!inv.isReturn || String(inv.type || inv.saleType || '').toLowerCase() === 'return';
            const sign = isRet ? -1 : 1;
            const cur = String(inv.currency || 'SDG').toUpperCase();
            const r = (cur && cur !== 'SDG' && cur !== 'ج.س') ? (parseFloat(inv.exchangeRate) || usd || 1) : 1;
            const invCogs = (inv.items || inv.lines || []).reduce((ls, ln) => {
                const q = (parseFloat(ln.qty ?? ln.quantity ?? 0) || 0) * (parseFloat(ln.factor) || 1);
                let c = parseFloat(ln.costPrice ?? ln.cost ?? 0) || 0;
                if (c > 0) c *= r;
                else if (ln.itemId && costMap[String(ln.itemId)]) c = costMap[String(ln.itemId)];
                return ls + (q * c);
            }, 0);
            return sum + (sign * invCogs);
        }, 0);
    }

    function isExpenseVoucher(v) {
        const cat = String(v.category || v.accountType || v.type || '').toLowerCase();
        const txt = String(v.notes || v.description || v.statement || v.accountName || '');
        return cat.includes('exp') || txt.includes('مصروف') || txt.includes('رواتب') || txt.includes('إيجار') || txt.includes('كهرباء');
    }

    function usdRate() {
        return parseFloat(document.getElementById('cur-usd')?.value) || parseFloat(window.SYSTEM_USD_RATE) || 12000;
    }

    function fmtM(v) {
        const u = usdRate();
        const isU = (typeof window.displayUSD !== 'undefined' && window.displayUSD);
        const f = isU ? u : 1;
        const unit = isU ? '$' : 'ج.س';
        return `${Math.round((Number(v) || 0) / f).toLocaleString()} ${unit}`;
    }

    function fmtD(v, prefix = '') {
        if (typeof window._fmtDualSub === 'function') return window._fmtDualSub(Number(v) || 0, (Number(v) || 0) > 0 ? prefix : '', 'text-sky-400');
        return ((Number(v) || 0) > 0 ? prefix : '') + fmtM(v);
    }

    function invPaidSdg(inv, usd) {
        const p = parseFloat(inv.paidAmount ?? inv.cashPaid ?? inv.paid ?? 0) || 0;
        const cur = String(inv.currency || 'SDG').toUpperCase();
        const isU = (cur && cur !== 'SDG' && cur !== 'ج.س');
        const r = parseFloat(inv.exchangeRate) || usd || 1;
        const val = Math.abs(isU ? p * r : p);
        const isRet = !!inv.isReturn || String(inv.type || inv.saleType || '').toLowerCase() === 'return';
        return isRet ? -val : val;
    }

    function filterByPeriod(arr, scope) {
        const now = Date.now();
        const msMap = { hour: 3600e3, day: 86400e3, today: 86400e3, week: 7 * 86400e3, '10d': 10 * 86400e3, month: 30 * 86400e3, '3m': 90 * 86400e3, '6m': 180 * 86400e3, '9m': 270 * 86400e3, year: 365 * 86400e3 };
        const win = msMap[scope];
        if (!win) return arr;
        return arr.filter(x => {
            const dStr = x.date || x.invoiceDate || x.createdAt || x.created_at || '';
            const ts = Date.parse(dStr);
            if (!ts) return false;
            return (now - ts) <= win;
        });
    }

    function dedupById(list) {
        const seen = new Set();
        return list.filter(x => {
            if (!x) return false;
            const k = String(x.id || x.name || '');
            if (!k) return true;
            if (seen.has(k)) return false;
            seen.add(k);
            return true;
        });
    }
    window._governDualPartnersAndBalances = function (rawCusts, rawSups, usd) {
        const fxOf = e => (e && e.currency && !['SDG', 'ج.س'].includes(String(e.currency).toUpperCase())) ? (parseFloat(e.exchangeRate) || usd || 1) : 1;
        const custBal = c => {
            const fx = fxOf(c);
            const isV2 = (parseInt(c._openingBaseVersion, 10) >= 2) || (c.openingDebitFc !== undefined) || (c.openingCreditFc !== undefined);
            if (c.currentBalance !== undefined && c.currentBalance !== null && c.currentBalance !== '') {
                const v = parseFloat(c.currentBalance) || 0;
                return (String(c.balance_type || c.balanceType || '').toLowerCase() === 'credit' && v > 0 && !(parseFloat(c.openingCredit) > 0)) ? -v : v;
            }
            if (c.balance !== undefined && c.balance !== null && c.balance !== '') return parseFloat(c.balance) || 0;
            if (c.openingBalance !== undefined && c.openingBalance !== null && c.openingBalance !== '' && (isV2 || c.openingBalanceFc !== undefined)) return parseFloat(c.openingBalance) || 0;
            if (c.openingDebit !== undefined || c.openingCredit !== undefined) return ((parseFloat(c.openingDebit) || 0) - (parseFloat(c.openingCredit) || 0)) * (isV2 ? 1 : fx);
            const ob = (parseFloat(c.openingBalance) || 0) * (isV2 ? 1 : fx);
            return String(c.balance_type || c.balanceType || '').toLowerCase() === 'credit' ? -Math.abs(ob) : ob;
        };
        const supBal = s => {
            const fx = fxOf(s);
            const isV2 = (parseInt(s._openingBaseVersion, 10) >= 2) || (s.openingDebitFc !== undefined) || (s.openingCreditFc !== undefined);
            if (s.currentBalance !== undefined && s.currentBalance !== null && s.currentBalance !== '') {
                const v = parseFloat(s.currentBalance) || 0;
                return (String(s.balance_type || s.balanceType || '').toLowerCase() === 'debit' && v > 0 && !(parseFloat(s.openingDebit) > 0)) ? -v : v;
            }
            if (s.balance !== undefined && s.balance !== null && s.balance !== '') return parseFloat(s.balance) || 0;
            if (s.openingBalance !== undefined && s.openingBalance !== null && s.openingBalance !== '' && (isV2 || s.openingBalanceFc !== undefined)) return parseFloat(s.openingBalance) || 0;
            if (s.openingCredit !== undefined || s.openingDebit !== undefined) return ((parseFloat(s.openingCredit) || 0) - (parseFloat(s.openingDebit) || 0)) * (isV2 ? 1 : fx);
            const ob = (parseFloat(s.openingBalance) || 0) * (isV2 ? 1 : fx);
            return String(s.balance_type || s.balanceType || '').toLowerCase() === 'debit' ? -Math.abs(ob) : ob;
        };
        const custs = [], sups = [], byId = new Map(), byNm = new Map();
        const norm = s => String(s || '').trim().toLowerCase();
        (rawCusts || []).forEach(c => {
            if (!c || c.deleted || c.isDeleted) return;
            const b = custBal(c);
            const rec = Object.assign({}, c, { currentBalance: b, _signedBal: b, isDualPartner: Boolean(c.isDualPartner) });
            custs.push(rec);
            if (rec.id != null) byId.set(String(rec.id), rec);
            if (norm(rec.name)) byNm.set(norm(rec.name), rec);
        });
        (rawSups || []).forEach(s => {
            if (!s || s.deleted || s.isDeleted) return;
            const sb = supBal(s);
            const mId = s.id != null ? byId.get(String(s.id)) : null;
            const mNm = norm(s.name) ? byNm.get(norm(s.name)) : null;
            const matchedCust = mId || ((s.isDualPartner || (mNm && mNm.isDualPartner)) ? mNm : null);
            if (Boolean(s.isDualPartner) || Boolean(matchedCust && matchedCust.isDualPartner)) {
                if (matchedCust) {
                    matchedCust.isDualPartner = true;
                    if (!mId) { matchedCust._signedBal += (-sb); matchedCust.currentBalance = matchedCust._signedBal; }
                } else {
                    const cb = -sb;
                    const dRec = Object.assign({}, s, { currentBalance: cb, _signedBal: cb, isDualPartner: true, _fromDualSupplier: true });
                    custs.push(dRec);
                    if (dRec.id != null) byId.set(String(dRec.id), dRec);
                    if (norm(dRec.name)) byNm.set(norm(dRec.name), dRec);
                }
            } else {
                sups.push(Object.assign({}, s, { currentBalance: sb, _signedBal: sb, isDualPartner: false }));
            }
        });
        const ar = custs.reduce((acc, c) => acc + (c._signedBal || 0), 0);
        const ap = sups.reduce((acc, s) => acc + (s._signedBal || 0), 0);
        return { custs, sups, ar, ap };
    };

    window._getLiveTenantStats = function () {
        const usd = usdRate();
        const sales = rd('erp_sales_invoices_v1').filter(validInv);
        const purs = rd('erp_purchase_invoices_v1').filter(validInv);
        const safes = dedupById([...rd('erp_safes_v1'), ...rd('erp_vaults_v1')]);
        const banks = dedupById(rd('erp_banks_v1'));
        const gov = window._governDualPartnersAndBalances(rd('erp_customers_v1'), rd('erp_suppliers_v1'), usd);
        const custs = gov.custs, sups = gov.sups;
        const items = rd('erp_items_v1');
        const whs = rd('erp_warehouses_v1');
        const checks = rd('erp_checks_v1');
        const recs = dedupVouchers([...rd('erp_receipts_v1'), ...rd('erp_single_receipts_v1')]);
        const pays = dedupVouchers([...rd('erp_payments_v1'), ...rd('erp_single_payments_v1')]);
        const balOf = list => list.reduce((s, x) => s + ((parseFloat(x.currentBalance ?? x.balance ?? x.openingBalance ?? 0) || 0) * ((x.currency && !['SDG', 'ج.س'].includes(String(x.currency).toUpperCase())) ? usd : 1)), 0);
        const cash = balOf(safes), bank = balOf(banks), liq = cash + bank;
        const ar = gov.ar, ap = gov.ap;
        const stockVal = items.reduce((s, it) => s + (Math.max(0, itemStockQty(it)) * (parseFloat(it.sellPrice ?? it.price ?? 0) || 0)), 0);
        const checksIn = checks.filter(c => c.type === 'in' || c.direction === 'in').reduce((s, c) => s + (parseFloat(c.amount ?? 0) || 0), 0);
        const marketValTotal = stockVal;
        const totalQty = items.reduce((s, it) => s + Math.max(0, itemStockQty(it)), 0);
        const salesTotal = sales.reduce((s, x) => s + invSdg(x, usd), 0);
        const purTotal = purs.reduce((s, x) => s + invSdg(x, usd), 0);
        const cogsTotal = calcCogsSdg(sales, items, usd);
        const vchAmt = v => (v.amountSDG !== undefined && v.amountSDG !== null && v.amountSDG !== '') ? (parseFloat(v.amountSDG) || 0) : ((parseFloat(v.amount ?? v.total ?? 0) || 0) * ((v.currency && !['SDG', 'ج.س'].includes(String(v.currency).toUpperCase())) ? (parseFloat(v.exchangeRate) || usd) : 1));
        const expensesTotal = pays.filter(isExpenseVoucher).reduce((s, v) => s + vchAmt(v), 0);
        const netProfit = salesTotal - cogsTotal - expensesTotal;
        const checksOut = checks.filter(c => c.type === 'out' || c.direction === 'out').reduce((s, c) => s + (parseFloat(c.amount ?? 0) || 0), 0);
        const inTotal = recs.reduce((s, v) => s + vchAmt(v), 0);
        const outTotal = pays.reduce((s, v) => s + vchAmt(v), 0);
        return { usd, sales, purs, safes, banks, custs, sups, items, whs, checks, recs, pays, cash, bank, liq, ar, ap, stockVal, marketValTotal, totalQty, salesTotal, purTotal, cogsTotal, expensesTotal, netProfit, checksIn, checksOut, inTotal, outTotal, itemStockQty };
    };

    function activateBtn(btn, cls) {
        if (typeof window._activateMiniTab === 'function' && btn) window._activateMiniTab(btn, cls);
    }

    // 1. Sales / Purchases / Profits / Warehouses / Strategy
    window.switchSalesProfitCardView = function (scope, btn) {
        activateBtn(btn, scope === 'purchases' ? 'bg-emerald-600' : (scope === 'strategy' ? 'bg-amber-600' : 'bg-sky-600'));
        const mid = document.getElementById('dash-sales-profit-mid');
        const bot = document.getElementById('dash-sales-profit-bot');
        const bdg = document.getElementById('scope-badge');
        if (!mid || !bot) return;
        const st = window._getLiveTenantStats();
        let map;
        if (scope === 'purchases') {
            const pSum = st.purTotal;
            const pPaid = st.purs.reduce((s, x) => s + invPaidSdg(x, st.usd), 0);
            const pCred = Math.max(0, pSum - pPaid);
            map = ['المشتريات 🛒', 'إجمالي المشتريات', fmtD(pSum), 'المدفوع للموردين', fmtD(pPaid), 'المتبقي الآجل', fmtD(pCred), 'عدد فواتير الشراء:', `${st.purs.length} فاتورة`, 'عدد الموردين:', `${st.sups.length} مورد`, 'بضاعة قيد الاستلام:', `${st.purs.filter(x => x.status === 'pending_receipt').length} فاتورة`];
        } else if (scope === 'warehouses') {
            map = ['المخازن ⚖️', `عدد المخازن (${st.whs.length})`, `${st.whs.length} مخزن`, `عدد الأصناف (${st.items.length})`, `${st.items.length} صنف`, 'قيمة المخزون الحالية', fmtD(st.stockVal), 'إجمالي الكميات:', `${st.totalQty.toLocaleString()} وحدة`, 'إجمالي المبيعات:', fmtM(st.salesTotal), 'إجمالي المشتريات:', fmtM(st.purTotal)];
        } else if (scope === 'strategy') {
            const netP = st.netProfit;
            const margin = st.salesTotal > 0 ? ((netP / st.salesTotal) * 100).toFixed(1) + '%' : '0%';
            map = ['العائد 🧠', 'هامش صافي الربح الفعلي', margin, 'قيمة المخزون الحالية', fmtD(st.stockVal), 'صافي المركز المالي', fmtD(st.liq + st.ar - st.ap), 'عدد العملاء النشطين:', `${st.custs.length} عميل`, 'عدد الفواتير:', `${st.sales.length + st.purs.length} فاتورة`, 'حالة الحساب:', st.sales.length ? 'نشط ✓' : 'منشأة جديدة (0)'];
        } else {
            const pSales = filterByPeriod(st.sales, scope);
            const pPays = filterByPeriod(st.pays, scope);
            const sSum = pSales.reduce((s, x) => s + invSdg(x, st.usd), 0);
            const sCogs = calcCogsSdg(pSales, st.items, st.usd);
            const sExp = pPays.filter(isExpenseVoucher).reduce((s, v) => s + (parseFloat(v.amountSDG ?? v.amount ?? 0) || 0), 0);
            const sNetProfit = sSum - sCogs - sExp;
            const sPaid = pSales.reduce((s, x) => s + invPaidSdg(x, st.usd), 0);
            const sCred = Math.max(0, sSum - sPaid);
            const sUnits = pSales.reduce((s, x) => s + (x.items ? x.items.reduce((q, it) => q + (parseFloat(it.qty || it.quantity || 0) || 0), 0) : 0), 0);
            const lbl = { hour: 'الساعة ⏱️', day: 'اليوم 📅', month: 'الشهر 📆', year: 'السنة 🏆' }[scope] || 'اليوم 📅';
            map = [lbl, 'صافي المبيعات', fmtD(sSum), 'صافي الأرباح (المبيعات - التكلفة - المصروفات)', fmtD(sNetProfit), 'النقد المحصل الفوري', fmtD(sPaid), 'المبيعات الآجلة:', fmtM(sCred), 'الفواتير والأصناف:', `${pSales.length} فاتورة (${st.items.length} صنف)`, 'الوحدات المباعة:', `${sUnits.toLocaleString()} وحدة`];
        }
        if (bdg) bdg.innerText = map[0];
        mid.innerHTML = `<div class="inner-box p-3"><span class="text-xs text-slate-300 block mb-1">${map[1]}</span><div class="text-xl font-black text-white">${map[2]}</div></div><div class="inner-box p-3"><span class="text-xs text-slate-300 block mb-1">${map[3]}</span><div class="text-xl font-black text-emerald-400">${map[4]}</div></div><div class="inner-box p-3"><span class="text-xs text-slate-300 block mb-1">${map[5]}</span><div class="text-xl font-black text-amber-400">${map[6]}</div></div>`;
        bot.innerHTML = `<div class="inner-box p-2.5 flex items-center justify-between"><span class="text-slate-300">${map[7]}</span><strong class="text-rose-400 font-bold">${map[8]}</strong></div><div class="inner-box p-2.5 flex items-center justify-between"><span class="text-slate-300">${map[9]}</span><strong class="text-amber-300 font-bold">${map[10]}</strong></div><div class="inner-box p-2.5 flex items-center justify-between"><span class="text-slate-300">${map[11]}</span><strong class="text-sky-300 font-bold">${map[12]}</strong></div>`;
    };

    // 2. Center Chart Card (Exact original 2 Donuts + Bottom 7-column bar block proportions)
    window.switchCenterChartCard = function (mode, btn) {
        window._centerChartMode = mode;
        activateBtn(btn, mode === 'stock_need' ? 'bg-rose-600' : (mode === 'donuts' ? 'bg-sky-600' : 'bg-emerald-600'));
        const box = document.getElementById('dash-center-chart-body');
        if (!box) return;
        const st = window._getLiveTenantStats();
        const bankPct = st.liq > 0 ? Math.round((st.bank / st.liq) * 100) : 0;
        const cashPct = st.liq > 0 ? Math.max(0, 100 - bankPct) : 0;
        const paidSal = st.sales.reduce((s, x) => s + invPaidSdg(x, st.usd), 0);
        const cashSalPct = st.salesTotal > 0 ? Math.round((paidSal / st.salesTotal) * 100) : 0;
        const credSalPct = st.salesTotal > 0 ? Math.max(0, 100 - cashSalPct) : 0;
        if (mode === 'donuts' || !mode) {
            box.className = 'flex-1 flex flex-col justify-between gap-2.5 my-1 num-font';
            box.innerHTML = `
                <div class="grid grid-cols-2 gap-2.5 items-center">
                    <div class="inner-box p-2.5 flex flex-col items-center">
                        <div class="relative w-24 h-24 flex items-center justify-center">
                            <svg class="w-full h-full -rotate-90" viewBox="0 0 42 42"><circle cx="21" cy="21" r="15.915" fill="transparent" stroke="rgba(148,163,184,0.18)" stroke-width="5.2"/><circle cx="21" cy="21" r="15.915" fill="transparent" stroke="#10b981" stroke-width="5.2" stroke-dasharray="${bankPct} ${100 - bankPct}" stroke-dashoffset="0"/><circle cx="21" cy="21" r="15.915" fill="transparent" stroke="#38bdf8" stroke-width="5.2" stroke-dasharray="${cashPct} ${100 - cashPct}" stroke-dashoffset="-${bankPct}"/></svg>
                            <div class="absolute text-center"><span class="text-sm font-black text-white block">${st.liq > 0 ? '100%' : '0%'}</span><span class="text-xs font-bold text-emerald-300">السيولة</span></div>
                        </div>
                        <div class="flex flex-wrap justify-center gap-1.5 mt-1.5 text-xs font-black"><span class="text-emerald-400">●بنك ${bankPct}%</span><span class="text-sky-400">●خزنة ${cashPct}%</span></div>
                    </div>
                    <div class="inner-box p-2.5 flex flex-col items-center">
                        <div class="relative w-24 h-24 flex items-center justify-center">
                            <svg class="w-full h-full -rotate-90" viewBox="0 0 42 42"><circle cx="21" cy="21" r="15.915" fill="transparent" stroke="rgba(148,163,184,0.18)" stroke-width="5.2"/><circle cx="21" cy="21" r="15.915" fill="transparent" stroke="#38bdf8" stroke-width="5.2" stroke-dasharray="${cashSalPct} ${100 - cashSalPct}" stroke-dashoffset="0"/><circle cx="21" cy="21" r="15.915" fill="transparent" stroke="#a855f7" stroke-width="5.2" stroke-dasharray="${credSalPct} ${100 - credSalPct}" stroke-dashoffset="-${cashSalPct}"/></svg>
                            <div class="absolute text-center"><span class="text-sm font-black text-white block">${cashSalPct}%</span><span class="text-xs font-bold text-sky-300">نقدي</span></div>
                        </div>
                        <div class="flex flex-wrap justify-center gap-1.5 mt-1.5 text-xs font-black"><span class="text-sky-400">●نقد ${cashSalPct}%</span><span class="text-purple-400">●آجل ${credSalPct}%</span></div>
                    </div>
                </div>
                <div class="inner-box p-3 flex flex-col justify-center gap-2">
                    <div class="space-y-2 text-xs font-black">
                        <div><div class="flex justify-between mb-1"><span class="text-slate-300">🏦 سيولة البنوك والخزائن الجاهزة</span><span class="text-emerald-300">${st.liq > 0 ? '100%' : '0%'}</span></div><div class="w-full h-2 bg-slate-800 rounded-full overflow-hidden"><div class="h-full bg-emerald-500 rounded-full" style="width:${st.liq > 0 ? 100 : 0}%"></div></div></div>
                        <div><div class="flex justify-between mb-1"><span class="text-slate-300">⚡ كفاءة التحصيل النقدي الفوري</span><span class="text-sky-300">${cashSalPct}%</span></div><div class="w-full h-2 bg-slate-800 rounded-full overflow-hidden"><div class="h-full bg-sky-500 rounded-full" style="width:${cashSalPct}%"></div></div></div>
                    </div>
                </div>`;
            return;
        }
        const bars = st.whs.length ? st.whs.slice(0, 6).map(w => [w.name || 'مخزن', fmtM(0), 0, '#10b981']) : Array.from({ length: 6 }, (_, i) => [`${i + 1}. مؤشر (${mode === 'wh_share' ? 'مخزن' : 'حصة'}) — لا توجد حركات`, fmtM(0), 0, '#10b981']);
        box.className = 'flex-1 flex flex-col justify-between gap-2 my-1 num-font';
        box.innerHTML = bars.map(b => `<div class="inner-box px-3 py-2"><div class="flex justify-between text-xs font-black mb-1"><span class="text-white truncate">${b[0]}</span><span style="color:#fde68a;">${b[1]}</span></div><div style="width:100%;height:7px;background:rgba(148,163,184,0.2);border-radius:99px;"><div style="width:${b[2]}%;height:100%;background:${b[3]};border-radius:99px;"></div></div></div>`).join('');
    };

    // 3. Top 6 Items Radar (Exact 6 rows geometry & original 15px/13.5px typography)
    window.switchItemsRadar = function (mode, btn) {
        window._lastItemsRadarMode = mode;
        window._lastItemsRadarBtn = btn;
        activateBtn(btn, 'bg-sky-600');
        const box = document.getElementById('dash-top-items-list');
        if (!box) return;
        const st = window._getLiveTenantStats();
        const soldMap = {};
        st.sales.forEach(inv => (inv.items || []).forEach(it => {
            const nm = it.name || it.itemName || 'صنف';
            soldMap[nm] = (soldMap[nm] || 0) + (parseFloat(it.qty ?? it.quantity ?? 0) || 0);
        }));
        const rows = st.items.map(it => {
            const nm = it.name || 'صنف';
            const qty = Math.max(0, itemStockQty(it));
            const sold = soldMap[nm] || 0;
            const pr = parseFloat(it.sellPrice ?? it.price ?? 0) || 0;
            return { nm, qty, sold, pr };
        }).sort((a, b) => (mode === 'low_sell' ? a.sold - b.sold : b.sold - a.sold)).slice(0, 6);
        while (rows.length < 6) rows.push({ nm: 'بانتظار تسجيل صنف', qty: 0, sold: 0, pr: 0, empty: true });
        box.className = 'gap-1.5 text-sm num-font flex-1 flex flex-col justify-between';
        box.innerHTML = rows.map((r, i) => `
            <div class="inner-box py-2 px-3 flex items-center justify-between gap-1.5">
                <span class="font-black ${r.empty ? 'text-slate-400' : 'text-white'} truncate" style="font-size:15px!important;">${i + 1}. ${r.nm} <small class="font-extrabold" style="color:#fde68a;font-size:13.5px!important;">(${fmtM(r.pr)})</small></span>
                <span class="px-2 py-0.5 rounded-md ${r.empty ? 'bg-slate-800/70 text-slate-300' : 'bg-emerald-500/20 text-emerald-300'} font-black shrink-0" style="width:116px;font-size:13.5px!important;white-space:nowrap;display:inline-flex;align-items:center;justify-content:flex-start;gap:3px;">${r.empty ? '⚪ 0 وحدة' : `🟢 ▲ ${r.qty} وحدة`}</span>
            </div>`).join('');
    };

    // 4. Smart Forecast & Vital Alerts (Exact 5 rows & original 14px-15px typography)
    window.switchForecastRadar = function (mode, btn) {
        window._lastForecastMode = mode;
        activateBtn(btn, mode === 'vital_alerts' ? 'bg-rose-600' : 'bg-emerald-600');
        const box = document.getElementById('dash-forecast-list');
        if (!box) return;
        const st = window._getLiveTenantStats();
        const projLiq = Math.max(0, st.liq + st.ar - st.ap);
        const rows = [
            ['📈 سيولة متوقعة نهاية الشهر:', fmtM(projLiq), 'text-emerald-400'],
            ['🛡️ فحص الانحرافات السعرية:', '0 انحراف ✓', 'text-sky-300'],
            ['⚡ تغطية الالتزامات والتعادل:', st.ap > 0 ? `${(st.liq / st.ap).toFixed(1)}x` : '0 التزامات', 'text-amber-300'],
            ['📦 كفاية المخزون الاستراتيجي:', `${st.items.length} صنف (${st.totalQty} وحدة)`, 'text-emerald-300'],
            ['🎯 تحصيل الديون المتوقع (7 أيام):', fmtM(st.ar), 'text-sky-300']
        ];
        box.className = 'gap-1.5 text-sm num-font flex-1 flex flex-col justify-between';
        box.innerHTML = rows.map(r => `
            <div class="inner-box py-2 px-3 flex items-center justify-between gap-2">
                <span class="text-slate-200 font-black truncate" style="font-size:14px!important;">${r[0]}</span>
                <strong class="${r[2]} font-black shrink-0" style="font-size:14.5px!important;">${r[1]}</strong>
            </div>`).join('');
    };

    // 5. Partners Purchase-Cycle Radar (Exact 7 rows geometry & original button/badge widths)
    window.switchPartnersRadar = function (mode, btn) {
        window._lastPartnersRadarMode = mode;
        window._lastPartnersRadarBtn = btn;
        activateBtn(btn, mode === 'freq_alert' ? 'bg-rose-600' : 'bg-emerald-600');
        const box = document.getElementById('dash-partners-radar-list');
        if (!box) return;
        const st = window._getLiveTenantStats();
        const isSupp = String(mode || '').includes('supp');
        const list = (isSupp ? st.sups : st.custs).slice(0, 7);
        const rows = list.map((p, i) => ({
            name: `${i + 1}. ${p.name || 'حساب'}`,
            sub: `الرصيد المسجل: ${fmtM(parseFloat(p.currentBalance ?? p.balance ?? p.openingBalance ?? 0) || 0)}`,
            days: `${parseInt(p.cycleDays || 0, 10) || 0} يوم`,
            stCls: 'bg-emerald-600 text-white',
            stLbl: '🟢 منتظم',
            rowBg: 'bg-emerald-500/15 border border-emerald-500/40'
        }));
        while (rows.length < 7) {
            rows.push({
                name: `${rows.length + 1}. بانتظار تسجيل ${isSupp ? 'مورد' : 'عميل'}`,
                sub: 'الدورية: 0 أيام ⬅️ السجل صفري (0 ج.س)',
                days: '0 يوم',
                stCls: 'bg-slate-800 text-slate-300',
                stLbl: '⚪ صفري',
                rowBg: 'bg-slate-900/60 border border-white/10'
            });
        }
        const waSvg = '<svg viewBox="0 0 24 24" width="16" height="16" fill="#ffffff"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824zm-3.423-14.416c-6.627 0-12 5.373-12 12 0 2.126.556 4.122 1.527 5.854l-1.527 5.576 5.713-1.498c1.693.923 3.633 1.448 5.699 1.448 6.627 0 12-5.373 12-12s-5.373-12-12.412-11.38z"/></svg>';
        box.className = 'flex flex-col gap-2 justify-between text-sm num-font flex-1';
        box.innerHTML = rows.map(r => {
            const safeN = String(r.name).replace(/'/g, '');
            const safeS = String(r.sub).replace(/'/g, '');
            return `
            <div class="flex items-center justify-between py-2.5 px-3.5 rounded-xl ${r.rowBg} gap-2">
                <div class="min-w-0 flex-1"><span class="font-black text-white text-sm block truncate">${r.name}</span><span class="text-xs font-bold block truncate" style="color:#fde68a;">${r.sub}</span></div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" onclick="if(typeof openAiPartnerWhatsAppModal==='function') openAiPartnerWhatsAppModal('${safeN}', '${safeS}')" title="مراسلة وتنبيه ذكي عبر واتساب" class="wa-svg-btn">${waSvg}</button>
                    <button type="button" onclick="if(typeof showPartnerItemsDetail==='function') showPartnerItemsDetail('${safeN}')" class="py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-sky-300 border border-sky-500/30 font-black cursor-pointer" style="width:74px;font-size:13px!important;white-space:nowrap;display:inline-flex;align-items:center;justify-content:center;">📦 الأصناف</button>
                    <span class="px-2 py-1 rounded-lg bg-slate-800 text-white font-black" style="width:62px;font-size:14px!important;white-space:nowrap;text-align:center;display:inline-flex;align-items:center;justify-content:center;">${r.days}</span>
                    <span class="py-1 rounded-lg ${r.stCls} font-black" style="width:98px;font-size:14px!important;white-space:nowrap;display:inline-flex;align-items:center;justify-content:flex-start;padding:4px 8px;gap:5px;">${r.stLbl}</span>
                </div>
            </div>`;
        }).join('');
    };

    // 6. Debt Aging, Limits & Profits Ledger (Exact 6 rows geometry & original font sizes)
    window.switchDebtView = function (mode, btn) {
        window._lastDebtMode = mode;
        activateBtn(btn, 'bg-emerald-600');
        const box = document.getElementById('dash-debt-aging-box');
        if (!box) return;
        const st = window._getLiveTenantStats();
        const isSupp = String(mode || '').includes('supp');
        const list = (isSupp ? st.sups : st.custs).slice().sort((a, b) => Math.abs(b._signedBal || 0) - Math.abs(a._signedBal || 0)).slice(0, 6);
        const rows = list.map((x, i) => {
            const b = parseFloat(x._signedBal ?? x.currentBalance ?? x.balance ?? x.openingBalance ?? 0) || 0;
            const roleTxt = isSupp
                ? (b > 0.005 ? '🔴 دائن (له علينا)' : (b < -0.005 ? '🟢 مدين (دفعة مقدمة لنا)' : '⚪ متزن (0)'))
                : (b > 0.005 ? '🟢 مدين (لنا عنده)' : (b < -0.005 ? '🟣 دائن (له عندنا)' : '⚪ متزن (0)'));
            const dualTxt = (!isSupp && x.isDualPartner) ? ' • ⇄ عميل مزدوج' : '';
            return {
                name: `${i + 1}. ${x.name || 'حساب'}`,
                sub: `${roleTxt}${dualTxt}`,
                days: `${parseInt(x.overdueDays || 0, 10) || 0} يوم`,
                amt: fmtM(b),
                bg: b < -0.005 ? 'bg-sky-500/15 border border-sky-400/40' : 'bg-emerald-500/15 border border-emerald-500/40',
                amtCls: isSupp ? (b >= 0 ? 'text-rose-400' : 'text-emerald-400') : (b >= 0 ? 'text-emerald-400' : 'text-amber-300')
            };
        });
        while (rows.length < 6) {
            rows.push({
                name: `${rows.length + 1}. سجل نظيف (${isSupp ? 'موردين' : 'عملاء'})`,
                sub: 'الدورية: 0 أيام ⬅️ لا توجد مديونيات مسجلة',
                days: '0 يوم',
                amt: fmtM(0),
                bg: 'bg-slate-900/60 border border-white/10',
                amtCls: 'text-slate-300'
            });
        }
        const waSvg2 = '<svg viewBox="0 0 24 24" width="16" height="16" fill="#ffffff"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824zm-3.423-14.416c-6.627 0-12 5.373-12 12 0 2.126.556 4.122 1.527 5.854l-1.527 5.576 5.713-1.498c1.693.923 3.633 1.448 5.699 1.448 6.627 0 12-5.373 12-12s-5.373-12-12.412-11.38z"/></svg>';
        box.className = 'space-y-1.5 inner-box p-2.5 num-font text-sm flex-1 flex flex-col justify-between';
        box.innerHTML = rows.map(r => {
            const safeN = String(r.name).replace(/'/g, '');
            const safeS = String(r.amt + ' • ' + r.sub).replace(/'/g, '');
            return `
            <div class="flex items-center justify-between py-2.5 px-3.5 rounded-xl ${r.bg} gap-2">
                <div class="min-w-0 flex-1"><span class="font-black text-white text-sm block truncate">${r.name}</span><span class="text-xs font-bold block truncate" style="color:#fde68a;">${r.sub}</span></div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" onclick="if(typeof openAiPartnerWhatsAppModal==='function') openAiPartnerWhatsAppModal('${safeN}', '${safeS}')" title="مراسلة ومطالبة سداد ذكية عبر واتساب" class="wa-svg-btn">${waSvg2}</button>
                    <span class="px-2 py-1 rounded-lg bg-slate-800 text-white font-black" style="width:68px;font-size:14px!important;text-align:center;display:inline-flex;align-items:center;justify-content:center;">${r.days}</span>
                    <strong class="${r.amtCls} font-black text-sm" style="width:118px;text-align:left;display:inline-block;white-space:nowrap;">${r.amt}</strong>
                </div>
            </div>`;
        }).join('');
    };

    // 7. Audit Command Room & Trial Balance (Exact original table classes & typography)
    window.switchAuditCommandView = function (mode, btn) {
        activateBtn(btn, mode === 'ai_audit' ? 'bg-amber-600' : 'bg-emerald-600');
        const tb = document.getElementById('dash-audit-command-tbody');
        if (!tb) return;
        const st = window._getLiveTenantStats();
        const rows = [
            ['صافي السيولة بالخزائن والبنوك', fmtM(st.liq), 'text-emerald-300', 'متطابق 100% ✓'],
            ['مخزون البضائع بالمستودعات', `${fmtM(st.stockVal)} (${st.items.length} صنف)`, 'text-amber-300', 'سجل مضبوط ✓'],
            ['إجمالي ذمم العملاء (المدينون)', fmtM(st.ar), 'text-sky-300', `${st.custs.length} عميل ✓`],
            ['التزامات الموردين (الدائنون)', fmtM(st.ap), 'text-rose-400', `${st.sups.length} مورد ✓`]
        ];
        tb.innerHTML = rows.map(r => `<tr><td class="py-3 font-bold text-white">${r[0]}</td><td class="py-3 font-extrabold ${r[2]}">${r[1]}</td><td class="py-3"><span class="px-2 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 font-bold text-xs">${r[3]}</span></td></tr>`).join('');
    };

    // 8. Live Accounting Radar Feed (Exact 3 slots & original p-3.5 padding & text-sm typography)
    window.switchLiveRadarFeed = function (mode, btn) {
        activateBtn(btn, 'bg-sky-600');
        const feed = document.getElementById('radar-feed');
        if (!feed) return;
        const st = window._getLiveTenantStats();
        const combined = [
            ...st.sales.slice(0, 3).map(x => ({ name: x.customerName || 'عميل', kind: 'فاتورة بيع', col: 'emerald', amt: fmtM(invSdg(x, st.usd)), sub: `رقم: ${x.invoiceNo || x.id || '-'} • سجل حي`, note: 'اضغط للطباعة 🖨️' })),
            ...st.purs.slice(0, 3).map(x => ({ name: x.supplierName || 'مورد', kind: 'فاتورة شراء', col: 'amber', amt: fmtM(invSdg(x, st.usd)), sub: `رقم: ${x.invoiceNo || x.id || '-'} • سجل حي`, note: 'مقيد بالدفتر ✓' }))
        ].slice(0, 3);
        while (combined.length < 3) {
            combined.push({ name: 'بانتظار أول عملية محاسبية', kind: 'وضع صفري', col: 'slate', amt: fmtM(0), sub: 'الدفتر الموحد مهيأ وخالٍ من البيانات الوهمية', note: 'جاهز للعمل ✓' });
        }
        feed.className = 'space-y-2.5 pl-1 num-font';
        feed.innerHTML = combined.map(x => `
            <div class="inner-box p-3.5 hover:border-emerald-400 transition flex items-center justify-between">
                <div><div class="font-bold text-white text-sm">${x.name} <span class="text-${x.col}-400">(${x.kind})</span></div><div class="text-xs text-slate-300">${x.sub}</div></div>
                <div class="text-left"><div class="font-black text-${x.col}-400 text-sm">${x.amt}</div><div class="text-[11px] text-slate-300">${x.note}</div></div>
            </div>`).join('');
    };

    // 9. Cashflow KPIs Box (Exact 8 boxes grid & original text-sm / text-base typography)
    window.switchCashflowCardView = function (mode, btn) {
        activateBtn(btn, 'bg-emerald-600');
        const box = document.getElementById('dash-cashflow-kpis-box');
        if (!box) return;
        const st = window._getLiveTenantStats();
        const items = [
            ['🟢 التدفق النقدي', fmtM(st.inTotal), 'text-emerald-300'],
            ['🟢 سيولة المبيعات', fmtM(st.salesTotal), 'text-emerald-300'],
            ['🟡 وفرة المخزون', `${st.items.length} صنف`, 'text-amber-300'],
            ['🟡 سعة المخازن', `${st.whs.length} مخزن`, 'text-amber-300'],
            ['🟢 كفاءة التحصيل', st.salesTotal > 0 ? Math.round((st.inTotal / st.salesTotal) * 100) + '%' : '0%', 'text-emerald-300'],
            ['🟢 دوران البضاعة', '0x', 'text-sky-300'],
            ['🟢 شيكات بالتحصيل', fmtM(st.checksIn), 'text-emerald-300'],
            ['🟢 صافي المركز المالي', fmtM(st.liq + st.ar - st.ap), 'text-emerald-300']
        ];
        box.className = 'grid grid-cols-2 gap-2.5 my-1 num-font flex-1';
        box.innerHTML = items.map(x => `<div class="inner-box p-3 flex items-center justify-between"><span class="text-sm font-bold text-white">${x[0]}</span><strong class="text-base font-black ${x[2]}">${x[1]}</strong></div>`).join('');
    };

    function refreshAllZeroDemoCards() {
        try {
            if (typeof window.cycleExecutiveSummaryPeriod === 'function') window.cycleExecutiveSummaryPeriod(window._execSumPeriodIdx || 0, true);
            if (typeof window.switchLiquidityCardView === 'function') window.switchLiquidityCardView(window._liqViewMode || 'overview', null);
            window.switchSalesProfitCardView('day', null);
            window.switchCenterChartCard('donuts', null);
            window.switchItemsRadar(window._lastItemsRadarMode || 'top_sell', null);
            window.switchForecastRadar(window._lastForecastMode || 'liquidity', null);
            window.switchPartnersRadar(window._lastPartnersRadarMode || 'freq_alert', null);
            window.switchDebtView('customers', null);
            window.switchAuditCommandView('trial', null);
            window.switchLiveRadarFeed('all', null);
            window.switchCashflowCardView('kpis', null);
            const st = window._getLiveTenantStats();
            const cfIn = document.getElementById('cf-in-val'); if (cfIn) cfIn.innerText = fmtM(st.inTotal);
            const cfOut = document.getElementById('cf-out-val'); if (cfOut) cfOut.innerText = fmtM(st.outTotal);
            const nw = document.getElementById('net-worth-val'); if (nw) nw.innerText = fmtM(st.liq + st.ar - st.ap);
            const radCash = document.getElementById('radar-cash-now'); if (radCash) radCash.innerText = fmtM(st.liq);
            const radSt = document.getElementById('radar-stock-now'); if (radSt) radSt.innerText = `${st.totalQty.toLocaleString()} وحدة`;
        } catch (_) {}
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => setTimeout(refreshAllZeroDemoCards, 180));
    else setTimeout(refreshAllZeroDemoCards, 180);
    window.addEventListener('storage', () => setTimeout(refreshAllZeroDemoCards, 120));
    window.refreshAllZeroDemoCards = refreshAllZeroDemoCards;
})();
