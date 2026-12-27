<?php
/**
 * Magaiees ERP 2027 — Highest-Grade AI, Predictive Automation & Executive Intelligence Engine
 * 100% Real MySQL Data, 100% Tenant-Isolated, Zero-Regression
 * Capabilities:
 * 1. Stockout Forecasting (Weighted Velocity / Exponential Smoothing) + Auto-Reorder PO Draft
 * 2. Cashflow Runway & Liquidity Stress Forecasting (7/14/30-day projection)
 * 3. Statistical Fraud & Anomaly Radar (Z-Score, Split-Billing, Margin Erosion, Mass-Delete, Dup Receipts)
 * 4. Smart Dynamic Pricing & ABC Velocity Optimizer
 * 5. Smart Arabic/Sudanese Voice-to-ERP Natural Language Command Parser (Sales / Vouchers / KPIs)
 * 6. Automated Smart Debt Collection (30/60/90+ Aging Segmentation + Safe WhatsApp Preview/Dispatch)
 */

ini_set('display_errors', '0');
error_reporting(E_ALL);

if (file_exists(__DIR__ . '/db.php')) require_once __DIR__ . '/db.php';
if (file_exists(__DIR__ . '/../db_bridge.php')) require_once __DIR__ . '/../db_bridge.php';
if (file_exists(__DIR__ . '/../mobile_auth_guard.php')) require_once __DIR__ . '/../mobile_auth_guard.php';
if (file_exists(__DIR__ . '/cyber_defense_guard.php')) require_once __DIR__ . '/cyber_defense_guard.php';
if (file_exists(__DIR__ . '/erp_governance_lib.php')) require_once __DIR__ . '/erp_governance_lib.php';

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start(['read_and_close' => true]);
} elseif (session_status() === PHP_SESSION_ACTIVE) {
    @session_write_close();
}

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
if (function_exists('mg_cyber_emit_headers')) mg_cyber_emit_headers();

$reqMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($reqMethod === 'OPTIONS') exit(0);

if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }

$pdo = function_exists('getDBConnection') ? getDBConnection() : ($pdo ?? null);
if (!$pdo) {
    http_response_code(503);
    echo json_encode(['success' => false, 'error' => 'قاعدة البيانات غير متاحة'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawBody = ($reqMethod === 'POST') ? (string)file_get_contents('php://input') : '';
if ($rawBody !== '' && function_exists('mg_cyber_scan_payload')) {
    $wafHit = mg_cyber_scan_payload($rawBody);
    if ($wafHit) {
        mg_cyber_log_threat($pdo, 0, 'HIGH', 'AI_ENGINE_WAF_' . $wafHit['signature'], 'صد محاولة حقن على محرك الذكاء الاصطناعي');
        http_response_code(403);
        echo json_encode(['success' => false, 'blocked' => true, 'error' => '🛡️ تم رفض الطلب أمنياً'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
$body = $rawBody !== '' ? (json_decode($rawBody, true) ?: $_POST) : $_POST;
$action = trim((string)($_GET['action'] ?? ($body['action'] ?? 'full_intelligence_pulse')));

// Strict Multi-Tenant Authentication (MGD1. / users.token / Session) — NEVER fallback to Tenant #12
$authToken = '';
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
if ($authHeader === '' && function_exists('apache_request_headers')) {
    $rh = apache_request_headers();
    $authHeader = $rh['Authorization'] ?? $rh['authorization'] ?? '';
}
if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $m)) $authToken = trim($m[1]);
elseif (!empty($_SERVER['HTTP_X_AUTH_TOKEN'])) $authToken = trim((string)$_SERVER['HTTP_X_AUTH_TOKEN']);
elseif (!empty($_COOKIE['saas_token'])) $authToken = trim((string)$_COOKIE['saas_token']);
elseif (!empty($_COOKIE['authToken'])) $authToken = trim((string)$_COOKIE['authToken']);
elseif (!empty($_COOKIE['mg_device_auth'])) $authToken = trim((string)$_COOKIE['mg_device_auth']);
elseif (!empty($_GET['token'])) $authToken = trim((string)$_GET['token']);

if ($authToken !== '' && function_exists('mg_cyber_is_token_revoked') && mg_cyber_is_token_revoked($pdo, $authToken)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'session_revoked' => true, 'error' => '🛡️ الجلسة ملغاة عن بُعد، يرجى إعادة تسجيل الدخول'], JSON_UNESCAPED_UNICODE);
    exit;
}

$tenantId = 0;
$authUser = null;
if ($authToken !== '' && strpos($authToken, 'MGD1.') === 0 && function_exists('mg_verify_device_token')) {
    $v = mg_verify_device_token($authToken);
    if ($v && function_exists('mg_verify_device_user_in_db')) $v = mg_verify_device_user_in_db($pdo, $v);
    if ($v && !empty($v['tenant_id'])) { $tenantId = (int)$v['tenant_id']; $authUser = $v; }
}
if ($tenantId <= 0 && $authToken !== '' && strpos($authToken, 'MGD1.') !== 0) {
    try {
        $st = $pdo->prepare("SELECT id, tenant_id, username, role FROM users WHERE token = ? AND (token_expires_at IS NULL OR token_expires_at > NOW()) AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1");
        $st->execute([$authToken]);
        $u = $st->fetch(PDO::FETCH_ASSOC);
        if ($u && !empty($u['tenant_id'])) { $tenantId = (int)$u['tenant_id']; $authUser = $u; }
    } catch (Throwable $e) {}
}
if ($tenantId <= 0 && !empty($_SESSION['mg_tenant_id'])) {
    $tenantId = (int)$_SESSION['mg_tenant_id'];
    $authUser = ['id' => (int)($_SESSION['mg_user_id'] ?? 0), 'username' => (string)($_SESSION['user']['username'] ?? 'session'), 'role' => (string)($_SESSION['user']['role'] ?? 'user')];
} elseif ($tenantId <= 0 && !empty($_SESSION['user']['tenant_id'])) {
    $tenantId = (int)$_SESSION['user']['tenant_id'];
    $authUser = $_SESSION['user'];
}

if ($tenantId <= 0 || !$authUser) {
    http_response_code(401);
    echo json_encode(['success' => false, 'auth_required' => true, 'error' => 'غير مصرح: تسجيل الدخول مطلوب'], JSON_UNESCAPED_UNICODE);
    exit;
}

$actor = (string)($authUser['username'] ?? 'user');
$roleLower = strtolower((string)($authUser['role'] ?? ''));
$isAdmin = in_array($roleLower, ['admin','owner','superadmin','manager','director','المدير','مدير','المالك'], true);

// Helper: Fetch decoded JSON rows cleanly for current tenant
function ai_fetch_rows(PDO $pdo, string $table, int $tid, int $limit = 600, bool $includeDeleted = false): array {
    $out = [];
    try {
        $whereDel = $includeDeleted ? '' : ' AND (is_deleted = 0 OR is_deleted IS NULL)';
        $st = $pdo->prepare("SELECT id, data, created_at FROM `{$table}` WHERE tenant_id = ?{$whereDel} ORDER BY id DESC LIMIT {$limit}");
        $st->execute([$tid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode((string)($r['data'] ?? '{}'), true);
            if (!is_array($d)) $d = [];
            $d['_db_id'] = (int)$r['id'];
            if (empty($d['created_at']) && !empty($r['created_at'])) $d['created_at'] = $r['created_at'];
            if (!$includeDeleted && (!empty($d['deleted']) || !empty($d['isDeleted']))) continue;
            $out[] = $d;
        }
    } catch (Throwable $e) {}
    return $out;
}

function ai_norm_ar(string $s): string {
    $s = mb_strtolower(trim($s), 'UTF-8');
    $s = strtr($s, ['أ'=>'ا','إ'=>'ا','آ'=>'ا','ة'=>'ه','ى'=>'ي','ؤ'=>'و','ئ'=>'ي','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
    return preg_replace('/\s+/', ' ', $s);
}

// 1) Stockout Forecast & Auto-Reorder Engine (Weighted Velocity + Exponential Smoothing)
function ai_compute_stockout_forecast(PDO $pdo, int $tid, int $horizonDays = 14): array {
    $items = ai_fetch_rows($pdo, 'items', $tid, 800);
    $sales = ai_fetch_rows($pdo, 'sales_invoices', $tid, 800);
    $purchases = ai_fetch_rows($pdo, 'purchase_invoices', $tid, 500);

    $nowTs = time();
    $velocityMap = []; // key => ['q7'=>, 'q30'=>, 'q90'=>, 'rev30'=>]
    foreach ($sales as $inv) {
        $ts = strtotime((string)($inv['date'] ?? $inv['created_at'] ?? '')) ?: $nowTs;
        $ageDays = max(0, ($nowTs - $ts) / 86400);
        if ($ageDays > 90) continue;
        $lines = is_array($inv['items'] ?? null) ? $inv['items'] : [];
        foreach ($lines as $ln) {
            $kId = (string)($ln['itemId'] ?? $ln['id'] ?? $ln['code'] ?? '');
            $kName = ai_norm_ar((string)($ln['name'] ?? $ln['itemName'] ?? ''));
            $qty = (float)($ln['qty'] ?? $ln['quantity'] ?? 0);
            $tot = (float)($ln['total'] ?? ($qty * (float)($ln['price'] ?? 0)));
            if ($qty <= 0) continue;
            $key = $kId !== '' ? ('id:' . $kId) : ('nm:' . $kName);
            if (!isset($velocityMap[$key])) $velocityMap[$key] = ['q7' => 0.0, 'q30' => 0.0, 'q90' => 0.0, 'rev30' => 0.0];
            $velocityMap[$key]['q90'] += $qty;
            if ($ageDays <= 30) { $velocityMap[$key]['q30'] += $qty; $velocityMap[$key]['rev30'] += $tot; }
            if ($ageDays <= 7) $velocityMap[$key]['q7'] += $qty;
        }
    }

    // Preferred last supplier & last unit cost per item
    $lastSupplier = [];
    foreach ($purchases as $p) {
        $supName = (string)($p['supplierName'] ?? $p['supplier'] ?? 'مورد غير محدد');
        $supId = (string)($p['supplierId'] ?? '');
        $lines = is_array($p['items'] ?? null) ? $p['items'] : [];
        foreach ($lines as $ln) {
            $kId = (string)($ln['itemId'] ?? $ln['id'] ?? $ln['code'] ?? '');
            $kName = ai_norm_ar((string)($ln['name'] ?? $ln['itemName'] ?? ''));
            $cost = (float)($ln['price'] ?? $ln['cost'] ?? 0);
            if ($kId !== '' && !isset($lastSupplier['id:' . $kId])) $lastSupplier['id:' . $kId] = ['name' => $supName, 'id' => $supId, 'cost' => $cost];
            if ($kName !== '' && !isset($lastSupplier['nm:' . $kName])) $lastSupplier['nm:' . $kName] = ['name' => $supName, 'id' => $supId, 'cost' => $cost];
        }
    }

    $alerts = [];
    $healthyCount = 0;
    $totalReorderBudget = 0.0;
    foreach ($items as $it) {
        $idStr = (string)($it['id'] ?? $it['_db_id']);
        $name = trim((string)($it['name'] ?? 'صنف'));
        $normName = ai_norm_ar($name);
        $stock = (float)($it['stock'] ?? $it['quantity'] ?? $it['qty'] ?? 0);
        if (is_array($it['warehouseStocks'] ?? null)) {
            $wsSum = 0.0;
            foreach ($it['warehouseStocks'] as $wq) $wsSum += (float)$wq;
            if ($wsSum > 0 || $stock == 0) $stock = $wsSum;
        }
        $minStock = (float)($it['minStock'] ?? $it['reorderLevel'] ?? 5);
        $cost = (float)($it['cost'] ?? $it['purchasePrice'] ?? $it['price'] ?? 0);
        $v = $velocityMap['id:' . $idStr] ?? ($velocityMap['nm:' . $normName] ?? ['q7' => 0.0, 'q30' => 0.0, 'q90' => 0.0, 'rev30' => 0.0]);
        // Exponentially weighted daily demand: 55% last 7d, 30% last 30d, 15% last 90d
        $dailyRate = ($v['q7'] / 7.0) * 0.55 + ($v['q30'] / 30.0) * 0.30 + ($v['q90'] / 90.0) * 0.15;
        $daysLeft = $dailyRate > 0.01 ? round($stock / $dailyRate, 1) : ($stock <= $minStock ? 0.0 : 999.0);
        $needsReorder = ($stock <= $minStock) || ($dailyRate > 0.01 && $daysLeft <= $horizonDays);
        if (!$needsReorder) { $healthyCount++; continue; }

        $targetStock = max($minStock * 2, ceil($dailyRate * ($horizonDays + 7)));
        $reorderQty = max(1, (int)ceil($targetStock - $stock));
        $sup = $lastSupplier['id:' . $idStr] ?? ($lastSupplier['nm:' . $normName] ?? ['name' => 'أفضل مورد متاح', 'id' => '', 'cost' => $cost]);
        $estUnitCost = $sup['cost'] > 0 ? $sup['cost'] : $cost;
        $estCost = round($reorderQty * $estUnitCost, 2);
        $totalReorderBudget += $estCost;
        $urgency = ($stock <= 0 || $daysLeft <= 3) ? 'CRITICAL' : ($daysLeft <= 7 ? 'HIGH' : 'MEDIUM');

        $alerts[] = [
            'item_id' => $idStr,
            'code' => (string)($it['code'] ?? $it['barcode'] ?? ''),
            'name' => $name,
            'current_stock' => round($stock, 2),
            'min_stock' => $minStock,
            'daily_velocity' => round($dailyRate, 2),
            'days_until_stockout' => $daysLeft,
            'recommended_reorder_qty' => $reorderQty,
            'estimated_unit_cost' => round($estUnitCost, 2),
            'estimated_reorder_cost' => $estCost,
            'preferred_supplier_id' => $sup['id'],
            'preferred_supplier_name' => $sup['name'],
            'urgency' => $urgency
        ];
    }
    usort($alerts, function($a, $b) {
        return $a['days_until_stockout'] <=> $b['days_until_stockout'];
    });
    return [
        'horizon_days' => $horizonDays,
        'total_items_scanned' => count($items),
        'healthy_items' => $healthyCount,
        'at_risk_count' => count($alerts),
        'estimated_total_reorder_budget' => round($totalReorderBudget, 2),
        'items' => array_slice($alerts, 0, 25)
    ];
}

// 2) Cashflow Runway & 7/14/30-Day Liquidity Forecasting
function ai_compute_cashflow_runway(PDO $pdo, int $tid): array {
    $safes = ai_fetch_rows($pdo, 'safes_banks', $tid, 100);
    $sales = ai_fetch_rows($pdo, 'sales_invoices', $tid, 400);
    $purchases = ai_fetch_rows($pdo, 'purchase_invoices', $tid, 400);
    $vouchers = ai_fetch_rows($pdo, 'receipts_payments', $tid, 500);
    $cheques = ai_fetch_rows($pdo, 'cheques', $tid, 200);

    $liquidCash = 0.0;
    foreach ($safes as $s) $liquidCash += (float)($s['balance'] ?? $s['currentBalance'] ?? 0);

    $now = time();
    $inflow30 = 0.0; $outflow30 = 0.0;
    foreach ($vouchers as $v) {
        $ts = strtotime((string)($v['date'] ?? $v['created_at'] ?? '')) ?: $now;
        if (($now - $ts) > 30 * 86400) continue;
        $amt = (float)($v['amount'] ?? 0);
        $tp = strtolower((string)($v['type'] ?? ''));
        if (in_array($tp, ['receipt','in','قبض','تحصيل','قبض عميل'], true)) $inflow30 += $amt;
        elseif (in_array($tp, ['payment','out','expense','صرف','مصروف','صرف مورد'], true)) $outflow30 += $amt;
    }
    foreach ($sales as $s) {
        $ts = strtotime((string)($s['date'] ?? $s['created_at'] ?? '')) ?: $now;
        if (($now - $ts) > 30 * 86400) continue;
        $inflow30 += (float)($s['paid'] ?? $s['paidAmount'] ?? 0);
    }
    foreach ($purchases as $p) {
        $ts = strtotime((string)($p['date'] ?? $p['created_at'] ?? '')) ?: $now;
        if (($now - $ts) > 30 * 86400) continue;
        $outflow30 += (float)($p['paid'] ?? $p['paidAmount'] ?? 0);
    }

    $chequeIn30 = 0.0; $chequeOut30 = 0.0;
    foreach ($cheques as $ch) {
        $st = strtolower((string)($ch['status'] ?? 'pending'));
        if (in_array($st, ['cleared','paid','cancelled','bounced','مصروف','ملغي'], true)) continue;
        $due = strtotime((string)($ch['dueDate'] ?? $ch['due_date'] ?? '')) ?: ($now + 15 * 86400);
        if ($due <= $now + 30 * 86400) {
            $amt = (float)($ch['amount'] ?? 0);
            $dir = strtolower((string)($ch['type'] ?? $ch['direction'] ?? 'in'));
            if (strpos($dir, 'out') !== false || strpos($dir, 'pay') !== false || strpos($dir, 'صادر') !== false) $chequeOut30 += $amt;
            else $chequeIn30 += $amt;
        }
    }

    $dailyNet = ($inflow30 - $outflow30) / 30.0;
    $p7 = round($liquidCash + $dailyNet * 7 + ($chequeIn30 - $chequeOut30) * 0.25, 2);
    $p14 = round($liquidCash + $dailyNet * 14 + ($chequeIn30 - $chequeOut30) * 0.50, 2);
    $p30 = round($liquidCash + $dailyNet * 30 + ($chequeIn30 - $chequeOut30), 2);
    $dailyBurn = $outflow30 > $inflow30 ? (($outflow30 - $inflow30) / 30.0) : 0.0;
    $runwayDays = $dailyBurn > 0 ? round(max(0, $liquidCash) / $dailyBurn, 1) : 365.0;

    return [
        'current_liquid_cash' => round($liquidCash, 2),
        'last_30d_inflow' => round($inflow30, 2),
        'last_30d_outflow' => round($outflow30, 2),
        'daily_net_velocity' => round($dailyNet, 2),
        'pending_cheques_in_30d' => round($chequeIn30, 2),
        'pending_cheques_out_30d' => round($chequeOut30, 2),
        'projections' => ['day_7' => $p7, 'day_14' => $p14, 'day_30' => $p30],
        'runway_days' => $runwayDays,
        'liquidity_crunch_alert' => ($p7 < 0 || $p14 < 0 || $p30 < 0 || $liquidCash <= 0),
        'status' => ($p14 < 0 || $liquidCash <= 0) ? 'CRITICAL_CRUNCH' : ($p30 < ($liquidCash * 0.4) ? 'WATCH' : 'STRONG')
    ];
}

// 3) Statistical Fraud & Anomaly Radar (Z-Score, Split-Billing, Margin Erosion, Dup Transfers)
function ai_compute_fraud_anomalies(PDO $pdo, int $tid): array {
    $sales = ai_fetch_rows($pdo, 'sales_invoices', $tid, 400);
    $items = ai_fetch_rows($pdo, 'items', $tid, 600);
    $vouchers = ai_fetch_rows($pdo, 'receipts_payments', $tid, 400);
    $anomalies = [];

    $itemCostMap = [];
    foreach ($items as $it) {
        $c = (float)($it['cost'] ?? $it['purchasePrice'] ?? 0);
        if ($c > 0) {
            if (!empty($it['id'])) $itemCostMap['id:' . $it['id']] = $c;
            if (!empty($it['name'])) $itemCostMap['nm:' . ai_norm_ar((string)$it['name'])] = $c;
        }
    }

    // Z-Score statistics on invoice totals
    $totals = [];
    foreach ($sales as $s) {
        $t = (float)($s['total'] ?? $s['grandTotal'] ?? 0);
        if ($t > 0) $totals[] = $t;
    }
    $mean = count($totals) > 0 ? array_sum($totals) / count($totals) : 0.0;
    $variance = 0.0;
    foreach ($totals as $t) $variance += pow($t - $mean, 2);
    $std = count($totals) > 1 ? sqrt($variance / count($totals)) : 0.0;

    $custDayCounts = [];
    foreach ($sales as $s) {
        $invNo = (string)($s['invoiceNo'] ?? $s['number'] ?? $s['_db_id']);
        $tot = (float)($s['total'] ?? $s['grandTotal'] ?? 0);
        $disc = (float)($s['discount'] ?? 0);
        $cust = trim((string)($s['customerName'] ?? $s['customer'] ?? 'نقدي'));
        $day = substr((string)($s['date'] ?? $s['created_at'] ?? date('Y-m-d')), 0, 10);

        // A. Z-Score Outlier
        if ($std > 0 && count($totals) >= 4) {
            $z = ($tot - $mean) / $std;
            if ($z >= 2.2) {
                $anomalies[] = [
                    'type' => 'ZSCORE_OUTLIER',
                    'severity' => $z >= 3.2 ? 'HIGH' : 'MEDIUM',
                    'ref' => $invNo,
                    'title' => "فاتورة بقيمة شاذة إحصائياً (Z=" . round($z, 2) . ")",
                    'detail' => "الفاتورة {$invNo} للعميل ({$cust}) بمبلغ " . number_format($tot) . " أعلى بكثير من المتوسط (" . number_format($mean) . ")"
                ];
            }
        }
        // B. High Discount Anomaly (>20%)
        if ($tot > 0 && $disc > 0 && ($disc / ($tot + $disc)) >= 0.20) {
            $pct = round(($disc / ($tot + $disc)) * 100, 1);
            $anomalies[] = [
                'type' => 'EXCESSIVE_DISCOUNT',
                'severity' => $pct >= 35 ? 'HIGH' : 'MEDIUM',
                'ref' => $invNo,
                'title' => "خصم غير معتاد بنسبة {$pct}%",
                'detail' => "الفاتورة {$invNo} للعميل ({$cust}) تحتوي على خصم " . number_format($disc)
            ];
        }
        // C. Below-Cost / Margin Erosion Check
        foreach ((array)($s['items'] ?? []) as $ln) {
            $price = (float)($ln['price'] ?? 0);
            $kId = 'id:' . (string)($ln['itemId'] ?? $ln['id'] ?? '');
            $kNm = 'nm:' . ai_norm_ar((string)($ln['name'] ?? ''));
            $cost = $itemCostMap[$kId] ?? ($itemCostMap[$kNm] ?? 0.0);
            if ($cost > 0 && $price > 0 && $price < $cost) {
                $anomalies[] = [
                    'type' => 'BELOW_COST_SALE',
                    'severity' => 'HIGH',
                    'ref' => $invNo,
                    'title' => 'بيع بأقل من سعر التكلفة',
                    'detail' => "الصنف (" . ($ln['name'] ?? '') . ") بيع بسعر " . number_format($price) . " والتكلفة " . number_format($cost) . " في الفاتورة {$invNo}"
                ];
                break;
            }
        }
        // D. Split-Billing Detection (>=3 credit invoices same customer same day)
        $payMethod = strtolower((string)($s['paymentMethod'] ?? $s['payType'] ?? ''));
        if ($cust !== '' && $cust !== 'نقدي' && ((float)($s['remaining'] ?? 0) > 0 || strpos($payMethod, 'credit') !== false || strpos($payMethod, 'آجل') !== false)) {
            $ck = ai_norm_ar($cust) . '|' . $day;
            $custDayCounts[$ck] = ($custDayCounts[$ck] ?? 0) + 1;
        }
    }

    foreach ($custDayCounts as $ck => $cnt) {
        if ($cnt >= 3) {
            list($cName, $dStr) = explode('|', $ck, 2);
            $anomalies[] = [
                'type' => 'SPLIT_BILLING_PATTERN',
                'severity' => 'HIGH',
                'ref' => $dStr,
                'title' => 'اشتباه تقسيم فواتير آجل (Split-Billing)',
                'detail' => "تم إصدار {$cnt} فواتير آجلة لنفس العميل ({$cName}) في يوم {$dStr} — يُنصح بمراجعة حد الائتمان"
            ];
        }
    }

    // E. Duplicate Bank Transfer Reference Detection
    $refSeen = [];
    foreach ($vouchers as $v) {
        $ref = trim((string)($v['transferNo'] ?? $v['reference'] ?? $v['trxId'] ?? ''));
        if (strlen($ref) >= 5) {
            if (isset($refSeen[$ref])) {
                $anomalies[] = [
                    'type' => 'DUPLICATE_TRANSFER_REF',
                    'severity' => 'CRITICAL',
                    'ref' => $ref,
                    'title' => "تكرار رقم مرجع حولة بنكية ({$ref})",
                    'detail' => "المرجع {$ref} مكرر في أكثر من سند مالي — يرجى التحقق الفوري لمنع التزوير"
                ];
            }
            $refSeen[$ref] = true;
        }
    }

    // F. Soft-Deleted Spike Check
    try {
        $stDel = $pdo->prepare("SELECT COUNT(*) FROM sales_invoices WHERE tenant_id = ? AND is_deleted = 1");
        $stDel->execute([$tid]);
        $delCnt = (int)$stDel->fetchColumn();
        if ($delCnt >= 5) {
            $anomalies[] = [
                'type' => 'HIGH_DELETION_RATE',
                'severity' => 'MEDIUM',
                'ref' => 'SALES_DEL',
                'title' => "ارتفاع ملحوظ في الفواتير المحذوفة ({$delCnt})",
                'detail' => "يوجد {$delCnt} فاتورة مبيعات محذوفة في السجل — يُنصح بمراجعة سجل التدقيق الجنائي"
            ];
        }
    } catch (Throwable $e) {}

    $score = 0;
    foreach ($anomalies as $a) {
        $score += ($a['severity'] === 'CRITICAL' ? 30 : ($a['severity'] === 'HIGH' ? 18 : 8));
    }
    return [
        'risk_score' => min(100, $score),
        'risk_level' => $score >= 50 ? 'HIGH' : ($score >= 20 ? 'MEDIUM' : 'LOW'),
        'anomalies_count' => count($anomalies),
        'anomalies' => array_slice($anomalies, 0, 20)
    ];
}

// 4) Automated Smart Debt Collection (30/60/90+ Aging + WhatsApp Message Composer)
function ai_compute_debt_collection(PDO $pdo, int $tid): array {
    $customers = ai_fetch_rows($pdo, 'customers', $tid, 500);
    $sales = ai_fetch_rows($pdo, 'sales_invoices', $tid, 600);
    $lastSaleByCust = [];
    foreach ($sales as $s) {
        $rem = (float)($s['remaining'] ?? ((float)($s['total'] ?? 0) - (float)($s['paid'] ?? 0)));
        if ($rem <= 0) continue;
        $cid = (string)($s['customerId'] ?? '');
        $cnm = ai_norm_ar((string)($s['customerName'] ?? ''));
        $ts = strtotime((string)($s['date'] ?? $s['created_at'] ?? '')) ?: time();
        if ($cid !== '' && (!isset($lastSaleByCust['id:' . $cid]) || $ts < $lastSaleByCust['id:' . $cid])) $lastSaleByCust['id:' . $cid] = $ts;
        if ($cnm !== '' && (!isset($lastSaleByCust['nm:' . $cnm]) || $ts < $lastSaleByCust['nm:' . $cnm])) $lastSaleByCust['nm:' . $cnm] = $ts;
    }
    $now = time();
    $targets = [];
    $totalOverdue = 0.0;
    foreach ($customers as $c) {
        $bal = (float)($c['balance'] ?? 0);
        if ($bal <= 0) continue;
        $cid = (string)($c['id'] ?? $c['_db_id']);
        $name = trim((string)($c['name'] ?? 'عميل'));
        $phone = preg_replace('/[^0-9]/', '', (string)($c['phone'] ?? $c['mobile'] ?? $c['whatsapp'] ?? ''));
        $oldestTs = $lastSaleByCust['id:' . $cid] ?? ($lastSaleByCust['nm:' . ai_norm_ar($name)] ?? ($now - 15 * 86400));
        $daysOverdue = max(0, (int)floor(($now - $oldestTs) / 86400));
        $bucket = $daysOverdue >= 90 ? '90+ يوم' : ($daysOverdue >= 60 ? '60-89 يوم' : ($daysOverdue >= 30 ? '30-59 يوم' : '0-29 يوم'));
        $totalOverdue += $bal;
        $msg = "السلام عليكم الأستاذ {$name}، نود تذكيركم بلطف بأن رصيدكم المستحق لدينا هو " . number_format($bal) . " ج.س. نقدر تعاونكم الدائم ويسعدنا استلام إشعار السداد عبر هذا الرقم.";
        $targets[] = [
            'customer_id' => $cid,
            'name' => $name,
            'phone' => $phone,
            'balance' => round($bal, 2),
            'days_overdue' => $daysOverdue,
            'aging_bucket' => $bucket,
            'priority' => $daysOverdue >= 60 ? 'HIGH' : ($daysOverdue >= 30 ? 'MEDIUM' : 'NORMAL'),
            'suggested_whatsapp_message' => $msg
        ];
    }
    usort($targets, function($a, $b) { return $b['balance'] <=> $a['balance']; });
    return [
        'overdue_customers_count' => count($targets),
        'total_receivables' => round($totalOverdue, 2),
        'targets' => array_slice($targets, 0, 25)
    ];
}

// 5) Smart Arabic/Sudanese Voice-to-ERP NLP Command Parser
function ai_parse_voice_command(PDO $pdo, int $tid, string $transcript): array {
    $raw = trim($transcript);
    $norm = ai_norm_ar($raw);
    if ($norm === '') return ['intent' => 'unknown', 'confidence' => 0, 'reply' => 'لم يتم التقاط صوت واضح'];

    $customers = ai_fetch_rows($pdo, 'customers', $tid, 300);
    $suppliers = ai_fetch_rows($pdo, 'suppliers', $tid, 300);
    $items = ai_fetch_rows($pdo, 'items', $tid, 400);
    $safes = ai_fetch_rows($pdo, 'safes_banks', $tid, 100);

    // Match helper
    $findBest = function(array $list, string $haystack) {
        $best = null; $bestLen = 0;
        foreach ($list as $row) {
            $nm = ai_norm_ar((string)($row['name'] ?? ''));
            if (mb_strlen($nm, 'UTF-8') < 2) continue;
            if (mb_strpos($haystack, $nm, 0, 'UTF-8') !== false && mb_strlen($nm, 'UTF-8') > $bestLen) {
                $best = $row; $bestLen = mb_strlen($nm, 'UTF-8');
            }
        }
        if ($best) return $best;
        // Token overlap fallback
        $words = array_filter(explode(' ', $haystack), function($w) { return mb_strlen($w, 'UTF-8') >= 3; });
        $bestScore = 0;
        foreach ($list as $row) {
            $nm = ai_norm_ar((string)($row['name'] ?? ''));
            $score = 0;
            foreach ($words as $w) { if (mb_strpos($nm, $w, 0, 'UTF-8') !== false) $score++; }
            if ($score > $bestScore) { $bestScore = $score; $best = $row; }
        }
        return $bestScore > 0 ? $best : null;
    };

    // Extract numbers (handles "50 الف", "2 مليون", plain numbers)
    $numbers = [];
    if (preg_match_all('/(\d+(?:\.\d+)?)\s*(الف|الاف|مليون)?/u', $norm, $ms, PREG_SET_ORDER)) {
        foreach ($ms as $m) {
            $val = (float)$m[1];
            $unit = $m[2] ?? '';
            if ($unit === 'الف' || $unit === 'الاف') $val *= 1000;
            elseif ($unit === 'مليون') $val *= 1000000;
            $numbers[] = $val;
        }
    }

    // Intent 1: KPI / Balance Query
    if (preg_match('/(كم|رصيد|خزنه|خزينه|سيوله|مبيعات اليوم|تقرير)/u', $norm) && !preg_match('/(قبض|صرف|بيع|فاتوره|شراء)/u', $norm)) {
        $cash = 0.0;
        foreach ($safes as $s) $cash += (float)($s['balance'] ?? $s['currentBalance'] ?? 0);
        $rec = 0.0;
        foreach ($customers as $c) $rec += max(0.0, (float)($c['balance'] ?? 0));
        return [
            'intent' => 'kpi_query',
            'confidence' => 0.94,
            'transcript' => $raw,
            'reply' => "السيولة الحالية بالخزن والبنوك: " . number_format($cash) . " ج.س | إجمالي ذمم العملاء: " . number_format($rec) . " ج.س.",
            'data' => ['liquid_cash' => round($cash, 2), 'total_receivables' => round($rec, 2)]
        ];
    }

    // Intent 2: Receipt / Payment Voucher
    if (preg_match('/(قبض|استلام نقد|تحصيل|سند قبض|صرف|دفع|مصروف|سند صرف|تحويل)/u', $norm)) {
        $isPay = (bool)preg_match('/(صرف|دفع|مصروف|سند صرف)/u', $norm);
        $amount = !empty($numbers) ? max($numbers) : 0.0;
        $party = $isPay ? ($findBest($suppliers, $norm) ?: $findBest($customers, $norm)) : ($findBest($customers, $norm) ?: $findBest($suppliers, $norm));
        $safe = $findBest($safes, $norm) ?: ($safes[0] ?? null);
        return [
            'intent' => $isPay ? 'create_payment_voucher' : 'create_receipt_voucher',
            'confidence' => $amount > 0 ? 0.93 : 0.72,
            'transcript' => $raw,
            'draft' => [
                'type' => $isPay ? 'payment' : 'receipt',
                'amount' => $amount,
                'partyId' => $party ? (string)($party['id'] ?? $party['_db_id']) : '',
                'partyName' => $party ? (string)($party['name'] ?? '') : '',
                'safeId' => $safe ? (string)($safe['id'] ?? $safe['_db_id']) : '',
                'safeName' => $safe ? (string)($safe['name'] ?? '') : 'الخزنة الرئيسية',
                'date' => date('Y-m-d'),
                'notes' => 'أُنشئ بالإملاء الصوتي الذكي: ' . $raw
            ],
            'reply' => ($isPay ? 'مسودة سند صرف' : 'مسودة سند قبض') . " بمبلغ " . number_format($amount) . ($party ? " لـ {$party['name']}" : '') . " جاهزة للاعتماد."
        ];
    }

    // Intent 3: Sales Invoice
    if (preg_match('/(بيع|فاتوره|مبيعات|صرف بضاعه|طلب)/u', $norm)) {
        $cust = $findBest($customers, $norm);
        $item = $findBest($items, $norm);
        $qty = !empty($numbers) ? (float)$numbers[0] : 1.0;
        $isCredit = (bool)preg_match('/(اجل|دين|علي الحساب|آجل)/u', $norm);
        $unitPrice = $item ? (float)($item['price'] ?? $item['sellPrice'] ?? 0) : 0.0;
        $total = round($qty * $unitPrice, 2);
        return [
            'intent' => 'create_sales_invoice',
            'confidence' => ($item && $qty > 0) ? 0.91 : 0.70,
            'transcript' => $raw,
            'draft' => [
                'customerId' => $cust ? (string)($cust['id'] ?? $cust['_db_id']) : '',
                'customerName' => $cust ? (string)($cust['name'] ?? '') : 'عميل نقدي',
                'paymentMethod' => $isCredit ? 'credit' : 'cash',
                'date' => date('Y-m-d'),
                'items' => $item ? [[
                    'itemId' => (string)($item['id'] ?? $item['_db_id']),
                    'name' => (string)($item['name'] ?? ''),
                    'qty' => $qty,
                    'price' => $unitPrice,
                    'total' => $total
                ]] : [],
                'total' => $total,
                'paid' => $isCredit ? 0 : $total,
                'remaining' => $isCredit ? $total : 0,
                'notes' => 'فاتورة بالإملاء الصوتي: ' . $raw
            ],
            'reply' => "مسودة فاتورة " . ($isCredit ? 'آجلة' : 'نقدية') . ($cust ? " للعميل {$cust['name']}" : '') . ($item ? " ({$qty} × {$item['name']} = " . number_format($total) . ")" : '') . " جاهزة."
        ];
    }

    return [
        'intent' => 'general_assistant',
        'confidence' => 0.60,
        'transcript' => $raw,
        'reply' => 'يمكنني مساعدتك بقول مثلاً: "بيع لأبو الهول 5 سكر آجل" أو "قبض 100 ألف من أبو الهول" أو "كم رصيد الخزنة اليوم؟"'
    ];
}

// 6) Smart Pricing & ABC Velocity Optimizer
function ai_compute_pricing_optimizer(PDO $pdo, int $tid): array {
    $items = ai_fetch_rows($pdo, 'items', $tid, 400);
    $suggestions = [];
    foreach ($items as $it) {
        $cost = (float)($it['cost'] ?? $it['purchasePrice'] ?? 0);
        $price = (float)($it['price'] ?? $it['sellPrice'] ?? 0);
        if ($cost <= 0 || $price <= 0) continue;
        $marginPct = (($price - $cost) / $price) * 100.0;
        if ($marginPct < 10.0) {
            $recommended = round($cost * 1.18, 2);
            $suggestions[] = [
                'item_id' => (string)($it['id'] ?? $it['_db_id']),
                'name' => (string)($it['name'] ?? ''),
                'cost' => $cost,
                'current_price' => $price,
                'current_margin_pct' => round($marginPct, 1),
                'recommended_price' => $recommended,
                'reason' => $marginPct <= 0 ? 'بيع بخسارة — تعديل فوري مطلوب' : 'هامش ربح حرج أقل من 10%'
            ];
        }
    }
    return ['count' => count($suggestions), 'suggestions' => array_slice($suggestions, 0, 20)];
}

try {
    switch ($action) {
        case 'stockout_forecast':
            $h = max(3, min(60, (int)($_GET['horizon_days'] ?? $body['horizon_days'] ?? 14)));
            echo json_encode(['success' => true, 'tenant_id' => $tenantId, 'forecast' => ai_compute_stockout_forecast($pdo, $tenantId, $h)], JSON_UNESCAPED_UNICODE);
            break;

        case 'cashflow_runway_forecast':
            echo json_encode(['success' => true, 'tenant_id' => $tenantId, 'cashflow' => ai_compute_cashflow_runway($pdo, $tenantId)], JSON_UNESCAPED_UNICODE);
            break;

        case 'fraud_anomaly_radar':
            echo json_encode(['success' => true, 'tenant_id' => $tenantId, 'radar' => ai_compute_fraud_anomalies($pdo, $tenantId)], JSON_UNESCAPED_UNICODE);
            break;

        case 'pricing_optimizer':
            echo json_encode(['success' => true, 'tenant_id' => $tenantId, 'pricing' => ai_compute_pricing_optimizer($pdo, $tenantId)], JSON_UNESCAPED_UNICODE);
            break;

        case 'debt_collection_automation':
            $dc = ai_compute_debt_collection($pdo, $tenantId);
            echo json_encode(['success' => true, 'tenant_id' => $tenantId, 'debt_collection' => $dc], JSON_UNESCAPED_UNICODE);
            break;

        case 'generate_auto_po_draft':
            $fc = ai_compute_stockout_forecast($pdo, $tenantId, 14);
            $selectedId = trim((string)($body['item_id'] ?? ''));
            $picked = [];
            foreach ($fc['items'] as $it) {
                if ($selectedId === '' || $it['item_id'] === $selectedId) $picked[] = $it;
            }
            $totalEst = 0.0;
            $linesText = [];
            foreach (array_slice($picked, 0, 15) as $p) {
                $totalEst += $p['estimated_reorder_cost'];
                $linesText[] = "- {$p['name']}: الكمية المقترحة {$p['recommended_reorder_qty']} (المتاح حالياً {$p['current_stock']})";
            }
            $draftId = 'AUTO-PO-' . date('Ymd-His');
            $draftPayload = [
                'draft_id' => $draftId,
                'created_by' => $actor,
                'created_at' => date('Y-m-d H:i:s'),
                'items_count' => count($linesText),
                'estimated_total' => round($totalEst, 2),
                'items' => array_slice($picked, 0, 15),
                'whatsapp_rfq_text' => "السلام عليكم، نرجو تزويدنا بعرض سعر وتوريد عاجل للأصناف التالية:\n" . implode("\n", $linesText)
            ];
            // Persist draft into tenant-scoped global_settings key for instant review on Desktop & Mobile
            try {
                $gKey = "tenant_{$tenantId}_last_auto_po_draft";
                $st = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                $st->execute([$gKey, json_encode($draftPayload, JSON_UNESCAPED_UNICODE)]);
            } catch (Throwable $e) {}
            echo json_encode(['success' => true, 'draft' => $draftPayload], JSON_UNESCAPED_UNICODE);
            break;

        case 'parse_voice_command':
            $transcript = trim((string)($body['transcript'] ?? $_GET['transcript'] ?? ''));
            $parsed = ai_parse_voice_command($pdo, $tenantId, $transcript);
            echo json_encode(['success' => true, 'tenant_id' => $tenantId, 'result' => $parsed], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_wa_receipt_policy':
            $tPolKey = 'tenant_' . $tenantId . '_erp_whatsapp_statement_policy_v1';
            $pol = ['receiptApprovalMode' => 'review_first_all', 'masterMode' => 'per_account'];
            try {
                $stP = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
                $stP->execute([$tPolKey]);
                $rawP = $stP->fetchColumn();
                if ($rawP) { $decP = json_decode((string)$rawP, true); if (is_array($decP)) $pol = array_merge($pol, $decP); }
            } catch (Throwable $e) {}
            echo json_encode(['success' => true, 'tenant_id' => $tenantId, 'policy' => $pol], JSON_UNESCAPED_UNICODE);
            break;

        case 'set_wa_receipt_policy':
            if (!$isAdmin) { http_response_code(403); echo json_encode(['success' => false, 'error' => 'صلاحية المدير مطلوبة لتعديل سياسة إشعارات الواتساب'], JSON_UNESCAPED_UNICODE); exit; }
            $mode = trim((string)($body['receiptApprovalMode'] ?? ''));
            if (!in_array($mode, ['auto_post_all', 'review_first_all', 'per_account'], true)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'وضع سياسة غير صالح'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $tPolKey = 'tenant_' . $tenantId . '_erp_whatsapp_statement_policy_v1';
            $cur = [];
            try {
                $stP = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
                $stP->execute([$tPolKey]);
                $rawP = $stP->fetchColumn();
                if ($rawP) { $decP = json_decode((string)$rawP, true); if (is_array($decP)) $cur = $decP; }
            } catch (Throwable $e) {}
            $cur['receiptApprovalMode'] = $mode;
            $cur['updated_by'] = $actor;
            $cur['updated_at'] = date('Y-m-d H:i:s');
            $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
                ->execute([$tPolKey, json_encode($cur, JSON_UNESCAPED_UNICODE)]);
            echo json_encode(['success' => true, 'tenant_id' => $tenantId, 'receiptApprovalMode' => $mode, 'policy' => $cur], JSON_UNESCAPED_UNICODE);
            break;

        case 'full_intelligence_pulse':
        default:
            $stockout = ai_compute_stockout_forecast($pdo, $tenantId, 14);
            $cashflow = ai_compute_cashflow_runway($pdo, $tenantId);
            $fraud = ai_compute_fraud_anomalies($pdo, $tenantId);
            $debt = ai_compute_debt_collection($pdo, $tenantId);
            $pricing = ai_compute_pricing_optimizer($pdo, $tenantId);

            // Pending approvals count from governance_api table (if present)
            $pendingApprovals = 0;
            try {
                $stAp = $pdo->prepare("SELECT COUNT(*) FROM approval_requests WHERE tenant_id = ? AND status = 'pending'");
                $stAp->execute([$tenantId]);
                $pendingApprovals = (int)$stAp->fetchColumn();
            } catch (Throwable $e) {}

            // Cyber health snapshot
            $cyberThreatsOpen = 0;
            try {
                if (function_exists('mg_cyber_ensure_tables')) mg_cyber_ensure_tables($pdo);
                $stCt = $pdo->prepare("SELECT COUNT(*) FROM cyber_threat_events WHERE tenant_id = ? AND resolved = 0 AND severity IN ('HIGH','CRITICAL')");
                $stCt->execute([$tenantId]);
                $cyberThreatsOpen = (int)$stCt->fetchColumn();
            } catch (Throwable $e) {}

            echo json_encode([
                'success' => true,
                'tenant_id' => $tenantId,
                'actor' => $actor,
                'is_admin' => $isAdmin,
                'generated_at' => date('Y-m-d H:i:s'),
                'pending_approvals_count' => $pendingApprovals,
                'open_critical_cyber_threats' => $cyberThreatsOpen,
                'stockout_forecast' => $stockout,
                'cashflow_runway' => $cashflow,
                'fraud_radar' => $fraud,
                'debt_collection' => $debt,
                'pricing_optimizer' => $pricing
            ], JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
