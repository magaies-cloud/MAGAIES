<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once 'db_bridge.php';
$pdo = getDBConnection();

$report_data = [];
try {
    require_once __DIR__ . '/api/stock_ledger_lib.php';
    $tenant = (int)$GLOBAL_TENANT_ID;
    sl_ensure_fresh($pdo, $tenant);
    // Real supplier order count & average delivery lead time (days between purchase invoice date and GRN receipt date)
    $purDates = [];
    foreach (sl_load($pdo, 'purchase_invoices', $tenant) as $p) {
        if (!empty($p['isGRN'])) continue;
        $no = (string)($p['invoiceNo'] ?? $p['id'] ?? '');
        $dt = substr((string)($p['date'] ?? $p['createdAt'] ?? ''), 0, 10);
        if ($no && $dt) $purDates[$no] = $dt;
    }
    $st = $pdo->prepare("SELECT party, mv_type, doc_no, parent_no, mv_date FROM stock_movements WHERE tenant_id = ? AND mv_type IN ('purchase','grn') AND party IS NOT NULL AND party <> ''");
    $st->execute([$tenant]);
    $agg = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $sup = trim((string)$r['party']); if ($sup === '') continue;
        if (!isset($agg[$sup])) $agg[$sup] = ['docs' => [], 'days' => []];
        $invKey = $r['parent_no'] ?: $r['doc_no'];
        $agg[$sup]['docs'][$invKey] = true;
        if ($r['mv_type'] === 'grn' && $r['parent_no'] && isset($purDates[$r['parent_no']]) && $r['mv_date']) {
            $d1 = strtotime($purDates[$r['parent_no']]); $d2 = strtotime($r['mv_date']);
            if ($d1 && $d2 && $d2 >= $d1) $agg[$sup]['days'][] = (int)round(($d2 - $d1) / 86400);
        } elseif ($r['mv_type'] === 'purchase') {
            $agg[$sup]['days'][] = 0;
        }
    }
    foreach ($agg as $sup => $v) {
        $avgDays = count($v['days']) ? round(array_sum($v['days']) / count($v['days']), 1) : 0;
        $report_data[] = ['supplier_name' => $sup, 'order_count' => count($v['docs']), 'avg_lead_time_days' => $avgDays];
    }
    usort($report_data, fn($a, $b) => $b['order_count'] <=> $a['order_count']);
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ط²ظ…ظ† طھظˆط±ظٹط¯ ط§ظ„ظ…طµط§ظ†ط¹ - السيطرة ERP</title>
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
        <?php $page_title = 'ط²ظ…ظ† طھظˆط±ظٹط¯ ط§ظ„ظ…طµط§ظ†ط¹'; include 'includes/header.php'; ?>
    <div class="mb-6 border-b border-slate-800 pb-4 flex justify-between items-center">
        <div>
            <h1 class="text-xl font-black text-emerald-400"><i class="fa-solid fa-truck"></i> طھظ‚ط±ظٹط± ظ…طھظˆط³ط· ط²ظ…ظ† طھظˆط±ظٹط¯ ط§ظ„ظ…طµط§ظ†ط¹ ط¨ط§ظ„ظٹظˆظ… (Supplier Lead Time)</h1>
            <p class="text-slate-500 text-xs mt-1">ظٹط­ظ„ظ„ ظƒظپط§ط،ط© ظˆط³ط±ط¹ط© ط§ط³طھط¬ط§ط¨ط© ط§ظ„ظ…طµط§ظ†ط¹ ط§ظ„ظ…ط­ظ„ظٹط© ظپظٹ ط´ط­ظ† ظˆطھظˆطµظٹظ„ ط·ظ„ط¨ظٹط§طھ ط§ظ„ط´ط±ط§ط،</p>
        </div>
        <a href="smart_inventory_report.php" class="px-4 py-2 bg-slate-900 border border-slate-800 rounded-xl text-xs font-bold">ط§ظ„ط¹ظˆط¯ط© ظ„ظ„ط¨ظˆط§ط¨ط©</a>
    </div>
    <div class="bg-slate-900/40 rounded-2xl border border-slate-800 overflow-hidden shadow-md mb-8">
        <table class="w-full text-right border-collapse text-sm">
            <thead>
                <tr class="bg-slate-950 text-slate-400 text-xs border-b border-slate-800">
                    <th class="p-4 font-bold">ط§ط³ظ… ط§ظ„ظ…طµظ†ط¹ / ط§ظ„ظ…ظˆط±ط¯</th>
                    <th class="p-4 font-bold text-center">ط¹ط¯ط¯ ط·ظ„ط¨ظٹط§طھ ط§ظ„طھظˆط±ظٹط¯</th>
                    <th class="p-4 font-bold text-center text-emerald-400">ظ…طھظˆط³ط· ط²ظ…ظ† ط§ظ„طھظˆطµظٹظ„ (ظٹظˆظ…)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/50">
                <?php foreach ($report_data as $row): ?>
                    <tr class="hover:bg-slate-900/40 transition-colors">
                        <td class="p-4 font-bold text-slate-200"><?php echo htmlspecialchars($row['supplier_name']); ?></td>
                        <td class="p-4 text-center font-mono"><?php echo $row['order_count']; ?> ط·ظ„ط¨ظٹط§طھ</td>
                        <td class="p-4 text-center font-mono font-bold text-emerald-400 bg-emerald-500/5"><?php echo $row['avg_lead_time_days']; ?> ط£ظٹط§ظ…</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- ط´ط±ظٹط· ط¨ظٹط§ظ†ظٹ ط£ظپظ‚ظٹ ظپظٹ ط§ظ„ط£ط³ظپظ„ -->
    <div class="bg-slate-900/40 p-6 rounded-2xl border border-slate-800 mb-6">
        <h3 class="text-xs font-bold text-slate-300 mb-4">ًں“ٹ ظ…ط®ط·ط· ظ…طھظˆط³ط· ط£ظٹط§ظ… طھظˆط±ظٹط¯ ط§ظ„ط´ط­ظ†ط§طھ ظ„ظƒظ„ ظ…طµظ†ط¹</h3>
        <div class="h-80">
            <canvas id="leadTimeChart"></canvas>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('leadTimeChart').getContext('2d');
        const reportData = <?php echo json_encode($report_data); ?>;
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: reportData.map(r => r.supplier_name),
                datasets: [{
                    label: 'ظ…طھظˆط³ط· ط²ظ…ظ† ط§ظ„طھظˆط±ظٹط¯ (ظٹظˆظ…)',
                    data: reportData.map(r => r.avg_lead_time_days),
                    backgroundColor: '#10b981'
                }]
            },
            options: {
                indexAxis: 'y',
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

