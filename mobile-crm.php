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
<title>🤝 عملائي — علاقات العملاء المصغّرة ورادار المنقطعين وطلبات البضاعة</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<script src="js/mobile-offline-5suite.js?v=2027_12_27_v182"></script>
<style>
:root{--bg:#070a14;--card:#0f172a;--card2:#182442;--bd:#283a61;--txt:#f8fafc;--mut:#94a3b8;--pri:#f97316;--ok:#10b981;--gold:#f59e0b;--red:#ef4444;--sky:#38bdf8}
body.light{--bg:#f8f6f3;--card:#ffffff;--card2:#fff7ed;--bd:#cbd5e1;--txt:#0f172a;--mut:#475569}
*{box-sizing:border-box;font-family:'Cairo',sans-serif}
body{margin:0;background:var(--bg);color:var(--txt);padding-bottom:80px}
.wrap{max-width:1240px;margin:0 auto;padding:10px}
.top{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;background:linear-gradient(135deg,#9a3412,#0f172a);color:#fff;padding:12px 14px;border-radius:16px;border:1px solid #fb923c66;margin-bottom:10px}
.top h1{margin:0;font-size:1.15rem;font-weight:900}
.tbtns{display:flex;gap:6px;flex-wrap:wrap}
.btn{border:1px solid var(--bd);background:var(--card2);color:var(--txt);padding:7px 11px;border-radius:10px;font-weight:800;font-size:.82rem;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:5px}
.btn.pri{background:var(--pri);color:#fff;border-color:var(--pri)}
.btn.ok{background:var(--ok);color:#022c22;border-color:var(--ok)}
.btn.gold{background:var(--gold);color:#1f1300;border-color:var(--gold)}
.btn.red{background:var(--red);color:#fff;border-color:var(--red)}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:8px;margin-bottom:10px}
.kpi{background:var(--card);border:1px solid var(--bd);border-radius:14px;padding:10px 12px}
.kpi .lbl{font-size:.75rem;color:var(--mut);font-weight:700}.kpi .val{font-size:1.18rem;font-weight:900;margin-top:2px}
.tabs{display:flex;gap:6px;overflow-x:auto;padding-bottom:6px;margin-bottom:10px}
.tab{white-space:nowrap;padding:8px 13px;border-radius:12px;border:1px solid var(--bd);background:var(--card);color:var(--mut);font-weight:800;font-size:.84rem;cursor:pointer}
.tab.active{background:var(--pri);color:#fff;border-color:var(--pri)}
.pane{display:none}.pane.active{display:block}
.card{background:var(--card);border:1px solid var(--bd);border-radius:14px;padding:12px;margin-bottom:10px}
.card h3{margin:0 0 8px;font-size:.96rem;font-weight:900}
.grid2{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:8px}
.inp,select{width:100%;padding:8px 10px;border-radius:10px;border:1px solid var(--bd);background:var(--bg);color:var(--txt);font-weight:700;font-size:.85rem}
label{display:block;font-size:.75rem;color:var(--mut);font-weight:800;margin-bottom:3px}
.row{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:9px 0;border-bottom:1px solid var(--bd);font-size:.85rem;flex-wrap:wrap}
.row:last-child{border-bottom:none}
.pill{padding:3px 8px;border-radius:999px;font-size:.72rem;font-weight:900;display:inline-block}
.pill.inactive,.pill.bad{background:#ef444426;color:#f87171;border:1px solid #ef444466}
.pill.cooling,.pill.warn{background:#f59e0b26;color:#fbbf24;border:1px solid #f59e0b66}
.pill.active,.pill.ok{background:#10b98126;color:#34d399;border:1px solid #10b98166}
.pill.vip{background:#a855f726;color:#d8b4fe;border:1px solid #a855f766}
.chips{display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-bottom:10px}
.chip{padding:5px 11px;border-radius:999px;border:1px solid var(--bd);background:var(--card2);color:var(--txt);font-weight:800;font-size:.78rem;cursor:pointer}
.chip.on{background:var(--pri);color:#fff;border-color:var(--pri)}
.bnav{position:fixed;bottom:0;left:0;right:0;background:var(--card);border-top:1.5px solid var(--bd);display:flex;justify-content:space-around;padding:7px 4px calc(7px + env(safe-area-inset-bottom,0px));z-index:50;box-shadow:0 -6px 20px rgba(0,0,0,.35)}
.bnav a{color:var(--txt);text-decoration:none;font-size:.72rem;font-weight:800;text-align:center}
#toast{position:fixed;top:14px;left:50%;transform:translateX(-50%);background:#9a3412;color:#fff;padding:9px 16px;border-radius:12px;font-weight:800;display:none;z-index:99;box-shadow:0 8px 24px #0006}
</style>
</head>
<body>
<div id="toast"></div>
<div class="wrap">
  <div class="top">
    <div>
      <h1>🤝 عملائي — علاقات العملاء المصغّرة ومتابعة التجارة</h1>
      <div style="font-size:.75rem;opacity:.88"><?= $companyName ?> • رادار العملاء المنقطعين (17 / 20 / 30 يوماً أو حسب وتيرة كل عميل) + سجل طلبات البضاعة + تنبيه وصول البضاعة للمخزن</div>
    </div>
    <div class="tbtns">
      <button class="btn gold" onclick="toggleCur()" id="curBtn">ج.س ⇄ $</button>
      <button class="btn" onclick="toggleTheme()">🌓 سمة</button>
      <a class="btn red" href="mobile-dashboard.php" aria-label="خروج ورجوع للرئيسية">✕ خروج</a>
    </div>
  </div>

  <div class="kpis">
    <div class="kpi" style="border-color:#ef4444"><div class="lbl">🔴 عملاء منقطعون عن الشراء</div><div class="val" style="color:var(--red)" id="kInact">0</div><div class="lbl" id="kVipRisk"></div></div>
    <div class="kpi" style="border-color:#10b981"><div class="lbl">✅ طلبات وصلت بضاعتها للمخزن!</div><div class="val" style="color:var(--ok)" id="kStockHit">0</div><div class="lbl" id="kOpenReq"></div></div>
    <div class="kpi" style="border-color:#f59e0b"><div class="lbl">🟡 عملاء في مرحلة الفتور</div><div class="val" style="color:var(--gold)" id="kCool">0</div><div class="lbl" id="kThresh"></div></div>
    <div class="kpi"><div class="lbl">💸 خسارة متوقعة من الانقطاع</div><div class="val" id="kLoss">0</div><div class="lbl">بناءً على متوسط فواتير المنقطعين</div></div>
  </div>

  <div class="tabs">
    <button class="tab active" onclick="showTab('t1',this)">📡 رادار العملاء المنقطعين</button>
    <button class="tab" onclick="showTab('t2',this)">📦 سجل الطلبات المختصر (وصلت المخزن!)</button>
    <button class="tab" onclick="showTab('t3',this)">📞 سجل الاتصالات والمتابعات</button>
    <button class="tab" onclick="showTab('t4',this)">⚙️ ضبط مهلة الانقطاع والعملاء</button>
  </div>

  <!-- TAB 1: INACTIVE RADAR -->
  <div id="t1" class="pane active">
    <div class="card">
      <h3>📡 فلتر الانقطاع الفوري (اختر عدد الأيام: تأخر 15، 17، 20، 30، 60 يوماً أو أي رقم مخصص)</h3>
      <div class="chips">
        <button class="chip" onclick="filterDays(0,this)">🤖 ذكي (حسب وتيرة كل عميل)</button>
        <button class="chip" onclick="filterDays(15,this)">تأخر ≥ 15 يوم</button>
        <button class="chip" onclick="filterDays(17,this)">تأخر ≥ 17 يوم</button>
        <button class="chip" onclick="filterDays(20,this)">تأخر ≥ 20 يوم</button>
        <button class="chip on" onclick="filterDays(30,this)">تأخر ≥ شهر (30 يوم)</button>
        <button class="chip" onclick="filterDays(60,this)">تأخر ≥ شهرين (60 يوم)</button>
        <input class="inp" type="number" id="customDaysInp" style="width:110px" placeholder="أيام مخصصة" onchange="filterDays(Number(this.value||0))">
      </div>
      <div id="radarList"></div>
    </div>
  </div>

  <!-- TAB 2: QUICK ORDER & BACK-IN-STOCK -->
  <div id="t2" class="pane">
    <div class="card">
      <h3>⚡ تسجيل طلب عميل في 3 ثوانٍ (بضاعة غير متوفرة / طلبية موعودة)</h3>
      <div class="grid2">
        <div><label>اسم العميل</label><input class="inp" id="rCust" placeholder="اسم العميل"></div>
        <div><label>هاتف العميل (للواتساب فور الوصول)</label><input class="inp" id="rPhone" placeholder="249..."></div>
        <div><label>البضاعة المطلوبة (يطابق تلقائياً مع المخزن!)</label><input class="inp" id="rItem" placeholder="مثال: زيت طبخ كرتونة"></div>
        <div><label>الكمية المطلوبة</label><input class="inp" type="number" id="rQty" value="1"></div>
        <div><label>تاريخ الوعد بالتسليم</label><input class="inp" type="date" id="rProm"></div>
        <div><label>ملاحظة / نوع الطلب</label><select id="rKind"><option value="wishlist">🔔 انتظار توفر بالمخزن (Back-in-Stock)</option><option value="quick_order">⚡ طلب مختصر جاهز</option><option value="special_import">🚢 طلب خاص / استيراد</option></select></div>
      </div>
      <div style="margin-top:10px"><button class="btn pri" onclick="addReq()">💾 حفظ الطلب وتفعيل رادار المخزن</button></div>
    </div>
    <div class="card"><h3>📦 سجل الطلبات المفتوحة (يضيء بالأخضر لحظة دخول البضاعة للمخزن!)</h3><div id="reqList"></div></div>
  </div>

  <!-- TAB 3: TOUCHPOINTS -->
  <div id="t3" class="pane">
    <div class="card"><h3>📞 سجل الاتصالات ورسائل الاستعادة والمتابعات</h3><div id="tpList"></div></div>
  </div>

  <!-- TAB 4: SETTINGS & CUSTOM CUSTOMER CYCLE -->
  <div id="t4" class="pane">
    <div class="card">
      <h3>⚙️ إعدادات مهلة الانقطاع الافتراضية وتصنيف VIP</h3>
      <div class="grid2">
        <div><label>مهلة الانقطاع الافتراضية (يوم)</label><input class="inp" type="number" id="sInact"></div>
        <div><label>بداية تحذير الفتور (يوم)</label><input class="inp" type="number" id="sWarn"></div>
        <div><label>حد مشتريات عميل VIP (ج.س)</label><input class="inp" type="number" id="sVip"></div>
      </div>
      <div style="margin-top:10px"><button class="btn pri" onclick="saveSettings()">💾 حفظ إعدادات الرادار</button></div>
    </div>
    <div class="card">
      <h3>👤 إضافة / تخصيص دورة شراء خاصة لعميل (مثلاً يشتري كل 17 يوماً)</h3>
      <div class="grid2">
        <div><label>اسم العميل</label><input class="inp" id="pName" placeholder="اسم العميل"></div>
        <div><label>الهاتف</label><input class="inp" id="pPhone" placeholder="249..."></div>
        <div><label>دورة الشراء الخاصة به (يوم)</label><input class="inp" type="number" id="pCyc" placeholder="17"></div>
        <div><label>التصنيف</label><select id="pTier"><option value="standard">عميل عادي</option><option value="vip">⭐ عميل VIP</option></select></div>
        <div><label>الأصناف التي يفضلها دائماً</label><input class="inp" id="pFav" placeholder="سكر، زيت، دقيق"></div>
      </div>
      <div style="margin-top:10px"><button class="btn ok" onclick="saveProfile()">💾 حفظ ملف العميل</button></div>
    </div>
  </div>
</div>

<div class="bnav">
  <a href="mobile-dashboard.php">🏠<br>الرئيسية</a>
  <a href="mobile-makhzani.php">📦<br>مخزني</a>
  <a href="mobile-schedule.php">🗓️<br>مواعيدي</a>
  <a href="mobile-crm.php" style="color:var(--pri)">🤝<br>عملائي</a>
  <a href="mobile-zakat.php">🕌<br>زكاتي</a>
</div>

<script>
let STATE = null, CUR = 'SDG', CUR_DAYS = 0;
if (localStorage.getItem('magaies_light_tone') && localStorage.getItem('magaies_light_tone') !== 'dark_midnight') document.body.classList.add('light');
function toggleTheme(){ document.body.classList.toggle('light'); }
function toggleCur(){ CUR = CUR === 'SDG' ? 'USD' : 'SDG'; document.getElementById('curBtn').textContent = CUR === 'SDG' ? 'ج.س ⇄ $' : '$ ⇄ ج.س'; if(STATE) render(STATE); }
function fmt(v){ const fx = (STATE && STATE.fx_rate) || 2500; const n = CUR === 'USD' ? (Number(v||0)/fx) : Number(v||0); return n.toLocaleString('en-US',{maximumFractionDigits:CUR==='USD'?2:0}) + (CUR==='USD'?' $':' ج.س'); }
function toast(m, err){ const t=document.getElementById('toast'); t.textContent=m; t.style.background=err?'#b91c1c':'#9a3412'; t.style.display='block'; setTimeout(()=>t.style.display='none',3200); }
function showTab(id, el){ document.querySelectorAll('.pane').forEach(p=>p.classList.remove('active')); document.querySelectorAll('.tab').forEach(b=>b.classList.remove('active')); document.getElementById(id).classList.add('active'); el.classList.add('active'); }
function uuid(){ return 'crm_' + Date.now() + '_' + Math.random().toString(36).slice(2,8); }

async function api(action, payload={}){
  const body = Object.assign({action, tx_uuid: uuid()}, payload);
  if (window.MobileOffline5Suite && !navigator.onLine && action !== 'bootstrap') {
    window.MobileOffline5Suite.enqueue('api/crm_engine.php', body, '🤝 عملائي: ' + action);
    toast('📡 تم الحفظ في طابور الأوفلاين');
    return null;
  }
  const url = action==='bootstrap' ? ('api/crm_engine.php?action=bootstrap&days=' + CUR_DAYS) : 'api/crm_engine.php';
  const r = await fetch(url, {
    method: action==='bootstrap'?'GET':'POST',
    headers: {'Content-Type':'application/json'},
    body: action==='bootstrap'?undefined:JSON.stringify(body)
  });
  const j = await r.json();
  if (!j.success) { toast('❌ ' + (j.error||'خطأ'), true); return null; }
  STATE = j.data; render(STATE); return j;
}

function filterDays(d, el){
  CUR_DAYS = d;
  if(el){ document.querySelectorAll('.chip').forEach(c=>c.classList.remove('on')); el.classList.add('on'); }
  api('bootstrap');
}

function render(d){
  document.getElementById('kInact').textContent = d.kpis.inactive_count;
  document.getElementById('kVipRisk').textContent = 'منهم VIP معرض للفقد: ' + d.kpis.vip_at_risk;
  document.getElementById('kStockHit').textContent = d.kpis.stock_arrived_matches;
  document.getElementById('kOpenReq').textContent = 'إجمالي الطلبات المفتوحة: ' + d.kpis.open_requests + ' (متأخر: ' + d.kpis.overdue_requests + ')';
  document.getElementById('kCool').textContent = d.kpis.cooling_count;
  document.getElementById('kThresh').textContent = 'مهلة الفحص الحالية: ' + d.active_threshold_days + ' يوم';
  document.getElementById('kLoss').textContent = fmt(d.kpis.est_monthly_loss_sdg);

  document.getElementById('radarList').innerHTML = d.radar.length ? d.radar.map(c=>{
    const stLbl = c.status==='inactive' ? ('🔴 منقطع ('+c.days_since_purchase+' يوم)') : (c.status==='cooling' ? ('🟡 فاتر ('+c.days_since_purchase+' يوم)') : (c.status==='active' ? ('🟢 نشط ('+c.days_since_purchase+' يوم)') : '🆕 جديد'));
    const waMsg = encodeURIComponent(`مرحباً أستاذ ${c.name}، نفتقد تواصلكم معنا في <?= $companyName ?>! وصلتنا بضائع جديدة${c.favorite_items?' منها '+c.favorite_items:''} ويسعدنا خدمتك في أي وقت.`);
    return `<div class="row">
      <div>
        <b>${c.name}</b> <span class="pill ${c.status}">${stLbl}</span> ${c.is_vip?'<span class="pill vip">⭐ VIP</span>':''}
        <div style="font-size:.75rem;color:var(--mut)">آخر شراء: ${c.last_purchase_date||'لا يوجد'} • مهلة التنبيه: ${c.effective_threshold_days} يوم ${c.auto_cadence_days?'(معدله كل '+c.auto_cadence_days+' يوم)':''} • رصيد: ${fmt(c.balance_sdg)} ${c.favorite_items?'• يفضل: '+c.favorite_items:''}</div>
      </div>
      <div style="display:flex;gap:5px;flex-wrap:wrap">
        ${c.phone?`<a class="btn pri" href="tel:${c.phone}" onclick="quickTouch('${c.customer_key}','${c.name.replace(/'/g,'')}','call')">📞 اتصال</a><a class="btn ok" target="_blank" href="https://wa.me/${c.phone.replace(/\D/g,'')}?text=${waMsg}" onclick="quickTouch('${c.customer_key}','${c.name.replace(/'/g,'')}','whatsapp')">💬 استعادة واتساب</a>`:''}
        <button class="btn" onclick="logNote('${c.customer_key}','${c.name.replace(/'/g,'')}')">📝 سجل متابعة</button>
      </div>
    </div>`;
  }).join('') : '<div style="color:var(--mut);font-size:.84rem">لا يوجد عملاء مسجلون بعد — سيظهرون تلقائياً من فواتيرك أو أضفهم من تبويب الضبط.</div>';

  document.getElementById('reqList').innerHTML = d.requests.length ? d.requests.map(r=>{
    const waStock = encodeURIComponent(`أهلاً أستاذ ${r.customer_name}، نبشرك بأن البضاعة التي طلبتها (${r.item_name} — كمية ${r.qty}) وصلت المخزن الآن ومتوفرة لك!`);
    return `<div class="row">
      <div>
        <b>${r.customer_name}: ${r.item_name} (×${r.qty})</b>
        ${r.stock_arrived?`<span class="pill ok">✅ البضاعة وصلت المخزن! (متوفر: ${r.live_stock_qty})</span>`:`<span class="pill warn">⏳ انتظار توفير (مخزن: ${r.live_stock_qty})</span>`}
        ${r.is_overdue?'<span class="pill bad">⚠️ تجاوز تاريخ الوعد!</span>':''}
        <div style="font-size:.75rem;color:var(--mut)">موعد التسليم: ${r.promised_date||'-'} • متابعة: ${r.next_followup_at||'-'}</div>
      </div>
      <div style="display:flex;gap:5px;flex-wrap:wrap">
        ${r.customer_phone && r.stock_arrived?`<a class="btn ok" target="_blank" href="https://wa.me/${r.customer_phone.replace(/\D/g,'')}?text=${waStock}">💬 بلّغه بالوصول</a>`:''}
        <button class="btn pri" onclick="setReqStat(${r.id},'delivered')">✅ تم التسليم</button>
        <button class="btn red" onclick="setReqStat(${r.id},'cancelled')">✖️ إلغاء</button>
      </div>
    </div>`;
  }).join('') : '<div style="color:var(--mut);font-size:.84rem">لا توجد طلبات انتظار مفتوحة حالياً.</div>';

  document.getElementById('tpList').innerHTML = d.touchpoints.length ? d.touchpoints.map(t=>`
    <div class="row"><div><b>${t.customer_name}</b> <span class="pill ok">${t.channel}</span> — ${t.summary||t.outcome}</div><span style="font-size:.74rem;color:var(--mut)">${t.created_at}</span></div>`).join('') : '<div style="color:var(--mut);font-size:.84rem">لا توجد سجلات تواصل بعد.</div>';

  document.getElementById('sInact').value = d.settings.default_inactive_days;
  document.getElementById('sWarn').value = d.settings.warn_days;
  document.getElementById('sVip').value = d.settings.vip_min_spend_sdg;
}

async function addReq(){
  if(await api('add_request',{customer_name:document.getElementById('rCust').value,customer_phone:document.getElementById('rPhone').value,item_name:document.getElementById('rItem').value,qty:document.getElementById('rQty').value,promised_date:document.getElementById('rProm').value,request_kind:document.getElementById('rKind').value})){
    document.getElementById('rCust').value=''; document.getElementById('rItem').value=''; toast('✅ تم تسجيل الطلب وربطه برادار المخزن');
  }
}
async function setReqStat(id,st){ if(await api('update_request_status',{request_id:id,status:st})) toast('✅ تم تحديث حالة الطلب'); }
function quickTouch(k,n,ch){ api('log_touchpoint',{customer_key:k,customer_name:n,channel:ch,outcome:'initiated',summary:'تواصل استعادة فوري ('+ch+')'}); }
async function logNote(k,n){
  const s = prompt('ملخص المكالمة / المتابعة مع ' + n + ':');
  if(!s) return;
  if(await api('log_touchpoint',{customer_key:k,customer_name:n,channel:'call',outcome:'connected',summary:s})) toast('✅ تم توثيق المتابعة');
}
async function saveSettings(){ if(await api('save_settings',{default_inactive_days:document.getElementById('sInact').value,warn_days:document.getElementById('sWarn').value,vip_min_spend_sdg:document.getElementById('sVip').value})) toast('✅ تم حفظ إعدادات الرادار'); }
async function saveProfile(){
  if(await api('upsert_profile',{customer_name:document.getElementById('pName').value,phone:document.getElementById('pPhone').value,custom_cycle_days:document.getElementById('pCyc').value,vip_tier:document.getElementById('pTier').value,favorite_items:document.getElementById('pFav').value})){
    document.getElementById('pName').value=''; toast('✅ تم حفظ ملف العميل ودورته الخاصة');
  }
}

document.getElementById('rProm').value = new Date(Date.now()+3*86400000).toISOString().slice(0,10);
api('bootstrap');
</script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v214" defer></script>
<script src="js/atomic-worldclass-addons.js?v=2027_v201" defer></script>
</body>
</html>
