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
</style>
</head>
<body>
<header class="hdr">
  <div class="rowf">
    <span style="font-size:1.35rem">🛡️</span>
    <div>
      <div style="font-size:1.02rem">غرفة قيادة الحوكمة الذرية الموحدة (5×1)</div>
      <div style="font-size:.72rem;color:var(--mut)">تأكيد • كاشير POS • مخزني • مصروفي • سيولتي | سلسلة أختام SHA-256 + إنذار واتساب المالك</div>
    </div>
  </div>
  <div class="rowf">
    <span class="pill p-ok" id="chainBadge">⛓️ فحص السلسلة...</span>
    <span class="pill p-ok" id="scoreBadge">🛡️ 100%</span>
    <a class="ibtn" href="mobile-cashier.php">🛒 كاشير POS</a>
    <a class="ibtn" href="mobile-dashboard.php">↩ الرئيسية</a>
    <button type="button" class="ibtn" onclick="toggleTheme()">🌓</button>
  </div>
</header>

<main class="wrap">
  <section class="card" style="border-color:#10b981">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px">
      <span>📲 خط الإنذار الفوري لواتساب المالك (يرسل تلقائياً عند كل اختراق حرج: إشعار مكرر / بيع تحت التكلفة / صرف بالسالب / تجاوز موازنة)</span>
      <span id="waStatusHint" class="pill p-warn">بانتظار الفحص</span>
    </div>
    <div style="display:grid;grid-template-columns:1fr auto auto;gap:8px">
      <input id="ownerWaPhone" dir="ltr" placeholder="رقم واتساب المالك بالصيغة الدولية (مثال: 249912345678)">
      <button type="button" class="ibtn ok" onclick="saveOwnerWa()">💾 حفظ الرقم</button>
      <button type="button" class="ibtn gold" onclick="testOwnerWa()">🚨 اختبار إنذار فوري</button>
    </div>
    <div style="display:grid;grid-template-columns:1fr auto auto;gap:8px;padding-top:6px;border-top:1px dashed var(--bdr)">
      <input id="mgrPinInput" type="password" dir="ltr" maxlength="8" placeholder="🔐 قفل رمز المدير السري (4-8 أرقام) للمرتجع وتجاوز الخصم أو التكلفة">
      <button type="button" class="ibtn ok" onclick="saveMgrPin()">🔐 حفظ رمز المدير</button>
      <span id="pinStatusBadge" class="pill p-warn">غير مفعّل</span>
    </div>
  </section>

  <section class="mgrid" id="modCards"></section>

  <section class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
      <span>⛓️ سجل الأختام الذرية المتسلسلة (SHA-256 Hash-Chained Ledger)</span>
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
</main>

<script>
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
</script>
<script src="js/mobile-14-constitution.js?v=2027_v14"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_12_26_golden2" defer></script>
</body>
</html>
