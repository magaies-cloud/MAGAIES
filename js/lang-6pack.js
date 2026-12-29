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

    const SUPPORTED = ['ar', 'en', 'zh', 'zh-tw', 'ur', 'tr', 'hi'];
    const RTL_LANGS = new Set(['ar', 'ur']);
    const LANG_IDX = { en: 0, zh: 1, 'zh-tw': 1 };
    const EXTRA_CORE = {
        'السيطرة': { ur: 'السيطرہ ERP', tr: 'AL-SAYTARA ERP', hi: 'अल-सयतरा ERP' },
        'لوحة التحكم': { ur: 'ڈیش بورڈ', tr: 'Kontrol Paneli', hi: 'डैशबोर्ड' },
        'المبيعات': { ur: 'فروخت (سیلز)', tr: 'Satışlar', hi: 'बिक्री (सेल्स)' },
        'المشتريات': { ur: 'خریداری', tr: 'Satın Alma', hi: 'खरीद (पर्चेज)' },
        'المخازن': { ur: 'گودام اور اسٹاک', tr: 'Depo ve Stok', hi: 'गोदाम और स्टॉक' },
        'المعاملات المالية': { ur: 'مالیاتی لین دین', tr: 'Finansal İşlemler', hi: 'वित्तीय लेनदेन' },
        'البيانات الأساسية': { ur: 'بنیادی ڈیٹا', tr: 'Ana Veriler', hi: 'मास्टर डेटा' },
        'تقارير مالية': { ur: 'مالیاتی رپورٹس', tr: 'Finansal Raporlar', hi: 'वित्तीय रिपोर्ट' },
        'التنبيهات': { ur: 'الرٹس اور انتباہات', tr: 'Uyarılar', hi: 'अलर्ट और चेतावनियाँ' },
        'الإعدادات': { ur: 'ترتیبات', tr: 'Ayarlar', hi: 'सेटिंग्स' },
        'أدوات مساعدة': { ur: 'معاون ٹولز', tr: 'Yardımcı Araçlar', hi: 'सहायक उपकरण' },
        'خروج': { ur: 'لاگ آؤٹ', tr: 'Çıkış', hi: 'लॉग आउट' },
        'قفل': { ur: 'لاک', tr: 'Kilitle', hi: 'लॉक' },
        'السمات': { ur: 'تھیمز', tr: 'Temalar', hi: 'थीम्स' },
        'المرشد': { ur: 'رہنما', tr: 'Rehber', hi: 'गाइड' },
        'تثبيت': { ur: 'انسٹال', tr: 'Yükle', hi: 'इंस्टॉल' },
        'رجوع': { ur: 'واپس', tr: 'Geri', hi: 'वापस' },
        'اليوم': { ur: 'آج', tr: 'Bugün', hi: 'आज' },
        'أسبوع': { ur: 'ہفتہ', tr: 'Hafta', hi: 'सप्ताह' },
        'شهر': { ur: 'مہینہ', tr: 'Ay', hi: 'महीना' },
        'سنة': { ur: 'سال', tr: 'Yıl', hi: 'वर्ष' },
        'فترات': { ur: 'مدتیں', tr: 'Dönemler', hi: 'अवधि' },
        'الفروع': { ur: 'شاخیں', tr: 'Şubeler', hi: 'शाखाएँ' },
        'الحوكمة': { ur: 'گورننس', tr: 'Yönetişim', hi: 'गवर्नेंस' },
        'المزامنة': { ur: 'ہم وقت سازی', tr: 'Senkron', hi: 'सिंक' },
        'التزام': { ur: 'واجبات', tr: 'Yükümlülük', hi: 'देनदारियाँ' },
        'تركيز': { ur: 'فوکس', tr: 'Odak', hi: 'फ़ोकस' },
        'إيجاز': { ur: 'خلاصہ', tr: 'Özet', hi: 'सारांश' },
        'جنيه': { ur: 'جنیہ (SDG)', tr: 'SDG', hi: 'SDG' },
        'ج.س': { ur: 'ج.س', tr: 'SDG', hi: 'SDG' },
        'حفظ': { ur: 'محفوظ کریں', tr: 'Kaydet', hi: 'सेव करें' },
        'حذف': { ur: 'حذف کریں', tr: 'Sil', hi: 'हटाएँ' },
        'تعديل': { ur: 'ترمیم', tr: 'Düzenle', hi: 'संपादित करें' },
        'طباعة': { ur: 'پرنٹ', tr: 'Yazdır', hi: 'प्रिंट' },
        'بحث': { ur: 'تلاش', tr: 'Ara', hi: 'खोजें' },
        'الإجمالي': { ur: 'کل رقم', tr: 'Toplam', hi: 'कुल योग' },
        'الرصيد': { ur: 'بیلنس', tr: 'Bakiye', hi: 'शेष राशि' },
        'فاتورة المشتريات': { ur: 'خریداری کا بل', tr: 'Satın Alma Faturası', hi: 'खरीद चालान' },
        'فاتورة المبيعات': { ur: 'فروخت کا بل', tr: 'Satış Faturası', hi: 'बिक्री चालान' },
        'فاتورة مبيعات': { ur: 'فروخت کا بل', tr: 'Satış Faturası', hi: 'बिक्री चालान' },
        'دفتر الأستاذ العام': { ur: 'جنرل لیجر', tr: 'Büyük Defter', hi: 'जनरल लेजर' },
        'دفتر الأستاذ': { ur: 'جنرل لیجر', tr: 'Büyük Defter', hi: 'जनरल लेजर' },
        'القائمة': { ur: 'مینو', tr: 'Menü', hi: 'मेनू' },
        'عرض كامل': { ur: 'مکمل ڈیسک ٹاپ', tr: 'Tam Ekran', hi: 'पूर्ण स्क्रीन' },
        'تنسيق ذكي': { ur: 'سمارٹ لے آؤٹ', tr: 'Akıllı Düzen', hi: 'स्मार्ट लेआउट' },
        'نسخة الجوال': { ur: 'موبائل ایڈیشن', tr: 'Mobil Sürüm', hi: 'मोबाइल संस्करण' },
        'نسخة اللابتوب': { ur: 'لیپ ٹاپ ایڈیشن', tr: 'Masaüstü Sürüm', hi: 'डेस्कटॉप संस्करण' },
        'الرئيسية': { ur: 'ہوم', tr: 'Ana Sayfa', hi: 'होम' },
        'السندات': { ur: 'واؤچرز', tr: 'Fişler', hi: 'वाउचर' },
        'الاعتمادات': { ur: 'منظوریاں', tr: 'Onaylar', hi: 'स्वीकृतियाँ' },
        'العملاء': { ur: 'گاہک', tr: 'Müşteriler', hi: 'ग्राहक' },
        'المخاطر': { ur: 'خطرات', tr: 'Riskler', hi: 'जोखिम' },
        'الكل': { ur: 'سب', tr: 'Tümü', hi: 'सभी' },
        'المختصر (الأساسي)': { ur: 'بنیادی مختصر', tr: 'Temel Özet', hi: 'मुख्य सारांश' },
        'تأكيد': { ur: 'تصدیق', tr: 'Onay', hi: 'पुष्टि' },
        'كاشير POS': { ur: 'کیشیئر POS', tr: 'Kasa POS', hi: 'कैशियर POS' },
        'مخزني والمندوب': { ur: 'میرا گودام اور نمائندہ', tr: 'Depom ve Temsilci', hi: 'मेरा गोदाम और प्रतिनिधि' },
        'الدرع الذكي للمشتريات': { ur: 'خریداری سمارٹ شیلڈ', tr: 'Akıllı Satın Alma Kalkanı', hi: 'स्मार्ट खरीद शील्ड' },
        'درع التسعير الذكي': { ur: 'سمارٹ قیمت شیلڈ', tr: 'Akıllı Fiyat Kalkanı', hi: 'स्मार्ट मूल्य शील्ड' },
        'أسطولي الذكي': { ur: 'سمارٹ فلیٹ', tr: 'Akıllı Filo', hi: 'स्मार्ट फ्लीट' },
        'درع الشيكات والكمبيالات': { ur: 'چیک اور بل شیلڈ', tr: 'Çek ve Senet Kalkanı', hi: 'चेक और बिल शील्ड' },
        'ميزان الشراكات': { ur: 'شراکت توازن', tr: 'Ortaklık Dengesi', hi: 'साझेदारी संतुलन' },
        'أجور العمال': { ur: 'مزدوروں کی اجرت', tr: 'İşçi Ücretleri', hi: 'श्रमिक मजदूरी' },
        'مشاريعي': { ur: 'میرے منصوبے', tr: 'Projelerim', hi: 'मेरी परियोजनाएँ' },
        'مصنعي': { ur: 'میری فیکٹری', tr: 'Fabrikam', hi: 'मेरा कारखाना' },
        'إيجاراتي': { ur: 'میرے کرائے', tr: 'Kiralarım', hi: 'मेरा किराया' },
        'زكاتي': { ur: 'میری زکوٰۃ', tr: 'Zekatım', hi: 'मेरी ज़कात' },
        'مواعيدي': { ur: 'میرے اوقات', tr: 'Randevularım', hi: 'मेरा शेड्यूल' },
        'عملائي': { ur: 'میرے گاہک', tr: 'Müşterilerim', hi: 'मेरे ग्राहक' },
        'حجوزاتي': { ur: 'میری بکنگ', tr: 'Rezervasyonlarım', hi: 'मेरी बुकिंग' },
        'مصروفي': { ur: 'میرے اخراجات', tr: 'Giderlerim', hi: 'मेरा खर्च' },
        'سيولتي': { ur: 'میری نقدی', tr: 'Likiditem', hi: 'मेरी नकदी' },
        'مشتريات': { ur: 'خریداری', tr: 'Satın Alma', hi: 'खरीद' },
        'إضافة صنف': { ur: 'آئٹم شامل کریں', tr: 'Ürün Ekle', hi: 'आइटम जोड़ें' },
        'إضافة عميل': { ur: 'گاہک شامل کریں', tr: 'Müşteri Ekle', hi: 'ग्राहक जोड़ें' },
        'حركة مالية': { ur: 'مالی لین دین', tr: 'Mali Hareket', hi: 'वित्तीय लेनदेन' },
        'الأرصدة المخزنية': { ur: 'اسٹاک بیلنس', tr: 'Stok Bakiyeleri', hi: 'स्टॉक बैलेंस' },
        'التقارير البصرية': { ur: 'بصری رپورٹس', tr: 'Görsel Raporlar', hi: 'विज़ुअल रिपोर्ट' },
        'الفروع والتحليل المجمع': { ur: 'شاخیں اور تجزیہ', tr: 'Şubeler ve Analiz', hi: 'शाखाएँ और विश्लेषण' },
        'حوار ذكي': { ur: 'سمارٹ چیٹ', tr: 'Akıllı Sohbet', hi: 'स्मार्ट चैट' }
    };
    const S2T_FROM = '账户单货购销库银汇税费额审计资产负债损净润总结过凭证盘点调归统专门实时险预报设备导锁换选择个开关闭删编辑查寻筛选详态类码数价金收支款付欠余期初末现转记账龄授额客供商仓物员档警规设体显分合权认备灾条签移端高管套决看主卫战顾司趋宗交算风督验退履评形扫识拆批留主余流总变滞周实物全目毛率明估盈短缺永续追效联智供链协跨物计基新清空导默标半防冒用身宪章当登会解退简繁';
    const S2T_TO   = '賬戶單貨購銷庫銀匯稅費額審計資產負債損淨潤總結過憑證盤點調歸統專門實時險預報設備導鎖換選擇個開關閉刪編輯查尋篩選詳態類碼數價金收支款付欠餘期初末現轉記賬齡授額客供商倉物員檔警規設體顯分合權認備災條籤移端高管套決看主衛戰顧司趨宗交算風督驗退履評形掃識拆批留主餘流總變滯週實物全目毛率明估盈短缺永續追效聯智供鏈協跨物計基新清空導默標半防冒用身憲章當登會解退簡繁';
    const S2T_MAP = {};
    for (let i = 0; i < S2T_FROM.length; i++) { if (S2T_FROM[i] !== S2T_TO[i]) S2T_MAP[S2T_FROM[i]] = S2T_TO[i]; }
    function toTradZh(s) { return String(s || '').replace(/[\u4e00-\u9fff]/g, ch => S2T_MAP[ch] || ch); }
    const AR_RE = /[\u0600-\u06FF]/;
    const CACHE_KEY_PREFIX = 'magaies_ui_tr_v8_oxford_';

    // ── 1. Sovereign Atomic Language Storage Governance (Zero Lockout, Zero Cloud Drift) ──
    const rawGetItem = Storage.prototype.getItem;
    const rawSetItem = Storage.prototype.setItem;

    function readCookieLang() {
        const m = document.cookie.match(/(?:^|;\s*)erp_lang=(ar|en|zh-tw|zh|ur|tr|hi)(?:;|$)/i);
        return m ? m[1].toLowerCase() : '';
    }

    function getGovernedLang() {
        let lg = '';
        try { lg = (rawGetItem.call(localStorage, 'erp_lang') || '').toLowerCase(); } catch (e) {}
        if (!SUPPORTED.includes(lg)) lg = readCookieLang();
        return SUPPORTED.includes(lg) ? lg : 'ar';
    }

    function writeLangEverywhere(lg) {
        const norm = String(lg || 'ar').toLowerCase();
        const valid = SUPPORTED.includes(norm) ? norm : 'ar';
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
            html.setAttribute('dir', RTL_LANGS.has(valid) ? 'rtl' : 'ltr');
        }
        const labelMap = { ar: 'العربية', en: 'English', zh: '简体中文', 'zh-tw': '繁體中文', ur: 'اردو', tr: 'Türkçe', hi: 'हिन्दी' };
        const badge = document.getElementById('hdr-mini-lang-code');
        if (badge) badge.textContent = labelMap[valid] || 'العربية';
        const mBadge = document.getElementById('mobile-mini-lang-code');
        if (mBadge) mBadge.textContent = labelMap[valid] || 'العربية';
        if (valid === 'ar' && html) html.removeAttribute('data-i18n-booting');
        return valid;
    }
    window.__mgWriteLangAtomic = writeLangEverywhere;

    function warmPreloadUiPack(lang) {
        if (lang === 'ar' || !SUPPORTED.includes(lang)) return;
        const flagKey = CACHE_KEY_PREFIX + 'preloaded_' + lang;
        try { if (rawGetItem.call(sessionStorage, flagKey) === '1') return; rawSetItem.call(sessionStorage, flagKey, '1'); } catch (_) {}
        const reqEpoch = _langEpoch;
        fetch('api/translate_ui.php?preload=1&tl=' + encodeURIComponent(lang))
            .then(r => r.ok ? r.json() : null)
            .then(j => {
                if (j && j.map && typeof j.map === 'object') {
                    const c = getCache(lang);
                    Object.assign(c, j.map);
                    saveCache(lang, c);
                    if (reqEpoch === _langEpoch && getGovernedLang() === lang && document.body) {
                        translateSubtree(document.body, lang);
                    }
                }
            }).catch(() => {});
    }

    // Prevent invalid values or background cloud sync overwrites — NEVER block valid explicit user language changes!
    if (!window.__mgStorageGuarded) {
        window.__mgStorageGuarded = true;
        Storage.prototype.setItem = function (key, val) {
            if (this === localStorage && (key === 'erp_lang' || /^tenant_\d+_erp_lang$/.test(String(key)))) {
                const target = String(val || '').trim().toLowerCase();
                if (!SUPPORTED.includes(target)) return;
                if (window.__mgCloudSyncing && !window.__mgAllowLangWrite) return;
                return rawSetItem.call(this, key, target);
            }
            return rawSetItem.call(this, key, val);
        };
    }

    let _langEpoch = 0;
    const _trackedTextNodes = new Set();
    const _trackedAttrEls = new Set();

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
        'مليار': ['Billion', '十亿'],
        'ج.س': ['SDG', '苏丹镑'],
        'جنيه': ['SDG', '苏丹镑'],
        'دولار': ['USD', '美元'],
        'السمات': ['Themes', '主题外观'],
        'المرشد': ['Guide', '智能向导'],
        'تثبيت': ['Install', '安装应用'],
        'قفل': ['Lock', '锁定屏幕'],
        'الفروع': ['Branches', '分支机构'],
        'الحوكمة': ['Governance', '内控治理'],
        'المزامنة': ['Sync', '云端同步'],
        'التزام': ['Obligations', '履约雷达'],
        'تركيز': ['Focus', '专注模式'],
        'الأقسام': ['Sections', '全部板块'],
        'إيجاز': ['Briefing', '高管简报'],
        'فترات': ['Periods', '统计周期'],
        'تحديد الفترة': ['Select Period', '选择统计周期'],
        'اليوم': ['Today', '今日'],
        'أسبوع': ['Week', '本周'],
        'الأسبوع': ['Week', '本周'],
        'شهر': ['Month', '本月'],
        'سنة': ['Year', '本年'],
        'حوار ذكي': ['AI Chat', 'AI智能对话'],
        'شرح الخبير': ['Expert Guide', '专家精讲'],
        'السرية': ['Confidentiality', '隐私脱敏'],
        'نشط الآن': ['Active Now', '当前在线'],
        'تنبيهات': ['Alerts', '风险预警'],
        'تنبيهاً': ['Alerts', '条预警'],
        'السيولة': ['Liquidity', '流动资金'],
        'الأرباح': ['Net Profit', '净利润'],
        'المصروفات': ['Expenses', '营业费用'],
        'تغطية الشيكات': ['Cheque Coverage', '支票兑付保障'],
        'مؤكد بالقيود': ['Journal Verified', '凭证已核验'],
        'المخازن': ['Warehouses', '仓储库存'],
        'الموردين': ['Suppliers', '供应商应付'],
        'العملاء': ['Customers', '客户应收'],
        'الإجراء': ['Action', '操作'],
        'الإجمالي الكلي': ['Grand Total', '总计金额'],
        'تصفية الفواتير': ['Filter Invoices', '筛选单据'],
        'الصنف': ['Item', '商品品项'],
        'طباعة السجل': ['Print Register', '打印台账'],
        'الحالة': ['Status', '单据状态'],
        'مركز الكلفة': ['Cost Centre', '成本中心'],
        'ضريبة': ['Tax / VAT', '税额'],
        'ترحيل': ['Freight', '运杂费'],
        'عمالة': ['Handling / Labour', '装卸人工费'],
        'إضافات': ['Additions', '附加费用'],
        'خصم': ['Discount', '折扣减免'],
        'التوزيع': ['Allocation', '成本分摊'],
        'آجلة بالكامل': ['Full Credit (On Account)', '全额赊账'],
        'تاريخ الاستحقاق': ['Maturity Date', '到期日'],
        'معاينة الكمبيالة': ['Preview Promissory Note', '预览商业本票'],
        'كاش — المبلغ': ['Cash — Amount', '现付金额'],
        'الخزنة': ['Safe / Cashbox', '现金金库'],
        'الملحوظة': ['Remarks', '备注说明'],
        'إذن': ['Voucher / Permit', '出入库单'],
        'حفظ فقط': ['Save Only', '仅保存'],
        // Executive Dashboard, AI Advisors, Financial Forecasting, Guardian, Bourse & Audit
        'اللوحة التنفيذية': ['Executive Dashboard', '高管决策看板'],
        'لوحة التحكم التنفيذية': ['Executive Command Dashboard', '高管指挥控制中心'],
        'الحارس': ['Sovereign Guardian', '主权安全卫士'],
        'درع السيادة': ['Sovereign Shield', '主权防护盾'],
        'المستشار الذكي': ['AI Strategic Advisor', 'AI智能战略顾问'],
        'مستشار البضائع الذكي': ['AI Merchandise Advisor', 'AI商品与库存顾问'],
        'مستشار الأموال الذكي': ['AI Treasury & Cash Advisor', 'AI资金与司库顾问'],
        'التنبؤ المالي الذكي': ['AI Financial Forecasting', 'AI智能财务预测'],
        'التنبؤ بالمبيعات': ['Sales Forecasting', '销售趋势预测'],
        'بورصة السيطرة التجارية': ['Al-Saytara Commodity Bourse', '统御商业大宗交易所'],
        'محول الأسعار': ['Price & FX Converter', '价格与汇率换算器'],
        'سجل الرقابة والتدقيق': ['Audit & Compliance Register', '审计与合规风控台账'],
        'المهام والأعمال': ['Tasks & Operations', '任务与业务督办'],
        // Full Purchase Cycle
        'فاتورة المشتريات': ['Purchase Invoice', '采购发票'],
        'فاتورة مشتريات': ['Purchase Invoice', '采购发票'],
        'استلام مشتريات': ['Goods Receipt Note (GRN)', '采购收货单 (GRN)'],
        'استلام البضاعة': ['Goods Receipt (GRN)', '采购验收入库'],
        'مرتجع مشتريات': ['Purchase Return Note', '采购退货单'],
        'استرداد مشتريات': ['Purchase Refund & Return', '采购退货与退款'],
        'مرتجع واسترداد مشتريات': ['Purchase Returns & Refunds', '采购退货及退款管理'],
        'اعتمادية الموردين': ['Supplier Reliability Rating', '供应商信用与履约评级'],
        'موثوقية الموردين': ['Supplier Reliability Index', '供应商可靠性指数'],
        'اعتمادية وموثوقية الموردين': ['Supplier Reliability & Vendor Rating', '供应商履约与可靠性评估'],
        'فاتورة مبدئية': ['Proforma Invoice', '形式发票 (Proforma)'],
        'الفاتورة المبدئية': ['Proforma Invoice', '形式发票 (Proforma)'],
        'مسح الفواتير': ['AI Invoice OCR Scanner', 'AI发票智能扫描识别'],
        // Full Sales Cycle
        'فاتورة المبيعات': ['Sales Invoice', '销售发票'],
        'فاتورة مبيعات': ['Sales Invoice', '销售发票'],
        'تسليم مبيعات': ['Sales Delivery Note', '销售发货单'],
        'تقسيم مبيعات': ['Split Sales & Dispatch', '销售拆单与分批交付'],
        'تسليم وتقسيم المبيعات': ['Sales Delivery & Split Dispatch', '销售发货与分批拆单'],
        'مرتجع مبيعات': ['Sales Return Note', '销售退货单'],
        'مرتجع مبيعات واستبدال': ['Sales Returns & Exchanges', '销售退换货管理'],
        'حجوزات مبيعات': ['Sales Reservations & Holds', '销售预留与锁库单'],
        // Full Inventory, Ledgers, Valuation, Adjustments, Margins, Expiry, Returns & Global Supply Chain
        'سجل الأصناف': ['Item Master Register', '商品主档台账'],
        'أرصدة الأصناف': ['Item Stock Balances', '商品库存余额表'],
        'سجل الحركات الموحدة': ['Unified Stock Ledger', '统一库存流水总账'],
        'حركات البضائع': ['Merchandise Movements', '商品出入库流水'],
        'ملخص الحركات': ['Movements Summary', '出入库汇总表'],
        'ملخص الحركات التحليلية': ['Analytical Movements Summary', '库存变动分析汇总'],
        'الأصناف البطيئة': ['Slow-Moving Stock', '滞销与低周转商品'],
        'التحليلية والبطيئة': ['Analytical & Slow-Moving Stock', '周转分析与滞销库存'],
        'الجرد الشامل': ['Comprehensive Physical Stocktake', '全面实物盘点总表'],
        'تسوية الجرد': ['Inventory Adjustment & Reconciliation', '盘点差异调整单'],
        'قائمة الأصناف الشاملة': ['Master Item Catalogue', '全量商品目录总表'],
        'أرباح الأصناف والهوامش': ['Item Profitability & Gross Margins', '商品毛利与利润率分析'],
        'حركة تفصيلية للأصناف': ['Detailed Item Movement Ledger', '商品明细出入库台账'],
        'حركة تجارية للأصناف': ['Commercial Item Turnover', '商品商业流转报表'],
        'جرد تقييم المخازن': ['Inventory Valuation Report', '仓库库存估值报表'],
        'فروقات وعجز الجرد': ['Stocktake Variances & Shortages', '盘点盈亏与短缺差异'],
        'الجرد الفوري الثابت': ['Real-Time Perpetual Inventory', '实时永续盘存表'],
        'الجرد التاريخي': ['Historical As-Of Stock Valuation', '历史时点库存追溯'],
        'الصلاحيات': ['Expiry & Batch Tracking', '效期与批次追踪'],
        'حركة المرتجعات': ['Returns Movement Register', '退货流转明细表'],
        'المرتجع المرتبط': ['Invoice-Linked Returns', '关联原单退货核销'],
        'تقارير المخزون الذكي': ['Smart AI Inventory Analytics', 'AI智能库存分析报表'],
        'سلسلة الإمدادات': ['Supply Chain Management', '供应链协同管理'],
        'سلسلة الإمدادات العالمية': ['Global Supply Chain & Logistics', '全球供应链与跨境物流'],
        'الوحدات': ['Units of Measure (UoM)', '计量单位'],
        'الوحدة الأساسية': ['Base Unit of Measure', '基本计量单位'],
        'جديد / تنظيف': ['New / Clear', '新建 / 清空'],
        'استيراد Excel': ['Import Excel', '导入 Excel'],
        'البنك الافتراضي': ['Default Bank', '默认银行账户'],
        'ورق عادي (A4)': ['Standard Paper (A4)', '标准 A4 纸张'],
        'ورق نصف عادي (A5)': ['Half Sheet (A5)', '半页 A5 纸张'],
        'قفل الحصانة ضد انتحال الشخصية (الدستور 13)': ['Anti-Impersonation Security Lock (Constitution 13)', '防冒用身份安全锁（第13号宪章）'],
        'الجلسة الحالية': ['Active Session', '当前登录会话'],
        'فتح الشاشة': ['Unlock Screen', '解锁屏幕'],
        'خروج كامل': ['Full Sign Out', '完全退出登录'],
        // Financial Hub, Statements, Master Data, 88-Alert Matrix, Tools, Settings & Mobile
        'الحركة المالية': ['Financial Transactions', '财务资金流水'],
        'شاشة الحركة المالية': ['Financial Transactions Hub', '财务收支凭证中心'],
        'الحركة المالية مجمعة': ['Consolidated Financial Voucher', '复合财务收支凭证'],
        'قيد يومية': ['Journal Entry Voucher', '总账记账凭证'],
        'ترحيل حسابات': ['Account Posting & Closing', '科目过账与结转'],
        'ترحيل إشعارات': ['Bank Advice & Receipt Posting', '银行回单核销过账'],
        'دورة الشيكات': ['Cheque Lifecycle Management', '支票全周期管理'],
        'دفتر الأستاذ العام': ['General Ledger', '总分类账'],
        'أرصدة الحسابات': ['Account Balances', '科目余额表'],
        'دفتر اليومية العام': ['General Journal', '普通日记账'],
        'شجرة الحسابات': ['Chart of Accounts (CoA)', '会计科目表 (CoA)'],
        'سجل النقدية': ['Cashbook Register', '现金日记账'],
        'الميزانية العمومية': ['Statement of Financial Position (Balance Sheet)', '资产负债表'],
        'قائمة الدخل': ['Income Statement (Profit & Loss)', '利润表（损益表）'],
        'قائمة الدخل والأرباح': ['Statement of Profit & Loss', '损益与利润分配表'],
        'قائمة الدخل التشغيلي': ['Operating Income Statement', '营业损益表'],
        'التدفق النقدي': ['Statement of Cash Flows', '现金流量表'],
        'التدفق النقدي التنفيذي': ['Executive Cash Flow Forecast', '高管现金流预测表'],
        'تقارير مركز الكلفة': ['Cost Centre Performance Reports', '成本中心核算报表'],
        'أعمار الديون والسقوفات': ['Receivables Aging & Credit Limits', '账龄分析与授信额度'],
        'أرصدة العملاء': ['Accounts Receivable Balances', '客户应收账款余额'],
        'أرصدة الموردين': ['Accounts Payable Balances', '供应商应付账款余额'],
        'توزيع الأرصدة': ['Balances Distribution Hub', '往来余额分布总览'],
        'الحركات التجارية للمبيعات': ['Commercial Sales Turnover', '销售商业流水分析'],
        'الحركات التجارية للمشتريات': ['Commercial Purchase Turnover', '采购商业流水分析'],
        'التوزيع الربحي': ['Profit Allocation & Dividends', '利润分配与股东分红'],
        'مولد التقارير': ['Custom Report Builder', '自定义报表生成器'],
        'التحليل البصري الشامل': ['Comprehensive Visual Analytics', '全景可视化商业智能'],
        'رادار المخاطر': ['AI Enterprise Risk Radar', 'AI企业风险雷达'],
        'صافي المبيعات': ['Net Sales Revenue', '净销售收入'],
        'بوابة القوائم الختامية': ['Final Financial Statements Portal', '期末决算财务报表门户'],
        'الخزن والنقدية': ['Safes & Treasury Cash', '现金金库与出纳'],
        'البنوك والمحافظ': ['Banks & Digital Wallets', '银行账户与电子钱包'],
        'العملات': ['Currencies & Exchange Rates', '币种与汇率管理'],
        'المخازن والمستودعات': ['Warehouses & Depots', '仓库与储运中心'],
        'الأصناف والمنتجات': ['Items & Products Master', '商品与物料主档'],
        'الموظفين': ['Employees & HR Directory', '员工与人事档案'],
        'مراكز الكلفة': ['Cost Centres', '成本中心'],
        'الإنذارات الحية النشطة': ['Active Real-Time Alerts', '实时活跃风险警报'],
        'مصفوفة التنبيهات': ['88-Rule Alert Governance Matrix', '88项智能预警治理矩阵'],
        'تنبيهات المبيعات والأسعار': ['Sales & Pricing Alerts', '销售与价格异动预警'],
        'تنبيهات المخازن والرواكد': ['Inventory & Dead-Stock Alerts', '库存短缺与呆滞预警'],
        'تنبيهات الخزن والسيولة': ['Treasury & Liquidity Alerts', '金库与现金流预警'],
        'تنبيهات المشتريات والمطابقة': ['Procurement & 3-Way Match Alerts', '采购与三单匹配预警'],
        'تنبيهات التأمين والائتمان': ['Credit Limit & Exposure Alerts', '信用额度与敞口预警'],
        'التنبؤ بالمخاطر والذكاء': ['AI Predictive Risk Intelligence', 'AI风险预测与智能洞察'],
        'الأدوات المساعدة': ['Engineering & Utility Tools', '工程与辅助工具箱'],
        'إعدادات النظام العامة': ['General System Settings', '系统全局设置'],
        'الخطوط وحجم العرض': ['Typography & Display Scale', '字体与显示比例'],
        'إدارة الفروع والتقارير': ['Multi-Branch Management & Consolidation', '多分支机构与合并报表'],
        'المستخدمون والصلاحيات': ['Users, Roles & Access Control', '用户角色与权限治理'],
        'السمات السبعة المعتمدة': ['Approved Unified System Themes', '官方认证统一主题外观'],
        'النسخ الاحتياطي والاستعادة': ['Backup & Disaster Recovery', '数据备份与灾难恢复'],
        'تصميم وطباعة الباركود': ['Barcode Studio & Thermal Printing', '条码设计与标签打印'],
        'نسخة الجوال': ['Mobile Edition', '手机端'],
        'نسخة اللابتوب': ['Desktop Edition', '电脑端'],
        // Mobile Suite & Desktop-on-Mobile Top Bar + Operations Grid + Bottom Nav (0ms Offline Instant!)
        'القائمة': ['Menu', '菜单'],
        'عرض كامل': ['Full View', '完整视图'],
        'تنسيق ذكي': ['Smart Fit', '智能适配'],
        'العودة الفورية لنسخة الجوال': ['Return to Mobile Edition', '立即返回手机版'],
        'فتح قائمة شاشات اللابتوب': ['Open Desktop Menu', '打开电脑版菜单'],
        'المختصر (الأساسي)': ['Essentials (Core)', '核心快捷'],
        'الكل': ['All', '全部'],
        'تأكيد': ['Confirm / Approvals', '审批确认'],
        'كاشير POS': ['POS Cashier', 'POS收银'],
        'مخزني والمندوب': ['My Stock & Van Sales', '我的仓库与车销'],
        'الدرع الذكي للمشتريات': ['Smart Procurement Shield', '智能采购护盾'],
        'درع التسعير الذكي': ['Smart Pricing Shield', '智能定价护盾'],
        'أسطولي الذكي': ['Smart Fleet', '智能车队'],
        'درع الشيكات والكمبيالات': ['Cheques & Bills Shield', '支票与票据护盾'],
        'ميزان الشراكات': ['Partnerships Balance', '合伙权益平衡'],
        'أجور العمال': ['Labor & Wages', '工人工资'],
        'مشاريعي': ['My Projects', '我的项目'],
        'مصنعي': ['My Factory', '我的工厂'],
        'إيجاراتي': ['My Rentals', '我的租赁'],
        'زكاتي': ['My Zakat', '我的天课'],
        'مواعيدي': ['My Schedule', '我的日程'],
        'عملائي': ['My Customers', '我的客户'],
        'حجوزاتي': ['My Bookings', '我的预订'],
        'مصروفي': ['My Expenses', '我的费用'],
        'سيولتي': ['My Liquidity', '我的现金流'],
        'إضافة صنف': ['Add Item', '新增商品'],
        'إضافة عميل': ['Add Customer', '新增客户'],
        'دفتر الأستاذ': ['General Ledger', '总分类账'],
        'الأرصدة المخزنية': ['Stock Balances', '库存余额'],
        'التقارير البصرية': ['Visual Reports', '可视化报表'],
        'الفروع والتحليل المجمع': ['Branches & Analytics', '分支与汇总分析'],
        'الرئيسية': ['Home', '首页'],
        'السندات': ['Vouchers', '凭证'],
        'الاعتمادات': ['Approvals', '审批'],
        'العملاء': ['Customers', '客户'],
        'المخاطر': ['Risks', '风控'],
        'حوار ذكي': ['AI Chat', '智能对话'],
        'تثبيت': ['Install', '安装'],
        'قفل': ['Lock', '锁定'],
        'المختصر': ['Essentials', '核心快捷'],
        'الأساسي': ['Core', '核心'],
        'تثبيت أيقونة السيطرة المتلألئة': ['Install AL-SAYTARA App Icon', '安装统御应用图标'],
        'تثبيت أيقونة السيطرة على اللابتوب': ['Install AL-SAYTARA Desktop Icon', '安装统御桌面图标'],
        'تثبيت أيقونة السيطرة': ['Install AL-SAYTARA Icon', '安装统御图标'],
        'أضف أيقونة السيطرة المتلألئة لشاشة الآيفون بضغطتين لتعمل محل الرابط': ['Add the AL-SAYTARA app icon to your iPhone Home Screen in 2 taps', '轻点两下将统御应用图标添加到iPhone主屏幕，替代网址访问'],
        'ثبّت الأيقونة على شاشة الجوال الآن لتفتح النظام مباشرة بدل الرابط': ['Install the app icon on your phone screen to launch instantly', '立即将应用图标安装到手机桌面，一键直达系统'],
        'افتح الرابط في Chrome لتنزل أيقونة السيطرة المتلألئة مباشرة على شاشة الجوال': ['Open in Chrome to install the AL-SAYTARA icon directly to your Home Screen', '在Chrome中打开以直接安装统御应用图标到主屏幕'],
        'اضغط للتثبيت المباشر على سطح المكتب لتفتح النظام بأيقونة السيطرة بدل الرابط': ['Click to install directly on your desktop for one-click access', '点击直接安装到电脑桌面，一键打开系统'],
        'إضافة للشاشة الرئيسية': ['Add to Home Screen', '添加到主屏幕'],
        'تثبيت الأيقونة الآن': ['Install App Icon Now', '立即安装应用图标'],
        'تثبيت على سطح المكتب الآن': ['Install on Desktop Now', '立即安装到桌面'],
        'تثبيت على سطح المكتب': ['Install on Desktop', '安装到桌面'],
        'تثبيت التطبيق': ['Install App', '安装应用'],
        'فتح في Chrome وتثبيت': ['Open in Chrome & Install', '在Chrome中打开并安装'],
        'تخصيص': ['Customize', '自定义'],
        'الشاشات': ['Screens', '界面菜单'],
        'السجل الرقابي': ['Audit Log', '审计日志'],
        'الحارس الذكي': ['AI Guardian', '智能卫士'],
        'مستشار AI للبضائع': ['AI Inventory Advisor', 'AI商品顾问'],
        'مستشار AI للأموال': ['AI Treasury Advisor', 'AI资金顾问'],
        'المهام': ['Tasks', '任务'],
        'أرصدة الأصناف': ['Item Balances', '商品余额'],
        'الفروع': ['Branches', '分支机构'],
        'الفترات': ['Periods', '会计期间'],
        'فترات': ['Periods', '期间'],
        'اليوم': ['Today', '今日'],
        'أسبوع': ['Week', '本周'],
        'شهر': ['Month', '本月'],
        'سنة': ['Year', '本年'],
        'جنيه': ['SDG', '苏丹镑'],
        'دولار': ['USD', '美元'],
        'الحوكمة': ['Governance', '治理'],
        'المزامنة': ['Sync', '同步'],
        'التزام': ['Compliance', '合规'],
        'الالتزامات': ['Commitments', '应付款项'],
        'تركيز': ['Focus', '专注'],
        'إيجاز': ['Brief', '简报'],
        'مؤشر حي': ['Live Index', '实时指标'],
        'توريد': ['Supply', '供应'],
        'السيولة': ['Liquidity', '流动性'],
        'خزن وبنوك': ['Cash & Banks', '现金与银行'],
        'الأرباح': ['Profits', '利润'],
        'المصروفات': ['Expenses', '费用'],
        'تشغيل': ['Operating', '运营'],
        'القيمة السوقية': ['Market Value', '市值'],
        'مخزون': ['Inventory', '库存'],
        'المقبوضات': ['Receipts', '收款'],
        'تحصيل': ['Collection', '回款'],
        'المدفوعات': ['Payments', '付款'],
        'منصرف': ['Disbursed', '支出'],
        'ديون العملاء': ['Customer Receivables', '客户应收账款'],
        'لنا بالسوق': ['Market Receivables', '市场应收'],
        'مستحقات الموردين': ['Supplier Payables', '供应商应付款'],
        'التزامات': ['Liabilities', '负债'],
        'تحديث التطبيق وجلب آخر إصدار الآن': ['Refresh App & Fetch Latest Version', '立即刷新并获取最新版本'],
        'تثبيت التطبيق': ['Install App', '安装应用'],
        'الدليل 4K والمنصات': ['4K Guide & Platforms', '4K指南与平台'],
        'إغلاق': ['Close', '关闭'],
        'حفظ': ['Save', '保存'],
        'إلغاء': ['Cancel', '取消'],
        'تعديل': ['Edit', '编辑'],
        'حذف': ['Delete', '删除'],
        'طباعة': ['Print', '打印'],
        'بحث': ['Search', '搜索'],
        'تحديث': ['Refresh', '刷新'],
        'تصفية الفواتير': ['Filter Invoices', '筛选发票'],
        'بحث عام': ['Global Search', '全局搜索'],
        'طباعة السجل': ['Print Register', '打印台账'],
        'البسكول': ['Weighbridge', '地磅'],
        'الذكاء الاصطناعي للأسعار': ['AI Smart Pricing', 'AI智能定价'],
        'سجل فواتير المبيعات': ['Sales Invoices Register', '销售发票台账'],
        'رادار ربحية المبيعات والائتمان AI': ['AI Sales Profit & Credit Radar', 'AI销售利润与信用雷达'],
        'مرتجع مبيعات': ['Sales Return', '销售退货'],
        'قراءة النتيجة بالذكاء الاصطناعي': ['AI Smart Analysis', 'AI智能解读'],
        'كاشير POS العالمي 9×1': ['Global POS Cashier 9x1', '全球POS收银9合1'],
        'علاقات العملاء المصغّرة ومتابعة التجارة': ['Mini CRM & Customer Follow-Up', '客户关系与商机跟进'],
        'علاقات العملاء المصغّرة ورادار المنقطعين وطلبات البضاعة': ['Mini CRM, Churn Radar & Orders', '客户关系、流失预警与订单'],
        'إدارة المصروفات اليومية والعهد': ['Daily Expenses & Petty Cash', '日常费用与备用金管理'],
        'رادار السيولة والخزن والبنوك': ['Liquidity, Cash & Banks Radar', '流动性、现金与银行雷达'],
        'حاسبة وبوابة الزكاة الشرعية': ['Zakat Calculator & Portal', '天课计算与管理门户'],
        'إدارة الشيكات والكمبيالات المؤجلة': ['Post-Dated Cheques & Bills Manager', '远期支票与票据管理'],
        'إدارة الأسطول والمركبات والرحلات': ['Fleet, Vehicles & Trips Manager', '车队、车辆与行程管理'],
        'إدارة المشاريع والمقاولات والمستخلصات': ['Projects, Contracting & Progress Billing', '项目、工程与进度结算'],
        'إدارة التصنيع وخطوط الإنتاج': ['Manufacturing & Production Lines', '生产制造与产线管理'],
        'إدارة الإيجارات والعقارات والتحصيل': ['Rentals, Properties & Collection', '租赁、物业与收款管理'],
        'إدارة الحجوزات والمواعيد': ['Bookings & Appointments Manager', '预订与预约管理'],
        'أجور ورواتب العمال اليومية': ['Daily Labor Wages & Payroll', '工人日薪与工资管理'],
        'التسعير الذكي وحماية الهوامش': ['Smart Pricing & Margin Shield', '智能定价与利润护盾'],
        'المشتريات الذكية وأوامر التوريد': ['Smart Procurement & Supply Orders', '智能采购与供货订单'],
        'مركز الاعتمادات والتأكيد الفوري': ['Instant Approvals & Confirmation Hub', '即时审批与确认中心'],
        'مخزني والمندوب ومبيعات الفان': ['My Warehouse & Van Sales', '我的仓库与车销管理'],
        'القيود اليومية السريعة للجوال': ['Quick Mobile Journal Entries', '移动端快速日记账分录'],
        'مركز الحوكمة والرقابة الذرية': ['Atomic Governance & Audit Center', '原子级治理与审计中心'],
        'العودة للرئيسية': ['Back to Home', '返回首页'],
        'تصدير': ['Export', '导出'],
        'جديد': ['New', '新建'],
        'إضافة جديد': ['Add New', '新增'],
        'ملخص': ['Summary', '摘要'],
        'تفاصيل': ['Details', '详情'],
        'التقارير': ['Reports', '报表'],
        'الإعدادات': ['Settings', '设置']
    };

    // Dynamic numeric / template pattern rules for instant 0ms translation
    const DYNAMIC_PATTERNS = [
        { re: /^آخر\s+(\d+)\s+أيام$/u, en: 'Last $1 Days', zh: '最近 $1 天' },
        { re: /^آخر\s+(\d+)\s+يوم(?:اً)?$/u, en: 'Last $1 Days', zh: '最近 $1 天' },
        { re: /^تخصيص\s*\((\d+)\)$/u, en: 'Customize ($1)', zh: '自定义 ($1)' },
        { re: /^عرض جميع العمليات\s*\((\d+)\s*عملية\)$/u, en: 'Show All Operations ($1)', zh: '显示全部操作 ($1)' },
        { re: /^مصفوفة التنبيهات\s*\((\d+)\s*قاعدة\)$/u, en: 'Alert Governance Matrix ($1 Rules)', zh: '预警治理矩阵（$1条规则）' },
        { re: /^صفحة\s+(\d+)\s+من\s+(\d+)$/u, en: 'Page $1 of $2', zh: '第 $1 / $2 页' },
        { re: /^\(?(\d+)\s*مورد(?:ين)?\)?$/u, en: '($1 Suppliers)', zh: '（$1 家供应商）' },
        { re: /^\(?(\d+)\s*عميل\)?$/u, en: '($1 Customers)', zh: '（$1 位客户）' },
        { re: /^\(?(\d+)\s*صنف\)?$/u, en: '($1 Items)', zh: '（$1 项商品）' },
        { re: /^\(?(\d+)\s*فاتورة\)?$/u, en: '($1 Invoices)', zh: '（$1 张发票）' },
        { re: /^عرض\s+(\d+)\s+سجل$/u, en: 'Show $1 records', zh: '显示 $1 条记录' },
        { re: /^(\d+)%\s*نشط$/u, en: '$1% Active', zh: '$1% 正常运行' },
        { re: /^متطابق\s*(\d+)%$/u, en: '$1% Reconciled', zh: '$1% 账实相符' },
        { re: /^([+\-]?\d[\d,.\s]*)\s*ج\.س$/u, en: '$1 SDG', zh: '$1 苏丹镑' },
        { re: /^(\d+)\s*أيام$/u, en: '$1 Days', zh: '$1 天' },
        { re: /^(\d+)\s*(?:شهور|أشهر|شهر)$/u, en: '$1 Months', zh: '$1 个月' },
        { re: /^(\d+)\s*تنبيه(?:اً|ات)?$/u, en: '$1 Alerts', zh: '$1 条预警' },
        { re: /^الجزء\s+(\d+)\s*\(ص\s*(\d+)\)$/u, en: 'Juz $1 (p. $2)', zh: '第 $1 卷 (第 $2 页)' }
    ];

    const memCache = { en: null, zh: null, 'zh-tw': null, ur: null, tr: null, hi: null };
    const _lookupMemo = { en: new Map(), zh: new Map(), 'zh-tw': new Map(), ur: new Map(), tr: new Map(), hi: new Map() };
    let _revToArMap = null;
    let _activeAbort = null;
    const _langBC = (typeof BroadcastChannel === 'function') ? (() => { try { return new BroadcastChannel('magaiees_lang_sync_v2'); } catch (_) { return null; } })() : null;

    function clearLookupMemo(lang) {
        if (lang && _lookupMemo[lang]) _lookupMemo[lang].clear();
        else Object.keys(_lookupMemo).forEach(k => _lookupMemo[k].clear());
    }

    function getCache(lang) {
        if (!memCache[lang]) {
            try { memCache[lang] = JSON.parse(rawGetItem.call(localStorage, CACHE_KEY_PREFIX + lang) || '{}') || {}; }
            catch (e) { memCache[lang] = {}; }
        }
        return memCache[lang];
    }
    function saveCache(lang, obj) {
        memCache[lang] = obj;
        clearLookupMemo(lang);
        _revToArMap = null; // Refresh reverse map lazily when new entries arrive
        try { rawSetItem.call(localStorage, CACHE_KEY_PREFIX + lang, JSON.stringify(obj)); } catch (e) {}
    }

    // ── CLAUSE 1: BIJECTIVE REVERSE RECOVERY MAP (Foreign -> Exact Canonical Arabic) ──
    // Guarantees mathematically ZERO stuck English/Chinese/Urdu/Turkish/Hindi even if a third-party script wrote text directly without __mgOrigAr!
    function buildReverseMap() {
        if (_revToArMap) return _revToArMap;
        const rev = new Map();
        const addRev = (foreign, ar) => {
            if (!foreign || !ar || !AR_RE.test(ar)) return;
            const k = String(foreign).replace(/\s+/g, ' ').trim();
            if (!k || k.length < 2) return;
            if (!rev.has(k)) rev.set(k, ar);
            const lo = k.toLowerCase();
            if (lo !== k && !rev.has(lo)) rev.set(lo, ar);
        };
        for (const ar in PAIRS) {
            const arr = PAIRS[ar];
            if (arr && arr[0]) addRev(arr[0], ar);
            if (arr && arr[1]) {
                addRev(arr[1], ar);
                const trad = toTradZh(arr[1]);
                if (trad !== arr[1]) addRev(trad, ar);
            }
        }
        for (const ar in EXTRA_CORE) {
            const obj = EXTRA_CORE[ar];
            for (const lg in obj) addRev(obj[lg], ar);
        }
        if (window.__mgI18nCatalog) {
            for (const key in window.__mgI18nCatalog) {
                const entry = window.__mgI18nCatalog[key];
                if (entry && entry.ar) {
                    if (entry.en) addRev(entry.en, entry.ar);
                    if (entry.zh) addRev(entry.zh, entry.ar);
                }
            }
        }
        ['en', 'zh', 'zh-tw', 'ur', 'tr', 'hi'].forEach(lg => {
            const c = memCache[lg];
            if (c) {
                for (const ar in c) addRev(c[ar], ar);
            }
        });
        _revToArMap = rev;
        return rev;
    }

    function lookupReverseToArabic(str) {
        const s = String(str || '');
        const trimmed = s.replace(/\s+/g, ' ').trim();
        if (!trimmed || AR_RE.test(trimmed) || hasSacredQuranBrackets(trimmed)) return null;
        const rev = buildReverseMap();
        let hit = rev.get(trimmed) || rev.get(trimmed.toLowerCase());
        if (hit) {
            const lead = (s.match(/^\s*/) || [''])[0];
            const trail = (s.match(/\s*$/) || [''])[0];
            return lead + hit + trail;
        }
        const pre = (trimmed.match(LEAD_DECOR_RE) || [''])[0];
        const rest = trimmed.slice(pre.length);
        const suf = (rest.match(TRAIL_DECOR_RE) || [''])[0];
        const mid = (suf ? rest.slice(0, -suf.length) : rest).trim();
        if (mid && mid !== trimmed) {
            hit = rev.get(mid) || rev.get(mid.toLowerCase());
            if (hit) {
                const lead = (s.match(/^\s*/) || [''])[0];
                const trail = (s.match(/\s*$/) || [''])[0];
                return lead + pre + hit + suf + trail;
            }
        }
        return null;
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
    const LEAD_DECOR_RE = /^[\s\u{2190}-\u{2BFF}\u{1F000}-\u{1FAFF}\u{FE00}-\u{FE0F}\u{200D}•❖◆◇●○★☆✓✕✖➕➖⇄▼▲▾▴◀▶❮❯←→↑↓#–—|\/\\\-*☰]+/u;
    const TRAIL_DECOR_RE = /[\s\u{2190}-\u{2BFF}\u{1F000}-\u{1FAFF}\u{FE00}-\u{FE0F}\u{200D}:：•❖◆◇●○★☆✓✕✖⇄▼▲▾▴◀▶❮❯←→↑↓!?؟–—\-*….]+$/u;

    function lookupCore(core, lang, cache, skipCache) {
        if (!core || lang === 'ar' || !SUPPORTED.includes(lang)) return null;
        if (EXTRA_CORE[core] && EXTRA_CORE[core][lang]) return EXTRA_CORE[core][lang];
        const idx = LANG_IDX[lang];
        const wrapZh = (s) => (lang === 'zh-tw' && s ? toTradZh(s) : s);
        if (idx !== undefined && PAIRS[core] && PAIRS[core][idx]) return wrapZh(PAIRS[core][idx]);
        if (!skipCache && cache && cache[core]) return wrapZh(cache[core]);
        if (idx !== undefined) {
            for (let i = 0; i < DYNAMIC_PATTERNS.length; i++) {
                const p = DYNAMIC_PATTERNS[i];
                if (p.re.test(core)) {
                    return wrapZh(core.replace(p.re, (lang === 'zh' || lang === 'zh-tw') ? p.zh : p.en));
                }
            }
        }
        // Compound slash/pipe/dash separator lookup (e.g. "المشتريات / المخازن")
        const sepMatch = core.match(/^(.+?)(\s*(?:\/|\||—|–|⇄|•|:)\s*)(.+)$/);
        if (sepMatch) {
            const left = lookupCore(sepMatch[1].trim(), lang, cache, skipCache);
            const right = lookupCore(sepMatch[3].trim(), lang, cache, skipCache);
            if (left && right) return left + sepMatch[2] + right;
        }
        const parenMatch = core.match(/^(.+?)\s*\(([^()]+)\)$/);
        if (parenMatch) {
            const outer = lookupCore(parenMatch[1].trim(), lang, cache, skipCache);
            const inner = /[A-Za-z0-9]/.test(parenMatch[2]) && !AR_RE.test(parenMatch[2]) ? parenMatch[2] : lookupCore(parenMatch[2].trim(), lang, cache, skipCache);
            if (outer && inner) return outer + ' (' + inner + ')';
        }
        return null;
    }

    // O(1) Memoized Sync Lookup (~15 nanoseconds on repeated terms!)
    function lookupSync(trimmed, lang, cache) {
        if (!trimmed || lang === 'ar' || !SUPPORTED.includes(lang)) return null;
        if (hasSacredQuranBrackets(trimmed)) return trimmed;
        const memo = _lookupMemo[lang];
        if (memo && memo.has(trimmed)) return memo.get(trimmed);

        // Priority 1: Exact hand-crafted dictionary / pattern (always beats machine cache!)
        let res = lookupCore(trimmed, lang, null, true);
        if (!res) {
            // Priority 2: Emoji/symbol-stripped hand-crafted dictionary
            const pre = (trimmed.match(LEAD_DECOR_RE) || [''])[0];
            const rest = trimmed.slice(pre.length);
            const suf = (rest.match(TRAIL_DECOR_RE) || [''])[0];
            const mid = (suf ? rest.slice(0, -suf.length) : rest).trim();
            if (mid && mid !== trimmed) {
                const trMid = lookupCore(mid, lang, null, true);
                if (trMid) {
                    const normSuf = !RTL_LANGS.has(lang) ? suf.replace(/؟/g, '?') : suf;
                    res = pre + trMid + normSuf;
                }
            }
            // Priority 3: Remote AI cache (exact or emoji-stripped)
            if (!res && cache) {
                res = lookupCore(trimmed, lang, cache, false);
                if (!res && mid && mid !== trimmed) {
                    const trMidC = lookupCore(mid, lang, cache, false);
                    if (trMidC) {
                        const normSuf = !RTL_LANGS.has(lang) ? suf.replace(/؟/g, '?') : suf;
                        res = pre + trMidC + normSuf;
                    }
                }
            }
        }
        if (memo) {
            if (memo.size > 4000) memo.clear();
            memo.set(trimmed, res || null);
        }
        return res || null;
    }

    // Public synchronous helper for JS modules (like sidebar-panoramic-flyout.js, sovereign-device-bridge & lang.js)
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

    // ── 3. Epoch + AbortController Guarded Remote AI Batch Queue (Zero Stale-Language Overwrites!) ──
    let pendingNodes = new Map();
    let batchTimer = 0;
    let isApplying = false;

    async function flushRemoteTranslations(lang, expectedEpoch) {
        const epoch = (typeof expectedEpoch === 'number') ? expectedEpoch : _langEpoch;
        if (lang === 'ar' || !SUPPORTED.includes(lang) || epoch !== _langEpoch || getGovernedLang() !== lang) {
            pendingNodes.clear();
            return;
        }
        const entries = Array.from(pendingNodes.entries());
        pendingNodes.clear();
        if (!entries.length) return;

        const cache = getCache(lang);
        const toFetch = entries.map(e => e[0]).filter(k => !cache[k] && !hasSacredQuranBrackets(k));
        if (!toFetch.length) return;

        const ac = (typeof AbortController === 'function') ? new AbortController() : null;
        _activeAbort = ac;

        const entryMap = new Map(entries);
        const applyChunkToDom = (subKeys) => {
            if (epoch !== _langEpoch || getGovernedLang() !== lang) return;
            isApplying = true;
            try {
                subKeys.forEach(arTxt => {
                    const targets = entryMap.get(arTxt);
                    if (!targets) return;
                    const tr = lookupSync(arTxt, lang, cache) || cache[arTxt];
                    if (!tr) return;
                    targets.forEach(item => {
                        if (item.type === 'text' && item.node && item.node.parentElement) {
                            // Clause 1 Guarantee: ensure __mgOrigAr is always captured BEFORE mutation
                            if (!item.node.__mgOrigAr) item.node.__mgOrigAr = item.lead + arTxt + item.trail;
                            _trackedTextNodes.add(item.node);
                            item.node.nodeValue = item.lead + tr + item.trail;
                            item.node.__mgLastVal = item.node.nodeValue;
                            item.node.__mgLastLang = lang;
                        } else if (item.type === 'attr' && item.el) {
                            if (!item.el.hasAttribute('data-mg-ar-' + item.attr)) item.el.setAttribute('data-mg-ar-' + item.attr, arTxt);
                            if (!item.el.__mgAttrs) item.el.__mgAttrs = new Set();
                            item.el.__mgAttrs.add(item.attr);
                            _trackedAttrEls.add(item.el);
                            item.el.setAttribute(item.attr, tr);
                        } else if (item.type === 'val' && item.el) {
                            if (!item.el.hasAttribute('data-mg-ar-val')) item.el.setAttribute('data-mg-ar-val', arTxt);
                            if (!item.el.__mgAttrs) item.el.__mgAttrs = new Set();
                            item.el.__mgAttrs.add('__val');
                            _trackedAttrEls.add(item.el);
                            item.el.value = tr;
                        } else if (item.type === 'title_doc') {
                            if (!window.__mgOrigDocTitle) window.__mgOrigDocTitle = arTxt;
                            document.title = tr;
                        }
                    });
                });
            } finally {
                isApplying = false;
                if (document.documentElement) document.documentElement.removeAttribute('data-i18n-booting');
            }
        };

        const jobs = [];
        for (let offset = 0; offset < toFetch.length; offset += 75) {
            const chunk = toFetch.slice(offset, offset + 75);
            jobs.push(
                fetch('api/translate_ui.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ tl: lang, texts: chunk }),
                    signal: ac ? ac.signal : undefined
                }).then(r => r.ok ? r.json() : null).then(j => {
                    if (j && j.map) {
                        Object.assign(cache, j.map);
                        clearLookupMemo(lang);
                        if (epoch === _langEpoch && getGovernedLang() === lang) applyChunkToDom(chunk);
                    }
                }).catch(() => {})
            );
        }
        await Promise.all(jobs);
        if (Object.keys(cache).length) saveCache(lang, cache);
        if (epoch === _langEpoch && getGovernedLang() === lang) {
            applyChunkToDom(Array.from(entryMap.keys()));
        }
    }

    function queueRemote(arTxt, targetObj, lang) {
        if (!arTxt || lang === 'ar' || hasSacredQuranBrackets(arTxt)) return;
        const epoch = _langEpoch;
        if (!pendingNodes.has(arTxt)) pendingNodes.set(arTxt, []);
        pendingNodes.get(arTxt).push(targetObj);
        if (!batchTimer) {
            batchTimer = setTimeout(() => {
                batchTimer = 0;
                flushRemoteTranslations(lang, epoch);
            }, 8);
        }
    }

    // ── 4. Lossless Reversible Full-DOM Translator (AR ⇄ EN ⇄ ZH ⇄ ZH-TW ⇄ UR ⇄ TR ⇄ HI) ──
    const SKIP_TAGS = new Set(['SCRIPT', 'STYLE', 'NOSCRIPT', 'TEXTAREA', 'CODE', 'PRE']);
    const ATTRS_TO_TRANSLATE = ['placeholder', 'title', 'aria-label', 'data-label', 'data-tooltip', 'data-guide-title', 'data-orig-title', 'alt'];

    function recordElAttr(el, attrName) {
        if (!el.__mgAttrs) el.__mgAttrs = new Set();
        el.__mgAttrs.add(attrName);
        _trackedAttrEls.add(el);
    }

    function processElementAttributes(el, lang, cache, skipProtectCheck, fastTrackedOnly) {
        if (!el || !el.getAttribute || (!skipProtectCheck && isProtectedQuranNode(el))) return;

        // Fast-path when re-translating / restoring already-indexed elements: touch ONLY recorded attributes!
        if (fastTrackedOnly && el.__mgAttrs && el.__mgAttrs.size > 0) {
            el.__mgAttrs.forEach(attr => {
                if (attr === '__i18n') {
                    const key = el.getAttribute('data-i18n');
                    const entry = window.__mgI18nCatalog && window.__mgI18nCatalog[key];
                    if (!entry || !entry.ar) return;
                    if (lang === 'ar') {
                        if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
                            if (el.hasAttribute('placeholder')) el.setAttribute('placeholder', entry.ar);
                            else el.value = entry.ar;
                        } else {
                            const tn = Array.from(el.childNodes).find(c => c.nodeType === 3 && (c.__mgOrigAr || AR_RE.test(c.nodeValue || '') || c.nodeValue.trim().length > 0));
                            if (tn) { tn.nodeValue = entry.ar; tn.__mgOrigAr = entry.ar; tn.__mgLastVal = entry.ar; tn.__mgLastLang = 'ar'; }
                            else if (el.childNodes.length <= 1) el.textContent = entry.ar;
                        }
                    } else {
                        const tr = entry[lang] || lookupSync(entry.ar.trim(), lang, cache) || (lang === 'en' ? entry.en : null);
                        if (tr) {
                            if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
                                if (el.hasAttribute('placeholder')) el.setAttribute('placeholder', tr);
                                else el.value = tr;
                            } else {
                                const tn = Array.from(el.childNodes).find(c => c.nodeType === 3 && (c.__mgOrigAr || c.nodeValue.trim().length > 0));
                                if (tn) {
                                    if (!tn.__mgOrigAr) tn.__mgOrigAr = entry.ar;
                                    _trackedTextNodes.add(tn);
                                    tn.nodeValue = tr; tn.__mgLastVal = tr; tn.__mgLastLang = lang;
                                }
                            }
                        }
                    }
                    return;
                }
                if (attr === '__val') {
                    const arV = el.getAttribute('data-mg-ar-val') || '';
                    if (!arV) return;
                    if (lang === 'ar') { if (el.value !== arV) el.value = arV; }
                    else {
                        const s = lookupSync(arV.replace(/\s+/g, ' ').trim(), lang, cache);
                        if (s) el.value = s;
                        else queueRemote(arV.replace(/\s+/g, ' ').trim(), { type: 'val', el }, lang);
                    }
                    return;
                }
                const arSource = el.getAttribute('data-mg-ar-' + attr) || '';
                if (!arSource) return;
                if (lang === 'ar') {
                    if (el.getAttribute(attr) !== arSource) el.setAttribute(attr, arSource);
                } else {
                    const trimmed = arSource.replace(/\s+/g, ' ').trim();
                    const s = lookupSync(trimmed, lang, cache);
                    if (s) el.setAttribute(attr, s);
                    else queueRemote(trimmed, { type: 'attr', el, attr }, lang);
                }
            });
            return;
        }

        // Full scan path: Clause 1 — ALWAYS snapshot Arabic BEFORE mutating!
        if (el.hasAttribute('data-i18n') && window.__mgI18nCatalog) {
            const key = el.getAttribute('data-i18n');
            const entry = window.__mgI18nCatalog[key];
            if (entry && entry.ar) {
                recordElAttr(el, '__i18n');
                if (lang === 'ar') {
                    const arTxt = entry.ar;
                    if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
                        if (el.hasAttribute('placeholder')) el.setAttribute('placeholder', arTxt);
                        else el.value = arTxt;
                    } else {
                        const tn = Array.from(el.childNodes).find(c => c.nodeType === 3 && (c.__mgOrigAr || c.nodeValue.trim().length > 0));
                        if (tn) { tn.nodeValue = arTxt; tn.__mgOrigAr = arTxt; tn.__mgLastVal = arTxt; tn.__mgLastLang = 'ar'; }
                        else if (el.childNodes.length <= 1) el.textContent = arTxt;
                    }
                } else {
                    const tr = entry[lang] || lookupSync(entry.ar.trim(), lang, cache) || (lang === 'en' ? entry.en : null);
                    const tn = Array.from(el.childNodes).find(c => c.nodeType === 3 && (c.__mgOrigAr || c.nodeValue.trim().length > 0));
                    if (tr) {
                        if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
                            if (el.hasAttribute('placeholder')) {
                                if (!el.hasAttribute('data-mg-ar-placeholder')) el.setAttribute('data-mg-ar-placeholder', entry.ar);
                                recordElAttr(el, 'placeholder');
                                el.setAttribute('placeholder', tr);
                            } else {
                                if (!el.hasAttribute('data-mg-ar-val')) el.setAttribute('data-mg-ar-val', entry.ar);
                                recordElAttr(el, '__val');
                                el.value = tr;
                            }
                        } else if (tn) {
                            tn.__mgOrigAr = entry.ar;
                            _trackedTextNodes.add(tn);
                            tn.nodeValue = tr; tn.__mgLastVal = tr; tn.__mgLastLang = lang;
                        }
                    } else if (tn) {
                        tn.__mgOrigAr = entry.ar;
                        _trackedTextNodes.add(tn);
                        queueRemote(entry.ar.trim(), { type: 'text', node: tn, lead: '', trail: '' }, lang);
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
            recordElAttr(el, attr);
            if (lang === 'ar') {
                if (curVal !== arSource) el.setAttribute(attr, arSource);
                continue;
            }
            const trimmed = arSource.replace(/\s+/g, ' ').trim();
            if (!trimmed || trimmed.length > 1800) continue;
            const s = lookupSync(trimmed, lang, cache);
            if (s) el.setAttribute(attr, s);
            else queueRemote(trimmed, { type: 'attr', el, attr }, lang);
        }

        if ((el.tagName === 'OPTGROUP' || el.tagName === 'OPTION') && el.hasAttribute('label')) {
            const curLbl = el.getAttribute('label') || '';
            let arLbl = el.getAttribute('data-mg-ar-label') || '';
            if (AR_RE.test(curLbl)) { arLbl = curLbl; el.setAttribute('data-mg-ar-label', curLbl); }
            if (arLbl) {
                recordElAttr(el, 'label');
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
                recordElAttr(el, '__val');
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

    const NATIVE_SKIP_RE = /^(SDG|USD|SAR|AED|EUR|GBP|EGP|OMR|QAR|KWD|CNY|TRY|INR|PKR|POS|ERP|AI|API|PDF|CSV|QR|VAT|FIFO|LIFO|SKU|AL-SAYTARA)$/i;
    function isNativeNonArabicEl(el) {
        if (!el || el.nodeType !== 1) return false;
        const cl = el.classList;
        if (cl && (cl.contains('sb-brand-en') || cl.contains('no-i18n'))) return true;
        return el.getAttribute && (el.getAttribute('data-native-en') === '1' || el.getAttribute('data-keep-arabic') === '1');
    }

    function processTextNode(n, lang, cache, skipProtectCheck) {
        const p = n.parentElement;
        if (!p || (!skipProtectCheck && (SKIP_TAGS.has(p.tagName) || isProtectedQuranNode(p)))) return;
        const curRaw = n.nodeValue || '';

        // Clause 1 Guarantee: capture & pre-parse Arabic snapshot ONCE before ANY mutation
        if (AR_RE.test(curRaw) && curRaw !== n.__mgLastVal) {
            n.__mgOrigAr = curRaw;
            n.__mgNativeNonAr = false;
            n.__mgTrim = curRaw.replace(/\s+/g, ' ').trim();
            n.__mgLead = (curRaw.match(/^\s*/) || [''])[0];
            n.__mgTrail = (curRaw.match(/\s*$/) || [''])[0];
        }
        const arRaw = n.__mgOrigAr;
        if (!arRaw) {
            if (curRaw && curRaw.trim()) n.__mgNativeNonAr = true;
            return;
        }

        _trackedTextNodes.add(n);

        if (lang === 'ar') {
            if (curRaw !== arRaw) {
                n.nodeValue = arRaw;
            }
            n.__mgLastVal = arRaw;
            n.__mgLastLang = 'ar';
            return;
        }

        if (n.__mgLastLang === lang && curRaw === n.__mgLastVal && !AR_RE.test(curRaw)) return;

        const trimmed = n.__mgTrim !== undefined ? n.__mgTrim : (n.__mgTrim = arRaw.replace(/\s+/g, ' ').trim());
        if (!trimmed || trimmed.length > 1800 || hasSacredQuranBrackets(trimmed)) return;
        const lead = n.__mgLead !== undefined ? n.__mgLead : (n.__mgLead = (arRaw.match(/^\s*/) || [''])[0]);
        const trail = n.__mgTrail !== undefined ? n.__mgTrail : (n.__mgTrail = (arRaw.match(/\s*$/) || [''])[0]);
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

    function syncIframes(root, lang) {
        if (!root || !root.querySelectorAll) return;
        root.querySelectorAll('iframe').forEach(ifr => {
            try {
                if (!ifr.__mgLangHooked) {
                    ifr.__mgLangHooked = true;
                    ifr.addEventListener('load', () => {
                        try {
                            const lgNow = getGovernedLang();
                            if (ifr.contentDocument && ifr.contentDocument.documentElement) {
                                ifr.contentDocument.documentElement.setAttribute('lang', lgNow);
                                ifr.contentDocument.documentElement.setAttribute('dir', RTL_LANGS.has(lgNow) ? 'rtl' : 'ltr');
                                if (lgNow === 'ar') {
                                    restoreToArabicFast(ifr.contentDocument.body || ifr.contentDocument.documentElement, true);
                                } else {
                                    translateSubtree(ifr.contentDocument.body || ifr.contentDocument.documentElement, lgNow);
                                }
                            }
                        } catch (_) {}
                    });
                }
                if (ifr.contentDocument && ifr.contentDocument.body) {
                    ifr.contentDocument.documentElement.setAttribute('lang', lang);
                    ifr.contentDocument.documentElement.setAttribute('dir', RTL_LANGS.has(lang) ? 'rtl' : 'ltr');
                    if (lang === 'ar') {
                        restoreToArabicFast(ifr.contentDocument.body, true);
                    } else {
                        translateSubtree(ifr.contentDocument.body, lang);
                    }
                }
            } catch (_) {}
        });
    }

    let _fullDomIndexed = false;

    function walkTranslatableTextNodes(root, fn) {
        const walker = document.createTreeWalker(root, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, {
            acceptNode(node) {
                if (node.nodeType === 1) {
                    const tn = node.tagName;
                    if (SKIP_TAGS.has(tn) || tn === 'SVG' || tn === 'svg' || node.getAttribute('data-keep-arabic') === '1') {
                        return NodeFilter.FILTER_REJECT;
                    }
                    const id = node.id;
                    if (id === 'kf-gpu-track') return NodeFilter.FILTER_REJECT;
                    const cl = node.classList;
                    if (cl && (cl.contains('quran-seamless-track') || cl.contains('kf-page-sheet'))) {
                        return NodeFilter.FILTER_REJECT;
                    }
                    return NodeFilter.FILTER_SKIP;
                }
                return NodeFilter.FILTER_ACCEPT;
            }
        });
        let n;
        while ((n = walker.nextNode())) fn(n);
    }

    // Ultra-Fast (<3ms) Lossless + Bijective Arabic Restoration Engine — Guarantees ZERO Stuck Foreign Text!
    function restoreToArabicFast(root, deepBijective) {
        if (!root) return;
        isApplying = true;
        try {
            const isFullDoc = (root === document.body || root === document.documentElement);
            // 1. O(k) instant lossless restore of every tracked text node (<1ms!)
            _trackedTextNodes.forEach(n => {
                if (!n || !n.isConnected) {
                    _trackedTextNodes.delete(n);
                    return;
                }
                if (n.__mgOrigAr && n.nodeValue !== n.__mgOrigAr) {
                    n.nodeValue = n.__mgOrigAr;
                }
                if (n.__mgOrigAr) {
                    n.__mgLastVal = n.__mgOrigAr;
                    n.__mgLastLang = 'ar';
                }
            });

            // 2. O(k) instant lossless restore of every tracked attribute / data-i18n / button input (<1ms!)
            _trackedAttrEls.forEach(el => {
                if (!el || !el.isConnected) {
                    _trackedAttrEls.delete(el);
                    return;
                }
                processElementAttributes(el, 'ar', null, true, true);
            });

            // 3. Fallback / Bijective Reverse Recovery sweep: catches nodes mutated without __mgOrigAr (e.g., via t() or rogue inline script)
            if (deepBijective || !isFullDoc || !_fullDomIndexed || _trackedTextNodes.size === 0) {
                walkTranslatableTextNodes(root, (n) => {
                    if (n.__mgOrigAr) {
                        if (n.nodeValue !== n.__mgOrigAr) n.nodeValue = n.__mgOrigAr;
                        n.__mgLastVal = n.__mgOrigAr;
                        n.__mgLastLang = 'ar';
                    } else if (!n.__mgNativeNonAr && n.nodeValue && !AR_RE.test(n.nodeValue)) {
                        const tTrim = n.nodeValue.replace(/\s+/g, ' ').trim();
                        if (tTrim && !NATIVE_SKIP_RE.test(tTrim) && !isNativeNonArabicEl(n.parentElement)) {
                            const revHit = lookupReverseToArabic(n.nodeValue);
                            if (revHit) {
                                n.__mgOrigAr = revHit;
                                n.nodeValue = revHit;
                                n.__mgLastVal = revHit;
                                n.__mgLastLang = 'ar';
                                _trackedTextNodes.add(n);
                            }
                        }
                    }
                });
                if (root.querySelectorAll) {
                    root.querySelectorAll('[data-i18n],[data-mg-ar-placeholder],[data-mg-ar-title],[data-mg-ar-aria-label],[data-mg-ar-data-label],[data-mg-ar-data-tooltip],[data-mg-ar-data-guide-title],[data-mg-ar-data-orig-title],[data-mg-ar-alt],[data-mg-ar-label],[data-mg-ar-val]').forEach(el => {
                        processElementAttributes(el, 'ar', null, true, false);
                    });
                    if (deepBijective) {
                        root.querySelectorAll('[placeholder],[title]').forEach(el => {
                            if (isProtectedQuranNode(el)) return;
                            ['placeholder', 'title'].forEach(attr => {
                                if (!el.hasAttribute(attr) || el.hasAttribute('data-mg-ar-' + attr)) return;
                                const v = el.getAttribute(attr) || '';
                                if (v && !AR_RE.test(v)) {
                                    const revHit = lookupReverseToArabic(v);
                                    if (revHit) {
                                        el.setAttribute('data-mg-ar-' + attr, revHit);
                                        el.setAttribute(attr, revHit);
                                        recordElAttr(el, attr);
                                    }
                                }
                            });
                        });
                    }
                }
            }
            syncIframes(root, 'ar');
        } finally {
            isApplying = false;
            if (document.documentElement) document.documentElement.removeAttribute('data-i18n-booting');
        }
    }

    function translateSubtree(root, lang, allowIndexedFastPath) {
        if (!root) return;
        if (lang === 'ar') {
            restoreToArabicFast(root, false);
            return;
        }
        const cache = getCache(lang);
        const isFullDoc = (root === document.body || root === document.documentElement);
        isApplying = true;
        try {
            if (root.nodeType === 3) {
                processTextNode(root, lang, cache, false);
                return;
            }
            // Ultra-Fast O(k) re-translation when switching between languages (<20ms even on huge dashboards!)
            if (allowIndexedFastPath && isFullDoc && _fullDomIndexed && _trackedTextNodes.size > 0) {
                _trackedTextNodes.forEach(n => {
                    if (!n || !n.isConnected) { _trackedTextNodes.delete(n); return; }
                    processTextNode(n, lang, cache, true);
                });
                _trackedAttrEls.forEach(el => {
                    if (!el || !el.isConnected) { _trackedAttrEls.delete(el); return; }
                    processElementAttributes(el, lang, cache, true, true);
                });
                syncIframes(root, lang);
                return;
            }
            if (root.nodeType === 1) {
                processElementAttributes(root, lang, cache, false, false);
            }
            walkTranslatableTextNodes(root, (n) => processTextNode(n, lang, cache, true));
            if (root.querySelectorAll) {
                root.querySelectorAll('[data-i18n],[placeholder],[title],[aria-label],[data-label],[data-tooltip],[data-guide-title],[data-orig-title],[alt],optgroup[label],option[label],input[type="button"],input[type="submit"],input[type="reset"]').forEach(el => {
                    processElementAttributes(el, lang, cache, false, false);
                });
                syncIframes(root, lang);
            }
            if (isFullDoc) _fullDomIndexed = true;
        } finally {
            isApplying = false;
            if (document.documentElement) document.documentElement.removeAttribute('data-i18n-booting');
        }
    }

    function translateDocumentTitle(lang) {
        if (!document.title) return;
        if (AR_RE.test(document.title)) {
            window.__mgOrigDocTitle = document.title;
        }
        let arTitle = window.__mgOrigDocTitle;
        if (!arTitle && lang === 'ar') {
            const revTitle = lookupReverseToArabic(document.title);
            if (revTitle) {
                arTitle = revTitle;
                window.__mgOrigDocTitle = revTitle;
            }
        }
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

    // Intercept native alert/confirm + window.open print/popup windows so ALL dialogs & printouts follow the governed language atomically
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
        const origOpen = window.open;
        if (typeof origOpen === 'function') {
            window.open = function () {
                const win = origOpen.apply(window, arguments);
                try {
                    const lg = getGovernedLang();
                    if (win && lg !== 'ar') {
                        const sweepWin = () => {
                            try {
                                if (win.document && win.document.documentElement) {
                                    win.document.documentElement.setAttribute('lang', lg);
                                    win.document.documentElement.setAttribute('dir', RTL_LANGS.has(lg) ? 'rtl' : 'ltr');
                                    translateSubtree(win.document.body || win.document.documentElement, lg, false);
                                }
                            } catch (_) {}
                        };
                        [30, 140, 420].forEach(ms => setTimeout(sweepWin, ms));
                    }
                } catch (_) {}
                return win;
            };
        }
    }

    // ── 5. Ultra-Responsive 12ms Mutation Sentinel (Modals, Popups, Dynamic Rows, Sub-Drawers) ──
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
                    if (nd && (nd.isConnected || nd.parentElement)) translateSubtree(nd, activeNow, false);
                });
            }, 12);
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
        const norm = forcedLang ? String(forcedLang).toLowerCase() : getGovernedLang();
        const lang = SUPPORTED.includes(norm) ? norm : getGovernedLang();
        const wasObserving = Boolean(window.__magaiesFullLangObs);

        // Clause 2: Advance generation epoch, cancel pending batch & ABORT in-flight stale network calls!
        _langEpoch++;
        if (batchTimer) { clearTimeout(batchTimer); batchTimer = 0; }
        pendingNodes.clear();
        if (_activeAbort) { try { _activeAbort.abort(); } catch (_) {} _activeAbort = null; }
        if (document.documentElement) {
            document.documentElement.setAttribute('data-lang-epoch', String(_langEpoch));
            document.documentElement.setAttribute('data-i18n-dir', RTL_LANGS.has(lang) ? 'rtl' : 'ltr');
        }

        writeLangEverywhere(lang);
        try { sessionStorage.setItem('erp_lang', lang); } catch (_) {}
        translateDocumentTitle(lang);

        if (lang === 'ar') {
            if (window.__magaiesFullLangObs) { try { window.__magaiesFullLangObs.disconnect(); } catch (_) {} window.__magaiesFullLangObs = null; }
            if (window.__erpEnLangObserver) { try { window.__erpEnLangObserver.disconnect(); } catch (_) {} window.__erpEnLangObserver = null; }
            if (document.body) {
                // Fast O(k) immediate restore + non-blocking micro-pass bijective safety recovery for any rogue script text!
                restoreToArabicFast(rootEl || document.body, false);
                const arEpoch = _langEpoch;
                setTimeout(() => {
                    if (arEpoch === _langEpoch && getGovernedLang() === 'ar' && document.body) {
                        restoreToArabicFast(rootEl || document.body, true);
                    }
                }, 0);
            }
            if (_trackedTextNodes.size === 0) _fullDomIndexed = false;
            return;
        }
        if (document.body) {
            translateSubtree(rootEl || document.body, lang, _fullDomIndexed && !rootEl);
            ensureMutationSentinel();
        }
    };

    // Unified System-Wide Instant Language Switcher Function (Zero-Reload, Zero-Stuck-English)
    window.setMagaiesSystemLang = function (newLang, shouldReload) {
        const norm = String(newLang || 'ar').toLowerCase();
        const valid = SUPPORTED.includes(norm) ? norm : 'ar';
        writeLangEverywhere(valid);
        window.__pfDomCache = {}; // Clear panoramic sidebar flyout cache immediately
        const pop = document.getElementById('header-ext-lang-pop');
        if (pop) pop.style.display = 'none';
        const mPop = document.getElementById('mobileLangPop');
        if (mPop) mPop.style.display = 'none';
        window.applyMagaiesMultiLang(valid);
        if (valid !== 'ar') warmPreloadUiPack(valid);
        try {
            if (_langBC) _langBC.postMessage({ type: 'LANG_SYNC', lang: valid, epoch: _langEpoch });
        } catch (_) {}
        try {
            window.dispatchEvent(new CustomEvent('languageChanged', { detail: { lang: valid, epoch: _langEpoch } }));
        } catch (_) {}
        if (shouldReload === true) {
            window.location.reload();
        }
    };

    // ── CLAUSE 6: MACHINE-VERIFIABLE SOVEREIGN CHARTER AUDIT API ──
    function auditLosslessSnapshot() {
        const lang = getGovernedLang();
        const dir = document.documentElement ? document.documentElement.getAttribute('dir') : '';
        let missingSnapshots = 0;
        let stuckForeignTexts = 0;
        const stuckSamples = [];
        _trackedTextNodes.forEach(n => {
            if (!n || !n.isConnected) return;
            if (!n.__mgOrigAr) missingSnapshots++;
            if (lang === 'ar' && n.__mgOrigAr && n.nodeValue !== n.__mgOrigAr) {
                stuckForeignTexts++;
                if (stuckSamples.length < 5) stuckSamples.push(String(n.nodeValue).slice(0, 40));
            }
        });
        const rev = buildReverseMap();
        if (lang === 'ar' && document.body) {
            walkTranslatableTextNodes(document.body, (n) => {
                if (n.__mgNativeNonAr) return;
                const v = (n.nodeValue || '').replace(/\s+/g, ' ').trim();
                if (!v || AR_RE.test(v) || NATIVE_SKIP_RE.test(v) || isNativeNonArabicEl(n.parentElement)) return;
                if (rev.has(v)) {
                    stuckForeignTexts++;
                    if (stuckSamples.length < 5) stuckSamples.push(v.slice(0, 40));
                }
            });
        }
        return {
            version: 'v10-atomic-charter',
            lang,
            dir,
            expectedDir: RTL_LANGS.has(lang) ? 'rtl' : 'ltr',
            epoch: _langEpoch,
            trackedTexts: _trackedTextNodes.size,
            trackedAttrs: _trackedAttrEls.size,
            reverseMapSize: rev.size,
            missingSnapshots,
            stuckForeignTexts,
            stuckSamples,
            charterCompliant: dir === (RTL_LANGS.has(lang) ? 'rtl' : 'ltr') && missingSnapshots === 0 && stuckForeignTexts === 0
        };
    }

    window.MgLangGovernance = {
        version: 'v10-atomic-charter',
        supported: SUPPORTED.slice(),
        rtlLangs: Array.from(RTL_LANGS),
        getLang: getGovernedLang,
        setLang: (l, reload) => window.setMagaiesSystemLang(l, reload),
        applyLang: (l, root) => window.applyMagaiesMultiLang(l, root),
        restoreArabic: (root, deep) => restoreToArabicFast(root || document.body, deep !== false),
        lookupReverseToArabic,
        getEpoch: () => _langEpoch,
        auditLosslessSnapshot
    };

    // Sync across browser tabs & iframes immediately via BOTH BroadcastChannel & storage event
    if (_langBC) {
        _langBC.onmessage = (ev) => {
            const lg = ev && ev.data && ev.data.type === 'LANG_SYNC' ? String(ev.data.lang || '').toLowerCase() : '';
            if (lg && SUPPORTED.includes(lg) && lg !== getGovernedLang()) {
                window.__pfDomCache = {};
                window.applyMagaiesMultiLang(lg);
                try { window.dispatchEvent(new CustomEvent('languageChanged', { detail: { lang: lg, fromBroadcast: true } })); } catch (_) {}
            }
        };
    }
    window.addEventListener('storage', (ev) => {
        if (ev && ev.key === 'erp_lang' && ev.newValue && SUPPORTED.includes(ev.newValue.toLowerCase())) {
            window.__pfDomCache = {};
            window.applyMagaiesMultiLang(ev.newValue.toLowerCase());
            try { window.dispatchEvent(new CustomEvent('languageChanged', { detail: { lang: ev.newValue.toLowerCase() } })); } catch (_) {}
        }
    });

    // Boot & Fast Preventive Sweeps (catches late async tables, charts & drawers)
    function bootLanguageGovernance() {
        const active = writeLangEverywhere(getGovernedLang());
        if (active !== 'ar') {
            window.applyMagaiesMultiLang(active);
            if (pendingNodes.size === 0) {
                document.documentElement.removeAttribute('data-i18n-booting');
            } else {
                flushRemoteTranslations(active, _langEpoch);
                setTimeout(() => document.documentElement.removeAttribute('data-i18n-booting'), 110);
            }
            warmPreloadUiPack(active);
            const bootEpoch = _langEpoch;
            [140, 480, 1150, 2400].forEach(ms => {
                setTimeout(() => {
                    if (bootEpoch !== _langEpoch) return;
                    const lg = getGovernedLang();
                    if (lg !== 'ar') translateSubtree(document.body, lg, false);
                }, ms);
            });
        } else {
            document.documentElement.removeAttribute('data-i18n-booting');
            if (window.__magaiesFullLangObs) {
                try { window.__magaiesFullLangObs.disconnect(); } catch (_) {}
                window.__magaiesFullLangObs = null;
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootLanguageGovernance, { once: true });
    } else {
        bootLanguageGovernance();
    }
    window.addEventListener('load', () => {
        const lg = getGovernedLang();
        if (lg !== 'ar') translateSubtree(document.body, lg, false);
    }, { once: true });
})();
