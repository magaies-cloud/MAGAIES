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
<title>درع التسعير الذكي وحماية الهامش | السيطرة ERP</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
:root{--bg:#020617;--card:#0f172a;--card2:#17253d;--inp:#090f1f;--bdr:#334155;--txt:#ffffff;--mut:#94a3b8;--ok:#10b981;--gold:#f59e0b;--err:#ef4444;--sky:#0284c7;--vio:#8b5cf6;--bw:2px}
html[data-mode="light"]{--bg:#F1F5F9;--card:#FFFFFF;--card2:#E2E8F0;--inp:#FFFFFF;--bdr:#0f172a;--txt:#090400;--mut:#334155;--ok:#047857;--gold:#b45309;--err:#be123c;--sky:#0369a1;--vio:#6d28d9;--bw:2.4px}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif;-webkit-tap-highlight-color:transparent}
body{background:var(--bg);color:var(--txt);min-height:100dvh;font-weight:900;padding-bottom:84px}
.hdr{position:sticky;top:0;z-index:50;background:var(--card);border-bottom:var(--bw) solid var(--bdr);padding:9px 14px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:8px}
.gem{width:38px;height:38px;border-radius:11px;background:linear-gradient(135deg,#0ea5e9,#10b981);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;box-shadow:0 0 14px rgba(14,165,233,.45)}
.ibtn{border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:6px 10px;font-size:.79rem;font-weight:900;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
.nav6{display:flex;gap:6px;overflow-x:auto;padding:8px 12px;background:var(--card2);border-bottom:var(--bw) solid var(--bdr);scrollbar-width:none}
.nav6::-webkit-scrollbar{display:none}
.ntab{border:var(--bw) solid var(--bdr);background:var(--card);color:var(--txt);border-radius:12px;padding:7px 12px;font-size:.8rem;font-weight:900;cursor:pointer;white-space:nowrap}
.ntab.on{background:linear-gradient(135deg,#0284c7,#10b981);color:#fff;border-color:#7dd3fc}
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
    <div class="gem">⚡</div>
    <div>
      <div style="font-size:1.03rem">درع التسعير الذكي وحماية الهامش</div>
      <div style="font-size:.7rem;color:var(--mut)">تحديث الصرف والشحن الفوري (Pricefx) • شرائح والحد الأرضي (PROS) • رادار التآكل (Zilliant) • تقريب ذكي (Competera) • تسييل الراكد (Revionics)</div>
    </div>
  </div>
  <div style="display:flex;gap:5px;flex-wrap:wrap">
    <button type="button" class="ibtn" id="curBtn" onclick="toggleCur()">ج.س ⇄ $</button>
    <a class="ibtn" href="mobile-procurement.php" style="border-color:#f59e0b;color:#fde68a">🛡️ درع المشتريات</a>
    <a class="ibtn" href="mobile-makhzani.php" style="border-color:#8b5cf6;color:#a78bfa">📦 مخزني والمندوب</a>
    <a class="ibtn" href="mobile-fleet.php" style="border-color:#ea580c;color:#fdba74">🚛 أسطولي الذكي</a>
    <a class="ibtn" href="mobile-governance-center.php" style="border-color:#10b981;color:#34d399">🛡️ الحوكمة</a>
    <a class="ibtn" href="mobile-dashboard.php">📱 الجوال</a>
    <button type="button" class="ibtn" onclick="toggleMode()">🌓</button>
  </div>
</header>

<nav class="nav6">
  <button type="button" class="ntab on" id="tb-sim" onclick="showTab('sim')">⚡ محاكي الصرف والشحن (What-If)</button>
  <button type="button" class="ntab" id="tb-radar" onclick="showTab('radar')">🚨 رادار تآكل الهامش (Zilliant)</button>
  <button type="button" class="ntab" id="tb-mark" onclick="showTab('mark')">🔥 تسييل الراكد والصلاحية (Revionics)</button>
  <button type="button" class="ntab" id="tb-rules" onclick="showTab('rules')">🎛️ قواعد الفئات والشرائح (Omnia)</button>
  <button type="button" class="ntab" id="tb-hist" onclick="showTab('hist')">⏪ سجل الدفعات والتراجع الذري الفوري</button>
</nav>

<main class="wrap">
  <section class="kpis">
    <div class="kbox" style="border-color:#38bdf8"><div class="kl">📦 إجمالي الأصناف النشطة</div><div class="kv" id="kTot">0</div></div>
    <div class="kbox" style="border-color:#ef4444"><div class="kl">🚨 أصناف تحت التكلفة</div><div class="kv" id="kBelow" style="color:var(--err)">0</div></div>
    <div class="kbox" style="border-color:#f59e0b"><div class="kl">⚠️ أصناف بهامش متآكل</div><div class="kv" id="kEroded" style="color:var(--gold)">0</div></div>
    <div class="kbox" style="border-color:#10b981"><div class="kl">📊 متوسط هامش الربح</div><div class="kv" id="kAvgM" style="color:var(--ok)">0%</div></div>
    <div class="kbox" style="border-color:#8b5cf6"><div class="kl">💵 سعر الدولار المعتمد</div><div class="kv" id="kFx" style="color:var(--vio)">2,500</div></div>
  </section>

  <!-- TAB 1: PRICEFX WHAT-IF + PROS TIERS + COMPETERA ROUNDING -->
  <section id="pane-sim" class="lst">
    <div class="card">
      <div class="chdr">
        <span>⚡ محاكي تعديل أسعار مئات الأصناف دفعة واحدة (معاينة الأثر المالي قبل التنفيذ)</span>
        <span class="pill p-sky" id="simCountBadge">جاهز للمعاينة</span>
      </div>
      <div class="row4">
        <div><label>استراتيجية التسعير</label>
          <select id="pMode" onchange="toggleModeFields()">
            <option value="fx_reprice">💵 تحديث بسعر الصرف + الشحن (Pricefx)</option>
            <option value="cost_margin">🎯 تسعير بالتكلفة + هامش ربح مستهدف</option>
            <option value="percent_shift">📈 زيادة أو تخفيض نسبة ثابتة (%)</option>
            <option value="rescue_erosion">🛡️ إنقاذ الأصناف المتآكلة فقط (Zilliant)</option>
            <option value="fefo_markdown">🔥 تصفية الراكد وقريب الصلاحية (Revionics)</option>
          </select>
        </div>
        <div><label>نطاق التصنيف</label><select id="pCat"><option value="all">جميع التصنيفات</option></select></div>
        <div><label>سعر الدولار القديم (الحالي)</label><input id="pOldFx" type="number" step="0.01" value="2500"></div>
        <div><label>سعر الدولار الجديد</label><input id="pNewFx" type="number" step="0.01" value="2500"></div>
      </div>
      <div class="row4">
        <div><label>إضافة شحن/جمارك (%)</label><input id="pFreight" type="number" step="0.5" value="0"></div>
        <div><label>هامش الربح المستهدف (%)</label><input id="pMargin" type="number" step="0.5" value="20"></div>
        <div><label>خصم الجملة عن القطاعي (%)</label><input id="pWhDisc" type="number" step="0.5" value="6"></div>
        <div><label>الحد الأرضي الأدنى للهامش (PROS %)</label><input id="pFloorM" type="number" step="0.5" value="8"></div>
      </div>
      <div class="row4">
        <div><label>التقريب النفسي الذكي (Competera)</label>
          <select id="pRound">
            <option value="100">أقرب 100 ج.س</option>
            <option value="50">أقرب 50 ج.س</option>
            <option value="500">أقرب 500 ج.س</option>
            <option value="1000">أقرب 1,000 ج.س</option>
            <option value="0">بدون تقريب</option>
          </select>
        </div>
        <div id="shiftWrap" class="hide"><label>نسبة التغيير الثابتة (+ أو - %)</label><input id="pShift" type="number" step="0.5" value="10"></div>
        <div><label>رمز المدير السري (Manager PIN للاعتماد)</label><input id="pPin" type="password" dir="ltr" maxlength="8" placeholder="PIN عند الحفظ"></div>
        <div style="display:flex;align-items:end"><label style="display:flex;align-items:center;gap:6px;margin:0;color:var(--txt);cursor:pointer"><input type="checkbox" id="pUpdFx" checked style="width:18px;height:18px"> تحديث سعر الصرف العام</label></div>
      </div>
      <div class="row2">
        <button type="button" class="btn b-sky" onclick="runSimulation()">🔍 معاينة الأثر قبل التنفيذ (What-If Preview)</button>
        <button type="button" class="btn b-ok" onclick="applyPricingBatch()">⚡ اعتماد الدفعة وتحديث الكاشير والمخزن ذرياً</button>
      </div>
      <div id="simWaBox" class="lrow hide" style="border-color:#10b981"></div>
    </div>

    <div class="card">
      <div class="chdr">
        <span>📊 جدول المعاينة الحية (السعر القديم ⇄ الجديد + الجملة + السعر الأرضي المحمي)</span>
        <span id="simDeltaPill" class="pill p-ok">أثر قيمة المخزون: 0</span>
      </div>
      <div id="simTableArea" class="tbl-wrap"><div style="padding:14px;text-align:center;color:var(--mut)">اضغط «🔍 معاينة الأثر قبل التنفيذ» لرؤية أسعار جميع الأصناف قبل لمس قاعدة البيانات.</div></div>
    </div>
  </section>

  <!-- TAB 2: ZILLIANT MARGIN LEAKAGE RADAR -->
  <section id="pane-radar" class="card hide">
    <div class="chdr">
      <span>🚨 رادار تآكل الهامش والأصناف الخاسرة (Zilliant Margin Leakage Radar)</span>
      <button type="button" class="ibtn" style="background:#059669;color:#fff;border-color:#34d399" onclick="quickRescueErosion()">🛡️ معاينة إنقاذ الكل فوراً</button>
    </div>
    <div id="erodedArea" class="tbl-wrap"></div>
  </section>

  <!-- TAB 3: REVIONICS FEFO & STAGNANT MARKDOWN -->
  <section id="pane-mark" class="card hide">
    <div class="chdr">
      <span>🔥 الأصناف الراكدة أو قريبة انتهاء الصلاحية (Revionics Safe Cash Liquidation)</span>
      <button type="button" class="ibtn" style="background:#d97706;color:#fff;border-color:#fde68a" onclick="quickMarkdown()">🔥 معاينة تخفيض آمن لتسييل الكاش</button>
    </div>
    <div id="markdownArea" class="tbl-wrap"></div>
  </section>

  <!-- TAB 4: OMNIA CATEGORY RULES -->
  <section id="pane-rules" class="lst hide">
    <div class="card">
      <div class="chdr"><span>🎛️ إعداد قواعد التسعير الآلية لكل تصنيف (Omnia Retail + PROS + Dealavo)</span></div>
      <div class="row3">
        <div><label>التصنيف</label><input id="rCat" list="catList" placeholder="مثال: مواد غذائية / قطع غيار"></div>
        <div><label>الهامش المستهدف (%)</label><input id="rTarget" type="number" value="20"></div>
        <div><label>الحد الأرضي المسموح (%)</label><input id="rFloor" type="number" value="8"></div>
      </div>
      <div class="row3">
        <div><label>خصم الجملة (%)</label><input id="rWh" type="number" value="6"></div>
        <div><label>التقريب النفسي</label><select id="rStep"><option value="100">100</option><option value="50">50</option><option value="500">500</option><option value="1000">1000</option></select></div>
        <div><label>سقف التغيير اليومي (%)</label><input id="rCap" type="number" value="35"></div>
      </div>
      <datalist id="catList"></datalist>
      <button type="button" class="btn b-gold" onclick="saveCategoryRule()">💾 حفظ قاعدة التصنيف</button>
    </div>
    <div class="card">
      <div class="chdr"><span>📋 القواعد المعتمدة حالياً</span></div>
      <div id="rulesTableArea" class="tbl-wrap"></div>
    </div>
  </section>

  <!-- TAB 5: INSTANT ROLLBACK & GOVERNANCE LOG -->
  <section id="pane-hist" class="lst hide">
    <div class="card">
      <div class="chdr"><span>⏪ سجل دفعات التسعير المطبّقة (مع التراجع الذري الفوري 1-Click Rollback)</span></div>
      <div id="batchesArea" class="lst"></div>
    </div>
    <div class="card">
      <div class="chdr"><span>⛓️ سجل أختام حوكمة التسعير (SHA-256)</span></div>
      <div id="govArea" class="lst"></div>
    </div>
  </section>
</main>
<div class="toast" id="toast"></div>

<script>
window.TID = <?= (int)$activeTid ?>;
let D = { usd_rate: 2500, kpis: {}, categories: [], rules: [], eroded_list: [], markdown_list: [], batches: [], gov_alerts: [] };
let CUR = 'SDG';

const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
function fmt(n){ const v = CUR === 'USD' ? (Number(n||0) / (D.usd_rate||2500)) : Number(n||0); return v.toLocaleString('en-US',{maximumFractionDigits:2}) + (CUR==='USD'?' $':' ج.س'); }
function fmtRaw(n){ return Number(n||0).toLocaleString('en-US',{maximumFractionDigits:2}); }
function toast(msg, err){ const t=document.getElementById('toast'); t.textContent=msg; t.style.borderColor=err?'#ef4444':'#10b981'; t.style.display='block'; clearTimeout(t._tm); t._tm=setTimeout(()=>t.style.display='none', 4400); }
function toggleMode(){ const n=document.documentElement.getAttribute('data-mode')==='light'?'dark':'light'; document.documentElement.setAttribute('data-mode',n); localStorage.setItem('magaies_takeed_mode',n); }
document.documentElement.setAttribute('data-mode', localStorage.getItem('magaies_takeed_mode') || 'dark');
function toggleCur(){ CUR = CUR === 'SDG' ? 'USD' : 'SDG'; document.getElementById('curBtn').textContent = CUR === 'USD' ? '$ ⇄ ج.س' : 'ج.س ⇄ $'; renderAll(); }
function showTab(id){ ['sim','radar','mark','rules','hist'].forEach(k=>{ document.getElementById('pane-'+k).classList.toggle('hide', k!==id); document.getElementById('tb-'+k).classList.toggle('on', k===id); }); }
function toggleModeFields(){ document.getElementById('shiftWrap').classList.toggle('hide', document.getElementById('pMode').value !== 'percent_shift'); }

async function apiPost(payload){
  const r = await fetch('api/pricing_engine.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
  return await r.json();
}

async function loadData(){
  try {
    const r = await fetch('api/pricing_engine.php?action=bootstrap');
    const j = await r.json();
    if(!j.success){ toast(j.error||'تعذر التحميل', true); return; }
    D = j;
    document.getElementById('pOldFx').value = D.usd_rate || 2500;
    if(Number(document.getElementById('pNewFx').value||0) <= 1 || document.getElementById('pNewFx').dataset.init !== '1'){
      document.getElementById('pNewFx').value = D.usd_rate || 2500;
      document.getElementById('pNewFx').dataset.init = '1';
    }
    renderAll();
  } catch(e){ toast('تعذر الاتصال بمحرك التسعير الذكي', true); }
}

function renderAll(){
  const k = D.kpis || {};
  document.getElementById('kTot').textContent = k.total_items || 0;
  document.getElementById('kBelow').textContent = k.below_cost_items || 0;
  document.getElementById('kEroded').textContent = k.eroded_items || 0;
  document.getElementById('kAvgM').textContent = (k.avg_margin_pct || 0) + '%';
  document.getElementById('kFx').textContent = fmtRaw(D.usd_rate || 2500);

  const catSel = document.getElementById('pCat');
  const prevC = catSel.value || 'all';
  catSel.innerHTML = '<option value="all">جميع التصنيفات (' + (k.total_items||0) + ')</option>' + (D.categories||[]).map(c=>`<option value="${esc(c)}">${esc(c)}</option>`).join('');
  catSel.value = prevC;
  document.getElementById('catList').innerHTML = (D.categories||[]).map(c=>`<option value="${esc(c)}">`).join('');

  // Zilliant Eroded Table
  const eArea = document.getElementById('erodedArea');
  eArea.innerHTML = D.eroded_list.length ? `<table><thead><tr><th>الصنف</th><th>التصنيف</th><th>التكلفة</th><th>السعر الحالي</th><th>الهامش الحالي</th><th>الحالة</th></tr></thead><tbody>
    ${D.eroded_list.map(i=>`<tr><td><b>${esc(i.name)}</b></td><td>${esc(i.category)}</td><td>${fmt(i.cost)}</td><td>${fmt(i.sell_price)}</td><td style="color:#ef4444">${i.margin_pct}%</td><td>${i.is_below_cost?'<span class="pill p-err">🚨 خسارة تحت التكلفة</span>':'<span class="pill p-warn">⚠️ أقل من الحد الآمن ('+i.min_safe_margin+'%)</span>'}</td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:14px;text-align:center;color:var(--ok)">✅ ممتاز! لا توجد أصناف تُباع بالخسارة أو بهامش متآكل حالياً.</div>';

  // Revionics Markdown Table
  const mArea = document.getElementById('markdownArea');
  mArea.innerHTML = D.markdown_list.length ? `<table><thead><tr><th>الصنف</th><th>المخزون</th><th>التكلفة</th><th>السعر الحالي</th><th>الصلاحية / السبب</th></tr></thead><tbody>
    ${D.markdown_list.map(i=>`<tr><td><b>${esc(i.name)}</b></td><td>${i.stock} ${esc(i.unit)}</td><td>${fmt(i.cost)}</td><td>${fmt(i.sell_price)}</td><td>${i.days_to_expiry!==null?`<span class="pill p-err">⏳ متبقي ${i.days_to_expiry} يوم</span>`:'<span class="pill p-warn">🧊 مخزون بطيء الحركة</span>'}</td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:14px;text-align:center;color:var(--ok)">✅ لا توجد أصناف راكدة أو قريبة الصلاحية بحاجة لتصفية حالياً.</div>';

  // Omnia Rules Table
  const rArea = document.getElementById('rulesTableArea');
  rArea.innerHTML = D.rules.length ? `<table><thead><tr><th>التصنيف</th><th>الهامش المستهدف</th><th>الحد الأرضي</th><th>خصم الجملة</th><th>التقريب</th><th>سقف التغيير اليومي</th></tr></thead><tbody>
    ${D.rules.map(r=>`<tr><td><b>${esc(r.category_name)}</b></td><td style="color:#10b981">${r.target_margin_pct}%</td><td>${r.min_floor_margin_pct}%</td><td>${r.wholesale_discount_pct}%</td><td>${r.rounding_step}</td><td>${r.max_daily_change_pct}%</td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:14px;text-align:center;color:var(--mut)">لم تُضف قواعد خاصة للتصنيفات بعد (تعمل القيم الافتراضية).</div>';

  // Batches & Instant Rollback
  document.getElementById('batchesArea').innerHTML = D.batches.map(b=>`
    <div class="lrow" style="border-color:${b.status==='applied'?'#10b981':'#64748b'}">
      <div>
        <div><b>${esc(b.batch_no)}</b> <span class="pill ${b.status==='applied'?'p-ok':'p-warn'}">${b.status==='applied'?'✅ مطبّقة':'⏪ تم التراجع'}</span> <span class="pill p-sky">${esc(b.mode)}</span></div>
        <small style="color:var(--mut)">الأصناف: ${b.items_count} • الصرف: ${b.old_usd_rate} ➔ ${b.new_usd_rate} • ${esc(b.created_at)} • ⛓️ #${esc((b.seal_hash||'').slice(0,8))}</small>
      </div>
      ${b.status==='applied'?`<button type="button" class="ibtn" style="background:#b91c1c;color:#fff;border-color:#fca5a5" onclick="rollbackBatch(${b.id},'${esc(b.batch_no)}')">⏪ تراجع ذري فوري</button>`:''}
    </div>`).join('') || '<div style="color:var(--mut);text-align:center">لا توجد دفعات تسعير منفذة بعد.</div>';

  document.getElementById('govArea').innerHTML = D.gov_alerts.map(a=>`
    <div class="lrow"><div><div>${esc(a.details)}</div><small style="color:var(--mut)">${esc(a.created_at)} • ⛓️ #${esc((a.seal_hash||'').slice(0,10))}</small></div><span class="pill ${a.severity==='critical'?'p-err':'p-ok'}">${esc(a.event_type)}</span></div>`).join('') || '<div style="color:var(--mut);text-align:center">سجل حوكمة التسعير نظيف.</div>';
}

function getSimParams(){
  return {
    mode: document.getElementById('pMode').value,
    category: document.getElementById('pCat').value,
    old_usd_rate: Number(document.getElementById('pOldFx').value || D.usd_rate || 2500),
    new_usd_rate: Number(document.getElementById('pNewFx').value || D.usd_rate || 2500),
    freight_pct: Number(document.getElementById('pFreight').value || 0),
    target_margin_pct: Number(document.getElementById('pMargin').value || 20),
    wholesale_disc_pct: Number(document.getElementById('pWhDisc').value || 6),
    floor_margin_pct: Number(document.getElementById('pFloorM').value || 8),
    rounding_step: Number(document.getElementById('pRound').value || 100),
    shift_pct: Number(document.getElementById('pShift').value || 0),
    update_global_fx: document.getElementById('pUpdFx').checked ? 1 : 0,
    manager_pin: document.getElementById('pPin').value.trim()
  };
}

async function runSimulation(){
  const p = getSimParams();
  p.action = 'simulate_batch';
  const j = await apiPost(p);
  if(!j.success){ toast(j.error||'فشلت المعاينة', true); return; }
  const s = j.simulation;
  document.getElementById('simCountBadge').textContent = 'شمل ' + s.count + ' صنفاً';
  const dp = document.getElementById('simDeltaPill');
  dp.textContent = 'أثر قيمة المخزون: ' + (s.net_val_delta_sdg >= 0 ? '+' : '') + fmt(s.net_val_delta_sdg);
  dp.className = 'pill ' + (s.below_cost_count > 0 ? 'p-err' : 'p-ok');

  const area = document.getElementById('simTableArea');
  if(!s.rows.length){ area.innerHTML='<div style="padding:14px;text-align:center;color:var(--mut)">لا توجد أصناف مطابقة لهذا الاختيار.</div>'; return; }
  area.innerHTML = `<table><thead><tr><th>الصنف</th><th>تكلفة الإحلال</th><th>القطاعي القديم</th><th>القطاعي الجديد</th><th>الجملة الجديد</th><th>الحد الأرضي PROS</th><th>التغيير</th><th>الهامش الجديد</th></tr></thead><tbody>
    ${s.rows.slice(0,120).map(r=>`<tr style="${r.below_cost?'background:rgba(239,68,68,.15)':''}">
      <td><b>${esc(r.name)}</b></td><td>${fmt(r.replacement_cost)}</td><td>${fmt(r.old_sell)}</td>
      <td style="color:#10b981"><b>${fmt(r.new_sell)}</b></td><td>${fmt(r.new_wholesale)}</td><td>${fmt(r.new_floor)}</td>
      <td style="color:${r.change_pct>=0?'#f59e0b':'#38bdf8'}">${r.change_pct>=0?'▲+':'▼'}${r.change_pct}%</td>
      <td style="color:${r.below_cost?'#ef4444':'#10b981'}">${r.new_margin_pct}%</td>
    </tr>`).join('')}
  </tbody></table>`;
  toast('✅ جاهز: تمت معاينة ' + s.count + ' صنفاً دون تعديل البيانات بعد');
}

async function applyPricingBatch(){
  if(!confirm('تأكيد تنفيذ دفعة التسعير الذرية وتحديث أسعار الكاشير والمخزن (مع حفظ لقطة التراجع الفوري)؟')) return;
  const p = getSimParams();
  p.action = 'apply_batch';
  const j = await apiPost(p);
  if(!j.success){ toast(j.error||'تم إيقاف الدفعة', true); return; }
  toast('✅ تم تحديث ' + j.applied_count + ' صنفاً ذرياً (' + j.batch_no + ')');
  const wb = document.getElementById('simWaBox');
  wb.classList.remove('hide');
  wb.innerHTML = `<span>📢 اكتملت الدفعة <b>${esc(j.batch_no)}</b> (${j.applied_count} صنف) — بث الأسعار الجديدة فوراً:</span><a class="ibtn" style="background:#059669;color:#fff;border-color:#34d399" target="_blank" href="${esc(j.wa_link)}">📲 إرسال قائمة الأسعار بالواتساب</a>`;
  document.getElementById('pPin').value = '';
  await loadData();
}

async function rollbackBatch(id, no){
  const pin = prompt('أدخل رمز المدير السري (Manager PIN) لتأكيد التراجع الذري عن الدفعة ' + no + ' (اتركه فارغاً إن لم يكن مفعّلاً):') ?? '';
  const j = await apiPost({ action:'rollback_batch', batch_id: id, manager_pin: pin.trim() });
  if(!j.success){ toast(j.error||'فشل التراجع', true); return; }
  toast('⏪ تم التراجع الذري بنجاح واستعادة أسعار ' + j.restored_count + ' صنفاً!');
  await loadData();
}

async function saveCategoryRule(){
  const j = await apiPost({
    action:'save_category_rule',
    category_name: document.getElementById('rCat').value.trim(),
    target_margin_pct: Number(document.getElementById('rTarget').value || 20),
    min_floor_margin_pct: Number(document.getElementById('rFloor').value || 8),
    wholesale_discount_pct: Number(document.getElementById('rWh').value || 6),
    rounding_step: Number(document.getElementById('rStep').value || 100),
    max_daily_change_pct: Number(document.getElementById('rCap').value || 35)
  });
  if(!j.success){ toast(j.error||'فشل الحفظ', true); return; }
  toast('✅ تم حفظ قاعدة تسعير التصنيف: ' + j.category_name);
  await loadData();
}

function quickRescueErosion(){ document.getElementById('pMode').value='rescue_erosion'; toggleModeFields(); showTab('sim'); runSimulation(); }
function quickMarkdown(){ document.getElementById('pMode').value='fefo_markdown'; toggleModeFields(); showTab('sim'); runSimulation(); }

loadData();
</script>
<script src="js/mobile-offline-5suite.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v230" defer></script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182" defer></script>
</body>
</html>
