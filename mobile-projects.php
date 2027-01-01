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
<title>مشاريعي — تكاليف المشاريع والمقاولات والمستخلصات (10×1 AI) | السيطرة ERP</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
:root{--bg:#020617;--card:#0f172a;--card2:#17253d;--inp:#090f1f;--bdr:#334155;--txt:#ffffff;--mut:#94a3b8;--ok:#10b981;--gold:#f59e0b;--err:#ef4444;--sky:#0284c7;--vio:#8b5cf6;--bw:2px}
html[data-mode="light"]{--bg:#F1F5F9;--card:#FFFFFF;--card2:#E2E8F0;--inp:#FFFFFF;--bdr:#0f172a;--txt:#090400;--mut:#334155;--ok:#047857;--gold:#b45309;--err:#be123c;--sky:#0369a1;--vio:#6d28d9;--bw:2.4px}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif;-webkit-tap-highlight-color:transparent}
body{background:var(--bg);color:var(--txt);min-height:100dvh;font-weight:900;padding-bottom:84px}
.hdr{position:sticky;top:0;z-index:50;background:var(--card);border-bottom:var(--bw) solid var(--bdr);padding:9px 14px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:8px}
.gem{width:38px;height:38px;border-radius:11px;background:linear-gradient(135deg,#0284c7,#6366f1);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;box-shadow:0 0 14px rgba(2,132,199,.45)}
.ibtn{border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:6px 10px;font-size:.79rem;font-weight:900;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
.nav6{display:flex;gap:6px;overflow-x:auto;padding:8px 12px;background:var(--card2);border-bottom:var(--bw) solid var(--bdr);scrollbar-width:none}
.nav6::-webkit-scrollbar{display:none}
.ntab{border:var(--bw) solid var(--bdr);background:var(--card);color:var(--txt);border-radius:12px;padding:7px 12px;font-size:.8rem;font-weight:900;cursor:pointer;white-space:nowrap}
.ntab.on{background:linear-gradient(135deg,#0284c7,#4f46e5);color:#fff;border-color:#93c5fd}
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
    <div class="gem">🏗️</div>
    <div>
      <div style="font-size:1.03rem">مشاريعي — تكاليف المشاريع والمقاولات والمستخلصات (10×1 AI)</div>
      <div style="font-size:.7rem;color:var(--mut)">المقايسة BOQ • مواد + سحب تلقائي لأجور العمال • مقاولي الباطن وحجز الضمان • أوامر التغيير • مستخلصات المالك • رادار AI EAC</div>
    </div>
  </div>
  <div style="display:flex;gap:5px;flex-wrap:wrap">
    <button type="button" class="ibtn" id="curBtn" onclick="toggleCur()">ج.س ⇄ $</button>
    <a class="ibtn" href="mobile-labor.php" style="border-color:#eab308;color:#fde047">👷 أجور العمال</a>
    <a class="ibtn" href="mobile-makhzani.php" style="border-color:#8b5cf6;color:#a78bfa">📦 مخزني</a>
    <a class="ibtn" href="mobile-mfg.php" style="border-color:#ec4899;color:#f9a8d4">🏭 مصنعي</a>
    <a class="ibtn" href="mobile-governance-center.php" style="border-color:#f59e0b;color:#fde68a">🛡️ الحوكمة</a>
    <a class="ibtn" href="magaiees_unified_dashboard.php?force_desktop=1">💻 اللابتوب</a>
    <a class="ibtn" href="mobile-dashboard.php">📱 الجوال</a>
    <button type="button" class="ibtn" onclick="toggleMode()">🌓</button>
  </div>
</header>

<div style="background:var(--card2);padding:8px 14px;border-bottom:var(--bw) solid var(--bdr);display:flex;align-items:center;gap:8px;flex-wrap:wrap">
  <span style="font-size:.82rem;color:var(--mut)">🏗️ المشروع النشط:</span>
  <select id="projSel" onchange="renderActive()" style="width:auto;min-width:250px"></select>
  <button type="button" class="ibtn" style="border-color:#10b981;color:#34d399" onclick="showTab('new')">➕ فتح مشروع / عمارة</button>
  <a id="waOwnerBtn" class="ibtn" target="_blank" style="border-color:#10b981;color:#34d399;display:none">📲 كشف المالك واتساب</a>
  <button type="button" class="ibtn" style="border-color:#ef4444;color:#f87171" onclick="closeProject()">🔒 إغلاق وتسليم المشروع</button>
</div>

<nav class="nav6">
  <button type="button" class="ntab on" id="tb-ov" onclick="showTab('ov')">🤖 موقف المشروع والربحية AI EAC</button>
  <button type="button" class="ntab" id="tb-exp" onclick="showTab('exp')">🧱 صرف مواد / معدات / مقاول باطن</button>
  <button type="button" class="ntab" id="tb-own" onclick="showTab('own')">💵 مقبوضات المالك وأوامر التغيير</button>
  <button type="button" class="ntab" id="tb-sub" onclick="showTab('sub')">🔧 عقود مقاولي الباطن والضمان</button>
  <button type="button" class="ntab" id="tb-new" onclick="showTab('new')">➕ فتح مشروع / ورشة جديدة</button>
</nav>

<main class="wrap">
  <section class="kpis">
    <div class="kbox" style="border-color:#38bdf8"><div class="kl">📄 العقد المعدّل</div><div class="kv" id="kCon">0</div></div>
    <div class="kbox" style="border-color:#f59e0b"><div class="kl">💸 المصروف الفعلي (شامل العمال)</div><div class="kv" id="kSpt" style="color:var(--gold)">0</div></div>
    <div class="kbox" style="border-color:#10b981"><div class="kl">💵 المقبوض من المالك</div><div class="kv" id="kPaid" style="color:var(--ok)">0</div></div>
    <div class="kbox" style="border-color:#8b5cf6"><div class="kl">🏦 الكاش الفعلي (مقبوض-مصروف)</div><div class="kv" id="kCash" style="color:var(--vio)">0</div></div>
    <div class="kbox" style="border-color:#ef4444"><div class="kl">🤖 ربح متوقع عند التسليم EAC</div><div class="kv" id="kEac">0</div></div>
  </section>
  <div id="aiBar" class="lrow hide"></div>

  <!-- TAB 1: REAL-TIME JOB COSTING + AUTO-LABOR LINK -->
  <section id="pane-ov" class="lst">
    <div class="card">
      <div class="chdr"><span>📊 تفصيل التكاليف الحقيقية للمشروع (مواد + مصنعيات مسحوبة تلقائياً من «أجور العمال» + باطن + نقل)</span></div>
      <div id="costBreakdown" class="row3"></div>
    </div>
    <div class="card">
      <div class="chdr"><span>🏗️ توزيع الصرف على مراحل المقايسة (BOQ Stages)</span></div>
      <div id="stagesArea" class="lst"></div>
    </div>
  </section>

  <!-- TAB 2: LOG PROJECT EXPENSE -->
  <section id="pane-exp" class="lst hide">
    <div class="card">
      <div class="chdr"><span>🧱 تسجيل مصروف مواد بناء / معدات / دفعة مقاول باطن (يمنع تكرار الفاتورة وتجاوز عقد الباطن)</span></div>
      <div class="row4">
        <div><label>فئة المصروف</label>
          <select id="eCat">
            <option value="materials">🧱 مواد بناء (أسمنت/سيخ/طوب/رمل)</option>
            <option value="subcontractor">🔧 دفعة مقاول باطن (مع حجز الضمان)</option>
            <option value="equipment_transport">🚛 معدات / قلابات / خلاطة / نقل</option>
            <option value="labor_manual">👷 مصنعية يدوية مباشرة</option>
            <option value="permits_overhead">📄 تصاريح / هندسة / إشراف</option>
          </select>
        </div>
        <div><label>مرحلة المقايسة (BOQ)</label>
          <select id="eStage">
            <option>حفر وأساس</option><option>هيكل وخرسانة</option><option>مباني وطوب</option><option>سباكة وكهرباء</option><option>لياسة وبلاط ودهان</option><option>ألمنيوم وأبواب</option><option>عام / متفرقات</option>
          </select>
        </div>
        <div><label>مقاول الباطن (إن كان دفعة باطن)</label><select id="eSub"></select></div>
        <div><label>رقم الفاتورة / الإيصال (لمنع التكرار)</label><input id="eRcpt" placeholder="مثال: MAT-501"></div>
      </div>
      <div class="row4">
        <div><label>البيان</label><input id="eDesc" placeholder="مثال: 5 طن سيخ 12مم / 100 جوال أسمنت"></div>
        <div><label>المورد / الجهة</label><input id="eSupp" placeholder="اختياري"></div>
        <div><label>المبلغ + العملة</label><div style="display:grid;grid-template-columns:1.5fr 1fr;gap:4px"><input id="eAmt" type="number" value="0"><select id="eCur"><option value="SDG">ج.س</option><option value="USD">$</option></select></div></div>
        <div><label>رمز المدير (عند تجاوز عقد الباطن)</label><input id="ePin" type="password" dir="ltr" maxlength="8" placeholder="PIN اختياري"></div>
      </div>
      <button type="button" class="btn b-gold" onclick="logExpense()">💾 قيد المصروف على المشروع وحساب AI EAC</button>
    </div>
    <div class="card">
      <div class="chdr"><span>📜 سجل مصاريف المشروع</span></div>
      <div id="expTable" class="tbl-wrap"></div>
    </div>
  </section>

  <!-- TAB 3: OWNER PAYMENTS & CHANGE ORDERS -->
  <section id="pane-own" class="lst hide">
    <div class="card">
      <div class="chdr"><span>💵 تسجيل دفعة مستخلص من المالك / أمر تغيير إضافي (Buildertrend Change Order) / نسبة الإنجاز</span></div>
      <div class="row4">
        <div><label>نوع الحركة</label><select id="oType"><option value="owner_payment">💵 مقبوض مستخلص / دفعة من المالك</option><option value="change_order">➕ أمر تغيير إضافي (يرفع قيمة العقد)</option></select></div>
        <div><label>بيان المرحلة / التعديل</label><input id="oLbl" placeholder="مثال: مستخلص السقف الأول / إضافة حوش"></div>
        <div><label>المبلغ (ج.س)</label><input id="oAmt" type="number" value="0"></div>
        <div><label>نسبة الإنجاز المحدّثة (% — لرادار EAC)</label><input id="oPct" type="number" min="0" max="100" placeholder="مثلاً 45"></div>
      </div>
      <button type="button" class="btn b-ok" onclick="logOwner()">💾 قيد الحركة وتحديث موقف المالك والسيولة</button>
    </div>
    <div class="card">
      <div class="chdr"><span>📋 سجل مستخلصات المالك وأوامر التغيير</span></div>
      <div id="recTable" class="tbl-wrap"></div>
    </div>
  </section>

  <!-- TAB 4: SUBCONTRACTORS & RETENTION -->
  <section id="pane-sub" class="lst hide">
    <div class="card">
      <div class="chdr"><span>🔧 تسجيل عقد مقاول باطن (سباك / كهربائي / نجار / مبلط) مع حجز ضمان التنفيذ</span></div>
      <div class="row4">
        <div><label>اسم مقاول الباطن</label><input id="sName" placeholder="مثال: مقاول السباكة عبد الرحمن"></div>
        <div><label>التخصص</label><input id="sTrade" value="سباكة / كهرباء"></div>
        <div><label>قيمة العقد المتفق عليها (ج.س)</label><input id="sAgreed" type="number" value="0"></div>
        <div><label>نسبة حجز الضمان Retention (%)</label><input id="sRet" type="number" value="5"></div>
      </div>
      <button type="button" class="btn b-sky" onclick="addSub()">🔧 تثبيت عقد مقاول الباطن</button>
    </div>
    <div class="card">
      <div class="chdr"><span>📋 عقود مقاولي الباطن والضمان المحجوز</span></div>
      <div id="subTable" class="tbl-wrap"></div>
    </div>
  </section>

  <!-- TAB 5: NEW PROJECT -->
  <section id="pane-new" class="card hide">
    <div class="chdr"><span>➕ فتح مشروع مقاولات / عمارة / عملية ورشة جديدة</span></div>
    <div class="row4">
      <div><label>اسم المشروع (طابقه مع «أجور العمال» للسحب التلقائي)</label><input id="nName" placeholder="مثال: برج النيل / فيلا الرياض"></div>
      <div><label>اسم المالك / العميل</label><input id="nOwn" placeholder="اسم صاحب العمارة"></div>
      <div><label>واتساب المالك</label><input id="nPh" dir="ltr" placeholder="2499..."></div>
      <div><label>نوع المشروع</label><select id="nType"><option value="building">🏢 عمارة / بناء</option><option value="workshop_job">🛠️ مقاولة ورشة</option><option value="renovation">🎨 تشطيب وترميم</option><option value="infrastructure">🛣️ بنية تحتية</option></select></div>
    </div>
    <div class="row3">
      <div><label>قيمة العقد المتفق عليها (ج.س)</label><input id="nCon" type="number" value="0"></div>
      <div><label>التكلفة التقديرية بالمقايسة BOQ (ج.س)</label><input id="nEst" type="number" value="0"></div>
      <div><label>نسبة الإنجاز الحالية (%)</label><input id="nPct" type="number" min="0" max="100" value="0"></div>
    </div>
    <button type="button" class="btn b-ok" onclick="createProj()">🚀 فتح المشروع بختم ذري</button>
  </section>
</main>
<div class="toast" id="toast"></div>

<script>
window.TID = <?= (int)$activeTid ?>;
let D = { usd_rate: 2500, projects: [], gov_alerts: [] };
let CUR = 'SDG';

const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
function fmt(n){ const v = CUR === 'USD' ? (Number(n||0) / (D.usd_rate||2500)) : Number(n||0); return v.toLocaleString('en-US',{maximumFractionDigits:2}) + (CUR==='USD'?' $':' ج.س'); }
function toast(msg, err){ const t=document.getElementById('toast'); t.textContent=msg; t.style.borderColor=err?'#ef4444':'#10b981'; t.style.display='block'; clearTimeout(t._tm); t._tm=setTimeout(()=>t.style.display='none', 4500); }
function toggleMode(){ const n=document.documentElement.getAttribute('data-mode')==='light'?'dark':'light'; document.documentElement.setAttribute('data-mode',n); localStorage.setItem('magaies_takeed_mode',n); }
document.documentElement.setAttribute('data-mode', localStorage.getItem('magaies_takeed_mode') || 'dark');
function toggleCur(){ CUR = CUR === 'SDG' ? 'USD' : 'SDG'; document.getElementById('curBtn').textContent = CUR === 'USD' ? '$ ⇄ ج.س' : 'ج.س ⇄ $'; renderActive(); }
function showTab(id){ ['ov','exp','own','sub','new'].forEach(k=>{ document.getElementById('pane-'+k).classList.toggle('hide', k!==id); document.getElementById('tb-'+k).classList.toggle('on', k===id); }); }

async function apiPost(payload){
  const r = await fetch('api/projects_engine.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
  return await r.json();
}

async function loadData(){
  try {
    const r = await fetch('api/projects_engine.php?action=bootstrap');
    const j = await r.json();
    if(!j.success){ toast(j.error||'تعذر التحميل', true); return; }
    D = j;
    const sel = document.getElementById('projSel');
    const pv = sel.value;
    sel.innerHTML = (D.projects||[]).map(x=>`<option value="${x.project.id}">${esc(x.project.proj_code)} — ${esc(x.project.project_name)} (${x.project.completion_pct}% • ${x.project.status==='closed_locked'?'🔒 مغلق':'🟢 نشط'})</option>`).join('') || '<option value="">افتح أول مشروع من زر ➕</option>';
    if(pv && D.projects.some(x=>String(x.project.id)===pv)) sel.value = pv;
    renderActive();
  } catch(e){ toast('تعذر الاتصال بمحرك مشاريعي', true); }
}

function actObj(){ const id=document.getElementById('projSel').value; return D.projects.find(x=>String(x.project.id)===String(id)) || D.projects[0] || null; }

function renderActive(){
  const a = actObj();
  const ab = document.getElementById('aiBar'), wa = document.getElementById('waOwnerBtn');
  if(!a){ ['kCon','kSpt','kPaid','kCash','kEac'].forEach(i=>document.getElementById(i).textContent='0'); ab.classList.add('hide'); wa.style.display='none'; return; }
  const s = a.summary, p = a.project;
  document.getElementById('kCon').textContent = fmt(s.revised_contract_sdg);
  document.getElementById('kSpt').textContent = fmt(s.total_actual_cost_sdg);
  document.getElementById('kPaid').textContent = fmt(s.owner_paid_sdg);
  document.getElementById('kCash').textContent = (s.cash_position_sdg>=0?'+':'') + fmt(s.cash_position_sdg);
  document.getElementById('kEac').textContent = fmt(s.ai_eac_profit_sdg) + ' (' + s.ai_eac_margin_pct + '%)';
  document.getElementById('kEac').style.color = s.ai_eac_profit_sdg < 0 ? '#ef4444' : '#10b981';

  ab.classList.remove('hide');
  ab.style.borderColor = s.ai_loss_forecast || s.budget_overrun ? '#ef4444' : (s.cash_position_sdg < 0 ? '#f59e0b' : '#10b981');
  ab.innerHTML = `<span>${esc(s.ai_status)}</span><span class="pill p-sky">نسبة الإنجاز: ${p.completion_pct}% • بذمة المالك: ${fmt(s.owner_balance_due_sdg)}</span>`;
  wa.href = s.wa_owner_link; wa.style.display = 'inline-flex';

  document.getElementById('costBreakdown').innerHTML = `
    <div class="kbox"><div class="kl">🧱 مواد البناء</div><div class="kv">${fmt(s.materials_sdg)}</div></div>
    <div class="kbox" style="border-color:#eab308"><div class="kl">👷 المصنعيات (منها تلقائي من أجور العمال: ${fmt(s.auto_labor_sdg)})</div><div class="kv" style="color:var(--gold)">${fmt(s.total_labor_sdg)}</div></div>
    <div class="kbox"><div class="kl">🔧 مقاولي الباطن (ضمان محجوز: ${fmt(s.retention_held_sdg)})</div><div class="kv">${fmt(s.subcontractor_sdg)}</div></div>
    <div class="kbox"><div class="kl">🚛 معدات ونقل وتصاريح</div><div class="kv">${fmt(s.equipment_sdg + s.overhead_sdg)}</div></div>
    <div class="kbox"><div class="kl">➕ أوامر التغيير المعتمدة</div><div class="kv" style="color:var(--ok)">${fmt(s.change_orders_sdg)}</div></div>
    <div class="kbox"><div class="kl">💎 صافي الربح الحي حتى الآن</div><div class="kv" style="color:${s.current_profit_sdg>=0?'var(--ok)':'var(--err)'}">${fmt(s.current_profit_sdg)} (${s.current_margin_pct}%)</div></div>`;

  const stgs = Object.entries(a.stages || {});
  document.getElementById('stagesArea').innerHTML = stgs.map(([k,v])=>`<div class="lrow"><b>${esc(k)}</b><b>${fmt(v)}</b></div>`).join('') || '<div style="text-align:center;color:var(--mut)">لا توجد مصاريف مسجلة على المراحل بعد.</div>';

  document.getElementById('eSub').innerHTML = '<option value="0">— بدون مقاول باطن —</option>' + (a.subcontractors||[]).map(x=>`<option value="${x.id}">${esc(x.sub_name)} (${esc(x.trade_type)}) — متبقي: ${fmt(Number(x.agreed_amount_sdg)-Number(x.paid_net_sdg)-Number(x.retention_held_sdg))}</option>`).join('');
  document.getElementById('expTable').innerHTML = a.expenses.length ? `<table><thead><tr><th>التاريخ</th><th>المرحلة</th><th>الفئة</th><th>البيان</th><th>الإيصال</th><th>المبلغ</th><th>ضمان محجوز</th></tr></thead><tbody>
    ${a.expenses.map(e=>`<tr><td>${esc(e.exp_date)}</td><td>${esc(e.boq_stage)}</td><td>${esc(e.cost_cat)}</td><td><b>${esc(e.description)}</b></td><td>${esc(e.receipt_no||'—')}</td><td><b>${fmt(e.amount_sdg)}</b></td><td>${fmt(e.retention_held_sdg)}</td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لا توجد مصاريف بعد.</div>';

  document.getElementById('recTable').innerHTML = a.receipts.length ? `<table><thead><tr><th>التاريخ</th><th>النوع</th><th>البيان</th><th>المبلغ</th></tr></thead><tbody>
    ${a.receipts.map(r=>`<tr><td>${esc(r.entry_date)}</td><td>${r.entry_type==='change_order'?'<span class="pill p-warn">➕ أمر تغيير</span>':'<span class="pill p-ok">💵 مقبوض مالك</span>'}</td><td><b>${esc(r.milestone_label)}</b></td><td><b>${fmt(r.amount_sdg)}</b></td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لا توجد مقبوضات أو أوامر تغيير بعد.</div>';

  document.getElementById('subTable').innerHTML = a.subcontractors.length ? `<table><thead><tr><th>مقاول الباطن</th><th>التخصص</th><th>العقد</th><th>المدفوع الصافي</th><th>الضمان المحجوز</th><th>المتبقي</th></tr></thead><tbody>
    ${a.subcontractors.map(x=>`<tr><td><b>${esc(x.sub_name)}</b></td><td>${esc(x.trade_type)}</td><td>${fmt(x.agreed_amount_sdg)}</td><td style="color:#10b981">${fmt(x.paid_net_sdg)}</td><td style="color:#f59e0b">${fmt(x.retention_held_sdg)} (${x.retention_pct}%)</td><td><b>${fmt(Number(x.agreed_amount_sdg)-Number(x.paid_net_sdg)-Number(x.retention_held_sdg))}</b></td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لا يوجد مقاولي باطن مسجلون بعد.</div>';
}

async function createProj(){
  const j = await apiPost({ action:'create_project', project_name: document.getElementById('nName').value.trim(), owner_name: document.getElementById('nOwn').value.trim(), owner_phone: document.getElementById('nPh').value.trim(), project_type: document.getElementById('nType').value, contract_value_sdg: Number(document.getElementById('nCon').value||0), estimated_cost_sdg: Number(document.getElementById('nEst').value||0), completion_pct: Number(document.getElementById('nPct').value||0) });
  if(!j.success){ toast(j.error||'فشل الفتح', true); return; }
  toast('✅ تم فتح المشروع ' + j.proj_code); await loadData(); document.getElementById('projSel').value = String(j.project_id); renderActive(); showTab('ov');
}

async function logExpense(){
  const a = actObj(); if(!a){ toast('افتح مشروعاً أولاً', true); return; }
  const j = await apiPost({ action:'log_expense', project_id: a.project.id, cost_cat: document.getElementById('eCat').value, boq_stage: document.getElementById('eStage').value, subcontractor_id: Number(document.getElementById('eSub').value||0), receipt_no: document.getElementById('eRcpt').value.trim(), description: document.getElementById('eDesc').value.trim(), supplier_name: document.getElementById('eSupp').value.trim(), amount: Number(document.getElementById('eAmt').value||0), currency: document.getElementById('eCur').value, manager_pin: document.getElementById('ePin').value.trim() });
  if(!j.success){ toast(j.error||'تم الحظر الوقائي', true); await loadData(); return; }
  toast('✅ تم قيد المصروف' + (j.retention_held_sdg>0?(' • ضمان محجوز: '+fmt(j.retention_held_sdg)):'')); document.getElementById('eRcpt').value=''; document.getElementById('ePin').value=''; await loadData();
}

async function logOwner(){
  const a = actObj(); if(!a){ toast('افتح مشروعاً أولاً', true); return; }
  const pct = document.getElementById('oPct').value.trim();
  const j = await apiPost({ action:'log_owner_entry', project_id: a.project.id, entry_type: document.getElementById('oType').value, milestone_label: document.getElementById('oLbl').value.trim(), amount_sdg: Number(document.getElementById('oAmt').value||0), completion_pct: pct!==''?Number(pct):null });
  if(!j.success){ toast(j.error||'فشل القيد', true); return; }
  toast('✅ تم تحديث موقف المشروع والمالك'); document.getElementById('oAmt').value='0'; await loadData();
}

async function addSub(){
  const a = actObj(); if(!a){ toast('افتح مشروعاً أولاً', true); return; }
  const j = await apiPost({ action:'add_subcontractor', project_id: a.project.id, sub_name: document.getElementById('sName').value.trim(), trade_type: document.getElementById('sTrade').value.trim(), agreed_amount_sdg: Number(document.getElementById('sAgreed').value||0), retention_pct: Number(document.getElementById('sRet').value||5) });
  if(!j.success){ toast(j.error||'فشل الحفظ', true); return; }
  toast('✅ تم تثبيت عقد مقاول الباطن'); document.getElementById('sName').value=''; await loadData();
}

async function closeProject(){
  const a = actObj(); if(!a){ toast('اختر مشروعاً أولاً', true); return; }
  const pin = prompt('أدخل رمز المدير السري (Manager PIN) لتسليم وإغلاق المشروع نهائياً:') ?? '';
  const j = await apiPost({ action:'close_project', project_id: a.project.id, manager_pin: pin.trim() });
  if(!j.success){ toast(j.error||'تعذر الإغلاق', true); return; }
  toast('🔒 تم تسليم وإغلاق المشروع ' + j.proj_code + ' بختم SHA-256 نهائي'); await loadData();
}

loadData();
</script>
<script src="js/mobile-offline-5suite.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v225" defer></script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182" defer></script>
<script src="js/atomic-worldclass-addons.js?v=2027_v201" defer></script>
</body>
</html>
