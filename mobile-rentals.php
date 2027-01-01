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
<title>إيجاراتي — المحلات والشقق وتأجير المعدات بالساعة واليوم (11×1 AI) | السيطرة ERP</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
:root{--bg:#020617;--card:#0f172a;--card2:#17253d;--inp:#090f1f;--bdr:#334155;--txt:#ffffff;--mut:#94a3b8;--ok:#10b981;--gold:#f59e0b;--err:#ef4444;--sky:#0284c7;--vio:#8b5cf6;--bw:2px}
html[data-mode="light"]{--bg:#F1F5F9;--card:#FFFFFF;--card2:#E2E8F0;--inp:#FFFFFF;--bdr:#0f172a;--txt:#090400;--mut:#334155;--ok:#047857;--gold:#b45309;--err:#be123c;--sky:#0369a1;--vio:#6d28d9;--bw:2.4px}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif;-webkit-tap-highlight-color:transparent}
body{background:var(--bg);color:var(--txt);min-height:100dvh;font-weight:900;padding-bottom:84px}
.hdr{position:sticky;top:0;z-index:50;background:var(--card);border-bottom:var(--bw) solid var(--bdr);padding:9px 14px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:8px}
.gem{width:38px;height:38px;border-radius:11px;background:linear-gradient(135deg,#14b8a6,#0284c7);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;box-shadow:0 0 14px rgba(20,184,166,.45)}
.ibtn{border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:6px 10px;font-size:.79rem;font-weight:900;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
.nav6{display:flex;gap:6px;overflow-x:auto;padding:8px 12px;background:var(--card2);border-bottom:var(--bw) solid var(--bdr);scrollbar-width:none}
.nav6::-webkit-scrollbar{display:none}
.ntab{border:var(--bw) solid var(--bdr);background:var(--card);color:var(--txt);border-radius:12px;padding:7px 12px;font-size:.8rem;font-weight:900;cursor:pointer;white-space:nowrap}
.ntab.on{background:linear-gradient(135deg,#0d9488,#0284c7);color:#fff;border-color:#5eead4}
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
.b-sky{background:linear-gradient(135deg,#0d9488,#0284c7);color:#fff}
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
    <div class="gem">🔑</div>
    <div>
      <div style="font-size:1.03rem">إيجاراتي — المحلات والشقق وتأجير المعدات بالساعة واليوم (11×1 AI)</div>
      <div style="font-size:.7rem;color:var(--mut)">حظر التأجير المزدوج (Booqable) • خزينة التأمين (Buildium) • تنبيه انتهاء العقود (AppFolio/Ejar) • ساعات التأخير والتلفيات (EZRentOut) • عائد الأصل ROI</div>
    </div>
  </div>
  <div style="display:flex;gap:5px;flex-wrap:wrap">
    <button type="button" class="ibtn" id="curBtn" onclick="toggleCur()">ج.س ⇄ $</button>
    <a class="ibtn" href="mobile-mfg.php" style="border-color:#ec4899;color:#f9a8d4">🏭 مصنعي</a>
    <a class="ibtn" href="mobile-makhzani.php" style="border-color:#8b5cf6;color:#a78bfa">📦 مخزني</a>
    <a class="ibtn" href="mobile-zakat.php" style="border-color:#10b981;color:#6ee7b7">🕌 زكاتي</a>
    <a class="ibtn" href="mobile-schedule.php" style="border-color:#6366f1;color:#a5b4fc">🗓️ مواعيدي</a>
    <a class="ibtn" href="mobile-governance-center.php" style="border-color:#f59e0b;color:#fde68a">🛡️ الحوكمة</a>
    <a class="ibtn" href="magaiees_unified_dashboard.php?force_desktop=1">💻 اللابتوب</a>
    <a class="ibtn" href="mobile-dashboard.php">📱 الجوال</a>
    <button type="button" class="ibtn" onclick="toggleMode()">🌓</button>
  </div>
</header>

<nav class="nav6">
  <button type="button" class="ntab on" id="tb-con" onclick="showTab('con')">📋 العقود النشطة والتنبيهات والتحصيل</button>
  <button type="button" class="ntab" id="tb-new" onclick="showTab('new')">✍️ فتح عقد إيجار (عقار / معدة بالساعة أو اليوم)</button>
  <button type="button" class="ntab" id="tb-ass" onclick="showTab('ass')">🏢 الأملاك والمعدات والعائد ROI</button>
  <button type="button" class="ntab" id="tb-pay" onclick="showTab('pay')">💵 سجل التحصيل والتأمينات والحوكمة</button>
</nav>

<main class="wrap">
  <section class="kpis">
    <div class="kbox" style="border-color:#14b8a6"><div class="kl">🏢 الإشغال / الأصول</div><div class="kv" id="kOcc">0%</div></div>
    <div class="kbox" style="border-color:#ef4444"><div class="kl">🚨 عقود متأخرة / منتهية</div><div class="kv" id="kOver" style="color:var(--err)">0</div></div>
    <div class="kbox" style="border-color:#f59e0b"><div class="kl">⏳ تنتهي قريباً (تنبيه)</div><div class="kv" id="kSoon" style="color:var(--gold)">0</div></div>
    <div class="kbox" style="border-color:#38bdf8"><div class="kl">🔒 ودائع التأمين المحجوزة</div><div class="kv" id="kDep" style="color:var(--sky)">0</div></div>
    <div class="kbox" style="border-color:#10b981"><div class="kl">💰 المتبقي للتحصيل الآن</div><div class="kv" id="kDue" style="color:var(--ok)">0</div></div>
  </section>

  <!-- TAB 1: ACTIVE CONTRACTS + OVERDUE ALERTS + COLLECT + RETURN SETTLEMENT -->
  <section id="pane-con" class="card">
    <div class="chdr"><span>📋 العقود النشطة وتنبيهات الانتهاء والتحصيل وتصفية الإخلاء/الإرجاع</span></div>
    <div id="contractsArea" class="lst"></div>
  </section>

  <!-- TAB 2: CREATE RENTAL CONTRACT (DOUBLE-BOOKING HARD BLOCK) -->
  <section id="pane-new" class="card hide">
    <div class="chdr">
      <span>✍️ إنشاء عقد إيجار جديد (محل / شقة / مخزن / معدة بالساعة أو اليوم)</span>
      <span class="pill p-err">حظر تلقائي للتأجير المزدوج (Booqable Double-Booking Lock)</span>
    </div>
    <div class="row4">
      <div><label>العقار / المعدة (المتاح 🟢)</label><select id="cAsset" onchange="syncAssetDefaults()"></select></div>
      <div><label>اسم المستأجر / المقاول</label><input id="cName" placeholder="اسم المستأجر"></div>
      <div><label>رقم الواتساب (للمطالبة والتذكير)</label><input id="cPhone" dir="ltr" placeholder="2499..."></div>
      <div><label>رقم الهوية / السجل التجاري</label><input id="cDoc" placeholder="للتوثيق القانوني"></div>
    </div>
    <div class="row4">
      <div><label>وحدة التأجير</label><select id="cUnit"><option value="hour">⏱️ بالساعة</option><option value="day">📅 باليوم</option><option value="week">📆 بالأسبوع</option><option value="month">🗓️ بالشهر</option><option value="year">🏛️ بالسنة</option></select></div>
      <div><label>السعر للوحدة (ج.س)</label><input id="cRate" type="number" value="0"></div>
      <div><label>المدة / العدد (ساعات/أيام/أشهر)</label><input id="cQty" type="number" step="0.5" value="1"></div>
      <div><label>وديعة التأمين Security Deposit (ج.س)</label><input id="cDep" type="number" value="0"></div>
    </div>
    <div class="row3">
      <div><label>الدفعة المقدمة الآن (ج.س)</label><input id="cInit" type="number" value="0"></div>
      <div><label>قراءة عداد الكهرباء/المعدة عند التسليم</label><input id="cMeter" placeholder="مثال: كهرباء 4210 / 120 ساعة"></div>
      <div><label>حالة الأصل عند التسليم (Point of Rental)</label><input id="cCond" value="سليم 100% بكامل الملحقات"></div>
    </div>
    <button type="button" class="btn b-ok" onclick="createContract()">✍️ توثيق العقد وحجز الأصل ذرياً</button>
  </section>

  <!-- TAB 3: ASSETS & RENTMAN ROI -->
  <section id="pane-ass" class="lst hide">
    <div class="card">
      <div class="chdr"><span>➕ تسجيل محل / شقة / مخزن / معدة للتأجير</span></div>
      <div class="row4">
        <div><label>الكود</label><input id="aCode" placeholder="مثال: SHP-01 أو GEN-R1"></div>
        <div><label>اسم العقار / المعدة</label><input id="aName" placeholder="مثال: محل رقم 3 / خلاطة خرسانة"></div>
        <div><label>التصنيف</label><select id="aCat"><option value="shop">🏪 محل تجاري</option><option value="apartment">🏢 شقة سكنية</option><option value="warehouse">📦 مخزن</option><option value="equipment">⚙️ معدة / آلية / سقالة</option><option value="vehicle">🚐 مركبة / رافعة</option></select></div>
        <div><label>وحدة التسعير الافتراضية</label><select id="aUnit"><option value="month">شهري</option><option value="day">يومي</option><option value="hour">بالساعة</option><option value="week">أسبوعي</option><option value="year">سنوي</option></select></div>
      </div>
      <div class="row4">
        <div><label>سعر الإيجار (ج.س)</label><input id="aRate" type="number" value="0"></div>
        <div><label>التأمين الافتراضي (ج.س)</label><input id="aDep" type="number" value="0"></div>
        <div><label>قيمة شراء الأصل (لحساب ROI %)</label><input id="aCost" type="number" value="0"></div>
        <div><label>الموقع / العنوان</label><input id="aLoc" placeholder="مثال: سوق ليبيا / العمارة 4"></div>
      </div>
      <button type="button" class="btn b-sky" onclick="saveAsset()">💾 حفظ الأصل في سجل إيجاراتي</button>
    </div>
    <div class="card">
      <div class="chdr"><span>🏢 قائمة الأملاك والمعدات وحالتها والعائد ROI</span></div>
      <div id="assetsTable" class="tbl-wrap"></div>
    </div>
  </section>

  <!-- TAB 4: PAYMENTS & GOVERNANCE -->
  <section id="pane-pay" class="lst hide">
    <div class="card">
      <div class="chdr"><span>💵 سجل تحصيلات الإيجار وودائع التأمين</span></div>
      <div id="payTable" class="tbl-wrap"></div>
    </div>
    <div class="card">
      <div class="chdr"><span>⛓️ سجل حوكمة الإيجارات والأملاك (SHA-256)</span></div>
      <div id="govLogs" class="lst"></div>
    </div>
  </section>
</main>
<div class="toast" id="toast"></div>

<script>
window.TID = <?= (int)$activeTid ?>;
let D = { usd_rate: 2500, kpis: {}, assets: [], contracts: [], payments: [], gov_alerts: [] };
let CUR = 'SDG';

const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
function fmt(n){ const v = CUR === 'USD' ? (Number(n||0) / (D.usd_rate||2500)) : Number(n||0); return v.toLocaleString('en-US',{maximumFractionDigits:2}) + (CUR==='USD'?' $':' ج.س'); }
function toast(msg, err){ const t=document.getElementById('toast'); t.textContent=msg; t.style.borderColor=err?'#ef4444':'#10b981'; t.style.display='block'; clearTimeout(t._tm); t._tm=setTimeout(()=>t.style.display='none', 4500); }
function toggleMode(){ const n=document.documentElement.getAttribute('data-mode')==='light'?'dark':'light'; document.documentElement.setAttribute('data-mode',n); localStorage.setItem('magaies_takeed_mode',n); }
document.documentElement.setAttribute('data-mode', localStorage.getItem('magaies_takeed_mode') || 'dark');
function toggleCur(){ CUR = CUR === 'SDG' ? 'USD' : 'SDG'; document.getElementById('curBtn').textContent = CUR === 'USD' ? '$ ⇄ ج.س' : 'ج.س ⇄ $'; renderAll(); }
function showTab(id){ ['con','new','ass','pay'].forEach(k=>{ document.getElementById('pane-'+k).classList.toggle('hide', k!==id); document.getElementById('tb-'+k).classList.toggle('on', k===id); }); }

async function apiPost(payload){
  const r = await fetch('api/rentals_engine.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
  return await r.json();
}

async function loadData(){
  try {
    const r = await fetch('api/rentals_engine.php?action=bootstrap');
    const j = await r.json();
    if(!j.success){ toast(j.error||'تعذر التحميل', true); return; }
    D = j;
    renderAll();
  } catch(e){ toast('تعذر الاتصال بمحرك إيجاراتي', true); }
}

const uLbl = u => ({hour:'ساعة',day:'يوم',week:'أسبوع',month:'شهر',year:'سنة'}[u]||u);
const stPill = s => s==='available'?'<span class="pill p-ok">🟢 متاح</span>':(s==='rented'?'<span class="pill p-sky">🔵 مؤجّر</span>':'<span class="pill p-warn">🔧 صيانة</span>');

function renderAll(){
  const k = D.kpis || {};
  document.getElementById('kOcc').textContent = (k.occupancy_pct||0) + '% (' + (k.rented_count||0) + '/' + (k.assets_count||0) + ')';
  document.getElementById('kOver').textContent = k.overdue_count || 0;
  document.getElementById('kSoon').textContent = k.expiring_soon_count || 0;
  document.getElementById('kDep').textContent = fmt(k.deposits_held_sdg || 0);
  document.getElementById('kDue').textContent = fmt(k.total_due_sdg || 0);

  const sel = document.getElementById('cAsset');
  const pv = sel.value;
  sel.innerHTML = D.assets.map(a=>`<option value="${a.id}">${a.status==='available'?'🟢':'🔴'} ${esc(a.asset_name)} (${esc(a.asset_code)}) — ${fmt(a.rate_sdg)}/${uLbl(a.billing_unit)}</option>`).join('') || '<option value="0">سجّل عقاراً أو معدة أولاً من تبويب 🏢</option>';
  if(pv && D.assets.some(a=>String(a.id)===pv)) sel.value = pv;
  syncAssetDefaults();

  document.getElementById('contractsArea').innerHTML = D.contracts.map(c=>{
    const act = c.status === 'active';
    const bdg = !act ? '<span class="pill p-ok">✅ مغلق ومصفّى</span>' : (c.is_overdue ? '<span class="pill p-err">🚨 متأخر / منتهي!</span>' : (c.is_expiring_soon ? `<span class="pill p-warn">⏳ ينتهي قريباً (${c.billing_unit==='hour'?c.hours_left+'س':c.days_left+'ي'})</span>` : '<span class="pill p-sky">🔵 نشط</span>'));
    return `<div class="lrow" style="border-color:${c.is_overdue?'#ef4444':(c.is_expiring_soon?'#f59e0b':'#334155')}">
      <div style="display:grid;gap:3px">
        <div><b>${esc(c.contract_no)}</b> — ${esc(c.asset_name)} • المستأجر: <b>${esc(c.tenant_name)}</b> ${bdg}</div>
        <small style="color:var(--mut)">الإيجار: ${fmt(c.total_billed_sdg)} • المسدد: ${fmt(c.paid_rent_sdg)} • المتبقي: <b style="color:${c.remaining_due_sdg>0?'#ef4444':'#10b981'}">${fmt(c.remaining_due_sdg)}</b> • التأمين: ${fmt(c.deposit_held_sdg)} • الانتهاء: ${esc(c.end_dt)}</small>
      </div>
      <div style="display:flex;gap:5px;flex-wrap:wrap">
        ${act?`<button type="button" class="ibtn" style="border-color:#10b981;color:#34d399" onclick="collectPay(${c.id})">💵 تحصيل دفعة</button>`:''}
        ${act?`<button type="button" class="ibtn" style="border-color:#f59e0b;color:#fde68a" onclick="returnSettle(${c.id},'${esc(uLbl(c.billing_unit))}')">🔑 إرجاع وتصفية التأمين</button>`:''}
        <a class="ibtn" target="_blank" href="${esc(c.wa_link)}">📲 واتساب</a>
      </div>
    </div>`;
  }).join('') || '<div style="text-align:center;color:var(--mut);padding:14px">لا توجد عقود إيجار بعد.</div>';

  document.getElementById('assetsTable').innerHTML = D.assets.length ? `<table><thead><tr><th>الكود / الأصل</th><th>النوع</th><th>السعر</th><th>التأمين</th><th>الحالة</th><th>إجمالي الدخل</th><th>العائد ROI</th></tr></thead><tbody>
    ${D.assets.map(a=>`<tr><td><b>${esc(a.asset_name)}</b><br><small>${esc(a.asset_code)} • ${esc(a.location_label)}</small></td><td>${esc(a.category)}</td><td>${fmt(a.rate_sdg)}/${uLbl(a.billing_unit)}</td><td>${fmt(a.deposit_default_sdg)}</td><td>${stPill(a.status)}</td><td><b>${fmt(a.lifetime_rev_sdg)}</b></td><td style="color:#10b981">${a.roi_pct}%</td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لا توجد عقارات أو معدات مسجلة بعد.</div>';

  document.getElementById('payTable').innerHTML = D.payments.length ? `<table><thead><tr><th>التاريخ</th><th>العقد / المستأجر</th><th>النوع</th><th>الإيصال</th><th>المبلغ</th></tr></thead><tbody>
    ${D.payments.map(p=>`<tr><td>${esc(p.pay_date)}</td><td><b>${esc(p.contract_no)}</b> — ${esc(p.tenant_name)}</td><td>${esc(p.pay_type)}</td><td>${esc(p.receipt_no||'—')}</td><td><b>${fmt(p.amount_sdg)}</b></td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لا توجد تحصيلات بعد.</div>';

  document.getElementById('govLogs').innerHTML = D.gov_alerts.map(a=>`<div class="lrow" style="border-color:${a.severity==='critical'?'#ef4444':'#334155'}"><div><div>${esc(a.details)}</div><small style="color:var(--mut)">${esc(a.created_at)} • ⛓️ #${esc((a.seal_hash||'').slice(0,10))}</small></div><span class="pill ${a.severity==='critical'?'p-err':'p-ok'}">${esc(a.event_type)}</span></div>`).join('') || '<div style="text-align:center;color:var(--mut)">سجل حوكمة الإيجارات نظيف.</div>';
}

function syncAssetDefaults(){
  const a = D.assets.find(x=>String(x.id)===String(document.getElementById('cAsset').value));
  if(a){ document.getElementById('cUnit').value = a.billing_unit; document.getElementById('cRate').value = a.rate_sdg; document.getElementById('cDep').value = a.deposit_default_sdg; }
}

async function saveAsset(){
  const j = await apiPost({ action:'save_asset', asset_code: document.getElementById('aCode').value.trim(), asset_name: document.getElementById('aName').value.trim(), category: document.getElementById('aCat').value, billing_unit: document.getElementById('aUnit').value, rate_sdg: Number(document.getElementById('aRate').value||0), deposit_default_sdg: Number(document.getElementById('aDep').value||0), purchase_cost_sdg: Number(document.getElementById('aCost').value||0), location_label: document.getElementById('aLoc').value.trim() });
  if(!j.success){ toast(j.error||'فشل الحفظ', true); return; }
  toast('✅ تم تسجيل الأصل في سجل إيجاراتي'); document.getElementById('aCode').value=''; document.getElementById('aName').value=''; await loadData();
}

async function createContract(){
  const j = await apiPost({ action:'create_contract', asset_id: Number(document.getElementById('cAsset').value||0), tenant_name: document.getElementById('cName').value.trim(), tenant_phone: document.getElementById('cPhone').value.trim(), tenant_id_doc: document.getElementById('cDoc').value.trim(), billing_unit: document.getElementById('cUnit').value, rate_sdg: Number(document.getElementById('cRate').value||0), units_booked: Number(document.getElementById('cQty').value||1), deposit_held_sdg: Number(document.getElementById('cDep').value||0), initial_paid_sdg: Number(document.getElementById('cInit').value||0), checkout_meter: document.getElementById('cMeter').value.trim(), checkout_condition: document.getElementById('cCond').value.trim() });
  if(!j.success){ toast(j.error||'تم الحظر الوقائي', true); await loadData(); return; }
  toast('✅ تم توثيق العقد ' + j.contract_no + ' بقيمة ' + fmt(j.base_total_sdg)); document.getElementById('cName').value=''; await loadData(); showTab('con');
}

async function collectPay(cid){
  const amt = Number(prompt('مبلغ دفعة الإيجار المحصّلة (ج.س):')||0); if(amt<=0) return;
  const rcpt = prompt('رقم الإيصال / مرجع بنكك (لمنع التكرار):','') || '';
  const j = await apiPost({ action:'collect_payment', contract_id: cid, amount_sdg: amt, receipt_no: rcpt.trim() });
  if(!j.success){ toast(j.error||'فشل التحصيل', true); return; }
  toast('✅ تم تحصيل ' + fmt(amt)); await loadData();
}

async function returnSettle(cid, unitTxt){
  const ov = Number(prompt('عدد وحدات التأخير الإضافية ('+unitTxt+') إن وجدت:','0')||0);
  const dmg = Number(prompt('غرامة التلفيات / الأعطال (ج.س):','0')||0);
  const utl = Number(prompt('فواتير كهرباء / مياه متبقية (ج.س):','0')||0);
  const j = await apiPost({ action:'settle_return', contract_id: cid, overtime_units: ov, damage_fee_sdg: dmg, utilities_fee_sdg: utl });
  if(!j.success){ toast(j.error||'فشلت التصفية', true); return; }
  toast('🔑 تمت التصفية: مسترد من التأمين ' + fmt(j.deposit_refund_sdg) + ' | متبقي على المستأجر ' + fmt(j.balance_owed_by_tenant_sdg));
  await loadData();
}

loadData();
</script>
<script src="js/mobile-offline-5suite.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v217" defer></script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182" defer></script>
</body>
</html>
