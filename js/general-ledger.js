/* ══════════════════════════════════════════════════
   general-ledger.js — Smart General Ledger (SGL)
   /* ═══════════════════════════════════════════════════════ */

function fmtNum(n) {
    const val = parseFloat(n) || 0;
    if (val < 0) {
        return `-(${Math.abs(val).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })})`;
    }
    return val.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}
function parseNum(str) {
    return parseFloat(String(str || '0').replace(/,/g, '')) || 0;
}
function showToast(msg, type = 'success') {
    const c = document.getElementById('toast-container');
    if(!c) return;
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    t.innerHTML = msg;
    c.appendChild(t);
    setTimeout(() => t.remove(), 3500);
}

var ALL_ACCOUNTS = [{ id: 'ALL', name: 'جميع الحسابات', icon: '📊', type: 'عام' }];
let ALL_TXNS = []; // Cache to extract cost centers and currencies
var ACCOUNT_NAME_CACHE = new Map(); // O(1) lookup cache for getAccountName
let currentDateMode = 'all'; // 'all' or 'range'

let ledgerExchangeRate = 1.0;
let ledgerForeignCurrency = 'USD';

function initLedgerCurrencySettings() {
    try {
        const erpSettings = JSON.parse(localStorage.getItem('erp_settings_v1') || '{}');
        const systemBaseCurrency = erpSettings.currency || 'SDG';
        const activeCurrencies = erpSettings.activeCurrencies || [];
        const configuredForeignCurrency = activeCurrencies.find(c => c !== systemBaseCurrency);
        if (configuredForeignCurrency) {
            ledgerForeignCurrency = configuredForeignCurrency;
        }
    } catch(e) {
        console.error("Error loading foreign currency from settings:", e);
    }

    if (typeof window.getExchangeRateForCurrency === 'function') {
        const r = window.getExchangeRateForCurrency('USD');
        if (r && r > 0) ledgerExchangeRate = r;
    }

    fetch('api_index.php/exchange-rate')
        .then(res => res.json())
        .then(data => {
            if (data && data.rate) {
                try {
                    const cfg = JSON.parse(localStorage.getItem('erp_settings_v1') || '{}');
                    if (cfg.exchangeMode !== 'manual') {
                        ledgerExchangeRate = parseFloat(data.rate) || 1.0;
                    }
                } catch(e) {
                    ledgerExchangeRate = parseFloat(data.rate) || 1.0;
                }
            }
        })
        .catch(() => {});
}
initLedgerCurrencySettings();

window.setDateMode = function(mode) {
    currentDateMode = mode;
    const allBtn = document.getElementById('date-all-period-btn');
    const fromCont = document.getElementById('date-from-container');
    const toCont = document.getElementById('date-to-container');
    
    if (mode === 'all') {
        if (allBtn) allBtn.style.display = 'flex';
        if (fromCont) fromCont.style.display = 'none';
        if (toCont) toCont.style.display = 'none';
    } else {
        if (allBtn) allBtn.style.display = 'none';
        if (fromCont) fromCont.style.display = 'flex';
        if (toCont) toCont.style.display = 'flex';
    }
    
    if (typeof ALL_TXNS !== 'undefined' && ALL_TXNS.length > 0) {
        runReport();
    }
};

function buildAccountsList() {
    ALL_ACCOUNTS = [{ id: 'ALL', name: 'جميع الحسابات', icon: '📊', type: 'عام' }];
    const getTK = window.getTenantKey || ((k) => k);
    const _readScoped = (baseKey) => {
        const tk = getTK(baseKey);
        let a = [];
        try { a = JSON.parse(localStorage.getItem(tk) || '[]'); } catch(e){}
        if (!Array.isArray(a)) a = Object.values(a || {});
        return a.filter(x => x && !x.deleted && !x.is_deleted);
    };
    window.__glReadMergedMaster = _readScoped;
    
    try {
        const accounts = _readScoped('erp_accounts_v1');
        accounts.forEach(a => ALL_ACCOUNTS.push({ id: `exp-${a.id}`, name: a.name, icon: '📝', type: 'عام' }));
    } catch(e) { console.warn('Error loading accounts:', e); }
    
    try {
        const safes = _readScoped('erp_safes_v1');
        safes.forEach(s => {
            const rawId = String(s.id || '').trim();
            if (!rawId || rawId === 'bank-group') return;
            const sid = rawId.toLowerCase().startsWith('safe-') ? rawId : `safe-${rawId}`;
            ALL_ACCOUNTS.push({ id: sid, name: s.safeName || s.name, icon: '💰', type: 'صندوق' });
        });
    } catch(e) { console.warn('Error loading safes:', e); }
    
    try {
        const _fakeSeedAccs = new Set(['1234567', '2345678', '3456789', '4567890', '5678901', '6789012']);
        const banks = _readScoped('erp_banks_v1');
        banks.forEach(b => {
            const rawId = String(b.id || '').trim();
            if (!rawId || rawId === 'bank-group' || b.isInactive) return;
            if (/^bank-00[1-6]$/i.test(rawId) && _fakeSeedAccs.has(String(b.accountNumber || ''))) return;
            if (String(b.type || '').toLowerCase() === 'safe') {
                const sid = rawId.toLowerCase().startsWith('safe-') ? rawId : `safe-${rawId}`;
                if (!ALL_ACCOUNTS.some(x => x.id === sid)) ALL_ACCOUNTS.push({ id: sid, name: b.bankName || b.name, icon: '💰', type: 'صندوق' });
                return;
            }
            const bid = rawId.toLowerCase().startsWith('bank-') ? rawId : `bank-${rawId}`;
            ALL_ACCOUNTS.push({ id: bid, name: (b.bankName || b.name) + (b.branch ? ' - ' + b.branch : ''), icon: '🏦', type: 'بنك' });
        });
    } catch(e) { console.warn('Error loading banks:', e); }

    try {
        const custs = _readScoped('erp_customers_v1');
        custs.forEach(c => ALL_ACCOUNTS.push({
            id: String(c.id).toLowerCase().startsWith('cust-') ? String(c.id) : `cust-${c.id}`,
            name: c.name,
            icon: '👤',
            type: 'عميل',
            statementPin: c.statementPin ? String(c.statementPin).trim() : '',
            receiptCodeNum: c.receiptCodeNum ? String(c.receiptCodeNum).trim() : '',
            receiptCodeWord: c.receiptCodeWord ? String(c.receiptCodeWord).trim() : '',
            phone: String(c.whatsapp || c.phone || '').trim()
        }));
    } catch(e) { console.warn('Error loading customers:', e); }

    try {
        const sups = _readScoped('erp_suppliers_v1');
        sups.forEach(s => ALL_ACCOUNTS.push({
            id: String(s.id).toLowerCase().startsWith('supp-') ? String(s.id) : `supp-${s.id}`,
            name: s.name,
            icon: '🏭',
            type: 'مورد',
            statementPin: s.statementPin ? String(s.statementPin).trim() : '',
            receiptCodeNum: s.receiptCodeNum ? String(s.receiptCodeNum).trim() : '',
            receiptCodeWord: s.receiptCodeWord ? String(s.receiptCodeWord).trim() : '',
            phone: String(s.whatsapp || s.phone || '').trim()
        }));
    } catch(e) { console.warn('Error loading suppliers:', e); }

    // Zero-Demo Policy: New companies start with a 100% clean General Ledger (zero demo names/accounts)
    ALL_ACCOUNTS = ALL_ACCOUNTS.filter(a => !/^(cust-demo-|safe-demo-|bank-demo-|supp-demo-)/.test(String(a.id || '')));

    // Build O(1) lookup cache
    ACCOUNT_NAME_CACHE = new Map();
    ALL_ACCOUNTS.forEach(a => {
        const idLower = String(a.id).toLowerCase();
        ACCOUNT_NAME_CACHE.set(idLower, a.name);
        const nameLower = String(a.name).toLowerCase();
        if (nameLower && !ACCOUNT_NAME_CACHE.has(nameLower)) {
            ACCOUNT_NAME_CACHE.set(nameLower, a.name);
        }
        // Also cache without prefix for fallback lookups
        const cleanId = idLower.replace(/^[a-zA-Z]+\s*[-_:\/]\s*/, '').trim();
        if (cleanId && !ACCOUNT_NAME_CACHE.has(cleanId)) {
            ACCOUNT_NAME_CACHE.set(cleanId, a.name);
        }
    });

    const accountSelect = document.getElementById('filter-account');
    if (accountSelect) {
        accountSelect.innerHTML = '<option value="ALL">جميع الحسابات</option>';
        ALL_ACCOUNTS.forEach(a => {
            if (a.id !== 'ALL') {
                accountSelect.innerHTML += `<option value="${a.id}">${a.icon} ${a.name} (${a.type})</option>`;
            }
        });
    }
}

/* ─── Account Search & Autocomplete ─── */
function highlightSearchMatches(text, query) {
    if (!text || !query) return text || '';
    const textStr = String(text);
    const rawQuery = String(query).trim();
    if (!rawQuery) return textStr;

    function normalizeArabic(s) {
        return String(s || '').toLowerCase()
            .replace(/[أإآ]/g, 'ا')
            .replace(/ة/g, 'ه')
            .replace(/ى/g, 'ي');
    }

    const normText = normalizeArabic(textStr);
    const normQuery = normalizeArabic(rawQuery);

    const tokens = normQuery.split(/\s+/).filter(Boolean);
    if (tokens.length === 0) return textStr;

    let matches = [];
    tokens.forEach(tok => {
        let pos = 0;
        while ((pos = normText.indexOf(tok, pos)) !== -1) {
            matches.push({ start: pos, end: pos + tok.length });
            pos += Math.max(1, tok.length);
        }
    });

    if (matches.length === 0) return textStr;

    matches.sort((a, b) => a.start - b.start);
    let merged = [matches[0]];
    for (let i = 1; i < matches.length; i++) {
        let last = merged[merged.length - 1];
        let curr = matches[i];
        if (curr.start <= last.end) {
            last.end = Math.max(last.end, curr.end);
        } else {
            merged.push(curr);
        }
    }

    let result = '';
    let lastIndex = 0;
    merged.forEach(m => {
        result += textStr.substring(lastIndex, m.start);
        const matchText = textStr.substring(m.start, m.end);
        result += `<span class="search-highlight-match" style="color: #ff6600 !important; font-weight: 900 !important; font-size: 1.05em !important; background: transparent !important; box-shadow: none !important; border: none !important;">${matchText}</span>`;
        lastIndex = m.end;
    });
    result += textStr.substring(lastIndex);
    return result;
}

function onAccountSearch() {
    buildAccountsList();
    const input = document.getElementById('account-search-input');
    const list = document.getElementById('autocomplete-list');
    if (!input || !list) return;
    
    const q = input.value.trim();
    list.innerHTML = '';
    
    function normStr(s) {
        return String(s || '')
            .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d))
            .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
            .toLowerCase()
            .replace(/[أإآ]/g, 'ا')
            .replace(/ة/g, 'ه')
            .replace(/ى/g, 'ي');
    }
    
    const normQ = normStr(q);
    const cleanPinQ = normQ.replace(/^(باسورد|رمز|كود|#)\s*/, '').trim();
    const qTokens = normQ.split(/\s+/).filter(Boolean);
    
    let results = ALL_ACCOUNTS.filter(a => {
        if (a.id === 'ALL') return false;
        if (qTokens.length === 0) return true;
        const cleanName = String(a.name || '').replace(/^\[\d+\]\s*/, '').replace(/^\d+\s*[-–]\s*/, '');
        const nameNorm = normStr(cleanName);
        const idNorm = normStr(a.id);
        const pinNorm = normStr(a.statementPin || '');
        const codeNumNorm = normStr(a.receiptCodeNum || '');
        const codeWordNorm = normStr(a.receiptCodeWord || '');
        const phoneNorm = normStr(a.phone || '');
        if (cleanPinQ && ((pinNorm && pinNorm === cleanPinQ) || (codeNumNorm && codeNumNorm === cleanPinQ))) {
            return true;
        }
        return qTokens.every(tok => {
            const cleanTok = tok.replace(/^#/, '');
            return nameNorm.includes(tok)
                || idNorm.includes(tok)
                || (pinNorm && (pinNorm === cleanTok || pinNorm.startsWith(cleanTok)))
                || (codeNumNorm && (codeNumNorm === cleanTok || codeNumNorm.includes(cleanTok)))
                || (codeWordNorm && codeWordNorm.includes(tok))
                || (phoneNorm && cleanTok.length >= 4 && phoneNorm.includes(cleanTok));
        });
    });

    // Smart Prefix-First Sort: startsWith(normQ) -> word-prefix -> PIN/Code -> substring
    if (normQ) {
        results.sort((a, b) => {
            const cleanA = normStr(String(a.name || '').replace(/^\[\d+\]\s*/, '').replace(/^\d+\s*[-–]\s*/, '')).trim();
            const cleanB = normStr(String(b.name || '').replace(/^\[\d+\]\s*/, '').replace(/^\d+\s*[-–]\s*/, '')).trim();
            const aPin = normStr(a.statementPin || ''), bPin = normStr(b.statementPin || '');
            const aCode = normStr(a.receiptCodeNum || ''), bCode = normStr(b.receiptCodeNum || '');
            const score = (nm, pin, code) => {
                if (cleanPinQ && pin && pin === cleanPinQ) return 100;
                if (cleanPinQ && code && code === cleanPinQ) return 95;
                if (nm === normQ) return 90;
                if (nm.startsWith(normQ)) return 80;
                if (nm.split(/\s+/).some(w => w.startsWith(normQ) || w.replace(/^ال/, '').startsWith(normQ))) return 60;
                return 20;
            };
            const diff = score(cleanB, bPin, bCode) - score(cleanA, aPin, aCode);
            return diff !== 0 ? diff : cleanA.localeCompare(cleanB, 'ar');
        });
    }
    
    // Live Bank Transfer Lookup in Autocomplete
    if (q.length >= 3 || /\d/.test(q)) {
        const qDig = q.replace(/\D/g, '');
        const matchingTransfers = [];
        const seenTrs = new Set();
        (ALL_TXNS || []).forEach(t => {
            if (!t || !t.transferNo) return;
            const trStr = String(t.transferNo).trim();
            if (seenTrs.has(trStr)) return;
            let m = trStr.toLowerCase().includes(normQ);
            if (!m && qDig.length >= 4) {
                m = trStr.replace(/\D/g, '').includes(qDig);
            }
            if (m) {
                seenTrs.add(trStr);
                matchingTransfers.push(t);
            }
        });

        matchingTransfers.slice(0, 3).forEach(t => {
            const trLi = document.createElement('li');
            trLi.className = 'transfer-autocomplete-item';
            trLi.style.cssText = 'background: rgba(168,85,247,0.25); border: 1.5px solid #a855f7; border-radius: 8px; margin-bottom: 6px; padding: 10px 14px; cursor: pointer;';
            const benefName = getAccountName(t.counterAccount) || getAccountName(t.account);
            trLi.innerHTML = `
                <div style="display:flex; justify-content:space-between; align-items:center; width:100%; gap:8px;">
                    <span style="font-weight:900; font-size:1.15rem; color:#ffd700; display:flex; align-items:center; gap:8px;">
                        <span style="font-size:1.3rem;">💳</span>
                        <span>تحويلة رقم: <strong style="color:#38bdf8; text-decoration:underline;">${t.transferNo}</strong></span>
                        <span style="color:#f8fafc; font-size:0.95rem; font-weight:normal;">(مضافة لـ: <strong style="color:#ffd700;">${benefName}</strong>)</span>
                    </span>
                    <span style="background:linear-gradient(135deg, #10b981, #059669); color:#fff; padding:4px 10px; border-radius:6px; font-size:0.82rem; font-weight:bold;">فحص ومطابقة ⏎</span>
                </div>
            `;
            trLi.onmousedown = (ev) => {
                ev.preventDefault();
                inspectBankTransfer(t.transferNo);
            };
            list.appendChild(trLi);
        });
    }

    if (results.length === 0 && list.children.length === 0) {
        list.innerHTML = '<li class="no-results" style="padding: 14px; color: #f87171; text-align: center; font-size: 1.2rem; font-weight: bold;">لا يوجد حساب مطابق (اضغط Enter للبحث كرقم تحويلة)</li>';
        list.style.display = 'block';
        return;
    }

    results.slice(0, 50).forEach(a => {
        let li = document.createElement('li');
        
        let badgeColor = '#64748b'; // Default
        if (a.type === 'عميل') badgeColor = '#3b82f6';
        if (a.type === 'مورد') badgeColor = '#f59e0b';
        if (a.type === 'صندوق' || a.type === 'خزنة') badgeColor = '#10b981';
        if (a.type === 'بنك') badgeColor = '#8b5cf6';
        
        const cleanName = String(a.name || '').replace(/^\[\d+\]\s*/, '').replace(/^\d+\s*[-–]\s*/, '');
        const highlightedName = highlightSearchMatches(cleanName, q);
        const codeBadges = [];
        if (a.statementPin) codeBadges.push(`<span style="background:rgba(16,185,129,0.22); color:#34d399; border:1px solid rgba(16,185,129,0.45); padding:2px 7px; border-radius:6px; font-size:0.8rem; font-family:monospace; font-weight:900;" title="باسورد كشف الحساب والواتساب">🔐 ${a.statementPin}</span>`);
        if (a.receiptCodeNum && a.receiptCodeNum !== a.statementPin) codeBadges.push(`<span style="background:rgba(56,189,248,0.2); color:#38bdf8; border:1px solid rgba(56,189,248,0.4); padding:2px 7px; border-radius:6px; font-size:0.8rem; font-family:monospace; font-weight:900;">#${a.receiptCodeNum}</span>`);
        if (a.receiptCodeWord) codeBadges.push(`<span style="background:rgba(245,158,11,0.2); color:#fbbf24; border:1px solid rgba(245,158,11,0.4); padding:2px 7px; border-radius:6px; font-size:0.8rem; font-weight:800;">🏷️ ${a.receiptCodeWord}</span>`);

        li.innerHTML = `
            <div style="display:flex; justify-content:space-between; align-items:center; width:100%; gap:12px;">
                <span class="acc-name-text" style="font-weight: 800; font-size: 1.25rem; color: #ffd700; display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap; text-shadow: 0 0 10px rgba(250, 204, 21, 0.35);">
                    <span style="font-size: 1.25rem;">${a.icon}</span>
                    <span>${highlightedName}</span>
                    ${codeBadges.join('')}
                </span>
                <span style="background:${badgeColor}; color:white; padding:4px 10px; border-radius:6px; font-size:0.85rem; font-weight: bold; min-width: 52px; text-align: center;">${a.type}</span>
            </div>
        `;
        li.onmousedown = () => selectAccount(a.id, cleanName, a.icon);
        list.appendChild(li);
    });
    
    list.style.display = 'block';
}

function onAccountSearchKey(e) {
    if (e.key === 'Escape') {
        const list = document.getElementById('autocomplete-list');
        if (list) list.style.display = 'none';
    } else if (e.key === 'Enter') {
        e.preventDefault();
        e.stopPropagation();
        triggerTransferOrAccountSearch();
    }
}

window.selectAccount = function selectAccount(id, name, icon) {
    const cleanTarget = String(id || 'ALL').trim() || 'ALL';
    window.__glExplicitAllAccounts = (cleanTarget === 'ALL');
    window.__glSelectedAccountId = cleanTarget;
    try {
        if (cleanTarget !== 'ALL') {
            sessionStorage.setItem('gl_selected_acc_id', cleanTarget);
            sessionStorage.setItem('gl_selected_acc_name', String(name || ''));
            sessionStorage.setItem('gl_selected_acc_icon', String(icon || '👤'));
        } else {
            sessionStorage.removeItem('gl_selected_acc_id');
            sessionStorage.removeItem('gl_selected_acc_name');
        }
    } catch (_) {}
    const accSel = document.getElementById('filter-account');
    if (accSel) {
        if (accSel.tagName === 'SELECT' && accSel.options && cleanTarget !== 'ALL' && !Array.from(accSel.options).some(o => o.value === cleanTarget)) {
            const opt = document.createElement('option');
            opt.value = cleanTarget;
            opt.textContent = `${icon || '👤'} ${name || cleanTarget}`;
            accSel.appendChild(opt);
        }
        accSel.value = cleanTarget;
    }
    const wrap = document.getElementById('account-search-wrap');
    const chip = document.getElementById('selected-chip');
    
    if (wrap) wrap.style.display = 'none';
    
    if (chip) {
        chip.style.display = 'flex';
        document.getElementById('chip-icon').innerText = icon || '🏷️';
        const cleanName = String(name || '').replace(/^\[\d+\]\s*/, '').replace(/^\d+\s*[-–]\s*/, '');
        document.getElementById('chip-name').innerText = cleanName;
    }
    
    const list = document.getElementById('autocomplete-list');
    if (list) list.style.display = 'none';

    if (id && id !== 'ALL') {
        currentDateMode = 'all';
        const allChk = document.getElementById('gl-all-periods-chk');
        const allBtn = document.getElementById('gl-all-periods-btn');
        if (allChk) allChk.checked = true;
        if (allBtn) allBtn.classList.add('is-active');
    }
    
    runReport(); // Auto run report on selection
}

function clearAccountSearch() {
    window.__glExplicitAllAccounts = false;
    window.__glSelectedAccountId = 'ALL';
    try {
        sessionStorage.removeItem('gl_selected_acc_id');
        sessionStorage.removeItem('gl_selected_acc_name');
        sessionStorage.removeItem('gl_open_preset_idx');
    } catch (_) {}
    document.getElementById('filter-account').value = 'ALL';
    
    const chip = document.getElementById('selected-chip');
    if (chip) chip.style.display = 'none';
    
    const wrap = document.getElementById('account-search-wrap');
    const input = document.getElementById('account-search-input');
    
    if (wrap) wrap.style.display = 'flex';
    if (input) {
        input.value = '';
        input.focus();
    }
    
    // Close any transfer inquiry card
    if (typeof closeTransferInquiryCard === 'function') closeTransferInquiryCard();

    // Reset Report View
    const tbody = document.getElementById('recent-tbody');
    if (tbody) {
        tbody.innerHTML = `
            <tr class="empty-state">
                <td colspan="14">
                    <div style="text-align: center; padding: 40px; color: #64748b;">
                        <div style="font-size: 3rem; margin-bottom: 10px; opacity: 0.5;">📊</div>
                        <h3>لا توجد بيانات للعرض</h3>
                        <p style="font-size: 0.9rem; margin-top: 5px;">الرجاء تحديد الحساب وتحديد الفترة ثم الضغط على "تشغيل التقرير"</p>
                    </div>
                </td>
            </tr>
        `;
    }
    
    const summaryCards = document.getElementById('summary-cards');
    if (summaryCards) summaryCards.style.display = 'none';
    
    const printHeader = document.getElementById('print-header');
    if (printHeader) printHeader.style.display = 'none';
    
    const auditStamp = document.getElementById('audit-stamp');
    if (auditStamp) auditStamp.style.display = 'none';
    
    const secActions = document.getElementById('secondary-actions');
    if (secActions) {
        secActions.style.display = 'none';
        secActions.style.opacity = '0';
        secActions.style.transform = 'translateY(10px)';
    }

    onAccountSearch(); // show list again
}

// Ensure autocomplete closes on outside click
document.addEventListener('mousedown', function(e) {
    if (!e.target.closest('.search-wrap')) {
        const list = document.getElementById('autocomplete-list');
        if (list) list.style.display = 'none';
    }
});

/* ══════════════════════════════════════════════════════════
   BANK TRANSFER INSPECTOR & VERIFICATION ENGINE (كشف الحساب)
   ══════════════════════════════════════════════════════════ */
let currentSearchedTransferNo = '';

window.closeTransferInquiryCard = function() {
    const container = document.getElementById('transfer-search-result-container');
    if (container) {
        container.style.display = 'none';
        container.innerHTML = '';
    }
    currentSearchedTransferNo = '';
    document.querySelectorAll('.transfer-matched-row').forEach(tr => tr.classList.remove('transfer-matched-row'));
};

window.openBeneficiaryStatement = function(accId, accName, transferNo) {
    if (!accId) return;
    currentSearchedTransferNo = transferNo || '';
    
    // Select the account in the ledger
    selectAccount(accId, accName, '👤');
    
    // Smoothly scroll down to the table and highlight
    setTimeout(() => {
        highlightTransferRows(transferNo);
        const table = document.getElementById('recent-table');
        if (table) {
            table.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }, 400);
};

window.filterLedgerByTransfer = function(transferNo) {
    if (!transferNo) return;
    currentSearchedTransferNo = transferNo;
    const smartEl = document.getElementById('filter-smart');
    if (smartEl) {
        smartEl.value = transferNo;
    }
    document.getElementById('filter-account').value = 'ALL';
    const wrap = document.getElementById('account-search-wrap');
    const chip = document.getElementById('selected-chip');
    if (wrap) wrap.style.display = 'flex';
    if (chip) chip.style.display = 'none';
    
    runReport();
    
    setTimeout(() => {
        highlightTransferRows(transferNo);
        const table = document.getElementById('recent-table');
        if (table) table.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }, 350);
};

window.triggerTransferOrAccountSearch = function(customQuery) {
    const input = document.getElementById('account-search-input');
    const smartInput = document.getElementById('filter-smart');
    const q = (typeof customQuery === 'string' ? customQuery : ((input && input.value) ? input.value : (smartInput ? smartInput.value : ''))).trim();
    if (!q) {
        if (typeof showToast === 'function') showToast('يرجى كتابة اسم الحساب أو رقم التحويلة للبحث', 'info');
        return;
    }

    const list = document.getElementById('autocomplete-list');
    if (list) list.style.display = 'none';

    if (typeof customQuery !== 'string' && input && input.value && input.value.trim()) {
        if (typeof buildAccountsList === 'function') buildAccountsList();
        const norm = (s) => String(s || '').toLowerCase().replace(/[\u064B-\u065F\u0670\u0640]/g, '').replace(/[أإآٱ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').trim();
        const qNorm = norm(q);
        const match = (ALL_ACCOUNTS || []).find(a => a && a.id !== 'ALL' && (norm(a.name) === qNorm || String(a.statementPin || '') === q || String(a.receiptCodeNum || '') === q))
                   || (ALL_ACCOUNTS || []).find(a => a && a.id !== 'ALL' && norm(a.name).includes(qNorm));
        if (match) {
            selectAccount(match.id, match.name, match.icon);
            return;
        }
    }

    inspectBankTransfer(q);
};

window.inspectBankTransfer = function(query) {
    const container = document.getElementById('transfer-search-result-container');
    if (!container) return;
    
    const cleanQ = String(query || '').trim();
    if (!cleanQ) return;
    
    currentSearchedTransferNo = cleanQ;
    const qLower = cleanQ.toLowerCase();
    const qDigits = cleanQ.replace(/\D/g, '');
    
    ALL_TXNS = collectAllTransactions();
    
    function isTransferMatch(val) {
        if (!val) return false;
        const s = String(val).trim().toLowerCase();
        if (s === qLower) return true;
        if (cleanQ.length >= 3 && s.includes(qLower)) return true;
        if (qDigits.length >= 4) {
            const valDigits = s.replace(/\D/g, '');
            if (valDigits && (valDigits === qDigits || valDigits.endsWith(qDigits) || valDigits.includes(qDigits))) return true;
        }
        return false;
    }

    const matchedTxns = [];
    (ALL_TXNS || []).forEach(t => {
        if (!t) return;
        const trNo = t.transferNo || '';
        const chkNo = t.checkNo || '';
        const stmt = t.statement || '';
        const note = t.additionalNote || '';
        
        let matched = false;
        let matchedNo = '';
        
        if (isTransferMatch(trNo)) {
            matched = true;
            matchedNo = trNo;
        } else if (isTransferMatch(chkNo)) {
            matched = true;
            matchedNo = chkNo;
        } else if (cleanQ.length >= 4 && (isTransferMatch(stmt) || isTransferMatch(note))) {
            matched = true;
            matchedNo = cleanQ;
        }
        
        if (matched) {
            matchedTxns.push({ txn: t, matchedTransferNo: matchedNo || cleanQ });
        }
    });

    // Also scan raw source tables directly to ensure zero omission
    const rawMatches = [];
    const getTK = window.getTenantKey || ((k) => k);

    function scanSource(key, typeLabel, typeKey) {
        let list = [];
        try { list = JSON.parse(localStorage.getItem(getTK(key)) || localStorage.getItem(key) || '[]'); } catch(e) {}
        if (!Array.isArray(list)) list = Object.values(list || {});
        list.forEach(v => {
            if (!v || v.deleted) return;
            const refNo = v.voucherNo || v.id || v.invoiceNo || '';
            
            if (Array.isArray(v.bankTransfers)) {
                v.bankTransfers.forEach(bt => {
                    if (isTransferMatch(bt.transferNo || bt.reference)) {
                        rawMatches.push({
                            source: key,
                            voucherRef: refNo,
                            voucherType: typeKey,
                            voucherTypeLabel: typeLabel,
                            transferNo: bt.transferNo || bt.reference,
                            amount: parseNum(bt.amount || v.amount || v.totalAmount),
                            currency: v.currency || 'SDG',
                            date: v.date,
                            time: v.time,
                            bankName: bt.bankName || bt.note || v.bankName || 'البنك',
                            statement: bt.statement || v.description || v.statement || '',
                            raw: v
                        });
                    }
                });
            } else if (isTransferMatch(v.transferNo || v.mobileTransferNo)) {
                rawMatches.push({
                    source: key,
                    voucherRef: refNo,
                    voucherType: typeKey,
                    voucherTypeLabel: typeLabel,
                    transferNo: v.transferNo || v.mobileTransferNo,
                    amount: parseNum(v.amount || v.totalAmount || v.amountLocal),
                    currency: v.currency || 'SDG',
                    date: v.date,
                    time: v.time,
                    bankName: v.bankName || v.mobileNote || 'البنك',
                    statement: v.statement || v.description || '',
                    raw: v
                });
            }
            
            if (Array.isArray(v.items)) {
                v.items.forEach(item => {
                    if (!item) return;
                    if (Array.isArray(item.bankTransfers)) {
                        item.bankTransfers.forEach(bt => {
                            if (isTransferMatch(bt.transferNo || bt.reference)) {
                                rawMatches.push({
                                    source: key,
                                    voucherRef: refNo,
                                    voucherType: typeKey,
                                    voucherTypeLabel: typeLabel,
                                    transferNo: bt.transferNo || bt.reference,
                                    amount: parseNum(bt.amount || item.amount),
                                    currency: v.currency || 'SDG',
                                    date: v.date,
                                    time: v.time,
                                    bankName: bt.bankName || item.bankName || 'البنك',
                                    statement: bt.statement || item.statement || v.description || '',
                                    item: item,
                                    raw: v
                                });
                            }
                        });
                    } else if (isTransferMatch(item.transferNo)) {
                        rawMatches.push({
                            source: key,
                            voucherRef: refNo,
                            voucherType: typeKey,
                            voucherTypeLabel: typeLabel,
                            transferNo: item.transferNo,
                            amount: parseNum(item.amount),
                            currency: v.currency || 'SDG',
                            date: v.date,
                            time: v.time,
                            bankName: item.bankName || 'البنك',
                            statement: item.statement || v.description || '',
                            item: item,
                            raw: v
                        });
                    }
                });
            }
        });
    }

    scanSource('erp_payments_v1', 'سند صرف مجمع', 'multi-payment');
    scanSource('erp_receipts_v1', 'سند قبض مجمع', 'multi-receipt');
    scanSource('erp_single_payments_v1', 'سند صرف نقدية', 'payment');
    scanSource('erp_single_receipts_v1', 'سند قبض نقدية', 'receipt');
    scanSource('erp_sales_invoices_v1', 'فاتورة مبيعات', 'invoice');
    scanSource('erp_purchase_invoices_v1', 'فاتورة مشتريات', 'purchase');

    const operations = [];
    const opKeys = new Set();

    matchedTxns.forEach(({ txn, matchedTransferNo }) => {
        const ref = txn.ref || '';
        const opKey = `${txn.type}_${ref}_${matchedTransferNo}`;
        if (opKeys.has(opKey)) return;
        opKeys.add(opKey);
        
        const legs = (ALL_TXNS || []).filter(x => x && x.ref === ref && (x.transferNo === txn.transferNo || x.type === txn.type));
        
        let beneficiaryId = '';
        let beneficiaryName = '';
        let bankAccountId = '';
        let bankAccountName = txn.bankName || '';
        let directionLabel = '';
        let addedToText = '';
        
        const isPayment = (txn.type === 'payment' || txn.type === 'multi-payment' || txn.type === 'comprehensive-payment');
        const isReceipt = (txn.type === 'receipt' || txn.type === 'multi-receipt' || txn.type === 'comprehensive-receipt');
        const isSales = (txn.type === 'invoice' || txn.type === 'sales');
        const isPurchase = (txn.type === 'purchase');

        if (isPayment) {
            directionLabel = 'سند صرف (تحويل بنكي صادر)';
            const debLeg = legs.find(l => parseNum(l.debit) > 0) || txn;
            const credLeg = legs.find(l => parseNum(l.credit) > 0) || txn;
            beneficiaryId = debLeg.account;
            beneficiaryName = getAccountName(beneficiaryId);
            bankAccountId = credLeg.account;
            if (!bankAccountName) bankAccountName = getAccountName(bankAccountId);
            
            addedToText = `مضافة ومسددة لحساب المستفيد: <strong style="color:#ffd700; font-size:1.4rem;">${beneficiaryName}</strong> <span style="font-size:0.95rem; color:#94a3b8; font-weight:normal;">(مدفوعة من حساب: ${bankAccountName})</span>`;
        } else if (isReceipt) {
            directionLabel = 'سند قبض (تحويل بنكي وارد)';
            const credLeg = legs.find(l => parseNum(l.credit) > 0) || txn;
            const debLeg = legs.find(l => parseNum(l.debit) > 0) || txn;
            beneficiaryId = credLeg.account;
            beneficiaryName = getAccountName(beneficiaryId);
            bankAccountId = debLeg.account;
            if (!bankAccountName) bankAccountName = getAccountName(bankAccountId);
            
            addedToText = `مقيدة لحساب العميل/الدافع: <strong style="color:#ffd700; font-size:1.4rem;">${beneficiaryName}</strong> <span style="font-size:0.95rem; color:#34d399; font-weight:normal;">(تم إيداعها في: ${bankAccountName})</span>`;
        } else if (isSales) {
            directionLabel = 'فاتورة مبيعات';
            beneficiaryId = txn.counterAccount && !txn.counterAccount.startsWith('revenue') ? txn.counterAccount : txn.account;
            beneficiaryName = getAccountName(beneficiaryId);
            if (!bankAccountName) bankAccountName = 'البنك';
            
            addedToText = `مقيدة لحساب العميل: <strong style="color:#ffd700; font-size:1.4rem;">${beneficiaryName}</strong> <span style="font-size:0.95rem; color:#94a3b8; font-weight:normal;">(سداد فاتورة مبيعات #${ref} وأودعت في: ${bankAccountName})</span>`;
        } else if (isPurchase) {
            directionLabel = 'فاتورة مشتريات';
            beneficiaryId = txn.account && !txn.account.startsWith('exp') ? txn.account : txn.counterAccount;
            beneficiaryName = getAccountName(beneficiaryId);
            if (!bankAccountName) bankAccountName = 'البنك';
            
            addedToText = `مضافة ومسددة لحساب المورد: <strong style="color:#ffd700; font-size:1.4rem;">${beneficiaryName}</strong> <span style="font-size:0.95rem; color:#94a3b8; font-weight:normal;">(سداد فاتورة مشتريات #${ref} من: ${bankAccountName})</span>`;
        } else {
            beneficiaryId = txn.account;
            beneficiaryName = getAccountName(beneficiaryId);
            addedToText = `مقيدة في الحساب: <strong style="color:#ffd700; font-size:1.4rem;">${beneficiaryName}</strong> <span style="font-size:0.95rem; color:#94a3b8; font-weight:normal;">(الحساب المقابل: ${getAccountName(txn.counterAccount)})</span>`;
        }

        operations.push({
            transferNo: matchedTransferNo || txn.transferNo || cleanQ,
            voucherRef: ref,
            voucherType: txn.type,
            voucherTypeLabel: txn.typeLabel || directionLabel,
            date: txn.date,
            time: txn.time || '',
            amount: parseNum(txn.debit || txn.credit || 0),
            currency: txn.currency || 'SDG',
            bankName: bankAccountName || 'البنك',
            counterAccountName: getAccountName(txn.counterAccount),
            beneficiaryId: beneficiaryId,
            beneficiaryName: beneficiaryName,
            addedToText: addedToText,
            statement: txn.statement || txn.additionalNote || '',
            txn: txn
        });
    });

    rawMatches.forEach(rm => {
        const opKey = `${rm.voucherType}_${rm.voucherRef}_${rm.transferNo}`;
        if (opKeys.has(opKey)) return;
        opKeys.add(opKey);
        
        let beneficiaryId = '';
        let beneficiaryName = '';
        let addedToText = '';
        
        if (rm.item) {
            beneficiaryId = rm.item.accountId || rm.item.account || rm.item.accountName;
            beneficiaryName = getAccountName(beneficiaryId) || rm.item.accountName || beneficiaryId;
        } else if (rm.raw) {
            if (rm.voucherType === 'multi-payment' || rm.voucherType === 'payment') {
                beneficiaryId = rm.raw.toAccount || rm.raw.accountId || rm.raw.supplierId || rm.raw.customerId;
            } else {
                beneficiaryId = rm.raw.fromAccount || rm.raw.accountId || rm.raw.customerId || rm.raw.supplierId;
            }
            beneficiaryName = getAccountName(beneficiaryId);
        }
        
        if (rm.voucherType === 'multi-payment' || rm.voucherType === 'payment') {
            addedToText = `مضافة ومسددة لحساب المستفيد: <strong style="color:#ffd700; font-size:1.4rem;">${beneficiaryName}</strong> <span style="font-size:0.95rem; color:#94a3b8; font-weight:normal;">(مدفوعة من حساب: ${rm.bankName})</span>`;
        } else {
            addedToText = `مقيدة لحساب العميل/الدافع: <strong style="color:#ffd700; font-size:1.4rem;">${beneficiaryName}</strong> <span style="font-size:0.95rem; color:#34d399; font-weight:normal;">(تم إيداعها في: ${rm.bankName})</span>`;
        }
        
        operations.push({
            transferNo: rm.transferNo,
            voucherRef: rm.voucherRef,
            voucherType: rm.voucherType,
            voucherTypeLabel: rm.voucherTypeLabel,
            date: rm.date,
            time: rm.time || '',
            amount: rm.amount,
            currency: rm.currency,
            bankName: rm.bankName,
            counterAccountName: beneficiaryName,
            beneficiaryId: beneficiaryId,
            beneficiaryName: beneficiaryName,
            addedToText: addedToText,
            statement: rm.statement,
            raw: rm.raw
        });
    });

    if (operations.length === 0) {
        const cleanPinSearch = qLower.replace(/^(باسورد|رمز|كود|#)\s*/, '').trim();
        let foundAccount = ALL_ACCOUNTS.find(a => {
            if (!a || a.id === 'ALL') return false;
            const cleanName = String(a.name || '').replace(/^\[\d+\]\s*/, '').replace(/^\d+\s*[-–]\s*/, '').trim().toLowerCase();
            const pinStr = String(a.statementPin || '').trim().toLowerCase();
            const codeNumStr = String(a.receiptCodeNum || '').trim().toLowerCase();
            const codeWordStr = String(a.receiptCodeWord || '').trim().toLowerCase();
            return cleanName === qLower
                || a.id.toLowerCase() === qLower
                || (cleanPinSearch && pinStr && pinStr === cleanPinSearch)
                || (cleanPinSearch && codeNumStr && codeNumStr === cleanPinSearch)
                || (codeWordStr && codeWordStr === qLower);
        });

        if (foundAccount) {
            container.style.display = 'none';
            selectAccount(foundAccount.id, foundAccount.name, foundAccount.icon);
            return;
        }

        renderTransferNotFoundCard(cleanQ);
        return;
    }

    renderTransferSuccessCard(cleanQ, operations);
};

function renderTransferSuccessCard(query, operations) {
    const container = document.getElementById('transfer-search-result-container');
    if (!container) return;

    const isMultiple = operations.length > 1;
    
    let html = `
    <div class="transfer-inquiry-card">
        <!-- Top Status Bar -->
        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:14px; border-bottom:1px solid rgba(255,255,255,0.12); padding-bottom:10px; flex-wrap:wrap; gap:10px;">
            <div style="display:flex; align-items:center; gap:12px;">
                <span style="font-size:2.2rem; filter:drop-shadow(0 0 8px rgba(52,211,153,0.6));">✅</span>
                <div>
                    <div style="font-size:1.25rem; font-weight:900; color:#34d399; display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <span>تم العثور على التحويلة بنجاح ومطابقتها في النظام</span>
                        ${isMultiple ? `<span style="background:#f59e0b; color:#000; font-size:0.75rem; padding:2px 8px; border-radius:10px; font-weight:900;">⚠️ ${operations.length} عمليات مطابقة بنفس الرقم</span>` : ''}
                    </div>
                    <div style="font-size:0.85rem; color:#94a3b8; margin-top:2px;">
                        بيانات التحويلة البنكية المؤكدة ومطابقة الطرف المستفيد في كشف الحساب
                    </div>
                </div>
            </div>
            <button type="button" onclick="closeTransferInquiryCard()" style="background:rgba(239,68,68,0.15); border:1px solid rgba(239,68,68,0.35); color:#f87171; border-radius:8px; padding:6px 14px; cursor:pointer; font-weight:bold; font-size:0.9rem; transition:all 0.2s;" onmouseover="this.style.background='rgba(239,68,68,0.3)'" onmouseout="this.style.background='rgba(239,68,68,0.15)'">
                ✕ إغلاق النتيجة
            </button>
        </div>
    `;

    operations.forEach((op, idx) => {
        html += `
        <div style="background: rgba(15, 23, 42, 0.65); border: 1.5px solid ${idx === 0 ? '#eab308' : 'rgba(255,255,255,0.15)'}; border-radius: 14px; padding: 16px 20px; margin-bottom: 14px; box-shadow: 0 6px 20px rgba(0,0,0,0.35);">
            ${isMultiple ? `<div style="font-size:0.88rem; font-weight:bold; color:#38bdf8; margin-bottom:8px;">📌 العملية رقم (${idx + 1}):</div>` : ''}
            
            <!-- Crucial Section: أضيفت لمن؟ -->
            <div style="background: linear-gradient(135deg, rgba(234, 179, 8, 0.15), rgba(0, 0, 0, 0.4)); border: 2px solid #eab308; border-radius: 12px; padding: 14px 18px; margin-bottom: 14px; box-shadow: 0 4px 15px rgba(234,179,8,0.2);">
                <div style="font-size: 0.88rem; font-weight: 800; color: #cbd5e1; margin-bottom: 6px;">👤 أضيفت لمن؟ (الحساب المستفيد / المسجل لصالحه):</div>
                <div style="font-size: 1.35rem; font-weight: 900; color: #ffd700; text-shadow: 0 0 10px rgba(250,204,21,0.4);">
                    ${op.addedToText}
                </div>
            </div>

            <!-- Details Grid -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; margin-bottom: 12px;">
                <div class="transfer-info-box">
                    <span class="info-label">🔢 رقم التحويلة:</span>
                    <span class="info-val" style="color:#ffd700; font-family:monospace; letter-spacing:1px;">${op.transferNo}</span>
                </div>
                <div class="transfer-info-box">
                    <span class="info-label">💰 المبلغ:</span>
                    <span class="info-val" style="color:#34d399; font-family:monospace;">${fmtNum(op.amount)} ${op.currency}</span>
                </div>
                <div class="transfer-info-box">
                    <span class="info-label">📅 تاريخ ووقت الحركة:</span>
                    <span class="info-val">${op.date} ${op.time ? '<small style="color:#94a3b8;">(' + op.time + ')</small>' : ''}</span>
                </div>
                <div class="transfer-info-box">
                    <span class="info-label">📑 نوع ورقم السند:</span>
                    <span class="info-val" style="color:#38bdf8;">${op.voucherTypeLabel} #${op.voucherRef}</span>
                </div>
                <div class="transfer-info-box">
                    <span class="info-label">🏦 البنك المستخدم:</span>
                    <span class="info-val" style="color:#e879f9;">${op.bankName || 'البنك'}</span>
                </div>
            </div>

            <!-- Notes -->
            <div style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 8px; padding: 8px 14px; margin-bottom: 14px;">
                <span style="font-size: 0.82rem; font-weight: bold; color: #94a3b8;">📝 البيان المسجل بالسند: </span>
                <span style="font-size: 0.92rem; font-weight: 700; color: #f8fafc;">${op.statement || 'لا يوجد بيان إضافي'}</span>
            </div>

            <!-- Action Buttons -->
            <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                ${op.beneficiaryId ? `
                <button type="button" class="btn-run" onclick="openBeneficiaryStatement('${op.beneficiaryId}', '${op.beneficiaryName}', '${op.transferNo}')" style="background: linear-gradient(135deg, #10b981, #059669); font-size:0.9rem; height:38px; box-shadow: 0 4px 14px rgba(16,185,129,0.4);">
                    📋 فتح كشف حساب الطرف (${op.beneficiaryName})
                </button>
                ` : ''}
                <button type="button" class="btn-run" onclick="navigateToOriginalVoucher('${op.voucherType}', '${op.voucherRef}')" style="background: linear-gradient(135deg, #3b82f6, #1d4ed8); font-size:0.9rem; height:38px; box-shadow: 0 4px 14px rgba(59,130,246,0.4);">
                    🔗 الذهاب إلى أصل السند #${op.voucherRef}
                </button>
                <button type="button" class="btn-action-secondary" onclick="filterLedgerByTransfer('${op.transferNo}')" style="font-size:0.88rem; height:38px;">
                    🔍 إظهار قيود هذه التحويلة في الجدول
                </button>
            </div>
        </div>
        `;
    });

    html += `</div>`;
    container.innerHTML = html;
    container.style.display = 'block';

    highlightTransferRows(query);
}

function renderTransferNotFoundCard(query) {
    const container = document.getElementById('transfer-search-result-container');
    if (!container) return;

    container.innerHTML = `
    <div class="transfer-inquiry-card" style="background: linear-gradient(135deg, rgba(239, 68, 68, 0.12), rgba(15, 23, 42, 0.96)); border-color: #ef4444; box-shadow: 0 10px 30px rgba(239,68,68,0.2);">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px; flex-wrap:wrap; gap:10px;">
            <div style="display:flex; align-items:center; gap:12px;">
                <span style="font-size:2.4rem;">❌</span>
                <div>
                    <div style="font-size:1.22rem; font-weight:900; color:#f87171;">
                        لم يتم العثور على أي تحويلة بنكية برقم: <span style="color:#ffd700; font-family:monospace; background:rgba(0,0,0,0.4); padding:2px 10px; border-radius:6px; border:1px solid rgba(250,204,21,0.3);">${query}</span>
                    </div>
                    <div style="font-size:0.88rem; color:#cbd5e1; margin-top:4px;">
                        تم فحص جميع سندات القبض والصرف، فواتير المبيعات، فواتير المشتريات، والقيود اليومية.
                    </div>
                </div>
            </div>
            <button type="button" onclick="closeTransferInquiryCard()" style="background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.2); color:#fff; border-radius:8px; padding:6px 14px; cursor:pointer; font-weight:bold;">
                ✕ إغلاق
            </button>
        </div>
        <div style="background:rgba(0,0,0,0.35); border-radius:10px; padding:12px 18px; border-right:4px solid #ef4444; color:#fca5a5; font-size:0.95rem; font-weight:700;">
            ⚠️ <strong>النتيجة المؤكدة:</strong> هذه التحويلة <strong>غير مضافة وغير مسجلة بالنظام نهائياً</strong>، ولم يتم تقييدها في حساب أي عميل أو مورد أو حساب بنكي.
        </div>
    </div>
    `;
    container.style.display = 'block';
}

function highlightTransferRows(transferNo) {
    if (!transferNo) return;
    const cleanNo = String(transferNo).trim().toLowerCase();
    const cleanDigits = cleanNo.replace(/\D/g, '');
    
    const table = document.getElementById('recent-table');
    if (!table) return;
    
    let firstMatchedRow = null;
    const rows = table.querySelectorAll('tbody tr');
    rows.forEach(tr => {
        const tdTr = tr.querySelector('td[data-col-id="transferNo"]');
        const text = (tdTr ? tdTr.textContent : tr.textContent).trim().toLowerCase();
        let isMatch = text.includes(cleanNo);
        if (!isMatch && cleanDigits.length >= 4) {
            isMatch = text.replace(/\D/g, '').includes(cleanDigits);
        }
        if (isMatch) {
            tr.classList.add('transfer-matched-row');
            if (!firstMatchedRow) firstMatchedRow = tr;
        } else {
            tr.classList.remove('transfer-matched-row');
        }
    });
    
    if (firstMatchedRow) {
        firstMatchedRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if (typeof window.renderLedgerPresets === 'function') window.renderLedgerPresets();
    const input = document.getElementById('account-search-input');
    if (input) {
        input.addEventListener('focus', onAccountSearch);
        input.addEventListener('click', onAccountSearch);
        input.addEventListener('input', onAccountSearch);
        input.addEventListener('keydown', onAccountSearchKey);
    }
    const smartInput = document.getElementById('filter-smart');
    if (smartInput) {
        smartInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                triggerTransferOrAccountSearch(smartInput.value);
            }
        });
    }
});

function collectAllTransactions(forceRebuild = false) {
    // Cache live rebuilt GL for 15s (strictly scoped per tenant & invalidated on data updates) to make opening/filtering instant
    const now = Date.now();
    const curTid = String((typeof window.getActiveTenantId === 'function' ? window.getActiveTenantId() : '') || (window.SERVER_TENANT && window.SERVER_TENANT.id) || '').trim();
    if (!forceRebuild && Array.isArray(window._LAST_REBUILT_GL_TXNS) && window._LAST_REBUILT_GL_TENANT === curTid && (now - (window._LAST_REBUILT_GL_AT || 0)) < 30000) {
        return window._LAST_REBUILT_GL_TXNS;
    }
    if (typeof window.rebuildGLFromAllTables === 'function') {
        try {
            const liveTxns = window.rebuildGLFromAllTables(false);
            if (Array.isArray(liveTxns)) {
                window._LAST_REBUILT_GL_TXNS = liveTxns;
                window._LAST_REBUILT_GL_AT = now;
                window._LAST_REBUILT_GL_TENANT = curTid;
                return liveTxns;
            }
        } catch(e) {
            console.warn('GL rebuild error:', e);
        }
    }
    if (Array.isArray(window._LAST_REBUILT_GL_TXNS)) return window._LAST_REBUILT_GL_TXNS;
    const getTenantKey = window.getTenantKey || ((k) => k);
    let txns = [];
    try {
        txns = JSON.parse(localStorage.getItem(getTenantKey('erp_gl_v1')) || '[]');
    } catch(e) {
        txns = [];
    }
    return Array.isArray(txns) ? txns : Object.values(txns || {});
}

function extractFilters() {
    ALL_TXNS = collectAllTransactions();
    
    // Currencies
    const curSet = new Set();
    // Cost Centers
    const ccSet = new Set();

    ALL_TXNS.forEach(t => {
        if(t.currency) curSet.add(t.currency);
        if(t.costCenter) ccSet.add(t.costCenter);
    });

    const curSelect = document.getElementById('filter-currency');
    if(curSelect) {
        curSelect.innerHTML = '<option value="ALL">جميع العملات</option>';
        Array.from(curSet).forEach(c => {
            curSelect.innerHTML += `<option value="${c}">${c}</option>`;
        });
    }

    const ccSelect = document.getElementById('filter-costcenter');
    if(ccSelect) {
        ccSelect.innerHTML = '<option value="ALL">جميع مراكز التكلفة</option>';
        Array.from(ccSet).forEach(cc => {
            ccSelect.innerHTML += `<option value="${cc}">${cc}</option>`;
        });
    }
}

/* ─── Real-Time Master Data & Inbound Receipts Sync for General Ledger ─── */
let _isSyncingGLBackend = false;
async function syncLiveMasterAndReceiptsForGL(forceRefreshUI = true) {
    if (_isSyncingGLBackend) return;
    _isSyncingGLBackend = true;
    try {
        const getTenantKey = window.getTenantKey || ((k) => k);
        const uObj = (() => { try { return JSON.parse(localStorage.getItem('user') || '{}'); } catch(_) { return {}; } })();
        const tId = String((window.SERVER_TENANT && window.SERVER_TENANT.id) || uObj.tenant_id || localStorage.getItem('currentTenantId') || '').trim();
        if (!tId) { _isSyncingGLBackend = false; return; }
        let changed = false;

        // 0. Skip redundant cloud pull if synced within the last 45s so previous transactions open instantly
        const _lastPull = Number(sessionStorage.getItem('magaies_gl_last_pull_ts') || 0);
        if (typeof window.pullFromCloud === 'function' && (Date.now() - _lastPull > 45000)) {
            sessionStorage.setItem('magaies_gl_last_pull_ts', String(Date.now()));
            try { await window.pullFromCloud(true); } catch (e) {}
        }

        // 1 & 2. Fetch fresh master data & verified receipts IN PARALLEL with strict Bearer + X-Tenant-Id headers
        const glTok = localStorage.getItem('authToken') || localStorage.getItem('erp_token') || localStorage.getItem('saas_token') || '';
        const glHdrs = { 'X-Tenant-Id': tId };
        if (glTok) glHdrs['Authorization'] = 'Bearer ' + glTok;
        const [masterRes, recRes] = await Promise.all([
            fetch('api/get_master_data.php?_t=' + Date.now(), { cache: 'no-store', headers: glHdrs }),
            fetch('api/inbound_receipts.php?action=list&_t=' + Date.now(), { cache: 'no-store', headers: glHdrs })
        ]);
        const [masterData, recData] = await Promise.all([masterRes.json(), recRes.json()]);
        if (masterData && masterData.tenant_id && String(masterData.tenant_id) !== tId) { _isSyncingGLBackend = false; return; }
        if (masterData && masterData.status === 'success') {
            if (Array.isArray(masterData.customers)) {
                const newCustStr = JSON.stringify(masterData.customers);
                if (localStorage.getItem(getTenantKey('erp_customers_v1')) !== newCustStr) {
                    localStorage.setItem(getTenantKey('erp_customers_v1'), newCustStr);
                    changed = true;
                }
            }
            if (Array.isArray(masterData.suppliers)) {
                const newSuppStr = JSON.stringify(masterData.suppliers);
                if (localStorage.getItem(getTenantKey('erp_suppliers_v1')) !== newSuppStr) {
                    localStorage.setItem(getTenantKey('erp_suppliers_v1'), newSuppStr);
                    changed = true;
                }
            }
            if (Array.isArray(masterData.banks)) {
                const newBankStr = JSON.stringify(masterData.banks);
                if (localStorage.getItem(getTenantKey('erp_banks_v1')) !== newBankStr) {
                    localStorage.setItem(getTenantKey('erp_banks_v1'), newBankStr);
                    changed = true;
                }
            }
            if (Array.isArray(masterData.safes)) {
                const newSafeStr = JSON.stringify(masterData.safes);
                if (localStorage.getItem(getTenantKey('erp_safes_v1')) !== newSafeStr) {
                    localStorage.setItem(getTenantKey('erp_safes_v1'), newSafeStr);
                    changed = true;
                }
            }
        }

        if (recData && recData.success && Array.isArray(recData.data)) {
            // Purge any legacy duplicate whatsapp_inbound entries from erp_receipts_v1 (canonical store is erp_single_receipts_v1)
            const rKeyGrp = getTenantKey('erp_receipts_v1');
            try {
                let grpRecs = JSON.parse(localStorage.getItem(rKeyGrp) || '[]');
                if (Array.isArray(grpRecs)) {
                    const filteredGrp = grpRecs.filter(v => v && v.source !== 'whatsapp_inbound' && !v.isWhatsAppInbound && !v.inboundReceiptId);
                    if (filteredGrp.length !== grpRecs.length) {
                        localStorage.setItem(rKeyGrp, JSON.stringify(filteredGrp));
                        changed = true;
                    }
                }
            } catch (_) {}

            const rKey = getTenantKey('erp_single_receipts_v1');
            let storedReceipts = [];
            try {
                storedReceipts = JSON.parse(localStorage.getItem(rKey) || '[]');
                if (!Array.isArray(storedReceipts)) storedReceipts = Object.values(storedReceipts || {});
            } catch (e) { storedReceipts = []; }

            const activeSet = Array.isArray(recData.active_voucher_nos)
                ? new Set(recData.active_voucher_nos.map(v => String(v).trim()))
                : null;

            if (activeSet) {
                const beforeLen = storedReceipts.length;
                storedReceipts = storedReceipts.filter(v => {
                    if (!v) return false;
                    const vid = String(v.id || v.voucherNo || '').trim();
                    if (v.source === 'whatsapp_inbound' || v.inboundReceiptId) {
                        return activeSet.has(vid);
                    }
                    return true;
                });
                if (storedReceipts.length !== beforeLen) {
                    changed = true;
                }
            }

            const sysRate = (typeof window.getExchangeRateForCurrency === 'function' ? window.getExchangeRateForCurrency('USD') : 6000) || 6000;
            // Process oldest first to preserve chronological order
            const chronologicalInb = recData.data.slice().reverse();
            chronologicalInb.forEach(r => {
                if (!r || !r.voucher_no) return;
                if (r.status !== 'verified' && r.status !== 'reconciled') return;
                const vNo = String(r.voucher_no).trim();
                const amt = parseFloat(r.amount || 0) || 0;
                if (amt <= 0) return;

                let rawCustId = String(r.customer_id || '').replace(/^cust-/, '').trim();
                const custName = String(r.customer_name || 'عميل بنكك').trim();
                if (!rawCustId && custName) {
                    const custsList = JSON.parse(localStorage.getItem(getTenantKey('erp_customers_v1')) || '[]');
                    const foundCust = Array.isArray(custsList) ? custsList.find(c => c && c.name && c.name.trim() === custName) : null;
                    if (foundCust && foundCust.id) rawCustId = String(foundCust.id).replace(/^cust-/, '');
                }
                const rawBankId = String(r.bank_code || 'B-1700000000001').replace(/^bank-/, '');
                const resolvedBankName = String(r.bank_name || 'بنك الخرطوم').trim();
                const voucherDesc = `سداد إشعار تحويل بنكي (${resolvedBankName}) رقم العملية: ${r.transfer_no || ''} - العميل: ${custName}`;

                const existingIdx = storedReceipts.findIndex(v => v && (String(v.voucherNo || '').trim() === vNo || String(v.id || '').trim() === vNo || (v.inboundReceiptId && Number(v.inboundReceiptId) === Number(r.id))));
                if (existingIdx > -1) return;

                const custAccId = rawCustId ? ('cust-' + rawCustId) : custName;
                const bankAccId = 'bank-' + (rawBankId || 'B-1700000000001');
                const voucherObj = {
                    id: vNo, voucherNo: vNo, type: 'receipt', source: 'whatsapp_inbound', isWhatsAppInbound: true,
                    toAccount: bankAccId, fromAccount: custAccId, fromAccountName: custName, customerName: custName,
                    date: (r.created_at ? String(r.created_at).substring(0, 10) : new Date().toISOString().substring(0, 10)),
                    time: (r.created_at && String(r.created_at).length >= 16 ? String(r.created_at).substring(11, 16) : '00:00'),
                    statement: voucherDesc, description: voucherDesc, notes: voucherDesc,
                    amount: amt, totalAmount: amt, amountLocal: amt, amountForeign: +(amt / sysRate).toFixed(2),
                    currency: r.currency || 'SDG', rate: sysRate, exchangeRate: sysRate, systemExchangeRate: sysRate,
                    paymentMethod: 'bank', transferNo: r.transfer_no || '', bankName: resolvedBankName,
                    inboundReceiptId: Number(r.id), receiptImage: r.receipt_image || '',
                    bankTransfers: [{ amount: amt, bankAccountId: bankAccId, bankId: rawBankId, bankName: resolvedBankName, transferNo: r.transfer_no || '', reference: r.transfer_no || '', statement: voucherDesc }],
                    isPosted: true, createdAt: r.created_at || new Date().toISOString()
                };

                // Remove any older voucher linked to the same inboundReceiptId
                for (let i = storedReceipts.length - 1; i >= 0; i--) {
                    const sv = storedReceipts[i];
                    if (sv && Number(sv.inboundReceiptId) === Number(r.id) && sv.id !== vNo && sv.voucherNo !== vNo) {
                        storedReceipts.splice(i, 1);
                    }
                }

                const vIdx = storedReceipts.findIndex(v => v && (String(v.voucherNo || '').trim() === vNo || String(v.id || '').trim() === vNo));
                if (vIdx > -1) {
                    storedReceipts[vIdx] = voucherObj;
                } else {
                    storedReceipts.push(voucherObj);
                }
                changed = true;
            });

            if (changed) {
                const recJson = JSON.stringify(storedReceipts);
                localStorage.setItem(rKey, recJson);
            }
        }

        if (changed || forceRefreshUI) {
            const currentSelectedId = (window.__glSelectedAccountId || document.getElementById('filter-account')?.value || 'ALL').trim() || 'ALL';
            buildAccountsList();
            if (currentSelectedId && currentSelectedId !== 'ALL') {
                const selEl = document.getElementById('filter-account');
                if (selEl) {
                    if (selEl.tagName === 'SELECT' && selEl.options && !Array.from(selEl.options).some(o => o.value === currentSelectedId)) {
                        const opt = document.createElement('option');
                        opt.value = currentSelectedId;
                        opt.textContent = currentSelectedId;
                        selEl.appendChild(opt);
                    }
                    selEl.value = currentSelectedId;
                }
            }
            ALL_TXNS = collectAllTransactions();
            if (typeof runReport === 'function') {
                runReport();
            }
            if (typeof window.refreshPreviewLedgerLive === 'function') {
                window.refreshPreviewLedgerLive();
            }
        }
    } catch (e) {
        console.warn('syncLiveMasterAndReceiptsForGL warning:', e);
    } finally {
        _isSyncingGLBackend = false;
    }
}
window.syncLiveMasterAndReceiptsForGL = syncLiveMasterAndReceiptsForGL;

/* ─── Initialization ─── */
let choicesInstances = [];
function initGeneralLedgerApp() {
    if (window.location.pathname.includes('preview-ledger.php') || !document.getElementById('recent-table')) return;
    buildAccountsList();
    extractFilters(); // Build filters dynamically
    const now = new Date();
    const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
    if (document.getElementById('filter-date-from')) document.getElementById('filter-date-from').value = firstDay.toISOString().slice(0, 10);
    if (document.getElementById('filter-date-to')) document.getElementById('filter-date-to').value = now.toISOString().slice(0, 10);
    
    // Set default date mode to all period
    setDateMode('all');

    // Render custom quick presets slots
    if (typeof renderQuickPresets === 'function') {
        renderQuickPresets();
    }

    if (typeof Choices !== 'undefined') {
        document.querySelectorAll('.choices-select').forEach(el => {
            choicesInstances.push(new Choices(el, {
                searchEnabled: true,
                itemSelectText: '',
                noResultsText: 'لا توجد نتائج',
                noChoicesText: 'لا توجد خيارات',
                searchPlaceholderValue: 'بحث...',
                shouldSort: false
            }));
        });
    }

    // Auto load account from URL parameter if present (supports accountId, partner_id, id, pin, or name)
    const applyUrlAccountSelection = () => {
        try {
            const urlParams = new URLSearchParams(window.location.search);
            const accountIdParam = urlParams.get('accountId') || urlParams.get('partner_id') || urlParams.get('id') || urlParams.get('pin');
            const nameParam = urlParams.get('name') || urlParams.get('partner_name');

            if (accountIdParam || nameParam) {
                let found = null;
                if (accountIdParam) {
                    const cleanParam = String(accountIdParam).replace(/^(cust|supp|bank|safe|exp|sub|sust)-/i, '').trim();
                    found = ALL_ACCOUNTS.find(a =>
                        String(a.id) === String(accountIdParam) ||
                        String(a.id).replace(/^(cust|supp|bank|safe|exp|sub|sust)-/i, '') === cleanParam ||
                        (a.statementPin && String(a.statementPin).trim() === cleanParam) ||
                        (a.receiptCodeNum && String(a.receiptCodeNum).trim() === cleanParam)
                    );
                }
                if (!found && nameParam) {
                    const normName = String(nameParam).trim().toLowerCase();
                    found = ALL_ACCOUNTS.find(a => String(a.name).trim().toLowerCase() === normName)
                         || ( !accountIdParam && normName.length >= 4 ? ALL_ACCOUNTS.find(a => String(a.name).trim().toLowerCase().includes(normName)) : null );
                }

                if (found) {
                    selectAccount(found.id, found.name, found.icon);
                } else if (accountIdParam || nameParam) {
                    const targetId = accountIdParam || nameParam;
                    const cleanFallbackName = (nameParam && !/^(cust|supp|bank|safe|exp)-/i.test(nameParam)) ? nameParam : (getAccountName(targetId) || targetId);
                    selectAccount(targetId, cleanFallbackName, '👤');
                }
            }
        } catch (e) {
            console.error("Error parsing URL accountId:", e);
        }
    };

    applyUrlAccountSelection();

    // Immediately sync fresh customers/PINs and WhatsApp receipts from MySQL
    syncLiveMasterAndReceiptsForGL(true).then(() => {
        applyUrlAccountSelection();
    });

    // Keep General Ledger live with 3-minute cooldown (no focus-jitter or 2G drain)
    let _lastGlLiveSyncTs = Date.now();
    const _canBgSyncGL = () => {
        if (document.hidden || navigator.onLine === false) return false;
        const conn = navigator.connection || {};
        if (conn.saveData || /2g/.test(conn.effectiveType || '')) return false;
        const m = document.getElementById('preset-preview-modal');
        return (!m || m.style.display === 'none');
    };
    window.addEventListener('focus', () => {
        if (_canBgSyncGL() && (Date.now() - _lastGlLiveSyncTs > 180000)) {
            _lastGlLiveSyncTs = Date.now();
            syncLiveMasterAndReceiptsForGL(false);
        }
    });
    setInterval(() => {
        if (_canBgSyncGL()) {
            _lastGlLiveSyncTs = Date.now();
            syncLiveMasterAndReceiptsForGL(false);
        }
    }, 180000);
    window.addEventListener('storage', (ev) => {
        if (!ev.key || ev.key.includes('erp_gl_v1')) return;
        if (ev.key.includes('erp_customers_v1') || ev.key.includes('erp_suppliers_v1') || ev.key.includes('erp_receipts_v1')) {
            buildAccountsList();
            ALL_TXNS = collectAllTransactions();
            if (typeof runReport === 'function') runReport();
        }
    });
}

if (window.APP_READY) {
    initGeneralLedgerApp();
} else {
    document.addEventListener('DBReady', initGeneralLedgerApp);
}
// Late IndexedDB hydration / cloud pull finished: rebuild with the COMPLETE transaction set (never stay on opening balance only)
let _glDataUpdTimer = null;
window.addEventListener('magaiesDataUpdated', () => {
    window._LAST_REBUILT_GL_AT = 0;
    if (_glDataUpdTimer) clearTimeout(_glDataUpdTimer);
    _glDataUpdTimer = setTimeout(() => {
        try {
            if (typeof buildAccountsList === 'function') buildAccountsList();
            ALL_TXNS = collectAllTransactions(true);
            if (typeof runReport === 'function') runReport();
            if (typeof window.refreshPreviewLedgerLive === 'function') window.refreshPreviewLedgerLive();
        } catch (_) {}
    }, 250);
});

// Explicitly expose functions to window for inline onclick handlers
window.openPreviewDesign = openPreviewDesign;
window.openPresetModal = openPresetModal;
window.prepareLedgerPreviewData = prepareLedgerPreviewData;
window.runReport = runReport;
window.applyLedgerFilters = runReport;

// Live Unified GL & Automatic Reconciliation Health Badge (keeps offline mode intact)
window.refreshUnifiedGLHealthBadge = async function(nocache = false) {
    const badge = document.getElementById('gl-reconcile-health-badge');
    if (!badge) return null;
    try {
        const tok = localStorage.getItem('authToken') || '';
        const hdrs = tok ? { 'Authorization': 'Bearer ' + tok } : {};
        const res = await fetch('api/unified_gl_api.php?action=reconcile' + (nocache ? '&nocache=1' : ''), { headers: hdrs, credentials: 'same-origin' });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        if (!data || !data.success) throw new Error('invalid');
        const ok = !!data.balanced;
        badge.style.background = ok ? 'linear-gradient(135deg,#065f46,#059669)' : 'linear-gradient(135deg,#991b1b,#dc2626)';
        badge.style.borderColor = ok ? '#34d399' : '#fca5a5';
        badge.style.color = '#ffffff';
        badge.textContent = ok ? '✅ متطابق 100%' : ('🚨 تباين (' + (data.variance_count || 1) + ')');
        badge.title = ok
            ? 'GL ⇄ AR/AP ⇄ الخزائن ⇄ المخزون متطابق 100% (فرق 0.00)'
            : (data.variances || []).map(v => `${v.label}: فرق ${v.variance}`).join('\n');
        window.__LAST_UNIFIED_RECONCILE = data;
        return data;
    } catch (_) {
        badge.textContent = '📡 محلي';
        badge.title = 'يعمل حالياً على البيانات المحلية (Offline)';
        return null;
    }
};
window.loadServerUnifiedGL = async function(accountId = '') {
    try {
        const tok = localStorage.getItem('authToken') || '';
        const hdrs = tok ? { 'Authorization': 'Bearer ' + tok } : {};
        const q = accountId && accountId !== 'ALL' ? ('&account=' + encodeURIComponent(accountId)) : '';
        const res = await fetch('api/unified_gl_api.php?action=ledger' + q, { headers: hdrs, credentials: 'same-origin' });
        if (!res.ok) return null;
        const data = await res.json();
        window.__LAST_SERVER_UNIFIED_GL = data;
        return data;
    } catch (_) { return null; }
};
setTimeout(() => { if (typeof window.refreshUnifiedGLHealthBadge === 'function') window.refreshUnifiedGLHealthBadge(false); }, 900);


/* ─── Drill Down & Attachments ─── */
function openDrillDown(type, ref) {
    let target = '';
    if (type === 'invoice') target = `sales-invoice.php?id=${ref}`;
    else if (type === 'purchase') target = `purchase.php?id=${ref}`;
    else if (type === 'jv') target = `journal-voucher.php?id=${ref}`;
    else if (type === 'receipt') target = `single-cash-receipt.php?id=${ref}`;
    else if (type === 'payment') target = `single-cash-payment.php?id=${ref}`;
    
    if(target) {
        window.location.href = target;
    }
}

/* ─── Sharing Logic ─── */
function getAccountNameForShare() {
    const chipName = document.getElementById('chip-name');
    if (chipName && chipName.innerText && chipName.innerText.trim()) {
        return chipName.innerText.trim();
    }
    const accSelect = document.getElementById('account-search-input');
    if (accSelect && accSelect.value) {
        return accSelect.value.trim();
    }
    return 'حساب عام';
}

function getReportSummaryText() {
    const accName = getAccountNameForShare();
    
    const debitEl = document.getElementById('launcher-total-debit');
    const debitFEl = document.getElementById('launcher-total-debit-foreign');
    const creditEl = document.getElementById('launcher-total-credit');
    const creditFEl = document.getElementById('launcher-total-credit-foreign');
    const balanceEl = document.getElementById('launcher-total-balance');
    const balanceFEl = document.getElementById('launcher-total-balance-foreign');
    
    const debit = debitEl ? debitEl.innerText : '0.00';
    const debitF = debitFEl ? debitFEl.innerText : '';
    const credit = creditEl ? creditEl.innerText : '0.00';
    const creditF = creditFEl ? creditFEl.innerText : '';
    const balance = balanceEl ? balanceEl.innerText : '0.00';
    const balanceF = balanceFEl ? balanceFEl.innerText : '';
    
    let text = `مرحباً،\nهذا ملخص كشف حساب: *${accName}*\n\n`;
    text += `إجمالي المدين: ${debit} ${debitF ? ` ${debitF}` : ''}\n`;
    text += `إجمالي الدائن: ${credit} ${creditF ? ` ${creditF}` : ''}\n`;
    text += `الرصيد النهائي: ${balance} ${balanceF ? ` ${balanceF}` : ''}\n\n`;
    text += `يرجى مراجعة التفاصيل والمرفقات إذا وجدت.`;
    
    return text;
}

function getSelectedAccountDetails() {
    const acctId = document.getElementById('filter-account').value;
    if (!acctId || acctId === 'ALL') return null;

    const getTK = window.getTenantKey || ((k) => k);
    if (acctId.startsWith('cust-')) {
        const realId = acctId.replace('cust-', '');
        const custs = (JSON.parse(localStorage.getItem(getTK('erp_customers_v1')) || '[]')).filter(x => !x.deleted);
        const customer = custs.find(c => String(c.id) === String(realId));
        if (customer) {
            return {
                type: 'customer',
                phone: customer.phone ? customer.phone.trim() : '',
                whatsapp: customer.whatsapp ? customer.whatsapp.trim() : '',
                email: customer.email ? customer.email.trim() : '',
                name: customer.name
            };
        }
    } else if (acctId.startsWith('supp-')) {
        const realId = acctId.replace('supp-', '');
        const sups = (JSON.parse(localStorage.getItem(getTK('erp_suppliers_v1')) || '[]')).filter(x => !x.deleted);
        const supplier = sups.find(s => String(s.id) === String(realId));
        if (supplier) {
            return {
                type: 'supplier',
                phone: supplier.phone ? supplier.phone.trim() : '',
                whatsapp: supplier.whatsapp ? supplier.whatsapp.trim() : '',
                email: supplier.email ? supplier.email.trim() : '',
                name: supplier.name
            };
        }
    }
    return null;
}

function cleanPhoneForWhatsApp(phone) {
    if (!phone) return '';
    let cleaned = phone.trim().replace(/\+/g, '');
    cleaned = cleaned.replace(/\D/g, '');
    if (cleaned.startsWith('00')) {
        cleaned = cleaned.slice(2);
    }
    let companyCountryCode = '249'; // default fallback (Sudan)
    try {
        const cfg = JSON.parse(localStorage.getItem('erp_settings_v1') || '{}');
        const companyPhone = cfg.phone || '';
        if (companyPhone) {
            let compClean = companyPhone.trim().replace(/\+/g, '').replace(/\D/g, '');
            if (compClean.startsWith('00')) compClean = compClean.slice(2);
            if (compClean.startsWith('966')) companyCountryCode = '966';
            else if (compClean.startsWith('249')) companyCountryCode = '249';
            else if (compClean.startsWith('20')) companyCountryCode = '20';
            else if (compClean.length > 3) {
                companyCountryCode = compClean.slice(0, 3);
            }
        }
    } catch(e) {}

    if (cleaned.startsWith('0') && !cleaned.startsWith('00')) {
        cleaned = companyCountryCode + cleaned.slice(1);
    }
    return cleaned;
}

window.shareViaWhatsApp = async function() {
    const tbody = document.getElementById('recent-tbody');
    if (!tbody || tbody.querySelector('.empty-state')) {
        return showToast('لا توجد بيانات للإرسال، شغّل التقرير أولاً', 'warning');
    }

    let defaultPhone = '';
    let accountName = getAccountNameForShare();
    let accountTypeLabel = 'الحساب';

    const details = getSelectedAccountDetails();
    if (details) {
        defaultPhone = details.whatsapp || details.phone || '';
        accountName = details.name || accountName;
        accountTypeLabel = details.type === 'customer' ? 'العميل' : 'المورد';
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
                
                <h3 style="color:#f8fafc; font-size:1.6rem; font-family:'Tajawal',sans-serif; margin-bottom:10px; margin-top:0; font-weight:800;">إرسال كشف الحساب عبر واتساب</h3>
                <p style="color:#94a3b8; font-size:0.95rem; margin-bottom:20px; line-height:1.6; font-family:'Tajawal',sans-serif;">يرجى تأكيد إرسال التقرير إلى المورد/العميل:</p>
                
                <!-- Display card -->
                <div id="wa-phone-display-wrap" style="display: flex; align-items: center; justify-content: space-between; background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 16px; padding: 15px 20px; margin-bottom: 25px; text-align: right;">
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <span style="font-size: 0.85rem; color: #94a3b8; font-weight: 500;">👤 ${accountTypeLabel}:</span>
                        <span style="font-size: 1.15rem; color: #25d366; font-weight: 800;">${accountName}</span>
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

        requestAnimationFrame(() => {
            overlay.style.opacity = '1';
            modal.style.transform = 'translateY(0) scale(1)';
            setTimeout(() => input.focus(), 400);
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

    let cfg = {};
    try { cfg = JSON.parse(localStorage.getItem('erp_settings_v1') || '{}'); } catch(e) {}
    
    const companyName = cfg.companyName || 'اسم الشركة غير مسجل';
    const companyPhone = cfg.phone || '';
    const companyAddress = cfg.address || '';
    
    let logoSrc = cfg.logoBase64 || '';
    if (!logoSrc) {
        const headerLogo = document.querySelector('.company-logo, #hdr-c-logo');
        if (headerLogo && headerLogo.src && !headerLogo.src.includes('placeholder')) {
            logoSrc = headerLogo.src;
        }
    }
    const logoImg = logoSrc ? `<img src="${logoSrc}" style="max-height:80px; max-width:200px; object-fit:contain;">` : '';

    const companyHeaderHtml = `
        <div style="display:flex; justify-content:space-between; align-items:center; border-bottom: 2px solid #333; padding-bottom: 15px; margin-bottom: 20px;">
            <div style="text-align: right;">
                <h1 style="margin: 0; font-size: 1.5rem;">${companyName}</h1>
                <div style="font-size: 0.9rem; color: #555; margin-top: 5px;">
                    ${companyAddress ? `<div>العنوان: ${companyAddress}</div>` : ''}
                    ${companyPhone ? `<div>الهاتف: ${companyPhone}</div>` : ''}
                </div>
            </div>
            <div>
                ${logoImg}
            </div>
        </div>
    `;

    const overlayWrapper = document.createElement('div');
    overlayWrapper.style.position = 'fixed';
    overlayWrapper.style.top = '0';
    overlayWrapper.style.left = '0';
    overlayWrapper.style.width = '100vw';
    overlayWrapper.style.height = '100vh';
    overlayWrapper.style.zIndex = '999999999';
    overlayWrapper.style.background = 'rgba(15, 23, 42, 0.85)';
    overlayWrapper.style.backdropFilter = 'blur(10px)';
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
    overlayWrapper.appendChild(statusHeader);

    const printContainer = document.createElement('div');
    printContainer.style.width = '1000px';
    printContainer.style.maxWidth = '100%';
    printContainer.style.background = '#fff';
    printContainer.style.color = '#000';
    printContainer.style.padding = '30px';
    printContainer.style.borderRadius = '16px';
    printContainer.style.boxShadow = '0 25px 50px -12px rgba(0, 0, 0, 0.5)';
    printContainer.style.transform = 'scale(0.85)';
    
    const originalTable = document.querySelector('#recent-table');
    const tableClone = originalTable.cloneNode(true);
    
    const htmlContent = `
        <html dir="rtl" lang="ar">
        <head>
            <style>
                body { font-family: 'Tajawal', sans-serif; background: #fff; color: #000; direction: rtl; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 0.9rem; }
                th, td { border: 1px solid #ddd; padding: 10px; text-align: right; }
                th { background: #f3f4f6; color: #333; font-weight: bold; }
                .td-debit { color: #059669; font-weight: bold; }
                .td-credit { color: #dc2626; font-weight: bold; }
                .td-balance-dr { color: #059669; font-weight: bold; }
                .td-balance-cr { color: #dc2626; font-weight: bold; }
                h2 { text-align: center; margin: 10px 0 5px; }
                #print-meta { display: flex; justify-content: space-between; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 15px; font-weight: bold; }
            </style>
        </head>
        <body>
            ${companyHeaderHtml}
            <h2>دفتر الأستاذ العام</h2>
            <div id="print-meta">
                <span>الحساب: <strong>${getAccountNameForShare()}</strong></span>
                <span>الفترة: <strong>${currentDateMode === 'all' ? 'كل الفترة' : `من ${document.getElementById('filter-date-from').value || '-'} إلى ${document.getElementById('filter-date-to').value || '-'}`}</strong></span>
                <span>تاريخ الطباعة: <strong>${new Date().toLocaleDateString('ar-SD')}</strong></span>
            </div>
            ${tableClone.outerHTML}
        </body>
        </html>
    `;
    printContainer.innerHTML = htmlContent;
    
    overlayWrapper.appendChild(printContainer);
    document.body.appendChild(overlayWrapper);

    const periodText = currentDateMode === 'all' ? 'لكل الفترة' : 'لفتـرة من ' + document.getElementById('filter-date-from').value + ' إلى ' + document.getElementById('filter-date-to').value;
    const message = 'مرحباً، مرفق كشف حسابكم الخاص بـ ' + getAccountNameForShare() + ' ' + periodText;

    if (typeof sendPDFViaWhatsApp === 'function') {
        await sendPDFViaWhatsApp(printContainer, phone, message);
    } else {
        showToast('برنامج ربط الواتساب غير متوفر في هذه الصفحة', 'error');
    }
    
    document.body.removeChild(overlayWrapper);
}

function shareViaEmail() {
    const accName = getAccountNameForShare();
    const details = getSelectedAccountDetails();
    const recipient = (details && details.email) ? details.email.trim() : '';
    
    const subject = encodeURIComponent(`كشف حساب - ${accName}`);
    const body = encodeURIComponent(getReportSummaryText());
    
    window.location.href = `mailto:${recipient}?subject=${subject}&body=${body}`;
}

function showAttachment(e, ref) {
    e.stopPropagation(); // prevent row click drill-down
    const m = document.getElementById('attach-modal');
    if(m) m.style.display = 'flex';
}

/* ─── Run Report ─── */

// ==========================================
// LAUNCHER SPECIFIC LOGIC (Rebuilt)
// ==========================================

let currentTxns = [];
const LEDGER_PAGE_SIZE = 50;
let ledgerCurrentPage = 1;

window.nextLedgerPage = function() {
    if (ledgerCurrentPage * LEDGER_PAGE_SIZE < currentTxns.length) {
        ledgerCurrentPage++;
        renderLedgerPage();
    }
};

window.prevLedgerPage = function() {
    if (ledgerCurrentPage > 1) {
        ledgerCurrentPage--;
        renderLedgerPage();
    }
};

function renderLedgerPage() {
    const start = (ledgerCurrentPage - 1) * LEDGER_PAGE_SIZE;
    const end = start + LEDGER_PAGE_SIZE;
    renderRecentTable(currentTxns.slice(start, end), start);
}

function runReport() {
    if (window.location.pathname.includes('preview-ledger')) return;
    try {
        ALL_TXNS = collectAllTransactions();
        
        const accEl = document.getElementById('filter-account');
        const fromEl = document.getElementById('filter-date-from');
        const toEl = document.getElementById('filter-date-to');
        const curEl = document.getElementById('filter-currency');
        const typeEl = document.getElementById('filter-type');
        const ccEl = document.getElementById('filter-costcenter');
        const postedEl = document.getElementById('filter-posted');
        const smartEl = document.getElementById('filter-smart');

        const accVal = ((window.__glSelectedAccountId && window.__glSelectedAccountId !== 'ALL') ? window.__glSelectedAccountId : (accEl && accEl.value ? accEl.value : 'ALL')).trim() || 'ALL';
        const fromDate = fromEl ? fromEl.value : '';
        const toDate = toEl ? toEl.value : '';
        const currencyFilter = curEl ? curEl.value : 'ALL';
        const typeFilter = typeEl ? typeEl.value : 'ALL';
        const ccFilter = ccEl ? ccEl.value : 'ALL';
        const postedFilter = postedEl ? postedEl.value : 'ALL';
        const smartSearch = (smartEl ? smartEl.value : '').trim().toLowerCase();

        if (accVal === 'ALL' && !window.__glExplicitAllAccounts && !smartSearch) {
            currentTxns = [];
            const tbody = document.getElementById('recent-tbody');
            if (tbody) {
                tbody.innerHTML = `<tr class="empty-state"><td colspan="14"><div style="text-align:center;padding:34px;color:#94a3b8;"><div style="font-size:2.4rem;margin-bottom:8px;">📒</div><h3 style="color:#e2e8f0;font-weight:900;">اختر اسم العميل أو المورد أو الحساب</h3><p style="font-size:0.88rem;margin-top:4px;">اكتب اسم الحساب بالأعلى لعرض كشفه الخاص بدءاً من الرصيد الافتتاحي ثم حركاته المتتالية فقط (أو اختر "جميع الحسابات" من القائمة لعرض اليومية العامة).</p></div></td></tr>`;
            }
            const pg = document.getElementById('ledger-pagination');
            if (pg) pg.innerHTML = '';
            return;
        }
        
        let filtered = ALL_TXNS || [];

        // Account Filter (Strict Entity-Type Isolation: never mix cust-X with bank-X / safe-X / supp-X)
        if (accVal !== 'ALL') {
            const filterPrefix = (String(accVal).match(/^(cust|supp|bank|safe|exp)-/i) || [''])[0].toLowerCase();
            const cleanFilter = String(accVal).replace(/^(cust-|supp-|bank-|safe-|exp-|sub-|sust-)+/i, '').trim();
            const selectedAccName = ((typeof getAccountName === 'function') ? getAccountName(accVal) : '').trim();
            filtered = filtered.filter(t => {
                if (!t || !cleanFilter) return false;
                if (t.type === 'opening' || t.ref === 'OPENING' || t.ref === 'OPEN-BAL') return false;
                const tAcc = String(t.account || '').trim();
                if (!tAcc) return false;
                if (tAcc.toLowerCase() === String(accVal).toLowerCase()) return true;

                const tPrefix = (tAcc.match(/^(cust|supp|bank|safe|exp)-/i) || [''])[0].toLowerCase();
                if (filterPrefix && tPrefix && filterPrefix !== tPrefix) return false;

                const cleanTAcc = tAcc.replace(/^(cust-|supp-|bank-|safe-|exp-|sub-|sust-)+/i, '').trim();
                if (/^(walk-in|walk-in-supplier|unknown|-|all|حسابات فرعية متعددة)$/i.test(tAcc) || /^(walk-in|walk-in-supplier|unknown|-|all)$/i.test(cleanTAcc)) return false;
                if (cleanTAcc && cleanTAcc.toLowerCase() === cleanFilter.toLowerCase()) {
                    if (!filterPrefix || tPrefix === filterPrefix || (!tPrefix && cleanFilter.length >= 6)) return true;
                }

                if (selectedAccName && selectedAccName !== accVal && !tPrefix) {
                    if (tAcc === selectedAccName) return true;
                    if (cleanTAcc.length < 6) {
                        const tAccName = String(t.accountName || '').trim();
                        if (tAccName && tAccName === selectedAccName) return true;
                    }
                }
                return false;
            });
        }

        // Date Filter — preserve brought-forward prior balance before fromDate
        let glPriorPeriodDelta = 0, glPriorPeriodDeltaFc = 0;
        if (currentDateMode === 'range') {
            if (fromDate) {
                filtered.forEach(t => {
                    if (t && t.date && t.date < fromDate) {
                        glPriorPeriodDelta += ((parseFloat(t.debit) || 0) - (parseFloat(t.credit) || 0));
                        glPriorPeriodDeltaFc += ((parseFloat(t.debitForeign) || 0) - (parseFloat(t.creditForeign) || 0));
                    }
                });
                filtered = filtered.filter(t => t && t.date >= fromDate);
            }
            if (toDate) filtered = filtered.filter(t => t && t.date <= toDate);
            if (fromDate && accVal !== 'ALL' && Math.abs(glPriorPeriodDelta) > 0.005) {
                filtered.unshift({
                    date: fromDate, time: '00:00', ref: 'BF-BAL', type: 'opening', typeLabel: 'رصيد سابق مرحّل',
                    account: accVal, counterAccount: '-', statement: 'رصيد مرحّل ما قبل ' + fromDate,
                    additionalNote: 'مجموع الحركات السابقة للفترة المختارة',
                    debit: glPriorPeriodDelta > 0 ? glPriorPeriodDelta : 0,
                    credit: glPriorPeriodDelta < 0 ? Math.abs(glPriorPeriodDelta) : 0,
                    debitForeign: glPriorPeriodDeltaFc > 0 ? glPriorPeriodDeltaFc : 0,
                    creditForeign: glPriorPeriodDeltaFc < 0 ? Math.abs(glPriorPeriodDeltaFc) : 0,
                    costCenter: 'بدون مركز', currency: 'SDG', exchangeRate: 1, isPosted: true
                });
            }
        }

        // Currency Filter
        if (currencyFilter === 'LOCAL') {
            filtered = filtered.filter(t => t && t.currency === 'SDG');
        } else if (currencyFilter === 'FOREIGN') {
            filtered = filtered.filter(t => t && t.currency !== 'SDG');
        }

        // Global Overview Deduplication: When viewing ALL accounts, show each voucher once (primary side)
        if (accVal === 'ALL') {
            const seenVouchers = new Set();
            filtered = filtered.filter(t => {
                if (!t) return false;
                const refKey = (t.type || '') + '_' + (t.ref || '') + '_' + (t.currency || '') + '_' + (t.transferNo || t.checkNo || '');
                if (t.ref && t.ref !== '-' && t.type !== 'jv') {
                    if (seenVouchers.has(refKey)) return false;
                    seenVouchers.add(refKey);
                }
                return true;
            });
        }

        // Type Filter
        if (typeFilter !== 'ALL') {
            filtered = filtered.filter(t => {
                if (!t) return false;
                if (typeFilter === 'sales' && t.type === 'invoice' && t.account !== 'revenue-sales') return true;
                if (typeFilter === 'purchases' && t.type === 'purchase' && t.account !== 'cost-purchases') return true;
                if (typeFilter === 'receipt' && (t.type === 'receipt' || t.type === 'multi-receipt')) return true;
                if (typeFilter === 'payment' && (t.type === 'payment' || t.type === 'multi-payment')) return true;
                if (typeFilter === 'journal' && t.type === 'jv') return true;
                return false;
            });
        }

        // Cost Center
        if (ccFilter !== 'ALL') {
            filtered = filtered.filter(t => t && t.costCenter === ccFilter);
        }

        // Posted Status (identical semantics to mainbalances-report.js)
        if (postedFilter === 'POSTED') {
            filtered = filtered.filter(t => t && t.isPosted !== false);
        } else if (postedFilter === 'UNPOSTED') {
            filtered = filtered.filter(t => t && t.isPosted === false);
        }

        // Smart Search (Tolerant Arabic Normalization — Constitution 2 of 14)
        if (smartSearch) {
            const normAr = (s) => String(s || '').toLowerCase()
                .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
                .replace(/[أإآٱ]/g, 'ا')
                .replace(/ة/g, 'ه')
                .replace(/ى/g, 'ي')
                .replace(/[ؤئ]/g, 'ء')
                .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d))
                .trim();
            const qNorm = normAr(smartSearch);
            const qTokens = qNorm.split(/\s+/).filter(Boolean);
            filtered = filtered.filter(t => {
                if (!t) return false;
                const hay = normAr([
                    t.statement, t.additionalNote, t.ref, t.checkNo,
                    t.transferNo, t.bankName, t.accountName, t.account, t.counterAccount
                ].join(' '));
                return qTokens.every(tok => hay.includes(tok));
            });
        }

        const parseTimeTo24h = (timeStr) => {
            if (!timeStr) return '00:00:00';
            timeStr = String(timeStr).trim();
            let isPM = /pm|مساء/i.test(timeStr);
            let isAM = /am|صباحا|صباحاً/i.test(timeStr);
            let clean = timeStr.replace(/[^0-9:]/g, '');
            let parts = clean.split(':').map(p => parseInt(p, 10) || 0);
            let h = parts[0] || 0, m = parts[1] || 0, s = parts[2] || 0;
            if (isPM && h < 12) h += 12;
            if (isAM && h === 12) h = 0;
            return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        };
        // ── Load Opening Balance (Intrinsic Balance) & Foreign Dollar Rates from Master Data ──
        let intrinsicBal = 0;
        let intrinsicBalFc = 0;
        let entityCurrency = 'SDG';
        let entityExRate = 0;
        let entityDate = '';

        // Read system exchange rate from ALL possible sources
        let systemUsdRate = 1;
        
        // Source 1: getExchangeRateForCurrency (centralized)
        if (typeof window.getExchangeRateForCurrency === 'function') {
            const r = window.getExchangeRateForCurrency('USD');
            if (r && r > 1) systemUsdRate = parseFloat(r);
        }
        
        // Source 2: ledgerExchangeRate (set by initLedgerCurrencySettings)
        if (systemUsdRate <= 1 && typeof ledgerExchangeRate !== 'undefined' && ledgerExchangeRate > 1) {
            systemUsdRate = ledgerExchangeRate;
        }
        
        // Source 3: window._gemInitialRate (set by app.js on load)
        if (systemUsdRate <= 1 && window._gemInitialRate && parseFloat(window._gemInitialRate) > 1) {
            systemUsdRate = parseFloat(window._gemInitialRate);
        }
        
        // Source 4: erp_settings_v1.rateUSD
        if (systemUsdRate <= 1) {
            try {
                const settings = JSON.parse(localStorage.getItem('erp_settings_v1') || '{}');
                if (settings.rateUSD && parseFloat(settings.rateUSD) > 1) {
                    systemUsdRate = parseFloat(settings.rateUSD);
                }
            } catch(e){}
        }
        
        // Source 5: erp_rate_usd
        if (systemUsdRate <= 1) {
            try {
                const dedicated = localStorage.getItem('erp_rate_usd');
                if (dedicated && parseFloat(dedicated) > 1) systemUsdRate = parseFloat(dedicated);
            } catch(e){}
        }
        
        // Source 6: erp_cached_global_rate
        if (systemUsdRate <= 1) {
            try {
                const cached = localStorage.getItem('erp_cached_global_rate');
                if (cached && parseFloat(cached) > 1) systemUsdRate = parseFloat(cached);
            } catch(e){}
        }
        
        // Source 7: erp_currency_rates_v1
        if (systemUsdRate <= 1) {
            try {
                const rates = JSON.parse(localStorage.getItem('erp_currency_rates_v1') || '{}');
                if (rates['USD'] && parseFloat(rates['USD']) > 1) systemUsdRate = parseFloat(rates['USD']);
            } catch(e){}
        }

        if (accVal !== 'ALL') {
            const cleanId = String(accVal).replace(/^(cust-|supp-|bank-|safe-|exp-)+/i, '');
            const readM = window.__glReadMergedMaster || ((k) => (JSON.parse(localStorage.getItem(k)) || []).filter(x => x && !x.deleted));
            const custs = readM('erp_customers_v1');
            const sups = readM('erp_suppliers_v1');
            const banks = readM('erp_banks_v1');
            const safes = readM('erp_safes_v1');
            const accounts = readM('erp_accounts_v1');
            
            const pickBestMaster = (arr) => {
                const active = (arr || []).filter(x => x && !x.deleted);
                const cfLow = String(cleanId || '').toLowerCase();
                return active.find(x => String(x.id).toLowerCase() === String(accVal).toLowerCase() || String(x.id).toLowerCase() === cfLow || String(x.id).replace(/^(cust-|supp-|bank-|safe-|exp-|sub-|sust-)+/i, '').toLowerCase() === cfLow)
                    || active.filter(x => x.name === accVal).sort((a, b) => (Math.abs(parseNum(b.openingBalance || b.openingDebit || b.balance || 0)) - Math.abs(parseNum(a.openingBalance || a.openingDebit || a.balance || 0))) || ((b._crdtTs || 0) - (a._crdtTs || 0)))[0]
                    || active.find(x => x.code && String(x.code) === String(cleanId));
            };
            const accPfx = (String(accVal).match(/^(cust|supp|bank|safe|exp)-/i) || [''])[0].toLowerCase();
            const matchedSupp = (!accPfx || accPfx === 'supp-') ? pickBestMaster(sups) : null;
            let masterRec = (accPfx === 'cust-') ? pickBestMaster(custs)
                         : (accPfx === 'supp-') ? matchedSupp
                         : (accPfx === 'bank-') ? pickBestMaster(banks)
                         : (accPfx === 'safe-') ? pickBestMaster(safes)
                         : (accPfx === 'exp-')  ? pickBestMaster(accounts)
                         : (pickBestMaster(custs) || matchedSupp || pickBestMaster(banks) || pickBestMaster(safes) || pickBestMaster(accounts));
            
            let exactOpFcSigned = null;
            if (masterRec) {
                let rawDate = String(masterRec.date || masterRec.createdAt || masterRec.created_at || masterRec.timestamp || masterRec.addedDate || '').trim();
                if (rawDate.includes('T')) rawDate = rawDate.split('T')[0];
                if (rawDate.includes(' ')) rawDate = rawDate.split(' ')[0];
                entityDate = rawDate;

                entityCurrency = String(masterRec.currency || 'SDG').trim().toUpperCase() || 'SDG';
                const isForeignAcc = (entityCurrency !== 'SDG' && entityCurrency !== 'ج.س');
                const savedAccountRate = parseNum(masterRec.exchangeRate || masterRec.exRate || masterRec.rate || 0);
                if (savedAccountRate > 1) {
                    entityExRate = savedAccountRate;
                }
                const preEffRate = isForeignAcc ? (savedAccountRate > 1 ? savedAccountRate : (systemUsdRate > 1 ? systemUsdRate : 1)) : (systemUsdRate > 1 ? systemUsdRate : 1);

                const isV2 = (parseInt(masterRec._openingBaseVersion, 10) >= 2) || (masterRec.openingDebitFc !== undefined) || (masterRec.openingCreditFc !== undefined);
                const opDebit = parseNum(masterRec.openingDebit ?? 0);
                const opCredit = parseNum(masterRec.openingCredit ?? 0);
                const hasRawBal = (masterRec.openingBalance !== undefined && masterRec.openingBalance !== null && masterRec.openingBalance !== '') ||
                                  (masterRec.opening_balance !== undefined && masterRec.opening_balance !== null && masterRec.opening_balance !== '');
                const rawBal = (masterRec.openingBalance !== undefined && masterRec.openingBalance !== null && masterRec.openingBalance !== '')
                    ? parseNum(masterRec.openingBalance)
                    : ((masterRec.opening_balance !== undefined && masterRec.opening_balance !== null && masterRec.opening_balance !== '')
                        ? parseNum(masterRec.opening_balance)
                        : 0);
                const isCreditNature = (masterRec === matchedSupp) || masterRec.balance_type === 'credit' || masterRec.balanceType === 'credit';
                const hasExplicitZeroOp = (masterRec.openingDebit !== undefined || masterRec.openingCredit !== undefined) && opDebit === 0 && opCredit === 0 && masterRec.openingBalanceFc === undefined;

                if (isV2) {
                    if (opDebit > 0 || opCredit > 0) {
                        intrinsicBal = opDebit - opCredit;
                    } else if (hasRawBal && rawBal !== 0 && !hasExplicitZeroOp) {
                        intrinsicBal = isCreditNature ? -rawBal : rawBal;
                    }
                    if (isForeignAcc && preEffRate > 1) {
                        if (masterRec.openingDebitFc !== undefined || masterRec.openingCreditFc !== undefined) {
                            exactOpFcSigned = parseNum(masterRec.openingDebitFc ?? 0) - parseNum(masterRec.openingCreditFc ?? 0);
                        } else if (masterRec.openingBalanceFc !== undefined && masterRec.openingBalanceFc !== null && masterRec.openingBalanceFc !== '') {
                            const fcR = parseNum(masterRec.openingBalanceFc);
                            exactOpFcSigned = isCreditNature ? -fcR : fcR;
                        } else {
                            exactOpFcSigned = intrinsicBal / preEffRate;
                        }
                    }
                } else if (isForeignAcc && preEffRate > 1) {
                    // Legacy v1 desktop record: openingDebit/openingCredit were stored in FC while openingBalance was SDG (= FC * exRate)
                    const hasFc = (masterRec.openingBalanceFc !== undefined && masterRec.openingBalanceFc !== null && masterRec.openingBalanceFc !== '');
                    const fcRaw = hasFc ? parseNum(masterRec.openingBalanceFc) : 0;
                    const hasExplicitDC = (opDebit > 0 || opCredit > 0);
                    const rawMatchesFc = hasFc && Math.abs(rawBal - (fcRaw * preEffRate)) <= Math.max(1, Math.abs(rawBal) * 0.01);
                    const rawMatchesDc = hasExplicitDC && hasRawBal && Math.abs(Math.abs(rawBal) - Math.abs(opDebit - opCredit) * preEffRate) <= Math.max(1, Math.abs(rawBal) * 0.02);
                    if (hasExplicitDC && (rawMatchesFc || rawMatchesDc)) {
                        exactOpFcSigned = opDebit - opCredit;
                        intrinsicBal = Math.round(exactOpFcSigned * preEffRate * 100) / 100;
                    } else if (hasFc && rawMatchesFc) {
                        intrinsicBal = isCreditNature ? -rawBal : rawBal;
                        exactOpFcSigned = isCreditNature ? -fcRaw : fcRaw;
                    } else if (hasExplicitDC) {
                        intrinsicBal = opDebit - opCredit;
                        exactOpFcSigned = intrinsicBal / preEffRate;
                    } else if (hasRawBal && rawBal !== 0 && !hasExplicitZeroOp) {
                        intrinsicBal = isCreditNature ? -rawBal : rawBal;
                        exactOpFcSigned = intrinsicBal / preEffRate;
                    }
                } else {
                    if (opDebit > 0 || opCredit > 0) {
                        intrinsicBal = opDebit - opCredit;
                    } else if (hasRawBal && rawBal !== 0 && !hasExplicitZeroOp) {
                        intrinsicBal = isCreditNature ? -rawBal : rawBal;
                    }
                }
            }
        }

        // Resolve final exchange rate based on currency type
        if (entityCurrency === 'SDG') {
            // SDG account: always use system USD rate for the foreign currency column
            entityExRate = systemUsdRate > 1 ? systemUsdRate : 1;
        } else if (!entityExRate || entityExRate <= 1) {
            // Foreign currency account without a valid rate: resolve from system
            if (typeof window.getExchangeRateForCurrency === 'function') {
                const specificRate = window.getExchangeRateForCurrency(entityCurrency);
                entityExRate = (specificRate && specificRate > 1) ? parseFloat(specificRate) : (systemUsdRate > 1 ? systemUsdRate : 1);
            } else {
                entityExRate = systemUsdRate > 1 ? systemUsdRate : 1;
            }
        }

        let opDebitLoc = intrinsicBal > 0 ? intrinsicBal : 0;
        let opCreditLoc = intrinsicBal < 0 ? Math.abs(intrinsicBal) : 0;

        const hasExactForeignOp = (entityCurrency !== 'SDG' && typeof exactOpFcSigned === 'number' && !isNaN(exactOpFcSigned));
        let opDebitFc = hasExactForeignOp ? (exactOpFcSigned > 0 ? exactOpFcSigned : 0) : (entityExRate > 1 ? (opDebitLoc / entityExRate) : 0);
        let opCreditFc = hasExactForeignOp ? (exactOpFcSigned < 0 ? Math.abs(exactOpFcSigned) : 0) : (entityExRate > 1 ? (opCreditLoc / entityExRate) : 0);
        intrinsicBalFc = hasExactForeignOp ? exactOpFcSigned : (entityExRate > 1 ? (intrinsicBal / entityExRate) : 0);

        // Compute running balance in chronological order (oldest first); exclude opening balance when viewing UNPOSTED only
        let runningBal = (postedFilter === 'UNPOSTED') ? 0 : intrinsicBal;
        let runningBalFc = (postedFilter === 'UNPOSTED') ? 0 : intrinsicBalFc;
        let chronological = filtered.slice().sort((a, b) => {
            const da = ((a && a.date) || '') + ' ' + parseTimeTo24h(a && a.time);
            const db = ((b && b.date) || '') + ' ' + parseTimeTo24h(b && b.time);
            let cmp = da.localeCompare(db);
            if (cmp === 0) {
                cmp = String((a && a.ref) || '').localeCompare(String((b && b.ref) || ''), undefined, { numeric: true });
            }
            return cmp;
        });

        // Insert opening balance row ONLY when account has an explicit non-zero intrinsic opening balance
        if (accVal !== 'ALL' && postedFilter !== 'UNPOSTED' && intrinsicBal !== 0) {
            let opDate = entityDate || (chronological.length > 0 ? chronological[0].date : new Date().toISOString().split('T')[0]);
            chronological.unshift({
                date: opDate, time: '', ref: 'OPENING', type: 'opening',
                typeLabel: 'رصيد افتتاحي', account: accVal, counterAccount: '-',
                statement: entityCurrency !== 'SDG' ? ('الرصيد الافتتاحي (' + entityCurrency + ')') : 'الرصيد الافتتاحي',
                transferNo: 'رصيد افتتاحي',
                debit: opDebitLoc, credit: opCreditLoc,
                debitForeign: opDebitFc, creditForeign: opCreditFc,
                exchangeRate: entityExRate,
                balance: intrinsicBal, balanceForeign: intrinsicBalFc,
                costCenter: '', currency: entityCurrency, isOpening: true, isPosted: true
            });
        }

        const safeSysRate = (typeof systemUsdRate !== 'undefined' && systemUsdRate > 1) ? systemUsdRate : (entityExRate > 1 ? entityExRate : 12000);
        const opRate = (entityCurrency !== 'SDG' && entityExRate > 1) ? entityExRate : safeSysRate;
        if (!hasExactForeignOp) {
            opDebitFc = opRate > 1 ? (opDebitLoc / opRate) : 0;
            opCreditFc = opRate > 1 ? (opCreditLoc / opRate) : 0;
            intrinsicBalFc = opRate > 1 ? (intrinsicBal / opRate) : 0;
        }
        runningBalFc = (postedFilter === 'UNPOSTED') ? 0 : intrinsicBalFc;
        chronological.forEach(t => {
            if (!t) return;
            let debLoc = parseNum(t.debit || t.dr || 0);
            let credLoc = parseNum(t.credit || t.cr || 0);
            let rate = parseNum(t.exchangeRate || t.exRate || t.rate || 0);
            if (t.isOpening) {
                rate = opRate;
            } else if (!rate || rate < 500) {
                rate = safeSysRate;
            }
            t.exchangeRate = rate;

            let df = parseNum(t.debitForeign || t.dr_foreign || 0);
            let cf = parseNum(t.creditForeign || t.cr_foreign || 0);

            if (t.isOpening && hasExactForeignOp) {
                df = opDebitFc;
                cf = opCreditFc;
            } else {
                if (debLoc > 0 && (df <= 0 || Math.abs(df - debLoc) < 0.01 || (rate >= 500 && (debLoc / df) < 500))) {
                    df = rate > 1 ? (debLoc / rate) : 0;
                }
                if (credLoc > 0 && (cf <= 0 || Math.abs(cf - credLoc) < 0.01 || (rate >= 500 && (credLoc / cf) < 500))) {
                    cf = rate > 1 ? (credLoc / rate) : 0;
                }
            }

            t.debitForeign = df;
            t.creditForeign = cf;

            if (accVal !== 'ALL') {
                if (t.isOpening) {
                    t.balance = t.balance !== undefined ? t.balance : runningBal;
                    runningBalFc = hasExactForeignOp ? intrinsicBalFc : (opRate > 1 ? (t.balance / opRate) : (df - cf));
                    t.balanceForeign = runningBalFc;
                } else {
                    runningBal += (debLoc - credLoc);
                    runningBalFc += (df - cf);
                    if (Math.abs(runningBal) < 0.005) { runningBal = 0; runningBalFc = 0; }
                    t.balance = runningBal;
                    t.balanceForeign = runningBalFc;
                }
            } else {
                t.balance = undefined;
                t.balanceForeign = undefined;
            }
        });

        // Set display order to Chronological (Oldest first at top, newest created at bottom)
        currentTxns = chronological;
        if (accVal !== 'ALL' && currentDateMode !== 'range' && currencyFilter === 'ALL' && typeFilter === 'ALL' && ccFilter === 'ALL' && postedFilter === 'ALL' && !smartSearch) {
            try {
                const lastRow = chronological.length ? chronological[chronological.length - 1] : null;
                const finalLoc = lastRow && lastRow.balance !== undefined ? lastRow.balance : runningBal;
                const finalFc = lastRow && lastRow.balanceForeign !== undefined ? lastRow.balanceForeign : runningBalFc;
                const getTK = window.getTenantKey || ((k) => k);
                const pfx = (String(accVal).match(/^(cust|supp|bank|safe|exp)-/i) || [''])[0].toLowerCase();
                const mapStore = { 'cust-': 'erp_customers_v1', 'supp-': 'erp_suppliers_v1', 'bank-': 'erp_banks_v1', 'safe-': 'erp_safes_v1', 'exp-': 'erp_accounts_v1' }[pfx];
                if (mapStore) {
                    const bare = String(accVal).replace(/^(cust-|supp-|bank-|safe-|exp-)+/i, '').trim().toLowerCase();
                    const tk = getTK(mapStore);
                    let arr = JSON.parse(localStorage.getItem(tk) || localStorage.getItem(mapStore) || '[]') || [];
                    let mod = false;
                    arr.forEach(r => {
                        if (r && String(r.id || '').replace(/^(cust-|supp-|bank-|safe-|exp-)+/i, '').trim().toLowerCase() === bare) {
                            const expCb = pfx === 'supp-' ? -finalLoc : finalLoc;
                            if (Math.abs((parseFloat(r.currentBalance) || 0) - expCb) > 0.005 || Math.abs((parseFloat(r.currentBalanceForeign) || 0) - finalFc) > 0.005) {
                                r.currentBalance = expCb; r.currentBalanceForeign = finalFc; mod = true;
                            }
                        }
                    });
                    if (mod) { const s = JSON.stringify(arr); localStorage.setItem(mapStore, s); if (tk !== mapStore) localStorage.setItem(tk, s); }
                }
            } catch (_) {}
        }

        let totalDebit = 0;
        let totalCredit = 0;
        let totalDebitFc = 0;
        let totalCreditFc = 0;
        let openingDebit = 0;
        let openingCredit = 0;
        let openingDebitFc = 0;
        let openingCreditFc = 0;

        currentTxns.forEach(t => {
            if (!t) return;
            if (t.isOpening) {
                openingDebit += (t.debit || 0);
                openingCredit += (t.credit || 0);
                openingDebitFc += (t.debitForeign || 0);
                openingCreditFc += (t.creditForeign || 0);
                return;
            }
            totalDebit += (t.debit || 0);
            totalCredit += (t.credit || 0);
            totalDebitFc += (t.debitForeign || 0);
            totalCreditFc += (t.creditForeign || 0);
        });

        const tdDebit = document.getElementById('launcher-total-debit');
        const tdCredit = document.getElementById('launcher-total-credit');
        const tdBalance = document.getElementById('launcher-total-balance');

        const tdDebitFc = document.getElementById('launcher-total-debit-foreign');
        const tdCreditFc = document.getElementById('launcher-total-credit-foreign');
        const tdBalanceFc = document.getElementById('launcher-total-balance-foreign');

        if (tdDebit) tdDebit.innerText = typeof fmtNum === 'function' ? fmtNum(totalDebit) : totalDebit.toLocaleString();
        if (tdCredit) tdCredit.innerText = typeof fmtNum === 'function' ? fmtNum(totalCredit) : totalCredit.toLocaleString();
        
        if (tdDebitFc) tdDebitFc.innerText = typeof fmtNum === 'function' ? fmtNum(totalDebitFc) : totalDebitFc.toLocaleString();
        if (tdCreditFc) tdCreditFc.innerText = typeof fmtNum === 'function' ? fmtNum(totalCreditFc) : totalCreditFc.toLocaleString();

        if (tdBalance) {
            let bal = (totalDebit + openingDebit) - (totalCredit + openingCredit);
            tdBalance.innerText = typeof fmtNum === 'function' ? fmtNum(bal) : bal.toLocaleString();
        }
        
        if (tdBalanceFc) {
            let bal = (totalDebit + openingDebit) - (totalCredit + openingCredit);
            let balFc = Math.abs(bal) < 0.005 ? 0 : ((totalDebitFc + openingDebitFc) - (totalCreditFc + openingCreditFc));
            tdBalanceFc.innerText = typeof fmtNum === 'function' ? fmtNum(balFc) : balFc.toLocaleString();
        }

        ledgerCurrentPage = 1;
        renderLedgerPage();
    } catch (e) {
        console.error('Error running report:', e);
        // Show the error on screen so we know exactly why it fails instead of silently hiding it
        const tbody = document.getElementById('recent-tbody');
        if (tbody) tbody.innerHTML = `<tr><td colspan="14" style="text-align:center; padding: 20px; color:red;">حدث خطأ أثناء تحميل التقرير: ${e.message}</td></tr>`;
    }
}

/* /* ═══════════════════════════════════════════════════════
   Smart General Ledger (SGL) Column Customizer & Drilldown
   /* ═══════════════════════════════════════════════════════ */

const DEFAULT_GL_COLUMNS_CONFIG = [
    { id: 'seq', label: 'م', isNum: false, align: 'center', width: '40px' },
    { id: 'date', label: 'التاريخ', isNum: false, align: 'center', width: '90px' },
    { id: 'ref', label: 'الرقم المرجعي', isNum: false, align: 'center', width: '90px' },
    { id: 'account', label: 'الحساب', isNum: false, align: 'right', width: '140px' },
    { id: 'typeLabel', label: 'نوع الحركة', isNum: false, align: 'center', width: '90px' },
    { id: 'statement', label: 'البيان', isNum: false, align: 'right', width: 'auto' },
    { id: 'transferNo', label: 'رقم التحويلة', isNum: false, align: 'center', width: '100px' },
    { id: 'bankName', label: 'اسم البنك', isNum: false, align: 'center', width: '120px' },
    { id: 'counterAccount', label: 'الحساب المقابل', isNum: false, align: 'right', width: '140px' },
    { id: 'debit', label: 'مدين محلي (لنا)', isNum: true, align: 'right', width: '90px', numColor: '#34d399' },
    { id: 'credit', label: 'دائن محلي (له)', isNum: true, align: 'right', width: '90px', numColor: '#f87171' },
    { id: 'balance', label: 'الرصيد المحلي', isNum: true, align: 'right', width: '100px' },
    { id: 'exchangeRate', label: 'سعر الصرف', isNum: true, align: 'center', width: '90px', numColor: '#eab308' },
    { id: 'debitForeign', label: 'مدين أجنبي (لنا)', isNum: true, align: 'right', width: '90px', numColor: '#34d399' },
    { id: 'creditForeign', label: 'دائن أجنبي (له)', isNum: true, align: 'right', width: '90px', numColor: '#f87171' },
    { id: 'balanceForeign', label: 'الرصيد الأجنبي', isNum: true, align: 'right', width: '120px' }
];

let activeGLColumnSettings = loadGLColumnSettings();

function loadGLColumnSettings() {
    try {
        const stored = localStorage.getItem('gl_column_settings_v5');
        if (stored) {
            let parsed = JSON.parse(stored);
            if (Array.isArray(parsed) && parsed.length > 0) {
                // Ensure any newly added default columns (like transferNo) are included
                DEFAULT_GL_COLUMNS_CONFIG.forEach(defaultCol => {
                    const existing = parsed.find(c => c.id === defaultCol.id);
                    if (!existing) {
                        parsed.push(JSON.parse(JSON.stringify(defaultCol)));
                    } else {
                        existing.label = defaultCol.label;
                    }
                });
                return parsed;
            }
        }
    } catch(e){}
    return JSON.parse(JSON.stringify(DEFAULT_GL_COLUMNS_CONFIG));
}

function saveGLColumnSettings() {
    try {
        localStorage.setItem('gl_column_settings_v5', JSON.stringify(activeGLColumnSettings));
        const token = localStorage.getItem('erp_token') || '';
        const headers = { 'Content-Type': 'application/json' };
        if (token) headers['Authorization'] = 'Bearer ' + token;
        fetch('api_index.php/report-layout', {
            method: 'POST',
            headers: headers,
            body: JSON.stringify({ reportKey: 'gl_column_settings_v5', layout: activeGLColumnSettings })
        }).catch(err => console.warn('[GLColSync] POST failed:', err));
    } catch(e){}
}

window.resetGLColumnsToDefault = function() {
    activeGLColumnSettings = JSON.parse(JSON.stringify(DEFAULT_GL_COLUMNS_CONFIG));
    saveGLColumnSettings();
    if (typeof runReport === 'function') runReport();
    showToast('تمت إعادة ضبط الأعمدة للوضع الافتراضي', 'info');
};

window.resetMagnifiedNumbers = function() {
    const magnified = document.querySelectorAll('.pos-grid td.num-magnified');
    magnified.forEach(el => el.classList.remove('num-magnified'));
    showToast('تم تصغير جميع الأرقام لحجمها الطبيعي', 'info');
};

function fmtNumCustom(n, decimals = 2, thousandsStyle = 'comma') {
    const val = parseFloat(n) || 0;
    if (val === 0 && (n === '' || n === undefined || n === null)) return '';
    
    let formatted = val.toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });

    if (thousandsStyle === 'none') {
        formatted = val.toFixed(decimals);
    } else if (thousandsStyle === 'space') {
        formatted = formatted.replace(/,/g, ' ');
    }

    if (val < 0) {
        let absVal = Math.abs(val);
        let absFormatted = absVal.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
        if (thousandsStyle === 'none') absFormatted = absVal.toFixed(decimals);
        else if (thousandsStyle === 'space') absFormatted = absFormatted.replace(/,/g, ' ');
        return `-(${absFormatted})`;
    }
    return formatted;
}

function renderRecentTable(txns, startIndex = 0) {
    const table = document.getElementById('recent-table');
    const tbody = document.getElementById('recent-tbody');
    if (!tbody || !table) return;

    const visibleCols = activeGLColumnSettings.filter(c => !c.hidden);
    
    // 1. Render Table Header dynamically
    let thead = table.querySelector('thead');
    if (!thead) {
        thead = document.createElement('thead');
        table.insertBefore(thead, tbody);
    }
    
    let headHtml = '<tr>';
    visibleCols.forEach(col => {
        const hStyle = `
            text-align: ${col.align || 'right'};
            ${col.width ? 'width:' + col.width + ';' : ''}
            ${col.fontFamily ? 'font-family:' + col.fontFamily + ', sans-serif!important;' : ''}
        `;
        headHtml += `<th draggable="true" data-col-id="${col.id}" ondragstart="window.glHandleDragStart(event)" ondragover="window.glHandleDragOver(event)" ondragenter="window.glHandleDragEnter(event)" ondragleave="window.glHandleDragLeave(event)" ondrop="window.glHandleDrop(event)" ondragend="window.glHandleDragEnd(event)" style="position: relative; white-space: nowrap; cursor: grab; padding-top: 20px; ${hStyle}"><div style="position:absolute; top:2px; left:0; right:0; display:flex; justify-content:space-between; padding:0 5px; font-size:11px; opacity:0.5; z-index:10;"><span style="cursor:pointer; padding:2px;" onclick="window.glHandleArrowMove(event, '${col.id}', 1)" title=" ">?</span><span style="cursor:pointer; padding:2px;" onclick="window.glHandleArrowMove(event, '${col.id}', -1)" title=" ">?</span></div>${col.label}<div class="resizer" title="Double click to auto-size"></div></th>`;
    });
    headHtml += '</tr>';
    thead.innerHTML = headHtml;

    if (txns.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${visibleCols.length}" style="text-align:center; padding: 20px;">لا توجد عمليات تطابق الفلتر...</td></tr>`;
        return;
    }

    // 2. Render Table Body Rows
    let html = '';
    txns.forEach((t, i) => {
        const counterAccName = getAccountName(t.counterAccount) || '-';
        const mainAccName = getAccountName(t.account) || '-';
        const isPosBal = (t.balance || 0) >= 0;
        const isPosBalFc = (t.balanceForeign || 0) >= 0;

        let trStyle = t.isOpening ? 'background:rgba(59,130,246,0.08); border-right:3px solid #3b82f6;' : '';

        let isMatchedTransfer = false;
        if (currentSearchedTransferNo) {
            const qStr = String(currentSearchedTransferNo).trim().toLowerCase();
            const qDig = qStr.replace(/\D/g, '');
            const trStr = String(t.transferNo || '').trim().toLowerCase();
            const chkStr = String(t.checkNo || '').trim().toLowerCase();
            if (trStr && (trStr === qStr || trStr.includes(qStr))) isMatchedTransfer = true;
            else if (qDig.length >= 4 && trStr.replace(/\D/g, '').includes(qDig)) isMatchedTransfer = true;
            else if (chkStr && (chkStr === qStr || chkStr.includes(qStr))) isMatchedTransfer = true;
            else if (qDig.length >= 4 && chkStr.replace(/\D/g, '').includes(qDig)) isMatchedTransfer = true;
        }
        let trClass = (isMatchedTransfer ? 'transfer-matched-row ' : '') + (String(window._glSelectedRowIdx) === String(i) ? 'gl-row-selected' : '');

        html += `<tr class="${trClass.trim()}" style="${trStyle}" onclick="window.glSelectLedgerRow(this)" data-txn-type="${t.type || ''}" data-txn-ref="${t.ref || ''}" data-row-idx="${i}" title="انقر لتحديد وتمييز الصف — أو كليك يمين لفتح أصل السند">`;
        
        visibleCols.forEach(col => {
            const dec = col.decimals !== undefined ? col.decimals : 2;
            const thSep = col.thousandsStyle || 'comma';
            const cStyle = `
                text-align: ${col.align || 'right'};
                ${col.fontFamily ? 'font-family:\'' + col.fontFamily + '\', sans-serif!important;' : ''}
                ${col.fontWeight ? 'font-weight:' + col.fontWeight + '!important;' : ''}
                ${col.fontSize ? 'font-size:' + col.fontSize + '!important;' : ''}
            `;

            if (col.id === 'seq') {
                html += `<td data-col-id="seq" data-is-num="false" data-txn-type="${t.type || ''}" data-txn-ref="${t.ref || ''}" style="${cStyle}">${startIndex + i + 1}</td>`;
            } else if (col.id === 'date') {
                let displayDate = String(t.date || '-').trim();
                if (displayDate.includes('T')) displayDate = displayDate.split('T')[0];
                if (displayDate.includes(' ')) displayDate = displayDate.split(' ')[0];
                html += `<td data-col-id="date" data-is-num="false" data-txn-type="${t.type || ''}" data-txn-ref="${t.ref || ''}" title="${t.time || ''}" style="${cStyle}">${displayDate}</td>`;
            } else if (col.id === 'ref') {
                  let displayRef = t.ref ? String(t.ref).replace(/-(PUR|SAL)-PAID.*|-PAID.*|-BT\d+|-CH\d+$/i, '').trim() : '-';
                  html += `<td data-col-id="ref" data-is-num="true" data-txn-type="${t.type || ''}" data-txn-ref="${t.ref || ''}" style="${cStyle}">${t.isOpening ? '<span style="color:#3b82f6; font-weight:900;">الرصيد الافتتاحي</span>' : '<strong style="color:#2563eb; text-decoration:underline; cursor:pointer;" onclick="navigateToOriginalVoucher(\'' + (t.type || '') + '\', \'' + (t.ref || '') + '\')" title="انقر لفتح أصل السند">' + displayRef + '</strong>'}</td>`;
            } else if (col.id === 'account') {
                html += `<td data-col-id="account" data-is-num="false" data-txn-type="${t.type || ''}" data-txn-ref="${t.ref || ''}" style="${cStyle}"><span style="font-weight:700;">${mainAccName}</span></td>`;
            } else if (col.id === 'typeLabel') {
                html += `<td data-col-id="typeLabel" data-is-num="false" data-txn-type="${t.type || ''}" data-txn-ref="${t.ref || ''}" style="${cStyle}"><span style="background:${t.isOpening ? 'rgba(59,130,246,0.15)' : 'rgba(168,85,247,0.15)'}; color:${t.isOpening ? '#3b82f6' : '#c084fc'}; padding:2px 8px; border-radius:6px; font-size:0.75rem; font-weight:700;">${t.typeLabel || '-'}</span></td>`;
            } else if (col.id === 'statement') {
                let stmtText = (t.statement === 'undefined' ? '-' : t.statement) || '-';
                stmtText = stmtText.replace(/(?:رقم\s*الشيك|شيك\s*رقم|الشيك\s*رقم|رقم\s*الشيط|الشيك|شيك|شيط)\s*(\d+)/gi, 'الشيك $1');
                
                let addNote = (!t.isOpening && t.additionalNote && t.additionalNote !== t.statement && t.additionalNote !== 'undefined') ? t.additionalNote : '';
                if (addNote) {
                    addNote = addNote.replace(/(?:رقم\s*الشيك|شيك\s*رقم|الشيك\s*رقم|رقم\s*الشيط|الشيك|شيك|شيط)\s*(\d+)/gi, 'الشيك $1');
                }

                html += `<td data-col-id="statement" data-is-num="false" style="white-space:normal; min-width:180px; ${cStyle} ${t.isOpening ? 'font-weight:bold; color:#3b82f6;' : ''}">
                    ${stmtText}
                    ${addNote ? '<br><small style="color:#94a3b8;">' + addNote + '</small>' : ''}
                </td>`;
            } else if (col.id === 'transferNo') {
                let disp = '';
                if (t.isOpening) {
                    disp = 'رصيد افتتاحي';
                } else if (t.checkNo) {
                    let cleanNo = String(t.checkNo).replace(/^(?:الشيك|شيك|شيط|رقم\s*الشيك|رقم\s*الشيط|شيك\s*رقم|الشيك\s*رقم|رقم)\s*/gi, '').trim();
                    disp = cleanNo ? ('الشيك ' + cleanNo) : 'الشيك';
                } else if (t.transferNo) {
                    disp = String(t.transferNo).trim();
                    if (/شيك|شيط|رقم\s*الشيك|رقم\s*الشيط|شيك\s*رقم|الشيك/i.test(disp)) {
                        disp = disp.replace(/(?:رقم\s*الشيط|رقم\s*الشيك|شيك\s*رقم|الشيك\s*رقم|الشيك|شيك|شيط)\s*(\d+)/gi, 'الشيك $1');
                    }
                } else if (t.statement && /شيك|شيط|الشيك/i.test(t.statement)) {
                    const chkMatch = String(t.statement).match(/(?:الشيك|شيك|شيط|رقم\s*الشيك|رقم\s*الشيط|شيك\s*رقم|الشيك\s*رقم)\s*(\d+)/i);
                    if (chkMatch && chkMatch[1]) {
                        disp = 'الشيك ' + chkMatch[1];
                    }
                }

                // Final Clean: Strictly format any "رقم الشيك 5" or "شيك رقم 5" or "شيك 5" to "الشيك 5"
                if (disp) {
                    disp = disp.replace(/(?:رقم\s*الشيك|شيك\s*رقم|الشيك\s*رقم|رقم\s*الشيط|الشيك|شيك|شيط)\s*(\d+)/gi, 'الشيك $1');
                }

                html += `<td data-col-id="transferNo" data-is-num="false" style="${cStyle} font-weight:bold; color:#38bdf8;">${disp || '-'}</td>`;
            } else if (col.id === 'bankName') {
                html += `<td data-col-id="bankName" data-is-num="false" style="${cStyle} color:#e879f9; font-weight:bold;">${t.bankName || '-'}</td>`;
            } else if (col.id === 'counterAccount') {
                html += `<td data-col-id="counterAccount" data-is-num="false" style="${cStyle}">${t.isOpening ? '-' : counterAccName}</td>`;
            } else if (col.id === 'debit') {
                const color = col.numColor || '#34d399';
                html += `<td data-col-id="debit" data-is-num="true" class="num-cell" style="color:${color}; font-weight:900; ${cStyle}">${t.debit > 0 ? fmtNumCustom(t.debit, dec, thSep) : ''}</td>`;
            } else if (col.id === 'credit') {
                const color = col.numColor || '#f87171';
                html += `<td data-col-id="credit" data-is-num="true" class="num-cell" style="color:${color}; font-weight:900; ${cStyle}">${t.credit > 0 ? fmtNumCustom(t.credit, dec, thSep) : ''}</td>`;
            } else if (col.id === 'balance') {
                const color = col.numColor || (isPosBal ? '#34d399' : '#f87171');
                html += `<td data-col-id="balance" data-is-num="true" class="num-cell" style="color:${color}; font-weight:900; font-family:'JetBrains Mono',monospace; ${cStyle}">${t.balance !== undefined ? fmtNumCustom(t.balance, dec, thSep) : '-'}</td>`;
            } else if (col.id === 'exchangeRate') {
                const color = col.numColor || '#eab308';
                html += `<td data-col-id="exchangeRate" data-is-num="true" class="num-cell" style="color:${color}; font-weight:900; ${cStyle}">${fmtNumCustom(t.exchangeRate || 1, dec, thSep)}</td>`;
            } else if (col.id === 'debitForeign') {
                const color = col.numColor || '#34d399';
                html += `<td data-col-id="debitForeign" data-is-num="true" class="num-cell" style="color:${color}; font-weight:900; ${cStyle}">${t.debitForeign > 0 ? fmtNumCustom(t.debitForeign, dec, thSep) : ''}</td>`;
            } else if (col.id === 'creditForeign') {
                const color = col.numColor || '#f87171';
                html += `<td data-col-id="creditForeign" data-is-num="true" class="num-cell" style="color:${color}; font-weight:900; ${cStyle}">${t.creditForeign > 0 ? fmtNumCustom(t.creditForeign, dec, thSep) : ''}</td>`;
            } else if (col.id === 'balanceForeign') {
                const color = col.numColor || (isPosBalFc ? '#34d399' : '#f87171');
                html += `<td data-col-id="balanceForeign" data-is-num="true" class="num-cell" style="color:${color}; font-weight:900; font-family:'JetBrains Mono',monospace; ${cStyle}" dir="ltr">${t.balanceForeign !== undefined ? fmtNumCustom(t.balanceForeign, dec, thSep) : '-'}</td>`;
            }
        });

        html += '</tr>';
    });

    if (currentTxns && currentTxns.length > LEDGER_PAGE_SIZE) {
        const totalPages = Math.ceil(currentTxns.length / LEDGER_PAGE_SIZE);
        const hasNext = ledgerCurrentPage < totalPages;
        const hasPrev = ledgerCurrentPage > 1;
        
        html += `
            <tr class="pagination-row">
                <td colspan="${visibleCols.length}" style="text-align:center; padding: 25px 0;">
                    <div style="display:inline-flex; align-items:center; gap: 15px; background: rgba(125,125,125,0.08); padding: 8px 16px; border-radius: 20px; border: 1px solid rgba(125,125,125,0.15); box-shadow: 0 4px 12px rgba(0,0,0,0.05); backdrop-filter: blur(4px);">
                        <button onclick="prevLedgerPage()" style="background: ${hasPrev ? 'linear-gradient(135deg, #3b82f6, #2563eb)' : 'rgba(125,125,125,0.15)'}; color: ${hasPrev ? '#fff' : 'inherit'}; border: none; padding: 8px 18px; border-radius: 12px; font-family: inherit; font-size: 0.9rem; font-weight: bold; cursor: ${hasPrev ? 'pointer' : 'not-allowed'}; opacity: ${hasPrev ? '1' : '0.5'}; transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1); transform: scale(1);" onmouseover="if(${hasPrev}) { this.style.transform='scale(1.05) translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(59,130,246,0.4)'; }" onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';" ${hasPrev ? '' : 'disabled'}>
                            السابق ◀
                        </button>
                        <span style="font-size: 0.9rem; font-weight: 700; opacity: 0.8; padding: 0 10px;">
                            صفحة <strong style="color: #38bdf8;">${ledgerCurrentPage}</strong> من ${totalPages}
                        </span>
                        <button onclick="nextLedgerPage()" style="background: ${hasNext ? 'linear-gradient(135deg, #3b82f6, #2563eb)' : 'rgba(125,125,125,0.15)'}; color: ${hasNext ? '#fff' : 'inherit'}; border: none; padding: 8px 18px; border-radius: 12px; font-family: inherit; font-size: 0.9rem; font-weight: bold; cursor: ${hasNext ? 'pointer' : 'not-allowed'}; opacity: ${hasNext ? '1' : '0.5'}; transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1); transform: scale(1);" onmouseover="if(${hasNext}) { this.style.transform='scale(1.05) translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(59,130,246,0.4)'; }" onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';" ${hasNext ? '' : 'disabled'}>
                            ▶ التالي
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }

    tbody.innerHTML = html;
    
    // Initialize resizers after table is fully rendered
    if (typeof initGeneralLedgerResizers === 'function') {
        initGeneralLedgerResizers();
    }
}

/* ── Navigate to Original Voucher ── */
window.navigateToOriginalVoucher = function(type, ref) {
    if (!ref || ref === '-' || ref === 'OPENING' || ref === 'الرصيد الافتتاحي' || ref === 'رصيد افتتاحي') {
        if (typeof showToast === 'function') {
            showToast('لا يوجد سند مرتبط بهذا السطر (رصيد افتتاحي)', 'warning');
        } else {
            if (typeof window.glShowStandardToast === 'function') window.glShowStandardToast('⚠️ لا يوجد سند مرتبط بهذا السطر (رصيد افتتاحي)', 'warning'); else if (typeof showToast === 'function') showToast('لا يوجد سند مرتبط بهذا السطر', 'warning');
        }
        return;
    }
    
    let strRef = String(ref).trim();
    let isPurchasePayment = strRef.includes('-PUR-PAID');
    let isSalesPayment = strRef.includes('-SAL-PAID');
    
    // Clean all types of payment suffixes
    let cleanRef = strRef.replace(/-(PUR|SAL)-PAID.*|-PAID.*|-BT\d+|-CH\d+$/i, '').trim();
    let targetUrl = '';
    type = String(type || '').toLowerCase().trim();

    if (isPurchasePayment) {
        targetUrl = `purchase.php?id=${encodeURIComponent(cleanRef)}`;
    } else if (isSalesPayment) {
        targetUrl = `direct-sales.php?id=${encodeURIComponent(cleanRef)}`;
    } else if (type === 'sales' || type === 'invoice' || type === 'direct-sales' || type === 'sales-invoice' || /^(INV|SAL|DS|S\d{4})/i.test(cleanRef)) {
        targetUrl = `direct-sales.php?id=${encodeURIComponent(cleanRef)}`;
    } else if (type === 'sales-return' || type === 'sales_return' || cleanRef.startsWith('RET-') || cleanRef.startsWith('SR-')) {
        targetUrl = `sales-return.php?id=${encodeURIComponent(cleanRef)}`;
    } else if (type === 'purchase' || type === 'purchases' || type === 'purchase-invoice' || /^(PUR|PINV|P\d{4})/i.test(cleanRef)) {
        targetUrl = `purchase.php?id=${encodeURIComponent(cleanRef)}`;
    } else if (type === 'purchase-return' || type === 'purchase_return' || cleanRef.startsWith('PRET-') || cleanRef.startsWith('PR-')) {
        targetUrl = `purchase-return.php?id=${encodeURIComponent(cleanRef)}`;
    } else if (type === 'receipt' || type === 'single-receipt' || type === 'single_receipt' || type === 'single-cash-receipt' || cleanRef.startsWith('REC-') || cleanRef.startsWith('SREC-') || cleanRef.startsWith('RV-')) {
        targetUrl = `single-cash-payment.php?type=receipt&id=${encodeURIComponent(cleanRef)}`;
    } else if (type === 'payment' || type === 'single-payment' || type === 'single_payment' || type === 'single-cash-payment' || /^(PAY-|SPAY-|PV-|E\d{4})/i.test(cleanRef)) {
        targetUrl = `single-cash-payment.php?type=payment&id=${encodeURIComponent(cleanRef)}`;
    } else if (type === 'multi-receipt' || type === 'multi_receipt' || cleanRef.startsWith('MREC-')) {
        targetUrl = `multi-cash-payment.php?type=receipt&id=${encodeURIComponent(cleanRef)}`;
    } else if (type === 'multi-payment' || type === 'multi_payment' || cleanRef.startsWith('MPAY-')) {
        targetUrl = `multi-cash-payment.php?type=payment&id=${encodeURIComponent(cleanRef)}`;
    } else if (type === 'comprehensive-receipt') {
        targetUrl = `comprehensive-receipt.php?id=${encodeURIComponent(cleanRef)}`;
    } else if (type === 'comprehensive-payment') {
        targetUrl = `comprehensive-payment.php?id=${encodeURIComponent(cleanRef)}`;
    } else if (type === 'jv' || type === 'journal' || type === 'adjustment' || type === 'journal-voucher' || cleanRef.startsWith('JV-') || cleanRef.startsWith('JE-')) {
        targetUrl = `journal-voucher.php?id=${encodeURIComponent(cleanRef)}`;
    } else if (type === 'bank-transfer' || type === 'transfer' || cleanRef.startsWith('TR-') || cleanRef.startsWith('BT-')) {
        targetUrl = `bank-transfer.php?id=${encodeURIComponent(cleanRef)}`;
    } else if (type === 'check' || type === 'cheque' || cleanRef.startsWith('CHK-') || cleanRef.startsWith('CHQ-')) {
        targetUrl = `checks-cycle.php?id=${encodeURIComponent(cleanRef)}`;
    } else {
        if (cleanRef.startsWith('INV') || cleanRef.startsWith('SAL')) targetUrl = `direct-sales.php?id=${encodeURIComponent(cleanRef)}`;
        else if (cleanRef.startsWith('PUR')) targetUrl = `purchase.php?id=${encodeURIComponent(cleanRef)}`;
        else if (cleanRef.startsWith('JV')) targetUrl = `journal-voucher.php?id=${encodeURIComponent(cleanRef)}`;
        else if (cleanRef.startsWith('REC')) targetUrl = `single-cash-payment.php?type=receipt&id=${encodeURIComponent(cleanRef)}`;
        else targetUrl = `single-cash-payment.php?id=${encodeURIComponent(cleanRef)}`;
    }

    if (targetUrl) {
        try {
            const getTK = window.getTenantKey || ((k) => k);
            const stores = ['erp_single_payments_v1', 'erp_single_receipts_v1'];
            for (const sk of stores) {
                const arr = JSON.parse(localStorage.getItem(getTK(sk)) || localStorage.getItem(sk) || '[]');
                const hit = Array.isArray(arr) ? arr.find(x => x && (String(x.id) === cleanRef || String(x.voucherNo) === cleanRef)) : null;
                if (hit) { localStorage.setItem('_fast_drilldown_voucher', JSON.stringify({ id: cleanRef, ts: Date.now(), voucher: hit })); break; }
            }
        } catch (_) {}
        if (typeof showToast === 'function') {
            showToast(`🚀 جاري فتح أصل السند: ${cleanRef}`, 'info', 2000);
        }
        window.open(targetUrl, '_blank');
    }
};

window.togglePreviewCellMagnify = function(td) {
    if (!td) return;
    const isOn = td.classList.contains('auditor-cell-checked');
    if (isOn) {
        td.classList.remove('auditor-cell-checked', 'num-magnified');
        td.style.removeProperty('background');
        td.style.removeProperty('-webkit-text-fill-color');
        td.style.removeProperty('box-shadow');
        if (td.dataset.auditOrigBg) td.style.setProperty('background-color', td.dataset.auditOrigBg, td.dataset.auditOrigBgPri || '');
        else td.style.removeProperty('background-color');
        if (td.dataset.auditOrigColor) td.style.setProperty('color', td.dataset.auditOrigColor, td.dataset.auditOrigColorPri || '');
        else td.style.removeProperty('color');
    } else {
        if (!td.dataset.auditOrigSaved) {
            td.dataset.auditOrigBg = td.style.getPropertyValue('background-color') || '';
            td.dataset.auditOrigBgPri = td.style.getPropertyPriority('background-color') || '';
            td.dataset.auditOrigColor = td.style.getPropertyValue('color') || '';
            td.dataset.auditOrigColorPri = td.style.getPropertyPriority('color') || '';
            td.dataset.auditOrigSaved = '1';
        }
        td.classList.add('auditor-cell-checked');
        td.classList.remove('num-magnified');
        td.style.setProperty('background', '#000000', 'important');
        td.style.setProperty('background-color', '#000000', 'important');
        td.style.setProperty('color', '#facc15', 'important');
        td.style.setProperty('-webkit-text-fill-color', '#facc15', 'important');
        td.style.setProperty('box-shadow', 'inset 0 0 0 1.5px #facc15', 'important');
    }
};

/* ── Single Click Auditor Cell Lock & Global Click Handler ── */
document.addEventListener('click', function(e) {
    // Hide GL Context Menu when clicking outside
    const menu = document.getElementById('gl-context-menu');
    if (menu && menu.style.display !== 'none' && !menu.contains(e.target)) {
        menu.style.display = 'none';
    }
});

/* ── Split Right-Click Logic (TH: Customizer, TD/TR: Source Voucher Menu) ── */
let currentCtxColId = null;
let currentCtxTxn = null;
let currentCtxTd = null;

document.addEventListener('contextmenu', function(e) {
    const table = e.target.closest('#recent-table, #preview-table, .pos-grid, .excel-table, table');
    if (!table) return;

    const tr = e.target.closest('tr');
    const th = e.target.closest('th');
    const td = e.target.closest('td');
    if (!tr && !th && !td) return;

    e.preventDefault();

    currentCtxTd = td;
    currentCtxColId = th ? th.dataset.colId : (td ? td.dataset.colId : 'ref');

    // 1. IF Right-Clicking on Header Row (th in top row): Open Customizer Window!
    if (th) {
        const menu = document.getElementById('gl-context-menu');
        if (menu) menu.style.display = 'none';
        if (currentCtxColId && typeof openGLColumnModal === 'function') openGLColumnModal(currentCtxColId);
        return;
    }

    // 2. IF Right-Clicking on Data Cell / Number / Middle of line (td/tr): Open Source Voucher Menu!
    if (typeof closeGLColumnModal === 'function') closeGLColumnModal();

    let txnType = (tr ? (tr.dataset.txnType || tr.dataset.type) : '') || (td ? (td.dataset.txnType || td.dataset.type) : '') || '';
    let txnRef = (tr ? (tr.dataset.txnRef || tr.dataset.ref) : '') || (td ? (td.dataset.txnRef || td.dataset.ref) : '') || '';

    // If not found from dataset, try to extract from ref cell in this row
    if ((!txnRef || txnRef === '-') && tr) {
        const refEl = tr.querySelector('[data-col-id="ref"], strong[onclick*="navigateToOriginalVoucher"], .ref-cell');
        if (refEl) {
            txnRef = refEl.innerText.trim();
        }
    }

    currentCtxTxn = (txnRef && txnRef !== '-' && txnRef !== 'OPENING' && txnRef !== 'الرصيد الافتتاحي') ? { type: txnType, ref: txnRef } : null;

    const menu = document.getElementById('gl-context-menu');
    if (!menu) return;

    // Configure Drilldown button
    const drillEl = document.getElementById('gl-ctx-drilldown');
    if (drillEl) {
        if (currentCtxTxn && currentCtxTxn.ref) {
            drillEl.classList.remove('disabled');
            let cleanDispRef = String(currentCtxTxn.ref).replace(/-(PUR|SAL)-PAID.*|-PAID.*|-BT\d+|-CH\d+$/i, '').trim();
            drillEl.innerHTML = `
                <div style="display:flex; align-items:center; gap:8px;">
                    <span style="font-size:1.15rem;">🔗</span>
                    <span>الذهاب إلى أصل السند: <strong style="color:#38bdf8; background:rgba(56,189,248,0.18); padding:2px 8px; border-radius:6px; letter-spacing:0.5px;">${cleanDispRef}</strong></span>
                </div>
                <span style="font-size:0.85rem; color:#38bdf8;">◀</span>`;
            drillEl.onclick = (ev) => {
                ev.stopPropagation();
                menu.style.display = 'none';
                navigateToOriginalVoucher(currentCtxTxn.type, currentCtxTxn.ref);
            };
        } else {
            drillEl.classList.add('disabled');
            drillEl.innerHTML = `<span>🔗 الذهاب إلى أصل السند (غير محدد)</span><span style="font-size:0.75rem; color:#38bdf8;">◀</span>`;
            drillEl.onclick = null;
        }
    }

    // Configure Zoom toggle
    const zoomEl = document.getElementById('gl-ctx-toggle-zoom');
    if (zoomEl) {
        zoomEl.onclick = () => {
            menu.style.display = 'none';
            if (currentCtxTd) currentCtxTd.classList.toggle('num-magnified');
        };
    }

    // Configure Custom col shortcut
    const customColBtn = document.getElementById('gl-ctx-custom-col');
    if (customColBtn) {
        customColBtn.onclick = () => {
            menu.style.display = 'none';
            if (currentCtxColId) openGLColumnModal(currentCtxColId);
        };
    }

    // Hide col shortcut
    const hideColBtn = document.getElementById('gl-ctx-hide-col');
    if (hideColBtn) {
        hideColBtn.onclick = () => {
            menu.style.display = 'none';
            if (currentCtxColId) hideGLColumn(currentCtxColId);
        };
    }

    let posX = e.clientX;
    let posY = e.clientY;
    const menuWidth = 260;
    const menuHeight = 220;
    if (posX + menuWidth > window.innerWidth) posX = window.innerWidth - menuWidth - 10;
    if (posY + menuHeight > window.innerHeight) posY = window.innerHeight - menuHeight - 10;

    menu.style.left = posX + 'px';
    menu.style.top = posY + 'px';
    menu.style.display = 'block';
});

/* ── Draggable Modal Logic ── */
function initGLDraggableModal() {
    const header = document.getElementById('gl-draggable-header');
    const win = document.getElementById('gl-modal-window');
    if (!header || !win) return;

    let isDragging = false;
    let startX = 0, startY = 0;
    let initialLeft = 0, initialTop = 0;

    header.onmousedown = function(e) {
        if (e.target.closest('.gl-modal-close-btn') || e.target.closest('.gl-modal-ctrl-btn')) return;
        isDragging = true;
        startX = e.clientX;
        startY = e.clientY;
        
        const rect = win.getBoundingClientRect();
        initialLeft = rect.left;
        initialTop = rect.top;

        win.style.transform = 'none';
        win.style.left = initialLeft + 'px';
        win.style.top = initialTop + 'px';

        document.onmousemove = function(ev) {
            if (!isDragging) return;
            const dx = ev.clientX - startX;
            const dy = ev.clientY - startY;

            let newLeft = initialLeft + dx;
            let newTop = initialTop + dy;

            if (newLeft < 10) newLeft = 10;
            if (newTop < 10) newTop = 10;
            if (newLeft + rect.width > window.innerWidth - 10) newLeft = window.innerWidth - rect.width - 10;
            if (newTop + rect.height > window.innerHeight - 10) newTop = window.innerHeight - rect.height - 10;

            win.style.left = newLeft + 'px';
            win.style.top = newTop + 'px';
        };

        document.onmouseup = function() {
            isDragging = false;
            document.onmousemove = null;
            document.onmouseup = null;
        };
    };
}

/* ── Live Preview Generator ── */
window.updateGLModalLivePreview = function() {
    const colId = document.getElementById('gl-modal-col-id').value;
    const col = activeGLColumnSettings.find(c => c.id === colId) || {};
    
    const hBg = document.getElementById('gl-cfg-header-bg').value;
    const hColor = document.getElementById('gl-cfg-header-color').value;
    const cBg = document.getElementById('gl-cfg-cell-bg').value;
    const cColor = document.getElementById('gl-cfg-cell-color').value;
    const font = document.getElementById('gl-cfg-font').value;
    const weight = document.getElementById('gl-cfg-weight').value;
    const size = document.getElementById('gl-cfg-size').value || '0.85rem';
    const align = document.getElementById('gl-cfg-align').value;
    const decimals = parseInt(document.getElementById('gl-cfg-decimals').value, 10);
    const thSep = document.getElementById('gl-cfg-thousands').value;
    const numColor = document.getElementById('gl-cfg-num-color').value;

    const prevTh = document.getElementById('gl-prev-th');
    const prevTd = document.getElementById('gl-prev-td');

    if (prevTh) {
        prevTh.innerText = col.label || 'اسم العمود';
        prevTh.style.background = hBg;
        prevTh.style.color = hColor;
        prevTh.style.fontFamily = font + ', sans-serif';
        prevTh.style.fontWeight = weight;
        prevTh.style.textAlign = align;
    }

    if (prevTd) {
        prevTd.innerText = col.isNum ? fmtNumCustom(12500, decimals, thSep) : (col.label + ' نموذج');
        prevTd.style.background = cBg;
        prevTd.style.color = col.isNum ? numColor : cColor;
        prevTd.style.fontFamily = font + ', sans-serif';
        prevTd.style.fontWeight = weight;
        prevTd.style.fontSize = size;
        prevTd.style.textAlign = align;
    }
};

/* ── Modal Customizer Functions & Window Controls ── */
window.toggleMinimizeGLModal = function() {
    const win = document.getElementById('gl-modal-window');
    if (!win) return;
    win.classList.remove('maximized');
    win.classList.toggle('minimized');
    if (win.classList.contains('minimized')) {
        showToast('تم تصغير النافذة (انقر 🗕 للفتح)', 'info');
    }
};

window.toggleMaximizeGLModal = function() {
    const win = document.getElementById('gl-modal-window');
    if (!win) return;
    win.classList.remove('minimized');
    win.classList.toggle('maximized');
    if (win.classList.contains('maximized')) {
        win.style.left = '50%';
        win.style.top = '50%';
        win.style.transform = 'translate(-50%, -50%)';
    }
};

window.positionGLModal = function(pos) {
    const win = document.getElementById('gl-modal-window');
    if (!win) return;

    win.classList.remove('minimized');
    win.classList.remove('maximized');
    win.style.transform = 'none';

    const rect = win.getBoundingClientRect();
    const margin = 20;

    if (pos === 'left') {
        win.style.left = margin + 'px';
        win.style.top = Math.max(10, (window.innerHeight / 2 - rect.height / 2)) + 'px';
        showToast('تم نقل النافذة للجهة اليسرى', 'info');
    } else if (pos === 'right') {
        win.style.left = Math.max(10, (window.innerWidth - rect.width - margin)) + 'px';
        win.style.top = Math.max(10, (window.innerHeight / 2 - rect.height / 2)) + 'px';
        showToast('تم نقل النافذة للجهة اليمنى', 'info');
    } else if (pos === 'center') {
        win.style.left = '50%';
        win.style.top = '50%';
        win.style.transform = 'translate(-50%, -50%)';
        showToast('تم تمركز النافذة في المنتصف', 'info');
    }
};

/* ── Render Master Column Selector List ── */
window.renderGLModalColumnsList = function(selectedColId) {
    const container = document.getElementById('gl-modal-columns-list');
    if (!container) return;

    let html = '';
    activeGLColumnSettings.forEach(c => {
        const isSelected = c.id === selectedColId;
        const isVisible = !c.hidden;
        
        html += `
            <div class="gl-col-chip ${isSelected ? 'active' : ''}" onclick="selectGLColumnInModal('${c.id}')" title="انقر لتنسيق هذا العمود">
                <input type="checkbox" ${isVisible ? 'checked' : ''} onclick="event.stopPropagation(); toggleGLColumnVisibility('${c.id}', this.checked);" title="إظهار / إخفاء العمود">
                <span>${c.label}</span>
            </div>
        `;
    });

    container.innerHTML = html;
};

window.toggleGLColumnVisibility = function(colId, isVisible) {
    const col = activeGLColumnSettings.find(c => c.id === colId);
    if (col) {
        col.hidden = !isVisible;
        saveGLColumnSettings();
        if (typeof runReport === 'function') runReport();
        renderGLModalColumnsList(document.getElementById('gl-modal-col-id').value);
        showToast(isVisible ? `تم إظهار العمود: ${col.label}` : `تم إخفاء العمود: ${col.label}`, isVisible ? 'success' : 'info');
    }
};

window.selectGLColumnInModal = function(colId) {
    const col = activeGLColumnSettings.find(c => c.id === colId);
    if (!col) return;

    document.getElementById('gl-modal-col-id').value = col.id;
    document.getElementById('gl-modal-col-name').innerText = col.label;

    document.getElementById('gl-cfg-header-bg').value = col.headerBg || '#0f172a';
    document.getElementById('gl-cfg-header-color').value = col.headerColor || '#c084fc';
    document.getElementById('gl-cfg-cell-bg').value = col.cellBg || '#0f172a';
    document.getElementById('gl-cfg-cell-color').value = col.cellColor || '#f8fafc';
    document.getElementById('gl-cfg-font').value = col.fontFamily || 'Tajawal';
    document.getElementById('gl-cfg-weight').value = col.fontWeight || '700';
    document.getElementById('gl-cfg-size').value = col.fontSize || '0.85rem';
    if (document.getElementById('gl-cfg-size-select')) document.getElementById('gl-cfg-size-select').value = col.fontSize || '0.85rem';
    document.getElementById('gl-cfg-align').value = col.align || 'right';
    document.getElementById('gl-cfg-decimals').value = col.decimals !== undefined ? col.decimals : 2;
    if (document.getElementById('gl-cfg-thousands')) document.getElementById('gl-cfg-thousands').value = col.thousandsStyle || 'comma';
    document.getElementById('gl-cfg-num-color').value = col.numColor || (col.id.includes('debit') ? '#34d399' : col.id.includes('credit') ? '#f87171' : '#34d399');

    renderGLModalColumnsList(col.id);
    updateGLModalLivePreview();
};

window.openGLColumnModal = function(colId) {
    const col = activeGLColumnSettings.find(c => c.id === colId) || activeGLColumnSettings[0];
    if (!col) return;

    const win = document.getElementById('gl-modal-window');
    if (win) {
        win.classList.remove('minimized');
        win.classList.remove('maximized');
        win.style.left = '50%';
        win.style.top = '50%';
        win.style.transform = 'translate(-50%, -50%)';
    }

    selectGLColumnInModal(col.id);

    const zoomBtn = document.getElementById('gl-modal-action-zoom');
    if (zoomBtn) {
        zoomBtn.onclick = () => {
            if (currentCtxTd) currentCtxTd.classList.toggle('num-magnified');
            else showToast('انقر على أي خلية لتكبير رقمها للمراجعة', 'info');
        };
    }

    const hideBtn = document.getElementById('gl-modal-action-hide');
    if (hideBtn) {
        hideBtn.onclick = () => {
            const activeId = document.getElementById('gl-modal-col-id').value;
            hideGLColumn(activeId);
            renderGLModalColumnsList(activeId);
        };
    }

    const moveLBtn = document.getElementById('gl-modal-action-move-left');
    if (moveLBtn) {
        moveLBtn.onclick = () => {
            const activeId = document.getElementById('gl-modal-col-id').value;
            moveGLColumn(activeId, 1);
            renderGLModalColumnsList(activeId);
        };
    }

    const moveRBtn = document.getElementById('gl-modal-action-move-right');
    if (moveRBtn) {
        moveRBtn.onclick = () => {
            const activeId = document.getElementById('gl-modal-col-id').value;
            moveGLColumn(activeId, -1);
            renderGLModalColumnsList(activeId);
        };
    }

    const overlay = document.getElementById('gl-column-modal');
    if (overlay) overlay.style.display = 'block';
    
    initGLDraggableModal();
};

window.closeGLColumnModal = function() {
    const overlay = document.getElementById('gl-column-modal');
    if (overlay) overlay.style.display = 'none';
    const win = document.getElementById('gl-modal-window');
    if (win) {
        win.classList.remove('minimized');
        win.classList.remove('maximized');
    }
};

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('gl-column-modal');
        if (modal && modal.style.display !== 'none') {
            closeGLColumnModal();
        }
    }
});

window.saveGLColumnCustomization = function() {
    const colId = document.getElementById('gl-modal-col-id').value;
    const col = activeGLColumnSettings.find(c => c.id === colId);
    if (!col) return;

    col.headerBg = document.getElementById('gl-cfg-header-bg').value;
    col.headerColor = document.getElementById('gl-cfg-header-color').value;
    col.cellBg = document.getElementById('gl-cfg-cell-bg').value;
    col.cellColor = document.getElementById('gl-cfg-cell-color').value;
    col.fontFamily = document.getElementById('gl-cfg-font').value;
    col.fontWeight = document.getElementById('gl-cfg-weight').value;
    col.fontSize = document.getElementById('gl-cfg-size').value;
    col.align = document.getElementById('gl-cfg-align').value;
    col.decimals = parseInt(document.getElementById('gl-cfg-decimals').value, 10);
    if (document.getElementById('gl-cfg-thousands')) col.thousandsStyle = document.getElementById('gl-cfg-thousands').value;
    col.numColor = document.getElementById('gl-cfg-num-color').value;

    saveGLColumnSettings();
    closeGLColumnModal();
    if (typeof runReport === 'function') runReport();
    showToast(`تم حفظ تخصيص العمود: ${col.label}`, 'success');
};

window.hideGLColumn = function(colId) {
    const col = activeGLColumnSettings.find(c => c.id === colId);
    if (col) {
        col.hidden = true;
        saveGLColumnSettings();
        if (typeof runReport === 'function') runReport();
        showToast(`تم إخفاء العمود: ${col.label}`, 'info');
    }
};

window.unhideGLColumn = function(colId) {
    const col = activeGLColumnSettings.find(c => c.id === colId);
    if (col) {
        col.hidden = false;
        saveGLColumnSettings();
        if (typeof runReport === 'function') runReport();
        showToast(`تم إظهار العمود: ${col.label}`, 'success');
    }
};

window.moveGLColumn = function(colId, dir) {
    const idx = activeGLColumnSettings.findIndex(c => c.id === colId);
    if (idx < 0) return;
    const newIdx = idx + dir;
    if (newIdx >= 0 && newIdx < activeGLColumnSettings.length) {
        const item = activeGLColumnSettings.splice(idx, 1)[0];
        activeGLColumnSettings.splice(newIdx, 0, item);
        saveGLColumnSettings();
        if (typeof runReport === 'function') runReport();
        showToast('تم تغيير ترتيب العمود', 'info');
    }
};

window.glSelectLedgerRow = function(tr) {
    if (!tr) return;
    const tb = tr.closest('tbody');
    if (tb) tb.querySelectorAll('tr.gl-row-selected').forEach(r => r.classList.remove('gl-row-selected'));
    tr.classList.add('gl-row-selected');
    window._glSelectedRowIdx = tr.getAttribute('data-row-idx') || '';
};
function getAccountName(accVal) {
    if (accVal === 'ALL') return 'جميع الحسابات';
    if (accVal === '-' || !accVal) return '-';
    let name = '';
    const idLower = String(accVal).toLowerCase();
    if (ACCOUNT_NAME_CACHE.has(idLower)) name = ACCOUNT_NAME_CACHE.get(idLower);
    else {
        const cleanId = idLower.replace(/^[a-zA-Z]+\s*[-_:\/]\s*/, '').trim();
        if (ACCOUNT_NAME_CACHE.has(cleanId)) name = ACCOUNT_NAME_CACHE.get(cleanId);
    }
    
    // Hardcoded fallbacks
    if (!name) {
        if (idLower === 'safe-001' || accVal === 'safe-001') name = 'الخزينة الرئيسية';
        else if (idLower === 'bank-001' || accVal === 'bank-001') name = 'البنك الرئيسي';
        else if (idLower === 'bankok' || accVal === 'bankok') name = 'بنكك (Bankak)';
        else if (idLower === 'fawry' || accVal === 'fawry') name = 'فوري (Fawry)';
        else if (idLower === 'o-cash' || accVal === 'o-cash') name = 'أوكاش (O-Cash)';
        else if (idLower === 'other' || accVal === 'other') name = 'أخرى';
        else if (idLower === 'exp-purchases' || accVal === 'exp-purchases') name = 'المشتريات';
        else if (idLower === 'revenue-sales' || accVal === 'revenue-sales') name = 'إيرادات المبيعات';
        else if (idLower === 'cost-purchases' || accVal === 'cost-purchases') name = 'تكلفة المشتريات (مخزون)';
        else if (idLower === 'act-inventory' || accVal === 'act-inventory') name = 'حساب المخزون';
        else if (idLower === 'exp-inventory-adjustments' || accVal === 'exp-inventory-adjustments') name = 'تسويات المخزون';
        else if (idLower === 'discount-permitted' || accVal === 'discount-permitted') name = 'خصم مسموح به';
        else if (idLower === 'discount-received' || accVal === 'discount-received') name = 'خصم مكتسب';
        else if (idLower === 'vat-collected' || accVal === 'vat-collected') name = 'ضريبة مبيعات';
        else if (idLower === 'vat-paid' || accVal === 'vat-paid') name = 'ضريبة مشتريات';
        else if (idLower === 'cheques-receivable' || accVal === 'cheques-receivable') name = 'شيكات برسم التحصيل';
        else name = accVal;
    }
    
    return String(name || '').replace(/^\[\d+\]\s*/, '').replace(/^\d+\s*[-–]\s*/, '').trim();
}

async function prepareLedgerPreviewData() {
    const typedInput = document.getElementById('account-search-input');
    const curSel = ((window.__glSelectedAccountId && window.__glSelectedAccountId !== 'ALL') ? window.__glSelectedAccountId : (document.getElementById('filter-account')?.value || 'ALL')).trim() || 'ALL';
    if (curSel === 'ALL' && !window.__glExplicitAllAccounts && typedInput && typedInput.value && typedInput.value.trim()) {
        if (typeof buildAccountsList === 'function') buildAccountsList();
        const q = typedInput.value.trim();
        const norm = (s) => String(s || '').toLowerCase().replace(/[\u064B-\u065F\u0670\u0640]/g, '').replace(/[أإآٱ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').trim();
        const qNorm = norm(q);
        const m = (ALL_ACCOUNTS || []).find(a => a && a.id !== 'ALL' && (norm(a.name) === qNorm || String(a.statementPin || '') === q || String(a.receiptCodeNum || '') === q))
               || (ALL_ACCOUNTS || []).find(a => a && a.id !== 'ALL' && norm(a.name).includes(qNorm));
        if (m) selectAccount(m.id, m.name, m.icon);
    }
    if (typeof syncLiveMasterAndReceiptsForGL === 'function') {
        if (!Array.isArray(ALL_TXNS) || ALL_TXNS.length === 0) {
            try { await syncLiveMasterAndReceiptsForGL(false); } catch (e) {}
        } else {
            syncLiveMasterAndReceiptsForGL(false).catch(() => {});
        }
    }
    if (typeof runReport === 'function') {
        runReport();
    }

    let sourceTxns = currentTxns || [];

    const parseTimeTo24h = (timeStr) => {
        if (!timeStr) return '00:00:00';
        timeStr = String(timeStr).trim();
        let isPM = /pm|مساء/i.test(timeStr);
        let isAM = /am|صباحا|صباحاً/i.test(timeStr);
        let clean = timeStr.replace(/[^0-9:]/g, '');
        let parts = clean.split(':').map(p => parseInt(p, 10) || 0);
        let h = parts[0] || 0, m = parts[1] || 0, s = parts[2] || 0;
        if (isPM && h < 12) h += 12;
        if (isAM && h === 12) h = 0;
        return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
    };

    // Clone and sort chronologically (Oldest first, opening balance always first) for Ledger Preview & Print
    let previewTxns = sourceTxns.slice().sort((a, b) => {
        if (a && a.isOpening && !(b && b.isOpening)) return -1;
        if (!(a && a.isOpening) && b && b.isOpening) return 1;
        const da = ((a && a.date) || '') + ' ' + parseTimeTo24h(a && a.time);
        const db = ((b && b.date) || '') + ' ' + parseTimeTo24h(b && b.time);
        let cmp = da.localeCompare(db);
        if (cmp === 0) {
            cmp = String((a && a.ref) || '').localeCompare(String((b && b.ref) || ''), undefined, { numeric: true });
        }
        return cmp;
    });

    // Calculate Running Cumulative Balance for each transaction
    let runningBalance = 0;
    let runningBalanceFc = 0;
    
    // Check if we are filtering by a specific account (assuming filterAccount is in scope or we can check the DOM)
    const accFilter = ((window.__glSelectedAccountId && window.__glSelectedAccountId !== 'ALL') ? window.__glSelectedAccountId : (document.getElementById('filter-account') && document.getElementById('filter-account').value ? document.getElementById('filter-account').value : 'ALL')).trim() || 'ALL';

    previewTxns = previewTxns.map(t => {
        const dr = parseFloat(t.debit || t.dr || 0);
        const cr = parseFloat(t.credit || t.cr || 0);
        const drF = parseFloat(t.debitForeign || t.dr_foreign || 0);
        const crF = parseFloat(t.creditForeign || t.cr_foreign || 0);
        
        const prevSysRate = (typeof ledgerExchangeRate !== 'undefined' && ledgerExchangeRate >= 500) ? ledgerExchangeRate : ((typeof window.getExchangeRateForCurrency === 'function' && parseFloat(window.getExchangeRateForCurrency('USD')) >= 500) ? parseFloat(window.getExchangeRateForCurrency('USD')) : 12000);
        if (accFilter !== 'ALL') {
            runningBalance += (dr - cr);
            runningBalanceFc = (t.balanceForeign !== undefined) ? t.balanceForeign : (runningBalanceFc + (drF - crF));
            if (Math.abs(runningBalance) < 0.005) { runningBalance = 0; runningBalanceFc = 0; }
        } else {
            runningBalance = undefined;
            runningBalanceFc = undefined;
        }

        let finalBalanceFc = runningBalanceFc;

        return Object.assign({}, t, {
            debit: dr,
            credit: cr,
            debitForeign: drF,
            creditForeign: crF,
            balance: runningBalance,
            balanceForeign: finalBalanceFc,
            statement: t.statement || t.description || t.desc || t.notes || '-',
            ref: t.ref || t.doc_no || t.voucher_no || t.id || '-',
            counterAccount: getAccountName(t.counterAccount || t.accountName || t.account) || '-',
            typeLabel: t.typeLabel || t.type || '-',
            exchangeRate: t.exchangeRate || 1,
            additionalNote: t.additionalNote || t.notes || t.costCenter || ''
        });
    });

    window.currentTxns = currentTxns;

    const config = {
        filterAccount: ((window.__glSelectedAccountId && window.__glSelectedAccountId !== 'ALL') ? window.__glSelectedAccountId : (document.getElementById('filter-account') && document.getElementById('filter-account').value ? document.getElementById('filter-account').value : 'ALL')).trim() || 'ALL',
        dateMode: typeof currentDateMode !== 'undefined' ? currentDateMode : 'all',
        dateFrom: document.getElementById('filter-date-from') ? document.getElementById('filter-date-from').value : '',
        dateTo: document.getElementById('filter-date-to') ? document.getElementById('filter-date-to').value : '',
        filterCurrency: document.getElementById('filter-currency') ? document.getElementById('filter-currency').value : 'ALL',
        filterType: document.getElementById('filter-type') ? document.getElementById('filter-type').value : 'ALL',
        filterCostCenter: document.getElementById('filter-costcenter') ? document.getElementById('filter-costcenter').value : 'ALL',
        filterPosted: document.getElementById('filter-posted') ? document.getElementById('filter-posted').value : 'ALL',
        filterSmart: document.getElementById('filter-smart') ? document.getElementById('filter-smart').value : '',
        accountName: document.getElementById('chip-name') ? document.getElementById('chip-name').innerText : 'دفتر الأستاذ العام'
    };

    const totals = {
        openingBalance: window.currentOpeningBalance || 0,
        totalDebit: document.getElementById('launcher-total-debit') ? document.getElementById('launcher-total-debit').innerText : '0.00',
        totalCredit: document.getElementById('launcher-total-credit') ? document.getElementById('launcher-total-credit').innerText : '0.00',
        totalBalance: document.getElementById('launcher-total-balance') ? document.getElementById('launcher-total-balance').innerText : '0.00'
    };

    const logoImg = document.getElementById('company-logo');
    if (logoImg && logoImg.src) {
        localStorage.setItem('company_logo_base64', logoImg.src);
    }

    // Expose exact live rows to the preview iframe (same-origin) — immune to stale/failed localStorage writes
    window.__glPreviewTxns = previewTxns;
    try {
        localStorage.setItem('preview_ledger_config', JSON.stringify(config));
        localStorage.setItem('preview_ledger_totals', JSON.stringify(totals));
        // Remove any stale snapshot FIRST so a failed (quota) write can never leave old opening-only data behind
        try { localStorage.removeItem('preview_ledger_data'); } catch (_) {}
        
        if (typeof localforage !== 'undefined') {
            await localforage.setItem('preview_ledger_data', previewTxns);
        }
        
        try {
            localStorage.setItem('preview_ledger_data', JSON.stringify(previewTxns));
        } catch(quotaErr) {
            console.warn('LocalStorage quota limit reached, stored in IndexedDB/localforage:', quotaErr);
        }
    } catch(e) {
        console.error('Storage Error:', e);
    }
}

async function openPreviewDesign() {
    try {
        await prepareLedgerPreviewData();
        const cfg = JSON.parse(localStorage.getItem('preview_ledger_config') || '{}');
        if ((!cfg.filterAccount || cfg.filterAccount === 'ALL') && !window.__glExplicitAllAccounts) {
            if (typeof showToast === 'function') showToast('يرجى اختيار اسم العميل أو الحساب أولاً لعرض كشف حسابه', 'info');
            return;
        }
        window.location.href = `preview-ledger.php?accountId=${encodeURIComponent(cfg.filterAccount || 'ALL')}&accountName=${encodeURIComponent(cfg.accountName || '')}`;
    } catch (e) {
        console.error(e);
        if (typeof window.glShowStandardToast === 'function') window.glShowStandardToast('❌ حدث خطأ غير متوقع: ' + e.message, 'error'); else if (typeof showToast === 'function') showToast('حدث خطأ غير متوقع: ' + e.message, 'error');
    }
}

function renderLedgerPresets() {
    if (document.getElementById('preview-table') || window.location.pathname.includes('preview-')) return;
    const container = document.getElementById('presets-container');
    if (!container) return;
    container.innerHTML = '';

    const PRESETS_STORAGE_KEY = 'ledger_preview_presets_v20';
    let presets = [];
    try { presets = JSON.parse(localStorage.getItem(PRESETS_STORAGE_KEY) || '[]'); } catch(e){}

    const defaultPresets = [
        { name: 'متعدد العملات 1', showInRibbon: true, isLocked: true },
        { name: 'متعدد العملات 2', showInRibbon: true, isLocked: true },
        { name: 'الأجنبي', showInRibbon: true, isLocked: true },
        { name: 'المحلي', showInRibbon: true, isLocked: true },
        { name: 'نمط 1', showInRibbon: true, isLocked: false },
        { name: 'نمط 2', showInRibbon: true, isLocked: false },
        { name: 'نمط 3', showInRibbon: true, isLocked: false },
        { name: 'نمط 4', showInRibbon: true, isLocked: false }
    ];
    const stripIcons = (s) => String(s || '').replace(/[\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}\uFE0F]/gu, '').trim();

    if (!Array.isArray(presets) || presets.length < 8) {
        const merged = defaultPresets.map((dp, idx) => (presets && presets[idx]) ? Object.assign({}, dp, presets[idx]) : dp);
        merged.slice(0, 4).forEach((p, idx) => { p.name = defaultPresets[idx].name; p.isLocked = true; });
        merged.slice(4, 8).forEach((p, idx) => { const cn = stripIcons(p.name); p.name = (!cn || cn.includes('افتراضي')) ? defaultPresets[idx + 4].name : cn; p.isLocked = false; });
        presets = merged;
    } else {
        presets.forEach((p, idx) => {
            p.isLocked = (idx < 4);
            if (idx < 4) p.name = defaultPresets[idx].name;
            else if (idx < 8) { const cn = stripIcons(p.name); p.name = (!cn || cn.includes('افتراضي')) ? defaultPresets[idx].name : cn; }
        });
    }

    presets.slice(0, 8).forEach((p, idx) => {
        if (p.showInRibbon === false) return;
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'royal-calm-btn ' + (idx < 4 ? 'gl-preset-locked-btn' : 'gl-pattern-custom-btn');
        btn.dataset.royalEnhanced = '1';
        const cleanName = stripIcons(p.name || defaultPresets[idx].name) || defaultPresets[idx].name;
        btn.textContent = cleanName;
        btn.title = idx < 4 ? (cleanName + ' — نموذج قياسي مثبت') : ('تخصيص وحفظ ' + cleanName);
        
        btn.onclick = (e) => {
            if (e) e.preventDefault();
            openPresetModal(idx, cleanName, false);
        };
        container.appendChild(btn);
    });
}
window.renderLedgerPresets = renderLedgerPresets;
// ── Auditor Cell Toggle-Check Highlighting (Black BG + Yellow Text, persists on click, toggles off on 2nd click) ──
(function initGlAuditorCellMark() {
    if (window.__glAuditorCellMarkBound) return;
    window.__glAuditorCellMarkBound = true;
    document.addEventListener('click', function(ev) {
        const td = ev.target && ev.target.closest ? ev.target.closest('.pos-grid tbody tr td, #ledger-table tbody tr td, #recent-table tbody tr td') : null;
        if (!td || td.closest('.gl-modal, .modal, .modal-overlay, #md-rightclick-menu')) return;
        if (ev.target.closest('button, a, strong[onclick], input, select, textarea, .resizer')) return;
        window.togglePreviewCellMagnify(td);
    }, false);
})();

async function openPresetModal(presetIndex, presetName, isLocked = false) {
    const _isCarrierFrame = (function(){ try { return !!(window.frameElement && window.frameElement.id === 'elsajana-seamless-carrier'); } catch(_) { return false; } })();
    if (window.self !== window.top && !_isCarrierFrame && typeof window.loadPreset === 'function') {
        window.loadPreset(presetIndex);
        return;
    }
    try {
        await prepareLedgerPreviewData();
    } catch (e) {
        console.error(e);
        if (typeof window.glShowStandardToast === 'function') window.glShowStandardToast('حدث خطأ غير متوقع: ' + e.message, 'error'); else if (typeof showToast === 'function') showToast('حدث خطأ غير متوقع: ' + e.message, 'error');
        return;
    }
    const _chkCfg = JSON.parse(localStorage.getItem('preview_ledger_config') || '{}');
    if ((!_chkCfg.filterAccount || _chkCfg.filterAccount === 'ALL') && !window.__glExplicitAllAccounts) {
        if (typeof showToast === 'function') showToast('يرجى اختيار اسم العميل أو الحساب أولاً لعرض كشف حسابه', 'info');
        return;
    }

    if (!document.getElementById('docked-preset-view-style')) {
        const st = document.createElement('style');
        st.id = 'docked-preset-view-style';
        st.textContent = `
            #preset-preview-modal { position: fixed; top: 0; left: 0; bottom: 0; right: 0; z-index: 99990; background: #f1f5f9; display: flex; flex-direction: column; padding: 0; margin: 0; transition: right 0.28s cubic-bezier(0.4, 0, 0.2, 1); }
            body.has-sidebar #preset-preview-modal, html.has-sidebar #preset-preview-modal { right: var(--sb-collapsed, 62px); }
            html.has-sidebar body.sidebar-open #preset-preview-modal, body.has-sidebar.sidebar-open #preset-preview-modal, html.has-sidebar.sidebar-open #preset-preview-modal { right: var(--sb-expanded, 240px) !important; }
            body.no-sidebar #preset-preview-modal, html.no-sidebar #preset-preview-modal, body.sidebar-hidden #preset-preview-modal, html.sidebar-hidden #preset-preview-modal { right: 0 !important; }
        `;
        document.head.appendChild(st);
        const sbEl = document.querySelector('.global-sidebar, #global-sidebar, aside.sidebar');
        if (sbEl && typeof ResizeObserver !== 'undefined') {
            new ResizeObserver(() => {
                const m = document.getElementById('preset-preview-modal');
                if (m && m.style.display !== 'none') {
                    const r = sbEl.getBoundingClientRect();
                    const visibleW = (r.width > 0 && r.right > 0 && getComputedStyle(sbEl).display !== 'none') ? Math.max(0, window.innerWidth - r.left) : 0;
                    m.style.right = Math.min(visibleW, 320) + 'px';
                }
            }).observe(sbEl);
        }
    }

    let modal = document.getElementById('preset-preview-modal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'preset-preview-modal';
        document.body.appendChild(modal);
    }

    const wasAlreadyOpen = (modal.style.display === 'flex');
    if (!wasAlreadyOpen) {
        try { window.history.pushState({ ledgerPresetModal: true }, ''); } catch (_) {}
    }

    try { sessionStorage.setItem('gl_open_preset_idx', String(presetIndex)); } catch(e){}
    const _accQ = `&accountId=${encodeURIComponent(_chkCfg.filterAccount || 'ALL')}&accountName=${encodeURIComponent(_chkCfg.accountName || '')}`;
    modal.innerHTML = `<iframe id="preset-modal-iframe" src="preview-ledger.php?presetIndex=${presetIndex}&inModal=1${_accQ}&_t=${Date.now()}" style="width: 100%; height: 100%; border: none; flex: 1; background: #fff;"></iframe>`;
    modal.style.display = 'flex';
}
window.openPresetModal = openPresetModal;
window.closeLedgerPresetModal = function(fromPopState) {
    try { sessionStorage.removeItem('gl_open_preset_idx'); } catch (_) {}
    const m = document.getElementById('preset-preview-modal');
    if (m && m.style.display !== 'none') {
        m.style.display = 'none';
        if (!fromPopState && window.history.state && window.history.state.ledgerPresetModal) {
            try { window.history.back(); } catch (_) {}
        }
    }
};
window.addEventListener('popstate', function() {
    const m = document.getElementById('preset-preview-modal');
    if (m && m.style.display !== 'none') window.closeLedgerPresetModal(true);
});
window.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') window.closeLedgerPresetModal(false);
});
window.addEventListener('load', function() {
    const _isCarrierFrame = (function(){ try { return !!(window.frameElement && window.frameElement.id === 'elsajana-seamless-carrier'); } catch(_) { return false; } })();
    if ((window.self !== window.top && !_isCarrierFrame) || window.location.pathname.includes('preview-ledger.php') || !document.getElementById('recent-table')) return;
    try {
        sessionStorage.removeItem('gl_open_preset_idx');
        const urlParams = new URLSearchParams(window.location.search);
        if (!urlParams.get('accountId') && !urlParams.get('partner_id') && !urlParams.get('id') && !urlParams.get('name')) {
            const savedId = sessionStorage.getItem('gl_selected_acc_id');
            const savedName = sessionStorage.getItem('gl_selected_acc_name');
            const savedIcon = sessionStorage.getItem('gl_selected_acc_icon') || '👤';
            if (savedId && savedId !== 'ALL') {
                setTimeout(function() { selectAccount(savedId, savedName || savedId, savedIcon); }, 120);
            }
        }
    } catch(e){}
});

window.shareCurrentLedgerReport = async function(presetIndex = 0, presetName = 'افتراضي') {
    let accountName = document.getElementById('chip-name')?.innerText || '';
    if (!accountName || accountName === 'جميع الحسابات') {
        const inputVal = document.getElementById('account-search-input')?.value || '';
        if (inputVal && !inputVal.includes('Enter')) accountName = inputVal.trim();
    }
    if (!accountName) accountName = 'كشف حساب عام';

    const dateFrom = document.getElementById('filter-date-from')?.value || '';
    const dateTo = document.getElementById('filter-date-to')?.value || '';
    const totalDebit = document.getElementById('launcher-total-debit')?.innerText || '0.00';
    const totalCredit = document.getElementById('launcher-total-credit')?.innerText || '0.00';
    const totalBalance = document.getElementById('launcher-total-balance')?.innerText || '0.00';

    const balNum = parseFloat(String(totalBalance).replace(/,/g, '')) || 0;
    const balType = (balNum > 0) ? 'مدين (عليه)' : ((balNum < 0) ? 'دائن (له)' : 'متزن (0.00)');

    const title = `كشف حساب معتمد - ${accountName}`;
    const shareText = `*كشف حساب معتمد* 📊\n` +
        `*الحساب:* ${accountName}\n` +
        (dateFrom && dateTo ? `*الفترة:* من ${dateFrom} إلى ${dateTo}\n` : '') +
        `• إجمالي المدين: ${totalDebit} SDG\n` +
        `• إجمالي الدائن: ${totalCredit} SDG\n` +
        `• *الرصيد النهائي الحالي:* ${Math.abs(balNum).toLocaleString()} SDG (${balType})\n` +
        `──────────────────\n` +
        `نظام السيطرة للحلول المحاسبية 🏢`;

    const shareUrl = window.location.href.split('?')[0].replace('general-ledger.php', 'preview-ledger.php') + `?presetIndex=${presetIndex || 0}`;

    if (navigator.share) {
        try {
            await navigator.share({
                title: title,
                text: shareText,
                url: shareUrl
            });
            if (typeof showToast === 'function') {
                showToast('✅ تمت مشاركة كشف الحساب بنجاح', 'success');
            }
            return;
        } catch(err) {
            if (err.name === 'AbortError') return;
            console.warn('Navigator share error, falling back:', err);
        }
    }

    if (typeof window.openLedgerWhatsAppModal === 'function') {
        window.openLedgerWhatsAppModal(accountName);
    } else {
        navigator.clipboard.writeText(shareText + '\n' + shareUrl);
        if (typeof showToast === 'function') {
            showToast('✅ تم نسخ كشف الحساب ورابط المعاينة إلى الحافظة', 'success');
        } else {
            if (typeof window.glShowStandardToast === 'function') window.glShowStandardToast('✅ تم نسخ كشف الحساب ورابط المعاينة إلى الحافظة بنجاح', 'success'); else if (typeof showToast === 'function') showToast('✅ تم نسخ كشف الحساب ورابط المعاينة إلى الحافظة', 'success');
        }
    }
};

// Attach event listeners to filters to auto-run
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('preview-table') || window.location.pathname.includes('preview-')) return;
    const inputs = document.querySelectorAll('.filter-input');
    inputs.forEach(inp => {
        inp.addEventListener('change', runReport);
        if (inp.id === 'filter-smart') {
            inp.addEventListener('keyup', runReport);
        }
    });
    
    renderLedgerPresets();

    const token = localStorage.getItem('erp_token') || '';
    const headers = {};
    if (token) headers['Authorization'] = 'Bearer ' + token;
    fetch('api_index.php/report-layout?reportKey=ledger_preview_presets_v20', { headers: headers })
        .then(res => res.json())
        .then(data => {
            if (data && data.success && Array.isArray(data.layout) && data.layout.length > 0) {
                const fixedNames = ['متعدد العملات 1', 'متعدد العملات 2', 'الأجنبي', 'المحلي'];
                data.layout.forEach((p, idx) => {
                    p.isLocked = (idx < 4);
                    if (idx < 4) p.name = fixedNames[idx];
                });
                localStorage.setItem('ledger_preview_presets_v20', JSON.stringify(data.layout));
                renderLedgerPresets();
            }
        })
        .catch(e => {});

    fetch('api_index.php/report-layout?reportKey=gl_column_settings_v5', { headers: headers })
        .then(res => res.json())
        .then(data => {
            if (data && data.success && Array.isArray(data.layout) && data.layout.length > 0) {
                localStorage.setItem('gl_column_settings_v5', JSON.stringify(data.layout));
                activeGLColumnSettings = loadGLColumnSettings();
                if (typeof runReport === 'function') runReport();
            }
        })
        .catch(e => {});

    buildAccountsList();
    runReport();
    setTimeout(() => {
        runReport();
    }, 300);
});

window.addEventListener('storage', function(e) {
    if (e.key === 'ledger_preview_presets_v20' || e.key === 'ledger_preview_presets_v20') {
        if (typeof renderLedgerPresets === 'function') {
            renderLedgerPresets();
        }
    }
});

function initGeneralLedgerResizers() {
    const table = document.getElementById('recent-table');
    if (!table) return;
    const resizers = table.querySelectorAll('.resizer');

    resizers.forEach(resizer => {
        let startX = 0;
        let startWidth = 0;
        let th = null;

        const mouseDownHandler = function(e) {
            e.stopPropagation();
            e.preventDefault();
            th = resizer.closest('th');
            if (!th) return;
            startX = e.clientX;
            const styles = window.getComputedStyle(th);
            startWidth = parseInt(styles.width, 10) || 120;

            const allThs = Array.from(table.querySelectorAll('thead th'));
            allThs.forEach(h => {
                const cw = Math.max(36, Math.round(h.getBoundingClientRect().width));
                h.style.width = cw + 'px'; h.style.minWidth = cw + 'px'; h.style.maxWidth = cw + 'px';
                if (h.draggable) { h.dataset._wasDrag = '1'; h.draggable = false; }
            });
            table.style.tableLayout = 'fixed';
            table.style.width = 'max-content';
            startWidth = Math.max(36, Math.round(th.getBoundingClientRect().width));

            resizer.classList.add('resizing');
            document.body.style.cursor = 'col-resize';
            document.body.style.userSelect = 'none';
            let rafId = 0, lastW = startWidth;

            const mouseMoveHandler = function(ev) {
                const newWidth = Math.max(36, Math.min(900, Math.round(startWidth + (startX - ev.clientX))));
                if (newWidth === lastW) return;
                lastW = newWidth;
                if (!rafId) rafId = requestAnimationFrame(() => {
                    rafId = 0;
                    th.style.width = lastW + 'px';
                    th.style.minWidth = lastW + 'px';
                    th.style.maxWidth = lastW + 'px';
                });
            };

            const mouseUpHandler = function() {
                if (rafId) { cancelAnimationFrame(rafId); rafId = 0; }
                resizer.classList.remove('resizing');
                document.body.style.cursor = '';
                document.body.style.userSelect = '';
                allThs.forEach(h => { if (h.dataset._wasDrag === '1') { h.draggable = true; delete h.dataset._wasDrag; } });
                
                const colId = th.getAttribute('data-col-id');
                if (colId) {
                    const colConfig = activeGLColumnSettings.find(c => c.id === colId);
                    if (colConfig) {
                        colConfig.width = th.style.width;
                        if (typeof saveGLColumnSettings === 'function') saveGLColumnSettings();
                    }
                }

                document.removeEventListener('mousemove', mouseMoveHandler);
                document.removeEventListener('mouseup', mouseUpHandler);
            };

            document.addEventListener('mousemove', mouseMoveHandler);
            document.addEventListener('mouseup', mouseUpHandler);
        };

        const dblClickHandler = function(e) {
            e.stopPropagation();
            th = resizer.closest('th');
            if (!th) return;
            th.style.width = 'auto';
            th.style.minWidth = 'max-content';
            
            const colIndex = Array.from(th.parentElement.children).indexOf(th);
            const rows = document.querySelectorAll('#recent-tbody tr');
            rows.forEach(tr => {
                const cell = tr.children[colIndex];
                if (cell) {
                    cell.style.width = 'auto';
                    cell.style.minWidth = 'max-content';
                }
            });
            
            const colId = th.getAttribute('data-col-id');
            if (colId) {
                const colConfig = activeGLColumnSettings.find(c => c.id === colId);
                if (colConfig) {
                    colConfig.width = 'auto';
                    if (typeof saveGLColumnSettings === 'function') saveGLColumnSettings();
                }
            }
        };

        resizer.removeEventListener('mousedown', resizer._mouseDown);
        resizer.removeEventListener('dblclick', resizer._dblClick);
        resizer._mouseDown = mouseDownHandler;
        resizer._dblClick = dblClickHandler;
        resizer.addEventListener('mousedown', mouseDownHandler);
        resizer.addEventListener('dblclick', dblClickHandler);
    });
}
document.addEventListener('DOMContentLoaded', initGeneralLedgerResizers);

window.glHandleDragStart = function(e) {
    const th = e.target.closest('th');
    if (!th) {
        e.preventDefault();
        return;
    }
    if (e.target.classList && e.target.classList.contains('resizer')) {
        e.preventDefault();
        return;
    }
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', th.getAttribute('data-col-id'));
    setTimeout(() => { th.style.opacity = '0.4'; }, 10);
};

window.glHandleDragEnter = function(e) {
    e.preventDefault();
    const th = e.target.closest('th');
    if (th) {
        th.style.borderLeft = '3px solid #0ea5e9';
    }
};

window.glHandleDragOver = function(e) {
    e.preventDefault();
    e.dataTransfer.dropEffect = 'move';
};

window.glHandleDragLeave = function(e) {
    const th = e.target.closest('th');
    if (th) {
        th.style.borderLeft = '';
    }
};

window.glHandleDrop = function(e) {
    e.preventDefault();
    const draggedColId = e.dataTransfer.getData('text/plain');
    let targetTh = e.target.closest('th');
    if (!targetTh) return;
    
    document.querySelectorAll('#recent-table th').forEach(el => {
        el.style.opacity = '1';
        el.style.borderLeft = '';
    });
    
    const targetColId = targetTh.getAttribute('data-col-id');
    if (draggedColId && targetColId && draggedColId !== targetColId) {
        const arr = typeof activeGLColumnSettings !== 'undefined' ? activeGLColumnSettings : window.activeGLColumnSettings;
        if (!arr) return;

        const fromIdx = arr.findIndex(c => c.id === draggedColId);
        const toIdx = arr.findIndex(c => c.id === targetColId);
        
        if (fromIdx > -1 && toIdx > -1) {
            const movedItem = arr.splice(fromIdx, 1)[0];
            arr.splice(toIdx, 0, movedItem);
            if (typeof saveGLColumnSettings === 'function') saveGLColumnSettings();
            if (typeof runReport === 'function') runReport();
            if (typeof showToast === 'function') showToast('�� ������� �����', 'success');
        }
    }
};

window.glHandleDragEnd = function(e) {
    const th = e.target.closest ? e.target.closest('th') : null;
    if (th) th.style.opacity = '1';
    document.querySelectorAll('#recent-table th').forEach(el => {
        el.style.opacity = '1';
        el.style.borderLeft = '';
    });
};




window.glHandleArrowMove = function(e, colId, dir) {
    e.preventDefault();
    e.stopPropagation();
    
    const arr = typeof activeGLColumnSettings !== 'undefined' ? activeGLColumnSettings : window.activeGLColumnSettings;
    if (!arr) return;

    const idx = arr.findIndex(c => c.id === colId);
    if (idx < 0) return;
    
    const newIdx = idx + dir;
    if (newIdx >= 0 && newIdx < arr.length) {
        const item = arr.splice(idx, 1)[0];
        arr.splice(newIdx, 0, item);
        if (typeof saveGLColumnSettings === 'function') saveGLColumnSettings();
        if (typeof runReport === 'function') runReport();
        if (typeof showToast === 'function') showToast('�� ����� ������', 'info');
    }
};


// ── All Periods Checkbox & Voice Account Search (2027 Clean GL) ──
window._glSavedDates = null;
window.toggleGLAllPeriods = function(checked) {
    const df = document.getElementById('filter-date-from');
    const dt = document.getElementById('filter-date-to');
    if (!df || !dt) return;
    if (checked) {
        window._glSavedDates = { from: df.value, to: dt.value };
        df.value = '1970-01-01';
        dt.value = '2099-12-31';
        df.disabled = true; dt.disabled = true;
        df.style.opacity = '0.45'; dt.style.opacity = '0.45';
    } else {
        const now = new Date();
        const y = now.getFullYear(), m = String(now.getMonth() + 1).padStart(2, '0');
        const lastDay = new Date(y, now.getMonth() + 1, 0).getDate();
        df.value = (window._glSavedDates && window._glSavedDates.from) || `${y}-${m}-01`;
        dt.value = (window._glSavedDates && window._glSavedDates.to) || `${y}-${m}-${String(lastDay).padStart(2, '0')}`;
        df.disabled = false; dt.disabled = false;
        df.style.opacity = '1'; dt.style.opacity = '1';
    }
    if (typeof applyFilters === 'function') applyFilters();
};

window.startGLAccountVoiceSearch = function() {
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    const btn = document.getElementById('gl-voice-mic-btn');
    const input = document.getElementById('account-search-input');
    if (!SR || !input) {
        if (input) input.focus();
        return;
    }
    if (window._glActiveRec) {
        try { window._glActiveRec.stop(); } catch (e) {}
        window._glActiveRec = null;
        if (btn) btn.classList.remove('is-listening');
        return;
    }
    const rec = new SR();
    window._glActiveRec = rec;
    rec.lang = 'ar-SD';
    rec.interimResults = true;
    rec.maxAlternatives = 3;
    if (btn) btn.classList.add('is-listening');
    let finalTxt = '';
    rec.onresult = function(ev) {
        let interim = '';
        for (let i = ev.resultIndex; i < ev.results.length; i++) {
            const tr = ev.results[i][0].transcript || '';
            if (ev.results[i].isFinal) finalTxt += ' ' + tr;
            else interim += tr;
        }
        const raw = (finalTxt || interim).replace(/[.,،؟!]/g, '').trim();
        if (!raw) return;
        const vff = window.MgVoiceFieldFilter;
        const res = vff ? vff.refine(input, raw) : { query: raw, rejected: false, matchedTokens: raw.split(/\s+/) };
        if (res.rejected) return;
        const chip = document.getElementById('selected-chip');
        const wrap = document.getElementById('account-search-wrap');
        if (chip && chip.style.display !== 'none' && typeof clearAccountSearch === 'function') clearAccountSearch();
        if (wrap) wrap.style.display = 'flex';
        input.value = res.query;
        input.focus();
        if (typeof onAccountSearch === 'function') onAccountSearch();
        if (vff && vff.highlight) vff.highlight(input, res.matchedTokens);
    };
    rec.onend = async function() {
        window._glActiveRec = null;
        if (btn) btn.classList.remove('is-listening');
        const spoken = finalTxt.trim();
        const vff = window.MgVoiceFieldFilter;
        if (spoken && vff) {
            let res = vff.refine(input, spoken);
            if ((res.rejected || !res.exactHit) && res.candidates && res.candidates.length) {
                const cloud = await vff.resolveCloud(input, spoken, res.candidates);
                if (cloud && !cloud.rejected) res = cloud;
            }
            if (!res.rejected && res.query) {
                input.value = res.query;
                if (typeof onAccountSearch === 'function') onAccountSearch();
                vff.highlight(input, res.matchedTokens);
            }
        }
    };
    rec.onerror = function(ev) {
        if (ev && ev.error === 'language-not-supported' && rec.lang === 'ar-SD') {
            rec.lang = 'ar-SA';
            try { rec.start(); return; } catch (_) {}
        }
        window._glActiveRec = null;
        if (btn) btn.classList.remove('is-listening');
    };
    rec.start();
};
