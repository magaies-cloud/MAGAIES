<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }
$page_title = 'السيطرة (AL-SAYTARA) — عقود وباقات السيطرة الذكية 2027';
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
        *{box-sizing:border-box}
        body{font-family:'Cairo','Tajawal',sans-serif!important;margin:0;padding:0 0 120px;min-height:100vh;overflow-x:hidden}
        :root:not(.light-theme) body{background:#020612!important;color:#f8fafc!important}
        :root.light-theme body{background:var(--lt-bg,#f4efe6)!important;color:#120500!important}
        .pkg-shell{max-width:1460px;margin:14px auto;padding:0 14px}
        .pkg-card{border-radius:18px;padding:18px 20px;margin-bottom:16px;border:2px solid rgba(56,189,248,.24);background:#0f1b33;box-shadow:0 10px 26px rgba(0,0,0,.32)}
        :root.light-theme .pkg-card{background:var(--lt-card,#fff)!important;border-color:var(--lt-border,#cbb79e)!important;color:#120500!important;box-shadow:0 5px 16px rgba(0,0,0,.06)}
        .step-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:14px;padding-bottom:10px;border-bottom:1.5px solid rgba(148,163,184,.2)}
        .step-title-wrap{display:flex;align-items:center;gap:10px}
        .step-num{width:34px;height:34px;border-radius:11px;display:inline-flex;align-items:center;justify-content:center;font-weight:900;font-size:1rem;background:linear-gradient(135deg,#0284c7,#2563eb);color:#fff;flex-shrink:0;box-shadow:0 4px 12px rgba(37,99,235,.35)}
        .step-title{margin:0;font-size:1.15rem;font-weight:900}
        .step-sub{margin:2px 0 0;font-size:.82rem;opacity:.82;font-weight:700}
        .pkg-hero-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:10px;margin-top:12px}
        .pkg-stat-box{padding:11px 14px;border-radius:12px;border:1.5px solid rgba(56,189,248,.26);background:rgba(6,11,24,.75)}
        :root.light-theme .pkg-stat-box{background:#faf7f2;border-color:var(--lt-border,#cbb79e)}
        .pkg-stat-lbl{font-size:.78rem;opacity:.82;font-weight:800}
        .pkg-stat-val{font-size:1.08rem;font-weight:900;margin-top:4px;color:#38bdf8}
        :root.light-theme .pkg-stat-val{color:#0369a1}
        .pkg-pill-btn{padding:8px 14px;border-radius:10px;border:2px solid rgba(148,163,184,.32);background:#081022;color:#f8fafc;font-weight:900;cursor:pointer;font-family:inherit;font-size:.85rem;transition:.15s;display:inline-flex;align-items:center;gap:6px;text-decoration:none}
        .pkg-pill-btn:hover{border-color:#38bdf8;transform:translateY(-1px)}
        .pkg-pill-btn.active{background:linear-gradient(135deg,#0284c7,#2563eb);border-color:#7dd3fc;color:#fff;box-shadow:0 4px 14px rgba(2,132,199,.32)}
        :root.light-theme .pkg-pill-btn{background:#fff;color:#120500;border-color:var(--lt-border,#bca58a)}
        :root.light-theme .pkg-pill-btn.active{background:linear-gradient(135deg,#0284c7,#1d4ed8);color:#fff;border-color:#0284c7}
        .pkg-input{padding:9px 13px;border-radius:10px;border:2px solid rgba(56,189,248,.32);background:#081022;color:#fff;font-weight:800;font-family:inherit;font-size:.88rem}
        :root.light-theme .pkg-input{background:#fff;color:#000;border-color:var(--lt-border,#bca58a)}
        .pkg-cta-btn{border:none;padding:10px 16px;border-radius:11px;font-weight:900;cursor:pointer;font-family:inherit;font-size:.9rem;display:inline-flex;align-items:center;justify-content:center;gap:6px;transition:.15s}
        .pkg-cta-btn:hover{filter:brightness(1.08);transform:translateY(-1px)}
        /* Step 1: 4 Platform Cards */
        .plat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px;margin-bottom:14px}
        .plat-card{border-radius:14px;padding:14px 15px;border:2px solid rgba(148,163,184,.28);background:#081022;cursor:pointer;transition:.16s;position:relative;text-align:right;font-family:inherit;color:inherit}
        .plat-card:hover{border-color:#38bdf8;transform:translateY(-2px)}
        .plat-card.active{border-color:#fbbf24;background:linear-gradient(135deg,rgba(251,191,36,.16),rgba(2,132,199,.18));box-shadow:0 8px 22px rgba(251,191,36,.18)}
        :root.light-theme .plat-card{background:#fff;border-color:var(--lt-border,#cbb79e)}
        :root.light-theme .plat-card.active{background:linear-gradient(135deg,#fef3c7,#e0f2fe);border-color:#d97706}
        .plat-ico{font-size:1.55rem;margin-bottom:6px;display:flex;justify-content:space-between;align-items:center}
        .plat-tag{font-size:.72rem;font-weight:900;padding:2px 8px;border-radius:99px;background:rgba(16,185,129,.2);color:#34d399;border:1px solid rgba(16,185,129,.4)}
        :root.light-theme .plat-tag{background:#dcfce7;color:#065f46;border-color:#10b981}
        .plat-name{font-size:1rem;font-weight:900;margin-bottom:4px}
        .plat-desc{font-size:.79rem;opacity:.84;line-height:1.45;font-weight:700}
        /* Step 2: Base Tier Cards */
        .tiers-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(215px,1fr));gap:12px}
        .tier-card{border-radius:15px;padding:15px;border:2px solid rgba(148,163,184,.26);background:#081022;display:flex;flex-direction:column;justify-content:space-between;gap:10px;cursor:pointer;transition:.16s;position:relative}
        .tier-card:hover{border-color:#38bdf8;transform:translateY(-2px)}
        .tier-card.selected{border-color:#fbbf24;background:linear-gradient(180deg,rgba(251,191,36,.14),rgba(15,27,51,.98));box-shadow:0 8px 24px rgba(251,191,36,.2)}
        :root.light-theme .tier-card{background:#fff;border-color:var(--lt-border,#cbb79e)}
        :root.light-theme .tier-card.selected{background:linear-gradient(180deg,#fffbeb,#f0f9ff);border-color:#d97706}
        .tier-badge{display:inline-block;padding:2px 9px;border-radius:99px;font-size:.72rem;font-weight:900;color:#fff}
        .tier-price{font-size:1.45rem;font-weight:900;color:#fbbf24;margin:4px 0}
        :root.light-theme .tier-price{color:#b45309}
        .tier-feats{list-style:none;margin:0;padding:0;font-size:.79rem;line-height:1.65;font-weight:700;opacity:.92}
        .tier-pick-btn{width:100%;padding:8px;border-radius:9px;border:1.5px solid rgba(56,189,248,.4);background:rgba(2,132,199,.18);color:#fff;font-weight:900;cursor:pointer;font-family:inherit;font-size:.84rem}
        .tier-card.selected .tier-pick-btn{background:linear-gradient(135deg,#059669,#10b981);border-color:#34d399;color:#fff}
        :root.light-theme .tier-pick-btn{background:#f1f5f9;color:#0f172a;border-color:#94a3b8}
        :root.light-theme .tier-card.selected .tier-pick-btn{background:#059669;color:#fff;border-color:#059669}
        .dual-split-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:14px}
        .split-panel{border-radius:14px;padding:14px;border:2px solid rgba(56,189,248,.3);background:rgba(8,16,34,.75)}
        :root.light-theme .split-panel{background:#faf7f2;border-color:var(--lt-border,#cbb79e)}
        .mini-tier-row{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:9px 12px;border-radius:10px;border:1.5px solid rgba(148,163,184,.24);margin-bottom:7px;cursor:pointer;background:rgba(255,255,255,.03);font-weight:800;font-size:.86rem}
        .mini-tier-row.selected{border-color:#fbbf24;background:rgba(251,191,36,.15)}
        :root.light-theme .mini-tier-row{background:#fff}
        :root.light-theme .mini-tier-row.selected{background:#fef3c7;border-color:#d97706}
        /* Step 3: 20x1 Add-Ons Store + Individual Screens */
        .bundles-bar{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px;padding:11px 13px;border-radius:12px;background:rgba(16,185,129,.1);border:1.5px solid rgba(16,185,129,.35)}
        :root.light-theme .bundles-bar{background:#ecfdf5;border-color:#10b981}
        .bundle-btn{padding:7px 12px;border-radius:9px;border:1.5px solid rgba(16,185,129,.45);background:#081022;color:#e2e8f0;font-weight:900;font-size:.8rem;cursor:pointer;font-family:inherit;transition:.15s}
        .bundle-btn:hover,.bundle-btn.active{background:linear-gradient(135deg,#059669,#10b981);color:#fff;border-color:#34d399}
        :root.light-theme .bundle-btn{background:#fff;color:#065f46}
        :root.light-theme .bundle-btn.active{background:#059669;color:#fff}
        .addons20-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(295px,1fr));gap:11px}
        .addon20-card{border-radius:13px;padding:12px 13px;border:1.5px solid rgba(148,163,184,.26);background:#081022;display:flex;flex-direction:column;justify-content:space-between;gap:9px;transition:.15s}
        .addon20-card.has-any{border-color:#10b981;background:linear-gradient(135deg,rgba(16,185,129,.13),rgba(8,16,34,.96))}
        .addon20-card.is-hybrid{border-color:#fbbf24;background:linear-gradient(135deg,rgba(251,191,36,.15),rgba(16,185,129,.12))}
        :root.light-theme .addon20-card{background:#fff;border-color:var(--lt-border,#cbb79e)}
        :root.light-theme .addon20-card.has-any{background:#ecfdf5;border-color:#059669}
        :root.light-theme .addon20-card.is-hybrid{background:#fffbeb;border-color:#d97706}
        .addon20-top{display:flex;justify-content:space-between;align-items:flex-start;gap:8px}
        .addon20-name{font-weight:900;font-size:.9rem;line-height:1.35}
        .addon20-roi{font-size:.76rem;opacity:.82;font-weight:700;margin-top:3px;line-height:1.4}
        .addon20-toggles{display:grid;grid-template-columns:1fr 1fr;gap:7px}
        .dev-chk-pill{display:flex;align-items:center;justify-content:center;gap:5px;padding:6px 8px;border-radius:9px;border:1.5px solid rgba(148,163,184,.32);background:rgba(255,255,255,.04);cursor:pointer;font-weight:900;font-size:.78rem;user-select:none;transition:.14s}
        .dev-chk-pill.on{background:rgba(16,185,129,.24);border-color:#34d399;color:#fff}
        :root.light-theme .dev-chk-pill{background:#f8fafc;color:#1e293b;border-color:#cbd5e1}
        :root.light-theme .dev-chk-pill.on{background:#059669;border-color:#059669;color:#fff}
        /* Tables & Counters */
        .pkg-table-wrap{overflow-x:auto;border-radius:13px;border:1.5px solid rgba(56,189,248,.28)}
        .pkg-matrix{width:100%;border-collapse:collapse}
        .pkg-matrix th,.pkg-matrix td{padding:7px 6px;text-align:center;border-bottom:1px solid rgba(148,163,184,.18);border-left:1px solid rgba(148,163,184,.12);font-size:.8rem;font-weight:800}
        .pkg-matrix thead th{background:#081022;padding:9px 6px;font-weight:900}
        :root.light-theme .pkg-matrix thead th{background:#efe7da;color:#120500}
        .pkg-matrix td.feat-col{text-align:right;min-width:200px;padding-right:10px}
        .pkg-sec-row td{background:rgba(2,132,199,.2)!important;text-align:right!important;font-weight:900!important;padding:8px 12px!important}
        :root.light-theme .pkg-sec-row td{background:#dbeafe!important;color:#0c4a6e!important}
        .pkg-tier-col-active{background:rgba(251,191,36,.1)!important}
        .cell-ok{color:#34d399;font-weight:900}
        :root.light-theme .cell-ok{color:#065f46}
        .cell-no{opacity:.42}
        .cell-ave{display:inline-flex;align-items:center;gap:4px;padding:3px 7px;border-radius:7px;background:rgba(251,191,36,.16);border:1.5px solid #fbbf24;color:#fde68a;cursor:pointer;font-weight:900;font-size:.75rem}
        :root.light-theme .cell-ave{background:#fef3c7;color:#92400e;border-color:#d97706}
        .pkg-counter-box{display:inline-flex;align-items:center;gap:6px;background:rgba(0,0,0,.28);padding:4px 7px;border-radius:9px;border:1.5px solid rgba(56,189,248,.36)}
        :root.light-theme .pkg-counter-box{background:#f8fafc}
        .pkg-cnt-btn{width:28px;height:28px;border-radius:7px;border:none;background:#0284c7;color:#fff;font-weight:900;cursor:pointer;font-size:1rem}
        details.clean-acc{border-radius:14px;border:1.5px solid rgba(56,189,248,.26);background:#0f1b33;margin-bottom:12px;overflow:hidden}
        :root.light-theme details.clean-acc{background:#fff;border-color:var(--lt-border,#cbb79e)}
        details.clean-acc summary{padding:13px 16px;font-weight:900;font-size:.96rem;cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center}
        details.clean-acc summary::-webkit-details-marker{display:none}
        details.clean-acc .acc-body{padding:0 16px 16px}
        .pkg-saas-toggle-btn{margin-right:6px;padding:2px 7px;border-radius:6px;border:1px solid #38bdf8;background:rgba(56,189,248,.16);color:#e0f2fe;font-size:.74rem;font-weight:900;cursor:pointer;font-family:inherit}
        .pkg-saas-toggle-btn.is-open{background:rgba(16,185,129,.25);border-color:#34d399}
        .pkg-saas-toggle-btn.is-locked{background:rgba(244,63,94,.25);border-color:#fb7185}
        /* Sticky Summary Footer */
        .pkg-sticky-footer{position:fixed;bottom:0;left:0;right:0;z-index:9990;background:rgba(6,11,24,.97);backdrop-filter:blur(12px);border-top:2.5px solid #fbbf24;padding:10px 16px;box-shadow:0 -8px 28px rgba(0,0,0,.55)}
        :root.light-theme .pkg-sticky-footer{background:rgba(255,255,255,.98);color:#120500;border-top-color:#d97706}
        .pkg-footer-inner{max-width:1460px;margin:0 auto;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px}
        .sum-breakdown{display:flex;flex-wrap:wrap;align-items:center;gap:8px;font-size:.86rem;font-weight:800}
        .sum-pill{padding:4px 10px;border-radius:8px;background:rgba(56,189,248,.15);border:1px solid rgba(56,189,248,.35)}
        :root.light-theme .sum-pill{background:#e0f2fe;color:#0c4a6e;border-color:#38bdf8}
        @media print{.pkg-sticky-footer,.no-print,header,.global-sidebar{display:none!important}body{background:#fff!important;color:#000!important;padding:0!important}.pkg-card,details.clean-acc{border:1px solid #999!important;box-shadow:none!important;background:#fff!important;color:#000!important}details.clean-acc>*{display:block!important}}
    </style>
</head>
<body>
    <?php if (empty($_GET['saas_embed'])) { $header_theme_class = 'header-theme-settings'; include 'includes/header.php'; } ?>

    <div class="pkg-shell">
        <div id="pkg-saas-tenant-control-bar" style="display:none;margin-bottom:14px;padding:12px 16px;border-radius:14px;border:2px solid #fbbf24;background:linear-gradient(135deg,rgba(251,191,36,.15),rgba(15,23,42,.95));"></div>

        <!-- 0. Clean Header & Active Contract Status -->
        <div class="pkg-card" style="border-color:#fbbf24;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <div>
                    <h1 style="margin:0;font-size:1.38rem;font-weight:900;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                        <span>👑 عقود وباقات «السيطرة 2027»</span>
                        <span id="pkg-active-tier-badge" style="background:linear-gradient(135deg,#059669,#10b981);color:#fff;padding:3px 12px;border-radius:20px;font-size:.82rem;">جاري الفحص...</span>
                    </h1>
                    <p style="margin:4px 0 0;font-size:.85rem;opacity:.84;font-weight:700;">صمّم عقد منشأتك بوضوح تام في 4 خطوات بسيطة: المنصة ← الباقة الأساسية ← إضافات خيارات السيطرة 20×1 أو الشاشات الفردية ← الاعتماد.</p>
                </div>
                <div class="no-print" style="display:flex;gap:7px;flex-wrap:wrap;">
                    <button type="button" class="pkg-pill-btn" style="border-color:#a78bfa;" onclick="const el=document.getElementById('pkg-ai-drawer');el.style.display=el.style.display==='none'?'block':'none';">🤖 مستشار AI</button>
                    <a href="users-roles.php" class="pkg-pill-btn">🛡️ استوديو الصلاحيات</a>
                    <a href="magaiees_unified_dashboard.php" class="pkg-pill-btn">🏠 الرئيسية</a>
                </div>
            </div>
            <div class="pkg-hero-grid" id="pkg-contract-summary-grid"></div>
            <div id="pkg-pending-upgrades-bar" style="margin-top:10px;"></div>

            <!-- Collapsible AI Advisor Drawer (Clean, Hidden by Default) -->
            <div id="pkg-ai-drawer" class="no-print" style="display:none;margin-top:12px;padding:12px 14px;border-radius:13px;border:1.5px solid #8b5cf6;background:rgba(124,58,237,.12);">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                    <strong style="font-size:.94rem;">🤖 مستشار اختيار الباقة بالذكاء الاصطناعي — صف نشاطك وسنختار لك الباقة الأنسب تلقائياً</strong>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <button type="button" class="pkg-pill-btn" style="padding:4px 9px;font-size:.76rem;" onclick="window.runAIPlanAdvisor('محل تجاري صغير بمخزن واحد أريد بداية سريعة')">🏪 محل ناشئ</button>
                        <button type="button" class="pkg-pill-btn" style="padding:4px 9px;font-size:.76rem;" onclick="window.runAIPlanAdvisor('شركة توزيع جملة مواد غذائية عندي 12 مخزن و15 موظف وتواريخ صلاحية وقراءة إشعارات بنكية')">🚚 جملة وتوزيع</button>
                        <button type="button" class="pkg-pill-btn" style="padding:4px 9px;font-size:.76rem;" onclick="window.runAIPlanAdvisor('مجموعة شركات كبرى متعددة الفروع أحتاج الحارس الأمين الكامل والتصنيع والرواتب')">🏢 مجموعة كبرى</button>
                    </div>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <input type="text" id="pkg-ai-prompt" class="pkg-input" style="flex:1;min-width:230px;" onkeydown="if(event.key==='Enter'){window.runAIPlanAdvisor();}" placeholder="مثال: عندي 4 مخازن و8 موظفين ومحل جملة، ماذا يناسبني؟">
                    <button type="button" id="pkg-ai-mic-btn" class="pkg-cta-btn" style="background:#0284c7;color:#fff;padding:8px 13px;" onclick="window.startAIPlanVoice()"><i class="fa-solid fa-microphone"></i> بالصوت</button>
                    <button type="button" class="pkg-cta-btn" style="background:#7c3aed;color:#fff;padding:8px 14px;" onclick="window.runAIPlanAdvisor()">⚡ رشّح لي</button>
                </div>
                <div id="pkg-ai-advisor-result" style="margin-top:8px;font-size:.86rem;font-weight:800;"></div>
            </div>
        </div>

        <!-- STEP 1: Platform, Billing Cycle & Currency -->
        <div class="pkg-card no-print">
            <div class="step-head">
                <div class="step-title-wrap">
                    <span class="step-num">1</span>
                    <div>
                        <h2 class="step-title">اختر طريقة التشغيل ومدة العقد والعملة</h2>
                        <p class="step-sub">حدد أين سيعمل فريقك: على اللابتوب فقط، الجوال فقط، معاً، أم بتفصيل مستقل لكل جهاز</p>
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <label style="font-weight:900;font-size:.84rem;">💱 العملة:
                        <select id="pkg-currency-sel" class="pkg-input" style="padding:6px 10px;" onchange="window.setPkgCurrency(this.value)">
                            <option value="USD">دولار ($ USD)</option>
                            <option value="SDG">جنيه سوداني (ج.س SDG)</option>
                            <option value="SAR">ريال سعودي (ر.س SAR)</option>
                            <option value="AED">درهم إماراتي (د.إ AED)</option>
                            <option value="OMR">ريال عماني (ر.ع OMR)</option>
                            <option value="EGP">جنيه مصري (ج.م EGP)</option>
                        </select>
                    </label>
                </div>
            </div>

            <div class="plat-grid">
                <button type="button" id="btn-dev-both" class="plat-card active" onclick="window.setPkgDeviceEdition('both')">
                    <div class="plat-ico"><span>💻📱</span><span class="plat-tag">الأكثر طلباً</span></div>
                    <div class="plat-name">هجين جاهز (لابتوب + جوال معاً)</div>
                    <div class="plat-desc">نفس مستوى الباقة يعمل بسلاسة على الحاسوب وتطبيق الجوال بقاعدة بيانات موحدة.</div>
                </button>
                <button type="button" id="btn-dev-desktop_only" class="plat-card" onclick="window.setPkgDeviceEdition('desktop_only')">
                    <div class="plat-ico"><span>💻</span><span class="plat-tag">وفر 20%</span></div>
                    <div class="plat-name">لابتوب / كمبيوتر فقط</div>
                    <div class="plat-desc">باقات المحاسبة والإدارة الكاملة للمكتب والكاشير على الشاشات الكبيرة.</div>
                </button>
                <button type="button" id="btn-dev-mobile_only" class="plat-card" onclick="window.setPkgDeviceEdition('mobile_only')">
                    <div class="plat-ico"><span>📱</span><span class="plat-tag">5 باقات جوال</span></div>
                    <div class="plat-name">جوال فقط (باقات جوال السيطرة الـ 5)</div>
                    <div class="plat-desc">جوال السيطرة فري • لايت • سمارت • برو • ألترا — مصممة للتاجر والمندوب أوفلاين.</div>
                </button>
                <button type="button" id="btn-dev-split_custom" class="plat-card" onclick="window.setPkgDeviceEdition('split_custom')">
                    <div class="plat-ico"><span>🎛️</span><span class="plat-tag">حسب المقاس</span></div>
                    <div class="plat-name">تفصيل مستقل (لابتوب لوحده + جوال لوحده)</div>
                    <div class="plat-desc">مثال: خذ «كل اللابتوب ألترا» مع «جوال السيطرة لايت» فقط — أو العكس تماماً!</div>
                </button>
            </div>

            <div id="pkg-cycles-bar" style="display:flex;align-items:center;gap:7px;flex-wrap:wrap;padding-top:10px;border-top:1px solid rgba(148,163,184,.18);">
                <span style="font-weight:900;font-size:.86rem;">💳 دورة الدفع:</span>
                <button type="button" id="btn-cycle-monthly" class="pkg-pill-btn active" onclick="window.setPkgBillingCycle('monthly')">شهري</button>
                <button type="button" id="btn-cycle-semiannual" class="pkg-pill-btn" onclick="window.setPkgBillingCycle('semiannual')">نصف سنوي (-10%)</button>
                <button type="button" id="btn-cycle-annual" class="pkg-pill-btn" onclick="window.setPkgBillingCycle('annual')">سنوي (-20% 🎁)</button>
                <button type="button" id="btn-cycle-five_years" class="pkg-pill-btn" onclick="window.setPkgBillingCycle('five_years')">5 سنوات (-45%)</button>
                <button type="button" id="btn-cycle-perpetual" class="pkg-pill-btn" onclick="window.setPkgBillingCycle('perpetual')">👑 ترخيص دائم</button>
            </div>
        </div>

        <!-- STEP 2: Separated Clear Base Tiers Cards -->
        <div class="pkg-card">
            <div class="step-head">
                <div class="step-title-wrap">
                    <span class="step-num">2</span>
                    <div>
                        <h2 class="step-title" id="step2-title">اختر الباقة الأساسية المناسبة لحجم منشأتك</h2>
                        <p class="step-sub" id="step2-sub">الباقة الأساسية تغطي النواة المحاسبية والمخزنية — ثم يمكنك إضافة أي برنامج من «خيارات السيطرة 20×1» في الخطوة 3</p>
                    </div>
                </div>
            </div>
            <div id="pkg-base-tiers-container"></div>
        </div>

        <!-- STEP 3: 20x1 System Options Store + Individual Screens + Full Comparison Matrix -->
        <div class="pkg-card">
            <div class="step-head">
                <div class="step-title-wrap">
                    <span class="step-num">3</span>
                    <div>
                        <h2 class="step-title">أضف برامج «خيارات السيطرة 20×1» أو اختر بالشاشات الفردية</h2>
                        <p class="step-sub">كل برنامج له قيمته المستقلة ويمكنك تفعيله على 💻 اللابتوب لوحده أو 📱 الجوال لوحده أو الاثنين معاً بسعر هجين مخفّض</p>
                    </div>
                </div>
                <div class="no-print" style="display:flex;gap:7px;flex-wrap:wrap;align-items:center;">
                    <button type="button" id="btn-tab-addons20" class="pkg-pill-btn active" onclick="window.setPkgStep3Tab('addons20')">🧩 متجر خيارات السيطرة (20 برنامجاً)</button>
                    <button type="button" id="btn-tab-screens" class="pkg-pill-btn" onclick="window.setPkgStep3Tab('screens')">🖥️ اختيار الشاشات الفردية (شاشة بشاشة)</button>
                    <button type="button" id="btn-tab-matrix" class="pkg-pill-btn" onclick="window.setPkgStep3Tab('matrix')">📊 جدول المقارنة الشامل</button>
                </div>
            </div>

            <!-- Tab A: 20x1 System Options Store -->
            <div id="step3-pane-addons20">
                <div class="bundles-bar no-print">
                    <span style="font-weight:900;font-size:.84rem;display:flex;align-items:center;">⚡ حزم قطاعات جاهزة بضغطة زر:</span>
                    <button type="button" class="bundle-btn" onclick="window.applyOptionSectorBundle('shop')">🏪 الدكان الذكي (6 برامج)</button>
                    <button type="button" class="bundle-btn" onclick="window.applyOptionSectorBundle('wholesale')">🚚 الجملة والاستيراد (9 برامج)</button>
                    <button type="button" class="bundle-btn" onclick="window.applyOptionSectorBundle('contracting')">🏗️ المقاولات والمصانع (7 برامج)</button>
                    <button type="button" class="bundle-btn" onclick="window.applyOptionSectorBundle('services')">📅 العيادات والمغاسل (6 برامج)</button>
                    <button type="button" class="bundle-btn" style="border-color:#fbbf24;" onclick="window.applyOptionSectorBundle('empire')">👑 الإمبراطورية الشاملة — كل الـ 20 هجين (وفر 64%)</button>
                    <button type="button" class="bundle-btn" style="border-color:#f43f5e;color:#fda4af;" onclick="window.applyOptionSectorBundle('clear')">🧹 مسح الإضافات</button>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                    <input type="text" id="pkg-addons20-search" class="pkg-input" style="min-width:250px;flex:1;max-width:420px;" oninput="window.renderSystemOptionsStore()" placeholder="🔍 ابحث في الـ 20 برنامجاً (مثال: زكاتي، أسطولي، شيكات، مصنعي، حجوزاتي)...">
                    <div id="pkg-addons20-live-badge" style="font-weight:900;font-size:.86rem;color:#34d399;"></div>
                </div>
                <div class="addons20-grid" id="pkg-addons20-grid"></div>
            </div>

            <!-- Tab B: Individual Screens Selector (شاشة بشاشة) -->
            <div id="step3-pane-screens" style="display:none;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                    <div style="font-size:.85rem;font-weight:800;opacity:.9;">🖥️ هنا تختار أي شاشة أو تقرير أو تنبيه بالواحدة لمنشأتك — ويحسب السعر فوراً ويضاف إلى عقدك:</div>
                    <input type="text" id="pkg-screens-search" class="pkg-input" style="min-width:220px;" oninput="window.renderIndividualScreensPicker()" placeholder="🔍 ابحث عن شاشة أو تقرير...">
                </div>
                <div class="pkg-table-wrap"><table class="pkg-matrix" id="alsaytara-screens-picker-table"></table></div>
            </div>

            <!-- Tab C: Full Comparison Matrix -->
            <div id="step3-pane-matrix" style="display:none;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                    <input type="text" id="pkg-feature-search" class="pkg-input" style="min-width:240px;" oninput="window.renderPackagesMatrixTable()" placeholder="🔍 ابحث داخل جدول المقارنة...">
                    <span style="font-size:.8rem;font-weight:800;opacity:.85;">اضغط على أي عمود باقة لتحديدها، أو أضف أي ميزة مفردة (Ave.)</span>
                </div>
                <div class="pkg-table-wrap"><table class="pkg-matrix" id="alsaytara-6tier-matrix"></table></div>
            </div>
        </div>

        <!-- STEP 4: Expansion Counters (Branches, Users, Warehouses, Training) -->
        <div class="pkg-card">
            <div class="step-head">
                <div class="step-title-wrap">
                    <span class="step-num">4</span>
                    <div>
                        <h2 class="step-title">الفروع الإضافية، المستخدمون، المخازن، والتدريب (اختياري)</h2>
                        <p class="step-sub">اتركها صفراً إذا كانت حدود الباقة الأساسية كافية لك، أو زِد بالعدد الذي تريده مع خصم التوسع التدريجي للفروع</p>
                    </div>
                </div>
            </div>
            <div id="pkg-counters-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(275px,1fr));gap:11px;"></div>
        </div>

        <!-- Optional Clean Accordions (SLA Contracts + International Legal Charter + SaaS Growth Guardian) -->
        <details class="clean-acc">
            <summary><span>🛠️ عقود الصيانة السنوية والدعم الفني (9 مستويات SLA) — اضغط للعرض</span><span style="opacity:.7;font-size:.82rem;">▼ عرض / إخفاء</span></summary>
            <div class="acc-body"><div class="pkg-table-wrap"><table class="pkg-matrix" id="alsaytara-sla-9tier-matrix"></table></div></div>
        </details>

        <details class="clean-acc" id="alsaytara-intl-charter-card">
            <summary><span>⚖️ الميثاق الدولي للعقود (SLA / DPA) والتوقيع الإلكتروني المختوم SHA-256 — اضغط للتوقيع</span><span style="opacity:.7;font-size:.82rem;">▼ عرض / إخفاء</span></summary>
            <div class="acc-body">
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:10px;margin-bottom:12px;">
                    <div class="pkg-stat-box"><strong>🔐 1. ملكية البيانات (DPA):</strong><div style="font-size:.82rem;opacity:.9;margin-top:4px;">المنشأة تملك 100% من بياناتها مع حق التصدير الكامل خلال 30 يوماً وعزل تام لقواعد البيانات وضمان تشغيل 99.5%–99.95%.</div></div>
                    <div class="pkg-stat-box"><strong>🔄 2. الترقية النسبية وفترة السماح:</strong><div style="font-size:.82rem;opacity:.9;margin-top:4px;">الترقية وسط الفترة تُحتسب على الأيام المتبقية فقط، مع فترة سماح 7 أيام قراءة فقط قبل الإيقاف.</div></div>
                    <div class="pkg-stat-box"><strong>⚡ 3. هامش طوارئ 48 ساعة:</strong><div style="font-size:.82rem;opacity:.9;margin-top:4px;">عند بلوغ سقف المستخدمين أو OCR بالذروة يُفتح هامش 48 ساعة تلقائياً دون توقف مفاجئ.</div></div>
                    <div class="pkg-stat-box"><strong>🛡️ 4. ختم SHA-256 القانوني:</strong><div style="font-size:.82rem;opacity:.9;margin-top:4px;">توثيق إلكتروني يحفظ اسم المفوّض، الصفة، التاريخ، عنوان IP، وبصمة التشفير داخل عقد PDF.</div></div>
                </div>
                <div class="no-print" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding-top:8px;border-top:1px solid rgba(148,163,184,.2);">
                    <input type="text" id="intl-signer-name" class="pkg-input" style="min-width:200px;" placeholder="✍️ اسم المفوّض بالتوقيع...">
                    <input type="text" id="intl-signer-role" class="pkg-input" style="min-width:155px;" value="المدير العام المفوّض" placeholder="الصفة الإدارية">
                    <label style="font-size:.83rem;font-weight:900;cursor:pointer;"><input type="checkbox" id="intl-agree-chk"> أوافق على بنود الميثاق الدولي والـ SLA/DPA</label>
                    <button type="button" class="pkg-cta-btn" style="background:linear-gradient(135deg,#0284c7,#2563eb);color:#fff;padding:8px 15px;" onclick="window.signInternationalContract()">✍️ توقيع وتوثيق العقد</button>
                </div>
                <div id="intl-contract-cert-box" style="display:none;margin-top:10px;padding:10px 14px;border-radius:10px;background:rgba(16,185,129,.16);border:1.5px solid #10b981;font-size:.85rem;font-weight:800;"></div>
            </div>
        </details>

        <!-- SaaS Owner Only Growth Guardian -->
        <div class="pkg-card" id="alsaytara-growth-guardian-card" style="display:none;border-color:#10b981;">
            <div class="step-head">
                <div>
                    <h3 style="margin:0;font-weight:900;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <span>🛡️ الحارس الأمين للتطوير ونضج الباقات (خاص بإدارة SaaS)</span>
                        <span id="pkg-growth-pct-badge" class="sum-pill">جاري القياس...</span>
                    </h3>
                </div>
                <div class="no-print" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                    <label style="font-size:.8rem;font-weight:900;">تدريب % <input id="gp-coach-pct" type="number" min="20" max="95" value="80" class="pkg-input" style="width:58px;padding:4px 6px;"></label>
                    <label style="font-size:.8rem;font-weight:900;">ترقية % <input id="gp-upsell-pct" type="number" min="50" max="100" value="90" class="pkg-input" style="width:58px;padding:4px 6px;"></label>
                    <label style="font-size:.8rem;font-weight:900;cursor:pointer;"><input id="gp-auto-vid" type="checkbox" checked> 🎬 فيديوهات</label>
                    <label style="font-size:.8rem;font-weight:900;cursor:pointer;"><input id="gp-auto-trial" type="checkbox" checked> 🎁 تجربة آلية</label>
                    <button type="button" class="pkg-cta-btn" style="background:#059669;color:#fff;padding:6px 12px;font-size:.82rem;" onclick="window.saveGrowthGuardianPolicy()">💾 حفظ</button>
                </div>
            </div>
            <div id="pkg-growth-guardian-body"></div>
        </div>
    </div>

    <!-- Sticky Clean Live Contract Summary Footer -->
    <div class="pkg-sticky-footer no-print">
        <div class="pkg-footer-inner">
            <div class="sum-breakdown" id="pkg-footer-breakdown"></div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <div id="pkg-selected-total-display" style="font-weight:900;font-size:1.12rem;color:#fbbf24;padding:0 6px;"></div>
                <button type="button" class="pkg-cta-btn" style="background:linear-gradient(135deg,#059669,#10b981);color:#fff;" onclick="window.submitInstantUpgradeRequest()">✅ اعتماد وطلب الترقية</button>
                <button type="button" class="pkg-cta-btn" style="background:#0284c7;color:#fff;" onclick="window.print()">🖨️ طباعة العقد PDF</button>
                <button type="button" class="pkg-cta-btn" style="background:#16a34a;color:#fff;" onclick="window.sendUpgradeViaWhatsApp()">📲 واتساب</button>
            </div>
        </div>
    </div>

    <div class="toast-container" id="toast-container" style="position:fixed;top:20px;left:50%;transform:translateX(-50%);z-index:99999;"></div>
    <script defer src="js/alsaytara-packages-2027.js?v=<?php echo file_exists('js/alsaytara-packages-2027.js') ? filemtime('js/alsaytara-packages-2027.js') : '2027'; ?>"></script>
</body>
</html>
