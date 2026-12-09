<?php
/** API: سجل الحركة الموحد للمخزون — v2 (Valuation, Categories, Drill-Down + Smart Guide, Analytics). */
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/stock_ledger_lib.php';
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();

try {
    $pdo = getDBConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $tenant = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo) : 0;
    if ($tenant <= 0 && PHP_SAPI === 'cli') $tenant = (int)$GLOBAL_TENANT_ID;
    if ($tenant <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized: tenant required'], JSON_UNESCAPED_UNICODE); exit; }
    $action = $_GET['action'] ?? 'summary';
    $item = isset($_GET['item']) && $_GET['item'] !== '' ? (string)$_GET['item'] : null;
    $wh = isset($_GET['wh']) && $_GET['wh'] !== '' ? (string)$_GET['wh'] : null;
    $cat = isset($_GET['cat']) && $_GET['cat'] !== '' ? (string)$_GET['cat'] : null;
    $from = isset($_GET['from']) && $_GET['from'] !== '' ? (string)$_GET['from'] : null;
    $to = isset($_GET['to']) && $_GET['to'] !== '' ? (string)$_GET['to'] : null;
    $fresh = $action === 'rebuild' ? ['rebuilt' => true, 'rows' => sl_rebuild($pdo, $tenant), 'built_at' => date('Y-m-d H:i:s')] : sl_ensure_fresh($pdo, $tenant);

    $usdRate = sl_get_usd_rate($pdo, $tenant);
    $whNames = []; foreach (sl_load($pdo, 'warehouses', $tenant) as $w) $whNames[(string)$w['id']] = $w['name'] ?? $w['id'];
    try {
        $stWhMv = $pdo->prepare("SELECT DISTINCT warehouse_id FROM stock_movements WHERE tenant_id = ? AND warehouse_id <> '' AND warehouse_id <> 'UNKNOWN'");
        $stWhMv->execute([$tenant]);
        foreach ($stWhMv->fetchAll(PDO::FETCH_COLUMN) as $mWhId) {
            $mWhId = (string)$mWhId;
            if (!isset($whNames[$mWhId])) $whNames[$mWhId] = $mWhId;
        }
    } catch (Throwable $eW) {}
    $whNames['PENDING_RECEIPT'] = 'قيد الاستلام';
    $res = ['success' => true, 'tenant' => $tenant, 'usd_rate' => $usdRate, 'ledger' => $fresh, 'warehouses' => $whNames];

    switch ($action) {
        case 'balances':
            $res['rows'] = sl_balances($pdo, $tenant, $item, $wh, $cat, $from, $to);
            break;
        case 'check_availability':
            if (!$item) throw new Exception('item required');
            $reqQty = (float)($_GET['qty'] ?? $_POST['qty'] ?? 0);
            $allowNeg = !empty($_GET['allow_negative']) && $_GET['allow_negative'] === '1';
            $res['availability'] = sl_check_available_to_sell($pdo, $tenant, $item, $wh, $reqQty, $allowNeg);
            break;
        case 'drilldown':
            $mode = (string)($_GET['mode'] ?? 'all');
            $res['drill'] = sl_drilldown($pdo, $tenant, $mode, $item, $wh, $cat, $from, $to, $whNames);
            break;
        case 'analytics':
            $res['analytics'] = sl_analytics($pdo, $tenant, $item, $wh, $cat, $from, $to, $whNames);
            break;
        case 'item_card':
            if (!$item) throw new Exception('item required');
            $res['card'] = sl_item_card($pdo, $tenant, $item, $wh, $from, $to);
            break;
        case 'reconcile':
            $rows = sl_reconcile($pdo, $tenant);
            $res['rows'] = $rows;
            $res['mismatches'] = count(array_filter($rows, fn($r) => abs($r['diff']) > 0.0001));
            break;
        case 'get_prefs':
            try {
                $prefKey = 'tenant_' . $tenant . '_stock_ledger_ui_prefs_v1';
                $stPr = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
                $stPr->execute([$prefKey]);
                $prRaw = $stPr->fetchColumn();
                $res['prefs'] = $prRaw ? (json_decode($prRaw, true) ?: []) : [];
            } catch (Throwable $e) {
                $res['prefs'] = [];
            }
            break;
        case 'save_prefs':
            $raw = file_get_contents('php://input');
            $p = json_decode($raw, true);
            if (!is_array($p)) throw new Exception('invalid prefs payload');
            $prefKey = 'tenant_' . $tenant . '_stock_ledger_ui_prefs_v1';
            $stChk = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
            $stChk->execute([$prefKey]);
            $exRow = $stChk->fetchColumn();
            $existing = ($exRow !== false && $exRow !== null) ? (json_decode((string)$exRow, true) ?: []) : [];
            $merged = array_merge($existing, $p);
            $val = json_encode($merged, JSON_UNESCAPED_UNICODE);
            if ($exRow !== false) {
                $pdo->prepare("UPDATE global_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?")->execute([$val, $prefKey]);
            } else {
                $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW())")->execute([$prefKey, $val]);
            }
            $res['saved'] = true;
            $res['prefs'] = $merged;
            break;
        case 'rebuild': case 'summary': default:
            $st = $pdo->prepare("SELECT bucket, mv_type, COUNT(*) n, ROUND(SUM(qty_base),2) base FROM stock_movements WHERE tenant_id = ? GROUP BY bucket, mv_type"); $st->execute([$tenant]);
            $res['summary'] = $st->fetchAll(PDO::FETCH_ASSOC);
            $catalog = sl_item_catalog($pdo, $tenant);
            $cats = [];
            $items = [];
            foreach ($catalog as $c) {
                $cats[$c['category']] = true;
                $items[] = [
                    'id' => $c['id'], 'name' => $c['name'], 'baseUnit' => $c['baseUnit'],
                    'category' => $c['category'], 'sub_category' => $c['sub_category'],
                    'avg_cost_base' => $c['avg_cost_base'], 'sell_price_base' => $c['sell_price_base'],
                    'units' => $c['units']
                ];
            }
            $res['items'] = $items;
            $res['categories'] = array_values(array_keys($cats));
            try {
                $prefKey = 'tenant_' . $tenant . '_stock_ledger_ui_prefs_v1';
                $stPr = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
                $stPr->execute([$prefKey]);
                $prRaw = $stPr->fetchColumn();
                if ($prRaw) $res['prefs'] = json_decode($prRaw, true);
            } catch (Throwable $e) {}
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
