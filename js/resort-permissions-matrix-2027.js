// AL-SAYTARA 2027 — 100% Exact-Match Real-Menu Granular Permissions Matrix (Zero Missing • Zero Extra • Zero Inner Scroll)
(function (w) {
    'use strict';

    const PURCHASE_COLS   = ['view','new','edit','delete','print_inv','print_permit','statement','whatsapp','post','preview_notice'];
    const PURCHASE_ICONS  = ['👁️','➕','✏️','🗑️','🖨️','📥','📖','💬','✅','🔍'];
    const PURCHASE_TITLES = ['فتح','حفظ/إضافة','تعديل','حذف','طباعة فاتورة','طباعة إذن','كشف حساب','مشاركة/واتساب','ترحيل','معاينة إشعار'];

    const SALES_COLS   = ['view','new','edit','delete','print_inv','print_permit','statement','whatsapp','post','mobile_link'];
    const SALES_ICONS  = ['👁️','➕','✏️','🗑️','🖨️','🚚','📖','💬','✅','📱'];
    const SALES_TITLES = ['فتح','حفظ/إضافة','تعديل','حذف','طباعة فاتورة','طباعة إذن','كشف حساب','مشاركة/واتساب','ترحيل','ربط الجوال'];

    const FIN_COLS   = ['view','new','edit','delete','preview_notice','print_inv','whatsapp','statement','post','mobile_link'];
    const FIN_ICONS  = ['👁️','➕','✏️','🗑️','🔍','🖨️','💬','📖','✅','📱'];
    const FIN_TITLES = ['فتح','حفظ','تعديل','حذف سدادات','معاينة إشعار','طباعة','إرسال واتساب','كشف حساب','ترحيل','ربط الجوال'];

    const REP_COLS   = ['view','print_inv','export','whatsapp'];
    const REP_ICONS  = ['👁️','🖨️','📤','💬'];
    const REP_TITLES = ['عرض','طباعة','تصدير','مشاركة واتساب'];

    const MD_COLS    = ['view','new','edit','delete','print_inv','export'];
    const MD_ICONS   = ['👁️','➕','✏️','🗑️','🖨️','📤'];
    const MD_TITLES  = ['عرض','إضافة','تعديل','حذف','طباعة','تصدير'];

    const EXACT_TABS = [
        {
            id: 'dashboard', label: '🎛️ لوحة التحكم', cols: ['allow'], colIcons: ['✅'], colTitles: ['مسموح / مفعّل'],
            rows: [
                { id: 'forcePrivacyStars', name: '🙈 إجبار إخفاء أرقام لوحة التحكم بالنجوم (*****) تلقائياً عن الموظف', kind: 'mask', key: 'forcePrivacyStars' },
                { id: 'maskCostPrice', name: '🔒 حجب أسعار التكلفة والشراء عن الموظف', kind: 'mask', key: 'maskCostPrice' },
                { id: 'maskProfitMargin', name: '🔒 حجب هوامش الربح وصافي الأرباح', kind: 'mask', key: 'maskProfitMargin' },
                { id: 'maskBankAccounts', name: '🔒 إخفاء أرقام الحسابات البنكية (إظهار آخر 4 أرقام فقط)', kind: 'mask', key: 'maskBankAccounts' },
                { id: 'kpi_sales', name: '📈 بطاقة ومؤشر المبيعات (في لوحة التحكم)', kind: 'dash' },
                { id: 'kpi_purchases', name: '🛒 بطاقة ومؤشر المشتريات (في لوحة التحكم)', kind: 'dash' },
                { id: 'kpi_liquidity', name: '💎 بطاقة السيولة وصافي السيولة والخزن والبنوك', kind: 'dash' },
                { id: 'kpi_profit', name: '🏆 بطاقة صافي الأرباح (في لوحة التحكم)', kind: 'dash' },
                { id: 'kpi_expenses', name: '📉 بطاقة المصروفات التشغيلية', kind: 'dash' },
                { id: 'kpi_market_val', name: '🏛️ بطاقة القيمة السوقية والمخزون', kind: 'dash' },
                { id: 'kpi_receipts_payments', name: '📥 بطاقتا المقبوضات والمدفوعات', kind: 'dash' },
                { id: 'kpi_debts_ap_ar', name: '👥 ديون العملاء و🚚 مستحقات الموردين', kind: 'dash' },
                { id: 'dash_smart_layout', name: '🧭 التخطيط الذكي ووضع البوصلة العالمية والوضع الكلاسيكي', kind: 'dash' },
                { id: 'charts', name: '📊 نظام التحليل البياني البصري والرسوم البيانية', kind: 'dash' },
                { id: 'kpi_alerts', name: '📡 رادار المخاطر والتدقيق الحي والتنبيهات', kind: 'dash' },
                { id: 'magaiees_unified_dashboard.php', name: '🎛️ شاشة: لوحة التحكم التنفيذية الشاملة', kind: 'route' },
                { id: 'ai_advisor.php', name: '🛡️ شاشة: الحارس والمستشار الذكي الشامل 360°', kind: 'route' },
                { id: 'sales_forecasting.php', name: '🔮 شاشة: التنبؤ المالي الذكي (AI)', kind: 'route' },
                { id: 'jobs.php', name: '💼 شاشة: إدارة المهام والأعمال التنفيذية 360°', kind: 'route' },
                { id: 'audit-log.php', name: '🕵️‍♂️ شاشة: سجل الرقابة والتدقيق الجنائي 360°', kind: 'route' },
                { id: 'magaiees_unified_dashboard.php?modal=fx', name: '💱 نافذة: بورصة ومحول سعر الصرف والعملات', kind: 'route' }
            ]
        },
        {
            id: 'purchases', label: '🛍️ المشتريات (6)', cols: PURCHASE_COLS, colIcons: PURCHASE_ICONS, colTitles: PURCHASE_TITLES,
            rows: [
                { id: 'purchase.php?action=direct', name: '💵 فاتورة مشتريات', kind: 'route' },
                { id: 'smart-logistics.php?mode=purchases', name: '📥 استلام المشتريات', kind: 'route' },
                { id: 'purchase-return.php', name: '↩️ مرتجع المشتريات واسترداد البضائع', kind: 'route' },
                { id: 'supplier_reliability.php', name: '🤝 اعتمادية وموثوقية الموردين 360°', kind: 'route' },
                { id: 'purchase.php?action=proforma', name: '📋 فاتورة مبدئية (مشتريات)', kind: 'route' },
                { id: 'purchase.php?action=ocr', name: '📷 مسح فاتورة مشتريات (OCR)', kind: 'route' }
            ]
        },
        {
            id: 'sales', label: '🛒 المبيعات (5)', cols: SALES_COLS, colIcons: SALES_ICONS, colTitles: SALES_TITLES,
            rows: [
                { id: 'direct-sales.php?action=new', name: '➕ فاتورة مبيعات', kind: 'route' },
                { id: 'smart-logistics.php?mode=sales', name: '📤 تسليم وتقسيم مبيعات', kind: 'route' },
                { id: 'direct-sales.php?action=preliminary', name: '📋 فاتورة مبدئية (مبيعات)', kind: 'route' },
                { id: 'sales-invoice.php', name: '↩️ مرتجع المبيعات واسترداد البضائع', kind: 'route' },
                { id: 'reserved-sales.php', name: '🔖 حجوزات المبيعات', kind: 'route' }
            ]
        },
        {
            id: 'finance', label: '💰 المعاملات المالية (8)', cols: FIN_COLS, colIcons: FIN_ICONS, colTitles: FIN_TITLES,
            rows: [
                { id: 'single-cash-payment.php', name: '💸 حركة مالية (سند قبض/صرف مفرد)', kind: 'route' },
                { id: 'multi-cash-payment.php', name: '🧾 حركة مالية مجمعة', kind: 'route' },
                { id: 'journal-voucher.php', name: '📝 قيد يومية', kind: 'route' },
                { id: 'posting-accounts.php', name: '🔄 ترحيل الحسابات', kind: 'route' },
                { id: 'posting-accounts.php?open_platform=1', name: '📥 ترحيل الإشعارات (واتساب/بنكك)', kind: 'route' },
                { id: 'multi-cash-payment.php?mode=tri_screen', name: '🖥️ الشاشة الثلاثية (استلام ومعاينة ومطابقة الإشعارات)', kind: 'route' },
                { id: 'checks-cycle.php', name: '💳 دورة الشيكات', kind: 'route' },
                { id: 'ai_money_advisor.php', name: '💰 مستشار AI للأموال والسيولة', kind: 'route' }
            ]
        },
        {
            id: 'inv_reports', label: '📦 تقارير المخازن (22)', cols: REP_COLS, colIcons: REP_ICONS, colTitles: REP_TITLES,
            rows: [
                { id: 'item-register-report.php', name: '📑 سجل الأصناف', kind: 'route' },
                { id: 'item-balances-report.php', name: '📦 أرصدة الأصناف والمخازن', kind: 'route' },
                { id: 'stock-ledger.php', name: '📒 سجل الحركة الموحد', kind: 'route' },
                { id: 'inventory-movement.php', name: '📦 حركات البضائع', kind: 'route' },
                { id: 'item-ledger.php', name: '🏷️ حركة الأصناف', kind: 'route' },
                { id: 'warehouse-ledger.php', name: '🏢 حركة المخازن', kind: 'route' },
                { id: 'inventory-summary.php', name: '📊 ملخص الحركات', kind: 'route' },
                { id: 'inventory-analytics.php', name: '📈 التحليلات المرئية', kind: 'route' },
                { id: 'inventory-stocktake.php', name: '🔍 الجرد الشامل', kind: 'route' },
                { id: 'inventory-adjustment.php', name: '⚖️ تسوية جردية', kind: 'route' },
                { id: 'commercial-reports-suite.php?rep=items_catalog', name: '📋 قائمة الأصناف الشاملة', kind: 'route' },
                { id: 'commercial-reports-suite.php?rep=items_profitability', name: '💰 أرباح الأصناف وهوامشها', kind: 'route' },
                { id: 'commercial-reports-suite.php?rep=items_detailed_movement', name: '🔍 الحركة التفصيلية للصنف', kind: 'route' },
                { id: 'commercial-reports-suite.php?rep=items_commercial_movement', name: '📊 الحركة التجارية للصنف', kind: 'route' },
                { id: 'commercial-reports-suite.php?rep=items_summary_movement', name: '📦 حركة الأصناف (تجميعي)', kind: 'route' },
                { id: 'inv_rep15_valuation.php', name: '⚖️ جرد وتقييم المخزون الفعلي', kind: 'route' },
                { id: 'inv_rep17_shrinkage.php', name: '📉 فروقات وعجز الجرد', kind: 'route' },
                { id: 'commercial-reports-suite.php?rep=historical_expiry_inventory', name: '⏳ جرد تاريخي للصلاحية', kind: 'route' },
                { id: 'commercial-reports-suite.php?rep=linked_references_audit', name: '🔗 حركة المراجع المرتبطة', kind: 'route' },
                { id: 'smart_inventory_report.php', name: '🤖 تقارير المخزن الذكية', kind: 'route' },
                { id: 'supply-chain-pro.php', name: '🌐 سلسلة الإمداد العالمية (FEFO/FIFO)', kind: 'route' },
                { id: 'ai_goods_advisor.php', name: '📦 مستشار AI للبضائع والمخازن', kind: 'route' }
            ]
        },
        {
            id: 'fin_reports', label: '📊 التقارير المالية (24)', cols: REP_COLS, colIcons: REP_ICONS, colTitles: REP_TITLES,
            rows: [
                { id: 'general-ledger.php', name: '📓 دفتر الأستاذ العام', kind: 'route' },
                { id: 'mainbalances-report.php', name: '🏦 أرصدة الحسابات', kind: 'route' },
                { id: 'journal.php', name: '📒 دفتر اليومية العامة', kind: 'route' },
                { id: 'ar-ap-ledger.php', name: '👥 سجل الذمم الموحد (عملاء/موردين)', kind: 'route' },
                { id: 'treasury-ledger.php', name: '🏦 سجل النقدية والبنوك والشيكات', kind: 'route' },
                { id: 'trial-balance.php', name: '⚖️ ميزان المراجعة العام', kind: 'route' },
                { id: 'balance-sheet.php', name: '🏛️ الميزانية العمومية', kind: 'route' },
                { id: 'pl-statement.php', name: '📈 قائمة الدخل والأرباح', kind: 'route' },
                { id: 'balance-sheet.php?tab=operating_stats', name: '⚡ قائمة الدخل التشغيلي', kind: 'route' },
                { id: 'cashflow_modern.php', name: '💸 التدفقات النقدية والتنبؤ', kind: 'route' },
                { id: 'balance-sheet.php?tab=cost_centers', name: '🎯 تقرير مركز الكلفة', kind: 'route' },
                { id: 'aging-report.php', name: '⏳ أعمار الديون وسقوف الائتمان', kind: 'route' },
                { id: 'commercial-reports-suite.php?rep=customers_balances', name: '💳 أرصدة العملاء', kind: 'route' },
                { id: 'commercial-reports-suite.php?rep=suppliers_balances', name: '🏦 أرصدة الموردين', kind: 'route' },
                { id: 'commercial-reports-suite.php?rep=customers_payments', name: '💵 تسديدات وأقساط العملاء', kind: 'route' },
                { id: 'commercial-reports-suite.php?rep=suppliers_payments', name: '💸 تسديدات وأقساط الموردين', kind: 'route' },
                { id: 'commercial-reports-suite.php?rep=sales_commercial_movement', name: '🛒 الحركة التجارية للمبيعات', kind: 'route' },
                { id: 'commercial-reports-suite.php?rep=purchases_commercial_movement', name: '🚚 الحركة التجارية للمشتريات', kind: 'route' },
                { id: 'distributive-reports.php?type=income', name: '📊 التقارير التوزيعية والربحية', kind: 'route' },
                { id: 'distributive-reports.php?type=generator', name: '🛠️ مولد التقارير الحر', kind: 'route' },
                { id: 'visual-analytics.php', name: '📊 التحليل البصري الشامل', kind: 'route' },
                { id: 'credit_concentration.php', name: '🛡️ رادار المخاطر وتمركز الائتمان', kind: 'route' },
                { id: 'financial-reports.php', name: '🚀 بوابة القوائم الختامية والزكاة', kind: 'route' },
                { id: 'governance-center.php', name: '🔒 مركز الحوكمة والإقفال والمطابقة البنكية', kind: 'route' }
            ]
        },
        {
            id: 'master_data', label: '🏛️ البيانات الأساسية (9)', cols: MD_COLS, colIcons: MD_ICONS, colTitles: MD_TITLES,
            rows: [
                { id: 'master-data.php?tab=safes', name: '🏦 الخزن والنقدية', kind: 'route' },
                { id: 'master-data.php?tab=banks', name: '🏛️ البنوك والمحافظ', kind: 'route' },
                { id: 'master-data.php?tab=customers', name: '👥 العملاء', kind: 'route' },
                { id: 'master-data.php?tab=suppliers', name: '🤝 الموردين', kind: 'route' },
                { id: 'master-data.php?tab=warehouses', name: '🏢 المخازن والمستودعات', kind: 'route' },
                { id: 'master-data.php?tab=items', name: '📦 الأصناف والمنتجات', kind: 'route' },
                { id: 'master-data.php?tab=employees', name: '👨‍💼 الموظفين', kind: 'route' },
                { id: 'master-data.php?tab=accounts', name: '🌳 شجرة الحسابات', kind: 'route' },
                { id: 'master-data.php?tab=costcenters', name: '🎯 مركز التكلفة', kind: 'route' }
            ]
        },
        {
            id: 'alarms', label: '🔔 التنبيهات (9)', cols: ['view','edit','mute'], colIcons: ['👁️','⚙️','🔕'], colTitles: ['عرض','تعديل العتبات','كتم/أرشفة'],
            rows: [
                { id: 'alarm.php?pillar=LIVE', name: '🚨 الإنذارات الحية النشطة', kind: 'route' },
                { id: 'alarm.php?pillar=ALL', name: '🔔 مصفوفة التنبيهات (88 قاعدة)', kind: 'route' },
                { id: 'alarm.php?pillar=SALES', name: '🛒 تنبيهات المبيعات والأسعار', kind: 'route' },
                { id: 'alarm.php?pillar=INVENTORY', name: '📦 تنبيهات المخازن والرواكد', kind: 'route' },
                { id: 'alarm.php?pillar=FINANCE', name: '💰 تنبيهات الخزينة والسيولة', kind: 'route' },
                { id: 'alarm.php?pillar=PURCHASE', name: '🚛 تنبيهات المشتريات والمطابقة', kind: 'route' },
                { id: 'alarm.php?pillar=CREDIT', name: '👥 تنبيهات ائتمان العملاء', kind: 'route' },
                { id: 'alarm.php?pillar=SECURITY', name: '🛡️ تنبيهات الأمان والرقابة', kind: 'route' },
                { id: 'alarm.php?pillar=AI', name: '🤖 التنبؤ بالمخاطر والذكاء الاصطناعي', kind: 'route' }
            ]
        },
        {
            id: 'tools_settings', label: '⚙️ الأدوات والإعدادات (15)', cols: ['view','edit','print_inv'], colIcons: ['👁️','✏️','🖨️'], colTitles: ['فتح','تعديل/حفظ','طباعة'],
            rows: [
                { id: 'bourse-control.php', name: '🏛️ بورصة السيطرة (العامة والداخلية)', kind: 'route' },
                { id: 'engineering_tools.php?action=chatbot', name: '🤖 المساعد الذكي التفاعلي', kind: 'route' },
                { id: 'engineering_tools.php?tab=quran_mp3', name: '🎧 استوديو القرآن الكريم MP3', kind: 'route' },
                { id: 'engineering_tools.php?tab=tv_makkah', name: '📺 البث الحي للقنوات والإذاعات', kind: 'route' },
                { id: 'engineering_tools.php?tab=wellness', name: '🧠 الدعم النفسي والذهني والترفيهي', kind: 'route' },
                { id: 'engineering_tools.php?tab=inheritance', name: '⚖️ حاسبة الميراث والزكاة', kind: 'route' },
                { id: 'engineering_tools.php?tab=fiqh', name: '📜 الموسوعة الفقهية والفتاوى', kind: 'route' },
                { id: 'engineering_tools.php', name: '🧰 الأدوات الهندسية والحاسبات', kind: 'route' },
                { id: 'settings.php', name: '⚙️ إعدادات النظام العامة', kind: 'route' },
                { id: 'settings.php?tab=fonts', name: '🔤 الخطوط وحجم العرض', kind: 'route' },
                { id: 'users-roles.php', name: '🔐 المستخدمون والصلاحيات', kind: 'route' },
                { id: 'settings.php?action=themes', name: '🎨 السمات المعتمدة', kind: 'route' },
                { id: 'backup.php', name: '💾 النسخ الاحتياطي والاستعادة', kind: 'route' },
                { id: 'audit-log.php', name: '🛡️ سجل الرقابة والتدقيق', kind: 'route' },
                { id: 'barcode-printer.php', name: '🖨️ تصميم وطباعة الباركود', kind: 'route' }
            ]
        },
        {
            id: 'mobile', label: '📱 الجوال (12)', cols: ['view','new','print_inv','whatsapp'], colIcons: ['👁️','➕','🖨️','💬'], colTitles: ['فتح','إدخال','طباعة','واتساب'],
            rows: [
                { id: 'mobile:bourse_ticker', name: '🏛️ شريط بورصة السيطرة التجارية (للجوال)', kind: 'route' },
                { id: 'mobile:visual_reports', name: '📊 التقارير البصرية للموبايل', kind: 'route' },
                { id: 'mobile:risk_forecast', name: '🛡️ التنبؤ بالمخاطر والتنبيهات الذكية (AI)', kind: 'route' },
                { id: 'mobile:sales', name: '🛒 المبيعات (فاتورة مبيعات)', kind: 'route' },
                { id: 'mobile:purchases', name: '🛍️ المشتريات (فاتورة مشتريات)', kind: 'route' },
                { id: 'mobile:vouchers', name: '💰 المعاملات المالية (حركة مالية)', kind: 'route' },
                { id: 'mobile:general_ledger', name: '📓 دفتر الأستاذ العام (كشف الحساب)', kind: 'route' },
                { id: 'mobile:aging_debts', name: '⏳ أعمار الديون وسقوف الائتمان', kind: 'route' },
                { id: 'mobile:inventory', name: '📦 المخزن والأصناف', kind: 'route' },
                { id: 'mobile:customers_suppliers', name: '👥 العملاء والموردين', kind: 'route' },
                { id: 'mobile:approvals', name: '✅ الاعتمادات وصينية الواتساب', kind: 'route' },
                { id: 'mobile:alerts', name: '🔔 التنبيهات والمخاطر', kind: 'route' }
            ]
        },
        { id: 'warehouses', label: '🏭 المستودعات', cols: ['view','in','out','transfer'], colIcons: ['👁️','📥','📤','🔄'], colTitles: ['عرض الرصيد','استلام/إدخال','بيع/إخراج','مناقلة'], rows: [] },
        { id: 'userdata', label: '🔐 الدوام والأمان', cols: [], colIcons: [], colTitles: [], rows: [] }
    ];

    let curIdx = 0, activeTab = 'purchases', searchQuery = '', draft = null, isNewMode = false;

    const baseFile = href => String(href || '').split('?')[0];

    function getUsersArr() {
        if (typeof w.USERS !== 'undefined' && Array.isArray(w.USERS)) return w.USERS;
        try {
            const k = typeof w.getTenantKey === 'function' ? w.getTenantKey('erp_users_v1') : 'erp_users_v1';
            return JSON.parse(localStorage.getItem(k) || localStorage.getItem('erp_users_v1') || '[]') || [];
        } catch (_) { return []; }
    }
    function getWarehousesArr() {
        try {
            const k = typeof w.getTenantKey === 'function' ? w.getTenantKey('erp_warehouses_v1') : 'erp_warehouses_v1';
            return (JSON.parse(localStorage.getItem(k) || localStorage.getItem('erp_warehouses_v1') || '[]') || []).filter(x => x && x.id !== 'PENDING_RECEIPT');
        } catch (_) { return []; }
    }
    function cloneUser(u) {
        const c = JSON.parse(JSON.stringify(u || {}));
        c.allowedScreens = c.allowedScreens || {};
        c.allowedRoutes = c.allowedRoutes || {};
        c.screenButtons = c.screenButtons || {};
        c.routeActions = c.routeActions || {};
        c.allowedReports = c.allowedReports || {};
        c.dashboardPermissions = c.dashboardPermissions || {};
        c.postingPermissions = c.postingPermissions || {};
        c.masterDataPermissions = c.masterDataPermissions || {};
        c.dataMasking = c.dataMasking || {};
        c.warehouseMatrix = c.warehouseMatrix || { preventNegativeDefault: true, items: {} };
        if (!c.warehouseMatrix.items) c.warehouseMatrix.items = {};
        return c;
    }
    function makeEmptyUser() {
        const users = getUsersArr();
        return cloneUser({
            id: '', code: String(users.length + 1).padStart(3, '0'), fullName: '', latinName: '', phone: '', email: '', username: '', password: '',
            department: 'مبيعات', roleId: '', userType: 'user', status: 'active', securityLevel: 3, dataScope: 'all', warehouse: 'all', timeFrom: '08:00', timeTo: '17:00',
            allowedScreens: { 'magaiees_unified_dashboard.php': true, 'direct-sales.php': true },
            allowedRoutes: { 'magaiees_unified_dashboard.php': true, 'direct-sales.php?action=new': true },
            routeActions: { 'direct-sales.php?action=new': { view: true, new: true, print_inv: true, whatsapp: true } },
            screenButtons: { 'direct-sales.php': { new: true, save: true, print: true, share: true } },
            dashboardPermissions: { kpi_sales: true },
            dataMasking: { maskCostPrice: true, maskProfitMargin: true }
        });
    }

    function getRowsForTab(tab) {
        if (tab.id === 'warehouses') {
            return getWarehousesArr().map(wh => ({ id: String(wh.id || wh.name), name: '🏭 ' + (wh.name || wh.id), kind: 'wh' }));
        }
        return tab.rows;
    }

    function getCellVal(row, col) {
        if (!draft) return false;
        if (draft.userType === 'admin' && row.kind !== 'mask') return true;
        if (row.kind === 'mask') return !!draft.dataMasking[row.key];
        if (row.kind === 'dash') return !!draft.dashboardPermissions[row.id];
        if (row.kind === 'wh') return !!((draft.warehouseMatrix.items[row.id] || {})[col]);
        if (row.kind === 'route') {
            const ra = draft.routeActions[row.id];
            if (ra && ra[col] !== undefined) return !!ra[col];
            const bf = baseFile(row.id);
            if (col === 'view' || col === 'allow') {
                if (draft.allowedRoutes[row.id] !== undefined) return !!draft.allowedRoutes[row.id];
                return !!draft.allowedScreens[bf];
            }
            const sb = draft.screenButtons[bf] || {};
            if (col === 'new') return !!(sb.new || sb.save);
            if (col === 'print_inv' || col === 'print_permit') return !!sb.print;
            if (col === 'whatsapp') return !!sb.share;
            if (col === 'post') return !!(sb.post || sb.approve);
            return !!sb[col];
        }
        return false;
    }

    function setCellVal(row, col, val) {
        if (!draft) return;
        const on = !!val;
        if (row.kind === 'mask') { draft.dataMasking[row.key] = on; return; }
        if (row.kind === 'dash') { draft.dashboardPermissions[row.id] = on; return; }
        if (row.kind === 'wh') {
            if (!draft.warehouseMatrix.items[row.id]) draft.warehouseMatrix.items[row.id] = {};
            draft.warehouseMatrix.items[row.id][col] = on;
            return;
        }
        if (row.kind === 'route') {
            const bf = baseFile(row.id);
            if (!draft.routeActions[row.id]) draft.routeActions[row.id] = {};
            draft.routeActions[row.id][col] = on;
            if (col === 'view' || col === 'allow') {
                draft.allowedRoutes[row.id] = on;
                if (on) draft.allowedScreens[bf] = true;
                else {
                    // Disable base screen only if no other route sharing same file stays enabled
                    const anySiblingOn = Object.entries(draft.allowedRoutes).some(([k, v]) => v && baseFile(k) === bf && k !== row.id);
                    if (!anySiblingOn) draft.allowedScreens[bf] = false;
                }
            } else {
                if (on) { draft.allowedRoutes[row.id] = true; draft.allowedScreens[bf] = true; draft.routeActions[row.id].view = true; }
                if (!draft.screenButtons[bf]) draft.screenButtons[bf] = {};
                if (col === 'new') { draft.screenButtons[bf].new = on; draft.screenButtons[bf].save = on; }
                else if (col === 'print_inv') { draft.screenButtons[bf].print = on; }
                else if (col === 'print_permit') { draft.screenButtons[bf].print_permit = on; }
                else if (col === 'whatsapp') { draft.screenButtons[bf].share = on; draft.screenButtons[bf].whatsapp = on; }
                else if (col === 'statement') { draft.screenButtons[bf].statement = on; }
                else if (col === 'post') { draft.screenButtons[bf].post = on; draft.screenButtons[bf].approve = on; if (bf.includes('sale')) draft.postingPermissions.post_sales = on; if (bf.includes('purchase')) draft.postingPermissions.post_purchases = on; if (bf.includes('cash') || bf.includes('posting')) { draft.postingPermissions.post_receipts = on; draft.postingPermissions.post_payments = on; } }
                else { draft.screenButtons[bf][col] = on; }
            }
        }
    }

    function applyRolePreset(presetKey) {
        if (!draft) return;
        syncDraftFromInputs();
        draft.userType = presetKey === 'admin' ? 'admin' : 'user';
        draft.securityLevel = presetKey === 'admin' ? 10 : (presetKey === 'accountant' ? 6 : 3);
        draft.allowedScreens = { 'magaiees_unified_dashboard.php': true };
        draft.allowedRoutes = { 'magaiees_unified_dashboard.php': true };
        draft.routeActions = {};
        draft.screenButtons = {};
        draft.dashboardPermissions = {};
        draft.postingPermissions = {};
        draft.dataMasking = { maskCostPrice: true, maskProfitMargin: true, forcePrivacyStars: presetKey !== 'admin' && presetKey !== 'accountant' };

        const grant = (routeId, cols) => {
            const rObj = { id: routeId, kind: 'route' };
            setCellVal(rObj, 'view', true);
            cols.forEach(c => setCellVal(rObj, c, true));
        };
        if (presetKey === 'cashier') {
            draft.department = 'كاشير مبيعات';
            grant('direct-sales.php?action=new', ['new', 'print_inv', 'whatsapp']);
            grant('direct-sales.php?action=preliminary', ['new', 'print_inv']);
            grant('single-cash-payment.php', ['new', 'print_inv']);
            draft.dashboardPermissions.kpi_sales = true;
        } else if (presetKey === 'warehouse') {
            draft.department = 'أمين مخزن';
            grant('smart-logistics.php?mode=purchases', ['new', 'print_permit', 'preview_notice']);
            grant('smart-logistics.php?mode=sales', ['new', 'print_permit']);
            grant('item-balances-report.php', ['print_inv']);
            grant('stock-ledger.php', ['print_inv']);
            grant('inventory-stocktake.php', ['print_inv']);
            draft.dashboardPermissions.kpi_market_val = true;
            draft.dashboardPermissions.kpi_alerts = true;
        } else if (presetKey === 'accountant') {
            draft.department = 'محاسب مالي';
            ['purchase.php?action=direct','direct-sales.php?action=new','single-cash-payment.php','multi-cash-payment.php','journal-voucher.php','posting-accounts.php','posting-accounts.php?open_platform=1','multi-cash-payment.php?mode=tri_screen','checks-cycle.php'].forEach(r => grant(r, ['new','edit','preview_notice','print_inv','whatsapp','statement','post']));
            ['general-ledger.php','mainbalances-report.php','trial-balance.php','pl-statement.php','aging-report.php'].forEach(r => grant(r, ['print_inv','export']));
            ['kpi_sales','kpi_purchases','kpi_liquidity','kpi_expenses','kpi_receipts_payments','kpi_debts_ap_ar','charts'].forEach(k => { draft.dashboardPermissions[k] = true; });
            draft.dataMasking = { maskCostPrice: false, maskProfitMargin: false, forcePrivacyStars: false };
        }
        render();
        if (typeof w.showToast === 'function') w.showToast('⚡ تم تطبيق قالب الحوكمة الدقيقة — راجع أي بند ثم اضغط «حفظ»', 'success');
    }

    function injectStyles() {
        if (document.getElementById('rpm-2027-style')) return;
        const s = document.createElement('style');
        s.id = 'rpm-2027-style';
        s.textContent = `
            #rpm-shell { border-radius:16px; border:2.5px solid rgba(56,189,248,0.45); background:#0b1224; color:#ffffff; overflow:visible; margin-bottom:18px; box-shadow:0 16px 40px rgba(0,0,0,0.45); direction:rtl; font-family:'Cairo','Tajawal',sans-serif; }
            :root.light-theme #rpm-shell { background:var(--lt-card,#ffffff); color:#120500; border-color:var(--lt-border,#8d6e4c); box-shadow:0 10px 28px rgba(18,5,0,0.12); }
            .rpm-topbar { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; padding:10px 16px; background:linear-gradient(135deg,#1d4ed8,#0f172a); border-bottom:2px solid #38bdf8; color:#fff; border-radius:14px 14px 0 0; }
            .rpm-nav-grp { display:flex; align-items:center; gap:5px; }
            .rpm-nav-btn { width:32px; height:32px; border-radius:8px; border:1.5px solid rgba(255,255,255,0.35); background:rgba(255,255,255,0.12); color:#fff; font-weight:900; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; }
            .rpm-nav-btn:hover { background:#38bdf8; color:#0b1120; }
            .rpm-rec-pill { padding:4px 12px; border-radius:8px; background:rgba(0,0,0,0.35); border:1px solid rgba(255,255,255,0.3); font-weight:900; font-size:0.88rem; }
            .rpm-layout { display:grid; grid-template-columns:162px minmax(0,1fr); align-items:start; }
            @media (max-width:860px) { .rpm-layout { grid-template-columns:1fr; } .rpm-sidebar { flex-direction:row !important; flex-wrap:wrap; border-left:none !important; border-bottom:2px solid rgba(148,163,184,0.25); position:static !important; } }
            .rpm-sidebar { position:sticky; top:76px; padding:12px 10px; background:#111c36; border-left:2px solid rgba(56,189,248,0.28); display:flex; flex-direction:column; gap:8px; border-radius:0 0 14px 0; }
            :root.light-theme .rpm-sidebar { background:var(--lt-bg,#f4efe6); border-left-color:var(--lt-border,#c8b69e); }
            .rpm-act-btn { width:100%; padding:9px 10px; border-radius:10px; border:1.5px solid rgba(56,189,248,0.35); background:#152342; color:#ffffff; font-weight:900; font-size:0.86rem; cursor:pointer; font-family:inherit; display:flex; align-items:center; justify-content:center; gap:6px; transition:0.15s; }
            .rpm-act-btn:hover { transform:translateY(-1px); border-color:#fcd34d; }
            .rpm-act-btn.primary { background:linear-gradient(135deg,#059669,#10b981); border-color:#6ee7b7; color:#fff; }
            .rpm-act-btn.danger { background:rgba(225,29,72,0.22); border-color:#fb7185; color:#ffe4e6; }
            :root.light-theme .rpm-act-btn { background:#ffffff; color:#120500; border-color:var(--lt-border,#b8a287); }
            :root.light-theme .rpm-act-btn.primary { background:linear-gradient(135deg,#059669,#047857); color:#ffffff; border-color:#065f46; }
            :root.light-theme .rpm-act-btn.danger { background:#ffe4e6; color:#9f1239; border-color:#e11d48; }
            .rpm-main { display:flex; flex-direction:column; min-width:0; padding:12px 14px; gap:10px; }
            .rpm-meta-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:8px 10px; padding:10px 12px; border-radius:12px; background:#152342; border:1.5px solid rgba(56,189,248,0.25); }
            @media (max-width:960px) { .rpm-meta-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
            :root.light-theme .rpm-meta-grid { background:#faf6ef; border-color:var(--lt-border,#c8b69e); }
            .rpm-field { display:flex; flex-direction:column; gap:3px; }
            .rpm-field label { font-size:0.78rem; font-weight:900; color:#bae6fd; }
            :root.light-theme .rpm-field label { color:#4b3523; }
            .rpm-field input, .rpm-field select { padding:7px 10px !important; border-radius:8px !important; font-size:0.9rem !important; font-weight:800 !important; }
            .rpm-presets-bar { display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap; padding:8px 12px; border-radius:10px; background:rgba(16,185,129,0.1); border:1.5px solid rgba(52,211,153,0.35); }
            :root.light-theme .rpm-presets-bar { background:#ecfdf5; border-color:#10b981; }
            .rpm-preset-btn { padding:5px 11px; border-radius:999px; border:1.5px solid #38bdf8; background:rgba(56,189,248,0.16); color:#ffffff; font-weight:900; font-size:0.8rem; cursor:pointer; font-family:inherit; }
            :root.light-theme .rpm-preset-btn { background:#ffffff; color:#0c4a6e; border-color:#0284c7; }
            .rpm-tabs { display:flex; gap:5px; flex-wrap:wrap; border-bottom:2px solid rgba(56,189,248,0.3); padding-bottom:6px; }
            :root.light-theme .rpm-tabs { border-bottom-color:var(--lt-border,#b8a287); }
            .rpm-tab { padding:7px 11px; border-radius:9px 9px 0 0; border:1.5px solid rgba(148,163,184,0.3); background:#111c36; color:#e2e8f0; font-weight:900; font-size:0.84rem; cursor:pointer; font-family:inherit; }
            .rpm-tab.active { background:linear-gradient(135deg,#0284c7,#1d4ed8); border-color:#7dd3fc; color:#ffffff; }
            :root.light-theme .rpm-tab { background:#efe7da; color:#120500; border-color:var(--lt-border,#b8a287); }
            :root.light-theme .rpm-tab.active { background:linear-gradient(135deg,#0284c7,#1d4ed8); color:#ffffff; border-color:#0369a1; }
            .rpm-grid-wrap { width:100%; max-height:none !important; overflow-y:visible !important; overflow-x:auto; border-radius:12px; border:1.5px solid rgba(56,189,248,0.28); background:#0e172c; }
            :root.light-theme .rpm-grid-wrap { background:#ffffff; border-color:var(--lt-border,#b8a287); }
            .rpm-tbl { width:100%; border-collapse:collapse; }
            .rpm-tbl thead th { padding:9px 5px; background:#152342; color:#fcd34d; font-size:0.78rem; font-weight:900; border-bottom:2px solid #38bdf8; text-align:center; cursor:pointer; white-space:nowrap; }
            .rpm-tbl thead th:first-child { text-align:right; padding-right:14px; color:#ffffff; font-size:0.9rem; cursor:default; }
            :root.light-theme .rpm-tbl thead th { background:#efe7da; color:#120500; border-bottom-color:var(--lt-border,#8d6e4c); }
            .rpm-tbl tbody tr { border-bottom:1px solid rgba(148,163,184,0.16); }
            .rpm-tbl tbody tr:hover { background:rgba(56,189,248,0.08); }
            :root.light-theme .rpm-tbl tbody tr:nth-child(even) { background:#faf7f2; }
            :root.light-theme .rpm-tbl tbody tr:hover { background:#fef3c7; }
            .rpm-tbl tbody td { padding:9px 5px; text-align:center; vertical-align:middle; }
            .rpm-tbl tbody td:first-child { text-align:right; padding-right:14px; font-weight:900; font-size:0.94rem; color:#ffffff; cursor:pointer; min-width:230px; }
            :root.light-theme .rpm-tbl tbody td:first-child { color:#120500; }
            .rpm-dot { width:26px; height:26px; border-radius:50%; border:2px solid transparent; display:inline-flex; align-items:center; justify-content:center; font-size:0.86rem; font-weight:900; cursor:pointer; transition:transform 0.12s; user-select:none; }
            .rpm-dot:hover { transform:scale(1.15); }
            .rpm-dot.on { background:linear-gradient(135deg,#16a34a,#15803d); border-color:#86efac; color:#ffffff; box-shadow:0 2px 8px rgba(22,163,74,0.45); }
            .rpm-dot.off { background:rgba(225,29,72,0.16); border-color:#fb7185; color:#fb7185; }
            :root.light-theme .rpm-dot.off { background:#fff1f2; border-color:#e11d48; color:#e11d48; }
        `;
        document.head.appendChild(s);
    }

    function syncDraftFromInputs() {
        if (!draft) return;
        const g = id => document.getElementById(id)?.value?.trim() || '';
        draft.code = g('rpm-code') || draft.code || '001';
        draft.fullName = g('rpm-fullname');
        draft.latinName = g('rpm-latin');
        draft.phone = g('rpm-phone');
        draft.email = g('rpm-email');
        draft.username = g('rpm-username');
        draft.department = g('rpm-dept');
        const isAdm = !!document.getElementById('rpm-is-admin')?.checked;
        draft.userType = isAdm ? 'admin' : 'user';
        draft.role = isAdm ? 'admin' : (draft.roleId || draft.department || 'user');
        draft.securityLevel = isAdm ? 10 : (Number(document.getElementById('rpm-sec-lvl')?.value || draft.securityLevel || 3));
        const pw = document.getElementById('rpm-password')?.value || document.getElementById('rpm-password-quick')?.value;
        if (pw) draft.password = pw;
        if (document.getElementById('rpm-scope')) draft.dataScope = document.getElementById('rpm-scope').value;
        if (document.getElementById('rpm-status')) draft.status = document.getElementById('rpm-status').value;
        if (document.getElementById('rpm-time-on')) draft.timeRestricted = !!document.getElementById('rpm-time-on').checked;
        if (document.getElementById('rpm-time-from')) draft.timeFrom = document.getElementById('rpm-time-from').value;
        if (document.getElementById('rpm-time-to')) draft.timeTo = document.getElementById('rpm-time-to').value;
        if (document.getElementById('rpm-dev-on')) draft.deviceRestricted = !!document.getElementById('rpm-dev-on').checked;
    }

    function loadUserAt(idx) {
        const users = getUsersArr();
        if (!users.length) { isNewMode = true; draft = makeEmptyUser(); curIdx = 0; render(); return; }
        curIdx = Math.max(0, Math.min(users.length - 1, idx));
        isNewMode = false;
        draft = cloneUser(users[curIdx]);
        if (!draft.code) draft.code = String(curIdx + 1).padStart(3, '0');
        render();
    }

    function persistUsersList(users) {
        if (typeof w.USERS !== 'undefined') { w.USERS.length = 0; users.forEach(u => w.USERS.push(u)); }
        localStorage.setItem('erp_users_v1', JSON.stringify(users));
        try {
            if (typeof w.getTenantKey === 'function') {
                const tk = w.getTenantKey('erp_users_v1');
                if (tk !== 'erp_users_v1') localStorage.setItem(tk, JSON.stringify(users));
            }
            const curActive = JSON.parse(localStorage.getItem('user') || '{}');
            const match = users.find(u => u && (u.id === curActive.id || u.username === curActive.username));
            if (match) localStorage.setItem('user', JSON.stringify(Object.assign({}, curActive, match)));
            if (w.MagaieesPermissions && typeof w.MagaieesPermissions.broadcastSecurityUpdate === 'function') {
                w.MagaieesPermissions.broadcastSecurityUpdate({ updatedAt: new Date().toISOString() });
            }
            if (typeof w.syncUsersToServer === 'function') w.syncUsersToServer(users);
            else if (typeof w.apiSyncKey === 'function') w.apiSyncKey('erp_users_v1', users);
            else if (navigator.onLine) {
                fetch('api_index.php?r=settings&a=save', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + (localStorage.getItem('authToken') || '') }, body: JSON.stringify({ key: 'erp_users_v1', value: users }) }).catch(() => {});
            }
            if (typeof w.renderUsers === 'function') w.renderUsers();
        } catch (_) {}
    }

    function getFilteredRows() {
        const tabObj = EXACT_TABS.find(t => t.id === activeTab) || EXACT_TABS[0];
        const allRows = getRowsForTab(tabObj);
        const q = (searchQuery || '').trim().toLowerCase();
        const rows = q ? allRows.filter(r => (r.name + ' ' + r.id).toLowerCase().includes(q)) : allRows;
        return { tabObj, rows };
    }

    function render() {
        const root = document.getElementById('rpm-resort-permissions-root');
        if (!root) return;
        injectStyles();
        const users = getUsersArr();
        if (!draft) draft = users.length ? cloneUser(users[0]) : makeEmptyUser();
        const { tabObj, rows } = getFilteredRows();

        let bodyHtml = '';
        if (activeTab === 'userdata') {
            bodyHtml = `<div style="padding:16px;display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;">
                <div class="rpm-field"><label>🔑 كلمة المرور (${isNewMode ? 'مطلوبة' : 'اتركها فارغة لعدم التغيير'})</label><input type="password" id="rpm-password" placeholder="أدخل كلمة المرور..."></div>
                <div class="rpm-field"><label>🛡️ درجة الأمان (1 إلى 10)</label><input type="number" id="rpm-sec-lvl" min="1" max="10" value="${draft.securityLevel || 3}"></div>
                <div class="rpm-field"><label>👁️ نطاق رؤية البيانات</label><select id="rpm-scope"><option value="all" ${draft.dataScope !== 'own' ? 'selected' : ''}>رؤية جميع البيانات المسموحة</option><option value="own" ${draft.dataScope === 'own' ? 'selected' : ''}>تقييد: حركاته وفواتيره فقط</option></select></div>
                <div class="rpm-field"><label>الحالة</label><select id="rpm-status"><option value="active" ${draft.status !== 'inactive' ? 'selected' : ''}>🟢 نشط</option><option value="inactive" ${draft.status === 'inactive' ? 'selected' : ''}>🔴 موقوف</option></select></div>
                <div class="rpm-field"><label><input type="checkbox" id="rpm-time-on" ${draft.timeRestricted ? 'checked' : ''}> ⏰ تقييد ساعات الدوام</label><div style="display:flex;gap:6px;"><input type="time" id="rpm-time-from" value="${draft.timeFrom || '08:00'}"><input type="time" id="rpm-time-to" value="${draft.timeTo || '17:00'}"></div></div>
                <div class="rpm-field"><label><input type="checkbox" id="rpm-dev-on" ${draft.deviceRestricted ? 'checked' : ''}> 💻 قفل على جهاز واحد معتمد فقط</label></div>
            </div>`;
        } else if (!rows.length) {
            bodyHtml = `<div style="padding:36px;text-align:center;font-weight:900;opacity:0.8;">${activeTab === 'warehouses' ? 'لا توجد مستودعات مسجلة لهذه المنشأة بعد — أضف مستودعاً أولاً ليظهر هنا تلقائياً.' : 'لا توجد نتائج مطابقة لبحثك في هذا القسم.'}</div>`;
        } else {
            bodyHtml = `<table class="rpm-tbl"><thead><tr>
                <th>الشاشة / البند الفعلي (اضغط الاسم لتبديل الصف بالكامل)</th>
                ${tabObj.cols.map((c, i) => `<th title="اضغط لتبديل عمود (${tabObj.colTitles[i]}) بالكامل" onclick="window._rpmToggleCol('${c}')">${tabObj.colIcons[i]}<div style="font-size:0.7rem;margin-top:2px;">${tabObj.colTitles[i]}</div></th>`).join('')}
            </tr></thead><tbody>
                ${rows.map((r, rIdx) => `<tr>
                    <td onclick="window._rpmToggleRow(${rIdx})" title="اضغط لتفعيل أو إلغاء جميع صلاحيات هذا الصف">${r.name}</td>
                    ${tabObj.cols.map(c => {
                        const on = getCellVal(r, c);
                        return `<td><span class="rpm-dot ${on ? 'on' : 'off'}" onclick="window._rpmToggleCell(${rIdx},'${c}')">${on ? '✓' : '✕'}</span></td>`;
                    }).join('')}
                </tr>`).join('')}
            </tbody></table>`;
        }

        const esc = v => String(v == null ? '' : v).replace(/"/g, '&quot;');
        root.innerHTML = `<div id="rpm-shell">
            <div class="rpm-topbar">
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <strong style="font-size:1.05rem;">🛡️ حوكمة وصلاحيات المستخدمين — مطابقة 100% لقوائم وشاشات «السيطرة» الفعلية</strong>
                    <div class="rpm-nav-grp">
                        <button type="button" class="rpm-nav-btn" onclick="window._rpmGo(0)" title="الأول">⏮</button>
                        <button type="button" class="rpm-nav-btn" onclick="window._rpmStep(-1)" title="السابق">◀</button>
                        <span class="rpm-rec-pill">${isNewMode ? 'مستخدم جديد' : ((curIdx + 1) + ' / ' + Math.max(1, users.length))}</span>
                        <button type="button" class="rpm-nav-btn" onclick="window._rpmStep(1)" title="التالي">▶</button>
                        <button type="button" class="rpm-nav-btn" onclick="window._rpmGo(9999)" title="الأخير">⏭</button>
                    </div>
                    <select onchange="if(this.value!=='')window._rpmGo(Number(this.value))" style="padding:5px 10px !important;border-radius:8px !important;font-size:0.84rem !important;max-width:210px;">
                        <option value="">— تنقل سريع بين الموظفين —</option>
                        ${users.map((u, i) => `<option value="${i}" ${!isNewMode && i === curIdx ? 'selected' : ''}>${i + 1}. ${esc(u.fullName || u.username)}</option>`).join('')}
                    </select>
                </div>
                <button type="button" class="rpm-nav-btn" style="width:auto;padding:0 12px;font-size:0.82rem;" onclick="const tbl=document.getElementById('rpm-legacy-users-wrap');if(tbl)tbl.style.display=(tbl.style.display==='none'?'block':'none');">📋 الجدول الكلاسيكي</button>
            </div>
            <div class="rpm-layout">
                <div class="rpm-sidebar">
                    <button type="button" class="rpm-act-btn primary" onclick="window._rpmSave()">➕ ${isNewMode ? 'إضافة وحفظ' : 'حفظ التعديل'}</button>
                    <button type="button" class="rpm-act-btn" onclick="window._rpmNew()">✨ جديد</button>
                    <button type="button" class="rpm-act-btn" onclick="window._rpmSelectAll(true)">✅ اختيار الكل</button>
                    <button type="button" class="rpm-act-btn" onclick="window._rpmSelectAll(false)">🚫 حذف الكل</button>
                    <button type="button" class="rpm-act-btn" onclick="window._rpmSetPass()">🔑 كلمة المرور</button>
                    <button type="button" class="rpm-act-btn" onclick="window._rpmCopyFrom()">📋 نسخ صلاحيات</button>
                    ${!isNewMode && users.length > 1 ? `<button type="button" class="rpm-act-btn danger" onclick="window._rpmDelete()">🗑️ حذف الموظف</button>` : ''}
                </div>
                <div class="rpm-main">
                    <div class="rpm-meta-grid">
                        <div class="rpm-field"><label>الرمز &nbsp;<label style="display:inline-flex;align-items:center;gap:4px;cursor:pointer;color:#fcd34d;"><input type="checkbox" id="rpm-is-admin" ${draft.userType === 'admin' ? 'checked' : ''} onchange="window._rpmToggleAdmin(this.checked)"> مدير نظام</label></label><input type="text" id="rpm-code" value="${esc(draft.code || String(curIdx + 1).padStart(3, '0'))}"></div>
                        <div class="rpm-field"><label>الاسم الكامل *</label><input type="text" id="rpm-fullname" value="${esc(draft.fullName)}" placeholder="مثال: عثمان أحمد"></div>
                        <div class="rpm-field"><label>اسم الدخول *</label><input type="text" id="rpm-username" value="${esc(draft.username)}" placeholder="username"></div>
                        <div class="rpm-field"><label>القسم / الوظيفة</label><select id="rpm-dept">${['إدارة عليا','محاسبة','مبيعات','مشتريات','مستودعات','كاشير مبيعات','أمين مخزن','مراجعة وتدقيق'].map(d => `<option value="${d}" ${(draft.department || 'مبيعات') === d ? 'selected' : ''}>${d}</option>`).join('')}</select></div>
                        <div class="rpm-field"><label>الجوال</label><input type="text" id="rpm-phone" value="${esc(draft.phone)}" placeholder="09xxxxxxxx"></div>
                        <div class="rpm-field"><label>الاسم اللاتيني</label><input type="text" id="rpm-latin" value="${esc(draft.latinName)}" placeholder="English Name"></div>
                        <div class="rpm-field"><label>البريد الإلكتروني</label><input type="email" id="rpm-email" value="${esc(draft.email)}" placeholder="user@company.com"></div>
                        <div class="rpm-field"><label>🔑 كلمة المرور السريعة</label><input type="password" id="rpm-password-quick" placeholder="${isNewMode ? 'أدخل كلمة المرور...' : 'اتركه فارغاً للإبقاء'}" oninput="if(window._rpmSetQuickPass)window._rpmSetQuickPass(this.value)"></div>
                    </div>
                    <div class="rpm-presets-bar">
                        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                            <strong style="font-size:0.84rem;">⚡ قوالب الحوكمة الذكية:</strong>
                            <button type="button" class="rpm-preset-btn" onclick="window._rpmApplyPreset('cashier')">🛒 كاشير مبيعات</button>
                            <button type="button" class="rpm-preset-btn" onclick="window._rpmApplyPreset('warehouse')">📦 أمين مخزن</button>
                            <button type="button" class="rpm-preset-btn" onclick="window._rpmApplyPreset('accountant')">💼 محاسب مالي</button>
                            <button type="button" class="rpm-preset-btn" onclick="window._rpmApplyPreset('admin')">👑 مدير نظام شامل</button>
                        </div>
                        <input type="text" id="rpm-search-inp" value="${esc(searchQuery)}" oninput="window._rpmSearch(this.value)" placeholder="🔍 بحث في شاشات القسم..." style="padding:6px 12px !important;border-radius:9px !important;font-size:0.86rem !important;min-width:200px;">
                    </div>
                    <div class="rpm-tabs">
                        ${EXACT_TABS.map(t => `<button type="button" class="rpm-tab ${activeTab === t.id ? 'active' : ''}" onclick="window._rpmSwitchTab('${t.id}')">${t.label}</button>`).join('')}
                    </div>
                    <div class="rpm-grid-wrap">${bodyHtml}</div>
                </div>
            </div>
        </div>`;
        const sinp = document.getElementById('rpm-search-inp');
        if (sinp && searchQuery) { sinp.focus(); sinp.setSelectionRange(sinp.value.length, sinp.value.length); }
    }

    w._rpmGo = i => { syncDraftFromInputs(); loadUserAt(i); };
    w._rpmStep = d => { syncDraftFromInputs(); loadUserAt(curIdx + d); };
    w._rpmSwitchTab = id => { syncDraftFromInputs(); activeTab = id; searchQuery = ''; render(); };
    w._rpmSearch = v => { syncDraftFromInputs(); searchQuery = v || ''; render(); };
    w._rpmApplyPreset = k => applyRolePreset(k);
    w._rpmToggleAdmin = chk => { syncDraftFromInputs(); draft.userType = chk ? 'admin' : 'user'; draft.securityLevel = chk ? 10 : 3; render(); };
    w._rpmSetQuickPass = val => { if (draft && val) draft.password = val; };
    w._rpmNew = () => { isNewMode = true; draft = makeEmptyUser(); render(); setTimeout(() => document.getElementById('rpm-fullname')?.focus(), 50); };
    w._rpmToggleCell = (rIdx, col) => { syncDraftFromInputs(); const { rows } = getFilteredRows(); if (!rows[rIdx]) return; setCellVal(rows[rIdx], col, !getCellVal(rows[rIdx], col)); render(); };
    w._rpmToggleRow = rIdx => { syncDraftFromInputs(); const { tabObj, rows } = getFilteredRows(); if (!tabObj || !rows[rIdx]) return; const anyOff = tabObj.cols.some(c => !getCellVal(rows[rIdx], c)); tabObj.cols.forEach(c => setCellVal(rows[rIdx], c, anyOff)); render(); };
    w._rpmToggleCol = col => { syncDraftFromInputs(); const { rows } = getFilteredRows(); const anyOff = rows.some(r => !getCellVal(r, col)); rows.forEach(r => setCellVal(r, col, anyOff)); render(); };
    w._rpmSelectAll = val => { syncDraftFromInputs(); const { tabObj, rows } = getFilteredRows(); if (!tabObj) return; rows.forEach(r => tabObj.cols.forEach(c => setCellVal(r, c, val))); render(); };
    w._rpmSetPass = () => { const p = prompt('أدخل كلمة المرور الجديدة لهذا المستخدم:'); if (p && p.trim()) { syncDraftFromInputs(); draft.password = p.trim(); if (typeof w.showToast === 'function') w.showToast('🔑 تم تعيين كلمة المرور — اضغط «حفظ» للاعتماد', 'info'); } };
    w._rpmCopyFrom = () => {
        const users = getUsersArr();
        if (!users.length) return;
        const pick = prompt('أدخل رقم الموظف الذي تريد نسخ صلاحياته:\n' + users.map((u, i) => `${i + 1}. ${u.fullName || u.username}`).join('\n'));
        const idx = (parseInt(pick, 10) || 0) - 1;
        if (idx < 0 || !users[idx]) return;
        syncDraftFromInputs();
        const src = cloneUser(users[idx]);
        ['allowedScreens','allowedRoutes','screenButtons','routeActions','allowedReports','dashboardPermissions','postingPermissions','masterDataPermissions','dataMasking','warehouseMatrix'].forEach(k => { draft[k] = src[k]; });
        render();
        if (typeof w.showToast === 'function') w.showToast('📋 تم نسخ صلاحيات ' + (src.fullName || src.username) + ' بنجاح', 'success');
    };
    w._rpmSave = () => {
        syncDraftFromInputs();
        const qpw = document.getElementById('rpm-password-quick')?.value?.trim();
        if (qpw) draft.password = qpw;
        if (!draft.fullName || !draft.username) { alert('يرجى إدخال الاسم الكامل واسم الدخول أولاً'); return; }
        const users = getUsersArr();
        if (isNewMode || !draft.id) {
            if (!draft.password) { alert('يرجى إدخال كلمة مرور للمستخدم الجديد'); return; }
            if (users.some(u => u.username === draft.username)) { alert('اسم الدخول مستخدم بالفعل لموظف آخر'); return; }
            draft.id = 'u_' + Date.now();
            draft.createdAt = new Date().toISOString();
            users.push(cloneUser(draft));
            curIdx = users.length - 1;
            isNewMode = false;
        } else {
            const idx = users.findIndex(u => u.id === draft.id);
            if (idx >= 0) users[idx] = cloneUser(draft);
            else { users.push(cloneUser(draft)); curIdx = users.length - 1; }
        }
        persistUsersList(users);
        if (typeof w.showToast === 'function') w.showToast('✅ تم حفظ بيانات وصلاحيات «' + draft.fullName + '» بنجاح!', 'success');
        else alert('✅ تم الحفظ بنجاح!');
        render();
    };
    w._rpmDelete = () => {
        const users = getUsersArr();
        if (isNewMode || !draft || !draft.id) return;
        if (!confirm('هل أنت متأكد من حذف المستخدم «' + (draft.fullName || draft.username) + '»؟')) return;
        const next = users.filter(u => u.id !== draft.id);
        persistUsersList(next);
        loadUserAt(Math.max(0, curIdx - 1));
    };

    function boot() {
        if (!document.getElementById('rpm-resort-permissions-root')) return;
        setTimeout(() => loadUserAt(0), 180);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
    else boot();
})(window);
