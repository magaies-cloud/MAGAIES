<?php
if (!headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() <= 1 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }
 $page_title = 'السيطرة (AL-SAYTARA) - إدارة المستخدمين والصلاحيات'; ?>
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>السيطرة (AL-SAYTARA) - إدارة المستخدمين والصلاحيات</title>
    <link rel="stylesheet" href="css/theme.css?v=neon2">
    <link rel="stylesheet" href="css/components.css?v=neon2">
    <link rel="stylesheet" href="css/leaflet.css">
    <link rel="stylesheet" href="css/all.min.css?v=2027" crossorigin="anonymous" referrerpolicy="no-referrer">
        <style>
        /* SCROLL ALLOWED */
        html { background: var(--bg-color); scroll-behavior: smooth; }
        body { padding: 0; min-height: 100vh; height: auto; overflow-x: hidden; overflow-y: auto; overscroll-behavior-y: auto; font-family: 'Inter', sans-serif; background: var(--bg-color); }
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgba(15, 23, 42, 0.5); }
        ::-webkit-scrollbar-thumb { background: rgba(56, 189, 248, 0.4); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(56, 189, 248, 0.8); }
        
        .md-container { display: flex; flex-direction: column; height: auto; min-height: calc(100vh - 80px); background: var(--bg-color); }
        .md-tabs-sidebar { width: 100%; background: var(--surface-color); border-bottom: 1px solid var(--glass-border); padding: 0 20px; display: flex; flex-direction: row; align-items: center; box-shadow: var(--shadow-sm); z-index: 10; overflow-x: auto; position: sticky; top: 80px; }
        .md-tab-btn { background: none; border: none; text-align: center; padding: 15px 20px; font-size: 0.95rem; font-weight: 600; color: var(--text-secondary); cursor: pointer; transition: transform 0.3s, opacity 0.3s, background-color 0.3s, border-color 0.3s, color 0.3s; display: flex; align-items: center; gap: 8px; white-space: nowrap; border-bottom: 4px solid transparent; }
        .md-tab-btn:hover { background: rgba(15, 76, 129, 0.05); color: var(--primary-accent); }
        .md-tab-btn.active { color: var(--primary-accent); border-bottom: 4px solid var(--primary-accent); font-weight: 800; background: rgba(15, 76, 129, 0.05); }
        
        .md-content-area { flex: 1; padding: 20px; display: flex; flex-direction: column; max-width: 1600px; margin: 0 auto; width: 100%; box-sizing: border-box; }
        .md-tab-content { display: none; height: 100%; animation: fadeInSlideUp 0.4s ease-out forwards; }
        .md-tab-content.active { display: flex; flex-direction: column; }
        
        @keyframes fadeInSlideUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
        
        .md-card { background: var(--surface-color); border: 1px solid var(--glass-border); border-radius: 16px; padding: 25px; box-shadow: var(--shadow-sm); margin-bottom: 20px; transition: transform 0.3s, box-shadow 0.3s; position: relative; overflow: hidden; }
        .md-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-md); border-color: var(--primary-accent); }
        
        .md-card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 1px solid var(--glass-border); padding-bottom: 15px; flex-wrap: wrap; gap: 10px; }
        .md-card-title { margin: 0; font-size: 1.3rem; color: var(--text-primary); font-weight: 800; display: flex; align-items: center; gap: 10px; }
        
        .btn-add { background: var(--primary-accent); color: white; border: none; padding: 10px 20px; border-radius: 8px; font-weight: bold; cursor: pointer; box-shadow: var(--shadow-sm); transition: transform 0.2s, box-shadow 0.2s; }
        .btn-add:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }
        .btn-save { background: var(--success-color); color: white; border: none; padding: 10px 20px; border-radius: 8px; font-weight: bold; cursor: pointer; transition: transform 0.2s; margin-top: 15px; }
        .btn-cancel { background: transparent; color: var(--text-secondary); border: 1px solid var(--glass-border); padding: 10px 20px; border-radius: 8px; font-weight: bold; cursor: pointer; margin-top: 15px; margin-right: 10px; }
        
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .input-group { position: relative; }
        .input-group label { display: block; margin-bottom: 8px; font-size: 0.85rem; color: var(--text-secondary); font-weight: 700; transition: color 0.3s; }
        .input-group input, .input-group select { width: 100%; padding: 12px 15px; border-radius: 10px; border: 1px solid var(--glass-border); background: var(--bg-color); color: var(--text-primary); font-size: 1rem; outline: none; box-sizing: border-box; transition: transform 0.3s, opacity 0.3s, background-color 0.3s, border-color 0.3s, color 0.3s; }
        .input-group input:focus, .input-group select:focus { border-color: var(--primary-accent); background: var(--surface-color); box-shadow: 0 0 0 3px var(--primary-glow); }
        .input-group:focus-within label { color: var(--primary-accent); }
        
        /* Permissions Matrix Styles */
        .matrix-table { width: 100%; border-collapse: collapse; margin-top: 15px; background: var(--surface-color); border-radius: 8px; overflow: hidden; border: 1px solid var(--glass-border); }
        .matrix-table th, .matrix-table td { padding: 12px 15px; text-align: center; border-bottom: 1px solid var(--glass-border); color: var(--text-primary); }
        .matrix-table th { background: rgba(128,128,128,0.05); color: var(--text-primary); font-weight: 800; font-size: 0.9rem; }
        .matrix-table th:first-child, .matrix-table td:first-child { text-align: right; font-weight: bold; color: var(--primary-accent); }
        .matrix-table tr:last-child td { border-bottom: none; }
        
        /* Toggle Switch CSS for Matrix */
        .toggle-switch { position: relative; display: inline-block; width: 40px; height: 22px; margin: 0 auto; vertical-align: middle; }
        .toggle-switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: var(--bg-color); transition: .3s; border-radius: 22px; border: 1px solid var(--glass-border); }
        .slider:before { position: absolute; content: ""; height: 16px; width: 16px; left: 2px; bottom: 2px; background-color: var(--text-muted); transition: .3s; border-radius: 50%; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        input:checked + .slider { background-color: var(--primary-accent); border-color: var(--primary-accent); }
        input:checked + .slider:before { transform: translateX(18px); background-color: white; }
        input:disabled + .slider { opacity: 0.5; cursor: not-allowed; }
        
        .table-responsive { overflow-x: auto; width: 100%; border-radius: 12px; border: 1px solid var(--glass-border); background: var(--surface-color); }
        .pro-table { width: 100%; border-collapse: separate; border-spacing: 0; }
        .pro-table th, .pro-table td { padding: 15px; text-align: right; border-bottom: 1px solid var(--glass-border); color: var(--text-primary); }
        .pro-table th { color: var(--text-secondary); font-weight: 700; background: rgba(128,128,128,0.05); text-transform: uppercase; font-size: 0.85rem; letter-spacing: 0.5px; }
        .pro-table tbody tr { transition: transform 0.2s, opacity 0.2s, background-color 0.2s, border-color 0.2s, color 0.2s; }
        .pro-table tbody tr:hover { background: rgba(128,128,128,0.02); transform: scale(1.002); }
        
        /* Floating Brain & Numbers Animation */
        @keyframes floatBrain {
            0% { transform: translateY(0) scale(1) rotate(0deg); }
            50% { transform: translateY(-8px) scale(1.02) rotate(1deg); }
            100% { transform: translateY(0) scale(1) rotate(0deg); }
        }
        .ai-brain-img {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            animation: none; /* cpu-opt */
            border: 2px solid var(--glass-border);
            box-shadow: var(--shadow-sm);
        }
        
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; }
        .badge-admin { background: var(--danger-glow); color: var(--danger-color); border: 1px solid var(--danger-color); }
        .badge-user { background: var(--success-glow); color: var(--success-color); border: 1px solid var(--success-color); }
        
        .action-btn { background: none; border: none; cursor: pointer; padding: 5px; margin: 0 2px; border-radius: 4px; transition: 0.2s; color: var(--text-secondary); }
        .action-btn:hover { background: var(--glass-border); }
        .edit-btn { color: var(--primary-accent); }
        .del-btn { color: var(--danger-color); }
        
        .error-flash {
            animation: errorFlash 0.8s ease-in-out;
            border-color: var(--danger-color) !important;
        }
        @keyframes errorFlash {
            0% { box-shadow: 0 0 0px var(--danger-color); }
            50% { box-shadow: 0 0 15px var(--danger-color); }
            100% { box-shadow: 0 0 0px var(--danger-color); }
        }
    
        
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
        /* Purchase Constitution 2027 (9 Tones: Royal Dark + 8 Light Tones) */
        body { font-family: 'Cairo', 'Tajawal', sans-serif !important; font-weight: 800; }
        :root:not(.light-theme) body, :root:not(.light-theme) .md-container { background: #010308 !important; color: #ffffff !important; }
        :root:not(.light-theme) .md-card, :root:not(.light-theme) .gov-subcard { background: #152342 !important; border: 2px solid rgba(56,189,248,0.28) !important; color: #ffffff !important; }
        :root:not(.light-theme) input:not([type="checkbox"]):not([type="radio"]), :root:not(.light-theme) select { background: #0b1120 !important; color: #ffffff !important; font-weight: 900 !important; border: 2px solid rgba(56,189,248,0.32) !important; }
        :root.light-theme body, :root.light-theme .md-container { background: var(--lt-bg, #f4efe6) !important; color: #120500 !important; }
        :root.light-theme .md-card, :root.light-theme .gov-subcard, :root.light-theme .perm-studio-wrap > div { background: var(--lt-card, #ffffff) !important; border: 2px solid var(--lt-border, #c8b69e) !important; color: #120500 !important; }
        :root.light-theme input:not([type="checkbox"]):not([type="radio"]), :root.light-theme select { background: #ffffff !important; color: #000000 !important; font-weight: 900 !important; border: 2px solid var(--lt-border, #b8a287) !important; }
        .gov-preset-pill { background: rgba(56,189,248,0.16); color: #38bdf8; border: 1.5px solid #0284c7; padding: 5px 11px; border-radius: 20px; font-weight: 900; font-size: 0.8rem; cursor: pointer; font-family: inherit; }
        :root.light-theme .gov-preset-pill { background: #e0f2fe; color: #0369a1; }
        .gov-sec-box, .gov-chip-lbl { display: flex; align-items: center; gap: 8px; padding: 10px 12px; border-radius: 10px; border: 1.5px solid rgba(128,128,128,0.3); font-weight: 900; cursor: pointer; }
        .gov-kpi-pill { display: flex; justify-content: space-between; align-items: center; padding: 14px 16px; border-radius: 12px; border: 2px solid rgba(56,189,248,0.3); font-weight: 900; }
        .gov-kpi-pill strong { font-size: 1.45rem; color: #0284c7; }
</style>
</head>
<body>

    <!-- Ambient Animated Background -->
    <div class="ambient-bg">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
    </div>

    <?php $header_theme_class = 'header-theme-settings'; ?>
    <?php include 'includes/header.php'; ?>

    <div class="md-container">
        <aside class="md-tabs-sidebar">
            <button class="md-tab-btn active" onclick="openTab(event, 'tab-users')"><span class="md-tab-icon">👥</span> الموظفون واستوديو الحوكمة</button>
            <button class="md-tab-btn" onclick="openTab(event, 'tab-roles')"><span class="md-tab-icon">🔑</span> قوالب الأدوار الوظيفية</button>
            <button class="md-tab-btn" onclick="openTab(event, 'tab-customer-portal'); if(window.renderCustomerPortalGovernanceTab) window.renderCustomerPortalGovernanceTab();"><span class="md-tab-icon">🌐</span> بوابة العملاء والموردين</button>
            <button class="md-tab-btn" onclick="openTab(event, 'tab-ai-governance'); if(window.renderAIGovernanceAuditTab) window.renderAIGovernanceAuditTab();"><span class="md-tab-icon">🧠</span> مستشار الحوكمة والذكاء الاصطناعي</button>
        </aside>

        <main class="md-content-area">
            
            <!-- Users Tab -->
            <div id="tab-users" class="md-tab-content active">
                <div id="rpm-resort-permissions-root"></div>
                <div id="rpm-legacy-users-wrap" style="display:none;">
                <div class="md-card">
                    <div class="md-card-header">
                        <h3 class="md-card-title">👥 قائمة المستخدمين</h3>
                        <button class="btn-add" onclick="showUserForm()">+ إضافة مستخدم جديد</button>
                    </div>
                    
                    <div id="user-form-container" class="md-card neon-glass-panel" style="display:none;">
                        <h4 style="margin-top:0; color:var(--primary-accent);" id="user-form-title">إضافة مستخدم جديد</h4>
                        <input type="hidden" id="user-id">
                        <div class="form-grid">
                            <div class="input-group">
                                <label>الاسم الكامل</label>
                                <input type="text" id="user-fullname" placeholder="مثال: أحمد محمد">
                            </div>
                            <div class="input-group">
                                <label>اسم الدخول (Username)</label>
                                <input type="text" id="user-username" placeholder="مثال: ahmed" autocomplete="off">
                            </div>
                            <div class="input-group">
                                <label>كلمة المرور</label>
                                <div style="position: relative;">
                                    <input type="password" id="user-password" placeholder="أدخل كلمة المرور" autocomplete="new-password" style="padding-left: 40px; width: 100%;">
                                    <button type="button" onclick="const p=document.getElementById('user-password'); p.type=p.type==='password'?'text':'password'; this.style.opacity=p.type==='password'?'0.7':'1';" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; opacity: 0.7; font-size: 1.2rem;">👁️</button>
                                </div>
                            </div>
                            <div class="input-group">
                                <label>رقم الجوال / واتساب</label>
                                <input type="text" id="user-phone" placeholder="مثال: 0912345678">
                            </div>
                            <div class="input-group">
                                <label>⏱️ زمن القفل التلقائي عند الخمول (بكلمة مرور المستخدم)</label>
                                <select id="user-idle-lock-minutes">
                                    <option value="">⚙️ يتبع زمن الإعدادات العامة للنظام</option>
                                    <option value="0">🔓 إيقاف القفل التلقائي لهذا المستخدم</option>
                                    <option value="1">1 دقيقة</option>
                                    <option value="2">2 دقيقة</option>
                                    <option value="3">3 دقائق</option>
                                    <option value="4">4 دقائق</option>
                                    <option value="5">5 دقائق</option>
                                    <option value="10">10 دقائق</option>
                                    <option value="15">15 دقيقة</option>
                                    <option value="30">30 دقيقة</option>
                                </select>
                            </div>
                            <div class="input-group">
                                <label>الدور الوظيفي (Role)</label>
                                <select id="user-role">
                                    <!-- Populated dynamically -->
                                </select>
                            </div>
                            <div class="input-group">
                                <label>المخزن الافتراضي</label>
                                <select id="user-warehouse">
                                    <option value="all">الكل (بدون تقييد)</option>
                                    <!-- Populated dynamically -->
                                </select>
                            </div>
                            <div class="input-group">
                                <label>الحالة</label>
                                <select id="user-status">
                                    <option value="active">نشط</option>
                                    <option value="inactive">موقوف</option>
                                </select>
                            </div>
                            
                            <!-- Legacy duplicate Geo/Device/Time inputs hidden (Unified inside Permissions Studio below) -->
                            <div style="display: none;">
                                <input type="checkbox" id="user-geo-restricted">
                                <div id="geo-fields">
                                    <input type="number" id="user-geo-lat" step="any">
                                    <input type="number" id="user-geo-lng" step="any">
                                    <input type="number" id="user-geo-radius" value="100">
                                </div>
                                <input type="checkbox" id="user-device-restricted">
                                <div id="device-fields">
                                    <input type="text" id="user-device-uuid">
                                </div>
                                <input type="checkbox" id="user-time-restricted">
                                <div id="time-fields">
                                    <input type="time" id="user-time-from" value="08:00">
                                    <input type="time" id="user-time-to" value="17:00">
                                    <div id="user-allowed-days">
                                        <input type="checkbox" value="0" checked>
                                        <input type="checkbox" value="1" checked>
                                        <input type="checkbox" value="2" checked>
                                        <input type="checkbox" value="3" checked>
                                        <input type="checkbox" value="4" checked>
                                        <input type="checkbox" value="5">
                                        <input type="checkbox" value="6" checked>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Data Scoping -->
                            <div class="input-group" style="grid-column: 1 / -1; background: rgba(16, 185, 129, 0.05); padding: 15px; border-radius: 8px; border: 1px dashed #10b981; margin-top: 10px;">
                                <label style="display: flex; align-items: center; gap: 10px; font-weight: 800; color: #10b981; font-size: 1rem;">
                                    👁️ رؤية البيانات (Data Scoping)
                                </label>
                                <div style="margin-top: 10px;">
                                    <select id="user-data-scope">
                                        <option value="all">رؤية جميع البيانات المتاحة (بياناته وبيانات غيره)</option>
                                        <option value="own">تقييد: رؤية بياناته وحركاته فقط (لا يرى فواتير غيره)</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Unified Granular Permissions Studio Container -->
                            <div class="input-group" style="grid-column: 1 / -1; margin-top: 15px;">
                                <div id="user-permissions-studio-container">
                                    <!-- Populated dynamically via MagaieesPermissions.renderPermissionsStudioUI -->
                                </div>
                            </div>
                            
                        </div>
                        
                        <div style="margin-top: 20px;">
                            <button class="btn-save" onclick="saveUser()">💾 حفظ المستخدم</button>
                            <button class="btn-cancel" onclick="hideUserForm()">إلغاء</button>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="pro-table">
                            <thead>
                                <tr>
                                    <th>اسم المستخدم</th>
                                    <th>الاسم الكامل</th>
                                    <th>نوع الحساب</th>
                                    <th>الدور الوظيفي</th>
                                    <th>مستوى الأمان (Clearance)</th>
                                    <th>المخزن الافتراضي</th>
                                    <th>الحالة</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody id="users-table-body">
                                <!-- Populated dynamically -->
                            </tbody>
                        </table>
                    </div>
                </div>
                </div>
            </div>

            <!-- Roles Tab -->
            <div id="tab-roles" class="md-tab-content">
                <div class="md-card">
                    <div class="md-card-header">
                        <h3 class="md-card-title">🔑 الأدوار والصلاحيات</h3>
                        <button class="btn-add" onclick="showRoleForm()">+ إنشاء دور جديد</button>
                    </div>
                    
                    <div id="role-form-container" class="md-card neon-glass-panel" style="display:none;">
                        <h4 style="margin-top:0; color:var(--primary-accent);" id="role-form-title">إضافة دور جديد</h4>
                        <input type="hidden" id="role-id">
                        
                        <div class="form-grid">
                            <div class="input-group">
                                <label>اسم الدور (مثال: محاسب، كاشير)</label>
                                <input type="text" id="role-name" placeholder="اسم الدور">
                            </div>
                            <div class="input-group">
                                <label>درجة الأمان والسرية (1 إلى 10)</label>
                                <select id="role-security-level">
                                    <option value="10">10 - سري للغاية (مُلاك ومدراء عامون)</option>
                                    <option value="9">9 - إدارة عليا (مدير مالي، مدير فرع)</option>
                                    <option value="8">8 - رقابة وتدقيق (مراجع داخلي)</option>
                                    <option value="7">7 - إدارة وسطى متقدمة</option>
                                    <option value="6">6 - إدارة وسطى (رئيس حسابات، مشرف مستودعات)</option>
                                    <option value="5">5 - مستوى تنفيذي متقدم (محاسب عام)</option>
                                    <option value="4">4 - مستوى تنفيذي (مبيعات/مشتريات)</option>
                                    <option value="3">3 - مدخل بيانات متقدم</option>
                                    <option value="2">2 - مدخل بيانات (كاشير، أمين مخزن)</option>
                                    <option value="1">1 - مستوى أساسي جداً (استعلام فقط)</option>
                                </select>
                            </div>
                        </div>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px; margin-top: 20px;">
                            <h5 style="margin: 0; color: var(--text-primary);">مصفوفة الصلاحيات:</h5>
                            <button type="button" class="btn-cancel" style="padding: 5px 10px; font-size: 0.8rem; margin:0;" onclick="selectAllRolePermissions()">تحديد الكل</button>
                        </div>
                        <div class="table-responsive">
                            <table class="matrix-table">
                                <thead>
                                    <tr>
                                        <th>القسم / الشاشة</th>
                                        <th>عرض (View)</th>
                                        <th>إضافة (Add)</th>
                                        <th>تعديل (Edit)</th>
                                        <th>حذف (Delete)</th>
                                        <th>طباعة (Print)</th>
                                        <th>اعتماد (Approve)</th>
                                    </tr>
                                </thead>
                                <tbody id="permissions-matrix-body">
                                    <!-- Populated dynamically via JS -->
                                </tbody>
                            </table>
                        </div>
                        
                        <h5 style="margin-bottom: 5px; margin-top: 20px; color: var(--text-primary);">سرية البيانات (Data Visibility):</h5>
                        <div class="form-grid" style="background: rgba(0,0,0,0.02); padding: 15px; border-radius: 8px; border: 1px solid var(--glass-border);">
                            <div class="input-group" style="grid-column: 1 / -1;">
                                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                                    <input type="checkbox" id="role-hide-costs" class="perm-checkbox">
                                    إخفاء تكلفة البضاعة وهوامش الربح (Hide Costs/Profits)
                                </label>
                            </div>
                            <div class="input-group" style="grid-column: 1 / -1;">
                                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                                    <input type="checkbox" id="role-hide-balances" class="perm-checkbox">
                                    إخفاء إجمالي مديونيات العملاء/الموردين (Hide Master Balances)
                                </label>
                            </div>
                        </div>

                        <div style="margin-top: 20px;">
                            <button class="btn-save" onclick="saveRole()">💾 حفظ الدور</button>
                            <button class="btn-cancel" onclick="hideRoleForm()">إلغاء</button>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="pro-table">
                            <thead>
                                <tr>
                                    <th>اسم الدور</th>
                                    <th>درجة الأمان</th>
                                    <th>عدد المستخدمين</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody id="roles-table-body">
                                <!-- Populated dynamically -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Layer 4: Customer & Supplier Portal Permissions Tab -->
            <div id="tab-customer-portal" class="md-tab-content">
                <div id="customer-portal-governance-root"></div>
            </div>

            <!-- AI Least-Privilege Governance & User Comparison Tab -->
            <div id="tab-ai-governance" class="md-tab-content">
                <div id="ai-governance-audit-root"></div>
            </div>

        </main>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toast-container" style="position:fixed; top:20px; left:50%; transform:translateX(-50%); z-index:99999; display:flex; flex-direction:column; gap:10px; pointer-events:none;"></div>

    <!-- Scripts -->
    <script defer src="js/localforage.min.js"></script>
    <script defer src="js/leaflet.js"></script>
    <script defer src="js/modern-alerts.js?v=<?php echo file_exists('js/modern-alerts.js') ? filemtime('js/modern-alerts.js') : '1'; ?>"></script>
    <script defer src="js/permissions-manager.js?v=<?php echo file_exists('js/permissions-manager.js') ? filemtime('js/permissions-manager.js') : '2027'; ?>"></script>
    <script defer src="js/permissions-governance-ai-2027.js?v=<?php echo file_exists('js/permissions-governance-ai-2027.js') ? filemtime('js/permissions-governance-ai-2027.js') : '2027'; ?>"></script>
    <script defer src="js/app.js?v=<?php echo filemtime('js/app.js'); ?>"></script>
    <script defer src="js/users-roles.js?v=<?php echo file_exists('js/users-roles.js') ? filemtime('js/users-roles.js') : '1'; ?>"></script>
    <script defer src="js/resort-permissions-matrix-2027.js?v=<?php echo file_exists('js/resort-permissions-matrix-2027.js') ? filemtime('js/resort-permissions-matrix-2027.js') : '2027'; ?>"></script>
    <script>
        // Simple Tab Switcher for this page
        function openTab(evt, tabId) {
            document.querySelectorAll('.md-tab-content').forEach(c => c.classList.remove('active'));
            document.querySelectorAll('.md-tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById(tabId).classList.add('active');
            evt.currentTarget.classList.add('active');
        }
    </script>
</body>
</html>

