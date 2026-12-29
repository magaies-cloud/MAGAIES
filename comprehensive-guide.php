<?php
/**
 * 📘 الدليل الشامل لمنظومة السيطرة السحابية — بوابة التوثيق الديناميكية 4K + تصدير واتساب وإيميل وPDF
 * يتحدّث تلقائياً وديناميكياً فور إضافة أي شاشة أو منظومة جديدة في اللابتوب أو الجوال.
 */
@date_default_timezone_set('Africa/Khartoum');
$baseDir = __DIR__;

// Dynamic Auto-Discovery of ALL active mobile & system-option screens (auto-updates whenever a new file is added!)
$discoveredMobile = [];
foreach (glob($baseDir . '/mobile-*.php') as $fp) {
    $bn = basename($fp);
    if (in_array($bn, ['mobile-dashboard.php','mobile-fintech-cards.php','mobile-rail-pro.php','mobile-voucher.php','mobile-qr-gun.php'], true)) continue;
    $discoveredMobile[] = ['file' => $bn, 'updated' => date('Y-m-d H:i', filemtime($fp))];
}
sort($discoveredMobile);

$pdfFiles = [
    'compendium_4k' => file_exists($baseDir . '/booklet/ALSAYTARA_WORLD_COMPENDIUM_4K.pdf') ? 'booklet/ALSAYTARA_WORLD_COMPENDIUM_4K.pdf' : '',
    'sysopt_4k'     => file_exists($baseDir . '/booklet/ALSAYTARA_SYSTEM_OPTIONS_20x1_4K.pdf') ? 'booklet/ALSAYTARA_SYSTEM_OPTIONS_20x1_4K.pdf' : '',
    'sysopt_mob'    => file_exists($baseDir . '/booklet/ALSAYTARA_SYSTEM_OPTIONS_20x1_MOBILE.pdf') ? 'booklet/ALSAYTARA_SYSTEM_OPTIONS_20x1_MOBILE.pdf' : '',
    'bilingual_wa'  => file_exists($baseDir . '/booklet/ALSAYTARA_BILINGUAL_AR_EN_WHATSAPP.pdf') ? 'booklet/ALSAYTARA_BILINGUAL_AR_EN_WHATSAPP.pdf' : '',
    'vert_mob'      => file_exists($baseDir . '/booklet/ALSAYTARA_MOBILE_VERTICAL.pdf') ? 'booklet/ALSAYTARA_MOBILE_VERTICAL.pdf' : ''
];
$lastSync = date('Y-m-d H:i');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=2,viewport-fit=cover">
<title>📘 الدليل الشامل لمنظومة السيطرة السحابية (4K الديناميكي)</title>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@600;700;800;900&display=swap" rel="stylesheet">
<script src="js/system-options-expert-guide.js?v=<?= @filemtime($baseDir . '/js/system-options-expert-guide.js') ?: '1' ?>"></script>
<link id="magaies-desktop-on-mobile-pro-css" rel="stylesheet" href="css/desktop-on-mobile-pro-2027.css?v=<?= @filemtime($baseDir . '/css/desktop-on-mobile-pro-2027.css') ?: '2027_v193' ?>">
<link id="magaies-sovereign-multidevice-css" rel="stylesheet" href="css/sovereign-multidevice-2027.css?v=<?= @filemtime($baseDir . '/css/sovereign-multidevice-2027.css') ?: '2027_v193' ?>">
<link id="magaies-sovereign-theme-contrast-css" rel="stylesheet" href="css/sovereign-theme-contrast-2027.css?v=<?= @filemtime($baseDir . '/css/sovereign-theme-contrast-2027.css') ?: '2027_v193' ?>">
<script src="js/sovereign-device-bridge-2027.js?v=<?= @filemtime($baseDir . '/js/sovereign-device-bridge-2027.js') ?: '2027_v193' ?>" defer></script>
<style>
:root{--bg:#020617;--card:#0f172a;--card2:#172544;--bd:#334155;--txt:#f8fafc;--mut:#94a3b8;--gold:#fbbf24;--pri:#10b981;--sky:#38bdf8}
*{box-sizing:border-box;font-family:'Cairo',Tahoma,sans-serif}
body{margin:0;background:radial-gradient(circle at 50% 0%,rgba(251,191,36,.16),transparent 45%),var(--bg);color:var(--txt);padding:14px 12px 60px}
.wrap{max-width:1240px;margin:0 auto}
.hero{background:linear-gradient(145deg,#091834,#032b21);border:2px solid var(--gold);border-radius:20px;padding:18px 20px;box-shadow:0 0 36px rgba(251,191,36,.22);margin-bottom:14px}
.htop{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:12px}
.coin{width:54px;height:54px;border-radius:14px;background:#000;border:2px solid #fde047;display:flex;align-items:center;justify-content:center;box-shadow:0 0 18px rgba(250,204,21,.55);flex-shrink:0}
.coin img{width:40px;height:40px;object-fit:contain;animation:spinY 7s linear infinite}
@keyframes spinY{0%{transform:rotateY(0deg)}100%{transform:rotateY(360deg)}}
.hero h1{margin:0;font-size:1.32rem;font-weight:900;color:#fef08a}
.sub{font-size:.82rem;color:#cbd5e1;margin-top:3px;font-weight:700}
.exports{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:9px;margin-top:14px}
.ebtn{display:flex;align-items:center;justify-content:center;gap:7px;padding:11px 13px;border-radius:13px;font-weight:900;font-size:.84rem;text-decoration:none;border:1.5px solid transparent;cursor:pointer;text-align:center}
.ebtn.gold{background:linear-gradient(135deg,#f59e0b,#fbbf24);color:#020617;border-color:#fef08a}
.ebtn.em{background:linear-gradient(135deg,#065f46,#10b981);color:#fff;border-color:#6ee7b7}
.ebtn.wa{background:linear-gradient(135deg,#15803d,#22c55e);color:#fff;border-color:#86efac}
.ebtn.sky{background:linear-gradient(135deg,#0369a1,#0284c7);color:#fff;border-color:#7dd3fc}
.ebtn.pur{background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;border-color:#c4b5fd}
.bar{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin:12px 0}
.inp{padding:9px 13px;border-radius:11px;border:1px solid var(--bd);background:var(--card);color:#fff;font-weight:700;min-width:250px;flex:1}
.chips{display:flex;gap:6px;flex-wrap:wrap}
.chip{padding:6px 12px;border-radius:999px;border:1px solid var(--bd);background:var(--card);color:#cbd5e1;font-weight:800;font-size:.78rem;cursor:pointer}
.chip.on{background:var(--gold);color:#020617;border-color:var(--gold)}
.mcard{background:var(--card);border:1.5px solid var(--bd);border-radius:16px;padding:14px 16px;margin-bottom:12px;page-break-inside:avoid}
.mhdr{display:flex;justify-content:space-between;align-items:center;gap:10px;border-bottom:1px solid rgba(148,163,184,.2);padding-bottom:8px;margin-bottom:10px;flex-wrap:wrap}
.mhdr h2{margin:0;font-size:1.05rem;font-weight:900;color:#fef08a}
.axes{display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:8px}
.ax{background:rgba(2,6,23,.55);border:1px solid rgba(148,163,184,.2);border-right:4px solid var(--c,#38bdf8);border-radius:10px;padding:8px 11px;font-size:.83rem;line-height:1.55}
.ax b{display:block;color:var(--c,#38bdf8);font-size:.79rem;margin-bottom:2px}
.dyn-pill{background:rgba(16,185,129,.18);color:#6ee7b7;border:1px solid #10b981;padding:3px 10px;border-radius:999px;font-size:.74rem;font-weight:900}
@media print{
  body{background:#fff;color:#0f172a;padding:0}
  .no-print{display:none!important}
  .hero{background:#091834!important;color:#fff!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
  .mcard{background:#f8fafc!important;color:#0f172a!important;border-color:#cbd5e1!important}
  .mhdr h2{color:#0f172a!important}
  .ax{background:#fff!important;color:#1e293b!important}
}
</style>
</head>
<body>
<div class="wrap">
  <div class="hero">
    <div class="htop">
      <div class="brand">
        <div class="coin"><img src="assets/logo_obsidian_24k.png?v=24k_v6" alt="السيطرة"></div>
        <div>
          <h1>📘 الدليل الشامل لمنظومة السيطرة السحابية (4K الديناميكي)</h1>
          <div class="sub">ملكية حصرية لمؤسسة مقاييس الهندسية • تحديث ديناميكي تلقائي فور إضافة أي زر أو منظومة (آخر فحص حي: <?= $lastSync ?>)</div>
        </div>
      </div>
      <div class="no-print" style="display:flex;gap:6px;flex-wrap:wrap">
        <span class="dyn-pill" id="liveCount">🔄 جاري الجرد الحي...</span>
        <a class="ebtn sky" style="padding:6px 12px;font-size:.78rem" href="system-options-hub.php">💻 خيارات النظام</a>
        <a class="ebtn pur" style="padding:6px 12px;font-size:.78rem" href="mobile-dashboard.php">📱 الجوال</a>
      </div>
    </div>

    <div class="exports no-print">
      <?php if ($pdfFiles['compendium_4k']): ?>
      <a class="ebtn gold" href="<?= $pdfFiles['compendium_4k'] ?>" target="_blank">👑 الكتاب العالمي الشامل 4K (PDF كامل)</a>
      <?php endif; ?>
      <?php if ($pdfFiles['sysopt_4k']): ?>
      <a class="ebtn em" href="<?= $pdfFiles['sysopt_4k'] ?>" target="_blank">🧩 كتيب خيارات النظام 20×1 4K (PDF مصور)</a>
      <?php endif; ?>
      <button type="button" class="ebtn wa" onclick="exportToWhatsApp()">🌍💬 تصدير نسخة الواتساب (عربي + إنجليزي PDF)</button>
      <button type="button" class="ebtn sky" onclick="exportByEmail()">📧 إرسال الدليل عبر الإيميل</button>
      <button type="button" class="ebtn pur" onclick="window.print()">🖨️ تصدير PDF 4K حي ومحدّث الآن</button>
    </div>
  </div>

  <div class="bar no-print">
    <input class="inp" id="qSearch" placeholder="🔍 ابحث عن أي شاشة أو ميزة (زكاتي، كاشير، شيكات، حجوزاتي، مواعيدي...)" oninput="renderGuide()">
    <div class="chips">
      <button class="chip on" onclick="setCat('all',this)">الكل</button>
      <button class="chip" onclick="setCat('التجارة والمخازن',this)">🛒 التجارة والمخازن</button>
      <button class="chip" onclick="setCat('المال والشيكات والزكاة',this)">🏦 المال والشيكات والزكاة</button>
      <button class="chip" onclick="setCat('التشغيل والصناعة',this)">🏗️ التشغيل والصناعة</button>
      <button class="chip" onclick="setCat('العملاء والوقت والخدمات',this)">🗓️ العملاء والوقت والخدمات</button>
    </div>
  </div>

  <div id="guideRoot"></div>
</div>

<script>
const DISCOVERED = <?= json_encode($discoveredMobile, JSON_UNESCAPED_UNICODE) ?>;
const PDFS = <?= json_encode($pdfFiles, JSON_UNESCAPED_UNICODE) ?>;
let CAT = 'all';

function setCat(c, el){ CAT = c; document.querySelectorAll('.chip').forEach(b=>b.classList.remove('on')); el.classList.add('on'); renderGuide(); }

function buildAllEntries(){
  const base = Array.isArray(window.MG_SYSOPT_EXPERT_DATA) ? [...window.MG_SYSOPT_EXPERT_DATA] : [];
  const knownFiles = new Set(base.map(x => x.file));
  // Auto-append any brand-new module file discovered dynamically on the server!
  DISCOVERED.forEach(d => {
    if (!knownFiles.has(d.file)) {
      base.push({
        slug: d.file.replace(/^mobile-|\.php$/g,''), file: d.file, icon: '✨', color: '#38bdf8', cat: 'إضافات ديناميكية حديثة',
        title: 'منظومة حديثة مضافة تلقائياً (' + d.file + ')',
        importance: 'وحدة مضافة حديثاً تم اكتشافها ديناميكياً من ملفات النظام الفعالة.',
        function: 'متصلة بقاعدة البيانات المركزية الموحدة وغرفة الحوكمة الذرية.',
        how: 'افتح الشاشة مباشرة من زر الفتح أدناه أو من بوابة خيارات النظام.',
        sources: 'قاعدة البيانات المركزية الموحدة (MySQL — عزل Zero-Clean).',
        targets: 'تُسمّع مباشرة في التقارير وغرفة الحوكمة.',
        governance: 'محمية بجدار تسجيل الدخول الموحد وأختام SHA-256 (تحديث ' + d.updated + ').'
      });
    }
  });
  return base;
}

function renderGuide(){
  const q = (document.getElementById('qSearch').value || '').trim().toLowerCase();
  const all = buildAllEntries();
  document.getElementById('liveCount').textContent = '✅ موثّق ديناميكياً: ' + all.length + ' منظومة حيّة';
  const list = all.filter(m => {
    if (CAT !== 'all' && m.cat !== CAT) return false;
    if (q && !(m.title + ' ' + m.importance + ' ' + m.function + ' ' + m.how).toLowerCase().includes(q)) return false;
    return true;
  });
  document.getElementById('guideRoot').innerHTML = list.map((m, i) => `
    <div class="mcard" style="border-top:3px solid ${m.color}">
      <div class="mhdr">
        <h2>${i+1}. ${m.icon} ${m.title}</h2>
        <div class="no-print" style="display:flex;gap:6px;align-items:center">
          <span style="font-size:.73rem;color:#94a3b8;font-weight:800">${m.cat}</span>
          <a class="ebtn em" style="padding:5px 11px;font-size:.76rem" href="${m.file}">فتح الشاشة ←</a>
        </div>
      </div>
      <div class="axes">
        <div class="ax" style="--c:#fbbf24"><b>🎯 1. ما هي أهمية هذه الشاشة؟</b>${m.importance}</div>
        <div class="ax" style="--c:#38bdf8"><b>⚙️ 2. ما هي وظيفتها الأساسية ولمن تصلح؟</b>${m.function}</div>
        <div class="ax" style="--c:#10b981"><b>🧭 3. كيف تعمل وتُستخدم خطوة بخطوة؟</b>${m.how}</div>
        <div class="ax" style="--c:#a855f7"><b>🔌 4. من أين تستمد معلوماتها؟</b>${m.sources}</div>
        <div class="ax" style="--c:#22d3ee"><b>🔗 5. إلى أين تُسمّع وترحّل نتائجها؟</b>${m.targets}</div>
        <div class="ax" style="--c:#f97316"><b>🛡️ 6. الحوكمة الذرية والتحكم في SaaS</b>${m.governance}</div>
      </div>
    </div>`).join('');
}

async function exportToWhatsApp(){
  const mobPdf = PDFS.bilingual_wa || PDFS.sysopt_mob || PDFS.vert_mob || 'booklet/index.html';
  const fullUrl = new URL(mobPdf, window.location.href).href;
  const msg = `📘 الدليل الشامل لمنظومة السيطرة السحابية (نسخة الجوال الرأسية PDF — 20 منظومة ذكية)\nملكية حصرية لمؤسسة مقاييس الهندسية\n📥 رابط التحميل المباشر:\n${fullUrl}`;
  if (navigator.share) {
    try {
      const resp = await fetch(mobPdf);
      const blob = await resp.blob();
      const f = new File([blob], 'الدليل_الشامل_لمنظومة_السيطرة_السحابية_جوال.pdf', { type: 'application/pdf' });
      if (navigator.canShare && navigator.canShare({ files: [f] })) {
        await navigator.share({ title: 'الدليل الشامل لمنظومة السيطرة السحابية', text: msg, files: [f] });
        return;
      }
    } catch(e){}
  }
  window.open('https://wa.me/?text=' + encodeURIComponent(msg), '_blank');
  // Also trigger quick download of the vertical mobile PDF so user can drag/attach immediately in WhatsApp Desktop!
  const a = document.createElement('a'); a.href = mobPdf; a.download = 'الدليل_الشامل_لمنظومة_السيطرة_السحابية_جوال.pdf'; document.body.appendChild(a); a.click(); a.remove();
}

function exportByEmail(){
  const deskUrl = new URL(PDFS.sysopt_4k || 'booklet/index.html', window.location.href).href;
  const mobUrl = new URL(PDFS.sysopt_mob || 'booklet/index.html', window.location.href).href;
  const subj = 'الدليل الشامل لمنظومة السيطرة السحابية ERP 2027 (4K + جوال)';
  const body = `مرحباً،\n\nإليكم الدليل الشامل لمنظومة السيطرة السحابية (مؤسسة مقاييس الهندسية):\n• نسخة 4K الشاملة (PDF): ${deskUrl}\n• نسخة الجوال الرأسية للواتساب (PDF): ${mobUrl}`;
  window.location.href = 'mailto:?subject=' + encodeURIComponent(subj) + '&body=' + encodeURIComponent(body);
}

renderGuide();
</script>
</body>
</html>
