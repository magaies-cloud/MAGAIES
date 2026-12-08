// js/preview-balances.js - Pro Studio Edition

const PRESETS_STORAGE_KEY = 'balances_preview_presets_v32';
const MAX_PRESETS_LIMIT = 12;

function getBalancesUserPresetsKey() {
    try {
        const u = JSON.parse(localStorage.getItem('user') || '{}');
        const uid = String(u.id || u.user_id || u.username || 'default').replace(/[^a-zA-Z0-9_-]/g, '_');
        return 'balances_user_custom_presets_v32_u_' + uid;
    } catch (e) {
        return 'balances_user_custom_presets_v32_u_default';
    }
}
let currentData = [];
let filteredData = [];
let currentPresetIndex = 0;
let selectedColIndex = null;
let currentTheme = '';
let currentFont = 'font-ultra';
let currentPaperSize = 'A4';
let currentOrientation = 'portrait';
let showHeaderLogo = true;
let showHeaderInfo = true;
let isLongPressTriggered = false;
let longPressInterval = null;

window.currentSelectedPartnerId = null;
window.currentSelectedPartnerType = null;
window.currentSelectedPartnerName = '';

window.goToPartnerLedgerFromPreview = function() {
    if (!window.currentSelectedPartnerId && !window.currentSelectedPartnerName) return;
    const partnerCtxMenu = document.getElementById('partnerContextMenu');
    if (partnerCtxMenu) partnerCtxMenu.style.display = 'none';

    let accId = window.currentSelectedPartnerId || '';
    if (accId && !accId.startsWith('cust-') && !accId.startsWith('supp-') && !accId.startsWith('acc-')) {
        const type = (window.currentSelectedPartnerType || 'CUST').toLowerCase();
        accId = (type === 'supp' ? 'supp-' : 'cust-') + accId;
    }

    const url = `general-ledger.php?accountId=${encodeURIComponent(accId)}&partner_id=${encodeURIComponent(window.currentSelectedPartnerId)}&name=${encodeURIComponent(window.currentSelectedPartnerName)}&autoRun=1`;
    if (window.parent && window.parent !== window) {
        window.parent.location.href = url;
    } else {
        window.location.href = url;
    }
};

document.addEventListener('click', function(e) {
    const partnerCtxMenu = document.getElementById('partnerContextMenu');
    if (partnerCtxMenu && !partnerCtxMenu.contains(e.target)) {
        partnerCtxMenu.style.display = 'none';
    }
});

// Default column definitions with exact field mapping
const baseColumns = [
    { idx: 0, defaultLabel: "اسم الحساب", field: "name", isNum: false },
    { idx: 1, defaultLabel: "رقم الهاتف", field: "phone", isNum: false },
    { idx: 2, defaultLabel: "الرقم الضريبي", field: "taxNumber", isNum: false },
    { idx: 3, defaultLabel: "العملة", field: "currency", isNum: false },
    { idx: 4, defaultLabel: "مدين أجنبي (لنا)", field: "endingDebitForeign", isNum: true },
    { idx: 5, defaultLabel: "دائن أجنبي (له)", field: "endingCreditForeign", isNum: true },
    { idx: 6, defaultLabel: "مدين محلي (لنا)", field: "endingDebitLocal", isNum: true },
    { idx: 7, defaultLabel: "دائن محلي (له)", field: "endingCreditLocal", isNum: true },
    { idx: 8, defaultLabel: "رصيد (محلي)", field: "balanceLocal", isNum: true },
    { idx: 9, defaultLabel: "رصيد (أجنبي)", field: "balanceForeign", isNum: true },
    { idx: 10, defaultLabel: "ملاحظات / حالة", field: "notes", isNum: false },
    { idx: 11, defaultLabel: "سعر الصرف", field: "exchangeRate", isNum: true }
];

function getRawFieldValue(row, field) {
    if (!row) return '';
    if (field === 'name') return row.name || row.account_name || row.accountName || '';
    if (field === 'phone') return String(row.phone || '').replace(/,/g, '').replace(/\.00$/, '').trim();
    if (field === 'taxNumber') return row.taxNumber || row.tax_number || row.taxNo || '';
    if (field === 'currency') return row.currency || 'SDG';
    
    if (field === 'endingDebitForeign') return row.endingDebitForeign !== undefined ? row.endingDebitForeign : row.total_dr_foreign;
    if (field === 'endingCreditForeign') return row.endingCreditForeign !== undefined ? row.endingCreditForeign : row.total_cr_foreign;
    if (field === 'endingDebitLocal') return row.endingDebitLocal !== undefined ? row.endingDebitLocal : row.total_dr;
    if (field === 'endingCreditLocal') return row.endingCreditLocal !== undefined ? row.endingCreditLocal : row.total_cr;
    
    if (field === 'balanceLocal') {
        const dr = (row.endingDebitLocal !== undefined ? row.endingDebitLocal : row.total_dr) || 0;
        const cr = (row.endingCreditLocal !== undefined ? row.endingCreditLocal : row.total_cr) || 0;
        return dr - cr;
    }
    if (field === 'balanceForeign') {
        const drF = (row.endingDebitForeign !== undefined ? row.endingDebitForeign : row.total_dr_foreign) || 0;
        const crF = (row.endingCreditForeign !== undefined ? row.endingCreditForeign : row.total_cr_foreign) || 0;
        return drF - crF;
    }
    if (field === 'exchangeRate') { const r = parseFloat(row.exchangeRate || window.SYSTEM_USD_RATE || localStorage.getItem('erp_usd_rate') || 600) || 600; return r > 0 ? r : '-'; }
    if (field === 'notes') return row.notes || row.status || (row.type === 'CUST' ? 'عميل' : (row.type === 'SUPP' ? 'مورد' : ''));
    
    return row[field] !== undefined ? row[field] : '';
}

let columnOrder = [0, 10, 1, 6, 7, 8, 11, 4, 5, 9, 2, 3];
let columnConfigs = {};

function loadCompanyHeader() {
    try {
        let cfg = {};
        try { cfg = JSON.parse(localStorage.getItem('erp_settings_v1') || '{}'); } catch(e){}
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
        
        const dateLbl = document.getElementById('report-date-lbl');
        if (dateLbl) {
            const today = new Date();
            dateLbl.innerText = 'تاريخ التقرير: ' + today.toLocaleDateString('ar-EG');
        }
    } catch(e) { console.error('Error loading company header', e); }
}

document.addEventListener('DOMContentLoaded', async () => {
    loadCompanyHeader();
    
    let attempts = 0;
    const pollTimer = setInterval(() => {
        attempts++;
        loadCompanyHeader();
        if (attempts > 15) clearInterval(pollTimer);
    }, 300);

    window.addEventListener('DBReady', loadCompanyHeader);

    // Load Table Data (Direct Parent Sync + Storage Fallback)
    const isValidBalancesArray = (arr) => Array.isArray(arr) && arr.length > 0 && !arr.some(r => String(r?.name || '').includes('شركة تجريبية')) && arr.some(r => r && (r.endingDebitLocal !== undefined || r.endingCreditLocal !== undefined || r.type === 'CUST' || r.type === 'SUPP'));
    async function resolveBalancesPreviewRows() {
        try {
            if (window.parent && window.parent !== window && isValidBalancesArray(window.parent.lastResults)) {
                return JSON.parse(JSON.stringify(window.parent.lastResults));
            }
        } catch (_) {}
        let parsedData = null;
        const rawData = localStorage.getItem('preview_table_data');
        if (rawData) {
            try { parsedData = JSON.parse(rawData); } catch (e) {}
        }
        if (!isValidBalancesArray(parsedData) && typeof localforage !== 'undefined') {
            try {
                localforage.config({ driver: [localforage.INDEXEDDB, localforage.WEBSQL, localforage.LOCALSTORAGE], name: 'MagaeesApp', storeName: 'preview_data' });
                parsedData = await localforage.getItem('preview_table_data');
            } catch (e) {}
        }
        return isValidBalancesArray(parsedData) ? parsedData : null;
    }
    window.reloadBalancesPreviewData = async function(presetIdx) {
        const freshRows = await resolveBalancesPreviewRows();
        if (freshRows) {
            currentData = freshRows;
            filteredData = [...currentData];
        }
        if (typeof presetIdx === 'number' && !isNaN(presetIdx) && presetIdx >= 0) {
            loadPreset(presetIdx);
        } else {
            renderTable();
        }
    };
    const syncedRows = await resolveBalancesPreviewRows();
    if (syncedRows) {
        currentData = syncedRows;
    } else {
        const buildRealParties = (custs, supps) => {
            const rate = parseFloat(window.SYSTEM_USD_RATE || localStorage.getItem('erp_usd_rate') || 600) || 600;
            const mapParty = (x, role) => {
                if (!x || x.deleted || !x.name) return null;
                const rawBal = parseFloat(x.currentBalance ?? x.balance ?? x.openingBalance ?? 0) || 0;
                const bal = (role === 'SUPP' || x.balance_type === 'credit') ? -rawBal : rawBal;
                if (Math.abs(bal) <= 0.001) return null;
                const cur = String(x.currency || 'SDG').toUpperCase();
                const isUsd = cur !== 'SDG';
                const balLocal = isUsd ? (bal * rate) : bal;
                const balForeign = isUsd ? bal : (rate > 1 ? bal / rate : 0);
                return {
                    id: x.id,
                    type: role,
                    name: x.name,
                    phone: x.phone || x.whatsapp || x.mobile || '',
                    taxNumber: x.taxNumber || x.taxNo || '',
                    currency: cur,
                    exchangeRate: rate,
                    endingDebitLocal: balLocal > 0 ? balLocal : 0,
                    endingCreditLocal: balLocal < 0 ? Math.abs(balLocal) : 0,
                    endingDebitForeign: balForeign > 0 ? balForeign : 0,
                    endingCreditForeign: balForeign < 0 ? Math.abs(balForeign) : 0,
                    notes: role === 'SUPP' ? 'مورد' : 'عميل'
                };
            };
            return [...(custs || []).map(c => mapParty(c, 'CUST')), ...(supps || []).map(s => mapParty(s, 'SUPP'))].filter(Boolean);
        };
        let locCusts = [], locSupps = [];
        try { locCusts = JSON.parse(localStorage.getItem('erp_customers_v1') || '[]'); } catch(e){}
        try { locSupps = JSON.parse(localStorage.getItem('erp_suppliers_v1') || '[]'); } catch(e){}
        currentData = buildRealParties(locCusts, locSupps);
        if (currentData.length === 0) {
            try {
                const token = localStorage.getItem('erp_token') || '';
                const headers = token ? { 'Authorization': 'Bearer ' + token } : {};
                const [cRes, sRes] = await Promise.all([
                    fetch('api_index.php/customers', { headers }).then(r => r.json()).catch(() => []),
                    fetch('api_index.php/suppliers', { headers }).then(r => r.json()).catch(() => [])
                ]);
                const cArr = Array.isArray(cRes) ? cRes : (cRes?.data || cRes?.customers || []);
                const sArr = Array.isArray(sRes) ? sRes : (sRes?.data || sRes?.suppliers || []);
                currentData = buildRealParties(cArr, sArr);
            } catch(e) {}
        }
    }

    filteredData = [...currentData];
    initPresets();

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

    const ribbon = document.querySelector('.ribbon');
    if (ribbon) ribbon.style.display = 'flex';
    if (urlParams.get('openStudio') === '1') {
        const panel = document.getElementById('settings-panel');
        if (panel && !panel.classList.contains('show')) {
            panel.classList.add('show');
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
    const canPrint = isAdmin || (perms.reports?.print !== false && perms.balances_report?.print !== false && perms.print !== false);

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
            const name = String(getRawFieldValue(row, 'name')).toLowerCase();
            const phone = String(getRawFieldValue(row, 'phone')).toLowerCase();
            const tax = String(getRawFieldValue(row, 'taxNumber')).toLowerCase();
            return name.includes(q) || phone.includes(q) || tax.includes(q);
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

function lightenHex3ShadesBal(hex) {
    if (!hex || typeof hex !== 'string' || !hex.startsWith('#') || hex.length < 7) return hex;
    const r = parseInt(hex.slice(1, 3), 16), g = parseInt(hex.slice(3, 5), 16), b = parseInt(hex.slice(5, 7), 16);
    if (isNaN(r) || isNaN(g) || isNaN(b)) return hex;
    const f = 0.65;
    return '#' + [r, g, b].map(v => Math.round(v + (255 - v) * f).toString(16).padStart(2, '0')).join('');
}

function lightenHex2ShadesBal(hex) {
    if (!hex || typeof hex !== 'string' || !hex.startsWith('#') || hex.length < 7) return hex;
    const r = parseInt(hex.slice(1, 3), 16), g = parseInt(hex.slice(3, 5), 16), b = parseInt(hex.slice(5, 7), 16);
    if (isNaN(r) || isNaN(g) || isNaN(b)) return hex;
    const f = 0.52;
    return '#' + [r, g, b].map(v => Math.round(v + (255 - v) * f).toString(16).padStart(2, '0')).join('');
}

const BAL_MC_MASTER_ORDER = [0, 1, 6, 7, 4, 5, 8, 11, 9, 10, 2, 3];
const BAL_MC_LOCK_STAMP = 'bal_gl_mc_unified_2027_v32';

function toPureBlackAndWhiteConfigs(baseConf) {
    const conf = JSON.parse(JSON.stringify(baseConf));
    Object.keys(conf).forEach(k => {
        conf[k] = {
            ...conf[k],
            color: '#000000',
            bgColor: '#ffffff',
            headerColor: '#000000',
            headerBgColor: '#ffffff'
        };
    });
    return conf;
}

function getFactoryPreset1Configs() {
    let conf = getDefaultConfigs();
    const slimNameFont = "'Tajawal', sans-serif";
    const compactArFont = "'Cairo', 'Tajawal', sans-serif";
    conf[0]  = { ...conf[0],  label: "اسم الحساب",          visible: true,  fs: 1.02, fontWeight: '900', fontFamily: slimNameFont,  color: '#1c1208', bgColor: '#fcfaf5', align: 'center', width: '28%' };
    conf[1]  = { ...conf[1],  label: "رقم الهاتف",          visible: true,  fs: 1.04, fontWeight: '900', fontFamily: compactArFont, color: '#4a2c0a', bgColor: '#f7f1e4', align: 'center', width: '14%' };
    conf[2]  = { ...conf[2],  label: "الرقم الضريبي",        visible: false, fs: 0.95, fontWeight: '',    fontFamily: compactArFont, color: '',        bgColor: '',        align: 'center', width: '' };
    conf[3]  = { ...conf[3],  label: "العملة",              visible: false, fs: 0.95, fontWeight: '',    fontFamily: compactArFont, color: '',        bgColor: '',        align: 'center', width: '' };
    conf[6]  = { ...conf[6],  label: "مدين محلي (لنا)",     visible: true,  fs: 1.18, fontWeight: '900', fontFamily: compactArFont, color: '#14532d', bgColor: '#eef6ee', align: 'center', decimals: 0, width: '14.5%' };
    conf[7]  = { ...conf[7],  label: "دائن محلي (له)",      visible: true,  fs: 1.18, fontWeight: '900', fontFamily: compactArFont, color: '#991b1b', bgColor: '#fbf0ec', align: 'center', decimals: 0, width: '14.5%' };
    conf[8]  = { ...conf[8],  label: "الإجمالي المحلي",      visible: false, fs: 1.18, fontWeight: '900', fontFamily: compactArFont, color: '#1c1208', bgColor: '#f5ecd9', align: 'center', decimals: 0, width: '' };
    conf[11] = { ...(conf[11] || conf[0]), label: "سعر الصرف", visible: false, fs: 0.95, fontWeight: '', fontFamily: compactArFont, color: '#3b2612', bgColor: '#f3ebdc', align: 'center', decimals: 2, width: '' };
    conf[4]  = { ...conf[4],  label: "مدين أجنبي (لنا)",    visible: true,  fs: 1.18, fontWeight: '900', fontFamily: compactArFont, color: '#14532d', bgColor: '#eef6ee', align: 'center', decimals: 2, width: '14.5%' };
    conf[5]  = { ...conf[5],  label: "دائن أجنبي (له)",     visible: true,  fs: 1.18, fontWeight: '900', fontFamily: compactArFont, color: '#991b1b', bgColor: '#fbf0ec', align: 'center', decimals: 2, width: '14.5%' };
    conf[9]  = { ...conf[9],  label: "الإجمالي الأجنبي",     visible: false, fs: 1.18, fontWeight: '900', fontFamily: compactArFont, color: '#1c1208', bgColor: '#f5ecd9', align: 'center', decimals: 2, width: '' };
    conf[10] = { ...conf[10], label: "ملاحظات",             visible: false, fs: 0.95, fontWeight: '900', fontFamily: compactArFont, color: '#3b2612', bgColor: '#f4ede0', align: 'center', width: '' };
    return conf;
}

function getFactoryPreset2Configs() {
    let conf = getFactoryPreset1Configs();
    Object.keys(conf).forEach(k => {
        conf[k] = {
            ...conf[k],
            color: '#000000',
            headerBgColor: '#f5ede0',
            headerColor: '#000000',
            bgColor: conf[k].bgColor ? lightenHex2ShadesBal(conf[k].bgColor) : ''
        };
    });
    return conf;
}

function getFactoryPreset3Configs() {
    let conf = getFactoryPreset2Configs();
    conf[0].fs = 1.08;
    conf[1].fs = 1.10;
    [6, 7, 4, 5, 8, 9].forEach(k => { if (conf[k]) conf[k].fs = 1.24; });
    return conf;
}

function getBalancesForeignConfigs() {
    let conf = getFactoryPreset1Configs();
    conf[0].fs = 1.08; conf[0].width = '38%';
    conf[1].fs = 1.10; conf[1].width = '18%';
    [4, 5].forEach(i => { if (conf[i]) { conf[i].visible = true; conf[i].fs = 1.24; conf[i].width = '22%'; } });
    [6, 7, 8, 9, 10, 11, 2, 3].forEach(i => { if (conf[i]) conf[i].visible = false; });
    return conf;
}

function getBalancesLocalConfigs() {
    let conf = getFactoryPreset1Configs();
    conf[0].fs = 1.08; conf[0].width = '38%';
    conf[1].fs = 1.10; conf[1].width = '18%';
    [6, 7].forEach(i => { if (conf[i]) { conf[i].visible = true; conf[i].fs = 1.24; conf[i].width = '22%'; } });
    [4, 5, 8, 9, 10, 11, 2, 3].forEach(i => { if (conf[i]) conf[i].visible = false; });
    return conf;
}

function getFactoryPreset4Configs() {
    return toPureBlackAndWhiteConfigs(getFactoryPreset1Configs());
}

function getFactoryPreset5Configs() {
    return toPureBlackAndWhiteConfigs(getFactoryPreset3Configs());
}

function getBalancesForeignBWConfigs() {
    return toPureBlackAndWhiteConfigs(getBalancesForeignConfigs());
}

function getBalancesLocalBWConfigs() {
    return toPureBlackAndWhiteConfigs(getBalancesLocalConfigs());
}

const FACTORY_PRESETS_BALANCES = [
    { name: 'متعدد العملات 1', configs: getFactoryPreset1Configs(),     order: [...BAL_MC_MASTER_ORDER], theme: '',              font: 'font-cairo', paperSize: 'A4', orientation: 'portrait',  margins: 'normal', showLogo: true, showInfo: true, showUser: true, userPos: 'bottom-right', showDateTime: true, showPageNums: true, showInRibbon: true, isLocked: true, _glMcStamp: BAL_MC_LOCK_STAMP },
    { name: 'متعدد العملات 2', configs: getFactoryPreset2Configs(),     order: [...BAL_MC_MASTER_ORDER], theme: '',              font: 'font-cairo', paperSize: 'A4', orientation: 'portrait',  margins: 'normal', showLogo: true, showInfo: true, showUser: true, userPos: 'bottom-right', showDateTime: true, showPageNums: true, showInRibbon: true, isLocked: true, _glMcStamp: BAL_MC_LOCK_STAMP },
    { name: 'متعدد العملات 3', configs: getFactoryPreset3Configs(),     order: [...BAL_MC_MASTER_ORDER], theme: '',              font: 'font-cairo', paperSize: 'A4', orientation: 'landscape', margins: 'normal', showLogo: true, showInfo: true, showUser: true, userPos: 'bottom-right', showDateTime: true, showPageNums: true, showInRibbon: true, isLocked: true, _glMcStamp: BAL_MC_LOCK_STAMP },
    { name: 'متعدد العملات 4', configs: getFactoryPreset4Configs(),     order: [...BAL_MC_MASTER_ORDER], theme: 'theme-pure-bw', font: 'font-cairo', paperSize: 'A4', orientation: 'portrait',  margins: 'normal', showLogo: true, showInfo: true, showUser: true, userPos: 'bottom-right', showDateTime: true, showPageNums: true, showInRibbon: true, isLocked: true, _glMcStamp: BAL_MC_LOCK_STAMP },
    { name: 'متعدد العملات 5', configs: getFactoryPreset5Configs(),     order: [...BAL_MC_MASTER_ORDER], theme: 'theme-pure-bw', font: 'font-cairo', paperSize: 'A4', orientation: 'landscape', margins: 'normal', showLogo: true, showInfo: true, showUser: true, userPos: 'bottom-right', showDateTime: true, showPageNums: true, showInRibbon: true, isLocked: true, _glMcStamp: BAL_MC_LOCK_STAMP },
    { name: 'الأجنبي',         configs: getBalancesForeignConfigs(),    order: [...BAL_MC_MASTER_ORDER], theme: '',              font: 'font-cairo', paperSize: 'A4', orientation: 'portrait',  margins: 'normal', showLogo: true, showInfo: true, showUser: true, userPos: 'bottom-right', showDateTime: true, showPageNums: true, showInRibbon: true, isLocked: true, _glMcStamp: BAL_MC_LOCK_STAMP },
    { name: 'أجنبي بلا ألوان',  configs: getBalancesForeignBWConfigs(),  order: [...BAL_MC_MASTER_ORDER], theme: 'theme-pure-bw', font: 'font-cairo', paperSize: 'A4', orientation: 'portrait',  margins: 'normal', showLogo: true, showInfo: true, showUser: true, userPos: 'bottom-right', showDateTime: true, showPageNums: true, showInRibbon: true, isLocked: true, _glMcStamp: BAL_MC_LOCK_STAMP },
    { name: 'المحلي',          configs: getBalancesLocalConfigs(),      order: [0, 1, 6, 7, 8, 11, 10, 2, 3, 4, 5, 9], theme: '',              font: 'font-cairo', paperSize: 'A4', orientation: 'portrait', margins: 'normal', showLogo: true, showInfo: true, showUser: true, userPos: 'bottom-right', showDateTime: true, showPageNums: true, showInRibbon: true, isLocked: true, _glMcStamp: BAL_MC_LOCK_STAMP },
    { name: 'محلي بلا ألوان',   configs: getBalancesLocalBWConfigs(),    order: [0, 1, 6, 7, 8, 11, 10, 2, 3, 4, 5, 9], theme: 'theme-pure-bw', font: 'font-cairo', paperSize: 'A4', orientation: 'portrait', margins: 'normal', showLogo: true, showInfo: true, showUser: true, userPos: 'bottom-right', showDateTime: true, showPageNums: true, showInRibbon: true, isLocked: true, _glMcStamp: BAL_MC_LOCK_STAMP },
    { name: 'نمط 1',           configs: getFactoryPreset1Configs(),     order: [...BAL_MC_MASTER_ORDER], theme: '',              font: 'font-cairo', paperSize: 'A4', orientation: 'portrait',  margins: 'normal', showLogo: true, showInfo: true, showUser: true, userPos: 'bottom-right', showDateTime: true, showPageNums: true, showInRibbon: true, isLocked: false },
    { name: 'نمط 2',           configs: getFactoryPreset3Configs(),     order: [...BAL_MC_MASTER_ORDER], theme: '',              font: 'font-cairo', paperSize: 'A4', orientation: 'landscape', margins: 'normal', showLogo: true, showInfo: true, showUser: true, userPos: 'bottom-right', showDateTime: true, showPageNums: true, showInRibbon: true, isLocked: false },
    { name: 'نمط 3',           configs: getFactoryPreset5Configs(),     order: [...BAL_MC_MASTER_ORDER], theme: 'theme-pure-bw', font: 'font-cairo', paperSize: 'A4', orientation: 'landscape', margins: 'normal', showLogo: true, showInfo: true, showUser: true, userPos: 'bottom-right', showDateTime: true, showPageNums: true, showInRibbon: true, isLocked: false }
];

const FIXED_FACTORY_COUNT_BAL = 9;

function getSavedPresets() {
    const userKey = getBalancesUserPresetsKey();
    let raw = localStorage.getItem(userKey) || localStorage.getItem(PRESETS_STORAGE_KEY);
    let list = [];
    if (raw) { try { list = JSON.parse(raw); } catch(e) { list = []; } }
    const out = [];
    const totalCount = FACTORY_PRESETS_BALANCES.length;
    for (let i = 0; i < totalCount; i++) {
        if (i < FIXED_FACTORY_COUNT_BAL) {
            out.push(JSON.parse(JSON.stringify(FACTORY_PRESETS_BALANCES[i])));
        } else {
            const uIdx = i - FIXED_FACTORY_COUNT_BAL;
            const src = (Array.isArray(list) && list.length === 3 && list[uIdx] && list[uIdx].configs)
                ? list[uIdx]
                : ((Array.isArray(list) && list[i] && list[i].configs) ? list[i] : null);
            if (src) {
                const p = { ...FACTORY_PRESETS_BALANCES[i], ...src, isLocked: false, showInRibbon: src.showInRibbon !== false };
                const cn = String(p.name || '').replace(/[\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}\uFE0F]/gu, '').trim();
                p.name = (!cn || /^(?:نمط|افتراضي|تخطيط|قالب)\s*\d*$/u.test(cn) || cn.includes('المستخدم')) ? ('نمط ' + (uIdx + 1)) : cn;
                out.push(p);
            } else {
                out.push(JSON.parse(JSON.stringify(FACTORY_PRESETS_BALANCES[i])));
            }
        }
    }
    return out;
}

function savePresets(presets) {
    if (Array.isArray(presets)) {
        if (presets.length > MAX_PRESETS_LIMIT) {
            presets = presets.slice(0, MAX_PRESETS_LIMIT);
        }
        const userKey = getBalancesUserPresetsKey();
        localStorage.setItem(userKey, JSON.stringify(presets));
        localStorage.setItem(PRESETS_STORAGE_KEY, JSON.stringify(presets));
        syncPresetsToDB(userKey, presets, true);
    }
}

function syncPresetsToDB(reportKey, presets, perUser = false) {
    if (!Array.isArray(presets)) return;
    try {
        const token = localStorage.getItem('erp_token') || '';
        const headers = { 'Content-Type': 'application/json' };
        if (token) headers['Authorization'] = 'Bearer ' + token;
        fetch('api_index.php/report-layout', {
            method: 'POST',
            headers: headers,
            body: JSON.stringify({ reportKey: reportKey, layout: presets, perUser: perUser })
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
                    const normalized = getSavedPresets();
                    localStorage.setItem(localKey, JSON.stringify(normalized));
                    if (typeof onComplete === 'function') onComplete(normalized);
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
    const userKey = getBalancesUserPresetsKey();
    let list = getSavedPresets();
    localStorage.setItem(userKey, JSON.stringify(list));
    localStorage.setItem(PRESETS_STORAGE_KEY, JSON.stringify(list));
    
    renderPresetButtons();
    renderPresetsManagementList();
    if (list.length > 0) {
        loadPreset(currentPresetIndex || 0);
    }

    loadPresetsFromDB(userKey, userKey, function(dbLayout) {
        if (Array.isArray(dbLayout) && dbLayout.length > 0) {
            localStorage.setItem(PRESETS_STORAGE_KEY, JSON.stringify(dbLayout));
            renderPresetButtons();
            renderPresetsManagementList();
            if (typeof currentPresetIndex !== 'undefined') loadPreset(currentPresetIndex);
        }
    });
}

function loadPreset(idx) {
    const presets = getSavedPresets();
    if (!presets || !presets[idx]) return;
    currentPresetIndex = idx;
    const p = presets[idx];
    const locked = (idx < FIXED_FACTORY_COUNT_BAL);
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
    if (idx < FIXED_FACTORY_COUNT_BAL) {
        const fixedNames = FACTORY_PRESETS_BALANCES.map(p => p.name);
        if (typeof showToast === 'function') showToast('🔒 "' + (fixedNames[idx] || '') + '" مثبت نهائياً في قاعدة البيانات — يمكنك التخصيص والحفظ بحرية في (نمط 1 أو نمط 2 أو نمط 3)', 'info');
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
    p.orientation = window.currentOrientation || currentOrientation || 'portrait';
    p.margins = window.currentMargins || currentMargins || 'normal';
    p.tableWidth = typeof currentTableWidth !== 'undefined' ? currentTableWidth : 100;
    p.rowHeight = typeof currentRowHeight !== 'undefined' ? currentRowHeight : 'normal';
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
    p._userSavedV27 = true;

    savePresets(presets);
    renderPresetButtons();
    renderPresetsManagementList();

    try {
        if (window.DB_STORE && window.getTenantKey) {
            const tk = window.getTenantKey(PRESETS_STORAGE_KEY);
            window.DB_STORE[tk] = JSON.stringify(presets);
        }
        if (typeof localforage !== 'undefined') {
            localforage.setItem(PRESETS_STORAGE_KEY, presets);
        }
    } catch(e){}

    if (typeof showToast === 'function') {
        showToast('💾 تم حفظ تصميم "' + p.name + '" وتعميمه كافتراضي لكل الشركات والشاشات والمستخدمين بنجاح!', 'success');
    }
}

function resetPresetToFactory(idx) {
    const factory = FACTORY_PRESETS_BALANCES[idx] || FACTORY_PRESETS_BALANCES[0];
    const presets = getSavedPresets();
    if (!presets || !presets[idx]) return;
    
    presets[idx] = JSON.parse(JSON.stringify(factory));
    presets[idx].isLocked = (idx < FIXED_FACTORY_COUNT_BAL);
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
    const presets = JSON.parse(JSON.stringify(FACTORY_PRESETS_BALANCES));
    presets.forEach((p, idx) => { p.isLocked = (idx < FIXED_FACTORY_COUNT_BAL); });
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
        btn.title = 'تطبيق ' + cleanLabel;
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
        
        const hasFactory = idx < FACTORY_PRESETS_BALANCES.length;
        const visibleCols = (p.configs ? Object.values(p.configs) : []).filter(c => c && c.visible !== false).length;
        const themeLabel = p.theme ? p.theme.replace('theme-', '') : 'افتراضي';
        const orientLabel = p.orientation === 'portrait' ? 'طولي' : 'عرضي';

        const isLockedPreset = idx < FIXED_FACTORY_COUNT_BAL;
        card.innerHTML = `
            <div class="sr-preset-header">
                <span style="font-weight:900; font-size:11.5px; background:${isCurrent ? '#0284c7' : '#64748b'}; color:#fff; padding:1px 5px; border-radius:3px;">${idx + 1}</span>
                <input type="text" class="sr-preset-name-input" value="${p.name}" ${isLockedPreset ? 'readonly disabled title="قالب نظام افتراضي مثبت نهائياً"' : `onchange="renamePreset(${idx}, this.value)"`} style="font-size:11px; padding:1px 4px; ${isLockedPreset ? 'background:#f1f5f9; cursor:not-allowed; font-weight:900;' : ''}">
                ${isLockedPreset ? '<span style="color:#d97706; font-weight:900; font-size:10px;">🔒 مثبت</span>' : ''}
                ${isCurrent ? '<span style="color:#0284c7; font-weight:900; font-size:10.5px;">🟢 النشط</span>' : ''}
            </div>
            
            <div class="sr-preset-meta" style="gap:2px; margin:2px 0;">
                <span class="sr-preset-badge" style="font-size:9.5px; padding:1px 4px;">🎨 ${themeLabel}</span>
                <span class="sr-preset-badge" style="font-size:9.5px; padding:1px 4px;">📄 ${p.paperSize || 'A4'} ${orientLabel}</span>
            </div>
            <label style="display:flex; align-items:center; gap:5px; font-size:10.5px; font-weight:800; color:#334155; cursor:pointer; background:#f8fafc; border:1px solid #e2e8f0; border-radius:4px; padding:2px 6px; margin:2px 0;" title="إظهار أو إخفاء هذا الزر من الشريط العلوي">
                <input type="checkbox" ${p.showInRibbon !== false ? 'checked' : ''} ${isLockedPreset ? 'disabled' : `onchange="togglePresetRibbonVisibility(${idx}, this.checked)"`} style="width:13px; height:13px; accent-color:#0284c7; cursor:pointer;">
                <span>👁️ إظهار في الشريط</span>
            </label>

            <div class="sr-preset-actions" style="gap:2px; margin-top:3px; padding-top:3px;">
                <button type="button" class="sr-preset-btn sr-preset-btn-apply" onclick="loadPreset(${idx}); switchStudioTab('cols');" title="تطبيق هذا القالب" style="font-size:10px; padding:2px 4px;">
                    ✨ تطبيق
                </button>
                ${isLockedPreset ? '' : `
                <button type="button" class="sr-preset-btn sr-preset-btn-save" onclick="saveCurrentPreset(${idx})" title="حفظ التصميم الحالي وتعميمه للكل" style="font-size:10px; padding:2px 6px; background:#10b981; color:#fff; font-weight:900;">
                    💾 حفظ للكل
                </button>`}
                ${hasFactory ? `
                <button type="button" class="sr-preset-btn sr-preset-btn-reset" onclick="resetPresetToFactory(${idx})" title="استرجاع ضبط المصنع الأصلي لهذا القالب" style="font-size:10px; padding:2px 4px;">
                    🔄 مصنع
                </button>` : `
                <button type="button" class="sr-preset-btn sr-preset-btn-del" onclick="deletePreset(${idx})" title="حذف هذا القالب" style="font-size:10px; padding:2px 4px;">
                    🗑️ حذف
                </button>`}
            </div>
        `;
        list.appendChild(card);
    });
}

function renamePreset(idx, newName) {
    if (idx < FIXED_FACTORY_COUNT_BAL) return;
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
    if (idx < FIXED_FACTORY_COUNT_BAL) return;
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
    p.style.display = '';
    const isOpening = !p.classList.contains('show');
    if (isOpening) {
        p.classList.add('show');
        if (selectedColIndex === null) selectColumn(6);
    } else {
        p.classList.remove('show');
    }
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const p = document.getElementById('settings-panel');
        if (p) { p.classList.remove('show'); p.style.display = ''; }
    }
});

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
        tbl.classList.remove('theme-gold', 'theme-lightblue', 'theme-slate', 'theme-classic-navy', 'theme-emerald-pro', 'theme-modern-slate', 'theme-luxury-gold', 'theme-luxury-black', 'theme-pure-bw');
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
    columnOrder.forEach(idx => {
        const c = baseColumns.find(x => x.idx === idx);
        const conf = columnConfigs[idx] || getDefaultConfigs()[idx];
        if (c && conf.visible === false) {
            hiddenCols.push({ idx: c.idx, label: conf.label || c.defaultLabel });
        }
    });

    select.innerHTML = `<option value="">👁️ الأعمدة المخفية (${hiddenCols.length})</option>`;
    hiddenCols.forEach(hc => {
        const opt = document.createElement('option');
        opt.value = hc.idx;
        opt.innerText = '➕ إرجاع: ' + hc.label;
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
    
    selectColumn(idx);
    renderTable();
    updateHiddenColumnsDropdown();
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
        const lblTxt = conf.label || c.defaultLabel;
        th.innerText = lblTxt;
        if (selectedColIndex === idx) {
            th.classList.add('selected-col');
        }
        
        const hdrFs = lblTxt.length >= 14 ? 0.72 : (lblTxt.length >= 10 ? 0.80 : 0.90);
        th.style.setProperty('font-size', (conf.headerFs || hdrFs) + 'rem', 'important');
        th.style.textAlign = 'center';
        th.style.fontWeight = '900';
        if (conf.fontFamily && conf.fontFamily !== 'inherit') th.style.fontFamily = conf.fontFamily;
        if (conf.headerColor) th.style.color = conf.headerColor;
        if (conf.headerBgColor) th.style.backgroundColor = conf.headerBgColor;
        if (conf.width) {
            const wNum = parseInt(conf.width, 10);
            th.style.width = conf.width;
            th.style.minWidth = conf.width;
            th.style.maxWidth = conf.width;
            if (!isNaN(wNum)) {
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
        
        th.onclick = () => selectColumn(idx);
        trHead.appendChild(th);
    });
    thead.innerHTML = '';
    thead.appendChild(trHead);
    window.fitBalancesDynamicColumns = function() {
        const ctx = (window.__balHdrCanvas || (window.__balHdrCanvas = document.createElement('canvas'))).getContext('2d');
        document.querySelectorAll('#preview-thead th, #preview-tbody td[data-col-idx="0"]:not(.focused-num), #preview-tbody td[data-col-idx="1"]:not(.focused-num), #preview-tbody td.num-cell:not(.focused-num), #preview-tfoot td:not(.focused-num)').forEach(el => {
            const txt = (el.innerText || '').trim();
            const cw = el.clientWidth;
            if (!txt || txt === '-' || !cw) return;
            const isNameCol = (el.tagName === 'TD' && el.getAttribute('data-col-idx') === '0');
            if (el.dataset.baseFsPx) {
                el.style.setProperty('font-size', el.dataset.baseFsPx + 'px', 'important');
            }
            const cs = window.getComputedStyle(el);
            const curPx = parseFloat(cs.fontSize) || 14;
            if (!el.dataset.baseFsPx) el.dataset.baseFsPx = String(curPx);
            ctx.font = `${cs.fontWeight || '900'} ${curPx}px ${cs.fontFamily || 'Cairo, sans-serif'}`;
            const tw = ctx.measureText(txt).width;
            const avail = Math.max(24, cw - (isNameCol ? 14 : 8));
            if (tw > avail) {
                const minPx = isNameCol ? 9.5 : 9.0;
                const newPx = Math.max(minPx, +((curPx * avail) / tw).toFixed(1));
                el.style.setProperty('font-size', newPx + 'px', 'important');
                if (isNameCol) {
                    el.style.setProperty('white-space', (tw * (newPx / curPx) <= avail * 1.06) ? 'nowrap' : 'normal', 'important');
                }
            } else if (isNameCol) {
                el.style.setProperty('white-space', 'nowrap', 'important');
            }
        });
    };
    if (!window.__balResizeFitBound) {
        window.__balResizeFitBound = true;
        window.addEventListener('resize', () => { clearTimeout(window.__balFitT); window.__balFitT = setTimeout(() => window.fitBalancesDynamicColumns && window.fitBalancesDynamicColumns(), 80); });
    }
    requestAnimationFrame(() => window.fitBalancesDynamicColumns());
    
    // Track Column Totals
    let colTotals = {};
    columnOrder.forEach(idx => { colTotals[idx] = 0; });

    // Build Body
    tbody.innerHTML = '';
    filteredData.forEach(row => {
        let tr = document.createElement('tr');
        columnOrder.forEach(idx => {
            const c = baseColumns.find(x => x.idx === idx);
            if (!c) return;
            
            const conf = columnConfigs[idx] || { visible: true, fs: 0.9, align: 'center' };
            if (!conf.visible) return;
            
            let td = document.createElement('td');
            td.setAttribute('data-col-idx', idx);
            if (c.isNum) td.classList.add('num-cell');
            
            const rawVal = getRawFieldValue(row, c.field);
            if (c.isNum && typeof rawVal === 'number') {
                colTotals[idx] += rawVal;
            } else if (c.isNum && !isNaN(parseFloat(rawVal))) {
                colTotals[idx] += parseFloat(rawVal);
            }

            const cellTxt = c.isNum ? formatCustomNumber(rawVal, conf) : (rawVal || '-');
            td.innerText = cellTxt;
            
            let dynFs = parseFloat(conf.fs || 1.05) || 1.05;
            if (c.isNum && String(cellTxt).length >= 15) {
                dynFs = Math.min(dynFs, 0.98);
            }
            td.style.fontSize = dynFs + 'rem';
            td.style.textAlign = conf.align || 'center';
            if (conf.fontWeight) td.style.fontWeight = conf.fontWeight;
            if (conf.fontFamily && conf.fontFamily !== 'inherit') td.style.fontFamily = conf.fontFamily;
            if (conf.color) td.style.color = conf.color;
            if (conf.bgColor) td.style.backgroundColor = conf.bgColor;
        if (conf.width) {
            const wNum = parseInt(conf.width, 10);
            td.style.width = conf.width;
            td.style.minWidth = conf.width;
            td.style.maxWidth = conf.width;
            if (!isNaN(wNum)) {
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
            
            // Auditor Review Cell Lock (Black BG + Vivid Yellow Text until clicked again)
            window.__pbAuditChecked = window.__pbAuditChecked || new Set();
            const auditCellKey = String(row.id || row.partner_id || row.name || row.account_name || '') + '|' + idx;
            td.dataset.auditKey = auditCellKey;
            td.style.cursor = 'pointer';
            const applyAuditStyle = (cell, on) => {
                if (on) {
                    if (!cell.dataset.auditOrigSaved) {
                        cell.dataset.auditOrigBg = cell.style.getPropertyValue('background-color') || '';
                        cell.dataset.auditOrigBgPri = cell.style.getPropertyPriority('background-color') || '';
                        cell.dataset.auditOrigColor = cell.style.getPropertyValue('color') || '';
                        cell.dataset.auditOrigColorPri = cell.style.getPropertyPriority('color') || '';
                        cell.dataset.auditOrigSaved = '1';
                    }
                    cell.classList.add('auditor-cell-checked');
                    cell.classList.remove('focused-num');
                    cell.style.setProperty('background', '#000000', 'important');
                    cell.style.setProperty('background-color', '#000000', 'important');
                    cell.style.setProperty('color', '#facc15', 'important');
                    cell.style.setProperty('-webkit-text-fill-color', '#facc15', 'important');
                    cell.style.setProperty('box-shadow', 'inset 0 0 0 1.5px #facc15', 'important');
                } else {
                    cell.classList.remove('auditor-cell-checked', 'focused-num');
                    cell.style.removeProperty('background');
                    cell.style.removeProperty('-webkit-text-fill-color');
                    cell.style.removeProperty('box-shadow');
                    if (cell.dataset.auditOrigBg) cell.style.setProperty('background-color', cell.dataset.auditOrigBg, cell.dataset.auditOrigBgPri || '');
                    else cell.style.removeProperty('background-color');
                    if (cell.dataset.auditOrigColor) cell.style.setProperty('color', cell.dataset.auditOrigColor, cell.dataset.auditOrigColorPri || '');
                    else cell.style.removeProperty('color');
                }
            };
            if (window.__pbAuditChecked.has(auditCellKey)) applyAuditStyle(td, true);
            td.onclick = function(e) {
                e.stopPropagation();
                const isOn = this.classList.contains('auditor-cell-checked');
                if (isOn) { window.__pbAuditChecked.delete(auditCellKey); applyAuditStyle(this, false); }
                else { window.__pbAuditChecked.add(auditCellKey); applyAuditStyle(this, true); }
            };

            tr.appendChild(td);
        });

        // Row Right-Click Context Menu for General Ledger (GL)
        tr.oncontextmenu = function(e) {
            e.preventDefault();
            e.stopPropagation();

            window.currentSelectedPartnerId = row.id || row.partner_id || '';
            window.currentSelectedPartnerName = row.name || row.account_name || row.accountName || '';
            window.currentSelectedPartnerType = row.type || 'CUST';

            const partnerCtxMenu = document.getElementById('partnerContextMenu');
            const headerEl = document.getElementById('partnerMenuHeader');
            if (headerEl) headerEl.innerHTML = `👤 <strong>${window.currentSelectedPartnerName}</strong>`;

            if (partnerCtxMenu) {
                let posX = e.clientX || e.pageX;
                let posY = e.clientY || e.pageY;
                const menuWidth = 260;
                const menuHeight = 120;
                if (posX + menuWidth > window.innerWidth) posX = window.innerWidth - menuWidth - 10;
                if (posY + menuHeight > window.innerHeight) posY = window.innerHeight - menuHeight - 10;

                partnerCtxMenu.style.left = posX + 'px';
                partnerCtxMenu.style.top = posY + 'px';
                partnerCtxMenu.style.display = 'block';
            }
        };

        tbody.appendChild(tr);
    });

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
            td.style.fontSize = (conf.fs || 0.9) + 'rem';
            td.style.textAlign = conf.align || 'center';
            if (conf.fontWeight) td.style.fontWeight = conf.fontWeight;
            if (conf.fontFamily && conf.fontFamily !== 'inherit') td.style.fontFamily = conf.fontFamily;

            if (firstVisible) {
                td.innerText = 'الإجمالي الكلي (' + filteredData.length + ')';
                td.style.fontWeight = '900';
                firstVisible = false;
            } else if (c.isNum) {
                td.classList.add('num-cell');
                td.innerText = formatCustomNumber(colTotals[idx], conf);
                td.style.fontWeight = '900';
            } else {
                td.innerText = '-';
            }
            trFoot.appendChild(td);
        });
        tfoot.appendChild(trFoot);
    }

    updateHiddenColumnsDropdown();
}

function formatCustomNumber(val, conf) {
    if (val === null || val === undefined || val === '') return '-';
    let num = parseFloat(val);
    if (isNaN(num)) return '-';

    const dec = conf.decimals !== undefined ? conf.decimals : 2;
    const rounding = conf.rounding || 'nearest';
    const factor = Math.pow(10, dec);

    if (rounding === 'up') {
        num = Math.ceil(num * factor) / factor;
    } else if (rounding === 'down') {
        num = Math.floor(num * factor) / factor;
    } else if (rounding === 'cut') {
        num = Math.trunc(num * factor) / factor;
    } else {
        num = Math.round(num * factor) / factor;
    }

    let parts = num.toFixed(dec).split('.');
    let intPart = parts[0];
    let decPart = parts[1] || '';

    const sep = conf.thousandSep !== undefined ? conf.thousandSep : ',';
    if (sep && sep !== 'none') {
        intPart = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, sep);
    }

    if (dec > 0 && conf.showDecSep !== false) {
        return intPart + '.' + decPart;
    } else {
        return intPart;
    }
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
    labelInp.disabled = false;
    labelInp.value = conf.label || c.defaultLabel;

    const chk = document.getElementById('col-visible-chk');
    chk.disabled = false;
    chk.checked = conf.visible !== false;

    const alignSel = document.getElementById('col-align-select');
    alignSel.disabled = false;
    alignSel.value = conf.align || 'center';
    
    const rng = document.getElementById('col-fs-range');
    rng.disabled = false;
    rng.value = conf.fs || 0.9;
    document.getElementById('col-fs-val').innerText = (conf.fs || 0.9) + 'rem';
    
    const fwSel = document.getElementById('col-fw-select');
    if (fwSel) {
        fwSel.disabled = false;
        fwSel.value = conf.fontWeight || '700';
    }

    const fontSel = document.getElementById('col-font-select');
    if (fontSel) {
        fontSel.disabled = false;
        fontSel.value = conf.fontFamily || 'inherit';
    }
    
    const cp = document.getElementById('col-color-picker');
    cp.disabled = false;
    cp.value = conf.color || '#000000';

    const bgp = document.getElementById('col-bg-picker');
    bgp.disabled = false;
    bgp.value = conf.bgColor || '#ffffff';

    const sepSel = document.getElementById('col-sep-select');
    sepSel.disabled = false;
    sepSel.value = conf.thousandSep || ',';

    const decSel = document.getElementById('col-dec-select');
    decSel.disabled = false;
    decSel.value = conf.decimals !== undefined ? conf.decimals : 2;

    const decSepChk = document.getElementById('col-dec-sep-chk');
    decSepChk.disabled = false;
    decSepChk.checked = conf.showDecSep !== false;

    const roundSel = document.getElementById('col-rounding-select');
    roundSel.disabled = false;
    roundSel.value = conf.rounding || 'nearest';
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
        columnConfigs[selectedColIndex][type] = val;
    }
    
    if (type === 'fs') {
        document.getElementById('col-fs-val').innerText = val + 'rem';
    } else if (type === 'label' || type === 'visible') {
        populateSelectedColDropdown();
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
    columnOrder = state.order || [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10];
    currentTheme = state.theme || '';
    currentFont = state.font || 'font-newsons';
    currentPaperSize = state.paperSize || 'A4';
    currentOrientation = state.orientation || 'landscape';
    showHeaderLogo = state.showLogo !== undefined ? state.showLogo : true;
    showHeaderInfo = state.showInfo !== undefined ? state.showInfo : true;

    setTableTheme(currentTheme);
    setNumberFont(currentFont);
    setPaperSize(currentPaperSize, true);
    setPageOrientation(currentOrientation, true);
    if (state.margins && typeof setPageMargins === 'function') setPageMargins(state.margins);
    if (state.tableWidth && typeof setTableWidth === 'function') setTableWidth(state.tableWidth);
    if (state.rowHeight && typeof setRowHeight === 'function') setRowHeight(state.rowHeight);
    
    const logoChk = document.getElementById('hdr-show-logo-chk');
    const infoChk = document.getElementById('hdr-show-info-chk');
    if (logoChk) logoChk.checked = showHeaderLogo;
    if (infoChk) infoChk.checked = showHeaderInfo;
    toggleHeaderElement('logo', showHeaderLogo);
    toggleHeaderElement('info', showHeaderInfo);

    renderTable();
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
                        إعادة التقرير كلياً إلى التصميم الذهبي الافتراضي الذي تم برمجه ورفعه مع البرنامج.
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
        configs: getFactoryPreset1Configs(),
        order: [0, 6, 7, 4, 5, 1, 2, 3, 8, 9, 10],
        theme: 'theme-gold',
        font: 'font-ultra',
        paperSize: 'A4',
        orientation: 'landscape',
        showLogo: true,
        showInfo: true
    };
    applyDesignState(factoryState);
    showToast('🏭 تم استرجاع الضبط الافتراضي الأصلي للنظام بنجاح!', 'info');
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


let currentTableWidth = 100;
function setTableWidth(percent) {
    currentTableWidth = parseInt(percent) || 100;
    const tbl = document.getElementById('preview-table') || document.querySelector('.excel-table') || document.querySelector('.report-table') || document.querySelector('table');
    const rng = document.getElementById('table-width-range');
    const lbl = document.getElementById('sr-tbl-w-lbl');
    if (rng) rng.value = currentTableWidth;
    if (lbl) lbl.textContent = currentTableWidth + '%';
    if (tbl) {
        tbl.style.width = currentTableWidth + '%';
        tbl.style.maxWidth = currentTableWidth + '%';
        if (currentTableWidth < 100) {
            tbl.style.margin = '0 auto';
        } else {
            tbl.style.margin = '';
        }
    }
}

let currentRowHeight = 'normal';
function setRowHeight(mode) {
    currentRowHeight = mode;
    const sel = document.getElementById('row-height-select');
    if (sel && sel.value !== mode) sel.value = mode;
    const tbl = document.getElementById('preview-table') || document.querySelector('.excel-table') || document.querySelector('.report-table') || document.querySelector('table');
    if (!tbl) return;
    let pad = '6px 10px';
    if (mode === 'compact') pad = '3px 6px';
    else if (mode === 'normal') pad = '6px 10px';
    else if (mode === 'comfortable') pad = '12px 14px';
    else if (mode === 'spacious') pad = '18px 16px';
    
    const cells = tbl.querySelectorAll('th, td');
    cells.forEach(c => { c.style.padding = pad; });
}

window.setTableWidth = setTableWidth;
window.setRowHeight = setRowHeight;
