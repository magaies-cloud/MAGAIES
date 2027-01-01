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
<title>🕌 زكاتي — الزكاة الشرعية وتطهير الأموال</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<script src="js/mobile-offline-5suite.js?v=2027_12_27_v182"></script>
<style>
:root{--bg:#060c18;--card:#0f1a2e;--card2:#162440;--bd:#24385c;--txt:#f8fafc;--mut:#94a3b8;--pri:#10b981;--gold:#f59e0b;--red:#ef4444;--sky:#38bdf8;--pur:#a855f7}
body.light{--bg:#f4f7f6;--card:#ffffff;--card2:#eef4f1;--bd:#cbd5e1;--txt:#0f172a;--mut:#475569}
*{box-sizing:border-box;font-family:'Cairo',sans-serif}
body{margin:0;background:var(--bg);color:var(--txt);padding-bottom:78px}
.wrap{max-width:1240px;margin:0 auto;padding:10px}
.top{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;background:linear-gradient(135deg,#064e3b,#0f172a);color:#fff;padding:12px 14px;border-radius:16px;border:1px solid #10b98166;margin-bottom:10px}
.top h1{margin:0;font-size:1.15rem;font-weight:900}
.tbtns{display:flex;gap:6px;flex-wrap:wrap}
.btn{border:1px solid var(--bd);background:var(--card2);color:var(--txt);padding:7px 11px;border-radius:10px;font-weight:800;font-size:.82rem;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:5px}
.btn.pri{background:var(--pri);color:#032219;border-color:var(--pri)}
.btn.gold{background:var(--gold);color:#1f1300;border-color:var(--gold)}
.btn.red{background:var(--red);color:#fff;border-color:var(--red)}
.btn.pur{background:var(--pur);color:#fff;border-color:var(--pur)}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(165px,1fr));gap:8px;margin-bottom:10px}
.kpi{background:var(--card);border:1px solid var(--bd);border-radius:14px;padding:10px 12px}
.kpi .lbl{font-size:.76rem;color:var(--mut);font-weight:700}.kpi .val{font-size:1.2rem;font-weight:900;margin-top:2px}
.tabs{display:flex;gap:6px;overflow-x:auto;padding-bottom:6px;margin-bottom:10px}
.tab{white-space:nowrap;padding:8px 13px;border-radius:12px;border:1px solid var(--bd);background:var(--card);color:var(--mut);font-weight:800;font-size:.84rem;cursor:pointer}
.tab.active{background:var(--pri);color:#022c22;border-color:var(--pri)}
.pane{display:none}.pane.active{display:block}
.card{background:var(--card);border:1px solid var(--bd);border-radius:14px;padding:12px;margin-bottom:10px}
.card h3{margin:0 0 8px;font-size:.96rem;font-weight:900}
.grid2{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px}
.inp,select{width:100%;padding:8px 10px;border-radius:10px;border:1px solid var(--bd);background:var(--bg);color:var(--txt);font-weight:700;font-size:.86rem}
label{display:block;font-size:.76rem;color:var(--mut);font-weight:800;margin-bottom:3px}
.row{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:8px 0;border-bottom:1px solid var(--bd);font-size:.85rem}
.row:last-child{border-bottom:none}
.pill{padding:3px 8px;border-radius:999px;font-size:.73rem;font-weight:900}
.pill.ok{background:#10b98126;color:#34d399;border:1px solid #10b98166}
.pill.warn{background:#f59e0b26;color:#fbbf24;border:1px solid #f59e0b66}
.pill.bad{background:#ef444426;color:#f87171;border:1px solid #ef444466}
.alert{padding:9px 12px;border-radius:12px;margin-bottom:8px;font-size:.83rem;font-weight:800;border:1px solid}
.alert.critical{background:#ef44441f;border-color:#ef4444;color:#fca5a5}
.alert.warn{background:#f59e0b1f;border-color:#f59e0b;color:#fde68a}
.alert.info{background:#38bdf81f;border-color:#38bdf8;color:#bae6fd}
body.light .alert.critical{color:#991b1b}body.light .alert.warn{color:#92400e}body.light .alert.info{color:#075985}
.bnav{position:fixed;bottom:0;left:0;right:0;background:var(--card);border-top:1.5px solid var(--bd);display:flex;justify-content:space-around;padding:7px 4px calc(7px + env(safe-area-inset-bottom,0px));z-index:50;box-shadow:0 -6px 20px rgba(0,0,0,.35)}
.bnav a{color:var(--txt);text-decoration:none;font-size:.72rem;font-weight:800;text-align:center}
#toast{position:fixed;top:14px;left:50%;transform:translateX(-50%);background:#065f46;color:#fff;padding:9px 16px;border-radius:12px;font-weight:800;display:none;z-index:99;box-shadow:0 8px 24px #0006}
</style>
</head>
<body>
<div id="toast"></div>
<div class="wrap">
  <div class="top">
    <div>
      <h1>🕌 زكاتي — الزكاة الشرعية وتطهير الأموال (الكتاب والسنة)</h1>
      <div style="font-size:.75rem;opacity:.85"><?= $companyName ?> • سحب حي لعروض التجارة والسيولة والديون + الذهب والزراعة والأنعام + المصارف الثمانية</div>
    </div>
    <div class="tbtns">
      <button class="btn gold" onclick="toggleCur()" id="curBtn">ج.س ⇄ $</button>
      <button class="btn" onclick="toggleTheme()">🌓 سمة</button>
      <button class="btn pri" onclick="shareWhatsapp()">💬 شهادة زكاة واتساب</button>
      <a class="btn red" href="mobile-dashboard.php" aria-label="خروج ورجوع للرئيسية">✕ خروج</a>
    </div>
  </div>

  <div id="alertsBox"></div>

  <div class="kpis">
    <div class="kpi"><div class="lbl">💎 حالة النصاب الشرعي</div><div class="val" id="kNisab">-</div><div class="lbl" id="kNisabVal"></div></div>
    <div class="kpi"><div class="lbl">⚖️ صافي الوعاء الزكوي</div><div class="val" id="kBase">0</div><div class="lbl" id="kRate"></div></div>
    <div class="kpi" style="border-color:#10b981"><div class="lbl">🕌 إجمالي الزكاة الواجبة</div><div class="val" style="color:var(--pri)" id="kDue">0</div><div class="lbl" id="kDueSub"></div></div>
    <div class="kpi"><div class="lbl">🤲 المدفوع / المتبقي للزكاة</div><div class="val" id="kRem">0</div><div class="lbl" id="kPaid"></div></div>
    <div class="kpi" style="border-color:#ef4444"><div class="lbl">🧼 تطهير الأموال (مفصول عن الزكاة)</div><div class="val" style="color:var(--red)" id="kPur">0</div><div class="lbl">يُخرج 100% للمصالح العامة</div></div>
  </div>

  <div class="tabs">
    <button class="tab active" onclick="showTab('t1',this)">📊 الوعاء الحي والديون</button>
    <button class="tab" onclick="showTab('t2',this)">🥇 الذهب والزراعة والأنعام</button>
    <button class="tab" onclick="showTab('t3',this)">🧼 تطهير الأموال</button>
    <button class="tab" onclick="showTab('t4',this)">🤲 المصارف الثمانية</button>
    <button class="tab" onclick="showTab('t5',this)">⚙️ النصاب وإقفال الحول</button>
  </div>

  <!-- TAB 1: LIVE WEALTH & DEBTS -->
  <div id="t1" class="pane active">
    <div class="card">
      <h3>📊 الوعاء الزكوي المسحوب حياً من قاعدة البيانات</h3>
      <div id="wealthRows"></div>
    </div>
    <div class="card">
      <h3>🧾 تصنيف ديون العملاء (المرجوة تُزكى ⇄ غير المرجوة تُستبعد حتى القبض)</h3>
      <div id="debtRows" style="font-size:.84rem;color:var(--mut)">لا توجد ديون عملاء حالياً.</div>
    </div>
  </div>

  <!-- TAB 2: GOLD, SILVER, AGRICULTURE, LIVESTOCK, EXTRA -->
  <div id="t2" class="pane">
    <div class="card">
      <h3>➕ إضافة ذهب / فضة / زراعة / أنعام / أصل تجاري / التزام حالّ</h3>
      <div class="grid2">
        <div><label>التصنيف الشرعي</label>
          <select id="aCat" onchange="toggleAssetFields()">
            <option value="gold">🥇 ذهب (تحويل عيار 24/21/18 تلقائياً)</option>
            <option value="silver">🥈 فضة (نصاب 595 جم)</option>
            <option value="agriculture">🌾 زراعة وثمار (10% مطري / 5% مروي / 7.5% مشترك)</option>
            <option value="livestock">🐑 أنعام (غنم 40+ / بقر 30+ / إبل 5+)</option>
            <option value="cash_extra">💵 نقدية/مدخرات خارجية</option>
            <option value="trade_real_estate">🏢 عقار معد للتجارة</option>
            <option value="rental_net">🔑 صافي غلة إيجارات حال عليها الحول</option>
            <option value="liability">➖ التزام حالّ يُخصم من الوعاء</option>
          </select>
        </div>
        <div><label>الوصف / البيان</label><input class="inp" id="aTitle" placeholder="مثال: ذهب عيار 21 / محصول قمح / قطيع غنم"></div>
        <div id="fWeight"><label>الوزن (جرام)</label><input class="inp" type="number" step="0.01" id="aWeight" placeholder="100"></div>
        <div id="fKarat"><label>العيار (لذهب)</label><select id="aKarat"><option value="24">عيار 24</option><option value="21" selected>عيار 21</option><option value="18">عيار 18</option></select></div>
        <div id="fQty" style="display:none"><label id="lQty">الكمية (كجم / رأس)</label><input class="inp" type="number" step="0.01" id="aQty" placeholder="1000"></div>
        <div id="fIrr" style="display:none"><label>طريقة السقي (الزراعة)</label><select id="aIrr"><option value="rain">🌧️ مطري / بلا كلفة (العُشر 10%)</option><option value="irrigated">💧 مروي بآلة وكلفة (نصف العُشر 5%)</option><option value="mixed">🌦️ مشترك (7.5%)</option></select></div>
        <div id="fLive" style="display:none"><label>نوع الأنعام</label><select id="aLive"><option value="sheep">🐑 غنم / ضأن (نصاب 40)</option><option value="cattle">🐄 بقر (نصاب 30)</option><option value="camels">🐪 إبل (نصاب 5)</option></select></div>
        <div id="fUnitP" style="display:none"><label>سعر الوحدة / الكجم / الرأس (ج.س)</label><input class="inp" type="number" id="aUnitP" placeholder="0"></div>
        <div id="fAmt" style="display:none"><label>القيمة الإجمالية (ج.س)</label><input class="inp" type="number" id="aAmt" placeholder="0"></div>
      </div>
      <div style="margin-top:10px"><button class="btn pri" onclick="addAsset()">💾 حفظ الأصل وإعادة الحساب الشرعي</button></div>
    </div>
    <div class="card"><h3>📋 الأصول الشرعية المسجلة</h3><div id="assetList"></div></div>
  </div>

  <!-- TAB 3: MONEY PURIFICATION -->
  <div id="t3" class="pane">
    <div class="card" style="border-color:#ef4444">
      <h3>🧼 تسجيل بند تطهير أموال (فوائد ربوية / مال مختلط — مفصول 100% عن الزكاة)</h3>
      <div class="grid2">
        <div><label>مصدر المال المراد تطهيره</label><input class="inp" id="pTitle" placeholder="مثال: فائدة بنكية غير مقصودة"></div>
        <div><label>النوع</label><select id="pType"><option value="bank_interest">فوائد بنكية</option><option value="mixed_shares">تطهير أسهم مختلطة</option><option value="doubtful_income">دخل مشبوه</option></select></div>
        <div><label>المبلغ الواجب تطهيره (ج.س)</label><input class="inp" type="number" id="pAmt" placeholder="0"></div>
      </div>
      <div style="margin-top:10px"><button class="btn red" onclick="addPurification()">🧼 تسجيل بند تطهير</button></div>
    </div>
    <div class="card"><h3>📋 سجل التطهير والصرف في المصالح العامة</h3><div id="purList"></div></div>
  </div>

  <!-- TAB 4: 8 QURANIC MASARIF -->
  <div id="t4" class="pane">
    <div class="card">
      <h3>🤲 صرف الزكاة على المصارف الثمانية (سورة التوبة — آية 60)</h3>
      <div class="grid2">
        <div><label>المصرف الشرعي</label>
          <select id="dMasraf">
            <option value="fuqara">1. الفقراء</option><option value="masakin">2. المساكين</option>
            <option value="amilin">3. العاملون عليها</option><option value="muallafa">4. المؤلفة قلوبهم</option>
            <option value="riqab">5. في الرقاب</option><option value="gharimin">6. الغارمون</option>
            <option value="sabilillah">7. في سبيل الله</option><option value="ibn_sabil">8. ابن السبيل</option>
          </select>
        </div>
        <div><label>اسم المستفيد / الجهة</label><input class="inp" id="dBen" placeholder="اسم المستفيد أو الجمعية"></div>
        <div><label>المبلغ (ج.س)</label><input class="inp" type="number" id="dAmt" placeholder="0"></div>
        <div><label>رقم سند الصرف (منع التكرار)</label><input class="inp" id="dRef" placeholder="ZK-001"></div>
      </div>
      <div style="margin-top:10px"><button class="btn pri" onclick="disburseZakat()">✅ توثيق صرف الزكاة بختم SHA-256</button></div>
    </div>
    <div class="card"><h3>📜 سجل صرف الزكاة والتطهير</h3><div id="distList"></div></div>
  </div>

  <!-- TAB 5: SETTINGS & HAWL CLOSE -->
  <div id="t5" class="pane">
    <div class="card">
      <h3>⚙️ إعدادات النصاب والحول الشرعي</h3>
      <div class="grid2">
        <div><label>معيار النصاب</label><select id="sStd"><option value="gold">🥇 الذهب (85 جم عيار 24 — الجمهور)</option><option value="silver">🥈 الفضة (595 جم — الأحوط للفقراء)</option></select></div>
        <div><label>سعر جرام الذهب عيار 24 (ج.س)</label><input class="inp" type="number" id="sGold"></div>
        <div><label>سعر جرام الفضة (ج.س)</label><input class="inp" type="number" id="sSilver"></div>
        <div><label>نظام الحول</label><select id="sCal"><option value="hijri">🌙 حول هجري (2.5% — 354 يوماً)</option><option value="gregorian">📅 حول ميلادي (2.577% — 365 يوماً)</option></select></div>
        <div><label>تقييم عروض التجارة</label><select id="sVal"><option value="market">سعر البيع السوقي (الجمهور)</option><option value="cost">سعر التكلفة</option></select></div>
        <div><label>مسمى الحول الحالي</label><input class="inp" id="sLbl"></div>
        <div><label>تاريخ تمام الحول القادم</label><input class="inp" type="date" id="sDate"></div>
      </div>
      <div style="margin-top:10px"><button class="btn pri" onclick="saveSettings()">💾 حفظ الضوابط الشرعية</button></div>
    </div>
    <div class="card" style="border-color:#f59e0b">
      <h3>🔒 اعتماد وإقفال حول الزكاة (يتطلب Manager PIN)</h3>
      <div class="grid2">
        <div><label>اسم الحول المعتمد</label><input class="inp" id="cLbl" placeholder="حول رمضان 1448هـ"></div>
        <div><label>رمز المدير (Manager PIN)</label><input class="inp" type="password" id="cPin" placeholder="****"></div>
      </div>
      <div style="margin-top:10px"><button class="btn gold" onclick="closeCycle()">🔐 اعتماد وإقفال الحول بختم مشفر</button></div>
      <div id="cycleList" style="margin-top:10px"></div>
    </div>
  </div>
</div>

<div class="bnav">
  <a href="mobile-dashboard.php">🏠<br>الرئيسية</a>
  <a href="mobile-makhzani.php">📦<br>مخزني</a>
  <a href="mobile-pdc.php">🏦<br>الشيكات</a>
  <a href="mobile-rentals.php">🔑<br>إيجاراتي</a>
  <a href="mobile-zakat.php" style="color:var(--pri)">🕌<br>زكاتي</a>
</div>

<script>
let STATE = null, CUR = 'SDG';
if (localStorage.getItem('magaies_light_tone') && localStorage.getItem('magaies_light_tone') !== 'dark_midnight') document.body.classList.add('light');
function toggleTheme(){ document.body.classList.toggle('light'); }
function toggleCur(){ CUR = CUR === 'SDG' ? 'USD' : 'SDG'; document.getElementById('curBtn').textContent = CUR === 'SDG' ? 'ج.س ⇄ $' : '$ ⇄ ج.س'; if(STATE) render(STATE); }
function fmt(v){ const fx = (STATE && STATE.fx_rate) || 2500; const n = CUR === 'USD' ? (Number(v||0)/fx) : Number(v||0); return n.toLocaleString('en-US',{maximumFractionDigits:CUR==='USD'?2:0}) + (CUR==='USD'?' $':' ج.س'); }
function toast(m, err){ const t=document.getElementById('toast'); t.textContent=m; t.style.background=err?'#b91c1c':'#065f46'; t.style.display='block'; setTimeout(()=>t.style.display='none',3200); }
function showTab(id, el){ document.querySelectorAll('.pane').forEach(p=>p.classList.remove('active')); document.querySelectorAll('.tab').forEach(b=>b.classList.remove('active')); document.getElementById(id).classList.add('active'); el.classList.add('active'); }
function uuid(){ return 'zk_' + Date.now() + '_' + Math.random().toString(36).slice(2,8); }

function toggleAssetFields(){
  const c = document.getElementById('aCat').value;
  document.getElementById('fWeight').style.display = (c==='gold'||c==='silver')?'block':'none';
  document.getElementById('fKarat').style.display = (c==='gold')?'block':'none';
  document.getElementById('fQty').style.display = (c==='agriculture'||c==='livestock')?'block':'none';
  document.getElementById('fIrr').style.display = (c==='agriculture')?'block':'none';
  document.getElementById('fLive').style.display = (c==='livestock')?'block':'none';
  document.getElementById('fUnitP').style.display = (c==='agriculture'||c==='livestock')?'block':'none';
  document.getElementById('fAmt').style.display = (c!=='gold'&&c!=='silver'&&c!=='livestock')?'block':'none';
  document.getElementById('lQty').textContent = c==='agriculture' ? 'الوزن (كجم — النصاب 653 كجم)' : 'عدد الرؤوس';
}

async function api(action, payload={}){
  const body = Object.assign({action, tx_uuid: uuid()}, payload);
  if (window.MobileOffline5Suite && !navigator.onLine && action !== 'bootstrap') {
    window.MobileOffline5Suite.enqueue('api/zakat_engine.php', body, '🕌 زكاتي: ' + action);
    toast('📡 تم الحفظ في طابور الأوفلاين وسيتم المزامنة تلقائياً');
    return null;
  }
  const r = await fetch('api/zakat_engine.php' + (action==='bootstrap'?'?action=bootstrap':''), {
    method: action==='bootstrap'?'GET':'POST',
    headers: {'Content-Type':'application/json'},
    body: action==='bootstrap'?undefined:JSON.stringify(body)
  });
  const j = await r.json();
  if (!j.success) { toast('❌ ' + (j.error||'خطأ'), true); return null; }
  STATE = j.data; render(STATE); return j;
}

function render(d){
  document.getElementById('kNisab').innerHTML = d.nisab.reached_nisab ? '<span style="color:var(--pri)">✅ بلغ النصاب</span>' : '<span style="color:var(--gold)">⏳ دون النصاب</span>';
  document.getElementById('kNisabVal').textContent = (d.nisab.standard==='silver'?'فضة 595جم: ':'ذهب 85جم: ') + fmt(d.nisab.active_nisab_sdg);
  document.getElementById('kBase').textContent = fmt(d.wealth_breakdown.net_zakat_base_sdg);
  document.getElementById('kRate').textContent = 'النسبة: ' + d.wealth_breakdown.hawl_rate_pct + '% (' + (d.settings.calendar_mode==='gregorian'?'ميلادي':'هجري') + ')';
  document.getElementById('kDue').textContent = fmt(d.summary.total_zakat_due_sdg);
  document.getElementById('kDueSub').textContent = 'مال: ' + fmt(d.wealth_breakdown.wealth_zakat_due_sdg) + ' | زراعة: ' + fmt(d.agriculture.total_zakat_sdg) + ' | أنعام: ' + fmt(d.livestock.total_zakat_sdg);
  document.getElementById('kRem').textContent = fmt(d.summary.zakat_remaining_sdg);
  document.getElementById('kPaid').textContent = 'تم صرف: ' + fmt(d.summary.zakat_paid_sdg);
  document.getElementById('kPur').textContent = fmt(d.summary.purification_remaining_sdg);

  document.getElementById('alertsBox').innerHTML = (d.alerts||[]).map(a=>`<div class="alert ${a.level}">${a.msg}</div>`).join('');

  const wb = d.wealth_breakdown;
  const rows = [
    ['📦 عروض التجارة (المخزون الحي - ' + wb.inventory_items_count + ' صنف)', fmt(wb.trade_inventory_sdg)],
    ['💵 النقدية بالخزن', fmt(wb.cash_safes_sdg)],
    ['🏦 أرصدة البنوك', fmt(wb.bank_balances_sdg)],
    ['✅ الديون المرجوة (على العملاء)', fmt(wb.good_debts_sdg)],
    ['🥇 الذهب (' + wb.gold_pure_24k_grams + ' جم صافي 24)', fmt(wb.gold_value_sdg)],
    ['🥈 الفضة (' + wb.silver_grams + ' جم)', fmt(wb.silver_value_sdg)],
    ['🏢 أصول زكوية إضافية', fmt(wb.extra_wealth_sdg)],
    ['➖ التزامات الموردين والديون الحالة (تُخصم)', '− ' + fmt(wb.total_deductions_sdg)],
    ['⏸️ ديون غير مرجوة (مستبعدة شرعياً حتى القبض)', fmt(wb.doubtful_debts_excluded_sdg)]
  ];
  document.getElementById('wealthRows').innerHTML = rows.map(r=>`<div class="row"><span>${r[0]}</span><b>${r[1]}</b></div>`).join('');

  document.getElementById('debtRows').innerHTML = d.debt_list.length ? d.debt_list.map(c=>`
    <div class="row">
      <div><b>${c.name}</b> <span class="pill ${c.classification==='good'?'ok':'warn'}">${c.classification==='good'?'مرجو التحصيل':'غير مرجو (مستبعد)'}</span></div>
      <div style="display:flex;align-items:center;gap:6px"><b>${fmt(c.balance_sdg)}</b>
        <button class="btn" onclick="flipDebt('${c.customer_key}','${c.name.replace(/'/g,'')}','${c.classification==='good'?'doubtful':'good'}')">⇄ تبديل</button>
      </div>
    </div>`).join('') : 'لا توجد ديون عملاء حالياً.';

  document.getElementById('assetList').innerHTML = d.manual_assets.length ? d.manual_assets.map(a=>`
    <div class="row">
      <div><b>${a.title}</b><div style="font-size:.74rem;color:var(--mut)">${a.rule_note}</div></div>
      <div style="text-align:left"><b>${fmt(a.computed_value_sdg)}</b>${a.computed_zakat_sdg>0?`<div style="font-size:.75rem;color:var(--pri)">زكاة: ${fmt(a.computed_zakat_sdg)}</div>`:''}
        <button class="btn red" style="padding:3px 7px;font-size:.72rem;margin-top:3px" onclick="delAsset(${a.id})">حذف</button></div>
    </div>`).join('') : '<div style="color:var(--mut);font-size:.84rem">لا توجد أصول مضافة يدوياً بعد.</div>';

  document.getElementById('purList').innerHTML = d.purifications.length ? d.purifications.map(p=>{
    const rem = Math.max(0, Number(p.amount_sdg)-Number(p.purified_sdg));
    return `<div class="row">
      <div><b>${p.source_title}</b> <span class="pill ${rem<=0?'ok':'bad'}">${rem<=0?'مُطهّر بالكامل':'متبقي '+fmt(rem)}</span></div>
      <div>${rem>0?`<button class="btn red" onclick="payPur(${p.id},${rem})">صرف التطهير الآن</button>`:'✅'}</div>
    </div>`;
  }).join('') : '<div style="color:var(--mut);font-size:.84rem">السجل نظيف — لا توجد أموال بحاجة لتطهير.</div>';

  document.getElementById('distList').innerHTML = d.distributions.length ? d.distributions.map(x=>`
    <div class="row">
      <div><b>${x.beneficiary_name}</b> <span class="pill ${x.entry_kind==='zakat'?'ok':'warn'}">${d.masarif_labels[x.masraf_code]||x.masraf_code}</span><div style="font-size:.73rem;color:var(--mut)">${x.disburse_date} ${x.voucher_ref?'• سند '+x.voucher_ref:''}</div></div>
      <b>${fmt(x.amount_sdg)}</b>
    </div>`).join('') : '<div style="color:var(--mut);font-size:.84rem">لم يتم تسجيل عمليات صرف بعد.</div>';

  document.getElementById('sStd').value = d.settings.nisab_standard;
  document.getElementById('sGold').value = d.settings.gold_24k_price_sdg;
  document.getElementById('sSilver').value = d.settings.silver_price_sdg;
  document.getElementById('sCal').value = d.settings.calendar_mode;
  document.getElementById('sVal').value = d.settings.inventory_valuation;
  document.getElementById('sLbl').value = d.settings.hawl_hijri_label || '';
  document.getElementById('sDate').value = d.settings.next_hawl_date || '';
  if (!document.getElementById('cLbl').value) document.getElementById('cLbl').value = d.settings.hawl_hijri_label || '';

  document.getElementById('cycleList').innerHTML = d.cycles.length ? d.cycles.map(c=>`
    <div class="row"><span>🔐 ${c.cycle_label} (${c.closed_at||''})</span><b>زكاة: ${fmt(c.total_zakat_due_sdg)}</b></div>`).join('') : '';
}

async function flipDebt(k,n,cls){ if(await api('set_debt_class',{customer_key:k,customer_name:n,classification:cls})) toast('✅ تم تحديث تصنيف الدين الشرعي'); }
async function addAsset(){
  const res = await api('add_asset',{
    category: document.getElementById('aCat').value, title: document.getElementById('aTitle').value,
    weight_grams: document.getElementById('aWeight').value, karat: document.getElementById('aKarat').value,
    quantity: document.getElementById('aQty').value, irrigation_type: document.getElementById('aIrr').value,
    livestock_type: document.getElementById('aLive').value, unit_price_sdg: document.getElementById('aUnitP').value,
    amount_sdg: document.getElementById('aAmt').value
  });
  if(res){ document.getElementById('aTitle').value=''; toast('✅ تم الحفظ وإعادة احتساب الزكاة'); }
}
async function delAsset(id){ if(confirm('حذف البند؟') && await api('delete_asset',{id})) toast('🗑️ تم الحذف'); }
async function addPurification(){
  if(await api('add_purification',{source_title:document.getElementById('pTitle').value,source_type:document.getElementById('pType').value,amount_sdg:document.getElementById('pAmt').value})){
    document.getElementById('pTitle').value=''; document.getElementById('pAmt').value=''; toast('🧼 تم تسجيل بند التطهير المفصول عن الزكاة');
  }
}
async function payPur(id,rem){ if(await api('disburse_purification',{purification_id:id,amount_sdg:rem,beneficiary_name:'مصالح عامة وتطهير'})) toast('✅ تم صرف مبلغ التطهير بالكامل'); }
async function disburseZakat(){
  if(await api('disburse_zakat',{masraf_code:document.getElementById('dMasraf').value,beneficiary_name:document.getElementById('dBen').value,amount_sdg:document.getElementById('dAmt').value,voucher_ref:document.getElementById('dRef').value})){
    document.getElementById('dBen').value=''; document.getElementById('dAmt').value=''; document.getElementById('dRef').value=''; toast('🤲 تم توثيق صرف الزكاة الشرعية');
  }
}
async function saveSettings(){
  if(await api('save_settings',{nisab_standard:document.getElementById('sStd').value,gold_24k_price_sdg:document.getElementById('sGold').value,silver_price_sdg:document.getElementById('sSilver').value,calendar_mode:document.getElementById('sCal').value,inventory_valuation:document.getElementById('sVal').value,hawl_hijri_label:document.getElementById('sLbl').value,next_hawl_date:document.getElementById('sDate').value})) toast('✅ تم تحديث الضوابط الشرعية');
}
async function closeCycle(){
  if(await api('close_hawl_cycle',{cycle_label:document.getElementById('cLbl').value,manager_pin:document.getElementById('cPin').value})){
    document.getElementById('cPin').value=''; toast('🔐 تم اعتماد وإقفال الحول بختم SHA-256');
  }
}
function shareWhatsapp(){
  if(!STATE) return;
  const s = STATE.summary, wb = STATE.wealth_breakdown;
  const txt = `🕌 شهادة حساب الزكاة الشرعية (${STATE.settings.hawl_hijri_label})\n• صافي الوعاء الزكوي: ${fmt(wb.net_zakat_base_sdg)}\n• زكاة المال والتجارة: ${fmt(wb.wealth_zakat_due_sdg)}\n• زكاة الزراعة: ${fmt(STATE.agriculture.total_zakat_sdg)}\n• زكاة الأنعام: ${fmt(STATE.livestock.total_zakat_sdg)}\n• إجمالي الزكاة الواجبة: ${fmt(s.total_zakat_due_sdg)}\n• المتبقي للصرف: ${fmt(s.zakat_remaining_sdg)}\n• تطهير أموال مفصول: ${fmt(s.purification_remaining_sdg)}`;
  window.open('https://wa.me/?text=' + encodeURIComponent(txt), '_blank');
}
toggleAssetFields();
api('bootstrap');
</script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v221" defer></script>
</body>
</html>
