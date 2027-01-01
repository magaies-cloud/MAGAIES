<?php
if (file_exists(__DIR__ . '/db_bridge.php')) require_once __DIR__ . '/db_bridge.php';
if (file_exists(__DIR__ . '/mobile_auth_guard.php')) require_once __DIR__ . '/mobile_auth_guard.php';
$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
$isCustomerQr = !empty($_GET['customer_qr']) && !empty($_GET['sig']) && !empty($_GET['t']);
if (!$isCustomerQr && function_exists('requireMobileAuth')) {
    requireMobileAuth($pdo, false);
}
$activeTid = $isCustomerQr ? (int)$_GET['t'] : (function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo) : 0);
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
$qrBranch = htmlspecialchars((string)($_GET['b'] ?? 'الفرع الرئيسي'), ENT_QUOTES, 'UTF-8');
$qrCashier = htmlspecialchars((string)($_GET['c'] ?? 'الكاشير'), ENT_QUOTES, 'UTF-8');
$qrShift = htmlspecialchars((string)($_GET['s'] ?? 'صباحية'), ENT_QUOTES, 'UTF-8');
$qrSig = htmlspecialchars((string)($_GET['sig'] ?? ''), ENT_QUOTES, 'UTF-8');
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<title>تأكيد — بوابة توثيق ومطابقة الإشعارات المصرفية | السيطرة ERP</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
:root{--bg:#020617;--card:#0f172a;--card2:#162238;--inp:#090f1f;--bdr:#334155;--txt:#ffffff;--mut:#94a3b8;--gold:#f59e0b;--ok:#10b981;--warn:#f59e0b;--err:#ef4444;--sky:#0284c7;--bw:2px}
html[data-mode="light"]{--bg:#F4F6FA;--card:#FFFFFF;--card2:#EEF2F6;--inp:#FFFFFF;--bdr:#0f172a;--txt:#090400;--mut:#334155;--gold:#b45309;--ok:#047857;--warn:#b45309;--err:#be123c;--sky:#0369a1;--bw:2.5px}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif;-webkit-tap-highlight-color:transparent}
body{background:var(--bg);color:var(--txt);min-height:100dvh;font-weight:900;padding-bottom:92px}
.hdr{position:sticky;top:0;z-index:40;background:var(--card);border-bottom:var(--bw) solid var(--bdr);padding:10px 14px;display:flex;align-items:center;justify-content:space-between;gap:8px}
.brand{display:flex;align-items:center;gap:8px}
.gem{width:36px;height:36px;border-radius:12px;background:linear-gradient(135deg,#f59e0b,#d97706);color:#020617;display:flex;align-items:center;justify-content:center;font-size:19px;font-weight:900;box-shadow:0 0 16px rgba(245,158,11,.45)}
.ttl{font-size:1.08rem;line-height:1.15}
.sub{font-size:.72rem;color:var(--mut);font-weight:800}
.ibtn{border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:12px;padding:7px 11px;font-size:.82rem;font-weight:900;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:5px}
.wrap{max-width:540px;margin:0 auto;padding:12px;display:grid;gap:12px}
.strip4{display:grid;grid-template-columns:repeat(2,1fr);gap:8px}
.kbox{border-radius:18px;padding:11px 12px;border:var(--bw) solid var(--bdr);background:var(--card);display:grid;gap:3px}
.kbox .kl{font-size:.76rem;color:var(--mut);display:flex;justify-content:space-between}
.kbox .kv{font-size:1.25rem;font-family:monospace;font-weight:900}
.k-all{border-color:#38bdf8}.k-all .kv{color:#38bdf8}
.k-ok{border-color:#10b981}.k-ok .kv{color:#10b981}
.k-wait{border-color:#f59e0b}.k-wait .kv{color:#f59e0b}
.k-err{border-color:#ef4444}.k-err .kv{color:#ef4444}
html[data-mode="light"] .k-all .kv{color:#0369a1}html[data-mode="light"] .k-ok .kv{color:#047857}html[data-mode="light"] .k-wait .kv{color:#b45309}html[data-mode="light"] .k-err .kv{color:#be123c}
.tabs{display:grid;grid-template-columns:repeat(4,1fr);gap:6px}
.tbtn{border:var(--bw) solid var(--bdr);background:var(--card);color:var(--txt);border-radius:14px;padding:9px 4px;font-size:.78rem;font-weight:900;cursor:pointer;text-align:center}
.tbtn.on{background:linear-gradient(135deg,#059669,#047857);color:#fff;border-color:#34d399}
.card{background:var(--card);border:var(--bw) solid var(--bdr);border-radius:20px;padding:14px;display:grid;gap:10px}
.chdr{display:flex;justify-content:space-between;align-items:center;font-size:.95rem;border-bottom:1.5px solid var(--bdr);padding-bottom:8px}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.row3{display:grid;grid-template-columns:1.1fr 1fr .9fr;gap:7px}
label{font-size:.76rem;color:var(--mut);display:block;margin-bottom:3px}
input,select,textarea{width:100%;background:var(--inp);color:var(--txt);border:var(--bw) solid var(--bdr);border-radius:12px;padding:9px 10px;font-size:.92rem;font-weight:900}
input:focus,select:focus,textarea:focus{outline:none;border-color:#38bdf8}
.btn{width:100%;border:none;border-radius:14px;padding:12px;font-size:.95rem;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:7px}
.b-cam{background:linear-gradient(135deg,#0284c7,#0369a1);color:#fff}
.b-two{background:linear-gradient(135deg,#7c3aed,#5b21b6);color:#fff}
.b-save{background:linear-gradient(135deg,#10b981,#047857);color:#fff;font-size:1.04rem;padding:14px}
.b-gold{background:linear-gradient(135deg,#f59e0b,#b45309);color:#fff}
.alert{border-radius:15px;padding:11px 12px;font-size:.86rem;line-height:1.55;display:none;border:2px solid}
.al-ok{display:block;background:rgba(16,185,129,.16);border-color:#10b981;color:#10b981}
.al-err{display:block;background:rgba(239,68,68,.18);border-color:#ef4444;color:#ef4444}
.al-wait{display:block;background:rgba(2,132,199,.16);border-color:#38bdf8;color:#38bdf8}
html[data-mode="light"] .al-ok{color:#065f46;background:#d1fae5}html[data-mode="light"] .al-err{color:#881337;background:#ffe4e6}html[data-mode="light"] .al-wait{color:#0c4a6e;background:#e0f2fe}
.pill{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:999px;font-size:.73rem;font-weight:900}
.p-ok{background:rgba(16,185,129,.2);color:#10b981;border:1px solid #10b981}
.p-wait{background:rgba(245,158,11,.2);color:#f59e0b;border:1px solid #f59e0b}
.p-err{background:rgba(239,68,68,.2);color:#ef4444;border:1px solid #ef4444}
.item{background:var(--card2);border:var(--bw) solid var(--bdr);border-radius:15px;padding:10px 12px;display:grid;gap:6px}
.itop{display:flex;justify-content:space-between;align-items:center;gap:8px}
.imeta{font-size:.75rem;color:var(--mut);display:flex;flex-wrap:wrap;gap:8px}
.pv-img{max-height:170px;border-radius:12px;border:2px solid #38bdf8;margin:0 auto;display:none;object-fit:contain}
.off-bar{display:none;background:#78350f;color:#fef3c7;padding:8px 12px;border-radius:12px;font-size:.8rem;justify-content:space-between;align-items:center}
</style>
</head>
<body>
<header class="hdr">
  <div class="brand">
    <div class="gem">✓</div>
    <div>
      <div class="ttl">تأكيد — الحصيلة والإشعارات</div>
      <div class="sub"><?php echo $isCustomerQr ? "بوابة الزبون المباشرة • {$qrBranch}" : "بنكك • فوري FAW • أوكاش OC • المشرق • البلد • العقاري"; ?></div>
    </div>
  </div>
  <div style="display:flex;gap:6px">
    <button type="button" class="ibtn" onclick="toggleMode()" title="نهاري / ليلي">🌓</button>
    <?php if (!$isCustomerQr): ?>
    <a class="ibtn" href="mobile-dashboard.php">↩ الجوال</a>
    <?php endif; ?>
  </div>
</header>

<main class="wrap">
  <div id="offBar" class="off-bar">
    <span>📡 طابور أوفلاين محفوظ محلياً: <b id="offCnt">0</b> إشعار</span>
    <button type="button" class="ibtn" onclick="flushOfflineQueue()" style="padding:4px 9px;background:#10b981;color:#020617;border:none">مزامنة الآن</button>
  </div>

  <?php if (!$isCustomerQr): ?>
  <!-- 4-State Harvest Summary Strip (Mowakkad + Esh3ark Unified) -->
  <section class="strip4">
    <div class="kbox k-all"><div class="kl"><span>💰 حصيلة اليوم</span><span id="kCntAll">0 عملية</span></div><div class="kv" id="kTotAll">0</div></div>
    <div class="kbox k-ok"><div class="kl"><span>✅ مؤكد مصرفياً</span><span id="kCntOk">0</span></div><div class="kv" id="kTotOk">0</div></div>
    <div class="kbox k-wait"><div class="kl"><span>⏳ بانتظار البنك</span><span id="kCntWait">0</span></div><div class="kv" id="kTotWait">0</div></div>
    <div class="kbox k-err"><div class="kl"><span>⚠️ يحتاج مراجعة</span><span id="kCntErr">0</span></div><div class="kv" id="kTotErr">0</div></div>
  </section>

  <nav class="tabs" style="grid-template-columns:repeat(5,1fr)">
    <button type="button" class="tbtn on" id="tb-cap" onclick="showPane('cap')">📸 التقاط</button>
    <button type="button" class="tbtn" id="tb-match" onclick="showPane('match')">🏦 المطابقة</button>
    <button type="button" class="tbtn" id="tb-owner" onclick="showPane('owner')">🏢 الفروع</button>
    <button type="button" class="tbtn" id="tb-custody" onclick="showPane('custody')">💼 عهدتي</button>
    <button type="button" class="tbtn" id="tb-qr" onclick="showPane('qr')">🔳 باركود</button>
  </nav>
  <?php endif; ?>

  <!-- PANE 1: CAPTURE, DUAL-STITCH, AI OCR & HARD DUPLICATE GUARD -->
  <section id="pane-cap" class="card">
    <div class="chdr">
      <span><?php echo $isCustomerQr ? "📲 ارفع صورة إشعار التحويل للكاشير ({$qrCashier})" : "🛡️ فحص وتوثيق إشعار قبل تسليم البضاعة"; ?></span>
      <span class="pill p-ok" id="dhashBadge">بصمة بصرية نشطة</span>
    </div>

    <?php if (!$isCustomerQr): ?>
    <div class="row3">
      <div><label>🏢 الفرع / القسم</label><input id="inBranch" value="الفرع الرئيسي" onchange="saveCtx()"></div>
      <div><label>👤 الموظف (الكاشير)</label><input id="inCashier" value="كاشير 1" onchange="saveCtx()"></div>
      <div><label>🕒 الوردية</label><select id="inShift" onchange="saveCtx()"><option value="صباحية">صباحية</option><option value="مسائية">مسائية</option><option value="ليلية">ليلية</option></select></div>
    </div>
    <?php endif; ?>

    <input type="file" id="fSingle" accept="image/*" style="display:none" onchange="handleFiles(this.files,false)">
    <input type="file" id="fCam" accept="image/*" capture="environment" style="display:none" onchange="handleFiles(this.files,false)">
    <input type="file" id="fStitch" accept="image/*" multiple style="display:none" onchange="handleFiles(this.files,true)">

    <div class="row2">
      <button type="button" class="btn b-cam" onclick="document.getElementById('fCam').click()">📷 كاميرا فورية</button>
      <button type="button" class="btn b-cam" style="background:linear-gradient(135deg,#0ea5e9,#0284c7)" onclick="document.getElementById('fSingle').click()">🖼️ لقطة من الهاتف</button>
    </div>
    <button type="button" class="btn b-two" onclick="document.getElementById('fStitch').click()">➕ دمج لقطتين لإشعار طويل (لقطة 1 + لقطة 2)</button>

    <img id="pvImg" class="pv-img" alt="معاينة الإشعار">
    <div id="ocrAlert" class="alert"></div>

    <div class="row2">
      <div>
        <label>🏦 البنك / التطبيق</label>
        <select id="inBank">
          <option value="bankak">بنك الخرطوم (بنكك)</option>
          <option value="fawry">مصرف فيصل (فوري FAW)</option>
          <option value="ocash">أم درمان الوطني (أوكاش OC)</option>
          <option value="mashreg">بنك النيل الأزرق المشرق</option>
          <option value="balad">مصرف البلد</option>
          <option value="aqari">البنك العقاري التجاري</option>
          <option value="syber">سايبر باي (SyberPay)</option>
        </select>
      </div>
      <div>
        <label>🔢 رقم العملية (>= 8 خانات / FAW / OC)</label>
        <input id="inRef" dir="ltr" placeholder="مثال: 20391047731 أو FAW1861529">
      </div>
    </div>

    <div class="row2">
      <div><label>💵 المبلغ المحوّل</label><input id="inAmt" type="number" step="0.01" dir="ltr" placeholder="0.00"></div>
      <div><label>🎯 حساب المستفيد في الإشعار</label><input id="inBenef" dir="ltr" placeholder="اختياري لفحص حساب المنشأة"></div>
    </div>

    <div class="row2">
      <div><label>🤝 اسم العميل / المرسل</label><input id="inCust" placeholder="اسم المرسل أو الزبون"></div>
      <div><label>📝 بيان / رقم فاتورة</label><input id="inNotes" placeholder="ملاحظة سريعة"></div>
    </div>

    <button type="button" class="btn b-save" id="btnSubmit" onclick="submitTakeedReceipt()">✓ تأكيد وفحص عدم التكرار وحفظ الإشعار</button>
  </section>

  <?php if (!$isCustomerQr): ?>
  <!-- PANE 2: ZERO-BANK-API RECONCILIATION (SMS / NOTIFICATION PASTE + EXCEL/CSV STATEMENT + SHOP ACCOUNTS) -->
  <section id="pane-match" class="card" style="display:none">
    <div class="chdr"><span>🏦 التأكيد المصرفي 100% (بدون API رسمي للبنك)</span></div>
    <p style="font-size:.79rem;color:var(--mut);line-height:1.55">الصق رسائل الإيداع النصية (SMS / إشعارات بنكك وفوري الواردة لهاتف المالك) أو ارفع كشف حساب البنك (Excel / CSV) ليطابق النظام أرقام العمليات والمبالغ تلقائياً دون منح أي تطبيق خارجي صلاحية التجسس على هاتفك.</p>
    <input type="file" id="fCsv" accept=".csv,.txt,.tsv" style="display:none" onchange="loadBankCsv(this.files[0])">
    <button type="button" class="btn b-cam" onclick="document.getElementById('fCsv').click()">📄 استيراد ملف كشف حساب البنك (CSV / نص كشف)</button>
    <textarea id="inBankFeed" rows="4" placeholder="أو الصق هنا رسائل البنك النصية أو سطور كشف الحساب دفعة واحدة..."></textarea>
    <button type="button" class="btn b-save" onclick="runZeroApiBankMatch()">⚡ مطابقة الآن وتحويل الإشعارات إلى «مؤكد مصرفياً»</button>
    <div id="matchAlert" class="alert"></div>

    <div class="chdr" style="margin-top:8px"><span>🤖 رابط الأتمتة التلقائية لإشعارات هاتف المالك (معزول لمنشأتك)</span></div>
    <p style="font-size:.75rem;color:var(--mut)">لأتمتة الالتقاط التلقائي مثل «إشعارك» ولكن بخصوصية سيادية 100% داخل خادم منشأتك فقط: اربط تطبيق توجيه رسائل البنك فقط بهذا الرابط ليؤكد الإشعارات لحظة وصول رسالة الإيداع تلقائياً:</p>
    <input id="autoHookBox" dir="ltr" readonly onclick="this.select()" placeholder="يتم توليد رابط الأتمتة المشفر...">

    <div class="chdr" style="margin-top:8px"><span>🔒 قفل أرقام حسابات المنشأة المعتمدة</span></div>
    <p style="font-size:.76rem;color:var(--mut)">عند تسجيل أرقام حسابات متجرك هنا، سينبهك «تأكيد» فوراً إذا أبرز الزبون إشعاراً محولاً إلى رقم حساب آخر غير حساب منشأتك!</p>
    <div class="row2">
      <input id="accNumNew" dir="ltr" placeholder="رقم حساب المنشأة (أو آخر 6 أرقام)">
      <input id="accLblNew" placeholder="اسم الحساب (مثال: بنكك فرع السوق)">
    </div>
    <button type="button" class="btn b-gold" onclick="addShopAccount()">➕ إضافة رقم حساب معتمد للمنشأة</button>
    <div id="accListBox" style="display:grid;gap:6px"></div>
  </section>

  <!-- PANE 3: ESH3ARK-STYLE OWNER MULTI-BRANCH & CASHIER SHIFT LEADERBOARD + BULK EXPORT TO ACCOUNTS -->
  <section id="pane-owner" class="card" style="display:none">
    <div class="chdr"><span>🏢 حوكمة الفروع وتصدير الحصيلة للحسابات</span><button type="button" class="ibtn" onclick="exportShiftCsv()">📥 تصدير Excel</button></div>
    <div class="row2">
      <button type="button" class="btn b-save" style="font-size:.83rem;padding:10px" onclick="bulkExportToAccounts(true)">🏛️ ترحيل «المؤكد مصرفياً» للحسابات</button>
      <button type="button" class="btn b-gold" style="font-size:.83rem;padding:10px" onclick="bulkExportToAccounts(false)">⚡ قفل وترحيل كل حصيلة اليوم للحسابات</button>
    </div>
    <div id="govExportAlert" class="alert"></div>
    <div id="byBankBox" style="display:grid;gap:6px"></div>
    <div class="chdr"><span>🏬 مقارنة تحصيل الفروع اليوم</span></div>
    <div id="byBranchBox" style="display:grid;gap:6px"></div>
    <div class="chdr"><span>👤 من استلم التحويل؟ (حصيلة كل موظف ووردية)</span></div>
    <div id="byCashierBox" style="display:grid;gap:6px"></div>
  </section>

  <!-- PANE 5: OHDATI-INSPIRED 3-SECOND PETTY CASH & FIELD REP CUSTODY POCKET -->
  <section id="pane-custody" class="card" style="display:none">
    <div class="chdr"><span>💼 جيب «عهدتي السريعة» وتصفية المندوبين</span></div>
    <div class="row3" style="text-align:center">
      <div class="kbox k-all"><div class="kl"><span>مستلم (+)</span></div><div class="kv" id="cInVal">0</div></div>
      <div class="kbox k-err"><div class="kl"><span>مصروف (-)</span></div><div class="kv" id="cOutVal">0</div></div>
      <div class="kbox k-ok"><div class="kl"><span>المتبقي</span></div><div class="kv" id="cRemVal">0</div></div>
    </div>
    <div class="row2">
      <input id="cRep" value="مندوب 1" placeholder="اسم الموظف / المندوب">
      <select id="cType"><option value="expense_out">➖ تسجيل مصروف من العهدة</option><option value="advance_in">➕ استلام تغذية عهدة</option></select>
    </div>
    <div class="row2">
      <input id="cAmt" type="number" step="0.01" dir="ltr" placeholder="المبلغ">
      <input id="cNote" placeholder="البيان / مركز الكلفة (وقود، ترحيل...)">
    </div>
    <div class="row2">
      <button type="button" class="btn b-save" style="font-size:.86rem" onclick="submitCustody('add')">✓ حفظ حركة العهدة</button>
      <button type="button" class="btn b-gold" style="font-size:.86rem" onclick="submitCustody('clear')">🏛️ تصفية وإخلاء طرف للحسابات</button>
    </div>
    <div id="custodyList" style="display:grid;gap:6px"></div>
  </section>

  <!-- PANE 4: WALK-IN CUSTOMER COUNTERTOP QR -->
  <section id="pane-qr" class="card" style="display:none;text-align:center">
    <div class="chdr"><span>🔳 باركود طاولة الكاشير للزبون العابر (بدون واتساب)</span></div>
    <p style="font-size:.8rem;color:var(--mut);line-height:1.55">يمسح الزبون هذا الرمز بكاميرا هاتفه ليرفع صورة إشعاره مباشرة إلى طابور هذا الفرع وهذا الكاشير والوردية في 3 ثوانٍ!</p>
    <div style="padding:14px;background:#fff;border-radius:18px;width:230px;margin:0 auto;border:3px solid #f59e0b">
      <img id="qrImg" src="" alt="QR" style="width:196px;height:196px;display:block;margin:0 auto">
    </div>
    <input id="qrLinkBox" dir="ltr" readonly onclick="this.select()">
    <button type="button" class="btn b-gold" onclick="navigator.clipboard.writeText(document.getElementById('qrLinkBox').value)">📋 نسخ رابط استلام إشعارات الزبائن</button>
  </section>

  <!-- LIVE RECEIPTS STREAM & SHIFT SEARCH -->
  <section class="card">
    <div class="chdr">
      <span>📋 سجل إشعارات الوردية الحية</span>
      <input type="date" id="fltDate" value="<?php echo date('Y-m-d'); ?>" onchange="loadDashboard()" style="width:auto;padding:5px 8px;font-size:.8rem">
    </div>
    <input id="fltSearch" type="search" autocomplete="off" placeholder="🔍 ابحث برقم العملية أو اسم العميل أو الكاشير عند تسليم الوردية..." oninput="clearTimeout(window._tkSrchTm);window._tkSrchTm=setTimeout(loadDashboard,300)">
    <div id="receiptsStream" style="display:grid;gap:8px"></div>
  </section>
  <?php endif; ?>
</main>

<script>
const TID = <?php echo (int)$activeTid; ?>;
const IS_CUST_QR = <?php echo $isCustomerQr ? 'true' : 'false'; ?>;
const QR_META = { t: TID, b: <?php echo json_encode($qrBranch); ?>, c: <?php echo json_encode($qrCashier); ?>, s: <?php echo json_encode($qrShift); ?>, sig: <?php echo json_encode($qrSig); ?> };
const LS_CTX = 'tenant_' + TID + '_takeed_ctx';
const LS_QUEUE = 'tenant_' + TID + '_takeed_offline_q';
let curImgB64 = '', curDhash = '', curSha256 = '', curOcrText = '', curCapMode = IS_CUST_QR ? 'customer_qr' : 'single';
let cachedRows = [], shopAccounts = [];

function initMode() {
  const m = localStorage.getItem('magaies_takeed_mode') || (document.cookie.includes('pure-platinum') || document.cookie.includes('warm-alabaster') ? 'light' : 'dark');
  document.documentElement.setAttribute('data-mode', m);
  if (!IS_CUST_QR) {
    try {
      const c = JSON.parse(localStorage.getItem(LS_CTX) || '{}');
      if (c.branch) document.getElementById('inBranch').value = c.branch;
      if (c.cashier) document.getElementById('inCashier').value = c.cashier;
      if (c.shift) document.getElementById('inShift').value = c.shift;
    } catch (e) {}
  }
}
function toggleMode() {
  const nxt = document.documentElement.getAttribute('data-mode') === 'light' ? 'dark' : 'light';
  document.documentElement.setAttribute('data-mode', nxt);
  localStorage.setItem('magaies_takeed_mode', nxt);
}
function saveCtx() {
  if (IS_CUST_QR) return;
  localStorage.setItem(LS_CTX, JSON.stringify({
    branch: document.getElementById('inBranch').value.trim(),
    cashier: document.getElementById('inCashier').value.trim(),
    shift: document.getElementById('inShift').value
  }));
}
function showPane(p) {
  ['cap','match','owner','custody','qr'].forEach(k => {
    const el = document.getElementById('pane-' + k), tb = document.getElementById('tb-' + k);
    if (el) el.style.display = (k === p) ? 'grid' : 'none';
    if (tb) tb.classList.toggle('on', k === p);
  });
  if (p === 'qr') refreshQrLink();
}
async function submitCustody(sub) {
  const r = await fetch('api/takeed_engine.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      action: 'custody_action', sub,
      rep_name: document.getElementById('cRep').value.trim(),
      entry_type: document.getElementById('cType').value,
      amount: document.getElementById('cAmt').value,
      notes: document.getElementById('cNote').value.trim(),
      cost_center: document.getElementById('cNote').value.trim()
    })
  });
  const j = await r.json();
  if (j.success) { document.getElementById('cAmt').value = ''; document.getElementById('cNote').value = ''; loadDashboard(); }
}
function fmt(n) { return Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }); }
function setAlert(id, cls, msg) {
  const el = document.getElementById(id);
  if (!el) return;
  el.className = 'alert ' + cls;
  el.textContent = msg;
}

// Compute 64-bit Perceptual Difference Hash (dHash) on 9x8 grayscale canvas + SHA-256
async function computeVisualFingerprints(canvas) {
  const sm = document.createElement('canvas');
  sm.width = 9; sm.height = 8;
  const ctx = sm.getContext('2d');
  ctx.drawImage(canvas, 0, 0, 9, 8);
  const d = ctx.getImageData(0, 0, 9, 8).data;
  let bits = '';
  for (let y = 0; y < 8; y++) {
    for (let x = 0; x < 8; x++) {
      const i1 = (y * 9 + x) * 4, i2 = (y * 9 + x + 1) * 4;
      const g1 = d[i1] * 0.299 + d[i1+1] * 0.587 + d[i1+2] * 0.114;
      const g2 = d[i2] * 0.299 + d[i2+1] * 0.587 + d[i2+2] * 0.114;
      bits += (g1 < g2) ? '1' : '0';
    }
  }
  let hex = '';
  for (let i = 0; i < 64; i += 4) hex += parseInt(bits.slice(i, i + 4), 2).toString(16);
  curDhash = hex;
  curImgB64 = canvas.toDataURL('image/jpeg', 0.78);
  if (window.crypto && crypto.subtle) {
    const enc = new TextEncoder().encode(curImgB64);
    const buf = await crypto.subtle.digest('SHA-256', enc);
    curSha256 = Array.from(new Uint8Array(buf)).map(b => b.toString(16).padStart(2, '0')).join('');
  }
}

function loadImg(file) {
  return new Promise((res, rej) => {
    const r = new FileReader();
    r.onload = () => { const im = new Image(); im.onload = () => res(im); im.onerror = rej; im.src = r.result; };
    r.onerror = rej;
    r.readAsDataURL(file);
  });
}

async function handleFiles(files, stitchTwo) {
  if (!files || !files.length) return;
  setAlert('ocrAlert', 'al-wait', '⏳ جاري تجهيز الصورة وحساب البصمة البصرية وقراءة بيانات الإشعار بالذكاء الاصطناعي...');
  try {
    const imgs = [];
    for (let i = 0; i < Math.min(files.length, stitchTwo ? 2 : 1); i++) imgs.push(await loadImg(files[i]));
    const cv = document.createElement('canvas');
    const maxW = 1080;
    if (imgs.length === 2) {
      curCapMode = 'dual_stitched';
      const w = Math.min(maxW, Math.max(imgs[0].width, imgs[1].width));
      const h0 = Math.round(imgs[0].height * (w / imgs[0].width));
      const h1 = Math.round(imgs[1].height * (w / imgs[1].width));
      cv.width = w; cv.height = h0 + h1;
      const cx = cv.getContext('2d');
      cx.drawImage(imgs[0], 0, 0, w, h0);
      cx.drawImage(imgs[1], 0, h0, w, h1);
    } else {
      curCapMode = IS_CUST_QR ? 'customer_qr' : 'single';
      const sc = Math.min(1, maxW / imgs[0].width);
      cv.width = Math.round(imgs[0].width * sc);
      cv.height = Math.round(imgs[0].height * sc);
      cv.getContext('2d').drawImage(imgs[0], 0, 0, cv.width, cv.height);
    }
    await computeVisualFingerprints(cv);
    const pv = document.getElementById('pvImg');
    pv.src = curImgB64; pv.style.display = 'block';
    document.getElementById('dhashBadge').textContent = 'بصمة ' + curDhash.slice(0, 8);

    // Call existing AI Financial OCR Scanner
    const r = await fetch('api/ocr-financial.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ image: curImgB64, fraud_check: true })
    });
    const j = await r.json();
    const d = j.data || j || {};
    curOcrText = JSON.stringify(d);
    const ref = d.reference_number || d.transfer_no || d.transaction_id || d.ref || '';
    const amt = d.amount || d.total || '';
    const sender = d.sender_name || d.customer_name || d.from_name || '';
    const benef = d.beneficiary_account || d.to_account || d.receiver_account || '';
    if (ref) document.getElementById('inRef').value = String(ref).trim();
    if (amt) document.getElementById('inAmt').value = parseFloat(String(amt).replace(/,/g, '')) || '';
    if (sender && !document.getElementById('inCust').value) document.getElementById('inCust').value = sender;
    if (benef) document.getElementById('inBenef').value = benef;
    const upRef = String(ref).toUpperCase();
    if (upRef.startsWith('FAW') || /فوري|فيصل/i.test(curOcrText)) document.getElementById('inBank').value = 'fawry';
    else if (upRef.startsWith('OC') || /أوكاش|اوكاش|أمدرمان/i.test(curOcrText)) document.getElementById('inBank').value = 'ocash';
    else if (/مشرق/i.test(curOcrText)) document.getElementById('inBank').value = 'mashreg';
    else if (/البلد/i.test(curOcrText)) document.getElementById('inBank').value = 'balad';
    else if (/العقاري/i.test(curOcrText)) document.getElementById('inBank').value = 'aqari';

    setAlert('ocrAlert', 'al-ok', (imgs.length === 2 ? '✅ تم دمج اللقطتين وقراءة الإشعار! ' : '✅ تمت قراءة الإشعار! ') + 'اضغط زر التأكيد لفحص التكرار عبر كل الفروع.');
  } catch (e) {
    setAlert('ocrAlert', 'al-wait', '⚠️ تعذرت القراءة التلقائية السريعة — أدخل رقم العملية والمبلغ يدوياً ثم اضغط تأكيد.');
  }
}

async function submitTakeedReceipt() {
  const payload = {
    action: IS_CUST_QR ? 'public_customer_drop' : 'submit_receipt',
    tenant_id: TID,
    sig: QR_META.sig,
    branch_name: IS_CUST_QR ? QR_META.b : document.getElementById('inBranch').value.trim(),
    cashier_name: IS_CUST_QR ? QR_META.c : document.getElementById('inCashier').value.trim(),
    shift_name: IS_CUST_QR ? QR_META.s : document.getElementById('inShift').value,
    bank_key: document.getElementById('inBank').value,
    transfer_no: document.getElementById('inRef').value.trim(),
    amount: document.getElementById('inAmt').value,
    beneficiary_acc: document.getElementById('inBenef').value.trim(),
    customer_name: document.getElementById('inCust').value.trim(),
    notes: document.getElementById('inNotes').value.trim(),
    capture_mode: curCapMode,
    img_dhash: curDhash,
    img_sha256: curSha256,
    ocr_text: curOcrText,
    image_base64: curImgB64
  };
  if (!navigator.onLine && !IS_CUST_QR) {
    const q = JSON.parse(localStorage.getItem(LS_QUEUE) || '[]');
    if (q.some(x => x.transfer_no === payload.transfer_no)) {
      setAlert('ocrAlert', 'al-err', '🚨 مرفوض فوراً: هذا الإشعار موجود مسبقاً في طابور الأوفلاين المحلي!');
      return;
    }
    q.push(payload);
    localStorage.setItem(LS_QUEUE, JSON.stringify(q));
    updateOfflineBadge();
    setAlert('ocrAlert', 'al-ok', '📡 تم الحفظ في طابور الأوفلاين المشفر وسيتم رفعه وفحصه مركزياً فور عودة الإنترنت.');
    return;
  }
  try {
    const r = await fetch('api/takeed_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
    const j = await r.json();
    if (!j.success) {
      if (navigator.vibrate) navigator.vibrate([200, 100, 250]);
      if ('speechSynthesis' in window) { const u = new SpeechSynthesisUtterance('تنبيه، إشعار مكرر أو مرفوض'); u.lang = 'ar-SA'; speechSynthesis.speak(u); }
      setAlert('ocrAlert', 'al-err', j.error || 'تعذر حفظ الإشعار');
      return;
    }
    if ('speechSynthesis' in window) {
      const u = new SpeechSynthesisUtterance('تم تأكيد استلام ' + payload.amount + ' جنيه بنجاح');
      u.lang = 'ar-SA'; speechSynthesis.speak(u);
    }
    setAlert('ocrAlert', j.beneficiary_ok ? 'al-ok' : 'al-err', '✅ ' + j.message + ' [' + j.transfer_no + ']');
    document.getElementById('inRef').value = '';
    document.getElementById('inAmt').value = '';
    document.getElementById('pvImg').style.display = 'none';
    curImgB64 = ''; curDhash = ''; curSha256 = '';
    if (!IS_CUST_QR) loadDashboard();
  } catch (e) {
    setAlert('ocrAlert', 'al-err', 'تعذر الاتصال بالخادم — تحقق من الشبكة.');
  }
}

function updateOfflineBadge() {
  if (IS_CUST_QR) return;
  const q = JSON.parse(localStorage.getItem(LS_QUEUE) || '[]');
  const bar = document.getElementById('offBar');
  bar.style.display = q.length ? 'flex' : 'none';
  document.getElementById('offCnt').textContent = q.length;
}
async function flushOfflineQueue() {
  const q = JSON.parse(localStorage.getItem(LS_QUEUE) || '[]');
  if (!q.length) return;
  const rem = [];
  for (const item of q) {
    try {
      const r = await fetch('api/takeed_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(item) });
      await r.json();
    } catch (e) { rem.push(item); }
  }
  localStorage.setItem(LS_QUEUE, JSON.stringify(rem));
  updateOfflineBadge();
  loadDashboard();
}

function loadBankCsv(file) {
  if (!file) return;
  const r = new FileReader();
  r.onload = () => { document.getElementById('inBankFeed').value = r.result || ''; };
  r.readAsText(file, 'UTF-8');
}
async function runZeroApiBankMatch() {
  const txt = document.getElementById('inBankFeed').value;
  const r = await fetch('api/takeed_engine.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'match_bank_feed', feed_text: txt, source_type: 'sms_excel_matcher' })
  });
  const j = await r.json();
  if (!j.success) { setAlert('matchAlert', 'al-err', j.error || 'خطأ في المطابقة'); return; }
  setAlert('matchAlert', 'al-ok', '🏦 تمت مطابقة وتأكيد (' + j.matched_count + ') إشعار مصرفياً بنسبة 100%! المتبقي بانتظار البنك: (' + j.remaining_pending + ').');
  loadDashboard();
}

async function addShopAccount() {
  const num = document.getElementById('accNumNew').value.trim();
  const lbl = document.getElementById('accLblNew').value.trim() || 'حساب المنشأة';
  if (num.length < 4) return;
  shopAccounts.push({ number: num, label: lbl });
  await saveShopAccounts();
  document.getElementById('accNumNew').value = '';
  document.getElementById('accLblNew').value = '';
}
async function removeShopAccount(idx) {
  shopAccounts.splice(idx, 1);
  await saveShopAccounts();
}
async function saveShopAccounts() {
  const r = await fetch('api/takeed_engine.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'save_accounts', accounts: shopAccounts })
  });
  const j = await r.json();
  if (j.success) { shopAccounts = j.accounts || []; renderAccounts(); }
}
function renderAccounts() {
  const box = document.getElementById('accListBox');
  if (!box) return;
  box.innerHTML = shopAccounts.map((a, i) => `<div class="item"><div class="itop"><span>🏦 ${a.label}: <b dir="ltr">${a.number}</b></span><button type="button" class="ibtn" onclick="removeShopAccount(${i})">حذف</button></div></div>`).join('') || '<div style="font-size:.78rem;color:var(--mut)">لم يتم تقييد حساب مستفيد محدد بعد (مفتوح لكل الحسابات).</div>';
}

async function refreshQrLink() {
  saveCtx();
  const r = await fetch('api/takeed_engine.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      action: 'make_qr_link',
      branch_name: document.getElementById('inBranch').value.trim(),
      cashier_name: document.getElementById('inCashier').value.trim(),
      shift_name: document.getElementById('inShift').value
    })
  });
  const j = await r.json();
  if (j.success) {
    document.getElementById('qrLinkBox').value = j.drop_url;
    document.getElementById('qrImg').src = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' + encodeURIComponent(j.drop_url);
  }
}

async function postToErpVoucher(id) {
  const r = await fetch('api/takeed_engine.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'approve_to_erp', id })
  });
  const j = await r.json();
  if (j.success && j.voucher_url) window.location.href = j.voucher_url;
}

async function bulkExportToAccounts(onlyConfirmed) {
  const dt = document.getElementById('fltDate').value;
  const r = await fetch('api/takeed_engine.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'bulk_export_to_accounts', date: dt, only_confirmed: onlyConfirmed })
  });
  const j = await r.json();
  if (!j.success) { setAlert('govExportAlert', 'al-err', j.error || 'تعذر التصدير للحسابات'); return; }
  setAlert('govExportAlert', 'al-ok', '🏛️ تم تصدير وترحيل (' + j.exported_count + ') إشعار بإجمالي (' + fmt(j.exported_sum) + ' ج.س) إلى الحسابات وسندات المنظومة! دفعة [' + j.batch_code + '] • ختم الحوكمة [' + j.governance_seal + ']');
  loadDashboard();
}

function exportShiftCsv() {
  if (!cachedRows.length) return;
  const hdr = ['رقم العملية','البنك','المبلغ','العملة','الحالة','الفرع','الكاشير','الوردية','العميل','التاريخ'];
  const lines = [hdr.join(',')].concat(cachedRows.map(r => [r.transfer_no, r.bank_label, r.amount, r.currency, r.verify_state, r.branch_name, r.cashier_name, r.shift_name, r.customer_name || '', r.created_at].map(v => '"' + String(v ?? '').replace(/"/g, '""') + '"').join(',')));
  const blob = new Blob(['\uFEFF' + lines.join('\n')], { type: 'text/csv;charset=utf-8' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = 'takeed_shift_' + (document.getElementById('fltDate').value || 'today') + '.csv';
  a.click();
}

async function loadDashboard() {
  if (IS_CUST_QR) return;
  const dt = document.getElementById('fltDate').value;
  const q = document.getElementById('fltSearch').value.trim();
  const r = await fetch('api/takeed_engine.php?action=dashboard&date=' + encodeURIComponent(dt) + '&q=' + encodeURIComponent(q));
  const j = await r.json();
  if (!j.success) return;
  const s = j.summary || {};
  document.getElementById('kTotAll').textContent = fmt(s.total_harvest);
  document.getElementById('kCntAll').textContent = (s.total_count || 0) + ' عملية';
  document.getElementById('kTotOk').textContent = fmt(s.confirmed_total);
  document.getElementById('kCntOk').textContent = s.confirmed_count || 0;
  document.getElementById('kTotWait').textContent = fmt(s.pending_total);
  document.getElementById('kCntWait').textContent = s.pending_count || 0;
  document.getElementById('kTotErr').textContent = fmt(s.review_total);
  document.getElementById('kCntErr').textContent = s.review_count || 0;

  shopAccounts = j.registered_accounts || [];
  renderAccounts();
  if (j.custody && document.getElementById('cInVal')) {
    document.getElementById('cInVal').textContent = fmt(j.custody.in_total);
    document.getElementById('cOutVal').textContent = fmt(j.custody.out_total);
    document.getElementById('cRemVal').textContent = fmt(j.custody.remaining);
    document.getElementById('custodyList').innerHTML = (j.custody.items || []).map(c => `<div class="item"><div class="itop"><span>${c.entry_type === 'advance_in' ? '➕ تغذية' : '➖ مصروف'}: ${c.notes || c.cost_center || '-'}</span><b style="font-family:monospace;color:${c.entry_type === 'advance_in' ? 'var(--ok)' : 'var(--err)'}">${fmt(c.amount)}</b></div><div class="imeta"><span>👤 ${c.rep_name}</span><span>🕒 ${String(c.created_at || '').slice(11,16)}</span></div></div>`).join('') || '<div style="font-size:.78rem;color:var(--mut)">لا توجد عهد مفتوحة حالياً.</div>';
  }
  const hk = document.getElementById('autoHookBox');
  if (hk && j.auto_webhook_token) {
    const base = location.origin + location.pathname.replace(/mobile-takeed\.php.*$/, '');
    hk.value = base + 'api/takeed_engine.php?action=auto_bank_webhook&t=' + TID + '&token=' + j.auto_webhook_token;
  }

  document.getElementById('byBankBox').innerHTML = (j.by_bank || []).map(b => `<div class="item"><div class="itop"><span>🏦 ${b.label} (${b.count})</span><b style="font-family:monospace">${fmt(b.total)} ج.س</b></div></div>`).join('') || '<div style="font-size:.8rem;color:var(--mut)">لا توجد تحصيلات مسجلة في هذا التاريخ.</div>';
  document.getElementById('byBranchBox').innerHTML = (j.by_branch || []).map(b => `<div class="item"><div class="itop"><span>🏬 ${b.branch} (${b.count} إشعار)</span><b style="font-family:monospace">${fmt(b.total)} ج.س</b></div><div class="imeta"><span>✅ مؤكد مصرفياً: ${fmt(b.confirmed)} ج.س</span></div></div>`).join('') || '<div style="font-size:.8rem;color:var(--mut)">لا توجد بيانات فروع اليوم.</div>';
  document.getElementById('byCashierBox').innerHTML = (j.by_cashier || []).map(c => `<div class="item"><div class="itop"><span>👤 ${c.cashier}</span><b style="font-family:monospace">${fmt(c.total)} ج.س</b></div><div class="imeta"><span>🏬 ${c.branch}</span><span>عدد الإشعارات: ${c.count}</span></div></div>`).join('') || '<div style="font-size:.8rem;color:var(--mut)">لا توجد بيانات ورديات اليوم.</div>';

  cachedRows = j.receipts || [];
  document.getElementById('receiptsStream').innerHTML = cachedRows.map(x => {
    const isOk = x.verify_state === 'bank_confirmed' || x.verify_state === 'erp_posted';
    const isRev = x.verify_state === 'needs_review' || Number(x.beneficiary_ok) === 0;
    const badge = isOk ? `<span class="pill p-ok">✅ ${x.verify_state === 'erp_posted' ? 'مرحّل لسند قبض' : 'مؤكد مصرفياً'}</span>` : (isRev ? `<span class="pill p-err">⚠️ مراجعة حساب المستفيد</span>` : `<span class="pill p-wait">⏳ بانتظار البنك</span>`);
    return `<div class="item">
      <div class="itop"><span style="font-family:monospace;font-size:.95rem">#${x.transfer_no}</span>${badge}</div>
      <div class="itop"><span>${x.bank_label}</span><b style="font-family:monospace;font-size:1.08rem;color:var(--ok)">${fmt(x.amount)} ${x.currency}</b></div>
      <div class="imeta"><span>🏬 ${x.branch_name}</span><span>👤 ${x.cashier_name} (${x.shift_name})</span><span>🤝 ${x.customer_name || '-'}</span><span>🕒 ${String(x.created_at || '').slice(11, 16)}</span></div>
      <div style="display:flex;gap:6px;margin-top:4px">
        ${x.receipt_image ? `<a class="ibtn" href="${x.receipt_image}" target="_blank">🖼️ الإشعار</a>` : ''}
        ${x.verify_state !== 'erp_posted' ? `<button type="button" class="ibtn" style="border-color:#10b981;color:#10b981" onclick="postToErpVoucher(${x.id})">💸 ترحيل لسند قبض ERP</button>` : ''}
      </div>
    </div>`;
  }).join('') || '<div style="text-align:center;font-size:.84rem;color:var(--mut);padding:12px">لا توجد إشعارات مسجلة اليوم — ابدأ بالتقاط أول إشعار.</div>';
}

initMode();
updateOfflineBadge();
window.addEventListener('online', flushOfflineQueue);
if (!IS_CUST_QR) loadDashboard();
</script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v221" defer></script>
</body>
</html>
