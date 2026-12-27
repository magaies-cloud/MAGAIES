<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }
 $page_title = 'مرتجع مبيعات'; ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
<script src="js/lang.js?v=20261029_fast"></script>
<script>
(function(){
    var l = localStorage.getItem('erp_lang') || 'ar';
    if(l==='en') {
        document.documentElement.setAttribute('dir','ltr');
        document.documentElement.setAttribute('lang','en');
    }
})();
</script>


<script>
(function initScreenMaster7ThemeEarly() {
  var raw = localStorage.getItem('magaies_active_theme') || 
            localStorage.getItem('magaiees_global_theme') || 
            localStorage.getItem('magaiees_mobile_theme') || 
            localStorage.getItem('ui_theme') || 
            'warm_cream';
  var aliasMap = {
    'warm-alabaster': 'warm_cream', 'beige': 'warm_cream', 'ivory': 'warm_cream', 'light-linen': 'warm_cream',
    'pure-platinum': 'ultra_white', 'offwhite': 'ultra_white', 'white': 'ultra_white', 'light': 'ultra_white',
    'pearl-platinum': 'exec_gray', 'nordic-paper': 'warm_cream', 'solar_contrast': 'warm_cream',
    'midnight-executive': 'midnight_obsidian', 'navy-kohl': 'midnight_obsidian', 'royal-blue': 'midnight_obsidian', 'ocean-navy': 'midnight_obsidian', 'navy': 'midnight_obsidian',
    'sepia-brown': 'mocha_brown', 'desert-mocha': 'mocha_brown', 'brown': 'mocha_brown',
    'obsidian-charcoal': 'pure_oled', 'midnight': 'pure_oled', 'black': 'pure_oled', 'dark': 'pure_oled',
    'twilight-indigo': 'slate_twilight', 'emerald-forest': 'slate_twilight', 'forest': 'slate_twilight'
  };
  var activeKey = aliasMap[raw] || raw;
  var valid7 = ['warm_cream', 'ultra_white', 'exec_gray', 'midnight_obsidian', 'mocha_brown', 'pure_oled', 'slate_twilight'];
  if (!valid7.includes(activeKey)) activeKey = 'warm_cream';
  var isLight = ['warm_cream', 'ultra_white', 'exec_gray'].includes(activeKey);

  document.documentElement.setAttribute('data-theme', activeKey);
  if (isLight) document.documentElement.classList.add('light-theme');
  else document.documentElement.classList.remove('light-theme');

  document.addEventListener("DOMContentLoaded", function() {
    if (document.body) {
      document.body.setAttribute('data-theme', activeKey);
      if (isLight) document.body.classList.add('light-theme');
      else document.body.classList.remove('light-theme');
    }
  });
})();
</script>
    <link rel="stylesheet" href="css/local-fonts.css?v=2027">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مرتجع مبيعات | السيطرة ERP</title>
    <link rel="stylesheet" href="css/design-system.css"><link rel="stylesheet" href="css/theme.css">
    <link rel="stylesheet" href="css/components.css?v=20260723_v14">
    <link rel="stylesheet" href="css/sales-invoice.css">
    <link rel="stylesheet" href="css/print-invoice.css">
    <style>
        /* Toast Notifications */
        .toast-container { position:fixed; top:20px; left:50%; transform:translateX(-50%); z-index:99999; display:flex; flex-direction:column; gap:10px; pointer-events:none; }
        .toast {
            padding:12px 20px; border-radius:12px; font-weight:700; font-size:0.85rem;
            display:flex; align-items:center; gap:8px; pointer-events:auto;
            /* gpu-opt */ box-shadow:0 12px 40px rgba(0,0,0,0.5);
            animation:toastIn 0.4s cubic-bezier(0.16,1,0.3,1) both;
            font-family:'Cairo',sans-serif; max-width:90vw;
        }
        .toast.success { background:rgba(16,185,129,0.15); border:1px solid rgba(16,185,129,0.4); color:#34d399; }
        .toast.error { background:rgba(239,68,68,0.15); border:1px solid rgba(239,68,68,0.4); color:#f87171; }
        .toast.warning { background:rgba(245,158,11,0.15); border:1px solid rgba(245,158,11,0.4); color:#fbbf24; }
        .toast.hide { animation:toastOut 0.4s forwards; }
        @keyframes toastIn { from { opacity:0; transform:translateY(-20px) scale(0.95); } to { opacity:1; transform:translateY(0) scale(1); } }
        @keyframes toastOut { to { opacity:0; transform:translateY(-20px) scale(0.95); } }


        /* Custom Dropdown for Customers */
        .custom-dropdown { position: relative; width: 100%; display: flex; gap: 6px; }
        .custom-dropdown-input-wrap { position: relative; flex: 1; }
        .custom-dropdown-list {
            position: absolute; top: 100%; left: 0; right: 0; margin-top: 4px;
            max-height: 300px; overflow-y: auto;
            background: var(--surface-color);
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            box-shadow: 0 15px 50px rgba(0,0,0,0.5);
            z-index: 99999;
            display: none; flex-direction: column;
            min-width: 350px;
        }
        .custom-dropdown-list.show { display: flex; }
        /* Fix dropdown occlusion dynamically */
        td:has(.custom-dropdown-list.show),
        .m-card-full:has(.custom-dropdown-list.show),
        .custom-dropdown-input-wrap:has(.custom-dropdown-list.show) {
            z-index: 99999 !important;
        }
        .custom-dropdown-item {
            padding: 10px 12px; cursor: pointer; font-size: 0.85rem; font-weight: 600;
            color: var(--text-primary); border-bottom: 1px solid var(--glass-border);
            transition: background 0.2s;
        }
        .custom-dropdown-item:hover, .custom-dropdown-item.selected {
            background: rgba(56,189,248,0.15); color: var(--primary-accent);
        }
        .custom-dropdown-item:last-child { border-bottom: none; }
        .custom-dropdown-empty { padding: 10px 12px; font-size: 0.8rem; color: var(--text-muted); text-align: center; }
    
        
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
        
        .tot-toggle-btn { background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); color: #e2e8f0; padding: 6px 12px; border-radius: 8px; cursor: pointer; font-size: 0.9rem; transition: transform 0.2s, opacity 0.2s, background-color 0.2s, border-color 0.2s, color 0.2s; }
        .tot-toggle-btn:hover { background: rgba(255, 255, 255, 0.1); }
        .tot-toggle-btn.active { background: rgba(56, 189, 248, 0.2); border-color: rgba(56, 189, 248, 0.5); color: #38bdf8; font-weight: bold; }
        .tot-input { transition: transform 0.2s, opacity 0.2s, background-color 0.2s, border-color 0.2s, color 0.2s; }
        body.cur-sdg .hide-if-sdg { display: none !important; }
        /* ── World-Class Sales Return Hub & 7-Theme Support ── */
        .sr-mode-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.12), rgba(15, 23, 42, 0.85));
            border: 1px solid rgba(16, 185, 129, 0.35);
            border-radius: 12px;
            padding: 10px 16px;
            margin-bottom: 14px;
        }
        .sr-mode-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 14px;
            border-radius: 9px;
            font-family: 'Cairo', sans-serif;
            font-size: 0.85rem;
            font-weight: 800;
            cursor: pointer;
            border: 1px solid rgba(255,255,255,0.12);
            background: rgba(255,255,255,0.05);
            color: var(--text-primary, #f8fafc);
            transition: transform 0.2s ease, opacity 0.2s ease, background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
        }
        .sr-mode-btn:hover, .sr-mode-btn.active {
            background: rgba(16, 185, 129, 0.22);
            border-color: #10b981;
            color: #34d399;
            transform: translateY(-1px);
        }
        .sr-hub-drawer {
            display: none;
            background: rgba(15, 23, 42, 0.95);
            border: 1px solid rgba(56, 189, 248, 0.35);
            border-radius: 14px;
            padding: 16px;
            margin-bottom: 16px;
            box-shadow: 0 12px 32px rgba(0,0,0,0.35);
        }
        .sr-hub-drawer.open { display: block; }
        .sr-hub-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.86rem;
            text-align: right;
        }
        .sr-hub-table th {
            padding: 10px 12px;
            background: rgba(255,255,255,0.05);
            color: #38bdf8;
            font-weight: 800;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sr-hub-table td {
            padding: 9px 12px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            color: var(--text-primary, #f1f5f9);
        }
        .sr-hub-table tr:hover td {
            background: rgba(56, 189, 248, 0.06);
        }
        html[data-theme="warm_cream"] .sr-mode-bar,
        html[data-theme="ultra_white"] .sr-mode-bar,
        html[data-theme="exec_gray"] .sr-mode-bar {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(255, 255, 255, 0.95)) !important;
            border-color: rgba(16, 185, 129, 0.4) !important;
        }
        html[data-theme="warm_cream"] .sr-mode-btn,
        html[data-theme="ultra_white"] .sr-mode-btn,
        html[data-theme="exec_gray"] .sr-mode-btn {
            background: rgba(15, 23, 42, 0.05) !important;
            color: #1e293b !important;
            border-color: rgba(15, 23, 42, 0.15) !important;
        }
        html[data-theme="warm_cream"] .sr-mode-btn.active,
        html[data-theme="ultra_white"] .sr-mode-btn.active,
        html[data-theme="exec_gray"] .sr-mode-btn.active {
            background: rgba(16, 185, 129, 0.18) !important;
            color: #047857 !important;
            border-color: #059669 !important;
        }
        html[data-theme="warm_cream"] .sr-hub-drawer,
        html[data-theme="ultra_white"] .sr-hub-drawer,
        html[data-theme="exec_gray"] .sr-hub-drawer {
            background: #ffffff !important;
            color: #0f172a !important;
            border-color: #cbd5e1 !important;
        }
        html[data-theme="warm_cream"] .sr-hub-table th,
        html[data-theme="ultra_white"] .sr-hub-table th,
        html[data-theme="exec_gray"] .sr-hub-table th {
            background: #f1f5f9 !important;
            color: #0f172a !important;
        }
        html[data-theme="warm_cream"] .sr-hub-table td,
        html[data-theme="ultra_white"] .sr-hub-table td,
        html[data-theme="exec_gray"] .sr-hub-table td {
            color: #1e293b !important;
            border-bottom-color: #e2e8f0 !important;
        }
    </style>
</head>
<body>

    <!-- Ambient Animated Background -->
    <div class="ambient-bg">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toast-container"></div>

    <div class="pos-wrapper">

        <!-- --- BREADCRUMB NAV --- -->
                <!-- Unified Header -->
        <?php $header_theme_class = 'header-theme-sales'; ?>
        <?php include 'includes/header.php'; ?>

        <!-- --- 1. TOP ACTION BAR --- -->
        <div class="top-action-bar">
            <div class="action-tabs" id="sale-type-tabs">
                <a href="direct-sales.php" data-href="direct-sales.php" onclick="window.location.href='direct-sales.php'" class="action-tab " style="text-decoration:none;">
                    <span class="tab-icon">📄</span><span class="tab-label">فواتير المبيعات</span>
                </a>
                <a href="reserved-sales.php" data-href="reserved-sales.php" onclick="window.location.href='reserved-sales.php'" class="action-tab " style="text-decoration:none;">
                    المبيعات المحجوزة
                </a>
                <a href="sales-delivery.php" data-href="sales-delivery.php" onclick="window.location.href='sales-delivery.php'" class="action-tab" style="text-decoration:none; background: rgba(16,185,129,0.15); border-color: #10b981; color: #10b981;">
                    تسليم المبيعات (المنصرف)
                </a>
                <a href="sales-invoice.php" data-href="sales-invoice.php" onclick="window.location.href='sales-invoice.php'" class="action-tab active" style="text-decoration:none;">
                    <span class="tab-icon">↩️</span><span class="tab-label">مرتجع المبيعات واسترداد البضائع</span>
                </a>
                <a href="customer-portfolio.php" data-href="customer-portfolio.php" onclick="window.location.href='customer-portfolio.php'" class="action-tab" style="text-decoration:none; color:#38bdf8;">
                    <span class="tab-icon">👥</span><span class="tab-label">محفظة العملاء 360°</span>
                </a>
            </div>
            <div class="top-bar-meta" style="display:flex; align-items:center; gap:10px;">
                <!-- Date moved to top left -->
                <input type="date" class="ctrl-input" id="hdr-date" style="padding: 4px 8px; font-size: 0.85rem; background: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; color: var(--text-primary); cursor: pointer;" title="تاريخ الفاتورة">
                
                <div class="inv-nav" style="display:flex; align-items:center; background:rgba(0,0,0,0.2); border-radius:8px; border:1px solid rgba(255,255,255,0.05); padding: 4px;">
                    <button class="btn-icon" style="padding:4px; color:var(--text-muted); cursor:pointer; background:none; border:none; transition: color 0.2s;" onmouseover="this.style.color='#38bdf8'" onmouseout="this.style.color='var(--text-muted)'" onclick="loadPreviousInvoice()" title="الفاتورة السابقة">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                    </button>
                    <div class="inv-badge" id="inv-number" style="margin:0 5px;"><?php echo htmlspecialchars((string)($voucher_no ?? 'SR-000001')); ?></div>
                    <button class="btn-icon" style="padding:4px; color:var(--text-muted); cursor:pointer; background:none; border:none; transition: color 0.2s;" onmouseover="this.style.color='#38bdf8'" onmouseout="this.style.color='var(--text-muted)'" onclick="loadNextInvoice()" title="الفاتورة التالية">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                    </button>
                </div>
                <!-- Hidden input to preserve JS functionality -->
                <input type="hidden" id="hdr-inv-no">
                
                <button class="btn-icon" id="btn-gps" onclick="toggleGPS()" title="تسجيل موقع العميل (GPS Stamp)" style="padding:4px 8px; color:var(--text-muted); cursor:pointer; background:rgba(0,0,0,0.2); border:1px solid rgba(255,255,255,0.05); border-radius:8px; transition: 0.2s; display:flex; align-items:center; gap:5px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                    <span id="gps-status" style="font-size: 0.75rem; font-weight: 700;">GPS معطل</span>
                </button>
                <input type="hidden" id="hdr-gps-lat">
                <input type="hidden" id="hdr-gps-lng">
                
                <button class="btn-icon" onclick="toggleFullScreen()" title="ملء الشاشة" style="padding:4px; color:var(--text-muted); cursor:pointer; background:none; border:none; transition: color 0.2s;" onmouseover="this.style.color='#38bdf8'" onmouseout="this.style.color='var(--text-muted)'">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"></path>
                    </svg>
                </button>
                <button class="back-arrow-btn" onclick="window.location.href='dashboard-pro.php'" title="عودة للرئيسية">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 12H5"></path>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                </button>
            </div>
        </div>

                <!-- --- 1.5 SALES RETURN HUB BAR (استدعاء الفواتير وسجل المرتجعات) --- -->
        <div class="sr-mode-bar">
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <span style="font-weight:900; font-size:0.95rem; color:#10b981; display:inline-flex; align-items:center; gap:6px;">
                    ↩️ بوابة مرتجع المبيعات واسترداد البضائع (Credit Note):
                </span>
                <button type="button" class="sr-mode-btn active" id="btn-sr-mode-editor" onclick="toggleSalesReturnHub('editor')">
                    📝 تحرير مرتجع واسترداد بضاعة
                </button>
                <button type="button" class="sr-mode-btn" id="btn-sr-mode-invoices" onclick="toggleSalesReturnHub('invoices')">
                    🔍 استدعاء فاتورة مبيعات للاسترداد (كلي / جزئي)
                </button>
                <button type="button" class="sr-mode-btn" id="btn-sr-mode-history" onclick="toggleSalesReturnHub('history')">
                    📋 سجل مرتجعات المبيعات المعتمدة (<span id="sr-history-count">0</span>)
                </button>
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
                <span id="sr-linked-badge" style="display:none; padding:4px 10px; border-radius:20px; background:rgba(56,189,248,0.15); border:1px solid rgba(56,189,248,0.4); color:#38bdf8; font-size:0.8rem; font-weight:800;"></span>
                <button type="button" class="sr-mode-btn" style="padding:5px 12px; font-size:0.8rem;" onclick="onSuccessNewInvoice()">
                    ✨ مرتجع جديد
                </button>
            </div>
        </div>

        <!-- --- COLLAPSIBLE HUB DRAWER (فواتير المبيعات القابلة للاسترداد / سجل المرتجعات) --- -->
        <div class="sr-hub-drawer" id="sr-hub-drawer">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:12px; flex-wrap:wrap;">
                <h3 id="sr-hub-title" style="margin:0; font-size:1rem; font-weight:900; color:#38bdf8;">🔍 اختر فاتورة مبيعات لاسترداد بضاعتها (كلياً أو جزئياً)</h3>
                <div style="display:flex; align-items:center; gap:8px; flex:1; max-width:420px;">
                    <input type="text" class="ctrl-input" id="sr-hub-search" placeholder="ابحث برقم الفاتورة، اسم العميل، أو الصنف..." oninput="renderSalesReturnHubTable()" style="flex:1; padding:6px 12px; font-size:0.85rem;">
                    <button type="button" class="btn btn-ghost" style="padding:6px 12px;" onclick="toggleSalesReturnHub('editor')">✕ إغلاق</button>
                </div>
            </div>
            <div style="max-height:320px; overflow-y:auto; border-radius:10px; border:1px solid rgba(255,255,255,0.08);">
                <table class="sr-hub-table">
                    <thead id="sr-hub-thead"></thead>
                    <tbody id="sr-hub-tbody"></tbody>
                </table>
            </div>
        </div>

        <!-- --- 2. HEADER SECTION (Two Columns) --- -->
        <div class="header-grid">
            <!-- Right Column: Basic Return Data -->
            <div class="panel" id="invoice-data-panel" style="z-index: 60;">
                <div class="panel-title">بيانات مرتجع المبيعات واسترداد البضائع</div>
                <div class="header-form">
                    <div class="ctrl-group">
                        <label class="label">اسم العميل (المسترد منه)</label>
                        <div class="custom-dropdown">
                            <div class="custom-dropdown-input-wrap">
                                <input type="text" class="ctrl-input" id="hdr-customer-search" placeholder="ابحث عن اسم العميل..." onfocus="showCustomerDropdown()" onblur="hideCustomerDropdownDelayed()" oninput="filterCustomerDropdown()" style="padding-left: 95px !important;">
                                <button type="button" id="hdr-customer-ledger-btn" onclick="openGeneralLedgerForAccount(document.getElementById('hdr-customer').value)" class="crystal-btn-sm btn-blue-glass" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); z-index: 5; font-size: 0.8rem; padding: 4px 8px; height: 32px; display: none;" title="دفتر الأستاذ العام">📖 دفتر الأستاذ</button>
                                <input type="hidden" id="hdr-customer" onchange="onCustomerChange()">
                                <div class="custom-dropdown-list" id="customer-dropdown-list"></div>
                            </div>
                            <button class="btn-icon-add" type="button" onclick="openModal('add-customer-modal')" title="إضافة عميل جديد">+</button>
                        </div>
                    </div>

                    <div class="ctrl-group">
                        <label class="label">الفاتورة الأصلية المرجعية</label>
                        <div style="display:flex; gap:6px;">
                            <input type="text" class="ctrl-input" id="hdr-orig-inv-no" placeholder="رقم الفاتورة الأصلية (اختياري)..." style="flex:1;">
                            <button type="button" class="btn btn-ghost" onclick="toggleSalesReturnHub('invoices')" title="اختيار من فواتير المبيعات" style="padding:0 10px; font-size:0.8rem; white-space:nowrap; border:1px solid rgba(56,189,248,0.4); color:#38bdf8;">🔍 استدعاء</button>
                        </div>
                    </div>

                    <div class="ctrl-group">
                        <label class="label">طريقة التسوية المالية للمرتجع</label>
                        <select class="ctrl-input" id="hdr-payment-method" onchange="togglePaymentAccount()">
                            <option value="credit">خصم من مديونية العميل (إشعار دائن آجل)</option>
                            <option value="cash">رد نقدي فوري للعميل (صرف من الخزينة)</option>
                            <option value="bank">تحويل بنكي مسترد للعميل</option>
                            <option value="cheque">شيك مسترد للعميل</option>
                        </select>
                    </div>

                    <div class="ctrl-group" id="payment-account-group">
                        <label class="label">حساب الصرف / الاسترداد (الخزينة أو البنك)</label>
                        <select class="ctrl-input" id="hdr-payment-account"></select>
                    </div>

                    <div class="ctrl-group" id="hdr-due-date-group" style="display: none;">
                        <label class="label" style="color: #10b981;">تاريخ التسوية / الاستحقاق</label>
                        <input type="date" class="ctrl-input" id="hdr-due-date">
                    </div>

                    <div class="ctrl-group">
                        <label class="label">سبب المرتجع / الاسترداد</label>
                        <select class="ctrl-input" id="hdr-return-reason">
                            <option value="تلف أو عيب مصنعي">تلف أو عيب مصنعي</option>
                            <option value="عدم مطابقة المواصفات">عدم مطابقة المواصفات</option>
                            <option value="فائض عن حاجة العميل">فائض عن حاجة العميل</option>
                            <option value="خطأ في الفوترة أو التسعير">خطأ في الفوترة أو التسعير</option>
                            <option value="انتهاء صلاحية / استبدال">انتهاء صلاحية / استبدال</option>
                            <option value="أخرى">أخرى (توضح في البيان)</option>
                        </select>
                    </div>

                    <div class="ctrl-group">
                        <label class="label">حالة البضاعة المستردة</label>
                        <select class="ctrl-input" id="hdr-return-condition">
                            <option value="good">سليمة — تضاف للمخزون الصالح ✅</option>
                            <option value="damaged">تالفة / معيبة — فحص ومراجعة ⚠️</option>
                        </select>
                    </div>

                    <div class="ctrl-group">
                        <label class="label">المخزن المستلم للبضاعة المستردة</label>
                        <select class="ctrl-input" id="hdr-warehouse" onchange="onMainWarehouseChange()"></select>
                    </div>

                    <div class="ctrl-group">
                        <label class="label">العملة</label>
                        <select class="ctrl-input system-currency-select" id="hdr-currency" onchange="document.getElementById('hdr-exchange-rate').disabled = false; document.getElementById('hdr-exchange-rate').value = (this.value === 'SDG' || this.value === 'USD') ? (window.SYSTEM_USD_RATE || 5999) : (typeof window.getExchangeRateForCurrency === 'function' ? window.getExchangeRateForCurrency(this.value) : ''); recalcAll();">
                            <option value="SDG">جنيه سوداني محلي (SDG)</option>
                            <option value="USD">دولار أمريكي أجنبي (USD)</option>
                            <option value="SAR">ريال سعودي أجنبي (SAR)</option>
                            <option value="AED">درهم إماراتي أجنبي (AED)</option>
                            <option value="EGP">جنيه مصري أجنبي (EGP)</option>
                        </select>
                    </div>

                    <div class="ctrl-group">
                        <label class="label">سعر الصرف (مقابل المحلي)</label>
                        <input type="number" class="ctrl-input" id="hdr-exchange-rate" value="<?php echo htmlspecialchars((string)($systemUsdRate ?? 5999)); ?>" placeholder="سعر الصرف" oninput="this.dataset.userEdited='1'; recalcAll()">
                    </div>

                    <div class="ctrl-group">
                        <label class="label">مركز التكلفة</label>
                        <select class="ctrl-input" id="hdr-cost-center">
                            <option value="cc-001">الإدارة العامة</option>
                            <option value="cc-002">فرع السوق</option>
                        </select>
                    </div>

                    <div class="ctrl-group ctrl-full">
                        <label class="label">البيان / تفاصيل الاسترداد</label>
                        <input type="text" class="ctrl-input" id="hdr-description" placeholder="اكتب شرح أو تفاصيل إشعار الدائن ومرتجع المبيعات...">
                    </div>
                </div>
            </div>

            <!-- Left Column: Customer Financial Status -->
            <div class="panel financial-panel" id="financial-panel">
                <div class="panel-title">المركز المالي للعميل وأثر المرتجع</div>
                <div class="fin-grid">
                    <div class="fin-card">
                        <div class="fin-label">رصيد الدفتر الحالي</div>
                        <div class="fin-value" id="fin-ledger">0</div>
                    </div>
                    <div class="fin-card">
                        <div class="fin-label">الشيكات المؤجلة</div>
                        <div class="fin-value" id="fin-checks">0</div>
                    </div>
                    <div class="fin-card warn">
                        <div class="fin-label">إجمالي المديونية الحالية</div>
                        <div class="fin-value" id="fin-total-debt">0</div>
                    </div>
                    <div class="fin-card success">
                        <div class="fin-label">سقف الائتمان المعتمد</div>
                        <div class="fin-value" id="fin-credit-limit">0</div>
                    </div>
                    <div class="fin-card highlight">
                        <div class="fin-label">المديونية بعد خصم المرتجع</div>
                        <div class="fin-value" id="fin-remaining">0</div>
                    </div>
                </div>
                <div class="fin-status" id="fin-status-msg">
                    <span class="status-dot neutral"></span> جاهز لتسجيل مرتجع مبيعات واسترداد البضاعة للمخزن
                </div>
            </div>
        </div>
<!-- --- 3. DATA GRID (Invoice Items Table) --- -->
        <div class="panel" id="items-panel" style="z-index: 50;">
            <div class="panel-header-row" style="display: flex; align-items: center;">
                <div class="panel-title">بنود الفاتورة</div>
                
                <!-- Quick Add Item Box -->
                <div class="quick-add-box" style="flex: 1; max-width: 350px; margin-right: 20px; position: relative; z-index: 99999;">
                    <input type="text" class="g-input" id="quick-item-search" placeholder="ابحث بالاسم، الكود، أو باركود الأصناف..."
                        style="background: rgba(56,189,248,0.1); border-color: rgba(56,189,248,0.4); color: var(--text-primary);"
                        onfocus="this.select(); showQuickItemDropdown()" 
                        onblur="hideQuickItemDropdownDelayed()" 
                        oninput="filterQuickItemDropdown()" autocomplete="new-password">
                    <div class="custom-dropdown-list" id="quick-item-dropdown-list" style="text-align:right;">
                        <!-- populated by JS -->
                    </div>
                </div>

                <button type="button" class="btn btn-primary btn-sm" onclick="addRow()" id="add-row-btn" style="margin-right: auto;">
                    <span>+</span> إضافة صنف للمرتجع
                </button>
            </div>

            <!-- Desktop Table -->
            <div class="grid-scroll-wrap">
                <table class="pos-grid" id="pos-grid">
                    <thead>
                        <tr>
                            <th class="th-num">#</th>
                            <th class="th-item">الصنف</th>
                            <th class="th-unit">الوحدة</th>
                            <th class="th-factor">المعامل</th>
                            <th class="th-qty">الكمية</th>
                            <th class="th-price">السعر</th>
                            <th class="th-baseqty">العدد</th>

                            <th class="th-avail" style="color:#10b981;">الرصيد المتاح</th>
                            <th class="th-wh">المخزن</th>
                            <th class="th-total">الإجمالي</th>
                            <th class="th-del"></th>
                        </tr>
                    </thead>
                    <tbody id="grid-body"></tbody>
                                        <tfoot id="grid-foot">
                        <!-- Transport -->
                        <tr class="tot-row" id="row-tot-transport" style="display: none; background: rgba(249, 115, 22, 0.05);">
                            <td colspan="5" style="border: none;"></td>
                            <td colspan="3" style="text-align: left; vertical-align: middle; padding-right: 15px; border: none; border-bottom: 1px dashed rgba(249, 115, 22, 0.3);">
                                <span style="color: #f97316; font-size: 1.1rem; font-weight: bold;">الترحيل</span>
                            </td>
                            <td colspan="2" style="padding: 4px; border: none; border-bottom: 1px dashed rgba(249, 115, 22, 0.3);">
                                <div style="display: flex; gap: 10px;">
                                    <input type="text" inputmode="decimal" class="v-input tot-input amount" id="t-transport" value="0" onfocus="this.select()" oninput="if(typeof syncFc==='function')syncFc('transport')" onblur="this.value=fmtNum(parseNum(this.value)); if(typeof recalcAll==='function')recalcAll();" style="flex: 1; text-align: center; background: rgba(249, 115, 22, 0.1); border: 1px solid rgba(249, 115, 22, 0.4); border-radius: 4px; color: #fff; font-size: 1.6rem; font-weight: bold;">
                                    <input type="text" inputmode="decimal" class="v-input tot-input amount hide-if-sdg" id="t-transport-fc" value="0" onfocus="this.select()" oninput="if(typeof syncLocal==='function')syncLocal('transport')" onblur="this.value=fmtNum(parseNum(this.value)); if(typeof recalcAll==='function')recalcAll();" style="flex: 1; text-align: center; background: rgba(56, 189, 248, 0.1); border: 1px solid rgba(56, 189, 248, 0.4); border-radius: 4px; color: #fff; font-size: 1.2rem; font-weight: bold;">
                                </div>
                            </td>
                            <td style="border: none;"></td>
                        </tr>
                        <!-- Labor -->
                        <tr class="tot-row" id="row-tot-labor" style="display: none; background: rgba(249, 115, 22, 0.05);">
                            <td colspan="5" style="border: none;"></td>
                            <td colspan="3" style="text-align: left; vertical-align: middle; padding-right: 15px; border: none; border-bottom: 1px dashed rgba(249, 115, 22, 0.3);">
                                <span style="color: #f97316; font-size: 1.1rem; font-weight: bold;">العمالة</span>
                            </td>
                            <td colspan="2" style="padding: 4px; border: none; border-bottom: 1px dashed rgba(249, 115, 22, 0.3);">
                                <div style="display: flex; gap: 10px;">
                                    <input type="text" inputmode="decimal" class="v-input tot-input amount" id="t-labor" value="0" onfocus="this.select()" oninput="if(typeof syncFc==='function')syncFc('labor')" onblur="this.value=fmtNum(parseNum(this.value)); if(typeof recalcAll==='function')recalcAll();" style="flex: 1; text-align: center; background: rgba(249, 115, 22, 0.1); border: 1px solid rgba(249, 115, 22, 0.4); border-radius: 4px; color: #fff; font-size: 1.6rem; font-weight: bold;">
                                    <input type="text" inputmode="decimal" class="v-input tot-input amount hide-if-sdg" id="t-labor-fc" value="0" onfocus="this.select()" oninput="if(typeof syncLocal==='function')syncLocal('labor')" onblur="this.value=fmtNum(parseNum(this.value)); if(typeof recalcAll==='function')recalcAll();" style="flex: 1; text-align: center; background: rgba(56, 189, 248, 0.1); border: 1px solid rgba(56, 189, 248, 0.4); border-radius: 4px; color: #fff; font-size: 1.2rem; font-weight: bold;">
                                </div>
                            </td>
                            <td style="border: none;"></td>
                        </tr>
                        <!-- Additions -->
                        <tr class="tot-row" id="row-tot-additions" style="display: none; background: rgba(234, 179, 8, 0.05);">
                            <td colspan="5" style="border: none;"></td>
                            <td colspan="3" style="text-align: left; vertical-align: middle; padding-right: 15px; border: none; border-bottom: 1px dashed rgba(234, 179, 8, 0.3);">
                                <span style="color: #eab308; font-size: 1.1rem; font-weight: bold;">إضافات</span>
                            </td>
                            <td colspan="2" style="padding: 4px; border: none; border-bottom: 1px dashed rgba(234, 179, 8, 0.3);">
                                <div style="display: flex; gap: 10px;">
                                    <input type="text" inputmode="decimal" class="v-input tot-input amount" id="addition-amt" value="0" onfocus="this.select()" oninput="if(typeof syncFc==='function')syncFc('additions')" onblur="this.value=fmtNum(parseNum(this.value)); if(typeof recalcAll==='function')recalcAll();" style="flex: 1; text-align: center; background: rgba(234, 179, 8, 0.1); border: 1px solid rgba(234, 179, 8, 0.4); border-radius: 4px; color: #fff; font-size: 1.6rem; font-weight: bold;">
                                    <input type="text" inputmode="decimal" class="v-input tot-input amount hide-if-sdg" id="addition-amt-fc" value="0" onfocus="this.select()" oninput="if(typeof syncLocal==='function')syncLocal('additions')" onblur="this.value=fmtNum(parseNum(this.value)); if(typeof recalcAll==='function')recalcAll();" style="flex: 1; text-align: center; background: rgba(56, 189, 248, 0.1); border: 1px solid rgba(56, 189, 248, 0.4); border-radius: 4px; color: #fff; font-size: 1.2rem; font-weight: bold;">
                                </div>
                            </td>
                            <td style="border: none;"></td>
                        </tr>
                        <!-- Tax -->
                        <tr class="tot-row" id="row-tot-tax" style="display: none; background: rgba(239, 68, 68, 0.05);">
                            <td colspan="5" style="border: none;"></td>
                            <td colspan="3" style="text-align: left; vertical-align: middle; padding-right: 15px; border: none; border-bottom: 1px dashed rgba(239, 68, 68, 0.3);">
                                <span style="color: #ef4444; font-size: 1.1rem; font-weight: bold;">ضريبة</span>
                            </td>
                            <td colspan="2" style="padding: 4px; border: none; border-bottom: 1px dashed rgba(239, 68, 68, 0.3);">
                                <div style="display: flex; gap: 10px;">
                                    <input type="text" inputmode="decimal" class="v-input tot-input amount" id="tax-amt" value="0" onfocus="this.select()" oninput="if(typeof syncFc==='function')syncFc('tax')" onblur="this.value=fmtNum(parseNum(this.value)); if(typeof recalcAll==='function')recalcAll();" style="flex: 1; text-align: center; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.4); border-radius: 4px; color: #fff; font-size: 1.6rem; font-weight: bold;">
                                    <input type="text" inputmode="decimal" class="v-input tot-input amount hide-if-sdg" id="tax-amt-fc" value="0" onfocus="this.select()" oninput="if(typeof syncLocal==='function')syncLocal('tax')" onblur="this.value=fmtNum(parseNum(this.value)); if(typeof recalcAll==='function')recalcAll();" style="flex: 1; text-align: center; background: rgba(56, 189, 248, 0.1); border: 1px solid rgba(56, 189, 248, 0.4); border-radius: 4px; color: #fff; font-size: 1.2rem; font-weight: bold;">
                                </div>
                            </td>
                            <td style="border: none;"></td>
                        </tr>
                        <!-- Discount -->
                        <tr class="tot-row" id="row-tot-discount" style="display: none; background: rgba(34, 197, 94, 0.05);">
                            <td colspan="5" style="border: none;"></td>
                            <td colspan="3" style="text-align: left; vertical-align: middle; padding-right: 15px; border: none; border-bottom: 1px dashed rgba(34, 197, 94, 0.3);">
                                <span style="color: #22c55e; font-size: 1.1rem; font-weight: bold;">خصم</span>
                            </td>
                            <td colspan="2" style="padding: 4px; border: none; border-bottom: 1px dashed rgba(34, 197, 94, 0.3);">
                                <div style="display: flex; gap: 10px;">
                                    <input type="text" inputmode="decimal" class="v-input tot-input amount" id="discount-amt" value="0" onfocus="this.select()" oninput="if(typeof syncFc==='function')syncFc('discount')" onblur="this.value=fmtNum(parseNum(this.value)); if(typeof recalcAll==='function')recalcAll();" style="flex: 1; text-align: center; background: rgba(34, 197, 94, 0.1); border: 1px solid rgba(34, 197, 94, 0.4); border-radius: 4px; color: #fff; font-size: 1.6rem; font-weight: bold;">
                                    <input type="text" inputmode="decimal" class="v-input tot-input amount hide-if-sdg" id="discount-amt-fc" value="0" onfocus="this.select()" oninput="if(typeof syncLocal==='function')syncLocal('discount')" onblur="this.value=fmtNum(parseNum(this.value)); if(typeof recalcAll==='function')recalcAll();" style="flex: 1; text-align: center; background: rgba(56, 189, 248, 0.1); border: 1px solid rgba(56, 189, 248, 0.4); border-radius: 4px; color: #fff; font-size: 1.2rem; font-weight: bold;">
                                </div>
                            </td>
                            <td style="border: none;"></td>
                        </tr>

                        <!-- Spacer -->
                        <tr>
                            <td colspan="11" style="border: none; height: 10px;"></td>
                        </tr>
                        
                        <!-- Grand Total -->
                        <tr id="row-grand-total" style="background: rgba(15, 23, 42, 0.9);">
                            <td colspan="5" style="border: none;"></td>
                            <td colspan="3" style="text-align: left; vertical-align: middle; padding-right: 15px; border: none;">
                                <span id="lbl-grand-dynamic" style="color: #fff; font-size: 1.4rem; font-weight: 900;">الإجمالي الكلي:</span>
                            </td>
                            <td colspan="2" style="padding: 10px 4px; border: none;">
                                <div style="display: flex; gap: 10px; align-items: center;">
                                    <span class="val amount" id="t-grand-dynamic-loc" style="flex: 1; display: block; width: 100%; font-size: 1.8rem; font-weight: 900; color: #ffffff !important; text-align: center; padding: 8px 0; background: rgba(255, 255, 255, 0.05); border-radius: 6px;">0</span>
                                    <span class="val amount hide-if-sdg" id="t-grand-dynamic-fc" style="flex: 1; display: block; width: 100%; font-size: 1.4rem; font-weight: 900; color: #10b981 !important; text-align: center; padding: 8px 0; background: rgba(16, 185, 129, 0.1); border-radius: 6px;">0</span>
                                </div>
                            </td>
                            <td style="border: none;"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Mobile Cards -->
            <div class="mobile-cards" id="mobile-cards"></div>

            <!-- Empty State -->
            <div class="empty-state" id="empty-state">
                <div class="empty-icon">🛒</div>
                <p>لا توجد أصناف مضافة حتى الآن</p>
                <span class="empty-hint">اضغط <strong>"+ إضافة"</strong> أو <kbd>Ctrl+N</kbd></span>
            </div>
        </div>

        <div id="inline-totals-container" style="margin-top: 15px; display: flex; justify-content: space-between; align-items: flex-start; background: rgba(15, 23, 42, 0.4); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 12px; padding: 15px;">
            <div id="toggles-area" style="display: flex; gap: 8px; flex-wrap: wrap;">
                <button type="button" class="tot-toggle-btn" onclick="toggleTotRow('transport')" id="btn-toggle-transport">🚚 ترحيل</button>
                <button type="button" class="tot-toggle-btn" onclick="toggleTotRow('labor')" id="btn-toggle-labor">👷‍♂️ عمالة</button>
                <button type="button" class="tot-toggle-btn" onclick="toggleTotRow('additions')" id="btn-toggle-additions">➕ إضافات</button>
                <button type="button" class="tot-toggle-btn" onclick="toggleTotRow('tax')" id="btn-toggle-tax">💰 ضريبة</button>
                <button type="button" class="tot-toggle-btn" onclick="toggleTotRow('discount')" id="btn-toggle-discount">➖ خصم</button>
            </div>
            
            <div class="ctrl-group" style="min-width: 300px; max-width: 400px; flex: 1; margin-top: 0;">
                <label class="label">ملاحظات إضافية</label>
                <textarea class="ctrl-input ctrl-textarea" id="inv-notes" rows="2" placeholder="اكتب أي ملاحظات إضافية هنا..."></textarea>
            </div>
        </div>

        <!-- --- STICKY FOOTER --- -->
        <div class="sticky-footer">
            <div class="footer-total">
                <span class="ft-label">إجمالي قيمة الاسترداد (إشعار دائن):</span>
                <span class="ft-value" id="footer-grand">0</span>
            </div>
            <div class="footer-actions" style="display:flex; gap:8px; flex-wrap:wrap;">
                <button type="button" class="btn btn-ghost" style="color: #f87171; border: 1px solid rgba(239,68,68,0.25);" onclick="confirmDeleteTransaction()">🗑️ حذف المرتجع</button>
                <button type="button" class="btn btn-ghost" onclick="saveDraft()">💾 حفظ مسودة</button>
                <button type="button" class="btn btn-ghost" style="color: #38bdf8; border: 1px solid rgba(56,189,248,0.3);" onclick="printSalesReturnCreditNote()">🖨️ طباعة إشعار دائن</button>
                <button type="button" class="btn btn-ghost" style="color: #34d399; border: 1px solid rgba(16,185,129,0.3);" onclick="shareSalesReturnWhatsApp()">📲 إشعار واتساب</button>
                <button type="button" class="btn btn-success" onclick="submitInvoice()">✓ اعتماد المرتجع واسترداد البضاعة</button>
            </div>
        </div>
    </div>

    <!-- Modal: Add New Customer -->
    <div class="modal-overlay" id="add-customer-modal">
        <div class="modal-card" style="max-width:440px;">
            <div class="modal-header">
                <h3>👤 إضافة عميل جديد</h3>
                <button type="button" class="modal-close" onclick="closeModal('add-customer-modal')">✕</button>
            </div>
            <div class="modal-body" style="display:flex; flex-direction:column; gap:12px;">
                <div class="ctrl-group">
                    <label class="label">اسم العميل</label>
                    <input type="text" class="ctrl-input" id="new-cust-name" placeholder="الاسم الكامل للعميل...">
                </div>
                <div class="ctrl-group">
                    <label class="label">رقم الهاتف (واتساب)</label>
                    <input type="text" class="ctrl-input" id="new-cust-phone" placeholder="09xxxxxxxx">
                </div>
                <div class="ctrl-group">
                    <label class="label">سقف الائتمان المسموح</label>
                    <input type="number" class="ctrl-input" id="new-cust-credit" value="0" placeholder="0">
                </div>
            </div>
            <div class="modal-footer" style="display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" class="btn btn-ghost" onclick="closeModal('add-customer-modal')">إلغاء</button>
                <button type="button" class="btn btn-primary" onclick="addNewCustomer()">✓ حفظ العميل</button>
            </div>
        </div>
    </div>

    <script defer src="js/localforage.min.js"></script>
    <script defer src="js/app.js?v=<?php echo filemtime('js/app.js'); ?>"></script>
    <script defer src="js/print-engine.js?v=<?php echo file_exists('js/print-engine.js') ? filemtime('js/print-engine.js') : '1.0.0'; ?>"></script>
    <script defer src="js/sales-invoice.js?v=<?php echo file_exists('js/sales-invoice.js') ? filemtime('js/sales-invoice.js') : '1.0.0'; ?>"></script>
</body>
</html>
