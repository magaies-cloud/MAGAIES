<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once 'db_bridge.php';
$pdo = getDBConnection();
$raw_data = getInventoryReportData($pdo);
$report_data = [];
foreach ($raw_data as $row) {
    $std_price = (float)$row['selling_price'];
    $cost = (float)$row['cost_price'];
    $last_cost = (float)($row['last_cost_price'] ?? $cost);
    // Real price-risk %: if cost exceeds selling price, or latest purchase cost rose above weighted average cost
    $hazard = 0.0;
    if ($std_price > 0 && $cost > $std_price) {
        $hazard = round((($cost - $std_price) / $std_price) * 100, 1);
    } elseif ($cost > 0 && $last_cost > $cost) {
        $hazard = round((($last_cost - $cost) / $cost) * 100, 1);
    }
    $report_data[] = [
        'item_name' => $row['item_name'],
        'std_price' => $std_price,
        'current_market_price' => $last_cost > 0 ? $last_cost : $cost,
        'hazard_pct' => $hazard
    ];
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ط®ط·ط± ط§ظ„ط£ط³ط¹ط§ط± - السيطرة ERP</title>
    <link rel="stylesheet" href="css/design-system.css?v=20260723_v14">
    <link rel="stylesheet" href="css/theme.css?v=20260723_v14">
    <link rel="stylesheet" href="css/components.css?v=20260723_v14">
    <link rel="stylesheet" href="css/tailwind.min.css">
    <link rel="stylesheet" href="css/all.min.css?v=2027">
    <script src="js/vendor/chart.umd.min.js"></script>
<!-- tessans-table-compat -->
    <style>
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

        /* طھظ†ط³ظٹظ‚ط§طھ ط§ظ„ط¬ط¯ط§ظˆظ„ ط§ظ„ظ…طھظˆط§ظپظ‚ط© ظ…ط¹ ط§ظ„ظˆط¶ط¹ظٹظ† ط§ظ„ظپط§طھط­ ظˆط§ظ„ط¯ط§ظƒظ† */
        .bg-slate-900\/40 {
            background-color: rgba(30, 41, 59, 0.2) !important;
            /* gpu-opt */
            border: 1px solid rgba(255, 255, 255, 0.05) !important;
        }

        :root.light-theme .bg-slate-900\/40 {
            background-color: #ffffff !important;
            border-color: rgba(0, 0, 0, 0.08) !important;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.05) !important;
        }

        .bg-slate-950 {
            background-color: rgba(15, 23, 42, 0.5) !important;
        }

        :root.light-theme .bg-slate-950 {
            background-color: #f8fafc !important;
            color: #475569 !important;
        }

        .text-slate-200 {
            color: var(--text-primary, #e2e8f0) !important;
        }

        :root.light-theme .text-slate-200 {
            color: #1e293b !important;
        }

        .text-slate-100 {
            color: var(--text-primary, #f1f5f9) !important;
        }

        :root.light-theme .text-slate-100 {
            color: #1e293b !important;
        }

        .border-slate-800 {
            border-color: rgba(255, 255, 255, 0.08) !important;
        }

        :root.light-theme .border-slate-800 {
            border-color: rgba(0, 0, 0, 0.08) !important;
        }

        .divide-slate-800\/50 > * + * {
            border-color: rgba(255, 255, 255, 0.05) !important;
        }

        :root.light-theme .divide-slate-800\/50 > * + * {
            border-color: rgba(0, 0, 0, 0.05) !important;
        }

        .text-slate-400 {
            color: #94a3b8 !important;
        }

        :root.light-theme .text-slate-400 {
            color: #475569 !important;
        }

        .text-slate-500 {
            color: #64748b !important;
        }

        :root.light-theme .text-slate-500 {
            color: #475569 !important;
        }

        /* ط£ط²ط±ط§ط± ظˆطھظ†ط¨ظٹظ‡ط§طھ ط§ظ„ط¹ظˆط¯ط© */
        .bg-slate-900 {
            background-color: rgba(30, 41, 59, 0.4) !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
        }

        :root.light-theme .bg-slate-900 {
            background-color: #e2e8f0 !important;
            border-color: rgba(0, 0, 0, 0.08) !important;
            color: #1e293b !important;
        }

        /* طھط­ط³ظٹظ† ظ…ط¸ظ‡ط± ط§ظ„ظ…ط¯ط®ظ„ط§طھ ظˆط§ظ„ظ…ط®ط·ط·ط§طھ ط§ظ„ط¨ظٹط§ظ†ظٹط© */
        input[type="number"], select {
            background-color: rgba(15, 23, 42, 0.6) !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
            color: var(--text-primary, #ffffff) !important;
        }

        :root.light-theme input[type="number"], :root.light-theme select {
            background-color: #ffffff !important;
            border-color: rgba(0, 0, 0, 0.12) !important;
            color: #1e293b !important;
        }
    </style>
</head>

<body class="text-slate-100 min-h-screen">
    <div class="dashboard-container">
        <?php $page_title = 'ط®ط·ط± ط§ظ„ط£ط³ط¹ط§ط±'; include 'includes/header.php'; ?>
    <div class="mb-6 border-b border-slate-800 pb-4 flex justify-between items-center">
        <div>
            <h1 class="text-xl font-black text-purple-400"><i class="fa-solid fa-arrow-trend-down"></i> طھظ‚ط±ظٹط± ط®ط·ط± ط§ظ„ظ‡ط¨ظˆط· ط§ظ„ظ…ظپط§ط¬ط¦ ظ„ط£ط³ط¹ط§ط± ط§ظ„ط¨ط¶ط§ط¹ط© ط¨ظ†ط§ط،ظ‹ ط¹ظ„ظ‰ ظ…ط¤ط´ط±ط§طھ ط§ظ„ط³ظˆظ‚ ط§ظ„ظ…ط­ظ„ظٹط©</h1>
            <p class="text-slate-500 text-xs mt-1">ظٹظ‚ظٹط³ ط¯ط±ط¬ط© ط§ظ„طھط¹ط±ط¶ ظ„ط®ط·ط± طھظ‚ظ„ط¨ط§طھ ظˆظ‡ط¨ظˆط· ط§ظ„ط£ط³ط¹ط§ط± ط§ظ„ظ…ظپط§ط¬ط¦ ظ„ظ„ط¨ط¶ط§ط¦ط¹ ظ„ط­ظ…ط§ظٹط© ط±ط£ط³ ط§ظ„ظ…ط§ظ„</p>
        </div>
        <a href="smart_inventory_report.php" class="px-4 py-2 bg-slate-900 border border-slate-800 rounded-xl text-xs font-bold">ط§ظ„ط¹ظˆط¯ط© ظ„ظ„ط¨ظˆط§ط¨ط©</a>
    </div>
    <div class="bg-slate-900/40 rounded-2xl border border-slate-800 overflow-hidden shadow-md mb-8">
        <table class="w-full text-right border-collapse text-sm">
            <thead>
                <tr class="bg-slate-950 text-slate-400 text-xs border-b border-slate-800">
                    <th class="p-4 font-bold">ط§ط³ظ… ط§ظ„طµظ†ظپ</th>
                    <th class="p-4 font-bold text-center">ط³ط¹ط± ط§ظ„ط¨ظٹط¹ ط§ظ„ط¯ظپطھط±ظٹ</th>
                    <th class="p-4 font-bold text-center">ط§ظ„ط³ط¹ط± ط§ظ„ظ…طھظˆظ‚ط¹ ط¨ط§ظ„ط¨ظˆط±طµط©</th>
                    <th class="p-4 font-bold text-center text-purple-400">ظ…ط¹ط¯ظ„ ط®ط·ظˆط±ط© ط§ظ„ظ‡ط¨ظˆط·</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/50">
                <?php foreach ($report_data as $row): ?>
                    <tr class="hover:bg-slate-900/40 transition-colors">
                        <td class="p-4 font-bold text-slate-200"><?php echo htmlspecialchars($row['item_name']); ?></td>
                        <td class="p-4 text-center font-mono"><?php echo number_format($row['std_price'], 2); ?> SDG</td>
                        <td class="p-4 text-center font-mono"><?php echo number_format($row['current_market_price'], 2); ?> SDG</td>
                        <td class="p-4 text-center font-mono font-bold text-purple-400 bg-purple-500/5"><?php echo $row['hazard_pct']; ?>%</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- ظ…ط¤ط´ط± ط®ط·ظˆط±ط© ط§ظ„ظ‡ط¨ظˆط· ظپظٹ ط§ظ„ط£ط³ظپظ„ -->
    <div class="bg-slate-900/40 p-6 rounded-2xl border border-slate-800">
        <h3 class="text-xs font-bold text-slate-300 mb-4">ًں“ٹ ظ…ط®ط·ط· ظ†ط³ط¨ط© ط®ط·ظˆط±ط© ظ‡ط¨ظˆط· ط§ظ„ط³ط¹ط± ظ„ظƒظ„ طµظ†ظپ</h3>
        <div class="h-80">
            <canvas id="marketDropChart"></canvas>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('marketDropChart').getContext('2d');
        const reportData = <?php echo json_encode($report_data); ?>;
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: reportData.map(r => r.item_name),
                datasets: [{
                    label: 'ظ†ط³ط¨ط© ط®ط·ط± ط§ظ„ظ‡ط¨ظˆط· (%)',
                    data: reportData.map(r => r.hazard_pct),
                    backgroundColor: '#a855f7'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { color: '#94a3b8' }, grid: { color: '#1e293b' } },
                    y: { ticks: { color: '#94a3b8' }, grid: { color: '#1e293b' } }
                }
            }
        });
    </script>
    </div> <!-- Close .dashboard-container -->

    <script defer src="js/localforage.min.js?v=20260723_v14"></script>
    <script defer src="js/app.js?v=<?php echo filemtime('js/app.js'); ?>"></script>
</body>
</html>

