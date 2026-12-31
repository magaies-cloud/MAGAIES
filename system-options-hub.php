<?php
$page_title = 'خيارات النظام — المنظومات الذكية';
require_once __DIR__ . '/includes/header.php';
?>
<style>
.soh-wrap{max-width:1320px;margin:14px auto;padding:14px}
.soh-hero{background:linear-gradient(135deg,#064e3b,#0f172a);border:1px solid rgba(16,185,129,.45);border-radius:18px;padding:18px 20px;color:#fff;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:14px}
.soh-hero h1{margin:0;font-size:1.35rem;font-weight:900}
.soh-chips{display:flex;gap:7px;flex-wrap:wrap;margin-bottom:14px}
.soh-chip{padding:7px 14px;border-radius:999px;border:1px solid rgba(148,163,184,.35);background:rgba(15,23,42,.65);color:#e2e8f0;font-weight:800;font-size:.82rem;cursor:pointer}
.soh-chip.on{background:#10b981;color:#022c22;border-color:#10b981}
.soh-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:12px}
.soh-card{display:flex;flex-direction:column;justify-content:space-between;gap:8px;padding:15px;border-radius:16px;background:rgba(15,23,42,.88);border:1.5px solid rgba(148,163,184,.25);color:#f8fafc;text-decoration:none;transition:.18s ease}
.soh-card:hover{transform:translateY(-3px);border-color:var(--c,#10b981);box-shadow:0 10px 26px rgba(0,0,0,.35)}
.soh-ico{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.45rem;background:rgba(255,255,255,.07);border:1px solid var(--c,#10b981)}
.soh-title{font-size:1rem;font-weight:900;margin:4px 0 2px}
.soh-desc{font-size:.78rem;color:#94a3b8;line-height:1.45}
.soh-foot{display:flex;justify-content:space-between;align-items:center;margin-top:6px;font-size:.73rem;font-weight:800}
.soh-badge{padding:2px 8px;border-radius:999px;background:rgba(16,185,129,.18);color:#6ee7b7;border:1px solid rgba(16,185,129,.45)}
body.light-mode .soh-card{background:#fff;color:#0f172a;border-color:#cbd5e1}
body.light-mode .soh-desc{color:#475569}
body.light-mode .soh-chip{background:#fff;color:#0f172a}
</style>

<div class="soh-wrap">
  <div class="soh-hero">
    <div>
      <h1>🧩 خيارات النظام — مركز المنظومات الذكية الموحّد (SaaS Dynamic Hub)</h1>
      <div style="font-size:.82rem;opacity:.88;margin-top:3px">تظهر هنا تلقائياً المنظومات المفعّلة لمنشأتك من صلاحيات SaaS — مربوطة بقاعدة البيانات المركزية واللابتوب والجوال وغرفة الحوكمة الذرية</div>
    </div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <input id="sohSearch" placeholder="🔍 ابحث في المنظومات..." oninput="renderHub()" style="padding:8px 12px;border-radius:10px;border:1px solid rgba(255,255,255,.25);background:rgba(0,0,0,.3);color:#fff;font-weight:700;min-width:210px">
      <span id="sohCount" class="soh-badge">جاري التحميل...</span>
    </div>
  </div>

  <div class="soh-chips">
    <button class="soh-chip on" onclick="setCat('all',this)">🌟 الكل</button>
    <button class="soh-chip" onclick="setCat('trade',this)">🛒 التجارة والمخازن والتسعير</button>
    <button class="soh-chip" onclick="setCat('finance',this)">🏦 المال والشيكات والزكاة</button>
    <button class="soh-chip" onclick="setCat('ops',this)">🏗️ المقاولات والمصنع والأسطول</button>
    <button class="soh-chip" onclick="setCat('crm',this)">🗓️ العملاء والمواعيد والحجوزات</button>
  </div>

  <div class="soh-grid" id="sohGrid"></div>
</div>

<script>
const MODULES = [
  { key:'mobile_makhzani', cat:'trade', icon:'📦', title:'مخزني والمندوب', desc:'التحكم بالمخزون، الجرد السريع، حركة المناديب، والمزامنة الحية مع قاعدة البيانات.', href:'mobile-makhzani.php', c:'#8b5cf6', tag:'10×1 AI' },
  { key:'mobile_vansales', cat:'trade', icon:'🚚', title:'المخزن المتحرك (الشاحنة)', desc:'تحميل الشاحنة، البيع الميداني للمندوب، الجرد المتنقل وتصفية العهدة.', href:'mobile-vansales.php', c:'#38bdf8', tag:'Van Sales' },
  { key:'mobile_procurement', cat:'trade', icon:'🛡️', title:'الدرع الذكي للمشتريات', desc:'مقارنة عروض الموردين، رادار تاريخ الأسعار، والمطابقة الثلاثية الذرية للفواتير.', href:'mobile-procurement.php', c:'#f97316', tag:'10×1 AI' },
  { key:'mobile_pricing', cat:'trade', icon:'⚡', title:'درع التسعير الذكي', desc:'تعديل الأسعار الجماعي اللحظي مع سعر الصرف + التراجع الذري وحماية الحد الأرضي.', href:'mobile-pricing.php', c:'#facc15', tag:'10×1 AI' },
  { key:'mobile_cashier', cat:'trade', icon:'🛒', title:'كاشير POS السريع', desc:'نقطة بيع سريعة بالباركود وطباعة حرارية 80mm ووضع الأوفلاين.', href:'mobile-cashier.php', c:'#34d399', tag:'POS' },
  { key:'mobile_store', cat:'trade', icon:'🛍️', title:'طلب — المتجر الأونلاين الذري', desc:'متجر براند مستقل + مرآة ERP المحاسبية، استوديو إزالة الخلفية AI، الشحن وCOD، الكوبونات المحمية، قمع المبيعات والسلات المتروكة.', href:'mobile-store.php', c:'#10b981', tag:'طلب AI' },
  { key:'mobile_pdc', cat:'finance', icon:'🏦', title:'درع الشيكات والكمبيالات', desc:'تقويم استحقاق الشيكات الصادرة والواردة، رادار العجز 7 أيام، وحظر المتعثرين.', href:'mobile-pdc.php', c:'#0ea5e9', tag:'12×1 AI' },
  { key:'mobile_jv', cat:'finance', icon:'⚖️', title:'ميزان الشراكات والحاويات', desc:'توزيع تكاليف الحاويات المشكّلة (CBM/KG/قيمة) وشلال أرباح الشركاء بالعملتين.', href:'mobile-jv.php', c:'#a855f7', tag:'15×1 AI' },
  { key:'mobile_zakat', cat:'finance', icon:'🕌', title:'زكاتي (الزكاة وتطهير الأموال)', desc:'عروض التجارة، السيولة، الذهب، الزراعة (10%/5%)، الأنعام، التطهير، والمصارف الثمانية.', href:'mobile-zakat.php', c:'#10b981', tag:'الكتاب والسنة' },
  { key:'mobile_takeed', cat:'finance', icon:'✓', title:'تأكيد (التحويلات والإشعارات)', desc:'التحقق الذري من إشعارات بنكك والتحويلات البنكية وكشف التكرار والتزوير.', href:'mobile-takeed.php', c:'#22d3ee', tag:'مكافحة تزوير' },
  { key:'mobile_masroofy', cat:'finance', icon:'💸', title:'مصروفي (الموازنات)', desc:'عجلة المصروفات بلمستين، سقوف الموازنات، والمحافظ المشتركة.', href:'mobile-masroofy.php', c:'#f472b6', tag:'مالية' },
  { key:'mobile_siyolaty', cat:'finance', icon:'🌊', title:'سيولتي (السيولة الذكية)', desc:'متابعة التدفق النقدي اللحظي والخزن والبنوك بالعملتين.', href:'mobile-siyolaty.php', c:'#38bdf8', tag:'خزينة' },
  { key:'mobile_fleet', cat:'ops', icon:'🚛', title:'أسطولي الذكي', desc:'تتبع الأسطول، رادار كشف سرقة الديزل، غيار الزيت، صافي ربح النقلة، وساعات المولدات.', href:'mobile-fleet.php', c:'#22c55e', tag:'7×1 AI' },
  { key:'mobile_labor', cat:'ops', icon:'👷', title:'أجور العمال', desc:'اليومية، الساعة، القطعة مع فحص الجودة، حظر العامل الوهمي والسلفة الزائدة، وصرف الخميس.', href:'mobile-labor.php', c:'#f59e0b', tag:'10×1 AI' },
  { key:'mobile_projects', cat:'ops', icon:'🏗️', title:'مشاريعي (المقاولات)', desc:'ربط قيمة العقد بالمصروف الفعلي وسحب أجور العمال آلياً + رادار التنبؤ بالربح والخسارة.', href:'mobile-projects.php', c:'#fb923c', tag:'10×1 AI' },
  { key:'mobile_mfg', cat:'ops', icon:'🏭', title:'مصنعي (التصنيع والتقطيع)', desc:'وصفات الخلطات BOM، محرك تقطيع الحديد والألواح 1D/2D لتقليل الهالك، وحساب التكلفة الحقيقية.', href:'mobile-mfg.php', c:'#ec4899', tag:'15×1 AI' },
  { key:'mobile_rentals', cat:'ops', icon:'🔑', title:'إيجاراتي (الأملاك والمعدات)', desc:'إيجارات المحلات والشقق والمعدات بالساعة/اليوم، حظر التأجير المزدوج، وخزينة التأمين.', href:'mobile-rentals.php', c:'#14b8a6', tag:'11×1 AI' },
  { key:'mobile_schedule', cat:'crm', icon:'🗓️', title:'مواعيدي (الحوكمة الزمنية)', desc:'خزنة الرخص والإقامات والضمانات، جرس المواعيد والاتصالات، التكرار الذكي، وصيام الاثنين والخميس والبيض.', href:'mobile-schedule.php', c:'#6366f1', tag:'15×1 AI' },
  { key:'mobile_crm', cat:'crm', icon:'🤝', title:'عملائي (العلاقات والمنقطعين)', desc:'رادار العملاء المنقطعين (15/17/20/30 يوم أو وتيرة العميل)، سجل الطلبات، وتنبيه وصول البضاعة للمخزن.', href:'mobile-crm.php', c:'#f97316', tag:'15×1 AI' },
  { key:'mobile_bookings', cat:'crm', icon:'📅', title:'حجوزاتي (الخدمات والطابور)', desc:'حجوزات العيادات والاستشارات والمغاسل، قفل التعارض، طابور الدور، العربون، وباقات الجلسات.', href:'mobile-bookings.php', c:'#06b6d4', tag:'20×1 AI' },
  { key:'mobile_governance', cat:'finance', icon:'🛡️', title:'غرفة الحوكمة الذرية', desc:'سلسلة الأختام المشفرة SHA-256، قفل رمز المدير Manager PIN، وإنذارات واتساب الفورية للمالك.', href:'mobile-governance-center.php', c:'#fbbf24', tag:'SHA-256' }
];

let ALLOWED = null, CUR_CAT = 'all';
function setCat(c, el){ CUR_CAT = c; document.querySelectorAll('.soh-chip').forEach(b=>b.classList.remove('on')); el.classList.add('on'); renderHub(); }

function renderHub(){
  const q = (document.getElementById('sohSearch').value || '').trim().toLowerCase();
  const list = MODULES.filter(m => {
    const deskKey = m.key.replace(/^mobile_/, 'desk_');
    if (Array.isArray(ALLOWED) && !ALLOWED.includes(deskKey)) return false;
    if (CUR_CAT !== 'all' && m.cat !== CUR_CAT) return false;
    if (q && !(m.title.toLowerCase().includes(q) || m.desc.toLowerCase().includes(q))) return false;
    return true;
  });
  document.getElementById('sohCount').textContent = 'المفعّل لمنشأتك: ' + list.length + ' منظومة';
  document.getElementById('sohGrid').innerHTML = list.length ? list.map(m => `
    <a class="soh-card" href="${m.href}" style="--c:${m.c}">
      <div>
        <div style="display:flex;justify-content:space-between;align-items:center">
          <div class="soh-ico">${m.icon}</div>
          <span class="soh-badge" style="border-color:${m.c};color:${m.c};background:rgba(255,255,255,.06)">${m.tag}</span>
        </div>
        <div class="soh-title">${m.title}</div>
        <div class="soh-desc">${m.desc}</div>
      </div>
      <div class="soh-foot"><span style="color:${m.c}">فتح المنظومة ←</span><span style="opacity:.6">مربوط بـ SaaS</span></div>
    </a>`).join('') : '<div style="grid-column:1/-1;text-align:center;padding:30px;color:#94a3b8;font-weight:800">لا توجد منظومات مطابقة أو مفعّلة في باقة منشأتك حالياً.</div>';
}

fetch('api/governance_command_api.php?action=allowed_mobile_modules')
  .then(r => r.json())
  .then(j => { if (j && j.success && Array.isArray(j.allowed_desktop_modules)) ALLOWED = j.allowed_desktop_modules; renderHub(); })
  .catch(() => renderHub());
</script>
</body>
</html>
