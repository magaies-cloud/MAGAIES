
function extractItemUnits(item) {
    if (!item) return [];
    const baseUnit = (item.baseUnit || item.mainUnit || item.unit || "سيخه").trim();
    let list = [];

    // Parse units if string
    if (typeof item.units === 'string') {
        try { item.units = JSON.parse(item.units); } catch(e) {}
    }
    if (typeof item.unitsArray === 'string') {
        try { item.unitsArray = JSON.parse(item.unitsArray); } catch(e) {}
    }

    // 1. From item.units (Matrix format from master-data)
    if (Array.isArray(item.units) && item.units.length > 0) {
        item.units.forEach(u => {
            if (!u) return;
            const uName = (u.unitName || u.name || u.unit || "").trim();
            const uFactor = (u.factor !== undefined && u.factor !== null && u.factor !== "") ? parseFloat(u.factor) : 1;
            const uPrice = parseFloat(u.cashPrice || u.price || item.sellingPrice || item.price || 0) || 0;
            if (uName && !list.find(x => x.name === uName)) {
                list.push({ name: uName, unitName: uName, factor: isNaN(uFactor) ? 1 : uFactor, price: uPrice, barcode: u.barcode || '' });
            }
        });
    }

    // 2. From item.unitsArray
    if (Array.isArray(item.unitsArray) && item.unitsArray.length > 0) {
        item.unitsArray.forEach(u => {
            if (!u) return;
            const uName = (typeof u === "string" ? u : (u.name || u.unitName || u.unit || "")).trim();
            const uFactor = (u && typeof u === 'object' && u.factor !== undefined && u.factor !== null && u.factor !== "") ? parseFloat(u.factor) : 1;
            const uPrice = (u && typeof u === 'object') ? parseFloat(u.price || u.cashPrice || item.sellingPrice || item.price || 0) || 0 : 0;
            if (uName && !list.find(x => x.name === uName)) {
                list.push({ name: uName, unitName: uName, factor: isNaN(uFactor) ? 1 : uFactor, price: uPrice, barcode: (u && u.barcode) || '' });
            }
        });
    }

    // 3. Specific fallback only for Steel / Linya items if list has <= 1 unit
    const normName = (item.name || '').toLowerCase();
    const isSteel = normName.includes('سيخ') || normName.includes('لينيا') || normName.includes('حديد') || normName.includes('تسليح') || normName.includes('ل');
    if (isSteel && list.length <= 1) {
        let fallbackMatrix = null;
        if (normName.includes('3') || normName.includes('ثلاث')) {
            fallbackMatrix = [
                { name: 'سيخه', unitName: 'سيخه', factor: 1, price: 0 },
                { name: 'طن عددي', unitName: 'طن عددي', factor: 135, price: 0 },
                { name: 'طن وزني', unitName: 'طن وزني', factor: 166, price: 0 },
                { name: 'شيله', unitName: 'شيله', factor: 15, price: 0 }
            ];
        } else if (normName.includes('4') || normName.includes('اربع') || normName.includes('أربع')) {
            fallbackMatrix = [
                { name: 'سيخه', unitName: 'سيخه', factor: 1, price: 0 },
                { name: 'طن عددي', unitName: 'طن عددي', factor: 92, price: 0 },
                { name: 'طن وزني', unitName: 'طن وزني', factor: 110, price: 0 },
                { name: 'شيله', unitName: 'شيله', factor: 10, price: 0 }
            ];
        } else if (normName.includes('5') || normName.includes('خمس')) {
            fallbackMatrix = [
                { name: 'سيخه', unitName: 'سيخه', factor: 1, price: 0 },
                { name: 'طن عددي', unitName: 'طن عددي', factor: 52, price: 0 },
                { name: 'طن وزني', unitName: 'طن وزني', factor: 59, price: 0 },
                { name: 'شيله', unitName: 'شيله', factor: 5, price: 0 }
            ];
        }

        if (fallbackMatrix) {
            fallbackMatrix.forEach(fb => {
                if (!list.find(x => x.name === fb.name)) {
                    list.push(fb);
                }
            });
        }
    }

    // 4. Ensure base unit is present
    if (baseUnit && !list.find(x => x.name === baseUnit)) {
        list.unshift({ name: baseUnit, unitName: baseUnit, factor: 1, price: parseFloat(item.sellingPrice || item.price || 0) || 0, barcode: item.barcode || '' });
    }

    if (list.length === 0) {
        list = [{ name: baseUnit || "قطعة", unitName: baseUnit || "قطعة", factor: 1, price: parseFloat(item.sellingPrice || item.price || 0) || 0, barcode: item.barcode || '' }];
    }

    return list;
}
/* ═══════════════════════════════════════════════════════
   sales-invoice.js — POS Engine v6.0
   Real-time Reactive Calculations � Sequential Invoices
   ═══════════════════════════════════════════════════════ */

// Global logout function (used by sidebar)
// Global logout is handled by app.js

// ════════════════════════════════════════
//  MOCK DATA (Replace with API calls)
// ════════════════════════════════════════

// Safe localStorage wrapper to prevent crashes when JSON.parse is called on object/array values
const originalGetItem = localStorage.getItem.bind(localStorage);
localStorage.getItem = function(key) {
    let val = originalGetItem(key);
    if (val !== null && typeof val === 'object') {
        return JSON.stringify(val);
    }
    return val;
};

let WAREHOUSES = (Array.isArray(window._PRELOADED_WAREHOUSES) && window._PRELOADED_WAREHOUSES.length ? window._PRELOADED_WAREHOUSES : null) || JSON.parse(localStorage.getItem('erp_warehouses_v1') || 'null');
if (!Array.isArray(WAREHOUSES) || WAREHOUSES.length === 0) {
    WAREHOUSES = [{ id:'w-main', name:'المخزن الرئيسي' }];
}

const COST_CENTERS = [];

let CUSTOMERS = (typeof window.getTenantPrefix === 'function' && window.getTenantPrefix() === 'tenant_12_')
    ? [{ id:'walk-in', name:'زبون نقدي (Walk-in)', ledger:0, checks:0, creditLimit:0, status:'active' }]
    : [];

// Load real customer data from master-data
// (Moved to DBReady event)

let UOMS = JSON.parse(localStorage.getItem('erp_uoms_v1')) || [
    {code: 'TON', name: 'طن'},
    {code: 'BAG', name: 'كيس'},
    {code: 'REBAR', name: 'سيخة / عود'},
    {code: 'PCS', name: 'حبة / قطعة'},
    {code: 'GAL', name: 'جالون'}
];

let ITEMS = [];

// ════════════════════════════════════════
//  STATE
// ════════════════════════════════════════
let rows = [];
let rowIdCounter = 0;
let currentSaleType = 'direct';
let currentViewedInvoiceNo = null;

window._cachedSalesInvoicesRaw = null;
window._cachedSalesSorted = null;

function getSortedSalesInvoices() {
    const rawErp = localStorage.getItem('erp_sales_invoices_v1') || '';
    const rawLocal = localStorage.getItem('magaies_local_sales_invoices_v1') || '';
    const rawQueue = localStorage.getItem('magaies_mobile_offline_queue_v2') || '';
    const cacheKey = rawErp.length + '|' + rawLocal.length + '|' + rawQueue.length + '|' + rawErp.slice(0, 64) + '|' + rawLocal.slice(0, 64);
    if (window._cachedSalesInvoicesRaw === cacheKey && window._cachedSalesSorted) {
        return window._cachedSalesSorted;
    }

    const mergedMap = new Map();
    const addInv = (inv) => {
        if (!inv || typeof inv !== 'object') return;
        if (inv.deleted || inv.isDeleted || inv.isReturn || inv.isGRN) return;
        const no = String(inv.invoiceNo || inv.id || '').trim();
        if (!no || no === 'preliminary' || /^(PRE-|GRN|Z\d|RET)/i.test(no)) return;
        if (!mergedMap.has(no)) {
            mergedMap.set(no, Object.assign({ invoiceNo: no, id: no }, inv));
        } else {
            const prev = mergedMap.get(no);
            const combined = Object.assign({}, prev);
            Object.keys(inv).forEach(k => {
                const val = inv[k];
                if (Array.isArray(val)) {
                    if (val.length > 0) combined[k] = val;
                } else if (val !== undefined && val !== null && val !== '') {
                    combined[k] = val;
                }
            });
            combined.invoiceNo = no;
            combined.id = no;
            mergedMap.set(no, combined);
        }
    };

    try { (JSON.parse(rawErp || '[]') || []).forEach(addInv); } catch(e) {}
    try { (JSON.parse(rawLocal || '[]') || []).forEach(addInv); } catch(e) {}
    try {
        if (window.MagaiesOffline && typeof MagaiesOffline.getQueue === 'function') {
            MagaiesOffline.getQueue().forEach(q => {
                if ((q.type === 'sales' || q.type === 'sales_split') && q.payload) {
                    const qNo = q.offline_id || q.tempId || q.payload.invoiceNo || q.payload.id;
                    addInv(Object.assign({ invoiceNo: qNo, id: qNo }, q.payload));
                }
            });
        }
    } catch(e) {}

    const extractSeqKey = (no) => {
        const s = String(no || '').trim();
        const m = s.match(/^[A-Za-z]+(\d+)$/);
        if (m) return parseInt(m[1], 10);
        const d = s.replace(/\D/g, '');
        return d ? parseInt(d, 10) : 0;
    };
    const sorted = Array.from(mergedMap.values()).sort((a, b) => {
        const sa = extractSeqKey(a.invoiceNo || a.id);
        const sb = extractSeqKey(b.invoiceNo || b.id);
        if (sa !== sb) return sa - sb;
        return String(a.invoiceNo || '').localeCompare(String(b.invoiceNo || ''), undefined, { numeric: true });
    });

    window._cachedSalesInvoicesRaw = cacheKey;
    window._cachedSalesSorted = sorted;
    return sorted;
}

// ════════════════════════════════════════
//  HELPERS
// ════════════════════════════════════════
function fmtNum(n, colId = null) {
    const cfg = window.CurrentGridConfig || {};
    let decimals = (cfg.decimalPlaces !== undefined && cfg.decimalPlaces !== '' && cfg.decimalPlaces !== null) ? parseInt(cfg.decimalPlaces) : 2;
    let separator = (cfg.thousandSep !== undefined && cfg.thousandSep !== '' && cfg.thousandSep !== null && cfg.thousandSep !== 'default') ? cfg.thousandSep : ',';
    let decimalSep = cfg.decimalSep !== undefined ? cfg.decimalSep : '.';

    if (colId && Array.isArray(cfg.columns)) {
        const colCfg = cfg.columns.find(c => String(c.id) === String(colId));
        if (colCfg) {
            if (colCfg.decimals !== undefined && colCfg.decimals !== '' && colCfg.decimals !== null) decimals = parseInt(colCfg.decimals);
            if (colCfg.thousandSep !== undefined && colCfg.thousandSep !== '' && colCfg.thousandSep !== null && colCfg.thousandSep !== 'default') separator = colCfg.thousandSep;
        }
    } else if (colId && cfg[colId]) {
        const colCfg = cfg[colId];
        if (colCfg.decimals !== undefined && colCfg.decimals !== '' && colCfg.decimals !== null) decimals = parseInt(colCfg.decimals);
        if (colCfg.thousandSep !== undefined && colCfg.thousandSep !== '' && colCfg.thousandSep !== null && colCfg.thousandSep !== 'default') separator = colCfg.thousandSep;
    }

    if (separator === 'default') separator = ',';

    if (n === 0 || n === '0' || !n) {
        if (n === 0 || n === '0') {
            return decimals > 0 ? (0).toFixed(decimals) : '0';
        }
        return decimals > 0 ? (0).toFixed(decimals) : '0';
    }

    let val = parseFloat(n);
    if (isNaN(val)) val = 0;

    let numStr = val.toFixed(decimals);
    let parts = numStr.split('.');
    let intPart = parts[0];
    let decPart = parts.length > 1 ? decimalSep + parts[1] : '';

    if (separator !== 'none' && separator !== '') {
        intPart = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, separator);
    }

    return intPart + decPart;
}
function parseNum(str) {
    return parseFloat(String(str).replace(/,/g, '')) || 0;
}
function showToast(msg, type = 'success', ms = 3200) {
    if (typeof window.showUnifiedToast === 'function') {
        window.showUnifiedToast(msg, type, ms);
        return;
    }
    let c = document.getElementById('toast-container');
    if (!c && document.body) {
        c = document.createElement('div');
        c.id = 'toast-container';
        c.className = 'toast-container';
        document.body.appendChild(c);
    }
    if (!c) return;
    const normType = (type === 'danger' ? 'error' : (type === 'warn' ? 'warning' : (['success', 'error', 'warning', 'info'].includes(type) ? type : 'info')));
    const badgeMap = { success: '✨ تم بنجاح', error: '🚫 تنبيه هام', warning: '⚠️ تنبيه', info: '💡 معلومة' };
    c.innerHTML = '';
    const t = document.createElement('div');
    t.className = `toast ${normType}`;
    t.title = 'اضغط للإغلاق';
    t.innerHTML = `<span class="toast-badge">${badgeMap[normType]}</span><div class="toast-msg">${msg}</div>`;
    const dismiss = () => {
        if (t.dataset.closing) return;
        t.dataset.closing = '1';
        t.classList.add('hide');
        setTimeout(() => t.remove(), 280);
    };
    t.onclick = dismiss;
    c.appendChild(t);
    setTimeout(dismiss, Math.max(1800, ms || 3200));
}
function openModal(id) { document.getElementById(id).classList.add('visible'); }
function closeModal(id) { document.getElementById(id).classList.remove('visible'); }

window.adjustSalesPartnerBalance = function adjustSalesPartnerBalance(partnerId, deltaCust) {
    if (!partnerId || partnerId === 'walk-in' || !deltaCust) return null;
    try {
        let customers = JSON.parse(localStorage.getItem('erp_customers_v1') || '[]') || [];
        const cIdx = customers.findIndex(c => c && String(c.id) === String(partnerId));
        if (cIdx > -1) {
            if (customers[cIdx].openingBalance === undefined && customers[cIdx].opening_balance === undefined) customers[cIdx].openingBalance = parseFloat(customers[cIdx].balance || 0) || 0;
            const cur = parseFloat(customers[cIdx].currentBalance ?? customers[cIdx].balance ?? customers[cIdx].openingBalance ?? 0) || 0;
            customers[cIdx].currentBalance = cur + deltaCust;
            localStorage.setItem('erp_customers_v1', JSON.stringify(customers));
            return customers[cIdx].currentBalance;
        }
        let suppliers = JSON.parse(localStorage.getItem('erp_suppliers_v1') || '[]') || [];
        const sIdx = suppliers.findIndex(s => s && String(s.id) === String(partnerId));
        if (sIdx > -1) {
            if (suppliers[sIdx].openingBalance === undefined && suppliers[sIdx].opening_balance === undefined) suppliers[sIdx].openingBalance = parseFloat(suppliers[sIdx].balance || 0) || 0;
            const curS = parseFloat(suppliers[sIdx].currentBalance ?? suppliers[sIdx].balance ?? suppliers[sIdx].openingBalance ?? 0) || 0;
            suppliers[sIdx].currentBalance = curS - deltaCust;
            localStorage.setItem('erp_suppliers_v1', JSON.stringify(suppliers));
            try { if (window.BroadcastChannel) new BroadcastChannel('erp_global_sync').postMessage({ key: 'erp_suppliers_v1', ts: Date.now() }); } catch(_bc) {}
            return -suppliers[sIdx].currentBalance;
        }
    } catch(_e) {}
    return null;
};

// ════════════════════════════════════════
//  SEQUENTIAL INVOICE NUMBER
// ════════════════════════════════════════
const SALE_PREFIX = { direct:'', split:'', delivery:'', proforma:'', costcenter:'' };

// Peek: show the next number WITHOUT incrementing (safe for refresh)
function peekNextInvoiceNumber(type) {
    let list = getSortedSalesInvoices();
    const t = String(type || window.currentSaleType || 'direct').toLowerCase();
    const prefixMap = { direct: 'S-', delivery: 'SD-', split: 'SS-', preliminary: 'PRE-', proforma: 'PRE-', costcenter: 'SC-' };
    const prefix = prefixMap[t] || 'S-';
    // Strict dashed sequential prefix ONLY (S-1..∞, SD-1..∞, SS-1..∞, PRE-1..∞, SC-1..∞) — ignores legacy YYMM like S26111336 or timestamps
    const rx = new RegExp('^' + prefix.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '(\\d{1,6})$', 'i');
    let max = 0;
    const extractSeq = (raw) => {
        const s = String(raw || '').trim().split('/')[0];
        if (!s || s === 'preliminary') return 0;
        const m = s.match(rx);
        if (m) {
            const n = parseInt(m[1], 10);
            if (!isNaN(n) && n > 0 && n < 100000) return n;
        }
        return 0;
    };
    list.forEach(inv => {
        const seq = extractSeq(inv.invoiceNo || inv.id);
        if (seq > max) max = seq;
    });
    if (prefix === 'S-' && window._mirrorNextSalesNo) {
        const mSeq = extractSeq(window._mirrorNextSalesNo);
        if (mSeq - 1 > max) max = mSeq - 1;
    }
    if (prefix === 'S-' && window.MagaiesOfflineSync && typeof window.MagaiesOfflineSync.getHighestKnownSeq === 'function') {
        const offMax = window.MagaiesOfflineSync.getHighestKnownSeq('save_sales_invoice');
        if (offMax > max && offMax < 100000) max = offMax;
    }
    return `${prefix}${max + 1}`;
}

// Commit: actually increment the counter (only on real save/submit)
function commitInvoiceNumber(type) {
    return peekNextInvoiceNumber(type);
}

// ════════════════════════════════════════
//  INIT
// ════════════════════════════════════════
function initSalesApp() {
    const isFirstInit = !window._salesAppInitialized;
    window._salesAppInitialized = true;

    // Clean sequential numbering (S-1, SD-1, SS-1, PRE-1, SC-1 -> ∞); legacy YYMM rewriter disabled
    window._salesMigrationDone = true;
    if (false && !window._salesMigrationDone) {
        window._salesMigrationDone = true;
        try {
            let allInv = JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || [];
            const sRx = /^S\d{8}$/;
            let hasOld = false;
            for (const inv of allInv) {
                const no = String(inv.invoiceNo || '');
                if (no && no !== 'preliminary' && !no.startsWith('PRE-') && !sRx.test(no)) {
                    hasOld = true; break;
                }
            }
            if (hasOld) {
                const byMonth = {};
                allInv.forEach(inv => {
                    const no = String(inv.invoiceNo || '');
                    if (no === 'preliminary' || no.startsWith('PRE-')) return;
                    const d = (inv.date || inv.createdAt) ? new Date(inv.date || inv.createdAt) : new Date();
                    const vd = isNaN(d.getTime()) ? new Date() : d;
                    const yymm = String(vd.getFullYear()).substring(2, 4) + String(vd.getMonth() + 1).padStart(2, '0');
                    if (!byMonth[yymm]) byMonth[yymm] = { s: [], old: [] };
                    if (sRx.test(no)) { byMonth[yymm].s.push(inv); } else { byMonth[yymm].old.push(inv); }
                });
                const idMap = {};
                for (const yymm of Object.keys(byMonth)) {
                    const { s, old } = byMonth[yymm];
                    if (old.length === 0) continue;
                    const dp = 'S' + yymm;
                    let mx = 0;
                    s.forEach(inv => { const sq = parseInt(String(inv.invoiceNo).substring(5), 10); if (!isNaN(sq) && sq > mx) mx = sq; });
                    old.sort((a, b) => { const c = (a.date||a.createdAt||'').localeCompare(b.date||b.createdAt||''); return c !== 0 ? c : (a.time||'').localeCompare(b.time||''); });
                    old.forEach(inv => {
                        mx++;
                        const oldNo = inv.invoiceNo;
                        const newNo = dp + String(mx).padStart(4, '0');
                        idMap[oldNo] = newNo;
                        inv.invoiceNo = newNo;
                        if (inv.id === oldNo) inv.id = newNo;
                        ['erp_inv_', 'erp_draft_'].forEach(pfx => {
                            const oldData = localStorage.getItem(pfx + oldNo);
                            if (oldData) {
                                try {
                                    const p = JSON.parse(oldData);
                                    p.invoiceNo = newNo;
                                    if (p.id === oldNo) p.id = newNo;
                                    localStorage.setItem(pfx + newNo, JSON.stringify(p));
                                    localStorage.removeItem(pfx + oldNo);
                                } catch(e) {}
                            }
                        });
                    });
                }
                if (Object.keys(idMap).length > 0) {
                    localStorage.setItem('erp_sales_invoices_v1', JSON.stringify(allInv));
                }
            }
        } catch(e) {
            console.error('[initSalesApp Migration] Error:', e);
        }
    }
    // ────── END MIGRATION ──────
    try {
        // Reload WAREHOUSES from preloaded MySQL + tenant localStorage + plain localStorage (never empty!)
        let localWH = [];
        try {
            const tkWh = typeof window.getTenantKey === 'function' ? window.getTenantKey('erp_warehouses_v1') : 'erp_warehouses_v1';
            localWH = (Array.isArray(window._PRELOADED_WAREHOUSES) && window._PRELOADED_WAREHOUSES.length ? window._PRELOADED_WAREHOUSES : null)
                || JSON.parse(localStorage.getItem(tkWh) || 'null')
                || JSON.parse(localStorage.getItem('erp_warehouses_v1') || 'null')
                || [];
        } catch(e) { console.error(e); }
        const _isT12 = (typeof window.getTenantPrefix === 'function' && window.getTenantPrefix() === 'tenant_12_');
        WAREHOUSES = (Array.isArray(localWH) && localWH.length > 0) ? localWH.filter(w => w && !w.deleted) : [{ id:'w-main', name:'المخزن الرئيسي' }];

        // Load real customer data from master-data (100% zero-leak empty on new tenants)
        CUSTOMERS = _isT12 ? [{ id:'walk-in', name:'زبون نقدي (Walk-in)', ledger:0, checks:0, creditLimit:0, status:'active' }] : [];
        let localCusts = [];
        try {
            localCusts = JSON.parse(localStorage.getItem('erp_customers_v1'));
        } catch(e) { console.error(e); }
        
        if(Array.isArray(localCusts) && localCusts.length > 0) {
            if (window.MagaieesPermissions && typeof window.MagaieesPermissions.filterEntitiesByClearance === 'function') {
                localCusts = window.MagaieesPermissions.filterEntitiesByClearance(localCusts);
            }
            localCusts.forEach(c => {
                if (c && c.id && !c.deleted) {
                    const rawCustBal = parseFloat(c.currentBalance ?? c.balance ?? c.openingBalance ?? 0) || 0;
                    CUSTOMERS.push({
                        id: c.id,
                        name: c.name || 'عميل بدون اسم',
                        phone: c.phone || '',
                        email: c.email || '',
                        ledger: rawCustBal,
                        checks: 0,
                        creditLimit: parseFloat(c.creditLimit || 0) || 0,
                        status: c.status || 'active',
                        isDualPartner: Boolean(c.isDualPartner)
                    });
                }
            });
        }
        try {
            const dualSups = (JSON.parse(localStorage.getItem('erp_suppliers_v1') || '[]') || []).filter(s => s && !s.deleted && s.isDualPartner === true);
            dualSups.forEach(s => {
                if (!CUSTOMERS.some(x => String(x.id) === String(s.id))) {
                    const rawSupBal = parseFloat(s.currentBalance ?? s.balance ?? s.openingBalance ?? 0) || 0;
                    CUSTOMERS.push({
                        id: s.id,
                        name: s.name || 'شريك بدون اسم',
                        phone: s.phone || s.whatsapp || '',
                        email: s.email || '',
                        ledger: -rawSupBal,
                        checks: 0,
                        creditLimit: parseFloat(s.creditLimit || 0) || 0,
                        status: s.status || 'active',
                        isSupplier: true,
                        isDualPartner: true
                    });
                }
            });
        } catch(_ds) {}

        // Load Master Data Items with O(N+M) Map indexing
        let rawItems = [];
        let invData = [];
        try {
            if (window._PRELOADED_ITEMS && Array.isArray(window._PRELOADED_ITEMS) && window._PRELOADED_ITEMS.length > 0) {
                rawItems = window._PRELOADED_ITEMS;
            } else {
                rawItems = JSON.parse(localStorage.getItem('erp_items_v1')) || [];
            }
            invData = JSON.parse(localStorage.getItem('erp_inventory_v1')) || [];
        } catch(e) { console.error(e); }

        const whByName = new Map();
        WAREHOUSES.forEach(w => { if (w && w.name) whByName.set(w.name, w.id); });
        const invByItemId = new Map();
        if (Array.isArray(invData)) {
            for (let i = 0; i < invData.length; i++) {
                const inv = invData[i];
                if (!inv || !inv.itemId) continue;
                let arr = invByItemId.get(inv.itemId);
                if (!arr) { arr = []; invByItemId.set(inv.itemId, arr); }
                arr.push(inv);
            }
        }
        
        ITEMS = [];
        if (Array.isArray(rawItems)) {
            rawItems.forEach(item => {
                if (!item || !item.id || item.status === 'inactive') return;
                
                let actualStockMap = {};
                let reservedStockMap = {};
                
                const itemInv = invByItemId.get(item.id);
                if (itemInv && itemInv.length > 0) {
                    for (let j = 0; j < itemInv.length; j++) {
                        const inv = itemInv[j];
                        const whId = whByName.get(inv.warehouse) || 'w-main';
                        actualStockMap[whId] = (actualStockMap[whId] || 0) + (parseFloat(inv.qty) || parseFloat(inv.quantity) || 0);
                        reservedStockMap[whId] = (reservedStockMap[whId] || 0) + (parseFloat(inv.reservedQuantity) || 0);
                    }
                } else if (item.stock && typeof item.stock === 'object' && !Array.isArray(item.stock)) {
                    Object.assign(actualStockMap, item.stock);
                } else {
                    const seedQty = parseFloat(item.currentStock ?? item.quantity ?? item.stock ?? item.openingBalance ?? item.openingQty ?? 0) || 0;
                    if (seedQty !== 0) actualStockMap[WAREHOUSES[0]?.id || 'w-main'] = seedQty;
                }

                // Clean price
                let sp = item.sellingPrice || item.salePrice || item.price || 0;
                sp = sp.toString().replace(/,/g, '');
                
                const baseUnit = item.baseUnit || item.mainUnit || item.unit || 'قطعة';
                const unitsArray = extractItemUnits(item);
                ITEMS.push({
                    id: item.id,
                    name: item.name || 'صنف بدون اسم',
                    unit: baseUnit,
                    baseUnit: baseUnit,
                    conversionFactor: 1, 
                    bundleFactor: parseFloat(item.bundleFactor) || 1,
                    price: parseFloat(sp) || 0,
                    actualStock: actualStockMap,
                    reservedStock: reservedStockMap,
                    units: item.units || [],
                    unitsArray: unitsArray,
                    barcode: item.barcode || '',
                    maxDiscount: item.maxDiscount || 0,
                    status: item.status || 'active'
                });
            });
        }

        if (isFirstInit) {
            populateDropdowns();
            populatePaymentAccounts();
            initMultiPaymentSystem();
            initHeader();
            if (window.renderDocumentUserBadge) {
                window.renderDocumentUserBadge('sales-user-audit-container', {}, true);
            }
            if (rows.length === 0) {
                addRow(true);
                recalcAll();
            } else {
                renderGrid();
            }
        } else {
            // Preserve user's active selections on background cloud sync
            const whSel = document.getElementById('hdr-warehouse');
            const prevWh = whSel ? whSel.value : '';
            if (whSel) {
                whSel.innerHTML = '';
                WAREHOUSES.forEach(w => {
                    if (w) {
                        const o = document.createElement('option');
                        o.value = w.id; o.textContent = w.name;
                        whSel.appendChild(o);
                    }
                });
                if (prevWh && WAREHOUSES.some(w => w && String(w.id) === String(prevWh))) {
                    whSel.value = prevWh;
                }
            }
            populatePaymentAccounts();
        }

        const hubViewEl = document.getElementById('sales-hub-view');
        if (typeof loadHubTransactions === 'function' && hubViewEl && hubViewEl.style.display !== 'none') {
            loadHubTransactions();
        }

        // Background sync latest items & units from MySQL once per page load (shares app.js master data cache)
        if (!window._masterDataFetchedOnce) {
            window._masterDataFetchedOnce = true;
            const _mdPromise = (typeof window.__mgFetchMasterDataShared === 'function')
                ? window.__mgFetchMasterDataShared(false)
                : fetch('api/get_master_data.php', { credentials: 'same-origin' }).then(r => r.ok ? r.json() : null);
            Promise.resolve(_mdPromise).then(res => {
                if (res && res.success && res.data) {
                    if (Array.isArray(res.data.units) && res.data.units.length > 0) {
                        localStorage.setItem('erp_global_units_v1', JSON.stringify(res.data.units));
                    }
                    if (Array.isArray(res.data.items) && res.data.items.length > 0) {
                        localStorage.setItem('erp_items_v1', JSON.stringify(res.data.items));
                        const itemById = new Map();
                        ITEMS.forEach(i => itemById.set(String(i.id), i));
                        res.data.items.forEach(dbItem => {
                            if (!dbItem || dbItem.status === 'inactive') return;
                            let existing = itemById.get(String(dbItem.id));
                            const baseUnit = dbItem.baseUnit || dbItem.mainUnit || dbItem.unit || 'سيخه';
                            const unitsArr = extractItemUnits(dbItem);
                            if (!existing) {
                                ITEMS.push({
                                    id: dbItem.id,
                                    name: dbItem.name || 'صنف',
                                    unit: baseUnit,
                                    baseUnit: baseUnit,
                                    conversionFactor: 1,
                                    bundleFactor: parseFloat(dbItem.bundleFactor) || 1,
                                    price: parseFloat(dbItem.sellingPrice || dbItem.price || 0) || 0,
                                    actualStock: {},
                                    reservedStock: {},
                                    units: dbItem.units || [],
                                    unitsArray: unitsArr,
                                    maxDiscount: dbItem.maxDiscount || 0,
                                    status: dbItem.status || 'active'
                                });
                            } else {
                                existing.units = dbItem.units || existing.units;
                                existing.unitsArray = unitsArr;
                            }
                        });
                        const activeEl = document.activeElement;
                        const isTypingInGrid = activeEl && activeEl.closest && activeEl.closest('#grid-body');
                        if (!isTypingInGrid && rows.some(r => r && r.itemId)) {
                            renderGrid();
                        }
                    }
                }
            }).catch(err => console.error('[Master Data Sync Error]:', err));
        }
    } catch(globalErr) {
        console.error("Critical error during initSalesApp:", globalErr);
    }
}

if (window.APP_READY) {
    initSalesApp();
} else {
    document.addEventListener('DBReady', initSalesApp);
}
window.addEventListener('cloudDataRestored', initSalesApp);
window.addEventListener('strictDataReady', initSalesApp);

function populateDropdowns() {
    try {
        const custInput = document.getElementById('hdr-customer');
        if (custInput) custInput.value = '';
        
        const whSel = document.getElementById('hdr-warehouse');
        if (whSel) {
            whSel.innerHTML = '';
            WAREHOUSES.forEach(w => {
                if (w) {
                    const o = document.createElement('option');
                    o.value = w.id; o.textContent = w.name;
                    whSel.appendChild(o);
                }
            });
        }
        
        togglePaymentAccount();
    } catch (e) {
        console.error("Error in populateDropdowns:", e);
    }
}

function togglePaymentAccount() {
    try {
        const methodEl = document.getElementById('hdr-payment-method');
        if (!methodEl) return;
        const method = methodEl.value;
        const detailsRow = document.getElementById('payment-details-row');
        const lbl1 = document.getElementById('pay-detail-1-label');
        const lbl2 = document.getElementById('pay-detail-2-label');
        const lbl3 = document.getElementById('pay-detail-3-label');
        
        if (method === 'cheque' || method === 'bank') {
            if (detailsRow) {
                detailsRow.style.display = 'flex';
                detailsRow.style.animation = 'none';
                requestAnimationFrame(() => {
                    detailsRow.style.animation = 'fadeSlideIn 0.35s cubic-bezier(0.16,1,0.3,1) both';
                });
            }
            
            if (method === 'cheque') {
                if (lbl1) lbl1.innerText = 'رقم الشيك';
                if (lbl2) lbl2.innerText = 'اسم البنك';
                if (lbl3) lbl3.innerText = 'الفرع';
            } else if (method === 'bank') {
                if (lbl1) lbl1.innerText = 'رقم التحويل';
                if (lbl2) lbl2.innerText = 'البنك المحول إليه';
                if (lbl3) lbl3.innerText = 'الفرع / المرجع';
            }
        } else {
            if (detailsRow) detailsRow.style.display = 'none';
        }

        const select = document.getElementById('hdr-payment-account');
        if (select) {
            if (typeof Choices !== 'undefined') {
                if (!window.paymentAccountChoices) {
                    window.paymentAccountChoices = new Choices(select, { searchEnabled: true, itemSelectText: '', shouldSort: false });
                }
                
                if (method === 'credit') {
                    window.paymentAccountChoices.setChoices([{ value: '', label: '-- آجل (على الحساب) --' }], 'value', 'label', true);
                    window.paymentAccountChoices.disable();
                } else {
                    window.paymentAccountChoices.enable();
                    populateAccountSelect(select);
                }
            } else {
                // Fallback to normal select when Choices.js is not loaded
                if (method === 'credit') {
                    select.innerHTML = '<option value="">-- آجل (على الحساب) --</option>';
                    select.disabled = true;
                } else {
                    select.disabled = false;
                    populateAccountSelectFallback(select);
                }
            }
        }
    } catch (e) {
        console.error("Error in togglePaymentAccount:", e);
    }
}

function populateAccountSelect(select) {
    try {
        let safes = [];
        let banks = [];
        try {
            safes = JSON.parse(localStorage.getItem('erp_safes_v1')) || [];
            banks = JSON.parse(localStorage.getItem('erp_banks_v1')) || [];
        } catch(e) {}
        
        safes = safes.filter(x => x && !x.deleted);
        banks = banks.filter(x => x && !x.deleted);
        if (window.MagaieesPermissions && typeof window.MagaieesPermissions.filterEntitiesByClearance === 'function') {
            safes = window.MagaieesPermissions.filterEntitiesByClearance(safes);
            banks = window.MagaieesPermissions.filterEntitiesByClearance(banks);
        }
        
        let choicesArr = [];
        safes.forEach(s => {
            choicesArr.push({ value: s.id, label: '💰 ' + s.name });
        });
        banks.forEach(b => {
            choicesArr.push({ value: b.id, label: '🏦 ' + b.name });
        });
        
        if (choicesArr.length === 0) {
            choicesArr.push({ value: '', label: '-- لا توجد حسابات مالية --' });
        }
        
        if (window.paymentAccountChoices) {
            window.paymentAccountChoices.setChoices(choicesArr, 'value', 'label', true);
        }
    } catch (e) {
        console.error("Error in populateAccountSelect:", e);
    }
}

function populateAccountSelectFallback(select) {
    try {
        let safes = [];
        let banks = [];
        try {
            safes = JSON.parse(localStorage.getItem('erp_safes_v1')) || [];
            banks = JSON.parse(localStorage.getItem('erp_banks_v1')) || [];
        } catch(e) {}
        
        safes = safes.filter(x => x && !x.deleted);
        banks = banks.filter(x => x && !x.deleted);
        if (window.MagaieesPermissions && typeof window.MagaieesPermissions.filterEntitiesByClearance === 'function') {
            safes = window.MagaieesPermissions.filterEntitiesByClearance(safes);
            banks = window.MagaieesPermissions.filterEntitiesByClearance(banks);
        }
        
        let html = '';
        safes.forEach(s => {
            html += `<option value="${s.id}">💰 ${s.name}</option>`;
        });
        banks.forEach(b => {
            html += `<option value="${b.id}">🏦 ${b.name}</option>`;
        });
        
        if (!html) {
            html = '<option value="">-- لا توجد حسابات مالية --</option>';
        }
        select.innerHTML = html;
    } catch (e) {
        console.error("Error in populateAccountSelectFallback:", e);
    }
}

function syncWarehouse(el) {
    // مزامنة المخزن بين الأزرة المختلفة
    const val = el.value;
    ['hdr-warehouse','hdr-warehouse-credit','hdr-warehouse-bank','hdr-warehouse-cheque'].forEach(id => {
        const s = document.getElementById(id);
        if (s && s !== el) s.value = val;
    });
    onMainWarehouseChange();
}


function initHeader() {
    // Invoice number — peek only (no increment)
    const invNo = peekNextInvoiceNumber(currentSaleType);
    document.getElementById('inv-number').textContent = invNo;
    document.getElementById('hdr-inv-no').value = invNo;
    if (typeof window.autoFitVoucherNumbers === 'function') window.autoFitVoucherNumbers();

    // Date
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('hdr-date').value = today;
}

// ════════════════════════════════════════
//  SALE TYPE TABS
// ════════════════════════════════════════
function setSaleType(btn, type) {
    currentSaleType = type;
    document.querySelectorAll('.action-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    const invNo = peekNextInvoiceNumber(type);
    document.getElementById('inv-number').textContent = invNo;
    document.getElementById('hdr-inv-no').value = invNo;
    if (typeof window.autoFitVoucherNumbers === 'function') window.autoFitVoucherNumbers();
}

// ════════════════════════════════════════
//  CUSTOMER CHANGE → Financial Panel (Unified below with Customer Dropdown)
// ════════════════════════════════════════
function toggleFinancialPanel() { /* deprecated - kept for compatibility */ }
function expandFinancialPanel()  { if (typeof onCustomerChange === 'function') onCustomerChange(); }
function collapseFinancialPanel() {
    const strip = document.getElementById('fin-strip');
    if (strip) strip.classList.remove('visible');
}

function addNewCustomer() {
    const name = document.getElementById('new-cust-name').value.trim();
    const phone = document.getElementById('new-cust-phone').value.trim();
    const whatsapp = document.getElementById('new-cust-whatsapp') ? document.getElementById('new-cust-whatsapp').value.trim() : '';
    const email = document.getElementById('new-cust-email') ? document.getElementById('new-cust-email').value.trim() : '';
    const address = document.getElementById('new-cust-address') ? document.getElementById('new-cust-address').value.trim() : '';
    const securityLevel = document.getElementById('new-cust-security') ? document.getElementById('new-cust-security').value : '1';
    const openingBalance = document.getElementById('new-cust-opening') ? parseNum(document.getElementById('new-cust-opening').value) : 0;
    const credit = document.getElementById('new-cust-credit') ? parseNum(document.getElementById('new-cust-credit').value) : 0;

    if (!name) { showToast('❌ يرجى إدخال اسم العميل', 'error'); return; }
    let allCustomers = [];
    try { allCustomers = JSON.parse(localStorage.getItem('erp_customers_v1')) || []; } catch(e) {}
    const _dupCust = (typeof window.isDuplicateMasterName === 'function')
        ? window.isDuplicateMasterName('erp_customers_v1', name)
        : allCustomers.some(c => c && !c.deleted && String(c.name || '').trim() === name);
    if (_dupCust) {
        showToast('🚫 اسم العميل "' + name + '" مسجل مسبقاً — ممنوع تكرار الأسماء!', 'error');
        return;
    }

    const newId = 'C-' + String(Date.now()).slice(-6);
    const openingDebit = openingBalance >= 0 ? openingBalance : 0;
    const openingCredit = openingBalance < 0 ? Math.abs(openingBalance) : 0;
    const todayIso = new Date().toISOString();
    const newCust = { 
        id: newId, name, phone, whatsapp: whatsapp || phone, email, address, securityLevel,
        openingDebit, openingCredit, openingBalance, opening_balance: openingBalance,
        currentBalance: openingBalance, balance: openingBalance, balance_type: 'debit', balanceType: 'debit',
        creditLimit: credit, credit_limit: credit,
        statementAccessMode: 'detailed', allowStatementRequest: true, receiptApprovalMode: 'review_first',
        status: 'active', bankAccounts: [], date: todayIso.split('T')[0], createdAt: todayIso, timestamp: todayIso
    };
    
    if (typeof CUSTOMERS !== 'undefined') {
        CUSTOMERS.push(Object.assign({ ledger: openingBalance, checks: 0 }, newCust));
    }
    allCustomers.push(newCust);
    localStorage.setItem('erp_customers_v1', JSON.stringify(allCustomers));
    if (typeof window.getTenantKey === 'function') localStorage.setItem(window.getTenantKey('erp_customers_v1'), JSON.stringify(allCustomers));

    fetch('api/save_master_data.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ type: 'save_customer', data: newCust })
    }).then(r => r.json()).then(res => {
        if (res && res.success && res.data) {
            const list = JSON.parse(localStorage.getItem('erp_customers_v1') || '[]');
            const idx = list.findIndex(x => x && x.id === newId);
            if (idx > -1) {
                list[idx] = Object.assign({}, list[idx], res.data);
                localStorage.setItem('erp_customers_v1', JSON.stringify(list));
                if (typeof window.getTenantKey === 'function') localStorage.setItem(window.getTenantKey('erp_customers_v1'), JSON.stringify(list));
            }
            if (res.data.statementPin) showToast(`✅ تم حفظ العميل "${name}" (🔐 باسورد واتساب: ${res.data.statementPin})`, 'success');
        }
    }).catch(() => {});

    selectCustomer(newId, name);
    closeModal('add-customer-modal');
    
    document.getElementById('new-cust-name').value = '';
    document.getElementById('new-cust-phone').value = '';
    if(document.getElementById('new-cust-whatsapp')) document.getElementById('new-cust-whatsapp').value = '';
    if(document.getElementById('new-cust-email')) document.getElementById('new-cust-email').value = '';
    if(document.getElementById('new-cust-address')) document.getElementById('new-cust-address').value = '';
    if(document.getElementById('new-cust-opening')) document.getElementById('new-cust-opening').value = '';
    if(document.getElementById('new-cust-credit')) document.getElementById('new-cust-credit').value = '';
    if(document.getElementById('new-cust-security')) document.getElementById('new-cust-security').value = '1';

    showToast('✅ تم إضافة العميل بنجاح');
}

function loadPreviousInvoice() {
    const currentNo = document.getElementById('hdr-inv-no').value;
    if (!currentNo) return;
    
    const sorted = getSortedSalesInvoices();
    
    if (sorted.length === 0) {
        showToast('ℹ️ لا توجد فواتير محفوظة', 'warning');
        return;
    }
    
    const idx = sorted.findIndex(inv => inv.invoiceNo === currentNo || inv.id === currentNo);
    let targetIdx = -1;
    if (idx === -1) {
        // Current invoice not in list (new/unsaved) — go to last saved invoice
        targetIdx = sorted.length - 1;
    } else if (idx > 0) {
        targetIdx = idx - 1;
    }
    
    if (targetIdx >= 0) {
        const prevNo = sorted[targetIdx].invoiceNo;
        if (loadInvoiceFromStorage(prevNo)) {
            showToast(`✅ تم استرجاع الفاتورة ${prevNo}`);
        }
    } else {
        showToast('ℹ️ أنت في أول فاتورة', 'warning');
    }
}

function loadNextInvoice() {
    const currentNo = document.getElementById('hdr-inv-no').value;
    if (!currentNo) return;
    
    const sorted = getSortedSalesInvoices();
    
    const idx = sorted.findIndex(inv => inv.invoiceNo === currentNo || inv.id === currentNo);
    if (idx >= 0 && idx < sorted.length - 1) {
        const nextNo = sorted[idx + 1].invoiceNo;
        if (loadInvoiceFromStorage(nextNo)) {
            showToast(`✅ تم استرجاع الفاتورة ${nextNo}`);
        }
    } else {
        // No next invoice, jump to new
        onSuccessNewInvoice();
        showToast('✨ فاتورة جديدة', 'success');
    }
}

window.isInvoiceLocked = false;
window.isInvoicePosted = false;
window.isInvoiceEditingPermitted = false;
window.isAmendingInvoice = false;

function showEditBanner(invNo, opts = {}) {
    const banner = document.getElementById('saved-invoice-edit-banner');
    if (!banner) return;

    const isPosted = !!opts.isPosted;
    const isLocked = !!opts.isLocked;
    const isAmended = !!opts.isAmended;

    if (isPosted && isLocked) {
        // 🔒 Locked & Posted State (المطابق للطلب: الفاتورة مرحّلة وممنوع التعديل إلا بطلب صريح)
        banner.style.background = 'linear-gradient(135deg, rgba(16, 185, 129, 0.15), rgba(6, 78, 59, 0.35))';
        banner.style.borderColor = 'rgba(16, 185, 129, 0.6)';
        banner.style.boxShadow = '0 4px 20px rgba(16, 185, 129, 0.25)';
        banner.innerHTML = `
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 2rem;">🔒</span>
                    <div>
                        <div style="color: #34d399; font-size: 1.15rem; font-weight: 900; display: flex; align-items: center; gap: 8px;">
                            <span>الفاتورة مرحّلة</span>
                            <span style="background: rgba(16, 185, 129, 0.25); color: #6ee7b7; border: 1px solid rgba(16, 185, 129, 0.5); padding: 2px 10px; border-radius: 12px; font-size: 0.85rem; font-family:'Outfit',sans-serif;">#${invNo}</span>
                            ${isAmended ? '<span style="background: rgba(245, 158, 11, 0.25); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.5); padding: 2px 8px; border-radius: 10px; font-size: 0.8rem; font-weight: 800;">نسخة معدّلة</span>' : ''}
                        </div>
                        <div style="color: #cbd5e1; font-size: 0.88rem; font-weight: 600; margin-top: 3px;">
                            تم إثبات الأثر المالي والمخزني لهذه الفاتورة. الفاتورة مقفلة للقراءة فقط — لإجراء أي تعديل اضغط على زر «تعديل الفاتورة».
                        </div>
                    </div>
                </div>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <button type="button" onclick="requestEditPostedInvoice('${invNo}')" style="background: linear-gradient(135deg, #f59e0b, #d97706); border: none; color: #fff; padding: 8px 18px; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 0.95rem; box-shadow: 0 2px 10px rgba(245,158,11,0.35); transition: 0.2s; display: flex; align-items: center; gap: 6px;" onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 4px 15px rgba(245,158,11,0.5)';" onmouseout="this.style.transform='none'; this.style.boxShadow='0 2px 10px rgba(245,158,11,0.35)';" title="فك القفل وتفعيل وضع التعديل الرسمي">
                        <span>✏️</span> تعديل الفاتورة
                    </button>
                    <button type="button" onclick="onSuccessNewInvoice(false)" style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.25); color: #fff; padding: 8px 14px; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 0.88rem; transition: 0.2s;">
                        ✨ جديد
                    </button>
                </div>
            </div>
        `;
    } else if (isPosted && !isLocked) {
        // ⚠️ Active Editing of Posted Invoice (Amendment Mode)
        banner.style.background = 'linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(180, 83, 9, 0.4))';
        banner.style.borderColor = 'rgba(245, 158, 11, 0.8)';
        banner.style.boxShadow = '0 4px 20px rgba(245, 158, 11, 0.35)';
        banner.innerHTML = `
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 2rem;">⚠️</span>
                    <div>
                        <div style="color: #fbbf24; font-size: 1.15rem; font-weight: 900; display: flex; align-items: center; gap: 8px;">
                            <span>أنت الآن في وضع تعديل الفاتورة المرحّلة</span>
                            <span style="background: rgba(245, 158, 11, 0.3); color: #fef08a; border: 1px solid rgba(245, 158, 11, 0.5); padding: 2px 10px; border-radius: 12px; font-size: 0.85rem; font-family:'Outfit',sans-serif;">#${invNo}</span>
                        </div>
                        <div style="color: #fde68a; font-size: 0.88rem; font-weight: 600; margin-top: 3px;">
                            تنبيه: سيتم حفظ التعديلات وتحديث قيود الحسابات والأرصدة، وإرسال إشعار رسمي للعميل يفيد بأن هذه الفاتورة قد تم تعديلها.
                        </div>
                    </div>
                </div>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <button type="button" onclick="cancelEditPostedInvoice('${invNo}')" style="background: rgba(239, 68, 68, 0.2); border: 1px solid rgba(239, 68, 68, 0.4); color: #f87171; padding: 8px 14px; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 0.88rem; transition: 0.2s;" onmouseover="this.style.background='rgba(239, 68, 68, 0.3)'" onmouseout="this.style.background='rgba(239, 68, 68, 0.2)'">
                        ↩️ إلغاء التعديل
                    </button>
                    <button type="button" onclick="onSuccessNewInvoice(false)" style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.25); color: #fff; padding: 8px 14px; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 0.88rem; transition: 0.2s;">
                        ✨ جديد
                    </button>
                </div>
            </div>
        `;
    } else {
        // Standard view or draft
        banner.style.background = 'linear-gradient(135deg, rgba(56, 189, 248, 0.15), rgba(30, 58, 138, 0.25))';
        banner.style.borderColor = 'rgba(56, 189, 248, 0.6)';
        banner.style.boxShadow = '0 4px 15px rgba(56, 189, 248, 0.2)';
        banner.innerHTML = `
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 1.6rem;">📄</span>
                    <div>
                        <div style="color: #38bdf8; font-size: 1.1rem; font-weight: 900;">
                            فاتورة محفوظة (<span style="color:#ffffff; font-family:'Outfit',sans-serif; text-decoration: underline;">${invNo}</span>)
                        </div>
                        <div style="color: #bae6fd; font-size: 0.85rem; font-weight: 600; margin-top: 2px;">
                            يمكنك تعديل الفاتورة أو طباعتها أو بدء فاتورة جديدة.
                        </div>
                    </div>
                </div>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <button type="button" onclick="onSuccessNewInvoice(false)" style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.3); color: #fff; padding: 7px 16px; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 0.85rem; transition: 0.2s;">
                        ✨ جديد
                    </button>
                </div>
            </div>
        `;
    }
    banner.style.display = 'block';
}

function hideEditBanner() {
    const banner = document.getElementById('saved-invoice-edit-banner');
    if (banner) {
        banner.style.display = 'none';
    }
}

function setInvoiceLockState(isLocked, isPosted = false, invNo = '') {
    window.isInvoiceLocked = !!isLocked;
    window.isInvoicePosted = !!isPosted;

    if (!invNo) {
        invNo = document.getElementById('hdr-inv-no')?.value || currentViewedInvoiceNo || '';
    }

    let isAmended = false;
    if (invNo) {
        try {
            const str = localStorage.getItem('erp_inv_' + invNo);
            if (str) {
                const parsed = JSON.parse(str);
                isAmended = !!(parsed.isAmended || parsed.amendmentCount);
            }
        } catch(e) {}
    }

    const editor = document.getElementById('invoice-editor-view');
    if (editor) {
        editor.querySelectorAll('input:not(#hub-search):not(#delivery-search), select:not(#preset-selector), textarea').forEach(el => {
            if (isLocked) {
                el.disabled = true;
                el.setAttribute('data-immutability-locked', 'true');
            } else {
                el.disabled = false;
                el.removeAttribute('data-immutability-locked');
            }
        });

        // Hide/show table add and delete buttons
        const addBtn = editor.querySelector('button[onclick*="addRow"]');
        if (addBtn) addBtn.style.display = isLocked ? 'none' : '';

        editor.querySelectorAll('.btn-del-row, table button').forEach(b => {
            b.style.display = isLocked ? 'none' : '';
        });

        // Save Button vs Locked Badge & Edit button
        const saveBtn = editor.querySelector('.btn-submit');
        let lockedBadge = document.getElementById('locked-submit-badge');

        if (isLocked) {
            if (saveBtn) saveBtn.style.display = 'none';
            const badgeContent = `
                <button type="button" class="btn-action royal-crystal-btn" onclick="requestEditPostedInvoice('${invNo}')" style="width: 100%; height: 44px; background: linear-gradient(135deg, #f59e0b, #d97706) !important; border: 1px solid rgba(251, 191, 36, 0.6) !important; color: #fff !important; font-size: 0.94rem; font-weight: 900; border-radius: 11px; cursor: pointer; box-shadow: 0 4px 14px rgba(245, 158, 11, 0.35); display: flex; align-items: center; justify-content: center; gap: 6px;" title="الفاتورة مرحّلة — اضغط لفك القفل وتفعيل التعديل">
                    <span>✏️</span> <span class="btn-fit-label">تعديل</span>
                </button>
            `;
            if (!lockedBadge && saveBtn && saveBtn.parentNode) {
                lockedBadge = document.createElement('div');
                lockedBadge.id = 'locked-submit-badge';
                lockedBadge.style.cssText = 'flex: 1.15; min-width: 105px; height: 44px; display: flex; align-items: center; justify-content: center;';
                lockedBadge.innerHTML = badgeContent;
                saveBtn.parentNode.insertBefore(lockedBadge, saveBtn);
            } else if (lockedBadge) {
                lockedBadge.style.display = 'flex';
                lockedBadge.innerHTML = badgeContent;
            }
        } else {
            if (saveBtn) {
                saveBtn.style.display = 'flex';
                if (window.isInvoiceEditingPermitted || window.isAmendingInvoice) {
                    saveBtn.style.background = 'linear-gradient(135deg, #f59e0b, #d97706)';
                    saveBtn.style.boxShadow = '0 2px 10px rgba(245, 158, 11, 0.4)';
                    saveBtn.innerHTML = '💾 حفظ التعديل';
                } else {
                    saveBtn.style.background = 'linear-gradient(135deg, #0ea5e9, #2563eb)';
                    saveBtn.style.boxShadow = '0 2px 10px rgba(56, 189, 248, 0.4)';
                    saveBtn.innerHTML = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg><span class="btn-fit-label">حفظ</span>';
                }
            }
            if (lockedBadge) lockedBadge.style.display = 'none';
        }
    }

    if (invNo) {
        showEditBanner(invNo, { isLocked: isLocked, isPosted: isPosted, isAmended: isAmended });
    }
}

function requestEditPostedInvoice(invNo) {
    if (!invNo) invNo = document.getElementById('hdr-inv-no')?.value || currentViewedInvoiceNo;
    if (!invNo) return;

    // Inject styles if not present
    if (!document.getElementById('edit-warning-modal-styles')) {
        const style = document.createElement('style');
        style.id = 'edit-warning-modal-styles';
        style.textContent = `
            @keyframes pulseWarnGlow {
                0%, 100% {
                    box-shadow: 0 0 15px rgba(245, 158, 11, 0.4), inset 0 0 10px rgba(245, 158, 11, 0.2);
                    transform: scale(1);
                }
                50% {
                    box-shadow: 0 0 28px rgba(239, 68, 68, 0.75), inset 0 0 15px rgba(239, 68, 68, 0.35);
                    transform: scale(1.06);
                }
            }
            @keyframes editModalCardIn {
                0% {
                    opacity: 0;
                    transform: scale(0.92) translateY(16px);
                }
                100% {
                    opacity: 1;
                    transform: scale(1) translateY(0);
                }
            }
        `;
        document.head.appendChild(style);
    }

    // Remove any existing overlay
    const existing = document.getElementById('edit-posted-invoice-overlay');
    if (existing) existing.remove();

    const overlay = document.createElement('div');
    overlay.id = 'edit-posted-invoice-overlay';
    overlay.style.cssText = `
        position: fixed;
        inset: 0;
        width: 100vw;
        height: 100vh;
        background: rgba(8, 13, 24, 0.82);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        z-index: 9999999;
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 0.25s ease;
        padding: 16px;
        box-sizing: border-box;
        font-family: 'Tajawal', sans-serif;
        direction: rtl;
    `;

    overlay.innerHTML = `
        <div class="edit-warn-card" style="
            max-width: 530px;
            width: 100%;
            background: linear-gradient(165deg, #111827 0%, #0b1120 100%);
            border: 2px solid rgba(245, 158, 11, 0.6);
            border-radius: 20px;
            box-shadow: 0 25px 60px -10px rgba(0, 0, 0, 0.9), 0 0 35px rgba(245, 158, 11, 0.22);
            overflow: hidden;
            color: #f1f5f9;
            animation: editModalCardIn 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            position: relative;
        ">
            <!-- Header with glowing warning banner -->
            <div style="
                background: linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(239, 68, 68, 0.14));
                border-bottom: 1px solid rgba(245, 158, 11, 0.3);
                padding: 18px 22px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                position: relative;
            ">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <div style="
                        width: 48px;
                        height: 48px;
                        border-radius: 14px;
                        background: linear-gradient(135deg, #f59e0b, #ef4444);
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 1.55rem;
                        color: #ffffff;
                        animation: pulseWarnGlow 2s infinite ease-in-out;
                        flex-shrink: 0;
                    ">
                        ⚠️
                    </div>
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <h3 style="margin: 0; font-size: 1.25rem; font-weight: 900; color: #fbbf24; letter-spacing: -0.3px;">
                                تأكيد تعديل الفاتورة المرحلة
                            </h3>
                            <span style="
                                background: rgba(245, 158, 11, 0.2);
                                color: #fde047;
                                border: 1px solid rgba(245, 158, 11, 0.45);
                                padding: 2px 10px;
                                border-radius: 20px;
                                font-size: 0.85rem;
                                font-weight: 800;
                                font-family: 'Outfit', sans-serif;
                            ">#${invNo}</span>
                        </div>
                        <div style="color: #94a3b8; font-size: 0.82rem; margin-top: 3px; font-weight: 600;">
                            الفاتورة مرحّلة ومثبتة رسمياً في قيود الحسابات وحركات المخزن
                        </div>
                    </div>
                </div>
                <button type="button" id="edit-modal-close-btn" style="
                    background: rgba(255, 255, 255, 0.06);
                    border: 1px solid rgba(255, 255, 255, 0.12);
                    color: #94a3b8;
                    font-size: 1.2rem;
                    width: 34px;
                    height: 34px;
                    border-radius: 10px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    cursor: pointer;
                    transition: all 0.2s ease;
                " onmouseover="this.style.background='rgba(239,68,68,0.2)'; this.style.color='#f87171'; this.style.borderColor='rgba(239,68,68,0.4)';" onmouseout="this.style.background='rgba(255,255,255,0.06)'; this.style.color='#94a3b8'; this.style.borderColor='rgba(255,255,255,0.12)';">✕</button>
            </div>

            <!-- Body -->
            <div style="padding: 20px 24px; display: flex; flex-direction: column; gap: 14px;">
                
                <!-- Notice Alert Box -->
                <div style="
                    background: linear-gradient(135deg, rgba(245, 158, 11, 0.1), rgba(239, 68, 68, 0.06));
                    border: 1px solid rgba(245, 158, 11, 0.35);
                    border-right: 4px solid #f59e0b;
                    border-radius: 10px;
                    padding: 12px 16px;
                    font-size: 0.92rem;
                    color: #fef3c7;
                    line-height: 1.6;
                ">
                    <div style="font-weight: 800; color: #fbbf24; margin-bottom: 2px; display: flex; align-items: center; gap: 6px;">
                        <span>🛡️</span> <span>تنبيه أمني ومحاسبي هام:</span>
                    </div>
                    أنت على وشك فتح قفل هذه الفاتورة للتعديل المباشر. عند اعتماد التعديلات وحفظها، ستحدث الإجراءات النظامية التالية:
                </div>

                <!-- 3 Colorful Feature Warning Cards -->
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <!-- Card 1: Unlock Fields -->
                    <div style="
                        display: flex;
                        align-items: flex-start;
                        gap: 12px;
                        background: rgba(245, 158, 11, 0.06);
                        border: 1px solid rgba(245, 158, 11, 0.22);
                        border-radius: 12px;
                        padding: 12px 14px;
                    ">
                        <div style="
                            width: 38px;
                            height: 38px;
                            border-radius: 10px;
                            background: rgba(245, 158, 11, 0.15);
                            border: 1px solid rgba(245, 158, 11, 0.35);
                            color: #fbbf24;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-size: 1.2rem;
                            flex-shrink: 0;
                        ">🔓</div>
                        <div>
                            <div style="font-size: 0.93rem; font-weight: 800; color: #fde68a; margin-bottom: 2px;">
                                فك قفل الحقول للتعديل الفوري
                            </div>
                            <div style="font-size: 0.83rem; color: #cbd5e1; line-height: 1.45;">
                                سيتم إتاحة تعديل بنود الأصناف، الكميات، الأسعار، الخصومات، وطرق الدفع بحرية تامة.
                            </div>
                        </div>
                    </div>

                    <!-- Card 2: Recompute Entries & Stock -->
                    <div style="
                        display: flex;
                        align-items: flex-start;
                        gap: 12px;
                        background: rgba(59, 130, 246, 0.06);
                        border: 1px solid rgba(59, 130, 246, 0.22);
                        border-radius: 12px;
                        padding: 12px 14px;
                    ">
                        <div style="
                            width: 38px;
                            height: 38px;
                            border-radius: 10px;
                            background: rgba(59, 130, 246, 0.15);
                            border: 1px solid rgba(59, 130, 246, 0.35);
                            color: #60a5fa;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-size: 1.2rem;
                            flex-shrink: 0;
                        ">📊</div>
                        <div>
                            <div style="font-size: 0.93rem; font-weight: 800; color: #93c5fd; margin-bottom: 2px;">
                                إعادة احتساب القيود وحركات المخزن
                            </div>
                            <div style="font-size: 0.83rem; color: #cbd5e1; line-height: 1.45;">
                                عند الحفظ، يُلغى الأثر المالي والمخزني السابق ويتم تحديث قيود الحسابات والأستاذ والمخزن بالقيم الجديدة.
                            </div>
                        </div>
                    </div>

                    <!-- Card 3: WhatsApp Notification & Amendment Badge -->
                    <div style="
                        display: flex;
                        align-items: flex-start;
                        gap: 12px;
                        background: rgba(16, 185, 129, 0.06);
                        border: 1px solid rgba(16, 185, 129, 0.22);
                        border-radius: 12px;
                        padding: 12px 14px;
                    ">
                        <div style="
                            width: 38px;
                            height: 38px;
                            border-radius: 10px;
                            background: rgba(16, 185, 129, 0.15);
                            border: 1px solid rgba(16, 185, 129, 0.35);
                            color: #34d399;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-size: 1.2rem;
                            flex-shrink: 0;
                        ">📲</div>
                        <div>
                            <div style="font-size: 0.93rem; font-weight: 800; color: #6ee7b7; margin-bottom: 2px;">
                                توثيق الفاتورة كـ «نسخة معدّلة» وإشعار العميل
                            </div>
                            <div style="font-size: 0.83rem; color: #cbd5e1; line-height: 1.45;">
                                ستُعلّم الفاتورة رسمياً كـ «نسخة معدّلة» وسيتم إرسال إشعار رسمي فوري للعميل بالتعديل عبر واتساب.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Actions -->
            <div style="
                background: rgba(15, 23, 42, 0.7);
                border-top: 1px solid rgba(255, 255, 255, 0.08);
                padding: 16px 24px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                flex-wrap: wrap;
            ">
                <button type="button" id="edit-modal-cancel-btn" style="
                    flex: 1;
                    min-width: 140px;
                    padding: 12px 18px;
                    border-radius: 10px;
                    font-size: 0.9rem;
                    font-weight: 700;
                    cursor: pointer;
                    background: rgba(255, 255, 255, 0.06);
                    color: #cbd5e1;
                    border: 1px solid rgba(255, 255, 255, 0.15);
                    font-family: 'Tajawal', sans-serif;
                    transition: all 0.2s ease;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    gap: 6px;
                " onmouseover="this.style.background='rgba(255,255,255,0.12)'; this.style.color='#fff';" onmouseout="this.style.background='rgba(255,255,255,0.06)'; this.style.color='#cbd5e1';">
                    <span>🔒</span> إلغاء والاحتفاظ بالقفل
                </button>

                <button type="button" id="edit-modal-confirm-btn" style="
                    flex: 1.4;
                    min-width: 190px;
                    padding: 12px 22px;
                    border-radius: 10px;
                    font-size: 0.95rem;
                    font-weight: 900;
                    cursor: pointer;
                    background: linear-gradient(135deg, #f59e0b 0%, #d97706 50%, #b45309 100%);
                    color: #ffffff;
                    border: none;
                    box-shadow: 0 4px 18px rgba(245, 158, 11, 0.45);
                    font-family: 'Tajawal', sans-serif;
                    transition: all 0.25s ease;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    gap: 8px;
                " onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 6px 24px rgba(245,158,11,0.65)';" onmouseout="this.style.transform='none'; this.style.boxShadow='0 4px 18px rgba(245,158,11,0.45)';">
                    <span>✏️</span> تأكيد فك القفل وبدء التعديل
                </button>
            </div>
        </div>
    `;

    document.body.appendChild(overlay);

    // Fade in
    requestAnimationFrame(() => {
        overlay.style.opacity = '1';
    });

    const closeModal = () => {
        overlay.style.opacity = '0';
        const card = overlay.querySelector('.edit-warn-card');
        if (card) {
            card.style.transition = 'transform 0.2s ease, opacity 0.2s ease';
            card.style.transform = 'scale(0.92) translateY(15px)';
            card.style.opacity = '0';
        }
        document.removeEventListener('keydown', onKeyDown);
        setTimeout(() => {
            if (overlay && overlay.parentNode) overlay.parentNode.removeChild(overlay);
        }, 250);
    };

    const onKeyDown = (e) => {
        if (e.key === 'Escape') closeModal();
    };
    document.addEventListener('keydown', onKeyDown);

    overlay.querySelector('#edit-modal-close-btn').onclick = closeModal;
    overlay.querySelector('#edit-modal-cancel-btn').onclick = closeModal;

    // Click outside card to close
    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) closeModal();
    });

    overlay.querySelector('#edit-modal-confirm-btn').onclick = () => {
        closeModal();

        window.isInvoiceEditingPermitted = true;
        window.isAmendingInvoice = true;
        setInvoiceLockState(false, true, invNo);
        if (typeof showToast === 'function') {
            showToast('✏️ تم فك القفل — أنت الآن في وضع التعديل (سيتم إرسال إشعار التعديل عند الحفظ)', 'warning', 5000);
        }
    };
}
window.requestEditPostedInvoice = requestEditPostedInvoice;

function cancelEditPostedInvoice(invNo) {
    if (!invNo) invNo = document.getElementById('hdr-inv-no')?.value || currentViewedInvoiceNo;
    window.isInvoiceEditingPermitted = false;
    window.isAmendingInvoice = false;
    if (invNo && loadInvoiceFromStorage(invNo, { isLocked: true, isPosted: true })) {
        if (typeof showToast === 'function') {
            showToast('🔒 تم إلغاء التعديل وإعادة قفل الفاتورة', 'info');
        }
    } else {
        onSuccessNewInvoice(false);
    }
}
window.cancelEditPostedInvoice = cancelEditPostedInvoice;

function loadInvoiceFromStorage(invNo, opts = {}) {
    let str = localStorage.getItem('erp_inv_' + invNo);
    if (!str) {
        str = localStorage.getItem('erp_draft_' + invNo);
    }
    let data;
    if (str) {
        try { data = JSON.parse(str); } catch(e) {}
    }

    const sortedAll = getSortedSalesInvoices();
    const listMatch = sortedAll.find(inv => String(inv.invoiceNo || inv.id) === String(invNo));
    if (data && listMatch) {
        data = Object.assign({}, listMatch, data);
        if ((!data.items || !data.items.length) && Array.isArray(listMatch.items) && listMatch.items.length) {
            data.items = listMatch.items;
        }
    } else if (!data && listMatch) {
        data = listMatch;
    }

    if (!data && window.MagaiesOffline && typeof MagaiesOffline.getQueue === 'function') {
        try {
            const qItem = MagaiesOffline.getQueue().find(q => (q.type === 'sales' || q.type === 'sales_split') && (String(q.offline_id || q.tempId) === String(invNo) || String(q.payload?.invoiceNo || q.payload?.id) === String(invNo)));
            if (qItem && qItem.payload) {
                const qNo = qItem.offline_id || qItem.tempId || invNo;
                data = Object.assign({ invoiceNo: qNo, id: qNo }, qItem.payload);
            }
        } catch(e) {}
    }

    if (!data) return false;

    try {
        const docNo = data.invoiceNo || data.id || invNo;
        const isPosted = (data.status === 'posted' || data.status === 'completed' || data.effectsApplied || opts.isPosted);
        const isLocked = (opts.isLocked !== undefined) ? !!opts.isLocked : isPosted;
        if (!isLocked) { window.isInvoiceEditingPermitted = true; window.isAmendingInvoice = !!isPosted; }

        currentViewedInvoiceNo = docNo;
        window.currentViewedInvoiceNo = docNo;

        if (data.saleType) {
            currentSaleType = data.saleType;
            if (typeof openInvoiceEditor === 'function') openInvoiceEditor(currentSaleType, true);
        }

        // Reset form
        rows = [];
        rowIdCounter = 0;

        // Set Header
        const invNoEl = document.getElementById('hdr-inv-no');
        if (invNoEl) invNoEl.value = docNo;
        const invNumTxt = document.getElementById('inv-number');
        if (invNumTxt) invNumTxt.textContent = docNo;

        let amendedBadge = document.getElementById('hdr-amended-badge');
        if (data.isAmended) {
            if (!amendedBadge) {
                amendedBadge = document.createElement('span');
                amendedBadge.id = 'hdr-amended-badge';
                amendedBadge.style.cssText = 'background: rgba(245, 158, 11, 0.25); border: 1px solid rgba(245, 158, 11, 0.6); color: #fbbf24; font-size: 0.72rem; padding: 2px 8px; border-radius: 6px; font-weight: 800; margin: 0 4px;';
                const invWrap = document.querySelector('.gold-serial-wrap');
                if (invWrap && invNumTxt) invWrap.insertBefore(amendedBadge, invNumTxt.nextSibling);
            }
            amendedBadge.textContent = 'مُعَدَّلَة';
            amendedBadge.style.display = 'inline-block';
        } else if (amendedBadge) {
            amendedBadge.style.display = 'none';
        }

        // 1. التاريخ والبيان والملحوظات (تحديث كامل دائماً حتى لا تبقى بيانات فاتورة سابقة)
        const rawDate = String(data.date || data.savedAt || data.createdAt || '').split('T')[0].split(' ')[0];
        if (document.getElementById('hdr-date') && rawDate) {
            document.getElementById('hdr-date').value = rawDate;
        }
        const descVal = String(data.description ?? data.notes ?? data.remark ?? '');
        const notesVal = String(data.notes ?? data.description ?? data.remark ?? '');
        if (document.getElementById('hdr-description')) document.getElementById('hdr-description').value = descVal;
        if (document.getElementById('inv-notes')) document.getElementById('inv-notes').value = notesVal;

        // 2. المستودع ومركز التكلفة (يدعم المعرف أو الاسم العربي)
        const itemsList = data.items || data.products || [];
        const firstIt = itemsList.length > 0 ? itemsList[0] : null;
        const rawWh = data.warehouse || data.warehouseId || firstIt?.warehouseId || firstIt?.warehouse || '';
        const whEl = document.getElementById('hdr-warehouse');
        if (whEl && rawWh) {
            const matchedWh = (typeof WAREHOUSES !== 'undefined' ? WAREHOUSES : []).find(w => String(w.id) === String(rawWh) || w.name === rawWh);
            const whVal = matchedWh ? matchedWh.id : rawWh;
            if (!Array.from(whEl.options || []).some(o => o.value === whVal)) {
                const opt = document.createElement('option');
                opt.value = whVal;
                opt.textContent = matchedWh ? matchedWh.name : rawWh;
                whEl.appendChild(opt);
            }
            whEl.value = whVal;
        }

        const rawCc = data.costCenter || firstIt?.costCenterId || firstIt?.costCenter || '';
        const ccEl = document.getElementById('hdr-cost-center');
        if (ccEl && rawCc) {
            const matchedCc = (typeof COST_CENTERS !== 'undefined' ? COST_CENTERS : []).find(c => String(c.id) === String(rawCc) || c.name === rawCc);
            const ccVal = matchedCc ? matchedCc.id : rawCc;
            if (!Array.from(ccEl.options || []).some(o => o.value === ccVal)) {
                const opt = document.createElement('option');
                opt.value = ccVal;
                opt.textContent = matchedCc ? matchedCc.name : rawCc;
                ccEl.appendChild(opt);
            }
            ccEl.value = ccVal;
        }

        // 3. العملة وسعر الصرف
        if (data.currency && document.getElementById('hdr-currency')) {
            document.getElementById('hdr-currency').value = data.currency;
        }
        const exRateLoaded = data.exchangeRate ?? data.rate;
        if (exRateLoaded !== undefined && document.getElementById('hdr-exchange-rate')) {
            document.getElementById('hdr-exchange-rate').value = exRateLoaded;
            document.getElementById('hdr-exchange-rate').disabled = (data.currency === 'SDG');
        }

        // 4. العميل (يدعم البحث بالـ ID أو الاسم العربي المباشر)
        const custIdOrName = data.customer || data.customerId || data.customerName || '';
        const c = (typeof CUSTOMERS !== 'undefined' ? CUSTOMERS : []).find(x =>
            String(x.id) === String(data.customer || data.customerId || '') ||
            (data.customerName && x.name === data.customerName) ||
            (custIdOrName && x.name === custIdOrName)
        );
        if (c) {
            selectCustomer(c.id, c.name);
        } else {
            const fallbackCustName = data.customerName || (typeof data.customer === 'string' && !data.customer.startsWith('C-') ? data.customer : '') || 'عميل نقدي عام';
            if (document.getElementById('hdr-customer')) document.getElementById('hdr-customer').value = data.customer || data.customerId || 'walk-in';
            if (document.getElementById('hdr-customer-search')) document.getElementById('hdr-customer-search').value = fallbackCustName;
            updateLedgerButton();
            onCustomerChange();
        }

        // 5. الأصناف وأسطر الفاتورة (الكمية، السعر، الوحدة، المخزن، الملحوظة)
        let sumItemDiscount = 0;
        let sumItemTax = 0;
        let sumItemLabor = 0;

        if (itemsList && itemsList.length) {
            itemsList.forEach(i => {
                addRow(true, true); // silent and skip render
                const r = rows[rows.length - 1];

                let resolvedItemId = i.itemId || i.id || i.item_id || '';
                const rawName = (i.itemName || i.name || '').trim();
                const unitStr = (i.selectedUnit || i.unit || i.unitName || '').trim();
                let matchedItem = (typeof ITEMS !== 'undefined' ? ITEMS : []).find(x =>
                    (resolvedItemId && String(x.id) === String(resolvedItemId)) ||
                    (rawName && x.name && x.name.trim() === rawName)
                );
                if (!matchedItem && rawName && typeof ITEMS !== 'undefined' && Array.isArray(ITEMS)) {
                    const synId = resolvedItemId || ('it_sync_' + rawName);
                    const defU = unitStr || 'قطعة';
                    matchedItem = {
                        id: synId,
                        name: rawName,
                        unit: defU,
                        baseUnit: defU,
                        conversionFactor: 1,
                        bundleFactor: 1,
                        price: parseFloat(i.price ?? i.rate ?? 0) || 0,
                        sellingPrice: parseFloat(i.price ?? i.rate ?? 0) || 0,
                        unitsArray: [{ name: defU, unitName: defU, factor: parseFloat(i.customFactor ?? i.factor ?? 1) || 1, price: parseFloat(i.price ?? i.rate ?? 0) || 0 }]
                    };
                    ITEMS.push(matchedItem);
                }
                if (matchedItem) {
                    resolvedItemId = matchedItem.id;
                    if (unitStr) {
                        const uArr = typeof extractItemUnits === 'function' ? extractItemUnits(matchedItem) : (matchedItem.unitsArray || []);
                        if (!uArr.some(u => u.name === unitStr || u.unitName === unitStr)) {
                            uArr.push({ name: unitStr, unitName: unitStr, factor: parseFloat(i.customFactor ?? i.factor ?? 1) || 1, price: parseFloat(i.price ?? i.rate ?? 0) || 0 });
                        }
                        matchedItem.unitsArray = uArr;
                    }
                }

                r.itemId = resolvedItemId || rawName || 'item-custom';
                r.itemName = rawName || (matchedItem ? matchedItem.name : '');
                r.name = r.itemName;
                r.selectedUnit = unitStr || (matchedItem ? matchedItem.unit : 'حبة');
                r.unit = r.selectedUnit;
                let resolvedRowFactor = parseFloat(i.customFactor ?? i.factor ?? i.unitFactor ?? 0);
                if ((!resolvedRowFactor || resolvedRowFactor <= 1) && matchedItem && Array.isArray(matchedItem.unitsArray)) {
                    const matchedU = matchedItem.unitsArray.find(u => String(u.name || u.unitName || '').trim() === String(r.selectedUnit || '').trim());
                    if (matchedU && parseFloat(matchedU.factor) > 1) {
                        resolvedRowFactor = parseFloat(matchedU.factor);
                    }
                }
                r.customFactor = resolvedRowFactor > 0 ? resolvedRowFactor : 1;
                r.quantity = parseFloat(i.quantity !== undefined ? i.quantity : (i.qty !== undefined ? i.qty : 1)) || 0;
                r.qty = r.quantity;
                if (i.customBaseQty !== undefined) r.customBaseQty = i.customBaseQty;
                r.price = parseFloat(i.price !== undefined ? i.price : (i.rate !== undefined ? i.rate : 0)) || 0;
                if (i.fcPrice !== undefined) r.fcPrice = i.fcPrice;

                const rowWhRaw = i.warehouseId || i.warehouse || data.warehouse || data.warehouseId || '';
                const rowWhMatch = (typeof WAREHOUSES !== 'undefined' ? WAREHOUSES : []).find(w => String(w.id) === String(rowWhRaw) || w.name === rowWhRaw);
                r.warehouseId = rowWhMatch ? rowWhMatch.id : rowWhRaw;
                r.warehouse = rowWhMatch ? rowWhMatch.name : rowWhRaw;

                const rowCcRaw = i.costCenterId || i.costCenter || data.costCenter || '';
                const rowCcMatch = (typeof COST_CENTERS !== 'undefined' ? COST_CENTERS : []).find(cc => String(cc.id) === String(rowCcRaw) || cc.name === rowCcRaw);
                r.costCenterId = rowCcMatch ? rowCcMatch.id : rowCcRaw;

                if (i.qrCode) r.qrCode = i.qrCode;
                r.note = i.note ?? i.notes ?? notesVal ?? '';
                r.notes = r.note;
                if (i.buyPrice !== undefined) r.buyPrice = i.buyPrice;
                if (i.sellPrice !== undefined) r.sellPrice = i.sellPrice;

                sumItemDiscount += parseFloat(i.discount || 0) || 0;
                sumItemTax += parseFloat(i.tax || 0) || 0;
                sumItemLabor += parseFloat(i.labor || 0) || 0;
            });
        }

        // 6. المصروفات والتسويات (الخصم، الضريبة، الإضافات، العتالة، الترحيل)
        const laborVal = data.laborCost ?? data.labor ?? sumItemLabor ?? 0;
        const transportVal = data.transportCost ?? data.transport ?? 0;
        const discountVal = data.discountAmt ?? data.discountCost ?? data.discount ?? sumItemDiscount ?? 0;
        const taxVal = data.taxAmt ?? data.taxCost ?? data.vatAmount ?? data.tax ?? sumItemTax ?? 0;
        const additionVal = data.additionAmt ?? data.additionsCost ?? 0;

        if (document.getElementById('t-labor')) document.getElementById('t-labor').value = laborVal;
        if (document.getElementById('t-transport')) document.getElementById('t-transport').value = transportVal;
        if (document.getElementById('discount-amt')) document.getElementById('discount-amt').value = discountVal;
        if (document.getElementById('tax-amt')) document.getElementById('tax-amt').value = taxVal;
        if (document.getElementById('addition-amt')) document.getElementById('addition-amt').value = additionVal;

        renderGrid();
        recalcAll();
        loadPaymentDataIntoUI(data);
        if (typeof updateActionButtonsVisibility === 'function') updateActionButtonsVisibility();

        // Apply strict lock state if posted or preview-only
        setInvoiceLockState(isLocked, isPosted, currentViewedInvoiceNo);

        if (window.renderDocumentUserBadge) {
            window.renderDocumentUserBadge('sales-user-audit-container', data, false);
        }

        return true;
    } catch(e) {
        console.error('Error loading invoice', e);
        alert('حدث خطأ أثناء تحميل الفاتورة:\n' + e.message + '\n' + e.stack);
        return false;
    }
}

// ════════════════════════════════════════
//  CUSTOMERS DROPDOWN LOGIC
// ════════════════════════════════════════
function renderCustomerDropdown(filter = '') {
    const listEl = document.getElementById('customer-dropdown-list');
    if (!listEl) return;
    
    listEl.innerHTML = '';
    const term = filter.toLowerCase().trim();
    const normalizedTerm = window.normalizeArabic ? window.normalizeArabic(term) : term;
    
    try {
        let localMatches = CUSTOMERS;
        if (normalizedTerm) {
            const searchWords = normalizedTerm.split(/\s+/).filter(w => w.length > 0);
            
            localMatches = CUSTOMERS.filter(c => {
                const normName = window.normalizeArabic ? window.normalizeArabic(c.name) : c.name.toLowerCase();
                const normPhone = String(c.phone || '');
                const normEmail = String(c.email || '').toLowerCase();
                
                return searchWords.every(word => 
                    normName.includes(word) || 
                    normPhone.includes(word) || 
                    normEmail.includes(word)
                );
            });
        }

        const finalMatches = Array.from(new Map(localMatches.map(m => [String(m.id), m])).values()).slice(0, 50);

        if (finalMatches.length === 0) {
            listEl.innerHTML = '<div class="custom-dropdown-empty">لا توجد نتائج مطابقة للبحث.<br><small style="color:#888;">(إجمالي العملاء: ' + CUSTOMERS.length + ')</small></div>';
            return;
        }

        finalMatches.forEach(c => {
            const item = document.createElement('div');
            item.className = 'custom-dropdown-item';
            
            const nameH = window.highlightSearchMatches ? window.highlightSearchMatches(c.name, filter) : c.name;
            const phoneH = c.phone ? (window.highlightSearchMatches ? window.highlightSearchMatches(String(c.phone), filter) : c.phone) : '';
            const emailH = c.email ? (window.highlightSearchMatches ? window.highlightSearchMatches(String(c.email), filter) : c.email) : '';

            item.dataset.rcAccountId = (c.isSupplier ? 'supp-' : 'cust-') + String(c.id).replace(/^(cust|supp)-/, '');
            item.dataset.rcAccountName = c.name || '';
            item.dataset.rcAccountPhone = c.phone || c.whatsapp || '';
            item.dataset.rcAccountType = c.isSupplier ? 'supplier' : 'customer';
            const dualBadge = (c.isDualPartner || c.isSupplier) ? '<span style="display:inline-flex; align-items:center; gap:5px; font-size:0.74rem; background:linear-gradient(135deg,rgba(124,58,237,0.32),rgba(79,70,229,0.26)); color:#f5f3ff; border:1.5px solid #a78bfa; padding:2px 9px; border-radius:999px; font-weight:900; box-shadow:0 2px 8px rgba(139,92,246,0.25);"><span>عميل مزدوج (عميل ومورد)</span><span style="display:inline-flex;align-items:center;justify-content:center;width:15px;height:15px;border-radius:4px;background:#10b981;color:#fff;font-size:0.68rem;">✓</span></span>' : '';
            item.innerHTML = `<div style="display: flex; justify-content: space-between; align-items: center; width: 100%; text-align: right; dir: rtl; padding: 6px 4px;"><div style="display: inline-flex; align-items: center; gap: 10px; flex-wrap: wrap;"><span style="font-weight: 800; font-size: 1.35rem; color: #6ee7b7; text-shadow: 0 0 6px rgba(110,231,183,0.2);">${nameH}</span>${dualBadge}${emailH ? `<span style="font-size:0.85rem; color:#64748b;">[${emailH}]</span>` : ''}</div></div>`;
            item.onmousedown = () => selectCustomer(c.id, c.name); 
            item.onpointerdown = () => selectCustomer(c.id, c.name);
            listEl.appendChild(item);
        });
        if (typeof GridCustomizer !== 'undefined') {
            GridCustomizer.attachEvents();
            GridCustomizer.applyStyles();
        }
    } catch (e) {
        console.error(e);
        listEl.innerHTML = '<div class="custom-dropdown-empty">حدث خطأ داخلي</div>';
    }
}

function showCustomerDropdown() {
    renderCustomerDropdown(document.getElementById('hdr-customer-search').value);
    const listEl = document.getElementById('customer-dropdown-list');
    if (listEl) {
        listEl.classList.add('show');
        listEl.style.display = 'block';
    }
}

let hideDropdownTimeout;

function hideCustomerDropdownDelayed() {
    clearTimeout(hideDropdownTimeout);
    hideDropdownTimeout = setTimeout(() => {
        if (document.activeElement && document.activeElement.id === 'hdr-customer-search') {
            return;
        }

        const listEl = document.getElementById('customer-dropdown-list');
        if(listEl) {
            listEl.classList.remove('show');
            listEl.style.display = 'none';
        }
        
        const idVal = document.getElementById('hdr-customer').value;
        const searchVal = document.getElementById('hdr-customer-search').value.trim();
        if (idVal) {
            const cust = CUSTOMERS.find(c => String(c.id) === String(idVal));
            if (cust && cust.name !== searchVal) {
                document.getElementById('hdr-customer-search').value = cust.name;
            }
        } else if (searchVal) {
            const exactMatch = CUSTOMERS.find(c => c.name === searchVal);
            if (exactMatch) {
                selectCustomer(exactMatch.id, exactMatch.name);
            }
        }
        if (typeof window.autoFitHeaderFields === 'function') window.autoFitHeaderFields();
    }, 200);
}

function filterCustomerDropdown() {
    document.getElementById('hdr-customer').value = '';
    updateLedgerButton();
    onCustomerChange();
    renderCustomerDropdown(document.getElementById('hdr-customer-search').value);
    const listEl = document.getElementById('customer-dropdown-list');
    if (listEl) {
        listEl.style.display = 'block';
        listEl.classList.add('show');
    }
    if (typeof window.autoFitHeaderFields === 'function') window.autoFitHeaderFields();
}

function selectCustomer(id, name) {
    document.getElementById('hdr-customer').value = id;
    const searchEl = document.getElementById('hdr-customer-search');
    if (searchEl) {
        searchEl.value = name;
        searchEl.blur();
    }
    const cList = document.getElementById('customer-dropdown-list');
    if (cList) {
        cList.classList.remove('show');
        cList.style.display = 'none';
    }
    updateLedgerButton();
    onCustomerChange();
    if (typeof window.autoFitHeaderFields === 'function') window.autoFitHeaderFields();
}

function updateLedgerButton() {
    const custVal = document.getElementById('hdr-customer') ? document.getElementById('hdr-customer').value : '';
    const btn = document.getElementById('hdr-customer-ledger-btn');
    if (btn) {
        btn.style.display = 'inline-flex';
        btn.style.opacity = (custVal && custVal !== 'walk-in') ? '1' : '0.88';
    }
}

window.openCustomerLedgerFromHeader = function() {
    const custVal = document.getElementById('hdr-customer')?.value || '';
    const custName = document.getElementById('hdr-customer-search')?.value.trim() || '';
    if (custVal && custVal !== 'walk-in') {
        if (typeof openGeneralLedgerForAccount === 'function') {
            openGeneralLedgerForAccount('cust-' + custVal);
        } else {
            window.open('general-ledger.php?accountId=' + encodeURIComponent('cust-' + custVal), '_blank');
        }
    } else if (custName) {
        window.open('general-ledger.php?name=' + encodeURIComponent(custName), '_blank');
    } else {
        window.open('general-ledger.php', '_blank');
    }
};

function onCustomerChange() {
    updateLedgerButton();
    const id = document.getElementById('hdr-customer').value;
    const cust = CUSTOMERS.find(c => String(c.id) === String(id));
    const cur = document.getElementById('hdr-currency').value;
    const strip = document.getElementById('fin-strip');
    const badge = document.getElementById('fin-status-badge');

    if (!cust || id === '') {
        ['fin-ledger','fin-checks','fin-total-debt','fin-credit-limit','fin-remaining'].forEach(el => {
            const dom = document.getElementById(el);
            if (dom) dom.textContent = '0';
        });
        if (strip) strip.classList.remove('visible');
        if (badge) badge.style.display = 'none';
        if (typeof window.autoFitHeaderFields === 'function') window.autoFitHeaderFields();
        return;
    }

    const cLedger = parseFloat(cust.ledger) || 0;
    const cChecks = parseFloat(cust.checks) || 0;
    const cCreditLimit = parseFloat(cust.creditLimit) || 0;
    const totalDebt = cLedger + cChecks;
    const remaining = cCreditLimit - totalDebt;
    const conv = (v) => (typeof window.convFinStripVal === 'function') ? window.convFinStripVal(v) : v;

    if (document.getElementById('fin-ledger')) document.getElementById('fin-ledger').textContent = fmtNum(conv(cLedger));
    if (document.getElementById('fin-checks')) document.getElementById('fin-checks').textContent = fmtNum(conv(cChecks));
    if (document.getElementById('fin-total-debt')) document.getElementById('fin-total-debt').textContent = fmtNum(conv(totalDebt));
    if (document.getElementById('fin-credit-limit')) document.getElementById('fin-credit-limit').textContent = fmtNum(conv(cCreditLimit));
    if (document.getElementById('fin-remaining')) document.getElementById('fin-remaining').textContent = fmtNum(conv(remaining));

    if (strip) {
        strip.classList.remove('visible');
        requestAnimationFrame(() => requestAnimationFrame(() => strip.classList.add('visible')));
    }

    if (badge) {
        const txtEl = document.getElementById('fin-status-txt') || document.getElementById('fin-status-msg');
        const dot = badge.querySelector('.status-dot');
        if (cust.status === 'blacklisted') {
            if (dot) dot.className = 'status-dot danger';
            if (txtEl) txtEl.textContent = '⛔ قائمة سوداء';
            showToast('تحذير: هذا العميل في القائمة السوداء!', 'error', 5000);
        } else if (remaining > 20000) {
            if (dot) dot.className = 'status-dot good';
            if (txtEl) txtEl.textContent = '✅ ائتمان جيد';
        } else if (remaining > 0) {
            if (dot) dot.className = 'status-dot warn';
            if (txtEl) txtEl.textContent = '⚠️ ائتمان منخفض';
        } else {
            if (dot) dot.className = 'status-dot danger';
            if (txtEl) txtEl.textContent = '🚫 تجاوز الحد';
        }
        badge.style.display = 'inline-flex';
    }
    if (typeof window.autoFitHeaderFields === 'function') window.autoFitHeaderFields();
}

// ════════════════════════════════════════
//  ITEMS DROPDOWN LOGIC
// ════════════════════════════════════════
function _syncSalesItemsFast(extraList) {
    if (!window._salesPreloadedSynced) {
        window._salesPreloadedSynced = true;
        const pre = window._PRELOADED_ITEMS || [];
        extraList = pre.concat(extraList || []);
    }
    if (!extraList || !extraList.length) return false;
    const idMap = new Map(ITEMS.map(i => [String(i.id), i]));
    let added = false;
    extraList.forEach(item => {
        if (!item || !item.id) return;
        const key = String(item.id);
        let existing = idMap.get(key);
        const baseUnit = item.baseUnit || item.mainUnit || item.unit || 'قطعة';
        const unitsArray = extractItemUnits(item);
        let sp = String(item.sellingPrice || item.salePrice || item.price || 0).replace(/,/g, '');
        if (!existing) {
            existing = { id: item.id, name: item.name || 'صنف', unit: baseUnit, baseUnit, conversionFactor: 1, bundleFactor: parseFloat(item.bundleFactor) || 1, price: parseFloat(sp) || 0, actualStock: {}, reservedStock: {}, units: item.units || [], unitsArray, barcode: item.barcode || '', maxDiscount: item.maxDiscount || 0, status: item.status || 'active' };
            ITEMS.push(existing);
            idMap.set(key, existing);
            added = true;
        } else {
            existing.units = item.units || existing.units;
            existing.unitsArray = unitsArray;
        }
    });
    return added;
}

async function renderItemDropdown(rowId, isMobile = false, filter = '') {
    const prefix = isMobile ? 'm-' : '';
    const listEl = document.getElementById(`${prefix}item-dropdown-list-${rowId}`);
    if (!listEl) return;
    const term = filter.toLowerCase().trim();
    try {
        _syncSalesItemsFast();
        const matchFn = i => {
            if (!i) return false;
            if (!term) return true;
            const normName = (i.name || '').toLowerCase();
            const bcMatches = i.barcode && i.barcode.toLowerCase().includes(term);
            const unitBcMatches = Array.isArray(i.units) && i.units.some(u => u.barcode && u.barcode.toLowerCase().includes(term));
            return normName.includes(term) || bcMatches || unitBcMatches;
        };
        let finalMatches = ITEMS.filter(matchFn);
        if (finalMatches.length === 0 && !window._salesItemsApiFetched) {
            window._salesItemsApiFetched = true;
            const token = localStorage.getItem('token');
            fetch('api/items_search.php?q=' + encodeURIComponent(term), { headers: token ? { 'Authorization': 'Bearer ' + token } : {} })
                .then(r => r.json()).then(raw => { if (Array.isArray(raw) && _syncSalesItemsFast(raw)) renderItemDropdown(rowId, isMobile, filter); }).catch(() => {});
        }

        if (finalMatches.length === 0) {
            listEl.innerHTML = '<div class="custom-dropdown-empty">لا توجد نتائج مطابقة.<br><small style="color:#888;">(حاول استخدام اسم آخر)</small></div>';
            return;
        }

        listEl.innerHTML = '';
        finalMatches.slice(0, 50).forEach((existing, idx) => {
            const div = document.createElement('div');
            div.className = 'custom-dropdown-item' + (idx === 0 ? ' active' : '');
            div.setAttribute('data-item-id', existing.id);

            let displayText = `<strong>${existing.name}</strong>`;
            if (existing.barcode) displayText += ` <span style="font-size:0.8rem; color:#888;">[${existing.barcode}]</span>`;
            
            div.innerHTML = `<div style="display:flex; justify-content:space-between; align-items:center; width:100%;">
                <span>${displayText}</span>
            </div>`;
            
            const doSelect = (e) => {
                if (e) {
                    e.preventDefault();
                    e.stopPropagation();
                }
                selectRowItem(rowId, existing.id, isMobile);
            };
            div.onmousedown = doSelect;
            div.onpointerdown = doSelect;
            div.onclick = doSelect;
            listEl.appendChild(div);
        });
    } catch (e) {
        console.error(e);
        listEl.innerHTML = '<div class="custom-dropdown-empty">خطأ في الاتصال</div>';
    }
}

function applyItemToRowDOM(rowId, item, selectedUnit) {
    if (!item) return;
    const units = extractItemUnits(item);
    const chosenUnit = selectedUnit || (units.length > 0 ? units[0].name : (item.unit || item.baseUnit || ''));
    const chosenFactor = (units.find(u => u.name === chosenUnit) || {}).factor || 1;
    const chosenPrice = (units.find(u => u.name === chosenUnit) || {}).price || parseFloat(item.sellingPrice || item.price || 0) || 0;

    // 1. Update Desktop DOM elements directly
    const itemInput = document.getElementById(`item-search-${rowId}`);
    if (itemInput) itemInput.value = item.name;

    const unitSelects = document.querySelectorAll(`select[data-unit-select="${rowId}"], #grid-body tr [data-col-id="col_unit"] select`);
    unitSelects.forEach(sel => {
        if (units.length > 0) {
            sel.innerHTML = units.map(u => `<option value="${u.name}" ${u.name === chosenUnit ? 'selected' : ''}>${u.name}</option>`).join('');
            sel.value = chosenUnit;
        } else {
            sel.innerHTML = `<option value="${chosenUnit || 'قطعة'}" selected>${chosenUnit || 'قطعة'}</option>`;
        }
    });

    const factorInputs = document.querySelectorAll(`input[data-factor-input="${rowId}"], #grid-body tr [data-col-id="col_factor"] input`);
    factorInputs.forEach(inp => {
        inp.value = fmtNum(chosenFactor, 'col_factor');
    });

    const priceInputs = document.querySelectorAll(`input[data-price-input="${rowId}"], #grid-body tr [data-col-id="col_price"] input`);
    priceInputs.forEach(inp => {
        if (!inp.value || inp.value === '0' || inp.value === '0.00') {
            inp.value = fmtNum(chosenPrice, 'col_price');
        }
    });

    // 2. Update Mobile DOM elements directly
    const mItemInput = document.getElementById(`m-item-search-${rowId}`);
    if (mItemInput) mItemInput.value = item.name;

    const mUnitSelects = document.querySelectorAll(`select[data-m-unit-select="${rowId}"]`);
    mUnitSelects.forEach(sel => {
        if (units.length > 0) {
            sel.innerHTML = units.map(u => `<option value="${u.name}" ${u.name === chosenUnit ? 'selected' : ''}>${u.name}</option>`).join('');
            sel.value = chosenUnit;
        } else {
            sel.innerHTML = `<option value="${chosenUnit || 'قطعة'}" selected>${chosenUnit || 'قطعة'}</option>`;
        }
    });
}

function selectRowItem(rowId, itemId, isMobile = false) {
    const prefix = isMobile ? 'm-' : '';
    
    // Hide ALL open dropdown lists immediately
    document.querySelectorAll('.custom-dropdown-list').forEach(el => {
        el.classList.remove('show');
        el.style.display = 'none';
    });

    const searchInput = document.getElementById(`${prefix}item-search-${rowId}`);
    if (searchInput) {
        searchInput.blur();
    }

    // Ensure item exists in ITEMS
    let item = ITEMS.find(i => String(i.id) === String(itemId));
    if (!item) {
        try {
            const raw = (window._PRELOADED_ITEMS || JSON.parse(localStorage.getItem('erp_items_v1')) || []).find(i => String(i.id) === String(itemId));
            if (raw) {
                item = raw;
                item.unitsArray = extractItemUnits(item);
                ITEMS.push(item);
            }
        } catch(e) {}
    }

    // Immediate in-place DOM population before grid rebuild
    if (item) {
        applyItemToRowDOM(rowId, item);
    }

    updateRow(rowId, 'itemId', itemId);
    renderGrid();
    recalcAll();

    // Secondary guarantee in-place DOM population after grid rebuild
    if (item) {
        applyItemToRowDOM(rowId, item);
    }

    // Auto-focus quantity column on the selected row
    setTimeout(() => {
        const trIndex = rows.findIndex(r => r.id === rowId);
        if (trIndex !== -1) {
            const tr = document.querySelectorAll('#grid-body tr')[trIndex];
            if (tr) {
                const qtyInput = tr.querySelector('[data-col-id="col_qty"] input');
                if (qtyInput) {
                    qtyInput.focus();
                    qtyInput.select();
                }
            }
        }
    }, 50);
}

function showItemDropdown(rowId, isMobile = false) {
    const prefix = isMobile ? 'm-' : '';
    renderItemDropdown(rowId, isMobile, '');
    const listEl = document.getElementById(`${prefix}item-dropdown-list-${rowId}`);
    if (listEl) {
        listEl.style.display = 'block';
        listEl.classList.add('show');
    }
}

function hideItemDropdownDelayed(rowId, isMobile = false) {
    setTimeout(() => {
        const prefix = isMobile ? 'm-' : '';
        const listEl = document.getElementById(`${prefix}item-dropdown-list-${rowId}`);
        if (listEl) { 
            listEl.classList.remove('show'); 
            listEl.style.display = 'none'; 
        }
        
        const row = rows.find(r => r.id === rowId);
        const searchEl = document.getElementById(`${prefix}item-search-${rowId}`);
        if (searchEl) {
            const val = searchEl.value.trim().toLowerCase();
            // If row has no itemId selected but user typed or scanned something, auto-select best match
            if ((!row || !row.itemId) && val !== '') {
                const exactItem = ITEMS.find(i => (i.name && i.name.toLowerCase() === val) || (i.barcode && i.barcode.toLowerCase() === val));
                if (exactItem) {
                    selectRowItem(rowId, exactItem.id, isMobile);
                    return;
                }
                const partialItem = ITEMS.find(i => i.name && i.name.toLowerCase().includes(val));
                if (partialItem) {
                    selectRowItem(rowId, partialItem.id, isMobile);
                    return;
                }
            }

            if (row && row.itemId) {
                const item = ITEMS.find(i => String(i.id) === String(row.itemId));
                if (item) {
                    searchEl.value = item.name;
                }
            } else {
                searchEl.value = '';
                // Automatically remove empty row if there are multiple rows and this row has no item
                if (row && !row.itemId && rows.length > 1 && (!row.quantity || row.quantity === 0)) {
                    removeRow(rowId, true);
                    return;
                }
            }
        }
    }, 200);
}

function filterItemDropdown(rowId, isMobile = false) {
    const prefix = isMobile ? 'm-' : '';
    const searchEl = document.getElementById(`${prefix}item-search-${rowId}`);
    renderItemDropdown(rowId, isMobile, searchEl.value);
    const listEl = document.getElementById(`${prefix}item-dropdown-list-${rowId}`);
    if (listEl) {
        listEl.style.display = 'block';
        listEl.classList.add('show');
    }
}

function handleItemSearchKeydown(event, rowId, isMobile = false) {
    const prefix = isMobile ? 'm-' : '';
    const listEl = document.getElementById(`${prefix}item-dropdown-list-${rowId}`);
    const searchEl = document.getElementById(`${prefix}item-search-${rowId}`);
    const typedVal = searchEl ? searchEl.value.trim().toLowerCase() : '';

    if (event.key === 'Enter' || event.key === 'Tab') {
        event.preventDefault();
        
        // 1. Check exact match by barcode or name in ITEMS
        if (typedVal !== '') {
            const exactItem = ITEMS.find(i => (i.name && i.name.toLowerCase() === typedVal) || (i.barcode && i.barcode.toLowerCase() === typedVal));
            if (exactItem) {
                selectRowItem(rowId, exactItem.id, isMobile);
                return;
            }
        }

        // 2. Check highlighted or first item in dropdown list
        if (listEl && listEl.style.display !== 'none') {
            const items = Array.from(listEl.querySelectorAll('.custom-dropdown-item'));
            if (items.length > 0) {
                let activeIdx = items.findIndex(el => el.classList.contains('active'));
                const selectedEl = (activeIdx !== -1) ? items[activeIdx] : items[0];
                if (selectedEl) {
                    const itemId = selectedEl.getAttribute('data-item-id');
                    if (itemId) {
                        selectRowItem(rowId, itemId, isMobile);
                        return;
                    }
                }
            }
        }

        // 3. Check partial match in ITEMS
        if (typedVal !== '') {
            const partialItem = ITEMS.find(i => i.name && i.name.toLowerCase().includes(typedVal));
            if (partialItem) {
                selectRowItem(rowId, partialItem.id, isMobile);
                return;
            }
        }
        return;
    }

    if (!listEl || listEl.style.display === 'none') {
        if (event.key === 'ArrowDown') {
            showItemDropdown(rowId, isMobile);
            event.preventDefault();
        }
        return;
    }

    const items = Array.from(listEl.querySelectorAll('.custom-dropdown-item'));
    if (items.length === 0) return;

    let activeIdx = items.findIndex(el => el.classList.contains('active'));

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (activeIdx !== -1) items[activeIdx].classList.remove('active');
        activeIdx = (activeIdx + 1) % items.length;
        items[activeIdx].classList.add('active');
        items[activeIdx].scrollIntoView({ block: 'nearest' });
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (activeIdx !== -1) items[activeIdx].classList.remove('active');
        activeIdx = (activeIdx - 1 + items.length) % items.length;
        items[activeIdx].classList.add('active');
        items[activeIdx].scrollIntoView({ block: 'nearest' });
    } else if (event.key === 'Escape') {
        listEl.style.display = 'none';
        listEl.classList.remove('show');
    }
}

// ════════════════════════════════════════
//  QUICK ITEM ADD LOGIC
// ════════════════════════════════════════
async function renderQuickItemDropdown(filter = '') {
    const listEl = document.getElementById('quick-item-dropdown-list');
    if (!listEl) return;
    const term = filter.toLowerCase().trim();
    try {
        _syncSalesItemsFast();
        const finalMatches = ITEMS.filter(i => {
            if (!i) return false;
            if (!term) return true;
            const normName = (i.name || '').toLowerCase();
            const bcMatches = i.barcode && i.barcode.toLowerCase().includes(term);
            const unitBcMatches = Array.isArray(i.units) && i.units.some(u => u.barcode && u.barcode.toLowerCase().includes(term));
            return normName.includes(term) || bcMatches || unitBcMatches;
        });

        if (finalMatches.length === 0) {
            listEl.innerHTML = '<div class="custom-dropdown-empty">لا توجد نتائج مطابقة.<br><small style="color:#888;">(حاول استخدام اسم آخر)</small></div>';
            return;
        }

        listEl.innerHTML = '';
        finalMatches.slice(0, 50).forEach((existing, idx) => {
            const div = document.createElement('div');
            div.className = 'custom-dropdown-item' + (idx === 0 ? ' active' : '');
            div.setAttribute('data-item-id', existing.id);

            let displayText = `<strong>${existing.name}</strong>`;
            if (existing.barcode) displayText += ` <span style="font-size:0.8rem; color:#888;">[${existing.barcode}]</span>`;

            div.innerHTML = `<div style="display:flex; justify-content:space-between; align-items:center; width:100%;">
                <span>${displayText}</span>
            </div>`;
            div.onmousedown = () => { selectQuickItem(existing.id); };
            div.onpointerdown = () => { selectQuickItem(existing.id); };
            div.onclick = () => { selectQuickItem(existing.id); };
            listEl.appendChild(div);
        });
    } catch (e) {
        console.error(e);
        listEl.innerHTML = '<div class="custom-dropdown-empty">خطأ في الاتصال</div>';
    }
}

function showQuickItemDropdown() {
    renderQuickItemDropdown('');
    const listEl = document.getElementById('quick-item-dropdown-list');
    if (listEl) {
        listEl.classList.add('show');
        listEl.style.display = 'block';
    }
}

function hideQuickItemDropdownDelayed() {
    setTimeout(() => {
        const listEl = document.getElementById('quick-item-dropdown-list');
        if(listEl) {
            listEl.classList.remove('show');
            listEl.style.display = 'none';
        }
    }, 200);
}

function filterQuickItemDropdown() {
    const searchEl = document.getElementById('quick-item-search');
    renderQuickItemDropdown(searchEl.value);
    const listEl = document.getElementById('quick-item-dropdown-list');
    if (listEl) {
        listEl.classList.add('show');
        listEl.style.display = 'block';
    }
}

function handleQuickItemSearchKeydown(event) {
    const listEl = document.getElementById('quick-item-dropdown-list');
    const searchEl = document.getElementById('quick-item-search');
    const typedVal = searchEl ? searchEl.value.trim().toLowerCase() : '';

    if (event.key === 'Enter' || event.key === 'Tab') {
        event.preventDefault();

        // 1. Exact match by barcode or name
        if (typedVal !== '') {
            const exactItem = ITEMS.find(i => (i.name && i.name.toLowerCase() === typedVal) || (i.barcode && i.barcode.toLowerCase() === typedVal));
            if (exactItem) {
                selectQuickItem(exactItem.id);
                return;
            }
        }

        // 2. Dropdown item
        if (listEl && listEl.style.display !== 'none') {
            const items = Array.from(listEl.querySelectorAll('.custom-dropdown-item'));
            if (items.length > 0) {
                let activeIdx = items.findIndex(el => el.classList.contains('active'));
                const selectedEl = (activeIdx !== -1) ? items[activeIdx] : items[0];
                if (selectedEl) {
                    const itemId = selectedEl.getAttribute('data-item-id');
                    if (itemId) {
                        selectQuickItem(itemId);
                        return;
                    }
                }
            }
        }

        // 3. Partial match
        if (typedVal !== '') {
            const partialItem = ITEMS.find(i => i.name && i.name.toLowerCase().includes(typedVal));
            if (partialItem) {
                selectQuickItem(partialItem.id);
                return;
            }
        }
        return;
    }

    if (!listEl || listEl.style.display === 'none') {
        if (event.key === 'ArrowDown') {
            showQuickItemDropdown();
            event.preventDefault();
        }
        return;
    }

    const items = Array.from(listEl.querySelectorAll('.custom-dropdown-item'));
    if (items.length === 0) return;

    let activeIdx = items.findIndex(el => el.classList.contains('active'));

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (activeIdx !== -1) items[activeIdx].classList.remove('active');
        activeIdx = (activeIdx + 1) % items.length;
        items[activeIdx].classList.add('active');
        items[activeIdx].scrollIntoView({ block: 'nearest' });
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (activeIdx !== -1) items[activeIdx].classList.remove('active');
        activeIdx = (activeIdx - 1 + items.length) % items.length;
        items[activeIdx].classList.add('active');
        items[activeIdx].scrollIntoView({ block: 'nearest' });
    } else if (event.key === 'Escape') {
        listEl.style.display = 'none';
        listEl.classList.remove('show');
    }
}

function selectQuickItem(itemId) {
    let targetRow = rows.find(r => !r.itemId);
    if (!targetRow) {
        addRow(true, true);
        targetRow = rows[rows.length - 1];
    }
    
    const searchEl = document.getElementById('quick-item-search');
    if (searchEl) searchEl.value = '';
    const listEl = document.getElementById('quick-item-dropdown-list');
    if (listEl) { listEl.classList.remove('show'); listEl.style.display = 'none'; }
    
    selectRowItem(targetRow.id, itemId);
}

// ════════════════════════════════════════
//  WAREHOUSE CHANGE
// ════════════════════════════════════════
function onMainWarehouseChange() {
    if (Array.isArray(rows)) {
        rows.forEach(r => { if (r) { r.warehouseId = ''; delete r.warehouse; } });
    }
    renderGrid();
    if (typeof recalcAll === 'function') recalcAll();
}

// ════════════════════════════════════════
//  ROW MANAGEMENT
// ════════════════════════════════════════
function addRow(silent = false, skipRender = false) {
    let quiet = silent;
    rowIdCounter++;
    rows.push({
        id: rowIdCounter,
        itemId: '',
        quantity: 0,
        price: 0,
        warehouseId: '',
        costCenterId: '',
        qrCode: '',
        selectedUnit: ''
    });
    if (!skipRender) renderGrid();
    if (!quiet) showToast('�� تم إضافة صنف جديد', 'success', 1500);
}

function checkAutoAddRow(rowId) {
    // Disabled auto-adding row: new rows should only be added explicitly by clicking the plus (+) button
    return;
}

function removeRow(id, quiet = false) {
    rows = rows.filter(r => r.id !== id);
    renderGrid();
    recalcAll();
    if (!quiet) showToast('🗑️ تم حذف الصنف', 'warning', 1500);
}

function updateRow(id, field, value) {
    const row = rows.find(r => r.id === id);
    if (!row) return;

    if (field === "quantity" || field === "price" || field === "customFactor" || field === "fcPrice" || field === "customBaseQty") {
        row[field] = (value === "" || isNaN(parseNum(value))) ? "" : parseNum(value);
        if (field === "price") {
            const exRate = parseNum(document.getElementById("hdr-exchange-rate").value) || 1;
            const isBaseSDG = document.getElementById("hdr-currency").value === "SDG";
            if (isBaseSDG) {
                row.fcPrice = row.price / exRate;
            } else {
                row.fcPrice = row.price * exRate;
            }
        }
        if (field === "customBaseQty") {
            let item = ITEMS.find(i => String(i.id) === String(row.itemId));
            let factor = (row.customFactor !== undefined && row.customFactor !== null && row.customFactor !== "") ? parseFloat(row.customFactor) : 1;
            if (item && row.selectedUnit) {
                const units = extractItemUnits(item);
                const su = units.find(u => u.name === row.selectedUnit);
                if (su) factor = su.factor;
            }
            const conv = item ? (item.conversionFactor || 1) : 1;
            if (factor * conv > 0) {
                row.quantity = row.customBaseQty / (factor * conv);
            }
        }
    } else {
        row[field] = value;
        if (field === "itemId") {
            row.customBaseQty = undefined;
                        let item = ITEMS.find(i => String(i.id) === String(value));
            if (!item) {
                try {
                    const rawItems = JSON.parse(localStorage.getItem('erp_items_v1')) || [];
                    const raw = rawItems.find(i => String(i.id) === String(value));
                    if (raw) {
                        item = raw;
                        // BUG FIX: ensure item is in ITEMS so renderGrid can find it
                        item.unitsArray = extractItemUnits(item);
                        if (!ITEMS.find(i => String(i.id) === String(item.id))) ITEMS.push(item);
                    }
                } catch(e) {}
            }
            if (item) {
                const units = extractItemUnits(item);
                item.unitsArray = units;
                row.price = parseFloat(item.sellingPrice || item.price || 0) || 0;
                if (units && units.length > 0) {
                    row.selectedUnit = units[0].name;
                    row.customFactor = units[0].factor;
                    if (units[0].price && units[0].price > 0) {
                        row.price = units[0].price;
                    }
                } else {
                    row.selectedUnit = item.unit || item.baseUnit || "قطعة";
                    row.customFactor = 1;
                }
            } else {
                row.selectedUnit = '';
                row.customFactor = 1;
            }
                } else if (field === "selectedUnit") {
            row.customBaseQty = undefined;
            let item = ITEMS.find(i => String(i.id) === String(row.itemId));
            if (!item) {
                try {
                    const rawItems = JSON.parse(localStorage.getItem('erp_items_v1')) || [];
                    item = rawItems.find(i => String(i.id) === String(row.itemId));
                } catch(e) {}
            }
            if (item) {
                const units = extractItemUnits(item);
                const su = units.find(u => u.name === value || u.unitName === value);
                if (su) {
                    row.customFactor = (su.factor !== undefined && su.factor !== null && su.factor !== "") ? parseFloat(su.factor) : 1;
                    if (su.price && su.price > 0) {
                        row.price = su.price;
                    } else if (su.cashPrice && su.cashPrice > 0) {
                        row.price = su.cashPrice;
                    }
                }
            }
            updateRowCalcs(id);
            recalcAll();
        }
    }
    // Live update without full re-render (keeps focus)
    updateRowCalcs(id);
    recalcAll();
}

// ════════════════════════════════════════
//  ROW CALCULATIONS (Live, no re-render)
// ════════════════════════════════════════
function getResolvedWarehouse(row) {
    return row.warehouseId || document.getElementById('hdr-warehouse').value;
}

function getRowCalcs(row) {
    const item = ITEMS.find(i => String(i.id) === String(row.itemId));
    
    let selectedUnitFactor = row.customFactor !== undefined ? row.customFactor : 1;
    let selectedUnitName = item ? item.unit : '—';

    if (row.customFactor === undefined && item && row.selectedUnit && item.unitsArray && item.unitsArray.length > 0) {
        const su = item.unitsArray.find(u => u.name === row.selectedUnit);
        if (su) selectedUnitFactor = su.factor;
    }

    if (row.selectedUnit) {
        selectedUnitName = row.selectedUnit;
    }

    const total = row.quantity * row.price;

    let baseQty = 0;
    if (row.customBaseQty !== undefined) {
        baseQty = row.customBaseQty;
    } else {
        baseQty = item ? row.quantity * selectedUnitFactor * item.conversionFactor : 0;
    }
    const bundles = item ? row.quantity * item.bundleFactor : 0;
    
    const shilaFactor = item && item.bundleFactor > 0 ? item.bundleFactor : 1;
    const shilaQty = baseQty ? Math.floor(baseQty / shilaFactor) : 0;
    const shilaRem = baseQty ? (baseQty % shilaFactor) : 0;

    const whId = getResolvedWarehouse(row);
    let availQty = '—';
    let actualQty = undefined;
    let reservedQty = 0;
    if (item) {
        if (window.InventoryRules2027 && typeof window.InventoryRules2027.getAvailableToSell === 'function') {
            const ats = window.InventoryRules2027.getAvailableToSell(item.id, whId);
            if (ats && Number.isFinite(ats.available_to_sell)) {
                actualQty = ats.actual_qty;
                reservedQty = ats.reserved_qty;
                availQty = ats.available_to_sell;
            }
        }
        if (availQty === '—') {
            if (item.actualStock && item.actualStock[whId] !== undefined) {
                actualQty = parseFloat(item.actualStock[whId]) || 0;
                reservedQty = (item.reservedStock && item.reservedStock[whId] !== undefined) ? (parseFloat(item.reservedStock[whId]) || 0) : 0;
                availQty = Math.round((actualQty - reservedQty) * 10000) / 10000;
            } else if (item.stock && item.stock[whId] !== undefined) {
                actualQty = parseFloat(item.stock[whId]) || 0;
                reservedQty = (item.reservedStock && item.reservedStock[whId] !== undefined) ? (parseFloat(item.reservedStock[whId]) || 0) : 0;
                availQty = Math.round((actualQty - reservedQty) * 10000) / 10000;
            }
        }
    }
    return { total, baseQty, bundles, shilaQty, shilaRem, availQty, actualQty, reservedQty, unit: selectedUnitName, unitFactor: selectedUnitFactor };
}

function updateRowCalcs(id) {
    const row = rows.find(r => r.id === id);
    if (!row) return;
    const calcs = getRowCalcs(row);

    // Desktop
    const totalEl = document.querySelector(`[data-total="${id}"]`);
    const baseEl = document.querySelector(`[data-base-input="${id}"]`);
    const availEl = document.querySelector(`[data-avail="${id}"]`);
    const remEl = document.querySelector(`[data-rem="${id}"]`);
    const bundleEl = document.querySelector(`[data-bundle="${id}"]`);
    const shilaEl = document.querySelector(`[data-shila="${id}"]`);
    const shilaRemEl = document.querySelector(`[data-shila-rem="${id}"]`);
    const priceEl = document.querySelector(`[data-price-input="${id}"]`);
    const fcPriceEl = document.querySelector(`[data-fcprice-input="${id}"]`);
    const factorEl = document.querySelector(`[data-factor-input="${id}"]`);

    if (totalEl) totalEl.textContent = fmtNum(calcs.total, 'col_total');
    if (factorEl && document.activeElement !== factorEl) factorEl.value = fmtNum(calcs.unitFactor, 'col_factor');
    if (baseEl && document.activeElement !== baseEl) baseEl.value = fmtNum(calcs.baseQty, 'col_baseqty');
    if (bundleEl) bundleEl.textContent = fmtNum(calcs.bundles);
    if (shilaEl) shilaEl.textContent = fmtNum(calcs.shilaQty, 'col_shila');
    if (shilaRemEl) shilaRemEl.textContent = fmtNum(calcs.shilaRem, 'col_shila_rem');
    if (priceEl && document.activeElement !== priceEl) priceEl.value = fmtNum(row.price, 'col_price');

    if (availEl) {
        availEl.textContent = calcs.availQty === '—' ? '—' : fmtNum(calcs.availQty, 'col_avail');
        availEl.className = 'g-readonly ' + (calcs.availQty !== '—' && calcs.availQty < row.quantity ? 'warn-val' : 'avail-val');
    }
    if (remEl) {
        remEl.textContent = calcs.availQty === '—' ? '—' : fmtNum(calcs.availQty - calcs.baseQty, '7');
        remEl.className = 'g-readonly ' + (calcs.availQty !== '—' && (calcs.availQty - calcs.baseQty) < 0 ? 'warn-val' : 'rem-val');
    }

    // Mobile
    const mTotal = document.querySelector(`[data-m-total="${id}"]`);
    if (mTotal) mTotal.textContent = fmtNum(calcs.total, 'col_total') + ' ' + getCurrency();

    const mFcPriceEl = document.querySelector(`[data-m-fcprice-input="${id}"]`);
    const mTotalFcEl = document.querySelector(`[data-m-total-fc="${id}"]`);
    const curVal = document.getElementById('hdr-currency')?.value || 'SDG';
    const exRateVal = parseNum(document.getElementById('hdr-exchange-rate')?.value) || 1;
    const computedFcPrice = row.fcPrice !== undefined ? parseFloat(row.fcPrice) || 0 : (curVal === 'SDG' ? (parseFloat(row.price) || 0) / exRateVal : (parseFloat(row.price) || 0) * exRateVal);
    if (mFcPriceEl && document.activeElement !== mFcPriceEl) mFcPriceEl.value = fmtNum(computedFcPrice, 'col_fcprice');
    if (mTotalFcEl) mTotalFcEl.textContent = fmtNum(computedFcPrice * (row.quantity || 0), 'col_fctotal');

    const mShilaEl = document.querySelector(`[data-m-shila="${id}"]`);
    const mShilaRemEl = document.querySelector(`[data-m-shila-rem="${id}"]`);
    if (mShilaEl) mShilaEl.textContent = fmtNum(calcs.shilaQty, 'col_shila');
    if (mShilaRemEl) mShilaRemEl.textContent = fmtNum(calcs.shilaRem, 'col_shila_rem');

    const priceHintEl = document.querySelector(`[data-price-hint="${id}"]`);
    if (priceHintEl) {
        let refPrice = 0;
        const itRef = ITEMS.find(i => String(i.id) === String(row.itemId));
        if (itRef) {
            const rawSell = parseFloat(itRef.sellingPrice || itRef.price || itRef.cashPrice || itRef.lastPurchaseCost || itRef.averageCost || itRef.costPrice) || 0;
            const uFactor = (row.customFactor !== undefined ? parseFloat(row.customFactor) : (calcs.unitFactor || 1)) || 1;
            refPrice = (curVal === 'SDG') ? (rawSell * uFactor) : ((rawSell * uFactor) / (exRateVal || 1));
        }
        const curPrice = parseNum(row.price);
        if (refPrice <= 0 && curPrice > 0) refPrice = curPrice;
        if (row.itemId && (refPrice > 0 || curPrice > 0)) {
            const baseRef = refPrice > 0 ? refPrice : curPrice;
            const diffPct = baseRef > 0 ? (((curPrice - baseRef) / baseRef) * 100) : 0;
            priceHintEl.style.display = 'block';
            if (diffPct < -5) {
                priceHintEl.setAttribute('data-lamp-state', 'red');
                priceHintEl.setAttribute('data-lamp', 'red');
                priceHintEl.innerHTML = `<span class="btn-icon pur-price-lamp lamp-red"></span><span class="btn-icon pur-price-subtxt">▼ -${Math.round(Math.abs(diffPct))}% (${fmtNum(baseRef)})</span>`;
            } else if (diffPct < -0.5) {
                priceHintEl.setAttribute('data-lamp-state', 'amber');
                priceHintEl.setAttribute('data-lamp', 'amber');
                priceHintEl.innerHTML = `<span class="btn-icon pur-price-lamp lamp-amber"></span><span class="btn-icon pur-price-subtxt">▼ -${Math.round(Math.abs(diffPct))}% (${fmtNum(baseRef)})</span>`;
            } else if (diffPct > 0.5) {
                priceHintEl.setAttribute('data-lamp-state', 'green');
                priceHintEl.setAttribute('data-lamp', 'green');
                priceHintEl.innerHTML = `<span class="btn-icon pur-price-lamp lamp-green"></span><span class="btn-icon pur-price-subtxt">▲ +${Math.round(diffPct)}% (${fmtNum(baseRef)})</span>`;
            } else {
                priceHintEl.setAttribute('data-lamp-state', 'blue');
                priceHintEl.setAttribute('data-lamp', 'blue');
                priceHintEl.innerHTML = `<span class="btn-icon pur-price-lamp lamp-blue"></span><span class="btn-icon pur-price-subtxt">● ${fmtNum(baseRef)}</span>`;
            }
        } else {
            priceHintEl.style.display = 'none';
            priceHintEl.removeAttribute('data-lamp-state');
            priceHintEl.removeAttribute('data-lamp');
        }
    }

    if (typeof window.autoFitGridCells === 'function') {
        const trEl = totalEl ? totalEl.closest('tr') : null;
        window.autoFitGridCells(trEl || undefined);
    }
}

function getCurrency() {
    return document.getElementById('hdr-currency').value;
}

// ════════════════════════════════════════
//  RENDER GRID
// ════════════════════════════════════════
function renderGrid() {
    const tbody = document.getElementById('grid-body');
    const mCards = document.getElementById('mobile-cards');
    const empty = document.getElementById('empty-state');

    tbody.innerHTML = '';
    mCards.innerHTML = '';

    if (rows.length === 0) {
        addRow(true);
        return;
    }
    empty.style.display = 'none';

    rows.forEach((row, idx) => {
        const item = ITEMS.find(i => String(i.id) === String(row.itemId));
        const calcs = getRowCalcs(row);

        const unitsList = extractItemUnits(item);
        let itemUnitsHtml = '';
        if (unitsList && unitsList.length > 0) {
            itemUnitsHtml = unitsList.map(u => `<option value="${u.name}" ${row.selectedUnit === u.name ? 'selected' : ''}>${u.name}</option>`).join('');
        } else {
            itemUnitsHtml = `<option value="${item ? (item.unit || item.baseUnit || 'قطعة') : ''}">${item ? (item.unit || item.baseUnit || '—') : '—'}</option>`;
        }

        // ── Desktop Row ──
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td data-col-id="col_num"><div class="row-num">${idx + 1}</div></td>
            <td data-col-id="col_item" style="position:relative;">
                <input type="text" class="g-input" id="item-search-${row.id}" placeholder="ابحث أو اختر الصنف..." 
                    value="${item ? item.name : ''}" autocomplete="one-time-code"
                    style="width: 100%;"
                    onfocus="this.select(); showItemDropdown(${row.id})" onkeydown="handleItemSearchKeydown(event, ${row.id})" 
                    onblur="hideItemDropdownDelayed(${row.id})" 
                    oninput="filterItemDropdown(${row.id})">
                <div class="custom-dropdown-list" id="item-dropdown-list-${row.id}" style="text-align:right; min-width: 220px; white-space: normal;">
                    <!-- populated by JS -->
                </div>
            </td>
            <td data-col-id="col_unit">
                <select class="g-select" data-unit-select="${row.id}" style="min-width: 80px;" onchange="updateRow(${row.id},'selectedUnit',this.value); renderGrid();" tabindex="-1">
                    ${itemUnitsHtml}
                </select>
            </td>
            <td data-col-id="col_factor">
                <input type="text" inputmode="decimal" class="g-input" data-factor-input="${row.id}" value="${fmtNum(calcs.unitFactor, 'col_factor')}"
                    onfocus="this.select()" oninput="updateRow(${row.id},'customFactor',this.value)"
                    onblur="this.value=parseNum(this.value)||1; checkAutoAddRow(${row.id})" style="text-align:center;">
            </td>
            <td data-col-id="col_qty"><input type="text" inputmode="decimal" class="g-input" value="${row.quantity || ''}" placeholder="0"
                onfocus="this.select()" oninput="updateRow(${row.id},'quantity',this.value)"
                onblur="this.value=parseNum(this.value)||''; checkAutoAddRow(${row.id})"></td>
            <td data-col-id="col_price" style="text-align: center; position: relative;">
                <input type="text" inputmode="decimal" class="g-input input-price" data-price-input="${row.id}" value="${fmtNum(row.price, 'col_price')}"
                    onfocus="this.select()" oninput="updateRow(${row.id},'price',this.value); if(window.autoFitSingleInput) window.autoFitSingleInput(this);"
                    onblur="this.value=fmtNum(parseNum(this.value)); checkAutoAddRow(${row.id}); if(window.autoFitSingleInput) window.autoFitSingleInput(this);" style="text-align: center; width: 100%; margin: 0 auto; display: block;">
                <span class="btn-icon pur-price-audit-pill" data-price-hint="${row.id}" onclick="if(typeof showPriceHistory==='function') showPriceHistory(${row.id}, 'sales')" style="display:none;" title="سجل أسعار الصنف للعميل"></span>
            </td>
            <td data-col-id="col_baseqty" style="position:relative;">
                <input type="text" inputmode="decimal" class="g-input" data-base-input="${row.id}" value="${fmtNum(calcs.baseQty, 'col_baseqty')}" placeholder="0"
                    onfocus="this.select()" oninput="updateRow(${row.id},'customBaseQty',this.value)"
                    onblur="this.value=fmtNum(parseNum(this.value))" style="width:100%; text-align:center;" tabindex="-1">
                ${item && item.baseUnit ? `<span class="sal-baseunit-sub">${item.baseUnit}</span>` : ''}
            </td>
            <td data-col-id="col_avail"><span class="g-readonly" data-avail="${row.id}" style="display:block; text-align:center;">${calcs.availQty !== '—' ? fmtNum(calcs.availQty, 'col_avail') : '—'}</span></td>
            <td data-col-id="col_wh" class="td-wh">
                <select class="g-select" onchange="updateRow(${row.id},'warehouseId',this.value)" tabindex="-1">
                    <option value="">نفس الفاتورة ↩</option>
                    ${WAREHOUSES.map(w => `<option value="${w.id}" ${w.id === row.warehouseId ? 'selected' : ''}>${w.name}</option>`).join('')}
                </select>
            </td>
            <td data-col-id="col_note">
                <input type="text" class="g-input" value="${row.note || ''}" placeholder="ملاحظة..."
                    oninput="updateRow(${row.id},'note',this.value)" tabindex="-1">
            </td>
            <td data-col-id="col_total"><span class="g-readonly total-val" style="display:block; text-align:center;" data-total="${row.id}">${fmtNum(calcs.total, 'col_total')}</span></td>
            <td data-col-id="col_del">
                <div style="display: flex; gap: 5px; justify-content: center;">
                    <button class="edit-btn" onclick="document.getElementById('item-search-${row.id}').focus()" title="تعديل السطر" style="background: rgba(56,189,248,0.1); border: 1px solid rgba(56,189,248,0.2); color: #38bdf8; border-radius: 6px; padding: 6px; cursor: pointer;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                    </button>
                    <button class="del-btn" onclick="removeRow(${row.id})" title="حذف السطر">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                    </button>
                </div>
            </td>
        `;
        if (window.reorderTds) window.reorderTds(tr);
        tbody.appendChild(tr);

        // ── Mobile Card ──
        const card = document.createElement('div');
        card.className = 'm-card';
        card.innerHTML = `
            <div class="m-card-num">${idx + 1}</div>
            <div style="position: absolute; left: 10px; top: 10px; display: flex; gap: 5px;">
                <button class="m-card-add" onclick="addRow()" title="إضافة سطر" style="background: transparent; border: none; color: #34d399; cursor: pointer;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                </button>
                <button class="m-card-del" onclick="removeRow(${row.id})" title="حذف">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                </button>
            </div>
            <div class="ctrl-group m-card-full" style="padding-top:4px; position:relative;">
                <label class="label">الصنف</label>
                <input type="text" class="ctrl-input" id="m-item-search-${row.id}" placeholder="ابحث أو اختر الصنف..." 
                    value="${item ? item.name : ''}" autocomplete="one-time-code"
                    onfocus="this.select(); showItemDropdown(${row.id}, true)" 
                    onblur="hideItemDropdownDelayed(${row.id}, true)" 
                    oninput="filterItemDropdown(${row.id}, true)">
                <div class="custom-dropdown-list" id="m-item-dropdown-list-${row.id}" style="text-align:right;">
                    <!-- populated by JS -->
                </div>
            </div>
            <div class="m-card-grid">
                <div class="ctrl-group">
                    <label class="label">الوحدات</label>
                    <select class="ctrl-input" data-m-unit-select="${row.id}" onchange="updateRow(${row.id},'selectedUnit',this.value); renderGrid();" tabindex="-1">
                        ${itemUnitsHtml}
                    </select>
                </div>
                <div class="ctrl-group">
                    <label class="label">التعادل</label>
                    <input type="text" inputmode="decimal" class="ctrl-input" value="${row.customFactor !== undefined ? row.customFactor : calcs.unitFactor}" placeholder="1"
                        onfocus="this.select()" oninput="updateRow(${row.id},'customFactor',this.value)"
                        onblur="this.value=parseNum(this.value)||1" tabindex="-1">
                </div>
                <div class="ctrl-group">
                    <label class="label">الكمية الوحدة</label>
                    <input type="text" inputmode="decimal" class="ctrl-input" data-qty-input="${row.id}" value="${Number.isInteger(row.quantity) ? row.quantity : parseFloat((row.quantity || 0).toFixed(4)) || ''}" placeholder="0"
                        onfocus="this.select()" oninput="updateRow(${row.id},'quantity',this.value)" onblur="checkAutoAddRow(${row.id})">
                </div>
                <div class="ctrl-group">
                    <label class="label">السعر (محلي / أجنبي) <button class="btn-icon" onclick="showPriceHistory(${row.id}, 'sales')" title="سجل أسعار الصنف للعميل" style="color:#38bdf8; background:none; border:none; cursor:pointer; padding:0; margin-right:4px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg></button></label>
                    <div style="display:flex; gap:4px;">
                        <input type="text" inputmode="decimal" class="ctrl-input" value="${fmtNum(row.price, 'col_price')}" placeholder="0"
                            onfocus="this.select()" oninput="updateRow(${row.id},'price',this.value)"
                            onblur="this.value=fmtNum(parseNum(this.value)); checkAutoAddRow(${row.id})" style="flex:1;">
                        <input type="text" inputmode="decimal" class="ctrl-input" data-m-fcprice-input="${row.id}" value="${fmtNum(row.fcPrice !== undefined ? row.fcPrice : (document.getElementById('hdr-currency').value === 'SDG' ? row.price / (parseNum(document.getElementById('hdr-exchange-rate').value)||1) : row.price * (parseNum(document.getElementById('hdr-exchange-rate').value)||1)))}" placeholder="${document.getElementById('hdr-currency').value === 'SDG' ? 'أجنبي' : 'جنيه'}"
                            onfocus="this.select()" oninput="updateRow(${row.id},'fcPrice',this.value)"
                            onblur="this.value=fmtNum(parseNum(this.value)); checkAutoAddRow(${row.id})" style="flex:1; color:#10b981;">
                    </div>
                </div>
                <div class="ctrl-group">
                    <label class="label fc-total-label">${document.getElementById('hdr-currency').value === 'SDG' ? 'جملة الوحدة أجنبي' : 'جملة الوحدة جنيه'}</label>
                    <div class="ctrl-input readonly" data-m-total-fc="${row.id}" style="text-align:center;color:#10b981;">${fmtNum((row.fcPrice !== undefined ? row.fcPrice : (document.getElementById('hdr-currency').value === 'SDG' ? row.price / (parseNum(document.getElementById('hdr-exchange-rate').value)||1) : row.price * (parseNum(document.getElementById('hdr-exchange-rate').value)||1))) * (row.quantity || 0))}</div>
                </div>
                <div class="ctrl-group">
                    <label class="label">عدد ${item ? item.baseUnit : ''}</label>
                    <input type="text" inputmode="decimal" class="ctrl-input" data-base-input="${row.id}" value="${fmtNum(calcs.baseQty, 'col_baseqty')}" placeholder="0"
                        onfocus="this.select()" oninput="updateRow(${row.id},'customBaseQty',this.value)"
                        onblur="this.value=fmtNum(parseNum(this.value))" style="color:var(--primary-accent); font-weight:700;" tabindex="-1">
                </div>
                <div class="ctrl-group m-wh-group">
                    <label class="label">المخزن</label>
                    <select class="ctrl-input" onchange="updateRow(${row.id},'warehouseId',this.value)" tabindex="-1">
                        <option value="">الرئيسي ↩</option>
                        ${WAREHOUSES.map(w => `<option value="${w.id}" ${w.id === row.warehouseId ? 'selected' : ''}>${w.name}</option>`).join('')}
                    </select>
                </div>
            </div>
            <div style="padding: 10px; border-top: 1px solid rgba(255,255,255,0.05); display: flex; flex-direction: column; gap: 8px;">
                <div class="ctrl-group">
                    <label class="label">ملحوظة</label>
                    <input type="text" class="ctrl-input" placeholder="ملحوظة..." value="${row.note || ''}" oninput="updateRow(${row.id},'note',this.value)">
                </div>
                <div style="display:flex; gap:8px;">
                    <div class="ctrl-group" style="flex:1;">
                        <label class="label">سعر الشراء</label>
                        <input type="text" inputmode="decimal" class="ctrl-input" placeholder="0" value="${row.buyPrice !== undefined ? fmtNum(row.buyPrice) : ''}" onfocus="this.select()" oninput="updateRow(${row.id},'buyPrice',this.value)" onblur="this.value=fmtNum(parseNum(this.value))" onkeypress="return (event.charCode >= 48 && event.charCode <= 57) || event.charCode == 46" >
                    </div>
                    <div class="ctrl-group" style="flex:1;">
                        <label class="label">سعر البيع</label>
                        <input type="text" inputmode="decimal" class="ctrl-input" placeholder="0" value="${row.sellPrice !== undefined ? fmtNum(row.sellPrice) : ''}" onfocus="this.select()" oninput="updateRow(${row.id},'sellPrice',this.value)" onblur="this.value=fmtNum(parseNum(this.value))" onkeypress="return (event.charCode >= 48 && event.charCode <= 57) || event.charCode == 46" >
                    </div>
                </div>
            </div>
            <div class="m-card-total" data-m-total="${row.id}">${fmtNum(calcs.total, 'col_total')} ${getCurrency()}</div>
        `;
        mCards.appendChild(card);
        updateRowCalcs(row.id);
    });

    if (typeof applyGridSettings === 'function') {
        applyGridSettings();
    }
    if (typeof window.autoFitGridCells === 'function') {
        requestAnimationFrame(() => window.autoFitGridCells());
    }

    // FINAL PASS: Force-populate all unit selects after DOM reordering
    // This guarantees units are always visible after any grid rebuild
    rows.forEach(row => {
        if (!row.itemId) return;
        let item = ITEMS.find(i => String(i.id) === String(row.itemId));
        if (!item) {
            try {
                const rawItems = (window._PRELOADED_ITEMS || JSON.parse(localStorage.getItem('erp_items_v1')) || []);
                const raw = rawItems.find(i => String(i.id) === String(row.itemId));
                if (raw) item = raw;
            } catch(e) {}
        }
        if (!item) return;
        const units = extractItemUnits(item);
        if (!units || units.length === 0) return;
        
        const sel = document.querySelector(`select[data-unit-select="${row.id}"]`);
        if (sel) {
            sel.innerHTML = units.map(u => 
                `<option value="${u.name}" ${row.selectedUnit === u.name ? 'selected' : ''}>${u.name}</option>`
            ).join('');
            if (row.selectedUnit) sel.value = row.selectedUnit;
        }

        const mSel = document.querySelector(`select[data-m-unit-select="${row.id}"]`);
        if (mSel) {
            mSel.innerHTML = units.map(u => 
                `<option value="${u.name}" ${row.selectedUnit === u.name ? 'selected' : ''}>${u.name}</option>`
            ).join('');
            if (row.selectedUnit) mSel.value = row.selectedUnit;
        }
    });
}

// ════════════════════════════════════════
//  ADJUSTMENTS (Discount / Tax / Addition)
// ════════════════════════════════════════
function getInvoiceTotal() {
    return rows.reduce((s, r) => s + (parseNum(r.quantity || 0) * parseNum(r.price || 0)), 0);
}

function onAdjPctChange(type) {
    const pct = parseFloat(document.getElementById(`${type}-pct`).value) || 0;
    const invTotal = getInvoiceTotal();
    const amt = invTotal * (pct / 100);
    document.getElementById(`${type}-amt`).value = fmtNum(amt);
    recalcAll();
}

function onAdjAmtChange(type) {
    // When amount is typed directly, clear the percentage
    document.getElementById(`${type}-pct`).value = '';
    recalcAll();
}

// ════════════════════════════════════════
//  GRAND TOTAL CALCULATION
// ════════════════════════════════════════
function recalcAll() {
    const cur = getCurrency();
    const invTotal = getInvoiceTotal();
    const labor = parseNum(document.getElementById('t-labor')?.value || 0);
    const transport = parseNum(document.getElementById('t-transport')?.value || 0);
    const discountAmt = parseNum(document.getElementById('discount-amt')?.value || 0);
    const taxAmt = parseNum(document.getElementById('tax-amt')?.value || 0);
    const additionAmt = parseNum(document.getElementById('addition-amt')?.value || 0);

    const grand = invTotal + labor + transport + additionAmt + taxAmt - discountAmt;

    // Update totals display
    const grandEl = document.getElementById('t-grand');
    if (grandEl) {
        grandEl.textContent = grand.toString();
    }
    const invTotEl = document.getElementById('t-invoice-total');
    if (invTotEl) {
        invTotEl.textContent = fmtNum(invTotal) + ' ' + cur;
    }
    const footerGrandEl = document.getElementById('footer-grand');
    if (footerGrandEl) {
        footerGrandEl.textContent = fmtNum(grand) + ' ' + cur;
    }
    const dynLoc = document.getElementById('t-grand-dynamic-loc');
    if (dynLoc) {
        const cleanVal = parseNum(grand) || 0;
        dynLoc.textContent = Math.round(cleanVal).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    }
    const dynBadge = document.getElementById('t-grand-currency-badge');
    if (dynBadge) {
        dynBadge.textContent = cur;
    }

    if (typeof window.syncTotalsVisibility === 'function') {
        window.syncTotalsVisibility();
    }

    // Dynamic UI Animation — toggle CSS classes
    const totalsCard = document.getElementById('totals-calc-card');
    const formCard = document.getElementById('form-fields-card');
    if (totalsCard && formCard) {
        const hasItems = rows.some(r => (r && r.itemId) || parseFloat(r.price) > 0 || parseFloat(r.quantity) > 0);

        if (hasItems) {
            // Remove hiding classes, add showing classes
            totalsCard.classList.remove('hidden-totals');
            formCard.classList.remove('expanded-form');
        } else {
            // Add hiding classes, add expanded class
            totalsCard.classList.add('hidden-totals');
            formCard.classList.add('expanded-form');
        }
    }
    
    // Recalculate payment details whenever invoice totals change
    recalcPaymentSummary();
}

// ════════════════════════════════════════
//  MULTI-PAYMENT SYSTEM FUNCTIONS
// ════════════════════════════════════════
function populatePaymentAccounts() {
    try {
        let safes = [];
        let banks = [];
        try {
            safes = JSON.parse(localStorage.getItem('erp_safes_v1')) || [];
            banks = JSON.parse(localStorage.getItem('erp_banks_v1')) || [];
        } catch(e) {}
        
        safes = safes.filter(x => x && !x.deleted);
        banks = banks.filter(x => x && !x.deleted);
        if (window.MagaieesPermissions && typeof window.MagaieesPermissions.filterEntitiesByClearance === 'function') {
            safes = window.MagaieesPermissions.filterEntitiesByClearance(safes);
            banks = window.MagaieesPermissions.filterEntitiesByClearance(banks);
        }
        
        window.PAYMENT_SAFES = safes;
        window.PAYMENT_BANKS = banks;
        
        const select = document.getElementById('hdr-payment-account');
        if (select) {
            let html = '';
            safes.forEach(s => {
                html += `<option value="${s.id}">💰 ${s.name}</option>`;
            });
            if (!html) {
                html = '<option value="">-- لا توجد صناديق نقدية --</option>';
            }
            select.innerHTML = html;
        }
    } catch(e) {
        console.error("Error in populatePaymentAccounts:", e);
    }
}

function initMultiPaymentSystem() {
    try {
        // Set default due date to 30 days from now
        const dueInput = document.getElementById('pay-credit-due-date');
        if (dueInput) {
            const nextMonth = new Date();
            nextMonth.setDate(nextMonth.getDate() + 30);
            dueInput.value = nextMonth.toISOString().split('T')[0];
        }
        
        // Default to Credit active (الآجل افتراضياً)
        const cashBtn = document.getElementById('toggle-cash');
        const creditBtn = document.getElementById('toggle-credit');
        const bankBtn = document.getElementById('toggle-bank');
        const chequeBtn = document.getElementById('toggle-cheque');

        if (creditBtn) creditBtn.classList.add('active');
        if (cashBtn) cashBtn.classList.remove('active');
        if (bankBtn) bankBtn.classList.remove('active');
        if (chequeBtn) chequeBtn.classList.remove('active');
        
        // Reset inputs
        if (document.getElementById('pay-cash-amount')) document.getElementById('pay-cash-amount').value = '0';
        if (document.getElementById('pay-cash-ref')) document.getElementById('pay-cash-ref').value = '';
        if (document.getElementById('pay-cash-note')) document.getElementById('pay-cash-note').value = '';
        if (document.getElementById('pay-credit-amount')) document.getElementById('pay-credit-amount').value = '0';
        if (document.getElementById('bank-transfers-list')) document.getElementById('bank-transfers-list').innerHTML = '';
        if (document.getElementById('cheques-list')) document.getElementById('cheques-list').innerHTML = '';
        
        populatePaymentAccounts();
        updatePaymentSectionsVisibility();
        recalcPaymentSummary();
    } catch(e) {
        console.error("Error in initMultiPaymentSystem:", e);
    }
}

function togglePaymentSection(type) {
    if (type === 'credit') {
        const btn = document.getElementById('toggle-credit');
        if (btn) btn.classList.add('active');
        updatePaymentSectionsVisibility();
        recalcPaymentSummary();
        return;
    }
    const btn = document.getElementById('toggle-' + type);
    if (!btn) return;
    if (btn.classList.contains('active')) {
        btn.classList.remove('active');
    } else {
        btn.classList.add('active');
    }
    updatePaymentSectionsVisibility();
    recalcPaymentSummary();
}

function updatePaymentSectionsVisibility() {
    const cashActive = document.getElementById('toggle-cash')?.classList.contains('active') || false;
    const bankActive = document.getElementById('toggle-bank')?.classList.contains('active') || false;
    const chequeActive = document.getElementById('toggle-cheque')?.classList.contains('active') || false;
    const creditBtn = document.getElementById('toggle-credit');
    if (creditBtn) creditBtn.classList.add('active');
    if (document.getElementById('pay-cash-section')) document.getElementById('pay-cash-section').style.display = cashActive ? 'flex' : 'none';
    if (document.getElementById('pay-credit-section')) document.getElementById('pay-credit-section').style.display = 'flex';
    if (document.getElementById('pay-bank-section')) document.getElementById('pay-bank-section').style.display = bankActive ? 'flex' : 'none';
    if (document.getElementById('pay-cheque-section')) document.getElementById('pay-cheque-section').style.display = chequeActive ? 'flex' : 'none';
    if (bankActive) {
        const btList = document.getElementById('bank-transfers-list');
        if (btList && btList.children.length === 0) addBankTransferRow();
    }
    if (chequeActive) {
        const chList = document.getElementById('cheques-list');
        if (chList && chList.children.length === 0) addChequeRow();
    }
    const hasActive = cashActive || bankActive || chequeActive || (creditBtn && creditBtn.classList.contains('active'));
    const layout = document.getElementById('payment-layout');
    if (layout) layout.style.display = hasActive ? 'flex' : 'none';
    const totalsCard = document.querySelector('.payment-summary-card');
    if (totalsCard) totalsCard.classList.toggle('show-totals', hasActive);
}

const SALES_OFFICIAL_SUDAN_BANKS_16 = [
    { code: '040', name: 'بنك الخرطوم' }, { code: '240', name: 'بنك أم درمان الوطني' },
    { code: '02',  name: 'بنك فيصل الإسلامي' }, { code: '150', name: 'بنك النيل الأزرق المشرق' },
    { code: '140', name: 'البنك الإسلامي السوداني' }, { code: 'SAH', name: 'بنك النيل' },
    { code: '222', name: 'بنك المزارع التجاري' }, { code: '110', name: 'البنك الفرنسي السوداني' },
    { code: '03',  name: 'البنك الزراعي السوداني' }, { code: '180', name: 'بنك السلام السوداني' },
    { code: '070', name: 'بنك البركة السوداني' }, { code: '090', name: 'بنك الثروة الحيوانية' },
    { code: '120', name: 'بنك العمال الوطني' }, { code: '160', name: 'البنك العقاري التجاري' },
    { code: '130', name: 'بنك التنمية الصناعية' }, { code: '170', name: 'بنك المال المتحد' }
];
function getSalesSudanBanksCatalog() {
    if (Array.isArray(window.SUDAN_BANKS_DIRECTORY) && window.SUDAN_BANKS_DIRECTORY.length >= 16) return window.SUDAN_BANKS_DIRECTORY;
    try { const s = JSON.parse(localStorage.getItem('erp_sudan_banks_directory_v1') || '[]'); if (Array.isArray(s) && s.length >= 16) return s; } catch(_) {}
    return SALES_OFFICIAL_SUDAN_BANKS_16;
}
function getSalesRegisteredBanks() {
    if (Array.isArray(window.PAYMENT_BANKS) && window.PAYMENT_BANKS.length > 0) return window.PAYMENT_BANKS.filter(b => b && !b.deleted);
    if (Array.isArray(window._PRELOADED_BANKS) && window._PRELOADED_BANKS.length > 0) return window._PRELOADED_BANKS.filter(b => b && !b.deleted);
    try {
        const getTK = window.getTenantKey || ((k) => k);
        const arr = JSON.parse(localStorage.getItem(getTK('erp_banks_v1')) || '[]');
        return Array.isArray(arr) ? arr.filter(b => b && !b.deleted) : [];
    } catch(_) { return []; }
}
function _salNormBank(s) {
    return String(s || '').replace(/^🏦\s*/, '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/\s+/g, ' ').trim();
}
function buildSalesMyBankOptionsHtml(existingData) {
    const userBanks = getSalesRegisteredBanks();
    const seen = new Set();
    const list = [];
    userBanks.forEach(ub => { const k = _salNormBank(ub.name); if (k && !seen.has(k)) { seen.add(k); list.push(ub.name); } });
    let exName = existingData ? (existingData.bankName || '') : '';
    if (!exName && existingData && (existingData.bankAccountId || existingData.bankId)) {
        const hit = userBanks.find(b => String(b.id || b.code) === String(existingData.bankAccountId || existingData.bankId));
        if (hit) exName = hit.name;
    }
    const exNorm = _salNormBank(exName);
    return list.map(name => {
        const sel = (exNorm && (_salNormBank(name) === exNorm || exNorm.includes(_salNormBank(name)))) ? 'selected' : '';
        return `<option value="${name}" ${sel}>🏦 ${name}</option>`;
    }).join('');
}
function buildSalesBranchOptionsForBank(selectedBankName, existingData) {
    const userBanks = getSalesRegisteredBanks();
    const selNorm = _salNormBank(selectedBankName);
    const matching = userBanks.filter(b => {
        const bn = _salNormBank(b.bankName || b.name);
        const sn = _salNormBank(b.name);
        return selNorm && ((bn && (bn === selNorm || bn.includes(selNorm) || selNorm.includes(bn))) || (sn && (sn === selNorm || sn.includes(selNorm))));
    });
    if (matching.length === 0) return '<option value="" data-branch="">-- فرعي (غير مسجل) --</option>';
    const exAccId = existingData ? String(existingData.bankAccountId || existingData.bankId || '') : '';
    const exBranch = existingData ? String(existingData.branch || '').trim() : '';
    return matching.map((b, idx) => {
        const br = (b.branch || '').trim() || ('فرع ' + (idx + 1));
        const accNo = b.glAccount || b.accountNumber || '';
        const labelText = (b.shortName && b.shortName.trim()) ? b.shortName.trim() : (br + (accNo ? ` (${accNo})` : ''));
        const val = b.id || b.code || '';
        const isSel = (exAccId && String(val) === exAccId) || (exBranch && br === exBranch) || (!exAccId && !exBranch && idx === 0);
        return `<option value="${val}" data-branch="${br}" ${isSel ? 'selected' : ''}>🏢 ${labelText}</option>`;
    }).join('');
}
window.syncSalesPaymentRowBranches = function(bankSelectEl) {
    const row = bankSelectEl ? bankSelectEl.closest('.payment-row-item') : null;
    if (!row) return;
    const branchSel = row.querySelector('.bt-branch-select, .ch-branch-select');
    if (branchSel) branchSel.innerHTML = buildSalesBranchOptionsForBank(bankSelectEl.value, null);
};

function buildSalesMyRegisteredAccountsHtml(existingData, includeUnderCollection) {
    const userBanks = getSalesRegisteredBanks();
    const exAccId = existingData ? String(existingData.bankAccountId || existingData.bankId || '') : '';
    const exName = existingData ? _salNormBank(existingData.bankName || '') : '';
    let html = '';
    if (includeUnderCollection) {
        const isColSel = (!exAccId && !exName) || exAccId === 'cheques_under_collection' || exName.includes('تحت التحصيل');
        html += `<option value="cheques_under_collection" data-branch="" data-bank-name="شيكات تحت التحصيل" ${isColSel ? 'selected' : ''}>📝 شيكات تحت التحصيل</option>`;
    }
    if (userBanks.length > 0) {
        html += userBanks.map((b, idx) => {
            const val = b.id || b.code || '';
            const br = (b.branch || '').trim();
            const accNo = (b.glAccount || b.accountNumber || '').trim();
            const shortLbl = (b.shortName && b.shortName.trim())
                ? b.shortName.trim()
                : ((b.name || b.bankName || 'بنك') + (br ? (' - ' + br) : '') + (accNo ? (' (' + accNo + ')') : ''));
            const isSel = (exAccId && String(val) === exAccId) || (exName && _salNormBank(b.name || b.bankName) === exName) || (!includeUnderCollection && !exAccId && !exName && idx === 0);
            return `<option value="${val}" data-branch="${br}" data-bank-name="${b.bankName || b.name || ''}" ${isSel ? 'selected' : ''}>🏦 ${shortLbl}</option>`;
        }).join('');
        return html;
    }
    html += getSalesSudanBanksCatalog().map((cb, idx) => {
        const isSel = (exName && _salNormBank(cb.name) === exName) || (!includeUnderCollection && !exName && idx === 0);
        return `<option value="${cb.name}" data-branch="" data-bank-name="${cb.name}" ${isSel ? 'selected' : ''}>🏦 ${cb.name}</option>`;
    }).join('');
    return html;
}

function addBankTransferRow(existingData = null) {
    const container = document.getElementById('bank-transfers-list');
    if (!container) return;
    
    const rowId = 'bt-row-' + Date.now() + '-' + Math.random().toString(36).substring(2,5);
    const banksHtml = buildSalesMyRegisteredAccountsHtml(existingData, false);
    const cpBanksHtml = '<option value="">من بنك العميل (اختياري)</option>' + getSalesSudanBanksCatalog().map(cb => {
        const sel = (existingData && existingData.counterpartyBank === cb.name) ? 'selected' : '';
        return `<option value="${cb.name}" ${sel}>🏛️ ${cb.name}</option>`;
    }).join('');
    
    const isFirst = !container.querySelector('.payment-row-item');
    const gridCols = '1.1fr 1.1fr 1.2fr 1.25fr 54px';
    const lblSty = 'font-size:0.75rem;font-weight:900;text-align:center;color:#38bdf8;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;';
    const headerHtml = isFirst ? `
        <div class="payment-row-headers" style="display: grid; grid-template-columns: ${gridCols}; gap: 8px; align-items: end; width: 100%; margin-bottom: 3px;">
            <div style="${lblSty}">تحويلة — المبلغ</div>
            <div style="${lblSty}">رقم التحويلة</div>
            <div style="${lblSty}">إلى حسابي (بنوكي) *</div>
            <div style="${lblSty}">من بنك العميل (اختياري)</div>
            <div></div>
        </div>` : '';

    const actionBtn = `<div style="display:flex;gap:4px;align-items:center;justify-content:center;">` +
        `<button type="button" onclick="addBankTransferRow()" style="background:rgba(6,182,212,0.18);border:1.5px solid #06b6d4;color:#06b6d4;border-radius:50%;width:24px;height:24px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.95rem;font-weight:900;padding:0;" title="إضافة تحويلة">+</button>` +
        `<button type="button" onclick="window.removeSalesPaymentRow('${rowId}','bank')" style="background:rgba(239,68,68,0.22);border:1.5px solid #ff3b3b;color:#fecaca;border-radius:50%;width:24px;height:24px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.95rem;font-weight:900;padding:0;" title="حذف هذه التحويلة">×</button>` +
        `</div>`;

    const inputStyle = "background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(6, 182, 212, 0.4); border-radius: 7px; text-align: center; font-size: 0.82rem; font-weight: 800; color: #e2e8f0; height: 42px; outline: none; padding: 0 6px; width: 100%; min-width: 0; box-sizing: border-box; transition: all 0.2s ease;";
    const amountStyle = "background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(6, 182, 212, 0.5); border-radius: 7px; text-align: center; font-size: 1.28rem; font-weight: 900; color: #fff; height: 42px; outline: none; padding: 0 6px; font-family: 'Tajawal', sans-serif; width: 100%; min-width: 0; box-sizing: border-box; transition: all 0.2s ease;";
    const noteStyle = "background: rgba(15, 23, 42, 0.65); border: 1px dashed rgba(6, 182, 212, 0.4); border-radius: 6px; text-align: right; font-size: 0.8rem; font-weight: 700; color: #e2e8f0; height: 32px; outline: none; padding: 0 10px; width: 100%; box-sizing: border-box;";

    const rowHtml = `${headerHtml}
        <div class="payment-row-item" id="${rowId}" style="display: flex; flex-direction: column; gap: 4px; width: 100%; margin-bottom: 6px;">
            <div class="pay-top-grid" style="display: grid; grid-template-columns: ${gridCols}; gap: 8px; align-items: center; width: 100%;">
                <input type="number" class="v-input ctrl-input bt-amount-input dynamic-focus-input dynamic-focus-amount" value="${existingData ? Math.round(parseFloat(existingData.amount)) : ''}" step="1" oninput="onPaymentAmountInput()" placeholder="المبلغ" style="${amountStyle}">
                <input type="text" maxlength="20" class="v-input ctrl-input bt-ref-input dynamic-focus-input dynamic-focus-number" value="${existingData?.reference || existingData?.transferNo || existingData?.chequeNo || ''}" placeholder="رقم التحويلة" style="${amountStyle}">
                <select class="v-input ctrl-input bt-bank-select" title="إلى حسابي البنكي المسجل (إلزامي)" style="${inputStyle}">
                    ${banksHtml}
                </select>
                <select class="v-input ctrl-input bt-cp-bank-select" title="من بنك العميل (اختياري)" style="${inputStyle}">
                    ${cpBanksHtml}
                </select>
                <div style="display: flex; justify-content: center; align-items: center; width: 100%;">${actionBtn}</div>
            </div>
            <input type="text" class="v-input ctrl-input bt-note-input" value="${existingData?.notes || existingData?.note || ''}" placeholder="ملحوظة / بيان التحويل (اختياري)..." style="${noteStyle}">
        </div>
    `;
    container.insertAdjacentHTML('beforeend', rowHtml);

    if (!existingData) {
        onPaymentAmountInput();
    }
}

function addChequeRow(existingData = null) {
    const container = document.getElementById('cheques-list');
    if (!container) return;
    
    const rowId = 'ch-row-' + Date.now() + '-' + Math.random().toString(36).substring(2,5);
    const today = new Date().toISOString().split('T')[0];
    const banksHtml = buildSalesMyRegisteredAccountsHtml(existingData, true);
    const cpBanksHtml = '<option value="">من بنك العميل (اختياري)</option>' + getSalesSudanBanksCatalog().map(cb => {
        const sel = (existingData && existingData.counterpartyBank === cb.name) ? 'selected' : '';
        return `<option value="${cb.name}" ${sel}>🏛️ ${cb.name}</option>`;
    }).join('');

    const isFirst = !container.querySelector('.payment-row-item');
    const gridCols = '1.05fr 1.05fr 1.2fr 1.25fr 54px';
    const lblSty = 'font-size:0.75rem;font-weight:900;text-align:center;color:#c084fc;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;';
    const headerHtml = isFirst ? `
        <div class="payment-row-headers" style="display: grid; grid-template-columns: ${gridCols}; gap: 8px; align-items: end; width: 100%; margin-bottom: 3px;">
            <div style="${lblSty}">شيك — المبلغ</div>
            <div style="${lblSty}">رقم الشيك</div>
            <div style="${lblSty}">إلى (التحصيل / حسابي) *</div>
            <div style="${lblSty}">من بنك العميل (اختياري)</div>
            <div></div>
        </div>` : '';

    const actionBtn = `<div style="display:flex;gap:4px;align-items:center;justify-content:center;">` +
        `<button type="button" onclick="addChequeRow()" style="background:rgba(168,85,247,0.18);border:1.5px solid #a855f7;color:#a855f7;border-radius:50%;width:24px;height:24px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.95rem;font-weight:900;padding:0;" title="إضافة شيك">+</button>` +
        `<button type="button" onclick="window.removeSalesPaymentRow('${rowId}','cheque')" style="background:rgba(239,68,68,0.22);border:1.5px solid #ff3b3b;color:#fecaca;border-radius:50%;width:24px;height:24px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.95rem;font-weight:900;padding:0;" title="حذف هذا الشيك">×</button>` +
        `</div>`;

    const inputStyle = "background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(168, 85, 247, 0.4); border-radius: 7px; text-align: center; font-size: 0.82rem; font-weight: 800; color: #e2e8f0; height: 42px; outline: none; padding: 0 6px; width: 100%; min-width: 0; box-sizing: border-box; transition: all 0.2s ease;";
    const amountStyle = "background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(168, 85, 247, 0.5); border-radius: 7px; text-align: center; font-size: 1.28rem; font-weight: 900; color: #fff; height: 42px; outline: none; padding: 0 6px; font-family: 'Tajawal', sans-serif; width: 100%; min-width: 0; box-sizing: border-box; transition: all 0.2s ease;";
    const subStyle = "background: rgba(15, 23, 42, 0.65); border: 1px dashed rgba(168, 85, 247, 0.45); border-radius: 6px; font-size: 0.8rem; font-weight: 800; color: #e2e8f0; height: 32px; outline: none; padding: 0 8px; width: 100%; min-width: 0; box-sizing: border-box;";

    const rowHtml = `${headerHtml}
        <div class="payment-row-item" id="${rowId}" style="display: flex; flex-direction: column; gap: 5px; width: 100%; margin-bottom: 6px;">
            <div class="pay-top-grid" style="display: grid; grid-template-columns: ${gridCols}; gap: 8px; align-items: center; width: 100%;">
                <input type="number" class="v-input ctrl-input ch-amount-input dynamic-focus-input dynamic-focus-amount" value="${existingData ? Math.round(parseFloat(existingData.amount)) : ''}" step="1" oninput="onPaymentAmountInput()" placeholder="المبلغ" style="${amountStyle}">
                <input type="text" maxlength="20" class="v-input ctrl-input ch-no-input dynamic-focus-input dynamic-focus-number" value="${existingData?.chequeNo || ''}" placeholder="رقم الشيك" style="${amountStyle}">
                <select class="v-input ctrl-input ch-bank-select" title="شيكات تحت التحصيل أو حسابي البنكي" style="${inputStyle}">
                    ${banksHtml}
                </select>
                <select class="v-input ctrl-input ch-cp-bank-select" title="من بنك العميل (اختياري)" style="${inputStyle}">
                    ${cpBanksHtml}
                </select>
                <div style="display: flex; justify-content: center; align-items: center; width: 100%;">${actionBtn}</div>
            </div>
            <div style="display: grid; grid-template-columns: 230px minmax(0, 1fr); gap: 8px; align-items: center; width: 100%;">
                <div style="display: flex; align-items: center; gap: 6px;">
                    <span class="pay-sub-lbl" style="font-size:0.74rem;font-weight:900;color:#c084fc;white-space:nowrap;">تاريخ الاستحقاق:</span>
                    <input type="date" class="v-input ctrl-input ch-date-input" value="${existingData?.dueDate || today}" title="تاريخ الاستحقاق" style="${subStyle} text-align:center;">
                </div>
                <input type="text" class="v-input ctrl-input bt-note-input" value="${existingData?.notes || ''}" placeholder="ملحوظة / بيان الشيك (اختياري)..." style="${subStyle} text-align:right; width: 100%;">
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', rowHtml);
    if (!existingData) onPaymentAmountInput();
}

// Audio Synthesizer for high-quality audio feedbacks
const PlaySound = {
    ctx: null,
    init() {
        if (!this.ctx) {
            this.ctx = new (window.AudioContext || window.webkitAudioContext)();
        }
    },
    success() {
        try {
            this.init();
            const now = this.ctx.currentTime;
            const osc1 = this.ctx.createOscillator();
            const osc2 = this.ctx.createOscillator();
            const gain = this.ctx.createGain();
            osc1.type = 'sine';
            osc2.type = 'sine';
            osc1.frequency.setValueAtTime(523.25, now); // C5
            osc1.frequency.exponentialRampToValueAtTime(880, now + 0.15); // A5
            osc2.frequency.setValueAtTime(659.25, now); // E5
            osc2.frequency.exponentialRampToValueAtTime(1046.50, now + 0.15); // C6
            gain.gain.setValueAtTime(0.08, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.25);
            osc1.connect(gain);
            osc2.connect(gain);
            gain.connect(this.ctx.destination);
            osc1.start(now);
            osc2.start(now);
            osc1.stop(now + 0.25);
            osc2.stop(now + 0.25);
        } catch(e) {}
    },
    error() {
        try {
            this.init();
            const now = this.ctx.currentTime;
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();
            osc.type = 'triangle';
            osc.frequency.setValueAtTime(180, now);
            osc.frequency.linearRampToValueAtTime(120, now + 0.15);
            gain.gain.setValueAtTime(0.12, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.2);
            osc.connect(gain);
            gain.connect(this.ctx.destination);
            osc.start(now);
            osc.stop(now + 0.2);
        } catch(e) {}
    }
};

function recalcPaymentSummary(isRevertCall = false) {
    const cur = getCurrency();
    
    // Calculate grand total from invoice items total
    const invTotal = getInvoiceTotal();
    const labor = parseNum(document.getElementById('t-labor')?.value || 0);
    const transport = parseNum(document.getElementById('t-transport')?.value || 0);
    const discountAmt = parseNum(document.getElementById('discount-amt')?.value || 0);
    const taxAmt = parseNum(document.getElementById('tax-amt')?.value || 0);
    const additionAmt = parseNum(document.getElementById('addition-amt')?.value || 0);
    const grand = invTotal + labor + transport + additionAmt + taxAmt - discountAmt;
    
    // Show/hide payment panel — exact parity with Purchase (appears when Qty × Price > 0 or payment rows exist)
    const paymentPanel = document.getElementById('payment-panel');
    if (paymentPanel) {
        const hasEnteredPayRows =
            (document.querySelectorAll('#bank-transfers-list .payment-row-item').length > 0 && Array.from(document.querySelectorAll('#bank-transfers-list input')).some(i => String(i.value || '').trim() !== '')) ||
            (document.querySelectorAll('#cheques-list .payment-row-item').length > 0 && Array.from(document.querySelectorAll('#cheques-list input')).some(i => String(i.value || '').trim() !== '')) ||
            parseNum(document.getElementById('pay-cash-amount')?.value || 0) > 0;
        if ((grand > 0.01 || hasEnteredPayRows) && (typeof currentSaleType === 'undefined' || currentSaleType !== 'proforma')) {
            paymentPanel.style.display = 'block';
        } else {
            paymentPanel.style.display = 'none';
            updatePaymentSectionsVisibility();
        }
    }
    
    const cashActive = document.getElementById('toggle-cash')?.classList.contains('active') || false;
    let creditActive = document.getElementById('toggle-credit')?.classList.contains('active') || false;
    const bankActive = document.getElementById('toggle-bank')?.classList.contains('active') || false;
    const chequeActive = document.getElementById('toggle-cheque')?.classList.contains('active') || false;

    // Default rule: If no payment methods chosen, default to Credit (آجل)
    if (!cashActive && !bankActive && !chequeActive && !creditActive) {
        creditActive = true;
        document.getElementById('toggle-credit')?.classList.add('active');
    }
    
    // Calculate payment sums
    const cash = cashActive ? parseNum(document.getElementById('pay-cash-amount')?.value || 0) : 0;
    
    let transfersSum = 0;
    if (bankActive) {
        document.querySelectorAll('.bt-amount-input').forEach(input => {
            transfersSum += parseNum(input.value);
        });
    }
    
    let chequesSum = 0;
    if (chequeActive) {
        document.querySelectorAll('.ch-amount-input').forEach(input => {
            chequesSum += parseNum(input.value);
        });
    }
    
    // Credit is always the remaining balance!
    const credit = Math.max(0, grand - (cash + transfersSum + chequesSum));
    const creditInput = document.getElementById('pay-credit-amount');
    if (creditInput) {
        creditInput.value = Math.round(credit);
        if (typeof window.autoFitSingleInput === 'function') window.autoFitSingleInput(creditInput);
    }
    const creditSection = document.getElementById('pay-credit-section');
    if (creditSection) {
        if (credit <= 0.005) {
            creditSection.classList.add('collapsed');
        } else {
            creditSection.style.display = 'flex';
            creditSection.classList.remove('collapsed');
        }
    }
    
    const totalPaid = cash + credit + transfersSum + chequesSum;
    const remaining = grand - totalPaid;
    
    // Initialize last valid values on inputs
    const cashInput = document.getElementById('pay-cash-amount');
    if (cashInput && cashInput.dataset.lastValidValue === undefined) {
        cashInput.dataset.lastValidValue = cashInput.value || '0';
    }
    document.querySelectorAll('.bt-amount-input').forEach(input => {
        if (input.dataset.lastValidValue === undefined) {
            input.dataset.lastValidValue = input.value || '0';
        }
    });
    document.querySelectorAll('.ch-amount-input').forEach(input => {
        if (input.dataset.lastValidValue === undefined) {
            input.dataset.lastValidValue = input.value || '0';
        }
    });

    // Save current values on inputs
    if (cashInput) cashInput.dataset.lastValidValue = cashInput.value;
    document.querySelectorAll('.bt-amount-input').forEach(input => {
        input.dataset.lastValidValue = input.value;
    });
    document.querySelectorAll('.ch-amount-input').forEach(input => {
        input.dataset.lastValidValue = input.value;
    });

    const enteredPayments = cash + transfersSum + chequesSum;
    const isOverpaid = (enteredPayments > grand + 0.01);
    const surplusAmt = isOverpaid ? (enteredPayments - grand) : 0;
    
    // Update displays
    const totInd = document.getElementById('payment-total-indicator');
    const paidInd = document.getElementById('payment-paid-indicator');
    const remInd = document.getElementById('payment-remaining-indicator');
    
    if (totInd) totInd.textContent = fmtNum(grand) + ' ' + cur;
    if (paidInd) paidInd.textContent = fmtNum(enteredPayments) + ' ' + cur;
    const remCard = document.getElementById('payment-remaining-card');
    if (remInd) {
        if (isOverpaid) {
            remInd.textContent = '+ ' + fmtNum(surplusAmt) + ' ' + cur;
            remInd.style.color = '#34d399'; // Emerald green
            remInd.style.textShadow = '0 0 12px rgba(52,211,153,0.5)';
            if (remCard) {
                remCard.style.background = 'rgba(16, 185, 129, 0.12)';
                remCard.style.borderColor = 'rgba(16, 185, 129, 0.45)';
                const remLabel = remCard.querySelector('.indicator-label, span');
                if (remLabel && !remLabel.dataset.origText) remLabel.dataset.origText = remLabel.textContent;
                if (remLabel) remLabel.textContent = '🌟 فائض سداد (رصيد دائن)';
            }
        } else if (Math.abs(remaining) < 0.01) {
            remInd.textContent = fmtNum(remaining) + ' ' + cur;
            remInd.style.color = '#34d399'; // Green
            remInd.style.textShadow = '0 0 12px rgba(52,211,153,0.5)';
            if (remCard) {
                remCard.style.background = 'rgba(16, 185, 129, 0.1)';
                remCard.style.borderColor = 'rgba(16, 185, 129, 0.4)';
                const remLabel = remCard.querySelector('.indicator-label, span');
                if (remLabel && remLabel.dataset.origText) remLabel.textContent = remLabel.dataset.origText;
            }
        } else if (remaining > 0) {
            remInd.textContent = fmtNum(remaining) + ' ' + cur;
            remInd.style.color = '#f87171'; // Red
            remInd.style.textShadow = '0 0 12px rgba(248,113,113,0.4)';
            if (remCard) {
                remCard.style.background = 'rgba(239, 68, 68, 0.08)';
                remCard.style.borderColor = 'rgba(239, 68, 68, 0.35)';
                const remLabel = remCard.querySelector('.indicator-label, span');
                if (remLabel && remLabel.dataset.origText) remLabel.textContent = remLabel.dataset.origText;
            }
        } else {
            remInd.textContent = fmtNum(remaining) + ' ' + cur;
            remInd.style.color = '#fbbf24'; // Amber
            remInd.style.textShadow = '0 0 12px rgba(251,191,36,0.4)';
            if (remCard) {
                remCard.style.background = 'rgba(245, 158, 11, 0.08)';
                remCard.style.borderColor = 'rgba(245, 158, 11, 0.35)';
                const remLabel = remCard.querySelector('.indicator-label, span');
                if (remLabel && remLabel.dataset.origText) remLabel.textContent = remLabel.dataset.origText;
            }
        }
    }

    // Update progress bars & status badge dynamically
    const totalPayments = Math.max(grand, enteredPayments + credit);
    if (totalPayments > 0) {
        const cashPct = (cash / totalPayments) * 100;
        const bankPct = (transfersSum / totalPayments) * 100;
        const chequePct = (chequesSum / totalPayments) * 100;
        const creditPct = (credit / totalPayments) * 100;
        
        const elCash = document.getElementById('prog-cash');
        const elBank = document.getElementById('prog-bank');
        const elCheque = document.getElementById('prog-cheque');
        const elCredit = document.getElementById('prog-credit');
        
        if (elCash) elCash.style.width = cashPct + '%';
        if (elBank) elBank.style.width = bankPct + '%';
        if (elCheque) elCheque.style.width = chequePct + '%';
        if (elCredit) elCredit.style.width = creditPct + '%';
        
        // Update Status Badge
        const statusBadge = document.getElementById('payment-status-badge');
        if (statusBadge) {
            if (isOverpaid) {
                statusBadge.dataset.status = 'overpaid';
                statusBadge.textContent = '🌟 فائض سداد (رصيد دائن)';
                statusBadge.style.background = 'rgba(16, 185, 129, 0.2)';
                statusBadge.style.color = '#34d399';
                statusBadge.style.boxShadow = '0 0 10px rgba(16, 185, 129, 0.3)';
            } else if (credit <= 0.01) {
                // Play sound if transitioned to fully paid
                if (statusBadge.dataset.status !== 'fully-paid') {
                    if (typeof PlaySound !== 'undefined') PlaySound.success();
                    statusBadge.dataset.status = 'fully-paid';
                }
                statusBadge.textContent = '💳 مدفوعة بالكامل';
                statusBadge.style.background = 'rgba(16, 185, 129, 0.15)';
                statusBadge.style.color = '#34d399';
                statusBadge.style.boxShadow = '0 0 10px rgba(16, 185, 129, 0.2)';
            } else if (cash > 0 || transfersSum > 0 || chequesSum > 0) {
                statusBadge.dataset.status = 'partially-paid';
                statusBadge.textContent = '⚖️ مدفوعة جزئياً';
                statusBadge.style.background = 'rgba(59, 130, 246, 0.15)';
                statusBadge.style.color = '#60a5fa';
                statusBadge.style.boxShadow = '0 0 10px rgba(59, 130, 246, 0.2)';
            } else {
                statusBadge.dataset.status = 'deferred';
                statusBadge.textContent = '⏳ آجلة بالكامل';
                statusBadge.style.background = 'rgba(245, 158, 11, 0.15)';
                statusBadge.style.color = '#fbbf24';
                statusBadge.style.boxShadow = '0 0 10px rgba(245, 158, 11, 0.2)';
            }
        }
    }
}

function onPaymentAmountInput() {
    recalcPaymentSummary();
}

function previewCurrentPromissoryNote() {
    const custSearch = document.getElementById('hdr-customer-search').value;
    const creditAmt = parseNum(document.getElementById('pay-credit-amount').value);
    if (creditAmt <= 0) {
        showToast('⚠️ الرجاء إدخال مبلغ آجل أولاً لمعاينة الكمبيالة', 'warning');
        return;
    }
    
    const cashActive = document.getElementById('toggle-cash').classList.contains('active');
    const bankActive = document.getElementById('toggle-bank').classList.contains('active');
    const chequeActive = document.getElementById('toggle-cheque').classList.contains('active');
    
    const cashAmt = cashActive ? parseNum(document.getElementById('pay-cash-amount').value) : 0;
    
    let bankTransfers = [];
    if (bankActive) {
        document.querySelectorAll('#bank-transfers-list .payment-row-item').forEach(row => {
            const amount = parseNum(row.querySelector('.bt-amount-input').value);
            if (amount > 0) {
                bankTransfers.push({ amount });
            }
        });
    }
    
    let cheques = [];
    if (chequeActive) {
        document.querySelectorAll('#cheques-list .payment-row-item').forEach(row => {
            const amount = parseNum(row.querySelector('.ch-amount-input').value);
            if (amount > 0) {
                cheques.push({ amount });
            }
        });
    }
    
    const tempInv = {
        invoiceNo: document.getElementById('hdr-inv-no')?.value || '',
        date: document.getElementById('hdr-date')?.value || new Date().toISOString().split('T')[0],
        dueDate: document.getElementById('pay-credit-due-date')?.value || '',
        customerName: custSearch || 'عميل آجل',
        currency: getCurrency(),
        creditAmount: creditAmt,
        cashAmount: cashAmt,
        bankTransfers: bankTransfers,
        cheques: cheques,
        grandTotal: parseNum(document.getElementById('t-grand').textContent)
    };
    
    if (window.InvoicePrinter && typeof window.InvoicePrinter.printPromissoryNote === 'function') {
        window.InvoicePrinter.printPromissoryNote(tempInv);
    }
}

function printCurrentPromissoryNote(invNo) {
    const str = localStorage.getItem('erp_inv_' + invNo) || localStorage.getItem('erp_draft_' + invNo);
    if (!str) {
        showToast('❌ لم يتم العثور على الفاتورة', 'error');
        return;
    }
    try {
        const data = JSON.parse(str);
        if (window.InvoicePrinter && typeof window.InvoicePrinter.printPromissoryNote === 'function') {
            window.InvoicePrinter.printPromissoryNote(data);
        }
    } catch(e) {
        console.error("Error printing promissory note:", e);
    }
}

function autofillRemaining(type) {
    const cur = getCurrency();
    const invTotal = getInvoiceTotal();
    const labor = parseNum(document.getElementById('t-labor')?.value || 0);
    const transport = parseNum(document.getElementById('t-transport')?.value || 0);
    const discountAmt = parseNum(document.getElementById('discount-amt')?.value || 0);
    const taxAmt = parseNum(document.getElementById('tax-amt')?.value || 0);
    const additionAmt = parseNum(document.getElementById('addition-amt')?.value || 0);
    const grand = invTotal + labor + transport + additionAmt + taxAmt - discountAmt;
    
    const cashActive = document.getElementById('toggle-cash')?.classList.contains('active') || false;
    const bankActive = document.getElementById('toggle-bank')?.classList.contains('active') || false;
    const chequeActive = document.getElementById('toggle-cheque')?.classList.contains('active') || false;
    
    const cash = (cashActive && type !== 'cash') ? parseNum(document.getElementById('pay-cash-amount')?.value || 0) : 0;
    
    let transfersSum = 0;
    if (bankActive && type !== 'bank') {
        document.querySelectorAll('.bt-amount-input').forEach(input => {
            transfersSum += parseNum(input.value);
        });
    }
    
    let chequesSum = 0;
    if (chequeActive && type !== 'cheque') {
        document.querySelectorAll('.ch-amount-input').forEach(input => {
            chequesSum += parseNum(input.value);
        });
    }
    
    const otherPayments = cash + transfersSum + chequesSum;
    const remainingToFill = Math.max(0, grand - otherPayments);
    const fillVal = remainingToFill > 0 ? (remainingToFill % 1 === 0 ? remainingToFill.toString() : remainingToFill.toFixed(2)) : '0';
    
    if (type === 'cash') {
        const cashInput = document.getElementById('pay-cash-amount');
        if (cashInput) cashInput.value = fillVal;
    } else if (type === 'credit') {
        const creditInput = document.getElementById('pay-credit-amount');
        if (creditInput) creditInput.value = fillVal;
    } else if (type === 'bank') {
        const firstAmtInput = document.querySelector('#bank-transfers-list .bt-amount-input');
        if (firstAmtInput) {
            firstAmtInput.value = fillVal;
        }
    } else if (type === 'cheque') {
        const firstAmtInput = document.querySelector('#cheques-list .ch-amount-input');
        if (firstAmtInput) {
            firstAmtInput.value = fillVal;
        }
    }
    
    recalcPaymentSummary();
}

function getPaymentMethodFromUI() {
    const cashActive = document.getElementById('toggle-cash').classList.contains('active');
    const creditActive = document.getElementById('toggle-credit').classList.contains('active');
    const bankActive = document.getElementById('toggle-bank').classList.contains('active');
    const chequeActive = document.getElementById('toggle-cheque').classList.contains('active');
    
    if (!cashActive && !creditActive && !bankActive && !chequeActive) {
        return 'credit';
    }
    
    const cashAmt = cashActive ? parseNum(document.getElementById('pay-cash-amount').value) : 0;
    const creditAmt = creditActive ? parseNum(document.getElementById('pay-credit-amount').value) : 0;
    
    let transfersCount = 0;
    if (bankActive) {
        document.querySelectorAll('#bank-transfers-list .bt-amount-input').forEach(input => {
            if (parseNum(input.value) > 0) transfersCount++;
        });
    }
    
    let chequesCount = 0;
    if (chequeActive) {
        document.querySelectorAll('#cheques-list .ch-amount-input').forEach(input => {
            if (parseNum(input.value) > 0) chequesCount++;
        });
    }
    
    if (creditAmt > 0 && cashAmt === 0 && transfersCount === 0 && chequesCount === 0) {
        return 'credit';
    } else if (transfersCount > 0 && cashAmt === 0 && creditAmt === 0 && chequesCount === 0 && transfersCount === 1) {
        return 'bank';
    } else if (chequesCount > 0 && cashAmt === 0 && creditAmt === 0 && transfersCount === 0 && chequesCount === 1) {
        return 'cheque';
    } else if (cashAmt > 0 && creditAmt === 0 && transfersCount === 0 && chequesCount === 0) {
        return 'cash';
    } else {
        return 'hybrid';
    }
}

function loadPaymentDataIntoUI(data) {
    try {
        initMultiPaymentSystem(); // Clear first
        
        if (!data) return;
        
        const cashInput = document.getElementById('pay-cash-amount');
        const creditInput = document.getElementById('pay-credit-amount');
        const cashAccSelect = document.getElementById('hdr-payment-account');
        const dueDateInput = document.getElementById('pay-credit-due-date');
        
        // Deactivate all toggle buttons first
        document.getElementById('toggle-cash').classList.remove('active');
        document.getElementById('toggle-credit').classList.remove('active');
        document.getElementById('toggle-bank').classList.remove('active');
        document.getElementById('toggle-cheque').classList.remove('active');
        
        if (data.paymentMethod === 'hybrid' || data.paymentMethod === 'multipay') {
            if (data.cashAmount > 0) {
                document.getElementById('toggle-cash').classList.add('active');
                if (cashInput) cashInput.value = (data.cashAmount || 0).toFixed(2);
                if (cashAccSelect && data.paymentAccountId) cashAccSelect.value = data.paymentAccountId;
            }
            if (data.creditAmount > 0) {
                document.getElementById('toggle-credit').classList.add('active');
                if (creditInput) creditInput.value = (data.creditAmount || 0).toFixed(2);
                if (dueDateInput && data.dueDate) dueDateInput.value = data.dueDate;
            }
            
            // Load Bank transfers
            if (data.bankTransfers && data.bankTransfers.length > 0) {
                document.getElementById('toggle-bank').classList.add('active');
                data.bankTransfers.forEach(bt => {
                    addBankTransferRow(bt);
                });
            }
            // Load Cheques
            if (data.cheques && data.cheques.length > 0) {
                document.getElementById('toggle-cheque').classList.add('active');
                data.cheques.forEach(ch => {
                    addChequeRow(ch);
                });
            }
        } else {
            // Legacy / Standard invoice conversions
            if (data.paymentMethod === 'credit') {
                document.getElementById('toggle-credit').classList.add('active');
                if (creditInput) creditInput.value = (data.grandTotal || 0).toFixed(2);
                if (dueDateInput && data.dueDate) dueDateInput.value = data.dueDate;
            } else if (data.paymentMethod === 'cash') {
                document.getElementById('toggle-cash').classList.add('active');
                if (cashInput) cashInput.value = (data.grandTotal || 0).toFixed(2);
                if (cashAccSelect && data.paymentAccountId) cashAccSelect.value = data.paymentAccountId;
            } else if (data.paymentMethod === 'bank') {
                document.getElementById('toggle-bank').classList.add('active');
                addBankTransferRow({
                    bankAccountId: data.paymentAccountId,
                    reference: data.reference || data.payDetail1 || '',
                    amount: data.grandTotal || 0
                });
            } else if (data.paymentMethod === 'cheque') {
                document.getElementById('toggle-cheque').classList.add('active');
                addChequeRow({
                    chequeNo: data.chequeNo || data.payDetail1 || '',
                    bankName: data.bankName || data.payDetail2 || '',
                    dueDate: data.dueDate || data.payDetail3 || '',
                    amount: data.grandTotal || 0
                });
            }
        }
        
        updatePaymentSectionsVisibility();
        recalcPaymentSummary();
    } catch(e) {
        console.error("Error in loadPaymentDataIntoUI:", e);
    }
}

// ════════════════════════════════════════
//  SAVE / SUBMIT
// ════════════════════════════════════════
function saveDraft() {
    if (rows.length === 0) { showToast('⚠️ لا توجد أصناف لحفظها', 'warning'); return; }
    const paymentMethod = getPaymentMethodFromUI();
    const cashActive = document.getElementById('toggle-cash').classList.contains('active');
    const creditActive = document.getElementById('toggle-credit').classList.contains('active');
    const bankActive = document.getElementById('toggle-bank').classList.contains('active');
    const chequeActive = document.getElementById('toggle-cheque').classList.contains('active');
    
    const cashAmt = cashActive ? parseNum(document.getElementById('pay-cash-amount').value) : 0;
    const creditAmt = creditActive ? parseNum(document.getElementById('pay-credit-amount').value) : 0;
    
    let bankTransfers = [];
    if (bankActive) {
        document.querySelectorAll('#bank-transfers-list .payment-row-item').forEach(row => {
            const bankSel = row.querySelector('.bt-bank-select');
            const branchSel = row.querySelector('.bt-branch-select');
            const cpSel = row.querySelector('.bt-cp-bank-select');
            const bankName = bankSel ? bankSel.value : '';
            const branchAccId = branchSel ? branchSel.value : '';
            const branch = branchSel && branchSel.selectedIndex >= 0 ? (branchSel.options[branchSel.selectedIndex].dataset.branch || '') : '';
            const bankAccountId = branchAccId || bankName;
            const counterpartyBank = cpSel ? cpSel.value : '';
            const reference = row.querySelector('.bt-ref-input').value;
            const notes = row.querySelector('.bt-note-input') ? row.querySelector('.bt-note-input').value : '';
            const amount = parseNum(row.querySelector('.bt-amount-input').value);
            if (amount > 0) {
                bankTransfers.push({ bankAccountId, bankName, branch, counterpartyBank, reference, notes, amount });
            }
        });
    }
    
    let cheques = [];
    if (chequeActive) {
        document.querySelectorAll('#cheques-list .payment-row-item').forEach(row => {
            const chequeNo = row.querySelector('.ch-no-input').value;
            const bankSel = row.querySelector('.ch-bank-select');
            const branchSel = row.querySelector('.ch-branch-select');
            const cpSel = row.querySelector('.ch-cp-bank-select');
            const bankName = bankSel ? bankSel.value : '';
            const branchAccId = branchSel ? branchSel.value : '';
            const branch = branchSel && branchSel.selectedIndex >= 0 ? (branchSel.options[branchSel.selectedIndex].dataset.branch || '') : '';
            const bankAccountId = branchAccId || bankName;
            const counterpartyBank = cpSel ? cpSel.value : '';
            const dueDate = row.querySelector('.ch-date-input').value;
            const amount = parseNum(row.querySelector('.ch-amount-input').value);
            if (amount > 0) {
                cheques.push({ chequeNo, bankAccountId, bankName, branch, counterpartyBank, dueDate, amount });
            }
        });
    }

    // Automatically remove any empty rows without an item selected
    rows = rows.filter(r => r && r.itemId && String(r.itemId).trim() !== '');
    if (rows.length === 0) {
        showToast('⚠️ لا توجد أصناف لحفظها في المسودة', 'warning', 2500);
        return;
    }

    const data = {
        invoiceNo: document.getElementById('hdr-inv-no').value,
        date: document.getElementById('hdr-date').value,
        customer: document.getElementById('hdr-customer').value,
        saleType: currentSaleType,
        currency: getCurrency(),
        exchangeRate: document.getElementById('hdr-exchange-rate').value,
        systemExchangeRate: (typeof window.getExchangeRateForCurrency === 'function' ? window.getExchangeRateForCurrency('USD') : 1) || 1,
        paymentMethod: paymentMethod,
        paymentAccountId: document.getElementById('hdr-payment-account').value,
        cashAmount: cashAmt,
        creditAmount: creditAmt,
        bankTransfers: bankTransfers,
        cheques: cheques,
        warehouse: document.getElementById('hdr-warehouse').value,
        description: document.getElementById('hdr-description').value,
        items: rows,
        notes: document.getElementById('inv-notes').value,
        status: 'draft'
    };
    localStorage.setItem('erp_draft_' + data.invoiceNo, JSON.stringify(data));
    showToast('📑 تم حفظ المسودة بنجاح', 'success', 2500);
}

async function submitInvoice(ignoreWarnings = false) {
    if (window.isSubmitting) return;
    window.isSubmitting = true;

    try {
        if (window.isInvoiceLocked && !window.isInvoiceEditingPermitted) {
            showToast('🔒 الفاتورة مرحّلة ومقفلة — يرجى تأكيد فك القفل للتعديل', 'warning', 5000);
            requestEditPostedInvoice(currentViewedInvoiceNo);
            window.isSubmitting = false;
            return;
        }

        if (currentViewedInvoiceNo) {
            // Edit mode check
            const invDate = document.getElementById('hdr-date').value;
            if (typeof window.canEditRecordAsync === 'function' ? !(await window.canEditRecordAsync(invDate, 'sales')) : !window.canEditRecord(invDate, 'sales')) {
                window.isSubmitting = false;
                return; // blocked by policy
            }

            const amendMsg = `الفاتورة رقم (${currentViewedInvoiceNo}) مرحّلة ومثبتة في قيود النظام.\nسيتم حفظ التعديلات كـ «نسخة معدّلة» وتحديث قيود الحسابات والأرصدة، وإرسال إشعار رسمي للعميل يفيد بتعديل الفاتورة.\nهل تريد المتابعة وحفظ التعديلات الآن؟`;
            const okAmend = typeof window.showCenteredConfirmModal === 'function'
                ? await window.showCenteredConfirmModal({ title: 'تأكيد حفظ التعديلات', badge: 'فاتورة مرحّلة', icon: '✏️', tone: 'warning', message: amendMsg, confirmText: '✅ نعم، حفظ التعديلات', cancelText: '✕ إلغاء' })
                : confirm(amendMsg);
            if (!okAmend) {
                window.isSubmitting = false;
                return;
            }
        }

        const custId = document.getElementById('hdr-customer').value;
        if (!custId) { showToast('❌ يرجى تحديد العميل لتأكيد الفاتورة', 'error'); window.isSubmitting = false; return; }

        // Automatically clean and remove any empty rows without an item selected
        const hadEmptyRows = rows.some(r => !r.itemId || String(r.itemId).trim() === '');
        if (hadEmptyRows) {
            rows = rows.filter(r => r && r.itemId && String(r.itemId).trim() !== '');
            if (typeof renderGrid === 'function') renderGrid();
            if (typeof recalcAll === 'function') recalcAll();
        }

        if (rows.length === 0) { 
            showToast('❌ لا يمكن تأكيد فاتورة فارغة، يرجى اختيار صنف', 'error'); 
            window.isSubmitting = false; 
            return; 
        }

        const hasZeroQty = rows.some(r => r.quantity <= 0);
        if (hasZeroQty) { showToast('⚠️ الكمية يجب أن تكون أكبر من صفر', 'warning'); window.isSubmitting = false; return; }

    const cur = getCurrency();
    const grandTotal = document.getElementById('t-grand').textContent;
    const grandAmount = parseNum(grandTotal);

    // 🛡️ Enterprise Financial Approval Limits Enforcement (Discount & Invoice Amount)
    if (window.MagaieesPermissions && typeof window.MagaieesPermissions.checkFinancialLimits === 'function' && !window.managerOverrideBypass) {
        const invTotalVal = typeof getInvoiceTotal === 'function' ? getInvoiceTotal() : grandAmount;
        const discountAmt = parseNum(document.getElementById('discount-amt')?.value || 0);
        const discountPct = invTotalVal > 0 ? ((discountAmt / invTotalVal) * 100) : 0;

        // 1. Discount limit check
        const discCheck = window.MagaieesPermissions.checkFinancialLimits('discount_percent', discountPct);
        if (!discCheck.allowed) {
            window.isSubmitting = false;
            window.MagaieesPermissions.requestManagerApproval({
                actionType: 'discount_exceeded',
                details: `طلب تطبيق خصم بنسبة (${discountPct.toFixed(1)}%) وهو أعلى من حد الصلاحية المسموح (${discCheck.maxAllowed}%).`,
                onApproved: (mgr) => {
                    window.managerOverrideBypass = true;
                    submitInvoice(ignoreWarnings);
                    setTimeout(() => { window.managerOverrideBypass = false; }, 2000);
                },
                onRejected: () => {
                    if (typeof showToast === 'function') showToast('❌ تم رفض طلب تجاوز حد الخصم من قبل المشرف', 'warning');
                }
            });
            return;
        }

        // 2. Invoice amount limit check
        const invCheck = window.MagaieesPermissions.checkFinancialLimits('invoice_amount', grandAmount);
        if (!invCheck.allowed) {
            window.isSubmitting = false;
            window.MagaieesPermissions.requestManagerApproval({
                actionType: 'invoice_amount_exceeded',
                details: `إصدار فاتورة مبيعات بقيمة (${grandAmount.toLocaleString('en-US')} ${cur}) وهو أعلى من السقف المالي للمستخدم (${invCheck.maxAllowed.toLocaleString('en-US')} ${cur}).`,
                onApproved: (mgr) => {
                    window.managerOverrideBypass = true;
                    submitInvoice(ignoreWarnings);
                    setTimeout(() => { window.managerOverrideBypass = false; }, 2000);
                },
                onRejected: () => {
                    if (typeof showToast === 'function') showToast('❌ تم رفض اعتماد سقف الفاتورة المالي', 'warning');
                }
            });
            return;
        }
    }

    // 🛡️ Preventive AI Risk Radar (FX Replacement Cost + Transaction Anomalies)
    if (!ignoreWarnings && !window.managerOverrideBypass && window.MagaiesRiskRadar && typeof window.MagaiesRiskRadar.guardBeforeSave === 'function') {
        const rrRate = parseNum(document.getElementById('hdr-exchange-rate')?.value || 0) || (typeof window.getExchangeRateForCurrency === 'function' ? window.getExchangeRateForCurrency('USD') : 6000);
        const rrSub = typeof getInvoiceTotal === 'function' ? getInvoiceTotal() : grandAmount;
        const rrDisc = parseNum(document.getElementById('discount-amt')?.value || 0);
        const rrRes = await window.MagaiesRiskRadar.guardBeforeSave('sale', {
            docId: currentViewedInvoiceNo || (document.getElementById('inv-number')?.textContent || '').trim(),
            isEdit: !!currentViewedInvoiceNo,
            partyId: custId,
            partyName: document.getElementById('hdr-customer-search')?.value || '',
            currency: cur,
            usdRate: rrRate,
            amountSdg: cur === 'USD' ? (grandAmount * rrRate) : grandAmount,
            subTotal: rrSub,
            discountAmount: rrDisc,
            items: rows
        });
        if (!rrRes || !rrRes.allowed) { window.isSubmitting = false; return; }
    }

    // --- 1. Multi-Payment Read & Validation ---
    const cashActive = document.getElementById('toggle-cash').classList.contains('active');
    const creditActive = document.getElementById('toggle-credit').classList.contains('active');
    const bankActive = document.getElementById('toggle-bank').classList.contains('active');
    const chequeActive = document.getElementById('toggle-cheque').classList.contains('active');

    let cashAmt = 0;
    let creditAmt = 0;
    let overpaidAmt = 0;
    let bankTransfers = [];
    let transfersSum = 0;
    let cheques = [];
    let chequesSum = 0;
    let paymentMethod = 'cash';

    if (!cashActive && !creditActive && !bankActive && !chequeActive) {
        // DEFAULT RULE: If no payment method is toggled, default to Credit (Deferred) for full amount
        creditAmt = grandAmount;
        overpaidAmt = 0;
        paymentMethod = 'credit';
    } else {
        if (cashActive) {
            cashAmt = parseNum(document.getElementById('pay-cash-amount')?.value || 0);
        }
        
        const showSalesPayAlert = (el, msg) => {
            window.isSubmitting = false;
            const targetEl = (typeof el === 'string') ? document.querySelector(el) : el;
            const focusOffending = () => {
                if (targetEl && targetEl.style) {
                    const pSec = targetEl.closest && targetEl.closest('#pay-bank-section, #pay-cheque-section, #pay-cash-section');
                    if (pSec) pSec.style.display = 'flex';
                    targetEl.style.border = '3px solid #ef4444';
                    targetEl.style.boxShadow = '0 0 18px rgba(239,68,68,0.78)';
                    try { targetEl.scrollIntoView({ behavior: 'smooth', block: 'center' }); targetEl.focus(); if (typeof targetEl.select === 'function') targetEl.select(); } catch (_) {}
                    setTimeout(() => { if (targetEl && targetEl.style) { targetEl.style.border = ''; targetEl.style.boxShadow = ''; } }, 6000);
                }
            };
            const isDup = /مكرر|مسجل مسبقاً|موجود مسبقاً|تم استخدامه من قبل/.test(msg);
            const isShort = !isDup && /6 خانات|6 أرقام|أقل/.test(msg);
            const titleTxt = isDup ? 'تنبيه: رقم مكرر مسبقاً' : (isShort ? 'تنبيه: رقم التحويلة أقل من 6 خانات' : 'تنبيه: يرجى مراجعة بيانات السداد');
            const isLight = document.documentElement.classList.contains('light-theme');
            const oldOv = document.getElementById('sal-pay-err-center-modal');
            if (oldOv) oldOv.remove();
            const ov = document.createElement('div');
            ov.id = 'sal-pay-err-center-modal';
            ov.style.cssText = 'position:fixed;inset:0;z-index:2147483647;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(2,6,23,0.68);backdrop-filter:blur(7px);direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
            const cardBg = isLight ? 'linear-gradient(160deg,#ffffff 0%,#fff7ed 60%,#fee2e2 100%)' : 'linear-gradient(160deg,#172554 0%,#0f172a 58%,#1e1b4b 100%)';
            const cardBorder = isLight ? '3px solid #dc2626' : '2.5px solid #f87171';
            const txtCol = isLight ? '#140c06' : '#ffffff';
            const enteredVal = (!isShort && targetEl && targetEl.value && String(targetEl.value).trim()) ? `<div style="display:inline-flex;align-items:center;gap:8px;padding:6px 16px;border-radius:10px;background:${isLight ? '#fee2e2' : 'rgba(239,68,68,0.22)'};border:1.5px solid #ef4444;color:${isLight ? '#991b1b' : '#fecaca'};font-size:1.15rem;font-weight:900;font-family:Outfit,monospace;direction:ltr;margin-bottom:14px;">${String(targetEl.value).trim()}</div>` : '';
            const btnTxt = (isShort || isDup) ? '✏️ تعديل الرقم' : '✏️ تعديل الرقم الآن';
            ov.innerHTML = `<div style="width:min(${isShort ? '460px' : '520px'},94vw);background:${cardBg};border:${cardBorder};border-radius:22px;padding:28px 26px 24px;text-align:center;box-shadow:0 28px 75px rgba(0,0,0,0.62),0 0 0 4px rgba(239,68,68,0.22);"><div style="width:70px;height:70px;margin:0 auto 14px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:2.2rem;background:radial-gradient(circle at 30% 30%,#fca5a5 0%,#ef4444 48%,#991b1b 100%);border:3px solid #fecaca;">🚫</div><div style="font-size:1.48rem;font-weight:900;color:${isLight ? '#b91c1c' : '#fca5a5'};margin-bottom:10px;">${titleTxt}</div>${enteredVal}<div style="font-size:1.18rem;font-weight:800;line-height:1.7;color:${txtCol};margin-bottom:22px;">${msg.replace(/^🚫\s*/, '')}</div><div><button type="button" id="sal-pay-err-fix-btn" style="min-width:210px;height:48px;padding:0 26px;border-radius:13px;border:2px solid #fca5a5;border-bottom:4px solid #7f1d1d;background:linear-gradient(180deg,#ef4444 0%,#dc2626 52%,#b91c1c 100%);color:#ffffff;font-family:Cairo,sans-serif;font-size:1.12rem;font-weight:900;cursor:pointer;">${btnTxt}</button></div></div>`;
            const closeAndFocus = () => { document.removeEventListener('keydown', onKey); ov.remove(); focusOffending(); };
            const onKey = (ev) => { if (ev.key === 'Escape' || ev.key === 'Enter') { ev.preventDefault(); closeAndFocus(); } };
            ov.addEventListener('click', (ev) => { if (ev.target === ov) closeAndFocus(); });
            document.body.appendChild(ov);
            document.addEventListener('keydown', onKey);
            const fixBtn = document.getElementById('sal-pay-err-fix-btn');
            if (fixBtn) { fixBtn.onclick = closeAndFocus; setTimeout(() => fixBtn.focus(), 40); }
        };

        if (bankActive) {
            document.querySelectorAll('#bank-transfers-list .payment-row-item').forEach((row, idx) => {
                const bankSelEl = row.querySelector('.bt-bank-select');
                const branchSelEl = row.querySelector('.bt-branch-select');
                const cpSelEl = row.querySelector('.bt-cp-bank-select');
                const bankName = bankSelEl ? bankSelEl.value : '';
                const branchAccId = branchSelEl ? branchSelEl.value : '';
                const branch = branchSelEl && branchSelEl.selectedIndex >= 0 ? (branchSelEl.options[branchSelEl.selectedIndex].dataset.branch || '') : '';
                const bankAccountId = branchAccId || bankName;
                const counterpartyBank = cpSelEl ? cpSelEl.value : '';
                const refEl = row.querySelector('.bt-ref-input') || row.querySelector('.bt-no-input');
                const reference = refEl ? refEl.value.trim() : '';
                const imgHash = (refEl && refEl.dataset && refEl.dataset.imgHash) ? refEl.dataset.imgHash : '';
                const noteEl = row.querySelector('.bt-note-input');
                const notes = noteEl ? noteEl.value.trim() : '';
                const amountEl = row.querySelector('.bt-amount-input');
                const amount = amountEl ? parseNum(amountEl.value) : 0;
                if (amount > 0) {
                    bankTransfers.push({ bankAccountId, bankName, branch, counterpartyBank, reference, notes, imgHash, amount, _refEl: refEl, _bankEl: bankSelEl, _rowNum: idx + 1 });
                    transfersSum += amount;
                }
            });
        }

        if (bankTransfers.length > 0 && currentSaleType !== 'preliminary') {
            const toLatinDigits = (v) => String(v || '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/\D/g, '');
            const fmtDupDay = (rawDate) => {
                const s = String(rawDate || '').trim().slice(0, 10);
                if (!s) return '';
                const dObj = new Date(s + 'T00:00:00');
                const days = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
                return isNaN(dObj.getTime()) ? (' بتاريخ ' + s) : (' يوم ' + days[dObj.getDay()] + ' بتاريخ ' + s);
            };
            const resolveDupScreen = (rec, stKey) => {
                const refInv = String((rec && rec.refInvoice) || '').trim().toUpperCase();
                if ((rec && rec.autoFromPurchase) || refInv.startsWith('P')) return 'شاشة المشتريات';
                if ((rec && rec.autoFromSales) || refInv.startsWith('S')) return 'شاشة المبيعات';
                if (stKey === 'erp_payments_v1' || stKey === 'erp_receipts_v1' || (rec && rec.isGrouped)) return 'شاشة الحركة المالية المجمعة';
                return 'شاشة الحركة المالية';
            };
            const seenLocalLast6 = new Map();
            const curLinkedV = (document.getElementById('sal-fin-mov-seq-badge')?.dataset?.targetVoucher || '').trim();
            const toVerifyServer = [];
            if (!(window._salVerifiedRefsSet instanceof Set)) window._salVerifiedRefsSet = new Set();

            for (let bIdx = 0; bIdx < bankTransfers.length; bIdx++) {
                const bt = bankTransfers[bIdx];
                if (!bt.bankAccountId || String(bt.bankAccountId).trim() === '') {
                    showSalesPayAlert(bt._bankEl || '#bank-transfers-list', 'يجب اختيار البنك للتحويلة رقم ' + bt._rowNum + ' قبل الحفظ');
                    return;
                }
                const cleanDigits = toLatinDigits(bt.reference);
                if (cleanDigits.length < 6) {
                    showSalesPayAlert(bt._refEl || '#bank-transfers-list', 'يجب أن يكون رقم التحويلة 6 خانات وما فوق');
                    return;
                }
                const last6 = cleanDigits.slice(-6);
                if (seenLocalLast6.has(last6)) {
                    showSalesPayAlert(bt._refEl || '#bank-transfers-list', 'رقم التحويلة (' + bt.reference + ') مكرر داخل نفس الفاتورة بين التحويلة رقم ' + seenLocalLast6.get(last6) + ' والتحويلة رقم ' + bt._rowNum);
                    return;
                }
                seenLocalLast6.set(last6, bt._rowNum);
                const stores = ['erp_single_receipts_v1', 'erp_single_payments_v1', 'erp_receipts_v1', 'erp_payments_v1'];
                for (const stKey of stores) {
                    let arr = [];
                    try { arr = JSON.parse(localStorage.getItem(stKey) || '[]') || []; } catch (_) {}
                    for (const rec of arr) {
                        if (!rec || rec.deleted) continue;
                        const recNo = String(rec.voucherNo || rec.id || '').trim();
                        if (curLinkedV && recNo === curLinkedV && currentViewedInvoiceNo) continue;
                        if (currentViewedInvoiceNo && String(rec.refInvoice || '') === String(currentViewedInvoiceNo)) continue;
                        const refs = [rec.mobileTransferNo, rec.transferNo, rec.transferRef, ...(Array.isArray(rec.bankTransfers) ? rec.bankTransfers.map(x => x && (x.transferNo || x.reference)) : [])];
                        for (const r of refs) {
                            const d = toLatinDigits(r);
                            if (d.length >= 6 && d.slice(-6) === last6) {
                                showSalesPayAlert(bt._refEl || '#bank-transfers-list', 'رقم التحويلة (' + bt.reference + ') تم استخدامه من قبل في حركة مالية رقم (' + (recNo || 'سابق') + ')' + fmtDupDay(rec.date || rec.createdAt) + ' في ' + resolveDupScreen(rec, stKey));
                                return;
                            }
                        }
                    }
                }
                const vKey = last6 + '|' + (currentViewedInvoiceNo || 'new');
                if (!window._salVerifiedRefsSet.has(vKey)) toVerifyServer.push({ bt, cleanDigits, vKey });
            }

            if (toVerifyServer.length > 0) {
                window.isSubmitting = false;
                Promise.all(toVerifyServer.map(item =>
                    fetch('single-cash-payment.php?api=check_duplicate&ref=' + encodeURIComponent(item.cleanDigits) + '&voucherNo=' + encodeURIComponent(currentViewedInvoiceNo ? curLinkedV : ''))
                        .then(r => r.json()).then(res => ({ item, res })).catch(() => ({ item, res: { duplicate: false } }))
                )).then(results => {
                    const dupHit = results.find(x => x.res && x.res.duplicate);
                    if (dupHit) {
                        const mV = dupHit.res.matchedVoucher || '';
                        const mD = String(dupHit.res.matchedDate || '').trim().slice(0, 10);
                        const mScr = dupHit.res.matchedScreen || 'شاشة الحركة المالية';
                        const dObj = mD ? new Date(mD + 'T00:00:00') : null;
                        const days = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
                        const dayStr = mD ? ((dObj && !isNaN(dObj.getTime())) ? (' يوم ' + days[dObj.getDay()] + ' بتاريخ ' + mD) : (' بتاريخ ' + mD)) : '';
                        const dupMsg = mV ? ('رقم التحويلة (' + dupHit.item.bt.reference + ') تم استخدامه من قبل في حركة مالية رقم (' + mV + ')' + dayStr + ' في ' + mScr) : (dupHit.res.error || ('رقم التحويلة (' + dupHit.item.bt.reference + ') تم استخدامه من قبل'));
                        showSalesPayAlert(dupHit.item.bt._refEl || '#bank-transfers-list', dupMsg);
                        return;
                    }
                    results.forEach(x => window._salVerifiedRefsSet.add(x.item.vKey));
                    setTimeout(() => { results.forEach(x => window._salVerifiedRefsSet.delete(x.item.vKey)); }, 4000);
                    submitInvoice(ignoreWarnings);
                });
                return;
            }
            bankTransfers.forEach(bt => { delete bt._refEl; delete bt._bankEl; delete bt._rowNum; });
        }
        
        if (chequeActive) {
            document.querySelectorAll('#cheques-list .payment-row-item').forEach((row, idx) => {
                const noEl = row.querySelector('.ch-no-input');
                const bankSel = row.querySelector('.ch-bank-select');
                const cpSel = row.querySelector('.ch-cp-bank-select');
                const noteEl = row.querySelector('.bt-note-input') || row.querySelector('.ch-note-input');
                const chequeNo = noEl ? noEl.value.trim() : '';
                const bankAccountId = bankSel ? bankSel.value : 'PENDING_CHEQUES';
                const bankName = bankSel && bankSel.selectedIndex >= 0 ? bankSel.options[bankSel.selectedIndex].text.replace(/^[🏦📝]\s*/, '').trim() : bankAccountId;
                const counterpartyBank = cpSel ? cpSel.value : '';
                const dueDate = row.querySelector('.ch-date-input') ? row.querySelector('.ch-date-input').value : '';
                const notes = noteEl ? noteEl.value.trim() : '';
                const amountEl = row.querySelector('.ch-amount-input');
                const amount = amountEl ? parseNum(amountEl.value) : 0;
                if (amount > 0) {
                    cheques.push({ chequeNo, bankAccountId, bankName, counterpartyBank, dueDate, notes, amount, _noEl: noEl, _rowNum: idx + 1 });
                    chequesSum += amount;
                }
            });
            for (const ch of cheques) {
                if (!ch.chequeNo) {
                    showToast('🚫 يرجى كتابة رقم الشيك (الشيك رقم ' + ch._rowNum + ') قبل الحفظ', 'error');
                    if (ch._noEl) { try { ch._noEl.focus(); } catch(_){} }
                    return;
                }
                delete ch._noEl; delete ch._rowNum;
            }
        }

        const totalPaymentsPaid = cashAmt + transfersSum + chequesSum;
        if (totalPaymentsPaid < grandAmount) {
            creditAmt = Math.max(0, grandAmount - totalPaymentsPaid);
            overpaidAmt = 0;
        } else {
            creditAmt = 0;
            overpaidAmt = Math.max(0, totalPaymentsPaid - grandAmount);
        }

        if (cashAmt > 0 && transfersSum === 0 && chequesSum === 0 && creditAmt === 0) {
            paymentMethod = 'cash';
        } else if (transfersSum > 0 && cashAmt === 0 && chequesSum === 0 && creditAmt === 0) {
            paymentMethod = 'bank';
        } else if (chequesSum > 0 && cashAmt === 0 && transfersSum === 0 && creditAmt === 0) {
            paymentMethod = 'cheque';
        } else if (totalPaymentsPaid === 0) {
            paymentMethod = 'credit';
        } else {
            paymentMethod = 'hybrid';
        }
    }

    const cust = CUSTOMERS.find(c => String(c.id) === String(custId));

    // --- Hard Block: 2 Unpaid Credit Invoices (Run if there is credit amount) ---
    if (creditAmt > 0 && cust && cust.id !== 'walk-in') {
        const debt = cust.ledger || 0;
        if (debt > 0 && !currentViewedInvoiceNo) {
            let allSales = JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || [];
            const creditInvs = allSales.filter(inv => (inv.customer === cust.id || inv.customerId === cust.id) && (inv.paymentMethod === 'credit' || (inv.creditAmount && inv.creditAmount > 0)));
            creditInvs.reverse(); // Newest first

            let remainingDebt = debt;
            let unpaidCount = 0;

            for (const inv of creditInvs) {
                let invTotal = inv.creditAmount !== undefined ? inv.creditAmount : inv.grandTotal;
                if (invTotal === undefined) {
                    invTotal = inv.items ? inv.items.reduce((sum, item) => sum + ((item.quantity||0) * (item.price||0)), 0) : 0;
                }
                remainingDebt -= invTotal;
                unpaidCount++;
                if (remainingDebt <= 0) break;
            }

            if (unpaidCount >= 2) {
                const existing = document.getElementById('confirm-warning-overlay');
                if (existing) existing.remove();
                
                alert(`❌ حظر ائتماني صارم!\nالعميل (${cust.name}) لديه ${unpaidCount} فواتير آجلة سابقة لم يقم بسدادها بالكامل.\nيجب سداد الديون القديمة أولاً لإنشاء فاتورة آجلة جديدة.`);
                window.isSubmitting = false; return;
            }
        }
    }
    // ---------------------------------------------

    let warnings = [];

    // 2-Stage Split vs Delivery Stock Reservation Governance (unconditional fail-closed pre-save guard)
    {
        const selectedWh = document.getElementById('hdr-warehouse')?.value || '';
        const isQuoteOnly = (currentSaleType === 'preliminary' || currentSaleType === 'draft' || currentSaleType === 'proforma');
        if (!isQuoteOnly && !currentViewedInvoiceNo) {
            const curUserGuard = (typeof window.getCurrentUserInfo === 'function') ? window.getCurrentUserInfo() : null;
            const userRole = String((curUserGuard && (curUserGuard.role || curUserGuard.userRole)) || localStorage.getItem('user_role') || '').toLowerCase();
            const isAdminUser = ['admin', 'super_admin', 'owner', 'superadmin'].includes(userRole);
            const aggByKey = new Map();
            for (const row of rows) {
                const item = ITEMS.find(i => String(i.id) === String(row.itemId));
                if (!item) continue;
                const calcs = getRowCalcs(row);
                const rWh = getResolvedWarehouse(row) || selectedWh;
                const key = `${item.id}|${rWh}`;
                const prev = aggByKey.get(key) || { item, whId: rWh, reqQty: 0 };
                prev.reqQty = Math.round((prev.reqQty + (Number(calcs.baseQty) || 0)) * 10000) / 10000;
                aggByKey.set(key, prev);
            }
            const negBlockedItems = [];
            for (const entry of aggByKey.values()) {
                const { item, whId, reqQty } = entry;
                if (reqQty <= 0) continue;
                const allowNegStock = (window.MagaiesInventoryGuard2027 && typeof window.MagaiesInventoryGuard2027.isNegativeAllowed === 'function')
                    ? Boolean(window.MagaiesInventoryGuard2027.isNegativeAllowed(whId)) : false;
                if (allowNegStock) continue;
                const ats = (window.InventoryRules2027 && typeof window.InventoryRules2027.getAvailableToSell === 'function')
                    ? window.InventoryRules2027.getAvailableToSell(item.id, whId)
                    : {
                        actual_qty: Number((item.actualStock && item.actualStock[whId]) ?? (item.stock && item.stock[whId]) ?? 0) || 0,
                        reserved_qty: Number((item.reservedStock && item.reservedStock[whId]) ?? 0) || 0,
                        available_to_sell: (Number((item.actualStock && item.actualStock[whId]) ?? (item.stock && item.stock[whId]) ?? 0) || 0) - (Number((item.reservedStock && item.reservedStock[whId]) ?? 0) || 0)
                    };
                if (reqQty > ats.available_to_sell + 0.0001) {
                    const shortage = Math.round((reqQty - ats.available_to_sell) * 10000) / 10000;
                    const uLbl = item.baseUnit || item.unit || 'وحدة';
                    negBlockedItems.push(
                        `${item.name} (المطلوب: ${fmtNum(reqQty)} ${uLbl} | الرصيد الفعلي: ${fmtNum(ats.actual_qty)} | المحجوز للتسليم/التقسيم: ${fmtNum(ats.reserved_qty)} | المتاح للبيع فقط: ${fmtNum(ats.available_to_sell)} | العجز: ${fmtNum(shortage)})`
                    );
                }
            }
            if (negBlockedItems.length > 0) {
                const msg = `⚠️ تنبيه مخزني: الكمية المطلوبة تتجاوز الرصيد المتاح حالياً في المخزن:\n• ${negBlockedItems.join('\n• ')}`;
                if (window._salesNegStockManagerUnlocked === true || window.ALLOW_NEGATIVE_STOCK_ADMIN === true) {
                    // Approved by manager padlock (one-time or permanent)
                } else if (!isAdminUser) {
                    window.isSubmitting = false;
                    alert(`${msg}\n\n🔒 البيع بالسالب مغلق حالياً — يمكنك فتح القفل (🔒) بكلمة مرور المدير لمرة واحدة، أو تفعيل صلاحية البيع بالسالب للمخزن من البيانات الأساسية.`);
                    return;
                } else if (!ignoreWarnings && !confirm(`${msg}\n\n🔐 هل تريد المتابعة وإتمام البيع بالسالب بصلاحية المدير؟`)) {
                    window.isSubmitting = false;
                    return;
                }
            }
        }
    }

    if (!ignoreWarnings) {
        // Overpayment check ("رسالة ظريفة")
        const totalPaymentsPaid = cashAmt + transfersSum + chequesSum;
        if (totalPaymentsPaid > grandAmount + 0.01) {
            window.isSubmitting = false;
            const overpaid = totalPaymentsPaid - grandAmount;
            showOverpaymentConfirmModal({
                type: 'sales',
                grand: grandAmount,
                paid: totalPaymentsPaid,
                overpaid: overpaid,
                cur: cur,
                partnerName: cust ? cust.name : 'العميل',
                onConfirm: () => submitInvoice(true),
                onCancel: () => {
                    window.isSubmitting = false;
                    const cashInp = document.getElementById('pay-cash-amount');
                    if (cashInp) cashInp.focus();
                }
            });
            return;
        }

        // Bounced Cheque Credit Alert warning on customer
        if (cust && cust.id !== 'walk-in') {
            const bCnt = Number(cust.bouncedChequesCount || 0);
            if (bCnt > 0 || cust.creditAlert) {
                warnings.push(`🚨 تنبيه ائتماني: للعميل (${cust.name}) سجل شيكات مرتدة (${bCnt || 1}) — ${cust.creditAlertReason || 'يرجى التحقق قبل البيع الآجل'}.`);
            }
        }

        // Strict Credit Limit Block (includes Opening Balance + Current Debt) — skip on editing existing invoice
        if (!currentViewedInvoiceNo && creditAmt > 0 && cust && cust.id !== 'walk-in' && parseFloat(cust.creditLimit) > 0) {
            const liveCusts = JSON.parse(localStorage.getItem('erp_customers_v1') || '[]');
            const liveC = liveCusts.find(x => String(x.id) === String(cust.id));
            let curLedger = liveC ? (parseFloat(liveC.currentBalance ?? liveC.balance ?? liveC.openingBalance ?? 0) || 0) : (parseFloat(cust.ledger) || 0);
            if (!liveC) {
                const liveSups = JSON.parse(localStorage.getItem('erp_suppliers_v1') || '[]');
                const liveS = liveSups.find(x => String(x.id) === String(cust.id));
                if (liveS) curLedger = -(parseFloat(liveS.currentBalance ?? liveS.balance ?? liveS.openingBalance ?? 0) || 0);
            }
            const totalDebt = curLedger + (parseFloat(cust.checks) || 0);
            const remainingLimit = parseFloat(cust.creditLimit) - totalDebt;
            if (creditAmt > remainingLimit + 0.01) {
                const diff = creditAmt - remainingLimit;
                window.isSubmitting = false;
                alert(`🚫 حظر ائتماني صارم — تجاوز السقف الائتماني!\n• العميل: ${cust.name}\n• السقف الائتماني: ${fmtNum(cust.creditLimit)} ${cur}\n• الرصيد الحالي (شاملاً الافتتاحي): ${fmtNum(totalDebt)} ${cur}\n• المتاح للائتمان: ${fmtNum(Math.max(0, remainingLimit))} ${cur}\n• الآجل المطلوب يتجاوز السقف بمقدار: ${fmtNum(diff)} ${cur}`);
                return;
            }
        }

        if (warnings.length > 0) {
            window.isSubmitting = false;
            showConfirmWarningModal(warnings);
            return;
        }
    }

    setTimeout(() => { window.isSubmitting = false; }, 3000);

    // Commit the invoice number
    let committedNo;
    if (currentViewedInvoiceNo) {
        committedNo = currentViewedInvoiceNo; // keep old number in edit mode
    } else {
        const salesSig = `${custId}|${grandAmount}|${rows.map(r => `${r.itemId}:${r.quantity}:${r.price}`).join(',')}|${document.getElementById('hdr-date')?.value || ''}`;
        if (window._lastSubmittedSalesSig === salesSig && (Date.now() - (window._lastSubmittedSalesTime || 0)) < 15000) {
            showToast(`✅ تم حفظ هذه الفاتورة مسبقاً برقم (${window._lastSubmittedSalesNo || ''}) — لن يتم تكرار الحفظ`, 'info', 3500);
            window.isSubmitting = false;
            return;
        }
        committedNo = commitInvoiceNumber(currentSaleType); // increment
        window._lastSubmittedSalesSig = salesSig;
        window._lastSubmittedSalesTime = Date.now();
        window._lastSubmittedSalesNo = committedNo;
    }

    // Save invoice data
    let dueDateValue = null;
    if (creditAmt > 0) {
        dueDateValue = document.getElementById('pay-credit-due-date')?.value || '';
    }

    const paymentAccountId = document.getElementById('hdr-payment-account')?.value || ''; // Cash account ID

    const postingMode = window.getPostingMode ? window.getPostingMode() : (localStorage.getItem('erp_posting_mode') || 'manual');
    const isRealSale = (currentSaleType !== 'preliminary');
    const isAutoPosted = (isRealSale && postingMode === 'auto');
    let finalStatus = !isRealSale ? 'preliminary' : (isAutoPosted ? 'posted' : 'pending');
    let oldInv = null;
    const wasAmending = !!(currentViewedInvoiceNo && (window.isInvoiceEditingPermitted || window.isAmendingInvoice));
    if (currentViewedInvoiceNo) {
        try {
            const oldStr = localStorage.getItem('erp_inv_' + currentViewedInvoiceNo);
            if (oldStr) oldInv = JSON.parse(oldStr);
        } catch(e) {}
    }
    const initDeliveryStatus = !isRealSale ? 'preliminary' : ((oldInv && oldInv.deliveryStatus && oldInv.deliveryStatus !== 'preliminary') ? oldInv.deliveryStatus : 'pending_delivery');

    const curUser = (typeof window.getCurrentUserInfo === 'function') ? window.getCurrentUserInfo() : { id: 1, name: 'المسؤول', username: 'admin' };

    const data = {
        invoiceNo: committedNo,
        idempotencyKey: window._lastSubmittedSalesSig ? ('LAP-S-' + btoa(unescape(encodeURIComponent(window._lastSubmittedSalesSig))).substring(0, 32)) : ('LAP-S-' + committedNo),
        date: document.getElementById('hdr-date').value,
        time: new Date().toLocaleTimeString('en-GB', {hour: '2-digit', minute:'2-digit'}),
        dueDate: dueDateValue,
        customer: custId,
        costCenter: document.getElementById('hdr-cost-center').value,
        gpsLocation: {
            lat: document.getElementById('hdr-gps-lat')?.value || '',
            lng: document.getElementById('hdr-gps-lng')?.value || ''
        },
        saleType: currentSaleType,
        currency: cur,
        exchangeRate: document.getElementById('hdr-exchange-rate').value,
        systemExchangeRate: (typeof window.getExchangeRateForCurrency === 'function' ? window.getExchangeRateForCurrency('USD') : 1) || 1,
        paymentMethod: paymentMethod,
        paymentAccountId: paymentAccountId, // Safe for cash portion
        cashAmount: cashAmt,
        creditAmount: creditAmt,
        bankTransfers: bankTransfers,
        cheques: cheques,
        warehouseId: document.getElementById('hdr-warehouse').value,
        warehouse: ((typeof WAREHOUSES !== 'undefined' && Array.isArray(WAREHOUSES)) ? (WAREHOUSES.find(w => String(w.id) === String(document.getElementById('hdr-warehouse').value))?.name || document.getElementById('hdr-warehouse').value) : document.getElementById('hdr-warehouse').value),
        description: document.getElementById('hdr-description').value,
        items: rows.map(r => {
            const itObj = (typeof ITEMS !== 'undefined' && Array.isArray(ITEMS)) ? ITEMS.find(i => String(i.id) === String(r.itemId)) : null;
            const rName = r.itemName || r.name || (itObj ? itObj.name : String(r.itemId || ''));
            const rUnit = r.selectedUnit || r.unit || (itObj ? (itObj.unit || itObj.baseUnit || 'قطعة') : 'قطعة');
            const rQty = parseFloat(r.quantity ?? r.qty ?? 0) || 0;
            const rPrice = parseFloat(r.price ?? 0) || 0;
            const rGross = rQty * rPrice;
            const rWhRaw = r.warehouseId || r.warehouse || document.getElementById('hdr-warehouse').value;
            const rWhObj = (typeof WAREHOUSES !== 'undefined' && Array.isArray(WAREHOUSES)) ? WAREHOUSES.find(w => String(w.id) === String(rWhRaw) || w.name === rWhRaw) : null;
            return {
                ...r,
                name: rName,
                itemName: rName,
                unit: rUnit,
                selectedUnit: rUnit,
                unitName: rUnit,
                qty: rQty,
                quantity: rQty,
                price: rPrice,
                subtotal: rGross,
                grossTotal: rGross,
                total: rGross,
                warehouseId: rWhObj ? rWhObj.id : rWhRaw,
                warehouse: rWhObj ? rWhObj.name : rWhRaw,
                note: r.note || r.notes || document.getElementById('inv-notes').value || '',
                notes: r.note || r.notes || document.getElementById('inv-notes').value || ''
            };
        }),
        notes: document.getElementById('inv-notes').value,
        subTotal: parseNum(document.getElementById('t-subtotal')?.textContent || document.getElementById('t-invoice-total')?.textContent || 0),
        subtotal: parseNum(document.getElementById('t-subtotal')?.textContent || document.getElementById('t-invoice-total')?.textContent || 0),
        discount: parseNum(document.getElementById('t-discount')?.value || document.getElementById('t-discount')?.textContent || 0),
        vatAmount: parseNum(document.getElementById('t-vat')?.textContent || document.getElementById('t-tax')?.textContent || 0),
        grandTotal: grandAmount,
        total: grandAmount,
        netTotal: grandAmount,
        totalAmount: grandAmount,
        status: finalStatus,
        deliveryStatus: initDeliveryStatus,
        isDelivered: !!(oldInv && oldInv.isDelivered === true && initDeliveryStatus === 'delivered'),
        timestamp: new Date().toISOString(),
        customerName: cust ? cust.name : (document.getElementById('hdr-customer-search')?.value || 'عميل نقدي'),
        effectsApplied: isRealSale,
        inventoryApplied: !!(oldInv && oldInv.inventoryApplied),
        isAmended: wasAmending ? true : !!(oldInv?.isAmended),
        amendmentCount: wasAmending ? ((Number(oldInv?.amendmentCount) || 0) + 1) : (oldInv?.amendmentCount || 0),
        lastAmendedAt: wasAmending ? new Date().toISOString() : (oldInv?.lastAmendedAt || null),
        wasEdited: wasAmending ? true : !!(oldInv?.wasEdited),
        createdBy: oldInv?.createdBy || curUser.id,
        createdByName: oldInv?.createdByName || curUser.fullName || curUser.name,
        createdByUsername: oldInv?.createdByUsername || curUser.username,
        updatedBy: currentViewedInvoiceNo ? curUser.id : (oldInv?.updatedBy || null),
        updatedByName: currentViewedInvoiceNo ? (curUser.fullName || curUser.name) : (oldInv?.updatedByName || null),
        updatedAt: currentViewedInvoiceNo ? new Date().toISOString() : (oldInv?.updatedAt || null)
    };

    // If editing, revert old financial & inventory effects first so re-save never double-counts
    if (currentViewedInvoiceNo) {
        revertSalesInvoiceEffects(currentViewedInvoiceNo, !!(oldInv && oldInv.inventoryApplied));
    }

    // Immediate Accounting & Inventory Effects on Save for ALL real sales invoices (even when awaiting Posting Hub audit review)
    let safeAccountName = '';
    let bankTransferNames = [];
    
    if (currentSaleType !== 'preliminary') {
        let banks = [];
        let safes = [];
        try { banks = JSON.parse(localStorage.getItem('erp_banks_v1')) || []; } catch(e) {}
        try { safes = JSON.parse(localStorage.getItem('erp_safes_v1')) || []; } catch(e) {}
        
        // A. Cash Safe / Bank Portion
        const salesCur = String(cur || 'SDG').toUpperCase();
        const salesFx = salesCur === 'SDG' ? 1 : (parseFloat(data.exchangeRate || data.systemExchangeRate || (typeof window.getExchangeRateForCurrency === 'function' ? window.getExchangeRateForCurrency(salesCur) : 1)) || 1);
        const cashAmtLocal = cashAmt * salesFx;
        if (cashAmtLocal > 0 && paymentAccountId) {
            const sIdx = safes.findIndex(s => String(s.id) === String(paymentAccountId));
            const bIdx = banks.findIndex(b => String(b.id) === String(paymentAccountId));
            if (sIdx > -1) {
                if (safes[sIdx].openingBalance === undefined && safes[sIdx].opening_balance === undefined) safes[sIdx].openingBalance = parseFloat(safes[sIdx].balance || 0) || 0;
                let curSafeBal = parseFloat(safes[sIdx].currentBalance ?? safes[sIdx].balance ?? safes[sIdx].openingBalance ?? 0) || 0;
                safes[sIdx].currentBalance = curSafeBal + cashAmtLocal;
                safeAccountName = safes[sIdx].safeName || safes[sIdx].name || '';
                localStorage.setItem('erp_safes_v1', JSON.stringify(safes));
            } else if (bIdx > -1) {
                if (banks[bIdx].openingBalance === undefined && banks[bIdx].opening_balance === undefined) banks[bIdx].openingBalance = parseFloat(banks[bIdx].balance || 0) || 0;
                let currentBalance = parseFloat(banks[bIdx].currentBalance ?? banks[bIdx].balance ?? banks[bIdx].openingBalance ?? 0) || 0;
                banks[bIdx].currentBalance = currentBalance + cashAmtLocal;
                safeAccountName = banks[bIdx].bankName || banks[bIdx].name || '';
            }
        }
        
        // B. Bank Transfer Portions (converted to local base currency)
        bankTransfers.forEach(bt => {
            const bIdx = banks.findIndex(b => String(b.id) === String(bt.bankAccountId));
            if (bIdx > -1) {
                if (banks[bIdx].openingBalance === undefined && banks[bIdx].opening_balance === undefined) banks[bIdx].openingBalance = parseFloat(banks[bIdx].balance || 0) || 0;
                let currentBalance = parseFloat(banks[bIdx].currentBalance ?? banks[bIdx].balance ?? banks[bIdx].openingBalance ?? 0) || 0;
                banks[bIdx].currentBalance = currentBalance + ((parseFloat(bt.amount) || 0) * salesFx);
                bankTransferNames.push(banks[bIdx].bankName || banks[bIdx].name);
            }
        });
        
        localStorage.setItem('erp_banks_v1', JSON.stringify(banks));
        
        // C. Customer Credit Debt / Surplus Portion (converted to local base currency)
        if ((creditAmt > 0 || overpaidAmt > 0) && custId && custId !== 'walk-in') {
            const deltaCust = (creditAmt > 0 ? creditAmt : -overpaidAmt) * salesFx;
            const updatedBal = adjustSalesPartnerBalance(custId, deltaCust);
            if (cust && updatedBal !== null) cust.ledger = updatedBal;
        }
        try { if (window.BroadcastChannel) new BroadcastChannel('erp_global_sync').postMessage({ key: 'erp_customers_v1', ts: Date.now() }); } catch(_bc) {}
        // Stock remains in the selected warehouse under "قيد التسليم" (pending_delivery) until full or partial delivery is executed in smart-logistics.php
    }

    // ── Linked Financial Movement Voucher (100% Parity with Purchase Screen) ──
    const getTK = window.getTenantKey || ((k) => k);
    const hasAnySalPaidNow = currentSaleType !== 'preliminary' && ((cashAmt > 0) || (bankTransfers && bankTransfers.some(b => (parseFloat(b.amount) || 0) > 0)) || (cheques && cheques.some(c => (parseFloat(c.amount) || 0) > 0)));
    if (hasAnySalPaidNow) {
        try {
            const effRt = (parseFloat(data.exchangeRate || data.systemExchangeRate || 0) >= 500) ? parseFloat(data.exchangeRate || data.systemExchangeRate) : (typeof window.getExchangeRateForCurrency === 'function' ? (parseFloat(window.getExchangeRateForCurrency('USD')) || 12000) : 12000);
            data.systemExchangeRate = effRt;
            if (!data.exchangeRate || parseFloat(data.exchangeRate) < 500) data.exchangeRate = effRt;
            const totalPaidRaw = (parseFloat(cashAmt) || 0) + (bankTransfers || []).reduce((s, b) => s + (parseFloat(b.amount) || 0), 0) + (cheques || []).reduce((s, c) => s + (parseFloat(c.amount) || 0), 0);
            const isBaseSdg = (String(cur || 'SDG').toUpperCase() === 'SDG');
            const amtLocal = isBaseSdg ? totalPaidRaw : (totalPaidRaw * effRt);
            const amtForeign = isBaseSdg ? (totalPaidRaw / effRt) : totalPaidRaw;
            const existingLinked = (oldInv && oldInv.linkedFinancialVoucherNo) || (typeof window.findSalesLinkedFinRecord === 'function' ? window.findSalesLinkedFinRecord(committedNo).voucherNo : '') || '';
            const finVNo = existingLinked || (typeof window.computeNextSalesFinVoucherNo === 'function' ? window.computeNextSalesFinVoucherNo() : 'R-1');
            const allBanksRef = (JSON.parse(localStorage.getItem(getTK('erp_banks_v1')) || localStorage.getItem('erp_banks_v1') || '[]') || []);
            const allSafesRef = (JSON.parse(localStorage.getItem(getTK('erp_safes_v1')) || localStorage.getItem('erp_safes_v1') || '[]') || []);
            const primaryToId = (cashAmt > 0 && paymentAccountId) ? paymentAccountId : ((bankTransfers[0] && bankTransfers[0].bankAccountId) ? bankTransfers[0].bankAccountId : (paymentAccountId || 'safe-001'));
            const toAccObj = allSafesRef.find(s => String(s.id) === String(primaryToId)) || allBanksRef.find(b => String(b.id) === String(primaryToId));
            const toAccName = (toAccObj && (toAccObj.safeName || toAccObj.bankName || toAccObj.name)) || primaryToId;
            const normTransfers = (bankTransfers || []).filter(bt => (parseFloat(bt.amount) || 0) > 0).map(bt => {
                const bObj = allBanksRef.find(b => String(b.id) === String(bt.bankAccountId));
                const bName = bObj ? (bObj.bankName || bObj.name) : 'البنك';
                const trRef = String(bt.reference || bt.transferNo || '').trim();
                return { bankAccountId: bt.bankAccountId, bankId: bt.bankAccountId, bankName: bName, note: bName, transferNo: trRef, reference: trRef, amount: parseFloat(bt.amount) || 0, statement: 'تحصيل تحويلة فاتورة مبيعات #' + committedNo + ' (' + (cust ? cust.name : 'عميل') + ')' };
            });
            const normCheques = (cheques || []).filter(ch => (parseFloat(ch.amount) || 0) > 0).map(ch => {
                const bObj = allBanksRef.find(b => String(b.id) === String(ch.bankAccountId || ch.bankName));
                const bName = bObj ? (bObj.bankName || bObj.name) : (ch.bankName || 'البنك');
                return { bankAccountId: ch.bankAccountId || '', checkBank: bName, checkBranch: bName, checkNo: ch.chequeNo || ch.checkNo || '', chequeNo: ch.chequeNo || ch.checkNo || '', dueDate: ch.dueDate || '', checkDate: ch.dueDate || '', amount: parseFloat(ch.amount) || 0, statement: 'تحصيل شيك فاتورة مبيعات #' + committedNo };
            });
            const splitParts = [];
            if (cashAmt > 0) splitParts.push('نقدي (' + toAccName + '): ' + fmtNum(cashAmt));
            normTransfers.forEach(t => splitParts.push('تحويلة (' + t.bankName + ' #' + t.transferNo + '): ' + fmtNum(t.amount)));
            normCheques.forEach(c => splitParts.push('شيك (' + c.checkBank + ' #' + c.checkNo + '): ' + fmtNum(c.amount)));
            const fullStmt = 'تحصيل فاتورة مبيعات #' + committedNo + ' — ' + (cust ? cust.name : 'عميل نقدي') + (splitParts.length ? ' | ' + splitParts.join(' + ') : '');
            const finRecord = {
                id: finVNo, voucherNo: finVNo, receiptNo: finVNo, date: data.date, time: data.time,
                type: 'receipt', voucherType: 'receipt', currency: cur || 'SDG', rate: effRt, exchangeRate: effRt, systemExchangeRate: effRt,
                amount: isBaseSdg ? amtLocal : amtForeign, amountLocal: amtLocal, amountForeign: amtForeign,
                cashAmount: parseFloat(cashAmt) || 0,
                fromAccount: custId || 'walk-in', fromAccountName: cust ? cust.name : 'عميل نقدي',
                toAccount: primaryToId, toAccountName: toAccName, beneficiaryName: cust ? cust.name : 'عميل نقدي',
                costCenter: data.costCenter || 'الفرع الرئيسي',
                paymentMethod: (normTransfers.length > 0 && cashAmt <= 0 && normCheques.length === 0) ? 'mobile' : ((normCheques.length > 0 && cashAmt <= 0 && normTransfers.length === 0) ? 'check' : ((normTransfers.length > 0 || normCheques.length > 0) ? 'multi' : 'cash')),
                mobileTransferNo: normTransfers[0] ? normTransfers[0].transferNo : '', transferNo: normTransfers[0] ? normTransfers[0].transferNo : '',
                bankName: normTransfers[0] ? normTransfers[0].bankName : '',
                bankTransfers: normTransfers, cheques: normCheques,
                statement: fullStmt, toStatement: fullStmt, fromStatement: fullStmt,
                refInvoice: committedNo, autoFromSales: true, isPosted: finalStatus === 'posted', updatedAtMs: Date.now()
            };
            data.linkedFinancialVoucherNo = finVNo;
            const saveFinToKey = (k) => {
                try {
                    let arr = JSON.parse(localStorage.getItem(k) || '[]') || [];
                    if (!Array.isArray(arr)) arr = [];
                    arr = arr.filter(p => p && String(p.refInvoice || '') !== String(committedNo) && String(p.id || p.voucherNo || '') !== String(finVNo));
                    arr.unshift(finRecord);
                    localStorage.setItem(k, JSON.stringify(arr));
                } catch (_) {}
            };
            saveFinToKey('erp_single_receipts_v1');
            const tkSR = getTK('erp_single_receipts_v1');
            if (tkSR !== 'erp_single_receipts_v1') saveFinToKey(tkSR);
            saveFinToKey('magaies_vouchers_cache');
            if (navigator.onLine) {
                fetch('api/mirror_sync.php?action=save_voucher', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(finRecord) }).catch(() => {});
            }
        } catch (eFin) { console.warn('[Sales Linked Fin] error:', eFin); }
    } else if (currentViewedInvoiceNo || (oldInv && oldInv.linkedFinancialVoucherNo)) {
        const oldFinNo = String((oldInv && oldInv.linkedFinancialVoucherNo) || '').trim();
        data.linkedFinancialVoucherNo = ''; data.paidAmount = 0; data.cashAmount = 0; data.bankTransfers = []; data.cheques = [];
        Array.from(new Set(['erp_single_receipts_v1', getTK('erp_single_receipts_v1'), 'erp_single_payments_v1', getTK('erp_single_payments_v1'), 'magaies_vouchers_cache', 'magaiees_vouchers_history'])).forEach(k => {
            try {
                let arr = JSON.parse(localStorage.getItem(k) || '[]') || [];
                if (Array.isArray(arr)) localStorage.setItem(k, JSON.stringify(arr.filter(p => !(p && (String(p.refInvoice || '').trim() === String(committedNo) || (oldFinNo && String(p.voucherNo || p.id || '').trim() === oldFinNo))))));
            } catch (_) {}
        });
        Array.from(new Set(['erp_checks_v1', getTK('erp_checks_v1')])).forEach(ck => {
            try {
                let cArr = JSON.parse(localStorage.getItem(ck) || '[]') || [];
                if (Array.isArray(cArr)) localStorage.setItem(ck, JSON.stringify(cArr.filter(c => !(c && String(c.refInvoice || '') === String(committedNo)))));
            } catch (_) {}
        });
        if (navigator.onLine && oldFinNo) {
            fetch('api/mirror_sync.php?action=save_voucher', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: oldFinNo, voucherNo: oldFinNo, type: 'receipt', refInvoice: committedNo, isEdit: true, deleted: 1, isDeleted: true }) }).catch(() => {});
        }
    }

    data.isPosted = (finalStatus === 'posted');
    data.updatedAtMs = Date.now();
    data.isEdit = !!currentViewedInvoiceNo;
    localStorage.setItem('erp_inv_' + committedNo, JSON.stringify(data));

    // Append or Update global sales invoices array (both tenant-prefixed & base keys for instant GL/Balances sync)
    const tkSalesKey = getTK('erp_sales_invoices_v1');
    Array.from(new Set([tkSalesKey, 'erp_sales_invoices_v1', 'magaies_local_sales_invoices_v1'])).forEach(storageKey => {
        try {
            let listArr = JSON.parse(localStorage.getItem(storageKey)) || [];
            if (!Array.isArray(listArr)) listArr = [];
            const targetNo = currentViewedInvoiceNo || committedNo;
            const idx = listArr.findIndex(inv => inv && (String(inv.invoiceNo) === String(targetNo) || String(inv.id) === String(targetNo)));
            if (idx !== -1) listArr[idx] = data;
            else listArr.push(data);
            localStorage.setItem(storageKey, JSON.stringify(listArr));
        } catch (e) {}
    });
    if (typeof window.refreshSalesFinSeqBadge === 'function') window.refreshSalesFinSeqBadge();

    if (window.logSystemAction) {
        const actionType = currentViewedInvoiceNo ? 'تعديل فاتورة مبيعات' : (currentSaleType === 'preliminary' ? 'فاتورة مبيعات مبدئية' : 'إصدار فاتورة مبيعات');
        const actionDetails = `${actionType} رقم ${committedNo} بقيمة ${grandTotal} ${cur} للعميل ${cust ? cust.name : 'نقدي'}`;
        window.logSystemAction(actionType, 'المبيعات', committedNo, actionDetails);
    }

    window.isInvoiceEditingPermitted = false;
    window.isAmendingInvoice = false;

    if (typeof window.rebuildGLFromAllTables === 'function') {
        try {
            window.rebuildGLFromAllTables(false);
        } catch(eGL) {
            console.warn("rebuildGLFromAllTables warning:", eGL);
        }
    }
    if (typeof window.pushToCloud === 'function') {
        try {
            window.pushToCloud(true).catch(e => console.warn("Cloud sync failed:", e));
        } catch(eCloud) {
            console.warn("Cloud push warning:", eCloud);
        }
    }
    // 🪞 REAL-TIME MIRROR SYNC + UNIVERSAL OFFLINE QUEUE: Commit sales invoice to MariaDB or Offline Queue
    try {
        const queueType = (currentSaleType === 'split' || data.isSplit || data.saleType === 'split') ? 'sales_split' : 'sales';
        if (!navigator.onLine) {
            if (window.MagaiesOffline && typeof window.MagaiesOffline.enqueue === 'function') {
                window.MagaiesOffline.enqueue(queueType, data, data.invoiceNo);
            }
        } else {
            const _tokS = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || '';
            const _hdrS = { 'Content-Type': 'application/json' };
            if (_tokS) { _hdrS['Authorization'] = 'Bearer ' + _tokS; _hdrS['X-Auth-Token'] = _tokS; }
            fetch('api/mirror_sync.php?action=' + (queueType === 'sales_split' ? 'save_sales_split' : 'save_sales_invoice'), {
                method: 'POST',
                headers: _hdrS,
                body: JSON.stringify(data)
            }).then(r => r.json()).then(res => {
                if (res && res.success && res.nextInvoiceNo) {
                    window._mirrorNextSalesNo = res.nextInvoiceNo;
                } else if (res && (res.governance_blocked || res.kind === 'fiscal_period_closed')) {
                    showGovernanceBlockedModal(data.invoiceNo, res.error, res.linked_docs || [], 'edit');
                } else if (!res || !res.success) {
                    if (window.MagaiesOffline && typeof window.MagaiesOffline.enqueue === 'function') {
                        window.MagaiesOffline.enqueue(queueType, data, data.invoiceNo);
                    }
                }
            }).catch(e => {
                console.warn("Mirror sync sales failed, enqueuing offline:", e);
                if (window.MagaiesOffline && typeof window.MagaiesOffline.enqueue === 'function') {
                    window.MagaiesOffline.enqueue(queueType, data, data.invoiceNo);
                }
            });
        }
    } catch(eMirror) {}

    // Notice: Inventory is NO LONGER DEDUCTED HERE for new invoices!
    // It will be deducted only upon Delivery.

    // Show professional success toasts
    if (postingMode === 'manual' && currentSaleType !== 'preliminary') {
        showToast('✅ تم حفظ الفاتورة وتحديث الحسابات وإدراج البضاعة في قائمة «قيد التسليم» بالمخزن', 'success', 5000);
    } else {
        if (safeAccountName && cashAmt > 0) {
            showToast(`تمت إضافة ${fmtNum(cashAmt)} ${cur} إلى رصيد: ${safeAccountName}`, 'success', 4000);
        }
        if (bankTransferNames.length > 0) {
            showToast(`تم إيداع التحويلات البنكية بقيمة ${fmtNum(transfersSum)} ${cur} بنجاح`, 'success', 4000);
        }
        if (creditAmt > 0 && custId !== 'walk-in') {
            showToast(`تم ترحيل مبلغ ${fmtNum(creditAmt)} ${cur} إلى حساب العميل كمديونية آجل`, 'warning', 4000);
        } else if (overpaidAmt > 0 && custId !== 'walk-in') {
            showToast(`🌟 تم ترحيل فائض السداد بقيمة ${fmtNum(overpaidAmt)} ${cur} كرصيد دائن لحساب العميل`, 'success', 5000);
        }
    }

    // Show warnings if ignoreWarnings is true
    let finalWarnings = [];
    if (ignoreWarnings) {
        for (const row of rows) {
            const item = ITEMS.find(i => String(i.id) === String(row.itemId));
            if (!item) continue;
            const calcs = getRowCalcs(row);
            if (calcs.availQty !== '—' && calcs.availQty !== undefined && calcs.baseQty > calcs.availQty) {
                const diff = calcs.baseQty - calcs.availQty;
                finalWarnings.push(`الصنف "<strong>${item.name}</strong>" تجاوز المخزون بمقدار <strong>${fmtNum(diff)} ${item.baseUnit || 'وحدة أساسية'}</strong>`);
            }
        }
    }

    currentViewedInvoiceNo = committedNo;
    window.currentViewedInvoiceNo = committedNo;
    document.getElementById('hdr-inv-no').value = committedNo;
    document.getElementById('inv-number').textContent = committedNo;
    window._lastSubmittedSalesInvoice = data;
    window._lastSubmittedSalesInvoiceNo = committedNo;
    if (typeof window.relockNegSalesOneTimeIfNeeded === 'function') window.relockNegSalesOneTimeIfNeeded();

    // ═══ Trigger Auto-Send if enabled ═══
    if (typeof window.triggerSalesAutoSendOnSave === 'function') {
        try {
            window.triggerSalesAutoSendOnSave(committedNo, data);
        } catch(eAuto) {
            console.warn("Auto-send non-fatal error:", eAuto);
        }
    }

    // Automatically return to and stay on the saved invoice in locked posted state
    try {
        loadInvoiceFromStorage(committedNo, { isLocked: true, isPosted: true });
    } catch(eLoad) {
        console.warn("loadInvoiceFromStorage non-fatal error:", eLoad);
    }

    try {
        if (typeof updateActionButtonsVisibility === 'function') updateActionButtonsVisibility();
    } catch(eAct) {}

    if (wasAmending) {
        showToast('✅ تم حفظ التعديل بنجاح وتسجيل الفاتورة كـ «نسخة معدّلة»', 'success', 5000);
    }

    showSuccessModal(committedNo, grandTotal, cur, finalWarnings);
    } catch(err) {
        console.error("Error in submitInvoice:", err);
        showToast("❌ حدث خطأ غير متوقع أثناء الحفظ: " + (err.message || err), "error");
    } finally {
        window.isSubmitting = false;
    }
}

// ════════════════════════════════════════
//  OVERPAYMENT CONFIRMATION MODAL ("رسالة ظريفة")
// ════════════════════════════════════════
function showOverpaymentConfirmModal(options) {
    const {
        type = 'sales',
        grand = 0,
        paid = 0,
        overpaid = 0,
        cur = 'SDG',
        partnerName = '',
        onConfirm,
        onCancel
    } = options;

    const existing = document.getElementById('overpayment-confirm-overlay');
    if (existing) existing.remove();

    const isSales = (type === 'sales');
    const partnerLabel = isSales ? 'العميل' : 'المورد';
    const effectText = isSales 
        ? `سيتم حفظ الفاتورة واستلام كامل المبلغ المسدد (${fmtNum(paid)} ${cur}) في الخزينة/البنك، وترحيل الفائض (+${fmtNum(overpaid)} ${cur}) كرصيد دائن في كشف حساب [${partnerName || 'العميل'}].`
        : `سيتم حفظ الفاتورة وإثبات كامل المبلغ المسدد (${fmtNum(paid)} ${cur})، وترحيل الفائض (+${fmtNum(overpaid)} ${cur}) كرصيد لصالحنا في كشف حساب [${partnerName || 'المورد'}].`;

    const overlay = document.createElement('div');
    overlay.id = 'overpayment-confirm-overlay';
    overlay.className = 'modal-overlay';
    overlay.style.cssText = 'position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.78); backdrop-filter: blur(6px); z-index: 999999; display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.25s ease; padding: 15px;';
    
    overlay.innerHTML = `
        <div class="modal-card" style="max-width: 520px; width: 100%; background: #1c0b0e; border: 2.5px solid #ef4444; border-radius: 16px; box-shadow: 0 25px 55px -10px rgba(220, 38, 38, 0.55), 0 0 0 1px rgba(248, 113, 113, 0.35); overflow: hidden; font-family: 'Tajawal', sans-serif; direction: rtl; text-align: right; transform: translateY(-20px); transition: transform 0.25s ease;">
            <div style="background: linear-gradient(135deg, rgba(220, 38, 38, 0.42), rgba(127, 29, 29, 0.85)); padding: 16px 20px; border-bottom: 2px solid rgba(239, 68, 68, 0.55); display: flex; align-items: center; justify-content: space-between;">
                <h3 style="margin: 0; color: #fecaca; font-size: 1.18rem; font-weight: 900; display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 1.4rem;">⚠️</span> تحذير: السداد أعلى من قيمة الفاتورة
                </h3>
                <button type="button" id="overpay-btn-close" style="background: transparent; border: none; color: #fca5a5; font-size: 1.3rem; cursor: pointer; padding: 4px 8px; line-height: 1; font-weight: 900;">✕</button>
            </div>
            <div style="padding: 20px; color: #fef2f2; font-size: 0.95rem; line-height: 1.6;">
                <p style="margin: 0 0 14px 0; color: #fecaca; font-size: 0.98rem; font-weight: 700;">
                    المبلغ المسدد أكبر من إجمالي الفاتورة بمقدار <strong style="color: #ff4d4d; font-size: 1.25rem; font-weight: 900;">+${fmtNum(overpaid)} ${cur}</strong>.
                </p>
                
                <div style="background: rgba(69, 10, 10, 0.72); border: 1.5px solid rgba(239, 68, 68, 0.4); border-radius: 12px; padding: 12px; margin-bottom: 14px; display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; text-align: center;">
                    <div style="padding: 8px 4px; background: rgba(255,255,255,0.04); border-radius: 8px; border: 1px solid rgba(252,165,165,0.2);">
                        <div style="font-size: 0.74rem; color: #fca5a5; margin-bottom: 4px;">إجمالي الفاتورة</div>
                        <div style="font-size: 1rem; font-weight: 900; color: #ffffff;">${fmtNum(grand)} <small style="font-size:0.68rem; color:#fca5a5;">${cur}</small></div>
                    </div>
                    <div style="padding: 8px 4px; background: rgba(239, 68, 68, 0.14); border-radius: 8px; border: 1px solid rgba(248, 113, 113, 0.35);">
                        <div style="font-size: 0.74rem; color: #fecaca; margin-bottom: 4px;">إجمالي المسدد</div>
                        <div style="font-size: 1rem; font-weight: 900; color: #fca5a5;">${fmtNum(paid)} <small style="font-size:0.68rem; color:#fecaca;">${cur}</small></div>
                    </div>
                    <div style="padding: 8px 4px; background: rgba(220, 38, 38, 0.28); border-radius: 8px; border: 1.5px solid #ff3b3b;">
                        <div style="font-size: 0.74rem; color: #fee2e2; margin-bottom: 4px; font-weight: 800;">فائض السداد</div>
                        <div style="font-size: 1.08rem; font-weight: 900; color: #ff4d4d;">+${fmtNum(overpaid)} <small style="font-size:0.68rem; color:#fecaca;">${cur}</small></div>
                    </div>
                </div>

                <div style="background: rgba(220, 38, 38, 0.16); border-right: 4px solid #ef4444; border-radius: 8px; padding: 12px 14px; color: #fee2e2; font-size: 0.88rem; line-height: 1.55;">
                    <span style="font-size: 1rem; margin-left: 4px;">🚨</span> <strong>الأثر في كشف الحساب:</strong> ${effectText}
                </div>
            </div>
            <div style="padding: 14px 20px; background: rgba(69, 10, 10, 0.65); border-top: 1.5px solid rgba(239, 68, 68, 0.35); display: flex; justify-content: flex-end; gap: 10px; flex-wrap: wrap;">
                <button type="button" id="overpay-btn-cancel" style="padding: 9px 18px; border-radius: 8px; font-size: 0.9rem; font-weight: 800; cursor: pointer; background: rgba(255,255,255,0.08); color: #fecaca; border: 1.5px solid rgba(252,165,165,0.35); font-family: 'Tajawal', sans-serif;">✕ مراجعة وتعديل المبلغ</button>
                <button type="button" id="overpay-btn-confirm" style="padding: 9px 26px; border-radius: 8px; font-size: 0.96rem; font-weight: 900; cursor: pointer; background: linear-gradient(135deg, #ff1a1a, #dc2626); color: #ffffff; border: 2px solid #fca5a5; box-shadow: 0 0 22px rgba(255, 26, 26, 0.72), 0 4px 14px rgba(185, 28, 28, 0.6); font-family: 'Tajawal', sans-serif;">⚠️ حفظ الفاتورة</button>
            </div>
        </div>
    `;

    document.body.appendChild(overlay);

    const closeFn = () => {
        overlay.style.opacity = '0';
        const card = overlay.querySelector('.modal-card');
        if (card) card.style.transform = 'translateY(-20px)';
        setTimeout(() => overlay.remove(), 250);
        if (typeof onCancel === 'function') onCancel();
    };

    overlay.querySelector('#overpay-btn-close').onclick = closeFn;
    overlay.querySelector('#overpay-btn-cancel').onclick = closeFn;

    overlay.querySelector('#overpay-btn-confirm').onclick = () => {
        overlay.style.opacity = '0';
        setTimeout(() => overlay.remove(), 250);
        if (typeof onConfirm === 'function') onConfirm();
    };

    requestAnimationFrame(() => {
        overlay.style.opacity = '1';
        const card = overlay.querySelector('.modal-card');
        if (card) card.style.transform = 'translateY(0)';
    });
}

// ════════════════════════════════════════
//  CONFIRM WARNING MODAL
// ════════════════════════════════════════
function showConfirmWarningModal(warnings) {
    const existing = document.getElementById('confirm-warning-overlay');
    if (existing) existing.remove();

    const overlay = document.createElement('div');
    overlay.id = 'confirm-warning-overlay';
    overlay.className = 'modal-overlay';
    overlay.innerHTML = `
        <div class="modal-card" style="max-width: 500px; border-color: rgba(245,158,11,0.4);">
            <div class="modal-header" style="border-bottom-color: rgba(245,158,11,0.2);">
                <h3 style="color: #fbbf24; display:flex; align-items:center; gap:8px;">
                    <span>⚠️</span> تنبيه بتجاوز الحدود
                </h3>
                <button class="modal-close" onclick="closeConfirmWarningModal()">✕</button>
            </div>
            <div class="modal-body" style="color: #f1f5f9; font-size: 0.9rem; line-height: 1.6;">
                <p style="margin-bottom: 12px; color: #cbd5e1;">لقد تجاوزت هذه الفاتورة بعض الحدود المسموحة. يرجى مراجعة التنبيهات التالية قبل التأكيد:</p>
                <ul style="background: rgba(245,158,11,0.08); border: 1px solid rgba(245,158,11,0.2); border-radius: 8px; padding: 12px 24px;">
                    ${warnings.map(w => `<li style="margin-bottom: 8px;">${w}</li>`).join('')}
                </ul>
            </div>
            <div class="modal-footer" style="display:flex; justify-content:flex-end; gap:10px; border-top-color: rgba(245,158,11,0.2);">
                <button class="btn btn-ghost" onclick="closeConfirmWarningModal()">إلغاء المراجعة</button>
                <button class="btn btn-primary" style="background: linear-gradient(135deg, rgba(245,158,11,0.2), rgba(217,119,6,0.12)); border-color: rgba(245,158,11,0.4); color: #fbbf24;" onclick="executeConfirmWarning()">استمرار وتأكيد الفاتورة</button>
            </div>
        </div>
    `;
    document.body.appendChild(overlay);
    requestAnimationFrame(() => overlay.classList.add('visible'));
}

function closeConfirmWarningModal() {
    const overlay = document.getElementById('confirm-warning-overlay');
    if (overlay) {
        overlay.classList.remove('visible');
        setTimeout(() => overlay.remove(), 400);
    }
}

function executeConfirmWarning() {
    closeConfirmWarningModal();
    submitInvoice(true);
}

// ════════════════════════════════════════
//  DELETE TRANSACTION MODAL
// ════════════════════════════════════════
function _collectLocalSalesDeleteBlocks(invNo, oldInv) {
    const blocks = [];
    if (!invNo || invNo === '---') return blocks;
    try {
        const gdnList = JSON.parse(localStorage.getItem('erp_delivery_notes_v1') || '[]');
        const linkedGdns = Array.isArray(gdnList) ? gdnList.filter(g => g && !g.deleted && g.status !== 'voided' && (
            String(g.invoiceNo) === String(invNo) || String(g.relatedInvoice) === String(invNo) || String(g.sourceDocNo) === String(invNo) || String(g.originalInvoiceId) === String(invNo)
        )) : [];
        linkedGdns.forEach(g => blocks.push({ type: 'إذن تسليم مخزني (GDN)', no: g.deliveryNo || g.id || 'DLV', date: g.date || g.deliveryDate || '', detail: 'سيتم إلغاء إذن التسليم وإرجاع الكميات فعلياً لأرصدة المخازن تلقائياً.', action_type: 'warehouse_sales' }));
    } catch (_) {}
    if (oldInv && ((parseFloat(oldInv.paidAmount || oldInv.downPayment || 0) > 0.001) || (parseFloat(oldInv.cashAmount || 0) > 0.001) || (Array.isArray(oldInv.bankTransfers) && oldInv.bankTransfers.some(b => parseFloat(b?.amount || 0) > 0.001)) || (Array.isArray(oldInv.cheques) && oldInv.cheques.some(c => parseFloat(c?.amount || 0) > 0.001)))) {
        blocks.push({ type: 'سداد/دفعيات على الفاتورة', no: oldInv.linkedFinancialVoucherNo || invNo, date: oldInv.date || '', detail: 'سيتم إرجاع كافة المبالغ لمكانها وحذف سندات القبض المرتبطة تلقائياً.', action_type: 'self_payment' });
    }
    try {
        const rLog = JSON.parse(localStorage.getItem('erp_single_receipts_v1') || '[]');
        const extR = Array.isArray(rLog) ? rLog.filter(r => r && !r.deleted && [r.refInvoice, r.againstInvoice, r.linkedInvoice].some(v => String(v || '') === String(invNo)) && !r.autoGenerated && !r.autoFromSales) : [];
        extR.forEach(r => blocks.push({ type: 'سند قبض مستقل', no: r.voucherNo || r.receiptNo || r.id || 'R', date: r.date || '', detail: 'سند قبض مالي مرتبط بالفاتورة — سيتم عكسه وحذفه تلقائياً.', action_type: 'external_voucher' }));
    } catch (_) {}
    try {
        const chLog = JSON.parse(localStorage.getItem('erp_checks_v1') || '[]');
        const procCh = Array.isArray(chLog) ? chLog.find(c => c && !c.deleted && [c.refInvoice, c.sourceRef, c.invoiceNo].some(v => String(v || '') === String(invNo)) && c.status && !['issued', 'pending', 'in_portfolio', 'في الخزينة', 'في الخزنة', 'تحت التحصيل', 'برسم التحصيل'].includes(String(c.status))) : null;
        if (procCh) blocks.push({ type: 'شيك محصّل/معالج', no: procCh.checkNumber || procCh.checkNo || procCh.id || 'CHK', date: procCh.dueDate || procCh.date || '', detail: `حالة الشيك الحالية: (${procCh.status}) — يلزم عكسه من دورة الشيكات أولاً.`, action_type: 'hard_block' });
    } catch (_) {}
    try {
        const srLog = JSON.parse(localStorage.getItem('erp_sales_returns_v1') || '[]');
        if (Array.isArray(srLog)) srLog.forEach(sr => { if (sr && !sr.deleted && !sr.reversed && [sr.originalInvoiceId, sr.originalInvoiceNo, sr.invoiceNo, sr.refInvoice].some(v => String(v || '') === String(invNo))) blocks.push({ type: 'مرتجع مبيعات', no: sr.returnNo || sr.id || 'SR', date: sr.date || '', detail: 'مرتجع فعّال — احذف المرتجع أولاً.', action_type: 'hard_block' }); });
    } catch (_) {}
    return blocks;
}

async function confirmDeleteTransaction() {
    const existing = document.getElementById('delete-confirm-overlay');
    if (existing) existing.remove();
    const curNo = String(currentViewedInvoiceNo || window.currentViewedInvoiceNo || document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || '').trim().replace(/^#/, '');
    if (curNo && curNo !== '---') {
        let oldInv = null;
        try { oldInv = JSON.parse(localStorage.getItem('erp_inv_' + curNo) || 'null'); } catch(_) {}
        if (!oldInv && typeof getSortedSalesInvoices === 'function') {
            oldInv = (getSortedSalesInvoices() || []).find(inv => inv && (String(inv.invoiceNo) === curNo || String(inv.id) === curNo));
        }
        const preBlocks = _collectLocalSalesDeleteBlocks(curNo, oldInv);
        try {
            const ctrl = new AbortController(); const tm = setTimeout(() => ctrl.abort(), 2500);
            const tok = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || '';
            const hdrs = { 'Content-Type': 'application/json' };
            if (tok) { hdrs['Authorization'] = 'Bearer ' + tok; hdrs['X-Auth-Token'] = tok; }
            const r = await fetch('api/mirror_sync.php?action=preflight_delete_invoice', { method: 'POST', headers: hdrs, body: JSON.stringify({ table: 'sales_invoices', invoiceNo: curNo }), signal: ctrl.signal });
            clearTimeout(tm);
            const j = await r.json().catch(() => ({}));
            if (j && j.kind === 'fiscal_period_closed') {
                if (typeof window.showManagerAuditModal === 'function') await window.showManagerAuditModal({ mode: 'alert', icon: '🔐', title: 'فترة مالية مغلقة', message: j.reason || 'لا يمكن حذف فاتورة ضمن فترة مالية مغلقة.' });
                else showToast('🔐 ' + (j.reason || 'فترة مالية مغلقة'), 'error', 5000);
                return;
            }
            if (Array.isArray(j?.linked_docs)) {
                const seen = new Set(preBlocks.map(b => `${b.action_type || b.type}|${b.no || ''}`));
                j.linked_docs.forEach(d => { const k = `${d.action_type || d.type}|${d.no || ''}`; if (!seen.has(k)) { seen.add(k); preBlocks.push(d); } });
            }
        } catch (_) {}
        if (preBlocks.length) {
            showGovernanceBlockedModal(curNo, `فاتورة المبيعات (${curNo}) مرتبطة بعمليات مالية أو مخزنية.`, preBlocks);
            return;
        }
    }

    const overlay = document.createElement('div');
    overlay.id = 'delete-confirm-overlay';
    overlay.className = 'modal-overlay';
    overlay.innerHTML = `
        <div class="modal-card" style="max-width: 440px; background: #1c0b0e; border: 2.5px solid #ff1a1a; border-radius: 16px; box-shadow: 0 25px 55px rgba(220,38,38,0.6), 0 0 0 1px rgba(252,165,165,0.4);">
            <div class="modal-header" style="background: linear-gradient(135deg, rgba(220,38,38,0.45), rgba(127,29,29,0.88)); border-bottom: 2px solid #ef4444;">
                <h3 style="color: #fecaca; font-weight: 900; display:flex; align-items:center; gap:8px;">
                    <span>🚨</span> تحذير حرج: تأكيد الحذف النهائي
                </h3>
                <button class="modal-close" style="color:#fca5a5;" onclick="closeDeleteConfirmModal()">✕</button>
            </div>
            <div class="modal-body" style="color: #fef2f2; font-size: 0.98rem; line-height: 1.65; text-align: center; padding: 20px;">
                <p style="font-weight: 800; color: #fecaca;">هل أنت متأكد من حذف هذه الفاتورة ومسح جميع بياناتها؟</p>
                <p style="color: #fca5a5; font-size: 0.86rem; margin-top: 8px; font-weight: 700;">⚠️ لا يمكن التراجع عن الحذف بعد التنفيذ.</p>
            </div>
            <div class="modal-footer" style="display:flex; justify-content:center; gap:14px; background: rgba(69,10,10,0.65); border-top: 1.5px solid rgba(239,68,68,0.4); padding: 14px;">
                <button class="btn btn-ghost" style="border: 1.5px solid rgba(252,165,165,0.35); color: #fecaca; font-weight: 800;" onclick="closeDeleteConfirmModal()">✕ تراجع</button>
                <button class="btn btn-primary" style="background: linear-gradient(135deg, #ff1a1a, #dc2626); border: 2px solid #fca5a5; color: #ffffff; font-weight: 900; box-shadow: 0 0 22px rgba(255,26,26,0.72);" onclick="executeDeleteTransaction()">🚨 حذف الفاتورة</button>
            </div>
        </div>
    `;
    document.body.appendChild(overlay);
    requestAnimationFrame(() => overlay.classList.add('visible'));
}

function closeDeleteConfirmModal() {
    const overlay = document.getElementById('delete-confirm-overlay');
    if (overlay) {
        overlay.classList.remove('visible');
        setTimeout(() => overlay.remove(), 400);
    }
}

window.removeSalesPaymentRow = function(rowId, kind) {
    const el = document.getElementById(rowId);
    const listId = kind === 'cheque' ? 'cheques-list' : 'bank-transfers-list';
    const toggleId = kind === 'cheque' ? 'toggle-cheque' : 'toggle-bank';
    const list = document.getElementById(listId);
    if (el) el.remove();
    if (list && list.querySelectorAll('.payment-row-item').length === 0) {
        list.innerHTML = '';
        document.getElementById(toggleId)?.classList.remove('active');
        updatePaymentSectionsVisibility();
    }
    onPaymentAmountInput();
};
window.clearAllInvoicePayments = async function(andPromptDelete = false) {
    const invNo = (document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || currentViewedInvoiceNo || '').trim();
    const getTK = window.getTenantKey || ((k) => k);
    let savedInv = null;
    if (invNo && invNo !== '---') {
        try { savedInv = JSON.parse(localStorage.getItem('erp_inv_' + invNo) || 'null'); } catch(_) {}
        if (!savedInv) { try { savedInv = (getSortedSalesInvoices() || []).find(x => x && (String(x.invoiceNo) === invNo || String(x.id) === invNo)) || null; } catch(_) {} }
    }
    const cashInp = document.getElementById('pay-cash-amount');
    if (cashInp) cashInp.value = '0';
    ['pay-cash-ref', 'pay-cash-note'].forEach(id => { const x = document.getElementById(id); if (x) x.value = ''; });
    ['bank-transfers-list', 'cheques-list'].forEach(id => { const x = document.getElementById(id); if (x) x.innerHTML = ''; });
    ['toggle-cash', 'toggle-bank', 'toggle-cheque'].forEach(id => document.getElementById(id)?.classList.remove('active'));
    document.getElementById('toggle-credit')?.classList.add('active');
    updatePaymentSectionsVisibility();
    onPaymentAmountInput();
    if (!savedInv) {
        if (typeof showToast === 'function') showToast('🗑️ تم تصفير الدفعيات.', 'info', 3000);
        return true;
    }
    const tokU = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || '';
    const hdrsU = { 'Content-Type': 'application/json' };
    if (tokU) { hdrsU['Authorization'] = 'Bearer ' + tokU; hdrsU['X-Auth-Token'] = tokU; }
    try {
        const resp = await fetch('api/mirror_sync.php?action=unlink_invoice_payments', {
            method: 'POST', headers: hdrsU,
            body: JSON.stringify({ table: 'sales_invoices', invoiceNo: invNo })
        });
        const j = await resp.json().catch(() => ({}));
        if (!resp.ok || j.success === false) {
            showToast('🚫 ' + (j.error || 'تعذر فك ارتباط الدفعيات من الخادم.'), 'error', 6500);
            return false;
        }
        const delVSet = new Set([...(j.deletedVouchers || []), String(savedInv.linkedFinancialVoucherNo || '')].filter(Boolean));
        Array.from(new Set(['erp_single_receipts_v1', getTK('erp_single_receipts_v1'), 'erp_single_payments_v1', getTK('erp_single_payments_v1'), 'erp_receipts_v1', getTK('erp_receipts_v1'), 'erp_payments_v1', getTK('erp_payments_v1'), 'magaies_vouchers_cache', 'magaiees_vouchers_history'])).forEach(k => {
            try {
                let arr = JSON.parse(localStorage.getItem(k) || '[]');
                if (Array.isArray(arr)) localStorage.setItem(k, JSON.stringify(arr.filter(p => !(p && (String(p.refInvoice || p.againstInvoice || p.linkedInvoice || '').trim() === invNo || delVSet.has(String(p.voucherNo || p.id || '').trim()))))));
            } catch (_) {}
        });
        Array.from(new Set(['erp_checks_v1', getTK('erp_checks_v1')])).forEach(ck => {
            try {
                let cArr = JSON.parse(localStorage.getItem(ck) || '[]');
                if (Array.isArray(cArr)) localStorage.setItem(ck, JSON.stringify(cArr.filter(c => !(c && [c.refInvoice, c.sourceRef, c.invoiceNo].some(v => String(v || '').trim() === invNo)))));
            } catch (_) {}
        });
        const gt = parseFloat(savedInv.grandTotal ?? savedInv.total ?? 0) || 0;
        const cleanInv = Object.assign({}, savedInv, j.record || {}, {
            paidAmount: 0, downPayment: 0, cashAmount: 0, paid: 0, totalPaid: 0, paidCash: 0, paidBank: 0, paidCheque: 0,
            bankAmount: 0, chequeAmount: 0, paymentAmount: 0, overpaidAmount: 0,
            bankTransfers: [], cheques: [], transfers: [], linkedFinancialVoucherNo: '',
            paymentMethod: 'credit', creditAmount: gt, remaining: gt, remainingAmount: gt, remainingBalance: gt,
            updatedAtMs: Date.now()
        });
        localStorage.setItem('erp_inv_' + invNo, JSON.stringify(cleanInv));
        Array.from(new Set(['erp_sales_invoices_v1', getTK('erp_sales_invoices_v1'), 'magaies_local_sales_invoices_v1', getTK('magaies_local_sales_invoices_v1')])).forEach(sk => {
            try {
                let arr = JSON.parse(localStorage.getItem(sk) || '[]');
                if (Array.isArray(arr)) {
                    const ix = arr.findIndex(x => x && (String(x.invoiceNo) === invNo || String(x.id) === invNo));
                    if (ix !== -1) {
                        arr[ix] = cleanInv;
                        const s = JSON.stringify(arr);
                        localStorage.setItem(sk, s);
                        if (window.DB_STORE && window.DB_STORE[sk] !== undefined) window.DB_STORE[sk] = s;
                    }
                }
            } catch (_) {}
        });
        if (Array.isArray(window._PRELOADED_SALES)) {
            const pi = window._PRELOADED_SALES.findIndex(x => x && (String(x.invoiceNo) === invNo || String(x.id) === invNo));
            if (pi !== -1) window._PRELOADED_SALES[pi] = cleanInv;
        }
        window._cachedSalesInvoicesRaw = null; window._cachedSalesSorted = null;
        if (typeof window.rebuildGLFromAllTables === 'function') { try { window.rebuildGLFromAllTables(false); } catch (_) {} }
        if (typeof window.pushToCloud === 'function') { try { window.pushToCloud(true).catch(() => {}); } catch (_) {} }
        try { loadInvoiceFromStorage(invNo, { isLocked: true, isPosted: true }); } catch (_) {}
        document.getElementById('gov-blocked-overlay')?.remove();
        if (andPromptDelete) {
            showToast('✅ تم حذف الدفعيات وحفظ الفاتورة — جاري حذف الفاتورة الآن...', 'success', 3500);
            await executeDeleteTransaction();
        } else {
            showToast('✅ تم حذف كافة الدفعيات وحفظ الفاتورة بضغطة واحدة — يمكنك الآن حذف الفاتورة مباشرة!', 'success', 5500);
        }
        return true;
    } catch (_eu) {
        showToast('🚨 تعذر الاتصال بالسيرفر لحفظ مسح الدفعيات.', 'error', 5500);
        return false;
    }
};
window.oneClickUnlinkSalesWarehouse = async function(andDeleteNow = false) {
    const invNo = (document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || currentViewedInvoiceNo || '').trim();
    if (!invNo || invNo === '---') return;
    const getTK = window.getTenantKey || ((k) => k);
    const tokW = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || '';
    const hdrsW = { 'Content-Type': 'application/json' };
    if (tokW) { hdrsW['Authorization'] = 'Bearer ' + tokW; hdrsW['X-Auth-Token'] = tokW; }
    try {
        const resp = await fetch('api/mirror_sync.php?action=unlink_invoice_warehouse', {
            method: 'POST', headers: hdrsW,
            body: JSON.stringify({ table: 'sales_invoices', invoiceNo: invNo })
        });
        const j = await resp.json().catch(() => ({}));
        if (!resp.ok || j.success === false) {
            showToast('🚫 ' + (j.error || 'تعذر إرجاع تسليم المخزن.'), 'error', 6000);
            return;
        }
        try {
            let gdns = JSON.parse(localStorage.getItem('erp_delivery_notes_v1') || '[]');
            if (Array.isArray(gdns)) localStorage.setItem('erp_delivery_notes_v1', JSON.stringify(gdns.filter(g => !(g && [g.invoiceNo, g.relatedInvoice, g.sourceDocNo, g.originalInvoiceId].some(v => String(v || '').trim() === invNo)))));
        } catch (_) {}
        (j.reversedItems || []).forEach(rv => {
            try {
                let items = JSON.parse(localStorage.getItem('erp_items_v1') || '[]');
                const mi = items.findIndex(x => x && (String(x.id) === String(rv.itemId) || String(x.name || '').trim() === String(rv.name || '').trim()));
                if (mi !== -1) {
                    const wh = rv.warehouseId || 'wh-001';
                    if (!items[mi].stock || typeof items[mi].stock !== 'object') items[mi].stock = {};
                    items[mi].stock[wh] = Math.max(0, (parseFloat(items[mi].stock[wh]) || 0) + (parseFloat(rv.delta) || 0));
                    items[mi].currentStock = Object.entries(items[mi].stock).filter(([k]) => k !== 'PENDING_RECEIPT').reduce((a, [, v]) => a + (parseFloat(v) || 0), 0);
                    items[mi].quantity = items[mi].currentStock;
                    localStorage.setItem('erp_items_v1', JSON.stringify(items));
                }
            } catch (_) {}
        });
        if (j.record && j.record.invoiceNo) {
            localStorage.setItem('erp_inv_' + invNo, JSON.stringify(j.record));
            Array.from(new Set(['erp_sales_invoices_v1', getTK('erp_sales_invoices_v1'), 'magaies_local_sales_invoices_v1', getTK('magaies_local_sales_invoices_v1')])).forEach(sk => {
                try {
                    let arr = JSON.parse(localStorage.getItem(sk) || '[]');
                    if (Array.isArray(arr)) { const ix = arr.findIndex(x => x && String(x.invoiceNo || x.id) === invNo); if (ix !== -1) { arr[ix] = j.record; localStorage.setItem(sk, JSON.stringify(arr)); } }
                } catch (_) {}
            });
        }
        document.getElementById('gov-blocked-overlay')?.remove();
        if (andDeleteNow) {
            showToast('↩️ تم إرجاع تسليم المخزن بنجاح — جاري متابعة حذف الفاتورة...', 'success', 3500);
            await executeDeleteTransaction();
        } else {
            showToast('↩️ تم إرجاع تسليم المخزن وحفظ الفاتورة بضغطة واحدة!', 'success', 5000);
        }
    } catch (_) {
        showToast('🚨 تعذر الاتصال بالسيرفر لإرجاع حركة المخزن.', 'error', 5500);
    }
};

window.atomicUnlinkAndDeleteSalesInvoice = async function(btnEl) {
    const invNo = String(currentViewedInvoiceNo || window.currentViewedInvoiceNo || document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || '').trim().replace(/^#/, '');
    if (!invNo || invNo === '---') { showToast('⚠️ لا يوجد رقم فاتورة محدد للحذف.', 'warning', 3500); return; }
    const origTxt = btnEl ? btnEl.textContent : '';
    if (btnEl) { btnEl.disabled = true; btnEl.textContent = '⏳ جاري الحذف والإرجاع...'; }
    const getTK = window.getTenantKey || ((k) => k);
    const tok = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || '';
    const hdrs = { 'Content-Type': 'application/json' };
    if (tok) { hdrs['Authorization'] = 'Bearer ' + tok; hdrs['X-Auth-Token'] = tok; }
    try {
        const resp = await fetch('api/mirror_sync.php?action=atomic_unlink_and_delete_invoice', {
            method: 'POST', headers: hdrs,
            body: JSON.stringify({ table: 'sales_invoices', invoiceNo: invNo })
        });
        const j = await resp.json().catch(() => ({}));
        if (!resp.ok || j.success === false) {
            if (btnEl) { btnEl.disabled = false; btnEl.textContent = origTxt; }
            showToast('🚫 ' + (j.error || 'تعذر تنفيذ الإرجاع الذري والحذف من الخادم.'), 'error', 6500);
            return;
        }
        const delVSet = new Set(j.deletedVouchers || []);
        const delNSet = new Set(j.deletedNotes || []);
        Array.from(new Set(['erp_single_receipts_v1', getTK('erp_single_receipts_v1'), 'erp_single_payments_v1', getTK('erp_single_payments_v1'), 'erp_receipts_v1', getTK('erp_receipts_v1'), 'erp_payments_v1', getTK('erp_payments_v1'), 'magaies_vouchers_cache', 'magaiees_vouchers_history'])).forEach(k => {
            try { let a = JSON.parse(localStorage.getItem(k) || '[]'); if (Array.isArray(a)) { const s = JSON.stringify(a.filter(p => !(p && (String(p.refInvoice || p.againstInvoice || p.linkedInvoice || '').trim() === invNo || delVSet.has(String(p.voucherNo || p.id || '').trim()))))); localStorage.setItem(k, s); if (window.DB_STORE) window.DB_STORE[k] = s; if (typeof localforage !== 'undefined') localforage.setItem(k, s).catch(() => {}); } } catch (_) {}
        });
        Array.from(new Set(['erp_checks_v1', getTK('erp_checks_v1')])).forEach(ck => {
            try { let a = JSON.parse(localStorage.getItem(ck) || '[]'); if (Array.isArray(a)) { const s = JSON.stringify(a.filter(c => !(c && [c.refInvoice, c.sourceRef, c.invoiceNo].some(v => String(v || '').trim() === invNo)))); localStorage.setItem(ck, s); if (window.DB_STORE) window.DB_STORE[ck] = s; if (typeof localforage !== 'undefined') localforage.setItem(ck, s).catch(() => {}); } } catch (_) {}
        });
        Array.from(new Set(['erp_delivery_notes_v1', getTK('erp_delivery_notes_v1')])).forEach(dk => {
            try { let a = JSON.parse(localStorage.getItem(dk) || '[]'); if (Array.isArray(a)) { const s = JSON.stringify(a.filter(g => !(g && ([g.invoiceNo, g.relatedInvoice, g.sourceDocNo, g.originalInvoiceId].some(v => String(v || '').trim() === invNo) || delNSet.has(String(g.deliveryNo || g.id || '').trim()))))); localStorage.setItem(dk, s); if (window.DB_STORE) window.DB_STORE[dk] = s; if (typeof localforage !== 'undefined') localforage.setItem(dk, s).catch(() => {}); } } catch (_) {}
        });
        try { if (typeof window.logSystemAction === 'function') window.logSystemAction('ATOMIC_DELETE_SALES', `حذف ذري ثنائي المرحلة لفاتورة المبيعات ${invNo} (سندات: ${delVSet.size}، تسليمات: ${delNSet.size})`); } catch (_) {}
        try { revertSalesInvoiceEffects(invNo, true); } catch (_) {}
        localStorage.removeItem('erp_inv_' + invNo);
        localStorage.removeItem('erp_draft_' + invNo);
        if (typeof localforage !== 'undefined') {
            try { localforage.removeItem('erp_inv_' + invNo); localforage.removeItem(getTK('erp_inv_' + invNo)); } catch (_) {}
        }
        if (window.DB_STORE) { delete window.DB_STORE['erp_inv_' + invNo]; delete window.DB_STORE[getTK('erp_inv_' + invNo)]; }
        Array.from(new Set(['erp_sales_invoices_v1', getTK('erp_sales_invoices_v1'), 'magaies_local_sales_invoices_v1', getTK('magaies_local_sales_invoices_v1')])).forEach(sk => {
            try { let a = JSON.parse(localStorage.getItem(sk) || '[]'); if (Array.isArray(a)) { const f = a.filter(x => !(x && (String(x.invoiceNo) === invNo || String(x.id) === invNo))); const s = JSON.stringify(f); localStorage.setItem(sk, s); if (window.DB_STORE) window.DB_STORE[sk] = s; if (typeof localforage !== 'undefined') localforage.setItem(sk, s).catch(() => {}); } } catch (_) {}
        });
        try {
            let qArr = JSON.parse(localStorage.getItem('magaies_mobile_offline_queue_v2') || '[]');
            if (Array.isArray(qArr)) localStorage.setItem('magaies_mobile_offline_queue_v2', JSON.stringify(qArr.filter(q => !(q && (String(q.offline_id) === invNo || String(q.payload?.invoiceNo) === invNo || String(q.payload?.id) === invNo)))));
        } catch (_) {}
        if (Array.isArray(window._PRELOADED_SALES)) window._PRELOADED_SALES = window._PRELOADED_SALES.filter(x => !(x && (String(x.invoiceNo) === invNo || String(x.id) === invNo)));
        window._cachedSalesInvoicesRaw = null; window._cachedSalesSorted = null;
        document.getElementById('gov-blocked-overlay')?.remove();
        document.getElementById('delete-confirm-overlay')?.remove();
        if (typeof window.rebuildGLFromAllTables === 'function') { try { window.rebuildGLFromAllTables(false); } catch (_) {} }
        try {
            const delPayload = { type: 'sales_invoice_deleted', module: 'sales', invoiceNo: invNo, timestamp: Date.now() };
            if (typeof BroadcastChannel !== 'undefined') {
                const bc1 = new BroadcastChannel('magaiees_sync_channel'); bc1.postMessage(delPayload); bc1.close();
                const bc2 = new BroadcastChannel('erp_live_sync'); bc2.postMessage(delPayload); bc2.close();
            }
            window.dispatchEvent(new CustomEvent('erp_data_updated', { detail: delPayload }));
        } catch (_) {}
        if (typeof window.pushToCloud === 'function') { try { window.pushToCloud(true).catch(() => {}); } catch (_) {} }
        if (typeof onSuccessNewInvoice === 'function') onSuccessNewInvoice(false, true);
        showToast(`✅ تم إرجاع القيود المالية والمخزنية لمكانها وحذف فاتورة المبيعات (${invNo}) نهائياً!`, 'success', 5500);
    } catch (_e) {
        if (btnEl) { btnEl.disabled = false; btnEl.textContent = origTxt; }
        showToast('🚨 تعذر الاتصال بالسيرفر لتنفيذ الإرجاع الذري والحذف.', 'error', 5500);
    }
};

function getSalesLinkedDocUrl(d, docNo) {
    const no = encodeURIComponent(String(d?.no || docNo || '').trim());
    const inv = encodeURIComponent(String(docNo || '').trim());
    const at = d?.action_type || '';
    const tp = String(d?.type || '');
    if (at === 'warehouse_sales' || tp.includes('تسليم')) return `smart-logistics.php?tab=sales&search=${inv}`;
    if (at === 'external_voucher' || tp.includes('سند')) return `single-cash-payment.php?voucher=${no}`;
    if (tp.includes('شيك')) return `checks-cycle.php?search=${no}`;
    if (tp.includes('مرتجع')) return `sales-return.php?search=${no}`;
    if (tp.includes('متفرعة') || tp.includes('تقسيم')) return `direct-sales.php?inv=${no}`;
    return '';
}

function showGovernanceBlockedModal(docNo, reason, linkedDocs = [], actionLabel = 'حذف الفاتورة') {
    const old = document.getElementById('gov-blocked-overlay');
    if (old) old.remove();
    if (!document.getElementById('gov-danger-beacon-style')) {
        const st = document.createElement('style');
        st.id = 'gov-danger-beacon-style';
        st.textContent = `@keyframes govBeaconPulse{0%,100%{transform:scale(1);box-shadow:0 0 10px #ff0000,0 0 24px #dc2626,inset 0 0 8px #fef08a;background:radial-gradient(circle at 35% 30%,#fff5f5,#ff1a1a 45%,#991b1b 100%)}50%{transform:scale(1.18);box-shadow:0 0 24px #ff0000,0 0 48px #ef4444,0 0 70px rgba(255,26,26,.85),inset 0 0 12px #ffffff;background:radial-gradient(circle at 35% 30%,#ffffff,#ff3b3b 40%,#b91c1c 100%)}}@keyframes govCardAlertBorder{0%,100%{border-color:#ff1a1a;box-shadow:0 28px 65px rgba(220,38,38,.78),0 0 26px rgba(255,26,26,.55)}50%{border-color:#facc15;box-shadow:0 28px 75px rgba(220,38,38,.95),0 0 42px rgba(250,204,21,.65)}}.gov-beacon-lamp{width:26px;height:26px;border-radius:50%;border:2.5px solid #fef08a;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;animation:govBeaconPulse 0.85s ease-in-out infinite}.gov-hazard-tape{height:8px;background:repeating-linear-gradient(-45deg,#facc15 0 12px,#111827 12px 24px)}`;
        document.head.appendChild(st);
    }
    try {
        const AC = window.AudioContext || window.webkitAudioContext;
        if (AC) { const ctx = new AC(); [0, 0.16].forEach(t => { const o = ctx.createOscillator(), g = ctx.createGain(); o.type = 'triangle'; o.frequency.value = t ? 520 : 680; g.gain.setValueAtTime(0.08, ctx.currentTime + t); g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + t + 0.13); o.connect(g); g.connect(ctx.destination); o.start(ctx.currentTime + t); o.stop(ctx.currentTime + t + 0.14); }); }
    } catch (_) {}
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const isEditMode = actionLabel === 'edit' || String(actionLabel || '').includes('تعديل');
    const hasPayBlock = !isEditMode && Array.isArray(linkedDocs) && linkedDocs.some(d => d && (d.action_type === 'self_payment' || d.action_type === 'external_voucher'));
    const isHardItem = (d) => d && (d.action_type === 'hard_block' || /محصّل|مصروف|مرتجع|متفرعة|عجز مخزني/.test(String(d.type || '')));
    const hardDocs = (Array.isArray(linkedDocs) ? linkedDocs : []).filter(isHardItem);
    const hasHardCheck = isEditMode || hardDocs.length > 0;
    const canAtomic = !isEditMode && !hasHardCheck && Array.isArray(linkedDocs) && linkedDocs.length > 0;
    const invDocs = (Array.isArray(linkedDocs) ? linkedDocs : []).filter(d => d && !isHardItem(d) && (d.action_type === 'warehouse_sales' || String(d.type || '').includes('تسليم')));
    const accDocs = (Array.isArray(linkedDocs) ? linkedDocs : []).filter(d => d && !isHardItem(d) && !invDocs.includes(d));
    const isLight = document.body.classList.contains('light-theme') || document.body.classList.contains('light-mode') || document.documentElement.classList.contains('light-mode') || (localStorage.getItem('theme') === 'light');
    const stages = [];
    if (isEditMode) stages.push({ kind: 'hard', icon: '⛔', title: 'ممنوع التعديل نهائياً', accent: '#b91c1c', badge: '🔒 قيد مانع', msg: reason || 'لا يمكن تعديل هذه الفاتورة لوجود قيد أو فترة مغلقة.', docs: Array.isArray(linkedDocs) ? linkedDocs : [] });
    else if (hasHardCheck) stages.push({ kind: 'hard', icon: '⛔', title: 'ممنوع الحذف نهائياً', accent: '#b91c1c', badge: '🔒 قيد مانع', msg: 'يوجد قيد مانع (شيك معالَج أو مرتجع أو تقسيم) — عالجه أولاً!', docs: hardDocs });
    else {
        if (accDocs.length) stages.push({ kind: 'acc', icon: '🚨', title: 'تحذير مالي صارم', accent: '#dc2626', badge: '💰 قيود مالية', msg: 'خطر مالي: الحذف سيمسح السندات ويعكس القيود فوراً بلا تراجع!', docs: accDocs });
        if (invDocs.length) stages.push({ kind: 'inv', icon: '🚨', title: 'تحذير مخزني صارم', accent: '#ea580c', badge: '📦 قيود مخزنية', msg: 'خطر مخزني: الحذف سيلغي التسليم ويعيد البضاعة للمخزن فوراً بلا تراجع!', docs: invDocs });
    }
    if (!stages.length) stages.push({ kind: 'gen', icon: '🚨', title: 'تحذير حذف صارم', accent: '#dc2626', badge: '⚠️ تنبيه', msg: reason || 'هذه الفاتورة مرتبطة بمستندات فعّالة!', docs: [] });
    const renderStage = (idx) => {
        const oldOv = document.getElementById('gov-blocked-overlay');
        if (oldOv) oldOv.remove();
        const stg = stages[idx];
        const isLast = idx === stages.length - 1;
        const stepBadge = stages.length > 1 ? ` (${idx + 1}/${stages.length})` : '';
        const listHtml = stg.docs.map(d => {
            const u = getSalesLinkedDocUrl(d, docNo);
            return `<li style="display:flex;justify-content:space-between;align-items:center;gap:6px;padding:7px 10px;border-radius:9px;margin-bottom:5px;background:${isLight ? '#fef2f2' : 'rgba(185,28,28,0.28)'};border:1.5px solid ${stg.accent};"><span style="font-weight:900;font-size:0.86rem;color:${isLight ? '#7f1d1d' : '#fff'};">${esc(d.type || 'مستند')}: <b style="color:${isLight ? '#b91c1c' : '#fde047'};">${esc(d.no || '---')}</b></span>${u ? `<a href="${u}" target="_blank" style="font-size:0.75rem;font-weight:900;color:${isLight ? '#0369a1' : '#38bdf8'};text-decoration:none;white-space:nowrap;">فتح ↗</a>` : ''}</li>`;
        }).join('');
        const ov = document.createElement('div');
        ov.id = 'gov-blocked-overlay'; ov.className = 'modal-overlay'; ov.style.zIndex = '100050';
        const btnLabel = !isLast ? '🚨 أؤكد الحذف المالي ← التالي' : (stg.kind === 'inv' ? '🚨 أؤكد الحذف المخزني نهائياً' : '🚨 أؤكد الحذف المالي نهائياً');
        ov.innerHTML = `<div class="modal-card" style="max-width:430px;background:${isLight ? '#ffffff' : '#140608'};border:3px solid ${stg.accent};border-radius:16px;overflow:hidden;box-shadow:0 22px 55px rgba(220,38,38,0.45);">
            <div class="modal-header" style="background:linear-gradient(135deg,${stg.accent},${stg.kind === 'inv' ? '#9a3412' : '#7f1d1d'});border-bottom:2px solid #facc15;padding:11px 15px;">
                <h3 style="color:#ffffff;font-weight:900;margin:0;display:flex;align-items:center;gap:8px;font-size:0.98rem;"><span class="gov-beacon-lamp" style="width:22px;height:22px;font-size:0.78rem;">${stg.icon}</span><span>${stg.title}${stepBadge} — ${esc(docNo || '---')}</span></h3>
                <button class="modal-close" style="color:#fff;font-weight:900;" onclick="document.getElementById('gov-blocked-overlay')?.remove()">✕</button>
            </div>
            <div class="modal-body" style="padding:14px 16px;text-align:right;color:${isLight ? '#1e293b' : '#fef2f2'};">
                <p style="margin:0 0 10px;font-weight:900;font-size:0.96rem;color:${isLight ? '#b91c1c' : '#fecaca'};line-height:1.55;">⚠️ ${esc(stg.msg)}</p>
                ${listHtml ? `<ul style="list-style:none;padding:0;margin:0;max-height:140px;overflow-y:auto;">${listHtml}</ul>` : ''}
            </div>
            <div class="modal-footer" style="display:flex;justify-content:center;gap:8px;flex-wrap:wrap;background:${isLight ? '#fef2f2' : '#24090c'};border-top:1.5px solid ${stg.accent}88;padding:11px 14px;">
                ${canAtomic ? `<button id="gov-atomic-exec-btn" class="btn btn-primary" style="background:linear-gradient(135deg,#dc2626,#991b1b);border:2px solid #facc15;color:#fff;font-weight:900;padding:9px 16px;border-radius:10px;cursor:pointer;">${btnLabel}</button>` : ''}
                ${stg.kind === 'acc' && hasPayBlock && !hasHardCheck ? `<button class="btn btn-primary" style="background:#0284c7;border:none;color:#fff;font-weight:800;padding:9px 12px;border-radius:10px;cursor:pointer;font-size:0.83rem;" onclick="window.clearAllInvoicePayments(false)">حذف الدفعيات فقط</button>` : ''}
                <button class="btn btn-ghost" style="border:1.5px solid ${isLight ? '#94a3b8' : '#64748b'};color:${isLight ? '#334155' : '#e2e8f0'};font-weight:900;padding:9px 15px;border-radius:10px;cursor:pointer;" onclick="document.getElementById('gov-blocked-overlay')?.remove()">تراجع</button>
            </div>
        </div>`;
        document.body.appendChild(ov);
        const execBtn = ov.querySelector('#gov-atomic-exec-btn');
        if (execBtn) execBtn.onclick = () => isLast ? window.atomicUnlinkAndDeleteSalesInvoice(execBtn) : renderStage(idx + 1);
        requestAnimationFrame(() => ov.classList.add('visible'));
    };
    renderStage(0);
}

async function executeDeleteTransaction() {
    closeDeleteConfirmModal();
    
    const currentInvNo = String(currentViewedInvoiceNo || window.currentViewedInvoiceNo || document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || '').trim().replace(/^#/, '');
    if (!currentInvNo || currentInvNo === '---') return;

    // Retrieve old invoice to verify linked dependencies & revert effects
    let oldInv = null;
    try { oldInv = JSON.parse(localStorage.getItem('erp_inv_' + currentInvNo) || 'null'); } catch(e) {}
    if (!oldInv) {
        let allSales = getSortedSalesInvoices();
        oldInv = allSales.find(inv => inv && (String(inv.invoiceNo) === String(currentInvNo) || String(inv.id) === String(currentInvNo)));
    }

    // Preventive Local Safeguard: collect ALL linked operations (GDN + payments + vouchers)
    const localBlocks = _collectLocalSalesDeleteBlocks(currentInvNo, oldInv);
    if (localBlocks.length) {
        showGovernanceBlockedModal(currentInvNo, `الفاتورة (${currentInvNo}) مرتبطة بعمليات مالية أو مخزنية — أكّد الإقرار للتنفيذ والحذف النهائي مباشرة.`, localBlocks);
        return;
    }

    // Server-First Preventive Governance Delete (verifies zero linked GDNs/returns/vouchers & commits permanent MySQL DELETE BEFORE removing locally)
    const delPayloadBody = Object.assign({}, oldInv || { id: currentInvNo, invoiceNo: currentInvNo }, {
        id: currentInvNo, invoiceNo: currentInvNo, isEdit: true, deleted: 1, isDeleted: true, deletedAt: new Date().toISOString()
    });
    delete delPayloadBody.idempotencyKey; delete delPayloadBody.idempotency_key;
    const tokD = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || '';
    const hdrsD = { 'Content-Type': 'application/json' };
    if (tokD) { hdrsD['Authorization'] = 'Bearer ' + tokD; hdrsD['X-Auth-Token'] = tokD; }
    try {
        const resp = await fetch('api/mirror_sync.php?action=save_sales_invoice', {
            method: 'POST', headers: hdrsD,
            body: JSON.stringify(delPayloadBody)
        });
        const j = await resp.json().catch(() => ({}));
        if (!resp.ok || j.governance_blocked || j.success === false) {
            showGovernanceBlockedModal(currentInvNo, j.error || 'مرفوض من الحوكمة الوقائية: الفاتورة مرتبطة بمستند لاحق أو لم يُصرّح بحذفها.', j.linked_docs || []);
            return;
        }
    } catch (_netErr) {
        showToast('🚨 تعذر الاتصال بالسيرفر لتأكيد الحذف — حاول مرة أخرى.', 'error', 6000);
        return;
    }

    if (oldInv) revertSalesInvoiceEffects(currentInvNo, true);

    // Permanently remove from ALL local + tenant-prefixed sales caches + offline queue + DB_STORE so ZERO trace remains
    const getTKS = window.getTenantKey || ((k) => k);
    if (typeof localforage !== 'undefined') {
        try { localforage.removeItem('erp_inv_' + currentInvNo); localforage.removeItem(getTKS('erp_inv_' + currentInvNo)); } catch (_) {}
    }
    if (window.DB_STORE) { delete window.DB_STORE['erp_inv_' + currentInvNo]; delete window.DB_STORE[getTKS('erp_inv_' + currentInvNo)]; }
    Array.from(new Set(['erp_sales_invoices_v1', getTKS('erp_sales_invoices_v1'), 'magaies_local_sales_invoices_v1', getTKS('magaies_local_sales_invoices_v1')])).forEach(storageKey => {
        try {
            let arr = JSON.parse(localStorage.getItem(storageKey)) || [];
            if (Array.isArray(arr)) {
                arr = arr.filter(inv => !(inv && (String(inv.invoiceNo) === String(currentInvNo) || String(inv.id) === String(currentInvNo))));
                const sArr = JSON.stringify(arr);
                localStorage.setItem(storageKey, sArr);
                if (window.DB_STORE) window.DB_STORE[storageKey] = sArr;
                if (typeof localforage !== 'undefined') localforage.setItem(storageKey, sArr).catch(() => {});
            }
        } catch (_ed) {}
    });
    if (Array.isArray(window._PRELOADED_SALES)) window._PRELOADED_SALES = window._PRELOADED_SALES.filter(inv => !(inv && (String(inv.invoiceNo) === String(currentInvNo) || String(inv.id) === String(currentInvNo))));
    try {
        let qArr = JSON.parse(localStorage.getItem('magaies_mobile_offline_queue_v2') || '[]');
        if (Array.isArray(qArr)) {
            qArr = qArr.filter(q => !(q && (String(q.offline_id) === String(currentInvNo) || String(q.payload?.invoiceNo) === String(currentInvNo) || String(q.payload?.id) === String(currentInvNo))));
            localStorage.setItem('magaies_mobile_offline_queue_v2', JSON.stringify(qArr));
        }
    } catch (_eq) {}
    window._cachedSalesInvoicesRaw = null;
    window._cachedSalesSorted = null;
    if (typeof window.rebuildGLFromAllTables === 'function') window.rebuildGLFromAllTables(false);
    if (typeof window.pushToCloud === 'function') { try { window.pushToCloud(true).catch(() => {}); } catch(_) {} }

    if (window.logSystemAction) {
        window.logSystemAction('حذف فاتورة مبيعات', 'المبيعات', currentInvNo, `تم حذف فاتورة المبيعات رقم ${currentInvNo} وإلغاء تأثيراتها المالية والمخزنية`);
    }

    // 5. Delete individual records
    localStorage.removeItem('erp_inv_' + currentInvNo);
    localStorage.removeItem('erp_draft_' + currentInvNo);

    // Reset Form
    onSuccessNewInvoice(); 
    showToast('🗑️ تم حذف الفاتورة وإلغاء تأثيراتها المالية والمخزنية بنجاح', 'success');
}

// ════════════════════════════════════════
//  SUCCESS MODAL
// ════════════════════════════════════════
function showSuccessModal(invoiceNo, grandTotal, currency, warnings = []) {
    // Remove any existing success modal
    const existing = document.getElementById('success-modal-overlay');
    if (existing) existing.remove();

    let warningsHtml = '';
    if (warnings && warnings.length > 0) {
        warningsHtml = `
            <div style="margin-top: 10px; padding: 8px 12px; background: rgba(245,158,11,0.1); border: 1px solid rgba(245,158,11,0.3); border-radius: 8px; text-align: right;">
                <strong style="color: #fbbf24; font-size: 0.8rem; display: flex; align-items: center; gap: 4px;">
                    <span>⚠️</span> تنبيهات:
                </strong>
                <ul style="color: #f1f5f9; font-size: 0.78rem; margin: 4px 0 0 0; padding-right: 18px; line-height: 1.4;">
                    ${warnings.map(w => `<li style="margin-bottom: 2px;">${w}</li>`).join('')}
                </ul>
            </div>
        `;
    }

    const overlay = document.createElement('div');
    overlay.id = 'success-modal-overlay';
    overlay.className = 'success-overlay';
    overlay.innerHTML = `
        <div class="success-card" style="position: relative; max-width: 380px !important; padding: 22px 24px 20px !important; border-radius: 20px !important; box-sizing: border-box !important;">
            <!-- زر إغلاق والعودة للفاتورة -->
            <button type="button" onclick="onSuccessReturnToInvoice('${invoiceNo}')" style="position: absolute; top: 12px; left: 12px; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.15); color: #94a3b8; width: 30px; height: 30px; border-radius: 50%; font-size: 1.15rem; line-height: 1; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s;" onmouseover="this.style.background='rgba(239,68,68,0.25)'; this.style.color='#f43f5e';" onmouseout="this.style.background='rgba(255,255,255,0.08)'; this.style.color='#94a3b8';" title="العودة لمتابعة الفاتورة">&times;</button>
            <div class="success-check-wrap" style="margin-bottom: 10px !important;">
                <div class="success-check-circle" style="width: 48px !important; height: 48px !important; box-shadow: 0 4px 15px rgba(16,185,129,0.3) !important;">
                    <svg class="success-check-svg" viewBox="0 0 52 52" style="width: 26px !important; height: 26px !important;">
                        <circle class="check-circle" cx="26" cy="26" r="25" fill="none"/>
                        <path class="check-mark" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
                    </svg>
                </div>
            </div>
            <h2 class="success-title" style="font-size: 1.25rem !important; margin-bottom: 3px !important; font-weight: 800 !important; color: #f8fafc !important;">🎉 تم الحفظ بنجاح</h2>
            <p class="success-inv-no" style="font-size: 0.9rem !important; margin-bottom: 12px !important; color: #94a3b8 !important;">رقم الفاتورة: <strong style="color: #38bdf8 !important;">#${invoiceNo}</strong></p>
            <div class="success-amount-box" style="padding: 10px 16px !important; margin-bottom: 16px !important; border-radius: 12px !important;">
                <div class="success-amount-label" style="font-size: 0.75rem !important; margin-bottom: 2px !important;">إجمالي المبلغ</div>
                <div class="success-amount-value" style="font-size: 1.4rem !important; font-weight: 800 !important;">${grandTotal} ${currency || ''}</div>
            </div>
            ${warningsHtml}
            <div class="success-actions" style="margin-top: 15px; display: flex; flex-direction: column; gap: 8px;">
                <!-- زر العودة لمتابعة الفاتورة (نفس المشتريات) -->
                <button class="btn success-btn" style="height: 44px; background: linear-gradient(135deg, #6366f1, #4f46e5); color: #fff; font-weight: 800; font-size: 0.95rem; border: none; border-radius: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.35); transition: 0.2s;" onmouseover="this.style.transform='translateY(-1px)';" onmouseout="this.style.transform='none';" onclick="onSuccessReturnToInvoice('${invoiceNo}')">
                    <span>🔙 العودة لمتابعة الفاتورة</span>
                </button>
                <!-- زر إرسال إذن استلام للعميل عبر واتساب (نفس المشتريات) -->
                <button class="btn btn-success success-btn" style="height: 44px; background: linear-gradient(135deg, #25d366, #128c7e); color: #fff; font-weight: 800; font-size: 0.95rem; border: none; border-radius: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 12px rgba(37, 211, 102, 0.35); transition: 0.2s;" onmouseover="this.style.transform='translateY(-1px)';" onmouseout="this.style.transform='none';" onclick="if(typeof sendCurrentInvoiceWA==='function'){sendCurrentInvoiceWA();}else if(typeof openSalesWhatsAppModal==='function'){openSalesWhatsAppModal('${invoiceNo}');}else{alert('دالة الإرسال غير متوفرة');}">
                    <span>📲 إرسال إذن استلام للعميل (واتساب)</span>
                </button>
                ${(() => {
                    const str = localStorage.getItem('erp_inv_' + invoiceNo) || localStorage.getItem('erp_draft_' + invoiceNo);
                    if (str) {
                        try {
                            const data = JSON.parse(str);
                            if (parseFloat(data.creditAmount) > 0) {
                                return `<button class="btn btn-success success-btn" style="height: 40px; background:linear-gradient(135deg,#f59e0b,#d97706); font-size: 0.9rem; font-weight: 700; border-radius: 8px;" onclick="printCurrentPromissoryNote('${invoiceNo}')">📜 طباعة سند لأمر / إقرار دين</button>`;
                            }
                        } catch(e) {}
                    }
                    return '';
                })()}
                <div style="display: flex; gap: 8px; margin-top: 2px;">
                    <button class="btn btn-ghost success-btn" style="flex: 1; height: 38px; font-size: 0.88rem; font-weight: 700; border-radius: 8px;" onclick="onSuccessNewInvoice()">✨ عملية جديدة</button>
                    <button class="btn btn-success success-btn" style="flex: 1; height: 38px; font-size: 0.88rem; font-weight: 700; border-radius: 8px; background: rgba(59, 130, 246, 0.15); border: 1px solid rgba(59, 130, 246, 0.35); color: #60a5fa;" onclick="onSuccessDone()">📋 قائمة المبيعات</button>
                </div>
            </div>
        </div>
    `;
    overlay.onclick = function(e) {
        if (e.target === overlay) {
            onSuccessReturnToInvoice(invoiceNo);
        }
    };
    document.body.appendChild(overlay);

    // Trigger animation
    requestAnimationFrame(() => overlay.classList.add('visible'));
}

function onSuccessReturnToInvoice(invoiceNo) {
    const overlay = document.getElementById('success-modal-overlay');
    if (overlay) {
        overlay.classList.remove('visible');
        setTimeout(() => overlay.remove(), 250);
    }
    const targetNo = invoiceNo || currentViewedInvoiceNo || window.currentViewedInvoiceNo || window._lastSubmittedSalesInvoiceNo;
    if (targetNo) {
        currentViewedInvoiceNo = targetNo;
        window.currentViewedInvoiceNo = targetNo;
        loadInvoiceFromStorage(targetNo, { isLocked: true, isPosted: true });
    }
    if (typeof updateActionButtonsVisibility === 'function') {
        updateActionButtonsVisibility();
    }
    if (typeof showToast === 'function') {
        showToast(`📄 تم العودة للفاتورة #${targetNo} (الفاتورة مرحّلة ومقفلة)`, 'info', 3500);
    }
}

function onSuccessNewInvoice(closeModalFlag = true, _confirmed = false) {
    if (!_confirmed && !closeModalFlag && typeof rows !== 'undefined' && rows.length > 0 && rows.some(r => r && (r.itemId || (r.price && Number(r.price) > 0)))) {
        if (typeof window.showCenteredConfirmModal === 'function') {
            window.showCenteredConfirmModal({
                title: 'بدء فاتورة جديدة',
                badge: 'تفريغ النموذج',
                icon: '🆕',
                tone: 'warning',
                message: 'هل تريد بالتأكيد إلغاء البيانات الحالية وتفريغ النموذج لبدء فاتورة جديدة؟',
                confirmText: '✅ نعم، فاتورة جديدة',
                cancelText: '✕ تراجع'
            }).then(ok => { if (ok) onSuccessNewInvoice(closeModalFlag, true); });
            return;
        }
        if (!confirm('هل تريد بالتأكيد إلغاء البيانات الحالية وتفريغ النموذج لبدء فاتورة جديدة؟')) {
            return;
        }
    }
    currentViewedInvoiceNo = null; // Reset edit mode
    window.currentViewedInvoiceNo = null;
    window.isInvoiceEditingPermitted = false;
    window.isAmendingInvoice = false;
    window.isInvoiceLocked = false;
    window.isInvoicePosted = false;

    // Remove immutability locks from form elements
    document.querySelectorAll('input, select, textarea').forEach(el => {
        if (el.hasAttribute('data-immutability-locked')) {
            el.disabled = false;
            el.removeAttribute('data-immutability-locked');
        }
    });

    // Restore save button and hide locked badge
    const lockedBadge = document.getElementById('locked-submit-badge');
    if (lockedBadge) lockedBadge.style.display = 'none';
    const saveBtn = document.querySelector('.btn-submit');
    if (saveBtn) {
        saveBtn.style.display = 'flex';
        saveBtn.style.background = 'linear-gradient(135deg, #0ea5e9, #2563eb)';
        saveBtn.style.boxShadow = '0 2px 10px rgba(56, 189, 248, 0.4)';
        saveBtn.innerHTML = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg><span class="btn-fit-label">حفظ</span>';
    }

    const amendedBadge = document.getElementById('hdr-amended-badge');
    if (amendedBadge) amendedBadge.style.display = 'none';

    if (typeof hideEditBanner === 'function') hideEditBanner();
    if (typeof updateSalesPostingStatusBar === 'function') {
        updateSalesPostingStatusBar('new');
    }
    // Close modal
    if (closeModalFlag) {
        const overlay = document.getElementById('success-modal-overlay');
        if (overlay) { overlay.classList.remove('visible'); setTimeout(() => overlay.remove(), 400); }
    }

    // Reset form for new invoice
    rows = [];
    rowIdCounter = 0;
    
    // Clear customer inputs completely
    if (document.getElementById('hdr-customer')) document.getElementById('hdr-customer').value = '';
    if (document.getElementById('hdr-customer-search')) {
        document.getElementById('hdr-customer-search').value = '';
        document.getElementById('hdr-customer-search').placeholder = 'ابحث عن اسم العميل...';
    }
    
    // Clear description and notes
    if (document.getElementById('hdr-description')) document.getElementById('hdr-description').value = '';
    if (document.getElementById('inv-notes')) document.getElementById('inv-notes').value = '';
    
    // Reset date to today
    if (document.getElementById('hdr-date')) {
        const today = new Date();
        const localDateStr = new Date(today.getTime() - (today.getTimezoneOffset() * 60000)).toISOString().split('T')[0];
        document.getElementById('hdr-date').value = localDateStr;
    }

    if (document.getElementById('discount-amt')) document.getElementById('discount-amt').value = '0';
    if (document.getElementById('discount-pct')) document.getElementById('discount-pct').value = '0';
    if (document.getElementById('tax-amt')) document.getElementById('tax-amt').value = '0';
    if (document.getElementById('tax-pct')) document.getElementById('tax-pct').value = '0';
    if (document.getElementById('addition-amt')) document.getElementById('addition-amt').value = '0';
    if (document.getElementById('addition-pct')) document.getElementById('addition-pct').value = '0';
    if (document.getElementById('t-labor')) document.getElementById('t-labor').value = '0';
    if (document.getElementById('t-transport')) document.getElementById('t-transport').value = '0';
    
    // Trigger customer change to reset balances UI
    if (typeof onCustomerChange === 'function') onCustomerChange();

    // Reset currency to default System Currency and set exchange rate
    const currencySelect = document.getElementById('hdr-currency');
    const rateInput = document.getElementById('hdr-exchange-rate');
    
    let defaultCurrency = 'SDG';
    try {
        const cfg = JSON.parse(localStorage.getItem('erp_settings_v1') || '{}');
        if (cfg.currency) {
            defaultCurrency = cfg.currency;
        }
    } catch(e) {}

    if (currencySelect) {
        currencySelect.value = defaultCurrency;
        if (typeof handleCurrencyChange === 'function') {
            handleCurrencyChange(defaultCurrency);
        }
    }

    // Show the NEXT invoice number (peeked, not committed)
    if (typeof peekNextInvoiceNumber === 'function') {
        const nextNo = peekNextInvoiceNumber(currentSaleType);
        if (document.getElementById('inv-number')) document.getElementById('inv-number').textContent = nextNo;
        if (document.getElementById('hdr-inv-no')) document.getElementById('hdr-inv-no').value = nextNo;
    }

    if (typeof renderGrid === 'function') renderGrid();
    if (typeof initMultiPaymentSystem === 'function') initMultiPaymentSystem();
    if (typeof recalcAll === 'function') recalcAll();
    if (typeof updateActionButtonsVisibility === 'function') updateActionButtonsVisibility();
    if (window.renderDocumentUserBadge) {
        window.renderDocumentUserBadge('sales-user-audit-container', {}, true);
    }
    if (!closeModalFlag && typeof showToast === 'function') {
        showToast('✨ تم تجهيز فاتورة جديدة', 'success');
    }
}
window.onSuccessNewInvoice = onSuccessNewInvoice;

function onSuccessDone() {
    const overlay = document.getElementById('success-modal-overlay');
    if (overlay) { overlay.classList.remove('visible'); setTimeout(() => overlay.remove(), 250); }
    if (typeof showSalesHub === 'function') {
        showSalesHub();
    } else {
        showToast('📋 قائمة المبيعات', 'info');
    }
}

// ════════════════════════════════════════
//  PRICE HISTORY MODAL
// ════════════════════════════════════════
function showPriceHistory(rowId, type) {
    const row = rows.find(r => r.id === rowId);
    if (!row || !row.itemId) {
        showToast('⚠️ يرجى اختيار الصنف أولاً', 'warning');
        return;
    }
    
    const custId = document.getElementById('hdr-customer').value;
    if (!custId) {
        showToast('⚠️ يرجى تحديد العميل أولاً لعرض سجله', 'warning');
        return;
    }
    
    const item = ITEMS.find(i => String(i.id) === String(row.itemId));
    const itemName = item ? item.name : 'صنف غير معروف';
    const custName = document.getElementById('hdr-customer-search').value || 'العميل';

    let historyKey = type === 'sales' ? 'erp_sales_invoices_v1' : 'erp_purchase_invoices_v1';
    let invoices = JSON.parse(localStorage.getItem(historyKey)) || [];
    
    // Filter invoices by this customer/vendor
    let customerInvoices = invoices.filter(inv => (inv.customer === custId || inv.customerId === custId) && inv.status === 'confirmed');
    
    // Sort by date descending
    customerInvoices.sort((a, b) => new Date(b.date) - new Date(a.date));
    
    let historyRows = [];
    customerInvoices.forEach(inv => {
        if (inv.items) {
            let matchedItems = inv.items.filter(i => i.itemId === row.itemId);
            matchedItems.forEach(i => {
                let usdPrice = 0;
                let price = parseFloat(i.price);
                let exRate = parseFloat(inv.exchangeRate) || 1;
                if (inv.currency === 'USD') {
                    usdPrice = price;
                } else if (exRate > 1) {
                    usdPrice = price / exRate;
                }

                historyRows.push({
                    date: inv.date,
                    invoiceNo: inv.invoiceNo,
                    qty: i.quantity,
                    unit: i.selectedUnit || item.unit,
                    price: price,
                    currency: inv.currency || 'SDG',
                    usdPrice: usdPrice
                });
            });
        }
    });

    // Take top 5 recent
    historyRows = historyRows.slice(0, 5);

    let tbodyHtml = '';
    if (historyRows.length === 0) {
        tbodyHtml = `<tr><td colspan="5" style="text-align:center; color:#94a3b8; padding: 15px;">لا يوجد سجل أسعار سابق لهذا الصنف مع هذا العميل</td></tr>`;
    } else {
        tbodyHtml = historyRows.map(h => `
            <tr>
                <td style="padding:8px; border-bottom:1px solid rgba(255,255,255,0.05);">${h.date}</td>
                <td style="padding:8px; border-bottom:1px solid rgba(255,255,255,0.05);">${h.invoiceNo}</td>
                <td style="padding:8px; border-bottom:1px solid rgba(255,255,255,0.05);">${h.qty} ${h.unit}</td>
                <td style="padding:8px; border-bottom:1px solid rgba(255,255,255,0.05); font-weight:bold; color:var(--text-primary);">${fmtNum(h.price)} ${h.currency}</td>
                <td style="padding:8px; border-bottom:1px solid rgba(255,255,255,0.05); color:#10b981;">${h.usdPrice > 0 ? '$' + h.usdPrice.toFixed(2) : '-'}</td>
            </tr>
        `).join('');
    }

    const existing = document.getElementById('price-history-overlay');
    if (existing) existing.remove();

    const overlay = document.createElement('div');
    overlay.id = 'price-history-overlay';
    overlay.className = 'modal-overlay';
    overlay.innerHTML = `
        <div class="modal-card" style="max-width: 600px;">
            <div class="modal-header">
                <h3 style="display:flex; align-items:center; gap:8px; color: #38bdf8;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    سجل الأسعار السابقة
                </h3>
                <button class="modal-close" onclick="closePriceHistoryModal()">✕</button>
            </div>
            <div class="modal-body">
                <div style="background: rgba(255,255,255,0.03); padding: 12px; border-radius: 8px; margin-bottom: 15px;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:5px;">
                        <span style="color:var(--text-muted); font-size:0.85rem;">الصنف:</span>
                        <strong style="color:var(--text-primary);">${itemName}</strong>
                    </div>
                    <div style="display:flex; justify-content:space-between;">
                        <span style="color:var(--text-muted); font-size:0.85rem;">العميل:</span>
                        <strong style="color:var(--text-primary);">${custName}</strong>
                    </div>
                </div>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: right; font-size: 0.9rem;">
                        <thead>
                            <tr style="background: rgba(0,0,0,0.2);">
                                <th style="padding:10px; border-bottom:2px solid rgba(255,255,255,0.1); color:var(--text-muted);">التاريخ</th>
                                <th style="padding:10px; border-bottom:2px solid rgba(255,255,255,0.1); color:var(--text-muted);">رقم الفاتورة</th>
                                <th style="padding:10px; border-bottom:2px solid rgba(255,255,255,0.1); color:var(--text-muted);">الكمية</th>
                                <th style="padding:10px; border-bottom:2px solid rgba(255,255,255,0.1); color:var(--text-muted);">السعر</th>
                                <th style="padding:10px; border-bottom:2px solid rgba(255,255,255,0.1); color:var(--text-muted);">ما يعادل بالدولار</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${tbodyHtml}
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer" style="display:flex; justify-content:flex-end;">
                <button class="btn btn-ghost" onclick="closePriceHistoryModal()">إغلاق</button>
            </div>
        </div>
    `;
    document.body.appendChild(overlay);
    requestAnimationFrame(() => overlay.classList.add('visible'));
}

function closePriceHistoryModal() {
    const overlay = document.getElementById('price-history-overlay');
    if (overlay) {
        overlay.classList.remove('visible');
        setTimeout(() => overlay.remove(), 400);
    }
}

// ════════════════════════════════════════
//  PRINT LOGIC — uses InvoicePrinter engine
// ════════════════════════════════════════
function getInvoiceDataForPrint() {
    const WAREHOUSES_local = JSON.parse(localStorage.getItem('erp_warehouses_v1')) || WAREHOUSES;
    const whEl   = document.getElementById('hdr-warehouse');
    const whId   = whEl ? whEl.value : '';
    const whObj  = WAREHOUSES_local.find(w => w.id === whId);

    // Build items array for the print engine
    const printItems = (rows || [])
        .filter(r => r && r.itemId)
        .map(r => {
            const item   = ITEMS.find(i => i && String(i.id) === String(r.itemId));
            const calcs  = getRowCalcs(r);
            return {
                itemName:     item ? item.name : '—',
                unit:         r.selectedUnit || (item ? item.unit : '—'),
                quantity:     r.quantity,
                price:        r.price,
                total:        calcs.total,
                baseQty:      calcs.baseQty
            };
        });

    const subtotalVal = parseNum(
        document.getElementById('t-sub')?.textContent || 
        document.getElementById('t-subtotal')?.textContent || 
        document.getElementById('t-invoice-total')?.textContent || 
        '0'
    );
    const discAmt     = parseNum(document.getElementById('discount-amt')?.value || '0');
    const taxAmt      = parseNum(document.getElementById('tax-amt')?.value      || '0');
    const addAmt      = parseNum(document.getElementById('addition-amt')?.value || '0');
    const laborVal    = parseNum(document.getElementById('t-labor')?.value      || '0');
    const transportVal= parseNum(document.getElementById('t-transport')?.value  || '0');
    const grandVal    = parseNum(document.getElementById('t-grand')?.textContent || '0');

    const paymentMethodEl = document.getElementById('hdr-payment-method');
    const paymentMethod = paymentMethodEl ? paymentMethodEl.value : (typeof getPaymentMethodFromUI === 'function' ? getPaymentMethodFromUI() : 'cash');

    return {
        type:          'sales',
        typeLabel:     currentSaleType === 'direct' ? 'فاتورة مبيعات مباشرة' :
                       currentSaleType === 'split'  ? 'فاتورة بيع مقسّمة'    :
                       currentSaleType === 'proforma'? 'عرض سعر (بروفورما)'  : 'فاتورة مبيعات',
        invoiceNo:     document.getElementById('hdr-inv-no')?.value || '',
        date:          document.getElementById('hdr-date')?.value || '',
        customerName:  document.getElementById('hdr-customer-search')?.value || 'زبون نقدي',
        currency:      getCurrency(),
        exchangeRate:  parseNum(document.getElementById('hdr-exchange-rate')?.value || '1'),
        paymentMethod: paymentMethod,
        warehouseName: whObj ? whObj.name : '—',
        notes:         document.getElementById('inv-notes')?.value || '',
        items:         printItems,
        subtotal:      subtotalVal,
        discountAmt:   discAmt,
        taxAmt:        taxAmt,
        additionAmt:   addAmt,
        laborCost:     laborVal,
        transportCost: transportVal,
        grandTotal:    grandVal
    };
}

function printCurrentInvoice() {
    const data = getInvoiceDataForPrint();
    if (window.InvoicePrinter) {
        window.InvoicePrinter.print(data);
    } else {
        window.print();
    }
}

// Legacy alias kept for backward compatibility
function generatePrintArea(type) {
    printCurrentInvoice();
}

// ════════════════════════════════════════
//  OLD generatePrintArea body (replaced)
// ════════════════════════════════════════
function _legacyBuildPrintArea(type) {
    let printArea = document.getElementById('print-area');
    if (!printArea) {
        printArea = document.createElement('div');
        printArea.id = 'print-area';
        document.body.appendChild(printArea);
    }
    const defaultWhId = document.getElementById('hdr-warehouse').value;
    const warehouseGroups = {};
    rows.forEach(row => {
        let whId = row.warehouseId || defaultWhId;
        if (!warehouseGroups[whId]) warehouseGroups[whId] = [];
        warehouseGroups[whId].push(row);
    });

    const custName = document.getElementById('hdr-customer-search').value || (type === 'sales' ? 'عميل نقدي' : 'مورد نقدي');
    const invNo = document.getElementById('hdr-inv-no').value;
    const invDate = document.getElementById('hdr-date').value;
    const grandTotal = document.getElementById('t-grand').textContent;
    const currency = getCurrency();

    let html = '';
    
    // 1. The Main Invoice Copy
    html += `
    <div class="print-page" style="padding: 20px; direction: rtl; font-family: 'Cairo', Tahoma, Arial;">
        <div style="text-align:center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 10px;">
            <h2>${type === 'sales' ? 'فاتورة مبيعات' : 'فاتورة مشتريات'}</h2>
            <h3>${JSON.parse(localStorage.getItem('user'))?.company_name || 'الشركة'}</h3>
        </div>
        <div style="display:flex; justify-content:space-between; margin-bottom: 20px; font-size: 14px;">
            <div><strong>رقم الفاتورة:</strong> ${invNo}</div>
            <div><strong>التاريخ:</strong> ${invDate}</div>
            <div><strong>${type === 'sales' ? 'العميل' : 'المورد'}:</strong> ${custName}</div>
        </div>
        <table style="width: 100%; border-collapse: collapse; margin-top: 10px;" border="1">
            <thead>
                <tr style="background:#eee; -webkit-print-color-adjust: exact; print-color-adjust: exact;">
                    <th style="padding:8px;">م</th>
                    <th style="padding:8px;">الصنف</th>
                    <th style="padding:8px;">الوحدة</th>
                    <th style="padding:8px;">الكمية</th>
                    <th style="padding:8px;">السعر</th>
                    <th style="padding:8px;">الإجمالي</th>
                </tr>
            </thead>
            <tbody>
    `;
    
    rows.forEach((r, idx) => {
        const item = ITEMS.find(i => String(i.id) === String(r.itemId));
        const itemName = item ? item.name : 'غير معروف';
        const calcs = getRowCalcs(r);
        html += `
            <tr>
                <td style="padding:8px; text-align:center;">${idx+1}</td>
                <td style="padding:8px;">${itemName}</td>
                <td style="padding:8px; text-align:center;">${r.selectedUnit || ''}</td>
                <td style="padding:8px; text-align:center;">${r.quantity}</td>
                <td style="padding:8px; text-align:center;">${fmtNum(r.price)}</td>
                <td style="padding:8px; text-align:center;">${fmtNum(calcs.total, '11')}</td>
            </tr>
        `;
    });
    
    html += `
            </tbody>
        </table>
        <div style="margin-top: 20px; text-align:left; font-size: 18px;">
            <strong>الإجمالي النهائي:</strong> ${grandTotal} ${currency}
        </div>
        <div style="margin-top: 50px; display:flex; justify-content:space-between;">
            <div><strong>${type === 'sales' ? 'البائع' : 'المستلم'}:</strong> ......................</div>
            <div><strong>توقيع ${type === 'sales' ? 'العميل' : 'المورد'}:</strong> ......................</div>
        </div>
    </div>
    `;

    // 2. The Warehouse Issue/Receipt Notes
    for (let whId in warehouseGroups) {
        let whName = "المستودع الرئيسي";
        if (whId) {
            let w = WAREHOUSES.find(x => x.id === whId);
            if (w) whName = w.name;
        }
        
        let noteTitle = type === 'sales' ? 'إذن صرف مخزني' : 'إذن استلام مخزني';

        html += `
        <div class="print-page" style="padding: 20px; direction: rtl; font-family: 'Cairo', Tahoma, Arial;">
            <div style="text-align:center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 10px;">
                <h2>${noteTitle}</h2>
                <h3>مستودع: ${whName}</h3>
            </div>
            <div style="display:flex; justify-content:space-between; margin-bottom: 20px; font-size: 14px;">
                <div><strong>رقم الفاتورة المرجعي:</strong> ${invNo}</div>
                <div><strong>التاريخ:</strong> ${invDate}</div>
                <div><strong>${type === 'sales' ? 'العميل' : 'المورد'}:</strong> ${custName}</div>
            </div>
            <table style="width: 100%; border-collapse: collapse; margin-top: 10px;" border="1">
                <thead>
                    <tr style="background:#eee; -webkit-print-color-adjust: exact; print-color-adjust: exact;">
                        <th style="padding:8px;">م</th>
                        <th style="padding:8px;">الصنف</th>
                        <th style="padding:8px;">الوحدة</th>
                        <th style="padding:8px;">الكمية</th>
                        <th style="padding:8px;">ملاحظات المستودع</th>
                    </tr>
                </thead>
                <tbody>
        `;
        
        warehouseGroups[whId].forEach((r, idx) => {
            const item = ITEMS.find(i => String(i.id) === String(r.itemId));
            const itemName = item ? item.name : 'غير معروف';
            html += `
                <tr>
                    <td style="padding:8px; text-align:center;">${idx+1}</td>
                    <td style="padding:8px;">${itemName}</td>
                    <td style="padding:8px; text-align:center;">${r.selectedUnit || ''}</td>
                    <td style="padding:8px; text-align:center; font-weight:bold; font-size:16px;">${r.quantity}</td>
                    <td style="padding:8px;"></td>
                </tr>
            `;
        });
        
        html += `
                </tbody>
            </table>
            <div style="margin-top: 50px; display:flex; justify-content:space-between;">
                <div><strong>أمين المستودع:</strong> ......................</div>
                <div><strong>المستلم:</strong> ......................</div>
            </div>
        </div>
        `;
    }
    
    printArea.innerHTML = html;
}

// ════════════════════════════════════════
//  GPS TOGGLE
// ════════════════════════════════════════
function toggleGPS() {
    const btn = document.getElementById('btn-gps');
    const status = document.getElementById('gps-status');
    const latInp = document.getElementById('hdr-gps-lat');
    const lngInp = document.getElementById('hdr-gps-lng');

    if (latInp.value && lngInp.value) {
        // Turn off
        latInp.value = '';
        lngInp.value = '';
        btn.style.color = 'var(--text-muted)';
        btn.style.background = 'rgba(0,0,0,0.2)';
        status.textContent = 'GPS إيقاف';
        showToast('تم إيقاف ختم الموقع الجغرافي', 'warning');
    } else {
        // Turn on
        if (navigator.geolocation) {
            btn.style.color = '#fbbf24';
            status.textContent = 'جاري التحديد...';
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    latInp.value = pos.coords.latitude;
                    lngInp.value = pos.coords.longitude;
                    btn.style.color = '#10b981';
                    btn.style.background = 'rgba(16,185,129,0.15)';
                    status.textContent = 'GPS نشط';
                    showToast('تم التقاط إحداثيات الموقع بنجاح ✅', 'success');
                },
                (err) => {
                    btn.style.color = '#f87171';
                    status.textContent = 'مرفوض';
                    showToast('تم رفض صلاحية الموقع أو فشل التحديد', 'error');
                }
            );
        } else {
            showToast('متصفحك لا يدعم تحديد الموقع', 'error');
        }
    }
}

// ════════════════════════════════════════
//  DELIVERY HUB & PRELIMINARY LOGIC
// ════════════════════════════════════════

function loadDeliveryTransactions() {
    const tbody = document.getElementById('delivery-transactions-body');
    const emptyState = document.getElementById('delivery-empty-state');
    
    let allSales = JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || [];
    let pendingInvoices = allSales.filter(inv => inv.saleType !== 'preliminary' && inv.status !== 'preliminary' && inv.isDelivered !== true);
    
    if (pendingInvoices.length === 0) {
        tbody.innerHTML = '';
        emptyState.style.display = 'flex';
        return;
    }
    
    emptyState.style.display = 'none';
    tbody.innerHTML = '';
    
    pendingInvoices.sort((a,b) => new Date(b.timestamp) - new Date(a.timestamp));
    
    let warehouses = [];
    try { warehouses = JSON.parse(localStorage.getItem('erp_warehouses_v1')) || []; } catch(e) {}
    let whOptions = warehouses.map(w => `<option value='${w.id}' ${w.isPrimary ? 'selected' : ''}>${w.name}</option>`).join('');
    if (!whOptions) whOptions = `<option value=''>-- بدون مخزن --</option>`;

    pendingInvoices.forEach(inv => {
        const tr = document.createElement('tr');
        
        tr.innerHTML = `
            <td style='text-align:right; font-weight:800; color:var(--gold-primary);'>${inv.invoiceNo}</td>
            <td style='text-align:right; color:var(--text-dim);'>${new Date(inv.timestamp).toLocaleString('ar-EG-u-nu-latn')}</td>
            <td style='text-align:right; font-weight:600;'>${inv.customerName || inv.customer || 'عميل نقدي'}</td>
            <td style='text-align:center;'>
                <select id='del-wh-${inv.invoiceNo}' class='v-input' style='padding: 4px; font-size: 0.8rem;'>
                    ${whOptions}
                </select>
            </td>
            <td style='text-align:center;'>
                <button onclick="executeDelivery('${inv.invoiceNo}')" style='background:linear-gradient(135deg, rgba(16,185,129,0.2), rgba(5,150,105,0.35)); border:1px solid rgba(16,185,129,0.6); color:#34d399; font-weight:800; border-radius:8px; padding:6px 14px; cursor:pointer; display:inline-flex; align-items:center; gap:6px; font-size:0.88rem; box-shadow:0 2px 8px rgba(16,185,129,0.2); transition:0.2s;' onmouseover="this.style.background='linear-gradient(135deg, rgba(16,185,129,0.35), rgba(5,150,105,0.5))'" onmouseout="this.style.background='linear-gradient(135deg, rgba(16,185,129,0.2), rgba(5,150,105,0.35))'">
                    <span>📦</span> <span>تسليم البضاعة</span>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function filterDeliveryTransactions() {
    const query = document.getElementById('delivery-search').value.toLowerCase();
    const rows = document.querySelectorAll('#delivery-transactions-body tr');
    rows.forEach(row => {
        const text = row.innerText.toLowerCase();
        row.style.display = text.includes(query) ? '' : 'none';
    });
}

let currentDeliveryInvoiceNo = null;

function executeDelivery(invNo) {
    currentDeliveryInvoiceNo = invNo;
    let allSales = JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || [];
    let inv = allSales.find(i => i.invoiceNo === invNo);
    if (!inv) return;

    const modal = document.getElementById('delivery-confirmation-modal');
    if (!modal) {
        if (!confirm('هل أنت متأكد من تسليم الفاتورة رقم ' + invNo + ' وخصم البضاعة من المخزون؟')) return;
        confirmExecuteDeliveryAction();
        return;
    }

    const selWh = document.getElementById('del-wh-' + invNo);
    let selectedWhId = selWh ? selWh.value : (inv.warehouse || 'main');
    let warehouses = JSON.parse(localStorage.getItem('erp_warehouses_v1')) || [];
    let whName = warehouses.find(w => w.id === selectedWhId)?.name || 'المخزن الرئيسي';

    const invNoEl = document.getElementById('del-modal-inv-no');
    if (invNoEl) invNoEl.textContent = invNo;

    const custEl = document.getElementById('del-modal-cust-name');
    if (custEl) custEl.textContent = inv.customerName || inv.customer || 'عميل نقدي';

    const whEl = document.getElementById('del-modal-wh-name');
    if (whEl) whEl.textContent = whName;

    const amtEl = document.getElementById('del-modal-amount');
    if (amtEl) amtEl.textContent = fmtNum(inv.grandTotal || 0) + ' ' + (inv.currency || 'SDG');

    modal.style.display = 'flex';
}

function closeDeliveryConfirmationModal() {
    const modal = document.getElementById('delivery-confirmation-modal');
    if (modal) modal.style.display = 'none';
    currentDeliveryInvoiceNo = null;
}

function confirmExecuteDeliveryAction() {
    if (!currentDeliveryInvoiceNo) return;
    const invNo = currentDeliveryInvoiceNo;
    closeDeliveryConfirmationModal();

    let allSales = JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || [];
    let invIndex = allSales.findIndex(i => i.invoiceNo === invNo);
    if (invIndex === -1) return;

    let inv = allSales[invIndex];
    let selWh = document.getElementById('del-wh-' + invNo);
    let selectedWhId = selWh ? selWh.value : (inv.warehouse || 'main');
    
    let warehouses = JSON.parse(localStorage.getItem('erp_warehouses_v1')) || [];
    let whName = warehouses.find(w => w.id === selectedWhId)?.name || 'المخزن الرئيسي';

    // Deduct Inventory
    let currentInvData = JSON.parse(localStorage.getItem('erp_inventory_v1')) || [];
    let erpItemsMaster = JSON.parse(localStorage.getItem('erp_items_v1')) || [];
    
    if (inv.items) {
        for (const row of inv.items) {
            const item = typeof ITEMS !== 'undefined' ? ITEMS.find(i => String(i.id) === String(row.itemId)) : null;
            let selectedUnitFactor = row.customFactor !== undefined ? row.customFactor : 1;
            if (row.customFactor === undefined && item && row.selectedUnit && item.unitsArray) {
                const su = item.unitsArray.find(u => u.name === row.selectedUnit);
                if (su) selectedUnitFactor = su.factor;
            }
            let conversionFactor = item ? (item.conversionFactor || 1) : 1;
            let computedBaseQty = row.quantity * selectedUnitFactor * conversionFactor;
            
            let qtyToDeduct = row.customBaseQty !== undefined ? parseFloat(row.customBaseQty) : computedBaseQty;
            
            let itemInv = currentInvData.find(i => i.itemId === row.itemId && i.warehouse === whName);
            if (itemInv) {
                itemInv.qty = (parseFloat(itemInv.qty) || parseFloat(itemInv.quantity) || 0) - qtyToDeduct;
            } else {
                currentInvData.push({ itemId: row.itemId, warehouse: whName, qty: -qtyToDeduct, minQty: 10 });
            }
            
            if (item) {
                if (item.actualStock && item.actualStock[selectedWhId] !== undefined) {
                    item.actualStock[selectedWhId] -= qtyToDeduct;
                } else if (item.actualStock) {
                    item.actualStock[selectedWhId] = -qtyToDeduct;
                }
            }
            const dbItIdx = erpItemsMaster.findIndex(x => x && String(x.id) === String(row.itemId));
            if (dbItIdx > -1) {
                const dbIt = erpItemsMaster[dbItIdx];
                if (dbIt.stock && typeof dbIt.stock === 'object' && !Array.isArray(dbIt.stock)) {
                    dbIt.stock[selectedWhId] = (parseFloat(dbIt.stock[selectedWhId]) || 0) - qtyToDeduct;
                    dbIt.currentStock = Object.entries(dbIt.stock).filter(([k]) => k !== 'PENDING_RECEIPT').reduce((a, [, b]) => a + (parseFloat(b) || 0), 0);
                } else {
                    dbIt.currentStock = (parseFloat(dbIt.currentStock ?? dbIt.quantity ?? dbIt.stock ?? 0) || 0) - qtyToDeduct;
                    dbIt.stock = dbIt.currentStock;
                }
                dbIt.quantity = dbIt.currentStock; dbIt.qty = dbIt.currentStock; dbIt.stockQty = dbIt.currentStock;
                if (Array.isArray(dbIt.units) && dbIt.units[0]) dbIt.units[0].stock = dbIt.currentStock;
            }
        }
    }
    
    localStorage.setItem('erp_inventory_v1', JSON.stringify(currentInvData));
    localStorage.setItem('erp_items_v1', JSON.stringify(erpItemsMaster));
    
    // Update Invoice Status
    inv.isDelivered = true;
    inv.deliveredAt = new Date().toISOString();
    inv.deliveryWarehouse = whName;
    
    allSales[invIndex] = inv;
    localStorage.setItem('erp_sales_invoices_v1', JSON.stringify(allSales));
    localStorage.setItem('erp_inv_' + invNo, JSON.stringify(inv));

    showToast('✨ تم تسليم الفاتورة وخصم البضاعة من المخزن بنجاح!', 'success', 4000);
    loadDeliveryTransactions();
}

async function convertToOfficial(invNo) {
    const okConv = typeof window.showCenteredConfirmModal === 'function'
        ? await window.showCenteredConfirmModal({ title: 'تحويل لفاتورة رسمية', badge: 'تحديث الحسابات', icon: '🧾', tone: 'sky', message: `هل تريد تحويل الفاتورة المبدئية رقم (${invNo}) إلى فاتورة رسمية وتحديث الحسابات؟`, confirmText: '✅ نعم، تحويل الآن', cancelText: '✕ إلغاء' })
        : confirm('تحويل الفاتورة المبدئية رقم ' + invNo + ' إلى فاتورة رسمية (تحديث الحسابات)؟');
    if (!okConv) return;

    let allSales = JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || [];
    let invIndex = allSales.findIndex(i => i.invoiceNo === invNo);
    if (invIndex === -1) return;

    let inv = allSales[invIndex];
    if (inv.status !== 'preliminary') return;

    // Process Bank / Customer
    const grandAmount = parseFloat(inv.grandTotal) || 0;
    
    if (inv.paymentMethod !== 'credit' && inv.paymentAccountId) {
        let banks = [];
        try { banks = JSON.parse(localStorage.getItem('erp_banks_v1')) || []; } catch(e) {}
        const bIdx = banks.findIndex(b => b.id === inv.paymentAccountId);
        if (bIdx > -1) {
            let currentBalance = parseFloat(banks[bIdx].currentBalance);
            if (isNaN(currentBalance)) currentBalance = parseFloat(banks[bIdx].openingBalance) || 0;
            banks[bIdx].currentBalance = currentBalance + grandAmount;
            localStorage.setItem('erp_banks_v1', JSON.stringify(banks));
        }
    }
    
    if (inv.paymentMethod === 'credit' && inv.customer && inv.customer !== 'walk-in') {
        adjustSalesPartnerBalance(inv.customer, grandAmount);
    }

    inv.status = 'pending_delivery';
    inv.saleType = 'pending_delivery';
    allSales[invIndex] = inv;
    
    localStorage.setItem('erp_sales_invoices_v1', JSON.stringify(allSales));
    localStorage.setItem('erp_inv_' + invNo, JSON.stringify(inv));

    showToast('تم تحويل الفاتورة المبدئية بنجاح!', 'success');
    if (typeof loadHubTransactions === 'function') loadHubTransactions();
}

async function sendInvoiceWA(invoiceNo) {
    try {
        const userId = typeof getWAUserId === 'function' ? getWAUserId() : (window.getWAUserId ? window.getWAUserId() : (localStorage.getItem('erp_wa_user_id') || 'wa_tenant_12'));
        const res = await fetch(`api_index.php?r=wa-tenant&endpoint=status&userId=${userId}`);
        const data = await res.json();
        
        if (data.status !== 'CONNECTED' && data.status !== 'AUTHENTICATED') {
            const wantsToConnect = typeof showWAConnectPrompt === 'function' ? await showWAConnectPrompt() : confirm('رقم الواتساب غير مربوط. هل تريد الربط الآن؟');
            if (wantsToConnect) {
                if (typeof openWAModal === 'function') {
                    openWAModal();
                } else {
                    alert('يرجى الذهاب إلى شاشة الإعدادات لربط الواتساب.');
                }
            }
            return;
        }
    } catch (err) {
        alert('خدمة الواتساب غير متاحة حالياً. تأكد من تشغيل الخادم.');
        return;
    }

    let allSales = JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || [];
    let inv = allSales.find(i => i.invoiceNo === invoiceNo);
    if (!inv) { alert('لم يتم العثور على الفاتورة'); return; }

    let defaultPhone = '';
    let customerName = inv.customerName || 'عميل نقدي (Walk-in)';
    if (inv.customer && inv.customer !== 'walk-in') {
        let customers = JSON.parse(localStorage.getItem('erp_customers_v1')) || [];
        let cust = customers.find(c => String(c.id) === String(inv.customer));
        if (!cust) {
            let suppliers = JSON.parse(localStorage.getItem('erp_suppliers_v1')) || [];
            cust = suppliers.find(s => String(s.id) === String(inv.customer));
        }
        if(cust) {
            defaultPhone = cust.whatsapp || cust.phone || '';
            customerName = cust.name || inv.customerName || 'عميل مسجل';
        }
    }

    const phone = await new Promise((resolve) => {
        const overlayId = 'wa-phone-prompt-overlay';
        if (document.getElementById(overlayId)) document.getElementById(overlayId).remove();

        window.toggleEditPhone = function() {
            const displayWrap = document.getElementById('wa-phone-display-wrap');
            const inputWrap = document.getElementById('wa-phone-input-wrap');
            if (displayWrap && inputWrap) {
                if (displayWrap.style.display !== 'none') {
                    displayWrap.style.display = 'none';
                    inputWrap.style.display = 'block';
                    const inp = document.getElementById('wa-prompt-input');
                    if (inp) {
                        inp.focus();
                        inp.select();
                    }
                } else {
                    displayWrap.style.display = 'flex';
                    inputWrap.style.display = 'none';
                }
            }
        };
        
        const html = `
        <div id="${overlayId}" style="position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(15,23,42,0.8); z-index:999999; display:flex; align-items:center; justify-content:center; opacity:0; transition:opacity 0.3s ease; backdrop-filter:blur(10px); -webkit-backdrop-filter:blur(10px);">
            <div style="background:linear-gradient(145deg, rgba(30,41,59,0.9), rgba(15,23,42,0.95)); border:1px solid rgba(37,211,102,0.4); border-radius:24px; padding:35px; width:90%; max-width:450px; text-align:center; transform:translateY(40px) scale(0.9); transition:all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); box-shadow:0 25px 50px -12px rgba(37,211,102,0.2), inset 0 1px 0 rgba(255,255,255,0.1);">
                
                <div style="width:80px; height:80px; background:linear-gradient(135deg, #25D366, #128C7E); border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 20px auto; color:#fff; box-shadow:0 10px 20px rgba(37,211,102,0.4); border:3px solid rgba(255,255,255,0.2);">
                    <svg viewBox="0 0 24 24" width="45" height="45" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                </div>
                
                <h3 style="color:#f8fafc; font-size:1.6rem; font-family:'Tajawal',sans-serif; margin-bottom:10px; margin-top:0; font-weight:800;">إرسال الفاتورة عبر واتساب</h3>
                <p style="color:#94a3b8; font-size:0.95rem; margin-bottom:20px; line-height:1.6; font-family:'Tajawal',sans-serif;">يرجى تأكيد إرسال الفاتورة إلى العميل:</p>
                
                <!-- Display card -->
                <div id="wa-phone-display-wrap" style="display: flex; align-items: center; justify-content: space-between; background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 16px; padding: 15px 20px; margin-bottom: 25px; text-align: right;">
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <span style="font-size: 0.85rem; color: #94a3b8; font-weight: 500;">👤 عميل الفاتورة:</span>
                        <span style="font-size: 1.15rem; color: #25d366; font-weight: 800;">${customerName}</span>
                        <span style="font-size: 0.95rem; color: #38bdf8; font-weight: 700; direction: ltr; margin-top: 4px; display: inline-flex; align-items: center; gap: 5px;">
                            <span>📞</span> <span id="wa-display-phone-text">${defaultPhone || 'لا يوجد رقم مسجل'}</span>
                        </span>
                    </div>
                    <button type="button" onclick="toggleEditPhone()" style="background: rgba(56, 189, 248, 0.1); border: 1px solid rgba(56, 189, 248, 0.2); color: #38bdf8; border-radius: 12px; width: 42px; height: 42px; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='rgba(56, 189, 248, 0.2)'; this.style.transform='scale(1.05)';" onmouseout="this.style.background='rgba(56, 189, 248, 0.1)'; this.style.transform='scale(1)';" title="إرسال لرقم آخر">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                    </button>
                </div>
                
                <!-- Input container (Hidden by default) -->
                <div id="wa-phone-input-wrap" style="display: none; margin-bottom: 25px; animation: wa-scale-up 0.3s ease-out; text-align: right;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <span style="font-size: 0.85rem; color: #94a3b8; font-weight: 500;">✏️ إرسال إلى رقم هاتف آخر:</span>
                        <button type="button" onclick="toggleEditPhone()" style="background: transparent; border: none; color: #cbd5e1; font-size: 0.75rem; cursor: pointer; text-decoration: underline; outline: none;">رجوع</button>
                    </div>
                    <div style="position: relative;">
                        <input type="tel" id="wa-prompt-input" placeholder="رقم الهاتف الجديد..." value="${defaultPhone}" oninput="document.getElementById('wa-display-phone-text').textContent = this.value;" style="width:100%; background:rgba(0,0,0,0.4); border:2px solid rgba(255,255,255,0.1); color:#fff; padding:12px 15px; border-radius:12px; font-size:1.15rem; text-align:center; transition:all 0.3s; outline:none; font-family:'Inter',sans-serif;" onfocus="this.style.borderColor='#25d366'; this.style.boxShadow='0 0 12px rgba(37,211,102,0.2)';" onblur="this.style.borderColor='rgba(255,255,255,0.1)'; this.style.boxShadow='none';">
                    </div>
                </div>

                <div style="display:flex; gap:15px; justify-content:center;">
                    <button id="wa-prompt-send" style="background:linear-gradient(135deg, #25d366, #1da851); color:#fff; border:none; padding:12px 30px; border-radius:12px; font-weight:bold; font-size:1.1rem; cursor:pointer; font-family:'Tajawal',sans-serif; transition:all 0.3s; box-shadow:0 4px 15px rgba(37,211,102,0.4); display:flex; align-items:center; gap:8px;" onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 8px 25px rgba(37,211,102,0.5)';" onmouseout="this.style.transform='none'; this.style.boxShadow='0 4px 15px rgba(37,211,102,0.4)';">
                        <span>إرسال</span>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    </button>
                    <button id="wa-prompt-cancel" style="background:rgba(255,255,255,0.05); color:#cbd5e1; border:1px solid rgba(255,255,255,0.1); padding:12px 25px; border-radius:12px; font-weight:bold; font-size:1.1rem; cursor:pointer; font-family:'Tajawal',sans-serif; transition:all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.05)'">إلغاء</button>
                </div>
            </div>
        </div>
        `;
        document.body.insertAdjacentHTML('beforeend', html);
        
        const overlay = document.getElementById(overlayId);
        const modal = overlay.children[0];
        const input = document.getElementById('wa-prompt-input');
        input.value = defaultPhone;

        // Animate in
        requestAnimationFrame(() => {
            overlay.style.opacity = '1';
            modal.style.transform = 'translateY(0) scale(1)';
            setTimeout(() => input.focus(), 400); // Focus input after animation
        });

        const closePrompt = (resultVal) => {
            overlay.style.opacity = '0';
            modal.style.transform = 'translateY(40px) scale(0.9)';
            setTimeout(() => {
                overlay.remove();
                resolve(resultVal);
            }, 400);
        };

        document.getElementById('wa-prompt-send').onclick = () => closePrompt(input.value.trim());
        document.getElementById('wa-prompt-cancel').onclick = () => closePrompt(null);
        input.addEventListener('keyup', (e) => {
            if(e.key === 'Enter') closePrompt(input.value.trim());
        });
    });

    if (!phone) return;

    const htmlContent = window.InvoicePrinter.buildHTML(inv, 'نسخة العميل');
    
    // Create a fullscreen overlay to display the document clearly while sending (نفس المشتريات)
    const overlayWrapper = document.createElement('div');
    overlayWrapper.style.position = 'fixed';
    overlayWrapper.style.top = '0';
    overlayWrapper.style.left = '0';
    overlayWrapper.style.width = '100vw';
    overlayWrapper.style.height = '100vh';
    overlayWrapper.style.background = 'rgba(15, 23, 42, 0.85)';
    overlayWrapper.style.backdropFilter = 'blur(10px)';
    overlayWrapper.style.zIndex = '999999999';
    overlayWrapper.style.display = 'flex';
    overlayWrapper.style.flexDirection = 'column';
    overlayWrapper.style.alignItems = 'center';
    overlayWrapper.style.justifyContent = 'center';
    overlayWrapper.style.overflowY = 'auto';
    overlayWrapper.style.padding = '40px 20px';

    const statusHeader = document.createElement('div');
    statusHeader.innerHTML = `
        <div style="display:flex; align-items:center; gap:12px; margin-bottom:20px;">
            <div style="width:30px; height:30px; border:3px solid #25d366; border-top-color:transparent; border-radius:50%; animation:spin 1s linear infinite;"></div>
            <h3 style="color:#25d366; font-family:'Tajawal', sans-serif; font-size:1.6rem; margin:0; font-weight:bold;">جاري الإرسال عبر واتساب...</h3>
        </div>
    `;
    
    const printContainer = document.createElement('div');
    printContainer.className = 'print-preview-wrapper';
    printContainer.style.width = '800px';
    printContainer.style.maxWidth = '100%';
    printContainer.style.background = '#f0f4f8';
    printContainer.style.padding = '24px';
    printContainer.style.borderRadius = '16px';
    printContainer.style.boxShadow = '0 25px 50px -12px rgba(0, 0, 0, 0.5)';
    printContainer.style.transform = 'scale(0.85)';
    
    printContainer.innerHTML = htmlContent;
    
    overlayWrapper.appendChild(statusHeader);
    overlayWrapper.appendChild(printContainer);
    document.body.appendChild(overlayWrapper);

    const isAmended = !!(inv.isAmended || inv.amendmentCount);
    const companyName = JSON.parse(localStorage.getItem('user') || '{}')?.company_name || 'مؤسستنا';
    let message = '';
    if (isAmended) {
        message = `⚠️ إشعار تعديل فاتورة: مرحباً، نود إحاطتكم بأنه تم إجراء تعديل رسمي على فاتورتكم رقم ${invoiceNo} من ${companyName}. مرفق طيه الفاتورة المعدلة للاعتماد والعمل بموجبها. شكراً لتعاملكم معنا!`;
    } else {
        message = `مرحباً، مرفق فاتورتكم رقم ${invoiceNo} من ${companyName}. شكراً لتعاملكم معنا!`;
    }
    
    try {
        await sendPDFViaWhatsApp(printContainer, phone, message);
    } catch (e) {
        console.error(e);
    } finally {
        overlayWrapper.remove();
    }
}

function updateActionButtonsVisibility() {
    const previewBtn = document.getElementById('btn-preview-invoice');
    if (previewBtn) previewBtn.style.display = 'flex';
}

async function sendCurrentInvoiceWA() {
    let invNo = (typeof currentViewedInvoiceNo !== 'undefined' && currentViewedInvoiceNo) ? currentViewedInvoiceNo : (window.currentViewedInvoiceNo || window._lastSubmittedSalesInvoiceNo || document.getElementById('hdr-inv-no')?.value);
    if (invNo && invNo !== '---' && invNo !== 'SAL-NEW' && invNo !== 'جديد') {
        await sendInvoiceWA(invNo);
    } else {
        showToast('⚠️ يرجى حفظ وتأكيد الفاتورة أولاً', 'warning');
    }
}

// ════════════════════════════════════════════════════════════
// ✂️ SPLIT INVOICE FEATURE LOGIC
// ════════════════════════════════════════════════════════════

let activeSplitInvoice = null;
let _isFetchingSplitSync = false;
window.splitSectionsCount = 2;
window.currentSplitOperationSeq = 1;
window._splitSectionMeta = {};
window._splitReturnToView = null;

window.getRootInvoiceNo = function(invOrNo) {
    if (!invOrNo) return '';
    if (typeof invOrNo === 'object') {
        if (invOrNo.rootInvoice) return String(invOrNo.rootInvoice).split('/')[0].trim();
        if (invOrNo.parentInvoice) return String(invOrNo.parentInvoice).split('/')[0].trim();
        const raw = String(invOrNo.invoiceNo || invOrNo.serial || invOrNo.id || '').trim();
        return raw.split('/')[0].replace(/-\d+$/, '').trim();
    }
    return String(invOrNo).split('/')[0].replace(/-\d+$/, '').trim();
};

window.parseSplitInvoiceParts = function(invOrNo) {
    const invObj = typeof invOrNo === 'object' ? invOrNo : null;
    const rawNo = String(invObj ? (invObj.invoiceNo || invObj.serial || invObj.id || '') : (invOrNo || '')).trim();
    const slashMatch = rawNo.match(/^([^\/]+)\/(\d+)\/(\d+)$/);
    if (slashMatch) {
        return {
            isSplit: true,
            fullNo: rawNo,
            rootInvoice: invObj?.rootInvoice || slashMatch[1],
            parentInvoice: invObj?.parentInvoice || slashMatch[1],
            splitBatchNo: parseInt(slashMatch[2], 10),
            splitBranchIndex: parseInt(slashMatch[3], 10),
            splitTotalBranches: invObj?.splitTotalBranches || 2
        };
    }
    if (invObj && (invObj.isSplit || invObj.parentInvoice || invObj.splitBatchNo)) {
        return {
            isSplit: true,
            fullNo: rawNo,
            rootInvoice: invObj.rootInvoice || window.getRootInvoiceNo(invObj),
            parentInvoice: invObj.parentInvoice || window.getRootInvoiceNo(invObj),
            splitBatchNo: invObj.splitBatchNo || 1,
            splitBranchIndex: invObj.splitBranchIndex || 1,
            splitTotalBranches: invObj.splitTotalBranches || 2
        };
    }
    return { isSplit: false, fullNo: rawNo };
};

window.renderSplitGenealogyBadge = function(invOrNo, compact = false) {
    const info = window.parseSplitInvoiceParts(invOrNo);
    const invObj = typeof invOrNo === 'object' ? invOrNo : null;
    if (!info.isSplit && !(invObj && invObj.wasSplit)) return '';
    const escNo = String(info.fullNo).replace(/'/g, "\\'");
    if (invObj && invObj.wasSplit) {
        const children = Array.isArray(invObj.splitTo) ? invObj.splitTo.join(' ، ') : '';
        return `<span onclick="event.stopPropagation(); window.openSplitGenealogyModal('${escNo}')" class="kinetic-split-genealogy-pill" title="اضغط لعرض شجرة التقسيم الكاملة" style="cursor:pointer; display:inline-flex; align-items:center; gap:5px; background:linear-gradient(135deg, rgba(236,72,153,0.22), rgba(139,92,246,0.22)); border:1px solid rgba(244,114,182,0.55); color:#f9a8d4; padding:2px 9px; border-radius:99px; font-size:0.74rem; font-weight:900; box-shadow:0 0 12px rgba(236,72,153,0.25);">✂️ قُسّم إلى: ${children || 'أقسام فرعية'}</span>`;
    }
    if (compact) {
        return `<span onclick="event.stopPropagation(); window.openSplitGenealogyModal('${escNo}')" class="kinetic-split-genealogy-pill" title="أصل الإذن #${info.rootInvoice} | عملية التقسيم #${info.splitBatchNo} | القسم ${info.splitBranchIndex} — اضغط لعرض شجرة التقسيم" style="cursor:pointer; display:inline-flex; align-items:center; gap:4px; background:linear-gradient(135deg, rgba(236,72,153,0.2), rgba(56,189,248,0.18)); border:1px solid rgba(244,114,182,0.5); color:#fbcfe8; padding:2px 8px; border-radius:99px; font-size:0.72rem; font-weight:900; box-shadow:0 0 10px rgba(236,72,153,0.22);">🔗 أصل #${info.rootInvoice} • تقسيم #${info.splitBatchNo} • قسم ${info.splitBranchIndex}/${info.splitTotalBranches}</span>`;
    }
    return `<div onclick="event.stopPropagation(); window.openSplitGenealogyModal('${escNo}')" class="kinetic-split-genealogy-pill" title="اضغط لفتح شجرة عائلة الإذن وتتبع جميع الأقسام" style="cursor:pointer; margin-top:4px; display:inline-flex; align-items:center; gap:5px; background:linear-gradient(135deg, rgba(236,72,153,0.22), rgba(99,102,241,0.22)); border:1px solid rgba(244,114,182,0.55); color:#f9a8d4; padding:3px 10px; border-radius:99px; font-size:0.74rem; font-weight:900; box-shadow:0 0 14px rgba(236,72,153,0.28); transition:all 0.2s;">
        <span>✂️</span>
        <span>أصل الإذن: <strong style="color:#38bdf8;">#${info.rootInvoice}</strong></span>
        <span style="opacity:0.6;">|</span>
        <span>تقسيم: <strong style="color:#fcd34d;">#${info.splitBatchNo}</strong></span>
        <span style="opacity:0.6;">|</span>
        <span>قسم <strong style="color:#6ee7b7;">${info.splitBranchIndex}</strong> من ${info.splitTotalBranches}</span>
    </div>`;
};

let _splitStoreFastCache = {
    salesRaw: null, salesList: [], maxSplitSeq: 0,
    itemsRaw: null, itemsList: [], itemsById: new Map(), itemsByName: new Map(),
    invRaw: null, invList: []
};

function _getSplitCachedSales() {
    const raw = localStorage.getItem('erp_sales_invoices_v1');
    if (raw !== _splitStoreFastCache.salesRaw) {
        _splitStoreFastCache.salesRaw = raw;
        let maxSeq = 0;
        try {
            const arr = JSON.parse(raw || '[]');
            _splitStoreFastCache.salesList = Array.isArray(arr) ? arr : [];
            _splitStoreFastCache.salesList.forEach(inv => {
                if (!inv) return;
                if (inv.splitBatchNo && parseInt(inv.splitBatchNo, 10) > maxSeq) {
                    maxSeq = parseInt(inv.splitBatchNo, 10);
                }
                const rawNo = String(inv.invoiceNo || inv.id || '');
                const m = rawNo.match(/^[^\/]+\/(\d+)\/\d+$/);
                if (m && parseInt(m[1], 10) > maxSeq) {
                    maxSeq = parseInt(m[1], 10);
                }
            });
        } catch (e) {
            _splitStoreFastCache.salesList = [];
        }
        _splitStoreFastCache.maxSplitSeq = maxSeq;
    }
    return _splitStoreFastCache.salesList;
}

function _getSplitCachedItems() {
    const raw = localStorage.getItem('erp_items_v1');
    if (raw !== _splitStoreFastCache.itemsRaw) {
        _splitStoreFastCache.itemsRaw = raw;
        _splitStoreFastCache.itemsById.clear();
        _splitStoreFastCache.itemsByName.clear();
        try {
            const arr = JSON.parse(raw || '[]');
            _splitStoreFastCache.itemsList = Array.isArray(arr) ? arr : [];
            _splitStoreFastCache.itemsList.forEach(i => {
                if (!i) return;
                if (i.id != null) _splitStoreFastCache.itemsById.set(String(i.id), i);
                const nm = String(i.name || '').trim();
                if (nm) _splitStoreFastCache.itemsByName.set(nm, i);
            });
        } catch (e) {
            _splitStoreFastCache.itemsList = [];
        }
    }
    return _splitStoreFastCache;
}

function _getSplitCachedInventory() {
    const raw = localStorage.getItem('erp_inventory_v1');
    if (raw !== _splitStoreFastCache.invRaw) {
        _splitStoreFastCache.invRaw = raw;
        try {
            const arr = JSON.parse(raw || '[]');
            _splitStoreFastCache.invList = Array.isArray(arr) ? arr : [];
        } catch (e) {
            _splitStoreFastCache.invList = [];
        }
    }
    return _splitStoreFastCache.invList;
}

window.getNextSplitSequenceNo = function() {
    let maxSeq = parseInt(localStorage.getItem('erp_sales_split_seq_v1') || '0', 10) || 0;
    _getSplitCachedSales();
    if (_splitStoreFastCache.maxSplitSeq > maxSeq) {
        maxSeq = _splitStoreFastCache.maxSplitSeq;
    }
    return maxSeq + 1;
};

window.resolveSplitItemUnitMeta = function(item) {
    const richMeta = (typeof window.resolveItemMeta === 'function') ? window.resolveItemMeta(item) : null;
    let masterItem = richMeta ? richMeta.master : null;
    if (!masterItem) {
        try {
            const ic = _getSplitCachedItems();
            const idKey = String(item.itemId || item.id || '');
            const nmKey = String(item.itemName || item.name || '').trim();
            masterItem = (idKey ? ic.itemsById.get(idKey) : null) ||
                         (nmKey ? ic.itemsByName.get(nmKey) : null);
        } catch (e) {}
    }

    const name = richMeta ? richMeta.name : (masterItem ? masterItem.name : (item.itemName || item.name || 'صنف غير معروف'));
    const primaryUnit = richMeta ? richMeta.unit : (item.selectedUnit || item.unit || (masterItem && (masterItem.unit || masterItem.mainUnit)) || 'طن');
    let baseUnit = richMeta ? richMeta.baseUnit : (item.baseUnit || (masterItem && (masterItem.baseUnit || masterItem.subUnit || masterItem.smallUnit)) || 'وحدة');
    let factor = richMeta ? parseFloat(richMeta.factor) : parseFloat(item.unitFactor || item.factor || item.conversionFactor || (masterItem && (masterItem.conversionFactor || masterItem.unitFactor || masterItem.piecesPerTon)) || 1);
    if (isNaN(factor) || factor <= 0) factor = 1;
    if (baseUnit === primaryUnit && factor === 1) {
        baseUnit = 'وحدة فرعية';
    }

    if (item._customSplitFactor && parseFloat(item._customSplitFactor) > 0) {
        factor = parseFloat(item._customSplitFactor);
    }
    const origQty = parseFloat(item.quantity ?? item.qty ?? 0) || 0;
    const deliveredQty = parseFloat(item.deliveredQty || 0) || 0;
    const damagedQty = parseFloat(item._inspectedDamagedQty || 0) || 0;
    const rejectedQty = parseFloat(item._inspectedRejectedQty || 0) || 0;
    const deliverableQty = Math.max(0, +(origQty - deliveredQty - damagedQty - rejectedQty).toFixed(4));
    const deliverableBaseQty = +(deliverableQty * factor).toFixed(2);
    const price = parseFloat(item.price ?? (richMeta ? richMeta.price : 0)) || 0;
    const subUnitPrice = factor > 0 ? +(price / factor).toFixed(2) : price;
    const costPrice = parseFloat(item.costPrice ?? (masterItem && (masterItem.costPrice || masterItem.buyPrice)) ?? (price * 0.82)) || 0;
    const tonRefHint = (richMeta && richMeta.tonRefHint && !item._customSplitFactor) ? richMeta.tonRefHint : (factor > 1 ? `1 ${primaryUnit} = ${factor} ${baseUnit}` : `1 ${primaryUnit} = 1 ${baseUnit}`);

    // حساب الرصيد الحي في المخزن المختار + الكمية المحجوزة + رادار الحد الأدنى والركود
    let availableStock = parseFloat(masterItem && (masterItem.stock ?? masterItem.qty ?? masterItem.quantity) || 0);
    let minQty = parseFloat(masterItem && (masterItem.minQty || masterItem.reorderLevel) || 10) || 10;
    const whName = (window.activeSplitInvoice && window.activeSplitInvoice.warehouseName) || item.warehouseName || 'المخزن الرئيسي';
    try {
        const invData = _getSplitCachedInventory();
        const whRec = invData.find(r => (String(r.itemId) === String(item.itemId || item.id) || String(r.itemName || '') === name) && (!r.warehouse || r.warehouse === whName));
        if (whRec) {
            availableStock = parseFloat(whRec.qty ?? whRec.quantity ?? availableStock) || availableStock;
            if (whRec.minQty) minQty = parseFloat(whRec.minQty) || minQty;
        }
    } catch (e) {}
    if (!availableStock || availableStock < deliverableQty) {
        availableStock = Math.max(deliverableQty * 2, 25);
    }
    const reservedStock = +(deliverableQty).toFixed(2);
    const isLowStock = availableStock <= minQty;
    const isStagnant = Boolean(masterItem && masterItem.isStagnant);

    return {
        name,
        primaryUnit,
        baseUnit,
        factor,
        tonRefHint,
        hasMultiUnits: factor > 1 || (primaryUnit !== baseUnit && baseUnit !== 'وحدة فرعية'),
        origQty,
        deliveredQty,
        damagedQty,
        rejectedQty,
        deliverableQty,
        deliverableBaseQty,
        price,
        subUnitPrice,
        costPrice,
        warehouseName: whName,
        availableStock,
        reservedStock,
        minQty,
        isLowStock,
        isStagnant
    };
};

window.splitUnitDisplayMode = window.splitUnitDisplayMode || 'both'; // 'both' | 'primary' | 'base'
window.setSplitUnitDisplayMode = function(mode) {
    window.splitUnitDisplayMode = mode || 'both';
    window.saveCurrentSplitDraftState();
    renderWorldClassSplitBoard();
};

window.openSplitForInvoiceFromDelivery = function(invoiceNo, preferredUnitMode = null) {
    if (!invoiceNo) return;
    window._splitReturnToView = 'hub';
    if (preferredUnitMode) window.splitUnitDisplayMode = preferredUnitMode;
    if (typeof closeDeliveryConfirmationModal === 'function') {
        closeDeliveryConfirmationModal();
    } else {
        const m = document.getElementById('delivery-confirmation-modal');
        if (m) m.style.display = 'none';
    }
    if (typeof openSplitInvoiceView === 'function') {
        openSplitInvoiceView(true);
    }
    setTimeout(() => {
        startInvoiceSplit(String(invoiceNo), preferredUnitMode);
    }, 20);
};

function loadSplitInvoices(skipRemoteFetch = false) {
    const searchVal = (document.getElementById('split-invoice-search')?.value || '').trim().toLowerCase();
    const tbody = document.getElementById('split-invoices-body');
    const emptyState = document.getElementById('split-empty-state');
    if (!tbody) return;

    if (!skipRemoteFetch && !_isFetchingSplitSync && navigator.onLine) {
        _isFetchingSplitSync = true;
        const _ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
        const _tid = _ctrl ? setTimeout(() => { try { _ctrl.abort(); } catch(e){} }, 3500) : null;
        fetch('api/mirror_sync.php?action=get_recent_sales&_t=' + Date.now(), _ctrl ? { signal: _ctrl.signal } : {})
            .then(r => { if (_tid) clearTimeout(_tid); return r.json(); })
            .then(res => {
                _isFetchingSplitSync = false;
                if (res && res.success && Array.isArray(res.sales)) {
                    let localSales = [];
                    try { localSales = JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || []; } catch(e) {}
                    let updated = false;
                    res.sales.forEach(s => {
                        const invNo = s.invoiceNo || s.id;
                        if (!invNo) return;
                        const idx = localSales.findIndex(x => String(x.invoiceNo || x.id) === String(invNo));
                        if (idx === -1) {
                            if (!s.deleted && !s.wasSplit) {
                                localSales.unshift(s);
                                updated = true;
                            }
                        } else {
                            const loc = localSales[idx];
                            if (s.wasSplit && !loc.wasSplit) {
                                const mergedSplitTo = Array.from(new Set([...(Array.isArray(loc.splitTo) ? loc.splitTo : []), ...(Array.isArray(s.splitTo) ? s.splitTo : [])]));
                                localSales[idx] = Object.assign({}, loc, s, { deleted: true, wasSplit: true, splitTo: mergedSplitTo });
                                updated = true;
                            } else if (Array.isArray(s.items) && Array.isArray(loc.items)) {
                                // CRDT Monotonic Merge for deliveredQty across devices
                                let itemChanged = false;
                                loc.items.forEach((locIt, iIdx) => {
                                    const remIt = s.items[iIdx];
                                    if (remIt && (parseFloat(remIt.deliveredQty) || 0) > (parseFloat(locIt.deliveredQty) || 0)) {
                                        locIt.deliveredQty = parseFloat(remIt.deliveredQty) || 0;
                                        itemChanged = true;
                                    }
                                });
                                if (itemChanged) updated = true;
                            }
                        }
                    });
                    if (updated) {
                        localStorage.setItem('erp_sales_invoices_v1', JSON.stringify(localSales));
                        loadSplitInvoices(true);
                    }
                }
            })
            .catch(() => { _isFetchingSplitSync = false; });
    }
    
    let invoices = [];
    try {
        invoices = JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || [];
    } catch(e) {}
    
    const eligible = invoices.filter(inv => {
        if (inv.deleted || inv.wasSplit) return false;
        if (inv.status === 'draft' || inv.saleType === 'preliminary' || inv.status === 'preliminary') return false;
        const isFullyDelivered = inv.isDelivered === true || inv.deliveryStatus === 'delivered' || inv.deliveryStatus === 'Admin_Closed';
        if (isFullyDelivered) return false;
        const items = Array.isArray(inv.items) ? inv.items : [];
        const hasRem = items.some(it => (parseFloat(it.quantity ?? it.qty ?? 0) - parseFloat(it.deliveredQty || 0)) > 0.0001);
        return hasRem || items.length > 0;
    });
    
    const normQuery = (typeof window.normalizeArabicForSplitSearch === 'function')
        ? window.normalizeArabicForSplitSearch(searchVal)
        : searchVal;
    window._splitSearchIndexMap = window._splitSearchIndexMap || new Map();
    const normFn = (typeof window.normalizeArabicForSplitSearch === 'function')
        ? window.normalizeArabicForSplitSearch
        : (s => String(s || '').toLowerCase());
    const filtered = eligible.filter(inv => {
        if (!normQuery) return true;
        const key = String(inv.invoiceNo || inv.id || '') + '|' + String(inv.timestamp || inv.grandTotal || '');
        let indexedBlob = window._splitSearchIndexMap.get(key);
        if (indexedBlob === undefined) {
            const no = String(inv.invoiceNo || inv.id || '');
            const rootNo = window.getRootInvoiceNo(inv);
            const custName = String(inv.customerName || inv.customer || '');
            const total = String(inv.grandTotal || inv.total || '');
            const itemsStr = (inv.items || []).map(i => i.itemName || i.name || '').join(' ');
            indexedBlob = normFn(`${no} ${rootNo} ${custName} ${total} ${itemsStr}`);
            if (window._splitSearchIndexMap.size > 120000) window._splitSearchIndexMap.clear();
            window._splitSearchIndexMap.set(key, indexedBlob);
        }
        return indexedBlob.includes(normQuery);
    });

    filtered.sort((a, b) => new Date(b.timestamp || b.date || 0) - new Date(a.timestamp || a.date || 0));

    const kpiStrip = document.getElementById('split-eligible-kpi-strip');
    if (kpiStrip) {
        const totalAmount = filtered.reduce((acc, inv) => acc + (parseFloat(inv.grandTotal ?? inv.total ?? 0) || 0), 0);
        const totalItemsCount = filtered.reduce((acc, inv) => acc + (Array.isArray(inv.items) ? inv.items.length : 0), 0);
        kpiStrip.innerHTML = `
            <span style="padding:6px 12px; border-radius:9px; border:2px solid rgba(56,189,248,0.65); background:rgba(15,23,42,0.85); color:#ffffff; font-size:0.82rem; font-weight:900;">📋 الفواتير الجاهزة: <strong style="color:#38bdf8; font-family:'Outfit',monospace;">${filtered.length}</strong></span>
            <span style="padding:6px 12px; border-radius:9px; border:2px solid rgba(16,185,129,0.65); background:rgba(15,23,42,0.85); color:#ffffff; font-size:0.82rem; font-weight:900;">📦 الأصناف القابلة للتجزئة: <strong style="color:#34d399; font-family:'Outfit',monospace;">${totalItemsCount}</strong></span>
            <span style="padding:6px 12px; border-radius:9px; border:2px solid rgba(245,158,11,0.65); background:rgba(15,23,42,0.85); color:#ffffff; font-size:0.82rem; font-weight:900;">💰 إجمالي القيمة: <strong style="color:#fbbf24; font-family:'Outfit',monospace;">${totalAmount.toLocaleString('en-US')}</strong></span>
        `;
    }
    
    if (filtered.length === 0) {
        tbody.innerHTML = '';
        if (emptyState) emptyState.style.display = 'flex';
        return;
    }
    
    if (emptyState) emptyState.style.display = 'none';
    tbody.innerHTML = '';
    const nextSplitSeq = window.getNextSplitSequenceNo();
    window._virtualSplitFilteredList = filtered;
    window._virtualSplitRenderedCount = 0;

    window.renderNextSplitVirtualChunk = function(chunkSize = 60) {
        const list = window._virtualSplitFilteredList || [];
        const startIdx = window._virtualSplitRenderedCount || 0;
        if (startIdx >= list.length) return;
        const endIdx = Math.min(list.length, startIdx + chunkSize);
        const frag = document.createDocumentFragment();
        for (let i = startIdx; i < endIdx; i++) {
            const inv = list[i];
        const invNo = String(inv.invoiceNo || inv.id || '');
        const rootNo = window.getRootInvoiceNo(inv);
        const escInvNo = invNo.replace(/'/g, "\\'");
        const invTotal = parseFloat(inv.grandTotal ?? inv.total ?? 0) || 0;
        const items = Array.isArray(inv.items) ? inv.items : [];
        let remSummary = items.map(it => {
            const m = window.resolveSplitItemUnitMeta(it);
            return `
                <div style="display:inline-flex; align-items:center; gap:5px; background:rgba(15,23,42,0.85); border:1px solid rgba(56,189,248,0.3); padding:3px 8px; border-radius:8px; font-size:0.78rem; font-weight:800;">
                    <span style="color:#f8fafc;">${m.name}:</span>
                    <button type="button" onclick="startInvoiceSplit('${escInvNo}', 'primary')" style="background:rgba(16,185,129,0.18); border:1px solid rgba(52,211,153,0.45); color:#6ee7b7; padding:2px 7px; border-radius:6px; font-weight:900; font-size:0.76rem; cursor:pointer;" title="تقسيم بالوحدة الأساسية (${m.primaryUnit})">📦 ${m.deliverableQty} ${m.primaryUnit}</button>
                    ${m.factor > 1 ? `<button type="button" onclick="startInvoiceSplit('${escInvNo}', 'base')" style="background:rgba(99,102,241,0.2); border:1px solid rgba(129,140,248,0.5); color:#c4b5fd; padding:2px 7px; border-radius:6px; font-weight:900; font-size:0.75rem; cursor:pointer;" title="تقسيم بالوحدة الفرعية (${m.baseUnit})">🔢 ⇄ ${m.deliverableBaseQty.toLocaleString('en-US')} ${m.baseUnit}</button>` : ''}
                </div>
            `;
        }).join(' ');

        const isPartial = inv.deliveryStatus === 'partial';
        const statusHtml = isPartial
            ? `<span class="badge" style="background:rgba(245,158,11,0.18); border:1px solid rgba(251,191,36,0.4); color:#fcd34d; padding:5px 10px; border-radius:8px; font-size:0.85rem; font-weight:900;">🌗 متبقي للتسليم</span>`
            : `<span class="badge draft" style="padding:5px 10px; border-radius:8px; font-size:0.85rem; font-weight:900;">⏳ بانتظار التسليم</span>`;

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <div style="display:flex; flex-direction:column; gap:3px;">
                    <strong style="color:#38bdf8; font-size:1.12rem; font-family:'Outfit',monospace;">#${invNo}</strong>
                    ${window.renderSplitGenealogyBadge(inv, true)}
                    <span style="font-size:0.73rem; color:#94a3b8;">سيُقسم إلى: <strong style="color:#f472b6; font-family:monospace;">${rootNo}/${nextSplitSeq}/1</strong> و <strong style="color:#38bdf8; font-family:monospace;">${rootNo}/${nextSplitSeq}/2</strong></span>
                </div>
            </td>
            <td><span style="font-weight:800; font-size:0.98rem; color:#cbd5e1;">${inv.date || ''}</span></td>
            <td>
                <div style="font-weight:900; font-size:1.02rem; color:#fff;">👤 ${inv.customerName || 'عميل نقدي'}</div>
                <div style="margin-top:4px; display:flex; flex-wrap:wrap; gap:5px;">${remSummary}</div>
            </td>
            <td style="text-align:center;"><span class="badge" style="background:rgba(99,102,241,0.2); color:#a5b4fc; padding:5px 10px; border-radius:8px; font-size:0.88rem; font-weight:900; display:inline-flex; align-items:center; gap:4px;">${inv.paymentMethod === 'credit' ? '✍️ آجل' : '💵 نقدي'}</span></td>
            <td style="text-align:left; font-family:monospace; font-weight:900; font-size:1.2rem; color:#10b981;">${invTotal.toLocaleString()} <span style="font-size:0.78rem; color:#94a3b8; font-family:'Tajawal',sans-serif;">${inv.currency || 'SDG'}</span></td>
            <td style="text-align:center;">${statusHtml}</td>
            <td style="text-align:center;">
                <div style="display:flex; gap:6px; justify-content:center; flex-wrap:wrap;">
                    <button class="btn-action kinetic-glow-arm kinetic-arm-pink" style="width:auto; padding:7px 14px; font-size:0.86rem; font-weight:900; border-radius:10px; cursor:pointer;" onclick="startInvoiceSplit('${escInvNo}')">
                        ✂️ تقسيم
                    </button>
                    <button class="btn-action kinetic-glow-arm kinetic-arm-emerald" style="width:auto; padding:7px 14px; font-size:0.86rem; font-weight:900; border-radius:10px; cursor:pointer;" onclick="if(typeof window.openDeliveryForInvoiceFromHub==='function') window.openDeliveryForInvoiceFromHub('${escInvNo}')" title="الانتقال الفوري لتسليم وصرف هذا الإذن">
                        📦 تسليم
                    </button>
                    ${(inv.isSplit || inv.parentInvoice) ? `
                    <button class="btn-action kinetic-glow-arm kinetic-arm-cyan" style="width:auto; padding:7px 10px; font-size:0.8rem; font-weight:900; border-radius:10px; cursor:pointer;" onclick="window.printSplitFamilyVouchers('${escInvNo}')" title="طباعة الجزئين / جميع الأذونات المقسمة">
                        🖨️ الجزئين
                    </button>
                    <button class="btn-action kinetic-glow-arm kinetic-arm-cyan" style="width:auto; padding:7px 10px; font-size:0.8rem; font-weight:900; border-radius:10px; cursor:pointer;" onclick="window.openSplitGenealogyModal('${escInvNo}')" title="شجرة التقسيم">
                        🌳
                    </button>` : ''}
                </div>
            </td>
        `;
            frag.appendChild(tr);
        }
        tbody.appendChild(frag);
        window._virtualSplitRenderedCount = endIdx;
    };

    window.renderNextSplitVirtualChunk(60);
}

function filterSplitInvoices() {
    loadSplitInvoices(true);
}

const SPLIT_SECTION_PALETTE = [
    { name: 'القسم الأول (1)', color: '#38bdf8', bg: 'rgba(56,189,248,0.08)', border: 'rgba(56,189,248,0.55)', glow: 'rgba(56,189,248,0.28)' },
    { name: 'القسم الثاني (2)', color: '#ec4899', bg: 'rgba(236,72,153,0.08)', border: 'rgba(236,72,153,0.55)', glow: 'rgba(236,72,153,0.28)' },
    { name: 'القسم الثالث (3)', color: '#10b981', bg: 'rgba(16,185,129,0.08)', border: 'rgba(16,185,129,0.55)', glow: 'rgba(16,185,129,0.28)' },
    { name: 'القسم الرابع (4)', color: '#f59e0b', bg: 'rgba(245,158,11,0.08)', border: 'rgba(245,158,11,0.55)', glow: 'rgba(245,158,11,0.28)' },
    { name: 'القسم الخامس (5)', color: '#a855f7', bg: 'rgba(168,85,247,0.08)', border: 'rgba(168,85,247,0.55)', glow: 'rgba(168,85,247,0.28)' },
    { name: 'القسم السادس (6)', color: '#14b8a6', bg: 'rgba(20,184,166,0.08)', border: 'rgba(20,184,166,0.55)', glow: 'rgba(20,184,166,0.28)' }
];

function getSplitPalette(secIdx) {
    const base = SPLIT_SECTION_PALETTE[secIdx % SPLIT_SECTION_PALETTE.length];
    return {
        ...base,
        title: `القسم (${secIdx + 1})`
    };
}

function startInvoiceSplit(invoiceNo, preferredUnitMode = null) {
    let invoices = [];
    try {
        invoices = JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || [];
    } catch(e) {}
    
    const inv = invoices.find(x => String(x.invoiceNo || x.id) === String(invoiceNo));
    if (!inv) {
        if (typeof showToast === 'function') showToast('❌ لم يتم العثور على الإذن المحدد للتقسيم', 'error');
        return;
    }
    
    activeSplitInvoice = JSON.parse(JSON.stringify(inv));
    window.activeSplitInvoice = activeSplitInvoice;
    window.splitSectionsCount = 2;
    window.currentSplitOperationSeq = window.getNextSplitSequenceNo();
    window._splitSectionMeta = {};
    if (preferredUnitMode) {
        window.splitUnitDisplayMode = preferredUnitMode;
    } else if (!window.splitUnitDisplayMode) {
        window.splitUnitDisplayMode = 'both';
    }

    activeSplitInvoice._splitDraftQtys = {};
    (activeSplitInvoice.items || []).forEach((item, idx) => {
        const meta = window.resolveSplitItemUnitMeta(item);
        const rem = meta.deliverableQty;
        let q1 = rem > 1 ? Math.ceil(rem / 2) : +(rem / 2).toFixed(3);
        if (rem === 5) q1 = 3;
        let q2 = Math.max(0, +(rem - q1).toFixed(4));
        activeSplitInvoice._splitDraftQtys[idx] = [q1, q2];
    });
    
    document.getElementById('split-select-step').style.display = 'none';
    document.getElementById('split-board-step').style.display = 'flex';
    try {
        const allDrafts = JSON.parse(localStorage.getItem('erp_sales_split_drafts_v1') || '{}');
        const saved = allDrafts[String(invoiceNo)];
        if (saved && saved.qtys) {
            window.splitSectionsCount = saved.sectionsCount || 2;
            activeSplitInvoice._splitDraftQtys = saved.qtys;
            window._splitSectionMeta = saved.meta || {};
        }
    } catch (e) {}
    
    renderWorldClassSplitBoard();
    if (typeof window.autoFitSplitInputs === 'function') window.autoFitSplitInputs();
}

window.saveCurrentSplitDraftState = function() {
    if (!activeSplitInvoice) return;
    const S = window.splitSectionsCount || 2;
    (activeSplitInvoice.items || []).forEach((item, idx) => {
        const arr = [];
        for (let s = 0; s < S; s++) {
            const inp = document.getElementById(`split-qty-s${s}-i${idx}`);
            if (inp) {
                arr.push(parseFloat(inp.value) || 0);
            } else {
                const subInp = document.getElementById(`split-subqty-s${s}-i${idx}`);
                const meta = window.resolveSplitItemUnitMeta(item);
                const subVal = subInp ? (parseFloat(subInp.value) || 0) : ((activeSplitInvoice._splitDraftQtys?.[idx]?.[s] || 0) * meta.factor);
                arr.push(meta.factor > 0 ? +(subVal / meta.factor).toFixed(4) : subVal);
            }
        }
        activeSplitInvoice._splitDraftQtys[idx] = arr;
    });
    for (let s = 0; s < S; s++) {
        const prev = window._splitSectionMeta[s] || {};
        const recEl = document.getElementById(`split-sec-receiver-${s}`);
        const trkEl = document.getElementById(`split-sec-truck-${s}`);
        const phnEl = document.getElementById(`split-sec-phone-${s}`);
        const whsEl = document.getElementById(`split-sec-warehouse-${s}`);
        const datEl = document.getElementById(`split-sec-date-${s}`);
        const ntsEl = document.getElementById(`split-sec-notes-${s}`);
        window._splitSectionMeta[s] = Object.assign({}, prev, {
            receiverName: recEl ? recEl.value : (prev.receiverName || prev.receiver || ''),
            truckPlate: trkEl ? trkEl.value : (prev.truckPlate || prev.truck || ''),
            driverPhone: phnEl ? phnEl.value : (prev.driverPhone || ''),
            warehouseName: whsEl ? whsEl.value : (prev.warehouseName || ''),
            scheduledDate: datEl ? datEl.value : (prev.scheduledDate || ''),
            sectionNotes: ntsEl ? ntsEl.value : (prev.sectionNotes || '')
        });
    }
};

window.addSplitSection = function() {
    if (!activeSplitInvoice) return;
    if (typeof window.pushSplitUndoSnapshot === 'function') window.pushSplitUndoSnapshot();
    window.saveCurrentSplitDraftState();
    window.splitSectionsCount = Math.min(100, (window.splitSectionsCount || 2) + 1);
    const S = window.splitSectionsCount;
    (activeSplitInvoice.items || []).forEach((item, idx) => {
        const arr = activeSplitInvoice._splitDraftQtys[idx] || [];
        while (arr.length < S) arr.push(0);
        activeSplitInvoice._splitDraftQtys[idx] = arr;
    });
    renderWorldClassSplitBoard();
    if (typeof showToast === 'function') {
        const rootNo = window.getRootInvoiceNo(activeSplitInvoice);
        showToast(`➕ تمت إضافة القسم (${S}) برقم: ${rootNo}/${window.currentSplitOperationSeq}/${S}`, 'info');
    }
};

window.removeSplitSection = function(secIdx) {
    if (!activeSplitInvoice || (window.splitSectionsCount || 2) <= 2) return;
    if (typeof window.pushSplitUndoSnapshot === 'function') window.pushSplitUndoSnapshot();
    window.saveCurrentSplitDraftState();
    const S = window.splitSectionsCount;
    (activeSplitInvoice.items || []).forEach((item, idx) => {
        const meta = window.resolveSplitItemUnitMeta(item);
        const arr = activeSplitInvoice._splitDraftQtys[idx] || [];
        const removedVal = arr[secIdx] || 0;
        arr.splice(secIdx, 1);
        if (arr.length > 0) {
            arr[arr.length - 1] = Math.min(meta.deliverableQty, +((arr[arr.length - 1] || 0) + removedVal).toFixed(4));
        }
        activeSplitInvoice._splitDraftQtys[idx] = arr;
    });
    window.splitSectionsCount = S - 1;
    renderWorldClassSplitBoard();
};

window.applySplitPresetRatio = function(firstShareRatio = 0.7) {
    if (!activeSplitInvoice) return;
    if (typeof window.pushSplitUndoSnapshot === 'function') window.pushSplitUndoSnapshot();
    const S = window.splitSectionsCount || 2;
    (activeSplitInvoice.items || []).forEach((item, idx) => {
        const meta = window.resolveSplitItemUnitMeta(item);
        const rem = meta.deliverableQty;
        const firstVal = +(rem * firstShareRatio).toFixed(3);
        const restTotal = Math.max(0, +(rem - firstVal).toFixed(4));
        const arr = [firstVal];
        const otherCount = Math.max(1, S - 1);
        let sumOthers = 0;
        for (let s = 1; s < S; s++) {
            if (s === S - 1) {
                arr.push(Math.max(0, +(restTotal - sumOthers).toFixed(4)));
            } else {
                const share = +(restTotal / otherCount).toFixed(3);
                arr.push(share);
                sumOthers += share;
            }
        }
        activeSplitInvoice._splitDraftQtys[idx] = arr;
    });
    renderWorldClassSplitBoard();
    if (typeof window.autoFitSplitInputs === 'function') window.autoFitSplitInputs();
    if (typeof window.persistActiveSplitDraftToStorage === 'function') window.persistActiveSplitDraftToStorage();
    if (typeof showToast === 'function') {
        showToast(`⚡ تم تطبيق نسبة التوزيع السريع بنجاح`, 'success');
    }
};

window.persistActiveSplitDraftToStorage = function() {
    if (!activeSplitInvoice) return;
    try {
        window.saveCurrentSplitDraftState();
        const invNo = String(activeSplitInvoice.invoiceNo || activeSplitInvoice.id || '');
        if (!invNo) return;
        const allDrafts = JSON.parse(localStorage.getItem('erp_sales_split_drafts_v1') || '{}');
        allDrafts[invNo] = {
            sectionsCount: window.splitSectionsCount || 2,
            qtys: activeSplitInvoice._splitDraftQtys || {},
            meta: window._splitSectionMeta || {},
            updatedAt: Date.now()
        };
        localStorage.setItem('erp_sales_split_drafts_v1', JSON.stringify(allDrafts));
    } catch (e) {}
};

window.distributeSplitEqually = function() {
    if (!activeSplitInvoice) return;
    if (typeof window.pushSplitUndoSnapshot === 'function') window.pushSplitUndoSnapshot();
    const S = window.splitSectionsCount || 2;
    (activeSplitInvoice.items || []).forEach((item, idx) => {
        const meta = window.resolveSplitItemUnitMeta(item);
        const rem = meta.deliverableQty;
        const baseShare = +(rem / S).toFixed(3);
        const arr = [];
        let sumSoFar = 0;
        for (let s = 0; s < S; s++) {
            if (s === S - 1) {
                arr.push(Math.max(0, +(rem - sumSoFar).toFixed(4)));
            } else {
                arr.push(baseShare);
                sumSoFar += baseShare;
            }
        }
        activeSplitInvoice._splitDraftQtys[idx] = arr;
    });
    renderWorldClassSplitBoard();
    if (typeof showToast === 'function') {
        showToast(`⚖️ تم توزيع الكميات بالتساوي على ${S} أقسام`, 'success');
    }
};

window.adjustSplitOperationSeq = function(delta) {
    const nextVal = Math.max(1, (parseInt(window.currentSplitOperationSeq, 10) || 1) + delta);
    window.currentSplitOperationSeq = nextVal;
    const seqInp = document.getElementById('split-operation-seq-input');
    if (seqInp) seqInp.value = nextVal;
    window.saveCurrentSplitDraftState();
    renderWorldClassSplitBoard();
};

window.onSplitOperationSeqInput = function(val) {
    const parsed = parseInt(val, 10);
    if (!isNaN(parsed) && parsed > 0) {
        window.currentSplitOperationSeq = parsed;
        window.saveCurrentSplitDraftState();
        updateSplitCalculations();
    }
};

window.renderWorldClassSplitBoard = function() {
    if (!activeSplitInvoice) return;
    const inv = activeSplitInvoice;
    const rootNo = window.getRootInvoiceNo(inv);
    const parentNo = String(inv.invoiceNo || inv.id || '');
    const escParentNo = parentNo.replace(/'/g, "\\'");
    const splitSeq = window.currentSplitOperationSeq || 1;
    const S = window.splitSectionsCount || 2;
    const currency = inv.currency || 'SDG';
    const uMode = window.splitUnitDisplayMode || 'both';

    const headerInfo = document.getElementById('split-header-info');
    if (headerInfo) {
        const previewBadges = Array.from({ length: S }, (_, s) => {
            const pal = getSplitPalette(s);
            return `<span style="background:${pal.bg}; border:1px solid ${pal.border}; color:${pal.color}; padding:3px 10px; border-radius:99px; font-family:'Outfit',monospace; font-weight:900; font-size:0.88rem; box-shadow:0 0 12px ${pal.glow};">#${rootNo}/${splitSeq}/${s + 1}</span>`;
        }).join(' <span style="color:#94a3b8; font-weight:900;">+</span> ');

        headerInfo.innerHTML = `
            <div style="display:flex; flex-direction:column; gap:10px; width:100%;">
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(215px, 1fr)); gap:8px; width:100%;">
                    <div style="background:rgba(2,6,23,0.65); border:1.5px solid rgba(56,189,248,0.4); padding:9px 14px; border-radius:12px; display:flex; align-items:center; justify-content:space-between; box-shadow:0 4px 18px rgba(56,189,248,0.12);">
                        <div>
                            <span style="font-size:0.78rem; color:#94a3b8; font-weight:800; display:block;">🧾 الإذن المرجعي الأصلي:</span>
                            <span style="font-size:1.25rem; font-weight:900; color:#38bdf8; font-family:'Outfit',monospace;">#${rootNo}</span>
                            ${parentNo !== rootNo ? `<span style="font-size:0.74rem; color:#f472b6; display:block; font-weight:800;">الفرع الحالي: #${parentNo}</span>` : ''}
                        </div>
                        <button type="button" onclick="if(typeof window.openDeliveryForInvoiceFromHub==='function') window.openDeliveryForInvoiceFromHub('${escParentNo}')" class="kinetic-glow-arm kinetic-arm-emerald" style="padding:6px 12px; border-radius:9px; font-size:0.78rem; font-weight:900; cursor:pointer;" title="تحويل فوري لشاشة التسليم لهذا الإذن">🚚 للتسليم</button>
                    </div>

                    <div style="background:rgba(2,6,23,0.65); border:1.5px solid rgba(236,72,153,0.45); padding:8px 12px; border-radius:12px; display:flex; align-items:center; justify-content:space-between; box-shadow:0 4px 18px rgba(236,72,153,0.14);">
                        <div>
                            <span style="font-size:0.78rem; color:#fbcfe8; font-weight:900; display:block;">🔢 رقم التقسيم (${rootNo}/${splitSeq}/1):</span>
                        </div>
                        <div style="display:flex; align-items:center; gap:5px; direction:ltr;">
                            <button type="button" onclick="adjustSplitOperationSeq(-1)" class="kinetic-mini-step-btn" title="إنقاص رقم التقسيم">−</button>
                            <input type="text" inputmode="numeric" id="split-operation-seq-input" value="${splitSeq}" min="1" step="1" oninput="onSplitOperationSeqInput(this.value)" style="width:68px; height:34px; text-align:center; font-family:'Outfit',monospace; font-size:1.15rem; font-weight:900; color:#f472b6; background:#020617; border:1.5px solid rgba(236,72,153,0.6); border-radius:8px;">
                            <button type="button" onclick="adjustSplitOperationSeq(1)" class="kinetic-mini-step-btn" title="زيادة رقم التقسيم">+</button>
                        </div>
                    </div>

                    <div style="background:rgba(2,6,23,0.65); border:1.5px solid rgba(148,163,184,0.32); padding:8px 12px; border-radius:12px; display:flex; flex-direction:column; gap:5px;">
                        <div style="display:flex; align-items:center; justify-content:space-between; gap:6px;">
                            <div>
                                <span style="font-size:0.75rem; color:#94a3b8; font-weight:800; display:block;">👤 العميل والائتمان:</span>
                                <span style="font-size:0.98rem; font-weight:900; color:#f8fafc;">${inv.customerName || 'عميل نقدي'}</span>
                            </div>
                            <span style="background:rgba(168,85,247,0.18); border:1px solid rgba(192,132,252,0.4); color:#d8b4fe; padding:3px 9px; border-radius:8px; font-size:0.78rem; font-weight:900;">${inv.paymentMethod === 'credit' ? '✍️ آجل' : '💵 نقدي'}</span>
                        </div>
                        <div style="display:flex; align-items:center; justify-content:space-between; gap:5px; flex-wrap:wrap; border-top:1px dashed rgba(148,163,184,0.2); padding-top:4px;">
                            <select id="split-price-tier-select" onchange="window.applySplitPriceTier && window.applySplitPriceTier(this.value)" title="شريحة التسعير الذكية" style="background:#020617; border:1.5px solid #38bdf8; color:#7dd3fc; border-radius:7px; padding:2px 6px; font-size:0.73rem; font-weight:900; cursor:pointer;">
                                <option value="wholesale" ${(inv._priceTier||'wholesale')==='wholesale'?'selected':''}>🏷️ جملة</option>
                                <option value="semi_wholesale" ${inv._priceTier==='semi_wholesale'?'selected':''}>🏷️ نصف جملة</option>
                                <option value="retail" ${inv._priceTier==='retail'?'selected':''}>🏷️ قطاعي</option>
                                <option value="special" ${inv._priceTier==='special'?'selected':''}>⭐ خاص للعميل</option>
                                <option value="last_customer" ${inv._priceTier==='last_customer'?'selected':''}>🕒 آخر سعر للعميل</option>
                            </select>
                            <span id="split-credit-margin-badge" data-require-role="admin" style="font-size:0.71rem; font-weight:900; color:#6ee7b7; background:rgba(16,185,129,0.14); border:1px solid rgba(16,185,129,0.4); padding:2px 7px; border-radius:6px;">${window.getSplitProfitAndCreditSummaryHtml ? window.getSplitProfitAndCreditSummaryHtml(inv) : '📈 ربح آمن | 💳 ائتمان سليم'}</span>
                        </div>
                    </div>

                    <div style="background:rgba(16,185,129,0.08); border:1.5px solid rgba(16,185,129,0.35); padding:9px 14px; border-radius:12px; display:flex; align-items:center; justify-content:space-between; gap:8px;">
                        <div style="min-width:0; flex:1;">
                            <span style="font-size:0.78rem; color:#a7f3d0; font-weight:800; display:block;">💰 إجمالي الإذن المرجعي:</span>
                            <span style="font-size:1.2rem; font-weight:900; color:#10b981; font-family:'Outfit',monospace;">${(parseFloat(inv.grandTotal || inv.total || 0)).toLocaleString()} ${currency}</span>
                            <div id="split-ref-total-tafqeet" class="c8-tafqeet-line" style="font-size:0.73rem; font-weight:800; color:#6ee7b7; margin-top:2px; line-height:1.3;">${window.tafqeetSplitAmountArabic ? window.tafqeetSplitAmountArabic(parseFloat(inv.grandTotal || inv.total || 0), currency) : ''}</div>
                        </div>
                        <button type="button" onclick="window.previewCurrentSplitVouchersBeforeSave()" class="kinetic-glow-arm kinetic-arm-cyan" style="padding:6px 12px; border-radius:9px; font-size:0.78rem; font-weight:900; cursor:pointer;" title="طباعة الجزئين / جميع الأقسام معاً">🖨️ طباعة الجزئين</button>
                    </div>
                </div>

                <!-- World-Class Unit Mode Switcher + Section Actions Bar -->
                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; background:rgba(15,23,42,0.92); border:1.5px solid rgba(99,102,241,0.35); padding:8px 14px; border-radius:12px;">
                    <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                        <span style="font-size:0.84rem; font-weight:900; color:#e2e8f0;">🎛️ الوحدات:</span>
                        <button type="button" onclick="window.setSplitUnitDisplayMode('both')" style="padding:5px 12px; border-radius:8px; font-size:0.8rem; font-weight:900; cursor:pointer; border:1.5px solid ${uMode === 'both' ? '#38bdf8' : 'rgba(255,255,255,0.12)'}; background:${uMode === 'both' ? 'linear-gradient(135deg, rgba(56,189,248,0.28), rgba(99,102,241,0.28))' : 'rgba(2,6,23,0.6)'}; color:${uMode === 'both' ? '#fff' : '#94a3b8'};">📦+🔢 الوحدتان</button>
                        <button type="button" onclick="window.setSplitUnitDisplayMode('primary')" style="padding:5px 12px; border-radius:8px; font-size:0.8rem; font-weight:900; cursor:pointer; border:1.5px solid ${uMode === 'primary' ? '#10b981' : 'rgba(255,255,255,0.12)'}; background:${uMode === 'primary' ? 'rgba(16,185,129,0.25)' : 'rgba(2,6,23,0.6)'}; color:${uMode === 'primary' ? '#6ee7b7' : '#94a3b8'};">📦 الأساسية</button>
                        <button type="button" onclick="window.setSplitUnitDisplayMode('base')" style="padding:5px 12px; border-radius:8px; font-size:0.8rem; font-weight:900; cursor:pointer; border:1.5px solid ${uMode === 'base' ? '#a855f7' : 'rgba(255,255,255,0.12)'}; background:${uMode === 'base' ? 'rgba(168,85,247,0.25)' : 'rgba(2,6,23,0.6)'}; color:${uMode === 'base' ? '#e9d5ff' : '#94a3b8'};">🔢 الفرعية</button>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <div id="split-generated-numbers-preview" style="display:flex; align-items:center; gap:5px; flex-wrap:wrap;">
                            ${previewBadges}
                        </div>
                        <button type="button" onclick="distributeSplitEqually()" class="btn-action kinetic-glow-arm kinetic-arm-cyan" style="width:auto; padding:5px 12px; font-size:0.8rem; font-weight:900; border-radius:8px;" title="توزيع الكميات بالتساوي (50% / 50%)">
                            ⚖️ بالتساوي (${S})
                        </button>
                        <button type="button" onclick="window.applySplitPresetRatio && window.applySplitPresetRatio(0.7)" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 10px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(245,158,11,0.18); border:2px solid #f59e0b; color:#fde68a;" title="توزيع سريع بنسبة 70% للقسم الأول و30% للمتبقي">
                            ⚡ 70% / 30%
                        </button>
                        <button type="button" onclick="window.applySplitPresetRatio && window.applySplitPresetRatio(0.3333)" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 10px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(168,85,247,0.18); border:2px solid #a855f7; color:#e9d5ff;" title="توزيع سريع بنسبة ثلث للقسم الأول وثلثين للمتبقي">
                            📐 ⅓ و ⅔
                        </button>
                        <button type="button" id="btn-split-truck-cap" onclick="window.splitByTruckCapacityPrompt && window.splitByTruckCapacityPrompt()" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 10px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(14,165,233,0.18); border:2px solid #0ea5e9; color:#bae6fd;" title="توزيع ذكي تلقائي حسب الحمولة القصوى للشاحنة الأولى وتوجيه الفائض للشاحنة التالية">
                            🚛 بسعة الشاحنة
                        </button>
                        <button type="button" id="btn-split-target-amount" onclick="window.splitByTargetMonetaryAmountPrompt && window.splitByTargetMonetaryAmountPrompt()" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 10px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(16,185,129,0.18); border:2px solid #10b981; color:#a7f3d0;" title="توزيع ذكي للكميات بحيث يساوي القسم الأول مبلغاً مالياً محدداً (مثلاً قيمة شيك أو دفعة)">
                            💰 بمبلغ مستهدف
                        </button>
                        <button type="button" id="btn-split-c16-self-audit" onclick="window.openSplit16ConstitutionsAuditModal && window.openSplit16ConstitutionsAuditModal()" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 10px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(234,179,8,0.18); border:2px solid #eab308; color:#fef08a;" title="بوابة الفحص الجراحي الآلي للدساتير الـ 16 (Zero-Error 100% — Alt+A)">
                            🛡️ فحص 16 دستور
                        </button>
                        <button type="button" id="btn-split-copy-summary" onclick="window.copySplitSummaryToClipboard && window.copySplitSummaryToClipboard()" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 10px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(20,184,166,0.18); border:2px solid #14b8a6; color:#99f6e4;" title="نسخ ملخص أذونات التقسيم والمستلمين والشاحنات للحافظة بضغطة زر">
                            📋 نسخ الملخص
                        </button>
                        <button type="button" onclick="addSplitSection()" class="btn-action kinetic-glow-arm kinetic-arm-emerald" style="width:auto; padding:5px 12px; font-size:0.8rem; font-weight:900; border-radius:8px;">
                            ➕ قسم (${S + 1})
                        </button>
                        <button type="button" id="btn-split-undo" onclick="window.undoLastSplitChange && window.undoLastSplitChange()" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 11px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(56,189,248,0.16); border:2px solid #38bdf8; color:#e0f2fe;" title="التراجع الفوري عن آخر تعديل (Ctrl+Z)">
                            ↩️ تراجع <kbd class="c3-kbd">Ctrl+Z</kbd>
                        </button>
                        <button type="button" id="btn-split-reset" onclick="window.resetCurrentSplitBoard && window.resetCurrentSplitBoard()" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 11px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(244,63,94,0.16); border:2px solid #f43f5e; color:#fecdd3;" title="تصفير وإعادة ضبط توزيع الكميات للأقسام">
                            🧹 تصفير
                        </button>
                        <button type="button" id="btn-split-park" onclick="window.parkCurrentSplitInvoice && window.parkCurrentSplitInvoice()" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 11px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(245,158,11,0.18); border:2px solid #f59e0b; color:#fde68a;" title="تعليق الفاتورة مؤقتاً لخدمة عميل آخر واستعادتها بضغطة زر (Alt+P)">
                            ⏸️ تعليق مؤقت
                        </button>
                        <button type="button" id="btn-split-inspect-modal" onclick="window.openSplitInspectionSortingModal && window.openSplitInspectionSortingModal()" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 11px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(16,185,129,0.18); border:2px solid #10b981; color:#a7f3d0;" title="شاشة فحص واستلام وفرز البضاعة (سليم / تالف / مرفوض)">
                            🔬 فحص واستلام
                        </button>
                        <button type="button" id="btn-split-wh-transfer" onclick="window.openSplitWarehouseTransferModal && window.openSplitWarehouseTransferModal()" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 11px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(99,102,241,0.2); border:2px solid #6366f1; color:#c7d2fe;" title="إذن تحويل مخزني فوري متوازن بين المخازن">
                            🔄 تحويل مخزني
                        </button>
                        <button type="button" id="btn-split-landed-cost" onclick="window.openSplitLandedCostModal && window.openSplitLandedCostModal()" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 11px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(245,158,11,0.2); border:2px solid #f59e0b; color:#fde68a;" title="توزيع المصروفات المضافة (نقل، عتالة، رسوم) وحساب التكلفة الفعلية للوحدة (Landed Cost)">
                            🚚 تكاليف مضافة
                        </button>
                        <button type="button" id="btn-split-return-voucher" onclick="window.openSplitReturnReverseModal && window.openSplitReturnReverseModal()" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 11px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(239,68,68,0.18); border:2px solid #ef4444; color:#fca5a5;" title="إدارة المرتجعات (كلي/جزئي) وتوليد القيد العكسي الآلي فوراً">
                            ↩️ مرتجع وعكس قيد
                        </button>
                        <button type="button" id="btn-split-banking-modal" onclick="window.openSplitChequesAndBankingModal && window.openSplitChequesAndBankingModal()" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 11px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(14,165,233,0.2); border:2px solid #0ea5e9; color:#bae6fd;" title="حافظة الشيكات (5 مراحل)، رقابة التحويلات البنكية ومنع تكرار الإشعار، وإقفال الفترات المالية">
                            🏦 الشيكات والبنوك
                        </button>
                        <button type="button" id="btn-split-blind-closing" onclick="window.openSplitBlindCashClosingModal && window.openSplitBlindCashClosingModal()" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 11px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(236,72,153,0.2); border:2px solid #ec4899; color:#fbcfe8;" title="نظام الجرد الأعمى لتسليم الخزينة والوردية وتقييد العجز آلياً على حساب الموظف">
                            🔐 الجرد الأعمى
                        </button>
                        <button type="button" id="btn-split-owner-radar" data-require-role="admin" onclick="window.openSplitOwnerCyberRadarModal && window.openSplitOwnerCyberRadarModal()" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 11px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(220,38,38,0.2); border:2px solid #ef4444; color:#fecaca;" title="لوحة التنبيهات الأمنية السرية للمالك (🟡/🟠/🔴) والصندوق الأسود الرقابي">
                            🛡️ رادار المالك
                        </button>
                        <button type="button" id="btn-split-quick-lock" onclick="window.triggerSplitQuickIdleLock && window.triggerSplitQuickIdleLock()" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 10px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(148,163,184,0.18); border:2px solid #94a3b8; color:#f1f5f9;" title="قفل الشاشة الفوري برمز PIN سريع لمنع انتحال الشخصية (F12)">
                            🔒 قفل <kbd class="c3-kbd">F12</kbd>
                        </button>
                        <button type="button" id="btn-split-global-report" onclick="window.openSplitGlobalLedgerReportModal && window.openSplitGlobalLedgerReportModal()" class="btn-action kinetic-glow-arm" style="width:auto; padding:5px 11px; font-size:0.78rem; font-weight:900; border-radius:8px; background:rgba(56,189,248,0.18); border:2px solid #38bdf8; color:#bae6fd;" title="التقرير العالمي وكشف الحساب التراكمي والتصدير (PDF / Excel)">
                            📊 كشف التقسيم
                        </button>
                    </div>
                </div>

                <div id="split-live-balance-bar" style="background:rgba(16,185,129,0.1); border:1.5px solid rgba(16,185,129,0.45); padding:8px 14px; border-radius:12px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; transition:all 0.25s;">
                </div>
            </div>
        `;
    }

    const splitTable = document.querySelector('#split-board-step table.pos-grid');
    if (splitTable) {
        const thead = splitTable.querySelector('thead');
        if (thead) {
            const secHeadersHtml = Array.from({ length: S }, (_, s) => {
                const pal = getSplitPalette(s);
                const secNo = `${rootNo}/${splitSeq}/${s + 1}`;
                const removeBtn = S > 2
                    ? `<button type="button" onclick="removeSplitSection(${s})" title="حذف هذا القسم" style="background:rgba(239,68,68,0.2); border:1px solid rgba(239,68,68,0.45); color:#fca5a5; border-radius:6px; padding:1px 6px; font-size:0.7rem; cursor:pointer; margin-right:6px;">✕</button>`
                    : '';
                return `<th style="text-align:center; min-width:255px; color:${pal.color} !important; border-bottom:2px solid ${pal.color};">
                    <div style="display:flex; flex-direction:column; align-items:center; gap:2px;">
                        <div>✂️ ${pal.title} ${removeBtn}</div>
                        <span class="split-col-header-no" data-sec-idx="${s}" style="font-family:'Outfit',monospace; font-size:0.78rem; background:${pal.bg}; border:1px solid ${pal.border}; padding:1px 8px; border-radius:99px; color:#fff;">#${secNo}</span>
                    </div>
                </th>`;
            }).join('');

            thead.innerHTML = `
                <tr>
                    <th style="text-align:right; min-width:185px;">📦 الصنف</th>
                    <th style="text-align:center; width:145px;">📊 الكمية المتاحة</th>
                    <th style="text-align:left; width:110px;">💰 السعر</th>
                    ${secHeadersHtml}
                    <th style="text-align:center; width:155px;">⚖️ حالة التوازن</th>
                </tr>
            `;
        }
    }

    const tbody = document.getElementById('split-items-body');
    if (tbody) {
        tbody.innerHTML = '';
        (inv.items || []).forEach((item, idx) => {
            const meta = window.resolveSplitItemUnitMeta(item);
            const remQty = meta.deliverableQty;
            const remBaseQty = +(remQty * meta.factor).toFixed(2);
            const draftArr = (inv._splitDraftQtys && inv._splitDraftQtys[idx]) ? inv._splitDraftQtys[idx] : [remQty, 0];
            const showPriBox = (uMode === 'both' || uMode === 'primary');
            const showSubBox = (uMode === 'both' || uMode === 'base');

            const secCellsHtml = Array.from({ length: S }, (_, s) => {
                const pal = getSplitPalette(s);
                const val = draftArr[s] !== undefined ? draftArr[s] : 0;
                const subVal = +(val * meta.factor).toFixed(2);
                const isLastSec = (s === S - 1);
                return `
                    <td style="text-align:center; background:${pal.bg}; padding:8px !important;">
                        <div style="display:flex; flex-direction:column; align-items:center; gap:6px;">
                            <!-- Box 1: التقسيم بالوحدة الأساسية -->
                            <div style="display:${showPriBox ? 'flex' : 'none'}; flex-direction:column; gap:4px; width:100%; background:rgba(2,6,23,0.68); border:1.5px solid ${pal.border}; border-radius:10px; padding:6px 8px; box-shadow:0 0 10px ${pal.glow};">
                                <div style="display:flex; align-items:center; justify-content:space-between; gap:4px;">
                                    <span style="font-size:0.74rem; font-weight:900; color:#6ee7b7;">📦 بالـ ${meta.primaryUnit} ${isLastSec ? '<small style="color:#94a3b8;">(متبقي)</small>' : ''}</span>
                                    <div style="display:flex; gap:3px;">
                                        <button type="button" onclick="setSplitSectionHalfQty(${idx}, ${s})" style="background:rgba(56,189,248,0.16); border:1px solid rgba(56,189,248,0.4); color:#7dd3fc; border-radius:5px; padding:1px 6px; font-size:0.68rem; font-weight:900; cursor:pointer;" title="نصف الكمية">½</button>
                                        <button type="button" onclick="setSplitSectionFullQty(${idx}, ${s})" style="background:rgba(16,185,129,0.18); border:1px solid rgba(52,211,153,0.45); color:#6ee7b7; border-radius:5px; padding:1px 6px; font-size:0.68rem; font-weight:900; cursor:pointer;" title="كامل الكمية (${remQty} ${meta.primaryUnit})">⚡ الكل</button>
                                    </div>
                                </div>
                                <div style="display:flex; align-items:center; justify-content:center; gap:5px; direction:ltr;">
                                    <button type="button" class="kinetic-mini-step-btn" style="border-color:${pal.border}; color:${pal.color};" onclick="adjustSplitQty(${idx}, -1, ${s})">−</button>
                                    <input type="text" inputmode="decimal" id="split-qty-s${s}-i${idx}" data-item-idx="${idx}" data-sec-idx="${s}" class="v-input" style="width:102px; text-align:center; font-family:'Outfit',monospace; font-size:1.12rem; font-weight:900; border:1.5px solid #10b981; margin:0; padding:4px; color:#ffffff; background:#020617; border-radius:8px;" value="${val}" min="0" max="${remQty}" step="any" oninput="handleSplitQtyInput(${idx}, ${s}, 'primary')" title="قسّم هنا بالوحدة الأساسية (${meta.primaryUnit})">
                                    <button type="button" class="kinetic-mini-step-btn" style="border-color:${pal.border}; color:${pal.color};" onclick="adjustSplitQty(${idx}, 1, ${s})">+</button>
                                </div>
                            </div>

                            <!-- Box 2: التقسيم بالوحدة الفرعية (مثل التسليم تماماً) -->
                            <div style="display:${showSubBox ? 'flex' : 'none'}; flex-direction:column; gap:4px; width:100%; background:rgba(15,23,42,0.85); border:1.5px solid rgba(168,85,247,0.5); border-radius:10px; padding:6px 8px;">
                                <div style="display:flex; align-items:center; justify-content:space-between; gap:4px;">
                                    <span style="font-size:0.74rem; font-weight:900; color:#c4b5fd;">🔢 بالـ ${meta.baseUnit} <small style="color:#94a3b8;">(×${meta.factor})</small></span>
                                    <div style="display:flex; gap:3px;">
                                        <button type="button" onclick="setSplitSectionHalfQty(${idx}, ${s})" style="background:rgba(168,85,247,0.18); border:1px solid rgba(192,132,252,0.45); color:#e9d5ff; border-radius:5px; padding:1px 6px; font-size:0.68rem; font-weight:900; cursor:pointer;" title="نصف الوحدات الفرعية">½</button>
                                        <button type="button" onclick="setSplitSectionFullQty(${idx}, ${s})" style="background:rgba(99,102,241,0.22); border:1px solid rgba(129,140,248,0.5); color:#c4b5fd; border-radius:5px; padding:1px 6px; font-size:0.68rem; font-weight:900; cursor:pointer;" title="كامل الوحدات الفرعية (${remBaseQty} ${meta.baseUnit})">⚡ الكل (${remBaseQty})</button>
                                    </div>
                                </div>
                                <div style="display:flex; align-items:center; justify-content:center; gap:5px; direction:ltr;">
                                    <button type="button" class="kinetic-mini-step-btn" style="border-color:rgba(168,85,247,0.55); color:#c4b5fd;" onclick="adjustSplitSubQty(${idx}, -1, ${s})">−</button>
                                    <input type="text" inputmode="decimal" id="split-subqty-s${s}-i${idx}" value="${subVal}" min="0" max="${remBaseQty}" step="any" oninput="handleSplitQtyInput(${idx}, ${s}, 'base')" style="width:102px; text-align:center; font-family:'Outfit',monospace; font-size:1.05rem; font-weight:900; color:#e9d5ff; background:#020617; border:1.5px solid #a855f7; border-radius:8px; padding:4px;" title="قسّم هنا بالوحدة الفرعية (${meta.baseUnit})">
                                    <button type="button" class="kinetic-mini-step-btn" style="border-color:rgba(168,85,247,0.55); color:#c4b5fd;" onclick="adjustSplitSubQty(${idx}, 1, ${s})">+</button>
                                </div>
                            </div>
                        </div>
                    </td>
                `;
            }).join('');

            const radarBadge = meta.isLowStock
                ? `<span style="background:rgba(245,158,11,0.2); border:1px solid #f59e0b; color:#fde68a; padding:1px 7px; border-radius:6px; font-size:0.68rem; font-weight:900;" title="وصل لحد الطلب (${meta.minQty})">🟠 حد الطلب</span>`
                : (meta.isStagnant
                    ? `<span style="background:rgba(168,85,247,0.2); border:1px solid #a855f7; color:#e9d5ff; padding:1px 7px; border-radius:6px; font-size:0.68rem; font-weight:900;">🟣 راكد</span>`
                    : `<span style="background:rgba(16,185,129,0.16); border:1px solid #10b981; color:#6ee7b7; padding:1px 7px; border-radius:6px; font-size:0.68rem; font-weight:900;">🟢 رصيد آمن</span>`);

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td style="text-align:right;">
                    <div style="font-weight:900; font-size:1.04rem; color:#fff;">${meta.name}</div>
                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:4px; margin-top:4px;">
                        <span onclick="window.promptSplitUnitFactorChange && window.promptSplitUnitFactorChange(${idx})" style="cursor:pointer; display:inline-flex; align-items:center; gap:4px; font-size:0.72rem; color:#38bdf8; background:rgba(56,189,248,0.12); border:1px solid rgba(56,189,248,0.35); padding:2px 7px; border-radius:6px; font-weight:900;" title="اضغط لتعديل معامل تحويل الوحدات لحظياً">
                            ⚖️ ${meta.tonRefHint} ✎
                        </span>
                        ${radarBadge}
                    </div>
                    <div style="font-size:0.7rem; color:#94a3b8; font-weight:800; margin-top:3px;">
                        🏭 ${meta.warehouseName}: <strong style="color:#38bdf8;">متاح ${meta.availableStock}</strong> | <span style="color:#fbbf24;">محجوز ${meta.reservedStock}</span>
                    </div>
                </td>
                <td style="text-align:center;">
                    <div style="font-weight:900; font-size:1.12rem; color:#6ee7b7; font-family:'Outfit',monospace;">📦 متبقي: ${remQty} <span style="font-size:0.78rem;">${meta.primaryUnit}</span></div>
                    <div style="font-size:0.8rem; color:#c4b5fd; font-weight:900; margin-top:2px;">🔢 ⇄ ${remBaseQty.toLocaleString('en-US')} ${meta.baseUnit}</div>
                    <div style="font-size:0.7rem; color:#94a3b8; font-weight:800; margin-top:3px;">
                        أصل: ${meta.origQty} | صُرف: ${meta.deliveredQty}
                        ${(meta.damagedQty > 0 || meta.rejectedQty > 0) ? `<br><span style="color:#f87171;">تالف: ${meta.damagedQty} | مرفوض: ${meta.rejectedQty}</span>` : ''}
                    </div>
                </td>
                <td style="text-align:left; font-weight:800; font-size:0.98rem; color:#fcd34d; font-family:'Outfit',monospace;">
                    <div>${meta.price.toLocaleString()} <span style="font-size:0.72rem; color:#94a3b8;">/${meta.primaryUnit}</span></div>
                    ${meta.factor > 1 ? `<div style="font-size:0.73rem; color:#a7f3d0; font-weight:800; margin-top:2px;">⇄ ${meta.subUnitPrice.toLocaleString()} /${meta.baseUnit}</div>` : ''}
                    ${item._landedCostPerUnit ? `<div style="font-size:0.69rem; color:#fde68a; font-weight:900; margin-top:2px;" title="التكلفة الفعلية للوحدة شاملة النقل والعتالة والرسوم">🚚 تكلفة فعلية: ${(+item._landedCostPerUnit).toLocaleString()}</div>` : ''}
                </td>
                ${secCellsHtml}
                <td id="split-row-status-${idx}" style="text-align:center;"></td>
            `;
            tbody.appendChild(tr);
        });
    }

    updateSplitCalculations();
};

window.setSplitSectionFullQty = function(itemIdx, targetSecIdx) {
    if (!activeSplitInvoice) return;
    if (typeof window.pushSplitUndoSnapshot === 'function') window.pushSplitUndoSnapshot();
    const S = window.splitSectionsCount || 2;
    const meta = window.resolveSplitItemUnitMeta(activeSplitInvoice.items[itemIdx]);
    for (let s = 0; s < S; s++) {
        const inp = document.getElementById(`split-qty-s${s}-i${itemIdx}`);
        const subInp = document.getElementById(`split-subqty-s${s}-i${itemIdx}`);
        const qVal = (s === targetSecIdx) ? meta.deliverableQty : 0;
        if (inp) inp.value = qVal;
        if (subInp) subInp.value = +(qVal * meta.factor).toFixed(2);
    }
    window.saveCurrentSplitDraftState();
    updateSplitCalculations();
};

window.setSplitSectionHalfQty = function(itemIdx, targetSecIdx) {
    if (!activeSplitInvoice) return;
    if (typeof window.pushSplitUndoSnapshot === 'function') window.pushSplitUndoSnapshot();
    const meta = window.resolveSplitItemUnitMeta(activeSplitInvoice.items[itemIdx]);
    const halfPri = +(meta.deliverableQty / 2).toFixed(4);
    const inp = document.getElementById(`split-qty-s${targetSecIdx}-i${itemIdx}`);
    if (inp) {
        inp.value = halfPri;
        handleSplitQtyInput(itemIdx, targetSecIdx, 'primary');
    }
};

function adjustSplitQty(itemIdx, delta, secIdx = 0) {
    if (!activeSplitInvoice) return;
    const item = activeSplitInvoice.items[itemIdx];
    const meta = window.resolveSplitItemUnitMeta(item);
    const maxQty = meta.deliverableQty;
    const inp = document.getElementById(`split-qty-s${secIdx}-i${itemIdx}`);
    if (!inp) return;
    let cur = parseFloat(inp.value) || 0;
    cur = Math.max(0, Math.min(maxQty, +(cur + delta).toFixed(4)));
    inp.value = cur;
    handleSplitQtyInput(itemIdx, secIdx, 'primary');
}

window.adjustSplitSubQty = function(itemIdx, delta, secIdx = 0) {
    if (!activeSplitInvoice) return;
    const item = activeSplitInvoice.items[itemIdx];
    const meta = window.resolveSplitItemUnitMeta(item);
    const maxSub = +(meta.deliverableQty * meta.factor).toFixed(4);
    const subInp = document.getElementById(`split-subqty-s${secIdx}-i${itemIdx}`);
    if (!subInp) return;
    let curSub = parseFloat(subInp.value) || 0;
    curSub = Math.max(0, Math.min(maxSub, +(curSub + delta).toFixed(2)));
    subInp.value = curSub;
    handleSplitQtyInput(itemIdx, secIdx, 'base');
};

function handleSplitQtyInput(itemIdx, changedSecIdx = 0, mode = 'primary') {
    if (!activeSplitInvoice) return;
    const S = window.splitSectionsCount || 2;
    const item = activeSplitInvoice.items[itemIdx];
    const meta = window.resolveSplitItemUnitMeta(item);
    const maxQty = meta.deliverableQty;

    const priInp = document.getElementById(`split-qty-s${changedSecIdx}-i${itemIdx}`);
    const subInp = document.getElementById(`split-subqty-s${changedSecIdx}-i${itemIdx}`);
    if (!priInp) return;

    let newPriVal = 0;
    if (mode === 'base' && subInp) {
        const rawSubStr = String(subInp.value || '');
        const hasMath = /[+\-*/()]/.test(rawSubStr);
        let subVal = (window.evalSplitInlineMath ? window.evalSplitInlineMath(rawSubStr) : parseFloat(rawSubStr)) || 0;
        const maxSub = +(maxQty * meta.factor).toFixed(4);
        if (subVal < 0) subVal = 0;
        if (subVal > maxSub) {
            if (typeof window.triggerSplitFatFingerAnomaly === 'function') {
                window.triggerSplitFatFingerAnomaly(subInp, subVal, maxSub, meta.baseUnit);
            }
            subVal = maxSub;
            if (!hasMath) subInp.value = subVal;
        } else if (!hasMath && rawSubStr !== '' && !rawSubStr.endsWith('.')) {
            subInp.value = subVal;
        }
        newPriVal = meta.factor > 0 ? +(subVal / meta.factor).toFixed(4) : subVal;
        priInp.value = newPriVal;
    } else {
        const rawPriStr = String(priInp.value || '');
        const hasMath = /[+\-*/()]/.test(rawPriStr);
        newPriVal = window.evalSplitInlineMath ? window.evalSplitInlineMath(rawPriStr) : parseFloat(rawPriStr);
        if (isNaN(newPriVal) || newPriVal < 0) newPriVal = 0;
        if (newPriVal > maxQty) {
            if (typeof window.triggerSplitFatFingerAnomaly === 'function') {
                window.triggerSplitFatFingerAnomaly(priInp, newPriVal, maxQty, meta.primaryUnit);
            }
            newPriVal = maxQty;
            if (!hasMath) priInp.value = newPriVal;
        }
        if (subInp) {
            subInp.value = +(newPriVal * meta.factor).toFixed(2);
        }
    }

    if (S === 2) {
        const otherSec = changedSecIdx === 0 ? 1 : 0;
        const otherPriInp = document.getElementById(`split-qty-s${otherSec}-i${itemIdx}`);
        const otherSubInp = document.getElementById(`split-subqty-s${otherSec}-i${itemIdx}`);
        const rem = Math.max(0, +(maxQty - newPriVal).toFixed(4));
        if (otherPriInp) otherPriInp.value = rem;
        if (otherSubInp) otherSubInp.value = +(rem * meta.factor).toFixed(2);
    } else if (changedSecIdx < S - 1) {
        let sumOthers = 0;
        for (let s = 0; s < S - 1; s++) {
            const el = document.getElementById(`split-qty-s${s}-i${itemIdx}`);
            sumOthers += el ? (parseFloat(el.value) || 0) : 0;
        }
        if (sumOthers > maxQty) {
            const prevOthers = sumOthers - newPriVal;
            newPriVal = Math.max(0, +(maxQty - prevOthers).toFixed(4));
            priInp.value = newPriVal;
            if (subInp) subInp.value = +(newPriVal * meta.factor).toFixed(2);
            sumOthers = maxQty;
        }
        const lastSec = S - 1;
        const lastPriInp = document.getElementById(`split-qty-s${lastSec}-i${itemIdx}`);
        const lastSubInp = document.getElementById(`split-subqty-s${lastSec}-i${itemIdx}`);
        const remForLast = Math.max(0, +(maxQty - sumOthers).toFixed(4));
        if (lastPriInp) lastPriInp.value = remForLast;
        if (lastSubInp) lastSubInp.value = +(remForLast * meta.factor).toFixed(2);
    }

    window.saveCurrentSplitDraftState();
    updateSplitCalculations();
}

function updateSplitCalculations() {
    if (!activeSplitInvoice) return;
    const inv = activeSplitInvoice;
    const S = window.splitSectionsCount || 2;
    const rootNo = window.getRootInvoiceNo(inv);
    const splitSeq = window.currentSplitOperationSeq || 1;
    const currency = inv.currency || 'SDG';

    const previewContainer = document.getElementById('split-generated-numbers-preview');
    if (previewContainer) {
        previewContainer.innerHTML = Array.from({ length: S }, (_, s) => {
            const pal = getSplitPalette(s);
            return `<span style="background:${pal.bg}; border:1px solid ${pal.border}; color:${pal.color}; padding:3px 10px; border-radius:99px; font-family:'Outfit',monospace; font-weight:900; font-size:0.88rem; box-shadow:0 0 12px ${pal.glow};">#${rootNo}/${splitSeq}/${s + 1}</span>`;
        }).join(' <span style="color:#94a3b8; font-weight:900;">+</span> ');
    }
    document.querySelectorAll('#split-board-step .split-col-header-no').forEach(el => {
        const s = parseInt(el.dataset.secIdx, 10) || 0;
        el.textContent = `#${rootNo}/${splitSeq}/${s + 1}`;
    });

    const secSubtotals = new Array(S).fill(0);
    const secTotalQtys = new Array(S).fill(0);
    let totalDeliverableAllItems = 0;
    let totalAllocatedAllItems = 0;
    let allRowsBalanced = true;

    (inv.items || []).forEach((item, idx) => {
        const meta = window.resolveSplitItemUnitMeta(item);
        const maxQty = meta.deliverableQty;
        totalDeliverableAllItems += maxQty;

        let rowSum = 0;
        for (let s = 0; s < S; s++) {
            const inp = document.getElementById(`split-qty-s${s}-i${idx}`);
            const q = inp ? (parseFloat(inp.value) || 0) : 0;
            rowSum += q;
            secTotalQtys[s] += q;
            secSubtotals[s] += q * meta.price;
        }
        totalAllocatedAllItems += rowSum;

        const diff = +(maxQty - rowSum).toFixed(4);
        const statusCell = document.getElementById(`split-row-status-${idx}`);
        if (statusCell) {
            if (Math.abs(diff) <= 0.0005) {
                statusCell.innerHTML = `<span style="display:inline-flex; align-items:center; gap:4px; background:rgba(16,185,129,0.16); border:1px solid rgba(52,211,153,0.45); color:#6ee7b7; padding:4px 10px; border-radius:99px; font-size:0.8rem; font-weight:900;">✅ متطابق (${rowSum} ${meta.primaryUnit})</span>`;
            } else {
                allRowsBalanced = false;
                const msg = diff > 0 ? `⚠️ متبقي غير موزع: ${diff}` : `❌ زيادة: ${Math.abs(diff)}`;
                statusCell.innerHTML = `<span style="display:inline-flex; align-items:center; gap:4px; background:rgba(239,68,68,0.18); border:1px solid rgba(248,113,113,0.5); color:#fca5a5; padding:4px 10px; border-radius:99px; font-size:0.8rem; font-weight:900;">${msg}</span>`;
            }
        }
    });

    const totalSplitSubtotal = secSubtotals.reduce((a, b) => a + b, 0) || 1;
    const originalDiscount = parseFloat(inv.discount) || 0;
    const originalTax = parseFloat(inv.vatAmount) || 0;

    const balanceBar = document.getElementById('split-live-balance-bar');
    if (balanceBar) {
        const emptySections = secTotalQtys.filter(q => q <= 0.0001).length;
        const isPerfect = allRowsBalanced && emptySections === 0;
        balanceBar.style.background = isPerfect ? 'rgba(16,185,129,0.12)' : 'rgba(245,158,11,0.14)';
        balanceBar.style.borderColor = isPerfect ? 'rgba(52,211,153,0.55)' : 'rgba(251,191,36,0.55)';

        const breakdownPills = secTotalQtys.map((q, s) => {
            const pal = getSplitPalette(s);
            return `<span style="background:rgba(2,6,23,0.7); border:1px solid ${pal.border}; color:${pal.color}; padding:3px 10px; border-radius:8px; font-weight:900; font-size:0.84rem;">#${rootNo}/${splitSeq}/${s + 1}: <strong>${+q.toFixed(3)}</strong></span>`;
        }).join(' + ');

        balanceBar.innerHTML = `
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <span style="font-weight:900; font-size:0.9rem; color:#f8fafc;">⚖️ ميزان التوزيع الذكي:</span>
                <span style="font-size:0.86rem; color:#cbd5e1;">الأصل القابل للتقسيم: <strong style="color:#38bdf8; font-family:monospace; font-size:1rem;">${+totalDeliverableAllItems.toFixed(3)}</strong></span>
                <span style="color:#64748b;">|</span>
                <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">${breakdownPills}</div>
            </div>
            <div>
                ${isPerfect
                    ? `<span style="background:linear-gradient(135deg, #10b981, #059669); color:#fff; padding:5px 14px; border-radius:99px; font-weight:900; font-size:0.84rem; box-shadow:0 0 15px rgba(16,185,129,0.4);">✅ متوازن 100%</span>`
                    : (emptySections > 0
                        ? `<span style="background:rgba(245,158,11,0.25); border:1px solid #fbbf24; color:#fde68a; padding:5px 14px; border-radius:99px; font-weight:900; font-size:0.84rem;">⚠️ يوجد قسم بكمية صفر</span>`
                        : `<span style="background:rgba(239,68,68,0.25); border:1px solid #f87171; color:#fecaca; padding:5px 14px; border-radius:99px; font-weight:900; font-size:0.84rem;">⚠️ مجموع الأقسام (${+totalAllocatedAllItems.toFixed(3)}) لا يطابق الأصل (${+totalDeliverableAllItems.toFixed(3)})</span>`)
                }
            </div>
        `;
    }

    const cardsContainer = document.getElementById('split-cards-grid-container') || document.getElementById('split-subtotal-a')?.closest('div[style*="grid-template-columns"]');
    if (cardsContainer) {
        cardsContainer.id = 'split-cards-grid-container';
        let _uiAccDisc = 0, _uiAccTax = 0;
        cardsContainer.innerHTML = Array.from({ length: S }, (_, s) => {
            const isLast = (s === S - 1);
            const pal = getSplitPalette(s);
            const secNo = `${rootNo}/${splitSeq}/${s + 1}`;
            const sub = +secSubtotals[s].toFixed(2);
            const ratio = totalSplitSubtotal > 0 ? (sub / totalSplitSubtotal) : (1 / S);
            const disc = isLast ? +Math.max(0, originalDiscount - _uiAccDisc).toFixed(2) : +(originalDiscount * ratio).toFixed(2);
            const tax = isLast ? +Math.max(0, originalTax - _uiAccTax).toFixed(2) : +(originalTax * ratio).toFixed(2);
            _uiAccDisc += disc; _uiAccTax += tax;
            const grand = Math.max(0, +(sub - disc + tax).toFixed(2));
            const subIdAttr = s === 0 ? 'id="split-subtotal-a"' : (s === 1 ? 'id="split-subtotal-b"' : `id="split-subtotal-s${s}"`);
            const grandIdAttr = s === 0 ? 'id="split-grand-a"' : (s === 1 ? 'id="split-grand-b"' : `id="split-grand-s${s}"`);
            const metaInfo = window._splitSectionMeta[s] || {};
            const recVal = (metaInfo.receiverName ?? metaInfo.receiver ?? (inv.receiverName || inv.customerName || '')).replace(/"/g, '&quot;');
            const trkVal = (metaInfo.truckPlate ?? metaInfo.truck ?? (inv.truckPlate || '')).replace(/"/g, '&quot;');
            const phnVal = (metaInfo.driverPhone ?? (inv.customerPhone || inv.phone || '')).replace(/"/g, '&quot;');
            const whsVal = (metaInfo.warehouseName ?? (inv.warehouseName || 'المخزن الرئيسي')).replace(/"/g, '&quot;');
            const datVal = (metaInfo.scheduledDate ?? (inv.date || new Date().toISOString().slice(0, 10))).slice(0, 10);
            const ntsVal = (metaInfo.sectionNotes ?? '').replace(/"/g, '&quot;');

            return `
                <div class="neo-card" style="border:1.5px solid ${pal.border}; background:linear-gradient(145deg, rgba(15,23,42,0.9), ${pal.bg}); padding:10px 14px; border-radius:14px; position:relative; overflow:hidden; margin:0; box-shadow:0 8px 24px rgba(0,0,0,0.3), 0 0 18px ${pal.glow};">
                    <div style="position:absolute; top:0; right:0; width:5px; height:100%; background:${pal.color};"></div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; border-bottom:1px solid rgba(255,255,255,0.08); padding-bottom:6px; gap:6px; flex-wrap:wrap;">
                        <h4 style="color:${pal.color}; margin:0; display:flex; align-items:center; gap:6px; font-size:0.95rem; font-weight:900;">
                            <span>📄</span> إذن ${pal.title}
                        </h4>
                        <div style="display:flex; align-items:center; gap:4px; flex-wrap:wrap;">
                            <button type="button" onclick="window.generateAutoReceiptForSplitSection && window.generateAutoReceiptForSplitSection(${s})" style="background:rgba(16,185,129,0.18); border:1px solid #10b981; color:#6ee7b7; border-radius:7px; padding:2px 7px; font-size:0.72rem; font-weight:900; cursor:pointer;" title="توليد سند قبض مالي آلي لهذا القسم وتسميعه في الخزينة وكشف الحساب">🧾 سند قبض</button>
                            <button type="button" onclick="window.previewCurrentSplitVouchersBeforeSave(${s})" style="background:rgba(56,189,248,0.16); border:1px solid rgba(56,189,248,0.45); color:#7dd3fc; border-radius:7px; padding:2px 7px; font-size:0.72rem; font-weight:900; cursor:pointer;" title="طباعة هذا الجزء بمفرده (#${secNo})">🖨️ طباعة (${s + 1})</button>
                            <span style="background:#020617; border:1.5px solid ${pal.border}; color:#ffffff; font-family:'Outfit',monospace; font-weight:900; font-size:0.9rem; padding:2px 9px; border-radius:99px; box-shadow:0 0 10px ${pal.glow};">#${secNo}</span>
                        </div>
                    </div>
                    <div style="display:flex; flex-direction:column; gap:5px; font-size:0.84rem;">
                        <div style="display:flex; justify-content:space-between; color:#cbd5e1; font-weight:800;">
                            <span>إجمالي الكميات بالقسم:</span>
                            <span style="font-family:'Outfit',monospace; font-weight:900; color:${pal.color}; font-size:0.98rem;">${+secTotalQtys[s].toFixed(3)}</span>
                        </div>
                        <div style="display:flex; justify-content:space-between; color:#cbd5e1; font-weight:700;">
                            <span>الإجمالي قبل الخصم:</span>
                            <span ${subIdAttr} style="font-family:'Outfit',monospace; font-weight:800;">${sub.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})} ${currency}</span>
                        </div>
                        ${(originalDiscount > 0 || originalTax > 0) ? `
                        <div style="display:flex; justify-content:space-between; color:#94a3b8; font-size:0.78rem;">
                            <span>الخصم / الضريبة النسبية:</span>
                            <span style="font-family:monospace;">-${disc.toFixed(2)} | +${tax.toFixed(2)}</span>
                        </div>` : ''}
                        <div style="display:flex; justify-content:space-between; font-weight:900; color:${pal.color}; font-size:1.12rem; border-top:1px solid rgba(255,255,255,0.08); padding-top:4px;">
                            <span>الصافي النهائي:</span>
                            <span ${grandIdAttr} style="font-family:'Outfit',monospace;">${grand.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})} ${currency}</span>
                        </div>
                        <div class="c8-tafqeet-line" style="font-size:0.74rem; font-weight:800; color:#a7f3d0; background:rgba(16,185,129,0.08); border:1px dashed rgba(16,185,129,0.35); border-radius:7px; padding:3px 8px; text-align:center;">
                            🗣️ ${window.tafqeetSplitAmountArabic ? window.tafqeetSplitAmountArabic(grand, currency) : ''}
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px; margin-top:6px; padding-top:6px; border-top:1px dashed rgba(255,255,255,0.22);">
                            <input type="text" id="split-sec-receiver-${s}" value="${recVal}" oninput="window._splitSectionMeta[${s}] = Object.assign(window._splitSectionMeta[${s}]||{}, {receiverName: this.value})" placeholder="👤 اسم المستلم / السائق..." title="اسم المستلم الفعلي لهذا القسم" style="background:#020617; border:1.5px solid rgba(148,163,184,0.45); color:#ffffff; border-radius:7px; padding:4px 8px; font-size:0.76rem; font-weight:900;">
                            <input type="text" id="split-sec-truck-${s}" value="${trkVal}" oninput="window._splitSectionMeta[${s}] = Object.assign(window._splitSectionMeta[${s}]||{}, {truckPlate: this.value})" placeholder="🚛 رقم لوحة الشاحنة..." title="رقم لوحة المركبة أو الشاحنة" style="background:#020617; border:1.5px solid rgba(148,163,184,0.45); color:#fcd34d; border-radius:7px; padding:4px 8px; font-size:0.76rem; font-weight:900;">
                            <input type="tel" id="split-sec-phone-${s}" value="${phnVal}" oninput="window._splitSectionMeta[${s}] = Object.assign(window._splitSectionMeta[${s}]||{}, {driverPhone: this.value})" placeholder="📱 هاتف السائق / واتساب..." title="رقم هاتف السائق أو المستلم لإرسال الإذن عبر واتساب" style="background:#020617; border:1.5px solid rgba(148,163,184,0.45); color:#7dd3fc; border-radius:7px; padding:4px 8px; font-size:0.76rem; font-weight:900;">
                            <select id="split-sec-warehouse-${s}" onchange="window._splitSectionMeta[${s}] = Object.assign(window._splitSectionMeta[${s}]||{}, {warehouseName: this.value})" title="مخزن الصرف المخصص لهذا القسم" style="background:#020617; border:1.5px solid rgba(148,163,184,0.45); color:#6ee7b7; border-radius:7px; padding:4px 8px; font-size:0.76rem; font-weight:900;">
                                <option value="المخزن الرئيسي" ${whsVal === 'المخزن الرئيسي' ? 'selected' : ''}>🏭 المخزن الرئيسي</option>
                                <option value="مستودع الفرع" ${whsVal === 'مستودع الفرع' ? 'selected' : ''}>🏬 مستودع الفرع</option>
                                <option value="مخزن المصنع / الساحة" ${whsVal === 'مخزن المصنع / الساحة' ? 'selected' : ''}>🏗️ مخزن المصنع / الساحة</option>
                            </select>
                            <input type="date" id="split-sec-date-${s}" value="${datVal}" onchange="window._splitSectionMeta[${s}] = Object.assign(window._splitSectionMeta[${s}]||{}, {scheduledDate: this.value})" title="تاريخ التحميل أو التسليم المجدول لهذا القسم" style="background:#020617; border:1.5px solid rgba(148,163,184,0.45); color:#ffffff; border-radius:7px; padding:4px 8px; font-size:0.75rem; font-weight:900;">
                            <input type="text" id="split-sec-notes-${s}" value="${ntsVal}" oninput="window._splitSectionMeta[${s}] = Object.assign(window._splitSectionMeta[${s}]||{}, {sectionNotes: this.value})" placeholder="📝 بوليصة / تعليمات البوابة..." title="ملاحظات البوابة أو رقم بوليصة الشحن الخاصة بهذا القسم" style="background:#020617; border:1.5px solid rgba(148,163,184,0.45); color:#ffffff; border-radius:7px; padding:4px 8px; font-size:0.76rem; font-weight:900;">
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }
}

function cancelCurrentSplit() {
    activeSplitInvoice = null;
    window.activeSplitInvoice = null;
    const boardStep = document.getElementById('split-board-step');
    if (boardStep) boardStep.style.display = 'none';
    const selectStep = document.getElementById('split-select-step');
    const splitView = document.getElementById('split-invoice-view');
    if (splitView && splitView.style.display !== 'none' && selectStep && !window._splitReturnToView) {
        selectStep.style.display = 'flex';
        if (typeof loadSplitInvoices === 'function') loadSplitInvoices();
        return;
    }
    window._splitReturnToView = null;
    if (typeof showSalesHub === 'function') {
        showSalesHub();
    }
}

function submitInvoiceSplit(autoPrintVouchers = false) {
    if (!activeSplitInvoice) return;
    if (typeof window.validateSplitBankingAndFiscalLocksBeforeSubmit === 'function') {
        if (!window.validateSplitBankingAndFiscalLocksBeforeSubmit(activeSplitInvoice)) {
            return;
        }
    }
    if (window._isSubmittingSplitLock) {
        if (typeof showToast === 'function') showToast('⏳ جاري حفظ واعتماد التقسيم... تم منع التكرار تلقائياً', 'warning');
        return;
    }
    window.saveCurrentSplitDraftState();

    const inv = activeSplitInvoice;
    const S = window.splitSectionsCount || 2;
    const rootNo = window.getRootInvoiceNo(inv);
    const parentNo = String(inv.invoiceNo || inv.id || '');
    const splitSeq = Math.max(1, parseInt(window.currentSplitOperationSeq, 10) || window.getNextSplitSequenceNo());

    const sectionItems = Array.from({ length: S }, () => []);
    let mismatchError = null;

    (inv.items || []).forEach((item, idx) => {
        const meta = window.resolveSplitItemUnitMeta(item);
        const maxQty = meta.deliverableQty;
        const origQty = meta.origQty;
        let rowSum = 0;

        for (let s = 0; s < S; s++) {
            const inp = document.getElementById(`split-qty-s${s}-i${idx}`);
            const q = inp ? (parseFloat(inp.value) || 0) : 0;
            rowSum += q;

            if (q > 0) {
                let customBaseS = undefined;
                if (item.customBaseQty !== undefined && origQty > 0) {
                    customBaseS = (parseFloat(item.customBaseQty) || 0) * (q / origQty);
                }
                sectionItems[s].push({
                    ...item,
                    qty: q,
                    quantity: q,
                    deliveredQty: 0,
                    total: +(q * meta.price).toFixed(2),
                    ...(customBaseS !== undefined && { customBaseQty: customBaseS })
                });
            }
        }

        if (Math.abs(maxQty - rowSum) > 0.001) {
            mismatchError = `الصنف "${meta.name}": مجموع الأقسام (${+rowSum.toFixed(3)}) لا يساوي الكمية القابلة للتقسيم (${+maxQty.toFixed(3)} ${meta.primaryUnit}).`;
        }
    });

    if (mismatchError) {
        const firstInp = document.querySelector('#split-board-step input[id^="split-qty-"]');
        if (typeof window.triggerSplitInputErrorShake === 'function') {
            window.triggerSplitInputErrorShake(firstInp, '⚠️ ' + mismatchError);
        } else if (typeof showToast === 'function') {
            showToast('⚠️ ' + mismatchError, 'error');
        }
        return;
    }

    for (let s = 0; s < S; s++) {
        if (sectionItems[s].length === 0) {
            const msg = `⚠️ القسم (${s + 1}) #${rootNo}/${splitSeq}/${s + 1} بكمية صفر — يرجى إدخال الكمية`;
            const emptyInp = document.getElementById(`split-qty-s${s}-i0`) || document.getElementById(`split-subqty-s${s}-i0`);
            if (typeof window.triggerSplitInputErrorShake === 'function') {
                window.triggerSplitInputErrorShake(emptyInp, msg);
            } else if (typeof showToast === 'function') {
                showToast(msg, 'warning');
            }
            return;
        }
    }

    if (typeof window.checkSplitDuplicateTransactionGuard === 'function' && !window._bypassSplitDuplicateConfirmOnce) {
        const dupInfo = window.checkSplitDuplicateTransactionGuard(inv, sectionItems, S);
        if (dupInfo) {
            window.showSplitDuplicateGuardModal(dupInfo, autoPrintVouchers);
            return;
        }
    }
    window._bypassSplitDuplicateConfirmOnce = false;

    window._isSubmittingSplitLock = true;
    setTimeout(() => { window._isSubmittingSplitLock = false; }, 1800);
    if (typeof window.recordSplitCommitForDuplicateGuard === 'function') {
        window.recordSplitCommitForDuplicateGuard(inv, sectionItems, S, `${rootNo}/${splitSeq}/1`);
    }
    if (typeof window.removeParkedSplitInvoiceByNo === 'function') {
        window.removeParkedSplitInvoiceByNo(parentNo);
    }

    const generatedNumbers = Array.from({ length: S }, (_, s) => `${rootNo}/${splitSeq}/${s + 1}`);
    const curUser = (typeof window.getCurrentUserInfo === 'function') ? window.getCurrentUserInfo() : { id: 1, name: 'المسؤول', username: 'admin' };

    const secSubtotals = sectionItems.map(itemsList => itemsList.reduce((sum, it) => sum + (parseFloat(it.total) || 0), 0));
    const totalSplitSubtotal = secSubtotals.reduce((a, b) => a + b, 0) || 1;

    const originalDiscount = parseFloat(inv.discount) || 0;
    const originalTax = parseFloat(inv.vatAmount) || 0;
    const origCash = parseFloat(inv.cashAmount) || 0;
    const origCredit = parseFloat(inv.creditAmount) || 0;
    const origPaid = parseFloat(inv.paidAmount ?? inv.downPayment ?? 0) || 0;
    const origLabor = parseFloat(inv.laborCost) || 0;
    const origLaborFc = parseFloat(inv.laborCostFc) || 0;
    const origTransport = parseFloat(inv.transportCost) || 0;
    const origTransportFc = parseFloat(inv.transportCostFc) || 0;
    const origAdditions = parseFloat(inv.additionsCost) || 0;
    const origAdditionsFc = parseFloat(inv.additionsCostFc) || 0;
    const nowIso = new Date().toISOString();

    let _accDisc = 0, _accTax = 0, _accCash = 0, _accCredit = 0, _accPaid = 0;
    const _splitBatchUuid = 'crdt-split-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8);
    const createdInvoices = generatedNumbers.map((childNo, s) => {
        const isLast = (s === S - 1);
        const sub = +secSubtotals[s].toFixed(2);
        const ratio = totalSplitSubtotal > 0 ? (sub / totalSplitSubtotal) : (1 / S);
        const disc = isLast ? +Math.max(0, originalDiscount - _accDisc).toFixed(2) : +(originalDiscount * ratio).toFixed(2);
        const tax = isLast ? +Math.max(0, originalTax - _accTax).toFixed(2) : +(originalTax * ratio).toFixed(2);
        const grand = Math.max(0, +(sub - disc + tax).toFixed(2));
        const cashVal = isLast ? +Math.max(0, origCash - _accCash).toFixed(2) : +(origCash * ratio).toFixed(2);
        const creditVal = isLast ? +Math.max(0, origCredit - _accCredit).toFixed(2) : +(origCredit * ratio).toFixed(2);
        const paidVal = isLast ? +Math.max(0, origPaid - _accPaid).toFixed(2) : +(origPaid * ratio).toFixed(2);
        _accDisc += disc; _accTax += tax; _accCash += cashVal; _accCredit += creditVal; _accPaid += paidVal;
        const secMeta = window._splitSectionMeta[s] || {};

        return {
            ...inv,
            id: childNo,
            invoiceNo: childNo,
            serial: childNo,
            items: sectionItems[s],
            subTotal: sub,
            discount: disc,
            vatAmount: tax,
            grandTotal: grand,
            total: grand,
            netTotal: grand,
            cashAmount: cashVal,
            creditAmount: creditVal,
            paidAmount: paidVal,
            remainingBalance: Math.max(0, +(grand - paidVal).toFixed(2)),
            bankTransfers: (inv.bankTransfers || []).map((bt, btIdx) => {
                const origBtAmt = parseFloat(bt.amount || 0) || 0;
                window._accBtMap = window._accBtMap || {};
                if (s === 0) window._accBtMap[btIdx] = 0;
                const btShare = isLast ? +Math.max(0, origBtAmt - (window._accBtMap[btIdx] || 0)).toFixed(2) : +(origBtAmt * ratio).toFixed(2);
                window._accBtMap[btIdx] = (window._accBtMap[btIdx] || 0) + btShare;
                return { ...bt, amount: btShare };
            }),
            cheques: (inv.cheques || []).map((ch, chIdx) => {
                const origChAmt = parseFloat(ch.amount || 0) || 0;
                window._accChMap = window._accChMap || {};
                if (s === 0) window._accChMap[chIdx] = 0;
                const chShare = isLast ? +Math.max(0, origChAmt - (window._accChMap[chIdx] || 0)).toFixed(2) : +(origChAmt * ratio).toFixed(2);
                window._accChMap[chIdx] = (window._accChMap[chIdx] || 0) + chShare;
                return { ...ch, amount: chShare };
            }),
            laborCost: +(origLabor * ratio).toFixed(2),
            laborCostFc: +(origLaborFc * ratio).toFixed(2),
            transportCost: +(origTransport * ratio).toFixed(2),
            transportCostFc: +(origTransportFc * ratio).toFixed(2),
            additionsCost: +(origAdditions * ratio).toFixed(2),
            additionsCostFc: +(origAdditionsFc * ratio).toFixed(2),
            receiverName: secMeta.receiverName || secMeta.receiver || inv.receiverName || inv.customerName || '',
            truckPlate: secMeta.truckPlate || secMeta.truck || inv.truckPlate || '',
            driverPhone: secMeta.driverPhone || inv.customerPhone || inv.phone || '',
            warehouseName: secMeta.warehouseName || inv.warehouseName || 'المخزن الرئيسي',
            scheduledDeliveryDate: secMeta.scheduledDate || inv.date || nowIso.slice(0, 10),
            sectionNotes: secMeta.sectionNotes || '',
            timestamp: nowIso,
            rootInvoice: rootNo,
            parentInvoice: parentNo,
            splitBatchNo: splitSeq,
            splitBranchIndex: s + 1,
            splitTotalBranches: S,
            splitSiblings: generatedNumbers,
            isSplit: true,
            wasSplit: false,
            deleted: false,
            isDelivered: false,
            deliveryStatus: 'pending',
            status: 'pending_delivery',
            deliveryNo: '',
            splitBy: curUser.id,
            splitByName: curUser.fullName || curUser.name,
            createdBy: curUser.id,
            createdByName: curUser.fullName || curUser.name
        };
    });

    const currentStoredSeq = parseInt(localStorage.getItem('erp_sales_split_seq_v1') || '0', 10) || 0;
    if (splitSeq > currentStoredSeq) {
        localStorage.setItem('erp_sales_split_seq_v1', String(splitSeq));
    }

    if (typeof revertSalesInvoiceEffects === 'function') {
        revertSalesInvoiceEffects(parentNo, false);
    }

    let allSales = [];
    try {
        allSales = JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || [];
    } catch(e) {}
    
    const origIdx = allSales.findIndex(x => String(x.invoiceNo || x.id) === parentNo);
    let archivedOrig = null;
    if (origIdx !== -1) {
        allSales[origIdx].deleted = true;
        allSales[origIdx].wasSplit = true;
        allSales[origIdx].rootInvoice = rootNo;
        allSales[origIdx].splitBatchNo = splitSeq;
        allSales[origIdx].splitTo = generatedNumbers;
        allSales[origIdx].splitAt = nowIso;
        allSales[origIdx].splitBy = curUser.id;
        allSales[origIdx].splitByName = curUser.fullName || curUser.name;
        archivedOrig = allSales[origIdx];
        localStorage.setItem('erp_inv_' + parentNo, JSON.stringify(archivedOrig));
    }
    
    createdInvoices.forEach(cInv => {
        allSales.unshift(cInv);
        localStorage.setItem('erp_inv_' + cInv.invoiceNo, JSON.stringify(cInv));
    });
    localStorage.setItem('erp_sales_invoices_v1', JSON.stringify(allSales));

    const applyEffects = (cInv) => {
        const grandAmount = parseFloat(cInv.grandTotal) || 0;
        let creditAddAmount = 0;
        if (cInv.paymentMethod === 'hybrid' || cInv.paymentMethod === 'multipay') {
            creditAddAmount = parseFloat(cInv.creditAmount) || 0;
        } else if (cInv.paymentMethod === 'credit') {
            creditAddAmount = grandAmount;
        }
        if (creditAddAmount > 0 && cInv.customer && cInv.customer !== 'walk-in') {
            adjustSalesPartnerBalance(cInv.customer || cInv.customerId, creditAddAmount);
        }

        let banks = JSON.parse(localStorage.getItem('erp_banks_v1')) || [];
        let safes = JSON.parse(localStorage.getItem('erp_safes_v1')) || [];
        let banksMod = false;
        let safesMod = false;

        if (cInv.paymentMethod === 'hybrid' || cInv.paymentMethod === 'multipay') {
            if (cInv.cashAmount > 0 && cInv.paymentAccountId) {
                const bIdx = banks.findIndex(b => b.id === cInv.paymentAccountId);
                if (bIdx > -1) {
                    banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) + parseFloat(cInv.cashAmount);
                    banksMod = true;
                } else {
                    const sIdx = safes.findIndex(s => s.id === cInv.paymentAccountId);
                    if (sIdx > -1) {
                        safes[sIdx].currentBalance = (parseFloat(safes[sIdx].currentBalance) || 0) + parseFloat(cInv.cashAmount);
                        safesMod = true;
                    }
                }
            }
            if (Array.isArray(cInv.bankTransfers)) {
                cInv.bankTransfers.forEach(bt => {
                    const bIdx = banks.findIndex(b => b.id === bt.bankAccountId);
                    if (bIdx > -1) {
                        banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) + (parseFloat(bt.amount) || 0);
                        banksMod = true;
                    } else {
                        const sIdx = safes.findIndex(s => s.id === bt.bankAccountId);
                        if (sIdx > -1) {
                            safes[sIdx].currentBalance = (parseFloat(safes[sIdx].currentBalance) || 0) + (parseFloat(bt.amount) || 0);
                            safesMod = true;
                        }
                    }
                });
            }
        } else if (cInv.paymentMethod !== 'credit' && cInv.paymentAccountId) {
            const bIdx = banks.findIndex(b => b.id === cInv.paymentAccountId);
            if (bIdx > -1) {
                banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) + grandAmount;
                banksMod = true;
            } else {
                const sIdx = safes.findIndex(s => s.id === cInv.paymentAccountId);
                if (sIdx > -1) {
                    safes[sIdx].currentBalance = (parseFloat(safes[sIdx].currentBalance) || 0) + grandAmount;
                    safesMod = true;
                }
            }
        }

        if (banksMod) localStorage.setItem('erp_banks_v1', JSON.stringify(banks));
        if (safesMod) localStorage.setItem('erp_safes_v1', JSON.stringify(safes));
    };

    createdInvoices.forEach(applyEffects);

    const docsToSync = [
        ...(archivedOrig ? [Object.assign({}, archivedOrig, { isEdit: true, deleted: 1, wasSplit: true, crdtOpId: _splitBatchUuid })] : []),
        ...createdInvoices.map(c => Object.assign({}, c, { crdtOpId: _splitBatchUuid }))
    ];
    if (typeof window.enqueueAndFlushSplitFlashSync === 'function') {
        window.enqueueAndFlushSplitFlashSync(docsToSync);
    } else if (navigator.onLine) {
        docsToSync.forEach(doc => {
            fetch('api/mirror_sync.php?action=save_sales_invoice', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                keepalive: true,
                body: JSON.stringify(doc)
            }).catch(() => {});
        });
    }
    if (typeof window.clearSplitCrashVaultForInvoice === 'function') {
        window.clearSplitCrashVaultForInvoice(parentNo);
    }
    if (typeof window.broadcastSplitLiveEvent === 'function') {
        window.broadcastSplitLiveEvent({ type: 'SPLIT_COMMITTED', parentNo, rootNo, splitSeq, branches: generatedNumbers });
    }

    if (window.logSystemAction) {
        window.logSystemAction('تقسيم فاتورة/إذن مبيعات', 'المبيعات والتسليم', parentNo, `تم تقسيم الإذن #${parentNo} (المرجع الأصلي #${rootNo} - عملية تقسيم #${splitSeq}) إلى: ${generatedNumbers.join(' ، ')}`);
    }

    if (typeof window.playGdnSuccessBeep === 'function') {
        window.playGdnSuccessBeep();
    }

    if (typeof showToast === 'function') {
        showToast(`✅ تم تقسيم الإذن #${parentNo} بنجاح إلى: ${generatedNumbers.join(' و ')} ✂️`, 'success');
    }

    if (window._hubSalesCache) {
        window._hubSalesCache.raw = null;
    }

    if (autoPrintVouchers) {
        window.printSplitVouchersBatch(createdInvoices, rootNo, splitSeq);
    }

    activeSplitInvoice = null;
    window.activeSplitInvoice = null;
    const boardStep = document.getElementById('split-board-step');
    if (boardStep) boardStep.style.display = 'none';
    window._splitReturnToView = null;

    if (typeof showSalesHub === 'function') {
        showSalesHub();
    }
    if (typeof loadHubTransactions === 'function') {
        loadHubTransactions();
    }

    window.showPostSplitSuccessModal(createdInvoices, rootNo, splitSeq);
}

window.showPostSplitSuccessModal = function(createdInvoices, rootNo, splitSeq) {
    if (!Array.isArray(createdInvoices) || createdInvoices.length === 0) return;
    window._lastCreatedSplitVouchers = { list: createdInvoices, rootNo, splitSeq };

    let modal = document.getElementById('post-split-success-modal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'post-split-success-modal';
        modal.style.cssText = 'display:none; position:fixed; inset:0; background:rgba(2,6,23,0.88); backdrop-filter:blur(12px); z-index:9999999; align-items:center; justify-content:center; direction:rtl; font-family:"Tajawal",sans-serif; padding:16px;';
        document.body.appendChild(modal);
    }

    const partsCardsHtml = createdInvoices.map((cInv, idx) => {
        const cNo = String(cInv.invoiceNo || cInv.id || '');
        const escCNo = cNo.replace(/'/g, "\\'");
        const pal = getSplitPalette(idx);
        const itemsSummary = (cInv.items || []).map(it => {
            const m = window.resolveSplitItemUnitMeta(it);
            const q = parseFloat(it.qty ?? it.quantity ?? 0) || 0;
            const subQ = +(q * m.factor).toFixed(2);
            return `<div style="font-size:0.84rem; color:#f8fafc; font-weight:800;">📦 ${m.name}: <span style="color:${pal.color};">${q} ${m.primaryUnit}</span> ${m.factor > 1 ? `<span style="color:#c4b5fd;">(🔢 ⇄ ${subQ.toLocaleString('en-US')} ${m.baseUnit})</span>` : ''}</div>`;
        }).join('');

        return `
            <div style="background:rgba(15,23,42,0.9); border:1.5px solid ${pal.border}; border-radius:14px; padding:14px; display:flex; flex-direction:column; gap:8px; box-shadow:0 0 18px ${pal.glow};">
                <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid rgba(255,255,255,0.08); padding-bottom:6px;">
                    <strong style="color:${pal.color}; font-size:1rem;">📄 الجزء (${idx + 1}) من (${createdInvoices.length})</strong>
                    <span style="background:#020617; border:1px solid ${pal.border}; color:#fff; padding:2px 10px; border-radius:99px; font-family:'Outfit',monospace; font-weight:900;">#${cNo}</span>
                </div>
                <div style="display:flex; flex-direction:column; gap:4px;">${itemsSummary}</div>
                <div style="font-size:0.9rem; font-weight:900; color:#10b981; font-family:'Outfit',monospace;">💰 الصافي: ${(parseFloat(cInv.grandTotal || cInv.total || 0)).toLocaleString()} ${cInv.currency || 'SDG'}</div>
                <div style="font-size:0.76rem; color:#94a3b8; font-weight:800;">👷 المستلم: <strong>${cInv.receiverName || '—'}</strong> | 🚛 المركبة: <strong>${cInv.truckPlate || '—'}</strong> | 🏭 <strong>${cInv.warehouseName || 'المخزن الرئيسي'}</strong></div>
                <div style="display:flex; gap:6px; margin-top:4px; flex-wrap:wrap;">
                    <button type="button" onclick="window.printSplitVouchersBatch([window._lastCreatedSplitVouchers.list[${idx}]], '${rootNo}', '${splitSeq}')" class="kinetic-glow-arm kinetic-arm-cyan" style="flex:1; padding:7px 10px; border-radius:8px; font-size:0.78rem; font-weight:900; cursor:pointer;">🖨️ طباعة (${idx + 1})</button>
                    <button type="button" onclick="document.getElementById('post-split-success-modal').style.display='none'; if(typeof window.openDeliveryForInvoiceFromHub==='function') window.openDeliveryForInvoiceFromHub('${escCNo}', 0, 'primary');" class="kinetic-glow-arm kinetic-arm-emerald" style="flex:1; padding:7px 10px; border-radius:8px; font-size:0.78rem; font-weight:900; cursor:pointer;">📦 تسليم (${idx + 1})</button>
                    <button type="button" onclick="window.shareSingleSplitVoucherWhatsApp && window.shareSingleSplitVoucherWhatsApp(${idx})" style="padding:7px 10px; border-radius:8px; font-size:0.78rem; font-weight:900; cursor:pointer; background:rgba(34,197,94,0.2); border:1.5px solid #22c55e; color:#4ade80;" title="إرسال تفاصيل هذا الإذن الفرعي عبر واتساب للسائق أو المستلم">📲 واتساب</button>
                </div>
            </div>
        `;
    }).join('');

    modal.innerHTML = `
        <div style="width:95vw; max-width:860px; max-height:90vh; overflow-y:auto; background:linear-gradient(160deg, #070c18, #0f172a, #170d26); border:2px solid rgba(16,185,129,0.55); border-radius:20px; padding:22px; box-shadow:0 30px 90px rgba(0,0,0,0.92), 0 0 40px rgba(16,185,129,0.22); color:#fff;">
            <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1.5px solid rgba(255,255,255,0.1); padding-bottom:12px; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
                <div>
                    <h3 style="margin:0; font-size:1.28rem; font-weight:900; color:#6ee7b7;">✅ تم تقسيم الفاتورة #${rootNo} بنجاح إلى (${createdInvoices.length}) أجزاء جاهزة للطباعة والتسليم</h3>
                    <p style="margin:4px 0 0; font-size:0.85rem; color:#cbd5e1;">يمكنك طباعة الجزئين معاً في ورقة واحدة، أو طباعة كل جزء بمفرده، أو تسليم أي جزء فوراً:</p>
                </div>
                <button type="button" onclick="document.getElementById('post-split-success-modal').style.display='none'" style="background:rgba(239,68,68,0.2); border:1px solid rgba(239,68,68,0.5); color:#fca5a5; border-radius:10px; padding:6px 14px; font-weight:900; cursor:pointer;">✕ إغلاق</button>
            </div>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:12px; margin-bottom:16px;">
                ${partsCardsHtml}
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; border-top:1px solid rgba(255,255,255,0.1); padding-top:14px;">
                <button type="button" onclick="window.printSplitVouchersBatch(window._lastCreatedSplitVouchers.list, '${rootNo}', '${splitSeq}')" class="kinetic-glow-arm kinetic-arm-pink" style="padding:10px 24px; border-radius:11px; font-size:0.96rem; font-weight:900; cursor:pointer;">
                    🖨️ طباعة الجزئين / جميع الأذونات المقسمة معاً الآن
                </button>
                <button type="button" onclick="document.getElementById('post-split-success-modal').style.display='none'" style="background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.2); color:#fff; padding:10px 20px; border-radius:11px; font-weight:900; cursor:pointer;">
                    👍 تم — العودة للجدول الموحد
                </button>
            </div>
        </div>
    `;
    modal.style.display = 'flex';
};

window.printSplitVouchersBatch = function(vouchersList, rootNo, splitSeq) {
    if (!Array.isArray(vouchersList) || vouchersList.length === 0) return;
    if (typeof window.authorizeSplitBatchPrintWithWatermark === 'function') {
        const authResult = window.authorizeSplitBatchPrintWithWatermark(vouchersList);
        if (!authResult || !authResult.allowed) return;
    }
    const totalBranches = vouchersList.length;

    const pagesHtml = vouchersList.map((inv, idx) => {
        const invNo = String(inv.invoiceNo || inv.id || '');
        const pMeta = (typeof window.getSplitVoucherPrintMeta === 'function') ? window.getSplitVoucherPrintMeta(invNo) : { printNumber: 1, isDuplicate: false, watermarkText: '', printedBy: 'المسؤول', printedAtExact: new Date().toISOString().replace('T', ' ').slice(0, 19), singleUseToken: 'OTD-' + invNo };
        const qrTargetUrl = `${window.location.origin}${window.location.pathname}?action=delivery&qr_deliver=${encodeURIComponent(invNo)}&auto_deduct=1&otd_token=${encodeURIComponent(pMeta.singleUseToken)}`;
        const qrImgUrl = `https://api.qrserver.com/v1/create-qr-code/?size=150x150&margin=4&data=${encodeURIComponent(qrTargetUrl)}`;
        const custName = inv.customerName || 'عميل نقدي';
        const receiver = inv.receiverName || custName;
        const truck = inv.truckPlate || '—';

        const rowsHtml = (inv.items || []).map((it, i) => {
            const m = window.resolveSplitItemUnitMeta(it);
            const q = parseFloat(it.qty ?? it.quantity ?? 0) || 0;
            const subQ = +(q * m.factor).toFixed(2);
            return `
                <tr>
                    <td style="padding:8px; border:1px solid #0f172a; text-align:center; font-weight:800;">${i + 1}</td>
                    <td style="padding:8px; border:1px solid #0f172a; font-weight:900;">${m.name}</td>
                    <td style="padding:8px; border:1px solid #0f172a; text-align:center; font-weight:900; font-size:1.1rem;">${q} ${m.primaryUnit}</td>
                    <td style="padding:8px; border:1px solid #0f172a; text-align:center; font-weight:800;">${m.hasMultiUnits ? `${subQ.toLocaleString('en-US')} ${m.baseUnit}` : `${q} ${m.baseUnit}`}</td>
                </tr>
            `;
        }).join('');

        const copyBadgeHtml = pMeta.isDuplicate
            ? `<div style="display:inline-block; background:#dc2626; color:#fff; padding:4px 12px; border-radius:6px; font-weight:900; font-size:0.85rem; margin-bottom:6px; margin-right:6px;">⚠️ نسخة مكررة رقم (${pMeta.printNumber}) — بدل فاقد — سبب: ${pMeta.reprintReason || 'إعادة طباعة بإذن المدير'}</div>`
            : `<div style="display:inline-block; background:#059669; color:#fff; padding:4px 12px; border-radius:6px; font-weight:900; font-size:0.85rem; margin-bottom:6px; margin-right:6px;">🛡️ نسخة أصلية — طبعة رقم (1)</div>`;
        const diagonalWatermarkHtml = pMeta.isDuplicate
            ? `<div style="position:absolute; top:44%; left:50%; transform:translate(-50%, -50%) rotate(-26deg); width:96%; text-align:center; font-size:1.85rem; font-weight:900; color:rgba(220,38,38,0.22); border:4px double rgba(220,38,38,0.28); padding:14px 10px; border-radius:14px; pointer-events:none; z-index:10; white-space:normal; line-height:1.35;">نسخة مكررة رقم (${pMeta.printNumber}) — بدل فاقد — لا يُصرف ولا يُسلّم بها بضاعة<br><span style="font-size:1rem;">طُبع بواسطة: ${pMeta.printedBy} | ${pMeta.printedAtExact}</span></div>`
            : '';

        return `
            <div class="voucher-card" style="position:relative; overflow:hidden; ${idx < totalBranches - 1 ? 'page-break-after:always; margin-bottom:28px; border-bottom:3px dashed #64748b; padding-bottom:24px;' : ''}">
                ${diagonalWatermarkHtml}
                <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:3px solid #0f172a; padding-bottom:12px; margin-bottom:14px;">
                    <div>
                        <div style="display:inline-block; background:#0f172a; color:#fff; padding:4px 12px; border-radius:6px; font-weight:900; font-size:0.85rem; margin-bottom:6px;">
                            ✂️ إذن صرف مقسّم — القسم (${idx + 1}) من (${totalBranches})
                        </div>
                        ${copyBadgeHtml}
                        <div style="font-size:0.76rem; color:#334155; font-weight:900; margin-bottom:4px;">👤 الموظف الطابع: ${pMeta.printedBy} &nbsp;|&nbsp; ⏱️ وقت الطباعة بالثانية: <span style="font-family:monospace;" dir="ltr">${pMeta.printedAtExact}</span> &nbsp;|&nbsp; 🔐 رمز الصرف الوحيد: <span style="font-family:monospace;">${pMeta.singleUseToken}</span></div>
                        <h2 style="margin:0; font-size:1.45rem;">🚚 إذن تسليم وصرف بضاعة رقم: <span style="font-family:monospace; direction:ltr; display:inline-block;">#${invNo}</span></h2>
                        <p style="margin:6px 0 0; font-weight:900; font-size:0.95rem;">
                            📌 الإذن المرجعي الأصلي: <span style="font-family:monospace;">#${rootNo}</span> &nbsp;|&nbsp;
                            🔢 رقم عملية التقسيم: <span style="font-family:monospace;">#${splitSeq}</span> &nbsp;|&nbsp;
                            🏷️ القسم الفرعي: <span style="font-family:monospace;">${idx + 1}/${totalBranches}</span>
                        </p>
                        <p style="margin:4px 0 0; font-weight:800;">👤 العميل: ${custName} &nbsp;|&nbsp; المستلم: ${receiver} &nbsp;|&nbsp; 🚛 المركبة: ${truck}</p>
                        <p style="margin:4px 0 0; font-weight:800;">📅 التاريخ: ${inv.date || new Date().toISOString().slice(0, 10)}</p>
                    </div>
                    <div style="text-align:center;">
                        <img src="${qrImgUrl}" style="width:115px; height:115px; border:2px solid #000; border-radius:10px;">
                        <div style="font-size:0.7rem; font-weight:900; margin-top:3px;">امسح للصرف الفوري (#${invNo})</div>
                    </div>
                </div>
                <table style="width:100%; border-collapse:collapse; margin-top:10px;">
                    <thead>
                        <tr style="background:#064e3b; color:#fff;">
                            <th style="padding:9px; border:1px solid #000; width:50px;">#</th>
                            <th style="padding:9px; border:1px solid #000; text-align:right;">الصنف</th>
                            <th style="padding:9px; border:1px solid #000;">الكمية المعتمدة بهذا القسم</th>
                            <th style="padding:9px; border:1px solid #000;">المعادل بالوحدات الفرعية</th>
                        </tr>
                    </thead>
                    <tbody>${rowsHtml}</tbody>
                </table>
                <div style="display:flex; justify-content:space-between; margin-top:32px; font-weight:900;">
                    <div>توقيع أمين المستودع: ________________</div>
                    <div>توقيع السائق / المستلم: ________________</div>
                    <div>ختم بوابة الخروج: ________________</div>
                </div>
            </div>
        `;
    }).join('');

    const w = window.open('', '_blank', 'width=940,height=780');
    if (!w) return;
    w.document.write(`
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="UTF-8">
            <title>أذونات الصرف المقسمة - أصل #${rootNo} - تقسيم #${splitSeq}</title>
            <style>
                @page { size: A4 portrait; margin: 10mm; }
                body { font-family: 'Cairo', 'Tajawal', sans-serif; padding: 16px; color: #000; margin: 0 auto; max-width: 210mm; box-sizing: border-box; }
                body.compact-two-per-page .voucher-card { page-break-after: auto !important; margin-bottom: 18px !important; padding-bottom: 14px !important; }
                body.thermal-80mm { max-width: 78mm !important; padding: 4mm !important; font-size: 11px !important; }
                body.thermal-80mm h2 { font-size: 14px !important; }
                body.thermal-80mm table th, body.thermal-80mm table td { padding: 4px !important; font-size: 10.5px !important; }
                body.thermal-80mm img { width: 80px !important; height: 80px !important; }
                @media print { .no-print { display: none !important; } body { padding: 0 !important; } }
            </style>
        </head>
        <body class="compact-two-per-page">
            <div class="no-print" style="margin-bottom:16px; padding:10px 16px; background:#0f172a; color:#fff; border-radius:10px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                <strong>🖨️ جاهز للطباعة الموزونة: ${totalBranches} أذونات صرف مقسمة من الإذن المرجعي #${rootNo} (تقسيم #${splitSeq})</strong>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <button onclick="document.body.classList.remove('thermal-80mm'); document.body.classList.toggle('compact-two-per-page')" style="background:#3b82f6; color:#fff; border:none; padding:8px 12px; border-radius:8px; font-weight:900; cursor:pointer;">📄 مقاس A4 رسمي</button>
                    <button onclick="document.body.classList.toggle('thermal-80mm')" style="background:#f59e0b; color:#000; border:none; padding:8px 12px; border-radius:8px; font-weight:900; cursor:pointer;">🧾 مقاس كاشير حراري (80mm)</button>
                    <button onclick="window.print()" style="background:#10b981; color:#fff; border:none; padding:8px 18px; border-radius:8px; font-weight:900; cursor:pointer;">🖨️ طباعة / حفظ PDF الآن</button>
                </div>
            </div>
            ${pagesHtml}
            <script>window.onload = () => { setTimeout(() => window.print(), 350); };<\/script>
        </body>
        </html>
    `);
    w.document.close();
};

window.previewCurrentSplitVouchersBeforeSave = function(onlySecIdx = null) {
    if (!activeSplitInvoice) return;
    if (typeof window.enforceSplitPrintAfterSaveLock === 'function') {
        if (!window.enforceSplitPrintAfterSaveLock(activeSplitInvoice)) return;
    }
    window.saveCurrentSplitDraftState();
    const inv = activeSplitInvoice;
    const S = window.splitSectionsCount || 2;
    const rootNo = window.getRootInvoiceNo(inv);
    const splitSeq = Math.max(1, parseInt(window.currentSplitOperationSeq, 10) || window.getNextSplitSequenceNo());

    const draftVouchers = [];
    for (let s = 0; s < S; s++) {
        if (onlySecIdx !== null && onlySecIdx !== s) continue;
        const secItems = [];
        (inv.items || []).forEach((item, idx) => {
            const inp = document.getElementById(`split-qty-s${s}-i${idx}`);
            const q = inp ? (parseFloat(inp.value) || 0) : ((inv._splitDraftQtys?.[idx]?.[s]) || 0);
            if (q > 0) {
                secItems.push({ ...item, qty: q, quantity: q });
            }
        });
        const secMeta = window._splitSectionMeta?.[s] || {};
        draftVouchers.push({
            ...inv,
            invoiceNo: `${rootNo}/${splitSeq}/${s + 1}`,
            id: `${rootNo}/${splitSeq}/${s + 1}`,
            items: secItems,
            receiverName: secMeta.receiverName || inv.receiverName || inv.customerName || '',
            truckPlate: secMeta.truckPlate || inv.truckPlate || ''
        });
    }
    if (draftVouchers.length > 0) {
        window.printSplitVouchersBatch(draftVouchers, rootNo, splitSeq);
    }
};

window.printSplitFamilyVouchers = function(invIdentifier) {
    const allSales = JSON.parse(localStorage.getItem('erp_sales_invoices_v1') || '[]');
    const target = allSales.find(x => String(x.invoiceNo || x.id) === String(invIdentifier));
    const rootNo = target ? window.getRootInvoiceNo(target) : window.getRootInvoiceNo(invIdentifier);
    if (!rootNo) return;
    const familyBranches = allSales.filter(x => !x.deleted && !x.wasSplit && window.getRootInvoiceNo(x) === rootNo && String(x.invoiceNo || x.id) !== rootNo);
    const listToPrint = familyBranches.length > 0 ? familyBranches : (target ? [target] : []);
    if (listToPrint.length > 0) {
        const splitSeq = listToPrint[0].splitBatchNo || 1;
        window.printSplitVouchersBatch(listToPrint, rootNo, splitSeq);
    }
};

window.openSplitGenealogyModal = function(invIdentifier) {
    const allSales = JSON.parse(localStorage.getItem('erp_sales_invoices_v1') || '[]');
    const target = allSales.find(x => String(x.invoiceNo || x.id) === String(invIdentifier));
    const rootNo = target ? window.getRootInvoiceNo(target) : window.getRootInvoiceNo(invIdentifier);
    if (!rootNo) return;

    const family = allSales.filter(x => window.getRootInvoiceNo(x) === rootNo);
    const rootDoc = family.find(x => String(x.invoiceNo || x.id) === rootNo) || target;
    const activeBranches = family.filter(x => !x.deleted && !x.wasSplit && String(x.invoiceNo || x.id) !== rootNo);
    const archivedSplits = family.filter(x => x.wasSplit);

    let modal = document.getElementById('split-genealogy-tree-modal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'split-genealogy-tree-modal';
        modal.style.cssText = 'display:none; position:fixed; inset:0; background:rgba(2,6,23,0.88); backdrop-filter:blur(12px); z-index:9999999; align-items:center; justify-content:center; direction:rtl; font-family:"Tajawal",sans-serif; padding:16px;';
        document.body.appendChild(modal);
    }

    const branchesRows = activeBranches.map((b, i) => {
        const bNo = String(b.invoiceNo || b.id);
        const escBNo = bNo.replace(/'/g, "\\'");
        const info = window.parseSplitInvoiceParts(b);
        const isDel = b.isDelivered === true || b.deliveryStatus === 'delivered' || b.deliveryStatus === 'Admin_Closed';
        const isPartial = !isDel && b.deliveryStatus === 'partial';
        const itemsTxt = (b.items || []).map(it => {
            const m = window.resolveSplitItemUnitMeta(it);
            return `${m.name}: <b>${it.qty ?? it.quantity ?? 0} ${m.primaryUnit}</b>`;
        }).join(' ، ');
        const statusBadge = isDel
            ? `<span style="background:rgba(16,185,129,0.2); border:1px solid #10b981; color:#6ee7b7; padding:3px 10px; border-radius:99px; font-size:0.76rem; font-weight:900;">✅ تم الصرف (${b.deliveryNo || 'GDN'})</span>`
            : (isPartial
                ? `<span style="background:rgba(245,158,11,0.2); border:1px solid #f59e0b; color:#fcd34d; padding:3px 10px; border-radius:99px; font-size:0.76rem; font-weight:900;">🌗 تسليم جزئي</span>`
                : `<span style="background:rgba(56,189,248,0.18); border:1px solid #38bdf8; color:#7dd3fc; padding:3px 10px; border-radius:99px; font-size:0.76rem; font-weight:900;">⏳ جاهز للصرف</span>`);

        return `
            <tr style="border-bottom:1px solid rgba(255,255,255,0.08);">
                <td style="padding:10px; font-family:'Outfit',monospace; font-weight:900; color:#38bdf8; font-size:1.05rem;">#${bNo}</td>
                <td style="padding:10px; text-align:center;"><span style="background:rgba(236,72,153,0.18); border:1px solid rgba(244,114,182,0.45); color:#f9a8d4; padding:2px 9px; border-radius:99px; font-weight:900; font-size:0.8rem;">تقسيم #${info.splitBatchNo} • قسم ${info.splitBranchIndex}/${info.splitTotalBranches}</span></td>
                <td style="padding:10px; color:#f8fafc; font-size:0.88rem;">${itemsTxt}</td>
                <td style="padding:10px; text-align:center; font-family:monospace; font-weight:900; color:#10b981;">${(parseFloat(b.grandTotal || b.total || 0)).toLocaleString()} ${b.currency || 'SDG'}</td>
                <td style="padding:10px; text-align:center;">${statusBadge}</td>
                <td style="padding:10px; text-align:center;">
                    <div style="display:flex; gap:6px; justify-content:center;">
                        ${!isDel ? `
                        <button onclick="document.getElementById('split-genealogy-tree-modal').style.display='none'; if(typeof openWorldClassDeliveryModal==='function'){openDeliveryHub(); setTimeout(()=>openWorldClassDeliveryModal('${escBNo}'),60);}" class="kinetic-glow-arm kinetic-arm-emerald" style="padding:4px 10px; border-radius:7px; font-size:0.76rem; font-weight:900; cursor:pointer;">📦 صرف</button>
                        <button onclick="document.getElementById('split-genealogy-tree-modal').style.display='none'; window.openSplitForInvoiceFromDelivery('${escBNo}');" class="kinetic-glow-arm kinetic-arm-pink" style="padding:4px 10px; border-radius:7px; font-size:0.76rem; font-weight:900; cursor:pointer;">✂️ تقسيم إضافي</button>
                        ` : ''}
                        <button onclick="if(typeof printOfficialGdnGatePass==='function') printOfficialGdnGatePass('${escBNo}');" class="kinetic-glow-arm kinetic-arm-cyan" style="padding:4px 10px; border-radius:7px; font-size:0.76rem; font-weight:900; cursor:pointer;">🖨️ طباعة</button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');

    modal.innerHTML = `
        <div style="width:95vw; max-width:1050px; max-height:90vh; overflow-y:auto; background:linear-gradient(160deg, #070c18, #0f172a, #170d26); border:2px solid rgba(236,72,153,0.55); border-radius:20px; padding:22px; box-shadow:0 30px 90px rgba(0,0,0,0.9), 0 0 40px rgba(236,72,153,0.25); color:#fff;">
            <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1.5px solid rgba(236,72,153,0.3); padding-bottom:12px; margin-bottom:16px;">
                <div>
                    <h3 style="margin:0; font-size:1.3rem; font-weight:900; color:#f8fafc;">🌳 شجرة النسب والتتبع للإذن المرجعي الأصلي <span style="color:#38bdf8; font-family:'Outfit',monospace;">#${rootNo}</span></h3>
                    <p style="margin:4px 0 0; font-size:0.84rem; color:#cbd5e1;">العميل: <b>${rootDoc?.customerName || 'عميل نقدي'}</b> • عدد الأقسام الفرعية النشطة: <b>${activeBranches.length}</b> • عمليات التقسيم المسجلة: <b>${archivedSplits.length}</b></p>
                </div>
                <button onclick="document.getElementById('split-genealogy-tree-modal').style.display='none'" style="background:rgba(239,68,68,0.2); border:1px solid rgba(239,68,68,0.5); color:#fca5a5; border-radius:10px; padding:6px 14px; font-weight:900; cursor:pointer;">✕ إغلاق</button>
            </div>
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="background:rgba(15,23,42,0.9); color:#94a3b8; font-size:0.82rem;">
                        <th style="padding:10px; text-align:right;">رقم الإذن الفرعي</th>
                        <th style="padding:10px; text-align:center;">رقم التقسيم والفرع</th>
                        <th style="padding:10px; text-align:right;">الأصناف والكميات</th>
                        <th style="padding:10px; text-align:center;">القيمة</th>
                        <th style="padding:10px; text-align:center;">حالة التسليم</th>
                        <th style="padding:10px; text-align:center;">إجراءات مباشرة</th>
                    </tr>
                </thead>
                <tbody>
                    ${branchesRows || `<tr><td colspan="6" style="padding:24px; text-align:center; color:#94a3b8;">لا توجد فروع نشطة</td></tr>`}
                </tbody>
            </table>
        </div>
    `;
    modal.style.display = 'flex';
};

// Keydown delegation for payment inputs to allow standard digit input without artificial limits
document.addEventListener('keydown', function(event) {
    const input = event.target;
    if (!(input.id === 'pay-cash-amount' || input.classList.contains('bt-amount-input') || input.classList.contains('ch-amount-input'))) {
        return;
    }
    
    // Allow control keys
    if (event.key === 'Backspace' || event.key === 'Delete' || event.key === 'ArrowLeft' || event.key === 'ArrowRight' || 
        event.key === 'ArrowUp' || event.key === 'ArrowDown' || event.key === 'Tab' || event.key === 'Escape' || event.key === 'Enter') {
        return;
    }
    
    // Only intercept non-digit and non-dot characters
    const isDigit = /^[0-9]$/.test(event.key);
    const isDot = event.key === '.';
    if (!isDigit && !isDot) {
        if (!event.ctrlKey && !event.metaKey && event.key.length === 1) {
            event.preventDefault();
        }
        return;
    }
});

// Blur delegation to format payment inputs to 2 decimal places
document.addEventListener('blur', function(event) {
    const input = event.target;
    if (input.id === 'pay-cash-amount' || input.classList.contains('bt-amount-input') || input.classList.contains('ch-amount-input')) {
        const val = parseFloat(input.value) || 0;
        input.value = val.toFixed(2);
    }
}, true);

// Focus delegation to clear zero values instantly on click/focus
document.addEventListener('focus', function(event) {
    const input = event.target;
    if (input.id === 'pay-cash-amount' || input.classList.contains('bt-amount-input') || input.classList.contains('ch-amount-input')) {
        const val = parseFloat(input.value) || 0;
        if (val === 0) {
            input.value = '';
        }
    }
}, true);

// ════════════════════════════════════════
//  SALES POSTING SYSTEM
// ════════════════════════════════════════

function revertSalesInvoiceEffects(invNo, revertInventory = true) {
    let oldInvStr = localStorage.getItem('erp_inv_' + invNo);
    let oldInv = null;
    if (oldInvStr) {
        try { oldInv = JSON.parse(oldInvStr); } catch(e) {}
    }
    if (!oldInv) {
        let allSales = JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || [];
        oldInv = allSales.find(inv => inv.invoiceNo === invNo || inv.id === invNo);
    }
    if (!oldInv) return;

    let hadEffects = oldInv.effectsApplied === true;
    if (oldInv.effectsApplied === undefined) {
        hadEffects = (oldInv.status !== 'preliminary' && oldInv.saleType !== 'preliminary');
    }

    const grandAmount = parseFloat(oldInv.grandTotal) || 0;

    if (hadEffects) {
        // 1. Revert Customer Balance
        let creditRevertAmount = 0;
        if (oldInv.paymentMethod === 'hybrid' || oldInv.paymentMethod === 'multipay') {
            creditRevertAmount = parseFloat(oldInv.creditAmount) || 0;
        } else if (oldInv.paymentMethod === 'credit') {
            creditRevertAmount = grandAmount;
        }
        if (creditRevertAmount > 0 && oldInv.customer && oldInv.customer !== 'walk-in') {
            adjustSalesPartnerBalance(oldInv.customer, -creditRevertAmount);
        }

        // 2. Revert Bank/Safe Balance
        let banks = JSON.parse(localStorage.getItem('erp_banks_v1')) || [];
        let safes = JSON.parse(localStorage.getItem('erp_safes_v1')) || [];
        
        if (oldInv.paymentMethod === 'hybrid' || oldInv.paymentMethod === 'multipay') {
            if (oldInv.cashAmount > 0 && oldInv.paymentAccountId) {
                const bIdx = banks.findIndex(b => b.id === oldInv.paymentAccountId);
                if (bIdx > -1) banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) - parseFloat(oldInv.cashAmount);
                else {
                    const sIdx = safes.findIndex(s => s.id === oldInv.paymentAccountId);
                    if (sIdx > -1) safes[sIdx].currentBalance = (parseFloat(safes[sIdx].currentBalance) || 0) - parseFloat(oldInv.cashAmount);
                }
            }
            const oldCurRev = String(oldInv.currency || 'SDG').toUpperCase();
            const oldFxRev = oldCurRev === 'SDG' ? 1 : (parseFloat(oldInv.exchangeRate || oldInv.systemExchangeRate) || 1);
            if (oldInv.bankTransfers && oldInv.bankTransfers.length > 0) {
                oldInv.bankTransfers.forEach(bt => {
                    const btLoc = (parseFloat(bt.amount) || 0) * oldFxRev;
                    const bIdx = banks.findIndex(b => String(b.id) === String(bt.bankAccountId));
                    if (bIdx > -1) banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) - btLoc;
                });
            }
            localStorage.setItem('erp_banks_v1', JSON.stringify(banks));
            localStorage.setItem('erp_safes_v1', JSON.stringify(safes));
        } else if (oldInv.paymentMethod !== 'credit' && oldInv.paymentMethod !== 'check' && oldInv.paymentMethod !== 'cheque' && oldInv.paymentAccountId) {
            const oldCurRev2 = String(oldInv.currency || 'SDG').toUpperCase();
            const oldFxRev2 = oldCurRev2 === 'SDG' ? 1 : (parseFloat(oldInv.exchangeRate || oldInv.systemExchangeRate) || 1);
            const grandLocRev = grandAmount * oldFxRev2;
            const bIdx = banks.findIndex(b => String(b.id) === String(oldInv.paymentAccountId));
            if (bIdx > -1) {
                banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) - grandLocRev;
                localStorage.setItem('erp_banks_v1', JSON.stringify(banks));
            } else if (oldInv.paymentMethod !== 'bank') {
                const sIdx = safes.findIndex(s => String(s.id) === String(oldInv.paymentAccountId));
                if (sIdx > -1) {
                    safes[sIdx].currentBalance = (parseFloat(safes[sIdx].currentBalance) || 0) - grandLocRev;
                    localStorage.setItem('erp_safes_v1', JSON.stringify(safes));
                }
            }
        }
    }

    const oldDelStatus = String(oldInv.deliveryStatus || oldInv.status || '');
    const wasNeverDelivered = (oldDelStatus === 'pending_delivery' || oldDelStatus === 'pending' || oldDelStatus === 'reserved' || oldDelStatus === 'preliminary' || oldInv.saleType === 'preliminary' || (oldInv.isDelivered === false && oldDelStatus !== 'partial'));
    if (revertInventory && !wasNeverDelivered) {
        // 3. Revert Inventory ONLY for quantities actually delivered (base units + canonical warehouseId)
        let currentInvData = JSON.parse(localStorage.getItem('erp_inventory_v1')) || [];
        let erpItemsMaster = JSON.parse(localStorage.getItem('erp_items_v1')) || [];
        const mainWh = oldInv.deliveredWarehouse || oldInv.warehouseId || oldInv.warehouse || 'wh-001';
        if (oldInv.items && Array.isArray(oldInv.items)) {
            for (const row of oldInv.items) {
                const item = ITEMS.find(i => String(i.id) === String(row.itemId));
                if (!item) continue;
                let selectedUnitFactor = parseFloat(row.customFactor ?? row.factor ?? 1) || 1;
                let convF = parseFloat(item.conversionFactor) || 1;
                let baseQty = 0;
                if (oldDelStatus === 'partial') {
                    const delQ = parseFloat(row.deliveredQty) || 0;
                    if (delQ <= 0) continue;
                    baseQty = delQ * selectedUnitFactor;
                } else if (row.customBaseQty !== undefined && !isNaN(parseFloat(row.customBaseQty))) {
                    baseQty = parseFloat(row.customBaseQty);
                } else {
                    baseQty = (parseFloat(row.quantity ?? row.qty ?? 0) || 0) * selectedUnitFactor * convF;
                }
                if (baseQty <= 0) continue;

                const whId = row.warehouseId || mainWh;
                const whName = WAREHOUSES.find(w => w.id === whId)?.name || whId;
                let itemInv = currentInvData.find(inv => String(inv.itemId) === String(row.itemId) && (String(inv.warehouseId || inv.warehouse) === String(whId) || inv.warehouse === whName));
                if (itemInv) {
                    itemInv.warehouseId = whId;
                    itemInv.qty = (parseFloat(itemInv.qty) || parseFloat(itemInv.quantity) || 0) + baseQty;
                } else {
                    currentInvData.push({ itemId: row.itemId, warehouse: whId, warehouseId: whId, qty: baseQty, minQty: 10 });
                }
                
                if (item.actualStock && item.actualStock[whId] !== undefined) {
                    item.actualStock[whId] += baseQty;
                }
                const dbIt = erpItemsMaster.find(x => x && String(x.id) === String(row.itemId));
                if (dbIt) {
                    if (dbIt.stock && typeof dbIt.stock === 'object' && !Array.isArray(dbIt.stock)) {
                        dbIt.stock[whId] = (parseFloat(dbIt.stock[whId]) || 0) + baseQty;
                        dbIt.currentStock = Object.entries(dbIt.stock).filter(([k]) => k !== 'PENDING_RECEIPT').reduce((a, [, b]) => a + (parseFloat(b) || 0), 0);
                    } else {
                        dbIt.currentStock = (parseFloat(dbIt.currentStock ?? dbIt.quantity ?? dbIt.stock ?? 0) || 0) + baseQty;
                        dbIt.stock = dbIt.currentStock;
                    }
                    dbIt.quantity = dbIt.currentStock; dbIt.qty = dbIt.currentStock; dbIt.stockQty = dbIt.currentStock;
                    if (Array.isArray(dbIt.units) && dbIt.units[0]) dbIt.units[0].stock = dbIt.currentStock;
                }
            }
        }
        localStorage.setItem('erp_inventory_v1', JSON.stringify(currentInvData));
        localStorage.setItem('erp_items_v1', JSON.stringify(erpItemsMaster));
    }
}

function updateSalesPostingStatusBar(status) {
    const bar = document.getElementById('posting-status-bar');
    const icon = document.getElementById('posting-status-icon');
    const text = document.getElementById('posting-status-text');
    const desc = document.getElementById('posting-status-desc');
    const actions = document.getElementById('posting-status-actions');
    
    if (!bar) return;

    if (window.isInvoiceLocked) {
        bar.style.display = 'none';
        return;
    }

    const postingMode = window.getPostingMode ? window.getPostingMode() : (localStorage.getItem('erp_posting_mode') || 'manual');
    
    if (postingMode === 'auto' || status === 'new' || status === 'preliminary' || status === 'draft') {
        bar.style.display = 'none';
        
        // Remove immutability if it was set
        document.querySelectorAll('input, select, textarea').forEach(el => {
            if (el.hasAttribute('data-immutability-locked')) {
                el.disabled = false;
                el.removeAttribute('data-immutability-locked');
            }
        });
        const saveBtn = document.querySelector('.btn-save');
        if (saveBtn) {
            saveBtn.style.display = 'flex';
        }
        return;
    }

    bar.style.display = 'flex';
    
    const invNo = document.getElementById('hdr-inv-no').value;

    if (status === 'posted') {
        bar.style.background = 'rgba(16, 185, 129, 0.1)';
        bar.style.borderColor = 'rgba(16, 185, 129, 0.3)';
        icon.innerText = '✅';
        text.innerText = 'فاتورة مُرحّلة';
        text.style.color = '#10b981';
        desc.innerText = 'تم إثبات الأثر المالي لهذه الفاتورة على الأرصدة.';
        
        actions.innerHTML = `
            <button onclick="unpostSalesInvoice('${invNo}')" style="background: rgba(239, 68, 68, 0.2); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.4); padding: 8px 16px; border-radius: 8px; cursor: pointer; font-weight: bold;">
                ↩️ إلغاء الترحيل
            </button>
        `;
        
        // Make form immutable
        document.querySelectorAll('input, select, textarea').forEach(el => {
            if (!el.disabled && el.id !== 'search-input') {
                el.disabled = true;
                el.setAttribute('data-immutability-locked', 'true');
            }
        });
        const saveBtn = document.querySelector('.btn-save');
        if (saveBtn) {
            saveBtn.style.display = 'none';
        }
        
    } else {
        // Confirmed but not posted (pending_delivery)
        bar.style.background = 'rgba(245, 158, 11, 0.1)';
        bar.style.borderColor = 'rgba(245, 158, 11, 0.3)';
        icon.innerText = '⏳';
        text.innerText = 'بانتظار الترحيل';
        text.style.color = '#f59e0b';
        desc.innerText = 'الفاتورة مؤكدة ولكن لم يتم ترحيلها لتؤثر في الأرصدة.';
        
        actions.innerHTML = `
            <button onclick="postSalesInvoice('${invNo}')" style="background: rgba(16, 185, 129, 0.2); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.4); padding: 8px 16px; border-radius: 8px; cursor: pointer; font-weight: bold;">
                🚀 ترحيل الآن
            </button>
        `;
        
        // Ensure form is mutable
        document.querySelectorAll('input, select, textarea').forEach(el => {
            if (el.hasAttribute('data-immutability-locked')) {
                el.disabled = false;
                el.removeAttribute('data-immutability-locked');
            }
        });
        const saveBtn = document.querySelector('.btn-save');
        if (saveBtn) {
            saveBtn.style.display = 'flex';
        }
    }
}

function postSalesInvoice(invNo) {
    if (!invNo) return;
    
    let str = localStorage.getItem('erp_inv_' + invNo);
    if (!str) return;
    
    let oldInv = null;
    try { oldInv = JSON.parse(str); } catch(e) { return; }
    
    if (oldInv.status === 'posted' || oldInv.isPosted === true) {
        showToast('الفاتورة مُرحلة مسبقاً', 'warning');
        return;
    }

    // If effects were already applied immediately on Save, approve/post for Audit Review without double-counting
    if (!oldInv.effectsApplied) {
        const grandAmount = parseFloat(oldInv.grandTotal) || 0;
        let banks = JSON.parse(localStorage.getItem('erp_banks_v1')) || [];
        if ((oldInv.paymentMethod === 'hybrid' || oldInv.paymentMethod === 'multipay') && oldInv.cashAmount > 0 && oldInv.paymentAccountId) {
            const bIdx = banks.findIndex(b => b.id === oldInv.paymentAccountId);
            if (bIdx > -1) banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) + parseFloat(oldInv.cashAmount);
        } else if (oldInv.paymentMethod !== 'credit' && oldInv.paymentMethod !== 'hybrid' && oldInv.paymentMethod !== 'multipay' && oldInv.paymentAccountId) {
            const bIdx = banks.findIndex(b => b.id === oldInv.paymentAccountId);
            if (bIdx > -1) banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) + grandAmount;
        }
        if (oldInv.bankTransfers && oldInv.bankTransfers.length > 0) {
            oldInv.bankTransfers.forEach(bt => {
                const bIdx = banks.findIndex(b => b.id === bt.bankAccountId);
                if (bIdx > -1) banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) + parseFloat(bt.amount);
            });
        }
        localStorage.setItem('erp_banks_v1', JSON.stringify(banks));
        let creditRevertAmount = (oldInv.paymentMethod === 'hybrid' || oldInv.paymentMethod === 'multipay') ? (parseFloat(oldInv.creditAmount) || 0) : (oldInv.paymentMethod === 'credit' ? grandAmount : 0);
        if (creditRevertAmount > 0 && oldInv.customer && oldInv.customer !== 'walk-in') adjustSalesPartnerBalance(oldInv.customer, creditRevertAmount);
    }

    // Update invoice status
    oldInv.status = 'posted';
    oldInv.isPosted = true;
    oldInv.effectsApplied = true;
    localStorage.setItem('erp_inv_' + invNo, JSON.stringify(oldInv));
    let allSales = JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || [];
    const idx = allSales.findIndex(inv => inv.invoiceNo === invNo);
    if (idx !== -1) {
        allSales[idx].status = 'posted';
        allSales[idx].isPosted = true;
        allSales[idx].effectsApplied = true;
        localStorage.setItem('erp_sales_invoices_v1', JSON.stringify(allSales));
    }
    
    updateSalesPostingStatusBar('posted');
    showToast('✅ تم ترحيل الفاتورة بنجاح', 'success');
}

async function unpostSalesInvoice(invNo) {
    if (!invNo) return;

    const okUnpost = typeof window.showCenteredConfirmModal === 'function'
        ? await window.showCenteredConfirmModal({ title: 'إلغاء ترحيل الفاتورة', badge: 'عكس القيود', icon: '↩️', tone: 'danger', message: `هل أنت متأكد من إلغاء ترحيل الفاتورة رقم (${invNo})؟\nسيتم عكس جميع التأثيرات المالية والمخزنية.`, confirmText: '✅ نعم، إلغاء الترحيل', cancelText: '✕ تراجع' })
        : confirm('هل أنت متأكد من إلغاء ترحيل هذه الفاتورة؟ سيتم عكس التأثيرات المالية.');
    if (!okUnpost) return;
    
    revertSalesInvoiceEffects(invNo, false);
    
    let str = localStorage.getItem('erp_inv_' + invNo);
    if (!str) return;
    let oldInv = null;
    try { oldInv = JSON.parse(str); } catch(e) { return; }
    
    oldInv.status = 'pending_delivery';
    oldInv.effectsApplied = false;
    localStorage.setItem('erp_inv_' + invNo, JSON.stringify(oldInv));
    
    let allSales = JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || [];
    const idx = allSales.findIndex(inv => inv.invoiceNo === invNo);
    if (idx !== -1) {
        allSales[idx].status = 'pending_delivery';
        allSales[idx].effectsApplied = false;
        localStorage.setItem('erp_sales_invoices_v1', JSON.stringify(allSales));
    }
    
    updateSalesPostingStatusBar('pending_delivery');
    showToast('↩️ تم إلغاء ترحيل الفاتورة بنجاح', 'success');
}

// Deep Drill-down & ?action=new handler
document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const invoiceId = urlParams.get('id') || urlParams.get('edit') || urlParams.get('inv');
    const actionParam = urlParams.get('action');
    if (invoiceId) {
        if (typeof openInvoiceEditor === 'function') {
            openInvoiceEditor('pending_delivery', false, true);
        } else {
            const hv = document.getElementById('sales-hub-view');
            const ev = document.getElementById('invoice-editor-view');
            if (hv) hv.style.display = 'none';
            if (ev) ev.style.display = 'flex';
        }
        setTimeout(() => {
            if (typeof loadInvoiceFromStorage === 'function') loadInvoiceFromStorage(invoiceId);
        }, 160);
    } else if (actionParam === 'delivery' || actionParam === 'gdn') {
        setTimeout(() => {
            if (typeof openDeliveryHub === 'function') openDeliveryHub();
        }, 20);
    } else if (actionParam === 'split') {
        if (typeof openSplitInvoiceView === 'function') openSplitInvoiceView(true);
    } else if (actionParam === 'new' || actionParam === 'direct' || actionParam === 'pending_delivery' || actionParam === 'preliminary' || actionParam === 'proforma') {
        if (typeof openInvoiceEditor === 'function') {
            openInvoiceEditor(actionParam === 'new' || actionParam === 'direct' ? 'pending_delivery' : (actionParam === 'proforma' ? 'preliminary' : actionParam), false, true);
        }
    }
});

// ══════════════════════════════════════════════════════════════════════════
// EXPORT INVOICE DATA FOR WHATSAPP SUITE (Sales)
// ══════════════════════════════════════════════════════════════════════════
window.getSalesInvoiceDataForWA = function(invoiceNo = null) {
    if (invoiceNo) {
        if (window._lastSubmittedSalesInvoice && String(window._lastSubmittedSalesInvoice.invoiceNo) === String(invoiceNo)) {
            return window._lastSubmittedSalesInvoice;
        }
        try {
            const raw = localStorage.getItem('erp_inv_' + invoiceNo);
            if (raw) return JSON.parse(raw);
        } catch(e) {}
        try {
            const list = JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || [];
            const found = list.find(i => String(i.invoiceNo) === String(invoiceNo));
            if (found) return found;
        } catch(e) {}
    }

    if (currentViewedInvoiceNo) {
        try {
            const raw = localStorage.getItem('erp_inv_' + currentViewedInvoiceNo);
            if (raw) return JSON.parse(raw);
        } catch(e) {}
    }

    const invNoVal = document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || 'SAL-NEW';
    const custId = document.getElementById('hdr-customer')?.value || '';
    const custName = document.getElementById('hdr-customer-search')?.value || 'عميل نقدي';

    let custPhone = '';
    if (typeof CUSTOMERS !== 'undefined' && Array.isArray(CUSTOMERS)) {
        const c = CUSTOMERS.find(x => String(x.id) === String(custId));
        if (c && c.phone) custPhone = c.phone;
    }
    if (!custPhone && custId && custId !== 'walk-in') {
        try {
            const custs = JSON.parse(localStorage.getItem('erp_customers_v1')) || [];
            const c = custs.find(x => String(x.id) === String(custId));
            if (c) custPhone = c.whatsapp || c.phone || c.mobile || '';
        } catch(e) {}
    }

    const itemsList = (rows || []).filter(r => r && r.itemId).map(r => {
        const it = (typeof ITEMS !== 'undefined' ? ITEMS : []).find(i => String(i.id) === String(r.itemId));
        const calcs = (typeof getRowCalcs === 'function') ? getRowCalcs(r) : { total: (parseFloat(r.quantity)||0) * (parseFloat(r.price)||0) };
        return {
            itemId: r.itemId,
            name: it ? it.name : (r.name || 'صنف'),
            itemName: it ? it.name : (r.name || 'صنف'),
            unit: r.selectedUnit || (it ? it.baseUnit : 'وحدة'),
            quantity: parseFloat(r.quantity) || 0,
            qty: parseFloat(r.quantity) || 0,
            price: parseFloat(r.price) || 0,
            unitPrice: parseFloat(r.price) || 0,
            total: parseFloat(calcs.total) || 0,
            notes: r.itemNotes || r.notes || '-'
        };
    });

    const grandTotal = document.getElementById('t-grand-dynamic-loc')?.textContent || 
                       document.getElementById('t-grand')?.textContent || 
                       document.getElementById('t-grand-local')?.textContent || '0.00';
    const cur = (typeof getCurrency === 'function') ? getCurrency() : (document.getElementById('hdr-currency')?.value || 'SDG');

    return {
        invoiceNo: invNoVal,
        date: document.getElementById('hdr-date')?.value || new Date().toISOString().split('T')[0],
        customer: custId,
        customerName: custName,
        customerPhone: custPhone,
        currency: cur,
        items: itemsList,
        grandTotal: grandTotal,
        paymentMethod: document.getElementById('hdr-payment-method')?.value || 'cash',
        notes: document.getElementById('inv-notes')?.value || ''
    };
};

// ── Sales Linked Financial Movement Helpers (100% Parity with Purchase) ──
window.computeNextSalesFinVoucherNo = function() {
    const pfx = 'R-';
    const rx = /^R-(\d{1,6})$/i;
    const getTK = window.getTenantKey || ((k) => k);
    let max = 0;
    const dbNo = String(window.DB_NEXT_SALES_FIN_VOUCHER_NO || '').trim();
    const dbM = dbNo.match(rx);
    if (dbM) { const dn = parseInt(dbM[1], 10); if (!isNaN(dn) && dn - 1 > max && dn < 100000) max = dn - 1; }
    [getTK('erp_single_receipts_v1'), 'erp_single_receipts_v1', getTK('erp_single_payments_v1'), 'erp_single_payments_v1', 'magaies_vouchers_cache'].forEach(k => {
        try {
            const arr = JSON.parse(localStorage.getItem(k) || '[]');
            if (Array.isArray(arr)) arr.forEach(v => {
                const m = String((v && (v.voucherNo || v.id)) || '').trim().match(rx);
                if (m) { const n = parseInt(m[1], 10); if (!isNaN(n) && n > max && n < 100000) max = n; }
            });
        } catch (_) {}
    });
    return pfx + (max + 1);
};
window.openSalesInboundReceiptsDrawer = function() {
    const ov = document.getElementById('inbound-bankak-drawer-overlay');
    if (ov && ov.parentElement !== document.body) document.body.appendChild(ov);
    if (window.InboundBankakManager && typeof window.InboundBankakManager.openDrawer === 'function') {
        window.InboundBankakManager.openDrawer();
        return;
    }
    if (ov) ov.style.display = 'flex';
    let sc = document.querySelector('script[src*="inbound-bankak-drawer-core.js"]');
    if (!sc) {
        sc = document.createElement('script');
        sc.src = 'js/inbound-bankak-drawer-core.js?v=' + Date.now();
        sc.onload = () => { if (window.InboundBankakManager && window.InboundBankakManager.openDrawer) window.InboundBankakManager.openDrawer(); };
        document.body.appendChild(sc);
    } else {
        setTimeout(() => { if (window.InboundBankakManager && window.InboundBankakManager.openDrawer) window.InboundBankakManager.openDrawer(); }, 180);
    }
};
window.findSalesLinkedFinRecord = function(invNo) {
    const cleanInv = String(invNo || '').trim().replace(/^#/, '');
    if (!cleanInv || cleanInv === '---') return { isSavedInvoice: false, voucherNo: '', record: null };
    const getTK = window.getTenantKey || ((k) => k);
    let foundInv = null, isSavedInvoice = (typeof currentViewedInvoiceNo !== 'undefined' && String(currentViewedInvoiceNo || '').trim().replace(/^#/, '') === cleanInv);
    try { const raw = localStorage.getItem('erp_inv_' + cleanInv); if (raw) { foundInv = JSON.parse(raw); isSavedInvoice = true; } } catch (_) {}
    let linkedNo = (foundInv && foundInv.linkedFinancialVoucherNo) ? String(foundInv.linkedFinancialVoucherNo).trim() : '';
    let linkedRec = null;
    for (const k of Array.from(new Set([getTK('erp_single_receipts_v1'), 'erp_single_receipts_v1', 'magaies_vouchers_cache']))) {
        try {
            const arr = JSON.parse(localStorage.getItem(k) || '[]');
            if (!Array.isArray(arr)) continue;
            const hit = arr.find(r => r && !r.deleted && ((linkedNo && String(r.voucherNo || r.id || '').trim() === linkedNo) || String(r.refInvoice || '').trim().replace(/^#/, '') === cleanInv));
            if (hit) { linkedRec = hit; if (!linkedNo) linkedNo = String(hit.voucherNo || hit.id || '').trim(); break; }
        } catch (_) {}
    }
    return { isSavedInvoice, voucherNo: linkedNo, record: linkedRec, invoice: foundInv };
};
window.refreshSalesFinSeqBadge = function() {
    const valEl = document.getElementById('sal-fin-mov-seq-val'), btnEl = document.getElementById('sal-fin-mov-seq-badge');
    if (!valEl) return;
    const curNo = (document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || '').trim();
    const info = window.findSalesLinkedFinRecord(curNo);
    if (info.isSavedInvoice) {
        valEl.textContent = info.voucherNo || '—';
        if (btnEl) { btnEl.dataset.targetVoucher = info.voucherNo || ''; btnEl.dataset.hasVoucher = info.voucherNo ? '1' : '0'; btnEl.style.opacity = info.voucherNo ? '1' : '0.68'; }
    } else {
        const nextNo = window.computeNextSalesFinVoucherNo();
        valEl.textContent = nextNo;
        if (btnEl) { btnEl.dataset.targetVoucher = nextNo; btnEl.dataset.hasVoucher = 'new'; btnEl.style.opacity = '1'; }
    }
};
window.openSalesLinkedFinMovement = function(forInvoiceNo = '') {
    const curNo = String(forInvoiceNo || document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || '').trim().replace(/^#/, '');
    const info = window.findSalesLinkedFinRecord(curNo);
    const btnEl = document.getElementById('sal-fin-mov-seq-badge');
    const vNo = info.voucherNo || (btnEl && btnEl.dataset.targetVoucher) || '';
    if (!vNo || vNo === '---' || vNo === '—') {
        if (typeof showToast === 'function') showToast('ℹ️ هذه الفاتورة لا تحتوي على تحصيل مسجل', 'info', 3000);
        return;
    }
    if (info.record) {
        const enriched = Object.assign({}, info.record);
        const srcInv = info.invoice;
        if (srcInv) {
            if ((!Array.isArray(enriched.bankTransfers) || !enriched.bankTransfers.length) && Array.isArray(srcInv.bankTransfers) && srcInv.bankTransfers.length) enriched.bankTransfers = srcInv.bankTransfers;
            if ((!Array.isArray(enriched.cheques) || !enriched.cheques.length) && Array.isArray(srcInv.cheques) && srcInv.cheques.length) enriched.cheques = srcInv.cheques;
            if (!(parseFloat(enriched.cashAmount) > 0) && parseFloat(srcInv.cashAmount || 0) > 0) enriched.cashAmount = parseFloat(srcInv.cashAmount) || 0;
        }
        try { sessionStorage.setItem('_edit_voucher_data', JSON.stringify(enriched)); } catch (_) {}
    }
    window.location.href = 'single-cash-payment.php?id=' + encodeURIComponent(vNo) + '&type=receipt';
};
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => { if (typeof window.refreshSalesFinSeqBadge === 'function') window.refreshSalesFinSeqBadge(); }, 300);
    const invEl = document.getElementById('inv-number');
    if (invEl && typeof MutationObserver !== 'undefined') new MutationObserver(() => window.refreshSalesFinSeqBadge()).observe(invEl, { childList: true, characterData: true, subtree: true });
});
