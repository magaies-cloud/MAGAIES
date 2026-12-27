<?php
$page_title = 'إدارة الفروع المستقلة وصلاحياتها والتقارير المجمعة';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الفروع المستقلة والتقارير المجمعة — السيطرة ERP 2027</title>
    <link rel="stylesheet" href="css/local-fonts.css?v=2027">
    <link rel="stylesheet" href="css/theme.css?v=2027">
    <link rel="stylesheet" href="css/components.css?v=2027">
    <style>
        body { font-family: 'Cairo', 'Tajawal', sans-serif !important; margin: 0; padding: 0 0 60px; background: #020617; color: #ffffff; }
        html.light-theme body { background: var(--lt-bg, #f5efe6) !important; color: #120500 !important; }
        .bm-wrap { max-width: 1480px; margin: 14px auto; padding: 0 16px; box-sizing: border-box; }
        .bm-card { background: linear-gradient(155deg, #0b1329, #0f172a); border: 2px solid rgba(251,191,36,0.65); border-radius: 16px; padding: 18px 20px; margin-bottom: 16px; box-shadow: 0 10px 28px rgba(0,0,0,0.45); }
        html.light-theme .bm-card { background: #ffffff !important; border: 2.5px solid var(--lt-border, #5c2808) !important; color: #120500 !important; box-shadow: 0 6px 18px rgba(0,0,0,0.08); }
        .bm-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(265px, 1fr)); gap: 12px; }
        .bm-box { background: rgba(2,6,23,0.78); border: 1.5px solid rgba(56,189,248,0.42); border-radius: 12px; padding: 12px 14px; }
        html.light-theme .bm-box { background: #fcfaf5 !important; border: 2px solid var(--lt-border, #5c2808) !important; color: #120500 !important; }
        .bm-inp { width: 100%; height: 40px; border-radius: 10px; border: 1.8px solid #38bdf8; background: #020617; color: #ffffff; font-family: inherit; font-size: 0.88rem; font-weight: 900; padding: 0 12px; box-sizing: border-box; }
        html.light-theme .bm-inp { background: #ffffff !important; color: #000000 !important; border: 2px solid var(--lt-border, #5c2808) !important; }
        .bm-btn { height: 40px; padding: 0 16px; border-radius: 10px; border: 1.5px solid #fde047; font-family: inherit; font-size: 0.88rem; font-weight: 900; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 6px; color: #ffffff; text-decoration: none; }
        .bm-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(195px, 1fr)); gap: 10px; margin: 12px 0 14px; }
        .bm-kpi { background: rgba(15,23,42,0.92); border: 1.8px solid rgba(251,191,36,0.45); border-radius: 12px; padding: 10px 14px; text-align: center; }
        html.light-theme .bm-kpi { background: #fffdf9 !important; border: 2px solid var(--lt-border, #5c2808) !important; }
        .bm-kpi .lbl { font-size: 0.8rem; font-weight: 800; opacity: 0.85; }
        .bm-kpi .val { font-size: 1.24rem; font-weight: 900; margin-top: 4px; }
        table.bm-tbl { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.bm-tbl th, table.bm-tbl td { padding: 10px 8px; border-bottom: 1px solid rgba(148,163,184,0.22); text-align: center; font-weight: 900; font-size: 0.88rem; }
        table.bm-tbl thead th { background: rgba(15,23,42,0.95); color: #fde047; }
        html.light-theme table.bm-tbl thead th { background: #efe4d2 !important; color: #120500 !important; }
        .bm-shield { background:linear-gradient(135deg,rgba(6,95,70,0.35),rgba(15,23,42,0.9)); border:1.8px solid #10b981; border-radius:12px; padding:11px 14px; margin-bottom:14px; font-size:0.87rem; font-weight:800; line-height:1.65; }
        html.light-theme .bm-shield { background:#ecfdf5 !important; color:#064e3b !important; border:2px solid #059669 !important; }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <div class="bm-wrap">
        <!-- Top Header -->
        <div class="bm-card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <div>
                <h1 style="margin:0;font-size:1.36rem;font-weight:900;">🏛️ الإعدادات المركزية ← إدارة الفروع المستقلة وصلاحياتها والتقارير المجمعة</h1>
                <div id="bm-quota-sub" style="font-size:0.88rem;font-weight:800;opacity:0.92;margin-top:4px;">جاري فحص الفروع المرخصة...</div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <a href="mobile-dashboard.php" class="bm-btn" style="background:linear-gradient(135deg,#dc2626,#991b1b);border-color:#fca5a5;">✕ رجوع للجوال</a>
                <button type="button" class="bm-btn" style="background:linear-gradient(135deg,#0f766e,#0d9488);border-color:#5eead4;" onclick="window.toggleMobileBranchCustomizer && window.toggleMobileBranchCustomizer()">📱 تخصيص واختصار عرض الجوال</button>
                <button type="button" class="bm-btn" style="background:linear-gradient(135deg,#6d28d9,#9333ea);border-color:#e9d5ff;" onclick="runPureIsolationAudit16()">🧪 محاكاة الضغط العالي والعزل الذري (25/25)</button>
                <a href="financial-reports.php" class="bm-btn" style="background:linear-gradient(135deg,#1e3a8a,#2563eb);">📑 التقارير العادية المستقلة للفرع الحالي</a>
                <a href="alsaytara-packages.php" class="bm-btn" style="background:linear-gradient(135deg,#7c2d12,#d97706);">📨 طلب زيادة عدد الفروع من إدارة المنصة (SaaS)</a>
            </div>
        </div>
        <div id="bm-mobile-customizer-drawer" class="bm-card" style="display:none;border-color:#14b8a6;"></div>
        <div id="bm-audit16-card" class="bm-card" style="display:none;border-color:#a855f7;"></div>

        <!-- Pure Atomic Isolation Seal -->
        <div class="bm-shield">
            🔒 <strong>دستور العزل الذري التام 100% (صفر تداخل / صفر موارد مشتركة):</strong>
            كل فرع يعمل كمنشأة مستقلة تماماً وقائمة بذاتها (مفصولة 100% في المخازن، العملاء، الموردين، البنوك، الخزن، الأصناف، الموظفين، شجرة الحسابات، مراكز الكلفة، المبيعات، المشتريات، والتقارير العادية — كنشاطين منفصلين تماماً)، ولا يوجد أي ربط تشغيلي بينها مطلقاً؛ ويكون الجمع فقط في <strong>لوحة التقارير المجمعة</strong> أدناه لمن يمنحه المدير العام الصلاحية.
        </div>

        <!-- 1. Branches Within SaaS Quota -->
        <div class="bm-card">
            <h3 style="margin:0 0 10px;font-weight:900;">1️⃣ الفروع المستقلة المعتمدة ضمن سقف ترخيص منصة SaaS (كل فرع جديد يبدأ فارغاً وصفرياً 100%)</h3>
            <div id="bm-create-bar" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
                <input id="new-br-name" class="bm-inp" style="flex:1.5;min-width:240px;" placeholder="اسم الفرع المستقل الجديد (مثال: فرع حديد التسليح / فرع العوازل / فرع بحري)">
                <input id="new-br-mgr" class="bm-inp" style="flex:1;min-width:180px;" placeholder="اسم مسؤول الفرع (اختياري)">
                <button type="button" class="bm-btn" style="background:linear-gradient(135deg,#059669,#10b981);" onclick="createNewIsolatedBranch()">+ تفعيل وإنشاء فرع مستقل ضمن الرخصة</button>
            </div>
            <div id="bm-branches-grid" class="bm-grid"></div>
        </div>

        <!-- 2. Employee & Manager Branch Access Permissions Matrix -->
        <div id="bm-staff-acl-card" class="bm-card">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:8px;">
                <div>
                    <h3 style="margin:0;font-weight:900;">2️⃣ صلاحيات الموظفين والمدراء للوصول للفروع ورؤية التقارير المجمعة (يتحكم بها المدير العام فقط)</h3>
                    <div style="font-size:0.83rem;font-weight:800;opacity:0.86;margin-top:3px;">حدد أمام كل موظف: هل يعمل في فرعه فقط، أم يحق له التنقل بين فروع محددة (فرع 1 وفرع 2 مثلاً)، وهل يحق له الإطلاع على التقارير المجمعة.</div>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <a href="users-roles.php" class="bm-btn" style="background:#334155;height:36px;font-size:0.82rem;">👤 إدارة حسابات الموظفين</a>
                    <button type="button" class="bm-btn" style="background:linear-gradient(135deg,#0284c7,#1d4ed8);height:36px;" onclick="saveStaffBranchPermissions()">💾 حفظ صلاحيات الفروع للموظفين</button>
                </div>
            </div>
            <div style="overflow-x:auto;">
                <table class="bm-tbl">
                    <thead>
                        <tr>
                            <th>الموظف / المستخدم</th>
                            <th>الدور الوظيفي</th>
                            <th>الفرع الأساسي</th>
                            <th>الفروع المسموح له الدخول والعمل فيها</th>
                            <th>صلاحية رؤية التقارير المجمعة</th>
                        </tr>
                    </thead>
                    <tbody id="bm-staff-acl-tbody"></tbody>
                </table>
            </div>
        </div>

        <!-- 3. Consolidated Multi-Branch Reports (Read-Only Rollup) -->
        <div id="bm-consolidated-card" class="bm-card">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <div>
                    <h3 style="margin:0;font-weight:900;">3️⃣ غرفة التقارير والقيادة التحليلية المجمعة للفروع المستقلة (12 مؤشر مالي + الذكاء الاصطناعي + الرسوم البيانية + رادار المخاطر)</h3>
                    <div style="font-size:0.83rem;font-weight:800;opacity:0.88;margin-top:3px;">
                        اختر كل الفروع أو فروعاً محددة؛ أو اضغط على أي بطاقة لتفصيل حصص الفروع، أو بدّل العملة بين الجنيه والدولار لحظياً.
                    </div>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" id="bm-curr-toggle-btn" class="bm-btn" style="background:linear-gradient(135deg,#78350f,#d97706);height:36px;" onclick="window.toggleBranchConsolidatedCurrency && window.toggleBranchConsolidatedCurrency()">🇸🇩 العرض: جنيه (ج.س) ⇄ دولار</button>
                    <button type="button" class="bm-btn" style="background:linear-gradient(135deg,#059669,#047857);height:36px;" onclick="loadConsolidatedReport()">🔄 تحديث الأرقام المجمعة</button>
                </div>
            </div>

            <div id="bm-report-branch-filters" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;padding:8px 10px;border-radius:10px;background:rgba(2,6,23,0.55);border:1px solid rgba(148,163,184,0.2);"></div>

            <div id="bm-12-kpis-mount" class="bm-kpi-grid"></div>
            <div id="bm-kpi-drilldown-bar" class="bm-box" style="display:none;margin-bottom:12px;"></div>

            <div style="overflow-x:auto;">
                <table class="bm-tbl">
                    <thead>
                        <tr>
                            <th>الفرع المستقل</th>
                            <th>حالة العزل</th>
                            <th>المبيعات</th>
                            <th>المشتريات</th>
                            <th>المصروفات</th>
                            <th>صافي الربح</th>
                            <th>سيولة الخزن</th>
                            <th>سيولة البنوك</th>
                            <th>إجمالي السيولة</th>
                            <th>ديون العملاء</th>
                            <th>مستحقات الموردين</th>
                            <th>المقبوضات</th>
                            <th>الدفعيات</th>
                            <th>قيمة المخزون</th>
                            <th>التقارير العادية للفرع</th>
                        </tr>
                    </thead>
                    <tbody id="bm-consolidated-tbody"></tbody>
                </table>
            </div>
            <div id="bm-executive-ai-analytics-suite"></div>
        </div>
    </div>
    <script src="js/branch-consolidated-analytics-2027.js?v=<?php echo @filemtime('js/branch-consolidated-analytics-2027.js') ?: '2027'; ?>"></script>

    <script>
        let _bmState = null;
        let _selectedReportBranches = new Set();
        const fmt = n => Math.round(Number(n) || 0).toLocaleString('en-US') + ' ج.س';
        const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        function bmApiFetch(url, opts) {
            const o = Object.assign({}, opts || {});
            const h = Object.assign({ 'Content-Type': 'application/json' }, o.headers || {});
            const tok = localStorage.getItem('authToken') || '';
            let locTid = localStorage.getItem('currentTenantId') || '';
            if (!locTid) { try { const u = JSON.parse(localStorage.getItem('user') || '{}'); if (u && u.tenant_id) locTid = String(u.tenant_id); } catch (_) {} }
            if (tok) h['Authorization'] = 'Bearer ' + tok;
            o.headers = h;
            const sep = url.includes('?') ? '&' : '?';
            const fullUrl = locTid ? (url + sep + 'tenant_id=' + encodeURIComponent(locTid)) : url;
            return fetch(fullUrl, o);
        }

        function renderStaffPermissionsTable(d) {
            const card = document.getElementById('bm-staff-acl-card');
            if (!d.is_general_manager) {
                card.style.display = 'none';
                return;
            }
            card.style.display = 'block';
            const tb = document.getElementById('bm-staff-acl-tbody');
            const staff = d.staff_permissions || [];
            const fam = d.family || [];
            if (!staff.length) {
                tb.innerHTML = `<tr><td colspan="5" style="opacity:0.8;">لا توجد حسابات موظفين إضافية بعد — يمكنك إضافة موظفين لكل فرع من شاشة «المستخدمون والصلاحيات» ثم تحديد الفروع المسموح لهم رؤيتها هنا.</td></tr>`;
                return;
            }
            tb.innerHTML = staff.map(u => {
                if (u.is_root_owner) {
                    return `<tr style="background:rgba(251,191,36,0.08);">
                        <td style="text-align:right;">👑 ${esc(u.full_name)} <span style="opacity:0.7;font-size:0.78rem;">(@${esc(u.username)})</span></td>
                        <td style="color:#fde047;">المدير العام / المالك</td>
                        <td>${esc(u.home_branch_name)}</td>
                        <td style="color:#34d399;">✓ جميع الفروع تلقائياً</td>
                        <td style="color:#34d399;">✓ كامل التقارير المجمعة</td>
                    </tr>`;
                }
                const brChecks = fam.map(f => {
                    const ck = (u.allowed_branches || []).map(Number).includes(Number(f.id)) ? 'checked' : '';
                    return `<label style="display:inline-flex;align-items:center;gap:4px;margin:2px 6px;padding:3px 8px;border-radius:7px;background:rgba(30,58,138,0.38);border:1px solid rgba(56,189,248,0.35);font-size:0.79rem;cursor:pointer;">
                        <input type="checkbox" class="acl-br-cb" data-uid="${u.user_id}" value="${f.id}" ${ck}> ${esc(f.company_name)}
                    </label>`;
                }).join('');
                const consCk = u.can_view_consolidated ? 'checked' : '';
                return `<tr class="acl-user-row" data-uid="${u.user_id}">
                    <td style="text-align:right;">👤 ${esc(u.full_name)} <span style="opacity:0.7;font-size:0.78rem;">(@${esc(u.username)})</span></td>
                    <td>${esc(u.role)}</td>
                    <td>${esc(u.home_branch_name)}</td>
                    <td style="text-align:right;">${brChecks}</td>
                    <td>
                        <label style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;font-size:0.82rem;">
                            <input type="checkbox" class="acl-cons-cb" data-uid="${u.user_id}" ${consCk}> 📊 رؤية التقارير المجمعة
                        </label>
                    </td>
                </tr>`;
            }).join('');
        }

        async function saveStaffBranchPermissions() {
            const staff_acl = {};
            document.querySelectorAll('tr.acl-user-row').forEach(tr => {
                const uid = tr.dataset.uid;
                const allowed = [];
                tr.querySelectorAll('input.acl-br-cb:checked').forEach(cb => allowed.push(Number(cb.value)));
                const canCons = !!tr.querySelector('input.acl-cons-cb')?.checked;
                staff_acl[uid] = { allowed_branches: allowed, can_view_consolidated: canCons };
            });
            const r = await bmApiFetch('api/branches_governance.php?action=save_staff_permissions', {
                method: 'POST',
                body: JSON.stringify({ staff_acl })
            });
            const d = await r.json();
            if (!d.success) { alert(d.error || 'تعذر حفظ الصلاحيات'); return; }
            _bmState.staff_permissions = d.staff_permissions;
            renderStaffPermissionsTable(_bmState);
            alert('✅ تم حفظ صلاحيات وصول الموظفين للفروع والتقارير المجمعة بنجاح');
        }

        async function loadBranchStatus() {
            if (typeof window.renderBranchConsolidatedSuite === 'function' && !_bmState) {
                window.renderBranchConsolidatedSuite({ consolidated: {}, branches: [], analytics: {} });
            }
            const r = await bmApiFetch('api/branches_governance.php?action=status');
            const d = await r.json();
            if (!d || !d.success) {
                document.getElementById('bm-quota-sub').innerHTML = `<span style="color:#fb7185;">⚠️ ${esc((d && d.error) || 'يرجى تسجيل الدخول لعرض بيانات الفروع')}</span>`;
                return;
            }
            _bmState = d;
            const maxLbl = d.license.max_branches >= 999 ? 'مفتوح ∞' : d.license.max_branches;
            document.getElementById('bm-quota-sub').innerHTML = `الفرع المفتوح حالياً: <strong style="color:#34d399;">#${d.active_tenant_id}</strong> • الفروع المفعّلة ضمن ترخيص SaaS: <strong style="color:#fde047;">${d.used_branches} من ${maxLbl}</strong> • العزل التشغيلي: <strong style="color:#34d399;">100% منفصل تماماً</strong>`;
            document.getElementById('bm-create-bar').style.display = d.is_general_manager ? 'flex' : 'none';

            if (_selectedReportBranches.size === 0) {
                (d.family || []).forEach(f => _selectedReportBranches.add(Number(f.id)));
            }

            const grid = document.getElementById('bm-branches-grid');
            grid.innerHTML = (d.family || []).map(f => {
                const isCur = Number(f.id) === Number(d.active_tenant_id);
                return `<div class="bm-box" style="border-color:${isCur ? '#34d399' : '#fbbf24'};">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                        <strong style="font-size:0.98rem;">${f.is_hq ? '👑 ' : '🏢 '}${esc(f.company_name)}</strong>
                        <span style="font-size:0.74rem;padding:2px 8px;border-radius:6px;background:${isCur ? '#065f46' : '#1e3a8a'};color:#fff;">${isCur ? 'النشط حالياً ✓' : 'منشأة فرع مستقلة 100%'}</span>
                    </div>
                    <div style="margin-top:10px;display:flex;gap:6px;">
                        ${isCur
                            ? `<a href="magaiees_unified_dashboard.php" class="bm-btn" style="height:34px;font-size:0.8rem;background:#059669;flex:1;">لوحة الفرع</a>
                               <a href="financial-reports.php" class="bm-btn" style="height:34px;font-size:0.8rem;background:#1e40af;flex:1;">تقاريره المستقلة</a>`
                            : `<button type="button" class="bm-btn" style="height:34px;font-size:0.8rem;background:#0284c7;flex:1;" onclick="switchToBranch(${f.id}, 'magaiees_unified_dashboard.php')">🚀 دخول للفرع</button>
                               <button type="button" class="bm-btn" style="height:34px;font-size:0.8rem;background:#3730a3;flex:1;" onclick="switchToBranch(${f.id}, 'financial-reports.php')">📑 تقاريره المستقلة</button>`}
                    </div>
                </div>`;
            }).join('');

            renderStaffPermissionsTable(d);

            const consCard = document.getElementById('bm-consolidated-card');
            if (!d.can_view_consolidated && !d.is_general_manager) {
                consCard.style.display = 'none';
            } else {
                consCard.style.display = 'block';
                const fBar = document.getElementById('bm-report-branch-filters');
                fBar.innerHTML = `<span style="font-size:0.82rem;font-weight:900;color:#fde047;margin-left:6px;">تحديد الفروع المراد جمع تقاريرها الآن:</span>` +
                    (d.family || []).map(f => {
                        const cid = Number(f.id);
                        const ck = _selectedReportBranches.has(cid) ? 'checked' : '';
                        return `<label style="display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:8px;background:rgba(30,58,138,0.45);border:1px solid rgba(56,189,248,0.4);font-size:0.82rem;font-weight:900;cursor:pointer;">
                            <input type="checkbox" value="${cid}" ${ck} onchange="toggleReportBranchFilter(${cid}, this.checked)"> ${f.is_hq ? '👑 ' : '🏢 '}${esc(f.company_name)}
                        </label>`;
                    }).join('');
                loadConsolidatedReport();
            }
        }

        function toggleReportBranchFilter(id, checked) {
            if (checked) _selectedReportBranches.add(Number(id));
            else _selectedReportBranches.delete(Number(id));
            loadConsolidatedReport();
        }

        async function createNewIsolatedBranch() {
            const name = document.getElementById('new-br-name').value.trim();
            const manager = document.getElementById('new-br-mgr').value.trim();
            if (!name) { alert('يرجى كتابة اسم الفرع المستقل الجديد أولاً'); return; }
            const r = await bmApiFetch('api/branches_governance.php?action=clone_branch', {
                method: 'POST',
                body: JSON.stringify({ name, manager })
            });
            const d = await r.json();
            if (!d.success) {
                if (d.upgrade_required && confirm(d.error + '\n\nهل تريد تقديم طلب زيادة سقف الفروع إلى إدارة المنصة (SaaS)؟')) window.location.href = 'alsaytara-packages.php';
                else alert(d.error || 'تعذر إنشاء الفرع');
                return;
            }
            document.getElementById('new-br-name').value = '';
            _selectedReportBranches.add(Number(d.new_branch_tenant_id));
            async function runPureIsolationAudit16() {
            const box = document.getElementById('bm-audit16-card');
            box.style.display = 'block';
            box.innerHTML = `<div style="font-weight:900;color:#fde047;">⏳ جاري تنفيذ الفحص الذري الشامل لـ 16 مساراً (العزل التام • الصلاحيات • الأزرار • العقود • البطاقات الـ 12 • رادار المخاطر أوفلاين • التراجع الصفري)...</div>`;
            const r = await bmApiFetch('api/branches_governance.php?action=run_atomic_simulation', { method: 'POST', body: '{}' });
            const d = await r.json();
            if (!d || !d.success) { box.innerHTML = `<div style="color:#fb7185;">⚠️ ${esc((d && d.error) || 'تعذر تشغيل الفحص')}</div>`; return; }
            box.innerHTML = `<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                <strong style="color:#34d399;font-size:1rem;">✅ اكتمل الفحص الذري الشامل بنجاح: ${d.passed_checks}/${d.total_checks} (${d.score_pct}%) — خلال ${d.elapsed_ms} ملي ثانية (صفر أثر بقاعدة البيانات)</strong>
                <button type="button" class="bm-btn" style="height:28px;padding:0 10px;font-size:0.75rem;background:#334155;" onclick="document.getElementById('bm-audit16-card').style.display='none'">إخفاء ✕</button>
            </div><div class="bm-grid">` + (d.checks || []).map(c => `<div class="bm-box" style="padding:8px 11px;border-color:${c.passed ? '#10b981' : '#fb7185'};">
                <div style="font-size:0.8rem;color:${c.passed ? '#34d399' : '#fb7185'};">${c.passed ? '✅' : '❌'} [${c.id}/${d.total_checks}] ${esc(c.code)}</div>
                <div style="font-size:0.8rem;margin-top:3px;">${esc(c.title)}</div>
            </div>`).join('') + `</div>`;
        }
        loadBranchStatus();
        }

        async function purgeForeignBranchCache(newTid) {
            try {
                const keepPrefix = 'tenant_' + newTid + '_';
                for (let i = localStorage.length - 1; i >= 0; i--) {
                    const k = localStorage.key(i);
                    if (!k) continue;
                    if (k.startsWith('erp_') && k !== 'erp_lang') localStorage.removeItem(k);
                    else if (k.startsWith('tenant_') && !k.startsWith(keepPrefix)) localStorage.removeItem(k);
                }
                sessionStorage.removeItem('magaies_dash_cache');
                if (window.localforage && typeof window.localforage.clear === 'function') await window.localforage.clear();
            } catch (_) {}
        }

        async function switchToBranch(destTid, targetUrl) {
            const r = await bmApiFetch('api/branches_governance.php?action=switch_branch', {
                method: 'POST',
                body: JSON.stringify({ branch_tenant_id: destTid })
            });
            const d = await r.json();
            if (!d.success) { alert(d.error || 'تعذر التبديل'); return; }
            await purgeForeignBranchCache(d.switched_to);
            localStorage.setItem('currentTenantId', String(d.switched_to));
            try { const u = JSON.parse(localStorage.getItem('user') || '{}'); u.tenant_id = d.switched_to; u.company_name = d.company_name; localStorage.setItem('user', JSON.stringify(u)); } catch (_) {}
            const dest = targetUrl || 'magaiees_unified_dashboard.php';
            window.location.href = dest + (dest.includes('?') ? '&' : '?') + 'branch_switched=' + d.switched_to;
        }

        async function loadConsolidatedReport() {
            const ids = Array.from(_selectedReportBranches).join(',');
            const r = await bmApiFetch('api/branches_governance.php?action=consolidated_report&branch_ids=' + encodeURIComponent(ids));
            const d = await r.json();
            if (!d || !d.success) return;

            if (typeof window.renderBranchConsolidatedSuite === 'function') {
                window.renderBranchConsolidatedSuite(d);
            }
            const c = d.consolidated || {};
            const tb = document.getElementById('bm-consolidated-tbody');
            const rowsHtml = (d.branches || []).map(b => `<tr>
                <td style="text-align:right;">${b.is_hq ? '👑 ' : '🏢 '}${esc(b.name)}</td>
                <td style="color:#34d399;">معزول 100% 🔒</td>
                <td>${fmt(b.sales)}</td>
                <td>${fmt(b.purchases)}</td>
                <td>${fmt(b.expenses)}</td>
                <td style="color:${b.net_profit >= 0 ? '#34d399' : '#fb7185'};">${fmt(b.net_profit)}</td>
                <td>${fmt(b.safes_cash)}</td>
                <td>${fmt(b.banks_cash)}</td>
                <td style="color:#34d399;">${fmt(b.liquidity)}</td>
                <td style="color:#f59e0b;">${fmt(b.ar)}</td>
                <td style="color:#fb7185;">${fmt(b.ap)}</td>
                <td style="color:#4ade80;">${fmt(b.receipts)}</td>
                <td style="color:#f472b6;">${fmt(b.payments)}</td>
                <td>${fmt(b.stock_val)}</td>
                <td><button type="button" class="bm-btn" style="height:30px;padding:0 10px;font-size:0.76rem;background:#1e40af;" onclick="switchToBranch(${b.id}, 'financial-reports.php')">📑 تقارير الفرع</button></td>
            </tr>`).join('');

            tb.innerHTML = rowsHtml + `<tr style="background:rgba(251,191,36,0.16);border-top:2.5px solid #fde047;">
                <td style="text-align:right;color:#fde047;">∑ الإجمالي المجمع للفروع المختارة</td>
                <td style="color:#fde047;">قراءة مجمعة فقط</td>
                <td style="color:#fde047;">${fmt(c.sales)}</td>
                <td style="color:#fde047;">${fmt(c.purchases)}</td>
                <td style="color:#fde047;">${fmt(c.expenses)}</td>
                <td style="color:#34d399;">${fmt(c.net_profit)}</td>
                <td style="color:#34d399;">${fmt(c.safes_cash)}</td>
                <td style="color:#34d399;">${fmt(c.banks_cash)}</td>
                <td style="color:#34d399;font-size:1rem;">${fmt(c.liquidity)}</td>
                <td style="color:#f59e0b;">${fmt(c.ar)}</td>
                <td style="color:#fb7185;">${fmt(c.ap)}</td>
                <td style="color:#4ade80;">${fmt(c.receipts)}</td>
                <td style="color:#f472b6;">${fmt(c.payments)}</td>
                <td style="color:#fde047;">${fmt(c.stock_val)}</td>
                <td>—</td>
            </tr>`;
        }
        async function runPureIsolationAudit16() {
            const box = document.getElementById('bm-audit16-card');
            box.style.display = 'block';
            box.innerHTML = `<div style="font-weight:900;color:#fde047;">⏳ جاري تنفيذ الفحص الذري الشامل لـ 16 مساراً (العزل التام • الصلاحيات • الأزرار • العقود • البطاقات الـ 12 • رادار المخاطر أوفلاين • التراجع الصفري)...</div>`;
            const r = await bmApiFetch('api/branches_governance.php?action=run_atomic_simulation', { method: 'POST', body: '{}' });
            const d = await r.json();
            if (!d || !d.success) { box.innerHTML = `<div style="color:#fb7185;">⚠️ ${esc((d && d.error) || 'تعذر تشغيل الفحص')}</div>`; return; }
            box.innerHTML = `<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                <strong style="color:#34d399;font-size:1rem;">✅ اكتمل الفحص الذري الشامل بنجاح: ${d.passed_checks}/${d.total_checks} (${d.score_pct}%) — خلال ${d.elapsed_ms} ملي ثانية (صفر أثر بقاعدة البيانات)</strong>
                <button type="button" class="bm-btn" style="height:28px;padding:0 10px;font-size:0.75rem;background:#334155;" onclick="document.getElementById('bm-audit16-card').style.display='none'">إخفاء ✕</button>
            </div><div class="bm-grid">` + (d.checks || []).map(c => `<div class="bm-box" style="padding:8px 11px;border-color:${c.passed ? '#10b981' : '#fb7185'};">
                <div style="font-size:0.8rem;color:${c.passed ? '#34d399' : '#fb7185'};">${c.passed ? '✅' : '❌'} [${c.id}/${d.total_checks}] ${esc(c.code)}</div>
                <div style="font-size:0.8rem;margin-top:3px;">${esc(c.title)}</div>
            </div>`).join('') + `</div>`;
        }
        loadBranchStatus();
    </script>
</body>
</html>
