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
<title>مخزني — منظومة المستودعات وسلاسل الإمداد الذكية | السيطرة ERP</title>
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
      <div style="font-size:1.05rem">مخزني — المستودعات وسلاسل الإمداد الذكية</div>
      <div style="font-size:.71rem;color:var(--mut)">0ms أوفلاين • خريطة الرفوف • صلاحيات FEFO وسيريال • استلام أوامر شراء • جرد أعمى • باركود</div>
    </div>
  </div>
  <div style="display:flex;gap:5px;flex-wrap:wrap">
    <button type="button" class="ibtn" onclick="toggleCur()">ج.س ⇄ $</button>
    <a class="ibtn" href="mobile-cashier.php" style="border-color:#10b981;color:#34d399">🛒 كاشير</a>
    <a class="ibtn" href="mobile-takeed.php" style="border-color:#f59e0b;color:#fbbf24">✓ تأكيد</a>
    <a class="ibtn" href="magaiees_unified_dashboard.php?force_desktop=1">💻 اللابتوب</a>
    <a class="ibtn" href="mobile-dashboard.php">📱 الجوال</a>
    <button type="button" class="ibtn" onclick="toggleMode()">🌓</button>
  </div>
</header>

<nav class="nav6">
  <button type="button" class="ntab on" id="tb-move" onclick="showTab('move')">⚡ حركة سريعة واستلام PO + تكلفة الاستيراد</button>
  <button type="button" class="ntab" id="tb-folders" onclick="showTab('folders')">🗂️ خريطة الرفوف والأصناف والتنبؤ AI</button>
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
  ['move','folders','blind','fefo','bundle','labels'].forEach(k => {
    document.getElementById('pane-' + k).style.display = (k === t) ? 'grid' : 'none';
    document.getElementById('tb-' + k).classList.toggle('on', k === t);
  });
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
    ['mvItem','lbItem','bdC1','bdC2'].forEach(id => { document.getElementById(id).innerHTML = optsWithStock; });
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
</script>
<script src="js/mobile-14-constitution.js?v=2027_v14"></script>
</body>
</html>
