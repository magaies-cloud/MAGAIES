<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }
require_once __DIR__ . '/db_bridge.php';
getDBConnection();
$page_title = 'ميزان المراجعة'; ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<script src="js/lang.js"></script>
<script>
(function(){
    var l = localStorage.getItem('erp_lang') || 'ar';
    if(l==='en') {
        document.documentElement.setAttribute('dir','ltr');
        document.documentElement.setAttribute('lang','en');
    }
})();
</script>
<head>
    <link rel="stylesheet" href="css/local-fonts.css?v=2027">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ميزان المراجعة | السيطرة ERP</title>
    <link rel="stylesheet" href="css/design-system.css">
    <link rel="stylesheet" href="css/theme.css">
    <link rel="stylesheet" href="css/components.css?v=20260723_v14">
    <style>
        body { background: #0f172a; color: #f8fafc; font-family: 'Tajawal', sans-serif; }
        
        .report-container { max-width: 1600px; margin: 0 auto; padding: 20px 30px; }
        
        .header-panel {
            background: linear-gradient(135deg, #1e3a8a, #312e81);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 20px; padding: 25px; margin-bottom: 25px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            position: relative; overflow: hidden;
        }

        .header-panel::after {
            content: '⚖️'; position: absolute; left: -20px; top: -40px; font-size: 15rem; opacity: 0.05; pointer-events: none;
        }

        .header-title { font-size: 1.8rem; font-weight: 900; color: #fff; margin: 0; display: flex; align-items: center; gap: 10px; }
        .header-title span { background: rgba(255,255,255, 0.1); padding: 10px; border-radius: 12px; }

        .summary-cards { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 30px; }
        .s-card { background: rgba(30,41,59,0.6); border-radius: 16px; padding: 25px; border: 1px solid rgba(255,255,255,0.05); text-align: center; /* gpu-opt */ display: flex; flex-direction: column; justify-content: center; align-items: center;}
        .s-card h4 { margin: 0 0 10px 0; color: #94a3b8; font-size: 1.1rem; font-weight: 700; }
        .s-card .val { font-size: 2.2rem; font-weight: 900; font-family: 'Outfit'; }
        
        .val-debit { color: #38bdf8; text-shadow: 0 0 15px rgba(56,189,248,0.4); }
        .val-credit { color: #ec4899; text-shadow: 0 0 15px rgba(236,72,153,0.4); }

        .data-panel {
            background: rgba(18, 15, 25, 0.65); border: 1px solid rgba(255,255,255,0.08);
            border-radius: 20px; padding: 25px; /* gpu-opt */
        }

        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: rgba(0,0,0,0.3); color: #cbd5e1; padding: 15px; text-align: center; font-weight: 800; border-bottom: 2px solid rgba(255,255,255,0.1); font-size: 1.1rem; }
        td { padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.03); color: #fff; font-weight: 600; font-family: 'Outfit', 'Tajawal'; text-align: center; font-size: 1.05rem; }
        tr:hover td { background: rgba(255,255,255,0.05); }

        .th-group { background: rgba(255,255,255,0.02); }
        
        .row-total { background: rgba(30,41,59,0.8) !important; border-top: 2px solid #8b5cf6; }
        .row-total td { font-size: 1.2rem; font-weight: 900; color: #c084fc; }

        .btn-action { background: #3b82f6; color: white; border: none; padding: 8px 15px; border-radius: 8px; cursor: pointer; font-family: 'Tajawal'; font-weight: bold; transition: 0.2s; text-decoration: none; display: inline-block; }
        .btn-action:hover { background: #2563eb; transform: translateY(-2px); }

        .balance-status {
            margin-top: 20px; padding: 15px; border-radius: 12px; text-align: center; font-weight: 900; font-size: 1.2rem; display: none;
        }
        .status-balanced { background: rgba(16, 185, 129, 0.2); border: 1px solid #10b981; color: #34d399; display: block; }
        .status-unbalanced { background: rgba(239, 68, 68, 0.2); border: 1px solid #ef4444; color: #f87171; display: block; }

    
        
        /* Universal Light Theme Overrides for Internal Screens */
        :root.light-theme body,
        :root.light-theme .ambient-bg {
            background: #f8fafc !important;
        }
        :root.light-theme .glass-panel,
        :root.light-theme .neo-card,
        :root.light-theme .summary-card,
        :root.light-theme .filter-panel,
        :root.light-theme .chart-card,
        :root.light-theme .kpi-card,
        :root.light-theme .premium-header,
        :root.light-theme .top-header,
        :root.light-theme .header-area {
            background: #ffffff !important;
            border-color: rgba(0, 0, 0, 0.08) !important;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05) !important;
            color: #0f172a !important;
        }
        :root.light-theme .glass-panel *,
        :root.light-theme .neo-card *,
        :root.light-theme .summary-card * {
            text-shadow: none !important;
        }
        :root.light-theme table.pro-table th,
        :root.light-theme .pos-grid thead th,
        :root.light-theme .ledger-table th,
        :root.light-theme .report-table th {
            background: #f1f5f9 !important;
            color: #0f172a !important;
            border-bottom: 2px solid #cbd5e1 !important;
        }
        :root.light-theme table.pro-table td,
        :root.light-theme .pos-grid tbody td,
        :root.light-theme .ledger-table td,
        :root.light-theme .report-table td {
            color: #1e293b !important;
            border-bottom: 1px solid rgba(0,0,0,0.08) !important;
        }
        :root.light-theme table.pro-table tbody tr:hover td,
        :root.light-theme .pos-grid tbody tr:hover td,
        :root.light-theme .ledger-table tbody tr:hover td,
        :root.light-theme .report-table tbody tr:hover td {
            background: rgba(0,0,0,0.02) !important;
        }
        :root.light-theme .h-label,
        :root.light-theme .form-label,
        :root.light-theme .tot-lbl,
        :root.light-theme .lbl,
        :root.light-theme label,
        :root.light-theme .table-header {
            color: #334155 !important;
        }
        :root.light-theme .tot-val,
        :root.light-theme .val {
            color: #0f172a !important;
        }
        :root.light-theme .h-form-group,
        :root.light-theme .control-panel {
            background: transparent !important;
            border-color: rgba(0,0,0,0.08) !important;
        }
        :root.light-theme .modern-btn {
            color: #1e293b !important;
        }
        :root.light-theme .modern-btn:hover {
            color: #0f172a !important;
        }
        /* Neon text colors correction for light theme */
        :root.light-theme .text-emerald-400, :root.light-theme span[style*="color: #34d399"], :root.light-theme span[style*="color:#34d399"] { color: #059669 !important; }
        :root.light-theme .text-rose-400, :root.light-theme span[style*="color: #f87171"], :root.light-theme span[style*="color:#f87171"] { color: #e11d48 !important; }
        :root.light-theme .text-sky-400, :root.light-theme span[style*="color: #38bdf8"], :root.light-theme span[style*="color:#38bdf8"] { color: #0284c7 !important; }
        :root.light-theme .text-purple-400, :root.light-theme span[style*="color: #c084fc"], :root.light-theme span[style*="color:#c084fc"] { color: #7c3aed !important; }
        :root.light-theme .text-amber-400, :root.light-theme span[style*="color: #fbbf24"], :root.light-theme span[style*="color:#fbbf24"] { color: #b45309 !important; }
    </style>
    <style id="global-zero-lag-css">.ambient-bg,.ambient-bg .orb,.preset-ribbon-btn::after,.preset-btn::after,.btn-action-hero::after,.btn-run::after,.action-tab.active::before,.sticky-footer::before{display:none!important;content:none!important}*,*::before,*::after{backdrop-filter:none!important;-webkit-backdrop-filter:none!important;animation:none!important}button,a,input,select,[role="button"]{touch-action:manipulation;-webkit-tap-highlight-color:transparent}button,.btn,.modern-btn,.preset-ribbon-btn,.preset-btn,.btn-action-hero,.btn-run,.action-tab,.fin-card,.pos-grid tbody tr{transition:background-color .08s ease,border-color .08s ease,opacity .08s ease!important}button:hover,.btn:hover,.modern-btn:hover,.preset-ribbon-btn:hover,.preset-btn:hover,.btn-action-hero:hover,.del-btn:hover,.modal-close:hover{transform:none!important}</style>
    <link id="magaies-ophthalmic-ergo-css" rel="stylesheet" href="css/ophthalmic-ergonomics-2027.css?v=2027_gold_v3">
</head>
<body>

    <!-- Ambient Animated Background -->
    <div class="ambient-bg">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
    </div>


    <div class="report-container">
        
        <div style="margin-bottom: 20px;">
            <button onclick="history.back()" class="btn-action" style="background: rgba(255,255,255,0.1);">↩ رجوع</button>
        </div>

        <div class="premium-header">
            <h1 class="header-title"><span>⚖️</span> ميزان المراجعة (Trial Balance)</h1>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <span id="tb-reconcile-health-badge" onclick="refreshTrialBalanceFromServer(true)" title="اضغط لتحديث المطابقة الآلية من الخادم" style="display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:999px;font-weight:900;font-size:0.9rem;cursor:pointer;background:rgba(100,116,139,0.22);border:1.5px solid #64748b;color:#cbd5e1;">⏳ فحص التطابق...</span>
                <button class="btn-action" style="background:#059669;" onclick="refreshTrialBalanceFromServer(true)">🔄 ميزان الخادم</button>
                <button class="btn-action btn-print" onclick="previewReport()">👁️ معاينة</button>
                <button class="btn-action btn-print" onclick="window.print()">🖨️ طباعة</button>
                <button class="btn-action btn-print" onclick="window.openExportModal(null, {element: document.getElementById('report-table-wrap'), filename: 'trial-balance.pdf', orientation: 'landscape'})">📥 تصدير PDF</button>
            </div>
        </div>

        <div class="summary-cards">
            <div class="s-card" style="border-bottom: 4px solid #38bdf8;">
                <h4>إجمالي الأرصدة المدينة (Debit)</h4>
                <div class="val val-debit" id="kpi-debit">0.00</div>
            </div>
            <div class="s-card" style="border-bottom: 4px solid #ec4899;">
                <h4>إجمالي الأرصدة الدائنة (Credit)</h4>
                <div class="val val-credit" id="kpi-credit">0.00</div>
            </div>
        </div>

        <div id="balance-indicator" class="balance-status">
            <!-- Injected by JS -->
        </div>

        <div class="data-panel" id="report-table-wrap" style="margin-top: 30px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="margin:0; color:#fff; font-size: 1.4rem;">🧾 تفصيل الأرصدة حسب الحسابات</h3>
            </div>
            <div style="overflow-x: auto;">
                <table id="tbTable">
                    <thead>
                        <tr>
                            <th rowspan="2" style="text-align: right;">اسم الحساب (Account Name)</th>
                            <th colspan="2" class="th-group" style="color: #cbd5e1; border-bottom: 1px solid rgba(255,255,255,0.2);">الحركة (Transactions)</th>
                            <th colspan="2" class="th-group" style="color: #cbd5e1; border-bottom: 1px solid rgba(255,255,255,0.2);">الرصيد (Balance)</th>
                        </tr>
                        <tr>
                            <th style="color: #38bdf8;">مدين (Dr)</th>
                            <th style="color: #ec4899;">دائن (Cr)</th>
                            <th style="color: #38bdf8;">مدين (Dr)</th>
                            <th style="color: #ec4899;">دائن (Cr)</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <!-- Data injected via JS -->
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script defer src="js/localforage.min.js"></script>
    <script defer src="js/coa-global-bridge.js?v=<?php echo @filemtime('js/coa-global-bridge.js') ?: 1; ?>"></script>
    <script defer src="js/app.js?v=<?php echo filemtime('js/app.js'); ?>"></script>
    <script>
        document.addEventListener('DBReady', () => {
            if (!localStorage.getItem('authToken')) { window.location.href = 'login.php'; return; }
            generateTrialBalance();
            refreshTrialBalanceFromServer(false);
        });

        async function refreshTrialBalanceFromServer(replaceTable = false) {
            const badge = document.getElementById('tb-reconcile-health-badge');
            const tok = localStorage.getItem('authToken') || '';
            const hdrs = tok ? { 'Authorization': 'Bearer ' + tok } : {};
            const nc = replaceTable ? '&nocache=1' : '';
            try {
                const recRes = await fetch('api/unified_gl_api.php?action=reconcile' + nc, { headers: hdrs, credentials: 'same-origin' });
                if (recRes.ok) {
                    const rec = await recRes.json();
                    if (rec && rec.success && badge) {
                        const ok = !!rec.balanced;
                        badge.style.background = ok ? 'rgba(16,185,129,0.2)' : 'rgba(239,68,68,0.22)';
                        badge.style.borderColor = ok ? '#10b981' : '#ef4444';
                        badge.style.color = ok ? '#34d399' : '#fca5a5';
                        badge.textContent = ok ? '✅ متطابق 100%' : ('🚨 ' + (rec.badge && rec.badge.label || 'تباين مالي') + ' — ' + (rec.badge && rec.badge.sublabel || ''));
                        badge.title = ok ? 'GL ⇄ AR/AP ⇄ الخزائن ⇄ المخزون متطابق (فرق 0.00)' : (rec.variances || []).map(v => `${v.label}: فرق ${v.variance}`).join('\n');
                    }
                }
                if (replaceTable) {
                    const tbRes = await fetch('api/unified_gl_api.php?action=trial_balance' + nc, { headers: hdrs, credentials: 'same-origin' });
                    if (tbRes.ok) {
                        const tb = await tbRes.json();
                        if (tb && tb.success && Array.isArray(tb.accounts)) renderServerTrialBalance(tb);
                    }
                }
            } catch (_) {
                if (badge && badge.textContent.includes('فحص')) { badge.textContent = '📡 وضع محلي (Offline)'; }
            }
        }

        function renderServerTrialBalance(tb) {
            const tbody = document.getElementById('tableBody');
            if (!tbody) return;
            tbody.innerHTML = '';
            const fmt = (n) => Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            tb.accounts.forEach(acc => {
                const tr = document.createElement('tr');
                const tag = acc.coaCode ? `<span style="display:inline-block;margin-left:8px;padding:1px 7px;border-radius:6px;background:rgba(20,184,166,0.18);border:1px solid #14b8a6;color:#2dd4bf;font-family:Outfit,monospace;font-size:0.78rem;font-weight:900;">${acc.coaCode}</span>` : '';
                tr.innerHTML = `<td style="text-align:right;color:#e2e8f0;">${tag}${acc.name}</td><td style="color:#7dd3fc;">${acc.debitMovement > 0 ? fmt(acc.debitMovement) : '-'}</td><td style="color:#f472b6;">${acc.creditMovement > 0 ? fmt(acc.creditMovement) : '-'}</td><td style="color:#38bdf8;font-weight:800;">${acc.debitBalance > 0 ? fmt(acc.debitBalance) : '-'}</td><td style="color:#ec4899;font-weight:800;">${acc.creditBalance > 0 ? fmt(acc.creditBalance) : '-'}</td>`;
                tbody.appendChild(tr);
            });
            const t = tb.totals || {};
            const trT = document.createElement('tr');
            trT.className = 'row-total';
            trT.innerHTML = `<td style="text-align:right;">الإجمالي الموحد (خادم MySQL)</td><td>${fmt(t.debit_movement)}</td><td>${fmt(t.credit_movement)}</td><td style="color:#38bdf8;">${fmt(t.debit_balance)}</td><td style="color:#ec4899;">${fmt(t.credit_balance)}</td>`;
            tbody.appendChild(trT);
            document.getElementById('kpi-debit').innerText = fmt(t.debit_balance);
            document.getElementById('kpi-credit').innerText = fmt(t.credit_balance);
            const ind = document.getElementById('balance-indicator');
            ind.className = tb.balanced ? 'balance-status status-balanced' : 'balance-status status-unbalanced';
            ind.innerHTML = tb.balanced ? '✅ الميزان الموحد (الخادم) متطابق بشكل مثالي 100%' : `❌ يوجد فرق في الميزان الموحد: ${fmt(tb.variance)}`;
        }

        function generateTrialBalance() {
            if (typeof window.rebuildGLFromAllTables === 'function') {
                try { window.rebuildGLFromAllTables(false); } catch (e) {}
            }
            const glKey = (typeof window.getTenantKey === 'function') ? window.getTenantKey('erp_gl_v1') : 'erp_gl_v1';
            const glEntries = (JSON.parse(localStorage.getItem(glKey) || '[]') || []).filter(x => x && !x.deleted);

            const accounts = {};
            const readMaster = (k) => {
                const tk = (typeof window.getTenantKey === 'function') ? window.getTenantKey(k) : k;
                try { return (JSON.parse(localStorage.getItem(tk) || localStorage.getItem(k) || '[]') || []).filter(x => x && !x.deleted); } catch (e) { return []; }
            };
            // Canonical map so ID ('cust-12') and display name ('عميل أ') NEVER split into 2 rows
            const canonByKey = new Map();
            const labelByCanon = new Map();
            const regEntity = (list, pfx) => {
                list.forEach(item => {
                    const rawId = String(item.id || '').trim();
                    const nm = String(item.name || item.bankName || item.safeName || rawId || '').trim();
                    if (!rawId && !nm) return;
                    const canon = rawId ? (rawId.toLowerCase().startsWith(pfx) ? rawId.toLowerCase() : (pfx + rawId.toLowerCase())) : (pfx + nm.toLowerCase());
                    labelByCanon.set(canon, nm || rawId);
                    if (rawId) {
                        canonByKey.set(rawId.toLowerCase(), canon);
                        canonByKey.set(pfx + rawId.toLowerCase(), canon);
                    }
                    if (nm) canonByKey.set(nm.toLowerCase(), canon);
                });
            };
            const safesList = readMaster('erp_safes_v1');
            const banksList = readMaster('erp_banks_v1');
            const custsList = readMaster('erp_customers_v1');
            const supsList = readMaster('erp_suppliers_v1');
            const expsList = readMaster('erp_accounts_v1');
            regEntity(safesList, 'safe-');
            regEntity(banksList, 'bank-');
            regEntity(custsList, 'cust-');
            regEntity(supsList, 'supp-');
            regEntity(expsList, 'exp-');
            const builtinNames = {
                'revenue-sales': 'إيرادات المبيعات', 'revenue-additions': 'إيرادات إضافات ونقل',
                'exp-sales-discounts': 'خصم مسموح به', 'exp-cogs': 'تكلفة البضاعة المباعة',
                'act-inventory': 'مخزون البضاعة', 'exp-purchases': 'المشتريات',
                'exp-additions': 'مصاريف نقل وإضافات مشتريات', 'rev-purchase-discounts': 'خصم مكتسب',
                'exp-inventory-adjustments': 'تسويات وفروقات الجرد', 'liab-tax-payable': 'ضريبة القيمة المضافة المستحقة',
                'act-tax-receivable': 'ضريبة القيمة المضافة المدفوعة', 'cheques-receivable': 'أوراق قبض (شيكات)',
                'cheques-payable': 'أوراق دفع (شيكات)', 'eq-opening-balance': 'رأس المال والأرصدة الافتتاحية الممولة'
            };
            Object.entries(builtinNames).forEach(([k, v]) => { canonByKey.set(k, k); canonByKey.set(v.toLowerCase(), k); labelByCanon.set(k, v); });

            const addAcc = (accRaw, accDisplay, dr, cr) => {
                const k1 = String(accRaw || '').trim().toLowerCase();
                const k2 = String(accDisplay || '').trim().toLowerCase();
                const canon = canonByKey.get(k1) || canonByKey.get(k2) || k1 || k2 || 'unknown';
                const label = labelByCanon.get(canon) || String(accDisplay || accRaw || 'حساب غير معروف');
                const coaInfo = (window.MagaiesCOA && typeof window.MagaiesCOA.resolveAccount === 'function')
                    ? window.MagaiesCOA.resolveAccount(canon, label, '')
                    : { code: '9999' };
                if (!accounts[canon]) accounts[canon] = { name: label, coaCode: coaInfo.code || '9999', debit: 0, credit: 0 };
                accounts[canon].debit += Number(dr) || 0;
                accounts[canon].credit += Number(cr) || 0;
            };

            // Balanced Opening Balances from Master Entities (counter-posted to eq-opening-balance so Dr === Cr)
            let netOpeningDrMinusCr = 0;
            const addOpening = (pfx, item, dr, cr) => {
                if (dr === 0 && cr === 0) return;
                addAcc(pfx + String(item.id || item.name || ''), item.name || item.id, dr, cr);
                netOpeningDrMinusCr += (dr - cr);
            };
            safesList.forEach(s => { const op = Number(s.openingBalance ?? s.opening_balance ?? 0) || 0; if (op !== 0) addOpening('safe-', s, op > 0 ? op : 0, op < 0 ? Math.abs(op) : 0); });
            banksList.forEach(b => { const op = Number(b.openingBalance ?? b.opening_balance ?? 0) || 0; if (op !== 0) addOpening('bank-', b, op > 0 ? op : 0, op < 0 ? Math.abs(op) : 0); });
            custsList.forEach(c => {
                const dr = Number(c.openingDebit) || 0, cr = Number(c.openingCredit) || 0;
                const op = (dr > 0 || cr > 0) ? (dr - cr) : (Number(c.openingBalance ?? c.opening_balance ?? 0) || 0);
                if (op !== 0) addOpening('cust-', c, op > 0 ? op : 0, op < 0 ? Math.abs(op) : 0);
            });
            supsList.forEach(s => {
                const dr = Number(s.openingDebit) || 0, cr = Number(s.openingCredit) || 0;
                const op = (dr > 0 || cr > 0) ? (cr - dr) : (Number(s.openingBalance ?? s.opening_balance ?? 0) || 0);
                if (op !== 0) addOpening('supp-', s, op < 0 ? Math.abs(op) : 0, op > 0 ? op : 0);
            });
            // Include Opening Inventory Value of items in opening trial balance reconciliation
            const itemsList = readMaster('erp_items_v1');
            let openingInventoryVal = 0;
            itemsList.forEach(it => {
                const opVal = Number(it.openingValue ?? it.opening_value ?? 0) || 0;
                if (opVal > 0) {
                    openingInventoryVal += opVal;
                } else {
                    const opQty = Number(it.openingQty ?? it.openingStock ?? it.openingBalance ?? 0) || 0;
                    const cost = Number(it.costPrice ?? it.cost ?? it.purchasePrice ?? 0) || 0;
                    if (opQty > 0 && cost > 0) openingInventoryVal += (opQty * cost);
                }
            });
            if (openingInventoryVal > 0.005) {
                addAcc('act-inventory', builtinNames['act-inventory'], openingInventoryVal, 0);
                netOpeningDrMinusCr += openingInventoryVal;
            }
            if (Math.abs(netOpeningDrMinusCr) > 0.005) {
                addAcc('eq-opening-balance', builtinNames['eq-opening-balance'], netOpeningDrMinusCr < 0 ? Math.abs(netOpeningDrMinusCr) : 0, netOpeningDrMinusCr > 0 ? netOpeningDrMinusCr : 0);
            }

            // Aggregate GL Data (supports both debit/credit fields and legacy type/amount)
            glEntries.forEach(entry => {
                const accKey = entry.account || entry.accountName || 'حساب غير معروف';
                const accLbl = entry.accountName || entry.account || 'حساب غير معروف';
                if (entry.debit !== undefined || entry.credit !== undefined) {
                    addAcc(accKey, accLbl, entry.debit, entry.credit);
                } else if (entry.type === 'debit' || entry.type === 'in' || entry.type === 'مدين') {
                    addAcc(accKey, accLbl, entry.amount, 0);
                } else if (entry.type === 'credit' || entry.type === 'out' || entry.type === 'دائن') {
                    addAcc(accKey, accLbl, 0, entry.amount);
                }
            });

            const tbody = document.getElementById('tableBody');
            tbody.innerHTML = '';

            let totalDebitMovement = 0;
            let totalCreditMovement = 0;
            let totalDebitBalance = 0;
            let totalCreditBalance = 0;

            const accountsArr = Object.values(accounts).sort((a,b) => String(a.coaCode||'9999').localeCompare(String(b.coaCode||'9999'), 'en', { numeric: true }) || a.name.localeCompare(b.name, 'ar'));

            accountsArr.forEach(acc => {
                totalDebitMovement += acc.debit;
                totalCreditMovement += acc.credit;

                let balDebit = 0;
                let balCredit = 0;
                
                const diff = acc.debit - acc.credit;
                if (diff > 0) {
                    balDebit = diff;
                } else if (diff < 0) {
                    balCredit = Math.abs(diff);
                }

                totalDebitBalance += balDebit;
                totalCreditBalance += balCredit;

                // Don't show accounts with absolute zero movement
                if(acc.debit === 0 && acc.credit === 0) return;

                const tr = document.createElement('tr');
                tr.setAttribute('data-rc-account-id', acc.id || '');
                tr.setAttribute('data-rc-account-name', acc.name || '');
                const coaTag = acc.coaCode ? `<span style="display:inline-block;margin-left:8px;padding:1px 7px;border-radius:6px;background:rgba(20,184,166,0.18);border:1px solid #14b8a6;color:#2dd4bf;font-family:Outfit,monospace;font-size:0.78rem;font-weight:900;">${acc.coaCode}</span>` : '';
                tr.innerHTML = `
                    <td style="text-align: right; color: #e2e8f0;">${coaTag}${acc.name}</td>
                    <td style="color: #7dd3fc;">${acc.debit > 0 ? acc.debit.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2}) : '-'}</td>
                    <td style="color: #f472b6;">${acc.credit > 0 ? acc.credit.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2}) : '-'}</td>
                    <td style="color: #38bdf8; font-weight: 800;">${balDebit > 0 ? balDebit.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2}) : '-'}</td>
                    <td style="color: #ec4899; font-weight: 800;">${balCredit > 0 ? balCredit.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2}) : '-'}</td>
                `;
                tbody.appendChild(tr);
            });

            if (accountsArr.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" style="padding: 30px; color: #64748b;">لا توجد حركات مسجلة في دفتر الأستاذ العام.</td></tr>';
                return;
            }

            // Render Totals Row
            const trTotal = document.createElement('tr');
            trTotal.className = 'row-total';
            trTotal.innerHTML = `
                <td style="text-align: right;">الإجمالي المتطابق</td>
                <td>${totalDebitMovement.toLocaleString(undefined, {minimumFractionDigits:2})}</td>
                <td>${totalCreditMovement.toLocaleString(undefined, {minimumFractionDigits:2})}</td>
                <td style="color: #38bdf8;">${totalDebitBalance.toLocaleString(undefined, {minimumFractionDigits:2})}</td>
                <td style="color: #ec4899;">${totalCreditBalance.toLocaleString(undefined, {minimumFractionDigits:2})}</td>
            `;
            tbody.appendChild(trTotal);

            // Update KPIs
            document.getElementById('kpi-debit').innerText = totalDebitBalance.toLocaleString(undefined, {minimumFractionDigits:2});
            document.getElementById('kpi-credit').innerText = totalCreditBalance.toLocaleString(undefined, {minimumFractionDigits:2});

            // Balance Check
            const indicator = document.getElementById('balance-indicator');
            // Allow a small floating point difference (epsilon)
            if (Math.abs(totalDebitBalance - totalCreditBalance) < 0.01) {
                indicator.className = 'balance-status status-balanced';
                indicator.innerHTML = '✅ الميزان متطابق بشكل مثالي (Balanced)';
            } else {
                indicator.className = 'balance-status status-unbalanced';
                const diff = Math.abs(totalDebitBalance - totalCreditBalance);
                indicator.innerHTML = `❌ يوجد خلل في التطابق! الفرق: ${diff.toLocaleString(undefined, {minimumFractionDigits:2})}`;
            }
        }
        window.previewReport = function() {
            const w = document.getElementById('report-table-wrap') || document.querySelector('.report-container');
            if (w) w.scrollIntoView({ behavior: 'smooth', block: 'start' });
            window.print();
        };
    </script>

<script>(function(){if(window.self!==window.top){try{if(window.top&&typeof window.top.toggleHeaderMediaPopover==='function'){['toggleHeaderMediaPopover','closeHeaderMediaPopover','quickHeaderPlay','setHeaderMediaVolume','quickHeaderStop','openBackgroundPopout','playPersistentMedia','playTvChannel','stopPersistentMedia','getStoredMediaState'].forEach(function(fn){window[fn]=function(){try{return window.top[fn].apply(window.top,arguments);}catch(_){}};});window.ensureGlobalBgMedia=function(c){if(c)try{c();}catch(_){}};return;}}catch(_){}}var l=0,q=[];window.ensureGlobalBgMedia=function(c){if(l&&window.__BGM_ENGINE_READY){if(c)c();return;}if(c)q.push(c);if(document.querySelector('script[data-lazy-bgm]'))return;var s=document.createElement('script');s.src='js/global_background_media.js?v=<?= @filemtime(__DIR__."/js/global_background_media.js")?:2027 ?>';s.dataset.lazyBgm='1';s.async=true;s.onload=function(){l=1;q.splice(0).forEach(function(fn){try{fn();}catch(_){}});};(document.head||document.body).appendChild(s);};['quickHeaderPlay','setHeaderMediaVolume','quickHeaderStop','openBackgroundPopout','toggleHeaderMediaDropdown','playPersistentMedia','toggleHeaderMediaPopover'].forEach(function(fn){if(typeof window[fn]!=='function'){var st=function(){var a=arguments;window.ensureGlobalBgMedia(function(){if(typeof window[fn]==='function'&&window[fn]!==st)window[fn].apply(window,a);});};window[fn]=st;}});try{var act=localStorage.getItem('erp_bg_media_playing')==='1'||localStorage.getItem('magaies_live_tv_active')==='1';if(!act){var r=localStorage.getItem('elsajana_global_media_state');if(r&&r.indexOf('"active":true')!==-1)act=true;}if(!act){var tid=localStorage.getItem('currentTenantId')||'';if(tid){var tr=localStorage.getItem('tenant_'+tid+'_elsajana_global_media_state');if(tr&&tr.indexOf('"active":true')!==-1)act=true;}}if(act)window.ensureGlobalBgMedia();}catch(_){}})();</script>
<script src="js/magaiees_back.js?v=2026_back_v2" defer></script>
<script>(function(){var l=0;window.loadMagaiesSmartGuide=function(c){if(l){if(c)c();return;}l=1;var s=document.createElement('script');s.src='js/magaies-smart-guide.js?v=<?= @filemtime(__DIR__."/js/magaies-smart-guide.js")?:2027 ?>';s.onload=function(){if(c)c();};document.body.appendChild(s);};window.addEventListener('keydown',function(e){if(e.key==='F1'){e.preventDefault();window.loadMagaiesSmartGuide();}});})();</script>
<script>(function(){var m=document.cookie.match(/(?:^|;\s*)erp_lang=(ar|en|zh)(?:;|$)/),lg=localStorage.getItem('erp_lang')||(m?m[1]:'ar')||'ar';if(lg!=='ar'){document.documentElement.setAttribute('dir','ltr');document.documentElement.setAttribute('lang',lg);var s=document.createElement('script');s.src='js/lang-6pack.js?v=2027_v6_oxford';document.head.appendChild(s);}})();</script>
</body>
</html>
