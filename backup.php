<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }
 $page_title = 'النسخ الاحتياطي'; ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <link rel="stylesheet" href="css/local-fonts.css?v=2027">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>النسخ الاحتياطي | السيطرة ERP</title>
    <link rel="stylesheet" href="css/design-system.css">
    <link rel="stylesheet" href="css/theme.css">
    <link rel="stylesheet" href="css/components.css?v=20260723_v14">
    <style>
        body { background: #0f172a; color: #f8fafc; font-family: 'Tajawal', sans-serif; }
        
        .backup-container { max-width: 900px; margin: 50px auto; padding: 20px; }
        
        .header-panel {
            background: linear-gradient(135deg, rgba(56, 189, 248, 0.8), rgba(2, 132, 199, 0.9));
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 20px; padding: 30px; margin-bottom: 30px;
            text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            position: relative; overflow: hidden;
        }

        .header-title { font-size: 2rem; font-weight: 900; color: #fff; margin: 0; }
        .header-subtitle { color: #e0f2fe; margin-top: 10px; font-size: 1.1rem; }

        .cards-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; }
        
        .action-card {
            background: rgba(30,41,59,0.6); border-radius: 20px; padding: 40px; 
            border: 1px solid rgba(255,255,255,0.05); text-align: center; 
            /* gpu-opt */ transition: transform 0.3s, opacity 0.3s, background-color 0.3s, border-color 0.3s, color 0.3s;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
        }
        .action-card:hover { transform: translateY(-5px); background: rgba(30,41,59,0.8); }

        .icon-circle {
            width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-size: 2.5rem; margin-bottom: 20px;
        }

        .export-card .icon-circle { background: rgba(16, 185, 129, 0.2); color: #34d399; box-shadow: 0 0 20px rgba(16,185,129,0.3); }
        .import-card .icon-circle { background: rgba(245, 158, 11, 0.2); color: #fbbf24; box-shadow: 0 0 20px rgba(245,158,11,0.3); }

        .btn-massive {
            padding: 15px 30px; border: none; border-radius: 12px; font-family: 'Tajawal'; font-size: 1.2rem; font-weight: 800;
            color: white; cursor: pointer; transition: 0.2s; width: 100%; margin-top: 20px;
        }
        .btn-export { background: #10b981; }
        .btn-export:hover { background: #059669; }
        .btn-import { background: #f59e0b; }
        .btn-import:hover { background: #d97706; }

        .file-input { display: none; }
        
        .warning-box {
            background: rgba(239, 68, 68, 0.1); border: 1px dashed #ef4444; border-radius: 12px; padding: 20px;
            margin-top: 30px; color: #fca5a5; display: flex; align-items: center; gap: 15px; font-weight: 600;
        }
        
        /* Universal Light Theme Overrides */
        :root.light-theme body,
        :root.light-theme .ambient-bg { background: #f8fafc !important; }
        :root.light-theme .glass-panel,
        :root.light-theme .neo-card,
        :root.light-theme .action-card {
            background: #ffffff !important;
            border-color: rgba(0, 0, 0, 0.08) !important;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05) !important;
            color: #0f172a !important;
        }
    </style>
    <style id="global-zero-lag-css">.ambient-bg,.ambient-bg .orb,.preset-ribbon-btn::after,.preset-btn::after,.btn-action-hero::after,.btn-run::after,.action-tab.active::before,.sticky-footer::before{display:none!important;content:none!important}*,*::before,*::after{backdrop-filter:none!important;-webkit-backdrop-filter:none!important;animation:none!important}button,a,input,select,[role="button"]{touch-action:manipulation;-webkit-tap-highlight-color:transparent}button,.btn,.modern-btn,.preset-ribbon-btn,.preset-btn,.btn-action-hero,.btn-run,.action-tab,.fin-card,.pos-grid tbody tr{transition:background-color .08s ease,border-color .08s ease,opacity .08s ease!important}button:hover,.btn:hover,.modern-btn:hover,.preset-ribbon-btn:hover,.preset-btn:hover,.btn-action-hero:hover,.del-btn:hover,.modal-close:hover{transform:none!important}</style>
    <link id="magaies-ophthalmic-ergo-css" rel="stylesheet" href="css/ophthalmic-ergonomics-2027.css?v=2027_gold_v3">
    <script src="js/lang.js?v=2027"></script>
</head>
<body>

    <!-- Ambient Animated Background -->
    <div class="ambient-bg">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
    </div>

    <div class="backup-container">
        
        <div style="margin-bottom: 20px;">
            <a href="settings.php" data-href="settings.php" onclick="window.location.href='settings.php'" class="btn-action" style="background: rgba(255,255,255,0.1); text-decoration:none; padding:8px 15px; border-radius:8px; color:white; cursor:pointer;">↩ العودة للإعدادات</a>
        </div>

        <div class="premium-header">
            <h1 class="header-title">🛡️ مركز الأمان والنسخ الاحتياطي</h1>
            <p class="header-subtitle">قم بحماية بيانات شركتك وحفظها في جهازك كملف آمن</p>
        </div>

        <div class="cards-grid">
            
            <!-- Export Card -->
            <div class="action-card export-card" style="border-top: 4px solid #10b981; padding: 25px;">
                <div class="icon-circle">⬇️</div>
                <h3 style="margin:0; color:#fff; font-size:1.3rem;">إنشاء نسخة احتياطية</h3>
                <p style="color:#94a3b8; font-size:0.88rem; margin:15px 0 0 0; line-height:1.6; min-height: 80px;">يقوم بسحب كافة البيانات (عملاء، فواتير، مستودعات، قيود) وتجميعها في ملف واحد محمي للتحميل.</p>
                <button class="btn-massive btn-export" onclick="exportDatabase()">تنزيل النسخة الآن</button>
            </div>

            <!-- Import Card -->
            <div class="action-card import-card" style="border-top: 4px solid #f59e0b; padding: 25px;">
                <div class="icon-circle">⬆️</div>
                <h3 style="margin:0; color:#fff; font-size:1.3rem;">استعادة نسخة محفوظة</h3>
                <p style="color:#94a3b8; font-size:0.88rem; margin:15px 0 0 0; line-height:1.6; min-height: 80px;">يقوم بمسح البيانات الحالية واستبدالها بالبيانات الموجودة في ملف النسخة الاحتياطية الذي ستختاره.</p>
                <button class="btn-massive btn-import" onclick="document.getElementById('importFile').click()">رفع ملف النسخة الاحتياطية</button>
                <input type="file" id="importFile" class="file-input" accept=".json,.bak" onchange="importDatabase(event)">
            </div>

            <!-- Cloud Export Card -->
            <div class="action-card cloud-export-card" style="border-top: 4px solid #38bdf8; padding: 25px;">
                <div class="icon-circle">☁️</div>
                <h3 style="margin:0; color:#fff; font-size:1.3rem;">حفظ نسخة سحابية</h3>
                <p style="color:#94a3b8; font-size:0.88rem; margin:15px 0 0 0; line-height:1.6; min-height: 80px;">يقوم برفع وحفظ نسخة كاملة من بياناتك الحالية بشكل آمن على خوادمنا السحابية المشفرة للوصول لها بأي وقت.</p>
                <button id="btn-cloud-export" class="btn-massive" style="background: #38bdf8; color:#0f172a;" onclick="exportCloud()">رفع النسخة للسحاب</button>
            </div>

            <!-- Cloud Import Card -->
            <div class="action-card cloud-import-card" style="border-top: 4px solid #a855f7; padding: 25px;">
                <div class="icon-circle">🔄</div>
                <h3 style="margin:0; color:#fff; font-size:1.3rem;">استعادة نسخة سحابية</h3>
                <p style="color:#94a3b8; font-size:0.88rem; margin:15px 0 0 0; line-height:1.6; min-height: 80px;">يقوم بجلب أحدث نسخة احتياطية قمت برفعها للسحاب واستعادة جميع بياناتك منها فوراً.</p>
                <button id="btn-cloud-import" class="btn-massive" style="background: #a855f7;" onclick="importCloud()">تحميل واستعادة من السحاب</button>
            </div>

            <!-- Server Encrypted Full Backup Card -->
            <div class="action-card" style="border-top: 4px solid #14b8a6; padding: 25px;">
                <div class="icon-circle" style="background:rgba(20,184,166,0.2); color:#2dd4bf;">🔐</div>
                <h3 style="margin:0; color:#fff; font-size:1.3rem;">النسخ الاحتياطي المشفر الكامل</h3>
                <p style="color:#94a3b8; font-size:0.88rem; margin:15px 0 0 0; line-height:1.6; min-height: 80px;">تصدير خادمي كامل لجداول شركتك من MySQL مشفراً بخوارزمية AES-256 + HMAC-SHA256.</p>
                <button id="btn-enc-backup" class="btn-massive" style="background: #0d9488;" onclick="serverEncryptedBackup()">🔐 تنزيل نسخة مشفرة كاملة</button>
            </div>

            <!-- Server Partial Backup Card -->
            <div class="action-card" style="border-top: 4px solid #0284c7; padding: 25px;">
                <div class="icon-circle" style="background:rgba(2,132,199,0.2); color:#38bdf8;">📦</div>
                <h3 style="margin:0; color:#fff; font-size:1.3rem;">النسخ الاحتياطي الجزئي</h3>
                <div style="display:flex; flex-wrap:wrap; justify-content:center; gap:8px; margin-top:12px; font-size:0.86rem; color:#e2e8f0;">
                    <label style="cursor:pointer;"><input type="checkbox" class="bkp-partial-sec" value="master" checked> البيانات الأساسية</label>
                    <label style="cursor:pointer;"><input type="checkbox" class="bkp-partial-sec" value="inventory" checked> المخزون</label>
                    <label style="cursor:pointer;"><input type="checkbox" class="bkp-partial-sec" value="sales" checked> المبيعات</label>
                    <label style="cursor:pointer;"><input type="checkbox" class="bkp-partial-sec" value="purchases" checked> المشتريات</label>
                    <label style="cursor:pointer;"><input type="checkbox" class="bkp-partial-sec" value="finance" checked> المالية</label>
                </div>
                <button id="btn-partial-backup" class="btn-massive" style="background: #0284c7;" onclick="serverPartialBackup()">📦 تنزيل النسخة الجزئية</button>
            </div>

            <!-- Server Safe Restore Card -->
            <div class="action-card" style="border-top: 4px solid #7c3aed; padding: 25px;">
                <div class="icon-circle" style="background:rgba(124,58,237,0.2); color:#c4b5fd;">🛡️</div>
                <h3 style="margin:0; color:#fff; font-size:1.3rem;">الاستعادة الخادمية الآمنة</h3>
                <p style="color:#94a3b8; font-size:0.88rem; margin:15px 0 0 0; line-height:1.6; min-height: 80px;">فك تشفير وتحقق سلامة ملف النسخة المشفرة واستعادتها على خادم MySQL لشركتك فقط.</p>
                <button id="btn-server-restore" class="btn-massive" style="background: #7c3aed;" onclick="document.getElementById('serverRestoreFile').click()">🛡️ رفع واستعادة خادمية</button>
                <input type="file" id="serverRestoreFile" class="file-input" accept=".menc,.json,.bak" onchange="serverRestoreBackup(event)">
            </div>

        </div>

        <div class="warning-box">
            <span style="font-size: 2rem;">⚠️</span>
            <div>
                <strong>تحذير هام جداً:</strong> يرجى القيام بعمل نسخة احتياطية (تنزيل) في نهاية كل يوم عمل. عند قيامك بعمل "استعادة" سيتم استبدال وحذف بياناتك الحالية فوراً ولن تتمكن من التراجع!
            </div>
        </div>

    </div>

    <!-- Required for DBReady and IndexedDB -->
    <script defer src="js/localforage.min.js"></script>
    <script defer src="js/app.js?v=<?php echo filemtime('js/app.js'); ?>"></script>
    <script>
        document.addEventListener('DBReady', () => {
            if (!localStorage.getItem('authToken')) { window.location.href = 'login.php'; return; }
            
            const user = JSON.parse(localStorage.getItem('user') || '{}');
            if (user.role !== 'admin' && user.securityLevel < 9) {
                alert('صلاحيات غير كافية! هذه الشاشة مخصصة لمدير النظام فقط.');
                window.location.href = 'dashboard-pro.php';
            }
        });

    async function exportDatabase() {
        try {
            const completeStore = {};

            const parseIfJSON = (val) => {
                if (typeof val === 'string') {
                    try { return JSON.parse(val); } catch(e) { return val; }
                }
                return val;
            };

            const mergeData = (key, val) => {
                const parsedVal = parseIfJSON(val);
                if (!completeStore[key]) {
                    completeStore[key] = parsedVal;
                    return;
                }
                // If both are arrays, keep the one with more records to prevent data truncation
                if (Array.isArray(completeStore[key]) && Array.isArray(parsedVal)) {
                    if (parsedVal.length > completeStore[key].length) {
                        completeStore[key] = parsedVal;
                    }
                } else if (typeof parsedVal === 'object' && parsedVal !== null && !Array.isArray(parsedVal)) {
                    if (Object.keys(parsedVal).length >= Object.keys(completeStore[key]).length) {
                        completeStore[key] = parsedVal;
                    }
                } else {
                    completeStore[key] = parsedVal;
                }
            };

            const prefix = typeof getTenantPrefix === 'function' ? getTenantPrefix() : '';
            const excludedTokens = new Set(['authToken', 'saas_token', 'mg_device_auth', 'token', 'user', 'currentTenantId']);
            const isExportableTenantKey = (k) => {
                if (!k || excludedTokens.has(k) || /(?:^|_)(?:authToken|saas_token|mg_device_auth|password|secret)$/i.test(k)) return false;
                if (prefix !== '') return k.startsWith(prefix);
                return !/^tenant_\d+_/.test(k);
            };

            // 1. Gather ONLY tenant-isolated keys from localStorage (excluding auth tokens)
            for (let i = 0; i < localStorage.length; i++) {
                const k = localStorage.key(i);
                if (isExportableTenantKey(k)) {
                    const val = localStorage.getItem(k);
                    if (val !== null) mergeData(k, val);
                }
            }

            // 2. Overlay DB_STORE memory proxy (tenant-isolated, excluding auth tokens)
            if (window.DB_STORE) {
                for (let [k, v] of Object.entries(window.DB_STORE)) {
                    if (isExportableTenantKey(k) && v !== null && v !== undefined) {
                        mergeData(k, v);
                    }
                }
            }

            // 3. Gather ONLY tenant-isolated keys from localforage (async)
            if (typeof localforage !== 'undefined') {
                try {
                    const lfKeys = await localforage.keys();
                    for (let k of lfKeys) {
                        if (isExportableTenantKey(k)) {
                            const val = await localforage.getItem(k);
                            if (val !== null) {
                                mergeData(k, val);
                            }
                        }
                    }
                } catch(e) {
                    console.error("Error reading localforage:", e);
                }
            }

            // Clean up empty data
            const cleanStore = {};
            let recordCount = 0;
            for (let [k, v] of Object.entries(completeStore)) {
                if (v && (Array.isArray(v) ? v.length > 0 : (typeof v === 'object' ? Object.keys(v).length > 0 : true))) {
                    cleanStore[k] = v;
                    if (Array.isArray(v)) recordCount += v.length;
                }
            }

            if (Object.keys(cleanStore).length === 0) {
                alert("⚠️ لا توجد بيانات مسجلة بالنظام للتصدير حالياً.");
                return;
            }

            if (!confirm(`سيتم الآن تجميع كافة بيانات النظام وتنزيلها كملف احتياطي (يحتوي على ${recordCount} سجل). هل ترغب بالاستمرار؟`)) return;

            const dateStr = new Date().toISOString().split('T')[0];
            const fileName = `MAGAIEES_ERP_Backup_${dateStr}.bak.json`;
            const backupDataStr = JSON.stringify(cleanStore, null, 2);

            const blob = new Blob([backupDataStr], { type: "application/json;charset=utf-8" });
            const url = URL.createObjectURL(blob);
            
            const a = document.createElement('a');
            a.href = url;
            a.download = fileName;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);

            if (typeof window.logSystemAction === 'function') {
                window.logSystemAction('Database Export', 'system', 'تصدير نسخة احتياطية لقاعدة البيانات بالكامل');
            }
            alert(`✅ تم تصدير النسخة الاحتياطية وتنزيلها بنجاح! (تم تصدير ${recordCount} سجل)`);
        } catch(e) {
                console.error(e);
                alert("❌ حدث خطأ أثناء تجميع وتنزيل النسخة الاحتياطية: " + e.message);
            }
        }

        function importDatabase(event) {
            const file = event.target.files[0];
            if (!file) return;

            if (!confirm("⚠️ تحذير خطير: استعادة النسخة الاحتياطية ستمسح كافة البيانات الحالية وتستبدلها ببيانات الملف المرفوع. هل أنت متأكد 100% أنك تريد الاستمرار؟")) {
                event.target.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = async function(e) {
                let loader = null;
                try {
                    const content = e.target.result;
                    const data = JSON.parse(content);
                    
                    if (typeof data !== 'object' || Array.isArray(data) || data === null) {
                        throw new Error("ملف غير صالح");
                    }

                    // Show loader
                    loader = document.createElement('div');
                    loader.id = 'import-loader';
                    loader.style.cssText = 'position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(15,23,42,0.95);  z-index:999999; display:flex; flex-direction:column; align-items:center; justify-content:center; color:white; font-family:Tajawal; text-align:center; padding:20px;';
                    loader.innerHTML = `
                        <div style="font-size:3.5rem; margin-bottom:15px; animation:spin 2s linear infinite;">🔄</div>
                        <h2 style="font-size:1.8rem; font-weight:900; margin:0 0 10px 0; color:#38bdf8;">جاري استعادة البيانات والتهيأة...</h2>
                        <p style="color:#94a3b8; font-size:1rem; margin:0;">يرجى عدم إغلاق المتصفح حتى إكتمال العملية.</p>
                    `;
                    document.body.appendChild(loader);

                    // 1. Preserve critical session tokens
                    const tenantLangKey = typeof window.getTenantKey === 'function' ? window.getTenantKey('erp_lang') : 'erp_lang';
                    const sessionKeys = ['authToken', 'saas_token', 'mg_device_auth', 'user', 'erp_lang', tenantLangKey, 'magaiees_global_theme', 'currentTenantId'];
                    const blockedImportKeys = new Set(['authToken', 'saas_token', 'mg_device_auth', 'token', 'user', 'currentTenantId']);
                    const preservedSession = {};
                    sessionKeys.forEach(k => {
                        const val = localStorage.getItem(k);
                        if (val !== null) preservedSession[k] = val;
                    });

                    // 2. Clear current localforage for THIS tenant only
                    const prefix = typeof getTenantPrefix === 'function' ? getTenantPrefix() : '';
                    try {
                        if (typeof localforage !== 'undefined') {
                            const keys = await localforage.keys();
                            for (let k of keys) {
                                if (prefix !== '' ? k.startsWith(prefix) : !/^tenant_\d+_/.test(k)) {
                                    await localforage.removeItem(k);
                                }
                            }
                        }
                    } catch(err) {}

                    // 3. Clear current localStorage keys for THIS tenant only
                    const lsKeys = [];
                    for (let i = 0; i < localStorage.length; i++) {
                        lsKeys.push(localStorage.key(i));
                    }
                    for (let k of lsKeys) {
                        if (!k || sessionKeys.includes(k)) continue;
                        if (prefix !== '' ? k.startsWith(prefix) : k.startsWith('erp_')) {
                            localStorage.removeItem(k);
                        }
                    }

                    // 4. Populate new data into localStorage, localforage, & window.DB_STORE (excluding tokens)
                    let restoredCount = 0;
                    for (let [key, val] of Object.entries(data)) {
                        if (!key || blockedImportKeys.has(key) || /(?:^|_)(?:authToken|saas_token|mg_device_auth)$/i.test(key)) continue;
                        const valStr = typeof val === 'string' ? val : JSON.stringify(val);
                        
                        try { localStorage.setItem(key, valStr); } catch(err) {}
                        try {
                            if (typeof localforage !== 'undefined') {
                                await localforage.setItem(key, valStr);
                            }
                        } catch(err) {}

                        if (window.DB_STORE) {
                            window.DB_STORE[key] = valStr;
                        }
                        restoredCount++;
                    }

                    // 5. Restore preserved session tokens
                    Object.entries(preservedSession).forEach(([k, v]) => {
                        localStorage.setItem(k, v);
                    });

                    if (typeof window.logSystemAction === 'function') {
                        window.logSystemAction('Database Import', 'system', 'استعادة نسخة احتياطية من ملف خارجي بنجاح');
                    }

                    alert(`🎉 تم استعادة البيانات بنجاح (${restoredCount} حقول/جداول)! سيتم إعادة تحميل النظام الآن.`);
                    window.location.href = 'dashboard-pro.php';
                } catch (err) {
                    console.error(err);
                    alert("❌ خطأ: ملف النسخة الاحتياطية تالف أو غير مدعوم (" + err.message + ")");
                    event.target.value = '';
                    if(loader) loader.remove();
                }
            };
            reader.readAsText(file);
        }

        async function exportCloud() {
            if (Object.keys(window.DB_STORE).length === 0) {
                alert("لا توجد بيانات للنسخ!");
                return;
            }
            if(!confirm("سيتم رفع قاعدة بياناتك وتخزينها على السحابة بشكل آمن. هل ترغب بالاستمرار؟")) return;

            const btn = document.getElementById('btn-cloud-export');
            btn.disabled = true;
            btn.innerText = 'جاري الرفع... ☁️';

            try {
                const token = localStorage.getItem('authToken');
                const prefix = typeof getTenantPrefix === 'function' ? getTenantPrefix() : '';
                const excludedTokens = new Set(['authToken', 'saas_token', 'mg_device_auth', 'token', 'user', 'currentTenantId']);
                const isolatedBackup = {};
                for (let [k, v] of Object.entries(window.DB_STORE || {})) {
                    if (!k || excludedTokens.has(k) || /(?:^|_)(?:authToken|saas_token|mg_device_auth)$/i.test(k)) continue;
                    if (prefix !== '' ? k.startsWith(prefix) : !/^tenant_\d+_/.test(k)) {
                        isolatedBackup[k] = v;
                    }
                }
                const res = await fetch('api_index.php?r=cloud-backup', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'Authorization': 'Bearer ' + token
                    },
                    body: JSON.stringify({ backup: isolatedBackup })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    window.logSystemAction('Cloud Database Export', 'system', 'تصدير نسخة احتياطية سحابية لقاعدة البيانات');
                    alert("✅ تم رفع النسخة الاحتياطية للسحاب بنجاح وحمايتها!");
                } else {
                    throw new Error(data.error || 'فشل الرفع للسيرفر');
                }
            } catch (err) {
                alert("❌ خطأ: " + err.message);
            } finally {
                btn.disabled = false;
                btn.innerText = 'رفع النسخة للسحاب';
            }
        }

        async function importCloud() {
            if(!confirm("⚠️ تحذير خطير: استعادة النسخة الاحتياطية السحابية ستمسح كافة البيانات الحالية وتستبدلها. هل أنت متأكد 100% أنك تريد الاستمرار؟")) {
                return;
            }

            const btn = document.getElementById('btn-cloud-import');
            btn.disabled = true;
            btn.innerText = 'جاري التحميل... 🔄';

            try {
                const token = localStorage.getItem('authToken');
                const res = await fetch('api_index.php?r=cloud-backup', {
                    method: 'GET',
                    headers: { 'Authorization': 'Bearer ' + token }
                });
                const data = await res.json();
                
                if (!res.ok || !data.success) {
                    throw new Error(data.error || 'فشل تحميل النسخة من السحاب');
                }
                
                if (!data.backup || Object.keys(data.backup).length === 0) {
                    throw new Error('لا توجد نسخة احتياطية سحابية محفوظة لهذه الشركة حتى الآن.');
                }

                // Show loader
                const loader = document.createElement('div');
                loader.id = 'import-loader';
                loader.style.cssText = 'position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(15,23,42,0.95);  z-index:999999; display:flex; flex-direction:column; align-items:center; justify-content:center; color:white; font-family:Tajawal; text-align:center; padding:20px;';
                loader.innerHTML = `
                    <div style="font-size:3.5rem; margin-bottom:15px; animation:spin 2s linear infinite;">🔄</div>
                    <h2 style="font-size:1.8rem; font-weight:900; margin:0 0 10px 0; color:#38bdf8;">جاري استعادة البيانات من السحاب...</h2>
                    <p style="color:#94a3b8; font-size:1rem; margin:0;">يرجى عدم إغلاق المتصفح حتى إكتمال العملية.</p>
                `;
                document.body.appendChild(loader);

                // 0. Preserve critical session tokens
                const tenantLangKey = typeof window.getTenantKey === 'function' ? window.getTenantKey('erp_lang') : 'erp_lang';
                const sessionKeys = ['authToken', 'saas_token', 'mg_device_auth', 'user', 'erp_lang', tenantLangKey, 'magaiees_global_theme', 'currentTenantId'];
                const blockedImportKeys = new Set(['authToken', 'saas_token', 'mg_device_auth', 'token', 'user', 'currentTenantId']);
                const preservedSession = {};
                sessionKeys.forEach(k => {
                    const val = localStorage.getItem(k);
                    if (val !== null) preservedSession[k] = val;
                });

                // 1. Clear Current localforage completely for this tenant
                const prefix = typeof getTenantPrefix === 'function' ? getTenantPrefix() : '';
                const keys = await localforage.keys();
                for (let k of keys) {
                    if (prefix !== '' ? k.startsWith(prefix) : !/^tenant_\d+_/.test(k)) {
                        await localforage.removeItem(k);
                    }
                }

                // 2. Populate new data (skipping auth tokens)
                for (let [key, val] of Object.entries(data.backup)) {
                    if (!key || blockedImportKeys.has(key) || /(?:^|_)(?:authToken|saas_token|mg_device_auth)$/i.test(key)) continue;
                    const valStr = typeof val === 'string' ? val : JSON.stringify(val);
                    try { localStorage.setItem(key, valStr); } catch(e) {}
                    await localforage.setItem(key, valStr);
                    if (window.DB_STORE) window.DB_STORE[key] = valStr;
                }

                // 3. Restore preserved session tokens
                Object.entries(preservedSession).forEach(([k, v]) => {
                    try { localStorage.setItem(k, v); } catch(e) {}
                });

                window.logSystemAction('Cloud Database Import', 'system', 'استعادة نسخة احتياطية من السحاب');

                alert("🎉 تم استعادة البيانات من السحاب بنجاح! سيتم إعادة تحميل النظام الآن.");
                window.location.href = 'dashboard-pro.php';
            } catch (err) {
                console.error(err);
                alert("❌ خطأ: " + err.message);
                btn.disabled = false;
                btn.innerText = 'تحميل واستعادة من السحاب';
                const loader = document.getElementById('import-loader');
                if(loader) loader.remove();
            }
        }

        function _govVaultHeaders() {
            const tok = localStorage.getItem('authToken') || localStorage.getItem('saas_token') || '';
            const h = { 'Content-Type': 'application/json' };
            if (tok) h['Authorization'] = 'Bearer ' + tok;
            return h;
        }

        function _downloadEncryptedFile(contentStr, fileName) {
            const blob = new Blob([contentStr], { type: 'application/octet-stream' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = fileName;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }

        async function serverEncryptedBackup() {
            const passphrase = prompt('🔐 أدخل كلمة مرور قوية لتشفير النسخة الاحتياطية الكاملة (6 أحرف على الأقل):');
            if (!passphrase || passphrase.trim().length < 6) {
                if (passphrase !== null) alert('⚠️ يجب إدخال كلمة مرور لا تقل عن 6 أحرف.');
                return;
            }
            const btn = document.getElementById('btn-enc-backup');
            if (btn) { btn.disabled = true; btn.innerText = 'جاري التشفير والتنزيل...'; }
            try {
                const res = await fetch('api/governance_api.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: _govVaultHeaders(),
                    body: JSON.stringify({ action: 'encrypted_backup', passphrase: passphrase.trim() })
                });
                const data = await res.json();
                if (!res.ok || !data.success || !data.encrypted_blob) {
                    throw new Error(data.error || 'تعذر إنشاء النسخة الاحتياطية المشفرة');
                }
                const out = JSON.stringify({
                    format: 'magaies_encrypted_vault_v1',
                    cipher_alg: data.cipher_alg || 'AES-256-CBC+HMAC-SHA256',
                    tables_count: data.tables_count || 0,
                    encrypted_blob: data.encrypted_blob
                }, null, 2);
                _downloadEncryptedFile(out, data.filename || ('magaies_vault_' + new Date().toISOString().slice(0, 10) + '.menc'));
                alert(`✅ تم تنزيل النسخة الاحتياطية المشفرة الكاملة بنجاح (${data.tables_count || 0} جدول).`);
            } catch (err) {
                alert('❌ خطأ: ' + err.message);
            } finally {
                if (btn) { btn.disabled = false; btn.innerText = '🔐 تنزيل نسخة مشفرة كاملة'; }
            }
        }

        async function serverPartialBackup() {
            const sections = Array.from(document.querySelectorAll('.bkp-partial-sec:checked')).map(el => el.value);
            if (!sections.length) {
                alert('⚠️ يرجى اختيار قسم واحد على الأقل للنسخ الاحتياطي الجزئي.');
                return;
            }
            const passphrase = prompt('📦 أدخل كلمة مرور لتشفير النسخة الاحتياطية الجزئية (6 أحرف على الأقل):');
            if (!passphrase || passphrase.trim().length < 6) {
                if (passphrase !== null) alert('⚠️ يجب إدخال كلمة مرور لا تقل عن 6 أحرف.');
                return;
            }
            const btn = document.getElementById('btn-partial-backup');
            if (btn) { btn.disabled = true; btn.innerText = 'جاري تجهيز النسخة الجزئية...'; }
            try {
                const res = await fetch('api/governance_api.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: _govVaultHeaders(),
                    body: JSON.stringify({ action: 'partial_backup', sections: sections, passphrase: passphrase.trim() })
                });
                const data = await res.json();
                if (!res.ok || !data.success || !data.encrypted_blob) {
                    throw new Error(data.error || 'تعذر إنشاء النسخة الجزئية');
                }
                const out = JSON.stringify({
                    format: 'magaies_partial_vault_v1',
                    sections: sections,
                    cipher_alg: data.cipher_alg || 'AES-256-CBC+HMAC-SHA256',
                    tables_count: data.tables_count || 0,
                    encrypted_blob: data.encrypted_blob
                }, null, 2);
                _downloadEncryptedFile(out, data.filename || ('magaies_partial_' + sections.join('_') + '_' + new Date().toISOString().slice(0, 10) + '.menc'));
                alert(`✅ تم تنزيل النسخة الاحتياطية الجزئية بنجاح للأقسام (${sections.join('، ')}).`);
            } catch (err) {
                alert('❌ خطأ: ' + err.message);
            } finally {
                if (btn) { btn.disabled = false; btn.innerText = '📦 تنزيل النسخة الجزئية'; }
            }
        }

        async function serverRestoreBackup(event) {
            const file = event.target.files ? event.target.files[0] : null;
            if (!file) return;
            const passphrase = prompt('🛡️ أدخل كلمة مرور فك التشفير للاستعادة الخادمية الآمنة:');
            if (!passphrase || passphrase.trim().length < 6) {
                event.target.value = '';
                return;
            }
            if (!confirm('⚠️ تأكيد الاستعادة الخادمية الآمنة: سيتم فك تشفير الملف واستعادة الجداول المتضمنة لشركتك على الخادم. هل تريد الاستمرار؟')) {
                event.target.value = '';
                return;
            }
            const btn = document.getElementById('btn-server-restore');
            if (btn) { btn.disabled = true; btn.innerText = 'جاري الاستعادة الخادمية...'; }
            try {
                const rawText = (await file.text()).trim();
                let blobStr = rawText;
                try {
                    const parsed = JSON.parse(rawText);
                    if (parsed && parsed.encrypted_blob) blobStr = parsed.encrypted_blob;
                } catch(_) {}
                const res = await fetch('api/governance_api.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: _govVaultHeaders(),
                    body: JSON.stringify({ action: 'restore_encrypted_backup', passphrase: passphrase.trim(), encrypted_blob: blobStr })
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.error || 'فشلت الاستعادة الخادمية');
                }
                alert('✅ تمت الاستعادة الخادمية الآمنة بنجاح! ' + (data.message || 'سيتم إعادة تحميل النظام الآن.'));
                window.location.href = 'dashboard-pro.php';
            } catch (err) {
                alert('❌ خطأ في الاستعادة الخادمية: ' + err.message);
                event.target.value = '';
            } finally {
                if (btn) { btn.disabled = false; btn.innerText = '🛡️ رفع واستعادة خادمية'; }
            }
        }
    </script>

<script>(function(){if(window.self!==window.top){try{if(window.top&&typeof window.top.toggleHeaderMediaPopover==='function'){['toggleHeaderMediaPopover','closeHeaderMediaPopover','quickHeaderPlay','setHeaderMediaVolume','quickHeaderStop','openBackgroundPopout','playPersistentMedia','playTvChannel','stopPersistentMedia','getStoredMediaState'].forEach(function(fn){window[fn]=function(){try{return window.top[fn].apply(window.top,arguments);}catch(_){}};});window.ensureGlobalBgMedia=function(c){if(c)try{c();}catch(_){}};return;}}catch(_){}}var l=0,q=[];window.ensureGlobalBgMedia=function(c){if(l&&window.__BGM_ENGINE_READY){if(c)c();return;}if(c)q.push(c);if(document.querySelector('script[data-lazy-bgm]'))return;var s=document.createElement('script');s.src='js/global_background_media.js?v=<?= @filemtime(__DIR__."/js/global_background_media.js")?:2027 ?>';s.dataset.lazyBgm='1';s.async=true;s.onload=function(){l=1;q.splice(0).forEach(function(fn){try{fn();}catch(_){}});};(document.head||document.body).appendChild(s);};['quickHeaderPlay','setHeaderMediaVolume','quickHeaderStop','openBackgroundPopout','toggleHeaderMediaDropdown','playPersistentMedia','toggleHeaderMediaPopover'].forEach(function(fn){if(typeof window[fn]!=='function'){var st=function(){var a=arguments;window.ensureGlobalBgMedia(function(){if(typeof window[fn]==='function'&&window[fn]!==st)window[fn].apply(window,a);});};window[fn]=st;}});try{var act=localStorage.getItem('erp_bg_media_playing')==='1'||localStorage.getItem('magaies_live_tv_active')==='1';if(!act){var r=localStorage.getItem('elsajana_global_media_state');if(r&&r.indexOf('"active":true')!==-1)act=true;}if(!act){var tid=localStorage.getItem('currentTenantId')||'';if(tid){var tr=localStorage.getItem('tenant_'+tid+'_elsajana_global_media_state');if(tr&&tr.indexOf('"active":true')!==-1)act=true;}}if(act)window.ensureGlobalBgMedia();}catch(_){}})();</script>
<script src="js/magaiees_back.js?v=2026_back_v2" defer></script>
<script>(function(){var l=0;window.loadMagaiesSmartGuide=function(c){if(l){if(c)c();return;}l=1;var s=document.createElement('script');s.src='js/magaies-smart-guide.js?v=<?= @filemtime(__DIR__."/js/magaies-smart-guide.js")?:2027 ?>';s.onload=function(){if(c)c();};document.body.appendChild(s);};window.addEventListener('keydown',function(e){if(e.key==='F1'){e.preventDefault();window.loadMagaiesSmartGuide();}});})();</script>
<script>(function(){var m=document.cookie.match(/(?:^|;\s*)erp_lang=(ar|en|zh)(?:;|$)/),lg=localStorage.getItem('erp_lang')||(m?m[1]:'ar')||'ar';if(lg!=='ar'){document.documentElement.setAttribute('dir','ltr');document.documentElement.setAttribute('lang',lg);var s=document.createElement('script');s.src='js/lang-6pack.js?v=2027_v6_oxford';document.head.appendChild(s);}})();</script>
</body>
</html>
