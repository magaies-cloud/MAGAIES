/**
 * MAGAIES SaaS Super-Admin Governance & Granular Screen Matrix (2027)
 * 3-Tier Scope: Global (All) | New Tenants Template | Per-Tenant Override + Role Scope + AI Presets
 */
(function () {
    'use strict';
    if (window.__SaasGovMatrixLoaded) return;
    window.__SaasGovMatrixLoaded = true;

    const MENU_TREE = [
        {
            href: 'magaiees_unified_dashboard.php', title: 'لوحة التحكم', icon: '🎛️', color: '#22d3ee',
            items: [
                { href: 'magaiees_unified_dashboard.php', title: 'لوحة التحكم التنفيذية الشاملة', icon: '🎛️' },
                { href: 'ai_advisor.php', title: 'الحارس والمستشار الذكي الشامل 360°', icon: '🛡️' },
                { href: 'sales_forecasting.php', title: 'التنبؤ المالي الذكي (AI)', icon: '🔮' },
                { href: 'jobs.php', title: 'إدارة المهام والأعمال التنفيذية 360°', icon: '💼' },
                { href: 'audit-log.php', title: 'سجل الرقابة والتدقيق الجنائي 360°', icon: '🕵️‍♂️' },
                { href: 'magaiees_unified_dashboard.php?modal=fx', title: 'بورصة ومحول سعر الصرف والعملات', icon: '💱' }
            ]
        },
        {
            href: 'purchase.php', title: 'المشتريات', icon: '🛍️', color: '#fb923c',
            items: [
                { href: 'purchase.php?action=direct', title: 'فاتورة مشتريات', icon: '💵' },
                { href: 'smart-logistics.php?mode=purchases', title: 'استلام المشتريات', icon: '📥' },
                { href: 'purchase-return.php', title: 'مرتجع المشتريات واسترداد البضائع', icon: '↩️' },
                { href: 'supplier_reliability.php', title: 'اعتمادية وموثوقية الموردين 360°', icon: '🤝' },
                { href: 'purchase.php?action=proforma', title: 'فاتورة مبدئية (مشتريات)', icon: '📋' },
                { href: 'purchase.php?action=ocr', title: 'مسح فاتورة مشتريات (OCR)', icon: '📷' }
            ]
        },
        {
            href: 'direct-sales.php', title: 'المبيعات', icon: '🛒', color: '#34d399',
            items: [
                { href: 'direct-sales.php?action=new', title: 'فاتورة مبيعات', icon: '➕' },
                { href: 'smart-logistics.php?mode=sales', title: 'تسليم وتقسيم مبيعات', icon: '📤' },
                { href: 'direct-sales.php?action=preliminary', title: 'فاتورة مبدئية (مبيعات)', icon: '📋' },
                { href: 'sales-invoice.php', title: 'مرتجع المبيعات واسترداد البضائع', icon: '↩️' },
                { href: 'reserved-sales.php', title: 'حجوزات المبيعات', icon: '🔖' }
            ]
        },
        {
            href: 'vouchers-hub.php', title: 'المعاملات المالية', icon: '💰', color: '#fbbf24',
            items: [
                { href: 'single-cash-payment.php', title: 'حركة مالية (سند قبض/صرف مفرد)', icon: '💸' },
                { href: 'multi-cash-payment.php', title: 'حركة مالية مجمعة', icon: '🧾' },
                { href: 'journal-voucher.php', title: 'قيد يومية', icon: '📝' },
                { href: 'posting-accounts.php', title: 'ترحيل الحسابات', icon: '🔄' },
                { href: 'posting-accounts.php?open_platform=1', title: 'ترحيل الإشعارات (واتساب/بنكك)', icon: '📥' },
                { href: 'checks-cycle.php', title: 'دورة الشيكات', icon: '💳' },
                { href: 'ai_money_advisor.php', title: 'مستشار AI للأموال والسيولة', icon: '💰' }
            ]
        },
        {
            href: 'inventory-report.php', title: 'تقارير المخازن', icon: '📦', color: '#a78bfa',
            items: [
                { href: 'item-register-report.php', title: 'سجل الأصناف', icon: '📑' },
                { href: 'item-balances-report.php', title: 'أرصدة الأصناف والمخازن', icon: '📦' },
                { href: 'stock-ledger.php', title: 'سجل الحركة الموحد', icon: '📒' },
                { href: 'inventory-movement.php', title: 'حركات البضائع', icon: '📦' },
                { href: 'item-ledger.php', title: 'حركة الأصناف', icon: '🏷️' },
                { href: 'warehouse-ledger.php', title: 'حركة المخازن', icon: '🏢' },
                { href: 'inventory-summary.php', title: 'ملخص الحركات', icon: '📊' },
                { href: 'inventory-analytics.php', title: 'التحليلات المرئية', icon: '📈' },
                { href: 'inventory-stocktake.php', title: 'الجرد الشامل', icon: '🔍' },
                { href: 'inventory-adjustment.php', title: 'تسوية جردية', icon: '⚖️' },
                { href: 'commercial-reports-suite.php?rep=items_catalog', title: 'قائمة الأصناف الشاملة', icon: '📋' },
                { href: 'commercial-reports-suite.php?rep=items_profitability', title: 'أرباح الأصناف وهوامشها', icon: '💰' },
                { href: 'commercial-reports-suite.php?rep=items_detailed_movement', title: 'الحركة التفصيلية للصنف', icon: '🔍' },
                { href: 'commercial-reports-suite.php?rep=items_commercial_movement', title: 'الحركة التجارية للصنف', icon: '📊' },
                { href: 'commercial-reports-suite.php?rep=items_summary_movement', title: 'حركة الأصناف (تجميعي)', icon: '📦' },
                { href: 'inv_rep15_valuation.php', title: 'جرد وتقييم المخزون الفعلي', icon: '⚖️' },
                { href: 'inv_rep17_shrinkage.php', title: 'فروقات وعجز الجرد', icon: '📉' },
                { href: 'commercial-reports-suite.php?rep=historical_expiry_inventory', title: 'جرد تاريخي للصلاحية', icon: '⏳' },
                { href: 'commercial-reports-suite.php?rep=linked_references_audit', title: 'حركة المراجع المرتبطة', icon: '🔗' },
                { href: 'smart_inventory_report.php', title: 'تقارير المخزن الذكية', icon: '🤖' },
                { href: 'supply-chain-pro.php', title: 'سلسلة الإمداد العالمية (FEFO/FIFO)', icon: '🌐' },
                { href: 'ai_goods_advisor.php', title: 'مستشار AI للبضائع والمخازن', icon: '📦' }
            ]
        },
        {
            href: 'analytics.php', title: 'تقارير مالية ومحاسبية', icon: '📊', color: '#38bdf8',
            items: [
                { href: 'general-ledger.php', title: 'دفتر الأستاذ العام', icon: '📓' },
                { href: 'mainbalances-report.php', title: 'أرصدة الحسابات', icon: '🏦' },
                { href: 'journal.php', title: 'دفتر اليومية العامة', icon: '📒' },
                { href: 'ar-ap-ledger.php', title: 'سجل الذمم الموحد (عملاء/موردين)', icon: '👥' },
                { href: 'treasury-ledger.php', title: 'سجل النقدية والبنوك والشيكات', icon: '🏦' },
                { href: 'trial-balance.php', title: 'ميزان المراجعة العام', icon: '⚖️' },
                { href: 'balance-sheet.php', title: 'الميزانية العمومية', icon: '🏛️' },
                { href: 'pl-statement.php', title: 'قائمة الدخل والأرباح', icon: '📈' },
                { href: 'balance-sheet.php?tab=operating_stats', title: 'قائمة الدخل التشغيلي', icon: '⚡' },
                { href: 'cashflow_modern.php', title: 'التدفقات النقدية والتنبؤ', icon: '💸' },
                { href: 'balance-sheet.php?tab=cost_centers', title: 'تقرير مركز الكلفة', icon: '🎯' },
                { href: 'aging-report.php', title: 'أعمار الديون وسقوف الائتمان', icon: '⏳' },
                { href: 'commercial-reports-suite.php?rep=customers_balances', title: 'أرصدة العملاء', icon: '💳' },
                { href: 'commercial-reports-suite.php?rep=suppliers_balances', title: 'أرصدة الموردين', icon: '🏦' },
                { href: 'commercial-reports-suite.php?rep=customers_payments', title: 'تسديدات وأقساط العملاء', icon: '💵' },
                { href: 'commercial-reports-suite.php?rep=suppliers_payments', title: 'تسديدات وأقساط الموردين', icon: '💸' },
                { href: 'commercial-reports-suite.php?rep=sales_commercial_movement', title: 'الحركة التجارية للمبيعات', icon: '🛒' },
                { href: 'commercial-reports-suite.php?rep=purchases_commercial_movement', title: 'الحركة التجارية للمشتريات', icon: '🚚' },
                { href: 'distributive-reports.php?type=income', title: 'التقارير التوزيعية والربحية', icon: '📊' },
                { href: 'distributive-reports.php?type=generator', title: 'مولد التقارير الحر', icon: '🛠️' },
                { href: 'visual-analytics.php', title: 'التحليل البصري الشامل', icon: '📊' },
                { href: 'credit_concentration.php', title: 'رادار المخاطر وتمركز الائتمان', icon: '🛡️' },
                { href: 'financial-reports.php', title: 'بوابة القوائم الختامية والزكاة', icon: '🚀' },
                { href: 'governance-center.php', title: 'مركز الحوكمة والإقفال والمطابقة البنكية', icon: '🔒' }
            ]
        },
        {
            href: 'master-data.php', title: 'البيانات الأساسية', icon: '🏛️', color: '#f472b6',
            items: [
                { href: 'master-data.php?tab=safes', title: 'الخزن والنقدية', icon: '🏦' },
                { href: 'master-data.php?tab=banks', title: 'البنوك والمحافظ', icon: '🏛️' },
                { href: 'master-data.php?tab=customers', title: 'العملاء', icon: '👥' },
                { href: 'master-data.php?tab=suppliers', title: 'الموردين', icon: '🤝' },
                { href: 'master-data.php?tab=warehouses', title: 'المخازن والمستودعات', icon: '🏢' },
                { href: 'master-data.php?tab=items', title: 'الأصناف والمنتجات', icon: '📦' },
                { href: 'master-data.php?tab=employees', title: 'الموظفين', icon: '👨‍💼' },
                { href: 'master-data.php?tab=accounts', title: 'شجرة الحسابات', icon: '🌳' },
                { href: 'master-data.php?tab=costcenters', title: 'مركز التكلفة', icon: '🎯' }
            ]
        },
        {
            href: 'alarm.php', title: 'التنبيهات', icon: '🔔', color: '#f87171',
            items: [
                { href: 'alarm.php?pillar=LIVE', title: 'الإنذارات الحية النشطة', icon: '🚨' },
                { href: 'alarm.php?pillar=ALL', title: 'مصفوفة التنبيهات (88 قاعدة)', icon: '🔔' },
                { href: 'alarm.php?pillar=SALES', title: 'تنبيهات المبيعات والأسعار', icon: '🛒' },
                { href: 'alarm.php?pillar=INVENTORY', title: 'تنبيهات المخازن والرواكد', icon: '📦' },
                { href: 'alarm.php?pillar=FINANCE', title: 'تنبيهات الخزينة والسيولة', icon: '💰' },
                { href: 'alarm.php?pillar=PURCHASE', title: 'تنبيهات المشتريات والمطابقة', icon: '🚛' },
                { href: 'alarm.php?pillar=CREDIT', title: 'تنبيهات ائتمان العملاء', icon: '👥' },
                { href: 'alarm.php?pillar=SECURITY', title: 'تنبيهات الأمان والرقابة', icon: '🛡️' },
                { href: 'alarm.php?pillar=AI', title: 'التنبؤ بالمخاطر والذكاء الاصطناعي', icon: '🤖' }
            ]
        },
        {
            href: 'engineering_tools.php', title: 'أدوات مساعدة', icon: '🧰', color: '#ec4899',
            items: [
                { href: 'bourse-control.php', title: 'بورصة السيطرة (العامة والداخلية)', icon: '🏛️' },
                { href: 'engineering_tools.php?action=chatbot', title: 'المساعد الذكي التفاعلي', icon: '🤖' },
                { href: 'engineering_tools.php?tab=quran_mp3', title: 'استوديو القرآن الكريم MP3', icon: '🎧' },
                { href: 'engineering_tools.php?tab=tv_makkah', title: 'البث الحي للقنوات والإذاعات', icon: '📺' },
                { href: 'engineering_tools.php?tab=wellness', title: 'الدعم النفسي والذهني والترفيهي', icon: '🧠' },
                { href: 'engineering_tools.php?tab=inheritance', title: 'حاسبة الميراث والزكاة', icon: '⚖️' },
                { href: 'engineering_tools.php?tab=fiqh', title: 'الموسوعة الفقهية والفتاوى', icon: '📜' },
                { href: 'engineering_tools.php', title: 'الأدوات الهندسية والحاسبات', icon: '🧰' }
            ]
        },
        {
            href: 'settings.php', title: 'الإعدادات', icon: '⚙️', color: '#a3e635',
            items: [
                { href: 'settings.php', title: 'إعدادات النظام العامة', icon: '⚙️' },
                { href: 'settings.php?tab=fonts', title: 'الخطوط وحجم العرض', icon: '🔤' },
                { href: 'users-roles.php', title: 'المستخدمون والصلاحيات', icon: '🔐' },
                { href: 'settings.php?action=themes', title: 'السمات المعتمدة', icon: '🎨' },
                { href: 'backup.php', title: 'النسخ الاحتياطي والاستعادة', icon: '💾' },
                { href: 'audit-log.php', title: 'سجل الرقابة والتدقيق', icon: '🛡️' },
                { href: 'barcode-printer.php', title: 'تصميم وطباعة الباركود', icon: '🖨️' }
            ]
        },
        {
            href: 'mobile-dashboard.php', title: 'حوكمة وصلاحيات نسخة الجوال 📱', icon: '📱', color: '#38bdf8',
            items: [
                { href: 'mobile:bourse_ticker', title: '🏛️ شريط بورصة السيطرة التجارية (للجوال)', icon: '🏛️' },
                { href: 'mobile:visual_reports', title: '📊 التقارير البصرية للموبايل (كعكات/قرطاس/مكعبات)', icon: '📊' },
                { href: 'mobile:risk_forecast', title: '🛡️ قاعدة التنبؤ بالمخاطر والتنبيهات الذكية (AI)', icon: '🛡️' },
                { href: 'mobile:sales', title: '🛒 المبيعات (فاتورة مبيعات)', icon: '🛒' },
                { href: 'mobile:purchases', title: '🛍️ المشتريات (فاتورة مشتريات)', icon: '🛍️' },
                { href: 'mobile:vouchers', title: '💰 المعاملات المالية (سند قبض/صرف)', icon: '💰' },
                { href: 'mobile:general_ledger', title: '📓 دفتر الأستاذ العام (كشف الحساب)', icon: '📓' },
                { href: 'mobile:aging_debts', title: '⏳ أعمار الديون وسقوف الائتمان', icon: '⏳' },
                { href: 'mobile:inventory', title: '📦 المخزن والأصناف', icon: '📦' },
                { href: 'mobile:customers_suppliers', title: '👥 العملاء والموردين', icon: '👥' },
                { href: 'mobile:approvals', title: '✅ الاعتمادات وصينية الواتساب', icon: '✅' },
                { href: 'mobile:alerts', title: '🔔 التنبيهات والمخاطر', icon: '🔔' },
                { href: 'mobile:ai_voice_ocr', title: '🎙️ المساعد الصوتي والكاميرا الذكية (OCR)', icon: '🎙️' },
                { href: 'mobile:ui_switcher', title: '⇄ التبديل بين واجهات الجوال الأربع', icon: '⇄' }
            ]
        },
        { href: 'system-self-audit.php', title: 'درع السيادة (للمالك فقط)', icon: '🛡️', color: '#10b981', items: [] }
    ];

    const PROTOCOL_LOCKS = [
        { id: 'hide_bourse_ticker', label: '🏛️ إخفاء شريط «بورصة السيطرة التجارية» (الكل: لابتوب + جوال)', desc: 'يخفي شريط وزر بورصة السيطرة بالكامل من اللابتوب والجوال معاً (الافتراضي: ظاهر للكل)' },
        { id: 'hide_mobile_bourse_ticker', label: '📱🏛️ إخفاء شريط البورصة عن الجوال فقط', desc: 'يخفي شريط البورصة العصري من جميع واجهات وتصاميم الجوال مع إبقائه متاحاً على اللابتوب' },
        { id: 'hide_visual_analytics_charts', label: '📊 إخفاء التحاليل البصرية ورادار المخاطر (AI)', desc: 'يخفي منظومة التقارير البصرية (نمط البورصات العالمية) ورادار المخاطر من اللوحة الرئيسية وجميع شاشات التقارير (الافتراضي: ظاهر للكل)' },
        { id: 'lock_purchase_delete', label: '🔒 قفل مسح/حذف فواتير المشتريات', desc: 'يمنع حذف فواتير المشتريات ويخفي زر الحذف' },
        { id: 'lock_sales_delete', label: '🔒 قفل مسح/حذف فواتير المبيعات', desc: 'يمنع حذف فواتير المبيعات نهائياً' },
        { id: 'lock_voucher_delete', label: '🔒 قفل حذف السندات والقيود المالية', desc: 'يحظر حذف سندات القبض والصرف والقيود' },
        { id: 'lock_edit_posted', label: '🔒 قفل تعديل المستندات المرحلة', desc: 'يحظر أي تعديل بعد الترحيل المحاسبي' },
        { id: 'lock_export_excel', label: '🔒 قفل التصدير إلى Excel / CSV', desc: 'يمنع تسريب قواعد العملاء والأصناف' },
        { id: 'lock_ai_forecasting', label: '🔒 قفل التنبؤ الذكي والمستشار AI', desc: 'يغلق ميزات الذكاء الاصطناعي التنبؤي فقط' }
    ];

    const AI_PRESETS = {
        full_open: { name: '🔓 فتح شامل (كامل الشاشات)', hidden_sidebar: [], hidden_items: [], locked_features: [] },
        purchase_receive_only: {
            name: '📦 المشتريات والاستلام فقط (وقفل الحذف والباقي)',
            hidden_sidebar: [],
            hidden_items: ['purchase-return.php', 'supplier_reliability.php', 'purchase.php?action=proforma', 'purchase.php?action=ocr', 'sales_forecasting.php'],
            locked_features: ['lock_purchase_delete']
        },
        control_no_forecast: {
            name: '🎛️ فتح لوحة التحكم وقفل التنبؤ والمخاطر',
            hidden_sidebar: [],
            hidden_items: ['sales_forecasting.php', 'alarm.php?pillar=AI', 'credit_concentration.php'],
            locked_features: ['lock_ai_forecasting', 'lock_purchase_delete']
        },
        max_security: {
            name: '🛡️ حوكمة سيبرانية قصوى (Zero-Trust)',
            hidden_sidebar: ['engineering_tools.php'],
            hidden_items: ['backup.php', 'distributive-reports.php?type=generator', 'purchase.php?action=ocr'],
            locked_features: ['lock_purchase_delete', 'lock_sales_delete', 'lock_voucher_delete', 'lock_edit_posted', 'lock_export_excel']
        },
        starter_new_company: {
            name: '🚀 باقة الشركات الجديدة القياسية',
            hidden_sidebar: ['engineering_tools.php', 'system-self-audit.php'],
            hidden_items: ['ai_advisor.php', 'sales_forecasting.php', 'ai_money_advisor.php', 'ai_goods_advisor.php', 'supplier_reliability.php'],
            locked_features: ['lock_purchase_delete', 'lock_sales_delete']
        }
    };

    const CAT_TABS = [
        { id: 'ALL', label: '📋 كل الشاشات', match: null },
        { id: 'BOURSE', label: '🏛️ البورصة', match: [] },
        { id: 'SALES', label: '🛒 المبيعات', match: ['direct-sales.php'] },
        { id: 'PURCHASE', label: '🛍️ المشتريات', match: ['purchase.php'] },
        { id: 'FINANCE', label: '💰 المالية والسندات', match: ['vouchers-hub.php'] },
        { id: 'INVENTORY', label: '📦 المخازن', match: ['inventory-report.php'] },
        { id: 'REPORTS', label: '📊 التقارير المالية', match: ['analytics.php'] },
        { id: 'MASTER', label: '🏛️ البيانات الأساسية', match: ['master-data.php'] },
        { id: 'DASH', label: '🎛️ لوحة التحكم', match: ['magaiees_unified_dashboard.php'] },
        { id: 'ALERTS', label: '🔔 التنبيهات', match: ['alarm.php'] },
        { id: 'MOBILE', label: '📱 شاشات الجوال', match: ['mobile-dashboard.php'] },
        { id: 'TOOLS', label: '🧰 الأدوات والإعدادات', match: ['engineering_tools.php', 'settings.php', 'system-self-audit.php'] },
        { id: 'LOCKS', label: '🔐 أقفال الحذف والعمليات', match: [] }
    ];
    let state = { tenants: [], policies: {}, scope: 'tenant', tenantId: 0, cur: null, cat: 'ALL', search: '', tenantFilter: '' };

    function tok() {
        return (typeof window.SAAS_TOKEN !== 'undefined' && window.SAAS_TOKEN) || sessionStorage.getItem('saas_token') || (typeof window.adminToken !== 'undefined' && window.adminToken) || sessionStorage.getItem('saas_admin_token') || localStorage.getItem('saas_admin_token') || '';
    }

    async function apiCall(payload) {
        const t = tok();
        const r = await fetch('api/guardian_vault_api.php?_=' + Date.now(), {
            method: 'POST',
            cache: 'no-store',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-Admin-Token': t, 'Authorization': 'Bearer ' + t },
            body: JSON.stringify(Object.assign({ admin_token: t }, payload))
        });
        return await r.json();
    }

    function emptyPolicy() {
        return { enabled: true, hidden_sidebar: [], hidden_items: [], locked_features: [], target_roles: 'all', ai_preset: 'custom', new_tenants_cutoff: new Date().toISOString().slice(0, 19).replace('T', ' '), notes: '' };
    }

    function getPolicyForCurrentScope() {
        const key = state.scope + ':' + (state.scope === 'tenant' ? state.tenantId : 0);
        const rec = state.policies[key];
        return rec && rec.policy ? Object.assign(emptyPolicy(), rec.policy) : Object.assign(emptyPolicy(), { enabled: state.scope !== 'tenant' ? false : true });
    }

    function renderTree() {
        const box = document.getElementById('sgov-tree-grid');
        const locksBox = document.getElementById('sgov-locks-grid');
        if (!box || !locksBox) return;
        const p = state.cur;
        const hs = new Set(p.hidden_sidebar || []);
        const hi = new Set(p.hidden_items || []);
        const lf = new Set(p.locked_features || []);

        const enEl = document.getElementById('sgov-enabled');
        const roleEl = document.getElementById('sgov-target-roles');
        const notesEl = document.getElementById('sgov-notes');
        if (enEl) enEl.checked = !!p.enabled;
        if (roleEl) roleEl.value = p.target_roles || 'all';
        if (notesEl) notesEl.value = p.notes || '';
        const bTop = document.getElementById('sgov-show-bourse-top');
        const bLbl = document.getElementById('sgov-show-bourse-lbl');
        const bVisible = !lf.has('hide_bourse_ticker');
        if (bTop) bTop.checked = bVisible;
        if (bLbl) { bLbl.textContent = bVisible ? '✅ إظهار شريط البورصة' : '🙈 إخفاء شريط البورصة'; bLbl.style.color = bVisible ? '#a7f3d0' : '#fda4af'; }

        const totalSub = MENU_TREE.reduce((a, m) => a + m.items.length, 0);
        const shownSb = MENU_TREE.length - hs.size;
        const shownSub = totalSub - hi.size;
        const sumEl = document.getElementById('sgov-summary-pill');
        if (sumEl) sumEl.innerHTML = `الأقسام الظاهرة: <b style="color:#34d399">${shownSb}/${MENU_TREE.length}</b> • الشاشات الفرعية: <b style="color:#38bdf8">${shownSub}/${totalSub}</b> • الأقفال: <b style="color:#fb7185">${lf.size}</b>`;

        const banEl = document.getElementById('sgov-active-banner');
        if (banEl) {
            const curT = state.tenants.find(t => Number(t.id) === Number(state.tenantId));
            const targetTxt = state.scope === 'tenant' ? (`🏢 شركة: <span style="color:#fde047;">${curT ? (curT.company_name || curT.subdomain) + ' (#' + curT.id + ')' : 'اختر شركة'}</span>`) : (state.scope === 'new_tenants' ? '🆕 قالب الشركات الجديدة تلقائياً' : '🌐 تعميم على جميع الشركات');
            banEl.innerHTML = `🎯 أنت تتحكم الآن في: ${targetTxt} — ضع علامة (✓) لما تريد إظهاره وأزلها عمّا تريد إخفاءه ثم اضغط حفظ`;
        }

        const tabsEl = document.getElementById('sgov-cat-tabs');
        if (tabsEl) {
            tabsEl.innerHTML = CAT_TABS.map(ct => {
                const act = state.cat === ct.id;
                return `<button type="button" onclick="window.SaasGov.setCat('${ct.id}')" style="padding:7px 13px;border-radius:9px;font-weight:900;font-size:0.84rem;cursor:pointer;border:1.5px solid ${act ? '#fde047' : 'rgba(56,189,248,0.3)'};background:${act ? 'linear-gradient(135deg,#0284c7,#1e3a8a)' : 'rgba(15,23,42,0.85)'};color:${act ? '#fff' : '#cbd5e1'};">${ct.label}</button>`;
            }).join('');
        }

        const bSpot = document.getElementById('sgov-bourse-spotlight');
        if (bSpot) {
            const showSpot = (state.cat === 'ALL' || state.cat === 'BOURSE') && (!state.search || 'بورصة السيطرة التجارية الجوال'.includes(state.search));
            const bPageOn = !hi.has('bourse-control.php');
            const bTickOn = !lf.has('hide_bourse_ticker');
            const bMobOn = !lf.has('hide_mobile_bourse_ticker') && !hi.has('mobile:bourse_ticker');
            bSpot.style.display = showSpot ? 'block' : 'none';
            if (showSpot) bSpot.innerHTML = `<div style="padding:12px 15px;border-radius:13px;background:linear-gradient(135deg,rgba(6,78,59,0.55),rgba(15,23,42,0.92));border:1.8px solid #34d399;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
                <div style="font-weight:900;color:#fde047;font-size:0.98rem;">🏛️ التحكم السريع في البورصة لهذه الشركة:</div>
                <div style="display:flex;flex-wrap:wrap;gap:8px;">
                    <label style="display:flex;align-items:center;gap:7px;padding:7px 12px;border-radius:9px;background:${bPageOn ? 'rgba(16,185,129,0.25)' : 'rgba(225,29,72,0.22)'};border:1.5px solid ${bPageOn ? '#34d399' : '#f43f5e'};cursor:pointer;font-weight:900;color:#fff;font-size:0.85rem;"><input type="checkbox" onchange="window.SaasGov.quickToggleItem('bourse-control.php','engineering_tools.php',this.checked)" ${bPageOn ? 'checked' : ''} style="width:17px;height:17px;accent-color:#10b981;"> 🏛️ شاشة بورصة السيطرة (${bPageOn ? 'ظاهرة' : 'مخفية'})</label>
                    <label style="display:flex;align-items:center;gap:7px;padding:7px 12px;border-radius:9px;background:${bTickOn ? 'rgba(16,185,129,0.25)' : 'rgba(225,29,72,0.22)'};border:1.5px solid ${bTickOn ? '#34d399' : '#f43f5e'};cursor:pointer;font-weight:900;color:#fff;font-size:0.85rem;"><input type="checkbox" onchange="window.SaasGov.toggleBourseTop(this.checked)" ${bTickOn ? 'checked' : ''} style="width:17px;height:17px;accent-color:#10b981;"> 💻 شريط البورصة العلوي (${bTickOn ? 'ظاهر' : 'مخفي'})</label>
                    <label style="display:flex;align-items:center;gap:7px;padding:7px 12px;border-radius:9px;background:${bMobOn ? 'rgba(16,185,129,0.25)' : 'rgba(225,29,72,0.22)'};border:1.5px solid ${bMobOn ? '#34d399' : '#f43f5e'};cursor:pointer;font-weight:900;color:#fff;font-size:0.85rem;"><input type="checkbox" onchange="window.SaasGov.toggleMobileBourse(this.checked)" ${bMobOn ? 'checked' : ''} style="width:17px;height:17px;accent-color:#10b981;"> 📱 شريط البورصة بالجوال (${bMobOn ? 'ظاهر' : 'مخفي'})</label>
                </div>
            </div>`;
        }

        const locksWrap = document.getElementById('sgov-locks-wrap');
        if (locksWrap) locksWrap.style.display = (state.cat === 'LOCKS' || (state.cat === 'ALL' && state.search)) ? 'block' : 'none';
        box.style.display = (state.cat === 'LOCKS' || state.cat === 'BOURSE') ? 'none' : 'grid';

        const qNorm = (state.search || '').trim().toLowerCase();
        const activeTabObj = CAT_TABS.find(c => c.id === state.cat);
        const visibleMods = MENU_TREE.filter(mod => {
            if (activeTabObj && Array.isArray(activeTabObj.match) && activeTabObj.match.length && !activeTabObj.match.includes(mod.href)) return false;
            if (!qNorm) return true;
            if (mod.title.toLowerCase().includes(qNorm)) return true;
            return mod.items.some(it => it.title.toLowerCase().includes(qNorm));
        });

        box.innerHTML = visibleMods.map((mod) => {
            const modVisible = !hs.has(mod.href);
            const filteredItems = qNorm && !mod.title.toLowerCase().includes(qNorm) ? mod.items.filter(it => it.title.toLowerCase().includes(qNorm)) : mod.items;
            const subHtml = filteredItems.length ? filteredItems.map((it) => {
                const subVisible = !hi.has(it.href);
                return `<label style="display:flex;align-items:center;gap:8px;padding:7px 10px;border-radius:8px;background:${subVisible ? 'rgba(16,185,129,0.12)' : 'rgba(225,29,72,0.16)'};border:1px solid ${subVisible ? 'rgba(52,211,153,0.35)' : 'rgba(244,63,94,0.45)'};cursor:pointer;font-size:0.84rem;color:#f1f5f9;">
                    <input type="checkbox" class="sgov-sub-chk" data-parent="${mod.href}" data-href="${it.href}" ${!hi.has(it.href) ? 'checked' : ''} style="width:16px;height:16px;accent-color:#10b981;">
                    <span>${it.icon} ${it.title}</span>
                    <span style="margin-right:auto;font-size:0.72rem;font-weight:900;color:${!hi.has(it.href) ? '#34d399' : '#fda4af'}">${!hi.has(it.href) ? 'ظاهر' : 'مخفي'}</span>
                </label>`;
            }).join('') : '<div style="font-size:0.78rem;color:#94a3b8;padding:4px 6px;">عنصر مباشر في الشريط الجانبي بدون قائمة منبثقة</div>';

            return `<div style="background:rgba(15,23,42,0.82);border:1.8px solid ${modVisible ? mod.color : '#e11d48'};border-radius:14px;padding:14px;display:flex;flex-direction:column;gap:10px;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;border-bottom:1px solid rgba(255,255,255,0.08);padding-bottom:9px;">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:900;font-size:0.98rem;color:#fff;">
                        <input type="checkbox" class="sgov-sb-chk" data-href="${mod.href}" ${modVisible ? 'checked' : ''} style="width:19px;height:19px;accent-color:#22d3ee;">
                        <span>${mod.icon} ${mod.title}</span>
                    </label>
                    <div style="display:flex;gap:5px;">
                        ${mod.items.length ? `<button type="button" onclick="window.SaasGov.toggleGroup('${mod.href}',true)" style="padding:3px 8px;border-radius:6px;background:rgba(16,185,129,0.2);border:1px solid #10b981;color:#a7f3d0;font-size:0.74rem;font-weight:800;cursor:pointer;">إظهار الكل</button>
                        <button type="button" onclick="window.SaasGov.toggleGroup('${mod.href}',false)" style="padding:3px 8px;border-radius:6px;background:rgba(225,29,72,0.2);border:1px solid #f43f5e;color:#fecdd3;font-size:0.74rem;font-weight:800;cursor:pointer;">إخفاء الكل</button>` : ''}
                    </div>
                </div>
                <div style="display:flex;flex-direction:column;gap:6px;max-height:260px;overflow-y:auto;padding-left:2px;">${subHtml}</div>
            </div>`;
        }).join('');

        locksBox.innerHTML = PROTOCOL_LOCKS.map((lk) => {
            const on = lf.has(lk.id);
            return `<label style="display:flex;align-items:flex-start;gap:10px;padding:11px 13px;border-radius:11px;background:${on ? 'rgba(225,29,72,0.2)' : 'rgba(255,255,255,0.04)'};border:1.5px solid ${on ? '#f43f5e' : 'rgba(255,255,255,0.12)'};cursor:pointer;">
                <input type="checkbox" class="sgov-lock-chk" data-lock="${lk.id}" ${on ? 'checked' : ''} style="width:18px;height:18px;margin-top:2px;accent-color:#f43f5e;">
                <div><div style="font-weight:900;color:#fff;font-size:0.9rem;">${lk.label}</div><div style="font-size:0.78rem;color:#cbd5e1;margin-top:2px;">${lk.desc}</div></div>
            </label>`;
        }).join('');

        box.querySelectorAll('.sgov-sb-chk').forEach(ch => ch.addEventListener('change', () => {
            const h = ch.getAttribute('data-href');
            const set = new Set(state.cur.hidden_sidebar);
            if (ch.checked) set.delete(h); else set.add(h);
            state.cur.hidden_sidebar = Array.from(set);
            state.cur.ai_preset = 'custom';
            renderTree();
        }));
        box.querySelectorAll('.sgov-sub-chk').forEach(ch => ch.addEventListener('change', () => {
            const h = ch.getAttribute('data-href');
            const parent = ch.getAttribute('data-parent');
            const set = new Set(state.cur.hidden_items);
            const sbSet = new Set(state.cur.hidden_sidebar);
            if (ch.checked) {
                set.delete(h);
                if (parent && h !== 'settings.php?action=themes' && h !== 'magaiees_unified_dashboard.php?modal=fx') sbSet.delete(parent);
            } else {
                set.add(h);
            }
            state.cur.hidden_items = Array.from(set);
            state.cur.hidden_sidebar = Array.from(sbSet);
            state.cur.ai_preset = 'custom';
            renderTree();
        }));
        locksBox.querySelectorAll('.sgov-lock-chk').forEach(ch => ch.addEventListener('change', () => {
            const id = ch.getAttribute('data-lock');
            const set = new Set(state.cur.locked_features);
            if (ch.checked) set.add(id); else set.delete(id);
            state.cur.locked_features = Array.from(set);
            state.cur.ai_preset = 'custom';
            renderTree();
        }));
    }

    function setMsg(text, ok) {
        const el = document.getElementById('sgov-status-msg');
        if (el) {
            el.style.display = 'block';
            el.style.background = ok ? 'rgba(5,150,105,0.28)' : 'rgba(220,38,38,0.28)';
            el.style.border = ok ? '1.5px solid #34d399' : '1.5px solid #f87171';
            el.style.color = ok ? '#a7f3d0' : '#fecaca';
            el.textContent = text;
        }
        let fl = document.getElementById('sgov-floating-toast');
        if (fl) fl.remove();
        fl = document.createElement('div');
        fl.id = 'sgov-floating-toast';
        fl.style.cssText = `position:fixed;top:22px;left:50%;transform:translateX(-50%);z-index:2147483647;padding:12px 24px;border-radius:12px;border:2px solid ${ok ? '#34d399' : '#f87171'};background:#0f172a;color:#fff;font-weight:900;font-size:14px;box-shadow:0 18px 45px rgba(0,0,0,0.9);direction:rtl;`;
        fl.textContent = text;
        document.body.appendChild(fl);
        setTimeout(() => { if (fl && fl.parentNode) fl.remove(); }, 3400);
    }

    window.SaasGov = {
        async load() {
            const d = await apiCall({ action: 'saas_list_tenants_and_policies' });
            if (!d || !d.success) { setMsg('⚠️ تعذر تحميل مصفوفة الحوكمة: ' + ((d && d.error) || ''), false); return; }
            state.tenants = d.tenants || [];
            state.policies = d.policies || {};
            const sel = document.getElementById('sgov-tenant-select');
            if (sel) {
                this.renderTenantOptions();
                if (!state.tenantId && state.tenants.length) state.tenantId = Number(state.tenants[0].id);
                sel.value = String(state.tenantId);
            }
            this.switchScope(state.scope);
        },
        renderTenantOptions() {
            const sel = document.getElementById('sgov-tenant-select');
            if (!sel) return;
            const q = (state.tenantFilter || '').trim().toLowerCase();
            const list = q ? state.tenants.filter(t => String(t.id).includes(q) || String(t.company_name || '').toLowerCase().includes(q) || String(t.subdomain || '').toLowerCase().includes(q)) : state.tenants;
            sel.innerHTML = (list.length ? list : state.tenants).map(t => {
                const hasCustom = !!state.policies['tenant:' + t.id];
                return `<option value="${t.id}">🏢 #${t.id} — ${t.company_name || t.subdomain} ${hasCustom ? '★ (لها تخصيص محفوظ)' : ''}</option>`;
            }).join('');
            if (list.length && !list.some(t => Number(t.id) === Number(state.tenantId))) {
                state.tenantId = Number(list[0].id);
                state.cur = getPolicyForCurrentScope();
            }
            sel.value = String(state.tenantId);
        },
        filterTenants(val) { state.tenantFilter = val || ''; this.renderTenantOptions(); renderTree(); },
        setCat(catId) { state.cat = catId || 'ALL'; renderTree(); },
        setSearch(val) { state.search = val || ''; renderTree(); },
        quickToggleItem(itemHref, parentHref, showIt) {
            if (!state.cur) return;
            const hi = new Set(state.cur.hidden_items || []);
            const hs = new Set(state.cur.hidden_sidebar || []);
            if (showIt) { hi.delete(itemHref); if (parentHref) hs.delete(parentHref); } else hi.add(itemHref);
            state.cur.hidden_items = Array.from(hi); state.cur.hidden_sidebar = Array.from(hs); state.cur.enabled = true;
            renderTree();
        },
        toggleMobileBourse(showIt) {
            if (!state.cur) return;
            const lf = new Set(state.cur.locked_features || []);
            const hi = new Set(state.cur.hidden_items || []);
            if (showIt) { lf.delete('hide_mobile_bourse_ticker'); hi.delete('mobile:bourse_ticker'); }
            else { lf.add('hide_mobile_bourse_ticker'); hi.add('mobile:bourse_ticker'); }
            state.cur.locked_features = Array.from(lf); state.cur.hidden_items = Array.from(hi); state.cur.enabled = true;
            renderTree();
        },
        hideAllScreens() {
            if (!state.cur) return;
            state.cur.enabled = true;
            state.cur.hidden_sidebar = MENU_TREE.map(m => m.href);
            state.cur.hidden_items = MENU_TREE.reduce((acc, m) => acc.concat(m.items.map(it => it.href)), []);
            renderTree();
            setMsg('🙈 تم إخفاء كل الشاشات مؤقتاً — ضع علامة (✓) فقط أمام الشاشات التي تريد إظهارها للشركة ثم اضغط حفظ.', true);
        },
        switchScope(sc) {
            state.scope = sc;
            document.querySelectorAll('.sgov-scope-btn').forEach(b => {
                const act = b.getAttribute('data-scope') === sc;
                b.style.background = act ? 'linear-gradient(135deg,#0ea5e9,#2563eb)' : 'rgba(255,255,255,0.06)';
                b.style.borderColor = act ? '#38bdf8' : 'rgba(255,255,255,0.16)';
            });
            const tw = document.getElementById('sgov-tenant-wrap');
            const rst = document.getElementById('sgov-reset-tenant-btn');
            const fr = document.getElementById('sgov-factory-reset-btn');
            if (tw) tw.style.display = (sc === 'tenant') ? 'flex' : 'none';
            if (rst) rst.style.display = (sc === 'tenant') ? 'inline-flex' : 'none';
            if (fr) fr.style.display = (sc === 'tenant') ? 'inline-flex' : 'none';
            state.cur = getPolicyForCurrentScope();
            renderTree();
        },
        onTenantChange(val) {
            state.tenantId = Number(val) || 0;
            state.cur = getPolicyForCurrentScope();
            renderTree();
        },
        toggleBourseTop(showIt) {
            if (!state.cur) return;
            const set = new Set(state.cur.locked_features || []);
            if (showIt) set.delete('hide_bourse_ticker'); else set.add('hide_bourse_ticker');
            state.cur.locked_features = Array.from(set);
            state.cur.enabled = true;
            renderTree();
        },
        toggleGroup(modHref, showAll) {
            const mod = MENU_TREE.find(m => m.href === modHref);
            if (!mod) return;
            const hs = new Set(state.cur.hidden_sidebar);
            const hi = new Set(state.cur.hidden_items);
            if (showAll) { hs.delete(modHref); mod.items.forEach(it => hi.delete(it.href)); }
            else { hs.add(modHref); mod.items.forEach(it => hi.add(it.href)); }
            state.cur.hidden_sidebar = Array.from(hs);
            state.cur.hidden_items = Array.from(hi);
            renderTree();
        },
        applyAiPreset(key) {
            const pr = AI_PRESETS[key];
            if (!pr) return;
            state.cur.enabled = true;
            state.cur.hidden_sidebar = [...pr.hidden_sidebar];
            state.cur.hidden_items = [...pr.hidden_items];
            state.cur.locked_features = [...pr.locked_features];
            state.cur.ai_preset = key;
            renderTree();
            setMsg('🤖 تم تطبيق قالب الحوكمة الذكي: ' + pr.name + ' — اضغط «حفظ وتفعيل» للاعتماد الفوري.', true);
        },
        async save() {
            state.cur.enabled = true;
            const enEl = document.getElementById('sgov-enabled');
            if (enEl) enEl.checked = true;
            state.cur.target_roles = document.getElementById('sgov-target-roles')?.value || 'all';
            state.cur.notes = document.getElementById('sgov-notes')?.value || '';
            const btns = document.querySelectorAll('button[onclick*="SaasGov.save"]');
            btns.forEach(b => { b.disabled = true; b.dataset.origTxt = b.textContent; b.textContent = '⏳ جاري الحفظ...'; });
            try {
                const d = await apiCall({
                    action: 'saas_save_governance_policy',
                    scope_type: state.scope,
                    target_tenant_id: state.scope === 'tenant' ? state.tenantId : 0,
                    policy: state.cur
                });
                if (d && d.success) {
                    const k = state.scope + ':' + (state.scope === 'tenant' ? state.tenantId : 0);
                    state.policies[k] = { policy: d.policy, updated_at: new Date().toISOString() };
                    setMsg('✅ ' + d.message, true);
                    await this.load();
                } else {
                    setMsg('⚠️ ' + ((d && d.error) || 'فشل الحفظ'), false);
                }
            } catch (err) {
                setMsg('⚠️ تعذر الاتصال بالخادم أثناء الحفظ: ' + (err && err.message ? err.message : ''), false);
            } finally {
                btns.forEach(b => { b.disabled = false; b.textContent = b.dataset.origTxt || '💾 حفظ التعديلات الآن'; });
            }
        },
        async resetTenantOverride() {
            if (state.scope !== 'tenant' || !state.tenantId) return;
            const d = await apiCall({ action: 'saas_delete_tenant_policy', scope_type: 'tenant', target_tenant_id: state.tenantId });
            if (d && d.success) { setMsg('✅ ' + d.message, true); this.load(); }
        },
        async factoryResetTenant() {
            if (state.scope !== 'tenant' || !state.tenantId) return;
            if (!confirm(`⚠️ تأكيد ضبط المصنع الكامل للمنشأة #${state.tenantId}؟ سيتم تصفير كافة فواتيرها وبياناتها الأساسية وأرصدتها لتبدأ صفحة بيضاء (00) دون مساس بأي شركة أخرى.`)) return;
            const d = await apiCall({ action: 'saas_factory_reset_tenant', target_tenant_id: state.tenantId });
            setMsg(d && d.success ? ('✅ ' + d.message) : ('⚠️ ' + ((d && d.error) || 'تعذر التصفير')), !!(d && d.success));
        }
    };
    window.openTenantScreensDirect = async function (tid) {
        state.scope = 'tenant';
        state.tenantId = Number(tid) || 0;
        window.location.hash = 'tab-governance-matrix';
        await window.SaasGov.load();
        state.scope = 'tenant';
        state.tenantId = Number(tid) || state.tenantId;
        const sel = document.getElementById('sgov-tenant-select');
        if (sel) sel.value = String(state.tenantId);
        window.SaasGov.switchScope('tenant');
    };
    if (location.hash.replace('#', '').split('?')[0] === 'tab-governance-matrix') {
        setTimeout(() => { if (window.SaasGov) window.SaasGov.load(); }, 250);
    }
})();
