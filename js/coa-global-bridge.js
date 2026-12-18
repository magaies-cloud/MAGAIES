/**
 * 🌳 MAGAIES GLOBAL CHART OF ACCOUNTS BRIDGE (جسر الربط الشامل لشجرة الحسابات 2027)
 * Loaded globally via includes/header.php on EVERY ERP screen.
 * Maps every entity, voucher, invoice, check, stock movement, and GL line to its canonical COA code.
 */
(function(){
    const COA_RULES = [
        { code: '1101', parent: '11', cls: 'asset',     nature: 'debit',  name: 'النقدية بالخزائن',                  re: /^(safe-|خزينة|خزنة|الخزينة|الخزن|الدرج|صندوق|cash)/i },
        { code: '1102', parent: '11', cls: 'asset',     nature: 'debit',  name: 'النقدية بالبنوك',                  re: /^(bank-|بنك|مصرف|بنكك|فوري|اوكاش|أوكاش)/i },
        { code: '1103', parent: '11', cls: 'asset',     nature: 'debit',  name: 'ذمم العملاء (المدينون)',           re: /^(cust-|عميل|عملاء|العملاء|ذمم العملاء|ar-)/i },
        { code: '1104', parent: '11', cls: 'asset',     nature: 'debit',  name: 'أوراق القبض والشيكات الواردة',      re: /^(ar-check|أوراق القبض|شيكات برسم|حافظة أوراق القبض)/i },
        { code: '1105', parent: '11', cls: 'asset',     nature: 'debit',  name: 'المخزون السلعي',                   re: /^(inv|stock|المخزون|مخزن|مستودع|بضاعة|inventory)/i },
        { code: '1106', parent: '11', cls: 'asset',     nature: 'debit',  name: 'بضاعة بالطريق (قيد الاستلام)',     re: /(PENDING_RECEIPT|بضاعة بالطريق|قيد الاستلام)/i },
        { code: '1107', parent: '11', cls: 'asset',     nature: 'debit',  name: 'عهد وسلف الموظفين',                re: /^(emp_|user_|موظف|عهد|سلف)/i },
        { code: '2101', parent: '21', cls: 'liability', nature: 'credit', name: 'ذمم الموردين (الدائنون)',          re: /^(supp-|مورد|موردين|الموردين|مصنع|ذمم الموردين|ap-)/i },
        { code: '2102', parent: '21', cls: 'liability', nature: 'credit', name: 'أوراق الدفع والشيكات الصادرة',     re: /^(ap-check|أوراق الدفع|شيكات صادرة)/i },
        { code: '2103', parent: '21', cls: 'liability', nature: 'credit', name: 'ضريبة القيمة المضافة والزكاة',      re: /(ضريبة|vat|زكاة|tax)/i },
        { code: '2104', parent: '21', cls: 'liability', nature: 'credit', name: 'رواتب ومصروفات مستحقة',            re: /(رواتب مستحقة|أجور مستحقة)/i },
        { code: '2105', parent: '21', cls: 'liability', nature: 'credit', name: 'دفعات مقدمة وحجوزات العملاء',      re: /(حجز|حجوزات|دفعة مقدمة|reserved)/i },
        { code: '3101', parent: '3',  cls: 'equity',    nature: 'credit', name: 'رأس المال المدفوع',                re: /(رأس المال|capital)/i },
        { code: '3102', parent: '3',  cls: 'equity',    nature: 'credit', name: 'الأرباح والخسائر المحتجزة',        re: /(أرباح محتجزة|retained)/i },
        { code: '3103', parent: '3',  cls: 'equity',    nature: 'credit', name: 'حساب الأرصدة الافتتاحية الوسيط',    re: /(OPEN-BAL|الأرصدة الافتتاحية|رصيد افتتاحي)/i },
        { code: '4101', parent: '4',  cls: 'revenue',   nature: 'credit', name: 'إيرادات المبيعات',                 re: /(^sales$|إيرادات المبيعات|المبيعات|مبيعات)/i },
        { code: '4102', parent: '4',  cls: 'revenue',   nature: 'debit',  name: 'مردودات ومسموحات المبيعات',        re: /(مرتجع مبيعات|مردودات المبيعات|sales_return)/i },
        { code: '4103', parent: '4',  cls: 'revenue',   nature: 'debit',  name: 'خصم مسموح به للعملاء',             re: /(خصم مسموح|sales_discount)/i },
        { code: '5101', parent: '5',  cls: 'expense',   nature: 'debit',  name: 'تكلفة البضاعة المباعة (COGS)',     re: /(COGS|تكلفة البضاعة|تكلفة المبيعات)/i },
        { code: '5102', parent: '5',  cls: 'expense',   nature: 'debit',  name: 'المشتريات وتكاليف التوريد',        re: /(^purchase$|المشتريات|مشتريات)/i },
        { code: '5103', parent: '5',  cls: 'expense',   nature: 'debit',  name: 'مصاريف الترحيل والشحن والعمالة',    re: /(ترحيل|شحن|عمالة|عتالة|جمارك|نقل|freight)/i },
        { code: '5104', parent: '5',  cls: 'expense',   nature: 'debit',  name: 'فروقات الجرد وتلف المخزون',        re: /(تالف|تلف|عجز|جرد|shrinkage|damage)/i },
        { code: '5201', parent: '5',  cls: 'expense',   nature: 'debit',  name: 'الرواتب والأجور والحوافز',         re: /(راتب|رواتب|أجور|حوافز|payroll|salary)/i },
        { code: '5202', parent: '5',  cls: 'expense',   nature: 'debit',  name: 'الإيجارات والكهرباء والاتصالات',    re: /(إيجار|ايجار|كهرباء|مياه|انترنت|اتصالات)/i },
        { code: '5204', parent: '5',  cls: 'expense',   nature: 'debit',  name: 'عمولات بنكية وخسائر فروق عملة',    re: /(عمولة|عمولات|فروق عملة|fx)/i },
        { code: '5203', parent: '5',  cls: 'expense',   nature: 'debit',  name: 'مصروفات إدارية وعمومية ونثرية',    re: /^(exp-|مصروف|مصاريف|نثرية|إدارية)/i }
    ];

    function readTenantList(baseKey) {
        try {
            const tk = (typeof window.getTenantKey === 'function') ? window.getTenantKey(baseKey) : null;
            const raw = (tk && localStorage.getItem(tk) !== null) ? localStorage.getItem(tk) : (localStorage.getItem(baseKey) || '[]');
            const arr = JSON.parse(raw);
            return Array.isArray(arr) ? arr.filter(a => a && !a.deleted && !a.isDeleted) : [];
        } catch(e) { return []; }
    }

    function getTree() {
        return readTenantList('erp_accounts_v1');
    }

    function resolveAccount(accId, accName, docType) {
        const sId = String(accId || '').trim();
        const sNm = String(accName || '').trim();
        const sIdLow = sId.toLowerCase();
        const sNmLow = sNm.toLowerCase();
        // 1. Direct match against saved Chart of Accounts (by id, code, or exact name)
        const tree = getTree();
        const direct = tree.find(a =>
            (sId && (String(a.id) === sId || String(a.code) === sId || ('acc-' + a.code) === sId)) ||
            (sNm && String(a.name || '').trim() === sNm)
        );
        if (direct) {
            return { code: String(direct.code || ''), parent: String(direct.parentCode || ''), cls: direct.type || 'expense', nature: direct.nature || 'debit', name: direct.name || sNm };
        }
        // 2. Prefix/pattern mapping to official control account
        for (const r of COA_RULES) {
            if ((sId && r.re.test(sId)) || (sNm && r.re.test(sNm))) {
                return { code: r.code, parent: r.parent, cls: r.cls, nature: r.nature, name: r.name };
            }
        }
        // 2.5 Match against real Customers (1103), Suppliers (2101), Safes (1101), Banks (1102) before falling back to 5203
        const matchList = (list) => list.some(e => {
            const eid = String(e.id || '').trim().toLowerCase();
            const enm = String(e.name || e.bankName || e.safeName || '').trim().toLowerCase();
            return (sIdLow && (eid === sIdLow || enm === sIdLow)) || (sNmLow && (eid === sNmLow || enm === sNmLow));
        });
        if (matchList(readTenantList('erp_customers_v1'))) {
            return { code: '1103', parent: '11', cls: 'asset', nature: 'debit', name: 'ذمم العملاء (المدينون)' };
        }
        if (matchList(readTenantList('erp_suppliers_v1'))) {
            return { code: '2101', parent: '21', cls: 'liability', nature: 'credit', name: 'ذمم الموردين (الدائنون)' };
        }
        if (matchList([...readTenantList('erp_safes_v1'), ...readTenantList('erp_vaults_v1')])) {
            return { code: '1101', parent: '11', cls: 'asset', nature: 'debit', name: 'النقدية بالخزائن' };
        }
        if (matchList(readTenantList('erp_banks_v1'))) {
            return { code: '1102', parent: '11', cls: 'asset', nature: 'debit', name: 'النقدية بالبنوك' };
        }
        // 3. Fallback by document type
        const dt = String(docType || '').toLowerCase();
        if (dt.includes('sales')) return { code: '4101', parent: '4', cls: 'revenue', nature: 'credit', name: 'إيرادات المبيعات' };
        if (dt.includes('purchase')) return { code: '5102', parent: '5', cls: 'expense', nature: 'debit', name: 'المشتريات وتكاليف التوريد' };
        if (dt.includes('cogs')) return { code: '5101', parent: '5', cls: 'expense', nature: 'debit', name: 'تكلفة البضاعة المباعة (COGS)' };
        return { code: '5203', parent: '5', cls: 'expense', nature: 'debit', name: 'مصروفات إدارية وعمومية' };
    }

    function enrichGLEntry(entry) {
        if (!entry || typeof entry !== 'object') return entry;
        if (!entry.coaCode) {
            const m = resolveAccount(entry.account || entry.accountId, entry.accountName, entry.type);
            entry.coaCode = m.code;
            entry.coaParentCode = m.parent;
            entry.coaClass = m.cls;
            entry.coaControlName = m.name;
        }
        return entry;
    }

    function enrichAllGL(list) {
        if (!Array.isArray(list)) return list;
        for (let i = 0; i < list.length; i++) enrichGLEntry(list[i]);
        return list;
    }

    function ensureLocalCoaHydrated() {
        try {
            const cur = getTree();
            if (cur && cur.length >= 20) return;
            const sharedReq = (typeof window.__mgFetchMasterDataShared === 'function')
                ? window.__mgFetchMasterDataShared(false)
                : (() => {
                    const c = window.__mgMasterDataCache || (window.__mgMasterDataCache = { ts: 0, json: null, promise: null });
                    if (c.promise) return c.promise;
                    if (c.ts && (Date.now() - c.ts) < 30000) return Promise.resolve(c.json);
                    const hdrs = {};
                    const tok = localStorage.getItem('authToken') || localStorage.getItem('erp_token') || localStorage.getItem('token') || '';
                    const tid = (window.SERVER_TENANT && window.SERVER_TENANT.id) || localStorage.getItem('currentTenantId') || '';
                    if (tok) hdrs['Authorization'] = 'Bearer ' + tok;
                    if (tid) hdrs['X-Tenant-Id'] = String(tid);
                    c.promise = fetch('api/get_master_data.php', { headers: hdrs, credentials: 'same-origin' })
                        .then(r => (r && r.ok) ? r.json() : null)
                        .then(j => { c.ts = Date.now(); c.json = j; return j; })
                        .catch(() => { c.ts = Date.now(); return null; })
                        .finally(() => { c.promise = null; });
                    return c.promise;
                })();
            Promise.resolve(sharedReq)
                .then(j => {
                    const list = j && j.data && Array.isArray(j.data.accounts) ? j.data.accounts : (Array.isArray(j && j.accounts) ? j.accounts : null);
                    if (list && list.length > 0) {
                        localStorage.setItem('erp_accounts_v1', JSON.stringify(list));
                        if (window.DB_STORE && window.getTenantKey) window.DB_STORE[window.getTenantKey('erp_accounts_v1')] = JSON.stringify(list);
                        window.dispatchEvent(new CustomEvent('magaies:coa-ready', { detail: { count: list.length } }));
                    }
                }).catch(() => {});
        } catch(e) {}
    }

    window.MagaiesCOA = {
        getTree,
        resolveAccount,
        enrichGLEntry,
        enrichAllGL,
        ensureLocalCoaHydrated,
        openTreeScreen: function() { window.location.href = 'master-data.php?tab=tab-accounts'; }
    };
    if (typeof document !== 'undefined') {
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ensureLocalCoaHydrated, { once: true });
        else setTimeout(ensureLocalCoaHydrated, 120);
    }
})();
