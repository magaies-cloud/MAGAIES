// AL-SAYTARA 2027 - 100% Code-Verified 6-Tier Global SaaS Contract, Feature Matrix & AI Upgrade Engine
(function(window) {
    'use strict';

    const CURRENCIES = {
        USD: { symbol: '$', rate: 1, dec: 0 },
        SAR: { symbol: 'ر.س', rate: 3.75, dec: 0 },
        AED: { symbol: 'د.إ', rate: 3.67, dec: 0 },
        OMR: { symbol: 'ر.ع', rate: 0.385, dec: 2 },
        EGP: { symbol: 'ج.م', rate: 49, dec: 0 },
        SDG: { symbol: 'ج.س', rate: 2500, dec: 0 }
    };

    // Official 6 Approved Global Tiers: Free -> Lite -> AL-SAYTARA -> Smart -> Pro -> Ultra
    const TIERS = [
        { id: 'free', name: 'السيطرة فري', en: 'Free', monthlyUsd: 0, badge: 'مجانية للأبد', color: '#64748b', defWh: 1, defUsers: 1, defOcr: 20, ops: 1, rep: 1, alr: 1, aiOps: 0, aiRep: 0, aiAlr: 0, dev: 'جوال أو لابتوب' },
        { id: 'lite', name: 'السيطرة لايت', en: 'Lite', monthlyUsd: 19, badge: 'للناشئين', color: '#0ea5e9', defWh: 2, defUsers: 2, defOcr: 100, ops: 1, rep: 1, alr: 1, aiOps: 0, aiRep: 0, aiAlr: 0, dev: 'جوال أو لابتوب' },
        { id: 'core', name: 'السيطرة', en: 'AL-SAYTARA', monthlyUsd: 39, badge: 'للمؤسسات', color: '#2563eb', defWh: 5, defUsers: 5, defOcr: 250, ops: 1, rep: 2, alr: 1, aiOps: 0, aiRep: 0, aiAlr: 0, dev: 'جوال + لابتوب' },
        { id: 'smart', name: 'السيطرة سمارت', en: 'Smart ⭐', monthlyUsd: 79, badge: 'الأكثر مبيعاً', color: '#10b981', defWh: 10, defUsers: 10, defOcr: 1000, ops: 2, rep: 2, alr: 2, aiOps: 1, aiRep: 0, aiAlr: 0, dev: 'جوال + لابتوب' },
        { id: 'pro', name: 'السيطرة برو', en: 'Pro', monthlyUsd: 149, badge: 'للتوزيع والفروع', color: '#8b5cf6', defWh: 15, defUsers: 25, defOcr: 3500, ops: 3, rep: 3, alr: 2, aiOps: 1, aiRep: 1, aiAlr: 0, dev: 'شامل + بوابة عملاء' },
        { id: 'ultra', name: 'السيطرة ألترا', en: 'Ultra 👑', monthlyUsd: 299, badge: 'القمة العالمية', color: '#f59e0b', defWh: 999, defUsers: 999, defOcr: 15000, ops: 3, rep: 3, alr: 3, aiOps: 1, aiRep: 1, aiAlr: 1, dev: 'شامل + API + أولوية' }
    ];

    const CYCLE_META = {
        monthly:    { mult: 1.0,  lbl: '/شهر' },
        semiannual: { mult: 5.4,  lbl: '/6 أشهر (-10%)' },
        annual:     { mult: 9.6,  lbl: '/سنة (-20%)' },
        five_years: { mult: 33.0, lbl: '/5 سنوات (-45%)' },
        perpetual:  { mult: 36.0, lbl: ' (ترخيص دائم دفعة واحدة)' }
    };
    let masterCfg = {
        ultra_anchor_usd: 300,
        branch_unit_usd: 18,
        ratios: { free: 0, lite: 8, core: 16, smart: 32, pro: 58, ultra: 100 },
        mobile_ratios: { free: 0, lite: 5, smart: 12, pro: 18, ultra: 25 },
        cycles: CYCLE_META
    };
    function applyMasterRatiosToTiers() {
        const anchor = Number(masterCfg.ultra_anchor_usd || 300);
        const r = masterCfg.ratios || {};
        TIERS.forEach(t => { t.monthlyUsd = Math.round(anchor * ((r[t.id] !== undefined ? Number(r[t.id]) : 0) / 100)); });
        const mr = masterCfg.mobile_ratios || {};
        MOBILE_TIERS.forEach(t => { t.monthlyUsd = Math.round(anchor * ((mr[t.id] !== undefined ? Number(mr[t.id]) : 0) / 100)); });
        ['monthly','semiannual','annual','five_years','perpetual'].forEach(ck => {
            const btn = document.getElementById('btn-cycle-' + ck);
            if (btn && masterCfg.cycles && masterCfg.cycles[ck]) {
                btn.style.display = masterCfg.cycles[ck].enabled === false ? 'none' : '';
            }
        });
    }
    function getCycleMult() {
        const c = (masterCfg.cycles && masterCfg.cycles[state.billingCycle]) || CYCLE_META[state.billingCycle] || CYCLE_META.monthly;
        return Number(c.mult || 1);
    }
    function getCycleLabel() {
        return (CYCLE_META[state.billingCycle] && CYCLE_META[state.billingCycle].lbl) || '/شهر';
    }
    // 5 Mobile-Only Tiers (Free -> Lite -> Smart -> Pro -> Ultra)
    const MOBILE_TIERS = [
        { id: 'free', name: 'جوال فري', en: 'Mobile Free', monthlyUsd: 0, badge: 'مجاني للأبد', color: '#64748b' },
        { id: 'lite', name: 'جوال لايت', en: 'Mobile Lite', monthlyUsd: 15, badge: 'للمناديب والمحلات', color: '#0ea5e9' },
        { id: 'smart', name: 'جوال سمارت', en: 'Mobile Smart ⭐', monthlyUsd: 36, badge: 'الأكثر طلباً', color: '#10b981' },
        { id: 'pro', name: 'جوال برو', en: 'Mobile Pro', monthlyUsd: 54, badge: 'للتوزيع والفروع', color: '#8b5cf6' },
        { id: 'ultra', name: 'جوال ألترا', en: 'Mobile Ultra 👑', monthlyUsd: 75, badge: 'قيادة المدير + AI', color: '#f59e0b' }
    ];

    const MOBILE_NATIVE_SECTION = {
        title: '📱 0. أدوات الجوال الميدانية الفائقة والعمل أوفلاين (حصرية ومضاعفة القوة على الجوال)',
        rows: [
            { id: 'mob_dash', reqFile: 'mobile-dashboard.php', name: '📊 لوحة القيادة السريعة للجوال والعمل أوفلاين 2G مع مزامنة دلتا (mobile-dashboard)', priceUsd: 0, vals: ['ok', 'ok', 'ok', 'ok', 'ok'] },
            { id: 'mob_sales_vouch', reqFile: 'mobile-voucher.php', name: '🧾 الفواتير النقدية والآجلة وسندات القبض والصرف الفورية من الجوال (mobile-voucher)', priceUsd: 0, vals: ['ok', 'ok', 'ok', 'ok', 'ok'] },
            { id: 'mob_qr_cam', reqFile: 'mobile-qr-gun.php', name: '📷 مسدس الباركود والـ QR بكاميرا الجوال + مزامنة اللابتوب الفورية (mobile-qr-gun)', priceUsd: 6, vals: ['no', 'ok', 'ok', 'ok', 'ok'] },
            { id: 'mob_ocr_bridge', reqFile: 'mobile-receipt-bridge.php', name: '🤖 جسر الإيصالات المفتوح بلا حد + قراءة إشعارات التحويل البنكي OCR عبر واتساب', priceUsd: 10, vals: ['20 إشعار', 'ave', 'ok', 'ok', 'ok'] },
            { id: 'mob_fintech', reqFile: 'mobile-fintech-cards.php', name: '💳 بطاقات الفينتك الذكية + إرسال الإيصالات وكشوف الحساب PDF/واتساب', priceUsd: 8, vals: ['no', 'ave', 'ok', 'ok', 'ok'] }
        ]
    };
    function buildFullMobileSections() {
        const mapped = MATRIX_SECTIONS.map(sec => ({
            title: sec.title.replace('(متوفرة فعلياً)', '(مطابقة للديسكتوب على الجوال)'),
            rows: sec.rows
                .filter(r => r.id !== 'device_unlock')
                .map(r => ({
                    id: 'mob_' + r.id,
                    reqFile: r.reqFile,
                    name: r.name,
                    priceUsd: r.priceUsd,
                    vals: [r.vals[0], r.vals[1], r.vals[3], r.vals[4], r.vals[5]]
                }))
        }));
        return [MOBILE_NATIVE_SECTION, ...mapped];
    }
    const MATRIX_SECTIONS = [
        {
            title: '1. الركائز الثلاث السيادية (عادي + ذكاء اصطناعي) وقفل الأجهزة',
            rows: [
                { id: 'ops_lvl', name: '⚙️ مستوى العمليات والمطابقة (3 مستويات)', priceUsd: 25, vals: ['م1 أساسي', 'م1 أساسي', 'م1 + شيكات', 'م2 متقدم', 'م3 شامل', 'م3 شامل + أتمتة'] },
                { id: 'rep_lvl', name: '📊 مستوى التقارير المالية والتحليلية (3 مستويات)', priceUsd: 20, vals: ['م1 أساسي', 'م1 أساسي', 'م2 متقدم', 'م2 متقدم', 'م3 شامل', 'م3 + تنبؤي'] },
                { id: 'alr_lvl', name: '🔔 مستوى التنبيهات والحارس الأمين (3 مستويات)', priceUsd: 25, vals: ['م1 أساسي', 'م1 أساسي', 'م1 أساسي', 'م2 + واتساب مدير', 'م2 + حوكمة', 'م3 الحارس (40 مؤشراً)'] },
                { id: 'ai_ops', name: '🤖 الذكاء الاصطناعي للعمليات (قارئ الإشعارات OCR البنكي عبر واتساب، رادار الأسعار الثلاثي، الصلاحيات الصوتية)', priceUsd: 20, vals: ['no', 'ave', 'ave', 'ok', 'ok', 'ok'] },
                { id: 'ai_reports', name: '🤖 الذكاء الاصطناعي للتقارير (المستشار المالي والتجاري والتنفيذي ومستشار البضائع والعقل الموحد)', priceUsd: 25, vals: ['no', 'no', 'ave', 'ave', 'ok', 'ok'] },
                { id: 'ai_alerts', name: '🤖 الذكاء الاصطناعي للتنبيهات (كشف الإشعارات المزورة، الطيار الآلي والتجميد السلوكي للشذوذ، توقع التعثر)', priceUsd: 30, vals: ['no', 'no', 'no', 'ave', 'ave', 'ok'] },
                { id: 'device_unlock', name: '📱💻 بيئة الأجهزة (لابتوب + حزمة الجوال الشاملة Mobile Suite)', priceUsd: 10, vals: ['جهاز واحد', 'جوال أو لابتوب', 'ok', 'ok', 'ok', 'ok'] }
            ]
        },
        {
            title: '2. المحاسبة المالية والخزينة والبنوك والقوائم الختامية (متوفرة فعلياً)',
            rows: [
                { id: 'acc_core', reqFile: 'balance-sheet.php', name: 'دليل الحسابات، سندات القيد واليومية، دفتر الأستاذ العام، ميزان المراجعة، الأرباح والخسائر، والميزانية العمومية', priceUsd: 0, vals: ['ok', 'ok', 'ok', 'ok', 'ok', 'ok'] },
                { id: 'acc_dash_free', reqFile: 'dashboard-pro.php', name: '🎁 لوحة القيادة الموحدة والاحترافية (Dashboard Pro) + النسخ الاحتياطي السحابي والمحلي', priceUsd: 0, vals: ['ok', 'ok', 'ok', 'ok', 'ok', 'ok'] },
                { id: 'acc_vouchers', reqFile: 'vouchers-hub.php', name: 'سندات القبض والصرف الفردية والمجمعة والشاملة + التحقق من السندات + حركة الصناديق والبنوك', priceUsd: 8, vals: ['ok', 'ok', 'ok', 'ok', 'ok', 'ok'] },
                { id: 'acc_transfers_checks', reqFile: 'checks-cycle.php', name: 'التحويلات بين الصناديق والبنوك + دورة الشيكات وكاشف الشيكات + ترحيل واعتماد الحسابات', priceUsd: 12, vals: ['no', 'ave', 'ok', 'ok', 'ok', 'ok'] },
                { id: 'acc_bank_recon_ai', reqFile: 'bank-reconciliation-ai.php', name: 'المطابقة البنكية بالذكاء الاصطناعي (Bank Reconciliation AI) + مركز الأرصدة الحديثة', priceUsd: 15, vals: ['no', 'no', 'ave', 'ok', 'ok', 'ok'] },
                { id: 'acc_cashflow_zakat', reqFile: 'annual_inventory_zakat_report.php', name: 'التدفقات النقدية وتوقعات السيولة + التقارير التوزيعية + الجرد السنوي وتقرير الزكاة + نقطة التعادل', priceUsd: 15, vals: ['no', 'no', 'no', 'ave', 'ok', 'ok'] },
                { id: 'payroll_real', reqFile: 'payroll.php', name: '👥 نظام الرواتب والأجور (Payroll)', priceUsd: 18, vals: ['no', 'no', 'ave', 'ave', 'ok', 'ok'] }
            ]
        },
        {
            title: '3. الفروع، المستودعات، المبيعات، المشتريات، واللوجستيات الذكية (متوفرة فعلياً)',
            rows: [
                { id: 'inv_branches_def', name: '🏛️ الفروع التشغيلية المستقلة المشمولة في الباقة (استنساخ صفري + خزنة ومخزن ومركز كلفة وGPS)', priceUsd: 18, vals: ['فرع 1', 'فرع 1', 'فرعان (2)', '3 فروع', '6 فروع', 'مفتوح ∞'] },
                { id: 'interbranch_ifrs10', name: '🔄 المحاسبة البينية للفروع (جاري الفروع + بضاعة بالطريق QR + ميزانية مجمعة IFRS 10 + موازنة مخزون AI)', priceUsd: 18, vals: ['no', 'ave', 'ave', 'ok', 'ok', 'ok'] },
                { id: 'inv_warehouses_def', name: '🏬 عدد المستودعات المشمولة افتراضياً في الباقة', priceUsd: 5, vals: ['Def. 1', 'Def. 2', 'Def. 5', 'Def. 10', 'Def. 15', 'مفتوح ∞'] },
                { id: 'sales_purch_core', reqFile: 'sales.php', name: 'شاشات المبيعات والمشتريات الموحدة 2027، البيع المباشر POS، المرتجعات، الحجوزات، وأذونات التسليم والاستلام', priceUsd: 0, vals: ['ok', 'ok', 'ok', 'ok', 'ok', 'ok'] },
                { id: 'inv_ops_barcode', reqFile: 'barcode-printer.php', name: 'المناقلة بين المستودعات، التسوية الجردية، الجرد الفعلي، دفاتر الأصناف، وطباعة الباركود واللصاقات', priceUsd: 10, vals: ['no', 'ok', 'ok', 'ok', 'ok', 'ok'] },
                { id: 'smart_logistics', reqFile: 'smart-logistics.php', name: '🚚 بوابة التسليم والاستلام الذكية (Smart Logistics) وإدارة سلسلة الإمداد (Supply Chain Pro)', priceUsd: 15, vals: ['no', 'no', 'ave', 'ok', 'ok', 'ok'] },
                { id: 'inv_20_suite', reqFile: 'inv_rep14_gmroii.php', name: '📦 موسوعة تقارير المخزون الذكية الـ 20 (حدود الطلب، الراكد، الدوران، ABC، GMROII، الفاقد، ومحاكاة المخزون)', priceUsd: 18, vals: ['no', 'no', 'no', 'ave', 'ok', 'ok'] }
            ]
        },
        {
            title: '4. العملاء، الموردون، الائتمان، والتقارير التحليلية والبورصة (متوفرة فعلياً)',
            rows: [
                { id: 'crm_statements', reqFile: 'aging-report.php', name: 'كشف الحساب الفوري، دفتر الذمم، محفظة العملاء، أعمار الديون، والمستحقات المجمعة', priceUsd: 0, vals: ['ok', 'ok', 'ok', 'ok', 'ok', 'ok'] },
                { id: 'credit_radar', reqFile: 'aging-report.php', name: 'لوحة الحدود الائتمانية، تركّز الائتمان، التعرّض الائتماني، ربحية العملاء، وتقييم وموثوقية الموردين', priceUsd: 12, vals: ['no', 'no', 'ave', 'ok', 'ok', 'ok'] },
                { id: 'predictive_analytics', reqFile: 'sales_forecasting.php', name: 'التنبؤ بالمبيعات، تحليل تسرب وتفاعل العملاء (Churn)، الاتجاهات الموسمية، وانحراف الأسعار والصحة المالية', priceUsd: 18, vals: ['no', 'no', 'no', 'ave', 'ok', 'ok'] },
                { id: 'bourse_control', reqFile: 'bourse-control.php', name: '🏛️ بورصة السيطرة وتوقعات أسعار السوق والحديد (Bourse Control & Steel Market Forecast)', priceUsd: 20, vals: ['no', 'no', 'no', 'ave', 'ave', 'ok'] }
            ]
        },
        {
            title: '5. حزمة الجوال الميداني، واتساب، وحوكمة الصلاحيات 2027 (متوفرة فعلياً)',
            rows: [
                { id: 'mobile_field_suite', name: '📱 حزمة الجوال العالمية (سندات الجوال، مسدس الباركود QR، مزامنة الكاميرا، جسر الإيصالات، وبطاقات الفينتك)', priceUsd: 12, vals: ['no', 'ok', 'ok', 'ok', 'ok', 'ok'] },
                { id: 'gov_wh_neg', name: '🛡️ عزل المستودعات ومنع الإخراج بالسالب لكل مخزن + سرية الحسابات + رادار فصل المهام (SoD) + سجل التدقيق', priceUsd: 10, vals: ['no', 'ok', 'ok', 'ok', 'ok', 'ok'] },
                { id: 'gov_2fa_jit', name: '🔐 منع التعديل بأثر رجعي + التوثيق الثنائي (2FA) + الصلاحيات المؤقتة (JIT) + مركز الحوكمة والتدقيق الذاتي', priceUsd: 15, vals: ['no', 'no', 'no', 'ave', 'ok', 'ok'] },
                { id: 'customer_portal', name: '🌐 بوابة صلاحيات العملاء والموردين (كشف حساب، فواتير PDF، طلب شراء، رفع إشعار سداد OCR)', priceUsd: 18, vals: ['no', 'no', 'ave', 'ave', 'ok', 'ok'] }
            ]
        },
        {
            title: '6. الوحدات المؤسسية والقطاعية المتقدمة (مبرمجة ومفعّلة في enterprise-suite-2027.php)',
            rows: [
                { id: 'ent_projects_cc', reqFile: 'enterprise-suite-2027.php', name: '🏗️ إدارة المشاريع ومراكز الكلفة والموازنات التقديرية وانحرافها', priceUsd: 18, vals: ['no', 'no', 'ave', 'ave', 'ok', 'ok'] },
                { id: 'ent_fixed_assets', reqFile: 'enterprise-suite-2027.php', name: '🏢 نظام الأصول الثابتة وحساب الإهلاك الآلي السنوي والشهري', priceUsd: 15, vals: ['no', 'no', 'ave', 'ave', 'ok', 'ok'] },
                { id: 'ent_securities', reqFile: 'enterprise-suite-2027.php', name: '📜 إدارة الأوراق المالية والكمبيالات وخطابات الضمان البنكية', priceUsd: 18, vals: ['no', 'no', 'no', 'ave', 'ave', 'ok'] },
                { id: 'ent_installments', reqFile: 'enterprise-suite-2027.php', name: '📅 نظام تقسيط المبيعات وجدولة الأقساط الآلية', priceUsd: 15, vals: ['no', 'no', 'ave', 'ok', 'ok', 'ok'] },
                { id: 'ent_expiry_batch', reqFile: 'enterprise-suite-2027.php', name: '⏳ تتبع تواريخ الصلاحية وأرقام الدفعات (Batch & Expiry Radar)', priceUsd: 12, vals: ['no', 'ave', 'ave', 'ok', 'ok', 'ok'] },
                { id: 'ent_serial_imei', reqFile: 'enterprise-suite-2027.php', name: '🔢 تتبع الأرقام التسلسلية والضمان للأجهزة (Serial / IMEI Warranty)', priceUsd: 12, vals: ['no', 'ave', 'ave', 'ok', 'ok', 'ok'] },
                { id: 'ent_admin_office', reqFile: 'enterprise-suite-2027.php', name: '🏛️ المكتب الإداري الذكي (الوثائق والجوازات والتفاويض، الصادر والوارد، التعاميم، وفحص العهد قبل الإجازة + واتساب)', priceUsd: 15, vals: ['no', 'no', 'ave', 'ok', 'ok', 'ok'] }
            ]
        }
    ];

    // Progressive Marginal Discount Law for Multi-Branch Expansion (1 -> 1.00x, 2 -> 2.00x, 3 -> 2.75x, 4 -> 3.50x, 5+ -> 0.70x/0.60x)
    function calcProgressiveBranchFactor(n) {
        const q = Math.max(0, parseInt(n, 10) || 0);
        if (q === 0) return 0;
        if (q === 1) return 1.0;
        if (q === 2) return 2.0;
        if (q === 3) return 2.75;
        if (q === 4) return 3.50;
        if (q <= 8) return 3.50 + 0.70 * (q - 4);
        return 6.30 + 0.60 * (q - 8);
    }

    const COUNTERS = [
        { id: 'extra_branches', label: '🏛️ فروع تشغيلية إضافية (خصم توسع تدريجي: 3 فروع=2.75x • 4 فروع=3.5x)', unitUsd: 18, recurring: true, progressiveBranch: true },
        { id: 'extra_warehouses', label: '🏬 مستودعات إضافية فوق حد الباقة', unitUsd: 5, recurring: true },
        { id: 'extra_users', label: '👥 مستخدمون إضافيون فوق حد الباقة', unitUsd: 6, recurring: true },
        { id: 'extra_ocr', label: '🧾 باقات قراءة إشعارات OCR إضافية (×1000 إشعار)', unitUsd: 10, recurring: true },
        { id: 'training_remote', label: '🎓 ساعات تدريب إضافي عن بُعد (مرة واحدة)', unitUsd: 25, recurring: false },
        { id: 'training_onsite', label: '🏢 ساعات تدريب بمقر العميل (مرة واحدة)', unitUsd: 50, recurring: false },
        { id: 'workflow_setup', label: '📋 أيام تجهيز الدورة المستندية والترحيل (مرة واحدة)', unitUsd: 200, recurring: false }
    ];

    const DETAILED_SCREEN_SECTIONS = [
        {
            title: '🛒 1. شاشات المشتريات والموردين (مفصّلة شاشةً بشاشة)',
            rows: [
                { id: 'det_pur_inv', name: 'فواتير المشتريات الموحدة 2027 (نقدي وآجل وعملات متعددة)', priceUsd: 0, vals: ['ok','ok','ok','ok','ok','ok'] },
                { id: 'det_pur_rec', name: 'أذونات استلام المشتريات وفحص البضاعة الواردة (purchase-receipt)', priceUsd: 6, vals: ['no','ok','ok','ok','ok','ok'] },
                { id: 'det_pur_ret', name: 'مرتجعات المشتريات وإشعارات الخصم للموردين', priceUsd: 5, vals: ['ok','ok','ok','ok','ok','ok'] },
                { id: 'det_pur_pro', name: 'أوامر الشراء والفواتير المبدئية والضريبية وتوزيع تكاليف الشحن والجمارك', priceUsd: 8, vals: ['no','ave','ok','ok','ok','ok'] },
                { id: 'det_pur_rad', name: 'رادار أسعار المشتريات (اللمبة الثلاثية + تنبيه صعود وهبوط السعر AI)', priceUsd: 10, vals: ['no','ave','ave','ok','ok','ok'] }
            ]
        },
        {
            title: '💰 2. شاشات المبيعات والعملاء والتسليم (مفصّلة شاشةً بشاشة)',
            rows: [
                { id: 'det_sal_inv', name: 'فواتير المبيعات الموحدة 2027 + البيع المباشر الكاشير (POS)', priceUsd: 0, vals: ['ok','ok','ok','ok','ok','ok'] },
                { id: 'det_sal_ret', name: 'مرتجعات المبيعات والفواتير المبدئية وعروض الأسعار', priceUsd: 5, vals: ['ok','ok','ok','ok','ok','ok'] },
                { id: 'det_sal_del', name: 'أذونات التسليم، الحجوزات، وصرف البضاعة المعلقة للعملاء (Smart Logistics)', priceUsd: 10, vals: ['no','ave','ok','ok','ok','ok'] },
                { id: 'det_sal_inst', name: 'نظام تقسيط المبيعات وجدولة الأقساط الآلية', priceUsd: 12, vals: ['no','no','ave','ok','ok','ok'] },
                { id: 'det_sal_port', name: 'بوابة العملاء والموردين الذاتية (كشف حساب + فواتير PDF + رفع إشعار سداد)', priceUsd: 15, vals: ['no','no','ave','ave','ok','ok'] }
            ]
        },
        {
            title: '🏭 3. شاشات المخازن والمستودعات والجرد (مفصّلة شاشةً بشاشة)',
            rows: [
                { id: 'det_wh_tri', name: 'الأرصدة الثلاثية الذكية لكل مخزن (فعلي / متاح / معلق) وبطاقة الصنف', priceUsd: 0, vals: ['1 مخزن','2 مخزن','5 مخازن','10 مخازن','15 مخزن','مفتوح ∞'] },
                { id: 'det_wh_trn', name: 'المناقلة بين المستودعات، الجرد الفعلي، التسوية الجردية، وطباعة الباركود', priceUsd: 8, vals: ['no','ok','ok','ok','ok','ok'] },
                { id: 'det_wh_exp', name: 'تتبع تواريخ الصلاحية والدفعات (Batch/Expiry) والأرقام التسلسلية والضمان (IMEI)', priceUsd: 12, vals: ['no','ave','ave','ok','ok','ok'] }
            ]
        },
        {
            title: '🏦 4. شاشات المحاسبة والخزينة والبنوك والوحدات المؤسسية',
            rows: [
                { id: 'det_acc_vch', name: 'سندات القبض والصرف (فردي ومجمع وشامل) وحركة الصناديق والبنوك', priceUsd: 0, vals: ['ok','ok','ok','ok','ok','ok'] },
                { id: 'det_acc_chk', name: 'التحويلات بين الصناديق والبنوك ودورة الشيكات وكاشف الشيكات', priceUsd: 10, vals: ['no','ave','ok','ok','ok','ok'] },
                { id: 'det_acc_ocr', name: 'الشاشة الثلاثية وقارئ إشعارات التحويل البنكي بالذكاء الاصطناعي (OCR + واتساب)', priceUsd: 15, vals: ['20 إشعار','100 إشعار','250 إشعار','1000 إشعار','3500 إشعار','مفتوح ∞'] },
                { id: 'det_acc_rec', name: 'المطابقة البنكية بالذكاء الاصطناعي + دليل الحسابات والأستاذ العام والميزانية', priceUsd: 12, vals: ['أساسي','أساسي','متقدم','ok','ok','ok'] },
                { id: 'det_acc_ent', name: 'الرواتب والأجور + المشاريع ومراكز الكلفة + الأصول الثابتة والإهلاك + المكتب الإداري', priceUsd: 18, vals: ['no','no','ave','ave','ok','ok'] }
            ]
        },
        {
            title: '📈 5. التقارير التفصيلية والتحليلية والذكاء الاصطناعي (اختر التقارير المطلوبة)',
            rows: [
                { id: 'det_rep_day', name: 'تقارير المبيعات والمشتريات اليومية، الأرباح والخسائر، وميزان المراجعة', priceUsd: 0, vals: ['ok','ok','ok','ok','ok','ok'] },
                { id: 'det_rep_crm', name: 'كشف الحساب الفوري، دفتر الذمم، أعمار الديون، وتقارير ربحية العملاء والموردين', priceUsd: 8, vals: ['أساسي','ok','ok','ok','ok','ok'] },
                { id: 'det_rep_inv20', name: 'موسوعة تقارير المخزون الـ 20 (الراكد، الدوران، ABC، GMROII، الفاقد، المحاكاة)', priceUsd: 15, vals: ['no','no','ave','ave','ok','ok'] },
                { id: 'det_rep_cf', name: 'التدفقات النقدية، توقعات السيولة، نقطة التعادل، الجرد السنوي وتقرير الزكاة', priceUsd: 12, vals: ['no','no','no','ave','ok','ok'] },
                { id: 'det_rep_ai', name: 'التنبؤ بالمبيعات AI، تحليل تسرب العملاء، المستشار المالي، وبورصة السيطرة للحديد', priceUsd: 20, vals: ['no','no','no','ave','ok','ok'] }
            ]
        },
        {
            title: '🔔 6. التنبيهات الذكية والحارس الأمين (مرتّبة حسب كل مستوى وباقة)',
            rows: [
                { id: 'det_alr_min', name: 'تنبيهات حد الطلب ونفاذ المخزون وتنبيهات انتهاء الصلاحية الأساسية', priceUsd: 0, vals: ['ok','ok','ok','ok','ok','ok'] },
                { id: 'det_alr_due', name: 'تنبيهات استحقاق الشيكات والفواتير الآجلة وتجاوز الحد الائتماني للعميل', priceUsd: 6, vals: ['no','ok','ok','ok','ok','ok'] },
                { id: 'det_alr_prc', name: 'تنبيهات البيع بأقل من التكلفة وانحراف أسعار الشراء والخصومات الاستثنائية', priceUsd: 8, vals: ['no','ave','ok','ok','ok','ok'] },
                { id: 'det_alr_wa', name: 'تنبيهات واتساب الفورية للمدراء والموظفين + عكس الإشعارات والترابط التبادلي للهواتف', priceUsd: 12, vals: ['no','ave','ave','ok','ok','ok'] },
                { id: 'det_alr_sod', name: 'تنبيهات منع الإخراج بالسالب، فصل المهام (SoD)، منع التعديل بأثر رجعي و2FA', priceUsd: 14, vals: ['no','no','ok','ok','ok','ok'] },
                { id: 'det_alr_g40', name: '👑 الحارس الأمين الكامل (40 مؤشراً) + كشف التزوير في صور الإشعارات + التجميد السلوكي AI', priceUsd: 25, vals: ['no','no','no','ave','ave','ok'] }
            ]
        }
    ];

    let state = {
        billingCycle: 'monthly',
        currency: 'USD',
        deviceEdition: 'both', // mobile_only (0.65x) | desktop_only (0.80x) | both (1.00x)
        matrixViewMode: 'summary', // summary | detailed
        selectedTierId: 'smart',
        currentTierId: 'smart',
        selectedAddons: new Set(),
        customSelectedFeatures: new Set(['det_pur_inv','det_sal_inv','det_wh_tri','det_acc_vch','det_rep_day','det_alr_min']),
        counters: { extra_branches: 0, extra_warehouses: 0, extra_users: 0, extra_ocr: 0, training_remote: 0, training_onsite: 0, workflow_setup: 0 },
        contractData: null
    };
    const DEV_MULT = { mobile_only: 0.65, desktop_only: 0.80, both: 1.0 };
    const DEV_LABELS = { mobile_only: '📱 الجوال فقط (-35%)', desktop_only: '💻 اللابتوب فقط (-20%)', both: '📱💻 جوال + لابتوب' };

    function getSaasManagedTid() {
        const sp = new URLSearchParams(window.location.search);
        const s = sp.get('saas_tenant_id');
        return (s && Number(s) > 0) ? String(Number(s)) : '';
    }
    function getTid() {
        const st = getSaasManagedTid();
        if (st) return st;
        try { const u = JSON.parse(localStorage.getItem('user') || '{}'); if (u && u.tenant_id) return String(u.tenant_id); } catch (e) {}
        return String(localStorage.getItem('currentTenantId') || '');
    }

    function isPricesHiddenForTenant() {
        const isSaasPreview = window.location.search.includes('saas_preview=1') || !!getSaasManagedTid();
        return !!(masterCfg && masterCfg.hide_prices_from_tenants && !isSaasPreview);
    }

    function fmtMoney(usdVal) {
        if (isPricesHiddenForTenant()) return 'عرض سعر مخصص';
        const cur = CURRENCIES[state.currency] || CURRENCIES.USD;
        const val = usdVal * cur.rate;
        return val.toLocaleString('en-US', { minimumFractionDigits: cur.dec, maximumFractionDigits: cur.dec }) + ' ' + cur.symbol;
    }

    function getActiveTiersList() {
        return state.deviceEdition === 'mobile_only' ? MOBILE_TIERS : TIERS;
    }
    function getActiveSectionsList() {
        const verified = (state.contractData && state.contractData.contract && Array.isArray(state.contractData.contract.verified_files)) ? state.contractData.contract.verified_files : null;
        let rawSecs;
        if (state.matrixViewMode === 'detailed') {
            rawSecs = state.deviceEdition === 'mobile_only'
                ? DETAILED_SCREEN_SECTIONS.map(sec => ({ title: sec.title, rows: sec.rows.map(r => ({ id: 'mob_' + r.id, reqFile: r.reqFile, name: r.name, priceUsd: r.priceUsd, vals: [r.vals[0], r.vals[1], r.vals[3], r.vals[4], r.vals[5]] })) }))
                : DETAILED_SCREEN_SECTIONS;
        } else {
            rawSecs = state.deviceEdition === 'mobile_only' ? buildFullMobileSections() : MATRIX_SECTIONS;
        }
        if (!verified || verified.length === 0) return rawSecs;
        return rawSecs.map(sec => ({
            title: sec.title,
            rows: sec.rows.filter(r => !r.reqFile || verified.includes(r.reqFile))
        })).filter(sec => sec.rows.length > 0);
    }

    function calcTierTotalUsd(tierObj) {
        const mult = getCycleMult();
        const dMult = state.deviceEdition === 'mobile_only' ? 1.0 : (DEV_MULT[state.deviceEdition] || 1);
        let recurring = tierObj.monthlyUsd * dMult;
        const scaleRatio = (Number(masterCfg.ultra_anchor_usd || 300) / 300);
        const activeTiers = getActiveTiersList();
        getActiveSectionsList().forEach(sec => {
            sec.rows.forEach(r => {
                const tIdx = activeTiers.findIndex(t => t.id === tierObj.id);
                if (tIdx > -1 && r.vals[tIdx] === 'ave' && state.selectedAddons.has(r.id)) {
                    recurring += (r.priceUsd * scaleRatio);
                }
            });
        });
        let oneTime = 0;
        const devBrMult = DEV_MULT[state.deviceEdition] || 1.0;
        COUNTERS.forEach(c => {
            const qty = state.counters[c.id] || 0;
            if (qty > 0) {
                const effQty = c.progressiveBranch ? calcProgressiveBranchFactor(qty) : qty;
                const rawUnit = c.progressiveBranch ? Number(masterCfg.branch_unit_usd || c.unitUsd || 18) : c.unitUsd;
                const trackMult = c.progressiveBranch ? devBrMult : 1.0;
                if (c.recurring) recurring += effQty * (rawUnit * scaleRatio * trackMult);
                else oneTime += effQty * (rawUnit * scaleRatio);
            }
        });
        return { recurringPeriod: recurring * mult, oneTime, grand: (recurring * mult) + oneTime };
    }

    function inferCurrentTier(matrix, maxUsers) {
        const o = Number(matrix.ops_level || 3), r = Number(matrix.reports_level || 3), a = Number(matrix.alerts_level || 3);
        const aiAll = Number(matrix.ops_ai ?? 1) && Number(matrix.reports_ai ?? 1) && Number(matrix.alerts_ai ?? 1);
        if (o >= 3 && r >= 3 && a >= 3 && aiAll) return 'ultra';
        if (o >= 3 && r >= 3) return 'pro';
        if (o >= 2 && r >= 2 && a >= 2) return 'smart';
        if (r >= 2 || Number(maxUsers || 0) >= 5) return 'core';
        if (Number(maxUsers || 0) >= 2) return 'lite';
        return 'free';
    }

    async function loadLiveContract() {
        const tid = getTid();
        let data = null;
        try {
            const r = await fetch('api/permissions-ai-governance.php?action=tenant_contract&tenant_id=' + encodeURIComponent(tid));
            data = await r.json();
        } catch (e) {}
        state.contractData = data;
        if (data && data.master_contract) {
            masterCfg = Object.assign({}, masterCfg, data.master_contract);
            if (data.master_contract.default_currency && CURRENCIES[data.master_contract.default_currency]) {
                state.currency = data.master_contract.default_currency;
                const cSel = document.getElementById('pkg-currency-sel');
                if (cSel) cSel.value = state.currency;
            }
        }
        applyMasterRatiosToTiers();

        const c = (data && data.contract) || { company_name: 'منشأتك الحالية', status: 'active', valid_until: 'ساري', max_users: 5, active_users: 1, pending_upgrades: [] };
        const m = (data && data.matrix) || { ops_level: 3, ops_ai: 1, reports_level: 3, reports_ai: 1, alerts_level: 3, alerts_ai: 1, device_access: 'both' };
        const ai = (data && data.ai) || { ocr_quota_limit: -1, ocr_quota_used: 0 };

        state.currentTierId = inferCurrentTier(m, c.max_users);
        const curTier = TIERS.find(t => t.id === state.currentTierId) || TIERS[3];
        const nextIdx = Math.min(TIERS.length - 1, TIERS.findIndex(t => t.id === state.currentTierId) + 1);
        state.selectedTierId = TIERS[nextIdx].id;

        const badge = document.getElementById('pkg-active-tier-badge');
        if (badge) badge.textContent = `باقتك الحالية: ${curTier.name} (${curTier.en})`;

        const grid = document.getElementById('pkg-contract-summary-grid');
        if (grid) {
            const devTxt = m.device_access === 'mobile_only' ? '📱 جوال فقط' : (m.device_access === 'desktop_only' ? '💻 لابتوب فقط' : '📱💻 جوال + لابتوب');
            grid.innerHTML = `
                <div class="pkg-stat-box"><div class="pkg-stat-lbl">🏢 المنشأة وحالة الاشتراك</div><div class="pkg-stat-val">${c.company_name || 'المنشأة'} <span style="font-size:0.8rem;color:#10b981;">(${c.status === 'active' ? 'نشط' : c.status})</span></div></div>
                <div class="pkg-stat-box"><div class="pkg-stat-lbl">⚙️ العمليات | 📊 التقارير | 🔔 التنبيهات</div><div class="pkg-stat-val" style="font-size:1.05rem;">م${m.ops_level}${m.ops_ai ? '🤖' : ''} | م${m.reports_level}${m.reports_ai ? '🤖' : ''} | م${m.alerts_level}${m.alerts_ai ? '🤖' : ''}</div></div>
                <div class="pkg-stat-box"><div class="pkg-stat-lbl">👥 المستخدمون وبيئة الأجهزة</div><div class="pkg-stat-val" style="font-size:1.05rem;">${c.active_users} / ${c.max_users || '∞'} — ${devTxt}</div></div>
                <div class="pkg-stat-box"><div class="pkg-stat-lbl">🧾 استهلاك الـ OCR | الانتهاء</div><div class="pkg-stat-val" style="font-size:1.05rem;">${ai.ocr_quota_used} / ${ai.ocr_quota_limit < 0 ? 'مفتوح' : ai.ocr_quota_limit} — ${c.valid_until ? String(c.valid_until).slice(0, 10) : 'مفتوح'}</div></div>
            `;
        }

        const pendBar = document.getElementById('pkg-pending-upgrades-bar');
        if (pendBar) {
            const alerts = [];
            if (c.max_users > 0 && (c.active_users / c.max_users) >= 0.8) alerts.push(`⚠️ إنذار أتمتة وقائية: استهلكت ${Math.round((c.active_users / c.max_users) * 100)}% من سقف المستخدمين (${c.active_users}/${c.max_users}) — يوصى بالترقية قبل التوقف.`);
            if (ai.ocr_quota_limit > 0 && (ai.ocr_quota_used / ai.ocr_quota_limit) >= 0.8) alerts.push(`⚠️ إنذار OCR وقائي: استهلكت ${ai.ocr_quota_used}/${ai.ocr_quota_limit} إشعار ذكي.`);
            if (c.valid_until) {
                const daysLeft = Math.ceil((new Date(String(c.valid_until).replace(/-/g, '/')).getTime() - Date.now()) / 86400000);
                if (daysLeft >= 0 && daysLeft <= 14) alerts.push(`⏳ إنذار انتهاء العقد الوقائي: متبقي (${daysLeft}) يوماً فقط على تجديد الاشتراك.`);
            }
            let h = alerts.map(a => `<div style="padding:8px 14px;border-radius:10px;background:rgba(245,158,11,0.16);border:1.5px solid #f59e0b;font-weight:900;font-size:0.86rem;margin-bottom:6px;">${a}</div>`).join('');
            if (Array.isArray(c.active_promo_trials) && c.active_promo_trials.length > 0) {
                c.active_promo_trials.forEach(pr => {
                    const dLeft = Math.max(1, Math.ceil((new Date(String(pr.expires_at).replace(/-/g, '/')).getTime() - Date.now()) / 86400000));
                    h += `<div style="padding:10px 14px;border-radius:12px;background:linear-gradient(135deg,rgba(168,85,247,0.22),rgba(14,165,233,0.18));border:2px solid #c084fc;font-weight:900;font-size:0.88rem;margin-bottom:8px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                        <div>🎁 عرض ذكي وتجربة مفعّلة لمنشأتك: <strong>${pr.feature_title || pr.feature_id}</strong> مفتوحة مجاناً لمدة (${dLeft}) يوم — ${pr.promo_message || ''} ${pr.discount_pct > 0 ? '<span style="color:#fde047;">(خصم خاص ' + pr.discount_pct + '% عند الترقية!)</span>' : ''}</div>
                        <button type="button" onclick="window.selectTargetTier('${pr.target_tier || 'smart'}');window.submitInstantUpgradeRequest();" style="background:#10b981;color:#fff;border:none;padding:6px 14px;border-radius:8px;font-weight:900;cursor:pointer;">⚡ اشترك الآن واحتفظ بالميزة</button>
                    </div>`;
                });
            }
            if (Array.isArray(c.pending_upgrades) && c.pending_upgrades.length > 0) {
                const last = c.pending_upgrades[0];
                const tName = (TIERS.find(t => t.id === last.target_tier) || { name: last.target_tier }).name;
                h += `<div style="padding:8px 14px;border-radius:10px;background:rgba(16,185,129,0.14);border:1.5px solid #10b981;font-weight:900;font-size:0.86rem;">📨 آخر طلب ترقية مسجل: <strong>${tName}</strong> (${last.billing_cycle === 'annual' ? 'سنوي' : 'شهري'}) بقيمة <strong>${last.total_amount} ${last.currency}</strong> — الحالة: <span style="color:#fbbf24;">${last.status === 'pending' ? 'بانتظار الاعتماد والتفعيل الآلي' : '✅ معتمد ومفعّل'}</span></div>`;
            }
            pendBar.innerHTML = h;
        }

        window.renderPackagesMatrixTable();
        renderCountersGrid();
        renderSla9TiersTable();
        loadGrowthGuardian();
        renderStickyFooter();
    }

    function renderSla9TiersTable() {
        const tbl = document.getElementById('alsaytara-sla-9tier-matrix');
        if (!tbl) return;
        const slaUsd = [150, 200, 350, 500, 900, 1200, 2000, 3000, 5000];
        const names = ['الأول', 'الثاني', 'الثالث', 'الرابع', 'الخامس', 'السادس', 'السابع', 'الثامن', 'التاسع 👑'];
        const rows = [
            ['تحديثات سحابية فورية للنظام والذكاء الاصطناعي', '✅','✅','✅','✅','✅','✅','✅','✅','✅'],
            ['جلسات مراجعة وإقفال السنة المالية عن بُعد/ميداني', 'تدريب','تدريب','✅ 1','✅ 3','✅ 6','✅ 8','✅ 12','✅ 16','✅ 20'],
            ['ساعات التدريب الإضافية الممنوحة للمنشأة سنوياً', '—','—','4 س','8 س','10 س','12 س','14 س','16 س','18 س'],
            ['دعم فني عبر الهاتف وواتساب والإنترنت', '2 س','4 س','8 س','12 س','مفتوح','مفتوح','مفتوح','مفتوح','مفتوح 24/7'],
            ['مراقبة وأرشفة النسخ الاحتياطية السحابية المشفرة', '—','—','—','—','—','—','—','✅','✅ + خادم بديل'],
            ['خصم على ساعات التخصيص والدعم الخارجي', '2.5%','5%','7.5%','10%','12.5%','15%','17.5%','20%','25%']
        ];
        tbl.innerHTML = '<thead><tr><th style="text-align:right;padding-right:14px;">بنود عقد الصيانة السنوي (SLA)</th>' +
            names.map((n, i) => `<th>المستوى ${n}<div style="color:#fbbf24;font-size:0.85rem;margin-top:3px;">${fmtMoney(slaUsd[i])}/سنة</div></th>`).join('') +
            '</tr></thead><tbody>' +
            rows.map(r => `<tr><td class="feat-col">${r[0]}</td>` + r.slice(1).map(v => `<td>${v}</td>`).join('') + '</tr>').join('') + '</tbody>';
    }

    window.renderPackagesMatrixTable = function() {
        const tbl = document.getElementById('alsaytara-6tier-matrix');
        if (!tbl) return;
        const q = String(document.getElementById('pkg-feature-search')?.value || '').trim().toLowerCase();
        const cycleLbl = getCycleLabel();
        const mult = getCycleMult();
        const scaleRatio = (Number(masterCfg.ultra_anchor_usd || 300) / 300);

        if (state.matrixViewMode === 'custom') {
            let customMonthly = 0;
            const dMult = DEV_MULT[state.deviceEdition] || 1;
            let thead = `<thead><tr><th style="text-align:right;padding-right:12px;">🛠️ اختر الشاشات والتقارير والتنبيهات المطلوبة لمنشأتك (التسعير ديناميكي من مرجع ألترا)</th><th>السعر للفترة</th><th>اختيارك</th></tr></thead><tbody>`;
            let body = '';
            DETAILED_SCREEN_SECTIONS.forEach(sec => {
                const matched = sec.rows.filter(r => !q || r.name.toLowerCase().includes(q) || sec.title.toLowerCase().includes(q));
                if (!matched.length) return;
                body += `<tr class="pkg-sec-row"><td colspan="3">${sec.title}</td></tr>`;
                matched.forEach(r => {
                    const checked = state.customSelectedFeatures.has(r.id);
                    const unitMonthly = r.priceUsd * scaleRatio * dMult;
                    if (checked) customMonthly += unitMonthly;
                    const priceStr = r.priceUsd > 0 ? fmtMoney(unitMonthly * mult) : '✅ أساسي مجاناً';
                    body += `<tr><td class="feat-col">${r.name}</td><td style="color:#fcd34d;font-weight:900;">${priceStr}</td><td><label class="cell-ave" style="${checked ? 'background:rgba(16,185,129,0.22);border-color:#34d399;color:#ffffff;' : ''}"><input type="checkbox" ${checked ? 'checked' : ''} onchange="window.toggleCustomFeature('${r.id}', this.checked)" style="accent-color:#10b981;"> ${checked ? '✅ مختار' : '+ أضف'}</label></td></tr>`;
                });
            });
            state._customMonthlyUsd = customMonthly;
            tbl.innerHTML = thead + body + '</tbody>';
            return;
        }

        const activeTiers = getActiveTiersList();
        const activeSecs = getActiveSectionsList();
        if (!activeTiers.some(t => t.id === state.selectedTierId)) state.selectedTierId = 'smart';
        const colSpanCount = activeTiers.length + 2;

        let thead = `<thead><tr><th style="text-align:right;padding-right:16px;">الخصائص الفعلية المفعّلة في «السيطرة» (100% مطابقة برمجية)</th><th style="color:#fcd34d;">الإفرادي<br>(Ave.)</th>`;
        activeTiers.forEach(t => {
            const isCur = t.id === state.currentTierId;
            const isSel = t.id === state.selectedTierId;
            const dMult = state.deviceEdition === 'mobile_only' ? 1.0 : (DEV_MULT[state.deviceEdition] || 1);
            const basePeriod = t.monthlyUsd * dMult * mult;
            const pctTxt = state.deviceEdition === 'mobile_only' ? ((masterCfg.mobile_ratios||{})[t.id]||0) : ((masterCfg.ratios||{})[t.id]||0);
            const titleTone = t.id === 'ultra' ? 'is-gold' : (t.id === 'smart' ? 'is-sky' : '');
            const topAccent = t.id === 'ultra' ? '#fcd34d' : (t.id === 'smart' ? '#7dd3fc' : 'rgba(255,255,255,0.45)');
            thead += `<th class="${isSel ? 'pkg-tier-col-active' : ''}" onclick="window.selectTargetTier('${t.id}')" style="cursor:pointer;border-top:4px solid ${topAccent};">
                <div class="pkg-tier-title ${titleTone}">${t.name}</div>
                <div style="font-size:0.8rem;opacity:0.9;margin:3px 0;color:${isCur ? '#fcd34d' : 'inherit'};">${isCur ? '✅ باقتك الحالية' : t.badge} ${(!isPricesHiddenForTenant() && pctTxt > 0) ? '(' + pctTxt + '%)' : ''}</div>
                <div style="font-size:1.06rem;font-weight:900;margin-top:4px;color:${t.id === 'ultra' ? '#fcd34d' : 'inherit'};">${t.monthlyUsd === 0 ? 'مجاناً' : (isPricesHiddenForTenant() ? '💬 اطلب عرض سعر' : fmtMoney(basePeriod) + ' <span style="font-size:0.75rem;opacity:0.85;">' + cycleLbl + '</span>')}</div>
            </th>`;
        });
        thead += `</tr></thead><tbody>`;

        const saasTid = getSaasManagedTid();
        const tenantOv = (state.contractData && state.contractData.tenant_feature_overrides) || {};
        let body = '';
        activeSecs.forEach(sec => {
            const matchedRows = sec.rows.filter(r => !q || r.name.toLowerCase().includes(q) || sec.title.toLowerCase().includes(q));
            if (matchedRows.length === 0) return;
            body += `<tr class="pkg-sec-row"><td colspan="${colSpanCount}">${sec.title}</td></tr>`;
            matchedRows.forEach(r => {
                const ovMap = (masterCfg && masterCfg.feature_overrides && masterCfg.feature_overrides[r.id]) || null;
                const tCustom = tenantOv[r.id] || '';
                const activeTrials = ((state.contractData && state.contractData.contract && state.contractData.contract.active_promo_trials) || []);
                const hasTrial = activeTrials.some(pt => pt.feature_id === r.id);
                const addonPriceDisp = r.priceUsd > 0 ? fmtMoney(r.priceUsd * scaleRatio * mult) : '—';
                const saasBtn = saasTid ? `<button type="button" class="pkg-saas-toggle-btn ${tCustom === 'open' ? 'is-open' : (tCustom === 'locked' ? 'is-locked' : '')}" onclick="window.toggleSaasTenantFeature('${r.id}','${tCustom === 'open' ? 'locked' : (tCustom === 'locked' ? 'default' : 'open')}')">${tCustom === 'open' ? '🔓 مفتوحة للشركة' : (tCustom === 'locked' ? '🔒 مقفولة للشركة' : '⚙️ تخصيص للشركة')}</button>` : '';
                body += `<tr><td class="feat-col">${r.name} ${saasBtn} ${hasTrial ? '<span style="background:#7c3aed;color:#fff;padding:2px 8px;border-radius:99px;font-size:0.75rem;margin-right:6px;">🎁 مفعّلة لك للتجربة</span>' : ''}</td><td style="color:#fcd34d;font-weight:900;">${addonPriceDisp}</td>`;
                activeTiers.forEach((t, idx) => {
                    const v = (ovMap && ovMap[t.id]) ? ovMap[t.id] : r.vals[idx];
                    const isSel = t.id === state.selectedTierId;
                    let cell = '';
                    if (tCustom === 'open' && t.id === state.currentTierId) cell = '<span class="pkg-val-pill is-gold">🔓 مفعّلة للشركة</span>';
                    else if (tCustom === 'locked' && t.id === state.currentTierId) cell = '<span class="cell-no">🔒 مقفولة من SaaS</span>';
                    else if (hasTrial && t.id === state.currentTierId && v !== 'ok') cell = '<span class="pkg-val-pill is-gold">🎁 تجربة نشطة</span>';
                    else if (v === 'ok') cell = '<span class="cell-ok">✅ مشمول</span>';
                    else if (v === 'no') cell = '<span class="cell-no">🔒 —</span>';
                    else if (v === 'ave') {
                        const checked = state.selectedAddons.has(r.id);
                        cell = `<label class="cell-ave" title="إضافة مفردة اختيارية (Ave.)"><input type="checkbox" ${checked ? 'checked' : ''} onchange="window.togglePkgAddon('${r.id}', this.checked)" style="accent-color:#f59e0b;"> + إضافة</label>`;
                    } else {
                        const pillTone = t.id === 'ultra' ? 'is-gold' : (t.id === 'smart' ? 'is-sky' : '');
                        cell = `<span class="pkg-val-pill ${pillTone}">${v}</span>`;
                    }
                    body += `<td class="${isSel ? 'pkg-tier-col-active' : ''}">${cell}</td>`;
                });
                body += `</tr>`;
            });
        });

        tbl.innerHTML = thead + body + '</tbody>';
    };

    function renderCountersGrid() {
        const box = document.getElementById('pkg-counters-grid');
        if (!box) return;
        const mult = getCycleMult();
        const scaleRatio = (Number(masterCfg.ultra_anchor_usd || 300) / 300);
        const devBrMult = DEV_MULT[state.deviceEdition] || 1.0;
        box.innerHTML = COUNTERS.map(c => {
            const qty = state.counters[c.id] || 0;
            const cycMult = c.recurring ? mult : 1;
            const rawUnit = c.progressiveBranch ? Number(masterCfg.branch_unit_usd || c.unitUsd || 18) : c.unitUsd;
            const unitBase = rawUnit * scaleRatio * (c.progressiveBranch ? devBrMult : 1.0) * cycMult;
            const unitDisp = fmtMoney(unitBase);
            let subInfo = `${unitDisp} ${c.recurring ? getCycleLabel() : '(مرة واحدة)'}`;
            if (c.progressiveBranch) {
                const f = calcProgressiveBranchFactor(qty);
                const subTot = fmtMoney(f * unitBase);
                const savePct = qty >= 3 ? Math.round((1 - (f / qty)) * 1000) / 10 : 0;
                subInfo = `الفرع الأول: ${unitDisp}${getCycleLabel()} • الإجمالي لـ (${qty}): <span style="color:#34d399;">${subTot}</span>${savePct > 0 ? ' (خصم توسع -' + savePct + '% 🎁)' : ' (خصم تدريجي من الفرع 3+)'}`;
            }
            return `<div class="pkg-stat-box" style="display:flex;justify-content:space-between;align-items:center;gap:8px;${c.progressiveBranch ? 'border-color:#fbbf24;background:linear-gradient(135deg,rgba(251,191,36,0.12),rgba(11,17,32,0.85));' : ''}">
                <div>
                    <div style="font-weight:900;font-size:0.88rem;">${c.label}</div>
                    <div style="font-size:0.78rem;color:#fbbf24;font-weight:800;">${subInfo}</div>
                </div>
                <div class="pkg-counter-box">
                    <button type="button" class="pkg-cnt-btn" onclick="window.stepPkgCounter('${c.id}',-1)">−</button>
                    <strong style="min-width:24px;text-align:center;">${qty}</strong>
                    <button type="button" class="pkg-cnt-btn" onclick="window.stepPkgCounter('${c.id}',1)">+</button>
                </div>
            </div>`;
        }).join('');
        const topBr = document.getElementById('pkg-top-branches-calculator-bar');
        if (topBr) {
            const bQty = state.counters.extra_branches || 0;
            const rawB = Number(masterCfg.branch_unit_usd || 18);
            const bUnit = rawB * scaleRatio * (DEV_MULT[state.deviceEdition] || 1.0) * mult;
            const bFac = calcProgressiveBranchFactor(bQty);
            const bTot = fmtMoney(bFac * bUnit);
            const bSave = bQty >= 3 ? Math.round((1 - (bFac / bQty)) * 1000) / 10 : 0;
            topBr.innerHTML = `<div>
                <div style="font-weight:900;font-size:0.98rem;color:#fde68a;">🏛️ زيادة الفروع وقيمتها المالية في العقد (${DEV_LABELS[state.deviceEdition]} • ${getCycleLabel().replace('/','')})</div>
                <div style="font-size:0.84rem;font-weight:800;margin-top:3px;">قيمة الفرع الإضافي الواحد: <strong style="color:#38bdf8;">${fmtMoney(bUnit)}${getCycleLabel()}</strong> • الفروع المضافة: <strong style="color:#fde047;">${bQty}</strong> • الزيادة المضافة لقيمة البرنامج: <strong style="color:#34d399;">+${bTot}</strong>${bSave > 0 ? ` <span style="color:#34d399;">(خصم التوسع المتدرج -${bSave}% 🎁)</span>` : ' <span style="opacity:0.82;">(3 فروع=2.75× • 4 فروع=3.5×)</span>'}</div>
            </div>
            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                ${[0,1,2,3,4,5].map(n => `<button type="button" class="pkg-pill-btn ${bQty===n?'active':''}" style="padding:5px 11px;font-size:0.8rem;" onclick="window.stepPkgCounter('extra_branches',${n - bQty})">${n===0?'بدون إضافي':('+'+n+' فروع')}</button>`).join('')}
                <div class="pkg-counter-box">
                    <button type="button" class="pkg-cnt-btn" onclick="window.stepPkgCounter('extra_branches',-1)">−</button>
                    <strong style="min-width:26px;text-align:center;">${bQty}</strong>
                    <button type="button" class="pkg-cnt-btn" onclick="window.stepPkgCounter('extra_branches',1)">+</button>
                </div>
            </div>`;
        }
    }

    function renderStickyFooter() {
        const chipsBox = document.getElementById('pkg-footer-tier-chips');
        const totBox = document.getElementById('pkg-selected-total-display');
        if (!chipsBox || !totBox) return;

        if (state.matrixViewMode === 'custom') {
            const mult = getCycleMult();
            const scaleRatio = (Number(masterCfg.ultra_anchor_usd || 300) / 300);
            const dMult = DEV_MULT[state.deviceEdition] || 1;
            let recUsd = 0, oneTime = 0;
            DETAILED_SCREEN_SECTIONS.forEach(s => s.rows.forEach(r => { if (state.customSelectedFeatures.has(r.id)) recUsd += r.priceUsd * scaleRatio * dMult; }));
            COUNTERS.forEach(c => { const qty = state.counters[c.id] || 0; if (qty > 0) { const effQty = c.progressiveBranch ? calcProgressiveBranchFactor(qty) : qty; if (c.recurring) recUsd += effQty * (c.unitUsd * scaleRatio); else oneTime += effQty * (c.unitUsd * scaleRatio); } });
            const grand = (recUsd * mult) + oneTime;
            chipsBox.innerHTML = `<div class="pkg-tier-chip selected"><div class="pkg-tier-chip-name is-gold">🛠️ باقتك الخاصة (تفصيل)</div><div class="pkg-tier-chip-price">${fmtMoney(grand)}</div></div>`;
            totBox.innerHTML = `باقتك الخاصة: <span style="color:#34d399;">${state.customSelectedFeatures.size} ميزة مختارة</span> (${DEV_LABELS[state.deviceEdition]}) = <span style="color:#fcd34d;">${fmtMoney(grand)}</span>`;
            return;
        }

        const activeTiers = getActiveTiersList();
        chipsBox.innerHTML = activeTiers.map(t => {
            const totals = calcTierTotalUsd(t);
            const isSel = t.id === state.selectedTierId;
            const tone = t.id === 'ultra' ? 'is-gold' : (t.id === 'smart' ? 'is-sky' : '');
            return `<div class="pkg-tier-chip ${isSel ? 'selected' : ''}" onclick="window.selectTargetTier('${t.id}')">
                <div class="pkg-tier-chip-name ${tone}">${t.name}</div>
                <div class="pkg-tier-chip-price">${totals.grand === 0 ? 'مجاناً' : fmtMoney(totals.grand)}</div>
            </div>`;
        }).join('');

        const selTier = activeTiers.find(t => t.id === state.selectedTierId) || activeTiers[2] || activeTiers[0];
        const selTotals = calcTierTotalUsd(selTier);
        const brExtraCnt = state.counters.extra_branches || 0;
        totBox.innerHTML = `المختار: <span style="color:#7dd3fc;">${selTier.name}</span> (${DEV_LABELS[state.deviceEdition]}${brExtraCnt > 0 ? ' + ' + brExtraCnt + ' فروع إضافية' : ''}) = <span style="color:#fcd34d;">${fmtMoney(selTotals.grand)}</span>`;

        const saasBar = document.getElementById('pkg-saas-tenant-control-bar');
        const saasTid = getSaasManagedTid();
        if (saasBar && saasTid) {
            const cName = (state.contractData && state.contractData.contract && state.contractData.contract.company_name) || ('منشأة #' + saasTid);
            saasBar.style.display = 'flex';
            saasBar.style.justifyContent = 'space-between';
            saasBar.style.alignItems = 'center';
            saasBar.style.flexWrap = 'wrap';
            saasBar.style.gap = '10px';
            saasBar.innerHTML = `<div style="font-weight:900;color:#ffffff;font-size:0.95rem;">🏢 تحكم الـ SaaS المباشر للمنشأة: <span style="color:#fcd34d;">${cName} (#${saasTid})</span> — خصص الباقة وسقف الفروع المسموح استنساخها</div>
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                    <label style="font-size:0.82rem;font-weight:900;color:#fde68a;">🏛️ سقف الفروع: <input id="saas-max-branches-inp" type="number" min="1" max="999" value="3" class="pkg-input" style="width:66px;padding:5px 8px;"></label>
                    <button type="button" class="pkg-cta-btn" style="background:#7c3aed;color:#fff;padding:7px 12px;font-size:0.82rem;" onclick="fetch('api/branches_governance.php?action=saas_set_license',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({target_tenant_id:'${saasTid}',enabled:true,max_branches:parseInt(document.getElementById('saas-max-branches-inp').value,10)||1})}).then(r=>r.json()).then(d=>{if(window.showToast)window.showToast('✅ تم حفظ سقف فروع المنشأة ('+(d.license?d.license.max_branches:'')+')','success');})">🏛️ حفظ سقف الفروع</button>
                    <select id="saas-direct-tier-sel" class="pkg-input" style="padding:6px 10px;font-size:0.88rem;">${TIERS.map(t => `<option value="${t.id}" ${t.id === state.currentTierId ? 'selected' : ''}>${t.name}</option>`).join('')}</select>
                    <button type="button" class="pkg-cta-btn" style="background:#059669;color:#fff;padding:7px 14px;font-size:0.86rem;" onclick="window.applySaasDirectTier()">✅ حفظ باقة الشركة</button>
                </div>`;
        }
    }

    window.setPkgMatrixViewMode = function(mode) {
        state.matrixViewMode = (mode === 'detailed' || mode === 'custom') ? mode : 'summary';
        ['summary', 'detailed', 'custom'].forEach(m => document.getElementById('btn-view-' + m)?.classList.toggle('active', m === state.matrixViewMode));
        window.renderPackagesMatrixTable(); renderStickyFooter();
    };
    window.toggleCustomFeature = function(fid, checked) {
        if (checked) state.customSelectedFeatures.add(fid); else state.customSelectedFeatures.delete(fid);
        window.renderPackagesMatrixTable(); renderStickyFooter();
    };

    window.setPkgDeviceEdition = function(mode) {
        state.deviceEdition = mode;
        ['mobile_only', 'desktop_only', 'both'].forEach(m => document.getElementById('btn-dev-' + m)?.classList.toggle('active', m === mode));
        window.renderPackagesMatrixTable(); renderGrowthGuardianUI(); renderStickyFooter();
    };

    window.selectTargetTier = function(tierId) { state.selectedTierId = tierId; window.renderPackagesMatrixTable(); renderStickyFooter(); };
    window.setPkgBillingCycle = function(cycle) {
        state.billingCycle = cycle;
        ['monthly','semiannual','annual','five_years','perpetual'].forEach(ck => {
            document.getElementById('btn-cycle-' + ck)?.classList.toggle('active', ck === cycle);
        });
        window.renderPackagesMatrixTable(); renderCountersGrid(); renderStickyFooter();
    };
    window.setPkgCurrency = function(cur) { state.currency = cur; window.renderPackagesMatrixTable(); renderCountersGrid(); renderStickyFooter(); };
    window.togglePkgAddon = function(addonId, checked) { if (checked) state.selectedAddons.add(addonId); else state.selectedAddons.delete(addonId); window.renderPackagesMatrixTable(); renderStickyFooter(); };
    window.stepPkgCounter = function(cid, delta) { state.counters[cid] = Math.max(0, (state.counters[cid] || 0) + delta); renderCountersGrid(); renderStickyFooter(); };

    window.runAIPlanAdvisor = async function(presetText) {
        const inp = document.getElementById('pkg-ai-prompt');
        const out = document.getElementById('pkg-ai-advisor-result');
        const prompt = String(presetText || (inp ? inp.value : '') || '').trim();
        if (!prompt) { if (out) out.innerHTML = '<span style="color:#f87171;">⚠️ اكتب أو انطق وصف نشاطك أولاً.</span>'; return; }
        if (inp && presetText) inp.value = presetText;
        if (out) out.innerHTML = '<span style="color:#38bdf8;"><i class="fa-solid fa-spinner fa-spin"></i> جاري تحليل نشاطك وترشيح أفضل باقة وإضافات...</span>';
        try {
            const r = await fetch('api/permissions-ai-governance.php?action=ai_recommend_tier', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ tenant_id: getTid(), prompt })
            });
            const j = await r.json();
            if (j && j.success && j.recommendation) {
                const rec = j.recommendation;
                state.selectedTierId = rec.tier || 'smart';
                state.selectedAddons = new Set((rec.addons || []).filter(id => MATRIX_SECTIONS.some(s => s.rows.some(row => row.id === id))));
                if (rec.extra_warehouses) state.counters.extra_warehouses = rec.extra_warehouses;
                if (rec.extra_users) state.counters.extra_users = rec.extra_users;
                window.renderPackagesMatrixTable(); renderCountersGrid(); renderStickyFooter();
                if (out) out.innerHTML = `<span style="color:#34d399;">✅ توصية الذكاء الاصطناعي: ${rec.reason}</span>`;
            }
        } catch (e) { if (out) out.innerHTML = '<span style="color:#fbbf24;">تم اختيار باقة السيطرة سمارت كأفضل توازن حالياً.</span>'; }
    };

    window.startAIPlanVoice = function() {
        const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        const btn = document.getElementById('pkg-ai-mic-btn');
        if (!SR) return alert('المتصفح الحالي لا يدعم المايكروفون — اكتب الوصف نصياً.');
        const rec = new SR(); rec.lang = 'ar-SA';
        if (btn) btn.style.background = '#e11d48';
        rec.onresult = (e) => { const txt = e.results[0][0].transcript; window.runAIPlanAdvisor(txt); };
        rec.onend = () => { if (btn) btn.style.background = 'linear-gradient(135deg,#0284c7,#2563eb)'; };
        rec.start();
    };

    window.submitInstantUpgradeRequest = async function() {
        const activeTiers = getActiveTiersList();
        const selTier = activeTiers.find(t => t.id === state.selectedTierId) || activeTiers[activeTiers.length - 1];
        const totals = calcTierTotalUsd(selTier);
        const cur = CURRENCIES[state.currency] || CURRENCIES.USD;
        const convertedTotal = Number((totals.grand * cur.rate).toFixed(cur.dec));
        const companyName = (state.contractData && state.contractData.contract && state.contractData.contract.company_name) || '';
        try {
            const r = await fetch('api/permissions-ai-governance.php?action=submit_upgrade_request', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    tenant_id: getTid(), company_name: companyName, target_tier: selTier.id,
                    billing_cycle: state.billingCycle, currency: state.currency, device_access: state.deviceEdition,
                    addons: Array.from(state.selectedAddons), counters: state.counters,
                    total_amount: convertedTotal, notes: `طلب ترقية محوكم إلى ${selTier.name} (${DEV_LABELS[state.deviceEdition]})`
                })
            });
            const j = await r.json();
            if (j && j.success) { alert(`✅ تم توثيق طلب الترقية رقم #${j.request_id} (ختم التشفير: ${j.contract_hash || 'SHA256'}) إلى (${selTier.name} — ${DEV_LABELS[state.deviceEdition]}) بإجمالي ${fmtMoney(totals.grand)}!`); loadLiveContract(); }
            else alert('تعذر تسجيل الطلب حالياً.');
        } catch (e) { alert('فشل الاتصال بالخادم.'); }
    };

    window.sendUpgradeViaWhatsApp = function() {
        const activeTiers = getActiveTiersList();
        const selTier = activeTiers.find(t => t.id === state.selectedTierId) || activeTiers[activeTiers.length - 1];
        const totals = calcTierTotalUsd(selTier);
        const companyName = (state.contractData && state.contractData.contract && state.contractData.contract.company_name) || 'مشترك السيطرة';
        const addonsTxt = state.selectedAddons.size > 0 ? Array.from(state.selectedAddons).join(', ') : 'بدون إضافات مفردة';
        const msg = encodeURIComponent(`مرحباً إدارة منظومة السيطرة 👑\nأرغب في الترقية للمنشأة: ${companyName}\nالباقة المختارة: ${selTier.name} (${state.billingCycle === 'annual' ? 'سنوي -20%' : 'شهري'})\nالإضافات: ${addonsTxt}\nالإجمالي المقدر: ${fmtMoney(totals.grand)}`);
        window.open(`https://wa.me/96894700105?text=${msg}`, '_blank');
    };

    window.toggleSaasTenantFeature = async function(featureId, mode) {
        const tid = Number(getSaasManagedTid() || 0);
        if (!tid) return;
        try {
            const r = await fetch('api/permissions-ai-governance.php?action=save_tenant_feature_override', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ target_tenant_id: tid, feature_id: featureId, mode })
            }).then(x => x.json());
            if (r && r.success) {
                if (state.contractData) state.contractData.tenant_feature_overrides = r.tenant_feature_overrides || {};
                window.renderPackagesMatrixTable();
            }
        } catch (e) {}
    };

    window.applySaasDirectTier = async function() {
        const tid = Number(getSaasManagedTid() || 0);
        const tier = document.getElementById('saas-direct-tier-sel')?.value || 'smart';
        if (!tid) return;
        try {
            const r = await fetch('api/permissions-ai-governance.php?action=assign_tenant_tier', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ target_tenant_id: tid, target_tier: tier })
            }).then(x => x.json());
            if (r && r.success) { alert('✅ تم تحديث باقة الشركة #' + tid + ' فوراً!'); loadLiveContract(); }
        } catch (e) {}
    };

    const GROWTH_PILLARS = [
        { k: 'sales', lbl: 'فواتير المبيعات وPOS', link: 'sales.php', tip: 'ابدأ بإصدار أول فاتورة مبيعات وربطها بالمخزن والعميل لتفعيل التحليلات اللحظية.' },
        { k: 'purchases', lbl: 'المشتريات ورادار الأسعار', link: 'purchase.php', tip: 'سجّل فواتير المشتريات لتفعيل رادار تغيّر الأسعار الثلاثي وتكلفة المخزون.' },
        { k: 'vouchers', lbl: 'سندات القبض والصرف', link: 'vouchers-hub.php', tip: 'استخدم السندات اليومية لضبط الصندوق والبنوك وكشوف الحساب آلياً.' },
        { k: 'ocr_wa', lbl: 'قارئ الإشعارات OCR وواتساب', link: 'single-cash-receipt.php', tip: 'اربط الواتساب أو جسر الجوال لترحيل إشعارات التحويل البنكي بالذكاء الاصطناعي.' },
        { k: 'stock_ledger', lbl: 'حركة المخزون (فعلي/متاح/معلق)', link: 'warehouse-inventory.php', tip: 'فعّل أذونات الاستلام والصرف لضبط الفعلي والمتاح والمعلق بدقة 100%.' },
        { k: 'warehouses', lbl: 'إدارة المستودعات المتعددة', link: 'warehouses.php', tip: 'عرّف مخازنك وفروعك لتفعيل المناقلات وعزل صلاحيات أمناء المخازن.' },
        { k: 'customers', lbl: 'ملفات العملاء والائتمان', link: 'customers.php', tip: 'أضف العملاء والحدود الائتمانية لتفعيل أعمار الديون والتنبيهات الوقائية.' },
        { k: 'users', lbl: 'المستخدمون وحوكمة الصلاحيات', link: 'users-roles.php', tip: 'أنشئ أدوار الموظفين وفعل فصل المهام (SoD) وسجل التدقيق الذاتي.' }
    ];
    let growthData = null;

    async function loadGrowthGuardian() {
        const isSaasOwnerView = window.location.search.includes('saas_preview=1') || !!getSaasManagedTid();
        const card = document.getElementById('alsaytara-growth-guardian-card');
        if (!isSaasOwnerView) { if (card) card.style.display = 'none'; return; }
        if (card) card.style.display = 'block';
        try {
            const r = await fetch('api/permissions-ai-governance.php?action=adoption_guardian&tenant_id=' + encodeURIComponent(getTid()));
            growthData = await r.json();
            const pol = (growthData && growthData.policy) || {};
            if (document.getElementById('gp-coach-pct') && pol.coach_threshold) document.getElementById('gp-coach-pct').value = pol.coach_threshold;
            if (document.getElementById('gp-upsell-pct') && pol.upsell_threshold) document.getElementById('gp-upsell-pct').value = pol.upsell_threshold;
            if (document.getElementById('gp-auto-vid')) document.getElementById('gp-auto-vid').checked = !!pol.auto_videos;
            if (document.getElementById('gp-auto-trial')) document.getElementById('gp-auto-trial').checked = !!pol.auto_trial_unlock;
        } catch (e) {}
        renderGrowthGuardianUI();
    }

    function renderGrowthGuardianUI() {
        const body = document.getElementById('pkg-growth-guardian-body');
        const badge = document.getElementById('pkg-growth-pct-badge');
        if (!body) return;
        const pct = Number((growthData && growthData.adoption_pct) || 0);
        const metrics = (growthData && growthData.metrics) || {};
        const coachTh = Number(document.getElementById('gp-coach-pct')?.value || 80);
        const upsellTh = Number(document.getElementById('gp-upsell-pct')?.value || 90);
        const activeList = getActiveTiersList();
        const curIdx = Math.max(0, activeList.findIndex(t => t.id === state.currentTierId));
        const curTier = activeList[curIdx] || activeList[0];
        const nextTier = activeList[Math.min(activeList.length - 1, curIdx + 1)];
        const isAtTop = curTier.id === nextTier.id;
        const stageTxt = pct >= upsellTh ? '🚀 جاهز للترقية التلقائية للباقة التالية' : (pct >= coachTh ? '📈 مرحلة الإتقان (80%–89%)' : '🎓 مرحلة التدريب الذكي والفيديوهات');
        if (badge) badge.textContent = `نضج «${curTier.name}»: ${pct}% — ${stageTxt}`;

        const unused = GROWTH_PILLARS.filter(p => Number(metrics[p.k] || 0) <= 0);
        const used = GROWTH_PILLARS.filter(p => Number(metrics[p.k] || 0) > 0);
        const unusedHtml = unused.length === 0
            ? '<div style="color:#34d399;font-weight:900;">✅ ممتاز! المنشأة تستغل 100% من ركائز باقتها الحالية ومؤهلة فوراً لعروض الباقة الأعلى.</div>'
            : unused.map(p => `<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:7px 10px;border-radius:9px;background:rgba(0,0,0,0.22);margin-bottom:6px;flex-wrap:wrap;">
                <div><strong>⚠️ ${p.lbl}</strong><div style="font-size:0.78rem;opacity:0.85;">${p.tip}</div></div>
                <div style="display:flex;gap:5px;">
                    <a href="${p.link}" class="pkg-pill-btn" style="padding:4px 9px;font-size:0.76rem;text-decoration:none;">🚀 افتح</a>
                    <button type="button" class="pkg-pill-btn" style="padding:4px 9px;font-size:0.76rem;border-color:#fbbf24;" onclick="window.sendGrowthCoachWA('${p.lbl}','${p.tip}')">🎬 أرسل شرحاً</button>
                </div>
            </div>`).join('');

        const milestones = [40, 50, 70, 90, 100].map(m => `<span class="pkg-val-pill ${pct >= m ? 'is-gold' : ''}" style="font-size:0.78rem;">${pct >= m ? '✅' : '⏳'} ${m}%</span>`).join(' ');
        const nextOfferHtml = isAtTop
            ? `<div style="font-weight:900;color:#fcd34d;">👑 المنشأة على قمة باقات «السيطرة ألترا» — كل الوحدات والذكاء الاصطناعي مفتوحة بالكامل.</div>`
            : `<div style="font-weight:900;margin-bottom:8px;">الباقة الحالية: <span style="color:#7dd3fc;">${curTier.name}</span> ← الباقة التالية: <span style="color:#fcd34d;">${nextTier.name}</span> (${DEV_LABELS[state.deviceEdition]})</div>
               <div style="font-size:0.84rem;opacity:0.9;margin-bottom:10px;">${pct >= upsellTh ? '🎉 وصلت المنشأة لعتبة التطوير (' + pct + '% ≥ ' + upsellTh + '%) — يُنصح بفتح ميزات من «' + nextTier.name + '» للتجربة المجانية مع فيديو تعريفي لتحقيق الترقية التلقائية.' : '🎯 فور وصول المنشأة إلى ' + upsellTh + '% (حالياً ' + pct + '%) سيُطلق الحارس الأمين عروضاً وتجارب مجانية من «' + nextTier.name + '» تلقائياً.'}</div>
               <div style="display:flex;gap:8px;flex-wrap:wrap;">
                   <button type="button" class="pkg-cta-btn" style="background:linear-gradient(135deg,#7c3aed,#2563eb);color:#fff;padding:7px 14px;font-size:0.84rem;" onclick="window.triggerAutoNextTierTrial('${nextTier.id}','${nextTier.name}')">🎁 فتح تجربة 7 أيام من «${nextTier.name}»</button>
                   <button type="button" class="pkg-cta-btn" style="background:#16a34a;color:#fff;padding:7px 14px;font-size:0.84rem;" onclick="window.sendGrowthCoachWA('عرض ترقية ${nextTier.name}','وصلت كفاءتك إلى ${pct}% في ${curTier.name} — تفضل عرض التجربة الذكية لباقة ${nextTier.name}')">📲 إرسال عرض التطوير واتساب</button>
               </div>`;

        body.innerHTML = `<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:12px;">
            <div class="pkg-stat-box">
                <div class="pkg-stat-lbl">📊 مؤشر نضج الباقة (بيانات حية من النظام)</div>
                <div style="display:flex;align-items:center;gap:10px;margin:8px 0;">
                    <strong style="font-size:1.7rem;color:#34d399;">${pct}%</strong>
                    <div style="flex:1;height:12px;border-radius:99px;background:rgba(148,163,184,0.25);overflow:hidden;"><div style="width:${pct}%;height:100%;background:linear-gradient(90deg,#0284c7,#10b981,#f59e0b);"></div></div>
                </div>
                <div style="display:flex;gap:5px;flex-wrap:wrap;margin-bottom:8px;">${milestones}</div>
                <div style="font-size:0.82rem;opacity:0.85;">الركائز المفعّلة فعلياً: <strong>${used.length} من ${GROWTH_PILLARS.length}</strong> (${used.map(u=>u.lbl).join(' • ') || 'بداية جديدة'})</div>
            </div>
            <div class="pkg-stat-box">
                <div class="pkg-stat-lbl" style="margin-bottom:8px;">🎬 الميزات غير المستغلة + خطة الفيديوهات والشروحات (${unused.length})</div>
                ${unusedHtml}
            </div>
            <div class="pkg-stat-box">
                <div class="pkg-stat-lbl" style="margin-bottom:8px;">🚀 محرك الترقية التدريجي الذكي (عند ≥ ${upsellTh}%)</div>
                ${nextOfferHtml}
            </div>
        </div>`;
    }

    window.saveGrowthGuardianPolicy = async function() {
        try {
            const r = await fetch('api/permissions-ai-governance.php?action=save_growth_policy', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    coach_threshold: Number(document.getElementById('gp-coach-pct')?.value || 80),
                    upsell_threshold: Number(document.getElementById('gp-upsell-pct')?.value || 90),
                    auto_videos: document.getElementById('gp-auto-vid')?.checked ? 1 : 0,
                    auto_trial_unlock: document.getElementById('gp-auto-trial')?.checked ? 1 : 0,
                    apply_all_tracks: 1
                })
            }).then(x => x.json());
            if (r && r.success) { alert('✅ تم حفظ سياسة «الحارس الأمين للتطوير» وتعميمها على كافة الباقات ومسار الجوال!'); renderGrowthGuardianUI(); }
        } catch (e) { alert('تعذر حفظ السياسة.'); }
    };

    window.triggerAutoNextTierTrial = async function(targetTierId, targetTierName) {
        const tid = Number(getTid() || 0);
        if (!tid) return alert('حدد منشأة فعالة أولاً.');
        try {
            const r = await fetch('api/permissions-ai-governance.php?action=grant_promo_trial', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ target_tenant_id: tid, feature_id: 'growth_' + targetTierId, feature_title: 'تجربة التطوير الذكية — ' + targetTierName, target_tier: targetTierId === 'lite' ? 'core' : targetTierId, days: 7, discount_pct: 20, promo_message: 'هدية الحارس الأمين للتطوير بعد بلوغ كفاءة الاستخدام — جرّب ' + targetTierName + ' مجاناً 7 أيام!' })
            }).then(x => x.json());
            if (r && r.success) { alert(`🎁 تم فتح تجربة 7 أيام مجانية من «${targetTierName}» (مع خصم ترقية 20%) بنجاح!`); loadLiveContract(); }
            else alert(r?.error || 'تعذر تفعيل التجربة حالياً.');
        } catch (e) { alert('تعذر الاتصال بالخادم.'); }
    };

    window.sendGrowthCoachWA = function(title, tip) {
        const cName = (state.contractData && state.contractData.contract && state.contractData.contract.company_name) || 'عميل السيطرة';
        const msg = encodeURIComponent(`🛡️ الحارس الأمين للتطوير — منظومة السيطرة\nمرحباً ${cName}،\n🎬 خطة تطوير الأداء: *${title}*\n💡 ${tip}\nتواصل معنا للحصول على الفيديو التدريبي القصير وتفعيل الميزة فوراً.`);
        window.open(`https://wa.me/96894700105?text=${msg}`, '_blank');
    };

    window.signInternationalContract = async function() {
        const signer = String(document.getElementById('intl-signer-name')?.value || '').trim();
        const role = String(document.getElementById('intl-signer-role')?.value || 'المدير المفوّض').trim();
        const agree = !!document.getElementById('intl-agree-chk')?.checked;
        if (!signer) return alert('يرجى كتابة اسم المفوّض بالتوقيع أولاً.');
        if (!agree) return alert('يرجى التأشير على الموافقة القانونية على بنود العقد الدولي.');
        const activeTiers = getActiveTiersList();
        const selTier = activeTiers.find(t => t.id === state.selectedTierId) || activeTiers[0];
        const totals = calcTierTotalUsd(selTier);
        try {
            const r = await fetch('api/permissions-ai-governance.php?action=sign_international_contract', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    tenant_id: getTid(), signer_name: signer, signer_role: role,
                    tier_id: selTier.id, tier_name: selTier.name, device_edition: state.deviceEdition,
                    billing_cycle: state.billingCycle, total_display: fmtMoney(totals.grand)
                })
            }).then(x => x.json());
            if (r && r.success && r.certificate) {
                renderSignedContractBadge(r.certificate);
                alert(`✅ تم توثيق العقد الدولي إلكترونياً بنجاح!\nالبصمة الرقمية: ${r.certificate.contract_hash}`);
            } else alert(r?.error || 'تعذر توثيق العقد.');
        } catch (e) { alert('تعذر الاتصال بالخادم.'); }
    };

    function renderSignedContractBadge(cert) {
        const el = document.getElementById('intl-contract-cert-box');
        if (!el || !cert) return;
        el.style.display = 'block';
        el.innerHTML = `✅ <strong>عقد موثّق إلكترونياً ومختوم قانونياً:</strong> المفوّض <strong>${cert.signer_name}</strong> (${cert.signer_role}) | الباقة: <strong>${cert.tier_name}</strong> (${cert.total_display}) | التاريخ: <strong>${cert.signed_at}</strong> | IP: <code>${cert.signer_ip}</code> | بصمة SHA-256: <code style="color:#fcd34d;">${cert.contract_hash}</code>`;
    }

    async function loadSignedContractCert() {
        try {
            const r = await fetch('api/permissions-ai-governance.php?action=get_signed_contract&tenant_id=' + encodeURIComponent(getTid())).then(x => x.json());
            if (r && r.success && r.certificate) renderSignedContractBadge(r.certificate);
        } catch (e) {}
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => { loadLiveContract(); loadSignedContractCert(); });
    else { loadLiveContract(); loadSignedContractCert(); }
})(window);
