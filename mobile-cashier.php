<?php
if (file_exists(__DIR__ . '/db_bridge.php')) require_once __DIR__ . '/db_bridge.php';
if (file_exists(__DIR__ . '/mobile_auth_guard.php')) require_once __DIR__ . '/mobile_auth_guard.php';
$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
$viewMode = preg_replace('/[^a-z]/', '', strtolower((string)($_GET['mode'] ?? 'pos'))); // pos | cds | kds | catalog
$isPublicCatalog = ($viewMode === 'catalog' && !empty($_GET['t']) && !empty($_GET['sig']));
if (!$isPublicCatalog && function_exists('requireMobileAuth')) {
    requireMobileAuth($pdo, false);
}
$activeTid = $isPublicCatalog ? (int)$_GET['t'] : (function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo) : 0);
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
$catSig = htmlspecialchars((string)($_GET['sig'] ?? ''), ENT_QUOTES, 'UTF-8');
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<title>الكاشير العالمي الموحد — السيطرة ERP 2027</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
:root{--bg:#020617;--card:#0f172a;--card2:#17253d;--inp:#090f1f;--bdr:#334155;--txt:#ffffff;--mut:#94a3b8;--ok:#10b981;--gold:#f59e0b;--err:#ef4444;--sky:#0284c7;--vio:#7c3aed;--bw:2px}
html[data-mode="light"]{--bg:#F1F5F9;--card:#FFFFFF;--card2:#E2E8F0;--inp:#FFFFFF;--bdr:#0f172a;--txt:#090400;--mut:#334155;--ok:#047857;--gold:#b45309;--err:#be123c;--sky:#0369a1;--vio:#6d28d9;--bw:2.4px}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif;-webkit-tap-highlight-color:transparent}
body{background:var(--bg);color:var(--txt);min-height:100dvh;font-weight:900}
.hdr{position:sticky;top:0;z-index:50;background:var(--card);border-bottom:var(--bw) solid var(--bdr);padding:8px 12px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:8px}
.gem{width:36px;height:36px;border-radius:11px;background:linear-gradient(135deg,#10b981,#0284c7);color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;box-shadow:0 0 14px rgba(16,185,129,.45)}
.ibtn{border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:6px 10px;font-size:.8rem;font-weight:900;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
.ibtn.on{background:linear-gradient(135deg,#f59e0b,#d97706);color:#020617;border-color:#fbbf24}
.ibtn.ret-on{background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff;border-color:#fca5a5}
.nav6{display:flex;gap:6px;overflow-x:auto;padding:8px 12px;background:var(--card2);border-bottom:var(--bw) solid var(--bdr);scrollbar-width:none}
.nav6::-webkit-scrollbar{display:none}
.ntab{border:var(--bw) solid var(--bdr);background:var(--card);color:var(--txt);border-radius:12px;padding:7px 12px;font-size:.8rem;font-weight:900;cursor:pointer;white-space:nowrap}
.ntab.on{background:linear-gradient(135deg,#059669,#047857);color:#fff;border-color:#34d399}
.pos-layout{display:grid;grid-template-columns:1fr;gap:10px;padding:10px;max-width:1440px;margin:0 auto}
@media(min-width:920px){.pos-layout{grid-template-columns:1.45fr 1fr;align-items:start}}
.card{background:var(--card);border:var(--bw) solid var(--bdr);border-radius:18px;padding:12px;display:grid;gap:10px}
input,select,textarea{width:100%;background:var(--inp);color:var(--txt);border:var(--bw) solid var(--bdr);border-radius:11px;padding:8px 10px;font-size:.9rem;font-weight:900}
.cats{display:flex;gap:6px;overflow-x:auto;padding-bottom:3px;scrollbar-width:none}
.cats::-webkit-scrollbar{display:none}
.cchip{border:1.8px solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:999px;padding:5px 12px;font-size:.77rem;font-weight:900;cursor:pointer;white-space:nowrap}
.cchip.on{background:#0284c7;color:#fff;border-color:#38bdf8}
.igrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(132px,1fr));gap:8px;max-height:62vh;overflow-y:auto;padding-right:2px}
.itile{background:var(--card2);border:var(--bw) solid var(--bdr);border-radius:15px;padding:10px;cursor:pointer;display:flex;flex-direction:column;justify-content:space-between;gap:6px;min-height:96px;transition:transform .08s}
.itile:active{transform:scale(.96)}
.it-nm{font-size:.86rem;line-height:1.25}
.it-pr{font-family:monospace;font-size:.98rem;color:var(--ok)}
.it-st{font-size:.7rem;color:var(--mut);display:flex;justify-content:space-between}
.parks{display:grid;grid-template-columns:repeat(5,1fr);gap:5px}
.pbtn{border:1.8px solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:10px;padding:6px 3px;font-size:.75rem;font-weight:900;cursor:pointer;text-align:center}
.pbtn.on{border-color:#f59e0b;background:rgba(245,158,11,.2);color:#fbbf24}
html[data-mode="light"] .pbtn.on{color:#92400e;background:#fef3c7}
.cline{background:var(--card2);border:1.6px solid var(--bdr);border-radius:13px;padding:8px 10px;display:grid;gap:5px}
.ctop{display:flex;justify-content:space-between;align-items:center;gap:6px;font-size:.86rem}
.cctrl{display:flex;align-items:center;gap:5px;flex-wrap:wrap}
.qbtn{width:28px;height:28px;border-radius:8px;border:1.5px solid var(--bdr);background:var(--card);color:var(--txt);font-weight:900;cursor:pointer}
.btn{width:100%;border:none;border-radius:13px;padding:12px;font-size:.96rem;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:6px}
.b-pay{background:linear-gradient(135deg,#10b981,#047857);color:#fff;font-size:1.08rem;padding:14px}
.b-sky{background:linear-gradient(135deg,#0284c7,#0369a1);color:#fff}
.b-gold{background:linear-gradient(135deg,#f59e0b,#b45309);color:#fff}
.b-vio{background:linear-gradient(135deg,#7c3aed,#5b21b6);color:#fff}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.row3{display:grid;grid-template-columns:repeat(3,1fr);gap:7px}
.modal{position:fixed;inset:0;z-index:90;background:rgba(2,6,23,.85);display:none;align-items:center;justify-content:center;padding:12px}
.modal.open{display:flex}
.mbox{background:var(--card);border:2.5px solid #38bdf8;border-radius:22px;padding:16px;width:100%;max-width:480px;max-height:92vh;overflow-y:auto;display:grid;gap:10px}
.pill{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:999px;font-size:.73rem;font-weight:900}
.p-ok{background:rgba(16,185,129,.2);color:#10b981;border:1px solid #10b981}
.p-warn{background:rgba(245,158,11,.2);color:#f59e0b;border:1px solid #f59e0b}
@media print{body *{visibility:hidden}#printArea,#printArea *{visibility:visible}#printArea{position:fixed;inset:0;background:#fff;color:#000;padding:10px;width:80mm}}
</style>
</head>
<body>
<header class="hdr">
  <div class="brand">
    <div class="gem">🛒</div>
    <div>
      <div style="font-size:1.04rem"><?php echo $isPublicCatalog ? 'المتجر الرقمي والطلب الفوري' : 'الكاشير العالمي الموحد — السيطرة'; ?></div>
      <div style="font-size:.7rem;color:var(--mut)" id="subStatus"><?php echo $isPublicCatalog ? 'اختر أصنافك وأرسل الطلب مباشرة للكاشير والواتساب' : '0ms أوفلاين • 5 سلات • باركود الميزان • ولاء • شاشة الزبون • المخزن • تأكيد'; ?></div>
    </div>
  </div>
  <div style="display:flex;gap:5px;align-items:center;flex-wrap:wrap">
    <button type="button" class="ibtn" id="fxToggleBtn" onclick="toggleCurrency()">ج.س ⇄ $</button>
    <?php if (!$isPublicCatalog): ?>
    <button type="button" class="ibtn" id="retModeBtn" onclick="toggleReturnMode()">↩ مرتجع</button>
    <button type="button" class="ibtn" onclick="toggleProfitEye()" title="إظهار/إخفاء رادار الربح اللحظي للمدير">👁 الربح</button>
    <a class="ibtn" href="mobile-takeed.php" style="border-color:#f59e0b;color:#fbbf24">✓ تأكيد</a>
    <a class="ibtn" href="mobile-dashboard.php">↩ الرئيسية</a>
    <?php endif; ?>
    <button type="button" class="ibtn" onclick="toggleTheme()">🌓</button>
  </div>
</header>

<?php if (!$isPublicCatalog): ?>
<nav class="nav6">
  <button type="button" class="ntab on" id="nt-pos" onclick="setMode('pos')">⚡ شاشة البيع (POS)</button>
  <button type="button" class="ntab" id="nt-inbox" onclick="setMode('inbox')">📲 طلبات الكتالوج والواتساب (<span id="catInboxCnt">0</span>)</button>
  <button type="button" class="ntab" id="nt-cds" onclick="setMode('cds')">🖥️ شاشة مواجهة الزبون (CDS)</button>
  <button type="button" class="ntab" id="nt-kds" onclick="setMode('kds')">📦 شاشة تجهيز المخزن (KDS)</button>
  <button type="button" class="ntab" id="nt-catalog_cfg" onclick="setMode('catalog_cfg')">🌐 رابط الكتالوج الرقمي</button>
  <button type="button" class="ntab" id="nt-shift" onclick="setMode('shift')">🔒 الجرد الأعمى وإغلاق الوردية</button>
</nav>
<?php endif; ?>

<!-- 1. SUPER REGISTER VIEW (POS + PUBLIC CATALOG) -->
<div id="view-pos" class="pos-layout">
  <!-- RIGHT/TOP: TOUCH GRID + BARCODE + SCALE DECODER -->
  <section class="card">
    <div style="display:flex;gap:6px">
      <input id="qItem" placeholder="🔍 امسح الباركود أو باركود الميزان (20xxxx) أو ابحث بالاسم..." oninput="renderGrid()" onkeydown="if(event.key==='Enter')handleBarcodeEnter(this.value)">
      <?php if (!$isPublicCatalog): ?>
      <button type="button" class="ibtn" onclick="openQuickItemModal()" title="إضافة صنف فوري">+ صنف</button>
      <button type="button" class="ibtn" onclick="addFreeAmountItem()" title="مبلغ حر سريع">+ حر</button>
      <?php endif; ?>
    </div>
    <div id="catBar" class="cats"></div>
    <div id="itemGrid" class="igrid"></div>
  </section>

  <!-- LEFT/BOTTOM: 5 PARKED CARTS + LIVE CART + LOYALTY + PROFIT + PAY -->
  <section class="card">
    <?php if (!$isPublicCatalog): ?>
    <div class="parks" id="parkBar"></div>
    <div class="row2">
      <select id="selCust" onchange="onSelectCustomer()"><option value="CASH-CUST|عميل نقدي|">👤 عميل نقدي سريع</option></select>
      <input id="inCustPhone" dir="ltr" placeholder="هاتف العميل (لنقاط الولاء)" oninput="refreshLoyaltyBadge()">
    </div>
    <div style="display:flex;justify-content:space-between;align-items:center;font-size:.76rem">
      <span id="loyaltyInfo" class="pill p-warn">🎁 نقاط الولاء: 0 نقطة</span>
      <span id="profitInfo" class="pill p-ok" style="display:none">📈 صافي الربح: 0</span>
    </div>
    <?php else: ?>
    <div class="row2">
      <input id="catCustName" placeholder="اسمك الكريم">
      <input id="catCustPhone" dir="ltr" placeholder="رقم الواتساب / الهاتف">
    </div>
    <?php endif; ?>

    <div id="cartLines" style="display:grid;gap:6px;max-height:36vh;overflow-y:auto"></div>

    <?php if (!$isPublicCatalog): ?>
    <div class="row3">
      <div><small style="font-size:.7rem;color:var(--mut)">خصم مباشر</small><input id="inDisc" type="number" step="0.01" value="0" oninput="renderCart()"></div>
      <div><small style="font-size:.7rem;color:var(--mut)">استبدال نقاط</small><input id="inRedeem" type="number" step="1" value="0" oninput="renderCart()"></div>
      <div><small style="font-size:.7rem;color:var(--mut)">ضريبة %</small><input id="inTax" type="number" step="0.1" value="0" oninput="renderCart()"></div>
    </div>
    <?php endif; ?>

    <div style="background:var(--card2);border:2px solid #10b981;border-radius:15px;padding:10px 12px;display:flex;justify-content:space-between;align-items:center">
      <div>
        <div style="font-size:.75rem;color:var(--mut)" id="totLbl">الإجمالي النهائي المستحق</div>
        <div style="font-size:.74rem;color:#38bdf8;font-family:monospace" id="totAlt">$0.00</div>
      </div>
      <div style="font-size:1.55rem;font-family:monospace;color:var(--ok)" id="totMain">0 ج.س</div>
    </div>

    <?php if (!$isPublicCatalog): ?>
    <button type="button" class="btn b-pay" id="btnOpenPay" onclick="openPayModal()">💳 الدفع والاعتماد (نقد • بنكك/تأكيد • مقسّم • آجل)</button>
    <?php else: ?>
    <button type="button" class="btn b-pay" onclick="submitPublicCatalogOrder()">📲 إرسال الطلب فوراً للكاشير</button>
    <?php endif; ?>
  </section>
</div>

<?php if (!$isPublicCatalog): ?>
<!-- 2. KYTE-STYLE CATALOG & WHATSAPP ORDER INBOX -->
<div id="view-inbox" style="display:none;max-width:760px;margin:12px auto;padding:0 12px">
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center"><span>📲 طلبات الزبائن الواردة من الكتالوج الرقمي والواتساب</span><button class="ibtn" onclick="bootstrapCashier()">🔄 تحديث</button></div>
    <div id="inboxList" style="display:grid;gap:8px"></div>
  </div>
</div>

<!-- 3. LOYVERSE-STYLE CUSTOMER FACING DISPLAY (CDS) -->
<div id="view-cds" style="display:none;max-width:820px;margin:14px auto;padding:0 12px">
  <div class="card" style="text-align:center;padding:22px;border-color:#38bdf8">
    <div style="font-size:1.25rem;color:#38bdf8">👋 مرحباً بك — شاشة مراجعة فاتورة الزبون الحية (CDS)</div>
    <p style="font-size:.78rem;color:var(--mut)">افتح هذا التبويب على شاشة ثانية مواجهة للزبون على طاولة الكاشير لعرض الأصناف والمبلغ وباركود رفع إشعار التحويل البنكي لحظياً.</p>
    <div id="cdsItems" style="display:grid;gap:6px;text-align:right;margin:10px 0"></div>
    <div style="font-size:2.3rem;font-family:monospace;color:var(--ok)" id="cdsTotal">0 ج.س</div>
    <div style="font-size:1rem;color:#f59e0b;font-family:monospace" id="cdsUsd">$0.00</div>
    <div style="margin:10px auto 0;background:#fff;padding:10px;border-radius:16px;width:186px;border:3px solid #f59e0b">
      <img id="cdsTakeedQr" src="" alt="QR" style="width:160px;height:160px;display:block;margin:0 auto">
      <div style="color:#020617;font-size:.72rem;margin-top:4px">امسح لرفع إشعار بنكك/فوري لـ «تأكيد»</div>
    </div>
  </div>
</div>

<!-- 4. WAREHOUSE PICK & PACK DISPLAY (KDS) -->
<div id="view-kds" style="display:none;max-width:1024px;margin:12px auto;padding:0 12px">
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center"><span>📦 شاشة تجهيز وتسليم المستودع الخلفي (Warehouse KDS)</span><button class="ibtn" onclick="bootstrapCashier()">🔄 تحديث</button></div>
    <div id="kdsGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:10px"></div>
  </div>
</div>

<!-- 5. KYTE ONLINE CATALOG SHARE -->
<div id="view-catalog_cfg" style="display:none;max-width:560px;margin:14px auto;padding:0 12px">
  <div class="card" style="text-align:center">
    <div style="font-size:1.05rem">🌐 رابط وباركود متجرك الرقمي للطلب السريع (Kyte Engine)</div>
    <p style="font-size:.8rem;color:var(--mut);line-height:1.55">شارك هذا الرابط في مجموعات الواتساب وفيسبوك؛ يتصفح العميل الأصناف المتوفرة ويرسل طلبه لينزل جاهزاً في تبويب «طلبات الكتالوج» بضغطة واحدة!</p>
    <div style="background:#fff;padding:12px;border-radius:18px;width:210px;margin:0 auto;border:3px solid #10b981">
      <img id="catQrImg" src="" alt="Catalog QR" style="width:180px;height:180px;display:block;margin:0 auto">
    </div>
    <input id="catUrlInput" dir="ltr" readonly onclick="this.select()">
    <button type="button" class="btn b-sky" onclick="navigator.clipboard.writeText(document.getElementById('catUrlInput').value)">📋 نسخ رابط الكتالوج الرقمي للمتجر</button>
  </div>
</div>

<!-- 6. SQUARE-STYLE BLIND CASH DRAWER SHIFT Z-REPORT -->
<div id="view-shift" style="display:none;max-width:560px;margin:14px auto;padding:0 12px">
  <div class="card">
    <div style="font-size:1.05rem">🔒 إدارة وجرد درج النقدية الأعمى وإغلاق الوردية (Z-Report)</div>
    <div class="row2">
      <input id="shBranch" value="الفرع الرئيسي" placeholder="الفرع">
      <input id="shCashier" value="كاشير 1" placeholder="اسم الكاشير">
    </div>
    <div id="shiftOpenBox" style="display:grid;gap:8px">
      <input id="shOpenCash" type="number" step="0.01" placeholder="رصيد النقد الافتتاحي في الدرج (عهدة البداية)">
      <button type="button" class="btn b-sky" onclick="shiftAction('open')">🔓 فتح وردية كاشير جديدة</button>
    </div>
    <div id="shiftCloseBox" style="display:none;gap:8px">
      <div class="pill p-ok" id="shActiveBadge">وردية مفتوحة حالياً</div>
      <p style="font-size:.78rem;color:var(--mut)">الجرد الأعمى للحوكمة: عدّ النقد الفعلي الموجود في الدرج الآن وأدخله أدناه قبل رؤية الرصيد الدفتري لكشف أي عجز أو زيادة بدقة:</p>
      <input id="shCountedCash" type="number" step="0.01" placeholder="أدخل النقد الفعلي المعدود في الدرج الآن...">
      <button type="button" class="btn b-gold" onclick="shiftAction('close_blind')">🏛️ إغلاق الوردية وإصدار ختم المطابقة Z-Report</button>
    </div>
    <div id="shiftResult" style="font-size:.86rem;line-height:1.6"></div>
  </div>
</div>

<!-- PAYMENT & TA'KEED CHECKOUT MODAL -->
<div id="payModal" class="modal" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="mbox">
    <div style="display:flex;justify-content:space-between;align-items:center"><span>💳 إتمام الدفع والترحيل الذري للحسابات</span><button class="ibtn" onclick="document.getElementById('payModal').classList.remove('open')">✕</button></div>
    <div class="row2" style="grid-template-columns:repeat(4,1fr)">
      <button type="button" class="ibtn on" id="pm-cash" onclick="setPayMethod('cash')">💵 نقدي</button>
      <button type="button" class="ibtn" id="pm-bank" onclick="setPayMethod('bank')">🏦 بنكك/تأكيد</button>
      <button type="button" class="ibtn" id="pm-split" onclick="setPayMethod('split')">⚖️ مقسّم</button>
      <button type="button" class="ibtn" id="pm-credit" onclick="setPayMethod('credit')">📒 آجل</button>
    </div>
    <div id="pmCashWrap">
      <small style="color:var(--mut)">المبلغ النقدي المستلم من الزبون (أو اختر فئة سريعة بلمسة)</small>
      <input id="pmCashIn" type="number" step="0.01" oninput="calcChange()">
      <div style="display:flex;gap:5px;margin-top:5px;flex-wrap:wrap">
        <button type="button" class="ibtn" onclick="document.getElementById('pmCashIn').value=calcTotals().grand;calcChange()">بالضبط</button>
        <button type="button" class="ibtn" onclick="document.getElementById('pmCashIn').value=(parseFloat(document.getElementById('pmCashIn').value||0)+5000);calcChange()">+5,000</button>
        <button type="button" class="ibtn" onclick="document.getElementById('pmCashIn').value=(parseFloat(document.getElementById('pmCashIn').value||0)+10000);calcChange()">+10,000</button>
        <button type="button" class="ibtn" onclick="document.getElementById('pmCashIn').value=(parseFloat(document.getElementById('pmCashIn').value||0)+50000);calcChange()">+50,000</button>
      </div>
    </div>
    <div id="pmBankWrap" style="display:none;gap:7px">
      <div class="row2">
        <select id="pmBankKey"><option value="bankak">بنكك (الخرطوم)</option><option value="fawry">فوري FAW (فيصل)</option><option value="ocash">أوكاش OC (أم درمان)</option><option value="mashreg">المشرق / البلد / العقاري</option></select>
        <input id="pmBankAmt" type="number" step="0.01" placeholder="مبلغ التحويل البنكي">
      </div>
      <input id="pmBankRef" dir="ltr" placeholder="رقم العملية (>= 8 خانات لفحص «تأكيد» الفوري ضد التكرار)">
    </div>
    <div style="display:flex;justify-content:space-between;padding:8px 10px;border-radius:11px;background:var(--card2);font-size:.9rem">
      <span>الباقي للزبون / المتبقي آجل:</span><b id="pmChangeTxt" style="font-family:monospace;color:#38bdf8">0</b>
    </div>
    <div id="payErr" style="color:var(--err);font-size:.82rem"></div>
    <button type="button" class="btn b-pay" onclick="completeCheckout()">✓ اعتماد وترحيل للمخزن والأستاذ العام وطباعة</button>
  </div>
</div>

<!-- QUICK NEW ITEM MODAL -->
<div id="qItemModal" class="modal" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="mbox">
    <div style="display:flex;justify-content:space-between"><span>➕ تعريف صنف فوري للكاشير والمخزن</span><button class="ibtn" onclick="document.getElementById('qItemModal').classList.remove('open')">✕</button></div>
    <input id="qiName" placeholder="اسم الصنف">
    <div class="row2"><input id="qiPrice" type="number" step="0.01" placeholder="سعر البيع (ج.س)"><input id="qiCost" type="number" step="0.01" placeholder="التكلفة (لحساب الربح)"></div>
    <div class="row3"><input id="qiBar" dir="ltr" placeholder="الباركود"><input id="qiUnit" value="قطعة" placeholder="الوحدة"><input id="qiStock" type="number" step="0.01" value="0" placeholder="رصيد افتتاحي"></div>
    <button type="button" class="btn b-pay" onclick="saveQuickItem()">✓ حفظ الصنف وإضافته للشبكة فوراً</button>
  </div>
</div>
<?php endif; ?>

<div id="printArea" style="display:none"></div>

<script>
const TID = <?php echo (int)$activeTid; ?>;
const INIT_MODE = <?php echo json_encode($viewMode); ?>;
const IS_PUB_CAT = <?php echo $isPublicCatalog ? 'true' : 'false'; ?>;
const CAT_SIG = <?php echo json_encode($catSig); ?>;
const LS_CACHE = 'tenant_' + TID + '_super_cashier_cache';
const LS_PARKS = 'tenant_' + TID + '_super_cashier_parks';
const LS_OFF_SALES = 'tenant_' + TID + '_super_cashier_off_q';
const bc = ('BroadcastChannel' in window) ? new BroadcastChannel('alsaytara_cds_' + TID) : null;

let ITEMS = [], CUSTOMERS = [], LOYALTY = {}, FX = 2600, CUR = 'SDG', IS_RETURN = false, SHOW_PROFIT = false;
let ACTIVE_CAT = 'الكل', PARKS = [[], [], [], [], []], P_IDX = 0, PAY_METHOD = 'cash', ACTIVE_CAT_ORD_ID = null;

function fmt(n) { return Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }); }
function dispAmt(sdg) { return CUR === 'USD' ? ('$' + fmt(sdg / FX)) : (fmt(sdg) + ' ج.س'); }

function initTheme() {
  const m = localStorage.getItem('magaies_takeed_mode') || 'dark';
  document.documentElement.setAttribute('data-mode', m);
  try { const sv = JSON.parse(localStorage.getItem(LS_PARKS) || 'null'); if (Array.isArray(sv) && sv.length === 5) PARKS = sv; } catch (e) {}
  try { const cc = JSON.parse(localStorage.getItem(LS_CACHE) || '{}'); if (cc.items) ITEMS = cc.items; if (cc.fx) FX = cc.fx; } catch (e) {}
}
function toggleTheme() {
  const n = document.documentElement.getAttribute('data-mode') === 'light' ? 'dark' : 'light';
  document.documentElement.setAttribute('data-mode', n);
  localStorage.setItem('magaies_takeed_mode', n);
}
function toggleCurrency() { CUR = (CUR === 'SDG') ? 'USD' : 'SDG'; renderGrid(); renderCart(); }
function toggleReturnMode() {
  IS_RETURN = !IS_RETURN;
  const b = document.getElementById('retModeBtn');
  if (b) b.classList.toggle('ret-on', IS_RETURN);
  document.getElementById('totLbl').textContent = IS_RETURN ? '↩ إجمالي مرتجع المبيعات (يعمل أوفلاين وأونلاين)' : 'الإجمالي النهائي المستحق';
  renderCart();
}
function toggleProfitEye() { SHOW_PROFIT = !SHOW_PROFIT; document.getElementById('profitInfo').style.display = SHOW_PROFIT ? 'inline-flex' : 'none'; renderCart(); }

function setMode(m) {
  ['pos','inbox','cds','kds','catalog_cfg','shift'].forEach(k => {
    const v = document.getElementById('view-' + k), t = document.getElementById('nt-' + k);
    if (v) v.style.display = (k === m) ? (k === 'pos' ? 'grid' : 'block') : 'none';
    if (t) t.classList.toggle('on', k === m);
  });
  if (m === 'cds') refreshCdsScreen();
}

async function bootstrapCashier() {
  if (IS_PUB_CAT) {
    const r = await fetch('api/cashier_engine.php?action=public_catalog&t=' + TID + '&sig=' + encodeURIComponent(CAT_SIG));
    const j = await r.json();
    if (j.success) { ITEMS = j.items || []; renderCats(); renderGrid(); renderCart(); }
    return;
  }
  try {
    const r = await fetch('api/cashier_engine.php?action=bootstrap');
    const j = await r.json();
    if (!j.success) return;
    ITEMS = j.items || []; CUSTOMERS = j.customers || []; LOYALTY = j.loyalty_map || {}; FX = j.fx_rate || 2600;
    localStorage.setItem(LS_CACHE, JSON.stringify({ items: ITEMS, fx: FX }));
    const sc = document.getElementById('selCust');
    if (sc) sc.innerHTML = '<option value="CASH-CUST|عميل نقدي|">👤 عميل نقدي سريع</option>' + CUSTOMERS.map(c => `<option value="${c.id}|${c.name}|${c.phone}">${c.name} (${c.phone || 'بدون هاتف'})</option>`).join('');
    if (j.catalog_url) {
      document.getElementById('catUrlInput').value = j.catalog_url;
      document.getElementById('catQrImg').src = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(j.catalog_url);
    }
    const sh = j.open_shift;
    document.getElementById('shiftOpenBox').style.display = sh ? 'none' : 'grid';
    document.getElementById('shiftCloseBox').style.display = sh ? 'grid' : 'none';
    if (sh) document.getElementById('shActiveBadge').textContent = '🟢 وردية مفتوحة: ' + sh.cashier_name + ' (' + sh.branch_name + ')';
    renderOrdersAndKds(j.orders || []);
  } catch (e) {}
  renderCats(); renderGrid(); renderParks(); renderCart();
}

function renderCats() {
  const cats = ['الكل', ...new Set(ITEMS.map(x => x.category || 'عام'))];
  document.getElementById('catBar').innerHTML = cats.map(c => `<button type="button" class="cchip ${c === ACTIVE_CAT ? 'on' : ''}" onclick="ACTIVE_CAT=${JSON.stringify(c).replace(/"/g,"'")};renderCats();renderGrid()">${c}</button>`).join('');
}

// TabShop-style Electronic Weight/Price Scale Barcode Decoder (EAN-13 starting with 20/21/22: 20 + 5-digit PLU + 5-digit weight grams + check)
function handleBarcodeEnter(code) {
  const s = String(code || '').trim();
  if (!s) return;
  if (/^(20|21|22)\d{11}$/.test(s)) {
    const plu = s.slice(2, 7), wtKg = parseInt(s.slice(7, 12), 10) / 1000;
    const found = ITEMS.find(x => x.barcode === plu || String(x.barcode).endsWith(plu));
    if (found && wtKg > 0) { addToCart(found, wtKg); document.getElementById('qItem').value = ''; renderGrid(); return; }
  }
  const ex = ITEMS.find(x => x.barcode && String(x.barcode) === s);
  if (ex) { addToCart(ex, 1); document.getElementById('qItem').value = ''; renderGrid(); }
}

function renderGrid() {
  const q = (document.getElementById('qItem').value || '').trim().toLowerCase();
  const list = ITEMS.filter(x => (ACTIVE_CAT === 'الكل' || (x.category || 'عام') === ACTIVE_CAT) && (!q || x.name.toLowerCase().includes(q) || String(x.barcode || '').toLowerCase().includes(q)));
  document.getElementById('itemGrid').innerHTML = list.map(it => `<div class="itile" onclick='addToCartById(${JSON.stringify(it.id)})'>
    <div class="it-nm">${it.name}</div>
    <div>
      <div class="it-pr">${dispAmt(it.price)}</div>
      <div class="it-st"><span>${it.unit}</span><span>مخزون: ${it.stock}</span></div>
    </div>
  </div>`).join('') || `<div style="grid-column:1/-1;text-align:center;color:var(--mut);padding:20px;font-size:.84rem">${IS_PUB_CAT ? 'لا توجد أصناف معروضة حالياً' : 'لا توجد أصناف مطابقة — اضغط (+ صنف) لإضافة صنف جديد أو (+ حر) لبيع مبلغ فوري.'}</div>`;
}

function addToCartById(id) { const it = ITEMS.find(x => x.id === id); if (it) addToCart(it, 1); }
function addToCart(it, qtyDelta) {
  const cart = PARKS[P_IDX];
  const ex = cart.find(x => x.id === it.id && x.unit === it.unit);
  if (ex) ex.qty = Math.round((ex.qty + qtyDelta) * 1000) / 1000;
  else cart.push({ db_id: it.db_id || 0, id: it.id, name: it.name, unit: it.unit || 'قطعة', factor: 1, units: it.units || [{ name: it.unit || 'قطعة', factor: 1, price: it.price }], price_sdg: Number(it.price || 0), cost_sdg: Number(it.cost || 0), qty: qtyDelta });
  saveParks(); renderParks(); renderCart();
}
function addFreeAmountItem() {
  const nm = prompt('اسم البيان / الصنف السريع:', 'مبيعات سريعة');
  if (!nm) return;
  const pr = parseFloat(prompt('السعر (ج.س):', '1000') || '0');
  if (pr <= 0) return;
  PARKS[P_IDX].push({ db_id: 0, id: 'FREE-' + Date.now(), name: nm, unit: 'قطعة', factor: 1, units: [{ name: 'قطعة', factor: 1, price: pr }], price_sdg: pr, cost_sdg: 0, qty: 1 });
  saveParks(); renderCart();
}
function saveParks() { if (!IS_PUB_CAT) localStorage.setItem(LS_PARKS, JSON.stringify(PARKS)); }
function renderParks() {
  const b = document.getElementById('parkBar');
  if (!b) return;
  b.innerHTML = PARKS.map((c, i) => `<button type="button" class="pbtn ${i === P_IDX ? 'on' : ''}" onclick="P_IDX=${i};renderParks();renderCart()">سلة ${i+1} (${c.length})</button>`).join('');
}

function updateLineQty(idx, val) {
  const q = parseFloat(val);
  if (!q || q <= 0) PARKS[P_IDX].splice(idx, 1);
  else PARKS[P_IDX][idx].qty = Math.round(q * 1000) / 1000;
  saveParks(); renderParks(); renderCart();
}
function changeLineUnit(idx, uName) {
  const ln = PARKS[P_IDX][idx];
  const u = (ln.units || []).find(x => x.name === uName);
  if (u) { ln.unit = u.name; ln.factor = Number(u.factor || 1); if (u.price > 0) ln.price_sdg = Number(u.price); else ln.price_sdg = ln.price_sdg * ln.factor; }
  saveParks(); renderCart();
}

function onSelectCustomer() {
  const parts = (document.getElementById('selCust').value || '').split('|');
  if (parts[2]) document.getElementById('inCustPhone').value = parts[2];
  refreshLoyaltyBadge();
}
function refreshLoyaltyBadge() {
  const ph = (document.getElementById('inCustPhone')?.value || '').replace(/[^0-9+]/g, '');
  const pts = LOYALTY[ph] || 0;
  const el = document.getElementById('loyaltyInfo');
  if (el) el.textContent = '🎁 نقاط الولاء: ' + pts + ' نقطة (تعادل ' + fmt(pts * 10) + ' ج.س)';
}

function calcTotals() {
  const cart = PARKS[P_IDX];
  let sub = 0, cost = 0;
  cart.forEach(x => { sub += x.price_sdg * x.qty; cost += (x.cost_sdg || 0) * (x.factor || 1) * x.qty; });
  const disc = IS_PUB_CAT ? 0 : (parseFloat(document.getElementById('inDisc')?.value || '0') || 0);
  const red = IS_PUB_CAT ? 0 : ((parseInt(document.getElementById('inRedeem')?.value || '0', 10) || 0) * 10);
  const taxP = IS_PUB_CAT ? 0 : (parseFloat(document.getElementById('inTax')?.value || '0') || 0);
  const net = Math.max(0, sub - disc - red);
  const vat = Math.round(net * (taxP / 100) * 100) / 100;
  const grand = Math.round((net + vat) * 100) / 100;
  return { sub, cost, profit: net - cost, vat, grand };
}

function renderCart() {
  const cart = PARKS[P_IDX];
  document.getElementById('cartLines').innerHTML = cart.map((x, i) => `<div class="cline">
    <div class="ctop"><span>${x.name}</span><b style="font-family:monospace;color:var(--ok)">${dispAmt(x.price_sdg * x.qty)}</b></div>
    <div class="cctrl">
      <button type="button" class="qbtn" onclick="updateLineQty(${i},${x.qty - 1})">-</button>
      <input type="number" step="0.001" value="${x.qty}" onchange="updateLineQty(${i},this.value)" style="width:72px;padding:4px;text-align:center">
      <button type="button" class="qbtn" onclick="updateLineQty(${i},${x.qty + 1})">+</button>
      ${(x.units && x.units.length > 1) ? `<select onchange="changeLineUnit(${i},this.value)" style="width:auto;padding:4px">${x.units.map(u => `<option value="${u.name}" ${u.name===x.unit?'selected':''}>${u.name}</option>`).join('')}</select>` : `<span style="font-size:.75rem;color:var(--mut)">${x.unit}</span>`}
      <input type="number" step="0.01" value="${x.price_sdg}" onchange="PARKS[P_IDX][${i}].price_sdg=parseFloat(this.value)||0;saveParks();renderCart()" style="width:92px;padding:4px" title="السعر">
      <button type="button" class="qbtn" style="color:var(--err)" onclick="updateLineQty(${i},0)">✕</button>
    </div>
  </div>`).join('') || '<div style="text-align:center;color:var(--mut);font-size:.82rem;padding:16px">السلة فارغة — المس الأصناف أو امسح الباركود للبدء.</div>';

  const t = calcTotals();
  document.getElementById('totMain').textContent = CUR === 'SDG' ? (fmt(t.grand) + ' ج.س') : ('$' + fmt(t.grand / FX));
  document.getElementById('totAlt').textContent = CUR === 'SDG' ? ('$' + fmt(t.grand / FX) + ' (بسعر ' + fmt(FX) + ')') : (fmt(t.grand) + ' ج.س');
  const pf = document.getElementById('profitInfo');
  if (pf) {
    pf.textContent = '📈 صافي الربح: ' + dispAmt(t.profit) + (t.profit < 0 ? ' ⚠️ تحت التكلفة!' : '');
    pf.className = 'pill ' + (t.profit < 0 ? 'p-warn' : 'p-ok');
  }
  broadcastCds(cart, t);
}

function broadcastCds(cart, t) {
  if (IS_PUB_CAT) return;
  const payload = { items: cart.map(x => ({ name: x.name, qty: x.qty, unit: x.unit, total: x.price_sdg * x.qty })), grand_sdg: t.grand, grand_usd: t.grand / FX };
  if (bc) bc.postMessage(payload);
  fetch('api/cashier_engine.php?action=sync_cds_state', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ cds: payload }) }).catch(() => {});
}

if (bc) bc.onmessage = (ev) => applyCdsData(ev.data);
function applyCdsData(d) {
  if (!d || !document.getElementById('cdsItems')) return;
  document.getElementById('cdsItems').innerHTML = (d.items || []).map(x => `<div class="cline"><div class="ctop"><span>${x.name} (${x.qty} ${x.unit})</span><b>${fmt(x.total)} ج.س</b></div></div>`).join('') || '<div style="text-align:center;color:var(--mut)">بانتظار مسح الأصناف...</div>';
  document.getElementById('cdsTotal').textContent = fmt(d.grand_sdg) + ' ج.س';
  document.getElementById('cdsUsd').textContent = '$' + fmt(d.grand_usd);
}
async function refreshCdsScreen() {
  const r = await fetch('api/takeed_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'make_qr_link', branch_name: document.getElementById('shBranch')?.value || 'الفرع الرئيسي', cashier_name: document.getElementById('shCashier')?.value || 'الكاشير', shift_name: 'صباحية' }) });
  const j = await r.json();
  if (j.success) document.getElementById('cdsTakeedQr').src = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' + encodeURIComponent(j.drop_url);
  const rc = await fetch('api/cashier_engine.php?action=sync_cds_state');
  const jc = await rc.json();
  if (jc.cds) applyCdsData(jc.cds);
}

function openPayModal() {
  if (!PARKS[P_IDX].length) return;
  const t = calcTotals();
  document.getElementById('payErr').textContent = '';
  document.getElementById('pmCashIn').value = t.grand;
  document.getElementById('pmBankAmt').value = t.grand;
  setPayMethod(PAY_METHOD);
  document.getElementById('payModal').classList.add('open');
}
function setPayMethod(m) {
  PAY_METHOD = m;
  ['cash','bank','split','credit'].forEach(k => document.getElementById('pm-' + k).classList.toggle('on', k === m));
  document.getElementById('pmCashWrap').style.display = (m === 'cash' || m === 'split') ? 'block' : 'none';
  document.getElementById('pmBankWrap').style.display = (m === 'bank' || m === 'split') ? 'grid' : 'none';
  const t = calcTotals();
  if (m === 'cash') { document.getElementById('pmCashIn').value = t.grand; document.getElementById('pmBankAmt').value = 0; }
  if (m === 'bank') { document.getElementById('pmCashIn').value = 0; document.getElementById('pmBankAmt').value = t.grand; }
  if (m === 'credit') { document.getElementById('pmCashIn').value = 0; document.getElementById('pmBankAmt').value = 0; }
  calcChange();
}
function calcChange() {
  const t = calcTotals().grand;
  const c = parseFloat(document.getElementById('pmCashIn').value || '0') || 0;
  const b = (PAY_METHOD === 'bank' || PAY_METHOD === 'split') ? (parseFloat(document.getElementById('pmBankAmt').value || '0') || 0) : 0;
  const diff = (c + b) - t;
  document.getElementById('pmChangeTxt').textContent = diff >= 0 ? ('الباقي للزبون: ' + fmt(diff) + ' ج.س') : ('متبقي آجل على العميل: ' + fmt(Math.abs(diff)) + ' ج.س');
}

async function completeCheckout() {
  const t = calcTotals();
  const cParts = (document.getElementById('selCust').value || 'CASH-CUST|عميل نقدي|').split('|');
  const payload = {
    action: 'checkout',
    is_return: IS_RETURN,
    branch_name: document.getElementById('shBranch')?.value || 'الفرع الرئيسي',
    cashier_name: document.getElementById('shCashier')?.value || 'كاشير 1',
    customer_id: cParts[0],
    customer_name: cParts[1] || 'عميل نقدي',
    customer_phone: document.getElementById('inCustPhone').value.trim(),
    currency: CUR,
    exchange_rate: FX,
    items: PARKS[P_IDX],
    discount: document.getElementById('inDisc').value,
    redeem_points: document.getElementById('inRedeem').value,
    tax_pct: document.getElementById('inTax').value,
    pay_method: PAY_METHOD,
    cash_paid: (PAY_METHOD === 'cash' || PAY_METHOD === 'split') ? document.getElementById('pmCashIn').value : 0,
    bank_paid: (PAY_METHOD === 'bank' || PAY_METHOD === 'split') ? document.getElementById('pmBankAmt').value : 0,
    bank_key: document.getElementById('pmBankKey').value,
    bank_ref: document.getElementById('pmBankRef').value.trim(),
    catalog_order_id: ACTIVE_CAT_ORD_ID
  };

  if (!navigator.onLine) {
    const q = JSON.parse(localStorage.getItem(LS_OFF_SALES) || '[]');
    q.push(payload);
    localStorage.setItem(LS_OFF_SALES, JSON.stringify(q));
    finishSaleReset('OFF-' + Date.now(), t.grand, 0, '');
    return;
  }
  const r = await fetch('api/cashier_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
  const j = await r.json();
  if (!j.success) { document.getElementById('payErr').textContent = j.error || 'تعذر الحفظ'; return; }
  printThermalReceipt(j.invoice_no, payload, t, j.zatca_tlv, j.loyalty_balance);
  finishSaleReset(j.invoice_no, j.grand_sdg, j.change_due, j.loyalty_balance);
}

function finishSaleReset(invNo, grand, chg, pts) {
  document.getElementById('payModal').classList.remove('open');
  PARKS[P_IDX] = []; ACTIVE_CAT_ORD_ID = null;
  document.getElementById('pmBankRef').value = '';
  document.getElementById('inDisc').value = 0;
  document.getElementById('inRedeem').value = 0;
  if (IS_RETURN) toggleReturnMode();
  saveParks(); renderParks(); renderCart(); bootstrapCashier();
  alert('✅ تمت العملية بنجاح [' + invNo + '] • الإجمالي: ' + fmt(grand) + ' ج.س' + (chg > 0 ? ' • الباقي للزبون: ' + fmt(chg) : '') + (pts ? ' • رصيد نقاط العميل: ' + pts : ''));
}

function printThermalReceipt(invNo, p, t, zatcaTlv, ptsBal) {
  const pa = document.getElementById('printArea');
  const qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=130x130&data=' + encodeURIComponent(zatcaTlv || invNo);
  pa.innerHTML = `<div style="text-align:center;font-family:monospace">
    <h3>منظومة السيطرة ERP</h3><div>${p.branch_name} - ${p.cashier_name}</div>
    <div>${p.is_return ? 'إشعار مرتجع مبيعات' : 'فاتورة ضريبية مبسطة'} #${invNo}</div><hr>
    ${p.items.map(x => `<div style="display:flex;justify-content:space-between"><span>${x.name} x${x.qty}</span><b>${fmt(x.price_sdg * x.qty)}</b></div>`).join('')}
    <hr><div style="display:flex;justify-content:space-between;font-size:15px"><span>الإجمالي:</span><b>${fmt(t.grand)} ج.س</b></div>
    ${ptsBal ? `<div>نقاط ولائك: ${ptsBal} نقطة</div>` : ''}
    <img src="${qrUrl}" style="width:110px;height:110px;margin:6px auto;display:block">
  </div>`;
}

function renderOrdersAndKds(orders) {
  const catInb = orders.filter(o => o.kds_status === 'catalog_pending');
  document.getElementById('catInboxCnt').textContent = catInb.length;
  document.getElementById('inboxList').innerHTML = catInb.map(o => `<div class="cline">
    <div class="ctop"><span>📲 ${o.customer_name} (${o.customer_phone || '-'}) — #${o.invoice_no}</span><b style="color:var(--ok)">${fmt(o.total_sdg)} ج.س</b></div>
    <button type="button" class="btn b-sky" style="padding:8px;font-size:.82rem" onclick='loadCatalogOrderToCart(${o.id},${o.items_json})'>🛒 سحب الطلب فوراً لسلة الكاشير لإتمام الدفع</button>
  </div>`).join('') || '<div style="text-align:center;color:var(--mut);padding:14px">لا توجد طلبات كتالوج معلقة حالياً.</div>';

  const kdsAct = orders.filter(o => o.kds_status === 'preparing' || o.kds_status === 'ready');
  document.getElementById('kdsGrid').innerHTML = kdsAct.map(o => {
    let arr = []; try { arr = JSON.parse(o.items_json || '[]'); } catch (e) {}
    return `<div class="card" style="border-color:${o.kds_status==='ready'?'#10b981':'#f59e0b'}">
      <div class="ctop"><b>#${o.invoice_no}</b><span class="pill ${o.kds_status==='ready'?'p-ok':'p-warn'}">${o.kds_status==='ready'?'جاهز للتسليم':'قيد التجهيز'}</span></div>
      <div style="font-size:.78rem;color:var(--mut)">👤 ${o.customer_name} • 🕒 ${String(o.created_at||'').slice(11,16)}</div>
      <div style="display:grid;gap:4px">${arr.map(i => `<div>▪ ${i.name} — <b>${i.qty} ${i.unit||''}</b></div>`).join('')}</div>
      <div class="row2">
        <button class="ibtn" onclick="kdsSet(${o.id},'ready')">🔔 جاهز</button>
        <button class="ibtn on" onclick="kdsSet(${o.id},'handed_over')">✅ تم التسليم</button>
      </div>
    </div>`;
  }).join('') || '<div style="grid-column:1/-1;text-align:center;color:var(--mut);padding:16px">جميع فواتير المستودع تم تجهيزها وتسليمها بالكامل.</div>';
}

function loadCatalogOrderToCart(ordId, itemsArr) {
  ACTIVE_CAT_ORD_ID = ordId;
  PARKS[P_IDX] = (itemsArr || []).map(x => ({ db_id: x.db_id || 0, id: x.id, name: x.name, unit: x.unit || 'قطعة', factor: 1, units: [{ name: x.unit || 'قطعة', factor: 1, price: x.price }], price_sdg: Number(x.price || 0), cost_sdg: Number(x.cost || 0), qty: Number(x.qty || 1) }));
  setMode('pos'); saveParks(); renderCart();
}
async function kdsSet(id, status) {
  await fetch('api/cashier_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'kds_update', id, status }) });
  bootstrapCashier();
}

function openQuickItemModal() { document.getElementById('qItemModal').classList.add('open'); }
async function saveQuickItem() {
  const r = await fetch('api/cashier_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'quick_add_item', name: document.getElementById('qiName').value, price: document.getElementById('qiPrice').value, cost: document.getElementById('qiCost').value, barcode: document.getElementById('qiBar').value, unit: document.getElementById('qiUnit').value, stock: document.getElementById('qiStock').value }) });
  const j = await r.json();
  if (j.success) { ITEMS = j.items || []; document.getElementById('qItemModal').classList.remove('open'); renderCats(); renderGrid(); }
}

async function shiftAction(sub) {
  const r = await fetch('api/cashier_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'shift_action', sub, branch_name: document.getElementById('shBranch').value, cashier_name: document.getElementById('shCashier').value, opening_cash: document.getElementById('shOpenCash').value, counted_cash: document.getElementById('shCountedCash').value }) });
  const j = await r.json();
  if (j.success && sub === 'close_blind') {
    document.getElementById('shiftResult').innerHTML = `<div class="cline" style="border-color:#10b981"><div>✅ تم إغلاق الوردية بختم الحوكمة: <b>${j.seal_hash}</b></div><div>النقد المتوقع دفترياً: <b>${fmt(j.expected_cash)}</b> • المعدود فعلياً: <b>${fmt(j.counted_cash)}</b></div><div>الفرق (عجز/زيادة): <b style="color:${j.variance_cash<0?'var(--err)':'var(--ok)'}">${fmt(j.variance_cash)} ج.س</b></div></div>`;
  }
  bootstrapCashier();
}

async function submitPublicCatalogOrder() {
  if (!PARKS[0].length) return;
  const r = await fetch('api/cashier_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'submit_catalog_order', tenant_id: TID, sig: CAT_SIG, customer_name: document.getElementById('catCustName').value, customer_phone: document.getElementById('catCustPhone').value, items: PARKS[0].map(x => ({ db_id: x.db_id, id: x.id, name: x.name, unit: x.unit, price: x.price_sdg, cost: x.cost_sdg, qty: x.qty })) }) });
  const j = await r.json();
  if (j.success) { PARKS[0] = []; renderCart(); alert('🎉 تم إرسال طلبك بنجاح للكاشير برقم [' + j.order_no + '] وإجمالي ' + fmt(j.total) + ' ج.س!'); }
}

window.addEventListener('online', async () => {
  const q = JSON.parse(localStorage.getItem(LS_OFF_SALES) || '[]');
  if (!q.length) return;
  const rem = [];
  for (const s of q) { try { await fetch('api/cashier_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(s) }); } catch (e) { rem.push(s); } }
  localStorage.setItem(LS_OFF_SALES, JSON.stringify(rem));
  bootstrapCashier();
});

initTheme();
if (!IS_PUB_CAT && ['cds','kds'].includes(INIT_MODE)) setMode(INIT_MODE);
bootstrapCashier();
</script>
<script src="js/mobile-14-constitution.js?v=2027_v14"></script>
</body>
</html>
