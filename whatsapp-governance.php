<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }

// =============================================================================
// MAGAIEES ERP 2026 — WhatsApp Governance & Atomic Automation Command Center
// شاشة غرفة عمليات الحوكمة الذرية وصحة قنوات الواتساب والإشعارات البنكية
// =============================================================================
require_once 'db_bridge.php';
$pdo = getDBConnection();

global $GLOBAL_TENANT_ID;
$tenantId = trim((string)($_GET['tenant_id'] ?? $_GET['t'] ?? (!empty($GLOBAL_TENANT_ID) ? (string)$GLOBAL_TENANT_ID : '')));
$isEmbed = !empty($_GET['embed']);
$companyName = 'مقاييس للحلول المالية الذكية';
try {
    if ($pdo && $tenantId !== '') {
        $cName = null;
        try {
            $st = $pdo->prepare("SELECT COALESCE(NULLIF(company_name, ''), name) FROM tenants WHERE id = ? LIMIT 1");
            $st->execute([$tenantId]);
            $cName = $st->fetchColumn();
        } catch (Throwable $e1) {
            try {
                $st2 = $pdo->prepare("SELECT company_name FROM tenants WHERE id = ? LIMIT 1");
                $st2->execute([$tenantId]);
                $cName = $st2->fetchColumn();
            } catch (Throwable $e2) {}
        }
        if ($cName) $companyName = (string)$cName;
    }
} catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>غرفة عمليات الحوكمة الذرية وصحة الواتساب — <?= htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@500;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-0: #050a14;
            --bg-1: #0b1324;
            --bg-2: #111c33;
            --border: rgba(148, 163, 184, 0.16);
            --border-bright: rgba(56, 189, 248, 0.38);
            --text: #f1f5f9;
            --muted: #94a3b8;
            --emerald: #10b981;
            --sky: #38bdf8;
            --amber: #f59e0b;
            --rose: #f43f5e;
            --violet: #a78bfa;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: radial-gradient(circle at 12% 8%, rgba(14,165,233,0.12), transparent 36%),
                        radial-gradient(circle at 88% 12%, rgba(16,185,129,0.10), transparent 32%),
                        var(--bg-0);
            color: var(--text);
            font-family: 'Cairo', 'Tajawal', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            padding: <?= $isEmbed ? '14px' : '20px' ?>;
        }
        .gov-shell { max-width: 1380px; margin: 0 auto; display: flex; flex-direction: column; gap: 16px; }
        .gov-topbar {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
            background: linear-gradient(135deg, rgba(15,23,42,0.92), rgba(30,27,75,0.88), rgba(6,78,59,0.75));
            border: 1px solid var(--border-bright);
            border-radius: 16px; padding: 14px 18px;
            box-shadow: 0 14px 40px rgba(0,0,0,0.45);
        }
        .gov-brand { display: flex; align-items: center; gap: 12px; }
        .gov-logo {
            width: 46px; height: 46px; border-radius: 13px;
            background: linear-gradient(135deg, #0ea5e9, #10b981);
            display: flex; align-items: center; justify-content: center; font-size: 1.45rem;
            box-shadow: 0 8px 22px rgba(14,165,233,0.35);
        }
        .gov-title h1 { margin: 0; font-size: 1.15rem; font-weight: 900; color: #fff; }
        .gov-subtitle { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 4px; font-size: 0.78rem; color: #cbd5e1; }
        .badge {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 3px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 800;
            border: 1px solid rgba(148,163,184,0.28); background: rgba(15,23,42,0.65); color: #e2e8f0;
        }
        .badge.ok { border-color: rgba(16,185,129,0.5); background: rgba(16,185,129,0.16); color: #6ee7b7; }
        .badge.warn { border-color: rgba(245,158,11,0.5); background: rgba(245,158,11,0.16); color: #fcd34d; }
        .badge.err { border-color: rgba(244,63,94,0.5); background: rgba(244,63,94,0.16); color: #fda4af; }
        .badge.info { border-color: rgba(56,189,248,0.5); background: rgba(56,189,248,0.16); color: #7dd3fc; }
        .badge.violet { border-color: rgba(167,139,250,0.5); background: rgba(167,139,250,0.16); color: #ddd6fe; }

        .gov-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 14px; border-radius: 10px; border: 1px solid var(--border);
            background: rgba(15,23,42,0.8); color: #f8fafc; font-family: inherit;
            font-size: 0.82rem; font-weight: 800; cursor: pointer; transition: all .18s ease;
            text-decoration: none;
        }
        .btn:hover { transform: translateY(-1px); border-color: var(--sky); }
        .btn-primary { background: linear-gradient(135deg, #0284c7, #059669); border-color: rgba(56,189,248,0.55); box-shadow: 0 6px 18px rgba(14,165,233,0.28); }
        .btn-amber { background: linear-gradient(135deg, #d97706, #b45309); border-color: rgba(251,191,36,0.55); }
        .btn-sm { padding: 4px 10px; font-size: 0.74rem; border-radius: 8px; }
        .btn:disabled { opacity: 0.55; cursor: not-allowed; transform: none; }

        .channels-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px;
        }
        .ch-card {
            background: var(--bg-1); border: 1px solid var(--border); border-radius: 14px;
            padding: 13px 15px; display: flex; flex-direction: column; gap: 8px;
            position: relative; overflow: hidden;
        }
        .ch-card.online { border-color: rgba(16,185,129,0.45); background: linear-gradient(160deg, rgba(6,78,59,0.28), var(--bg-1)); }
        .ch-card.offline { border-color: rgba(244,63,94,0.32); }
        .ch-head { display: flex; align-items: center; justify-content: space-between; }
        .ch-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; }
        .ch-dot.on { background: var(--emerald); box-shadow: 0 0 10px var(--emerald); }
        .ch-dot.off { background: var(--rose); box-shadow: 0 0 8px rgba(244,63,94,0.6); }
        .ch-phone { font-size: 0.94rem; font-weight: 900; direction: ltr; text-align: right; color: #e2e8f0; letter-spacing: 0.4px; }

        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 10px; }
        .kpi-card {
            background: var(--bg-1); border: 1px solid var(--border); border-radius: 13px;
            padding: 12px 14px; display: flex; flex-direction: column; gap: 4px;
        }
        .kpi-label { font-size: 0.76rem; color: var(--muted); font-weight: 700; }
        .kpi-val { font-size: 1.32rem; font-weight: 900; color: #fff; }
        .kpi-sub { font-size: 0.72rem; color: #94a3b8; }

        .panel {
            background: var(--bg-1); border: 1px solid var(--border); border-radius: 16px;
            overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .tabs-bar {
            display: flex; flex-wrap: wrap; gap: 6px; padding: 10px 14px;
            background: rgba(2,6,23,0.65); border-bottom: 1px solid var(--border);
        }
        .tab-btn {
            padding: 7px 14px; border-radius: 9px; border: 1px solid transparent;
            background: transparent; color: #94a3b8; font-family: inherit;
            font-size: 0.83rem; font-weight: 800; cursor: pointer; transition: all .15s;
        }
        .tab-btn:hover { color: #f1f5f9; background: rgba(148,163,184,0.1); }
        .tab-btn.active { background: rgba(56,189,248,0.18); border-color: rgba(56,189,248,0.45); color: #7dd3fc; }
        .tab-body { padding: 14px 16px; display: none; }
        .tab-body.active { display: block; }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.81rem; }
        th, td { padding: 9px 10px; border-bottom: 1px solid rgba(148,163,184,0.12); text-align: right; vertical-align: middle; }
        th { color: #94a3b8; font-weight: 800; background: rgba(2,6,23,0.45); white-space: nowrap; }
        tr:hover td { background: rgba(56,189,248,0.05); }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; direction: ltr; unicode-bidi: embed; }
        .empty-box { text-align: center; padding: 28px 16px; color: #94a3b8; font-weight: 700; }

        .filter-row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 12px; }
        .chip {
            padding: 5px 12px; border-radius: 999px; border: 1px solid var(--border);
            background: rgba(15,23,42,0.65); color: #cbd5e1; font-family: inherit;
            font-size: 0.76rem; font-weight: 800; cursor: pointer;
        }
        .chip.active { background: rgba(16,185,129,0.2); border-color: rgba(16,185,129,0.55); color: #6ee7b7; }

        .welcome-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; margin-bottom: 14px; }
        .field { display: flex; flex-direction: column; gap: 5px; }
        .field label { font-size: 0.78rem; color: #cbd5e1; font-weight: 800; }
        .field input, .field select {
            height: 38px; border-radius: 9px; border: 1px solid rgba(148,163,184,0.28);
            background: rgba(2,6,23,0.75); color: #fff; padding: 0 11px;
            font-family: inherit; font-size: 0.84rem; font-weight: 700; outline: none;
        }
        .field input:focus, .field select:focus { border-color: var(--sky); }

        .contract-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 10px; }
        .contract-item {
            background: rgba(2,6,23,0.55); border: 1px solid var(--border); border-radius: 11px;
            padding: 11px 13px; display: flex; flex-direction: column; gap: 4px;
        }
        .contract-item .k { font-size: 0.75rem; color: #94a3b8; font-weight: 800; }
        .contract-item .v { font-size: 0.86rem; color: #7dd3fc; font-weight: 900; }

        #gov-toast {
            position: fixed; bottom: 18px; left: 18px; z-index: 99999;
            padding: 11px 16px; border-radius: 12px; font-weight: 800; font-size: 0.84rem;
            background: #064e3b; color: #ecfdf5; border: 1px solid #34d399;
            box-shadow: 0 12px 32px rgba(0,0,0,0.55); display: none; max-width: 440px;
        }
    </style>
</head>
<body>
<div class="gov-shell">
    <header class="gov-topbar">
        <div class="gov-brand">
            <div class="gov-logo">🛡️</div>
            <div class="gov-title">
                <h1>غرفة عمليات الحوكمة الذرية وصحة الواتساب</h1>
                <div class="gov-subtitle">
                    <span>🏛️ <?= htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8') ?></span>
                    <span id="gov-contract-badge" class="badge info">📜 Contract v2026.2</span>
                    <span class="badge ok">🔒 CQRS قراءة فقط مفعل</span>
                    <span id="gov-clock" class="badge">⏱️ جاري المزامنة...</span>
                </div>
            </div>
        </div>
        <div class="gov-actions">
            <label class="badge" style="cursor:pointer;">
                <input type="checkbox" id="gov-auto-refresh" checked style="margin-left:5px;"> تحديث تلقائي (15ث)
            </label>
            <button type="button" class="btn" id="btn-gov-refresh">🔄 تحديث الآن</button>
            <button type="button" class="btn btn-amber" id="btn-drain-outbox">⚡ تصريف وإعادة إرسال المعلّق الآن</button>
            <?php if (!$isEmbed): ?>
            <a href="index.php" class="btn">↩ العودة للنظام</a>
            <?php endif; ?>
        </div>
    </header>

    <!-- Live 4-Channel WhatsApp Health + Mirror Parity -->
    <section class="channels-grid" id="gov-channels-grid">
        <div class="ch-card"><div class="empty-box">جاري فحص قنوات الواتساب 1..4...</div></div>
    </section>

    <!-- Today's Financial Governance KPIs -->
    <section class="kpi-grid" id="gov-kpi-grid"></section>

    <!-- Outbox Summary Strip -->
    <section style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;background:rgba(15,23,42,0.75);border:1px solid var(--border);border-radius:13px;padding:10px 14px;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
            <strong style="font-size:0.86rem;color:#e2e8f0;">📬 حالة صندوق الصادر الموثوق (Transactional Outbox):</strong>
            <span class="badge ok" id="ob-sent">مرسل: 0</span>
            <span class="badge info" id="ob-pending">قيد الإرسال: 0</span>
            <span class="badge warn" id="ob-retry">إعادة محاولة: 0</span>
            <span class="badge err" id="ob-dead">متعذر (Dead Letter): 0</span>
        </div>
        <span style="font-size:0.76rem;color:#94a3b8;">صفر رسائل مفقودة — تبديل تلقائي بين القنوات 1..4</span>
    </section>

    <!-- Interactive Governance Workspace Tabs -->
    <section class="panel">
        <div class="tabs-bar">
            <button type="button" class="tab-btn active" data-tab="outbox">📬 صندوق الصادر (Outbox)</button>
            <button type="button" class="tab-btn" data-tab="audit">🛡️ سجل التدقيق الحوكمي (Audit)</button>
            <button type="button" class="tab-btn" data-tab="errors">⚠️ سجل الأعطال والتنبيهات (<span id="err-count-tab">0</span>)</button>
            <button type="button" class="tab-btn" data-tab="welcome">👋 الترحيب الملكي (عميل / مورد)</button>
            <button type="button" class="tab-btn" data-tab="contract">📜 ميثاق الحوكمة (v2026.2)</button>
        </div>

        <!-- TAB 1: Outbox -->
        <div class="tab-body active" id="tab-outbox">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>التصنيف</th>
                            <th>المستلم</th>
                            <th>ملخص الرسالة</th>
                            <th>الحالة</th>
                            <th>المحاولات</th>
                            <th>القناة</th>
                            <th>آخر خطأ</th>
                            <th>الوقت</th>
                            <th>إجراء</th>
                        </tr>
                    </thead>
                    <tbody id="outbox-tbody">
                        <tr><td colspan="10" class="empty-box">جاري تحميل صندوق الصادر...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: Audit Trail -->
        <div class="tab-body" id="tab-audit">
            <div class="filter-row" id="audit-role-filters">
                <span style="font-size:0.78rem;color:#94a3b8;font-weight:800;">تصفية حسب الدور:</span>
                <button type="button" class="chip active" data-role="">الكل</button>
                <button type="button" class="chip" data-role="owner">👑 صاحب الحساب</button>
                <button type="button" class="chip" data-role="delegate">🧑‍💼 مندوب</button>
                <button type="button" class="chip" data-role="pin_guest">🔐 دخول برقم سري</button>
                <button type="button" class="chip" data-role="outbound_company">📤 صادر المؤسسة</button>
                <button type="button" class="chip" data-role="admin">🏛️ الإدارة</button>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>الحدث</th>
                            <th>الدور</th>
                            <th>الطرف</th>
                            <th>رقم الهاتف</th>
                            <th>الاتجاه</th>
                            <th>المبلغ</th>
                            <th>القناة</th>
                            <th>الحالة</th>
                            <th>الوقت</th>
                        </tr>
                    </thead>
                    <tbody id="audit-tbody">
                        <tr><td colspan="9" class="empty-box">جاري تحميل سجل التدقيق الحوكمي...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 3: Errors -->
        <div class="tab-body" id="tab-errors">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>المكوّن</th>
                            <th>الخطورة</th>
                            <th>رسالة العطل</th>
                            <th>الوقت</th>
                        </tr>
                    </thead>
                    <tbody id="errors-tbody">
                        <tr><td colspan="4" class="empty-box">جاري الفحص...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 4: Royal Welcome Dispatcher -->
        <div class="tab-body" id="tab-welcome">
            <p style="margin:0 0 12px;font-size:0.84rem;color:#cbd5e1;line-height:1.6;">
                أرسل أو أعد إرسال <b>رسالة الترحيب الملكية الرسمية</b> لأي عميل أو مورد مسجل، متضمنةً اسم المؤسسة، دليل الأوامر المسموحة فقط حسب صلاحياته، رابط بوابة الإشعارات، ورمزه السري المركّب (6 أرقام حصرياً لصاحب الحساب).
            </p>
            <form id="royal-welcome-form">
                <div class="welcome-grid">
                    <div class="field">
                        <label>نوع الحساب</label>
                        <select id="rw-entity-type">
                            <option value="customer">👤 عميل</option>
                            <option value="supplier">🏭 مورد</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>اسم العميل / المورد</label>
                        <input type="text" id="rw-name" placeholder="مثال: شركة النيل للتجارة" required>
                    </div>
                    <div class="field">
                        <label>رقم الواتساب المسجل</label>
                        <input type="text" id="rw-phone" placeholder="249912345678" style="direction:ltr;" required>
                    </div>
                    <div class="field">
                        <label>الرقم السري (3 أرقام لصاحب الحساب)</label>
                        <input type="text" id="rw-pin" maxlength="3" placeholder="مثال: 417" style="direction:ltr;">
                    </div>
                    <div class="field">
                        <label>صلاحية كشف الحساب والرصيد</label>
                        <select id="rw-stmt-mode">
                            <option value="detailed">📊 رصيد + كشف حساب مفصل (ر / ك / ي / س)</option>
                            <option value="balance_only">💰 رصيد فقط (ر)</option>
                            <option value="disabled">🚫 معطل</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>صلاحية إرسال الإشعارات البنكية</label>
                        <select id="rw-rcpt-mode">
                            <option value="review_first">🛡️ ترحيل بعد مراجعة الإدارة (الافتراضي الحوكمي)</option>
                            <option value="auto_post">⚡ اعتماد تلقائي</option>
                            <option value="disabled">🚫 معطل</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" id="btn-send-royal-welcome">✨ إرسال رسالة الترحيب الملكية الآن عبر الواتساب</button>
            </form>
        </div>

        <!-- TAB 5: Contract Spec -->
        <div class="tab-body" id="tab-contract">
            <div class="contract-grid" id="contract-spec-grid"></div>
        </div>
    </section>
</div>

<div id="gov-toast"></div>

<script>
(function() {
    const phpTenantId = <?= json_encode($tenantId, JSON_UNESCAPED_UNICODE) ?>;
    let activeRoleFilter = '';
    let refreshTimer = null;

    function getTenantId() {
        if (phpTenantId) return phpTenantId;
        try {
            const u = JSON.parse(localStorage.getItem('user') || '{}');
            if (u && u.tenant_id) return String(u.tenant_id);
        } catch (_) {}
        return localStorage.getItem('currentTenantId') || localStorage.getItem('erp_tenant_id') || '12';
    }

    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function showGovToast(msg, isError) {
        const el = document.getElementById('gov-toast');
        if (!el) return;
        el.textContent = msg;
        el.style.background = isError ? '#7f1d1d' : '#064e3b';
        el.style.borderColor = isError ? '#fb7185' : '#34d399';
        el.style.display = 'block';
        clearTimeout(el._t);
        el._t = setTimeout(() => { el.style.display = 'none'; }, 4500);
    }

    function statusBadge(st) {
        const s = String(st || '').toLowerCase();
        if (s === 'sent' || s === 'ok' || s === 'approved' || s === 'dispatched') return `<span class="badge ok">✅ ${esc(st)}</span>`;
        if (s === 'retry_pending' || s === 'pending' || s === 'awaiting') return `<span class="badge warn">⏳ ${esc(st)}</span>`;
        if (s === 'dead_letter' || s === 'rejected' || s === 'denied' || s === 'failed') return `<span class="badge err">❌ ${esc(st)}</span>`;
        return `<span class="badge info">${esc(st || '—')}</span>`;
    }

    function roleBadge(role) {
        const map = {
            owner: ['👑 صاحب الحساب', 'ok'],
            delegate: ['🧑‍💼 مندوب', 'info'],
            pin_guest: ['🔐 رقم سري', 'violet'],
            outbound_company: ['📤 صادر المؤسسة', 'warn'],
            admin: ['🏛️ الإدارة', 'ok']
        };
        const m = map[role] || [role || '—', ''];
        return `<span class="badge ${m[1]}">${esc(m[0])}</span>`;
    }

    async function loadGovernanceHealth() {
        const tid = getTenantId();
        let url = `api/inbound_receipts.php?action=governance_health&tenant_id=${encodeURIComponent(tid)}&_=${Date.now()}`;
        if (activeRoleFilter) url += `&actor_role=${encodeURIComponent(activeRoleFilter)}`;
        try {
            const res = await fetch(url);
            const data = await res.json();
            if (!data || !data.success) throw new Error(data?.error || 'فشل تحميل بيانات الحوكمة');
            renderDashboard(data);
        } catch (err) {
            showGovToast('⚠️ ' + (err.message || err), true);
        }
    }

    function renderDashboard(data) {
        document.getElementById('gov-clock').textContent = '⏱️ ' + (data.server_time || '');
        if (data.contract && data.contract.version) {
            document.getElementById('gov-contract-badge').textContent = '📜 Contract v' + data.contract.version;
        }

        // 1. Channels 1..4 + Mirror Card
        const chGrid = document.getElementById('gov-channels-grid');
        const channels = Array.isArray(data.channels) ? data.channels : [];
        let chHtml = channels.map(c => {
            const on = !!c.connected;
            const label = Number(c.slot) === 1 ? 'القناة الرئيسية' : ('قناة مساندة #' + c.slot);
            return `<div class="ch-card ${on ? 'online' : 'offline'}">
                <div class="ch-head">
                    <strong style="font-size:0.86rem;">📱 قناة #${esc(c.slot)} <span style="font-weight:600;color:#94a3b8;font-size:0.74rem;">(${label})</span></strong>
                    <span class="ch-dot ${on ? 'on' : 'off'}"></span>
                </div>
                <div class="ch-phone">${c.phoneNumber ? '+' + esc(c.phoneNumber) : 'غير مربوط'}</div>
                <div>${on ? '<span class="badge ok">متصل ويعمل</span>' : '<span class="badge err">' + esc(c.status || 'DISCONNECTED') + '</span>'}</div>
            </div>`;
        }).join('');
        const ms = data.mirror_stats || { received: 0, mirrored: 0 };
        chHtml += `<div class="ch-card" style="border-color:rgba(167,139,250,0.4);background:linear-gradient(160deg,rgba(76,29,149,0.22),var(--bg-1));">
            <div class="ch-head">
                <strong style="font-size:0.86rem;">🪞 انعكاس القنوات (Mirror)</strong>
                <span class="badge violet">Anti-Loop</span>
            </div>
            <div style="display:flex;gap:14px;font-size:0.86rem;font-weight:900;">
                <span>📥 مستلم: <b style="color:#7dd3fc;">${Number(ms.received || 0)}</b></span>
                <span>🔄 معكوس: <b style="color:#6ee7b7;">${Number(ms.mirrored || 0)}</b></span>
            </div>
            <div style="font-size:0.73rem;color:#cbd5e1;">مزامنة الإشعارات تلقائياً بين كافة هواتف المؤسسة</div>
        </div>`;
        chGrid.innerHTML = chHtml;

        // 2. Today KPIs
        const t = data.today_stats || {};
        const fmt = n => Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 2 });
        document.getElementById('gov-kpi-grid').innerHTML = `
            <div class="kpi-card"><span class="kpi-label">📨 إشعارات اليوم</span><span class="kpi-val">${fmt(t.total_today)}</span><span class="kpi-sub">إجمالي الوارد والصادر</span></div>
            <div class="kpi-card"><span class="kpi-label">✅ معتمد ومرحّل</span><span class="kpi-val" style="color:#34d399;">${fmt(t.verified_today)}</span><span class="kpi-sub">انخفض/أضيف للرصيد رسمياً</span></div>
            <div class="kpi-card"><span class="kpi-label">⏳ بانتظار الاعتماد</span><span class="kpi-val" style="color:#fbbf24;">${fmt(t.awaiting_today)}</span><span class="kpi-sub">معلق حتى قرار الإدارة</span></div>
            <div class="kpi-card"><span class="kpi-label">🚫 مرفوض / مكرر</span><span class="kpi-val" style="color:#fb7185;">${fmt(t.rejected_today)} / ${fmt(t.duplicate_today)}</span><span class="kpi-sub">محمي ضد التكرار</span></div>
            <div class="kpi-card"><span class="kpi-label">💵 إجمالي الوارد المعتمد</span><span class="kpi-val" style="color:#38bdf8;">${fmt(t.inbound_sum_today)}</span><span class="kpi-sub">جنيه سوداني (SDG)</span></div>
            <div class="kpi-card"><span class="kpi-label">📤 صادر المؤسسة (خصم)</span><span class="kpi-val" style="color:#c084fc;">${fmt(t.outbound_count_today)}</span><span class="kpi-sub">إجمالي: ${fmt(t.outbound_sum_today)} SDG</span></div>
        `;

        // 3. Outbox Counters + Rows
        const ob = data.outbox || {};
        document.getElementById('ob-sent').textContent = 'مرسل: ' + (ob.sent || 0);
        document.getElementById('ob-pending').textContent = 'قيد الإرسال: ' + (ob.pending || 0);
        document.getElementById('ob-retry').textContent = 'إعادة محاولة: ' + (ob.retry_pending || 0);
        document.getElementById('ob-dead').textContent = 'متعذر (Dead Letter): ' + (ob.dead_letter || 0);

        const obRows = Array.isArray(data.outbox_items) ? data.outbox_items : [];
        const obTbody = document.getElementById('outbox-tbody');
        obTbody.innerHTML = obRows.length ? obRows.map(r => `<tr>
            <td class="mono">#${esc(r.id)}</td>
            <td><span class="badge info">${esc(r.category)}</span></td>
            <td class="mono">${esc(r.recipient_phone)}</td>
            <td style="max-width:280px;white-space:normal;line-height:1.45;">${esc(r.message_preview)}</td>
            <td>${statusBadge(r.status)}</td>
            <td class="mono">${esc(r.attempts)}/${esc(r.max_attempts)}</td>
            <td>قناة ${esc(r.used_slot || r.preferred_slot || 1)}</td>
            <td style="color:#fda4af;max-width:160px;font-size:0.74rem;">${esc(r.last_error || '—')}</td>
            <td class="mono" style="font-size:0.74rem;color:#94a3b8;">${esc(r.sent_at || r.created_at || '')}</td>
            <td><button type="button" class="btn btn-sm" onclick="window.__govRetryOutbox(${Number(r.id)})">🔄 إعادة إرسال</button></td>
        </tr>`).join('') : '<tr><td colspan="10" class="empty-box">لا توجد رسائل مسجلة في صندوق الصادر بعد.</td></tr>';

        // 4. Audit Trail
        const aud = Array.isArray(data.recent_audit) ? data.recent_audit : [];
        const audTbody = document.getElementById('audit-tbody');
        audTbody.innerHTML = aud.length ? aud.map(a => `<tr>
            <td><strong>${esc(a.event_type)}</strong></td>
            <td>${roleBadge(a.actor_role)}</td>
            <td>${esc(a.entity_name || '—')} <span style="font-size:0.72rem;color:#94a3b8;">${a.entity_type ? '(' + esc(a.entity_type) + ')' : ''}</span></td>
            <td class="mono">${esc(a.actor_phone || '—')}</td>
            <td>${a.direction === 'outbound' ? '<span class="badge warn">📤 صادر</span>' : (a.direction ? '<span class="badge ok">📥 وارد</span>' : '—')}</td>
            <td class="mono">${a.amount ? fmt(a.amount) : '—'}</td>
            <td>${a.wa_slot ? ('قناة ' + esc(a.wa_slot)) : '—'}</td>
            <td>${statusBadge(a.status)}</td>
            <td class="mono" style="font-size:0.74rem;color:#94a3b8;">${esc(a.created_at || '')}</td>
        </tr>`).join('') : '<tr><td colspan="9" class="empty-box">لا توجد أحداث تدقيق مطابقة لهذا الفلتر.</td></tr>';

        // 5. Errors
        const errs = Array.isArray(data.recent_errors) ? data.recent_errors : [];
        document.getElementById('err-count-tab').textContent = String(errs.length);
        const errTbody = document.getElementById('errors-tbody');
        errTbody.innerHTML = errs.length ? errs.map(e => `<tr>
            <td><span class="badge err">${esc(e.component)}</span></td>
            <td><span class="badge warn">${esc(e.severity)}</span></td>
            <td style="white-space:normal;line-height:1.45;">${esc(e.error_message)}</td>
            <td class="mono" style="font-size:0.74rem;color:#94a3b8;">${esc(e.created_at || '')}</td>
        </tr>`).join('') : '<tr><td colspan="4" class="empty-box" style="color:#6ee7b7;">✅ صفر أعطال مسجلة — المنظومة تعمل بكفاءة 100%</td></tr>';

        // 6. Contract Spec
        const spec = data.contract || {};
        const labels = {
            version: 'إصدار ميثاق الحوكمة',
            default_approval_mode: 'سياسة الترحيل الافتراضية',
            composite_pin_rule: 'معادلة الرقم السري المركّب',
            delegate_pin_access: 'صلاحية المناديب للرقم السري',
            cqrs_read_only_statements: 'حماية CQRS لكشف الحساب والرصيد',
            outbox_max_attempts: 'الحد الأقصى لمحاولات الإرسال التلقائي',
            directions: 'اتجاهات القيود المزدوجة المدعومة',
            statement_modes: 'مستويات صلاحيات الاستعلام'
        };
        document.getElementById('contract-spec-grid').innerHTML = Object.keys(labels).map(k => {
            const val = Array.isArray(spec[k]) ? spec[k].join(' / ') : (typeof spec[k] === 'boolean' ? (spec[k] ? 'مفعل ✅' : 'معطل') : (spec[k] ?? '—'));
            return `<div class="contract-item"><span class="k">${esc(labels[k])}</span><span class="v mono">${esc(val)}</span></div>`;
        }).join('');
    }

    window.__govRetryOutbox = async function(id) {
        const tid = getTenantId();
        try {
            const res = await fetch(`api/inbound_receipts.php?action=retry_outbox_item&tenant_id=${encodeURIComponent(tid)}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: Number(id) })
            });
            const data = await res.json();
            if (!data || !data.success) throw new Error(data?.error || 'تعذر إعادة الإرسال');
            showGovToast(`⚡ تمت محاولة إعادة الإرسال #${id} — مرسل: ${data.sent || 0} | فشل: ${data.failed || 0}`);
            loadGovernanceHealth();
        } catch (err) {
            showGovToast('⚠️ ' + (err.message || err), true);
        }
    };

    document.getElementById('btn-drain-outbox').addEventListener('click', async function() {
        const btn = this;
        btn.disabled = true;
        try {
            const tid = getTenantId();
            const res = await fetch(`api/inbound_receipts.php?action=process_wa_outbox&tenant_id=${encodeURIComponent(tid)}`, { method: 'POST' });
            const data = await res.json();
            if (!data || !data.success) throw new Error(data?.error || 'فشل تصريف صندوق الصادر');
            showGovToast(`⚡ تم تصريف صندوق الصادر — تمت معالجة: ${data.processed || 0} | مرسل: ${data.sent || 0} | فشل: ${data.failed || 0}`);
            loadGovernanceHealth();
        } catch (err) {
            showGovToast('⚠️ ' + (err.message || err), true);
        } finally {
            btn.disabled = false;
        }
    });

    document.getElementById('btn-gov-refresh').addEventListener('click', loadGovernanceHealth);

    // Tab switching
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.tab-body').forEach(p => p.classList.remove('active'));
            btn.classList.add('active');
            const target = document.getElementById('tab-' + btn.dataset.tab);
            if (target) target.classList.add('active');
        });
    });

    // Audit role filters
    document.querySelectorAll('#audit-role-filters .chip').forEach(ch => {
        ch.addEventListener('click', () => {
            document.querySelectorAll('#audit-role-filters .chip').forEach(c => c.classList.remove('active'));
            ch.classList.add('active');
            activeRoleFilter = ch.dataset.role || '';
            loadGovernanceHealth();
        });
    });

    // Royal Welcome manual sender
    document.getElementById('royal-welcome-form').addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const btn = document.getElementById('btn-send-royal-welcome');
        btn.disabled = true;
        try {
            const tid = getTenantId();
            const payload = {
                entity_type: document.getElementById('rw-entity-type').value,
                name: document.getElementById('rw-name').value.trim(),
                phone: document.getElementById('rw-phone').value.trim(),
                statement_pin: document.getElementById('rw-pin').value.trim(),
                statement_access_mode: document.getElementById('rw-stmt-mode').value,
                receipt_approval_mode: document.getElementById('rw-rcpt-mode').value,
                force_resend: true
            };
            const res = await fetch(`api/inbound_receipts.php?action=send_entity_welcome&tenant_id=${encodeURIComponent(tid)}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (!data || !data.success) throw new Error(data?.error || 'تعذر إرسال الترحيب الملكي');
            showGovToast(data.message || '✨ تم إرسال رسالة الترحيب الملكية بنجاح');
            loadGovernanceHealth();
        } catch (err) {
            showGovToast('⚠️ ' + (err.message || err), true);
        } finally {
            btn.disabled = false;
        }
    });

    function syncAutoRefresh() {
        clearInterval(refreshTimer);
        if (document.getElementById('gov-auto-refresh').checked) {
            refreshTimer = setInterval(loadGovernanceHealth, 15000);
        }
    }
    document.getElementById('gov-auto-refresh').addEventListener('change', syncAutoRefresh);

    loadGovernanceHealth();
    syncAutoRefresh();
})();
</script>
</body>
</html>
