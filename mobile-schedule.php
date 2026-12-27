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
<title>🗓️ مواعيدي — الحوكمة الزمنية وخزنة الوثائق والجرس اللحظي</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<script src="js/mobile-offline-5suite.js?v=2027_12_27_v182"></script>
<style>
:root{--bg:#060916;--card:#0f172a;--card2:#172544;--bd:#283a61;--txt:#f8fafc;--mut:#94a3b8;--pri:#6366f1;--ok:#10b981;--gold:#f59e0b;--red:#ef4444;--sky:#38bdf8}
body.light{--bg:#f4f6fb;--card:#ffffff;--card2:#eef2ff;--bd:#cbd5e1;--txt:#0f172a;--mut:#475569}
*{box-sizing:border-box;font-family:'Cairo',sans-serif}
body{margin:0;background:var(--bg);color:var(--txt);padding-bottom:80px}
.wrap{max-width:1240px;margin:0 auto;padding:10px}
.top{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;background:linear-gradient(135deg,#312e81,#0f172a);color:#fff;padding:12px 14px;border-radius:16px;border:1px solid #818cf866;margin-bottom:10px}
.top h1{margin:0;font-size:1.15rem;font-weight:900}
.tbtns{display:flex;gap:6px;flex-wrap:wrap}
.btn{border:1px solid var(--bd);background:var(--card2);color:var(--txt);padding:7px 11px;border-radius:10px;font-weight:800;font-size:.82rem;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:5px}
.btn.pri{background:var(--pri);color:#fff;border-color:var(--pri)}
.btn.ok{background:var(--ok);color:#022c22;border-color:var(--ok)}
.btn.gold{background:var(--gold);color:#1f1300;border-color:var(--gold)}
.btn.red{background:var(--red);color:#fff;border-color:var(--red)}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:8px;margin-bottom:10px}
.kpi{background:var(--card);border:1px solid var(--bd);border-radius:14px;padding:10px 12px}
.kpi .lbl{font-size:.75rem;color:var(--mut);font-weight:700}.kpi .val{font-size:1.16rem;font-weight:900;margin-top:2px}
.tabs{display:flex;gap:6px;overflow-x:auto;padding-bottom:6px;margin-bottom:10px}
.tab{white-space:nowrap;padding:8px 13px;border-radius:12px;border:1px solid var(--bd);background:var(--card);color:var(--mut);font-weight:800;font-size:.84rem;cursor:pointer}
.tab.active{background:var(--pri);color:#fff;border-color:var(--pri)}
.pane{display:none}.pane.active{display:block}
.card{background:var(--card);border:1px solid var(--bd);border-radius:14px;padding:12px;margin-bottom:10px}
.card h3{margin:0 0 8px;font-size:.96rem;font-weight:900}
.grid2{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:8px}
.inp,select{width:100%;padding:8px 10px;border-radius:10px;border:1px solid var(--bd);background:var(--bg);color:var(--txt);font-weight:700;font-size:.85rem}
label{display:block;font-size:.75rem;color:var(--mut);font-weight:800;margin-bottom:3px}
.row{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:9px 0;border-bottom:1px solid var(--bd);font-size:.85rem;flex-wrap:wrap}
.row:last-child{border-bottom:none}
.pill{padding:3px 8px;border-radius:999px;font-size:.72rem;font-weight:900;display:inline-block}
.pill.green{background:#10b98126;color:#34d399;border:1px solid #10b98166}
.pill.amber{background:#f59e0b26;color:#fbbf24;border:1px solid #f59e0b66}
.pill.red,.pill.expired{background:#ef444426;color:#f87171;border:1px solid #ef444466}
.daysBox{display:flex;gap:5px;flex-wrap:wrap;margin-top:4px}
.dayChip{padding:5px 9px;border-radius:8px;border:1px solid var(--bd);background:var(--bg);color:var(--txt);font-size:.76rem;font-weight:800;cursor:pointer}
.dayChip.on{background:var(--pri);color:#fff;border-color:var(--pri)}
#ringModal{position:fixed;inset:0;background:rgba(0,0,0,.78);display:none;align-items:center;justify-content:center;z-index:120;padding:16px}
.ringCard{background:linear-gradient(145deg,#312e81,#0f172a);border:2px solid #f59e0b;border-radius:20px;padding:20px;max-width:440px;width:100%;color:#fff;text-align:center;box-shadow:0 0 40px #f59e0b66}
.bnav{position:fixed;bottom:0;left:0;right:0;background:var(--card);border-top:1.5px solid var(--bd);display:flex;justify-content:space-around;padding:7px 4px calc(7px + env(safe-area-inset-bottom,0px));z-index:50;box-shadow:0 -6px 20px rgba(0,0,0,.35)}
.bnav a{color:var(--txt);text-decoration:none;font-size:.72rem;font-weight:800;text-align:center}
#toast{position:fixed;top:14px;left:50%;transform:translateX(-50%);background:#312e81;color:#fff;padding:9px 16px;border-radius:12px;font-weight:800;display:none;z-index:99;box-shadow:0 8px 24px #0006}
</style>
</head>
<body>
<div id="toast"></div>
<div id="ringModal">
  <div class="ringCard">
    <div style="font-size:2.4rem">🔔</div>
    <h2 id="ringTitle" style="margin:6px 0">حان موعدك الآن!</h2>
    <div id="ringMeta" style="font-size:.88rem;opacity:.9;margin-bottom:14px"></div>
    <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap">
      <button class="btn ok" onclick="ringDone()">✅ تم الإنجاز</button>
      <button class="btn gold" onclick="ringSnooze(10)">⏰ غفوة 10د</button>
      <button class="btn" onclick="ringSnooze(60)">⏰ غفوة ساعة</button>
      <a class="btn pri" id="ringCallBtn" href="#" style="display:none">📞 اتصال الآن</a>
      <button class="btn red" onclick="stopBell()">إيقاف الجرس</button>
    </div>
  </div>
</div>

<div class="wrap">
  <div class="top">
    <div>
      <h1>🗓️ مواعيدي — الحوكمة الزمنية وخزنة الوثائق والجرس اللحظي</h1>
      <div style="font-size:.75rem;opacity:.88"><?= $companyName ?> • <span id="hijriHdr">...</span> • جرس باللحظة + تكرار ذكي + وثائق وضمانات + علاج ورياضة وصيام</div>
    </div>
    <div class="tbtns">
      <button class="btn gold" onclick="testBell()">🔔 اختبار الجرس</button>
      <button class="btn" onclick="enableNotif()">📢 الإشعارات</button>
      <button class="btn" onclick="toggleCur()" id="curBtn">ج.س ⇄ $</button>
      <button class="btn" onclick="toggleTheme()">🌓 سمة</button>
      <a class="btn red" href="mobile-dashboard.php" aria-label="خروج ورجوع للرئيسية">✕ خروج</a>
    </div>
  </div>

  <div class="kpis">
    <div class="kpi" style="border-color:#6366f1"><div class="lbl">🔔 مواعيد اليوم / يرن الآن</div><div class="val" id="kToday">0</div><div class="lbl" id="kRing"></div></div>
    <div class="kpi" style="border-color:#ef4444"><div class="lbl">🚦 وثائق منتهية / خطر ≤7 أيام</div><div class="val" style="color:var(--red)" id="kDanger">0</div><div class="lbl" id="kAmber"></div></div>
    <div class="kpi" style="border-color:#10b981"><div class="lbl">🌙 الصيام القادم (سُنّة)</div><div class="val" style="font-size:.95rem;color:var(--ok)" id="kFast">-</div><div class="lbl" id="kFastDate"></div></div>
    <div class="kpi"><div class="lbl">💰 ميزانية التجديدات (30 / 90 يوم)</div><div class="val" id="kBud">0</div><div class="lbl" id="kBud90"></div></div>
    <div class="kpi"><div class="lbl">📡 رادار الأنظمة الموحد</div><div class="val" style="color:var(--sky)" id="kCross">0</div><div class="lbl">شيكات، أسطول، إيجارات، زكاة</div></div>
  </div>

  <div class="tabs">
    <button class="tab active" onclick="showTab('t1',this)">🔔 المواعيد والجرس والتكرار الذكي</button>
    <button class="tab" onclick="showTab('t2',this)">📁 خزنة الوثائق والرخص والضمانات</button>
    <button class="tab" onclick="showTab('t3',this)">🌙 صيام الاثنين والخميس والأيام البيض</button>
    <button class="tab" onclick="showTab('t4',this)">📡 الرادار الموحد للأنظمة</button>
  </div>

  <!-- TAB 1: EVENTS + SMART RECURRENCE + LIVE BELL -->
  <div id="t1" class="pane active">
    <div class="card">
      <h3>➕ برمجة موعد / اتصال / مقابلة / علاج / رياضة / روتين (مع التكرار الذكي والجرس اللحظي)</h3>
      <div class="grid2">
        <div><label>التصنيف</label>
          <select id="eCat">
            <option value="meeting">🤝 اجتماع</option><option value="call">📞 اتصال مهم بفلان</option>
            <option value="interview">👤 مقابلة</option><option value="sport">🏃 رياضة / تمرين</option>
            <option value="routine">☀️ روتين يومي / عادة</option><option value="medical">🏥 موعد علاج / دواء</option>
            <option value="travel">✈️ تذكرة سفر / طيران</option><option value="vacation">🌴 إجازة</option>
          </select>
        </div>
        <div><label>عنوان الموعد</label><input class="inp" id="eTitle" placeholder="مثال: اتصال بالمورد / اجتماع / تمرين مشي"></div>
        <div><label>التاريخ والوقت الدقيق (باللحظة)</label><input class="inp" type="datetime-local" id="eDue"></div>
        <div><label>نظام التكرار الذكي</label>
          <select id="eRec" onchange="toggleRec()">
            <option value="once">مرة واحدة</option>
            <option value="hourly">⏰ كل ساعة</option>
            <option value="every_n_hours">⏰ كل (N) ساعات</option>
            <option value="daily">📅 كل يوم</option>
            <option value="every_n_days">📅 كل (N) أيام (مثلاً كل 10 أيام)</option>
            <option value="weekdays">🗓️ أيام محددة بالأسبوع (مثلاً كل خميس / ثلاثاء)</option>
            <option value="monthly">📆 كل شهر</option>
            <option value="yearly">📆 كل سنة</option>
            <option value="hijri_white_days">🌕 الأيام البيض هجرياً (13-14-15)</option>
          </select>
        </div>
        <div id="fInt" style="display:none"><label>قيمة الفاصل (N ساعة أو يوم)</label><input class="inp" type="number" min="1" value="10" id="eInt"></div>
        <div><label>اسم الشخص / الجهة (اختياري)</label><input class="inp" id="eContact" placeholder="اسم العميل / الطبيب"></div>
        <div><label>رقم الهاتف (للاتصال / واتساب فور الجرس)</label><input class="inp" id="ePhone" placeholder="249..."></div>
        <div><label>المكان / رقم الرحلة PNR</label><input class="inp" id="eLoc" placeholder="المكتب / المطار / المستشفى"></div>
        <div><label>تنبيه مسبق قبل الموعد (دقيقة)</label><input class="inp" type="number" value="15" id="eRem"></div>
      </div>
      <div id="fDays" style="display:none;margin-top:8px">
        <label>اختر أيام الأسبوع للتكرار:</label>
        <div class="daysBox">
          <button type="button" class="dayChip" data-d="6" onclick="this.classList.toggle('on')">السبت</button>
          <button type="button" class="dayChip" data-d="0" onclick="this.classList.toggle('on')">الأحد</button>
          <button type="button" class="dayChip" data-d="1" onclick="this.classList.toggle('on')">الاثنين</button>
          <button type="button" class="dayChip" data-d="2" onclick="this.classList.toggle('on')">الثلاثاء</button>
          <button type="button" class="dayChip" data-d="3" onclick="this.classList.toggle('on')">الأربعاء</button>
          <button type="button" class="dayChip" data-d="4" onclick="this.classList.toggle('on')">الخميس</button>
          <button type="button" class="dayChip" data-d="5" onclick="this.classList.toggle('on')">الجمعة</button>
        </div>
      </div>
      <div style="margin-top:10px"><button class="btn pri" onclick="addEvent()">🔔 جدولة الموعد وتفعيل الجرس اللحظي</button></div>
    </div>
    <div class="card"><h3>📋 جدول المواعيد والروتين والرياضة النشط (مع العداد التنازلي الحي)</h3><div id="eventsList"></div></div>
  </div>

  <!-- TAB 2: DOCUMENT & WARRANTY VAULT -->
  <div id="t2" class="pane">
    <div class="card">
      <h3>➕ إضافة وثيقة / رخصة / إقامة / تأمين / سجل تجاري / جواز / ضمان جهاز</h3>
      <div class="grid2">
        <div><label>نوع الوثيقة</label>
          <select id="dType">
            <option value="license">📜 رخصة تجارية / مهنية</option><option value="iqama">🪪 إقامة / هوية</option>
            <option value="passport">🛂 جواز سفر (إنذار قاعدة 6 أشهر!)</option><option value="insurance">🛡️ وثيقة تأمين</option>
            <option value="cr">🏢 سجل تجاري / ضرائب</option><option value="warranty">🔧 ضمان جهاز / فاتورة</option>
            <option value="travel_ticket">✈️ تذكرة طيران / تأشيرة</option><option value="personal">📁 وثيقة شخصية أخرى</option>
          </select>
        </div>
        <div><label>اسم الوثيقة / الأصل</label><input class="inp" id="dTitle" placeholder="مثال: تجديد السجل التجاري / جواز السفر / ضمان المولد"></div>
        <div><label>تاريخ الانتهاء</label><input class="inp" type="date" id="dExp"></div>
        <div><label>رقم الوثيقة / التسلسلي</label><input class="inp" id="dNum" placeholder="رقم السجل / الجواز / Serial"></div>
        <div><label>صاحب الوثيقة / الجهة</label><input class="inp" id="dHolder" placeholder="الاسم أو المنشأة"></div>
        <div><label>تكلفة التجديد المتوقعة (ج.س)</label><input class="inp" type="number" id="dCost" value="0"></div>
        <div><label>تنبيه قبل الانتهاء بـ (يوم)</label><input class="inp" type="number" id="dAlert" value="30"></div>
        <div><label>إخفاء الرقم بقفل PIN؟</label><select id="dSecret"><option value="0">لا (ظاهر)</option><option value="1">🔒 نعم (مشفر بـ Manager PIN)</option></select></div>
      </div>
      <div style="margin-top:10px"><button class="btn pri" onclick="addDoc()">💾 حفظ في الخزنة وتفعيل الرادار</button></div>
    </div>
    <div class="card"><h3>🚦 خزنة الوثائق والضمانات (إشارة مرورية + أرشيف التجديد)</h3><div id="docsList"></div></div>
  </div>

  <!-- TAB 3: SUNNAH FASTING & HIJRI TEMPORAL GOVERNANCE -->
  <div id="t3" class="pane">
    <div class="card" style="border-color:#10b981">
      <h3>🌙 الحوكمة الزمنية الشرعية — صيام الاثنين والخميس والأيام البيض (13-14-15 هجري)</h3>
      <div style="font-size:.82rem;color:var(--mut);margin-bottom:8px">محسوبة تلقائياً بالتقويم الهجري دون إدخال يدوي مع تذكير ليلة الصيام قبل السحور.</div>
      <div id="sunnahList"></div>
    </div>
  </div>

  <!-- TAB 4: CROSS-MODULE AUTO RADAR -->
  <div id="t4" class="pane">
    <div class="card" style="border-color:#38bdf8">
      <h3>📡 الرادار الموحد العابر للأنظمة (قراءة حية تلقائية دون تكرار الإدخال)</h3>
      <div style="font-size:.8rem;color:var(--mut);margin-bottom:8px">يسحب التنبيهات الحرجة تلقائياً من أسطولي، درع الشيكات، إيجاراتي، وزكاتي — وكل منظومة تبقى مستقلة في زرها الخاص.</div>
      <div id="crossList"></div>
    </div>
  </div>
</div>

<div class="bnav">
  <a href="mobile-dashboard.php">🏠<br>الرئيسية</a>
  <a href="mobile-makhzani.php">📦<br>مخزني</a>
  <a href="mobile-pdc.php">🏦<br>الشيكات</a>
  <a href="mobile-zakat.php">🕌<br>زكاتي</a>
  <a href="mobile-schedule.php" style="color:#818cf8">🗓️<br>مواعيدي</a>
</div>

<script>
let STATE = null, CUR = 'SDG', RING_EV = null, BELL_TIMER = null;
const RUNG_SET = new Set();
const CAT_MAP = {meeting:'🤝 اجتماع',call:'📞 اتصال',interview:'👤 مقابلة',sport:'🏃 رياضة',routine:'☀️ روتين',medical:'🏥 علاج',travel:'✈️ سفر',vacation:'🌴 إجازة'};
const REC_MAP = {once:'مرة واحدة',hourly:'كل ساعة',every_n_hours:'كل N ساعة',daily:'يومياً',every_n_days:'كل N يوم',weekdays:'أيام محددة',monthly:'شهرياً',yearly:'سنوياً',hijri_white_days:'الأيام البيض هجرياً'};

if (localStorage.getItem('magaies_light_tone') && localStorage.getItem('magaies_light_tone') !== 'dark_midnight') document.body.classList.add('light');
function toggleTheme(){ document.body.classList.toggle('light'); }
function toggleCur(){ CUR = CUR === 'SDG' ? 'USD' : 'SDG'; document.getElementById('curBtn').textContent = CUR === 'SDG' ? 'ج.س ⇄ $' : '$ ⇄ ج.س'; if(STATE) render(STATE); }
function fmt(v){ const fx = (STATE && STATE.fx_rate) || 2500; const n = CUR === 'USD' ? (Number(v||0)/fx) : Number(v||0); return n.toLocaleString('en-US',{maximumFractionDigits:CUR==='USD'?2:0}) + (CUR==='USD'?' $':' ج.س'); }
function toast(m, err){ const t=document.getElementById('toast'); t.textContent=m; t.style.background=err?'#b91c1c':'#312e81'; t.style.display='block'; setTimeout(()=>t.style.display='none',3200); }
function showTab(id, el){ document.querySelectorAll('.pane').forEach(p=>p.classList.remove('active')); document.querySelectorAll('.tab').forEach(b=>b.classList.remove('active')); document.getElementById(id).classList.add('active'); el.classList.add('active'); }
function uuid(){ return 'sc_' + Date.now() + '_' + Math.random().toString(36).slice(2,8); }
function toggleRec(){
  const v = document.getElementById('eRec').value;
  document.getElementById('fInt').style.display = (v==='every_n_hours'||v==='every_n_days'||v==='monthly')?'block':'none';
  document.getElementById('fDays').style.display = (v==='weekdays')?'block':'none';
}

// Real Web Audio API Pleasant Bell Chime (no external mp3 required, works offline!)
function playChime(){
  try {
    const ctx = new (window.AudioContext || window.webkitAudioContext)();
    [880, 1108.73, 1318.51].forEach((freq, idx) => {
      const o = ctx.createOscillator(), g = ctx.createGain();
      o.type = 'sine'; o.frequency.value = freq;
      g.gain.setValueAtTime(0.001, ctx.currentTime + idx*0.18);
      g.gain.exponentialRampToValueAtTime(0.25, ctx.currentTime + idx*0.18 + 0.04);
      g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + idx*0.18 + 0.7);
      o.connect(g); g.connect(ctx.destination);
      o.start(ctx.currentTime + idx*0.18); o.stop(ctx.currentTime + idx*0.18 + 0.75);
    });
  } catch(e){}
}
function testBell(){ playChime(); toast('🔔 الجرس اللحظي يعمل بنجاح!'); }
function enableNotif(){ if('Notification' in window) Notification.requestPermission().then(p=>toast(p==='granted'?'📢 تم تفعيل إشعارات الجهاز':'⚠️ تم رفض الإشعارات')); }
function stopBell(){ clearInterval(BELL_TIMER); BELL_TIMER=null; document.getElementById('ringModal').style.display='none'; }

function triggerAlarm(ev){
  RING_EV = ev;
  document.getElementById('ringTitle').textContent = (CAT_MAP[ev.category]||'🔔') + ': ' + ev.title;
  document.getElementById('ringMeta').textContent = 'الموعد: ' + ev.effective_due_at + (ev.contact_name ? ' • ' + ev.contact_name : '') + (ev.location_or_pnr ? ' • ' + ev.location_or_pnr : '');
  const cb = document.getElementById('ringCallBtn');
  if (ev.contact_phone) { cb.href = 'tel:' + ev.contact_phone; cb.style.display='inline-flex'; } else cb.style.display='none';
  document.getElementById('ringModal').style.display = 'flex';
  playChime();
  clearInterval(BELL_TIMER);
  BELL_TIMER = setInterval(playChime, 3500);
  if ('Notification' in window && Notification.permission === 'granted') {
    new Notification('🔔 مواعيدي: ' + ev.title, { body: ev.effective_due_at + ' ' + (ev.contact_name||'') });
  }
}

async function api(action, payload={}){
  const body = Object.assign({action, tx_uuid: uuid()}, payload);
  if (window.MobileOffline5Suite && !navigator.onLine && action !== 'bootstrap') {
    window.MobileOffline5Suite.enqueue('api/schedule_engine.php', body, '🗓️ مواعيدي: ' + action);
    toast('📡 تم الحفظ في طابور الأوفلاين');
    return null;
  }
  const r = await fetch('api/schedule_engine.php' + (action==='bootstrap'?'?action=bootstrap':''), {
    method: action==='bootstrap'?'GET':'POST',
    headers: {'Content-Type':'application/json'},
    body: action==='bootstrap'?undefined:JSON.stringify(body)
  });
  const j = await r.json();
  if (!j.success) {
    if (j.conflict && confirm(j.error + '\nهل تريد حفظ الموعد رغم التعارض؟')) {
      return api(action, Object.assign({}, payload, {allow_conflict: true}));
    }
    toast('❌ ' + (j.error||'خطأ'), true); return null;
  }
  if (j.data) { STATE = j.data; render(STATE); }
  return j;
}

function render(d){
  document.getElementById('hijriHdr').textContent = '🌙 ' + (d.hijri_today?.label || '');
  document.getElementById('kToday').textContent = d.kpis.events_today + ' / ' + d.kpis.events_ringing_now;
  document.getElementById('kRing').textContent = 'إجمالي النشط: ' + d.kpis.events_active + ' • أطول التزام: ' + d.kpis.max_streak;
  document.getElementById('kDanger').textContent = (d.kpis.docs_expired + d.kpis.docs_red);
  document.getElementById('kAmber').textContent = 'قريب الانتهاء: ' + d.kpis.docs_amber + ' / إجمالي: ' + d.kpis.docs_total;
  document.getElementById('kFast').textContent = d.kpis.next_sunnah_fast ? d.kpis.next_sunnah_fast.tags : '-';
  document.getElementById('kFastDate').textContent = d.kpis.next_sunnah_fast ? (d.kpis.next_sunnah_fast.date + ' (' + d.kpis.next_sunnah_fast.hijri + ')') : '';
  document.getElementById('kBud').textContent = fmt(d.kpis.renewal_budget_30d_sdg);
  document.getElementById('kBud90').textContent = 'خلال 90 يوم: ' + fmt(d.kpis.renewal_budget_90d_sdg);
  document.getElementById('kCross').textContent = d.kpis.cross_alerts_count;

  document.getElementById('eventsList').innerHTML = d.events.length ? d.events.map(ev=>`
    <div class="row">
      <div>
        <b>${CAT_MAP[ev.category]||ev.category}: ${ev.title}</b>
        <span class="pill ${ev.is_ringing?'red':'green'}">${REC_MAP[ev.recurrence_type]||ev.recurrence_type}${ev.recurrence_interval>1?' ('+ev.recurrence_interval+')':''}</span>
        ${ev.streak_count>0?`<span class="pill amber">🔥 ${ev.streak_count}</span>`:''}
        <div style="font-size:.76rem;color:var(--mut)">⏰ ${ev.effective_due_at} ${ev.contact_name?'• '+ev.contact_name:''} ${ev.location_or_pnr?'• '+ev.location_or_pnr:''}</div>
      </div>
      <div style="display:flex;gap:5px;flex-wrap:wrap">
        <button class="btn ok" onclick="doneEv(${ev.id})">✅ تم</button>
        <button class="btn gold" onclick="snoozeEv(${ev.id},15)">⏰ 15د</button>
        ${ev.contact_phone?`<a class="btn pri" href="tel:${ev.contact_phone}">📞</a><a class="btn ok" target="_blank" href="https://wa.me/${ev.contact_phone.replace(/\D/g,'')}?text=${encodeURIComponent('تذكير بالموعد: '+ev.title+' - '+ev.effective_due_at)}">💬</a>`:''}
        <button class="btn red" onclick="delEv(${ev.id})">🗑️</button>
      </div>
    </div>`).join('') : '<div style="color:var(--mut);font-size:.84rem">لا توجد مواعيد مجدولة بعد — أضف أول موعد أو روتين الآن.</div>';

  document.getElementById('docsList').innerHTML = d.docs.length ? d.docs.map(doc=>`
    <div class="row">
      <div>
        <b>${doc.title}</b> <span class="pill ${doc.traffic_light}">${doc.days_left<0?('منتهي منذ '+Math.abs(doc.days_left)+' يوم'):('متبقي '+doc.days_left+' يوم')}</span>
        ${doc.passport_6m_warn?'<span class="pill red">⚠️ أقل من 6 أشهر للسفر!</span>':''}
        <div style="font-size:.75rem;color:var(--mut)">انتهاء: ${doc.expiry_date} • رقم: ${doc.display_number||'-'} • تكلفة التجديد: ${fmt(doc.renewal_cost_sdg)}</div>
      </div>
      <div style="display:flex;gap:5px;flex-wrap:wrap">
        ${doc.is_secret==1?`<button class="btn gold" onclick="revealDoc(${doc.id})">🔐 كشف الرقم</button>`:''}
        <button class="btn ok" onclick="renewDoc(${doc.id})">♻️ تم التجديد</button>
        <button class="btn red" onclick="delDoc(${doc.id})">🗑️</button>
      </div>
    </div>`).join('') : '<div style="color:var(--mut);font-size:.84rem">خزنة الوثائق نظيفة — أضف رخصك، إقامتك، جوازك، أو ضماناتك.</div>';

  document.getElementById('sunnahList').innerHTML = d.sunnah_fasting.map(s=>`
    <div class="row">
      <div>
        <b>${s.tags}</b> ${s.is_white_day?'<span class="pill amber">🌕 أيام بيض</span>':''}
        <div style="font-size:.76rem;color:var(--mut)">📅 ${s.date} • 🌙 ${s.hijri} • متبقي ${s.days_left} يوم</div>
      </div>
      <button class="btn ${s.completed?'ok':''}" onclick="toggleSunnah('${s.sunnah_key}','${s.tags.replace(/'/g,'')}')">${s.completed?'✅ تم الصيام':'⬜ تسجيل صيام'}</button>
    </div>`).join('');

  document.getElementById('crossList').innerHTML = d.cross_radar.length ? d.cross_radar.map(c=>`
    <div class="row">
      <div><b>${c.source_label}: ${c.title}</b><div style="font-size:.75rem;color:var(--mut)">التاريخ: ${c.due_date} • متبقي ${c.days_left} يوم ${c.cost_sdg>0?'• القيمة: '+fmt(c.cost_sdg):''}</div></div>
      <a class="btn pri" href="${c.url}">فتح ↗</a>
    </div>`).join('') : '<div style="color:var(--mut);font-size:.84rem">لا توجد استحقاقات قريبة في الأنظمة الأخرى حالياً.</div>';
}

// 1-second live alarm checker
setInterval(()=>{
  if(!STATE || !STATE.events) return;
  const nowMs = Date.now();
  for(const ev of STATE.events){
    if(ev.bell_enabled != 1) continue;
    const dueMs = new Date(ev.effective_due_at.replace(' ','T')).getTime();
    const key = ev.id + '_' + ev.effective_due_at;
    if(!isNaN(dueMs) && dueMs <= nowMs && (nowMs - dueMs) < 300000 && !RUNG_SET.has(key)){
      RUNG_SET.add(key); triggerAlarm(ev); break;
    }
  }
}, 5000);

async function addEvent(){
  const days = Array.from(document.querySelectorAll('.dayChip.on')).map(b=>b.dataset.d).join(',');
  if(await api('add_event',{
    category: document.getElementById('eCat').value, title: document.getElementById('eTitle').value,
    next_due_at: document.getElementById('eDue').value.replace('T',' '),
    recurrence_type: document.getElementById('eRec').value, recurrence_interval: document.getElementById('eInt').value,
    recurrence_weekdays: days, contact_name: document.getElementById('eContact').value,
    contact_phone: document.getElementById('ePhone').value, location_or_pnr: document.getElementById('eLoc').value,
    remind_before_mins: document.getElementById('eRem').value
  })){ document.getElementById('eTitle').value=''; toast('🔔 تم جدولة الموعد وتفعيل الجرس اللحظي'); }
}
async function doneEv(id){ if(await api('complete_event',{event_id:id})) toast('✅ تم الإنجاز وتحديث الموعد القادم تلقائياً'); }
async function snoozeEv(id,m){ if(await api('snooze_event',{event_id:id,snooze_mins:m})) toast('⏰ تم تفعيل الغفوة'); }
async function delEv(id){ if(confirm('إلغاء الموعد؟') && await api('delete_item',{kind:'event',id})) toast('🗑️ تم الإلغاء'); }
async function ringDone(){ stopBell(); if(RING_EV) await doneEv(RING_EV.id); }
async function ringSnooze(m){ stopBell(); if(RING_EV) await snoozeEv(RING_EV.id, m); }

async function addDoc(){
  if(await api('add_doc',{
    doc_type: document.getElementById('dType').value, title: document.getElementById('dTitle').value,
    expiry_date: document.getElementById('dExp').value, doc_number: document.getElementById('dNum').value,
    holder_name: document.getElementById('dHolder').value, renewal_cost_sdg: document.getElementById('dCost').value,
    alert_days_before: document.getElementById('dAlert').value, is_secret: document.getElementById('dSecret').value==='1'
  })){ document.getElementById('dTitle').value=''; document.getElementById('dNum').value=''; toast('📁 تم حفظ الوثيقة وتفعيل رادار الانتهاء'); }
}
async function revealDoc(id){
  const pin = prompt('أدخل رمز المدير (Manager PIN) لكشف الرقم السري:');
  if(!pin) return;
  const r = await api('reveal_secret_doc',{doc_id:id,manager_pin:pin});
  if(r && r.success) alert('🔐 رقم الوثيقة: ' + r.doc_number);
}
async function renewDoc(id){
  const nd = prompt('أدخل تاريخ الانتهاء الجديد (YYYY-MM-DD):', new Date(Date.now()+365*86400000).toISOString().slice(0,10));
  if(!nd) return;
  const cost = prompt('تكلفة التجديد الفعلية (ج.س):', '0') || '0';
  if(await api('renew_doc',{doc_id:id,new_expiry_date:nd,renewal_cost_sdg:cost})) toast('♻️ تم التجديد وأرشفة النسخة القديمة بختم SHA-256');
}
async function delDoc(id){
  const pin = prompt('حذف وثيقة يتطلب رمز المدير (Manager PIN):');
  if(!pin) return;
  if(await api('delete_item',{kind:'doc',id,manager_pin:pin})) toast('🗑️ تم أرشفة الوثيقة');
}
async function toggleSunnah(k,t){ if(await api('toggle_sunnah',{sunnah_key:k,title:t})) toast('🌙 تم تحديث سجل الصيام'); }

// Default datetime-local = +30 mins
const defDt = new Date(Date.now() + 30*60000);
defDt.setMinutes(defDt.getMinutes() - defDt.getTimezoneOffset());
document.getElementById('eDue').value = defDt.toISOString().slice(0,16);
api('bootstrap');
</script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_12_27_v182" defer></script>
</body>
</html>
