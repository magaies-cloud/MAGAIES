<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }
 $page_title = 'تحويل بين البنوك'; ?>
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
    <title>تحويل بين البنوك | السيطرة ERP</title>
    <link rel="stylesheet" href="css/design-system.css">
    <link rel="stylesheet" href="css/theme.css">
    <link rel="stylesheet" href="css/components.css?v=20260723_v14">
    <style>
        .transfer-container { width: 95%; max-width: 1600px; margin: 30px auto; background: rgba(18,15,25,0.65); /* gpu-opt */ border-radius: 20px; border: 1px solid rgba(168,85,247,0.2); padding: 20px 30px; box-shadow: 0 15px 40px rgba(0,0,0,0.5); }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 25px; margin-bottom: 25px; }
        .t-label { display: block; margin-bottom: 8px; color: #a855f7; font-weight: 700; font-size: 0.9rem; }
        .t-input, .t-select { width: 100%; padding: 12px 15px; background: rgba(0,0,0,0.3); border: 1px solid rgba(168,85,247,0.3); border-radius: 12px; color: #fff; font-family: inherit; font-size: 1rem; transition: 0.3s; box-sizing: border-box; }
        .t-input:focus, .t-select:focus { border-color: #a855f7; box-shadow: 0 0 0 3px rgba(168,85,247,0.1); outline: none; }
        .t-amount { font-size: 1.5rem; font-weight: 900; color: #34d399; text-align: center; }
        .btn-confirm { background: linear-gradient(135deg, #a855f7, #7e22ce); border: none; color: white; padding: 15px 30px; font-size: 1.1rem; font-weight: 800; border-radius: 12px; cursor: pointer; transition: 0.3s; width: 100%; font-family: inherit; box-shadow: 0 5px 15px rgba(168,85,247,0.4); }
        .btn-confirm:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(168,85,247,0.6); }
    
        .custom-dropdown-list {
            display: none; background: #1e293b; border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; max-height: 200px; overflow-y: auto; box-shadow: 0 10px 30px rgba(0,0,0,0.5); z-index: 1000;
        }
        .custom-dropdown-list.show { display: block; }
        .custom-dropdown-list .item {
            padding: 10px 15px; color: #fff; cursor: pointer; border-bottom: 1px solid rgba(255,255,255,0.05); transition: 0.2s;
        }
        .custom-dropdown-list .item:hover { background: rgba(56, 189, 248, 0.2); }
        .custom-dropdown-list .item .bal { font-size: 0.8rem; color: #94a3b8; display: block; margin-top: 3px; font-family: monospace; }
        
        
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
\n</style>

    <style id="global-zero-lag-css">.ambient-bg,.ambient-bg .orb,.preset-ribbon-btn::after,.preset-btn::after,.btn-action-hero::after,.btn-run::after,.action-tab.active::before,.sticky-footer::before{display:none!important;content:none!important}*,*::before,*::after{backdrop-filter:none!important;-webkit-backdrop-filter:none!important;animation:none!important}button,a,input,select,[role="button"]{touch-action:manipulation;-webkit-tap-highlight-color:transparent}button,.btn,.modern-btn,.preset-ribbon-btn,.preset-btn,.btn-action-hero,.btn-run,.action-tab,.fin-card,.pos-grid tbody tr{transition:background-color .08s ease,border-color .08s ease,opacity .08s ease!important}button:hover,.btn:hover,.modern-btn:hover,.preset-ribbon-btn:hover,.preset-btn:hover,.btn-action-hero:hover,.del-btn:hover,.modal-close:hover{transform:none!important}</style>
    <link id="magaies-ophthalmic-ergo-css" rel="stylesheet" href="css/ophthalmic-ergonomics-2027.css?v=2027_gold_v3">
</head>
<body style="background:var(--bg-color); color:var(--text-main); font-family:'Tajawal', sans-serif;">

    <!-- Ambient Animated Background -->
    <div class="ambient-bg">
        <div class="orb orb-1" style="background:radial-gradient(circle, rgba(168,85,247,0.2) 0%, transparent 70%);"></div>
        <div class="orb orb-2" style="background:radial-gradient(circle, rgba(56,189,248,0.2) 0%, transparent 70%);"></div>
    </div>

    <div class="transfer-container">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:30px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 20px;">
            <div style="display:flex; align-items:center; gap:15px;">
                <div style="width:50px; height:50px; border-radius:15px; background:linear-gradient(135deg,#a855f7,#7e22ce); display:flex; align-items:center; justify-content:center; font-size:1.5rem; box-shadow: 0 5px 15px rgba(168,85,247,0.4);">🏦</div>
                <div>
                    <h2 style="margin:0; font-weight:900; color:#fff; font-size:1.5rem;">تحويل بين البنوك</h2>
                    <span style="color:var(--text-dim); font-size:0.85rem;">نقل الأموال بين الحسابات البنكية</span>
                </div>
            </div>
            <button onclick="if(window.magaiesGoBackStepLIFO){window.magaiesGoBackStepLIFO('vouchers-hub.php');}else{window.location.href='vouchers-hub.php';}" style="background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); color:#fff; padding:10px 20px; border-radius:10px; cursor:pointer; font-family:inherit; font-weight:700; transition:0.3s;">⬅ رجوع</button>
        </div>

        <div class="form-grid">
            <div class="full-width">
                <label class="t-label">المبلغ المحول</label>
                <input type="text" inputmode="decimal" class="t-input t-amount" placeholder="0.00" id="t-amount">
            </div>

            <div>
                <label class="t-label">من البنك (المحول منه)</label>
                
                <input type="hidden" id="t-from">
                <div style="position:relative; z-index:100;">
                    <input type="text" class="t-input" id="t-from-search" placeholder="ابحث عن البنك المحول منه..." onfocus="showDropdown('from')" onblur="hideDropdownDelayed('from')" oninput="filterDropdown('from')" autocomplete="off">
                    <div class="custom-dropdown-list" id="from-dropdown-list" style="position:absolute; top:100%; left:0; right:0; margin-top:5px;"></div>
                </div>

            </div>
            <div>
                <label class="t-label">إلى البنك (المحول إليه)</label>
                
                <input type="hidden" id="t-to">
                <div style="position:relative; z-index:90;">
                    <input type="text" class="t-input" id="t-to-search" placeholder="ابحث عن البنك المحول إليه..." onfocus="showDropdown('to')" onblur="hideDropdownDelayed('to')" oninput="filterDropdown('to')" autocomplete="off">
                    <div class="custom-dropdown-list" id="to-dropdown-list" style="position:absolute; top:100%; left:0; right:0; margin-top:5px;"></div>
                </div>

            </div>

            <div>
                <label class="t-label">رقم العملية / الشيك / التحويلة</label>
                <input type="text" class="t-input" placeholder="مثال: TRX-982374" id="t-ref">
            </div>
            <div>
                <label class="t-label">تاريخ التحويل</label>
                <input type="date" class="t-input" id="t-date">
            </div>

            <div class="full-width">
                <label class="t-label">البيان / الملاحظات</label>
                <input type="text" class="t-input" placeholder="سبب التحويل..." id="t-notes">
            </div>
        </div>

        <button class="btn-confirm" onclick="confirmTransfer()">تأكيد عملية التحويل البنكي</button>
    </div>

    <script>

    let ACCOUNTS = [];
    document.addEventListener('DOMContentLoaded', () => {
        try {
            const data = JSON.parse(localStorage.getItem('erp_banks_v1')) || [];
            ACCOUNTS = data.filter(x => !x.deleted).map(x => ({
                id: x.id,
                name: x.name || x.safeName || x.bankName,
                balance: parseFloat(x.currentBalance || 0)
            }));
        } catch(e) {}
    });

    function renderDropdown(type, filter = '') {
        const list = document.getElementById(type + '-dropdown-list');
        const term = window.normalizeArabic ? window.normalizeArabic(filter) : filter.toLowerCase();
        
        let html = '';
        ACCOUNTS.forEach(a => {
            const nName = window.normalizeArabic ? window.normalizeArabic(a.name) : a.name.toLowerCase();
            if(!term || nName.includes(term)) {
                html += `<div class="item" onmousedown="selectAccount('${type}', '${a.id}', '${a.name}')">
                    ${a.name}
                    <span class="bal">الرصيد: ${a.balance.toLocaleString()}</span>
                </div>`;
            }
        });
        
        if(!html) html = '<div style="padding:10px; color:#94a3b8; text-align:center;">لا يوجد تطابق</div>';
        list.innerHTML = html;
    }

    function showDropdown(type) {
        const inp = document.getElementById('t-' + type + '-search') || document.getElementById(type + '-search');
        renderDropdown(type, inp ? inp.value : '');
        document.getElementById(type + '-dropdown-list').classList.add('show');
    }

    function hideDropdownDelayed(type) {
        setTimeout(() => {
            document.getElementById(type + '-dropdown-list').classList.remove('show');
        }, 200);
    }

    function filterDropdown(type) {
        const inp = document.getElementById('t-' + type + '-search') || document.getElementById(type + '-search');
        renderDropdown(type, inp ? inp.value : '');
    }

    window.selectAccount = function(type, id, name) {
        document.getElementById('t-' + type).value = id;
        document.getElementById('t-' + type + '-search').value = name;
        document.getElementById(type + '-dropdown-list').classList.remove('show');
    }

        document.getElementById('t-date').valueAsDate = new Date();
        function confirmTransfer() {
            const fromId = document.getElementById('t-from').value;
            const toId = document.getElementById('t-to').value;
            const amt = parseFloat(document.getElementById('t-amount').value);
            const ref = document.getElementById('t-ref').value;
            const date = document.getElementById('t-date').value;
            const notes = document.getElementById('t-notes').value;

            if (!fromId) return alert('الرجاء اختيار البنك المحول منه');
            if (!toId) return alert('الرجاء اختيار البنك المحول إليه');
            if (fromId === toId) return alert('لا يمكن التحويل لنفس البنك');
            if (!amt || amt <= 0 || isNaN(amt)) return alert('الرجاء إدخال مبلغ صحيح');
            if (!ref) return alert('الرجاء إدخال رقم العملية أو الشيك');

            // 1. Update bank balances in localStorage
            try {
                const banks = JSON.parse(localStorage.getItem('erp_banks_v1')) || [];
                const fromBank = banks.find(b => String(b.id) === String(fromId));
                const toBank = banks.find(b => String(b.id) === String(toId));

                if (!fromBank) return alert('خطأ: البنك المحول منه غير موجود');
                if (!toBank) return alert('خطأ: البنك المحول إليه غير موجود');

                const fromBal = parseFloat(fromBank.currentBalance || 0);
                if (fromBal < amt) {
                    if (!confirm(`⚠️ تحذير: رصيد البنك (${fromBal.toLocaleString()}) أقل من مبلغ التحويل (${amt.toLocaleString()}). هل تريد المتابعة؟`)) return;
                }

                // Debit from source, Credit to destination
                fromBank.currentBalance = fromBal - amt;
                toBank.currentBalance = parseFloat(toBank.currentBalance || 0) + amt;

                localStorage.setItem('erp_banks_v1', JSON.stringify(banks));

                // 2. Create transfer record for audit trail
                const transfers = JSON.parse(localStorage.getItem('erp_bank_transfers_v1')) || [];
                transfers.push({
                    id: 'bt-' + Date.now(),
                    fromAccount: 'bank-' + fromId,
                    toAccount: 'bank-' + toId,
                    fromName: fromBank.name || fromBank.bankName,
                    toName: toBank.name || toBank.bankName,
                    amountLocal: amt,
                    date: date,
                    time: new Date().toLocaleTimeString('en-GB', {hour:'2-digit', minute:'2-digit'}),
                    reference: ref,
                    notes: notes,
                    type: 'BANK_TRANSFER',
                    createdAt: new Date().toISOString()
                });
                localStorage.setItem('erp_bank_transfers_v1', JSON.stringify(transfers));

                // 3. Create matching single receipt entries for the ledger
                const receipts = JSON.parse(localStorage.getItem('erp_single_receipts_v1')) || [];
                let _mxBt = 0; receipts.concat(transfers || []).forEach(r => { const m = String((r && (r.voucherNo || r.id)) || '').match(/^BT-(\d{1,5})$/i); if (m) { const n = parseInt(m[1], 10); if (n > _mxBt && n < 100000) _mxBt = n; } });
                const nextBtNo = 'BT-' + (_mxBt + 1);
                const transferVoucher = {
                    id: nextBtNo,
                    voucherNo: nextBtNo,
                    fromAccount: 'bank-' + fromId,
                    toAccount: 'bank-' + toId,
                    fromAccountName: fromBank.name || fromBank.bankName,
                    toAccountName: toBank.name || toBank.bankName,
                    amountLocal: amt,
                    amount: amt,
                    currency: 'SDG',
                    date: date,
                    time: new Date().toLocaleTimeString('en-GB', {hour:'2-digit', minute:'2-digit'}),
                    description: 'تحويل بنكي: ' + (fromBank.name || fromBank.bankName) + ' ← ' + (toBank.name || toBank.bankName) + ' | مرجع: ' + ref,
                    statement: 'تحويل بنكي: ' + (fromBank.name || fromBank.bankName) + ' ← ' + (toBank.name || toBank.bankName) + ' | مرجع: ' + ref,
                    notes: notes,
                    isPosted: (window.getPostingMode && window.getPostingMode() === 'auto'), status: (window.getPostingMode && window.getPostingMode() === 'auto') ? 'posted' : 'pending',
                    type: 'BANK_TRANSFER'
                };
                receipts.push(transferVoucher);
                localStorage.setItem('erp_single_receipts_v1', JSON.stringify(receipts));
                if (typeof window.rebuildGLFromAllTables === 'function') window.rebuildGLFromAllTables(false);

                // 4. Sync to DB (MySQL mirror + local saveToDB)
                if (window.saveToDB) {
                    window.saveToDB('banks', banks);
                    window.saveToDB('single_receipts', receipts);
                }
                fetch('api/mirror_sync.php?action=save_voucher', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(transferVoucher) }).catch(() => {});

                // 5. Update UI
                ACCOUNTS = banks.filter(x => !x.deleted).map(x => ({
                    id: x.id,
                    name: x.name || x.safeName || x.bankName,
                    balance: parseFloat(x.currentBalance || 0)
                }));

                alert('✅ تم تأكيد التحويل البنكي بنجاح!\n\nمن: ' + (fromBank.name || fromBank.bankName) + '\nإلى: ' + (toBank.name || toBank.bankName) + '\nالمبلغ: ' + amt.toLocaleString());
                window.location.href = 'vouchers-hub.php';
            } catch(e) {
                alert('❌ خطأ في عملية التحويل: ' + e.message);
                console.error('Bank Transfer Error:', e);
            }
        }
    </script>

<script>(function(){if(window.self!==window.top){try{if(window.top&&typeof window.top.toggleHeaderMediaPopover==='function'){['toggleHeaderMediaPopover','closeHeaderMediaPopover','quickHeaderPlay','setHeaderMediaVolume','quickHeaderStop','openBackgroundPopout','playPersistentMedia','playTvChannel','stopPersistentMedia','getStoredMediaState'].forEach(function(fn){window[fn]=function(){try{return window.top[fn].apply(window.top,arguments);}catch(_){}};});window.ensureGlobalBgMedia=function(c){if(c)try{c();}catch(_){}};return;}}catch(_){}}var l=0,q=[];window.ensureGlobalBgMedia=function(c){if(l&&window.__BGM_ENGINE_READY){if(c)c();return;}if(c)q.push(c);if(document.querySelector('script[data-lazy-bgm]'))return;var s=document.createElement('script');s.src='js/global_background_media.js?v=<?= @filemtime(__DIR__."/js/global_background_media.js")?:2027 ?>';s.dataset.lazyBgm='1';s.async=true;s.onload=function(){l=1;q.splice(0).forEach(function(fn){try{fn();}catch(_){}});};(document.head||document.body).appendChild(s);};['quickHeaderPlay','setHeaderMediaVolume','quickHeaderStop','openBackgroundPopout','toggleHeaderMediaDropdown','playPersistentMedia','toggleHeaderMediaPopover'].forEach(function(fn){if(typeof window[fn]!=='function'){var st=function(){var a=arguments;window.ensureGlobalBgMedia(function(){if(typeof window[fn]==='function'&&window[fn]!==st)window[fn].apply(window,a);});};window[fn]=st;}});try{var act=localStorage.getItem('erp_bg_media_playing')==='1'||localStorage.getItem('magaies_live_tv_active')==='1';if(!act){var r=localStorage.getItem('elsajana_global_media_state');if(r&&r.indexOf('"active":true')!==-1)act=true;}if(!act){var tid=localStorage.getItem('currentTenantId')||'';if(tid){var tr=localStorage.getItem('tenant_'+tid+'_elsajana_global_media_state');if(tr&&tr.indexOf('"active":true')!==-1)act=true;}}if(act)window.ensureGlobalBgMedia();}catch(_){}})();</script>
<script src="js/magaiees_back.js?v=2026_back_v2" defer></script>
<script>(function(){var l=0;window.loadMagaiesSmartGuide=function(c){if(l){if(c)c();return;}l=1;var s=document.createElement('script');s.src='js/magaies-smart-guide.js?v=<?= @filemtime(__DIR__."/js/magaies-smart-guide.js")?:2027 ?>';s.onload=function(){if(c)c();};document.body.appendChild(s);};window.addEventListener('keydown',function(e){if(e.key==='F1'){e.preventDefault();window.loadMagaiesSmartGuide();}});})();</script>
<script>(function(){var m=document.cookie.match(/(?:^|;\s*)erp_lang=(ar|en|zh)(?:;|$)/),lg=localStorage.getItem('erp_lang')||(m?m[1]:'ar')||'ar';if(lg!=='ar'){document.documentElement.setAttribute('dir','ltr');document.documentElement.setAttribute('lang',lg);var s=document.createElement('script');s.src='js/lang-6pack.js?v=2027_v6_oxford';document.head.appendChild(s);}})();</script>
</body>
</html>
