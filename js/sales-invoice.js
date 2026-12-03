window.getAllSalesInvoices = function() {
    let localInvs = [];
    try { localInvs = JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || []; } catch(e){}
    let serverInvs = window.SERVER_SALES_INVOICES || [];
    let map = new Map();
    serverInvs.forEach(inv => map.set(inv.invoiceNo || inv.id, inv));
    localInvs.forEach(inv => map.set(inv.invoiceNo || inv.id, inv));
    return Array.from(map.values());
};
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
try {
    const _parsedWh = JSON.parse(localStorage.getItem('erp_warehouses_v1') || '[]');
    if (Array.isArray(_parsedWh)) WAREHOUSES = _parsedWh;
} catch (e) { WAREHOUSES = []; }
if (WAREHOUSES.length === 0 && typeof window.getTenantPrefix === 'function' && window.getTenantPrefix() === 'tenant_12_') {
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

// ════════════════════════════════════════
//  HELPERS
// ════════════════════════════════════════
function fmtNum(n) {
    if (n === 0 || n === '0' || !n) return '0';
    return Number(n).toLocaleString('en-US');
}
function parseNum(str) {
    return parseFloat(String(str).replace(/,/g, '')) || 0;
}
function showToast(msg, type = 'success', ms = 3000) {
    const c = document.getElementById('toast-container');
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
const SALE_PREFIX = { direct:'', split:'', delivery:'', proforma:'', costcenter:'' };

// Peek: show the next number WITHOUT incrementing (safe for refresh)
function peekNextInvoiceNumber(type) {
    let list = window.getAllSalesInvoices();
    const now = new Date();
    const yy = String(now.getFullYear()).substring(2, 4);
    const mm = String(now.getMonth() + 1).padStart(2, '0');
    const datePrefix = 'S' + yy + mm;
    
    let max = 0;
    list.forEach(inv => {
        const invNo = String(inv.invoiceNo || '');
        if (invNo.startsWith(datePrefix)) {
            const seqStr = invNo.substring(datePrefix.length);
            const seq = parseInt(seqStr, 10);
            if (!isNaN(seq) && seq > max) {
                max = seq;
            }
        } else if (invNo.includes('-')) {
            // Fallback to match old format containing '-' if it matches current year/month
            let parts = invNo.split('-');
            let noStr = parts.length > 1 ? parts[1] : parts[0];
            if (noStr.startsWith(yy + mm)) {
                const seq = parseInt(noStr.substring(4), 10);
                if (!isNaN(seq) && seq > max) {
                    max = seq;
                }
            }
        }
    });
    return `${datePrefix}${String(max + 1).padStart(4, '0')}`;
}

// Commit: actually increment the counter (only on real save/submit)
function commitInvoiceNumber(type) {
    return peekNextInvoiceNumber(type);
}

// ════════════════════════════════════════
//  INIT
// ════════════════════════════════════════
document.addEventListener('DBReady', () => {
    window.refreshAllMasterData = function() {
        // Load real customer data from master-data
        let localCusts = (JSON.parse(localStorage.getItem('erp_customers_v1') || '[]')).filter(x => !x.deleted);
        if (window.MagaieesPermissions && typeof window.MagaieesPermissions.filterEntitiesByClearance === 'function') {
            localCusts = window.MagaieesPermissions.filterEntitiesByClearance(localCusts);
        }
        if(localCusts.length > 0) {
            CUSTOMERS = localCusts.map(c => ({
                id: c.id,
                name: c.name,
                ledger: Math.abs(c.currentBalance < 0 ? c.currentBalance : 0),
                checks: 0,
                creditLimit: c.creditLimit || 0,
                status: c.status || 'active'
            }));
            CUSTOMERS.unshift({ id:'walk-in', name:'زبون نقدي (Walk-in)', ledger:0, checks:0, creditLimit:0, status:'active' });
        }

        const rawItems = (JSON.parse(localStorage.getItem('erp_items_v1') || '[]')).filter(x => !x.deleted);
        const invData = JSON.parse(localStorage.getItem('erp_inventory_v1') || '[]');
        
        if (rawItems.length === 0) {
            console.warn('تنبيه: لا توجد أصناف في النظام! يرجى إضافة الأصناف من شاشة (البيانات الأساسية) أولاً.');
        }

        ITEMS = rawItems.map(item => {
            let actualStockMap = {};
            let reservedStockMap = {};
            let itemInv = invData.filter(inv => inv.itemId === item.id);
            itemInv.forEach(inv => {
                let whId = WAREHOUSES.find(w => w.name === inv.warehouse)?.id || 'w-001';
                actualStockMap[whId] = (actualStockMap[whId] || 0) + (parseFloat(inv.qty) || parseFloat(inv.quantity) || 0);
                reservedStockMap[whId] = (reservedStockMap[whId] || 0) + (parseFloat(inv.reservedQuantity) || 0);
            });

            let sp = item.sellingPrice || item.salePrice || item.price || 0;
            sp = sp.toString().replace(/,/g, '');
            
            const baseUnit = item.baseUnit || item.mainUnit || item.unit || 'قطعة';

            let unitsArray = [];
            if (item.units && item.units.length > 0) {
                unitsArray = item.units.map(u => ({ name: u.unitName, factor: u.factor || 1 }));
            } else if (item.unitsArray && item.unitsArray.length > 0) {
                unitsArray = item.unitsArray;
            }
            if (unitsArray.length === 0 || !unitsArray.find(u => u.name === baseUnit)) {
                unitsArray = [{ name: baseUnit, factor: 1 }, ...unitsArray];
            }

            return {
                id: item.id,
                name: item.name,
                unit: baseUnit,
                baseUnit: baseUnit,
                conversionFactor: 1, 
                bundleFactor: 1,
                price: parseFloat(sp) || 0,
                actualStock: actualStockMap,
                reservedStock: reservedStockMap,
                unitsArray: unitsArray,
                maxDiscount: item.maxDiscount || 0,
                status: item.status || 'active'
            };
        }).filter(item => item.status !== 'inactive');

        populateDropdowns();
        initHeader();
        renderGrid();
        recalcAll();
    };

    window.refreshAllMasterData();

    // Auto-sync items across tabs dynamically
    const localSyncChannel = new BroadcastChannel('erp_db_sync');
    localSyncChannel.addEventListener('message', (ev) => {
        if (ev.data && ev.data.type === 'SYNC_KEY') {
            const key = ev.data.tenantKey || '';
            if (key.includes('erp_items_v1') || key.includes('erp_inventory_v1') || key.includes('erp_customers_v1')) {
                window.refreshAllMasterData();
            }
        }
    });

    // Deep Drill-down: Check if URL has ?id= to load specific invoice
    const urlParams = new URLSearchParams(window.location.search);
    const invoiceId = urlParams.get('id');
    if (invoiceId) {
        // Try direct load by invoice number (or id)
        const loaded = loadInvoiceFromStorage(invoiceId);
        if (!loaded) {
            // Sometimes id is the UUID, we need to find the invoiceNo
            const sales = window.getAllSalesInvoices();
            const inv = sales.find(s => String(s.id) === String(invoiceId) || String(s.invoiceNo) === String(invoiceId));
            if (inv && inv.invoiceNo) {
                loadInvoiceFromStorage(inv.invoiceNo);
            }
        }
    }
});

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
    
    // Init Payment Account
    togglePaymentAccount();
}

function togglePaymentAccount() {
    const method = document.getElementById('hdr-payment-method').value;
    const group = document.getElementById('payment-account-group');
    const select = document.getElementById('hdr-payment-account');
    const dueDateGroup = document.getElementById('hdr-due-date-group');
    
    if (!group || !select) return;

    if (method === 'credit') {
        group.style.display = 'none';
        if (dueDateGroup) dueDateGroup.style.display = 'block';
        return;
    }
    
    if (dueDateGroup) dueDateGroup.style.display = 'none';
    group.style.display = 'flex';
    select.innerHTML = '';
    
    let banks = [];
    try {
        const unified = JSON.parse(localStorage.getItem('erp_banks_safes_v1') || '[]');
        const safesOnly = JSON.parse(localStorage.getItem('erp_safes_v1') || '[]').map(s => ({ ...s, type: s.type || 'safe', name: s.name || s.safeName || 'خزينة' }));
        const banksOnly = JSON.parse(localStorage.getItem('erp_banks_v1') || '[]').map(b => ({ ...b, type: b.type || 'bank', name: b.name || b.bankName || 'بنك' }));
        const map = new Map();
        [...unified, ...safesOnly, ...banksOnly].forEach(acc => {
            if (acc && acc.id && !acc.deleted) map.set(String(acc.id), acc);
        });
        banks = Array.from(map.values());
        if (banks.length === 0) {
            banks = [
                { id: 'safe-main', name: 'الخزينة الرئيسية', type: 'safe' },
                { id: 'bank-khartoum', name: 'بنك الخرطوم (بنكك)', type: 'bank' }
            ];
        }
    } catch(e) {}
    
    banks.forEach(b => {
        // Show all banks and safes regardless of payment method
        const typeLabel = b.type === 'bank' ? '🏦' : '💰';
        const o = document.createElement('option');
        o.value = b.id; 
        o.textContent = `${typeLabel} ${b.name}`;
        select.appendChild(o);
    });
    
    if (select.options.length === 0) {
        const o = document.createElement('option');
        o.value = ''; o.textContent = '-- لا توجد حسابات مالية --';
        select.appendChild(o);
    }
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
}

// ════════════════════════════════════════
//  SALE TYPE TABS
// ════════════════════════════════════════
function setSaleType(btn, type) {
    currentSaleType = type;
    
    // Refresh all master data when switching invoice types
    if (window.refreshAllMasterData) {
        window.refreshAllMasterData();
    }
    
    document.querySelectorAll('.action-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    const invNo = peekNextInvoiceNumber(type);
    document.getElementById('inv-number').textContent = invNo;
    document.getElementById('hdr-inv-no').value = invNo;
}

// ════════════════════════════════════════
//  CUSTOMER CHANGE → Financial Panel
// ════════════════════════════════════════
function onCustomerChange() {
    const id = document.getElementById('hdr-customer').value;
    const cust = CUSTOMERS.find(c => c.id === id);
    const cur = document.getElementById('hdr-currency').value;

    if (!cust || id === '') {
        ['fin-ledger','fin-checks','fin-total-debt','fin-credit-limit','fin-remaining'].forEach(el =>
            document.getElementById(el).textContent = '0'
        );
        document.getElementById('fin-status-msg').innerHTML =
            '<span class="status-dot neutral"></span> لم يتم اختيار عميل';
        return;
    }

    const totalDebt = cust.ledger + cust.checks;
    const remaining = cust.creditLimit - totalDebt;

    document.getElementById('fin-ledger').textContent = fmtNum(cust.ledger) + ' ' + cur;
    document.getElementById('fin-checks').textContent = fmtNum(cust.checks) + ' ' + cur;
    document.getElementById('fin-total-debt').textContent = fmtNum(totalDebt) + ' ' + cur;
    document.getElementById('fin-credit-limit').textContent = fmtNum(cust.creditLimit) + ' ' + cur;
    document.getElementById('fin-remaining').textContent = fmtNum(remaining) + ' ' + cur;

    // Status message
    const statusEl = document.getElementById('fin-status-msg');
    
    if (cust.status === 'blacklisted') {
        statusEl.innerHTML = `<span class="status-dot danger"></span> ⛔ تنبيه حرج: هذا العميل في القائمة السوداء!`;
        showToast('تحذير: هذا العميل في القائمة السوداء. تأكد من الإدارة قبل إتمام أي فاتورة آجلة له.', 'error', 5000);
    } else if (remaining > 20000) {
        statusEl.innerHTML = `<span class="status-dot good"></span> الائتمان جيد — متاح ${fmtNum(remaining)} ${cur}`;
    } else if (remaining > 0) {
        statusEl.innerHTML = `<span class="status-dot warn"></span> ⚠️ الائتمان منخفض — متاح ${fmtNum(remaining)} ${cur} فقط`;
    } else {
        statusEl.innerHTML = `<span class="status-dot danger"></span> 🚫 تم تجاوز حد الائتمان!`;
    }
}

function addNewCustomer() {
    const name = document.getElementById('new-cust-name').value.trim();
    const phone = document.getElementById('new-cust-phone').value.trim();
    const credit = parseNum(document.getElementById('new-cust-credit').value);
    if (!name) { showToast('❌ يرجى إدخال اسم العميل', 'error'); return; }

    const newId = 'c-' + String(Date.now()).slice(-6);
    const newCust = { id:newId, name, ledger:0, checks:0, creditLimit:credit };
    CUSTOMERS.push(newCust);

    selectCustomer(newId, name);

    closeModal('add-customer-modal');
    document.getElementById('new-cust-name').value = '';
    document.getElementById('new-cust-phone').value = '';
    document.getElementById('new-cust-credit').value = '';
    showToast(`✅ تم إضافة العميل: ${name}`);
}

function _seqKeySalesInv(no) {
    const s = String(no || '').trim();
    const m = s.match(/^[A-Za-z]+(\d+)$/);
    if (m) return parseInt(m[1], 10);
    const d = s.replace(/\D/g, '');
    return d ? parseInt(d, 10) : 0;
}

function loadPreviousInvoice() {
    const currentNoStr = document.getElementById('hdr-inv-no').value;
    const curSeq = _seqKeySalesInv(currentNoStr);
    let list = (window.getAllSalesInvoices() || [])
        .filter(inv => inv && !inv.deleted && !inv.isDeleted && inv.invoiceNo && !/^(PRE-|GRN|Z\d|RET)/i.test(inv.invoiceNo))
        .sort((a, b) => _seqKeySalesInv(a.invoiceNo) - _seqKeySalesInv(b.invoiceNo));
    let idx = list.findIndex(inv => inv.invoiceNo === currentNoStr);
    let target = idx > 0 ? list[idx - 1] : (idx === -1 ? list.filter(inv => !curSeq || _seqKeySalesInv(inv.invoiceNo) < curSeq).pop() : null);
    if (target) {
        if (loadInvoiceFromStorage(target.invoiceNo)) {
            showToast(`✅ تم استرجاع الفاتورة ${target.invoiceNo}`);
            return;
        }
    }
    showToast('ℹ️ لا توجد فواتير سابقة محفوظة', 'warning');
}

function loadNextInvoice() {
    const currentNoStr = document.getElementById('hdr-inv-no').value;
    const curSeq = _seqKeySalesInv(currentNoStr);
    let list = (window.getAllSalesInvoices() || [])
        .filter(inv => inv && !inv.deleted && !inv.isDeleted && inv.invoiceNo && !/^(PRE-|GRN|Z\d|RET)/i.test(inv.invoiceNo))
        .sort((a, b) => _seqKeySalesInv(a.invoiceNo) - _seqKeySalesInv(b.invoiceNo));
    let idx = list.findIndex(inv => inv.invoiceNo === currentNoStr);
    let target = (idx >= 0 && idx < list.length - 1) ? list[idx + 1] : (idx === -1 && curSeq ? list.find(inv => _seqKeySalesInv(inv.invoiceNo) > curSeq) : null);
    if (target) {
        if (loadInvoiceFromStorage(target.invoiceNo)) {
            showToast(`✅ تم استرجاع الفاتورة ${target.invoiceNo}`);
            return;
        }
    }
    
    onSuccessNewInvoice();
    showToast('✨ فاتورة جديدة', 'success');
}

function loadInvoiceFromStorage(invNo) {
    let str = localStorage.getItem('erp_inv_' + invNo);
    if (!str) {
        str = localStorage.getItem('erp_draft_' + invNo);
    }
    
    let data;
    if (str) {
        try { data = JSON.parse(str); } catch(e) {}
    }
    
    if (!data) {
        let allSales = window.getAllSalesInvoices();
        data = allSales.find(inv => String(inv.invoiceNo) === String(invNo) || String(inv.id) === String(invNo));
    }
    
    if (!data) return false;
    
    try {
        // If loading a confirmed invoice, enter Edit Mode
        if (data.status === 'confirmed' || localStorage.getItem('erp_inv_' + invNo)) {
            currentViewedInvoiceNo = data.invoiceNo || data.id;
            showToast('✏️ أنت الآن في وضع التعديل للفاتورة الأصلية', 'warning', 4000);
        } else {
            currentViewedInvoiceNo = null;
        }

        // Reset form
        rows = [];
        rowIdCounter = 0;
        
        // Set Header
        document.getElementById('hdr-inv-no').value = data.invoiceNo;
        document.getElementById('inv-number').textContent = data.invoiceNo;
        if(data.date) document.getElementById('hdr-date').value = data.date;
        if(data.description) document.getElementById('hdr-description').value = data.description;
        if(data.notes) document.getElementById('inv-notes').value = data.notes;
        if(data.warehouse) document.getElementById('hdr-warehouse').value = data.warehouse;
        if(data.currency) document.getElementById('hdr-currency').value = data.currency;
        
        // Customer
        const custId = data.customer || data.customerId;
        if (custId) {
            const c = CUSTOMERS.find(x => String(x.id) === String(custId));
            if (c) selectCustomer(c.id, c.name);
        }
        
        // Rows
        const itemsList = data.items || data.products || [];
        if(itemsList && itemsList.length) {
            itemsList.forEach(i => {
                addRow();
                const r = rows[rows.length-1];
                const itemId = i.itemId || i.id || i.item_id;
                const selectedUnit = i.selectedUnit || i.unit || i.unitName;
                const customFactor = i.customFactor !== undefined ? i.customFactor : i.factor;
                const quantity = i.quantity !== undefined ? i.quantity : (i.qty !== undefined ? i.qty : 0);
                const customBaseQty = i.customBaseQty;
                const price = i.price !== undefined ? i.price : (i.rate !== undefined ? i.rate : 0);
                const fcPrice = i.fcPrice;
                const warehouseId = i.warehouseId || i.warehouse;
                const costCenterId = i.costCenterId || i.costCenter;

                if (itemId) updateRow(r.id, 'itemId', itemId);
                if (selectedUnit) updateRow(r.id, 'selectedUnit', selectedUnit);
                if (customFactor !== undefined) updateRow(r.id, 'customFactor', customFactor);
                if (quantity !== undefined) updateRow(r.id, 'quantity', quantity);
                if (customBaseQty !== undefined) updateRow(r.id, 'customBaseQty', customBaseQty);
                if (price !== undefined) updateRow(r.id, 'price', price);
                if (fcPrice !== undefined) updateRow(r.id, 'fcPrice', fcPrice);
                if (warehouseId) updateRow(r.id, 'warehouseId', warehouseId);
                if (costCenterId) updateRow(r.id, 'costCenterId', costCenterId);
                if (i.qrCode) updateRow(r.id, 'qrCode', i.qrCode);
            });
        }
        
        renderGrid();
        recalcAll();
        if (window.applyImmutabilityUI) window.applyImmutabilityUI(data.status);
        return true;
    } catch(e) {
        console.error('Error loading invoice', e);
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

            item.innerHTML = `<div style="display: flex; justify-content: space-between; align-items: center; width: 100%; text-align: right; dir: rtl;"><div style="display: inline-flex; align-items: center; gap: 6px; flex-wrap: wrap;"><span style="font-weight: bold; color: #fff;">${nameH}</span>${phoneH ? `<span style="font-size:0.8rem; color:#94a3b8;">(${phoneH})</span>` : ''}${emailH ? `<span style="font-size:0.8rem; color:#64748b;">[${emailH}]</span>` : ''}</div></div>`;
            item.onmousedown = () => selectCustomer(c.id, c.name); 
            item.onpointerdown = () => selectCustomer(c.id, c.name);
            listEl.appendChild(item);
        });
    } catch (e) {
        console.error(e);
        listEl.innerHTML = '<div class="custom-dropdown-empty">حدث خطأ داخلي</div>';
    }
}

function showCustomerDropdown() {
    renderCustomerDropdown(document.getElementById('hdr-customer-search').value);
    document.getElementById('customer-dropdown-list').classList.add('show');
}

let hideDropdownTimeout;

function hideCustomerDropdownDelayed() {
    clearTimeout(hideDropdownTimeout);
    hideDropdownTimeout = setTimeout(() => {
        if (document.activeElement && document.activeElement.id === 'hdr-customer-search') {
            return;
        }

        const listEl = document.getElementById('customer-dropdown-list');
        if(listEl) listEl.classList.remove('show');
        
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
        } else {
            document.getElementById('hdr-customer-search').value = '';
        }
    }, 250);
}

function filterCustomerDropdown() {
    document.getElementById('hdr-customer').value = '';
    updateLedgerButton();
    onCustomerChange();
    renderCustomerDropdown(document.getElementById('hdr-customer-search').value);
    document.getElementById('customer-dropdown-list').classList.add('show');
}

function selectCustomer(id, name) {
    document.getElementById('hdr-customer').value = id;
    document.getElementById('hdr-customer-search').value = name;
    document.getElementById('customer-dropdown-list').classList.remove('show');
    updateLedgerButton();
    onCustomerChange();
}

function updateLedgerButton() {
    const custVal = document.getElementById('hdr-customer') ? document.getElementById('hdr-customer').value : '';
    const btn = document.getElementById('hdr-customer-ledger-btn');
    if (btn) {
        btn.style.display = (custVal && custVal !== 'walk-in') ? 'inline-flex' : 'none';
    }
}

function onCustomerChange() {
    updateLedgerButton();
    const id = document.getElementById('hdr-customer').value;
    const cust = CUSTOMERS.find(c => c.id === id);
    const cur = document.getElementById('hdr-currency').value;

    if (!cust || id === '') {
        ['fin-ledger','fin-checks','fin-total-debt','fin-credit-limit','fin-remaining'].forEach(el =>
            document.getElementById(el).textContent = '0'
        );
        document.getElementById('fin-status-msg').innerHTML =
            '<span class="status-dot neutral"></span> لم يتم اختيار عميل';
        return;
    }

    const totalDebt = cust.ledger + cust.checks;
    const remaining = cust.creditLimit - totalDebt;

    document.getElementById('fin-ledger').textContent = fmtNum(cust.ledger) + ' ' + cur;
    document.getElementById('fin-checks').textContent = fmtNum(cust.checks) + ' ' + cur;
    document.getElementById('fin-total-debt').textContent = fmtNum(totalDebt) + ' ' + cur;
    document.getElementById('fin-credit-limit').textContent = fmtNum(cust.creditLimit) + ' ' + cur;
    document.getElementById('fin-remaining').textContent = fmtNum(remaining) + ' ' + cur;

    // Status message
    const statusEl = document.getElementById('fin-status-msg');
    
    if (cust.status === 'blacklisted') {
        statusEl.innerHTML = `<span class="status-dot danger"></span> ⛔ تنبيه حرج: هذا العميل في القائمة السوداء!`;
        showToast('تحذير: هذا العميل في القائمة السوداء. تأكد من الإدارة قبل إتمام أي فاتورة آجلة له.', 'error', 5000);
    } else if (remaining > 20000) {
        statusEl.innerHTML = `<span class="status-dot good"></span> الائتمان جيد — متاح ${fmtNum(remaining)} ${cur}`;
    } else if (remaining > 0) {
        statusEl.innerHTML = `<span class="status-dot warn"></span> ⚠️ الائتمان منخفض — متاح ${fmtNum(remaining)} ${cur} فقط`;
    } else {
        statusEl.innerHTML = `<span class="status-dot danger"></span> 🚫 تم تجاوز حد الائتمان!`;
    }
}

function addNewCustomer() {
    const name = document.getElementById('new-cust-name').value.trim();
    const phone = document.getElementById('new-cust-phone').value.trim();
    const credit = parseNum(document.getElementById('new-cust-credit').value);
    if (!name) { showToast('❌ يرجى إدخال اسم العميل', 'error'); return; }

    const newId = 'c-' + String(Date.now()).slice(-6);
    const newCust = { id:newId, name, ledger:0, checks:0, creditLimit:credit };
    CUSTOMERS.push(newCust);

    selectCustomer(newId, name);

    closeModal('add-customer-modal');
    document.getElementById('new-cust-name').value = '';
    document.getElementById('new-cust-phone').value = '';
    document.getElementById('new-cust-credit').value = '';
    showToast(`✅ تم إضافة العميل: ${name}`);
}



function loadInvoiceFromStorage(invNo) {
    let str = localStorage.getItem('erp_inv_' + invNo);
    if (!str) {
        str = localStorage.getItem('erp_draft_' + invNo);
    }
    
    let data;
    if (str) {
        try { data = JSON.parse(str); } catch(e) {}
    }
    
    if (!data) {
        let allSales = window.getAllSalesInvoices();
        data = allSales.find(inv => inv.invoiceNo === invNo || inv.id === invNo);
    }
    
    if (!data) return false;
    
    try {
        // If loading a confirmed invoice, enter Edit Mode
        if (data.status === 'confirmed' || localStorage.getItem('erp_inv_' + invNo)) {
            currentViewedInvoiceNo = data.invoiceNo || data.id;
            showToast('✏️ أنت الآن في وضع التعديل للفاتورة الأصلية', 'warning', 4000);
        } else {
            currentViewedInvoiceNo = null;
        }

        // Reset form
        rows = [];
        rowIdCounter = 0;
        
        // Set Header
        document.getElementById('hdr-inv-no').value = data.invoiceNo;
        document.getElementById('inv-number').textContent = data.invoiceNo;
        if(data.date) document.getElementById('hdr-date').value = data.date;
        if(data.description) document.getElementById('hdr-description').value = data.description;
        if(data.notes) document.getElementById('inv-notes').value = data.notes;
        if(data.warehouse) document.getElementById('hdr-warehouse').value = data.warehouse;
        if(data.currency) document.getElementById('hdr-currency').value = data.currency;
        
        // Customer
        const custId = data.customer || data.customerId;
        if (custId) {
            const c = CUSTOMERS.find(x => String(x.id) === String(custId));
            if (c) selectCustomer(c.id, c.name);
        }
        
        // Rows
        const itemsList = data.items || data.products || [];
        if(itemsList && itemsList.length) {
            itemsList.forEach(i => {
                addRow();
                const r = rows[rows.length-1];
                const itemId = i.itemId || i.id || i.item_id;
                const selectedUnit = i.selectedUnit || i.unit || i.unitName;
                const customFactor = i.customFactor !== undefined ? i.customFactor : i.factor;
                const quantity = i.quantity !== undefined ? i.quantity : (i.qty !== undefined ? i.qty : 0);
                const customBaseQty = i.customBaseQty;
                const price = i.price !== undefined ? i.price : (i.rate !== undefined ? i.rate : 0);
                const fcPrice = i.fcPrice;
                const warehouseId = i.warehouseId || i.warehouse;
                const costCenterId = i.costCenterId || i.costCenter;

                if (itemId) updateRow(r.id, 'itemId', itemId);
                if (selectedUnit) updateRow(r.id, 'selectedUnit', selectedUnit);
                if (customFactor !== undefined) updateRow(r.id, 'customFactor', customFactor);
                if (quantity !== undefined) updateRow(r.id, 'quantity', quantity);
                if (customBaseQty !== undefined) updateRow(r.id, 'customBaseQty', customBaseQty);
                if (price !== undefined) updateRow(r.id, 'price', price);
                if (fcPrice !== undefined) updateRow(r.id, 'fcPrice', fcPrice);
                if (warehouseId) updateRow(r.id, 'warehouseId', warehouseId);
                if (costCenterId) updateRow(r.id, 'costCenterId', costCenterId);
                if (i.qrCode) updateRow(r.id, 'qrCode', i.qrCode);
            });
        }
        
        renderGrid();
        recalcAll();
        if (window.applyImmutabilityUI) window.applyImmutabilityUI(data.status);
        return true;
    } catch(e) {
        console.error('Error loading invoice', e);
        return false;
    }
}

// ════════════════════════════════════════
//  CUSTOMERS DROPDOWN LOGIC
// ════════════════════════════════════════
function renderCustomerDropdown(filter = '') {
    const listEl = document.getElementById('customer-dropdown-list');
    listEl.innerHTML = '';
    const term = filter.toLowerCase().trim();
    
    let matches = CUSTOMERS;
    if (term) {
        matches = CUSTOMERS.filter(c => {
            const searchStr = window.normalizeArabic ? window.normalizeArabic(c.name + ' ' + (c.phone || '') + ' ' + (c.email || '')) : (c.name + ' ' + (c.phone || '') + ' ' + (c.email || '')).toLowerCase();
            const normalizedTerm = window.normalizeArabic ? window.normalizeArabic(term) : term;
            return normalizedTerm.split(' ').every(word => searchStr.includes(word));
        });
    }

    if (matches.length === 0) {
        listEl.innerHTML = '<div class="custom-dropdown-empty">لا يوجد عميل بهذا الاسم</div>';
        return;
    }

    matches.forEach(c => {
        const item = document.createElement('div');
        item.className = 'custom-dropdown-item';
        item.textContent = c.name;
        item.onmousedown = () => selectCustomer(c.id, c.name); // mousedown to trigger before blur
        listEl.appendChild(item);
    });
}

function showCustomerDropdown() {
    renderCustomerDropdown(document.getElementById('hdr-customer-search').value);
    document.getElementById('customer-dropdown-list').classList.add('show');
}

function hideCustomerDropdownDelayed() {
    setTimeout(() => {
        const listEl = document.getElementById('customer-dropdown-list');
        if(listEl) listEl.classList.remove('show');
        
        const idVal = document.getElementById('hdr-customer').value;
        const searchVal = document.getElementById('hdr-customer-search').value.trim();
        if (idVal) {
            const cust = CUSTOMERS.find(c => c.id === idVal);
            if (cust && cust.name !== searchVal) {
                document.getElementById('hdr-customer-search').value = cust.name;
            }
        } else {
            // Allow walk-in customers or custom names without disappearing
            // document.getElementById('hdr-customer-search').value = '';
        }
    }, 150);
}

function filterCustomerDropdown() {
    document.getElementById('hdr-customer').value = '';
    onCustomerChange();
    renderCustomerDropdown(document.getElementById('hdr-customer-search').value);
    document.getElementById('customer-dropdown-list').classList.add('show');
}

function selectCustomer(id, name) {
    document.getElementById('hdr-customer').value = id;
    document.getElementById('hdr-customer-search').value = name;
    document.getElementById('customer-dropdown-list').classList.remove('show');
    onCustomerChange();
}

// ════════════════════════════════════════
//  ITEMS DROPDOWN LOGIC
// ════════════════════════════════════════
function renderItemDropdown(rowId, isMobile = false, filter = '') {
    const prefix = isMobile ? 'm-' : '';
    const listEl = document.getElementById(`${prefix}item-dropdown-list-${rowId}`);
    if (!listEl) return;
    
    listEl.innerHTML = '';
    const term = filter.toLowerCase().trim();
    
    let matches = ITEMS;
    if (term) {
        matches = ITEMS.filter(i => {
            const searchStr = window.normalizeArabic ? window.normalizeArabic(i.name + ' ' + (i.barcode || '') + ' ' + (i.code || '')) : (i.name + ' ' + (i.barcode || '') + ' ' + (i.code || '')).toLowerCase();
            const normalizedTerm = window.normalizeArabic ? window.normalizeArabic(term) : term;
            return normalizedTerm.split(' ').every(word => searchStr.includes(word));
        });
    }

    if (matches.length === 0) {
        listEl.innerHTML = '<div class="custom-dropdown-empty">لا توجد نتائج مطابقة.<br><small style="color:#888;">(حاول استخدام اسم آخر)</small></div>';
        return;
    }

    matches.forEach(i => {
        const div = document.createElement('div');
        div.className = 'custom-dropdown-item';
        div.textContent = i.name;
        div.onmousedown = () => {
            updateRow(rowId, 'itemId', i.id);
            renderGrid();
        };
        listEl.appendChild(div);
    });
}

function showItemDropdown(rowId, isMobile = false) {
    const prefix = isMobile ? 'm-' : '';
    // Always show all items when focusing to allow choosing a new item easily
    renderItemDropdown(rowId, isMobile, '');
    const listEl = document.getElementById(`${prefix}item-dropdown-list-${rowId}`);
    if (listEl) listEl.classList.add('show');
}

function hideItemDropdownDelayed(rowId, isMobile = false) {
    setTimeout(() => {
        const prefix = isMobile ? 'm-' : '';
        const listEl = document.getElementById(`${prefix}item-dropdown-list-${rowId}`);
        if(listEl) listEl.classList.remove('show');
        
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

// ════════════════════════════════════════
//  QUICK ITEM ADD LOGIC
// ════════════════════════════════════════
function renderQuickItemDropdown(filter = '') {
    const listEl = document.getElementById('quick-item-dropdown-list');
    if (!listEl) return;
    
    listEl.innerHTML = '';
    const term = filter.toLowerCase().trim();
    
    let matches = ITEMS;
    if (term) {
        matches = ITEMS.filter(i => {
            const searchStr = window.normalizeArabic ? window.normalizeArabic(i.name + ' ' + (i.barcode || '') + ' ' + (i.code || '')) : (i.name + ' ' + (i.barcode || '') + ' ' + (i.code || '')).toLowerCase();
            const normalizedTerm = window.normalizeArabic ? window.normalizeArabic(term) : term;
            return normalizedTerm.split(' ').every(word => searchStr.includes(word));
        });
    }

    if (matches.length === 0) {
        listEl.innerHTML = '<div class="custom-dropdown-empty">لا توجد نتائج مطابقة.<br><small style="color:#888;">(حاول استخدام اسم آخر)</small></div>';
        return;
    }

    matches.forEach(i => {
        const div = document.createElement('div');
        div.className = 'custom-dropdown-item';
        div.textContent = i.name;
        div.onmousedown = () => {
            selectQuickItem(i.id);
        };
        listEl.appendChild(div);
    });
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
    addRow();
    const lastRow = rows[rows.length - 1];
    updateRow(lastRow.id, 'itemId', itemId);
    
    const searchEl = document.getElementById('quick-item-search');
    if(searchEl) searchEl.value = '';
    const listEl = document.getElementById('quick-item-dropdown-list');
    if(listEl) listEl.classList.remove('show');
    
    renderGrid();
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
function addRow() {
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
    renderGrid();
    showToast('📦 تم إضافة صنف جديد', 'success', 1500);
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

    if (field === 'quantity' || field === 'price' || field === 'customFactor' || field === 'customBaseQty' || field === 'fcPrice') {
        row[field] = parseNum(value);
        if (field === 'quantity' || field === 'customFactor') {
            row.customBaseQty = undefined; // reset so it auto-calculates
        }
        if (field === 'fcPrice') {
            const exRate = parseNum(document.getElementById('hdr-exchange-rate').value) || 1;
            row.price = row.fcPrice * exRate;
        }
        if (field === 'price') {
            const exRate = parseNum(document.getElementById('hdr-exchange-rate').value) || 1;
            row.fcPrice = row.price / exRate;
        }
        if (field === 'customBaseQty') {
            const item = ITEMS.find(i => String(i.id) === String(row.itemId));
            let factor = row.customFactor !== undefined ? row.customFactor : 1;
            if (row.customFactor === undefined && item && row.selectedUnit && item.unitsArray && item.unitsArray.length > 0) {
                const su = item.unitsArray.find(u => u.name === row.selectedUnit);
                if (su) factor = su.factor;
            }
            const conv = item ? item.conversionFactor : 1;
            if (factor * conv > 0) {
                row.quantity = row.customBaseQty / (factor * conv);
            }
        }
    } else {
        row[field] = value;
        if (field === 'itemId') {
            row.customBaseQty = undefined;
            // Use already-mapped ITEMS (which has proper unitsArray), do NOT reload raw localStorage
            const item = ITEMS.find(i => String(i.id) === String(value));
            if (item) {
                row.price = item.price;
                // Default to first unit in unitsArray (the base unit)
                if (item.unitsArray && item.unitsArray.length > 0) {
                    row.selectedUnit = item.unitsArray[0].name;
                    row.customFactor = item.unitsArray[0].factor;
                } else {
                    row.selectedUnit = item.unit || '';
                    row.customFactor = 1;
                }
            }
        } else if (field === 'selectedUnit') {
            row.customBaseQty = undefined;
            const item = ITEMS.find(i => String(i.id) === String(row.itemId));
            if (item && item.unitsArray) {
                const su = item.unitsArray.find(u => u.name === value);
                if (su) {
                    row.customFactor = su.factor;
                }
            }
        }
    }
    // Live update without full re-render (keeps focus)
    updateRowCalcs(id);
    
    // Check stock warning
    if (field === 'quantity' || field === 'customBaseQty' || field === 'itemId' || field === 'selectedUnit') {
        const calcs = getRowCalcs(row);
        if (calcs.availQty !== '—' && calcs.availQty !== undefined && calcs.baseQty > calcs.availQty) {
            showToast(`⚠️ تحذير: الكمية المطلوبة تتجاوز المخزون المتاح للصنف`, 'warning', 3500);
        }
    }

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
    const whId = getResolvedWarehouse(row);
    const actualQty = item && item.actualStock && item.actualStock[whId] !== undefined ? item.actualStock[whId] : 0;
    const reservedQty = item && item.reservedStock && item.reservedStock[whId] !== undefined ? item.reservedStock[whId] : 0;
    const availQty = actualQty - reservedQty;
    return { total, baseQty, bundles, actualQty, availQty, unit: selectedUnitName, unitFactor: selectedUnitFactor };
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
    const priceEl = document.querySelector(`[data-price-input="${id}"]`);
    const qtyEl = document.querySelector(`[data-qty-input="${id}"]`);

    if (totalEl) totalEl.textContent = fmtNum(calcs.total);
    if (baseEl && document.activeElement !== baseEl) baseEl.value = fmtNum(calcs.baseQty);
    if (bundleEl) bundleEl.textContent = fmtNum(calcs.bundles);
    if (priceEl && document.activeElement !== priceEl) priceEl.value = fmtNum(row.price);
    if (qtyEl && document.activeElement !== qtyEl) qtyEl.value = Number.isInteger(row.quantity) ? row.quantity : parseFloat((row.quantity || 0).toFixed(4));

    const actualEl = document.querySelector(`[data-actual="${id}"]`);
    if (actualEl) {
        actualEl.textContent = calcs.actualQty === '—' ? '—' : fmtNum(calcs.actualQty);
    }

    if (availEl) {
        availEl.textContent = calcs.availQty === '—' ? '—' : fmtNum(calcs.availQty);
        availEl.className = 'g-readonly ' + (calcs.availQty !== '—' && calcs.availQty !== undefined && calcs.availQty < calcs.baseQty ? 'warn-val' : 'avail-val');
    }

    // Mobile
    const mTotal = document.querySelector(`[data-m-total="${id}"]`);
    if (mTotal) mTotal.textContent = fmtNum(calcs.total) + ' ' + getCurrency();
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
        empty.style.display = 'block';
        return;
    }
    empty.style.display = 'none';

    rows.forEach((row, idx) => {
        const item = ITEMS.find(i => String(i.id) === String(row.itemId));
        const calcs = getRowCalcs(row);

        let itemUnitsHtml = '';
        if (item && item.unitsArray && item.unitsArray.length > 0) {
            itemUnitsHtml = item.unitsArray.map(u => `<option value="${u.name}" ${row.selectedUnit === u.name ? 'selected' : ''}>${u.name}</option>`).join('');
        } else {
            itemUnitsHtml = `<option value="${item ? item.unit : ''}">${item ? item.unit : '—'}</option>`;
        }

        // ── Desktop Row ──
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><div class="row-num">${idx + 1}</div></td>
            <td style="position:relative;">
                <input type="text" class="g-input" id="item-search-${row.id}" placeholder="ابحث أو اختر الصنف..." 
                    value="${item ? item.name : ''}" autocomplete="new-password"
                    onfocus="this.select(); showItemDropdown(${row.id})" 
                    onblur="hideItemDropdownDelayed(${row.id})" 
                    oninput="filterItemDropdown(${row.id})">
                <div class="custom-dropdown-list" id="item-dropdown-list-${row.id}" style="text-align:right; min-width: 220px; white-space: normal;">
                    <!-- populated by JS -->
                </div>
            </td>
            <td>
                <select class="g-select" style="min-width: 80px;" onchange="updateRow(${row.id},'selectedUnit',this.value); renderGrid();" tabindex="-1">
                    ${itemUnitsHtml}
                </select>
            </td>
            <td><input type="text" inputmode="decimal" class="g-input" value="${row.customFactor !== undefined ? row.customFactor : calcs.unitFactor}" placeholder="1"
                onfocus="this.select()" oninput="updateRow(${row.id},'customFactor',this.value)"
                onblur="this.value=parseNum(this.value)||1" tabindex="-1"></td>
            <td><input type="text" inputmode="decimal" class="g-input" data-qty-input="${row.id}" value="${Number.isInteger(row.quantity) ? row.quantity : parseFloat((row.quantity || 0).toFixed(4)) || ''}" placeholder="0"
                onfocus="this.select()" oninput="updateRow(${row.id},'quantity',this.value)"
                onblur="this.value=parseNum(this.value)||''"></td>
            <td>
                <div style="display:flex; flex-direction:column; gap:4px; min-width: 150px;">
                    <div style="display:flex; align-items:center; gap:4px;">
                        <input type="text" inputmode="decimal" class="g-input" data-price-input="${row.id}" value="${fmtNum(row.price)}"
                            onfocus="this.select()" oninput="updateRow(${row.id},'price',this.value)"
                            onblur="this.value=fmtNum(parseNum(this.value))" style="flex:1;">
                        <button class="btn-icon" onclick="showPriceHistory(${row.id}, 'sales')" title="سجل أسعار الصنف للعميل" style="color:#38bdf8; background:rgba(56,189,248,0.1); border-radius:4px; padding:4px; border:1px solid rgba(56,189,248,0.2); cursor:pointer;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        </button>
                    </div>
                    <div style="display:flex; align-items:center; gap:4px; font-size:0.8rem;">
                        <span style="color:var(--text-muted); white-space:nowrap;">سعر أجنبي:</span>
                        <input type="text" inputmode="decimal" class="g-input" value="${fmtNum(row.fcPrice !== undefined ? row.fcPrice : (row.price / (parseNum(document.getElementById('hdr-exchange-rate').value)||1)))}"
                            onfocus="this.select()" oninput="updateRow(${row.id},'fcPrice',this.value)"
                            onblur="this.value=fmtNum(parseNum(this.value))" style="flex:1; color:#10b981; padding:2px 6px; font-size:0.85rem;" tabindex="-1">
                    </div>
                </div>
            </td>
            <td>
                <div style="display:flex; align-items:center; gap:4px; justify-content:center;">
                    <input type="text" inputmode="decimal" class="g-input" data-base-input="${row.id}" value="${fmtNum(calcs.baseQty)}" placeholder="0"
                        onfocus="this.select()" oninput="updateRow(${row.id},'customBaseQty',this.value)"
                        onblur="this.value=fmtNum(parseNum(this.value))" style="color:var(--primary-accent); font-weight:700; width:100%;" tabindex="-1">
                    <span style="font-size:11px; color:var(--text-muted); white-space:nowrap;">${item ? item.baseUnit : ''}</span>
                </div>
            </td>
            <td><span class="g-readonly ${calcs.availQty !== '—' && calcs.availQty !== undefined && calcs.availQty < calcs.baseQty ? 'warn-val' : 'avail-val'}" data-avail="${row.id}">${calcs.availQty === '—' ? '—' : fmtNum(calcs.availQty)}</span></td>
            <td>
                <select class="g-select" onchange="updateRow(${row.id},'warehouseId',this.value)" tabindex="-1">
                    <option value="">نفس الفاتورة ↩</option>
                    ${WAREHOUSES.map(w => `<option value="${w.id}" ${w.id === row.warehouseId ? 'selected' : ''}>${w.name}</option>`).join('')}
                </select>
            </td>
            <td><span class="g-readonly total-val" data-total="${row.id}">${fmtNum(calcs.total)}</span></td>
            <td>
                <div style="display: flex; gap: 5px; justify-content: center; align-items: center;">
                    <button type="button" class="add-row-btn" onclick="addRow()" title="إضافة سطر جديد" style="background: linear-gradient(135deg, rgba(16,185,129,0.25), rgba(5,150,105,0.35)); border: 1px solid rgba(16,185,129,0.5); color: #34d399; border-radius: 6px; padding: 6px 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s ease;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    </button>
                    <button class="del-btn" onclick="removeRow(${row.id})" title="حذف السطر" style="display: flex; align-items: center; justify-content: center;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                    </button>
                </div>
            </td>
        `;
        tbody.appendChild(tr);

        // ── Mobile Card ──
        const card = document.createElement('div');
        card.className = 'm-card';
        card.innerHTML = `
            <div class="m-card-num">${idx + 1}</div>
            <button class="m-card-del" onclick="removeRow(${row.id})" title="حذف">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
            </button>
            <div class="ctrl-group m-card-full" style="padding-top:4px; position:relative;">
                <label class="label">الصنف</label>
                <input type="text" class="ctrl-input" id="m-item-search-${row.id}" placeholder="ابحث أو اختر الصنف..." 
                    value="${item ? item.name : ''}" autocomplete="new-password"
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
                    <select class="ctrl-input" onchange="updateRow(${row.id},'selectedUnit',this.value); renderGrid();">
                        ${itemUnitsHtml}
                    </select>
                </div>
                <div class="ctrl-group">
                    <label class="label">التعادل</label>
                    <input type="text" inputmode="decimal" class="ctrl-input" value="${row.customFactor !== undefined ? row.customFactor : calcs.unitFactor}" placeholder="1"
                        onfocus="this.select()" oninput="updateRow(${row.id},'customFactor',this.value)"
                        onblur="this.value=parseNum(this.value)||1">
                </div>
                <div class="ctrl-group">
                    <label class="label">الكمية</label>
                    <input type="text" inputmode="decimal" class="ctrl-input" data-qty-input="${row.id}" value="${Number.isInteger(row.quantity) ? row.quantity : parseFloat((row.quantity || 0).toFixed(4)) || ''}" placeholder="0"
                        onfocus="this.select()" oninput="updateRow(${row.id},'quantity',this.value)">
                </div>
                <div class="ctrl-group">
                    <label class="label">السعر (محلي / أجنبي) <button class="btn-icon" onclick="showPriceHistory(${row.id}, 'sales')" title="سجل أسعار الصنف للعميل" style="color:#38bdf8; background:none; border:none; cursor:pointer; padding:0; margin-right:4px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg></button></label>
                    <div style="display:flex; gap:4px;">
                        <input type="text" inputmode="decimal" class="ctrl-input" value="${fmtNum(row.price)}" placeholder="0"
                            onfocus="this.select()" oninput="updateRow(${row.id},'price',this.value)"
                            onblur="this.value=fmtNum(parseNum(this.value))" style="flex:1;">
                        <input type="text" inputmode="decimal" class="ctrl-input" value="${fmtNum(row.fcPrice !== undefined ? row.fcPrice : (row.price / (parseNum(document.getElementById('hdr-exchange-rate').value)||1)))}" placeholder="أجنبي"
                            onfocus="this.select()" oninput="updateRow(${row.id},'fcPrice',this.value)"
                            onblur="this.value=fmtNum(parseNum(this.value))" style="flex:1; color:#10b981;">
                    </div>
                </div>
                <div class="ctrl-group">
                    <label class="label">عدد ${item ? item.baseUnit : ''}</label>
                    <input type="text" inputmode="decimal" class="ctrl-input" data-base-input="${row.id}" value="${fmtNum(calcs.baseQty)}" placeholder="0"
                        onfocus="this.select()" oninput="updateRow(${row.id},'customBaseQty',this.value)"
                        onblur="this.value=fmtNum(parseNum(this.value))" style="color:var(--primary-accent); font-weight:700;">
                </div>
                <div class="ctrl-group">
                    <label class="label">المخزن</label>
                    <select class="ctrl-input" onchange="updateRow(${row.id},'warehouseId',this.value)">
                        <option value="">الرئيسي ↩</option>
                        ${WAREHOUSES.map(w => `<option value="${w.id}" ${w.id === row.warehouseId ? 'selected' : ''}>${w.name}</option>`).join('')}
                    </select>
                </div>
                <div class="ctrl-group">
                    <label class="label">المتاح</label>
                    <div class="ctrl-input readonly" style="text-align:center;color:#38bdf8;">${calcs.availQty === '—' ? '—' : fmtNum(calcs.availQty)}</div>
                </div>
            </div>
            <div class="m-card-total" data-m-total="${row.id}">${fmtNum(calcs.total)} ${getCurrency()}</div>
        `;
        mCards.appendChild(card);
    });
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
function toggleTotRow(type) {
    const row = document.getElementById('row-tot-' + type);
    const btn = document.getElementById('btn-toggle-' + type);
    if (!row || !btn) return;

    if (row.style.display === 'none') {
        row.style.display = 'table-row';
        btn.classList.add('active');
        row.querySelector('.tot-input').focus();
    } else {
        row.style.display = 'none';
        btn.classList.remove('active');
        const inputLoc = document.getElementById('t-' + type + '-loc') || document.getElementById('t-' + type);
        const inputFc = document.getElementById('t-' + type + '-fc');
        if(inputLoc) inputLoc.value = '0';
        if(inputFc) inputFc.value = '0';
        recalcAll();
    }
    syncTotalsVisibility();
}

function syncTotalsVisibility() {
    const active = document.querySelectorAll('.tot-toggle-btn.active').length > 0;
    const gRow = document.getElementById('grand-total-row');
    if (gRow) gRow.style.background = active ? 'rgba(255, 255, 255, 0.03)' : 'transparent';
}

function syncLocal(type) {
    let locInput = document.getElementById('t-' + type + '-loc') || document.getElementById('t-' + type) || document.getElementById(type + '-amt') || (type === 'additions' ? document.getElementById('addition-amt') : null);
    let fcInput = document.getElementById('t-' + type + '-fc') || document.getElementById(type + '-amt-fc') || (type === 'additions' ? document.getElementById('addition-amt-fc') : null);
    if (!locInput || !fcInput) return;
    const exRate = parseNum(document.getElementById('hdr-exchange-rate').value) || 1;
    let fcVal = parseNum(fcInput.value);
    locInput.value = fmtNum(fcVal * exRate);
}

function syncFc(type) {
    let locInput = document.getElementById('t-' + type + '-loc') || document.getElementById('t-' + type) || document.getElementById(type + '-amt') || (type === 'additions' ? document.getElementById('addition-amt') : null);
    let fcInput = document.getElementById('t-' + type + '-fc') || document.getElementById(type + '-amt-fc') || (type === 'additions' ? document.getElementById('addition-amt-fc') : null);
    if (!locInput || !fcInput) return;
    const exRate = parseNum(document.getElementById('hdr-exchange-rate').value) || 1;
    let locVal = parseNum(locInput.value);
    fcInput.value = fmtNum(locVal / exRate);
}

function recalcAll() {
    const cur = getCurrency();
    const invTotalLoc = getInvoiceTotal(); // Local currency total
    const exRate = parseNum(document.getElementById('hdr-exchange-rate').value) || 1;
    const invTotalFc = invTotalLoc / exRate;
    
    // Add expenses
    const transportLoc = parseNum(document.getElementById('t-transport')?.value || 0);
    const laborLoc = parseNum(document.getElementById('t-labor')?.value || 0);
    const additionsLoc = parseNum(document.getElementById('addition-amt')?.value || document.getElementById('t-additions-loc')?.value || 0);
    const taxLoc = parseNum(document.getElementById('tax-amt')?.value || document.getElementById('t-tax-loc')?.value || 0);
    const discountLoc = parseNum(document.getElementById('discount-amt')?.value || document.getElementById('t-discount-loc')?.value || 0);

    const transportFc = parseNum(document.getElementById('t-transport-fc')?.value || 0);
    const laborFc = parseNum(document.getElementById('t-labor-fc')?.value || 0);
    const additionsFc = parseNum(document.getElementById('addition-amt-fc')?.value || document.getElementById('t-additions-fc')?.value || 0);
    const taxFc = parseNum(document.getElementById('tax-amt-fc')?.value || document.getElementById('t-tax-fc')?.value || 0);
    const discountFc = parseNum(document.getElementById('discount-amt-fc')?.value || document.getElementById('t-discount-fc')?.value || 0);

    const grandLoc = invTotalLoc + transportLoc + laborLoc + additionsLoc + taxLoc - discountLoc;
    const grandFc = invTotalFc + transportFc + laborFc + additionsFc + taxFc - discountFc;

    // Update UI
    const grandLocEl = document.getElementById('t-grand-dynamic-loc');
    const grandFcEl = document.getElementById('t-grand-dynamic-fc');
    const footerGrand = document.getElementById('footer-grand');

    if (grandLocEl) {
        if (typeof window.animateValue === 'function') {
            window.animateValue(grandLocEl, grandLoc, 600, 2, (n, d) => fmtNum(n));
        } else {
            grandLocEl.textContent = fmtNum(grandLoc);
        }
    }
    
    if (grandFcEl) {
        if (typeof window.animateValue === 'function') {
            window.animateValue(grandFcEl, grandFc, 600, 2, (n, d) => fmtNum(n));
        } else {
            grandFcEl.textContent = fmtNum(grandFc);
        }
    }

    if (footerGrand) {
        footerGrand.textContent = fmtNum(grandLoc) + ' ' + (cur === 'SDG' ? 'SDG' : 'SDG'); // the footer often shows local currency
    }
}

// ════════════════════════════════════════
//  SAVE / SUBMIT
// ════════════════════════════════════════
function saveDraft() {
    if (rows.length === 0) { showToast('⚠️ لا توجد أصناف لحفظها', 'warning'); return; }
    const data = {
        createdBy: (JSON.parse(localStorage.getItem('user')) || {}).id || 'unknown',
        invoiceNo: document.getElementById('hdr-inv-no').value,
        date: document.getElementById('hdr-date').value,
        customer: document.getElementById('hdr-customer').value,
        saleType: currentSaleType,
        currency: getCurrency(),
        exchangeRate: document.getElementById('hdr-exchange-rate').value,
        paymentMethod: document.getElementById('hdr-payment-method').value,
        warehouse: document.getElementById('hdr-warehouse').value,
        description: document.getElementById('hdr-description').value,
        items: rows,
        notes: document.getElementById('inv-notes').value,
        status: 'draft'
    };
    localStorage.setItem('erp_draft_' + data.invoiceNo, JSON.stringify(data));
    showToast('📑 تم حفظ المسودة بنجاح', 'success', 2500);
}

function submitInvoice(ignoreWarnings = false) {
    if (currentViewedInvoiceNo) {
        // Edit mode check
        const invDate = document.getElementById('hdr-date').value;
        if (!window.canEditRecord(invDate, 'sales')) {
            return; // blocked by policy
        }
    }

    const custId = document.getElementById('hdr-customer').value;
    if (!custId) { showToast('❌ يرجى تحديد العميل لتأكيد الفاتورة', 'error'); return; }

    if (rows.length === 0) { showToast('❌ لا يمكن تأكيد فاتورة فارغة', 'error'); return; }

    const hasEmptyItems = rows.some(r => !r.itemId);
    if (hasEmptyItems) { showToast('⚠️ يرجى اختيار الصنف لكل سطر', 'warning'); return; }

    const hasZeroQty = rows.some(r => r.quantity <= 0);
    if (hasZeroQty) { showToast('⚠️ الكمية يجب أن تكون أكبر من صفر', 'warning'); return; }

    const paymentMethod = document.getElementById('hdr-payment-method').value;
    const cust = CUSTOMERS.find(c => c.id === custId);

    // --- Sales Return Validation: Ensure returned qty does not exceed original invoice qty (if linked) ---
    let warnings = [];
    if (!ignoreWarnings) {
        for (const row of rows) {
            const item = ITEMS.find(i => String(i.id) === String(row.itemId));
            if (!item) continue;
            if (row.origMaxQty !== undefined && row.origMaxQty > 0 && row.quantity > row.origMaxQty) {
                warnings.push(`الصنف "<strong>${item.name}</strong>": الكمية المرتجعة (<strong>${fmtNum(row.quantity)}</strong>) أكبر من الكمية المباعة في الفاتورة الأصلية (<strong>${fmtNum(row.origMaxQty)}</strong>).`);
            }
        }
        if (warnings.length > 0) {
            showConfirmWarningModal(warnings);
            return;
        }
    }
    const _docDateStr = document.getElementById('hdr-date') ? document.getElementById('hdr-date').value : new Date().toISOString().split('T')[0];
    if (!window.canCreateRecord(_docDateStr)) return;

    if (window.isSubmitting) return;
    window.isSubmitting = true;
    setTimeout(() => { window.isSubmitting = false; }, 2000);

    // Commit the invoice number
    let committedNo;
    if (currentViewedInvoiceNo) {
        committedNo = currentViewedInvoiceNo; // keep old number in edit mode
    } else {
        committedNo = commitInvoiceNumber(currentSaleType); // increment
    }
    const cur = getCurrency();
    const grandLocEl = document.getElementById('t-grand-dynamic-loc');
    const grandTotal = grandLocEl ? parseNum(grandLocEl.textContent) : 0;

    // 🛡️ Enterprise Financial Approval Limits Enforcement (Discount & Invoice Amount)
    if (window.MagaieesPermissions && typeof window.MagaieesPermissions.checkFinancialLimits === 'function' && !window.managerOverrideBypass) {
        const invTotalVal = typeof getInvoiceTotal === 'function' ? getInvoiceTotal() : grandTotal;
        const discountAmt = parseNum(document.getElementById('discount-amt')?.value || document.getElementById('t-discount-loc')?.value || 0);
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
        const invCheck = window.MagaieesPermissions.checkFinancialLimits('invoice_amount', grandTotal);
        if (!invCheck.allowed) {
            window.isSubmitting = false;
            window.MagaieesPermissions.requestManagerApproval({
                actionType: 'invoice_amount_exceeded',
                details: `إصدار فاتورة مبيعات بقيمة (${grandTotal.toLocaleString('en-US')} ${cur}) وهو أعلى من السقف المالي للمستخدم (${invCheck.maxAllowed.toLocaleString('en-US')} ${cur}).`,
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

    // Save invoice data
    let dueDateValue = null;
    if (document.getElementById('hdr-payment-method').value === 'credit') {
        dueDateValue = document.getElementById('hdr-due-date').value;
    }

    const data = {
        createdBy: (JSON.parse(localStorage.getItem('user')) || {}).id || 'unknown',
        invoiceNo: committedNo,
        date: document.getElementById('hdr-date').value,
        time: new Date().toLocaleTimeString('en-GB', {hour: '2-digit', minute:'2-digit'}),
        dueDate: dueDateValue,
        customer: custId,
        costCenter: document.getElementById('hdr-cost-center').value,
        gpsLocation: {
            lat: document.getElementById('hdr-gps-lat').value,
            lng: document.getElementById('hdr-gps-lng').value
        },
        saleType: currentSaleType,
        currency: cur,
        exchangeRate: document.getElementById('hdr-exchange-rate').value,
        paymentMethod: paymentMethod,
        warehouse: document.getElementById('hdr-warehouse').value,
        description: document.getElementById('hdr-description').value,
        items: rows.map(r => ({...r})),
        notes: document.getElementById('inv-notes').value,
        
        // New totals mapping
        subTotal: getInvoiceTotal(),
        transportAmt: parseNum(document.getElementById('t-transport')?.value || 0),
        laborAmt: parseNum(document.getElementById('t-labor')?.value || 0),
        additionAmt: parseNum(document.getElementById('t-additions-loc')?.value || 0),
        vatAmount: parseNum(document.getElementById('t-tax-loc')?.value || 0),
        discount: parseNum(document.getElementById('t-discount-loc')?.value || 0),
        grandTotal: grandTotal,
        origInvoiceNo: document.getElementById('hdr-orig-inv-no') ? document.getElementById('hdr-orig-inv-no').value.trim() : '',
        returnReason: document.getElementById('hdr-return-reason') ? document.getElementById('hdr-return-reason').value : 'أخرى',
        returnCondition: document.getElementById('hdr-return-condition') ? document.getElementById('hdr-return-condition').value : 'good',
        isReturn: true,
        type: 'return',
        status: 'confirmed'
    };

    // Update Bank/Safe balance
    const paymentAccountId = document.getElementById('hdr-payment-account').value;
    const grandAmount = parseNum(grandTotal);
    let usedAccountName = '';
    
    if (paymentMethod !== 'credit' && paymentAccountId) {
        let banks = [];
        try { banks = JSON.parse(localStorage.getItem('erp_banks_v1')) || []; } catch(e) {}
        let bIdx = banks.findIndex(b => b.id === paymentAccountId);
        
        // If not found in banks, check safes
        if (bIdx === -1) {
            try { 
                let safes = JSON.parse(localStorage.getItem('erp_safes_v1')) || []; 
                bIdx = safes.findIndex(s => s.id === paymentAccountId);
                if (bIdx > -1) {
                    let currentBalance = parseFloat(safes[bIdx].currentBalance);
                    if (isNaN(currentBalance)) {
                        currentBalance = parseFloat(safes[bIdx].openingBalance) || 0;
                    }
                    // Subtract grandAmount because it is a return (paying cash out of safe/bank to customer)
                    safes[bIdx].currentBalance = currentBalance - grandAmount;
                    localStorage.setItem('erp_safes_v1', JSON.stringify(safes));
                    data.paymentAccountId = paymentAccountId;
                    usedAccountName = safes[bIdx].name || safes[bIdx].safeName;
                }
            } catch(e) {}
        } else {
            let currentBalance = parseFloat(banks[bIdx].currentBalance);
            if (isNaN(currentBalance)) {
                currentBalance = parseFloat(banks[bIdx].openingBalance) || 0;
            }
            // Subtract grandAmount because it is a return
            banks[bIdx].currentBalance = currentBalance - grandAmount;
            localStorage.setItem('erp_banks_v1', JSON.stringify(banks));
            data.paymentAccountId = paymentAccountId;
            usedAccountName = banks[bIdx].name || banks[bIdx].bankName;
        }
    }

    localStorage.setItem('erp_inv_' + committedNo, JSON.stringify(data));
    if (window.logSystemAction) window.logSystemAction(currentViewedInvoiceNo ? 'تعديل فاتورة' : 'إنشاء فاتورة', 'SALES', 'رقم الفاتورة: ' + committedNo);

    // Append or Update global sales invoices array for inventory calculation
    let allSales = JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || [];
    data.type = 'return'; // Mark as return for general-ledger.js
    if (currentViewedInvoiceNo) {
        const idx = allSales.findIndex(inv => inv.invoiceNo === currentViewedInvoiceNo);
        if (idx !== -1) allSales[idx] = data;
        else allSales.push(data);
    } else {
        allSales.push(data);
    }
    localStorage.setItem('erp_sales_invoices_v1', JSON.stringify(allSales));

    // Update Customer Balance (Debt)
    if (paymentMethod === 'credit' && custId && custId !== 'walk-in') {
        let customers = JSON.parse(localStorage.getItem('erp_customers_v1')) || [];
        const cIdx = customers.findIndex(c => c.id === custId);
        if (cIdx > -1) {
            let currentBalance = parseFloat(customers[cIdx].currentBalance);
            if (isNaN(currentBalance)) currentBalance = 0;
            // Subtract grandAmount because it is a return (crediting the customer's account)
            customers[cIdx].currentBalance = currentBalance - grandAmount;
            localStorage.setItem('erp_customers_v1', JSON.stringify(customers));
        }
    }

    // Restore to local inventory cache and live objects (erp_inventory_v1 + erp_items_v1)
    let currentInvData = JSON.parse(localStorage.getItem('erp_inventory_v1')) || [];
    let erpItemsMaster = JSON.parse(localStorage.getItem('erp_items_v1') || '[]');
    const mainWh = document.getElementById('hdr-warehouse').value;
    const returnCond = document.getElementById('hdr-return-condition')?.value || 'good';
    for (const row of rows) {
        const item = ITEMS.find(i => String(i.id) === String(row.itemId));
        if (!item) continue;
        const calcs = getRowCalcs(row);
        const whId = row.warehouseId || mainWh;
        const whName = WAREHOUSES.find(w => w.id === whId)?.name || 'المخزن الرئيسي';
        
        if (returnCond === 'good') {
            let itemInv = currentInvData.find(inv => String(inv.itemId) === String(row.itemId) && inv.warehouse === whName);
            if (itemInv) {
                itemInv.qty = (parseFloat(itemInv.qty) || parseFloat(itemInv.quantity) || 0) + calcs.baseQty;
            } else {
                currentInvData.push({ itemId: row.itemId, warehouse: whName, qty: calcs.baseQty, minQty: 10 });
            }
            if (item.actualStock && item.actualStock[whId] !== undefined) {
                item.actualStock[whId] += calcs.baseQty;
            } else if (item.actualStock) {
                item.actualStock[whId] = calcs.baseQty;
            }
        }

        const mIdx = erpItemsMaster.findIndex(x => String(x.id) === String(row.itemId));
        if (mIdx !== -1) {
            const mItem = erpItemsMaster[mIdx];
            if (!mItem.stock || typeof mItem.stock !== 'object') mItem.stock = {};
            if (returnCond === 'good') {
                mItem.stock[whId] = (parseFloat(mItem.stock[whId]) || 0) + calcs.baseQty;
                if (mItem.actualStock && typeof mItem.actualStock === 'object') {
                    mItem.actualStock[whId] = (parseFloat(mItem.actualStock[whId]) || 0) + calcs.baseQty;
                }
                const totalReal = Object.entries(mItem.stock)
                    .filter(([k]) => k !== 'PENDING_RECEIPT')
                    .reduce((acc, [, v]) => acc + (parseFloat(v) || 0), 0);
                mItem.currentStock = totalReal;
                mItem.quantity = totalReal;
                if (Array.isArray(mItem.units) && mItem.units[0]) {
                    mItem.units[0].stock = totalReal;
                }
            } else {
                if (!mItem.damagedStock || typeof mItem.damagedStock !== 'object') mItem.damagedStock = {};
                mItem.damagedStock[whId] = (parseFloat(mItem.damagedStock[whId]) || 0) + calcs.baseQty;
            }
            erpItemsMaster[mIdx] = mItem;
        }
    }
    localStorage.setItem('erp_inventory_v1', JSON.stringify(currentInvData));
    localStorage.setItem('erp_items_v1', JSON.stringify(erpItemsMaster));
    if (typeof window.logSystemAction === 'function') {
        window.logSystemAction('اعتماد مرتجع مبيعات (Credit Note)', 'المبيعات', committedNo, `مرتجع مبيعات رقم ${committedNo} بقيمة ${fmtNum(grandTotal)} ${cur} (${returnCond === 'good' ? 'سليم للمخزن' : 'تالف للفحص'})`);
    }

    // Show professional success modal (we can pass the warnings array so it still shows them if desired)
    // To grab the actual warnings to display in success modal, we need to generate them again if ignoreWarnings is true.
    let finalWarnings = [];
    if (ignoreWarnings) {
        const mainWh = document.getElementById('hdr-warehouse').value;
        for (const row of rows) {
            const item = ITEMS.find(i => String(i.id) === String(row.itemId));
            if (!item) continue;
            const calcs = getRowCalcs(row);
            if (calcs.availQty !== '—' && calcs.availQty !== undefined && calcs.baseQty > calcs.availQty) {
                const diff = calcs.baseQty - calcs.availQty;
                finalWarnings.push(`الصنف "<strong>${item.name}</strong>" تجاوز المخزون بمقدار <strong>${fmtNum(diff)} ${item.baseUnit || 'وحدة أساسية'}</strong>`);
            }
        }
        const custId = document.getElementById('hdr-customer').value;
        const cust = CUSTOMERS.find(c => c.id === custId);
        if (cust && cust.id !== 'walk-in' && cust.creditLimit > 0) {
            const totalDebt = cust.ledger + cust.checks;
            const remaining = cust.creditLimit - totalDebt;
            const grand = parseNum((document.getElementById('t-grand-dynamic-loc')?.textContent || document.getElementById('footer-grand')?.textContent || '0'));
            if (grand > remaining) {
                const diff = grand - remaining;
                const cur = getCurrency();
                finalWarnings.push(`الفاتورة تجاوزت حد الائتمان بمقدار <strong>${fmtNum(diff)} ${cur}</strong>`);
            }
        }
    }

    if (usedAccountName) {
        showToast(`💸 تم صرف مبلغ الاسترداد (${fmtNum(grandAmount)} ${cur}) للعميل من حساب: ${usedAccountName}`, 'success', 5000);
    }

    onSuccessNewInvoice(false);
    showSuccessModal(committedNo, grandTotal, cur, finalWarnings);

    // In production: POST to API
    // fetch('/api/v1/sales/invoices', { method:'POST', body:JSON.stringify(data) })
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
function confirmDeleteTransaction() {
    const existing = document.getElementById('delete-confirm-overlay');
    if (existing) existing.remove();

    const overlay = document.createElement('div');
    overlay.id = 'delete-confirm-overlay';
    overlay.className = 'modal-overlay';
    overlay.innerHTML = `
        <div class="modal-card" style="max-width: 400px; border-color: rgba(239,68,68,0.4);">
            <div class="modal-header" style="border-bottom-color: rgba(239,68,68,0.2);">
                <h3 style="color: #f87171; display:flex; align-items:center; gap:8px;">
                    <span>⚠️</span> تأكيد الحذف
                </h3>
                <button class="modal-close" onclick="closeDeleteConfirmModal()">✕</button>
            </div>
            <div class="modal-body" style="color: #f1f5f9; font-size: 0.95rem; line-height: 1.6; text-align: center;">
                <p>هل أنت متأكد أنك تريد حذف هذه العملية ومسح جميع البيانات؟</p>
                <p style="color: #cbd5e1; font-size: 0.85rem; margin-top: 8px;">لا يمكن التراجع عن هذا الإجراء.</p>
            </div>
            <div class="modal-footer" style="display:flex; justify-content:center; gap:15px; border-top-color: rgba(239,68,68,0.2);">
                <button class="btn btn-ghost" onclick="closeDeleteConfirmModal()">إلغاء</button>
                <button class="btn btn-primary" style="background: linear-gradient(135deg, rgba(239,68,68,0.2), rgba(185,28,28,0.12)); border-color: rgba(239,68,68,0.4); color: #f87171;" onclick="executeDeleteTransaction()">نعم، احذف العملية</button>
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

function executeDeleteTransaction() {
    closeDeleteConfirmModal();
    
    const currentInvNo = document.getElementById('hdr-inv-no').value;
    if (!currentInvNo) return;

    let oldInvStr = localStorage.getItem('erp_inv_' + currentInvNo);
    let oldInv = null;
    if (oldInvStr) {
        try { oldInv = JSON.parse(oldInvStr); } catch(e) {}
    }
    
    if (!oldInv) {
        let allSales = window.getAllSalesInvoices();
        oldInv = allSales.find(inv => inv.invoiceNo === currentInvNo || inv.id === currentInvNo);
    }

    if (!oldInv) {
        localStorage.removeItem('erp_draft_' + currentInvNo);
        onSuccessNewInvoice(); 
        showToast('🗑️ تم مسح مسودة المرتجع', 'success');
        return;
    }
    const grandAmount = parseFloat(oldInv.grandTotal) || 0;

    // 1. Revert Customer Balance (since return subtracted debt, deleting the return adds it back)
    if (oldInv.paymentMethod === 'credit' && oldInv.customer && oldInv.customer !== 'walk-in') {
        let customers = (JSON.parse(localStorage.getItem('erp_customers_v1') || '[]')).filter(x => !x.deleted);
        const cIdx = customers.findIndex(c => String(c.id) === String(oldInv.customer));
        if (cIdx > -1) {
            let currentBalance = parseFloat(customers[cIdx].currentBalance) || 0;
            customers[cIdx].currentBalance = currentBalance + grandAmount;
            localStorage.setItem('erp_customers_v1', JSON.stringify(customers));
        }
    }

    // 2. Revert Bank/Safe Balance (since return paid cash out, deleting the return restores cash)
    if (oldInv.paymentMethod !== 'credit' && oldInv.paymentAccountId) {
        let banks = JSON.parse(localStorage.getItem('erp_banks_v1') || '[]');
        const bIdx = banks.findIndex(b => String(b.id) === String(oldInv.paymentAccountId));
        if (bIdx > -1) {
            let currentBalance = parseFloat(banks[bIdx].currentBalance) || 0;
            banks[bIdx].currentBalance = currentBalance + grandAmount;
            localStorage.setItem('erp_banks_v1', JSON.stringify(banks));
        } else {
            let safes = JSON.parse(localStorage.getItem('erp_safes_v1') || '[]');
            const sIdx = safes.findIndex(s => String(s.id) === String(oldInv.paymentAccountId));
            if (sIdx > -1) {
                let currentBalance = parseFloat(safes[sIdx].currentBalance) || 0;
                safes[sIdx].currentBalance = currentBalance + grandAmount;
                localStorage.setItem('erp_safes_v1', JSON.stringify(safes));
            }
        }
    }

    // 3. Revert Inventory & erp_items_v1 (since return added stock or damagedStock, deleting deducts it back)
    let currentInvData = JSON.parse(localStorage.getItem('erp_inventory_v1') || '[]');
    let erpItemsMaster = JSON.parse(localStorage.getItem('erp_items_v1') || '[]');
    const mainWh = oldInv.warehouse || 'wh-001';
    if (oldInv.items && Array.isArray(oldInv.items)) {
        for (const row of oldInv.items) {
            const item = ITEMS.find(i => String(i.id) === String(row.itemId));
            const mItem = erpItemsMaster.find(i => i && String(i.id) === String(row.itemId));
            if (!item && !mItem) continue;
            
            let selectedUnitFactor = row.customFactor !== undefined ? row.customFactor : 1;
            let baseQty = row.customBaseQty !== undefined ? row.customBaseQty : (row.quantity * selectedUnitFactor * ((item && item.conversionFactor) || 1));

            const whId = row.warehouseId || mainWh;
            const whName = WAREHOUSES.find(w => w.id === whId)?.name || 'المخزن الرئيسي';
            const isDamaged = String(row.condition || row.returnCondition || '').toLowerCase() === 'damaged' || row.isDamaged === true;
            
            if (!isDamaged) {
                let itemInv = currentInvData.find(inv => String(inv.itemId) === String(row.itemId) && inv.warehouse === whName);
                if (itemInv) {
                    itemInv.qty = Math.max(0, (parseFloat(itemInv.qty) || parseFloat(itemInv.quantity) || 0) - baseQty);
                }
                if (item && item.actualStock && item.actualStock[whId] !== undefined) {
                    item.actualStock[whId] = Math.max(0, item.actualStock[whId] - baseQty);
                }
                if (mItem) {
                    if (!mItem.stock || typeof mItem.stock !== 'object') mItem.stock = {};
                    mItem.stock[whId] = Math.max(0, (parseFloat(mItem.stock[whId]) || 0) - baseQty);
                    const totR = Object.entries(mItem.stock).filter(([k]) => k !== 'PENDING_RECEIPT').reduce((a, [, v]) => a + (parseFloat(v) || 0), 0);
                    mItem.currentStock = totR;
                    mItem.quantity = totR;
                }
            } else if (mItem) {
                mItem.damagedStock = Math.max(0, (parseFloat(mItem.damagedStock) || 0) - baseQty);
            }
        }
    }
    localStorage.setItem('erp_inventory_v1', JSON.stringify(currentInvData));
    localStorage.setItem('erp_items_v1', JSON.stringify(erpItemsMaster));
    if (typeof window.rebuildGLFromAllTables === 'function') window.rebuildGLFromAllTables(false);

    // 4. Mark deleted in sales invoices list
    let allSales = JSON.parse(localStorage.getItem('erp_sales_invoices_v1') || '[]');
    const salesIdx = allSales.findIndex(inv => inv.invoiceNo === currentInvNo);
    if (salesIdx > -1) {
        allSales[salesIdx].deleted = true;
        allSales[salesIdx].updatedAt = Date.now();
        localStorage.setItem('erp_sales_invoices_v1', JSON.stringify(allSales));
    }

    localStorage.removeItem('erp_inv_' + currentInvNo);
    localStorage.removeItem('erp_draft_' + currentInvNo);

    onSuccessNewInvoice();
    if (typeof updateSalesReturnHistoryCount === 'function') updateSalesReturnHistoryCount();
    showToast('🗑️ تم حذف إشعار المرتجع وإلغاء جميع تأثيراته المالية والمخزنية بنجاح', 'success');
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
            <div style="margin-top: 15px; padding: 12px; background: rgba(245,158,11,0.1); border: 1px solid rgba(245,158,11,0.3); border-radius: 8px; text-align: right;">
                <strong style="color: #fbbf24; font-size: 0.85rem; display: flex; align-items: center; gap: 6px;">
                    <span>⚠️</span> تنبيهات أثناء الحفظ:
                </strong>
                <ul style="color: #f1f5f9; font-size: 0.8rem; margin-top: 8px; padding-right: 24px; line-height: 1.5;">
                    ${warnings.map(w => `<li style="margin-bottom: 4px;">${w}</li>`).join('')}
                </ul>
            </div>
        `;
    }

    const overlay = document.createElement('div');
    overlay.id = 'success-modal-overlay';
    overlay.className = 'success-overlay';
    overlay.innerHTML = `
        <div class="success-card">
            <div class="success-check-wrap">
                <div class="success-check-circle">
                    <svg class="success-check-svg" viewBox="0 0 52 52">
                        <circle class="check-circle" cx="26" cy="26" r="25" fill="none"/>
                        <path class="check-mark" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
                    </svg>
                </div>
            </div>
            <h2 class="success-title">🎉 تم الحفظ بنجاح!</h2>
            <p class="success-inv-no">رقم الفاتورة: <strong>#${invoiceNo}</strong></p>
            <div class="success-amount-box">
                <div class="success-amount-label">إجمالي المبلغ</div>
                <div class="success-amount-value">${grandTotal}</div>
            </div>
            ${warningsHtml}
            <div class="success-actions" style="margin-top: 20px;">
                <button class="btn btn-ghost success-btn" onclick="onSuccessNewInvoice()">عملية جديدة</button>
                <button class="btn btn-success success-btn" onclick="onSuccessDone()">قائمة المبيعات</button>
            </div>
        </div>
    `;
    document.body.appendChild(overlay);

    // Trigger animation
    requestAnimationFrame(() => overlay.classList.add('visible'));
}

function onSuccessNewInvoice(closeModalFlag = true) {
    currentViewedInvoiceNo = null; // Reset edit mode
    // Close modal
    if (closeModalFlag) {
        const overlay = document.getElementById('success-modal-overlay');
        if (overlay) { overlay.classList.remove('visible'); setTimeout(() => overlay.remove(), 400); }
    }

    // Reset form for new invoice
    rows = [];
    rowIdCounter = 0;
    document.getElementById('hdr-customer').value = '';
    document.getElementById('hdr-customer-search').value = '';
    document.getElementById('inv-notes').value = '';
    ['discount-amt','discount-pct','tax-amt','tax-pct','addition-amt','addition-pct','t-labor','t-transport'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '0';
    });
    if (document.getElementById('hdr-orig-inv-no')) document.getElementById('hdr-orig-inv-no').value = '';
    if (document.getElementById('hdr-description')) document.getElementById('hdr-description').value = '';
    const badge = document.getElementById('sr-linked-badge');
    if (badge) { badge.style.display = 'none'; badge.textContent = ''; }
    if (typeof updateSalesReturnHistoryCount === 'function') updateSalesReturnHistoryCount();
    onCustomerChange();

    // Show the NEXT invoice number (peeked, not committed)
    const nextNo = peekNextInvoiceNumber(currentSaleType);
    document.getElementById('inv-number').textContent = nextNo;
    document.getElementById('hdr-inv-no').value = nextNo;

    renderGrid();
    recalcAll();
}

function onSuccessDone() {
    const overlay = document.getElementById('success-modal-overlay');
    if (overlay) { overlay.classList.remove('visible'); setTimeout(() => overlay.remove(), 400); }
    // In production: navigate to sales list
    // window.location.href = 'sales-list.html';
    showToast('📋 قائمة المبيعات (قيد التطوير)', 'warning');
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
    let invoices = window.getAllSalesInvoices();
    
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
    const grandTotal = (document.getElementById('t-grand-dynamic-loc')?.textContent || document.getElementById('footer-grand')?.textContent || '0');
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
        
        let noteTitle = 'إذن استلام مرتجع مخزني (إدخال بضاعة مستردة للمخزن)';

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






// ════════════════════════════════════════════════════════════════════════
//  WORLD-CLASS SALES RETURN HUB (استدعاء فواتير المبيعات + سجل المرتجعات)
// ════════════════════════════════════════════════════════════════════════
let currentSrHubMode = 'editor';

function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('visible');
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('visible');
}

function updateSalesReturnHistoryCount() {
    const countEl = document.getElementById('sr-history-count');
    if (!countEl) return;
    try {
        const all = window.getAllSalesInvoices().filter(inv => !inv.deleted && (inv.type === 'return' || inv.isReturn === true || String(inv.invoiceNo || '').startsWith('RET') || String(inv.invoiceNo || '').startsWith('SR')));
        countEl.textContent = all.length;
    } catch (e) {
        countEl.textContent = '0';
    }
}

function toggleSalesReturnHub(mode) {
    currentSrHubMode = mode;
    ['editor', 'invoices', 'history'].forEach(m => {
        const btn = document.getElementById('btn-sr-mode-' + m);
        if (btn) btn.classList.toggle('active', m === mode);
    });
    const drawer = document.getElementById('sr-hub-drawer');
    if (!drawer) return;
    if (mode === 'editor') {
        drawer.classList.remove('open');
        return;
    }
    drawer.classList.add('open');
    const titleEl = document.getElementById('sr-hub-title');
    if (titleEl) {
        titleEl.innerHTML = mode === 'invoices'
            ? '🔍 اختر فاتورة مبيعات أصلية لاسترداد بضاعتها (استرداد كلي أو جزئي بضغطة واحدة)'
            : '📋 سجل مرتجعات المبيعات وإشعارات الدائن المعتمدة';
    }
    renderSalesReturnHubTable();
}

function renderSalesReturnHubTable() {
    const thead = document.getElementById('sr-hub-thead');
    const tbody = document.getElementById('sr-hub-tbody');
    const searchVal = (document.getElementById('sr-hub-search')?.value || '').trim().toLowerCase();
    if (!thead || !tbody) return;

    const allInvs = window.getAllSalesInvoices().filter(inv => !inv.deleted);

    if (currentSrHubMode === 'invoices') {
        thead.innerHTML = `
            <tr>
                <th>رقم الفاتورة</th>
                <th>التاريخ</th>
                <th>اسم العميل</th>
                <th>عدد الأصناف</th>
                <th>إجمالي الفاتورة</th>
                <th>طريقة الدفع</th>
                <th style="text-align:center;">إجراء الاسترداد</th>
            </tr>
        `;
        const salesOnly = allInvs.filter(inv => inv.type !== 'return' && !inv.isReturn);
        const filtered = salesOnly.filter(inv => {
            if (!searchVal) return true;
            const cObj = CUSTOMERS.find(c => String(c.id) === String(inv.customer || inv.customerId));
            const cName = (inv.customerName || cObj?.name || 'عميل نقدي').toLowerCase();
            const no = String(inv.invoiceNo || inv.id || '').toLowerCase();
            return no.includes(searchVal) || cName.includes(searchVal);
        }).slice(0, 60);

        if (filtered.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" style="text-align:center; padding:22px; color:#94a3b8;">لا توجد فواتير مبيعات مطابقة للبحث</td></tr>`;
            return;
        }

        tbody.innerHTML = filtered.map(inv => {
            const invNo = inv.invoiceNo || inv.id || '—';
            const cObj = CUSTOMERS.find(c => String(c.id) === String(inv.customer || inv.customerId));
            const cName = inv.customerName || cObj?.name || 'عميل نقدي';
            const itemsArr = inv.items || inv.products || [];
            const total = fmtNum(parseFloat(inv.grandTotal || inv.total || 0));
            const cur = inv.currency || 'SDG';
            const payLabel = inv.paymentMethod === 'credit' ? 'آجل (ذمم)' : (inv.paymentMethod === 'bank' ? 'بنكي' : 'نقدي');
            return `
                <tr>
                    <td style="font-weight:900; color:#38bdf8;">#${invNo}</td>
                    <td>${inv.date || '—'}</td>
                    <td style="font-weight:700;">${cName}</td>
                    <td><span style="padding:2px 8px; border-radius:12px; background:rgba(56,189,248,0.12); color:#38bdf8; font-weight:700;">${itemsArr.length} أصناف</span></td>
                    <td style="font-weight:800; color:#10b981;">${total} ${cur}</td>
                    <td>${payLabel}</td>
                    <td style="text-align:center;">
                        <button type="button" class="sr-mode-btn active" style="padding:4px 12px; font-size:0.78rem;" onclick="pullFromSalesInvoice('${String(invNo).replace(/'/g, "\\'")}')">
                            ↩️ استدعاء للاسترداد الكلي / الجزئي
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    } else {
        thead.innerHTML = `
            <tr>
                <th>رقم إشعار المرتجع</th>
                <th>التاريخ</th>
                <th>العميل</th>
                <th>الفاتورة الأصلية</th>
                <th>سبب المرتجع</th>
                <th>قيمة الاسترداد</th>
                <th style="text-align:center;">إجراءات</th>
            </tr>
        `;
        const returnsOnly = allInvs.filter(inv => inv.type === 'return' || inv.isReturn === true);
        const filtered = returnsOnly.filter(inv => {
            if (!searchVal) return true;
            const cObj = CUSTOMERS.find(c => String(c.id) === String(inv.customer || inv.customerId));
            const cName = (inv.customerName || cObj?.name || '').toLowerCase();
            const no = String(inv.invoiceNo || inv.id || '').toLowerCase();
            const orig = String(inv.origInvoiceNo || '').toLowerCase();
            return no.includes(searchVal) || cName.includes(searchVal) || orig.includes(searchVal);
        }).slice(0, 60);

        if (filtered.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" style="text-align:center; padding:22px; color:#94a3b8;">لا توجد مرتجعات مبيعات محفوظة حتى الآن</td></tr>`;
            return;
        }

        tbody.innerHTML = filtered.map(inv => {
            const invNo = inv.invoiceNo || inv.id || '—';
            const cObj = CUSTOMERS.find(c => String(c.id) === String(inv.customer || inv.customerId));
            const cName = inv.customerName || cObj?.name || 'عميل نقدي';
            const total = fmtNum(parseFloat(inv.grandTotal || inv.total || 0));
            const cur = inv.currency || 'SDG';
            return `
                <tr>
                    <td style="font-weight:900; color:#34d399;">#${invNo}</td>
                    <td>${inv.date || '—'}</td>
                    <td style="font-weight:700;">${cName}</td>
                    <td style="color:#38bdf8;">${inv.origInvoiceNo ? '#' + inv.origInvoiceNo : 'مرتجع مباشر'}</td>
                    <td>${inv.returnReason || '—'}</td>
                    <td style="font-weight:800; color:#f87171;">${total} ${cur}</td>
                    <td style="text-align:center; display:flex; gap:6px; justify-content:center;">
                        <button type="button" class="sr-mode-btn" style="padding:4px 10px; font-size:0.76rem;" onclick="loadInvoiceFromStorage('${String(invNo).replace(/'/g, "\\'")}'); toggleSalesReturnHub('editor');">
                            👁️ عرض / تعديل
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }
}

function pullFromSalesInvoice(origInvNo) {
    const allSales = window.getAllSalesInvoices();
    const orig = allSales.find(inv => String(inv.invoiceNo) === String(origInvNo) || String(inv.id) === String(origInvNo));
    if (!orig) {
        showToast('⚠️ لم يتم العثور على الفاتورة الأصلية', 'warning');
        return;
    }

    // Reset current return editor as a NEW return linked to origInvNo
    currentViewedInvoiceNo = null;
    const nextReturnNo = peekNextInvoiceNumber(currentSaleType);
    document.getElementById('inv-number').textContent = nextReturnNo;
    document.getElementById('hdr-inv-no').value = nextReturnNo;

    if (document.getElementById('hdr-orig-inv-no')) {
        document.getElementById('hdr-orig-inv-no').value = orig.invoiceNo || orig.id || '';
    }
    if (document.getElementById('hdr-description')) {
        document.getElementById('hdr-description').value = `مرتجع مبيعات واسترداد بضاعة من الفاتورة رقم #${orig.invoiceNo || orig.id}`;
    }
    if (orig.warehouse && document.getElementById('hdr-warehouse')) {
        document.getElementById('hdr-warehouse').value = orig.warehouse;
    }
    if (orig.currency && document.getElementById('hdr-currency')) {
        document.getElementById('hdr-currency').value = orig.currency;
    }
    if (orig.paymentMethod && document.getElementById('hdr-payment-method')) {
        document.getElementById('hdr-payment-method').value = orig.paymentMethod;
        togglePaymentAccount();
    }

    const custId = orig.customer || orig.customerId;
    if (custId) {
        const c = CUSTOMERS.find(x => String(x.id) === String(custId));
        if (c) {
            selectCustomer(c.id, c.name);
        } else if (orig.customerName) {
            document.getElementById('hdr-customer').value = custId;
            document.getElementById('hdr-customer-search').value = orig.customerName;
        }
    }

    rows = [];
    rowIdCounter = 0;
    const itemsList = orig.items || orig.products || [];
    itemsList.forEach(i => {
        addRow();
        const r = rows[rows.length - 1];
        const itemId = i.itemId || i.id || i.item_id;
        const selectedUnit = i.selectedUnit || i.unit || i.unitName;
        const customFactor = i.customFactor !== undefined ? i.customFactor : i.factor;
        const quantity = i.quantity !== undefined ? i.quantity : (i.qty !== undefined ? i.qty : 0);
        const price = i.price !== undefined ? i.price : (i.rate !== undefined ? i.rate : 0);
        const warehouseId = i.warehouseId || i.warehouse || '';

        if (itemId) updateRow(r.id, 'itemId', itemId);
        if (selectedUnit) updateRow(r.id, 'selectedUnit', selectedUnit);
        if (customFactor !== undefined) updateRow(r.id, 'customFactor', customFactor);
        if (quantity !== undefined) {
            updateRow(r.id, 'quantity', quantity);
            r.origMaxQty = parseFloat(quantity) || 0;
        }
        if (price !== undefined) updateRow(r.id, 'price', price);
        if (warehouseId) updateRow(r.id, 'warehouseId', warehouseId);
    });

    const badge = document.getElementById('sr-linked-badge');
    if (badge) {
        badge.style.display = 'inline-flex';
        badge.textContent = `🔗 مرتبط بالفاتورة الأصلية #${orig.invoiceNo || orig.id}`;
    }

    renderGrid();
    recalcAll();
    toggleSalesReturnHub('editor');
    showToast(`✅ تم استدعاء بنود الفاتورة #${orig.invoiceNo || orig.id} — يمكنك تعديل الكميات للاسترداد الجزئي أو اعتماد الاسترداد الكلي`, 'success', 4500);
}

function printSalesReturnCreditNote() {
    if (rows.length === 0) {
        showToast('⚠️ أضف أصنافاً للمرتجع أولاً قبل الطباعة', 'warning');
        return;
    }
    generatePrintArea('sales');
    window.print();
}

function shareSalesReturnWhatsApp() {
    if (rows.length === 0) {
        showToast('⚠️ لا توجد أصناف في المرتجع لمشاركتها عبر واتساب', 'warning');
        return;
    }
    const invNo = document.getElementById('hdr-inv-no')?.value || document.getElementById('inv-number')?.textContent || '';
    const origNo = document.getElementById('hdr-orig-inv-no')?.value || 'مباشر';
    const custName = document.getElementById('hdr-customer-search')?.value || 'عميلنا الكريم';
    const reason = document.getElementById('hdr-return-reason')?.value || 'استرداد بضاعة';
    const grand = document.getElementById('t-grand-dynamic-loc')?.textContent || document.getElementById('footer-grand')?.textContent || '0';
    const cur = getCurrency();

    let itemsText = rows.map((r, idx) => {
        const item = ITEMS.find(i => String(i.id) === String(r.itemId));
        const name = item ? item.name : 'صنف';
        const calcs = getRowCalcs(r);
        return `${idx + 1}. ${name} — الكمية: ${r.quantity} ${r.selectedUnit || ''} × ${fmtNum(r.price)} = ${fmtNum(calcs.total)} ${cur}`;
    }).join('\n');

    const msg = `↩️ *إشعار دائن — مرتجع مبيعات واسترداد بضائع*\n`
        + `━━━━━━━━━━━━━━━━━━━━\n`
        + `📄 *رقم الإشعار:* #${invNo}\n`
        + `🔗 *الفاتورة الأصلية:* #${origNo}\n`
        + `👤 *العميل:* ${custName}\n`
        + `📌 *سبب الاسترداد:* ${reason}\n`
        + `📅 *التاريخ:* ${document.getElementById('hdr-date')?.value || ''}\n`
        + `━━━━━━━━━━━━━━━━━━━━\n`
        + `📦 *الأصناف المستردة:*\n${itemsText}\n`
        + `━━━━━━━━━━━━━━━━━━━━\n`
        + `💰 *إجمالي قيمة الاسترداد:* ${grand} ${cur}\n`
        + `✅ تم قيد المرتجع واستلام البضاعة في المخزن.`;

    const custId = document.getElementById('hdr-customer')?.value;
    const custObj = CUSTOMERS.find(c => String(c.id) === String(custId));
    const phone = custObj && custObj.phone ? String(custObj.phone).replace(/[^0-9]/g, '') : '';
    const waUrl = phone
        ? `https://wa.me/${phone}?text=${encodeURIComponent(msg)}`
        : `https://wa.me/?text=${encodeURIComponent(msg)}`;
    window.open(waUrl, '_blank');
}

document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => {
        updateSalesReturnHistoryCount();
        const params = new URLSearchParams(window.location.search);
        const invParam = (params.get('inv') || params.get('id') || params.get('invoice') || '').trim();
        if (invParam && typeof pullFromSalesInvoice === 'function') {
            pullFromSalesInvoice(invParam);
        }
    }, 300);
});