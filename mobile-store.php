<?php
/**
 * 🛍️ MAGAIEES ERP 2027 — ATOMIC BRAND STOREFRONT & TALABAT COMMAND CENTER
 * Works BOTH as ERP-Integrated Atomic Mirror Mode AND Standalone Scoped Brand Mode!
 */
if (file_exists(__DIR__ . '/db_bridge.php')) require_once __DIR__ . '/db_bridge.php';
if (file_exists(__DIR__ . '/mobile_auth_guard.php')) require_once __DIR__ . '/mobile_auth_guard.php';
$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (function_exists('requireMobileAuth')) requireMobileAuth($pdo, false);
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<title>«طلب» — المتجر الأونلاين الذري | السيطرة ERP 2027</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
:root{--bg:#020617;--card:#0f172a;--card2:#17253d;--inp:#090f1f;--bdr:#334155;--txt:#ffffff;--mut:#94a3b8;--ok:#10b981;--gold:#f59e0b;--err:#ef4444;--sky:#0284c7;--vio:#7c3aed;--bw:2px}
html[data-mode="light"]{--bg:#F1F5F9;--card:#FFFFFF;--card2:#E2E8F0;--inp:#FFFFFF;--bdr:#0f172a;--txt:#090400;--mut:#334155;--ok:#047857;--gold:#b45309;--err:#be123c;--sky:#0369a1;--vio:#6d28d9;--bw:2.2px}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif;-webkit-tap-highlight-color:transparent}
body{background:var(--bg);color:var(--txt);min-height:100dvh;font-weight:900;padding-bottom:112px;overflow-x:hidden}
.hdr{position:sticky;top:0;z-index:50;background:var(--card);border-bottom:var(--bw) solid var(--bdr);padding:8px 10px;display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap;max-width:100%}
.brand{display:flex;align-items:center;gap:8px;min-width:0;max-width:100%}
.gem{width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,#10b981,#0284c7);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;box-shadow:0 0 14px rgba(16,185,129,.45);flex-shrink:0}
.ibtn{border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:6px 9px;font-size:.76rem;font-weight:900;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:4px;max-width:100%;white-space:nowrap}
.ibtn.ok{background:linear-gradient(135deg,#10b981,#047857);color:#fff;border-color:#34d399}
.ibtn.sky{background:linear-gradient(135deg,#0284c7,#0369a1);color:#fff;border-color:#38bdf8}
.ibtn.gold{background:linear-gradient(135deg,#f59e0b,#b45309);color:#fff;border-color:#fbbf24}
.ibtn.err{background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff;border-color:#fca5a5}
.nav7{display:flex;gap:6px;overflow-x:auto;padding:8px 12px;background:var(--card2);border-bottom:var(--bw) solid var(--bdr);scrollbar-width:none}
.nav7::-webkit-scrollbar{display:none}
.ntab{border:var(--bw) solid var(--bdr);background:var(--card);color:var(--txt);border-radius:12px;padding:7px 12px;font-size:.8rem;font-weight:900;cursor:pointer;white-space:nowrap}
.ntab.on{background:linear-gradient(135deg,#10b981,#0284c7);color:#fff;border-color:#34d399}
.wrap{max-width:1240px;margin:12px auto;padding:0 12px;display:grid;gap:12px}
.pane{display:none;gap:12px}
.pane.on{display:grid}
.card{background:var(--card);border:var(--bw) solid var(--bdr);border-radius:18px;padding:13px;display:grid;gap:10px}
.kgrid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
@media(min-width:780px){.kgrid{grid-template-columns:repeat(4,minmax(0,1fr))}}
.kpi{background:var(--card2);border:1.8px solid var(--bdr);border-radius:15px;padding:11px;display:grid;gap:4px}
.kpi small{font-size:.73rem;color:var(--mut)}
.kpi b{font-family:monospace;font-size:1.25rem}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.row3{display:grid;grid-template-columns:repeat(3,1fr);gap:7px}
@media(max-width:560px){.row3{grid-template-columns:1fr 1fr}}
input,select,textarea{width:100%;background:var(--inp);color:var(--txt);border:var(--bw) solid var(--bdr);border-radius:11px;padding:8px 10px;font-size:.88rem;font-weight:900}
.btn{width:100%;border:none;border-radius:13px;padding:11px;font-size:.92rem;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:6px}
.b-ok{background:linear-gradient(135deg,#10b981,#047857);color:#fff}
.b-sky{background:linear-gradient(135deg,#0284c7,#0369a1);color:#fff}
.b-gold{background:linear-gradient(135deg,#f59e0b,#b45309);color:#fff}
.b-vio{background:linear-gradient(135deg,#7c3aed,#5b21b6);color:#fff}
.cline{background:var(--card2);border:1.6px solid var(--bdr);border-radius:13px;padding:9px 11px;display:grid;gap:6px}
.pill{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:999px;font-size:.72rem;font-weight:900;white-space:nowrap}
.p-ok{background:rgba(16,185,129,.2);color:#10b981;border:1px solid #10b981}
.p-warn{background:rgba(245,158,11,.2);color:#f59e0b;border:1px solid #f59e0b}
.p-err{background:rgba(239,68,68,.2);color:#ef4444;border:1px solid #ef4444}
.p-sky{background:rgba(2,132,199,.2);color:#38bdf8;border:1px solid #38bdf8}
.pgrid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
@media(min-width:780px){.pgrid{grid-template-columns:repeat(4,minmax(0,1fr))}}
.modal{position:fixed;inset:0;z-index:90;background:rgba(2,6,23,.86);display:none;align-items:center;justify-content:center;padding:10px}
.modal.open{display:flex}
.mbox{background:var(--card);border:2.2px solid #10b981;border-radius:20px;padding:15px;width:100%;max-width:560px;max-height:92dvh;overflow-y:auto;display:grid;gap:10px}
.fbar{height:22px;border-radius:8px;background:linear-gradient(90deg,#10b981,#0284c7);transition:width .3s}
.swatch{width:28px;height:28px;border-radius:50%;border:2px solid var(--bdr);cursor:pointer}
@media print{body *{visibility:hidden}#awbPrint,#awbPrint *{visibility:visible}#awbPrint{position:fixed;inset:0;background:#fff;color:#000;padding:12px;width:80mm;font-family:monospace}}
</style>
</head>
<body>
<header class="hdr">
  <div class="brand">
    <div class="gem">🛍️</div>
    <div>
      <div style="font-size:1rem" id="hdrBrand">«طلب» — المتجر الأونلاين الذري</div>
      <div style="font-size:.7rem;color:var(--mut)">متجر براند مستقل + مرآة ERP المحاسبية + تأكيد + واتساب + استوديو AI</div>
    </div>
  </div>
  <div style="display:flex;gap:5px;align-items:center;flex-wrap:wrap">
    <button type="button" class="pill p-ok" id="modeBadge" onclick="quickToggleStoreMode()" style="cursor:pointer" title="اضغط للتبديل بين وضع المرآة المحاسبية ERP ووضع البراند المستقل">🏛️ مرآة ERP المتكاملة</button>
    <a class="ibtn sky" id="hdrOpenStore" href="store.php" target="_blank">🌐 فتح المتجر</a>
    <a class="ibtn" href="mobile-cashier.php">🛒 كاشير</a>
    <a class="ibtn" href="mobile-governance-center.php">🛡️ الحوكمة</a>
    <a class="ibtn" href="mobile-dashboard.php">↩ الرئيسية</a>
    <button type="button" class="ibtn" onclick="toggleTheme()">🌓</button>
  </div>
</header>

<nav class="nav7">
  <button type="button" class="ntab on" onclick="setTab('home',this)">📊 الرئيسية والرابط</button>
  <button type="button" class="ntab" onclick="setTab('orders',this)">📦 «طلب» — الطلبات (<span id="ordNewBadge">0</span>)</button>
  <button type="button" class="ntab" onclick="setTab('products',this)">🛍️ المنتجات + استوديو AI</button>
  <button type="button" class="ntab" onclick="setTab('ship_cpn',this)">🚚 الشحن والكوبونات</button>
  <button type="button" class="ntab" onclick="setTab('analytics',this)">📈 التقارير والسلات (<span id="abBadge">0</span>)</button>
  <button type="button" class="ntab" onclick="setTab('team',this)">👥 الفريق والصلاحيات</button>
  <button type="button" class="ntab" onclick="setTab('brand',this)">🎨 الهوية والحوكمة</button>
</nav>

<main class="wrap">
  <!-- TAB 1: DASHBOARD -->
  <section id="pane-home" class="pane on">
    <div id="newOrdAlert" style="display:none;background:linear-gradient(135deg,rgba(245,158,11,.22),rgba(16,185,129,.18));border:2px solid #f59e0b;border-radius:16px;padding:11px 14px;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
      <span id="newOrdAlertTxt">🔔 لديك طلبات جديدة بانتظار التأكيد!</span>
      <button type="button" class="ibtn gold" onclick="document.querySelectorAll('.ntab')[1].click()">مراجعة الطلبات ←</button>
    </div>

    <div class="kgrid">
      <div class="kpi" style="border-color:#10b981"><small>مبيعات اليوم (إجمالي الطلبات)</small><b id="kpiToday" style="color:var(--ok)">0</b><small id="kpiTodayCnt">0 طلب</small></div>
      <div class="kpi" style="border-color:#38bdf8"><small>إجمالي آخر 30 يوم</small><b id="kpi30Gross" style="color:#38bdf8">0</b><small id="kpi30Growth">مقارنة: 0%</small></div>
      <div class="kpi" style="border-color:#f59e0b"><small>💎 صافي الربح الحقيقي (بعد الشحن والتكلفة)</small><b id="kpi30Profit" style="color:#f59e0b">0</b><small id="kpi30Ship">الشحن منفصل: 0</small></div>
      <div class="kpi" style="border-color:#a855f7"><small>🚚 عهدة COD عند شركات الشحن</small><b id="kpiCod" style="color:#c084fc">0</b><small>جاهزة للتوريد للخزينة</small></div>
    </div>

    <div class="row2" style="grid-template-columns:repeat(auto-fit,minmax(290px,1fr))">
      <div class="card" style="border-color:#10b981;text-align:center">
        <div style="font-size:1rem">🌐 رابط وباركود متجرك الأونلاين الحي</div>
        <div style="background:#fff;padding:10px;border-radius:16px;width:186px;margin:0 auto;border:3px solid #10b981">
          <img id="storeQrImg" src="" alt="Store QR" style="width:160px;height:160px;display:block;margin:0 auto">
        </div>
        <input id="storeUrlOut" dir="ltr" readonly onclick="this.select()">
        <div class="row2">
          <button type="button" class="btn b-sky" onclick="copyStoreUrl()">📋 نسخ الرابط</button>
          <button type="button" class="btn b-ok" onclick="shareStoreWa()">📲 مشاركة واتساب</button>
        </div>
      </div>

      <div class="card" style="border-color:#f59e0b">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <span>⚠️ قرب يخلص — رادار المخزون الحرج</span>
          <button type="button" class="ibtn ok" onclick="openProductModal(null)">+ إضافة منتج سريع</button>
        </div>
        <div id="lowStockBox" style="display:grid;gap:7px"></div>
      </div>
    </div>
  </section>

  <!-- TAB 2: TALABAT / ORDERS -->
  <section id="pane-orders" class="pane">
    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
        <div style="display:flex;gap:5px;flex-wrap:wrap" id="ordFilterBar">
          <button type="button" class="ibtn ok" onclick="setOrdFilter('all',this)">الكل</button>
          <button type="button" class="ibtn" onclick="setOrdFilter('new',this)">🆕 جديدة</button>
          <button type="button" class="ibtn" onclick="setOrdFilter('confirmed',this)">✅ مؤكدة</button>
          <button type="button" class="ibtn" onclick="setOrdFilter('shipped',this)">🚚 بالشحن</button>
          <button type="button" class="ibtn" onclick="setOrdFilter('delivered',this)">🎉 اتسلّمت</button>
          <button type="button" class="ibtn" onclick="setOrdFilter('cancelled',this)">❌ ملغية/مرتجعة</button>
        </div>
        <button type="button" class="ibtn gold" onclick="openManualOrderModal()">➕ طلب يدوي (واتساب/سوشيال)</button>
      </div>
      <div id="ordersList" style="display:grid;gap:9px"></div>
    </div>
  </section>

  <!-- TAB 3: PRODUCTS + AI PHOTO STUDIO -->
  <section id="pane-products" class="pane">
    <div class="card">
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <input id="prdSearch" style="flex:1;min-width:180px" placeholder="🔍 دوّر على منتج..." oninput="renderProductsTab()">
        <button type="button" class="ibtn ok" onclick="openProductModal(null)">📸 + منتج جديد (استوديو الصور AI)</button>
      </div>
      <div id="productsGrid" class="pgrid"></div>
    </div>
  </section>

  <!-- TAB 4: SHIPPING ZONES, COUPONS & REVIEWS -->
  <section id="pane-ship_cpn" class="pane">
    <div class="row2" style="grid-template-columns:repeat(auto-fit,minmax(310px,1fr))">
      <div class="card">
        <div style="font-size:.98rem">🚚 مناطق وأسعار الشحن (حسب المحافظة / الولاية)</div>
        <div class="row2">
          <input id="znName" placeholder="اسم المحافظة / المنطقة">
          <input id="znFee" type="number" step="0.01" placeholder="سعر الشحن">
        </div>
        <div class="row3">
          <input id="znEta" value="1-3 أيام" placeholder="مدة التوصيل">
          <select id="znProv"><option value="local">مندوب محلي</option><option value="bosta">بوسطة (Bosta)</option><option value="aramex">أرامكس (Aramex)</option><option value="dhl">DHL</option></select>
          <label class="cline" style="display:flex;align-items:center;gap:5px;padding:6px"><input type="checkbox" id="znCod" checked style="width:auto"> COD</label>
        </div>
        <button type="button" class="btn b-sky" onclick="saveZone()">+ حفظ منطقة الشحن</button>
        <div id="zonesList" style="display:grid;gap:6px"></div>
      </div>

      <div class="card">
        <div style="font-size:.98rem">🎟️ الكوبونات والعروض (محمية بدرع حماية التكلفة)</div>
        <div class="row2">
          <input id="cpCode" dir="ltr" placeholder="كود الكوبون (مثال: SAVE10)" style="text-transform:uppercase">
          <select id="cpType">
            <option value="pct">خصم نسبة %</option>
            <option value="fixed">خصم مبلغ ثابت</option>
            <option value="free_ship">شحن مجاني</option>
            <option value="bogo_2_1">🎁 اشتري 2 والثالثة هدية (2+1)</option>
          </select>
        </div>
        <div class="row3">
          <input id="cpVal" type="number" step="0.01" placeholder="قيمة الخصم">
          <input id="cpMin" type="number" step="0.01" placeholder="الحد الأدنى للطلب">
          <input id="cpMax" type="number" step="0.01" placeholder="أقصى خصم">
        </div>
        <div class="row2">
          <input id="cpLim" type="number" placeholder="حد الاستخدام (0=مفتوح)">
          <input id="cpExp" type="date">
        </div>
        <button type="button" class="btn b-gold" onclick="saveCoupon()">+ تفعيل الكوبون الذري</button>
        <div id="couponsList" style="display:grid;gap:6px"></div>
      </div>
    </div>

    <div class="card">
      <div style="font-size:.98rem">⭐ آراء وتقييمات العملاء</div>
      <div id="reviewsList" style="display:grid;gap:7px"></div>
    </div>
  </section>

  <!-- TAB 5: ANALYTICS, FUNNEL & ABANDONED CARTS -->
  <section id="pane-analytics" class="pane">
    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
        <div style="display:flex;gap:6px">
          <button type="button" class="ibtn" id="rng-today" onclick="loadAnalytics('today')">اليوم</button>
          <button type="button" class="ibtn" id="rng-7d" onclick="loadAnalytics('7d')">آخر 7 أيام</button>
          <button type="button" class="ibtn ok" id="rng-30d" onclick="loadAnalytics('30d')">آخر 30 يوم</button>
        </div>
        <a id="csvExportBtn" class="ibtn gold" href="api/storefront_engine.php?action=export_csv&range=30d" target="_blank">📥 تنزيل تقرير Excel (CSV)</a>
      </div>

      <div id="anSummary" class="kgrid"></div>

      <div class="cline" style="border-color:#38bdf8">
        <div style="font-size:.92rem">🔻 قمع تحويل زيارات المتجر (Conversion Funnel)</div>
        <div id="funnelBars" style="display:grid;gap:6px"></div>
        <div id="funnelAdvice" style="font-size:.8rem;color:#fbbf24;margin-top:4px"></div>
      </div>

      <div class="row2" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">
        <div class="cline"><div style="font-size:.9rem">🏆 المنتجات الأكثر مبيعاً وربحية</div><div id="topProdsBox" style="display:grid;gap:5px"></div></div>
        <div class="cline"><div style="font-size:.9rem">🗺️ المحافظات الأكثر طلباً</div><div id="topGovsBox" style="display:grid;gap:5px"></div></div>
      </div>
    </div>

    <div class="card" style="border-color:#f59e0b">
      <div style="font-size:.98rem">🛒 السلات المتروكة — استرداد فوري عبر واتساب</div>
      <div id="abandonedList" style="display:grid;gap:7px"></div>
    </div>
  </section>

  <!-- TAB 6: TEAM & PERMISSIONS -->
  <section id="pane-team" class="pane">
    <div class="card">
      <div style="font-size:.98rem">👥 فريق العمل والصلاحيات (حتى 5 في وضع البراند المستقل • غير محدود في ERP)</div>
      <div class="row3">
        <input id="stName" placeholder="اسم الموظف">
        <input id="stPhone" dir="ltr" placeholder="رقم الواتساب">
        <input id="stRole" value="مسؤول طلبات" placeholder="المسمى (طلبات / منتجات)">
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;font-size:.8rem">
        <label class="cline" style="display:flex;align-items:center;gap:5px;padding:6px 10px"><input type="checkbox" id="pOrd" checked style="width:auto"> الطلبات</label>
        <label class="cline" style="display:flex;align-items:center;gap:5px;padding:6px 10px"><input type="checkbox" id="pPrd" style="width:auto"> المنتجات</label>
        <label class="cline" style="display:flex;align-items:center;gap:5px;padding:6px 10px"><input type="checkbox" id="pShp" style="width:auto"> الشحن</label>
        <label class="cline" style="display:flex;align-items:center;gap:5px;padding:6px 10px"><input type="checkbox" id="pCpn" style="width:auto"> الكوبونات</label>
        <label class="cline" style="display:flex;align-items:center;gap:5px;padding:6px 10px"><input type="checkbox" id="pRep" style="width:auto"> التقارير</label>
        <label class="cline" style="display:flex;align-items:center;gap:5px;padding:6px 10px"><input type="checkbox" id="pSet" style="width:auto"> الإعدادات</label>
      </div>
      <button type="button" class="btn b-ok" onclick="saveStaff()">+ إضافة عضو للفريق</button>
      <div id="staffList" style="display:grid;gap:7px"></div>
    </div>
  </section>

  <!-- TAB 7: BRAND IDENTITY, DUAL MODE & ATOMIC GOVERNANCE -->
  <section id="pane-brand" class="pane">
    <div class="card">
      <div style="font-size:1rem">🎨 إعدادات البراند والربط المزدوج (متكامل ERP ⇄ مستقل)</div>
      <div class="row2">
        <div><small style="font-size:.72rem;color:var(--mut)">اسم البراند / المتجر</small><input id="cfgBrand"></div>
        <div><small style="font-size:.72rem;color:var(--mut)">الرابط المختصر (Slug)</small><input id="cfgSlug" dir="ltr"></div>
      </div>
      <div class="row2">
        <div><small style="font-size:.72rem;color:var(--mut)">وضع التشغيل السيادي</small>
          <select id="cfgMode">
            <option value="integrated_erp">🏛️ وضع المرآة المحاسبية المتكامل (ERP + مخزون + قيود مزدوجة)</option>
            <option value="standalone_brand">🛍️ وضع البراند المستقل (متجر ومبيعات سريعة بدون قيود ERP)</option>
          </select>
        </div>
        <div><small style="font-size:.72rem;color:var(--mut)">دومين خاص (اختياري)</small><input id="cfgDomain" dir="ltr" placeholder="shop.yourbrand.com"></div>
      </div>
      <div class="row3">
        <div><small style="font-size:.72rem;color:var(--mut)">رقم واتساب المتجر</small><input id="cfgWa" dir="ltr"></div>
        <div><small style="font-size:.72rem;color:var(--mut)">حد الشحن المجاني</small><input id="cfgFreeShip" type="number" step="0.01"></div>
        <div><small style="font-size:.72rem;color:var(--mut)">سعر الشحن الافتراضي</small><input id="cfgFlatShip" type="number" step="0.01"></div>
      </div>
      <div class="row3">
        <div><small style="font-size:.72rem;color:var(--mut)">رمز العملة</small><input id="cfgSym" value="ج.س"></div>
        <div><small style="font-size:.72rem;color:var(--mut)">سعر صرف الدولار</small><input id="cfgFx" type="number" step="0.01"></div>
        <div><small style="font-size:.72rem;color:var(--mut)">لون الهوية الأساسي</small><input id="cfgPri" type="color" value="#10b981" style="height:40px"></div>
      </div>
      <input id="cfgAnn" placeholder="📢 شريط الإعلان العلوي (مثال: شحن مجاني للطلبات فوق 100,000)">
      <div class="row2">
        <input id="cfgHeroT" placeholder="عنوان البانر الرئيسي">
        <input id="cfgHeroS" placeholder="وصف قصير للبانر">
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;font-size:.8rem">
        <label class="cline" style="display:flex;align-items:center;gap:5px;padding:7px 10px"><input type="checkbox" id="cfgMirror" checked style="width:auto"> 🪞 ترحيل محاسبي مزدوج ذري (ERP Mirror)</label>
        <label class="cline" style="display:flex;align-items:center;gap:5px;padding:7px 10px"><input type="checkbox" id="cfgMarginLock" checked style="width:auto"> 🔒 قفل حماية التكلفة للكوبونات</label>
        <label class="cline" style="display:flex;align-items:center;gap:5px;padding:7px 10px"><input type="checkbox" id="cfgWaAuto" checked style="width:auto"> 📲 تأكيد طلبات واتساب مجاناً</label>
        <label class="cline" style="display:flex;align-items:center;gap:5px;padding:7px 10px"><input type="checkbox" id="cfgCod" checked style="width:auto"> 💵 الدفع عند الاستلام</label>
        <label class="cline" style="display:flex;align-items:center;gap:5px;padding:7px 10px"><input type="checkbox" id="cfgBank" checked style="width:auto"> 🏦 تحويل بنكي (تأكيد)</label>
        <label class="cline" style="display:flex;align-items:center;gap:5px;padding:7px 10px"><input type="checkbox" id="cfgCard" style="width:auto"> 💳 دفع بالبطاقة</label>
        <label class="cline" style="display:flex;align-items:center;gap:5px;padding:7px 10px"><input type="checkbox" id="cfgPub" checked style="width:auto"> 🌐 نشر المتجر للعملاء</label>
      </div>
      <button type="button" class="btn b-ok" onclick="saveConfig()">💾 حفظ إعدادات البراند والحوكمة</button>
    </div>

    <div class="card" style="border-color:#7c3aed">
      <div style="font-size:.96rem">⛓️ سجل الحوكمة الذرية المختوم (SHA-256 Chain)</div>
      <div id="govAuditBox" style="display:grid;gap:6px"></div>
    </div>
  </section>
</main>

<!-- PRODUCT + AI BACKGROUND REMOVER PHOTO STUDIO MODAL -->
<div class="modal" id="prdModal" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="mbox">
    <div style="display:flex;justify-content:space-between;align-items:center">
      <b id="pmTitle">📸 إضافة منتج واستوديو الصور الذكي</b>
      <button type="button" class="ibtn" onclick="document.getElementById('prdModal').classList.remove('open')">✕</button>
    </div>
    <input type="hidden" id="pmDbId">
    <input type="hidden" id="pmImgUrl">
    <div class="cline" style="text-align:center;border-color:#38bdf8">
      <canvas id="studioCanvas" width="420" height="420" style="width:200px;height:200px;margin:0 auto;border-radius:14px;background:#fff;border:2px solid var(--bdr);object-fit:contain"></canvas>
      <div style="display:flex;gap:6px;justify-content:center;flex-wrap:wrap">
        <label class="ibtn sky" style="cursor:pointer">📷 صوّر / اختر صورة<input type="file" id="pmPhotoIn" accept="image/*" capture="environment" style="display:none" onchange="loadStudioPhoto(this)"></label>
        <button type="button" class="ibtn ok" onclick="applyStudioBgRemove()">✨ إزالة الخلفية بضغطة</button>
        <button type="button" class="ibtn" onclick="resetStudioPhoto()">↩ الأصلية</button>
      </div>
      <div style="display:flex;gap:7px;justify-content:center;align-items:center;margin-top:4px">
        <small style="font-size:.72rem;color:var(--mut)">خلفية الاستوديو:</small>
        <span class="swatch" style="background:#ffffff" onclick="setStudioBg('#ffffff')" title="أبيض"></span>
        <span class="swatch" style="background:#e2e8f0" onclick="setStudioBg('#e2e8f0')" title="رمادي"></span>
        <span class="swatch" style="background:#f5f0e6" onclick="setStudioBg('#f5f0e6')" title="بيج"></span>
        <span class="swatch" style="background:#fce7f3" onclick="setStudioBg('#fce7f3')" title="وردي"></span>
        <span class="swatch" style="background:#e0f2fe" onclick="setStudioBg('#e0f2fe')" title="سماوي"></span>
      </div>
    </div>
    <div class="row2">
      <input id="pmName" placeholder="اسم المنتج *">
      <input id="pmCat" placeholder="التصنيف (ملابس / إلكترونيات)">
    </div>
    <div class="row3">
      <input id="pmPrice" type="number" step="0.01" placeholder="سعر البيع *">
      <input id="pmCompare" type="number" step="0.01" placeholder="السعر قبل الخصم">
      <input id="pmCost" type="number" step="0.01" placeholder="التكلفة (للحوكمة)">
    </div>
    <div class="row3">
      <input id="pmStock" type="number" step="0.01" placeholder="الكمية بالمخزن">
      <input id="pmUnit" value="قطعة" placeholder="الوحدة">
      <input id="pmLow" type="number" value="5" placeholder="تنبيه نقص المخزون">
    </div>
    <textarea id="pmDesc" rows="2" placeholder="وصف مختصر للمنتج..."></textarea>
    <div class="cline">
      <div style="display:flex;justify-content:space-between;align-items:center"><small>🎨 المقاسات والألوان (Variants)</small><button type="button" class="ibtn" onclick="addVariantRow()">+ خيار</button></div>
      <div id="varRows" style="display:grid;gap:5px"></div>
    </div>
    <div style="display:flex;gap:10px;font-size:.82rem">
      <label style="display:flex;align-items:center;gap:5px"><input type="checkbox" id="pmPub" checked style="width:auto"> منشور في المتجر</label>
      <label style="display:flex;align-items:center;gap:5px"><input type="checkbox" id="pmFeat" style="width:auto"> ⭐ منتج مميز</label>
    </div>
    <button type="button" class="btn b-ok" id="btnSavePrd" onclick="saveProduct()">💾 نشر وحفظ المنتج بالمتجر والمخزن</button>
  </div>
</div>

<!-- MANUAL SOCIAL ORDER MODAL (+ طلب يدوي) -->
<div class="modal" id="manModal" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="mbox">
    <div style="display:flex;justify-content:space-between;align-items:center">
      <b>➕ إضافة طلب يدوي (واتساب / إنستغرام / فيسبوك)</b>
      <button type="button" class="ibtn" onclick="document.getElementById('manModal').classList.remove('open')">✕</button>
    </div>
    <div class="row3">
      <select id="moSrc"><option value="whatsapp_manual">💬 واتساب</option><option value="instagram_manual">📸 إنستغرام</option><option value="facebook_manual">📘 فيسبوك</option><option value="phone_manual">📞 اتصال</option></select>
      <input id="moName" placeholder="اسم العميل *">
      <input id="moPhone" dir="ltr" placeholder="رقم الهاتف *">
    </div>
    <div class="row2">
      <select id="moGov"></select>
      <input id="moAddr" placeholder="العنوان التفصيلي">
    </div>
    <div class="row3">
      <select id="moItemSel"></select>
      <input id="moItemQty" type="number" min="1" value="1" placeholder="الكمية">
      <button type="button" class="ibtn ok" onclick="addManItem()">+ إضافة صنف</button>
    </div>
    <div id="moItemsList" style="display:grid;gap:5px"></div>
    <div class="row3">
      <select id="moPay"><option value="cod">💵 عند الاستلام</option><option value="bank_transfer">🏦 تحويل بنكي</option></select>
      <input id="moShip" type="number" step="0.01" placeholder="الشحن (اختياري)">
      <input id="moDisc" type="number" step="0.01" placeholder="خصم مباشر">
    </div>
    <button type="button" class="btn b-gold" onclick="submitManualOrder()">✅ تسجيل الطلب وحجز المخزون فوراً</button>
  </div>
</div>

<!-- ORDER DETAIL & SHIPPING / COD / ERP MODAL -->
<div class="modal" id="ordModal" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="mbox" id="ordModalBody"></div>
</div>

<!-- THERMAL 80MM WAYBILL (البوليصة) PRINT AREA -->
<div id="awbPrint" style="display:none"></div>

<script>
let DATA = null, ORD_FILTER = 'all', CUR_RANGE = '30d', MAN_ITEMS = [];
let STUDIO_IMG = null, STUDIO_BG = '#ffffff', STUDIO_REMOVED = false, STUDIO_DIRTY = false;

function esc(s) { return String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m])); }
function fmt(n) { return Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }); }
function sym() { return DATA?.config?.currency_symbol || 'ج.س'; }
function toggleTheme() {
  const cur = document.documentElement.getAttribute('data-mode') === 'light' ? 'dark' : 'light';
  document.documentElement.setAttribute('data-mode', cur);
  localStorage.setItem('mg_sf_adm_theme', cur);
}
if (localStorage.getItem('mg_sf_adm_theme') === 'light') document.documentElement.setAttribute('data-mode', 'light');

function setTab(k, el) {
  document.querySelectorAll('.pane').forEach(p => p.classList.remove('on'));
  document.querySelectorAll('.ntab').forEach(b => b.classList.remove('on'));
  document.getElementById('pane-' + k)?.classList.add('on');
  if (el) el.classList.add('on');
}

async function apiPost(payload) {
  const r = await fetch('api/storefront_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
  return await r.json();
}

async function bootstrapStore() {
  const r = await fetch('api/storefront_engine.php?action=bootstrap&range=' + CUR_RANGE);
  const j = await r.json();
  if (!j.success) { alert(j.error || 'تعذر تحميل بيانات المتجر'); return; }
  DATA = j;
  renderAll();
}

function renderAll() {
  const c = DATA.config || {}, u = DATA.urls || {}, t = DATA.today_analytics?.current || {}, a = DATA.analytics?.current || {};
  document.getElementById('hdrBrand').textContent = (c.brand_name || 'متجرك الأونلاين') + ' — المتجر الذري';
  document.getElementById('hdrOpenStore').href = u.store_url || 'store.php';
  const mb = document.getElementById('modeBadge');
  const isErp = c.store_mode !== 'standalone_brand';
  mb.textContent = isErp ? '🏛️ مرآة ERP المتكاملة' : '🛍️ وضع البراند المستقل';
  mb.className = 'pill ' + (isErp ? 'p-ok' : 'p-warn');

  const newCnt = (DATA.orders || []).filter(o => o.order_status === 'new').length;
  document.getElementById('ordNewBadge').textContent = newCnt;
  document.getElementById('abBadge').textContent = (DATA.abandoned_carts || []).length;
  const al = document.getElementById('newOrdAlert');
  if (newCnt > 0) { al.style.display = 'flex'; document.getElementById('newOrdAlertTxt').textContent = `🔔 عندك ${newCnt} طلب جديد بانتظار التأكيد والشحن!`; }
  else al.style.display = 'none';

  document.getElementById('kpiToday').textContent = fmt(t.gross_total) + ' ' + sym();
  document.getElementById('kpiTodayCnt').textContent = (t.orders_count || 0) + ' طلب';
  document.getElementById('kpi30Gross').textContent = fmt(a.gross_total) + ' ' + sym();
  const gPct = Number(DATA.analytics?.growth_pct || 0);
  document.getElementById('kpi30Growth').textContent = `مقارنة بالفترة السابقة: ${gPct >= 0 ? '+' : ''}${gPct}%`;
  document.getElementById('kpi30Profit').textContent = fmt(a.net_profit) + ' ' + sym();
  document.getElementById('kpi30Ship').textContent = 'الشحن منفصل: ' + fmt(a.shipping_total) + ' ' + sym();
  document.getElementById('kpiCod').textContent = fmt(a.cod_with_courier) + ' ' + sym();

  document.getElementById('storeUrlOut').value = u.store_url || '';
  document.getElementById('storeQrImg').src = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' + encodeURIComponent(u.store_url || '');

  document.getElementById('lowStockBox').innerHTML = (DATA.low_stock || []).map(x => `
    <div class="cline" style="grid-template-columns:1fr auto;align-items:center;border-color:${x.stock<=0?'var(--err)':'#f59e0b'}">
      <div><b>${esc(x.name)}</b><div style="font-size:.73rem;color:var(--mut)">السعر: ${fmt(x.price)} ${sym()}</div></div>
      <span class="pill ${x.stock<=0?'p-err':'p-warn'}">المتبقي: ${x.stock}</span>
    </div>`).join('') || '<div style="text-align:center;color:var(--mut);padding:16px">✅ جميع أصناف المتجر فوق حد الأمان.</div>';

  renderOrdersTab();
  renderProductsTab();
  renderShipCpnTab();
  renderAnalyticsTab(DATA.analytics);
  renderTeamTab();
  renderBrandTab();
}

function copyStoreUrl() {
  navigator.clipboard?.writeText(document.getElementById('storeUrlOut').value);
  alert('✅ تم نسخ رابط متجرك!');
}
function shareStoreWa() {
  const txt = `🛍️ تسوّق الآن من متجر *${DATA.config.brand_name}* أونلاين:\n${DATA.urls.store_url}`;
  window.open('https://wa.me/?text=' + encodeURIComponent(txt), '_blank');
}
async function quickToggleStoreMode() {
  const next = DATA.config.store_mode === 'standalone_brand' ? 'integrated_erp' : 'standalone_brand';
  const msg = next === 'integrated_erp' ? 'تفعيل وضع المرآة المحاسبية الكامل (ERP + قيود مزدوجة)؟' : 'التبديل إلى وضع البراند المستقل (بدون ترحيل قيود ERP)؟';
  if (!confirm(msg)) return;
  const j = await apiPost({ action: 'save_config', store_mode: next, erp_accounting_mirror: next === 'integrated_erp' ? 1 : 0 });
  if (j.success) bootstrapStore(); else alert(j.error);
}

// ─── ORDERS (TALABAT) ───
function setOrdFilter(f, el) {
  ORD_FILTER = f;
  document.querySelectorAll('#ordFilterBar .ibtn').forEach(b => b.classList.remove('ok'));
  el.classList.add('ok');
  renderOrdersTab();
}
function renderOrdersTab() {
  const stLabels = { new:'🆕 جديد', confirmed:'✅ مؤكد', preparing:'📦 تجهيز', shipped:'🚚 بالشحن', delivered:'🎉 اتسلّم', cancelled:'❌ ملغي', returned:'↩ مرتجع' };
  const srcLabels = { online_store:'🌐 المتجر', whatsapp_manual:'💬 واتساب', instagram_manual:'📸 إنستغرام', facebook_manual:'📘 فيسبوك', phone_manual:'📞 اتصال' };
  const list = (DATA.orders || []).filter(o => ORD_FILTER === 'all' || (ORD_FILTER === 'cancelled' ? ['cancelled','returned'].includes(o.order_status) : o.order_status === ORD_FILTER));
  document.getElementById('ordersList').innerHTML = list.map(o => `
    <div class="cline" style="cursor:pointer;border-color:${o.order_status==='new'?'#f59e0b':(o.order_status==='delivered'?'#10b981':'var(--bdr)')}" onclick="openOrderDetail(${o.id})">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px">
        <span><b>#${esc(o.order_no)}</b> • ${esc(o.customer_name)} <small style="color:var(--mut)">(${esc(o.customer_phone)})</small></span>
        <div style="display:flex;gap:5px;flex-wrap:wrap">
          <span class="pill p-sky">${srcLabels[o.order_source] || o.order_source}</span>
          <span class="pill ${o.order_status==='delivered'?'p-ok':(o.order_status==='new'?'p-warn':'p-sky')}">${stLabels[o.order_status] || o.order_status}</span>
        </div>
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;font-size:.8rem;flex-wrap:wrap;gap:6px">
        <span style="color:var(--mut)">📍 ${esc(o.governorate || 'عام')} • ${(o.items||[]).length} صنف • ${o.pay_method==='cod'?'💵 COD':'🏦 تحويل'}${o.erp_jv_no?` • 🏛️ ${esc(o.erp_jv_no)}`:''}</span>
        <span>الإجمالي: <b style="color:var(--ok);font-family:monospace">${fmt(o.grand_total_sdg)} ${sym()}</b> <small style="color:#f59e0b">(ربح: ${fmt(o.net_profit_sdg)})</small></span>
      </div>
    </div>`).join('') || '<div style="text-align:center;color:var(--mut);padding:20px">لا توجد طلبات في هذا التبويب حالياً.</div>';
}

function openOrderDetail(id) {
  const o = (DATA.orders || []).find(x => Number(x.id) === Number(id));
  if (!o) return;
  const locked = Number(o.locked_after_ship) === 1 || ['shipped','delivered'].includes(o.order_status);
  const waNum = String(o.customer_phone || '').replace(/[^\d]/g, '');
  document.getElementById('ordModalBody').innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:center">
      <b>📦 الطلب #${esc(o.order_no)}</b>
      <button type="button" class="ibtn" onclick="document.getElementById('ordModal').classList.remove('open')">✕</button>
    </div>
    <div class="cline">
      <div>👤 <b>${esc(o.customer_name)}</b> • <span dir="ltr">${esc(o.customer_phone)}</span></div>
      <div style="font-size:.8rem;color:var(--mut)">📍 ${esc(o.governorate)} — ${esc(o.address_detail)}</div>
      <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:4px">
        <a class="ibtn ok" href="https://wa.me/${waNum}" target="_blank">💬 واتساب العميل</a>
        <a class="ibtn sky" href="tel:${esc(o.customer_phone)}">📞 اتصال</a>
        <button type="button" class="ibtn" onclick="navigator.clipboard?.writeText('${esc(o.track_url)}');alert('تم نسخ رابط التتبع!')">🔗 رابط التتبع</button>
        <button type="button" class="ibtn gold" onclick="printAwb(${o.id})">🖨️ البوليصة</button>
      </div>
    </div>
    <div style="display:grid;gap:5px">${(o.items||[]).map(it => `<div class="cline" style="display:flex;justify-content:space-between"><span>${esc(it.name)} ${it.variant?`[${esc(it.variant)}]`:''} × ${it.qty}</span><b>${fmt(it.line_total)} ${sym()}</b></div>`).join('')}</div>
    <div class="cline" style="border-color:#10b981">
      <div style="display:flex;justify-content:space-between;font-size:.8rem"><span>البضاعة (${fmt(o.subtotal_sdg)}) − خصم (${fmt(o.discount_sdg)}) + شحن (${fmt(o.shipping_sdg)}):</span><b style="color:var(--ok)">${fmt(o.grand_total_sdg)} ${sym()}</b></div>
      <div style="display:flex;justify-content:space-between;font-size:.78rem;color:#f59e0b"><span>التكلفة COGS: ${fmt(o.cogs_sdg)}</span><b>💎 صافي الربح الحقيقي: ${fmt(o.net_profit_sdg)} ${sym()}</b></div>
      ${o.erp_invoice_no ? `<div style="font-size:.76rem;color:#38bdf8">🏛️ مرآة ERP: فاتورة <b>${esc(o.erp_invoice_no)}</b> • قيد <b>${esc(o.erp_jv_no)}</b> ${o.cod_settled_jv_no?('• توريد COD: <b>'+esc(o.cod_settled_jv_no)+'</b>'):''}</div>` : ''}
      ${o.bank_ref ? `<div style="font-size:.78rem">🏦 رقم تحويل: <b dir="ltr">${esc(o.bank_ref)}</b> ${Number(o.takeed_verified)?'<span class="pill p-ok">✓ موثّق بتأكيد</span>':`<button type="button" class="ibtn ok" onclick="verifyBank(${o.id})">✓ توثيق عبر تأكيد</button>`}</div>` : ''}
    </div>
    ${locked ? `<div class="pill p-warn">🔒 الطلب اتشحن خلاص — التعديل مقفل ذرياً قبل الشحن فقط</div>` : `
      <div class="row2"><input id="edAddr" value="${esc(o.address_detail)}" placeholder="تعديل العنوان"><button type="button" class="ibtn" onclick="quickEditAddr(${o.id})">✏️ حفظ تعديل العنوان</button></div>`}
    <div class="row2">
      <select id="shProv"><option value="bosta" ${o.courier_provider==='bosta'?'selected':''}>بوسطة (Bosta)</option><option value="aramex" ${o.courier_provider==='aramex'?'selected':''}>أرامكس (Aramex)</option><option value="local" ${o.courier_provider==='local'?'selected':''}>مندوب محلي</option><option value="dhl" ${o.courier_provider==='dhl'?'selected':''}>DHL</option></select>
      <input id="shTrack" dir="ltr" value="${esc(o.tracking_no || '')}" placeholder="رقم البوليصة / التتبع">
    </div>
    <div class="row3">
      ${o.order_status==='new'?`<button type="button" class="ibtn ok" onclick="moveOrder(${o.id},'confirmed')">✅ تأكيد الطلب</button>`:''}
      ${['new','confirmed','preparing'].includes(o.order_status)?`<button type="button" class="ibtn sky" onclick="moveOrder(${o.id},'shipped')">🚚 شحن + قفل</button>`:''}
      ${['confirmed','preparing','shipped'].includes(o.order_status)?`<button type="button" class="ibtn ok" onclick="moveOrder(${o.id},'delivered')">🎉 اتسلّم للعميل</button>`:''}
      ${o.order_status==='delivered'&&o.pay_method==='cod'&&o.payment_status!=='cod_settled'?`<button type="button" class="ibtn gold" onclick="settleCod(${o.id})">💰 توريد COD للخزينة</button>`:''}
      ${!['cancelled','returned'].includes(o.order_status)?`<button type="button" class="ibtn err" onclick="moveOrder(${o.id},'${o.order_status==='delivered'?'returned':'cancelled'}')">${o.order_status==='delivered'?'↩ مرتجع + عكس':'❌ إلغاء + إرجاع مخزون'}</button>`:''}
    </div>
  `;
  document.getElementById('ordModal').classList.add('open');
}

async function moveOrder(order_id, target_status) {
  let pin = '';
  const payload = { action: 'transition_order', order_id, target_status, courier_provider: document.getElementById('shProv')?.value || 'local', tracking_no: document.getElementById('shTrack')?.value?.trim() || '' };
  let j = await apiPost(payload);
  if (!j.success && j.requires_manager_pin) {
    pin = prompt(j.error + '\nأدخل رمز المدير:');
    if (!pin) return;
    payload.manager_pin = pin;
    j = await apiPost(payload);
  }
  if (!j.success) { alert(j.error || 'تعذر تحديث الحالة'); return; }
  document.getElementById('ordModal').classList.remove('open');
  await bootstrapStore();
  if (j.erp_jv_no) alert(`✅ تم التسليم والترحيل المحاسبي الذري!\nفاتورة: ${j.erp_invoice_no}\nقيد متوازن: ${j.erp_jv_no}`);
}
async function settleCod(order_id) {
  const dest = confirm('توريد مبلغ التحصيل إلى الخزينة الرئيسية (موافق) أم البنك الرئيسي (إلغاء)؟') ? 'safe-001' : 'bank-001';
  const j = await apiPost({ action: 'settle_cod', order_id, dest_account: dest });
  if (j.success) { alert('✅ تم توريد الـ COD بقيد محاسبي: ' + j.cod_settled_jv_no); document.getElementById('ordModal').classList.remove('open'); bootstrapStore(); }
  else alert(j.error);
}
async function verifyBank(order_id) {
  const j = await apiPost({ action: 'verify_bank_payment', order_id });
  if (j.success) { alert('✅ تم توثيق التحويل عبر درع تأكيد'); document.getElementById('ordModal').classList.remove('open'); bootstrapStore(); }
  else alert(j.error);
}
async function quickEditAddr(order_id) {
  const j = await apiPost({ action: 'edit_order', order_id, address_detail: document.getElementById('edAddr').value });
  if (j.success) { alert('✅ تم تحديث العنوان'); bootstrapStore(); } else alert(j.error);
}
function printAwb(id) {
  const o = (DATA.orders || []).find(x => Number(x.id) === Number(id));
  if (!o) return;
  const qr = 'https://api.qrserver.com/v1/create-qr-code/?size=130x130&data=' + encodeURIComponent(o.track_url);
  const el = document.getElementById('awbPrint');
  el.style.display = 'block';
  el.innerHTML = `<div style="text-align:center"><h3>${esc(DATA.config.brand_name)}</h3><div>بوليصة شحن AWB • ${esc(o.courier_provider||'محلي')}</div>
    <div style="font-size:16px;font-weight:900;margin:4px 0">#${esc(o.order_no)}</div>
    ${o.tracking_no?`<div>التتبع: ${esc(o.tracking_no)}</div>`:''}<hr>
    <div style="text-align:right">العميل: ${esc(o.customer_name)}<br>الهاتف: ${esc(o.customer_phone)}<br>المنطقة: ${esc(o.governorate)}<br>العنوان: ${esc(o.address_detail)}</div><hr>
    ${(o.items||[]).map(x=>`<div style="display:flex;justify-content:space-between"><span>${esc(x.name)} x${x.qty}</span><b>${fmt(x.line_total)}</b></div>`).join('')}<hr>
    <div style="font-size:16px;font-weight:900">${o.pay_method==='cod'?('التحصيل COD: ' + fmt(o.grand_total_sdg) + ' ' + sym()):'مدفوع مسبقاً ✓'}</div>
    <img src="${qr}" style="width:120px;height:120px;margin:8px auto;display:block"></div>`;
  window.print();
  setTimeout(() => { el.style.display = 'none'; }, 500);
}

// ─── MANUAL ORDER (+ طلب يدوي) ───
function openManualOrderModal() {
  MAN_ITEMS = [];
  document.getElementById('moGov').innerHTML = `<option value="">اختر المنطقة</option>` + (DATA.zones || []).map(z => `<option value="${esc(z.zone_name)}">${esc(z.zone_name)} (${fmt(z.shipping_fee)})</option>`).join('');
  document.getElementById('moItemSel').innerHTML = (DATA.items || []).map(it => `<option value="${it.db_id}">${esc(it.name)} (${fmt(it.price)} • مخزون: ${it.stock})</option>`).join('');
  renderManItems();
  document.getElementById('manModal').classList.add('open');
}
function addManItem() {
  const dbId = parseInt(document.getElementById('moItemSel').value, 10);
  const qty = parseFloat(document.getElementById('moItemQty').value) || 1;
  const it = (DATA.items || []).find(x => x.db_id === dbId);
  if (!it) return;
  MAN_ITEMS.push({ db_id: dbId, id: it.id, name: it.name, price: it.price, qty });
  renderManItems();
}
function renderManItems() {
  document.getElementById('moItemsList').innerHTML = MAN_ITEMS.map((x, i) => `<div class="cline" style="grid-template-columns:1fr auto"><span>${esc(x.name)} × ${x.qty} (${fmt(x.price*x.qty)})</span><button type="button" class="ibtn err" onclick="MAN_ITEMS.splice(${i},1);renderManItems()">✕</button></div>`).join('');
}
async function submitManualOrder() {
  const j = await apiPost({
    action: 'create_manual_order',
    order_source: document.getElementById('moSrc').value,
    customer_name: document.getElementById('moName').value.trim(),
    customer_phone: document.getElementById('moPhone').value.trim(),
    governorate: document.getElementById('moGov').value,
    address_detail: document.getElementById('moAddr').value.trim(),
    pay_method: document.getElementById('moPay').value,
    shipping_override: document.getElementById('moShip').value !== '' ? document.getElementById('moShip').value : undefined,
    manual_discount: parseFloat(document.getElementById('moDisc').value) || 0,
    items: MAN_ITEMS
  });
  if (!j.success) { alert(j.error || 'تعذر تسجيل الطلب'); return; }
  document.getElementById('manModal').classList.remove('open');
  alert(`✅ تم تسجيل الطلب اليدوي #${j.order_no} وحجز المخزون ذرياً!`);
  bootstrapStore();
}

// ─── PRODUCTS + CLIENT-SIDE AI BACKGROUND REMOVER STUDIO ───
function renderProductsTab() {
  const q = (document.getElementById('prdSearch').value || '').trim().toLowerCase();
  const list = (DATA.items || []).filter(x => !q || x.name.toLowerCase().includes(q) || (x.category || '').toLowerCase().includes(q));
  document.getElementById('productsGrid').innerHTML = list.map(it => `
    <div class="cline" style="cursor:pointer;padding:9px" onclick="openProductModal(${it.db_id})">
      <div style="aspect-ratio:1/1;border-radius:12px;background:var(--card);overflow:hidden;display:flex;align-items:center;justify-content:center">
        ${it.image ? `<img src="${esc(it.image)}" style="width:100%;height:100%;object-fit:cover">` : `<span style="font-size:2.2rem">📦</span>`}
      </div>
      <div style="font-size:.85rem">${esc(it.name)}</div>
      <div style="display:flex;justify-content:space-between;align-items:center">
        <b style="color:var(--ok);font-family:monospace">${fmt(it.price)} ${sym()}</b>
        <span class="pill ${it.stock<=it.low_stock_alert?'p-warn':'p-ok'}">المخزون: ${it.stock}</span>
      </div>
      <div style="font-size:.7rem;color:var(--mut)">${it.published?'🟢 منشور':'⚫ مخفي'} • ${(it.variants||[]).length} خيارات</div>
    </div>`).join('') || '<div style="grid-column:1/-1;text-align:center;color:var(--mut);padding:24px">لم تضف أي منتجات بعد — اضغط «+ منتج جديد» وصوّر أول منتج!</div>';
}

function drawStudioCanvas(removeBg) {
  const cv = document.getElementById('studioCanvas');
  const ctx = cv.getContext('2d', { willReadFrequently: true });
  ctx.fillStyle = STUDIO_BG;
  ctx.fillRect(0, 0, cv.width, cv.height);
  if (!STUDIO_IMG) return;
  const scale = Math.min((cv.width - 28) / STUDIO_IMG.width, (cv.height - 28) / STUDIO_IMG.height);
  const w = Math.round(STUDIO_IMG.width * scale), h = Math.round(STUDIO_IMG.height * scale);
  const x = Math.round((cv.width - w) / 2), y = Math.round((cv.height - h) / 2);

  if (!removeBg) {
    ctx.drawImage(STUDIO_IMG, x, y, w, h);
    return;
  }
  // Smart Client-Side Flood/Corner Chroma Background Remover + Studio Shadow
  const tmp = document.createElement('canvas'); tmp.width = w; tmp.height = h;
  const tctx = tmp.getContext('2d', { willReadFrequently: true });
  tctx.drawImage(STUDIO_IMG, 0, 0, w, h);
  const imgData = tctx.getImageData(0, 0, w, h);
  const d = imgData.data;
  // Sample 4 corner pixels as background reference
  const corners = [0, (w - 1) * 4, ((h - 1) * w) * 4, ((h - 1) * w + (w - 1)) * 4];
  let br = 0, bg = 0, bb = 0;
  corners.forEach(idx => { br += d[idx]; bg += d[idx + 1]; bb += d[idx + 2]; });
  br /= 4; bg /= 4; bb /= 4;
  const tol = 58;
  for (let i = 0; i < d.length; i += 4) {
    const dist = Math.hypot(d[i] - br, d[i + 1] - bg, d[i + 2] - bb);
    if (dist < tol) d[i + 3] = 0;
    else if (dist < tol + 22) d[i + 3] = Math.round(((dist - tol) / 22) * 255);
  }
  tctx.putImageData(imgData, 0, 0);
  ctx.save();
  ctx.shadowColor = 'rgba(15,23,42,0.22)';
  ctx.shadowBlur = 18;
  ctx.shadowOffsetY = 10;
  ctx.drawImage(tmp, x, y);
  ctx.restore();
}
function loadStudioPhoto(inp) {
  const f = inp.files?.[0]; if (!f) return;
  const reader = new FileReader();
  reader.onload = ev => {
    const im = new Image();
    im.onload = () => { STUDIO_IMG = im; STUDIO_REMOVED = false; STUDIO_DIRTY = true; drawStudioCanvas(false); };
    im.src = ev.target.result;
  };
  reader.readAsDataURL(f);
}
function applyStudioBgRemove() { if (!STUDIO_IMG) return alert('اختر أو صوّر صورة أولاً'); STUDIO_REMOVED = true; STUDIO_DIRTY = true; drawStudioCanvas(true); }
function resetStudioPhoto() { if (!STUDIO_IMG) return; STUDIO_REMOVED = false; drawStudioCanvas(false); }
function setStudioBg(hex) { STUDIO_BG = hex; if (STUDIO_IMG) { STUDIO_DIRTY = true; drawStudioCanvas(STUDIO_REMOVED); } }

function addVariantRow(v = {}) {
  document.getElementById('varRows').insertAdjacentHTML('beforeend', `<div class="row3 var-row">
    <input class="vr-lbl" value="${esc(v.label||'')}" placeholder="المقاس/اللون (مثال: L / أسود)">
    <input class="vr-prc" type="number" step="0.01" value="${esc(v.price||'')}" placeholder="السعر">
    <input class="vr-stk" type="number" step="0.01" value="${esc(v.stock||'')}" placeholder="المخزون">
  </div>`);
}
function openProductModal(dbId) {
  STUDIO_IMG = null; STUDIO_REMOVED = false; STUDIO_DIRTY = false; STUDIO_BG = '#ffffff';
  const cv = document.getElementById('studioCanvas');
  cv.getContext('2d').clearRect(0, 0, cv.width, cv.height);
  const it = dbId ? (DATA.items || []).find(x => x.db_id === dbId) : null;
  document.getElementById('pmTitle').textContent = it ? ('✏️ تعديل: ' + it.name) : '📸 منتج جديد + استوديو AI';
  document.getElementById('pmDbId').value = it ? it.db_id : '';
  document.getElementById('pmImgUrl').value = it ? (it.image || '') : '';
  document.getElementById('pmName').value = it ? it.name : '';
  document.getElementById('pmCat').value = it ? it.category : 'عام';
  document.getElementById('pmPrice').value = it ? it.price : '';
  document.getElementById('pmCompare').value = it ? (it.compare_price || '') : '';
  document.getElementById('pmCost').value = it ? it.cost : '';
  document.getElementById('pmStock').value = it ? it.stock : 10;
  document.getElementById('pmUnit').value = it ? it.unit : 'قطعة';
  document.getElementById('pmLow').value = it ? it.low_stock_alert : 5;
  document.getElementById('pmDesc').value = it ? (it.description || '') : '';
  document.getElementById('pmPub').checked = it ? !!it.published : true;
  document.getElementById('pmFeat').checked = it ? !!it.featured : false;
  document.getElementById('varRows').innerHTML = '';
  if (it && Array.isArray(it.variants)) it.variants.forEach(addVariantRow);
  if (it && it.image) {
    const im = new Image(); im.crossOrigin = 'anonymous';
    im.onload = () => { STUDIO_IMG = im; drawStudioCanvas(false); };
    im.src = it.image;
  }
  document.getElementById('prdModal').classList.add('open');
}
async function saveProduct() {
  const btn = document.getElementById('btnSavePrd');
  btn.disabled = true; btn.textContent = '⏳ جاري الحفظ...';
  try {
    let imgUrl = document.getElementById('pmImgUrl').value;
    if (STUDIO_DIRTY && STUDIO_IMG) {
      const dataUrl = document.getElementById('studioCanvas').toDataURL('image/webp', 0.86);
      const up = await apiPost({ action: 'upload_product_photo', image_data: dataUrl });
      if (up.success) imgUrl = up.image_url;
    }
    const variants = Array.from(document.querySelectorAll('#varRows .var-row')).map(r => ({
      label: r.querySelector('.vr-lbl').value.trim(),
      price: parseFloat(r.querySelector('.vr-prc').value) || 0,
      stock: parseFloat(r.querySelector('.vr-stk').value) || 0
    })).filter(v => v.label);
    const j = await apiPost({
      action: 'save_product',
      db_id: parseInt(document.getElementById('pmDbId').value || '0', 10),
      name: document.getElementById('pmName').value.trim(),
      category: document.getElementById('pmCat').value.trim(),
      price: document.getElementById('pmPrice').value,
      compare_price: document.getElementById('pmCompare').value,
      cost: document.getElementById('pmCost').value,
      stock: document.getElementById('pmStock').value,
      unit: document.getElementById('pmUnit').value.trim(),
      low_stock_alert: document.getElementById('pmLow').value,
      description: document.getElementById('pmDesc').value.trim(),
      image: imgUrl,
      variants,
      sync_stock_from_variants: variants.length > 0 ? 1 : 0,
      published: document.getElementById('pmPub').checked ? 1 : 0,
      featured: document.getElementById('pmFeat').checked ? 1 : 0
    });
    if (!j.success) { alert(j.error || 'تعذر حفظ المنتج'); return; }
    document.getElementById('prdModal').classList.remove('open');
    bootstrapStore();
  } finally { btn.disabled = false; btn.textContent = '💾 نشر وحفظ المنتج بالمتجر والمخزن'; }
}

// ─── SHIPPING, COUPONS, REVIEWS ───
function renderShipCpnTab() {
  document.getElementById('zonesList').innerHTML = (DATA.zones || []).map(z => `
    <div class="cline" style="grid-template-columns:1fr auto;align-items:center">
      <div><b>${esc(z.zone_name)}</b> • <span style="color:var(--ok)">${fmt(z.shipping_fee)} ${sym()}</span> <small style="color:var(--mut)">(${esc(z.eta_days)} • ${esc(z.courier_provider)} ${Number(z.cod_allowed)?'• COD':'• بدون COD'})</small></div>
      <button type="button" class="ibtn err" onclick="delZone(${z.id})">🗑️</button>
    </div>`).join('') || '<div style="font-size:.78rem;color:var(--mut);text-align:center;padding:10px">لم تضف مناطق شحن بعد.</div>';

  const tMap = { pct:'%', fixed:sym(), free_ship:'شحن مجاني', bogo_2_1:'2+1 هدية' };
  document.getElementById('couponsList').innerHTML = (DATA.coupons || []).map(c => `
    <div class="cline" style="grid-template-columns:1fr auto;align-items:center">
      <div><b dir="ltr" style="color:#fbbf24">${esc(c.code)}</b> • ${c.coupon_type==='bogo_2_1'||c.coupon_type==='free_ship'?tMap[c.coupon_type]:(c.discount_value+' '+tMap[c.coupon_type])} <small style="color:var(--mut)">(استخدم: ${c.used_count}${c.usage_limit?'/'+c.usage_limit:''})</small></div>
      <button type="button" class="ibtn ${Number(c.is_active)?'ok':''}" onclick="toggleCoupon(${c.id})">${Number(c.is_active)?'مفعّل':'معطّل'}</button>
    </div>`).join('') || '<div style="font-size:.78rem;color:var(--mut);text-align:center;padding:10px">لا توجد كوبونات مضافة بعد.</div>';

  document.getElementById('reviewsList').innerHTML = (DATA.reviews || []).map(r => `
    <div class="cline" style="grid-template-columns:1fr auto;align-items:center">
      <div><b>${esc(r.customer_name)}</b> <span style="color:#f59e0b">${'★'.repeat(r.rating)}</span> ${Number(r.verified_purchase)?'<span class="pill p-ok">موثّق</span>':''}<div style="font-size:.78rem;color:var(--mut)">${esc(r.comment)}</div></div>
      <button type="button" class="ibtn" onclick="modReview(${r.id},'${r.status==='approved'?'hidden':'approved'}')">${r.status==='approved'?'👁️ إخفاء':'✅ إظهار'}</button>
    </div>`).join('') || '<div style="font-size:.78rem;color:var(--mut);text-align:center;padding:10px">لا توجد تقييمات عملاء بعد.</div>';
}
async function saveZone() {
  const j = await apiPost({ action: 'save_zone', zone_name: document.getElementById('znName').value, shipping_fee: document.getElementById('znFee').value, eta_days: document.getElementById('znEta').value, courier_provider: document.getElementById('znProv').value, cod_allowed: document.getElementById('znCod').checked ? 1 : 0 });
  if (j.success) { document.getElementById('znName').value = ''; document.getElementById('znFee').value = ''; bootstrapStore(); } else alert(j.error);
}
async function delZone(id) { await apiPost({ action: 'delete_zone', id }); bootstrapStore(); }
async function saveCoupon() {
  const j = await apiPost({ action: 'save_coupon', code: document.getElementById('cpCode').value, coupon_type: document.getElementById('cpType').value, discount_value: document.getElementById('cpVal').value, min_order_sdg: document.getElementById('cpMin').value, max_discount_sdg: document.getElementById('cpMax').value, usage_limit: document.getElementById('cpLim').value, expires_at: document.getElementById('cpExp').value });
  if (j.success) { document.getElementById('cpCode').value = ''; bootstrapStore(); } else alert(j.error);
}
async function toggleCoupon(id) { await apiPost({ action: 'toggle_coupon', id }); bootstrapStore(); }
async function modReview(id, status) { await apiPost({ action: 'moderate_review', id, status }); bootstrapStore(); }

// ─── ANALYTICS, FUNNEL & ABANDONED CARTS ───
async function loadAnalytics(rng) {
  CUR_RANGE = rng;
  ['today','7d','30d'].forEach(k => document.getElementById('rng-' + k)?.classList.toggle('ok', k === rng));
  document.getElementById('csvExportBtn').href = 'api/storefront_engine.php?action=export_csv&range=' + rng;
  const r = await fetch('api/storefront_engine.php?action=analytics_report&range=' + rng);
  const j = await r.json();
  if (j.success) renderAnalyticsTab(j.analytics);
}
function renderAnalyticsTab(an) {
  if (!an) return;
  const c = an.current || {};
  document.getElementById('anSummary').innerHTML = `
    <div class="kpi"><small>إجمالي الطلبات (${c.orders_count||0})</small><b>${fmt(c.gross_total)} ${sym()}</b><small>نمو: ${an.growth_pct>=0?'+':''}${an.growth_pct}%</small></div>
    <div class="kpi"><small>صافي البضاعة (بدون الشحن)</small><b style="color:#38bdf8">${fmt(c.merch_net)} ${sym()}</b><small>الشحن: ${fmt(c.shipping_total)}</small></div>
    <div class="kpi"><small>التكلفة COGS + الخصومات</small><b style="color:#f59e0b">${fmt(c.cogs_total)}</b><small>الخصومات: ${fmt(c.discount_total)}</small></div>
    <div class="kpi" style="border-color:#10b981"><small>💎 صافي الربح الفعلي</small><b style="color:var(--ok)">${fmt(c.net_profit)} ${sym()}</b><small>السلات المتروكة: ${an.abandoned_count||0}</small></div>`;

  const f = an.funnel || {};
  const maxF = Math.max(1, f.store_view || 0, f.product_view || 0, f.add_to_cart || 0, f.begin_checkout || 0, f.order_placed || 0);
  const rows = [
    ['1. زيارات المتجر', f.store_view || 0],
    ['2. فتح منتج', f.product_view || 0],
    ['3. إضافة للسلة', f.add_to_cart || 0],
    ['4. بدء إتمام الطلب', f.begin_checkout || 0],
    ['5. إتمام الطلب ✅', f.order_placed || 0]
  ];
  document.getElementById('funnelBars').innerHTML = rows.map(([lb, v]) => `
    <div style="display:grid;grid-template-columns:135px 1fr 42px;gap:8px;align-items:center;font-size:.78rem">
      <span>${lb}</span>
      <div style="background:var(--card);border-radius:8px;overflow:hidden"><div class="fbar" style="width:${Math.max(4, Math.round((v/maxF)*100))}%"></div></div>
      <b style="text-align:center">${v}</b>
    </div>`).join('');
  document.getElementById('funnelAdvice').textContent = an.funnel_advice || '';

  document.getElementById('topProdsBox').innerHTML = (an.top_products || []).map(p => `<div style="display:flex;justify-content:space-between;font-size:.79rem"><span>${esc(p.name)} (${p.qty})</span><b style="color:var(--ok)">${fmt(p.revenue)} (ربح: ${fmt(p.profit)})</b></div>`).join('') || '<div style="font-size:.76rem;color:var(--mut)">بانتظار أول مبيعات.</div>';
  document.getElementById('topGovsBox').innerHTML = (an.top_governorates || []).map(g => `<div style="display:flex;justify-content:space-between;font-size:.79rem"><span>📍 ${esc(g.governorate)} (${g.orders} طلب)</span><b>${fmt(g.total)} ${sym()}</b></div>`).join('') || '<div style="font-size:.76rem;color:var(--mut)">بانتظار أول طلبات.</div>';

  document.getElementById('abandonedList').innerHTML = (DATA.abandoned_carts || []).map(ab => `
    <div class="cline" style="grid-template-columns:1fr auto;align-items:center">
      <div><b>${esc(ab.customer_name || 'زائر')}</b> <small dir="ltr">${esc(ab.customer_phone || '-')}</small> • <b style="color:#f59e0b">${fmt(ab.cart_total_sdg)} ${sym()}</b>
        <div style="font-size:.72rem;color:var(--mut)">${(ab.items||[]).map(x=>x.name).join(' ، ')}</div></div>
      <button type="button" class="ibtn ok" onclick="recoverCart(${ab.id})">📲 استرداد واتساب</button>
    </div>`).join('') || '<div style="font-size:.78rem;color:var(--mut);text-align:center;padding:12px">لا توجد سلات متروكة حالياً.</div>';
}
async function recoverCart(id) {
  const j = await apiPost({ action: 'recover_abandoned_cart', id });
  if (j.success) {
    if (j.wa_dispatched) alert('✅ تم إرسال تذكير الاسترداد تلقائياً عبر واتساب المنشأة!');
    else if (j.wa_link) window.open(j.wa_link, '_blank');
    else alert('تم تجهيز رسالة الاسترداد:\n' + j.message);
  }
}

// ─── TEAM ───
function renderTeamTab() {
  document.getElementById('staffList').innerHTML = (DATA.staff || []).map(s => `
    <div class="cline" style="grid-template-columns:1fr auto;align-items:center">
      <div><b>${esc(s.staff_name)}</b> (${esc(s.role_label)}) <small dir="ltr">${esc(s.staff_phone||'')}</small>
        <div style="font-size:.72rem;color:var(--mut)">${[s.perm_orders?'الطلبات':'',s.perm_products?'المنتجات':'',s.perm_shipping?'الشحن':'',s.perm_coupons?'الكوبونات':'',s.perm_reports?'التقارير':'',s.perm_settings?'الإعدادات':''].filter(Boolean).join(' • ')}</div></div>
      <button type="button" class="ibtn err" onclick="delStaff(${s.id})">🗑️</button>
    </div>`).join('') || '<div style="font-size:.78rem;color:var(--mut);text-align:center;padding:10px">لم تضف أعضاء فريق بعد.</div>';
}
async function saveStaff() {
  const j = await apiPost({ action: 'save_staff', staff_name: document.getElementById('stName').value, staff_phone: document.getElementById('stPhone').value, role_label: document.getElementById('stRole').value, perm_orders: document.getElementById('pOrd').checked?1:0, perm_products: document.getElementById('pPrd').checked?1:0, perm_shipping: document.getElementById('pShp').checked?1:0, perm_coupons: document.getElementById('pCpn').checked?1:0, perm_reports: document.getElementById('pRep').checked?1:0, perm_settings: document.getElementById('pSet').checked?1:0 });
  if (j.success) { document.getElementById('stName').value = ''; document.getElementById('stPhone').value = ''; bootstrapStore(); } else alert(j.error);
}
async function delStaff(id) { await apiPost({ action: 'delete_staff', id }); bootstrapStore(); }

// ─── BRAND & GOVERNANCE ───
function renderBrandTab() {
  const c = DATA.config || {};
  document.getElementById('cfgBrand').value = c.brand_name || '';
  document.getElementById('cfgSlug').value = c.slug || '';
  document.getElementById('cfgMode').value = c.store_mode || 'integrated_erp';
  document.getElementById('cfgDomain').value = c.custom_domain || '';
  document.getElementById('cfgWa').value = c.whatsapp_phone || '';
  document.getElementById('cfgFreeShip').value = c.free_shipping_threshold || 0;
  document.getElementById('cfgFlatShip').value = c.flat_shipping_fee || 0;
  document.getElementById('cfgSym').value = c.currency_symbol || 'ج.س';
  document.getElementById('cfgFx').value = c.fx_rate || 2600;
  document.getElementById('cfgPri').value = c.primary_color || '#10b981';
  document.getElementById('cfgAnn').value = c.announcement_bar || '';
  document.getElementById('cfgHeroT').value = c.hero_title || '';
  document.getElementById('cfgHeroS').value = c.hero_subtitle || '';
  document.getElementById('cfgMirror').checked = !!Number(c.erp_accounting_mirror);
  document.getElementById('cfgMarginLock').checked = !!Number(c.min_margin_lock);
  document.getElementById('cfgWaAuto').checked = !!Number(c.wa_auto_confirm);
  document.getElementById('cfgCod').checked = !!Number(c.allow_cod);
  document.getElementById('cfgBank').checked = !!Number(c.allow_bank_transfer);
  document.getElementById('cfgCard').checked = !!Number(c.allow_card_gateway);
  document.getElementById('cfgPub').checked = !!Number(c.is_published);

  document.getElementById('govAuditBox').innerHTML = (DATA.governance_logs || []).map(g => `
    <div class="cline" style="border-color:${g.severity==='critical'?'var(--err)':(g.severity==='warn'?'#f59e0b':'var(--bdr)')}">
      <div style="display:flex;justify-content:space-between;font-size:.8rem"><span>${esc(g.details)}</span><small style="font-family:monospace;color:#38bdf8">#${esc(g.seal_hash)}</small></div>
      <div style="font-size:.71rem;color:var(--mut)">👤 ${esc(g.actor_name)} • 💰 ${fmt(g.amount_sdg)} • 🕒 ${esc(g.created_at)}</div>
    </div>`).join('') || '<div style="font-size:.78rem;color:var(--mut);text-align:center;padding:10px">سجل الحوكمة الذرية نظيف 100%.</div>';
}
async function saveConfig() {
  const j = await apiPost({
    action: 'save_config',
    brand_name: document.getElementById('cfgBrand').value,
    slug: document.getElementById('cfgSlug').value,
    store_mode: document.getElementById('cfgMode').value,
    custom_domain: document.getElementById('cfgDomain').value,
    whatsapp_phone: document.getElementById('cfgWa').value,
    free_shipping_threshold: document.getElementById('cfgFreeShip').value,
    flat_shipping_fee: document.getElementById('cfgFlatShip').value,
    currency_symbol: document.getElementById('cfgSym').value,
    fx_rate: document.getElementById('cfgFx').value,
    primary_color: document.getElementById('cfgPri').value,
    announcement_bar: document.getElementById('cfgAnn').value,
    hero_title: document.getElementById('cfgHeroT').value,
    hero_subtitle: document.getElementById('cfgHeroS').value,
    erp_accounting_mirror: document.getElementById('cfgMirror').checked ? 1 : 0,
    min_margin_lock: document.getElementById('cfgMarginLock').checked ? 1 : 0,
    wa_auto_confirm: document.getElementById('cfgWaAuto').checked ? 1 : 0,
    allow_cod: document.getElementById('cfgCod').checked ? 1 : 0,
    allow_bank_transfer: document.getElementById('cfgBank').checked ? 1 : 0,
    allow_card_gateway: document.getElementById('cfgCard').checked ? 1 : 0,
    is_published: document.getElementById('cfgPub').checked ? 1 : 0
  });
  if (j.success) { alert('✅ تم حفظ هوية المتجر وقواعد الحوكمة الذرية!'); bootstrapStore(); }
  else alert(j.error || 'تعذر الحفظ');
}

bootstrapStore();
</script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v215" defer></script>
</body>
</html>
