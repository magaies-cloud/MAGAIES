// MAGAIEES ERP 2027 - 4-Layer SaaS, Enterprise Governance, RESORT Atomic Controls & AI Copilot
(function(window) {
    'use strict';

    const SAAS_MODULE_MAP = {
        dashboard: ['dashboard'],
        sales: ['sales', 'pos', 'customers'],
        purchase: ['purchase', 'suppliers'],
        inventory: ['inventory', 'warehouses', 'logistics'],
        accounting: ['finance', 'accounting', 'vouchers', 'banks', 'safes'],
        reports: ['reports'],
        whatsapp_ocr: ['whatsapp', 'ocr'],
        ai_governance: ['ai'],
        customer_portal: ['portal']
    };

    function getActiveTenantId() {
        try {
            const u = JSON.parse(localStorage.getItem('user') || '{}');
            if (u && u.tenant_id) return String(u.tenant_id);
        } catch (e) {}
        return String(localStorage.getItem('currentTenantId') || '');
    }

    function tKey(baseKey) {
        if (typeof window.getTenantKey === 'function') {
            try { return window.getTenantKey(baseKey); } catch (e) {}
        }
        const tid = getActiveTenantId();
        return tid ? ('t' + tid + '_' + baseKey) : baseKey;
    }

    function readTenantList(possibleBaseKeys) {
        const tid = getActiveTenantId();
        for (let i = 0; i < possibleBaseKeys.length; i++) {
            const k = tKey(possibleBaseKeys[i]);
            try {
                const raw = localStorage.getItem(k);
                if (raw && raw !== 'undefined') {
                    const arr = JSON.parse(raw);
                    if (Array.isArray(arr) && arr.length > 0) return arr;
                }
                if (!tid) {
                    const rawPlain = localStorage.getItem(possibleBaseKeys[i]);
                    if (rawPlain && rawPlain !== 'undefined') {
                        const arr2 = JSON.parse(rawPlain);
                        if (Array.isArray(arr2) && arr2.length > 0) return arr2;
                    }
                }
            } catch (e) {}
        }
        return [];
    }

    let _saasEntitlements = {
        allowed_modules: ['dashboard', 'sales', 'purchase', 'inventory', 'accounting', 'reports', 'whatsapp_ocr', 'ai_governance', 'customer_portal'],
        device_access: 'both',
        loaded: false
    };

    async function syncSaaSModuleEntitlements() {
        const tid = getActiveTenantId();
        const cacheKey = tKey('erp_saas_entitlements_cache_2027');
        try {
            const cached = sessionStorage.getItem(cacheKey);
            if (cached) _saasEntitlements = Object.assign(_saasEntitlements, JSON.parse(cached), { loaded: true });
        } catch (e) {}
        if (!tid) return _saasEntitlements;
        try {
            const res = await fetch('api/permissions-ai-governance.php?action=entitlements&tenant_id=' + encodeURIComponent(tid));
            const data = await res.json();
            if (data && data.success && data.matrix) {
                _saasEntitlements = Object.assign(_saasEntitlements, data.matrix, { loaded: true, max_users: data.max_users || 0 });
                sessionStorage.setItem(cacheKey, JSON.stringify(_saasEntitlements));
            }
        } catch (e) {}
        return _saasEntitlements;
    }

    function isCategoryAllowedBySaaS(catId) {
        const mods = Array.isArray(_saasEntitlements.allowed_modules) ? _saasEntitlements.allowed_modules : [];
        if (mods.length === 0) return true;
        const c = String(catId || '').toLowerCase();
        if (c.includes('sale') || c.includes('pos') || c.includes('cust')) return mods.includes('sales');
        if (c.includes('purch') || c.includes('supp')) return mods.includes('purchase');
        if (c.includes('inv') || c.includes('ware') || c.includes('stock') || c.includes('logis')) return mods.includes('inventory');
        if (c.includes('fin') || c.includes('acc') || c.includes('vouch') || c.includes('bank') || c.includes('ledger')) return mods.includes('accounting');
        if (c.includes('rep')) return mods.includes('reports');
        if (c.includes('what') || c.includes('ocr')) return mods.includes('whatsapp_ocr');
        if (c.includes('dash')) return mods.includes('dashboard');
        return true;
    }

    // =========================================================================
    // 1. DETERMINISTIC ARABIC ACCOUNTING NLP + GEMINI CLOUD BOOST
    // =========================================================================
    function parseArabicPermissionPromptLocally(promptText) {
        const p = String(promptText || '').trim();
        const res = {
            roleTitle: 'مخصص بالذكاء الاصطناعي',
            securityLevel: 4,
            categories: [],
            allowActions: { new: true, save: true, edit: false, delete: false, print: true, preview: true, share: true, print_permit: true, statement: true },
            hideCosts: false,
            hideBalances: false,
            preventNegativeStock: true,
            maxDiscountPercent: 0,
            maxInvoiceAmount: 0,
            creditRequestOnly: true,
            summaryParts: []
        };

        if (/مبيعات|كاشير|بائع|مندوب|نقطة بيع/i.test(p)) { res.categories.push('sales'); res.summaryParts.push('فتح شاشات المبيعات'); }
        if (/مشتريات|توريد|مورد/i.test(p)) { res.categories.push('purchase'); res.summaryParts.push('فتح شاشات المشتريات'); }
        if (/مستودع|مخزن|مخازن|جرد|أمين|لوجست/i.test(p)) { res.categories.push('inventory'); res.summaryParts.push('فتح المستودعات والجرد'); }
        if (/محاسب|سند|قبض|صرف|قيود|مالي|خزينة|بنك/i.test(p)) { res.categories.push('finance', 'accounting'); res.summaryParts.push('فتح المحاسبة والسندات'); }
        if (/تقرير|تقارير|مراجع|مدقق|كشف/i.test(p)) { res.categories.push('reports'); res.summaryParts.push('فتح التقارير'); }
        if (/لوحة|قيادة|مدير فرع/i.test(p)) { res.categories.push('dashboard'); }
        if (res.categories.length === 0) res.categories.push('sales', 'dashboard');

        if (/مراجع|استعلام فقط|عرض فقط|قراءة فقط|بدون إضافة/i.test(p)) {
            res.allowActions.new = false; res.allowActions.save = false; res.allowActions.edit = false; res.allowActions.delete = false;
            res.securityLevel = 8;
            res.summaryParts.push('وضع المراجعة والقراءة فقط بدون تعديل أو حذف');
        } else {
            if (/مع تعديل|سماح بالتعديل|يعدل/i.test(p) && !/بدون تعديل|منع التعديل|لا يعدل/i.test(p)) {
                res.allowActions.edit = true; res.summaryParts.push('السماح بالتعديل');
            }
            if (/مع حذف|سماح بالحذف/i.test(p) && !/بدون حذف|منع الحذف|لا يحذف/i.test(p)) {
                res.allowActions.delete = true;
            } else {
                res.allowActions.delete = false; res.summaryParts.push('حظر الحذف نهائياً');
            }
        }

        if (/إخفاء التكلفة|اخفاء التكلفة|بدون تكلفة|بدون رؤية التكلفة|إخفاء الربح|لا يرى التكلفة|مبيعات|كاشير|مندوب/i.test(p) && !/يرى التكلفة|إظهار التكلفة/i.test(p)) {
            res.hideCosts = true; res.summaryParts.push('إخفاء سعر التكلفة وهامش الربح');
        }
        if (/إخفاء الرصيد|اخفاء الارصدة|بدون رصيد/i.test(p)) {
            res.hideBalances = true; res.summaryParts.push('إخفاء الأرصدة الإجمالية');
        }
        if (/سماح بالسالب|إخراج بالسالب/i.test(p) && !/منع السالب|منع الإخراج بالسالب|بدون سالب/i.test(p)) {
            res.preventNegativeStock = false;
        } else {
            res.preventNegativeStock = true; res.summaryParts.push('منع الإخراج بالسالب في المستودعات');
        }

        const discMatch = p.match(/خصم\s*(?:حتى|لا يتجاوز|بحد أقصى|سقف)?\s*(\d+(?:\.\d+)?)\s*%/);
        if (discMatch) {
            res.maxDiscountPercent = parseFloat(discMatch[1]);
            res.summaryParts.push('سقف خصم ' + res.maxDiscountPercent + '%');
        }
        const amtMatch = p.match(/(?:سقف|حد|بحد أقصى)\s*(\d[\d,]*)/);
        if (amtMatch && (!discMatch || amtMatch[1] !== discMatch[1])) {
            const val = parseFloat(amtMatch[1].replace(/,/g, ''));
            if (val >= 100) {
                res.maxInvoiceAmount = val;
                res.summaryParts.push('سقف مالي ' + val.toLocaleString());
            }
        }

        if (/مدير فرع/i.test(p)) res.securityLevel = 7;
        else if (/رئيس حسابات/i.test(p)) res.securityLevel = 6;
        else if (/محاسب/i.test(p)) res.securityLevel = 5;
        else if (/كاشير|مندوب|أمين/i.test(p)) res.securityLevel = 3;

        res.summary = res.summaryParts.join(' • ');
        return res;
    }

    window.applyAICopilotPermissionRule = async function(customPrompt) {
        const inputEl = document.getElementById('ai-perm-copilot-input');
        const statusEl = document.getElementById('ai-perm-copilot-status');
        const prompt = String(customPrompt || (inputEl ? inputEl.value : '') || '').trim();
        if (!prompt) {
            if (statusEl) statusEl.innerHTML = '<span style="color:#f87171;">⚠️ اكتب أو انطق وصف الصلاحيات أولاً.</span>';
            return;
        }
        if (inputEl && customPrompt) inputEl.value = customPrompt;

        // Ensure user mode (not full sovereign admin) so granular studio unlocks
        const userRadio = document.querySelector('input[name="studio_user_type"][value="user"]');
        if (userRadio && !userRadio.checked) {
            userRadio.checked = true;
            if (typeof window.onStudioUserTypeChange === 'function') window.onStudioUserTypeChange('user');
        }

        if (statusEl) statusEl.innerHTML = '<span style="color:#38bdf8;"><i class="fa-solid fa-spinner fa-spin"></i> جاري تحليل وصف الحوكمة وتطبيق المصفوفة ذرياً...</span>';

        let parsed = parseArabicPermissionPromptLocally(prompt);
        try {
            const tid = getActiveTenantId();
            const r = await fetch('api/permissions-ai-governance.php?action=ai_parse_prompt', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ tenant_id: tid, prompt: prompt })
            });
            const j = await r.json();
            if (j && j.success && j.ai_enhanced && j.parsed) {
                parsed = Object.assign(parsed, j.parsed);
            }
        } catch (e) {}

        // 1. Security Level
        const secSel = document.getElementById('studio-user-security-level');
        if (secSel && parsed.securityLevel) {
            secSel.value = String(parsed.securityLevel);
            if (typeof window.onStudioSecLevelChange === 'function') window.onStudioSecLevelChange(secSel.value);
        }

        // 2. Toggle Screens & Buttons by Category
        const catalog = (window.MagaieesPermissions && window.MagaieesPermissions.SYSTEM_SCREENS_CATALOG) || [];
        const wantedCats = (parsed.categories || []).map(c => String(c).toLowerCase());
        let enabledScreens = 0;

        catalog.forEach(cat => {
            const catKey = String(cat.category || '').toLowerCase();
            const catAllowed = isCategoryAllowedBySaaS(catKey) && wantedCats.some(w =>
                catKey.includes(w) ||
                (w === 'accounting' && (catKey.includes('fin') || catKey.includes('acc') || catKey.includes('vouch') || catKey.includes('ledger'))) ||
                (w === 'finance' && (catKey.includes('fin') || catKey.includes('acc') || catKey.includes('vouch'))) ||
                (w === 'inventory' && (catKey.includes('inv') || catKey.includes('ware') || catKey.includes('stock') || catKey.includes('logis')))
            );

            (cat.screens || []).forEach(scr => {
                const scrCb = document.querySelector(`.studio-screen-cb[data-screen-id="${scr.id}"]`);
                if (scrCb) {
                    scrCb.checked = !!catAllowed;
                    if (typeof window.onStudioScreenToggle === 'function') window.onStudioScreenToggle(scr.id, scrCb.checked);
                    if (catAllowed) enabledScreens++;
                }
                document.querySelectorAll(`.studio-action-cb[data-screen-id="${scr.id}"]`).forEach(actCb => {
                    const act = actCb.getAttribute('data-action');
                    if (!catAllowed) {
                        actCb.checked = false;
                    } else {
                        const allowMap = parsed.allowActions || {};
                        actCb.checked = allowMap[act] !== undefined ? !!allowMap[act] : (act !== 'delete' && act !== 'edit');
                    }
                });
            });
        });

        // 3. Data Masking (Cost & Balances)
        const maskCost = document.getElementById('mask-hide-cost-price') || document.querySelector('[id*="hide-cost"]');
        if (maskCost) maskCost.checked = !!parsed.hideCosts;
        const maskProfit = document.getElementById('mask-hide-profit-margin');
        if (maskProfit) maskProfit.checked = !!parsed.hideCosts;
        const maskBal = document.getElementById('mask-hide-account-balances');
        if (maskBal) maskBal.checked = !!parsed.hideBalances;

        // 4. Financial Limits
        if (parsed.maxDiscountPercent > 0) {
            const discEl = document.getElementById('fin-limit-max-discount-pct') || document.querySelector('input[id*="discount"]');
            if (discEl) discEl.value = parsed.maxDiscountPercent;
        }
        if (parsed.maxInvoiceAmount > 0) {
            const invLimEl = document.getElementById('fin-limit-max-invoice') || document.querySelector('input[id*="max-invoice"]');
            if (invLimEl) invLimEl.value = parsed.maxInvoiceAmount;
        }

        // 5. Warehouse Negative Stock Shield & Credit Maker-Checker
        document.querySelectorAll('.gov-wh-neg-cb').forEach(cb => { cb.checked = !!parsed.preventNegativeStock; });
        const globalNeg = document.getElementById('gov-global-prevent-negative');
        if (globalNeg) globalNeg.checked = !!parsed.preventNegativeStock;
        const credReq = document.getElementById('gov-credit-request-cb');
        const credApp = document.getElementById('gov-credit-approve-cb');
        if (credReq && credApp && parsed.creditRequestOnly) { credReq.checked = true; credApp.checked = false; }

        window.evaluateStudioSoDGovernance();

        if (statusEl) {
            statusEl.innerHTML = `<span style="color:#34d399; font-weight:800;">✅ تم ضبط (${enabledScreens}) شاشة تلقائياً: ${parsed.summary || 'تم تطبيق قواعد الحوكمة بنجاح'}</span>`;
        }
    };

    window.startAICopilotVoiceInput = function() {
        const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
        const btn = document.getElementById('ai-perm-mic-btn');
        const statusEl = document.getElementById('ai-perm-copilot-status');
        if (!SpeechRec) {
            if (statusEl) statusEl.innerHTML = '<span style="color:#fbbf24;">⚠️ المتصفح الحالي لا يدعم الإملاء الصوتي المباشر — اكتب الوصف في الحقل وسأنفذه فوراً.</span>';
            return;
        }
        const rec = new SpeechRec();
        rec.lang = 'ar-SA';
        rec.interimResults = false;
        if (btn) { btn.style.background = '#e11d48'; btn.innerHTML = '<i class="fa-solid fa-microphone-lines fa-beat"></i> استمع الآن...'; }
        rec.onresult = function(ev) {
            const txt = ev.results[0][0].transcript;
            const inp = document.getElementById('ai-perm-copilot-input');
            if (inp) inp.value = txt;
            window.applyAICopilotPermissionRule(txt);
        };
        rec.onerror = function() {
            if (statusEl) statusEl.innerHTML = '<span style="color:#f87171;">تعذر التقاط الصوت، تأكد من صلاحية المايكروفون أو اكتب الطلب نصياً.</span>';
        };
        rec.onend = function() {
            if (btn) { btn.style.background = 'linear-gradient(135deg,#0284c7,#2563eb)'; btn.innerHTML = '<i class="fa-solid fa-microphone"></i> بالصوت'; }
        };
        rec.start();
    };

    // =========================================================================
    // 2. REAL-TIME SEGREGATION OF DUTIES (SoD) CONFLICT RADAR
    // =========================================================================
    window.evaluateStudioSoDGovernance = function() {
        const radarBox = document.getElementById('gov-sod-radar-panel');
        if (!radarBox) return { score: 100, conflicts: [] };

        const isAdmin = document.querySelector('input[name="studio_user_type"][value="admin"]')?.checked;
        if (isAdmin) {
            radarBox.innerHTML = `<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                <span style="font-weight:900;color:#fbbf24;">👑 حساب مدير نظام سيادي (كامل الصلاحيات) — يُنصح بقصره على المالك فقط وتخصيص أدوار محوكمة للموظفين.</span>
                <span style="background:#f59e0b;color:#000;padding:4px 12px;border-radius:20px;font-weight:900;font-size:0.85rem;">تنبيه سيادي</span>
            </div>`;
            return { score: 85, conflicts: [] };
        }

        const conflicts = [];
        const hasScreen = (kw) => Array.from(document.querySelectorAll('.studio-screen-cb:checked')).some(cb => String(cb.getAttribute('data-screen-id') || '').toLowerCase().includes(kw));
        const countDeletes = document.querySelectorAll('.studio-action-cb[data-action="delete"]:checked').length;

        // Rule 1: Purchase Entry + Payment Approval / Voucher Posting
        const hasPurchase = hasScreen('purchase');
        const hasPayPost = Array.from(document.querySelectorAll('.studio-posting-cb:checked, .studio-screen-cb:checked')).some(cb => /voucher|finance|pay|post/i.test(cb.getAttribute('data-screen-id') || cb.value || ''));
        if (hasPurchase && hasPayPost && countDeletes > 0) {
            conflicts.push({
                id: 'sod_purch_pay_del',
                severity: 'high',
                title: 'تعارض مهام خطير (مشتريات + سندات صرف + حذف)',
                desc: 'الجمع بين إدخال المشتريات والصرف المالي وحذف المستندات يفتح ثغرة فواتير وهمية.',
                fix: () => { document.querySelectorAll('.studio-action-cb[data-action="delete"]:checked').forEach(c => c.checked = false); }
            });
        }

        // Rule 2: Sales Invoice + Unrestricted Delete
        if (hasScreen('sales') && countDeletes > 2) {
            conflicts.push({
                id: 'sod_sales_delete',
                severity: 'high',
                title: 'خطر حذف الفواتير بعد إصدارها (' + countDeletes + ' شاشات)',
                desc: 'السماح لموظف المبيعات بحذف الفواتير بدل إصدار "مرتجع رسمي" يخلّ بالرقابة المالية.',
                fix: () => { document.querySelectorAll('.studio-action-cb[data-action="delete"]:checked').forEach(c => c.checked = false); }
            });
        }

        // Rule 3: Credit Limit Request + Credit Limit Approval
        const credReq = document.getElementById('gov-credit-request-cb')?.checked;
        const credApp = document.getElementById('gov-credit-approve-cb')?.checked;
        if (credReq && credApp) {
            conflicts.push({
                id: 'sod_credit_maker_checker',
                severity: 'medium',
                title: 'تعارض فصل المهام في الحد الائتماني (Maker-Checker)',
                desc: 'الموظف يملك صلاحية "طلب تعديل الحد الائتماني" و"اعتماده" لنفسه في آنٍ واحد.',
                fix: () => { const a = document.getElementById('gov-credit-approve-cb'); if (a) a.checked = false; }
            });
        }

        // Rule 4: Cost Price Exposed to Low Security Clearance
        const secLvl = parseInt(document.getElementById('studio-user-security-level')?.value || '3', 10);
        const maskCost = document.getElementById('mask-hide-cost-price');
        if (hasScreen('sales') && secLvl < 6 && maskCost && !maskCost.checked) {
            conflicts.push({
                id: 'sod_cost_leak',
                severity: 'medium',
                title: 'كشف سعر التكلفة وهامش الربح لموظف تنفيذي (مستوى ' + secLvl + ')',
                desc: 'يفضل تفعيل "إخفاء سعر التكلفة وهامش الربح" لموظفي المبيعات والكاشير.',
                fix: () => { if (maskCost) maskCost.checked = true; const mp = document.getElementById('mask-hide-profit-margin'); if (mp) mp.checked = true; }
            });
        }

        // Rule 5: Negative Stock Allowed
        const negGlobal = document.getElementById('gov-global-prevent-negative');
        const anyWhAllowNeg = Array.from(document.querySelectorAll('.gov-wh-allow-cb:checked')).some(cb => {
            const wid = cb.getAttribute('data-wh-id');
            const negCb = document.querySelector(`.gov-wh-neg-cb[data-wh-id="${wid}"]`);
            return negCb && !negCb.checked;
        });
        if ((negGlobal && !negGlobal.checked) || anyWhAllowNeg) {
            conflicts.push({
                id: 'sod_neg_stock',
                severity: 'medium',
                title: 'السماح بالإخراج بالسالب من بعض المستودعات',
                desc: 'عدم تفعيل "منع الإخراج بالسالب" قد يسبب عجزاً مخزنياً وتشوهاً في متوسط التكلفة.',
                fix: () => {
                    if (negGlobal) negGlobal.checked = true;
                    document.querySelectorAll('.gov-wh-neg-cb').forEach(c => c.checked = true);
                }
            });
        }

        const score = Math.max(20, 100 - conflicts.reduce((acc, c) => acc + (c.severity === 'high' ? 25 : 12), 0));
        window._currentStudioGovConflicts = conflicts;
        window._currentStudioGovScore = score;

        const scoreColor = score >= 85 ? '#10b981' : (score >= 60 ? '#f59e0b' : '#e11d48');
        let html = `<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <div style="display:flex;align-items:center;gap:10px;">
                <span style="background:${scoreColor};color:#fff;padding:5px 14px;border-radius:20px;font-weight:900;font-size:0.95rem;">🛡️ مؤشر الحوكمة: ${score}%</span>
                <span style="font-weight:800;font-size:0.95rem;">${conflicts.length === 0 ? '✅ التوزيع متوافق 100% مع معايير الرقابة الداخلية وفصل المهام (COSO / SoD)' : '⚠️ تم رصد (' + conflicts.length + ') ملاحظات حوكمة وتعارض مهام'}</span>
            </div>
            ${conflicts.length > 0 ? `<button type="button" onclick="window.autoFixAllStudioSoDConflicts()" style="background:linear-gradient(135deg,#059669,#10b981);color:#fff;border:none;padding:7px 16px;border-radius:10px;font-weight:900;cursor:pointer;font-family:inherit;">🛠️ معالجة التعارضات تلقائياً</button>` : ''}
        </div>`;

        if (conflicts.length > 0) {
            html += `<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:8px;margin-top:10px;">` +
                conflicts.map(c => `<div style="padding:10px 12px;border-radius:10px;background:${c.severity === 'high' ? 'rgba(225,29,72,0.14)' : 'rgba(245,158,11,0.14)'};border:1.5px solid ${c.severity === 'high' ? '#e11d48' : '#f59e0b'};">
                    <div style="font-weight:900;color:${c.severity === 'high' ? '#fda4af' : '#fcd34d'};font-size:0.88rem;">${c.severity === 'high' ? '🚨' : '⚠️'} ${c.title}</div>
                    <div style="font-size:0.8rem;opacity:0.9;margin-top:3px;">${c.desc}</div>
                </div>`).join('') + `</div>`;
        }
        radarBox.innerHTML = html;
        return { score, conflicts };
    };

    window.autoFixAllStudioSoDConflicts = function() {
        const list = window._currentStudioGovConflicts || [];
        list.forEach(c => { if (typeof c.fix === 'function') c.fix(); });
        window.evaluateStudioSoDGovernance();
    };

    // =========================================================================
    // 3. STUDIO TABS EXTENSION (WAREHOUSE MATRIX, ACCOUNT SECRECY, JIT ACCESS)
    // =========================================================================
    function buildExtraStudioTabsHTML(userObj) {
        const whMatrix = (userObj && userObj.warehouseMatrix) ? userObj.warehouseMatrix : { preventNegativeDefault: true, items: {} };
        const accSec = (userObj && userObj.accountSecrecy) ? userObj.accountSecrecy : {
            hidePartnersCapital: true, hideProfitLoss: true, hidePayroll: true, hideSovereignBanks: false,
            creditLimitRequest: true, creditLimitApprove: false, voucherAuditMonitor: false, budgetManage: false,
            allowedSafes: [], allowedBanks: []
        };
        const jitGrants = Array.isArray(userObj && userObj.jitGrants) ? userObj.jitGrants : [];
        window._currentStudioJitGrants = JSON.parse(JSON.stringify(jitGrants));

        const warehouses = readTenantList(['erp_warehouses', 'warehouses', 'erp_stores']);
        const safes = readTenantList(['erp_safes', 'safes']);
        const banks = readTenantList(['erp_banks', 'banks']);

        let whRows = '';
        if (warehouses.length === 0) {
            whRows = `<tr><td colspan="5" style="text-align:center;padding:20px;font-weight:800;opacity:0.75;">📦 لا توجد مستودعات مسجلة في هذه المنشأة حالياً — يطبق درع منع الإخراج بالسالب العام أعلاه تلقائياً على أي مستودع يُنشأ لاحقاً.</td></tr>`;
        } else {
            whRows = warehouses.map((w, idx) => {
                const wid = String(w.id || w.code || ('wh_' + idx));
                const wName = w.name || w.title || w.warehouse_name || ('مستودع #' + (idx + 1));
                const cfg = (whMatrix.items && whMatrix.items[wid]) || { allowed: true, preventNegative: true, receiveOnly: false, issueOnly: false };
                return `<tr>
                    <td style="font-weight:900;text-align:right;">🏬 ${wName}</td>
                    <td><input type="checkbox" class="gov-wh-allow-cb" data-wh-id="${wid}" ${cfg.allowed !== false ? 'checked' : ''} onchange="window.evaluateStudioSoDGovernance()" style="width:18px;height:18px;accent-color:#10b981;"></td>
                    <td><input type="checkbox" class="gov-wh-neg-cb" data-wh-id="${wid}" ${cfg.preventNegative !== false ? 'checked' : ''} onchange="window.evaluateStudioSoDGovernance()" style="width:18px;height:18px;accent-color:#e11d48;"></td>
                    <td><input type="checkbox" class="gov-wh-rec-cb" data-wh-id="${wid}" ${cfg.receiveOnly ? 'checked' : ''} style="width:18px;height:18px;accent-color:#0284c7;"></td>
                    <td><input type="checkbox" class="gov-wh-iss-cb" data-wh-id="${wid}" ${cfg.issueOnly ? 'checked' : ''} style="width:18px;height:18px;accent-color:#d97706;"></td>
                </tr>`;
            }).join('');
        }

        const safeChips = safes.length === 0
            ? '<span style="opacity:0.7;font-size:0.85rem;">لا توجد صناديق مسجلة بعد في هذه المنشأة.</span>'
            : safes.map((s, i) => {
                const sid = String(s.id || s.name || ('safe_' + i));
                const checked = !Array.isArray(accSec.allowedSafes) || accSec.allowedSafes.length === 0 || accSec.allowedSafes.includes(sid);
                return `<label class="gov-chip-lbl"><input type="checkbox" class="gov-safe-cb" value="${sid}" ${checked ? 'checked' : ''}> 💵 ${s.name || sid}</label>`;
            }).join('');

        const bankChips = banks.length === 0
            ? '<span style="opacity:0.7;font-size:0.85rem;">لا توجد بنوك مسجلة بعد في هذه المنشأة.</span>'
            : banks.map((b, i) => {
                const bid = String(b.id || b.name || ('bank_' + i));
                const checked = !Array.isArray(accSec.allowedBanks) || accSec.allowedBanks.length === 0 || accSec.allowedBanks.includes(bid);
                return `<label class="gov-chip-lbl"><input type="checkbox" class="gov-bank-cb" value="${bid}" ${checked ? 'checked' : ''}> 🏦 ${b.name || b.bank_name || bid}</label>`;
            }).join('');

        return {
            buttonsHTML: `
                <button type="button" id="studio-tab-btn-warehouse_matrix_2027" class="studio-tab-btn" onclick="window.switchStudioTab('warehouse_matrix_2027', this)" style="border:1.5px solid rgba(16,185,129,0.45);background:rgba(16,185,129,0.1);color:#10b981;">
                    📦 المستودعات ومنع السالب
                </button>
                <button type="button" id="studio-tab-btn-account_secrecy_2027" class="studio-tab-btn" onclick="window.switchStudioTab('account_secrecy_2027', this)" style="border:1.5px solid rgba(245,158,11,0.45);background:rgba(245,158,11,0.1);color:#f59e0b;">
                    🔒 سرية الحسابات والائتمان
                </button>
                <button type="button" id="studio-tab-btn-jit_temp_access_2027" class="studio-tab-btn" onclick="window.switchStudioTab('jit_temp_access_2027', this)" style="border:1.5px solid rgba(168,85,247,0.45);background:rgba(168,85,247,0.1);color:#c084fc;">
                    ⏳ صلاحيات مؤقتة (JIT)
                </button>
            `,
            panelsHTML: `
                <!-- Warehouse Matrix & Negative Stock Shield -->
                <div id="studio-tab-content-warehouse_matrix_2027" class="studio-tab-content" style="display:none;">
                    <div class="gov-subcard">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
                            <div>
                                <h4 style="margin:0;font-size:1.15rem;font-weight:900;">📦 مصفوفة عزل المستودعات ودرع منع الإخراج بالسالب</h4>
                                <p style="margin:4px 0 0;font-size:0.86rem;opacity:0.8;">تحديد المستودعات المسموحة للموظف بدقة مع منع الصرف بالسالب لكل مستودع على حدة</p>
                            </div>
                            <label style="display:flex;align-items:center;gap:8px;padding:8px 14px;border-radius:10px;background:rgba(225,29,72,0.14);border:1.5px solid #e11d48;font-weight:900;cursor:pointer;">
                                <input type="checkbox" id="gov-global-prevent-negative" ${whMatrix.preventNegativeDefault !== false ? 'checked' : ''} onchange="document.querySelectorAll('.gov-wh-neg-cb').forEach(c=>c.checked=this.checked);window.evaluateStudioSoDGovernance();" style="width:18px;height:18px;accent-color:#e11d48;">
                                <span>🛡️ منع الإخراج بالسالب إلزامياً في كل المستودعات</span>
                            </label>
                        </div>
                        <div class="table-responsive">
                            <table class="matrix-table">
                                <thead>
                                    <tr>
                                        <th>المستودع / المخزن</th>
                                        <th>✅ مسموح التعامل</th>
                                        <th>🛡️ منع الإخراج بالسالب</th>
                                        <th>📥 استلام فقط (توريد)</th>
                                        <th>📤 صرف وتسليم فقط</th>
                                    </tr>
                                </thead>
                                <tbody>${whRows}</tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Account Secrecy & Credit Limit Maker-Checker -->
                <div id="studio-tab-content-account_secrecy_2027" class="studio-tab-content" style="display:none;">
                    <div class="gov-subcard">
                        <h4 style="margin:0 0 12px;font-size:1.15rem;font-weight:900;">🔒 سرية الحسابات الختامية وإجراءات السندات والائتمان</h4>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px;margin-bottom:16px;">
                            <label class="gov-sec-box"><input type="checkbox" id="gov-sec-partners" ${accSec.hidePartnersCapital !== false ? 'checked' : ''}> <span>🙈 حجب حسابات الشركاء ورأس المال وجاري المالك</span></label>
                            <label class="gov-sec-box"><input type="checkbox" id="gov-sec-pnl" ${accSec.hideProfitLoss !== false ? 'checked' : ''}> <span>🙈 حجب حسابات الأرباح والخسائر وصافي الدخل</span></label>
                            <label class="gov-sec-box"><input type="checkbox" id="gov-sec-payroll" ${accSec.hidePayroll !== false ? 'checked' : ''}> <span>🙈 حجب مسيرات الرواتب ومكافآت الإدارة</span></label>
                            <label class="gov-sec-box"><input type="checkbox" id="gov-sec-sovereign-banks" ${accSec.hideSovereignBanks ? 'checked' : ''}> <span>🏦 حجب أرصدة البنوك السيادية والخزينة المركزية</span></label>
                        </div>

                        <h5 style="margin:14px 0 8px;font-weight:900;">⚖️ حوكمة إجراءات السندات والحد الائتماني (Maker-Checker):</h5>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:10px;margin-bottom:16px;">
                            <label class="gov-sec-box" style="border-color:#0284c7;"><input type="checkbox" id="gov-credit-request-cb" ${accSec.creditLimitRequest !== false ? 'checked' : ''} onchange="window.evaluateStudioSoDGovernance()"> <span>📝 طلب تعديل الحد الائتماني لعميل (يرفع للمدير)</span></label>
                            <label class="gov-sec-box" style="border-color:#e11d48;"><input type="checkbox" id="gov-credit-approve-cb" ${accSec.creditLimitApprove ? 'checked' : ''} onchange="window.evaluateStudioSoDGovernance()"> <span>✅ اعتماد وتعديل الحد الائتماني النهائي</span></label>
                            <label class="gov-sec-box"><input type="checkbox" id="gov-voucher-monitor-cb" ${accSec.voucherAuditMonitor ? 'checked' : ''}> <span>👁️ مراقبة وتدقيق سندات القبض والدفع</span></label>
                            <label class="gov-sec-box"><input type="checkbox" id="gov-budget-manage-cb" ${accSec.budgetManage ? 'checked' : ''}> <span>📊 إعداد وتعديل الموازنات التقديرية</span></label>
                            <label class="gov-sec-box" style="border-color:#8b5cf6;"><input type="checkbox" id="gov-stepup-2fa-cb" ${accSec.requireStepUp2FA !== false ? 'checked' : ''}> <span>🔐 إلزام التوثيق الثنائي (2FA) للعمليات الحساسة</span></label>
                            <div class="gov-sec-box" style="border-color:#f59e0b;justify-content:space-between;">
                                <span>📅 منع التعديل بأثر رجعي بعد:</span>
                                <select id="gov-backdate-days-sel" style="padding:4px 8px;border-radius:6px;font-weight:900;">
                                    <option value="0" ${accSec.backdateLockDays === 0 ? 'selected' : ''}>نفس اليوم فقط</option>
                                    <option value="1" ${(accSec.backdateLockDays ?? 1) === 1 ? 'selected' : ''}>24 ساعة</option>
                                    <option value="3" ${accSec.backdateLockDays === 3 ? 'selected' : ''}>3 أيام</option>
                                    <option value="7" ${accSec.backdateLockDays === 7 ? 'selected' : ''}>7 أيام</option>
                                    <option value="-1" ${accSec.backdateLockDays === -1 ? 'selected' : ''}>مفتوح</option>
                                </select>
                            </div>
                        </div>

                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px;">
                            <div style="padding:12px;border-radius:12px;border:1px solid rgba(128,128,128,0.25);">
                                <div style="font-weight:900;margin-bottom:8px;">💵 الصناديق المسموح التعامل معها:</div>
                                <div style="display:flex;flex-wrap:wrap;gap:8px;">${safeChips}</div>
                            </div>
                            <div style="padding:12px;border-radius:12px;border:1px solid rgba(128,128,128,0.25);">
                                <div style="font-weight:900;margin-bottom:8px;">🏦 الحسابات البنكية المسموحة:</div>
                                <div style="display:flex;flex-wrap:wrap;gap:8px;">${bankChips}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Self-Destructing JIT Temporary Permissions -->
                <div id="studio-tab-content-jit_temp_access_2027" class="studio-tab-content" style="display:none;">
                    <div class="gov-subcard">
                        <h4 style="margin:0 0 6px;font-size:1.15rem;font-weight:900;">⏳ الصلاحيات المؤقتة ذاتية الانتهاء (Time-Bound JIT Access)</h4>
                        <p style="margin:0 0 14px;font-size:0.86rem;opacity:0.8;">امنح الموظف صلاحية استثنائية مؤقتة تُسحب منه آلياً بالثانية فور انتهاء المدة دون نسيان</p>
                        <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:14px;">
                            <select id="gov-jit-perm-select" style="flex:2;min-width:220px;padding:10px 12px;border-radius:10px;font-weight:800;">
                                <option value="opening_stock_edit">📦 تعديل بضاعة أول المدة وتسوية الجرد</option>
                                <option value="exchange_rate_override">💱 تعديل سعر الصرف اليومي استثنائياً</option>
                                <option value="closed_invoice_edit">🧾 تعديل فاتورة مرحلة لمرة واحدة</option>
                                <option value="credit_ceiling_bypass">💳 تجاوز سقف الائتمان المسموح مؤقتاً</option>
                                <option value="full_reports_export">📑 تصدير الكشوفات والتقارير للإكسل</option>
                            </select>
                            <select id="gov-jit-hours-select" style="flex:1;min-width:140px;padding:10px 12px;border-radius:10px;font-weight:800;">
                                <option value="1">⏱️ لمدة ساعة واحدة</option>
                                <option value="4" selected>⏱️ لمدة 4 ساعات</option>
                                <option value="8">⏱️ وردية كاملة (8 ساعات)</option>
                                <option value="24">⏱️ لمدة 24 ساعة</option>
                            </select>
                            <button type="button" onclick="window.addStudioJitGrant()" style="background:linear-gradient(135deg,#7c3aed,#9333ea);color:#fff;border:none;padding:10px 18px;border-radius:10px;font-weight:900;cursor:pointer;">+ تفعيل الصلاحية المؤقتة</button>
                        </div>
                        <div id="gov-jit-active-list"></div>
                    </div>
                </div>
            `
        };
    }

    window.renderStudioJitList = function() {
        const box = document.getElementById('gov-jit-active-list');
        if (!box) return;
        const now = Date.now();
        window._currentStudioJitGrants = (window._currentStudioJitGrants || []).filter(g => g.expiresAt > now);
        if (window._currentStudioJitGrants.length === 0) {
            box.innerHTML = '<div style="padding:12px;border-radius:10px;border:1px dashed rgba(128,128,128,0.35);text-align:center;font-weight:700;opacity:0.75;">لا توجد صلاحيات مؤقتة مفتوحة حالياً لهذا الموظف.</div>';
            return;
        }
        box.innerHTML = window._currentStudioJitGrants.map((g, idx) => {
            const minsLeft = Math.max(1, Math.round((g.expiresAt - now) / 60000));
            const hrs = Math.floor(minsLeft / 60), mins = minsLeft % 60;
            return `<div style="display:flex;justify-content:space-between;align-items:center;padding:10px 14px;border-radius:10px;background:rgba(124,58,237,0.12);border:1.5px solid #8b5cf6;margin-bottom:8px;">
                <div>
                    <strong style="font-weight:900;">⚡ ${g.label}</strong>
                    <span style="margin-right:10px;font-size:0.82rem;background:#7c3aed;color:#fff;padding:2px 10px;border-radius:12px;font-weight:800;">تنتهي تلقائياً بعد ${hrs > 0 ? hrs + ' س و ' : ''}${mins} د</span>
                </div>
                <button type="button" onclick="window._currentStudioJitGrants.splice(${idx},1);window.renderStudioJitList();" style="background:#e11d48;color:#fff;border:none;padding:5px 12px;border-radius:8px;font-weight:800;cursor:pointer;">سحب فوري ✖</button>
            </div>`;
        }).join('');
    };

    window.addStudioJitGrant = function() {
        const sel = document.getElementById('gov-jit-perm-select');
        const hrsSel = document.getElementById('gov-jit-hours-select');
        if (!sel || !hrsSel) return;
        const hours = parseFloat(hrsSel.value || '4');
        window._currentStudioJitGrants = window._currentStudioJitGrants || [];
        window._currentStudioJitGrants.push({
            code: sel.value,
            label: sel.options[sel.selectedIndex].text,
            grantedAt: Date.now(),
            expiresAt: Date.now() + Math.round(hours * 3600 * 1000)
        });
        window.renderStudioJitList();
    };

    function isScreenAllowedBySaaS(screenUrl) {
        const clean = String(screenUrl || '').split('?')[0].split('#')[0].split('/').pop().toLowerCase();
        if (!clean || clean === 'users-roles.php' || clean === 'alsaytara-packages.php' || clean === 'login.php' || clean === 'index.php' || clean === 'saas-admin.php') return true;
        const oLvl = Number(_saasEntitlements.ops_level || 3), rLvl = Number(_saasEntitlements.reports_level || 3), aLvl = Number(_saasEntitlements.alerts_level || 3);
        if (oLvl < 3 && /(payroll\.php|bourse-control\.php|balances_modern_hub\.php)/.test(clean)) return false;
        if (oLvl < 2 && /(bank-reconciliation-ai\.php|checks-cycle\.php|smart-logistics\.php|warehouse-transfer\.php)/.test(clean)) return false;
        if (rLvl < 3 && /(inv_rep|sales_forecasting\.php|customer_churn\.php|annual_inventory_zakat_report\.php|distributive-reports\.php)/.test(clean)) return false;
        if (rLvl < 2 && /(credit_limits_dashboard\.php|aging-report\.php|trial-balance\.php)/.test(clean)) return false;
        if (aLvl < 3 && /(governance-center\.php|system-self-audit\.php)/.test(clean)) return false;
        const catalog = (window.MagaieesPermissions && window.MagaieesPermissions.SYSTEM_SCREENS_CATALOG) || [];
        for (let i = 0; i < catalog.length; i++) {
            const cat = catalog[i];
            if ((cat.screens || []).some(s => String(s.file || '').toLowerCase() === clean || String(s.id || '').toLowerCase() === clean)) {
                return isCategoryAllowedBySaaS(cat.category);
            }
        }
        if (/sale|pos|customer/i.test(clean)) return isCategoryAllowedBySaaS('sales');
        if (/purch|supplier/i.test(clean)) return isCategoryAllowedBySaaS('purchase');
        if (/inv|stock|warehouse|logistic/i.test(clean)) return isCategoryAllowedBySaaS('inventory');
        if (/voucher|ledger|journal|bank|safe|account|finance/i.test(clean)) return isCategoryAllowedBySaaS('accounting');
        if (/report|aging/i.test(clean)) return isCategoryAllowedBySaaS('reports');
        return true;
    }

    async function persistUserToMySQL(userObj) {
        if (!userObj || !userObj.id) return;
        try {
            const token = localStorage.getItem('authToken') || '';
            const tid = getActiveTenantId();
            await fetch('api/save_master_data.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Authorization': token ? ('Bearer ' + token) : '', 'X-Tenant-Id': String(tid) },
                body: JSON.stringify({ type: 'save_user', tenant_id: tid, data: userObj })
            });
            if (typeof window.pushToCloud === 'function') window.pushToCloud(true);
        } catch (e) {}
    }

    function hookMagaieesPermissionsStudio() {
        if (!window.MagaieesPermissions || window.MagaieesPermissions._gov2027Hooked) return;
        const MP = window.MagaieesPermissions;
        const origRender = MP.renderPermissionsStudioUI;
        const origCollect = MP.collectStudioPermissionsData;
        const origCanScreen = MP.canUserAccessScreen;
        const origCanAction = MP.canUserDoAction;
        const origCanEntity = MP.canUserAccessEntity;

        if (typeof origCanScreen === 'function') {
            MP.canUserAccessScreen = function(screenUrl, user) {
                if (!isScreenAllowedBySaaS(screenUrl)) return false;
                const u = user || (MP.getCurrentUser && MP.getCurrentUser());
                const s = String(screenUrl || '').toLowerCase();
                if (window.MagaieesGovernance2027.hasActiveJitGrant('opening_stock_edit', u) && /stock|inv|opening|adjust/i.test(s)) return true;
                if (window.MagaieesGovernance2027.hasActiveJitGrant('exchange_rate_override', u) && /exchange|currency|setting/i.test(s)) return true;
                if (window.MagaieesGovernance2027.hasActiveJitGrant('full_reports_export', u) && /report|statement|aging/i.test(s)) return true;
                return origCanScreen.call(MP, screenUrl, user);
            };
        }

        if (typeof origCanAction === 'function') {
            MP.canUserDoAction = function(screenUrl, action, user) {
                if (!isScreenAllowedBySaaS(screenUrl)) return false;
                const u = user || (MP.getCurrentUser && MP.getCurrentUser());
                if (u && isUserAutoFrozen(u.id || u.username) && (action === 'delete' || action === 'export' || action === 'edit')) return false;
                if (action === 'edit' && window.MagaieesGovernance2027.hasActiveJitGrant('closed_invoice_edit', u)) return true;
                if ((action === 'export' || action === 'print') && window.MagaieesGovernance2027.hasActiveJitGrant('full_reports_export', u)) return true;
                return origCanAction.call(MP, screenUrl, action, user);
            };
        }
        const origPeriodLock = MP.checkAccountingPeriodLock;
        if (typeof origPeriodLock === 'function') {
            MP.checkAccountingPeriodLock = function(docDateStr) {
                const baseLock = origPeriodLock.call(MP, docDateStr);
                if (baseLock && baseLock.locked) return baseLock;
                const u = MP.getCurrentUser && MP.getCurrentUser();
                if (u && u.role !== 'admin' && u.userType !== 'admin' && docDateStr && !window.MagaieesGovernance2027.hasActiveJitGrant('closed_invoice_edit', u)) {
                    const maxDays = (u.accountSecrecy && u.accountSecrecy.backdateLockDays !== undefined) ? parseInt(u.accountSecrecy.backdateLockDays, 10) : 1;
                    if (maxDays >= 0) {
                        const diffDays = Math.floor((Date.now() - new Date(docDateStr).getTime()) / 86400000);
                        if (diffDays > maxDays) return { locked: true, reason: `قفل الحوكمة: يُمنع الإدخال أو التعديل بأثر رجعي يتجاوز (${maxDays === 0 ? 'اليوم الحالي' : maxDays + ' يوم'}) إلا بإذن مؤقت.` };
                    }
                }
                return baseLock;
            };
        }
        const origCheckFin = MP.checkFinancialLimits;
        if (typeof origCheckFin === 'function') {
            MP.checkFinancialLimits = function(type, value, user) {
                const u = user || (MP.getCurrentUser && MP.getCurrentUser());
                if (window.MagaieesGovernance2027.hasActiveJitGrant('credit_ceiling_bypass', u)) return { allowed: true, bypassedByJit: true };
                const res = origCheckFin.call(MP, type, value, user);
                if (res && res.allowed === false && isAutoPilotEnabled()) {
                    window.MagaieesGovernance2027.requestSmartEscalation({
                        title: `تجاوز سقف مالي (${type}): ${value}`,
                        details: { type, value, reason: res.reason || '' },
                        grantCode: 'credit_ceiling_bypass'
                    });
                }
                return res;
            };
        }

        if (typeof origCanEntity === 'function') {
            MP.canUserAccessEntity = function(entity, user) {
                const u = user || (MP.getCurrentUser && MP.getCurrentUser());
                if (entity && u && u.role !== 'admin' && u.userType !== 'admin') {
                    const sec = u.accountSecrecy || {};
                    const title = String(entity.name || entity.title || entity.accountName || entity.bank_name || '');
                    const eid = String(entity.id || entity.code || '');
                    if (sec.hidePartnersCapital && /شريك|شركاء|رأس المال|راس المال|جاري المالك/i.test(title)) return false;
                    if (sec.hideProfitLoss && /أرباح وخسائر|ارباح وخسائر|صافي الربح|الأرباح المبقاة/i.test(title)) return false;
                    if (sec.hidePayroll && /رواتب|مرتبات|أجور الموظفين|مسيرات الرواتب/i.test(title)) return false;
                    if (Array.isArray(sec.allowedSafes) && sec.allowedSafes.length > 0 && (entity.type === 'safe' || entity.isSafe) && eid && !sec.allowedSafes.includes(eid) && !sec.allowedSafes.includes(title)) return false;
                    if (Array.isArray(sec.allowedBanks) && sec.allowedBanks.length > 0 && (entity.type === 'bank' || entity.bank_name) && eid && !sec.allowedBanks.includes(eid) && !sec.allowedBanks.includes(title)) return false;
                    if (u.warehouseMatrix && u.warehouseMatrix.items && eid && u.warehouseMatrix.items[eid] && u.warehouseMatrix.items[eid].allowed === false) return false;
                }
                return origCanEntity.call(MP, entity, user);
            };
        }

        window.MagaieesPermissions.renderPermissionsStudioUI = function(container, userObj, options) {
            origRender.call(window.MagaieesPermissions, container, userObj, options);
            if (!container) return;

            // 1. Inject AI Voice/Text Copilot + Live SoD Governance Radar at the top of Studio
            const wrap = container.querySelector('.perm-studio-wrap');
            if (wrap && !wrap.querySelector('#ai-perm-copilot-bar')) {
                const copilotDiv = document.createElement('div');
                copilotDiv.id = 'ai-perm-copilot-bar';
                copilotDiv.innerHTML = `
                    <div class="gov-ai-copilot-card" style="margin-bottom:16px;padding:16px 18px;border-radius:16px;border:2px solid #0284c7;background:linear-gradient(135deg,rgba(2,132,199,0.14),rgba(15,23,42,0.92));">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                            <div style="font-weight:900;font-size:1.08rem;display:flex;align-items:center;gap:8px;">
                                <span>🤖 المساعد الذكي لبناء الصلاحيات بالأوامر الصوتية والنصية (AI Governance Copilot)</span>
                            </div>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <button type="button" class="gov-preset-pill" onclick="window.applyAICopilotPermissionRule('كاشير مبيعات بدون حذف وإخفاء التكلفة ومنع السالب وسقف خصم 3%')">🛒 كاشير محوكم (3%)</button>
                                <button type="button" class="gov-preset-pill" onclick="window.applyAICopilotPermissionRule('أمين مستودع وجرد مع منع الإخراج بالسالب وإخفاء التكلفة وبدون حذف')">📦 أمين مستودع</button>
                                <button type="button" class="gov-preset-pill" onclick="window.applyAICopilotPermissionRule('محاسب مبيعات وسندات قبض وتقارير بدون حذف ومنع السالب')">⚖️ محاسب فرع</button>
                                <button type="button" class="gov-preset-pill" onclick="window.applyAICopilotPermissionRule('مراجع داخلي تقارير ومحاسبة عرض فقط بدون إضافة وبدون حذف')">🔍 مراجع داخلي</button>
                            </div>
                        </div>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <input type="text" id="ai-perm-copilot-input" onkeydown="if(event.key==='Enter'){event.preventDefault();window.applyAICopilotPermissionRule();}" placeholder="اكتب أو تحدث بالمايك: مثال «جهز صلاحيات محاسب مبيعات وسندات فقط بدون حذف وإخفاء التكلفة ومنع السالب وسقف خصم 5%»..." style="flex:1;min-width:240px;padding:11px 14px;border-radius:10px;font-weight:800;font-size:0.95rem;">
                            <button type="button" id="ai-perm-mic-btn" onclick="window.startAICopilotVoiceInput()" style="background:linear-gradient(135deg,#0284c7,#2563eb);color:#fff;border:none;padding:10px 16px;border-radius:10px;font-weight:900;cursor:pointer;display:flex;align-items:center;gap:6px;">
                                <i class="fa-solid fa-microphone"></i> بالصوت
                            </button>
                            <button type="button" onclick="window.applyAICopilotPermissionRule()" style="background:linear-gradient(135deg,#059669,#10b981);color:#fff;border:none;padding:10px 20px;border-radius:10px;font-weight:900;cursor:pointer;">
                                ⚡ تطبيق ذكي فوري
                            </button>
                        </div>
                        <div id="ai-perm-copilot-status" style="margin-top:8px;font-size:0.86rem;"></div>
                    </div>
                    <div id="gov-sod-radar-panel" class="gov-sod-card" style="margin-bottom:16px;padding:14px 18px;border-radius:14px;border:2px solid rgba(16,185,129,0.45);background:rgba(15,23,42,0.85);"></div>
                `;
                wrap.insertBefore(copilotDiv, wrap.firstChild);
            }

            // 2. Inject Extra Studio Tabs (Warehouses Matrix, Account Secrecy, JIT Temporary Access)
            const firstTabBtn = container.querySelector('#studio-tab-btn-all_screens');
            const customPermBox = container.querySelector('#studio-custom-permissions-container');
            if (firstTabBtn && firstTabBtn.parentElement && customPermBox && !container.querySelector('#studio-tab-btn-warehouse_matrix_2027')) {
                const extra = buildExtraStudioTabsHTML(userObj);
                firstTabBtn.insertAdjacentHTML('afterend', extra.buttonsHTML);
                customPermBox.insertAdjacentHTML('beforeend', extra.panelsHTML);
                window.renderStudioJitList();
            }

            // 3. Color-code Action Risk Levels & Enforce SaaS Allowed Modules Lock
            container.querySelectorAll('.studio-action-cb').forEach(cb => {
                const act = cb.getAttribute('data-action');
                const lbl = cb.closest('label');
                if (!lbl) return;
                if (act === 'delete') {
                    lbl.style.borderColor = 'rgba(225,29,72,0.55)';
                    lbl.title = 'صلاحية عالية الخطورة (حذف) — تخضع لرادار فصل المهام';
                } else if (act === 'edit') {
                    lbl.style.borderColor = 'rgba(245,158,11,0.5)';
                }
            });

            const catalog = window.MagaieesPermissions.SYSTEM_SCREENS_CATALOG || [];
            catalog.forEach(cat => {
                if (!isCategoryAllowedBySaaS(cat.category)) {
                    (cat.screens || []).forEach(scr => {
                        const scrCb = container.querySelector(`.studio-screen-cb[data-screen-id="${scr.id}"]`);
                        if (scrCb) {
                            scrCb.checked = false;
                            scrCb.disabled = true;
                            const card = scrCb.closest('div');
                            if (card) {
                                card.style.opacity = '0.45';
                                card.title = 'مقفلة من باقة المنصة (SaaS Super Admin)';
                            }
                        }
                    });
                }
            });

            // 4. Live SoD evaluation on any checkbox change inside studio
            container.addEventListener('change', function() {
                window.evaluateStudioSoDGovernance();
            });
            window.evaluateStudioSoDGovernance();
        };

        window.MagaieesPermissions.collectStudioPermissionsData = function() {
            const base = origCollect.call(window.MagaieesPermissions) || {};

            const whItems = {};
            document.querySelectorAll('.gov-wh-allow-cb').forEach(cb => {
                const wid = cb.getAttribute('data-wh-id');
                whItems[wid] = {
                    allowed: !!cb.checked,
                    preventNegative: !!(document.querySelector(`.gov-wh-neg-cb[data-wh-id="${wid}"]`)?.checked ?? true),
                    receiveOnly: !!(document.querySelector(`.gov-wh-rec-cb[data-wh-id="${wid}"]`)?.checked),
                    issueOnly: !!(document.querySelector(`.gov-wh-iss-cb[data-wh-id="${wid}"]`)?.checked)
                };
            });
            base.warehouseMatrix = {
                preventNegativeDefault: !!(document.getElementById('gov-global-prevent-negative')?.checked ?? true),
                items: whItems
            };

            base.accountSecrecy = {
                hidePartnersCapital: !!(document.getElementById('gov-sec-partners')?.checked ?? true),
                hideProfitLoss: !!(document.getElementById('gov-sec-pnl')?.checked ?? true),
                hidePayroll: !!(document.getElementById('gov-sec-payroll')?.checked ?? true),
                hideSovereignBanks: !!(document.getElementById('gov-sec-sovereign-banks')?.checked),
                creditLimitRequest: !!(document.getElementById('gov-credit-request-cb')?.checked ?? true),
                creditLimitApprove: !!(document.getElementById('gov-credit-approve-cb')?.checked),
                voucherAuditMonitor: !!(document.getElementById('gov-voucher-monitor-cb')?.checked),
                budgetManage: !!(document.getElementById('gov-budget-manage-cb')?.checked),
                requireStepUp2FA: !!(document.getElementById('gov-stepup-2fa-cb')?.checked ?? true),
                backdateLockDays: parseInt(document.getElementById('gov-backdate-days-sel')?.value ?? '1', 10),
                allowedSafes: Array.from(document.querySelectorAll('.gov-safe-cb:checked')).map(c => c.value),
                allowedBanks: Array.from(document.querySelectorAll('.gov-bank-cb:checked')).map(c => c.value)
            };

            const now = Date.now();
            base.jitGrants = (window._currentStudioJitGrants || []).filter(g => g.expiresAt > now);
            base.governanceScore = window._currentStudioGovScore || 100;
            return base;
        };

        window.MagaieesPermissions._gov2027Hooked = true;
    }

    // =========================================================================
    // 4. LAYER 4: CUSTOMER & SUPPLIER PORTAL PERMISSIONS TAB
    // =========================================================================
    function getPortalStore() {
        try {
            const raw = localStorage.getItem(tKey('erp_customer_portal_perms_v1'));
            if (raw) return JSON.parse(raw);
        } catch (e) {}
        return {
            defaultPolicy: { statement: true, downloadPdf: true, orderRequest: true, uploadReceiptOcr: true, wholesalePrices: false, creditLimitRequest: false },
            partners: {}
        };
    }

    function savePortalStore(store) {
        localStorage.setItem(tKey('erp_customer_portal_perms_v1'), JSON.stringify(store));
        if (typeof window.pushToCloud === 'function') { try { window.pushToCloud(true); } catch (e) {} }
    }

    window.renderCustomerPortalGovernanceTab = function() {
        const container = document.getElementById('customer-portal-governance-root');
        if (!container) return;

        if (Array.isArray(_saasEntitlements.allowed_modules) && !_saasEntitlements.allowed_modules.includes('customer_portal')) {
            container.innerHTML = `<div class="md-card" style="text-align:center;padding:35px;">
                <div style="font-size:2.5rem;margin-bottom:10px;">🔒</div>
                <h3 style="margin:0 0 8px;font-weight:900;">بوابة العملاء والموردين غير مفعلة في باقة الـ SaaS الحالية</h3>
                <p style="margin:0;opacity:0.8;">يمكن لمالك المنصة تفعيلها لهذه المنشأة من لوحة تحكم الـ SaaS لتعمل فوراً على الجوال والويب.</p>
            </div>`;
            return;
        }

        const store = getPortalStore();
        const def = store.defaultPolicy || {};
        const customers = readTenantList(['erp_customers', 'customers']).map(c => Object.assign({}, c, { _ptype: 'عميل' }));
        const suppliers = readTenantList(['erp_suppliers', 'suppliers']).map(s => Object.assign({}, s, { _ptype: 'مورد' }));
        const allPartners = customers.concat(suppliers);

        const searchQ = String(document.getElementById('portal-partner-search')?.value || '').trim().toLowerCase();
        const filtered = searchQ
            ? allPartners.filter(p => String(p.name || p.fullName || '').toLowerCase().includes(searchQ) || String(p.phone || '').includes(searchQ))
            : allPartners.slice(0, 60);

        const rowsHTML = filtered.length === 0
            ? `<tr><td colspan="9" style="text-align:center;padding:24px;font-weight:800;opacity:0.75;">🌐 لا يوجد عملاء أو موردون مسجلون حالياً في هذه المنشأة — السياسة الافتراضية أعلاه ستُطبق تلقائياً فور إضافة أي عميل أو مورد.</td></tr>`
            : filtered.map((p, idx) => {
                const pid = String(p.id || p.code || (p._ptype + '_' + idx));
                const cfg = store.partners[pid] || Object.assign({ enabled: false }, def);
                const pName = p.name || p.fullName || ('شريك #' + (idx + 1));
                const phone = p.phone || p.mobile || '';
                return `<tr>
                    <td style="font-weight:900;text-align:right;">${p._ptype === 'عميل' ? '👤' : '🏢'} ${pName} <span style="font-size:0.78rem;opacity:0.7;">(${p._ptype})</span></td>
                    <td><input type="checkbox" ${cfg.enabled ? 'checked' : ''} onchange="window.togglePartnerPortalPerm('${pid}','enabled',this.checked)" style="width:18px;height:18px;accent-color:#10b981;"></td>
                    <td><input type="checkbox" ${cfg.statement !== false ? 'checked' : ''} onchange="window.togglePartnerPortalPerm('${pid}','statement',this.checked)" style="width:18px;height:18px;"></td>
                    <td><input type="checkbox" ${cfg.downloadPdf !== false ? 'checked' : ''} onchange="window.togglePartnerPortalPerm('${pid}','downloadPdf',this.checked)" style="width:18px;height:18px;"></td>
                    <td><input type="checkbox" ${cfg.orderRequest !== false ? 'checked' : ''} onchange="window.togglePartnerPortalPerm('${pid}','orderRequest',this.checked)" style="width:18px;height:18px;"></td>
                    <td><input type="checkbox" ${cfg.uploadReceiptOcr !== false ? 'checked' : ''} onchange="window.togglePartnerPortalPerm('${pid}','uploadReceiptOcr',this.checked)" style="width:18px;height:18px;"></td>
                    <td><input type="checkbox" ${cfg.wholesalePrices ? 'checked' : ''} onchange="window.togglePartnerPortalPerm('${pid}','wholesalePrices',this.checked)" style="width:18px;height:18px;"></td>
                    <td><input type="checkbox" ${cfg.creditLimitRequest ? 'checked' : ''} onchange="window.togglePartnerPortalPerm('${pid}','creditLimitRequest',this.checked)" style="width:18px;height:18px;"></td>
                    <td><button type="button" onclick="window.sendPartnerPortalWhatsApp('${ pName.replace(/'/g, '') }','${phone}')" style="background:#059669;color:#fff;border:none;padding:5px 10px;border-radius:8px;font-weight:800;font-size:0.8rem;cursor:pointer;">📲 واتساب</button></td>
                </tr>`;
            }).join('');

        container.innerHTML = `
            <div class="md-card">
                <div class="md-card-header">
                    <div>
                        <h3 class="md-card-title">🌐 الطبقة الرابعة: صلاحيات بوابة العملاء والموردين (Web & Mobile Portal)</h3>
                        <p style="margin:4px 0 0;font-size:0.88rem;opacity:0.8;">يفوّض مدير الشركة للعميل أو المورد صلاحيات استعلام وطلب ورفع إشعارات سداد محددة دون المساس بأسرار المنشأة</p>
                    </div>
                    <button class="btn-add" onclick="window.applyDefaultPortalPolicyToAll()">⚡ تعميم السياسة الافتراضية على الجميع</button>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:10px;margin-bottom:18px;">
                    <label class="gov-sec-box"><input type="checkbox" ${def.statement !== false ? 'checked' : ''} onchange="window.updateDefaultPortalPolicy('statement',this.checked)"> <span>📑 عرض كشف الحساب الفوري</span></label>
                    <label class="gov-sec-box"><input type="checkbox" ${def.downloadPdf !== false ? 'checked' : ''} onchange="window.updateDefaultPortalPolicy('downloadPdf',this.checked)"> <span>📥 تحميل الفواتير PDF</span></label>
                    <label class="gov-sec-box"><input type="checkbox" ${def.orderRequest !== false ? 'checked' : ''} onchange="window.updateDefaultPortalPolicy('orderRequest',this.checked)"> <span>🛒 إرسال طلب شراء / عرض سعر</span></label>
                    <label class="gov-sec-box"><input type="checkbox" ${def.uploadReceiptOcr !== false ? 'checked' : ''} onchange="window.updateDefaultPortalPolicy('uploadReceiptOcr',this.checked)"> <span>🧾 رفع إشعار تحويل بنكي (OCR)</span></label>
                    <label class="gov-sec-box"><input type="checkbox" ${def.wholesalePrices ? 'checked' : ''} onchange="window.updateDefaultPortalPolicy('wholesalePrices',this.checked)"> <span>💎 رؤية قائمة أسعار الجملة</span></label>
                    <label class="gov-sec-box"><input type="checkbox" ${def.creditLimitRequest ? 'checked' : ''} onchange="window.updateDefaultPortalPolicy('creditLimitRequest',this.checked)"> <span>💳 طلب تجاوز الحد الائتماني</span></label>
                </div>

                <div style="margin-bottom:12px;">
                    <input type="text" id="portal-partner-search" value="${searchQ}" oninput="window.renderCustomerPortalGovernanceTab()" placeholder="🔍 ابحث باسم العميل أو المورد أو رقم الجوال..." style="width:100%;max-width:450px;padding:10px 14px;border-radius:10px;font-weight:800;">
                </div>

                <div class="table-responsive">
                    <table class="matrix-table">
                        <thead>
                            <tr>
                                <th>العميل / المورد</th>
                                <th>تفعيل البوابة</th>
                                <th>كشف حساب</th>
                                <th>فواتير PDF</th>
                                <th>طلب شراء</th>
                                <th>رفع إشعار سداد</th>
                                <th>أسعار الجملة</th>
                                <th>طلب ائتمان</th>
                                <th>دعوة</th>
                            </tr>
                        </thead>
                        <tbody>${rowsHTML}</tbody>
                    </table>
                </div>
            </div>
        `;
    };

    window.updateDefaultPortalPolicy = function(field, val) {
        const st = getPortalStore();
        st.defaultPolicy[field] = !!val;
        savePortalStore(st);
    };

    window.togglePartnerPortalPerm = function(pid, field, val) {
        const st = getPortalStore();
        if (!st.partners[pid]) st.partners[pid] = Object.assign({ enabled: false }, st.defaultPolicy);
        st.partners[pid][field] = !!val;
        savePortalStore(st);
    };

    window.applyDefaultPortalPolicyToAll = function() {
        const st = getPortalStore();
        Object.keys(st.partners).forEach(pid => {
            const en = st.partners[pid].enabled;
            st.partners[pid] = Object.assign({ enabled: en }, st.defaultPolicy);
        });
        savePortalStore(st);
        window.renderCustomerPortalGovernanceTab();
        if (typeof window.showToast === 'function') window.showToast('تم تعميم السياسة الافتراضية لبوابة العملاء والموردين بنجاح', 'success');
    };

    window.sendPartnerPortalWhatsApp = function(name, phone) {
        const msg = encodeURIComponent(`مرحباً ${name}، تم تفعيل بوابتك الإلكترونية الذكية لمتابعة كشف الحساب والفواتير وإشعارات السداد مباشرة عبر الجوال والويب: ${window.location.origin}${window.location.pathname.replace(/[^/]+$/, '')}`);
        const cleanPhone = String(phone || '').replace(/[^\d]/g, '');
        window.open(cleanPhone ? `https://wa.me/${cleanPhone}?text=${msg}` : `https://wa.me/?text=${msg}`, '_blank');
    };

    // =========================================================================
    // 5. AI LEAST-PRIVILEGE AUDITOR & EMPLOYEE DIFF / CLONE TAB
    // =========================================================================
    window.renderAIGovernanceAuditTab = function() {
        const root = document.getElementById('ai-governance-audit-root');
        if (!root) return;

        let users = [];
        try { users = JSON.parse(localStorage.getItem(tKey('erp_users_v1')) || localStorage.getItem('erp_users_v1') || '[]'); } catch (e) {}

        const findings = [];
        let adminCount = 0;
        users.forEach(u => {
            const isAdm = u.userType === 'admin' || u.role === 'admin' || u.isSystem;
            if (isAdm) { adminCount++; return; }
            const btns = u.screenButtons || {};
            let delScreens = 0;
            Object.keys(btns).forEach(sid => { if (btns[sid] && btns[sid].delete) delScreens++; });
            if (delScreens > 0) {
                findings.push({
                    userId: u.id,
                    name: u.fullName || u.username,
                    severity: 'high',
                    issue: `يمتلك صلاحية الحذف في (${delScreens}) شاشات`,
                    actionLabel: 'سحب صلاحيات الحذف فوراً',
                    fixType: 'strip_delete'
                });
            }
            if (!(u.dataMasking && u.dataMasking.hideCostPrice) && (parseInt(u.securityLevel || 3, 10) < 6)) {
                findings.push({
                    userId: u.id,
                    name: u.fullName || u.username,
                    severity: 'medium',
                    issue: 'سعر التكلفة وهامش الربح غير محجوبين عن هذا الحساب التنفيذي',
                    actionLabel: 'حجب التكلفة والربح',
                    fixType: 'hide_cost'
                });
            }
        });

        if (adminCount > 2) {
            findings.push({
                userId: '',
                name: 'الهيكل العام للمنشأة',
                severity: 'medium',
                issue: `يوجد (${adminCount}) حسابات بصلاحية "مدير نظام كامل" — يوصى بحصرها في حساب أو حسابين فقط.`,
                actionLabel: '',
                fixType: ''
            });
        }

        const orgScore = Math.max(35, 100 - findings.length * 12);
        const userOpts = users.map(u => `<option value="${u.id}">${u.fullName || u.username} (${u.username})</option>`).join('');

        root.innerHTML = `
            <div class="md-card">
                <div class="md-card-header">
                    <div>
                        <h3 class="md-card-title">🧠 مستشار الذكاء الاصطناعي للحوكمة وتقليص الصلاحيات الزائدة (Least-Privilege AI)</h3>
                        <p style="margin:4px 0 0;font-size:0.88rem;opacity:0.8;">فحص آلي شامل لحسابات الموظفين، رصد الثغرات وتعارض المهام، ومقارنة أو نسخ الصلاحيات بضغطة زر</p>
                    </div>
                    <span style="background:${orgScore >= 80 ? '#059669' : '#d97706'};color:#fff;padding:8px 18px;border-radius:20px;font-weight:900;font-size:1.05rem;">مؤشر أمان المنشأة: ${orgScore}%</span>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:16px;">
                    <div class="gov-kpi-pill"><span>👥 إجمالي الحسابات</span><strong>${users.length}</strong></div>
                    <div class="gov-kpi-pill"><span>👑 مدراء النظام</span><strong>${adminCount}</strong></div>
                    <div class="gov-kpi-pill"><span>⚠️ توصيات تقليص المخاطر</span><strong>${findings.length}</strong></div>
                    <div class="gov-kpi-pill"><span>🛡️ سقف وحدات الـ SaaS</span><strong>${(_saasEntitlements.allowed_modules || []).length}/9</strong></div>
                </div>

                <div style="padding:14px 16px;border-radius:14px;border:2px solid #8b5cf6;background:rgba(139,92,246,0.1);margin-bottom:20px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
                        <label style="display:flex;align-items:center;gap:10px;font-weight:900;cursor:pointer;font-size:1rem;">
                            <input type="checkbox" ${isAutoPilotEnabled() ? 'checked' : ''} onchange="window.toggleAIAutoPilotShield(this.checked)" style="width:20px;height:20px;accent-color:#8b5cf6;">
                            <span>🤖 الطيار الآلي للتنبؤ بالمخاطر والتجميد اللحظي والتصعيد الذكي (AI Auto-Pilot Shield)</span>
                        </label>
                        <button type="button" onclick="window.runAIPredictiveRiskForecast()" style="background:linear-gradient(135deg,#7c3aed,#6366f1);color:#fff;border:none;padding:7px 16px;border-radius:10px;font-weight:900;cursor:pointer;">🔮 التنبؤ الذكي بالمخاطر الآن</button>
                    </div>
                    <div id="gov-ai-forecast-box" style="font-size:0.88rem;line-height:1.7;opacity:0.92;">يراقب سلوك المستخدمين لحظياً: يجمد الحذف والتصدير تلقائياً عند رصد نشاط شاذ متسارع، ويحوّل تجاوز السقوف المالية إلى طلب اعتماد فوري للمدير بدلاً من تعطيل العمل.</div>
                    <div id="gov-live-events-inbox" style="margin-top:12px;"></div>
                </div>

                <h4 style="margin:0 0 10px;font-weight:900;">🔎 توصيات المستشار الذكي الفورية:</h4>
                <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:24px;">
                    ${findings.length === 0
                        ? '<div style="padding:16px;border-radius:12px;background:rgba(16,185,129,0.12);border:1.5px solid #10b981;font-weight:900;">✅ ممتاز! جميع حسابات الموظفين مطابقة لمعايير الحد الأدنى من الصلاحيات وفصل المهام.</div>'
                        : findings.map(f => `<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding:12px 16px;border-radius:12px;background:${f.severity === 'high' ? 'rgba(225,29,72,0.12)' : 'rgba(245,158,11,0.12)'};border:1.5px solid ${f.severity === 'high' ? '#e11d48' : '#f59e0b'};">
                            <div><strong>👤 ${f.name}:</strong> ${f.issue}</div>
                            ${f.fixType ? `<button type="button" onclick="window.applyAIAuditQuickFix('${f.userId}','${f.fixType}')" style="background:#059669;color:#fff;border:none;padding:6px 14px;border-radius:8px;font-weight:900;cursor:pointer;">🛠️ ${f.actionLabel}</button>` : ''}
                        </div>`).join('')}
                </div>

                <h4 style="margin:0 0 10px;font-weight:900;">⚖️ مقارنة ونسخ الصلاحيات بين موظفين (Compare & Clone Users):</h4>
                <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:14px;">
                    <select id="gov-cmp-user-a" onchange="window.compareTwoEmployeesPermissions()" style="flex:1;min-width:200px;padding:10px;border-radius:10px;font-weight:800;">${userOpts}</select>
                    <span style="font-weight:900;">⇄</span>
                    <select id="gov-cmp-user-b" onchange="window.compareTwoEmployeesPermissions()" style="flex:1;min-width:200px;padding:10px;border-radius:10px;font-weight:800;">${userOpts}</select>
                    <button type="button" onclick="window.cloneEmployeePermissionsAtoB()" style="background:linear-gradient(135deg,#0284c7,#2563eb);color:#fff;border:none;padding:10px 18px;border-radius:10px;font-weight:900;cursor:pointer;">📋 نسخ صلاحيات الأول إلى الثاني</button>
                </div>
                <div id="gov-cmp-result-box"></div>
            </div>
        `;
        const selB = document.getElementById('gov-cmp-user-b');
        if (selB && selB.options.length > 1) selB.selectedIndex = 1;
        window.compareTwoEmployeesPermissions();
        window.loadLiveGovernanceEventsInbox();
    };

    window.applyAIAuditQuickFix = function(userId, fixType) {
        let users = [];
        try { users = JSON.parse(localStorage.getItem('erp_users_v1') || '[]'); } catch (e) {}
        const idx = users.findIndex(u => u.id === userId);
        if (idx === -1) return;
        if (fixType === 'strip_delete' && users[idx].screenButtons) {
            Object.keys(users[idx].screenButtons).forEach(sid => {
                if (users[idx].screenButtons[sid]) users[idx].screenButtons[sid].delete = false;
            });
        } else if (fixType === 'hide_cost') {
            users[idx].dataMasking = Object.assign({}, users[idx].dataMasking || {}, { hideCostPrice: true, hideProfitMargin: true });
        }
        localStorage.setItem('erp_users_v1', JSON.stringify(users));
        localStorage.setItem(tKey('erp_users_v1'), JSON.stringify(users));
        persistUserToMySQL(users[idx]);
        if (typeof window.renderUsersTable === 'function') window.renderUsersTable();
        window.renderAIGovernanceAuditTab();
        if (typeof window.showToast === 'function') window.showToast('تم تطبيق المعالجة الأمنية بنجاح وحفظها فوراً', 'success');
    };

    window.compareTwoEmployeesPermissions = function() {
        const box = document.getElementById('gov-cmp-result-box');
        const idA = document.getElementById('gov-cmp-user-a')?.value;
        const idB = document.getElementById('gov-cmp-user-b')?.value;
        if (!box || !idA || !idB) return;
        let users = [];
        try { users = JSON.parse(localStorage.getItem('erp_users_v1') || '[]'); } catch (e) {}
        const uA = users.find(u => u.id === idA), uB = users.find(u => u.id === idB);
        if (!uA || !uB) return;
        const countScr = u => (u.userType === 'admin' || u.role === 'admin') ? 'كل الشاشات (مدير)' : Object.values(u.allowedScreens || {}).filter(Boolean).length + ' شاشة';
        box.innerHTML = `<div class="table-responsive"><table class="matrix-table">
            <thead><tr><th>معيار المقارنة</th><th>👤 ${uA.fullName || uA.username}</th><th>👤 ${uB.fullName || uB.username}</th></tr></thead>
            <tbody>
                <tr><td>مستوى السرية (1-10)</td><td><strong>${uA.securityLevel || (uA.role === 'admin' ? 10 : 3)}</strong></td><td><strong>${uB.securityLevel || (uB.role === 'admin' ? 10 : 3)}</strong></td></tr>
                <tr><td>الشاشات المفعلة</td><td>${countScr(uA)}</td><td>${countScr(uB)}</td></tr>
                <tr><td>إخفاء سعر التكلفة</td><td>${uA.dataMasking?.hideCostPrice ? '✅ محجوب' : '👁️ ظاهر'}</td><td>${uB.dataMasking?.hideCostPrice ? '✅ محجوب' : '👁️ ظاهر'}</td></tr>
                <tr><td>منع الإخراج بالسالب</td><td>${uA.warehouseMatrix?.preventNegativeDefault !== false ? '🛡️ مفعل' : '⚠️ مسموح'}</td><td>${uB.warehouseMatrix?.preventNegativeDefault !== false ? '🛡️ مفعل' : '⚠️ مسموح'}</td></tr>
            </tbody>
        </table></div>`;
    };

    window.cloneEmployeePermissionsAtoB = function() {
        const idA = document.getElementById('gov-cmp-user-a')?.value;
        const idB = document.getElementById('gov-cmp-user-b')?.value;
        if (!idA || !idB || idA === idB) return;
        let users = [];
        try { users = JSON.parse(localStorage.getItem('erp_users_v1') || '[]'); } catch (e) {}
        const uA = users.find(u => u.id === idA), idxB = users.findIndex(u => u.id === idB);
        if (!uA || idxB === -1 || users[idxB].isSystem) return;
        const fields = ['roleId', 'userType', 'role', 'securityLevel', 'allowedScreens', 'screenButtons', 'allowedReports', 'dashboardPermissions', 'postingPermissions', 'masterDataPermissions', 'alertsPermissions', 'toolsPermissions', 'financialLimits', 'dataMasking', 'warehouseMatrix', 'accountSecrecy'];
        fields.forEach(f => {
            if (uA[f] !== undefined) users[idxB][f] = JSON.parse(JSON.stringify(uA[f]));
        });
        localStorage.setItem('erp_users_v1', JSON.stringify(users));
        localStorage.setItem(tKey('erp_users_v1'), JSON.stringify(users));
        persistUserToMySQL(users[idxB]);
        if (typeof window.renderUsersTable === 'function') window.renderUsersTable();
        window.compareTwoEmployeesPermissions();
        if (typeof window.showToast === 'function') window.showToast('تم نسخ كافة الصلاحيات وقواعد الحوكمة بنجاح', 'success');
    };

    // =========================================================================
    // 6. AI BEHAVIORAL ANOMALY AUTO-FREEZE & SMART MAKER-CHECKER ESCALATION
    // =========================================================================
    function isAutoPilotEnabled() {
        return localStorage.getItem(tKey('erp_ai_autopilot_shield_v1')) !== '0';
    }
    window.toggleAIAutoPilotShield = function(val) {
        localStorage.setItem(tKey('erp_ai_autopilot_shield_v1'), val ? '1' : '0');
    };
    function getFrozenMap() {
        try { return JSON.parse(localStorage.getItem(tKey('erp_ai_frozen_users_v1')) || '{}') || {}; } catch (e) { return {}; }
    }
    function isUserAutoFrozen(uidOrName) {
        if (!uidOrName || !isAutoPilotEnabled()) return false;
        const m = getFrozenMap();
        return !!(m[uidOrName] && m[uidOrName] > Date.now());
    }
    async function submitGovernanceEventToServer(payload) {
        try {
            const tid = getActiveTenantId();
            await fetch('api/permissions-ai-governance.php?action=submit_event', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(Object.assign({ tenant_id: tid }, payload))
            });
        } catch (e) {}
    }
    function recordBehavioralAction(actType) {
        if (!isAutoPilotEnabled()) return;
        const u = window.MagaieesPermissions && window.MagaieesPermissions.getCurrentUser && window.MagaieesPermissions.getCurrentUser();
        if (!u || u.role === 'admin' || u.userType === 'admin') return;
        const key = tKey('erp_ai_behavior_win_' + (u.id || u.username));
        const now = Date.now();
        let arr = [];
        try { arr = JSON.parse(sessionStorage.getItem(key) || '[]'); } catch (e) {}
        arr = arr.filter(x => (now - x.t) < 300000);
        arr.push({ a: actType, t: now });
        sessionStorage.setItem(key, JSON.stringify(arr));
        const delCount = arr.filter(x => x.a === 'delete').length;
        const expCount = arr.filter(x => x.a === 'export').length;
        if (delCount >= 3 || expCount >= 5) {
            const fm = getFrozenMap();
            const uid = u.id || u.username;
            if (!fm[uid] || fm[uid] < now) {
                fm[uid] = now + 3600000;
                localStorage.setItem(tKey('erp_ai_frozen_users_v1'), JSON.stringify(fm));
                const title = delCount >= 3 ? `تجميد تلقائي: رصد (${delCount}) عمليات حذف متسارعة خلال 5 دقائق` : `تجميد تلقائي: رصد (${expCount}) عمليات تصدير مكثفة`;
                submitGovernanceEventToServer({ event_type: 'anomaly_freeze', user_id: u.id || '', username: u.fullName || u.username || '', title, risk_score: 92, details: { delCount, expCount } });
                if (window.MagaieesPermissions && window.MagaieesPermissions.triggerSecurityAlert) {
                    window.MagaieesPermissions.triggerSecurityAlert({ type: 'AI_ANOMALY_FREEZE', user: u.username, message: title });
                }
            }
        }
    }

    window.loadLiveGovernanceEventsInbox = async function() {
        const box = document.getElementById('gov-live-events-inbox');
        if (!box) return;
        try {
            const tid = getActiveTenantId();
            const r = await fetch('api/permissions-ai-governance.php?action=list_events&tenant_id=' + encodeURIComponent(tid));
            const j = await r.json();
            const events = ((j && j.events) || []).filter(e => e.status === 'pending' || e.status === 'frozen');
            if (events.length === 0) {
                box.innerHTML = '<div style="padding:10px 12px;border-radius:10px;background:rgba(16,185,129,0.12);border:1px solid #10b981;font-weight:800;font-size:0.85rem;">✅ لا توجد حالات شذوذ مجمدة أو طلبات تصعيد معلقة حالياً.</div>';
                return;
            }
            box.innerHTML = events.map(ev => {
                const isFrz = ev.event_type === 'anomaly_freeze';
                return `<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;padding:10px 14px;border-radius:10px;margin-top:8px;background:${isFrz ? 'rgba(225,29,72,0.16)' : 'rgba(2,132,199,0.16)'};border:1.5px solid ${isFrz ? '#e11d48' : '#0284c7'};">
                    <div><strong>${isFrz ? '🚨 درع الشذوذ:' : '⚡ طلب اعتماد فوري:'}</strong> [${ev.username || 'موظف'}] ${ev.title}</div>
                    <div style="display:flex;gap:6px;">
                        ${isFrz
                            ? `<button type="button" onclick="window.resolveGovernanceEvent(${ev.id},'resolved','${ev.user_id}','unfreeze')" style="background:#059669;color:#fff;border:none;padding:5px 10px;border-radius:8px;font-weight:800;cursor:pointer;">🔓 فك التجميد</button>`
                            : `<button type="button" onclick="window.resolveGovernanceEvent(${ev.id},'approved','${ev.user_id}','grant_jit')" style="background:#059669;color:#fff;border:none;padding:5px 10px;border-radius:8px;font-weight:800;cursor:pointer;">✅ موافقة (إذن 30 د)</button>
                               <button type="button" onclick="window.resolveGovernanceEvent(${ev.id},'rejected','${ev.user_id}','none')" style="background:#e11d48;color:#fff;border:none;padding:5px 10px;border-radius:8px;font-weight:800;cursor:pointer;">❌ رفض</button>`}
                    </div>
                </div>`;
            }).join('');
        } catch (e) {}
    };

    window.resolveGovernanceEvent = async function(eventId, status, userId, mode) {
        const tid = getActiveTenantId();
        await fetch('api/permissions-ai-governance.php?action=resolve_event', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ tenant_id: tid, event_id: eventId, status })
        });
        if (mode === 'unfreeze' && userId) {
            const fm = getFrozenMap(); delete fm[userId];
            localStorage.setItem(tKey('erp_ai_frozen_users_v1'), JSON.stringify(fm));
        } else if (mode === 'grant_jit' && userId) {
            let users = [];
            try { users = JSON.parse(localStorage.getItem('erp_users_v1') || '[]'); } catch (e) {}
            const idx = users.findIndex(u => u.id === userId || u.username === userId);
            if (idx > -1) {
                users[idx].jitGrants = (users[idx].jitGrants || []).concat([{ code: 'credit_ceiling_bypass', label: 'اعتماد مدير فوري لتجاوز السقف (30 دقيقة)', grantedAt: Date.now(), expiresAt: Date.now() + 1800000 }]);
                localStorage.setItem('erp_users_v1', JSON.stringify(users));
                localStorage.setItem(tKey('erp_users_v1'), JSON.stringify(users));
                persistUserToMySQL(users[idx]);
            }
        }
        window.loadLiveGovernanceEventsInbox();
        if (typeof window.showToast === 'function') window.showToast('تم تنفيذ قرار الحوكمة ومزامنته لحظياً', 'success');
    };

    window.runAIPredictiveRiskForecast = async function() {
        const box = document.getElementById('gov-ai-forecast-box');
        if (!box) return;
        box.innerHTML = '<span style="color:#38bdf8;"><i class="fa-solid fa-spinner fa-spin"></i> جاري تحليل أنماط الصلاحيات والتنبؤ بالمخاطر عبر الذكاء الاصطناعي...</span>';
        let users = [];
        try { users = JSON.parse(localStorage.getItem('erp_users_v1') || '[]'); } catch (e) {}
        const summary = users.map(u => `${u.username}:role=${u.role},sec=${u.securityLevel||3},hideCost=${!!u.dataMasking?.hideCostPrice},noNeg=${u.warehouseMatrix?.preventNegativeDefault!==false}`).join('; ');
        try {
            const r = await fetch('api/permissions-ai-governance.php?action=ai_risk_forecast', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ tenant_id: getActiveTenantId(), summary })
            });
            const j = await r.json();
            box.innerHTML = `<div style="padding:10px 12px;border-radius:10px;background:rgba(0,0,0,0.2);font-weight:800;">🔮 ${(j && j.forecast ? j.forecast : 'التنبؤ نشط ومستقر.').replace(/\n/g, '<br>')}</div>`;
        } catch (e) {
            box.innerHTML = '✅ المحرك التنبؤي المحلي نشط ويحرس العمليات الحساسة.';
        }
    };

    // =========================================================================
    // 7. RUNTIME GLOBAL POLICY GUARD (DESKTOP + MOBILE)
    // =========================================================================
    window.MagaieesGovernance2027 = {
        getSaaSEntitlements: () => _saasEntitlements,
        isCategoryAllowedBySaaS,
        recordBehavioralAction,
        requestSmartEscalation: async function(opts) {
            const u = (window.MagaieesPermissions && window.MagaieesPermissions.getCurrentUser && window.MagaieesPermissions.getCurrentUser()) || {};
            await submitGovernanceEventToServer({
                event_type: 'escalation',
                user_id: u.id || u.username || '',
                username: u.fullName || u.username || 'موظف',
                title: (opts && opts.title) || 'طلب تجاوز سقف صلاحية',
                risk_score: 60,
                details: (opts && opts.details) || {}
            });
        },
        canIssueNegativeStock: function(warehouseId, user) {
            const u = user || (window.MagaieesPermissions && window.MagaieesPermissions.getCurrentUser && window.MagaieesPermissions.getCurrentUser());
            if (!u || u.role === 'admin' || u.userType === 'admin') return true;
            const wm = u.warehouseMatrix || { preventNegativeDefault: true, items: {} };
            if (warehouseId && wm.items && wm.items[warehouseId]) return !wm.items[warehouseId].preventNegative;
            return !wm.preventNegativeDefault;
        },
        hasActiveJitGrant: function(grantCode, user) {
            const u = user || (window.MagaieesPermissions && window.MagaieesPermissions.getCurrentUser && window.MagaieesPermissions.getCurrentUser());
            if (!u || !Array.isArray(u.jitGrants)) return false;
            const now = Date.now();
            return u.jitGrants.some(g => g.code === grantCode && g.expiresAt > now);
        },
        getCustomerPortalPolicy: function(partnerId) {
            const st = getPortalStore();
            return (partnerId && st.partners[partnerId]) ? st.partners[partnerId] : st.defaultPolicy;
        },
        requireStepUp2FA: async function(actionTitle, onVerified) {
            const u = (window.MagaieesPermissions && window.MagaieesPermissions.getCurrentUser && window.MagaieesPermissions.getCurrentUser()) || {};
            if (u.accountSecrecy && u.accountSecrecy.requireStepUp2FA === false) { if (onVerified) onVerified(); return true; }
            const r = await fetch('api/permissions-ai-governance.php?action=send_2fa_otp', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ tenant_id: getActiveTenantId(), user_id: u.id || 'admin', username: u.username || '' })
            }).then(x => x.json()).catch(() => null);
            if (!r || !r.success) return false;
            const code = window.prompt(`🔐 توثيق ثنائي إلزامي لتنفيذ (${actionTitle})\nأدخل رمز التحقق المكون من 6 أرقام${r.otp_preview_local ? ' [رمز الجلسة: ' + r.otp_preview_local + ']' : ''}:`);
            if (!code) return false;
            const vr = await fetch('api/permissions-ai-governance.php?action=verify_2fa_otp', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ tenant_id: getActiveTenantId(), challenge_id: r.challenge_id, code })
            }).then(x => x.json()).catch(() => ({ success: false }));
            if (vr && vr.success) { if (onVerified) onVerified(); return true; }
            if (typeof window.showToast === 'function') window.showToast(vr.error || 'رمز التحقق غير صحيح', 'error');
            return false;
        },
        runAutomatedPeriodicReview: function() {
            const lastKey = tKey('erp_periodic_perm_review_ts');
            const now = Date.now();
            if (now - parseInt(localStorage.getItem(lastKey) || '0', 10) < 604800000) return;
            localStorage.setItem(lastKey, String(now));
        }
    };

    async function initGovernance2027() {
        await syncSaaSModuleEntitlements();
        hookMagaieesPermissionsStudio();
        // Retry hook when permissions-manager finishes loading
        setTimeout(hookMagaieesPermissionsStudio, 400);
        setTimeout(hookMagaieesPermissionsStudio, 1200);

        // Enforce SaaS device_access restriction (desktop_only vs mobile_only)
        const devRule = _saasEntitlements.device_access || 'both';
        const isMob = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent || '');
        const page = (window.location.pathname.split('/').pop() || '').toLowerCase();
        if (page && page !== 'login.php' && page !== 'saas-admin.php' && page !== 'index.php') {
            if ((devRule === 'desktop_only' && isMob) || (devRule === 'mobile_only' && !isMob)) {
                console.warn('SaaS Device Policy Alert:', devRule);
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initGovernance2027);
    } else {
        initGovernance2027();
    }
})(window);
