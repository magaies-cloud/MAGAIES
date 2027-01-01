<?php
if (file_exists(__DIR__ . '/db_bridge.php')) require_once __DIR__ . '/db_bridge.php';
if (file_exists(__DIR__ . '/mobile_auth_guard.php')) require_once __DIR__ . '/mobile_auth_guard.php';
$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (function_exists('requireMobileAuth')) requireMobileAuth($pdo, false);
$activeTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo) : 0;
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<title>ميزان الشراكات — الحاويات المُشكّلة وتوزيع الأرباح (15×1) | السيطرة ERP</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
:root{--bg:#020617;--card:#0f172a;--card2:#17253d;--inp:#090f1f;--bdr:#334155;--txt:#ffffff;--mut:#94a3b8;--ok:#10b981;--gold:#f59e0b;--err:#ef4444;--sky:#0284c7;--vio:#8b5cf6;--bw:2px}
html[data-mode="light"]{--bg:#F1F5F9;--card:#FFFFFF;--card2:#E2E8F0;--inp:#FFFFFF;--bdr:#0f172a;--txt:#090400;--mut:#334155;--ok:#047857;--gold:#b45309;--err:#be123c;--sky:#0369a1;--vio:#6d28d9;--bw:2.4px}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif;-webkit-tap-highlight-color:transparent}
body{background:var(--bg);color:var(--txt);min-height:100dvh;font-weight:900;padding-bottom:84px}
.hdr{position:sticky;top:0;z-index:50;background:var(--card);border-bottom:var(--bw) solid var(--bdr);padding:9px 14px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:8px}
.gem{width:38px;height:38px;border-radius:11px;background:linear-gradient(135deg,#6366f1,#10b981);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;box-shadow:0 0 14px rgba(99,102,241,.45)}
.ibtn{border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:6px 10px;font-size:.79rem;font-weight:900;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
.nav6{display:flex;gap:6px;overflow-x:auto;padding:8px 12px;background:var(--card2);border-bottom:var(--bw) solid var(--bdr);scrollbar-width:none}
.nav6::-webkit-scrollbar{display:none}
.ntab{border:var(--bw) solid var(--bdr);background:var(--card);color:var(--txt);border-radius:12px;padding:7px 12px;font-size:.8rem;font-weight:900;cursor:pointer;white-space:nowrap}
.ntab.on{background:linear-gradient(135deg,#4f46e5,#10b981);color:#fff;border-color:#a5b4fc}
.wrap{max-width:1240px;margin:0 auto;padding:12px;display:grid;gap:12px}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:8px}
.kbox{background:var(--card);border:var(--bw) solid var(--bdr);border-radius:16px;padding:10px 12px;display:grid;gap:3px}
.kl{font-size:.73rem;color:var(--mut)}.kv{font-size:1.22rem;font-family:monospace}
.card{background:var(--card);border:var(--bw) solid var(--bdr);border-radius:18px;padding:14px;display:grid;gap:10px}
.chdr{display:flex;justify-content:space-between;align-items:center;font-size:.94rem;border-bottom:1.5px solid var(--bdr);padding-bottom:8px;flex-wrap:wrap;gap:6px}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.row3{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.row4{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}
@media(max-width:680px){.row3,.row4{grid-template-columns:1fr 1fr}}
@media(max-width:460px){.row2,.row3,.row4{grid-template-columns:1fr}}
label{font-size:.74rem;color:var(--mut);display:block;margin-bottom:3px}
input,select{width:100%;background:var(--inp);color:var(--txt);border:var(--bw) solid var(--bdr);border-radius:11px;padding:8px 10px;font-size:.88rem;font-weight:900}
.btn{width:100%;border:none;border-radius:13px;padding:11px 14px;font-size:.9rem;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px;text-decoration:none}
.b-ok{background:linear-gradient(135deg,#10b981,#047857);color:#fff}
.b-sky{background:linear-gradient(135deg,#0284c7,#0369a1);color:#fff}
.b-vio{background:linear-gradient(135deg,#4f46e5,#6d28d9);color:#fff}
.b-gold{background:linear-gradient(135deg,#f59e0b,#b45309);color:#fff}
.pill{padding:3px 9px;border-radius:999px;font-size:.72rem;border:1.5px solid currentColor;white-space:nowrap;display:inline-flex;align-items:center;gap:3px}
.p-ok{color:#10b981;background:rgba(16,185,129,.12)}.p-err{color:#ef4444;background:rgba(239,68,68,.12)}.p-warn{color:#f59e0b;background:rgba(245,158,11,.12)}.p-sky{color:#38bdf8;background:rgba(56,189,248,.12)}
.tbl-wrap{overflow-x:auto;border:1.5px solid var(--bdr);border-radius:13px}
table{width:100%;border-collapse:collapse;font-size:.82rem}
th,td{padding:8px 9px;border-bottom:1px solid var(--bdr);text-align:right}
th{background:var(--card2);color:var(--mut);font-size:.76rem}
.lst{display:grid;gap:8px}
.lrow{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:10px 12px;border-radius:13px;background:var(--card2);border:1.5px solid var(--bdr);flex-wrap:wrap}
.hide{display:none!important}
.toast{position:fixed;bottom:16px;right:16px;z-index:9999;background:#0f172a;color:#fff;border:2px solid #10b981;padding:10px 15px;border-radius:13px;font-size:.84rem;box-shadow:0 10px 26px rgba(0,0,0,.45);display:none;max-width:92vw}
</style>
</head>
<body>
<header class="hdr">
  <div class="brand">
    <div class="gem">⚖️</div>
    <div>
      <div style="font-size:1.03rem">ميزان الشراكات — الحاويات المُشكّلة وتوزيع الأرباح (15×1 AI)</div>
      <div style="font-size:.7rem;color:var(--mut)">توزيع هجين (حجم CBM / وزن KG / قيمة $ / تعرفة جمركية %) • شلال الأرباح والمضاربة الشرعية • المسحوبات • ترحيل مخزني • شهادات واتساب SHA-256</div>
    </div>
  </div>
  <div style="display:flex;gap:5px;flex-wrap:wrap">
    <button type="button" class="ibtn" id="curBtn" onclick="toggleCur()">ج.س ⇄ $</button>
    <a class="ibtn" href="mobile-pdc.php" style="border-color:#10b981;color:#6ee7b7">🏦 الشيكات</a>
    <a class="ibtn" href="mobile-makhzani.php" style="border-color:#8b5cf6;color:#a78bfa">📦 مخزني</a>
    <a class="ibtn" href="mobile-labor.php" style="border-color:#eab308;color:#fde047">👷 أجور العمال</a>
    <a class="ibtn" href="mobile-governance-center.php" style="border-color:#f59e0b;color:#fde68a">🛡️ الحوكمة</a>
    <a class="ibtn" href="magaiees_unified_dashboard.php?force_desktop=1">💻 اللابتوب</a>
    <a class="ibtn" href="mobile-dashboard.php">📱 الجوال</a>
    <button type="button" class="ibtn" onclick="toggleMode()">🌓</button>
  </div>
</header>

<div style="background:var(--card2);padding:8px 14px;border-bottom:var(--bw) solid var(--bdr);display:flex;align-items:center;gap:8px;flex-wrap:wrap">
  <span style="font-size:.82rem;color:var(--mut)">🚢 الصفقة / الحاوية النشطة:</span>
  <select id="dealSel" onchange="renderActiveDeal()" style="width:auto;min-width:260px"></select>
  <button type="button" class="ibtn" style="border-color:#10b981;color:#34d399" onclick="showTab('new')">➕ فتح حاوية / صفقة جديدة</button>
  <span id="dealStagePill" class="pill p-sky">—</span>
  <span id="dealFillPill" class="pill p-ok">—</span>
</div>

<nav class="nav6">
  <button type="button" class="ntab on" id="tb-cargo" onclick="showTab('cargo')">📦 بضائع الحاوية المُشكّلة (CBM/KG/جمرك)</button>
  <button type="button" class="ntab" id="tb-exp" onclick="showTab('exp')">💸 مصاريف الحاوية متعددة الأسس</button>
  <button type="button" class="ntab" id="tb-water" onclick="showTab('water')">🤝 الشركاء وشلال توزيع الأرباح والتصفية</button>
  <button type="button" class="ntab" id="tb-sales" onclick="showTab('sales')">💰 مبيعات الصفقة ومسحوبات الشركاء</button>
  <button type="button" class="ntab" id="tb-new" onclick="showTab('new')">➕ فتح حاوية / صفقة شراكة جديدة</button>
</nav>

<main class="wrap">
  <section class="kpis">
    <div class="kbox" style="border-color:#38bdf8"><div class="kl">🚢 إجمالي التكلفة الواصلة</div><div class="kv" id="kLand">0</div></div>
    <div class="kbox" style="border-color:#10b981"><div class="kl">💵 مبيعات / إيراد الصفقة</div><div class="kv" id="kRev" style="color:var(--ok)">0</div></div>
    <div class="kbox" style="border-color:#f59e0b"><div class="kl">📈 صافي الربح (ج.س)</div><div class="kv" id="kNetS" style="color:var(--gold)">0</div></div>
    <div class="kbox" style="border-color:#8b5cf6"><div class="kl">💲 صافي الربح الحقيقي ($)</div><div class="kv" id="kNetU" style="color:var(--vio)">0 $</div></div>
    <div class="kbox" style="border-color:#ef4444"><div class="kl">🚨 أصناف صدمة تكلفة</div><div class="kv" id="kShk" style="color:var(--err)">0</div></div>
  </section>
  <div id="dealWarnBar" class="lrow hide" style="border-color:#ef4444;background:rgba(239,68,68,.15)"></div>

  <!-- TAB 1: MIXED CONTAINER CARGO LINES (CBM + KG + FOB $ + HS TARIFF %) -->
  <section id="pane-cargo" class="lst">
    <div class="card">
      <div class="chdr">
        <span>📦 إضافة صنف للحاوية المُشكّلة (يحسب الـ CBM تلقائياً من الطول×العرض×الارتفاع أو يدوي)</span>
        <button type="button" class="ibtn" style="background:#059669;color:#fff;border-color:#34d399" onclick="postToMakhzani()">📦 ترحيل التكلفة الواصلة إلى «مخزني»</button>
      </div>
      <div class="row4">
        <div><label>ربط بصنف في مخزني (اختياري)</label><select id="iInvSel" onchange="pickInvItem()"><option value="0">— صنف جديد / غير مربوط —</option></select></div>
        <div><label>اسم الصنف داخل الحاوية</label><input id="iName" placeholder="مثال: كراتين مراتب إسفنج / قطع حديد / هواتف"></div>
        <div><label>الكمية (كرتونة/قطعة)</label><input id="iQty" type="number" step="0.1" value="10"></div>
        <div><label>سعر الشراء FOB للوحدة ($)</label><input id="iFob" type="number" step="0.01" value="0"></div>
      </div>
      <div class="row4">
        <div><label>الطول × العرض × الارتفاع (سم)</label><div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:4px"><input id="iL" type="number" placeholder="طول"><input id="iW" type="number" placeholder="عرض"><input id="iH" type="number" placeholder="ارتفاع"></div></div>
        <div><label>أو الحجم المباشر للوحدة (CBM)</label><input id="iCbm" type="number" step="0.001" value="0"></div>
        <div><label>الوزن للوحدة (كجم KG)</label><input id="iKg" type="number" step="0.1" value="0"></div>
        <div><label>نسبة الجمرك المخصصة (%) + سعر البيع المستهدف</label><div style="display:grid;grid-template-columns:1fr 1.2fr;gap:4px"><input id="iTar" type="number" value="15" title="جمرك %"><input id="iSell" type="number" placeholder="سعر بيع ج.س"></div></div>
      </div>
      <button type="button" class="btn b-vio" onclick="addCargoItem()">➕ إضافة الصنف وإعادة توزيع تكاليف الحاوية ذرياً</button>
    </div>
    <div class="card">
      <div class="chdr"><span>📊 مصفوفة التكلفة الواصلة للحاوية المُشكّلة (شحن CBM + وزن KG + جمرك % + قيمة $)</span></div>
      <div id="cargoTable" class="tbl-wrap"></div>
    </div>
  </section>

  <!-- TAB 2: MULTI-DRIVER EXPENSES -->
  <section id="pane-exp" class="lst hide">
    <div class="card">
      <div class="chdr"><span>💸 إضافة مصروف على الحاوية/الصفقة وتحديد أساس توزيعه العلمي</span></div>
      <div class="row4">
        <div><label>نوع المصروف</label>
          <select id="eCat" onchange="autoBasisByCat()">
            <option value="sea_freight">🚢 شحن بحري (أوتوماتيك: الحجم CBM)</option>
            <option value="customs">🏛️ جمارك الميناء (أوتوماتيك: تعرفة كل صنف %)</option>
            <option value="inland_labor">🚛 ترحيل بري وعتالة وميزان (أوتوماتيك: الوزن KG)</option>
            <option value="clearance_demurrage">📄 تخليص وأرضيات ميناء (أوتوماتيك: وزن حجمي هجين)</option>
            <option value="bank_lc">🏦 عمولة اعتماد بنكي / تحويل (أوتوماتيك: القيمة $)</option>
            <option value="insurance">🛡️ تأمين شحن (أوتوماتيك: القيمة $)</option>
            <option value="other">➕ مصاريف أخرى</option>
          </select>
        </div>
        <div><label>أساس التوزيع العادل على الأصناف</label>
          <select id="eBasis">
            <option value="cbm">📐 حسب الحجم (CBM) — للكبير والخفيف</option>
            <option value="weight_kg">⚖️ حسب الوزن (KG) — للثقيل</option>
            <option value="tariff_pct">🏛️ حسب القيمة × تعرفة الجمرك المخصصة</option>
            <option value="value">💎 حسب القيمة (FOB $) — للغالي والصغير</option>
            <option value="hybrid_cbm_kg">🔀 وزن حجمي هجين (الأكبر بين الوزن و CBM×1000)</option>
            <option value="qty">🔢 حسب العدد/الكمية</option>
            <option value="equal">⚖️ بالتساوي</option>
          </select>
        </div>
        <div><label>البيان / الوصف</label><input id="eDesc" placeholder="مثال: نولون شحن بحري 40 قدم"></div>
        <div><label>رقم الإيصال (لمنع التكرار)</label><input id="eRcpt" placeholder="مثال: FRT-401"></div>
      </div>
      <div class="row3">
        <div><label>المبلغ</label><input id="eAmt" type="number" step="0.01" value="0"></div>
        <div><label>العملة</label><select id="eCur"><option value="USD">دولار ($)</option><option value="SDG">ج.س (SDG)</option></select></div>
        <div style="display:flex;align-items:end"><button type="button" class="btn b-gold" onclick="addExpense()">💸 توزيع المصروف على أصناف الحاوية فوراً</button></div>
      </div>
    </div>
    <div class="card">
      <div class="chdr"><span>📜 سجل مصاريف الحاوية وأسس توزيعها</span></div>
      <div id="expTable" class="tbl-wrap"></div>
    </div>
  </section>

  <!-- TAB 3: PARTNERS & 3-TIER PROFIT WATERFALL + FINAL SETTLEMENT -->
  <section id="pane-water" class="lst hide">
    <div class="card">
      <div class="chdr">
        <span>🤝 إضافة شريك في الصفقة / الحاوية (حوكمة SAP JVA: المجموع = 100%)</span>
        <span id="eqBadge" class="pill p-warn">مجموع النسب: 0%</span>
      </div>
      <div class="row4">
        <div><label>اسم الشريك</label><input id="pName" placeholder="مثال: المستثمر أحمد / الشريك المدير"></div>
        <div><label>رقم الواتساب (لشهادة التصفية)</label><input id="pPhone" dir="ltr" placeholder="2499..."></div>
        <div><label>صفة الشريك</label>
          <select id="pRole">
            <option value="capital">💰 شريك بالمال (رب مال)</option>
            <option value="mudarib_work">🧠 شريك بالعمل والإدارة (مضارب)</option>
            <option value="both">🤝 شريك بالمال والعمل معاً</option>
          </select>
        </div>
        <div><label>نسبة الأرباح (%)</label><input id="pEq" type="number" step="0.5" value="50"></div>
      </div>
      <div class="row3">
        <div><label>رأس المال المساهم به</label><input id="pCap" type="number" step="1" value="0"></div>
        <div><label>العملة</label><select id="pCur"><option value="SDG">ج.س (SDG)</option><option value="USD">دولار ($)</option></select></div>
        <div style="display:flex;align-items:end"><button type="button" class="btn b-sky" onclick="addPartner()">➕ تثبيت الشريك في الصفقة</button></div>
      </div>
    </div>

    <div class="card">
      <div class="chdr">
        <span>🌊 شلال توزيع الأرباح والتصفية العادل (رد رأس المال ➔ حصة المضارب ➔ الصافي - المسحوبات)</span>
        <button type="button" class="ibtn" style="background:#059669;color:#fff;border-color:#34d399" onclick="settleDeal()">🔒 تصفية وإغلاق نهائي (Manager PIN + SHA-256)</button>
      </div>
      <div id="waterfallTable" class="tbl-wrap"></div>
    </div>
  </section>

  <!-- TAB 4: DEAL SALES REVENUE & PARTNER DRAWINGS -->
  <section id="pane-sales" class="lst hide">
    <div class="card">
      <div class="chdr"><span>💰 تسجيل مبيعات الحاوية / مسحوبات شريك شخصية / زيادة رأس مال</span></div>
      <div class="row4">
        <div><label>نوع الحركة</label>
          <select id="lType">
            <option value="sale_revenue">💵 إيراد مبيعات من الصفقة/الحاوية</option>
            <option value="partner_drawing">🔻 مسحوبات شخصية لشريك (تُخصم من نصيبه)</option>
            <option value="capital_injection">➕ دفعة زيادة رأس مال من شريك</option>
          </select>
        </div>
        <div><label>الشريك (للمسحوبات/الزيادة)</label><select id="lPartner"></select></div>
        <div><label>المبلغ</label><input id="lAmt" type="number" value="0"></div>
        <div><label>العملة</label><select id="lCur"><option value="SDG">ج.س (SDG)</option><option value="USD">دولار ($)</option></select></div>
      </div>
      <div class="row2">
        <div><label>البيان</label><input id="lDesc" placeholder="مثال: بيع دفعة أولى من الحاوية — تاجر السوق"></div>
        <div style="display:flex;align-items:end"><button type="button" class="btn b-ok" onclick="addLedgerEntry()">💾 قيد الحركة وتحديث شلال الأرباح</button></div>
      </div>
    </div>
    <div class="card">
      <div class="chdr"><span>📋 دفتر حركات الصفقة</span></div>
      <div id="ledgerTable" class="tbl-wrap"></div>
    </div>
  </section>

  <!-- TAB 5: CREATE NEW DEAL / MIXED CONTAINER -->
  <section id="pane-new" class="card hide">
    <div class="chdr"><span>➕ فتح حاوية مُشكّلة أو صفقة شراكة جديدة</span></div>
    <div class="row4">
      <div><label>اسم الصفقة / الحاوية</label><input id="dName" placeholder="مثال: حاوية دبي #14 — بضائع مشكلة"></div>
      <div><label>نوع الصفقة</label><select id="dType"><option value="mixed_container">🚢 حاوية شحن مُشكّلة (CBM/KG)</option><option value="trade_deal">🤝 صفقة تجارية مشتركة</option><option value="crop_season">🌾 موسم محاصيل / تخزين</option></select></div>
      <div><label>نظام الشراكة الشرعي/المالي</label><select id="dMode"><option value="musharakah">⚖️ مشاركة (ربح وخسارة بالنسب)</option><option value="mudarabah">🕌 مضاربة شرعية (الخسارة على المال فقط)</option></select></div>
      <div><label>مقاس الحاوية (لسعة CBM)</label><select id="dSize"><option value="40ft">40 قدم قياسية (67 CBM)</option><option value="40ft_hc">40 قدم مرتفعة HC (76 CBM)</option><option value="20ft">20 قدم (33 CBM)</option><option value="truck">شاحنة برية (45 CBM)</option></select></div>
    </div>
    <div class="row4">
      <div><label>رقم الحاوية / البوليصة</label><input id="dNo" placeholder="مثال: MSKU-902184"></div>
      <div><label>مرحلة الرحلة (Dynamics Voyage)</label><select id="dStage"><option value="factory">🏭 في المصنع/المورد</option><option value="at_sea">🚢 في البحر</option><option value="at_port">⚓ وصلت الميناء</option><option value="customs">🏛️ تحت التخليص</option><option value="in_warehouse">📦 في المخزن</option><option value="selling">💵 قيد البيع</option></select></div>
      <div><label>تاريخ وصول الميناء + أيام السماح</label><div style="display:grid;grid-template-columns:1.5fr 1fr;gap:4px"><input id="dArr" type="date"><input id="dFree" type="number" value="7" title="أيام مجانية"></div></div>
      <div><label>سعر الصرف + حصة المضارب (%) + ميزانية المصاريف</label><div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:4px"><input id="dFx" type="number" value="2500"><input id="dMud" type="number" value="0" title="نسبة الإدارة %"><input id="dBud" type="number" value="0" title="ميزانية ج.س"></div></div>
    </div>
    <button type="button" class="btn b-ok" onclick="createDeal()">🚀 فتح الصفقة/الحاوية بختم ذري</button>
  </section>
</main>
<div class="toast" id="toast"></div>

<script>
window.TID = <?= (int)$activeTid ?>;
let D = { usd_rate: 2500, deals: [], inventory_items: [], gov_alerts: [] };
let CUR = 'SDG';

const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
function fmt(n){ const v = CUR === 'USD' ? (Number(n||0) / (D.usd_rate||2500)) : Number(n||0); return v.toLocaleString('en-US',{maximumFractionDigits:2}) + (CUR==='USD'?' $':' ج.س'); }
function fmtRaw(n){ return Number(n||0).toLocaleString('en-US',{maximumFractionDigits:2}); }
function toast(msg, err){ const t=document.getElementById('toast'); t.textContent=msg; t.style.borderColor=err?'#ef4444':'#10b981'; t.style.display='block'; clearTimeout(t._tm); t._tm=setTimeout(()=>t.style.display='none', 4500); }
function toggleMode(){ const n=document.documentElement.getAttribute('data-mode')==='light'?'dark':'light'; document.documentElement.setAttribute('data-mode',n); localStorage.setItem('magaies_takeed_mode',n); }
document.documentElement.setAttribute('data-mode', localStorage.getItem('magaies_takeed_mode') || 'dark');
function toggleCur(){ CUR = CUR === 'SDG' ? 'USD' : 'SDG'; document.getElementById('curBtn').textContent = CUR === 'USD' ? '$ ⇄ ج.س' : 'ج.س ⇄ $'; renderActiveDeal(); }
function showTab(id){ ['cargo','exp','water','sales','new'].forEach(k=>{ document.getElementById('pane-'+k).classList.toggle('hide', k!==id); document.getElementById('tb-'+k).classList.toggle('on', k===id); }); }

function autoBasisByCat(){
  const map = { sea_freight:'cbm', customs:'tariff_pct', inland_labor:'weight_kg', clearance_demurrage:'hybrid_cbm_kg', bank_lc:'value', insurance:'value', other:'value' };
  document.getElementById('eBasis').value = map[document.getElementById('eCat').value] || 'value';
}
function pickInvItem(){
  const sel = document.getElementById('iInvSel');
  const opt = sel.options[sel.selectedIndex];
  if(opt && Number(opt.value) > 0) document.getElementById('iName').value = opt.dataset.name || '';
}

async function apiPost(payload){
  const r = await fetch('api/jv_engine.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
  return await r.json();
}

async function loadData(){
  try {
    const r = await fetch('api/jv_engine.php?action=bootstrap');
    const j = await r.json();
    if(!j.success){ toast(j.error||'تعذر التحميل', true); return; }
    D = j;
    document.getElementById('dFx').value = D.usd_rate || 2500;
    const invSel = document.getElementById('iInvSel');
    invSel.innerHTML = '<option value="0">— صنف جديد / غير مربوط —</option>' + (D.inventory_items||[]).map(i=>`<option value="${i.db_id}" data-name="${esc(i.name)}">${esc(i.name)}</option>`).join('');
    const dSel = document.getElementById('dealSel');
    const prev = dSel.value;
    dSel.innerHTML = (D.deals||[]).map(x=>`<option value="${x.deal.id}">${esc(x.deal.deal_no)} — ${esc(x.deal.deal_name)} (${x.deal.status==='settled'?'🔒 مصفّاة':'🟢 مفتوحة'})</option>`).join('') || '<option value="">افتح أول صفقة أو حاوية من زر ➕</option>';
    if(prev && D.deals.some(x=>String(x.deal.id)===prev)) dSel.value = prev;
    renderActiveDeal();
  } catch(e){ toast('تعذر الاتصال بمحرك ميزان الشراكات', true); }
}

function activeObj(){ const id=document.getElementById('dealSel').value; return D.deals.find(x=>String(x.deal.id)===String(id)) || D.deals[0] || null; }

function renderActiveDeal(){
  const a = activeObj();
  const wb = document.getElementById('dealWarnBar');
  if(!a){
    ['kLand','kRev','kNetS','kNetU','kShk'].forEach(i=>document.getElementById(i).textContent='0');
    document.getElementById('cargoTable').innerHTML='<div style="padding:14px;text-align:center;color:var(--mut)">اضغط «➕ فتح حاوية / صفقة جديدة» للبدء.</div>';
    document.getElementById('expTable').innerHTML=''; document.getElementById('waterfallTable').innerHTML=''; document.getElementById('ledgerTable').innerHTML='';
    wb.classList.add('hide'); return;
  }
  const s = a.summary, dl = a.deal;
  document.getElementById('kLand').textContent = fmt(s.total_landed_sdg);
  document.getElementById('kRev').textContent = fmt(s.revenue_sdg);
  document.getElementById('kNetS').textContent = fmtRaw(s.net_profit_sdg) + ' ج.س (' + s.roi_pct + '%)';
  document.getElementById('kNetU').textContent = fmtRaw(s.net_profit_usd) + ' $';
  document.getElementById('kShk').textContent = s.shock_items_count;
  document.getElementById('dealStagePill').textContent = (dl.partnership_mode==='mudarabah'?'🕌 مضاربة':'⚖️ مشاركة') + ' • ' + dl.voyage_stage;
  document.getElementById('dealFillPill').textContent = `امتلاء ${dl.container_size}: ${s.total_cbm}/${s.max_cbm} CBM (${s.fill_pct}%) | وزن: ${fmtRaw(s.total_weight_kg)} كجم`;

  const warns = [];
  if(s.demurrage_alert) warns.push(s.demurrage_alert);
  if(s.fx_illusion_warning) warns.push('🚨 تحذير Sage FX: الصفقة رابحة بالجنيه لكنها خاسرة بالدولار الحقيقي!');
  if(s.budget_overrun) warns.push('⚠️ تجاوزت المصاريف الميزانية المخططة للحاوية!');
  if(s.fill_pct > 100) warns.push('🚨 حجم البضائع يتجاوز سعة الحاوية (' + s.fill_pct + '%)!');
  wb.classList.toggle('hide', !warns.length);
  wb.innerHTML = warns.join(' &nbsp;|&nbsp; ');

  // Cargo table
  document.getElementById('cargoTable').innerHTML = a.items.length ? `<table><thead><tr><th>الصنف × الكمية</th><th>FOB ($)</th><th>الحجم CBM</th><th>الوزن KG</th><th>شحن(CBM)</th><th>وزن(KG)</th><th>جمرك/قيمة</th><th>واصل للوحدة</th><th>الهامش المتوقع</th></tr></thead><tbody>
    ${a.items.map(i=>`<tr style="${i.cost_shock?'background:rgba(239,68,68,.18)':''}"><td><b>${esc(i.item_name)}</b><br><small>${i.qty} ${esc(i.unit_name)} • جمرك ${i.custom_tariff_pct}%</small></td><td>${fmtRaw(i.fob_total_usd)} $</td><td>${i.total_cbm}</td><td>${i.total_weight_kg}</td><td>${fmt(i.allocated_cbm_sdg)}</td><td>${fmt(i.allocated_weight_sdg)}</td><td>${fmt(Number(i.allocated_tariff_sdg||0)+Number(i.allocated_value_sdg||0))}</td><td><b style="color:#10b981">${fmt(i.landed_unit_sdg)}</b><br><small>${i.landed_unit_usd} $</small></td><td>${i.cost_shock?'<span class="pill p-err">🚨 خسارة!</span>':(i.expected_margin_pct+'%')}</td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">أضف أصناف الحاوية المُشكّلة بأحجامها وأوزانها وأسعارها أعلاه.</div>';

  // Expenses table
  document.getElementById('expTable').innerHTML = a.expenses.length ? `<table><thead><tr><th>البند</th><th>أساس التوزيع</th><th>المبلغ الأصلي</th><th>المعادل (ج.س)</th><th>الإيصال</th></tr></thead><tbody>
    ${a.expenses.map(e=>`<tr><td><b>${esc(e.description)}</b></td><td><span class="pill p-sky">${esc(e.alloc_basis)}</span></td><td>${fmtRaw(e.amount_orig)} ${esc(e.currency)}</td><td><b>${fmt(e.amount_sdg)}</b></td><td>${esc(e.receipt_no||'—')}</td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لم تُسجّل مصاريف على هذه الحاوية بعد.</div>';

  // Partners & Waterfall
  const eqB = document.getElementById('eqBadge');
  eqB.textContent = 'مجموع النسب: ' + s.sum_equity_pct + '%' + (s.equity_valid_100 ? ' ✅' : ' (يجب 100%)');
  eqB.className = 'pill ' + (s.equity_valid_100 ? 'p-ok' : 'p-warn');
  document.getElementById('lPartner').innerHTML = '<option value="0">— بدون شريك (لمبيعات الصفقة) —</option>' + a.partners.map(p=>`<option value="${p.id}">${esc(p.partner_name)} (${p.equity_pct}%)</option>`).join('');

  document.getElementById('waterfallTable').innerHTML = a.partners.length ? `<table><thead><tr><th>الشريك</th><th>النسبة / الصفة</th><th>رأس المال</th><th>نصيب الربح/الخسارة</th><th>المسحوبات</th><th>صافي المستحق الآن</th><th>شهادة واتساب</th></tr></thead><tbody>
    ${a.partners.map(p=>`<tr><td><b>${esc(p.partner_name)}</b></td><td>${p.equity_pct}% <small>(${esc(p.role_type)})</small></td><td>${fmt(p.capital_sdg)}</td><td style="color:${p.profit_share_sdg>=0?'#10b981':'#ef4444'}"><b>${p.profit_share_sdg>=0?'+':''}${fmt(p.profit_share_sdg)}</b></td><td style="color:#f59e0b">-${fmt(p.drawings_sdg)}</td><td><b style="color:#38bdf8">${fmt(p.net_payable_sdg)}</b><br><small>${fmtRaw(p.net_payable_usd)} $</small></td><td><a class="ibtn" target="_blank" href="${esc(p.wa_cert_link)}">📲 شهادة</a></td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">أضف الشركاء ونسبهم أعلاه لتفعيل شلال توزيع الأرباح فوراً.</div>';

  // Ledger table
  document.getElementById('ledgerTable').innerHTML = a.ledger.length ? `<table><thead><tr><th>التاريخ</th><th>النوع</th><th>البيان</th><th>المبلغ</th><th>الختم</th></tr></thead><tbody>
    ${a.ledger.map(l=>`<tr><td>${esc(l.created_at)}</td><td>${esc(l.entry_type)}</td><td>${esc(l.description)}</td><td><b>${fmt(l.amount_sdg)}</b></td><td><small>#${esc((l.seal_hash||'').slice(0,8))}</small></td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لا توجد مبيعات أو مسحوبات مسجلة بعد.</div>';
}

async function createDeal(){
  const j = await apiPost({
    action:'create_deal', deal_name: document.getElementById('dName').value.trim(), deal_type: document.getElementById('dType').value,
    partnership_mode: document.getElementById('dMode').value, container_size: document.getElementById('dSize').value,
    container_no: document.getElementById('dNo').value.trim(), voyage_stage: document.getElementById('dStage').value,
    port_arrival_date: document.getElementById('dArr').value, free_days: Number(document.getElementById('dFree').value||7),
    usd_rate: Number(document.getElementById('dFx').value||2500), mudarib_share_pct: Number(document.getElementById('dMud').value||0),
    budget_expenses_sdg: Number(document.getElementById('dBud').value||0)
  });
  if(!j.success){ toast(j.error||'فشل الفتح', true); return; }
  toast('✅ تم فتح ' + j.deal_no);
  await loadData(); document.getElementById('dealSel').value = String(j.deal_id); renderActiveDeal(); showTab('cargo');
}

async function addCargoItem(){
  const a = activeObj(); if(!a){ toast('افتح حاوية أولاً', true); return; }
  const j = await apiPost({
    action:'add_item', deal_id: a.deal.id, item_db_id: Number(document.getElementById('iInvSel').value||0),
    item_name: document.getElementById('iName').value.trim(), qty: Number(document.getElementById('iQty').value||0),
    fob_unit_usd: Number(document.getElementById('iFob').value||0), length_cm: Number(document.getElementById('iL').value||0),
    width_cm: Number(document.getElementById('iW').value||0), height_cm: Number(document.getElementById('iH').value||0),
    unit_cbm: Number(document.getElementById('iCbm').value||0), unit_weight_kg: Number(document.getElementById('iKg').value||0),
    custom_tariff_pct: Number(document.getElementById('iTar').value||15), target_sell_sdg: Number(document.getElementById('iSell').value||0)
  });
  if(!j.success){ toast(j.error||'فشلت الإضافة', true); return; }
  toast('✅ تم إضافة الصنف (' + j.total_cbm + ' CBM) وإعادة التوزيع');
  document.getElementById('iName').value=''; await loadData();
}

async function addExpense(){
  const a = activeObj(); if(!a){ toast('افتح حاوية أولاً', true); return; }
  const j = await apiPost({
    action:'add_expense', deal_id: a.deal.id, expense_cat: document.getElementById('eCat').value, alloc_basis: document.getElementById('eBasis').value,
    description: document.getElementById('eDesc').value.trim(), receipt_no: document.getElementById('eRcpt').value.trim(),
    amount: Number(document.getElementById('eAmt').value||0), currency: document.getElementById('eCur').value
  });
  if(!j.success){ toast(j.error||'تم الحظر', true); return; }
  toast('✅ تم توزيع المصروف بنجاح على الأصناف');
  document.getElementById('eRcpt').value=''; await loadData();
}

async function addPartner(){
  const a = activeObj(); if(!a){ toast('افتح صفقة أولاً', true); return; }
  const j = await apiPost({
    action:'add_partner', deal_id: a.deal.id, partner_name: document.getElementById('pName').value.trim(),
    partner_phone: document.getElementById('pPhone').value.trim(), role_type: document.getElementById('pRole').value,
    equity_pct: Number(document.getElementById('pEq').value||0), capital: Number(document.getElementById('pCap').value||0),
    currency: document.getElementById('pCur').value
  });
  if(!j.success){ toast(j.error||'تم الحظر', true); return; }
  toast('✅ تم تثبيت الشريك (مجموع النسب: ' + j.total_equity_pct + '%)');
  document.getElementById('pName').value=''; await loadData();
}

async function addLedgerEntry(){
  const a = activeObj(); if(!a){ toast('افتح صفقة أولاً', true); return; }
  const j = await apiPost({
    action:'add_ledger_entry', deal_id: a.deal.id, entry_type: document.getElementById('lType').value,
    partner_id: Number(document.getElementById('lPartner').value||0), amount: Number(document.getElementById('lAmt').value||0),
    currency: document.getElementById('lCur').value, description: document.getElementById('lDesc').value.trim()
  });
  if(!j.success){ toast(j.error||'فشل القيد', true); return; }
  toast('✅ تم قيد الحركة وتحديث شلال الأرباح');
  document.getElementById('lAmt').value='0'; await loadData();
}

async function postToMakhzani(){
  const a = activeObj(); if(!a){ toast('افتح حاوية أولاً', true); return; }
  if(!confirm('ترحيل الكميات والتكلفة الواصلة لكل صنف مربوط مباشرة إلى «مخزني» وتحديث متوسط التكلفة؟')) return;
  const j = await apiPost({ action:'post_to_makhzani', deal_id: a.deal.id });
  if(!j.success){ toast(j.error||'فشل الترحيل', true); return; }
  toast('✅ تم ترحيل ' + j.posted_count + ' أصناف بتكلفتها الواصلة إلى «مخزني»!');
  await loadData();
}

async function settleDeal(){
  const a = activeObj(); if(!a){ toast('افتح صفقة أولاً', true); return; }
  const pin = prompt('أدخل رمز المدير السري (Manager PIN) لإغلاق الصفقة نهائياً وإصدار شهادات الشركاء:') ?? '';
  const j = await apiPost({ action:'settle_deal', deal_id: a.deal.id, manager_pin: pin.trim() });
  if(!j.success){ toast(j.error||'تعذرت التصفية', true); return; }
  toast('🔒 تم إغلاق وتصفية ' + j.deal_no + ' بختم SHA-256 — أرسل الشهادات للشركاء بالواتساب!');
  await loadData();
}

loadData();
</script>
<script src="js/mobile-offline-5suite.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v222" defer></script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182" defer></script>
</body>
</html>
