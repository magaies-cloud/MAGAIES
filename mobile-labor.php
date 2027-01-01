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
<title>أجور العمال — المقاولات والورش والأجرة بالقطعة والسُلف | السيطرة ERP</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
:root{--bg:#020617;--card:#0f172a;--card2:#17253d;--inp:#090f1f;--bdr:#334155;--txt:#ffffff;--mut:#94a3b8;--ok:#10b981;--gold:#f59e0b;--err:#ef4444;--sky:#0284c7;--vio:#8b5cf6;--bw:2px}
html[data-mode="light"]{--bg:#F1F5F9;--card:#FFFFFF;--card2:#E2E8F0;--inp:#FFFFFF;--bdr:#0f172a;--txt:#090400;--mut:#334155;--ok:#047857;--gold:#b45309;--err:#be123c;--sky:#0369a1;--vio:#6d28d9;--bw:2.4px}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif;-webkit-tap-highlight-color:transparent}
body{background:var(--bg);color:var(--txt);min-height:100dvh;font-weight:900;padding-bottom:84px}
.hdr{position:sticky;top:0;z-index:50;background:var(--card);border-bottom:var(--bw) solid var(--bdr);padding:9px 14px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:8px}
.gem{width:38px;height:38px;border-radius:11px;background:linear-gradient(135deg,#eab308,#ea580c);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;box-shadow:0 0 14px rgba(234,179,8,.45)}
.ibtn{border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:6px 10px;font-size:.79rem;font-weight:900;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
.nav6{display:flex;gap:6px;overflow-x:auto;padding:8px 12px;background:var(--card2);border-bottom:var(--bw) solid var(--bdr);scrollbar-width:none}
.nav6::-webkit-scrollbar{display:none}
.ntab{border:var(--bw) solid var(--bdr);background:var(--card);color:var(--txt);border-radius:12px;padding:7px 12px;font-size:.8rem;font-weight:900;cursor:pointer;white-space:nowrap}
.ntab.on{background:linear-gradient(135deg,#ca8a04,#ea580c);color:#fff;border-color:#fde047}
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
.b-gold{background:linear-gradient(135deg,#ca8a04,#ea580c);color:#fff}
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
    <div class="gem">👷</div>
    <div>
      <div style="font-size:1.03rem">أجور العمال — المقاولات والورش والتصنيع الخفيف (10×1 AI)</div>
      <div style="font-size:.7rem;color:var(--mut)">يومية • ساعة وإضافي 1.5x • أجرة بالقطعة والمتر مع فحص التالف • حظر السُلف المكشوفة (Homebase) • منع العامل الوهمي • صرفية الخميس الذرية</div>
    </div>
  </div>
  <div style="display:flex;gap:5px;flex-wrap:wrap">
    <button type="button" class="ibtn" id="curBtn" onclick="toggleCur()">ج.س ⇄ $</button>
    <a class="ibtn" href="mobile-jv.php" style="border-color:#6366f1;color:#a5b4fc">⚖️ الشراكات</a>
    <a class="ibtn" href="mobile-projects.php" style="border-color:#0284c7;color:#7dd3fc">🏗️ مشاريعي</a>
    <a class="ibtn" href="mobile-makhzani.php" style="border-color:#8b5cf6;color:#a78bfa">📦 مخزني</a>
    <a class="ibtn" href="mobile-governance-center.php" style="border-color:#f59e0b;color:#fde68a">🛡️ الحوكمة</a>
    <a class="ibtn" href="magaiees_unified_dashboard.php?force_desktop=1">💻 اللابتوب</a>
    <a class="ibtn" href="mobile-dashboard.php">📱 الجوال</a>
    <button type="button" class="ibtn" onclick="toggleMode()">🌓</button>
  </div>
</header>

<nav class="nav6">
  <button type="button" class="ntab on" id="tb-pay" onclick="showTab('pay')">💰 الصافي وصرفية الأسبوع (الخميس)</button>
  <button type="button" class="ntab" id="tb-work" onclick="showTab('work')">⏱️ تسجيل الحضور / القطع / التأخير</button>
  <button type="button" class="ntab" id="tb-adv" onclick="showTab('adv')">💸 السُلف والمسحوبات الأسبوعية</button>
  <button type="button" class="ntab" id="tb-proj" onclick="showTab('proj')">🏗️ تكلفة العمالة للمشاريع والورش</button>
  <button type="button" class="ntab" id="tb-reg" onclick="showTab('reg')">➕ تسجيل عامل / صنايعي جديد</button>
</nav>

<main class="wrap">
  <section class="kpis">
    <div class="kbox" style="border-color:#f59e0b"><div class="kl">👷 عدد العمال النشطين</div><div class="kv" id="kWrk">0</div></div>
    <div class="kbox" style="border-color:#38bdf8"><div class="kl">📋 يوميات غير مصفّاة</div><div class="kv" id="kEarn" style="color:var(--sky)">0</div></div>
    <div class="kbox" style="border-color:#ef4444"><div class="kl">💸 السُلف والمسحوبات المفتوحة</div><div class="kv" id="kAdv" style="color:var(--err)">0</div></div>
    <div class="kbox" style="border-color:#10b981"><div class="kl">💰 صافي الصرفية المستحق الآن</div><div class="kv" id="kNet" style="color:var(--ok)">0</div></div>
    <div class="kbox" style="border-color:#8b5cf6"><div class="kl">⚠️ قطع تالفة/مرفوضة</div><div class="kv" id="kDef" style="color:var(--vio)">0</div></div>
  </section>

  <!-- TAB 1: LIVE NET BALANCES + BULK CREW CHECK-IN + THURSDAY ATOMIC PAY RUN -->
  <section id="pane-pay" class="lst">
    <div class="card">
      <div class="chdr">
        <span>💰 أرصدة العمال الحية (الاستحقاق - السُلف = الصافي) + تصفية الخميس الذرية</span>
        <div style="display:flex;gap:6px;flex-wrap:wrap">
          <button type="button" class="ibtn" style="background:#0284c7;color:#fff;border-color:#7dd3fc" onclick="bulkCheckInAll()">✅ تحضير جماعي لكل العمال اليوم (بلمسة)</button>
          <button type="button" class="ibtn" style="background:#059669;color:#fff;border-color:#34d399" onclick="settlePayroll(0)">💰 صرف وتصفية الجميع (صرفية الخميس)</button>
        </div>
      </div>
      <div id="workersCards" class="lst"></div>
    </div>
    <div class="card">
      <div class="chdr"><span>📜 أحدث تصفيات الصرفيات المقفلة (SHA-256)</span></div>
      <div id="settleTable" class="tbl-wrap"></div>
    </div>
  </section>

  <!-- TAB 2: ATTENDANCE / HOURLY OVERTIME / PIECE-RATE QC / PRODUCTION DELAY -->
  <section id="pane-work" class="lst hide">
    <div class="card">
      <div class="chdr">
        <span>⏱️ تسجيل عمل يومي / ساعة وإضافي / أجرة بالقطعة والمتر مع فحص التالف وخصم التأخير</span>
        <span class="pill p-err">حظر تلقائي لتكرار حضور العامل في نفس اليوم (منع العامل الوهمي)</span>
      </div>
      <div class="row4">
        <div><label>العامل / الصنايعي</label><select id="wSel" onchange="syncWorkerModel()"></select></div>
        <div><label>تاريخ العمل</label><input id="wDate" type="date"></div>
        <div><label>المشروع / الورشة / الطلبية</label><input id="wProj" placeholder="مثال: موقع الخرطوم / ورشة الحدادة"></div>
        <div><label>نظام الاحتساب</label>
          <select id="wModel">
            <option value="daily">📅 يومية ثابتة</option>
            <option value="piece_rate">🧱 أجرة بالقطعة / المتر (مع فحص التالف)</option>
            <option value="hourly">⏱️ بالساعة + إضافي</option>
            <option value="lump_sum">📦 مقطوعية / مقاولة مهمة</option>
          </select>
        </div>
      </div>
      <div class="row4">
        <div><label>نسبة اليوم (1=كامل | 0.5=نصف)</label><input id="wFrac" type="number" step="0.25" value="1"></div>
        <div><label>ساعات عادية / ساعات إضافي</label><div style="display:grid;grid-template-columns:1fr 1fr;gap:4px"><input id="wHReg" type="number" value="8" title="عادي"><input id="wHOt" type="number" value="0" title="إضافي"></div></div>
        <div><label>قطع سليمة / قطع تالفة (QC)</label><div style="display:grid;grid-template-columns:1fr 1fr;gap:4px"><input id="wPGood" type="number" value="0" title="سليم"><input id="wPDef" type="number" value="0" title="تالف"></div></div>
        <div><label>تأخير (دقيقة) / خصم تأخير (ج.س)</label><div style="display:grid;grid-template-columns:1fr 1fr;gap:4px"><input id="wDMin" type="number" value="0" title="دقائق"><input id="wDPen" type="number" value="0" title="خصم ج.س"></div></div>
      </div>
      <div class="row2">
        <div><label>مبلغ المقطوعية أو أجر معدل (اختياري)</label><input id="wLump" type="number" value="0" placeholder="اتركه 0 لاستخدام أجر العامل المسجل"></div>
        <div><label>ملاحظات المشرف</label><input id="wNotes" placeholder="تفاصيل الإنتاج أو الموقع"></div>
      </div>
      <button type="button" class="btn b-gold" onclick="submitWork()">💾 تسجيل اليومية / الإنتاج بختم ذري</button>
    </div>
    <div class="card">
      <div class="chdr"><span>📋 أحدث سجل اليوميات والإنتاج</span></div>
      <div id="logsTable" class="tbl-wrap"></div>
    </div>
  </section>

  <!-- TAB 3: WEEKLY ADVANCES & DRAWINGS WITH HOMEBASE EARNED-CAP GUARD -->
  <section id="pane-adv" class="lst hide">
    <div class="card">
      <div class="chdr">
        <span>💸 تسجيل سُلفة نقدية أو مسحوبات أسبوعية للعامل</span>
        <span class="pill p-err">حظر تلقائي لأي سلفة تتجاوز استحقاق العامل الفعلي إلا بـ Manager PIN!</span>
      </div>
      <div class="row4">
        <div><label>العامل</label><select id="aSel"></select></div>
        <div><label>نوع السحب</label>
          <select id="aType">
            <option value="cash_advance">💵 سُلفة نقدية (تُخصم الخميس)</option>
            <option value="meals_transport">🍲 منصرف وجبات / مواصلات</option>
            <option value="tool_deduct">🔧 خصم تلف عدة / خامة</option>
          </select>
        </div>
        <div><label>المبلغ (ج.س)</label><input id="aAmt" type="number" value="0"></div>
        <div><label>رمز المدير السري (عند تجاوز الاستحقاق فقط)</label><input id="aPin" type="password" dir="ltr" maxlength="8" placeholder="PIN اختياري"></div>
      </div>
      <div class="row2">
        <div><label>ملاحظة</label><input id="aNotes" placeholder="مثال: سلفة منتصف الأسبوع"></div>
        <div style="display:flex;align-items:end"><button type="button" class="btn b-ok" onclick="submitAdvance()">💸 قيد السُلفة على حساب العامل</button></div>
      </div>
    </div>
    <div class="card">
      <div class="chdr"><span>📜 سجل السُلف والمسحوبات</span></div>
      <div id="advTable" class="tbl-wrap"></div>
    </div>
  </section>

  <!-- TAB 4: PROCORE PROJECT & WORKSHOP LABOR COSTING -->
  <section id="pane-proj" class="lst hide">
    <div class="card">
      <div class="chdr"><span>🏗️ إجمالي تكلفة العمالة والإنتاجية حسب كل مشروع أو ورشة (ClockShark + Procore)</span></div>
      <div id="projTable" class="tbl-wrap"></div>
    </div>
    <div class="card">
      <div class="chdr"><span>⛓️ سجل إنذارات حوكمة العمالة والسُلف (SHA-256)</span></div>
      <div id="govAlertsArea" class="lst"></div>
    </div>
  </section>

  <!-- TAB 5: REGISTER WORKER -->
  <section id="pane-reg" class="card hide">
    <div class="chdr"><span>➕ تسجيل عامل / صنايعي جديد في منظومة أجور العمال</span></div>
    <div class="row4">
      <div><label>اسم العامل / الصنايعي</label><input id="rName" placeholder="مثال: الأسطى طارق النجار"></div>
      <div><label>المهنة / التخصص</label><input id="rTrade" value="صنايعي"></div>
      <div><label>رقم الواتساب (لقسيمة الخميس)</label><input id="rPhone" dir="ltr" placeholder="2499..."></div>
      <div><label>نظام الأجر الأساسي</label>
        <select id="rModel">
          <option value="daily">📅 يومية ثابتة</option>
          <option value="piece_rate">🧱 بالقطعة / المتر</option>
          <option value="hourly">⏱️ بالساعة</option>
          <option value="lump_sum">📦 مقطوعية</option>
        </select>
      </div>
    </div>
    <div class="row4">
      <div><label>قيمة اليومية / الساعة / القطعة (ج.س)</label><input id="rRate" type="number" value="0"></div>
      <div><label>معامل الإضافي (مثلاً 1.5)</label><input id="rOt" type="number" step="0.25" value="1.5"></div>
      <div><label>وحدة القطعة (قطعة/متر/طوبة)</label><input id="rUnit" value="قطعة"></div>
      <div><label>المشروع / الورشة الافتراضية</label><input id="rProj" value="الورشة الرئيسية"></div>
    </div>
    <button type="button" class="btn b-ok" onclick="saveWorker()">💾 حفظ العامل في السجل</button>
  </section>
</main>
<div class="toast" id="toast"></div>

<script>
window.TID = <?= (int)$activeTid ?>;
let D = { usd_rate: 2500, kpis: {}, workers: [], projects: [], logs: [], advances: [], settlements: [], gov_alerts: [] };
let CUR = 'SDG';

const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
function fmt(n){ const v = CUR === 'USD' ? (Number(n||0) / (D.usd_rate||2500)) : Number(n||0); return v.toLocaleString('en-US',{maximumFractionDigits:2}) + (CUR==='USD'?' $':' ج.س'); }
function toast(msg, err){ const t=document.getElementById('toast'); t.textContent=msg; t.style.borderColor=err?'#ef4444':'#10b981'; t.style.display='block'; clearTimeout(t._tm); t._tm=setTimeout(()=>t.style.display='none', 4500); }
function toggleMode(){ const n=document.documentElement.getAttribute('data-mode')==='light'?'dark':'light'; document.documentElement.setAttribute('data-mode',n); localStorage.setItem('magaies_takeed_mode',n); }
document.documentElement.setAttribute('data-mode', localStorage.getItem('magaies_takeed_mode') || 'dark');
function toggleCur(){ CUR = CUR === 'SDG' ? 'USD' : 'SDG'; document.getElementById('curBtn').textContent = CUR === 'USD' ? '$ ⇄ ج.س' : 'ج.س ⇄ $'; renderAll(); }
function showTab(id){ ['pay','work','adv','proj','reg'].forEach(k=>{ document.getElementById('pane-'+k).classList.toggle('hide', k!==id); document.getElementById('tb-'+k).classList.toggle('on', k===id); }); }
document.getElementById('wDate').value = new Date().toISOString().slice(0,10);

async function apiPost(payload){
  const r = await fetch('api/labor_engine.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
  return await r.json();
}

async function loadData(){
  try {
    const r = await fetch('api/labor_engine.php?action=bootstrap');
    const j = await r.json();
    if(!j.success){ toast(j.error||'تعذر التحميل', true); return; }
    D = j;
    renderAll();
  } catch(e){ toast('تعذر الاتصال بمحرك أجور العمال', true); }
}

const mdlLbl = m => ({daily:'يومية',hourly:'ساعة',piece_rate:'بالقطعة',lump_sum:'مقطوعية'}[m]||m);

function renderAll(){
  const k = D.kpis || {};
  document.getElementById('kWrk').textContent = k.workers_count || 0;
  document.getElementById('kEarn').textContent = fmt(k.unpaid_earned_sdg || 0);
  document.getElementById('kAdv').textContent = fmt(k.open_advances_sdg || 0);
  document.getElementById('kNet').textContent = fmt(k.net_payroll_due_sdg || 0);
  document.getElementById('kDef').textContent = k.defects_count || 0;

  const opts = D.workers.map(w=>`<option value="${w.id}">${esc(w.worker_name)} (${esc(w.trade_role)} • ${mdlLbl(w.pay_model)} ${fmt(w.base_rate_sdg)}) — صافي: ${fmt(w.net_due_now_sdg)}</option>`).join('') || '<option value="">سجّل عاملاً أولاً من تبويب ➕</option>';
  ['wSel','aSel'].forEach(id=>{ const el=document.getElementById(id); const pv=el.value; el.innerHTML=opts; if(pv && D.workers.some(x=>String(x.id)===pv)) el.value=pv; });
  syncWorkerModel();

  document.getElementById('workersCards').innerHTML = D.workers.map(w=>`
    <div class="lrow" style="border-color:${w.net_due_now_sdg<0?'#ef4444':(w.net_due_now_sdg>0?'#10b981':'#334155')}">
      <div style="display:grid;gap:3px">
        <div><b>${esc(w.worker_name)}</b> <span class="pill p-sky">${esc(w.trade_role)} • ${mdlLbl(w.pay_model)}</span> <span class="pill ${w.quality_pct>=90?'p-ok':'p-warn'}">🤖 جودة AI: ${w.quality_pct}%</span></div>
        <small style="color:var(--mut)">المشروع: ${esc(w.default_project)} • مستحق غير مصفّى (${w.unpaid_logs}): <b>${fmt(w.net_earned_sdg)}</b> • سُلف مفتوحة: <b style="color:#ef4444">-${fmt(w.open_advances_sdg)}</b> • <b style="color:#10b981">الصافي الآن: ${fmt(w.net_due_now_sdg)}</b></small>
      </div>
      <div style="display:flex;gap:5px;flex-wrap:wrap">
        <button type="button" class="ibtn" style="border-color:#10b981;color:#34d399" onclick="settlePayroll(${w.id})">💰 تصفية وصرف</button>
      </div>
    </div>`).join('') || '<div style="text-align:center;color:var(--mut);padding:14px">سجّل عمالك وصنايعيتك من تبويب ➕ للبدء فوراً.</div>';

  document.getElementById('logsTable').innerHTML = D.logs.length ? `<table><thead><tr><th>التاريخ</th><th>العامل</th><th>المشروع</th><th>النظام</th><th>التفاصيل</th><th>خصم تأخير</th><th>الصافي</th><th>الحالة</th></tr></thead><tbody>
    ${D.logs.map(l=>`<tr><td>${esc(l.work_date)}</td><td><b>${esc(l.worker_name)}</b></td><td>${esc(l.project_site)}</td><td>${mdlLbl(l.pay_model)}</td><td>${l.pay_model==='piece_rate'?(l.pieces_good+' سليم / '+l.pieces_defective+' تالف'):(l.day_fraction+' يوم'+(Number(l.hours_overtime)>0?' + '+l.hours_overtime+'س إضافي':''))}</td><td style="color:#ef4444">${Number(l.delay_penalty_sdg)>0?('-'+fmt(l.delay_penalty_sdg)):'0'}</td><td><b>${fmt(l.net_earned_sdg)}</b></td><td>${l.settlement_id>0?'<span class="pill p-ok">✅ مصفّى</span>':'<span class="pill p-warn">معلّق</span>'}</td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لا توجد يوميات مسجلة بعد.</div>';

  document.getElementById('advTable').innerHTML = D.advances.length ? `<table><thead><tr><th>التاريخ</th><th>العامل</th><th>النوع</th><th>المبلغ</th><th>الحالة</th></tr></thead><tbody>
    ${D.advances.map(a=>`<tr><td>${esc(a.adv_date)}</td><td><b>${esc(a.worker_name)}</b></td><td>${esc(a.adv_type)}</td><td style="color:#ef4444"><b>${fmt(a.amount_sdg)}</b></td><td>${a.settlement_id>0?'<span class="pill p-ok">✅ مخصوم</span>':'<span class="pill p-warn">مفتوح</span>'}</td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لا توجد سُلف مسجلة بعد.</div>';

  document.getElementById('projTable').innerHTML = D.projects.length ? `<table><thead><tr><th>المشروع / الورشة</th><th>عدد العمال</th><th>السجلات</th><th>القطع السليمة</th><th>التالف</th><th>إجمالي تكلفة الأجور</th></tr></thead><tbody>
    ${D.projects.map(p=>`<tr><td><b>${esc(p.project_site)}</b></td><td>${p.workers_cnt}</td><td>${p.logs_cnt}</td><td>${p.total_pieces}</td><td style="color:#ef4444">${p.total_defects}</td><td><b style="color:#10b981">${fmt(p.total_labor_sdg)}</b></td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">تظهر تكلفة العمالة لكل مشروع أو ورشة تلقائياً.</div>';

  document.getElementById('settleTable').innerHTML = D.settlements.length ? `<table><thead><tr><th>الصرفية</th><th>العامل</th><th>الاستحقاق</th><th>السُلف المخصومة</th><th>الصافي المدفوع</th><th>الختم</th></tr></thead><tbody>
    ${D.settlements.map(s=>`<tr><td><b>${esc(s.run_no)}</b><br><small>${esc(s.period_label)}</small></td><td>${esc(s.worker_name)}</td><td>${fmt(s.gross_earned_sdg)}</td><td style="color:#ef4444">-${fmt(s.advances_deducted_sdg)}</td><td style="color:#10b981"><b>${fmt(s.net_paid_sdg)}</b></td><td><small>#${esc((s.seal_hash||'').slice(0,8))}</small></td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لا توجد صرفيات مصفّاة بعد.</div>';

  document.getElementById('govAlertsArea').innerHTML = D.gov_alerts.map(a=>`<div class="lrow" style="border-color:${a.severity==='critical'?'#ef4444':'#334155'}"><div><div>${esc(a.details)}</div><small style="color:var(--mut)">${esc(a.created_at)} • ⛓️ #${esc((a.seal_hash||'').slice(0,10))}</small></div><span class="pill ${a.severity==='critical'?'p-err':'p-ok'}">${esc(a.event_type)}</span></div>`).join('') || '<div style="text-align:center;color:var(--mut)">سجل حوكمة العمالة نظيف 100%.</div>';
}

function syncWorkerModel(){
  const w = D.workers.find(x=>String(x.id)===String(document.getElementById('wSel').value));
  if(w){ document.getElementById('wModel').value = w.pay_model; document.getElementById('wProj').value = w.default_project; }
}

async function saveWorker(){
  const j = await apiPost({
    action:'save_worker', worker_name: document.getElementById('rName').value.trim(), trade_role: document.getElementById('rTrade').value.trim(),
    phone: document.getElementById('rPhone').value.trim(), pay_model: document.getElementById('rModel').value,
    base_rate_sdg: Number(document.getElementById('rRate').value||0), overtime_mult: Number(document.getElementById('rOt').value||1.5),
    piece_unit: document.getElementById('rUnit').value.trim(), default_project: document.getElementById('rProj').value.trim()
  });
  if(!j.success){ toast(j.error||'فشل الحفظ', true); return; }
  toast('✅ تم تسجيل العامل بنجاح'); document.getElementById('rName').value=''; await loadData(); showTab('pay');
}

async function submitWork(){
  const j = await apiPost({
    action:'log_work', worker_id: Number(document.getElementById('wSel').value||0), work_date: document.getElementById('wDate').value,
    project_site: document.getElementById('wProj').value.trim(), pay_model: document.getElementById('wModel').value,
    day_fraction: Number(document.getElementById('wFrac').value||1), hours_regular: Number(document.getElementById('wHReg').value||8),
    hours_overtime: Number(document.getElementById('wHOt').value||0), pieces_good: Number(document.getElementById('wPGood').value||0),
    pieces_defective: Number(document.getElementById('wPDef').value||0), delay_minutes: Number(document.getElementById('wDMin').value||0),
    delay_penalty_sdg: Number(document.getElementById('wDPen').value||0), lump_amount_sdg: Number(document.getElementById('wLump').value||0),
    notes: document.getElementById('wNotes').value.trim()
  });
  if(!j.success){ toast(j.error||'تم الحظر', true); await loadData(); return; }
  toast('✅ تم تسجيل الاستحقاق: ' + fmt(j.net_earned_sdg) + (j.high_defect_warn ? ' ⚠️ نسبة تالف عالية!' : ''), !!j.high_defect_warn);
  await loadData();
}

async function bulkCheckInAll(){
  const ids = D.workers.filter(w=>w.status==='active').map(w=>w.id);
  if(!ids.length){ toast('سجّل عمالاً أولاً', true); return; }
  const j = await apiPost({ action:'bulk_checkin', worker_ids: ids, work_date: new Date().toISOString().slice(0,10), day_fraction: 1 });
  if(!j.success){ toast(j.error||'فشل التحضير', true); return; }
  toast('✅ تم تحضير ' + j.checked_in + ' عامل بلمسة واحدة (تجاوز المكرر: ' + j.skipped_duplicate + ')');
  await loadData();
}

async function submitAdvance(){
  const j = await apiPost({
    action:'log_advance', worker_id: Number(document.getElementById('aSel').value||0), adv_type: document.getElementById('aType').value,
    amount_sdg: Number(document.getElementById('aAmt').value||0), manager_pin: document.getElementById('aPin').value.trim(),
    notes: document.getElementById('aNotes').value.trim()
  });
  if(!j.success){ toast(j.error||'تم الحظر الوقائي', true); await loadData(); return; }
  toast('✅ تم قيد السُلفة — الرصيد الصافي المتبقي للعامل: ' + fmt(j.new_due_now_sdg));
  document.getElementById('aAmt').value='0'; document.getElementById('aPin').value=''; await loadData();
}

async function settlePayroll(wid){
  const pin = prompt('أدخل رمز المدير السري (Manager PIN) لاعتماد تصفية وصرف الأجور (اتركه فارغاً إن لم يكن مفعّلاً):') ?? '';
  const j = await apiPost({ action:'settle_payroll', worker_id: wid, manager_pin: pin.trim() });
  if(!j.success){ toast(j.error||'تعذرت التصفية', true); return; }
  toast('💰 تم إقفال الصرفية لـ ' + j.settled_workers + ' عامل بإجمالي صافي: ' + fmt(j.total_net_paid_sdg));
  if(j.slips && j.slips.length === 1 && j.slips[0].wa_link && confirm('هل تود فتح قسيمة التصفية لإرسالها للعامل بالواتساب؟')) window.open(j.slips[0].wa_link, '_blank');
  await loadData();
}

loadData();
</script>
<script src="js/mobile-offline-5suite.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v223" defer></script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182" defer></script>
</body>
</html>
