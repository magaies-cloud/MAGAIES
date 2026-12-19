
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
        let fallbackMatrix = [
            { name: 'سيخه', unitName: 'سيخه', factor: 1, price: 0 },
            { name: 'طن عددي', unitName: 'طن عددي', factor: 135, price: 0 },
            { name: 'طن وزني', unitName: 'طن وزني', factor: 140, price: 0 },
            { name: 'شيله', unitName: 'شيله', factor: 15, price: 0 }
        ];
        if (normName.includes('4') || normName.includes('اربع') || normName.includes('أربع')) {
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
   Real-time Reactive Calculations · Sequential Invoices
   ═══════════════════════════════════════════════════════ */

// Global logout function (used by sidebar)
// Global logout is handled by app.js

// ════════════════════════════════════════
//  MOCK DATA (Replace with API calls)
// ════════════════════════════════════════

let WAREHOUSES = [];
const COST_CENTERS = [];

let VENDORS = [];
let UOMS = [];
let ITEMS = [];

// ════════════════════════════════════════
// Grid settings logic removed. Using standard fixed columns.

// ════════════════════════════════════════
//  STATE
// ════════════════════════════════════════
let rows = [];
let rowIdCounter = 0;
let currentSaleType = 'direct';
let currentViewedInvoiceNo = null;

window._cachedPurchaseInvoicesRaw = null;
window._cachedPurchaseList = null;

function getPurchaseInvoicesList() {
    const rawV1 = localStorage.getItem('erp_purchase_invoices_v1') || '';
    const rawV5 = localStorage.getItem('erp_purchases_v5') || '';
    const rawLocal = localStorage.getItem('magaies_local_purchase_invoices_v1') || '';
    const rawQueue = localStorage.getItem('magaies_mobile_offline_queue_v2') || '';
    const cacheKey = rawV1.length + '|' + rawV5.length + '|' + rawLocal.length + '|' + rawQueue.length + '|' + rawV1.slice(0, 48) + '|' + rawLocal.slice(0, 48);
    if (window._cachedPurchaseInvoicesRaw === cacheKey && window._cachedPurchaseList) {
        return window._cachedPurchaseList;
    }

    const mergedMap = new Map();
    const addPur = (inv) => {
        if (!inv || typeof inv !== 'object') return;
        if (inv.deleted || inv.isDeleted || inv.isGRN || inv.isReturn) return;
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

    try { (JSON.parse(rawV1 || '[]') || []).forEach(addPur); } catch(e) {}
    try { (JSON.parse(rawV5 || '[]') || []).forEach(addPur); } catch(e) {}
    try { (JSON.parse(rawLocal || '[]') || []).forEach(addPur); } catch(e) {}
    try {
        if (window.MagaiesOffline && typeof MagaiesOffline.getQueue === 'function') {
            MagaiesOffline.getQueue().forEach(q => {
                if ((q.type === 'purchase' || q.type === 'purchase_split') && q.payload) {
                    const qNo = q.offline_id || q.tempId || q.payload.invoiceNo || q.payload.id;
                    addPur(Object.assign({ invoiceNo: qNo, id: qNo }, q.payload));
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
    const list = Array.from(mergedMap.values()).sort((a, b) => {
        const sa = extractSeqKey(a.invoiceNo || a.id);
        const sb = extractSeqKey(b.invoiceNo || b.id);
        if (sa !== sb) return sa - sb;
        return String(a.invoiceNo || '').localeCompare(String(b.invoiceNo || ''), undefined, { numeric: true });
    });

    window._cachedPurchaseInvoicesRaw = cacheKey;
    window._cachedPurchaseList = list;
    return list;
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
    if (str === null || str === undefined) return 0;
    if (typeof str === 'number') return str;
    
    let s = String(str).trim();
    if (!s) return 0;

    // Get current formatting prefs
    const prefs = JSON.parse(localStorage.getItem('num_format_prefs') || '{}');
    const thousandSep = prefs.thousandSep !== undefined ? prefs.thousandSep : ',';
    const decimalSep = prefs.decimalSep !== undefined ? prefs.decimalSep : '.';

    // Remove thousands separators
    if (thousandSep !== 'none') {
        const escapedSep = thousandSep.replace(/[-\/\\^$*+?.()|[\]{}]/g, '\\$&');
        s = s.replace(new RegExp(escapedSep, 'g'), '');
    }

    // Replace decimal separator with standard dot
    if (decimalSep !== '.') {
        const escapedDec = decimalSep.replace(/[-\/\\^$*+?.()|[\]{}]/g, '\\$&');
        s = s.replace(new RegExp(escapedDec, 'g'), '.');
    }

    let n = parseFloat(s);
    return isNaN(n) ? 0 : n;
}
function showToast(msg, type = 'success', ms = 3000) {
    if (typeof window.showUnifiedToast === 'function') {
        window.showUnifiedToast(msg, type, ms);
        return;
    }
    const c = document.getElementById('toast-container');
    if (c) {
        const existingToasts = c.querySelectorAll('.toast');
        for (let t of existingToasts) {
            if (t.innerHTML === msg) return;
        }
    }
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    t.innerHTML = msg;
    c.appendChild(t);
    setTimeout(() => { t.classList.add('hide'); setTimeout(() => t.remove(), 500); }, ms);
}
function openModal(id) { document.getElementById(id).classList.add('visible'); }
function closeModal(id) { document.getElementById(id).classList.remove('visible'); }

// ════════════════════════════════════════
//  SEQUENTIAL INVOICE NUMBER
// ════════════════════════════════════════
const SALE_PREFIX = { direct:'', split:'', delivery:'', proforma:'' };

// Peek: show the next number WITHOUT incrementing (safe for refresh)
function peekNextInvoiceNumber(type) {
    let list = getPurchaseInvoicesList();
    const t = String(type || window.currentSaleType || 'direct').toLowerCase();
    const prefixMap = { direct: 'P-', split: 'PS-', delivery: 'PD-', proforma: 'PP-' };
    const prefix = prefixMap[t] || 'P-';
    // Strict dashed sequential prefix ONLY (P-1..∞, PS-1..∞, PD-1..∞, PP-1..∞) — ignores legacy YYMM like P26110045 or timestamps
    const rx = new RegExp('^' + prefix.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '(\\d{1,6})$', 'i');
    let max = 0;
    const extractSeq = (raw) => {
        const s = String(raw || '').trim().split('/')[0];
        if (!s) return 0;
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
    if (prefix === 'P-' && window._mirrorNextPurchaseNo) {
        const mSeq = extractSeq(window._mirrorNextPurchaseNo);
        if (mSeq - 1 > max) max = mSeq - 1;
    }
    if (prefix === 'P-' && window.MagaiesOfflineSync && typeof window.MagaiesOfflineSync.getHighestKnownSeq === 'function') {
        const offMax = window.MagaiesOfflineSync.getHighestKnownSeq('save_purchase_invoice');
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
function initPurchaseApp() {
    window.refreshAllMasterData = function() {
        try {
            const _pw = JSON.parse(localStorage.getItem('erp_warehouses_v1') || '[]');
            WAREHOUSES = Array.isArray(_pw) ? _pw : [];
        } catch(e) { WAREHOUSES = []; }
        
        const isTenant12Demo = (typeof window.getTenantPrefix === 'function' && window.getTenantPrefix() === 'tenant_12_');
        if (WAREHOUSES.length === 0 && isTenant12Demo) {
            WAREHOUSES = [{ id:'w-main', name:'المخزن الرئيسي' }];
        }
        if (isTenant12Demo || WAREHOUSES.length > 0) {
            WAREHOUSES.unshift({ id: 'PENDING_RECEIPT', name: '⏳ بضاعة قيد الاستلام (لم تحدد بعد)' });
        }

        let supps = [];
        try {
            const rawSupps = localStorage.getItem('erp_suppliers_v1') || (window.getTenantKey ? localStorage.getItem(window.getTenantKey('erp_suppliers_v1')) : null);
            supps = (JSON.parse(rawSupps) || []).filter(x => !x.deleted);
            if (window.MagaieesPermissions && typeof window.MagaieesPermissions.filterEntitiesByClearance === 'function') {
                supps = window.MagaieesPermissions.filterEntitiesByClearance(supps);
            }
        } catch(e) { supps = []; }

        if ((!supps || supps.length === 0) && isTenant12Demo) {
            supps = [
                { id: 'SUP-001', code: 'SUP-001', name: 'شركة مصنع الأسعد للحديد والصلب', phone: '0123456789', currentBalance: 0, creditLimit: 50000000 },
                { id: 'SUP-002', code: 'SUP-002', name: 'شركة أوميغا للصناعات والصلب', phone: '0912345678', currentBalance: 0, creditLimit: 30000000 },
                { id: 'SUP-003', code: 'SUP-003', name: 'شركة أسمنت عطبرة المحدودة', phone: '0112345678', currentBalance: 0, creditLimit: 20000000 },
                { id: 'SUP-004', code: 'SUP-004', name: 'مجمع جياد الصناعي', phone: '0901234567', currentBalance: 0, creditLimit: 100000000 },
                { id: 'SUP-005', code: 'SUP-005', name: 'مؤسسة الهدى للتجارة والتوريدات', phone: '0123987654', currentBalance: 0, creditLimit: 15000000 },
                { id: 'SUP-006', code: 'SUP-006', name: 'شركة أسمنت بربر المحدودة', phone: '0912987654', currentBalance: 0, creditLimit: 25000000 },
                { id: 'SUP-007', code: 'SUP-007', name: 'مصنع الراجحي للحديد والصلب', phone: '0123112233', currentBalance: 0, creditLimit: 40000000 }
            ];
            try { localStorage.setItem('erp_suppliers_v1', JSON.stringify(supps)); } catch(e){}
        }

        // Include Suppliers + Customers (dual trading partners)
        let dualCusts = [];
        try { dualCusts = (JSON.parse(localStorage.getItem('erp_customers_v1') || '[]') || []).filter(x => x && !x.deleted); } catch(e) {}
        const uniquePartners = Array.from(new Map(supps.map(item => [item.id, item])).values());
        
        VENDORS = [
            { id: 'walk-in', name: 'مورد نقدي عام (Walk-in)', phone: '', code: 'SUP-CASH', ledger: 0, checks: 0, creditLimit: 0 },
            ...uniquePartners.map(s => ({
                id: s.id, name: s.name,
                phone: s.phone || '', code: s.code || '',
                ledger: parseFloat(s.currentBalance) || 0, checks: 0,
                creditLimit: s.creditLimit || 0,
                isDualPartner: Boolean(s.isDualPartner)
            })),
            ...dualCusts.filter(c => c.id && !uniquePartners.some(s => String(s.id) === String(c.id))).map(c => ({
                id: c.id, name: c.name, isCustomer: true,
                phone: c.phone || '', code: c.code || '',
                ledger: -(parseFloat(c.currentBalance ?? c.balance ?? c.openingBalance ?? 0) || 0), checks: 0,
                creditLimit: c.creditLimit || 0,
                isDualPartner: Boolean(c.isDualPartner)
            }))
        ];

        try {
            if (window._PRELOADED_UNITS && Array.isArray(window._PRELOADED_UNITS) && window._PRELOADED_UNITS.length > 0) {
                UOMS = window._PRELOADED_UNITS;
            } else {
                UOMS = JSON.parse(localStorage.getItem('erp_uoms_v1')) || JSON.parse(localStorage.getItem('erp_global_units_v1')) || [
                    {code: 'TON', name: 'طن'},
                    {code: 'KG', name: 'كيلو'},
                    {code: 'PCS', name: 'حبة'},
                    {code: 'BAG', name: 'كيس'},
                    {code: 'REBAR', name: 'سيخة / عود'},
                    {code: 'GAL', name: 'جالون'}
                ];
            }
        } catch(e) {
            UOMS = [
                {code: 'TON', name: 'طن'},
                {code: 'KG', name: 'كيلو'},
                {code: 'PCS', name: 'حبة'},
                {code: 'BAG', name: 'كيس'},
                {code: 'REBAR', name: 'سيخة / عود'},
                {code: 'GAL', name: 'جالون'}
            ];
        }

        let rawItems = [];
        if (window._PRELOADED_ITEMS && Array.isArray(window._PRELOADED_ITEMS) && window._PRELOADED_ITEMS.length > 0) {
            rawItems = window._PRELOADED_ITEMS;
        } else {
            rawItems = (JSON.parse(localStorage.getItem('erp_items_v1')) || []).filter(x => !x.deleted);
        }
        const invData = JSON.parse(localStorage.getItem('erp_inventory_v1')) || [];
        
        // Zero-Demo Policy: Purge legacy hardcoded demo items (item-001..item-005) for all tenants except protected Tenant 12
        const _curPurTid = String(localStorage.getItem('currentTenantId') || (JSON.parse(localStorage.getItem('user') || '{}').tenant_id) || '');
        if (_curPurTid !== '12' && rawItems.length > 0) {
            const _demoIds = new Set(['item-001', 'item-002', 'item-003', 'item-004', 'item-005']);
            const _cleanedItems = rawItems.filter(it => !_demoIds.has(String(it.id || '')));
            if (_cleanedItems.length !== rawItems.length) {
                rawItems = _cleanedItems;
                localStorage.setItem('erp_items_v1', JSON.stringify(rawItems));
            }
        }

        ITEMS = rawItems.map(item => {
            let stockMap = (item.stock && typeof item.stock === 'object' && !Array.isArray(item.stock)) ? Object.assign({}, item.stock) : {};
            let itemInv = invData.filter(inv => String(inv.itemId) === String(item.id));
            if (itemInv.length > 0) {
                stockMap = {};
                itemInv.forEach(inv => {
                    let whId = WAREHOUSES.find(w => w.name === inv.warehouse || String(w.id) === String(inv.warehouse))?.id || 'w-001';
                    stockMap[whId] = (stockMap[whId] || 0) + (parseFloat(inv.qty) || parseFloat(inv.quantity) || 0);
                });
            } else if (Object.keys(stockMap).length === 0) {
                const seedStock = parseFloat(item.currentStock ?? item.quantity ?? item.stock ?? item.openingBalance ?? item.openingQty ?? 0) || 0;
                if (seedStock !== 0) {
                    const defWhId = WAREHOUSES[0]?.id || 'w-001';
                    stockMap[defWhId] = seedStock;
                }
            }

            let sp = item.sellingPrice || item.salePrice || item.price || 0;
            sp = sp.toString().replace(/,/g, '');
            const baseUnit = item.baseUnit || item.mainUnit || item.unit || 'قطعة';
            const unitsArray = extractItemUnits(item);
            const totalCalcStock = Object.entries(stockMap).filter(([k]) => k !== 'PENDING_RECEIPT').reduce((a, [, b]) => a + (parseFloat(b) || 0), 0);

            return {
                ...item,
                id: item.id,
                name: item.name,
                unit: baseUnit,
                baseUnit: baseUnit,
                conversionFactor: parseFloat(item.conversionFactor) || 1,
                bundleFactor: parseFloat(item.bundleFactor) || 1,
                price: parseFloat(sp) || 0,
                sellingPrice: parseFloat(sp) || 0,
                salePrice: parseFloat(sp) || 0,
                stock: stockMap,
                currentStock: totalCalcStock,
                quantity: totalCalcStock,
                unitsArray: unitsArray,
                barcode: item.barcode || '',
                image: item.image || item.imageUrl || item.photo || item.img || item.thumbnail || ''
            };
        });

        const isInitialBoot = !window._purchaseAppInitialBootDone;
        window._purchaseAppInitialBootDone = true;

        populateDropdowns();
        if (isInitialBoot) {
            initHeader();
            if (typeof GridCustomizer !== 'undefined') {
                GridCustomizer.init('purchase_grid', 'pos-grid', () => {
                    renderGrid();
                    recalcAll();
                    initMultiPaymentSystem();
                    if (typeof loadHubTransactions === 'function') loadHubTransactions();
                    // Background sync only if PHP did not already preload items from MySQL in this request (shares master data cache)
                    if (!Array.isArray(window._PRELOADED_ITEMS) || window._PRELOADED_ITEMS.length === 0) {
                    const _purMdReq = (typeof window.__mgFetchMasterDataShared === 'function')
                        ? window.__mgFetchMasterDataShared(false)
                        : fetch('api/get_master_data.php', { credentials: 'same-origin' }).then(r => r.ok ? r.json() : null);
                    Promise.resolve(_purMdReq).then(res => {
                        if (res && res.success && res.data) {
                            if (Array.isArray(res.data.units) && res.data.units.length > 0) {
                                localStorage.setItem('erp_global_units_v1', JSON.stringify(res.data.units));
                            }
                            if (Array.isArray(res.data.items) && res.data.items.length > 0) {
                                res.data.items.forEach(dbItem => {
                                    let existing = ITEMS.find(i => String(i.id) === String(dbItem.id));
                                    if (!existing) {
                                        const baseUnit = dbItem.baseUnit || dbItem.mainUnit || dbItem.unit || 'قطعة';
                                        const unitsArr = extractItemUnits(dbItem);
                                        ITEMS.push({
                                            id: dbItem.id,
                                            name: dbItem.name || 'صنف',
                                            unit: baseUnit,
                                            baseUnit: baseUnit,
                                            conversionFactor: 1,
                                            bundleFactor: 1,
                                            price: parseFloat(dbItem.sellingPrice || dbItem.price || 0) || 0,
                                            actualStock: {},
                                            reservedStock: {},
                                            unitsArray: unitsArr,
                                            maxDiscount: dbItem.maxDiscount || 0,
                                            status: dbItem.status || 'active'
                                        });
                                    } else {
                                        existing.unitsArray = extractItemUnits(dbItem);
                                    }
                                });
                            }
                        }
                    }).catch(() => {});
                    }
                });
            } else {
                renderGrid();
                recalcAll();
                initMultiPaymentSystem();
                if (typeof loadHubTransactions === 'function') loadHubTransactions();
            }
        } else {
            // Background master-data sync: NEVER reset header, rows, or entered payments!
            if (typeof loadHubTransactions === 'function' && typeof currentPurchaseView !== 'undefined' && currentPurchaseView === 'hub') {
                loadHubTransactions();
            }
        }
    };

    window.refreshAllMasterData();

    // Auto-sync items across tabs dynamically (never interrupt active editing/payment entry)
    const localSyncChannel = new BroadcastChannel('erp_db_sync');
    localSyncChannel.addEventListener('message', (ev) => {
        if (ev.data && ev.data.type === 'SYNC_KEY') {
            if (window.isSubmitting) return;
            const key = ev.data.tenantKey || '';
            if (key.includes('erp_items_v1') || key.includes('erp_inventory_v1') || key.includes('erp_warehouses_v1') || key.includes('erp_suppliers_v1')) {
                window.refreshAllMasterData();
            }
        }
    });

    // Deep Drill-down: Check if URL has ?id= or ?action=
    const urlParams = new URLSearchParams(window.location.search);
    const invoiceId = urlParams.get('id') || urlParams.get('edit') || urlParams.get('inv');
    const actionParam = urlParams.get('action');
    if (invoiceId) {
        if (typeof openPurchaseEditor === 'function') {
            openPurchaseEditor('direct');
        } else {
            const hv = document.getElementById('purchase-hub-view');
            const ev = document.getElementById('purchase-editor-view');
            if (hv) hv.style.display = 'none';
            if (ev) ev.style.display = 'flex';
        }
        const _loadDrillInv = () => {
            if (loadInvoiceFromStorage(invoiceId)) return true;
            const getTK = window.getTenantKey || ((k) => k);
            const keys = Array.from(new Set([getTK('erp_purchase_invoices_v1'), 'erp_purchase_invoices_v1', getTK('erp_purchases_v1'), 'erp_purchases_v1', 'magaies_local_purchase_invoices_v1']));
            for (const k of keys) {
                try {
                    const arr = JSON.parse(localStorage.getItem(k) || '[]') || [];
                    const inv = Array.isArray(arr) ? arr.find(p => p && (String(p.id) === String(invoiceId) || String(p.invoiceNo) === String(invoiceId))) : null;
                    if (inv && (inv.invoiceNo || inv.id)) return loadInvoiceFromStorage(inv.invoiceNo || inv.id);
                } catch (_) {}
            }
            return false;
        };
        if (!_loadDrillInv()) setTimeout(_loadDrillInv, 220);
        else setTimeout(_loadDrillInv, 260); // Re-apply after async GridCustomizer.init if needed
    } else {
        if (actionParam === 'direct' || actionParam === 'proforma' || actionParam === 'new') {
            const effType = actionParam === 'proforma' ? 'proforma' : 'direct';
            if (typeof openPurchaseEditor === 'function') {
                openPurchaseEditor(effType);
            } else {
                setSaleType(effType);
            }
        }
        // Initialize an empty row by default if creating a new invoice
        if (rows.length === 0) {
            addRow(true);
        }
        if (window.renderDocumentUserBadge) {
            window.renderDocumentUserBadge('purchase-user-audit-container', {}, true);
        }
    }

    // Keyboard shortcuts & Grid Navigation
    document.addEventListener('keydown', e => {
        // Global Shortcuts
        if ((e.ctrlKey || e.metaKey) && (e.key === 'd' || e.key === 'D')) { e.preventDefault(); saveDraft(); return; }
        if ((e.ctrlKey || e.metaKey) && (e.key === 'n' || e.key === 'N')) { e.preventDefault(); addRow(); return; }
        if (e.key === 'Escape') { document.querySelectorAll('.modal-overlay.visible').forEach(m => m.classList.remove('visible')); }
        
        if (e.key === 'F10') {
            e.preventDefault();
            submitInvoice();
            return;
        }
        if (e.key === 'F8') {
            e.preventDefault();
            if (typeof printCurrentInvoice === 'function') {
                printCurrentInvoice();
            } else {
                generatePrintArea();
                window.print();
            }
            return;
        }

        // Custom Dropdown Keyboard Navigation
        let activeDropdown = document.querySelector('.custom-dropdown-list.show');
        if (activeDropdown) {
            let items = Array.from(activeDropdown.querySelectorAll('.custom-dropdown-item'));
            let activeIdx = items.findIndex(i => i.classList.contains('selected'));
            
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (activeIdx < items.length - 1) {
                    if (activeIdx >= 0) items[activeIdx].classList.remove('selected');
                    items[activeIdx + 1].classList.add('selected');
                    items[activeIdx + 1].scrollIntoView({ block: 'nearest' });
                }
                return;
            }
            if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (activeIdx > 0) {
                    items[activeIdx].classList.remove('selected');
                    items[activeIdx - 1].classList.add('selected');
                    items[activeIdx - 1].scrollIntoView({ block: 'nearest' });
                }
                return;
            }
            if (e.key === 'Enter') {
                e.preventDefault();
                let selectedItem = activeIdx >= 0 ? items[activeIdx] : items[0];
                if (selectedItem) {
                    selectedItem.dispatchEvent(new MouseEvent('mousedown'));
                }
                return;
            }
        }

        // Enter Navigation in Grid
        if (e.key === 'Enter') {
            const target = e.target;
            
            // 1. Quick Search Box (Header)
            if (target.id === 'quick-item-search') {
                e.preventDefault();
                const firstItem = document.querySelector('#quick-item-dropdown-list .custom-dropdown-item');
                if (firstItem && document.getElementById('quick-item-dropdown-list').classList.contains('show')) {
                    firstItem.dispatchEvent(new MouseEvent('mousedown'));
                    setTimeout(() => {
                        if (rows.length > 0) {
                            const lastRowId = rows[rows.length - 1].id;
                            const qtyInput = document.querySelector(`[data-qty-input="${lastRowId}"]`);
                            if (qtyInput) { qtyInput.focus(); qtyInput.select(); }
                        }
                    }, 50);
                }
                return;
            }

            // 2. Grid Inputs (Item Search -> Unit -> Qty -> Price -> New Row)
            if (target.classList.contains('g-input') || target.classList.contains('g-select') || target.classList.contains('ctrl-input')) {
                e.preventDefault(); 
                
                if (target.id && target.id.startsWith('item-search-')) {
                    const rowId = target.id.replace('item-search-', '');
                    const listEl = document.getElementById(`item-dropdown-list-${rowId}`);
                    if (listEl && listEl.classList.contains('show')) {
                        const firstItem = listEl.querySelector('.custom-dropdown-item');
                        if (firstItem) {
                            firstItem.dispatchEvent(new MouseEvent('mousedown'));
                        }
                    }
                    setTimeout(() => {
                        const unitSelect = document.querySelector(`[data-unit-select="${rowId}"]`);
                        if (unitSelect) { unitSelect.focus(); }
                        else {
                            const qtyInput = document.querySelector(`[data-qty-input="${rowId}"]`);
                            if (qtyInput) { qtyInput.focus(); qtyInput.select(); }
                        }
                    }, 50);
                } 
                else if (target.hasAttribute('data-unit-select')) {
                    const rowId = target.getAttribute('data-unit-select');
                    const qtyInput = document.querySelector(`[data-qty-input="${rowId}"]`);
                    if (qtyInput) { qtyInput.focus(); qtyInput.select(); }
                }
                else if (target.hasAttribute('data-qty-input')) {
                    const rowId = target.getAttribute('data-qty-input');
                    const priceInput = document.querySelector(`[data-price-input="${rowId}"]`);
                    if (priceInput) { priceInput.focus(); priceInput.select(); }
                }
                else if (target.hasAttribute('data-price-input')) {
                    addRow();
                    setTimeout(() => {
                        if (rows.length > 0) {
                            const newRowId = rows[rows.length - 1].id;
                            const nextSearch = document.getElementById(`item-search-${newRowId}`);
                            if (nextSearch) { nextSearch.focus(); }
                        }
                    }, 50);
                }
            }
        }
    });
}

if (window.APP_READY) {
    initPurchaseApp();
} else {
    document.addEventListener('DBReady', initPurchaseApp);
}

function populateDropdowns() {
    // Customers (Init custom dropdown)
    document.getElementById('hdr-customer').value = '';
    
    // Warehouses (Header)
    const whSel = document.getElementById('hdr-warehouse');
    if (whSel) {
        whSel.innerHTML = '';
        (Array.isArray(WAREHOUSES) ? WAREHOUSES : []).forEach(w => {
            const o = document.createElement('option');
            o.value = w.id; o.textContent = w.name;
            whSel.appendChild(o);
        });
    }
    
    // Cost Centers (Unified Master Data + Jobs, active only)
    const ccSel = document.getElementById('hdr-cost-center');
    if (ccSel) {
        ccSel.innerHTML = '<option value="">-- بدون مركز تكلفة --</option>';
        try {
            const ccMaster = JSON.parse(localStorage.getItem('erp_cost_centers_v1') || '[]') || [];
            const ccJobs = JSON.parse(localStorage.getItem('erp_jobs_v1') || '[]') || [];
            const ccMap = new Map();
            [...ccMaster, ...ccJobs].forEach(cc => {
                if (cc && cc.id && !cc.deleted && !cc.isInactive && cc.status !== 'inactive') ccMap.set(String(cc.id), cc);
            });
            ccMap.forEach(cc => {
                const o = document.createElement('option');
                o.value = cc.id; o.textContent = cc.name || cc.title || cc.id;
                ccSel.appendChild(o);
            });
        } catch(e) {}
    }
    
    // Init Multi-Payment System
    initMultiPaymentSystem();
    if (typeof window.autoFitHeaderFields === 'function') setTimeout(window.autoFitHeaderFields, 40);
}

function initHeader() {
    // Invoice number — peek only (no increment)
    const invNo = peekNextInvoiceNumber(currentSaleType);
    document.getElementById('inv-number').textContent = invNo;
    document.getElementById('hdr-inv-no').value = invNo;

    // Date
    const __d = new Date();
    const __y = __d.getFullYear();
    const __m = String(__d.getMonth() + 1).padStart(2, '0');
    const __day = String(__d.getDate()).padStart(2, '0');
    const today = `${__y}-${__m}-${__day}`;
    document.getElementById('hdr-date').value = today;
    if (typeof window.autoFitHeaderFields === 'function') setTimeout(window.autoFitHeaderFields, 40);
}

// ════════════════════════════════════════
//  SALE TYPE TABS
// ════════════════════════════════════════
function setSaleType(type) {
    currentSaleType = type;
    
    // Refresh all master data when switching invoice types
    if (window.refreshAllMasterData) {
        window.refreshAllMasterData();
    }
    
    const badge = document.getElementById('current-sale-type-badge');
    if (badge) {
        if (type === 'direct') badge.innerHTML = '🛒 فاتورة مشتريات مباشرة';
        else if (type === 'split') badge.innerHTML = '🏭 مصنع';
        else if (type === 'delivery') badge.innerHTML = '🚚 استيراد';
        else if (type === 'proforma') badge.innerHTML = '📋 فاتورة مبدئية';
    }
    
    const invNo = peekNextInvoiceNumber(type);
    document.getElementById('inv-number').textContent = invNo;
    document.getElementById('hdr-inv-no').value = invNo;
    if (typeof window.autoFitHeaderFields === 'function') setTimeout(window.autoFitHeaderFields, 30);
}

// ════════════════════════════════════════
//  CUSTOMER CHANGE → Financial Panel
// ════════════════════════════════════════
function onCustomerChange() {
    updateLedgerButton();
    if (typeof window.autoFitHeaderFields === 'function') window.autoFitHeaderFields();
    const idEl = document.getElementById('hdr-customer');
    if (!idEl) return;
    const id = idEl.value;
    const cust = VENDORS.find(c => String(c.id) === String(id));
    const cur = (document.getElementById('hdr-currency') ? document.getElementById('hdr-currency').value : 'SDG') || 'SDG';

    if (!cust || id === '') {
        const invBox = document.getElementById('invoice-info-box');
        const finCard = document.getElementById('customer-financial-card');
        if (invBox) invBox.style.flex = "0 0 auto";
        if(finCard) {
            finCard.style.display = 'flex';
            finCard.style.flex = "1 1 0%";
            finCard.style.opacity = "1";
        }
        
        if (typeof window.autoFitHeaderFields === 'function') window.autoFitHeaderFields();
        
        ['fin-ledger','fin-checks','fin-total-debt','fin-credit-limit','fin-remaining'].forEach(el => {
            const dom = document.getElementById(el);
            if(dom) dom.textContent = '0';
        });
        const msg = document.getElementById('fin-status-msg');
        if (typeof window.autoFitHeaderFields === 'function') window.autoFitHeaderFields();
        return;
    }
    
    const invBox = document.getElementById('invoice-info-box');
    const finCard = document.getElementById('customer-financial-card');
    if (invBox && finCard) {
        finCard.style.display = 'flex';
        setTimeout(() => {
            if (invBox) invBox.style.flex = "0 0 auto";
            if (finCard) {
                finCard.style.flex = "1 1 0%";
                finCard.style.opacity = "1";
                finCard.style.paddingLeft = "0px";
            }
            if (typeof window.autoFitHeaderFields === 'function') window.autoFitHeaderFields();
            setTimeout(() => {
                if (typeof window.autoFitHeaderFields === 'function') window.autoFitHeaderFields();
            }, 380);
        }, 10);
    }

    const cLedger = parseFloat(cust.ledger) || 0;
    const cChecks = parseFloat(cust.checks) || 0;
    const cCreditLimit = parseFloat(cust.creditLimit) || 0;
    const totalDebt = cLedger + cChecks;
    const remaining = cCreditLimit - totalDebt;

    const els = {
        'fin-ledger': fmtNum((typeof window.convFinStripVal === 'function') ? window.convFinStripVal(cLedger) : cLedger),
        'fin-checks': fmtNum((typeof window.convFinStripVal === 'function') ? window.convFinStripVal(cChecks) : cChecks),
        'fin-total-debt': fmtNum((typeof window.convFinStripVal === 'function') ? window.convFinStripVal(totalDebt) : totalDebt),
        'fin-credit-limit': fmtNum((typeof window.convFinStripVal === 'function') ? window.convFinStripVal(cCreditLimit) : cCreditLimit),
        'fin-remaining': fmtNum((typeof window.convFinStripVal === 'function') ? window.convFinStripVal(remaining) : remaining)
    };

    for(let key in els) {
        const dom = document.getElementById(key);
        if(dom) dom.textContent = els[key];
    }

    const statusEl = null; if (typeof window.autoFitHeaderFields === 'function') window.autoFitHeaderFields();
    if(statusEl) {
        if (cust.status === 'blacklisted') {
            statusEl.innerHTML = `<span class="status-dot danger"></span> ⛔ قائمة سوداء!`;
        } else {
            statusEl.innerHTML = `<span class="status-dot good"></span> نشط`;
        }
    }
}
window.onCustomerChange = onCustomerChange;

window.focusRequiredPurchaseField = function(selectorOrEl, message) {
    if (message && typeof showToast === 'function') {
        showToast(message, 'warning');
    }
    const el = typeof selectorOrEl === 'string'
        ? (document.querySelector(selectorOrEl) || document.getElementById(selectorOrEl.replace(/^#/, '')))
        : selectorOrEl;
    if (!el) return false;
    try { el.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (_e) {}
    setTimeout(() => {
        try {
            el.focus();
            if (typeof el.select === 'function' && el.tagName === 'INPUT') el.select();
        } catch (_e2) {}
    }, 60);
    const prevTransition = el.style.transition;
    const prevBorder = el.style.borderColor;
    const prevShadow = el.style.boxShadow;
    el.style.transition = 'all 0.25s ease';
    el.style.borderColor = '#fbbf24';
    el.style.boxShadow = '0 0 0 3px rgba(251, 191, 36, 0.45), 0 0 18px rgba(245, 158, 11, 0.45)';
    setTimeout(() => {
        el.style.borderColor = prevBorder;
        el.style.boxShadow = prevShadow;
        el.style.transition = prevTransition;
    }, 2400);
    return false;
};

function addNewCustomer() {
    const name = document.getElementById('new-cust-name').value.trim();
    const phone = document.getElementById('new-cust-phone').value.trim();
    const opEl = document.getElementById('new-cust-opening');
    const openingBal = opEl ? parseNum(opEl.value) : 0;
    const credit = parseNum(document.getElementById('new-cust-credit').value);
    if (!name) { window.focusRequiredPurchaseField('#new-cust-name', '⚠️ يرجى إدخال اسم المورد'); return; }

    let supps = [];
    try {
        supps = (JSON.parse(localStorage.getItem('erp_suppliers_v1')) || []).filter(x => !x.deleted);
        if (!Array.isArray(supps)) supps = [];
    } catch(e) { supps = []; }
    const _dupSup = (typeof window.isDuplicateMasterName === 'function')
        ? window.isDuplicateMasterName('erp_suppliers_v1', name)
        : supps.some(s => s && !s.deleted && String(s.name || '').trim() === name);
    if (_dupSup) {
        showToast('🚫 اسم المورد "' + name + '" مسجل مسبقاً — ممنوع تكرار الأسماء!', 'error');
        return;
    }

    const newId = 'v-' + String(Date.now()).slice(-6);
    const openingCredit = openingBal >= 0 ? openingBal : 0;
    const openingDebit = openingBal < 0 ? Math.abs(openingBal) : 0;
    const todayIso = new Date().toISOString();
    const newCust = { id:newId, name, phone, ledger:openingBal, checks:0, creditLimit:credit };
    VENDORS.push(newCust);

    const newSuppRecord = {
        id: newId, name, phone, whatsapp: phone,
        openingDebit, openingCredit, openingBalance: openingBal, opening_balance: openingBal,
        currentBalance: openingBal, balance: openingBal, balance_type: 'credit', balanceType: 'credit',
        creditLimit: credit, credit_limit: credit,
        statementAccessMode: 'detailed', allowStatementRequest: true, receiptApprovalMode: 'review_first',
        status: 'active', date: todayIso.split('T')[0], createdAt: todayIso
    };
    supps.push(newSuppRecord);
    localStorage.setItem('erp_suppliers_v1', JSON.stringify(supps));
    if (typeof window.getTenantKey === 'function') localStorage.setItem(window.getTenantKey('erp_suppliers_v1'), JSON.stringify(supps));
    try {
        if (typeof BroadcastChannel !== 'undefined') {
            const bc = new BroadcastChannel('magaiees_sync_channel');
            bc.postMessage({ type: 'master_data_saved', module: 'master_data', entity: 'suppliers', ts: Date.now() });
            bc.close();
        }
        fetch('api/save_master_data.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ type: 'save_supplier', data: newSuppRecord })
        }).then(r => r.json()).then(res => {
            if (res && res.success && res.data) {
                const list = JSON.parse(localStorage.getItem('erp_suppliers_v1') || '[]');
                const idx = list.findIndex(x => x && x.id === newId);
                if (idx > -1) {
                    list[idx] = Object.assign({}, list[idx], res.data);
                    localStorage.setItem('erp_suppliers_v1', JSON.stringify(list));
                    if (typeof window.getTenantKey === 'function') localStorage.setItem(window.getTenantKey('erp_suppliers_v1'), JSON.stringify(list));
                }
                if (res.data.statementPin) showToast(`✅ تم حفظ المورد "${name}" (🔐 باسورد واتساب: ${res.data.statementPin})`, 'success');
            }
        }).catch(() => {});
    } catch (_eSync) {}

    selectCustomer(newId, name);
    closeModal('add-customer-modal');
    document.getElementById('new-cust-name').value = '';
    document.getElementById('new-cust-phone').value = '';
    if (opEl) opEl.value = '';
    document.getElementById('new-cust-credit').value = '';
    showToast(`✅ تم إضافة المورد: ${name}`);
}

function loadPreviousInvoice() {
    const currentNoStr = document.getElementById('hdr-inv-no').value;
    const list = getPurchaseInvoicesList();
    if (!list || list.length === 0) {
        showToast('ℹ️ لا توجد فواتير سابقة محفوظة', 'warning');
        return;
    }

    const idx = list.findIndex(inv => String(inv.invoiceNo || inv.id) === String(currentNoStr));
    let targetIdx = -1;
    if (idx === -1) {
        // إذا كانت الشاشة على فاتورة جديدة لم تحفظ بعد، ارجع إلى آخر فاتورة محفوظة
        targetIdx = list.length - 1;
    } else if (idx > 0) {
        targetIdx = idx - 1;
    }

    if (targetIdx >= 0) {
        const prevNo = list[targetIdx].invoiceNo || list[targetIdx].id;
        if (loadInvoiceFromStorage(prevNo)) {
            showToast(`✅ تم استرجاع الفاتورة ${prevNo}`);
            return;
        }
    }
    showToast('ℹ️ وصلت إلى أقدم فاتورة مشتريات محفوظة', 'warning');
}

function loadNextInvoice() {
    const currentNoStr = document.getElementById('hdr-inv-no').value;
    const list = getPurchaseInvoicesList();

    const idx = list.findIndex(inv => String(inv.invoiceNo || inv.id) === String(currentNoStr));
    if (idx >= 0 && idx < list.length - 1) {
        const nextNo = list[idx + 1].invoiceNo || list[idx + 1].id;
        if (loadInvoiceFromStorage(nextNo)) {
            showToast(`✅ تم استرجاع الفاتورة ${nextNo}`);
            return;
        }
    }

    onSuccessNewInvoice();
    showToast('✨ فاتورة جديدة', 'success');
}

function getSinglePurchaseInvoice(invNo) {
    if (!invNo) return null;
    let directObj = null;
    let str = localStorage.getItem('erp_pur_' + invNo) || localStorage.getItem('erp_draft_' + invNo);
    if (str) {
        try { directObj = JSON.parse(str); } catch(e) {}
    }
    let allPurchases = getPurchaseInvoicesList();
    const listObj = allPurchases.find(inv => String(inv.invoiceNo) === String(invNo) || String(inv.id) === String(invNo));
    if (directObj && listObj) {
        const merged = Object.assign({}, listObj, directObj);
        if ((!merged.items || !merged.items.length) && Array.isArray(listObj.items) && listObj.items.length) {
            merged.items = listObj.items;
        }
        return merged;
    }
    const data = directObj || listObj;
    if (data) {
        try { localStorage.setItem('erp_pur_' + (data.invoiceNo || invNo), JSON.stringify(data)); } catch(e) {}
        return data;
    }
    return null;
}

function loadInvoiceFromStorage(invNo) {
    let data = getSinglePurchaseInvoice(invNo);
    if (!data) return false;

    try {
        // Trigger magical animation
        const formCard = document.getElementById('form-fields-card');
        const tableCard = document.querySelector('.table-container') || (document.getElementById('details-table') ? document.getElementById('details-table').closest('.neo-card') : null);
        if (formCard) {
            formCard.classList.remove('invoice-slide-up-anim');
            void formCard.offsetWidth; // trigger reflow
            formCard.classList.add('invoice-slide-up-anim');
        }
        if (tableCard) {
            tableCard.classList.remove('invoice-slide-up-anim');
            void tableCard.offsetWidth; // trigger reflow
            tableCard.style.animationDelay = '0.1s';
            tableCard.classList.add('invoice-slide-up-anim');
        }

        const docNo = data.invoiceNo || data.id || invNo;

        // If loading any saved non-draft invoice, enter Edit Mode so Delete/Edit always target it
        if (data.status !== 'draft') {
            currentViewedInvoiceNo = docNo;
            window.currentViewedInvoiceNo = currentViewedInvoiceNo;
            showToast('✏️ أنت الآن في وضع استعراض/تعديل الفاتورة #' + docNo, 'warning', 3500);
        } else {
            currentViewedInvoiceNo = null;
            window.currentViewedInvoiceNo = null;
        }

        // Reset form
        rows = [];
        rowIdCounter = 0;

        // 1. رقم الفاتورة والتاريخ والبيان والملحوظات (تحديث كامل دائماً)
        if (document.getElementById('hdr-inv-no')) document.getElementById('hdr-inv-no').value = docNo;
        if (document.getElementById('inv-number')) document.getElementById('inv-number').textContent = docNo;

        const rawDate = String(data.date || data.savedAt || data.createdAt || '').split('T')[0].split(' ')[0];
        if (rawDate && document.getElementById('hdr-date')) {
            document.getElementById('hdr-date').value = rawDate;
        }
        const descVal = String(data.description ?? data.notes ?? data.remark ?? '');
        const notesVal = String(data.notes ?? data.description ?? data.remark ?? '');
        if (document.getElementById('hdr-description')) document.getElementById('hdr-description').value = descVal;
        if (document.getElementById('inv-notes')) document.getElementById('inv-notes').value = notesVal;

        // 2. المستودع ومركز التكلفة (يدعم الـ ID أو الاسم العربي)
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
            document.getElementById('hdr-exchange-rate').disabled = false;
        }

        // 4. المورد (يدعم البحث بالـ ID أو الاسم العربي)
        const suppIdOrName = data.customer || data.customerId || data.supplier || data.supplierId || data.supplierName || data.vendorName || data.customerName || '';
        const matchedVendor = (typeof VENDORS !== 'undefined' ? VENDORS : []).find(x =>
            String(x.id) === String(data.customer || data.customerId || data.supplier || data.supplierId || '') ||
            (data.supplierName && x.name === data.supplierName) ||
            (data.vendorName && x.name === data.vendorName) ||
            (data.customerName && x.name === data.customerName) ||
            (suppIdOrName && x.name === suppIdOrName)
        );
        if (matchedVendor) {
            selectCustomer(matchedVendor.id, matchedVendor.name);
        } else {
            const fallbackSuppName = data.supplierName || data.vendorName || data.customerName || (typeof suppIdOrName === 'string' && !suppIdOrName.startsWith('V-') ? suppIdOrName : '') || 'مورد عام';
            if (document.getElementById('hdr-customer')) document.getElementById('hdr-customer').value = data.customer || data.supplier || 'vendor-general';
            if (document.getElementById('hdr-customer-search')) document.getElementById('hdr-customer-search').value = fallbackSuppName;
            if (typeof updateLedgerButton === 'function') updateLedgerButton();
            if (typeof onCustomerChange === 'function') onCustomerChange();
        }

        // 5. الأصناف وأسطر الفاتورة (الكمية، السعر، الوحدة، المخزن، الملحوظة)
        let sumItemLabor = 0;
        let sumItemTax = 0;
        let sumItemDiscount = 0;

        if (itemsList && itemsList.length) {
            itemsList.forEach(i => {
                addRow(true, true); // silent — no re-render per row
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
                        const uArr = extractItemUnits(matchedItem);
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
                r.customFactor = i.customFactor !== undefined ? i.customFactor : (i.factor !== undefined ? i.factor : 1);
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

                sumItemLabor += parseFloat(i.labor || 0) || 0;
                sumItemTax += parseFloat(i.tax || 0) || 0;
                sumItemDiscount += parseFloat(i.discount || 0) || 0;
            });
        }

        // 6. المصروفات والتسويات (العتالة، الترحيل، الإضافات، الضريبة، الخصم)
        const laborCostVal = data.laborCost ?? data.labor ?? sumItemLabor ?? 0;
        const transportCostVal = data.transportCost ?? data.transport ?? 0;
        const additionsCostVal = data.additionsCost ?? 0;
        const taxCostVal = data.taxCost ?? data.tax ?? data.vatAmount ?? sumItemTax ?? 0;
        const discountCostVal = data.discountCost ?? data.discount ?? sumItemDiscount ?? 0;

        if (document.getElementById('t-labor')) document.getElementById('t-labor').value = fmtNum(laborCostVal);
        if (document.getElementById('t-labor-fc')) document.getElementById('t-labor-fc').value = data.laborCostFc !== undefined ? fmtNum(data.laborCostFc) : '0';
        if (document.getElementById('t-transport')) document.getElementById('t-transport').value = fmtNum(transportCostVal);
        if (document.getElementById('t-transport-fc')) document.getElementById('t-transport-fc').value = data.transportCostFc !== undefined ? fmtNum(data.transportCostFc) : '0';
        if (document.getElementById('t-additions-loc')) document.getElementById('t-additions-loc').value = fmtNum(additionsCostVal);
        if (document.getElementById('t-additions-fc')) document.getElementById('t-additions-fc').value = data.additionsCostFc !== undefined ? fmtNum(data.additionsCostFc) : '0';
        if (document.getElementById('t-tax-loc')) document.getElementById('t-tax-loc').value = fmtNum(taxCostVal);
        if (document.getElementById('t-tax-fc')) document.getElementById('t-tax-fc').value = data.taxCostFc !== undefined ? fmtNum(data.taxCostFc) : '0';
        if (document.getElementById('t-discount-loc')) document.getElementById('t-discount-loc').value = fmtNum(discountCostVal);
        if (document.getElementById('t-discount-fc')) document.getElementById('t-discount-fc').value = data.discountCostFc !== undefined ? fmtNum(data.discountCostFc) : '0';

        // 7. تفاصيل الدفع (نقدي، آجل، بنك، شيك، أو المسترجعة من الحركة المالية المرتبطة)
        document.querySelectorAll('.pay-toggle-btn').forEach(btn => btn.classList.remove('active'));
        if (document.getElementById('pay-cash-section')) document.getElementById('pay-cash-section').style.display = 'none';
        if (document.getElementById('pay-credit-section')) document.getElementById('pay-credit-section').style.display = 'none';
        if (document.getElementById('pay-bank-section')) document.getElementById('pay-bank-section').style.display = 'none';
        if (document.getElementById('pay-cheque-section')) document.getElementById('pay-cheque-section').style.display = 'none';

        if (document.getElementById('pay-cash-amount')) document.getElementById('pay-cash-amount').value = '0';
        if (document.getElementById('pay-cash-ref')) document.getElementById('pay-cash-ref').value = '';
        if (document.getElementById('pay-cash-note')) document.getElementById('pay-cash-note').value = '';
        if (document.getElementById('pay-credit-amount')) document.getElementById('pay-credit-amount').value = '0';
        if (document.getElementById('bank-transfers-list')) document.getElementById('bank-transfers-list').innerHTML = '';
        if (document.getElementById('cheques-list')) document.getElementById('cheques-list').innerHTML = '';

        // Hydrate payment splits from linked financial movement if invoice object lacks them
        const linkedFinInfo = (typeof window.findPurchaseLinkedFinRecord === 'function') ? window.findPurchaseLinkedFinRecord(docNo) : null;
        const linkedFinRec = linkedFinInfo && linkedFinInfo.record ? linkedFinInfo.record : null;
        if (linkedFinInfo && linkedFinInfo.voucherNo && !data.linkedFinancialVoucherNo) {
            data.linkedFinancialVoucherNo = linkedFinInfo.voucherNo;
        }
        const effectiveCashAmt = (parseFloat(data.cashAmount) > 0) ? parseFloat(data.cashAmount) : (linkedFinRec && parseFloat(linkedFinRec.cashAmount) > 0 ? parseFloat(linkedFinRec.cashAmount) : 0);
        const effectiveTransfers = (Array.isArray(data.bankTransfers) && data.bankTransfers.length > 0)
            ? data.bankTransfers
            : (linkedFinRec && Array.isArray(linkedFinRec.bankTransfers) && linkedFinRec.bankTransfers.length > 0 ? linkedFinRec.bankTransfers : []);
        const effectiveCheques = (Array.isArray(data.cheques) && data.cheques.length > 0)
            ? data.cheques
            : (linkedFinRec && Array.isArray(linkedFinRec.cheques) && linkedFinRec.cheques.length > 0 ? linkedFinRec.cheques : []);
        const effectiveCreditAmt = parseFloat(data.creditAmount || 0) || 0;

        const totalInvVal = parseFloat(data.grandTotal ?? data.total ?? 0) || 0;
        const hasExplicitSplits = (effectiveCashAmt > 0) || (effectiveCreditAmt > 0) || (effectiveTransfers.length > 0) || (effectiveCheques.length > 0);

        if (hasExplicitSplits) {
            if (effectiveCashAmt > 0) {
                document.getElementById('toggle-cash')?.classList.add('active');
                if (document.getElementById('pay-cash-section')) document.getElementById('pay-cash-section').style.display = 'flex';
                if (document.getElementById('pay-cash-amount')) document.getElementById('pay-cash-amount').value = effectiveCashAmt;
                if (data.cashRef && document.getElementById('pay-cash-ref')) document.getElementById('pay-cash-ref').value = data.cashRef;
                if (data.cashNote && document.getElementById('pay-cash-note')) document.getElementById('pay-cash-note').value = data.cashNote;
            }
            if (effectiveCreditAmt > 0) {
                document.getElementById('toggle-credit')?.classList.add('active');
                if (document.getElementById('pay-credit-section')) document.getElementById('pay-credit-section').style.display = 'flex';
                if (document.getElementById('pay-credit-amount')) document.getElementById('pay-credit-amount').value = effectiveCreditAmt;
                if (data.dueDate && document.getElementById('pay-credit-due-date')) document.getElementById('pay-credit-due-date').value = data.dueDate;
            }
            if (effectiveTransfers.length > 0) {
                document.getElementById('toggle-bank')?.classList.add('active');
                if (document.getElementById('pay-bank-section')) document.getElementById('pay-bank-section').style.display = 'flex';
                effectiveTransfers.forEach(bt => addBankTransferRow(bt));
            }
            if (effectiveCheques.length > 0) {
                document.getElementById('toggle-cheque')?.classList.add('active');
                if (document.getElementById('pay-cheque-section')) document.getElementById('pay-cheque-section').style.display = 'flex';
                effectiveCheques.forEach(ch => addChequeRow(ch));
            }
        } else {
            const pm = data.paymentMethod || 'credit';
            if (pm === 'credit' || pm === 'split') {
                const paidAmt = parseFloat(data.paidAmount || 0) || 0;
                const remAmt = Math.max(0, totalInvVal - paidAmt);
                if (paidAmt > 0) {
                    document.getElementById('toggle-cash')?.classList.add('active');
                    if (document.getElementById('pay-cash-section')) document.getElementById('pay-cash-section').style.display = 'flex';
                    if (document.getElementById('pay-cash-amount')) document.getElementById('pay-cash-amount').value = paidAmt;
                }
                document.getElementById('toggle-credit')?.classList.add('active');
                if (document.getElementById('pay-credit-section')) document.getElementById('pay-credit-section').style.display = 'flex';
                if (document.getElementById('pay-credit-amount')) document.getElementById('pay-credit-amount').value = remAmt || totalInvVal;
            } else if (pm === 'bank') {
                document.getElementById('toggle-bank')?.classList.add('active');
                if (document.getElementById('pay-bank-section')) document.getElementById('pay-bank-section').style.display = 'flex';
                addBankTransferRow({ bankAccountId: data.paymentAccountId || '', reference: data.reference || '', amount: totalInvVal });
            } else if (pm === 'cash') {
                document.getElementById('toggle-cash')?.classList.add('active');
                if (document.getElementById('pay-cash-section')) document.getElementById('pay-cash-section').style.display = 'flex';
                if (document.getElementById('pay-cash-amount')) document.getElementById('pay-cash-amount').value = totalInvVal;
            }
        }

        if (data.paymentAccountId || (linkedFinRec && linkedFinRec.fromAccount)) {
            const payAccEl = document.getElementById('hdr-payment-account');
            if (payAccEl) payAccEl.value = data.paymentAccountId || linkedFinRec.fromAccount;
        }

        renderGrid();
        recalcAll();
        // Always open & display payment panel/sections immediately when viewing any invoice
        const payPanelEl = document.getElementById('payment-panel');
        const payLayoutEl = document.getElementById('payment-layout');
        if (payPanelEl) payPanelEl.style.display = 'block';
        if (payLayoutEl) payLayoutEl.style.display = 'flex';
        if (typeof updatePaymentSectionsVisibility === 'function') updatePaymentSectionsVisibility();
        if (typeof recalcPaymentSummary === 'function') recalcPaymentSummary();
        if (typeof window.refreshPurchaseFinSeqBadge === 'function') window.refreshPurchaseFinSeqBadge();
        if (window.renderDocumentUserBadge) {
            window.renderDocumentUserBadge('purchase-user-audit-container', data, false);
        }
        if (window.applyImmutabilityUI) window.applyImmutabilityUI(data.status);
        if (typeof updatePostingStatusBar === 'function') updatePostingStatusBar(data.status);
        if (typeof updateActionButtonsVisibility === 'function') updateActionButtonsVisibility();
        return true;
    } catch(e) {
        console.error('Error loading invoice', e);
        return false;
    }
}

// ════════════════════════════════════════
//  CUSTOMERS DROPDOWN LOGIC
// ════════════════════════════════════════
function normalizeArabic(text) {
    if (!text) return '';
    return String(text).replace(/[أإآا]/g, 'ا')
               .replace(/ة/g, 'ه')
               .replace(/[يى]/g, 'ى')
               .toLowerCase();
}

async function renderCustomerDropdown(filter = '') {
    const listEl = document.getElementById('customer-dropdown-list');
    if (!listEl) return;
    
    listEl.innerHTML = '';
    const term = (filter || '').toLowerCase().trim();
    const normalizedTerm = normalizeArabic(term);
    
    try {
        // Ensure VENDORS is populated with storage and defaults
        let supps = [];
        try {
            const rawSupps = localStorage.getItem('erp_suppliers_v1') || (window.getTenantKey ? localStorage.getItem(window.getTenantKey('erp_suppliers_v1')) : null);
            supps = (JSON.parse(rawSupps) || []).filter(x => !x.deleted);
            if (!Array.isArray(supps)) supps = [];
        } catch (e) {
            supps = [];
        }

        if (supps.length === 0 && typeof window.getTenantPrefix === 'function' && window.getTenantPrefix() === 'tenant_12_') {
            supps = [
                { id: 'SUP-001', code: 'SUP-001', name: 'شركة مصنع الأسعد للحديد والصلب', phone: '0123456789', currentBalance: 0, creditLimit: 50000000 },
                { id: 'SUP-002', code: 'SUP-002', name: 'شركة أوميغا للصناعات والصلب', phone: '0912345678', currentBalance: 0, creditLimit: 30000000 },
                { id: 'SUP-003', code: 'SUP-003', name: 'شركة أسمنت عطبرة المحدودة', phone: '0112345678', currentBalance: 0, creditLimit: 20000000 },
                { id: 'SUP-004', code: 'SUP-004', name: 'مجمع جياد الصناعي', phone: '0901234567', currentBalance: 0, creditLimit: 100000000 },
                { id: 'SUP-005', code: 'SUP-005', name: 'مؤسسة الهدى للتجارة والتوريدات', phone: '0123987654', currentBalance: 0, creditLimit: 15000000 },
                { id: 'SUP-006', code: 'SUP-006', name: 'شركة أسمنت بربر المحدودة', phone: '0912987654', currentBalance: 0, creditLimit: 25000000 },
                { id: 'SUP-007', code: 'SUP-007', name: 'مصنع الراجحي للحديد والصلب', phone: '0123112233', currentBalance: 0, creditLimit: 40000000 }
            ];
            try { localStorage.setItem('erp_suppliers_v1', JSON.stringify(supps)); } catch(e){}
        }

        if ((!VENDORS || VENDORS.length === 0) && typeof window.getTenantPrefix === 'function' && window.getTenantPrefix() === 'tenant_12_') {
            VENDORS = [
                { id: 'walk-in', name: 'مورد نقدي عام (Walk-in)', phone: '', code: 'SUP-CASH', ledger: 0, checks: 0, creditLimit: 0 }
            ];
        } else if (!VENDORS) {
            VENDORS = [];
        }

        supps.forEach(s => {
            if (!s || !s.id) return;
            let existing = VENDORS.find(v => String(v.id) === String(s.id));
            if (existing) {
                existing.phone = s.phone || '';
                existing.code = s.code || '';
                existing.name = s.name || 'بدون اسم';
                existing.ledger = parseFloat(s.currentBalance) || 0;
                existing.creditLimit = parseFloat(s.creditLimit) || 0;
            } else {
                VENDORS.push({
                    id: s.id, name: s.name || 'بدون اسم', phone: s.phone || '', code: s.code || '',
                    ledger: parseFloat(s.currentBalance) || 0, checks: 0,
                    creditLimit: parseFloat(s.creditLimit) || 0,
                    isDualPartner: Boolean(s.isDualPartner)
                });
            }
        });
        try {
            const liveCusts = (JSON.parse(localStorage.getItem('erp_customers_v1') || '[]') || []).filter(x => x && !x.deleted);
            liveCusts.forEach(c => {
                if (!c || !c.id) return;
                let existing = VENDORS.find(v => String(v.id) === String(c.id));
                const pLedger = -(parseFloat(c.currentBalance ?? c.balance ?? c.openingBalance ?? 0) || 0);
                if (existing && existing.isCustomer) { existing.name = c.name || 'بدون اسم'; existing.ledger = pLedger; existing.creditLimit = parseFloat(c.creditLimit) || 0; existing.isDualPartner = Boolean(c.isDualPartner); }
                else if (!existing) VENDORS.push({ id: c.id, name: c.name || 'بدون اسم', isCustomer: true, phone: c.phone || '', code: c.code || '', ledger: pLedger, checks: 0, creditLimit: parseFloat(c.creditLimit) || 0, isDualPartner: Boolean(c.isDualPartner) });
            });
        } catch (_ec) {}

        let localMatches = VENDORS;
        if (normalizedTerm) {
            const searchWords = normalizedTerm.split(/\s+/).filter(w => w.length > 0);
            
            localMatches = VENDORS.filter(c => {
                const normName = normalizeArabic(c.name);
                const normPhone = String(c.phone || '');
                const normCode = String(c.code || '').toLowerCase();
                
                return searchWords.every(word => 
                    normName.includes(word) || 
                    normPhone.includes(word) || 
                    normCode.includes(word)
                );
            });
        }

        const finalMatches = Array.from(new Map(localMatches.map(m => [String(m.id), m])).values()).slice(0, 100);

        listEl.innerHTML = '';
        if (finalMatches.length === 0) {
            listEl.innerHTML = `<div class="custom-dropdown-empty">لا توجد نتائج مطابقة للبحث.<br><small style="color:#888;">(إجمالي الموردين: ${VENDORS.length})</small></div>`;
            return;
        }

        finalMatches.forEach(c => {
            const item = document.createElement('div');
            item.className = 'custom-dropdown-item';
            item.setAttribute('data-id', c.id);
            item.setAttribute('data-name', c.name);
            item.style.padding = '10px 14px';
            item.style.cursor = 'pointer';
            item.style.borderBottom = '1px solid rgba(255, 255, 255, 0.05)';
            item.style.transition = 'background 0.2s';
            
            item.onmouseenter = () => item.style.background = 'rgba(251, 191, 36, 0.15)';
            item.onmouseleave = () => item.style.background = 'transparent';
            
            const nameH = window.highlightSearchMatches ? window.highlightSearchMatches(c.name, filter) : c.name;
            const phoneH = c.phone ? (window.highlightSearchMatches ? window.highlightSearchMatches(String(c.phone), filter) : c.phone) : '';
            const codeH = c.code ? (window.highlightSearchMatches ? window.highlightSearchMatches(String(c.code), filter) : c.code) : '';

            item.dataset.rcAccountId = (c.isCustomer ? 'cust-' : 'supp-') + String(c.id).replace(/^(cust|supp)-/, '');
            item.dataset.rcAccountName = c.name || '';
            item.dataset.rcAccountPhone = c.phone || '';
            item.dataset.rcAccountType = c.isCustomer ? 'customer' : 'supplier';
            item.innerHTML = `
                <div style="display: flex; justify-content: space-between; align-items: center; width: 100%; text-align: right; dir: rtl; pointer-events: none;">
                    <div style="display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span style="font-weight: bold; color: #fff; font-size: 1.05rem;">👤 ${nameH}</span>
                        ${codeH ? `<span style="font-size:0.75rem; color:#38bdf8; background: rgba(56,189,248,0.1); padding: 1px 6px; border-radius: 4px; font-family: monospace;">[${codeH}]</span>` : ''}
                    </div>
                    <span style="display:inline-flex; align-items:center; gap:5px; font-size:0.74rem; background:${c.isDualPartner ? 'linear-gradient(135deg,rgba(124,58,237,0.32),rgba(79,70,229,0.26))' : 'rgba(244,114,182,0.15)'}; color:${c.isDualPartner ? '#f5f3ff' : '#f472b6'}; border:${c.isDualPartner ? '1.5px solid #a78bfa' : 'none'}; padding: 2px 9px; border-radius: 999px; font-weight: 900;">${c.isDualPartner ? '<span>عميل مزدوج (عميل ومورد)</span><span style="display:inline-flex;align-items:center;justify-content:center;width:15px;height:15px;border-radius:4px;background:#10b981;color:#fff;font-size:0.68rem;">✓</span>' : (c.isCustomer ? 'عميل' : 'مورد')}</span>
                </div>
            `;

            const triggerSelect = (e) => {
                if (e) {
                    e.preventDefault();
                    e.stopPropagation();
                }
                selectCustomer(c.id, c.name);
            };

            item.addEventListener('mousedown', triggerSelect);
            item.addEventListener('touchstart', triggerSelect, { passive: false });
            item.addEventListener('click', triggerSelect);

            listEl.appendChild(item);
        });
    } catch (e) {
        console.error(e);
        listEl.innerHTML = '<div class="custom-dropdown-empty">حدث خطأ داخلي</div>';
    }
}

function showCustomerDropdown() {
    if (hideDropdownTimeout) {
        clearTimeout(hideDropdownTimeout);
        hideDropdownTimeout = null;
    }
    const searchInp = document.getElementById('hdr-customer-search');
    const filterVal = searchInp ? searchInp.value : '';
    renderCustomerDropdown(filterVal);
    const listEl = document.getElementById('customer-dropdown-list');
    if (listEl) {
        listEl.classList.add('show');
        listEl.style.display = 'flex';
        const wrap = listEl.closest('.custom-dropdown-input-wrap') || listEl.closest('.custom-dropdown') || listEl.closest('.h-form-group');
        if (wrap) {
            wrap.style.zIndex = '9999999';
            wrap.style.position = 'relative';
        }
    }
}

let hideDropdownTimeout = null;

function hideCustomerDropdownDelayed() {
    if (hideDropdownTimeout) clearTimeout(hideDropdownTimeout);
    hideDropdownTimeout = setTimeout(() => {
        // If the user is still focused on the search input, do NOT close the dropdown
        if (document.activeElement && document.activeElement.id === 'hdr-customer-search') {
            return;
        }

        const listEl = document.getElementById('customer-dropdown-list');
        if (listEl) {
            listEl.classList.remove('show');
            listEl.style.display = 'none';
            const wrap = listEl.closest('.custom-dropdown-input-wrap') || listEl.closest('.custom-dropdown') || listEl.closest('.h-form-group');
            if (wrap) {
                wrap.style.zIndex = '';
            }
        }
        
        const idVal = document.getElementById('hdr-customer') ? document.getElementById('hdr-customer').value : '';
        const searchVal = document.getElementById('hdr-customer-search') ? document.getElementById('hdr-customer-search').value.trim() : '';
        if (idVal) {
            const cust = VENDORS.find(c => String(c.id) === String(idVal));
            if (cust && cust.name) {
                document.getElementById('hdr-customer-search').value = cust.name;
            }
        } else if (searchVal) {
            const exactMatch = VENDORS.find(c => c.name === searchVal || (c.name && c.name.trim().toLowerCase() === searchVal.toLowerCase()));
            if (exactMatch) {
                selectCustomer(exactMatch.id, exactMatch.name);
            }
        }
    }, 200);
}

function filterCustomerDropdown() {
    document.getElementById('hdr-customer').value = '';
    updateLedgerButton();
    try { onCustomerChange(); } catch(e){}
    renderCustomerDropdown(document.getElementById('hdr-customer-search').value);
    const listEl = document.getElementById('customer-dropdown-list');
    if (listEl) {
        listEl.classList.add('show');
        listEl.style.display = 'flex';
    }
}

function selectCustomer(id, name) {
    if (hideDropdownTimeout) {
        clearTimeout(hideDropdownTimeout);
        hideDropdownTimeout = null;
    }
    const hiddenInp = document.getElementById('hdr-customer');
    const searchInp = document.getElementById('hdr-customer-search');
    const listEl = document.getElementById('customer-dropdown-list');
    
    if (hiddenInp) hiddenInp.value = id || '';
    if (searchInp) searchInp.value = name || '';
    
    if (listEl) {
        listEl.classList.remove('show');
        listEl.style.display = 'none';
        const wrap = listEl.closest('.custom-dropdown-input-wrap') || listEl.closest('.custom-dropdown') || listEl.closest('.h-form-group');
        if (wrap) {
            wrap.style.zIndex = '';
        }
    }
    
    updateLedgerButton();
    try {
        onCustomerChange();
    } catch(e) {
        console.warn('onCustomerChange error:', e);
    }
}
window.selectCustomer = selectCustomer;
window.showCustomerDropdown = showCustomerDropdown;
window.hideCustomerDropdownDelayed = hideCustomerDropdownDelayed;
window.filterCustomerDropdown = filterCustomerDropdown;

function updateLedgerButton() {
    const custVal = document.getElementById('hdr-customer') ? document.getElementById('hdr-customer').value : '';
    const btn = document.getElementById('hdr-customer-ledger-btn');
    if (btn) {
        btn.style.display = custVal ? 'inline-flex' : 'none';
    }
}

// ════════════════════════════════════════
//  ITEMS DROPDOWN LOGIC
// ════════════════════════════════════════
function _syncPurchaseItemsFast(extraList) {
    if (!window._purPreloadedSynced) {
        window._purPreloadedSynced = true;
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
    const term = (filter || '').toLowerCase().trim();
    const normTerm = normalizeArabic(term);
    const searchWords = normTerm ? normTerm.split(/\s+/).filter(Boolean) : [];
    const matchItemByFuzzyTerm = (it) => {
        if (!it) return false;
        if (!normTerm) return true;
        const normName = normalizeArabic(it.name || '');
        const normCode = String(it.id || it.code || '').toLowerCase();
        const bc = String(it.barcode || '').toLowerCase();
        const unitBc = Array.isArray(it.units) && it.units.some(u => u && String(u.barcode || '').toLowerCase().includes(term));
        if (bc.includes(term) || unitBc || normCode.includes(term)) return true;
        return searchWords.every(w => normName.includes(w));
    };
    try {
        _syncPurchaseItemsFast();
        const finalMatches = ITEMS.filter(matchItemByFuzzyTerm);
        if (finalMatches.length === 0 && !window._purItemsApiFetched) {
            window._purItemsApiFetched = true;
            const token = localStorage.getItem('token');
            fetch('api/items_search.php?q=' + encodeURIComponent(term), { headers: token ? { 'Authorization': 'Bearer ' + token } : {} })
                .then(r => r.json()).then(raw => { if (Array.isArray(raw) && _syncPurchaseItemsFast(raw)) renderItemDropdown(rowId, isMobile, filter); }).catch(() => {});
        }

        if (finalMatches.length === 0) {
            listEl.innerHTML = '<div class="custom-dropdown-empty">لا توجد نتائج مطابقة.<br><small style="color:#888;">(حاول استخدام اسم آخر)</small></div>';
            return;
        }

        listEl.innerHTML = '';
        finalMatches.slice(0, 50).forEach(existing => {
            const div = document.createElement('div');
            div.className = 'custom-dropdown-item';
            
            const uList = extractItemUnits(existing);
            const uText = uList.map(u => u.name).join(' | ');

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



function selectRowItem(rowId, itemId, isMobile = false) {
    const prefix = isMobile ? 'm-' : '';
    document.querySelectorAll('.custom-dropdown-list').forEach(el => {
        el.classList.remove('show');
        el.style.display = 'none';
    });

    const searchInput = document.getElementById(`${prefix}item-search-${rowId}`);
    if (searchInput) {
        searchInput.blur();
    }

    updateRow(rowId, 'itemId', itemId);
    renderGrid();

    setTimeout(() => {
        const trIndex = rows.findIndex(r => r.id === rowId);
        if (trIndex !== -1) {
            const tr = document.querySelectorAll('#grid-body tr')[trIndex];
            if (tr) {
                const qtyInput = tr.querySelector('[data-qty-input]') || tr.querySelector('[data-col-id="quantity"] input');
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
    // Always show all items when focusing to allow choosing a new item easily
    renderItemDropdown(rowId, isMobile, '');
    const listEl = document.getElementById(`${prefix}item-dropdown-list-${rowId}`);
    if (listEl) {
        listEl.classList.add('show');
        listEl.style.display = 'flex';
        listEl.style.visibility = 'visible';
        listEl.style.opacity = '1';
        const tr = listEl.closest('tr') || listEl.closest('.m-card');
        if (tr) {
            tr.style.zIndex = '999999';
            tr.style.position = 'relative';
        }
    }
}

function hideItemDropdownDelayed(rowId, isMobile = false) {
    setTimeout(() => {
        const prefix = isMobile ? 'm-' : '';
        const listEl = document.getElementById(`${prefix}item-dropdown-list-${rowId}`);
        if(listEl) {
            listEl.classList.remove('show');
            const tr = listEl.closest('tr') || listEl.closest('.m-card');
            if (tr) {
                tr.style.zIndex = '';
            }
        }
        
        const row = rows.find(r => r.id === rowId);
        const searchEl = document.getElementById(`${prefix}item-search-${rowId}`);
        if (searchEl) {
            // Auto-select exact match (e.g. from Barcode Scanner or typing full name)
            const val = searchEl.value.trim().toLowerCase();
            if ((!row || !row.itemId) && val !== '') {
                const exactItem = ITEMS.find(i => i.name.toLowerCase() === val || (i.barcode && i.barcode.toLowerCase() === val));
                if (exactItem) {
                    updateRow(rowId, 'itemId', exactItem.id);
                    renderGrid();
                    return;
                }
                const partialItem = ITEMS.find(i => i.name.toLowerCase().includes(val));
                if (partialItem) {
                    updateRow(rowId, 'itemId', partialItem.id);
                    renderGrid();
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
            }
        }
    }, 250);
}

function filterItemDropdown(rowId, isMobile = false) {
    updateRow(rowId, 'itemId', ''); // clear id
    const prefix = isMobile ? 'm-' : '';
    const searchEl = document.getElementById(`${prefix}item-search-${rowId}`);
    renderItemDropdown(rowId, isMobile, searchEl.value);
    document.getElementById(`${prefix}item-dropdown-list-${rowId}`).classList.add('show');
}

function handleItemSearchKeydown(event, rowId) {
    if (event.key === 'Escape') {
        const listEl = document.getElementById(`item-dropdown-list-${rowId}`);
        if (listEl) {
            listEl.classList.remove('show');
            listEl.style.display = 'none';
        }
    }
}
window.handleItemSearchKeydown = handleItemSearchKeydown;

// ════════════════════════════════════════
//  QUICK ITEM ADD LOGIC
// ════════════════════════════════════════
async function renderQuickItemDropdown(filter = '') {
    const listEl = document.getElementById('quick-item-dropdown-list');
    if (!listEl) return;
    const term = (filter || '').toLowerCase().trim();
    const normTerm = normalizeArabic(term);
    const searchWords = normTerm ? normTerm.split(/\s+/).filter(Boolean) : [];
    const matchItemByFuzzyTerm = (it) => {
        if (!it) return false;
        if (!normTerm) return true;
        const normName = normalizeArabic(it.name || '');
        const normCode = String(it.id || it.code || '').toLowerCase();
        const bc = String(it.barcode || '').toLowerCase();
        const unitBc = Array.isArray(it.units) && it.units.some(u => u && String(u.barcode || '').toLowerCase().includes(term));
        if (bc.includes(term) || unitBc || normCode.includes(term)) return true;
        return searchWords.every(w => normName.includes(w));
    };
    try {
        _syncPurchaseItemsFast();
        const finalMatches = ITEMS.filter(matchItemByFuzzyTerm);

        if (finalMatches.length === 0) {
            listEl.innerHTML = '<div class="custom-dropdown-empty">لا توجد نتائج مطابقة.<br><small style="color:#888;">(حاول استخدام اسم آخر)</small></div>';
            return;
        }

        listEl.innerHTML = '';
        finalMatches.slice(0, 50).forEach(existing => {
            const div = document.createElement('div');
            div.className = 'custom-dropdown-item';
            
            const uList = extractItemUnits(existing);
            const uText = uList.map(u => u.name).join(' | ');
            const dispPrice = (parseFloat(existing.lastPurchaseCost || existing.costPrice || existing.price || 0) || 0).toLocaleString();

            div.innerHTML = `<div style="display:flex; justify-content:space-between; align-items:center; width:100%; gap:8px;">
                <span><strong>📦 ${existing.name}</strong> ${uText ? `<small style="color:#94a3b8; font-weight:700;">(${uText})</small>` : ''}</span>
                <span style="font-size:0.76rem; color:#34d399; background:rgba(16,185,129,0.12); border:1px solid rgba(16,185,129,0.3); padding:2px 8px; border-radius:6px; font-family:monospace; font-weight:800;">💰 ${dispPrice}</span>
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
    if (listEl) listEl.classList.add('show');
}

function hideQuickItemDropdownDelayed() {
    setTimeout(() => {
        const listEl = document.getElementById('quick-item-dropdown-list');
        if(listEl) listEl.classList.remove('show');
    }, 150);
}

function filterQuickItemDropdown() {
    const searchEl = document.getElementById('quick-item-search');
    renderQuickItemDropdown(searchEl.value);
    document.getElementById('quick-item-dropdown-list').classList.add('show');
}

function selectQuickItem(itemId) {
    const listEl = document.getElementById('quick-item-dropdown-list');
    if(listEl) { listEl.classList.remove('show'); listEl.style.display = 'none'; }
    document.querySelectorAll('.custom-dropdown-list').forEach(el => {
        el.classList.remove('show');
        el.style.display = 'none';
    });

    const searchEl = document.getElementById('quick-item-search');
    if(searchEl) { searchEl.value = ''; searchEl.blur(); }

    addRow();
    const lastRow = rows[rows.length - 1];
    updateRow(lastRow.id, 'itemId', itemId);
    renderGrid();

    setTimeout(() => {
        const lastTr = document.querySelector('#grid-body tr:last-child');
        if (lastTr) {
            const qtyInput = lastTr.querySelector('[data-qty-input]') || lastTr.querySelector('[data-col-id="quantity"] input');
            if (qtyInput) {
                qtyInput.focus();
                qtyInput.select();
            }
        }
    }, 50);
}

// ════════════════════════════════════════
//  WAREHOUSE CHANGE
// ════════════════════════════════════════
function onMainWarehouseChange() {
    // Recalc available qty for rows using fallback warehouse
    renderGrid();
}

// ════════════════════════════════════════
//  ROW MANAGEMENT
// ════════════════════════════════════════
function addRow(quiet = false, skipRender = false) {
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
    if (!quiet) showToast('📦 تم إضافة صنف جديد', 'success', 1500);
}

function removeRow(id) {
    rows = rows.filter(r => r.id !== id);
    renderGrid();
    recalcAll();
    showToast('🗑️ تم حذف الصنف', 'warning', 1500);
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
                    if (raw) item = raw;
                } catch(e) {}
            }
            if (item) {
                const units = extractItemUnits(item);
                item.unitsArray = units;
                const isForeignCurr = (getCurrency() !== 'SDG');
                row.price = isForeignCurr ? '' : (parseFloat(item.sellingPrice || item.price || 0) || 0);
                if (units && units.length > 0) {
                    row.selectedUnit = units[0].name;
                    row.customFactor = units[0].factor;
                    if (!isForeignCurr && units[0].price && units[0].price > 0) {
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
                    const isForeignCurr = (getCurrency() !== 'SDG');
                    if (!isForeignCurr) {
                        if (su.price && su.price > 0) {
                            row.price = su.price;
                        } else if (su.cashPrice && su.cashPrice > 0) {
                            row.price = su.cashPrice;
                        }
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
    if (typeof window.autoFitGridCells === 'function') window.autoFitGridCells();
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
    const availQty = (item && item.stock && item.stock[whId] !== undefined) ? item.stock[whId] : (item && item.actualStock && item.actualStock[whId] !== undefined ? item.actualStock[whId] : '—');
    return { total, baseQty, bundles, shilaQty, shilaRem, availQty, unit: selectedUnitName, unitFactor: selectedUnitFactor };
}

function updateRowCalcs(id) {
    const row = rows.find(r => r.id === id);
    if (!row) return;
    const calcs = getRowCalcs(row);

    // Desktop
    const totalEl = document.querySelector(`[data-total="${id}"]`);
    const baseEl = document.querySelector(`[data-base-input="${id}"]`);
    const availEl = document.querySelector(`[data-avail="${id}"]`);
    const bundleEl = document.querySelector(`[data-bundle="${id}"]`);
    const shilaEl = document.querySelector(`[data-shila="${id}"]`);
    const shilaRemEl = document.querySelector(`[data-shila-rem="${id}"]`);
    const qtyEl = document.querySelector(`[data-qty-input="${id}"]`);
    const priceEl = document.querySelector(`[data-price-input="${id}"]`);
    const fcPriceEl = document.querySelector(`[data-fcprice-input="${id}"]`);
    const totalFcEl = document.querySelector(`[data-total-fc="${id}"]`);

    if (totalEl) totalEl.textContent = fmtNum(calcs.total, 'total');
    if (baseEl && document.activeElement !== baseEl) baseEl.value = fmtNum(calcs.baseQty, 'baseqty');
    if (bundleEl) bundleEl.textContent = fmtNum(calcs.bundles, 'shila');
    if (shilaEl) shilaEl.textContent = fmtNum(calcs.shilaQty, 'shila');
    if (shilaRemEl) shilaRemEl.textContent = fmtNum(calcs.shilaRem, 'shila-rem');
    if (qtyEl && document.activeElement !== qtyEl && row.quantity) qtyEl.value = fmtNum(row.quantity, 'quantity');
    if (priceEl && document.activeElement !== priceEl) priceEl.value = fmtNum(row.price, 'price');

    const isBaseSDG = document.getElementById('hdr-currency').value === 'SDG';
    const exRate = parseNum(document.getElementById('hdr-exchange-rate').value) || 1;
    let computedFcPrice = row.fcPrice !== undefined ? row.fcPrice : (isBaseSDG ? row.price / exRate : row.price * exRate);
    
    if (fcPriceEl && document.activeElement !== fcPriceEl) fcPriceEl.value = fmtNum(computedFcPrice, 'fcprice');
    if (totalFcEl) totalFcEl.textContent = fmtNum(computedFcPrice * (row.quantity || 0), 'fctotal');

    if (availEl) {
        availEl.textContent = calcs.availQty === '—' ? '—' : fmtNum(calcs.availQty, 'available');
        availEl.className = 'g-readonly avail-val';
    }

    // Smart Tactical Price Variance LED Lamp & Under-Price Badge (لمبة رقابية مضيئة + شارة أنيقة تحت السعر مباشرة)
    const priceHintEl = document.querySelector(`[data-price-hint="${id}"]`);
    if (priceHintEl) {
        let refPrice = getLastPurchasePriceForItem(row.itemId, row.selectedUnit);
        if ((!refPrice || refPrice <= 0) && row.itemId && typeof ITEMS !== 'undefined' && Array.isArray(ITEMS)) {
            const itRef = ITEMS.find(i => String(i.id) === String(row.itemId));
            if (itRef) {
                const rawCost = parseFloat(itRef.lastPurchaseCost) || parseFloat(itRef.averageCost) || parseFloat(itRef.costPrice) || 0;
                const uFactor = (row.customFactor !== undefined ? parseFloat(row.customFactor) : 1) || 1;
                refPrice = isBaseSDG ? (rawCost * uFactor) : ((rawCost * uFactor) / (exRate || 1));
            }
        }
        const curPrice = parseNum(row.price);
        if (row.itemId && refPrice > 0 && curPrice > 0) {
            const diffPct = ((curPrice - refPrice) / refPrice) * 100;
            priceHintEl.style.display = 'block';
            if (diffPct >= 15) {
                const msg = `🚨 تنبيه رقابي حرج: السعر (${fmtNum(curPrice)}) مرتفع عن المرجعي (${fmtNum(refPrice)}) بنسبة +${diffPct.toFixed(1)}%`;
                priceHintEl.setAttribute('data-lamp-state', 'red');
                priceHintEl.setAttribute('data-audit-msg', msg);
                priceHintEl.innerHTML = `<span class="btn-icon pur-price-lamp lamp-red"></span><span class="btn-icon pur-price-subtxt">▲ +${Math.round(diffPct)}% (${fmtNum(refPrice)})</span>`;
                priceHintEl.title = msg + ' — اضغط للتفاصيل وسجل الأسعار';
                if (priceEl) priceEl.style.borderColor = 'rgba(244, 63, 94, 0.85)';
            } else if (diffPct > 1) {
                const msg = `⚠️ تنبيه: السعر (${fmtNum(curPrice)}) مرتفع عن المرجعي (${fmtNum(refPrice)}) بنسبة +${diffPct.toFixed(1)}%`;
                priceHintEl.setAttribute('data-lamp-state', 'amber');
                priceHintEl.setAttribute('data-audit-msg', msg);
                priceHintEl.innerHTML = `<span class="btn-icon pur-price-lamp lamp-amber"></span><span class="btn-icon pur-price-subtxt">▲ +${Math.round(diffPct)}% (${fmtNum(refPrice)})</span>`;
                priceHintEl.title = msg + ' — اضغط للتفاصيل وسجل الأسعار';
                if (priceEl) priceEl.style.borderColor = 'rgba(245, 158, 11, 0.75)';
            } else if (diffPct < -1) {
                const msg = `✅ وفرة سعرية: السعر (${fmtNum(curPrice)}) نازل عن المرجعي (${fmtNum(refPrice)}) بنسبة ${Math.abs(diffPct).toFixed(1)}%`;
                priceHintEl.setAttribute('data-lamp-state', 'green');
                priceHintEl.setAttribute('data-audit-msg', msg);
                priceHintEl.innerHTML = `<span class="btn-icon pur-price-lamp lamp-green"></span><span class="btn-icon pur-price-subtxt">▼ -${Math.round(Math.abs(diffPct))}% (${fmtNum(refPrice)})</span>`;
                priceHintEl.title = msg + ' — اضغط للتفاصيل وسجل الأسعار';
                if (priceEl) priceEl.style.borderColor = '';
            } else {
                const msg = `ℹ️ مطابق للسعر المرجعي للصنف (${fmtNum(refPrice)})`;
                priceHintEl.setAttribute('data-lamp-state', 'blue');
                priceHintEl.setAttribute('data-audit-msg', msg);
                priceHintEl.innerHTML = `<span class="btn-icon pur-price-lamp lamp-blue"></span><span class="btn-icon pur-price-subtxt">= ${fmtNum(refPrice)}</span>`;
                priceHintEl.title = msg + ' — اضغط لعرض سجل الأسعار';
                if (priceEl) priceEl.style.borderColor = '';
            }
        } else {
            priceHintEl.style.display = 'none';
            priceHintEl.removeAttribute('data-lamp-state');
            if (priceEl) priceEl.style.borderColor = '';
        }
    }
    if (typeof window.autoFitGridCells === 'function') window.autoFitGridCells();

    // Mobile
    const mTotal = document.querySelector(`[data-m-total="${id}"]`);
    if (mTotal) mTotal.textContent = fmtNum(calcs.total) + ' ' + getCurrency();

    const mFcPriceEl = document.querySelector(`[data-m-fcprice-input="${id}"]`);
    const mTotalFcEl = document.querySelector(`[data-m-total-fc="${id}"]`);
    if (mFcPriceEl && document.activeElement !== mFcPriceEl) mFcPriceEl.value = fmtNum(computedFcPrice);
    if (mTotalFcEl) mTotalFcEl.textContent = fmtNum(computedFcPrice * (row.quantity || 0));

    const mShilaEl = document.querySelector(`[data-m-shila="${id}"]`);
    const mShilaRemEl = document.querySelector(`[data-m-shila-rem="${id}"]`);
    if (mShilaEl) mShilaEl.textContent = fmtNum(calcs.shilaQty);
    if (mShilaRemEl) mShilaRemEl.textContent = fmtNum(calcs.shilaRem);
}

function getCurrency() {
    return document.getElementById('hdr-currency').value;
}

function getLastPurchasePriceForItem(itemId, unitName) {
    if (!itemId) return 0;
    try {
        const item = ITEMS.find(i => String(i.id) === String(itemId));
        if (item) {
            if (unitName && Array.isArray(item.unitsArray)) {
                const u = item.unitsArray.find(x => x.name === unitName);
                if (u && parseFloat(u.buyPrice || u.costPrice || u.price) > 0) {
                    return parseFloat(u.buyPrice || u.costPrice || u.price);
                }
            }
            if (parseFloat(item.costPrice || item.buyPrice || item.price) > 0) {
                return parseFloat(item.costPrice || item.buyPrice || item.price);
            }
        }
    } catch (e) {}
    return 0;
}

// ════════════════════════════════════════
//  ADVANCED COLUMN SETTINGS
// ════════════════════════════════════════
function openAdvancedColSettings(colId) {
    // Deprecated
}

// ════════════════════════════════════════
//  RENDER GRID
// ════════════════════════════════════════
function renderGridHead() {
    const thead = document.getElementById('grid-head');
    if (!thead) return;
    
    const isBaseSDG = (getCurrency() === 'SDG');
    const getColName = (id, fallback) => {
        if (window.CurrentGridConfig && Array.isArray(window.CurrentGridConfig.columns)) {
            const c = window.CurrentGridConfig.columns.find(col => String(col.id) === String(id));
            if (c && c.name) return c.name;
        }
        return fallback;
    };
    const basePriceName = getColName('price', 'السعر');
    const baseTotalName = getColName('total', 'الجملة');
    const priceHeader = isBaseSDG ? basePriceName : `${basePriceName} (دولار)`;
    const totalHeader = isBaseSDG ? baseTotalName : `${baseTotalName} (دولار)`;

    thead.innerHTML = `
        <tr>
            <th data-col-id="col_index" style="width: 45px; text-align: center; font-weight: 800;">${getColName('col_index', '#')}</th>
            <th data-col-id="available" style="width: 95px; text-align: center; font-weight: 800;" title="الكمية المتوفرة بالمخزن تلقائياً">${getColName('available', 'المتاح')}</th>
            <th data-col-id="warehouse" style="width: 130px; text-align: center; font-weight: 800;">${getColName('warehouse', 'المخزن')}</th>
            <th data-col-id="item" style="width: auto; min-width: 250px; text-align: center; font-weight: 800;">${getColName('item', 'الصنف')}</th>
            <th data-col-id="unit" style="width: 105px; text-align: center; font-weight: 800;">${getColName('unit', 'الوحدة')}</th>
            <th data-col-id="quantity" style="width: 115px; text-align: center; font-weight: 800;">${getColName('quantity', 'الكمية')}</th>
            <th data-col-id="price" style="width: 170px; text-align: center; font-weight: 800;">${priceHeader}</th>
            <th data-col-id="total" style="width: 210px; min-width: 180px; text-align: center; font-weight: 800;">${totalHeader}</th>
            <th data-col-id="action" style="width: 86px; text-align: center; font-weight: 800;">${getColName('action', 'إجراء')}</th>
        </tr>
    `;
    if (typeof applyGridSettings === 'function') {
        applyGridSettings();
    }
}

function saveAdvancedColSettings() {
    const colId = document.getElementById('edit-col-id').value;
    const applyToAll = document.getElementById('edit-col-apply-all') ? document.getElementById('edit-col-apply-all').checked : false;
    
    if (colId) {
        const newAlias = document.getElementById('edit-col-alias').value;
        const newColor = document.getElementById('edit-col-color').value;
        const newBgColor = document.getElementById('edit-col-bgcolor').value;
        const newFontSize = document.getElementById('edit-col-fontsize').value;
        const newFontWeight = document.getElementById('edit-col-fontweight').value;
        const newAlign = document.getElementById('edit-col-align').value;
        const newDecimals = parseInt(document.getElementById('edit-col-decimals').value) || 0;
        const newThousands = document.getElementById('edit-col-thousands').value;
        const newWidth = document.getElementById('edit-col-width').value;
        
        gridColumnsConfig[colId].alias = newAlias;
        gridColumnsConfig[colId].color = newColor;
        gridColumnsConfig[colId].backgroundColor = newBgColor;
        gridColumnsConfig[colId].fontSize = newFontSize;
        gridColumnsConfig[colId].fontWeight = newFontWeight;
        gridColumnsConfig[colId].align = newAlign;
        gridColumnsConfig[colId].decimals = newDecimals;
        gridColumnsConfig[colId].thousandsSeparator = newThousands;
        if (newWidth) gridColumnsConfig[colId].width = newWidth;
        
        if (applyToAll) {
            Object.keys(gridColumnsConfig).forEach(k => {
                gridColumnsConfig[k].color = newColor;
                gridColumnsConfig[k].backgroundColor = newBgColor;
                gridColumnsConfig[k].fontSize = newFontSize;
                gridColumnsConfig[k].fontWeight = newFontWeight;
                gridColumnsConfig[k].align = newAlign;
                gridColumnsConfig[k].decimals = newDecimals;
                gridColumnsConfig[k].thousandsSeparator = newThousands;
                if (newWidth) gridColumnsConfig[k].width = newWidth;
            });
        }
    }
    
    // Save global visibility
    Object.keys(gridColumnsConfig).forEach(k => {
        const chk = document.getElementById(`global-vis-${k}`);
        if (chk) {
            gridColumnsConfig[k].visible = chk.checked;
        }
    });
    
    window.previewBackupConfig = null; // Clear backup on save
    
    localStorage.setItem('erp_purchase_grid_config', JSON.stringify(gridColumnsConfig));
    closeModal('advanced-col-settings-modal');
    renderGrid();
    recalcAll(); 
}

function previewAdvancedColSettings() {
    const colId = document.getElementById('edit-col-id').value;
    const applyToAll = document.getElementById('edit-col-apply-all') ? document.getElementById('edit-col-apply-all').checked : false;
    
    if (!colId) return;
    
    // Deep copy from backup to reset other columns if applyToAll is toggled off
    if (window.previewBackupConfig) {
        gridColumnsConfig = JSON.parse(JSON.stringify(window.previewBackupConfig));
    }

    const newAlias = document.getElementById('edit-col-alias').value;
    const newColor = document.getElementById('edit-col-color').value;
    const newBgColor = document.getElementById('edit-col-bgcolor').value;
    const newFontSize = document.getElementById('edit-col-fontsize').value;
    const newFontWeight = document.getElementById('edit-col-fontweight').value;
    const newAlign = document.getElementById('edit-col-align').value;
    const newDecimals = parseInt(document.getElementById('edit-col-decimals').value) || 0;
    const newThousands = document.getElementById('edit-col-thousands').value;
    const newWidth = document.getElementById('edit-col-width').value;
    
    gridColumnsConfig[colId].alias = newAlias;
    gridColumnsConfig[colId].color = newColor;
    gridColumnsConfig[colId].backgroundColor = newBgColor;
    gridColumnsConfig[colId].fontSize = newFontSize;
    gridColumnsConfig[colId].fontWeight = newFontWeight;
    gridColumnsConfig[colId].align = newAlign;
    gridColumnsConfig[colId].decimals = newDecimals;
    gridColumnsConfig[colId].thousandsSeparator = newThousands;
    if (newWidth) gridColumnsConfig[colId].width = newWidth;
    
    if (applyToAll) {
        Object.keys(gridColumnsConfig).forEach(k => {
            gridColumnsConfig[k].color = newColor;
            gridColumnsConfig[k].backgroundColor = newBgColor;
            gridColumnsConfig[k].fontSize = newFontSize;
            gridColumnsConfig[k].fontWeight = newFontWeight;
            gridColumnsConfig[k].align = newAlign;
            gridColumnsConfig[k].decimals = newDecimals;
            gridColumnsConfig[k].thousandsSeparator = newThousands;
            if (newWidth) gridColumnsConfig[k].width = newWidth;
        });
    }
    
    renderGrid(); // Live preview render
}

function cancelAdvancedColSettings() {
    if (window.previewBackupConfig) {
        gridColumnsConfig = JSON.parse(JSON.stringify(window.previewBackupConfig));
        window.previewBackupConfig = null;
        renderGrid(); // Revert preview
    }
    closeModal('advanced-col-settings-modal');
}

// ════════════════════════════════════════
//  RENDER GRID
// ════════════════════════════════════════
function renderGrid() {
    renderGridHead();

    const tbody = document.getElementById('grid-body');
    const mCards = document.getElementById('mobile-cards');
    const empty = document.getElementById('empty-state');

    if (tbody) tbody.innerHTML = '';
    if (mCards) mCards.innerHTML = '';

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

        const isBaseSDG = (getCurrency() === 'SDG');
        
        let trHtml = `
            <td data-col-id="col_index" style="text-align: center; vertical-align: top;"><div class="row-num" style="height:44px;display:flex;align-items:center;justify-content:center;">${idx + 1}</div></td>
            <td data-col-id="available" style="text-align: center; vertical-align: top;">
                <span class="g-readonly avail-val" data-avail="${row.id}" style="display: flex; align-items: center; justify-content: center; width: 100%; height: 44px; min-height: 44px; box-sizing: border-box; text-align: center; background: rgba(56, 189, 248, 0.1); border: 1px solid rgba(56, 189, 248, 0.2); border-radius: 9px; padding: 0 4px;" title="الكمية المتوفرة حالياً بالمخزن تلقائياً">
                    ${fmtNum(calcs.availQty, 'available')}
                </span>
            </td>
            <td data-col-id="warehouse" style="text-align: center; vertical-align: top;">
                <select class="g-select" onchange="updateRow(${row.id},'warehouseId',this.value); if(window.autoFitGridCells) window.autoFitGridCells();" tabindex="-1" style="text-align: center; width: 100%; height: 44px; min-height: 44px; box-sizing: border-box;">
                    <option value="">نفس الفاتورة ↩</option>
                    ${WAREHOUSES.map(w => `<option value="${w.id}" ${w.id === row.warehouseId ? 'selected' : ''}>${w.name}</option>`).join('')}
                </select>
            </td>
            <td data-col-id="item" style="position:relative; text-align: right; vertical-align: top;">
                <div style="position:relative; width: 100%;">
                    <input type="text" class="g-input" id="item-search-${row.id}" placeholder="ابحث أو اختر الصنف..." 
                        value="${item ? item.name : ''}" autocomplete="one-time-code"
                        style="text-align: right; width: 100%; height: 44px; min-height: 44px; box-sizing: border-box;"
                        onfocus="if(this.closest('tr')) { this.closest('tr').style.zIndex='999999'; this.closest('tr').style.position='relative'; } showItemDropdown(${row.id})" onkeydown="handleItemSearchKeydown(event, ${row.id})" 
                        onblur="hideItemDropdownDelayed(${row.id})" 
                        oninput="filterItemDropdown(${row.id})">
                    <div class="custom-dropdown-list" id="item-dropdown-list-${row.id}" style="text-align:right; min-width: 260px; white-space: normal;">
                    </div>
                </div>
            </td>
            <td data-col-id="unit" style="text-align: center; vertical-align: top;">
                <select class="g-select" data-unit-select="${row.id}" style="width: 100%; height: 44px; min-height: 44px; box-sizing: border-box;" onchange="updateRow(${row.id},'selectedUnit',this.value); renderGrid();">
                    ${itemUnitsHtml}
                </select>
            </td>
            <td data-col-id="quantity" style="text-align: center; vertical-align: top;">
                <input type="text" inputmode="decimal" class="g-input" data-qty-input="${row.id}" value="${row.quantity ? fmtNum(row.quantity, 'quantity') : ''}" placeholder="0"
                    onfocus="this.select()" oninput="updateRow(${row.id},'quantity',this.value); if(window.autoFitSingleInput) window.autoFitSingleInput(this);"
                    onblur="this.value=parseNum(this.value)?fmtNum(parseNum(this.value),'quantity'):''; if(window.autoFitSingleInput) window.autoFitSingleInput(this);" style="text-align: center; width: 100%; height: 44px; min-height: 44px; box-sizing: border-box; margin: 0 auto; display: block;">
            </td>
            <td data-col-id="price" style="text-align: center; position: relative; vertical-align: top;">
                <input type="text" inputmode="decimal" class="g-input" data-price-input="${row.id}" value="${fmtNum(row.price, 'price')}"
                    onfocus="this.select()" oninput="updateRow(${row.id},'price',this.value); if(window.autoFitSingleInput) window.autoFitSingleInput(this);"
                    onblur="this.value=fmtNum(parseNum(this.value), 'price'); if(window.autoFitSingleInput) window.autoFitSingleInput(this);" 
                    style="text-align: center; width: 100%; height: 44px; min-height: 44px; box-sizing: border-box; margin: 0 auto; display: block;">
                <span class="btn-icon pur-price-audit-pill" data-price-hint="${row.id}" onclick="if(this.getAttribute('data-audit-msg') && typeof showToast==='function') showToast(this.getAttribute('data-audit-msg'), this.getAttribute('data-lamp-state')?.startsWith('red') ? 'warning' : 'info', 4500); if(typeof showPriceHistory==='function') showPriceHistory(${row.id}, 'purchase')" style="display:none;"></span>
            </td>
            <td data-col-id="total" style="text-align: center; min-width: 180px; vertical-align: top;">
                <span class="g-readonly total-val" data-total="${row.id}" style="display: flex; align-items: center; justify-content: center; width: 100%; height: 44px; min-height: 44px; box-sizing: border-box; text-align: center;">${fmtNum(calcs.total, 'total')}</span>
            </td>
            <td data-col-id="action" style="text-align: center; vertical-align: top;">
                <div style="display: inline-flex; gap: 6px; justify-content: center; align-items: center; height: 44px;">
                    <button type="button" class="add-row-btn" onclick="addRow()" title="إضافة سطر جديد" style="width: 32px; height: 32px; background: linear-gradient(135deg, rgba(16,185,129,0.22), rgba(5,150,105,0.38)); border: 1px solid rgba(16,185,129,0.5); color: #34d399; border-radius: 8px; padding: 0; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; transition: all 0.2s ease; box-shadow: 0 2px 6px rgba(16,185,129,0.18);">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    </button>
                    <button type="button" class="del-btn" onclick="removeRow(${row.id})" title="حذف السطر" style="width: 32px; height: 32px; background: linear-gradient(135deg, rgba(239,68,68,0.18), rgba(185,28,28,0.32)); border: 1px solid rgba(239,68,68,0.45); color: #f87171; border-radius: 8px; padding: 0; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; transition: all 0.2s ease; box-shadow: 0 2px 6px rgba(239,68,68,0.15);">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                    </button>
                </div>
            </td>
        `;
        const tr = document.createElement('tr');
        tr.innerHTML = trHtml;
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
                    <label class="label">الوحدة</label>
                    <select class="ctrl-input" onchange="updateRow(${row.id},'selectedUnit',this.value); renderGrid();" tabindex="-1">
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
                        onfocus="this.select()" oninput="updateRow(${row.id},'quantity',this.value)">
                </div>
                <div class="ctrl-group">
                    <label class="label" style="color:#6366f1;">الشيلة</label>
                    <div class="ctrl-input readonly" data-m-shila="${row.id}" style="color:#6366f1; font-weight:bold; text-align:center;">${fmtNum(calcs.shilaQty)}</div>
                </div>
                <div class="ctrl-group">
                    <label class="label" style="color:#ef4444;">باقي سيخ</label>
                    <div class="ctrl-input readonly" data-m-shila-rem="${row.id}" style="color:#ef4444; font-weight:bold; text-align:center;">${fmtNum(calcs.shilaRem)}</div>
                </div>
                <div class="ctrl-group">
                    <label class="label">السعر <button class="btn-icon" onclick="showPriceHistory(${row.id}, 'purchase')" title="سجل أسعار الصنف للمورد" style="color:#38bdf8; background:none; border:none; cursor:pointer; padding:0; margin-right:4px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg></button></label>
                    <div style="display:flex; gap:4px;">
                        <input type="text" inputmode="decimal" class="ctrl-input" value="${fmtNum(row.price)}" placeholder="0"
                            onfocus="this.select()" oninput="updateRow(${row.id},'price',this.value)"
                            onblur="this.value=fmtNum(parseNum(this.value))" style="flex:1;">
                    </div>
                </div>
                <div class="ctrl-group">
                    <label class="label">عدد ${item ? item.baseUnit : ''}</label>
                    <input type="text" inputmode="decimal" class="ctrl-input" data-base-input="${row.id}" value="${fmtNum(calcs.baseQty)}" placeholder="0"
                        onfocus="this.select()" oninput="updateRow(${row.id},'customBaseQty',this.value)"
                        onblur="this.value=fmtNum(parseNum(this.value))" style="color:var(--primary-accent); font-weight:700;" tabindex="-1">
                </div>
                <div class="ctrl-group">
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
                <div class="ctrl-group">
                    <label class="label">سعر الشراء</label>
                    <input type="text" inputmode="decimal" class="ctrl-input" placeholder="0" value="${row.buyPrice !== undefined ? fmtNum(row.buyPrice) : ''}" onfocus="this.select()" oninput="updateRow(${row.id},'buyPrice',this.value)" onblur="this.value=fmtNum(parseNum(this.value))">
                </div>
            </div>
            <div class="m-card-total" data-m-total="${row.id}">${fmtNum(calcs.total)} ${getCurrency()}</div>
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
}

// ════════════════════════════════════════
//  ADJUSTMENTS (Discount / Tax / Addition)
// ════════════════════════════════════════
function getInvoiceTotal() {
    return rows.reduce((s, r) => s + (r.quantity * r.price), 0);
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
    const isBaseSDG = (cur === 'SDG');
    const exRate = parseNum(document.getElementById('hdr-exchange-rate').value) || 1;
    
    // Update secondary price header text based on currency
    const thFcPrice = document.querySelector('.th-fcprice');
    if (thFcPrice) {
        thFcPrice.textContent = isBaseSDG ? 'سعر الوحدة أجنبي' : 'سعر الوحدة جنيه';
    }
    const thFcTotal = document.querySelector('.th-fctotal');
    if (thFcTotal) {
        thFcTotal.textContent = isBaseSDG ? 'جملة الوحدة أجنبي' : 'جملة الوحدة جنيه';
    }
    
    // Update mobile labels if any
    document.querySelectorAll('.fc-total-label').forEach(lbl => {
        lbl.textContent = isBaseSDG ? 'جملة الوحدة أجنبي' : 'جملة الوحدة جنيه';
    });

    let invTotalLocal = 0;
    let invTotalFc = 0;

    // Recompute fcPrice for all rows and update DOM
    rows.forEach(row => {
        if (isBaseSDG) {
            row.fcPrice = (row.price || 0) / exRate;
        } else {
            row.fcPrice = (row.price || 0) * exRate;
        }
        
        let rowQty = parseNum(row.quantity);
        let rowPriceLocal = parseNum(row.price);
        let rowPriceFc = parseNum(row.fcPrice);

        invTotalLocal += (rowQty * rowPriceLocal);
        invTotalFc += (rowQty * rowPriceFc);

        updateRowCalcs(row.id);
    });

    const laborLoc = parseNum(document.getElementById('t-labor')?.value || 0);
    const transportLoc = parseNum(document.getElementById('t-transport')?.value || 0);
    const additionsLoc = parseNum(document.getElementById('t-additions-loc')?.value || document.getElementById('t-additions')?.value || document.getElementById('addition-amt')?.value || 0);
    const taxLoc = parseNum(document.getElementById('t-tax-loc')?.value || document.getElementById('t-tax')?.value || document.getElementById('tax-amt')?.value || 0);
    const discountLoc = parseNum(document.getElementById('t-discount-loc')?.value || document.getElementById('t-discount')?.value || document.getElementById('discount-amt')?.value || 0);

    const laborFc = parseNum(document.getElementById('t-labor-fc')?.value || 0);
    const transportFc = parseNum(document.getElementById('t-transport-fc')?.value || 0);
    const additionsFc = parseNum(document.getElementById('t-additions-fc')?.value || 0);
    const taxFc = parseNum(document.getElementById('t-tax-fc')?.value || 0);
    const discountFc = parseNum(document.getElementById('t-discount-fc')?.value || 0);

    let grandLoc = 0;
    let grandFc = 0;
    if (isBaseSDG) {
        grandLoc = invTotalLocal + laborLoc + transportLoc + additionsLoc + taxLoc - discountLoc;
        grandFc = invTotalFc + laborFc + transportFc + additionsFc + taxFc - discountFc;
    } else {
        grandLoc = invTotalLocal + laborLoc + transportLoc + additionsLoc + taxLoc - discountLoc;
        grandFc = invTotalFc + laborFc + transportFc + additionsFc + taxFc - discountFc;
    }

    // Update totals display (Internal Hidden)
    const tInvoiceTotal = document.getElementById('t-invoice-total');
    if (tInvoiceTotal) tInvoiceTotal.textContent = fmtNum(invTotalLocal);
    const tInvoiceTotalFc = document.getElementById('t-invoice-total-fc');
    if (tInvoiceTotalFc) tInvoiceTotalFc.textContent = fmtNum(invTotalFc);
    
    // Update labels dynamically based on currency
    const lblLocal = document.getElementById('lbl-grand-local');
    const lblFc = document.getElementById('lbl-grand-fc');
    const thCol1 = document.getElementById('th-totals-col1');
    const thCol2 = document.getElementById('th-totals-col2');
    
    if (lblLocal && lblFc) {
        if (isBaseSDG) {
            lblLocal.textContent = 'صافي محلي';
            lblLocal.style.color = '#38bdf8';
            lblFc.textContent = 'صافي أجنبي';
            lblFc.style.color = '#10b981';
            if (thCol1) thCol1.textContent = 'محلي';
            if (thCol2) thCol2.textContent = 'أجنبي';
        } else {
            lblLocal.textContent = 'صافي أجنبي';
            lblLocal.style.color = '#10b981';
            lblFc.textContent = 'صافي محلي';
            lblFc.style.color = '#38bdf8';
            if (thCol1) thCol1.textContent = 'أجنبي';
            if (thCol2) thCol2.textContent = 'محلي';
        }
    }

    // Update dual grand totals (remove currency symbols per user request)
    const tGrandLocal = document.getElementById('t-grand-local');
    if (tGrandLocal) tGrandLocal.textContent = fmtNum(grandLoc);
    const tGrandFc = document.getElementById('t-grand-fc');
    if (tGrandFc) tGrandFc.textContent = fmtNum(grandFc);

    // Sync visible dual SDG/USD grand totals in #grid-foot immediately on every recalc
    if (typeof window.formatGrandTotalsDualSdgUsd === 'function') {
        window.formatGrandTotalsDualSdgUsd();
    } else {
        const dynLoc = document.getElementById('t-grand-dynamic-loc');
        const dynFc = document.getElementById('t-grand-dynamic-fc');
        const exR = parseFloat(document.getElementById('hdr-exchange-rate')?.value) || parseFloat(window.SYSTEM_USD_RATE) || 1;
        const isSdgNow = (getCurrency() === 'SDG');
        if (dynLoc) dynLoc.textContent = Math.round(isSdgNow ? grandLoc : (grandFc > 0 ? grandFc : grandLoc * exR)).toLocaleString('en-US');
        if (dynFc) dynFc.textContent = (isSdgNow ? (grandFc > 0 ? grandFc : (exR > 0 ? grandLoc / exR : 0)) : grandLoc).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // Footer grand
    const footerGrand = document.getElementById('footer-grand');
    if (footerGrand) footerGrand.textContent = fmtNum(grandLoc);

    // Dynamic UI Animation — toggle CSS classes
    const totalsCard = document.getElementById('totals-calc-card');
    const formCard = document.getElementById('form-fields-card');
    if (totalsCard && formCard) {
        const hasItems = rows.some(r => (parseFloat(r.price) || 0) * (parseFloat(r.quantity) || 0) > 0);
        const topContainer = document.getElementById('purchase-top-container');

        if (hasItems) {
            // Remove hiding classes, add showing classes
            totalsCard.classList.remove('hidden-totals');
            formCard.classList.remove('expanded-form');
            if (topContainer) topContainer.classList.remove('form-expanded');
        } else {
            // Add hiding classes, add expanded class
            totalsCard.classList.add('hidden-totals');
            formCard.classList.add('expanded-form');
            if (topContainer) topContainer.classList.add('form-expanded');
        }
    }
    
    // Recalculate payment details summary if payment panel functions exist
    if (typeof recalcPaymentSummary === 'function') {
        recalcPaymentSummary();
    }
}

// ════════════════════════════════════════
//  SAVE / SUBMIT
// ════════════════════════════════════════
function saveDraft() {
    if (rows.length === 0) { showToast('⚠️ لا توجد أصناف لحفظها', 'warning'); return; }
    
    const cashActive = document.getElementById('toggle-cash').classList.contains('active');
    const creditActive = document.getElementById('toggle-credit').classList.contains('active');
    const bankActive = document.getElementById('toggle-bank').classList.contains('active');
    const chequeActive = document.getElementById('toggle-cheque').classList.contains('active');
    
    const cashAmt = cashActive ? parseNum(document.getElementById('pay-cash-amount').value) : 0;
    const creditAmt = creditActive ? parseNum(document.getElementById('pay-credit-amount').value) : 0;
    
    let bankTransfers = [];
    if (bankActive) {
        document.querySelectorAll('#bank-transfers-list .payment-row-item').forEach(row => {
            const bankSelEl = row.querySelector('.bt-bank-select');
            const branchSelEl = row.querySelector('.bt-branch-select');
            const selectedBankVal = bankSelEl ? bankSelEl.value : '';
            const selectedBankName = bankSelEl && bankSelEl.selectedIndex >= 0 ? bankSelEl.options[bankSelEl.selectedIndex].text.replace(/^🏦\s*/, '').trim() : selectedBankVal;
            const branchAccId = branchSelEl ? branchSelEl.value : '';
            const branchName = branchSelEl && branchSelEl.selectedIndex >= 0 ? (branchSelEl.options[branchSelEl.selectedIndex].dataset.branch || branchSelEl.options[branchSelEl.selectedIndex].text.replace(/^🏢\s*/, '').trim()) : '';
            const bankAccountId = branchAccId || selectedBankVal;
            const cpBankSel = row.querySelector('.bt-cp-bank-select');
            const counterpartyBank = cpBankSel ? cpBankSel.value : '';
            const refEl = row.querySelector('.bt-ref-input') || row.querySelector('.bt-no-input');
            const reference = refEl ? refEl.value : '';
            const noteEl = row.querySelector('.bt-note-input');
            const notes = noteEl ? noteEl.value : '';
            const amountEl = row.querySelector('.bt-amount-input');
            const amount = amountEl ? parseNum(amountEl.value) : 0;
            if (amount > 0) {
                bankTransfers.push({ bankAccountId, bankName: selectedBankName, branch: branchAccId ? branchName : '', counterpartyBank, reference, notes, amount });
            }
        });
    }
    
    let cheques = [];
    if (chequeActive) {
        document.querySelectorAll('#cheques-list .payment-row-item').forEach(row => {
            const chequeNo = row.querySelector('.ch-no-input') ? row.querySelector('.ch-no-input').value : '';
            const bankSelectEl = row.querySelector('.ch-bank-select');
            const branchSelEl = row.querySelector('.ch-branch-select');
            const selectedBankVal = bankSelectEl ? bankSelectEl.value : '';
            const bankName = bankSelectEl && bankSelectEl.selectedIndex >= 0 ? bankSelectEl.options[bankSelectEl.selectedIndex].text.replace(/^🏦\s*/, '').trim() : selectedBankVal;
            const branchAccId = branchSelEl ? branchSelEl.value : '';
            const branchName = branchSelEl && branchSelEl.selectedIndex >= 0 ? (branchSelEl.options[branchSelEl.selectedIndex].dataset.branch || branchSelEl.options[branchSelEl.selectedIndex].text.replace(/^🏢\s*/, '').trim()) : '';
            const bankAccountId = branchAccId || selectedBankVal;
            const cpBankSel = row.querySelector('.ch-cp-bank-select');
            const counterpartyBank = cpBankSel ? cpBankSel.value : '';
            const dueDate = row.querySelector('.ch-date-input') ? row.querySelector('.ch-date-input').value : '';
            const noteEl = row.querySelector('.bt-note-input');
            const notes = noteEl ? noteEl.value : '';
            const amountEl = row.querySelector('.ch-amount-input');
            const amount = amountEl ? parseNum(amountEl.value) : 0;
            if (amount > 0) {
                cheques.push({ chequeNo, bankAccountId, bankName, branch: branchAccId ? branchName : '', counterpartyBank, dueDate, notes, amount });
            }
        });
    }

    const data = {
        createdBy: (JSON.parse(localStorage.getItem('user')) || {}).id || 'unknown',
        invoiceNo: document.getElementById('hdr-inv-no').value,
        date: document.getElementById('hdr-date').value,
        customer: document.getElementById('hdr-customer').value,
        saleType: currentSaleType,
        currency: getCurrency(),
        exchangeRate: document.getElementById('hdr-exchange-rate').value,
        systemExchangeRate: (typeof window.getExchangeRateForCurrency === 'function' ? window.getExchangeRateForCurrency('USD') : 1) || 1,
        paymentMethod: getPaymentMethodFromUI(),
        paymentAccountId: document.getElementById('hdr-payment-account') ? document.getElementById('hdr-payment-account').value : '',
        cashAmount: cashAmt,
        creditAmount: creditAmt,
        bankTransfers: bankTransfers,
        cheques: cheques,
        dueDate: creditAmt > 0 ? document.getElementById('pay-credit-due-date').value : '',
        warehouse: document.getElementById('hdr-warehouse').value,
        costCenter: document.getElementById('hdr-cost-center')?.value || '',
        description: document.getElementById('hdr-description').value,
        items: rows,
        notes: document.getElementById('inv-notes').value,
        status: 'draft',
        grandTotal: parseNum(document.getElementById('t-grand-local')?.textContent || 0),
        totalAmount: parseNum(document.getElementById('t-grand-local')?.textContent || 0),
        laborCost: parseNum(document.getElementById('t-labor')?.value || 0),
        laborCostFc: parseNum(document.getElementById('t-labor-fc')?.value || 0),
        transportCost: parseNum(document.getElementById('t-transport')?.value || 0),
        transportCostFc: parseNum(document.getElementById('t-transport-fc')?.value || 0),
        additionsCost: parseNum(document.getElementById('t-additions-loc')?.value || 0),
        additionsCostFc: parseNum(document.getElementById('t-additions-fc')?.value || 0),
        taxCost: parseNum(document.getElementById('t-tax-loc')?.value || 0),
        taxCostFc: parseNum(document.getElementById('t-tax-fc')?.value || 0),
        discountCost: parseNum(document.getElementById('t-discount-loc')?.value || 0),
        discountCostFc: parseNum(document.getElementById('t-discount-fc')?.value || 0),
        landedCostMode: document.getElementById('hdr-landed-cost-mode')?.value || 'value'
    };
    localStorage.setItem('erp_draft_' + data.invoiceNo, JSON.stringify(data));
    showToast('📑 تم حفظ المسودة بنجاح', 'success', 2500);
}

async function submitInvoice(ignoreWarnings = false) {
    if (currentViewedInvoiceNo) {
        // Edit mode check
        const invDate = document.getElementById('hdr-date').value;
        if (typeof window.canEditRecordAsync === 'function' ? !(await window.canEditRecordAsync(invDate, 'purchase')) : !window.canEditRecord(invDate, 'purchase')) {
            return; // blocked by policy
        }
    }

    let custId = document.getElementById('hdr-customer').value;
    const searchVal = document.getElementById('hdr-customer-search').value.trim();
    if (!custId && searchVal) {
        let exactMatch = VENDORS.find(c => c.name === searchVal);
        if (!exactMatch) {
            exactMatch = VENDORS.find(c => c.name && c.name.trim().toLowerCase() === searchVal.toLowerCase());
        }
        if (!exactMatch) {
            exactMatch = VENDORS.find(c => c.name && c.name.toLowerCase().includes(searchVal.toLowerCase()));
        }
        if (exactMatch) {
            selectCustomer(exactMatch.id, exactMatch.name);
            custId = exactMatch.id;
        }
    }

    // Fallback: If still no vendor ID but searchVal exists or if empty, default to general supplier
    if (!custId) {
        let defaultSupp = VENDORS.find(c => c.id === 'walk-in' || c.id === 'SUP-GENERAL' || (c.name && c.name.includes('عام')));
        if (!defaultSupp && VENDORS.length > 0) defaultSupp = VENDORS[0];
        if (defaultSupp) {
            selectCustomer(defaultSupp.id, searchVal || defaultSupp.name);
            custId = defaultSupp.id;
        } else {
            custId = 'SUP-GENERAL';
            selectCustomer(custId, searchVal || 'مورد عام');
        }
    }

    if (rows.length === 0) {
        window.focusRequiredPurchaseField('#quick-item-search', '⚠️ لا يمكن اعتماد فاتورة فارغة — ابحث عن الصنف أو امسح الباركود أولاً');
        return;
    }

    const emptyRowIdx = rows.findIndex(r => !r.itemId);
    if (emptyRowIdx !== -1) {
        const emptyRowInput = document.querySelector(`#pos-grid tbody tr:nth-child(${emptyRowIdx + 1}) input`) || document.getElementById('quick-item-search');
        window.focusRequiredPurchaseField(emptyRowInput, `⚠️ يرجى اختيار الصنف للسطر رقم (${emptyRowIdx + 1})`);
        return;
    }

    const zeroQtyIdx = rows.findIndex(r => (parseFloat(r.quantity) || 0) <= 0);
    if (zeroQtyIdx !== -1) {
        const qtyInput = document.querySelector(`#pos-grid tbody tr:nth-child(${zeroQtyIdx + 1}) [data-qty-input]`) || document.querySelector(`#pos-grid tbody tr:nth-child(${zeroQtyIdx + 1}) td[data-col-id="quantity"] input`) || document.querySelector(`#pos-grid tbody tr:nth-child(${zeroQtyIdx + 1}) td[data-col-id="qty"] input`);
        window.focusRequiredPurchaseField(qtyInput || '#quick-item-search', `⚠️ الكمية في السطر رقم (${zeroQtyIdx + 1}) يجب أن تكون أكبر من صفر`);
        return;
    }

    let warnings = [];

    // Removed stock check and credit check because this is a Purchase (Adding to stock, increasing debt)

    
    const _docDateStr = document.getElementById('hdr-date') ? document.getElementById('hdr-date').value : new Date().toISOString().split('T')[0];
    if (!window.canCreateRecord(_docDateStr)) return;

    if (window.isSubmitting) return;
    window.isSubmitting = true;
    const _submitGuardTimer = setTimeout(() => { window.isSubmitting = false; }, 2500);

    // 🛡️ ATOMIC TRANSACTION SNAPSHOT (Rollback state if any step fails)
    const _atomicKeys = [
        'erp_banks_v1', 'erp_safes_v1', 'erp_suppliers_v1',
        'erp_single_payments_v1', 'erp_checks_v1', 'erp_items_v1',
        'erp_inventory_v1', 'erp_purchase_invoices_v1', 'erp_purchases_v1',
        'magaies_local_purchase_invoices_v1', 'erp_journal_entries_v1'
    ];
    const _atomicSnapshot = {};
    try {
        _atomicKeys.forEach(k => { _atomicSnapshot[k] = localStorage.getItem(k); });
    } catch (_eSnap) {}

    try {

    // Commit the invoice number
    let committedNo;
    if (currentViewedInvoiceNo) {
        committedNo = currentViewedInvoiceNo; // keep old number in edit mode
    } else {
        committedNo = commitInvoiceNumber(currentSaleType); // increment
    }
    const cur = getCurrency();
    const isBase = (cur === 'SDG');
    const rateEl = document.getElementById('hdr-exchange-rate');
    const rate = rateEl ? (parseNum(rateEl.value) || 1) : 1;
    const grandTotal = document.getElementById('t-grand-local').textContent;
    const grandAmount = parseNum(grandTotal);

    // 🛡️ Enterprise Financial Approval Limits Enforcement (Purchase Amount)
    if (window.MagaieesPermissions && typeof window.MagaieesPermissions.checkFinancialLimits === 'function' && !window.managerOverrideBypass) {
        const invCheck = window.MagaieesPermissions.checkFinancialLimits('invoice_amount', grandAmount);
        if (!invCheck.allowed) {
            window.isSubmitting = false;
            window.MagaieesPermissions.requestManagerApproval({
                actionType: 'purchase_amount_exceeded',
                details: `إصدار فاتورة مشتريات بقيمة (${grandAmount.toLocaleString('en-US')} ${cur}) وهو أعلى من السقف المالي للمستخدم (${invCheck.maxAllowed.toLocaleString('en-US')} ${cur}).`,
                onApproved: (mgr) => {
                    window.managerOverrideBypass = true;
                    submitInvoice(ignoreWarnings);
                    setTimeout(() => { window.managerOverrideBypass = false; }, 2000);
                },
                onRejected: () => {
                    if (typeof showToast === 'function') showToast('❌ تم رفض اعتماد سقف فاتورة المشتريات المالي', 'warning');
                }
            });
            return;
        }
    }
    
    // Explicitly compute Local vs FC for robust accounting
    const localGrandAmount = isBase ? grandAmount : grandAmount * rate;
    const fcGrandAmount = isBase ? grandAmount / rate : grandAmount;

    // --- 1. Multi-Payment Read (Save without restrictive conditions) ---
    if (typeof recalcPaymentSummary === 'function') {
        recalcPaymentSummary();
    }
    const cashActive = document.getElementById('toggle-cash')?.classList.contains('active') || false;
    const creditActive = document.getElementById('toggle-credit')?.classList.contains('active') || false;
    const bankActive = document.getElementById('toggle-bank')?.classList.contains('active') || false;
    const chequeActive = document.getElementById('toggle-cheque')?.classList.contains('active') || false;

    let cashAmt = 0;
    let creditAmt = 0;
    let bankTransfers = [];
    let transfersSum = 0;
    let cheques = [];
    let chequesSum = 0;

    if (cashActive) {
        cashAmt = parseNum(document.getElementById('pay-cash-amount')?.value || 0);
    }

    const rollbackFail = (el, msg) => {
        clearTimeout(_submitGuardTimer);
        window.isSubmitting = false;
        const sb = document.getElementById('btn-submit-purchase-invoice');
        if (sb && sb.dataset) delete sb.dataset.purBusy;
        // Pre-save validation: NO localStorage writes have occurred yet — NEVER rewrite localStorage here
        // NEVER clear or hide entered payment rows — keep all transfers/cheques intact on screen and highlight only the offending field
        const pp = document.getElementById('payment-panel');
        const pl = document.getElementById('payment-layout');
        if (pp) pp.style.display = 'block';
        if (pl) pl.style.display = 'flex';
        const targetEl = (typeof el === 'string') ? document.querySelector(el) : el;
        const focusOffending = () => {
            if (targetEl && targetEl.style) {
                const parentSec = targetEl.closest && targetEl.closest('#pay-bank-section, #pay-cheque-section, #pay-cash-section');
                if (parentSec) parentSec.style.display = 'flex';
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
        const oldOv = document.getElementById('pur-pay-err-center-modal');
        if (oldOv) oldOv.remove();
        const ov = document.createElement('div');
        ov.id = 'pur-pay-err-center-modal';
        ov.style.cssText = 'position:fixed;inset:0;z-index:2147483647;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(2,6,23,0.68);backdrop-filter:blur(7px);direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
        const cardBg = isLight ? 'linear-gradient(160deg,#ffffff 0%,#fff7ed 60%,#fee2e2 100%)' : 'linear-gradient(160deg,#172554 0%,#0f172a 58%,#1e1b4b 100%)';
        const cardBorder = isLight ? '3px solid #dc2626' : '2.5px solid #f87171';
        const txtCol = isLight ? '#140c06' : '#ffffff';
        const enteredVal = (!isShort && targetEl && targetEl.value && String(targetEl.value).trim()) ? `<div style="display:inline-flex;align-items:center;gap:8px;padding:6px 16px;border-radius:10px;background:${isLight ? '#fee2e2' : 'rgba(239,68,68,0.22)'};border:1.5px solid #ef4444;color:${isLight ? '#991b1b' : '#fecaca'};font-size:1.15rem;font-weight:900;font-family:Outfit,monospace;direction:ltr;margin-bottom:14px;">${String(targetEl.value).trim()}</div>` : '';
        const btnTxt = (isShort || isDup) ? '✏️ تعديل الرقم' : '✏️ تعديل الرقم الآن';
        ov.innerHTML = `<div style="width:min(${isShort ? '460px' : '520px'},94vw);background:${cardBg};border:${cardBorder};border-radius:22px;padding:28px 26px 24px;text-align:center;box-shadow:0 28px 75px rgba(0,0,0,0.62),0 0 0 4px rgba(239,68,68,0.22),inset 0 1.5px 0 rgba(255,255,255,0.25);animation:cardPopIn 0.24s cubic-bezier(0.22,1,0.36,1);">
            <div style="width:70px;height:70px;margin:0 auto 14px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:2.2rem;background:radial-gradient(circle at 30% 30%,#fca5a5 0%,#ef4444 48%,#991b1b 100%);border:3px solid #fecaca;box-shadow:0 0 28px rgba(239,68,68,0.65),inset 0 2px 4px rgba(255,255,255,0.65);">🚫</div>
            <div style="font-size:1.48rem;font-weight:900;color:${isLight ? '#b91c1c' : '#fca5a5'};margin-bottom:10px;letter-spacing:0.2px;">${titleTxt}</div>
            ${enteredVal}
            <div style="font-size:1.18rem;font-weight:800;line-height:1.7;color:${txtCol};margin-bottom:22px;">${msg.replace(/^🚫\s*/, '')}</div>
            <div><button type="button" id="pur-pay-err-fix-btn" style="min-width:210px;height:48px;padding:0 26px;border-radius:13px;border:2px solid #fca5a5;border-bottom:4px solid #7f1d1d;background:linear-gradient(180deg,#ef4444 0%,#dc2626 52%,#b91c1c 100%);color:#ffffff;font-family:Cairo,sans-serif;font-size:1.12rem;font-weight:900;cursor:pointer;box-shadow:0 10px 24px rgba(220,38,38,0.45),inset 0 1.5px 0 rgba(255,255,255,0.45);">${btnTxt}</button></div>
        </div>`;
        const closeAndFocus = () => {
            document.removeEventListener('keydown', onKey);
            ov.remove();
            focusOffending();
        };
        const onKey = (ev) => { if (ev.key === 'Escape' || ev.key === 'Enter') { ev.preventDefault(); closeAndFocus(); } };
        ov.addEventListener('click', (ev) => { if (ev.target === ov) closeAndFocus(); });
        document.body.appendChild(ov);
        document.addEventListener('keydown', onKey);
        const fixBtn = document.getElementById('pur-pay-err-fix-btn');
        if (fixBtn) { fixBtn.onclick = closeAndFocus; setTimeout(() => fixBtn.focus(), 40); }
        if (typeof PaySound !== 'undefined' && typeof PaySound.error === 'function') PaySound.error();
    };

    if (bankActive) {
        document.querySelectorAll('#bank-transfers-list .payment-row-item').forEach((row, idx) => {
            const bankSelEl = row.querySelector('.bt-bank-select');
            const branchSelEl = row.querySelector('.bt-branch-select');
            const cpBankSelEl = row.querySelector('.bt-cp-bank-select');
            const selectedBankVal = bankSelEl ? bankSelEl.value : '';
            const bankName = bankSelEl && bankSelEl.selectedIndex >= 0 ? bankSelEl.options[bankSelEl.selectedIndex].text.replace(/^🏦\s*/, '').trim() : selectedBankVal;
            const branchAccId = branchSelEl ? branchSelEl.value : '';
            const branchName = branchSelEl && branchSelEl.selectedIndex >= 0 ? (branchSelEl.options[branchSelEl.selectedIndex].dataset.branch || branchSelEl.options[branchSelEl.selectedIndex].text.replace(/^🏢\s*/, '').trim()) : '';
            const bankAccountId = branchAccId || selectedBankVal;
            const counterpartyBank = cpBankSelEl ? cpBankSelEl.value : '';
            const refEl = row.querySelector('.bt-ref-input') || row.querySelector('.bt-no-input');
            const reference = refEl ? refEl.value.trim() : '';
            const imgHash = (refEl && refEl.dataset && refEl.dataset.imgHash) ? refEl.dataset.imgHash : '';
            const noteEl = row.querySelector('.bt-note-input');
            const notes = noteEl ? noteEl.value.trim() : '';
            const amountEl = row.querySelector('.bt-amount-input');
            const amount = amountEl ? parseNum(amountEl.value) : 0;
            if (amount > 0) {
                bankTransfers.push({ bankAccountId, bankName, branch: branchAccId ? branchName : '', counterpartyBank, reference, imgHash, notes, amount, _refEl: refEl, _bankEl: bankSelEl, _rowNum: idx + 1 });
                transfersSum += amount;
            }
        });
    }

    if (bankTransfers.length > 0) {
        const toLatinDigits = (v) => String(v || '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/\D/g, '');
        const seenLocalLast6 = new Map();
        const curLinkedV = (document.getElementById('pur-fin-mov-seq-badge')?.dataset?.targetVoucher || '').trim();
        const toVerifyServer = [];
        if (!(window._purVerifiedRefsSet instanceof Set)) window._purVerifiedRefsSet = new Set();

        for (let bIdx = 0; bIdx < bankTransfers.length; bIdx++) {
            const bt = bankTransfers[bIdx];
            const rowTag = ' (التحويلة رقم ' + bt._rowNum + ')';
            if (!bt.bankAccountId || String(bt.bankAccountId).trim() === '') {
                rollbackFail(bt._bankEl || '#bank-transfers-list', '🚫 شروط الحركة المالية' + rowTag + ': لابد من اختيار البنك قبل الحفظ — لم يتم حذف أي تحويلة، عدّل واحفظ.');
                return;
            }
            const cleanDigits = toLatinDigits(bt.reference);
            if (cleanDigits.length < 6) {
                rollbackFail(bt._refEl || '#bank-transfers-list', 'يجب أن يكون رقم التحويلة 6 خانات وما فوق');
                return;
            }
            const last6 = cleanDigits.slice(-6);
            if (seenLocalLast6.has(last6)) {
                rollbackFail(bt._refEl || '#bank-transfers-list', '🚫 رقم التحويلة مكرر داخل نفس الفاتورة بين التحويلة رقم ' + seenLocalLast6.get(last6) + ' والتحويلة رقم ' + bt._rowNum + ' (آخر 6 أرقام: ' + last6 + ') — عدّله واحفظ.');
                return;
            }
            seenLocalLast6.set(last6, bt._rowNum);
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
            const stores = ['erp_single_payments_v1', 'erp_single_receipts_v1', 'erp_payments_v1', 'erp_receipts_v1'];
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
                            rollbackFail(bt._refEl || '#bank-transfers-list', 'رقم التحويلة (' + bt.reference + ') تم استخدامه من قبل في حركة مالية رقم (' + (recNo || 'سابق') + ')' + fmtDupDay(rec.date || rec.createdAt) + ' في ' + resolveDupScreen(rec, stKey));
                            return;
                        }
                    }
                }
            }
            if (window.ElsajanaAccountingBrain) {
                const dup = window.ElsajanaAccountingBrain.checkBankakDuplicate(bt.reference, bt.imgHash, currentViewedInvoiceNo || '');
                if (dup && dup.duplicate) {
                    const bV = dup.voucherNo || dup.refId || '';
                    const bD = fmtDupDay(dup.date || dup.createdAt);
                    const bS = resolveDupScreen(dup, '');
                    rollbackFail(bt._refEl || '#bank-transfers-list', bV ? ('رقم التحويلة (' + bt.reference + ') تم استخدامه من قبل في حركة مالية رقم (' + bV + ')' + bD + ' في ' + bS) : ('رقم التحويلة (' + bt.reference + ') تم استخدامه من قبل في حركة مالية سابقة' + bD + ' في ' + bS));
                    return;
                }
            }
            const vKey = last6 + '|' + (currentViewedInvoiceNo || 'new');
            if (!window._purVerifiedRefsSet.has(vKey)) {
                toVerifyServer.push({ bt, cleanDigits, vKey, rowTag });
            }
        }

        // Batch server-side DB duplicate check for ALL transfers together (supports 12+ transfers cleanly without loop/reset)
        if (toVerifyServer.length > 0) {
            clearTimeout(_submitGuardTimer);
            window.isSubmitting = false;
            Promise.all(toVerifyServer.map(item =>
                fetch('single-cash-payment.php?api=check_duplicate&ref=' + encodeURIComponent(item.cleanDigits) + '&voucherNo=' + encodeURIComponent(currentViewedInvoiceNo ? curLinkedV : ''))
                    .then(r => r.json())
                    .then(res => ({ item, res }))
                    .catch(() => ({ item, res: { duplicate: false } }))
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
                    rollbackFail(dupHit.item.bt._refEl || '#bank-transfers-list', dupMsg);
                    return;
                }
                results.forEach(x => window._purVerifiedRefsSet.add(x.item.vKey));
                setTimeout(() => { results.forEach(x => window._purVerifiedRefsSet.delete(x.item.vKey)); }, 4000);
                submitInvoice(ignoreWarnings);
            });
            return;
        }
        bankTransfers.forEach(bt => { delete bt._refEl; delete bt._bankEl; delete bt._rowNum; });
    }

    if (chequeActive) {
        document.querySelectorAll('#cheques-list .payment-row-item').forEach((row, idx) => {
            const noEl = row.querySelector('.ch-no-input');
            const bankSelEl = row.querySelector('.ch-bank-select');
            const cpBankSelEl = row.querySelector('.ch-cp-bank-select');
            const chequeNo = noEl ? noEl.value.trim() : '';
            const bankAccountId = bankSelEl ? bankSelEl.value : '';
            const counterpartyBank = cpBankSelEl ? cpBankSelEl.value : '';
            const dueDate = row.querySelector('.ch-date-input') ? row.querySelector('.ch-date-input').value : '';
            const noteEl = row.querySelector('.bt-note-input') || row.querySelector('.ch-note-input');
            const notes = noteEl ? noteEl.value.trim() : '';
            const amountEl = row.querySelector('.ch-amount-input');
            const amount = amountEl ? parseNum(amountEl.value) : 0;
            if (amount > 0) {
                cheques.push({ chequeNo, bankAccountId, counterpartyBank, dueDate, notes, amount, _noEl: noEl, _bankEl: bankSelEl, _rowNum: idx + 1 });
                chequesSum += amount;
            }
        });
    }

    if (cheques.length > 0) {
        for (const ch of cheques) {
            const chTag = ' (الشيك رقم ' + ch._rowNum + ')';
            if (!ch.chequeNo) {
                rollbackFail(ch._noEl || '#cheques-list', '🚫 يرجى كتابة رقم الشيك' + chTag + ' قبل الحفظ — جميع البيانات محفوظة كما هي.');
                return;
            }
            if (!ch.bankAccountId) {
                rollbackFail(ch._bankEl || '#cheques-list', '🚫 يرجى اختيار البنك للشيك' + chTag + ' قبل الحفظ — جميع البيانات محفوظة كما هي.');
                return;
            }
            // تكرار رقم الشيك مسموح (مثلاً نفس الرقم من بنكين مختلفين مثل بنك فيصل وبنك الجزيرة)
            delete ch._noEl; delete ch._bankEl; delete ch._rowNum;
        }
    }

    // تم إزالة منع تكرار فاتورة نفس اليوم لعدم تعطيل الفواتير المتشابهة (قفل الضغط المزدوج isSubmitting ما زال فعالاً)

    // The remaining unpaid portion is automatically treated as Credit (آجل على حساب المورد)
    const totalPaymentsPaid = cashAmt + transfersSum + chequesSum;
    if (totalPaymentsPaid < grandAmount) {
        creditAmt = Math.max(0, grandAmount - totalPaymentsPaid);
    } else {
        creditAmt = 0;
    }

    if (!ignoreWarnings) {
        if (totalPaymentsPaid > grandAmount + 0.01) {
            window.isSubmitting = false;
            const overpaid = totalPaymentsPaid - grandAmount;
            const supplierSearchEl = document.getElementById('hdr-customer-search');
            const supplierName = (supplierSearchEl ? supplierSearchEl.value : '') || 'المورد';
            showOverpaymentConfirmModal({
                type: 'purchase',
                grand: grandAmount,
                paid: totalPaymentsPaid,
                overpaid: overpaid,
                cur: cur,
                partnerName: supplierName,
                onConfirm: () => submitInvoice(true),
                onCancel: () => {
                    window.isSubmitting = false;
                    const cashInp = document.getElementById('pay-cash-amount');
                    if (cashInp) cashInp.focus();
                }
            });
            return;
        }
    }

    let paymentMethod = 'credit';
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

    // Save invoice data
    const supplierSearchEl = document.getElementById('hdr-customer-search');
    const curUser = (typeof window.getCurrentUserInfo === 'function') 
        ? window.getCurrentUserInfo() 
        : (JSON.parse(localStorage.getItem('user')) || { fullName: 'مستخدم', username: 'user' });

    let existingPur = null;
    if (currentViewedInvoiceNo) {
        try {
            const oldStr = localStorage.getItem('erp_pur_' + currentViewedInvoiceNo);
            if (oldStr) existingPur = JSON.parse(oldStr);
        } catch(e) {}
    } else {
        const purSig = `${custId}|${grandAmount}|${rows.map(r => `${r.itemId}:${r.quantity}:${r.price}`).join(',')}|${document.getElementById('hdr-date')?.value || ''}`;
        if (window._lastSubmittedPurchaseSig === purSig && (Date.now() - (window._lastSubmittedPurchaseTime || 0)) < 3500 && window._lastSubmittedPurchaseInvoiceNo) {
            showToast(`✅ تم حفظ هذه الفاتورة للتو برقم (${window._lastSubmittedPurchaseInvoiceNo})`, 'info', 2500);
            window.isSubmitting = false;
            return;
        }
        window._pendingPurchaseSig = purSig;
    }

    const rawMainWh = document.getElementById('hdr-warehouse') ? document.getElementById('hdr-warehouse').value : '';
    const mainWhObj = (typeof WAREHOUSES !== 'undefined' && Array.isArray(WAREHOUSES)) ? WAREHOUSES.find(w => String(w.id) === String(rawMainWh) || w.name === rawMainWh) : null;
    const resolvedMainWhName = mainWhObj ? mainWhObj.name : (rawMainWh || 'المستودع الرئيسي');
    const suppDisplayName = (supplierSearchEl && supplierSearchEl.value ? supplierSearchEl.value.trim() : '') || 'مورد عام';
    const invNotesStr = (document.getElementById('inv-notes') ? document.getElementById('inv-notes').value : '') || (document.getElementById('hdr-description') ? document.getElementById('hdr-description').value : '');

    const enrichedItems = rows.map(r => {
        const itObj = (typeof ITEMS !== 'undefined' && Array.isArray(ITEMS)) ? ITEMS.find(i => String(i.id) === String(r.itemId)) : null;
        const rName = r.itemName || r.name || (itObj ? itObj.name : String(r.itemId || ''));
        const rUnit = r.selectedUnit || r.unit || (itObj ? (itObj.unit || itObj.baseUnit || 'قطعة') : 'قطعة');
        const rQty = parseFloat(r.quantity ?? r.qty ?? 0) || 0;
        const rPrice = parseFloat(r.price ?? 0) || 0;
        const rGross = rQty * rPrice;
        const rWhRaw = r.warehouseId || r.warehouse || rawMainWh;
        const rWhObj = (typeof WAREHOUSES !== 'undefined' && Array.isArray(WAREHOUSES)) ? WAREHOUSES.find(w => String(w.id) === String(rWhRaw) || w.name === rWhRaw) : null;
        const rWhName = rWhObj ? rWhObj.name : (rWhRaw || resolvedMainWhName);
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
            warehouse: rWhName,
            note: r.note || r.notes || invNotesStr || '',
            notes: r.note || r.notes || invNotesStr || ''
        };
    });

    const data = {
        id: committedNo,
        createdBy: existingPur?.createdBy || curUser.id || curUser.username || 'unknown',
        createdByName: existingPur?.createdByName || curUser.fullName || curUser.username || 'مستخدم',
        createdByUsername: existingPur?.createdByUsername || curUser.username || 'user',
        updatedBy: currentViewedInvoiceNo ? (curUser.id || curUser.username) : null,
        updatedByName: currentViewedInvoiceNo ? (curUser.fullName || curUser.username) : null,
        updatedAt: currentViewedInvoiceNo ? new Date().toISOString() : null,
        invoiceNo: committedNo,
        idempotencyKey: window._pendingPurchaseSig ? ('LAP-P-' + btoa(unescape(encodeURIComponent(window._pendingPurchaseSig))).substring(0, 32)) : ('LAP-P-' + committedNo),
        timestamp: new Date().toISOString(),
        date: document.getElementById('hdr-date')?.value || new Date().toISOString().split('T')[0],
        time: new Date().toLocaleTimeString('en-GB', {hour: '2-digit', minute:'2-digit'}),
        customer: custId,
        supplierId: custId,
        supplier: custId,
        supplierName: suppDisplayName,
        vendorName: suppDisplayName,
        customerName: suppDisplayName,
        saleType: currentSaleType,
        currency: cur,
        exchangeRate: document.getElementById('hdr-exchange-rate')?.value || '1',
        rate: parseFloat(document.getElementById('hdr-exchange-rate')?.value) || 1,
        systemExchangeRate: (typeof window.getExchangeRateForCurrency === 'function' ? window.getExchangeRateForCurrency('USD') : 1) || 1,
        paymentMethod: paymentMethod,
        paymentAccountId: document.getElementById('hdr-payment-account') ? document.getElementById('hdr-payment-account').value : '',
        cashAmount: cashAmt,
        cashRef: document.getElementById('pay-cash-ref') ? document.getElementById('pay-cash-ref').value.trim() : '',
        cashNote: document.getElementById('pay-cash-note') ? document.getElementById('pay-cash-note').value.trim() : '',
        creditAmount: creditAmt,
        bankTransfers: bankTransfers,
        cheques: cheques,
        dueDate: creditAmt > 0 ? (document.getElementById('pay-credit-due-date')?.value || '') : '',
        warehouseId: rawMainWh,
        warehouse: resolvedMainWhName,
        warehouseName: resolvedMainWhName,
        costCenter: document.getElementById('hdr-cost-center')?.value || '',
        description: document.getElementById('hdr-description') ? document.getElementById('hdr-description').value : invNotesStr,
        items: enrichedItems,
        notes: invNotesStr,
        status: 'confirmed',
        receiptStatus: (!rawMainWh || rawMainWh === 'PENDING_RECEIPT' || /(حجز|قيد الاستلام|بالطريق|تحت الاستلام)/.test(String(resolvedMainWhName || ''))) ? 'pending_receipt' : 'received',
        total: grandAmount,
        netTotal: grandAmount,
        subtotal: grandAmount,
        grandTotal: grandAmount,
        totalAmount: grandAmount,
        localTotal: localGrandAmount,
        fcTotal: fcGrandAmount,
        laborCost: parseNum(document.getElementById('t-labor')?.value || 0),
        laborCostFc: parseNum(document.getElementById('t-labor-fc')?.value || 0),
        transportCost: parseNum(document.getElementById('t-transport')?.value || 0),
        transportCostFc: parseNum(document.getElementById('t-transport-fc')?.value || 0),
        additionsCost: parseNum(document.getElementById('t-additions-loc')?.value || 0),
        additionsCostFc: parseNum(document.getElementById('t-additions-fc')?.value || 0),
        taxCost: parseNum(document.getElementById('t-tax-loc')?.value || 0),
        taxCostFc: parseNum(document.getElementById('t-tax-fc')?.value || 0),
        discountCost: parseNum(document.getElementById('t-discount-loc')?.value || 0),
        discountCostFc: parseNum(document.getElementById('t-discount-fc')?.value || 0),
        landedCostMode: document.getElementById('hdr-landed-cost-mode')?.value || 'value'
    };

    const postingMode = window.getPostingMode ? window.getPostingMode() : (localStorage.getItem('erp_posting_mode') || 'manual');
    // Mandatory immediate inventory & accounting effects on Save for all real purchase invoices;
    // isPosted stays false in manual/review mode so the invoice still appears in Posting Hub for remote audit review.
    const shouldApplyEffects = (currentSaleType !== 'proforma');
    const isAutoPosted = (postingMode === 'auto' && currentSaleType !== 'proforma');

    data.isPosted = isAutoPosted;
    data.effectsApplied = shouldApplyEffects;
    data.status = isAutoPosted ? 'posted' : (currentSaleType === 'proforma' ? 'proforma' : 'pending');

    // If edit mode is active AND the old invoice had applied effects, revert effects first
    if (currentViewedInvoiceNo) {
        const oldStr = localStorage.getItem('erp_pur_' + currentViewedInvoiceNo);
        let oldInv = null;
        if (oldStr) try { oldInv = JSON.parse(oldStr); } catch(e) {}
        if (!oldInv) {
            const allP = JSON.parse(localStorage.getItem('erp_purchase_invoices_v1') || '[]');
            oldInv = allP.find(x => x && String(x.invoiceNo || x.id) === String(currentViewedInvoiceNo)) || null;
        }
        if (oldInv && !oldInv.deleted && oldInv.effectsApplied !== false && oldInv.status !== 'draft' && oldInv.status !== 'preliminary' && oldInv.status !== 'proforma') {
            revertOldInvoiceEffects(currentViewedInvoiceNo);
        }
    }

    const _safePurSet = (k, v) => {
        try { localStorage.setItem(k, v); return true; } catch (_qErr) {
            try {
                ['erp_auto_backups', 'erp_audit_logs', 'erp_item_price_history_v1', 'erp_deleted_log_v1', 'erp_ai_chat_history'].forEach(pk => localStorage.removeItem(pk));
                Object.keys(localStorage).filter(lk => /^erp_(pur|inv|draft)_/.test(lk) && lk !== k).slice(0, 80).forEach(lk => localStorage.removeItem(lk));
                localStorage.setItem(k, v);
                return true;
            } catch (_qErr2) { console.warn('Storage quota full for key:', k); return false; }
        }
    };

    // ── Apply Accounting Effects (only in auto mode or re-posting) ──
    let usedAccountName = '';
    if (shouldApplyEffects) {
        // Update Bank/Safe balance based on new payment fields
        let banks = JSON.parse(localStorage.getItem('erp_banks_v1')) || [];
        let safes = JSON.parse(localStorage.getItem('erp_safes_v1')) || [];

        if (paymentMethod === 'hybrid' || paymentMethod === 'multipay') {
            // Subtract cash portion (always in local base currency)
            const localCashAmt = isBase ? cashAmt : cashAmt * rate;
            if (cashAmt > 0) {
                const paymentAccountId = document.getElementById('hdr-payment-account') ? document.getElementById('hdr-payment-account').value : '';
                let bIdx = banks.findIndex(b => b.id === paymentAccountId);
                let sIdx = safes.findIndex(s => s.id === paymentAccountId);
                
                if (bIdx > -1) {
                    banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) - localCashAmt;
                    data.paymentAccountId = paymentAccountId;
                    usedAccountName = banks[bIdx].name;
                    _safePurSet('erp_banks_v1', JSON.stringify(banks));
                } else if (sIdx > -1) {
                    safes[sIdx].currentBalance = (parseFloat(safes[sIdx].currentBalance) || 0) - localCashAmt;
                    data.paymentAccountId = paymentAccountId;
                    usedAccountName = safes[sIdx].name;
                    _safePurSet('erp_safes_v1', JSON.stringify(safes));
                }
            }
            // Subtract bank transfers (always in local base currency)
            if (bankTransfers && bankTransfers.length > 0) {
                bankTransfers.forEach(bt => {
                    const bIdx = banks.findIndex(b => b.id === bt.bankAccountId);
                    if (bIdx > -1) {
                        const localBtAmt = isBase ? bt.amount : bt.amount * rate;
                        banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) - localBtAmt;
                    }
                });
            }
            // Cheques enter Stage 1 (in_portfolio intermediate account) — bank balance only deducted when cleared in Stage 3
            if (bankTransfers && bankTransfers.length > 0) {
                _safePurSet('erp_banks_v1', JSON.stringify(banks));
            }
        } else if (paymentMethod === 'check' || paymentMethod === 'cheque') {
            // Cheques enter portfolio — bank balance is only deducted upon clearance
        } else if (paymentMethod === 'bank' && bankTransfers && bankTransfers.length > 0) {
            bankTransfers.forEach(bt => {
                const bIdx = banks.findIndex(b => String(b.id) === String(bt.bankAccountId));
                if (bIdx > -1) {
                    const localBtAmt = isBase ? bt.amount : bt.amount * rate;
                    banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) - localBtAmt;
                }
            });
            _safePurSet('erp_banks_v1', JSON.stringify(banks));
        } else if (paymentMethod !== 'credit') {
            const paymentAccountId = document.getElementById('hdr-payment-account') ? document.getElementById('hdr-payment-account').value : '';
            let bIdx = banks.findIndex(b => String(b.id) === String(paymentAccountId));
            let sIdx = safes.findIndex(s => String(s.id) === String(paymentAccountId));
            
            const actualPaidLocal = cashAmt > 0 ? (isBase ? cashAmt : cashAmt * rate) : localGrandAmount;

            if (bIdx > -1) {
                banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) - actualPaidLocal;
                _safePurSet('erp_banks_v1', JSON.stringify(banks));
                data.paymentAccountId = paymentAccountId;
                usedAccountName = banks[bIdx].name;
            } else if (sIdx > -1 && paymentMethod !== 'bank') {
                safes[sIdx].currentBalance = (parseFloat(safes[sIdx].currentBalance) || 0) - actualPaidLocal;
                _safePurSet('erp_safes_v1', JSON.stringify(safes));
                data.paymentAccountId = paymentAccountId;
                usedAccountName = safes[sIdx].name;
            }
        }

        // Update Supplier Balance (Debt / Surplus)
        let creditBalanceToAdd = 0;
        if (paymentMethod === 'hybrid' || paymentMethod === 'multipay') {
            creditBalanceToAdd = creditAmt;
        } else if (paymentMethod === 'credit') {
            creditBalanceToAdd = grandAmount;
        }
        const overpaidAmt = Math.max(0, totalPaymentsPaid - grandAmount);
        if ((creditBalanceToAdd > 0 || overpaidAmt > 0) && custId && custId !== 'walk-in') {
            const deltaSup = creditBalanceToAdd > 0 ? (isBase ? creditBalanceToAdd : creditBalanceToAdd * rate) : -(isBase ? overpaidAmt : overpaidAmt * rate);
            let suppliers = (JSON.parse(localStorage.getItem('erp_suppliers_v1')) || []).filter(x => !x.deleted);
            const sIdx = suppliers.findIndex(s => String(s.id) === String(custId));
            if (sIdx > -1) {
                if (suppliers[sIdx].openingBalance === undefined && suppliers[sIdx].opening_balance === undefined) {
                    suppliers[sIdx].openingBalance = parseFloat(suppliers[sIdx].balance || 0) || 0;
                }
                suppliers[sIdx].currentBalance = (parseFloat(suppliers[sIdx].currentBalance) || 0) + deltaSup;
                _safePurSet('erp_suppliers_v1', JSON.stringify(suppliers));
            } else {
                let customers = (JSON.parse(localStorage.getItem('erp_customers_v1')) || []);
                const cIdx = customers.findIndex(c => c && String(c.id) === String(custId));
                if (cIdx > -1) {
                    if (customers[cIdx].openingBalance === undefined && customers[cIdx].opening_balance === undefined) {
                        customers[cIdx].openingBalance = parseFloat(customers[cIdx].balance || 0) || 0;
                    }
                    const curC = parseFloat(customers[cIdx].currentBalance ?? customers[cIdx].balance ?? customers[cIdx].openingBalance ?? 0) || 0;
                    customers[cIdx].currentBalance = curC - deltaSup;
                    _safePurSet('erp_customers_v1', JSON.stringify(customers));
                }
            }
        }

        // --- SYNC OFFICIAL SEQUENTIAL VOUCHER TO FINANCIAL MOVEMENTS (single-cash-payment.php) ---
        let paymentsLog = JSON.parse(localStorage.getItem('erp_single_payments_v1')) || [];
        const dateStr = document.getElementById('hdr-date') ? document.getElementById('hdr-date').value : new Date().toISOString().split('T')[0];
        const hasAnyPaidNow = (cashAmt > 0) || (bankTransfers && bankTransfers.some(b => (parseFloat(b.amount) || 0) > 0)) || (cheques && cheques.some(c => (parseFloat(c.amount) || 0) > 0));
        if (hasAnyPaidNow && paymentMethod !== 'credit') {
            const finVNo = (existingPur && existingPur.linkedFinancialVoucherNo) ? String(existingPur.linkedFinancialVoucherNo).trim() : ((typeof window.computeNextPurchaseFinVoucherNo === 'function') ? window.computeNextPurchaseFinVoucherNo() : 'E-1');
            const isBaseSdg = (cur === 'SDG');
            const effRt = parseFloat(rate) || 1;
            const totalPaidRaw = (parseFloat(cashAmt) || 0) + (bankTransfers || []).reduce((s, b) => s + (parseFloat(b.amount) || 0), 0) + (cheques || []).reduce((s, c) => s + (parseFloat(c.amount) || 0), 0);
            const amtLocal = isBaseSdg ? totalPaidRaw : (totalPaidRaw * effRt);
            const amtForeign = isBaseSdg ? (effRt > 0 ? totalPaidRaw / effRt : 0) : totalPaidRaw;
            const allBanksRef = JSON.parse(localStorage.getItem('erp_banks_v1') || '[]') || [];
            const allSafesRef = JSON.parse(localStorage.getItem('erp_safes_v1') || '[]') || [];
            const primaryFromId = (cashAmt > 0 && data.paymentAccountId) ? data.paymentAccountId : ((bankTransfers && bankTransfers[0] && bankTransfers[0].bankAccountId) ? bankTransfers[0].bankAccountId : ((cheques && cheques[0] && cheques[0].bankAccountId) ? cheques[0].bankAccountId : (data.paymentAccountId || 'safe-001')));
            const fromSafeObj = allSafesRef.find(s => String(s.id) === String(primaryFromId));
            const fromBankObj = allBanksRef.find(b => String(b.id) === String(primaryFromId));
            const fromAccName = (fromSafeObj && (fromSafeObj.safeName || fromSafeObj.name)) || (fromBankObj && (fromBankObj.bankName || fromBankObj.name)) || primaryFromId;
            const toPartyId = custId || ('sup-' + (data.supplierName || 'general'));
            const normTransfers = (bankTransfers || []).filter(bt => (parseFloat(bt.amount) || 0) > 0).map(bt => {
                const bObj = allBanksRef.find(b => String(b.id) === String(bt.bankAccountId));
                const bName = bObj ? (bObj.bankName || bObj.name) : 'البنك';
                const trRef = String(bt.reference || bt.transferNo || '').trim();
                return { bankAccountId: bt.bankAccountId, bankId: bt.bankAccountId, bankName: bName, note: bName, transferNo: trRef, reference: trRef, amount: parseFloat(bt.amount) || 0, statement: 'سداد تحويلة فاتورة مشتريات #' + committedNo + ' (' + (data.supplierName || 'مورد') + ')' };
            });
            const normCheques = (cheques || []).filter(ch => (parseFloat(ch.amount) || 0) > 0).map(ch => {
                const bObj = allBanksRef.find(b => String(b.id) === String(ch.bankAccountId));
                const bName = bObj ? (bObj.bankName || bObj.name) : (ch.bankName || 'البنك');
                return { bankAccountId: ch.bankAccountId, checkBank: bName, checkBranch: bName, checkNo: ch.chequeNo || ch.checkNo || '', chequeNo: ch.chequeNo || ch.checkNo || '', dueDate: ch.dueDate || '', amount: parseFloat(ch.amount) || 0, statement: 'سداد شيك فاتورة مشتريات #' + committedNo };
            });
            const splitParts = [];
            if (cashAmt > 0) splitParts.push('نقدي (' + fromAccName + '): ' + fmtNum(cashAmt));
            normTransfers.forEach(t => splitParts.push('تحويلة (' + t.bankName + ' #' + t.transferNo + '): ' + fmtNum(t.amount)));
            normCheques.forEach(c => splitParts.push('شيك (' + c.checkBank + ' #' + c.checkNo + '): ' + fmtNum(c.amount)));
            const fullStmt = 'سداد فاتورة مشتريات #' + committedNo + ' — ' + (data.supplierName || 'مورد عام') + (splitParts.length ? ' | ' + splitParts.join(' + ') : '');
            const finRecord = {
                id: finVNo, voucherNo: finVNo, paymentNo: finVNo, date: dateStr,
                time: new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' }),
                type: 'payment', voucherType: 'payment',
                currency: cur, rate: effRt, exchangeRate: effRt,
                amount: isBaseSdg ? amtLocal : amtForeign, amountLocal: amtLocal, amountForeign: amtForeign,
                cashAmount: parseFloat(cashAmt) || 0,
                fromAccount: primaryFromId, fromAccountName: fromAccName,
                toAccount: toPartyId, toAccountName: data.supplierName || 'مورد عام', beneficiaryName: data.supplierName || 'مورد عام',
                costCenter: data.costCenter || 'الفرع الرئيسي',
                paymentMethod: (normTransfers.length > 0 && cashAmt <= 0 && normCheques.length === 0) ? 'mobile' : ((normCheques.length > 0 && cashAmt <= 0 && normTransfers.length === 0) ? 'check' : ((normTransfers.length > 0 || normCheques.length > 0) ? 'multi' : 'cash')),
                mobileTransferNo: normTransfers[0] ? normTransfers[0].transferNo : '',
                transferNo: normTransfers[0] ? normTransfers[0].transferNo : '',
                bankName: normTransfers[0] ? normTransfers[0].bankName : '',
                bankTransfers: normTransfers, cheques: normCheques,
                statement: fullStmt, toStatement: fullStmt, fromStatement: fullStmt,
                refInvoice: committedNo, autoFromPurchase: true, isPosted: !!shouldApplyEffects, status: shouldApplyEffects ? 'posted' : 'pending', updatedAtMs: Date.now()
            };
            data.linkedFinancialVoucherNo = finVNo;
            const getTK = window.getTenantKey || ((k) => k);
            const saveFinToKey = (k) => {
                try {
                    let arr = JSON.parse(localStorage.getItem(k) || '[]') || [];
                    if (!Array.isArray(arr)) arr = [];
                    arr = arr.filter(p => p && String(p.refInvoice || '') !== String(committedNo) && String(p.id || p.voucherNo || '') !== String(finVNo));
                    arr.unshift(finRecord);
                    localStorage.setItem(k, JSON.stringify(arr));
                } catch (_) {}
            };
            saveFinToKey('erp_single_payments_v1');
            const tkSP = getTK('erp_single_payments_v1');
            if (tkSP !== 'erp_single_payments_v1') saveFinToKey(tkSP);
            saveFinToKey('magaies_vouchers_cache');
            try {
                const nowD = new Date();
                const curPfx = 'E' + String(nowD.getFullYear()).slice(-2) + String(nowD.getMonth() + 1).padStart(2, '0');
                if (finVNo.startsWith(curPfx)) {
                    const sqN = parseInt(finVNo.slice(curPfx.length), 10);
                    if (!isNaN(sqN) && sqN > 0) {
                        window.DB_NEXT_FIN_VOUCHER_NO = curPfx + String(sqN + 1).padStart(4, '0');
                    }
                }
            } catch (_) {}
            fetch('single-cash-payment.php?api=flash_delta_sync', {
                method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ crdtQueue: [{ idempotencyKey: 'pur_fin_' + committedNo + '_' + finVNo, updatedAtMs: Date.now(), record: finRecord }] })
            }).catch(() => {});
            if (typeof window.refreshPurchaseFinSeqBadge === 'function') setTimeout(window.refreshPurchaseFinSeqBadge, 60);
        } else if (currentViewedInvoiceNo || (existingPur && existingPur.linkedFinancialVoucherNo)) {
            const oldFinNo = String((existingPur && existingPur.linkedFinancialVoucherNo) || '').trim();
            const getTK = window.getTenantKey || ((k) => k);
            data.linkedFinancialVoucherNo = ''; data.paidAmount = 0; data.cashAmount = 0; data.bankTransfers = []; data.cheques = [];
            Array.from(new Set(['erp_single_payments_v1', getTK('erp_single_payments_v1'), 'erp_single_receipts_v1', getTK('erp_single_receipts_v1'), 'magaies_vouchers_cache', 'magaiees_vouchers_history'])).forEach(k => {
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
                fetch('api/mirror_sync.php?action=save_voucher', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: oldFinNo, voucherNo: oldFinNo, type: 'payment', refInvoice: committedNo, isEdit: true, deleted: 1, isDeleted: true }) }).catch(() => {});
            }
        }

        // --- ADD CHEQUES TO ERP_CHECKS_V1 ---
        if (cheques && cheques.length > 0) {
            let checksLog = JSON.parse(localStorage.getItem('erp_checks_v1')) || [];
            let allBanksCache = JSON.parse(localStorage.getItem('erp_banks_v1')) || [];
            cheques.forEach((ch, idx) => {
                const bObj = allBanksCache.find(b => String(b.id) === String(ch.bankAccountId));
                const actualBankName = bObj ? bObj.name : 'بنك غير محدد';
                checksLog.unshift({
                    id: 'chk-' + Date.now() + '-' + idx,
                    checkNumber: ch.chequeNo,
                    type: 'payable',
                    bankName: actualBankName,
                    bankAccountId: ch.bankAccountId,
                    dueDate: ch.dueDate,
                    amount: ch.amount,
                    currency: cur,
                    exchangeRate: rate,
                    beneficiary: data.supplierName || 'مورد عام',
                    beneficiaryId: custId,
                    status: 'in_portfolio',
                    refInvoice: committedNo,
                    notes: 'شيك آلي من شاشة المشتريات فاتورة #' + committedNo
                });
            });
            _safePurSet('erp_checks_v1', JSON.stringify(checksLog));
        }
    }

    data.updatedAtMs = Date.now();
    data.isEdit = !!currentViewedInvoiceNo;
    _safePurSet('erp_pur_' + committedNo, JSON.stringify(data));

    // Append or Update BOTH unprefixed & tenant-prefixed purchase arrays so GL, Balances & Hub stay 100% synced
    const _getPurTK = window.getTenantKey || ((k) => k);
    const _purKeysToWrite = Array.from(new Set([
        'erp_purchase_invoices_v1', _getPurTK('erp_purchase_invoices_v1'),
        'erp_purchases_v1', _getPurTK('erp_purchases_v1'),
        'magaies_local_purchase_invoices_v1', _getPurTK('magaies_local_purchase_invoices_v1')
    ]));
    _purKeysToWrite.forEach(storageKey => {
        try {
            let listArr = JSON.parse(localStorage.getItem(storageKey)) || [];
            if (!Array.isArray(listArr)) listArr = [];
            const targetNo = currentViewedInvoiceNo || committedNo;
            const idx = listArr.findIndex(inv => inv && (String(inv.invoiceNo) === String(targetNo) || String(inv.id) === String(targetNo)));
            if (idx !== -1) listArr[idx] = data;
            else listArr.push(data);
            _safePurSet(storageKey, JSON.stringify(listArr));
        } catch (e) {}
    });
    try {
        if (typeof window.logSystemAction === 'function') {
            const actionLabel = currentViewedInvoiceNo ? 'تعديل فاتورة مشتريات' : 'حفظ فاتورة مشتريات';
            window.logSystemAction(actionLabel, 'المشتريات', 
                `${actionLabel} رقم #${committedNo} بقيمة ${grandAmount} ${cur} للمورد (${data.supplierName || 'عام'}) بواسطة ${curUser.fullName}`, 
                { docId: committedNo, docType: 'purchase', amount: grandAmount });
        }
    } catch (_eLog) {}
    try { if (window.renderDocumentUserBadge) window.renderDocumentUserBadge('purchase-user-audit-container', data, false); } catch (_eBg) {}
    try { if (window.AccountingEngine && typeof window.AccountingEngine.postPurchaseInvoice === 'function') window.AccountingEngine.postPurchaseInvoice(data); } catch (_eAe) { console.warn('AccountingEngine warn:', _eAe); }
    try { if (typeof window.rebuildGLFromAllTables === 'function') window.rebuildGLFromAllTables(false); } catch (_eGl) { console.warn('GL rebuild warn:', _eGl); }
    try { if (typeof loadHubTransactions === 'function') loadHubTransactions(); } catch (_eHb) {}

    // Add to local inventory cache and live objects (only in auto mode)
    if (shouldApplyEffects) {
        let currentInvData = JSON.parse(localStorage.getItem('erp_inventory_v1')) || [];
        const mainWh = document.getElementById('hdr-warehouse') ? document.getElementById('hdr-warehouse').value : '';
        
        // Landed Cost Calculation (Supports Value Ratio 💰 or Quantity Ratio 📦)
        const localAdditions = (data.laborCost||0) + (data.transportCost||0) + (data.additionsCost||0) + (data.taxCost||0) - (data.discountCost||0);
        const fcAdditions = (data.laborCostFc||0) + (data.transportCostFc||0) + (data.additionsCostFc||0) + (data.taxCostFc||0) - (data.discountCostFc||0);
        const landedMode = data.landedCostMode || (document.getElementById('hdr-landed-cost-mode')?.value) || 'value';
        let totalItemValueLocal = 0, totalItemValueFc = 0, totalItemQtyAll = 0, totalItemWeightBars = 0;
        data.items.forEach(r => {
            totalItemValueLocal += (parseFloat(r.price)||0) * (parseFloat(r.quantity)||0);
            totalItemValueFc += (parseFloat(r.fcPrice)||0) * (parseFloat(r.quantity)||0);
            totalItemQtyAll += (parseFloat(r.quantity)||0);
            totalItemWeightBars += (parseFloat(r.quantity)||0) * (parseFloat(r.customFactor || 1) || 1);
        });
        const cfg = JSON.parse(localStorage.getItem('erp_settings_v1') || '{}');
        const valuationMethod = cfg.inventoryValuation || 'moving_average';

        for (const row of data.items) {
            const item = ITEMS.find(i => String(i.id) === String(row.itemId));
            if (!item) continue;
            
            let selectedUnitFactor = parseFloat(row.customFactor !== undefined ? row.customFactor : 1) || 1;
            let convF = parseFloat(item.conversionFactor) || 1;
            let baseQty = (row.customBaseQty !== undefined && !isNaN(parseFloat(row.customBaseQty))) ? parseFloat(row.customBaseQty) : ((parseFloat(row.quantity) || 0) * selectedUnitFactor * convF);
            const whId = row.warehouseId || mainWh;
            const whName = WAREHOUSES.find(w => w.id === whId)?.name || 'المخزن الرئيسي';
            const isReserveOrPendingWh = (!whId || whId === 'PENDING_RECEIPT' || /(حجز|قيد الاستلام|بالطريق|تحت الاستلام)/.test(String(whName || '')));
            if (!item.stock || typeof item.stock !== 'object' || Array.isArray(item.stock)) item.stock = {};
            let oldQty = Object.entries(item.stock).filter(([k]) => k !== 'PENDING_RECEIPT').reduce((a, [, b]) => a + (parseFloat(b) || 0), 0);
            if (!isReserveOrPendingWh) {
                let itemInv = currentInvData.find(iv => String(iv.itemId) === String(row.itemId) && (String(iv.warehouseId || iv.warehouse) === String(whId) || iv.warehouse === whName));
                if (itemInv) {
                    itemInv.warehouseId = whId;
                    itemInv.qty = (parseFloat(itemInv.qty) || parseFloat(itemInv.quantity) || 0) + baseQty;
                } else {
                    currentInvData.push({ itemId: row.itemId, warehouse: whId, warehouseId: whId, qty: baseQty, minQty: 10 });
                }
                item.stock[whId] = (parseFloat(item.stock[whId]) || 0) + baseQty;
            } else {
                item.stock['PENDING_RECEIPT'] = (parseFloat(item.stock['PENDING_RECEIPT']) || 0) + baseQty;
            }
            
            // Costing Updates
            let itemTotalLocal = (parseFloat(row.price)||0) * (parseFloat(row.quantity)||0);
            let itemTotalFc = (parseFloat(row.fcPrice)||0) * (parseFloat(row.quantity)||0);
            let rowQtyVal = parseFloat(row.quantity) || 0;
            
            let rowWeightBars = rowQtyVal * (parseFloat(selectedUnitFactor) || 1);
            let ratioLocal = landedMode === 'weight'
                ? (totalItemWeightBars > 0 ? (rowWeightBars / totalItemWeightBars) : 0)
                : (landedMode === 'qty'
                    ? (totalItemQtyAll > 0 ? (rowQtyVal / totalItemQtyAll) : 0)
                    : (totalItemValueLocal > 0 ? (itemTotalLocal / totalItemValueLocal) : 0));
            let ratioFc = landedMode === 'weight'
                ? (totalItemWeightBars > 0 ? (rowWeightBars / totalItemWeightBars) : 0)
                : (landedMode === 'qty'
                    ? (totalItemQtyAll > 0 ? (rowQtyVal / totalItemQtyAll) : 0)
                    : (totalItemValueFc > 0 ? (itemTotalFc / totalItemValueFc) : 0));
            
            let newCostBaseLocal = baseQty > 0 ? ((itemTotalLocal + (localAdditions * ratioLocal)) / baseQty) : 0;
            let newCostBaseFc = baseQty > 0 ? ((itemTotalFc + (fcAdditions * ratioFc)) / baseQty) : 0;
            
            row.costingRevertData = {
                oldAvgLocal: parseFloat(item.averageCost) || 0, oldAvgFc: parseFloat(item.averageCostFc) || 0,
                oldLastLocal: parseFloat(item.lastPurchaseCost) || 0, oldLastFc: parseFloat(item.lastPurchaseCostFc) || 0
            };
            
            let currentTotalQty = oldQty + baseQty;
            let oldAvgLocal = parseFloat(item.averageCost) || parseFloat(item.lastPurchaseCost) || 0;
            let oldAvgFc = parseFloat(item.averageCostFc) || parseFloat(item.lastPurchaseCostFc) || 0;
            
            let movingAvgLocal = currentTotalQty > 0 ? ((oldQty * oldAvgLocal) + (baseQty * newCostBaseLocal)) / currentTotalQty : newCostBaseLocal;
            let movingAvgFc = currentTotalQty > 0 ? ((oldQty * oldAvgFc) + (baseQty * newCostBaseFc)) / currentTotalQty : newCostBaseFc;
            
            if (valuationMethod === 'moving_average') {
                item.averageCost = movingAvgLocal; item.averageCostFc = movingAvgFc;
            } else {
                item.averageCost = newCostBaseLocal; item.averageCostFc = newCostBaseFc;
            }
            item.lastPurchaseCost = newCostBaseLocal; item.lastPurchaseCostFc = newCostBaseFc;
            item.costPrice = item.averageCost || newCostBaseLocal;
            item.cost = item.costPrice;
            item.purchasePrice = item.lastPurchaseCost || item.costPrice;
            const updatedTotalStock = item.stock && typeof item.stock === 'object'
                ? Object.entries(item.stock).filter(([k]) => k !== 'PENDING_RECEIPT').reduce((a, [, b]) => (parseFloat(a) || 0) + (parseFloat(b) || 0), 0)
                : (parseFloat(item.stock) || 0) + baseQty;
            item.currentStock = updatedTotalStock;
            item.quantity = updatedTotalStock;
            if (Array.isArray(item.units) && item.units[0]) {
                item.units[0].stock = updatedTotalStock;
                item.units[0].purchasePrice = item.purchasePrice;
            }
        }
        _safePurSet('erp_items_v1', JSON.stringify(ITEMS));
        _safePurSet('erp_inventory_v1', JSON.stringify(currentInvData));
        _safePurSet('erp_pur_' + committedNo, JSON.stringify(data));
        try {
            let priceHist = JSON.parse(localStorage.getItem('erp_item_price_history_v1') || '[]');
            if (!Array.isArray(priceHist)) priceHist = [];
            data.items.forEach(r => {
                const itm = ITEMS.find(i => String(i.id) === String(r.itemId));
                if (itm) {
                    priceHist.unshift({
                        itemId: itm.id,
                        itemName: itm.name,
                        costPrice: itm.costPrice,
                        lastPurchaseCost: itm.lastPurchaseCost,
                        sellingPrice: itm.sellingPrice || itm.price || 0,
                        source: 'فاتورة مشتريات #' + committedNo,
                        date: new Date().toISOString()
                    });
                }
            });
            if (priceHist.length > 500) priceHist = priceHist.slice(0, 500);
            localStorage.setItem('erp_item_price_history_v1', JSON.stringify(priceHist));
        } catch (_ePh) {}
        if (typeof window.rebuildGLFromAllTables === 'function') {
            try { window.rebuildGLFromAllTables(false); } catch (e) {}
        }
    }

    window._cachedPurchaseInvoicesRaw = null;
    window._cachedPurchaseList = null;

    if (window.ElsajanaAccountingBrain && typeof window.ElsajanaAccountingBrain.atomicCrossSystemSync === 'function') {
        try { window.ElsajanaAccountingBrain.atomicCrossSystemSync(data); } catch (_eAtom) {}
    }

    // Trigger immediate cloud push so changes are immediately persisted to MySQL
    try {
        if (typeof window.pushToCloud === 'function') {
            const _pCloud = window.pushToCloud(true);
            if (_pCloud && typeof _pCloud.catch === 'function') _pCloud.catch(e => console.warn("Immediate cloud sync failed:", e));
        }
    } catch (_eCloud) { console.warn("Immediate cloud sync warn:", _eCloud); }

    // 🪞 REAL-TIME MIRROR SYNC + UNIVERSAL OFFLINE QUEUE: Commit purchase invoice to MariaDB or Offline Queue
    try {
        const queueType = (typeof currentPurchaseType !== 'undefined' && currentPurchaseType === 'split' || data.isSplit || data.purchaseType === 'split') ? 'purchase_split' : 'purchase';
        const enqueuePurchaseOfflineFallback = (invObj, qType) => {
            if (window.MagaiesOffline && typeof window.MagaiesOffline.enqueue === 'function') {
                window.MagaiesOffline.enqueue(qType, invObj, invObj.invoiceNo);
            }
            try {
                let pq = JSON.parse(localStorage.getItem('erp_purchase_offline_queue_v1') || '[]');
                if (!Array.isArray(pq)) pq = [];
                pq = pq.filter(x => x && x.invoiceNo !== invObj.invoiceNo);
                pq.push({ type: qType, invoiceNo: invObj.invoiceNo, payload: invObj, queuedAt: Date.now() });
                localStorage.setItem('erp_purchase_offline_queue_v1', JSON.stringify(pq.slice(-100)));
            } catch (_eq) {}
        };
        if (!navigator.onLine) {
            enqueuePurchaseOfflineFallback(data, queueType);
        } else {
            const ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
            const tId = ctrl ? setTimeout(() => ctrl.abort(), 8000) : null;
            const _tokP = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || '';
            const _hdrP = { 'Content-Type': 'application/json' };
            if (_tokP) { _hdrP['Authorization'] = 'Bearer ' + _tokP; _hdrP['X-Auth-Token'] = _tokP; }
            fetch('api/mirror_sync.php?action=' + (queueType === 'purchase_split' ? 'save_purchase_split' : 'save_purchase_invoice'), {
                method: 'POST',
                headers: _hdrP,
                body: JSON.stringify(data),
                signal: ctrl ? ctrl.signal : undefined
            }).then(r => {
                if (tId) clearTimeout(tId);
                return r.json();
            }).then(res => {
                if (res && res.success && res.nextPurchaseNo) {
                    window._mirrorNextPurchaseNo = res.nextPurchaseNo;
                } else if (res && (res.governance_blocked || res.kind === 'fiscal_period_closed')) {
                    showGovernanceBlockedModal(data.invoiceNo, res.error, res.linked_docs || [], 'edit');
                } else if (!res || !res.success) {
                    enqueuePurchaseOfflineFallback(data, queueType);
                }
            }).catch(e => {
                if (tId) clearTimeout(tId);
                console.warn("Mirror sync purchase failed, enqueuing offline:", e);
                enqueuePurchaseOfflineFallback(data, queueType);
            });
        }
    } catch(eMirror) {}

    // 📡 INSTANT CROSS-TAB & MOBILE BROADCAST SYNC (0ms latency across Reports, Logistics, Supplier Statement, GL)
    try {
        const syncPayload = {
            type: 'purchase_invoice_saved',
            module: 'purchase',
            invoiceNo: committedNo,
            supplierId: custId,
            grandTotal: grandAmount,
            currency: cur,
            timestamp: Date.now()
        };
        if (typeof BroadcastChannel !== 'undefined') {
            const bc1 = new BroadcastChannel('magaiees_sync_channel');
            bc1.postMessage(syncPayload);
            bc1.close();
            const bc2 = new BroadcastChannel('erp_live_sync');
            bc2.postMessage(syncPayload);
            bc2.close();
        }
        window.dispatchEvent(new CustomEvent('erp_data_updated', { detail: syncPayload }));
    } catch (_eBc) {}

    // Show professional success modal
    let finalWarnings = [];

    if (usedAccountName) {
        const actualDeducted = totalPaymentsPaid > 0 ? totalPaymentsPaid : grandAmount;
        showToast(`تم خصم ${fmtNum(actualDeducted)} ${cur} من رصيد: ${usedAccountName}`, 'success', 5000);
    }
    const overpaidAmt = Math.max(0, totalPaymentsPaid - grandAmount);
    if (overpaidAmt > 0 && custId && custId !== 'walk-in') {
        showToast(`🌟 تم ترحيل فائض السداد بقيمة ${fmtNum(overpaidAmt)} ${cur} كرصيد للمنشأة في حساب المورد`, 'success', 5000);
    }

    if (!shouldApplyEffects) {
        showToast('📋 تم تأكيد الفاتورة — تحتاج ترحيل لتؤثر في الأرصدة والمخزون', 'warning', 5000);
    }

    // Save submitted data for WhatsApp integration
    window._lastSubmittedPurchaseInvoice = data;
    window._lastSubmittedPurchaseInvoiceNo = committedNo;
    window._lastSubmittedPurchaseSig = window._pendingPurchaseSig || '';
    window._lastSubmittedPurchaseTime = Date.now();
    window.currentViewedInvoiceNo = committedNo;
    currentViewedInvoiceNo = committedNo;

    // ═══ Trigger Auto-Send & Post-Commit UI Safely (never rollback an already-saved invoice on UI glitches) ═══
    try {
        if (typeof window.triggerPurchaseAutoSendOnSave === 'function') {
            window.triggerPurchaseAutoSendOnSave(committedNo, data);
        }
    } catch (_eAs) { console.warn('Auto-send warn:', _eAs); }
    try { loadInvoiceFromStorage(committedNo); } catch (_eLd) { console.warn('Reload saved inv warn:', _eLd); }
    try { if (typeof updatePostingStatusBar === 'function') updatePostingStatusBar(committedNo); } catch (_ePs) {}
    try { if (typeof updateActionButtonsVisibility === 'function') updateActionButtonsVisibility(); } catch (_eAv) {}
    try { showSuccessModal(committedNo, grandTotal, cur, finalWarnings); } catch (_eSm) { showToast('✅ تم حفظ الفاتورة #' + committedNo + ' بنجاح', 'success', 4000); }
    clearTimeout(_submitGuardTimer);
    window.isSubmitting = false;

    } catch (err) {
        console.error("Critical error in submitInvoice — rolling back atomic state:", err);
        clearTimeout(_submitGuardTimer);
        window.isSubmitting = false;
        window._lastSubmittedPurchaseSig = '';
        window._lastSubmittedPurchaseTime = 0;
        // 🔄 ATOMIC ROLLBACK: Restore all localStorage tables to exact pre-transaction state
        try {
            Object.keys(_atomicSnapshot).forEach(k => {
                if (_atomicSnapshot[k] === null || _atomicSnapshot[k] === undefined) {
                    localStorage.removeItem(k);
                } else {
                    localStorage.setItem(k, _atomicSnapshot[k]);
                }
            });
        } catch (_eRb) {}
        showToast("❌ حدث خطأ أثناء حفظ الفاتورة وتم التراجع التلقائي (Rollback) لحماية الأرصدة: " + (err.message || err), "error", 6000);
    }
}


// ════════════════════════════════════════
//  POST / UNPOST INVOICE (Manual Posting)
// ════════════════════════════════════════
function postInvoice(invoiceNo) {
    if (!invoiceNo) { showToast('❌ لا يوجد رقم فاتورة', 'error'); return; }

    let invStr = localStorage.getItem('erp_pur_' + invoiceNo);
    let inv = null;
    if (invStr) try { inv = JSON.parse(invStr); } catch(e) {}
    if (!inv) {
        let allP = JSON.parse(localStorage.getItem('erp_purchase_invoices_v1')) || [];
        inv = allP.find(i => String(i.invoiceNo) === String(invoiceNo));
    }
    if (!inv) { showToast('❌ لم يتم العثور على الفاتورة', 'error'); return; }
    if (inv.status === 'posted' || inv.isPosted === true) { showToast('ℹ️ الفاتورة مرحلة بالفعل', 'warning'); return; }

    // If inventory & accounting effects were already applied immediately on Save, approve/post for Audit Review without double-counting
    if (inv.effectsApplied === true) {
        inv.status = 'posted';
        inv.isPosted = true;
        inv.postedAt = new Date().toISOString();
        inv.postedBy = (JSON.parse(localStorage.getItem('user')) || {}).id || 'unknown';
        localStorage.setItem('erp_pur_' + invoiceNo, JSON.stringify(inv));
        ['erp_purchase_invoices_v1', 'erp_purchases_v1', 'magaies_local_purchase_invoices_v1'].forEach(storageKey => {
            try {
                let listArr = JSON.parse(localStorage.getItem(storageKey)) || [];
                if (!Array.isArray(listArr)) listArr = [];
                const idx = listArr.findIndex(i => i && (String(i.invoiceNo) === String(invoiceNo) || String(i.id) === String(invoiceNo)));
                if (idx !== -1) listArr[idx] = inv; else listArr.push(inv);
                localStorage.setItem(storageKey, JSON.stringify(listArr));
            } catch (e) {}
        });
        if (window.applyImmutabilityUI) window.applyImmutabilityUI('posted');
        if (typeof updatePostingStatusBar === 'function') updatePostingStatusBar('posted');
        showToast('✅ تم اعتماد ترحيل المراجعة للفاتورة بنجاح', 'success');
        return;
    }

    const grandAmount = parseFloat(inv.grandTotal) || 0;
    const paymentMethod = inv.paymentMethod || 'credit';
    const custId = inv.customer;
    
    const cur = inv.currency || 'SDG';
    const rate = parseFloat(inv.exchangeRate) || 1;
    const isBase = (cur === 'SDG');

    // 1. Apply Bank/Safe effects
    let banks = JSON.parse(localStorage.getItem('erp_banks_v1')) || [];
    if (paymentMethod === 'hybrid' || paymentMethod === 'multipay') {
        if (inv.cashAmount > 0 && inv.paymentAccountId) {
            const bIdx = banks.findIndex(b => b.id === inv.paymentAccountId);
            const amtToSubtract = isBase ? parseFloat(inv.cashAmount) : parseFloat(inv.cashAmount) * rate;
            if (bIdx > -1) banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) - amtToSubtract;
        }
        if (inv.bankTransfers && inv.bankTransfers.length > 0) {
            inv.bankTransfers.forEach(bt => {
                const bIdx = banks.findIndex(b => b.id === bt.bankAccountId);
                const amtToSubtract = isBase ? parseFloat(bt.amount) : parseFloat(bt.amount) * rate;
                if (bIdx > -1) banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) - amtToSubtract;
            });
        }
        localStorage.setItem('erp_banks_v1', JSON.stringify(banks));
    } else if (paymentMethod !== 'credit' && inv.paymentAccountId) {
        const bIdx = banks.findIndex(b => b.id === inv.paymentAccountId);
        if (bIdx > -1) {
            const amtToSubtract = isBase ? grandAmount : grandAmount * rate;
            banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) - amtToSubtract;
            localStorage.setItem('erp_banks_v1', JSON.stringify(banks));
        }
    }

    // 2. Apply Supplier Balance (Debt)
    let creditBalanceToAdd = 0;
    if (paymentMethod === 'hybrid' || paymentMethod === 'multipay') {
        creditBalanceToAdd = parseFloat(inv.creditAmount) || 0;
    } else if (paymentMethod === 'credit') {
        creditBalanceToAdd = grandAmount;
    }
    
    if (creditBalanceToAdd > 0 && custId && custId !== 'walk-in') {
        const localCreditToAdd = isBase ? creditBalanceToAdd : creditBalanceToAdd * rate;
        let suppliers = (JSON.parse(localStorage.getItem('erp_suppliers_v1')) || []).filter(x => !x.deleted);
        const sIdx = suppliers.findIndex(s => String(s.id) === String(custId));
        if (sIdx > -1) {
            suppliers[sIdx].currentBalance = (parseFloat(suppliers[sIdx].currentBalance) || 0) + localCreditToAdd;
            suppliers[sIdx].balance = suppliers[sIdx].currentBalance;
            localStorage.setItem('erp_suppliers_v1', JSON.stringify(suppliers));
        } else {
            let customers = JSON.parse(localStorage.getItem('erp_customers_v1') || '[]');
            const cIdx = customers.findIndex(c => c && String(c.id) === String(custId));
            if (cIdx > -1) {
                customers[cIdx].currentBalance = (parseFloat(customers[cIdx].currentBalance ?? customers[cIdx].balance ?? customers[cIdx].openingBalance ?? 0) || 0) - localCreditToAdd;
                customers[cIdx].balance = customers[cIdx].currentBalance;
                localStorage.setItem('erp_customers_v1', JSON.stringify(customers));
            }
        }
    }

    // 3. Apply Inventory
    let currentInvData = JSON.parse(localStorage.getItem('erp_inventory_v1')) || [];
    const mainWh = inv.warehouse || 'wh-001';
    if (inv.items && Array.isArray(inv.items)) {
        const localAdditions = (parseFloat(inv.laborCost)||0) + (parseFloat(inv.transportCost)||0) + (parseFloat(inv.additionsCost)||0) + (parseFloat(inv.taxCost)||0) - (parseFloat(inv.discountCost)||0);
        const fcAdditions = (parseFloat(inv.laborCostFc)||0) + (parseFloat(inv.transportCostFc)||0) + (parseFloat(inv.additionsCostFc)||0) + (parseFloat(inv.taxCostFc)||0) - (parseFloat(inv.discountCostFc)||0);
        const landedMode = inv.landedCostMode || (document.getElementById('hdr-landed-cost-mode')?.value) || 'value';
        let totalItemValueLocal = 0, totalItemValueFc = 0, totalItemQtyAll = 0, totalItemWeightBars = 0;
        inv.items.forEach(r => {
            totalItemValueLocal += (parseFloat(r.price)||0) * (parseFloat(r.quantity)||0);
            totalItemValueFc += (parseFloat(r.fcPrice)||0) * (parseFloat(r.quantity)||0);
            totalItemQtyAll += (parseFloat(r.quantity)||0);
            totalItemWeightBars += (parseFloat(r.quantity)||0) * (parseFloat(r.customFactor || 1) || 1);
        });
        const cfg = JSON.parse(localStorage.getItem('erp_settings_v1') || '{}');
        const valuationMethod = cfg.inventoryValuation || 'moving_average';

        for (const row of inv.items) {
            const item = ITEMS.find(i => String(i.id) === String(row.itemId));
            if (!item) continue;
            let selectedUnitFactor = row.customFactor !== undefined ? row.customFactor : 1;
            let baseQty = row.customBaseQty !== undefined ? row.customBaseQty : (item ? row.quantity * selectedUnitFactor * item.conversionFactor : 0);
            const whId = row.warehouseId || mainWh;
            const whName = WAREHOUSES.find(w => w.id === whId)?.name || 'المخزن الرئيسي';
            let itemInv = currentInvData.find(iv => String(iv.itemId) === String(row.itemId) && iv.warehouse === whName);
            if (itemInv) {
                itemInv.qty = (parseFloat(itemInv.qty) || 0) + baseQty;
            } else {
                currentInvData.push({ itemId: row.itemId, warehouse: whName, qty: baseQty, minQty: 10 });
            }
            
            let oldQty = parseFloat(item.stock ? Object.values(item.stock).reduce((a,b)=>a+b,0) : 0) || 0;
            if (item.stock && item.stock[whId] !== undefined) item.stock[whId] += baseQty;
            else if (item.stock) item.stock[whId] = baseQty;
            
            // Costing Updates
            let itemTotalLocal = (parseFloat(row.price)||0) * (parseFloat(row.quantity)||0);
            let itemTotalFc = (parseFloat(row.fcPrice)||0) * (parseFloat(row.quantity)||0);
            let rowQtyVal = parseFloat(row.quantity) || 0;
            
            let rowWeightBars = rowQtyVal * (parseFloat(selectedUnitFactor) || 1);
            let ratioLocal = landedMode === 'weight'
                ? (totalItemWeightBars > 0 ? (rowWeightBars / totalItemWeightBars) : 0)
                : (landedMode === 'qty'
                    ? (totalItemQtyAll > 0 ? (rowQtyVal / totalItemQtyAll) : 0)
                    : (totalItemValueLocal > 0 ? (itemTotalLocal / totalItemValueLocal) : 0));
            let ratioFc = landedMode === 'weight'
                ? (totalItemWeightBars > 0 ? (rowWeightBars / totalItemWeightBars) : 0)
                : (landedMode === 'qty'
                    ? (totalItemQtyAll > 0 ? (rowQtyVal / totalItemQtyAll) : 0)
                    : (totalItemValueFc > 0 ? (itemTotalFc / totalItemValueFc) : 0));
            
            let newCostBaseLocal = baseQty > 0 ? ((itemTotalLocal + (localAdditions * ratioLocal)) / baseQty) : 0;
            let newCostBaseFc = baseQty > 0 ? ((itemTotalFc + (fcAdditions * ratioFc)) / baseQty) : 0;
            
            row.costingRevertData = {
                oldAvgLocal: parseFloat(item.averageCost) || 0, oldAvgFc: parseFloat(item.averageCostFc) || 0,
                oldLastLocal: parseFloat(item.lastPurchaseCost) || 0, oldLastFc: parseFloat(item.lastPurchaseCostFc) || 0
            };
            
            let currentTotalQty = oldQty + baseQty;
            let oldAvgLocal = parseFloat(item.averageCost) || parseFloat(item.lastPurchaseCost) || 0;
            let oldAvgFc = parseFloat(item.averageCostFc) || parseFloat(item.lastPurchaseCostFc) || 0;
            
            let movingAvgLocal = currentTotalQty > 0 ? ((oldQty * oldAvgLocal) + (baseQty * newCostBaseLocal)) / currentTotalQty : newCostBaseLocal;
            let movingAvgFc = currentTotalQty > 0 ? ((oldQty * oldAvgFc) + (baseQty * newCostBaseFc)) / currentTotalQty : newCostBaseFc;
            
            if (valuationMethod === 'moving_average') {
                item.averageCost = movingAvgLocal; item.averageCostFc = movingAvgFc;
            } else {
                item.averageCost = newCostBaseLocal; item.averageCostFc = newCostBaseFc;
            }
            item.lastPurchaseCost = newCostBaseLocal; item.lastPurchaseCostFc = newCostBaseFc;
            item.costPrice = item.averageCost || newCostBaseLocal;
            item.cost = item.costPrice;
            item.purchasePrice = item.lastPurchaseCost || item.costPrice;
            const updatedTotalStock = item.stock && typeof item.stock === 'object'
                ? Object.entries(item.stock).filter(([k]) => k !== 'PENDING_RECEIPT').reduce((a, [, b]) => (parseFloat(a) || 0) + (parseFloat(b) || 0), 0)
                : (parseFloat(item.stock) || 0) + baseQty;
            item.currentStock = updatedTotalStock;
            item.quantity = updatedTotalStock;
            if (Array.isArray(item.units) && item.units[0]) {
                item.units[0].stock = updatedTotalStock;
                item.units[0].purchasePrice = item.purchasePrice;
            }
        }
        localStorage.setItem('erp_items_v1', JSON.stringify(ITEMS));
    }
    localStorage.setItem('erp_inventory_v1', JSON.stringify(currentInvData));

    // 4. Update invoice status to 'posted' across all 3 canonical purchase stores
    inv.status = 'posted';
    inv.postedAt = new Date().toISOString();
    inv.postedBy = (JSON.parse(localStorage.getItem('user')) || {}).id || 'unknown';
    localStorage.setItem('erp_pur_' + invoiceNo, JSON.stringify(inv));

    ['erp_purchase_invoices_v1', 'erp_purchases_v1', 'magaies_local_purchase_invoices_v1'].forEach(storageKey => {
        try {
            let listArr = JSON.parse(localStorage.getItem(storageKey)) || [];
            if (!Array.isArray(listArr)) listArr = [];
            const idx = listArr.findIndex(i => i && (String(i.invoiceNo) === String(invoiceNo) || String(i.id) === String(invoiceNo)));
            if (idx !== -1) listArr[idx] = inv;
            else listArr.push(inv);
            _safePurSet(storageKey, JSON.stringify(listArr));
        } catch (e) {}
    });

    if (window.AccountingEngine && typeof window.AccountingEngine.postPurchaseInvoice === 'function') {
        window.AccountingEngine.postPurchaseInvoice(inv);
    }
    if (typeof window.rebuildGLFromAllTables === 'function') {
        window.rebuildGLFromAllTables(false);
    }
    if (typeof window.pushToCloud === 'function') {
        window.pushToCloud(true).catch(e => console.warn("Cloud sync on post failed:", e));
    }

    // 5. Apply immutability and update UI
    if (window.applyImmutabilityUI) window.applyImmutabilityUI('posted');
    updatePostingStatusBar('posted');
    showToast('📮 تم ترحيل الفاتورة بنجاح — أثرت في الأرصدة والمخزون', 'success', 4000);
}

function unpostInvoice(invoiceNo) {
    if (!invoiceNo) { showToast('❌ لا يوجد رقم فاتورة', 'error'); return; }

    let invStr = localStorage.getItem('erp_pur_' + invoiceNo);
    let inv = null;
    if (invStr) try { inv = JSON.parse(invStr); } catch(e) {}
    if (!inv) { showToast('❌ لم يتم العثور على الفاتورة', 'error'); return; }
    if (inv.status !== 'posted') { showToast('ℹ️ الفاتورة غير مرحلة', 'warning'); return; }

    // Revert all effects
    revertOldInvoiceEffects(invoiceNo);

    // Update status back to confirmed
    inv.status = 'confirmed';
    delete inv.postedAt;
    delete inv.postedBy;
    localStorage.setItem('erp_pur_' + invoiceNo, JSON.stringify(inv));

    let allPurchases = JSON.parse(localStorage.getItem('erp_purchase_invoices_v1')) || [];
    const idx = allPurchases.findIndex(i => String(i.invoiceNo) === String(invoiceNo));
    if (idx !== -1) allPurchases[idx] = inv;
    localStorage.setItem('erp_purchase_invoices_v1', JSON.stringify(allPurchases));

    if (typeof window.rebuildGLFromAllTables === 'function') {
        window.rebuildGLFromAllTables(false);
    }
    if (typeof window.pushToCloud === 'function') {
        window.pushToCloud(true).catch(e => console.warn("Cloud sync on unpost failed:", e));
    }

    // Remove immutability and update UI
    if (window.applyImmutabilityUI) window.applyImmutabilityUI('confirmed');
    updatePostingStatusBar('confirmed');
    showToast('↩️ تم عكس ترحيل الفاتورة — يمكنك التعديل عليها الآن', 'success', 4000);
}

function updatePostingStatusBar(status) {
    const bar = document.getElementById('posting-status-bar');
    if (!bar) return;
    const postingMode = window.getPostingMode ? window.getPostingMode() : (localStorage.getItem('erp_posting_mode') || 'manual');
    
    if (postingMode === 'auto' || !currentViewedInvoiceNo) {
        bar.style.display = 'none';
        return;
    }

    bar.style.display = 'flex';
    const invNo = currentViewedInvoiceNo || document.getElementById('hdr-inv-no')?.value;

    if (status === 'posted') {
        bar.innerHTML = `
            <div style="display:flex; align-items:center; gap:10px; flex:1;">
                <span style="font-size:1.3rem;">🔒</span>
                <div>
                    <span style="font-weight:700; color:#10b981;">مرحلة</span>
                    <span style="color:#94a3b8; font-size:0.8rem; margin-right:8px;">— أثرت في الأرصدة والمخزون</span>
                </div>
            </div>
            <button type="button" onclick="unpostInvoice('${invNo}')" style="background:rgba(239,68,68,0.15); border:1px solid rgba(239,68,68,0.3); color:#f87171; padding:8px 18px; border-radius:10px; font-weight:700; font-size:0.9rem; cursor:pointer; transition:all 0.2s; font-family:'Tajawal',sans-serif; display:flex; align-items:center; gap:6px;" onmouseover="this.style.background='rgba(239,68,68,0.25)'" onmouseout="this.style.background='rgba(239,68,68,0.15)'">
                <span>↩️</span> عكس الترحيل
            </button>`;
        bar.style.background = 'linear-gradient(135deg, rgba(16,185,129,0.08), rgba(16,185,129,0.03))';
        bar.style.borderColor = 'rgba(16,185,129,0.3)';
    } else if (status === 'confirmed') {
        bar.innerHTML = `
            <div style="display:flex; align-items:center; gap:10px; flex:1;">
                <span style="font-size:1.3rem;">⏳</span>
                <div>
                    <span style="font-weight:700; color:#fbbf24;">مؤكدة — بانتظار الترحيل</span>
                    <span style="color:#94a3b8; font-size:0.8rem; margin-right:8px;">لم تؤثر في الأرصدة بعد</span>
                </div>
            </div>
            <button type="button" onclick="postInvoice('${invNo}')" style="background:linear-gradient(135deg, rgba(16,185,129,0.2), rgba(5,150,105,0.15)); border:1px solid rgba(16,185,129,0.4); color:#34d399; padding:8px 22px; border-radius:10px; font-weight:700; font-size:0.95rem; cursor:pointer; transition:all 0.2s; font-family:'Tajawal',sans-serif; display:flex; align-items:center; gap:6px;" onmouseover="this.style.background='linear-gradient(135deg, rgba(16,185,129,0.3), rgba(5,150,105,0.25))'; this.style.transform='translateY(-1px)'" onmouseout="this.style.background='linear-gradient(135deg, rgba(16,185,129,0.2), rgba(5,150,105,0.15))'; this.style.transform='none'">
                <span>📮</span> ترحيل الفاتورة
            </button>`;
        bar.style.background = 'linear-gradient(135deg, rgba(251,191,36,0.08), rgba(245,158,11,0.03))';
        bar.style.borderColor = 'rgba(251,191,36,0.3)';
    } else {
        bar.style.display = 'none';
    }
}

// ════════════════════════════════════════
//  OVERPAYMENT CONFIRMATION MODAL ("رسالة ظريفة")
// ════════════════════════════════════════
function showOverpaymentConfirmModal(options) {
    const {
        type = 'purchase',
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
    const effectText = isSales 
        ? `سيتم حفظ الفاتورة واستلام كامل المبلغ المسدد (${fmtNum(paid)} ${cur}) في الخزينة/البنك، وترحيل الفائض (+${fmtNum(overpaid)} ${cur}) كرصيد دائن في كشف حساب [${partnerName || 'العميل'}].`
        : `سيتم حفظ الفاتورة وإثبات كامل المبلغ المسدد (${fmtNum(paid)} ${cur}) من الخزينة/البنك، وترحيل الفائض (+${fmtNum(overpaid)} ${cur}) كرصيد لصالحنا في كشف حساب [${partnerName || 'المورد'}].`;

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
function _collectLocalPurchaseDeleteBlocks(invNo, oldInv) {
    const blocks = [];
    if (!oldInv || oldInv.status === 'draft' || oldInv.saleType === 'proforma') return blocks;
    const grnKeys = ['erp_purchase_receipts_v1', 'erp_purchase_invoices_v1', 'erp_grn_v1', 'erp_purchase_grn_v1', 'erp_split_deliveries_v1', 'erp_warehouse_receipts_v1'];
    const seenGrn = new Set();
    for (const gKey of grnKeys) {
        try {
            const gList = JSON.parse(localStorage.getItem(gKey) || '[]');
            if (!Array.isArray(gList)) continue;
            gList.forEach(g => {
                if (!g || g.deleted || g.status === 'cancelled') return;
                const selfNo = String(g.invoiceNo || g.id || '');
                if (gKey === 'erp_purchase_invoices_v1' && (selfNo === String(invNo) || (!g.isGRN && g.type !== 'purchase_receipt'))) return;
                if ([g.originalInvoiceId, g.originalInvoiceNo, g.relatedInvoice, g.parentInvoiceNo, g.purchaseInvoiceNo, gKey !== 'erp_purchase_invoices_v1' ? g.invoiceNo : ''].some(v => v && String(v) === String(invNo))) {
                    const no = g.receiptNo || g.grnNo || g.invoiceNo || g.id || 'GRN';
                    if (!seenGrn.has(no)) { seenGrn.add(no); blocks.push({ type: 'إذن استلام مخزني (GRN)', no, date: g.date || g.receiptDate || '', detail: 'سيتم إلغاء إذن الاستلام وسحب الكميات المستلمة من أرصدة المخازن تلقائياً.', action_type: 'warehouse_purchase' }); }
                }
            });
        } catch (_) {}
    }
    if ((parseFloat(oldInv.paidAmount || oldInv.downPayment || 0) > 0.001) || (parseFloat(oldInv.cashAmount || 0) > 0.001) || (Array.isArray(oldInv.bankTransfers) && oldInv.bankTransfers.some(b => parseFloat(b?.amount || 0) > 0.001)) || (Array.isArray(oldInv.cheques) && oldInv.cheques.some(c => parseFloat(c?.amount || 0) > 0.001))) {
        blocks.push({ type: 'سداد/دفعيات على الفاتورة', no: oldInv.linkedFinancialVoucherNo || invNo, date: oldInv.date || '', detail: 'سيتم إرجاع كافة المبالغ لمكانها وحذف سندات الصرف المرتبطة تلقائياً.', action_type: 'self_payment' });
    }
    try {
        const pLog = JSON.parse(localStorage.getItem('erp_single_payments_v1') || '[]');
        const extP = Array.isArray(pLog) ? pLog.filter(p => p && !p.deleted && String(p.refInvoice || p.againstInvoice || p.linkedInvoice || '') === String(invNo) && !/^(PMT-PUR-|PV-PUR-|PUR-PMT-|AUTO-PUR-)/i.test(String(p.paymentNo || p.voucherNo || p.id || '')) && !p.autoGenerated && !p.autoFromPurchase) : [];
        extP.forEach(p => blocks.push({ type: 'سند صرف مستقل', no: p.voucherNo || p.paymentNo || p.id || 'E', date: p.date || '', detail: 'سند صرف مالي مرتبط بالفاتورة — سيتم عكسه وحذفه تلقائياً.', action_type: 'external_voucher' }));
    } catch (_) {}
    try {
        const checksLog = JSON.parse(localStorage.getItem('erp_checks_v1')) || [];
        const procChk = checksLog.find(ch => ch && !ch.deleted && String(ch.refInvoice || ch.sourceRef) === String(invNo) && ch.status && !['issued', 'pending', 'in_portfolio', 'في الخزينة', 'في الخزنة', 'تحت التحصيل', 'برسم التحصيل'].includes(String(ch.status)));
        if (procChk) blocks.push({ type: 'شيك مصروف/معالج', no: procChk.checkNumber || procChk.checkNo || procChk.id || 'CHK', date: procChk.dueDate || procChk.date || '', detail: `حالة الشيك الحالية: (${procChk.status}) — يلزم عكسه من دورة الشيكات أولاً.`, action_type: 'hard_block' });
    } catch (_) {}
    try {
        const prLog = JSON.parse(localStorage.getItem('erp_purchase_returns_v1') || '[]');
        if (Array.isArray(prLog)) prLog.forEach(pr => { if (pr && !pr.deleted && !pr.reversed && [pr.originalInvoiceId, pr.originalInvoiceNo, pr.invoiceNo, pr.refInvoice].some(v => String(v || '') === String(invNo))) blocks.push({ type: 'مرتجع مشتريات', no: pr.returnNo || pr.id || 'PR', date: pr.date || '', detail: 'مرتجع فعّال — احذف المرتجع أولاً.', action_type: 'hard_block' }); });
    } catch (_) {}
    return blocks;
}

async function confirmDeleteTransaction() {
    const existing = document.getElementById('delete-confirm-overlay');
    if (existing) existing.remove();
    const curNo = String(currentViewedInvoiceNo || window.currentViewedInvoiceNo || document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || '').trim().replace(/^#/, '');
    if (curNo && curNo !== '---') {
        let oldInv = (getPurchaseInvoicesList() || []).find(inv => inv && (String(inv.invoiceNo) === curNo || String(inv.id) === curNo));
        if (!oldInv) { try { oldInv = JSON.parse(localStorage.getItem('erp_pur_' + curNo) || 'null'); } catch(_) {} }
        const preBlocks = _collectLocalPurchaseDeleteBlocks(curNo, oldInv);
        try {
            const ctrl = new AbortController(); const tm = setTimeout(() => ctrl.abort(), 2500);
            const tok = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || '';
            const hdrs = { 'Content-Type': 'application/json' };
            if (tok) { hdrs['Authorization'] = 'Bearer ' + tok; hdrs['X-Auth-Token'] = tok; }
            const r = await fetch('api/mirror_sync.php?action=preflight_delete_invoice', { method: 'POST', headers: hdrs, body: JSON.stringify({ table: 'purchase_invoices', invoiceNo: curNo }), signal: ctrl.signal });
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
            showGovernanceBlockedModal(curNo, `فاتورة المشتريات (${curNo}) مرتبطة بعمليات مالية أو مخزنية.`, preBlocks);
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

function revertOldInvoiceEffects(currentInvNo) {
    let oldInvStr = localStorage.getItem('erp_pur_' + currentInvNo);
    let oldInv = null;
    if (oldInvStr) {
        try { oldInv = JSON.parse(oldInvStr); } catch(e) {}
    }
    
    if (!oldInv) {
        let allPurchases = JSON.parse(localStorage.getItem('erp_purchase_invoices_v1')) || [];
        oldInv = allPurchases.find(inv => String(inv.invoiceNo) === String(currentInvNo) || String(inv.id) === String(currentInvNo));
    }

    if (!oldInv) return;
    // Draft & Proforma invoices never applied financial or inventory effects, so do not revert balances
    if (oldInv.status === 'draft' || oldInv.saleType === 'proforma') return;
    const grandAmount = parseFloat(oldInv.grandTotal) || 0;

    // 1. Revert Supplier Balance (Debt)
    const isOldBase = (oldInv.currency === 'SDG' || !oldInv.currency);
    const oldRate = parseNum(oldInv.exchangeRate) || 1;
    const oldGrandLoc = oldInv.localTotal !== undefined ? oldInv.localTotal : (isOldBase ? oldInv.grandTotal : oldInv.grandTotal * oldRate);

    let creditRevertAmount = 0;
    if (oldInv.paymentMethod === 'hybrid' || oldInv.paymentMethod === 'multipay') {
        creditRevertAmount = parseFloat(oldInv.creditAmount) || 0;
    } else if (oldInv.paymentMethod === 'credit') {
        creditRevertAmount = oldInv.grandTotal;
    }
    
    if (creditRevertAmount > 0 && oldInv.customer && oldInv.customer !== 'walk-in') {
        const localCreditRevert = isOldBase ? creditRevertAmount : creditRevertAmount * oldRate;
        let suppliers = (JSON.parse(localStorage.getItem('erp_suppliers_v1')) || []).filter(x => !x.deleted);
        const sIdx = suppliers.findIndex(s => String(s.id) === String(oldInv.customer));
        if (sIdx > -1) {
            suppliers[sIdx].currentBalance = (parseFloat(suppliers[sIdx].currentBalance) || 0) - localCreditRevert;
            suppliers[sIdx].balance = suppliers[sIdx].currentBalance;
            localStorage.setItem('erp_suppliers_v1', JSON.stringify(suppliers));
        } else {
            let customers = JSON.parse(localStorage.getItem('erp_customers_v1') || '[]');
            const cIdx = customers.findIndex(c => c && String(c.id) === String(oldInv.customer));
            if (cIdx > -1) {
                customers[cIdx].currentBalance = (parseFloat(customers[cIdx].currentBalance ?? customers[cIdx].balance ?? customers[cIdx].openingBalance ?? 0) || 0) + localCreditRevert;
                customers[cIdx].balance = customers[cIdx].currentBalance;
                localStorage.setItem('erp_customers_v1', JSON.stringify(customers));
            }
        }
    }

    // 2. Revert Bank/Safe Balance
    if (oldInv.paymentMethod === 'hybrid' || oldInv.paymentMethod === 'multipay') {
        let banks = JSON.parse(localStorage.getItem('erp_banks_v1')) || [];
        let safes = JSON.parse(localStorage.getItem('erp_safes_v1')) || [];
        
        // Revert cash portion
        if (oldInv.cashAmount > 0 && oldInv.paymentAccountId) {
            const bIdx = banks.findIndex(b => b.id === oldInv.paymentAccountId);
            const sIdx = safes.findIndex(s => s.id === oldInv.paymentAccountId);
            
            const localCashAmt = isOldBase ? oldInv.cashAmount : oldInv.cashAmount * oldRate;
            if (bIdx > -1) {
                banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) + localCashAmt;
            } else if (sIdx > -1) {
                safes[sIdx].currentBalance = (parseFloat(safes[sIdx].currentBalance) || 0) + localCashAmt;
            }
        }
        // Revert bank transfers
        if (oldInv.bankTransfers && oldInv.bankTransfers.length > 0) {
            oldInv.bankTransfers.forEach(bt => {
                const bIdx = banks.findIndex(b => b.id === bt.bankAccountId);
                if (bIdx > -1) {
                    const localBtAmt = isOldBase ? bt.amount : bt.amount * oldRate;
                    banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) + localBtAmt;
                }
            });
        }
        // Cheques were not deducted from bank at invoice creation (portfolio stage), so only revert cleared cheques if ever flagged
        if (oldInv.cheques && oldInv.cheques.length > 0) {
            oldInv.cheques.forEach(ch => {
                if (!ch._bankDeducted) return;
                const bIdx = banks.findIndex(b => String(b.id) === String(ch.bankAccountId));
                if (bIdx > -1) {
                    const localChAmt = isOldBase ? ch.amount : ch.amount * oldRate;
                    banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) + localChAmt;
                }
            });
        }
        localStorage.setItem('erp_banks_v1', JSON.stringify(banks));
        localStorage.setItem('erp_safes_v1', JSON.stringify(safes));
    } else if (oldInv.paymentMethod !== 'credit' && oldInv.paymentAccountId) {
        let banks = JSON.parse(localStorage.getItem('erp_banks_v1')) || [];
        let safes = JSON.parse(localStorage.getItem('erp_safes_v1')) || [];
        
        const bIdx = banks.findIndex(b => b.id === oldInv.paymentAccountId);
        const sIdx = safes.findIndex(s => s.id === oldInv.paymentAccountId);
        
        if (bIdx > -1) {
            let currentBalance = parseFloat(banks[bIdx].currentBalance) || 0;
            banks[bIdx].currentBalance = currentBalance + oldGrandLoc; // Revert payment
            localStorage.setItem('erp_banks_v1', JSON.stringify(banks));
        } else if (sIdx > -1) {
            let currentBalance = parseFloat(safes[sIdx].currentBalance) || 0;
            safes[sIdx].currentBalance = currentBalance + oldGrandLoc; // Revert payment
            localStorage.setItem('erp_safes_v1', JSON.stringify(safes));
        }
    }

    // 3. Revert Inventory Quantity and Costing
    let currentInvData = JSON.parse(localStorage.getItem('erp_inventory_v1')) || [];
    const mainWh = oldInv.warehouse || 'wh-001';
    if (oldInv.items && Array.isArray(oldInv.items)) {
        for (const row of oldInv.items) {
            const item = ITEMS.find(i => String(i.id) === String(row.itemId));
            if (!item) continue;
            
            let selectedUnitFactor = row.customFactor !== undefined ? row.customFactor : 1;
            let baseQty = 0;
            if (row.customBaseQty !== undefined) {
                baseQty = row.customBaseQty;
            } else {
                baseQty = item ? row.quantity * selectedUnitFactor * item.conversionFactor : 0;
            }

            const whId = row.warehouseId || mainWh;
            const whName = WAREHOUSES.find(w => w.id === whId)?.name || 'المخزن الرئيسي';
            
            let itemInv = currentInvData.find(inv => String(inv.itemId) === String(row.itemId) && inv.warehouse === whName);
            if (itemInv) {
                itemInv.qty = (parseFloat(itemInv.qty) || parseFloat(itemInv.quantity) || 0) - baseQty;
            }
            
            if (item.stock && typeof item.stock === 'object' && item.stock[whId] !== undefined) {
                item.stock[whId] -= baseQty;
            }
            if (item.actualStock && item.actualStock[whId] !== undefined) {
                item.actualStock[whId] -= baseQty;
            }
            
            // Revert Costing if data is available
            if (row.costingRevertData) {
                item.averageCost = row.costingRevertData.oldAvgLocal;
                item.averageCostFc = row.costingRevertData.oldAvgFc;
                item.lastPurchaseCost = row.costingRevertData.oldLastLocal;
                item.lastPurchaseCostFc = row.costingRevertData.oldLastFc;
                item.costPrice = item.averageCost || item.lastPurchaseCost || 0;
                item.cost = item.costPrice;
                item.purchasePrice = item.lastPurchaseCost || item.costPrice || 0;
            }
            const revertedTotalStock = item.stock && typeof item.stock === 'object'
                ? Object.values(item.stock).reduce((a, b) => (parseFloat(a) || 0) + (parseFloat(b) || 0), 0)
                : Math.max(0, (parseFloat(item.stock) || 0) - baseQty);
            item.currentStock = revertedTotalStock;
            item.quantity = revertedTotalStock;
            if (Array.isArray(item.units) && item.units[0]) {
                item.units[0].stock = revertedTotalStock;
                if (item.purchasePrice) item.units[0].purchasePrice = item.purchasePrice;
            }
        }
        localStorage.setItem('erp_items_v1', JSON.stringify(ITEMS));
    }
    localStorage.setItem('erp_inventory_v1', JSON.stringify(currentInvData));

    // 4. Revert Journal Vouchers
    let jvs = JSON.parse(localStorage.getItem('erp_journal_entries_v1')) || [];
    jvs = jvs.filter(jv => jv.refInvoiceNo !== currentInvNo);
    localStorage.setItem('erp_journal_entries_v1', JSON.stringify(jvs));

    // 5. Revert Payment Vouchers
    let paymentsLog = JSON.parse(localStorage.getItem('erp_single_payments_v1')) || [];
    paymentsLog = paymentsLog.filter(p => p.refInvoice !== currentInvNo);
    localStorage.setItem('erp_single_payments_v1', JSON.stringify(paymentsLog));

    // 6. Revert Cheques
    let checksLog = JSON.parse(localStorage.getItem('erp_checks_v1')) || [];
    checksLog = checksLog.filter(ch => ch.refInvoice !== currentInvNo);
    localStorage.setItem('erp_checks_v1', JSON.stringify(checksLog));
}

window.removePurchasePaymentRow = function(rowId, kind) {
    const el = document.getElementById(rowId);
    const listId = kind === 'cheque' ? 'cheques-list' : 'bank-transfers-list';
    const toggleId = kind === 'cheque' ? 'toggle-cheque' : 'toggle-bank';
    const list = document.getElementById(listId);
    if (el) el.remove();
    if (list && list.querySelectorAll('.payment-row-item').length === 0) {
        list.innerHTML = '';
        document.getElementById(toggleId)?.classList.remove('active');
        if (typeof updatePaymentSectionsVisibility === 'function') updatePaymentSectionsVisibility();
    }
    onPaymentAmountInput();
};
window.clearAllInvoicePayments = async function(andPromptDelete = false) {
    const invNo = (document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || currentViewedInvoiceNo || '').trim();
    const getTK = window.getTenantKey || ((k) => k);
    let savedInv = null;
    if (invNo && invNo !== '---') {
        try { savedInv = (getPurchaseInvoicesList() || []).find(x => x && (String(x.invoiceNo) === invNo || String(x.id) === invNo)) || JSON.parse(localStorage.getItem('erp_pur_' + invNo) || 'null'); } catch(_) {}
    }
    const cashInp = document.getElementById('pay-cash-amount');
    if (cashInp) cashInp.value = '0';
    ['pay-cash-ref', 'pay-cash-note'].forEach(id => { const x = document.getElementById(id); if (x) x.value = ''; });
    ['bank-transfers-list', 'cheques-list'].forEach(id => { const x = document.getElementById(id); if (x) x.innerHTML = ''; });
    ['toggle-cash', 'toggle-bank', 'toggle-cheque'].forEach(id => document.getElementById(id)?.classList.remove('active'));
    document.getElementById('toggle-credit')?.classList.add('active');
    if (typeof updatePaymentSectionsVisibility === 'function') updatePaymentSectionsVisibility();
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
            body: JSON.stringify({ table: 'purchase_invoices', invoiceNo: invNo })
        });
        const j = await resp.json().catch(() => ({}));
        if (!resp.ok || j.success === false) {
            showToast('🚫 ' + (j.error || 'تعذر فك ارتباط الدفعيات من الخادم.'), 'error', 6500);
            return false;
        }
        const delVSet = new Set([...(j.deletedVouchers || []), String(savedInv.linkedFinancialVoucherNo || '')].filter(Boolean));
        Array.from(new Set(['erp_single_payments_v1', getTK('erp_single_payments_v1'), 'erp_single_receipts_v1', getTK('erp_single_receipts_v1'), 'erp_payments_v1', getTK('erp_payments_v1'), 'erp_receipts_v1', getTK('erp_receipts_v1'), 'magaies_vouchers_cache', 'magaiees_vouchers_history'])).forEach(k => {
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
        localStorage.setItem('erp_pur_' + invNo, JSON.stringify(cleanInv));
        Array.from(new Set(['erp_purchase_invoices_v1', getTK('erp_purchase_invoices_v1'), 'erp_purchases_v1', getTK('erp_purchases_v1'), 'erp_purchases_v5', getTK('erp_purchases_v5'), 'magaies_local_purchase_invoices_v1', getTK('magaies_local_purchase_invoices_v1')])).forEach(sk => {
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
        if (Array.isArray(window._PRELOADED_PURCHASES)) {
            const pi = window._PRELOADED_PURCHASES.findIndex(x => x && (String(x.invoiceNo) === invNo || String(x.id) === invNo));
            if (pi !== -1) window._PRELOADED_PURCHASES[pi] = cleanInv;
        }
        window._cachedPurchaseInvoicesRaw = null; window._cachedPurchaseList = null;
        if (typeof window.rebuildGLFromAllTables === 'function') { try { window.rebuildGLFromAllTables(false); } catch (_) {} }
        if (typeof window.pushToCloud === 'function') { try { window.pushToCloud(true).catch(() => {}); } catch (_) {} }
        try { loadPurchaseFromStorage(invNo, { isLocked: true, isPosted: true }); } catch (_) {}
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
window.oneClickUnlinkPurchaseWarehouse = async function(andDeleteNow = false) {
    const invNo = (document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || currentViewedInvoiceNo || '').trim();
    if (!invNo || invNo === '---') return;
    const getTK = window.getTenantKey || ((k) => k);
    const tokW = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || '';
    const hdrsW = { 'Content-Type': 'application/json' };
    if (tokW) { hdrsW['Authorization'] = 'Bearer ' + tokW; hdrsW['X-Auth-Token'] = tokW; }
    try {
        const resp = await fetch('api/mirror_sync.php?action=unlink_invoice_warehouse', {
            method: 'POST', headers: hdrsW,
            body: JSON.stringify({ table: 'purchase_invoices', invoiceNo: invNo })
        });
        const j = await resp.json().catch(() => ({}));
        if (!resp.ok || j.success === false) {
            showToast('🚫 ' + (j.error || 'تعذر إرجاع استلام المخزن.'), 'error', 6000);
            return;
        }
        const delSet = new Set((j.deletedNotes || []).map(String));
        ['erp_purchase_receipts_v1', 'erp_purchase_invoices_v1', getTK('erp_purchase_invoices_v1'), 'erp_purchases_v5', getTK('erp_purchases_v5'), 'magaies_local_purchase_invoices_v1', 'erp_grn_v1', 'erp_purchase_grn_v1', 'erp_split_deliveries_v1', 'erp_warehouse_receipts_v1'].forEach(gk => {
            try {
                let arr = JSON.parse(localStorage.getItem(gk) || '[]');
                if (!Array.isArray(arr)) return;
                arr = arr.filter(g => {
                    if (!g) return false;
                    const selfNo = String(g.invoiceNo || g.id || '');
                    const isGrnRec = (gk !== 'erp_purchase_invoices_v1' && gk !== getTK('erp_purchase_invoices_v1') && gk !== 'erp_purchases_v5' && gk !== getTK('erp_purchases_v5') && gk !== 'magaies_local_purchase_invoices_v1') || g.isGRN === true || g.type === 'purchase_receipt';
                    if (!isGrnRec || selfNo === invNo) return true;
                    return !(delSet.has(selfNo) || [g.originalInvoiceId, g.originalInvoiceNo, g.relatedInvoice, g.parentInvoiceNo, g.purchaseInvoiceNo].some(v => String(v || '').trim() === invNo));
                });
                localStorage.setItem(gk, JSON.stringify(arr));
            } catch (_) {}
        });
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
            localStorage.setItem('erp_pur_' + invNo, JSON.stringify(j.record));
            Array.from(new Set(['erp_purchase_invoices_v1', getTK('erp_purchase_invoices_v1'), 'erp_purchases_v1', 'erp_purchases_v5', 'magaies_local_purchase_invoices_v1'])).forEach(sk => {
                try {
                    let arr = JSON.parse(localStorage.getItem(sk) || '[]');
                    if (Array.isArray(arr)) { const ix = arr.findIndex(x => x && String(x.invoiceNo || x.id) === invNo); if (ix !== -1) { arr[ix] = j.record; localStorage.setItem(sk, JSON.stringify(arr)); } }
                } catch (_) {}
            });
        }
        window._cachedPurchaseInvoicesRaw = null; window._cachedPurchaseList = null;
        document.getElementById('gov-blocked-overlay')?.remove();
        if (andDeleteNow) {
            showToast('↩️ تم إرجاع استلام المخزن بنجاح — جاري متابعة حذف الفاتورة...', 'success', 3500);
            await executeDeleteTransaction();
        } else {
            showToast('↩️ تم إرجاع استلام المخزن وحفظ الفاتورة بضغطة واحدة!', 'success', 5000);
        }
    } catch (_) {
        showToast('🚨 تعذر الاتصال بالسيرفر لإرجاع استلام المخزن.', 'error', 5500);
    }
};

window.atomicUnlinkAndDeletePurchaseInvoice = async function(btnEl) {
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
            body: JSON.stringify({ table: 'purchase_invoices', invoiceNo: invNo })
        });
        const j = await resp.json().catch(() => ({}));
        if (!resp.ok || j.success === false) {
            if (btnEl) { btnEl.disabled = false; btnEl.textContent = origTxt; }
            showToast('🚫 ' + (j.error || 'تعذر تنفيذ الإرجاع الذري والحذف من الخادم.'), 'error', 6500);
            return;
        }
        const delVSet = new Set(j.deletedVouchers || []);
        const delNSet = new Set(j.deletedNotes || []);
        Array.from(new Set(['erp_single_payments_v1', getTK('erp_single_payments_v1'), 'erp_single_receipts_v1', getTK('erp_single_receipts_v1'), 'erp_payments_v1', getTK('erp_payments_v1'), 'erp_receipts_v1', getTK('erp_receipts_v1'), 'magaies_vouchers_cache', 'magaiees_vouchers_history'])).forEach(k => {
            try { let a = JSON.parse(localStorage.getItem(k) || '[]'); if (Array.isArray(a)) { const s = JSON.stringify(a.filter(p => !(p && (String(p.refInvoice || p.againstInvoice || p.linkedInvoice || '').trim() === invNo || delVSet.has(String(p.voucherNo || p.id || '').trim()))))); localStorage.setItem(k, s); if (window.DB_STORE) window.DB_STORE[k] = s; if (typeof localforage !== 'undefined') localforage.setItem(k, s).catch(() => {}); } } catch (_) {}
        });
        Array.from(new Set(['erp_checks_v1', getTK('erp_checks_v1')])).forEach(ck => {
            try { let a = JSON.parse(localStorage.getItem(ck) || '[]'); if (Array.isArray(a)) { const s = JSON.stringify(a.filter(c => !(c && [c.refInvoice, c.sourceRef, c.invoiceNo].some(v => String(v || '').trim() === invNo)))); localStorage.setItem(ck, s); if (window.DB_STORE) window.DB_STORE[ck] = s; if (typeof localforage !== 'undefined') localforage.setItem(ck, s).catch(() => {}); } } catch (_) {}
        });
        try { if (typeof window.logSystemAction === 'function') window.logSystemAction('ATOMIC_DELETE_PURCHASE', `حذف ذري ثنائي المرحلة لفاتورة المشتريات ${invNo} (سندات: ${delVSet.size}، استلامات: ${delNSet.size})`); } catch (_) {}
        try { if (typeof revertOldInvoiceEffects === 'function') revertOldInvoiceEffects(invNo); } catch (_) {}
        localStorage.removeItem('erp_pur_' + invNo);
        localStorage.removeItem('erp_draft_' + invNo);
        if (typeof localforage !== 'undefined') {
            try { localforage.removeItem('erp_pur_' + invNo); localforage.removeItem(getTK('erp_pur_' + invNo)); } catch (_) {}
        }
        if (window.DB_STORE) { delete window.DB_STORE['erp_pur_' + invNo]; delete window.DB_STORE[getTK('erp_pur_' + invNo)]; }
        Array.from(new Set(['erp_purchase_invoices_v1', getTK('erp_purchase_invoices_v1'), 'erp_purchases_v1', getTK('erp_purchases_v1'), 'erp_purchases_v5', getTK('erp_purchases_v5'), 'magaies_local_purchase_invoices_v1', getTK('magaies_local_purchase_invoices_v1'), 'erp_purchase_receipts_v1', getTK('erp_purchase_receipts_v1'), 'erp_grn_v1', 'erp_purchase_grn_v1'])).forEach(sk => {
            try {
                let a = JSON.parse(localStorage.getItem(sk) || '[]');
                if (Array.isArray(a)) {
                    const f = a.filter(x => !(x && (String(x.invoiceNo) === invNo || String(x.id) === invNo || delNSet.has(String(x.invoiceNo || x.receiptNo || x.id || '').trim()) || [x.originalInvoiceId, x.originalInvoiceNo, x.parentInvoiceId, x.purchaseInvoiceNo].some(v => String(v || '').trim() === invNo))));
                    const s = JSON.stringify(f); localStorage.setItem(sk, s);
                    if (window.DB_STORE) window.DB_STORE[sk] = s;
                    if (typeof localforage !== 'undefined') localforage.setItem(sk, s).catch(() => {});
                }
            } catch (_) {}
        });
        try {
            let qArr = JSON.parse(localStorage.getItem('magaies_mobile_offline_queue_v2') || '[]');
            if (Array.isArray(qArr)) localStorage.setItem('magaies_mobile_offline_queue_v2', JSON.stringify(qArr.filter(q => !(q && (String(q.offline_id) === invNo || String(q.payload?.invoiceNo) === invNo || String(q.payload?.id) === invNo)))));
        } catch (_) {}
        if (Array.isArray(window._PRELOADED_PURCHASES)) window._PRELOADED_PURCHASES = window._PRELOADED_PURCHASES.filter(x => !(x && (String(x.invoiceNo) === invNo || String(x.id) === invNo || delNSet.has(String(x.invoiceNo || x.id || '').trim()))));
        window._cachedPurchaseInvoicesRaw = null; window._cachedPurchaseList = null;
        document.getElementById('gov-blocked-overlay')?.remove();
        document.getElementById('delete-confirm-overlay')?.remove();
        if (typeof window.rebuildGLFromAllTables === 'function') { try { window.rebuildGLFromAllTables(false); } catch (_) {} }
        try {
            const delPayload = { type: 'purchase_invoice_deleted', module: 'purchase', invoiceNo: invNo, timestamp: Date.now() };
            if (typeof BroadcastChannel !== 'undefined') {
                const bc1 = new BroadcastChannel('magaiees_sync_channel'); bc1.postMessage(delPayload); bc1.close();
                const bc2 = new BroadcastChannel('erp_live_sync'); bc2.postMessage(delPayload); bc2.close();
            }
            window.dispatchEvent(new CustomEvent('erp_data_updated', { detail: delPayload }));
        } catch (_) {}
        if (typeof window.pushToCloud === 'function') { try { window.pushToCloud(true).catch(() => {}); } catch (_) {} }
        if (typeof onSuccessNewInvoice === 'function') onSuccessNewInvoice(false);
        showToast(`✅ تم إرجاع القيود المالية واستلامات المخزن لمكانها وحذف فاتورة المشتريات (${invNo}) نهائياً!`, 'success', 5500);
    } catch (_e) {
        if (btnEl) { btnEl.disabled = false; btnEl.textContent = origTxt; }
        showToast('🚨 تعذر الاتصال بالسيرفر لتنفيذ الإرجاع الذري والحذف.', 'error', 5500);
    }
};

function getPurchaseLinkedDocUrl(d, docNo) {
    const no = encodeURIComponent(String(d?.no || docNo || '').trim());
    const inv = encodeURIComponent(String(docNo || '').trim());
    const at = d?.action_type || '';
    const tp = String(d?.type || '');
    if (at === 'warehouse_purchase' || tp.includes('استلام')) return `smart-logistics.php?tab=purchase&search=${inv}`;
    if (at === 'external_voucher' || tp.includes('سند')) return `single-cash-payment.php?voucher=${no}`;
    if (tp.includes('شيك')) return `checks-cycle.php?search=${no}`;
    if (tp.includes('مرتجع')) return `purchase-return.php?search=${no}`;
    if (tp.includes('متفرعة') || tp.includes('تقسيم')) return `purchase.php?inv=${no}`;
    return '';
}

function showGovernanceBlockedModal(docNo, reason, linkedDocs = [], actionLabel = 'حذف فاتورة المشتريات') {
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
    const isHardItem = (d) => d && (d.action_type === 'hard_block' || /مصروف|محصّل|مرتجع|متفرعة|عجز مخزني/.test(String(d.type || '')));
    const hardDocs = (Array.isArray(linkedDocs) ? linkedDocs : []).filter(isHardItem);
    const hasHardCheck = isEditMode || hardDocs.length > 0;
    const canAtomic = !isEditMode && !hasHardCheck && Array.isArray(linkedDocs) && linkedDocs.length > 0;
    const invDocs = (Array.isArray(linkedDocs) ? linkedDocs : []).filter(d => d && !isHardItem(d) && (d.action_type === 'warehouse_purchase' || String(d.type || '').includes('استلام')));
    const accDocs = (Array.isArray(linkedDocs) ? linkedDocs : []).filter(d => d && !isHardItem(d) && !invDocs.includes(d));
    const isLight = document.body.classList.contains('light-theme') || document.body.classList.contains('light-mode') || document.documentElement.classList.contains('light-mode') || (localStorage.getItem('theme') === 'light');
    const stages = [];
    if (isEditMode) stages.push({ kind: 'hard', icon: '⛔', title: 'ممنوع التعديل نهائياً', accent: '#b91c1c', badge: '🔒 قيد مانع', msg: reason || 'لا يمكن تعديل هذه الفاتورة لوجود قيد أو فترة مغلقة.', docs: Array.isArray(linkedDocs) ? linkedDocs : [] });
    else if (hasHardCheck) stages.push({ kind: 'hard', icon: '⛔', title: 'ممنوع الحذف نهائياً', accent: '#b91c1c', badge: '🔒 قيد مانع', msg: 'يوجد قيد مانع (عجز مخزني أو مرتجع أو شيك معالَج) — عالجه أولاً!', docs: hardDocs });
    else {
        if (accDocs.length) stages.push({ kind: 'acc', icon: '🚨', title: 'تحذير مالي صارم', accent: '#dc2626', badge: '💰 قيود مالية', msg: 'خطر مالي: الحذف سيمسح السندات ويعكس القيود فوراً بلا تراجع!', docs: accDocs });
        if (invDocs.length) stages.push({ kind: 'inv', icon: '🚨', title: 'تحذير مخزني صارم', accent: '#ea580c', badge: '📦 قيود مخزنية', msg: 'خطر مخزني: الحذف سيلغي الاستلام ويسحب البضاعة من المخزن فوراً بلا تراجع!', docs: invDocs });
    }
    if (!stages.length) stages.push({ kind: 'gen', icon: '🚨', title: 'تحذير حذف صارم', accent: '#dc2626', badge: '⚠️ تنبيه', msg: reason || 'هذه الفاتورة مرتبطة بمستندات فعّالة!', docs: [] });
    const renderStage = (idx) => {
        const oldOv = document.getElementById('gov-blocked-overlay');
        if (oldOv) oldOv.remove();
        const stg = stages[idx];
        const isLast = idx === stages.length - 1;
        const stepBadge = stages.length > 1 ? ` (${idx + 1}/${stages.length})` : '';
        const listHtml = stg.docs.map(d => {
            const u = getPurchaseLinkedDocUrl(d, docNo);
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
        if (execBtn) execBtn.onclick = () => isLast ? window.atomicUnlinkAndDeletePurchaseInvoice(execBtn) : renderStage(idx + 1);
        requestAnimationFrame(() => ov.classList.add('visible'));
    };
    renderStage(0);
}

async function executeDeleteTransaction() {
    closeDeleteConfirmModal();
    
    const currentInvNo = String(currentViewedInvoiceNo || window.currentViewedInvoiceNo || document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || '').trim().replace(/^#/, '');
    if (!currentInvNo || currentInvNo === '---') return;

    let allPurchases = getPurchaseInvoicesList();
    let oldInv = allPurchases.find(inv => inv && (String(inv.invoiceNo) === String(currentInvNo) || String(inv.id) === String(currentInvNo)));
    if (!oldInv) {
        try { oldInv = JSON.parse(localStorage.getItem('erp_pur_' + currentInvNo) || 'null'); } catch(_) {}
    }
    
    // --- SAFEGUARDS ---
    if (oldInv && oldInv.date && typeof window.canEditRecord === 'function') {
        if (typeof window.canEditRecordAsync === 'function' ? !(await window.canEditRecordAsync(oldInv.date, 'purchase')) : !window.canEditRecord(oldInv.date, 'purchase')) {
            return; // blocked by fiscal period policy
        }
    }

    const localBlocks = _collectLocalPurchaseDeleteBlocks(currentInvNo, oldInv);
    if (localBlocks.length) {
        showGovernanceBlockedModal(currentInvNo, `فاتورة المشتريات (${currentInvNo}) مرتبطة بعمليات مالية أو مخزنية — أكّد الإقرار للتنفيذ والحذف النهائي مباشرة.`, localBlocks);
        return;
    }
    // --- END SAFEGUARDS ---

    // Server-First Preventive Governance Delete (verifies zero linked GRNs/returns/vouchers & commits permanent MySQL DELETE BEFORE removing locally)
    const delPayloadBody = Object.assign({}, oldInv || { id: currentInvNo, invoiceNo: currentInvNo }, {
        id: currentInvNo, invoiceNo: currentInvNo, isEdit: true, deleted: 1, isDeleted: true, deletedAt: new Date().toISOString()
    });
    delete delPayloadBody.idempotencyKey; delete delPayloadBody.idempotency_key;
    const tokD = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || '';
    const hdrsD = { 'Content-Type': 'application/json' };
    if (tokD) { hdrsD['Authorization'] = 'Bearer ' + tokD; hdrsD['X-Auth-Token'] = tokD; }
    try {
        const resp = await fetch('api/mirror_sync.php?action=save_purchase_invoice', {
            method: 'POST', headers: hdrsD,
            body: JSON.stringify(delPayloadBody)
        });
        const j = await resp.json().catch(() => ({}));
        if (!resp.ok || j.governance_blocked || j.success === false) {
            showGovernanceBlockedModal(currentInvNo, j.error || 'مرفوض من الحوكمة الوقائية: الفاتورة مرتبطة بمستند آخر أو لم يُصرّح بحذفها.', j.linked_docs || []);
            return;
        }
    } catch (_netErr) {
        showToast('🚨 تعذر الاتصال بالسيرفر لتأكيد الحذف — حاول مرة أخرى.', 'error', 6000);
        return;
    }

    revertOldInvoiceEffects(currentInvNo);

    // Permanently remove from ALL local + tenant-prefixed purchase caches + offline queue + DB_STORE so ZERO trace remains
    const getTKP = window.getTenantKey || ((k) => k);
    if (typeof localforage !== 'undefined') {
        try { localforage.removeItem('erp_pur_' + currentInvNo); localforage.removeItem(getTKP('erp_pur_' + currentInvNo)); } catch (_) {}
    }
    if (window.DB_STORE) { delete window.DB_STORE['erp_pur_' + currentInvNo]; delete window.DB_STORE[getTKP('erp_pur_' + currentInvNo)]; }
    Array.from(new Set(['erp_purchase_invoices_v1', getTKP('erp_purchase_invoices_v1'), 'erp_purchases_v1', getTKP('erp_purchases_v1'), 'erp_purchases_v5', getTKP('erp_purchases_v5'), 'magaies_local_purchase_invoices_v1', getTKP('magaies_local_purchase_invoices_v1')])).forEach(storageKey => {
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
    if (Array.isArray(window._PRELOADED_PURCHASES)) window._PRELOADED_PURCHASES = window._PRELOADED_PURCHASES.filter(inv => !(inv && (String(inv.invoiceNo) === String(currentInvNo) || String(inv.id) === String(currentInvNo))));
    try {
        let qArr = JSON.parse(localStorage.getItem('magaies_mobile_offline_queue_v2') || '[]');
        if (Array.isArray(qArr)) {
            qArr = qArr.filter(q => !(q && (String(q.offline_id) === String(currentInvNo) || String(q.payload?.invoiceNo) === String(currentInvNo) || String(q.payload?.id) === String(currentInvNo))));
            localStorage.setItem('magaies_mobile_offline_queue_v2', JSON.stringify(qArr));
        }
    } catch (_eq) {}
    if (typeof window.pushToCloud === 'function') { try { window.pushToCloud(true).catch(() => {}); } catch(_) {} }

    if (typeof window.rebuildGLFromAllTables === 'function') {
        try { window.rebuildGLFromAllTables(false); } catch (_egl) {}
    }

    if (window.logSystemAction) {
        window.logSystemAction('حذف فاتورة مشتريات', 'المشتريات', currentInvNo, `تم حذف فاتورة المشتريات رقم ${currentInvNo} وإلغاء جميع تأثيراتها`);
    }

    localStorage.removeItem('erp_pur_' + currentInvNo);
    localStorage.removeItem('erp_draft_' + currentInvNo);
    window._cachedPurchaseInvoicesRaw = null;
    window._cachedPurchaseList = null;

    if (window.ElsajanaAccountingBrain && typeof window.ElsajanaAccountingBrain.atomicCrossSystemSync === 'function') {
        try { window.ElsajanaAccountingBrain.atomicCrossSystemSync({ invoiceNo: currentInvNo, status: 'deleted', items: [] }); } catch (_eAtom) {}
    }

    // Broadcast deletion to open reports & mobile sync
    try {
        const delPayload = { type: 'purchase_invoice_deleted', module: 'purchase', invoiceNo: currentInvNo, timestamp: Date.now() };
        if (typeof BroadcastChannel !== 'undefined') {
            const bc1 = new BroadcastChannel('magaiees_sync_channel'); bc1.postMessage(delPayload); bc1.close();
            const bc2 = new BroadcastChannel('erp_live_sync'); bc2.postMessage(delPayload); bc2.close();
        }
        window.dispatchEvent(new CustomEvent('erp_data_updated', { detail: delPayload }));
    } catch (_ebc) {}

    onSuccessNewInvoice(); 
    showToast('🗑️ تم حذف الفاتورة وإلغاء جميع تأثيراتها المحاسبية والمخزنية بنجاح', 'success');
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
            <!-- زر إغلاق -->
            <button type="button" onclick="onSuccessReturnToInvoice('${invoiceNo}')" style="position: absolute; top: 12px; left: 12px; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.15); color: #94a3b8; width: 30px; height: 30px; border-radius: 50%; font-size: 1.15rem; line-height: 1; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s;" onmouseover="this.style.background='rgba(239,68,68,0.25)'; this.style.color='#f43f5e';" onmouseout="this.style.background='rgba(255,255,255,0.08)'; this.style.color='#94a3b8';" title="إغلاق">&times;</button>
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
                <!-- زر الذهاب لشاشة السداد (فتح الحركة المالية المرتبطة) -->
                <button class="btn success-btn" style="height: 44px; background: linear-gradient(135deg, #0ea5e9, #1d4ed8); color: #fff; font-weight: 900; font-size: 0.96rem; border: 1.5px solid #7dd3fc; border-radius: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 12px rgba(14, 165, 233, 0.35); transition: 0.2s;" onmouseover="this.style.transform='translateY(-1px)';" onmouseout="this.style.transform='none';" onclick="if(typeof window.openPurchaseLinkedFinMovement==='function'){window.openPurchaseLinkedFinMovement('${invoiceNo}', true);}else{window.location.href='single-cash-payment.php';}">
                    <span>💳 الذهاب لشاشة السداد (الحركة المالية)</span>
                </button>
                <!-- زر إرسال فاتورة للمورد عبر واتساب -->
                <button class="btn btn-success success-btn" style="height: 44px; background: linear-gradient(135deg, #25d366, #128c7e); color: #fff; font-weight: 800; font-size: 0.95rem; border: none; border-radius: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 12px rgba(37, 211, 102, 0.35); transition: 0.2s;" onmouseover="this.style.transform='translateY(-1px)';" onmouseout="this.style.transform='none';" onclick="if(typeof sendCurrentInvoiceWA==='function'){sendCurrentInvoiceWA();}else if(typeof showToast==='function'){showToast('⚠️ دالة الإرسال غير متوفرة حالياً','warning');}">
                    <span>📲 إرسال الفاتورة للمورد (واتساب)</span>
                </button>
                <div style="display: flex; gap: 8px; margin-top: 2px;">
                    <button class="btn btn-ghost success-btn" style="flex: 1; height: 42px; font-size: 0.92rem; font-weight: 900; border-radius: 9px; background: linear-gradient(135deg, #0284c7, #0369a1); border: 1.5px solid #38bdf8; color: #ffffff;" onclick="onSuccessNewInvoice()">✨ مشتريات جديدة</button>
                    <button class="btn btn-success success-btn" style="flex: 1; height: 42px; font-size: 0.92rem; font-weight: 900; border-radius: 9px; background: rgba(59, 130, 246, 0.15); border: 1px solid rgba(59, 130, 246, 0.35); color: #60a5fa;" onclick="onSuccessDone()">📋 المشتريات</button>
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
    const targetNo = invoiceNo || currentViewedInvoiceNo || window.currentViewedInvoiceNo || window._lastSubmittedPurchaseInvoiceNo;
    if (targetNo) {
        currentViewedInvoiceNo = targetNo;
        window.currentViewedInvoiceNo = targetNo;
        loadInvoiceFromStorage(targetNo);
    }
    if (typeof updateActionButtonsVisibility === 'function') {
        updateActionButtonsVisibility();
    }
    if (typeof updatePostingStatusBar === 'function') {
        updatePostingStatusBar(targetNo);
    }
    if (typeof showToast === 'function') {
        showToast(`📄 تم عرض الفاتورة المحفوظة #${targetNo}`, 'info', 2800);
    }
}
window.onSuccessReturnToInvoice = onSuccessReturnToInvoice;

function onSuccessNewInvoice(closeModalFlag = true) {
    currentViewedInvoiceNo = null; // Reset edit mode
    window.currentViewedInvoiceNo = null;
    if (window._purVerifiedRefsSet instanceof Set) window._purVerifiedRefsSet.clear();
    // Hide posting status bar & remove immutability lock
    if (typeof updatePostingStatusBar === 'function') updatePostingStatusBar(null);
    if (window.applyImmutabilityUI) window.applyImmutabilityUI('draft');
    // Close modal
    if (closeModalFlag) {
        const overlay = document.getElementById('success-modal-overlay');
        if (overlay) { overlay.classList.remove('visible'); setTimeout(() => overlay.remove(), 400); }
    }

    // Complete 100% reset of ALL form fields, rows, extra costs, and payments
    rows = [];
    rowIdCounter = 0;
    const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v; };
    setVal('hdr-customer', '');
    setVal('hdr-customer-search', '');
    setVal('hdr-description', '');
    setVal('inv-notes', '');
    setVal('quick-item-search', '');
    setVal('hdr-date', new Date().toISOString().split('T')[0]);
    ['discount-amt', 'discount-pct', 'tax-amt', 'tax-pct', 'addition-amt', 'addition-pct',
     't-labor', 't-labor-fc', 't-transport', 't-transport-fc', 't-additions-loc', 't-additions-fc',
     't-tax-loc', 't-tax-fc', 't-discount-loc', 't-discount-fc'].forEach(id => setVal(id, '0'));
    ['row-tot-transport', 'row-tot-labor', 'row-tot-additions', 'row-tot-tax', 'row-tot-discount'].forEach(id => {
        const tr = document.getElementById(id); if (tr) tr.style.display = 'none';
    });

    // Clear ALL payment sections (cash, credit, bank transfers, cheques)
    setVal('pay-cash-amount', '0');
    setVal('pay-cash-ref', '');
    setVal('pay-cash-note', '');
    setVal('pay-credit-amount', '0');
    setVal('pay-credit-due-date', '');
    const btList = document.getElementById('bank-transfers-list');
    if (btList) btList.innerHTML = '';
    const chList = document.getElementById('cheques-list');
    if (chList) chList.innerHTML = '';
    ['toggle-cash', 'toggle-bank', 'toggle-cheque'].forEach(id => document.getElementById(id)?.classList.remove('active'));
    ['pay-cash-section', 'pay-bank-section', 'pay-cheque-section'].forEach(id => {
        const sec = document.getElementById(id); if (sec) sec.style.display = 'none';
    });
    if (typeof initMultiPaymentSystem === 'function') initMultiPaymentSystem();

    onCustomerChange();

    // Reset currency to default System Currency and set exchange rate
    const currencySelect = document.getElementById('hdr-currency');
    let defaultCurrency = 'SDG';
    try {
        const cfg = JSON.parse(localStorage.getItem('erp_settings_v1') || '{}');
        if (cfg.currency) defaultCurrency = cfg.currency;
    } catch(e) {}

    if (currencySelect) {
        currencySelect.value = defaultCurrency;
        if (typeof handleCurrencyChange === 'function') handleCurrencyChange(defaultCurrency);
    }

    // Show the NEXT invoice number (peeked, not committed)
    const nextNo = peekNextInvoiceNumber(currentSaleType);
    if (document.getElementById('inv-number')) document.getElementById('inv-number').textContent = nextNo;
    if (document.getElementById('hdr-inv-no')) document.getElementById('hdr-inv-no').value = nextNo;

    renderGrid();
    recalcAll();
    if (typeof updatePaymentSectionsVisibility === 'function') updatePaymentSectionsVisibility();
    if (typeof recalcPaymentSummary === 'function') recalcPaymentSummary();
    if (typeof window.refreshPurchaseFinSeqBadge === 'function') window.refreshPurchaseFinSeqBadge();
    if (typeof updateActionButtonsVisibility === 'function') updateActionButtonsVisibility();
    if (window.renderDocumentUserBadge) {
        window.renderDocumentUserBadge('purchase-user-audit-container', {}, true);
    }
}

function onSuccessDone() {
    const overlay = document.getElementById('success-modal-overlay');
    if (overlay) { overlay.classList.remove('visible'); setTimeout(() => overlay.remove(), 400); }
    // Navigate back to purchase hub and refresh the transactions list
    if (typeof showPurchaseHub === 'function') {
        setTimeout(() => showPurchaseHub(), 500);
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
        showToast('⚠️ يرجى تحديد المورد أولاً لعرض سجله', 'warning');
        return;
    }
    
    const item = ITEMS.find(i => String(i.id) === String(row.itemId));
    const itemName = item ? item.name : 'صنف غير معروف';
    const custName = document.getElementById('hdr-customer-search').value || 'المورد';

    let historyKey = type === 'sales' ? 'erp_sales_invoices_v1' : 'erp_purchase_invoices_v1';
    let invoices = JSON.parse(localStorage.getItem(historyKey)) || [];
    
    // Filter invoices by this vendor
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
        tbodyHtml = `<tr><td colspan="5" style="text-align:center; color:#94a3b8; padding: 15px;">لا يوجد سجل أسعار سابق لهذا الصنف مع هذا المورد</td></tr>`;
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
                        <span style="color:var(--text-muted); font-size:0.85rem;">المورد:</span>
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
//  CUSTOM PRINT LOGIC
// ════════════════════════════════════════
function generatePrintArea(type) {
    let printArea = document.getElementById('print-area');
    if (!printArea) {
        printArea = document.createElement('div');
        printArea.id = 'print-area';
        document.body.appendChild(printArea);
    }
    
    // Group rows by warehouse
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
    const grandTotal = document.getElementById('t-grand-local')?.textContent || '0';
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
        const item = ITEMS.find(i => i.id === r.itemId);
        const itemName = item ? item.name : 'غير معروف';
        const calcs = getRowCalcs(r);
        html += `
            <tr>
                <td style="padding:8px; text-align:center;">${idx+1}</td>
                <td style="padding:8px;">${itemName}</td>
                <td style="padding:8px; text-align:center;">${r.selectedUnit || ''}</td>
                <td style="padding:8px; text-align:center;">${r.quantity}</td>
                <td style="padding:8px; text-align:center;">${fmtNum(r.price)}</td>
                <td style="padding:8px; text-align:center;">${fmtNum(calcs.total)}</td>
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
            const item = ITEMS.find(i => i.id === r.itemId);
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

//  PRINT LOGIC — uses InvoicePrinter engine
function printCurrentInvoice() {
    const WAREHOUSES_local = JSON.parse(localStorage.getItem('erp_warehouses_v1')) || WAREHOUSES;
    const whId   = document.getElementById('hdr-warehouse').value;
    const whObj  = WAREHOUSES_local.find(w => w.id === whId);

    // Build items array for the print engine
    const printItems = rows
        .filter(r => r.itemId)
        .map(r => {
            const item   = ITEMS.find(i => i.id === r.itemId);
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

    const subtotalVal = parseNum(document.getElementById('t-sub')?.textContent || '0');
    const discAmt     = parseNum(document.getElementById('discount-amt')?.value || '0');
    const taxAmt      = parseNum(document.getElementById('tax-amt')?.value      || '0');
    const addAmt      = parseNum(document.getElementById('addition-amt')?.value || '0');
    const laborVal    = parseNum(document.getElementById('t-labor')?.value      || '0');
    const transportVal= parseNum(document.getElementById('t-transport')?.value  || '0');
    const grandVal    = parseNum(document.getElementById('t-grand-local')?.textContent || '0');

    let printBankTransfers = [];
    document.querySelectorAll('#bank-transfers-list .payment-row-item').forEach(row => {
        const amount = parseNum(row.querySelector('.bt-amount-input')?.value);
        if(amount > 0) printBankTransfers.push({ amount });
    });
    
    let printCheques = [];
    document.querySelectorAll('#cheques-list .payment-row-item').forEach(row => {
        const amount = parseNum(row.querySelector('.ch-amount-input')?.value);
        if(amount > 0) printCheques.push({ amount });
    });

    const data = {
        type:          'purchase',
        typeLabel:     'فاتورة مشتريات',
        invoiceNo:     document.getElementById('hdr-inv-no').value,
        date:          document.getElementById('hdr-date').value,
        customerName:  document.getElementById('hdr-customer-search').value || 'مورد نقدي',
        currency:      getCurrency(),
        exchangeRate:  parseNum(document.getElementById('hdr-exchange-rate')?.value || '1'),
        systemExchangeRate: (typeof window.getExchangeRateForCurrency === 'function' ? window.getExchangeRateForCurrency('USD') : 1) || 1,
        paymentMethod: getPaymentMethodFromUI(),
        bankTransfers: printBankTransfers,
        cheques:       printCheques,
        warehouseName: whObj ? whObj.name : '—',
        notes:         document.getElementById('inv-notes').value || '',
        items:         printItems,
        subtotal:      subtotalVal,
        discountAmt:   discAmt,
        taxAmt:        taxAmt,
        additionAmt:   addAmt,
        laborCost:     laborVal,
        transportCost: transportVal,
        grandTotal:    grandVal
    };

    if (window.InvoicePrinter) {
        window.InvoicePrinter.print(data);
    } else {
        window.print();
    }
}

let priceHoldTimer = null;
window.startPriceHold = function(rowId) {
    priceHoldTimer = setTimeout(() => {
        showPriceHistory(rowId, 'purchase');
        priceHoldTimer = null;
    }, 1500); 
};
window.clearPriceHold = function() {
    if (priceHoldTimer) {
        clearTimeout(priceHoldTimer);
        priceHoldTimer = null;
    }
};

// ════════════════════════════════════════
//  MULTI-PAYMENT (HYBRID) SYSTEM FOR PURCHASES
// ════════════════════════════════════════

const DEFAULT_ERP_SAFES = [
    { id: 'safe-001', code: 'SAFE-01', name: 'الخزينة الرئيسية (نقدية المركز)', type: 'safe', currency: 'SDG', openingBalance: 0, currentBalance: 0, status: 'active' },
    { id: 'safe-002', code: 'SAFE-02', name: 'خزينة مبيعات الصالة (كاش)', type: 'safe', currency: 'SDG', openingBalance: 0, currentBalance: 0, status: 'active' },
    { id: 'safe-003', code: 'SAFE-03', name: 'صندوق العهد والمصروفات النثرية', type: 'safe', currency: 'SDG', openingBalance: 0, currentBalance: 0, status: 'active' },
    { id: 'safe-004', code: 'SAFE-04', name: 'خزينة فرع بحري', type: 'safe', currency: 'SDG', openingBalance: 0, currentBalance: 0, status: 'active' }
];

const DEFAULT_ERP_BANKS = [
    { id: 'bank-001', code: 'BNK-01', name: 'بنك الخرطوم (بنكك - Bankak)', accountNumber: '1234567', type: 'bank', currency: 'SDG', openingBalance: 0, currentBalance: 0, status: 'active' },
    { id: 'bank-002', code: 'BNK-02', name: 'بنك فيصل الإسلامي (فوري - Fawry)', accountNumber: '2345678', type: 'bank', currency: 'SDG', openingBalance: 0, currentBalance: 0, status: 'active' },
    { id: 'bank-003', code: 'BNK-03', name: 'بنك أمدرمان الوطني (أوكاش - O-Cash)', accountNumber: '3456789', type: 'bank', currency: 'SDG', openingBalance: 0, currentBalance: 0, status: 'active' },
    { id: 'bank-004', code: 'BNK-04', name: 'بنك النيل (سريع)', accountNumber: '4567890', type: 'bank', currency: 'SDG', openingBalance: 0, currentBalance: 0, status: 'active' },
    { id: 'bank-005', code: 'BNK-05', name: 'بنك العمال الوطني', accountNumber: '5678901', type: 'bank', currency: 'SDG', openingBalance: 0, currentBalance: 0, status: 'active' },
    { id: 'bank-006', code: 'BNK-06', name: 'بنك البركة السوداني', accountNumber: '6789012', type: 'bank', currency: 'SDG', openingBalance: 0, currentBalance: 0, status: 'active' }
];

function getAvailableSafes() {
    try {
        const getTKey = window.getTenantKey || ((k) => k);
        const parseArr = (raw) => { try { const a = JSON.parse(raw || '[]'); return Array.isArray(a) ? a.filter(s => s && !s.deleted) : []; } catch(_) { return []; } };
        let safes = parseArr(localStorage.getItem(getTKey('erp_safes_v1')));
        if (safes.length === 0 && Array.isArray(window._PRELOADED_SAFES) && window._PRELOADED_SAFES.length > 0) {
            safes = window._PRELOADED_SAFES.filter(s => s && !s.deleted);
        }
        if (safes.length === 0) safes = parseArr(localStorage.getItem('erp_safes_v1'));
        if (window.MagaieesPermissions && typeof window.MagaieesPermissions.filterEntitiesByClearance === 'function') {
            safes = window.MagaieesPermissions.filterEntitiesByClearance(safes);
        }
        if (safes.length > 0) return safes;
    } catch(e) {}
    const isT12Safe = (typeof window.getTenantPrefix === 'function' && window.getTenantPrefix() === 'tenant_12_');
    let fallback = isT12Safe ? DEFAULT_ERP_SAFES : [];
    if (window.MagaieesPermissions && typeof window.MagaieesPermissions.filterEntitiesByClearance === 'function') {
        fallback = window.MagaieesPermissions.filterEntitiesByClearance(fallback);
    }
    return fallback;
}

function getAvailableBanks() {
    try {
        const getTKey = window.getTenantKey || ((k) => k);
        const parseArr = (raw) => { try { const a = JSON.parse(raw || '[]'); return Array.isArray(a) ? a.filter(b => b && !b.deleted) : []; } catch(_) { return []; } };
        let banks = parseArr(localStorage.getItem(getTKey('erp_banks_v1')));
        if (banks.length === 0 && Array.isArray(window._PRELOADED_BANKS) && window._PRELOADED_BANKS.length > 0) {
            banks = window._PRELOADED_BANKS.filter(b => b && !b.deleted);
        }
        if (banks.length === 0) banks = parseArr(localStorage.getItem('erp_banks_v1'));
        if (window.MagaieesPermissions && typeof window.MagaieesPermissions.filterEntitiesByClearance === 'function') {
            banks = window.MagaieesPermissions.filterEntitiesByClearance(banks);
        }
        if (banks.length > 0) return banks;
    } catch(e) {}
    const isT12Bank = (typeof window.getTenantPrefix === 'function' && window.getTenantPrefix() === 'tenant_12_');
    let fallback = isT12Bank ? DEFAULT_ERP_BANKS : [];
    if (window.MagaieesPermissions && typeof window.MagaieesPermissions.filterEntitiesByClearance === 'function') {
        fallback = window.MagaieesPermissions.filterEntitiesByClearance(fallback);
    }
    return fallback;
}

window.hydratePurchaseBanksFromServer = function() {
    if (window._purBanksHydrating) return;
    window._purBanksHydrating = true;
    const _purBankReq = (typeof window.__mgFetchMasterDataShared === 'function')
        ? window.__mgFetchMasterDataShared(false)
        : fetch('api/get_master_data.php', { credentials: 'same-origin' }).then(r => r.ok ? r.json() : null);
    Promise.resolve(_purBankReq).then(res => {
        window._purBanksHydrating = false;
        const list = (res && Array.isArray(res.banks)) ? res.banks : (res && res.data && Array.isArray(res.data.banks) ? res.data.banks : []);
        const valid = list.filter(b => b && !b.deleted);
        if (valid.length > 0) {
            window._PRELOADED_BANKS = valid;
            try {
                const getTKey = window.getTenantKey || ((k) => k);
                const s = JSON.stringify(valid);
                localStorage.setItem(getTKey('erp_banks_v1'), s);
                localStorage.setItem('erp_banks_v1', s);
            } catch(_) {}
            populatePaymentAccounts();
            const freshBanks = getAvailableBanks();
            if (freshBanks.length > 0) {
                const opts = freshBanks.map(b => `<option value="${b.id || b.code}">🏦 ${b.name}</option>`).join('');
                document.querySelectorAll('.bt-bank-select, .ch-bank-select, .cq-bank-select').forEach(sel => {
                    if (!sel.value || sel.options.length <= 1) sel.innerHTML = opts;
                });
            }
        }
    }).catch(() => { window._purBanksHydrating = false; });
};

function populatePaymentAccounts() {
    const select = document.getElementById('hdr-payment-account');
    if (!select) return;
    const currentVal = select.value;
    select.innerHTML = '';
    
    const safes = getAvailableSafes();
    const banks = getAvailableBanks();
    
    if (safes.length > 0) {
        const optGroupSafes = document.createElement('optgroup');
        optGroupSafes.label = '💰 الخزن والصناديق النقدية';
        safes.forEach(s => {
            const o = document.createElement('option');
            o.value = s.id || s.code; 
            o.textContent = `💰 ${s.name}`;
            optGroupSafes.appendChild(o);
        });
        select.appendChild(optGroupSafes);
    }
    
    if (banks.length > 0) {
        const optGroupBanks = document.createElement('optgroup');
        optGroupBanks.label = '🏦 الحسابات البنكية';
        banks.forEach(b => {
            const o = document.createElement('option');
            o.value = b.id || b.code; 
            o.textContent = `🏦 ${b.name}`;
            optGroupBanks.appendChild(o);
        });
        select.appendChild(optGroupBanks);
    }
    
    if (currentVal && Array.from(select.options).some(o => o.value === currentVal)) {
        select.value = currentVal;
    } else if (safes.length > 0) {
        select.value = safes[0].id || safes[0].code;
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
        
        // Reset toggle buttons active states (none active by default)
        document.getElementById('toggle-cash').classList.remove('active');
        document.getElementById('toggle-credit').classList.remove('active');
        document.getElementById('toggle-bank').classList.remove('active');
        document.getElementById('toggle-cheque').classList.remove('active');
        
        // Reset inputs
        document.getElementById('pay-cash-amount').value = '0';
        document.getElementById('pay-credit-amount').value = '0';
        document.getElementById('bank-transfers-list').innerHTML = '';
        document.getElementById('cheques-list').innerHTML = '';
        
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
    
    const isActive = btn.classList.contains('active');
    
    // Toggle active state class (preserve entered rows on hide so user never loses payment data)
    if (isActive) {
        btn.classList.remove('active');
    } else {
        btn.classList.add('active');
    }
    
    updatePaymentSectionsVisibility();
    recalcPaymentSummary();
}

function updatePaymentSectionsVisibility() {
    const cashBtn = document.getElementById('toggle-cash');
    const bankBtn = document.getElementById('toggle-bank');
    const chequeBtn = document.getElementById('toggle-cheque');
    const cashActive = cashBtn ? cashBtn.classList.contains('active') : false;
    const bankActive = bankBtn ? bankBtn.classList.contains('active') : false;
    const chequeActive = chequeBtn ? chequeBtn.classList.contains('active') : false;
    
    // Force credit toggle to be active
    const creditBtn = document.getElementById('toggle-credit');
    if (creditBtn) creditBtn.classList.add('active');
    
    const payPanel = document.getElementById('payment-panel');
    if (payPanel && (cashActive || bankActive || chequeActive)) {
        payPanel.style.display = 'block';
    }
    const secCash = document.getElementById('pay-cash-section');
    const secCredit = document.getElementById('pay-credit-section');
    const secBank = document.getElementById('pay-bank-section');
    const secCheque = document.getElementById('pay-cheque-section');
    if (secCash) secCash.style.display = cashActive ? 'flex' : 'none';
    if (secCredit) secCredit.style.display = 'flex';
    if (secBank) secBank.style.display = bankActive ? 'flex' : 'none';
    if (secCheque) secCheque.style.display = chequeActive ? 'flex' : 'none';

    // Auto-add first row if empty when section becomes active
    if (bankActive) {
        const btList = document.getElementById('bank-transfers-list');
        if (btList && !btList.querySelector('.payment-row-item')) {
            addBankTransferRow();
        }
    }
    if (chequeActive) {
        const chList = document.getElementById('cheques-list');
        if (chList && !chList.querySelector('.payment-row-item')) {
            addChequeRow();
        }
    }

    // The payment details panel is shown if cash, bank, cheque, or credit toggle was triggered
    const hasActive = cashActive || bankActive || chequeActive || (creditBtn && creditBtn.classList.contains('active'));
    const layout = document.getElementById('payment-layout');
    if (layout) {
        layout.style.display = hasActive ? 'flex' : 'none';
    }

    // Toggle show-totals with smooth animation
    const totalsCard = document.querySelector('.payment-summary-card');
    if (totalsCard) {
        if (hasActive) {
            totalsCard.classList.add('show-totals');
        } else {
            totalsCard.classList.remove('show-totals');
        }
    }
}

const OFFICIAL_SUDAN_BANKS_16 = [
    { code: '040', name: 'بنك الخرطوم' }, { code: '240', name: 'بنك أم درمان الوطني' },
    { code: '02',  name: 'بنك فيصل الإسلامي' }, { code: '150', name: 'بنك النيل الأزرق المشرق' },
    { code: '140', name: 'البنك الإسلامي السوداني' }, { code: 'SAH', name: 'بنك النيل' },
    { code: '222', name: 'بنك المزارع التجاري' }, { code: '110', name: 'البنك الفرنسي السوداني' },
    { code: '03',  name: 'البنك الزراعي السوداني' }, { code: '180', name: 'بنك السلام السوداني' },
    { code: '070', name: 'بنك البركة السوداني' }, { code: '090', name: 'بنك الثروة الحيوانية' },
    { code: '120', name: 'بنك العمال الوطني' }, { code: '160', name: 'البنك العقاري التجاري' },
    { code: '130', name: 'بنك التنمية الصناعية' }, { code: '170', name: 'بنك المال المتحد' }
];
function getSudanBanksCatalog() {
    if (Array.isArray(window.SUDAN_BANKS_DIRECTORY) && window.SUDAN_BANKS_DIRECTORY.length >= 16) return window.SUDAN_BANKS_DIRECTORY;
    try { const s = JSON.parse(localStorage.getItem('erp_sudan_banks_directory_v1') || '[]'); if (Array.isArray(s) && s.length >= 16) return s; } catch(_) {}
    return OFFICIAL_SUDAN_BANKS_16;
}
function _normBankName(s) {
    return String(s || '').replace(/^🏦\s*/, '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/\s+/g, ' ').trim();
}
function buildSudanBankOptionsHtml(existingData) {
    const userBanks = getAvailableBanks();
    const seen = new Set();
    const list = [];
    userBanks.forEach(ub => { const k = _normBankName(ub.name); if (k && !seen.has(k)) { seen.add(k); list.push(ub.name); } });
    let exName = existingData ? (existingData.bankName || '') : '';
    if (!exName && existingData && (existingData.bankAccountId || existingData.bankId)) {
        const hit = userBanks.find(b => String(b.id || b.code) === String(existingData.bankAccountId || existingData.bankId));
        if (hit) exName = hit.name;
    }
    const exNorm = _normBankName(exName);
    return list.map(name => {
        const sel = (exNorm && (_normBankName(name) === exNorm || exNorm.includes(_normBankName(name)))) ? 'selected' : '';
        return `<option value="${name}" ${sel}>🏦 ${name}</option>`;
    }).join('');
}
function buildBranchOptionsForBank(selectedBankName, existingData) {
    const userBanks = getAvailableBanks();
    const selNorm = _normBankName(selectedBankName);
    const matching = userBanks.filter(b => {
        const bn = _normBankName(b.bankName || b.name);
        const sn = _normBankName(b.name);
        return selNorm && ((bn && (bn === selNorm || bn.includes(selNorm) || selNorm.includes(bn))) || (sn && (sn === selNorm || sn.includes(selNorm))));
    });
    if (matching.length === 0) return '<option value="" data-branch="">-- الفرع (غير مسجل) --</option>';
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
window.syncPaymentRowBranches = function(bankSelectEl) {
    const row = bankSelectEl ? bankSelectEl.closest('.payment-row-item') : null;
    if (!row) return;
    const branchSel = row.querySelector('.bt-branch-select, .ch-branch-select');
    if (branchSel) branchSel.innerHTML = buildBranchOptionsForBank(bankSelectEl.value, null);
};

function buildMyRegisteredBankAccountsOptionsHtml(existingData) {
    const userBanks = getAvailableBanks();
    const exAccId = existingData ? String(existingData.bankAccountId || existingData.bankId || '') : '';
    const exName = existingData ? _normBankName(existingData.bankName || '') : '';
    if (userBanks.length > 0) {
        return userBanks.map((b, idx) => {
            const val = b.id || b.code || '';
            const br = (b.branch || '').trim();
            const accNo = (b.glAccount || b.accountNumber || '').trim();
            const shortLbl = (b.shortName && b.shortName.trim())
                ? b.shortName.trim()
                : ((b.name || b.bankName || 'بنك') + (br ? (' - ' + br) : '') + (accNo ? (' (' + accNo + ')') : ''));
            const isSel = (exAccId && String(val) === exAccId) || (exName && _normBankName(b.name || b.bankName) === exName) || (!exAccId && !exName && idx === 0);
            return `<option value="${val}" data-branch="${br}" data-bank-name="${b.bankName || b.name || ''}" ${isSel ? 'selected' : ''}>🏦 ${shortLbl}</option>`;
        }).join('');
    }
    return getSudanBanksCatalog().map((cb, idx) => {
        const isSel = (exName && _normBankName(cb.name) === exName) || (!exName && idx === 0);
        return `<option value="${cb.name}" data-branch="" data-bank-name="${cb.name}" ${isSel ? 'selected' : ''}>🏦 ${cb.name}</option>`;
    }).join('');
}

function addBankTransferRow(existingData = null) {
    const container = document.getElementById('bank-transfers-list');
    if (!container) return;
    
    const rowId = 'bt-row-' + Date.now() + '-' + Math.random().toString(36).substring(2,5);
    const banksHtml = buildMyRegisteredBankAccountsOptionsHtml(existingData);
    const cpBanksHtml = '<option value="">إلى بنك المستفيد (اختياري)</option>' + getSudanBanksCatalog().map(cb => {
        const sel = (existingData && existingData.counterpartyBank === cb.name) ? 'selected' : '';
        return `<option value="${cb.name}" ${sel}>🏛️ ${cb.name}</option>`;
    }).join('');
    
    const isFirst = !container.querySelector('.payment-row-item');
    const gridCols = '1.05fr 1.05fr 1.35fr 1.1fr 54px';
    const lblSty = 'font-size:0.75rem;font-weight:900;text-align:center;color:#38bdf8;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;';
    const headerHtml = isFirst ? `
        <div class="payment-row-headers" style="display: grid; grid-template-columns: ${gridCols}; gap: 8px; align-items: end; width: 100%; margin-bottom: 3px;">
            <div style="${lblSty}">تحويلة — المبلغ</div>
            <div style="${lblSty}">رقم التحويلة</div>
            <div style="${lblSty}">من حسابي (بنوكي) *</div>
            <div style="${lblSty}">إلى بنك المستفيد (اختياري)</div>
            <div></div>
        </div>` : '';

    const actionBtn = `<div style="display:flex;gap:4px;align-items:center;justify-content:center;">` +
        `<button type="button" onclick="addBankTransferRow()" style="background:rgba(6,182,212,0.18);border:1.5px solid #06b6d4;color:#06b6d4;border-radius:50%;width:24px;height:24px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.95rem;font-weight:900;padding:0;" title="إضافة تحويلة">+</button>` +
        `<button type="button" onclick="window.removePurchasePaymentRow('${rowId}','bank')" style="background:rgba(239,68,68,0.22);border:1.5px solid #ff3b3b;color:#fecaca;border-radius:50%;width:24px;height:24px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.95rem;font-weight:900;padding:0;" title="حذف هذه التحويلة">×</button>` +
        `</div>`;

    const inputStyle = "background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(6, 182, 212, 0.4); border-radius: 7px; text-align: center; font-size: 0.82rem; font-weight: 800; color: #e2e8f0; height: 42px; outline: none; padding: 0 6px; width: 100%; min-width: 0; box-sizing: border-box; transition: all 0.2s ease;";
    const amountStyle = "background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(6, 182, 212, 0.5); border-radius: 7px; text-align: center; font-size: 1.28rem; font-weight: 900; color: #fff; height: 42px; outline: none; padding: 0 6px; font-family: 'Tajawal', sans-serif; width: 100%; min-width: 0; box-sizing: border-box; transition: all 0.2s ease;";
    const noteStyle = "background: rgba(15, 23, 42, 0.65); border: 1px dashed rgba(6, 182, 212, 0.4); border-radius: 6px; text-align: right; font-size: 0.8rem; font-weight: 700; color: #e2e8f0; height: 32px; outline: none; padding: 0 10px; width: 100%; box-sizing: border-box;";

    const rowHtml = `${headerHtml}
        <div class="payment-row-item" id="${rowId}" style="display: flex; flex-direction: column; gap: 4px; width: 100%; margin-bottom: 6px;">
            <div class="pay-top-grid" style="display: grid; grid-template-columns: ${gridCols}; gap: 8px; align-items: center; width: 100%;">
                <input type="number" class="v-input ctrl-input bt-amount-input dynamic-focus-input dynamic-focus-amount" value="${existingData ? Math.round(parseFloat(existingData.amount)) : ''}" step="1" oninput="onPaymentAmountInput()" placeholder="المبلغ" style="${amountStyle}">
                <input type="text" maxlength="20" class="v-input ctrl-input bt-ref-input dynamic-focus-input dynamic-focus-number" value="${existingData?.reference || existingData?.transferNo || existingData?.chequeNo || ''}" placeholder="رقم التحويلة" style="${amountStyle}">
                <select class="v-input ctrl-input bt-bank-select" title="من حسابي البنكي المسجل (إلزامي)" style="${inputStyle}">
                    ${banksHtml}
                </select>
                <select class="v-input ctrl-input bt-cp-bank-select" title="إلى بنك المستفيد (اختياري)" style="${inputStyle}">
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
    const banksHtml = buildMyRegisteredBankAccountsOptionsHtml(existingData);
    const cpBanksHtml = '<option value="">إلى بنك المستفيد (اختياري)</option>' + getSudanBanksCatalog().map(cb => {
        const sel = (existingData && existingData.counterpartyBank === cb.name) ? 'selected' : '';
        return `<option value="${cb.name}" ${sel}>🏛️ ${cb.name}</option>`;
    }).join('');

    const isFirst = !container.querySelector('.payment-row-item');
    const gridCols = '1.05fr 1.05fr 1.35fr 1.1fr 54px';
    const lblSty = 'font-size:0.75rem;font-weight:900;text-align:center;color:#c084fc;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;';
    const headerHtml = isFirst ? `
        <div class="payment-row-headers" style="display: grid; grid-template-columns: ${gridCols}; gap: 8px; align-items: end; width: 100%; margin-bottom: 3px;">
            <div style="${lblSty}">شيك — المبلغ</div>
            <div style="${lblSty}">رقم الشيك</div>
            <div style="${lblSty}">من حسابي (بنوكي) *</div>
            <div style="${lblSty}">إلى بنك المستفيد (اختياري)</div>
            <div></div>
        </div>` : '';

    const actionBtn = `<div style="display:flex;gap:4px;align-items:center;justify-content:center;">` +
        `<button type="button" onclick="addChequeRow()" style="background:rgba(168,85,247,0.18);border:1.5px solid #a855f7;color:#a855f7;border-radius:50%;width:24px;height:24px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.95rem;font-weight:900;padding:0;" title="إضافة شيك">+</button>` +
        `<button type="button" onclick="window.removePurchasePaymentRow('${rowId}','cheque')" style="background:rgba(239,68,68,0.22);border:1.5px solid #ff3b3b;color:#fecaca;border-radius:50%;width:24px;height:24px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.95rem;font-weight:900;padding:0;" title="حذف هذا الشيك">×</button>` +
        `</div>`;

    const inputStyle = "background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(168, 85, 247, 0.4); border-radius: 7px; text-align: center; font-size: 0.82rem; font-weight: 800; color: #e2e8f0; height: 42px; outline: none; padding: 0 6px; width: 100%; min-width: 0; box-sizing: border-box; transition: all 0.2s ease;";
    const amountStyle = "background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(168, 85, 247, 0.5); border-radius: 7px; text-align: center; font-size: 1.28rem; font-weight: 900; color: #fff; height: 42px; outline: none; padding: 0 6px; font-family: 'Tajawal', sans-serif; width: 100%; min-width: 0; box-sizing: border-box; transition: all 0.2s ease;";
    const subStyle = "background: rgba(15, 23, 42, 0.65); border: 1px dashed rgba(168, 85, 247, 0.45); border-radius: 6px; font-size: 0.8rem; font-weight: 800; color: #e2e8f0; height: 32px; outline: none; padding: 0 8px; width: 100%; min-width: 0; box-sizing: border-box;";

    const rowHtml = `${headerHtml}
        <div class="payment-row-item" id="${rowId}" style="display: flex; flex-direction: column; gap: 5px; width: 100%; margin-bottom: 6px;">
            <div class="pay-top-grid" style="display: grid; grid-template-columns: ${gridCols}; gap: 8px; align-items: center; width: 100%;">
                <input type="number" class="v-input ctrl-input ch-amount-input dynamic-focus-input dynamic-focus-amount" value="${existingData ? Math.round(parseFloat(existingData.amount)) : ''}" step="1" oninput="onPaymentAmountInput()" placeholder="المبلغ" style="${amountStyle}">
                <input type="text" maxlength="20" class="v-input ctrl-input ch-no-input dynamic-focus-input dynamic-focus-number" value="${existingData?.chequeNo || ''}" placeholder="رقم الشيك" style="${amountStyle}">
                <select class="v-input ctrl-input ch-bank-select" title="من حسابي البنكي المسجل (إلزامي)" style="${inputStyle}">
                    ${banksHtml}
                </select>
                <select class="v-input ctrl-input ch-cp-bank-select" title="إلى بنك المستفيد (اختياري)" style="${inputStyle}">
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

    if (!existingData) {
        onPaymentAmountInput();
    }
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
    const grand = parseNum(document.getElementById('t-grand-local')?.textContent || 0);
    
    // Show/hide payment panel — NEVER destroy entered transfers/cheques/cash on recalc or error
    const paymentPanel = document.getElementById('payment-panel');
    if (paymentPanel) {
        const hasEnteredPayRows =
            (document.querySelectorAll('#bank-transfers-list .payment-row-item').length > 0 && Array.from(document.querySelectorAll('#bank-transfers-list input')).some(i => String(i.value || '').trim() !== '')) ||
            (document.querySelectorAll('#cheques-list .payment-row-item').length > 0 && Array.from(document.querySelectorAll('#cheques-list input')).some(i => String(i.value || '').trim() !== '')) ||
            parseNum(document.getElementById('pay-cash-amount')?.value || 0) > 0;
        if ((grand > 0.01 || hasEnteredPayRows) && currentSaleType !== 'proforma') {
            paymentPanel.style.display = 'block';
        } else {
            paymentPanel.style.display = 'none';
            updatePaymentSectionsVisibility();
        }
    }
    
    const cashActive = document.getElementById('toggle-cash').classList.contains('active');
    const creditActive = document.getElementById('toggle-credit').classList.contains('active');
    const bankActive = document.getElementById('toggle-bank').classList.contains('active');
    const chequeActive = document.getElementById('toggle-cheque').classList.contains('active');
    
    const cashAmt = cashActive ? parseNum(document.getElementById('pay-cash-amount').value) : 0;
    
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
    const creditAmt = Math.max(0, grand - (cashAmt + transfersSum + chequesSum));
    const creditInput = document.getElementById('pay-credit-amount');
    if (creditInput) {
        creditInput.value = Math.round(creditAmt);
        if (typeof window.autoFitSingleInput === 'function') window.autoFitSingleInput(creditInput);
    }
    
    // Collapse credit section if it becomes zero, showing it again if > 0
    const creditSection = document.getElementById('pay-credit-section');
    if (creditSection) {
        if (creditAmt <= 0.005) {
            creditSection.classList.add('collapsed');
        } else {
            creditSection.classList.remove('collapsed');
        }
    }
    
    const totalPaid = cashAmt + creditAmt + transfersSum + chequesSum;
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

    const enteredPayments = cashAmt + transfersSum + chequesSum;
    const isOverpaid = (enteredPayments > grand + 0.01);
    const surplusAmt = isOverpaid ? (enteredPayments - grand) : 0;
    
    const paidIndicator = document.getElementById('payment-paid-indicator');
    const totalIndicator = document.getElementById('payment-total-indicator');
    const remainingIndicator = document.getElementById('payment-remaining-indicator');
    
    if (paidIndicator) paidIndicator.textContent = `${fmtNum(enteredPayments)} ${cur}`;
    if (totalIndicator) totalIndicator.textContent = `${fmtNum(grand)} ${cur}`;
    if (remainingIndicator) {
        if (isOverpaid) {
            remainingIndicator.textContent = `+${fmtNum(surplusAmt)} ${cur} (فائض)`;
            remainingIndicator.style.color = '#34d399'; // Emerald green
        } else if (Math.abs(remaining) > 0.05) {
            remainingIndicator.textContent = `${fmtNum(remaining)} ${cur}`;
            remainingIndicator.style.color = '#f87171'; // Red
        } else {
            remainingIndicator.textContent = `${fmtNum(remaining)} ${cur}`;
            remainingIndicator.style.color = '#34d399'; // Green
        }
    }

    // Update progress bars & status badge dynamically
    const totalPayments = Math.max(grand, enteredPayments + creditAmt);
    if (totalPayments > 0) {
        const cashPct = (cashAmt / totalPayments) * 100;
        const bankPct = (transfersSum / totalPayments) * 100;
        const chequePct = (chequesSum / totalPayments) * 100;
        const creditPct = (creditAmt / totalPayments) * 100;
        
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
                statusBadge.textContent = '🌟 فائض سداد (رصيد للمنشأة)';
                statusBadge.style.background = 'rgba(16, 185, 129, 0.2)';
                statusBadge.style.color = '#34d399';
                statusBadge.style.boxShadow = '0 0 10px rgba(16, 185, 129, 0.3)';
            } else if (creditAmt <= 0.01) {
                // Play sound if transitioned to fully paid
                if (statusBadge.dataset.status !== 'fully-paid') {
                    if (typeof PlaySound !== 'undefined') PlaySound.success();
                    statusBadge.dataset.status = 'fully-paid';
                }
                statusBadge.textContent = '💳 مدفوعة بالكامل';
                statusBadge.style.background = 'rgba(16, 185, 129, 0.15)';
                statusBadge.style.color = '#34d399';
                statusBadge.style.boxShadow = '0 0 10px rgba(16, 185, 129, 0.2)';
            } else if (cashAmt > 0 || transfersSum > 0 || chequesSum > 0) {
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

function autofillRemaining(type) {
    const grand = parseNum(document.getElementById('t-grand-local')?.textContent || 0);
    
    const cashActive = document.getElementById('toggle-cash').classList.contains('active');
    const bankActive = document.getElementById('toggle-bank').classList.contains('active');
    const chequeActive = document.getElementById('toggle-cheque').classList.contains('active');
    
    const cash = (cashActive && type !== 'cash') ? parseNum(document.getElementById('pay-cash-amount')?.value || 0) : 0;
    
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
    
    const currentTotalPaidExceptTarget = cash + transfersSum + chequesSum;
    const remainingToFill = grand - currentTotalPaidExceptTarget;
    
    if (type === 'cash') {
        document.getElementById('pay-cash-amount').value = Math.round(Math.max(0, remainingToFill));
    } else if (type === 'bank') {
        const firstAmtInput = document.querySelector('#bank-transfers-list .bt-amount-input');
        if (firstAmtInput) {
            firstAmtInput.value = Math.round(Math.max(0, remainingToFill));
        }
    } else if (type === 'cheque') {
        const firstAmtInput = document.querySelector('#cheques-list .ch-amount-input');
        if (firstAmtInput) {
            firstAmtInput.value = Math.round(Math.max(0, remainingToFill));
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
        return 'cash';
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

function previewCurrentPromissoryNote() {
    const custSearch = document.getElementById('hdr-customer-search').value;
    const creditAmt = parseNum(document.getElementById('pay-credit-amount').value);
    if (creditAmt <= 0) {
        showToast('⚠️ الرجاء إدخال مبلغ آجل أولاً لمعاينة سند إقرار الدين', 'warning');
        return;
    }
    
    const cashActive = document.getElementById('toggle-cash').classList.contains('active');
    const bankActive = document.getElementById('toggle-bank').classList.contains('active');
    const chequeActive = document.getElementById('toggle-cheque').classList.contains('active');
    
    const cashAmt = cashActive ? parseNum(document.getElementById('pay-cash-amount').value) : 0;
    
    let bankTransfers = [];
    if (bankActive) {
        document.querySelectorAll('#bank-transfers-list .payment-row-item').forEach(row => {
            const amountEl = row.querySelector('.bt-amount-input');
            const amount = amountEl ? parseNum(amountEl.value) : 0;
            if (amount > 0) {
                bankTransfers.push({ amount });
            }
        });
    }
    
    let cheques = [];
    if (chequeActive) {
        document.querySelectorAll('#cheques-list .payment-row-item').forEach(row => {
            const amountEl = row.querySelector('.ch-amount-input');
            const amount = amountEl ? parseNum(amountEl.value) : 0;
            if (amount > 0) {
                cheques.push({ amount });
            }
        });
    }
    
    const tempInv = {
        invoiceNo: document.getElementById('hdr-inv-no').value,
        date: document.getElementById('hdr-date').value,
        dueDate: document.getElementById('pay-credit-due-date').value,
        customerName: custSearch || 'المورد',
        currency: getCurrency(),
        creditAmount: creditAmt,
        cashAmount: cashAmt,
        bankTransfers: bankTransfers,
        cheques: cheques,
        grandTotal: parseNum(document.getElementById('t-grand-local').textContent)
    };
    
    if (window.InvoicePrinter && typeof window.InvoicePrinter.printPromissoryNote === 'function') {
        window.InvoicePrinter.printPromissoryNote(tempInv);
    }
}

function printCurrentPromissoryNote(invNo) {
    const str = localStorage.getItem('erp_pur_' + invNo) || localStorage.getItem('erp_draft_' + invNo);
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

function loadPaymentDataIntoUI(data) {
    try {
        initMultiPaymentSystem(); // Clear first
        
        if (!data) return;
        
        const cashInput = document.getElementById('pay-cash-amount');
        const creditInput = document.getElementById('pay-credit-amount');
        
        // Check if hybrid/multipay fields exist
        if (data.paymentMethod === 'hybrid' || data.paymentMethod === 'multipay' || data.cashAmount !== undefined || data.creditAmount !== undefined) {
            const hasCash = (data.cashAmount && parseFloat(data.cashAmount) > 0);
            const hasCredit = (data.creditAmount && parseFloat(data.creditAmount) > 0);
            const hasBank = (data.bankTransfers && data.bankTransfers.length > 0);
            const hasCheque = (data.cheques && data.cheques.length > 0);
            
            if (hasCash) {
                document.getElementById('toggle-cash').classList.add('active');
                if (cashInput) cashInput.value = data.cashAmount;
                if (data.paymentAccountId) {
                    document.getElementById('hdr-payment-account').value = data.paymentAccountId;
                }
            }
            if (hasCredit) {
                document.getElementById('toggle-credit').classList.add('active');
                if (creditInput) creditInput.value = data.creditAmount;
                if (data.dueDate) {
                    document.getElementById('pay-credit-due-date').value = data.dueDate;
                }
            }
            if (hasBank) {
                document.getElementById('toggle-bank').classList.add('active');
                data.bankTransfers.forEach(bt => {
                    addBankTransferRow(bt);
                });
            }
            if (hasCheque) {
                document.getElementById('toggle-cheque').classList.add('active');
                data.cheques.forEach(ch => {
                    addChequeRow(ch);
                });
            }
        } else {
            // Legacy/fallback: standard cash, credit, bank, cheque
            if (data.paymentMethod === 'credit') {
                document.getElementById('toggle-credit').classList.add('active');
                if (creditInput) creditInput.value = data.grandTotal || data.totalAmount;
                if (data.dueDate) {
                    document.getElementById('pay-credit-due-date').value = data.dueDate;
                }
            } else if (data.paymentMethod === 'bank') {
                document.getElementById('toggle-bank').classList.add('active');
                addBankTransferRow({ bankAccountId: data.paymentAccount || data.paymentAccountId, reference: data.payDetail1, amount: data.grandTotal || data.totalAmount });
            } else if (data.paymentMethod === 'cheque') {
                document.getElementById('toggle-cheque').classList.add('active');
                addChequeRow({ chequeNo: data.payDetail1, bankName: data.payDetail2, dueDate: data.payDetail3 || data.date, amount: data.grandTotal || data.totalAmount });
            } else {
                // Default to cash
                document.getElementById('toggle-cash').classList.add('active');
                if (cashInput) cashInput.value = data.grandTotal || data.totalAmount;
                if (data.paymentAccount || data.paymentAccountId) {
                    document.getElementById('hdr-payment-account').value = data.paymentAccount || data.paymentAccountId;
                }
            }
        }
        
        updatePaymentSectionsVisibility();
        recalcPaymentSummary();
    } catch(e) {
        console.error("Error in loadPaymentDataIntoUI:", e);
    }
}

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
        input.value = Math.round(val);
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

// ═════════════════════════════════════════════════════════════════════
//  AI OCR INVOICE SCANNER & CFO ORDER DRAFT (المرحلة 3)
// ═════════════════════════════════════════════════════════════════════

let currentScannedOCRData = null;

function triggerInvoiceOCR() {
    const fileInput = document.getElementById('ocr-camera-input');
    if (fileInput) {
        fileInput.value = ''; // Reset
        fileInput.click();
    }
}

function handleOCRFileSelect(event) {
    const file = event.target.files && event.target.files[0];
    if (!file) return;

    const overlay = document.getElementById('ocr-loading-overlay');
    if (overlay) overlay.style.display = 'flex';

    const reader = new FileReader();
    reader.onload = function(e) {
        const base64Image = e.target.result;
        
        const knownItems = (typeof ITEMS !== 'undefined' && Array.isArray(ITEMS)) 
            ? ITEMS.map(i => i.name).filter(Boolean).slice(0, 50) 
            : [];

        fetch('api/ocr-invoice.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                image: base64Image,
                known_items: knownItems
            })
        })
        .then(res => res.json())
        .then(resData => {
            if (overlay) overlay.style.display = 'none';

            if (resData.success && resData.data) {
                currentScannedOCRData = resData.data;
                renderOCRReviewModal(resData.data, base64Image);
            } else {
                if (resData.is_mock_fallback) {
                    showToast('⚠️ تنبيه: ' + resData.error, 'warning', 4000);
                    offerMockOCRDemo(base64Image);
                } else {
                    showToast('❌ خطأ في قراءة الفاتورة: ' + (resData.error || 'تعذر القراءة'), 'danger', 4000);
                }
            }
        })
        .catch(err => {
            console.error("OCR Fetch Error:", err);
            if (overlay) overlay.style.display = 'none';
            showToast('❌ تعذر الاتصال بخدمة فحص الفواتير', 'danger', 3000);
        });
    };
    reader.readAsDataURL(file);
}

function offerMockOCRDemo(base64Image) {
    const demoData = {
        supplier_name: "شركة السجانة لمواد البناء المحدودة",
        invoice_number: "INV-" + Math.floor(1000 + Math.random() * 9000),
        invoice_date: new Date().toISOString().split('T')[0],
        currency: "SDG",
        items: [
            { name: (ITEMS[0] ? ITEMS[0].name : "حديد 4 لينيا أباذر"), quantity: 10, price: 45000, total: 450000 },
            { name: (ITEMS[1] ? ITEMS[1].name : "أسمنت بربر 50 كجم"), quantity: 50, price: 12000, total: 600000 }
        ],
        total_amount: 1050000,
        paid_amount: 0
    };
    currentScannedOCRData = demoData;
    renderOCRReviewModal(demoData, base64Image);
}

function renderOCRReviewModal(data, base64Image) {
    const modal = document.getElementById('ocr-review-modal');
    const body = document.getElementById('ocr-modal-body');
    if (!modal || !body) return;

    let itemsTableRows = '';
    const rawItems = Array.isArray(data.items) ? data.items : [];

    rawItems.forEach((item, idx) => {
        let bestMatchId = '';
        if (typeof ITEMS !== 'undefined' && Array.isArray(ITEMS)) {
            const found = ITEMS.find(i => i.name && (i.name.includes(item.name) || item.name.includes(i.name)));
            if (found) bestMatchId = found.id;
        }

        let optionsHtml = '<option value="">-- حدد الصنف المطابق من النظام --</option>';
        if (typeof ITEMS !== 'undefined' && Array.isArray(ITEMS)) {
            ITEMS.forEach(it => {
                const sel = (String(it.id) === String(bestMatchId)) ? 'selected' : '';
                optionsHtml += `<option value="${it.id}" ${sel}>${it.name}</option>`;
            });
        }

        itemsTableRows += `
        <tr style="border-bottom:1px solid rgba(255,255,255,0.06);">
            <td style="padding:8px 6px;">
                <input type="text" id="ocr-name-${idx}" value="${item.name || ''}" class="v-input ctrl-input" style="width:100%; font-size:0.85rem;" placeholder="اسم الصنف">
            </td>
            <td style="padding:8px 6px;">
                <select id="ocr-item-match-${idx}" class="v-input ctrl-input" style="width:100%; font-size:0.85rem;">
                    ${optionsHtml}
                </select>
            </td>
            <td style="padding:8px 6px; width:90px;">
                <input type="number" step="any" id="ocr-qty-${idx}" value="${item.quantity || 1}" class="v-input ctrl-input" style="width:100%; text-align:center; font-weight:bold; font-size:0.9rem;" oninput="recalcOCRRow(${idx})">
            </td>
            <td style="padding:8px 6px; width:110px;">
                <input type="number" step="any" id="ocr-price-${idx}" value="${item.price || 0}" class="v-input ctrl-input" style="width:100%; text-align:center; font-weight:bold; font-size:0.9rem; color:#34d399;" oninput="recalcOCRRow(${idx})">
            </td>
            <td style="padding:8px 6px; width:120px; text-align:center; font-weight:bold; color:#38bdf8;" id="ocr-total-${idx}">
                ${((parseNum(item.quantity || 1) * parseNum(item.price || 0))).toLocaleString()}
            </td>
            <td style="padding:8px 4px; text-align:center; width:40px;">
                <button type="button" onclick="deleteOCRRow(${idx})" style="background:transparent; border:none; color:#f87171; cursor:pointer; font-size:1.1rem;" title="حذف">🗑️</button>
            </td>
        </tr>`;
    });

    body.innerHTML = `
    <div style="display:flex; gap:16px; flex-wrap:wrap;">
        <div style="flex:1; min-width:240px; max-width:300px; background:rgba(0,0,0,0.3); border:1px solid rgba(255,255,255,0.1); border-radius:10px; padding:10px; display:flex; flex-direction:column; align-items:center;">
            <div style="font-size:0.8rem; color:#94a3b8; margin-bottom:8px; font-weight:bold;">🖼️ صورة الفاتورة الممسوحة:</div>
            <img src="${base64Image}" style="max-width:100%; max-height:220px; border-radius:6px; object-fit:contain; box-shadow:0 4px 10px rgba(0,0,0,0.5);">
            <div style="margin-top:10px; font-size:0.75rem; color:#34d399; text-align:center;">✓ تم التعرف بنجاح عبر الرؤية الحاسوبية</div>
        </div>

        <div style="flex:2; min-width:300px; display:grid; grid-template-columns:1fr 1fr; gap:12px; align-content:start;">
            <div>
                <label style="display:block; font-size:0.8rem; color:#94a3b8; margin-bottom:4px;">👤 المورد المستخرج:</label>
                <input type="text" id="ocr-supplier-name" value="${data.supplier_name || ''}" class="v-input ctrl-input" style="width:100%; font-weight:bold; font-size:0.95rem;">
            </div>
            <div>
                <label style="display:block; font-size:0.8rem; color:#94a3b8; margin-bottom:4px;">📄 رقم الفاتورة الورقية:</label>
                <input type="text" id="ocr-invoice-no" value="${data.invoice_number || ''}" class="v-input ctrl-input" style="width:100%; font-size:0.95rem;">
            </div>
            <div>
                <label style="display:block; font-size:0.8rem; color:#94a3b8; margin-bottom:4px;">📅 تاريخ الفاتورة:</label>
                <input type="date" id="ocr-invoice-date" value="${data.invoice_date || new Date().toISOString().split('T')[0]}" class="v-input ctrl-input" style="width:100%; font-size:0.95rem;">
            </div>
            <div>
                <label style="display:block; font-size:0.8rem; color:#94a3b8; margin-bottom:4px;">💱 العملة المستخرجة:</label>
                <select id="ocr-invoice-currency" class="v-input ctrl-input" style="width:100%; font-size:0.95rem;">
                    <option value="SDG" ${data.currency === 'SDG' ? 'selected' : ''}>جنيه سوداني (SDG)</option>
                    <option value="USD" ${data.currency === 'USD' ? 'selected' : ''}>دولار أمريكي (USD)</option>
                </select>
            </div>
        </div>
    </div>

    <div style="margin-top:10px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
            <b style="color:#fff; font-size:0.95rem;">📦 أصناف الفاتورة المستخرجة (${rawItems.length}):</b>
            <button type="button" onclick="addBlankOCRRow()" style="background:rgba(56,189,248,0.15); border:1px solid #38bdf8; color:#38bdf8; padding:4px 10px; border-radius:6px; font-size:0.8rem; cursor:pointer; font-weight:bold;">+ إضافة سطر صنف</button>
        </div>
        <div style="overflow-x:auto; background:rgba(15,23,42,0.5); border:1px solid rgba(255,255,255,0.08); border-radius:8px;">
            <table style="width:100%; border-collapse:collapse; font-size:0.85rem;" id="ocr-items-table">
                <thead>
                    <tr style="background:rgba(255,255,255,0.05); color:#94a3b8; text-align:right;">
                        <th style="padding:8px 6px;">الصنف المكتوب</th>
                        <th style="padding:8px 6px;">المطابقة في النظام</th>
                        <th style="padding:8px 6px; text-align:center;">الكمية</th>
                        <th style="padding:8px 6px; text-align:center;">السعر</th>
                        <th style="padding:8px 6px; text-align:center;">الإجمالي</th>
                        <th style="padding:8px 4px; text-align:center;">حذف</th>
                    </tr>
                </thead>
                <tbody id="ocr-items-tbody">
                    ${itemsTableRows}
                </tbody>
            </table>
        </div>
    </div>
    `;

    modal.style.display = 'flex';
}

function recalcOCRRow(idx) {
    const qEl = document.getElementById(`ocr-qty-${idx}`);
    const pEl = document.getElementById(`ocr-price-${idx}`);
    const tEl = document.getElementById(`ocr-total-${idx}`);
    if (qEl && pEl && tEl) {
        const total = (parseNum(qEl.value) * parseNum(pEl.value));
        tEl.innerText = total.toLocaleString();
    }
}

function deleteOCRRow(idx) {
    const rowEl = document.getElementById(`ocr-name-${idx}`)?.closest('tr');
    if (rowEl) rowEl.remove();
}

function addBlankOCRRow() {
    const tbody = document.getElementById('ocr-items-tbody');
    if (!tbody) return;
    const newIdx = tbody.querySelectorAll('tr').length + Date.now();
    let optionsHtml = '<option value="">-- حدد الصنف المطابق من النظام --</option>';
    if (typeof ITEMS !== 'undefined' && Array.isArray(ITEMS)) {
        ITEMS.forEach(it => { optionsHtml += `<option value="${it.id}">${it.name}</option>`; });
    }
    const tr = document.createElement('tr');
    tr.style.borderBottom = '1px solid rgba(255,255,255,0.06)';
    tr.innerHTML = `
        <td style="padding:8px 6px;"><input type="text" id="ocr-name-${newIdx}" class="v-input ctrl-input" style="width:100%; font-size:0.85rem;" placeholder="اسم الصنف"></td>
        <td style="padding:8px 6px;"><select id="ocr-item-match-${newIdx}" class="v-input ctrl-input" style="width:100%; font-size:0.85rem;">${optionsHtml}</select></td>
        <td style="padding:8px 6px; width:90px;"><input type="number" step="any" id="ocr-qty-${newIdx}" value="1" class="v-input ctrl-input" style="width:100%; text-align:center; font-weight:bold; font-size:0.9rem;" oninput="recalcOCRRow(${newIdx})"></td>
        <td style="padding:8px 6px; width:110px;"><input type="number" step="any" id="ocr-price-${newIdx}" value="0" class="v-input ctrl-input" style="width:100%; text-align:center; font-weight:bold; font-size:0.9rem; color:#34d399;" oninput="recalcOCRRow(${newIdx})"></td>
        <td style="padding:8px 6px; width:120px; text-align:center; font-weight:bold; color:#38bdf8;" id="ocr-total-${newIdx}">0</td>
        <td style="padding:8px 4px; text-align:center; width:40px;"><button type="button" onclick="this.closest('tr').remove()" style="background:transparent; border:none; color:#f87171; cursor:pointer; font-size:1.1rem;">🗑️</button></td>
    `;
    tbody.appendChild(tr);
}

function closeOCRModal() {
    const modal = document.getElementById('ocr-review-modal');
    if (modal) modal.style.display = 'none';
}

function applyScannedInvoiceToGrid() {
    const modal = document.getElementById('ocr-review-modal');
    const tbody = document.getElementById('ocr-items-tbody');
    if (!tbody) return;

    if (typeof openPurchaseEditor === 'function') {
        openPurchaseEditor('direct');
    }

    const supNameInput = document.getElementById('ocr-supplier-name');
    if (supNameInput && supNameInput.value.trim()) {
        const supName = supNameInput.value.trim();
        const supInput = document.getElementById('hdr-customer-search') || document.getElementById('hdr-supplier-input');
        if (supInput) {
            supInput.value = supName;
            if (typeof selectSupplierByName === 'function') {
                selectSupplierByName(supName);
            }
        }
    }

    const dateInput = document.getElementById('ocr-invoice-date');
    if (dateInput && dateInput.value) {
        const hdrDate = document.getElementById('hdr-date');
        if (hdrDate) hdrDate.value = dateInput.value;
    }

    const curSelect = document.getElementById('ocr-invoice-currency');
    if (curSelect && curSelect.value) {
        const hdrCur = document.getElementById('hdr-currency');
        if (hdrCur && hdrCur.value !== curSelect.value) {
            hdrCur.value = curSelect.value;
            if (typeof handleCurrencyChange === 'function') handleCurrencyChange(hdrCur.value);
            else if (typeof onCurrencyChange === 'function') onCurrencyChange();
        }
    }

    const trs = tbody.querySelectorAll('tr');
    if (trs.length > 0) {
        rows = [];
        rowIdCounter = 0;

        trs.forEach(tr => {
            const matchSelect = tr.querySelector('select[id^="ocr-item-match-"]');
            const nameInput = tr.querySelector('input[id^="ocr-name-"]');
            const qtyInput = tr.querySelector('input[id^="ocr-qty-"]');
            const priceInput = tr.querySelector('input[id^="ocr-price-"]');

            let itemId = matchSelect ? matchSelect.value : '';
            const qty = qtyInput ? parseNum(qtyInput.value) : 1;
            const price = priceInput ? parseNum(priceInput.value) : 0;

            if (!itemId && nameInput && typeof ITEMS !== 'undefined' && Array.isArray(ITEMS)) {
                const found = ITEMS.find(i => i.name && (i.name.includes(nameInput.value) || nameInput.value.includes(i.name)));
                if (found) itemId = found.id;
            }

            rowIdCounter++;
            rows.push({
                id: rowIdCounter,
                itemId: itemId || (ITEMS[0] ? ITEMS[0].id : ''),
                quantity: qty > 0 ? qty : 1,
                price: price,
                fcPrice: price,
                warehouseId: (WAREHOUSES[0] ? WAREHOUSES[0].id : ''),
                costCenterId: (COST_CENTERS[0] ? COST_CENTERS[0].id : ''),
                qrCode: '',
                selectedUnit: ''
            });
        });

        if (typeof renderGrid === 'function') renderGrid();
        if (typeof recalcAll === 'function') recalcAll();

        showToast(`🎉 تم تفريغ ${rows.length} صنف من الفاتورة بنجاح عبر الرؤية الحاسوبية!`, 'success', 3000);
    }

    closeOCRModal();
}

// Check URL Params for CFO Order Draft on page load
document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('cfo_order_draft') === 'true' && urlParams.get('items')) {
        try {
            const rawItems = JSON.parse(decodeURIComponent(urlParams.get('items')));
            if (Array.isArray(rawItems) && rawItems.length > 0) {
                if (typeof openPurchaseEditor === 'function') openPurchaseEditor('direct');
                rows = [];
                rowIdCounter = 0;
                rawItems.forEach(item => {
                    let itemId = '';
                    if (typeof ITEMS !== 'undefined' && Array.isArray(ITEMS)) {
                        const found = ITEMS.find(i => i.name && (i.name.includes(item.name) || item.name.includes(i.name)));
                        if (found) itemId = found.id;
                    }
                    rowIdCounter++;
                    rows.push({
                        id: rowIdCounter,
                        itemId: itemId || (ITEMS[0] ? ITEMS[0].id : ''),
                        quantity: parseNum(item.qty) || 10,
                        price: parseNum(item.price) || 0,
                        fcPrice: parseNum(item.price) || 0,
                        warehouseId: (WAREHOUSES[0] ? WAREHOUSES[0].id : ''),
                        costCenterId: (COST_CENTERS[0] ? COST_CENTERS[0].id : ''),
                        qrCode: '',
                        selectedUnit: ''
                    });
                });
                if (typeof renderGrid === 'function') renderGrid();
                if (typeof recalcAll === 'function') recalcAll();
                showToast(`💼 تم تجهيز مسودة أمر الشراء المقترحة من المدير المالي (${rows.length} صنف)`, 'info', 4000);
            }
        } catch(e) {
            console.error("CFO Draft Error:", e);
        }
    }
});

// ══════════════════════════════════════════════════════════════════════════
// EXPORT INVOICE DATA FOR WHATSAPP SUITE (Purchases)
// ══════════════════════════════════════════════════════════════════════════
window.getPurchaseInvoiceDataForWA = function(invoiceNo = null) {
    if (invoiceNo) {
        if (window._lastSubmittedPurchaseInvoice && String(window._lastSubmittedPurchaseInvoice.invoiceNo) === String(invoiceNo)) {
            return window._lastSubmittedPurchaseInvoice;
        }
        try {
            const raw = localStorage.getItem('erp_pur_' + invoiceNo);
            if (raw) return JSON.parse(raw);
        } catch(e) {}
        try {
            const list = JSON.parse(localStorage.getItem('erp_purchase_invoices_v1')) || [];
            const found = list.find(i => String(i.invoiceNo) === String(invoiceNo));
            if (found) return found;
        } catch(e) {}
    }

    if (currentViewedInvoiceNo) {
        try {
            const raw = localStorage.getItem('erp_pur_' + currentViewedInvoiceNo);
            if (raw) return JSON.parse(raw);
        } catch(e) {}
    }

    const invNoVal = document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || 'PUR-NEW';
    const suppId = document.getElementById('hdr-customer')?.value || '';
    const suppName = document.getElementById('hdr-customer-search')?.value || 'مورد عام';

    let suppPhone = '';
    if (typeof VENDORS !== 'undefined' && Array.isArray(VENDORS)) {
        const v = VENDORS.find(x => String(x.id) === String(suppId));
        if (v && v.phone) suppPhone = v.phone;
    }
    if (!suppPhone && suppId && suppId !== 'walk-in') {
        try {
            const supps = JSON.parse(localStorage.getItem('erp_suppliers_v1')) || [];
            const s = supps.find(x => String(x.id) === String(suppId));
            if (s) suppPhone = s.whatsapp || s.phone || s.mobile || '';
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
                       document.getElementById('t-grand-local')?.textContent || 
                       document.getElementById('t-grand')?.textContent || '0.00';
    const cur = (typeof getCurrency === 'function') ? getCurrency() : (document.getElementById('hdr-currency')?.value || 'SDG');

    return {
        invoiceNo: invNoVal,
        date: document.getElementById('hdr-date')?.value || new Date().toISOString().split('T')[0],
        supplier: suppId,
        supplierName: suppName,
        supplierPhone: suppPhone,
        currency: cur,
        items: itemsList,
        grandTotal: grandTotal,
        notes: document.getElementById('inv-notes')?.value || ''
    };
};

// ── AI PURCHASE PRICE SPIKE GUARD & SELLING PRICE MARGIN UPDATER 360° ──
window.openPurchaseAIAuditModal = function() {
    let fxRate = 2700;
    try {
        const curCfg = JSON.parse(localStorage.getItem('erp_currencies_v1') || '[]');
        const usd = Array.isArray(curCfg) ? curCfg.find(c => String(c.code || '').toUpperCase() === 'USD') : null;
        const r = parseFloat(usd?.exchangeRate || localStorage.getItem('erp_exchange_rate_usd') || localStorage.getItem('usd_rate') || 2700);
        if (r > 0) fxRate = r;
    } catch (e) {}

    const activeRows = (typeof rows !== 'undefined' && Array.isArray(rows)) ? rows.filter(r => r && r.itemId && (parseFloat(r.quantity) || 0) > 0) : [];
    let itemsPool = [];
    try { itemsPool = JSON.parse(localStorage.getItem('erp_items_v1') || '[]'); } catch (e) {}

    // If no active rows in editor, analyze latest purchase invoice from erp_purchase_invoices_v1
    let sourceLabel = 'الفاتورة الحالية قيد التحرير';
    let targetLines = [];
    if (activeRows.length > 0) {
        const invCur = (typeof getCurrency === 'function') ? getCurrency() : (document.getElementById('hdr-currency')?.value || 'SDG');
        const invRate = invCur !== 'SDG' ? (parseFloat(document.getElementById('hdr-exchange-rate')?.value) || fxRate) : 1;
        targetLines = activeRows.map(r => {
            const master = itemsPool.find(x => String(x.id) === String(r.itemId)) || {};
            const factor = parseFloat(r.customFactor || r.unitFactor || 1) || 1;
            const unitCostLocal = ((parseFloat(r.price) || 0) * invRate) / factor;
            return {
                itemId: r.itemId,
                name: master.name || r.name || 'صنف',
                baseUnit: master.baseUnit || r.selectedUnit || 'وحدة',
                qty: (parseFloat(r.quantity) || 0) * factor,
                newCostSdg: unitCostLocal,
                oldCostSdg: parseFloat(master.averageCost || master.costPrice || master.lastPurchaseCost || 0) || unitCostLocal,
                currentSellSdg: parseFloat(master.salePrice || master.sellingPrice || master.price || 0) || 0
            };
        });
    } else {
        let allPur = [];
        try { allPur = JSON.parse(localStorage.getItem('erp_purchase_invoices_v1') || '[]'); } catch (e) {}
        const validPur = allPur.filter(p => p && !p.deleted && !p.isGRN && !p.isReturn && Array.isArray(p.items) && p.items.length > 0);
        if (validPur.length > 0) {
            const latest = validPur[validPur.length - 1];
            sourceLabel = 'آخر فاتورة مشتريات مسجلة (#' + (latest.invoiceNo || latest.id || '') + ')';
            const invRate = (latest.currency && latest.currency !== 'SDG') ? (parseFloat(latest.exchangeRate) || fxRate) : 1;
            targetLines = (latest.items || []).map(r => {
                const master = itemsPool.find(x => String(x.id) === String(r.itemId)) || {};
                const factor = parseFloat(r.customFactor || r.factor || 1) || 1;
                const unitCostLocal = ((parseFloat(r.price || r.unitPrice) || 0) * invRate) / factor;
                return {
                    itemId: r.itemId || master.id,
                    name: master.name || r.itemName || r.name || 'صنف',
                    baseUnit: master.baseUnit || r.unit || 'وحدة',
                    qty: (parseFloat(r.quantity || r.qty) || 0) * factor,
                    newCostSdg: unitCostLocal,
                    oldCostSdg: parseFloat(master.averageCost || master.costPrice || master.lastPurchaseCost || 0) || unitCostLocal,
                    currentSellSdg: parseFloat(master.salePrice || master.sellingPrice || master.price || 0) || 0
                };
            });
        }
    }

    let modal = document.getElementById('purchase-ai-audit-modal');
    if (modal) modal.remove();
    modal = document.createElement('div');
    modal.id = 'purchase-ai-audit-modal';
    const isLight = document.documentElement.classList.contains('light-theme');
    modal.style.cssText = `position:fixed;inset:0;background:${isLight ? 'rgba(15,23,42,0.55)' : 'rgba(2,6,23,0.85)'};backdrop-filter:blur(8px);z-index:999999;display:flex;align-items:center;justify-content:center;padding:18px;direction:rtl;font-family:Tajawal,sans-serif;`;

    const defaultMarginPct = 18;
    const ink = isLight ? '#140c06' : '#f8fafc';
    const subInk = isLight ? '#334155' : '#94a3b8';
    const rowsHtml = targetLines.length === 0
        ? `<tr><td colspan="7" style="text-align:center;padding:26px;color:${ink};font-weight:900;">أضف أصنافاً في الفاتورة أو سجل فاتورة مشتريات لتحليل تكلفة الاستيراد وهامش الربح الذكي.</td></tr>`
        : targetLines.map((ln, idx) => {
            const diffPct = ln.oldCostSdg > 0 ? (((ln.newCostSdg - ln.oldCostSdg) / ln.oldCostSdg) * 100) : 0;
            const suggestedSell = Math.ceil(ln.newCostSdg * (1 + defaultMarginPct / 100));
            const isLossRisk = ln.currentSellSdg > 0 && ln.currentSellSdg <= ln.newCostSdg;
            const badge = isLossRisk
                ? `<span style="background:${isLight ? '#fee2e2' : 'rgba(239,68,68,0.2)'};color:${isLight ? '#991b1b' : '#fca5a5'};border:1.5px solid #ef4444;padding:2px 8px;border-radius:8px;font-size:0.75rem;font-weight:900;">🚨 سعر البيع أقل من التكلفة!</span>`
                : (diffPct > 10
                    ? `<span style="background:${isLight ? '#fef3c7' : 'rgba(245,158,11,0.2)'};color:${isLight ? '#92400e' : '#fcd34d'};border:1.5px solid #f59e0b;padding:2px 8px;border-radius:8px;font-size:0.75rem;font-weight:900;">⚠️ قفزة سعر +${diffPct.toFixed(1)}%</span>`
                    : `<span style="background:${isLight ? '#d1fae5' : 'rgba(16,185,129,0.18)'};color:${isLight ? '#065f46' : '#6ee7b7'};border:1.5px solid #10b981;padding:2px 8px;border-radius:8px;font-size:0.75rem;font-weight:900;">✅ مستقر</span>`);
            return `<tr style="border-bottom:1.5px solid ${isLight ? 'rgba(154,88,34,0.28)' : 'rgba(148,163,184,0.12)'};background:${isLight ? (idx % 2 === 0 ? '#ffffff' : '#fbf7ef') : 'transparent'};">
                <td style="padding:10px;font-weight:900;color:${ink};">${ln.name} <span style="color:${subInk};font-size:0.78rem;">(${ln.baseUnit})</span></td>
                <td style="padding:10px;text-align:center;color:${ink};font-weight:800;">${Math.round(ln.oldCostSdg).toLocaleString('en-US')}</td>
                <td style="padding:10px;text-align:center;color:${isLight ? '#0369a1' : '#38bdf8'};font-weight:900;">${Math.round(ln.newCostSdg).toLocaleString('en-US')} <div style="font-size:0.74rem;color:${isLight ? '#6b21a8' : '#a855f7'};">$${(ln.newCostSdg / fxRate).toFixed(2)}</div></td>
                <td style="padding:10px;text-align:center;">${badge}</td>
                <td style="padding:10px;text-align:center;color:${isLossRisk ? (isLight ? '#b91c1c' : '#f87171') : ink};font-weight:900;">${Math.round(ln.currentSellSdg).toLocaleString('en-US')}</td>
                <td style="padding:10px;text-align:center;">
                    <input type="number" class="ai-sell-price-input" data-item-id="${ln.itemId}" data-base-cost="${ln.newCostSdg}" value="${suggestedSell}" style="width:125px;padding:6px 10px;border-radius:8px;background:${isLight ? '#ffffff' : 'rgba(15,23,42,0.9)'};border:2px solid ${isLight ? '#9a5822' : 'rgba(52,211,153,0.5)'};color:${isLight ? '#140c06' : '#34d399'};font-weight:900;text-align:center;">
                </td>
            </tr>`;
        }).join('');

    modal.innerHTML = `
        <div style="background:${isLight ? 'linear-gradient(145deg,#faf6ee,#f3e9d6)' : 'linear-gradient(145deg,#0f172a,#1e1b4b)'};border:2px solid ${isLight ? '#9a5822' : 'rgba(168,85,247,0.45)'};border-radius:18px;width:100%;max-width:920px;max-height:88vh;display:flex;flex-direction:column;box-shadow:0 24px 60px rgba(0,0,0,0.45);overflow:hidden;color:${ink};">
            <div style="padding:16px 22px;background:${isLight ? 'linear-gradient(180deg,#f3e9d6,#eadbc2)' : 'rgba(15,23,42,0.75)'};border-bottom:2px solid ${isLight ? '#9a5822' : 'rgba(168,85,247,0.25)'};display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <div>
                    <div style="font-size:1.12rem;font-weight:900;color:${isLight ? '#140c06' : '#e9d5ff'};display:flex;align-items:center;gap:8px;">🤖 رادار فحص أسعار الشراء وتحديث هامش البيع الذكي (AI Margin Guard 360°)</div>
                    <div style="font-size:0.82rem;color:${subInk};margin-top:3px;font-weight:800;">المصدر: <strong style="color:${isLight ? '#0369a1' : '#38bdf8'};">${sourceLabel}</strong> | سعر الصرف المعتمد: <strong style="color:${isLight ? '#047857' : '#34d399'};">1 USD = ${fxRate.toLocaleString('en-US')} SDG</strong></div>
                </div>
                <div style="display:flex;align-items:center;gap:8px;">
                    <label style="font-size:0.85rem;color:${ink};font-weight:900;">هامش الربح المستهدف %:</label>
                    <input type="number" id="ai-target-margin-pct" value="${defaultMarginPct}" min="1" max="500" oninput="window.recalcAISuggestedSellingPrices(this.value)" style="width:72px;padding:5px 8px;border-radius:8px;background:${isLight ? '#ffffff' : '#0f172a'};border:2px solid ${isLight ? '#9a5822' : '#a855f7'};color:${ink};font-weight:900;text-align:center;">
                    <button onclick="document.getElementById('purchase-ai-audit-modal').remove()" style="background:${isLight ? '#fee2e2' : 'rgba(239,68,68,0.15)'};border:1.5px solid #ef4444;color:${isLight ? '#991b1b' : '#fca5a5'};padding:6px 12px;border-radius:8px;cursor:pointer;font-weight:900;">✖ إغلاق</button>
                </div>
            </div>
            <div style="padding:16px 22px;overflow-y:auto;flex:1;">
                <table style="width:100%;border-collapse:collapse;font-size:0.88rem;">
                    <thead>
                        <tr style="background:${isLight ? 'linear-gradient(180deg,#f3e9d6,#eadbc2)' : 'rgba(30,41,59,0.85)'};color:${ink};border-bottom:2px solid ${isLight ? '#9a5822' : 'rgba(148,163,184,0.2)'};font-weight:900;">
                            <th style="padding:10px;text-align:right;">الصنف / الوحدة</th>
                            <th style="padding:10px;text-align:center;">التكلفة السابقة</th>
                            <th style="padding:10px;text-align:center;">التكلفة الجديدة (SDG / USD)</th>
                            <th style="padding:10px;text-align:center;">تشخيص AI</th>
                            <th style="padding:10px;text-align:center;">سعر البيع الحالي</th>
                            <th style="padding:10px;text-align:center;">سعر البيع المقترح</th>
                        </tr>
                    </thead>
                    <tbody>${rowsHtml}</tbody>
                </table>
            </div>
            <div style="padding:14px 22px;background:${isLight ? 'linear-gradient(180deg,#f3e9d6,#eadbc2)' : 'rgba(15,23,42,0.85)'};border-top:2px solid ${isLight ? '#9a5822' : 'rgba(168,85,247,0.22)'};display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button onclick="window.location.href='supplier_reliability.php'" style="background:${isLight ? '#fef3c7' : 'rgba(245,158,11,0.16)'};border:1.5px solid #d97706;color:${isLight ? '#78350f' : '#fbbf24'};padding:8px 14px;border-radius:9px;cursor:pointer;font-weight:900;font-family:Tajawal,sans-serif;">🤝 مؤشر اعتمادية الموردين 360°</button>
                    <button onclick="window.location.href='smart-logistics.php?mode=purchases'" style="background:${isLight ? '#e0f2fe' : 'rgba(14,165,233,0.16)'};border:1.5px solid #0284c7;color:${isLight ? '#0c4a6e' : '#38bdf8'};padding:8px 14px;border-radius:9px;cursor:pointer;font-weight:900;font-family:Tajawal,sans-serif;">📥 بوابة استلام المشتريات</button>
                </div>
                <button onclick="window.applyPurchaseSellingPricesAI()" style="background:linear-gradient(135deg,#10b981,#059669);border:none;color:#fff;padding:9px 20px;border-radius:10px;cursor:pointer;font-weight:900;font-family:Tajawal,sans-serif;box-shadow:0 4px 15px rgba(16,185,129,0.35);">💾 اعتماد وتحديث أسعار البيع في دليل الأصناف فوراً</button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
};

window.recalcAISuggestedSellingPrices = function(marginPct) {
    const pct = parseFloat(marginPct) || 0;
    document.querySelectorAll('#purchase-ai-audit-modal .ai-sell-price-input').forEach(inp => {
        const baseCost = parseFloat(inp.getAttribute('data-base-cost')) || 0;
        if (baseCost > 0) {
            inp.value = Math.ceil(baseCost * (1 + pct / 100));
        }
    });
};

window.applyPurchaseSellingPricesAI = function() {
    const inputs = document.querySelectorAll('#purchase-ai-audit-modal .ai-sell-price-input');
    if (!inputs.length) return;
    let itemsPool = [];
    try { itemsPool = JSON.parse(localStorage.getItem('erp_items_v1') || '[]'); } catch (e) {}
    let updatedCount = 0;
    inputs.forEach(inp => {
        const id = inp.getAttribute('data-item-id');
        const newSell = parseFloat(inp.value) || 0;
        if (!id || newSell <= 0) return;
        const item = itemsPool.find(x => String(x.id) === String(id));
        if (item) {
            item.salePrice = newSell;
            item.sellingPrice = newSell;
            item.price = newSell;
            if (Array.isArray(item.units) && item.units[0]) {
                item.units[0].salePrice = newSell;
                item.units[0].price = newSell;
            }
            updatedCount++;
        }
    });
    if (updatedCount > 0) {
        localStorage.setItem('erp_items_v1', JSON.stringify(itemsPool));
        if (typeof ITEMS !== 'undefined' && Array.isArray(ITEMS)) {
            inputs.forEach(inp => {
                const id = inp.getAttribute('data-item-id');
                const newSell = parseFloat(inp.value) || 0;
                const memIt = ITEMS.find(x => String(x.id) === String(id));
                if (memIt && newSell > 0) {
                    memIt.salePrice = newSell; memIt.sellingPrice = newSell; memIt.price = newSell;
                    if (Array.isArray(memIt.units) && memIt.units[0]) { memIt.units[0].salePrice = newSell; memIt.units[0].price = newSell; }
                }
            });
        }
        fetch('api/save_master_data.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ type: 'items_bulk', data: itemsPool }) }).catch(() => {});
        if (typeof window.logSystemAction === 'function') {
            window.logSystemAction('تحديث أسعار البيع بالذكاء الاصطناعي', 'المشتريات / التسعير الذكي', 'AI-MARGIN', `تم تحديث أسعار البيع لعدد ${updatedCount} صنف بناءً على تكلفة الشراء الجديدة`);
        }
        if (typeof showToast === 'function') {
            showToast(`✅ تم تحديث أسعار البيع لـ ${updatedCount} صنف في دليل الأصناف والمبيعات بنجاح!`, 'success');
        }
    }
    const modal = document.getElementById('purchase-ai-audit-modal');
    if (modal) modal.remove();
};



