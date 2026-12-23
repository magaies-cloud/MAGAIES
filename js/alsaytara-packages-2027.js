// AL-SAYTARA 2027 - Professor-Grade 4-Step Contracts, Dual-Platform Tiers & 20x1 System Options Store
(function(window) {
    'use strict';

    const CURRENCIES = {
        USD: { symbol: '$', rate: 1, dec: 0 },
        SDG: { symbol: 'ج.س', rate: 2500, dec: 0 },
        SAR: { symbol: 'ر.س', rate: 3.75, dec: 0 },
        AED: { symbol: 'د.إ', rate: 3.67, dec: 0 },
        OMR: { symbol: 'ر.ع', rate: 0.385, dec: 2 },
        EGP: { symbol: 'ج.م', rate: 49, dec: 0 }
    };

    const TIERS = [
        { id: 'free', name: 'السيطرة فري', en: 'Free', monthlyUsd: 0, badge: 'مجانية للأبد', color: '#64748b', defWh: 1, defUsers: 1, defBr: 1, defOcr: 20, bullets: ['فرع 1 ومستودع 1 ومستخدم 1', 'فواتير البيع والشراء والسندات الأساسية', 'ميزان المراجعة وكشف الحساب الفوري'] },
        { id: 'lite', name: 'السيطرة لايت', en: 'Lite', monthlyUsd: 24, badge: 'للمحلات والناشئين', color: '#0ea5e9', defWh: 2, defUsers: 2, defBr: 1, defOcr: 100, bullets: ['فرع 1 • مستودعان • مستخدمان', 'مناقلات المخزون والباركود ومنع السالب', 'قارئ إشعارات OCR (100 إشعار/شهر)'] },
        { id: 'core', name: 'السيطرة الأساسية', en: 'AL-SAYTARA', monthlyUsd: 48, badge: 'للمؤسسات', color: '#2563eb', defWh: 5, defUsers: 5, defBr: 2, defOcr: 250, bullets: ['فرعان • 5 مخازن • 5 مستخدمين', 'دورة الشيكات والتحويلات البنكية', 'تقارير مالية وتحليلية متقدمة (م2)'] },
        { id: 'smart', name: 'السيطرة سمارت', en: 'Smart ⭐', monthlyUsd: 96, badge: 'الأكثر مبيعاً', color: '#10b981', defWh: 10, defUsers: 10, defBr: 3, defOcr: 1000, bullets: ['3 فروع • 10 مخازن • 10 مستخدمين', 'الذكاء الاصطناعي للعمليات + رادار الأسعار', 'المطابقة البنكية AI + واتساب المدير'] },
        { id: 'pro', name: 'السيطرة برو', en: 'Pro', monthlyUsd: 174, badge: 'للتوزيع والفروع', color: '#8b5cf6', defWh: 15, defUsers: 25, defBr: 6, defOcr: 3500, bullets: ['6 فروع • 15 مخزناً • 25 مستخدماً', 'الذكاء الاصطناعي للتقارير + موسوعة الـ 20 تقريراً', 'الرواتب + بوابة العملاء + التوثيق الثنائي 2FA'] },
        { id: 'ultra', name: 'السيطرة ألترا', en: 'Ultra 👑', monthlyUsd: 300, badge: 'القمة العالمية', color: '#f59e0b', defWh: '∞', defUsers: '∞', defBr: '∞', defOcr: '∞', bullets: ['فروع ومخازن ومستخدمون بلا حدود ∞', 'الحارس الأمين الكامل (40 مؤشراً) + كشف التزوير AI', 'جميع الوحدات المؤسسية + بورصة الحديد + أولوية 24/7'] }
    ];

    const MOBILE_TIERS = [
        { id: 'free', name: 'جوال السيطرة فري', en: 'Mobile Free', monthlyUsd: 0, badge: 'مجاني للأبد', color: '#64748b', bullets: ['مستخدم 1 • مخزن 1 • عمل أوفلاين 2G', 'فواتير وسندات الجوال السريعة', '20 إشعار تحويل OCR شهرياً'] },
        { id: 'lite', name: 'جوال السيطرة لايت', en: 'Mobile Lite', monthlyUsd: 15, badge: 'للتجار والمناديب', color: '#0ea5e9', bullets: ['مستخدمان • مخزنان • مسدس الباركود QR', 'الجرد والمناقلات وكشوف الحساب PDF/واتساب', 'منع البيع بالسالب وعزل المخزن'] },
        { id: 'smart', name: 'جوال السيطرة سمارت', en: 'Mobile Smart ⭐', monthlyUsd: 36, badge: 'الأكثر طلباً', color: '#10b981', bullets: ['5 مستخدمين • 5 مخازن • جسر إيصالات مفتوح', 'قراءة إشعارات بنكك بالذكاء الاصطناعي OCR', 'بطاقات الفينتك + رادار الأسعار وتنبيهات واتساب'] },
        { id: 'pro', name: 'جوال السيطرة برو', en: 'Mobile Pro', monthlyUsd: 54, badge: 'للتوزيع والفروع', color: '#8b5cf6', bullets: ['15 مستخدماً • 6 فروع • المستشار المالي AI', 'تحليل تسرب العملاء والائتمان وتقارير المخزون', 'صلاحيات مؤقتة JIT + توثيق ثنائي 2FA'] },
        { id: 'ultra', name: 'جوال السيطرة ألترا', en: 'Mobile Ultra 👑', monthlyUsd: 75, badge: 'قيادة المدير + AI', color: '#f59e0b', bullets: ['فروع ومستخدمون مفتوحون ∞ على الجوال', 'الحارس الأمين 40 مؤشراً + كشف الإشعارات المزورة', 'إدارة كاملة للشركة من الجوال بالذكاء الاصطناعي'] }
    ];

    const SYSTEM_OPTIONS_20 = [
        { slug: 'makhzani', icon: '📦', name: 'مخزني والمندوب (10×1)', singleUsd: 12, hybridUsd: 18, roi: 'جرد ذري وعهدة المناديب وتنبيهات الصلاحية ومنع العجز 80%.' },
        { slug: 'vansales', icon: '🚚', name: 'المخزن المتحرك (الشاحنة)', singleUsd: 15, hybridUsd: 22, roi: 'تحميل ومبيعات وتحصيل سيارة التوزيع وضبط العهدة 100%.' },
        { slug: 'procurement', icon: '🛡️', name: 'الدرع الذكي للمشتريات (10×1)', singleUsd: 18, hybridUsd: 25, roi: 'مقارنة عروض الموردين والمطابقة الثلاثية ووقف غلاء الأسعار.' },
        { slug: 'pricing', icon: '⚡', name: 'درع التسعير الذكي (10×1)', singleUsd: 15, hybridUsd: 22, roi: 'تحديث الأسعار لحظياً مع تغير الدولار وحماية الحد الأرضي.' },
        { slug: 'fleet', icon: '🚛', name: 'أسطولي الذكي (7×1)', singleUsd: 18, hybridUsd: 25, roi: 'كشف سرقة الديزل وغيار الزيت وتكلفة الكيلومتر والمولدات.' },
        { slug: 'pdc', icon: '🏦', name: 'درع الشيكات والكمبيالات (12×1)', singleUsd: 15, hybridUsd: 22, roi: 'رادار الاستحقاق ومنع ارتداد الشيكات وحظر المتعثرين تلقائياً.' },
        { slug: 'jv', icon: '⚖️', name: 'ميزان الشراكات والحاويات (15×1)', singleUsd: 25, hybridUsd: 35, roi: 'توزيع تكلفة الحاوية (CBM/KG) وشلال أرباح الشركاء بالعملتين.' },
        { slug: 'labor', icon: '👷', name: 'أجور العمال واليوميات (10×1)', singleUsd: 12, hybridUsd: 18, roi: 'يومية/ساعة/قطعة + منع العامل الوهمي والسلفة الزائدة وكشف الخميس.' },
        { slug: 'projects', icon: '🏗️', name: 'مشاريعي وتكاليف المقاولات (10×1)', singleUsd: 22, hybridUsd: 32, roi: 'ربط العقد والمستخلصات وأجور العمال مع إنذار الخسارة المبكر.' },
        { slug: 'mfg', icon: '🏭', name: 'مصنعي — التقطيع والخلطات (15×1)', singleUsd: 25, hybridUsd: 35, roi: 'تحويل الخام لمنتج نهائي وتقليل هالك الحديد والألواح والخلطات.' },
        { slug: 'rentals', icon: '🔑', name: 'إيجاراتي — العقار والمعدات (11×1)', singleUsd: 15, hybridUsd: 22, roi: 'منع التأجير المزدوج وضبط التأمينات والعائد اليومي والشهري.' },
        { slug: 'zakat', icon: '🕌', name: 'زكاتي الشرعي (الكتاب والسنة)', singleUsd: 10, hybridUsd: 15, roi: 'زكاة عروض التجارة والذهب والزراعة وتطهير الأموال والمصارف الـ 8.' },
        { slug: 'schedule', icon: '🗓️', name: 'مواعيدي والحوكمة الزمنية (15×1)', singleUsd: 8, hybridUsd: 12, roi: 'خزنة الوثائق والرخص + الجرس اللحظي + التكرار الذكي + صيام السنة.' },
        { slug: 'crm', icon: '🤝', name: 'عملائي — رادار المنقطعين (15×1)', singleUsd: 12, hybridUsd: 18, roi: 'كشف العميل المنقطع (15/17/20/30 يوم) وتنبيه توفر البضاعة المطلوبة.' },
        { slug: 'bookings', icon: '📅', name: 'حجوزاتي والخدمات (20×1)', singleUsd: 18, hybridUsd: 25, roi: 'عيادات، مغاسل، مراكز خدمة + الطابور + العربون + الباقات.' },
        { slug: 'cashier', icon: '🛒', name: 'كاشير POS السريع (أوفلاين)', singleUsd: 10, hybridUsd: 15, roi: 'بيع فوري بالباركود والكاميرا وطباعة 80mm دون إنترنت.' },
        { slug: 'takeed', icon: '✓', name: 'تأكيد — درع بنكك والتحويلات', singleUsd: 10, hybridUsd: 15, roi: 'كشف التزوير ومنع تكرار إشعارات التحويل البنكي في ثانية.' },
        { slug: 'masroofy', icon: '💸', name: 'مصروفي والموازنات والعُهد', singleUsd: 7, hybridUsd: 10, roi: 'ضبط النثريات بسقوف شهرية وعُهد المناديب والفروع.' },
        { slug: 'siyolaty', icon: '🌊', name: 'سيولتي — الخزينة والسيولة', singleUsd: 8, hybridUsd: 12, roi: 'رؤية الكاش والبنوك لحظياً بالعملتين (ج.س ⇄ $) وتوقع العجز.' },
        { slug: 'governance', icon: '🛡️', name: 'غرفة الحوكمة الذرية SHA-256', singleUsd: 15, hybridUsd: 22, roi: 'تشفير غير قابل للتزوير + Manager PIN + إنذار واتساب للمالك.' }
    ];

    const SECTOR_BUNDLES = {
        shop:        { label: 'حزمة الدكان الذكي', flatUsd: 29, slugs: ['cashier','takeed','makhzani','pricing','crm','zakat'] },
        wholesale:   { label: 'حزمة الجملة والاستيراد', flatUsd: 69, slugs: ['makhzani','vansales','procurement','pricing','pdc','fleet','jv','crm','governance'] },
        contracting: { label: 'حزمة المقاولات والمصانع', flatUsd: 75, slugs: ['labor','projects','mfg','rentals','fleet','procurement','governance'] },
        services:    { label: 'حزمة العيادات والمغاسل', flatUsd: 45, slugs: ['bookings','cashier','takeed','crm','schedule','masroofy'] },
        empire:      { label: 'الإمبراطورية الشاملة (20×1)', flatUsd: 149, slugs: SYSTEM_OPTIONS_20.map(o => o.slug) }
    };

    const CYCLE_META = {
        monthly:    { mult: 1.0,  lbl: '/شهر' },
        semiannual: { mult: 5.4,  lbl: '/6 أشهر (-10%)' },
        annual:     { mult: 9.6,  lbl: '/سنة (-20%)' },
        five_years: { mult: 33.0, lbl: '/5 سنوات (-45%)' },
        perpetual:  { mult: 36.0, lbl: ' (دائم دفعة واحدة)' }
    };

    let masterCfg = {
        ultra_anchor_usd: 300, branch_unit_usd: 18,
        ratios: { free: 0, lite: 8, core: 16, smart: 32, pro: 58, ultra: 100 },
        mobile_ratios: { free: 0, lite: 5, smart: 12, pro: 18, ultra: 25 },
        cycles: CYCLE_META
    };

    const MATRIX_SECTIONS = [
        { title: '1. الركائز الثلاث والذكاء الاصطناعي', rows: [
            { id: 'ops_lvl', name: '⚙️ مستوى العمليات والمطابقة', priceUsd: 25, vals: ['م1 أساسي','م1 أساسي','م1 + شيكات','م2 متقدم','م3 شامل','م3 + أتمتة'] },
            { id: 'rep_lvl', name: '📊 مستوى التقارير التحليلية', priceUsd: 20, vals: ['م1 أساسي','م1 أساسي','م2 متقدم','م2 متقدم','م3 شامل','م3 تنبؤي'] },
            { id: 'alr_lvl', name: '🔔 التنبيهات والحارس الأمين', priceUsd: 25, vals: ['م1 أساسي','م1 أساسي','م1 أساسي','م2 + واتساب','م2 + حوكمة','م3 (40 مؤشر)'] },
            { id: 'ai_ops', name: '🤖 AI العمليات (OCR بنكي + رادار الأسعار)', priceUsd: 20, vals: ['no','ave','ave','ok','ok','ok'] },
            { id: 'ai_reports', name: '🤖 AI التقارير والمستشار المالي والتنفيذي', priceUsd: 25, vals: ['no','no','ave','ave','ok','ok'] },
            { id: 'ai_alerts', name: '🤖 AI التنبيهات وكشف الإشعارات المزورة', priceUsd: 30, vals: ['no','no','no','ave','ave','ok'] }
        ]},
        { title: '2. المحاسبة والخزينة والبنوك والرواتب', rows: [
            { id: 'acc_core', reqFile: 'balance-sheet.php', name: 'دليل الحسابات والأستاذ وميزان المراجعة والميزانية', priceUsd: 0, vals: ['ok','ok','ok','ok','ok','ok'] },
            { id: 'acc_vouchers', reqFile: 'vouchers-hub.php', name: 'سندات القبض والصرف وحركة الصناديق والبنوك', priceUsd: 8, vals: ['ok','ok','ok','ok','ok','ok'] },
            { id: 'acc_transfers_checks', reqFile: 'checks-cycle.php', name: 'التحويلات البنكية ودورة الشيكات وكاشف الشيكات', priceUsd: 12, vals: ['no','ave','ok','ok','ok','ok'] },
            { id: 'acc_bank_recon_ai', reqFile: 'bank-reconciliation-ai.php', name: 'المطابقة البنكية بالذكاء الاصطناعي', priceUsd: 15, vals: ['no','no','ave','ok','ok','ok'] },
            { id: 'payroll_real', reqFile: 'payroll.php', name: '👥 نظام الرواتب والأجور (Payroll)', priceUsd: 18, vals: ['no','no','ave','ave','ok','ok'] }
        ]},
        { title: '3. الفروع والمستودعات والمبيعات والمشتريات', rows: [
            { id: 'inv_branches_def', name: '🏛️ الفروع التشغيلية المشمولة في الباقة', priceUsd: 18, vals: ['فرع 1','فرع 1','فرعان','3 فروع','6 فروع','مفتوح ∞'] },
            { id: 'inv_warehouses_def', name: '🏬 المستودعات المشمولة افتراضياً', priceUsd: 5, vals: ['1','2','5','10','15','مفتوح ∞'] },
            { id: 'sales_purch_core', reqFile: 'sales.php', name: 'شاشات المبيعات والمشتريات الموحدة 2027 وPOS', priceUsd: 0, vals: ['ok','ok','ok','ok','ok','ok'] },
            { id: 'inv_ops_barcode', reqFile: 'barcode-printer.php', name: 'المناقلة والجرد الفعلي والتسوية وطباعة الباركود', priceUsd: 10, vals: ['no','ok','ok','ok','ok','ok'] },
            { id: 'smart_logistics', reqFile: 'smart-logistics.php', name: '🚚 بوابة التسليم والاستلام الذكية', priceUsd: 15, vals: ['no','no','ave','ok','ok','ok'] },
            { id: 'inv_20_suite', reqFile: 'inv_rep14_gmroii.php', name: '📦 موسوعة تقارير المخزون الذكية الـ 20', priceUsd: 18, vals: ['no','no','no','ave','ok','ok'] }
        ]},
        { title: '4. الحوكمة والوحدات المؤسسية والبورصة', rows: [
            { id: 'gov_wh_neg', name: '🛡️ عزل المخازن ومنع السالب وفصل المهام SoD', priceUsd: 10, vals: ['no','ok','ok','ok','ok','ok'] },
            { id: 'gov_2fa_jit', name: '🔐 منع التعديل بأثر رجعي + 2FA + صلاحيات مؤقتة', priceUsd: 15, vals: ['no','no','no','ave','ok','ok'] },
            { id: 'customer_portal', name: '🌐 بوابة العملاء والموردين الذاتية', priceUsd: 18, vals: ['no','no','ave','ave','ok','ok'] },
            { id: 'bourse_control', reqFile: 'bourse-control.php', name: '🏛️ بورصة السيطرة وتوقعات أسعار السوق والحديد', priceUsd: 20, vals: ['no','no','no','ave','ave','ok'] },
            { id: 'ent_fixed_assets', reqFile: 'enterprise-suite-2027.php', name: '🏢 الأصول الثابتة والإهلاك + التقسيط + الصلاحية والدفعات', priceUsd: 15, vals: ['no','no','ave','ok','ok','ok'] }
        ]}
    ];

    const INDIVIDUAL_SCREEN_SECTIONS = [
        { title: '🛒 1. شاشات المشتريات والموردين', rows: [
            { id: 'det_pur_inv', name: 'فواتير المشتريات الموحدة 2027 (نقدي وآجل وعملات)', priceUsd: 0 },
            { id: 'det_pur_rec', name: 'أذونات استلام المشتريات وفحص البضاعة الواردة', priceUsd: 6 },
            { id: 'det_pur_ret', name: 'مرتجعات المشتريات وإشعارات الخصم للموردين', priceUsd: 5 },
            { id: 'det_pur_pro', name: 'أوامر الشراء وتوزيع تكاليف الشحن والجمارك', priceUsd: 8 },
            { id: 'det_pur_rad', name: 'رادار أسعار المشتريات (اللمبة الثلاثية + AI)', priceUsd: 10 }
        ]},
        { title: '💰 2. شاشات المبيعات والعملاء والتسليم', rows: [
            { id: 'det_sal_inv', name: 'فواتير المبيعات الموحدة 2027 + البيع المباشر POS', priceUsd: 0 },
            { id: 'det_sal_ret', name: 'مرتجعات المبيعات وعروض الأسعار والفواتير المبدئية', priceUsd: 5 },
            { id: 'det_sal_del', name: 'أذونات التسليم والحجوزات وصرف البضاعة المعلقة', priceUsd: 10 },
            { id: 'det_sal_inst', name: 'نظام تقسيط المبيعات وجدولة الأقساط الآلية', priceUsd: 12 },
            { id: 'det_sal_port', name: 'بوابة العملاء والموردين الذاتية (PDF + رفع إيصال)', priceUsd: 15 }
        ]},
        { title: '🏭 3. شاشات المخازن والجرد والباركود', rows: [
            { id: 'det_wh_tri', name: 'الأرصدة الثلاثية لكل مخزن (فعلي / متاح / معلق)', priceUsd: 0 },
            { id: 'det_wh_trn', name: 'المناقلة بين المستودعات والجرد والتسوية وطباعة الباركود', priceUsd: 8 },
            { id: 'det_wh_exp', name: 'تتبع تواريخ الصلاحية والدفعات والأرقام التسلسلية IMEI', priceUsd: 12 }
        ]},
        { title: '🏦 4. شاشات المحاسبة والخزينة والبنوك', rows: [
            { id: 'det_acc_vch', name: 'سندات القبض والصرف وحركة الصناديق والبنوك', priceUsd: 0 },
            { id: 'det_acc_chk', name: 'التحويلات البنكية ودورة الشيكات وكاشف الشيكات', priceUsd: 10 },
            { id: 'det_acc_ocr', name: 'الشاشة الثلاثية وقارئ إشعارات التحويل البنكي OCR', priceUsd: 15 },
            { id: 'det_acc_rec', name: 'المطابقة البنكية AI + دليل الحسابات والميزانية', priceUsd: 12 },
            { id: 'det_acc_ent', name: 'الرواتب والأجور + الأصول الثابتة والإهلاك + المكتب الإداري', priceUsd: 18 }
        ]},
        { title: '📈 5. التقارير التحليلية والتنبيهات والحارس الأمين', rows: [
            { id: 'det_rep_day', name: 'تقارير المبيعات والمشتريات اليومية والأرباح وميزان المراجعة', priceUsd: 0 },
            { id: 'det_rep_inv20', name: 'موسوعة تقارير المخزون الـ 20 (الراكد، الدوران، ABC، GMROII)', priceUsd: 15 },
            { id: 'det_rep_ai', name: 'التنبؤ بالمبيعات AI والمستشار المالي وبورصة الحديد', priceUsd: 20 },
            { id: 'det_alr_wa', name: 'تنبيهات واتساب الفورية للمدراء والموظفين + عكس الإشعارات', priceUsd: 12 },
            { id: 'det_alr_g40', name: '👑 الحارس الأمين الكامل (40 مؤشراً) + كشف تزوير الإيصالات', priceUsd: 25 }
        ]}
    ];

    const COUNTERS = [
        { id: 'extra_branches', label: '🏛️ فروع إضافية (خصم متدرج من الفرع 3+)', unitUsd: 18, recurring: true, progressiveBranch: true },
        { id: 'extra_warehouses', label: '🏬 مستودعات إضافية فوق حد الباقة', unitUsd: 5, recurring: true },
        { id: 'extra_users', label: '👥 مستخدمون إضافيون فوق حد الباقة', unitUsd: 6, recurring: true },
        { id: 'extra_ocr', label: '🧾 باقات قراءة OCR إضافية (×1000 إشعار)', unitUsd: 10, recurring: true },
        { id: 'training_remote', label: '🎓 ساعات تدريب عن بُعد (مرة واحدة)', unitUsd: 25, recurring: false },
        { id: 'training_onsite', label: '🏢 ساعات تدريب بمقر العميل (مرة واحدة)', unitUsd: 50, recurring: false },
        { id: 'workflow_setup', label: '📋 أيام تجهيز الدورة المستندية (مرة واحدة)', unitUsd: 200, recurring: false }
    ];

    const DEV_MULT = { mobile_only: 1.0, desktop_only: 0.80, both: 1.0, split_custom: 1.0 };
    const DEV_LABELS = { both: '💻+📱 هجين', desktop_only: '💻 لابتوب فقط', mobile_only: '📱 جوال فقط', split_custom: '🎛️ تفصيل مستقل' };

    let state = {
        billingCycle: 'monthly',
        currency: 'USD',
        deviceEdition: 'both', // both | desktop_only | mobile_only | split_custom
        step3Tab: 'addons20',  // addons20 | screens | matrix
        selectedTierId: 'smart',
        splitDesktopTierId: 'ultra', // none | free..ultra
        splitMobileTierId: 'lite',   // none | free..ultra
        currentTierId: 'smart',
        selectedOptions: {},         // { slug: { d: bool, m: bool } }
        activeBundleKey: '',
        selectedAddons: new Set(),   // Ave. addons from comparison matrix
        selectedScreens: new Set(),  // Extra individual screens picked in Tab B
        counters: { extra_branches: 0, extra_warehouses: 0, extra_users: 0, extra_ocr: 0, training_remote: 0, training_onsite: 0, workflow_setup: 0 },
        contractData: null
    };

    function calcProgressiveBranchFactor(n) {
        const q = Math.max(0, parseInt(n, 10) || 0);
        if (q === 0) return 0; if (q === 1) return 1.0; if (q === 2) return 2.0;
        if (q === 3) return 2.75; if (q === 4) return 3.50;
        if (q <= 8) return 3.50 + 0.70 * (q - 4);
        return 6.30 + 0.60 * (q - 8);
    }
    function applyMasterRatiosToTiers() {
        const anchor = Number(masterCfg.ultra_anchor_usd || 300);
        const r = masterCfg.ratios || {}, mr = masterCfg.mobile_ratios || {};
        TIERS.forEach(t => { if (r[t.id] !== undefined) t.monthlyUsd = Math.round(anchor * (Number(r[t.id]) / 100)); });
        MOBILE_TIERS.forEach(t => { if (mr[t.id] !== undefined) t.monthlyUsd = Math.round(anchor * (Number(mr[t.id]) / 100)); });
        ['monthly','semiannual','annual','five_years','perpetual'].forEach(ck => {
            const btn = document.getElementById('btn-cycle-' + ck);
            if (btn && masterCfg.cycles && masterCfg.cycles[ck]) btn.style.display = masterCfg.cycles[ck].enabled === false ? 'none' : '';
        });
    }
    function getCycleMult() { return Number(((masterCfg.cycles && masterCfg.cycles[state.billingCycle]) || CYCLE_META[state.billingCycle] || CYCLE_META.monthly).mult || 1); }
    function getCycleLabel() { return (CYCLE_META[state.billingCycle] && CYCLE_META[state.billingCycle].lbl) || '/شهر'; }
    function getSaasManagedTid() { const s = new URLSearchParams(window.location.search).get('saas_tenant_id'); return (s && Number(s) > 0) ? String(Number(s)) : ''; }
    function getTid() {
        const st = getSaasManagedTid(); if (st) return st;
        try { const u = JSON.parse(localStorage.getItem('user') || '{}'); if (u && u.tenant_id) return String(u.tenant_id); } catch (e) {}
        return String(localStorage.getItem('currentTenantId') || '');
    }
    function isPricesHiddenForTenant() {
        const isSaas = window.location.search.includes('saas_preview=1') || !!getSaasManagedTid();
        return !!(masterCfg && masterCfg.hide_prices_from_tenants && !isSaas);
    }
    function fmtMoney(usdVal) {
        if (isPricesHiddenForTenant()) return 'عرض سعر مخصص';
        const cur = CURRENCIES[state.currency] || CURRENCIES.USD;
        return (usdVal * cur.rate).toLocaleString('en-US', { minimumFractionDigits: cur.dec, maximumFractionDigits: cur.dec }) + ' ' + cur.symbol;
    }
    function getActiveTiersList() { return state.deviceEdition === 'mobile_only' ? MOBILE_TIERS : TIERS; }

    function calcOptions20MonthlyUsd() {
        const scale = Number(masterCfg.ultra_anchor_usd || 300) / 300;
        let rawSum = 0, count = 0;
        SYSTEM_OPTIONS_20.forEach(o => {
            const sel = state.selectedOptions[o.slug];
            if (!sel || (!sel.d && !sel.m)) return;
            count++;
            rawSum += ((sel.d && sel.m) ? o.hybridUsd : o.singleUsd) * scale;
        });
        if (state.activeBundleKey && SECTOR_BUNDLES[state.activeBundleKey]) {
            const b = SECTOR_BUNDLES[state.activeBundleKey];
            const bUsd = b.flatUsd * scale;
            if (bUsd < rawSum) return { monthlyUsd: bUsd, rawUsd: rawSum, count, bundleLabel: b.label };
        }
        return { monthlyUsd: rawSum, rawUsd: rawSum, count, bundleLabel: '' };
    }

    function calcFullQuote() {
        const mult = getCycleMult();
        const scale = Number(masterCfg.ultra_anchor_usd || 300) / 300;
        let baseMonthly = 0, baseLabel = '';
        if (state.deviceEdition === 'split_custom') {
            const dt = TIERS.find(t => t.id === state.splitDesktopTierId);
            const mt = MOBILE_TIERS.find(t => t.id === state.splitMobileTierId);
            const dUsd = dt ? dt.monthlyUsd * 0.80 : 0;
            const mUsd = mt ? mt.monthlyUsd : 0;
            baseMonthly = dUsd + mUsd;
            baseLabel = (dt ? '💻 ' + dt.name : 'بدون لابتوب') + ' + ' + (mt ? '📱 ' + mt.name : 'بدون جوال');
        } else {
            const list = getActiveTiersList();
            const t = list.find(x => x.id === state.selectedTierId) || list[0];
            const dMult = state.deviceEdition === 'desktop_only' ? 0.80 : 1.0;
            baseMonthly = t.monthlyUsd * dMult;
            baseLabel = t.name;
        }
        const optInfo = calcOptions20MonthlyUsd();
        let screensMonthly = 0;
        INDIVIDUAL_SCREEN_SECTIONS.forEach(sec => sec.rows.forEach(r => { if (state.selectedScreens.has(r.id)) screensMonthly += r.priceUsd * scale; }));
        let matrixAveMonthly = 0;
        const activeTiers = getActiveTiersList();
        const selIdx = activeTiers.findIndex(t => t.id === state.selectedTierId);
        MATRIX_SECTIONS.forEach(sec => sec.rows.forEach(r => {
            if (state.selectedAddons.has(r.id) && selIdx > -1 && r.vals[selIdx] === 'ave') matrixAveMonthly += r.priceUsd * scale;
        }));
        let countersMonthly = 0, oneTime = 0;
        const brTrackMult = state.deviceEdition === 'desktop_only' ? 0.80 : (state.deviceEdition === 'mobile_only' ? 0.65 : 1.0);
        COUNTERS.forEach(c => {
            const qty = state.counters[c.id] || 0;
            if (qty > 0) {
                const effQty = c.progressiveBranch ? calcProgressiveBranchFactor(qty) : qty;
                const rawU = c.progressiveBranch ? Number(masterCfg.branch_unit_usd || 18) : c.unitUsd;
                if (c.recurring) countersMonthly += effQty * rawU * scale * (c.progressiveBranch ? brTrackMult : 1.0);
                else oneTime += effQty * rawU * scale;
            }
        });
        const totalMonthly = baseMonthly + optInfo.monthlyUsd + screensMonthly + matrixAveMonthly + countersMonthly;
        const grand = (totalMonthly * mult) + oneTime;
        return { baseMonthly, baseLabel, optInfo, screensMonthly, matrixAveMonthly, countersMonthly, totalMonthly, oneTime, grand };
    }

    function renderBaseTiersStep2() {
        const box = document.getElementById('pkg-base-tiers-container');
        const tEl = document.getElementById('step2-title'), sEl = document.getElementById('step2-sub');
        if (!box) return;
        const mult = getCycleMult(), cycLbl = getCycleLabel();

        if (state.deviceEdition === 'split_custom') {
            if (tEl) tEl.textContent = 'فصّل باقتك المستقلة: اختر مستوى اللابتوب ومستوى الجوال كلٌ على حدة';
            if (sEl) sEl.textContent = 'مثال: يمكنك اختيار «السيطرة ألترا» كاملة على اللابتوب + «جوال السيطرة لايت» فقط للمندوب — بدون دفع مبالغ زائدة!';
            const deskRows = [{ id: 'none', name: 'بدون نسخة لابتوب', monthlyUsd: 0 }, ...TIERS].map(t => {
                const p = t.id === 'none' ? 0 : t.monthlyUsd * 0.80 * mult;
                const sel = state.splitDesktopTierId === t.id;
                return `<div class="mini-tier-row ${sel ? 'selected' : ''}" onclick="window.selectSplitTier('desktop','${t.id}')">
                    <span>${sel ? '✅' : '⚪'} 💻 ${t.name}</span>
                    <strong style="color:#fbbf24;">${p === 0 ? (t.id === 'none' ? '0' : 'مجاناً') : fmtMoney(p) + cycLbl}</strong>
                </div>`;
            }).join('');
            const mobRows = [{ id: 'none', name: 'بدون نسخة جوال', monthlyUsd: 0 }, ...MOBILE_TIERS].map(t => {
                const p = t.id === 'none' ? 0 : t.monthlyUsd * mult;
                const sel = state.splitMobileTierId === t.id;
                return `<div class="mini-tier-row ${sel ? 'selected' : ''}" onclick="window.selectSplitTier('mobile','${t.id}')">
                    <span>${sel ? '✅' : '⚪'} 📱 ${t.name}</span>
                    <strong style="color:#34d399;">${p === 0 ? (t.id === 'none' ? '0' : 'مجاناً') : fmtMoney(p) + cycLbl}</strong>
                </div>`;
            }).join('');
            box.innerHTML = `<div class="dual-split-grid">
                <div class="split-panel"><h3 style="margin:0 0 10px;font-size:.98rem;font-weight:900;">💻 أولاً: اختر باقة اللابتوب (خصم مستقل -20%)</h3>${deskRows}</div>
                <div class="split-panel"><h3 style="margin:0 0 10px;font-size:.98rem;font-weight:900;">📱 ثانياً: اختر باقة الجوال (من الـ 5 باقات المعتمدة)</h3>${mobRows}</div>
            </div>`;
            return;
        }

        const list = getActiveTiersList();
        if (!list.some(t => t.id === state.selectedTierId)) state.selectedTierId = 'smart';
        if (tEl) tEl.textContent = state.deviceEdition === 'mobile_only' ? 'اختر إحدى باقات «جوال السيطرة» الخمس المعتمدة' : (state.deviceEdition === 'desktop_only' ? 'اختر باقة «لابتوب السيطرة» الأساسية (مشمول خصم -20%)' : 'اختر باقة «السيطرة الهجينة» (لابتوب + جوال معاً)');
        if (sEl) sEl.textContent = 'الباقة الأساسية تمنحك النواة المحاسبية والمخزنية — ثم أضف أي برنامج من «خيارات السيطرة 20×1» في الخطوة 3 أدناه';

        const dMult = state.deviceEdition === 'desktop_only' ? 0.80 : 1.0;
        box.innerHTML = `<div class="tiers-grid">${list.map(t => {
            const isSel = t.id === state.selectedTierId;
            const isCur = t.id === state.currentTierId;
            const pricePeriod = t.monthlyUsd * dMult * mult;
            return `<div class="tier-card ${isSel ? 'selected' : ''}" onclick="window.selectTargetTier('${t.id}')">
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:6px;">
                        <span class="tier-badge" style="background:${t.color};">${isCur ? '✅ باقتك الحالية' : t.badge}</span>
                        <span style="font-size:.75rem;opacity:.72;font-weight:800;">${t.en}</span>
                    </div>
                    <div style="font-size:1.06rem;font-weight:900;">${t.name}</div>
                    <div class="tier-price">${pricePeriod === 0 ? 'مجاناً' : fmtMoney(pricePeriod)} <span style="font-size:.75rem;opacity:.82;font-weight:700;">${pricePeriod > 0 ? cycLbl : ''}</span></div>
                    <ul class="tier-feats">${t.bullets.map(b => `<li>✔ ${b}</li>`).join('')}</ul>
                </div>
                <button type="button" class="tier-pick-btn">${isSel ? '✅ الباقة المختارة' : 'اختر هذه الباقة'}</button>
            </div>`;
        }).join('')}</div>`;
    }

    window.renderSystemOptionsStore = function() {
        const grid = document.getElementById('pkg-addons20-grid');
        const badge = document.getElementById('pkg-addons20-live-badge');
        if (!grid) return;
        const q = String(document.getElementById('pkg-addons20-search')?.value || '').trim().toLowerCase();
        const mult = getCycleMult(), cycLbl = getCycleLabel();
        const scale = Number(masterCfg.ultra_anchor_usd || 300) / 300;
        const items = SYSTEM_OPTIONS_20.filter(o => !q || o.name.toLowerCase().includes(q) || o.roi.toLowerCase().includes(q) || o.slug.includes(q));

        grid.innerHTML = items.map(o => {
            const sel = state.selectedOptions[o.slug] || { d: false, m: false };
            const isHyb = sel.d && sel.m, hasAny = sel.d || sel.m;
            const pSingle = o.singleUsd * scale * mult;
            const pHyb = o.hybridUsd * scale * mult;
            const curDisp = isHyb ? `${fmtMoney(pHyb)}${cycLbl} (هجين موفّر ✨)` : (hasAny ? `${fmtMoney(pSingle)}${cycLbl}` : `من ${fmtMoney(pSingle)}${cycLbl}`);
            return `<div class="addon20-card ${isHyb ? 'is-hybrid' : (hasAny ? 'has-any' : '')}">
                <div>
                    <div class="addon20-top">
                        <div class="addon20-name">${o.icon} ${o.name}</div>
                        <span style="font-size:.74rem;font-weight:900;color:${isHyb ? '#fbbf24' : '#38bdf8'};white-space:nowrap;">${curDisp}</span>
                    </div>
                    <div class="addon20-roi">${o.roi}</div>
                </div>
                <div class="addon20-toggles">
                    <label class="dev-chk-pill ${sel.d ? 'on' : ''}"><input type="checkbox" ${sel.d ? 'checked' : ''} onchange="window.toggleSystemOption('${o.slug}','d',this.checked)" style="display:none;"> ${sel.d ? '✅' : '+'} 💻 لابتوب (${fmtMoney(pSingle)})</label>
                    <label class="dev-chk-pill ${sel.m ? 'on' : ''}"><input type="checkbox" ${sel.m ? 'checked' : ''} onchange="window.toggleSystemOption('${o.slug}','m',this.checked)" style="display:none;"> ${sel.m ? '✅' : '+'} 📱 جوال (${fmtMoney(pSingle)})</label>
                </div>
            </div>`;
        }).join('');

        const optInfo = calcOptions20MonthlyUsd();
        if (badge) {
            badge.innerHTML = optInfo.count === 0
                ? 'لم تُضف برامج اختيارية بعد (كل خيار اختياري تماماً)'
                : `✅ مختار (${optInfo.count}) برنامج${optInfo.bundleLabel ? ' — 🎁 ' + optInfo.bundleLabel : ''} = <span style="color:#fbbf24;">+${fmtMoney(optInfo.monthlyUsd * mult)}${cycLbl}</span>`;
        }
    };

    window.renderIndividualScreensPicker = function() {
        const tbl = document.getElementById('alsaytara-screens-picker-table');
        if (!tbl) return;
        const q = String(document.getElementById('pkg-screens-search')?.value || '').trim().toLowerCase();
        const mult = getCycleMult(), scale = Number(masterCfg.ultra_anchor_usd || 300) / 300;
        let html = `<thead><tr><th style="text-align:right;padding-right:12px;">الشاشة / التقرير / التنبيه الفردي</th><th>قيمة الإضافة</th><th>تفعيل في العقد</th></tr></thead><tbody>`;
        INDIVIDUAL_SCREEN_SECTIONS.forEach(sec => {
            const rows = sec.rows.filter(r => !q || r.name.toLowerCase().includes(q) || sec.title.toLowerCase().includes(q));
            if (!rows.length) return;
            html += `<tr class="pkg-sec-row"><td colspan="3">${sec.title}</td></tr>`;
            rows.forEach(r => {
                const isFree = r.priceUsd === 0;
                const checked = isFree || state.selectedScreens.has(r.id);
                const priceStr = isFree ? '✅ مشمولة مجاناً' : fmtMoney(r.priceUsd * scale * mult) + getCycleLabel();
                html += `<tr><td class="feat-col">${r.name}</td><td style="color:#fbbf24;font-weight:900;">${priceStr}</td><td>${isFree ? '<span class="cell-ok">✅ أساسي</span>' : `<label class="cell-ave" style="${checked ? 'background:rgba(16,185,129,.22);border-color:#34d399;color:#fff;' : ''}"><input type="checkbox" ${checked ? 'checked' : ''} onchange="window.toggleIndividualScreen('${r.id}',this.checked)" style="accent-color:#10b981;"> ${checked ? '✅ مختارة' : '+ أضف الشاشة'}</label>`}</td></tr>`;
            });
        });
        tbl.innerHTML = html + '</tbody>';
    };

    window.renderPackagesMatrixTable = function() {
        const tbl = document.getElementById('alsaytara-6tier-matrix');
        if (!tbl) return;
        const q = String(document.getElementById('pkg-feature-search')?.value || '').trim().toLowerCase();
        const activeTiers = getActiveTiersList();
        const mult = getCycleMult(), cycLbl = getCycleLabel(), scale = Number(masterCfg.ultra_anchor_usd || 300) / 300;
        const dMult = state.deviceEdition === 'desktop_only' ? 0.80 : 1.0;
        const saasTid = getSaasManagedTid();
        const tenantOv = (state.contractData && state.contractData.tenant_feature_overrides) || {};

        let thead = `<thead><tr><th style="text-align:right;padding-right:12px;">الميزة / النظام</th><th style="color:#fbbf24;">إضافة مفردة</th>`;
        activeTiers.forEach(t => {
            const p = t.monthlyUsd * dMult * mult;
            thead += `<th class="${t.id === state.selectedTierId ? 'pkg-tier-col-active' : ''}" onclick="window.selectTargetTier('${t.id}')" style="cursor:pointer;">
                <div>${t.name}</div><div style="color:#fbbf24;font-size:.82rem;margin-top:2px;">${p === 0 ? 'مجاناً' : fmtMoney(p) + cycLbl}</div>
            </th>`;
        });
        thead += `</tr></thead><tbody>`;

        let body = '';
        MATRIX_SECTIONS.forEach(sec => {
            const rows = sec.rows.filter(r => !q || r.name.toLowerCase().includes(q) || sec.title.toLowerCase().includes(q));
            if (!rows.length) return;
            body += `<tr class="pkg-sec-row"><td colspan="${activeTiers.length + 2}">${sec.title}</td></tr>`;
            rows.forEach(r => {
                const tCustom = tenantOv[r.id] || '';
                const saasBtn = saasTid ? `<button type="button" class="pkg-saas-toggle-btn ${tCustom === 'open' ? 'is-open' : (tCustom === 'locked' ? 'is-locked' : '')}" onclick="window.toggleSaasTenantFeature('${r.id}','${tCustom === 'open' ? 'locked' : (tCustom === 'locked' ? 'default' : 'open')}')">${tCustom === 'open' ? '🔓 مفتوحة' : (tCustom === 'locked' ? '🔒 مقفولة' : '⚙️ SaaS')}</button>` : '';
                body += `<tr><td class="feat-col">${r.name} ${saasBtn}</td><td style="color:#fbbf24;">${r.priceUsd > 0 ? fmtMoney(r.priceUsd * scale * mult) : '—'}</td>`;
                activeTiers.forEach((t, idx) => {
                    const vIdx = state.deviceEdition === 'mobile_only' ? [0, 1, 3, 4, 5][idx] : idx;
                    const v = r.vals[vIdx] || 'no';
                    let cell = v === 'ok' ? '<span class="cell-ok">✅ مشمول</span>' : (v === 'no' ? '<span class="cell-no">—</span>' : (v === 'ave'
                        ? `<label class="cell-ave"><input type="checkbox" ${state.selectedAddons.has(r.id) ? 'checked' : ''} onchange="window.togglePkgAddon('${r.id}',this.checked)"> + إضافة</label>`
                        : `<span>${v}</span>`));
                    body += `<td class="${t.id === state.selectedTierId ? 'pkg-tier-col-active' : ''}">${cell}</td>`;
                });
                body += `</tr>`;
            });
        });
        tbl.innerHTML = thead + body + '</tbody>';
    };

    function renderCountersGrid() {
        const box = document.getElementById('pkg-counters-grid');
        if (!box) return;
        const mult = getCycleMult(), scale = Number(masterCfg.ultra_anchor_usd || 300) / 300;
        const brMult = state.deviceEdition === 'desktop_only' ? 0.80 : (state.deviceEdition === 'mobile_only' ? 0.65 : 1.0);
        box.innerHTML = COUNTERS.map(c => {
            const qty = state.counters[c.id] || 0;
            const rawU = c.progressiveBranch ? Number(masterCfg.branch_unit_usd || 18) : c.unitUsd;
            const unitP = rawU * scale * (c.progressiveBranch ? brMult : 1.0) * (c.recurring ? mult : 1);
            let sub = `${fmtMoney(unitP)} ${c.recurring ? getCycleLabel() : '(مرة واحدة)'}`;
            if (c.progressiveBranch && qty > 0) {
                const f = calcProgressiveBranchFactor(qty);
                const save = qty >= 3 ? Math.round((1 - f / qty) * 1000) / 10 : 0;
                sub = `الإجمالي لـ (${qty}) فرع: <strong style="color:#34d399;">${fmtMoney(f * unitP)}</strong>${save > 0 ? ' (خصم -' + save + '% 🎁)' : ''}`;
            }
            return `<div class="pkg-stat-box" style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                <div><div style="font-weight:900;font-size:.86rem;">${c.label}</div><div style="font-size:.77rem;color:#fbbf24;font-weight:800;margin-top:2px;">${sub}</div></div>
                <div class="pkg-counter-box">
                    <button type="button" class="pkg-cnt-btn" onclick="window.stepPkgCounter('${c.id}',-1)">−</button>
                    <strong style="min-width:22px;text-align:center;">${qty}</strong>
                    <button type="button" class="pkg-cnt-btn" onclick="window.stepPkgCounter('${c.id}',1)">+</button>
                </div>
            </div>`;
        }).join('');
    }

    function renderStickyFooter() {
        const brk = document.getElementById('pkg-footer-breakdown');
        const tot = document.getElementById('pkg-selected-total-display');
        if (!brk || !tot) return;
        const q = calcFullQuote(), cycLbl = getCycleLabel();
        const extraBr = state.counters.extra_branches || 0;
        const extraUsr = state.counters.extra_users || 0;
        const pills = [`<span class="sum-pill">👑 ${q.baseLabel} (${DEV_LABELS[state.deviceEdition]})</span>`];
        if (q.optInfo.count > 0) pills.push(`<span class="sum-pill" style="border-color:#10b981;">🧩 ${q.optInfo.count} خيار سيطرة${q.optInfo.bundleLabel ? ' (' + q.optInfo.bundleLabel + ')' : ''}</span>`);
        if (state.selectedScreens.size > 0) pills.push(`<span class="sum-pill">🖥️ +${state.selectedScreens.size} شاشات فردية</span>`);
        if (extraBr > 0) pills.push(`<span class="sum-pill">🏛️ +${extraBr} فروع</span>`);
        if (extraUsr > 0) pills.push(`<span class="sum-pill">👥 +${extraUsr} مستخدمين</span>`);
        brk.innerHTML = pills.join('');
        tot.innerHTML = q.grand === 0 ? 'مجاناً (0 $)' : `${fmtMoney(q.grand)} <span style="font-size:.78rem;opacity:.85;">${cycLbl}</span>`;

        const saasBar = document.getElementById('pkg-saas-tenant-control-bar');
        const saasTid = getSaasManagedTid();
        if (saasBar && saasTid) {
            const cName = (state.contractData && state.contractData.contract && state.contractData.contract.company_name) || ('منشأة #' + saasTid);
            saasBar.style.display = 'flex'; saasBar.style.justifyContent = 'space-between'; saasBar.style.alignItems = 'center'; saasBar.style.flexWrap = 'wrap'; saasBar.style.gap = '10px';
            saasBar.innerHTML = `<div style="font-weight:900;">🏢 تحكم SaaS للمنشأة: <span style="color:#fbbf24;">${cName} (#${saasTid})</span></div>
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                    <label style="font-size:.82rem;font-weight:900;">🏛️ سقف الفروع: <input id="saas-max-branches-inp" type="number" min="1" max="999" value="3" class="pkg-input" style="width:62px;padding:4px 7px;"></label>
                    <button type="button" class="pkg-cta-btn" style="background:#7c3aed;color:#fff;padding:6px 11px;font-size:.8rem;" onclick="fetch('api/branches_governance.php?action=saas_set_license',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({target_tenant_id:'${saasTid}',enabled:true,max_branches:parseInt(document.getElementById('saas-max-branches-inp').value,10)||1})}).then(r=>r.json()).then(d=>{alert('✅ تم حفظ سقف الفروع ('+(d.license?d.license.max_branches:'')+')');})">حفظ الفروع</button>
                    <select id="saas-direct-tier-sel" class="pkg-input" style="padding:5px 9px;font-size:.84rem;">${TIERS.map(t => `<option value="${t.id}" ${t.id === state.currentTierId ? 'selected' : ''}>${t.name}</option>`).join('')}</select>
                    <button type="button" class="pkg-cta-btn" style="background:#059669;color:#fff;padding:6px 12px;font-size:.82rem;" onclick="window.applySaasDirectTier()">✅ حفظ الباقة</button>
                </div>`;
        }
    }

    function renderAll() {
        renderBaseTiersStep2();
        window.renderSystemOptionsStore();
        window.renderIndividualScreensPicker();
        window.renderPackagesMatrixTable();
        renderCountersGrid();
        renderStickyFooter();
    }

    window.setPkgDeviceEdition = function(mode) {
        state.deviceEdition = mode;
        ['both','desktop_only','mobile_only','split_custom'].forEach(m => document.getElementById('btn-dev-' + m)?.classList.toggle('active', m === mode));
        renderAll(); renderGrowthGuardianUI();
    };
    window.setPkgBillingCycle = function(cycle) {
        state.billingCycle = cycle;
        ['monthly','semiannual','annual','five_years','perpetual'].forEach(ck => document.getElementById('btn-cycle-' + ck)?.classList.toggle('active', ck === cycle));
        renderAll();
    };
    window.setPkgCurrency = function(cur) { state.currency = cur; renderAll(); renderSla9TiersTable(); };
    window.selectTargetTier = function(tierId) { state.selectedTierId = tierId; renderAll(); };
    window.selectSplitTier = function(which, tierId) {
        if (which === 'desktop') state.splitDesktopTierId = tierId; else state.splitMobileTierId = tierId;
        renderBaseTiersStep2(); renderStickyFooter();
    };
    window.setPkgStep3Tab = function(tab) {
        state.step3Tab = tab;
        ['addons20','screens','matrix'].forEach(t => {
            document.getElementById('btn-tab-' + t)?.classList.toggle('active', t === tab);
            const p = document.getElementById('step3-pane-' + t);
            if (p) p.style.display = t === tab ? 'block' : 'none';
        });
    };
    window.toggleSystemOption = function(slug, devKey, checked) {
        state.activeBundleKey = '';
        if (!state.selectedOptions[slug]) state.selectedOptions[slug] = { d: false, m: false };
        state.selectedOptions[slug][devKey] = !!checked;
        window.renderSystemOptionsStore(); renderStickyFooter();
    };
    window.applyOptionSectorBundle = function(key) {
        state.selectedOptions = {};
        state.activeBundleKey = '';
        if (key !== 'clear' && SECTOR_BUNDLES[key]) {
            const b = SECTOR_BUNDLES[key];
            state.activeBundleKey = key;
            const useD = state.deviceEdition !== 'mobile_only';
            const useM = state.deviceEdition !== 'desktop_only';
            b.slugs.forEach(s => { state.selectedOptions[s] = { d: useD || key === 'empire', m: useM || key === 'empire' }; });
        }
        window.renderSystemOptionsStore(); renderStickyFooter();
    };
    window.toggleIndividualScreen = function(id, checked) {
        if (checked) state.selectedScreens.add(id); else state.selectedScreens.delete(id);
        window.renderIndividualScreensPicker(); renderStickyFooter();
    };
    window.togglePkgAddon = function(addonId, checked) {
        if (checked) state.selectedAddons.add(addonId); else state.selectedAddons.delete(addonId);
        window.renderPackagesMatrixTable(); renderStickyFooter();
    };
    window.stepPkgCounter = function(cid, delta) {
        state.counters[cid] = Math.max(0, (state.counters[cid] || 0) + delta);
        renderCountersGrid(); renderStickyFooter();
    };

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
        try { data = await (await fetch('api/permissions-ai-governance.php?action=tenant_contract&tenant_id=' + encodeURIComponent(tid))).json(); } catch (e) {}
        state.contractData = data;
        if (data && data.master_contract) {
            masterCfg = Object.assign({}, masterCfg, data.master_contract);
            if (data.master_contract.default_currency && CURRENCIES[data.master_contract.default_currency]) {
                state.currency = data.master_contract.default_currency;
                const sel = document.getElementById('pkg-currency-sel'); if (sel) sel.value = state.currency;
            }
        }
        applyMasterRatiosToTiers();
        const c = (data && data.contract) || { company_name: 'منشأتك الحالية', status: 'active', valid_until: 'ساري', max_users: 5, active_users: 1, pending_upgrades: [] };
        const m = (data && data.matrix) || { ops_level: 3, ops_ai: 1, reports_level: 3, reports_ai: 1, alerts_level: 3, alerts_ai: 1, device_access: 'both' };
        const ai = (data && data.ai) || { ocr_quota_limit: -1, ocr_quota_used: 0 };
        state.currentTierId = inferCurrentTier(m, c.max_users);
        const curTier = TIERS.find(t => t.id === state.currentTierId) || TIERS[3];
        state.selectedTierId = state.currentTierId;

        const badge = document.getElementById('pkg-active-tier-badge');
        if (badge) badge.textContent = `باقتك الحالية: ${curTier.name}`;
        const grid = document.getElementById('pkg-contract-summary-grid');
        if (grid) {
            const devTxt = m.device_access === 'mobile_only' ? '📱 جوال فقط' : (m.device_access === 'desktop_only' ? '💻 لابتوب فقط' : '💻+📱 هجين');
            grid.innerHTML = `
                <div class="pkg-stat-box"><div class="pkg-stat-lbl">🏢 المنشأة وحالة الاشتراك</div><div class="pkg-stat-val">${c.company_name || 'المنشأة'} <span style="font-size:.78rem;color:#10b981;">(${c.status === 'active' ? 'نشط' : c.status})</span></div></div>
                <div class="pkg-stat-box"><div class="pkg-stat-lbl">👥 المستخدمون وبيئة التشغيل</div><div class="pkg-stat-val">${c.active_users} / ${c.max_users || '∞'} — ${devTxt}</div></div>
                <div class="pkg-stat-box"><div class="pkg-stat-lbl">🧾 استهلاك الـ OCR الذكي</div><div class="pkg-stat-val">${ai.ocr_quota_used} / ${ai.ocr_quota_limit < 0 ? 'مفتوح' : ai.ocr_quota_limit}</div></div>
                <div class="pkg-stat-box"><div class="pkg-stat-lbl">📅 صلاحية العقد</div><div class="pkg-stat-val">${c.valid_until ? String(c.valid_until).slice(0, 10) : 'مفتوح'}</div></div>`;
        }
        const pendBar = document.getElementById('pkg-pending-upgrades-bar');
        if (pendBar && Array.isArray(c.pending_upgrades) && c.pending_upgrades.length > 0) {
            const last = c.pending_upgrades[0];
            pendBar.innerHTML = `<div style="padding:8px 13px;border-radius:10px;background:rgba(16,185,129,.14);border:1.5px solid #10b981;font-weight:900;font-size:.84rem;">📨 آخر طلب ترقية: <strong>${last.target_tier}</strong> بقيمة <strong>${last.total_amount} ${last.currency}</strong> — <span style="color:#fbbf24;">${last.status === 'pending' ? 'بانتظار الاعتماد' : '✅ معتمد'}</span></div>`;
        }
        renderAll();
        renderSla9TiersTable();
        loadGrowthGuardian();
    }

    function renderSla9TiersTable() {
        const tbl = document.getElementById('alsaytara-sla-9tier-matrix');
        if (!tbl) return;
        const slaUsd = [150, 200, 350, 500, 900, 1200, 2000, 3000, 5000];
        const names = ['الأول','الثاني','الثالث','الرابع','الخامس','السادس','السابع','الثامن','التاسع 👑'];
        const rows = [
            ['تحديثات سحابية فورية للنظام والـ AI','✅','✅','✅','✅','✅','✅','✅','✅','✅'],
            ['جلسات مراجعة وإقفال السنة المالية','تدريب','تدريب','✅ 1','✅ 3','✅ 6','✅ 8','✅ 12','✅ 16','✅ 20'],
            ['ساعات التدريب الممنوحة سنوياً','—','—','4 س','8 س','10 س','12 س','14 س','16 س','18 س'],
            ['الدعم الفني هاتف وواتساب','2 س','4 س','8 س','12 س','مفتوح','مفتوح','مفتوح','مفتوح','مفتوح 24/7'],
            ['أرشفة النسخ الاحتياطي السحابي المشفر','—','—','—','—','—','—','—','✅','✅ + خادم بديل']
        ];
        tbl.innerHTML = '<thead><tr><th style="text-align:right;padding-right:12px;">بنود عقد الصيانة السنوي</th>' +
            names.map((n, i) => `<th>${n}<div style="color:#fbbf24;font-size:.78rem;">${fmtMoney(slaUsd[i])}/سنة</div></th>`).join('') +
            '</tr></thead><tbody>' + rows.map(r => `<tr><td class="feat-col">${r[0]}</td>` + r.slice(1).map(v => `<td>${v}</td>`).join('') + '</tr>').join('') + '</tbody>';
    }

    function getSelectedAddonsPayload() {
        const list = Array.from(state.selectedAddons);
        Object.keys(state.selectedOptions).forEach(slug => {
            const s = state.selectedOptions[slug];
            if (s && s.d) list.push('desk_' + slug);
            if (s && s.m) list.push('mobile_' + slug);
        });
        state.selectedScreens.forEach(sc => list.push(sc));
        return list;
    }

    window.submitInstantUpgradeRequest = async function() {
        const q = calcFullQuote();
        const cur = CURRENCIES[state.currency] || CURRENCIES.USD;
        const convertedTotal = Number((q.grand * cur.rate).toFixed(cur.dec));
        const companyName = (state.contractData && state.contractData.contract && state.contractData.contract.company_name) || '';
        const targetTier = state.deviceEdition === 'split_custom' ? `split:${state.splitDesktopTierId}+${state.splitMobileTierId}` : state.selectedTierId;
        try {
            const j = await (await fetch('api/permissions-ai-governance.php?action=submit_upgrade_request', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    tenant_id: getTid(), company_name: companyName, target_tier: targetTier,
                    billing_cycle: state.billingCycle, currency: state.currency, device_access: state.deviceEdition,
                    addons: getSelectedAddonsPayload(), counters: state.counters, total_amount: convertedTotal,
                    notes: `عقد محوكم: ${q.baseLabel} (${DEV_LABELS[state.deviceEdition]}) + ${q.optInfo.count} خيار سيطرة`
                })
            })).json();
            if (j && j.success) { alert(`✅ تم توثيق طلب العقد والترقية رقم #${j.request_id} بإجمالي ${fmtMoney(q.grand)}!`); loadLiveContract(); }
            else alert('تعذر تسجيل الطلب حالياً.');
        } catch (e) { alert('فشل الاتصال بالخادم.'); }
    };

    window.sendUpgradeViaWhatsApp = function() {
        const q = calcFullQuote();
        const companyName = (state.contractData && state.contractData.contract && state.contractData.contract.company_name) || 'مشترك السيطرة';
        const chosenOpts = SYSTEM_OPTIONS_20.filter(o => state.selectedOptions[o.slug] && (state.selectedOptions[o.slug].d || state.selectedOptions[o.slug].m))
            .map(o => `${o.name} (${state.selectedOptions[o.slug].d && state.selectedOptions[o.slug].m ? 'هجين' : (state.selectedOptions[o.slug].d ? 'لابتوب' : 'جوال')})`).join('، ');
        const msg = encodeURIComponent(`مرحباً إدارة منظومة السيطرة 👑\nالمنشأة: ${companyName}\nالباقة: ${q.baseLabel} (${DEV_LABELS[state.deviceEdition]})\nدورة الدفع: ${getCycleLabel()}\nخيارات السيطرة المختارة: ${chosenOpts || 'بدون إضافات'}\nالإجمالي المقدر: ${fmtMoney(q.grand)}`);
        window.open(`https://wa.me/96894700105?text=${msg}`, '_blank');
    };

    window.runAIPlanAdvisor = async function(presetText) {
        const inp = document.getElementById('pkg-ai-prompt'), out = document.getElementById('pkg-ai-advisor-result');
        const prompt = String(presetText || (inp ? inp.value : '') || '').trim();
        if (!prompt) { if (out) out.innerHTML = '<span style="color:#f87171;">⚠️ اكتب وصف نشاطك أولاً.</span>'; return; }
        if (inp && presetText) inp.value = presetText;
        if (out) out.innerHTML = '<span style="color:#38bdf8;">⏳ جاري ترشيح الباقة والخيارات المثالية...</span>';
        try {
            const j = await (await fetch('api/permissions-ai-governance.php?action=ai_recommend_tier', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ tenant_id: getTid(), prompt })
            })).json();
            if (j && j.success && j.recommendation) {
                state.selectedTierId = j.recommendation.tier || 'smart';
                if (j.recommendation.extra_warehouses) state.counters.extra_warehouses = j.recommendation.extra_warehouses;
                if (j.recommendation.extra_users) state.counters.extra_users = j.recommendation.extra_users;
                renderAll();
                if (out) out.innerHTML = `<span style="color:#34d399;">✅ توصية الذكاء الاصطناعي: ${j.recommendation.reason}</span>`;
            }
        } catch (e) { if (out) out.innerHTML = '<span style="color:#fbbf24;">تم اختيار السيطرة سمارت كأفضل توازن.</span>'; }
    };

    window.startAIPlanVoice = function() {
        const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SR) return alert('المتصفح لا يدعم الإملاء الصوتي.');
        const rec = new SR(); rec.lang = 'ar-SA';
        rec.onresult = e => window.runAIPlanAdvisor(e.results[0][0].transcript);
        rec.start();
    };

    window.toggleSaasTenantFeature = async function(featureId, mode) {
        const tid = Number(getSaasManagedTid() || 0); if (!tid) return;
        try {
            const r = await (await fetch('api/permissions-ai-governance.php?action=save_tenant_feature_override', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ target_tenant_id: tid, feature_id: featureId, mode })
            })).json();
            if (r && r.success && state.contractData) { state.contractData.tenant_feature_overrides = r.tenant_feature_overrides || {}; window.renderPackagesMatrixTable(); }
        } catch (e) {}
    };

    window.applySaasDirectTier = async function() {
        const tid = Number(getSaasManagedTid() || 0), tier = document.getElementById('saas-direct-tier-sel')?.value || 'smart';
        if (!tid) return;
        try {
            const r = await (await fetch('api/permissions-ai-governance.php?action=assign_tenant_tier', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ target_tenant_id: tid, target_tier: tier })
            })).json();
            if (r && r.success) { alert('✅ تم تحديث باقة المنشأة #' + tid); loadLiveContract(); }
        } catch (e) {}
    };

    let growthData = null;
    async function loadGrowthGuardian() {
        const isSaas = window.location.search.includes('saas_preview=1') || !!getSaasManagedTid();
        const card = document.getElementById('alsaytara-growth-guardian-card');
        if (!isSaas) { if (card) card.style.display = 'none'; return; }
        if (card) card.style.display = 'block';
        try { growthData = await (await fetch('api/permissions-ai-governance.php?action=adoption_guardian&tenant_id=' + encodeURIComponent(getTid()))).json(); } catch (e) {}
        renderGrowthGuardianUI();
    }
    function renderGrowthGuardianUI() {
        const body = document.getElementById('pkg-growth-guardian-body'), badge = document.getElementById('pkg-growth-pct-badge');
        if (!body || !growthData) return;
        const pct = Number(growthData.adoption_pct || 0);
        if (badge) badge.textContent = `نضج الاستخدام: ${pct}%`;
        body.innerHTML = `<div class="pkg-stat-box">نسبة استغلال المنشأة للباقة الحالية: <strong style="color:#34d399;">${pct}%</strong></div>`;
    }
    window.saveGrowthGuardianPolicy = async function() {
        try {
            const r = await (await fetch('api/permissions-ai-governance.php?action=save_growth_policy', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ coach_threshold: Number(document.getElementById('gp-coach-pct')?.value || 80), upsell_threshold: Number(document.getElementById('gp-upsell-pct')?.value || 90), auto_videos: document.getElementById('gp-auto-vid')?.checked ? 1 : 0, auto_trial_unlock: document.getElementById('gp-auto-trial')?.checked ? 1 : 0, apply_all_tracks: 1 })
            })).json();
            if (r && r.success) alert('✅ تم حفظ سياسة الحارس الأمين للتطوير.');
        } catch (e) {}
    };

    window.signInternationalContract = async function() {
        const signer = String(document.getElementById('intl-signer-name')?.value || '').trim();
        const role = String(document.getElementById('intl-signer-role')?.value || 'المدير المفوّض').trim();
        if (!signer) return alert('اكتب اسم المفوّض بالتوقيع أولاً.');
        if (!document.getElementById('intl-agree-chk')?.checked) return alert('يرجى التأشير على الموافقة القانونية.');
        const q = calcFullQuote();
        try {
            const r = await (await fetch('api/permissions-ai-governance.php?action=sign_international_contract', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ tenant_id: getTid(), signer_name: signer, signer_role: role, tier_id: state.selectedTierId, tier_name: q.baseLabel, device_edition: state.deviceEdition, billing_cycle: state.billingCycle, total_display: fmtMoney(q.grand) })
            })).json();
            if (r && r.success && r.certificate) { renderSignedContractBadge(r.certificate); alert(`✅ تم توثيق العقد ببصمة SHA-256: ${r.certificate.contract_hash}`); }
            else alert(r?.error || 'تعذر التوثيق.');
        } catch (e) { alert('فشل الاتصال.'); }
    };
    function renderSignedContractBadge(cert) {
        const el = document.getElementById('intl-contract-cert-box');
        if (!el || !cert) return;
        el.style.display = 'block';
        el.innerHTML = `✅ <strong>عقد موثّق إلكترونياً:</strong> ${cert.signer_name} (${cert.signer_role}) | ${cert.tier_name} (${cert.total_display}) | بصمة: <code>${cert.contract_hash}</code>`;
    }
    async function loadSignedContractCert() {
        try {
            const r = await (await fetch('api/permissions-ai-governance.php?action=get_signed_contract&tenant_id=' + encodeURIComponent(getTid()))).json();
            if (r && r.success && r.certificate) renderSignedContractBadge(r.certificate);
        } catch (e) {}
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => { loadLiveContract(); loadSignedContractCert(); });
    else { loadLiveContract(); loadSignedContractCert(); }
})(window);
