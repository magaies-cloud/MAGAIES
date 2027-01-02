/**
 * ═══════════════════════════════════════════════════════════════════════════
 * 🌟 MAGAIEES COMPACT SIDEBAR SHORTCUTS FLYOUT ENGINE (Theme-Adaptive v4)
 * قائمة الاختصارات الجانبية المهذبة والمتكيفة مع جميع سمات النظام السبعة
 * ═══════════════════════════════════════════════════════════════════════════
 */
(function () {
    'use strict';

    if (window.__MagaieesPanoramicSidebarLoaded) return;
    window.__MagaieesPanoramicSidebarLoaded = true;

    // ── Master Configuration of Compact Sub-Menus for Every Sidebar Item ──
    const PANORAMIC_MENUS = {
        'magaiees_unified_dashboard.php': {
            title: 'لوحة التحكم',
            icon: '🎛️',
            accent: '#22d3ee',
            accentRgb: '34, 211, 238',
            items: [
                {
                    title: 'لوحة التحكم التنفيذية الشاملة',
                    icon: '🎛️',
                    color: '#22d3ee',
                    rgb: '34, 211, 238',
                    href: 'magaiees_unified_dashboard.php'
                },
                {
                    title: 'الحارس والمستشار الذكي الشامل 360°',
                    icon: '🛡️',
                    color: '#38bdf8',
                    rgb: '56, 189, 248',
                    href: 'ai_advisor.php'
                },
                {
                    title: 'التنبؤ المالي الذكي (AI)',
                    icon: '🔮',
                    color: '#c084fc',
                    rgb: '192, 132, 252',
                    href: 'sales_forecasting.php'
                },
                {
                    title: 'إدارة المهام والأعمال التنفيذية 360°',
                    icon: '💼',
                    color: '#fbbf24',
                    rgb: '251, 191, 36',
                    href: 'jobs.php'
                },
                {
                    title: 'سجل الرقابة والتدقيق الجنائي 360°',
                    icon: '🕵️‍♂️',
                    color: '#f87171',
                    rgb: '248, 113, 113',
                    href: 'audit-log.php'
                },
                {
                    title: 'بورصة ومحول سعر الصرف والعملات',
                    icon: '💱',
                    color: '#34d399',
                    rgb: '52, 211, 153',
                    href: 'magaiees_unified_dashboard.php?modal=fx',
                    samePageAction: () => { if (typeof window.openDashboardFXModal === 'function') window.openDashboardFXModal(); }
                }
            ]
        },

        'direct-sales.php': {
            title: 'المبيعات',
            icon: '🛒',
            accent: '#34d399',
            accentRgb: '52, 211, 153',
            items: [
                {
                    title: 'فاتورة مبيعات',
                    icon: '➕',
                    color: '#38bdf8',
                    rgb: '56, 189, 248',
                    href: 'direct-sales.php?action=new',
                    samePageAction: () => { if (typeof window.openInvoiceEditor === 'function') window.openInvoiceEditor('pending_delivery'); }
                },
                {
                    title: 'تسليم وتقسيم مبيعات',
                    icon: '📤',
                    color: '#10b981',
                    rgb: '16, 185, 129',
                    href: 'smart-logistics.php?mode=sales'
                },
                {
                    title: 'فاتورة مبدئية',
                    icon: '📋',
                    color: '#c084fc',
                    rgb: '192, 132, 252',
                    href: 'direct-sales.php?action=preliminary',
                    samePageAction: () => { if (typeof window.openInvoiceEditor === 'function') window.openInvoiceEditor('preliminary'); }
                },
                {
                    title: 'مرتجع المبيعات واسترداد البضائع',
                    icon: '↩️',
                    color: '#f43f5e',
                    rgb: '244, 63, 94',
                    href: 'sales-invoice.php'
                },
                {
                    title: 'حجوزات المبيعات',
                    icon: '🔖',
                    color: '#a78bfa',
                    rgb: '167, 139, 250',
                    href: 'reserved-sales.php'
                }
            ]
        },

        'purchase.php': {
            title: 'المشتريات',
            icon: '🛍️',
            accent: '#fb923c',
            accentRgb: '251, 146, 60',
            items: [
                {
                    title: 'فاتورة مشتريات',
                    icon: '💵',
                    color: '#fbbf24',
                    rgb: '251, 191, 36',
                    href: 'purchase.php?action=direct',
                    samePageAction: () => { if (typeof window.openPurchaseEditor === 'function') window.openPurchaseEditor('direct'); }
                },
                {
                    title: 'استلام المشتريات',
                    icon: '📥',
                    color: '#22d3ee',
                    rgb: '34, 211, 238',
                    href: 'smart-logistics.php?mode=purchases'
                },
                {
                    title: 'مرتجع المشتريات واسترداد البضائع',
                    icon: '↩️',
                    color: '#f43f5e',
                    rgb: '244, 63, 94',
                    href: 'purchase-return.php'
                },
                {
                    title: 'اعتمادية وموثوقية الموردين 360°',
                    icon: '🤝',
                    color: '#a855f7',
                    rgb: '168, 85, 247',
                    href: 'supplier_reliability.php'
                },
                {
                    title: 'فاتورة مبدئية',
                    icon: '📋',
                    color: '#c084fc',
                    rgb: '192, 132, 252',
                    href: 'purchase.php?action=proforma',
                    samePageAction: () => { if (typeof window.openPurchaseEditor === 'function') window.openPurchaseEditor('proforma'); }
                },
                {
                    title: 'مسح فاتورة مشتريات',
                    icon: '📷',
                    color: '#34d399',
                    rgb: '52, 211, 153',
                    href: 'purchase.php?action=ocr',
                    samePageAction: () => { if (typeof window.triggerInvoiceOCR === 'function') window.triggerInvoiceOCR(); }
                }
            ]
        },

        'vouchers-hub.php': {
            title: 'المعاملات المالية',
            icon: '💰',
            accent: '#fbbf24',
            accentRgb: '251, 191, 36',
            items: [
                {
                    title: 'حركة مالية',
                    icon: '💸',
                    color: '#f43f5e',
                    rgb: '244, 63, 94',
                    href: 'single-cash-payment.php'
                },
                {
                    title: 'حركة مالية مجمعة',
                    icon: '🧾',
                    color: '#fb923c',
                    rgb: '251, 146, 60',
                    href: 'multi-cash-payment.php'
                },
                {
                    title: 'قيد يومية',
                    icon: '📝',
                    color: '#a855f7',
                    rgb: '168, 85, 247',
                    href: 'journal-voucher.php'
                },
                {
                    title: 'ترحيل الحسابات',
                    icon: '🔄',
                    color: '#38bdf8',
                    rgb: '56, 189, 248',
                    href: 'posting-accounts.php'
                },
                {
                    title: 'ترحيل الإشعارات',
                    icon: '📥',
                    color: '#10b981',
                    rgb: '16, 185, 129',
                    href: 'posting-accounts.php?open_platform=1',
                    samePageAction: () => {
                        if (window.InboundBankakManager && typeof window.InboundBankakManager.openDrawer === 'function') {
                            window.InboundBankakManager.openDrawer();
                            return true;
                        }
                        const ov = document.getElementById('inbound-bankak-drawer-overlay');
                        if (ov) {
                            if (ov.parentElement !== document.body) document.body.appendChild(ov);
                            ov.style.display = 'flex';
                            return true;
                        }
                        return false;
                    }
                },
                {
                    title: 'دورة الشيكات',
                    icon: '💳',
                    color: '#fbbf24',
                    rgb: '251, 191, 36',
                    href: 'checks-cycle.php'
                },
                {
                    title: 'مستشار AI للأموال والسيولة',
                    icon: '💰',
                    color: '#10b981',
                    rgb: '16, 185, 129',
                    href: 'ai_money_advisor.php'
                }
            ]
        },

        'inventory-report.php': {
            title: 'تقارير المخازن',
            icon: '📦',
            accent: '#a78bfa',
            accentRgb: '167, 139, 250',
            items: [
                {
                    title: 'سجل الأصناف',
                    icon: '📑',
                    color: '#0d9488',
                    rgb: '13, 148, 136',
                    href: 'item-register-report.php'
                },
                {
                    title: 'أرصدة الأصناف والمخازن',
                    icon: '📦',
                    color: '#eab308',
                    rgb: '234, 179, 8',
                    href: 'item-balances-report.php'
                },
                {
                    title: 'سجل الحركة الموحد',
                    icon: '📒',
                    color: '#0ea5e9',
                    rgb: '14, 165, 233',
                    href: 'stock-ledger.php'
                },
                {
                    title: 'حركات البضائع',
                    icon: '📦',
                    color: '#38bdf8',
                    rgb: '56, 189, 248',
                    href: 'inventory-movement.php'
                },
                {
                    title: 'حركة الأصناف',
                    icon: '🏷️',
                    color: '#34d399',
                    rgb: '52, 211, 153',
                    href: 'item-ledger.php'
                },
                {
                    title: 'حركة المخازن',
                    icon: '🏢',
                    color: '#fbbf24',
                    rgb: '251, 191, 36',
                    href: 'warehouse-ledger.php'
                },
                {
                    title: 'ملخص الحركات',
                    icon: '📊',
                    color: '#a78bfa',
                    rgb: '167, 139, 250',
                    href: 'inventory-summary.php'
                },
                {
                    title: 'التحليلات المرئية',
                    icon: '📈',
                    color: '#f472b6',
                    rgb: '244, 114, 182',
                    href: 'inventory-analytics.php'
                },
                {
                    title: 'الجرد الشامل',
                    icon: '🔍',
                    color: '#f87171',
                    rgb: '248, 113, 113',
                    href: 'inventory-stocktake.php'
                },
                { title: 'تسوية جردية', icon: '⚖️', color: '#fb923c', rgb: '251, 146, 60', href: 'inventory-adjustment.php' },
                { title: 'قائمة الأصناف الشاملة', icon: '📋', color: '#10b981', rgb: '16, 185, 129', href: 'commercial-reports-suite.php?rep=items_catalog' },
                { title: 'أرباح الأصناف وهوامشها', icon: '💰', color: '#fbbf24', rgb: '251, 191, 36', href: 'commercial-reports-suite.php?rep=items_profitability' },
                { title: 'الحركة التفصيلية للصنف', icon: '🔍', color: '#38bdf8', rgb: '56, 189, 248', href: 'commercial-reports-suite.php?rep=items_detailed_movement' },
                { title: 'الحركة التجارية للصنف', icon: '📊', color: '#34d399', rgb: '52, 211, 153', href: 'commercial-reports-suite.php?rep=items_commercial_movement' },
                { title: 'حركة الأصناف (تجميعي)', icon: '📦', color: '#a78bfa', rgb: '167, 139, 250', href: 'commercial-reports-suite.php?rep=items_summary_movement' },
                { title: 'جرد وتقييم المخزون الفعلي', icon: '⚖️', color: '#22d3ee', rgb: '34, 211, 238', href: 'inv_rep15_valuation.php' },
                { title: 'فروقات وعجز الجرد', icon: '📉', color: '#fb923c', rgb: '251, 146, 60', href: 'inv_rep17_shrinkage.php' },
                { title: 'جرد تاريخي للصلاحية', icon: '⏳', color: '#f87171', rgb: '248, 113, 113', href: 'commercial-reports-suite.php?rep=historical_expiry_inventory' },
                { title: 'حركة المراجع المرتبطة', icon: '🔗', color: '#c084fc', rgb: '192, 132, 252', href: 'commercial-reports-suite.php?rep=linked_references_audit' },
                { title: 'تقارير المخزن الذكية', icon: '🤖', color: '#22d3ee', rgb: '34, 211, 238', href: 'smart_inventory_report.php' },
                { title: 'سلسلة الإمداد العالمية (FEFO/FIFO/جرد)', icon: '🌐', color: '#10b981', rgb: '16, 185, 129', href: 'supply-chain-pro.php' },
                { title: 'مستشار AI للبضائع والمخازن', icon: '📦', color: '#34d399', rgb: '52, 211, 153', href: 'ai_goods_advisor.php' }
            ]
        },

        'analytics.php': {
            title: 'التقارير المالية والمحاسبية',
            icon: '📊',
            accent: '#fb923c',
            accentRgb: '251, 146, 60',
            items: [
                { title: 'دفتر الأستاذ العام', icon: '📓', color: '#fbbf24', rgb: '251, 191, 36', href: 'general-ledger.php' },
                { title: 'أرصدة الحسابات', icon: '🏦', color: '#10b981', rgb: '16, 185, 129', href: 'mainbalances-report.php' },
                { title: 'دفتر اليومية العامة', icon: '📒', color: '#a78bfa', rgb: '167, 139, 250', href: 'journal.php' },
                { title: 'شجرة الحسابات الموحدة', icon: '🌳', color: '#14b8a6', rgb: '20, 184, 166', href: 'master-data.php?tab=accounts' },
                { title: 'سجل الذمم الموحد (عملاء/موردين)', icon: '👥', color: '#0ea5e9', rgb: '14, 165, 233', href: 'ar-ap-ledger.php' },
                { title: 'سجل النقدية والبنوك والشيكات', icon: '🏦', color: '#10b981', rgb: '16, 185, 129', href: 'treasury-ledger.php' },
                { title: 'ميزان المراجعة العام', icon: '⚖️', color: '#34d399', rgb: '52, 211, 153', href: 'trial-balance.php' },
                { title: 'الميزانية العمومية', icon: '🏛️', color: '#10b981', rgb: '16, 185, 129', href: 'balance-sheet.php' },
                { title: 'قائمة الدخل والأرباح', icon: '📈', color: '#38bdf8', rgb: '56, 189, 248', href: 'pl-statement.php' },
                { title: 'قائمة الدخل التشغيلي', icon: '⚡', color: '#22d3ee', rgb: '34, 211, 238', href: 'balance-sheet.php?tab=operating_stats' },
                { title: 'التدفقات النقدية والتنبؤ', icon: '💸', color: '#10b981', rgb: '16, 185, 129', href: 'cashflow_modern.php' },
                { title: 'تقرير مركز الكلفة', icon: '🎯', color: '#fbbf24', rgb: '251, 191, 36', href: 'balance-sheet.php?tab=cost_centers' },
                { title: 'أعمار الديون وسقوف الائتمان', icon: '⏳', color: '#ef4444', rgb: '239, 68, 68', href: 'aging-report.php' },
                { title: 'أرصدة العملاء', icon: '💳', color: '#38bdf8', rgb: '56, 189, 248', href: 'commercial-reports-suite.php?rep=customers_balances' },
                { title: 'أرصدة الموردين', icon: '🏦', color: '#fb923c', rgb: '251, 146, 60', href: 'commercial-reports-suite.php?rep=suppliers_balances' },
                { title: 'تسديدات وأقساط العملاء', icon: '💵', color: '#10b981', rgb: '16, 185, 129', href: 'commercial-reports-suite.php?rep=customers_payments' },
                { title: 'تسديدات وأقساط الموردين', icon: '💸', color: '#fbbf24', rgb: '251, 191, 36', href: 'commercial-reports-suite.php?rep=suppliers_payments' },
                { title: 'الحركة التجارية للمبيعات', icon: '🛒', color: '#34d399', rgb: '52, 211, 153', href: 'commercial-reports-suite.php?rep=sales_commercial_movement' },
                { title: 'الحركة التجارية للمشتريات', icon: '🚚', color: '#fb923c', rgb: '251, 146, 60', href: 'commercial-reports-suite.php?rep=purchases_commercial_movement' },
                { title: 'التقارير التوزيعية والربحية', icon: '📊', color: '#c084fc', rgb: '192, 139, 252', href: 'distributive-reports.php?type=income' },
                { title: 'مولد التقارير الحر', icon: '🛠️', color: '#a855f7', rgb: '168, 85, 247', href: 'distributive-reports.php?type=generator' },
                { title: 'التحليل البصري الشامل', icon: '📊', color: '#ec4899', rgb: '236, 72, 153', href: 'visual-analytics.php' },
                { title: 'رادار المخاطر وتمركز الائتمان', icon: '🛡️', color: '#f43f5e', rgb: '244, 63, 94', href: 'credit_concentration.php' },
                { title: 'بوابة القوائم الختامية والزكاة', icon: '🚀', color: '#60a5fa', rgb: '96, 165, 250', href: 'financial-reports.php' },
                { title: 'مركز الحوكمة والإقفال والمطابقة البنكية', icon: '🔒', color: '#0ea5e9', rgb: '14, 165, 233', href: 'governance-center.php' }
            ]
        },
        'system-options-hub.php': {
            title: 'خيارات النظام — المنظومات الذكية (مرتبطة بصلاحيات SaaS)',
            icon: '🧩',
            accent: '#10b981',
            accentRgb: '16, 185, 129',
            items: [
                { title: 'مخزني والمندوب (10×1)', icon: '📦', color: '#8b5cf6', rgb: '139, 92, 246', href: 'mobile-makhzani.php', saasKey: 'mobile_makhzani' },
                { title: 'المخزن المتحرك (الشاحنة)', icon: '🚚', color: '#38bdf8', rgb: '56, 189, 248', href: 'mobile-vansales.php', saasKey: 'mobile_vansales' },
                { title: 'الدرع الذكي للمشتريات (10×1)', icon: '🛡️', color: '#f97316', rgb: '249, 115, 22', href: 'mobile-procurement.php', saasKey: 'mobile_procurement' },
                { title: 'درع التسعير الذكي (10×1)', icon: '⚡', color: '#facc15', rgb: '250, 204, 21', href: 'mobile-pricing.php', saasKey: 'mobile_pricing' },
                { title: 'أسطولي الذكي (الأسطول والوقود)', icon: '🚛', color: '#22c55e', rgb: '34, 197, 94', href: 'mobile-fleet.php', saasKey: 'mobile_fleet' },
                { title: 'درع الشيكات والكمبيالات (12×1)', icon: '🏦', color: '#0ea5e9', rgb: '14, 165, 233', href: 'mobile-pdc.php', saasKey: 'mobile_pdc' },
                { title: 'ميزان الشراكات والحاويات (15×1)', icon: '⚖️', color: '#a855f7', rgb: '168, 85, 247', href: 'mobile-jv.php', saasKey: 'mobile_jv' },
                { title: 'أجور العمال (المقاولات والورش)', icon: '👷', color: '#f59e0b', rgb: '245, 158, 11', href: 'mobile-labor.php', saasKey: 'mobile_labor' },
                { title: 'مشاريعي (تكاليف المقاولات)', icon: '🏗️', color: '#fb923c', rgb: '251, 146, 60', href: 'mobile-projects.php', saasKey: 'mobile_projects' },
                { title: 'مصنعي (التصنيع والتقطيع 15×1)', icon: '🏭', color: '#ec4899', rgb: '236, 72, 153', href: 'mobile-mfg.php', saasKey: 'mobile_mfg' },
                { title: 'إيجاراتي (الأملاك والمعدات)', icon: '🔑', color: '#14b8a6', rgb: '20, 184, 166', href: 'mobile-rentals.php', saasKey: 'mobile_rentals' },
                { title: 'زكاتي (الزكاة وتطهير الأموال)', icon: '🕌', color: '#10b981', rgb: '16, 185, 129', href: 'mobile-zakat.php', saasKey: 'mobile_zakat' },
                { title: 'مواعيدي (الحوكمة الزمنية والوثائق)', icon: '🗓️', color: '#6366f1', rgb: '99, 102, 241', href: 'mobile-schedule.php', saasKey: 'mobile_schedule' },
                { title: 'عملائي (العلاقات والمنقطعين)', icon: '🤝', color: '#f97316', rgb: '249, 115, 22', href: 'mobile-crm.php', saasKey: 'mobile_crm' },
                { title: 'حجوزاتي (العيادات والمغاسل 20×1)', icon: '📅', color: '#06b6d4', rgb: '6, 182, 212', href: 'mobile-bookings.php', saasKey: 'mobile_bookings' },
                { title: 'كاشير POS السريع', icon: '🛒', color: '#34d399', rgb: '52, 211, 153', href: 'mobile-cashier.php', saasKey: 'mobile_cashier' },
                { title: 'تأكيد (إشعارات التحويلات)', icon: '✓', color: '#22d3ee', rgb: '34, 211, 238', href: 'mobile-takeed.php', saasKey: 'mobile_takeed' },
                { title: 'مصروفي (الموازنات والمصاريف)', icon: '💸', color: '#f472b6', rgb: '244, 114, 182', href: 'mobile-masroofy.php', saasKey: 'mobile_masroofy' },
                { title: 'سيولتي (السيولة الذكية)', icon: '🌊', color: '#38bdf8', rgb: '56, 189, 248', href: 'mobile-siyolaty.php', saasKey: 'mobile_siyolaty' },
                { title: 'غرفة الحوكمة الذرية SHA-256', icon: '🛡️', color: '#fbbf24', rgb: '251, 191, 36', href: 'mobile-governance-center.php', saasKey: 'mobile_governance' },
                { title: 'مجلس البروفيسور للقرار 365° (تحليل السوق 5D)', icon: '👑', color: '#38bdf8', rgb: '56, 189, 248', href: 'executive-council.php', saasKey: 'mobile_governance' }
            ]
        },
        'master-data.php': {
            title: 'البيانات الأساسية',
            icon: '🏛️',
            accent: '#f472b6',
            accentRgb: '244, 114, 182',
            items: [
                {
                    title: 'الخزن والنقدية',
                    icon: '🏦',
                    color: '#34d399',
                    rgb: '52, 211, 153',
                    href: 'master-data.php?tab=safes',
                    samePageTab: 'tab-safes'
                },
                {
                    title: 'البنوك والمحافظ',
                    icon: '🏛️',
                    color: '#60a5fa',
                    rgb: '96, 165, 250',
                    href: 'master-data.php?tab=banks',
                    samePageTab: 'tab-banks'
                },
                {
                    title: 'العملاء',
                    icon: '👥',
                    color: '#38bdf8',
                    rgb: '56, 189, 248',
                    href: 'master-data.php?tab=customers',
                    samePageTab: 'tab-customers'
                },
                {
                    title: 'الموردين',
                    icon: '🤝',
                    color: '#fbbf24',
                    rgb: '251, 191, 36',
                    href: 'master-data.php?tab=suppliers',
                    samePageTab: 'tab-suppliers'
                },
                {
                    title: 'المخازن والمستودعات',
                    icon: '🏢',
                    color: '#a78bfa',
                    rgb: '167, 139, 250',
                    href: 'master-data.php?tab=warehouses',
                    samePageTab: 'tab-warehouses'
                },
                {
                    title: 'الأصناف والمنتجات',
                    icon: '📦',
                    color: '#f472b6',
                    rgb: '244, 114, 182',
                    href: 'master-data.php?tab=items',
                    samePageTab: 'tab-items'
                },
                {
                    title: 'الموظفين',
                    icon: '👨‍💼',
                    color: '#22d3ee',
                    rgb: '34, 211, 238',
                    href: 'master-data.php?tab=employees',
                    samePageTab: 'tab-employees'
                },
                {
                    title: 'شجرة الحسابات',
                    icon: '🌳',
                    color: '#14b8a6',
                    rgb: '20, 184, 166',
                    href: 'master-data.php?tab=accounts',
                    samePageTab: 'tab-accounts'
                },
                {
                    title: 'مركز التكلفة',
                    icon: '🎯',
                    color: '#fb923c',
                    rgb: '251, 146, 60',
                    href: 'master-data.php?tab=costcenters',
                    samePageTab: 'tab-costcenters'
                }
            ]
        },

        'alarm.php': {
            title: 'التنبيهات',
            icon: '🔔',
            accent: '#f87171',
            accentRgb: '248, 113, 113',
            items: [
                {
                    title: 'الإنذارات الحية النشطة',
                    icon: '🚨',
                    color: '#f87171',
                    rgb: '248, 113, 113',
                    href: 'alarm.php?pillar=LIVE',
                    samePageAction: () => { if (typeof window.filterAlarmPillarByCode === 'function') return window.filterAlarmPillarByCode('LIVE'); return false; }
                },
                {
                    title: 'مصفوفة التنبيهات (88 قاعدة)',
                    icon: '🔔',
                    color: '#fbbf24',
                    rgb: '251, 191, 36',
                    href: 'alarm.php?pillar=ALL',
                    samePageAction: () => { if (typeof window.filterAlarmPillarByCode === 'function') return window.filterAlarmPillarByCode('ALL'); return false; }
                },
                {
                    title: 'تنبيهات المبيعات والأسعار',
                    icon: '🛒',
                    color: '#22d3ee',
                    rgb: '34, 211, 238',
                    href: 'alarm.php?pillar=SALES',
                    samePageAction: () => { if (typeof window.filterAlarmPillarByCode === 'function') return window.filterAlarmPillarByCode('SALES'); return false; }
                },
                {
                    title: 'تنبيهات المخازن والرواكد',
                    icon: '📦',
                    color: '#a78bfa',
                    rgb: '167, 139, 250',
                    href: 'alarm.php?pillar=INVENTORY',
                    samePageAction: () => { if (typeof window.filterAlarmPillarByCode === 'function') return window.filterAlarmPillarByCode('INVENTORY'); return false; }
                },
                {
                    title: 'تنبيهات الخزينة والسيولة',
                    icon: '💰',
                    color: '#34d399',
                    rgb: '52, 211, 153',
                    href: 'alarm.php?pillar=FINANCE',
                    samePageAction: () => { if (typeof window.filterAlarmPillarByCode === 'function') return window.filterAlarmPillarByCode('FINANCE'); return false; }
                },
                {
                    title: 'تنبيهات المشتريات والمطابقة',
                    icon: '🚛',
                    color: '#fb923c',
                    rgb: '251, 146, 60',
                    href: 'alarm.php?pillar=PURCHASE',
                    samePageAction: () => { if (typeof window.filterAlarmPillarByCode === 'function') return window.filterAlarmPillarByCode('PURCHASE'); return false; }
                },
                {
                    title: 'تنبيهات ائتمان العملاء',
                    icon: '👥',
                    color: '#38bdf8',
                    rgb: '56, 189, 248',
                    href: 'alarm.php?pillar=CREDIT',
                    samePageAction: () => { if (typeof window.filterAlarmPillarByCode === 'function') return window.filterAlarmPillarByCode('CREDIT'); return false; }
                },
                {
                    title: 'تنبيهات الأمان والرقابة',
                    icon: '🛡️',
                    color: '#f472b6',
                    rgb: '244, 114, 182',
                    href: 'alarm.php?pillar=SECURITY',
                    samePageAction: () => { if (typeof window.filterAlarmPillarByCode === 'function') return window.filterAlarmPillarByCode('SECURITY'); return false; }
                },
                {
                    title: 'التنبؤ بالمخاطر والذكاء الاصطناعي',
                    icon: '🤖',
                    color: '#c084fc',
                    rgb: '192, 132, 252',
                    href: 'alarm.php?pillar=AI',
                    samePageAction: () => { if (typeof window.openAlarmAIPredictiveCenter === 'function') { window.openAlarmAIPredictiveCenter(); return true; } return false; }
                }
            ]
        },

        'engineering_tools.php': {
            title: 'أدوات مساعدة',
            icon: '🤖',
            accent: '#ec4899',
            accentRgb: '236, 72, 153',
            items: [
                {
                    title: 'تشغيل / إظهار شريط بورصة السيطرة الحي',
                    icon: '📈',
                    color: '#10b981',
                    rgb: '16, 185, 129',
                    href: '#toggle-bourse',
                    samePageAction: () => {
                        if (typeof window.openMagaieesBourseQuickMenu === 'function') {
                            window.openMagaieesBourseQuickMenu();
                            return true;
                        }
                        if (typeof window.toggleMagaieesBourseGlobal === 'function') {
                            window.toggleMagaieesBourseGlobal();
                            return true;
                        }
                        return false;
                    }
                },
                {
                    title: 'بورصة السيطرة (العامة والداخلية — التحكم)',
                    icon: '🏛️',
                    color: '#38bdf8',
                    rgb: '56, 189, 248',
                    href: 'bourse-control.php'
                },
                {
                    title: 'المساعد الذكي التفاعلي',
                    icon: '🤖',
                    color: '#34d399',
                    rgb: '52, 211, 153',
                    href: 'engineering_tools.php?action=chatbot',
                    samePageAction: () => {
                        const chatToggle = document.getElementById('chatbot-toggle-btn') || document.querySelector('.chatbot-fab, #ai-assistant-btn, [onclick*="toggleChatbot"]');
                        if (chatToggle) { chatToggle.click(); return true; }
                        return false;
                    }
                },
                {
                    title: 'استوديو القرآن الكريم MP3',
                    icon: '🎧',
                    color: '#06b6d4',
                    rgb: '6, 182, 212',
                    href: 'engineering_tools.php?tab=quran_mp3',
                    samePageAction: () => {
                        if (typeof window.openQuranMp3Studio === 'function') { window.openQuranMp3Studio(); return true; }
                        return false;
                    }
                },
                {
                    title: 'البث الحي للقنوات والإذاعات',
                    icon: '📺',
                    color: '#fbbf24',
                    rgb: '251, 191, 36',
                    href: 'engineering_tools.php?tab=tv_makkah',
                    samePageAction: () => {
                        if (typeof window.switchSuite === 'function') { window.switchSuite('tv_makkah', null); return true; }
                        return false;
                    }
                },
                {
                    title: 'الدعم النفسي والذهني والترفيهي',
                    icon: '🧠',
                    color: '#c084fc',
                    rgb: '192, 132, 252',
                    href: 'engineering_tools.php?tab=wellness',
                    samePageAction: () => {
                        if (typeof window.switchSuite === 'function') { window.switchSuite('wellness', document.getElementById('tab-pill-wellness')); return true; }
                        return false;
                    }
                },
                {
                    title: 'حاسبة الميراث والزكاة',
                    icon: '⚖️',
                    color: '#38bdf8',
                    rgb: '56, 189, 248',
                    href: 'engineering_tools.php?tab=inheritance',
                    samePageAction: () => {
                        if (typeof window.switchSuite === 'function') { window.switchSuite('inheritance', null); return true; }
                        return false;
                    }
                },
                {
                    title: 'الموسوعة الفقهية والفتاوى',
                    icon: '📜',
                    color: '#a78bfa',
                    rgb: '167, 139, 250',
                    href: 'engineering_tools.php?tab=fiqh',
                    samePageAction: () => {
                        if (typeof window.switchSuite === 'function') { window.switchSuite('fiqh', null); return true; }
                        return false;
                    }
                },
                {
                    title: 'الأدوات الهندسية والحاسبات',
                    icon: '🧰',
                    color: '#f472b6',
                    rgb: '244, 114, 182',
                    href: 'engineering_tools.php',
                    samePageAction: () => {
                        if (typeof window.switchSuite === 'function') { window.switchSuite('steel', null); return true; }
                        return false;
                    }
                }
            ]
        },

        'settings.php': {
            title: 'الإعدادات',
            icon: '⚙️',
            accent: '#a3e635',
            accentRgb: '163, 230, 53',
            items: [
                {
                    title: 'إعدادات النظام العامة',
                    icon: '⚙️',
                    color: '#a3e635',
                    rgb: '163, 230, 53',
                    href: 'settings.php'
                },
                {
                    title: 'الخطوط وحجم العرض',
                    icon: '🔤',
                    color: '#38bdf8',
                    rgb: '56, 189, 248',
                    href: 'settings.php?tab=fonts',
                    samePageAction: () => {
                        if (typeof window.switchTab === 'function' && document.getElementById('tab-fonts')) {
                            window.switchTab('fonts');
                            return true;
                        }
                        return false;
                    }
                },
                {
                    title: 'إدارة الفروع والتقارير المجمعة',
                    icon: '🏛️',
                    color: '#fbbf24',
                    rgb: '251, 191, 36',
                    href: 'branch-management.php'
                },
                {
                    title: 'المستخدمون والصلاحيات',
                    icon: '🔐',
                    color: '#fbbf24',
                    rgb: '251, 191, 36',
                    href: 'users-roles.php'
                },
                {
                    title: 'السمات السبعة المعتمدة',
                    icon: '🎨',
                    color: '#f472b6',
                    rgb: '244, 114, 182',
                    href: 'settings.php?action=themes',
                    samePageAction: () => {
                        if (typeof window.openMaster7ThemesModal === 'function') {
                            window.openMaster7ThemesModal();
                            return true;
                        }
                        return false;
                    }
                },
                {
                    title: 'النسخ الاحتياطي والاستعادة',
                    icon: '💾',
                    color: '#38bdf8',
                    rgb: '56, 189, 248',
                    href: 'backup.php'
                },
                {
                    title: 'سجل الرقابة والتدقيق وتتبع العمليات',
                    icon: '🛡️',
                    color: '#34d399',
                    rgb: '52, 211, 153',
                    href: 'audit-log.php'
                },
                {
                    title: 'تصميم وطباعة الباركود',
                    icon: '🖨️',
                    color: '#c084fc',
                    rgb: '192, 132, 252',
                    href: 'barcode-printer.php'
                }
            ]
        }
    };

    // Alias dashboard-pro.php to unified dashboard
    PANORAMIC_MENUS['dashboard-pro.php'] = PANORAMIC_MENUS['magaiees_unified_dashboard.php'];

    // ── Inject Compact, Theme-Adaptive CSS ──
    function injectPanoramicStyles() {
        if (document.getElementById('magaiees-panoramic-sidebar-css')) return;
        const style = document.createElement('style');
        style.id = 'magaiees-panoramic-sidebar-css';
        style.textContent = `
            /* ── Rock-Solid Sidebar & Zero Oscillation (Unified 240px Width) ── */
            :root { --sb-expanded: 240px !important; }
            .global-sidebar {
                z-index: 2147483630 !important;
                backdrop-filter: none !important;
                -webkit-backdrop-filter: none !important;
                box-shadow: -3px 0 14px rgba(0, 0, 0, 0.35) !important;
                transition: width 0.24s cubic-bezier(0.22, 1, 0.36, 1) !important;
            }
            body.sidebar-open .global-sidebar,
            .global-sidebar.panoramic-flyout-open {
                width: 240px !important;
                border-left-color: rgba(56, 189, 248, 0.55) !important;
            }
            .global-sidebar .sidebar-logo-text,
            .global-sidebar .sidebar-text {
                transition: opacity 0.2s cubic-bezier(0.22, 1, 0.36, 1), max-width 0.24s cubic-bezier(0.22, 1, 0.36, 1) !important;
            }
            body.sidebar-open .global-sidebar .sidebar-logo-text,
            body.sidebar-open .global-sidebar .sidebar-text,
            .global-sidebar.panoramic-flyout-open .sidebar-logo-text,
            .global-sidebar.panoramic-flyout-open .sidebar-text {
                max-width: 180px !important;
                opacity: 1 !important;
            }

            /* ── Full Theme Adaptation for Sidebar & Flyout Across All 7 Themes ── */
            html[data-theme] .global-sidebar {
                background: var(--bg-secondary, var(--bg-color, #0f172a)) !important;
                border-left: 1.5px solid var(--border, rgba(255, 255, 255, 0.12)) !important;
            }
            html[data-theme="warm_cream"] .global-sidebar,
            html[data-theme="warm-alabaster"] .global-sidebar,
            html[data-theme="beige"] .global-sidebar {
                background: #fbf7ee !important;
                border-left: 2px solid #d6c7b2 !important;
                box-shadow: -4px 0 22px rgba(28, 25, 23, 0.08) !important;
            }
            html[data-theme="ultra_white"] .global-sidebar,
            html[data-theme="white"] .global-sidebar {
                background: #ffffff !important;
                border-left: 2px solid #cbd5e1 !important;
                box-shadow: -4px 0 22px rgba(15, 23, 42, 0.06) !important;
            }
            html[data-theme="exec_gray"] .global-sidebar {
                background: #f1f5f9 !important;
                border-left: 2px solid #cbd5e1 !important;
            }

            /* ── Sidebar Item Hover & Active Enhancement ── */
            .global-sidebar .sidebar-item {
                position: relative;
                transition: background 0.22s ease, color 0.22s ease !important;
            }
            .global-sidebar .sidebar-item.panoramic-hovered {
                background: linear-gradient(90deg, rgba(var(--sb-hover-rgb, 56, 189, 248), 0.18) 0%, rgba(var(--sb-hover-rgb, 56, 189, 248), 0.05) 100%) !important;
                color: var(--text-primary, #ffffff) !important;
            }
            .global-sidebar .sidebar-item.panoramic-hovered::after {
                content: '';
                position: absolute;
                left: 0;
                top: 16%;
                height: 68%;
                width: 3.5px;
                border-radius: 0 5px 5px 0;
                background: var(--sb-hover-color, #38bdf8);
            }
            .global-sidebar .sidebar-item .sb-panoramic-chevron {
                position: absolute;
                left: 14px;
                top: 50%;
                transform: translateY(-50%) translateX(6px);
                font-size: 11px;
                color: var(--text-muted, rgba(255, 255, 255, 0.65));
                opacity: 0;
                transition: all 0.25s ease;
                pointer-events: none;
            }
            body.sidebar-open .global-sidebar .sidebar-item .sb-panoramic-chevron,
            .global-sidebar.panoramic-flyout-open .sidebar-item .sb-panoramic-chevron {
                opacity: 0.7;
                transform: translateY(-50%) translateX(0);
            }
            .global-sidebar .sidebar-item.panoramic-hovered .sb-panoramic-chevron {
                opacity: 1 !important;
                color: var(--sb-hover-color, #38bdf8) !important;
                transform: translateY(-50%) translateX(-4px) scale(1.15) !important;
            }

            /* ═══════════════════════════════════════════════════════════════════
               🌟 COMPACT THEME-AWARE SHORTCUTS FLYOUT CONTAINER
               ═══════════════════════════════════════════════════════════════════ */
            #magaiees-panoramic-flyout {
                position: fixed;
                right: 244px;
                top: 18px;
                width: max-content !important;
                min-width: 215px !important;
                max-width: min(310px, calc(100vw - 256px)) !important;
                z-index: 2147483635 !important;
                direction: rtl;
                font-family: 'Tajawal', 'Cairo', sans-serif;
                border-radius: 16px;
                padding: 10px 12px;
                box-sizing: border-box;
                background: var(--bg-color, #0f172a) !important;
                border: 1.5px solid var(--pf-accent, #38bdf8) !important;
                border-right: 4px solid var(--pf-accent, #38bdf8) !important;
                box-shadow: -8px 10px 26px rgba(0, 0, 0, 0.32) !important;
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                will-change: top, opacity;
                contain: layout style;
                transition: opacity 0.05s linear;
            }

            /* Dynamic Light Theme Surfaces — Adapts to Active Light Tone with Darker Sculpted Borders */
            html.light-theme #magaiees-panoramic-flyout,
            html[data-theme="warm_cream"] #magaiees-panoramic-flyout,
            html[data-theme="warm-alabaster"] #magaiees-panoramic-flyout,
            html[data-theme="beige"] #magaiees-panoramic-flyout,
            html[data-theme="ultra_white"] #magaiees-panoramic-flyout,
            html[data-theme="white"] #magaiees-panoramic-flyout,
            html[data-theme="exec_gray"] #magaiees-panoramic-flyout {
                background: linear-gradient(160deg, var(--lt-canvas-1, #dfd0b4) 0%, var(--lt-canvas-2, #d2be9a) 100%) !important;
                border: 3px solid var(--lt-border, #5c2808) !important;
                border-right: 5px solid var(--lt-border, #5c2808) !important;
                box-shadow: -10px 14px 32px rgba(15, 23, 42, 0.26) !important;
            }

            #magaiees-panoramic-flyout.is-visible {
                opacity: 1;
                visibility: visible;
                pointer-events: auto;
            }

            /* Narrow Gap-Only Bridge (240px..246px) — NEVER overlaps .global-sidebar */
            #magaiees-panoramic-flyout::before {
                content: '';
                position: absolute;
                top: -24px;
                bottom: -24px;
                right: -12px;
                width: 14px;
                background: transparent;
                pointer-events: auto;
            }

            /* Pointer Notch aligned with the hovered sidebar item */
            #magaiees-panoramic-flyout .pf-laser-pointer {
                position: absolute;
                right: -7px;
                top: var(--pf-pointer-y, 36px);
                width: 12px;
                height: 12px;
                background: var(--pf-accent, #38bdf8);
                border-radius: 3px;
                transform: translateY(-50%) rotate(45deg);
                transition: none;
                pointer-events: none;
                z-index: 2;
            }

            /* ── Compact Top Header (Icon + Title + Corner Expand Toggle) ── */
            .pf-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                padding: 6px 10px;
                margin-bottom: 10px;
                border-radius: 11px;
                background: var(--bg-secondary, rgba(255, 255, 255, 0.05)) !important;
                border: 1px solid var(--border, rgba(255, 255, 255, 0.12)) !important;
            }
            .pf-header-main { display: flex; align-items: center; gap: 8px; min-width: 0; }
            .pf-more-btn {
                border: 1.5px solid var(--pf-accent, #38bdf8);
                background: rgba(var(--pf-accent-rgb, 56, 189, 248), 0.16);
                color: var(--text-primary, #ffffff);
                border-radius: 8px;
                padding: 3px 10px;
                font-size: 0.78rem;
                font-weight: 900;
                font-family: inherit;
                cursor: pointer;
                white-space: nowrap;
                transition: transform 0.15s ease, background 0.15s ease;
            }
            .pf-more-btn:hover { background: rgba(var(--pf-accent-rgb, 56, 189, 248), 0.3); transform: scale(1.03); }
            html.light-theme .pf-more-btn { color: #0f172a !important; }
            html.light-theme .pf-header,
            html[data-theme="warm_cream"] .pf-header,
            html[data-theme="warm-alabaster"] .pf-header,
            html[data-theme="beige"] .pf-header,
            html[data-theme="ultra_white"] .pf-header,
            html[data-theme="white"] .pf-header,
            html[data-theme="exec_gray"] .pf-header {
                background: linear-gradient(135deg, var(--lt-card-1, #ffffff) 0%, var(--lt-card-2, #f5ead6) 100%) !important;
                border: 2px solid var(--lt-border, #5c2808) !important;
            }

            .pf-header-emblem {
                width: 28px;
                height: 28px;
                min-width: 28px;
                border-radius: 8px;
                display: flex;
                align-items: center;
                justify-content: center;
            .pf-header {
                background: linear-gradient(135deg, #0b1633 0%, #1e293b 55%, #172554 100%) !important;
                border: 1.8px solid #fbbf24 !important;
                border-radius: 12px !important;
                padding: 8px 12px !important;
                margin-bottom: 8px !important;
                box-shadow: 0 4px 12px rgba(2, 6, 23, 0.35) !important;
            }
            .pf-header-emblem {
                font-size: 0.98rem;
                background: rgba(251, 191, 36, 0.22) !important;
                border: 1.4px solid #fde047 !important;
            }
            .pf-header-title,
            html.light-theme .pf-header-title {
                margin: 0;
                font-size: 0.96rem !important;
                font-weight: 900 !important;
                color: #fef08a !important;
                -webkit-text-fill-color: #fef08a !important;
                letter-spacing: 0.1px;
                text-shadow: none !important;
            }

            /* ── Compact 2-Column × 5-Row Shortcuts Grid (10 initial items, Featherlight) ── */
            .pf-bento-grid {
                display: grid;
                grid-template-columns: 1fr;
                gap: 5px;
                max-height: calc(100vh - 96px);
                overflow-y: auto;
                padding: 2px;
            }
            .pf-bento-card.pf-hidden-layer { display: none !important; }
            .pf-bento-grid { overscroll-behavior: contain; will-change: scroll-position; }
            .pf-bento-grid::-webkit-scrollbar {
                width: 4px;
            }
            .pf-bento-grid::-webkit-scrollbar-thumb {
                background: rgba(148, 163, 184, 0.35);
                border-radius: 4px;
            }

            /* ── Compact Shortcut Button Card (Theme-Adaptive, Small Font) ── */
            .pf-bento-card {
                position: relative;
                display: flex;
                align-items: center;
                gap: 9px;
                padding: 7px 10px;
                min-height: 42px;
                border-radius: 10px;
                text-decoration: none !important;
                background: var(--surface, rgba(20, 29, 52, 0.96)) !important;
                border: 1.5px solid var(--border, rgba(var(--card-rgb, 56, 189, 248), 0.32)) !important;
                border-bottom: 2.5px solid var(--card-color, #38bdf8) !important;
                cursor: pointer;
                overflow: hidden;
                transition: background 0.1s ease, border-color 0.1s ease !important;
            }
            html.light-theme .pf-bento-card,
            html[data-theme="warm_cream"] .pf-bento-card,
            html[data-theme="warm-alabaster"] .pf-bento-card,
            html[data-theme="beige"] .pf-bento-card,
            html[data-theme="ultra_white"] .pf-bento-card,
            html[data-theme="white"] .pf-bento-card,
            html[data-theme="exec_gray"] .pf-bento-card {
                background: linear-gradient(180deg, #ffffff 0%, var(--lt-card-2, #faf4e6) 100%) !important;
                border: 2.2px solid var(--lt-border, #431d05) !important;
                border-right: 5px solid var(--card-color, var(--lt-border, #431d05)) !important;
                border-bottom: 3.5px solid var(--lt-border, #431d05) !important;
                box-shadow: 0 3px 8px rgba(15, 23, 42, 0.14) !important;
            }

            .pf-bento-card:hover {
                transform: translateY(-2px) !important;
                background: var(--surface-hover, rgba(30, 41, 59, 0.98)) !important;
                border-color: var(--card-color, #38bdf8) !important;
                box-shadow: 0 5px 14px rgba(var(--card-rgb, 56, 189, 248), 0.24) !important;
            }
            html.light-theme .pf-bento-card:hover,
            html[data-theme="warm_cream"] .pf-bento-card:hover,
            html[data-theme="warm-alabaster"] .pf-bento-card:hover,
            html[data-theme="beige"] .pf-bento-card:hover,
            html[data-theme="ultra_white"] .pf-bento-card:hover,
            html[data-theme="white"] .pf-bento-card:hover,
            html[data-theme="exec_gray"] .pf-bento-card:hover {
                background: #ffffff !important;
                border-color: var(--lt-ink, #000000) !important;
                border-bottom: 3.5px solid var(--card-color, var(--lt-border, #5c2808)) !important;
            }

            /* Small Icon Box */
            /* PF_CLEAN_CENTER_NO_ICONS_2027 */
            .pf-card-icon-wrap, .pf-header-icon { display: none !important; }
            .pf-card { justify-content: center !important; align-items: center !important; text-align: center !important; min-height: 52px !important; padding: 12px 14px !important; }
            .pf-card-title { text-align: center !important; justify-content: center !important; width: 100% !important; font-size: 0.98rem !important; font-weight: 900 !important; }
            .pf-card-icon-wrap-unused {
                flex-shrink: 0;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .pf-card-icon-box {
                width: 30px;
                height: 30px;
                min-width: 30px;
                border-radius: 8px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1rem;
                background: rgba(var(--card-rgb, 56, 189, 248), 0.15);
                border: 1px solid rgba(var(--card-rgb, 56, 189, 248), 0.45);
                color: var(--card-color, #38bdf8);
            }

            /* Card Title + Optional Smaller Second Line (No Truncation) */
            .pf-card-body {
                min-width: 0;
                flex: 1;
                display: flex;
                flex-direction: column;
                justify-content: center;
                gap: 1px;
            }
            .pf-card-title {
                display: block;
                width: 100%;
                font-size: calc(0.85rem * var(--mg-lvl-flyout-scale, 1)) !important;
                font-weight: var(--mg-lvl-flyout-weight, 800) !important;
                font-family: var(--mg-lvl-flyout-font, var(--magaiees-active-font, inherit)) !important;
                color: var(--text-primary, #ffffff) !important;
                line-height: 1.25;
                white-space: normal;
                text-shadow: none !important;
            }
            .pf-card-sub {
                display: block;
                width: 100%;
                font-size: calc(0.72rem * var(--mg-lvl-flyout-scale, 1)) !important;
                font-weight: var(--mg-lvl-flyout-weight-sub, 700) !important;
                font-family: var(--mg-lvl-flyout-font, var(--magaiees-active-font, inherit)) !important;
                color: var(--card-color, #94a3b8) !important;
                opacity: 0.92;
                line-height: 1.2;
                white-space: normal;
            }
            html.light-theme .pf-card-title,
            html[data-theme="warm_cream"] .pf-card-title,
            html[data-theme="ultra_white"] .pf-card-title,
            html[data-theme="exec_gray"] .pf-card-title {
                color: var(--text-primary, #1c1917) !important;
                text-shadow: none !important;
            }
            html.light-theme .pf-card-sub {
                color: #334155 !important;
            }

            @media print {
                #magaiees-panoramic-flyout { display: none !important; }
            }
            @media (max-width: 820px) {
                #magaiees-panoramic-flyout {
                    width: calc(100vw - 82px);
                    right: 70px;
                }
                .pf-bento-grid {
                    grid-template-columns: 1fr;
                }
            }
        `;
        document.head.appendChild(style);
    }

    // ── Handle Same-Page Instant Navigation or Cross-Page Navigation ──
    function handleSubItemClick(e, itemConfig, parentHref) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }

        const currentPage = (window.location.pathname.split('/').pop() || '').toLowerCase();
        const targetPage = (parentHref || '').split('?')[0].toLowerCase();

        // 1. Check if it has a custom action (e.g., Themes Modal or Chatbot or Sales/Purchase Editor)
        if (typeof itemConfig.samePageAction === 'function') {
            if (currentPage === targetPage || itemConfig.href.startsWith('#') || itemConfig.href.includes('action=themes') || itemConfig.href.includes('action=chatbot') || itemConfig.href.includes('open_platform=1')) {
                const handled = itemConfig.samePageAction();
                if (handled !== false) {
                    hidePanoramicFlyout(true);
                    return;
                }
            }
        }

        // 2. Check if we are already on master-data.php and switching tabs
        if (itemConfig.samePageTab && currentPage === 'master-data.php') {
            const targetBtn = document.querySelector(`button[onclick*="'${itemConfig.samePageTab}'"]`);
            if (targetBtn) {
                targetBtn.click();
                try {
                    const tabSlug = itemConfig.samePageTab.replace(/^tab-/, '');
                    window.history.replaceState(null, '', `master-data.php?tab=${tabSlug}`);
                } catch (err) {}
                hidePanoramicFlyout(true);
                return;
            }
        }

        // 3. Otherwise navigate to the target URL (keep radio streaming seamlessly when active)
        hidePanoramicFlyout(true);
        if (window.self === window.top && typeof window.trySeamlessNavigate === 'function' && window.trySeamlessNavigate(itemConfig.href)) {
            return;
        }
        window.location.href = itemConfig.href;
    }

    // ── State Variables ──
    let flyoutEl = null;
    let activeSidebarLink = null;
    let activeHrefKey = null;
    let closeTimer = null;

    function ensureFlyoutDOM() {
        if (flyoutEl && document.body.contains(flyoutEl)) return flyoutEl;
        flyoutEl = document.createElement('div');
        flyoutEl.id = 'magaiees-panoramic-flyout';
        flyoutEl.setAttribute('role', 'menu');
        flyoutEl.setAttribute('aria-label', 'قائمة الاختصارات');
        flyoutEl.innerHTML = `
            <div class="pf-laser-pointer"></div>
            <div class="pf-header">
                <div class="pf-header-main">
                    <div class="pf-header-emblem" id="pf-emblem">🎛️</div>
                    <h3 class="pf-header-title" id="pf-title">لوحة التحكم</h3>
                </div>
            </div>
            <div class="pf-bento-grid" id="pf-grid"></div>
        `;

        // Keep flyout open when cursor is inside it
        flyoutEl.addEventListener('mouseenter', () => {
            clearTimeout(closeTimer);
            const sb = document.querySelector('.global-sidebar');
            if (sb) sb.classList.add('panoramic-flyout-open');
        });

        flyoutEl.addEventListener('mouseleave', (e) => {
            const sb = document.querySelector('.global-sidebar');
            if (sb && e.relatedTarget && sb.contains(e.relatedTarget)) {
                return;
            }
            hidePanoramicFlyout(false);
        });

        document.body.appendChild(flyoutEl);
        return flyoutEl;
    }

    function renderFlyoutForLink(linkEl) {
        const rawHref = (linkEl.getAttribute('data-href') || linkEl.getAttribute('href') || '').split('?')[0].trim();
        const menuConfig = PANORAMIC_MENUS[rawHref];
        if (!menuConfig) {
            hidePanoramicFlyout(false);
            return;
        }

        clearTimeout(closeTimer);
        const panel = ensureFlyoutDOM();
        const sb = document.querySelector('.global-sidebar');
        if (sb) sb.classList.add('panoramic-flyout-open');

        // Highlight active hovered sidebar item
        document.querySelectorAll('.global-sidebar .sidebar-item').forEach(el => {
            el.classList.remove('panoramic-hovered');
        });
        linkEl.style.setProperty('--sb-hover-color', menuConfig.accent);
        linkEl.style.setProperty('--sb-hover-rgb', menuConfig.accentRgb);
        linkEl.classList.add('panoramic-hovered');
        activeSidebarLink = linkEl;

        // Rebuild shortcut buttons per (category + language) for 0ms switching & 100% EN/ZH/AR governance
        const curLang = localStorage.getItem('erp_lang') || 'ar';
        const cacheKey = rawHref + '__' + curLang;
        const trFn = (s) => (curLang !== 'ar' && typeof window.translateMagaiesText === 'function') ? window.translateMagaiesText(s, curLang) : s;
        if (activeHrefKey !== cacheKey) {
            activeHrefKey = cacheKey;
            panel.style.setProperty('--pf-accent', menuConfig.accent);
            panel.style.setProperty('--pf-accent-rgb', menuConfig.accentRgb);
            document.getElementById('pf-emblem').textContent = menuConfig.icon;
            document.getElementById('pf-title').textContent = trFn(menuConfig.title);

            const grid = document.getElementById('pf-grid');
            if (!window.__MG_SMART_MODS_FETCHED) {
                window.__MG_SMART_MODS_FETCHED = true;
                fetch('api/governance_command_api.php?action=allowed_mobile_modules').then(r => r.json()).then(j => {
                    if (j && j.success && Array.isArray(j.allowed_desktop_modules)) {
                        window.__MG_ALLOWED_DESK_MODS = j.allowed_desktop_modules;
                        window.__pfDomCache = {};
                    }
                }).catch(() => {});
            }
            window.__pfDomCache = window.__pfDomCache || {};
            if (!window.__pfDomCache[cacheKey]) {
                const visibleItems = menuConfig.items.filter(item => {
                    if (window.__saasIsItemHidden && window.__saasIsItemHidden(item.href, false)) return false;
                    if (item.saasKey && Array.isArray(window.__MG_ALLOWED_DESK_MODS)) {
                        const dk = item.saasKey.replace(/^mobile_/, 'desk_');
                        if (!window.__MG_ALLOWED_DESK_MODS.includes(dk)) return false;
                    }
                    return true;
                });
                const cards = visibleItems.map((item, idx) => {
                    const card = document.createElement('a');
                    card.href = item.href;
                    card.className = 'pf-bento-card';
                    card.style.setProperty('--card-color', item.color || menuConfig.accent);
                    card.style.setProperty('--card-rgb', item.rgb || menuConfig.accentRgb);
                    card.style.setProperty('--card-idx', idx);
                    const rawTitle = String(item.title || '').replace(/^\d+[\.\-\)]\s*/, '').trim();
                    const cleanTitle = trFn(rawTitle);
                    let mainLine = cleanTitle, subLine = item.sub ? trFn(item.sub) : '';
                    if (curLang !== 'zh') {
                        const words = cleanTitle.split(/\s+/);
                        mainLine = words.slice(0, 3).join(' ');
                        if (words.length > 3) subLine = words.slice(3).join(' ');
                    }
                    card.innerHTML = `<div class="pf-card-icon-wrap"><div class="pf-card-icon-box">${item.icon}</div></div><div class="pf-card-body"><span class="pf-card-title">${mainLine}</span>${subLine ? `<span class="pf-card-sub">${subLine}</span>` : ''}</div>`;
                    card.addEventListener('click', (ev) => handleSubItemClick(ev, item, rawHref));
                    return card;
                });
                window.__pfDomCache[cacheKey] = cards;
            }
            const cachedCards = window.__pfDomCache[cacheKey];
            if (!cachedCards.length) { hidePanoramicFlyout(false); return; }
            cachedCards.forEach(c => c.classList.remove('pf-hidden-layer'));
            grid.replaceChildren(...cachedCards);
            if (curLang !== 'ar' && typeof window.applyMagaiesMultiLang === 'function') {
                window.applyMagaiesMultiLang(curLang, panel);
            }
        }

        // Show & Position smoothly relative to the hovered sidebar item
        panel.classList.add('is-visible');
        positionFlyoutNextToItem(linkEl, panel);
    }

    let lastPtrX = -999, lastPtrY = -999;
    /* Click-Only Mode: mousemove auto-close removed for zero CPU lag & strict click control */

    function isCursorInSafeZone() {
        if (lastPtrX < 0 || lastPtrY < 0) return false;
        const sb = document.querySelector('.global-sidebar');
        if (sb) {
            const sr = sb.getBoundingClientRect();
            if (lastPtrX >= sr.left - 16 && lastPtrX <= sr.right + 4 && lastPtrY >= sr.top && lastPtrY <= sr.bottom) {
                return true;
            }
        }
        if (flyoutEl && flyoutEl.classList.contains('is-visible')) {
            const fr = flyoutEl.getBoundingClientRect();
            if (lastPtrX >= fr.left - 8 && lastPtrX <= fr.right + 20 && lastPtrY >= fr.top - 24 && lastPtrY <= fr.bottom + 24) {
                return true;
            }
        }
        return false;
    }

    function positionFlyoutNextToItem(linkEl, panel) {
        const itemRect = linkEl.getBoundingClientRect();
        const itemCenterY = itemRect.top + itemRect.height / 2;
        const panelHeight = panel.offsetHeight || 310;
        const viewportH = window.innerHeight;

        let targetTop = itemCenterY - (panelHeight * 0.35);
        const minTop = 12;
        const maxTop = Math.max(minTop, viewportH - panelHeight - 12);
        targetTop = Math.max(minTop, Math.min(targetTop, maxTop));

        panel.style.top = `${Math.round(targetTop)}px`;

        const pointerY = Math.max(24, Math.min(panelHeight - 24, itemCenterY - targetTop));
        panel.style.setProperty('--pf-pointer-y', `${Math.round(pointerY)}px`);
    }

    function scheduleCloseFlyout(delayMs = 220) {
        clearTimeout(closeTimer);
        closeTimer = setTimeout(() => {
            if (isCursorInSafeZone()) {
                scheduleCloseFlyout(180);
                return;
            }
            hidePanoramicFlyout(false);
        }, delayMs);
    }

    function hidePanoramicFlyout(immediate = false) {
        clearTimeout(closeTimer);
        if (flyoutEl) {
            flyoutEl.classList.remove('is-visible');
        }
        const sb = document.querySelector('.global-sidebar');
        if (sb) {
            sb.classList.remove('panoramic-flyout-open');
        }
        document.body.classList.remove('sidebar-open');
        document.documentElement.classList.remove('sidebar-open');
        document.querySelectorAll('.global-sidebar .sidebar-item.panoramic-hovered').forEach(el => {
            el.classList.remove('panoramic-hovered');
        });
        if (immediate) {
            activeHrefKey = null;
        }
        activeSidebarLink = null;
    }

    // ── Bind Delegated 0ms Events (survives app.js sidebar re-renders & instant up/down glide) ──
    function decorateSidebarChevrons(sb) {
        if (!sb) return;
        sb.querySelectorAll('.sidebar-nav .sidebar-item').forEach(item => {
            const rawHref = (item.getAttribute('data-href') || item.getAttribute('href') || '').split('?')[0].trim();
            if (PANORAMIC_MENUS[rawHref] && !item.querySelector('.sb-panoramic-chevron')) {
                const chev = document.createElement('span');
                chev.className = 'sb-panoramic-chevron';
                chev.innerHTML = '❮';
                item.appendChild(chev);
            }
        });
    }

    function attachSidebarListeners() {
        injectPanoramicStyles();
        const sb = document.querySelector('.global-sidebar');
        if (sb) decorateSidebarChevrons(sb);
        if (window.__pfGlobalDelegatedBound) return;
        window.__pfGlobalDelegatedBound = true;

        // Click-to-Open Sidebar ONLY, then Smooth Glide Switching While Open (Zero Hover-Open!)
        document.addEventListener('mouseover', (e) => {
            if (!document.body.classList.contains('sidebar-open')) return;
            const item = e.target && e.target.closest ? e.target.closest('.global-sidebar .sidebar-nav .sidebar-item') : null;
            if (!item) return;
            clearTimeout(closeTimer);
            const rawHref = (item.getAttribute('data-href') || item.getAttribute('href') || '').split('?')[0].trim();
            if (!PANORAMIC_MENUS[rawHref]) {
                if (flyoutEl) flyoutEl.classList.remove('is-visible');
                activeSidebarLink = null;
                return;
            }
            if (!item.querySelector('.sb-panoramic-chevron')) decorateSidebarChevrons(item.closest('.global-sidebar'));
            if (activeSidebarLink !== item || !flyoutEl || !flyoutEl.classList.contains('is-visible')) {
                renderFlyoutForLink(item);
            }
        }, { passive: true });

        window.openSaytaraOfficialHubModal = async function() {
            let ov = document.getElementById('saytara-official-hub-modal');
            if (ov) { ov.remove(); }
            ov = document.createElement('div');
            ov.id = 'saytara-official-hub-modal';
            ov.style.cssText = 'position:fixed;inset:0;z-index:2147483646;background:rgba(2,6,23,0.86);backdrop-filter:blur(10px);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
            ov.onclick = (ev) => { if (ev.target === ov) ov.remove(); };
            ov.innerHTML = `<div style="width:100%;max-width:680px;background:linear-gradient(155deg,#070b14 0%,#0f172a 55%,#04070d 100%);border:2px solid #facc15;border-radius:20px;box-shadow:0 28px 70px rgba(0,0,0,0.94),0 0 32px rgba(250,204,21,0.22);padding:20px 22px;color:#fff;position:relative;"><div style="display:flex;align-items:center;justify-content:space-between;gap:12px;border-bottom:1.5px solid rgba(250,204,21,0.28);padding-bottom:12px;margin-bottom:14px;"><div style="display:flex;align-items:center;gap:11px;"><span style="width:44px;height:44px;border-radius:12px;background:#000;border:1.8px solid #fde047;display:inline-flex;align-items:center;justify-content:center;box-shadow:0 0 14px rgba(250,204,21,0.35);"><img src="assets/logo_obsidian_24k.png?v=24k_v2" alt="السيطرة" style="width:34px;height:34px;object-fit:contain;"></span><div><h3 style="margin:0;font-size:1.14rem;font-weight:900;color:#fde047;">👑 منصات وحسابات السيطرة الرسمية</h3><div style="font-size:0.78rem;color:#cbd5e1;font-weight:800;margin-top:2px;">اختر المنصة الرسمية للانتقال المباشر بضغطة واحدة</div></div></div><div style="display:flex;align-items:center;gap:6px;"><button type="button" id="saytara-hub-toggle-sb" style="height:32px;padding:0 11px;border-radius:8px;background:rgba(56,189,248,0.16);border:1.2px solid #38bdf8;color:#7dd3fc;font-family:inherit;font-size:0.76rem;font-weight:900;cursor:pointer;">☰ القائمة الجانبية</button><button type="button" id="saytara-hub-close" style="width:32px;height:32px;border-radius:9px;background:rgba(239,68,68,0.22);border:1.2px solid #ef4444;color:#fecaca;font-size:1rem;font-weight:900;cursor:pointer;">✕</button></div></div><div id="saytara-hub-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(195px,1fr));gap:10px;"><div style="grid-column:1/-1;text-align:center;padding:18px;color:#94a3b8;font-weight:800;">جاري تحميل الحسابات الرسمية...</div></div></div>`;
            document.body.appendChild(ov);
            ov.querySelector('#saytara-hub-close').onclick = () => ov.remove();
            ov.querySelector('#saytara-hub-toggle-sb').onclick = () => { ov.remove(); const o = document.body.classList.toggle('sidebar-open'); if (!o) hidePanoramicFlyout(true); };
            let links = {};
            try {
                const r = await fetch('api/inbound_receipts.php?action=get_saytara_official_links', { credentials: 'same-origin' });
                const j = await r.json();
                if (j && j.data) links = j.data;
            } catch (_) {}
            const items = [
                { k: 'website', t: 'صفحة / موقع السيطرة', s: 'البوابة الرسمية للنظام', ic: '🌐', c: '#38bdf8', bg: 'rgba(14,165,233,0.14)' },
                { k: 'facebook_page', t: 'صفحة السيطرة — فيسبوك', s: 'الصفحة الرسمية على Facebook', ic: '📘', c: '#60a5fa', bg: 'rgba(37,99,235,0.16)' },
                { k: 'facebook_group', t: 'مجموعة السيطرة — فيسبوك', s: 'مجتمع وأعضاء السيطرة', ic: '👥', c: '#818cf8', bg: 'rgba(79,70,229,0.16)' },
                { k: 'youtube', t: 'قناة السيطرة — يوتيوب', s: 'الشروحات والفيديوهات الرسمية', ic: '▶️', c: '#f87171', bg: 'rgba(220,38,38,0.16)' },
                { k: 'tiktok', t: 'حساب السيطرة — تيك توك', s: 'مقاطع وشروحات سريعة TikTok', ic: '🎵', c: '#2dd4bf', bg: 'rgba(20,184,166,0.15)' },
                { k: 'instagram', t: 'حساب السيطرة — إنستغرام', s: 'الحساب الرسمي على Instagram', ic: '📸', c: '#f472b6', bg: 'rgba(219,39,119,0.16)' },
                { k: 'whatsapp_direct', t: 'واتساب السيطرة الرسمي', s: 'تواصل مباشر مع إدارة السيطرة', ic: '💬', c: '#34d399', bg: 'rgba(16,185,129,0.16)' },
                { k: 'whatsapp_group', t: 'مجموعة واتساب السيطرة', s: 'انضم لمجموعة الواتساب الرسمية', ic: '🟢', c: '#4ade80', bg: 'rgba(34,197,94,0.16)' }
            ];
            const grd = ov.querySelector('#saytara-hub-grid');
            if (!grd) return;
            grd.innerHTML = items.map(it => {
                const url = String(links[it.k] || '').trim();
                return `<a href="${url || '#'}" ${url ? 'target="_blank" rel="noopener"' : ''} data-has-url="${url ? '1' : '0'}" style="text-decoration:none;display:flex;align-items:center;gap:10px;padding:11px 12px;border-radius:13px;background:${it.bg};border:1.5px solid ${url ? it.c : 'rgba(148,163,184,0.22)'};opacity:${url ? '1' : '0.62'};transition:transform .15s,box-shadow .15s;color:#fff;" onmouseover="this.style.boxShadow='0 0 16px ${it.bg}'" onmouseout="this.style.boxShadow='none'"><span style="width:36px;height:36px;border-radius:10px;background:rgba(2,6,23,0.72);border:1.2px solid ${it.c};display:inline-flex;align-items:center;justify-content:center;font-size:1.15rem;flex-shrink:0;">${it.ic}</span><span style="display:flex;flex-direction:column;min-width:0;"><strong style="font-size:0.86rem;font-weight:900;color:#f8fafc;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${it.t}</strong><small style="font-size:0.71rem;font-weight:800;color:${url ? it.c : '#94a3b8'};white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${url ? it.s : 'يُغذّى الرابط من إدارة SaaS'}</small></span></a>`;
            }).join('') + `
            <div style="grid-column:1/-1;margin-top:4px;padding:12px 14px;border-radius:15px;background:linear-gradient(135deg,rgba(245,158,11,0.22),rgba(6,78,59,0.35));border:2px solid #facc15;box-shadow:0 0 22px rgba(250,204,21,0.25);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                <a href="comprehensive-guide.php" target="_blank" style="text-decoration:none;display:flex;align-items:center;gap:10px;color:#fff;flex:1;min-width:220px;">
                    <span style="width:42px;height:42px;border-radius:12px;background:#020617;border:1.8px solid #fde047;display:inline-flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0;">📘</span>
                    <span style="display:flex;flex-direction:column;">
                        <strong style="font-size:0.95rem;font-weight:900;color:#fef08a;">الدليل الشامل لمنظومة السيطرة السحابية (4K PDF)</strong>
                        <small style="font-size:0.74rem;font-weight:800;color:#d1fae5;">شرح الخبير الديناميكي لكافة الشاشات والـ 20 منظومة • يتحدث تلقائياً + تصدير واتساب وإيميل</small>
                    </span>
                </a>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    <a href="comprehensive-guide.php" target="_blank" style="text-decoration:none;padding:7px 12px;border-radius:9px;background:#facc15;color:#020617;font-size:0.78rem;font-weight:900;">📖 فتح الدليل 4K</a>
                    <a href="booklet/ALSAYTARA_BILINGUAL_AR_EN_WHATSAPP.pdf" download="الدليل_الشامل_السيطرة_عربي_انجليزي_واتساب.pdf" style="text-decoration:none;padding:7px 12px;border-radius:9px;background:#10b981;color:#022c22;font-size:0.78rem;font-weight:900;">🌍💬 عربي+إنجليزي واتساب</a>
                </div>
            </div>`;
            grd.querySelectorAll('a[data-has-url="0"]').forEach(a => {
                a.onclick = (ev) => { ev.preventDefault(); if (typeof window.showToast === 'function') window.showToast('يرجى إضافة الرابط أولاً من زر (👑 الحسابات الرئيسية) في لوحة SaaS.', 'info'); };
            });
        };

        document.addEventListener('click', (e) => {
            const sbNow = document.querySelector('.global-sidebar');
            const logoEmblem = e.target && e.target.closest ? e.target.closest('.global-sidebar .sb-saytara-3d-wrap') : null;
            if (logoEmblem) {
                e.preventDefault();
                e.stopPropagation();
                window.openSaytaraOfficialHubModal();
                return;
            }
            const hdr = e.target && e.target.closest ? e.target.closest('.global-sidebar .sidebar-header') : null;
            if (hdr) {
                e.preventDefault();
                e.stopPropagation();
                const nowOpen = document.body.classList.toggle('sidebar-open');
                if (!nowOpen) hidePanoramicFlyout(true);
                return;
            }
            const item = e.target && e.target.closest ? e.target.closest('.global-sidebar .sidebar-nav .sidebar-item') : null;
            if (item) {
                const rawHref = (item.getAttribute('data-href') || item.getAttribute('href') || '').split('?')[0].trim();
                const isUnlocked = document.body.classList.contains('sidebar-open') || (flyoutEl && flyoutEl.classList.contains('is-visible'));
                if (!isUnlocked) {
                    e.preventDefault();
                    e.stopPropagation();
                    document.body.classList.add('sidebar-open');
                    if (PANORAMIC_MENUS[rawHref]) {
                        if (!item.querySelector('.sb-panoramic-chevron')) decorateSidebarChevrons(sbNow);
                        renderFlyoutForLink(item);
                    }
                    return;
                }
                if (PANORAMIC_MENUS[rawHref] && (activeSidebarLink !== item || !flyoutEl || !flyoutEl.classList.contains('is-visible'))) {
                    e.preventDefault();
                    e.stopPropagation();
                    renderFlyoutForLink(item);
                    return;
                }
                return;
            }
            if (sbNow && sbNow.contains(e.target) && !document.body.classList.contains('sidebar-open')) {
                document.body.classList.add('sidebar-open');
                return;
            }
            const clickedInsideFlyout = flyoutEl && flyoutEl.contains(e.target);
            const clickedInsideSb = sbNow && sbNow.contains(e.target);
            if (!clickedInsideFlyout && !clickedInsideSb) {
                if (flyoutEl && flyoutEl.classList.contains('is-visible')) hidePanoramicFlyout(true);
                if (document.body.classList.contains('sidebar-open')) document.body.classList.remove('sidebar-open');
            }
        }, true);

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                hidePanoramicFlyout(true);
                document.body.classList.remove('sidebar-open');
            }
        });
    }

    // ── Auto-Execute URL Actions on Target Screens (Sales / Purchase / Tools / Settings) ──
    function handleDeepLinkActionsOnLoad() {
        try {
            const params = new URLSearchParams(window.location.search);
            const action = params.get('action');
            if (!action) return;

            const currentPage = (window.location.pathname.split('/').pop() || '').toLowerCase();

            if (currentPage === 'direct-sales.php') {
                setTimeout(() => {
                    if (action === 'new' && typeof window.openInvoiceEditor === 'function') {
                        window.openInvoiceEditor('pending_delivery');
                    } else if (action === 'split' && typeof window.openSplitInvoiceView === 'function') {
                        window.openSplitInvoiceView();
                    } else if (action === 'delivery' && typeof window.openDeliveryHub === 'function') {
                        window.openDeliveryHub();
                    } else if (action === 'preliminary' && typeof window.openInvoiceEditor === 'function') {
                        window.openInvoiceEditor('preliminary');
                    }
                }, 120);
            } else if (currentPage === 'purchase.php') {
                setTimeout(() => {
                    if (action === 'direct' && typeof window.openPurchaseEditor === 'function') {
                        window.openPurchaseEditor('direct');
                    } else if (action === 'proforma' && typeof window.openPurchaseEditor === 'function') {
                        window.openPurchaseEditor('proforma');
                    } else if (action === 'ocr' && typeof window.triggerInvoiceOCR === 'function') {
                        window.triggerInvoiceOCR();
                    }
                }, 120);
            } else if (currentPage === 'settings.php' && action === 'themes') {
                setTimeout(() => {
                    if (typeof window.openMaster7ThemesModal === 'function') {
                        window.openMaster7ThemesModal();
                    }
                }, 250);
            }
        } catch (e) {}
    }

    // Initialize immediately & observe if sidebar is injected slightly later
    function ensureUniversalAlertsGuardLoaded() {
        try {
            if (!window.MagaieesPermissions && !document.querySelector('script[src*="permissions-manager.js"]')) {
                const pm = document.createElement('script');
                pm.src = 'js/permissions-manager.js?v=20261103_v10';
                pm.defer = true;
                document.head.appendChild(pm);
            }
            if (window.ERPAlertsGuard || document.querySelector('script[src*="erp_alerts_guard.js"]')) return;
            const s = document.createElement('script');
            s.src = 'js/erp_alerts_guard.js?v=20261103_v9';
            s.defer = true;
            document.head.appendChild(s);
        } catch (e) {}
    }

    function init() {
        ensureUniversalAlertsGuardLoaded();
        attachSidebarListeners();
        if (!document.querySelector('.global-sidebar')) {
            const obs = new MutationObserver(() => {
                if (document.querySelector('.global-sidebar')) {
                    attachSidebarListeners();
                    obs.disconnect();
                }
            });
            obs.observe(document.documentElement, { childList: true, subtree: true });
        }
    }

    // Clause 4: Re-render or reset open panoramic flyout immediately on language flip (AR <-> EN <-> ZH <-> UR <-> TR <-> HI)
    window.addEventListener('languageChanged', () => {
        try {
            window.__pfDomCache = {};
            activeHrefKey = '';
            if (panel && panel.classList.contains('is-visible') && activeSidebarLink && typeof showFlyout === 'function') {
                showFlyout(activeSidebarLink);
            } else if (panel && panel.classList.contains('is-visible')) {
                panel.classList.remove('is-visible');
            }
        } catch (_) {}
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            init();
            handleDeepLinkActionsOnLoad();
        });
    } else {
        init();
        handleDeepLinkActionsOnLoad();
    }
})();
