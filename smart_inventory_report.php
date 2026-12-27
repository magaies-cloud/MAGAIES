<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }

// =============================================================
// نظام MAGAIEES ERP 2026 - البوابة المركزية الكاملة لتقارير المخزون الـ 20
// =============================================================
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once 'db_bridge.php';
$pdo = getDBConnection();

try {
    $report_data = getInventoryReportData($pdo);
    $total_tons = 0;
    $total_profit = 0;
    $critical_count = 0;
    
    foreach ($report_data as $row) {
        $total_tons += $row['stock_qty'];
        $total_profit += ($row['selling_price'] - $row['cost_price']) * $row['sold_qty'];
        if ($row['stock_qty'] <= $row['min_limit']) {
            $critical_count++;
        }
    }
} catch (Exception $e) {
    $total_tons = 0;
    $total_profit = 0;
    $critical_count = 0;
}
?>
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
    <meta charset="UTF-8">
    <title>بوابة المخازن والتقارير الاستراتيجية الـ 20 - السيطرة ERP</title>
    <link rel="stylesheet" href="css/design-system.css?v=20260723_v14">
    <link rel="stylesheet" href="css/theme.css?v=20260723_v14">
    <link rel="stylesheet" href="css/components.css?v=20260723_v14">
    <link rel="stylesheet" href="css/tailwind.min.css">
    <link rel="stylesheet" href="css/all.min.css?v=2027">
    <style>
        @import url('css/local-fonts.css?v=2027');
        
        body {
            font-family: 'Inter', 'Tajawal', sans-serif;
            background-color: var(--bg-dark, #050308) !important;
            color: var(--text-primary, #ffffff) !important;
            background-image: radial-gradient(circle at top right, rgba(236,72,153,0.03), transparent 45%),
                              radial-gradient(circle at bottom left, rgba(16,185,129,0.03), transparent 45%) !important;
            margin: 0; padding: 0;
            min-height: 100vh;
        }

        :root.light-theme body {
            background-image: none !important;
            background-color: #f1f5f9 !important;
            color: #1e293b !important;
        }

        .dashboard-container {
            width: 100%;
            max-width: 98%;
            margin: 0 auto;
            padding: 0px 25px 25px 25px;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            gap: 25px;
            flex: 1;
        }

        /* كروت الإحصائيات الفخمة */
        .stat-card {
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.15) 0%, rgba(15, 23, 42, 0.45) 100%) !important;
            /* gpu-opt */
            border: 1px solid rgba(255, 255, 255, 0.05) !important;
            transition: transform 0.4s cubic-bezier(0.25, 0.8, 0.25, 1), opacity 0.4s cubic-bezier(0.25, 0.8, 0.25, 1), background-color 0.4s cubic-bezier(0.25, 0.8, 0.25, 1), border-color 0.4s cubic-bezier(0.25, 0.8, 0.25, 1), color 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.2) !important;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--card-accent);
        }
        .stat-card:hover {
            transform: translateY(-5px);
            border-color: var(--card-accent-alpha) !important;
            box-shadow: 0 12px 30px var(--card-glow) !important;
        }

        :root.light-theme .stat-card {
            background: #ffffff !important;
            border-color: rgba(0, 0, 0, 0.08) !important;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.05) !important;
        }
        :root.light-theme .stat-card span {
            color: #1e293b !important;
        }
        :root.light-theme .stat-card .text-slate-400 {
            color: #64748b !important;
        }

        /* الأزرار الحضارية */
        .modern-btn {
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.04) !important;
            background: linear-gradient(135deg, rgba(20, 30, 48, 0.25) 0%, rgba(15, 23, 42, 0.45) 100%) !important;
            /* gpu-opt */
            transition: transform 0.45s cubic-bezier(0.25, 0.8, 0.25, 1), opacity 0.45s cubic-bezier(0.25, 0.8, 0.25, 1), background-color 0.45s cubic-bezier(0.25, 0.8, 0.25, 1), border-color 0.45s cubic-bezier(0.25, 0.8, 0.25, 1), color 0.45s cubic-bezier(0.25, 0.8, 0.25, 1);
            border-radius: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25) !important;
            height: 8.5rem !important;
        }
        
        .modern-btn::after {
            content: '';
            position: absolute;
            top: 0;
            left: -150%;
            width: 50%;
            height: 100%;
            background: linear-gradient(
                to right,
                rgba(255, 255, 255, 0) 0%,
                rgba(255, 255, 255, 0.15) 50%,
                rgba(255, 255, 255, 0) 100%
            );
            transform: skewX(-25deg);
            transition: 0.85s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        .modern-btn:hover::after {
            left: 150%;
        }

        .modern-btn:hover {
            transform: translateY(-8px) scale(1.05);
            border-color: var(--hover-color) !important;
            box-shadow: 0 15px 35px var(--glow-color) !important;
        }

        .modern-btn span {
            font-size: 1.12rem !important;
            font-weight: 700 !important;
            line-height: 1.5 !important;
            padding: 0 6px;
        }

        :root.light-theme .modern-btn {
            background: #ffffff !important;
            border-color: rgba(0, 0, 0, 0.08) !important;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.05) !important;
        }
        :root.light-theme .modern-btn span {
            color: #1e293b !important;
        }
        :root.light-theme .modern-btn:hover {
            background: rgba(0, 0, 0, 0.02) !important;
        }

        :root.light-theme h3 {
            border-bottom-color: rgba(0, 0, 0, 0.08) !important;
        }
        :root.light-theme .border-b {
            border-color: rgba(0, 0, 0, 0.08) !important;
        }
        :root.light-theme .text-slate-400 {
            color: #475569 !important;
        }
        :root.light-theme .text-slate-100 {
            color: #1e293b !important;
        }
    </style>
</head>
<body class="text-slate-100 min-h-screen">
    <div class="dashboard-container">
        <?php $page_title = 'بوابة المخازن والتقارير الاستراتيجية الـ 20'; include 'includes/header.php'; ?>

        <div class="mb-8 border-b border-slate-800 pb-5 flex justify-between items-center">
            <div>
                <p class="text-slate-400 text-xs mt-1">المنصة المتكاملة لإدارة حركة بضائع السجل الذكي آنياً ومباشرة من قاعدة البيانات</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="ai_goods_advisor.php" class="px-5 py-2.5 bg-cyan-950/60 hover:bg-cyan-900/80 text-cyan-300 border border-cyan-500/40 rounded-xl text-xs font-black transition-all shadow-lg shadow-cyan-500/10 hover:shadow-cyan-500/30 flex items-center gap-2 group">
                    <i class="fa-solid fa-microchip text-cyan-400 group-hover:scale-125 transition-transform duration-300"></i> مستشعر الـ AI الاستراتيجي للبضائع
                </a>
                <a href="alarm.php" class="px-5 py-2.5 bg-red-950/40 hover:bg-red-900/40 text-red-400 border border-red-500/20 rounded-xl text-xs font-bold transition-all shadow-md flex items-center gap-2">
                    <i class="fa-solid fa-bell"></i> ضبط تنبيهات المخازن الذكية
                </a>
            </div>
        </div>

    <!-- كروت المؤشرات الكبرى اللحظية الحقيقية -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
        <!-- كارت 1 -->
        <div class="stat-card p-6 rounded-2xl flex justify-between items-center" style="--card-accent: #06b6d4; --card-accent-alpha: rgba(6,182,212,0.4); --card-glow: rgba(6,182,212,0.15);">
            <div>
                <span class="text-[11px] text-slate-400 font-bold block uppercase tracking-wider">حجم بضاعة العنابر الحالية (حقيقي)</span>
                <span class="text-3xl font-black text-cyan-400 mt-2 block font-mono"><span id="sir-live-tons"><?php echo number_format($total_tons); ?></span> <span class="text-sm font-normal text-slate-500">وحدة / طن</span></span>
            </div>
            <div class="p-4 bg-cyan-950/40 text-cyan-400 rounded-2xl text-xl border border-cyan-500/10 shadow-inner"><i class="fa-solid fa-cubes"></i></div>
        </div>
        <!-- كارت 2 -->
        <div class="stat-card p-6 rounded-2xl flex justify-between items-center" style="--card-accent: #10b981; --card-accent-alpha: rgba(16,185,129,0.4); --card-glow: rgba(16,185,129,0.15);">
            <div>
                <span class="text-[11px] text-slate-400 font-bold block uppercase tracking-wider">صافي العائد المالي الفعلي للأصناف</span>
                <span class="text-3xl font-black text-emerald-400 mt-2 block font-mono"><span id="sir-live-profit"><?php echo number_format($total_profit, 2); ?></span> <span class="text-sm font-normal text-slate-500">SDG</span></span>
            </div>
            <div class="p-4 bg-emerald-950/40 text-emerald-400 rounded-2xl text-xl border border-emerald-500/10 shadow-inner"><i class="fa-solid fa-money-bill-trend-up"></i></div>
        </div>
        <!-- كارت 3 -->
        <div class="stat-card p-6 rounded-2xl flex justify-between items-center" style="--card-accent: #ef4444; --card-accent-alpha: rgba(239,68,68,0.4); --card-glow: rgba(239,68,68,0.15);">
            <div>
                <span class="text-[11px] text-slate-400 font-bold block uppercase tracking-wider">أصناف تحت حد الأمان الأدنى حالياً</span>
                <span class="text-3xl font-black text-red-400 mt-2 block font-mono"><span id="sir-live-critical"><?php echo $critical_count; ?></span> <span class="text-sm font-normal text-slate-500">صنف حرج</span></span>
            </div>
            <div class="p-4 bg-red-950/40 text-red-400 rounded-2xl text-xl border border-red-500/10 shadow-inner"><i class="fa-solid fa-triangle-exclamation"></i></div>
        </div>
    </div>

    <!-- كارت مستشعر الـ AI الاستراتيجي للبضائع -->
    <div class="mb-10 p-6 rounded-3xl relative overflow-hidden" style="background: linear-gradient(135deg, rgba(6, 182, 212, 0.15) 0%, rgba(15, 23, 42, 0.85) 50%, rgba(236, 72, 153, 0.15) 100%); border: 1px solid rgba(56, 189, 248, 0.35);  box-shadow: 0 15px 40px rgba(0,0,0,0.4);">
        <div class="flex flex-col md:flex-row items-center justify-between gap-6 relative z-10">
            <div class="flex items-center gap-5 text-right">
                <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-3xl shadow-xl flex-shrink-0" style="background: linear-gradient(135deg, #06b6d4, #3b82f6); box-shadow: 0 0 25px rgba(6, 182, 212, 0.45);">
                    <i class="fa-solid fa-brain text-white"></i>
                </div>
                <div>
                    <div class="flex items-center gap-3">
                        <h2 class="text-xl font-black text-white tracking-wide">مستشعر الـ AI الاستراتيجي للبضائع</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-cyan-500/20 text-cyan-300 border border-cyan-400/30">AI Live Sensor</span>
                    </div>
                    <p class="text-slate-300 text-xs md:text-sm mt-1.5 leading-relaxed">
                        التحليل الذكي التنبؤي لبيانات المخازن: استكشاف البضائع الراكدة فورياً، كشف النواقص وسرعة الدوران، وتوليد قرارات الشراء والتسييل بدقة فائقة.
                    </p>
                </div>
            </div>
            <a href="ai_goods_advisor.php" class="flex-shrink-0 px-7 py-3.5 rounded-2xl text-white font-black text-sm transition-all duration-300 flex items-center gap-3 shadow-xl hover:scale-105" style="background: linear-gradient(135deg, #06b6d4, #0284c7); box-shadow: 0 10px 25px rgba(6, 182, 212, 0.35); border: 1px solid rgba(255,255,255,0.2);">
                <i class="fa-solid fa-robot text-lg"></i>
                <span>تشغيل مستشعر الـ AI الاستراتيجي</span>
                <i class="fa-solid fa-arrow-left text-xs"></i>
            </a>
        </div>
    </div>

        <!-- شريط البحث الفوري والابتكارات الـ 10 لبوابة المخازن الذكية AI -->
    <div style="background:rgba(15,23,42,0.88);border:1px solid rgba(56,189,248,0.3);border-radius:20px;padding:18px 22px;margin-bottom:24px;">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:14px;">
            <div style="display:flex;align-items:center;gap:10px;">
                <span style="font-size:1.4rem;">🚀</span>
                <div>
                    <h3 style="margin:0;font-size:1.05rem;font-weight:900;color:#22d3ee;">مصفوفة الابتكارات الذكية الـ 10 للمخازن + البحث الفوري في الـ 20 تقريراً</h3>
                    <span style="font-size:0.76rem;color:#94a3b8;">مرتبطة مع مستشار البضائع AI وحركات البضائع والجرد والمشتريات</span>
                </div>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                <input type="text" id="sir-search-input" oninput="filter20Reports(this.value)" placeholder="🔍 ابحث في الـ 20 تقريراً (مثال: رواكد، دوران، ABC، عجز...)" style="background:#070b14;border:1.5px solid rgba(34,211,238,0.4);border-radius:10px;padding:7px 14px;color:#fff;font-size:0.82rem;min-width:250px;">
                <button type="button" onclick="exportSmartInvSummaryCSV()" style="background:linear-gradient(135deg,#059669,#0d9488);border:1px solid #34d399;color:#fff;padding:7px 14px;border-radius:10px;font-weight:800;font-size:0.8rem;cursor:pointer;">📥 تصدير Excel</button>
                <button type="button" onclick="window.print()" style="background:rgba(30,41,59,0.9);border:1px solid rgba(255,255,255,0.2);color:#fff;padding:7px 14px;border-radius:10px;font-weight:800;font-size:0.8rem;cursor:pointer;">🖨️ طباعة</button>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:10px;font-size:0.78rem;">
            <a href="ai_goods_advisor.php" style="background:rgba(16,185,129,0.12);border:1px solid rgba(16,185,129,0.35);border-radius:12px;padding:10px 12px;color:#a7f3d0;text-decoration:none;font-weight:800;">1. 🤖 محرك الكمية الاقتصادية للطلب (EOQ)</a>
            <a href="inv_rep3_deadstock.php" style="background:rgba(168,85,247,0.12);border:1px solid rgba(168,85,247,0.35);border-radius:12px;padding:10px 12px;color:#e9d5ff;text-decoration:none;font-weight:800;">2. 🧊 محرك تسييل الرواكد والأموال المجمدة</a>
            <a href="inv_rep19_abc.php" style="background:rgba(34,211,238,0.12);border:1px solid rgba(34,211,238,0.35);border-radius:12px;padding:10px 12px;color:#cffafe;text-decoration:none;font-weight:800;">3. ⭐ مصفوفة باريتو للأصناف الذهبية (ABC)</a>
            <a href="inv_rep14_gmroii.php" style="background:rgba(245,158,11,0.12);border:1px solid rgba(245,158,11,0.35);border-radius:12px;padding:10px 12px;color:#fef08a;text-decoration:none;font-weight:800;">4. 💰 العائد الاستثماري للمخزون (GMROII)</a>
            <a href="inv_rep2_coverage.php" style="background:rgba(56,189,248,0.12);border:1px solid rgba(56,189,248,0.35);border-radius:12px;padding:10px 12px;color:#bae6fd;text-decoration:none;font-weight:800;">5. ⏳ رادار أيام التغطية ونفاد البضاعة</a>
            <a href="inv_rep17_shrinkage.php" style="background:rgba(244,63,94,0.12);border:1px solid rgba(244,63,94,0.35);border-radius:12px;padding:10px 12px;color:#fecdd3;text-decoration:none;font-weight:800;">6. 🔍 كاشف العجز والرصيد السالب والجرد</a>
            <a href="inv_rep12_cost_variance.php" style="background:rgba(251,146,60,0.12);border:1px solid rgba(251,146,60,0.35);border-radius:12px;padding:10px 12px;color:#fed7aa;text-decoration:none;font-weight:800;">7. ⚖️ رادار انحراف التكلفة المرجحة للشراء</a>
            <a href="inventory-adjustment.php?tab=transfer" style="background:rgba(52,211,153,0.12);border:1px solid rgba(52,211,153,0.35);border-radius:12px;padding:10px 12px;color:#d1fae5;text-decoration:none;font-weight:800;">8. 🔄 موازن أرصدة العنابر والمناقلات</a>
            <a href="inv_rep16_market_drop.php" style="background:rgba(236,72,153,0.12);border:1px solid rgba(236,72,153,0.35);border-radius:12px;padding:10px 12px;color:#fbcfe8;text-decoration:none;font-weight:800;">9. 📉 درع الحماية من هبوط أسعار السوق</a>
            <a href="inv_rep20_simulator.php" style="background:rgba(129,140,248,0.12);border:1px solid rgba(129,140,248,0.35);border-radius:12px;padding:10px 12px;color:#e0e7ff;text-decoration:none;font-weight:800;">10. 🎛️ محاكي سيناريوهات النواقص والطلب</a>
        </div>
    </div>

    <!-- مصفوفة الأزرار الـ 20 كاملة ومقسمة بالمحاور الأربعة -->
    <div class="space-y-12">
        
        <!-- المحور الأول -->
        <div>
            <h3 class="text-[13px] font-black text-cyan-400 tracking-wider mb-6 border-b border-slate-800/80 pb-3 flex items-center gap-2">
                <i class="fa-solid fa-shield-halved text-cyan-400"></i> المحور الأول: تقارير كميات المخزون وحدود الأمان المالي
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6">
                <!-- زر 1 -->
                <a href="inv_rep1_limits.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #22d3ee; --glow-color: rgba(6,182,212,0.25);">
                    <svg class="w-10 h-10 mb-3 text-cyan-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-cyan-400 transition-colors duration-300">1. حدود الأمان الأربعة</span>
                </a>
                <!-- زر 2 -->
                <a href="inv_rep2_coverage.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #22d3ee; --glow-color: rgba(6,182,212,0.25);">
                    <svg class="w-10 h-10 mb-3 text-cyan-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                        <circle cx="12" cy="16" r="3"/>
                        <polyline points="12 14 12 16 13.5 16.5"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-cyan-400 transition-colors duration-300">2. أيام التغطية للمخزون</span>
                </a>
                <!-- زر 3 -->
                <a href="inv_rep3_deadstock.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #22d3ee; --glow-color: rgba(6,182,212,0.25);">
                    <svg class="w-10 h-10 mb-3 text-cyan-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="2" x2="12" y2="22"/>
                        <line x1="2" y1="12" x2="22" y2="12"/>
                        <path d="m20 16-4-4 4-4"/>
                        <path d="m4 8 4 4-4 4"/>
                        <path d="m16 4-4 4-4-4"/>
                        <path d="m8 20 4-4 4 4"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-cyan-400 transition-colors duration-300">3. مصفوفة البضاعة الراكدة</span>
                </a>
                <!-- زر 4 -->
                <a href="inv_rep4_committed.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #22d3ee; --glow-color: rgba(6,182,212,0.25);">
                    <svg class="w-10 h-10 mb-3 text-cyan-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        <path d="M12 15v3"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-cyan-400 transition-colors duration-300">4. البضاعة الملتزم بها للعملاء</span>
                </a>
                <!-- زر 5 -->
                <a href="inv_rep5_capacity.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #22d3ee; --glow-color: rgba(6,182,212,0.25);">
                    <svg class="w-10 h-10 mb-3 text-cyan-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 21V10l9-6 9 6v11"/>
                        <path d="M9 21V13h6v8"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-cyan-400 transition-colors duration-300">5. الطاقة الاستيعابية للعنابر</span>
                </a>
            </div>
        </div>

        <!-- المحور الثاني -->
        <div>
            <h3 class="text-[13px] font-black text-emerald-400 tracking-wider mb-6 border-b border-slate-800/80 pb-3 flex items-center gap-2">
                <i class="fa-solid fa-arrows-spin text-emerald-400"></i> المحور الثاني: تقارير حركات التشغيل وسرعة الدوران
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6">
                <!-- زر 6 -->
                <a href="inv_rep6_turnover.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #34d399; --glow-color: rgba(16,185,129,0.25);">
                    <svg class="w-10 h-10 mb-3 text-emerald-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-emerald-400 transition-colors duration-300">6. معدل دوران المخزون</span>
                </a>
                <!-- زر 7 -->
                <a href="inv_rep7_seasonal.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #34d399; --glow-color: rgba(16,185,129,0.25);">
                    <svg class="w-10 h-10 mb-3 text-emerald-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                        <path d="M16 13a4 4 0 1 1-8 0 4 4 0 0 1 8 0z"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-emerald-400 transition-colors duration-300">7. السحب والطلب الموسمي</span>
                </a>
                <!-- زر 8 -->
                <a href="inv_rep8_flow.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #34d399; --glow-color: rgba(16,185,129,0.25);">
                    <svg class="w-10 h-10 mb-3 text-emerald-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m17 3 4 4-4 4M21 7H3M7 21l-4-4 4-4M3 17h18"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-emerald-400 transition-colors duration-300">8. تدفق الوارد والصادر حياً</span>
                </a>
                <!-- زر 9 -->
                <a href="inv_rep9_leadtime.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #34d399; --glow-color: rgba(16,185,129,0.25);">
                    <svg class="w-10 h-10 mb-3 text-emerald-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="1" y="3" width="15" height="13"/>
                        <polygon points="16 8 20 8 23 11 23 16 16 16"/>
                        <circle cx="5.5" cy="18.5" r="2.5"/>
                        <circle cx="18.5" cy="18.5" r="2.5"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-emerald-400 transition-colors duration-300">9. زمن توريد المصانع باليوم</span>
                </a>
                <!-- زر 10 -->
                <a href="inv_rep10_fulfillment.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #34d399; --glow-color: rgba(16,185,129,0.25);">
                    <svg class="w-10 h-10 mb-3 text-emerald-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                        <rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>
                        <polyline points="9 11 11 13 15 9"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-emerald-400 transition-colors duration-300">10. دقة طلبات الصرف الفوري</span>
                </a>
            </div>
        </div>

        <!-- المحور الثالث -->
        <div>
            <h3 class="text-[13px] font-black text-amber-400 tracking-wider mb-6 border-b border-slate-800/80 pb-3 flex items-center gap-2">
                <i class="fa-solid fa-money-bill-trend-up text-amber-400"></i> المحور الثالث: تقارير ربحية الصنف ومراقبة الخسائر
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6">
                <!-- زر 11 -->
                <a href="inv_rep11_velocity_margin.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #fbbf24; --glow-color: rgba(245,158,11,0.25);">
                    <svg class="w-10 h-10 mb-3 text-amber-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 3v18h18M18.7 8l-5.1 5.2-2.8-2.7L7 14.3"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-amber-400 transition-colors duration-300">11. الربحية مقابل السرعة</span>
                </a>
                <!-- 12 -->
                <a href="inv_rep12_cost_variance.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #fbbf24; --glow-color: rgba(245,158,11,0.25);">
                    <svg class="w-10 h-10 mb-3 text-amber-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="3" x2="12" y2="21"/>
                        <line x1="7" y1="12" x2="17" y2="10"/>
                        <path d="M7 12V21M17 10V21"/>
                        <circle cx="12" cy="3" r="1"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-amber-400 transition-colors duration-300">12. انحراف التكلفة المرجحة</span>
                </a>
                <!-- زر 13 -->
                <a href="inv_rep13_zero_margin.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #fbbf24; --glow-color: rgba(245,158,11,0.25);">
                    <svg class="w-10 h-10 mb-3 text-amber-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                        <line x1="12" y1="9" x2="12" y2="13"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-amber-400 transition-colors duration-300">13. الأصناف الخاسرة والحرجة</span>
                </a>
                <!-- زر 14 -->
                <a href="inv_rep14_gmroii.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #fbbf24; --glow-color: rgba(245,158,11,0.25);">
                    <svg class="w-10 h-10 mb-3 text-amber-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="6" x2="12" y2="18"/>
                        <path d="M14.5 9.5a2.5 2.5 0 0 0-5 0v5a2.5 2.5 0 0 0 5 0"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-amber-400 transition-colors duration-300">14. العائد الاستثماري GMROII</span>
                </a>
                <!-- زر 15 -->
                <a href="inv_rep15_valuation.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #fbbf24; --glow-color: rgba(245,158,11,0.25);">
                    <svg class="w-10 h-10 mb-3 text-amber-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-amber-400 transition-colors duration-300">15. تقييم المخزون المالي اللحظي</span>
                </a>
            </div>
        </div>

        <!-- المحور الرابع -->
        <div>
            <h3 class="text-[13px] font-black text-purple-400 tracking-wider mb-6 border-b border-slate-800/80 pb-3 flex items-center gap-2">
                <i class="fa-solid fa-wand-magic-sparkles text-purple-400"></i> المحور الرابع: تقارير التنبؤ المستقبلي وحظر المخاطر
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6">
                <!-- زر 16 -->
                <a href="inv_rep16_market_drop.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #c084fc; --glow-color: rgba(168,85,247,0.25);">
                    <svg class="w-10 h-10 mb-3 text-purple-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="23 18 13.5 8.5 8.5 13.5 1 6"/>
                        <polyline points="17 18 23 18 23 12"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-purple-400 transition-colors duration-300">16. خطر هبوط الأسعار المفاجئ</span>
                </a>
                <!-- زر 17 -->
                <a href="inv_rep17_shrinkage.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #c084fc; --glow-color: rgba(168,85,247,0.25);">
                    <svg class="w-10 h-10 mb-3 text-purple-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        <line x1="8" y1="11" x2="14" y2="11"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-purple-400 transition-colors duration-300">17. عجز التدقيق وجرد العنابر</span>
                </a>
                <!-- زر 18 -->
                <a href="inv_rep18_transit.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #c084fc; --glow-color: rgba(168,85,247,0.25);">
                    <svg class="w-10 h-10 mb-3 text-purple-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 17h20l-2 4H4l-2-4zM12 3v14M12 3c-3 0-6 4-6 6h12c0-2-3-6-6-6z"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-purple-400 transition-colors duration-300">18. طلبيات الشحن والاستيراد</span>
                </a>
                <!-- زر 19 -->
                <a href="inv_rep19_abc.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #c084fc; --glow-color: rgba(168,85,247,0.25);">
                    <svg class="w-10 h-10 mb-3 text-purple-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="12 2 2 7 12 12 22 7 12 2"/>
                        <polyline points="2 17 12 22 22 17"/>
                        <polyline points="2 12 12 17 22 12"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-purple-400 transition-colors duration-300">19. تحليل تركيز البضائع ABC</span>
                </a>
                <!-- زر 20 -->
                <a href="inv_rep20_simulator.php" class="modern-btn p-6 flex flex-col items-center justify-center text-center h-40 group" style="--hover-color: #c084fc; --glow-color: rgba(168,85,247,0.25);">
                    <svg class="w-10 h-10 mb-3 text-purple-400 group-hover:scale-110 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m15 4-2 2M19 8l-2 2M20 3v2M15 8h2M18 19l-9-9-6 6 9 9z"/>
                    </svg>
                    <span class="text-sm font-black text-slate-100 group-hover:text-purple-400 transition-colors duration-300">20. محاكي سيناريوهات النواقص</span>
                </a>
            </div>
        </div>

    </div>

    </div> <!-- Close .dashboard-container -->

    <!-- Scripts -->
    <script>
    window.filter20Reports = window.filter20Reports || function(q) {
        var term = String(q || '').trim().toLowerCase();
        document.querySelectorAll('a.modern-btn').forEach(function(card) {
            var txt = (card.textContent || '').toLowerCase();
            card.style.display = (!term || txt.indexOf(term) !== -1) ? '' : 'none';
        });
    };
    window.exportSmartInvSummaryCSV = function() {
        var rows = [['رقم التقرير', 'اسم التقرير', 'الرابط']];
        document.querySelectorAll('a.modern-btn').forEach(function(a, i) {
            rows.push([String(i + 1), (a.textContent || '').replace(/\s+/g, ' ').trim(), a.getAttribute('href') || '']);
        });
        var csv = '\uFEFF' + rows.map(function(r) { return r.map(function(v) { return '"' + String(v).replace(/"/g, '""') + '"'; }).join(','); }).join('\r\n');
        var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        var link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'smart_inventory_reports_' + new Date().toISOString().slice(0, 10) + '.csv';
        document.body.appendChild(link); link.click(); link.remove();
    };
    </script>
    <script defer src="js/localforage.min.js?v=20260723_v14"></script>
    <script defer src="js/app.js?v=<?php echo filemtime('js/app.js'); ?>"></script>
</body>
</html>
