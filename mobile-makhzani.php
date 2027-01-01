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
<title>مخزني والمندوب — المستودع الرئيسي والمتحرك (Van Sales 10×1) | السيطرة ERP</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
:root{--bg:#020617;--card:#0f172a;--card2:#17253d;--inp:#090f1f;--bdr:#334155;--txt:#ffffff;--mut:#94a3b8;--ok:#10b981;--gold:#f59e0b;--err:#ef4444;--sky:#0284c7;--vio:#8b5cf6;--bw:2px}
html[data-mode="light"]{--bg:#F1F5F9;--card:#FFFFFF;--card2:#E2E8F0;--inp:#FFFFFF;--bdr:#0f172a;--txt:#090400;--mut:#334155;--ok:#047857;--gold:#b45309;--err:#be123c;--sky:#0369a1;--vio:#6d28d9;--bw:2.4px}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif;-webkit-tap-highlight-color:transparent}
body{background:var(--bg);color:var(--txt);min-height:100dvh;font-weight:900;padding-bottom:84px}
.hdr{position:sticky;top:0;z-index:50;background:var(--card);border-bottom:var(--bw) solid var(--bdr);padding:9px 14px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:8px}
.gem{width:36px;height:36px;border-radius:11px;background:linear-gradient(135deg,#8b5cf6,#0284c7);color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;box-shadow:0 0 14px rgba(139,92,246,.45)}
.ibtn{border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:6px 10px;font-size:.8rem;font-weight:900;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
.nav6{display:flex;gap:6px;overflow-x:auto;padding:8px 12px;background:var(--card2);border-bottom:var(--bw) solid var(--bdr);scrollbar-width:none}
.nav6::-webkit-scrollbar{display:none}
.ntab{border:var(--bw) solid var(--bdr);background:var(--card);color:var(--txt);border-radius:12px;padding:7px 12px;font-size:.8rem;font-weight:900;cursor:pointer;white-space:nowrap}
.ntab.on{background:linear-gradient(135deg,#7c3aed,#0284c7);color:#fff;border-color:#c4b5fd}
.wrap{max-width:1200px;margin:0 auto;padding:12px;display:grid;gap:12px}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:8px}
.kbox{background:var(--card);border:var(--bw) solid var(--bdr);border-radius:16px;padding:10px 12px;display:grid;gap:3px}
.kl{font-size:.74rem;color:var(--mut)}.kv{font-size:1.22rem;font-family:monospace}
.card{background:var(--card);border:var(--bw) solid var(--bdr);border-radius:18px;padding:14px;display:grid;gap:10px}
.chdr{display:flex;justify-content:space-between;align-items:center;font-size:.95rem;border-bottom:1.5px solid var(--bdr);padding-bottom:8px;flex-wrap:wrap;gap:6px}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.row3{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
@media(max-width:600px){.row3{grid-template-columns:1fr}}
label{font-size:.74rem;color:var(--mut);display:block;margin-bottom:3px}
input,select{width:100%;background:var(--inp);color:var(--txt);border:var(--bw) solid var(--bdr);border-radius:11px;padding:9px 10px;font-size:.9rem;font-weight:900}
.btn{width:100%;border:none;border-radius:13px;padding:12px;font-size:.94rem;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:6px}
.b-ok{background:linear-gradient(135deg,#10b981,#047857);color:#fff}
.b-sky{background:linear-gradient(135deg,#0284c7,#0369a1);color:#fff}
.b-vio{background:linear-gradient(135deg,#7c3aed,#5b21b6);color:#fff}
.b-gold{background:linear-gradient(135deg,#f59e0b,#b45309);color:#fff}
.item{background:var(--card2);border:1.6px solid var(--bdr);border-radius:14px;padding:10px 12px;display:grid;gap:5px}
.itop{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}
.imeta{font-size:.74rem;color:var(--mut);display:flex;gap:10px;flex-wrap:wrap}
.pill{padding:2px 8px;border-radius:999px;font-size:.72rem;border:1px solid}
.p-ok{background:rgba(16,185,129,.18);color:#10b981;border-color:#10b981}
.p-err{background:rgba(239,68,68,.18);color:#ef4444;border-color:#ef4444}
.p-warn{background:rgba(245,158,11,.18);color:#f59e0b;border-color:#f59e0b}
@media print{body *{visibility:hidden}#lblPrintArea,#lblPrintArea *{visibility:visible}#lblPrintArea{position:fixed;inset:0;background:#fff;color:#000;padding:10px;display:grid!important;grid-template-columns:repeat(3,1fr);gap:10px}}
</style>
</head>
<body>
<header class="hdr">
  <div class="brand">
    <div class="gem">📦</div>
    <div>
      <div style="font-size:1.05rem">مخزني والمندوب — المستودع الرئيسي والمتحرك</div>
      <div style="font-size:.71rem;color:var(--mut)">المخزن الثابت + الشاحنة المتحركة (Van Sales 10×1) • GPS • اقتراح AI • تصفية عمياء • FEFO • باركود</div>
    </div>
  </div>
  <div style="display:flex;gap:5px;flex-wrap:wrap">
    <button type="button" class="ibtn" onclick="toggleCur()">ج.س ⇄ $</button>
    <a class="ibtn" href="mobile-makhzani.php" style="display:none"></a><a class="ibtn" href="mobile-procurement.php" style="border-color:#f59e0b;color:#fde68a">🛡️ الدرع الذكي للمشتريات</a>
    <a class="ibtn" href="mobile-pricing.php" style="border-color:#0ea5e9;color:#38bdf8">⚡ التسعير الذكي</a>
    <a class="ibtn" href="mobile-fleet.php" style="border-color:#ea580c;color:#fdba74">🚛 أسطولي الذكي</a>
    <a class="ibtn" href="mobile-pdc.php" style="border-color:#10b981;color:#6ee7b7">🏦 الشيكات والكمبيالات</a>
    <a class="ibtn" href="mobile-jv.php" style="border-color:#6366f1;color:#a5b4fc">⚖️ ميزان الشراكات</a>
    <a class="ibtn" href="mobile-labor.php" style="border-color:#eab308;color:#fde047">👷 أجور العمال</a>
    <a class="ibtn" href="mobile-projects.php" style="border-color:#0284c7;color:#7dd3fc">🏗️ مشاريعي</a>
    <a class="ibtn" href="mobile-mfg.php" style="border-color:#ec4899;color:#f9a8d4">🏭 مصنعي</a>
    <a class="ibtn" href="mobile-rentals.php" style="border-color:#14b8a6;color:#5eead4">🔑 إيجاراتي</a>
    <a class="ibtn" href="mobile-zakat.php" style="border-color:#10b981;color:#6ee7b7">🕌 زكاتي</a>
    <a class="ibtn" href="mobile-schedule.php" style="border-color:#6366f1;color:#a5b4fc">🗓️ مواعيدي</a>
    <a class="ibtn" href="mobile-crm.php" style="border-color:#f97316;color:#fdba74">🤝 عملائي</a>
    <a class="ibtn" href="mobile-bookings.php" style="border-color:#06b6d4;color:#67e8f9">📅 حجوزاتي</a>
    <a class="ibtn" href="mobile-cashier.php" style="border-color:#10b981;color:#34d399">🛒 كاشير POS</a>
    <a class="ibtn" href="mobile-takeed.php" style="border-color:#f59e0b;color:#fbbf24">✓ تأكيد</a>
    <a class="ibtn" href="magaiees_unified_dashboard.php?force_desktop=1">💻 اللابتوب</a>
    <a class="ibtn" href="mobile-dashboard.php">📱 الجوال</a>
    <button type="button" class="ibtn" onclick="toggleMode()">🌓</button>
  </div>
</header>

<nav class="nav6">
  <button type="button" class="ntab on" id="tb-move" onclick="showTab('move')">⚡ حركة المستودع الرئيسي</button>
  <button type="button" class="ntab" id="tb-van" onclick="showTab('van')" style="border-color:#10b981">🚚 المخزن المتحرك والمندوب (Van Sales)</button>
  <button type="button" class="ntab" id="tb-folders" onclick="showTab('folders')">🗂️ الرفوف والتنبؤ AI</button>
  <button type="button" class="ntab" id="tb-blind" onclick="showTab('blind')">🙈 الجرد الأعمى المحكوم</button>
  <button type="button" class="ntab" id="tb-fefo" onclick="showTab('fefo')">⏳ الصلاحيات FEFO والبضاعة بالطريق</button>
  <button type="button" class="ntab" id="tb-bundle" onclick="showTab('bundle')">🧩 تجميع الأطقم المركبة</button>
  <button type="button" class="ntab" id="tb-labels" onclick="showTab('labels')">🏷️ استوديو طباعة الباركود و QR</button>
</nav>

<main class="wrap">
  <section class="kpis">
    <div class="kbox" style="border-color:#38bdf8"><div class="kl">📦 إجمالي الأصناف النشطة</div><div class="kv" id="kItems">0</div></div>
    <div class="kbox" style="border-color:#10b981"><div class="kl">💎 تقييم المخزون الفعلي</div><div class="kv" id="kVal" style="color:var(--ok)">0</div></div>
    <div class="kbox" style="border-color:#ef4444"><div class="kl">🚨 أصناف وصلت حد إعادة الطلب</div><div class="kv" id="kLow" style="color:var(--err)">0</div></div>
    <div class="kbox" style="border-color:#f59e0b"><div class="kl">🚚 شحنات بالطريق بين الفروع</div><div class="kv" id="kTransit" style="color:var(--gold)">0</div></div>
    <div class="kbox" style="border-color:#8b5cf6"><div class="kl">⏳ تشغيلات مسجلة بصلاحية FEFO</div><div class="kv" id="kExp">0</div></div>
  </section>

  <!-- TAB 1: BOXHERO + INFLOW + LANDED COST + ZOHO BATCH/SERIAL MOVEMENT -->
  <section id="pane-move" class="card">
    <div class="chdr"><span>⚡ تسجيل حركة مخزنية فورية (توريد / صرف / استلام أمر شراء GRN / تحويل فرع بالطريق)</span><span class="pill p-ok" id="offBadge">متصل 0ms</span></div>
    <div class="row3">
      <div><label>نوع العملية</label>
        <select id="mvType" onchange="onMoveTypeChange()">
          <option value="in">➕ توريد مخزني سريع (Stock In)</option>
          <option value="po_grn">📋 استلام بضاعة أمر شراء جزئي/كلي (inFlow GRN)</option>
          <option value="out">➖ صرف مخزني / تسليم موجه (Stock Out)</option>
          <option value="transfer_transit">🚚 تحويل لفرع آخر (قفل بضاعة بالطريق)</option>
        </select>
      </div>
      <div><label>مسح الباركود بالكاميرا/القارئ أو اختيار الصنف</label><input id="mvScan" placeholder="امسح الباركود ثم Enter..." onkeydown="if(event.key==='Enter')scanSelect(this.value)"></div>
      <div><label>الصنف المختار</label><select id="mvItem" onchange="syncUnits()"></select></div>
    </div>

    <div class="row3">
      <div><label>الكمية</label><input id="mvQty" type="number" step="0.001" value="1"></div>
      <div><label>الوحدة (تعدد الوحدات)</label><select id="mvUnit"></select></div>
      <div><label>🗂️ مسار الرف البصري (Sortly Bin Folder)</label><input id="mvBin" value="المستودع الرئيسي / قاعة 1 / رف A"></div>
    </div>

    <div class="row3">
      <div><label>🏢 المستودع المصدر</label><input id="mvWhFrom" value="المستودع الرئيسي"></div>
      <div id="whToWrap" style="display:none"><label>🏬 الفرع / المستودع المستلم</label><input id="mvWhTo" placeholder="مثال: فرع السوق العربي"></div>
      <div><label>🔢 رقم التشغيلة (Batch) / أمر الشراء</label><input id="mvBatch" placeholder="اختياري: LOT-2027 أو PO-104"></div>
    </div>

    <div class="row3">
      <div><label>📅 تاريخ انتهاء الصلاحية (Zoho FEFO)</label><input id="mvExpiry" type="date"></div>
      <div><label>💵 سعر تكلفة الوحدة (لتحديث المتوسط المرجح)</label><input id="mvCost" type="number" step="0.01" placeholder="0.00"></div>
      <div><label>🚚 مصاريف استيراد/ترحيل/جمارك تضاف للتكلفة (Landed Cost)</label><input id="mvLanded" type="number" step="0.01" value="0" placeholder="توزع تلقائياً على القطع"></div>
    </div>

    <div class="row2">
      <div><label>🔐 أرقام تسلسلية للضمان (Serial / IMEI مفصولة بفاصلة)</label><input id="mvSerials" dir="ltr" placeholder="اختياري للأجهزة والمعدات"></div>
      <div><label>📝 بيان الحركة / اسم المستلم</label><input id="mvNotes" placeholder="ملاحظات التدقيق"></div>
    </div>

    <button type="button" class="btn b-ok" onclick="submitMovement()">✓ اعتماد الحركة وتحديث الرصيد والتكلفة الواصلة فوراً</button>
    <div id="mvMsg" style="font-size:.86rem"></div>
  </section>

  <!-- TAB 1B: ATOMIC MOBILE TRUCK WAREHOUSE & VAN SALES (10x1: SAP DSD + Pepperi + Ivy + Bizom + BeatRoute + Odoo) -->
  <section id="pane-van" class="card" style="display:none;border-color:#10b981">
    <div class="chdr">
      <span>🚚 المخزن المتحرك ومناديب التوزيع (Van Sales 10×1 — SAP DSD • Pepperi • Ivy • Bizom • BeatRoute)</span>
      <span class="pill p-ok" id="vanTripBadge">بانتظار تحميل الشاحنة</span>
    </div>
    <div class="row3">
      <div><label>🚚 كود الشاحنة / السيارة</label><input id="vsVanCode" value="شاحنة توزيع 1"></div>
      <div><label>👤 اسم المندوب</label><input id="vsRepName" value="مندوب 1"></div>
      <div><label>🗺️ خط السير (Route)</label><input id="vsRoute" value="خط السوق الرئيسي"></div>
    </div>
    <div class="row3">
      <div><label>📦 الصنف للتحميل من الرئيسي للشاحنة</label><select id="vsLoadItem"></select></div>
      <div><label>🔢 الكمية المحمّلة بعهدة الشاحنة</label><input id="vsLoadQty" type="number" step="0.001" value="1"></div>
      <div style="display:flex;align-items:end"><button type="button" class="btn b-ok" onclick="vanLoadOut()">⬆️ إذن تحميل للشاحنة (خصم من الرئيسي)</button></div>
    </div>

    <div id="vanActiveZone" style="display:none;gap:10px;border-top:1.5px dashed var(--bdr);padding-top:10px">
      <div class="kpis" id="vanKpis"></div>
      <div style="font-size:.82rem;color:#38bdf8">📦 عهدة البضاعة الحالية على ظهر الشاحنة (لا يمكن بيع أكثر منها):</div>
      <div id="vanStockGrid" style="display:grid;gap:6px"></div>

      <div class="item" style="border-color:#38bdf8">
        <div class="itop"><span>🛒 فاتورة ميدانية / زيارة GPS / مرتجع سوق</span><button type="button" class="ibtn" onclick="captureVanGps()">📍 التقاط GPS الآن</button></div>
        <div class="row3">
          <div><label>التاجر / العميل على الخط</label><select id="vsCust" onchange="loadVanAiSuggest()"><option value="CASH-CUST|تاجر سوق نقدي">👤 تاجر سوق نقدي</option></select></div>
          <div><label>نوع الزيارة</label><select id="vsVisitType" onchange="onVanVisitType()"><option value="sale">💰 فاتورة بيع من الشاحنة</option><option value="no_order">📝 زيارة بدون شراء (Bizom)</option><option value="return_good">↩ مرتجع سليم للشاحنة</option><option value="return_damaged">⚠️ مرتجع تالف (إنذار حوكمة)</option></select></div>
          <div><label>الصنف من حمولة الشاحنة</label><select id="vsSellItem"></select></div>
        </div>
        <div id="vsAiBar" style="display:none;font-size:.76rem;color:#c4b5fd;background:rgba(139,92,246,.16);padding:6px 9px;border-radius:10px"></div>
        <div class="row3" id="vsSaleRow">
          <div><label>الكمية المباعة/المرتجعة</label><input id="vsSellQty" type="number" step="0.001" value="1"></div>
          <div><label>طريقة التحصيل</label><select id="vsPayMethod"><option value="cash">💵 نقدي</option><option value="bank">🏦 بنكك / فوري (تأكيد)</option><option value="credit">📒 آجل (حد الائتمان)</option></select></div>
          <div><label>رقم عملية التحويل (للبنك >= 8 خانات)</label><input id="vsBankRef" dir="ltr" placeholder="اختياري للدفع البنكي"></div>
        </div>
        <div class="row2" id="vsNoOrderRow" style="display:none">
          <div><label>سبب عدم الشراء الإلزامي (حوكمة الخط)</label><input id="vsNoReason" placeholder="مثال: المحل مغلق / لديه مخزون / لم يسدد القديم"></div>
          <div><label>إحداثيات GPS الملتقطة</label><input id="vsGpsTxt" dir="ltr" readonly placeholder="اضغط التقاط GPS"></div>
        </div>
        <button type="button" class="btn b-sky" onclick="submitVanVisit()">✓ اعتماد الحركة الميدانية وترحيل الأستاذ العام</button>
      </div>

      <div class="item" style="border-color:#f59e0b">
        <div class="itop"><span>🔒 التصفية العمياء آخر النهار (Blind EOD Settlement — Ivy + SAP DSD)</span></div>
        <div class="row3">
          <div><label>💵 النقد الفعلي المسلم من المندوب (أعمى)</label><input id="vsEodCash" type="number" step="0.01" placeholder="أدخل النقد المعدود"></div>
          <div><label>🚗 عدّاد المركبة عند العودة</label><input id="vsEodOdo" type="number" step="0.1" placeholder="اختياري"></div>
          <div style="display:flex;align-items:end"><button type="button" class="btn b-gold" onclick="settleVanEod()">🏛️ تصفية الشاحنة وإعادة المتبقي للرئيسي</button></div>
        </div>
        <div id="vsEodRes" style="font-size:.82rem"></div>
      </div>

      <div style="font-size:.82rem;color:var(--mut)">📍 سجل زيارات ومبيعات الرحلة الحالية:</div>
      <div id="vanVisitsList" style="display:grid;gap:6px"></div>
    </div>
  </section>

  <!-- TAB 2: SORTLY VISUAL FOLDERS + AI VELOCITY REORDER + EXCEL EXPORT -->
  <section id="pane-folders" class="card" style="display:none">
    <div class="chdr">
      <span>🗂️ خريطة المجلدات والرفوف المكانية + رادار التنبؤ بالنفاد AI</span>
      <button type="button" class="ibtn" onclick="exportStockCsv()">📥 تصدير الجرد Excel/CSV</button>
    </div>
    <div id="folderCards" class="kpis"></div>
    <input id="qStock" placeholder="🔍 ابحث باسم الصنف أو الباركود أو رقم الرف..." oninput="renderItemsList()">
    <div id="itemsList" style="display:grid;gap:8px"></div>
  </section>

  <!-- TAB 3: PROFESSOR GOVERNANCE - BLIND CYCLE COUNT -->
  <section id="pane-blind" class="card" style="display:none">
    <div class="chdr"><span>🙈 الجرد الأعمى المحكوم (إخفاء الرصيد الدفتري عن العامل لمنع التواطؤ)</span></div>
    <p style="font-size:.8rem;color:var(--mut)">يختار عامل المخزن الصنف ويدخل العدد الفعلي الذي رآه على الرف دون معرفة رصيد النظام؛ ثم يعتمد المدير التسوية بختم رقمي:</p>
    <div class="row3">
      <div><label>الصنف المراد جرده</label><select id="blItem"></select></div>
      <div><label>العدد الفعلي على الرف الآن</label><input id="blCounted" type="number" step="0.001" placeholder="أدخل العدد الفعلي بأمانة"></div>
      <div><label>اسم عامل الجرد</label><input id="blWorker" value="أمين المخزن"></div>
    </div>
    <button type="button" class="btn b-vio" onclick="submitBlindCount()">🔒 إرسال الجرد الأعمى وكشف المطابقة للإدارة</button>
    <div id="blindList" style="display:grid;gap:8px;margin-top:6px"></div>
  </section>

  <!-- TAB 4: ZOHO FEFO EXPIRY RADAR & IN-TRANSIT BRANCH LOCK -->
  <section id="pane-fefo" class="card" style="display:none">
    <div class="chdr"><span>🚚 شحنات بالطريق بين الفروع (لا تدخل رصيد الفرع إلا بمسح الاستلام)</span></div>
    <div id="transitList" style="display:grid;gap:8px"></div>
    <div class="chdr" style="margin-top:8px"><span>⏳ رادار تواريخ الصلاحية (FEFO — يُصرف الأقرب انتهاءً أولاً)</span></div>
    <div id="expiryList" style="display:grid;gap:8px"></div>
  </section>

  <!-- TAB 5: ZOHO COMPOSITE ITEMS / BUNDLE BUILDER -->
  <section id="pane-bundle" class="card" style="display:none">
    <div class="chdr"><span>🧩 تجميع الأصناف المركبة والأطقم (خصم المكونات آلياً وتوليد طقم جاهز للبيع)</span></div>
    <div class="row3">
      <div><label>اسم الطقم / العرض المركب الجديد</label><input id="bdName" placeholder="مثال: طقم سلة رمضان / طقم صيانة كامل"></div>
      <div><label>عدد الأطقم المراد تجميعها</label><input id="bdQty" type="number" value="1"></div>
      <div><label>سعر بيع الطقم الواحد (ج.س)</label><input id="bdPrice" type="number" placeholder="0.00"></div>
    </div>
    <div class="row2">
      <div><label>المكون الأول من المخزن</label><select id="bdC1"></select></div>
      <div><label>الكمية لكل طقم</label><input id="bdQ1" type="number" value="1"></div>
    </div>
    <div class="row2">
      <div><label>المكون الثاني من المخزن</label><select id="bdC2"></select></div>
      <div><label>الكمية لكل طقم</label><input id="bdQ2" type="number" value="1"></div>
    </div>
    <button type="button" class="btn b-sky" onclick="buildCompositeBundle()">⚙️ تجميع الطقم وخصم المكونات وإدراجه في الكاشير</button>
  </section>

  <!-- TAB 6: BOXHERO BARCODE & QR LABEL STUDIO -->
  <section id="pane-labels" class="card" style="display:none">
    <div class="chdr"><span>🏷️ استوديو تصميم وطباعة ملصقات الباركود و QR للأصناف والرفوف</span></div>
    <div class="row3">
      <div><label>اختر الصنف</label><select id="lbItem"></select></div>
      <div><label>عدد الملصقات للطباعة</label><input id="lbCopies" type="number" value="6" min="1" max="60"></div>
      <div style="display:flex;align-items:end"><button type="button" class="btn b-gold" onclick="renderAndPrintLabels()">🖨️ معاينة وطباعة الملصقات</button></div>
    </div>
    <div id="lblPreview" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:10px"></div>
  </section>

  <!-- LIVE AUDIT LOG OF RECENT MOVEMENTS -->
  <section class="card">
    <div class="chdr"><span>📜 السجل الرقابي لأحدث حركات «مخزني»</span></div>
    <div id="movStream" style="display:grid;gap:7px"></div>
  </section>
</main>

<div id="lblPrintArea" style="display:none"></div>

<script>
const TID = <?php echo (int)$activeTid; ?>;
const LS_MK_OFF = 'tenant_' + TID + '_makhzani_off_q';
let ITEMS = [], FX = 2600, CUR = 'SDG', FILTER_FOLDER = '';

function fmt(n) { return Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }); }
function dispMoney(sdg) { return CUR === 'USD' ? ('$' + fmt(sdg / FX)) : (fmt(sdg) + ' ج.س'); }
function toggleMode() {
  const n = document.documentElement.getAttribute('data-mode') === 'light' ? 'dark' : 'light';
  document.documentElement.setAttribute('data-mode', n);
  localStorage.setItem('magaies_takeed_mode', n);
}
function toggleCur() { CUR = (CUR === 'SDG') ? 'USD' : 'SDG'; loadMakhzani(); }
function showTab(t) {
  ['move','van','folders','blind','fefo','bundle','labels'].forEach(k => {
    const el = document.getElementById('pane-' + k), tb = document.getElementById('tb-' + k);
    if (el) el.style.display = (k === t) ? 'grid' : 'none';
    if (tb) tb.classList.toggle('on', k === t);
  });
  if (t === 'van') loadVanSales();
}
function onMoveTypeChange() {
  document.getElementById('whToWrap').style.display = (document.getElementById('mvType').value === 'transfer_transit') ? 'block' : 'none';
}
function scanSelect(code) {
  const s = String(code || '').trim();
  const it = ITEMS.find(x => String(x.barcode) === s || x.name === s);
  if (it) { document.getElementById('mvItem').value = it.db_id; syncUnits(); document.getElementById('mvScan').value = ''; }
}
function syncUnits() {
  const id = parseInt(document.getElementById('mvItem').value || '0', 10);
  const it = ITEMS.find(x => x.db_id === id);
  if (!it) return;
  document.getElementById('mvBin').value = it.bin_folder || 'المستودع الرئيسي / قاعة 1 / رف A';
  if (it.cost > 0) document.getElementById('mvCost').value = it.cost;
  document.getElementById('mvUnit').innerHTML = (it.units || []).map(u => `<option value="${u.name}|${u.factor||1}">${u.name} (معامل ${u.factor||1})</option>`).join('');
}

async function loadMakhzani() {
  try {
    const r = await fetch('api/makhzani_engine.php?action=bootstrap');
    const j = await r.json();
    if (!j.success) return;
    ITEMS = j.items || []; FX = j.fx_rate || 2600;
    const k = j.kpis || {};
    document.getElementById('kItems').textContent = k.items_count || 0;
    document.getElementById('kVal').textContent = dispMoney(k.valuation_sdg || 0);
    document.getElementById('kLow').textContent = k.low_stock_count || 0;
    document.getElementById('kTransit').textContent = k.in_transit_count || 0;
    document.getElementById('kExp').textContent = k.expiring_count || 0;

    const opts = ITEMS.map(x => `<option value="${x.db_id}">${x.name} (${x.barcode})</option>`).join('');
    const optsWithStock = ITEMS.map(x => `<option value="${x.db_id}">${x.name} — الرصيد: ${x.stock} ${x.unit}</option>`).join('');
    ['mvItem','lbItem','bdC1','bdC2','vsLoadItem'].forEach(id => { const el = document.getElementById(id); if (el) el.innerHTML = optsWithStock; });
    // Blind count intentionally hides book stock!
    document.getElementById('blItem').innerHTML = opts;
    syncUnits();

    document.getElementById('folderCards').innerHTML = `<div class="kbox" style="cursor:pointer;border-color:${!FILTER_FOLDER?'#10b981':'var(--bdr)'}" onclick="FILTER_FOLDER='';renderItemsList()"><div class="kl">🌐 كل الرفوف والمجلدات</div><div class="kv">${ITEMS.length} صنف</div></div>` + (j.visual_folders || []).map(f => `<div class="kbox" style="cursor:pointer;border-color:${FILTER_FOLDER===f.folder?'#10b981':'var(--bdr)'}" onclick='FILTER_FOLDER=${JSON.stringify(f.folder)};renderItemsList()'><div class="kl">📁 ${f.folder}</div><div class="kv">${f.items_count} صنف (${fmt(f.total_qty)})</div></div>`).join('');
    renderItemsList();

    document.getElementById('blindList').innerHTML = (j.blind_audits || []).map(b => `<div class="item"><div class="itop"><span>🙈 ${b.item_name} (${b.warehouse_name})</span><span class="pill ${b.status==='approved_adjusted'?'p-ok':'p-warn'}">${b.status==='approved_adjusted'?'تمت التسوية':'بانتظار اعتماد المدير'}</span></div><div class="imeta"><span>الدفتري: <b>${b.book_qty}</b></span><span>المعدود أعمى: <b>${b.blind_counted_qty}</b></span><span>الفرق: <b style="color:${b.variance_qty<0?'var(--err)':'var(--ok)'}">${b.variance_qty}</b></span><span>ختم: ${b.seal_hash}</span></div>${b.status==='pending_approval'?`<button class="btn b-ok" style="padding:7px;font-size:.8rem" onclick="approveBlind(${b.id})">✓ اعتماد المدير وترحيل فرق الجرد</button>`:''}</div>`).join('') || '<div style="color:var(--mut);font-size:.8rem">لا توجد جلسات جرد أعمى مسجلة بعد.</div>';

    document.getElementById('transitList').innerHTML = (j.in_transit || []).map(t => `<div class="item"><div class="itop"><span>🚚 ${t.item_name} — كمية: <b>${Math.abs(t.qty_delta)} ${t.unit_name}</b></span><button class="ibtn" style="border-color:#10b981;color:#10b981" onclick="receiveTransit(${t.id})">✓ تأكيد استلام الفرع</button></div><div class="imeta"><span>من: ${t.warehouse_from}</span><span>إلى: <b>${t.warehouse_to}</b></span></div></div>`).join('') || '<div style="color:var(--mut);font-size:.8rem">لا توجد شحنات معلقة في الطريق حالياً.</div>';

    document.getElementById('expiryList').innerHTML = (j.expiry_fefo || []).map(e => `<div class="item"><div class="itop"><span>⏳ ${e.item_name} (تشغيلة ${e.batch_no || '-'})</span><span class="pill p-warn">ينتهي: ${e.expiry_date}</span></div><div class="imeta"><span>المتبقي: <b>${e.rem_qty}</b></span><span>الرف: ${e.bin_folder || '-'}</span></div></div>`).join('') || '<div style="color:var(--mut);font-size:.8rem">لا توجد تشغيلات مقيدة بتاريخ صلاحية حالياً.</div>';

    document.getElementById('movStream').innerHTML = (j.movements || []).slice(0, 20).map(m => `<div class="item"><div class="itop"><span>${m.qty_delta >= 0 ? '🟢 +' : '🔴 '}${m.qty_delta} ${m.unit_name} — <b>${m.item_name}</b></span><span style="font-family:monospace;font-size:.78rem">${String(m.created_at||'').slice(0,16)}</span></div><div class="imeta"><span>نوع: ${m.move_type}</span><span>موقع: ${m.bin_folder || m.warehouse_from}</span>${m.landed_extra_sdg>0?`<span>ترحيل/استيراد موزع: ${fmt(m.landed_extra_sdg)}</span>`:''}</div></div>`).join('') || '<div style="color:var(--mut);font-size:.8rem">لا توجد حركات مسجلة بعد.</div>';
  } catch (e) {}
}

function renderItemsList() {
  const q = (document.getElementById('qStock')?.value || '').trim().toLowerCase();
  const arr = ITEMS.filter(x => (!FILTER_FOLDER || x.bin_folder === FILTER_FOLDER) && (!q || x.name.toLowerCase().includes(q) || String(x.barcode).toLowerCase().includes(q) || String(x.bin_folder).toLowerCase().includes(q)));
  document.getElementById('itemsList').innerHTML = arr.map(x => `<div class="item">
    <div class="itop"><span>📦 <b>${x.name}</b> <small style="color:var(--mut)">(${x.barcode})</small></span><span class="pill ${x.needs_reorder?'p-err':'p-ok'}">${x.needs_reorder?'🚨 أعد الطلب فوراً':'رصيد آمن'}: ${x.stock} ${x.unit}</span></div>
    <div class="imeta"><span>📁 ${x.bin_folder}</span><span>التكلفة: ${dispMoney(x.cost)}</span><span>البيع: ${dispMoney(x.price)}</span><span>🤖 توقع الكفاية AI: ~${x.days_left} يوم</span></div>
  </div>`).join('') || '<div style="color:var(--mut);text-align:center;padding:12px">لا توجد أصناف مطابقة.</div>';
}

async function submitMovement() {
  const uParts = (document.getElementById('mvUnit').value || 'قطعة|1').split('|');
  const payload = {
    action: 'record_movement',
    move_type: document.getElementById('mvType').value,
    item_db_id: document.getElementById('mvItem').value,
    qty: document.getElementById('mvQty').value,
    unit_name: uParts[0],
    factor: parseFloat(uParts[1] || '1'),
    bin_folder: document.getElementById('mvBin').value.trim(),
    warehouse_from: document.getElementById('mvWhFrom').value.trim(),
    warehouse_to: document.getElementById('mvWhTo').value.trim(),
    batch_no: document.getElementById('mvBatch').value.trim(),
    expiry_date: document.getElementById('mvExpiry').value,
    unit_cost_sdg: document.getElementById('mvCost').value,
    landed_extra_sdg: document.getElementById('mvLanded').value,
    serial_numbers: document.getElementById('mvSerials').value.trim(),
    notes: document.getElementById('mvNotes').value.trim()
  };
  if (!navigator.onLine) {
    const q = JSON.parse(localStorage.getItem(LS_MK_OFF) || '[]');
    q.push(payload); localStorage.setItem(LS_MK_OFF, JSON.stringify(q));
    document.getElementById('offBadge').textContent = 'أوفلاين (' + q.length + ')';
    document.getElementById('mvMsg').textContent = '📡 حُفظت الحركة أوفلاين وستُزامن فور عودة الشبكة.';
    return;
  }
  const r = await fetch('api/makhzani_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
  const j = await r.json();
  document.getElementById('mvMsg').textContent = j.success ? ('✅ تم تحديث [' + j.item_name + '] — الرصيد الجديد: ' + j.new_qty + (j.landed_unit_cost > 0 ? ' • التكلفة الواصلة للوحدة: ' + fmt(j.landed_unit_cost) : '')) : ('❌ ' + (j.error || 'خطأ'));
  if (j.success) loadMakhzani();
}

async function receiveTransit(id) {
  await fetch('api/makhzani_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'receive_transit', id }) });
  loadMakhzani();
}
async function submitBlindCount() {
  const r = await fetch('api/makhzani_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'submit_blind_count', item_db_id: document.getElementById('blItem').value, counted_qty: document.getElementById('blCounted').value, counted_by: document.getElementById('blWorker').value }) });
  const j = await r.json();
  if (j.success) { document.getElementById('blCounted').value = ''; loadMakhzani(); }
}
async function approveBlind(id) {
  await fetch('api/makhzani_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'approve_blind_audit', id }) });
  loadMakhzani();
}
async function buildCompositeBundle() {
  const i1 = ITEMS.find(x => x.db_id == document.getElementById('bdC1').value) || {};
  const i2 = ITEMS.find(x => x.db_id == document.getElementById('bdC2').value) || {};
  const r = await fetch('api/makhzani_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'build_bundle', bundle_name: document.getElementById('bdName').value, bundle_qty: document.getElementById('bdQty').value, bundle_price: document.getElementById('bdPrice').value, components: [{ db_id: i1.db_id, qty: document.getElementById('bdQ1').value, cost: i1.cost || 0 }, { db_id: i2.db_id, qty: document.getElementById('bdQ2').value, cost: i2.cost || 0 }] }) });
  const j = await r.json();
  if (j.success) { document.getElementById('bdName').value = ''; loadMakhzani(); alert('✅ تم تجميع الطقم المركب وخصم المكونات وإدراجه جاهزاً في الكاشير!'); }
}
function renderAndPrintLabels() {
  const it = ITEMS.find(x => x.db_id == document.getElementById('lbItem').value);
  if (!it) return;
  const n = Math.min(60, Math.max(1, parseInt(document.getElementById('lbCopies').value || '6', 10)));
  const qr = 'https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=' + encodeURIComponent(it.barcode);
  const cardHtml = `<div style="border:2px dashed #334155;border-radius:10px;padding:8px;text-align:center;background:#fff;color:#000"><div style="font-size:12px;font-weight:900">${it.name}</div><img src="${qr}" style="width:90px;height:90px;margin:4px auto;display:block"><div style="font-family:monospace;font-size:12px">${it.barcode}</div><div style="font-size:13px;font-weight:900">${fmt(it.price)} ج.س</div></div>`;
  const all = Array(n).fill(cardHtml).join('');
  document.getElementById('lblPreview').innerHTML = all;
  document.getElementById('lblPrintArea').innerHTML = all;
  setTimeout(() => window.print(), 350);
}
function exportStockCsv() {
  if (!ITEMS.length) return;
  const rows = [['الاسم','الباركود','المجلد/الرف','الرصيد','الوحدة','التكلفة','سعر البيع']].concat(ITEMS.map(x => [x.name, x.barcode, x.bin_folder, x.stock, x.unit, x.cost, x.price]));
  const csv = '\uFEFF' + rows.map(r => r.map(v => '"' + String(v ?? '').replace(/"/g, '""') + '"').join(',')).join('\n');
  const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' })); a.download = 'makhzani_inventory.csv'; a.click();
}

document.documentElement.setAttribute('data-mode', localStorage.getItem('magaies_takeed_mode') || 'dark');
window.addEventListener('online', async () => {
  const q = JSON.parse(localStorage.getItem(LS_MK_OFF) || '[]');
  for (const p of q) { try { await fetch('api/makhzani_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(p) }); } catch (e) {} }
  localStorage.removeItem(LS_MK_OFF);
  document.getElementById('offBadge').textContent = 'متصل 0ms';
  loadMakhzani();
});
loadMakhzani();
let VAN_TRIP = null, VAN_GPS = { lat: null, lng: null };
try { const _ut = new URLSearchParams(location.search).get('tab'); if (_ut === 'van' || _ut === 'vansales') setTimeout(() => showTab('van'), 220); } catch(e) {}
function onVanVisitType() {
  const v = document.getElementById('vsVisitType').value;
  document.getElementById('vsSaleRow').style.display = (v === 'no_order') ? 'none' : 'grid';
  document.getElementById('vsNoOrderRow').style.display = (v === 'no_order') ? 'grid' : 'none';
}
function captureVanGps() {
  if (!navigator.geolocation) { alert('المتصفح لا يدعم GPS'); return; }
  navigator.geolocation.getCurrentPosition(p => {
    VAN_GPS = { lat: p.coords.latitude, lng: p.coords.longitude };
    const el = document.getElementById('vsGpsTxt'); if (el) el.value = VAN_GPS.lat.toFixed(5) + ', ' + VAN_GPS.lng.toFixed(5);
    alert('📍 تم تثبيت موقع الزيارة GPS بدقة!');
  }, () => alert('يرجى السماح بصلاحية الموقع GPS'));
}
async function loadVanSales() {
  try {
    const r = await fetch('api/vansales_engine.php?action=bootstrap');
    const j = await r.json();
    if (!j.success) return;
    VAN_TRIP = j.active_trip;
    const sc = document.getElementById('vsCust');
    if (sc) sc.innerHTML = '<option value="CASH-CUST|تاجر سوق نقدي">👤 تاجر سوق نقدي</option>' + (j.customers || []).map(c => `<option value="${c.id}|${c.name}">${c.name} (رصيد: ${fmt(c.balance)})</option>`).join('');
    const az = document.getElementById('vanActiveZone'), bd = document.getElementById('vanTripBadge');
    if (!VAN_TRIP) { az.style.display = 'none'; bd.textContent = 'لا توجد رحلة نشطة — ابدأ بإذن التحميل'; return; }
    az.style.display = 'grid';
    bd.textContent = '🟢 رحلة نشطة: ' + VAN_TRIP.trip_no + ' (' + VAN_TRIP.van_code + ')';
    document.getElementById('vanKpis').innerHTML = `<div class="kbox"><div class="kl">💵 نقد محصّل</div><div class="kv" style="color:var(--ok)">${dispMoney(VAN_TRIP.cash_collected)}</div></div><div class="kbox"><div class="kl">🏦 بنكك/تحويل</div><div class="kv" style="color:#38bdf8">${dispMoney(VAN_TRIP.bank_collected)}</div></div><div class="kbox"><div class="kl">📒 آجل</div><div class="kv" style="color:var(--gold)">${dispMoney(VAN_TRIP.credit_sold)}</div></div><div class="kbox"><div class="kl">↩ مرتجع</div><div class="kv" style="color:var(--err)">${dispMoney(VAN_TRIP.returns_val)}</div></div>`;
    const vs = j.van_stock || [];
    document.getElementById('vsSellItem').innerHTML = vs.map(x => `<option value="${x.item_db_id}">${x.item_name} — متبقي بالشاحنة: ${x.remaining_qty} ${x.unit_name} (${fmt(x.unit_price)})</option>`).join('');
    document.getElementById('vanStockGrid').innerHTML = vs.map(x => `<div class="item"><div class="itop"><b>📦 ${x.item_name}</b><span class="pill ${x.remaining_qty>0?'p-ok':'p-warn'}">متبقي: ${x.remaining_qty} ${x.unit_name}</span></div><div class="imeta"><span>محمّل: ${x.loaded_qty}</span><span>مباع: ${x.sold_qty}</span><span>مرتجع سليم: ${x.returned_good_qty}</span><span>تالف: ${x.returned_damaged_qty}</span></div></div>`).join('');
    document.getElementById('vanVisitsList').innerHTML = (j.visits || []).map(v => `<div class="item"><div class="itop"><span>${v.visit_type==='sale'?'💰':(v.visit_type==='no_order'?'📝':'↩')} <b>${v.customer_name}</b> ${v.invoice_no?'#'+v.invoice_no:''}</span><b>${v.amount_sdg>0?dispMoney(v.amount_sdg):(v.no_order_reason||'')}</b></div><div class="imeta"><span>${v.pay_method||v.visit_type}</span>${v.gps_lat?`<span>📍 ${Number(v.gps_lat).toFixed(4)},${Number(v.gps_lng).toFixed(4)}</span>`:''}<span>🕒 ${String(v.created_at||'').slice(11,16)}</span></div></div>`).join('') || '<div style="color:var(--mut);font-size:.8rem">لم تسجل زيارات في هذه الرحلة بعد.</div>';
  } catch (e) {}
}
async function loadVanAiSuggest() {
  const cid = (document.getElementById('vsCust').value || '').split('|')[0];
  const bar = document.getElementById('vsAiBar');
  if (!cid || cid === 'CASH-CUST') { bar.style.display = 'none'; return; }
  const r = await fetch('api/vansales_engine.php?action=van_ai_suggest&customer_id=' + encodeURIComponent(cid));
  const j = await r.json();
  if (j.success && (j.suggestions || []).length) {
    bar.style.display = 'block';
    bar.innerHTML = '🤖 <b>اقتراح الذكاء الاصطناعي لهذا التاجر (BeatRoute):</b> ' + j.suggestions.map(s => `${s.name} (≈ ${s.suggested_qty})`).join(' • ');
  } else bar.style.display = 'none';
}
async function vanLoadOut() {
  const r = await fetch('api/vansales_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'van_load_out', trip_id: VAN_TRIP ? VAN_TRIP.id : 0, van_code: document.getElementById('vsVanCode').value, rep_name: document.getElementById('vsRepName').value, route_name: document.getElementById('vsRoute').value, items: [{ item_db_id: document.getElementById('vsLoadItem').value, qty: document.getElementById('vsLoadQty').value }] }) });
  const j = await r.json();
  if (j.success) { alert('✅ تم تحميل البضاعة لعهدة الشاحنة بختم #' + (j.governance_seal || 'OFFLINE')); loadMakhzani(); loadVanSales(); } else alert(j.error || 'خطأ');
}
async function submitVanVisit() {
  if (!VAN_TRIP) return;
  const cP = (document.getElementById('vsCust').value || 'CASH-CUST|تاجر سوق').split('|');
  const vt = document.getElementById('vsVisitType').value;
  const payload = { action: 'van_visit_action', trip_id: VAN_TRIP.id, visit_type: vt, customer_id: cP[0], customer_name: cP[1] || 'تاجر سوق', gps_lat: VAN_GPS.lat, gps_lng: VAN_GPS.lng, no_order_reason: document.getElementById('vsNoReason').value, item_db_id: document.getElementById('vsSellItem').value, qty: document.getElementById('vsSellQty').value, pay_method: document.getElementById('vsPayMethod').value, bank_ref: document.getElementById('vsBankRef').value.trim(), items: [{ item_db_id: document.getElementById('vsSellItem').value, qty: document.getElementById('vsSellQty').value }] };
  const r = await fetch('api/vansales_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
  const j = await r.json();
  if (j.success) { document.getElementById('vsBankRef').value = ''; alert('✅ تم التوثيق بنجاح' + (j.invoice_no ? (' فاتورة #' + j.invoice_no + ' بقيمة ' + fmt(j.grand_sdg) + ' ج.س') : '') + ' | ختم #' + (j.governance_seal || 'OFF')); loadVanSales(); } else alert(j.error || 'خطأ');
}
async function settleVanEod() {
  if (!VAN_TRIP || !confirm('إغلاق الرحلة وتصفية عهدة الشاحنة وإعادة المتبقي للمخزن الرئيسي؟')) return;
  const r = await fetch('api/vansales_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'van_blind_settle', trip_id: VAN_TRIP.id, counted_cash: document.getElementById('vsEodCash').value, closing_odometer: document.getElementById('vsEodOdo').value }) });
  const j = await r.json();
  if (j.success) {
    document.getElementById('vsEodRes').innerHTML = `✅ تمت تصفية الشاحنة بختم <b>#${j.seal_hash}</b> • نقد متوقع: ${fmt(j.expected_cash)} / مستلم: ${fmt(j.counted_cash)} • الفارق: <b style="color:${j.cash_variance<0?'var(--err)':'var(--ok)'}">${fmt(j.cash_variance)} ج.س</b>`;
    loadMakhzani(); loadVanSales();
  } else alert(j.error || 'خطأ');
}
</script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_12_31_v213" defer></script>
<script src="js/atomic-worldclass-addons.js?v=2027_v201" defer></script>
</body>
</html>
