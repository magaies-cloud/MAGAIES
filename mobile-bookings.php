<?php
if (file_exists(__DIR__ . '/db_bridge.php')) require_once __DIR__ . '/db_bridge.php';
if (file_exists(__DIR__ . '/mobile_auth_guard.php')) require_once __DIR__ . '/mobile_auth_guard.php';
$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (function_exists('requireMobileAuth')) requireMobileAuth($pdo, false);
$companyName = htmlspecialchars($_SESSION['company_name'] ?? 'السيطرة ERP', ENT_QUOTES, 'UTF-8');
if (session_status() === PHP_SESSION_ACTIVE) @session_write_close();
if (!headers_sent()) header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<title>📅 حجوزاتي — الحجوزات المدفوعة والخدمات وطابور الانتظار</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<script src="js/mobile-offline-5suite.js?v=2027_12_27_v182"></script>
<style>
:root{--bg:#060b16;--card:#0f172a;--card2:#162442;--bd:#283a61;--txt:#f8fafc;--mut:#94a3b8;--pri:#06b6d4;--ok:#10b981;--gold:#f59e0b;--red:#ef4444;--pur:#a855f7}
body.light{--bg:#f2f8fa;--card:#ffffff;--card2:#ecfeff;--bd:#cbd5e1;--txt:#0f172a;--mut:#475569}
*{box-sizing:border-box;font-family:'Cairo',sans-serif}
body{margin:0;background:var(--bg);color:var(--txt);padding-bottom:80px}
.wrap{max-width:1240px;margin:0 auto;padding:10px}
.top{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;background:linear-gradient(135deg,#0e7490,#0f172a);color:#fff;padding:12px 14px;border-radius:16px;border:1px solid #22d3ee66;margin-bottom:10px}
.top h1{margin:0;font-size:1.15rem;font-weight:900}
.tbtns{display:flex;gap:6px;flex-wrap:wrap}
.btn{border:1px solid var(--bd);background:var(--card2);color:var(--txt);padding:7px 11px;border-radius:10px;font-weight:800;font-size:.82rem;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:5px}
.btn.pri{background:var(--pri);color:#022630;border-color:var(--pri)}
.btn.ok{background:var(--ok);color:#022c22;border-color:var(--ok)}
.btn.gold{background:var(--gold);color:#1f1300;border-color:var(--gold)}
.btn.red{background:var(--red);color:#fff;border-color:var(--red)}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:8px;margin-bottom:10px}
.kpi{background:var(--card);border:1px solid var(--bd);border-radius:14px;padding:10px 12px}
.kpi .lbl{font-size:.75rem;color:var(--mut);font-weight:700}.kpi .val{font-size:1.18rem;font-weight:900;margin-top:2px}
.tabs{display:flex;gap:6px;overflow-x:auto;padding-bottom:6px;margin-bottom:10px}
.tab{white-space:nowrap;padding:8px 13px;border-radius:12px;border:1px solid var(--bd);background:var(--card);color:var(--mut);font-weight:800;font-size:.84rem;cursor:pointer}
.tab.active{background:var(--pri);color:#022630;border-color:var(--pri)}
.pane{display:none}.pane.active{display:block}
.card{background:var(--card);border:1px solid var(--bd);border-radius:14px;padding:12px;margin-bottom:10px}
.card h3{margin:0 0 8px;font-size:.96rem;font-weight:900}
.grid2{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:8px}
.inp,select{width:100%;padding:8px 10px;border-radius:10px;border:1px solid var(--bd);background:var(--bg);color:var(--txt);font-weight:700;font-size:.85rem}
label{display:block;font-size:.75rem;color:var(--mut);font-weight:800;margin-bottom:3px}
.row{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:9px 0;border-bottom:1px solid var(--bd);font-size:.85rem;flex-wrap:wrap}
.row:last-child{border-bottom:none}
.pill{padding:3px 8px;border-radius:999px;font-size:.72rem;font-weight:900;display:inline-block}
.pill.booked{background:#38bdf826;color:#7dd3fc;border:1px solid #38bdf866}
.pill.in_service{background:#f59e0b26;color:#fbbf24;border:1px solid #f59e0b66}
.pill.completed{background:#10b98126;color:#34d399;border:1px solid #10b98166}
.pill.no_show,.pill.cancelled{background:#ef444426;color:#f87171;border:1px solid #ef444466}
.bnav{position:fixed;bottom:0;left:0;right:0;background:var(--card);border-top:1.5px solid var(--bd);display:flex;justify-content:space-around;padding:7px 4px calc(7px + env(safe-area-inset-bottom,0px));z-index:50;box-shadow:0 -6px 20px rgba(0,0,0,.35)}
.bnav a{color:var(--txt);text-decoration:none;font-size:.72rem;font-weight:800;text-align:center}
#toast{position:fixed;top:14px;left:50%;transform:translateX(-50%);background:#0e7490;color:#fff;padding:9px 16px;border-radius:12px;font-weight:800;display:none;z-index:99;box-shadow:0 8px 24px #0006}
</style>
</head>
<body>
<div id="toast"></div>
<div class="wrap">
  <div class="top">
    <div>
      <h1>📅 حجوزاتي — الحجوزات المدفوعة والخدمات وطابور الانتظار (20×1 AI)</h1>
      <div style="font-size:.75rem;opacity:.88"><?= $companyName ?> • عيادات، استشارات، مغاسل، مراكز خدمة • قفل تعارض ذري + عربون ومكافحة الغياب + باقات الجلسات + عمولات</div>
    </div>
    <div class="tbtns">
      <button class="btn gold" onclick="toggleCur()" id="curBtn">ج.س ⇄ $</button>
      <button class="btn" onclick="toggleTheme()">🌓 سمة</button>
      <a class="btn red" href="mobile-dashboard.php" aria-label="خروج ورجوع للرئيسية">✕ خروج</a>
    </div>
  </div>

  <div class="kpis">
    <div class="kpi" style="border-color:#06b6d4"><div class="lbl">📅 حجوزات اليوم / قيد الخدمة</div><div class="val" id="kToday">0</div><div class="lbl" id="kQueue"></div></div>
    <div class="kpi" style="border-color:#10b981"><div class="lbl">💰 إيرادات محصّلة (مكتملة)</div><div class="val" style="color:var(--ok)" id="kRev">0</div><div class="lbl" id="kDep"></div></div>
    <div class="kpi" style="border-color:#a855f7"><div class="lbl">🎟️ باقات جلسات نشطة</div><div class="val" style="color:var(--pur)" id="kPkg">0</div><div class="lbl" id="kSvcRes"></div></div>
    <div class="kpi" style="border-color:#ef4444"><div class="lbl">🚫 حالات الغياب (No-Show)</div><div class="val" style="color:var(--red)" id="kNoShow">0</div><div class="lbl">عربون إلزامي بعد غيابين</div></div>
  </div>

  <div class="tabs">
    <button class="tab active" onclick="showTab('t1',this)">📅 الحجز السريع والطابور</button>
    <button class="tab" onclick="showTab('t2',this)">🛠️ كتالوج الخدمات والموارد</button>
    <button class="tab" onclick="showTab('t3',this)">🎟️ باقات الجلسات</button>
    <button class="tab" onclick="showTab('t4',this)">💼 عمولات الفنيين والمختصين</button>
  </div>

  <!-- TAB 1: NEW BOOKING / WALK-IN + BOARD -->
  <div id="t1" class="pane active">
    <div class="card">
      <h3>➕ حجز موعد مدفوع أو إصدار رقم دور فوري (Walk-in Token #)</h3>
      <div class="grid2">
        <div><label>النوع</label><select id="bMode"><option value="appointment">📅 حجز موعد بالوقت (Zero-Overlap)</option><option value="walkin">🎫 دور فوري بالانتظار (Walk-in Token #)</option></select></div>
        <div><label>الخدمة</label><select id="bSvc"></select></div>
        <div><label>المختص / الطبيب / حوض الغسيل / الكرسي</label><select id="bRes"></select></div>
        <div><label>اختر عميل من النظام (أو اكتب اسماً جديداً)</label><select id="bErpCust" onchange="pickErpCust()"><option value="">-- عميل جديد / عابر --</option></select></div>
        <div><label>اسم العميل</label><input class="inp" id="bCName" placeholder="الاسم"></div>
        <div><label>الهاتف (لتنبيه الجاهزية واتساب)</label><input class="inp" id="bCPhone" placeholder="249..."></div>
        <div><label>التاريخ والوقت</label><input class="inp" type="datetime-local" id="bStart"></div>
        <div><label>العربون المدفوع (ج.س)</label><input class="inp" type="number" id="bDep" value="0"></div>
        <div><label>خصم من باقة جلسات (اختياري)</label><select id="bPkg"><option value="">بدون باقة (دفع عادي)</option></select></div>
        <div><label>ملاحظة الاستلام (لوحة سيارة / شكوى / جهاز)</label><input class="inp" id="bIntake" placeholder="مثال: تويوتا لوحة 4512 / استشارة"></div>
      </div>
      <div style="margin-top:10px"><button class="btn pri" onclick="createBooking()">✅ تأكيد الحجز بقفل التعارض الذري</button></div>
    </div>
    <div class="card"><h3>📋 لوحة الحجوزات وطابور الخدمة الحي</h3><div id="apptList"></div></div>
  </div>

  <!-- TAB 2: SERVICES & RESOURCES -->
  <div id="t2" class="pane">
    <div class="card">
      <h3>➕ إضافة خدمة (عيادة / استشارة / مغسلة / صيانة / صالون)</h3>
      <div class="grid2">
        <div><label>اسم الخدمة</label><input class="inp" id="sName" placeholder="مثال: غسيل بخار كامل / كشف طبي / استشارة"></div>
        <div><label>القطاع</label><select id="sCat"><option value="clinic">🏥 عيادة</option><option value="consulting">💼 استشارات</option><option value="carwash">🚗 مغسلة سيارات</option><option value="service_center">🔧 مركز خدمة وصيانة</option><option value="salon">✂️ صالون</option></select></div>
        <div><label>المدة (دقيقة)</label><input class="inp" type="number" id="sDur" value="30"></div>
        <div><label>زمن الفاصل للتجهيز Buffer (دقيقة)</label><input class="inp" type="number" id="sBuf" value="10"></div>
        <div><label>السعر العادي (ج.س)</label><input class="inp" type="number" id="sPrice" value="0"></div>
        <div><label>سعر الذروة Peak (اختياري)</label><input class="inp" type="number" id="sPeak" value="0"></div>
        <div><label>عربون إلزامي (ج.س)</label><input class="inp" type="number" id="sDep" value="0"></div>
        <div><label>عمولة الفني/المختص %</label><input class="inp" type="number" id="sCom" value="10"></div>
      </div>
      <div style="margin-top:10px"><button class="btn pri" onclick="addService()">💾 حفظ الخدمة</button></div>
      <div id="svcList" style="margin-top:10px"></div>
    </div>
    <div class="card">
      <h3>➕ إضافة مورد (طبيب / مستشار / فني / حوض غسيل / كرسي)</h3>
      <div class="grid2">
        <div><label>الاسم</label><input class="inp" id="rName" placeholder="مثال: د. طارق / حوض غسيل 1 / فني كهرباء"></div>
        <div><label>النوع</label><select id="rType"><option value="provider">👤 طبيب / مستشار / فني</option><option value="bay">🚗 حوض غسيل / منصة صيانة</option><option value="room">🚪 غرفة / كرسي</option></select></div>
        <div><label>عمولة خاصة % (اختياري)</label><input class="inp" type="number" id="rCom" value="0"></div>
      </div>
      <div style="margin-top:10px"><button class="btn ok" onclick="addResource()">💾 حفظ المورد</button></div>
      <div id="resList" style="margin-top:10px"></div>
    </div>
  </div>

  <!-- TAB 3: SESSION PACKAGES -->
  <div id="t3" class="pane">
    <div class="card">
      <h3>🎟️ بيع باقة جلسات / غسلات مسبقة الدفع (Punch Card)</h3>
      <div class="grid2">
        <div><label>اسم العميل</label><input class="inp" id="pkCust" placeholder="اسم العميل"></div>
        <div><label>الهاتف</label><input class="inp" id="pkPhone" placeholder="249..."></div>
        <div><label>اسم الباقة</label><input class="inp" id="pkName" placeholder="مثال: باقة 5 غسلات VIP / 6 جلسات علاج"></div>
        <div><label>عدد الجلسات</label><input class="inp" type="number" id="pkSess" value="5"></div>
        <div><label>المبلغ المدفوع (ج.س)</label><input class="inp" type="number" id="pkPaid" value="0"></div>
      </div>
      <div style="margin-top:10px"><button class="btn pri" onclick="sellPackage()">🎟️ تفعيل الباقة بختم SHA-256</button></div>
      <div id="pkgList" style="margin-top:10px"></div>
    </div>
  </div>

  <!-- TAB 4: COMMISSIONS -->
  <div id="t4" class="pane">
    <div class="card"><h3>💼 تقرير إيرادات وعمولات المختصين والمنصات (الحجوزات المكتملة)</h3><div id="comList"></div></div>
  </div>
</div>

<div class="bnav">
  <a href="mobile-dashboard.php">🏠<br>الرئيسية</a>
  <a href="mobile-makhzani.php">📦<br>مخزني</a>
  <a href="mobile-crm.php">🤝<br>عملائي</a>
  <a href="mobile-bookings.php" style="color:var(--pri)">📅<br>حجوزاتي</a>
  <a href="mobile-schedule.php">🗓️<br>مواعيدي</a>
</div>

<script>
let STATE = null, CUR = 'SDG';
const ST_MAP = {booked:'📅 محجوز',checked_in:'👋 وصل',in_service:'⚡ قيد الخدمة',completed:'✅ مكتمل ومدفوع',no_show:'🚫 غياب',cancelled:'✖️ ملغى'};
if (localStorage.getItem('magaies_light_tone') && localStorage.getItem('magaies_light_tone') !== 'dark_midnight') document.body.classList.add('light');
function toggleTheme(){ document.body.classList.toggle('light'); }
function toggleCur(){ CUR = CUR === 'SDG' ? 'USD' : 'SDG'; document.getElementById('curBtn').textContent = CUR === 'SDG' ? 'ج.س ⇄ $' : '$ ⇄ ج.س'; if(STATE) render(STATE); }
function fmt(v){ const fx = (STATE && STATE.fx_rate) || 2500; const n = CUR === 'USD' ? (Number(v||0)/fx) : Number(v||0); return n.toLocaleString('en-US',{maximumFractionDigits:CUR==='USD'?2:0}) + (CUR==='USD'?' $':' ج.س'); }
function toast(m, err){ const t=document.getElementById('toast'); t.textContent=m; t.style.background=err?'#b91c1c':'#0e7490'; t.style.display='block'; setTimeout(()=>t.style.display='none',3200); }
function showTab(id, el){ document.querySelectorAll('.pane').forEach(p=>p.classList.remove('active')); document.querySelectorAll('.tab').forEach(b=>b.classList.remove('active')); document.getElementById(id).classList.add('active'); el.classList.add('active'); }
function uuid(){ return 'bk_' + Date.now() + '_' + Math.random().toString(36).slice(2,8); }

async function api(action, payload={}){
  const body = Object.assign({action, tx_uuid: uuid()}, payload);
  if (window.MobileOffline5Suite && !navigator.onLine && action !== 'bootstrap') {
    window.MobileOffline5Suite.enqueue('api/bookings_engine.php', body, '📅 حجوزاتي: ' + action);
    toast('📡 تم الحفظ في طابور الأوفلاين');
    return null;
  }
  const r = await fetch('api/bookings_engine.php' + (action==='bootstrap'?'?action=bootstrap':''), {
    method: action==='bootstrap'?'GET':'POST',
    headers: {'Content-Type':'application/json'},
    body: action==='bootstrap'?undefined:JSON.stringify(body)
  });
  const j = await r.json();
  if (!j.success) { toast('❌ ' + (j.error||'خطأ'), true); return null; }
  STATE = j.data; render(STATE); return j;
}

function pickErpCust(){
  const sel = document.getElementById('bErpCust');
  const opt = sel.options[sel.selectedIndex];
  if(!sel.value) return;
  document.getElementById('bCName').value = opt.dataset.name || '';
  document.getElementById('bCPhone').value = opt.dataset.phone || '';
}

function render(d){
  document.getElementById('kToday').textContent = d.kpis.bookings_today + ' / ' + d.kpis.in_service_now;
  document.getElementById('kQueue').textContent = 'في طابور الانتظار: ' + d.kpis.walkin_waiting;
  document.getElementById('kRev').textContent = fmt(d.kpis.revenue_collected_sdg);
  document.getElementById('kDep').textContent = 'عربون محتجز حالياً: ' + fmt(d.kpis.deposits_held_sdg);
  document.getElementById('kPkg').textContent = d.kpis.active_packages;
  document.getElementById('kSvcRes').textContent = 'خدمات: ' + d.kpis.services_count + ' • موارد: ' + d.kpis.resources_count;
  document.getElementById('kNoShow').textContent = d.kpis.no_show_count;

  document.getElementById('bSvc').innerHTML = d.services.length ? d.services.map(s=>`<option value="${s.id}">${s.service_name} (${s.duration_mins}د — ${fmt(s.price_sdg)})</option>`).join('') : '<option value="">أضف خدمة أولاً من تبويب الخدمات</option>';
  document.getElementById('bRes').innerHTML = '<option value="">تعيين تلقائي / عام</option>' + d.resources.map(r=>`<option value="${r.id}">${r.resource_name}</option>`).join('');
  document.getElementById('bPkg').innerHTML = '<option value="">بدون باقة (دفع عادي)</option>' + d.packages.map(p=>`<option value="${p.id}">${p.customer_name} — ${p.package_name} (متبقي ${p.total_sessions - p.used_sessions})</option>`).join('');
  document.getElementById('bErpCust').innerHTML = '<option value="">-- عميل جديد / عابر --</option>' + d.erp_customers.map(c=>`<option value="${c.customer_key}" data-name="${c.name}" data-phone="${c.phone}">${c.name} (${c.phone||'-'})</option>`).join('');

  document.getElementById('apptList').innerHTML = d.appointments.length ? d.appointments.map(a=>{
    const waReady = encodeURIComponent(`مرحباً أستاذ ${a.customer_name}، 🔔 دورك/خدمتك (${a.service_name}${a.token_no?' - '+a.token_no:''}) جاهزة الآن في <?= $companyName ?>!`);
    return `<div class="row">
      <div>
        <b>${a.token_no?('['+a.token_no+'] '):''}${a.customer_name} — ${a.service_name||'خدمة'}</b>
        <span class="pill ${a.status}">${ST_MAP[a.status]||a.status}</span>
        <div style="font-size:.75rem;color:var(--mut)">⏰ ${a.start_at} ${a.resource_name?'• '+a.resource_name:''} ${a.intake_note?'• '+a.intake_note:''} • مدفوع: ${fmt(a.paid_total_sdg)} / متبقي: ${fmt(a.balance_due_sdg)}</div>
      </div>
      <div style="display:flex;gap:5px;flex-wrap:wrap">
        ${a.customer_phone?`<a class="btn ok" target="_blank" href="https://wa.me/${a.customer_phone.replace(/\D/g,'')}?text=${waReady}">💬 جاهز الآن</a>`:''}
        ${a.status==='booked'?`<button class="btn gold" onclick="setSt(${a.id},'in_service')">⚡ بدء الخدمة</button>`:''}
        ${(a.status==='booked'||a.status==='in_service')?`<button class="btn pri" onclick="setSt(${a.id},'completed')">✅ إكمال وتحصيل</button><button class="btn red" onclick="setSt(${a.id},'no_show')">🚫 غياب</button>`:''}
      </div>
    </div>`;
  }).join('') : '<div style="color:var(--mut);font-size:.84rem">لا توجد حجوزات بعد — أضف خدمة ثم احجز أول موعد.</div>';

  document.getElementById('svcList').innerHTML = d.services.map(s=>`<div class="row"><span><b>${s.service_name}</b> (${s.duration_mins}د + فاصل ${s.buffer_mins}د)</span><b>${fmt(s.price_sdg)} • عمولة ${s.commission_pct}%</b></div>`).join('');
  document.getElementById('resList').innerHTML = d.resources.map(r=>`<div class="row"><span><b>${r.resource_name}</b> (${r.resource_type})</span><b>عمولة ${r.commission_pct}%</b></div>`).join('');
  document.getElementById('pkgList').innerHTML = d.packages.map(p=>`<div class="row"><span><b>${p.customer_name}</b> — ${p.package_name}</span><b>مستخدم ${p.used_sessions} / ${p.total_sessions}</b></div>`).join('');
  document.getElementById('comList').innerHTML = d.commissions.length ? d.commissions.map(c=>`<div class="row"><span><b>${c.resource_name}</b> (${c.completed_count} خدمة مكتملة)</span><b>إيراد: ${fmt(c.revenue_sdg)} • عمولة: ${fmt(c.commission_sdg)}</b></div>`).join('') : '<div style="color:var(--mut);font-size:.84rem">لا توجد خدمات مكتملة بعد.</div>';
}

async function addService(){ if(await api('add_service',{service_name:document.getElementById('sName').value,category:document.getElementById('sCat').value,duration_mins:document.getElementById('sDur').value,buffer_mins:document.getElementById('sBuf').value,price_sdg:document.getElementById('sPrice').value,peak_price_sdg:document.getElementById('sPeak').value,deposit_required_sdg:document.getElementById('sDep').value,commission_pct:document.getElementById('sCom').value})){ document.getElementById('sName').value=''; toast('✅ تمت إضافة الخدمة'); } }
async function addResource(){ if(await api('add_resource',{resource_name:document.getElementById('rName').value,resource_type:document.getElementById('rType').value,commission_pct:document.getElementById('rCom').value})){ document.getElementById('rName').value=''; toast('✅ تمت إضافة المورد'); } }
async function sellPackage(){ if(await api('sell_package',{customer_name:document.getElementById('pkCust').value,customer_phone:document.getElementById('pkPhone').value,package_name:document.getElementById('pkName').value,total_sessions:document.getElementById('pkSess').value,price_paid_sdg:document.getElementById('pkPaid').value})){ document.getElementById('pkCust').value=''; toast('🎟️ تم تفعيل الباقة'); } }
async function createBooking(){
  const r = await api('create_booking',{
    booking_mode: document.getElementById('bMode').value, service_id: document.getElementById('bSvc').value,
    resource_id: document.getElementById('bRes').value || null, customer_key: document.getElementById('bErpCust').value,
    customer_name: document.getElementById('bCName').value, customer_phone: document.getElementById('bCPhone').value,
    start_at: document.getElementById('bStart').value.replace('T',' '), deposit_sdg: document.getElementById('bDep').value,
    package_id: document.getElementById('bPkg').value || null, intake_note: document.getElementById('bIntake').value
  });
  if(r){ document.getElementById('bCName').value=''; document.getElementById('bIntake').value=''; toast('✅ تم تأكيد الحجز' + (r.booking?.token_no?' ('+r.booking.token_no+')':'')); }
}
async function setSt(id,st){ if(await api('update_status',{booking_id:id,status:st})) toast('✅ تم تحديث حالة الحجز'); }

const d0 = new Date(Date.now()+30*60000); d0.setMinutes(d0.getMinutes()-d0.getTimezoneOffset());
document.getElementById('bStart').value = d0.toISOString().slice(0,16);
api('bootstrap');
</script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v219" defer></script>
<script src="js/atomic-worldclass-addons.js?v=2027_v201" defer></script>
</body>
</html>
