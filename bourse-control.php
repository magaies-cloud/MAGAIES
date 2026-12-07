<?php
$page_title = 'بورصة السيطرة — التحكم والدستور الشامل';
$header_theme_class = 'header-theme-reports';
require_once __DIR__ . '/db_bridge.php';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>🏛️ بورصة السيطرة الذكية | التحكم والدستور الشامل</title>
  <link rel="stylesheet" href="css/local-fonts.css?v=2027">
  <link rel="stylesheet" href="css/design-system.css">
  <link rel="stylesheet" href="css/theme.css">
  <link rel="stylesheet" href="css/components.css?v=20260723_v14">
  <link rel="stylesheet" href="css/all.min.css">
  <script defer src="js/modern-alerts.js?v=2026_modern_alerts"></script>
</head>
<body class="no-page-transition">
<?php include __DIR__ . '/includes/header.php'; ?>
<style>
.bc-wrap{max-width:1360px;margin:14px 76px 40px 16px;padding:0 12px;direction:rtl;font-family:'Cairo','Tajawal',sans-serif;box-sizing:border-box;}
@media(max-width:768px){.bc-wrap{margin:10px 8px 40px 8px;padding:0 6px;}}
.bc-hero{background:linear-gradient(135deg,#0f172a 0%,#152342 55%,#0c4a6e 100%);border:2.5px solid #38bdf8;border-radius:18px;padding:18px 22px;color:#ffffff;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;box-shadow:0 10px 28px rgba(0,0,0,.35);}
.bc-hero-sub{font-size:.92rem;color:#bae6fd;font-weight:800;margin-top:4px;}
.bc-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:16px 0;}
.bc-tab{padding:10px 18px;border-radius:12px;border:2px solid #334155;background:#152342;color:#ffffff;font-weight:900;font-size:.95rem;cursor:pointer;transition:.15s;}
.bc-tab.active{background:linear-gradient(135deg,#0284c7,#0369a1);border-color:#38bdf8;color:#ffffff;box-shadow:0 4px 14px rgba(2,132,199,.42);}
.bc-pane{display:none;} .bc-pane.active{display:block;}
.bc-card{background:#111c33;border:2px solid #334155;border-radius:16px;padding:18px;margin-bottom:16px;color:#ffffff;}
.bc-grid2{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;}
.bc-switch-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;margin:12px 0;padding:14px;border-radius:14px;background:#0b1120;border:2px solid #38bdf8;}
.bc-switch-lbl{display:flex;align-items:center;gap:10px;padding:12px 14px;border-radius:12px;background:#152342;border:2px solid #475569;color:#ffffff;font-weight:900;font-size:.98rem;cursor:pointer;transition:.15s;}
.bc-switch-lbl:hover{border-color:#38bdf8;}
.bc-inp{width:100%;padding:10px 12px;border-radius:10px;border:2px solid #475569;background:#0b1120;color:#ffffff;font-weight:800;font-size:.95rem;}
.bc-btn{padding:9px 16px;border-radius:10px;border:none;font-weight:900;cursor:pointer;font-size:.9rem;display:inline-flex;align-items:center;gap:6px;}
.bc-btn-pri{background:#0284c7;color:#fff;} .bc-btn-grn{background:#059669;color:#fff;} .bc-btn-red{background:#e11d48;color:#fff;} .bc-btn-amb{background:#d97706;color:#fff;}
.bc-list-item{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;border:1.8px solid #334155;background:#0b1120;color:#ffffff;margin-bottom:8px;}
.bc-doc-sec{border-right:4px solid #38bdf8;padding:12px 16px;border-radius:10px;background:#0b1120;color:#ffffff;margin-bottom:12px;}
.bc-doc-sec h4{margin:0 0 8px;color:#38bdf8;font-weight:900;font-size:1.06rem;}
.bc-doc-sec ul{margin:0;padding-right:20px;line-height:1.9;font-weight:700;}
.bc-preview{background:#0b1120;border:2px solid #fbbf24;border-radius:10px;padding:10px 14px;font-weight:900;font-size:.95rem;display:flex;flex-wrap:wrap;gap:14px;align-items:center;color:#fde047;}
/* ULTRA HIGH-CONTRAST LIGHT THEME (دستور المشتريات 2027: خلفية فاتحة ناصعة + خط أسود داكن 900) */
html:not(.dark) body,html:not(.dark) .bc-wrap{color:#120500 !important;}
html:not(.dark) .bc-hero{background:linear-gradient(135deg,#ffffff 0%,#f1f5f9 100%) !important;border:2.5px solid #0284c7 !important;color:#120500 !important;box-shadow:0 6px 20px rgba(15,23,42,.1) !important;}
html:not(.dark) .bc-hero h1{color:#0f172a !important;}
html:not(.dark) .bc-hero-sub{color:#1e3a8a !important;}
html:not(.dark) .bc-tab{background:#ffffff !important;color:#120500 !important;border:2px solid #94a3b8 !important;}
html:not(.dark) .bc-tab.active{background:linear-gradient(135deg,#0369a1,#0284c7) !important;color:#ffffff !important;border-color:#0369a1 !important;}
html:not(.dark) .bc-card{background:#ffffff !important;color:#120500 !important;border:2px solid #94a3b8 !important;box-shadow:0 4px 14px rgba(15,23,42,.06) !important;}
html:not(.dark) .bc-switch-grid{background:#f1f5f9 !important;border:2px solid #0284c7 !important;}
html:not(.dark) .bc-switch-lbl{background:#ffffff !important;color:#120500 !important;border:2px solid #64748b !important;}
html:not(.dark) .bc-inp{background:#ffffff !important;color:#120500 !important;border:2px solid #64748b !important;}
html:not(.dark) .bc-list-item{background:#f8fafc !important;color:#120500 !important;border:1.8px solid #94a3b8 !important;}
html:not(.dark) .bc-doc-sec{background:#f8fafc !important;color:#120500 !important;border-right-color:#0369a1 !important;}
html:not(.dark) .bc-doc-sec h4{color:#0369a1 !important;}
html:not(.dark) .bc-preview{background:#ffffff !important;color:#120500 !important;border:2.2px solid #0369a1 !important;}
html:not(.dark) #bc-hist-forecast,html:not(.dark) #bc-hist-chart{background:#ffffff !important;color:#120500 !important;border-color:#64748b !important;}
html:not(.dark) #bc-mode-badge{background:#065f46 !important;color:#ffffff !important;}
</style>

<div class="bc-wrap">
  <div class="bc-hero">
    <div>
      <h1 style="margin:0;font-size:1.45rem;font-weight:900;">🏛️ بورصة السيطرة الذكية — مركز التحكم والدستور الشامل</h1>
      <div class="bc-hero-sub">إدارة البورصة العالمية والمصرية والمحلية + البورصة الداخلية للمنشأة بواتساب مستقل + الشرح الكامل من الألف إلى الياء</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <span id="bc-mode-badge" style="padding:6px 14px;border-radius:999px;background:#065f46;border:1.5px solid #34d399;font-weight:900;font-size:.88rem;">جاري التحميل...</span>
      <button type="button" class="bc-btn bc-btn-amb" onclick="bcRefreshAll()">🔄 تحديث فوري</button>
    </div>
  </div>

  <div class="bc-tabs">
    <button type="button" class="bc-tab active" onclick="bcSwitchTab('control',this)">🎛️ التحكم وخيارات الإظهار</button>
    <button type="button" class="bc-tab" onclick="bcSwitchTab('internal',this)">🏢 البورصة الداخلية الخاصة</button>
    <button type="button" class="bc-tab" onclick="bcSwitchTab('external',this)">🌐 البورصة العامة (الخارجية)</button>
    <button type="button" class="bc-tab" onclick="bcSwitchTab('ai',this);bcLoadRadar()">🤖 الذكاء الاصطناعي والأتمتة العالمية</button>
    <button type="button" class="bc-tab" onclick="bcSwitchTab('escrow',this);bcLoadEscrows()">🛡️ الضمان المالي (Escrow) والثقة</button>
    <button type="button" class="bc-tab" onclick="bcSwitchTab('auctions',this);bcLoadAuctions()">⚡ المزادات السرية والتجميع الجماعي</button>
    <button type="button" class="bc-tab" onclick="bcSwitchTab('constitution',this)">📖 دستور وشرح البورصة (من الألف إلى الياء)</button>
    <button type="button" class="bc-tab" onclick="bcSwitchTab('archive',this); if(window.loadArchiveCenter) window.loadArchiveCenter('bc-archive-mount','tenant');">🗄️ الأرشيف</button>
  </div>

  <!-- TAB 1: CONTROL & VISIBILITY -->
  <div id="bc-pane-control" class="bc-pane active">
    <div class="bc-card">
      <h3 style="margin:0 0 6px;font-weight:900;font-size:1.1rem;">🎚️ تحكم فوري بعلامة الصح ☑ (فتح / قفل كل طبقة باستقلال تام)</h3>
      <p style="margin:0 0 10px;font-weight:800;font-size:.9rem;">فعّل بعلامة الصح ☑ ما تريد ظهوره في شريط البورصة فوراً، وأزل علامة الصح لإخفائه (إزالة العلامات الثلاث توقف الشريط بالكامل).</p>
      <div class="bc-switch-grid">
        <label class="bc-switch-lbl" style="border-color:#10b981;">
          <input type="checkbox" id="bc-show-global" checked onchange="bcSyncSwitchesAndSave()" style="width:21px;height:21px;accent-color:#10b981;">
          <span>🌍 إظهار البورصة العالمية والمصرية لمواد البناء</span>
        </label>
        <label class="bc-switch-lbl" style="border-color:#0284c7;">
          <input type="checkbox" id="bc-show-local" checked onchange="bcSyncSwitchesAndSave()" style="width:21px;height:21px;accent-color:#0284c7;">
          <span>🌐 إظهار البورصة المحلية (السوق العام)</span>
        </label>
        <label class="bc-switch-lbl" style="border-color:#d97706;">
          <input type="checkbox" id="bc-show-internal" checked onchange="bcSyncSwitchesAndSave()" style="width:21px;height:21px;accent-color:#d97706;">
          <span>🔔 إظهار التنويهات والتنبيهات الداخلية للمنشأة</span>
        </label>
      </div>
      <div style="margin-top:12px;padding:10px 12px;border-radius:12px;background:rgba(16,185,129,.08);border:1.5px solid rgba(16,185,129,.35);">
        <div style="font-weight:900;font-size:.9rem;margin-bottom:7px;">🌐 اختيار البورصات والأسواق المعروضة (عالمية / مصرية / إقليمية / الجميع):</div>
        <div id="bc-markets-grid" style="display:flex;flex-wrap:wrap;gap:7px;"></div>
      </div>

      <div class="bc-grid2" style="margin-top:14px;">
        <div>
          <label style="display:block;font-weight:900;margin-bottom:6px;">🎨 لون خط البورصة الداخلية (لتمييزها داخل الشريط الموحد)</label>
          <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <input type="color" id="bc-int-color" value="#38bdf8" style="width:52px;height:40px;border:none;border-radius:8px;cursor:pointer;" oninput="bcUpdatePreview()">
            <button type="button" class="bc-btn" style="background:#38bdf8;color:#0f172a;" onclick="bcPickColor('#38bdf8')">سماوي</button>
            <button type="button" class="bc-btn" style="background:#f472b6;color:#0f172a;" onclick="bcPickColor('#f472b6')">وردي</button>
            <button type="button" class="bc-btn" style="background:#c084fc;color:#0f172a;" onclick="bcPickColor('#c084fc')">بنفسجي</button>
            <button type="button" class="bc-btn" style="background:#ffffff;color:#0f172a;border:1px solid #94a3b8;" onclick="bcPickColor('#ffffff')">أبيض ناصع</button>
          </div>
        </div>
        <div>
          <label style="display:block;font-weight:900;margin-bottom:6px;">📍 إعدادات عرض وسرعة الشريط الفورية</label>
          <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
            <button type="button" class="bc-btn bc-btn-pri" onclick="bcToggleDock()">📍 تبديل الموقع (أعلى / أسفل)</button>
            <button type="button" class="bc-btn bc-btn-grn" onclick="bcSaveCfg()">💾 حفظ الإعدادات وتطبيقها الآن</button>
          </div>
          <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;padding:8px 10px;border-radius:10px;background:rgba(15,23,42,.12);border:1.4px solid rgba(56,189,248,.4);">
            <span style="font-weight:900;font-size:.84rem;">🐢 سرعة الشريط:</span>
            <input type="range" id="bc-ticker-speed" min="18" max="140" value="48" oninput="bcSetSpeed(this.value)" style="flex:1;min-width:110px;accent-color:#10b981;cursor:pointer;">
            <span id="bc-ticker-speed-val" style="font-weight:900;font-size:.84rem;min-width:52px;">48 px/s</span>
            <button type="button" class="bc-btn" style="padding:4px 9px;font-size:.78rem;background:#059669;color:#fff;" onclick="bcSetSpeed(30)">🐢 هادئ</button>
            <button type="button" class="bc-btn" style="padding:4px 9px;font-size:.78rem;background:#0284c7;color:#fff;" onclick="bcSetSpeed(48)">⚖️ مريح</button>
            <button type="button" class="bc-btn" style="padding:4px 9px;font-size:.78rem;background:#d97706;color:#fff;" onclick="bcSetSpeed(85)">🐇 سريع</button>
          </div>
        </div>
      </div>

      <div style="margin-top:16px;padding-top:14px;border-top:2px dashed rgba(148,163,184,.3);">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:8px;">
          <div>
            <h4 style="margin:0;font-weight:900;font-size:1.05rem;">🎯 الحوكمة العالمية وفصل الأصناف والقطاعات (محلياً وعالمياً)</h4>
            <div style="font-size:.86rem;opacity:.85;font-weight:700;">اختر مجال نشاطك بدقة (حديد تسليح، أسمنت، ألومنيوم، سيارات، إلخ) لحصر البورصة المحلية والعالمية معاً في مجالك فقط ومنع أي تداخل.</div>
          </div>
        </div>
        <div style="position:relative;margin-bottom:10px;">
          <button type="button" id="bc-sector-dd-btn" onclick="bcToggleSectorDd()" class="bc-inp" style="width:100%;display:flex;justify-content:space-between;align-items:center;gap:8px;cursor:pointer;text-align:right;font-weight:900;padding:11px 14px;border:2px solid #0284c7;border-radius:12px;box-shadow:0 4px 12px rgba(2,132,199,.15);">
            <span id="bc-sector-dd-summary">🏗️ اختر أصناف وقطاعات الحوكمة (مواد البناء وغيرها)...</span>
            <span id="bc-sector-dd-arrow" style="font-size:1rem;color:#0284c7;">▼</span>
          </button>
          <div id="bc-sector-dd-panel" style="display:none;margin-top:8px;padding:14px;border-radius:14px;background:linear-gradient(160deg,#0f172a,#1e293b);border:2px solid #38bdf8;box-shadow:0 16px 36px rgba(2,6,23,.45);color:#fff;">
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;align-items:center;padding-bottom:10px;border-bottom:1px solid rgba(148,163,184,.25);">
              <input type="text" id="bc-sector-search" class="bc-inp" style="flex:1;min-width:190px;padding:7px 11px;font-size:.86rem;background:#0b1120;color:#fff;border-color:#475569;" placeholder="🔍 ابحث داخل القائمة (حديد، كانات، عوازل، خرسانة، تكييف، صهاريج، مارسيليا...)" oninput="bcRenderSectorPills()">
              <button type="button" class="bc-btn bc-btn-grn" style="padding:7px 13px;font-size:.83rem;" onclick="bcToggleSector('BUILDING_ALL')">🏗️ كل ما يخص مواد البناء (21)</button>
              <button type="button" class="bc-btn bc-btn-pri" style="padding:7px 13px;font-size:.83rem;" onclick="bcToggleSector('ALL')">🌐 الجميع</button>
              <button type="button" class="bc-btn" style="padding:7px 11px;font-size:.83rem;background:#475569;color:#fff;" onclick="bcToggleSectorDd()">✕ إغلاق</button>
            </div>
            <div id="bc-sectors-grid" style="max-height:360px;overflow-y:auto;padding-left:4px;"></div>
          </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:10px;">
          <input type="text" id="bc-custom-sector" class="bc-inp" style="flex:1;min-width:240px;" placeholder="🔎 كلمة بحث/تخصيص إضافية (اختياري): مثال ماكينات لحام، زجاج سيكوريت، صهاريج فايبر">
          <button type="button" class="bc-btn bc-btn-pri" onclick="bcSaveCfg()">🎯 تطبيق الكلمة المخصصة</button>
        </div>
        <div style="font-weight:900;font-size:.85rem;margin-bottom:6px;opacity:.9;">📊 معاينة نتائج المؤشرات الحية حسب البورصات والأصناف المختارة أعلاه:</div>
        <div id="bc-global-live-strip" style="display:flex;flex-wrap:wrap;gap:8px;"></div>
      </div>

      <div style="margin-top:14px;">
        <div style="font-weight:900;font-size:.86rem;margin-bottom:6px;">👁️ معاينة التمييز اللوني داخل الشريط الموحد:</div>
        <div class="bc-preview">
          <span><span style="color:#4ade80;">🟢 عرض (عام):</span> 50 طن سيخ 4 لينية تسليم المصنع</span>
          <span style="color:#fb923c;">❖</span>
          <span id="bc-prev-int" style="color:#38bdf8;"><span style="background:#0284c7;color:#fff;padding:1px 7px;border-radius:6px;font-size:.8rem;margin-left:4px;">🏢 داخلي</span> تعليمات الإدارة: اعتماد سعر الدولار اليومي وتحديث خصومات الجملة</span>
          <span style="color:#fb923c;">❖</span>
          <span><span style="color:#fb923c;">🟠 طلب (عام):</span> مطلوب 200 شوال أسمنت عطبرة</span>
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 2: INTERNAL PRIVATE BOURSE -->
  <div id="bc-pane-internal" class="bc-pane">
    <div class="bc-grid2">
      <div class="bc-card">
        <h3 style="margin:0 0 8px;font-weight:900;">📱 واتساب مخصص ومستقل للبورصة الداخلية</h3>
        <p style="margin:0 0 10px;font-size:.88rem;font-weight:700;opacity:.88;">هذا الواتساب <b>مستقل تماماً</b> عن واتساب المنشأة الرئيسي (الخاص بإشعارات العملاء وكشوف الحسابات). أي تعليمات أو أسعار يرسلها المدير على هذا الواتساب تنشر <b>فوراً ومباشرة</b> في البورصة الداخلية لمنشأتك فقط.</p>
        <div style="display:flex;gap:8px;align-items:center;margin-bottom:10px;flex-wrap:wrap;">
          <span id="bc-wa-status" style="padding:6px 12px;border-radius:8px;background:#334155;color:#fff;font-weight:900;font-size:.85rem;">جاري فحص حالة الجلسة...</span>
          <button type="button" class="bc-btn bc-btn-grn" onclick="bcWaAction('generate_qr')">📷 ربط / توليد QR</button>
          <button type="button" class="bc-btn bc-btn-pri" onclick="bcWaAction('status')">🔄 فحص</button>
          <button type="button" class="bc-btn bc-btn-red" onclick="bcWaAction('logout')">🔌 فصل</button>
        </div>
        <div id="bc-wa-qr-box" style="display:none;text-align:center;padding:12px;background:#fff;border-radius:12px;margin-bottom:10px;">
          <img id="bc-wa-qr-img" src="" alt="QR" style="width:210px;height:210px;margin:auto;">
          <div style="color:#0f172a;font-weight:900;font-size:.85rem;margin-top:6px;">امسح الكود من رقم الواتساب المخصص للبورصة الداخلية فقط</div>
        </div>
        <label style="display:block;font-weight:900;margin-bottom:6px;font-size:.9rem;color:#38bdf8;">🔐 أرقام الإدارة المصرح لها حصراً بالنشر في البورصة الداخلية (حتى 6 أرقام — يُمنع أي رقم آخر):</label>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:6px;margin-bottom:8px;">
          <input type="text" id="bc-int-auth-1" dir="ltr" class="bc-inp" placeholder="📲 رقم 1 (المدير) 249...">
          <input type="text" id="bc-int-auth-2" dir="ltr" class="bc-inp" placeholder="📲 رقم 2 249...">
          <input type="text" id="bc-int-auth-3" dir="ltr" class="bc-inp" placeholder="📲 رقم 3 249...">
          <input type="text" id="bc-int-auth-4" dir="ltr" class="bc-inp" placeholder="📲 رقم 4 249...">
          <input type="text" id="bc-int-auth-5" dir="ltr" class="bc-inp" placeholder="📲 رقم 5 249...">
          <input type="text" id="bc-int-auth-6" dir="ltr" class="bc-inp" placeholder="📲 رقم 6 249...">
        </div>
        <div style="margin-top:6px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
          <button type="button" class="bc-btn bc-btn-pri" onclick="bcSaveCfg()">💾 حفظ الـ 6 أرقام المصرح لها</button>
          <span style="font-size:.78rem;opacity:.85;font-weight:700;">عند تعبئة أي رقم، يُقفل النشر عبر واتساب الداخلية حصراً على هذه الأرقام فقط.</span>
        </div>
      </div>

      <div class="bc-card">
        <h3 style="margin:0 0 8px;font-weight:900;">📢 إرسال نشرة / تنبيه / تعميم فوري للموظفين (البورصة الداخلية)</h3>
        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px;">
          <button type="button" class="bc-btn bc-btn-amb" style="padding:5px 9px;font-size:.78rem;" onclick="document.getElementById('bc-int-text').value='🗓️ تنويه إداري: يوم الخميس القادم إجازة رسمية للمنشأة ويُستأنف العمل صباح السبت.'">🗓️ إجازة/عطلة</button>
          <button type="button" class="bc-btn bc-btn-pri" style="padding:5px 9px;font-size:.78rem;" onclick="document.getElementById('bc-int-text').value='⏰ تنبيه مواعيد الدوام: يبدأ الدوام الصيفي من الساعة 8:00 صباحاً حتى 4:00 عصراً.'">⏰ مواعيد الدوام</button>
          <button type="button" class="bc-btn bc-btn-grn" style="padding:5px 9px;font-size:.78rem;" onclick="document.getElementById('bc-int-text').value='💵 اعتماد سعر الدولار اليومي في المنشأة: — ج.س (يسري على كافة الفروع فوراً).'">💵 سعر الدولار</button>
        </div>
        <textarea id="bc-int-text" rows="3" class="bc-inp" placeholder="اكتب نشرة للموظفين، إجازة/عطلة، مواعيد الدوام، سعر الدولار اليومي، أو توجيه للفروع... يظهر فوراً في الشريط"></textarea>
        <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;">
          <button type="button" class="bc-btn bc-btn-grn" onclick="bcPostInternal()">🚀 نشر فوري في التنويهات والبورصة الداخلية</button>
          <button type="button" class="bc-btn bc-btn-red" onclick="bcDeleteInternal('all')">🧹 تفريغ كل الداخلية</button>
        </div>

      <div style="margin-top:14px;">
          <div style="font-weight:900;margin-bottom:8px;">📋 التعاميم والتنويهات النشطة حالياً في البورصة الداخلية:</div>
          <div id="bc-int-list"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- TAB 3: EXTERNAL PUBLIC BOURSE -->
  <div id="bc-pane-external" class="bc-pane">
    <div class="bc-card">
      <h3 style="margin:0 0 10px;font-weight:900;">🌐 نشر سريع في البورصة العامة (السوق الخارجي)</h3>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
        <select id="bc-ext-type" class="bc-inp" style="width:auto;min-width:140px;"><option value="offer">🟢 عرض بيع</option><option value="order">🟠 طلب شراء</option></select>
        <select id="bc-ext-privacy" class="bc-inp" style="width:auto;min-width:170px;"><option value="public">🌐 معلن (باسم ورقم)</option><option value="masked">🔒 سري بكود</option></select>
        <select id="bc-ext-ttl" class="bc-inp" style="width:auto;min-width:140px;"><option value="0">⏱️ صلاحية مفتوحة</option><option value="4">⏱️ ينتهي بعد 4 ساعات</option><option value="12">⏱️ ينتهي بعد 12 ساعة</option><option value="24">⏱️ ينتهي بعد 24 ساعة</option></select>
        <input type="number" step="0.01" id="bc-ext-usd" class="bc-inp" style="width:145px;" placeholder="💵 بالدولار (اختياري)">
        <input type="text" id="bc-ext-text" class="bc-inp" style="flex:1;min-width:220px;" placeholder="مثال: متوفر 30 طن سيخ 4 لينية بسعر مميز تسليم الخرطوم">
        <button type="button" class="bc-btn bc-btn-grn" onclick="bcPostExternal()">📤 إرسال للبورصة العامة</button>
      </div>
      <div style="font-weight:900;margin:12px 0 8px;">📊 العروض والطلبات الحية في البورصة العامة:</div>
      <div id="bc-ext-list"></div>
    </div>
  </div>

  <!-- TAB 4: AI & WORLD-CLASS AUTOMATION -->
  <div id="bc-pane-ai" class="bc-pane">
    <div class="bc-card">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
        <div>
          <h3 style="margin:0;font-weight:900;font-size:1.15rem;">🤖 محرك الذكاء الاصطناعي الفائق والأتمتة العالمية (Gemini AI + Auto-Matching)</h3>
          <div style="font-size:.86rem;opacity:.85;font-weight:700;">ربط مباشر مع محرك الذكاء الاصطناعي المركزي لتحليل الأسعار، مطابقة العروض والطلبات تلقائياً، وتشغيل 6 محركات أتمتة ذاتية.</div>
        </div>
        <button type="button" class="bc-btn bc-btn-pri" onclick="bcLoadRadar()">🔄 تحديث الرادار الذكي</button>
      </div>
      <div id="bc-auto-badges" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:8px;margin-bottom:14px;">
        <div class="bc-list-item" style="margin:0;border-color:#10b981;"><span>🧠 تصنيف السعر/بدون سعر</span><b style="color:#10b981;">نشط تلقائياً</b></div>
        <div class="bc-list-item" style="margin:0;border-color:#38bdf8;"><span>📸 الذكاء البصري للصور</span><b style="color:#38bdf8;">نشط تلقائياً</b></div>
        <div class="bc-list-item" style="margin:0;border-color:#a78bfa;"><span>🎯 فرز القطاعات الستة</span><b style="color:#a78bfa;">نشط تلقائياً</b></div>
        <div class="bc-list-item" style="margin:0;border-color:#f59e0b;"><span>🤝 مطابقة العرض والطلب</span><b style="color:#f59e0b;">نشط تلقائياً</b></div>
        <div class="bc-list-item" style="margin:0;border-color:#ec4899;"><span>🏢 بث البورصة الداخلية</span><b style="color:#ec4899;">فوري 100%</b></div>
        <div class="bc-list-item" style="margin:0;border-color:#f43f5e;"><span>🛡️ حظر آلي (3 بلاغات)</span><b style="color:#f43f5e;">نشط تلقائياً</b></div>
      </div>

      <div class="bc-grid2">
        <div style="padding:12px;border-radius:12px;border:1.5px solid rgba(244,63,94,.45);background:rgba(136,19,55,.16);grid-column:1/-1;">
          <h4 style="margin:0 0 8px;font-weight:900;color:#fda4af;">🛡️ رادار الذكاء الاصطناعي الوقائي والتنبؤ بالمخاطر والحوكمة الوقائية</h4>
          <div id="bc-radar-risks" style="font-size:.88rem;font-weight:700;">جاري فحص المخاطر السعرية والتشغيلية...</div>
        </div>
        <div style="padding:12px;border-radius:12px;border:1.5px solid rgba(56,189,248,.55);background:rgba(14,116,144,.16);grid-column:1/-1;">
          <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
            <h4 style="margin:0;font-weight:900;color:#7dd3fc;">📈 مؤشر وأرشيف الأسعار التاريخي الذكي (لكل قطاع ولكل صنف لوحده — أسهم الطلوع ▲ والنزول ▼)</h4>
            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
              <select id="bc-hist-sector" onchange="bcLoadPriceHistory(this.value)" class="bc-inp" style="width:auto;min-width:185px;padding:6px 10px;font-weight:900;"></select>
              <input type="text" id="bc-hist-item" class="bc-inp" style="width:190px;padding:6px 9px;font-size:.82rem;" placeholder="🔍 صنف محدد (مثال: 4 لينية)" onkeydown="if(event.key==='Enter')bcLoadPriceHistory()">
              <button type="button" class="bc-btn bc-btn-pri" style="padding:6px 10px;font-size:.8rem;" onclick="bcLoadPriceHistory()">📊 تحليل</button>
            </div>
          </div>
          <div id="bc-hist-kpis" style="display:flex;gap:7px;flex-wrap:wrap;margin-bottom:8px;"></div>
          <div id="bc-hist-forecast" style="margin-bottom:8px;padding:7px 11px;border-radius:9px;background:rgba(15,23,42,.55);border:1px solid rgba(56,189,248,.35);font-size:.84rem;font-weight:800;color:#e0f2fe;"></div>
          <div id="bc-hist-chart" style="width:100%;min-height:175px;border-radius:10px;background:rgba(2,6,23,.52);border:1px solid rgba(148,163,184,.25);padding:10px;">جاري تحميل الرسم البياني...</div>
        </div>
        <div style="padding:12px;border-radius:12px;border:1.5px solid rgba(16,185,129,.45);background:rgba(6,78,59,.18);grid-column:1/-1;">
          <h4 style="margin:0 0 8px;font-weight:900;color:#34d399;">🌍 مؤشرات وأسعار البورصات العالمية المطابقة لقطاعاتك المختارة</h4>
          <div id="bc-radar-globals" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:8px;font-size:.88rem;font-weight:700;">جاري التحميل...</div>
        </div>
        <div style="padding:12px;border-radius:12px;border:1.5px solid rgba(56,189,248,.35);background:rgba(15,23,42,.25);">
          <h4 style="margin:0 0 8px;font-weight:900;color:#38bdf8;">🤝 مطابقات الصفقات التلقائية (Auto-Matching)</h4>
          <div id="bc-radar-matches" style="font-size:.88rem;font-weight:700;">جاري الفحص...</div>
        </div>
        <div style="padding:12px;border-radius:12px;border:1.5px solid rgba(16,185,129,.35);background:rgba(15,23,42,.25);">
          <h4 style="margin:0 0 8px;font-weight:900;color:#10b981;">📊 رادار الأسعار والقطاعات التلقائي</h4>
          <div id="bc-radar-sectors" style="font-size:.88rem;font-weight:700;">جاري التحليل...</div>
        </div>
      </div>

      <div style="margin-top:14px;padding:14px;border-radius:12px;border:2px solid rgba(168,85,247,.45);background:rgba(88,28,135,.14);">
        <h4 style="margin:0 0 8px;font-weight:900;color:#c084fc;">🧠 مستشار البورصة بالذكاء الاصطناعي الحي (Live Gemini Analyst)</h4>
        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px;">
          <button type="button" class="bc-btn bc-btn-pri" style="font-size:.82rem;padding:6px 10px;" onclick="bcQuickAi('حلل أسعار وعروض البورصة الحية الآن وحدد أفضل الفرص')">📈 تحليل السوق الآن</button>
          <button type="button" class="bc-btn bc-btn-grn" style="font-size:.82rem;padding:6px 10px;" onclick="bcQuickAi('ما هي الصفقات المتطابقة بين العروض والطلبات اليوم؟')">🤝 كشف الصفقات المتطابقة</button>
          <button type="button" class="bc-btn bc-btn-amb" style="font-size:.82rem;padding:6px 10px;" onclick="bcQuickAi('اكتب لي صيغة إعلان احترافي لبيع حديد تسليح وأسمنت في البورصة')">✍️ صياغة إعلان احترافي</button>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <input type="text" id="bc-ai-pro-q" class="bc-inp" style="flex:1;min-width:220px;" placeholder="اطلب من الذكاء الاصطناعي تحليل سعر، مقارنة عروض، أو اقتراح قرار تجاري..." onkeydown="if(event.key==='Enter')bcRunLiveAi('bc-ai-pro-q','bc-ai-pro-ans')">
          <button type="button" class="bc-btn bc-btn-pri" onclick="bcRunLiveAi('bc-ai-pro-q','bc-ai-pro-ans')">🚀 تحليل فوري بالذكاء الاصطناعي</button>
        </div>
        <div id="bc-ai-pro-ans" style="display:none;margin-top:10px;padding:12px;border-radius:10px;background:rgba(15,23,42,.5);line-height:1.85;font-weight:800;white-space:pre-wrap;"></div>
      </div>
    </div>
  </div>

  <!-- TAB 5B: HIGH-SECURITY ESCROW SHIELD & AI TRUST -->
  <div id="bc-pane-escrow" class="bc-pane">
    <div class="bc-card">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
        <div>
          <h3 style="margin:0;font-weight:900;font-size:1.15rem;">🛡️ منظومة الضمان المالي الثلاثي (Escrow Shield) — تشفير HMAC-SHA256 + كود OTP</h3>
          <div style="font-size:.85rem;opacity:.85;font-weight:700;">يحفظ حق المشتري والبائع: يُحجز المبلغ تشفيرياً ولا يُحرّر للبائع إلا بكود OTP سري (6 أرقام) بعد الاستلام والوزن الفعلي، مع حماية ضد التلاعب وتحكيم SaaS عند النزاع.</div>
        </div>
        <span id="bc-esc-chain" style="padding:6px 12px;border-radius:999px;background:#065f46;border:1.5px solid #34d399;color:#ecfdf5;font-weight:900;font-size:.82rem;">🔐 جاري فحص سلسلة التشفير...</span>
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:8px;margin-bottom:10px;">
        <input id="bc-esc-code" class="bc-inp" placeholder="كود الصفقة (#101)">
        <input id="bc-esc-item" class="bc-inp" placeholder="وصف البضاعة والكمية">
        <input id="bc-esc-seller" class="bc-inp" placeholder="اسم المورد/البائع">
        <input id="bc-esc-phone" dir="ltr" class="bc-inp" placeholder="رقم المورد (249...)">
        <input id="bc-esc-amt" type="number" step="0.01" class="bc-inp" placeholder="مبلغ الضمان">
        <select id="bc-esc-cur" class="bc-inp"><option value="SDG">ج.س (SDG)</option><option value="USD">دولار (USD)</option></select>
        <input id="bc-esc-ref" class="bc-inp" placeholder="رقم إيصال الإيداع / بنكك">
        <button type="button" class="bc-btn bc-btn-grn" onclick="bcCreateEscrow()">🔒 إنشاء وحجز عقد ضمان</button>
      </div>
      <div id="bc-esc-otp-banner" style="display:none;margin-bottom:10px;padding:12px;border-radius:10px;background:rgba(16,185,129,.22);border:2px solid #34d399;font-weight:900;text-align:center;"></div>
      <div style="font-weight:900;margin:10px 0 6px;">📋 عقود الضمان المالي المسجلة والموقّعة تشفيرياً:</div>
      <div id="bc-esc-list">جاري التحميل...</div>
    </div>
  </div>

  <!-- TAB 5C: REVERSE BLIND AUCTIONS & GROUP BUYING POOLS -->
  <div id="bc-pane-auctions" class="bc-pane">
    <div class="bc-grid2">
      <div class="bc-card">
        <h3 style="margin:0 0 6px;font-weight:900;">⚡ المزاد العكسي السري بالمظاريف المغلقة (Reverse Blind Auction)</h3>
        <div style="font-size:.83rem;opacity:.85;font-weight:700;margin-bottom:10px;">تطرح طلبك بسرية تامة فيتنافس الموردون بمظاريف مشفرة (HMAC-SHA256) دون أن يرى أحد سعر الآخر، ثم يختار الذكاء الاصطناعي أفضل عرض جاد!</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:7px;margin-bottom:8px;">
          <input id="bc-auc-title" class="bc-inp" style="grid-column:1/-1;" placeholder="مثال: مطلوب 100 طن حديد تسليح 4 لينية تسليم الخرطوم">
          <select id="bc-auc-scope" class="bc-inp"><option value="saas_public">🌐 موردي البورصة العامة (SaaS)</option><option value="private_suppliers">🏢 موردي منشأتي الخاصة فقط (سري 100%)</option></select>
          <select id="bc-auc-dur" class="bc-inp"><option value="10">⏱️ 10 دقائق</option><option value="15" selected>⏱️ 15 دقيقة</option><option value="30">⏱️ 30 دقيقة</option><option value="60">⏱️ 60 دقيقة</option></select>
          <input id="bc-auc-max" type="number" class="bc-inp" placeholder="سقف السعر (اختياري)">
          <button type="button" class="bc-btn bc-btn-grn" onclick="bcCreateAuction()">⚡ إطلاق المزاد السري</button>
        </div>
        <div id="bc-auc-list" style="margin-top:10px;">جاري التحميل...</div>
      </div>
      <div class="bc-card">
        <h3 style="margin:0 0 6px;font-weight:900;">🤝 التجميع الجماعي لصغار التجار (Group Buying Pool)</h3>
        <div style="font-size:.83rem;opacity:.85;font-weight:700;margin-bottom:10px;">دمج كميات صغار التجار بسرية كاملة (لا أحد يرى اسم الآخر) للوصول لكمية المصنع والحصول على أقل سعر جملة!</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:7px;margin-bottom:8px;">
          <input id="bc-pool-title" class="bc-inp" style="grid-column:1/-1;" placeholder="مثال: تجمع شراء أسمنت عطبرة بسعر المصنع">
          <input id="bc-pool-target" type="number" class="bc-inp" placeholder="الكمية المستهدفة (50)">
          <input id="bc-pool-unit" class="bc-inp" value="طن" placeholder="الوحدة (طن/جوال)">
          <input id="bc-pool-init" type="number" class="bc-inp" placeholder="كميتك المبدئية (10)">
          <input id="bc-pool-price" type="number" class="bc-inp" placeholder="سعر المصنع المستهدف">
          <button type="button" class="bc-btn bc-btn-pri" style="grid-column:1/-1;" onclick="bcCreatePool()">🤝 فتح تجمع جماعي جديد</button>
        </div>
        <div id="bc-pool-list" style="margin-top:10px;">جاري التحميل...</div>
      </div>
    </div>
  </div>

  <!-- TAB 5: FULL LIVING CONSTITUTION (A-Z, ZERO MENTION OF OWNER HOLD) -->
  <!-- TAB 8: UNIFIED ARCHIVE -->
  <div id="bc-pane-archive" class="bc-pane">
    <div id="bc-archive-mount"></div>
  </div>
  <script src="js/archive-center-widget.js?v=20261207"></script>

  <div id="bc-pane-constitution" class="bc-pane">
    <div class="bc-card">
      <h2 style="margin:0 0 10px;font-weight:900;font-size:1.3rem;">📖 دستور وشرح منظومة «بورصة السيطرة الذكية» من الألف إلى الياء</h2>
      <p style="font-weight:700;line-height:1.85;margin-bottom:12px;">تمثل <b>بورصة السيطرة</b> مركزاً رقمياً موحداً يجمع بين <b>البورصة العامة (سوق مواد البناء والتجارة الخارجي)</b> و<b>البورصة الداخلية الخاصة بالمنشأة</b> في شريط ذكي واحد يعمل بسلاسة في كافة شاشات النظام ونسخة الجوال، ويُحدَّث هذا الدستور تلقائياً مع كل تطوير جديد.</p>

      <!-- MULTI-MODAL LEARNING TOOLBAR: AUDIO + VISUAL + VIDEO WALKTHROUGH + AI Q&A -->
      <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px;padding:12px;border-radius:12px;background:rgba(2,132,199,.15);border:1.5px solid rgba(56,189,248,.45);">
        <button type="button" class="bc-btn bc-btn-pri" onclick="bcSpeakGuide()">🔊 استمع للشرح الصوتي الكامل</button>
        <button type="button" class="bc-btn bc-btn-red" onclick="bcStopSpeak()">⏹️ إيقاف الصوت</button>
        <button type="button" class="bc-btn bc-btn-grn" onclick="bcStartWalkthrough()">🎬 تشغيل العرض المرئي التفاعلي (فيديو الشرح)</button>
        <button type="button" class="bc-btn bc-btn-amb" onclick="bcCopyWaGuide()">📲 نسخ دليل الواتساب (للناس بدون النظام)</button>
      </div>

      <!-- INTERACTIVE VISUAL/VIDEO WALKTHROUGH PLAYER -->
      <div id="bc-video-stage" style="display:none;border-radius:14px;padding:18px;margin-bottom:14px;background:linear-gradient(135deg,#0f172a,#1e293b);border:2px solid #38bdf8;color:#fff;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
          <span id="bc-vid-step" style="background:#0284c7;padding:3px 10px;border-radius:999px;font-weight:900;font-size:.82rem;">المشهد 1 / 5</span>
          <div style="display:flex;gap:6px;">
            <button type="button" class="bc-btn bc-btn-pri" style="padding:5px 10px;font-size:.82rem;" onclick="bcStepWalk(-1)">◀ السابق</button>
            <button type="button" class="bc-btn bc-btn-grn" style="padding:5px 10px;font-size:.82rem;" onclick="bcStepWalk(1)">التالي ▶</button>
            <button type="button" class="bc-btn bc-btn-red" style="padding:5px 10px;font-size:.82rem;" onclick="document.getElementById('bc-video-stage').style.display='none';bcStopSpeak();">✕</button>
          </div>
        </div>
        <div id="bc-vid-body" style="min-height:110px;display:flex;flex-direction:column;justify-content:center;gap:8px;"></div>
      </div>

      <!-- VISUAL INFOGRAPHIC: SMART AI CLASSIFICATION -->
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;margin-bottom:14px;">
        <div style="padding:12px;border-radius:12px;background:rgba(5,150,105,.18);border:2px solid #10b981;">
          <div style="font-size:1.1rem;font-weight:900;color:#10b981;">🟢 عرض بيع (Offer)</div>
          <div style="font-weight:800;font-size:.88rem;margin-top:4px;">اكتب <code>ع</code> أو <code>عرض</code> أو <code>العرض</code> — أو <b>ضع الصنف مع السعر مباشرة</b> ⬅️ يُصنَّف تلقائياً كعرض بيع!</div>
        </div>
        <div style="padding:12px;border-radius:12px;background:rgba(217,119,6,.18);border:2px solid #f59e0b;">
          <div style="font-size:1.1rem;font-weight:900;color:#f59e0b;">🟠 طلب شراء (Request)</div>
          <div style="font-weight:800;font-size:.88rem;margin-top:4px;">اكتب <code>ط</code> أو <code>طلب</code> أو <code>مطلوب</code> — أو <b>ضع الصنف من غير سعر</b> ⬅️ يُصنَّف تلقائياً كطلب شراء!</div>
        </div>
        <div style="padding:12px;border-radius:12px;background:rgba(2,132,199,.18);border:2px solid #38bdf8;">
          <div style="font-size:1.1rem;font-weight:900;color:#38bdf8;">🏢 بورصة المنشأة الداخلية</div>
          <div style="font-weight:800;font-size:.88rem;margin-top:4px;">واتساب مخصص ومستقل للمدير — تنشر تعليماته وأسعار الصرف <b>فوراً</b> بلون خط مميز داخل الشريط!</div>
        </div>
        <div style="padding:12px;border-radius:12px;background:rgba(139,92,246,.18);border:2px solid #a78bfa;">
          <div style="font-size:1.1rem;font-weight:900;color:#a78bfa;">📸 الذكاء البصري والقطاعات</div>
          <div style="font-weight:800;font-size:.88rem;margin-top:4px;">أرسل صورة فاتورة أو تسعيرة ليقرأها الذكاء الاصطناعي ويصنّفها تلقائياً للقطاع المناسب.</div>
        </div>
      </div>

      <div class="bc-doc-sec">
        <h4>أولاً: منظومة الطبقات الثلاث (البورصة العالمية 🌍 + المحلية 🌐 + التنويهات الداخلية 🔔 + قناة الإعلانات 📺)</h4>
        <ul>
          <li><b>🌍 البورصة العالمية (حسب نشاطك):</b> مؤشرات وأسعار البورصات العالمية المطابقة لقطاعات منشأتك المختارة فقط (حديد، أسمنت، ألومنيوم وزجاج، أدوات حدادة، سيارات، لابتوب، صيدليات، شحن وغيرها).</li>
          <li><b>🌐 البورصة المحلية (السوق العام):</b> سوق تجاري حي يربط التجار والمصانع والمقاولين بعروض البيع (🟢 بالأخضر) وطلبات الشراء (🟠 بالبرتقالي)، مع <b>عزل قطاعي صارم لـ 15 قطاعاً</b> (فمن يختار حديد التسليح فقط يُحجب عنه الأسمنت والألومنيوم والأبواب تلقائياً).</li>
          <li><b>🔔 البورصة الداخلية (نشرات وتنويهات وتنبيهات المنشأة):</b> قناة تواصل مغلقة 100% ومستقلة لمنشأتك؛ يستفيد منها صاحب المنشأة في بث <b>نشرات الموظفين، الإجازات والعطل الرسمية (مثل الخميس أو الجمعة إجازة)، مواعيد الدوام والتوقيت الصيفي، سعر الدولار اليومي، وتوجيهات الفروع</b> — من الشاشة أو عبر الواتساب مباشرة.</li>
          <li><b>🔐 قفل النشر في البورصة الداخلية (6 أرقام مصرح لها):</b> يحدد صاحب المنشأة حتى <b>6 أرقام واتساب مصرح لها حصراً</b> بالنشر عبر واتساب البورصة الداخلية المستقل (<code>wa_bourse_internal</code>)، فيُمنع تلقائياً أي رقم خارج هذه الـ 6 أرقام.</li>
          <li><b>📺 قناة الإعلانات والدعاية والأخبار التجارية:</b> يعمل الشريط كشاشة أخبار وإعلانات تجارية حية مثل التلفزيون تجمع كل التجار وتتيح بث الإعلانات والدعاية والأخبار العاجلة (<code>📺 خبر تجاري</code> / <code>📢 إعلان ودعاية</code>) مع تواصل مباشر.</li>
        </ul>
      </div>

      <div class="bc-doc-sec">
        <h4>ثانياً: التحكم المستقل لصاحب المنشأة في الإظهار والإخفاء والقطاعات</h4>
        <ul>
          <li><b>🎛️ 3 مفاتيح تحكم مستقلة:</b> يملك صاحب المنشأة 3 خانات مستقلة لإظهار أو إخفاء: <b>(1) البورصة العالمية 🌍</b>، <b>(2) البورصة المحلية 🌐</b>، <b>(3) التنويهات والتنبيهات الداخلية 🔔</b> — فيُظهر الكل معاً، أو العالمية فقط، أو المحلية فقط، أو التنويهات الداخلية فقط، أو يُخفي الكل معاً بضغطة زر.</li>
          <li><b>🎯 اختيار القطاعات (☑ 15 قطاعاً + مجال مخصص):</b> كل خانة قطاع تختارها تطبق العزل الصارم على البورصتين المحلية والعالمية معاً دون أي تداخل بين الأصناف.</li>
          <li><b>🎨 التمييز البصري ومكان الشريط:</b> اختيار لون خط مميز لتنويهات المنشأة الداخلية + زر تبديل مكان الشريط (أعلى / أسفل) + 3 قوالب سريعة جاهزة (إجازة/عطلة، مواعيد الدوام، سعر الدولار).</li>
        </ul>
      </div>

      <div class="bc-doc-sec">
        <h4>ثالثاً: أنماط العروض والخصوصية في البورصة العامة</h4>
        <ul>
          <li><b>🟢 العروض المعلنة (تواصل مباشر):</b> يظهر اسم التاجر ورقمه؛ وبالضغط على العرض تُفتح محادثة واتساب مباشرة لإتمام الاتفاق.</li>
          <li><b>🔒 العروض السرية بالكود (الوساطة المضمونة):</b> لحماية التاجر عند كسر السعر أو تسييل بضاعة دون كشف هويته للسوق؛ يُخفى الاسم والرقم بالكامل ويظهر العرض بكود رقمي مثل <code>#103</code> وتتم الوساطة بسرية عبر المنصة.</li>
          <li><b>🔥 شارة «جديد» المتدرجة زمنياً:</b> تميّز الفرص الطازجة فوراً (أحمر لأحدث العروض، ثم برتقالي، ثم أخضر) قبل نفاد الكمية.</li>
        </ul>
      </div>

      <div class="bc-doc-sec">
        <h4>رابعاً: قاعدة التصنيف الذكي وأوامر الواتساب (للجميع — حتى بدون امتلاك النظام!)</h4>
        <ul>
          <li><b>🧠 التصنيف الذكي التلقائي بأعلى دقة:</b>
            <br>• <b>صنف + سعر = 🟢 عرض بيع:</b> مجرد كتابة اسم الصنف مع سعره (مثل <code>15 طن سيخ 4 لينية بـ 570</code>) أو استخدام <code>ع</code> / <code>عرض</code> / <code>العرض</code> يُصنّفه الذكاء الاصطناعي تلقائياً كعرض بيع.
            <br>• <b>صنف من غير سعر = 🟠 طلب شراء:</b> مجرد كتابة الصنف بدون سعر (مثل <code>20 طن أسمنت عطبرة</code>) أو استخدام <code>ط</code> / <code>طلب</code> / <code>الطلب</code> / <code>مطلوب</code> يُصنّفه النظام تلقائياً كطلب شراء.
            <br>• <b>التصنيف الذكي بالصور والقطاعات:</b> إرسال صورة منتج أو ورقة أسعار مكتوبة يقرأها الذكاء البصري آلياً ويفرزها لقطاعها (الحديد والأسمنت، الكمر والصاج، السباكة، الكهرباء، الألومنيوم والزجاج، البوهيات والأخشاب).
          </li>
          <li><b>📲 دليل التجار الذين لا يملكون نظام السيطرة (عبر الواتساب فقط):</b>
            <br>• للاستعلام الفوري: أرسل <code>ع</code> لمشاهدة العروض، أو <code>ط</code> لمشاهدة الطلبات، أو <code>شرح</code> لاستلام الدليل الكامل على واتسابك.
            <br>• للخصوصية والإغلاق: أرسل <code>اخفي رقمي</code> أو <code>اخفي اسمي</code> أو <code>عرض سري: ...</code>، وعند إتمام الصفقة أرسل <code>تم</code> (أو <code>تم #الكود</code>) لسحب الإعلان فوراً.
            <br>• للتنبيهات التلقائية: أرسل <code>اشتراك</code> (أو <code>اشتراك سيخ</code> لصنف محدد) وللإبلاغ أرسل <code>بلاغ #الكود</code>.
          </li>
          <li><b>🏢 أوامر البورصة الداخلية (على واتساب البورصة الداخلية المستقل):</b> يرسل المدير رسالته أو سعر الصرف أو توجيهاته فتظهر فوراً في الشريط؛ ولإغلاق آخر تعميم يرسل <code>تم</code> أو <code>تم #الكود</code>، ولتفريغ الداخلية يرسل <code>مسح الكل</code>.</li>
        </ul>
      </div>

      <div class="bc-doc-sec">
        <h4>خامساً: 🛡️ الضمان المالي الثلاثي (Escrow)، إثبات المخزون، وفرز الذكاء الاصطناعي للثقة</h4>
        <ul>
          <li><b>🔐 الضمان المالي المشفر (HMAC-SHA256 + OTP):</b> يحجز المشتري مبلغ الصفقة في عقد ضمان موقّع تشفيرياً، ويحصل على <b>كود تحرير سري من 6 أرقام (OTP)</b> لا يُسلّم للبائع إلا بعد الاستلام والوزن ومطابقة المواصفات، مع حماية ضد التلاعب وتحكيم SaaS عند أي نزاع.</li>
          <li><b>🤖 فرز الصفقات القوية مقابل الوهمية وتصنيف العملاء (0–100):</b> يقيّم الذكاء الاصطناعي كل عرض وتاجر آلياً (<code>💎 صفقة قوية وموثّقة</code> / <code>✅ موثّقة</code> / <code>⚠️ تتطلب تحققاً</code> / <code>🚨 مشتبه وهمية</code>) وتصنيف التاجر (<code>👑 تاجر ماسي VIP</code> حتى <code>🚨 تحت المراقبة</code>) بالاعتماد على <b>📦 إثبات المخزون الحقيقي من ERP</b> وكشف الشذوذ السعري وسجل الضمان المكتمل.</li>
          <li><b>⏱️ انتهاء الصلاحية والتسعير بالدولار الحي:</b> خيار تحديد مدة صلاحية للسعر (4/12/24 ساعة) ليُغلق القديم تلقائياً، وخيار تسعير البضاعة بالدولار لتتحول للجنيه لحظياً حسب سعر الصرف.</li>
        </ul>
      </div>

      <div class="bc-doc-sec">
        <h4>سادساً (ب): ⚡ المزاد العكسي السري والتجميع الجماعي (دليل مبسّط لأي مستخدم جديد!)</h4>
        <ul>
          <li><b>كيف أطلب بضاعة لأول مرة؟ (خطوتان فقط):</b>
            <br>• إذا أردت أن يظهر طلبك للجميع في شريط البورصة: اكتب على الواتساب <code>طلب عام: مطلوب 20 طن أسمنت</code>.
            <br>• إذا أردت أن يتنافس الموردون سراً على أقل سعر لك خلال 15 دقيقة دون كشف اسمك: اكتب <code>مزاد سري: مطلوب 50 طن سيخ 4 لينية</code> (أو من تبويب <b>⚡ المزادات السرية</b> مع اختيار <b>موردي منشأتي الخاصة فقط</b> لسرية 100%).
          </li>
          <li><b>كيف يقدّم المورد سعره سراً؟</b> يضغط زر <b>🔐 تقديم مظروف سري</b> أو يرسل عبر الواتساب <code>مزايدة #AUC-204 715000</code> — يُشفر سعره بـ <code>HMAC-SHA256</code> ولا يراه أي منافس، وعند انتهاء الوقت يفرز الذكاء الاصطناعي أفضل عرض جاد ويستبعد العروض الوهمية تلقائياً.</li>
          <li><b>كيف يستفيد التاجر الصغير من التجميع الجماعي؟</b> يدخل تبويب <b>🤝 التجميع الجماعي</b> ويحجز كميته الصغيرة (مثلاً 5 طن) فيتجمع مع بقية التجار بسرية تامة حتى بلوغ <b>100%</b> للحصول على سعر المصنع!</li>
          <li><b>🌍 مبدأ الاستقلالية للجميع (مواطن وتاجر ومقاول):</b> البورصة مستقلة 100% عن المخازن ولا تشترط امتلاك نظام ERP — أي شخص يريد شراء أو بيع 5 أطنان يشارك مباشرة عبر الواتساب بكل بساطة وأمان.</li>
        </ul>
      </div>

      <div class="bc-doc-sec">
        <h4>سابعاً: 🌐 اختيار الأسواق + القائمة المنسدلة لمواد البناء + 💱 رادار الدولار من مجموعات الواتساب + 📣 الـ 50 قناة + 🗄️ الأرشيف الذكي</h4>
        <ul>
          <li><b>🌐 اختيار البورصات والأسواق + القائمة المنسدلة (21 تصنيفاً لمواد البناء):</b> يمكنك الاختيار بحرية بين <code>العالمية</code>، <code>المصرية</code>، <code>الخليجية</code>، <code>التركية</code>، <code>الصينية</code> أو <code>الجميع</code>، مع قائمة منسدلة أنيقة ببحث داخلي تبدأ بزر <b>🏗️ كل ما يخص مواد البناء</b> وتغطي: الحديد والكانات، الأسمنت، الخرسانة وإضافاتها، الطوب والرملة والزلط، جميع أنواع العوازل، الكهرباء من التأسيس حتى آخر لمبة، السباكة، الصهاريج والخزانات، التكييفات، النقاشة، الجبس والجبسن بورد والأسقف المستعارة، البلاط والسيراميك والبورسلين، الرخام، القرميد والمارسيليا، الألومنيوم والزجاج، الأبواب والشبابيك، المطابخ، المصاعد والطاقة الشمسية، والعمالة والبياض.</li>
          <li><b>💱 رادار سحب سعر الدولار والعملات الصامت من مجموعات الواتساب (في SaaS):</b> عند إدخال رقم الواتساب المرتبط في مجموعة الصرافة/السوق، يقرأ الرادار أسعار <b>الدولار والريال والدرهم والجنيه المصري واليورو</b> بصمت تام <b>دون إرسال أي رد للمجموعة</b>، ويحصر القراءة على معرّف المجموعة وأرقام الصرافين الموثوقين فقط مع <b>حماية ذكية ضد القفزات غير المنطقية (%)</b> وخيار الاعتماد التلقائي أو انتظار موافقة المدير وبث السعر الحي في الشريط وتحديث ERP.</li>
          <li><b>📣 البث التلقائي للـ 50 قناة سوشيال ميديا (في SaaS):</b> أي عرض عام معتمد يُبث آلياً لـ <b>10 صفحات فيسبوك</b> + <b>10 حسابات إنستغرام</b> + <b>10 حسابات تيك توك</b> + <b>10 مجموعات واتساب (آلي 100%)</b> + <b>10 مجموعات فيسبوك (مشاركة فورية آمنة)</b> مع عزل تام للعروض السرية.</li>
          <li><b>🏛️ السيطرة المركزية والعزل الصارم والتحكم بالساعات (في SaaS):</b> تفعيل العزل الصارم للقطاعات، المطابقة الآلية ومنع كسر الأسعار الوهمي بالذكاء الاصطناعي، وتحديد <b>ساعات فتح وإغلاق التداول اليومي</b> (مع إغلاق آلي ورد احترافي خارج الساعات) و<b>صلاحية العروض بالساعات (TTL)</b>.</li>
          <li><b>🗄️ مركز الأرشيف الشامل وتفريغ المساحة (أيقونة 🗄️ الأرشيف في الضبط وSaaS والبورصة):</b> يجمع أرشيف البورصة العامة والداخلية والإشعارات والسجلات والمزادات والضمان وسجل الأسعار مع عرض <b>المساحة المستهلكة (KB/MB)</b>، وإمكانية الحذف الفردي أو مسح القسم أو مسح الكل يدوياً، أو ضبط <b>تفعيل/إيقاف الأرشفة</b> و<b>التنظيف الآلي بالزمن</b> (أسبوع / 15 يوم / شهر / 3 شهور / 6 شهور) أو <b>بالحجم</b> (من 50 ميجا حتى 10 جيجا).</li>
          <li><b>📲 أوامر الواتساب الشاملة (بدون برنامج 100%):</b> أرسل <code>سعر حديد</code> (أو أي صنف) لرادار الأسعار العالمية والإقليمية، <code>ضمان #الكود</code> لفتح ضمان مالي بكود OTP سري، <code>تجميع: 100 طن حديد</code> للتجميع الجماعي، و<code>مزاد سري: ...</code> لفتح مزاد بالمظاريف المغلقة.</li>
        </ul>
      </div>

      <div class="bc-doc-sec">
        <h4>ثامناً: 🤖 اسأل الذكاء الاصطناعي عن أي تفصيل في البورصة</h4>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
          <input type="text" id="bc-ai-q" class="bc-inp" style="flex:1;min-width:220px;" placeholder="اسأل مثلاً: كيف أعرض بدون سعر؟ كيف أشغّل البورصة الداخلية فقط؟ ما الفرق بين واتساب المنشأة وواتساب البورصة؟" onkeydown="if(event.key==='Enter')bcAskGuideAi()">
          <button type="button" class="bc-btn bc-btn-pri" onclick="bcAskGuideAi()">🤖 اسأل الآن</button>
        </div>
        <div id="bc-ai-ans" style="font-weight:800;line-height:1.85;padding:10px 12px;border-radius:10px;background:rgba(2,132,199,.12);display:none;"></div>
      </div>

      <div class="bc-doc-sec">
        <h4>خامساً: التحكم البصري، الحماية، وخارطة التطوير القادمة</h4>
        <ul>
          <li><b>تخصيص كامل ومحفوظ:</b> التحكم بسرعة حركة الشريط، حجم ونوع الخط، موضع الشريط (أعلى أو أسفل الشاشة)، والظهور في جميع الشاشات — يُحفظ نهائياً لكل مستخدم ومنشأة.</li>
          <li><b>الحماية والجودة:</b> زر إخفاء فوري لأي عرض غير مرغوب، ونظام بلاغات وحظر تلقائي للمرسلين غير الجادين لضمان نقاء السوق.</li>
          <li><b>التطوير المستمر (مُفعَّل الآن):</b> تم تفعيل <b>العزل القطاعي الصارم (15 قطاعاً محلياً وعالمياً)</b>، و<b>مؤشر وأرشيف الأسعار بالرسوم البيانية</b>، و<b>الضمان المالي المشفر (Escrow)</b>، و<b>المزادات السرية والتجميع الجماعي</b> بالكامل داخل هذه المنصة.</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<script>
// Unified Auth & Tenant Header Interceptor for all Bourse APIs (eliminates 401 & permanent loading states!)
(function(){
  const _origF = window.fetch.bind(window);
  window.fetch = function(url, opts) {
    const uStr = String(url || '');
    if (uStr.includes('api/market_broker_ticker.php') || uStr.includes('api/bourse_')) {
      const o = Object.assign({ credentials: 'same-origin', cache: 'no-store' }, opts || {});
      const h = new Headers(o.headers || {});
      try {
        const tok = localStorage.getItem('authToken') || localStorage.getItem('token') || localStorage.getItem('saas_admin_token') || '';
        if (tok && !h.has('Authorization')) h.set('Authorization', 'Bearer ' + tok);
        const uObj = JSON.parse(localStorage.getItem('user') || localStorage.getItem('erp_current_user') || '{}');
        const tid = uObj.tenant_id || localStorage.getItem('tenant_id') || '';
        if (tid && !h.has('X-Tenant-Id')) h.set('X-Tenant-Id', String(tid));
      } catch (_) {}
      o.headers = h;
      return _origF(url, o);
    }
    return _origF(url, opts);
  };
})();
let bcCfg = { display_mode: 'both', show_global_bourse: true, global_markets: ['global','egypt'], show_local_bourse: true, show_internal_bourse: true, internal_color: '#38bdf8', internal_allowed_senders: [], selected_sectors: [] };
const bcMarketCatalog = [
  ['global','🌍 العالمية (LME / CME / LBMA)'],['egypt','🇪🇬 المصرية (مواد البناء والحديد)'],
  ['gulf','🇸🇦 الخليجية (السعودية والإمارات)'],['turkey','🇹🇷 التركية (حديد ومواد بناء)'],['china','🇨🇳 الصينية (شانغهاي SHFE)']
];
function bcRenderMarketPills() {
  const box = document.getElementById('bc-markets-grid');
  if (!box) return;
  const sel = Array.isArray(bcCfg.global_markets) ? bcCfg.global_markets : ['global','egypt'];
  const allOn = sel.length === 0 || sel.length === bcMarketCatalog.length;
  box.innerHTML = `<label style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:10px;font-size:.84rem;font-weight:900;cursor:pointer;background:${allOn ? '#059669' : '#334155'};color:#fff;border:1.5px solid ${allOn ? '#34d399' : '#475569'};"><input type="checkbox" ${allOn ? 'checked' : ''} onchange="bcToggleMarket('ALL')" style="width:15px;height:15px;accent-color:#34d399;"> 🌐 الجميع</label>`
    + bcMarketCatalog.map(([k, lbl]) => {
      const on = !allOn && sel.includes(k);
      return `<label style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:10px;font-size:.84rem;font-weight:900;cursor:pointer;background:${on ? '#0284c7' : 'rgba(51,65,85,.72)'};color:#fff;border:1.5px solid ${on ? '#38bdf8' : '#475569'};"><input type="checkbox" ${on ? 'checked' : ''} onchange="bcToggleMarket('${k}')" style="width:15px;height:15px;accent-color:#38bdf8;"> ${lbl}</label>`;
    }).join('');
}
function bcToggleMarket(key) {
  let sel = Array.isArray(bcCfg.global_markets) ? [...bcCfg.global_markets] : [];
  if (key === 'ALL') sel = [];
  else if (sel.length === 0 || sel.length === bcMarketCatalog.length) sel = [key];
  else if (sel.includes(key)) sel = sel.filter(x => x !== key);
  else sel.push(key);
  bcCfg.global_markets = sel;
  const gEl = document.getElementById('bc-show-global');
  if (gEl && !gEl.checked) { gEl.checked = true; bcCfg.show_global_bourse = true; }
  bcRenderMarketPills();
  bcSaveCfg();
}
const bcSectorCatalog = [
  ['rebar','🏗️ حديد التسليح بأنواعه والكانات وسلك الرباط','building'],
  ['cement','🧱 الأسمنت بأنواعه (بورتلاندي / مقاوم / أبيض)','building'],
  ['concrete_admixtures','🧪 الخرسانة الجاهزة وإضافات وكيماويات الخرسانة','building'],
  ['bricks_sand','🪨 الطوب والبلك والرملة والزلط والحصى والبياض','building'],
  ['insulation','🛡️ جميع أنواع العوازل (مائي / حراري / صوتي / بيتومين / فوم)','building'],
  ['steel_profiles','⚙️ الحديد التجاري والكمر والصاج والمواسير والزنكي','building'],
  ['smithing_tools','⚒️ أدوات الحدادة وعدة الورش واللحام والمعدات','building'],
  ['electrical','⚡ أدوات الكهرباء (من التأسيس والكوابل حتى آخر لمبة وإنارة)','building'],
  ['plumbing','🚰 أدوات السباكة والمواسير والخلاطات والأدوات الصحية والموتورات','building'],
  ['water_tanks','🛢️ الصهاريج وخزانات المياه (بولي إيثيلين / فايبر / ستانلس)','building'],
  ['hvac_ac','❄️ التكييف والتكييفات ومستلزمات التبريد والتهوية والدكت','building'],
  ['paints_decor','🎨 النقاشة والبويات والدهانات والمعجون وأدوات الطلاء','building'],
  ['gypsum_ceilings','🏛️ أعمال الجبس والجبسن بورد والأسقف المستعارة والديكور','building'],
  ['tiles_ceramic','⬜ البلاط والسيراميك والبورسلين ولواصق البلاط','building'],
  ['marble_granite','🪨 الرخام والجرانيت والأحجار الطبيعية وبديل الرخام','building'],
  ['roof_marseille','🏠 القرميد والمارسيليا وتغطيات الأسقف والبرجولات','building'],
  ['aluminum_glass','🪟 الألومنيوم والزجاج والسيكوريت والكلادينج والشاتر','building'],
  ['doors_windows','🚪 الأبواب والشبابيك (خشبية / صينية / مصفحة / UPVC)','building'],
  ['kitchens_wood','🪵 المطابخ (تفصيل وتركيب) والأخشاب والنجارة والباركيه','building'],
  ['elevators_solar','☀️ المصاعد والطاقة الشمسية والبطاريات والإنفرتر','building'],
  ['construction_labor','👷 العمالة والمقاولات والبياض واللياسة والتشطيبات','building'],
  ['automotive','🚗 العربات والسيارات وقطع الغيار','other'],
  ['transport_logistics','🚚 المواصلات والشحن واللوجستيات','other'],
  ['laptops_electronics','💻 اللابتوبات والإلكترونيات','other'],
  ['pharma_medical','💊 الأدوية والصيدليات','other'],
  ['food_commodities','🌾 المواد الغذائية والمحاصيل','other'],
  ['gold_fx_energy','🥇 الذهب والعملات والطاقة','other']
];
const bcBuildingKeys = bcSectorCatalog.filter(x => x[2] === 'building').map(x => x[0]);
function bcToggleSectorDd() {
  const p = document.getElementById('bc-sector-dd-panel');
  const a = document.getElementById('bc-sector-dd-arrow');
  if (!p) return;
  const open = p.style.display === 'none';
  p.style.display = open ? 'block' : 'none';
  if (a) a.textContent = open ? '▲' : '▼';
}
function bcRenderSectorPills() {
  const box = document.getElementById('bc-sectors-grid');
  const sum = document.getElementById('bc-sector-dd-summary');
  const q = (document.getElementById('bc-sector-search')?.value || '').trim().toLowerCase();
  const sel = Array.isArray(bcCfg.selected_sectors) ? bcCfg.selected_sectors : [];
  const allOn = sel.length === 0;
  const allBuildOn = !allOn && bcBuildingKeys.every(k => sel.includes(k)) && sel.length === bcBuildingKeys.length;
  if (sum) {
    if (allOn) sum.textContent = '🌐 جميع القطاعات مفعّلة (اضغط لفتح القائمة المنسدلة وتخصيص مواد البناء)';
    else if (allBuildOn) sum.textContent = `🏗️ كل ما يخص مواد البناء (${bcBuildingKeys.length} صنفاً مفعّلاً)`;
    else {
      const names = sel.map(k => (bcSectorCatalog.find(x => x[0] === k)?.[1] || k));
      sum.textContent = `🎯 المختار (${sel.length}): ` + names.slice(0, 2).join(' ، ') + (names.length > 2 ? ` +${names.length - 2} أخرى` : '');
    }
  }
  if (!box) return;
  const rowHtml = (list) => list.filter(([, lbl]) => !q || lbl.toLowerCase().includes(q)).map(([k, lbl]) => {
    const on = sel.includes(k);
    return `<label style="display:flex;align-items:center;gap:8px;padding:7px 10px;border-radius:9px;font-size:.85rem;font-weight:900;cursor:pointer;background:${on ? '#0284c7' : 'rgba(51,65,85,.72)'};color:#fff;border:1.5px solid ${on ? '#38bdf8' : '#475569'};"><input type="checkbox" ${on ? 'checked' : ''} onchange="bcToggleSector('${k}')" style="width:16px;height:16px;accent-color:#38bdf8;"> <span>${lbl}</span></label>`;
  }).join('');
  const bRows = rowHtml(bcSectorCatalog.filter(x => x[2] === 'building'));
  const oRows = rowHtml(bcSectorCatalog.filter(x => x[2] === 'other'));
  box.innerHTML = (bRows ? `<div style="font-weight:900;color:#34d399;margin:4px 0 6px;font-size:.88rem;">🏗️ أولاً: كل ما يخص مواد البناء والتشييد</div><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:6px;margin-bottom:12px;">${bRows}</div>` : '')
    + (oRows ? `<div style="font-weight:900;color:#fbbf24;margin:4px 0 6px;font-size:.88rem;">🌐 ثانياً: قطاعات وأسواق تجارية أخرى</div><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:6px;">${oRows}</div>` : '');
}
function bcToggleSector(key) {
  let sel = Array.isArray(bcCfg.selected_sectors) ? [...bcCfg.selected_sectors] : [];
  if (key === 'ALL') sel = [];
  else if (key === 'BUILDING_ALL') sel = [...bcBuildingKeys];
  else if (sel.includes(key)) sel = sel.filter(x => x !== key);
  else sel.push(key);
  bcCfg.selected_sectors = sel;
  bcRenderSectorPills();
  bcSaveCfg();
}
function bcSwitchTab(name, btn) {
  document.querySelectorAll('.bc-pane').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.bc-tab').forEach(b => b.classList.remove('active'));
  const pane = document.getElementById('bc-pane-' + name);
  if (pane) pane.classList.add('active');
  if (btn) btn.classList.add('active');
}
function bcApplyPreset(glb, loc, intr) {
  const gEl = document.getElementById('bc-show-global');
  const lEl = document.getElementById('bc-show-local');
  const iEl = document.getElementById('bc-show-internal');
  if (gEl) gEl.checked = !!glb;
  if (lEl) lEl.checked = !!loc;
  if (iEl) iEl.checked = !!intr;
  bcSyncSwitchesAndSave();
}
function bcSyncSwitchesAndSave() {
  const glb = !!document.getElementById('bc-show-global')?.checked;
  const loc = !!document.getElementById('bc-show-local')?.checked;
  const intr = !!document.getElementById('bc-show-internal')?.checked;
  bcCfg.show_global_bourse = glb;
  bcCfg.show_local_bourse = loc;
  bcCfg.show_internal_bourse = intr;
  bcCfg.display_mode = (loc && intr) ? 'both' : (loc ? 'external' : (intr ? 'internal' : (glb ? 'global_only' : 'off')));
  localStorage.setItem('magaiees_bourse_display_mode', bcCfg.display_mode);
  localStorage.setItem('magaiees_hide_broker_ticker', bcCfg.display_mode === 'off' ? '1' : '0');
  localStorage.setItem('magaiees_broker_all_screens', '1');
  sessionStorage.removeItem('magaies_broker_ticker_cache_v1');
  bcUpdateModeBadgeUi();
  bcSaveCfg(true);
}
function bcUpdateModeBadgeUi() {
  const glb = bcCfg.show_global_bourse !== false;
  const loc = bcCfg.show_local_bourse !== false;
  const intr = bcCfg.show_internal_bourse !== false;
  const parts = [];
  if (glb) parts.push('🌍 العالمية');
  if (loc) parts.push('🌐 المحلية');
  if (intr) parts.push('🔔 التنويهات');
  const bd = document.getElementById('bc-mode-badge');
  if (bd) bd.textContent = parts.length ? parts.join(' + ') : '🙈 متوقفة ومخفية';
  document.querySelectorAll('.bc-mode-btn').forEach(b => b.classList.toggle('active', b.dataset.mode === bcCfg.display_mode));
}
function bcSetMode(mode) {
  if (mode === 'both') return bcApplyPreset(true, true, true);
  if (mode === 'external') return bcApplyPreset(false, true, false);
  if (mode === 'internal') return bcApplyPreset(false, false, true);
  if (mode === 'global_only') return bcApplyPreset(true, false, false);
  return bcApplyPreset(false, false, false);
}
function bcPickColor(hex) {
  document.getElementById('bc-int-color').value = hex;
  bcUpdatePreview();
}
function bcUpdatePreview() {
  const hex = document.getElementById('bc-int-color').value || '#38bdf8';
  bcCfg.internal_color = hex;
  const el = document.getElementById('bc-prev-int');
  if (el) el.style.color = hex;
}
function bcSetSpeed(val) {
  const spd = Math.max(18, Math.min(160, Math.round(Number(val) || 48)));
  localStorage.setItem('magaiees_broker_speed_px', String(spd));
  const rng = document.getElementById('bc-ticker-speed');
  const lbl = document.getElementById('bc-ticker-speed-val');
  if (rng) rng.value = spd;
  if (lbl) lbl.textContent = spd + ' px/s';
  if (window.applyGlobalBrokerTickerSpeed) window.applyGlobalBrokerTickerSpeed(spd);
}
function bcToggleDock() {
  const cur = localStorage.getItem('magaiees_broker_dock_mode') === 'bottom' ? 'top' : 'bottom';
  localStorage.setItem('magaiees_broker_dock_mode', cur);
  if (window.renderGlobalScreensBrokerBar) window.renderGlobalScreensBrokerBar(true);
  if (window.showToast) window.showToast(cur === 'bottom' ? '📍 تم نقل الشريط لأسفل الشاشة' : '📍 تم نقل الشريط لأعلى الشاشة', 'info');
}
async function bcSaveCfg(silent) {
  const authList = [];
  for (let i = 1; i <= 6; i++) {
    const v = (document.getElementById('bc-int-auth-' + i)?.value || '').trim();
    if (v) authList.push(v);
  }
  const payload = {
    display_mode: bcCfg.display_mode || 'both',
    internal_color: document.getElementById('bc-int-color')?.value || '#38bdf8',
    internal_allowed_senders: authList,
    selected_sectors: Array.isArray(bcCfg.selected_sectors) ? bcCfg.selected_sectors : [],
    custom_sector_query: (document.getElementById('bc-custom-sector')?.value || '').trim(),
    show_global_bourse: !!document.getElementById('bc-show-global')?.checked,
    global_markets: Array.isArray(bcCfg.global_markets) ? bcCfg.global_markets : ['global', 'egypt'],
    show_local_bourse: !!document.getElementById('bc-show-local')?.checked,
    show_internal_bourse: !!document.getElementById('bc-show-internal')?.checked
  };
  try {
    const r = await fetch('api/market_broker_ticker.php?action=save_internal_cfg', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
    const d = await r.json();
    if (d && d.success) {
      bcCfg = d.cfg || payload;
      localStorage.setItem('magaiees_bourse_display_mode', bcCfg.display_mode);
      localStorage.setItem('magaiees_bourse_internal_color', bcCfg.internal_color);
      localStorage.setItem('magaiees_hide_broker_ticker', bcCfg.display_mode === 'off' ? '1' : '0');
      sessionStorage.removeItem('magaies_broker_ticker_cache_v1');
      if (window.renderGlobalScreensBrokerBar) window.renderGlobalScreensBrokerBar(true);
      bcRefreshLiveGlobalStrip();
      if (window.showToast) window.showToast('✅ تم حفظ وتطبيق إعدادات البورصة فوراً', 'success');
    }
  } catch (e) { if (!silent && window.showToast) window.showToast('تعذر حفظ الإعدادات', 'error'); }
}
async function bcPostInternal() {
  const ta = document.getElementById('bc-int-text');
  const txt = (ta?.value || '').trim();
  if (!txt) return;
  const r = await fetch('api/market_broker_ticker.php?action=add_internal', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ text: txt }) });
  const d = await r.json();
  if (d && d.success) {
    ta.value = '';
    sessionStorage.removeItem('magaies_broker_ticker_cache_v1');
    bcRenderInternal(d.items || []);
    if (window.renderGlobalScreensBrokerBar) window.renderGlobalScreensBrokerBar(true);
    if (window.showToast) window.showToast('🚀 تم نشر التعميم فوراً في البورصة الداخلية', 'success');
  }
}
async function bcDeleteInternal(id) {
  const r = await fetch('api/market_broker_ticker.php?action=delete_internal', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id }) });
  const d = await r.json();
  if (d && d.success) {
    sessionStorage.removeItem('magaies_broker_ticker_cache_v1');
    bcRenderInternal(d.items || []);
    if (window.renderGlobalScreensBrokerBar) window.renderGlobalScreensBrokerBar(true);
  }
}
async function bcPostExternal() {
  const inp = document.getElementById('bc-ext-text');
  const txt = (inp?.value || '').trim();
  if (!txt) return;
  const r = await fetch('api/market_broker_ticker.php?action=add', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      text: txt, type: document.getElementById('bc-ext-type').value,
      privacy: document.getElementById('bc-ext-privacy').value,
      ttl_hours: Number(document.getElementById('bc-ext-ttl')?.value || 0),
      usd_price: Number(document.getElementById('bc-ext-usd')?.value || 0)
    })
  });
  const d = await r.json();
  if (d && d.success) {
    inp.value = '';
    sessionStorage.removeItem('magaies_broker_ticker_cache_v1');
    bcRefreshAll();
    if (window.showToast) window.showToast('✅ تم إرسال إعلانك للبورصة العامة', 'success');
  }
}
function bcEsc(s) { return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
function bcRenderInternal(arr) {
  const box = document.getElementById('bc-int-list');
  if (!box) return;
  if (!arr.length) { box.innerHTML = '<div style="opacity:.7;font-weight:700;">لا توجد تعاميم داخلية حالياً — أرسل أول تعميم من الأعلى أو عبر واتساب البورصة الداخلية.</div>'; return; }
  box.innerHTML = arr.map(it => `<div class="bc-list-item"><div><span style="color:${bcCfg.internal_color || '#38bdf8'};font-weight:900;">🏢 #${bcEsc(it.deal_code || '')}</span> <b>${bcEsc(it.text)}</b><div style="font-size:.78rem;opacity:.75;">${bcEsc(it.sender_name || '')} • ${bcEsc(it.created_at || '')}</div></div><button type="button" class="bc-btn bc-btn-red" style="padding:5px 10px;font-size:.8rem;" onclick="bcDeleteInternal('${bcEsc(it.id)}')">حذف</button></div>`).join('');
}
function bcRenderExternal(arr) {
  const box = document.getElementById('bc-ext-list');
  if (!box) return;
  if (!arr.length) { box.innerHTML = '<div style="opacity:.7;font-weight:700;">لا توجد عروض عامة معروضة حالياً (أو البورصة العامة موقفة).</div>'; return; }
  box.innerHTML = arr.slice(0, 30).map(it => {
    const grClr = it.ai_deal_grade === 'strong_verified' ? '#10b981' : (it.ai_deal_grade === 'suspected_phantom' ? '#f43f5e' : '#38bdf8');
    const poiTag = it.proof_of_inventory ? '<span style="padding:2px 7px;border-radius:999px;background:rgba(16,185,129,.22);border:1px solid #34d399;color:#6ee7b7;font-size:.73rem;font-weight:900;">📦 مخزون موثّق</span>' : '';
    const aiTag = it.ai_grade_label ? `<span style="padding:2px 7px;border-radius:999px;background:rgba(15,23,42,.65);border:1px solid ${grClr};color:${grClr};font-size:.73rem;font-weight:900;">${bcEsc(it.ai_grade_label)} (${it.ai_deal_score || 0}%)</span>` : '';
    const tierTag = it.customer_tier ? `<span style="font-size:.74rem;color:#fde047;font-weight:900;">${bcEsc(it.customer_tier)}</span>` : '';
    return `<div class="bc-list-item"><div><div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-bottom:3px;"><span style="color:${it.type === 'order' ? '#fb923c' : '#4ade80'};font-weight:900;">${it.type === 'order' ? '🟠 طلب' : '🟢 عرض'} #${bcEsc(it.deal_code || '')}</span>${aiTag}${poiTag}${tierTag}</div><b>${bcEsc(it.text)}</b><div style="font-size:.78rem;opacity:.75;">${bcEsc(it.sender_name || '')} ${it.privacy === 'masked' ? '• 🔒 سري' : ''}</div></div><button type="button" class="bc-btn bc-btn-pri" style="padding:5px 10px;font-size:.78rem;white-space:nowrap;" onclick="bcPrefillEscrow('${bcEsc(it.deal_code||'')}','${bcEsc((it.text||'').slice(0,80)).replace(/'/g,'')}','${bcEsc(it.sender_name||'').replace(/'/g,'')}','${bcEsc(it.phone||'')}')">🛡️ ضمان Escrow</button></div>`;
  }).join('');
}
function bcPrefillEscrow(code, txt, seller, phone) {
  document.getElementById('bc-esc-code').value = code;
  document.getElementById('bc-esc-item').value = txt;
  document.getElementById('bc-esc-seller').value = seller;
  document.getElementById('bc-esc-phone').value = phone;
  const tabBtn = document.querySelector(".bc-tab[onclick*=\"'escrow'\"]");
  bcSwitchTab('escrow', tabBtn); bcLoadEscrows();
}
async function bcLoadEscrows() {
  const listEl = document.getElementById('bc-esc-list'), chEl = document.getElementById('bc-esc-chain');
  if (!listEl) return;
  try {
    const d = await fetch('api/bourse_escrow_engine.php?action=list').then(r => r.json());
    if (!d || !d.success) return;
    if (chEl && d.chain_integrity) {
      const ok = !!d.chain_integrity.valid;
      chEl.textContent = ok ? `🔐 سلسلة التشفير HMAC-SHA256 سليمة 100% (${d.chain_integrity.checked} عقد)` : '🚨 تحذير أمني: رصد تعديل غير مصرح في السلسلة!';
      chEl.style.background = ok ? '#065f46' : '#991b1b';
    }
    const rows = d.escrows || [];
    if (!rows.length) { listEl.innerHTML = '<div style="opacity:.75;font-weight:700;">لا توجد عقود ضمان مالي مسجلة بعد.</div>'; return; }
    listEl.innerHTML = rows.map(e => {
      const stMap = { FUNDED_LOCKED: '🔒 محجوز بالضمان', RELEASED_SETTLED: '✅ تم التحرير والتسوية', DISPUTED: '⚖️ قيد تحكيم SaaS', REFUNDED: '↩️ مسترد للمشتري' };
      const canAct = e.status === 'FUNDED_LOCKED' || e.status === 'DISPUTED';
      return `<div class="bc-list-item"><div><div style="font-weight:900;color:#fde047;">${bcEsc(e.escrow_id)} • ${stMap[e.status] || e.status} • <span style="color:#6ee7b7;">${Number(e.amount).toLocaleString()} ${bcEsc(e.currency)}</span></div><b>${bcEsc(e.item_desc)}</b><div style="font-size:.78rem;opacity:.8;">المورد: ${bcEsc(e.seller_name)} | التوقيع: <code>${bcEsc((e.record_hash||'').slice(0,16))}...</code></div></div>${canAct ? `<div style="display:flex;gap:5px;flex-wrap:wrap;"><button type="button" class="bc-btn bc-btn-grn" style="padding:5px 9px;font-size:.76rem;" onclick="bcReleaseEscrow('${bcEsc(e.escrow_id)}')">🔓 تحرير بـ OTP</button><button type="button" class="bc-btn bc-btn-red" style="padding:5px 9px;font-size:.76rem;" onclick="bcDisputeEscrow('${bcEsc(e.escrow_id)}')">⚖️ نزاع</button></div>` : ''}</div>`;
    }).join('');
  } catch (e) {}
}
async function bcCreateEscrow() {
  const payload = {
    deal_code: document.getElementById('bc-esc-code')?.value || '', item_desc: document.getElementById('bc-esc-item')?.value || '',
    seller_name: document.getElementById('bc-esc-seller')?.value || '', seller_phone: document.getElementById('bc-esc-phone')?.value || '',
    amount: Number(document.getElementById('bc-esc-amt')?.value || 0), currency: document.getElementById('bc-esc-cur')?.value || 'SDG',
    deposit_ref: document.getElementById('bc-esc-ref')?.value || ''
  };
  const r = await fetch('api/bourse_escrow_engine.php?action=create_escrow', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) }).then(x => x.json()).catch(() => null);
  if (r && r.success) {
    const b = document.getElementById('bc-esc-otp-banner');
    if (b) { b.style.display = 'block'; b.innerHTML = `🔐 تم قفل عقد الضمان <b>${bcEsc(r.escrow.escrow_id)}</b> بنجاح — كود التحرير السري (OTP): <span style="font-size:1.35rem;color:#fde047;letter-spacing:3px;">${bcEsc(r.release_otp_once)}</span><div style="font-size:.8rem;margin-top:4px;">احتفظ بهذا الكود ولا تسلمه إلا بعد الاستلام والوزن الفعلي!</div>`; }
    bcLoadEscrows();
  } else if (window.showToast) window.showToast(r?.error || 'يرجى إدخال وصف البضاعة والمبلغ', 'error');
}
async function bcReleaseEscrow(escId) {
  const otp = prompt('أدخل كود التحرير السري (6 أرقام OTP) لتأكيد الاستلام وتحرير المبلغ للبائع:');
  if (!otp) return;
  const r = await fetch('api/bourse_escrow_engine.php?action=release_escrow', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ escrow_id: escId, otp }) }).then(x => x.json()).catch(() => null);
  if (r && r.success) { if (window.showToast) window.showToast('✅ تم التحقق من الكود وتحرير مبلغ الضمان بنجاح', 'success'); bcLoadEscrows(); }
  else alert(r?.error || 'كود OTP غير صحيح');
}
async function bcDisputeEscrow(escId) {
  const reason = prompt('اكتب سبب النزاع لإحالة العقد فوراً للتحكيم الأعلى في SaaS:');
  if (!reason) return;
  const r = await fetch('api/bourse_escrow_engine.php?action=dispute_escrow', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ escrow_id: escId, reason }) }).then(x => x.json()).catch(() => null);
  if (r && r.success) { if (window.showToast) window.showToast('⚖️ تم تجميد المبلغ وإحالة النزاع لتحكيم SaaS', 'warning'); bcLoadEscrows(); }
}
async function bcLoadAuctions() {
  const aBox = document.getElementById('bc-auc-list'), pBox = document.getElementById('bc-pool-list');
  if (!aBox || !pBox) return;
  try {
    const d = await fetch('api/bourse_auctions_engine.php?action=list').then(r => r.json());
    if (!d || !d.success) return;
    const aucs = d.auctions || [], pools = d.pools || [];
    aBox.innerHTML = !aucs.length ? '<div style="opacity:.75;font-weight:700;">لا توجد مزادات عكسية حالياً — أطلق أول مزاد سري من الأعلى!</div>' : aucs.map(a => {
      const isOpen = a.status === 'open';
      const scLbl = a.scope === 'private_suppliers' ? '🏢 خاص بموردي شركتي' : '🌐 موردي البورصة العامة';
      const winHtml = a.winner_bid ? `<div style="margin-top:5px;padding:6px 8px;border-radius:8px;background:rgba(16,185,129,.18);border:1px solid #34d399;font-size:.8rem;font-weight:900;">🏆 الفائز بفرز الذكاء الاصطناعي: ${bcEsc(a.winner_bid.supplier_name)} — السعر: ${Number(a.winner_bid.price).toLocaleString()} (جدارة ${a.winner_bid.ai_score}%) ${a.is_my_auction ? `<button type="button" class="bc-btn bc-btn-pri" style="padding:3px 8px;font-size:.73rem;margin-right:6px;" onclick="bcPrefillEscrow('${bcEsc(a.code)}','${bcEsc(a.title).replace(/'/g,'')}','${bcEsc(a.winner_bid.supplier_name||'').replace(/'/g,'')}','${bcEsc(a.winner_bid.supplier_phone||'')}')">🛡️ تحويل لضمان Escrow</button>` : ''}</div>` : '';
      const colWarn = a.collusion_alert ? '<span style="color:#f43f5e;font-size:.75rem;font-weight:900;"> 🚨 تنبيه AI: تطابق أسعار مشبوه</span>' : '';
      return `<div class="bc-list-item" style="flex-direction:column;align-items:stretch;gap:5px;"><div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px;"><span style="font-weight:900;color:#fde047;">⚡ ${bcEsc(a.code)} • ${scLbl} • ${isOpen ? '🟢 مفتوح (' + Math.ceil((a.remaining_sec||0)/60) + ' د)' : '🔒 مغلق'}</span><span style="font-size:.8rem;color:#7dd3fc;font-weight:900;">📩 المظاريف السرية: ${a.bids_count || 0}${colWarn}</span></div><b>${bcEsc(a.title)}</b>${winHtml}<div style="display:flex;gap:6px;flex-wrap:wrap;">${isOpen ? `<button type="button" class="bc-btn bc-btn-pri" style="padding:5px 10px;font-size:.78rem;" onclick="bcSubmitBid('${bcEsc(a.id)}')">🔐 تقديم مظروف سري</button>` : ''}${isOpen && a.is_my_auction ? `<button type="button" class="bc-btn bc-btn-amb" style="padding:5px 10px;font-size:.78rem;" onclick="bcCloseAuction('${bcEsc(a.id)}')">🤖 إغلاق وفرز بالذكاء الاصطناعي</button>` : ''}</div></div>`;
    }).join('');
    pBox.innerHTML = !pools.length ? '<div style="opacity:.75;font-weight:700;">لا توجد تجمعات جماعية حالياً — افتح أول تجمع للحصول على سعر المصنع!</div>' : pools.map(p => {
      const done = p.status === 'filled_ready';
      return `<div class="bc-list-item" style="flex-direction:column;align-items:stretch;gap:6px;"><div style="display:flex;justify-content:space-between;flex-wrap:wrap;"><span style="font-weight:900;color:#38bdf8;">🤝 ${bcEsc(p.code)} — ${bcEsc(p.title)}</span><span style="font-weight:900;color:${done ? '#34d399' : '#fde047'};">${done ? '✅ اكتمل 100% (جاهز للمصنع)' : p.progress_pct + '% (' + p.collected_qty + '/' + p.target_qty + ' ' + bcEsc(p.unit) + ')'}</span></div><div style="height:9px;border-radius:999px;background:rgba(15,23,42,.7);overflow:hidden;"><div style="height:100%;width:${p.progress_pct}%;background:linear-gradient(90deg,#0284c7,#10b981);"></div></div><div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;font-size:.79rem;opacity:.9;"><span>👥 المشاركون (بهويات سرية): <b>${p.participants_count}</b> | متبقي: <b>${p.remaining_qty} ${bcEsc(p.unit)}</b></span>${!done ? `<button type="button" class="bc-btn bc-btn-grn" style="padding:4px 10px;font-size:.78rem;" onclick="bcJoinPool('${bcEsc(p.id)}','${bcEsc(p.unit)}')">➕ انضمام بكميتي</button>` : ''}</div></div>`;
    }).join('');
  } catch (e) {}
}
async function bcCreateAuction() {
  const title = (document.getElementById('bc-auc-title')?.value || '').trim();
  if (!title) return;
  const r = await fetch('api/bourse_auctions_engine.php?action=create_auction', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ title, scope: document.getElementById('bc-auc-scope')?.value, duration_min: Number(document.getElementById('bc-auc-dur')?.value || 15), max_price: Number(document.getElementById('bc-auc-max')?.value || 0), sector: (bcCfg.selected_sectors && bcCfg.selected_sectors[0]) || 'rebar' }) }).then(x => x.json()).catch(() => null);
  if (r && r.success) { document.getElementById('bc-auc-title').value = ''; bcLoadAuctions(); if (window.showToast) window.showToast('⚡ تم إطلاق المزاد العكسي السري بنجاح', 'success'); }
}
async function bcSubmitBid(aucId) {
  const p = prompt('أدخل أقل سعر لديك في مظروف سري مشفر (لا يراه أي منافس):');
  if (!p || isNaN(Number(p))) return;
  const r = await fetch('api/bourse_auctions_engine.php?action=submit_bid', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ auction_id: aucId, price: Number(p) }) }).then(x => x.json()).catch(() => null);
  if (r && r.success) { bcLoadAuctions(); if (window.showToast) window.showToast('🔐 تم تشفير وحفظ مظروفك السري بنجاح', 'success'); }
  else alert(r?.error || 'تعذر تقديم المظروف');
}
async function bcCloseAuction(aucId) {
  const r = await fetch('api/bourse_auctions_engine.php?action=close_and_rank', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ auction_id: aucId }) }).then(x => x.json()).catch(() => null);
  if (r && r.success) { bcLoadAuctions(); if (window.showToast) window.showToast('🤖 تم إغلاق المزاد وفرز الفائز بالذكاء الاصطناعي', 'success'); }
}
async function bcCreatePool() {
  const title = (document.getElementById('bc-pool-title')?.value || '').trim();
  const target_qty = Number(document.getElementById('bc-pool-target')?.value || 0);
  if (!title || target_qty <= 0) return;
  const r = await fetch('api/bourse_auctions_engine.php?action=create_pool', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ title, target_qty, unit: document.getElementById('bc-pool-unit')?.value || 'طن', initial_qty: Number(document.getElementById('bc-pool-init')?.value || 0), target_price: Number(document.getElementById('bc-pool-price')?.value || 0), sector: (bcCfg.selected_sectors && bcCfg.selected_sectors[0]) || 'rebar' }) }).then(x => x.json()).catch(() => null);
  if (r && r.success) { document.getElementById('bc-pool-title').value = ''; bcLoadAuctions(); if (window.showToast) window.showToast('🤝 تم فتح التجمع الجماعي بنجاح', 'success'); }
}
async function bcJoinPool(pid, unit) {
  const q = prompt('أدخل الكمية التي تريد حجزها (' + unit + ') — هويتك محجوبة تماماً عن بقية التجار:');
  if (!q || isNaN(Number(q))) return;
  const r = await fetch('api/bourse_auctions_engine.php?action=join_pool', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ pool_id: pid, qty: Number(q) }) }).then(x => x.json()).catch(() => null);
  if (r && r.success) { bcLoadAuctions(); if (window.showToast) window.showToast('✅ تم تسجيل كميتك في التجمع الجماعي بسرية تامة', 'success'); }
}
async function bcWaAction(op) {
  const stEl = document.getElementById('bc-wa-status');
  const qrBox = document.getElementById('bc-wa-qr-box');
  const qrImg = document.getElementById('bc-wa-qr-img');
  try {
    const r = await fetch('api/market_broker_ticker.php?action=internal_wa_proxy&op=' + encodeURIComponent(op));
    const d = await r.json();
    if (d.offline) { stEl.textContent = '⚠️ خدمة الواتساب غير مشغّلة محلياً'; stEl.style.background = '#991b1b'; qrBox.style.display = 'none'; return; }
    const connected = d.status === 'CONNECTED' || d.connected === true;
    if (connected) {
      stEl.textContent = '✅ متصل (' + (d.phoneNumber || d.phone || d.session) + ')';
      stEl.style.background = '#065f46';
      qrBox.style.display = 'none';
    } else if (d.qr || d.qrCode) {
      stEl.textContent = '📷 جاهز للمسح — امسح كود QR';
      stEl.style.background = '#d97706';
      const rawQr = d.qrCode || d.qr;
      qrImg.src = rawQr.startsWith('http') || rawQr.startsWith('data:') ? rawQr : ('https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' + encodeURIComponent(rawQr));
      qrBox.style.display = 'block';
    } else {
      stEl.textContent = '⚪ غير مربوط (' + (d.status || 'DISCONNECTED') + ')';
      stEl.style.background = '#334155';
      qrBox.style.display = 'none';
      if (op === 'generate_qr') setTimeout(() => bcWaAction('qr'), 2000);
    }
  } catch (e) { stEl.textContent = '⚠️ تعذر الفحص'; }
}
async function bcRefreshAll() {
  try {
    const [rCfg, rList] = await Promise.all([
      fetch('api/market_broker_ticker.php?action=get_internal_cfg').then(r => r.json()),
      fetch('api/market_broker_ticker.php?action=list').then(r => r.json())
    ]);
    if (rCfg && rCfg.cfg) {
      bcCfg = rCfg.cfg;
      document.querySelectorAll('.bc-mode-btn').forEach(b => b.classList.toggle('active', b.dataset.mode === bcCfg.display_mode));
      const labels = { both: '🌐+🏢 البورصتين معاً', external: '🌐 الخارجية فقط', internal: '🏢 الداخلية فقط', off: '🙈 متوقفة ومخفية' };
      document.getElementById('bc-mode-badge').textContent = labels[bcCfg.display_mode] || bcCfg.display_mode;
      document.getElementById('bc-int-color').value = bcCfg.internal_color || '#38bdf8';
      const authArr = Array.isArray(bcCfg.internal_allowed_senders) ? bcCfg.internal_allowed_senders : [];
      for (let i = 1; i <= 6; i++) {
        const ae = document.getElementById('bc-int-auth-' + i);
        if (ae) ae.value = authArr[i - 1] || '';
      }
      bcUpdatePreview();
      bcRenderMarketPills();
      bcRenderSectorPills();
      const glbChk = document.getElementById('bc-show-global');
      const locChk = document.getElementById('bc-show-local');
      const intChk = document.getElementById('bc-show-internal');
      if (glbChk) glbChk.checked = (bcCfg.show_global_bourse !== false);
      if (locChk) locChk.checked = (bcCfg.show_local_bourse !== false);
      if (intChk) intChk.checked = (bcCfg.show_internal_bourse !== false);
      bcUpdateModeBadgeUi();
      const custInp = document.getElementById('bc-custom-sector');
      if (custInp) custInp.value = bcCfg.custom_sector_query || '';
      bcRenderInternal(rCfg.items || []);
    }
    if (rList && rList.success) {
      bcRenderExternal(rList.items || []);
      const gStrip = document.getElementById('bc-global-live-strip');
      if (gStrip) {
        const gArr = rList.global_benchmarks || [];
        gStrip.innerHTML = gArr.length
          ? gArr.map(g => `<span style="padding:5px 10px;border-radius:9px;background:rgba(5,150,105,.18);border:1.5px solid #10b981;font-weight:900;font-size:.82rem;">🌍 ${bcEsc(g.text)}</span>`).join('')
          : '<span style="opacity:.75;font-size:.84rem;font-weight:700;">مؤشرات البورصة العالمية والمصرية متوقفة حالياً — ضع علامة صح أعلاه لإظهارها.</span>';
      }
    }
  } catch (e) {}
  bcUpdateModeBadgeUi();
  bcSetSpeed(localStorage.getItem('magaiees_broker_speed_px') || 48);
  bcRenderMarketPills();
  bcRenderSectorPills();
  bcWaAction('status');
}
async function bcRefreshLiveGlobalStrip() {
  try {
    const r = await fetch('api/market_broker_ticker.php?action=list&_t=' + Date.now()).then(x => x.json());
    const gStrip = document.getElementById('bc-global-live-strip');
    if (gStrip && r && r.success) {
      const gArr = r.global_benchmarks || [];
      gStrip.innerHTML = gArr.length
        ? gArr.map(g => `<span style="padding:5px 10px;border-radius:9px;background:rgba(5,150,105,.18);border:1.5px solid #10b981;font-weight:900;font-size:.82rem;">🌍 ${bcEsc(g.text)}</span>`).join('')
        : '<span style="opacity:.75;font-size:.84rem;font-weight:700;">مؤشرات البورصة العالمية والمصرية متوقفة حالياً — ضع علامة صح أعلاه لإظهارها.</span>';
    }
  } catch (e) {}
}
const bcSlides = [
  { t: '1. منظومة الطبقات الثلاث والتحكم المستقل لصاحب المنشأة', d: 'يملك صاحب المنشأة 3 مفاتيح إظهار وإخفاء مستقلة: البورصة العالمية لمؤشرات مجاله، والبورصة المحلية لعروض وطلبات السوق، والبورصة الداخلية لنشرات وتنويهات موظفيه — فيُظهر الكل معاً أو أي طبقة وحدها أو يُخفيها بضغطة زر.' },
  { t: '2. العزل القطاعي الصارم (15 قطاعاً محلياً وعالمياً)', d: 'عندما تختار قطاعك بدقة مثل حديد التسليح فقط، يُحجب تلقائياً الأسمنت والأبواب والألومنيوم عن شاشتك في البورصتين المحلية والعالمية معاً، وتظهر لك فقط فرص ومؤشرات نشاطك الحقيقي.' },
  { t: '3. البورصة الداخلية (نشرات الموظفين + قفل الـ 6 أرقام)', d: 'قناة مغلقة لمنشأتك بواتساب مستقل عن واتساب العملاء؛ تبث فيها الإجازات والعطل ومواعيد الدوام وسعر الدولار اليومي، وتحصر النشر فيها على 6 أرقام إدارة معتمدة فقط.' },
  { t: '4. التصنيف الذكي بالذكاء الاصطناعي والصور', d: 'أرسل الصنف مع السعر (أو كلمة عرض) فيُصنّف فوراً كعرض بيع أخضر، وأرسله من غير سعر (أو كلمة مطلوب) فيُصنّف كطلب شراء برتقالي؛ وإذا أرسلت صورة تسعيرة يقرأها الذكاء البصري آلياً.' },
  { t: '5. قناة الإعلانات والدعاية والأخبار التجارية', d: 'يعمل الشريط الموحد أيضاً كقناة أخبار وإعلانات تجارية حية مثل التلفزيون تجمع كل التجار وتتيح بث الإعلانات الممولة والأخبار العاجلة بشارة ذهبية وتواصل مباشر.' },
  { t: '6. مؤشر وأرشيف الأسعار التاريخي بالرسم البياني', d: 'يحفظ النظام يومياً أدنى ومتوسط وأعلى سعر لكل قطاع ولكل صنف لوحده، ويعرض لك رسماً بيانياً بأسهم الطلوع والنزول وتوقع الذكاء الاصطناعي ودرجة استقرار الحوكمة.' },
  { t: '7. الضمان المالي المشفر (Escrow) وإثبات المخزون وفرز الثقة', d: 'يُحجز مبلغ الصفقة في عقد ضمان مشفر بسلسلة HMAC-SHA256 ولا يُحرّر للبائع إلا بكود OTP سري من 6 أرقام بعد الاستلام والوزن؛ كما يفحص الذكاء الاصطناعي مخزون ERP الحقيقي ليمنح شارة مخزون موثق ويكشف العروض الوهمية.' },
  { t: '8. المشاركة عبر الواتساب للتجار خارج النظام', d: 'أي تاجر خارج النظام يشارك مباشرة بالواتساب: أرسل «ع» للعروض، «ط» للطلبات، «طلب عام» للشريط، «مزاد سري» للمنافسة السرية، «عرض سري» للخصوصية، «تم» للإغلاق، «اشتراك» للتنبيهات، و«شرح» للدليل.' },
  { t: '9. المزاد العكسي السري والتجميع الجماعي (للمستخدم الجديد)', d: 'عندما تحتاج أقل سعر في السوق خلال 15 دقيقة أرسل «مزاد سري» فيتنافس الموردون بمظاريف مشفرة دون أن يرى أحد سعر الآخر ويختار الذكاء الاصطناعي الفائز الجاد؛ ولصغار التجار يدمج التجميع الجماعي كمياتهم بسرية حتى 100% ليحصلوا على سعر المصنع!' },
  { t: '10. اختيار البورصات والأسواق + القائمة المنسدلة لمواد البناء (21 تصنيفاً)', d: 'اختر بضغطة زر البورصات التي تريد عرضها: العالمية أو المصرية أو الخليجية أو التركية أو الصينية أو الجميع، وحدّد تخصصك من قائمة منسدلة منظّمة تشمل 21 تصنيفاً لكل مواد البناء من الحديد والعوازل والخرسانة حتى التكييف والكهرباء والسباكة والمارسيليا.' },
  { t: '11. رادار سحب سعر الدولار والعملات الصامت من مجموعات الواتساب', d: 'أدخل رقم البورصة في مجموعة الصرافة ليقرأ الدولار والريال والدرهم والمصري بصمت تام بدون إرسال أي رد للمجموعة، مع قائمة أرقام موثوقة وحماية ذكية تمنع أي قفزة خاطئة، وتحديث حي لشريط البورصة وسعر الصرف.' },
  { t: '12. البث التلقائي للـ 50 قناة سوشيال ميديا + التحكم بالساعات في SaaS', d: 'من لوحة SaaS تُفعّل البث التلقائي لـ 10 صفحات فيسبوك و10 إنستغرام و10 تيك توك و10 مجموعات واتساب و10 مجموعات فيسبوك، مع ضبط ساعات فتح وإغلاق التداول اليومي وصلاحية العروض بالساعات والعزل الصارم للقطاعات.' },
  { t: '13. مركز الأرشيف الشامل وتفريغ المساحة (بالزمن أو بالحجم)', d: 'أيقونة الأرشيف المستقلة في الضبط وSaaS والبورصة تجمع أرشيف البورصة والإشعارات والمزادات والسجلات وتعرض المساحة المستهلكة، مع حرية الحذف اليدوي أو التنظيف الآلي حسب الزمن (أسبوع إلى 6 شهور) أو الحجم (50 ميجا حتى 10 جيجا) أو إيقاف الأرشفة بالكامل.' }
];
let bcSlideIdx = 0, bcWalkTimer = null;
function bcSpeakText(txt) {
  try {
    if (!('speechSynthesis' in window)) return;
    window.speechSynthesis.cancel();
    const clean = String(txt || '').replace(/^\s*\d+\s*[\.\-\)]\s*/gm, '').replace(/[\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}]/gu, '').replace(/\s+/g, ' ').trim();
    const u = new SpeechSynthesisUtterance(clean);
    u.lang = 'ar-SA'; u.rate = 0.96;
    window.speechSynthesis.speak(u);
  } catch (e) {}
}
function bcStopSpeak() { try { if (bcWalkTimer) { clearInterval(bcWalkTimer); bcWalkTimer = null; } if ('speechSynthesis' in window) window.speechSynthesis.cancel(); } catch (e) {} }
function bcSpeakGuide() {
  bcSpeakText(bcSlides.map(s => s.t + '. ' + s.d).join(' ... '));
  if (window.showToast) window.showToast('🔊 بدأ تشغيل الشرح الصوتي الكامل للبورصة', 'info');
}
function bcRenderSlide() {
  const s = bcSlides[bcSlideIdx];
  document.getElementById('bc-vid-step').textContent = `المشهد ${bcSlideIdx + 1} / ${bcSlides.length}`;
  document.getElementById('bc-vid-body').innerHTML = `<div style="font-size:1.18rem;font-weight:900;color:#38bdf8;">🎬 ${s.t}</div><div style="font-size:1rem;font-weight:700;line-height:1.85;color:#f8fafc;">${s.d}</div>`;
  bcSpeakText(s.t + '. ' + s.d);
}
function bcStartWalkthrough() {
  bcSlideIdx = 0;
  document.getElementById('bc-video-stage').style.display = 'block';
  bcRenderSlide();
}
function bcStepWalk(delta) {
  bcSlideIdx = (bcSlideIdx + delta + bcSlides.length) % bcSlides.length;
  bcRenderSlide();
}
function bcCopyWaGuide() {
  const txt = "🏛️ *دليل المشاركة في «بورصة السيطرة التجارية» عبر الواتساب (بدون أي تطبيق):*\n\n"
    + "🟢 *لنشر عرض بيع:* اكتب (ع / عرض) أو أرسل الصنف مع السعر مباشرة، مثال: _15 طن سيخ 4 لينية بـ 570_\n"
    + "🟠 *لنشر طلب شراء:* اكتب (ط / طلب / مطلوب) أو أرسل الصنف من غير سعر، مثال: _20 طن أسمنت عطبرة_\n"
    + "📸 *بالصورة:* أرسل صورة فاتورة أو ورقة أسعار ليقرأها الذكاء الاصطناعي وينشرها تلقائياً\n"
    + "📊 *الاستعلام:* أرسل *ع* للعروض | *ط* للطلبات | *شرح* للدليل\n"
    + "🔒 *الخصوصية والإغلاق:* *عرض سري* | *اخفي رقمي* | *اخفي اسمي* | *تم* لإغلاق إعلانك فوراً | *اشتراك* للتنبيهات التلقائية";
  navigator.clipboard?.writeText(txt).then(() => { if (window.showToast) window.showToast('📲 تم نسخ دليل الواتساب جاهزاً للمشاركة مع التجار', 'success'); });
}
async function bcRunLiveAi(inId, outId) {
  const q = (document.getElementById(inId)?.value || '').trim();
  const box = document.getElementById(outId);
  if (!q || !box) return;
  box.style.display = 'block';
  box.textContent = '🤖 جاري التحليل عبر محرك الذكاء الاصطناعي للبورصة...';
  try {
    const r = await fetch('api/market_broker_ticker.php?action=ai_bourse_ask', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ question: q }) });
    const d = await r.json();
    box.textContent = (d && d.answer) ? d.answer : 'تعذر الاتصال بمحرك الذكاء الاصطناعي حالياً.';
  } catch (e) { box.textContent = '⚠️ حدث خطأ أثناء استدعاء محرك الذكاء الاصطناعي.'; }
}
function bcQuickAi(promptTxt) {
  const el = document.getElementById('bc-ai-pro-q');
  if (el) el.value = promptTxt;
  bcRunLiveAi('bc-ai-pro-q', 'bc-ai-pro-ans');
}
async function bcLoadPriceHistory(secKey) {
  const sel = document.getElementById('bc-hist-sector');
  if (sel && !sel.options.length) sel.innerHTML = bcSectorCatalog.map(([k, lbl]) => `<option value="${k}">${lbl}</option>`).join('');
  const targetSec = secKey || (sel?.value) || (Array.isArray(bcCfg.selected_sectors) && bcCfg.selected_sectors[0]) || 'rebar';
  if (sel) sel.value = targetSec;
  const itemF = (document.getElementById('bc-hist-item')?.value || '').trim();
  const kpiEl = document.getElementById('bc-hist-kpis'), fcEl = document.getElementById('bc-hist-forecast'), chEl = document.getElementById('bc-hist-chart');
  if (!chEl) return;
  try {
    const d = await fetch('api/market_broker_ticker.php?action=price_history_chart&sector=' + encodeURIComponent(targetSec) + '&item_filter=' + encodeURIComponent(itemF)).then(r => r.json());
    if (!d || !d.success) return;
    const pts = Array.isArray(d.series) ? d.series : [], lat = d.latest, g = d.global || {};
    const arrow = !lat ? '● مستقر' : (lat.dir === 'up' ? '▲ صاعد' : (lat.dir === 'down' ? '▼ هابط' : '● مستقر'));
    const arrClr = !lat ? '#94a3b8' : (lat.dir === 'up' ? '#f43f5e' : (lat.dir === 'down' ? '#10b981' : '#38bdf8'));
    if (kpiEl) {
      kpiEl.innerHTML =
        `<span style="padding:5px 10px;border-radius:9px;background:rgba(15,23,42,.68);border:1.4px solid ${arrClr};color:${arrClr};font-weight:900;font-size:.82rem;">${arrow} ${lat ? (lat.change_pct > 0 ? '+' : '') + lat.change_pct + '%' : ''}</span>` +
        `<span style="padding:5px 10px;border-radius:9px;background:rgba(15,23,42,.68);border:1.3px solid #38bdf8;font-weight:900;font-size:.82rem;">📊 المتوسط: ${lat ? Number(lat.avg).toLocaleString() : '—'} | 📉 ${lat ? Number(lat.min).toLocaleString() : '—'} — 📈 ${lat ? Number(lat.max).toLocaleString() : '—'}</span>` +
        `<span style="padding:5px 10px;border-radius:9px;background:rgba(6,78,59,.45);border:1.3px solid #34d399;color:#6ee7b7;font-weight:900;font-size:.82rem;">🌍 عالمي: ${g.global_price || '—'} ${g.unit || ''} (${g.trend || ''})</span>` +
        `<span style="padding:5px 10px;border-radius:9px;background:rgba(88,28,135,.4);border:1.3px solid #c084fc;color:#e9d5ff;font-weight:900;font-size:.82rem;">🛡️ استقرار الحوكمة: ${d.stability_score || 95}%</span>`;
    }
    if (fcEl) fcEl.textContent = '🤖 توقع الذكاء الاصطناعي (' + (itemF ? 'صنف: ' + itemF : d.sector_label) + '): ' + (d.ai_forecast || '');
    if (!pts.length) {
      chEl.innerHTML = `<div style="text-align:center;padding:28px 10px;color:#cbd5e1;font-weight:800;">📊 لا توجد عروض مُسعّرة بعد لـ <b>${bcEsc(itemF || d.sector_label)}</b> — بمجرد وصول أول عرض يُرسم المنحنى البياني وأسهم الطلوع والنزول آلياً.</div>`;
      return;
    }
    const vals = pts.map(p => Number(p.avg)), minV = Math.min(...vals) * 0.96, maxV = Math.max(...vals) * 1.04, span = Math.max(1, maxV - minV);
    const W = 680, H = 165, pad = 30;
    const coords = pts.map((p, i) => ({ x: pts.length === 1 ? W / 2 : (pad + (i * (W - pad * 2) / (pts.length - 1))), y: H - pad - ((Number(p.avg) - minV) / span) * (H - pad * 2), p }));
    const poly = coords.map(c => `${c.x.toFixed(1)},${c.y.toFixed(1)}`).join(' ');
    const dots = coords.map(c => {
      const dc = c.p.dir === 'up' ? '#f43f5e' : (c.p.dir === 'down' ? '#10b981' : '#38bdf8');
      const ar = c.p.dir === 'up' ? '▲' : (c.p.dir === 'down' ? '▼' : '●');
      return `<circle cx="${c.x.toFixed(1)}" cy="${c.y.toFixed(1)}" r="5" fill="${dc}" stroke="#fff" stroke-width="1.5"/>` +
             `<text x="${c.x.toFixed(1)}" y="${(c.y - 10).toFixed(1)}" text-anchor="middle" fill="${dc}" font-size="11" font-weight="900">${ar} ${Number(c.p.avg).toLocaleString()}</text>` +
             `<text x="${c.x.toFixed(1)}" y="${H - 6}" text-anchor="middle" fill="#94a3b8" font-size="10" font-weight="700">${c.p.date.slice(5)}</text>`;
    }).join('');
    chEl.innerHTML = `<svg viewBox="0 0 ${W} ${H}" style="width:100%;height:175px;display:block;"><polyline fill="none" stroke="#38bdf8" stroke-width="3" points="${poly}"/>${dots}</svg>`;
  } catch (e) { chEl.innerHTML = '⚠️ تعذر تحميل الرسم البياني.'; }
}
async function bcLoadRadar() {
  bcLoadPriceHistory();
  const mBox = document.getElementById('bc-radar-matches');
  const sBox = document.getElementById('bc-radar-sectors');
  const rBox = document.getElementById('bc-radar-risks');
  const gBox = document.getElementById('bc-radar-globals');
  if (!mBox || !sBox) return;
  try {
    const d = await fetch('api/market_broker_ticker.php?action=ai_market_radar').then(r => r.json());
    if (!d || !d.success) return;
    if (rBox) {
      const rks = d.risk_alerts || [];
      rBox.innerHTML = rks.map(rk => `<div class="bc-list-item" style="border-color:${rk.level==='high'?'#f43f5e':(rk.level==='medium'?'#f59e0b':'#10b981')};"><div><b>${rk.icon} ${bcEsc(rk.title)}</b><div style="font-size:.83rem;opacity:.9;">${bcEsc(rk.detail)}</div></div></div>`).join('');
    }
    if (gBox) {
      const glbs = d.global_benchmarks || [];
      gBox.innerHTML = glbs.map(g => `<div class="bc-list-item" style="margin:0;border-color:#10b981;"><div><div style="color:#34d399;font-weight:900;">🌍 ${bcEsc(g.sector_label)}</div><div style="font-size:.82rem;">${bcEsc(g.name)}</div><div style="font-size:.9rem;font-weight:900;color:#fde047;">${Number(g.price).toLocaleString()} ${bcEsc(g.unit)} <span style="color:#34d399;">${bcEsc(g.trend)}</span></div></div></div>`).join('');
    }
    const ms = d.matches || [];
    mBox.innerHTML = ms.length ? ms.map(m => `<div class="bc-list-item"><div><span style="color:#f59e0b;font-weight:900;">⚡ تطابق ${m.score}% (${bcEsc(m.sector)})</span><div style="font-size:.82rem;">🟢 عرض #${bcEsc(m.offer_code)}: ${bcEsc(m.offer_text)}</div><div style="font-size:.82rem;">🟠 طلب #${bcEsc(m.order_code)}: ${bcEsc(m.order_text)}</div></div></div>`).join('') : '<div style="opacity:.75;">لا توجد مطابقات فورية متقاطعة الآن — يعمل محرك المطابقة تلقائياً فور ورود عرض وطلب متشابهين.</div>';
    sBox.innerHTML = (d.sectors || []).map(s => `<div class="bc-list-item" style="padding:7px 10px;"><span>${bcEsc(s.label)}</span><span>🟢 ${s.offers} عرض | 🟠 ${s.orders} طلب${s.avg_price ? ' | متوسط: <b>' + Number(s.avg_price).toLocaleString() + '</b>' : ''}</span></div>`).join('');
  } catch (e) {}
}
function bcAskGuideAi() {
  bcRunLiveAi('bc-ai-q', 'bc-ai-ans');
}
document.addEventListener('DOMContentLoaded', () => {
  const tab = new URLSearchParams(location.search).get('tab');
  if (tab) {
    const btn = document.querySelector(`.bc-tab[onclick*="'${tab}'"]`);
    if (btn) bcSwitchTab(tab, btn);
  }
  bcRefreshAll();
});
</script>
</body>
</html>
