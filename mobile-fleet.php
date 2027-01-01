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
<title>أسطولي الذكي — درع الأسطول والوقود والصيانة | السيطرة ERP</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
:root{--bg:#020617;--card:#0f172a;--card2:#17253d;--inp:#090f1f;--bdr:#334155;--txt:#ffffff;--mut:#94a3b8;--ok:#10b981;--gold:#f59e0b;--err:#ef4444;--sky:#0284c7;--vio:#8b5cf6;--bw:2px}
html[data-mode="light"]{--bg:#F1F5F9;--card:#FFFFFF;--card2:#E2E8F0;--inp:#FFFFFF;--bdr:#0f172a;--txt:#090400;--mut:#334155;--ok:#047857;--gold:#b45309;--err:#be123c;--sky:#0369a1;--vio:#6d28d9;--bw:2.4px}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif;-webkit-tap-highlight-color:transparent}
body{background:var(--bg);color:var(--txt);min-height:100dvh;font-weight:900;padding-bottom:84px}
.hdr{position:sticky;top:0;z-index:50;background:var(--card);border-bottom:var(--bw) solid var(--bdr);padding:9px 14px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:8px}
.gem{width:38px;height:38px;border-radius:11px;background:linear-gradient(135deg,#ea580c,#f59e0b);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;box-shadow:0 0 14px rgba(234,88,12,.45)}
.ibtn{border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:6px 10px;font-size:.79rem;font-weight:900;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
.nav6{display:flex;gap:6px;overflow-x:auto;padding:8px 12px;background:var(--card2);border-bottom:var(--bw) solid var(--bdr);scrollbar-width:none}
.nav6::-webkit-scrollbar{display:none}
.ntab{border:var(--bw) solid var(--bdr);background:var(--card);color:var(--txt);border-radius:12px;padding:7px 12px;font-size:.8rem;font-weight:900;cursor:pointer;white-space:nowrap}
.ntab.on{background:linear-gradient(135deg,#ea580c,#d97706);color:#fff;border-color:#fed7aa}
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
.b-gold{background:linear-gradient(135deg,#ea580c,#d97706);color:#fff}
.b-err{background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff}
.pill{padding:3px 9px;border-radius:999px;font-size:.72rem;border:1.5px solid currentColor;white-space:nowrap;display:inline-flex;align-items:center;gap:3px}
.p-ok{color:#10b981;background:rgba(16,185,129,.12)}.p-err{color:#ef4444;background:rgba(239,68,68,.12)}.p-warn{color:#f59e0b;background:rgba(245,158,11,.12)}.p-sky{color:#38bdf8;background:rgba(56,189,248,.12)}
.tbl-wrap{overflow-x:auto;border:1.5px solid var(--bdr);border-radius:13px}
table{width:100%;border-collapse:collapse;font-size:.82rem}
th,td{padding:8px 9px;border-bottom:1px solid var(--bdr);text-align:right}
th{background:var(--card2);color:var(--mut);font-size:.76rem}
.lst{display:grid;gap:8px}
.lrow{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:10px 12px;border-radius:13px;background:var(--card2);border:1.5px solid var(--bdr);flex-wrap:wrap}
.chk{display:flex;align-items:center;gap:6px;padding:8px 10px;border-radius:11px;background:var(--card2);border:1.5px solid var(--bdr);cursor:pointer;font-size:.84rem;color:var(--txt)}
.chk input{width:18px;height:18px}
.hide{display:none!important}
.toast{position:fixed;bottom:16px;right:16px;z-index:9999;background:#0f172a;color:#fff;border:2px solid #10b981;padding:10px 15px;border-radius:13px;font-size:.84rem;box-shadow:0 10px 26px rgba(0,0,0,.45);display:none;max-width:92vw}
</style>
</head>
<body>
<header class="hdr">
  <div class="brand">
    <div class="gem">🚛</div>
    <div>
      <div style="font-size:1.03rem">أسطولي الذكي — درع الأسطول والوقود والصيانة (7×1 AI)</div>
      <div style="font-size:.7rem;color:var(--mut)">رادار سرقة الديزل (Samsara) • غيار الزيت والصيانة (Fleetio) • ربحية النقلة والعهدة (Motive) • عداد الساعات والمولدات (Chevin) • الإطارات (Webfleet) • الفحص DVIR</div>
    </div>
  </div>
  <div style="display:flex;gap:5px;flex-wrap:wrap">
    <button type="button" class="ibtn" id="curBtn" onclick="toggleCur()">ج.س ⇄ $</button>
    <a class="ibtn" href="mobile-makhzani.php" style="border-color:#8b5cf6;color:#a78bfa">📦 مخزني والمندوب</a>
    <a class="ibtn" href="mobile-procurement.php" style="border-color:#f59e0b;color:#fde68a">🛡️ درع المشتريات</a>
    <a class="ibtn" href="mobile-pricing.php" style="border-color:#0ea5e9;color:#38bdf8">⚡ التسعير الذكي</a>
    <a class="ibtn" href="mobile-pdc.php" style="border-color:#10b981;color:#6ee7b7">🏦 الشيكات والكمبيالات</a>
    <a class="ibtn" href="mobile-governance-center.php" style="border-color:#10b981;color:#34d399">🛡️ الحوكمة</a>
    <a class="ibtn" href="mobile-dashboard.php">📱 الجوال</a>
    <button type="button" class="ibtn" onclick="toggleMode()">🌓</button>
  </div>
</header>

<nav class="nav6">
  <button type="button" class="ntab on" id="tb-ai" onclick="showTab('ai')">🤖 رادار الأسطول والذكاء الاصطناعي</button>
  <button type="button" class="ntab" id="tb-fuel" onclick="showTab('fuel')">⛽ تعبئة الديزل وكشف السرقة</button>
  <button type="button" class="ntab" id="tb-trip" onclick="showTab('trip')">🛣️ ربحية النقلة وتصفية العهدة</button>
  <button type="button" class="ntab" id="tb-maint" onclick="showTab('maint')">🛢️ غيار الزيت والورشة PM</button>
  <button type="button" class="ntab" id="tb-dvir" onclick="showTab('dvir')">🛞 الفحص اليومي DVIR والإطارات</button>
  <button type="button" class="ntab" id="tb-reg" onclick="showTab('reg')">➕ تسجيل شاحنة / مولد / آلية</button>
</nav>

<main class="wrap">
  <section class="kpis">
    <div class="kbox" style="border-color:#f59e0b"><div class="kl">🚛 المركبات والآليات</div><div class="kv" id="kVeh">0</div></div>
    <div class="kbox" style="border-color:#ef4444"><div class="kl">🚨 إنذارات سرقة ديزل AI</div><div class="kv" id="kFraud" style="color:var(--err)">0</div></div>
    <div class="kbox" style="border-color:#ea580c"><div class="kl">🛢️ غيار زيت متأخر</div><div class="kv" id="kOil" style="color:var(--gold)">0</div></div>
    <div class="kbox" style="border-color:#38bdf8"><div class="kl">💸 تكلفة الملكية TCO</div><div class="kv" id="kTco" style="color:var(--sky)">0</div></div>
    <div class="kbox" style="border-color:#10b981"><div class="kl">💰 صافي ربح النقلات</div><div class="kv" id="kNet" style="color:var(--ok)">0</div></div>
  </section>

  <!-- TAB 1: AI FLEET BENCHMARK & HEALTH RADAR (GEOTAB + FLEETIO + SAMSARA) -->
  <section id="pane-ai" class="lst">
    <div class="card">
      <div class="chdr"><span>🤖 رادار الذكاء الاصطناعي لكفاءة الأسطول، غيار الزيت، وتكلفة الكيلومتر/الساعة</span></div>
      <div id="fleetCards" class="lst"></div>
    </div>
    <div class="card">
      <div class="chdr"><span>⛓️ سجل إنذارات الحوكمة الوقائية للأسطول والوقود (SHA-256 + واتساب المالك)</span></div>
      <div id="govLogs" class="lst"></div>
    </div>
  </section>

  <!-- TAB 2: FUEL & DIESEL THEFT RADAR (SAMSARA + MOTIVE + SUDAN GALLONS/BARRELS) -->
  <section id="pane-fuel" class="lst hide">
    <div class="card">
      <div class="chdr">
        <span>⛽ تسجيل تعبئة وقود (لتر / جالون / برميل) — محمي بدرع كشف سرقة الديزل وتراجع العداد</span>
        <span class="pill p-err">حظر تلقائي: إيصال مكرر • تراجع عداد • تجاوز خزان • قفزة استهلاك +25%</span>
      </div>
      <div class="row4">
        <div><label>المركبة / المولد</label><select id="fVeh" onchange="syncFuelMeterHint()"></select></div>
        <div><label>مصدر الوقود (السودان/الشرق الأوسط)</label>
          <select id="fSource">
            <option value="pump">⛽ طلمبة رسمية</option>
            <option value="private_barrel">🛢️ سحب من برميل/تانكر خاص</option>
            <option value="parallel_highway">🛣️ شراء طريق / سوق موازي</option>
          </select>
        </div>
        <div><label>وحدة التعبئة</label>
          <select id="fUnit">
            <option value="liter">لتر (Liter)</option>
            <option value="gallon_imp">جالون سوداني/إنجليزي (4.546 لتر)</option>
            <option value="gallon_us">جالون أمريكي (3.785 لتر)</option>
            <option value="barrel">برميل كامل (200 لتر)</option>
          </select>
        </div>
        <div><label>الكمية بالوحدة المختارة</label><input id="fQty" type="number" step="0.1" value="0"></div>
      </div>
      <div class="row4">
        <div><label>قراءة العداد الجديدة (كم أو ساعة)</label><input id="fMeter" type="number" step="0.1" value="0"></div>
        <div><label>إجمالي التكلفة</label><input id="fCost" type="number" step="1" value="0"></div>
        <div><label>العملة</label><select id="fCur"><option value="SDG">ج.س (SDG)</option><option value="USD">دولار ($)</option></select></div>
        <div><label>رقم إيصال الطلمبة / مرجع بنكك (لمنع التكرار)</label><input id="fRcpt" placeholder="مثال: PMP-88412"></div>
      </div>
      <div class="row2">
        <div><label>اسم السائق / المستلم</label><input id="fDriver" placeholder="يؤخذ تلقائياً من المركبة إن تُرك فارغاً"></div>
        <div><label>رمز المدير السري (Manager PIN — للتجاوز الطارئ فقط)</label><input id="fPin" type="password" dir="ltr" maxlength="8" placeholder="اتركه فارغاً للحالات الطبيعية"></div>
      </div>
      <button type="button" class="btn b-gold" onclick="submitFuel()">⛽ تسجيل التعبئة وتشغيل رادار كشف السرقة AI</button>
    </div>
    <div class="card">
      <div class="chdr"><span>📜 أحدث سجلات الوقود وكفاءة الاستهلاك</span></div>
      <div id="fuelTable" class="tbl-wrap"></div>
    </div>
  </section>

  <!-- TAB 3: MOTIVE TRIP P&L + SUDAN/MENA ROUTE EXPENSES & IMPREST SETTLEMENT -->
  <section id="pane-trip" class="lst hide">
    <div class="card">
      <div class="chdr"><span>🛣️ تسجيل نقلة / مشوار وحساب صافي الربح وتصفية عُهدة السائق</span></div>
      <div class="row4">
        <div><label>المركبة</label><select id="tVeh" onchange="syncTripMeter()"></select></div>
        <div><label>من (نقطة التحميل)</label><input id="tFrom" placeholder="مثال: بورتسودان / المستودع"></div>
        <div><label>إلى (الوجهة)</label><input id="tTo" placeholder="مثال: عطبرة / السوق الرئيسي"></div>
        <div><label>أجرة / إيراد النقلة (ج.س)</label><input id="tRev" type="number" value="0"></div>
      </div>
      <div class="row4">
        <div><label>عداد البداية</label><input id="tM1" type="number" step="0.1" value="0"></div>
        <div><label>عداد النهاية</label><input id="tM2" type="number" step="0.1" value="0"></div>
        <div><label>عُهدة السفر المستلمة (ج.س)</label><input id="tImp" type="number" value="0"></div>
        <div><label>مصروف الديزل/الوقود (ج.س)</label><input id="tFuel" type="number" value="0"></div>
      </div>
      <div class="row4">
        <div><label>عبور ورسوم ولايات/طريق (ج.س)</label><input id="tTolls" type="number" value="0"></div>
        <div><label>منصرف السائق والمساعد (ج.س)</label><input id="tAllow" type="number" value="0"></div>
        <div><label>ميزان وعتالة وتنزيل (ج.س)</label><input id="tScale" type="number" value="0"></div>
        <div><label>كومسيون + بنشر وأعطال طريق (ج.س)</label><input id="tExtra" type="number" value="0"></div>
      </div>
      <button type="button" class="btn b-ok" onclick="submitTrip()">💰 تصفية النقلة والعهدة وحساب صافي الربح</button>
    </div>
    <div class="card">
      <div class="chdr"><span>📊 دفتر ربحية النقلات وتصفية العهد</span></div>
      <div id="tripTable" class="tbl-wrap"></div>
    </div>
  </section>

  <!-- TAB 4: FLEETIO OIL CHANGE & PREVENTIVE MAINTENANCE WORK ORDERS -->
  <section id="pane-maint" class="lst hide">
    <div class="card">
      <div class="chdr"><span>🛢️ تسجيل غيار زيت / فلتر / صيانة ورشة (يُصفّر عداد الغيار القادم آلياً)</span></div>
      <div class="row4">
        <div><label>المركبة / المولد</label><select id="mVeh"></select></div>
        <div><label>نوع الصيانة</label>
          <select id="mType">
            <option value="oil_change">🛢️ غيار زيت محرك + فلتر (تصفير PM)</option>
            <option value="filter_diesel">⛽ طقم فلاتر ديزل وهواء</option>
            <option value="brakes">🛑 صيانة فرامل وتوجيه (فك حظر السلامة)</option>
            <option value="engine_repair">🔧 عمرة / إصلاح محرك أو طرمبة</option>
            <option value="tires">🛞 إطارات وبنشر وميزانية</option>
            <option value="battery">🔋 بطارية وكهرباء</option>
            <option value="license_renew">📄 تجديد ترخيص وتأمين</option>
          </select>
        </div>
        <div><label>الورشة / الميكانيكي</label><input id="mShop" placeholder="مثال: ورشة المنطقة الصناعية"></div>
        <div><label>قراءة العداد عند الصيانة</label><input id="mMeter" type="number" step="0.1" value="0"></div>
      </div>
      <div class="row3">
        <div><label>تكلفة قطع الغيار والزيت (ج.س)</label><input id="mParts" type="number" value="0"></div>
        <div><label>أجرة الورشة / المصنعية (ج.س)</label><input id="mLabor" type="number" value="0"></div>
        <div><label>ملاحظات فنية</label><input id="mNotes" placeholder="نوع الزيت 15W-40 / تفاصيل القطع"></div>
      </div>
      <button type="button" class="btn b-sky" onclick="submitMaint()">🔧 حفظ أمر الصيانة وتحديث عداد الغيار القادم</button>
    </div>
    <div class="card">
      <div class="chdr"><span>📋 سجل الصيانة وغيار الزيت</span></div>
      <div id="maintTable" class="tbl-wrap"></div>
    </div>
  </section>

  <!-- TAB 5: VERIZON DVIR SAFETY CHECKLIST + WEBFLEET TIRE & BATTERY SERIAL TRACKER -->
  <section id="pane-dvir" class="lst hide">
    <div class="card">
      <div class="chdr"><span>🛡️ فحص السلامة اليومي قبل الانطلاق (DVIR — حظر تشغيل تلقائي عند عطل الفرامل أو التوجيه!)</span></div>
      <div class="row2">
        <div><label>المركبة</label><select id="dVeh"></select></div>
        <div><label>ملاحظة العطل (إن وجد)</label><input id="dNotes" placeholder="مثال: تسريب زيت فرامل خلفي"></div>
      </div>
      <div class="row3">
        <label class="chk"><input type="checkbox" id="dOil" checked> 🛢️ مستوى زيت المحرك سليم</label>
        <label class="chk"><input type="checkbox" id="dRad" checked> 💧 ماء الرديتر والتبريد سليم</label>
        <label class="chk"><input type="checkbox" id="dBrk" checked> 🛑 الفرامل سليمة (حرج)</label>
        <label class="chk"><input type="checkbox" id="dTir" checked> 🛞 الإطارات والهواء سليمة</label>
        <label class="chk"><input type="checkbox" id="dLgt" checked> 💡 الإنارة والإشارات سليمة</label>
        <label class="chk"><input type="checkbox" id="dStr" checked> 🎡 التوجيه (الدركسيون) سليم (حرج)</label>
      </div>
      <button type="button" class="btn b-ok" onclick="submitDvir()">✅ اعتماد فحص السلامة DVIR</button>
    </div>

    <div class="card">
      <div class="chdr"><span>🛞 متتبع الإطارات والبطاريات بالرقم التسلسلي (Webfleet — منع التبديل وحساب عمر الكيلومتر)</span></div>
      <div class="row4">
        <div><label>المركبة</label><select id="tiVeh"></select></div>
        <div><label>النوع</label><select id="tiType"><option value="tire">🛞 إطار (لستك)</option><option value="battery">🔋 بطارية</option></select></div>
        <div><label>الموقع</label><input id="tiPos" value="أمامي يمين"></div>
        <div><label>الماركة + الرقم التسلسلي</label><input id="tiBrand" placeholder="مثال: Bridgestone #BR-9921"></div>
      </div>
      <div class="row2">
        <div><label>العمر الافتراضي (كم أو ساعة)</label><input id="tiLife" type="number" value="60000"></div>
        <div><label>التكلفة (ج.س)</label><input id="tiCost" type="number" value="0"></div>
      </div>
      <button type="button" class="btn b-gold" onclick="submitTire()">🛞 توثيق تركيب الإطار/البطارية</button>
      <div id="tireTable" class="tbl-wrap"></div>
    </div>
  </section>

  <!-- TAB 6: VEHICLE / GENERATOR REGISTRATION -->
  <section id="pane-reg" class="card hide">
    <div class="chdr"><span>➕ تسجيل شاحنة / سيارة توزيع / مولد كهربائي / آلية ثقيلة (عداد كم أو ساعات تشغيل)</span></div>
    <div class="row4">
      <div><label>رقم اللوحة / الكود</label><input id="vPlate" placeholder="مثال: خ 4421 أو GEN-01"></div>
      <div><label>اسم المركبة / الآلية</label><input id="vName" placeholder="مثال: شاحنة هينو 10 طن / مولد بيركنز"></div>
      <div><label>نوع الأصل</label>
        <select id="vType" onchange="onAssetTypeChange()">
          <option value="truck">🚛 شاحنة نقل (عداد كم)</option>
          <option value="van">🚐 سيارة مندوب توزيع (عداد كم)</option>
          <option value="car">🚗 سيارة إدارية (عداد كم)</option>
          <option value="generator">⚡ مولد كهربائي (عداد ساعات)</option>
          <option value="heavy_machinery">🚜 لودر / كرين / جرار (عداد ساعات)</option>
        </select>
      </div>
      <div><label>نوع الوقود</label><select id="vFuel"><option value="diesel">ديزل (جاز)</option><option value="petrol">بنزين</option><option value="hybrid">مزدوج</option></select></div>
    </div>
    <div class="row4">
      <div><label>اسم السائق / المشغّل</label><input id="vDriver" placeholder="اسم السائق المسؤول"></div>
      <div><label>سعة الخزان (لتر)</label><input id="vTank" type="number" value="150"></div>
      <div><label id="vEffLbl">المعيار القياسي (كم لكل لتر)</label><input id="vEff" type="number" step="0.1" value="5.5"></div>
      <div><label>قراءة العداد الحالية</label><input id="vMeter" type="number" step="0.1" value="0"></div>
    </div>
    <div class="row4">
      <div><label id="vOilLbl">دورة غيار الزيت (كل كم؟)</label><input id="vOilInt" type="number" value="5000"></div>
      <div><label>تاريخ انتهاء الترخيص</label><input id="vLic" type="date"></div>
      <div><label>تاريخ انتهاء التأمين</label><input id="vIns" type="date"></div>
      <div style="display:flex;align-items:end"><label class="chk" style="width:100%"><input type="checkbox" id="vHarsh" checked> ☀️ معامل حرارة وغبار السودان (-15%)</label></div>
    </div>
    <button type="button" class="btn b-ok" onclick="saveVehicle()">💾 حفظ الآلية في أسطولي الذكي</button>
  </section>
</main>
<div class="toast" id="toast"></div>

<script>
window.TID = <?= (int)$activeTid ?>;
let D = { usd_rate: 2500, kpis: {}, vehicles: [], fuel_logs: [], maintenance: [], trips: [], dvirs: [], tires: [], gov_alerts: [] };
let CUR = 'SDG';

const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
function fmt(n){ const v = CUR === 'USD' ? (Number(n||0) / (D.usd_rate||2500)) : Number(n||0); return v.toLocaleString('en-US',{maximumFractionDigits:2}) + (CUR==='USD'?' $':' ج.س'); }
function fmtRaw(n){ return Number(n||0).toLocaleString('en-US',{maximumFractionDigits:2}); }
function toast(msg, err){ const t=document.getElementById('toast'); t.textContent=msg; t.style.borderColor=err?'#ef4444':'#10b981'; t.style.display='block'; clearTimeout(t._tm); t._tm=setTimeout(()=>t.style.display='none', 4500); }
function toggleMode(){ const n=document.documentElement.getAttribute('data-mode')==='light'?'dark':'light'; document.documentElement.setAttribute('data-mode',n); localStorage.setItem('magaies_takeed_mode',n); }
document.documentElement.setAttribute('data-mode', localStorage.getItem('magaies_takeed_mode') || 'dark');
function toggleCur(){ CUR = CUR === 'SDG' ? 'USD' : 'SDG'; document.getElementById('curBtn').textContent = CUR === 'USD' ? '$ ⇄ ج.س' : 'ج.س ⇄ $'; renderAll(); }
function showTab(id){ ['ai','fuel','trip','maint','dvir','reg'].forEach(k=>{ document.getElementById('pane-'+k).classList.toggle('hide', k!==id); document.getElementById('tb-'+k).classList.toggle('on', k===id); }); }

function onAssetTypeChange(){
  const t = document.getElementById('vType').value;
  const isH = (t === 'generator' || t === 'heavy_machinery');
  document.getElementById('vEffLbl').textContent = isH ? 'المعيار القياسي (لتر لكل ساعة)' : 'المعيار القياسي (كم لكل لتر)';
  document.getElementById('vEff').value = isH ? 12 : 5.5;
  document.getElementById('vOilLbl').textContent = isH ? 'دورة غيار الزيت (كل كم ساعة؟)' : 'دورة غيار الزيت (كل كم كيلومتر؟)';
  document.getElementById('vOilInt').value = isH ? 250 : 5000;
}

async function apiPost(payload){
  const r = await fetch('api/fleet_engine.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
  return await r.json();
}

async function loadData(){
  try {
    const r = await fetch('api/fleet_engine.php?action=bootstrap');
    const j = await r.json();
    if(!j.success){ toast(j.error||'تعذر التحميل', true); return; }
    D = j;
    renderAll();
  } catch(e){ toast('تعذر الاتصال بمحرك أسطولي الذكي', true); }
}

function renderAll(){
  const k = D.kpis || {};
  document.getElementById('kVeh').textContent = k.vehicles_count || 0;
  document.getElementById('kFraud').textContent = k.fraud_alerts_count || 0;
  document.getElementById('kOil').textContent = k.oil_overdue_count || 0;
  document.getElementById('kTco').textContent = fmt(k.total_tco_sdg || 0);
  document.getElementById('kNet').textContent = fmt(k.trips_net_profit_sdg || 0);

  const opts = D.vehicles.map(v=>`<option value="${v.id}">${esc(v.vehicle_name)} (${esc(v.plate_no)}) — عداد: ${v.current_meter} ${v.meter_unit==='hours'?'ساعة':'كم'}</option>`).join('') || '<option value="">سجّل مركبة أو مولداً أولاً من تبويب ➕</option>';
  ['fVeh','tVeh','mVeh','dVeh','tiVeh'].forEach(id=>{ const el=document.getElementById(id); const pv=el.value; el.innerHTML=opts; if(pv && D.vehicles.some(x=>String(x.id)===pv)) el.value=pv; });
  syncFuelMeterHint(); syncTripMeter();

  // AI Fleet Cards
  const fc = document.getElementById('fleetCards');
  fc.innerHTML = D.vehicles.map(v=>{
    const u = v.meter_unit === 'hours' ? 'ساعة' : 'كم';
    const oilBadge = v.oil_status==='overdue' ? `<span class="pill p-err">🛢️ غيار الزيت متأخر (${Math.abs(v.oil_remain)} ${u})</span>` : (v.oil_status==='due_soon' ? `<span class="pill p-warn">🛢️ الزيت قريب (${v.oil_remain} ${u})</span>` : `<span class="pill p-ok">🛢️ الزيت سليم (باقي ${v.oil_remain} ${u})</span>`);
    const riskPill = v.ai_risk_score >= 40 ? `<span class="pill p-err">🤖 خطر AI: ${v.ai_risk_score}/100</span>` : (v.ai_risk_score >= 15 ? `<span class="pill p-warn">🤖 انتباه AI: ${v.ai_risk_score}/100</span>` : `<span class="pill p-ok">🤖 سليم AI: ${v.ai_risk_score}/100</span>`);
    return `<div class="lrow" style="border-color:${v.status==='blocked_safety'||v.ai_risk_score>=40?'#ef4444':(v.oil_status==='due_soon'?'#f59e0b':'#334155')}">
      <div style="display:grid;gap:4px">
        <div><b>${esc(v.vehicle_name)}</b> <span class="pill p-sky">${esc(v.plate_no)}</span> ${riskPill} ${oilBadge} ${v.status==='blocked_safety'?'<span class="pill p-err">🛑 محظور سلامة DVIR</span>':''}</div>
        <small style="color:var(--mut)">السائق: ${esc(v.driver_name||'—')} • العداد: <b>${v.current_meter} ${u}</b> • الكفاءة الفعلية: <b>${v.actual_avg_efficiency||v.std_efficiency}</b> (${v.meter_unit==='hours'?'لتر/ساعة':'كم/لتر'}) • تكلفة الـ${u}: <b>${fmt(v.cost_per_unit)}</b> • TCO: <b>${fmt(v.tco_sdg)}</b> • صافي النقلات: <b style="color:${v.trips_net_profit>=0?'#10b981':'#ef4444'}">${fmt(v.trips_net_profit)}</b></small>
        <div style="font-size:.8rem;color:${v.ai_risk_score>=40?'#f87171':'#34d399'}">${esc(v.ai_advice)}</div>
      </div>
    </div>`;
  }).join('') || '<div style="text-align:center;color:var(--mut);padding:16px">سجّل أول شاحنة أو مولد من تبويب «➕ تسجيل شاحنة / مولد» لتفعيل رادار الذكاء الاصطناعي فوراً.</div>';

  // Fuel Table
  document.getElementById('fuelTable').innerHTML = D.fuel_logs.length ? `<table><thead><tr><th>المركبة</th><th>الكمية (لتر)</th><th>المصدر</th><th>العداد</th><th>الكفاءة</th><th>الانحراف AI</th><th>التكلفة</th><th>الحالة</th></tr></thead><tbody>
    ${D.fuel_logs.map(f=>`<tr style="${f.fraud_flagged?'background:rgba(239,68,68,.16)':''}"><td><b>${esc(f.vehicle_name)}</b><br><small>${esc(f.receipt_no||'—')}</small></td><td>${f.liters} لتر</td><td>${esc(f.fuel_source)}</td><td>${f.prev_meter}➔${f.new_meter}</td><td>${f.actual_efficiency}</td><td style="color:${f.anomaly_pct>25?'#ef4444':'#10b981'}">${f.anomaly_pct>0?'+':''}${f.anomaly_pct}%</td><td><b>${fmt(f.total_cost_sdg)}</b></td><td>${f.fraud_flagged?'<span class="pill p-err">🚨 اشتباه سرقة</span>':'<span class="pill p-ok">✅ سليم</span>'}</td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لا توجد تعبئات وقود مسجلة بعد.</div>';

  // Trips Table
  document.getElementById('tripTable').innerHTML = D.trips.length ? `<table><thead><tr><th>النقلة</th><th>المركبة / المسار</th><th>المسافة</th><th>الإيراد</th><th>إجمالي المصروف</th><th>صافي الربح</th><th>تصفية العهدة</th></tr></thead><tbody>
    ${D.trips.map(t=>`<tr style="${t.is_loss?'background:rgba(239,68,68,.16)':''}"><td><b>${esc(t.trip_no)}</b></td><td>${esc(t.vehicle_name)}<br><small>${esc(t.route_from)} ➔ ${esc(t.route_to)}</small></td><td>${t.distance_units}</td><td>${fmt(t.revenue_sdg)}</td><td>${fmt(t.total_cost_sdg)}</td><td style="color:${t.net_profit_sdg>=0?'#10b981':'#ef4444'}"><b>${fmt(t.net_profit_sdg)}</b></td><td>${t.imprest_balance_sdg>=0?`على السائق: ${fmt(t.imprest_balance_sdg)}`:`للسائق: ${fmt(Math.abs(t.imprest_balance_sdg))}`}</td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لا توجد نقلات مسجلة بعد.</div>';

  // Maint Table
  document.getElementById('maintTable').innerHTML = D.maintenance.length ? `<table><thead><tr><th>المركبة</th><th>الخدمة</th><th>الورشة</th><th>العداد</th><th>الموعد القادم</th><th>التكلفة</th></tr></thead><tbody>
    ${D.maintenance.map(m=>`<tr><td><b>${esc(m.vehicle_name)}</b></td><td>${esc(m.service_type)}</td><td>${esc(m.workshop_name)}</td><td>${m.meter_at_service}</td><td>${m.next_due_meter||'—'}</td><td><b>${fmt(m.total_cost_sdg)}</b></td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لا توجد سجلات صيانة أو غيار زيت بعد.</div>';

  // Tire Table
  document.getElementById('tireTable').innerHTML = D.tires.length ? `<table><thead><tr><th>المركبة</th><th>الموقع</th><th>الماركة / السيريال</th><th>عاش حتى الآن</th><th>الاستهلاك %</th><th>التكلفة/1000كم</th></tr></thead><tbody>
    ${D.tires.map(t=>`<tr><td><b>${esc(t.vehicle_name)}</b></td><td>${esc(t.position_label)}</td><td>${esc(t.brand_serial)}</td><td>${t.lived_units}</td><td><span class="pill ${t.wear_pct>=85?'p-err':'p-ok'}">${t.wear_pct}%</span></td><td>${fmt(t.cost_per_1k)}</td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لا توجد إطارات أو بطاريات موثقة بعد.</div>';

  // Governance Alerts
  document.getElementById('govLogs').innerHTML = D.gov_alerts.map(a=>`
    <div class="lrow" style="border-color:${a.severity==='critical'?'#ef4444':'#334155'}"><div><div>${esc(a.details)}</div><small style="color:var(--mut)">${esc(a.created_at)} • ⛓️ #${esc((a.seal_hash||'').slice(0,10))}</small></div><span class="pill ${a.severity==='critical'?'p-err':'p-ok'}">${esc(a.event_type)}</span></div>`).join('') || '<div style="text-align:center;color:var(--mut)">سجل حوكمة الأسطول نظيف 100%.</div>';
}

function syncFuelMeterHint(){
  const v = D.vehicles.find(x=>String(x.id)===String(document.getElementById('fVeh').value));
  if(v) document.getElementById('fMeter').placeholder = 'أكبر من ' + v.current_meter;
}
function syncTripMeter(){
  const v = D.vehicles.find(x=>String(x.id)===String(document.getElementById('tVeh').value));
  if(v){ document.getElementById('tM1').value = v.current_meter; document.getElementById('tM2').value = v.current_meter; }
}

async function saveVehicle(){
  const j = await apiPost({
    action:'save_vehicle', plate_no: document.getElementById('vPlate').value.trim(), vehicle_name: document.getElementById('vName').value.trim(),
    asset_type: document.getElementById('vType').value, fuel_type: document.getElementById('vFuel').value,
    driver_name: document.getElementById('vDriver').value.trim(), tank_capacity_l: Number(document.getElementById('vTank').value||120),
    std_efficiency: Number(document.getElementById('vEff').value||5.5), current_meter: Number(document.getElementById('vMeter').value||0),
    oil_interval: Number(document.getElementById('vOilInt').value||5000), license_expiry: document.getElementById('vLic').value,
    insurance_expiry: document.getElementById('vIns').value, harsh_climate: document.getElementById('vHarsh').checked ? 1 : 0
  });
  if(!j.success){ toast(j.error||'فشل الحفظ', true); return; }
  toast('✅ تم تسجيل الآلية في أسطولي الذكي');
  await loadData(); showTab('ai');
}

async function submitFuel(){
  const j = await apiPost({
    action:'log_fuel', vehicle_id: Number(document.getElementById('fVeh').value||0), fuel_source: document.getElementById('fSource').value,
    input_unit: document.getElementById('fUnit').value, input_qty: Number(document.getElementById('fQty').value||0),
    new_meter: Number(document.getElementById('fMeter').value||0), total_cost: Number(document.getElementById('fCost').value||0),
    currency: document.getElementById('fCur').value, receipt_no: document.getElementById('fRcpt').value.trim(),
    driver_name: document.getElementById('fDriver').value.trim(), manager_pin: document.getElementById('fPin').value.trim()
  });
  if(!j.success){ toast(j.error||'تم الحظر الوقائي', true); await loadData(); return; }
  toast(j.fraud_flagged ? j.fraud_reason : ('✅ تم تسجيل ' + j.liters + ' لتر بنجاح (الكفاءة: ' + j.actual_efficiency + ')'), !!j.fraud_flagged);
  document.getElementById('fRcpt').value=''; document.getElementById('fPin').value='';
  await loadData();
}

async function submitTrip(){
  const j = await apiPost({
    action:'log_trip', vehicle_id: Number(document.getElementById('tVeh').value||0),
    route_from: document.getElementById('tFrom').value.trim(), route_to: document.getElementById('tTo').value.trim(),
    start_meter: Number(document.getElementById('tM1').value||0), end_meter: Number(document.getElementById('tM2').value||0),
    revenue_sdg: Number(document.getElementById('tRev').value||0), imprest_given_sdg: Number(document.getElementById('tImp').value||0),
    fuel_cost_sdg: Number(document.getElementById('tFuel').value||0), tolls_transit_sdg: Number(document.getElementById('tTolls').value||0),
    driver_allowance_sdg: Number(document.getElementById('tAllow').value||0), scale_labor_sdg: Number(document.getElementById('tScale').value||0),
    road_repair_sdg: Number(document.getElementById('tExtra').value||0)
  });
  if(!j.success){ toast(j.error||'فشل تسجيل النقلة', true); return; }
  toast((j.is_loss?'🚨 تحذير نقلة خاسرة! ':'✅ تمت تصفية النقلة ') + j.trip_no + ' | الصافي: ' + fmt(j.net_profit_sdg), !!j.is_loss);
  await loadData();
}

async function submitMaint(){
  const j = await apiPost({
    action:'log_maintenance', vehicle_id: Number(document.getElementById('mVeh').value||0), service_type: document.getElementById('mType').value,
    workshop_name: document.getElementById('mShop').value.trim(), meter_at_service: Number(document.getElementById('mMeter').value||0),
    parts_cost_sdg: Number(document.getElementById('mParts').value||0), labor_cost_sdg: Number(document.getElementById('mLabor').value||0),
    notes: document.getElementById('mNotes').value.trim()
  });
  if(!j.success){ toast(j.error||'فشل الحفظ', true); return; }
  toast('✅ تم توثيق الصيانة' + (j.next_due_meter ? (' — الموعد القادم عند: ' + j.next_due_meter) : ''));
  await loadData();
}

async function submitDvir(){
  const j = await apiPost({
    action:'log_dvir', vehicle_id: Number(document.getElementById('dVeh').value||0),
    oil_ok: document.getElementById('dOil').checked?1:0, radiator_ok: document.getElementById('dRad').checked?1:0,
    brakes_ok: document.getElementById('dBrk').checked?1:0, tires_ok: document.getElementById('dTir').checked?1:0,
    lights_ok: document.getElementById('dLgt').checked?1:0, steering_ok: document.getElementById('dStr').checked?1:0,
    defect_notes: document.getElementById('dNotes').value.trim()
  });
  if(!j.success){ toast(j.error||'فشل الحفظ', true); return; }
  toast(j.safety_locked ? '🛑 تم حظر تشغيل المركبة وقائياً لوجود عطل حرج في الفرامل/التوجيه!' : '✅ تم اعتماد فحص السلامة DVIR', !!j.safety_locked);
  await loadData();
}

async function submitTire(){
  const j = await apiPost({
    action:'log_tire', vehicle_id: Number(document.getElementById('tiVeh').value||0), component_type: document.getElementById('tiType').value,
    position_label: document.getElementById('tiPos').value.trim(), brand_serial: document.getElementById('tiBrand').value.trim(),
    expected_life_units: Number(document.getElementById('tiLife').value||60000), cost_sdg: Number(document.getElementById('tiCost').value||0)
  });
  if(!j.success){ toast(j.error||'فشل التوثيق', true); return; }
  toast('✅ تم توثيق الإطار/البطارية بالرقم التسلسلي');
  document.getElementById('tiBrand').value='';
  await loadData();
}

loadData();
</script>
<script src="js/mobile-offline-5suite.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v227" defer></script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182" defer></script>
<script src="js/atomic-worldclass-addons.js?v=2027_v201" defer></script>
</body>
</html>
