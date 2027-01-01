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
<title>مصنعي — التصنيع الخفيف، الخلطات، وتقطيع المواد (15×1 AI) | السيطرة ERP</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
:root{--bg:#020617;--card:#0f172a;--card2:#17253d;--inp:#090f1f;--bdr:#334155;--txt:#ffffff;--mut:#94a3b8;--ok:#10b981;--gold:#f59e0b;--err:#ef4444;--sky:#0284c7;--vio:#8b5cf6;--bw:2px}
html[data-mode="light"]{--bg:#F1F5F9;--card:#FFFFFF;--card2:#E2E8F0;--inp:#FFFFFF;--bdr:#0f172a;--txt:#090400;--mut:#334155;--ok:#047857;--gold:#b45309;--err:#be123c;--sky:#0369a1;--vio:#6d28d9;--bw:2.4px}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif;-webkit-tap-highlight-color:transparent}
body{background:var(--bg);color:var(--txt);min-height:100dvh;font-weight:900;padding-bottom:84px}
.hdr{position:sticky;top:0;z-index:50;background:var(--card);border-bottom:var(--bw) solid var(--bdr);padding:9px 14px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:8px}
.gem{width:38px;height:38px;border-radius:11px;background:linear-gradient(135deg,#ec4899,#8b5cf6);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;box-shadow:0 0 14px rgba(236,72,153,.45)}
.ibtn{border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:6px 10px;font-size:.79rem;font-weight:900;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
.nav6{display:flex;gap:6px;overflow-x:auto;padding:8px 12px;background:var(--card2);border-bottom:var(--bw) solid var(--bdr);scrollbar-width:none}
.nav6::-webkit-scrollbar{display:none}
.ntab{border:var(--bw) solid var(--bdr);background:var(--card);color:var(--txt);border-radius:12px;padding:7px 12px;font-size:.8rem;font-weight:900;cursor:pointer;white-space:nowrap}
.ntab.on{background:linear-gradient(135deg,#db2777,#7c3aed);color:#fff;border-color:#f9a8d4}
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
.b-vio{background:linear-gradient(135deg,#db2777,#7c3aed);color:#fff}
.b-sky{background:linear-gradient(135deg,#0284c7,#0369a1);color:#fff}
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
    <div class="gem">🏭</div>
    <div>
      <div style="font-size:1.03rem">مصنعي — التصنيع الخفيف، الخلطات، وتقطيع المواد (15×1 AI)</div>
      <div style="font-size:.7rem;color:var(--mut)">تقطيع طولي 1D للحديد والألمنيوم • تقطيع 2D للألواح والخشب والأقمشة • خلطات BOM وخصم خامات مخزني ذرياً • كشف هدر الخامات فوق +10%</div>
    </div>
  </div>
  <div style="display:flex;gap:5px;flex-wrap:wrap">
    <button type="button" class="ibtn" id="curBtn" onclick="toggleCur()">ج.س ⇄ $</button>
    <a class="ibtn" href="mobile-makhzani.php" style="border-color:#8b5cf6;color:#a78bfa">📦 مخزني</a>
    <a class="ibtn" href="mobile-projects.php" style="border-color:#0284c7;color:#7dd3fc">🏗️ مشاريعي</a>
    <a class="ibtn" href="mobile-rentals.php" style="border-color:#14b8a6;color:#5eead4">🔑 إيجاراتي</a>
    <a class="ibtn" href="mobile-governance-center.php" style="border-color:#f59e0b;color:#fde68a">🛡️ الحوكمة</a>
    <a class="ibtn" href="magaiees_unified_dashboard.php?force_desktop=1">💻 اللابتوب</a>
    <a class="ibtn" href="mobile-dashboard.php">📱 الجوال</a>
    <button type="button" class="ibtn" onclick="toggleMode()">🌓</button>
  </div>
</header>

<nav class="nav6">
  <button type="button" class="ntab on" id="tb-wo" onclick="showTab('wo')">⚙️ تشغيل أمر تصنيع / خلطة (ACID)</button>
  <button type="button" class="ntab" id="tb-cut" onclick="showTab('cut')">✂️ محرك التقطيع الذكي (1D حديد / 2D ألواح وقماش)</button>
  <button type="button" class="ntab" id="tb-bom" onclick="showTab('bom')">🧪 بناء وصفة / خلطة جديدة (BOM)</button>
  <button type="button" class="ntab" id="tb-mrp" onclick="showTab('mrp')">🔮 محاكي MRP وتتبع التشغيلة</button>
  <button type="button" class="ntab" id="tb-hist" onclick="showTab('hist')">📜 سجل التشغيلات وخطط القص والحوكمة</button>
</nav>

<main class="wrap">
  <section class="kpis">
    <div class="kbox" style="border-color:#ec4899"><div class="kl">🧪 الوصفات المعتمدة (BOM)</div><div class="kv" id="kBom">0</div></div>
    <div class="kbox" style="border-color:#10b981"><div class="kl">⚙️ أوامر تصنيع مكتملة</div><div class="kv" id="kWo" style="color:var(--ok)">0</div></div>
    <div class="kbox" style="border-color:#38bdf8"><div class="kl">💎 إجمالي تكلفة التصنيع</div><div class="kv" id="kCost" style="color:var(--sky)">0</div></div>
    <div class="kbox" style="border-color:#ef4444"><div class="kl">🚨 إنذارات هدر خامات</div><div class="kv" id="kVar" style="color:var(--err)">0</div></div>
    <div class="kbox" style="border-color:#f59e0b"><div class="kl">✂️ خطط قص محفوظة</div><div class="kv" id="kCut" style="color:var(--gold)">0</div></div>
  </section>

  <!-- TAB 1: EXECUTE ATOMIC WORK ORDER (KATANA + UNLEASHED + MRPEASY) -->
  <section id="pane-wo" class="lst">
    <div class="card">
      <div class="chdr">
        <span>⚙️ تنفيذ أمر تصنيع / خلطة (يخصم الخامات ويدخل المنتج النهائي بتكلفته الحقيقية في «مخزني» ذرياً)</span>
        <span class="pill p-err">حظر التصنيع بالسالب + حظر هدر الخامات فوق +10% إلا بـ Manager PIN</span>
      </div>
      <div class="row4">
        <div><label>اختر الوصفة / الخلطة (BOM)</label><select id="woBom" onchange="renderWoPreview()"></select></div>
        <div><label>عدد الخلطات / الدفعات</label><input id="woBatches" type="number" step="0.5" min="0.1" value="1" oninput="renderWoPreview()"></div>
        <div><label>الكمية السليمة المنتجة فعلياً</label><input id="woGood" type="number" step="0.1" value="1"></div>
        <div><label>الكمية التالفة / الهالك</label><input id="woScrap" type="number" step="0.1" value="0"></div>
      </div>
      <div class="row4">
        <div><label>أجور العمالة المباشرة (ج.س)</label><input id="woLabor" type="number" value="0"></div>
        <div><label>كهرباء / مولد / مصاريف ورشة (ج.س)</label><input id="woOver" type="number" value="0"></div>
        <div><label>رقم التشغيلة + تاريخ الصلاحية (FEFO)</label><div style="display:grid;grid-template-columns:1fr 1fr;gap:4px"><input id="woLot" placeholder="LOT-01"><input id="woExp" type="date"></div></div>
        <div><label>رمز المدير السري (عند تجاوز هدر +10%)</label><input id="woPin" type="password" dir="ltr" maxlength="8" placeholder="PIN اختياري"></div>
      </div>
      <div id="woIngPreview" class="lst"></div>
      <button type="button" class="btn b-ok" onclick="executeWorkOrder()">🚀 تنفيذ أمر التصنيع وتحديث «مخزني» ومتوسط التكلفة ذرياً</button>
    </div>
    <div class="card">
      <div class="chdr"><span>🧪 بطاقات الوصفات الجاهزة وتوافر خاماتها في «مخزني» (Katana Stock Check)</span></div>
      <div id="bomsList" class="lst"></div>
    </div>
  </section>

  <!-- TAB 2: AI 1D BAR & 2D SHEET / FABRIC CUTTING OPTIMIZER -->
  <section id="pane-cut" class="lst hide">
    <div class="card">
      <div class="chdr">
        <span>✂️ محرك التقطيع الذكي بالذكاء الاصطناعي (تقليل هالك الحديد والألمنيوم والخشب والقماش حتى 15%)</span>
        <button type="button" class="ibtn" style="border-color:#10b981;color:#34d399" onclick="addCutRow()">➕ مقاس آخر</button>
      </div>
      <div class="row4">
        <div><label>نوع التقطيع</label>
          <select id="cutMode" onchange="toggleCutMode()">
            <option value="1d_bar">📏 تقطيع طولي 1D (حديد / ألمنيوم / مواسير / خشب)</option>
            <option value="2d_sheet">📐 تقطيع ألواح/قماش 2D (خشب MDF / صاج / زجاج / قماش)</option>
          </select>
        </div>
        <div><label>اسم الخامة</label><input id="cutMat" value="سيخ حديد / قطاع ألمنيوم 6 متر"></div>
        <div><label>طول × عرض الخامة (سم)</label><div style="display:grid;grid-template-columns:1fr 1fr;gap:4px"><input id="cutLen" type="number" value="600"><input id="cutWid" type="number" value="122" disabled style="opacity:.45"></div></div>
        <div><label>سماكة المنشار (مم) + سعر العود/اللوح (ج.س)</label><div style="display:grid;grid-template-columns:1fr 1.5fr;gap:4px"><input id="cutKerf" type="number" value="3"><input id="cutCost" type="number" value="45000"></div></div>
      </div>
      <div id="cutRows" class="lst"></div>
      <div class="row2">
        <button type="button" class="btn b-sky" onclick="runCutOptimizer(false)">✂️ احسب خطة القص المثالية (معاينة)</button>
        <button type="button" class="btn b-vio" onclick="runCutOptimizer(true)">💾 احسب واحفظ خطة القص بختم SHA-256</button>
      </div>
      <div id="cutOutput"></div>
    </div>
  </section>

  <!-- TAB 3: CREATE BOM / FORMULA -->
  <section id="pane-bom" class="card hide">
    <div class="chdr">
      <span>🧪 إنشاء وصفة تصنيع / خلطة جديدة (مواد خام ➔ منتج نهائي جاهز في مخزني)</span>
      <button type="button" class="ibtn" style="border-color:#10b981;color:#34d399" onclick="addBomIngRow()">➕ خامة أخرى</button>
    </div>
    <div class="row4">
      <div><label>اسم الوصفة / الخلطة</label><input id="bName" placeholder="مثال: باب حديد 2×1م / خلطة بسكويت 50 كجم"></div>
      <div><label>نوع التحويل</label>
        <select id="bType">
          <option value="formula_batch">🧪 خلطة / وصفة غذائية أو كيماوية</option>
          <option value="cutting_1d">📏 تقطيع وتجميع حديد / ألمنيوم</option>
          <option value="cutting_2d">📐 تقطيع نجارة / خشب / أقمشة</option>
          <option value="assembly">🧩 تجميع منتج مركّب</option>
        </select>
      </div>
      <div><label>المنتج النهائي في «مخزني»</label><select id="bOutSel"></select></div>
      <div><label>كمية الإنتاج المعيارية للخلطة</label><input id="bOutQty" type="number" step="0.1" value="1"></div>
    </div>
    <div class="row3">
      <div><label>أجر العمالة المعياري (ج.س)</label><input id="bLab" type="number" value="0"></div>
      <div><label>كهرباء / مولد / مصروف ورشة معياري (ج.س)</label><input id="bOvh" type="number" value="0"></div>
      <div><label>نسبة العائد القياسية Yield (%)</label><input id="bYld" type="number" value="100"></div>
    </div>
    <div id="bomIngRows" class="lst"></div>
    <button type="button" class="btn b-vio" onclick="createBom()">💾 اعتماد وحفظ الوصفة (BOM)</button>
  </section>

  <!-- TAB 4: WORLD-CLASS MRP SIMULATOR & BATCH/LOT TRACEABILITY -->
  <section id="pane-mrp" class="lst hide">
    <div class="card" style="border-color:#0284c7">
      <div class="chdr"><span>🔮 محاكي جاهزية المواد الخام (MRP — هل تكفي خامات مخزني لإنتاج X وحدة؟)</span></div>
      <div class="row3">
        <div><label>الوصفة (BOM)</label><select id="mrpBom"></select></div>
        <div><label>الكمية المستهدف إنتاجها</label><input id="mrpQty" type="number" step="1" min="1" value="10"></div>
        <div style="display:flex;align-items:end"><button type="button" class="btn b-sky" onclick="runMrpSim()">⚡ احسب الجاهزية والنواقص</button></div>
      </div>
      <div id="mrpResult" class="lst"></div>
    </div>
    <div class="card" style="border-color:#10b981">
      <div class="chdr"><span>🔎 خزنة تتبع التشغيلات والاستدعاء (Batch / Lot Traceability)</span></div>
      <div class="row2">
        <input id="lotQuery" dir="ltr" placeholder="أدخل رقم التشغيلة (مثال: LOT-261231)...">
        <button type="button" class="btn b-ok" onclick="runLotTrace()">🔎 تتبع التشغيلة وخاماتها</button>
      </div>
      <div id="lotResult" class="lst"></div>
    </div>
  </section>

  <!-- TAB 5: WORK ORDERS HISTORY & SAVED CUT PLANS -->
  <section id="pane-hist" class="lst hide">
    <div class="card">
      <div class="chdr"><span>⚙️ سجل أوامر التصنيع وتكلفة الوحدة الفعلية (مع عكس/تفكيك بـ PIN)</span></div>
      <div id="woTable" class="tbl-wrap"></div>
    </div>
    <div class="card">
      <div class="chdr"><span>✂️ خطط التقطيع المحفوظة</span></div>
      <div id="cutHistTable" class="tbl-wrap"></div>
    </div>
  </section>
</main>
<div class="toast" id="toast"></div>

<script>
window.TID = <?= (int)$activeTid ?>;
let D = { usd_rate: 2500, kpis: {}, items: [], boms: [], work_orders: [], cut_plans: [], gov_alerts: [] };
let CUR = 'SDG', LAST_MRP = null;
let BOM_INGS = [{ item_db_id: 0, item_name: '', std_qty: 1, unit_cost: 0 }];
let CUT_ROWS = [{ length_cm: 210, width_cm: 60, qty: 4 }, { length_cm: 140, width_cm: 40, qty: 6 }];

const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
function fmt(n){ const v = CUR === 'USD' ? (Number(n||0) / (D.usd_rate||2500)) : Number(n||0); return v.toLocaleString('en-US',{maximumFractionDigits:2}) + (CUR==='USD'?' $':' ج.س'); }
function toast(msg, err){ const t=document.getElementById('toast'); t.textContent=msg; t.style.borderColor=err?'#ef4444':'#10b981'; t.style.display='block'; clearTimeout(t._tm); t._tm=setTimeout(()=>t.style.display='none', 4500); }
function toggleMode(){ const n=document.documentElement.getAttribute('data-mode')==='light'?'dark':'light'; document.documentElement.setAttribute('data-mode',n); localStorage.setItem('magaies_takeed_mode',n); }
document.documentElement.setAttribute('data-mode', localStorage.getItem('magaies_takeed_mode') || 'dark');
function toggleCur(){ CUR = CUR === 'SDG' ? 'USD' : 'SDG'; document.getElementById('curBtn').textContent = CUR === 'USD' ? '$ ⇄ ج.س' : 'ج.س ⇄ $'; renderAll(); }
function showTab(id){ ['wo','cut','bom','mrp','hist'].forEach(k=>{ document.getElementById('pane-'+k).classList.toggle('hide', k!==id); document.getElementById('tb-'+k).classList.toggle('on', k===id); }); }

async function runMrpSim(){
  const bid = parseInt(document.getElementById('mrpBom').value || '0', 10);
  const qty = parseFloat(document.getElementById('mrpQty').value || '1') || 1;
  const j = await apiPost({ action: 'mrp_simulate', bom_id: bid, target_units: qty });
  if (!j.success) { toast(j.error || 'تعذر المحاكاة', true); return; }
  LAST_MRP = j;
  document.getElementById('mrpResult').innerHTML = `
    <div class="lrow" style="border-color:${j.can_produce_now?'#10b981':'#ef4444'}">
      <div><b>${j.can_produce_now?'✅ الخامات كافية 100% للإنتاج الفوري':'🚨 نقص خامات بالمخزن'}</b> • أقصى كمية يمكن إنتاجها الآن: <b style="color:#38bdf8">${j.max_producible_units}</b> • التكلفة التقديرية للوحدة: <b>${fmt(j.est_unit_cost_sdg)}</b></div>
      ${!j.can_produce_now ? `<button type="button" class="ibtn" style="border-color:#f59e0b;color:#fbbf24" onclick="createMrpRfq()">⚡ إنشاء RFQ شراء للنواقص (${fmt(j.est_shortage_purchase_cost)})</button>` : ''}
    </div>` + (j.ingredients || []).map(x => `<div class="lrow" style="border-color:${x.shortage_qty>0?'#ef4444':'#334155'}"><span>${esc(x.item_name)} — المطلوب: <b>${x.required_qty}</b> | المتاح: <b>${x.available_qty}</b></span><b style="color:${x.shortage_qty>0?'#ef4444':'#10b981'}">${x.shortage_qty>0?('نقص: '+x.shortage_qty):'متوفر ✓'}</b></div>`).join('');
}
async function createMrpRfq(){
  if (!LAST_MRP || !LAST_MRP.shortages?.length) return;
  const j = await apiPost({ action: 'mrp_create_rfq', bom_id: LAST_MRP.bom_id, title: 'نواقص تصنيع: ' + LAST_MRP.bom_name, shortages: LAST_MRP.shortages });
  if (j.success) toast('✅ تم إنشاء طلب عروض الأسعار ' + j.rfq_no + ' تلقائياً في الدرع الذكي للمشتريات!');
  else toast(j.error || 'تعذر الإنشاء', true);
}
async function runLotTrace(){
  const q = document.getElementById('lotQuery').value.trim();
  const r = await fetch('api/mfg_engine.php?action=trace_lot&lot=' + encodeURIComponent(q));
  const j = await r.json();
  if (!j.success) { toast(j.error || 'تعذر البحث', true); return; }
  document.getElementById('lotResult').innerHTML = (j.batches || []).map(b => `
    <div class="lrow" style="border-color:#10b981">
      <div><b>تشغيلة ${esc(b.batch_lot_no)}</b> • أمر ${esc(b.wo_no)} (${esc(b.bom_name)}) • منتج سليم: <b>${b.produced_good_qty}</b> • هالك: ${b.scrap_qty} • صلاحية: ${esc(b.expiry_date || '-')}
      <div style="font-size:.75rem;color:var(--mut)">الخامات المستهلكة: ${(b.raw_materials||[]).map(x=>`${esc(x.item_name)} (${x.actual_qty})`).join(' ، ')}</div></div>
      <span class="pill p-sky">#${esc(b.seal_hash || '')}</span>
    </div>`).join('') || '<div style="color:var(--mut);padding:10px">لا توجد تشغيلات مطابقة لهذا الرقم.</div>';
}

function toggleCutMode(){
  const is2d = document.getElementById('cutMode').value === '2d_sheet';
  document.getElementById('cutWid').disabled = !is2d;
  document.getElementById('cutWid').style.opacity = is2d ? '1' : '.45';
  document.getElementById('cutLen').value = is2d ? 244 : 600;
  document.getElementById('cutMat').value = is2d ? 'لوح خشب MDF 244×122 سم' : 'سيخ حديد / قطاع ألمنيوم 6 متر';
  renderCutRows();
}

async function apiPost(payload){
  const r = await fetch('api/mfg_engine.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
  return await r.json();
}

async function loadData(){
  try {
    const r = await fetch('api/mfg_engine.php?action=bootstrap');
    const j = await r.json();
    if(!j.success){ toast(j.error||'تعذر التحميل', true); return; }
    D = j;
    if(BOM_INGS.length === 1 && !BOM_INGS[0].item_db_id && D.items.length){
      BOM_INGS[0] = { item_db_id: D.items[0].db_id, item_name: D.items[0].name, std_qty: 1, unit_cost: D.items[0].cost };
    }
    renderAll();
  } catch(e){ toast('تعذر الاتصال بمحرك مصنعي', true); }
}

function renderAll(){
  const k = D.kpis || {};
  document.getElementById('kBom').textContent = k.boms_count || 0;
  document.getElementById('kWo').textContent = k.completed_wos || 0;
  document.getElementById('kCost').textContent = fmt(k.total_mfg_cost_sdg || 0);
  document.getElementById('kVar').textContent = k.variance_alerts || 0;
  document.getElementById('kCut').textContent = k.cut_plans_count || 0;

  const iOpts = D.items.map(i=>`<option value="${i.db_id}" data-name="${esc(i.name)}" data-cost="${i.cost}">${esc(i.name)} (رصيد: ${i.stock} • تكلفة: ${fmt(i.cost)})</option>`).join('') || '<option value="0">لا توجد أصناف بمخزني</option>';
  document.getElementById('bOutSel').innerHTML = iOpts;

  const wb = document.getElementById('woBom');
  const pv = wb.value;
  const bomOpts = D.boms.map(b=>`<option value="${b.id}">${esc(b.bom_code)} — ${esc(b.bom_name)} (ينتج ${b.std_output_qty} • تكلفة وحدة: ${fmt(b.est_unit_cogs_sdg)})</option>`).join('') || '<option value="0">أنشئ أول وصفة من تبويب 🧪</option>';
  wb.innerHTML = bomOpts;
  const mb = document.getElementById('mrpBom'); if (mb) mb.innerHTML = bomOpts;
  if(pv && D.boms.some(b=>String(b.id)===pv)) wb.value = pv;

  renderWoPreview();
  renderBomIngRows();
  renderCutRows();

  document.getElementById('bomsList').innerHTML = D.boms.map(b=>`
    <div class="lrow" style="border-color:${b.stock_ready?'#10b981':'#ef4444'}">
      <div>
        <div><b>${esc(b.bom_name)}</b> <span class="pill p-sky">${esc(b.bom_code)}</span> ${b.stock_ready?'<span class="pill p-ok">✅ الخامات متوفرة بمخزني</span>':'<span class="pill p-err">🚨 نقص خامات بمخزني</span>'}</div>
        <small style="color:var(--mut)">ينتج: ${b.std_output_qty} ${esc(b.output_unit)} من (${esc(b.output_item_name)}) • خامات: ${fmt(b.est_raw_cost_sdg)} • عمالة: ${fmt(b.std_labor_sdg)} • <b style="color:#10b981">تكلفة القطعة التقديرية: ${fmt(b.est_unit_cogs_sdg)}</b></small>
      </div>
    </div>`).join('') || '<div style="text-align:center;color:var(--mut);padding:12px">لم تُنشأ وصفات تصنيع بعد.</div>';

  document.getElementById('woTable').innerHTML = D.work_orders.length ? `<table><thead><tr><th>الأمر / التشغيلة</th><th>الوصفة</th><th>المنتج السليم / التالف</th><th>انحراف الخامات</th><th>تكلفة القطعة COGS</th><th>الإجمالي</th><th>إجراء</th></tr></thead><tbody>
    ${D.work_orders.map(w=>`<tr><td><b>${esc(w.wo_no)}</b><br><small>${esc(w.batch_lot_no)}</small></td><td>${esc(w.bom_name)}</td><td>${w.produced_good_qty} / <span style="color:#ef4444">${w.scrap_qty}</span></td><td style="color:${w.variance_flagged?'#ef4444':'#10b981'}">${w.variance_pct>0?'+':''}${w.variance_pct}%</td><td><b style="color:#10b981">${fmt(w.unit_cogs_sdg)}</b></td><td>${fmt(w.total_mfg_cost_sdg)}</td><td>${w.status==='completed'?`<button type="button" class="ibtn" style="border-color:#ef4444;color:#f87171" onclick="reverseWo(${w.id})">⏪ تفكيك/عكس</button>`:'<span class="pill p-warn">معكوس</span>'}</td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لا توجد أوامر تصنيع منفذة بعد.</div>';

  document.getElementById('cutHistTable').innerHTML = D.cut_plans.length ? `<table><thead><tr><th>الخطة</th><th>النوع / الخامة</th><th>الأعواد/الألواح المطلوبة</th><th>الاستغلال %</th><th>الهالك %</th><th>التكلفة</th></tr></thead><tbody>
    ${D.cut_plans.map(c=>`<tr><td><b>${esc(c.plan_no)}</b></td><td>${esc(c.cut_mode)} — ${esc(c.material_name)}</td><td><b>${c.bars_needed}</b></td><td style="color:#10b981"><b>${c.utilization_pct}%</b></td><td style="color:#ef4444">${c.waste_pct}%</td><td>${fmt(c.total_cost_sdg)}</td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لا توجد خطط قص محفوظة بعد.</div>';
}

function renderWoPreview(){
  const b = D.boms.find(x=>String(x.id)===String(document.getElementById('woBom').value));
  const box = document.getElementById('woIngPreview');
  if(!b){ box.innerHTML=''; return; }
  const bat = Math.max(0.1, Number(document.getElementById('woBatches').value||1));
  document.getElementById('woGood').value = Number((b.std_output_qty * bat).toFixed(3));
  document.getElementById('woLabor').value = Number((b.std_labor_sdg * bat).toFixed(2));
  document.getElementById('woOver').value = Number((b.std_overhead_sdg * bat).toFixed(2));
  box.innerHTML = (b.ingredients||[]).map((ig,idx)=>{
    const req = Number((ig.std_qty * bat).toFixed(4));
    const ok = (ig.item_db_id===0 || ig.live_stock >= req);
    return `<div class="lrow" style="border-color:${ok?'#334155':'#ef4444'}">
      <div><b>${esc(ig.item_name)}</b> — المعياري: ${req} | المتاح بمخزني: <b style="color:${ok?'#10b981':'#ef4444'}">${ig.live_stock}</b></div>
      <div style="display:flex;align-items:center;gap:6px"><small>المستهلك فعلياً:</small><input type="number" step="0.01" class="wo-act-inp" data-idx="${idx}" value="${req}" style="width:110px"></div>
    </div>`;
  }).join('');
}

function addBomIngRow(){ const f = D.items[0] || { db_id:0, name:'', cost:0 }; BOM_INGS.push({ item_db_id:f.db_id, item_name:f.name, std_qty:1, unit_cost:f.cost }); renderBomIngRows(); }
function renderBomIngRows(){
  const box = document.getElementById('bomIngRows');
  const opts = '<option value="0">— خامة خارجية —</option>' + D.items.map(i=>`<option value="${i.db_id}">${esc(i.name)} (رصيد: ${i.stock})</option>`).join('');
  box.innerHTML = BOM_INGS.map((ig,idx)=>`
    <div class="row4" style="align-items:end;background:var(--card2);padding:8px;border-radius:12px">
      <div><label>الخامة #${idx+1}</label><select onchange="pickBomIng(${idx},this.value)">${opts}</select></div>
      <div><label>الكمية المعيارية للخلطة</label><input type="number" step="0.01" value="${ig.std_qty}" onchange="BOM_INGS[${idx}].std_qty=Number(this.value||0)"></div>
      <div><label>تكلفة الوحدة (ج.س)</label><input type="number" value="${ig.unit_cost}" onchange="BOM_INGS[${idx}].unit_cost=Number(this.value||0)"></div>
      <div><button type="button" class="btn b-err" style="padding:8px" onclick="BOM_INGS.splice(${idx},1);renderBomIngRows()">🗑️ حذف</button></div>
    </div>`).join('');
  box.querySelectorAll('select').forEach((el,i)=>{ if(BOM_INGS[i]) el.value = String(BOM_INGS[i].item_db_id || 0); });
}
function pickBomIng(idx, dbId){
  const it = D.items.find(x=>String(x.db_id)===String(dbId));
  if(it) BOM_INGS[idx] = { item_db_id: it.db_id, item_name: it.name, std_qty: BOM_INGS[idx].std_qty||1, unit_cost: it.cost };
  renderBomIngRows();
}

function addCutRow(){ CUT_ROWS.push({ length_cm: 100, width_cm: 50, qty: 2 }); renderCutRows(); }
function renderCutRows(){
  const is2d = document.getElementById('cutMode').value === '2d_sheet';
  document.getElementById('cutRows').innerHTML = CUT_ROWS.map((r,idx)=>`
    <div class="row4" style="align-items:end;background:var(--card2);padding:8px;border-radius:12px">
      <div><label>الطول المطلوب (سم)</label><input type="number" value="${r.length_cm}" onchange="CUT_ROWS[${idx}].length_cm=Number(this.value||0)"></div>
      <div class="${is2d?'':'hide'}"><label>العرض المطلوب (سم)</label><input type="number" value="${r.width_cm}" onchange="CUT_ROWS[${idx}].width_cm=Number(this.value||0)"></div>
      <div><label>العدد المطلوب</label><input type="number" value="${r.qty}" onchange="CUT_ROWS[${idx}].qty=Number(this.value||1)"></div>
      <div><button type="button" class="btn b-err" style="padding:8px" onclick="CUT_ROWS.splice(${idx},1);renderCutRows()">🗑️ حذف</button></div>
    </div>`).join('');
}

async function runCutOptimizer(save){
  const j = await apiPost({
    action:'optimize_cut', cut_mode: document.getElementById('cutMode').value, material_name: document.getElementById('cutMat').value.trim(),
    stock_len_cm: Number(document.getElementById('cutLen').value||600), stock_wid_cm: Number(document.getElementById('cutWid').value||122),
    kerf_mm: Number(document.getElementById('cutKerf').value||3), unit_stock_cost_sdg: Number(document.getElementById('cutCost').value||0),
    cuts: CUT_ROWS, save_plan: save ? 1 : 0
  });
  if(!j.success){ toast(j.error||'فشل التقطيع', true); return; }
  const r = j.result;
  const layHtml = (r.mode==='1d_bar')
    ? r.layout.map(b=>`<div class="lrow"><b>عود #${b.bar_no}:</b> <span>[${b.cuts.join(' سم + ')} سم]</span> <span class="pill ${b.usable_offcut?'p-ok':'p-warn'}">باقي: ${b.remnant_cm} سم ${b.usable_offcut?'(فضلة صالحة!)':''}</span></div>`).join('')
    : r.layout.map(s=>`<div class="lrow"><b>لوح #${s.sheet_no}:</b> <span>${s.shelves.map(sf=>'صف('+sf.rects.join(', ')+')').join(' | ')}</span></div>`).join('');
  document.getElementById('cutOutput').innerHTML = `
    <div class="kpis" style="margin:8px 0">
      <div class="kbox" style="border-color:#38bdf8"><div class="kl">العدد المطلوب من الخام</div><div class="kv">${r.bars_needed}</div></div>
      <div class="kbox" style="border-color:#10b981"><div class="kl">نسبة الاستغلال</div><div class="kv" style="color:var(--ok)">${r.utilization_pct}%</div></div>
      <div class="kbox" style="border-color:#ef4444"><div class="kl">نسبة الهالك</div><div class="kv" style="color:var(--err)">${r.waste_pct}%</div></div>
      <div class="kbox" style="border-color:#f59e0b"><div class="kl">التكلفة الإجمالية</div><div class="kv" style="color:var(--gold)">${fmt(r.total_cost_sdg)}</div></div>
    </div><div class="lst">${layHtml}</div>`;
  toast(save ? ('✅ تم حفظ خطة القص ' + j.plan_no) : ('✂️ جاهز: تحتاج ' + r.bars_needed + ' فقط بنسبة استغلال ' + r.utilization_pct + '%'));
  if(save) await loadData();
}

async function createBom(){
  const sel = document.getElementById('bOutSel'); const opt = sel.options[sel.selectedIndex];
  const j = await apiPost({
    action:'create_bom', bom_name: document.getElementById('bName').value.trim(), mfg_type: document.getElementById('bType').value,
    output_item_db_id: Number(sel.value||0), output_item_name: (opt && opt.dataset.name) || document.getElementById('bName').value.trim(),
    std_output_qty: Number(document.getElementById('bOutQty').value||1), std_labor_sdg: Number(document.getElementById('bLab').value||0),
    std_overhead_sdg: Number(document.getElementById('bOvh').value||0), std_yield_pct: Number(document.getElementById('bYld').value||100),
    ingredients: BOM_INGS
  });
  if(!j.success){ toast(j.error||'فشل حفظ الوصفة', true); return; }
  toast('✅ تم اعتماد الوصفة ' + j.bom_code); document.getElementById('bName').value=''; await loadData(); showTab('wo');
}

async function executeWorkOrder(){
  const actual_qtys = {};
  document.querySelectorAll('.wo-act-inp').forEach(el=>{ actual_qtys[el.dataset.idx] = Number(el.value||0); });
  const j = await apiPost({
    action:'execute_work_order', bom_id: Number(document.getElementById('woBom').value||0), batches_count: Number(document.getElementById('woBatches').value||1),
    produced_good_qty: Number(document.getElementById('woGood').value||0), scrap_qty: Number(document.getElementById('woScrap').value||0),
    labor_cost_sdg: Number(document.getElementById('woLabor').value||0), overhead_cost_sdg: Number(document.getElementById('woOver').value||0),
    batch_lot_no: document.getElementById('woLot').value.trim(), expiry_date: document.getElementById('woExp').value,
    actual_qtys, manager_pin: document.getElementById('woPin').value.trim()
  });
  if(!j.success){ toast(j.error||'تم الحظر الوقائي', true); await loadData(); return; }
  toast('✅ اكتمل ' + j.wo_no + ' — تكلفة القطعة الجاهزة: ' + fmt(j.unit_cogs_sdg)); document.getElementById('woPin').value=''; await loadData();
}

async function reverseWo(id){
  const pin = prompt('أدخل رمز المدير السري (Manager PIN) لعكس/تفكيك أمر التصنيع واستعادة الخامات:') ?? '';
  const j = await apiPost({ action:'reverse_work_order', wo_id: id, manager_pin: pin.trim() });
  if(!j.success){ toast(j.error||'فشل العكس', true); return; }
  toast('⏪ تم تفكيك ' + j.wo_no + ' واستعادة الخامات لـ «مخزني»'); await loadData();
}

loadData();
</script>
<script src="js/mobile-offline-5suite.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v215" defer></script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182" defer></script>
</body>
</html>
