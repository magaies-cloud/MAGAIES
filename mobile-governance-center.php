<?php
if (file_exists(__DIR__ . '/db_bridge.php')) require_once __DIR__ . '/db_bridge.php';
if (file_exists(__DIR__ . '/mobile_auth_guard.php')) require_once __DIR__ . '/mobile_auth_guard.php';
$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (function_exists('requireMobileAuth')) requireMobileAuth($pdo, false);
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<title>غرفة قيادة الحوكمة الذرية (5×1) — السيطرة ERP 2027</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
:root{--bg:#020617;--card:#0f172a;--card2:#17253d;--inp:#090f1f;--bdr:#334155;--txt:#fff;--mut:#94a3b8;--ok:#10b981;--gold:#f59e0b;--err:#ef4444;--sky:#0284c7;--bw:2px}
html[data-mode="light"]{--bg:#F1F5F9;--card:#FFF;--card2:#E2E8F0;--inp:#FFF;--bdr:#0f172a;--txt:#090400;--mut:#334155;--ok:#047857;--gold:#b45309;--err:#be123c;--sky:#0369a1;--bw:2.4px}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif}
body{background:var(--bg);color:var(--txt);min-height:100dvh;font-weight:900;padding-bottom:32px}
.hdr{position:sticky;top:0;z-index:40;background:var(--card);border-bottom:var(--bw) solid var(--bdr);padding:10px 12px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.wrap{max-width:1180px;margin:12px auto;padding:0 12px;display:grid;gap:12px}
.card{background:var(--card);border:var(--bw) solid var(--bdr);border-radius:18px;padding:13px;display:grid;gap:10px}
.mgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:9px}
.mcard{background:var(--card2);border:1.8px solid var(--bdr);border-radius:15px;padding:10px;display:grid;gap:5px;cursor:pointer}
.mcard.on{border-color:#38bdf8;box-shadow:0 0 14px rgba(56,189,248,.28)}
.pill{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:999px;font-size:.74rem;font-weight:900}
.p-ok{background:rgba(16,185,129,.2);color:#10b981;border:1px solid #10b981}
.p-warn{background:rgba(245,158,11,.2);color:#f59e0b;border:1px solid #f59e0b}
.p-err{background:rgba(239,68,68,.2);color:#ef4444;border:1px solid #ef4444}
.ibtn{border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:7px 11px;font-size:.8rem;font-weight:900;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:5px}
.ibtn.ok{background:linear-gradient(135deg,#10b981,#047857);color:#fff;border-color:#34d399}
.ibtn.gold{background:linear-gradient(135deg,#f59e0b,#b45309);color:#fff;border-color:#fbbf24}
input,select{background:var(--inp);color:var(--txt);border:var(--bw) solid var(--bdr);border-radius:11px;padding:8px 10px;font-size:.88rem;font-weight:900;width:100%}
.ev{background:var(--card2);border:1.6px solid var(--bdr);border-radius:13px;padding:9px 11px;display:grid;gap:4px}
.rowf{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.gov-tabs{display:grid;grid-template-columns:repeat(4,1fr);gap:6px}
.gov-tbtn{border:1.8px solid var(--bdr);background:var(--card);color:var(--txt);border-radius:13px;padding:9px 5px;font-size:.76rem;font-weight:900;cursor:pointer;text-align:center}
.gov-tbtn.on{background:linear-gradient(135deg,#059669,#0284c7);color:#fff;border-color:#34d399;box-shadow:0 4px 14px rgba(2,132,199,.3)}
.gov-pane{display:none;gap:11px}
.gov-pane.on{display:grid}
</style>
</head>
<body>
<header class="hdr">
  <div class="rowf">
    <span style="font-size:1.25rem">🛡️</span>
    <div>
      <div style="font-size:.98rem">غرفة الحوكمة والحارس الأمين</div>
      <div style="font-size:.7rem;color:var(--mut)">نسخة الاطمئنان • SHA-256 • WebAuthn • Zero-Touch AI</div>
    </div>
  </div>
  <div class="rowf">
    <span class="pill p-ok" id="chainBadge">⛓️ فحص...</span>
    <span class="pill p-ok" id="scoreBadge">🛡️ 100%</span>
    <a class="ibtn" href="mobile-store.php">🛍️ طلب</a>
    <a class="ibtn" href="mobile-cashier.php">🛒 كاشير</a>
    <a class="ibtn" href="mobile-dashboard.php">↩ الرئيسية</a>
    <button type="button" class="ibtn" onclick="toggleTheme()">🌓</button>
  </div>
</header>

<main class="wrap">
  <!-- PILLAR 1: 3-SECOND PEACE-OF-MIND HEARTBEAT STRIP -->
  <div id="guardianMountSlot"></div>

  <!-- SLEEK 4-TAB EXECUTIVE NAVIGATION (ZERO TEXT CLUTTER) -->
  <nav class="gov-tabs" id="govExecTabs">
    <button type="button" class="gov-tbtn on" onclick="switchGovPane('guard',this)">🛡️ الحارس والضبط</button>
    <button type="button" class="gov-tbtn" onclick="switchGovPane('bio',this)">🧬 البصمة والرادار</button>
    <button type="button" class="gov-tbtn" onclick="switchGovPane('auto',this)">🤖 الأتمتة الذاتية</button>
    <button type="button" class="gov-tbtn" onclick="switchGovPane('chain',this)">⛓️ السجل والوحدات</button>
  </nav>

  <!-- PANE 1: GUARDIAN QUICK TOOLS + OWNER WHATSAPP & PIN -->
  <div id="gp-guard" class="gov-pane on">
    <section class="card" style="border-color:#10b981">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px">
        <span style="font-size:.88rem">📲 خط واتساب المالك وقفل المدير السري</span>
        <span id="waStatusHint" class="pill p-warn">بانتظار الفحص</span>
      </div>
      <div style="display:grid;grid-template-columns:1fr auto auto;gap:7px">
        <input id="ownerWaPhone" dir="ltr" placeholder="رقم واتساب المالك (مثال: 249912345678)">
        <button type="button" class="ibtn ok" onclick="saveOwnerWa()">💾 حفظ</button>
        <button type="button" class="ibtn gold" onclick="testOwnerWa()">🚨 اختبار</button>
      </div>
      <div style="display:grid;grid-template-columns:1fr auto auto;gap:7px;padding-top:6px;border-top:1px dashed var(--bdr)">
        <input id="mgrPinInput" type="password" dir="ltr" maxlength="8" placeholder="🔐 رمز المدير السري (4-8 أرقام)">
        <button type="button" class="ibtn ok" onclick="saveMgrPin()">🔐 حفظ</button>
        <span id="pinStatusBadge" class="pill p-warn">غير مفعّل</span>
      </div>
    </section>

    <section class="card" style="border-color:#0284c7">
      <div style="font-size:.86rem">⚡ أدوات الاطمئنان الـ 7 بلمسة واحدة</div>
      <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:7px">
        <button type="button" class="ibtn" onclick="if(window.MgSovereignGuardian)window.MgSovereignGuardian.open('bridge')">🔄 الربح ⇄ الكاش</button>
        <button type="button" class="ibtn" onclick="if(window.MgSovereignGuardian)window.MgSovereignGuardian.open('horizon')">🔮 رادار 14 يوماً</button>
        <button type="button" class="ibtn" onclick="if(window.MgSovereignGuardian)window.MgSovereignGuardian.open('fourEyes')">⚖️ قاعدة العينين</button>
        <button type="button" class="ibtn" onclick="if(window.MgSovereignGuardian)window.MgSovereignGuardian.open('silence')">🔇 حارس الصمت</button>
        <button type="button" class="ibtn ok" onclick="if(window.MgSovereignGuardian)window.MgSovereignGuardian.open('continuity')">🛡️ النزاهة والنسخ</button>
        <button type="button" class="ibtn" style="border-color:#ef4444;color:#fca5a5" onclick="if(window.MgSovereignGuardian)window.MgSovereignGuardian.open('panic')">🛑 زر الطوارئ الأحمر</button>
      </div>
    </section>
  </div>

  <!-- PANE 2: WAVE 2 ZERO-TRUST BIOMETRIC VAULT + 5-LAYER AI ANOMALY RADAR -->
  <div id="gp-bio" class="gov-pane">
    <section class="card" style="border-color:#38bdf8">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px">
        <span style="font-size:.88rem">🧬 البصمة الحيوية WebAuthn + 📡 رادار الشذوذ AI</span>
        <span id="bioStatusBadge" class="pill p-warn">جاري الفحص...</span>
      </div>
      <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:7px">
        <button type="button" class="ibtn ok" onclick="enrollBiometricNow()">🧬 تسجيل بصمة الجهاز</button>
        <button type="button" class="ibtn" onclick="testBiometricNow()">✅ اختبار البصمة</button>
        <button type="button" class="ibtn gold" onclick="runAnomalyRadarNow(false)">📡 فحص رادار الشذوذ</button>
        <button type="button" class="ibtn" style="border-color:#ef4444;color:#fca5a5" onclick="runAnomalyRadarNow(true)">🚨 فحص + واتساب المالك</button>
      </div>
      <div id="bioDevicesList" style="display:grid;gap:6px"></div>
      <div id="anomalyRadarBox" style="display:grid;gap:6px"></div>
    </section>
  </div>

  <!-- PANE 3: WAVE 3 ZERO-TOUCH AUTONOMOUS OPERATIONS -->
  <div id="gp-auto" class="gov-pane">
    <section class="card" style="border-color:#a855f7">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px">
        <span style="font-size:.88rem">🤖 الأتمتة الذاتية الصفرية (Zero-Touch AI)</span>
        <span class="pill p-ok">نشط 100%</span>
      </div>
      <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:7px">
        <button type="button" class="ibtn ok" onclick="runDailyCloseNow(false)">🌙 معاينة الإغلاق اليومي</button>
        <button type="button" class="ibtn gold" onclick="runDailyCloseNow(true)">📲 إغلاق + واتساب المالك</button>
        <button type="button" class="ibtn" style="border-color:#a855f7;color:#d8b4fe" onclick="runAuto3WaySweepNow()">⚡ مطابقة ثلاثية آلية</button>
        <button type="button" class="ibtn" style="border-color:#38bdf8;color:#7dd3fc" onclick="if(window.MgVoiceCommand)window.MgVoiceCommand.open()">🎙️ أمر صوتي فوري</button>
      </div>
      <div id="wave3ResultBox" style="display:grid;gap:6px"></div>
    </section>
  </div>

  <!-- PANE 4: SHA-256 HASH-CHAIN LEDGER & MODULE SCORES -->
  <div id="gp-chain" class="gov-pane">
    <section class="mgrid" id="modCards"></section>

    <section class="card">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
        <span style="font-size:.88rem">⛓️ سجل الأختام المتسلسلة (SHA-256)</span>
        <div class="rowf">
        <select id="fMod" onchange="loadGov()" style="width:auto">
          <option value="all">كل الوحدات الخمس</option>
          <option value="cashier">🛒 كاشير POS</option>
          <option value="takeed">✓ تأكيد</option>
          <option value="makhzani">📦 مخزني والمندوب</option>
          <option value="vansales">🚚 المخزن المتحرك</option>
          <option value="procurement">🛡️ الدرع الذكي للمشتريات</option>
          <option value="pricing">⚡ درع التسعير الذكي</option>
          <option value="fleet">🚛 أسطولي الذكي</option>
          <option value="pdc">🏦 درع الشيكات والكمبيالات</option>
          <option value="jv">⚖️ ميزان الشراكات</option>
          <option value="labor">👷 أجور العمال</option>
          <option value="projects">🏗️ مشاريعي</option>
          <option value="mfg">🏭 مصنعي</option>
          <option value="rentals">🔑 إيجاراتي</option>
          <option value="zakat">🕌 زكاتي</option>
          <option value="schedule">🗓️ مواعيدي</option>
          <option value="crm">🤝 عملائي</option>
          <option value="bookings">📅 حجوزاتي</option>
          <option value="masroofy">💸 مصروفي</option>
          <option value="siyolaty">🌊 سيولتي</option>
          <option value="governance">🛡️ غرفة الحوكمة</option>
        </select>
        <select id="fSev" onchange="loadGov()" style="width:auto">
          <option value="all">كل الدرجات</option>
          <option value="critical">🚨 حرج فقط</option>
          <option value="warn">⚠️ تحذيرات</option>
          <option value="info">ℹ️ أختام عادية</option>
        </select>
        <button type="button" class="ibtn" onclick="loadGov()">🔄 تحديث</button>
      </div>
    </div>
    <div id="evList" style="display:grid;gap:7px"></div>
  </section>
  </div>
</main>

<script>
function switchGovPane(k, btn){
  document.querySelectorAll('.gov-pane').forEach(p => p.classList.remove('on'));
  document.querySelectorAll('.gov-tbtn').forEach(b => b.classList.remove('on'));
  const pane = document.getElementById('gp-' + k);
  if(pane) pane.classList.add('on');
  if(btn) btn.classList.add('on');
}
const MOD_MAP = { cashier:'🛒 كاشير POS', takeed:'✓ تأكيد', makhzani:'📦 مخزني والمندوب', vansales:'🚚 المخزن المتحرك', procurement:'🛡️ الدرع الذكي للمشتريات', pricing:'⚡ درع التسعير الذكي', fleet:'🚛 أسطولي الذكي', pdc:'🏦 درع الشيكات والكمبيالات', jv:'⚖️ ميزان الشراكات', labor:'👷 أجور العمال', projects:'🏗️ مشاريعي', mfg:'🏭 مصنعي', rentals:'🔑 إيجاراتي', zakat:'🕌 زكاتي', schedule:'🗓️ مواعيدي', crm:'🤝 عملائي', bookings:'📅 حجوزاتي', masroofy:'💸 مصروفي', siyolaty:'🌊 سيولتي', governance:'🛡️ الحوكمة' };
function fmt(n){ return Number(n||0).toLocaleString('en-US',{maximumFractionDigits:2}); }
function toggleTheme(){ const n=document.documentElement.getAttribute('data-mode')==='light'?'dark':'light'; document.documentElement.setAttribute('data-mode',n); localStorage.setItem('magaies_takeed_mode',n); }
document.documentElement.setAttribute('data-mode', localStorage.getItem('magaies_takeed_mode') || 'dark');

async function loadGov(){
  const m = document.getElementById('fMod').value, s = document.getElementById('fSev').value;
  const r = await fetch('api/governance_command_api.php?action=dashboard&module='+encodeURIComponent(m)+'&severity='+encodeURIComponent(s));
  const j = await r.json();
  if(!j.success) return;
  const ch = j.chain_integrity || {};
  const cb = document.getElementById('chainBadge');
  cb.textContent = ch.intact ? ('⛓️ سلسلة سليمة 100% ('+(ch.checked_blocks||0)+' ختم)') : ('🚨 كسر بالسلسلة: '+(ch.broken_links||0));
  cb.className = 'pill ' + (ch.intact ? 'p-ok' : 'p-err');
  const sb = document.getElementById('scoreBadge');
  sb.textContent = '🛡️ النزاهة: ' + j.global_score + '%';
  sb.className = 'pill ' + (j.global_score >= 85 ? 'p-ok' : 'p-warn');
  document.getElementById('ownerWaPhone').value = j.owner_wa_phone || '';
  const wh = document.getElementById('waStatusHint');
  wh.textContent = j.owner_wa_phone ? ('✅ مربوط بالرقم: +' + j.owner_wa_phone) : '⚠️ أدخل رقم واتساب المالك لتفعيل الإنذار التلقائي';
  wh.className = 'pill ' + (j.owner_wa_phone ? 'p-ok' : 'p-warn');
  const pb = document.getElementById('pinStatusBadge');
  if(pb){ pb.textContent = j.manager_pin_configured ? '🔐 قفل المدير مفعّل' : 'غير مفعّل'; pb.className = 'pill ' + (j.manager_pin_configured ? 'p-ok' : 'p-warn'); }

  document.getElementById('modCards').innerHTML = (j.modules||[]).map(x => `<div class="mcard ${m===x.key?'on':''}" onclick="document.getElementById('fMod').value='${x.key}';loadGov()">
    <div style="display:flex;justify-content:space-between"><b>${MOD_MAP[x.key]||x.label}</b><span class="pill ${x.score>=85?'p-ok':'p-warn'}">${x.score}%</span></div>
    <div style="font-size:.76rem;color:var(--mut)">أختام: ${x.total} • 🚨 حرج: <b style="color:var(--err)">${x.critical}</b> • ⚠️ تحذير: ${x.warn}</div>
    <div style="font-size:.72rem;color:#38bdf8">📲 إنذارات واتساب مرسلة: ${x.wa_alerts}</div>
  </div>`).join('');

  document.getElementById('evList').innerHTML = (j.events||[]).map(e => `<div class="ev" style="border-color:${e.severity==='critical'?'var(--err)':(e.severity==='warn'?'#f59e0b':'var(--bdr)')}">
    <div style="display:flex;justify-content:space-between;gap:6px;flex-wrap:wrap">
      <span>${e.severity==='critical'?'🚨':(e.severity==='warn'?'⚠️':'⛓️')} <b>[${MOD_MAP[e.module_name]||e.module_name}]</b> ${e.details}</span>
      <span style="font-family:monospace;font-size:.75rem;color:#38bdf8">${e.prev_hash.slice(0,6)} ➔ #${e.seal_hash}</span>
    </div>
    <div style="display:flex;justify-content:space-between;font-size:.73rem;color:var(--mut);flex-wrap:wrap;gap:6px">
      <span>👤 ${e.actor_name} • 💰 ${fmt(e.amount_sdg)} ج.س • 🕒 ${e.created_at}</span>
      <span>${Number(e.wa_dispatched)?'✅ أُرسل إنذار واتساب للمالك':(e.severity==='critical'?'📲 جاهز للتصعيد للمالك':'ختم موثّق')}</span>
    </div>
  </div>`).join('') || '<div style="text-align:center;color:var(--mut);padding:18px">السجل نظيف بالكامل — كل العمليات محمية بسلسلة الأختام الذرية.</div>';
}
async function saveOwnerWa(){
  const r = await fetch('api/governance_command_api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'save_owner_wa',owner_wa_phone:document.getElementById('ownerWaPhone').value})});
  const j = await r.json();
  if(j.success){ alert('✅ تم حفظ رقم واتساب الإنذار الفوري للمالك بختم #' + j.seal); loadGov(); } else alert(j.error||'خطأ');
}
async function saveMgrPin(){
  const r = await fetch('api/governance_command_api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'save_manager_pin',manager_pin:document.getElementById('mgrPinInput').value})});
  const j = await r.json();
  if(j.success){ document.getElementById('mgrPinInput').value=''; alert('✅ تم حفظ إعداد رمز المدير السري المشفر بختم #' + j.seal); loadGov(); } else alert(j.error||'خطأ');
}
async function testOwnerWa(){
  const r = await fetch('api/governance_command_api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'test_wa_alert'})});
  const j = await r.json();
  if(j.success){
    alert(j.dispatched_via_gateway ? ('✅ تم إرسال إنذار الواتساب الفوري لبوابة المالك! ختم #' + j.seal) : ('⛓️ تم توثيق الاختبار بختم #' + j.seal + ' (بوابة الواتساب غير نشطة حالياً — سيفتح رابط واتساب المباشر)'));
    if(!j.dispatched_via_gateway && j.wa_link) window.open(j.wa_link,'_blank');
    loadGov();
  } else alert(j.error||'تنبيه');
}
loadGov();

async function loadBiometricStatus(){
  try {
    const r = await fetch('api/sovereign_governance_v2_api.php?action=status');
    const j = await r.json();
    if(!j.success) return;
    const b = document.getElementById('bioStatusBadge');
    const creds = j.credentials || [];
    if(b){
      b.textContent = creds.length ? ('🧬 البصمة مفعلة ('+creds.length+' جهاز)') : '⚠️ لم تُسجل بصمة بعد';
      b.className = 'pill ' + (creds.length ? 'p-ok' : 'p-warn');
    }
    const list = document.getElementById('bioDevicesList');
    if(list){
      list.innerHTML = creds.map(c => `<div class="ev" style="border-color:#38bdf8">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;flex-wrap:wrap">
          <span>🧬 <b>${c.device_label}</b> (${c.user_label})</span>
          <button type="button" class="ibtn" style="border-color:#ef4444;color:#fca5a5;padding:4px 9px;font-size:.73rem" onclick="revokeBiometric(${c.id})">🚫 إلغاء</button>
        </div>
        <div style="font-size:.72rem;color:var(--mut)">عدد التوقيعات: ${c.sign_count} • آخر استخدام: ${c.last_used_at || 'جديد'}</div>
      </div>`).join('');
    }
  } catch(e){}
}
async function enrollBiometricNow(){
  if(!window.MgBiometricGuard){ alert('جاري تحميل وحدة البصمة — أعد المحاولة بعد لحظة'); return; }
  const res = await window.MgBiometricGuard.enroll();
  if(res && res.success){ alert('✅ تم تسجيل البصمة الحيوية بنجاح بختم #' + res.seal); loadBiometricStatus(); loadGov(); }
  else alert((res && res.error) || 'تعذر تسجيل البصمة');
}
async function testBiometricNow(){
  if(!window.MgBiometricGuard){ alert('جاري تحميل وحدة البصمة'); return; }
  const res = await window.MgBiometricGuard.requireApproval({ actionCode:'governance_test', label:'اختبار اعتماد عملية مالية حساسة بالبصمة', amountSdg: 0 });
  if(res && res.approved){ alert('✅ تم الاعتماد الفوري عبر (' + res.method + ') بختم #' + res.seal); loadBiometricStatus(); loadGov(); }
  else if(res && !res.canceled) alert(res.error || 'فشل الاعتماد');
}
async function revokeBiometric(id){
  if(!confirm('هل تريد إلغاء تفعيل هذه البصمة؟')) return;
  const r = await fetch('api/sovereign_governance_v2_api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'biometric_revoke',id})});
  const j = await r.json();
  if(j.success){ loadBiometricStatus(); loadGov(); }
}
async function runAnomalyRadarNow(escalateWa){
  const box = document.getElementById('anomalyRadarBox');
  if(box) box.innerHTML = '<div style="font-size:.8rem;color:#38bdf8">📡 جاري مسح الشذوذ الإحصائي وسلسلة الأختام...</div>';
  const r = await fetch('api/sovereign_governance_v2_api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'anomaly_radar_scan',days:14,escalate_wa:Boolean(escalateWa)})});
  const j = await r.json();
  if(!j.success){ if(box) box.innerHTML = '<div style="color:var(--err)">'+(j.error||'خطأ')+'</div>'; return; }
  const rad = j.radar || {};
  const fs = rad.findings || [];
  box.innerHTML = `<div class="ev" style="border-color:${rad.critical_count>0?'var(--err)':'#10b981'}">
    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px">
      <b>📡 نتيجة رادار الشذوذ AI (آخر ${j.window_days} يوم • ${rad.scanned_events||0} حدث)</b>
      <span class="pill ${rad.trust_score>=85?'p-ok':'p-err'}">درجة الثقة: ${rad.trust_score}%</span>
    </div>
    ${fs.length ? fs.map(f => `<div style="margin-top:6px;padding:7px 9px;border-radius:10px;border:1px solid ${f.severity==='critical'?'var(--err)':'#f59e0b'};font-size:.78rem">
      <div>${f.severity==='critical'?'🚨':'⚠️'} <b>${f.title}</b></div>
      <div style="color:var(--mut);margin-top:2px">${f.detail}</div>
      <div style="color:#38bdf8;margin-top:2px">💡 التوصية: ${f.recommended_action}</div>
    </div>`).join('') : '<div style="color:#10b981;font-size:.8rem;margin-top:4px">✅ لا توجد أي مؤشرات شذوذ أو تلاعب — السلسلة والحسابات نظيفة 100%.</div>'}
  </div>`;
  if(j.wa_escalated) loadGov();
}
setTimeout(loadBiometricStatus, 350);

async function runDailyCloseNow(sendWa){
  const box = document.getElementById('wave3ResultBox');
  if(box) box.innerHTML = '<div style="font-size:.8rem;color:#38bdf8">🌙 جاري تجهيز بطاقة الإغلاق اليومي الذاتي وتحليل القرارات...</div>';
  const r = await fetch('api/sovereign_autonomous_v3_api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'run_daily_close',send_whatsapp:Boolean(sendWa)})});
  const j = await r.json();
  if(!j.success){ if(box) box.innerHTML = '<div style="color:var(--err)">'+(j.error||'خطأ')+'</div>'; return; }
  const m = j.metrics || {};
  const ds = j.decisions || [];
  box.innerHTML = `<div class="ev" style="border-color:#10b981">
    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px">
      <b>🌙 بطاقة الإغلاق اليومي (${j.date}) • ختم #${j.seal}</b>
      <span class="pill p-ok">${j.wa_dispatched ? '✅ أُرسلت لواتساب المالك' : '📋 جاهزة'}</span>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:6px;margin-top:4px;font-size:.78rem">
      <div>🛒 المبيعات: <b>${fmt(m.sales_total)}</b></div>
      <div>📥 التحصيلات: <b>${fmt(m.receipts_total)}</b></div>
      <div>📤 المصروفات: <b>${fmt(m.expenses_total)}</b></div>
      <div>💧 صافي التدفق: <b style="color:${Number(m.net_cashflow)>=0?'#10b981':'#ef4444'}">${fmt(m.net_cashflow)}</b></div>
    </div>
    <div style="margin-top:6px;display:grid;gap:4px">
      ${ds.map((d,i)=>`<div style="font-size:.76rem;padding:5px 8px;border-radius:9px;background:rgba(56,189,248,.1);border:1px solid rgba(56,189,248,.35)"><b>${i+1}. ${d.title}:</b> ${d.action}</div>`).join('')}
    </div>
    ${(!j.wa_dispatched && j.wa_link) ? `<a class="ibtn gold" style="margin-top:6px;justify-content:center" target="_blank" href="${j.wa_link}">📲 إرسال البطاقة لواتساب المالك الآن</a>` : ''}
  </div>`;
  loadGov();
}

async function runAuto3WaySweepNow(){
  const box = document.getElementById('wave3ResultBox');
  if(box) box.innerHTML = '<div style="font-size:.8rem;color:#d8b4fe">⚡ جاري تشغيل المطابقة الثلاثية والرباعية الآلية (الإدارة بالاستثناء)...</div>';
  const r = await fetch('api/sovereign_autonomous_v3_api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'run_autonomous_3way_sweep'})});
  const j = await r.json();
  if(!j.success){ if(box) box.innerHTML = '<div style="color:var(--err)">'+(j.error||'خطأ')+'</div>'; return; }
  const posted = j.auto_posted || [];
  const excs = j.exceptions || [];
  box.innerHTML = `<div class="ev" style="border-color:${excs.length?'var(--err)':'#a855f7'}">
    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px">
      <b>⚡ نتيجة المطابقة الآلية (Zero-Touch)</b>
      <span>✅ مرحّل ذاتياً: <b>${posted.length}</b> • 🛑 استثناءات للمدير: <b style="color:var(--err)">${excs.length}</b></span>
    </div>
    ${excs.map(e=>`<div style="margin-top:5px;padding:6px 8px;border-radius:9px;border:1px solid var(--err);font-size:.77rem">🛑 <b>${e.po_no}</b> (${e.supplier}): ${(e.reasons||[]).map(x=>x.msg).join(' + ')}</div>`).join('')}
    ${(!posted.length && !excs.length) ? '<div style="font-size:.78rem;color:var(--mut);margin-top:4px">لا توجد أوامر شراء معلقة للمطابقة حالياً.</div>' : ''}
  </div>`;
  loadGov();
}
</script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v222" defer></script>
</body>
</html>
