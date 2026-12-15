<?php
if (!headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() <= 1 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }
$page_title = 'السيطرة (AL-SAYTARA) — عقود وباقات المؤسسة والترقية الذكية 2027';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link rel="stylesheet" href="css/local-fonts.css?v=2027">
    <link rel="stylesheet" href="css/theme.css?v=neon2">
    <link rel="stylesheet" href="css/components.css?v=neon2">
    <link rel="stylesheet" href="css/all.min.css?v=2027">
    <style>
        body { font-family: 'Cairo', 'Tajawal', sans-serif !important; margin: 0; padding: 0 0 110px 0; min-height: 100vh; overflow-x: hidden; }
        :root:not(.light-theme) body { background: #010308 !important; color: #ffffff !important; }
        :root.light-theme body { background: var(--lt-bg, #f4efe6) !important; color: #120500 !important; }
        .pkg-shell { max-width: 1580px; margin: 14px auto; padding: 0 14px; box-sizing: border-box; }
        .pkg-card { border-radius: 16px; padding: 18px 20px; margin-bottom: 16px; border: 2px solid rgba(56,189,248,0.28); background: #152342; box-shadow: 0 10px 28px rgba(0,0,0,0.35); }
        :root.light-theme .pkg-card { background: var(--lt-card, #ffffff) !important; border-color: var(--lt-border, #c8b69e) !important; color: #120500 !important; box-shadow: 0 6px 18px rgba(0,0,0,0.06); }
        .pkg-hero-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px; margin-top: 12px; }
        .pkg-stat-box { padding: 12px 14px; border-radius: 12px; border: 1.5px solid rgba(56,189,248,0.3); background: rgba(11,17,32,0.75); }
        :root.light-theme .pkg-stat-box { background: #ffffff; border-color: var(--lt-border, #c8b69e); }
        .pkg-stat-lbl { font-size: 0.8rem; opacity: 0.8; font-weight: 800; }
        .pkg-stat-val { font-size: 1.25rem; font-weight: 900; margin-top: 4px; color: #38bdf8; }
        :root.light-theme .pkg-stat-val { color: #0369a1; }
        .pkg-controls-bar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; }
        .pkg-pill-btn { padding: 8px 16px; border-radius: 10px; border: 2px solid rgba(56,189,248,0.35); background: #0b1120; color: #fff; font-weight: 900; cursor: pointer; font-family: inherit; transition: 0.15s; }
        .pkg-pill-btn.active { background: linear-gradient(135deg, #0284c7, #2563eb); border-color: #38bdf8; color: #fff; }
        :root.light-theme .pkg-pill-btn { background: #ffffff; color: #120500; border-color: var(--lt-border, #b8a287); }
        :root.light-theme .pkg-pill-btn.active { background: linear-gradient(135deg, #0284c7, #1d4ed8); color: #ffffff; }
        .pkg-input { padding: 10px 14px; border-radius: 10px; border: 2px solid rgba(56,189,248,0.35); background: #0b1120; color: #fff; font-weight: 900; font-family: inherit; }
        :root.light-theme .pkg-input { background: #ffffff; color: #000000; border-color: var(--lt-border, #b8a287); }
        .pkg-table-wrap { overflow-x: auto; border-radius: 14px; border: 2px solid rgba(56,189,248,0.32); }
        :root.light-theme .pkg-table-wrap { border-color: var(--lt-border, #b8a287); }
        .pkg-matrix { width: 100%; border-collapse: collapse; min-width: 980px; }
        .pkg-matrix th, .pkg-matrix td { padding: 12px 10px; text-align: center; vertical-align: middle; border-bottom: 1px solid rgba(148,163,184,0.22); border-left: 1px solid rgba(148,163,184,0.14); font-size: 0.96rem; font-weight: 800; line-height: 1.5; color: #ffffff; }
        :root.light-theme .pkg-matrix th, :root.light-theme .pkg-matrix td { color: #120500; }
        .pkg-matrix thead th { position: sticky; top: 0; z-index: 5; background: #0b1120; color: #ffffff; padding: 15px 10px; font-weight: 900; vertical-align: middle; }
        :root.light-theme .pkg-matrix thead th { background: #efe7da; color: #120500; border-bottom: 2px solid var(--lt-border, #b8a287); }
        .pkg-matrix td.feat-col { text-align: right; min-width: 300px; padding-right: 16px; font-size: 0.97rem; font-weight: 800; color: #ffffff; }
        :root.light-theme .pkg-matrix td.feat-col { color: #120500; }
        .pkg-sec-row td { background: linear-gradient(90deg, rgba(56,189,248,0.20), rgba(15,23,42,0.90)) !important; color: #e0f2fe !important; text-align: right !important; font-size: 1.04rem !important; font-weight: 900 !important; padding: 12px 16px !important; letter-spacing: 0.1px; }
        :root.light-theme .pkg-sec-row td { background: linear-gradient(90deg, #dbeafe, #f1f5f9) !important; color: #0c4a6e !important; }
        .pkg-tier-col-active { background: rgba(125,211,252,0.12) !important; box-shadow: inset 0 0 0 1.5px rgba(125,211,252,0.45); }
        .pkg-tier-title { font-size: 1.04rem; font-weight: 900; color: #ffffff; text-align: center; }
        .pkg-tier-title.is-gold { color: #fcd34d; }
        .pkg-tier-title.is-sky { color: #7dd3fc; }
        :root.light-theme .pkg-tier-title { color: #120500; }
        :root.light-theme .pkg-tier-title.is-gold { color: #b45309; }
        :root.light-theme .pkg-tier-title.is-sky { color: #0369a1; }
        .pkg-val-pill { display: inline-block; padding: 4px 10px; border-radius: 8px; font-weight: 800; font-size: 0.9rem; color: #ffffff; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.22); white-space: nowrap; }
        .pkg-val-pill.is-gold { color: #fde68a; background: rgba(251,191,36,0.12); border-color: rgba(251,191,36,0.4); }
        .pkg-val-pill.is-sky { color: #bae6fd; background: rgba(56,189,248,0.12); border-color: rgba(125,211,252,0.4); }
        :root.light-theme .pkg-val-pill { color: #120500; background: #f8fafc; border-color: #cbd5e1; }
        :root.light-theme .pkg-val-pill.is-gold { color: #92400e; background: #fef3c7; border-color: #f59e0b; }
        :root.light-theme .pkg-val-pill.is-sky { color: #075985; background: #e0f2fe; border-color: #38bdf8; }
        .cell-ok { color: #ffffff; font-weight: 900; font-size: 0.93rem; }
        :root.light-theme .cell-ok { color: #065f46; }
        .cell-no { color: rgba(255,255,255,0.42); font-weight: 700; font-size: 0.9rem; }
        :root.light-theme .cell-no { color: rgba(18,5,0,0.4); }
        .cell-ave { display: inline-flex; align-items: center; justify-content: center; gap: 5px; padding: 4px 10px; border-radius: 8px; background: rgba(251,191,36,0.14); border: 1.5px solid #fcd34d; color: #fde68a; cursor: pointer; font-weight: 900; font-size: 0.86rem; white-space: nowrap; }
        :root.light-theme .cell-ave { background: #fef3c7; color: #92400e; border-color: #d97706; }
        .pkg-counter-box { display: inline-flex; align-items: center; gap: 6px; background: rgba(0,0,0,0.3); padding: 4px 8px; border-radius: 8px; border: 1.5px solid rgba(125,211,252,0.4); }
        :root.light-theme .pkg-counter-box { background: #f8fafc; }
        .pkg-cnt-btn { width: 28px; height: 28px; border-radius: 6px; border: none; background: #0284c7; color: #fff; font-weight: 900; cursor: pointer; }
        .pkg-sticky-footer { position: fixed; bottom: 0; left: 0; right: 0; z-index: 9990; background: rgba(11,17,32,0.97); backdrop-filter: blur(12px); border-top: 2.5px solid #fcd34d; padding: 10px 16px; box-shadow: 0 -10px 30px rgba(0,0,0,0.55); }
        :root.light-theme .pkg-sticky-footer { background: rgba(255,255,255,0.98); color: #120500; border-top-color: #d97706; }
        .pkg-footer-inner { max-width: 1580px; margin: 0 auto; display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 12px; }
        #pkg-footer-tier-chips { display: flex; gap: 8px; flex-wrap: wrap; align-items: stretch; justify-content: center; }
        .pkg-tier-chip { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2px; padding: 7px 14px; border-radius: 10px; border: 1.5px solid rgba(255,255,255,0.28); background: rgba(255,255,255,0.05); cursor: pointer; text-align: center; min-width: 118px; transition: 0.15s; white-space: nowrap; }
        .pkg-tier-chip.selected { border-color: #fcd34d; background: rgba(251,191,36,0.18); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(251,191,36,0.22); }
        :root.light-theme .pkg-tier-chip { background: #f8fafc; border-color: #cbd5e1; color: #120500; }
        .pkg-tier-chip-name { font-size: 0.86rem; font-weight: 900; color: #ffffff; text-align: center; }
        .pkg-tier-chip-name.is-gold { color: #fcd34d; }
        .pkg-tier-chip-name.is-sky { color: #7dd3fc; }
        :root.light-theme .pkg-tier-chip-name { color: #120500; }
        :root.light-theme .pkg-tier-chip-name.is-gold { color: #b45309; }
        :root.light-theme .pkg-tier-chip-name.is-sky { color: #0369a1; }
        .pkg-tier-chip-price { font-size: 0.94rem; font-weight: 900; color: #ffffff; text-align: center; }
        :root.light-theme .pkg-tier-chip-price { color: #120500; }
        .pkg-saas-toggle-btn { margin-right: 6px; padding: 2px 8px; border-radius: 7px; border: 1px solid rgba(125,211,252,0.5); background: rgba(56,189,248,0.16); color: #e0f2fe; font-size: 0.76rem; font-weight: 900; cursor: pointer; font-family: inherit; }
        .pkg-saas-toggle-btn.is-open { background: rgba(16,185,129,0.24); border-color: #34d399; color: #ffffff; }
        .pkg-saas-toggle-btn.is-locked { background: rgba(244,63,94,0.22); border-color: #fda4af; color: #ffe4e6; }
        .pkg-cta-btn { border: none; padding: 10px 18px; border-radius: 10px; font-weight: 900; cursor: pointer; font-family: inherit; font-size: 0.94rem; display: inline-flex; align-items: center; justify-content: center; gap: 6px; }
        @media print { .pkg-sticky-footer, .no-print, header, .global-sidebar { display: none !important; } body { background: #fff !important; color: #000 !important; padding: 0 !important; } .pkg-card { border: 1px solid #999 !important; box-shadow: none !important; background: #fff !important; color: #000 !important; } }
    </style>
</head>
<body>
    <?php if (empty($_GET['saas_embed'])) { $header_theme_class = 'header-theme-settings'; include 'includes/header.php'; } ?>

    <div class="pkg-shell">
        <div id="pkg-saas-tenant-control-bar" style="display:none; margin-bottom:14px; padding:12px 16px; border-radius:14px; border:2px solid #fcd34d; background:linear-gradient(135deg, rgba(251,191,36,0.14), rgba(15,23,42,0.92));"></div>
        <!-- 1. Active Organization Contract Card -->
        <div class="pkg-card" style="border-color: #fbbf24;">
            <div class="pkg-controls-bar">
                <div>
                    <h1 style="margin:0; font-size:1.45rem; font-weight:900; display:flex; align-items:center; gap:10px;">
                        <span>👑 عقود وباقات «السيطرة» العالمية 2027</span>
                        <span id="pkg-active-tier-badge" style="background:linear-gradient(135deg,#059669,#10b981);color:#fff;padding:3px 14px;border-radius:20px;font-size:0.88rem;">جاري فحص العقد...</span>
                    </h1>
                    <p style="margin:4px 0 0; font-size:0.9rem; opacity:0.85;">استعرض خصائص باقتك الحالية، قارن الباقات الست، أضف الميزات المفردة (Ave.) أو العدادات، ورقّ مؤسستك فوراً</p>
                </div>
                <div class="no-print" style="display:flex; gap:8px; flex-wrap:wrap;">
                    <a href="magaiees_unified_dashboard.php" class="pkg-pill-btn" style="text-decoration:none;">🏠 لوحة القيادة</a>
                    <a href="enterprise-suite-2027.php" class="pkg-pill-btn" style="text-decoration:none;border-color:#fbbf24;">🏛️ الوحدات المؤسسية الجديدة</a>
                    <a href="users-roles.php" class="pkg-pill-btn" style="text-decoration:none;">🛡️ استوديو الصلاحيات</a>
                </div>
            </div>
            <div class="pkg-hero-grid" id="pkg-contract-summary-grid"></div>
            <div id="pkg-pending-upgrades-bar" style="margin-top:10px;"></div>
        </div>

        <!-- 2. AI Marketing & Upgrade Architect Bar -->
        <div class="pkg-card no-print" style="border-color: #8b5cf6; background: linear-gradient(135deg, rgba(124,58,237,0.14), rgba(15,23,42,0.92));">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
                <strong style="font-size:1.05rem; font-weight:900;">🤖 مستشار الترقية والتسويق الذكي بالذكاء الاصطناعي (AI Plan Architect)</strong>
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                    <button type="button" class="pkg-pill-btn" style="padding:5px 10px;font-size:0.78rem;" onclick="window.runAIPlanAdvisor('محل تجاري صغير بمخزن واحد أريد بداية سريعة')">🏪 محل ناشئ</button>
                    <button type="button" class="pkg-pill-btn" style="padding:5px 10px;font-size:0.78rem;" onclick="window.runAIPlanAdvisor('شركة توزيع جملة مواد غذائية عندي 12 مخزن و15 موظف وتواريخ صلاحية وقراءة إشعارات بنكية')">🚚 توزيع وجملة</button>
                    <button type="button" class="pkg-pill-btn" style="padding:5px 10px;font-size:0.78rem;" onclick="window.runAIPlanAdvisor('مجموعة شركات كبرى متعددة الفروع أحتاج الحارس الأمين الكامل والتصنيع والرواتب')">🏢 مجموعة كبرى</button>
                </div>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <input type="text" id="pkg-ai-prompt" class="pkg-input" style="flex:1; min-width:250px;" onkeydown="if(event.key==='Enter'){window.runAIPlanAdvisor();}" placeholder="صف نشاطك أو تحدث بالمايك (مثال: شركة مواد غذائية عندي 8 مخازن و12 موظف أحتاج تواريخ صلاحية وOCR بنكي)...">
                <button type="button" id="pkg-ai-mic-btn" class="pkg-cta-btn" style="background:linear-gradient(135deg,#0284c7,#2563eb);color:#fff;" onclick="window.startAIPlanVoice()"><i class="fa-solid fa-microphone"></i> بالصوت</button>
                <button type="button" class="pkg-cta-btn" style="background:linear-gradient(135deg,#7c3aed,#9333ea);color:#fff;" onclick="window.runAIPlanAdvisor()">⚡ رشّح لي الباقة المثالية</button>
            </div>
            <div id="pkg-ai-advisor-result" style="margin-top:8px; font-size:0.9rem; font-weight:800;"></div>
        </div>

        <!-- 3. Dual-Track Track Switcher (6 Desktop Tiers | 4 Simplified Mobile Tiers | Hybrid Bundle) -->
        <div class="pkg-card no-print">
            <div class="pkg-controls-bar" style="margin-bottom:12px; padding-bottom:12px; border-bottom:1px solid rgba(148,163,184,0.2);">
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <span style="font-weight:900;">🎛️ مسار العقد المعتمد:</span>
                    <button type="button" id="btn-dev-both" class="pkg-pill-btn active" onclick="window.setPkgDeviceEdition('both')">📱💻 الهجينة الشاملة (6 باقات: لابتوب + جوال معاً -25%)</button>
                    <button type="button" id="btn-dev-desktop_only" class="pkg-pill-btn" onclick="window.setPkgDeviceEdition('desktop_only')">💻 مسار اللابتوب فقط (6 باقات كاملة)</button>
                    <button type="button" id="btn-dev-mobile_only" class="pkg-pill-btn" onclick="window.setPkgDeviceEdition('mobile_only')">📱 مسار الجوال المبسط (4 باقات: فري • لايت • سمارت ⭐ • ألترا 👑)</button>
                </div>
                <span id="pkg-preventive-seal" style="font-size:0.82rem;font-weight:900;color:#10b981;padding:5px 12px;border-radius:20px;border:1.5px solid #10b981;background:rgba(16,185,129,0.12);">🔐 فحص حوكمة الكود: 100% مطابق</span>
            </div>
            <div class="pkg-controls-bar">
                <div id="pkg-cycles-bar" style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                    <span style="font-weight:900;">💳 مدة العقد:</span>
                    <button type="button" id="btn-cycle-monthly" class="pkg-pill-btn active" onclick="window.setPkgBillingCycle('monthly')">شهري</button>
                    <button type="button" id="btn-cycle-semiannual" class="pkg-pill-btn" onclick="window.setPkgBillingCycle('semiannual')">نصف سنوي (-10%)</button>
                    <button type="button" id="btn-cycle-annual" class="pkg-pill-btn" onclick="window.setPkgBillingCycle('annual')">سنوي (-20% 🎁)</button>
                    <button type="button" id="btn-cycle-five_years" class="pkg-pill-btn" onclick="window.setPkgBillingCycle('five_years')">5 سنوات (-45%)</button>
                    <button type="button" id="btn-cycle-perpetual" class="pkg-pill-btn" onclick="window.setPkgBillingCycle('perpetual')">👑 دائم (دفعة واحدة)</button>
                </div>
                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                    <label style="font-weight:900;">💱 العملة:
                        <select id="pkg-currency-sel" class="pkg-input" style="padding:7px 12px;" onchange="window.setPkgCurrency(this.value)">
                            <option value="USD">دولار أمريكي ($ USD)</option>
                            <option value="SAR">ريال سعودي (ر.س SAR)</option>
                            <option value="AED">درهم إماراتي (د.إ AED)</option>
                            <option value="OMR">ريال عماني (ر.ع OMR)</option>
                            <option value="EGP">جنيه مصري (ج.م EGP)</option>
                            <option value="SDG">جنيه سوداني (ج.س SDG)</option>
                        </select>
                    </label>
                    <input type="text" id="pkg-feature-search" class="pkg-input" style="padding:7px 12px; min-width:210px;" oninput="window.renderPackagesMatrixTable()" placeholder="🔍 ابحث عن ميزة أو نظام...">
                </div>
            </div>
        </div>

        <!-- 4. Interactive 6-Tier AL-SAYTARA Matrix Table -->
        <div class="pkg-card" style="padding:12px;">
            <div class="pkg-table-wrap">
                <table class="pkg-matrix" id="alsaytara-6tier-matrix"></table>
            </div>
        </div>

        <!-- 5. Metered Counters & Professional Services -->
        <div class="pkg-card">
            <h3 style="margin:0 0 12px; font-weight:900;">🔢 عدادات التوسع المفتوحة وخدمات التشغيل والتدريب (حسب المقاس)</h3>
            <div id="pkg-counters-grid" style="display:grid; grid-template-columns:repeat(auto-fit,minmax(270px,1fr)); gap:12px;"></div>
        </div>

        <!-- 5B. Modernized 9-Tier Maintenance & SLA Support Contracts -->
        <div class="pkg-card">
            <h3 style="margin:0 0 6px; font-weight:900;">🛠️ عقود الصيانة والدعم الفني وضمان استمرارية الخدمة (9 مستويات SLA مكيّفة على السيطرة)</h3>
            <p style="margin:0 0 12px; font-size:0.86rem; opacity:0.82;">اختر مستوى عقد الصيانة السنوي المناسب لمنشأتك (تحديثات سحابية، تدريب، إقفال سنة مالية، نسخ احتياطي سحابي، ودعم 24/7)</p>
            <div class="pkg-table-wrap"><table class="pkg-matrix" id="alsaytara-sla-9tier-matrix"></table></div>
        </div>
    </div>

    <!-- 6. Sticky Live Multi-Tier Bottom Comparator & Instant Upgrade Bar -->
    <div class="pkg-sticky-footer no-print">
        <div class="pkg-footer-inner">
            <div id="pkg-footer-tier-chips" style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;"></div>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <div id="pkg-selected-total-display" style="font-weight:900; font-size:1.08rem; color:#fbbf24; padding:0 8px;"></div>
                <button type="button" class="pkg-cta-btn" style="background:linear-gradient(135deg,#059669,#10b981);color:#fff;" onclick="window.submitInstantUpgradeRequest()">⚡ طلب الترقية الفورية</button>
                <button type="button" class="pkg-cta-btn" style="background:#0284c7;color:#fff;" onclick="window.print()">🖨️ طباعة العقد PDF</button>
                <button type="button" class="pkg-cta-btn" style="background:#16a34a;color:#fff;" onclick="window.sendUpgradeViaWhatsApp()">📲 واتساب</button>
            </div>
        </div>
    </div>

    <div class="toast-container" id="toast-container" style="position:fixed; top:20px; left:50%; transform:translateX(-50%); z-index:99999;"></div>
    <script defer src="js/alsaytara-packages-2027.js?v=<?php echo file_exists('js/alsaytara-packages-2027.js') ? filemtime('js/alsaytara-packages-2027.js') : '2027'; ?>"></script>
</body>
</html>
