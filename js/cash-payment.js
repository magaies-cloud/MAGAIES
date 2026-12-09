/* ═══════════════════════════════════════════════════════
   cash-payment.js — Bulk Cash Disbursement Module
   ═══════════════════════════════════════════════════════ */

// ════════════════════════════════════════
//  MOCK DATA (Should be unified with master-data later)
// ════════════════════════════════════════
const COST_CENTERS = [];

let ACCOUNTS = [];

// Load real accounts from master-data
// (Moved to DBReady event)

// ════════════════════════════════════════
//  STATE
// ════════════════════════════════════════
let rows = [];
let rowIdCounter = 0;
let paymentsData = JSON.parse(localStorage.getItem('erp_payments_v1')) || [];
let currentViewedIndex = -1; // -1 means we are creating a new voucher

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

// ════════════════════════════════════════
//  INITIALIZATION
// ════════════════════════════════════════
function initCashPaymentApp() {
    if (window._cashPaymentAppInitialized) return;
    window._cashPaymentAppInitialized = true;

    // Load accounts dynamically here to ensure DB_STORE is populated
    const localCusts = (JSON.parse(localStorage.getItem('erp_customers_v1')) || []).filter(x => !x.deleted);
    const localSups = (JSON.parse(localStorage.getItem('erp_suppliers_v1')) || []).filter(x => !x.deleted);
    const localBanks = JSON.parse(localStorage.getItem('erp_banks_v1')) || [];
    const localSafes = JSON.parse(localStorage.getItem('erp_safes_v1')) || [];
    const localExp = JSON.parse(localStorage.getItem('erp_accounts_v1')) || [];

    ACCOUNTS = [];
    localCusts.forEach(c => ACCOUNTS.push({ id: c.id, name: c.name }));
    localSups.forEach(s => ACCOUNTS.push({ id: s.id, name: s.name }));
    localBanks.forEach(b => ACCOUNTS.push({ id: b.id, name: b.name }));
    localSafes.forEach(s => ACCOUNTS.push({ id: s.id, name: s.name }));
    localExp.forEach(e => ACCOUNTS.push({ id: e.id || e.code, name: e.name }));

    // Set today's date
    const dateInput = document.getElementById('hdr-date');
    if (dateInput) dateInput.valueAsDate = new Date();
    
    // Set next voucher number
    setNextVoucherNumber();

    // Add first row by default
    if (rows.length === 0) addRow();
}

if (window.APP_READY) {
    initCashPaymentApp();
} else {
    document.addEventListener('DBReady', initCashPaymentApp);
}

function setNextVoucherNumber() {
    let max = 0;
    const payments = JSON.parse(localStorage.getItem('erp_payments_v1')) || [];
    payments.forEach(p => {
        const no = parseInt(p.id || p.voucherNo || '0', 10);
        if (!isNaN(no) && no > max) max = no;
    });
    const savedSeq = parseInt(localStorage.getItem('erp_payment_seq') || '0', 10);
    const nextSeq = Math.max(savedSeq, max) + 1;
    document.getElementById('voucher-number').innerText = 'CP-' + nextSeq;
}

// ════════════════════════════════════════
//  GRID MANAGEMENT
// ════════════════════════════════════════
function addRow() {
    rowIdCounter++;
    const rowId = rowIdCounter;
    
    // Build options for accounts
    let accOptions = `<option value="">-- اختر --</option>`;
    ACCOUNTS.forEach(a => accOptions += `<option value="${a.id}">${a.name}</option>`);

    let ccOptions = `<option value="">-- عام --</option>`;
    COST_CENTERS.forEach(c => ccOptions += `<option value="${c.id}">${c.name}</option>`);

    const tr = document.createElement('tr');
    tr.id = `row-${rowId}`;
    tr.innerHTML = `
        <td>
            <div class="custom-dropdown-input-wrap" style="width: 100%; position: relative;">
                <input type="hidden" id="acc-${rowId}">
                <input type="text" class="grid-input" id="acc-${rowId}-search" placeholder="ابحث..." onfocus="showAccountDropdown('acc-${rowId}')" onblur="hideAccountDropdownDelayed('acc-${rowId}')" oninput="filterAccountDropdown('acc-${rowId}')" style="width: 100%; box-sizing: border-box; background: transparent; border: 1px solid rgba(255,255,255,0.1); color: #fff;">
                <div class="custom-dropdown-list" id="acc-${rowId}-dropdown-list" style="position: absolute; top: 100%; left: 0; right: 0; z-index: 9999; background: #1e293b; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; max-height: 250px; overflow-y: auto; text-align: right; box-shadow: 0 10px 25px rgba(0,0,0,0.5);"></div>
            </div>
        </td>
        <td>
            <input type="text" class="grid-input amount" id="amt-${rowId}" value="0" inputmode="decimal" onfocus="this.select()" oninput="calcEquiv(${rowId}, 'local')" onblur="handleGridAmountBlur(${rowId}, this)">
        </td>
        <td>
            <select class="grid-input" id="curr-${rowId}" onchange="updateCurrency(${rowId})">
                <option value="SDG">جنيه (SDG)</option>
                <option value="USD">دولار (USD)</option>
                <option value="AED">درهم (AED)</option>
            </select>
        </td>
        <td>
            <input type="text" class="grid-input" id="rate-${rowId}" value="1.0" inputmode="decimal" onfocus="this.select()" oninput="calcEquiv(${rowId}, 'rate')" readonly>
        </td>
        <td>
            <input type="text" class="grid-input amount" id="eq-amt-${rowId}" value="0" inputmode="decimal" style="color: #38bdf8;" onfocus="this.select()" oninput="calcEquiv(${rowId}, 'foreign')" onblur="this.value=fmtNum(parseNum(this.value))">
        </td>
        <td>
            <select class="grid-input" id="cc-${rowId}">
                ${ccOptions}
            </select>
        </td>
        <td>
            <input type="text" class="grid-input" id="note-${rowId}" placeholder="ملاحظة السطر...">
        </td>
        <td style="text-align: center;">
            <button class="btn-del-row" onclick="removeRow(${rowId})" title="حذف السطر">✖</button>
        </td>
    `;
    
    document.getElementById('grid-body').appendChild(tr);
    rows.push(rowId);
}

function handleGridAmountBlur(rowId, input) {
    const num = parseNum(input.value);
    if ((!input.value || num <= 0) && rows.length > 1) {
        removeRow(rowId);
    } else {
        input.value = fmtNum(num);
        calcTotals();
    }
}

function removeRow(id) {
    const tr = document.getElementById(`row-${id}`);
    if (tr) tr.remove();
    rows = rows.filter(r => r !== id);
    calcTotals();
    
    // Always keep at least one row
    if(rows.length === 0) addRow();
}

function calcTotals() {
    let totalSDG = 0;
    let totalUSD = 0;
    let totalAED = 0;

    rows.forEach(id => {
        const amt = parseNum(document.getElementById(`amt-${id}`).value);
        const eqAmt = parseNum(document.getElementById(`eq-amt-${id}`).value);
        const curr = document.getElementById(`curr-${id}`).value;
        
        totalSDG += amt;
        if (curr === 'USD') totalUSD += eqAmt;
        if (curr === 'AED') totalAED += eqAmt;
    });
    
    if (typeof window.animateValue === 'function') {
        window.animateValue(document.getElementById('footer-grand'), totalSDG, 600, 2);
        if (document.getElementById('header-grand-sdg')) window.animateValue(document.getElementById('header-grand-sdg'), totalSDG, 600, 2);
        if (document.getElementById('header-grand-usd')) window.animateValue(document.getElementById('header-grand-usd'), totalUSD, 600, 2);
        if (document.getElementById('header-grand-aed')) window.animateValue(document.getElementById('header-grand-aed'), totalAED, 600, 2);
    } else {
        document.getElementById('footer-grand').innerText = fmtNum(totalSDG);
        if(document.getElementById('header-grand-sdg')) document.getElementById('header-grand-sdg').innerText = fmtNum(totalSDG);
        if(document.getElementById('header-grand-usd')) document.getElementById('header-grand-usd').innerText = fmtNum(totalUSD);
        if(document.getElementById('header-grand-aed')) document.getElementById('header-grand-aed').innerText = fmtNum(totalAED);
    }
}

// ════════════════════════════════════════
//  CURRENCY CALCULATIONS
// ════════════════════════════════════════
function updateCurrency(id) {
    const curr = document.getElementById(`curr-${id}`).value;
    const rateEl = document.getElementById(`rate-${id}`);
    if (curr === 'SDG') {
        rateEl.value = '1.0';
        rateEl.readOnly = true;
        rateEl.style.opacity = '0.6';
    } else {
        let rate = 0;
        if (typeof window.getExchangeRateForCurrency === 'function') {
            rate = window.getExchangeRateForCurrency(curr);
        }
        if (rate > 0) {
            rateEl.value = parseFloat(rate).toFixed(4);
        } else {
            rateEl.value = '';
        }
        let canEdit = true;
        try {
            const userStr = localStorage.getItem('erp_currentUser');
            if (userStr) {
                const user = JSON.parse(userStr);
                if (user.username !== 'admin' && user.role !== 'admin' && (!user.securityLevel || user.securityLevel < 9)) {
                    let perms = {};
                    if (typeof window.resolveUserPermissions === 'function') perms = window.resolveUserPermissions(user);
                    canEdit = !!(perms.exchange_rates && perms.exchange_rates.edit);
                }
            }
        } catch(e) {}
        rateEl.readOnly = !canEdit;
        rateEl.style.opacity = canEdit ? '1' : '0.6';
        if (rate > 0 && typeof showToast === 'function') {
            showToast('سعر الصرف: ' + parseFloat(rate).toFixed(4), 'info');
        }
    }
    calcEquiv(id, 'rate');
}

function calcEquiv(id, source) {
    const amtEl = document.getElementById(`amt-${id}`);
    const rateEl = document.getElementById(`rate-${id}`);
    const eqEl = document.getElementById(`eq-amt-${id}`);
    
    let amt = parseNum(amtEl.value);
    let rate = parseNum(rateEl.value) || 1;
    let eq = parseNum(eqEl.value);

    if (source === 'local' || source === 'rate') {
        let actualRateForForeign = rate;
        if (rate === 1 && typeof window.getExchangeRateForCurrency === 'function') {
            const globalRate = window.getExchangeRateForCurrency('USD');
            if (globalRate && globalRate > 1) actualRateForForeign = globalRate;
            else if (typeof window.getTenantKey === 'function') {
                const settings = JSON.parse(localStorage.getItem(window.getTenantKey('erp_settings_v1')) || localStorage.getItem('erp_settings_v1')) || {};
                if (settings.exchangeRate && settings.exchangeRate > 1) actualRateForForeign = settings.exchangeRate;
            }
        }
        eq = actualRateForForeign === 0 ? 0 : amt / actualRateForForeign;
        eqEl.value = eq.toFixed(2);
    } else if (source === 'foreign') {
        amt = eq * (typeof actualRateForForeign !== 'undefined' ? actualRateForForeign : rate);
        amtEl.value = amt.toFixed(2);
    }
    
    calcTotals();
}

// ════════════════════════════════════════
//  CRUD ACTIONS
// ════════════════════════════════════════
function resetVoucher() {
    if(confirm("هل أنت متأكد من مسح البيانات والبدء بسند جديد؟")) {
        resetVoucherSilent();
        showToast("تم فتح سند جديد", "success");
    }
}

function resetVoucherSilent() {
    currentViewedIndex = -1;
    document.getElementById('grid-body').innerHTML = '';
    rows = [];
    rowIdCounter = 0;
    addRow();
    document.getElementById('global-statement').value = '';
    document.getElementById('hdr-date').valueAsDate = new Date();
    document.getElementById('footer-grand').innerText = '0.00';
    if(document.getElementById('header-grand-sdg')) document.getElementById('header-grand-sdg').innerText = '0.00';
    if(document.getElementById('header-grand-usd')) document.getElementById('header-grand-usd').innerText = '0.00';
    if(document.getElementById('header-grand-aed')) document.getElementById('header-grand-aed').innerText = '0.00';
    setNextVoucherNumber();
}

function _getSortedPayments() {
    const raw = (JSON.parse(localStorage.getItem('erp_payments_v1')) || []).filter(v => v && !v.deleted && !v.isDeleted);
    const seqKey = (v) => {
        const s = String(v.voucherNo || v.id || '').trim();
        const m = s.match(/^[A-Za-z]+(\d+)$/);
        if (m) return parseInt(m[1], 10);
        const d = s.replace(/\D/g, '');
        return d ? parseInt(d, 10) : 0;
    };
    return raw.sort((a, b) => {
        const sa = seqKey(a), sb = seqKey(b);
        if (sa !== sb) return sa - sb;
        return String(a.id || '').localeCompare(String(b.id || ''), undefined, { numeric: true });
    });
}

function loadPreviousVoucher() {
    paymentsData = _getSortedPayments();
    if (paymentsData.length === 0) return showToast("لا توجد سندات سابقة", "warning");
    
    if (currentViewedIndex === -1) {
        currentViewedIndex = paymentsData.length - 1;
    } else if (currentViewedIndex > 0) {
        currentViewedIndex--;
    } else {
        return showToast("هذا هو أول سند تم حفظه", "warning");
    }
    renderVoucher(paymentsData[currentViewedIndex]);
}

function loadNextVoucher() {
    paymentsData = _getSortedPayments();
    if (currentViewedIndex === -1) return; // already at new
    
    if (currentViewedIndex < paymentsData.length - 1) {
        currentViewedIndex++;
        renderVoucher(paymentsData[currentViewedIndex]);
    } else {
        resetVoucherSilent();
        showToast("سند جديد", "success");
    }
}

function renderVoucher(v) {
    document.getElementById('voucher-number').innerText = v.id;
    document.getElementById('hdr-date').value = v.date;
    document.getElementById('from-account').value = v.fromAccount;
    document.getElementById('global-statement').value = v.statement;
    
    document.getElementById('grid-body').innerHTML = '';
    rows = [];
    rowIdCounter = 0;
    
    v.details.forEach(det => {
        rowIdCounter++;
        const rowId = rowIdCounter;
        
        // Build options
        let accOptions = `<option value="">-- اختر --</option>`;
        ACCOUNTS.forEach(a => accOptions += `<option value="${a.id}">${a.name}</option>`);

        let ccOptions = `<option value="">-- عام --</option>`;
        COST_CENTERS.forEach(c => ccOptions += `<option value="${c.id}">${c.name}</option>`);

        const tr = document.createElement('tr');
        tr.id = `row-${rowId}`;
        tr.innerHTML = `
            <td>
                <select class="grid-input" id="acc-${rowId}">${accOptions}</select>
            </td>
            <td>
                <input type="text" class="grid-input amount" id="amt-${rowId}" value="${det.amountLocal}" inputmode="decimal" onfocus="this.select()" oninput="calcEquiv(${rowId}, 'local')" onblur="handleGridAmountBlur(${rowId}, this)">
            </td>
            <td>
                <select class="grid-input" id="curr-${rowId}" onchange="updateCurrency(${rowId})">
                    <option value="SDG" ${det.currency === 'SDG' ? 'selected' : ''}>جنيه (SDG)</option>
                    <option value="USD" ${det.currency === 'USD' ? 'selected' : ''}>دولار (USD)</option>
                    <option value="AED" ${det.currency === 'AED' ? 'selected' : ''}>درهم (AED)</option>
                </select>
            </td>
            <td>
                <input type="text" class="grid-input" id="rate-${rowId}" value="${det.rate}" inputmode="decimal" onfocus="this.select()" oninput="calcEquiv(${rowId}, 'rate')" ${det.currency === 'SDG' ? 'readonly' : ''}>
            </td>
            <td>
                <input type="text" class="grid-input amount" id="eq-amt-${rowId}" value="${det.amountForeign}" inputmode="decimal" style="color: #38bdf8;" onfocus="this.select()" oninput="calcEquiv(${rowId}, 'foreign')" onblur="this.value=fmtNum(parseNum(this.value))">
            </td>
            <td>
                <select class="grid-input" id="cc-${rowId}">${ccOptions}</select>
            </td>
            <td>
                <input type="text" class="grid-input" id="note-${rowId}" value="${det.note || ''}">
            </td>
            <td style="text-align: center;">
                <button class="btn-del-row" onclick="removeRow(${rowId})" title="حذف السطر">✖</button>
            </td>
        `;
        document.getElementById('grid-body').appendChild(tr);
        rows.push(rowId);
        
        document.getElementById(`acc-${rowId}`).value = det.accountId;
        document.getElementById(`cc-${rowId}`).value = det.costCenter;
        
        // Format initial values
        document.getElementById(`amt-${rowId}`).value = fmtNum(det.amountLocal);
        document.getElementById(`eq-amt-${rowId}`).value = fmtNum(det.amountForeign);
    });
    
    calcTotals();
}

async function submitVoucher() {
    const total = parseNum(document.getElementById('footer-grand').innerText);
    if (total <= 0) {
        showToast("لا يمكن اعتماد سند صرف بقيمة صفر", "error");
        return;
    }

    const voucherNo = document.getElementById('voucher-number').innerText;
    const date = document.getElementById('hdr-date').value;
    const fromAccount = document.getElementById('from-account').value;
    const globalStatement = document.getElementById('global-statement').value;

    const details = [];
    let hasEmptyAccounts = false;

    rows.forEach(id => {
        const accId = document.getElementById(`acc-${id}`).value;
        const amt = parseNum(document.getElementById(`amt-${id}`).value);
        if (amt < 0) {
            showToast("لا يمكن إدخال مبالغ سالبة في سند الصرف", "error");
            return;
        }
        if (amt > 0) {
            if(!accId) hasEmptyAccounts = true;
            details.push({
                accountId: accId,
                amountLocal: amt,
                currency: document.getElementById(`curr-${id}`).value,
                rate: parseNum(document.getElementById(`rate-${id}`).value),
                amountForeign: parseNum(document.getElementById(`eq-amt-${id}`).value),
                costCenter: document.getElementById(`cc-${id}`).value,
                note: document.getElementById(`note-${id}`).value
            });
        }
    });

    if (details.length === 0) {
        showToast("يرجى إدخال مبلغ واحد على الأقل", "error");
        return;
    }
    if (hasEmptyAccounts) {
        showToast("يرجى اختيار الحساب المستفيد لجميع الأسطر التي بها مبالغ", "error");
        return;
    }

    
    const _docDateStr = document.getElementById('hdr-date') ? document.getElementById('hdr-date').value : new Date().toISOString().split('T')[0];
    if (!window.canCreateRecord(_docDateStr)) return;

    if (window.isSubmitting) return;
    window.isSubmitting = true;
    setTimeout(() => { window.isSubmitting = false; }, 2000);

    // Save to LocalStorage
    const voucherData = {
        createdBy: (JSON.parse(localStorage.getItem('user')) || {}).id || 'unknown',
        id: voucherNo,
        date: date,
        type: 'bulk_payment',
        fromAccount: fromAccount,
        statement: globalStatement,
        totalAmount: total,
        details: details,
        timestamp: new Date().toISOString(),
        systemExchangeRate: (typeof window.getExchangeRateForCurrency === 'function' ? window.getExchangeRateForCurrency('USD') : 1) || 1
    };

    paymentsData = JSON.parse(localStorage.getItem('erp_payments_v1')) || [];
    
    // Balance update logic
    function applyBulkPaymentEffect(fromAccId, detailsArray, isRevert = false) {
        let multiplier = isRevert ? -1 : 1;
        let totalFromSafe = 0;
        
        let custs = (JSON.parse(localStorage.getItem('erp_customers_v1')) || []).filter(x => !x.deleted);
        let sups = (JSON.parse(localStorage.getItem('erp_suppliers_v1')) || []).filter(x => !x.deleted);
        
        detailsArray.forEach(det => {
            let amt = det.amountLocal * multiplier; 
            let amtBeneficiary = -amt; // beneficiary balance decreases
            totalFromSafe += amt; // safe pays out

            let cIdx = custs.findIndex(c => c.id === det.accountId);
            if (cIdx > -1) {
                custs[cIdx].currentBalance = (custs[cIdx].currentBalance || 0) + amtBeneficiary;
            } else {
                let sIdx = sups.findIndex(s => s.id === det.accountId);
                if (sIdx > -1) {
                    sups[sIdx].currentBalance = (sups[sIdx].currentBalance || 0) + amtBeneficiary;
                }
            }
        });

        localStorage.setItem('erp_customers_v1', JSON.stringify(custs));
        localStorage.setItem('erp_suppliers_v1', JSON.stringify(sups));

        let banks = JSON.parse(localStorage.getItem('erp_banks_v1')) || [];
        let bIdx = banks.findIndex(b => b.id === fromAccId);
        if (bIdx > -1) {
            banks[bIdx].currentBalance = (banks[bIdx].currentBalance || 0) - totalFromSafe;
            localStorage.setItem('erp_banks_v1', JSON.stringify(banks));
        }
    }

    if (currentViewedIndex !== -1) {
        // Edit mode
        if (typeof window.canEditRecordAsync === 'function' ? !(await window.canEditRecordAsync(voucherData.date, 'finance')) : !window.canEditRecord(voucherData.date, 'finance')) return;
        
        // Revert old payment effect
        const oldVoucher = paymentsData[currentViewedIndex];
        applyBulkPaymentEffect(oldVoucher.fromAccount, oldVoucher.details, true);
        
        // Apply new payment effect
        applyBulkPaymentEffect(voucherData.fromAccount, voucherData.details, false);
        
        paymentsData[currentViewedIndex] = voucherData;
        localStorage.setItem('erp_payments_v1', JSON.stringify(paymentsData));
        showToast(`تم تعديل سند الصرف رقم ${voucherNo} بنجاح!`, "success");
    } else {
        // New mode
        applyBulkPaymentEffect(voucherData.fromAccount, voucherData.details, false);
        paymentsData.push(voucherData);
        localStorage.setItem('erp_payments_v1', JSON.stringify(paymentsData));
        const currentSeq = parseInt(localStorage.getItem('erp_payment_seq') || '0');
        localStorage.setItem('erp_payment_seq', currentSeq + 1);
        showToast(`تم اعتماد سند الصرف رقم ${voucherNo} بنجاح!`, "success");
    }


    
    // Clear for next
    setTimeout(() => {
        resetVoucherSilent();
    }, 1500);
}

function printVoucher() {
    window.print();
}

function confirmDelete(alreadyOk = false) {
    if (currentViewedIndex === -1) {
        showToast("لا يوجد سند محفوظ لحذفه حالياً", "warning");
        return;
    }
    if (!alreadyOk) {
        document.getElementById('cp-red-del-modal')?.remove();
        const ov = document.createElement('div');
        ov.id = 'cp-red-del-modal';
        ov.style.cssText = 'position:fixed;inset:0;z-index:100060;background:rgba(5,5,10,0.82);backdrop-filter:blur(6px);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Tajawal,Cairo,sans-serif;';
        ov.innerHTML = `<div style="width:100%;max-width:450px;background:#1c0b0e;border:3px solid #ff1a1a;border-radius:16px;box-shadow:0 28px 60px rgba(220,38,38,0.72);overflow:hidden;"><div style="background:linear-gradient(135deg,#dc2626,#7f1d1d);border-bottom:2px solid #fca5a5;padding:14px 18px;display:flex;justify-content:space-between;align-items:center;"><h3 style="color:#fff;font-weight:900;margin:0;font-size:1.03rem;">🚨 تأكيد حذف السند نهائياً</h3><button type="button" onclick="document.getElementById('cp-red-del-modal')?.remove()" style="background:none;border:none;color:#fff;font-weight:900;cursor:pointer;">✕</button></div><div style="padding:18px;color:#fef2f2;text-align:center;font-weight:800;line-height:1.7;">هل أنت متأكد من حذف هذا السند نهائياً؟<div style="color:#fca5a5;font-size:0.84rem;margin-top:6px;">⚠️ لا يمكن التراجع عن هذه الخطوة.</div></div><div style="display:flex;justify-content:center;gap:12px;background:rgba(69,10,10,0.75);border-top:1.5px solid rgba(239,68,68,0.45);padding:12px;"><button type="button" onclick="document.getElementById('cp-red-del-modal')?.remove()" style="padding:8px 18px;border-radius:10px;background:transparent;border:1.5px solid rgba(252,165,165,0.45);color:#fecaca;font-weight:800;cursor:pointer;">✕ تراجع</button><button type="button" id="cp-red-ok" style="padding:8px 20px;border-radius:10px;background:linear-gradient(135deg,#ff1a1a,#dc2626);border:2px solid #fca5a5;color:#fff;font-weight:900;cursor:pointer;">🚨 حذف السند</button></div></div>`;
        document.body.appendChild(ov);
        ov.querySelector('#cp-red-ok').onclick = () => { ov.remove(); confirmDelete(true); };
        return;
    }
    if (true) {
        const oldVoucher = paymentsData[currentViewedIndex];
        
        function applyBulkPaymentEffect(fromAccId, detailsArray, isRevert = false) {
            let multiplier = isRevert ? -1 : 1;
            let totalFromSafe = 0;
            let custs = (JSON.parse(localStorage.getItem('erp_customers_v1')) || []).filter(x => !x.deleted);
            let sups = (JSON.parse(localStorage.getItem('erp_suppliers_v1')) || []).filter(x => !x.deleted);
            detailsArray.forEach(det => {
                let amt = det.amountLocal * multiplier; 
                let amtBeneficiary = -amt; 
                totalFromSafe += amt; 
                let cIdx = custs.findIndex(c => c.id === det.accountId);
                if (cIdx > -1) { custs[cIdx].currentBalance = (custs[cIdx].currentBalance || 0) + amtBeneficiary; } 
                else {
                    let sIdx = sups.findIndex(s => s.id === det.accountId);
                    if (sIdx > -1) { sups[sIdx].currentBalance = (sups[sIdx].currentBalance || 0) + amtBeneficiary; }
                }
            });
            localStorage.setItem('erp_customers_v1', JSON.stringify(custs));
            localStorage.setItem('erp_suppliers_v1', JSON.stringify(sups));
            let banks = JSON.parse(localStorage.getItem('erp_banks_v1')) || [];
            let bIdx = banks.findIndex(b => b.id === fromAccId);
            if (bIdx > -1) {
                banks[bIdx].currentBalance = (banks[bIdx].currentBalance || 0) - totalFromSafe;
                localStorage.setItem('erp_banks_v1', JSON.stringify(banks));
            }
        }
        
        applyBulkPaymentEffect(oldVoucher.fromAccount, oldVoucher.details, true);

        paymentsData.splice(currentViewedIndex, 1);
        localStorage.setItem('erp_payments_v1', JSON.stringify(paymentsData));
        showToast("تم حذف السند بنجاح", "success");
        resetVoucherSilent();
    }
}


// ═══════════════════════════════════════════════════════
// Custom Dropdown Logic for Accounts
// ═══════════════════════════════════════════════════════
function renderAccountDropdown(type = 'from', filter = '') {
    const listEl = document.getElementById(type + '-dropdown-list');
    if (!listEl) return;
    
    listEl.innerHTML = '';
    const term = filter.toLowerCase().trim();
    const normalizedTerm = window.normalizeArabic ? window.normalizeArabic(term) : term;
    
    try {
        let filtered = ACCOUNTS.filter(a => {
            if (!term) return true;
            const normalizedName = window.normalizeArabic ? window.normalizeArabic(a.name) : a.name.toLowerCase();
            return normalizedName.includes(normalizedTerm) || String(a.id).includes(term);
        });

        const totalFound = filtered.length;
        filtered = filtered.slice(0, 50);

        if (filtered.length === 0) {
            listEl.innerHTML = `<div style="padding: 15px; color: var(--text-secondary); text-align: center;">لا توجد حسابات مطابقة</div>`;
            return;
        }

        filtered.forEach(a => {
            const div = document.createElement('div');
            div.className = 'custom-dropdown-item';
            div.style.cssText = 'padding: 10px 15px; cursor: pointer; border-bottom: 1px solid rgba(255,255,255,0.05); transition: background 0.2s;';
            div.onmouseover = () => div.style.background = 'rgba(255,255,255,0.1)';
            div.onmouseout = () => div.style.background = 'transparent';
            
            let typeTag = '';
            if (String(a.id).startsWith('cust-')) typeTag = '<span style="font-size:0.75rem; color:#60a5fa; background:rgba(96,165,250,0.1); padding:2px 6px; border-radius:4px;">عميل</span>';
            else if (String(a.id).startsWith('supp-')) typeTag = '<span style="font-size:0.75rem; color:#f472b6; background:rgba(244,114,182,0.1); padding:2px 6px; border-radius:4px;">مورد</span>';
            else if (String(a.id).startsWith('bank-')) typeTag = '<span style="font-size:0.75rem; color:#a78bfa; background:rgba(167,139,250,0.1); padding:2px 6px; border-radius:4px;">بنك</span>';
            else if (String(a.id).startsWith('safe-')) typeTag = '<span style="font-size:0.75rem; color:#34d399; background:rgba(52,211,153,0.1); padding:2px 6px; border-radius:4px;">خزينة</span>';
            else if (String(a.id).startsWith('exp-')) typeTag = '<span style="font-size:0.75rem; color:#fbbf24; background:rgba(251,191,36,0.1); padding:2px 6px; border-radius:4px;">مصروف</span>';

            const nameH = window.highlightSearchMatches ? window.highlightSearchMatches(a.name, filter) : a.name;
            const idH = window.highlightSearchMatches ? window.highlightSearchMatches(String(a.id), filter) : String(a.id);
            div.innerHTML = `
                <div style="font-weight: bold; color: #fff;">${nameH}</div>
                <div style="font-size: 0.8rem; color: #94a3b8; margin-top: 3px; display: flex; gap: 8px; align-items: center;">
                    <span>[${idH}]</span>
                    ${typeTag}
                </div>
            `;
            div.onclick = (e) => {
                e.stopPropagation();
                selectAccount(type, a.id, a.name);
            };
            listEl.appendChild(div);
        });

        if (totalFound > 50) {
            const note = document.createElement('div');
            note.style.cssText = 'padding: 8px; font-size: 0.8rem; color: #fbbf24; text-align: center; background: rgba(251,191,36,0.1);';
            note.innerText = `عرض أول 50 حساب من أصل ${totalFound}. يرجى تضييق نطاق البحث.`;
            listEl.appendChild(note);
        }

    } catch (e) {
        console.error('Error rendering accounts:', e);
    }
}

window.showAccountDropdown = function(type) {
    const listEl = document.getElementById(type + '-dropdown-list');
    if (listEl) {
        renderAccountDropdown(type, document.getElementById(type + '-search').value);
        listEl.classList.add('show');
        listEl.style.display = 'block';
    }
}

window.hideAccountDropdownDelayed = function(type) {
    setTimeout(() => {
        const listEl = document.getElementById(type + '-dropdown-list');
        if (listEl) {
            listEl.classList.remove('show');
            listEl.style.display = 'none';
        }
    }, 200);
}

window.filterAccountDropdown = function(type) {
    const val = document.getElementById(type + '-search').value;
    renderAccountDropdown(type, val);
}

window.selectAccount = function(type, id, name) {
    document.getElementById(type).value = id;
    document.getElementById(type + '-search').value = name;
    
    const listEl = document.getElementById(type + '-dropdown-list');
    if(listEl) {
        listEl.classList.remove('show');
        listEl.style.display = 'none';
    }
    
    // Jump logic
    if (type === 'from-account') {
        const firstAmt = document.getElementById('amt-1');
        if(firstAmt) firstAmt.focus();
    } else if (type.startsWith('acc-')) {
        const rowId = type.split('-')[1];
        const amt = document.getElementById('amt-' + rowId);
        if(amt) amt.focus();
    }
};

if (!window.normalizeArabic) {
    window.normalizeArabic = function(text) {
        if (!text) return '';
        return text.toString()
            .replace(/[أإآ]/g, 'ا')
            .replace(/ة/g, 'ه')
            .replace(/ى/g, 'ي')
            .toLowerCase();
    };
}
