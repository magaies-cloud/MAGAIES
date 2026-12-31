function toEasternArabicNumerals(str) {
    const arabicDigits = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
    return String(str).replace(/[0-9]/g, function(d) {
        return arabicDigits[d];
    }).replace(/,/g, '،');
}
// js/preview-ledger.js - General Ledger Pro Studio Edition

const PRESETS_STORAGE_KEY = 'ledger_preview_presets_v20';
const MAX_PRESETS_LIMIT = 8;
let currentData = [];
let filteredData = [];
let currentPresetIndex = 0;
let selectedColIndex = null;
let currentTheme = '';
let currentFont = 'font-ultra';
let currentPaperSize = 'A4';
let currentOrientation = 'landscape';
let showHeaderLogo = true;
let showHeaderInfo = true;
let isLongPressTriggered = false;
let longPressInterval = null;

// Default column definitions with exact field mapping for General Ledger
const baseColumns = [
    { idx: 0, defaultLabel: "التاريخ", field: "date", isNum: false },
    { idx: 1, defaultLabel: "الرقم المرجعي", field: "ref", isNum: false },
    { idx: 2, defaultLabel: "البيان / الوصف", field: "statement", isNum: false },
    { idx: 3, defaultLabel: "الحساب المقابل", field: "counterAccount", isNum: false },
    { idx: 4, defaultLabel: "نوع الحركة", field: "typeLabel", isNum: false },
    { idx: 13, defaultLabel: "رقم التحويلة", field: "transferNo", isNum: false },
    { idx: 15, defaultLabel: "اسم البنك", field: "bankName", isNum: false },
    { idx: 14, defaultLabel: "رقم الشيك", field: "checkNo", isNum: false },
    { idx: 5, defaultLabel: "مدين محلي (لنا)", field: "debit", isNum: true },
    { idx: 6, defaultLabel: "دائن محلي (له)", field: "credit", isNum: true },
    { idx: 7, defaultLabel: "مدين أجنبي (لنا)", field: "debitForeign", isNum: true },
    { idx: 8, defaultLabel: "دائن أجنبي (له)", field: "creditForeign", isNum: true },
    { idx: 9, defaultLabel: "سعر الصرف", field: "exchangeRate", isNum: true },
    { idx: 10, defaultLabel: "الإجمالي المحلي", field: "balance", isNum: true },
    { idx: 11, defaultLabel: "الإجمالي الأجنبي", field: "balanceForeign", isNum: true },
    { idx: 12, defaultLabel: "ملاحظات", field: "additionalNote", isNum: false }
];

function getRawFieldValue(row, field) {
    if (!row) return '';
    if (field === 'date') {
        let rawDate = String(row.date || row.created_at || row.time || '').trim();
        if (rawDate.includes('T')) rawDate = rawDate.split('T')[0];
        if (rawDate.includes(' ')) rawDate = rawDate.split(' ')[0];
        return rawDate;
    }
    if (field === 'ref') return row.ref || row.doc_no || row.voucher_no || row.id || '';
    if (field === 'statement') return row.statement || row.description || row.desc || row.notes || '';
    if (field === 'counterAccount') return row.counterAccount || row.accountName || row.account || '-';
    if (field === 'typeLabel') return row.typeLabel || row.type || '-';
    if (field === 'transferNo') {
        let tr = row.transferNo || row.transfer_no || row.transferNumber || row.transfer_number || row.mobileTransferNo;
        if (!tr && (row.checkNo || row.check_no || row.chequeNo)) {
            return 'شيك رقم ' + (row.checkNo || row.check_no || row.chequeNo);
        }
        return tr || '-';
    }
    if (field === 'bankName') return row.bankName || row.bank_name || '-';
    if (field === 'checkNo') return row.checkNo || row.check_no || row.checkNumber || row.check_number || row.chequeNo || '-';
    
    let debLoc = parseFloat(row.debit || row.dr || 0);
    let credLoc = parseFloat(row.credit || row.cr || 0);
    let exRate = parseFloat(row.exchangeRate || row.exRate || row.rate || 0);
    
    if (field === 'debit') return debLoc;
    if (field === 'credit') return credLoc;
    if (field === 'exchangeRate') return exRate > 0 ? exRate : '-';

    if (field === 'debitForeign') {
        let df = parseFloat(row.debitForeign || row.dr_foreign || 0);
        if ((df === 0 || df === debLoc) && debLoc > 0 && exRate > 1) {
            df = debLoc / exRate;
        }
        return df;
    }

    if (field === 'creditForeign') {
        let cf = parseFloat(row.creditForeign || row.cr_foreign || 0);
        if ((cf === 0 || cf === credLoc) && credLoc > 0 && exRate > 1) {
            cf = credLoc / exRate;
        }
        return cf;
    }

    if (field === 'balance') {
        return parseFloat(row.balance !== undefined ? row.balance : (debLoc - credLoc));
    }

    if (field === 'balanceForeign') {
        let bf = parseFloat(row.balanceForeign !== undefined ? row.balanceForeign : ((row.debitForeign || 0) - (row.creditForeign || 0)));
        if ((bf === 0 || Math.abs(bf) === Math.abs(row.balance || 0)) && row.balance && exRate > 1) {
            bf = row.balance / exRate;
        }
        return bf;
    }

    if (field === 'additionalNote') return row.additionalNote || row.notes || row.costCenter || '';
    return row[field] !== undefined ? row[field] : '';
}

let columnOrder = [0, 1, 2, 3, 4, 13, 15, 14, 5, 6, 7, 8, 9, 10, 11, 12];
let columnConfigs = {};

function loadCompanyHeader() {
    try {
        let cfg = {};
        let user = {};
        try { user = JSON.parse(localStorage.getItem('user') || '{}'); } catch(e){}
        
        if ((!cfg || !cfg.companyName) && window.DB_STORE && window.getTenantKey) {
            const tk = window.getTenantKey('erp_settings_v1');
            if (window.DB_STORE[tk]) {
                try { cfg = typeof window.DB_STORE[tk] === 'string' ? JSON.parse(window.DB_STORE[tk]) : window.DB_STORE[tk]; } catch(e){}
            }
        }
        
        const cName = document.getElementById('hdr-c-name');
        const cReg = document.getElementById('hdr-c-reg');
        const cVat = document.getElementById('hdr-c-vat');
        const cPhone = document.getElementById('hdr-c-phone');
        const cAddr = document.getElementById('hdr-c-addr');
        const cLogo = document.getElementById('company-logo');
        const logoBlock = document.getElementById('company-logo-block');

        const finalName = cfg.companyName || user.company_name || localStorage.getItem('companyName') || '';
        if (cName && finalName) {
            cName.innerText = finalName;
        }
        
        const regVal = cfg.regNumber || user.reg_number;
        if (cReg) {
            if (regVal) {
                cReg.innerText = 'سجل تجاري: ' + regVal;
                cReg.style.display = 'block';
            } else {
                cReg.style.display = 'none';
            }
        }
        
        const taxVal = cfg.taxNumber || user.tax_number || user.vat_number;
        if (cVat) {
            if (taxVal) {
                cVat.innerText = 'الرقم الضريبي: ' + taxVal;
                cVat.style.display = 'block';
            } else {
                cVat.style.display = 'none';
            }
        }

        const phoneVal = cfg.phone || cfg.whatsapp || user.phone;
        if (cPhone) {
            if (phoneVal) {
                cPhone.innerText = 'الهاتف: ' + phoneVal;
                cPhone.style.display = 'block';
            } else {
                cPhone.style.display = 'none';
            }
        }
        
        const addrVal = cfg.address || user.address;
        if (cAddr) {
            if (addrVal) {
                cAddr.innerText = addrVal;
                cAddr.style.display = 'block';
            } else {
                cAddr.style.display = 'none';
            }
        }
        
        const logoUrl = cfg.logoBase64 || localStorage.getItem('company_logo_base64') || user.logo || user.logo_url;
        if (cLogo && logoBlock) {
            if (logoUrl && logoUrl !== 'null' && logoUrl.trim() !== '') {
                cLogo.src = logoUrl;
                cLogo.style.display = 'block';
                logoBlock.style.display = showHeaderLogo ? 'flex' : 'none';
            } else {
                logoBlock.style.display = 'none';
            }
        }
        
        updateSubheaderLabels();
    } catch(e) { console.error('Error loading company header', e); }
}

function updateSubheaderLabels() {
    try {
        let configStr = localStorage.getItem('preview_ledger_config');
        let config = { filterAccount: 'ALL', dateMode: 'all' };
        if (configStr) {
            try { config = JSON.parse(configStr); } catch(e){}
        }

        const _uParams = new URLSearchParams(window.location.search);
        const accVal = _uParams.get('accountId') || config.filterAccount || 'ALL';
        const fromDate = config.dateFrom || '';
        const toDate = config.dateTo || '';
        const currentDateMode = config.dateMode || 'all';

        // 1. Customer / Account Name Label
        const custLbl = document.getElementById('report-customer-name-lbl');
        if (custLbl) {
            if (accVal !== 'ALL') {
                let accName = _uParams.get('accountName') || config.accountName || (typeof getAccountName === 'function' ? getAccountName(accVal) : accVal);
                custLbl.innerText = 'السيد / ' + accName;
            } else {
                custLbl.innerText = 'السيد / جميع الحسابات';
            }
        }

        // 2. Report Date Label
        const dateLbl = document.getElementById('report-date-lbl');
        if (dateLbl) {
            const today = new Date();
            const yyyy = today.getFullYear();
            const mm = String(today.getMonth() + 1).padStart(2, '0');
            const dd = String(today.getDate()).padStart(2, '0');
            dateLbl.innerText = 'تاريخ التقرير: ' + yyyy + '-' + mm + '-' + dd;
        }

        // 3. Period Label
        const periodLbl = document.getElementById('report-period-lbl');
        if (periodLbl) {
            if (currentDateMode !== 'all' && fromDate && toDate) {
                periodLbl.innerText = 'الفترة: من ' + fromDate + ' إلى ' + toDate;
            } else {
                periodLbl.innerText = 'الفترة: كلي (جميع الفترات)';
            }
        }
    } catch(e) {
        console.error('Error updating subheader labels:', e);
    }
}


function calculateLedgerTxns() {
    ALL_TXNS = typeof collectAllTransactions === 'function' ? collectAllTransactions() : [];
    
    let configStr = localStorage.getItem('preview_ledger_config');
    let config = { filterAccount: 'ALL', dateMode: 'all' };
    if (configStr) {
        try { config = JSON.parse(configStr); } catch(e){}
    }

    const _uParamsCalc = new URLSearchParams(window.location.search);
    const accVal = _uParamsCalc.get('accountId') || config.filterAccount || 'ALL';
    const fromDate = config.dateFrom || '';
    const toDate = config.dateTo || '';
    const typeFilter = config.filterType || 'ALL';
    const ccFilter = config.filterCostCenter || 'ALL';
    const curFilter = config.filterCurrency || 'ALL';
    const postedFilter = config.filterPosted || 'ALL';
    const smartSearch = (config.filterSmart || '').trim().toLowerCase();
    const currentDateMode = config.dateMode || 'all';

    let txns = ALL_TXNS;
    let priorTxns = [];
    let currentTxns = [];

    // Account Filter & Opening Balance Resolver
    let opInfo = { intrinsicBal: 0, opDebitLoc: 0, opCreditLoc: 0, opDebitFc: 0, opCreditFc: 0, opBalFc: 0, exchangeRate: 1, currency: 'SDG' };
    
    if (accVal !== 'ALL') {
        const filterPrefix = (String(accVal).match(/^(cust|supp|bank|safe|exp)-/i) || [''])[0].toLowerCase();
        const cleanFilter = String(accVal).replace(/^(cust-|supp-|bank-|safe-|exp-)+/i, '').trim();
        const selectedAccName = ((typeof getAccountName === 'function') ? getAccountName(accVal) : '').trim();
        txns = txns.filter(t => {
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

        // Resolve opening balance from Master Data records (Customers, Suppliers, Banks, Safes, Accounts)
        // Read system USD exchange rate from ALL possible sources
        let systemUsdRate = 1;
        
        // Source 1: getExchangeRateForCurrency (centralized, reads settings + API)
        if (typeof window.getExchangeRateForCurrency === 'function') {
            const r = window.getExchangeRateForCurrency('USD');
            if (r && r > 1) systemUsdRate = parseFloat(r);
        }
        
        // Source 2: ledgerExchangeRate (set by general-ledger.js from settings/API)
        if (systemUsdRate <= 1 && typeof ledgerExchangeRate !== 'undefined' && ledgerExchangeRate > 1) {
            systemUsdRate = ledgerExchangeRate;
        }
        
        // Source 3: window._gemInitialRate (set by app.js on load)
        if (systemUsdRate <= 1 && window._gemInitialRate && parseFloat(window._gemInitialRate) > 1) {
            systemUsdRate = parseFloat(window._gemInitialRate);
        }
        
        // Source 4: erp_settings_v1.rateUSD (manual entry in settings)
        if (systemUsdRate <= 1) {
            try {
                const settings = JSON.parse(localStorage.getItem('erp_settings_v1') || '{}');
                if (settings.rateUSD && parseFloat(settings.rateUSD) > 1) {
                    systemUsdRate = parseFloat(settings.rateUSD);
                }
            } catch(e){}
        }
        
        // Source 5: erp_rate_usd (dedicated localStorage key)
        if (systemUsdRate <= 1) {
            try {
                const dedicated = localStorage.getItem('erp_rate_usd');
                if (dedicated && parseFloat(dedicated) > 1) systemUsdRate = parseFloat(dedicated);
            } catch(e){}
        }
        
        // Source 6: erp_cached_global_rate (cached from subscribers panel)
        if (systemUsdRate <= 1) {
            try {
                const cached = localStorage.getItem('erp_cached_global_rate');
                if (cached && parseFloat(cached) > 1) systemUsdRate = parseFloat(cached);
            } catch(e){}
        }
        
        // Source 7: erp_currency_rates_v1 (currency rates table)
        if (systemUsdRate <= 1) {
            try {
                const rates = JSON.parse(localStorage.getItem('erp_currency_rates_v1') || '{}');
                if (rates['USD'] && parseFloat(rates['USD']) > 1) systemUsdRate = parseFloat(rates['USD']);
            } catch(e){}
        }

        const _readPlMaster = (k) => {
            const getTK = window.getTenantKey || ((x) => x);
            let a = [], b = [];
            try { a = JSON.parse(localStorage.getItem(getTK(k)) || '[]'); } catch(e){}
            try { b = JSON.parse(localStorage.getItem(k) || '[]'); } catch(e){}
            if (!Array.isArray(a)) a = Object.values(a || {});
            if (!Array.isArray(b)) b = Object.values(b || {});
            const m = new Map();
            [...b, ...a].forEach(x => { if (x && (x.id || x.name)) m.set(String(x.id || x.name).trim(), x); });
            return Array.from(m.values()).filter(x => x && !x.deleted && !x.is_deleted);
        };
        let custs = _readPlMaster('erp_customers_v1');
        let sups = _readPlMaster('erp_suppliers_v1');
        let banks = _readPlMaster('erp_banks_v1');
        let safes = _readPlMaster('erp_safes_v1');
        let accounts = _readPlMaster('erp_accounts_v1');
        if (typeof ALL_ACCOUNTS !== 'undefined' && Array.isArray(ALL_ACCOUNTS)) accounts = accounts.concat(ALL_ACCOUNTS);

        const _matchPlRec = (arr) => {
            const cfLow = String(cleanFilter || '').toLowerCase();
            const avLow = String(accVal || '').toLowerCase();
            return (arr || []).find(x => x && (
                String(x.id || '').toLowerCase() === avLow ||
                String(x.id || '').toLowerCase() === cfLow ||
                (cfLow && String(x.id || '').replace(/^(cust-|supp-|bank-|safe-|exp-|sub-|sust-)+/i, '').toLowerCase() === cfLow) ||
                x.name === accVal
            ));
        };
        const matchedSuppPl = (!filterPrefix || filterPrefix === 'supp-') ? _matchPlRec(sups) : null;
        let masterRec = (filterPrefix === 'cust-') ? _matchPlRec(custs)
                     : (filterPrefix === 'supp-') ? matchedSuppPl
                     : (filterPrefix === 'bank-') ? _matchPlRec(banks)
                     : (filterPrefix === 'safe-') ? _matchPlRec(safes)
                     : (filterPrefix === 'exp-')  ? _matchPlRec(accounts)
                     : (_matchPlRec(custs) || matchedSuppPl || _matchPlRec(banks) || _matchPlRec(safes) || _matchPlRec(accounts));
        
        let intrinsicBal = 0;
        let currency = 'SDG';
        let exchangeRate = 0;

        let entityDate = '';
        let exactOpFcSignedPl = null;
        if (masterRec) {
            let rawDate = String(masterRec.date || masterRec.createdAt || masterRec.created_at || masterRec.timestamp || masterRec.addedDate || '').trim();
            if (rawDate.includes('T')) rawDate = rawDate.split('T')[0];
            if (rawDate.includes(' ')) rawDate = rawDate.split(' ')[0];
            entityDate = rawDate;
            currency = String(masterRec.currency || 'SDG').trim().toUpperCase() || 'SDG';
            const isForeignPl = (currency !== 'SDG' && currency !== 'ج.س');
            const savedAccountRate = parseFloat(masterRec.exchangeRate || masterRec.exRate || masterRec.rate || 0);
            if (savedAccountRate > 1) exchangeRate = savedAccountRate;
            const preRatePl = isForeignPl ? (savedAccountRate > 1 ? savedAccountRate : (systemUsdRate > 1 ? systemUsdRate : 1)) : (systemUsdRate > 1 ? systemUsdRate : 1);

            const isV2Pl = (parseInt(masterRec._openingBaseVersion, 10) >= 2) || (masterRec.openingDebitFc !== undefined) || (masterRec.openingCreditFc !== undefined);
            let opDebit = parseFloat(masterRec.openingDebit ?? 0) || 0;
            let opCredit = parseFloat(masterRec.openingCredit ?? 0) || 0;
            const hasRawBalPl = (masterRec.openingBalance !== undefined && masterRec.openingBalance !== null && masterRec.openingBalance !== '') ||
                                (masterRec.opening_balance !== undefined && masterRec.opening_balance !== null && masterRec.opening_balance !== '');
            let rawBal = (masterRec.openingBalance !== undefined && masterRec.openingBalance !== null && masterRec.openingBalance !== '')
                ? (parseFloat(masterRec.openingBalance) || 0)
                : ((masterRec.opening_balance !== undefined && masterRec.opening_balance !== null && masterRec.opening_balance !== '') ? (parseFloat(masterRec.opening_balance) || 0) : 0);
            const isCreditNaturePl = (masterRec === matchedSuppPl) || masterRec.balance_type === 'credit' || masterRec.balanceType === 'credit';
            const hasExplicitZeroOpPl = (masterRec.openingDebit !== undefined || masterRec.openingCredit !== undefined) && opDebit === 0 && opCredit === 0 && masterRec.openingBalanceFc === undefined;

            if (isV2Pl) {
                if (opDebit > 0 || opCredit > 0) intrinsicBal = opDebit - opCredit;
                else if (hasRawBalPl && rawBal !== 0 && !hasExplicitZeroOpPl) intrinsicBal = isCreditNaturePl ? -rawBal : rawBal;
                if (isForeignPl && preRatePl > 1) {
                    if (masterRec.openingDebitFc !== undefined || masterRec.openingCreditFc !== undefined) {
                        exactOpFcSignedPl = (parseFloat(masterRec.openingDebitFc ?? 0) || 0) - (parseFloat(masterRec.openingCreditFc ?? 0) || 0);
                    } else if (masterRec.openingBalanceFc !== undefined && masterRec.openingBalanceFc !== null && masterRec.openingBalanceFc !== '') {
                        const fcR = parseFloat(masterRec.openingBalanceFc) || 0;
                        exactOpFcSignedPl = isCreditNaturePl ? -fcR : fcR;
                    } else {
                        exactOpFcSignedPl = intrinsicBal / preRatePl;
                    }
                }
            } else if (isForeignPl && preRatePl > 1) {
                const hasFcPl = (masterRec.openingBalanceFc !== undefined && masterRec.openingBalanceFc !== null && masterRec.openingBalanceFc !== '');
                const fcRawPl = hasFcPl ? (parseFloat(masterRec.openingBalanceFc) || 0) : 0;
                const hasExplicitDC = (opDebit > 0 || opCredit > 0);
                const rawMatchesFc = hasFcPl && Math.abs(rawBal - (fcRawPl * preRatePl)) <= Math.max(1, Math.abs(rawBal) * 0.01);
                const rawMatchesDc = hasExplicitDC && hasRawBalPl && Math.abs(Math.abs(rawBal) - Math.abs(opDebit - opCredit) * preRatePl) <= Math.max(1, Math.abs(rawBal) * 0.02);
                if (hasExplicitDC && (rawMatchesFc || rawMatchesDc)) {
                    exactOpFcSignedPl = opDebit - opCredit;
                    intrinsicBal = Math.round(exactOpFcSignedPl * preRatePl * 100) / 100;
                } else if (hasFcPl && rawMatchesFc) {
                    intrinsicBal = isCreditNaturePl ? -rawBal : rawBal;
                    exactOpFcSignedPl = isCreditNaturePl ? -fcRawPl : fcRawPl;
                } else if (hasExplicitDC) {
                    intrinsicBal = opDebit - opCredit;
                    exactOpFcSignedPl = intrinsicBal / preRatePl;
                } else if (hasRawBalPl && rawBal !== 0 && !hasExplicitZeroOpPl) {
                    intrinsicBal = isCreditNaturePl ? -rawBal : rawBal;
                    exactOpFcSignedPl = intrinsicBal / preRatePl;
                }
            } else {
                if (opDebit > 0 || opCredit > 0) intrinsicBal = opDebit - opCredit;
                else if (hasRawBalPl && rawBal !== 0 && !hasExplicitZeroOpPl) intrinsicBal = isCreditNaturePl ? -rawBal : rawBal;
            }
        }

        // Resolve final exchange rate based on currency type
        if (currency === 'SDG') {
            // SDG account: always use system USD rate for foreign column
            exchangeRate = systemUsdRate > 1 ? systemUsdRate : 1;
        } else if (!exchangeRate || exchangeRate <= 1) {
            // Foreign currency account without a valid rate
            if (typeof window.getExchangeRateForCurrency === 'function') {
                const specificRate = window.getExchangeRateForCurrency(currency);
                exchangeRate = (specificRate && specificRate > 1) ? parseFloat(specificRate) : (systemUsdRate > 1 ? systemUsdRate : 1);
            } else {
                exchangeRate = systemUsdRate > 1 ? systemUsdRate : 1;
            }
        }

        let opDebitLoc = intrinsicBal > 0 ? intrinsicBal : 0;
        let opCreditLoc = intrinsicBal < 0 ? Math.abs(intrinsicBal) : 0;

        const hasExactFcPl = (currency !== 'SDG' && typeof exactOpFcSignedPl === 'number' && !isNaN(exactOpFcSignedPl));
        let opDebitFc = hasExactFcPl ? (exactOpFcSignedPl > 0 ? exactOpFcSignedPl : 0) : (exchangeRate > 1 ? (opDebitLoc / exchangeRate) : 0);
        let opCreditFc = hasExactFcPl ? (exactOpFcSignedPl < 0 ? Math.abs(exactOpFcSignedPl) : 0) : (exchangeRate > 1 ? (opCreditLoc / exchangeRate) : 0);
        let opBalFc = hasExactFcPl ? exactOpFcSignedPl : (exchangeRate > 1 ? (intrinsicBal / exchangeRate) : 0);

        opInfo = {
            intrinsicBal,
            opDebitLoc,
            opCreditLoc,
            opDebitFc,
            opCreditFc,
            opBalFc,
            exchangeRate,
            currency,
            entityDate
        };
    }

    // Separate based on dates first
    if (currentDateMode === 'all' || !fromDate) {
        currentTxns = [...txns];
    } else {
        priorTxns = txns.filter(t => t.date < fromDate);
        currentTxns = txns.filter(t => t.date >= fromDate && t.date <= toDate);
    }

    // Apply Posted status filter
    if (postedFilter && postedFilter !== 'ALL') {
        const wantPosted = (postedFilter === 'POSTED');
        priorTxns = priorTxns.filter(t => t.isPosted === wantPosted);
        currentTxns = currentTxns.filter(t => t.isPosted === wantPosted);
    }

    if (typeFilter !== 'ALL') {
        currentTxns = currentTxns.filter(t => {
            if (typeFilter === 'sales' && t.type === 'invoice' && t.account !== 'revenue-sales') return true;
            if (typeFilter === 'purchases' && t.type === 'purchase' && t.account !== 'cost-purchases') return true;
            if (typeFilter === 'receipt' && (t.type === 'receipt' || t.type === 'multi-receipt') && t.debit > 0) return true;
            if (typeFilter === 'payment' && (t.type === 'payment' || t.type === 'multi-payment') && t.credit > 0) return true;
            if (typeFilter === 'journal' && t.type === 'jv') return true;
            return false;
        });
    }

    if (ccFilter !== 'ALL') currentTxns = currentTxns.filter(t => t.costCenter === ccFilter);
    if (curFilter === 'LOCAL') currentTxns = currentTxns.filter(t => t.currency === 'SDG');
    else if (curFilter === 'FOREIGN') currentTxns = currentTxns.filter(t => t.currency !== 'SDG');

    if (smartSearch) {
        currentTxns = currentTxns.filter(t => {
            return (t.statement && t.statement.toLowerCase().includes(smartSearch)) ||
                   (t.ref && String(t.ref).toLowerCase().includes(smartSearch)) ||
                   (t.additionalNote && t.additionalNote.toLowerCase().includes(smartSearch));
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

    currentTxns.sort((a, b) => {
        const da = (a.date || '') + ' ' + parseTimeTo24h(a.time);
        const db = (b.date || '') + ' ' + parseTimeTo24h(b.time);
        let cmp = da.localeCompare(db);
        if (cmp === 0) {
            cmp = String(a.ref || '').localeCompare(String(b.ref || ''), undefined, { numeric: true });
        }
        return cmp;
    });

    let runningBal = 0;
    let runningBalFc = 0;

    // Handle Opening Balance
    if (accVal !== 'ALL') {
        let hasOpening = (opInfo.intrinsicBal !== 0);
        let hasPrior = (currentDateMode !== 'all' && priorTxns.length > 0 && fromDate);
        
        let priorSum = 0;
        priorTxns.forEach(t => { priorSum += t.debit; priorSum -= t.credit; });

        let opDate = opInfo.entityDate || (txns.length > 0 ? txns.reduce((min, t) => t.date < min ? t.date : min, txns[0].date) : new Date().toISOString().split('T')[0]);

        if (hasOpening) {
            currentTxns.unshift({
                date: opDate, time: '', ref: 'OPENING', type: 'opening', typeLabel: 'افتتاحي',
                account: accVal, counterAccount: '-', statement: 'رصيد افتتاحي', additionalNote: 'رصيد افتتاحي',
                debit: opInfo.opDebitLoc, 
                credit: opInfo.opCreditLoc, 
                debitForeign: opInfo.opDebitFc, 
                creditForeign: opInfo.opCreditFc, 
                exchangeRate: opInfo.exchangeRate, 
                costCenter: '', 
                currency: opInfo.currency, 
                balance: opInfo.intrinsicBal,
                balanceForeign: opInfo.opBalFc,
                isOpening: true
            });
        }
        
        if (hasPrior && priorSum !== 0) {
            let preDebit = priorSum > 0 ? priorSum : 0;
            let preCredit = priorSum < 0 ? Math.abs(priorSum) : 0;
            let preDebitFc = opInfo.exchangeRate > 0 ? (preDebit / opInfo.exchangeRate) : 0;
            let preCreditFc = opInfo.exchangeRate > 0 ? (preCredit / opInfo.exchangeRate) : 0;
            
            currentTxns.unshift({
                date: fromDate, time: '', ref: 'PRE-PERIOD', type: 'opening', typeLabel: 'افتتاحي',
                account: accVal, counterAccount: '-', statement: 'رصيد ما قبل الفترة', additionalNote: 'رصيد ما قبل الفترة',
                debit: preDebit, credit: preCredit, costCenter: '', 
                debitForeign: preDebitFc, creditForeign: preCreditFc, exchangeRate: opInfo.exchangeRate,
                currency: 'SDG', balance: priorSum, balanceForeign: opInfo.exchangeRate > 0 ? (priorSum / opInfo.exchangeRate) : 0,
                isOpening: true
            });
        }
    }

    currentTxns.forEach(t => {
        t.debit = parseFloat(t.debit || 0);
        t.credit = parseFloat(t.credit || 0);

        const safeRate = (opInfo.exchangeRate && opInfo.exchangeRate >= 500) ? opInfo.exchangeRate : 12000;
        let rate = parseFloat(t.exchangeRate || t.exRate || t.rate || 0);
        if (!rate || rate < 500) rate = safeRate;
        t.exchangeRate = rate;

        let df = parseFloat(t.debitForeign || t.dr_foreign || 0);
        let cf = parseFloat(t.creditForeign || t.cr_foreign || 0);

        if (t.debit > 0 && (df <= 0 || Math.abs(df - t.debit) < 0.01 || (t.debit / df) < 500)) {
            df = t.debit / rate;
        }
        if (t.credit > 0 && (cf <= 0 || Math.abs(cf - t.credit) < 0.01 || (t.credit / cf) < 500)) {
            cf = t.credit / rate;
        }

        t.debitForeign = df;
        t.creditForeign = cf;

        runningBal += (t.debit - t.credit);
        runningBalFc += (t.debitForeign - t.creditForeign);
        if (Math.abs(runningBal) < 0.005) { runningBal = 0; runningBalFc = 0; }
        t.balance = runningBal;
        t.balanceForeign = runningBalFc;
    });

    return currentTxns;
}

document.addEventListener('DOMContentLoaded', async () => {
    loadCompanyHeader();
    if (typeof buildAccountsList === 'function') buildAccountsList();

    window.addEventListener('DBReady', () => {
        loadCompanyHeader();
    });

    const _uInit = new URLSearchParams(window.location.search);
    const _urlAccId = _uInit.get('accountId') || '';
    let _isSpecificAccountCfg = Boolean(_urlAccId && _urlAccId !== 'ALL');
    const rawConfig = localStorage.getItem('preview_ledger_config');
    if (rawConfig) {
        try {
            const cfg = JSON.parse(rawConfig);
            if (cfg.filterAccount && cfg.filterAccount !== 'ALL') _isSpecificAccountCfg = true;
            if (_urlAccId && cfg.filterAccount && cfg.filterAccount !== _urlAccId) {
                localStorage.removeItem('preview_ledger_data');
            }
            if (cfg.accountName) {
                const mainTitle = document.getElementById('report-main-title');
                if (mainTitle) mainTitle.innerText = 'دفتر الأستاذ العام';
            }
        } catch(e){}
    }

    let _hasExplicitLedgerArr = false;
    // 1) Highest priority: exact live rows prepared by the parent General Ledger window (same-origin iframe) — never stale
    let _fromParent = false;
    try {
        if (window.parent && window.parent !== window && Array.isArray(window.parent.__glPreviewTxns)) {
            currentData = JSON.parse(JSON.stringify(window.parent.__glPreviewTxns));
            _hasExplicitLedgerArr = true; _fromParent = true;
        }
    } catch (_) {}
    const rawData = _fromParent ? null : localStorage.getItem('preview_ledger_data');
    if (rawData) {
        try {
            const parsed = JSON.parse(rawData);
            if (Array.isArray(parsed)) { currentData = parsed; _hasExplicitLedgerArr = true; }
        } catch(e) {}
    }
    if ((!_hasExplicitLedgerArr || currentData.length === 0) && typeof calculateLedgerTxns === 'function') {
        try {
            const liveCalculated = calculateLedgerTxns();
            if (Array.isArray(liveCalculated) && (liveCalculated.length > 0 || _isSpecificAccountCfg)) { currentData = liveCalculated; _hasExplicitLedgerArr = true; }
        } catch (e) {}
    }
    if (!_hasExplicitLedgerArr && typeof localforage !== 'undefined') {
        try {
            const lfData = await localforage.getItem('preview_ledger_data');
            if (Array.isArray(lfData)) { currentData = lfData; _hasExplicitLedgerArr = true; }
        } catch(e) {}
    }
    if ((!currentData || currentData.length === 0) && !_isSpecificAccountCfg) {
        if (typeof collectAllTransactions === 'function') {
            currentData = collectAllTransactions();
        }
    }

    filteredData = [...currentData];
    initPresets();

    window.reloadPreviewDataFromStorage = function() {
        try {
            loadCompanyHeader();
            let pRows = null;
            try { if (window.parent && window.parent !== window && Array.isArray(window.parent.__glPreviewTxns)) pRows = JSON.parse(JSON.stringify(window.parent.__glPreviewTxns)); } catch (_) {}
            const rc = JSON.parse(localStorage.getItem('preview_ledger_config') || '{}');
            const isSpec = !!(rc.filterAccount && rc.filterAccount !== 'ALL');
            const rd = pRows || JSON.parse(localStorage.getItem('preview_ledger_data') || 'null');
            if (Array.isArray(rd) && (rd.length > 0 || isSpec)) {
                currentData = rd;
            } else if (typeof calculateLedgerTxns === 'function') {
                currentData = calculateLedgerTxns() || [];
            }
            filteredData = [...currentData];
            if (typeof renderTable === 'function') renderTable();
        } catch (e) {}
    };

    window.refreshPreviewLedgerLive = function() {
        try {
            if (typeof calculateLedgerTxns === 'function') {
                const fresh = calculateLedgerTxns();
                if (Array.isArray(fresh)) {
                    // Never downgrade a complete ledger to a smaller (e.g. opening-only) partial rebuild
                    const curMov = (currentData || []).filter(t => t && !t.isOpening).length;
                    const freshMov = fresh.filter(t => t && !t.isOpening).length;
                    if (freshMov < curMov) return;
                    currentData = fresh;
                    filteredData = [...currentData];
                    if (typeof renderTable === 'function') renderTable();
                }
            }
        } catch (e) {}
    };
    // When this iframe's own DB finishes hydrating from IndexedDB, rebuild with the complete data set
    window.addEventListener('magaiesDataUpdated', () => { setTimeout(() => window.refreshPreviewLedgerLive(), 200); });
    document.addEventListener('DBReady', () => { setTimeout(() => window.refreshPreviewLedgerLive(), 120); });

    if (typeof window.syncLiveMasterAndReceiptsForGL === 'function') {
        window.syncLiveMasterAndReceiptsForGL(false).then(() => {
            window.refreshPreviewLedgerLive();
        }).catch(() => {});
    }

    const urlParams = new URLSearchParams(window.location.search);
    const presetParam = urlParams.get('presetIndex');
    if (presetParam !== null) {
        const pIdx = parseInt(presetParam, 10);
        if (!isNaN(pIdx) && pIdx >= 0) {
            loadPreset(pIdx);
        } else {
            loadPreset(0);
        }
    } else {
        loadPreset(0);
    }

    // Keep design ribbon and studio panel unlocked and accessible for designing Default 1..6
    const ribbon = document.querySelector('.ribbon');
    if (ribbon) ribbon.style.display = 'flex';
    if (urlParams.get('openStudio') === '1') {
        const panel = document.getElementById('settings-panel');
        if (panel && !panel.classList.contains('show')) {
            panel.classList.add('show');
            if (selectedColIndex === null) selectColumn(6);
        }
    }
    initResetButton();
    initConfirmModal();
});

window.addEventListener('storage', function(e) {
    if (e.key === PRESETS_STORAGE_KEY) {
        renderPresetButtons();
        renderPresetsManagementList();
    }
});

function executePrintWithPermission() {
    let user = {};
    try { user = JSON.parse(localStorage.getItem('user') || '{}'); } catch(e){}
    
    let perms = {};
    if (typeof window.resolveUserPermissions === 'function') {
        perms = window.resolveUserPermissions(user);
    } else {
        perms = user.permissions || {};
    }

    const isAdmin = user.is_admin == 1 || user.role === 'admin' || user.role === 'super_admin' || user.is_super == 1 || user.username === 'admin' || user.role === 'مدير النظام';
    const canPrint = isAdmin || (perms.reports?.print !== false && perms.ledger_report?.print !== false && perms.print !== false);

    if (canPrint) {
        if (typeof window.rawNativePrint === 'function') {
            window.rawNativePrint();
        } else {
            window.print();
        }
    } else {
        alert('⚠️ ليس لديك صلاحية الطباعة المباشرة لهذه الشاشة. يرجى مراجعة إدارة المستخدمين وتخصيصات الصلاحيات.');
    }
}

function filterTableRows(query) {
    const q = (query || '').toLowerCase().trim();
    if (!q) {
        filteredData = [...currentData];
    } else {
        filteredData = currentData.filter(row => {
            const stmt = String(getRawFieldValue(row, 'statement')).toLowerCase();
            const ref = String(getRawFieldValue(row, 'ref')).toLowerCase();
            const counter = String(getRawFieldValue(row, 'counterAccount')).toLowerCase();
            const type = String(getRawFieldValue(row, 'typeLabel')).toLowerCase();
            const transferNo = String(getRawFieldValue(row, 'transferNo')).toLowerCase();
            const checkNo = String(getRawFieldValue(row, 'checkNo')).toLowerCase();
            const note = String(getRawFieldValue(row, 'additionalNote')).toLowerCase();
            return stmt.includes(q) || ref.includes(q) || counter.includes(q) || type.includes(q) || transferNo.includes(q) || checkNo.includes(q) || note.includes(q);
        });
    }
    renderTable();
}

function getDefaultConfigs() {
    let conf = {};
    baseColumns.forEach(c => {
        conf[c.idx] = {
            label: c.defaultLabel,
            visible: true,
            fs: 0.9,
            fontWeight: '',
            fontFamily: 'inherit',
            color: '',
            bgColor: '',
            align: 'center',
            thousandSep: ',',
            decimals: 2,
            showDecSep: true,
            rounding: 'nearest'
        };
    });
    return conf;
}


// ════════════════ TWO-TIER PRESET & FACTORY DEFAULTS ENGINE (LEDGER) ════════════════





const MASTER_DEF1_LOCK_STAMP = 'gl_def1_locked_20261116_v4';
const MASTER_DEF2_LOCK_STAMP = 'gl_def2_locked_20261116_v4';
const MASTER_DEF3_LOCK_STAMP = 'gl_def3_locked_20261114_v3';
const MASTER_DEF4_STAMP = 'gl_def4_init_20261114_v5';
const MASTER_DEF1_ORDER = [0, 12, 1, 2, 3, 4, 13, 15, 14, 5, 6, 10, 9, 7, 8, 11];

function lightenHex3Shades(hex) {
    if (!hex || typeof hex !== 'string' || !hex.startsWith('#') || hex.length < 7) return hex;
    const r = parseInt(hex.slice(1, 3), 16), g = parseInt(hex.slice(3, 5), 16), b = parseInt(hex.slice(5, 7), 16);
    if (isNaN(r) || isNaN(g) || isNaN(b)) return hex;
    const f = 0.65; // 3 shades lighter toward pure white
    return '#' + [r, g, b].map(v => Math.round(v + (255 - v) * f).toString(16).padStart(2, '0')).join('');
}

function getFactoryPreset2LedgerConfigs() {
    const baseSoftMap = { 0: '#e0f2fe', 5: '#dbeafe', 7: '#dbeafe', 6: '#ffe4e6', 8: '#ffe4e6', 9: '#d1fae5', 10: '#fef3c7', 11: '#fef3c7', 12: '#ecfdf5', 13: '#ede9fe' };
    const deepTextMap = { 5: '#1d4ed8', 7: '#1e40af', 6: '#be123c', 8: '#9f1239', 9: '#065f46', 10: '#78350f', 11: '#451a03' };
    return getFactoryPreset1LedgerConfigs().map((c, idx) => ({
        ...c,
        fontWeight: '900',
        color: deepTextMap[idx] || c.color || '#0f172a',
        bgColor: lightenHex3Shades(baseSoftMap[idx] || c.bgColor || '#f1f5f9')
    }));
}

const NO_CLIP_AUTO_FIT_COLS = [0, 5, 6, 7, 8, 9, 10, 11, 13];

function calcAutoFitNumberRem(textStr, baseRem, colWidthPx) {
    const s = String(textStr || '').trim();
    if (!s || s === '-' || s === '0') return baseRem;
    const len = s.length;
    const availPx = (colWidthPx && colWidthPx > 24) ? (colWidthPx - 6) : 0;
    let targetRem = baseRem;
    if (availPx > 0) {
        const estPx = len * (baseRem * 16 * 0.62);
        if (estPx > availPx) targetRem = baseRem * (availPx / estPx);
    } else if (len > 9) {
        targetRem = baseRem * Math.max(0.64, 9.5 / len);
    }
    return Math.max(0.62, Math.min(baseRem, Number(targetRem.toFixed(2))));
}

function getFactoryPreset1LedgerConfigs() {
    return [
        { label: "التاريخ", visible: true, fs: 0.96, headerFs: 0.78, fontWeight: "900", fontFamily: "inherit", color: "", bgColor: "#edfafd", align: "center", thousandSep: ",", decimals: 2, showDecSep: true, rounding: "nearest", width: "7.5%" },
        { label: "الرقم المرجعي", visible: false, fs: 0.9, fontWeight: "", fontFamily: "inherit", color: "", bgColor: "", align: "center", thousandSep: ",", decimals: 2, showDecSep: true, rounding: "nearest" },
        { label: "البيان / الوصف", visible: false, fs: 0.9, fontWeight: "", fontFamily: "inherit", color: "", bgColor: "", align: "center", thousandSep: ",", decimals: 2, showDecSep: true, rounding: "nearest" },
        { label: "الحساب المقابل", visible: false, fs: 0.9, fontWeight: "", fontFamily: "inherit", color: "", bgColor: "", align: "center", thousandSep: ",", decimals: 2, showDecSep: true, rounding: "nearest" },
        { label: "نوع الحركة", visible: false, fs: 0.9, fontWeight: "", fontFamily: "inherit", color: "", bgColor: "", align: "center", thousandSep: ",", decimals: 2, showDecSep: true, rounding: "nearest" },
        { label: "مدين محلي (لنا)", visible: true, fs: 1.02, headerFs: 0.74, fontWeight: "900", fontFamily: "inherit", color: "#0516ff", bgColor: "#f0ffff", align: "center", thousandSep: ",", decimals: 0, showDecSep: true, rounding: "nearest", width: "10%" },
        { label: "دائن محلي (له)", visible: true, fs: 1.02, headerFs: 0.74, fontWeight: "900", fontFamily: "inherit", color: "#fb0404", bgColor: "#fcf2f2", align: "center", thousandSep: ",", decimals: 0, showDecSep: true, rounding: "nearest", width: "10%" },
        { label: "مدين أجنبي (لنا)", visible: true, fs: 1.0, headerFs: 0.74, fontWeight: "", fontFamily: "inherit", color: "#0703fc", bgColor: "#f0ffff", align: "center", thousandSep: ",", decimals: 2, showDecSep: true, rounding: "nearest", width: "9.5%" },
        { label: "دائن أجنبي (له)", visible: true, fs: 1.0, headerFs: 0.74, fontWeight: "", fontFamily: "inherit", color: "#fa0000", bgColor: "#fcf2f2", align: "center", thousandSep: ",", decimals: 2, showDecSep: true, rounding: "nearest", width: "9.5%" },
        { label: "سعر الصرف", visible: true, fs: 0.96, headerFs: 0.74, fontWeight: "", fontFamily: "inherit", color: "", bgColor: "#e0fff1", align: "center", thousandSep: ",", decimals: 2, showDecSep: true, rounding: "nearest", width: "7%" },
        { label: "الإجمالي المحلي", visible: true, fs: 1.05, headerFs: 0.76, fontWeight: "", fontFamily: "inherit", color: "", bgColor: "#fefff0", align: "center", thousandSep: ",", decimals: 0, showDecSep: true, rounding: "nearest", width: "11%" },
        { label: "الإجمالي الأجنبي", visible: true, fs: 1.02, headerFs: 0.76, fontWeight: "", fontFamily: "inherit", color: "", bgColor: "#fefff0", align: "center", thousandSep: ",", decimals: 2, showDecSep: true, rounding: "nearest", width: "11.5%" },
        { label: "ملاحظات", visible: true, fs: 0.78, headerFs: 0.78, fontWeight: "900", fontFamily: "inherit", color: "", bgColor: "#e9fbee", align: "center", thousandSep: ",", decimals: 2, showDecSep: true, rounding: "nearest", width: "13.5%", wrapText: true },
        { label: "رقم التحويلة", visible: true, fs: 0.94, headerFs: 0.76, fontWeight: "900", fontFamily: "inherit", color: "", bgColor: "#fff0ff", align: "center", thousandSep: ",", decimals: 2, showDecSep: true, rounding: "nearest", width: "10.5%" },
        { label: "رقم الشيك", visible: false, fs: 0.9, fontWeight: "", fontFamily: "inherit", color: "", bgColor: "", align: "center", thousandSep: ",", decimals: 2, showDecSep: true, rounding: "nearest" },
        { label: "اسم البنك", visible: false, fs: 0.9, fontWeight: "", fontFamily: "inherit", color: "", bgColor: "", align: "center", thousandSep: ",", decimals: 2, showDecSep: true, rounding: "nearest" }
    ];
}

function getForeignOnlyConfigs() {
    let conf = getFactoryPreset1LedgerConfigs();
    if (conf[5]) conf[5].visible = false;
    if (conf[6]) conf[6].visible = false;
    if (conf[10]) conf[10].visible = false;
    return conf;
}

function getLocalOnlyConfigs() {
    let conf = getFactoryPreset1LedgerConfigs();
    if (conf[7]) conf[7].visible = false;
    if (conf[8]) conf[8].visible = false;
    if (conf[9]) conf[9].visible = false;
    if (conf[11]) conf[11].visible = false;
    return conf;
}

function getFactoryPreset3LedgerConfigs() {
    const conf = getFactoryPreset2LedgerConfigs();
    conf.forEach((c, idx) => { c.fs = (idx === 10 || idx === 11) ? 1.2 : 1.1; });
    [5, 6, 10, 12].forEach(i => { if (conf[i]) conf[i].visible = false; });
    if (conf[0]) conf[0].visible = true;
    return conf;
}

function getFactoryPreset4LedgerConfigs() {
    const conf = getFactoryPreset3LedgerConfigs();
    conf.forEach(c => { c.fs = 1.3; });
    [5, 6].forEach(i => { if (conf[i]) { conf[i].visible = true; conf[i].fs = 1.3; } });
    if (conf[10]) { conf[10].visible = true; conf[10].fs = 1.4; }
    if (conf[0]) { conf[0].visible = true; conf[0].fs = 1.3; conf[0].width = '115px'; }
    if (conf[13]) { conf[13].visible = true; conf[13].fs = 1.3; conf[13].width = '145px'; }
    if (conf[9]) { conf[9].visible = true; conf[9].fs = 1.3; conf[9].width = '95px'; }
    [7, 8, 11, 12, 1, 2, 3, 4, 14, 15].forEach(i => { if (conf[i]) conf[i].visible = false; });
    return conf;
}

const FACTORY_PRESETS_LEDGER = [
    {
        name: 'متعدد العملات 1',
        configs: getFactoryPreset1LedgerConfigs(),
        order: [...MASTER_DEF1_ORDER],
        theme: '',
        font: 'font-newsons',
        paperSize: 'A4',
        orientation: 'landscape',
        margins: 'normal',
        tableWidth: 100,
        rowHeight: 'normal',
        darkMode: false,
        showLogo: true,
        showInfo: true,
        showUser: true,
        userPos: 'bottom-right',
        showDateTime: true,
        showPageNums: true,
        showInRibbon: true,
        isLocked: true,
        _masterLock: MASTER_DEF1_LOCK_STAMP
    },
    {
        name: 'متعدد العملات 2',
        configs: getFactoryPreset2LedgerConfigs(),
        order: [...MASTER_DEF1_ORDER],
        theme: '',
        font: 'font-newsons',
        paperSize: 'A4',
        orientation: 'landscape',
        margins: 'normal',
        tableWidth: 100,
        rowHeight: 'normal',
        darkMode: false,
        showLogo: true,
        showInfo: true,
        showUser: true,
        userPos: 'bottom-right',
        showDateTime: true,
        showPageNums: true,
        showInRibbon: true,
        isLocked: true,
        _masterLock: MASTER_DEF2_LOCK_STAMP
    },
    {
        name: 'الأجنبي',
        configs: getFactoryPreset3LedgerConfigs(),
        order: [...MASTER_DEF1_ORDER],
        theme: '',
        font: 'font-newsons',
        paperSize: 'A4',
        orientation: 'portrait',
        margins: 'normal',
        tableWidth: 100,
        rowHeight: 'normal',
        darkMode: false,
        showLogo: true,
        showInfo: true,
        showUser: true,
        userPos: 'bottom-right',
        showDateTime: true,
        showPageNums: true,
        showInRibbon: true,
        isLocked: true,
        _masterLock: MASTER_DEF3_LOCK_STAMP
    },
    {
        name: 'المحلي',
        configs: getFactoryPreset4LedgerConfigs(),
        order: [0, 13, 9, 5, 6, 10, 12, 1, 2, 3, 4, 15, 14, 7, 8, 11],
        theme: '',
        font: 'font-newsons',
        paperSize: 'A4',
        orientation: 'portrait',
        margins: 'normal',
        tableWidth: 100,
        rowHeight: 'normal',
        darkMode: false,
        showLogo: true,
        showInfo: true,
        showUser: true,
        userPos: 'bottom-right',
        showDateTime: true,
        showPageNums: true,
        showInRibbon: true,
        isLocked: true,
        _initStamp: MASTER_DEF4_STAMP
    },
    {
        name: 'نمط 1',
        configs: getFactoryPreset1LedgerConfigs(),
        order: [...MASTER_DEF1_ORDER],
        theme: '',
        font: 'font-newsons',
        paperSize: 'A4',
        orientation: 'landscape',
        margins: 'normal',
        tableWidth: 100,
        rowHeight: 'normal',
        darkMode: false,
        showLogo: true,
        showInfo: true,
        showUser: true,
        userPos: 'bottom-right',
        showDateTime: true,
        showPageNums: true,
        showInRibbon: true,
        isLocked: false
    },
    {
        name: 'نمط 2',
        configs: getFactoryPreset2LedgerConfigs(),
        order: [...MASTER_DEF1_ORDER],
        theme: '',
        font: 'font-newsons',
        paperSize: 'A4',
        orientation: 'landscape',
        margins: 'normal',
        tableWidth: 100,
        rowHeight: 'normal',
        darkMode: false,
        showLogo: true,
        showInfo: true,
        showUser: true,
        userPos: 'bottom-right',
        showDateTime: true,
        showPageNums: true,
        showInRibbon: true,
        isLocked: false
    },
    {
        name: 'نمط 3',
        configs: getFactoryPreset3LedgerConfigs(),
        order: [...MASTER_DEF1_ORDER],
        theme: '',
        font: 'font-newsons',
        paperSize: 'A4',
        orientation: 'portrait',
        margins: 'normal',
        tableWidth: 100,
        rowHeight: 'normal',
        darkMode: false,
        showLogo: true,
        showInfo: true,
        showUser: true,
        userPos: 'bottom-right',
        showDateTime: true,
        showPageNums: true,
        showInRibbon: true,
        isLocked: false
    },
    {
        name: 'نمط 4',
        configs: getFactoryPreset4LedgerConfigs(),
        order: [0, 13, 9, 5, 6, 10, 12, 1, 2, 3, 4, 15, 14, 7, 8, 11],
        theme: '',
        font: 'font-newsons',
        paperSize: 'A4',
        orientation: 'portrait',
        margins: 'normal',
        tableWidth: 100,
        rowHeight: 'normal',
        darkMode: false,
        showLogo: true,
        showInfo: true,
        showUser: true,
        userPos: 'bottom-right',
        showDateTime: true,
        showPageNums: true,
        showInRibbon: true,
        isLocked: false
    }
];

function enforceMasterPresetsPolicy(list) {
    if (!Array.isArray(list) || list.length === 0) {
        return JSON.parse(JSON.stringify(FACTORY_PRESETS_LEDGER));
    }
    let changed = false;
    // 1. Always lock Default 1 (idx 0) permanently to exact master specification across all companies/devices/browsers
    if (!list[0] || list[0]._masterLock !== MASTER_DEF1_LOCK_STAMP) {
        list[0] = JSON.parse(JSON.stringify(FACTORY_PRESETS_LEDGER[0]));
        changed = true;
    } else {
        list[0].name = 'متعدد العملات 1';
        list[0].configs = getFactoryPreset1LedgerConfigs();
        list[0].order = [...MASTER_DEF1_ORDER];
        list[0].theme = '';
        list[0].font = 'font-newsons';
        list[0].isLocked = true;
    }
    // 2. Always lock Default 2 (idx 1) permanently across all companies/devices/browsers
    if (!list[1] || list[1]._masterLock !== MASTER_DEF2_LOCK_STAMP) {
        list[1] = JSON.parse(JSON.stringify(FACTORY_PRESETS_LEDGER[1]));
        changed = true;
    } else {
        list[1].name = 'متعدد العملات 2';
        list[1].configs = getFactoryPreset2LedgerConfigs();
        list[1].order = [...MASTER_DEF1_ORDER];
        list[1].theme = '';
        list[1].font = 'font-newsons';
        list[1].orientation = 'landscape';
        list[1].tableWidth = 100;
        list[1].isLocked = true;
    }
    // 3. Always lock Default 3 (idx 2) permanently across all companies/devices/browsers
    if (!list[2] || list[2]._masterLock !== MASTER_DEF3_LOCK_STAMP) {
        list[2] = JSON.parse(JSON.stringify(FACTORY_PRESETS_LEDGER[2]));
        changed = true;
    } else {
        list[2].name = 'الأجنبي';
        list[2].configs = getFactoryPreset3LedgerConfigs();
        list[2].order = [...MASTER_DEF1_ORDER];
        list[2].theme = '';
        list[2].font = 'font-newsons';
        list[2].orientation = 'portrait';
        list[2].isLocked = true;
    }
    if (!list[3] || list[3]._initStamp !== MASTER_DEF4_STAMP || !list[3].isLocked) {
        list[3] = JSON.parse(JSON.stringify(FACTORY_PRESETS_LEDGER[3]));
        changed = true;
    } else {
        list[3].name = 'المحلي';
        list[3].configs = getFactoryPreset4LedgerConfigs();
        list[3].order = [...FACTORY_PRESETS_LEDGER[3].order];
        list[3].theme = '';
        list[3].font = 'font-newsons';
        list[3].orientation = 'portrait';
        list[3].isLocked = true;
    }
    for (let i = 4; i < FACTORY_PRESETS_LEDGER.length; i++) {
        if (!list[i] || !Array.isArray(list[i].configs) || !list[i]._patternV2) {
            const keepCustom = list[i] && list[i].isCustomized && Array.isArray(list[i].configs);
            list[i] = keepCustom ? Object.assign({}, FACTORY_PRESETS_LEDGER[i], list[i], { name: FACTORY_PRESETS_LEDGER[i].name, isLocked: false, _patternV2: true }) : Object.assign(JSON.parse(JSON.stringify(FACTORY_PRESETS_LEDGER[i])), { _patternV2: true });
            changed = true;
        }
    }
    list._wasNormalized = changed;
    return list;
}

function getSavedPresets() {
    let raw = localStorage.getItem(PRESETS_STORAGE_KEY);
    if (!raw) return enforceMasterPresetsPolicy([]);
    try {
        let list = JSON.parse(raw);
        if (Array.isArray(list)) {
            if (list.length > MAX_PRESETS_LIMIT) list = list.slice(0, MAX_PRESETS_LIMIT);
            return enforceMasterPresetsPolicy(list);
        }
        return enforceMasterPresetsPolicy([]);
    } catch(e) {
        return enforceMasterPresetsPolicy([]);
    }
}

function savePresets(presets) {
    if (Array.isArray(presets)) {
        if (presets.length > MAX_PRESETS_LIMIT) presets = presets.slice(0, MAX_PRESETS_LIMIT);
        for (let k = 0; k < 4; k++) presets[k] = JSON.parse(JSON.stringify(FACTORY_PRESETS_LEDGER[k]));
        localStorage.setItem(PRESETS_STORAGE_KEY, JSON.stringify(presets));
        syncPresetsToDB(PRESETS_STORAGE_KEY, presets);
    }
}

function syncPresetsToDB(reportKey, presets) {
    if (!Array.isArray(presets)) return;
    try {
        const token = localStorage.getItem('erp_token') || '';
        const headers = { 'Content-Type': 'application/json' };
        if (token) headers['Authorization'] = 'Bearer ' + token;
        fetch('api_index.php/report-layout', {
            method: 'POST',
            headers: headers,
            body: JSON.stringify({ reportKey: reportKey, layout: presets })
        }).catch(err => console.warn('[PresetDBSync] POST failed:', err));
    } catch(e) { console.warn('[PresetDBSync] Error:', e); }
}

function loadPresetsFromDB(reportKey, localKey, onComplete) {
    try {
        const token = localStorage.getItem('erp_token') || '';
        const headers = {};
        if (token) headers['Authorization'] = 'Bearer ' + token;
        fetch('api_index.php/report-layout?reportKey=' + reportKey, { headers })
            .then(res => res.json())
            .then(data => {
                if (data && data.success && Array.isArray(data.layout) && data.layout.length > 0) {
                    localStorage.setItem(localKey, JSON.stringify(data.layout));
                    if (typeof onComplete === 'function') onComplete(data.layout);
                } else {
                    let rawLocal = localStorage.getItem(localKey);
                    if (rawLocal) {
                        try {
                            let localPresets = JSON.parse(rawLocal);
                            if (Array.isArray(localPresets) && localPresets.length > 0) {
                                syncPresetsToDB(reportKey, localPresets);
                            }
                        } catch(e){}
                    }
                }
            })
            .catch(err => console.warn('[PresetDBSync] GET failed:', err));
    } catch(e) { console.warn('[PresetDBSync] Error:', e); }
}

function initPresets() {
    let list = getSavedPresets();
    if (list._wasNormalized) {
        delete list._wasNormalized;
        savePresets(list);
    } else {
        localStorage.setItem(PRESETS_STORAGE_KEY, JSON.stringify(list));
    }
    
    renderPresetButtons();
    renderPresetsManagementList();
    if (list.length > 0) {
        loadPreset(currentPresetIndex || 0);
    }

    loadPresetsFromDB(PRESETS_STORAGE_KEY, PRESETS_STORAGE_KEY, function(dbLayout) {
        if (Array.isArray(dbLayout) && dbLayout.length > 0) {
            const prevJson = localStorage.getItem(PRESETS_STORAGE_KEY);
            dbLayout = enforceMasterPresetsPolicy(dbLayout);
            const needResync = !!dbLayout._wasNormalized;
            delete dbLayout._wasNormalized;
            const nextJson = JSON.stringify(dbLayout);
            localStorage.setItem(PRESETS_STORAGE_KEY, nextJson);
            if (needResync) syncPresetsToDB(PRESETS_STORAGE_KEY, dbLayout);
            if (prevJson !== nextJson) {
                renderPresetButtons();
                renderPresetsManagementList();
                if (typeof currentPresetIndex !== 'undefined') loadPreset(currentPresetIndex);
            }
        }
    });
}

function loadPreset(idx) {
    const presets = getSavedPresets();
    if (!presets || !presets[idx]) return;
    currentPresetIndex = idx;
    try {
        sessionStorage.setItem('gl_open_preset_idx', String(idx));
        const u = new URL(window.location.href);
        u.searchParams.set('presetIndex', String(idx));
        window.history.replaceState(null, '', u.toString());
    } catch (_) {}
    const p = presets[idx];
    const locked = (idx < 4);
    p.isLocked = locked;
    
    applyDesignState(p);
    renderPresetButtons();
    renderPresetsManagementList();
    
    const saveBtn = document.getElementById('mega-save-btn');
    if (saveBtn) saveBtn.style.display = locked ? 'none' : '';
    const panelSaveBtn = document.querySelector('.sr-save-panel-btn');
    if (panelSaveBtn) panelSaveBtn.style.display = locked ? 'none' : '';
}

function applyPreset(idx) {
    loadPreset(idx);
    const presets = getSavedPresets();
    const name = presets[idx] ? presets[idx].name : '';
    if (typeof showToast === 'function') {
        showToast('✨ تم تطبيق القالب [' + name + '] بنجاح!', 'info');
    }
}

function saveCurrentPreset(targetIdx) {
    const idx = (typeof targetIdx === 'number') ? targetIdx : currentPresetIndex;
    if (idx < 4) {
        const lbl = 'افتراضي ' + (idx + 1);
        if (typeof showToast === 'function') showToast('🔒 "' + lbl + '" مثبت نهائياً — خصص واحفظ بحرية في (نمط 1 إلى نمط 4)', 'info');
        loadPreset(idx);
        return;
    }
    const presets = getSavedPresets();
    if (!presets || !presets[idx]) return;
    const p = presets[idx];

    p.configs = JSON.parse(JSON.stringify(columnConfigs));
    p.order = [...columnOrder];
    p.theme = currentTheme;
    p.font = currentFont;
    p.paperSize = window.currentPaperSize || currentPaperSize || 'A4';
    p.orientation = window.currentOrientation || currentOrientation || 'landscape';
    p.margins = window.currentMargins || currentMargins || 'normal';
    p.tableWidth = typeof currentTableWidth !== 'undefined' ? currentTableWidth : 100;
    p.rowHeight = typeof currentRowHeight !== 'undefined' ? currentRowHeight : 'normal';
    p.darkMode = document.body.classList.contains('dark-mode');
    p.showLogo = showHeaderLogo;
    p.showInfo = showHeaderInfo;
    p.isLocked = false;
    
    const uChk = document.getElementById('hdr-show-user-chk');
    const uPos = document.getElementById('meta-user-pos-select');
    const dChk = document.getElementById('hdr-show-datetime-chk');
    const pChk = document.getElementById('hdr-show-pagenums-chk');
    
    p.showUser = uChk ? uChk.checked : true;
    p.userPos = uPos ? uPos.value : 'bottom-right';
    p.showDateTime = dChk ? dChk.checked : true;
    p.showPageNums = pChk ? pChk.checked : true;
    p.updatedAt = new Date().toISOString();
    p.isCustomized = true;

    savePresets(presets);
    renderPresetButtons();
    renderPresetsManagementList();

    // If Default 1 (idx === 0) is saved, also store it as the global custom default reset state
    if (idx === 0) {
        try {
            localStorage.setItem('balances_custom_reset_v1', JSON.stringify(p));
            syncPresetsToDB('balances_custom_reset_v1', [p]);
        } catch(e){}
    }

    try {
        if (window.DB_STORE && window.getTenantKey) {
            const tk = window.getTenantKey(PRESETS_STORAGE_KEY);
            window.DB_STORE[tk] = JSON.stringify(presets);
        }
        if (typeof localforage !== 'undefined') {
            localforage.setItem(PRESETS_STORAGE_KEY, presets);
        }
        if (window.parent && window.parent !== window && typeof window.parent.renderLedgerPresets === 'function') {
            window.parent.renderLedgerPresets();
        }
    } catch(e){}

    if (typeof showToast === 'function') {
        showToast('💾 تم حفظ تصميم "' + p.name + '" وتعميمه كافتراضي لكل الشركات والشاشات والمستخدمين بنجاح!', 'success');
    }
}

function resetPresetToFactory(idx) {
    const factory = FACTORY_PRESETS_LEDGER[idx] || FACTORY_PRESETS_LEDGER[0];
    const presets = getSavedPresets();
    if (!presets || !presets[idx]) return;
    
    presets[idx] = JSON.parse(JSON.stringify(factory));
    presets[idx].isLocked = false;
    savePresets(presets);
    
    if (idx === currentPresetIndex) {
        loadPreset(idx);
    } else {
        renderPresetButtons();
        renderPresetsManagementList();
    }
    if (typeof showToast === 'function') {
        showToast('🏭 تم استرجاع ضبط المصنع الأصلي لـ "' + factory.name + '" بنجاح!', 'info');
    }
}

function resetAllPresetsToFactory() {
    if (!confirm('⚠️ هل أنت متأكد من استرجاع كافة القوالب والتصميمات إلى ضبط المصنع الأصلي للنظام؟')) return;
    const presets = JSON.parse(JSON.stringify(FACTORY_PRESETS_LEDGER));
    presets.forEach(p => { p.isLocked = false; });
    savePresets(presets);
    currentPresetIndex = 0;
    loadPreset(0);
    renderPresetButtons();
    renderPresetsManagementList();
    if (typeof showToast === 'function') {
        showToast('🏭 تم استرجاع كافة القوالب لضبط المصنع الأصلي بنجاح!', 'success');
    }
}

function renderPresetButtons() {
    const container = document.getElementById('presets-container');
    if (!container) return;
    container.innerHTML = '';
    const presets = getSavedPresets();
    
    presets.forEach((p, idx) => {
        if (p.showInRibbon === false) return;
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'preset-btn' + (idx === currentPresetIndex ? ' active' : '');
        const cleanLabel = String(p.name || '').replace(/[\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}\uFE0F]/gu, '').trim();
        btn.textContent = cleanLabel || p.name;
        btn.title = (idx < 4) ? (cleanLabel + ' (قياسي)') : ('تخصيص وحفظ ' + cleanLabel);
        
        btn.onclick = function(e) {
            if (e) e.preventDefault();
            if (idx === currentPresetIndex) return;
            loadPreset(idx);
        };
        container.appendChild(btn);
    });
}

function renderPresetsManagementList() {
    const list = document.getElementById('presets-management-list');
    if (!list) return;
    list.innerHTML = '';
    const presets = getSavedPresets();

    presets.forEach((p, idx) => {
        const card = document.createElement('div');
        const isCurrent = idx === currentPresetIndex;
        card.className = 'sr-preset-card' + (isCurrent ? ' active' : '');
        
        const hasFactory = idx < FACTORY_PRESETS_LEDGER.length;
        const visibleCols = (p.configs ? Object.values(p.configs) : []).filter(c => c && c.visible !== false).length;
        const themeLabel = p.theme ? p.theme.replace('theme-', '') : 'افتراضي';
        const orientLabel = p.orientation === 'portrait' ? 'طولي' : 'عرضي';

        card.innerHTML = `
            <div class="sr-preset-header">
                <span style="font-weight:900; font-size:11.5px; background:${isCurrent ? '#0284c7' : '#64748b'}; color:#fff; padding:1px 5px; border-radius:3px;">${idx + 1}</span>
                <input type="text" class="sr-preset-name-input" value="${p.name}" onchange="renamePreset(${idx}, this.value)" style="font-size:11px; padding:1px 4px;">
                ${isCurrent ? '<span style="color:#0284c7; font-weight:900; font-size:10.5px;">🟢 النشط</span>' : ''}
            </div>
            
            <div class="sr-preset-meta" style="gap:2px; margin:2px 0;">
                <span class="sr-preset-badge" style="font-size:9.5px; padding:1px 4px;">🎨 ${themeLabel}</span>
                <span class="sr-preset-badge" style="font-size:9.5px; padding:1px 4px;">📄 ${p.paperSize || 'A4'} ${orientLabel}</span>
            </div>
            <label style="display:flex; align-items:center; gap:5px; font-size:10.5px; font-weight:800; color:#334155; cursor:pointer; background:#f8fafc; border:1px solid #e2e8f0; border-radius:4px; padding:2px 6px; margin:2px 0;" title="إظهار أو إخفاء هذا الزر من الشريط العلوي">
                <input type="checkbox" ${p.showInRibbon !== false ? 'checked' : ''} onchange="togglePresetRibbonVisibility(${idx}, this.checked)" style="width:13px; height:13px; accent-color:#0284c7; cursor:pointer;">
                <span>👁️ إظهار في الشريط</span>
            </label>

            <div class="sr-preset-actions" style="gap:2px; margin-top:3px; padding-top:3px;">
                <button type="button" class="sr-preset-btn sr-preset-btn-apply" onclick="loadPreset(${idx}); switchStudioTab('cols');" title="تطبيق هذا القالب" style="font-size:10px; padding:2px 4px;">
                    ✨ تطبيق
                </button>
                ${(idx < 4) ? `<span style="font-size:10px; padding:2px 6px; background:#fef3c7; color:#92400e; border:1px solid #f59e0b; border-radius:4px; font-weight:900;">🔒 مثبت نهائياً</span>` : `<button type="button" class="sr-preset-btn sr-preset-btn-save" onclick="saveCurrentPreset(${idx})" title="حفظ التصميم الحالي في هذا القالب وتعميمه للكل" style="font-size:10px; padding:2px 6px; background:#10b981; color:#fff; font-weight:900;">💾 حفظ للكل</button>`}
                ${(idx < 4) ? '' : (hasFactory ? `
                <button type="button" class="sr-preset-btn sr-preset-btn-reset" onclick="resetPresetToFactory(${idx})" title="استرجاع ضبط المصنع الأصلي لهذا القالب" style="font-size:10px; padding:2px 4px;">
                    🔄 مصنع
                </button>` : `
                <button type="button" class="sr-preset-btn sr-preset-btn-del" onclick="deletePreset(${idx})" title="حذف هذا القالب" style="font-size:10px; padding:2px 4px;">
                    🗑️ حذف
                </button>`)}
            </div>
        `;
        list.appendChild(card);
    });
}

function renamePreset(idx, newName) {
    if (idx < 4) return;
    const presets = getSavedPresets();
    if (!presets[idx]) return;
    if (newName && newName.trim()) {
        presets[idx].name = newName.trim();
        savePresets(presets);
        renderPresetButtons();
        renderPresetsManagementList();
    }
}

function deletePreset(idx) {
    const presets = getSavedPresets();
    if (!presets[idx]) return;
    if (confirm('⚠️ هل أنت متأكد من حذف التخصيص "' + presets[idx].name + '"؟')) {
        presets.splice(idx, 1);
        savePresets(presets);
        if (currentPresetIndex >= presets.length) {
            currentPresetIndex = Math.max(0, presets.length - 1);
        }
        renderPresetButtons();
        renderPresetsManagementList();
        if (presets.length > 0) {
            loadPreset(currentPresetIndex);
        }
    }
}

function addNewPresetPrompt() {
    const presets = getSavedPresets();
    if (presets.length >= MAX_PRESETS_LIMIT) {
        alert('⚠️ لقد وصلت إلى الحد الأقصى للتخصيصات (' + MAX_PRESETS_LIMIT + ' تخصيصات كحد أقصى).');
        return;
    }

    const name = prompt("أدخل اسماً للتخصيص الجديد:", "🎨 تصميم " + (presets.length + 1));
    if (name && name.trim()) {
        presets.push({
            name: name.trim(),
            configs: JSON.parse(JSON.stringify(columnConfigs)),
            order: [...columnOrder],
            theme: currentTheme,
            font: currentFont,
            paperSize: window.currentPaperSize || currentPaperSize || 'A4',
            orientation: window.currentOrientation || currentOrientation || 'landscape',
            margins: window.currentMargins || currentMargins || 'normal',
            showLogo: showHeaderLogo,
            showInfo: showHeaderInfo,
            showUser: document.getElementById('hdr-show-user-chk')?.checked ?? true,
            userPos: document.getElementById('meta-user-pos-select')?.value || 'bottom-right',
            showDateTime: document.getElementById('hdr-show-datetime-chk')?.checked ?? true,
            showPageNums: document.getElementById('hdr-show-pagenums-chk')?.checked ?? true,
            showInRibbon: true
        });
        savePresets(presets);
        currentPresetIndex = presets.length - 1;
        renderPresetButtons();
        renderPresetsManagementList();
        loadPreset(currentPresetIndex);
        if (typeof showToast === 'function') showToast('➕ تمت إضافة التخصيص الجديد بنجاح!', 'success');
    }
}

function togglePresetRibbonVisibility(idx, isChecked) {
    const presets = getSavedPresets();
    if (presets[idx]) {
        presets[idx].showInRibbon = isChecked;
        savePresets(presets);
        renderPresetButtons();
        renderPresetsManagementList();
    }
}

window.saveCurrentPreset = saveCurrentPreset;
window.applyPreset = applyPreset;
window.loadPreset = loadPreset;
window.resetPresetToFactory = resetPresetToFactory;
window.resetAllPresetsToFactory = resetAllPresetsToFactory;
window.addNewPresetPrompt = addNewPresetPrompt;
window.renderPresetsManagementList = renderPresetsManagementList;


function toggleSettingsPanel() {
    const p = document.getElementById('settings-panel');
    if (!p) return;
    const isOpening = !p.classList.contains('show');
    if (isOpening) {
        p.classList.add('show');
        if (selectedColIndex === null) selectColumn(6);
    } else {
        p.classList.remove('show');
    }
}

function switchStudioTab(tab) {
    // Support both old IDs (tab-btn-*) and new IDs (sr-tab-*)
    ['cols', 'paper', 'presets'].forEach(function(t) {
        var oldBtn = document.getElementById('tab-btn-' + t);
        var newBtn = document.getElementById('sr-tab-' + t);
        var content = document.getElementById('studio-tab-' + t);
        var isActive = (t === tab);
        if (oldBtn) oldBtn.classList.toggle('active', isActive);
        if (newBtn) newBtn.classList.toggle('active', isActive);
        if (content) content.style.display = isActive ? 'block' : 'none';
    });
    if (tab === 'presets' && typeof renderPresetsManagementList === 'function') {
        renderPresetsManagementList();
    }
}

function toggleDarkMode() {
    document.body.classList.toggle('dark-mode');
}

function setTableTheme(themeName) {
    currentTheme = themeName;
    const tbl = document.getElementById('preview-table');
    const sel = document.getElementById('table-theme-select');
    if (sel) sel.value = themeName || '';
    if (tbl) {
        tbl.classList.remove('theme-gold', 'theme-lightblue', 'theme-slate', 'theme-classic-navy', 'theme-emerald-pro', 'theme-modern-slate', 'theme-luxury-gold', 'theme-luxury-black');
        if (themeName) tbl.classList.add(themeName);
    }
}

function setNumberFont(fontClass) {
    currentFont = fontClass;
    const tbl = document.getElementById('preview-table');
    const select = document.getElementById('num-font-select');
    if (select) select.value = fontClass;
    if (tbl) {
        tbl.classList.remove('font-newsons', 'font-ribot', 'font-firacode', 'font-ultra', 'font-bolt', 'font-jakarta', 'font-roboto', 'font-outfit', 'font-tajawal', 'font-cairo');
        if (fontClass) tbl.classList.add(fontClass);
    }
}

function setPaperSize(size, updateSelect = true) {
    currentPaperSize = size;
    if (typeof applyPaperSimulation === 'function') {
        applyPaperSimulation(size, null, null);
    } else {
        updatePageCss();
    }
}

function setPageOrientation(orient, updateSelect = true) {
    currentOrientation = orient;
    if (typeof applyPaperSimulation === 'function') {
        applyPaperSimulation(null, orient, null);
    } else {
        const wrapper = document.getElementById('print-area-wrapper');
        if (wrapper) {
            wrapper.classList.remove('paper-portrait', 'paper-landscape');
            wrapper.classList.add('paper-' + orient);
        }
        updatePageCss();
    }
}

function updatePageCss() {
    if (typeof applyPaperSimulation === 'function') {
        applyPaperSimulation(currentPaperSize, currentOrientation, currentMargins);
    } else {
        const styleEl = document.getElementById('dynamic-paper-style');
        if (styleEl) {
            styleEl.innerHTML = `@page { size: ${currentPaperSize} ${currentOrientation}; margin: ${typeof currentMargins !== 'undefined' ? currentMargins : '15mm'}; }`;
        }
    }
}

function toggleHeaderElement(type, show) {
    if (type === 'logo') {
        showHeaderLogo = show;
        const logoBlock = document.getElementById('company-logo-block');
        if (logoBlock) logoBlock.style.display = show ? 'flex' : 'none';
    } else if (type === 'info') {
        showHeaderInfo = show;
        const infoBlock = document.getElementById('company-info-block');
        if (infoBlock) infoBlock.style.display = show ? 'block' : 'none';
    }
}

function updateHiddenColumnsDropdown() {
    const select = document.getElementById('restore-hidden-col-select');
    if (!select) return;

    let hiddenCols = [];
    baseColumns.forEach(c => {
        const conf = columnConfigs[c.idx] || getDefaultConfigs()[c.idx];
        const isInOrder = columnOrder.includes(c.idx);
        if (!isInOrder || conf.visible === false) {
            hiddenCols.push({ idx: c.idx, label: conf.label || c.defaultLabel });
        }
    });

    select.innerHTML = `<option value="">👁️ إظهار عمود مخفي (${hiddenCols.length})</option>`;
    hiddenCols.forEach(hc => {
        const opt = document.createElement('option');
        opt.value = hc.idx;
        opt.innerText = '👁️ إظهار: ' + hc.label;
        select.appendChild(opt);
    });
}

function restoreHiddenColumn(idxStr) {
    if (idxStr === '' || idxStr === null) return;
    const idx = parseInt(idxStr);
    
    if (!columnConfigs[idx]) {
        columnConfigs[idx] = getDefaultConfigs()[idx];
    }
    columnConfigs[idx].visible = true;

    if (!columnOrder.includes(idx)) {
        if (idx === 13) {
            const p = columnOrder.indexOf(4);
            if (p !== -1) columnOrder.splice(p + 1, 0, 13);
            else columnOrder.push(13);
        } else if (idx === 15) {
            const p = columnOrder.indexOf(13);
            if (p !== -1) columnOrder.splice(p + 1, 0, 15);
            else columnOrder.push(15);
        } else if (idx === 14) {
            const p = columnOrder.indexOf(15);
            if (p !== -1) columnOrder.splice(p + 1, 0, 14);
            else columnOrder.push(14);
        } else {
            columnOrder.push(idx);
        }
    }
    
    selectColumn(idx);
    renderTable();
    updateHiddenColumnsDropdown();
    populateSelectedColDropdown();
}

function moveSelectedCol(direction) {
    if (selectedColIndex === null) return;
    const pos = columnOrder.indexOf(selectedColIndex);
    if (pos === -1) return;
    
    // Find all visible columns in their current order
    const visibleIndices = columnOrder.filter(idx => {
        const conf = columnConfigs[idx];
        return !conf || conf.visible !== false;
    });
    
    const visiblePos = visibleIndices.indexOf(selectedColIndex);
    if (visiblePos === -1) return; // Selected column is hidden, can't move
    
    const newVisiblePos = visiblePos + direction;
    if (newVisiblePos < 0 || newVisiblePos >= visibleIndices.length) return; // Out of bounds
    
    // The target column index we want to swap with in the entire columnOrder array
    const targetColIndex = visibleIndices[newVisiblePos];
    const targetPos = columnOrder.indexOf(targetColIndex);
    
    if (targetPos === -1) return;
    
    // Swap their positions in the full columnOrder array
    const temp = columnOrder[pos];
    columnOrder[pos] = columnOrder[targetPos];
    columnOrder[targetPos] = temp;
    
    renderTable();
}

function renderTable() {
    if (document.body) document.body.classList.toggle('preset-2-mode', [0, 1, 2, 3].includes(currentPresetIndex));
    updateSubheaderLabels();
    const thead = document.getElementById('preview-thead');
    const tbody = document.getElementById('preview-tbody');
    const tfoot = document.getElementById('preview-tfoot');
    
    // Build Header
    let trHead = document.createElement('tr');
    columnOrder.forEach(idx => {
        const c = baseColumns.find(x => x.idx === idx);
        if (!c) return;
        
        const conf = columnConfigs[idx] || { visible: true, fs: 0.9, label: c.defaultLabel, align: 'center' };
        if (!conf.visible) return;
        
        let th = document.createElement('th');
        th.setAttribute('data-col-idx', idx);
        th.innerHTML = `<div class="no-print" style="position:absolute; top:2px; left:0; right:0; display:flex; justify-content:space-between; padding:0 5px; font-size:10px; opacity:0.55; z-index:10;"><span style="cursor:pointer; padding:2px;" onclick="event.stopPropagation(); window.plHandleArrowMove(event, ${idx}, 1)" title="تحريك لليمين">▶</span><span style="cursor:pointer; padding:2px;" onclick="event.stopPropagation(); window.plHandleArrowMove(event, ${idx}, -1)" title="تحريك لليسار">◀</span></div>` + `<span style="position:relative; top:6px; display:inline-block;">` + (conf.label || c.defaultLabel) + `</span>`;
        
        th.setAttribute("draggable", "true");
        th.style.cursor = "grab";
        th.style.position = "relative";
        th.style.padding = "6px 4px";
        th.style.verticalAlign = "middle";
        const thSpan = th.querySelector('span:last-child');
        if (thSpan) { thSpan.style.top = '0px'; thSpan.style.display = 'block'; thSpan.style.textAlign = 'center'; }
        
        th.ondragstart = function(e) {
            e.dataTransfer.effectAllowed = "move";
            e.dataTransfer.setData("text/plain", idx);
            setTimeout(() => { th.style.opacity = "0.4"; }, 10);
        };
        th.ondragenter = function(e) {
            e.preventDefault();
            th.style.borderLeft = "3px solid #0ea5e9";
        };
        th.ondragover = function(e) {
            e.preventDefault();
            e.dataTransfer.dropEffect = "move";
        };
        th.ondragleave = function(e) {
            th.style.borderLeft = "";
        };
        th.ondrop = function(e) {
            e.preventDefault();
            document.querySelectorAll("#preview-thead th").forEach(el => {
                el.style.opacity = "1";
                el.style.borderLeft = "";
            });
            const draggedIdx = parseInt(e.dataTransfer.getData("text/plain"));
            if (!isNaN(draggedIdx) && draggedIdx !== idx) {
                const fromPos = columnOrder.indexOf(draggedIdx);
                const toPos = columnOrder.indexOf(idx);
                if (fromPos > -1 && toPos > -1) {
                    const movedItem = columnOrder.splice(fromPos, 1)[0];
                    columnOrder.splice(toPos, 0, movedItem);
                    selectedColIndex = draggedIdx;
                    renderTable();
                    renderSettingsPanel();
                    if (typeof showToast === "function") showToast("�� ������� �����", "success");
                }
            }
        };
        th.ondragend = function(e) {
            th.style.opacity = "1";
            document.querySelectorAll("#preview-thead th").forEach(el => {
                el.style.opacity = "1";
                el.style.borderLeft = "";
            });
        };
        if (selectedColIndex === idx) {
            th.classList.add('selected-col');
        }
        
        const hdrTxtLen = String(conf.label || c.defaultLabel || '').trim().length;
        const wParsed = conf.width ? parseInt(conf.width, 10) : 0;
        let hdrFs = conf.headerFs ? Number(conf.headerFs) : (hdrTxtLen >= 14 ? 0.70 : (hdrTxtLen > 11 ? 0.80 : 1.00));
        if (wParsed > 10 && wParsed < 95) {
            hdrFs = Math.max(0.64, Math.min(hdrFs, +(wParsed / Math.max(6.5, hdrTxtLen * 0.85) / 14).toFixed(2)));
        } else if (wParsed >= 135 && !conf.headerFs) {
            hdrFs = 1.08;
        }
        const isPreset2Lighter = (currentPresetIndex === 1);
        const hdrFootGrad = isPreset2Lighter
            ? 'linear-gradient(180deg, #f1f5f9 0%, #dde6f0 100%)'
            : 'linear-gradient(180deg, #cbd5e1 0%, #94a3b8 100%)';
        th.style.setProperty('font-size', hdrFs + 'rem', 'important');
        th.style.setProperty('text-align', 'center', 'important');
        th.style.setProperty('vertical-align', 'middle', 'important');
        th.style.setProperty('background', hdrFootGrad, 'important');
        th.style.setProperty('color', '#000000', 'important');
        th.style.setProperty('border-bottom', '5.5px solid #000000', 'important');
        th.style.fontWeight = '900';
        if (conf.fontFamily && conf.fontFamily !== 'inherit') th.style.fontFamily = conf.fontFamily;
        if (conf.width) {
            const isPct = String(conf.width).includes('%');
            const wNum = parseInt(conf.width, 10);
            th.style.setProperty('width', conf.width, 'important');
            th.style.setProperty('min-width', isPct ? '0px' : conf.width, 'important');
            th.style.setProperty('max-width', conf.width, 'important');
            th.style.overflow = 'hidden';
            th.style.textOverflow = 'ellipsis';
            if (!isPct && !isNaN(wNum)) {
                if (wNum <= 10) {
                    th.style.padding = '0px';
                    th.style.fontSize = '0px';
                    th.style.color = 'transparent';
                } else if (wNum < 45) {
                    th.style.paddingLeft = '2px';
                    th.style.paddingRight = '2px';
                }
            }
        } else {
            th.style.width = '';
            th.style.minWidth = '';
            th.style.maxWidth = '';
        }
        
        if (conf.italic) th.style.fontStyle = 'italic';
        if (conf.underline && conf.strikethrough) th.style.textDecoration = 'underline line-through';
        else if (conf.underline) th.style.textDecoration = 'underline';
        else if (conf.strikethrough) th.style.textDecoration = 'line-through';
        
        if (conf.wrapText) th.style.whiteSpace = 'normal';
        else th.style.whiteSpace = 'nowrap';
        
        if (conf.dir) th.style.direction = conf.dir;
        
        th.onclick = () => selectColumn(idx);
        trHead.appendChild(th);
    });
    thead.innerHTML = '';
    thead.appendChild(trHead);
    
    // Track Column Totals across ALL filteredData (pure memory, zero DOM cost)
    let colTotals = {};
    const numColsMeta = columnOrder.map(idx => baseColumns.find(x => x.idx === idx)).filter(c => c && c.isNum && (!columnConfigs[c.idx] || columnConfigs[c.idx].visible !== false));
    columnOrder.forEach(idx => { colTotals[idx] = 0; });
    filteredData.forEach(row => {
        for (let k = 0; k < numColsMeta.length; k++) {
            const c = numColsMeta[k];
            const v = getRawFieldValue(row, c.field);
            const n = typeof v === 'number' ? v : parseFloat(v);
            if (!isNaN(n)) colTotals[c.idx] += n;
        }
    });

    // 3-Page Rolling Window (pages p, p+1, p+2 => 1..3, 2..4, 3..5)
    const PL_PAGE_SIZE = 50;
    const totalPages = Math.max(1, Math.ceil(filteredData.length / PL_PAGE_SIZE));
    if (!window.__plCurrentPage || window.__plCurrentPage < 1) window.__plCurrentPage = 1;
    if (window.__plCurrentPage > totalPages) window.__plCurrentPage = totalPages;
    const winStartPage = window.__plCurrentPage;
    const winEndPage = Math.min(totalPages, winStartPage + 2);
    const sliceRows = window.__plPrintAll ? filteredData : filteredData.slice((winStartPage - 1) * PL_PAGE_SIZE, winEndPage * PL_PAGE_SIZE);

    // Build Body (Fast DocumentFragment batching)
    tbody.innerHTML = '';
    const bodyFrag = document.createDocumentFragment();
    const isPatternMode = currentPresetIndex >= 4;
    sliceRows.forEach(row => {
        let tr = document.createElement('tr');
        if (row.ref) {
            tr.dataset.ref = row.ref;
            tr.dataset.txnRef = row.ref;
        }
        if (row.type) {
            tr.dataset.type = row.type;
            tr.dataset.txnType = row.type;
        }
        columnOrder.forEach(idx => {
            const c = baseColumns.find(x => x.idx === idx);
            if (!c) return;
            
            const conf = columnConfigs[idx] || { visible: true, fs: 0.9, align: 'center' };
            if (!conf.visible) return;
            
            let td = document.createElement('td');
            td.setAttribute('data-col-idx', idx);
            if (row.ref) td.dataset.txnRef = row.ref;
            if (row.type) td.dataset.txnType = row.type;
            if (c.isNum) td.classList.add('num-cell');
            
            const rawVal = getRawFieldValue(row, c.field);

            td.innerText = c.isNum ? formatCustomNumber(rawVal, conf) : (rawVal || '-');
            if (c.isNum && conf.numFont && conf.numFont !== 'inherit' && conf.numFont !== 'arabic_indic') {
                td.style.fontFamily = conf.numFont;
            }
            if (c.isNum && typeof rawVal === 'number' && rawVal < 0) {
                if (conf.negFormat === 'red' || conf.negFormat === 'paren_red') {
                    td.style.color = '#dc2626';
                }
            }
            
            const unifiedSoftBgMap = { 5: '#e6f2ff', 7: '#e6f2ff', 6: '#ffeef0', 8: '#ffeef0', 9: '#e8fbf0', 10: '#fef7d6', 11: '#fef7d6', 13: '#ede9fe' };
            const validCustomBg = (conf.bgColor && conf.bgColor !== '#ffffff' && conf.bgColor !== '#fcfdff') ? conf.bgColor : '#f1f5f9';
            let rowBg = isPatternMode
                ? (conf.bgColor || unifiedSoftBgMap[idx] || '#ffffff')
                : ((currentPresetIndex === 0) ? (unifiedSoftBgMap[idx] || validCustomBg) : ((conf.bgColor && conf.bgColor !== '#ffffff' && conf.bgColor !== '#fcfdff') ? conf.bgColor : lightenHex3Shades(unifiedSoftBgMap[idx] || '#f1f5f9')));
            const defFs = (idx === 0 || idx === 13) ? 1.16 : ((idx === 10 || idx === 11) ? 1.36 : (idx === 9 ? 1.12 : (c.isNum ? 1.32 : ((idx === 2 || idx === 12) ? 0.78 : 1.16))));
            const oldFsList = [0.80, 0.84, 0.86, 0.9, 0.96, 1.0, 1.02, 1.04, 1.06, 1.08, 1.12, 1.14, 1.20, 1.22, 1.24, 1.28];
            let finalFs = (isPatternMode && conf.fs)
                ? Number(conf.fs)
                : ((idx === 2 || idx === 12) ? ((conf.fs && Number(conf.fs) <= 0.80) ? Number(conf.fs) : 0.78) : ((conf.fs && !oldFsList.includes(Number(conf.fs))) ? Number(conf.fs) : defFs));
            const isAutoFitCol = c.isNum || NO_CLIP_AUTO_FIT_COLS.includes(idx);
            if (isAutoFitCol) {
                td.style.setProperty('padding-left', '0.5mm', 'important');
                td.style.setProperty('padding-right', '0.5mm', 'important');
            } else if (!isPatternMode) {
                const textLen = String(td.innerText || '').trim().length;
                if (idx !== 2 && idx !== 12 && textLen > 11) {
                    finalFs = Math.max(0.84, +(finalFs - Math.min(0.36, (textLen - 11) * 0.035)).toFixed(2));
                }
            }
            td.dataset.baseFs = String(finalFs);
            td.style.setProperty('font-size', finalFs + 'rem', 'important');
            td.style.setProperty('text-align', (!isPatternMode) ? 'center' : (conf.align || 'center'), 'important');
            td.style.setProperty('vertical-align', 'middle', 'important');
            td.style.setProperty('font-weight', (isPatternMode && conf.fontWeight) ? String(conf.fontWeight) : ((idx === 2 || idx === 12) ? '700' : '900'), 'important');
            if (idx === 2 || idx === 12) { td.style.setProperty('letter-spacing', '-0.45px', 'important'); td.style.setProperty('word-spacing', '-1.5px', 'important'); td.style.setProperty('line-height', '1.14', 'important'); }
            if (conf.fontFamily && conf.fontFamily !== 'inherit') td.style.setProperty('font-family', conf.fontFamily, 'important');
            const cellColor = (isPatternMode && conf.color) ? conf.color : ((c.isNum && typeof rawVal === 'number' && rawVal < 0 && (conf.negFormat === 'red' || conf.negFormat === 'paren_red')) ? '#dc2626' : '#000000');
            td.style.setProperty('color', cellColor, 'important');
            td.style.setProperty('background-color', rowBg, 'important');
        if (conf.width) {
            const isPct = String(conf.width).includes('%');
            const wNum = parseInt(conf.width, 10);
            td.style.setProperty('width', conf.width, 'important');
            td.style.setProperty('min-width', isPct ? '0px' : conf.width, 'important');
            td.style.setProperty('max-width', conf.width, 'important');
            td.style.overflow = 'hidden';
            if (!isAutoFitCol) td.style.textOverflow = 'ellipsis';
            if (!isPct && !isNaN(wNum)) {
                if (wNum <= 10) {
                    td.style.padding = '0px';
                    td.style.fontSize = '0px';
                    td.style.color = 'transparent';
                } else if (wNum < 45) {
                    td.style.paddingLeft = '2px';
                    td.style.paddingRight = '2px';
                }
            }
        } else {
            td.style.width = '';
            td.style.minWidth = '';
            td.style.maxWidth = '';
        }
            
            if (conf.italic) td.style.fontStyle = 'italic';
            if (conf.underline && conf.strikethrough) td.style.textDecoration = 'underline line-through';
            else if (conf.underline) td.style.textDecoration = 'underline';
            else if (conf.strikethrough) td.style.textDecoration = 'line-through';
            
            if (conf.wrapText) td.style.whiteSpace = 'normal';
            else td.style.whiteSpace = 'nowrap';
            
            if (conf.dir) td.style.direction = conf.dir;
            
            // Auditor Review Cell Lock (Black BG + Vivid Yellow Text until clicked again)
            window.__plAuditChecked = window.__plAuditChecked || new Set();
            const auditRowKey = String((typeof row !== 'undefined' && row) ? (row.id || row.ref || (row.date + '_' + row.desc)) : '') + '|' + idx;
            td.dataset.auditKey = auditRowKey;
            td.style.cursor = 'pointer';
            const applyPlAudit = (cell, on) => {
                if (on) {
                    if (!cell.dataset.auditOrigSaved) {
                        cell.dataset.auditOrigBg = cell.style.getPropertyValue('background-color') || '';
                        cell.dataset.auditOrigBgPri = cell.style.getPropertyPriority('background-color') || '';
                        cell.dataset.auditOrigColor = cell.style.getPropertyValue('color') || '';
                        cell.dataset.auditOrigColorPri = cell.style.getPropertyPriority('color') || '';
                        cell.dataset.auditOrigSaved = '1';
                    }
                    cell.classList.add('auditor-cell-checked');
                    cell.classList.remove('num-magnified');
                    cell.style.setProperty('background', '#000000', 'important');
                    cell.style.setProperty('background-color', '#000000', 'important');
                    cell.style.setProperty('color', '#facc15', 'important');
                    cell.style.setProperty('-webkit-text-fill-color', '#facc15', 'important');
                    cell.style.setProperty('box-shadow', 'inset 0 0 0 1.5px #facc15', 'important');
                } else {
                    cell.classList.remove('auditor-cell-checked', 'num-magnified');
                    cell.style.removeProperty('background');
                    cell.style.removeProperty('-webkit-text-fill-color');
                    cell.style.removeProperty('box-shadow');
                    if (cell.dataset.auditOrigBg) cell.style.setProperty('background-color', cell.dataset.auditOrigBg, cell.dataset.auditOrigBgPri || '');
                    else cell.style.removeProperty('background-color');
                    if (cell.dataset.auditOrigColor) cell.style.setProperty('color', cell.dataset.auditOrigColor, cell.dataset.auditOrigColorPri || '');
                    else cell.style.removeProperty('color');
                }
            };
            if (window.__plAuditChecked.has(auditRowKey)) applyPlAudit(td, true);
            td.addEventListener('click', function(e) {
                if (e.target.closest('a, button, input, select')) return;
                e.stopPropagation();
                const isOn = this.classList.contains('auditor-cell-checked');
                if (isOn) { window.__plAuditChecked.delete(auditRowKey); applyPlAudit(this, false); }
                else { window.__plAuditChecked.add(auditRowKey); applyPlAudit(this, true); }
            });
            
            tr.appendChild(td);
        });
        bodyFrag.appendChild(tr);
    });
    tbody.appendChild(bodyFrag);

    // Build Summary Footer Row (tfoot)
    if (tfoot) {
        tfoot.innerHTML = '';
        let trFoot = document.createElement('tr');
        let firstVisible = true;

        columnOrder.forEach(idx => {
            const c = baseColumns.find(x => x.idx === idx);
            if (!c) return;
            
            const conf = columnConfigs[idx] || { visible: true, fs: 0.9, align: 'center' };
            if (!conf.visible) return;
            
            let td = document.createElement('td');
            td.setAttribute('data-col-idx', idx);
            const footGrad = (currentPresetIndex === 1)
                ? 'linear-gradient(180deg, #f1f5f9 0%, #dde6f0 100%)'
                : 'linear-gradient(180deg, #cbd5e1 0%, #94a3b8 100%)';
            td.style.setProperty('background', footGrad, 'important');
            td.style.setProperty('color', '#000000', 'important');
            td.style.setProperty('border-top', '5.5px solid #000000', 'important');
            td.style.fontSize = (conf.fs || 1.18) + 'rem';
            if (conf.width) {
                const isPctFoot = String(conf.width).includes('%');
                td.style.setProperty('width', conf.width, 'important');
                td.style.setProperty('min-width', isPctFoot ? '0px' : conf.width, 'important');
                td.style.setProperty('max-width', conf.width, 'important');
                td.style.overflow = 'hidden';
            }
            td.style.textAlign = conf.align || 'center';
            td.style.fontWeight = '900';
            if (conf.fontFamily && conf.fontFamily !== 'inherit') td.style.fontFamily = conf.fontFamily;
            
            if (conf.italic) td.style.fontStyle = 'italic';
            if (conf.underline && conf.strikethrough) td.style.textDecoration = 'underline line-through';
            else if (conf.underline) td.style.textDecoration = 'underline';
            else if (conf.strikethrough) td.style.textDecoration = 'line-through';
            
            if (conf.wrapText) td.style.whiteSpace = 'normal';
            else td.style.whiteSpace = 'nowrap';
            
            if (conf.dir) td.style.direction = conf.dir;

            if (firstVisible) {
                td.innerText = 'الإجمالي (' + filteredData.length + ')';
                td.style.fontWeight = '900';
                td.style.fontSize = '0.78rem';
                td.style.padding = '4px 3px';
                firstVisible = false;
            } else if (c.isNum) {
                td.classList.add('num-cell');
                let footerVal = colTotals[idx];
                if (c.field === 'exchangeRate') {
                    footerVal = filteredData.length > 0 ? (footerVal / filteredData.length) : 0;
                } else if (c.field === 'balance') {
                    footerVal = filteredData.length > 0 ? parseFloat(getRawFieldValue(filteredData[filteredData.length - 1], 'balance') || 0) : 0;
                } else if (c.field === 'balanceForeign') {
                    footerVal = filteredData.length > 0 ? parseFloat(getRawFieldValue(filteredData[filteredData.length - 1], 'balanceForeign') || 0) : 0;
                }
                td.innerText = formatCustomNumber(footerVal, conf);
                const footBaseFs = (c.field === 'exchangeRate') ? 1.12 : ((conf.fs && Number(conf.fs) > 1.0) ? Number(conf.fs) : 1.32);
                td.dataset.baseFs = String(footBaseFs);
                td.style.setProperty('font-size', footBaseFs + 'rem', 'important');
                td.style.setProperty('padding-left', '0.5mm', 'important');
                td.style.setProperty('padding-right', '0.5mm', 'important');
                td.style.fontWeight = '900';
            } else {
                td.innerText = '-';
            }
            trFoot.appendChild(td);
        });
        tfoot.appendChild(trFoot);
    }

    if (typeof updateHiddenColumnsDropdown === 'function') {
        updateHiddenColumnsDropdown();
    }

    // Render 3-page rolling window navigation bar (.no-print)
    let pager = document.getElementById('pl-rolling-pager');
    if (totalPages > 3 && tbody.parentElement && tbody.parentElement.parentElement) {
        if (!pager) {
            pager = document.createElement('div');
            pager.id = 'pl-rolling-pager';
            pager.className = 'no-print';
            pager.style.cssText = 'display:flex;align-items:center;justify-content:center;gap:10px;padding:6px 12px;margin:6px 0;background:#f1f5f9;border:1.5px solid #94a3b8;border-radius:8px;font-weight:900;font-size:13px;color:#0f172a;direction:rtl;';
            tbody.parentElement.parentElement.insertBefore(pager, tbody.parentElement);
        }
        pager.style.display = 'flex';
        pager.innerHTML = `<button type="button" onclick="window.__plStepPage(-1)" ${winStartPage<=1?'disabled':''} style="padding:3px 10px;border-radius:6px;border:1px solid #64748b;background:#fff;font-weight:900;cursor:pointer;">▶ السابق</button>`
            + `<span>نافذة التصفح السريع: الصفحات <b>${winStartPage} – ${winEndPage}</b> من <b>${totalPages}</b> (إجمالي السجلات: ${filteredData.length})</span>`
            + `<button type="button" onclick="window.__plStepPage(1)" ${winEndPage>=totalPages?'disabled':''} style="padding:3px 10px;border-radius:6px;border:1px solid #64748b;background:#fff;font-weight:900;cursor:pointer;">التالي ◀</button>`
            + `<button type="button" onclick="window.__plPrintAll=!window.__plPrintAll;renderTable();" style="padding:3px 10px;border-radius:6px;border:1px solid #0284c7;background:${window.__plPrintAll?'#0284c7':'#fff'};color:${window.__plPrintAll?'#fff':'#0284c7'};font-weight:900;cursor:pointer;">${window.__plPrintAll?'العودة لـ 3 صفحات':'عرض الكل'}</button>`;
    } else if (pager) {
        pager.style.display = 'none';
    }

    const runAutoFitPass = () => {
        const ctx = (window.__plFitCanvas || (window.__plFitCanvas = document.createElement('canvas'))).getContext('2d');
        const cells = document.querySelectorAll('#preview-tbody td:not([data-col-idx="2"]):not([data-col-idx="12"]), #preview-tfoot td:not([data-col-idx="2"]):not([data-col-idx="12"])');
        const updates = [];
        cells.forEach(cell => {
            const txt = (cell.innerText || '').trim();
            if (!txt || txt === '-') return;
            const cw = cell.clientWidth;
            if (!cw || cw < 12) return;
            const baseRem = parseFloat(cell.dataset.baseFs || '');
            if (baseRem > 0) cell.style.setProperty('font-size', baseRem + 'rem', 'important');
            const cs = window.getComputedStyle(cell);
            const compPx = parseFloat(cs.fontSize) || 18;
            ctx.font = `${cs.fontWeight || '900'} ${compPx}px ${cs.fontFamily || 'monospace'}`;
            const textW = ctx.measureText(txt).width;
            const availW = Math.max(16, cw - 5);
            let targetPx = compPx;
            if (textW > availW) targetPx = Math.max(6.5, +(compPx * (availW / textW) * 0.94).toFixed(2));
            if (targetPx < compPx) updates.push([cell, targetPx]);
        });
        for (let i = 0; i < updates.length; i++) updates[i][0].style.setProperty('font-size', updates[i][1] + 'px', 'important');
        // Second DOM-verified pass: guarantee zero horizontal clipping (especially exchangeRate col 9)
        cells.forEach(cell => {
            const txt = (cell.innerText || '').trim();
            if (!txt || txt === '-' || !cell.clientWidth) return;
            const sw = cell.scrollWidth, cw = cell.clientWidth;
            if (sw > cw + 0.5) {
                const curPx = parseFloat(window.getComputedStyle(cell).fontSize) || 14;
                let nextPx = Math.max(6.5, +(curPx * ((cw - 2) / sw) * 0.96).toFixed(2));
                cell.style.setProperty('font-size', nextPx + 'px', 'important');
                let guard = 0;
                while (cell.scrollWidth > cell.clientWidth + 0.5 && nextPx > 6.5 && guard < 6) {
                    nextPx = Math.max(6.5, +(nextPx * 0.92).toFixed(2));
                    cell.style.setProperty('font-size', nextPx + 'px', 'important');
                    guard++;
                }
            }
        });
    };
    window.__plRunAutoFitPass = runAutoFitPass;
    requestAnimationFrame(() => {
        runAutoFitPass();
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(() => requestAnimationFrame(runAutoFitPass));
    });
}
if (!window.__plFitResizeBound) {
    window.__plFitResizeBound = true;
    let _plFitT = null;
    window.addEventListener('resize', () => {
        clearTimeout(_plFitT);
        _plFitT = setTimeout(() => { if (typeof window.__plRunAutoFitPass === 'function') window.__plRunAutoFitPass(); }, 80);
    });
}
window.__plStepPage = function(delta) {
    window.__plPrintAll = false;
    window.__plCurrentPage = Math.max(1, (window.__plCurrentPage || 1) + delta);
    renderTable();
};
if (!window.__plPrintHooksBound) {
    window.__plPrintHooksBound = true;
    window.addEventListener('beforeprint', () => { if (!window.__plPrintAll && typeof filteredData !== 'undefined' && filteredData.length > 150) { window.__plWasWindowed = true; window.__plPrintAll = true; renderTable(); } });
    window.addEventListener('afterprint', () => { if (window.__plWasWindowed) { window.__plWasWindowed = false; window.__plPrintAll = false; renderTable(); } });
}

function formatCustomNumber(val, conf) {
    if (val === null || val === undefined || val === '') return '-';
    let num = parseFloat(val);
    if (isNaN(num)) return '-';

    const isNegative = num < 0;
    const absNum = Math.abs(num);

    const dec = conf && conf.decimals !== undefined ? conf.decimals : 2;
    const rounding = conf && conf.rounding ? conf.rounding : 'nearest';
    const factor = Math.pow(10, dec);

    let calcNum = absNum;
    if (rounding === 'up') {
        calcNum = Math.ceil(calcNum * factor) / factor;
    } else if (rounding === 'down') {
        calcNum = Math.floor(calcNum * factor) / factor;
    } else if (rounding === 'cut') {
        calcNum = Math.trunc(calcNum * factor) / factor;
    } else {
        calcNum = Math.round(calcNum * factor) / factor;
    }

    let parts = calcNum.toFixed(dec).split('.');
    let intPart = parts[0];
    let decPart = parts[1] || '';

    const sep = conf && conf.thousandSep !== undefined ? conf.thousandSep : ',';
    if (sep && sep !== 'none') {
        intPart = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, sep);
    }

    let formatted = (dec > 0 && (!conf || conf.showDecSep !== false)) ? (intPart + '.' + decPart) : intPart;
    if (conf && conf.percentFormat) formatted += '%';

    if (conf && conf.numFont === 'arabic_indic') {
        formatted = toEasternArabicNumerals(formatted);
    }

    if (isNegative) {
        if (conf && (conf.negFormat === 'paren' || conf.negFormat === 'paren_red')) {
            return '(' + formatted + ')';
        } else {
            return '-' + formatted;
        }
    }
    return formatted;
}

function populateSelectedColDropdown() {
    const sel = document.getElementById('selected-col-select');
    if (!sel) return;
    const currentVal = selectedColIndex;
    sel.innerHTML = '';
    
    baseColumns.forEach(c => {
        const conf = columnConfigs[c.idx] || getDefaultConfigs()[c.idx];
        const opt = document.createElement('option');
        opt.value = c.idx;
        opt.innerText = (conf.visible === false ? '👁️ (مخفي) ' : '') + (conf.label || c.defaultLabel);
        if (c.idx === currentVal) opt.selected = true;
        sel.appendChild(opt);
    });
    if (currentVal !== null) sel.value = currentVal;
}

function updateSettingsPanelForCol(idx) {
    const c = baseColumns.find(x => x.idx === idx);
    if (!c) return;
    
    const conf = columnConfigs[idx] || getDefaultConfigs()[idx];
    
    populateSelectedColDropdown();
    const sel = document.getElementById('selected-col-select');
    if (sel) sel.value = idx;
    
    
    const widthRng = document.getElementById('col-width-range');
    const widthLbl = document.getElementById('sr-col-w-lbl');
    let currentW = 120;
    if (conf.width) {
        currentW = parseInt(conf.width, 10) || 120;
    } else {
        currentW = (c && c.isNum) ? 110 : 180;
    }
    if (widthRng) {
        widthRng.disabled = false;
        widthRng.value = currentW;
    }
    if (widthLbl) {
        widthLbl.textContent = currentW + 'px';
    }
    const labelInp = document.getElementById('col-label-input');
    if (labelInp) { labelInp.disabled = false; labelInp.value = conf.label || c.defaultLabel; }

    const chk = document.getElementById('col-visible-chk');
    if (chk) { chk.disabled = false; chk.checked = conf.visible !== false; }

    // Font Size Select
    const fsSel = document.getElementById('col-fs-select');
    if (fsSel) {
        fsSel.disabled = false;
        const curRem = conf.fs || 0.9;
        let match = false;
        for (let i = 0; i < fsSel.options.length; i++) {
            if (Math.abs(parseFloat(fsSel.options[i].value) - curRem) < 0.04) {
                fsSel.selectedIndex = i;
                match = true;
                break;
            }
        }
        if (!match) fsSel.value = '0.9';
    }

    // Font Family Select
    const fontSel = document.getElementById('col-font-select');
    if (fontSel) { fontSel.disabled = false; fontSel.value = (!conf.fontFamily || conf.fontFamily === 'inherit') ? "'Segoe UI',sans-serif" : conf.fontFamily; }

    // Colors
    const cp = document.getElementById('col-color-picker');
    if (cp) { 
        cp.disabled = false; 
        cp.value = conf.color || '#dc2626'; 
        const fcSwatch = document.getElementById('sr-fc-swatch');
        if (fcSwatch) fcSwatch.style.background = cp.value;
    }

    const bgp = document.getElementById('col-bg-picker');
    if (bgp) { 
        bgp.disabled = false; 
        bgp.value = conf.bgColor || '#ffffff';
        const bgPrev = document.getElementById('sr-bg-preview');
        if (bgPrev) bgPrev.style.background = bgp.value;
    }

    // Numbers & Decimals
    const decSel = document.getElementById('col-dec-select');
    if (decSel) { decSel.disabled = false; decSel.value = conf.decimals !== undefined ? conf.decimals : 2; }

    const numFontSel = document.getElementById('col-numfont-select');
    if (numFontSel) { numFontSel.disabled = false; numFontSel.value = conf.numFont || 'inherit'; }

    const negFormatSel = document.getElementById('col-negformat-select');
    if (negFormatSel) { negFormatSel.disabled = false; negFormatSel.value = conf.negFormat || 'default'; }

    const pctChk = document.getElementById('col-percent-chk');
    if (pctChk) { pctChk.disabled = false; pctChk.checked = !!conf.percentFormat; }

    // Column Width Range
    const wRng = document.getElementById('col-width-range');
    const wLbl = document.getElementById('sr-col-w-lbl');
    if (wRng) {
        wRng.disabled = false;
        const currentW = conf.width ? parseInt(conf.width) : (c.defaultWidth ? parseInt(c.defaultWidth) : 120);
        wRng.value = currentW;
        if (wLbl) wLbl.textContent = currentW + 'px';
    }
    
    // Update 3 alignment buttons
    document.querySelectorAll(`button[onclick*="'align'"]`).forEach(btn => {
        if (btn.getAttribute('onclick').includes(`'${conf.align || 'center'}'`)) {
            btn.classList.add('active');
            btn.style.background = '#dbeafe';
            btn.style.color = '#2563eb';
        } else {
            btn.classList.remove('active');
            btn.style.background = '#f8fafc';
            btn.style.color = '#475569';
        }
    });

    // Formatting toggles (B, I, U, S)
    const bBtn = document.querySelector(`button[onclick="updateSelectedCol('fontWeight','900')"]`);
    if (bBtn) { conf.fontWeight === '900' ? bBtn.classList.add('active') : bBtn.classList.remove('active'); }
    
    const iBtn = document.querySelector(`button[onclick="updateSelectedCol('italic',true)"]`);
    if (iBtn) { conf.italic ? iBtn.classList.add('active') : iBtn.classList.remove('active'); }
    
    const uBtn = document.querySelector(`button[onclick="updateSelectedCol('underline',true)"]`);
    if (uBtn) { conf.underline ? uBtn.classList.add('active') : uBtn.classList.remove('active'); }
    
    const sBtn = document.querySelector(`button[onclick="updateSelectedCol('strikethrough',true)"]`);
    if (sBtn) { conf.strikethrough ? sBtn.classList.add('active') : sBtn.classList.remove('active'); }
}

function selectColumn(idx) {
    selectedColIndex = idx;
    const p = document.getElementById('settings-panel');
    if (p.style.display === 'none' || p.style.display === '') {
        p.style.display = 'flex';
    }
    
    switchStudioTab('cols');
    updateSettingsPanelForCol(idx);
    renderTable();
}


function applyLiveColumnWidth(colIdx, widthVal) {
    if (colIdx === null || colIdx === undefined) return;
    const wNum = parseInt(widthVal, 10);
    const widthStr = typeof widthVal === 'number' ? widthVal + 'px' : widthVal;
    
    if (!columnConfigs[colIdx]) {
        columnConfigs[colIdx] = getDefaultConfigs()[colIdx] || { visible: true, fs: 0.9 };
    }
    columnConfigs[colIdx].width = widthStr;

    // Direct DOM fast-path mutation without rebuilding table
    const cells = document.querySelectorAll('[data-col-idx="' + colIdx + '"]');
    cells.forEach(cell => {
        cell.style.width = widthStr;
        cell.style.minWidth = widthStr;
        cell.style.maxWidth = widthStr;
        cell.style.overflow = 'hidden';
        cell.style.boxSizing = 'border-box';
        
        if (!isNaN(wNum) && wNum <= 15) {
            cell.style.paddingLeft = '0px';
            cell.style.paddingRight = '0px';
            cell.style.paddingTop = '2px';
            cell.style.paddingBottom = '2px';
            cell.style.fontSize = '0px';
            cell.style.color = 'transparent';
        } else if (!isNaN(wNum) && wNum < 40) {
            cell.style.paddingLeft = '2px';
            cell.style.paddingRight = '2px';
            cell.style.fontSize = '';
            cell.style.color = '';
        } else {
            cell.style.paddingLeft = '';
            cell.style.paddingRight = '';
            cell.style.fontSize = '';
            cell.style.color = '';
        }
    });

    const lbl = document.getElementById('sr-col-w-lbl');
    if (lbl) lbl.textContent = widthStr;
    const rng = document.getElementById('col-width-range');
    if (rng && parseInt(rng.value, 10) !== wNum) rng.value = wNum;
    clearTimeout(window._autoSaveColWidthTimer);
    window._autoSaveColWidthTimer = setTimeout(() => {
        try {
            const presets = getSavedPresets();
            if (presets && presets[currentPresetIndex]) {
                presets[currentPresetIndex].configs = JSON.parse(JSON.stringify(columnConfigs));
                presets[currentPresetIndex].order = [...columnOrder];
                savePresets(presets);
            }
        } catch(e){}
    }, 200);
}
window.applyLiveColumnWidth = applyLiveColumnWidth;

function updateSelectedCol(type, val) {
    if (type === 'width') {
        if (selectedColIndex !== null) {
            applyLiveColumnWidth(selectedColIndex, val);
        } else {
            baseColumns.forEach(c => applyLiveColumnWidth(c.idx, val));
        }
        return;
    }

    if (selectedColIndex === null) {
        // Apply globally across all columns
        baseColumns.forEach(c => {
            if (!columnConfigs[c.idx]) columnConfigs[c.idx] = getDefaultConfigs()[c.idx];
            columnConfigs[c.idx][type] = val;
        });
    } else {
        if (!columnConfigs[selectedColIndex]) {
            const c = baseColumns.find(x => x.idx === selectedColIndex);
            columnConfigs[selectedColIndex] = {
                label: c ? c.defaultLabel : '',
                visible: true,
                fs: 0.9,
                color: '',
                bgColor: '',
                align: 'center',
                thousandSep: ',',
                decimals: 2,
                showDecSep: true,
                rounding: 'nearest'
            };
        }
        
                if (['italic', 'underline', 'strikethrough', 'wrapText', 'percentFormat'].includes(type) && val === true) {
            columnConfigs[selectedColIndex][type] = !columnConfigs[selectedColIndex][type];
        } else {
            columnConfigs[selectedColIndex][type] = val;
        }

        if (type === 'visible' && val === true) {
            if (!columnOrder.includes(selectedColIndex)) {
                if (selectedColIndex === 13) {
                    const p = columnOrder.indexOf(4);
                    if (p !== -1) columnOrder.splice(p + 1, 0, 13);
                    else columnOrder.push(13);
                } else if (selectedColIndex === 15) {
                    const p = columnOrder.indexOf(13);
                    if (p !== -1) columnOrder.splice(p + 1, 0, 15);
                    else columnOrder.push(15);
                } else if (selectedColIndex === 14) {
                    const p = columnOrder.indexOf(15);
                    if (p !== -1) columnOrder.splice(p + 1, 0, 14);
                    else columnOrder.push(14);
                } else {
                    columnOrder.push(selectedColIndex);
                }
            }
        }
    }
    
    if (type === 'fs') {
        let el = document.getElementById('col-fs-val'); if(el) el.innerText = val + 'rem';
    } else if (type === 'label' || type === 'visible') {
        populateSelectedColDropdown();
        updateHiddenColumnsDropdown();
    }
    
    renderTable();
}

// ==========================================
// Smart Custom Reset & Toast Notifications System
// ==========================================

function showToast(message, type = 'success') {
    let container = document.getElementById('studio-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'studio-toast-container';
        document.body.appendChild(container);
    }
    
    const toast = document.createElement('div');
    toast.className = `studio-toast ${type}`;
    
    let icon = '✨';
    if (type === 'error') icon = '⚠️';
    if (type === 'info') icon = 'ℹ️';
    
    toast.innerHTML = `<span>${icon}</span> <span>${message}</span>`;
    container.appendChild(toast);
    
    setTimeout(() => {
        toast.classList.add('show');
    }, 10);
    
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => {
            toast.remove();
        }, 400);
    }, 3500);
}

function applyDesignState(state) {
    columnConfigs = state.configs || getDefaultConfigs();
    columnOrder = state.order || [0, 1, 2, 3, 4, 13, 15, 14, 5, 6, 7, 8, 9, 10, 11, 12];

    const defaults = getDefaultConfigs();
    // Guarantee ALL baseColumns exist in columnOrder and columnConfigs
    baseColumns.forEach(c => {
        if (!columnOrder.includes(c.idx)) {
            if (c.idx === 13) {
                const p = columnOrder.indexOf(4);
                if (p !== -1) columnOrder.splice(p + 1, 0, 13);
                else columnOrder.push(13);
            } else if (c.idx === 15) {
                const p = columnOrder.indexOf(13);
                if (p !== -1) columnOrder.splice(p + 1, 0, 15);
                else columnOrder.push(15);
            } else if (c.idx === 14) {
                const p = columnOrder.indexOf(15);
                if (p !== -1) columnOrder.splice(p + 1, 0, 14);
                else columnOrder.push(14);
            } else {
                columnOrder.push(c.idx);
            }
        }
        if (!columnConfigs[c.idx]) {
            columnConfigs[c.idx] = JSON.parse(JSON.stringify(defaults[c.idx] || { label: c.defaultLabel, visible: false, fs: 0.9, align: 'center' }));
        }
    });

    currentTheme = state.theme || '';
    currentFont = state.font || 'font-newsons';
    currentPaperSize = state.paperSize || 'A4';
    currentOrientation = state.orientation || 'landscape';
    currentMargins = state.margins || 'normal';
    showHeaderLogo = state.showLogo !== undefined ? state.showLogo : true;
    showHeaderInfo = state.showInfo !== undefined ? state.showInfo : true;

    setTableTheme(currentTheme);
    setNumberFont(currentFont);
    setPaperSize(currentPaperSize, true);
    setPageOrientation(currentOrientation, true);
    if (typeof setPageMargins === 'function' && state.margins) {
        setPageMargins(state.margins);
    }
    if (typeof setTableWidth === 'function' && state.tableWidth) {
        setTableWidth(state.tableWidth);
    }
    if (state.darkMode !== undefined) {
        document.body.classList.toggle('dark-mode', !!state.darkMode);
    }
    
    const logoChk = document.getElementById('hdr-show-logo-chk');
    const infoChk = document.getElementById('hdr-show-info-chk');
    if (logoChk) logoChk.checked = showHeaderLogo;
    if (infoChk) infoChk.checked = showHeaderInfo;
    toggleHeaderElement('logo', showHeaderLogo);
    toggleHeaderElement('info', showHeaderInfo);

    renderTable();
    if (typeof setRowHeight === 'function' && state.rowHeight) {
        setRowHeight(state.rowHeight);
    }
    updateHiddenColumnsDropdown();
    populateSelectedColDropdown();
    
    if (selectedColIndex !== null) {
        updateSettingsPanelForCol(selectedColIndex);
    }
}

function initResetButton() {
    const btn = document.getElementById('reset-design-btn');
    if (!btn) return;

    const progress = btn.querySelector('.btn-progress');
    let timer = null;
    let isHolding = false;
    let holdCompleted = false;

    const startHold = (e) => {
        if (e.type === 'mousedown' && e.button !== 0) return;
        
        isHolding = true;
        holdCompleted = false;
        
        if (progress) {
            progress.style.transition = 'width 8s linear';
            progress.style.width = '100%';
        }

        timer = setTimeout(() => {
            holdCompleted = true;
            cancelHold();
            // Long press 8 seconds = RESTORE factory reset
            restoreFactoryReset();
        }, 8000);
    };

    const cancelHold = () => {
        if (!isHolding) return;
        isHolding = false;
        if (timer) {
            clearTimeout(timer);
            timer = null;
        }
        if (progress) {
            progress.style.transition = 'none';
            progress.style.width = '0%';
        }
    };

    // Desktop mouse events
    btn.addEventListener('mousedown', startHold);
    btn.addEventListener('mouseup', (e) => {
        if (e.button !== 0) return;
        if (isHolding) {
            cancelHold();
            if (!holdCompleted) {
                // Short click = open modal to SAVE factory reset
                saveFactoryResetViaModal();
            }
        }
    });
    btn.addEventListener('mouseleave', cancelHold);

    // Mobile touch events
    btn.addEventListener('touchstart', (e) => {
        e.preventDefault();
        startHold(e);
    });
    btn.addEventListener('touchend', (e) => {
        e.preventDefault();
        if (isHolding) {
            cancelHold();
            if (!holdCompleted) {
                saveFactoryResetViaModal();
            }
        }
    });
    btn.addEventListener('touchmove', cancelHold);
    btn.addEventListener('touchcancel', cancelHold);
}

function saveCustomResetState() {
    const state = {
        configs: JSON.parse(JSON.stringify(columnConfigs)),
        order: [...columnOrder],
        theme: currentTheme,
        font: currentFont,
        paperSize: currentPaperSize,
        orientation: currentOrientation,
        showLogo: showHeaderLogo,
        showInfo: showHeaderInfo
    };
    localStorage.setItem('balances_custom_reset_v1', JSON.stringify(state));
}

let confirmCallback = null;

function showConfirmModal(onConfirm) {
    confirmCallback = onConfirm;
    const modal = document.getElementById('reset-confirm-modal');
    if (modal) {
        modal.classList.add('show');
    }
    
    const progress = document.querySelector('.modal-ok-progress');
    if (progress) {
        progress.style.transition = 'none';
        progress.style.width = '0%';
    }
}

function hideConfirmModal() {
    const modal = document.getElementById('reset-confirm-modal');
    if (modal) {
        modal.classList.remove('show');
    }
    confirmCallback = null;
}

function initConfirmModal() {
    const modal = document.getElementById('reset-confirm-modal');
    const cancelBtn = document.getElementById('modal-cancel-btn');
    const okBtn = document.getElementById('modal-ok-btn');
    if (!modal || !cancelBtn || !okBtn) return;

    const progress = modal.querySelector('.modal-ok-progress');
    let timer = null;
    let isHolding = false;
    let holdCompleted = false;

    const startOkHold = (e) => {
        if (e.type === 'mousedown' && e.button !== 0) return;
        
        isHolding = true;
        holdCompleted = false;

        if (progress) {
            progress.style.transition = 'width 3s linear';
            progress.style.width = '100%';
        }

        timer = setTimeout(() => {
            holdCompleted = true;
            cancelOkHold();
            hideConfirmModal();
            if (confirmCallback) {
                confirmCallback();
            }
        }, 3000);
    };

    const cancelOkHold = () => {
        if (!isHolding) return;
        isHolding = false;
        if (timer) {
            clearTimeout(timer);
            timer = null;
        }
        if (progress) {
            progress.style.transition = 'none';
            progress.style.width = '0%';
        }
    };

    cancelBtn.addEventListener('click', hideConfirmModal);
    
    okBtn.addEventListener('mousedown', startOkHold);
    okBtn.addEventListener('mouseup', cancelOkHold);
    okBtn.addEventListener('mouseleave', cancelOkHold);

    okBtn.addEventListener('touchstart', (e) => {
        e.preventDefault();
        startOkHold(e);
    });
    okBtn.addEventListener('touchend', (e) => {
        e.preventDefault();
        cancelOkHold();
    });
    okBtn.addEventListener('touchmove', cancelOkHold);
    okBtn.addEventListener('touchcancel', cancelOkHold);
}

// Short click on reset button: opens modal → 3s hold on OK → SAVE current design as factory reset
function saveFactoryResetViaModal() {
    showConfirmModal(() => {
        saveCustomResetState();
        showToast('✅ تم حفظ التصميم الحالي كـ ضبط مصنع بنجاح!', 'success');
    });
}


// Long press 8 seconds on reset button: Open modal giving 2 options (User Custom Reset vs System Factory Default)
function showResetOptionsModal() {
    let modal = document.getElementById('reset-options-modal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'reset-options-modal';
        modal.style.cssText = `
            position: fixed; top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(11, 15, 25, 0.85); backdrop-filter: blur(12px);
            z-index: 9999999; display: flex; align-items: center; justify-content: center;
            padding: 15px; animation: modalFadeIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        `;
        document.body.appendChild(modal);
    }

    const hasUserCustomState = !!localStorage.getItem('balances_custom_reset_v1');

    modal.innerHTML = `
        <div style="background: linear-gradient(135deg, #0f172a, #1e293b); border: 2px solid #ca8a04; border-radius: 20px; width: 100%; max-width: 520px; box-shadow: 0 25px 60px rgba(0,0,0,0.7); overflow: hidden; padding: 24px; color: #f8fafc; text-align: center; position: relative;">
            <div style="width: 60px; height: 60px; margin: 0 auto 16px; background: rgba(202, 138, 4, 0.15); border: 2px solid #ca8a04; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; box-shadow: 0 0 20px rgba(202, 138, 4, 0.3);">
                ⚙️
            </div>
            
            <h3 style="margin: 0 0 10px 0; font-size: 1.3rem; font-weight: 900; background: linear-gradient(to right, #fef08a, #ca8a04); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                إعادة ضبط إعدادات التقرير
            </h3>
            
            <p style="margin: 0 0 22px 0; font-size: 0.95rem; color: #cbd5e1; line-height: 1.6;">
                اكتمل الضغط المطول (8 ثوانٍ)! يرجى اختيار نوع إعادة الضبط المطلوب تطبيقه على التقرير:
            </p>

            <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 20px;">
                <!-- Option 1: User's saved custom factory reset -->
                <button type="button" onclick="window.handleResetOptionChoice('custom')" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(5, 150, 105, 0.4)); border: 1.5px solid #10b981; color: #ffffff; padding: 14px 18px; border-radius: 14px; font-weight: 800; font-size: 0.95rem; cursor: pointer; text-align: right; display: flex; flex-direction: column; gap: 4px; transition: all 0.2s; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.25);">
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <span style="font-size: 1rem; font-weight: 900; color: #6ee7b7;">💾 1. استرجاع ضبط المصنع المخصص للمستخدم</span>
                        ${hasUserCustomState ? '<span style="background: #10b981; color: #fff; font-size: 0.75rem; padding: 2px 8px; border-radius: 10px;">محفوظ</span>' : '<span style="background: #64748b; color: #fff; font-size: 0.75rem; padding: 2px 8px; border-radius: 10px;">غير محفوظ</span>'}
                    </div>
                    <span style="font-size: 0.82rem; color: #e2e8f0; opacity: 0.9; font-weight: 500;">
                        استرجاع آخر تنسيق قام المستخدم بحفظه كضبط مصنع خاص به (بعد ضغط حفظ موافق 3 ثوانٍ).
                    </span>
                </button>

                <!-- Option 2: Original System Factory Reset -->
                <button type="button" onclick="window.handleResetOptionChoice('factory')" style="background: linear-gradient(135deg, rgba(56, 189, 248, 0.2), rgba(3, 105, 161, 0.4)); border: 1.5px solid #38bdf8; color: #ffffff; padding: 14px 18px; border-radius: 14px; font-weight: 800; font-size: 0.95rem; cursor: pointer; text-align: right; display: flex; flex-direction: column; gap: 4px; transition: all 0.2s; box-shadow: 0 4px 15px rgba(56, 189, 248, 0.25);">
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <span style="font-size: 1rem; font-weight: 900; color: #7dd3fc;">🏭 2. استرجاع الضبط الافتراضي الأصلي للنظام (المصنع)</span>
                        <span style="background: #0284c7; color: #fff; font-size: 0.75rem; padding: 2px 8px; border-radius: 10px;">مثبت بالنظام</span>
                    </div>
                    <span style="font-size: 0.82rem; color: #e2e8f0; opacity: 0.9; font-weight: 500;">
                        إعادة التقرير كلياً إلى التصميم الافتراضي الذي تم برمجه ورفعه مع البرنامج.
                    </span>
                </button>
            </div>

            <!-- Cancel Button -->
            <button type="button" onclick="document.getElementById('reset-options-modal').style.display='none'" style="background: rgba(255, 255, 255, 0.08); color: #94a3b8; border: 1px solid rgba(255, 255, 255, 0.15); padding: 8px 24px; border-radius: 12px; font-weight: 700; font-size: 0.9rem; cursor: pointer; transition: 0.2s;">
                إلغاء
            </button>
        </div>
    `;
    modal.style.display = 'flex';
}

window.handleResetOptionChoice = function(choice) {
    const modal = document.getElementById('reset-options-modal');
    if (modal) modal.style.display = 'none';

    if (choice === 'custom') {
        restoreUserCustomResetState();
    } else if (choice === 'factory') {
        restoreToFactoryDefault();
    }
};

function restoreUserCustomResetState() {
    const raw = localStorage.getItem('balances_custom_reset_v1');
    if (raw) {
        try {
            const state = JSON.parse(raw);
            applyDesignState(state);
            showToast('💾 تم استرجاع ضبط المصنع المخصص للمستخدم بنجاح!', 'success');
        } catch(e) {
            console.error('Error parsing custom reset state', e);
            restoreToFactoryDefault();
        }
    } else {
        if (typeof showToast === 'function') {
            showToast('⚠️ لا يوجد ضبط مخصص محفوظ سابقاً، تم استرجاع الضبط الافتراضي الأصلي.', 'warning');
        }
        restoreToFactoryDefault();
    }
}

function restoreFactoryReset() {
    showResetOptionsModal();
}

function restoreToFactoryDefault() {
    const factoryState = {
        configs: getDefaultConfigs(),
        order: [0, 1, 2, 3, 4, 13, 15, 14, 5, 6, 7, 8, 9, 10, 11, 12],
        theme: '',
        font: 'font-newsons',
        paperSize: 'A4',
        orientation: 'landscape',
        showLogo: true,
        showInfo: true
    };
    applyDesignState(factoryState);
    showToast('🏭 تم استرجاع الضبط الافتراضي الأصلي للنظام بنجاح!', 'info');
}


/* ─── INJECTED DATA COLLECTION ─── */
function collectAllTransactions() {
    // Always rebuild GL from source tables to ensure fresh data
    if (typeof window.rebuildGLFromAllTables === 'function') {
        try {
            window.rebuildGLFromAllTables(false);
        } catch(e) {
            console.warn('GL rebuild error:', e);
        }
    }

    // Try reading from saved GL first
    const getTenantKey = window.getTenantKey || ((k) => k);
    let savedTxns = [];
    try {
        savedTxns = JSON.parse(localStorage.getItem(getTenantKey('erp_gl_v1')) || localStorage.getItem('erp_gl_v1') || '[]');
    } catch(e) {}
    if (Array.isArray(savedTxns) && savedTxns.length > 0) {
        return savedTxns;
    }

    // Fallback: build from source tables manually
    let txns = [];
    const timeNow = new Date().toLocaleTimeString('en-GB', {hour: '2-digit', minute:'2-digit'}); // Fallback time

    // Helper: resolve the effective exchange rate for a transaction
    // Priority: 1) systemExchangeRate saved at creation, 2) rate if foreign, 3) current ledgerExchangeRate
    function getEffectiveRate(item, txnRate) {
        const saved = parseNum(item.systemExchangeRate || 0);
        if (saved > 1) return saved;
        if (txnRate && txnRate > 1) return txnRate;
        return (typeof ledgerExchangeRate !== "undefined" && ledgerExchangeRate > 0 ? ledgerExchangeRate : 1);
    }

    // 1 & 2. Single Receipts & Single Payments (Full Per-Method Breakdown: Transfers + Cheques + Cash/Safe)
    const emitSingleVoucherSplit = (v, kind) => {
        if (!v || v.deleted) return;
        const costCenter = v.costCenter || 'بدون مركز';
        const currency = v.currency || 'SDG';
        const time = v.time || timeNow;
        const isPosted = v.isPosted !== false;
        const rate = parseNum(v.rate || 1);
        const effRate = getEffectiveRate(v, rate);
        const isBaseSDG = (currency === 'SDG');
        const amount = parseNum(v.amount !== undefined ? v.amount : (isBaseSDG ? v.amountLocal : v.amountForeign));
        const amountLocal = parseNum(v.amountLocal || (amount * effRate));
        const valLoc = amountLocal;
        const valFc = isBaseSDG ? (amountLocal / effRate) : amount;
        const refNo = v.voucherNo || v.id;
        const isRec = (kind === 'receipt');
        const safeLbl = v.cashSafeName || 'الخزينة الرئيسية';
        const validTransfers = Array.isArray(v.bankTransfers) ? v.bankTransfers.filter(bt => parseNum(bt.amount) > 0) : [];
        const validCheques = Array.isArray(v.cheques) ? v.cheques.filter(ch => parseNum(ch.amount) > 0) : [];
        const hasTransfers = validTransfers.length > 0;
        const hasCheques = validCheques.length > 0;
        const pushPair = (amtLoc, amtFc, stmt, note, extra) => {
            const drAcc = isRec ? (v.toAccount || 'safe-001') : v.toAccount;
            const crAcc = isRec ? v.fromAccount : (v.fromAccount || 'safe-001');
            txns.push(Object.assign({ date: v.date, time, ref: refNo, type: kind, typeLabel: isRec ? 'سند قبض' : 'سند صرف', account: drAcc, counterAccount: crAcc, statement: stmt, additionalNote: note, debit: amtLoc, credit: 0, debitForeign: amtFc, creditForeign: 0, costCenter, currency, exchangeRate: effRate, isPosted }, extra));
            txns.push(Object.assign({ date: v.date, time, ref: refNo, type: kind, typeLabel: isRec ? 'سند قبض' : 'سند صرف', account: crAcc, counterAccount: drAcc, statement: stmt, additionalNote: note, debit: 0, credit: amtLoc, debitForeign: 0, creditForeign: amtFc, costCenter, currency, exchangeRate: effRate, isPosted }, extra));
        };
        let assignedLoc = 0;
        validTransfers.forEach(bt => {
            const amt = parseNum(bt.amount);
            const btRate = parseNum(bt.exchangeRate || bt.rate || 0) > 1 ? parseNum(bt.exchangeRate || bt.rate) : effRate;
            const aLoc = isBaseSDG ? amt : (amt > valFc * 1.5 ? amt : amt * btRate);
            const aFc = (parseNum(bt.amountForeign || 0) > 0 && isBaseSDG) ? parseNum(bt.amountForeign) : (isBaseSDG ? (aLoc / btRate) : (amt > valFc * 1.5 ? (aLoc / btRate) : amt));
            assignedLoc += aLoc;
            const bName = bt.bankName || bt.note || '';
            const tNo = bt.transferNo || bt.reference || '';
            const tag = `تحويلة بنكية${bName ? ' (' + bName + ')' : ''}${tNo ? ' رقم ' + tNo : ''}`;
            const stmt = bt.statement ? `${tag} - ${bt.statement}` : (v.statement ? `${tag} - ${v.statement}` : `${tag} - سند #${refNo}`);
            pushPair(aLoc, aFc, stmt, bt.statement || tag, { transferNo: tNo, bankName: bName, exchangeRate: btRate });
        });
        validCheques.forEach(ch => {
            const amt = parseNum(ch.amount);
            const chRate = parseNum(ch.exchangeRate || ch.rate || 0) > 1 ? parseNum(ch.exchangeRate || ch.rate) : effRate;
            const aLoc = isBaseSDG ? amt : (amt > valFc * 1.5 ? amt : amt * chRate);
            const aFc = (parseNum(ch.amountForeign || 0) > 0 && isBaseSDG) ? parseNum(ch.amountForeign) : (isBaseSDG ? (aLoc / chRate) : (amt > valFc * 1.5 ? (aLoc / chRate) : amt));
            assignedLoc += aLoc;
            const cNo = ch.checkNo || ch.chequeNo || '';
            const cBank = ch.checkBranch || ch.checkBank || '';
            const tag = `شيك${cBank ? ' (' + cBank + ')' : ''}${cNo ? ' رقم ' + cNo : ''}`;
            const stmt = ch.statement ? `${tag} - ${ch.statement}` : (v.statement ? `${tag} - ${v.statement}` : `${tag} - سند #${refNo}`);
            pushPair(aLoc, aFc, stmt, ch.statement || tag, { checkNo: cNo, bankName: cBank, exchangeRate: chRate });
        });
        if (hasTransfers || hasCheques) {
            let cashRem = parseNum(v.cashAmount || 0);
            if (cashRem <= 0 && (valLoc - assignedLoc) > 0.5) cashRem = Number((valLoc - assignedLoc).toFixed(2));
            if (cashRem > 0) {
                const cLoc = isBaseSDG ? cashRem : (cashRem > valFc * 1.5 ? cashRem : cashRem * effRate);
                const cFc = isBaseSDG ? (cLoc / effRate) : (cashRem > valFc * 1.5 ? (cLoc / effRate) : cashRem);
                const tag = `نقدي (${safeLbl})`;
                const stmt = v.statement ? `${tag} - ${v.statement}` : `${tag} - سند #${refNo}`;
                pushPair(cLoc, cFc, stmt, tag, { bankName: safeLbl });
            }
        } else {
            const tag = `نقدي (${safeLbl})`;
            const stmt = v.statement ? `${tag} - ${v.statement}` : `${tag} - سند #${refNo}`;
            pushPair(valLoc, valFc, stmt, v.toStatement || v.fromStatement || tag, { transferNo: v.transferNo || v.mobileTransferNo || '', checkNo: v.checkNo || v.chequeNo || '', bankName: v.bankName || v.mobileNote || safeLbl });
        }
    };
    // Helper: merge data across tenant-prefixed key and base key for zero data loss
    function loadSourceTable(baseKey) {
        const getTK = window.getTenantKey || ((k) => k);
        const tk = getTK(baseKey);
        let list1 = [];
        try { list1 = JSON.parse(localStorage.getItem(tk) || '[]'); } catch(e){}
        if (!Array.isArray(list1)) list1 = Object.values(list1 || {});
        const map = new Map();
        list1.forEach(v => {
            if (!v) return;
            const key = String(v.voucherNo || v.id || v.paymentNo || v.receiptNo || v.invoiceNo || Math.random()).trim();
            map.set(key, v);
        });
        return Array.from(map.values()).filter(v => v && !v.deleted);
    }

    const receiptsRaw = loadSourceTable('erp_single_receipts_v1');
    const _plSeenSingleRefs = new Set();
    const _plSeenInbIds = new Set();
    const _plSeenTransfers = new Set();
    const receipts = receiptsRaw.filter(v => {
        if (!v) return false;
        const inbId = v.inboundReceiptId ? String(v.inboundReceiptId).trim() : '';
        if (inbId && _plSeenInbIds.has(inbId)) return false;
        const trDigits = String(v.transferNo || v.mobileTransferNo || (Array.isArray(v.bankTransfers) && v.bankTransfers[0] && (v.bankTransfers[0].transferNo || v.bankTransfers[0].reference)) || '').replace(/\D/g, '');
        if (trDigits.length >= 6) {
            if (_plSeenTransfers.has(trDigits)) return false;
            _plSeenTransfers.add(trDigits);
        }
        const rKey = String(v.voucherNo || v.id || '').trim().toUpperCase();
        if (rKey) _plSeenSingleRefs.add(rKey);
        if (inbId) _plSeenInbIds.add(inbId);
        return true;
    });
    receipts.forEach(v => emitSingleVoucherSplit(v, 'receipt'));
    const payments = loadSourceTable('erp_single_payments_v1');
    payments.forEach(v => emitSingleVoucherSplit(v, 'payment'));

    // Helper to resolve safe/bank account name/id from ACCOUNTS list
    const resolveAccount = (accVal, fallback) => {
        if (!accVal) return fallback;
        if (/^(safe|bank|cust|supp|gl)-/.test(accVal)) return accVal;
        if (typeof ACCOUNTS !== 'undefined' && Array.isArray(ACCOUNTS)) {
            const found = ACCOUNTS.find(a => a.name === accVal || a.id === accVal);
            if (found) return found.id;
        }
        return accVal;
    };

    // 2b. Multi-Receipts (skip any WhatsApp/single voucher already emitted from erp_single_receipts_v1)
    const rawMultiReceipts = loadSourceTable('erp_receipts_v1');
    rawMultiReceipts.forEach(v => {
        if (v.voucherNo && !String(v.voucherNo).startsWith('MV-') && !String(v.voucherNo).startsWith('MV17')) {
            v.id = v.voucherNo;
        } else if (v.id && !String(v.id).startsWith('MV-') && !String(v.id).startsWith('MV17')) {
            v.voucherNo = v.id;
        }
    });
    const multiReceipts = rawMultiReceipts.filter(v => {
        if (!v) return false;
        const rKey = String(v.voucherNo || v.id || '').trim().toUpperCase();
        if (rKey && _plSeenSingleRefs.has(rKey)) return false;
        if (v.inboundReceiptId && _plSeenInbIds.has(String(v.inboundReceiptId).trim())) return false;
        const trDigits = String(v.transferNo || (Array.isArray(v.items) && v.items[0] && (v.items[0].transferNo || (Array.isArray(v.items[0].bankTransfers) && v.items[0].bankTransfers[0] && v.items[0].bankTransfers[0].transferNo))) || '').replace(/\D/g, '');
        if (trDigits.length >= 6) {
            if (_plSeenTransfers.has(trDigits)) return false;
            _plSeenTransfers.add(trDigits);
        }
        return true;
    });
    multiReceipts.forEach(v => {
        const costCenter = v.costCenter || 'بدون مركز';
        const currency = v.currency || 'SDG';
        const time = v.time || timeNow;
        const isPosted = v.isPosted !== false;
        const mainAcc = resolveAccount(v.toAccount || v.mainAccount || v.depositAccount || 'safe-001', 'safe-001');
        const refNo = (v.voucherNo && !String(v.voucherNo).startsWith('MV-')) ? v.voucherNo : ((v.id && !String(v.id).startsWith('MV-')) ? v.id : (v.voucherNo || v.id));

        const rate = parseNum(v.exchangeRate || 1);
        const effRate = getEffectiveRate(v, rate);
        const isBaseSDG = (currency === 'SDG');

        if (v.items && v.items.length > 0) {
            v.items.forEach(item => {
                if (!item) return;
                const pms = (item.paymentMethods && item.paymentMethods.length > 0) ? item.paymentMethods : [item.paymentMethod || 'cash'];
                const itemAcct = resolveAccount(item.accountId || item.account || item.accountName, 'unknown');
                const itemTotal = parseNum(item.amount);

                let cashAmt = parseNum(item.cashAmount);
                let bankAmt = parseNum(item.bankAmount);
                let chequeAmt = parseNum(item.chequeAmount);

                if (itemTotal > 0 && cashAmt <= 0 && bankAmt <= 0 && chequeAmt <= 0) {
                    if (pms.includes('bank')) bankAmt = itemTotal;
                    else if (pms.includes('cheque')) chequeAmt = itemTotal;
                    else cashAmt = itemTotal;
                }

                // Cash Portion
                if ((pms.includes('cash') || cashAmt > 0) && cashAmt > 0) {
                    const amtLoc = isBaseSDG ? cashAmt : cashAmt * effRate;
                    const amtFc = isBaseSDG ? (cashAmt / effRate) : cashAmt;
                    const safeAcct = resolveAccount(item.cashSafe || mainAcc, mainAcc);
                    const stmt = item.cashStatement || item.statement || v.description || 'قبض نقدية';

                    // Safe Account (Debit)
                    txns.push({
                        date: v.date, time: time, ref: refNo, type: 'multi-receipt', typeLabel: 'سند قبض مجمع',
                        account: safeAcct, counterAccount: itemAcct,
                        statement: v.description || stmt,
                        additionalNote: v.description || stmt,
                        debit: amtLoc, credit: 0, 
                        debitForeign: amtFc, creditForeign: 0,
                        costCenter: item.costCenter || costCenter, currency, exchangeRate: effRate, isPosted
                    });
                    
                    // Recipient/Payer Account (Credit)
                    txns.push({
                        date: v.date, time: time, ref: refNo, type: 'multi-receipt', typeLabel: 'سند قبض مجمع',
                        account: itemAcct, counterAccount: safeAcct,
                        statement: stmt,
                        additionalNote: stmt,
                        debit: 0, credit: amtLoc, 
                        debitForeign: 0, creditForeign: amtFc,
                        costCenter: item.costCenter || costCenter, currency, exchangeRate: effRate, isPosted
                    });
                }

                // Bank Transfer Portion
                if ((pms.includes('bank') || bankAmt > 0) && bankAmt > 0) {
                    const transfers = (item.bankTransfers && item.bankTransfers.length > 0) ? item.bankTransfers : [{ amount: bankAmt, bankName: item.bankName, transferNo: item.transferNo, statement: item.bankStatement || '' }];
                    transfers.forEach(bt => {
                        const amt = parseNum(bt.amount || bankAmt);
                        if (amt <= 0) return;
                        const amtLoc = isBaseSDG ? amt : amt * effRate;
                        const amtFc = isBaseSDG ? (amt / effRate) : amt;
                        const bankAcct = resolveAccount(bt.bankName || mainAcc, mainAcc);
                        const stmt = bt.statement || item.statement || v.description || 'قبض تحويل بنكي';

                        // Bank Account (Debit)
                        txns.push({
                            date: v.date, time: time, ref: refNo, type: 'multi-receipt', typeLabel: 'سند قبض مجمع',
                            account: bankAcct, counterAccount: itemAcct,
                            statement: v.description || stmt,
                            additionalNote: v.description || stmt,
                            debit: amtLoc, credit: 0, 
                            debitForeign: amtFc, creditForeign: 0,
                            costCenter: item.costCenter || costCenter, currency, exchangeRate: effRate, isPosted
                        });
                        
                        // Recipient/Payer Account (Credit)
                        txns.push({
                            date: v.date, time: time, ref: refNo, type: 'multi-receipt', typeLabel: 'سند قبض مجمع',
                            account: itemAcct, counterAccount: bankAcct,
                            statement: stmt,
                            additionalNote: stmt,
                            debit: 0, credit: amtLoc, 
                            debitForeign: 0, creditForeign: amtFc,
                            costCenter: item.costCenter || costCenter, currency, exchangeRate: effRate, isPosted
                        });
                    });
                }

                // Cheque Portion
                if ((pms.includes('cheque') || chequeAmt > 0) && chequeAmt > 0) {
                    const cheques = (item.cheques && item.cheques.length > 0) ? item.cheques : [{ amount: chequeAmt, chequeBank: item.chequeBank, chequeNo: item.chequeNo || item.checkNo, chequeDate: item.chequeDate || item.checkDate, statement: item.chequeStatement || '' }];
                    cheques.forEach(ch => {
                        const amt = parseNum(ch.amount || chequeAmt);
                        if (amt <= 0) return;
                        const amtLoc = isBaseSDG ? amt : amt * effRate;
                        const amtFc = isBaseSDG ? (amt / effRate) : amt;
                        const chequeAcct = 'cheques-receivable';
                        const stmt = ch.statement || item.statement || v.description || 'قبض شيك';

                        // Cheque Account (Debit)
                        txns.push({
                            date: v.date, time: time, ref: refNo, type: 'multi-receipt', typeLabel: 'سند قبض مجمع',
                            account: chequeAcct, counterAccount: itemAcct,
                            statement: v.description || stmt,
                            additionalNote: v.description || stmt,
                            debit: amtLoc, credit: 0, 
                            debitForeign: amtFc, creditForeign: 0,
                            costCenter: item.costCenter || costCenter, currency, exchangeRate: effRate, isPosted
                        });
                        
                        // Recipient/Payer Account (Credit)
                        txns.push({
                            date: v.date, time: time, ref: refNo, type: 'multi-receipt', typeLabel: 'سند قبض مجمع',
                            account: itemAcct, counterAccount: chequeAcct,
                            statement: stmt,
                            additionalNote: stmt,
                            debit: 0, credit: amtLoc, 
                            debitForeign: 0, creditForeign: amtFc,
                            costCenter: item.costCenter || costCenter, currency, exchangeRate: effRate, isPosted
                        });
                    });
                }
            });
        } else {
            // Fallback for old/empty items vouchers
            const totalAmount = parseNum(v.totalAmount);
            const valLoc = isBaseSDG ? totalAmount : totalAmount * effRate;
            const valFc = isBaseSDG ? (totalAmount / effRate) : totalAmount;
            txns.push({
                date: v.date, time: time, ref: refNo, type: 'multi-receipt', typeLabel: 'سند قبض مجمع',
                account: mainAcc, counterAccount: 'حسابات فرعية متعددة',
                statement: v.description || 'قبض مجمع',
                additionalNote: v.description || 'سند قبض مجمع',
                debit: valLoc, credit: 0, 
                debitForeign: valFc, creditForeign: 0,
                costCenter, currency, exchangeRate: effRate, isPosted
            });
            txns.push({
                date: v.date, time: time, ref: refNo, type: 'multi-receipt', typeLabel: 'سند قبض مجمع',
                account: 'حسابات فرعية متعددة', counterAccount: mainAcc,
                statement: v.description || 'قبض مجمع',
                additionalNote: v.description || 'سند قبض مجمع',
                debit: 0, credit: valLoc, 
                debitForeign: 0, creditForeign: valFc,
                costCenter, currency, exchangeRate: effRate, isPosted
            });
        }
    });

    // 2c. Multi-Payments
    const rawMultiPayments = loadSourceTable('erp_payments_v1');
    rawMultiPayments.forEach(v => {
        if (v.voucherNo && !String(v.voucherNo).startsWith('MV-') && !String(v.voucherNo).startsWith('MV17')) {
            v.id = v.voucherNo;
        } else if (v.id && !String(v.id).startsWith('MV-') && !String(v.id).startsWith('MV17')) {
            v.voucherNo = v.id;
        }
    });
    const multiPayments = rawMultiPayments;
    multiPayments.forEach(v => {
        const costCenter = v.costCenter || 'بدون مركز';
        const currency = v.currency || 'SDG';
        const time = v.time || timeNow;
        const isPosted = v.isPosted !== false;
        const mainAcc = resolveAccount(v.fromAccount || v.mainAccount || v.withdrawalAccount || 'safe-001', 'safe-001');
        const refNo = (v.voucherNo && !String(v.voucherNo).startsWith('MV-')) ? v.voucherNo : ((v.id && !String(v.id).startsWith('MV-')) ? v.id : (v.voucherNo || v.id));

        const rate = parseNum(v.exchangeRate || 1);
        const effRate = getEffectiveRate(v, rate);
        const isBaseSDG = (currency === 'SDG');

        if (v.items && v.items.length > 0) {
            v.items.forEach(item => {
                if (!item) return;
                const pms = (item.paymentMethods && item.paymentMethods.length > 0) ? item.paymentMethods : [item.paymentMethod || 'cash'];
                const itemAcct = resolveAccount(item.accountId || item.account || item.accountName, 'unknown');
                const itemTotal = parseNum(item.amount);

                let cashAmt = parseNum(item.cashAmount);
                let bankAmt = parseNum(item.bankAmount);
                let chequeAmt = parseNum(item.chequeAmount);

                if (itemTotal > 0 && cashAmt <= 0 && bankAmt <= 0 && chequeAmt <= 0) {
                    if (pms.includes('bank')) bankAmt = itemTotal;
                    else if (pms.includes('cheque')) chequeAmt = itemTotal;
                    else cashAmt = itemTotal;
                }
                
                // Cash Portion
                if ((pms.includes('cash') || cashAmt > 0) && cashAmt > 0) {
                    const amtLoc = isBaseSDG ? cashAmt : cashAmt * effRate;
                    const amtFc = isBaseSDG ? (cashAmt / effRate) : cashAmt;
                    const safeAcct = resolveAccount(item.cashSafe || mainAcc, mainAcc);
                    const stmt = item.cashStatement || item.statement || v.description || 'صرف نقدية';

                    // Recipient Account (Debit)
                    txns.push({
                        date: v.date, time: time, ref: refNo, type: 'multi-payment', typeLabel: 'سند صرف مجمع',
                        account: itemAcct, counterAccount: safeAcct,
                        statement: stmt,
                        additionalNote: stmt,
                        debit: amtLoc, credit: 0, 
                        debitForeign: amtFc, creditForeign: 0,
                        costCenter: item.costCenter || costCenter, currency, exchangeRate: effRate, isPosted
                    });
                    
                    // Safe Account (Credit)
                    txns.push({
                        date: v.date, time: time, ref: refNo, type: 'multi-payment', typeLabel: 'سند صرف مجمع',
                        account: safeAcct, counterAccount: itemAcct,
                        statement: v.description || stmt,
                        additionalNote: v.description || stmt,
                        debit: 0, credit: amtLoc, 
                        debitForeign: 0, creditForeign: amtFc,
                        costCenter: item.costCenter || costCenter, currency, exchangeRate: effRate, isPosted
                    });
                }

                // Bank Transfer Portion
                if ((pms.includes('bank') || bankAmt > 0) && bankAmt > 0) {
                    const transfers = (item.bankTransfers && item.bankTransfers.length > 0) ? item.bankTransfers : [{ amount: bankAmt, bankName: item.bankName, transferNo: item.transferNo, statement: item.bankStatement || '' }];
                    transfers.forEach(bt => {
                        const amt = parseNum(bt.amount || bankAmt);
                        if (amt <= 0) return;
                        const amtLoc = isBaseSDG ? amt : amt * effRate;
                        const amtFc = isBaseSDG ? (amt / effRate) : amt;
                        const bankAcct = resolveAccount(bt.bankName || mainAcc, mainAcc);
                        const stmt = bt.statement || item.statement || v.description || 'صرف تحويل بنكي';

                        // Recipient Account (Debit)
                        txns.push({
                            date: v.date, time: time, ref: refNo, type: 'multi-payment', typeLabel: 'سند صرف مجمع',
                            account: itemAcct, counterAccount: bankAcct,
                            statement: stmt,
                            additionalNote: stmt,
                            debit: amtLoc, credit: 0, 
                            debitForeign: amtFc, creditForeign: 0,
                            costCenter: item.costCenter || costCenter, currency, exchangeRate: effRate, isPosted
                        });
                        
                        // Bank Account (Credit)
                        txns.push({
                            date: v.date, time: time, ref: refNo, type: 'multi-payment', typeLabel: 'سند صرف مجمع',
                            account: bankAcct, counterAccount: itemAcct,
                            statement: v.description || stmt,
                            additionalNote: v.description || stmt,
                            debit: 0, credit: amtLoc, 
                            debitForeign: 0, creditForeign: amtFc,
                            costCenter: item.costCenter || costCenter, currency, exchangeRate: effRate, isPosted
                        });
                    });
                }

                // Cheque Portion
                if ((pms.includes('cheque') || chequeAmt > 0) && chequeAmt > 0) {
                    const cheques = (item.cheques && item.cheques.length > 0) ? item.cheques : [{ amount: chequeAmt, chequeBank: item.chequeBank, chequeNo: item.chequeNo || item.checkNo, chequeDate: item.chequeDate || item.checkDate, statement: item.chequeStatement || '' }];
                    cheques.forEach(ch => {
                        const amt = parseNum(ch.amount || chequeAmt);
                        if (amt <= 0) return;
                        const amtLoc = isBaseSDG ? amt : amt * effRate;
                        const amtFc = isBaseSDG ? (amt / effRate) : amt;
                        const chequeAcct = resolveAccount(ch.chequeBank || 'banks-cheques', 'banks-cheques');
                        const stmt = ch.statement || item.statement || v.description || 'صرف شيك';

                        // Recipient Account (Debit)
                        txns.push({
                            date: v.date, time: time, ref: refNo, type: 'multi-payment', typeLabel: 'سند صرف مجمع',
                            account: itemAcct, counterAccount: chequeAcct,
                            statement: stmt,
                            additionalNote: stmt,
                            debit: amtLoc, credit: 0, 
                            debitForeign: amtFc, creditForeign: 0,
                            costCenter: item.costCenter || costCenter, currency, exchangeRate: effRate, isPosted
                        });
                        
                        // Cheque Account (Credit)
                        txns.push({
                            date: v.date, time: time, ref: refNo, type: 'multi-payment', typeLabel: 'سند صرف مجمع',
                            account: chequeAcct, counterAccount: itemAcct,
                            statement: v.description || stmt,
                            additionalNote: v.description || stmt,
                            debit: 0, credit: amtLoc, 
                            debitForeign: 0, creditForeign: amtFc,
                            costCenter: item.costCenter || costCenter, currency, exchangeRate: effRate, isPosted
                        });
                    });
                }
            });
        } else {
            // Fallback for old/empty items vouchers
            const totalAmount = parseNum(v.totalAmount);
            const valLoc = isBaseSDG ? totalAmount : totalAmount * effRate;
            const valFc = isBaseSDG ? (totalAmount / effRate) : totalAmount;
            txns.push({
                date: v.date, time: time, ref: refNo, type: 'multi-payment', typeLabel: 'سند صرف مجمع',
                account: mainAcc, counterAccount: 'حسابات فرعية متعددة',
                statement: v.description || 'صرف مجمع',
                additionalNote: v.description || 'سند صرف مجمع',
                debit: 0, credit: valLoc, 
                debitForeign: 0, creditForeign: valFc,
                costCenter, currency, exchangeRate: effRate, isPosted
            });
            txns.push({
                date: v.date, time: time, ref: refNo, type: 'multi-payment', typeLabel: 'سند صرف مجمع',
                account: 'حسابات فرعية متعددة', counterAccount: mainAcc,
                statement: v.description || 'صرف مجمع',
                additionalNote: v.description || 'سند صرف مجمع',
                debit: valLoc, credit: 0, 
                debitForeign: valFc, creditForeign: 0,
                costCenter, currency, exchangeRate: effRate, isPosted
            });
        }
    });

    // 3. Journal Vouchers
    const jvs = JSON.parse(localStorage.getItem('erp_journal_vouchers_v1')) || [];
    jvs.forEach(v => {
        if (!v.lines) return;
        const time = v.time || timeNow;
        const isPosted = v.isPosted !== false;
        v.lines.forEach(line => {
            const costCenter = line.costCenter || v.costCenter || 'بدون مركز';
            const currency = line.currency || v.currency || 'SDG';

            const rate = parseNum(line.rate || 1);
            const effRate = getEffectiveRate(v, rate);
            const isBaseSDG = (currency === 'SDG');
            const deb = parseNum(line.debit);
            const cred = parseNum(line.credit);
            const debLoc = isBaseSDG ? deb : deb * rate;
            const debFc = isBaseSDG ? (debLoc / effRate) : deb;
            const credLoc = isBaseSDG ? cred : cred * rate;
            const credFc = isBaseSDG ? (credLoc / effRate) : cred;

            txns.push({
                date: v.date, time: time, ref: v.id, type: 'jv', typeLabel: 'قيد يومي',
                account: line.account, counterAccount: '-',
                statement: 'قيد يومي #' + (v.voucherNo || v.id),
                additionalNote: v.statement || line.note || 'قيد يومي',
                debit: debLoc, credit: credLoc, 
                debitForeign: debFc, creditForeign: credFc,
                costCenter, currency,
                exchangeRate: effRate,
                isPosted: isPosted
            });
        });
    });

    // 4. Sales Invoices
    const sales = (JSON.parse(localStorage.getItem('erp_sales_invoices_v1')) || []).filter(x => !x.deleted && !x.isGDN);
    sales.forEach(inv => {
        let total = parseNum(inv.totalAmount || inv.total || inv.grandTotal);
        if (total === 0 && inv.items && inv.items.length > 0) {
            total = inv.items.reduce((sum, item) => sum + (parseNum(item.total) || parseNum(item.quantity) * parseNum(item.price)), 0);
            total += parseNum(inv.laborCost || 0) + parseNum(inv.transportCost || 0) + parseNum(inv.additions || 0) + parseNum(inv.taxAmt || 0) - parseNum(inv.discountAmt || 0);
        }
        if (!total) return;
        const costCenter = inv.costCenter || 'بدون مركز';
        const currency = inv.currency || 'SDG';
        const time = inv.time || timeNow;
        const refNo = inv.invoiceNo || inv.id;
        const customerAcct = inv.customerId || inv.customer;
        const isPosted = inv.isPosted !== false;

        const rate = parseNum(inv.exchangeRate || 1);
        const effRate = getEffectiveRate(inv, rate);
        const isBaseSDG = (currency === 'SDG');
        const amtLoc = isBaseSDG ? total : total * rate;
        const amtFc = isBaseSDG ? (total / effRate) : total;

        txns.push({
            date: inv.date, time: time, ref: refNo, type: 'invoice', typeLabel: 'مبيعات',
            account: customerAcct, counterAccount: 'revenue-sales',
            statement: 'فاتورة مبيعات #' + refNo,
            additionalNote: `مبيعات آجلة — ${inv.customerName || inv.customer || ''}`,
            debit: amtLoc, credit: 0, 
            debitForeign: amtFc, creditForeign: 0,
            costCenter, currency,
            exchangeRate: effRate,
            isPosted: isPosted
        });
        txns.push({
            date: inv.date, time: time, ref: refNo, type: 'invoice', typeLabel: 'مبيعات',
            account: 'revenue-sales', counterAccount: customerAcct,
            statement: 'فاتورة مبيعات #' + refNo,
            additionalNote: `إيرادات — ${inv.customerName || inv.customer || ''}`,
            debit: 0, credit: amtLoc, 
            debitForeign: 0, creditForeign: amtFc,
            costCenter, currency,
            exchangeRate: effRate,
            isPosted: isPosted
        });

        if (inv.paymentMethod === 'hybrid' || inv.paymentMethod === 'multipay') {
            // A. Cash Safe Portion
            const cash = parseNum(inv.cashAmount || 0);
            if (cash > 0) {
                const cashLoc = isBaseSDG ? cash : cash * rate;
                const cashFc = isBaseSDG ? (cashLoc / effRate) : cash;
                const paymentAcct = inv.paymentAccountId || 'safe-001';
                txns.push({
                    date: inv.date, time: time, ref: refNo + '-PAID', type: 'receipt', typeLabel: 'سداد فاتورة',
                    account: paymentAcct, counterAccount: customerAcct,
                    statement: 'استلام نقدية (نقداً)',
                    additionalNote: 'سداد نقدي مع الفاتورة',
                    debit: cashLoc, credit: 0, 
                    debitForeign: cashFc, creditForeign: 0,
                    costCenter, currency,
                    exchangeRate: effRate,
                    isPosted: isPosted
                });
                txns.push({
                    date: inv.date, time: time, ref: refNo + '-PAID', type: 'receipt', typeLabel: 'سداد فاتورة',
                    account: customerAcct, counterAccount: paymentAcct,
                    statement: 'استلام نقدية (نقداً)',
                    additionalNote: 'سداد نقدي مع الفاتورة',
                    debit: 0, credit: cashLoc, 
                    debitForeign: 0, creditForeign: cashFc,
                    costCenter, currency,
                    exchangeRate: effRate,
                    isPosted: isPosted
                });
            }
            // B. Bank Transfer Portions
            if (inv.bankTransfers && inv.bankTransfers.length > 0) {
                inv.bankTransfers.forEach((bt, idx) => {
                    const amt = parseNum(bt.amount || 0);
                    if (amt > 0) {
                        const amtLocBt = isBaseSDG ? amt : amt * rate;
                        const amtFcBt = isBaseSDG ? (amtLocBt / effRate) : amt;
                        const bankAcct = bt.bankAccountId || 'bank-001';
                        txns.push({
                            date: inv.date, time: time, ref: `${refNo}-BT${idx+1}`, type: 'receipt', typeLabel: 'سداد فاتورة',
                            account: bankAcct, counterAccount: customerAcct,
                            statement: `تحويل بنكي مرجع #${bt.reference || ''}`,
                            additionalNote: 'سداد تحويل بنكي مع الفاتورة',
                            debit: amtLocBt, credit: 0, 
                            debitForeign: amtFcBt, creditForeign: 0,
                            costCenter, currency,
                            exchangeRate: effRate,
                            isPosted: isPosted
                        });
                        txns.push({
                            date: inv.date, time: time, ref: `${refNo}-BT${idx+1}`, type: 'receipt', typeLabel: 'سداد فاتورة',
                            account: customerAcct, counterAccount: bankAcct,
                            statement: `تحويل بنكي مرجع #${bt.reference || ''}`,
                            additionalNote: 'سداد تحويل بنكي مع الفاتورة',
                            debit: 0, credit: amtLocBt, 
                            debitForeign: 0, creditForeign: amtFcBt,
                            costCenter, currency,
                            exchangeRate: effRate,
                            isPosted: isPosted
                        });
                    }
                });
            }
            // C. Cheque Portions
            if (inv.cheques && inv.cheques.length > 0) {
                inv.cheques.forEach((ch, idx) => {
                    const amt = parseNum(ch.amount || 0);
                    if (amt > 0) {
                        const amtLocCh = isBaseSDG ? amt : amt * rate;
                        const amtFcCh = isBaseSDG ? (amtLocCh / effRate) : amt;
                        const chequeAcct = 'cheques-receivable';
                        txns.push({
                            date: inv.date, time: time, ref: `${refNo}-CH${idx+1}`, type: 'receipt', typeLabel: 'سداد فاتورة',
                            account: chequeAcct, counterAccount: customerAcct,
                            statement: `شيك رقم #${ch.chequeNo || ''} استحقاق ${ch.dueDate || ''}`,
                            additionalNote: 'سداد شيك مع الفاتورة',
                            debit: amtLocCh, credit: 0, 
                            debitForeign: amtFcCh, creditForeign: 0,
                            costCenter, currency,
                            exchangeRate: effRate,
                            isPosted: isPosted
                        });
                        txns.push({
                            date: inv.date, time: time, ref: `${refNo}-CH${idx+1}`, type: 'receipt', typeLabel: 'سداد فاتورة',
                            account: customerAcct, counterAccount: chequeAcct,
                            statement: `شيك رقم #${ch.chequeNo || ''} استحقاق ${ch.dueDate || ''}`,
                            additionalNote: 'سداد شيك مع الفاتورة',
                            debit: 0, credit: amtLocCh, 
                            debitForeign: 0, creditForeign: amtFcCh,
                            costCenter, currency,
                            exchangeRate: effRate,
                            isPosted: isPosted
                        });
                    }
                });
            }
        } else 
        if (inv.paymentMethod !== 'credit') {
            const pms = inv.paymentMethods || [inv.paymentMethod];
            let cashAmt = parseFloat(inv.cashAmount) || 0;
            let bankAmt = parseFloat(inv.bankTransfers ? inv.bankTransfers.reduce((s, b) => s + (parseFloat(b.amount) || 0), 0) : inv.bankAmount) || 0;
            let chequeAmt = parseFloat(inv.cheques ? inv.cheques.reduce((s, c) => s + (parseFloat(c.amount) || 0), 0) : inv.chequeAmount) || 0;
            
            const totalForFallback = typeof totalAmt !== 'undefined' ? totalAmt.fc : (typeof amtFc !== 'undefined' ? amtFc : 0);
            
            if (totalForFallback > 0 && cashAmt <= 0 && bankAmt <= 0 && chequeAmt <= 0) {
                if (pms.includes('bank')) bankAmt = totalForFallback;
                else if (pms.includes('cheque')) chequeAmt = totalForFallback;
                else cashAmt = totalForFallback;
            }

            // Cash
            if (cashAmt > 0) {
                const cLoc = typeof isBaseSDG !== 'undefined' && isBaseSDG ? cashAmt : cashAmt * effRate;
                const cFc = typeof isBaseSDG !== 'undefined' && isBaseSDG ? (cashAmt / effRate) : cashAmt;
                const paymentAcct = inv.paymentAccountId || 'safe-001';
                
                let safeName = 'الخزينة';
                try {
                    const allSafes = JSON.parse(localStorage.getItem('erp_safes_v1') || '[]');
                    const sObj = allSafes.find(s => String(s.id) === String(paymentAcct));
                    if (sObj) safeName = sObj.name;
                } catch(e) {}
                
                const stmt = isReturn ? 'سداد مرتجع نقدي' : 'استلام نقدية';
                const addNote = isReturn ? `صرف مبالغ المرتجع من [${safeName}]` : `سداد نقدي مبيعات (${refNo})`;

                txns.push({
                    date: inv.date, time: time, ref: refNo + '-SAL-PAID-C', type: isReturn ? 'payment' : 'receipt', typeLabel: isReturn ? 'سداد مرتجع' : 'سداد فاتورة',
                    account: paymentAcct, counterAccount: customerAcct,
                    statement: stmt, additionalNote: addNote,
                    transferNo: safeName,
                    debit: isReturn ? 0 : cLoc, credit: isReturn ? cLoc : 0,
                    debitForeign: isReturn ? 0 : cFc, creditForeign: isReturn ? cFc : 0,
                    costCenter, currency, exchangeRate: effRate, isPosted
                });
                txns.push({
                    date: inv.date, time: time, ref: refNo + '-SAL-PAID-C', type: isReturn ? 'payment' : 'receipt', typeLabel: isReturn ? 'سداد مرتجع' : 'سداد فاتورة',
                    account: customerAcct, counterAccount: paymentAcct,
                    statement: stmt, additionalNote: addNote,
                    transferNo: safeName,
                    debit: isReturn ? cLoc : 0, credit: isReturn ? 0 : cLoc,
                    debitForeign: isReturn ? cFc : 0, creditForeign: isReturn ? 0 : cFc,
                    costCenter, currency, exchangeRate: effRate, isPosted
                });
            }

            // Bank
            if (bankAmt > 0 && inv.bankTransfers && inv.bankTransfers.length > 0) {
                let allBanks = [];
                try { allBanks = JSON.parse(localStorage.getItem('erp_banks_v1') || '[]'); } catch(e) {}
                inv.bankTransfers.forEach((bt, idx) => {
                    const btFc = parseFloat(bt.amount) || 0;
                    if (btFc <= 0) return;
                    const btLoc = typeof isBaseSDG !== 'undefined' && isBaseSDG ? btFc : btFc * effRate;
                    
                    let bankName = 'البنك';
                    const bObj = allBanks.find(b => String(b.id) === String(bt.bankAccountId));
                    if (bObj) bankName = bObj.name;
                    
                    const stmt = isReturn ? 'سداد مرتجع تحويل بنكي' : 'استلام تحويل بنكي';
                    const addNote = `سداد تحويلة مبيعات (${refNo})`;
                    const trNum = bt.reference || bt.transferNo || '';

                    txns.push({
                        date: inv.date, time: time, ref: refNo + '-SAL-PAID-B' + idx, type: isReturn ? 'payment' : 'receipt', typeLabel: isReturn ? 'سداد مرتجع' : 'سداد فاتورة',
                        account: bt.bankAccountId || 'bank-001', counterAccount: customerAcct,
                        statement: stmt, additionalNote: addNote,
                        transferNo: trNum, bankName: bankName,
                        debit: isReturn ? 0 : btLoc, credit: isReturn ? btLoc : 0,
                        debitForeign: isReturn ? 0 : btFc, creditForeign: isReturn ? btFc : 0,
                        costCenter, currency, exchangeRate: effRate, isPosted
                    });
                    txns.push({
                        date: inv.date, time: time, ref: refNo + '-SAL-PAID-B' + idx, type: isReturn ? 'payment' : 'receipt', typeLabel: isReturn ? 'سداد مرتجع' : 'سداد فاتورة',
                        account: customerAcct, counterAccount: bt.bankAccountId || 'bank-001',
                        statement: stmt, additionalNote: addNote,
                        transferNo: trNum, bankName: bankName,
                        debit: isReturn ? btLoc : 0, credit: isReturn ? 0 : btLoc,
                        debitForeign: isReturn ? btFc : 0, creditForeign: isReturn ? 0 : btFc,
                        costCenter, currency, exchangeRate: effRate, isPosted
                    });
                });
            }

            // Cheque
            if (chequeAmt > 0 && inv.cheques && inv.cheques.length > 0) {
                let allBanks = [];
                try { allBanks = JSON.parse(localStorage.getItem('erp_banks_v1') || '[]'); } catch(e) {}
                inv.cheques.forEach((ch, idx) => {
                    const chFc = parseFloat(ch.amount) || 0;
                    if (chFc <= 0) return;
                    const chLoc = typeof isBaseSDG !== 'undefined' && isBaseSDG ? chFc : chFc * effRate;
                    
                    let bankName = ch.bankName || 'البنك';
                    if (!ch.bankName || ch.bankName === 'بنك غير محدد') {
                        const bObj = allBanks.find(b => String(b.id) === String(ch.bankAccountId));
                        if (bObj) bankName = bObj.name;
                    }
                    
                    const stmt = isReturn ? 'سداد مرتجع شيك' : 'استلام شيك';
                    const addNote = `سداد شيك مبيعات (${refNo})`;
                    const trNum = `شيك (${ch.chequeNo || ''})`;

                    txns.push({
                        date: inv.date, time: time, ref: refNo + '-SAL-PAID-Q' + idx, type: isReturn ? 'payment' : 'receipt', typeLabel: isReturn ? 'سداد مرتجع' : 'سداد فاتورة',
                        account: ch.bankAccountId || 'cheques-receivable', counterAccount: customerAcct,
                        statement: stmt, additionalNote: addNote,
                        transferNo: trNum, bankName: bankName,
                        debit: isReturn ? 0 : chLoc, credit: isReturn ? chLoc : 0,
                        debitForeign: isReturn ? 0 : chFc, creditForeign: isReturn ? chFc : 0,
                        costCenter, currency, exchangeRate: effRate, isPosted
                    });
                    txns.push({
                        date: inv.date, time: time, ref: refNo + '-SAL-PAID-Q' + idx, type: isReturn ? 'payment' : 'receipt', typeLabel: isReturn ? 'سداد مرتجع' : 'سداد فاتورة',
                        account: customerAcct, counterAccount: ch.bankAccountId || 'cheques-receivable',
                        statement: stmt, additionalNote: addNote,
                        transferNo: trNum, bankName: bankName,
                        debit: isReturn ? chLoc : 0, credit: isReturn ? 0 : chLoc,
                        debitForeign: isReturn ? chFc : 0, creditForeign: isReturn ? 0 : chFc,
                        costCenter, currency, exchangeRate: effRate, isPosted
                    });
                });
            }
        }
    });

    // 5. Purchase Invoices
    const purchases = (JSON.parse(localStorage.getItem('erp_purchase_invoices_v1')) || []).filter(x => !x.deleted && !x.isGRN);
    purchases.forEach(inv => {
        let total = parseNum(inv.totalAmount || inv.total || inv.grandTotal);
        if (total === 0 && inv.items && inv.items.length > 0) {
            total = inv.items.reduce((sum, item) => sum + (parseNum(item.total) || parseNum(item.quantity) * parseNum(item.price)), 0);
            total += parseNum(inv.laborCost || 0) + parseNum(inv.transportCost || 0) + parseNum(inv.additions || 0) + parseNum(inv.taxAmt || 0) - parseNum(inv.discountAmt || 0);
        }
        if (!total) return;
        const costCenter = inv.costCenter || 'بدون مركز';
        const currency = inv.currency || 'SDG';
        const time = inv.time || timeNow;
        const refNo = inv.invoiceNo || inv.id;
        const supplierAcct = inv.supplierId || inv.supplier || inv.customer;
        const isPosted = inv.isPosted !== false;

        const rate = parseNum(inv.exchangeRate || 1);
        const effRate = getEffectiveRate(inv, rate);
        const isBaseSDG = (currency === 'SDG');
        const amtLoc = isBaseSDG ? total : total * rate;
        const amtFc = isBaseSDG ? (total / effRate) : total;

        if (inv.isAdjustment) {
            const absAmtLoc = Math.abs(amtLoc);
            const absAmtFc = Math.abs(amtFc);
            const isSurplus = (amtLoc >= 0);

            txns.push({
                date: inv.date, time: time, ref: refNo, type: 'adjustment', typeLabel: 'تسوية مخزنية',
                account: isSurplus ? 'act-inventory' : 'exp-inventory-adjustments',
                counterAccount: isSurplus ? 'exp-inventory-adjustments' : 'act-inventory',
                statement: 'تسوية مخزنية للفروقات #' + refNo,
                additionalNote: inv.notes || 'تسوية مخزنية للفروقات',
                debit: absAmtLoc, credit: 0, 
                debitForeign: absAmtFc, creditForeign: 0,
                costCenter, currency,
                exchangeRate: effRate,
                isPosted: isPosted
            });
            txns.push({
                date: inv.date, time: time, ref: refNo, type: 'adjustment', typeLabel: 'تسوية مخزنية',
                account: isSurplus ? 'exp-inventory-adjustments' : 'act-inventory',
                counterAccount: isSurplus ? 'act-inventory' : 'exp-inventory-adjustments',
                statement: 'تسوية مخزنية للفروقات #' + refNo,
                additionalNote: inv.notes || 'تسوية مخزنية للفروقات',
                debit: 0, credit: absAmtLoc, 
                debitForeign: 0, creditForeign: absAmtFc,
                costCenter, currency,
                exchangeRate: effRate,
                isPosted: isPosted
            });
            return;
        }


        txns.push({
            date: inv.date, time: time, ref: refNo, type: 'purchase', typeLabel: 'مشتريات',
            account: 'exp-purchases', counterAccount: supplierAcct,
            statement: 'فاتورة مشتريات #' + refNo,
            additionalNote: `مشتريات آجلة — ${inv.supplierName || inv.supplier || ''}`,
            debit: amtLoc, credit: 0, 
            debitForeign: amtFc, creditForeign: 0,
            costCenter, currency,
            exchangeRate: effRate,
            isPosted: isPosted
        });
        txns.push({
            date: inv.date, time: time, ref: refNo, type: 'purchase', typeLabel: 'مشتريات',
            account: supplierAcct, counterAccount: 'exp-purchases',
            statement: 'فاتورة مشتريات #' + refNo,
            additionalNote: `مستحقات مورد — ${inv.supplierName || inv.supplier || ''}`,
            debit: 0, credit: amtLoc, 
            debitForeign: 0, creditForeign: amtFc,
            costCenter, currency,
            exchangeRate: effRate,
            isPosted: isPosted
        });

        
        if (inv.paymentMethod !== 'credit') {
            const pms = inv.paymentMethods || [inv.paymentMethod];
            let cashAmt = parseFloat(inv.cashAmount) || 0;
            let bankAmt = parseFloat(inv.bankTransfers ? inv.bankTransfers.reduce((s, b) => s + (parseFloat(b.amount) || 0), 0) : inv.bankAmount) || 0;
            let chequeAmt = parseFloat(inv.cheques ? inv.cheques.reduce((s, c) => s + (parseFloat(c.amount) || 0), 0) : inv.chequeAmount) || 0;

            const totalForFallback = typeof totalAmt !== 'undefined' ? totalAmt.fc : (typeof amtFc !== 'undefined' ? amtFc : 0);
            
            if (totalForFallback > 0 && cashAmt <= 0 && bankAmt <= 0 && chequeAmt <= 0) {
                if (pms.includes('bank')) bankAmt = totalForFallback;
                else if (pms.includes('cheque')) chequeAmt = totalForFallback;
                else cashAmt = totalForFallback;
            }

            // Cash Portion
            if (cashAmt > 0) {
                const cLoc = typeof isBaseSDG !== 'undefined' && isBaseSDG ? cashAmt : cashAmt * effRate;
                const cFc = typeof isBaseSDG !== 'undefined' && isBaseSDG ? (cashAmt / effRate) : cashAmt;
                const paymentAcct = inv.paymentAccountId || 'safe-001';
                
                let safeName = 'الخزينة';
                try {
                    const allSafes = JSON.parse(localStorage.getItem('erp_safes_v1') || '[]');
                    const sObj = allSafes.find(s => String(s.id) === String(paymentAcct));
                    if (sObj) safeName = sObj.name;
                } catch(e) {}
                
                const stmt = (typeof isReturn !== 'undefined' && isReturn) ? 'استرداد نقدية' : 'صرف نقدية';
                const addNote = (typeof isReturn !== 'undefined' && isReturn) ? `استرداد نقدي مع مرتجع الفاتورة من [${safeName}]` : `سداد نقدي مشتريات (${refNo})`;

                txns.push({
                    date: inv.date, time: time, ref: refNo + '-PUR-PAID-C', type: (typeof isReturn !== 'undefined' && isReturn) ? 'receipt' : 'payment', typeLabel: (typeof isReturn !== 'undefined' && isReturn) ? 'استرداد مشتريات' : 'سداد مشتريات',
                    account: paymentAcct, counterAccount: supplierAcct,
                    statement: stmt, additionalNote: addNote,
                    transferNo: safeName,
                    debit: (typeof isReturn !== 'undefined' && isReturn) ? cLoc : 0, credit: (typeof isReturn !== 'undefined' && isReturn) ? 0 : cLoc,
                    debitForeign: (typeof isReturn !== 'undefined' && isReturn) ? cFc : 0, creditForeign: (typeof isReturn !== 'undefined' && isReturn) ? 0 : cFc,
                    costCenter, currency, exchangeRate: effRate, isPosted
                });
                txns.push({
                    date: inv.date, time: time, ref: refNo + '-PUR-PAID-C', type: (typeof isReturn !== 'undefined' && isReturn) ? 'receipt' : 'payment', typeLabel: (typeof isReturn !== 'undefined' && isReturn) ? 'استرداد مشتريات' : 'سداد مشتريات',
                    account: supplierAcct, counterAccount: paymentAcct,
                    statement: stmt, additionalNote: addNote,
                    transferNo: safeName,
                    debit: (typeof isReturn !== 'undefined' && isReturn) ? 0 : cLoc, credit: (typeof isReturn !== 'undefined' && isReturn) ? cLoc : 0,
                    debitForeign: (typeof isReturn !== 'undefined' && isReturn) ? 0 : cFc, creditForeign: (typeof isReturn !== 'undefined' && isReturn) ? cFc : 0,
                    costCenter, currency, exchangeRate: effRate, isPosted
                });
            }

            // Bank Transfers
            if (bankAmt > 0 && inv.bankTransfers && inv.bankTransfers.length > 0) {
                let allBanks = [];
                try { allBanks = JSON.parse(localStorage.getItem('erp_banks_v1') || '[]'); } catch(e) {}
                inv.bankTransfers.forEach((bt, idx) => {
                    const btFc = parseFloat(bt.amount) || 0;
                    if (btFc <= 0) return;
                    const btLoc = typeof isBaseSDG !== 'undefined' && isBaseSDG ? btFc : btFc * effRate;
                    
                    let bankName = 'البنك';
                    const bObj = allBanks.find(b => String(b.id) === String(bt.bankAccountId));
                    if (bObj) bankName = bObj.name;
                    
                    const stmt = (typeof isReturn !== 'undefined' && isReturn) ? 'استرداد تحويل بنكي' : 'صرف تحويل بنكي';
                    const addNote = `سداد تحويلة مشتريات (${refNo})`;
                    const trNum = bt.reference || bt.transferNo || '';

                    txns.push({
                        date: inv.date, time: time, ref: refNo + '-PUR-PAID-B' + idx, type: (typeof isReturn !== 'undefined' && isReturn) ? 'receipt' : 'payment', typeLabel: (typeof isReturn !== 'undefined' && isReturn) ? 'استرداد مشتريات' : 'سداد مشتريات',
                        account: bt.bankAccountId || 'bank-001', counterAccount: supplierAcct,
                        statement: stmt, additionalNote: addNote,
                        transferNo: trNum, bankName: bankName,
                        debit: (typeof isReturn !== 'undefined' && isReturn) ? btLoc : 0, credit: (typeof isReturn !== 'undefined' && isReturn) ? 0 : btLoc,
                        debitForeign: (typeof isReturn !== 'undefined' && isReturn) ? btFc : 0, creditForeign: (typeof isReturn !== 'undefined' && isReturn) ? 0 : btFc,
                        costCenter, currency, exchangeRate: effRate, isPosted
                    });
                    txns.push({
                        date: inv.date, time: time, ref: refNo + '-PUR-PAID-B' + idx, type: (typeof isReturn !== 'undefined' && isReturn) ? 'receipt' : 'payment', typeLabel: (typeof isReturn !== 'undefined' && isReturn) ? 'استرداد مشتريات' : 'سداد مشتريات',
                        account: supplierAcct, counterAccount: bt.bankAccountId || 'bank-001',
                        statement: stmt, additionalNote: addNote,
                        transferNo: trNum, bankName: bankName,
                        debit: (typeof isReturn !== 'undefined' && isReturn) ? 0 : btLoc, credit: (typeof isReturn !== 'undefined' && isReturn) ? btLoc : 0,
                        debitForeign: (typeof isReturn !== 'undefined' && isReturn) ? 0 : btFc, creditForeign: (typeof isReturn !== 'undefined' && isReturn) ? btFc : 0,
                        costCenter, currency, exchangeRate: effRate, isPosted
                    });
                });
            }

            // Cheques
            if (chequeAmt > 0 && inv.cheques && inv.cheques.length > 0) {
                let allBanks = [];
                try { allBanks = JSON.parse(localStorage.getItem('erp_banks_v1') || '[]'); } catch(e) {}
                inv.cheques.forEach((ch, idx) => {
                    const chFc = parseFloat(ch.amount) || 0;
                    if (chFc <= 0) return;
                    const chLoc = typeof isBaseSDG !== 'undefined' && isBaseSDG ? chFc : chFc * effRate;
                    
                    let bankName = ch.bankName || 'البنك';
                    if (!ch.bankName || ch.bankName === 'بنك غير محدد') {
                        const bObj = allBanks.find(b => String(b.id) === String(ch.bankAccountId));
                        if (bObj) bankName = bObj.name;
                    }
                    
                    const stmt = (typeof isReturn !== 'undefined' && isReturn) ? 'استرداد شيك' : 'صرف شيك';
                    const addNote = `سداد شيك مشتريات (${refNo})`;
                    const trNum = `شيك (${ch.chequeNo || ''})`;

                    txns.push({
                        date: inv.date, time: time, ref: refNo + '-PUR-PAID-Q' + idx, type: (typeof isReturn !== 'undefined' && isReturn) ? 'receipt' : 'payment', typeLabel: (typeof isReturn !== 'undefined' && isReturn) ? 'استرداد مشتريات' : 'سداد مشتريات',
                        account: ch.bankAccountId || 'cheques-payable', counterAccount: supplierAcct,
                        statement: stmt, additionalNote: addNote,
                        transferNo: trNum, bankName: bankName,
                        debit: (typeof isReturn !== 'undefined' && isReturn) ? chLoc : 0, credit: (typeof isReturn !== 'undefined' && isReturn) ? 0 : chLoc,
                        debitForeign: (typeof isReturn !== 'undefined' && isReturn) ? chFc : 0, creditForeign: (typeof isReturn !== 'undefined' && isReturn) ? 0 : chFc,
                        costCenter, currency, exchangeRate: effRate, isPosted
                    });
                    txns.push({
                        date: inv.date, time: time, ref: refNo + '-PUR-PAID-Q' + idx, type: (typeof isReturn !== 'undefined' && isReturn) ? 'receipt' : 'payment', typeLabel: (typeof isReturn !== 'undefined' && isReturn) ? 'استرداد مشتريات' : 'سداد مشتريات',
                        account: supplierAcct, counterAccount: ch.bankAccountId || 'cheques-payable',
                        statement: stmt, additionalNote: addNote,
                        transferNo: trNum, bankName: bankName,
                        debit: (typeof isReturn !== 'undefined' && isReturn) ? 0 : chLoc, credit: (typeof isReturn !== 'undefined' && isReturn) ? chLoc : 0,
                        debitForeign: (typeof isReturn !== 'undefined' && isReturn) ? 0 : chFc, creditForeign: (typeof isReturn !== 'undefined' && isReturn) ? chFc : 0,
                        costCenter, currency, exchangeRate: effRate, isPosted
                    });
                });
            }
        }
    });

    // 6. Map source data for checkNo and transferNo extraction
    const allData = [
        ...receipts, ...payments, ...multiReceipts, ...multiPayments, ...jvs, ...sales, ...purchases
    ];
    const dataMap = new Map();
    allData.forEach(d => {
        if(d.id) dataMap.set(d.id, d);
        if(d.invoiceNo) dataMap.set(d.invoiceNo, d);
        if(d.voucherNo) dataMap.set(d.voucherNo, d);
    });

    txns.forEach(t => {
        let baseRef = String(t.ref).replace(/-PAID$/, '').replace(/-BT\d+$/, '').replace(/-CH\d+$/, '');
        let source = dataMap.get(baseRef);
        if (source) {
            t._source = source;
            const isBaseSDG = (t.currency === 'SDG');
            const amt = t.debit || t.credit || 0;
            const matchAmt = (val) => {
                let v = parseFloat(val) || 0;
                return Math.abs(v - amt) < 0.1 || Math.abs((isBaseSDG ? v : v * (t.exchangeRate || 1)) - amt) < 0.1;
            };

            // Process cheques
            if (!t.checkNo && !t.transferNo) {
                if (source.cheques && source.cheques.length > 0) {
                    let ch = source.cheques.find(c => matchAmt(c.amount));
                    if (ch) t.checkNo = (ch.checkNo || ch.chequeNo || '') + (ch.checkBranch || ch.chequeBank ? ` (${ch.checkBranch || ch.chequeBank})` : '');
                } else if (!source.bankTransfers || source.bankTransfers.length === 0) {
                    if (source.checkNo || source.checkNumber || source.chequeNo) {
                        let cNo = source.checkNo || source.checkNumber || source.chequeNo;
                        let cBank = source.checkBranch || source.chequeBank || '';
                        t.checkNo = cBank ? `${cNo} (${cBank})` : cNo;
                    }
                }
            }

            // Process bank transfers
            if (!t.transferNo && !t.checkNo) {
                if (source.bankTransfers && source.bankTransfers.length > 0) {
                    let bt = source.bankTransfers.find(b => matchAmt(b.amount));
                    if (bt) {
                        t.transferNo = (bt.transferNo || '');
                        t.bankName = (bt.bankName || bt.note || '');
                    }
                } else if (!source.cheques || source.cheques.length === 0) {
                    if (source.transferNo || source.mobileTransferNo) {
                        let tr = source.transferNo || source.mobileTransferNo;
                        let note = source.mobileNote || source.bankName || source.note || '';
                        t.transferNo = tr;
                        t.bankName = note;
                    }
                }
            }


            // Process multi-items
            if (source.items && source.items.length > 0) {
                let item = source.items.find(it => it.account === t.account || it.account === t.counterAccount);
                if (item) {
                    if (!t.checkNo && !t.transferNo) {
                        if (item.cheques && item.cheques.length > 0) {
                            let ch = item.cheques.find(c => matchAmt(c.amount));
                            if (ch) t.checkNo = (ch.chequeNo || ch.checkNo || '') + (ch.chequeBank || ch.checkBranch ? ` (${ch.chequeBank || ch.checkBranch})` : '');
                        } else if (!item.bankTransfers || item.bankTransfers.length === 0) {
                            if (item.checkNo || item.chequeNo) {
                                t.checkNo = (item.checkNo || item.chequeNo) + (item.chequeBank || item.checkBranch ? ` (${item.chequeBank || item.checkBranch})` : '');
                            }
                        }
                    }

                    if (!t.transferNo && !t.checkNo) {
                        if (item.bankTransfers && item.bankTransfers.length > 0) {
                            let bt = item.bankTransfers.find(b => matchAmt(b.amount));
                            if (bt) {
                                t.transferNo = (bt.transferNo || '');
                                t.bankName = (bt.bankName || bt.note || '');
                            }
                        } else if (!item.cheques || item.cheques.length === 0) {
                            if (item.transferNo) {
                                t.transferNo = item.transferNo;
                                t.bankName = item.bankName || item.note || '';
                            }
                        }
                    }
                }
            }
        }
    });

    return txns;
}

function getAccountName(id) {
    if(id === 'ALL') return 'جميع الحسابات';
    if(id === '-' || !id) return '-';
    
    let idStr = String(id).trim();
    let idLower = idStr.toLowerCase();
    
    const sysMap = {
        'exp-purchases': 'المشتريات',
        'revenue-sales': 'إيرادات المبيعات',
        'cost-purchases': 'تكلفة المشتريات (مخزون)',
        'act-inventory': 'حساب المخزون',
        'exp-inventory-adjustments': 'تسويات المخزون',
        'cheques-receivable': 'شيكات برسم التحصيل',
        'discount-permitted': 'خصم مسموح به',
        'discount-received': 'خصم مكتسب',
        'vat-collected': 'ضريبة مبيعات',
        'vat-paid': 'ضريبة مشتريات'
    };
    if (sysMap[idLower]) return sysMap[idLower];
    
    // 1. Fast O(1) cache lookup
    if (ACCOUNT_NAME_CACHE.has(idLower)) return ACCOUNT_NAME_CACHE.get(idLower);
    
    // 2. Try without prefix
    let cleanId = idLower.replace(/^[a-zA-Z]+\s*[-_:/]\s*/, '').trim();
    if (cleanId && ACCOUNT_NAME_CACHE.has(cleanId)) return ACCOUNT_NAME_CACHE.get(cleanId);
    
    // 3. Fallback: return cleaned ID
    return cleanId || idStr;
}
var ACCOUNT_NAME_CACHE = new Map();


function parseNum(val) { const n = parseFloat(val); return isNaN(n) ? 0 : n; }


/* ─── INJECTED ACCOUNTS BUILDER ─── */
var ALL_ACCOUNTS = [];
function buildAccountsList() {
    ALL_ACCOUNTS = [{ id: 'ALL', name: 'جميع الحسابات', icon: '📊', type: 'عام' }];
    
    const accounts = (JSON.parse(localStorage.getItem('erp_accounts_v1')) || []).filter(x => !x.deleted);
    accounts.forEach(a => ALL_ACCOUNTS.push({ id: `exp-${a.id}`, name: a.name, icon: '📝', type: 'عام' }));
    
    const safes = (JSON.parse(localStorage.getItem('erp_safes_v1')) || []).filter(x => !x.deleted);
    safes.forEach(s => ALL_ACCOUNTS.push({ id: `safe-${s.id}`, name: s.safeName || s.name, icon: '💰', type: 'صندوق' }));
    
    const banks = (JSON.parse(localStorage.getItem('erp_banks_v1')) || []).filter(x => !x.deleted);
    banks.forEach(b => ALL_ACCOUNTS.push({ id: `bank-${b.id}`, name: b.bankName || b.name, icon: '🏦', type: 'بنك' }));
    
    const custs = (JSON.parse(localStorage.getItem('erp_customers_v1')) || []).filter(x => !x.deleted);
    const sups  = (JSON.parse(localStorage.getItem('erp_suppliers_v1')) || []).filter(x => !x.deleted);
    custs.forEach(c => ALL_ACCOUNTS.push({ id: `cust-${c.id}`, name: c.name, icon: '👤', type: 'عميل' }));
    sups.forEach(s  => ALL_ACCOUNTS.push({ id: `supp-${s.id}`, name: s.name, icon: '🏭', type: 'مورد' }));

    // Build O(1) lookup cache
    ACCOUNT_NAME_CACHE = new Map();
    ALL_ACCOUNTS.forEach(a => {
        const idLower = String(a.id).toLowerCase();
        ACCOUNT_NAME_CACHE.set(idLower, a.name);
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


let currentTableWidth = 100;
function setTableWidth(percent) {
    currentTableWidth = percent;
    const tableContainer = document.querySelector('.table-responsive table') || document.querySelector('table');
    if (tableContainer) {
        tableContainer.style.width = percent + '%';
        if (percent < 100) {
            tableContainer.style.margin = '0 auto';
        }
    }
}

let currentRowHeight = 'normal';
function setRowHeight(mode) {
    currentRowHeight = mode;
    const tbody = document.querySelector('tbody');
    if (tbody) {
        const tds = tbody.querySelectorAll('td');
        let pad = '8px';
        if (mode === 'compact') pad = '4px';
        if (mode === 'comfortable') pad = '12px';
        if (mode === 'spacious') pad = '16px';
        tds.forEach(td => td.style.padding = pad);
    }
}

// Helper for font size steps
const FONT_SIZE_STEPS = [
    { label: '8', rem: 0.65 },
    { label: '9', rem: 0.72 },
    { label: '10', rem: 0.8 },
    { label: '11', rem: 0.85 },
    { label: '12', rem: 0.9 },
    { label: '14', rem: 1.0 },
    { label: '16', rem: 1.15 },
    { label: '18', rem: 1.3 },
    { label: '20', rem: 1.45 },
    { label: '24', rem: 1.7 },
    { label: '28', rem: 2.0 }
];

function stepFontSize(direction) {
    const sel = document.getElementById('col-fs-select');
    if (!sel) return;
    let curIdx = sel.selectedIndex;
    if (direction > 0 && curIdx < sel.options.length - 1) {
        sel.selectedIndex = curIdx + 1;
    } else if (direction < 0 && curIdx > 0) {
        sel.selectedIndex = curIdx - 1;
    }
    const val = parseFloat(sel.value);
    updateSelectedCol('fs', val);
}

function setColumnFontSize(val) {
    updateSelectedCol('fs', parseFloat(val));
}

function setColumnNumberFont(fontVal) {
    updateSelectedCol('numFont', fontVal);
}

function setNegativeNumberFormat(formatVal) {
    updateSelectedCol('negFormat', formatVal);
}

let currentMargins = 'normal';
function setPageMargins(mode) {
    currentMargins = mode;
    if (typeof applyPaperSimulation === 'function') {
        applyPaperSimulation(null, null, mode);
    } else {
        updatePageCss();
    }
}
window.saveCurrentPreset = saveCurrentPreset;
window.applyPreset = applyPreset;
window.loadPreset = loadPreset;
window.resetPresetToFactory = resetPresetToFactory;
window.resetAllPresetsToFactory = resetAllPresetsToFactory;
window.addNewPresetPrompt = addNewPresetPrompt;
window.renderPresetsManagementList = renderPresetsManagementList;


window.plHandleArrowMove = function(e, idx, dir) {
    e.preventDefault();
    e.stopPropagation();
    
    const pos = columnOrder.indexOf(idx);
    if (pos < 0) return;
    
    // Find visible indices
    const visibleIndices = columnOrder.filter(i => {
        const conf = columnConfigs[i] || { visible: true };
        return conf.visible !== false;
    });
    
    const visiblePos = visibleIndices.indexOf(idx);
    if (visiblePos === -1) return;
    
    const newVisiblePos = visiblePos + dir;
    if (newVisiblePos < 0 || newVisiblePos >= visibleIndices.length) return;
    
    const targetColIndex = visibleIndices[newVisiblePos];
    const targetPos = columnOrder.indexOf(targetColIndex);
    
    if (targetPos === -1) return;
    
    const temp = columnOrder[pos];
    columnOrder[pos] = columnOrder[targetPos];
    columnOrder[targetPos] = temp;
    
    selectedColIndex = idx;
    renderTable();
    renderSettingsPanel();
    if (typeof showToast === 'function') showToast('�� ����� ������', 'info');
};


/* ── Context Menu & Voucher Drilldown for Preview Ledger ── */
document.addEventListener('contextmenu', function(e) {
    const table = e.target.closest('#preview-table, .excel-table');
    if (!table) return;

    const tr = e.target.closest('tr');
    const td = e.target.closest('td');
    if (!tr && !td) return;

    if (e.target.closest('th')) return;

    e.preventDefault();

    let txnType = (tr ? (tr.dataset.txnType || tr.dataset.type) : '') || (td ? (td.dataset.txnType || td.dataset.type) : '') || '';
    let txnRef = (tr ? (tr.dataset.txnRef || tr.dataset.ref) : '') || (td ? (td.dataset.txnRef || td.dataset.ref) : '') || '';

    if ((!txnRef || txnRef === '-') && tr) {
        const refEl = tr.querySelector('[data-col-idx="1"], .ref-cell');
        if (refEl) txnRef = refEl.innerText.trim();
    }

    const menu = document.getElementById('preview-context-menu');
    if (!menu) return;

    const drillEl = document.getElementById('preview-ctx-drilldown');
    if (drillEl) {
        if (txnRef && txnRef !== '-' && txnRef !== 'OPENING' && txnRef !== 'الرصيد الافتتاحي') {
            drillEl.style.opacity = '1';
            drillEl.style.pointerEvents = 'auto';
            let cleanDispRef = String(txnRef).replace(/-(PUR|SAL)-PAID.*|-PAID.*|-BT\d+|-CH\d+$/i, '').trim();
            drillEl.innerHTML = `<span>🔗 الذهاب إلى أصل السند: <strong style="color:#38bdf8; background:rgba(56,189,248,0.18); padding:2px 8px; border-radius:6px;">${cleanDispRef}</strong></span><span style="color:#38bdf8; font-size:0.8rem;">◀</span>`;
            drillEl.onclick = (ev) => {
                ev.stopPropagation();
                menu.style.display = 'none';
                if (typeof window.navigateToOriginalVoucher === 'function') {
                    window.navigateToOriginalVoucher(txnType, txnRef);
                } else {
                    let targetUrl = `single-cash-payment.php?id=${encodeURIComponent(cleanDispRef)}`;
                    if (typeof showToast === 'function') showToast(`🚀 جاري فتح أصل السند: ${cleanDispRef}`, 'info');
                    window.open(targetUrl, '_blank');
                }
            };
        } else {
            drillEl.style.opacity = '0.5';
            drillEl.style.pointerEvents = 'none';
            drillEl.innerHTML = `<span>🔗 الذهاب إلى أصل السند (غير محدد)</span><span style="color:#64748b; font-size:0.8rem;">◀</span>`;
            drillEl.onclick = null;
        }
    }

    let posX = e.clientX;
    let posY = e.clientY;
    const menuWidth = 260;
    const menuHeight = 80;
    if (posX + menuWidth > window.innerWidth) posX = window.innerWidth - menuWidth - 15;
    if (posY + menuHeight > window.innerHeight) posY = window.innerHeight - menuHeight - 15;

    menu.style.left = Math.max(10, posX) + 'px';
    menu.style.top = Math.max(10, posY) + 'px';
    menu.style.display = 'block';
});

document.addEventListener('click', function(e) {
    const menu = document.getElementById('preview-context-menu');
    if (menu && menu.style.display !== 'none' && !menu.contains(e.target)) {
        menu.style.display = 'none';
    }
});
