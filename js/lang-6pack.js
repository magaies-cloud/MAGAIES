/**
 * MAGAIEES ERP — Professor-Grade 3-Language Governance & Full-System AI Translator (v5)
 * Languages: Arabic ('ar'), Oxford Accounting English ('en'), Enterprise ERP Chinese ('zh')
 * Coverage: 100% of Main Screens, Sub-Screens, Popups, Sliding Drawers, Sidebar, Panoramic Flyouts,
 *           Tables, Reports, Search Fields, Placeholders, Tooltips, Dropdowns & Alerts.
 * Sacred Isolation: Preserves ONLY Holy Quran Verses (﴿...﴾, .quran-seamless-track, .kf-page-sheet) in Arabic.
 */
(function () {
    'use strict';
    if (window.__magaiesLang6PackV5) return;
    window.__magaiesLang6PackV5 = true;
    window.__magaiesLang6PackLoaded = true;

    const SUPPORTED = ['ar', 'en', 'zh'];
    const LANG_IDX = { en: 0, zh: 1 };
    const AR_RE = /[\u0600-\u06FF]/;
    const CACHE_KEY_PREFIX = 'magaies_ui_tr_v6_oxford_';

    // ── 1. Strict Preventive Language Governance Lock (حوكمة وقائية صارمة) ──
    const rawGetItem = Storage.prototype.getItem;
    const rawSetItem = Storage.prototype.setItem;

    function readCookieLang() {
        const m = document.cookie.match(/(?:^|;\s*)erp_lang=(ar|en|zh)(?:;|$)/);
        return m ? m[1] : '';
    }

    function getGovernedLang() {
        let lg = '';
        try { lg = rawGetItem.call(localStorage, 'erp_lang') || ''; } catch (e) {}
        if (!SUPPORTED.includes(lg)) lg = readCookieLang();
        return SUPPORTED.includes(lg) ? lg : 'ar';
    }

    function writeLangEverywhere(lg) {
        const valid = SUPPORTED.includes(lg) ? lg : 'ar';
        window.__mgAllowLangWrite = true;
        try {
            rawSetItem.call(localStorage, 'erp_lang', valid);
            for (let i = 0; i < localStorage.length; i++) {
                const k = localStorage.key(i);
                if (k && /^tenant_\d+_erp_lang$/.test(k)) {
                    rawSetItem.call(localStorage, k, valid);
                }
            }
            if (typeof window.getTenantKey === 'function') {
                rawSetItem.call(localStorage, window.getTenantKey('erp_lang'), valid);
            }
        } catch (e) {}
        window.__mgAllowLangWrite = false;
        try { document.cookie = 'erp_lang=' + valid + '; path=/; max-age=31536000; SameSite=Lax'; } catch (e) {}
        const html = document.documentElement;
        if (html) {
            html.setAttribute('lang', valid);
            html.setAttribute('dir', valid === 'ar' ? 'rtl' : 'ltr');
        }
        const badge = document.getElementById('hdr-mini-lang-code');
        if (badge) badge.textContent = ({ ar: 'عربي', en: 'EN', zh: '中文' })[valid] || 'عربي';
        return valid;
    }

    // Prevent accidental background cloud/state overwrites of erp_lang
    if (!window.__mgStorageGuarded) {
        window.__mgStorageGuarded = true;
        Storage.prototype.setItem = function (key, val) {
            if (this === localStorage && (key === 'erp_lang' || /^tenant_\d+_erp_lang$/.test(String(key)))) {
                const target = String(val || '').trim();
                const current = getGovernedLang();
                if (!window.__mgAllowLangWrite && target !== current) {
                    return; // Blocked unauthorized language drift
                }
            }
            return rawSetItem.call(this, key, val);
        };
    }

    // ── 2. Authoritative Oxford Accounting English & Enterprise SAP/Kingdee Chinese Dictionary ──
    const PAIRS = {
        // Brand, Header, Prayer, Quran & Themes
        'السيطرة': ['AL-SAYTARA', '统御ERP'],
        'السيطرة ERP': ['AL-SAYTARA ERP', '统御企业ERP'],
        'السيطرة (AL-SAYTARA)': ['AL-SAYTARA ERP', '统御系统 (AL-SAYTARA)'],
        'نظام إدارة الشركات': ['Enterprise ERP System', '企业资源管理ERP系统'],
        'لوحة التحكم': ['Dashboard', '控制面板'],
        'نسخة الجوال': ['Mobile Edition', '手机端'],
        'خروج': ['Sign Out', '退出登录'],
        'تسجيل الخروج': ['Sign Out', '退出登录'],
        'الرجوع': ['Back', '返回'],
        'رجوع': ['Back', '返回'],
        'القرآن': ['Holy Quran', '尊贵古兰经'],
        'القرآن الكريم': ['The Holy Quran', '尊贵古兰经'],
        'القرآن المجيد': ['The Noble Quran', '尊贵古兰经'],
        'مصحف الملك فهد والمجوّد': ['King Fahd & Tajweed Mushaf', '法赫德国王与泰吉威德诵读本'],
        'مصحف الملك فهد والتجويد': ['King Fahd & Tajweed Mushaf', '法赫德国王与泰吉威德诵读本'],
        'محراب التلاوة والترتيل': ['Recitation & Tartil Mihrab', '古兰经诵读圣龛'],
        'القارئ المرتل': ['Reciter', '诵读者'],
        'نظام التكرار': ['Repeat Mode', '重复模式'],
        'تلاوة متصلة بدون تكرار': ['Continuous Recitation (No Repeat)', '连续诵读（不重复）'],
        'تكرار الآية ٣ مرات ثم متابعة': ['Repeat Verse 3x then Continue', '重复3次后继续'],
        'تكرار الآية ٥ مرات ثم متابعة': ['Repeat Verse 5x then Continue', '重复5次后继续'],
        'تكرار الآية المحددة باستمرار': ['Loop Selected Verse Continuously', '持续循环所选经文'],
        'بدء التلاوة المتصلة': ['Start Continuous Recitation', '开始连续诵读'],
        'بدء التلاوة': ['Start Recitation', '开始诵读'],
        'أمين المخزن': ['Storekeeper', '仓库管理员'],
        'جزئي': ['Partial', '部分'],
        'مكتمل': ['Completed', '已完成'],
        'أعمدة': ['Columns', '列设置'],
        'الأعمدة': ['Columns', '列设置'],
        'مسح ذكي': ['Smart Scan', '智能扫描'],
        'المسح الذكي': ['Smart Scan', '智能扫描'],
        'من حساب': ['From Account', '转出账户'],
        'إلى حساب': ['To Account', '转入账户'],
        'طرق الدفع والتفصيل': ['Payment Methods & Breakdown', '付款方式与结算明细'],
        'طرق الدفع': ['Payment Methods', '付款方式'],
        'رقم التحويلة': ['Transfer Ref No.', '转账参考号'],
        'إلى بنك': ['To Bank', '收款银行'],
        'من بنك': ['From Bank', '付款银行'],
        'تحويلة المبلغ': ['Transfer Amount', '转账金额'],
        'مبلغ التحويلة': ['Transfer Amount', '转账金额'],
        'وارد': ['Inward', '入库'],
        'صادر': ['Outward', '出库'],
        'الوارد': ['Inward', '入库量'],
        'الصادر': ['Outward', '出库量'],
        'الرصيد التراكمي': ['Running Balance', '累计结存'],
        'رصيد سابق': ['Previous Balance', '上期余额'],
        'رصيد حالي': ['Current Balance', '当前余额'],
        'مواصلة التلاوة تلقائياً للآيات التالية': ['Auto-continue to following verses', '自动连续诵读后续经文'],
        'حجم الخط والعرض': ['Font Size & Zoom', '字体与显示缩放'],
        'تشغيل التمرير الهادئ للأعلى': ['Start Gentle Auto-Scroll', '开启平滑向上滚动'],
        'سرعة التمرير': ['Scroll Speed', '滚动速度'],
        'نوع المصحف والخط (شامل المجوّد والمصور):': ['Mushaf Edition & Script (Tajweed & Illustrated):', '古兰经版本与字体（含彩色诵读与影印版）:'],
        'المصحف المجوّد الملوّن (أحكام التجويد)': ['Color-Coded Tajweed Mushaf', '泰吉威德彩色规则诵读本'],
        'خط مصحف الملك فهد العثماني (حفص)': ['King Fahd Uthmani Script (Hafs)', '法赫德国王奥斯曼体（哈夫斯传述）'],
        'خط أميري قرآني كلاسيكي': ['Classical Amiri Quranic Script', '阿米里经典古兰经体'],
        'خط النسخ القرآني الواضح (شهرزاد)': ['Clear Quranic Naskh Script', '清晰纳斯赫古兰经体'],
        'خط النسخ الحديث فائق الوضوح': ['Ultra-Clear Modern Naskh Script', '超清现代纳斯赫体'],
        'المصحف المصور (صفحات المدينة المنورة)': ['Illustrated Madinah Mushaf Pages', '麦地那印经局原版影印页'],
        'التكبير والتصغير (للخط والمصور):': ['Zoom & Font Size:', '字体与页面缩放:'],
        'تشغيل الصعود التلقائي للأعلى': ['Start Auto-Scroll Upward', '开启自动向上滚动'],
        'إيقاف الصعود التلقائي': ['Pause Auto-Scroll', '暂停自动滚动'],
        'سرعة الصعود:': ['Scroll Speed:', '滚动速度:'],
        'السورة:': ['Surah:', '章 (Surah):'],
        'الجزء:': ['Juz:', '卷 (Juz):'],
        'الصفحة:': ['Page:', '页码:'],
        'التلاوة المستمرة وتكرار الآيات:': ['Continuous Recitation & Verse Repeat:', '连续诵读与经文重复:'],
        'تكرار الآية:': ['Verse Repeat:', '经文重复:'],
        'بدون تكرار (قراءة مستمرة ∞)': ['No Repeat (Continuous ∞)', '不重复（连续播放 ∞）'],
        'تكرار الآية مرتين ثم متابعة': ['Repeat Verse 2x then Continue', '重复2次后继续'],
        'تكرار الآية 3 مرات ثم متابعة': ['Repeat Verse 3x then Continue', '重复3次后继续'],
        'تكرار الآية 5 مرات ثم متابعة': ['Repeat Verse 5x then Continue', '重复5次后继续'],
        'تكرار هذه الآية فقط بلا توقف ∞': ['Loop Current Verse Indefinitely ∞', '无限循环当前经文 ∞'],
        'حدد أي آية ثم اضغط اقرأ للتلاوة المستمرة': ['Select any verse then press Play for continuous recitation', '点击任意经文后按播放开始连续诵读'],
        'اقرأ مستمر ∞': ['Continuous Play ∞', '连续诵读 ∞'],
        'استمرار لا نهائي بعد الآية المحددة': ['Continue endlessly after selected verse', '所选经文后无限连续播放'],
        'الفجر': ['Fajr', '晨礼'],
        'الشروق': ['Sunrise', '日出'],
        'الظهر': ['Dhuhr', '晌礼'],
        'العصر': ['Asr', '晡礼'],
        'المغرب': ['Maghrib', '昏礼'],
        'العشاء': ['Isha', '宵礼'],
        'درع السيادة': ['Sovereign Shield', '主权护盾'],
        'درع الحماية': ['Security Shield', '安全护盾'],
        'المرشد': ['Smart Guide', '智能向导'],
        'الإذاعة': ['Live Radio', '在线电台'],
        'الحوار': ['Voice AI', '智能语音'],
        'السمات': ['Themes', '主题外观'],
        'السمات السبعة المعتمدة': ['Approved Master Themes', '官方认证主题外观'],
        'السمات السبعة المعتمدة والموحدة': ['Unified Approved Master Themes', '统一认证系统主题'],
        'الفاتحة والنهارية': ['Light & Daytime Themes', '浅色与日间主题'],
        'الداكنة والمسائية': ['Dark & Night Themes', '深色与夜间主题'],
        'مفعلة': ['Active', '已启用'],
        'مفعل': ['Enabled', '已启用'],
        'نشط': ['Active', '活跃'],
        'غير نشط': ['Inactive', '未启用'],
        'بورصة السيطرة': ['Market Exchange Ticker', '实时行情看板'],
        'مكة': ['Makkah Haram', '麦加禁寺'],
        'المدينة': ['Madinah Haram', '麦地那圣寺'],
        'المجد': ['Al-Majd', '荣耀频道'],
        'الجزيرة': ['Al Jazeera', '半岛电视台'],
        'البخاري': ['Sahih Al-Bukhari', '布哈里圣训'],
        'مسلم': ['Sahih Muslim', '穆斯林圣训'],
        'الرياض': ['Riyadh Quran', '利雅得古兰经台'],
        'الشمائل': ['Prophetic Biography', '先知品德'],
        'السيرة': ['Seerah Radio', '先知传记台'],
        'الصحابة': ['Companions Radio', '圣门弟子传'],
        'إيقاف': ['Stop', '停止'],
        'تشغيل': ['Play', '播放'],
        'جاهزة للتشغيل': ['Ready to Play', '准备播放'],

        // Sidebar & All 115 Panoramic Sliding Flyout Items (الشريط الجانبي والشريط المنزلق)
        'قائمة الاختصارات': ['Quick Shortcuts Menu', '快捷功能菜单'],
        'لوحة التحكم التنفيذية الشاملة': ['Executive Command Dashboard', '高管综合控制面板'],
        'الحارس والمستشار الذكي الشامل 360°': ['360° AI Guardian & Executive Advisor', '360°智能卫士与顾问'],
        'التنبؤ المالي الذكي (AI)': ['AI Financial Forecasting', 'AI智能财务预测'],
        'إدارة المهام والأعمال التنفيذية 360°': ['360° Executive Tasks & Operations', '360°行政任务与作业管理'],
        'سجل الرقابة والتدقيق الجنائي 360°': ['360° Forensic Audit & Compliance Log', '360°审计追踪与合规日志'],
        'بورصة ومحول سعر الصرف والعملات': ['FX Exchange & Currency Converter', '外汇牌价与货币换算'],
        'المبيعات': ['Sales', '销售管理'],
        'المبيعات المباشرة': ['Direct Sales', '直接销售'],
        'فاتورة مبيعات': ['Sales Invoice', '销售发票'],
        'تسليم وتقسيم مبيعات': ['Sales Delivery & Split Dispatch', '销售发货与分批配送'],
        'فاتورة مبدئية': ['Proforma Invoice', '形式发票'],
        'فاتورة مبدئية (غير ملزمة)': ['Proforma Invoice (Non-Binding)', '形式发票（非正式）'],
        'فاتورة مبدئية (مشتريات)': ['Purchase Proforma Invoice', '采购形式发票'],
        'فاتورة مبدئية (مبيعات)': ['Sales Proforma Invoice', '销售形式发票'],
        'مرتجع المبيعات واسترداد البضائع': ['Sales Return & Goods Recovery', '销售退货与商品退回'],
        'مردود مبيعات': ['Sales Return', '销售退货'],
        'حجوزات المبيعات': ['Sales Reservations', '销售预留单'],
        'المشتريات': ['Purchases', '采购管理'],
        'مشتريات': ['Purchases', '采购'],
        'مبيعات': ['Sales', '销售'],
        'فاتورة مشتريات': ['Purchase Invoice', '采购发票'],
        'استلام المشتريات': ['Goods Receipt (GRN)', '采购收货 (GRN)'],
        'استلام مشتريات': ['Goods Receipt (GRN)', '采购收货 (GRN)'],
        'استلام مشتريات (GRN)': ['Goods Receipt Note (GRN)', '采购收货单 (GRN)'],
        'استلام بضاعة': ['Goods Receipt', '商品收货'],
        'استرداد بضاعة': ['Purchase Return', '采购退货'],
        'مردود مشتريات': ['Purchase Return', '采购退货'],
        'استرداد مشتريات': ['Purchase Return', '采购退货'],
        'مرتجع المشتريات واسترداد البضائع': ['Purchase Return & Goods Refund', '采购退货与物资退还'],
        'اعتمادية الموردين': ['Vendor Reliability', '供应商可靠性'],
        'اعتمادية الموردين 360°': ['Vendor Reliability 360°', '供应商可靠性评估 360°'],
        'مؤشر اعتمادية الموردين 360°': ['Vendor Reliability Index 360°', '供应商可靠性指数 360°'],
        'اعتمادية وموثوقية الموردين 360°': ['Vendor Reliability & Rating 360°', '供应商信用与可靠性 360°'],
        'مسح فاتورة مشتريات': ['OCR Purchase Invoice Scan', '扫描识别采购发票'],
        'مسح فاتورة': ['Scan Invoice (OCR)', '扫描发票'],
        'الأسعار': ['Pricing', '价格管理'],
        'المعاملات المالية': ['Financial Transactions', '财务往来'],
        'حركة مالية': ['Financial Voucher', '财务收支单'],
        'حركة مالية:': ['Financial Entry:', '财务分录:'],
        'حركة مالية مجمعة': ['Batch Financial Voucher', '批量财务收支单'],
        'قيد يومية': ['Journal Entry', '日记账分录'],
        'قيود يومية': ['Journal Entries', '日记账分录'],
        'ترحيل الحسابات': ['Account Posting', '账务过账'],
        'ترحيل الإشعارات': ['Receipt Notifications Posting', '电子回单过账'],
        'دورة الشيكات': ['Cheque Lifecycle', '支票流转管理'],
        'إدارة الشيكات': ['Cheque Management', '支票管理'],
        'مستشار AI للأموال والسيولة': ['AI Treasury & Liquidity Advisor', 'AI资金与流动性顾问'],
        'تقارير المخازن': ['Inventory Reports', '库存报表'],
        'تقارير المخازن الذكية': ['Smart Inventory Reports', '智能库存报表'],
        'تقارير المخزن الذكية': ['Smart Warehouse Reports', '智能仓库报表'],
        'تقارير المخزون والجرد': ['Inventory & Stocktake Reports', '库存与盘点报表'],
        'تقارير المخازن والأصناف': ['Warehouse & Item Reports', '仓库与商品报表'],
        'تقارير المخازن والأصناف الحية': ['Live Warehouse & Item Reports', '实时仓库与商品报表'],
        'سجل الأصناف': ['Item Master Register', '商品登记簿'],
        'أرصدة الأصناف والمخازن': ['Item & Warehouse Stock Balances', '商品与仓库库存余额'],
        'سجل الحركة الموحد': ['Unified Stock Movement Ledger', '统一库存流水账'],
        'حركات البضائع': ['Stock Movements', '商品出入库流水'],
        'حركة الأصناف': ['Item Movement Ledger', '单品出入库明细'],
        'حركة المخازن': ['Warehouse Movement Ledger', '仓库出入库明细'],
        'ملخص الحركات': ['Movement Summary', '出入库汇总表'],
        'التحليلات المرئية': ['Visual Analytics', '可视化分析'],
        'الجرد الشامل': ['Physical Stocktake', '全面实地盘点'],
        'تسوية جردية': ['Stock Adjustment', '盘点差异调整'],
        'قائمة الأصناف الشاملة': ['Master Item Catalog', '商品总目录'],
        'أرباح الأصناف وهوامشها': ['Item Profitability & Margins', '商品毛利与利润率'],
        'الحركة التفصيلية للصنف': ['Detailed Item Audit Trail', '商品详细流水账'],
        'الحركة التجارية للصنف': ['Commercial Item Turnover', '商品购销流转表'],
        'حركة الأصناف (تجميعي)': ['Consolidated Item Movements', '商品出入库汇总'],
        'جرد وتقييم المخزون الفعلي': ['Physical Inventory Valuation', '实际库存盘点与估值'],
        'فروقات وعجز الجرد': ['Stock Variance & Shrinkage', '盘点盈亏与损耗表'],
        'جرد تاريخي للصلاحية': ['Historical Expiry & Batch Audit', '效期与批次历史盘点'],
        'حركة المراجع المرتبطة': ['Linked Reference Audit Trail', '关联单据穿透追踪'],
        'سلسلة الإمداد العالمية (FEFO/FIFO/جرد)': ['Global Supply Chain (FIFO/FEFO)', '全球供应链 (先进先出/近效期先出)'],
        'مستشار AI للبضائع والمخازن': ['AI Inventory & Stock Advisor', 'AI库存与仓储顾问'],
        'تقارير مالية': ['Financial Reports', '财务报表'],
        'التقارير المالية والمحاسبية': ['Financial & Accounting Reports', '财务与会计报表'],
        'دفتر الأستاذ العام': ['General Ledger', '总分类账'],
        'أرصدة الحسابات': ['Account Balances', '科目余额表'],
        'دفتر اليومية العامة': ['General Journal', '普通日记账'],
        'شجرة الحسابات الموحدة': ['Unified Chart of Accounts', '统一会计科目表'],
        'شجرة الحسابات': ['Chart of Accounts', '会计科目表'],
        'سجل الذمم الموحد (عملاء/موردين)': ['Unified AR/AP Sub-Ledger', '应收应付往来总账'],
        'سجل النقدية والبنوك والشيكات': ['Cash, Bank & Cheques Ledger', '现金银行与支票日记账'],
        'ميزان المراجعة': ['Trial Balance', '试算平衡表'],
        'ميزان المراجعة العام': ['General Trial Balance', '总试算平衡表'],
        'الميزانية العمومية': ['Balance Sheet', '资产负债表'],
        'الأرباح والخسائر': ['Profit & Loss (P&L)', '损益表'],
        'قائمة الدخل والأرباح': ['Income Statement (P&L)', '利润表（损益表）'],
        'قائمة الدخل التشغيلي': ['Operating Income Statement', '营业利润表'],
        'التدفقات النقدية': ['Cash Flow Statement', '现金流量表'],
        'التدفقات النقدية والتنبؤ': ['Cash Flow & Liquidity Forecast', '现金流量与资金预测'],
        'تقرير مركز الكلفة': ['Cost Center Report', '成本中心报表'],
        'مركز الكلفة': ['Cost Center', '成本中心'],
        'مركز التكلفة': ['Cost Center', '成本中心'],
        'مراكز التكلفة': ['Cost Centers', '成本中心'],
        'أعمار الديون وسقوف الائتمان': ['Debt Aging & Credit Limits', '账龄分析与授信额度'],
        'أرصدة العملاء': ['Customer Balances (AR)', '客户应收余额表'],
        'أرصدة الموردين': ['Supplier Balances (AP)', '供应商应付余额表'],
        'تسديدات وأقساط العملاء': ['Customer Collections & Installments', '客户回款与分期明细'],
        'تسديدات وأقساط الموردين': ['Supplier Settlements & Installments', '供应商付款与分期明细'],
        'الحركة التجارية للمبيعات': ['Commercial Sales Turnover', '销售业务往来汇总'],
        'الحركة التجارية للمشتريات': ['Commercial Purchase Turnover', '采购业务往来汇总'],
        'التقارير التوزيعية والربحية': ['Distributive & Profitability Reports', '分销与盈利分析报表'],
        'مولد التقارير الحر': ['Custom Report Builder', '自定义报表生成器'],
        'التحليل البصري الشامل': ['Executive Visual Analytics', '综合可视化商业分析'],
        'رادار المخاطر وتمركز الائتمان': ['Credit Concentration & Risk Radar', '信用集中度与风险雷达'],
        'بوابة القوائم الختامية والزكاة': ['Final Statements & Zakat Portal', '年终决算与天课申报门户'],
        'مركز الحوكمة والإقفال والمطابقة البنكية': ['Governance, Period Close & Bank Recon', '财务治理、结账与银行对账中心'],
        'البيانات الأساسية': ['Master Data', '基础资料'],
        'الخزن والنقدية': ['Cash Safes & Treasury', '现金金库管理'],
        'البنوك والمحافظ': ['Banks & Digital Wallets', '银行账户与电子钱包'],
        'العملاء': ['Customers', '客户档案'],
        'الموردين': ['Suppliers', '供应商档案'],
        'الموردون': ['Suppliers', '供应商档案'],
        'المخازن': ['Warehouses', '仓库管理'],
        'المخازن والمستودعات': ['Warehouses & Depots', '仓库与库区档案'],
        'الأصناف والمنتجات': ['Items & Products', '商品与物料档案'],
        'الموظفين': ['Employees', '员工档案'],
        'الموظفون': ['Employees', '员工档案'],
        'التنبيهات': ['Alerts', '系统预警'],
        'الإنذارات الحية النشطة': ['Active Live Alerts', '实时活跃警报'],
        'مصفوفة التنبيهات (88 قاعدة)': ['Alert Governance Matrix (88 Rules)', '智能预警矩阵（88条规则）'],
        'تنبيهات المبيعات والأسعار': ['Sales & Pricing Alerts', '销售与价格异动预警'],
        'تنبيهات المخازن والرواكد': ['Stockout & Slow-Moving Alerts', '库存短缺与滞销预警'],
        'تنبيهات الخزينة والسيولة': ['Treasury & Liquidity Alerts', '金库与现金流预警'],
        'تنبيهات المشتريات والمطابقة': ['Purchase & Three-Way Match Alerts', '采购与三单匹配预警'],
        'تنبيهات ائتمان العملاء': ['Customer Credit Limit Alerts', '客户超授信额度预警'],
        'تنبيهات الأمان والرقابة': ['Security & Audit Control Alerts', '安全合规与内控预警'],
        'التنبؤ بالمخاطر والذكاء الاصطناعي': ['AI Risk Prediction Radar', 'AI智能风险预测雷达'],
        'أدوات مساعدة': ['Utility Tools', '辅助工具箱'],
        'تشغيل / إظهار شريط بورصة السيطرة الحي': ['Toggle Live Market Exchange Ticker', '显示/切换实时行情滚动条'],
        'بورصة السيطرة (العامة والداخلية — التحكم)': ['Market Ticker Control Center', '行情看板控制中心'],
        'المساعد الذكي التفاعلي': ['Interactive AI ERP Copilot', '交互式AI智能助手'],
        'استوديو القرآن الكريم MP3': ['Holy Quran MP3 Studio', '古兰经MP3音频中心'],
        'البث الحي للقنوات والإذاعات': ['Live Broadcast & Radio Channels', '直播频道与在线广播'],
        'الدعم النفسي والذهني والترفيهي': ['Wellness & Focus Suite', '身心舒缓与专注空间'],
        'حاسبة الميراث والزكاة': ['Zakat & Inheritance Calculator', '天课与遗产分配计算器'],
        'الموسوعة الفقهية والفتاوى': ['Islamic Jurisprudence & Fatwa Library', '伊斯兰商法与教法百科'],
        'الأدوات الهندسية والحاسبات': ['Engineering & Unit Calculators', '工程换算与专业计算器'],
        'الإعدادات': ['Settings', '系统设置'],
        'إعدادات النظام العامة': ['General System Configuration', '系统全局参数设置'],
        'الخطوط وحجم العرض': ['Typography & Display Scaling', '字体与显示比例设置'],
        'المستخدمون والصلاحيات': ['Users, Roles & Permissions', '用户与角色权限管理'],
        'النسخ الاحتياطي والاستعادة': ['Backup & Disaster Recovery', '数据备份与恢复'],
        'سجل الرقابة والتدقيق وتتبع العمليات': ['Audit Trail & Activity Log', '操作审计与全链路日志'],
        'الصندوق الأسود': ['Forensic Audit Box', '审计黑匣子'],
        'تصميم وطباعة الباركود': ['Barcode Designer & Label Printing', '条码设计与标签打印'],

        // Purchase, Sales, Vouchers, Logistics & Financial Strip Exact Terms
        'إضافة مورد جديد': ['Add New Supplier', '新增供应商'],
        'إضافة عميل جديد': ['Add New Customer', '新增客户'],
        'إضافة صنف جديد': ['Add New Item', '新增商品'],
        'اسم المورد': ['Supplier Name', '供应商名称'],
        'اسم العميل': ['Customer Name', '客户名称'],
        'اسم الصنف': ['Item Name', '商品名称'],
        'اسم الحساب': ['Account Name', '账户名称'],
        'اسم البنك': ['Bank Name', '银行名称'],
        'اسم المخزن': ['Warehouse Name', '仓库名称'],
        'رقم الهاتف': ['Phone Number', '电话号码'],
        'الهاتف': ['Phone', '电话'],
        'العنوان': ['Address', '地址'],
        'البريد الإلكتروني': ['Email Address', '电子邮箱'],
        'الرقم الضريبي': ['Tax ID / VAT No.', '纳税人识别号'],
        'الرصيد الافتتاحي': ['Opening Balance', '期初余额'],
        'الرصيد الافتتاحي (له علينا + / لنا عليه -)': ['Opening Balance (Credit + / Debit -)', '期初余额（应付 + / 应收 -）'],
        'حد الائتمان': ['Credit Limit', '授信额度'],
        'سقف الائتمان': ['Credit Limit', '授信上限'],
        'حفظ المورد': ['Save Supplier', '保存供应商'],
        'حفظ العميل': ['Save Customer', '保存客户'],
        'حفظ الفاتورة': ['Save Invoice', '保存发票'],
        'حفظ السند': ['Save Voucher', '保存凭证'],
        'حفظ القيد': ['Save Entry', '保存分录'],
        'تصفية الفواتير': ['Filter Invoices', '筛选发票'],
        'تصفية النتائج': ['Filter Results', '筛选结果'],
        'بحث عام': ['Global Search', '全局搜索'],
        'بحث': ['Search', '搜索'],
        'رقم الفاتورة': ['Invoice No.', '发票号码'],
        'رقم السند': ['Voucher No.', '凭证编号'],
        'رقم الاستلام': ['GRN No.', '收货单号'],
        'رقم المرجع': ['Ref No.', '参考单号'],
        'المرجع': ['Reference', '参考号'],
        'الرقم': ['No.', '编号'],
        'الكود': ['Code', '编码'],
        'كود الصنف': ['Item Code', '商品编码'],
        'الباركود': ['Barcode', '条形码'],
        'الحالة (مرحلة / مسودة)': ['Status (Posted / Draft)', '状态（已过账 / 草稿）'],
        'المخزن (أو قيد الاستلام)': ['Warehouse (or Pending Receipt)', '仓库（或待收货）'],
        'قيد الاستلام': ['Pending Receipt', '待收货'],
        'قيد التسليم': ['Pending Delivery', '待发货'],
        'مسلمة بالكامل': ['Fully Delivered', '已全部交付'],
        'مستلمة بالكامل': ['Fully Received', '已全部收货'],
        'مسلمة جزئياً': ['Partially Delivered', '部分交付'],
        'مستلمة جزئياً': ['Partially Received', '部分收货'],
        'مرحلة': ['Posted', '已过账'],
        'مرحل': ['Posted', '已过账'],
        'غير مرحل': ['Unposted', '未过账'],
        'معلق': ['Pending', '待处理'],
        'مسودة': ['Draft', '草稿'],
        'ملغاة': ['Cancelled', '已作废'],
        'ملغي': ['Cancelled', '已作废'],
        'معتمدة': ['Approved', '已审核'],
        'معتمد': ['Approved', '已审核'],
        'كل الحالات': ['All Statuses', '全部状态'],
        'اليوم': ['Today', '今天'],
        'أمس': ['Yesterday', '昨天'],
        'هذا الأسبوع': ['This Week', '本周'],
        'آخر 7 أيام': ['Last 7 Days', '最近7天'],
        'آخر 30 يوم': ['Last 30 Days', '最近30天'],
        'الشهر الحالي': ['Current Month', '本月'],
        'هذا الشهر': ['This Month', '本月'],
        'السنة الحالية': ['Current Year', '本年'],
        'فترة مخصصة': ['Custom Period', '自定义期间'],
        'طباعة السجل': ['Print Register', '打印列表'],
        'سجل فواتير المشتريات': ['Purchase Invoices Register', '采购发票记录表'],
        'سجل فواتير المبيعات': ['Sales Invoices Register', '销售发票记录表'],
        'الذكاء الاصطناعي للأسعار': ['AI Selling Price Audit', 'AI智能售价稽核'],
        'خصائص الأعمدة': ['Column Settings', '列显示设置'],
        'الأصناف': ['Items', '商品明细'],
        'الصنف': ['Item', '商品'],
        'صنف': ['Item', '商品'],
        'الجملة': ['Total', '合计'],
        'الجملة (ج.س / $)': ['Total (SDG / $)', '合计 (苏丹镑 / $)'],
        'الإجمالي': ['Total', '总计'],
        'الإجمالي الفرعي': ['Subtotal', '小计'],
        'الإجمالي الكلي': ['Grand Total', '总计金额'],
        'صافي الفاتورة': ['Net Invoice', '发票净额'],
        'الصافي': ['Net Total', '净额'],
        'المبلغ': ['Amount', '金额'],
        'المبلغ الإجمالي': ['Total Amount', '总金额'],
        'المدفوع': ['Paid', '已付金额'],
        'المسدد': ['Paid', '已结算'],
        'المتبقي': ['Remaining', '剩余未付'],
        'الحالة': ['Status', '状态'],
        'المخزن': ['Warehouse', '仓库'],
        'المخزن الرئيسي': ['Main Warehouse', '主仓库'],
        'المستودع الرئيسي': ['Main Depot', '中心仓库'],
        'الفرع الرئيسي': ['Main Branch', '总店 / 主分支'],
        'المركز الرئيسي': ['Head Office', '总部中心'],
        'الفرع الأول': ['Branch 1', '第一分店'],
        'المشروع أ': ['Project A', '项目A'],
        'بدون مركز': ['No Cost Center', '无成本中心'],
        '-- بدون مركز --': ['-- No Cost Center --', '-- 无成本中心 --'],
        'غير محدد': ['Unspecified', '未指定'],
        'الإجراءات': ['Actions', '操作'],
        'إجراءات': ['Actions', '操作'],
        'لا توجد مشتريات': ['No purchase invoices found', '暂无采购记录'],
        'لا توجد مبيعات': ['No sales invoices found', '暂无销售记录'],
        'لا توجد بيانات': ['No records found', '暂无数据'],
        'القائمة فارغة': ['List is empty', '列表为空'],
        'جنيه': ['SDG', '苏丹镑'],
        'ج.س': ['SDG', '苏丹镑'],
        'دولار': ['USD', '美元'],
        'دولار أمريكي': ['US Dollar (USD)', '美元 (USD)'],
        'جنيه سوداني': ['Sudanese Pound (SDG)', '苏丹镑 (SDG)'],
        'ريال': ['SAR', '沙特里亚尔'],
        'ريال سعودي': ['Saudi Riyal (SAR)', '沙特里亚尔'],
        'درهم': ['AED', '阿联酋迪拉姆'],
        'درهم إماراتي': ['UAE Dirham (AED)', '阿联酋迪拉姆'],
        'مصري': ['EGP', '埃及镑'],
        'جنيه مصري': ['Egyptian Pound (EGP)', '埃及镑'],
        'العملة': ['Currency', '币种'],
        'سعر الصرف': ['Exchange Rate', '汇率'],
        'سعر الدولار': ['USD Exchange Rate', '美元汇率'],
        'الرصيد': ['Balance', '账户余额'],
        'المديونية': ['Payables / Debt', '往来欠款'],
        'الشيكات': ['Cheques', '未结支票'],
        'الحد': ['Limit', '授信额'],
        'المتاح': ['Available', '可用额度'],
        'المورد': ['Supplier', '供应商'],
        'مورد': ['Supplier', '供应商'],
        'مورد عام': ['General Supplier', '普通供应商'],
        'العميل': ['Customer', '客户'],
        'عميل': ['Customer', '客户'],
        'عميل نقدي': ['Walk-in Cash Customer', '现金散客'],
        'عميل نقدي عام': ['General Cash Customer', '普通现金客户'],
        'أستاذ': ['Ledger', '分类账'],
        'كشف حساب': ['Account Statement', '往来对账单'],
        'البيان': ['Description / Memo', '摘要说明'],
        'ملاحظات': ['Notes', '备注'],
        'التاريخ': ['Date', '日期'],
        'الوقت': ['Time', '时间'],
        'تاريخ الاستحقاق': ['Due Date', '到期日'],
        'الاستحقاق': ['Due Date', '到期日'],
        'أصناف الفاتورة': ['Invoice Line Items', '发票商品明细'],
        'البسكول': ['Weighbridge', '地磅过磅'],
        'الترحيل': ['Freight', '运输费'],
        'ترحيل': ['Freight / Post', '运费 / 过账'],
        'العمالة': ['Labor', '装卸人工费'],
        'عمالة': ['Labor', '人工费'],
        'إضافات': ['Extra Charges', '附加费用'],
        'الإضافات': ['Extra Charges', '附加费用'],
        'ضريبة': ['Tax (VAT)', '税费'],
        'الضريبة': ['Tax (VAT)', '增值税'],
        'خصم': ['Discount', '折扣'],
        'الخصم': ['Discount', '折扣额'],
        'التوزيع': ['Cost Allocation', '费用分摊'],
        'بالقيمة': ['By Value', '按金额分摊'],
        'بالكمية': ['By Quantity', '按数量分摊'],
        'بالوزن': ['By Weight', '按重量分摊'],
        'بالتساوي': ['Equally', '平均分摊'],
        'يدوي': ['Manual', '手动'],
        'تلقائي': ['Automatic', '自动'],
        'مطابقة 100%': ['100% Balanced', '100% 账实相符'],
        '100% نشط': ['100% Active', '100% 正常运行'],
        'متصل لحظياً (Live)': ['Connected Live', '实时在线 (Live)'],
        'طريقة وتفاصيل الدفع': ['Payment Method & Settlement Details', '付款方式与结算明细'],
        'طريقة الدفع': ['Payment Method', '付款方式'],
        'آجلة بالكامل': ['100% On Credit', '全额赊账'],
        'آجل على الحساب': ['On Account (Credit)', '挂账赊购'],
        'آجل': ['Credit', '赊账'],
        'نقدي': ['Cash', '现金'],
        'نقداً': ['Cash', '现金'],
        'تحويل': ['Bank Transfer', '银行转账'],
        'تحويل بنكي': ['Bank Transfer', '银行转账'],
        'تحويل خزنة': ['Safe Transfer', '金库调拨'],
        'شيك': ['Cheque', '支票'],
        'شيك مصرفي': ['Bank Cheque', '银行支票'],
        'دفع مشترك': ['Split Payment', '组合付款'],
        'حذف الدفعيات وحفظ': ['Clear Payments & Save on Credit', '清除付款并按赊账保存'],
        'ربط الجوال': ['Pair Mobile', '绑定手机端'],
        'الوحدة': ['Unit', '单位'],
        'وحدة': ['Unit', '单位'],
        'قطعة': ['Piece', '件'],
        'حبة': ['Piece', '个'],
        'كرتونة': ['Carton', '箱'],
        'جوال': ['Sack', '袋'],
        'كيس': ['Bag', '包'],
        'طن': ['Ton', '吨'],
        'طن وزني': ['Metric Ton', '公吨（计重）'],
        'طن عددي': ['Count Ton', '计数吨'],
        'سيخه': ['Rebar Rod', '根（钢筋）'],
        'شيله': ['Bundle / Lot', '批 / 捆'],
        'كيلو': ['Kilogram (kg)', '千克 (kg)'],
        'متر': ['Meter (m)', '米 (m)'],
        'الكمية': ['Quantity', '数量'],
        'كمية': ['Qty', '数量'],
        'السعر': ['Price', '单价'],
        'سعر الوحدة': ['Unit Price', '单价'],
        'سعر الشراء': ['Purchase Price', '采购价'],
        'سعر البيع': ['Selling Price', '销售价'],
        'سعر التكلفة': ['Cost Price', '成本价'],
        'متوسط التكلفة': ['Weighted Avg Cost', '加权平均成本'],
        'آخر سعر شراء': ['Last Purchase Price', '最近采购价'],
        'الربح': ['Profit', '利润'],
        'هامش الربح': ['Profit Margin', '毛利率'],
        'مدين': ['Debit (Dr)', '借方'],
        'دائن': ['Credit (Cr)', '贷方'],
        'رصيد مدين': ['Debit Balance', '借方余额'],
        'رصيد دائن': ['Credit Balance', '贷方余额'],
        'الفرق': ['Variance / Diff', '差额'],
        'البنك': ['Bank', '银行'],
        'بنك': ['Bank', '银行'],
        'البنوك': ['Banks', '银行账户'],
        'بنك الخرطوم': ['Bank of Khartoum', '喀土穆银行'],
        'بنك الخرطوم (بنكك)': ['Bank of Khartoum (Bankak)', '喀土穆银行 (Bankak)'],
        'بنكك': ['Bankak', 'Bankak转账'],
        'فوري': ['Fawry', 'Fawry支付'],
        'أوكاش': ['OCash', 'OCash支付'],
        'الخزينة': ['Treasury / Safe', '现金库'],
        'خزينة': ['Safe', '金库'],
        'الخزن': ['Safes', '金库列表'],
        'الخزينة الرئيسية': ['Main Treasury Safe', '主现金金库'],
        'في الخزينة': ['In Safe', '在库支票'],
        'تحت التحصيل': ['Under Collection', '托收中'],
        'محصل': ['Collected / Cleared', '已兑付'],
        'مرتد': ['Bounced / Returned', '退票'],
        'المستلم': ['Recipient / Receiver', '收款人 / 签收人'],
        'المسؤول': ['Responsible Officer', '负责人'],
        'مدير النظام': ['System Administrator', '系统管理员'],
        'المستخدم': ['User', '用户'],
        'كلمة المرور': ['Password', '密码'],
        'تسجيل الدخول': ['Sign In', '登录系统'],
        'سند قبض': ['Receipt Voucher', '收款凭证'],
        'سند قبض مجمع': ['Batch Receipt Voucher', '批量收款凭证'],
        'سند صرف': ['Payment Voucher', '付款凭证'],
        'سند صرف مجمع': ['Batch Payment Voucher', '批量付款凭证'],
        'سند صرف شامل': ['Comprehensive Payment Voucher', '综合付款凭证'],
        'حركة قبض مفردة': ['Single Receipt', '单笔收款'],
        'حركة قبض مجمعة': ['Batch Receipt', '批量收款'],
        'حركة صرف مفردة': ['Single Payment', '单笔付款'],
        'حركة صرف مجمعة': ['Batch Payment', '批量付款'],
        'سداد فاتورة': ['Invoice Settlement', '发票结算款'],
        'سداد مشتريات': ['Purchase Settlement', '采购付款结算'],
        'سداد مرتجع': ['Return Refund Settlement', '退货退款结算'],
        'نوع الحركة': ['Transaction Type', '业务类型'],
        'النوع': ['Type', '类型'],
        'المصروفات': ['Expenses', '费用支出'],
        'الإيرادات': ['Revenues', '营业收入'],
        'الأصول': ['Assets', '资产'],
        'الخصوم': ['Liabilities', '负债'],
        'الالتزامات': ['Liabilities', '负债'],
        'حقوق الملكية': ['Equity', '所有者权益'],
        'كشف الرواتب': ['Payroll Sheet', '工资表'],

        // Common Buttons, Actions & UI States
        'حفظ': ['Save', '保存'],
        'إلغاء': ['Cancel', '取消'],
        'حذف': ['Delete', '删除'],
        'تعديل': ['Edit', '编辑'],
        'إضافة': ['Add', '添加'],
        'جديد': ['New', '新建'],
        'طباعة': ['Print', '打印'],
        'معاينة': ['Preview', '预览'],
        'معاينة الطباعة': ['Print Preview', '打印预览'],
        'تصدير': ['Export', '导出'],
        'تصدير Excel': ['Export Excel', '导出 Excel'],
        'تصدير PDF': ['Export PDF', '导出 PDF'],
        'استيراد': ['Import', '导入'],
        'تحديث': ['Refresh', '刷新'],
        'إغلاق': ['Close', '关闭'],
        'تأكيد': ['Confirm', '确认'],
        'اعتماد': ['Approve', '审核通过'],
        'رفض': ['Reject', '驳回'],
        'نسخ': ['Copy', '复制'],
        'مشاركة': ['Share', '分享'],
        'واتساب': ['WhatsApp', 'WhatsApp'],
        'إرسال': ['Send', '发送'],
        'تطبيق': ['Apply', '应用'],
        'إعادة ضبط': ['Reset', '重置'],
        'مسح': ['Clear', '清空'],
        'اختيار': ['Select', '选择'],
        'الكل': ['All', '全部'],
        'عام': ['General', '通用'],
        'من': ['From', '从'],
        'إلى': ['To', '至'],
        'نعم': ['Yes', '是'],
        'لا': ['No', '否'],
        'جاري التحميل...': ['Loading...', '正在加载...'],
        'جاري الحفظ...': ['Saving...', '正在保存...'],
        'تم الحفظ بنجاح': ['Saved successfully', '保存成功'],
        'تم الحذف بنجاح': ['Deleted successfully', '删除成功'],
        'تم التحديث بنجاح': ['Updated successfully', '更新成功'],
        'المهام': ['Tasks', '任务管理'],
        'الدولار:': ['USD:', '美元:'],
        'ترحيل الحسابات والقيود المجمعة': ['Account Posting & Batch Entries', '账务过账与汇总分录'],
        'إشعارات واتساب': ['WhatsApp Receipts', 'WhatsApp电子回单'],
        'ترحيل الكل': ['Post All', '全部过账'],
        'ترحيل المحدد': ['Post Selected', '过账所选'],
        'إلغاء التحديد': ['Clear Selection', '取消选择'],
        'حركة مالية / قبض مجمع': ['Receipts (Single & Batch)', '单笔与批量收款'],
        'حركة مالية / صرف مجمع': ['Payments (Single & Batch)', '单笔与批量付款'],
        'تحويلات بنكية وخزن': ['Bank & Safe Transfers', '银行与金库调拨'],
        'القيد المزدوج متوازن 100%': ['Double-Entry 100% Balanced', '复式记账100%试算平衡'],
        'العميل / المورد / البيان': ['Party / Particulars', '往来单位 / 摘要'],
        'اختر عملية للمراجعة': ['Select a transaction to review', '请选择一条业务记录进行审核'],
        'غرف القيادة وميزانية المطابقة': ['Command Rooms & Reconciliation Balance', '指挥驾驶舱与对账平衡表'],
        'مؤشرات التدفق والمبيعات والمخزون': ['Cash Flow, Sales & Stock KPIs', '现金流、销售与库存核心指标'],
        'الأصناف الـ 6 الأكثر مبيعاً': ['Top 6 Best-Selling Items', '前6名畅销商品'],
        'رادار دوريات شراء العملاء': ['Customer Purchase Frequency Radar', '客户复购周期雷达'],
        'سجل الديون والسقوفات والأرباح': ['Receivables, Credit Limits & Profits', '应收账款、授信上限与利润'],
        'الخلطة الذكية': ['Smart Hybrid View', '智能综合视图'],
        'وضع البورصة العالمي': ['Global Exchange Pro Mode', '全球交易所专业模式'],
        'الوضع الكلاسيكي': ['Classic Mode', '经典模式'],
        'تقرير الأرصدة العامة الشامل': ['Comprehensive General Balances Report', '综合科目余额总表'],
        'دفتر الأستاذ العام — كشف الحساب': ['General Ledger — Account Statement', '总分类账 — 账户对账单'],
        'مركز التنبيهات الذكية الشامل': ['Smart Enterprise Alerts Center', '企业智能预警中心'],
        'وارد مشتريات': ['Purchase Inward', '采购入库'],
        'صادر مبيعات': ['Sales Outward', '销售出库'],
        'رصيد افتتاحي': ['Opening Balance', '期初库存'],
        'مليون': ['Million', '百万'],
        'ألف': ['Thousand', '千'],
        'مليار': ['Billion', '十亿']
    };

    // Dynamic numeric / template pattern rules for instant 0ms translation
    const DYNAMIC_PATTERNS = [
        { re: /^آخر\s+(\d+)\s+أيام$/u, en: 'Last $1 Days', zh: '最近 $1 天' },
        { re: /^آخر\s+(\d+)\s+يوم(?:اً)?$/u, en: 'Last $1 Days', zh: '最近 $1 天' },
        { re: /^مصفوفة التنبيهات\s*\((\d+)\s*قاعدة\)$/u, en: 'Alert Governance Matrix ($1 Rules)', zh: '预警治理矩阵（$1条规则）' },
        { re: /^صفحة\s+(\d+)\s+من\s+(\d+)$/u, en: 'Page $1 of $2', zh: '第 $1 / $2 页' },
        { re: /^\(?(\d+)\s*مورد(?:ين)?\)?$/u, en: '($1 Suppliers)', zh: '（$1 家供应商）' },
        { re: /^\(?(\d+)\s*عميل\)?$/u, en: '($1 Customers)', zh: '（$1 位客户）' },
        { re: /^\(?(\d+)\s*صنف\)?$/u, en: '($1 Items)', zh: '（$1 项商品）' },
        { re: /^\(?(\d+)\s*فاتورة\)?$/u, en: '($1 Invoices)', zh: '（$1 张发票）' },
        { re: /^عرض\s+(\d+)\s+سجل$/u, en: 'Show $1 records', zh: '显示 $1 条记录' },
        { re: /^(\d+)%\s*نشط$/u, en: '$1% Active', zh: '$1% 正常运行' },
        { re: /^الجزء\s+(\d+)\s*\(ص\s*(\d+)\)$/u, en: 'Juz $1 (p. $2)', zh: '第 $1 卷 (第 $2 页)' }
    ];

    const memCache = { en: null, zh: null };

    function getCache(lang) {
        if (!memCache[lang]) {
            try { memCache[lang] = JSON.parse(rawGetItem.call(localStorage, CACHE_KEY_PREFIX + lang) || '{}') || {}; }
            catch (e) { memCache[lang] = {}; }
        }
        return memCache[lang];
    }
    function saveCache(lang, obj) {
        memCache[lang] = obj;
        try { rawSetItem.call(localStorage, CACHE_KEY_PREFIX + lang, JSON.stringify(obj)); } catch (e) {}
    }

    // Sacred Quranic Verses Guard: ONLY Quranic Verses & explicit language-selector pills stay in Arabic
    function isProtectedQuranNode(el) {
        if (!el || !el.closest) return false;
        return !!el.closest('.quran-seamless-track, .kf-page-sheet, #kf-gpu-track, [data-keep-arabic="1"]');
    }

    function hasSacredQuranBrackets(txt) {
        return txt.indexOf('﴿') !== -1 && txt.indexOf('﴾') !== -1;
    }

    // Deterministic prefix & suffix emoji/symbol/colon stripping & exact reconstruction
    const LEAD_DECOR_RE = /^[\s\u{1F1E6}-\u{1F1FF}\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}\u{FE0F}\u{200D}•❖◆◇●○★☆✓✕✖➕➖⇄▼▲◀▶❮❯←→↑↓#–—|\/\\\-]+/u;
    const TRAIL_DECOR_RE = /[\s\u{1F1E6}-\u{1F1FF}\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}\u{FE0F}\u{200D}:：•❖◆◇●○★☆✓✕✖⇄▼▲◀▶❮❯←→↑↓!?؟–—\-]+$/u;

    function lookupCore(core, lang, cache) {
        const idx = LANG_IDX[lang];
        if (idx === undefined || !core) return null;
        if (PAIRS[core] && PAIRS[core][idx]) return PAIRS[core][idx];
        if (cache && cache[core]) return cache[core];
        for (let i = 0; i < DYNAMIC_PATTERNS.length; i++) {
            const p = DYNAMIC_PATTERNS[i];
            if (p.re.test(core)) {
                return core.replace(p.re, lang === 'zh' ? p.zh : p.en);
            }
        }
        // Compound slash/pipe/dash separator lookup (e.g. "المشتريات / المخازن")
        const sepMatch = core.match(/^(.+?)(\s+(?:\/|\||—|–|-)\s+)(.+)$/);
        if (sepMatch) {
            const left = lookupCore(sepMatch[1].trim(), lang, cache);
            const right = lookupCore(sepMatch[3].trim(), lang, cache);
            if (left && right) return left + sepMatch[2] + right;
        }
        return null;
    }

    function lookupSync(trimmed, lang, cache) {
        const idx = LANG_IDX[lang];
        if (idx === undefined || !trimmed) return null;
        if (hasSacredQuranBrackets(trimmed)) return trimmed;
        const direct = lookupCore(trimmed, lang, cache);
        if (direct) return direct;

        const pre = (trimmed.match(LEAD_DECOR_RE) || [''])[0];
        const rest = trimmed.slice(pre.length);
        const suf = (rest.match(TRAIL_DECOR_RE) || [''])[0];
        const mid = (suf ? rest.slice(0, -suf.length) : rest).trim();
        if (mid && mid !== trimmed) {
            const trMid = lookupCore(mid, lang, cache);
            if (trMid) {
                const normSuf = (lang === 'en' || lang === 'zh') ? suf.replace(/؟/g, '?') : suf;
                return pre + trMid + normSuf;
            }
        }
        return null;
    }

    // Public synchronous helper for JS modules (like sidebar-panoramic-flyout.js & lang.js)
    window.translateMagaiesText = function (text, forcedLang) {
        const lang = forcedLang || getGovernedLang();
        if (!text || lang === 'ar') return text;
        const s = String(text);
        const trimmed = s.replace(/\s+/g, ' ').trim();
        if (!trimmed || !AR_RE.test(trimmed)) return s;
        const cache = getCache(lang);
        const hit = lookupSync(trimmed, lang, cache);
        if (hit) {
            const lead = (s.match(/^\s*/) || [''])[0];
            const trail = (s.match(/\s*$/) || [''])[0];
            return lead + hit + trail;
        }
        return s;
    };

    // ── 3. Unlimited Chunked Remote AI Batch Queue (Zero 140-Item Drop!) ──
    let pendingNodes = new Map();
    let batchTimer = 0;
    let isApplying = false;

    async function flushRemoteTranslations(lang) {
        if (lang === 'ar' || LANG_IDX[lang] === undefined) {
            pendingNodes.clear();
            return;
        }
        const entries = Array.from(pendingNodes.entries());
        pendingNodes.clear();
        if (!entries.length) return;

        const cache = getCache(lang);
        const toFetch = entries.map(e => e[0]).filter(k => !cache[k] && !hasSacredQuranBrackets(k));

        // Fetch ALL missing items in chunks of 100 (no slice cap!)
        for (let offset = 0; offset < toFetch.length; offset += 100) {
            const chunk = toFetch.slice(offset, offset + 100);
            try {
                const res = await fetch('api/translate_ui.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ tl: lang, texts: chunk })
                });
                if (res.ok) {
                    const j = await res.json();
                    if (j && j.map) {
                        Object.assign(cache, j.map);
                        saveCache(lang, cache);
                    }
                }
            } catch (e) {}
        }

        if (getGovernedLang() !== lang) return;
        isApplying = true;
        try {
            entries.forEach(([arTxt, targets]) => {
                const tr = lookupSync(arTxt, lang, cache) || cache[arTxt];
                if (!tr) return;
                targets.forEach(item => {
                    if (item.type === 'text' && item.node && item.node.parentElement) {
                        item.node.nodeValue = item.lead + tr + item.trail;
                        item.node.__mgLastVal = item.node.nodeValue;
                        item.node.__mgLastLang = lang;
                    } else if (item.type === 'attr' && item.el) {
                        item.el.setAttribute(item.attr, tr);
                    } else if (item.type === 'val' && item.el) {
                        item.el.value = tr;
                    } else if (item.type === 'title_doc') {
                        document.title = tr;
                    }
                });
            });
        } finally {
            isApplying = false;
        }
    }

    function queueRemote(arTxt, targetObj, lang) {
        if (!arTxt || hasSacredQuranBrackets(arTxt)) return;
        if (!pendingNodes.has(arTxt)) pendingNodes.set(arTxt, []);
        pendingNodes.get(arTxt).push(targetObj);
        if (!batchTimer) {
            batchTimer = setTimeout(() => {
                batchTimer = 0;
                flushRemoteTranslations(lang);
            }, 45);
        }
    }

    // ── 4. Full-DOM & Reversible Subtree Translator (AR ⇄ EN ⇄ ZH) ──
    const SKIP_TAGS = new Set(['SCRIPT', 'STYLE', 'NOSCRIPT', 'TEXTAREA', 'CODE', 'PRE']);
    const ATTRS_TO_TRANSLATE = ['placeholder', 'title', 'aria-label', 'data-label'];

    function processElementAttributes(el, lang, cache) {
        if (!el || !el.getAttribute || isProtectedQuranNode(el)) return;

        // Handle data-i18n elements directly so ZH never gets stuck on English fallback from lang.js
        if (el.hasAttribute('data-i18n') && window.__mgI18nCatalog) {
            const key = el.getAttribute('data-i18n');
            const entry = window.__mgI18nCatalog[key];
            if (entry && entry.ar) {
                if (lang === 'ar') {
                    const arTxt = entry.ar;
                    if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
                        if (el.hasAttribute('placeholder')) el.setAttribute('placeholder', arTxt);
                        else el.value = arTxt;
                    } else if (el.childNodes.length <= 1) {
                        el.textContent = arTxt;
                    }
                } else {
                    const tr = entry[lang] || lookupSync(entry.ar.trim(), lang, cache) || (lang === 'en' ? entry.en : null);
                    if (tr) {
                        if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
                            if (el.hasAttribute('placeholder')) el.setAttribute('placeholder', tr);
                            else el.value = tr;
                        } else if (el.childNodes.length === 1 && el.firstChild.nodeType === 3) {
                            el.firstChild.__mgOrigAr = entry.ar;
                            el.firstChild.nodeValue = tr;
                            el.firstChild.__mgLastVal = tr;
                            el.firstChild.__mgLastLang = lang;
                        }
                    } else if (el.childNodes.length === 1 && el.firstChild.nodeType === 3) {
                        el.firstChild.__mgOrigAr = entry.ar;
                        queueRemote(entry.ar.trim(), { type: 'text', node: el.firstChild, lead: '', trail: '' }, lang);
                    }
                }
            }
        }

        for (let i = 0; i < ATTRS_TO_TRANSLATE.length; i++) {
            const attr = ATTRS_TO_TRANSLATE[i];
            if (!el.hasAttribute(attr)) continue;
            const curVal = el.getAttribute(attr) || '';
            const origKey = 'data-mg-ar-' + attr;
            let arSource = el.getAttribute(origKey) || '';
            if (AR_RE.test(curVal)) {
                arSource = curVal;
                el.setAttribute(origKey, curVal);
            }
            if (!arSource) continue;
            if (lang === 'ar') {
                if (curVal !== arSource) el.setAttribute(attr, arSource);
                continue;
            }
            const trimmed = arSource.replace(/\s+/g, ' ').trim();
            if (!trimmed || trimmed.length > 360) continue;
            const s = lookupSync(trimmed, lang, cache);
            if (s) el.setAttribute(attr, s);
            else queueRemote(trimmed, { type: 'attr', el, attr }, lang);
        }

        if (el.tagName === 'OPTGROUP' && el.hasAttribute('label')) {
            const curLbl = el.getAttribute('label') || '';
            let arLbl = el.getAttribute('data-mg-ar-label') || '';
            if (AR_RE.test(curLbl)) { arLbl = curLbl; el.setAttribute('data-mg-ar-label', curLbl); }
            if (arLbl) {
                if (lang === 'ar') el.setAttribute('label', arLbl);
                else {
                    const normLbl = arLbl.replace(/\s+/g, ' ').trim();
                    const s = lookupSync(normLbl, lang, cache);
                    if (s) el.setAttribute('label', s);
                    else queueRemote(normLbl, { type: 'attr', el, attr: 'label' }, lang);
                }
            }
        }

        if (el.tagName === 'INPUT' && (el.type === 'button' || el.type === 'submit' || el.type === 'reset')) {
            const curV = el.value || '';
            let arV = el.getAttribute('data-mg-ar-val') || '';
            if (AR_RE.test(curV)) { arV = curV; el.setAttribute('data-mg-ar-val', curV); }
            if (arV) {
                if (lang === 'ar') {
                    if (el.value !== arV) el.value = arV;
                } else {
                    const trimmed = arV.replace(/\s+/g, ' ').trim();
                    const s = lookupSync(trimmed, lang, cache);
                    if (s) el.value = s;
                    else queueRemote(trimmed, { type: 'val', el }, lang);
                }
            }
        }
    }

    function processTextNode(n, lang, cache) {
        const p = n.parentElement;
        if (!p || SKIP_TAGS.has(p.tagName) || isProtectedQuranNode(p)) return;
        const curRaw = n.nodeValue || '';

        // If DOM script updated textNode with fresh Arabic text, capture it as new Arabic source
        if (AR_RE.test(curRaw) && curRaw !== n.__mgLastVal) {
            n.__mgOrigAr = curRaw;
        }
        const arRaw = n.__mgOrigAr;
        if (!arRaw) return;

        if (lang === 'ar') {
            if (curRaw !== arRaw) {
                n.nodeValue = arRaw;
                n.__mgLastVal = arRaw;
                n.__mgLastLang = 'ar';
            }
            return;
        }

        if (n.__mgLastLang === lang && curRaw === n.__mgLastVal && !AR_RE.test(curRaw)) return;

        const trimmed = arRaw.replace(/\s+/g, ' ').trim();
        if (!trimmed || trimmed.length > 360 || hasSacredQuranBrackets(trimmed)) return;
        const lead = (arRaw.match(/^\s*/) || [''])[0];
        const trail = (arRaw.match(/\s*$/) || [''])[0];
        const syncTr = lookupSync(trimmed, lang, cache);
        if (syncTr) {
            const nextVal = lead + syncTr + trail;
            if (n.nodeValue !== nextVal) n.nodeValue = nextVal;
            n.__mgLastVal = nextVal;
            n.__mgLastLang = lang;
        } else {
            queueRemote(trimmed, { type: 'text', node: n, lead, trail }, lang);
        }
    }

    function translateSubtree(root, lang) {
        if (!root) return;
        const cache = lang === 'ar' ? null : getCache(lang);
        isApplying = true;
        try {
            if (root.nodeType === 3) {
                processTextNode(root, lang, cache);
                return;
            }
            if (root.nodeType === 1) {
                processElementAttributes(root, lang, cache);
            }
            const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
            let n;
            while ((n = walker.nextNode())) {
                processTextNode(n, lang, cache);
            }
            if (root.querySelectorAll) {
                root.querySelectorAll('[data-i18n],[placeholder],[title],[aria-label],[data-label],optgroup[label],input[type="button"],input[type="submit"],input[type="reset"]').forEach(el => {
                    processElementAttributes(el, lang, cache);
                });
            }
        } finally {
            isApplying = false;
        }
    }

    function translateDocumentTitle(lang) {
        if (!document.title) return;
        if (AR_RE.test(document.title)) {
            window.__mgOrigDocTitle = document.title;
        }
        const arTitle = window.__mgOrigDocTitle;
        if (!arTitle) return;
        if (lang === 'ar') {
            document.title = arTitle;
            return;
        }
        const cache = getCache(lang);
        const s = lookupSync(arTitle.trim(), lang, cache);
        if (s) document.title = s;
        else queueRemote(arTitle.trim(), { type: 'title_doc' }, lang);
    }

    // Intercept native alert/confirm so popup dialogs also follow the governed language
    if (!window.__mgDialogsHooked) {
        window.__mgDialogsHooked = true;
        const origAlert = window.alert;
        const origConfirm = window.confirm;
        if (typeof origAlert === 'function') {
            window.alert = function (msg) {
                return origAlert.call(window, window.translateMagaiesText(String(msg ?? '')));
            };
        }
        if (typeof origConfirm === 'function') {
            window.confirm = function (msg) {
                return origConfirm.call(window, window.translateMagaiesText(String(msg ?? '')));
            };
        }
    }

    // ── 5. Mutation Sentinel & Automated Verification Sweeps ──
    function ensureMutationSentinel() {
        if (window.__magaiesFullLangObs || !document.body) return;
        let mutNodes = new Set();
        let mutT = 0;

        window.__magaiesFullLangObs = new MutationObserver(muts => {
            if (isApplying) return;
            const cur = getGovernedLang();
            if (cur === 'ar') return;
            for (let i = 0; i < muts.length; i++) {
                const m = muts[i];
                if (m.type === 'childList') {
                    m.addedNodes.forEach(nd => {
                        if (nd.nodeType === 1 || nd.nodeType === 3) mutNodes.add(nd);
                    });
                } else if (m.type === 'characterData' && m.target) {
                    mutNodes.add(m.target);
                } else if (m.type === 'attributes' && m.target && m.target.nodeType === 1) {
                    mutNodes.add(m.target);
                }
            }
            if (!mutNodes.size || mutT) return;
            mutT = setTimeout(() => {
                mutT = 0;
                const activeNow = getGovernedLang();
                if (activeNow === 'ar') { mutNodes.clear(); return; }
                const batch = Array.from(mutNodes);
                mutNodes.clear();
                batch.forEach(nd => {
                    if (nd && (nd.isConnected || nd.parentElement)) translateSubtree(nd, activeNow);
                });
            }, 35);
        });

        window.__magaiesFullLangObs.observe(document.body, {
            childList: true,
            subtree: true,
            characterData: true,
            attributes: true,
            attributeFilter: ['placeholder', 'title', 'aria-label', 'data-label']
        });
    }

    window.applyMagaiesMultiLang = function (forcedLang, rootEl) {
        const lang = SUPPORTED.includes(forcedLang) ? forcedLang : getGovernedLang();
        writeLangEverywhere(lang);
        translateDocumentTitle(lang);
        if (document.body) {
            translateSubtree(rootEl || document.body, lang);
            ensureMutationSentinel();
        }
    };

    // Unified System-Wide Language Switcher Function (Zero-Drift Governance)
    window.setMagaiesSystemLang = function (newLang, shouldReload) {
        const valid = SUPPORTED.includes(newLang) ? newLang : 'ar';
        writeLangEverywhere(valid);
        window.__pfDomCache = {}; // Clear panoramic sidebar flyout cache immediately
        if (typeof window.setLang === 'function') {
            try { window.setLang(valid); } catch (e) {}
        }
        window.applyMagaiesMultiLang(valid);
        if (shouldReload !== false) {
            window.location.reload();
        }
    };

    // Sync across browser tabs immediately if user switches language in another tab
    window.addEventListener('storage', (ev) => {
        if (ev && ev.key === 'erp_lang' && ev.newValue && SUPPORTED.includes(ev.newValue)) {
            window.__pfDomCache = {};
            window.applyMagaiesMultiLang(ev.newValue);
        }
    });

    // Boot & Multi-Wave Automated Preventive Sweeps (catches late async tables, charts & drawers)
    function bootLanguageGovernance() {
        const active = writeLangEverywhere(getGovernedLang());
        if (active !== 'ar') {
            window.applyMagaiesMultiLang(active);
            [140, 480, 1150, 2400].forEach(ms => {
                setTimeout(() => {
                    const lg = getGovernedLang();
                    if (lg !== 'ar') window.applyMagaiesMultiLang(lg);
                }, ms);
            });
        } else {
            ensureMutationSentinel();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootLanguageGovernance, { once: true });
    } else {
        bootLanguageGovernance();
    }
    window.addEventListener('load', () => {
        const lg = getGovernedLang();
        if (lg !== 'ar') window.applyMagaiesMultiLang(lg);
    }, { once: true });
})();
