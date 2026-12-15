// AL-SAYTARA 2027 - Bundle 1 (14+ Dynamic Threshold Alerts, Lens & Login Brief) + Bundle 2 (Preventive Invoice Barriers, Row Risk Coloring, Reverse Price & Multi-Ref Merger)
(function(window) {
    'use strict';

    function getTid() {
        try { const u = JSON.parse(localStorage.getItem('user') || '{}'); if (u && u.tenant_id) return String(u.tenant_id); } catch (e) {}
        return String(localStorage.getItem('currentTenantId') || '');
    }
    function tKey(base) {
        if (typeof window.getTenantKey === 'function') { try { return window.getTenantKey(base); } catch (e) {} }
        const tid = getTid();
        return tid ? ('t' + tid + '_' + base) : base;
    }
    function readList(keys) {
        const tid = getTid();
        for (let i = 0; i < keys.length; i++) {
            try {
                const v = localStorage.getItem(tKey(keys[i])) || (!tid ? localStorage.getItem(keys[i]) : null);
                if (v && v !== 'undefined') { const a = JSON.parse(v); if (Array.isArray(a)) return a; }
            } catch (e) {}
        }
        return [];
    }
    function canAlertPerm(permId) {
        const MP = window.MagaieesPermissions;
        if (!MP || typeof MP.canUserManageAlert !== 'function') return true;
        const u = MP.getCurrentUser && MP.getCurrentUser();
        if (!u || u.role === 'admin' || u.userType === 'admin') return true;
        return MP.canUserManageAlert(permId, u);
    }

    // =========================================================================
    // BUNDLE 1: 14 SMART ALERTS WITH DYNAMIC THRESHOLDS, LENS & LOGIN BRIEFING
    // =========================================================================
    const DEFAULT_RULES = [
        { id: 'r_acct_fixed_cr', cat: 'accounting', perm: 'alert_acct_nature', title: 'أصول ثابتة فرعية رصيدها الكلي دائن (انقلاب طبيعة الحساب)', unit: '', defVal: 0, screen: 'general-ledger.php' },
        { id: 'r_acct_curr_cr', cat: 'accounting', perm: 'alert_acct_nature', title: 'أصول متداولة فرعية رصيدها الكلي دائن (انكشاف محاسبي)', unit: '', defVal: 0, screen: 'balances_modern_hub.php' },
        { id: 'r_acct_liab_dr', cat: 'accounting', perm: 'alert_acct_nature', title: 'خصوم متداولة أو حقوق ملكية فرعية رصيدها مدين', unit: '', defVal: 0, screen: 'trial-balance.php' },
        { id: 'r_credit_cust_pct', cat: 'accounting', perm: 'alert_credit_early', title: 'حسابات عملاء مدينة تبقى من حدها الائتماني أقل من', unit: '%', defVal: 10, screen: 'credit_limits_dashboard.php' },
        { id: 'r_credit_supp_pct', cat: 'accounting', perm: 'alert_credit_early', title: 'حسابات موردين دائنة تبقى من سقف ائتمانها أقل من', unit: '%', defVal: 10, screen: 'partners.php' },
        { id: 'r_unposted_days', cat: 'accounting', perm: 'alert_unposted_vouch', title: 'سندات وفواتير غير مرحلة معلقة عمرها أكثر من', unit: 'يوم', defVal: 30, screen: 'vouchers-hub.php' },
        { id: 'r_forgotten_disc', cat: 'accounting', perm: 'alert_forgotten_disc', title: 'خصومات موردين مستحقة أو إشعارات خصم لم تُحسم بالسداد', unit: '', defVal: 0, screen: 'purchase.php' },
        { id: 'r_coll_followup', cat: 'customers', perm: 'alert_collection_due', title: 'حسابات وفواتير آجلة تحتاج متابعة تحصيل خلال', unit: 'يوم', defVal: 3, screen: 'aging-report.php' },
        { id: 'r_inv_max_over', cat: 'inventory', perm: 'alert_inv', title: 'مواد تجاوزت الحد الأعلى للمخزون (تكدس سيولة)', unit: '', defVal: 0, screen: 'smart_inventory_report.php' },
        { id: 'r_inv_wh_min', cat: 'inventory', perm: 'alert_inv', title: 'مواد نقصت عن الحد الأدنى أو حد الطلب في المستودع المحدد', unit: '', defVal: 0, screen: 'warehouse-inventory.php' },
        { id: 'r_inv_dead_days', cat: 'inventory', perm: 'alert_deadstock_exp', title: 'مواد راكدة لم ينفذ لها عملية بيع منذ أكثر من', unit: 'يوم', defVal: 15, screen: 'inv_rep3_deadstock.php' },
        { id: 'r_inv_expiry_days', cat: 'inventory', perm: 'alert_deadstock_exp', title: 'مواد ودفعات تنتهي صلاحيتها خلال أقل من', unit: 'يوم', defVal: 15, screen: 'enterprise-suite-2027.php?mod=expiry_batches' },
        { id: 'r_inv_low_margin', cat: 'inventory', perm: 'alert_margin_cost_jump', title: 'مواد قلّت نسبة ربحية بيعها الفعلي عن', unit: '%', defVal: 5, screen: 'inv_rep13_zero_margin.php' },
        { id: 'r_inv_cost_jump', cat: 'inventory', perm: 'alert_margin_cost_jump', title: 'مواد قفز آخر سعر شرائها عن سعر الكلفة بأكثر من', unit: '%', defVal: 10, screen: 'inv_rep12_cost_variance.php' },
        { id: 'r_inst_due_days', cat: 'customers', perm: 'alert_pur', title: 'أقساط مبيعات/مشتريات وفواتير آجلة تستحق خلال', unit: 'يوم', defVal: 15, screen: 'enterprise-suite-2027.php?mod=installments' },
        { id: 'r_hr_docs_days', cat: 'hr', perm: 'alert_hr_docs', title: 'عقود موظفين وإقامات وإجازات مستحقة خلال', unit: 'يوم', defVal: 30, screen: 'payroll.php' }
    ];

    function getAlertsCfg() {
        try {
            const raw = localStorage.getItem(tKey('erp_resort_alerts_cfg_2027'));
            if (raw) return JSON.parse(raw);
        } catch (e) {}
        const rules = {};
        DEFAULT_RULES.forEach(r => { rules[r.id] = { enabled: true, threshold: r.defVal }; });
        return { autoShowOnLogin: true, warehouseFilter: 'all', categoryFilter: 'all', rules };
    }
    function saveAlertsCfg(cfg) {
        localStorage.setItem(tKey('erp_resort_alerts_cfg_2027'), JSON.stringify(cfg));
    }

    function evaluateAll16DynamicRules() {
        const cfg = getAlertsCfg();
        const items = readList(['erp_items', 'items', 'products']);
        const customers = readList(['erp_customers', 'customers']);
        const suppliers = readList(['erp_suppliers', 'suppliers']);
        const accounts = readList(['erp_accounts', 'accounts', 'chart_of_accounts']);
        const vouchers = readList(['erp_vouchers', 'vouchers']);
        const sales = readList(['erp_sales', 'sales_invoices', 'invoices']);
        const purchases = readList(['erp_purchases', 'purchase_invoices']);
        const employees = readList(['erp_employees', 'employees']);
        const results = {};
        DEFAULT_RULES.forEach(r => { results[r.id] = []; });

        // 1-3. Account Nature Inversions
        accounts.forEach(a => {
            const bal = Number(a.balance || 0);
            const nm = String(a.name || a.title || '');
            const tp = String(a.type || a.category || '').toLowerCase();
            if (bal < 0 && (/أصول ثابتة|اصول ثابتة|مباني|سيارات|آلات/i.test(nm) || tp === 'fixed_asset')) {
                results.r_acct_fixed_cr.push({ name: nm, detail: `الرصيد الدائن الشاذ: ${bal.toLocaleString()}` });
            } else if (bal < 0 && (/صندوق|خزينة|بنك|عملاء|مدينون|مخزون|أصول متداولة/i.test(nm) || tp === 'asset')) {
                results.r_acct_curr_cr.push({ name: nm, detail: `رصيد دائن مكشوف: ${bal.toLocaleString()}` });
            } else if (bal > 0 && (/مورد|دائنون|خصوم|رأس المال|حقوق ملكية/i.test(nm) || tp === 'liability' || tp === 'equity')) {
                results.r_acct_liab_dr.push({ name: nm, detail: `رصيد مدين عكسي: ${bal.toLocaleString()}` });
            }
        });

        // 4-5. Early Credit Limit Warning (< X% remaining)
        const custPct = Number(cfg.rules.r_credit_cust_pct?.threshold ?? 10);
        customers.forEach(c => {
            const lim = Number(c.creditLimit || c.credit_limit || 0);
            const bal = Number(c.balance || c.debt || 0);
            if (lim > 0 && bal > 0) {
                const remPct = ((lim - bal) / lim) * 100;
                if (remPct <= custPct) results.r_credit_cust_pct.push({ name: c.name || 'عميل', phone: c.phone || '', detail: `المديونية: ${bal.toLocaleString()} من أصل ${lim.toLocaleString()} (متبقي ${Math.max(0, Math.round(remPct))}%)` });
            }
        });
        const suppPct = Number(cfg.rules.r_credit_supp_pct?.threshold ?? 10);
        suppliers.forEach(s => {
            const lim = Number(s.creditLimit || s.credit_limit || 0);
            const bal = Math.abs(Number(s.balance || 0));
            if (lim > 0 && bal > 0 && (((lim - bal) / lim) * 100) <= suppPct) {
                results.r_credit_supp_pct.push({ name: s.name || 'مورد', detail: `الرصيد: ${bal.toLocaleString()} / السقف: ${lim.toLocaleString()}` });
            }
        });

        // 6-8. Unposted Vouchers, Forgotten Discounts & Collection Follow-up
        const unpDays = Number(cfg.rules.r_unposted_days?.threshold ?? 30);
        vouchers.forEach(v => {
            if (v.posted === false || v.status === 'draft' || v.status === 'unposted') {
                const age = v.date ? Math.floor((Date.now() - new Date(v.date).getTime()) / 86400000) : unpDays + 1;
                if (age >= unpDays) results.r_unposted_days.push({ name: `سند #${v.number || v.id || ''}`, detail: `غير مرحل منذ ${age} يوم` });
            }
        });
        purchases.forEach(p => {
            if (Number(p.earned_discount_unclaimed || 0) > 0) {
                results.r_forgotten_disc.push({ name: `فاتورة مشتريات #${p.number || p.id}`, detail: `خصم مستحق غير محسوم: ${p.earned_discount_unclaimed}` });
            }
        });
        const colDays = Number(cfg.rules.r_coll_followup?.threshold ?? 3);
        sales.forEach(inv => {
            const rem = Number(inv.remaining || inv.due_amount || 0);
            if (rem > 0 && inv.due_date) {
                const dLeft = Math.ceil((new Date(inv.due_date).getTime() - Date.now()) / 86400000);
                if (dLeft <= colDays) results.r_coll_followup.push({ name: inv.customerName || `فاتورة #${inv.number || inv.id}`, phone: inv.customerPhone || '', detail: `متبقي ${rem.toLocaleString()} (${dLeft < 0 ? 'متأخر ' + Math.abs(dLeft) + ' يوم' : 'يستحق خلال ' + dLeft + ' يوم'})` });
            }
        });

        // 9-14. Inventory Max, Per-Warehouse Min, Deadstock, Margin & Cost Jump
        const whFilter = cfg.warehouseFilter || 'all';
        const deadDays = Number(cfg.rules.r_inv_dead_days?.threshold ?? 15);
        const minMargin = Number(cfg.rules.r_inv_low_margin?.threshold ?? 5);
        const jumpPct = Number(cfg.rules.r_inv_cost_jump?.threshold ?? 10);

        items.forEach(it => {
            if (whFilter !== 'all' && it.warehouse && String(it.warehouse) !== whFilter) return;
            const nm = it.name || it.title || 'صنف';
            const qty = Number(it.qty ?? it.stock ?? it.quantity ?? 0);
            const maxQ = Number(it.maxQty ?? it.max_stock ?? 0);
            const minQ = Number(it.minQty ?? it.min_stock ?? it.reorderLevel ?? 0);
            const cost = Number(it.cost ?? it.costPrice ?? 0);
            const lastBuy = Number(it.lastPurchasePrice ?? it.last_buy_price ?? 0);
            const price = Number(it.price ?? it.sellPrice ?? 0);

            if (maxQ > 0 && qty > maxQ) results.r_inv_max_over.push({ name: nm, detail: `الرصيد (${qty}) تجاوز الحد الأعلى (${maxQ})` });
            if (minQ > 0 && qty <= minQ) results.r_inv_wh_min.push({ name: nm, detail: `الرصيد (${qty}) أقل/يساوي حد الطلب (${minQ})` });
            if (it.lastSaleDate) {
                const idle = Math.floor((Date.now() - new Date(it.lastSaleDate).getTime()) / 86400000);
                if (idle >= deadDays && qty > 0) results.r_inv_dead_days.push({ name: nm, detail: `راكد منذ ${idle} يوم (الكمية: ${qty})` });
            }
            if (cost > 0 && price > 0) {
                const margin = ((price - cost) / cost) * 100;
                if (margin < minMargin) results.r_inv_low_margin.push({ name: nm, detail: `هامش الربح (${margin.toFixed(1)}%) أقل من (${minMargin}%)` });
            }
            if (cost > 0 && lastBuy > cost) {
                const jump = ((lastBuy - cost) / cost) * 100;
                if (jump >= jumpPct) results.r_inv_cost_jump.push({ name: nm, detail: `قفز الشراء (${lastBuy}) فوق الكلفة (${cost}) بنسبة +${jump.toFixed(1)}%` });
            }
            if (it.expiryDate) {
                const expDays = Number(cfg.rules.r_inv_expiry_days?.threshold ?? 15);
                const dLeft = Math.ceil((new Date(it.expiryDate).getTime() - Date.now()) / 86400000);
                if (dLeft <= expDays) results.r_inv_expiry_days.push({ name: nm, detail: dLeft < 0 ? `منتهي الصلاحية منذ ${Math.abs(dLeft)} يوم` : `ينتهي خلال ${dLeft} يوم` });
            }
        });

        // 16. HR Contracts & Residency
        const hrDays = Number(cfg.rules.r_hr_docs_days?.threshold ?? 30);
        employees.forEach(emp => {
            const exp = emp.contractEnd || emp.iqamaExpiry || emp.residency_expiry;
            if (exp) {
                const dLeft = Math.ceil((new Date(exp).getTime() - Date.now()) / 86400000);
                if (dLeft <= hrDays) results.r_hr_docs_days.push({ name: emp.name || emp.fullName || 'موظف', detail: `تنتهي الوثيقة/العقد خلال ${dLeft} يوم` });
            }
        });

        window._resortEvaluatedResults = results;
        return results;
    }

    window.openResortAlertLensModal = function(ruleId) {
        const rule = DEFAULT_RULES.find(r => r.id === ruleId);
        const list = (window._resortEvaluatedResults && window._resortEvaluatedResults[ruleId]) || [];
        let modal = document.getElementById('resort-alert-lens-modal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'resort-alert-lens-modal';
            modal.style.cssText = 'position:fixed;inset:0;z-index:999999;background:rgba(2,6,23,0.86);backdrop-filter:blur(8px);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
            document.body.appendChild(modal);
        }
        modal.style.display = 'flex';
        modal.innerHTML = `<div style="max-width:680px;width:100%;max-height:82vh;overflow-y:auto;background:#0f172a;border:2px solid #38bdf8;border-radius:18px;padding:20px;color:#fff;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;border-bottom:1px solid rgba(255,255,255,0.12);padding-bottom:10px;">
                <h3 style="margin:0;font-size:1.08rem;color:#38bdf8;font-weight:900;">🔍 عدسة الاستعراض الفوري: ${rule ? rule.title : ''} (${list.length})</h3>
                <button type="button" onclick="document.getElementById('resort-alert-lens-modal').style.display='none'" style="background:#e11d48;color:#fff;border:none;padding:5px 12px;border-radius:8px;font-weight:900;cursor:pointer;">إغلاق ✖</button>
            </div>
            ${list.length === 0
                ? '<div style="text-align:center;padding:24px;color:#34d399;font-weight:800;">✅ لا توجد أي حالات مخالفة مسجلة لهذا البند حالياً.</div>'
                : list.map(item => `<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:10px 12px;border-radius:10px;background:rgba(255,255,255,0.05);margin-bottom:6px;">
                    <div><strong>${item.name}</strong><div style="font-size:0.82rem;color:#fbbf24;">${item.detail}</div></div>
                    <div style="display:flex;gap:6px;">
                        ${item.phone ? `<a href="https://wa.me/${String(item.phone).replace(/[^\d]/g,'')}?text=${encodeURIComponent('تذكير ودي من الإدارة المالية: ' + item.detail)}" target="_blank" style="background:#059669;color:#fff;padding:5px 10px;border-radius:8px;text-decoration:none;font-size:0.78rem;font-weight:800;">📲 واتساب</a>` : ''}
                        ${rule && rule.screen ? `<a href="${rule.screen}" style="background:#0284c7;color:#fff;padding:5px 10px;border-radius:8px;text-decoration:none;font-size:0.78rem;font-weight:800;">فتح الشاشة ↗</a>` : ''}
                    </div>
                </div>`).join('')}
        </div>`;
    };

    window.renderResortDynamicAlertsStudio = function() {
        const host = document.getElementById('live-violations-grid');
        if (!host) return;
        let studio = document.getElementById('resort-dynamic-alerts-studio');
        if (!studio) {
            studio = document.createElement('div');
            studio.id = 'resort-dynamic-alerts-studio';
            studio.style.cssText = 'margin-bottom:18px;padding:18px;border-radius:18px;border:2px solid rgba(56,189,248,0.4);background:linear-gradient(135deg,rgba(15,23,42,0.95),rgba(30,41,59,0.88));color:#f8fafc;direction:rtl;';
            host.parentElement.insertBefore(studio, host);
        }

        const cfg = getAlertsCfg();
        const res = evaluateAll16DynamicRules();
        const canEditThresh = canAlertPerm('alert_thresholds');
        const warehouses = readList(['erp_warehouses', 'warehouses']);
        const whOpts = `<option value="all">كل المستودعات</option>` + warehouses.map(w => `<option value="${w.id || w.name}" ${cfg.warehouseFilter == (w.id || w.name) ? 'selected' : ''}>${w.name || w.id}</option>`).join('');

        const cats = [
            { id: 'all', lbl: 'الكل (16)' },
            { id: 'accounting', lbl: '⚖️ المحاسبة والسندات' },
            { id: 'inventory', lbl: '📦 المواد والمستودعات' },
            { id: 'customers', lbl: '👥 العملاء والأقساط' },
            { id: 'hr', lbl: '🪪 الموظفون والوثائق' }
        ];

        const filteredRules = DEFAULT_RULES.filter(r => canAlertPerm(r.perm) && (cfg.categoryFilter === 'all' || r.cat === cfg.categoryFilter));

        studio.innerHTML = `
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;padding-bottom:10px;border-bottom:1px solid rgba(255,255,255,0.1);">
                <div>
                    <h3 style="margin:0;font-size:1.12rem;font-weight:900;color:#38bdf8;">🎛️ مصفوفة التنبيهات الاستباقية بالعتبات الرقمية وعدسة الاستعراض الفوري (2027)</h3>
                    <div style="font-size:0.8rem;color:#94a3b8;margin-top:2px;">مربوطة بـ 18 صلاحية دقيقة للمدراء والموظفين مع حفر فوري 🔍 وتنبيه دخول تلقائي</div>
                </div>
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <select onchange="window.updateResortAlertsFilter('warehouseFilter',this.value)" style="padding:6px 10px;border-radius:8px;background:#0b1120;color:#fff;border:1px solid #38bdf8;font-weight:800;font-size:0.82rem;">${whOpts}</select>
                    <label style="display:flex;align-items:center;gap:6px;font-size:0.82rem;font-weight:800;cursor:pointer;background:rgba(16,185,129,0.14);padding:6px 10px;border-radius:8px;border:1px solid #10b981;">
                        <input type="checkbox" ${cfg.autoShowOnLogin ? 'checked' : ''} onchange="window.updateResortAlertsFilter('autoShowOnLogin',this.checked)">
                        <span>🌅 إظهار تلقائياً فور تسجيل الدخول</span>
                    </label>
                </div>
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px;">
                ${cats.map(c => `<button type="button" onclick="window.updateResortAlertsFilter('categoryFilter','${c.id}')" style="padding:5px 12px;border-radius:8px;border:1px solid ${cfg.categoryFilter === c.id ? '#fbbf24' : 'rgba(255,255,255,0.15)'};background:${cfg.categoryFilter === c.id ? 'rgba(251,191,36,0.2)' : 'rgba(0,0,0,0.3)'};color:#fff;font-weight:800;font-size:0.8rem;cursor:pointer;">${c.lbl}</button>`).join('')}
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:8px;">
                ${filteredRules.map(r => {
                    const rc = cfg.rules[r.id] || { enabled: true, threshold: r.defVal };
                    const cnt = (res[r.id] || []).length;
                    return `<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:9px 12px;border-radius:10px;background:rgba(11,17,32,0.8);border:1px solid ${cnt > 0 && rc.enabled ? '#f43f5e' : 'rgba(148,163,184,0.2)'};">
                        <label style="display:flex;align-items:center;gap:8px;font-size:0.83rem;font-weight:800;flex:1;cursor:pointer;">
                            <input type="checkbox" ${rc.enabled ? 'checked' : ''} ${canEditThresh ? '' : 'disabled'} onchange="window.updateResortRuleThreshold('${r.id}','enabled',this.checked)" style="accent-color:#10b981;">
                            <span>${r.title}</span>
                        </label>
                        <div style="display:flex;align-items:center;gap:5px;">
                            ${r.unit ? `<input type="number" value="${rc.threshold}" ${canEditThresh ? '' : 'disabled'} onchange="window.updateResortRuleThreshold('${r.id}','threshold',this.value)" style="width:52px;padding:3px 5px;border-radius:6px;background:#020617;color:#fbbf24;border:1px solid #fbbf24;text-align:center;font-weight:900;font-size:0.82rem;"><span style="font-size:0.75rem;color:#94a3b8;">${r.unit}</span>` : ''}
                            <span style="min-width:26px;text-align:center;padding:2px 7px;border-radius:8px;background:${cnt > 0 ? '#e11d48' : 'rgba(255,255,255,0.08)'};color:#fff;font-weight:900;font-size:0.8rem;">${cnt}</span>
                            <button type="button" onclick="window.openResortAlertLensModal('${r.id}')" title="استعراض التفاصيل فوراً" style="background:#0284c7;color:#fff;border:none;padding:4px 8px;border-radius:7px;cursor:pointer;font-size:0.8rem;">🔍</button>
                        </div>
                    </div>`;
                }).join('')}
            </div>
        `;
    };

    window.updateResortAlertsFilter = function(key, val) {
        const cfg = getAlertsCfg(); cfg[key] = val; saveAlertsCfg(cfg); window.renderResortDynamicAlertsStudio();
    };
    window.updateResortRuleThreshold = function(ruleId, field, val) {
        const cfg = getAlertsCfg();
        if (!cfg.rules[ruleId]) cfg.rules[ruleId] = { enabled: true, threshold: 0 };
        cfg.rules[ruleId][field] = field === 'threshold' ? Number(val) : !!val;
        saveAlertsCfg(cfg);
        window.renderResortDynamicAlertsStudio();
    };

    function maybeShowLoginMorningBriefing() {
        const page = (window.location.pathname.split('/').pop() || '').toLowerCase();
        if (!page || page === 'login.php' || page === 'index.php' || page === 'alarm.php' || page === 'saas-admin.php') return;
        const flagKey = tKey('erp_morning_brief_shown_sess');
        if (sessionStorage.getItem(flagKey)) return;
        const cfg = getAlertsCfg();
        if (!cfg.autoShowOnLogin || !canAlertPerm('alert_login_brief')) return;
        sessionStorage.setItem(flagKey, '1');
        const res = evaluateAll16DynamicRules();
        const activeHits = DEFAULT_RULES.filter(r => cfg.rules[r.id]?.enabled !== false && (res[r.id] || []).length > 0);
        if (activeHits.length === 0) return;

        const bar = document.createElement('div');
        bar.id = 'resort-morning-brief-toast';
        bar.style.cssText = 'position:fixed;bottom:18px;left:18px;z-index:99998;max-width:420px;background:linear-gradient(135deg,#0f172a,#1e293b);border:2px solid #fbbf24;border-radius:16px;padding:14px 16px;color:#fff;box-shadow:0 16px 40px rgba(0,0,0,0.6);direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
        bar.innerHTML = `<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
            <strong style="color:#fbbf24;font-size:0.95rem;">🌅 موجز الحارس الأمين التلقائي (${activeHits.length} تنبيه نشط)</strong>
            <button type="button" onclick="this.closest('#resort-morning-brief-toast').remove()" style="background:none;border:none;color:#94a3b8;cursor:pointer;font-weight:900;">✖</button>
        </div>
        <div style="font-size:0.82rem;line-height:1.6;margin-bottom:8px;">` +
            activeHits.slice(0, 3).map(r => `• ${r.title}: <strong style="color:#fda4af;">(${res[r.id].length})</strong>`).join('<br>') +
        `</div><a href="alarm.php" style="display:inline-block;background:#0284c7;color:#fff;padding:5px 12px;border-radius:8px;text-decoration:none;font-size:0.8rem;font-weight:900;">🔍 فتح غرفة التنبيهات</a>`;
        document.body.appendChild(bar);
    }

    // =========================================================================
    // BUNDLE 2: NON-INVASIVE INVOICE BARRIERS, ROW COLORING, REVERSE CALC & MULTI-REF
    // =========================================================================
    function getInvPolicy() {
        try { const r = localStorage.getItem(tKey('erp_invoice_barriers_2027')); if (r) return JSON.parse(r); } catch (e) {}
        return { preventPrintBeforeSave: true, preventFutureDate: true, colorBelowCost: true, autoNewAfterSave: false, decimals: 2 };
    }
    function saveInvPolicy(p) { localStorage.setItem(tKey('erp_invoice_barriers_2027'), JSON.stringify(p)); }

    function initBundle2InvoiceGuards() {
        const page = (window.location.pathname.split('/').pop() || '').toLowerCase();
        const isInvScreen = /^(sales\.php|direct-sales\.php|sales-invoice\.php|purchase\.php|purchase-return\.php|sales-return\.php)$/.test(page);
        const isVoucherScreen = /^(cash-receipt\.php|cash-payment\.php|single-cash-receipt\.php|single-cash-payment\.php|journal-voucher\.php)$/.test(page);
        if (!isInvScreen && !isVoucherScreen) return;

        let isDirtyUnsaved = false;
        document.addEventListener('input', function(ev) {
            const t = ev.target;
            if (!t || t.closest('#inv-smart-barriers-modal')) return;
            isDirtyUnsaved = true;

            // 1. Future Date Barrier (> Today)
            if (t.type === 'date' || /date/i.test(t.id || t.name || '')) {
                const pol = getInvPolicy();
                if (pol.preventFutureDate && !canAlertPerm('inv_override_barriers') && /^\d{4}-\d{2}-\d{2}$/.test(t.value)) {
                    const today = new Date().toISOString().slice(0, 10);
                    if (t.value > today) {
                        t.value = today;
                        if (typeof window.showToast === 'function') window.showToast('🛡️ حاجز الحوكمة: يُمنع إدخال تاريخ مستقبلي أكبر من تاريخ اليوم!', 'warning');
                        else alert('🛡️ حاجز الحوكمة: يُمنع إدخال تاريخ مستقبلي أكبر من تاريخ اليوم!');
                    }
                }
            }

            // 2. Live Row Risk Coloring (Below Cost / Zero Price)
            if (isInvScreen && getInvPolicy().colorBelowCost) {
                const tr = t.closest('tr');
                if (tr) evaluateInvoiceRowRiskColor(tr);
            }
        }, true);

        // Reset dirty flag whenever Save button is clicked
        document.addEventListener('click', function(ev) {
            const btn = ev.target && ev.target.closest('button, a');
            if (!btn) return;
            const txt = String(btn.textContent || btn.id || btn.getAttribute('onclick') || '');
            if (/save|حفظ|ترحيل|اعتماد/i.test(txt)) {
                isDirtyUnsaved = false;
            } else if (/print|طباع/i.test(txt)) {
                const pol = getInvPolicy();
                if (pol.preventPrintBeforeSave && isDirtyUnsaved && !canAlertPerm('inv_override_barriers')) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    alert('🛡️ حاجز الحوكمة الوقائي: يجب حفظ الفاتورة/السند أولاً قبل الطباعة لمنع طباعة مستندات غير مرحلة!');
                    return false;
                }
            }
        }, true);

        if (isInvScreen) injectInvoiceSmartToolsPill();
    }

    function evaluateInvoiceRowRiskColor(tr) {
        const priceIn = tr.querySelector('input[id*="price"], input[name*="price"], input[data-col*="price"], .price-input');
        if (!priceIn) return;
        const price = parseFloat(priceIn.value || '0');
        const costAttr = parseFloat(tr.getAttribute('data-cost') || priceIn.getAttribute('data-cost') || '0');
        tr.style.transition = 'background-color 0.2s';
        if (price <= 0 && priceIn.value !== '') {
            tr.style.boxShadow = 'inset 4px 0 0 #f59e0b';
            priceIn.title = '⚠️ تنبيه: السعر صفر!';
        } else if (costAttr > 0 && price < costAttr) {
            tr.style.boxShadow = 'inset 4px 0 0 #e11d48';
            tr.style.backgroundColor = 'rgba(225,29,72,0.12)';
            priceIn.title = `🚨 تحذير: السعر (${price}) أقل من الكلفة (${costAttr})!`;
        } else {
            tr.style.boxShadow = '';
            tr.style.backgroundColor = '';
        }
    }

    function injectInvoiceSmartToolsPill() {
        if (document.getElementById('inv-smart-barriers-pill')) return;
        const pill = document.createElement('button');
        pill.type = 'button';
        pill.id = 'inv-smart-barriers-pill';
        pill.innerHTML = '🛡️ حواجز ومراجع الفاتورة';
        pill.style.cssText = 'position:fixed;bottom:14px;left:14px;z-index:9990;background:linear-gradient(135deg,#0284c7,#1d4ed8);color:#fff;border:1.5px solid #fbbf24;padding:7px 14px;border-radius:20px;font-family:Cairo,Tajawal,sans-serif;font-weight:900;font-size:0.82rem;cursor:pointer;box-shadow:0 6px 20px rgba(0,0,0,0.45);';
        pill.onclick = window.openInvoiceSmartBarriersModal;
        document.body.appendChild(pill);
    }

    window.openInvoiceSmartBarriersModal = function() {
        const pol = getInvPolicy();
        const refs = readList(['erp_reserved_sales', 'reserved_sales', 'erp_quotations', 'delivery_notes']);
        let m = document.getElementById('inv-smart-barriers-modal');
        if (!m) {
            m = document.createElement('div');
            m.id = 'inv-smart-barriers-modal';
            m.style.cssText = 'position:fixed;inset:0;z-index:999999;background:rgba(2,6,23,0.85);backdrop-filter:blur(8px);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
            document.body.appendChild(m);
        }
        m.style.display = 'flex';
        m.innerHTML = `<div style="max-width:640px;width:100%;max-height:85vh;overflow-y:auto;background:#0f172a;border:2px solid #fbbf24;border-radius:18px;padding:20px;color:#fff;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;border-bottom:1px solid rgba(255,255,255,0.12);padding-bottom:10px;">
                <h3 style="margin:0;color:#fbbf24;font-size:1.1rem;font-weight:900;">🛡️ خصائص وحواجز الفاتورة الذكية والمراجع المتعددة (2027)</h3>
                <button type="button" onclick="document.getElementById('inv-smart-barriers-modal').style.display='none'" style="background:#e11d48;color:#fff;border:none;padding:5px 12px;border-radius:8px;font-weight:900;cursor:pointer;">إغلاق ✖</button>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:8px;margin-bottom:16px;">
                <label style="display:flex;align-items:center;gap:8px;padding:9px;border-radius:10px;background:rgba(255,255,255,0.05);font-weight:800;font-size:0.85rem;cursor:pointer;">
                    <input type="checkbox" ${pol.preventPrintBeforeSave ? 'checked' : ''} onchange="window.toggleInvBarrierOpt('preventPrintBeforeSave',this.checked)"> 🛡️ منع الطباعة قبل حفظ الفاتورة
                </label>
                <label style="display:flex;align-items:center;gap:8px;padding:9px;border-radius:10px;background:rgba(255,255,255,0.05);font-weight:800;font-size:0.85rem;cursor:pointer;">
                    <input type="checkbox" ${pol.preventFutureDate ? 'checked' : ''} onchange="window.toggleInvBarrierOpt('preventFutureDate',this.checked)"> 📅 منع إدخال تاريخ أكبر من اليوم
                </label>
                <label style="display:flex;align-items:center;gap:8px;padding:9px;border-radius:10px;background:rgba(255,255,255,0.05);font-weight:800;font-size:0.85rem;cursor:pointer;">
                    <input type="checkbox" ${pol.colorBelowCost ? 'checked' : ''} onchange="window.toggleInvBarrierOpt('colorBelowCost',this.checked)"> 🎨 تلوين السطر تحت الكلفة أو صفر
                </label>
                <label style="display:flex;align-items:center;gap:8px;padding:9px;border-radius:10px;background:rgba(255,255,255,0.05);font-weight:800;font-size:0.85rem;cursor:pointer;">
                    <input type="checkbox" ${pol.autoNewAfterSave ? 'checked' : ''} onchange="window.toggleInvBarrierOpt('autoNewAfterSave',this.checked)"> ⚡ فتح فاتورة جديدة تلقائياً بعد الحفظ
                </label>
            </div>

            <div style="padding:12px;border-radius:12px;background:rgba(2,132,199,0.14);border:1px solid #0284c7;margin-bottom:14px;">
                <div style="font-weight:900;margin-bottom:8px;color:#38bdf8;">🧮 الحاسبة العكسية الذكية (استخراج سعر الوحدة من الإجمالي المستهدف):</div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                    <input type="number" id="rev-target-total" placeholder="الإجمالي المستهدف" style="flex:1;padding:8px;border-radius:8px;background:#020617;color:#fff;border:1px solid #38bdf8;font-weight:800;">
                    <input type="number" id="rev-target-qty" placeholder="الكمية" value="1" style="width:90px;padding:8px;border-radius:8px;background:#020617;color:#fff;border:1px solid #38bdf8;font-weight:800;">
                    <input type="number" id="rev-target-tax" placeholder="ضريبة %" value="0" style="width:90px;padding:8px;border-radius:8px;background:#020617;color:#fff;border:1px solid #38bdf8;font-weight:800;">
                    <button type="button" onclick="window.calcReverseUnitPrice()" style="background:#059669;color:#fff;border:none;padding:8px 14px;border-radius:8px;font-weight:900;cursor:pointer;">احسب وانسخ السعر</button>
                </div>
                <div id="rev-calc-out" style="margin-top:6px;font-size:0.85rem;color:#34d399;font-weight:900;"></div>
            </div>

            <div style="padding:12px;border-radius:12px;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.12);">
                <div style="font-weight:900;margin-bottom:6px;color:#fde68a;">🔗 جلب ودمج عدة مراجع (عروض أسعار / حجوزات / أذونات تسليم) في الفاتورة:</div>
                ${refs.length === 0
                    ? '<div style="font-size:0.82rem;opacity:0.75;">لا توجد عروض أسعار أو حجوزات مفتوحة غير منتهية حالياً في هذه المنشأة.</div>'
                    : refs.slice(0, 8).map((rf, i) => `<label style="display:flex;justify-content:space-between;padding:6px 8px;border-bottom:1px solid rgba(255,255,255,0.06);font-size:0.83rem;">
                        <span><input type="checkbox" class="multi-ref-cb" value="${i}"> مرجع #${rf.number || rf.id || (i+1)} — ${rf.customerName || rf.party || ''}</span>
                        <strong style="color:#38bdf8;">${Number(rf.total || 0).toLocaleString()}</strong>
                    </label>`).join('')}
            </div>
        </div>`;
    };

    window.toggleInvBarrierOpt = function(k, v) { const p = getInvPolicy(); p[k] = !!v; saveInvPolicy(p); };
    window.calcReverseUnitPrice = function() {
        const tot = parseFloat(document.getElementById('rev-target-total')?.value || '0');
        const qty = Math.max(0.0001, parseFloat(document.getElementById('rev-target-qty')?.value || '1'));
        const tax = Math.max(0, parseFloat(document.getElementById('rev-target-tax')?.value || '0'));
        const netTotal = tot / (1 + (tax / 100));
        const unit = (netTotal / qty).toFixed(2);
        const out = document.getElementById('rev-calc-out');
        if (out) out.textContent = `✅ سعر الوحدة الصافي الدقيق = ${unit} (تم نسخه للحافظة لإدراجه في السطر)`;
        try { navigator.clipboard.writeText(String(unit)); } catch (e) {}
    };

    async function checkUnacknowledgedCircularsOnLogin() {
        const page = (window.location.pathname.split('/').pop() || '').toLowerCase();
        if (!page || page === 'login.php' || page === 'index.php' || page === 'saas-admin.php') return;
        const sk = tKey('erp_circular_checked_sess');
        if (sessionStorage.getItem(sk)) return;
        sessionStorage.setItem(sk, '1');
        let uName = ''; try { uName = JSON.parse(localStorage.getItem('user') || '{}').username || ''; } catch (e) {}
        if (!uName) return;
        try {
            const r = await fetch(`api/enterprise-modules-2027.php?action=list&module=circulars&tenant_id=${encodeURIComponent(getTid())}`).then(x => x.json());
            const pending = (r.data || []).filter(c => !(c.payload && c.payload.acks && c.payload.acks[uName]));
            if (!pending.length) return;
            const c0 = pending[0];
            const box = document.createElement('div');
            box.id = 'gov-circular-login-popup';
            box.style.cssText = 'position:fixed;top:22px;left:50%;transform:translateX(-50%);z-index:99999;max-width:480px;width:92%;background:#0f172a;border:2px solid #10b981;border-radius:16px;padding:16px;color:#fff;box-shadow:0 20px 50px rgba(0,0,0,0.7);direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
            box.innerHTML = `<div style="font-weight:900;color:#34d399;margin-bottom:6px;">📢 تعميم إداري جديد يتطلب تأكيد اطلاعك:</div>
                <div style="font-size:0.92rem;font-weight:800;margin-bottom:10px;">${c0.title} <span style="font-size:0.78rem;color:#fbbf24;">(${(c0.payload && c0.payload.f1) || 'الكل'})</span></div>
                <button type="button" onclick="fetch('api/enterprise-modules-2027.php?action=ack_circular',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({tenant_id:'${getTid()}',id:${c0.id},username:'${uName}'})});this.closest('#gov-circular-login-popup').remove();" style="background:#059669;color:#fff;border:none;padding:7px 16px;border-radius:8px;font-weight:900;cursor:pointer;">✅ أقرّ بالعلم والاطلاع</button>`;
            document.body.appendChild(box);
        } catch (e) {}
    }

    function bootAll() {
        if (document.getElementById('live-violations-grid')) {
            window.renderResortDynamicAlertsStudio();
        }
        maybeShowLoginMorningBriefing();
        checkUnacknowledgedCircularsOnLogin();
        initBundle2InvoiceGuards();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bootAll);
    else bootAll();
})(window);
