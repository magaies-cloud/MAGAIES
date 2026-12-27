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
    $ledger_qty = (float)$row['stock_qty'];
    $diff = (float)($row['card_diff'] ?? 0);
    $card_qty = round($ledger_qty + $diff, 2);

    $report_data[] = [
        'item_name' => $row['item_name'],
        'db_qty' => $ledger_qty,
        'physical_qty' => $card_qty,
        'discrepancy' => round(abs($diff), 2)
    ];
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ط§ظ„طھط¯ظ‚ظٹظ‚ ط§ظ„ظ…ط®ط²ظ†ظٹ - السيطرة ERP</title>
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
        <?php $page_title = 'ط§ظ„طھط¯ظ‚ظٹظ‚ ط§ظ„ظ…ط®ط²ظ†ظٹ'; include 'includes/header.php'; ?>
    <div class="mb-6 border-b border-slate-800 pb-4 flex justify-between items-center">
        <div>
            <h1 class="text-xl font-black text-purple-400"><i class="fa-solid fa-cut"></i> طھظ‚ط±ظٹط± ظ…ط¹ط¯ظ„ ط§ظ„ط¹ط¬ط² ظˆط§ظ„طھط¯ظ‚ظٹظ‚ ط§ظ„ظ…ط®ط²ظ†ظٹ ط§ظ„ظپط¹ظ„ظٹ (Shrinkage Rate)</h1>
            <p class="text-slate-500 text-xs mt-1">ظٹظ‚ط§ط±ظ† ط§ظ„ط±طµظٹط¯ ط§ظ„ط¯ظپطھط±ظٹ ط§ظ„ظ…ط³ط¬ظ„ ظپظٹ ط§ظ„ط¯ط§طھط§ط¨ظٹط² ط¨ط§ظ„ط¬ط±ط¯ ط§ظ„ظپط¹ظ„ظٹ ظ„ط¹ظ†ط§ط¨ط± ط§ظ„ط³ط¬ط§ظ†ط© ظ„ظƒط´ظپ ط£ظٹ ط¹ط¬ط²</p>
        </div>
        <a href="smart_inventory_report.php" class="px-4 py-2 bg-slate-900 border border-slate-800 rounded-xl text-xs font-bold">ط§ظ„ط¹ظˆط¯ط© ظ„ظ„ط¨ظˆط§ط¨ط©</a>
    </div>
    <div class="bg-slate-900/40 rounded-2xl border border-slate-800 overflow-hidden shadow-md mb-8">
        <table class="w-full text-right border-collapse text-sm">
            <thead>
                <tr class="bg-slate-950 text-slate-400 text-xs border-b border-slate-800">
                    <th class="p-4 font-bold">ط§ط³ظ… ط§ظ„طµظ†ظپ</th>
                    <th class="p-4 font-bold text-center">ط§ظ„ظƒظ…ظٹط© ط§ظ„ط¯ظپطھط±ظٹط©</th>
                    <th class="p-4 font-bold text-center">ط§ظ„ظƒظ…ظٹط© ط§ظ„ظپط¹ظ„ظٹط© ط¨ط§ظ„ط¬ط±ط¯</th>
                    <th class="p-4 font-bold text-center text-red-400">ط§ظ„ط¹ط¬ط² ط§ظ„ظ…ط±طµظˆط¯</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/50">
                <?php foreach ($report_data as $row): ?>
                    <tr class="hover:bg-slate-900/40 transition-colors">
                        <td class="p-4 font-bold text-slate-200"><?php echo htmlspecialchars($row['item_name']); ?></td>
                        <td class="p-4 text-center font-mono"><?php echo number_format($row['db_qty']); ?> ط·ظ†</td>
                        <td class="p-4 text-center font-mono"><?php echo number_format($row['physical_qty']); ?> ط·ظ†</td>
                        <td class="p-4 text-center font-mono font-bold <?php echo $row['discrepancy'] > 0 ? 'text-red-400 bg-red-500/5' : 'text-slate-500'; ?>">
                            <?php echo $row['discrepancy'] > 0 ? $row['discrepancy'] . ' ط·ظ†' : 'âœ“ ظ„ط§ ظٹظˆط¬ط¯ ط¹ط¬ط²'; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- ظ…ط®ط·ط· ط¨ظٹط§ظ†ظٹ ظ„ظ„ظ…ظ‚ط§ط±ظ†ط© ظپظٹ ط§ظ„ط£ط³ظپظ„ -->
    <div class="bg-slate-900/40 p-6 rounded-2xl border border-slate-800">
        <h3 class="text-xs font-bold text-slate-300 mb-4">ًں“ˆ ظ…ظ‚ط§ط±ظ†ط© ط¨ظٹط§ظ†ظٹط© ط¨ظٹظ† ط§ظ„ظƒظ…ظٹط© ط§ظ„ط¯ظپطھط±ظٹط© ظˆط§ظ„ظƒظ…ظٹط© ط§ظ„ظپط¹ظ„ظٹط© ط§ظ„ظ…ط¬ط±ظˆط¯ط©</h3>
        <div class="h-80">
            <canvas id="shrinkageChart"></canvas>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('shrinkageChart').getContext('2d');
        const reportData = <?php echo json_encode($report_data); ?>;
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: reportData.map(r => r.item_name),
                datasets: [
                    { label: 'ط§ظ„ظƒظ…ظٹط© ط§ظ„ط¯ظپطھط±ظٹط© (ط·ظ†)', data: reportData.map(r => r.db_qty), backgroundColor: '#64748b' },
                    { label: 'ط§ظ„ظƒظ…ظٹط© ط§ظ„ظپط¹ظ„ظٹط© (ط·ظ†)', data: reportData.map(r => r.physical_qty), backgroundColor: '#a855f7' }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { labels: { color: '#94a3b8' } } },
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

