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
<title>الدرع الذكي للمشتريات — رادار ومقارنة أسعار الموردين | السيطرة ERP</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
:root{--bg:#020617;--card:#0f172a;--card2:#17253d;--inp:#090f1f;--bdr:#334155;--txt:#ffffff;--mut:#94a3b8;--ok:#10b981;--gold:#f59e0b;--err:#ef4444;--sky:#0284c7;--vio:#8b5cf6;--bw:2px}
html[data-mode="light"]{--bg:#F1F5F9;--card:#FFFFFF;--card2:#E2E8F0;--inp:#FFFFFF;--bdr:#0f172a;--txt:#090400;--mut:#334155;--ok:#047857;--gold:#b45309;--err:#be123c;--sky:#0369a1;--vio:#6d28d9;--bw:2.4px}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif;-webkit-tap-highlight-color:transparent}
body{background:var(--bg);color:var(--txt);min-height:100dvh;font-weight:900;padding-bottom:84px}
.hdr{position:sticky;top:0;z-index:50;background:var(--card);border-bottom:var(--bw) solid var(--bdr);padding:9px 14px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:8px}
.gem{width:38px;height:38px;border-radius:11px;background:linear-gradient(135deg,#f59e0b,#059669);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;box-shadow:0 0 14px rgba(245,158,11,.45)}
.ibtn{border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:6px 10px;font-size:.79rem;font-weight:900;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
.nav6{display:flex;gap:6px;overflow-x:auto;padding:8px 12px;background:var(--card2);border-bottom:var(--bw) solid var(--bdr);scrollbar-width:none}
.nav6::-webkit-scrollbar{display:none}
.ntab{border:var(--bw) solid var(--bdr);background:var(--card);color:var(--txt);border-radius:12px;padding:7px 12px;font-size:.8rem;font-weight:900;cursor:pointer;white-space:nowrap}
.ntab.on{background:linear-gradient(135deg,#d97706,#059669);color:#fff;border-color:#fde68a}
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
.b-gold{background:linear-gradient(135deg,#f59e0b,#b45309);color:#fff}
.b-err{background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff}
.b-vio{background:linear-gradient(135deg,#7c3aed,#5b21b6);color:#fff}
.pill{padding:3px 9px;border-radius:999px;font-size:.72rem;border:1.5px solid currentColor;white-space:nowrap;display:inline-flex;align-items:center;gap:3px}
.p-ok{color:#10b981;background:rgba(16,185,129,.12)}.p-err{color:#ef4444;background:rgba(239,68,68,.12)}.p-warn{color:#f59e0b;background:rgba(245,158,11,.12)}.p-sky{color:#38bdf8;background:rgba(56,189,248,.12)}
.tbl-wrap{overflow-x:auto;border:1.5px solid var(--bdr);border-radius:13px}
table{width:100%;border-collapse:collapse;font-size:.82rem}
th,td{padding:8px 9px;border-bottom:1px solid var(--bdr);text-align:right}
th{background:var(--card2);color:var(--mut);font-size:.76rem}
.cell-win{background:rgba(16,185,129,.22)!important;border:2px solid #10b981!important;color:#34d399;font-weight:900}
html[data-mode="light"] .cell-win{color:#065f46;background:rgba(16,185,129,.18)!important}
.cell-spike{background:rgba(239,68,68,.16);color:#f87171}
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
      <div style="font-size:1.03rem">الدرع الذكي للمشتريات — رادار ومقارنة أسعار الموردين</div>
      <div style="font-size:.7rem;color:var(--mut)">مصفوفة عروض الأسعار RFQ • تكلفة الوصول Should-Cost • المطابقة الثلاثية 3-Way Match • كشف التواطؤ Coupa • تقييم الموردين</div>
    </div>
  </div>
  <div style="display:flex;gap:5px;flex-wrap:wrap">
    <button type="button" class="ibtn" id="curBtn" onclick="toggleCur()">ج.س ⇄ $</button>
    <a class="ibtn" href="mobile-makhzani.php" style="border-color:#8b5cf6;color:#a78bfa">📦 مخزني والمندوب</a>
    <a class="ibtn" href="mobile-pricing.php" style="border-color:#0ea5e9;color:#38bdf8">⚡ التسعير الذكي</a>
    <a class="ibtn" href="purchase.php" style="border-color:#10b981;color:#34d399">🧾 فاتورة شراء كاملة</a>
    <a class="ibtn" href="mobile-governance-center.php" style="border-color:#f59e0b;color:#fbbf24">🛡️ الحوكمة</a>
    <a class="ibtn" href="mobile-dashboard.php">📱 الجوال</a>
    <button type="button" class="ibtn" onclick="toggleMode()">🌓</button>
  </div>
</header>

<nav class="nav6">
  <button type="button" class="ntab on" id="tb-rfq" onclick="showTab('rfq')">⚖️ مصفوفة مقارنة الموردين (RFQ)</button>
  <button type="button" class="ntab" id="tb-radar" onclick="showTab('radar')">📡 رادار الأسعار و Should-Cost</button>
  <button type="button" class="ntab" id="tb-match" onclick="showTab('match')">🛡️ المطابقة الثلاثية والاعتماد</button>
  <button type="button" class="ntab" id="tb-auto" onclick="showTab('auto')">⚡ نواقص مخزني ← RFQ فوري</button>
  <button type="button" class="ntab" id="tb-score" onclick="showTab('score')">🏆 بطاقة تقييم الموردين</button>
  <button type="button" class="ntab" id="tb-pos" onclick="showTab('pos')">📋 أوامر الشراء وإنذارات Coupa</button>
</nav>

<main class="wrap">
  <section class="kpis">
    <div class="kbox" style="border-color:#f59e0b"><div class="kl">⚖️ مناقصات RFQ مفتوحة</div><div class="kv" id="kRfqs">0</div></div>
    <div class="kbox" style="border-color:#38bdf8"><div class="kl">✍️ أوامر بانتظار الاعتماد</div><div class="kv" id="kPend" style="color:var(--sky)">0</div></div>
    <div class="kbox" style="border-color:#ef4444"><div class="kl">🛑 حظر مطابقة ثلاثية</div><div class="kv" id="kBlk" style="color:var(--err)">0</div></div>
    <div class="kbox" style="border-color:#8b5cf6"><div class="kl">⚡ نواقص مخزني للطلب</div><div class="kv" id="kShort" style="color:var(--vio)">0</div></div>
    <div class="kbox" style="border-color:#10b981"><div class="kl">💎 إجمالي أوامر الشراء</div><div class="kv" id="kTot" style="color:var(--ok)">0</div></div>
  </section>

  <!-- TAB 1: ODOO + JAGGAER + SAP ARIBA RFQ BID MATRIX -->
  <section id="pane-rfq" class="lst">
    <div class="card">
      <div class="chdr">
        <span>➕ فتح طلب عرض سعر جديد للموردين (SAP Ariba + Odoo Alternative RFQs)</span>
        <button type="button" class="ibtn" style="border-color:#10b981;color:#34d399" onclick="addRfqDraftRow()">➕ صنف آخر</button>
      </div>
      <div class="row3">
        <div><label>عنوان المناقصة / الطلب</label><input id="rfqTitle" placeholder="مثال: توريد أصناف الأسبوع — مخزن السوق"></div>
        <div><label>عملة الطلب</label><select id="rfqCur"><option value="SDG">جنيه سوداني (SDG)</option><option value="USD">دولار أمريكي (USD)</option></select></div>
        <div><label>أوزان المفاضلة الذكية (JAGGAER)</label><input id="rfqWeights" value="50 سعر | 20 آجل | 20 توريد | 10 جودة" readonly style="opacity:.85"></div>
      </div>
      <div id="rfqDraftLines" class="lst"></div>
      <div class="row2">
        <button type="button" class="btn b-gold" onclick="createRfq(false)">📋 فتح المناقصة وتوليد رسالة الواتساب للموردين</button>
        <button type="button" class="btn b-vio" onclick="createRfq(true)">⚡ فتح مناقصة فورية لكل نواقص «مخزني»</button>
      </div>
      <div id="rfqWaBox" class="lrow hide" style="border-color:#10b981"></div>
    </div>

    <div class="card">
      <div class="chdr">
        <span>⚖️ مصفوفة المقارنة الحية الملونة (الأخضر = أرخص سعر واصل للصنف + تقييم JAGGAER الموزون)</span>
        <select id="activeRfqSel" onchange="renderActiveMatrix()" style="width:auto;min-width:220px"></select>
      </div>
      <div id="matrixArea"></div>
      <div id="bidEntryBox" class="card" style="background:var(--card2);border-style:dashed">
        <div class="chdr"><span>📥 إدخال عرض سعر مورد للمناقصة المختارة (مع تكلفة الوصول GEP Landed Cost)</span></div>
        <div class="row4">
          <div><label>المورد</label><select id="bidSupSel"></select></div>
          <div><label>عملة العرض</label><select id="bidCur"><option value="SDG">SDG</option><option value="USD">USD</option></select></div>
          <div><label>تكلفة الشحن/الترحيل (ج.س)</label><input id="bidFreight" type="number" min="0" value="0"></div>
          <div><label>الجمارك والرسوم (ج.س)</label><input id="bidCustoms" type="number" min="0" value="0"></div>
        </div>
        <div class="row3">
          <div><label>مدة السداد الآجل (أيام)</label><input id="bidCredit" type="number" min="0" value="0"></div>
          <div><label>سرعة التوريد (أيام)</label><input id="bidDeliv" type="number" min="1" value="2"></div>
          <div><label>تقييم الجودة/التغليف (10-100)</label><input id="bidQual" type="number" min="10" max="100" value="90"></div>
        </div>
        <div id="bidLinePrices" class="row2"></div>
        <button type="button" class="btn b-ok" onclick="submitSupplierBid()">💾 تسجيل عرض المورد وحساب المصفوفة الذكية</button>
      </div>
    </div>
  </section>

  <!-- TAB 2: GEP SMART SHOULD-COST + HISTORICAL PRICE RADAR -->
  <section id="pane-radar" class="lst hide">
    <div class="card">
      <div class="chdr"><span>📡 رادار تاريخ أسعار الموردين التلقائي (من واقع فواتير المشتريات والأوامر)</span></div>
      <div class="row2">
        <div><label>اختر الصنف لفحص تاريخه الشرائي</label><select id="radarItemSel" onchange="runPriceRadar()"></select></div>
        <div style="display:flex;align-items:flex-end"><button type="button" class="btn b-sky" onclick="runPriceRadar()">🔍 تشغيل الرادار الآن</button></div>
      </div>
      <div id="radarResult"></div>
    </div>
    <div class="card">
      <div class="chdr"><span>🧮 حاسبة التكلفة العادلة وتكلفة الوصول (GEP SMART Should-Cost & Landed Cost)</span><span class="pill p-sky" id="scRatePill">سعر الصرف: 2500</span></div>
      <div class="row4">
        <div><label>سعر المصنع/المورد للوحدة</label><input id="scBase" type="number" value="0" oninput="calcShouldCost()"></div>
        <div><label>العملة</label><select id="scCur" onchange="calcShouldCost()"><option value="USD">دولار ($)</option><option value="SDG">جنيه (ج.س)</option></select></div>
        <div><label>الكمية الإجمالية</label><input id="scQty" type="number" min="1" value="100" oninput="calcShouldCost()"></div>
        <div><label>الشحن + الجمارك + العمالة (ج.س)</label><input id="scExtra" type="number" value="0" oninput="calcShouldCost()"></div>
      </div>
      <div class="row3" id="scOutput">
        <div class="kbox"><div class="kl">التكلفة الواصلة للوحدة (ج.س)</div><div class="kv" id="scUnitSdg" style="color:var(--ok)">0</div></div>
        <div class="kbox"><div class="kl">التكلفة الواصلة للوحدة ($)</div><div class="kv" id="scUnitUsd" style="color:var(--sky)">0</div></div>
        <div class="kbox"><div class="kl">إجمالي الشحنة الواصل (ج.س)</div><div class="kv" id="scTotSdg" style="color:var(--gold)">0</div></div>
      </div>
    </div>
  </section>

  <!-- TAB 3: PRECORO 3-WAY MATCH + ZIP/PROCURIFY MOBILE APPROVAL -->
  <section id="pane-match" class="lst hide">
    <div class="card">
      <div class="chdr">
        <span>🛡️ المطابقة الثلاثية الذرية (PO ⇄ استلام مخزني GRN ⇄ فاتورة المورد) — Precoro + SAP Ariba</span>
        <span class="pill p-err">حظر تلقائي عند زيادة السعر > 1% أو زيادة الفاتورة عن المستلم</span>
      </div>
      <div class="row3">
        <div><label>اختر أمر الشراء (PO)</label><select id="mPoSel" onchange="onMatchPoSelect()"></select></div>
        <div><label>رقم فاتورة المورد</label><input id="mInvNo" placeholder="مثال: INV-SUP-902"></div>
        <div><label>قيمة فاتورة المورد الفعلية (ج.س)</label><input id="mInvAmt" type="number" min="0" value="0"></div>
      </div>
      <div class="row4">
        <div><label>الكمية المستلمة فعلياً (GRN)</label><input id="mGrnQty" type="number" min="0" step="0.01" value="0"></div>
        <div><label>الكمية التالفة/المرفوضة</label><input id="mDmgQty" type="number" min="0" step="0.01" value="0"></div>
        <div><label>الالتزام بموعد التوريد</label><select id="mOnTime"><option value="1">✅ في الموعد (OTIF)</option><option value="0">⏰ متأخر عن الموعد</option></select></div>
        <div><label>رمز المدير السري (عند وجود فرق)</label><input id="mPin" type="password" dir="ltr" maxlength="8" placeholder="PIN للتجاوز فقط"></div>
      </div>
      <div class="lrow">
        <label style="display:flex;align-items:center;gap:8px;margin:0;color:var(--txt);cursor:pointer">
          <input type="checkbox" id="mPostStock" checked style="width:18px;height:18px">
          <span>📦 ترحيل الكمية السليمة آلياً إلى رصيد «مخزني» وتحديث متوسط التكلفة المرجّح</span>
        </label>
        <div id="mPoSummary" class="pill p-sky">اختر أمر شراء للمطابقة</div>
      </div>
      <button type="button" class="btn b-ok" onclick="runThreeWayMatch()">🛡️ تنفيذ فحص المطابقة الثلاثية واعتماد القيد</button>
    </div>

    <div class="card">
      <div class="chdr"><span>✍️ طابور الاعتماد السريع للمدير (Zip + Procurify 1-Thumb Approve)</span></div>
      <div class="row3">
        <div><label>سقف أمر الشراء التلقائي (0 = بدون سقف)</label><input id="cfgLimit" type="number" min="0" value="0"></div>
        <div><label>رمز المدير السري لتعديل السقف</label><input id="cfgPin" type="password" dir="ltr" maxlength="8" placeholder="Manager PIN"></div>
        <div style="display:flex;align-items:flex-end"><button type="button" class="btn b-gold" onclick="saveLimit()">💾 حفظ سقف الاعتماد</button></div>
      </div>
      <div id="pendingPoList" class="lst"></div>
    </div>
  </section>

  <!-- TAB 4: ZOHO AUTO-PO FROM MAKHZANI SHORTAGES -->
  <section id="pane-auto" class="card hide">
    <div class="chdr">
      <span>⚡ أصناف «مخزني» التي وصلت حد إعادة الطلب (Zoho Auto-PO 1-Click)</span>
      <button type="button" class="ibtn" style="border-color:#10b981;color:#34d399" onclick="createRfq(true)">⚡ تحويل الكل إلى مناقصة RFQ + واتساب</button>
    </div>
    <div id="shortageList" class="tbl-wrap"></div>
  </section>

  <!-- TAB 5: KISSFLOW SUPPLIER SCORECARD -->
  <section id="pane-score" class="card hide">
    <div class="chdr"><span>🏆 بطاقة تقييم أداء الموردين الحية (Kissflow Supplier Scorecard)</span></div>
    <div id="scorecardArea" class="tbl-wrap"></div>
  </section>

  <!-- TAB 6: PO LEDGER & COUPA GOVERNANCE ALERTS -->
  <section id="pane-pos" class="lst hide">
    <div class="card">
      <div class="chdr"><span>📋 سجل أوامر الشراء المعتمدة والمطابقة</span></div>
      <div id="poLedgerArea" class="lst"></div>
    </div>
    <div class="card">
      <div class="chdr"><span>🚨 سجل إنذارات حارس الإنفاق والتواطؤ (Coupa Split-PO & Precoro SHA-256)</span></div>
      <div id="govAlertsArea" class="lst"></div>
    </div>
  </section>
</main>
<div class="toast" id="toast"></div>

<script>
window.TID = <?= (int)$activeTid ?>;
let D = { usd_rate: 2500, po_approval_limit: 0, items: [], suppliers: [], shortages: [], rfqs: [], pos: [], scorecard: [], gov_alerts: [] };
let CUR = 'SDG';
let DRAFT_LINES = [];

const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
function fmt(n){ const v = CUR === 'USD' ? (Number(n||0) / (D.usd_rate||2500)) : Number(n||0); return v.toLocaleString('en-US',{maximumFractionDigits:2}) + (CUR==='USD'?' $':' ج.س'); }
function fmtRaw(n){ return Number(n||0).toLocaleString('en-US',{maximumFractionDigits:2}); }
function toast(msg, err){ const t=document.getElementById('toast'); t.textContent=msg; t.style.borderColor=err?'#ef4444':'#10b981'; t.style.display='block'; clearTimeout(t._tm); t._tm=setTimeout(()=>t.style.display='none', 4200); }
function toggleMode(){ const n=document.documentElement.getAttribute('data-mode')==='light'?'dark':'light'; document.documentElement.setAttribute('data-mode',n); localStorage.setItem('magaies_takeed_mode',n); }
document.documentElement.setAttribute('data-mode', localStorage.getItem('magaies_takeed_mode') || 'dark');
function toggleCur(){ CUR = CUR === 'SDG' ? 'USD' : 'SDG'; document.getElementById('curBtn').textContent = CUR === 'USD' ? '$ ⇄ ج.س' : 'ج.س ⇄ $'; renderAll(); }
function showTab(id){
  ['rfq','radar','match','auto','score','pos'].forEach(k=>{
    document.getElementById('pane-'+k).classList.toggle('hide', k!==id);
    document.getElementById('tb-'+k).classList.toggle('on', k===id);
  });
}

async function apiPost(payload){
  const r = await fetch('api/procurement_engine.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
  return await r.json();
}

async function loadData(){
  try {
    const r = await fetch('api/procurement_engine.php?action=bootstrap');
    const j = await r.json();
    if(!j.success){ toast(j.error || 'تعذر التحميل', true); return; }
    D = j;
    document.getElementById('scRatePill').textContent = 'سعر الصرف: ' + fmtRaw(D.usd_rate);
    document.getElementById('cfgLimit').value = D.po_approval_limit || 0;
    if(!DRAFT_LINES.length && D.items.length){
      const first = D.items[0];
      DRAFT_LINES = [{ item_db_id: first.db_id, item_id: first.id, item_name: first.name, unit: first.unit, qty: Math.max(1, first.suggested_po_qty || 10), ref_cost: first.cost }];
    }
    renderAll();
  } catch(e){ toast('تعذر الاتصال بمحرك المشتريات', true); }
}

function renderAll(){
  const k = D.kpis || {};
  document.getElementById('kRfqs').textContent = k.open_rfqs || 0;
  document.getElementById('kPend').textContent = k.pending_approvals || 0;
  document.getElementById('kBlk').textContent = k.blocked_3way || 0;
  document.getElementById('kShort').textContent = k.shortage_items || 0;
  document.getElementById('kTot').textContent = fmt(k.total_po_sdg || 0);

  // Suppliers select
  const sSel = document.getElementById('bidSupSel');
  sSel.innerHTML = D.suppliers.map(s=>`<option value="${esc(s.id)}" data-name="${esc(s.name)}" data-phone="${esc(s.phone)}">${esc(s.name)}${s.phone?' ('+esc(s.phone)+')':''}</option>`).join('') || '<option value="">لا يوجد موردون مسجلون — أضف مورداً أولاً</option>';

  // Radar items select
  const rSel = document.getElementById('radarItemSel');
  const prevR = rSel.value;
  rSel.innerHTML = D.items.map(i=>`<option value="${esc(i.id)}" data-name="${esc(i.name)}">${esc(i.name)} — مخزون: ${i.stock} ${esc(i.unit)}</option>`).join('') || '<option value="">لا توجد أصناف</option>';
  if(prevR) rSel.value = prevR;

  // Active RFQ select
  const qSel = document.getElementById('activeRfqSel');
  const prevQ = qSel.value;
  qSel.innerHTML = D.rfqs.map(x=>`<option value="${x.rfq.id}">${esc(x.rfq.rfq_no)} — ${esc(x.rfq.title)} (${x.bids.length} عروض)</option>`).join('') || '<option value="">لا توجد مناقصات بعد</option>';
  if(prevQ && D.rfqs.some(x=>String(x.rfq.id)===prevQ)) qSel.value = prevQ;

  renderDraftLines();
  renderActiveMatrix();
  renderShortages();
  renderScorecard();
  renderPoSelectAndLedgers();
}

function addRfqDraftRow(){
  const first = D.items[0] || { db_id:0, id:'', name:'', unit:'قطعة', cost:0 };
  DRAFT_LINES.push({ item_db_id: first.db_id, item_id: first.id, item_name: first.name, unit: first.unit, qty: 10, ref_cost: first.cost });
  renderDraftLines();
}

function renderDraftLines(){
  const box = document.getElementById('rfqDraftLines');
  if(!DRAFT_LINES.length){ box.innerHTML='<div style="color:var(--mut);font-size:.82rem">اضغط «➕ صنف آخر» أو «نواقص مخزني» لإضافة أصناف للمناقصة.</div>'; return; }
  const opts = D.items.map(i=>`<option value="${i.db_id}">${esc(i.name)} (رصيد: ${i.stock})</option>`).join('');
  box.innerHTML = DRAFT_LINES.map((ln, idx)=>`
    <div class="row3" style="align-items:end;background:var(--card2);padding:8px;border-radius:12px">
      <div><label>الصنف #${idx+1}</label><select onchange="pickDraftItem(${idx},this.value)">${opts}</select></div>
      <div><label>الكمية المطلوبة</label><input type="number" min="1" value="${ln.qty}" onchange="DRAFT_LINES[${idx}].qty=Number(this.value||1)"></div>
      <div style="display:flex;gap:6px"><button type="button" class="btn b-err" style="padding:8px" onclick="DRAFT_LINES.splice(${idx},1);renderDraftLines()">🗑️ حذف</button></div>
    </div>`).join('');
  box.querySelectorAll('select').forEach((el,i)=>{ if(DRAFT_LINES[i] && DRAFT_LINES[i].item_db_id) el.value = String(DRAFT_LINES[i].item_db_id); });
}

function pickDraftItem(idx, dbId){
  const it = D.items.find(x=>String(x.db_id)===String(dbId));
  if(!it) return;
  DRAFT_LINES[idx] = { item_db_id: it.db_id, item_id: it.id, item_name: it.name, unit: it.unit, qty: DRAFT_LINES[idx].qty || 10, ref_cost: it.cost };
}

async function createRfq(autoShortage){
  const payload = {
    action:'create_rfq',
    title: document.getElementById('rfqTitle').value.trim(),
    currency: document.getElementById('rfqCur').value,
    auto_from_shortages: autoShortage ? 1 : 0,
    items: autoShortage ? [] : DRAFT_LINES
  };
  const j = await apiPost(payload);
  if(!j.success){ toast(j.error||'فشل فتح المناقصة', true); return; }
  toast('✅ تم فتح المناقصة ' + j.rfq_no);
  const waBox = document.getElementById('rfqWaBox');
  waBox.classList.remove('hide');
  const waLinks = D.suppliers.slice(0,5).map(s=>`<a class="ibtn" style="border-color:#10b981;color:#34d399" target="_blank" href="https://wa.me/${esc(s.phone)}?text=${encodeURIComponent(j.wa_text)}">📲 إرسال إلى ${esc(s.name)}</a>`).join('');
  waBox.innerHTML = `<span>📲 أرسل طلب عرض السعر (${esc(j.rfq_no)}) للموردين بالواتساب:</span><div style="display:flex;gap:6px;flex-wrap:wrap">${waLinks || `<a class="ibtn" target="_blank" href="https://wa.me/?text=${encodeURIComponent(j.wa_text)}">📲 مشاركة واتساب</a>`}</div>`;
  await loadData();
  showTab('rfq');
}

function renderActiveMatrix(){
  const selId = document.getElementById('activeRfqSel').value;
  const m = D.rfqs.find(x=>String(x.rfq.id)===String(selId)) || D.rfqs[0];
  const area = document.getElementById('matrixArea');
  const priceBox = document.getElementById('bidLinePrices');
  if(!m){
    area.innerHTML = '<div style="color:var(--mut);text-align:center;padding:14px">افتح مناقصة RFQ أولاً لتظهر مصفوفة المقارنة الملونة بين الموردين.</div>';
    priceBox.innerHTML = '';
    return;
  }
  const items = m.rfq.items || [];
  priceBox.innerHTML = items.map(it=>`<div><label>سعر وحدة: ${esc(it.item_name)} (الكمية: ${it.qty} ${esc(it.unit)})</label><input type="number" min="0" step="0.01" data-ikey="${esc(it.item_key)}" class="bid-price-inp" placeholder="أدخل سعر المورد"></div>`).join('');

  if(!m.bids.length){
    area.innerHTML = `<div class="lrow"><span>📋 المناقصة <b>${esc(m.rfq.rfq_no)}</b> مفتوحة (${items.length} أصناف) — أدخل عرضين أو أكثر أدناه لتفعيل التلوين الأخضر والمفاضلة الذكية.</span></div>`;
    return;
  }

  let th = `<th>الصنف × الكمية</th>` + m.bids.map(b=>`<th>${esc(b.supplier_name)}<br><span class="pill ${b.id===m.recommended_bid_id?'p-ok':'p-sky'}">تقييم JAGGAER: ${b.weighted_score}/100</span><br><small>آجل ${b.credit_days}ي • توريد ${b.delivery_days}ي</small></th>`).join('');
  let rows = items.map(it=>{
    const win = (m.cheapest_per_item || {})[it.item_key];
    const tds = m.bids.map(b=>{
      const ln = (b.lines || []).find(l=>l.item_key===it.item_key);
      if(!ln) return '<td>—</td>';
      const isCheapest = win && Number(win.bid_id)===Number(b.id);
      const isSpike = Number(ln.spike_pct||0) > 10;
      const arrow = ln.spike_pct > 0 ? `<span style="color:#ef4444">▲+${ln.spike_pct}%</span>` : (ln.spike_pct < 0 ? `<span style="color:#10b981">▼${ln.spike_pct}%</span>` : '');
      return `<td class="${isCheapest?'cell-win':(isSpike?'cell-spike':'')}">${isCheapest?'🏆 ':''}${fmt(ln.landed_unit_sdg)}<br><small style="opacity:.8">أساسي: ${fmtRaw(ln.unit_price_orig)} ${esc(b.currency)} ${arrow}</small></td>`;
    }).join('');
    return `<tr><td><b>${esc(it.item_name)}</b><br><small style="color:var(--mut)">${it.qty} ${esc(it.unit)}</small></td>${tds}</tr>`;
  }).join('');

  let foot = `<tr style="background:var(--card2)"><td><b>إجمالي التكلفة الواصلة</b></td>` + m.bids.map(b=>`<td><b>${fmt(b.total_landed_sdg)}</b><br><small>شحن/جمارك: ${fmt(Number(b.freight_sdg||0)+Number(b.customs_sdg||0))}</small><br><button type="button" class="ibtn" style="margin-top:4px;border-color:#38bdf8" onclick="awardRfq(${m.rfq.id},'single_bid',${b.id})">اعتماد هذا المورد</button></td>`).join('') + `</tr>`;

  area.innerHTML = `
    <div class="lrow" style="border-color:#10b981">
      <div>💰 <b>وفّر بالترسية المجزأة (Odoo Split-Award):</b> إجمالي أرخص الأصناف = <b style="color:var(--ok)">${fmt(m.split_award_total_sdg)}</b> ${m.estimated_savings_sdg>0?`<span class="pill p-ok">وفر مباشر: ${fmt(m.estimated_savings_sdg)}</span>`:''}</div>
      <div style="display:flex;gap:6px;flex-wrap:wrap">
        <button type="button" class="ibtn" style="background:#059669;color:#fff;border-color:#34d399" onclick="awardRfq(${m.rfq.id},'auto_cheapest_split',0)">🏆 ترسية ذكية: أرخص مورد لكل صنف</button>
        <button type="button" class="ibtn" style="background:#d97706;color:#fff;border-color:#fde68a" onclick="awardRfq(${m.rfq.id},'best_weighted',0)">⭐ ترسية لأعلى تقييم JAGGAER</button>
      </div>
    </div>
    <div class="tbl-wrap"><table><thead><tr>${th}</tr></thead><tbody>${rows}${foot}</tbody></table></div>`;
}

async function submitSupplierBid(){
  const rfqId = Number(document.getElementById('activeRfqSel').value || 0);
  if(!rfqId){ toast('اختر مناقصة أولاً', true); return; }
  const sSel = document.getElementById('bidSupSel');
  const opt = sSel.options[sSel.selectedIndex];
  if(!opt || !opt.value){ toast('اختر مورداً أولاً', true); return; }
  const prices = {};
  document.querySelectorAll('.bid-price-inp').forEach(el=>{ prices[el.dataset.ikey] = Number(el.value || 0); });
  const j = await apiPost({
    action:'submit_bid', rfq_id: rfqId,
    supplier_id: opt.value, supplier_name: opt.dataset.name, supplier_phone: opt.dataset.phone || '',
    currency: document.getElementById('bidCur').value,
    freight_sdg: Number(document.getElementById('bidFreight').value || 0),
    customs_sdg: Number(document.getElementById('bidCustoms').value || 0),
    credit_days: Number(document.getElementById('bidCredit').value || 0),
    delivery_days: Number(document.getElementById('bidDeliv').value || 2),
    quality_score: Number(document.getElementById('bidQual').value || 90),
    prices
  });
  if(!j.success){ toast(j.error||'فشل حفظ العرض', true); return; }
  if(j.spike_alerts && j.spike_alerts.length) toast('🚨 رادار Coupa: ارتفاع سعر فوق 10%: ' + j.spike_alerts.join(' | '), true);
  else toast('✅ تم تسجيل عرض المورد وتحديث المصفوفة الذكية');
  await loadData();
}

async function awardRfq(rfqId, mode, bidId){
  const j = await apiPost({ action:'award_po', rfq_id: rfqId, mode, bid_id: bidId });
  if(!j.success){ toast(j.error||'فشلت الترسية', true); return; }
  const warn = (j.split_warnings && j.split_warnings.length) ? (' — ' + j.split_warnings[0]) : '';
  toast('✅ تم إصدار ' + j.created_pos.length + ' أمر شراء بنجاح' + warn, !!(j.split_warnings && j.split_warnings.length));
  await loadData();
  showTab('pos');
}

async function runPriceRadar(){
  const sel = document.getElementById('radarItemSel');
  const opt = sel.options[sel.selectedIndex];
  if(!opt || !opt.value) return;
  const r = await fetch('api/procurement_engine.php?action=price_radar&item_id=' + encodeURIComponent(opt.value) + '&item_name=' + encodeURIComponent(opt.dataset.name || ''));
  const j = await r.json();
  const box = document.getElementById('radarResult');
  const rd = j.radar || {};
  if(!rd.count){
    box.innerHTML = '<div class="lrow"><span>📡 لا توجد فواتير شراء سابقة لهذا الصنف بعد — بمجرد إصدار أول أمر شراء أو فاتورة سيتتبع الرادار أسعاره تلقائياً.</span></div>';
    return;
  }
  const arrow = rd.trend_pct > 0 ? `<span style="color:#ef4444">▲ ارتفاع +${rd.trend_pct}%</span>` : (rd.trend_pct < 0 ? `<span style="color:#10b981">▼ انخفاض ${rd.trend_pct}%</span>` : 'مستقر 0%');
  box.innerHTML = `
    <div class="kpis" style="margin-bottom:8px">
      <div class="kbox" style="border-color:#10b981"><div class="kl">🏆 أدنى سعر تاريخي</div><div class="kv" style="color:var(--ok)">${fmt(rd.min_price)}</div><small style="color:var(--mut)">${esc(rd.cheapest_supplier)}</small></div>
      <div class="kbox" style="border-color:#38bdf8"><div class="kl">📊 المتوسط التاريخي</div><div class="kv" style="color:var(--sky)">${fmt(rd.avg_price)}</div><small style="color:var(--mut)">من ${rd.count} حركة</small></div>
      <div class="kbox" style="border-color:#f59e0b"><div class="kl">🕒 آخر سعر شراء</div><div class="kv" style="color:var(--gold)">${fmt(rd.last_price)}</div><small>${arrow}</small></div>
    </div>
    <div class="tbl-wrap"><table><thead><tr><th>التاريخ</th><th>المستند</th><th>المورد</th><th>السعر الواصل</th><th>الكمية</th></tr></thead><tbody>
      ${(rd.records||[]).map(x=>`<tr><td>${esc(x.date)}</td><td>${esc(x.doc)}</td><td>${esc(x.supplier_name)}</td><td><b>${fmt(x.price_sdg)}</b></td><td>${x.qty}</td></tr>`).join('')}
    </tbody></table></div>`;
}

function calcShouldCost(){
  const base = Number(document.getElementById('scBase').value || 0);
  const cur = document.getElementById('scCur').value;
  const qty = Math.max(1, Number(document.getElementById('scQty').value || 1));
  const extra = Number(document.getElementById('scExtra').value || 0);
  const rate = D.usd_rate || 2500;
  const baseSdg = cur === 'USD' ? (base * rate) : base;
  const totSdg = (baseSdg * qty) + extra;
  const unitSdg = totSdg / qty;
  document.getElementById('scUnitSdg').textContent = fmtRaw(unitSdg) + ' ج.س';
  document.getElementById('scUnitUsd').textContent = fmtRaw(unitSdg / rate) + ' $';
  document.getElementById('scTotSdg').textContent = fmtRaw(totSdg) + ' ج.س';
}

function renderShortages(){
  const box = document.getElementById('shortageList');
  if(!D.shortages.length){ box.innerHTML='<div style="padding:14px;text-align:center;color:var(--ok)">✅ ممتاز! جميع أصناف «مخزني» فوق حد الأمان حالياً.</div>'; return; }
  box.innerHTML = `<table><thead><tr><th>الصنف</th><th>الرصيد الحالي</th><th>حد الأمان</th><th>الكمية المقترحة للطلب</th><th>أرخص مورد تاريخي</th></tr></thead><tbody>
    ${D.shortages.map(s=>`<tr><td><b>${esc(s.name)}</b></td><td style="color:#ef4444">${s.stock} ${esc(s.unit)}</td><td>${s.min_stock}</td><td><span class="pill p-warn">${s.suggested_po_qty} ${esc(s.unit)}</span></td><td>${s.hist_cheapest_supplier?`<b>${esc(s.hist_cheapest_supplier)}</b> (${fmt(s.hist_cheapest_price)})`:'بدون سجل سابق'}</td></tr>`).join('')}
  </tbody></table>`;
}

function renderScorecard(){
  const box = document.getElementById('scorecardArea');
  if(!D.scorecard.length){ box.innerHTML='<div style="padding:14px;text-align:center;color:var(--mut)">لا توجد بيانات تقييم موردين بعد — تُبنى البطاقة تلقائياً من واقع المشتريات والمطابقة الثلاثية.</div>'; return; }
  const badge = t => t==='gold'?'<span class="pill p-ok">🥇 مورد ذهبي</span>':(t==='blocked'?'<span class="pill p-err">🚫 محظور</span>':(t==='warning'?'<span class="pill p-warn">⚠️ تحذير</span>':'<span class="pill p-sky">✅ موثوق</span>'));
  box.innerHTML = `<table><thead><tr><th>المورد</th><th>التصنيف</th><th>الالتزام OTIF</th><th>نسبة التالف</th><th>انحراف السعر</th><th>الطلبيات</th><th>إجمالي الإنفاق</th></tr></thead><tbody>
    ${D.scorecard.map(s=>`<tr><td><b>${esc(s.supplier_name)}</b></td><td>${badge(s.tier)}</td><td style="color:${s.otif_pct>=85?'#10b981':'#f59e0b'}">${s.otif_pct}%</td><td style="color:${s.defect_pct>3?'#ef4444':'#10b981'}">${s.defect_pct}%</td><td>${s.avg_price_var_pct}%</td><td>${s.orders_count}</td><td><b>${fmt(s.total_spend_sdg)}</b></td></tr>`).join('')}
  </tbody></table>`;
}

function renderPoSelectAndLedgers(){
  const openPos = D.pos.filter(p=>p.status!=='matched_closed');
  const mSel = document.getElementById('mPoSel');
  mSel.innerHTML = openPos.map(p=>`<option value="${p.id}">${esc(p.po_no)} — ${esc(p.supplier_name)} (${fmt(p.total_landed_sdg)})</option>`).join('') || '<option value="">لا توجد أوامر شراء مفتوحة للمطابقة</option>';
  onMatchPoSelect();

  const pend = D.pos.filter(p=>p.status==='pending_approval');
  document.getElementById('pendingPoList').innerHTML = pend.map(p=>`
    <div class="lrow" style="border-color:#f59e0b">
      <div><b>${esc(p.po_no)}</b> — ${esc(p.supplier_name)} • <b style="color:var(--gold)">${fmt(p.total_landed_sdg)}</b> ${p.split_guard_flagged?'<span class="pill p-err">🚨 حارس Coupa Split-PO</span>':''}</div>
      <button type="button" class="ibtn" style="background:#059669;color:#fff;border-color:#34d399" onclick="approvePo(${p.id})">✅ اعتماد فوري بضغطة إبهام</button>
    </div>`).join('') || '<div style="color:var(--mut);font-size:.82rem">لا توجد أوامر شراء معلّقة بانتظار اعتماد المدير.</div>';

  const stBadge = s => s==='matched_closed'?'<span class="pill p-ok">✅ مطابق ومغلق</span>':(s==='blocked_variance'?'<span class="pill p-err">🛑 محظور بفرق مطابقة</span>':(s==='pending_approval'?'<span class="pill p-warn">✍️ بانتظار المدير</span>':'<span class="pill p-sky">📋 معتمد ومفتوح</span>'));
  document.getElementById('poLedgerArea').innerHTML = D.pos.map(p=>`
    <div class="lrow">
      <div>
        <div><b>${esc(p.po_no)}</b> — ${esc(p.supplier_name)} ${stBadge(p.status)} ${p.split_guard_flagged?'<span class="pill p-err">🚨 Split-PO</span>':''}</div>
        <small style="color:var(--mut)">الإجمالي الواصل: ${fmt(p.total_landed_sdg)} • آجل ${p.credit_days}ي • ${p.invoice_no?('فاتورة: '+esc(p.invoice_no)+' (فرق '+p.match_variance_pct+'%)'):'بانتظار الاستلام والمطابقة'}</small>
      </div>
      <div style="display:flex;gap:5px;flex-wrap:wrap">
        <a class="ibtn" href="purchase.php">🧾 فتح بفاتورة المشتريات</a>
        ${p.seal_hash?`<span class="pill p-sky">#${esc(p.seal_hash.slice(0,8))}</span>`:''}
      </div>
    </div>`).join('') || '<div style="color:var(--mut);text-align:center">لا توجد أوامر شراء صادرة بعد.</div>';

  document.getElementById('govAlertsArea').innerHTML = D.gov_alerts.map(a=>`
    <div class="lrow" style="border-color:${a.severity==='critical'?'#ef4444':(a.severity==='warn'?'#f59e0b':'#334155')}">
      <div><div>${esc(a.details)}</div><small style="color:var(--mut)">${esc(a.created_at)} • ${esc(a.actor_name)} • ⛓️ #${esc((a.seal_hash||'').slice(0,10))}</small></div>
      <span class="pill ${a.severity==='critical'?'p-err':(a.severity==='warn'?'p-warn':'p-ok')}">${esc(a.event_type)}</span>
    </div>`).join('') || '<div style="color:var(--mut);text-align:center">سجل حوكمة المشتريات نظيف 100%.</div>';
}

function onMatchPoSelect(){
  const id = Number(document.getElementById('mPoSel').value || 0);
  const po = D.pos.find(x=>Number(x.id)===id);
  const sum = document.getElementById('mPoSummary');
  if(!po){ sum.textContent='اختر أمر شراء'; return; }
  const qty = (po.lines||[]).reduce((a,b)=>a+Number(b.qty||0), 0);
  document.getElementById('mGrnQty').value = qty;
  document.getElementById('mInvAmt').value = po.total_landed_sdg;
  sum.textContent = `أمر ${po.po_no}: كمية ${qty} | القيمة المتفق عليها ${fmt(po.total_landed_sdg)}`;
}

async function runThreeWayMatch(){
  const poId = Number(document.getElementById('mPoSel').value || 0);
  if(!poId){ toast('اختر أمر شراء أولاً', true); return; }
  const j = await apiPost({
    action:'verify_3way_match', po_id: poId,
    invoice_no: document.getElementById('mInvNo').value.trim(),
    invoice_amount_sdg: Number(document.getElementById('mInvAmt').value || 0),
    grn_received_qty: Number(document.getElementById('mGrnQty').value || 0),
    damaged_qty: Number(document.getElementById('mDmgQty').value || 0),
    on_time: document.getElementById('mOnTime').value === '1',
    post_to_makhzani: document.getElementById('mPostStock').checked ? 1 : 0,
    manager_pin: document.getElementById('mPin').value.trim()
  });
  if(!j.success){ toast(j.error || 'توقف القيد بالمطابقة الثلاثية', true); await loadData(); return; }
  toast('✅ ' + j.notes + (j.stocked_items ? (' • تم تحديث رصيد ' + j.stocked_items + ' أصناف بمخزني') : ''));
  document.getElementById('mPin').value = '';
  await loadData();
}

async function approvePo(poId){
  const pin = prompt('أدخل رمز المدير السري (Manager PIN) إن كان مفعّلاً، أو اتركه فارغاً:') ?? '';
  const j = await apiPost({ action:'approve_po', po_id: poId, manager_pin: pin.trim() });
  if(!j.success){ toast(j.error||'فشل الاعتماد', true); return; }
  toast('✅ تم اعتماد أمر الشراء ' + j.po_no);
  await loadData();
}

async function saveLimit(){
  const j = await apiPost({ action:'save_settings', po_approval_limit: Number(document.getElementById('cfgLimit').value||0), manager_pin: document.getElementById('cfgPin').value.trim() });
  if(!j.success){ toast(j.error||'فشل الحفظ', true); return; }
  toast('✅ تم حفظ سقف اعتماد أوامر الشراء');
  document.getElementById('cfgPin').value='';
  await loadData();
}

loadData();
</script>
<script src="js/mobile-offline-5suite.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v226" defer></script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182" defer></script>
<script src="js/atomic-worldclass-addons.js?v=2027_v201" defer></script>
</body>
</html>
