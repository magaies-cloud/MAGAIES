<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }
$page_title = 'السيطرة (AL-SAYTARA) — منظومة الوحدات المؤسسية المتقدمة 2027';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link rel="stylesheet" href="css/local-fonts.css?v=2027">
    <link rel="stylesheet" href="css/theme.css?v=neon2">
    <link rel="stylesheet" href="css/components.css?v=neon2">
    <link rel="stylesheet" href="css/all.min.css?v=2027">
    <style>
        body { font-family: 'Cairo', 'Tajawal', sans-serif !important; margin: 0; padding: 0 0 60px; min-height: 100vh; }
        :root:not(.light-theme) body { background: #010308 !important; color: #ffffff !important; }
        :root.light-theme body { background: var(--lt-bg, #f4efe6) !important; color: #120500 !important; }
        .ent-wrap { max-width: 1520px; margin: 14px auto; padding: 0 14px; }
        .ent-card { border-radius: 16px; padding: 18px; margin-bottom: 14px; border: 2px solid rgba(56,189,248,0.3); background: #152342; }
        :root.light-theme .ent-card { background: var(--lt-card, #ffffff) !important; border-color: var(--lt-border, #c8b69e) !important; color: #120500 !important; }
        .ent-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 14px; }
        .ent-tab { padding: 10px 16px; border-radius: 10px; border: 2px solid rgba(56,189,248,0.35); background: #0b1120; color: #fff; font-weight: 900; cursor: pointer; font-family: inherit; }
        .ent-tab.active { background: linear-gradient(135deg, #0284c7, #2563eb); border-color: #fbbf24; }
        :root.light-theme .ent-tab { background: #fff; color: #120500; border-color: var(--lt-border, #b8a287); }
        :root.light-theme .ent-tab.active { background: linear-gradient(135deg, #0284c7, #1d4ed8); color: #fff; }
        .ent-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; margin-bottom: 12px; }
        .ent-in { width: 100%; box-sizing: border-box; padding: 10px 12px; border-radius: 10px; border: 2px solid rgba(56,189,248,0.32); background: #0b1120; color: #fff; font-weight: 900; font-family: inherit; }
        :root.light-theme .ent-in { background: #fff; color: #000; border-color: var(--lt-border, #b8a287); }
        .ent-tbl { width: 100%; border-collapse: collapse; }
        .ent-tbl th, .ent-tbl td { padding: 10px; border-bottom: 1px solid rgba(148,163,184,0.22); text-align: right; font-weight: 800; }
        .ent-tbl th { background: rgba(0,0,0,0.28); font-weight: 900; }
        :root.light-theme .ent-tbl th { background: #efe7da; }
        .ent-btn { border: none; padding: 10px 18px; border-radius: 10px; font-weight: 900; cursor: pointer; font-family: inherit; color: #fff; }
    </style>
</head>
<body>
    <?php $header_theme_class = 'header-theme-settings'; ?>
    <?php include 'includes/header.php'; ?>
    <div class="ent-wrap">
        <div class="ent-card">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                <h2 style="margin:0;font-weight:900;">🏛️ الوحدات المؤسسية المتقدمة (مفعّلة ومربوطة بـ MySQL وعقود السيطرة 100%)</h2>
                <a href="alsaytara-packages.php" class="ent-tab" style="text-decoration:none;">👑 عقود وباقات السيطرة</a>
            </div>
            <div class="ent-tabs" id="ent-tabs-bar">
                <button class="ent-tab active" onclick="switchEntMod('projects', this)">🏗️ المشاريع ومراكز الكلفة</button>
                <button class="ent-tab" onclick="switchEntMod('fixed_assets', this)">🏢 الأصول الثابتة والإهلاك</button>
                <button class="ent-tab" onclick="switchEntMod('securities', this)">📜 الأوراق المالية والضمانات</button>
                <button class="ent-tab" onclick="switchEntMod('installments', this)">📅 نظام تقسيط المبيعات</button>
                <button class="ent-tab" onclick="switchEntMod('expiry_batches', this)">⏳ تواريخ الصلاحية والدفعات</button>
                <button class="ent-tab" onclick="switchEntMod('serial_warranty', this)">🔢 الأرقام التسلسلية والضمان</button>
                <button class="ent-tab" style="border-color:#10b981;" onclick="switchEntMod('official_docs', this)">📑 الوثائق والتفاويض والجوازات</button>
                <button class="ent-tab" style="border-color:#10b981;" onclick="switchEntMod('correspondence', this)">📨 الصادر والوارد</button>
                <button class="ent-tab" style="border-color:#10b981;" onclick="switchEntMod('circulars', this)">📢 التعاميم الإدارية</button>
                <button class="ent-tab" style="border-color:#10b981;" onclick="switchEntMod('directory_memos', this)">☎️ دليل الهواتف والمذكرات</button>
                <button class="ent-tab" style="border-color:#f59e0b;" onclick="switchEntMod('leave_clearance', this)">🧳 فحص العهد قبل الإجازة</button>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:10px 14px;border-radius:12px;background:rgba(16,185,129,0.12);border:1.5px solid #10b981;margin-bottom:14px;">
                <strong style="color:#34d399;">📲 ربط رقم واتساب المكتب الإداري للتنبيهات والتعاميم الآلية:</strong>
                <input id="admin-wa-phone" class="ent-in" style="width:210px;padding:7px 10px;" placeholder="مثال: 249912345678">
                <label style="display:flex;align-items:center;gap:6px;font-size:0.85rem;"><input type="checkbox" id="admin-wa-auto" checked> إرسال آلي عند الحفظ/الانتهاء</label>
                <button class="ent-btn" style="background:#059669;padding:7px 14px;" onclick="saveAdminWaConfig()">💾 حفظ رقم الواتساب</button>
                <button class="ent-btn" style="background:#7c3aed;padding:7px 14px;" onclick="aiDraftAdminText()">🤖 صياغة ذكية للبيان</button>
            </div>
            <div id="ent-form-box"></div>
        </div>
        <div class="ent-card">
            <div id="ent-kpi-strip" class="ent-grid"></div>
            <div style="overflow-x:auto;"><table class="ent-tbl" id="ent-records-tbl"></table></div>
        </div>
    </div>
    <script>
    const MOD_CFG = {
        projects: { title: 'مشروع / مركز كلفة وموازنة', f1: 'العميل / الجهة', f2: 'المصروف الفعلي', f3: 'نسبة الإنجاز %', amtLbl: 'الموازنة التقديرية المعتمدة' },
        fixed_assets: { title: 'أصل ثابت وإهلاك آلي', f1: 'تصنيف الأصل', f2: 'العمر الإنتاجي (سنوات)', f3: 'تاريخ الشراء (YYYY-MM-DD)', amtLbl: 'تكلفة شراء الأصل' },
        securities: { title: 'ورقة مالية / كمبيالة / خطاب ضمان', f1: 'الطرف المقابل / البنك', f2: 'نوع الورقة (كمبيالة/ضمان)', f3: 'تاريخ الاستحقاق (YYYY-MM-DD)', amtLbl: 'قيمة الورقة المالية' },
        installments: { title: 'عقد تقسيط وجدولة أقساط', f1: 'اسم العميل ورقم الجوال', f2: 'عدد الأقساط الشهرية', f3: 'تاريخ أول قسط (YYYY-MM-DD)', amtLbl: 'إجمالي مبلغ التقسيط' },
        expiry_batches: { title: 'دفعة مخزنية وتاريخ صلاحية', f1: 'اسم الصنف والمستودع', f2: 'رقم الدفعة (Batch No)', f3: 'تاريخ الانتهاء (YYYY-MM-DD)', amtLbl: 'الكمية بالدفعة' },
        serial_warranty: { title: 'رقم تسلسلي (Serial/IMEI) وضمان', f1: 'اسم الصنف والعميل', f2: 'مدة الضمان (أشهر)', f3: 'تاريخ البيع (YYYY-MM-DD)', amtLbl: 'سعر البيع' },
        official_docs: { title: 'وثيقة رسمية / تفويض / سجل / جواز', f1: 'الجهة المصدرة / صاحب الوثيقة', f2: 'نوع الوثيقة (سجل/تفويض/جواز/إقامة)', f3: 'تاريخ الانتهاء (YYYY-MM-DD)', amtLbl: 'رسوم التجديد التقديرية' },
        correspondence: { title: 'خطاب صادر أو وارد رسمي', f1: 'الجهة المرسل إليها / الوارد منها', f2: 'النوع (صادر / وارد)', f3: 'تاريخ الخطاب (YYYY-MM-DD)', amtLbl: 'رقم الملف / المرفقات' },
        circulars: { title: 'تعميم أو قرار إداري للموظفين', f1: 'القسم المستهدف (الكل / المحاسبة / المخازن)', f2: 'درجة الأهمية (عاجل / عادي)', f3: 'تاريخ السريان (YYYY-MM-DD)', amtLbl: 'رقم القرار الإداري' },
        directory_memos: { title: 'جهة اتصال / مذكرة داخلية', f1: 'رقم الجوال / الواتساب / التحويلة', f2: 'القسم أو الجهة الرسمية', f3: 'التاريخ', amtLbl: 'أولوية المتابعة' },
        leave_clearance: { title: 'طلب إجازة وفحص إخلاء العهد والسلف', f1: 'اسم الموظف والقسم', f2: 'قرار الاعتماد (قيد الفحص / معتمد)', f3: 'تاريخ بدء الإجازة (YYYY-MM-DD)', amtLbl: 'رصيد السلف والعهد غير المسواة (0 للسماح)' }
    };
    let curMod = new URLSearchParams(location.search).get('mod') || 'projects';
    if (!MOD_CFG[curMod]) curMod = 'projects';

    function getTid() { try { return JSON.parse(localStorage.getItem('user')||'{}').tenant_id || localStorage.getItem('currentTenantId') || ''; } catch(e){ return ''; } }

    function renderForm() {
        const c = MOD_CFG[curMod];
        document.getElementById('ent-form-box').innerHTML = `
            <div class="ent-grid">
                <div><label>الكود المرجعي</label><input id="ef-code" class="ent-in" placeholder="تلقائي"></div>
                <div><label>الاسم / البيان (${c.title})</label><input id="ef-title" class="ent-in" placeholder="أدخل البيان..."></div>
                <div><label>${c.amtLbl}</label><input id="ef-amt" type="number" step="any" class="ent-in" placeholder="0"></div>
                <div><label>${c.f1}</label><input id="ef-f1" class="ent-in"></div>
                <div><label>${c.f2}</label><input id="ef-f2" class="ent-in"></div>
                <div><label>${c.f3}</label><input id="ef-f3" class="ent-in" value="${new Date().toISOString().slice(0,10)}"></div>
            </div>
            <button class="ent-btn" style="background:linear-gradient(135deg,#059669,#10b981);" onclick="saveEntRecord()">💾 حفظ في قاعدة البيانات</button>
            <button class="ent-btn" style="background:#0284c7;margin-right:8px;" onclick="window.print()">🖨️ طباعة التقرير</button>`;
    }

    async function loadRecords() {
        const c = MOD_CFG[curMod];
        const r = await fetch(`api/enterprise-modules-2027.php?action=list&module=${curMod}&tenant_id=${encodeURIComponent(getTid())}`).then(x=>x.json()).catch(()=>({data:[]}));
        const rows = r.data || [];
        let sum = 0; rows.forEach(x => sum += Number(x.amount || 0));
        document.getElementById('ent-kpi-strip').innerHTML = `
            <div class="ent-card" style="margin:0;padding:12px;"><span>إجمالي السجلات</span><div style="font-size:1.35rem;color:#38bdf8;font-weight:900;">${rows.length}</div></div>
            <div class="ent-card" style="margin:0;padding:12px;"><span>إجمالي (${c.amtLbl})</span><div style="font-size:1.35rem;color:#10b981;font-weight:900;">${sum.toLocaleString()}</div></div>`;
        const tbl = document.getElementById('ent-records-tbl');
        if (!rows.length) { tbl.innerHTML = '<tr><td style="text-align:center;padding:22px;opacity:0.75;">لا توجد سجلات مسجلة بعد في هذه المنشأة — أضف أول سجل من النموذج أعلاه.</td></tr>'; return; }
        tbl.innerHTML = `<thead><tr><th>الكود</th><th>البيان</th><th>${c.amtLbl}</th><th>${c.f1}</th><th>${c.f2}</th><th>${c.f3}</th><th>حساب ذكي / حالة</th><th>إجراء</th></tr></thead><tbody>` +
            rows.map(x => {
                const p = x.payload || {};
                let smartInfo = x.status;
                if (curMod === 'fixed_assets') {
                    const yrs = Math.max(1, Number(p.f2 || 5));
                    smartInfo = 'إهلاك سنوي: ' + Math.round(Number(x.amount||0)/yrs).toLocaleString();
                } else if (curMod === 'installments') {
                    const m = Math.max(1, Number(p.f2 || 12));
                    smartInfo = 'القسط الشهري: ' + Math.round(Number(x.amount||0)/m).toLocaleString();
                } else if (curMod === 'projects') {
                    const spent = Number(p.f2 || 0), bud = Number(x.amount || 0);
                    smartInfo = bud > 0 ? ('انحراف الموازنة: ' + Math.round(((bud - spent)/bud)*100) + '%') : 'ضمن الموازنة';
                } else if ((curMod === 'expiry_batches' || curMod === 'official_docs') && p.f3) {
                    const dLeft = Math.ceil((new Date(p.f3).getTime() - Date.now())/86400000);
                    smartInfo = dLeft < 0 ? '🚨 منتهي الصلاحية' : (dLeft <= 30 ? `⚠️ متبقي ${dLeft} يوم` : `✅ ساري (${dLeft} يوم)`);
                } else if (curMod === 'circulars') {
                    const ackCnt = p.acks ? Object.keys(p.acks).length : 0;
                    smartInfo = `👁️ اطلع عليه (${ackCnt}) موظف`;
                } else if (curMod === 'leave_clearance') {
                    smartInfo = Number(x.amount||0) > 0 ? '🛑 محجوب لوجود عهدة/سلفة' : '✅ خالي الطرف ومسموح';
                }
                const waMsg = encodeURIComponent(`📌 [${MOD_CFG[curMod].title}] ${x.record_code}: ${x.title} | ${p.f1||''} | ${p.f3||''} (${smartInfo})`);
                return `<tr><td>${x.record_code}</td><td>${x.title}</td><td>${Number(x.amount||0).toLocaleString()}</td><td>${p.f1||'—'}</td><td>${p.f2||'—'}</td><td>${p.f3||'—'}</td><td style="color:#fbbf24;">${smartInfo}</td><td style="display:flex;gap:5px;"><button class="ent-btn" style="background:#059669;padding:4px 9px;font-size:0.76rem;" onclick="sendRowToAdminWa('${waMsg}')">📲 واتساب</button>${curMod==='circulars'?`<button class="ent-btn" style="background:#0284c7;padding:4px 9px;font-size:0.76rem;" onclick="ackCircular(${x.id})">✅ اطلاع</button>`:''}<button class="ent-btn" style="background:#e11d48;padding:4px 9px;font-size:0.76rem;" onclick="delEntRecord(${x.id})">حذف</button></td></tr>`;
            }).join('') + '</tbody>';
    }

    async function saveEntRecord() {
        const title = document.getElementById('ef-title').value.trim();
        if (!title) return alert('يرجى إدخال البيان');
        const pl = { f1: document.getElementById('ef-f1').value, f2: document.getElementById('ef-f2').value, f3: document.getElementById('ef-f3').value };
        const amt = document.getElementById('ef-amt').value;
        const r = await fetch('api/enterprise-modules-2027.php?action=save', {
            method: 'POST', headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ tenant_id: getTid(), module: curMod, record_code: document.getElementById('ef-code').value, title, amount: amt, payload: pl })
        }).then(x=>x.json()).catch(()=>null);
        if (r && r.blocked_by_governance) return alert(r.error);
        if (document.getElementById('admin-wa-auto')?.checked && document.getElementById('admin-wa-phone')?.value.trim()) {
            sendRowToAdminWa(encodeURIComponent(`🔔 إشعار مكتب السيطرة الإداري:\n[${MOD_CFG[curMod].title}] ${title}\n${pl.f1 || ''} | التاريخ: ${pl.f3 || ''}`));
        }
        document.getElementById('ef-title').value = ''; document.getElementById('ef-amt').value = '';
        loadRecords();
    }
    async function saveAdminWaConfig() {
        const phone = document.getElementById('admin-wa-phone').value.trim();
        const autoSend = document.getElementById('admin-wa-auto').checked;
        await fetch('api/enterprise-modules-2027.php?action=save_admin_wa', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ tenant_id: getTid(), whatsapp_phone: phone, auto_send: autoSend }) });
        alert('✅ تم حفظ رقم واتساب المكتب الإداري بنجاح!');
    }
    async function loadAdminWaConfig() {
        const r = await fetch(`api/enterprise-modules-2027.php?action=get_admin_wa&tenant_id=${encodeURIComponent(getTid())}`).then(x=>x.json()).catch(()=>null);
        if (r && r.config) {
            if (document.getElementById('admin-wa-phone')) document.getElementById('admin-wa-phone').value = r.config.phone || '';
            if (document.getElementById('admin-wa-auto')) document.getElementById('admin-wa-auto').checked = r.config.auto_send !== false;
        }
    }
    async function sendRowToAdminWa(encodedMsg) {
        const phone = document.getElementById('admin-wa-phone')?.value.trim() || '';
        const msg = decodeURIComponent(encodedMsg);
        const r = await fetch('api/enterprise-modules-2027.php?action=dispatch_wa', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ tenant_id: getTid(), phone, message: msg }) }).then(x=>x.json()).catch(()=>null);
        if (r && r.sent_via_service) alert('✅ تم الإرسال الفوري عبر واتساب المنشأة المتصل!');
        else if (r && r.wa_link) window.open(r.wa_link, '_blank');
    }
    async function ackCircular(id) {
        let uName = 'موظف'; try { uName = JSON.parse(localStorage.getItem('user')||'{}').username || 'موظف'; } catch(e){}
        await fetch('api/enterprise-modules-2027.php?action=ack_circular', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ tenant_id: getTid(), id, username: uName }) });
        loadRecords();
    }
    function aiDraftAdminText() {
        const el = document.getElementById('ef-title');
        const drafts = {
            official_docs: 'تجديد السجل التجاري والتفويض البنكي السنوي للمنشأة',
            correspondence: 'خطاب رسمي صادر بشأن مطابقة الأرصدة واعتماد التوريد',
            circulars: 'تعميم إداري ملزم: إغلاق عهد الصناديق ومطابقة الجرد اليومي قبل نهاية الدوام',
            directory_memos: 'مذكرة تنسيق داخلي بين المحاسبة والمستودع الرئيسي',
            leave_clearance: 'فحص إخلاء طرف وتسوية عهدة قبل إجازة سنوية'
        };
        if (el) el.value = drafts[curMod] || ('بيان ' + MOD_CFG[curMod].title + ' معتمد');
    }
    async function delEntRecord(id) {
        await fetch('api/enterprise-modules-2027.php?action=delete', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ tenant_id: getTid(), module: curMod, id }) });
        loadRecords();
    }
    window.switchEntMod = function(m, btn) {
        curMod = m;
        document.querySelectorAll('#ent-tabs-bar .ent-tab').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');
        renderForm(); loadRecords(); loadAdminWaConfig();
    };
    renderForm(); loadRecords(); loadAdminWaConfig();
    </script>
</body>
</html>
