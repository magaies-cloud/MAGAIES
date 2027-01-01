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
<title>كاشير POS العالمي 9×1 — السيطرة ERP 2027</title>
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
.pill{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:999px;font-size:.73rem;font-weight:900;white-space:nowrap;flex-shrink:0}
.p-ok{background:rgba(16,185,129,.2);color:#10b981;border:1px solid #10b981}
.p-warn{background:rgba(245,158,11,.2);color:#f59e0b;border:1px solid #f59e0b}
@media(max-width:520px){
  #smartTilesBar{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:6px!important;overflow-x:visible!important;padding-bottom:0!important}
  #smartTilesBar>.ibtn{width:100%!important;min-width:0!important;height:38px!important;min-height:38px!important;padding:0 8px!important;font-size:.76rem!important;justify-content:center!important;white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important}
  #smartTilesBar>.ibtn:last-child:nth-child(odd){grid-column:1 / -1!important}
  .row3{grid-template-columns:repeat(2,minmax(0,1fr))!important}
  .row3>*:first-child{grid-column:1 / -1!important}
}
@media print{body *{visibility:hidden}#printArea,#printArea *{visibility:visible}#printArea{position:fixed;inset:0;background:#fff;color:#000;padding:10px;width:80mm}}
</style>
</head>
<body>
<header class="hdr">
  <div class="brand">
    <div class="gem">🛒</div>
    <div>
      <div style="font-size:1.04rem"><?php echo $isPublicCatalog ? 'المتجر الرقمي والطلب الفوري' : 'كاشير POS العالمي (9×1) — السيطرة'; ?></div>
      <div style="font-size:.7rem;color:var(--mut)" id="subStatus"><?php echo $isPublicCatalog ? 'اختر أصنافك وأرسل الطلب مباشرة للكاشير والواتساب' : 'Aronium F2-F12 • Odoo أستاذ وائتمان • Shopify شبكة ذكية • Foodics/Toast مطبخ • شباك الصراف'; ?></div>
    </div>
  </div>
  <div style="display:flex;gap:5px;align-items:center;flex-wrap:wrap">
    <span class="pill p-ok" id="offQueueBadge" onclick="syncOfflineQueue()" style="cursor:pointer" title="طابور الأوفلاين المحلي">🟢 متصل (0)</span>
    <button type="button" class="ibtn" id="fxToggleBtn" onclick="toggleCurrency()">ج.س ⇄ $</button>
    <?php if (!$isPublicCatalog): ?>
    <button type="button" class="ibtn" id="priceTierBtn" onclick="toggleWholesaleTier()" title="تبديل قطاعي / جملة">🏷️ قطاعي</button>
    <button type="button" class="ibtn" onclick="reprintLastReceipt()" title="إعادة طباعة آخر إيصال أو إرساله واتساب">🖨️ آخر إيصال</button>
    <button type="button" class="ibtn" id="retModeBtn" onclick="toggleReturnMode()">↩ مرتجع</button>
    <button type="button" class="ibtn" onclick="toggleProfitEye()" title="إظهار/إخفاء رادار الربح اللحظي للمدير">👁 الربح</button>
    <a class="ibtn" href="mobile-store.php" style="border-color:#10b981;color:#34d399">🛍️ طلب (المتجر)</a>
    <a class="ibtn" href="mobile-takeed.php" style="border-color:#f59e0b;color:#fbbf24">✓ تأكيد</a>
    <a class="ibtn" href="mobile-dashboard.php">↩ الرئيسية</a>
    <?php endif; ?>
    <button type="button" class="ibtn" onclick="toggleTheme()">🌓</button>
  </div>
</header>

<?php if (!$isPublicCatalog): ?>
<nav class="nav6">
  <button type="button" class="ntab on" id="nt-pos" onclick="setMode('pos')">⚡ شاشة البيع (POS)</button>
  <button type="button" class="ntab" id="nt-inbox" onclick="setMode('inbox')">🏦 شباك الصرّاف وطلبات الكتالوج (<span id="catInboxCnt">0</span>)</button>
  <button type="button" class="ntab" id="nt-cds" onclick="setMode('cds')">🖥️ شاشة مواجهة الزبون (CDS)</button>
  <button type="button" class="ntab" id="nt-kds" onclick="setMode('kds')">📦 شاشة تجهيز المخزن (KDS)</button>
  <button type="button" class="ntab" id="nt-catalog_cfg" onclick="setMode('catalog_cfg')">🌐 رابط الكتالوج الرقمي</button>
  <button type="button" class="ntab" id="nt-shift" onclick="setMode('shift')">🔒 الجرد الأعمى والوردية</button>
  <button type="button" class="ntab" id="nt-aigov" onclick="setMode('aigov')">🤖 الذكاء والحوكمة الذرية</button>
</nav>
<?php endif; ?>

<!-- 1. SUPER REGISTER VIEW (POS + PUBLIC CATALOG) -->
<div id="view-pos" class="pos-layout">
  <!-- RIGHT/TOP: TOUCH GRID + BARCODE + SCALE DECODER -->
  <section class="card">
    <div style="display:flex;gap:6px">
      <input id="qItem" placeholder="🔍 [F2] امسح الباركود أو الميزان (20xxxx) أو ابحث بالاسم/السعر..." oninput="renderGrid()" onkeydown="if(event.key==='Enter')handleBarcodeEnter(this.value)">
      <?php if (!$isPublicCatalog): ?>
      <button type="button" class="ibtn" onclick="startCamScanner()" title="مسح باركود بكاميرا الجوال">📷</button>
      <button type="button" class="ibtn" onclick="startVoicePos()" title="بحث وإضافة بالصوت">🎙️</button>
      <button type="button" class="ibtn" onclick="openQuickItemModal()" title="إضافة صنف أو طباعة ملصق باركود">+ صنف</button>
      <button type="button" class="ibtn" onclick="addFreeAmountItem()" title="مبلغ حر سريع">+ حر</button>
      <?php endif; ?>
    </div>
    <?php if (!$isPublicCatalog): ?>
    <div class="cats" id="smartTilesBar">
      <button type="button" class="ibtn" id="favFilterBtn" onclick="toggleFavFilter()">⭐ المفضلة</button>
      <button type="button" class="ibtn" style="border-color:#10b981;color:#34d399" onclick="instantCashCheckout()">⚡ قبض نقدي فوري (F10)</button>
      <button type="button" class="ibtn" style="border-color:#38bdf8;color:#38bdf8" onclick="sendCartToCashierDesk()">📤 لشباك الكاشير (F9)</button>
      <button type="button" class="ibtn" onclick="applyQuickPctDisc(5)">🏷️ خصم 5%</button>
      <button type="button" class="ibtn" style="color:var(--err)" onclick="if(PARKS[P_IDX].length&&confirm('تفريغ السلة الحالية؟')){PARKS[P_IDX]=[];saveParks();renderParks();renderCart()}">🧹 تصفير</button>
    </div>
    <?php endif; ?>
    <div id="catBar" class="cats"></div>
    <div id="itemGrid" class="igrid"></div>
  </section>

  <!-- LEFT/BOTTOM: 5 PARKED CARTS + LIVE CART + LOYALTY + PROFIT + PAY -->
  <section class="card">
    <?php if (!$isPublicCatalog): ?>
    <div class="parks" id="parkBar"></div>
    <div class="row3">
      <select id="selOrdType"><option value="direct">🛍️ بيع مباشر</option><option value="table">🍽️ صالة / طاولة</option><option value="delivery">🛵 توصيل</option><option value="showroom">🏢 معرض / جملة</option></select>
      <input id="inOrdTag" placeholder="طاولة / ملاحظة طلب">
      <input id="inSellerName" placeholder="البائع / المندوب">
    </div>
    <div class="row2" style="grid-template-columns:1fr 1fr auto">
      <select id="selCust" onchange="onSelectCustomer()"><option value="CASH-CUST|عميل نقدي||0|0">👤 عميل نقدي سريع</option></select>
      <input id="inCustPhone" dir="ltr" placeholder="هاتف العميل (ولاء/واتساب)" oninput="refreshLoyaltyBadge()">
      <button type="button" class="ibtn" onclick="document.getElementById('qCustModal').classList.add('open')" title="تعريف عميل فوري">+ عميل</button>
    </div>
    <div style="display:flex;justify-content:space-between;align-items:center;font-size:.75rem;flex-wrap:wrap;gap:4px">
      <span id="loyaltyInfo" class="pill p-warn">🎁 نقاط الولاء: 0 نقطة</span>
      <span id="creditInfo" class="pill p-ok" style="display:none">💳 المتاح: 0</span>
      <span id="profitInfo" class="pill p-ok" style="display:none">📈 صافي الربح: 0</span>
    </div>
    <?php else: ?>
    <div class="row2">
      <input id="catCustName" placeholder="اسمك الكريم">
      <input id="catCustPhone" dir="ltr" placeholder="رقم الواتساب / الهاتف">
    </div>
    <?php endif; ?>

    <div id="aiSuggestBar" style="display:none;background:rgba(124,58,237,.16);border:1.5px solid #8b5cf6;border-radius:12px;padding:6px 10px;font-size:.77rem;align-items:center;justify-content:space-between;gap:6px"></div>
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
    <div class="row2">
      <button type="button" class="btn b-pay" id="btnOpenPay" onclick="openPayModal()">💳 الدفع المتعدد F12 (نقد • بنكك • مقسّم • آجل)</button>
      <button type="button" class="btn b-sky" onclick="sendCartToCashierDesk()">📤 إرسال لشباك الصرّاف F9</button>
    </div>
    <?php else: ?>
    <button type="button" class="btn b-pay" onclick="submitPublicCatalogOrder()">📲 إرسال الطلب فوراً للكاشير</button>
    <?php endif; ?>
  </section>
</div>

<?php if (!$isPublicCatalog): ?>
<!-- 2. KYTE-STYLE CATALOG, «طلب» BOPIS PICKUP & WHATSAPP ORDER INBOX -->
<div id="view-inbox" style="display:none;max-width:760px;margin:12px auto;padding:0 12px">
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center"><span>📲 طلبات الزبائن الواردة من «طلب» (استلام من الفرع BOPIS) وشباك الصالة</span><button class="ibtn" onclick="bootstrapCashier()">🔄 تحديث</button></div>
    <div id="inboxList" style="display:grid;gap:8px"></div>
    <div id="bopisBox" style="display:grid;gap:8px;margin-top:6px"></div>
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
    <div class="row2">
      <button type="button" class="btn b-sky" onclick="navigator.clipboard.writeText(document.getElementById('catUrlInput').value)">📋 نسخ رابط المتجر</button>
      <a class="btn b-pay" href="mobile-store.php" style="text-decoration:none">🛍️ فتح إدارة «طلب» والمتجر الذري</a>
    </div>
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
      <div class="row3">
        <input id="shIoAmt" type="number" step="0.01" placeholder="مبلغ نثريات/تغذية">
        <button type="button" class="ibtn" onclick="shiftCashIo('in')">➕ تغذية الدرج</button>
        <button type="button" class="ibtn" style="color:var(--err)" onclick="shiftCashIo('out')">➖ سحب مصروف</button>
      </div>
      <p style="font-size:.78rem;color:var(--mut)">الجرد الأعمى للحوكمة: عدّ النقد الفعلي الموجود في الدرج الآن وأدخله أدناه قبل رؤية الرصيد الدفتري لكشف أي عجز أو زيادة بدقة:</p>
      <input id="shCountedCash" type="number" step="0.01" placeholder="أدخل النقد الفعلي المعدود في الدرج الآن...">
      <button type="button" class="btn b-gold" onclick="shiftAction('close_blind')">🏛️ إغلاق الوردية وإصدار ختم المطابقة Z-Report</button>
    </div>
    <div id="shiftResult" style="font-size:.86rem;line-height:1.6"></div>
  </div>
</div>

<!-- 7. AI CO-PILOT & PREVENTIVE/ATOMIC GOVERNANCE RADAR -->
<div id="view-aigov" style="display:none;max-width:880px;margin:14px auto;padding:0 12px">
  <div class="card" style="border-color:#8b5cf6">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px">
      <span style="font-size:1.05rem">🤖 رادار الذكاء الاصطناعي والحوكمة الوقائية والذرية (AI & Atomic Governance)</span>
      <div style="display:flex;gap:6px;align-items:center"><a class="ibtn" href="mobile-governance-center.php" style="border-color:#10b981;color:#34d399">🛡️ غرفة قيادة الـ 5×1 وواتساب المالك</a><span class="pill p-ok" id="aiGovScoreBadge">🛡️ مؤشر النزاهة: 100%</span></div>
    </div>
    <div class="row3">
      <label class="cline" style="cursor:pointer"><input type="checkbox" id="govLockCost" checked onchange="saveGovCfg()" style="width:auto"> 🔒 قفل البيع تحت التكلفة نهائياً</label>
      <label class="cline" style="cursor:pointer"><input type="checkbox" id="govLockStock" onchange="saveGovCfg()" style="width:auto"> 📦 منع البيع بالسالب (حوكمة المخزن)</label>
      <label class="cline" style="cursor:pointer"><input type="checkbox" id="govLockDisc" checked onchange="saveGovCfg()" style="width:auto"> 🛡️ سقف الخصم الوقائي (15% كحد أقصى)</label>
    </div>
    <div id="aiInsightsBox" class="cline" style="border-color:#38bdf8;font-size:.82rem;line-height:1.65"></div>
    <div style="font-size:.86rem;color:var(--mut)">⛓️ سجل الأختام الذرية المتسلسلة غير القابل للتلاعب (SHA-256 Hash-Chained Audit Trail):</div>
    <div id="govAuditList" style="display:grid;gap:6px;max-height:42vh;overflow-y:auto"></div>
  </div>
</div>

<!-- STANDALONE QUICK CUSTOMER MODAL & CAMERA BARCODE MODAL -->
<div id="qCustModal" class="modal" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="mbox">
    <div style="display:flex;justify-content:space-between"><span>👤 تعريف عميل فوري في الكاشير والذمم</span><button class="ibtn" onclick="document.getElementById('qCustModal').classList.remove('open')">✕</button></div>
    <input id="qcName" placeholder="اسم العميل">
    <div class="row2"><input id="qcPhone" dir="ltr" placeholder="رقم الهاتف / الواتساب"><input id="qcLimit" type="number" step="0.01" placeholder="سقف الائتمان الآجل (0 = مفتوح)"></div>
    <button type="button" class="btn b-pay" onclick="saveQuickCustomer()">✓ حفظ العميل واختياره فوراً</button>
  </div>
</div>
<div id="camScanModal" class="modal" onclick="if(event.target===this)stopCamScanner()">
  <div class="mbox" style="text-align:center">
    <div style="display:flex;justify-content:space-between"><span>📷 مسح الباركود بكاميرا الجوال المباشرة</span><button class="ibtn" onclick="stopCamScanner()">✕</button></div>
    <video id="camVideo" autoplay playsinline style="width:100%;max-height:260px;border-radius:14px;background:#000"></video>
    <div style="font-size:.76rem;color:var(--mut)" id="camHint">وجّه الكاميرا نحو الباركود ليُضاف تلقائياً في جزء من الثانية</div>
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
    <div class="row2">
      <button type="button" class="btn b-pay" onclick="saveQuickItem()">✓ حفظ الصنف للشبكة</button>
      <button type="button" class="btn b-gold" onclick="printItemBarcodeLabel()">🏷️ طباعة ملصق باركود</button>
    </div>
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
const LS_FAVS = 'tenant_' + TID + '_super_cashier_favs';
const LS_LAST_RCP = 'tenant_' + TID + '_super_cashier_last_rcp';
const bc = ('BroadcastChannel' in window) ? new BroadcastChannel('alsaytara_cds_' + TID) : null;

let ITEMS = [], CUSTOMERS = [], LOYALTY = {}, FX = 2600, CUR = 'SDG', IS_RETURN = false, SHOW_PROFIT = false;
let ACTIVE_CAT = 'الكل', PARKS = [[], [], [], [], []], P_IDX = 0, PAY_METHOD = 'cash', ACTIVE_CAT_ORD_ID = null;
let FAV_IDS = [], ONLY_FAVS = false, IS_WHOLESALE = false, AI_PAIRS = {}, GOV_LOGS = [], CAM_STREAM = null, CAM_TIMER = null;
const LS_GOV_CFG = 'tenant_' + TID + '_super_cashier_gov_cfg';

function fmt(n) { return Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }); }
function dispAmt(sdg) { return CUR === 'USD' ? ('$' + fmt(sdg / FX)) : (fmt(sdg) + ' ج.س'); }

function initTheme() {
  const m = localStorage.getItem('magaies_takeed_mode') || 'dark';
  document.documentElement.setAttribute('data-mode', m);
  try { const sv = JSON.parse(localStorage.getItem(LS_PARKS) || 'null'); if (Array.isArray(sv) && sv.length === 5) PARKS = sv; } catch (e) {}
  try { const fv = JSON.parse(localStorage.getItem(LS_FAVS) || '[]'); if (Array.isArray(fv)) FAV_IDS = fv; } catch (e) {}
  try { const cc = JSON.parse(localStorage.getItem(LS_CACHE) || '{}'); if (cc.items) ITEMS = cc.items; if (cc.fx) FX = cc.fx; } catch (e) {}
  try { const gc = JSON.parse(localStorage.getItem(LS_GOV_CFG) || 'null'); if (gc && document.getElementById('govLockCost')) { document.getElementById('govLockCost').checked = !!gc.cost; document.getElementById('govLockStock').checked = !!gc.stock; document.getElementById('govLockDisc').checked = !!gc.disc; } } catch (e) {}
  updateOfflineBadge();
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
  ['pos','inbox','cds','kds','catalog_cfg','shift','aigov'].forEach(k => {
    const v = document.getElementById('view-' + k), t = document.getElementById('nt-' + k);
    if (v) v.style.display = (k === m) ? (k === 'pos' ? 'grid' : 'block') : 'none';
    if (t) t.classList.toggle('on', k === m);
  });
  if (m === 'cds') refreshCdsScreen();
  if (m === 'aigov') renderAiGovernancePanel();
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
    AI_PAIRS = j.ai_pairs || {}; GOV_LOGS = j.governance_logs || [];
    localStorage.setItem(LS_CACHE, JSON.stringify({ items: ITEMS, fx: FX }));
    const sc = document.getElementById('selCust');
    if (sc) sc.innerHTML = '<option value="CASH-CUST|عميل نقدي||0|0">👤 عميل نقدي سريع</option>' + CUSTOMERS.map(c => `<option value="${c.id}|${c.name}|${c.phone}|${c.credit_limit||0}|${c.balance||0}">${c.name} (${c.phone || 'بدون هاتف'})</option>`).join('');
    if (j.catalog_url) {
      document.getElementById('catUrlInput').value = j.catalog_url;
      document.getElementById('catQrImg').src = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(j.catalog_url);
    }
    const sh = j.open_shift;
    document.getElementById('shiftOpenBox').style.display = sh ? 'none' : 'grid';
    document.getElementById('shiftCloseBox').style.display = sh ? 'grid' : 'none';
    if (sh) document.getElementById('shActiveBadge').textContent = '🟢 وردية مفتوحة: ' + sh.cashier_name + ' (' + sh.branch_name + ')';
    renderOrdersAndKds(j.orders || []);
    const bp = document.getElementById('bopisBox');
    if (bp) {
      const picks = j.store_pickups || [];
      bp.innerHTML = picks.length ? ('<div style="font-size:.82rem;color:#34d399;margin-top:4px">🛍️ طلبات «طلب» الأونلاين (جاهزة للاستلام من الفرع BOPIS):</div>' + picks.map(p => `
        <div class="cline" style="border-color:#10b981">
          <div class="ctop"><span>🛍️ طلب #${p.order_no} — ${p.customer_name} (${p.customer_phone||'-'})</span><b style="color:var(--ok)">${fmt(p.grand_total_sdg)} ج.س</b></div>
          <button type="button" class="btn b-pay" style="padding:8px;font-size:.82rem" onclick="completeBopisPickup('${p.order_no}')">✅ تسليم للعميل من الفرع (BOPIS)</button>
        </div>`).join('')) : '';
    }
  } catch (e) {}
  renderCats(); renderGrid(); renderParks(); renderCart();
}
async function completeBopisPickup(orderNo) {
  if (!confirm('تأكيد تسليم طلب «طلب» #' + orderNo + ' للعميل من الفرع الآن؟')) return;
  const r = await fetch('api/cashier_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'complete_store_pickup', order_no: orderNo, cashier_name: document.getElementById('shCashier')?.value || 'الكاشير' }) });
  const j = await r.json();
  if (j.success) { alert('✅ تم تسليم طلب «طلب» #' + orderNo + ' بنجاح!'); bootstrapCashier(); }
  else alert(j.error || 'تعذر التسليم');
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
  const list = ITEMS.filter(x => (!ONLY_FAVS || FAV_IDS.includes(x.id)) && (ACTIVE_CAT === 'الكل' || (x.category || 'عام') === ACTIVE_CAT) && (!q || x.name.toLowerCase().includes(q) || String(x.barcode || '').toLowerCase().includes(q) || String(x.price || '').includes(q)));
  document.getElementById('itemGrid').innerHTML = list.map(it => {
    const isFav = FAV_IDS.includes(it.id), actPr = (IS_WHOLESALE && it.wholesale_price > 0) ? it.wholesale_price : it.price;
    return `<div class="itile" onclick='addToCartById(${JSON.stringify(it.id)})'>
    <div style="display:flex;justify-content:space-between;gap:4px"><span class="it-nm">${it.name}</span><span onclick="event.stopPropagation();toggleItemFav(${JSON.stringify(it.id).replace(/"/g,"'")})" style="font-size:.95rem">${isFav?'⭐':'☆'}</span></div>
    <div>
      <div class="it-pr">${dispAmt(actPr)}</div>
      <div class="it-st"><span>${it.unit}</span><span style="color:${it.stock<=0?'var(--err)':'var(--mut)'}">مخزون: ${it.stock}</span></div>
    </div>
  </div>`;
  }).join('') || `<div style="grid-column:1/-1;text-align:center;color:var(--mut);padding:20px;font-size:.84rem">${IS_PUB_CAT ? 'لا توجد أصناف معروضة حالياً' : 'لا توجد أصناف مطابقة — اضغط (+ صنف/ملصق) لإضافة صنف جديد أو (+ حر) لبيع مبلغ فوري.'}</div>`;
}

function addToCartById(id) {
  const it = ITEMS.find(x => x.id === id);
  if (!it) return;
  if (Array.isArray(it.variants) && it.variants.length) {
    const ch = prompt('اختر المتغير/المقاس (' + it.variants.map((v,i)=>(i+1)+':'+v.name).join(' | ') + '):', '1');
    const v = it.variants[(parseInt(ch||'1',10)||1)-1] || it.variants[0];
    addToCart(Object.assign({}, it, { id: it.id + '-' + v.name, name: it.name + ' (' + v.name + ')', price: Number(v.price || it.price) }), 1);
    return;
  }
  addToCart(it, 1);
}
function addToCart(it, qtyDelta) {
  if (!IS_PUB_CAT && !IS_RETURN && document.getElementById('govLockStock')?.checked && (Number(it.stock || 0) <= 0)) {
    logGovEvent('stock_negative_blocked', 'warn', 'منع وقائي لبيع الصنف بدون رصيد: ' + it.name, 0);
    alert('📦 حوكمة المخزن الوقائية: الصنف (' + it.name + ') رصيده 0 وممنوع البيع بالسالب!'); return;
  }
  const cart = PARKS[P_IDX], usePr = (IS_WHOLESALE && it.wholesale_price > 0) ? Number(it.wholesale_price) : Number(it.price || 0);
  const ex = cart.find(x => x.id === it.id && x.unit === it.unit && !x.note);
  if (ex) ex.qty = Math.round((ex.qty + qtyDelta) * 1000) / 1000;
  else cart.push({ db_id: it.db_id || 0, id: it.id, name: it.name, unit: it.unit || 'قطعة', factor: 1, units: it.units || [{ name: it.unit || 'قطعة', factor: 1, price: usePr }], price_sdg: usePr, cost_sdg: Number(it.cost || 0), qty: qtyDelta, note: '' });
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
  if (!q || q <= 0) {
    const rm = PARKS[P_IDX][idx];
    if (!IS_PUB_CAT && rm) logGovEvent('line_void', 'info', 'حذف سطر من السلة بعد المسح: ' + rm.name + ' x' + rm.qty, rm.price_sdg * rm.qty);
    PARKS[P_IDX].splice(idx, 1);
  }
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
  const lim = parseFloat(parts[3] || '0') || 0, bal = parseFloat(parts[4] || '0') || 0, crEl = document.getElementById('creditInfo');
  if (crEl) {
    if (parts[0] && parts[0] !== 'CASH-CUST') {
      crEl.style.display = 'inline-flex';
      const avail = lim > 0 ? (lim - bal) : 0;
      crEl.textContent = lim > 0 ? ('💳 مديونية: ' + fmt(bal) + ' • متاح: ' + fmt(avail)) : ('📒 رصيد العميل: ' + fmt(bal));
      crEl.className = 'pill ' + (lim > 0 && avail <= 0 ? 'p-warn' : 'p-ok');
    } else crEl.style.display = 'none';
  }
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
  document.getElementById('cartLines').innerHTML = cart.map((x, i) => {
    const underCost = !IS_PUB_CAT && x.cost_sdg > 0 && x.price_sdg < (x.cost_sdg * (x.factor || 1));
    return `<div class="cline" style="${underCost?'border-color:var(--err)':''}">
    <div class="ctop"><span>${x.name}${x.note?` <small style="color:#f59e0b">[${x.note}]</small>`:''}${underCost?' <small style="color:var(--err)">⚠️ تحت التكلفة</small>':''}</span><b style="font-family:monospace;color:var(--ok)">${dispAmt(x.price_sdg * x.qty)}</b></div>
    <div class="cctrl">
      <button type="button" class="qbtn" onclick="updateLineQty(${i},${x.qty - 1})">-</button>
      <input type="number" step="0.001" value="${x.qty}" onchange="updateLineQty(${i},this.value)" style="width:68px;padding:4px;text-align:center">
      <button type="button" class="qbtn" onclick="updateLineQty(${i},${x.qty + 1})">+</button>
      ${(x.units && x.units.length > 1) ? `<select onchange="changeLineUnit(${i},this.value)" style="width:auto;padding:4px">${x.units.map(u => `<option value="${u.name}" ${u.name===x.unit?'selected':''}>${u.name}</option>`).join('')}</select>` : `<span style="font-size:.74rem;color:var(--mut)">${x.unit}</span>`}
      ${!IS_PUB_CAT ? `<input type="number" step="0.01" value="${x.price_sdg}" onchange="PARKS[P_IDX][${i}].price_sdg=parseFloat(this.value)||0;saveParks();renderCart()" style="width:86px;padding:4px" title="السعر"><button type="button" class="qbtn" title="ملاحظة/إضافات" onclick="editLineNote(${i})">📝</button>` : ''}
      <button type="button" class="qbtn" style="color:var(--err)" onclick="updateLineQty(${i},0)">✕</button>
    </div>
  </div>`;
  }).join('') || '<div style="text-align:center;color:var(--mut);font-size:.82rem;padding:16px">السلة فارغة — المس الأصناف أو امسح الباركود للبدء.</div>';

  const t = calcTotals();
  document.getElementById('totMain').textContent = CUR === 'SDG' ? (fmt(t.grand) + ' ج.س') : ('$' + fmt(t.grand / FX));
  document.getElementById('totAlt').textContent = CUR === 'SDG' ? ('$' + fmt(t.grand / FX) + ' (بسعر ' + fmt(FX) + ')') : (fmt(t.grand) + ' ج.س');
  const pf = document.getElementById('profitInfo');
  if (pf) {
    pf.textContent = '📈 صافي الربح: ' + dispAmt(t.profit) + (t.profit < 0 ? ' ⚠️ تحت التكلفة!' : '');
    pf.className = 'pill ' + (t.profit < 0 ? 'p-warn' : 'p-ok');
  }
  broadcastCds(cart, t);
  renderAiCrossSell(cart);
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
  const cParts = (document.getElementById('selCust').value || 'CASH-CUST|عميل نقدي||0|0').split('|');
  const underItem = PARKS[P_IDX].find(x => x.cost_sdg > 0 && x.price_sdg < (x.cost_sdg * (x.factor || 1)));
  if (!IS_RETURN && underItem) {
    if (document.getElementById('govLockCost')?.checked) {
      logGovEvent('under_cost_blocked', 'critical', 'حظر ذري للبيع تحت التكلفة للصنف: ' + underItem.name, underItem.cost_sdg - underItem.price_sdg);
      document.getElementById('payErr').textContent = '🔒 الحوكمة الوقائية: ممنوع البيع أقل من التكلفة للصنف (' + underItem.name + ')!';
      alert('🔒 حوكمة وقائية صارمة: تم حظر بيع (' + underItem.name + ') لأنه أقل من التكلفة!'); return;
    }
    if (!confirm('🚨 حوكمة التسعير: الصنف (' + underItem.name + ') مسعّر أقل من التكلفة! متابعة؟')) return;
  }
  const discVal = parseFloat(document.getElementById('inDisc')?.value || '0') || 0;
  if (!IS_RETURN && document.getElementById('govLockDisc')?.checked && t.sub > 0 && (discVal / t.sub) > 0.15) {
    logGovEvent('excess_discount_blocked', 'warn', 'حظر تجاوز سقف الخصم الوقائي 15%', discVal);
    document.getElementById('payErr').textContent = '🛡️ الحوكمة الوقائية: الخصم يتجاوز السقف المسموح (15%)!';
    alert('🛡️ الحوكمة الوقائية: الخصم المدخل يتجاوز سقف 15% المسموح به للكاشير!'); return;
  }
  const lim = parseFloat(cParts[3] || '0') || 0, bal = parseFloat(cParts[4] || '0') || 0;
  const cIn = (PAY_METHOD === 'cash' || PAY_METHOD === 'split') ? (parseFloat(document.getElementById('pmCashIn').value||'0')||0) : 0;
  const bIn = (PAY_METHOD === 'bank' || PAY_METHOD === 'split') ? (parseFloat(document.getElementById('pmBankAmt').value||'0')||0) : 0;
  const remDebt = PAY_METHOD === 'credit' ? t.grand : Math.max(0, t.grand - (cIn + bIn));
  if (!IS_RETURN && remDebt > 0 && (cParts[0] === 'CASH-CUST' || (lim > 0 && (bal + remDebt) > lim))) {
    document.getElementById('payErr').textContent = cParts[0] === 'CASH-CUST' ? '🚨 حوكمة الائتمان: اختر عميلاً مسجلاً للبيع الآجل.' : ('🚨 حوكمة الائتمان: الفاتورة تتجاوز سقف ائتمان العميل المتاح (' + fmt(lim - bal) + ' ج.س)!');
    return;
  }
  const payload = {
    action: 'checkout',
    tx_uuid: 'TX-' + TID + '-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8),
    is_return: IS_RETURN,
    branch_name: document.getElementById('shBranch')?.value || 'الفرع الرئيسي',
    cashier_name: document.getElementById('shCashier')?.value || 'كاشير 1',
    seller_name: document.getElementById('inSellerName')?.value.trim() || document.getElementById('shCashier')?.value || 'كاشير 1',
    order_type: document.getElementById('selOrdType')?.value || 'direct',
    order_tag: document.getElementById('inOrdTag')?.value.trim() || '',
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
    updateOfflineBadge();
    printThermalReceipt('OFF-' + Date.now(), payload, t, '', 0);
    finishSaleReset('OFF-' + Date.now(), t.grand, 0, '');
    return;
  }
  const r = await fetch('api/cashier_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
  const j = await r.json();
  if (!j.success && j.requires_manager_pin) {
    const pin = prompt(j.error + '\nأدخل رمز المدير السري للموافقة:');
    if (!pin) { document.getElementById('payErr').textContent = j.error; return; }
    payload.manager_pin = pin.trim();
    const r2 = await fetch('api/cashier_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
    const j2 = await r2.json();
    if (!j2.success) { document.getElementById('payErr').textContent = j2.error || 'رمز المدير غير صحيح'; return; }
    localStorage.setItem(LS_LAST_RCP, JSON.stringify({ inv: j2.invoice_no, p: payload, t, zatca: j2.zatca_tlv, pts: j2.loyalty_balance }));
    printThermalReceipt(j2.invoice_no, payload, t, j2.zatca_tlv, j2.loyalty_balance);
    finishSaleReset(j2.invoice_no, j2.grand_sdg, j2.change_due, j2.loyalty_balance);
    return;
  }
  if (!j.success) { document.getElementById('payErr').textContent = j.error || 'تعذر الحفظ'; return; }
  localStorage.setItem(LS_LAST_RCP, JSON.stringify({ inv: j.invoice_no, p: payload, t, zatca: j.zatca_tlv, pts: j.loyalty_balance }));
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
  const catInb = orders.filter(o => o.kds_status === 'catalog_pending' || o.kds_status === 'desk_pending');
  document.getElementById('catInboxCnt').textContent = catInb.length;
  document.getElementById('inboxList').innerHTML = catInb.map(o => `<div class="cline" style="border-color:${o.kds_status==='desk_pending'?'#38bdf8':'#10b981'}">
    <div class="ctop"><span>${o.kds_status==='desk_pending'?'🏦 تذكرة صالة ('+o.cashier_name+')':'📲 طلب كتالوج'} — ${o.customer_name} (${o.customer_phone || '-'}) #${o.invoice_no}</span><b style="color:var(--ok)">${fmt(o.total_sdg)} ج.س</b></div>
    <button type="button" class="btn b-sky" style="padding:8px;font-size:.82rem" onclick='loadCatalogOrderToCart(${o.id},${o.items_json})'>💳 سحب الفاتورة لشباك الكاشير لإتمام القبض</button>
  </div>`).join('') || '<div style="text-align:center;color:var(--mut);padding:14px">لا توجد تذاكر صالة أو طلبات كتالوج بانتظار التحصيل.</div>';

  const kdsAct = orders.filter(o => o.kds_status === 'preparing' || o.kds_status === 'ready');
  document.getElementById('kdsGrid').innerHTML = kdsAct.map(o => {
    let arr = []; try { arr = JSON.parse(o.items_json || '[]'); } catch (e) {}
    const mins = Math.max(0, Math.floor((Date.now() - new Date(String(o.created_at||'').replace(' ','T')).getTime()) / 60000)) || 0;
    const tCol = mins >= 15 ? 'var(--err)' : (mins >= 7 ? '#f59e0b' : '#10b981');
    return `<div class="card" style="border-color:${o.kds_status==='ready'?'#10b981':tCol}">
      <div class="ctop"><b>#${o.invoice_no}</b><span class="pill ${o.kds_status==='ready'?'p-ok':'p-warn'}">${o.kds_status==='ready'?'جاهز للتسليم':'⏱️ ' + mins + ' د • قيد التجهيز'}</span></div>
      <div style="font-size:.78rem;color:var(--mut)">👤 ${o.customer_name} • 🕒 ${String(o.created_at||'').slice(11,16)}</div>
      <div style="display:grid;gap:4px">${arr.map(i => `<div>▪ ${i.name} — <b>${i.qty} ${i.unit||''}</b>${i.note?` <small style="color:#f59e0b">[${i.note}]</small>`:''}</div>`).join('')}</div>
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

window.addEventListener('online', syncOfflineQueue);
window.addEventListener('offline', updateOfflineBadge);

function updateOfflineBadge() {
  const b = document.getElementById('offQueueBadge');
  if (!b) return;
  const q = JSON.parse(localStorage.getItem(LS_OFF_SALES) || '[]');
  const on = navigator.onLine;
  b.textContent = (on ? '🟢 متصل' : '🟠 أوفلاين') + ' (' + q.length + ')';
  b.className = 'pill ' + (on && !q.length ? 'p-ok' : 'p-warn');
}
async function syncOfflineQueue() {
  updateOfflineBadge();
  if (!navigator.onLine) return;
  const q = JSON.parse(localStorage.getItem(LS_OFF_SALES) || '[]');
  if (!q.length) return;
  const rem = [];
  for (const s of q) { try { await fetch('api/cashier_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(s) }); } catch (e) { rem.push(s); } }
  localStorage.setItem(LS_OFF_SALES, JSON.stringify(rem));
  updateOfflineBadge();
  bootstrapCashier();
}
function toggleItemFav(id) {
  FAV_IDS = FAV_IDS.includes(id) ? FAV_IDS.filter(x => x !== id) : [...FAV_IDS, id];
  localStorage.setItem(LS_FAVS, JSON.stringify(FAV_IDS)); renderGrid();
}
function toggleFavFilter() { ONLY_FAVS = !ONLY_FAVS; document.getElementById('favFilterBtn')?.classList.toggle('on', ONLY_FAVS); renderGrid(); }
function toggleWholesaleTier() {
  IS_WHOLESALE = !IS_WHOLESALE;
  const b = document.getElementById('priceTierBtn');
  if (b) { b.textContent = IS_WHOLESALE ? '🏢 جملة' : '🏷️ قطاعي'; b.classList.toggle('on', IS_WHOLESALE); }
  renderGrid();
}
function applyQuickPctDisc(pct) { const s = calcTotals().sub; document.getElementById('inDisc').value = Math.round(s * (pct / 100) * 100) / 100; renderCart(); }
function editLineNote(i) { const v = prompt('ملاحظة / إضافات الصنف (تظهر للمطبخ والمستودع والفاتورة):', PARKS[P_IDX][i].note || ''); if (v !== null) { PARKS[P_IDX][i].note = v.trim(); saveParks(); renderCart(); } }
function instantCashCheckout() { if (!PARKS[P_IDX].length) return; PAY_METHOD = 'cash'; document.getElementById('pmCashIn').value = calcTotals().grand; document.getElementById('pmBankAmt').value = 0; completeCheckout(); }
async function sendCartToCashierDesk() {
  if (!PARKS[P_IDX].length) return;
  const cParts = (document.getElementById('selCust').value || 'CASH-CUST|عميل صالة|').split('|');
  const r = await fetch('api/cashier_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'park_to_desk', customer_name: cParts[1] || 'عميل صالة', customer_phone: document.getElementById('inCustPhone').value.trim(), seller_name: document.getElementById('inSellerName')?.value.trim() || 'بائع الصالة', order_tag: document.getElementById('inOrdTag')?.value.trim() || '', branch_name: document.getElementById('shBranch')?.value || 'الفرع الرئيسي', items: PARKS[P_IDX] }) });
  const j = await r.json();
  if (j.success) { PARKS[P_IDX] = []; saveParks(); renderParks(); renderCart(); bootstrapCashier(); alert('📤 أُرسلت التذكرة لشباك الكاشير برقم [' + j.ticket_no + '] وإجمالي ' + fmt(j.total) + ' ج.س'); }
}
async function shiftCashIo(ioType) {
  const amt = parseFloat(document.getElementById('shIoAmt').value || '0') || 0;
  if (amt <= 0) return;
  const r = await fetch('api/cashier_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'shift_action', sub: 'cash_io', io_type: ioType, amount: amt }) });
  const j = await r.json();
  if (j.success) { document.getElementById('shIoAmt').value = ''; alert('✅ تم تسجيل حركة الدرج • الرصيد الدفتري المتوقع الآن: ' + fmt(j.new_expected) + ' ج.س'); } else alert(j.error || 'تنبيه');
}
function reprintLastReceipt() {
  const d = JSON.parse(localStorage.getItem(LS_LAST_RCP) || 'null');
  if (!d) { alert('لا توجد فاتورة سابقة محفوظة على هذا الجهاز بعد.'); return; }
  printThermalReceipt(d.inv, d.p, d.t, d.zatca, d.pts);
  if (d.p.customer_phone && confirm('إرسال نسخة إيصال واتساب للعميل (' + d.p.customer_phone + ')؟')) {
    const txt = '🧾 *فاتورة ' + d.inv + '*\n' + d.p.items.map(x => '• ' + x.name + ' x' + x.qty + ' = ' + fmt(x.price_sdg * x.qty)).join('\n') + '\n*الإجمالي: ' + fmt(d.t.grand) + ' ج.س*';
    window.open('https://wa.me/' + d.p.customer_phone.replace(/[^0-9]/g, '') + '?text=' + encodeURIComponent(txt), '_blank');
  } else window.print();
}
function printItemBarcodeLabel() {
  const nm = document.getElementById('qiName').value || 'صنف', pr = document.getElementById('qiPrice').value || '0', br = document.getElementById('qiBar').value || ('20' + String(Date.now()).slice(-10) + '1');
  document.getElementById('printArea').innerHTML = `<div style="text-align:center;font-family:monospace;padding:6px"><b>${nm}</b><div>${fmt(pr)} ج.س</div><div style="font-size:18px;letter-spacing:2px;margin-top:4px">||| ${br} |||</div></div>`;
  window.print();
}
document.addEventListener('keydown', e => {
  if (IS_PUB_CAT) return;
  if (e.key === 'F2') { e.preventDefault(); document.getElementById('qItem')?.focus(); }
  else if (e.key === 'F4') { e.preventDefault(); document.getElementById('inDisc')?.focus(); }
  else if (e.key === 'F8') { e.preventDefault(); P_IDX = (P_IDX + 1) % 5; renderParks(); renderCart(); }
  else if (e.key === 'F9') { e.preventDefault(); sendCartToCashierDesk(); }
  else if (e.key === 'F10') { e.preventDefault(); instantCashCheckout(); }
  else if (e.key === 'F12') { e.preventDefault(); openPayModal(); }
  else if (e.key === 'Escape') { document.querySelectorAll('.modal.open').forEach(m => m.classList.remove('open')); stopCamScanner(); }
});

function saveGovCfg() {
  localStorage.setItem(LS_GOV_CFG, JSON.stringify({ cost: !!document.getElementById('govLockCost')?.checked, stock: !!document.getElementById('govLockStock')?.checked, disc: !!document.getElementById('govLockDisc')?.checked }));
}
function logGovEvent(event_type, severity, details, amount) {
  fetch('api/cashier_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'gov_event', event_type, severity, cashier_name: document.getElementById('shCashier')?.value || 'كاشير 1', details, amount }) }).catch(() => {});
}
function renderAiCrossSell(cart) {
  const bar = document.getElementById('aiSuggestBar');
  if (!bar || IS_PUB_CAT || !cart.length) { if (bar) bar.style.display = 'none'; return; }
  const inIds = new Set(cart.map(x => String(x.id).split('-')[0]));
  const scores = {};
  inIds.forEach(id => { const mp = AI_PAIRS[id] || {}; Object.keys(mp).forEach(k => { if (!inIds.has(k)) scores[k] = (scores[k] || 0) + mp[k]; }); });
  let bestId = Object.keys(scores).sort((a, b) => scores[b] - scores[a])[0];
  let sug = bestId ? ITEMS.find(x => String(x.id) === bestId && x.stock > 0) : ITEMS.find(x => !inIds.has(String(x.id)) && x.stock > 0 && x.price > 0);
  if (!sug) { bar.style.display = 'none'; return; }
  bar.style.display = 'flex';
  bar.innerHTML = `<span>🤖 <b>اقتراح الذكاء الاصطناعي:</b> يُشترى مع السلة غالباً «${sug.name}» (${dispAmt(sug.price)})</span><button type="button" class="ibtn" style="border-color:#a78bfa;padding:3px 8px" onclick='addToCartById(${JSON.stringify(sug.id)})'>+ أضف</button>`;
}
function renderAiGovernancePanel() {
  const lowStock = ITEMS.filter(x => x.stock <= 3).slice(0, 4);
  const topMargin = [...ITEMS].sort((a, b) => ((b.price - b.cost) - (a.price - a.cost))).slice(0, 3);
  const crits = GOV_LOGS.filter(g => g.severity === 'critical').length, warns = GOV_LOGS.filter(g => g.severity === 'warn').length;
  const score = Math.max(40, 100 - (crits * 12) - (warns * 4));
  const sb = document.getElementById('aiGovScoreBadge');
  if (sb) { sb.textContent = '🛡️ مؤشر النزاهة والحوكمة: ' + score + '%'; sb.className = 'pill ' + (score >= 85 ? 'p-ok' : 'p-warn'); }
  const ib = document.getElementById('aiInsightsBox');
  if (ib) ib.innerHTML = `<div>🧠 <b>تحليل الذكاء الاصطناعي للمخزون والربحية:</b></div>
    <div>• <b>تنبيه وشك النفاد الوقائي:</b> ${lowStock.length ? lowStock.map(x => `${x.name} (${x.stock})`).join(' ، ') : 'لا توجد أصناف حرجة تحت حد الأمان.'}</div>
    <div>• <b>الأعلى هامش ربح للترشيح الذكي:</b> ${topMargin.length ? topMargin.map(x => `${x.name} (+${fmt(x.price - x.cost)})`).join(' ، ') : 'بانتظار حركة الأصناف.'}</div>`;
  const gl = document.getElementById('govAuditList');
  if (gl) gl.innerHTML = GOV_LOGS.map(g => `<div class="cline" style="border-color:${g.severity==='critical'?'var(--err)':(g.severity==='warn'?'#f59e0b':'#334155')}">
    <div class="ctop"><span>${g.severity==='critical'?'🚨':(g.severity==='warn'?'⚠️':'ℹ️')} ${g.details}</span><small style="font-family:monospace;color:#38bdf8">#${g.seal_hash}</small></div>
    <div style="font-size:.72rem;color:var(--mut)">👤 ${g.cashier_name} • 💰 ${fmt(g.amount_sdg)} ج.س • 🕒 ${g.created_at}</div>
  </div>`).join('') || '<div style="text-align:center;color:var(--mut);padding:12px">سجل الحوكمة الذرية نظيف 100% — لا توجد مخالفات أو تجاوزات مسجلة.</div>';
}
async function saveQuickCustomer() {
  const r = await fetch('api/cashier_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'quick_add_customer', name: document.getElementById('qcName').value, phone: document.getElementById('qcPhone').value, credit_limit: document.getElementById('qcLimit').value }) });
  const j = await r.json();
  if (j.success && j.customer) {
    const c = j.customer; CUSTOMERS.unshift(c);
    const sc = document.getElementById('selCust'), val = `${c.id}|${c.name}|${c.phone}|${c.credit_limit}|0`;
    sc.insertAdjacentHTML('beforeend', `<option value="${val}">${c.name} (${c.phone || 'بدون هاتف'})</option>`);
    sc.value = val; onSelectCustomer();
    document.getElementById('qCustModal').classList.remove('open');
  } else alert(j.error || 'تعذر حفظ العميل');
}
async function startCamScanner() {
  document.getElementById('camScanModal').classList.add('open');
  try {
    CAM_STREAM = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
    const v = document.getElementById('camVideo'); v.srcObject = CAM_STREAM;
    if ('BarcodeDetector' in window) {
      const det = new BarcodeDetector();
      CAM_TIMER = setInterval(async () => {
        try { const codes = await det.detect(v); if (codes.length && codes[0].rawValue) { handleBarcodeEnter(codes[0].rawValue); stopCamScanner(); } } catch (e) {}
      }, 280);
    } else document.getElementById('camHint').textContent = 'متصفح الجهاز لا يفعل BarcodeDetector الأصلي — استخدم حقل المسح المباشر أو قارئ البلوتوث.';
  } catch (e) { document.getElementById('camHint').textContent = 'تعذر الوصول للكاميرا — تأكد من منح إذن الكاميرا للمتصفح.'; }
}
function stopCamScanner() {
  if (CAM_TIMER) { clearInterval(CAM_TIMER); CAM_TIMER = null; }
  if (CAM_STREAM) { CAM_STREAM.getTracks().forEach(t => t.stop()); CAM_STREAM = null; }
  document.getElementById('camScanModal')?.classList.remove('open');
}
function startVoicePos() {
  const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (!SR) { alert('البحث الصوتي غير مدعوم في هذا المتصفح.'); return; }
  const rec = new SR(); rec.lang = 'ar-SA';
  rec.onresult = (ev) => {
    const spoken = (ev.results[0][0].transcript || '').trim();
    document.getElementById('qItem').value = spoken; renderGrid();
    const exact = ITEMS.find(x => x.name.trim() === spoken);
    if (exact) addToCart(exact, 1);
  };
  rec.start();
}

initTheme();
if (!IS_PUB_CAT && ['cds','kds'].includes(INIT_MODE)) setMode(INIT_MODE);
bootstrapCashier();
</script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v218" defer></script>
<script src="js/atomic-worldclass-addons.js?v=2027_v201" defer></script>
</body>
</html>
