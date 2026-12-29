<?php
// ==============================================================
// جسر البيانات الذكي والسريع لربط "السيطرة سمارت ERP" بقاعدة البيانات الحقيقية
// يربط كافة التقارير الاستراتيجية بقاعدة البيانات الحقيقية
// ==============================================================

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'magaees'); // تأكد من مطابقة اسم قاعدة بياناتك الحقيقية
define('DB_USER', 'root');     
define('DB_PASS', '');         

$GLOBAL_TENANT_ID = null;

if (!function_exists('finishClientResponseEarly')) {
    function finishClientResponseEarly() {
        if (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
        @ignore_user_abort(true);
        if (!headers_sent()) {
            header('Connection: close');
            $len = ob_get_length();
            if ($len !== false && $len >= 0) {
                header('Content-Length: ' . $len);
            }
        }
        while (ob_get_level() > 0) {
            @ob_end_flush();
        }
        @flush();
    }
}

function getDBConnection() {
    global $pdo, $GLOBAL_TENANT_ID;
    if ($pdo === null) {
        require_once __DIR__ . '/api/db.php';
    }
    if (!$pdo) {
        if ($GLOBAL_TENANT_ID === null) {
            $scriptOff = strtolower((string)($_SERVER['SCRIPT_NAME'] ?? ''));
            $isApiOff = (strpos($scriptOff, '/api/') !== false || basename($scriptOff) === 'api_index.php');
            $GLOBAL_TENANT_ID = ($isApiOff && PHP_SAPI !== 'cli') ? 0 : (PHP_SAPI === 'cli' ? 12 : 0);
        }
        return null;
    }
    
    if ($GLOBAL_TENANT_ID === null) {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start(['read_and_close' => true]);
        } elseif (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
        
        $authHdrBr = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if ($authHdrBr === '' && function_exists('apache_request_headers')) {
            $reqHdrsBr = apache_request_headers();
            $authHdrBr = $reqHdrsBr['Authorization'] ?? $reqHdrsBr['authorization'] ?? '';
        }
        $token = '';
        if ($authHdrBr !== '' && stripos($authHdrBr, 'Bearer ') === 0) {
            $token = trim(substr($authHdrBr, 7));
        }
        if ($token === '') {
            $token = trim((string)($_COOKIE['saas_token'] ?? $_COOKIE['authToken'] ?? $_COOKIE['mg_device_auth'] ?? ''));
        }
        
        $tenantId = false;
        if (!empty($token)) {
            if (strpos($token, 'MGD1.') === 0) {
                $parts = explode('.', $token);
                if (count($parts) === 3) {
                    $rootDirBr = realpath(__DIR__) ?: __DIR__;
                    $secret = function_exists('mg_get_hmac_secret')
                        ? mg_get_hmac_secret()
                        : ((getenv('MAGAIEES_AUTH_HMAC_KEY') ?: getenv('APP_KEY')) ?: hash('sha256', 'MG_SOVEREIGN_HMAC_V2|' . implode('|', [$rootDirBr, php_uname('n'), (string)@fileinode($rootDirBr . '/mobile_auth_guard.php'), (string)(getenv('DB_PASS') ?: getenv('MYSQL_PASSWORD') ?: ''), (string)(getenv('DB_NAME') ?: '')])));
                    $sigOkBr = hash_equals(hash_hmac('sha256', $parts[1], $secret), $parts[2]);
                    if (!$sigOkBr && function_exists('magaiees_offline_token_hmac_secret')) {
                        $sigOkBr = hash_equals(hash_hmac('sha256', $parts[1], magaiees_offline_token_hmac_secret()), $parts[2]);
                    }
                    if ($sigOkBr) {
                        $dec = json_decode(base64_decode(strtr($parts[1], '-_', '+/')) ?: '', true);
                        $decTid = (int)($dec['t'] ?? $dec['tid'] ?? 0);
                        if ($decTid > 0 && (empty($dec['exp']) || $dec['exp'] >= time())) {
                            $tenantId = $decTid;
                        }
                    }
                }
            } elseif (strpos($token, 'offline_token_') !== 0) {
                $stmt = $pdo->prepare("SELECT tenant_id FROM users WHERE token = ? AND (token_expires_at IS NULL OR token_expires_at > NOW()) AND (is_deleted = 0 OR is_deleted IS NULL) AND LOWER(COALESCE(status, 'active')) NOT IN ('suspended','inactive','disabled','blocked','deleted') LIMIT 1");
                $stmt->execute([$token]);
                $tenantId = $stmt->fetchColumn();
            }
        }
        
        // Zero-Trust Tenant Resolution: strict priority verified token -> authenticated PHP session.
        // API endpoints (/api/* & api_index.php) over HTTP NEVER trust GET/Header/Cookie tenant_id or silently fall back to Tenant 12!
        $reqHostEarly = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? ''))[0]);
        $isCliBr = (PHP_SAPI === 'cli');
        $isLocalOrCli = ($isCliBr || $reqHostEarly === '' || $reqHostEarly === 'localhost' || $reqHostEarly === '127.0.0.1');
        $scriptNameBr = strtolower((string)($_SERVER['SCRIPT_NAME'] ?? ''));
        $isApiReqBr = (strpos($scriptNameBr, '/api/') !== false || basename($scriptNameBr) === 'api_index.php');

        if (!$tenantId && !empty($_SESSION['mg_tenant_id']) && (int)$_SESSION['mg_tenant_id'] > 0) {
            $tenantId = (int)$_SESSION['mg_tenant_id'];
        }
        if (!$tenantId && !empty($_SESSION['user']['tenant_id']) && (int)$_SESSION['user']['tenant_id'] > 0) {
            $tenantId = (int)$_SESSION['user']['tenant_id'];
        }
        if (!$tenantId && !empty($_SESSION['tenant_id']) && (int)$_SESSION['tenant_id'] > 0) {
            $tenantId = (int)$_SESSION['tenant_id'];
        }

        $remoteAddrBr = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
        $fwdHostBr = strtolower((string)($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ''));
        $isStrictLoopbackBr = !$isCliBr
            && in_array($reqHostEarly, ['localhost', '127.0.0.1', '::1'], true)
            && in_array($remoteAddrBr, ['127.0.0.1', '::1'], true)
            && strpos($fwdHostBr, 'elsajana.com') === false;

        if (!$tenantId && ($isCliBr || $isStrictLoopbackBr || ($isLocalOrCli && !$isApiReqBr))) {
            $brCands = [
                $_SERVER['HTTP_X_TENANT_ID'] ?? null,
                $_GET['tenant_id'] ?? null,
                $_COOKIE['currentTenantId'] ?? null,
                $_COOKIE['mg_tenant_id'] ?? null
            ];
            foreach ($brCands as $bc) {
                if ($bc !== null && $bc !== '' && is_numeric($bc) && (int)$bc > 0) {
                    try {
                        $stBc = $pdo->prepare("SELECT id FROM tenants WHERE id = ? LIMIT 1");
                        $stBc->execute([(int)$bc]);
                        if ($stBc->fetchColumn()) { $tenantId = (int)$bc; break; }
                    } catch (Throwable $e) {}
                }
            }
            if (!$tenantId && $isStrictLoopbackBr && ($token === '' || strpos($token, 'offline_token_') === 0)) {
                $tenantId = 12;
            }
        }
        
        if (!$tenantId && !$isApiReqBr) {
            $sub = strtolower(trim((string)($_GET['tenant'] ?? $_GET['company'] ?? $_GET['sub'] ?? '')));
            if ($sub === '') {
                $host = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? ''))[0]);
                if (preg_match('/^([a-z0-9_-]+)\.elsajana\.com$/i', $host, $m)) {
                    $sub = strtolower($m[1]);
                } elseif (preg_match('/^([a-z0-9_-]+)\.localhost$/i', $host, $m)) {
                    $sub = strtolower($m[1]);
                }
            }
            if ($sub !== '' && !in_array($sub, ['www', 'app', 'erp', 'localhost'], true)) {
                $stmtSub = $pdo->prepare("SELECT id FROM tenants WHERE LOWER(TRIM(subdomain)) = ? LIMIT 1");
                $stmtSub->execute([$sub]);
                $subTenant = $stmtSub->fetchColumn();
                if ($subTenant) $tenantId = (int)$subTenant;
            }
        }

        if (!$tenantId) {
            if ($isCliBr) {
                try {
                    $stmtBest = $pdo->query("SELECT tenant_id FROM sales_invoices WHERE tenant_id IS NOT NULL AND (is_deleted = 0 OR is_deleted IS NULL) GROUP BY tenant_id ORDER BY COUNT(*) DESC LIMIT 1");
                    $bestTenant = $stmtBest ? $stmtBest->fetchColumn() : false;
                    $tenantId = $bestTenant ? (int)$bestTenant : 12;
                } catch (Exception $e) { $tenantId = 12; }
            } else {
                // Fail-closed Zero-Leak Isolation: NEVER silently leak Tenant 12/1000008 to unauthenticated HTTP requests!
                $tenantId = 0;
            }
        }
        $GLOBAL_TENANT_ID = (int)$tenantId;
        if ($tenantId > 0 && !$isApiReqBr && empty($_COOKIE['currentTenantId']) && !headers_sent()) {
            @setcookie('currentTenantId', (string)$tenantId, time() + 31536000, '/');
        }

        // 🛡️ HARD 15-MINUTE SOVEREIGN GOVERNANCE GATE (Blocks ANY early entry to pages or APIs before 900s provisioning completes)
        if ($tenantId > 0 && $tenantId !== 12 && PHP_SAPI !== 'cli') {
            $reqHostGate = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? ''))[0]);
            $isLocalGate = ($reqHostGate === '' || $reqHostGate === 'localhost' || $reqHostGate === '127.0.0.1');
            $scriptBase = basename($_SERVER['SCRIPT_NAME'] ?? '');
            if (!$isLocalGate && !in_array($scriptBase, ['login.php', 'register.php', 'saas-admin.php'], true)) {
                try {
                    $stGate = $pdo->prepare("SELECT subdomain, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS elapsed FROM tenants WHERE id = ? LIMIT 1");
                    $stGate->execute([$tenantId]);
                    $gRow = $stGate->fetch(PDO::FETCH_ASSOC);
                    if ($gRow && $gRow['elapsed'] !== null && (int)$gRow['elapsed'] < 900) {
                        $remSec = min(900, max(1, 900 - max(0, (int)$gRow['elapsed'])));
                        $isApiReq = (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false) || ($scriptBase === 'api_index.php') || (stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);
                        if ($isApiReq) {
                            if (!headers_sent()) { http_response_code(403); header('Content-Type: application/json; charset=UTF-8'); }
                            echo json_encode(['success' => false, 'error' => 'جاري تفعيل بروتوكولات التشفير السيادي (15 دقيقة) — لا يُسمح بالدخول قبل اكتمال التهيئة.', 'remaining_seconds' => $remSec], JSON_UNESCAPED_UNICODE);
                            exit;
                        } elseif (!headers_sent()) {
                            $subParam = !empty($gRow['subdomain']) ? ('tenant=' . rawurlencode($gRow['subdomain']) . '&') : '';
                            header('Location: login.php?' . $subParam . 'wait=' . $remSec);
                            exit;
                        }
                    }
                } catch (Throwable $eGate) {}
            }
        }
    }
    
    return $pdo;
}

// دالة فحص وجود الحقل current_balance في جدول الحسابات لمنع الأخطاء البرمجية
function hasCurrentBalanceColumn($pdo) {
    global $GLOBAL_TENANT_ID;
    static $has_col = null;
    if ($has_col !== null) return $has_col;
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM accounts LIKE 'current_balance'");
        $has_col = ($stmt->rowCount() > 0);
    } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage());
        $has_col = false;
    }
    return $has_col;
}

// دالة موحدة لجلب سعر صرف الدولار المعتمد في النظام من قاعدة البيانات لجميع الشاشات
function getSystemUsdExchangeRate($pdo = null, $tenantId = null) {
    global $GLOBAL_TENANT_ID;
    if ($pdo === null || $GLOBAL_TENANT_ID === null) {
        try { $pdo = getDBConnection(); } catch (Throwable $e) { if (!$pdo) return 5999.0; }
    }
    if (!$pdo) return 5999.0;
    if ($tenantId === null) {
        $tenantId = $GLOBAL_TENANT_ID ?: 0;
    }
    $rate = 0.0;
    try {
        $tidInt = intval($tenantId);
        $tKey = 'tenant_rate_' . $tidInt;
        $tCurrKey = 'tenant_' . $tidInt . '_erp_currency_rates_v1';
        $tUsdKey = 'tenant_' . $tidInt . '_erp_rate_usd';
        $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN (?, ?, ?, 'exchange_rate', 'erp_rate_usd', 'erp_currency_rates_v1')");
        $stmt->execute([$tKey, $tCurrKey, $tUsdKey]);
        $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        // 1. فحص سعر الصرف المخصص للشركة أولاً (tenant_rate_X ثم tenant_X_erp_currency_rates_v1 ثم tenant_X_erp_rate_usd) لعزل أسعار الصرف بين الشركات
        if ($tidInt > 0 && !empty($rows[$tKey])) {
            $val = $rows[$tKey];
            if (is_numeric($val) && (float)$val > 1) {
                $rate = (float)$val;
            } else {
                $d = json_decode($val, true);
                if (is_array($d)) {
                    if (!empty($d['current']) && (float)$d['current'] > 1) $rate = (float)$d['current'];
                    elseif (!empty($d['rate']) && (float)$d['rate'] > 1) $rate = (float)$d['rate'];
                    elseif (!empty($d['rateUSD']) && (float)$d['rateUSD'] > 1) $rate = (float)$d['rateUSD'];
                }
            }
        }
        if ($tidInt > 0 && $rate <= 1 && !empty($rows[$tCurrKey])) {
            $ratesObj = json_decode($rows[$tCurrKey], true);
            if (is_array($ratesObj) && !empty($ratesObj['USD']) && (float)$ratesObj['USD'] > 1) {
                $rate = (float)$ratesObj['USD'];
            }
        }
        if ($tidInt > 0 && $rate <= 1 && !empty($rows[$tUsdKey]) && is_numeric($rows[$tUsdKey]) && (float)$rows[$tUsdKey] > 1) {
            $rate = (float)$rows[$tUsdKey];
        }
        // 2. فحص exchange_rate العام كاحتياطي في حال عدم تعيين سعر خاص للشركة
        if ($rate <= 1 && !empty($rows['exchange_rate'])) {
            $val = $rows['exchange_rate'];
            if (is_numeric($val) && (float)$val > 1) {
                $rate = (float)$val;
            } else {
                $d = json_decode($val, true);
                if (is_array($d)) {
                    if (!empty($d['rate']) && (float)$d['rate'] > 1) $rate = (float)$d['rate'];
                    elseif (!empty($d['current']) && (float)$d['current'] > 1) $rate = (float)$d['current'];
                    elseif (!empty($d['USD']) && (float)$d['USD'] > 1) $rate = (float)$d['USD'];
                }
            }
        }
        // 3. فحص erp_rate_usd
        if ($rate <= 1 && !empty($rows['erp_rate_usd']) && is_numeric($rows['erp_rate_usd']) && (float)$rows['erp_rate_usd'] > 1) {
            $rate = (float)$rows['erp_rate_usd'];
        }
        // 4. فحص erp_currency_rates_v1
        if ($rate <= 1 && !empty($rows['erp_currency_rates_v1'])) {
            $ratesObj = json_decode($rows['erp_currency_rates_v1'], true);
            if (is_array($ratesObj) && !empty($ratesObj['USD']) && (float)$ratesObj['USD'] > 1) {
                $rate = (float)$ratesObj['USD'];
            }
        }
    } catch (Throwable $e) {
        error_log('DB Bridge Error in getSystemUsdExchangeRate: ' . $e->getMessage());
    }
    return ($rate > 1) ? $rate : 5999.0;
}


// -------------------------------------------------------------
// 1. تقرير "تحليل عمق الائتمان" (Debt Concentration)
// -------------------------------------------------------------
function getDebtConcentrationData($pdo) {
    global $GLOBAL_TENANT_ID;
    try {
        $customers = getCustomerExposureData($pdo);
        $debts = [];
        $total_debt = 0;
        foreach ($customers as $c) {
            if ($c['ledger_balance'] > 0) {
                $debts[] = $c;
                $total_debt += $c['ledger_balance'];
            }
        }
        
        $result = [];
        foreach ($debts as $d) {
            $pct = $total_debt > 0 ? round(($d['ledger_balance'] / $total_debt) * 100, 2) : 0;
            $result[] = [
                'customer_name' => $d['customer_name'],
                'total_customer_debt' => $d['ledger_balance'],
                'concentration_percentage' => $pct
            ];
        }
        
        // ترتيب تنازلي حسب الديون
        usort($result, function($a, $b) {
            return $b['total_customer_debt'] <=> $a['total_customer_debt'];
        });
        return $result;
    } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage());
        return [];
    }
}
function getDebtConcentration($pdo) {
    global $GLOBAL_TENANT_ID;
    return getDebtConcentrationData($pdo);
}

// -------------------------------------------------------------
// 2. مؤشر "معدل دوران الزبائن" (Customer Churn Rate)
// -------------------------------------------------------------
function getCustomerChurnData($pdo, $days_threshold = 60) {
    global $GLOBAL_TENANT_ID;
    try {
        $result = [];
        $last_purchase = [];
        
        // جلب آخر عمليات الشراء من جدول الفواتير sales_invoices الحقيقي
        try {
            $stmt = $pdo->query("SELECT data FROM sales_invoices WHERE tenant_id = '{$GLOBAL_TENANT_ID}'");
            while ($row = $stmt->fetch()) {
                $inv = json_decode($row['data'], true);
                if ($inv) {
                    $custId = $inv['customerId'] ?? ($inv['customer'] ?? '');
                    $date = $inv['date'] ?? '';
                    if ($custId && $date) {
                        if (!isset($last_purchase[$custId]) || $date > $last_purchase[$custId]) {
                            $last_purchase[$custId] = $date;
                        }
                    }
                }
            }
        } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage()); }

        // جلب العملاء الحقيقيين وحساب المخاطر
        $stmt = $pdo->query("SELECT data FROM customers WHERE tenant_id = '{$GLOBAL_TENANT_ID}'");
        while ($row = $stmt->fetch()) {
            $c = json_decode($row['data'], true);
            if ($c) {
                $custId = $c['id'] ?? '';
                $name = $c['name'] ?? 'عميل غير معروف';
                $last_date = $last_purchase[$custId] ?? null;
                if ($last_date) {
                    $days = (int)round((time() - strtotime($last_date)) / (60 * 60 * 24));
                    if ($days < 0) $days = 0;
                } else {
                    $days = 999; // لا توجد عمليات شراء سابقة
                }
                
                $status = 'ACTIVE';
                if ($days > $days_threshold) {
                    $status = 'HIGH RISK';
                } elseif ($days > ($days_threshold / 2)) {
                    $status = 'MEDIUM RISK';
                }
                
                $result[] = [
                    'customer_name' => $name,
                    'last_purchase_date' => $last_date ? $last_date : 'لا يوجد مبيعات سابقة',
                    'days_since_last_purchase' => $days == 999 ? 'غير نشط بالكامل' : $days,
                    'churn_risk_status' => $status
                ];
            }
        }

        // Mock data fallback removed for SaaS environment
        return $result;
    } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage());
        return [];
    }
}
function getCustomerChurn($pdo, $days_threshold = 60) {
    global $GLOBAL_TENANT_ID;
    return getCustomerChurnData($pdo, $days_threshold);
}

// -------------------------------------------------------------
// 3. تقرير "ربحية الصنف/العميل" (Customer Profitability Matrix)
// -------------------------------------------------------------
function getCustomerProfitabilityData($pdo) {
    global $GLOBAL_TENANT_ID;
    try {
        $result = [];
        $sales_by_cust = [];
        
        // جلب الفواتير لحساب الأرباح الحقيقية
        try {
            $stmt = $pdo->query("SELECT data FROM sales_invoices WHERE tenant_id = '{$GLOBAL_TENANT_ID}'");
            while ($row = $stmt->fetch()) {
                $inv = json_decode($row['data'], true);
                if ($inv) {
                    $custId = $inv['customerId'] ?? ($inv['customer'] ?? '');
                    $custName = $inv['customerName'] ?? 'عميل غير معروف';
                    $total = (float)($inv['grandTotal'] ?? ($inv['totalAmount'] ?? 0));
                    
                    if ($custId) {
                        if (!isset($sales_by_cust[$custId])) {
                            $sales_by_cust[$custId] = [
                                'name' => $custName,
                                'gross' => 0,
                                'net' => 0
                            ];
                        }
                        $sales_by_cust[$custId]['gross'] += $total;
                        
                        // حساب الأرباح بناءً على تكلفة الصنف
                        $net = 0;
                        $items = $inv['items'] ?? [];
                        $has_cost = false;
                        foreach ($items as $item) {
                            $qty = (float)($item['quantity'] ?? ($item['qty'] ?? 0));
                            $price = (float)($item['price'] ?? 0);
                            $cost = (float)($item['cost'] ?? ($item['actualCost'] ?? 0));
                            if ($cost > 0) {
                                $net += ($qty * ($price - $cost));
                                $has_cost = true;
                            }
                        }
                        if (!$has_cost) {
                            $net = $total * 0.15; // هامش افتراضي 15% إذا كانت التكلفة غير مسجلة
                        }
                        $sales_by_cust[$custId]['net'] += $net;
                    }
                }
            }
        } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage()); }

        foreach ($sales_by_cust as $custId => $c) {
            $margin = $c['gross'] > 0 ? round(($c['net'] / $c['gross']) * 100, 2) : 0;
            $result[] = [
                'customer_name' => $c['name'],
                'gross_sales' => $c['gross'],
                'net_profit' => $c['net'],
                'profit_margin_percentage' => $margin
            ];
        }

        // Mock data fallback removed for SaaS environment

        // ترتيب تنازلي حسب الربح الصافي
        usort($result, function($a, $b) {
            return $b['net_profit'] <=> $a['net_profit'];
        });

        return $result;
    } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage());
        return [];
    }
}
function getCustomerProfitability($pdo) {
    global $GLOBAL_TENANT_ID;
    return getCustomerProfitabilityData($pdo);
}

// -------------------------------------------------------------
// 4. لوحة "توازن الشيكات" (Check Clearing Velocity)
// -------------------------------------------------------------
function getCheckClearingVelocityData($pdo) {
    global $GLOBAL_TENANT_ID;
    try {
        $result = [];
        $velocity = [];
        
        try {
            $stmt = $pdo->query("SELECT data FROM `checks` WHERE tenant_id = '{$GLOBAL_TENANT_ID}'");
            while ($row = $stmt->fetch()) {
                $c = json_decode($row['data'], true);
                if ($c && ($c['status'] ?? '') === 'PENDING') {
                    $date = $c['dueDate'] ?? ($c['due_date'] ?? '');
                    if ($date) {
                        if (!isset($velocity[$date])) {
                            $velocity[$date] = [
                                'due_date' => $date,
                                'expected_inflow' => 0,
                                'expected_outflow' => 0
                            ];
                        }
                        $amount = (float)($c['amount'] ?? 0);
                        if (($c['type'] ?? '') === 'INBOUND') {
                            $velocity[$date]['expected_inflow'] += $amount;
                        } else {
                            $velocity[$date]['expected_outflow'] += $amount;
                        }
                    }
                }
            }
        } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage()); }

        foreach ($velocity as $v) {
            $result[] = [
                'due_date' => $v['due_date'],
                'expected_inflow' => $v['expected_inflow'],
                'expected_outflow' => $v['expected_outflow'],
                'net_daily_velocity' => $v['expected_inflow'] - $v['expected_outflow']
            ];
        }

        // Mock data fallback removed for SaaS environment

        // ترتيب تصاعدي حسب التاريخ
        usort($result, function($a, $b) {
            return strcmp($a['due_date'], $b['due_date']);
        });

        return $result;
    } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage());
        return [];
    }
}
function getCheckClearingVelocity($pdo) {
    global $GLOBAL_TENANT_ID;
    return getCheckClearingVelocityData($pdo);
}

// -------------------------------------------------------------
// 5. تقرير "استهلاك الأصناف الموسمية" (Seasonal Trend Analysis)
// -------------------------------------------------------------
function getSeasonalTrendsData($pdo) {
    global $GLOBAL_TENANT_ID;
    try {
        $trends = [];
        
        $itemNames = [];
        try {
            $stmtItems = $pdo->query("SELECT frontend_id, JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) AS item_name FROM items WHERE tenant_id = '{$GLOBAL_TENANT_ID}' AND (is_deleted = 0 OR is_deleted IS NULL)");
            while ($rowItem = $stmtItems->fetch()) {
                if (!empty($rowItem['frontend_id'])) {
                    $itemNames[$rowItem['frontend_id']] = $rowItem['item_name'] ?? '';
                }
            }
        } catch (Exception $e) { error_log('Items fetch error: ' . $e->getMessage()); }

        try {
            $stmt = $pdo->query("SELECT data FROM sales_invoices WHERE tenant_id = '{$GLOBAL_TENANT_ID}' AND (is_deleted = 0 OR is_deleted IS NULL)");
            while ($row = $stmt->fetch()) {
                $inv = json_decode($row['data'], true);
                if ($inv && empty($inv['deleted'])) {
                    $date = $inv['date'] ?? '';
                    $month = $date ? (int)date('m', strtotime($date)) : 0;
                    $items = $inv['items'] ?? [];
                    foreach ($items as $item) {
                        $name = $item['itemName'] ?? ($item['name'] ?? null);
                        if (!$name && !empty($item['itemId']) && isset($itemNames[$item['itemId']])) {
                            $name = $itemNames[$item['itemId']];
                        }
                        if (!$name) $name = 'صنف غير معروف';
                        
                        $qty = (float)($item['quantity'] ?? ($item['qty'] ?? 0));
                        
                        if (!isset($trends[$name])) {
                            $trends[$name] = [
                                'item_name' => $name,
                                'autumn_rainy_season_qty' => 0,
                                'summer_dry_season_qty' => 0,
                                'total_annual_qty' => 0
                            ];
                        }
                        
                        if (in_array($month, [6, 7, 8, 9])) {
                            $trends[$name]['autumn_rainy_season_qty'] += $qty;
                        } else {
                            $trends[$name]['summer_dry_season_qty'] += $qty;
                        }
                        $trends[$name]['total_annual_qty'] += $qty;
                    }
                }
            }
        } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage()); }

        $result = array_values($trends);

        // Mock data fallback removed for SaaS environment

        // ترتيب تنازلي حسب إجمالي الكمية السنوية
        usort($result, function($a, $b) {
            return $b['total_annual_qty'] <=> $a['total_annual_qty'];
        });

        return $result;
    } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage());
        return [];
    }
}
function getSeasonalTrends($pdo) {
    global $GLOBAL_TENANT_ID;
    return getSeasonalTrendsData($pdo);
}

// -------------------------------------------------------------
// 6. دفتر الأستاذ العصري المطور (Multi-Dimensional Ledger)
// -------------------------------------------------------------
function getMultiDimensionalLedgerData($pdo, $customer_id) {
    global $GLOBAL_TENANT_ID;
    try {
        // جلب معلومات العميل من جدول customers الحقيقي
        global $GLOBAL_TENANT_ID;
        $stmt = $pdo->prepare("SELECT data FROM customers WHERE tenant_id = '{$GLOBAL_TENANT_ID}' AND (id = ? OR JSON_EXTRACT(data, '$.id') = ?)");
        $stmt->execute([$customer_id, $customer_id]);
        $row = $stmt->fetch();
        
        $customer = null;
        if ($row) {
            $customer = json_decode($row['data'], true);
        } else {
            $customer = $pdo->query("SELECT data FROM customers WHERE tenant_id = '{$GLOBAL_TENANT_ID}' LIMIT 1")->fetchColumn();
            if ($customer) $customer = json_decode($customer, true);
        }

        if ($customer) {
            $custId = $customer['id'] ?? '';
            $name = $customer['name'] ?? 'عميل غير معروف';
            $balance = (float)($customer['currentBalance'] ?? 0);
            
            // حساب الشيكات المرتجعة والشيكات المعلقة
            $bounced = 0;
            $max_overdue = 0;
            try {
                $cstmt = $pdo->query("SELECT data FROM `checks` WHERE tenant_id = '{$GLOBAL_TENANT_ID}'");
                while ($crow = $cstmt->fetch()) {
                    $c = json_decode($crow['data'], true);
                    if ($c && ($c['customerId'] ?? ($c['customer'] ?? '')) === $custId) {
                        if (($c['status'] ?? '') === 'BOUNCED') {
                            $bounced++;
                        }
                        if (($c['status'] ?? '') === 'PENDING') {
                            $due = $c['dueDate'] ?? ($c['due_date'] ?? '');
                            if ($due && $due < date('Y-m-d')) {
                                $days = (int)round((time() - strtotime($due)) / (60 * 60 * 24));
                                if ($days > $max_overdue) $max_overdue = $days;
                            }
                        }
                    }
                }
            } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage()); }

            // حساب إجمالي ديون الشركة لتحديد نسبة العميل
            $total_debt = 0;
            try {
                $cstmt = $pdo->query("SELECT data FROM customers WHERE tenant_id = '{$GLOBAL_TENANT_ID}'");
                while ($crow = $cstmt->fetch()) {
                    $cdata = json_decode($crow['data'], true);
                    if ($cdata) {
                        $bal = (float)($cdata['currentBalance'] ?? 0);
                        if ($bal > 0) $total_debt += $bal;
                    }
                }
            } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage()); }

            $share = $total_debt > 0 ? round(($balance / $total_debt) * 100, 2) : 0;

            return [
                'customer_name' => $name,
                'current_balance' => $balance,
                'bounced_checks_count' => $bounced,
                'max_days_overdue' => $max_overdue,
                'share_of_total_company_debt' => $share
            ];
        }

        return null;
    } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage());
        return null;
    }
}
function getMultiDimensionalLedger($pdo, $customer_id) {
    global $GLOBAL_TENANT_ID;
    return getMultiDimensionalLedgerData($pdo, $customer_id);
}

// -------------------------------------------------------------
// 7. تقرير "انحراف السعر" (Price Variance Report)
// -------------------------------------------------------------
function getPriceVarianceData($pdo) {
    global $GLOBAL_TENANT_ID;
    try {
        $result = [];
        $item_costs = [];

        // 1. جلب تكاليف الأصناف من جدول items/products
        try {
            $stmt = $pdo->query("SELECT data FROM items WHERE tenant_id = '{$GLOBAL_TENANT_ID}'");
            while ($row = $stmt->fetch()) {
                $item = json_decode($row['data'], true);
                if ($item) {
                    $id = $item['id'] ?? ($item['code'] ?? '');
                    $name = $item['name'] ?? '';
                    $cost = (float)($item['costPrice'] ?? ($item['buyPrice'] ?? ($item['cost'] ?? 0)));
                    if ($id && $cost > 0) $item_costs[$id] = $cost;
                    if ($name && $cost > 0) $item_costs[$name] = $cost;
                }
            }
        } catch (Exception $e) { error_log('DB Bridge Error fetching item costs: ' . $e->getMessage()); }

        // 2. تحليل فواتير المبيعات وانحرافات أسعار البيع والتكلفة
        try {
            $stmt = $pdo->query("SELECT data FROM sales_invoices WHERE tenant_id = '{$GLOBAL_TENANT_ID}'");
            while ($row = $stmt->fetch()) {
                $inv = json_decode($row['data'], true);
                if ($inv) {
                    $custName = $inv['customerName'] ?? ($inv['customer'] ?? 'عميل عام');
                    $items = $inv['items'] ?? [];
                    foreach ($items as $item) {
                        $itemName = $item['itemName'] ?? ($item['name'] ?? 'صنف غير معروف');
                        $itemId = $item['itemId'] ?? ($item['id'] ?? '');
                        $qty = (float)($item['quantity'] ?? ($item['qty'] ?? 1));
                        $price = (float)($item['price'] ?? 0);
                        
                        // جلب التكلفة المحددة أو المرجعية
                        $cost = (float)($item['cost'] ?? ($item['actualCost'] ?? 0));
                        if ($cost <= 0 && isset($item_costs[$itemId])) $cost = $item_costs[$itemId];
                        if ($cost <= 0 && isset($item_costs[$itemName])) $cost = $item_costs[$itemName];
                        if ($cost <= 0 && $price > 0) $cost = $price * 0.75; // تقدير افتراضي 75% إذا لم تسجل تكلفة

                        if ($price > 0 && $cost > 0) {
                            $margin = $price - $cost;
                            $margin_pct = round(($margin / $cost) * 100, 2);
                            $result[] = [
                                'transaction_id' => $inv['invoiceNo'] ?? ($inv['id'] ?? 'INV-TRX'),
                                'customer_name' => $custName,
                                'item_name' => $itemName,
                                'actual_selling_price' => $price,
                                'stock_cost_price' => $cost,
                                'unit_margin' => $margin,
                                'profit_margin_percentage' => $margin_pct
                            ];
                        }
                    }
                }
            }
        } catch (Exception $e) { error_log('DB Bridge Error fetching sales invoices: ' . $e->getMessage()); }

        // ترتيب تصاعدي حسب هامش الربح لمراقبة الأخطر أولاً
        usort($result, function($a, $b) {
            return $a['profit_margin_percentage'] <=> $b['profit_margin_percentage'];
        });

        return $result;
    } catch (Exception $e) { 
        error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage());
        return [];
    }
}
function getPriceVariance($pdo) {
    global $GLOBAL_TENANT_ID;
    return getPriceVarianceData($pdo);
}

// -------------------------------------------------------------
// 8. تقرير "أداء الموردين" (Supplier Reliability Index)
// -------------------------------------------------------------
function getSupplierPerformanceData($pdo) {
    global $GLOBAL_TENANT_ID;
    try {
        $result = [];
        $suppliers_volume = [];
        
        try {
            $stmt = $pdo->query("SELECT data FROM purchase_invoices WHERE tenant_id = '{$GLOBAL_TENANT_ID}'");
            while ($row = $stmt->fetch()) {
                $inv = json_decode($row['data'], true);
                if ($inv) {
                    $supId = $inv['supplierId'] ?? ($inv['supplier'] ?? '');
                    $supName = $inv['supplierName'] ?? 'مورد غير معروف';
                    $total = (float)($inv['grandTotal'] ?? ($inv['totalAmount'] ?? 0));
                    
                    if ($supId) {
                        if (!isset($suppliers_volume[$supId])) {
                            $suppliers_volume[$supId] = [
                                'supplier_name' => $supName,
                                'total_orders_placed' => 0,
                                'total_business_volume' => 0,
                                'prices' => []
                            ];
                        }
                        $suppliers_volume[$supId]['total_orders_placed']++;
                        $suppliers_volume[$supId]['total_business_volume'] += $total;
                        
                        $items = $inv['items'] ?? [];
                        foreach ($items as $item) {
                            $price = (float)($item['price'] ?? 0);
                            if ($price > 0) {
                                $suppliers_volume[$supId]['prices'][] = $price;
                            }
                        }
                    }
                }
            }
        } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage()); }

        foreach ($suppliers_volume as $supId => $s) {
            $prices = $s['prices'];
            $vol = 0;
            if (count($prices) > 1) {
                $mean = array_sum($prices) / count($prices);
                $sum_sq = 0;
                foreach ($prices as $p) {
                    $sum_sq += pow($p - $mean, 2);
                }
                $vol = sqrt($sum_sq / (count($prices) - 1));
            }
            
            $result[] = [
                'supplier_name' => $s['supplier_name'],
                'total_orders_placed' => $s['total_orders_placed'],
                'total_business_volume' => $s['total_business_volume'],
                'price_volatility_variance' => round($vol, 2)
            ];
        }

        // Mock data fallback removed for SaaS environment

        // ترتيب تنازلي حسب الحجم المالي
        usort($result, function($a, $b) {
            return $b['total_business_volume'] <=> $a['total_business_volume'];
        });

        return $result;
    } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage());
        return [];
    }
}
function getSupplierPerformance($pdo) {
    global $GLOBAL_TENANT_ID;
    return getSupplierPerformanceData($pdo);
}

// -------------------------------------------------------------
// 9. تحليل "السيولة اللحظية المتوقعة" (Live Cash Flow Forecast)
// -------------------------------------------------------------
function getLiveCashFlowForecastData($pdo, $current_cash_on_hand) {
    global $GLOBAL_TENANT_ID;
    try {
        $inflow = 0;
        $outflow = 0;
        try {
            $stmt = $pdo->query("SELECT data FROM `checks` WHERE tenant_id = '{$GLOBAL_TENANT_ID}'");
            while ($row = $stmt->fetch()) {
                $c = json_decode($row['data'], true);
                if ($c && ($c['status'] ?? '') === 'PENDING') {
                    $due = $c['dueDate'] ?? ($c['due_date'] ?? '');
                    if ($due && $due >= date('Y-m-d') && $due <= date('Y-m-d', strtotime('+30 days'))) {
                        $amount = (float)($c['amount'] ?? 0);
                        if (($c['type'] ?? '') === 'INBOUND') {
                            $inflow += $amount;
                        } else {
                            $outflow += $amount;
                        }
                    }
                }
            }
        } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage()); }

        $cashFloat = (float)str_replace(',', '', (string)$current_cash_on_hand);
        return [
            'cash_now' => $cashFloat,
            'upcoming_cheques_collection' => (float)$inflow,
            'upcoming_payable_obligations' => (float)$outflow,
            'projected_liquidity_30_days' => $cashFloat + (float)$inflow - (float)$outflow
        ];
    } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage());
        $cashFloat = (float)str_replace(',', '', (string)$current_cash_on_hand);
        return [
            'cash_now' => $cashFloat,
            'upcoming_cheques_collection' => 0.0,
            'upcoming_payable_obligations' => 0.0,
            'projected_liquidity_30_days' => $cashFloat
        ];
    }
}
function getLiveCashFlowForecast($pdo = null, $current_cash_on_hand = 0) {
    global $GLOBAL_TENANT_ID;
    return getLiveCashFlowForecastData($pdo, (float)str_replace(',', '', (string)$current_cash_on_hand));
}

// -------------------------------------------------------------
// 10. تقرير "مصفوفة تكرار الزيارة والولاء" (Customer Engagement Grid)
// -------------------------------------------------------------
function getCustomerEngagementData($pdo) {
    global $GLOBAL_TENANT_ID;
    try {
        $result = [];
        $visits = [];
        
        try {
            $stmt = $pdo->query("SELECT data FROM sales_invoices WHERE tenant_id = '{$GLOBAL_TENANT_ID}'");
            while ($row = $stmt->fetch()) {
                $inv = json_decode($row['data'], true);
                if ($inv) {
                    $custId = $inv['customerId'] ?? ($inv['customer'] ?? '');
                    $custName = $inv['customerName'] ?? 'عميل غير معروف';
                    $total = (float)($inv['grandTotal'] ?? ($inv['totalAmount'] ?? 0));
                    
                    if ($custId) {
                        if (!isset($visits[$custId])) {
                            $visits[$custId] = [
                                'customer_name' => $custName,
                                'total_visit_count' => 0,
                                'total_spend' => 0
                            ];
                        }
                        $visits[$custId]['total_visit_count']++;
                        $visits[$custId]['total_spend'] += $total;
                    }
                }
            }
        } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage()); }

        foreach ($visits as $v) {
            $tier = 'OCCASIONAL';
            if ($v['total_visit_count'] >= 15) {
                $tier = 'VIP';
            } elseif ($v['total_visit_count'] >= 5) {
                $tier = 'REGULAR';
            }
            $result[] = [
                'customer_name' => $v['customer_name'],
                'total_visit_count' => $v['total_visit_count'],
                'total_spend' => $v['total_spend'],
                'engagement_tier' => $tier
            ];
        }

        // Mock data fallback removed for SaaS environment

        // ترتيب تنازلي حسب عدد الزيارات
        usort($result, function($a, $b) {
            return $b['total_visit_count'] <=> $a['total_visit_count'];
        });

        return $result;
    } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage());
        return [];
    }
}
function getCustomerEngagement($pdo) {
    global $GLOBAL_TENANT_ID;
    return getCustomerEngagementData($pdo);
}

// -------------------------------------------------------------
// ميزة متممة: جلب السيولة اللحظية للبنوك والخزن (حقيقي)
// -------------------------------------------------------------
function getRealTimeLiquidity($pdo) {
    global $GLOBAL_TENANT_ID;
    try {
        $vaults = [];
        
        // 1. جلب الخزن الحقيقية
        try {
            $tCond = (!empty($GLOBAL_TENANT_ID) && $GLOBAL_TENANT_ID > 0) ? "tenant_id = '" . (int)$GLOBAL_TENANT_ID . "'" : "1=0";
            $stmt = $pdo->query("SELECT data FROM safes WHERE ($tCond) AND (is_deleted = 0 OR is_deleted IS NULL)");
            while ($row = $stmt->fetch()) {
                $data = json_decode($row['data'], true);
                if ($data && empty($data['deleted'])) {
                    $vaults[] = [
                        'vault_name' => $data['name'] ?? 'خزنة كاش',
                        'amount' => (float)($data['currentBalance'] ?? $data['balance'] ?? $data['openingBalance'] ?? 0),
                        'color' => '#10b981'
                    ];
                }
            }
        } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage()); }

        // 2. جلب الحسابات البنكية الحقيقية
        try {
            $tCond = (!empty($GLOBAL_TENANT_ID) && $GLOBAL_TENANT_ID > 0) ? "tenant_id = '" . (int)$GLOBAL_TENANT_ID . "'" : "1=0";
            $stmt = $pdo->query("SELECT data FROM banks WHERE ($tCond) AND (is_deleted = 0 OR is_deleted IS NULL)");
            while ($row = $stmt->fetch()) {
                $data = json_decode($row['data'], true);
                if ($data && empty($data['deleted'])) {
                    $vaults[] = [
                        'vault_name' => $data['name'] ?? 'حساب بنكي',
                        'amount' => (float)($data['currentBalance'] ?? $data['balance'] ?? $data['openingBalance'] ?? 0),
                        'color' => '#3b82f6'
                    ];
                }
            }
        } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage()); }

        // 3. جلب محفظة الشيكات الحقيقية (تحت التحصيل)
        try {
            $tCond = (!empty($GLOBAL_TENANT_ID) && $GLOBAL_TENANT_ID > 0) ? "tenant_id = '" . (int)$GLOBAL_TENANT_ID . "'" : "1=0";
            $stmt = $pdo->query("SELECT data FROM `checks` WHERE ($tCond) AND (is_deleted = 0 OR is_deleted IS NULL)");
            $checksTotal = 0;
            $checksCount = 0;
            while ($row = $stmt->fetch()) {
                $data = json_decode($row['data'], true);
                if ($data && empty($data['deleted'])) {
                    $status = strtoupper($data['status'] ?? 'PENDING');
                    if ($status === 'PENDING' || $status === 'UNDER_COLLECTION' || $status === 'RECEIVED') {
                        $checksTotal += (float)($data['amount'] ?? 0);
                        $checksCount++;
                    }
                }
            }
            $vaults[] = [
                'vault_name' => 'الشيكات (تحت التحصيل)',
                'amount' => $checksTotal,
                'count' => $checksCount,
                'color' => '#8b5cf6',
                'type' => 'cheque'
            ];
        } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage()); }

        // ترتيب تنازلي حسب الرصيد المتوفر
        usort($vaults, function($a, $b) {
            return $b['amount'] <=> $a['amount'];
        });
        
        return $vaults;
    } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage());
        return [];
    }
}

// -------------------------------------------------------------
// ميزة متممة: جلب تقرير مديونيات الأرصدة الشامل (دفتر + شيكات)
// -------------------------------------------------------------
function getCustomerExposureData($pdo) {
    global $GLOBAL_TENANT_ID;
    try {
        $report_data = [];
        
        // 1. جلب الشيكات المعلقة لكل عميل
        $checks_by_cust = [];
        try {
            $stmt = $pdo->query("SELECT data FROM `checks` WHERE tenant_id = '{$GLOBAL_TENANT_ID}'");
            while ($row = $stmt->fetch()) {
                $c = json_decode($row['data'], true);
                if ($c && ($c['status'] ?? '') === 'PENDING' && ($c['type'] ?? '') === 'INBOUND') {
                    $custId = $c['customerId'] ?? ($c['customer'] ?? '');
                    if ($custId) {
                        if (!isset($checks_by_cust[$custId])) $checks_by_cust[$custId] = 0;
                        $checks_by_cust[$custId] += (float)($c['amount'] ?? 0);
                    }
                }
            }
        } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage()); }

        // 2. جلب العملاء الحقيقيين وأرصدتهم
        $stmt = $pdo->query("SELECT data FROM customers WHERE tenant_id = '{$GLOBAL_TENANT_ID}'");
        while ($row = $stmt->fetch()) {
            $c = json_decode($row['data'], true);
            if ($c) {
                $custId = $c['id'] ?? '';
                $name = $c['name'] ?? 'عميل غير معروف';
                $ledger = (float)($c['currentBalance'] ?? 0);
                $pending = isset($checks_by_cust[$custId]) ? $checks_by_cust[$custId] : 0;
                $report_data[] = [
                    'customer_id' => $custId,
                    'customer_name' => $name,
                    'ledger_balance' => $ledger,
                    'pending_checks_total' => $pending,
                    'total_exposure' => $ledger + $pending
                ];
            }
        }

        // Mock data fallback removed for SaaS environment

        // ترتيب تنازلي حسب الخطورة الإجمالية
        usort($report_data, function($a, $b) {
            return $b['total_exposure'] <=> $a['total_exposure'];
        });

        return $report_data;
    } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage());
        return [];
    }
}

// -------------------------------------------------------------
// دالة إرسال التنبيهات مباشرة إلى رقمك على الواتساب
// -------------------------------------------------------------
function sendWhatsAppAlert($message) {
    global $GLOBAL_TENANT_ID;
    $instance_id = 'instance99999'; 
    $token = 'your_token_here';     
    $my_phone = '+249912345678';    
    
    try {
        @include_once __DIR__ . '/api/db.php';
        if (isset($pdo)) {
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN ('whatsapp_instance_id', 'whatsapp_token', 'whatsapp_phone')");
            $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            if (!empty($settings['whatsapp_instance_id'])) $instance_id = $settings['whatsapp_instance_id'];
            if (!empty($settings['whatsapp_token'])) $token = $settings['whatsapp_token'];
            if (!empty($settings['whatsapp_phone'])) $my_phone = $settings['whatsapp_phone'];
        }
    } catch (Exception $e) { error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage()); }

    $params = array(
        'token' => $token,
        'to' => $my_phone,
        'body' => $message
    );
    
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => "https://api.ultramsg.com/" . $instance_id . "/messages/chat",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => "",
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => "POST",
        CURLOPT_POSTFIELDS => http_build_query($params),
        CURLOPT_HTTPHEADER => array(
            "content-type: application-x-www-form-urlencoded"
        ),
    ));
    
    $response = curl_exec($curl);
    $err = curl_error($curl);
    curl_close($curl);
    
    if ($err) {
        error_log("فشل إرسال واتساب: " . $err);
        return false;
    } else {
        return true;
    }
}

// -------------------------------------------------------------
// جلب بيانات تقارير المخازن الـ 20 اللحظية من سجل الحركة الموحد (stock_movements)
// -------------------------------------------------------------
function getInventoryReportData($pdo) {
    global $GLOBAL_TENANT_ID;
    try {
        require_once __DIR__ . '/api/stock_ledger_lib.php';
        $tenant = (int)$GLOBAL_TENANT_ID;
        if ($tenant <= 0) return ['items' => [], 'warehouses' => [], 'kpis' => []];
        sl_ensure_fresh($pdo, $tenant);
        $whNames = [];
        foreach (sl_load($pdo, 'warehouses', $tenant) as $w) $whNames[(string)($w['id'] ?? '')] = $w['name'] ?? ($w['id'] ?? '');
        $ana = sl_analytics($pdo, $tenant, null, null, null, null, null, $whNames);
        $catalog = sl_item_catalog($pdo, $tenant);
        $recMap = [];
        foreach (sl_reconcile($pdo, $tenant) as $rc) {
            $recMap[$rc['item_id']] = ($recMap[$rc['item_id']] ?? 0) + (float)$rc['diff'];
        }
        $predMap = [];
        foreach (($ana['predictive'] ?? []) as $pr) $predMap[(string)$pr['item_id']] = $pr;

        // Latest purchase unit cost per item (for cost variance & market drop reports)
        $stLast = $pdo->prepare("SELECT item_id, base_unit_cost FROM stock_movements WHERE tenant_id = ? AND mv_type IN ('purchase','grn') AND base_unit_cost > 0 ORDER BY COALESCE(mv_date,'0000-00-00') DESC, id DESC");
        $stLast->execute([$tenant]);
        $lastCostMap = [];
        foreach ($stLast->fetchAll(PDO::FETCH_ASSOC) as $lr) {
            if (!isset($lastCostMap[$lr['item_id']])) $lastCostMap[$lr['item_id']] = (float)$lr['base_unit_cost'];
        }

        $report_data = [];
        foreach (($ana['by_item'] ?? []) as $it) {
            $id = (string)$it['item_id'];
            $meta = $catalog[$id] ?? [];
            $pr = $predMap[$id] ?? [];
            $min_limit = (float)($it['min_limit'] ?? 0);
            if ($min_limit <= 0) $min_limit = max(10, round((float)($pr['reorder_point'] ?? 50), 2));
            $demand_limit = max($min_limit, round((float)($pr['reorder_point'] ?? ($min_limit * 1.5)), 2));
            $max_limit = max($demand_limit * 2, round(max((float)$it['actual'], $demand_limit) * 1.5, 2));
            $daily = (float)($pr['daily_burn'] ?? 0);
            $days_cov = isset($pr['days_cover']) && $pr['days_cover'] !== null ? round((float)$pr['days_cover']) : 999;

            $report_data[] = [
                'item_id' => $id,
                'item_name' => $it['item_name'] ?: ($meta['name'] ?? 'بدون اسم'),
                'category' => $it['category'] ?: 'أصناف عامة',
                'stock_qty' => round((float)$it['actual'], 4),
                'min_limit' => $min_limit,
                'max_limit' => $max_limit,
                'demand_limit' => $demand_limit,
                'avg_daily_sales' => round($daily, 4),
                'days_coverage' => $days_cov,
                'cost_price' => round((float)$it['avg_cost_base'], 4),
                'last_cost_price' => round((float)($lastCostMap[$id] ?? $it['avg_cost_base']), 4),
                'selling_price' => round((float)$it['sell_price_base'], 4),
                'committed_qty' => round((float)$it['reserved'], 4),
                'pending_in_qty' => round((float)$it['pending_in'], 4),
                'available_qty' => round((float)$it['available'], 4),
                'purchased_qty' => round((float)$it['total_in'], 4),
                'sold_qty' => round((float)$it['total_out'], 4),
                'last_movement_date' => $it['last_move'] ?: 'لا يوجد حركة',
                'last_sale_date' => $meta['last_sale'] ?? null,
                'card_diff' => round((float)($recMap[$id] ?? 0), 4),
                'abc_class' => $it['abc_class'] ?? 'C'
            ];
        }
        return $report_data;
    } catch (Exception $e) {
        error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage());
        return [];
    }
}

// -------------------------------------------------------------
// جلب استهلاك الطاقة الاستيعابية الفعلي للمستودعات من سجل الحركة الموحد
// -------------------------------------------------------------
function getWarehouseCapacities($pdo) {
    global $GLOBAL_TENANT_ID;
    try {
        require_once __DIR__ . '/api/stock_ledger_lib.php';
        $tenant = (int)$GLOBAL_TENANT_ID;
        if ($tenant <= 0) return [];
        sl_ensure_fresh($pdo, $tenant);
        $whs = sl_load($pdo, 'warehouses', $tenant);
        $whNames = []; $whCap = [];
        foreach ($whs as $w) {
            $wid = (string)($w['id'] ?? '');
            $whNames[$wid] = $w['name'] ?? $wid;
            $whCap[$wid] = (float)($w['capacity'] ?? $w['maxCapacity'] ?? 0);
        }
        $ana = sl_analytics($pdo, $tenant, null, null, null, null, null, $whNames);
        $wh_data = [];
        foreach (($ana['by_warehouse'] ?? []) as $w) {
            if ($w['warehouse_id'] === 'PENDING_RECEIPT') continue;
            $stock = round((float)$w['actual_base'], 2);
            $cap = $whCap[$w['warehouse_id']] ?? 0;
            if ($cap <= 0) $cap = max(5000, ceil(max(1, abs($stock)) * 1.25));
            $pct = $cap > 0 ? round((max(0, $stock) / $cap) * 100, 1) : 0;
            $wh_data[] = [
                'warehouse_id' => $w['warehouse_id'],
                'warehouse_name' => $w['warehouse_name'],
                'stock_qty' => $stock,
                'cost_value' => round((float)$w['cost_value'], 2),
                'capacity' => $cap,
                'utilization_pct' => $pct
            ];
        }
        return $wh_data;
    } catch (Exception $e) {
        error_log('DB Bridge Error in ' . __FUNCTION__ . ': ' . $e->getMessage());
        return [];
    }
}

// -------------------------------------------------------------
// العقل الذكي الموحد: جمع بيانات جميع الأقسام في كائن واحد
// -------------------------------------------------------------
function getUnifiedBrainData($pdo) {
    global $GLOBAL_TENANT_ID;
    $data = [];
    
    // 1. Inventory data
    try {
        $raw_stock = getInventoryReportData($pdo);
        $low_stock = [];
        $deadstock = [];
        $top_selling = [];
        $total_items = count($raw_stock);
        $total_below_safety = 0;
        
        foreach ($raw_stock as $item) {
            if ($item['stock_qty'] <= $item['min_limit']) {
                $total_below_safety++;
                $low_stock[] = [
                    'name' => $item['item_name'],
                    'stock' => $item['stock_qty'],
                    'min_limit' => $item['min_limit'],
                    'deficit' => $item['min_limit'] - $item['stock_qty']
                ];
            }
            if ($item['sold_qty'] <= 0 && $item['stock_qty'] > 0) {
                $deadstock[] = [
                    'name' => $item['item_name'],
                    'stock' => $item['stock_qty']
                ];
            }
            if ($item['sold_qty'] > 0) {
                $top_selling[] = [
                    'name' => $item['item_name'],
                    'sold' => $item['sold_qty'],
                    'stock' => $item['stock_qty']
                ];
            }
        }
        
        // Sort top_selling by sold desc
        usort($top_selling, function($a, $b) { return $b['sold'] <=> $a['sold']; });
        
        $data['inventory'] = [
            'total_items' => $total_items,
            'items_below_safety' => $total_below_safety,
            'low_stock' => array_slice($low_stock, 0, 10),
            'deadstock' => array_slice($deadstock, 0, 10),
            'top_selling' => array_slice($top_selling, 0, 10)
        ];
    } catch (Exception $e) {
        $data['inventory'] = ['error' => $e->getMessage()];
    }
    
    // 2. Liquidity data (Immediate Cash + Banks, strictly separated from Pending Checks under collection)
    try {
        $liquidity = getRealTimeLiquidity($pdo);
        $total_cash = 0;
        $total_bank = 0;
        $total_pending_checks_vault = 0;
        $vaults_summary = [];
        foreach ($liquidity as $v) {
            $vName = (string)($v['vault_name'] ?? '');
            $vType = strtolower((string)($v['type'] ?? ''));
            $vColor = (string)($v['color'] ?? '');
            $isPendingCheck = ($vType === 'cheque' || $vType === 'check' || $vColor === '#8b5cf6' || strpos($vName, 'شيك') !== false || strpos($vName, 'الشيكات') !== false);
            $vaults_summary[] = ['name' => $vName, 'amount' => $v['amount'], 'type' => $isPendingCheck ? 'cheque' : ((strpos($vName, 'بنك') !== false || $vColor === '#3b82f6') ? 'bank' : 'cash')];
            if ($isPendingCheck) {
                $total_pending_checks_vault += (float)$v['amount'];
            } elseif (strpos($vName, 'بنك') !== false || $vColor === '#3b82f6') {
                $total_bank += (float)$v['amount'];
            } else {
                $total_cash += (float)$v['amount'];
            }
        }
        $data['treasury'] = [
            'total_cash' => $total_cash,
            'total_bank' => $total_bank,
            'total_liquidity' => $total_cash + $total_bank,
            'total_pending_checks' => $total_pending_checks_vault,
            'vaults' => array_slice($vaults_summary, 0, 10)
        ];
    } catch (Exception $e) {
        $data['treasury'] = ['error' => $e->getMessage()];
    }
    
    // 3. Customer debt/exposure data
    try {
        $customers = getCustomerExposureData($pdo);
        $total_debt = 0;
        $total_checks = 0;
        foreach ($customers as $c) {
            $total_debt += $c['ledger_balance'];
            $total_checks += $c['pending_checks_total'];
        }
        $data['customers'] = [
            'total_customers' => count($customers),
            'total_debt' => $total_debt,
            'total_pending_checks' => $total_checks,
            'top_debtors' => array_slice($customers, 0, 10)
        ];
    } catch (Exception $e) {
        $data['customers'] = ['error' => $e->getMessage()];
    }
    
    // 4. Debt concentration
    try {
        $concentration = getDebtConcentrationData($pdo);
        $top3_pct = 0;
        foreach (array_slice($concentration, 0, 3) as $c) {
            $top3_pct += $c['concentration_percentage'];
        }
        $data['debt_concentration'] = [
            'top3_concentration_pct' => round($top3_pct, 1),
            'top_concentrations' => array_slice($concentration, 0, 5)
        ];
    } catch (Exception $e) {
        $data['debt_concentration'] = ['error' => $e->getMessage()];
    }
    
    // 5. Check clearing velocity
    try {
        $checks = getCheckClearingVelocityData($pdo);
        $data['checks'] = [
            'clearing_data' => array_slice($checks, 0, 10)
        ];
    } catch (Exception $e) {
        $data['checks'] = ['error' => $e->getMessage()];
    }
    
    // 6. Warehouse capacities
    try {
        $warehouses = getWarehouseCapacities($pdo);
        $data['warehouses'] = $warehouses;
    } catch (Exception $e) {
        $data['warehouses'] = ['error' => $e->getMessage()];
    }
    
    // 7. Sales data (from sales_invoices)
    try {
        $stmt = $pdo->query("SELECT * FROM sales_invoices WHERE is_deleted = 0 AND tenant_id = '{$GLOBAL_TENANT_ID}' ORDER BY date_val DESC LIMIT 100");
        $sales_rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $today_sales = 0;
        $month_sales = 0;
        $today = date('Y-m-d');
        $month_start = date('Y-m-01');
        $sales_count_today = 0;
        $sales_count_month = 0;
        
        foreach ($sales_rows as $s) {
            $s_data = json_decode($s['data'], true);
            $total = (float)($s_data['total'] ?? ($s_data['totalAmount'] ?? 0));
            $date = $s['date_val'] ?? '';
            if ($date === $today) {
                $today_sales += $total;
                $sales_count_today++;
            }
            if ($date >= $month_start) {
                $month_sales += $total;
                $sales_count_month++;
            }
        }
        
        $data['sales'] = [
            'today_total' => $today_sales,
            'today_count' => $sales_count_today,
            'month_total' => $month_sales,
            'month_count' => $sales_count_month
        ];
    } catch (Exception $e) {
        $data['sales'] = ['error' => $e->getMessage()];
    }
    
    // 8. Purchase data (from purchase_invoices — accept completed, received, confirmed)
    try {
        $stmt = $pdo->query("SELECT * FROM purchase_invoices WHERE (is_deleted = 0 OR is_deleted IS NULL) AND LOWER(COALESCE(NULLIF(status_val, ''), JSON_UNQUOTE(JSON_EXTRACT(data, '$.status')), 'confirmed')) IN ('completed', 'received', 'confirmed') AND tenant_id = '{$GLOBAL_TENANT_ID}' ORDER BY date_val DESC LIMIT 50");
        $purchase_rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $month_purchases = 0;
        $purchase_count = 0;
        $month_start = date('Y-m-01');
        
        foreach ($purchase_rows as $p) {
            $p_data = json_decode($p['data'], true);
            $total = (float)($p_data['total'] ?? ($p_data['totalAmount'] ?? 0));
            $date = $p['date_val'] ?? '';
            if ($date >= $month_start) {
                $month_purchases += $total;
                $purchase_count++;
            }
        }
        
        $data['purchases'] = [
            'month_total' => $month_purchases,
            'month_count' => $purchase_count
        ];
    } catch (Exception $e) {
        $data['purchases'] = ['error' => $e->getMessage()];
    }
    
    return $data;
}

function calculateBusinessHealthScore($data) {
    $score = 100;
    $factors = [];
    
    // Factor 1: Liquidity (25% weight)
    $liquidity = $data['treasury']['total_liquidity'] ?? 0;
    $total_debt = $data['customers']['total_debt'] ?? 0;
    if ($total_debt > 0) {
        $liquidity_ratio = $liquidity / $total_debt;
        if ($liquidity_ratio < 0.1) { $score -= 25; $factors[] = 'سيولة حرجة جداً'; }
        elseif ($liquidity_ratio < 0.3) { $score -= 15; $factors[] = 'سيولة منخفضة'; }
        elseif ($liquidity_ratio < 0.5) { $score -= 8; $factors[] = 'سيولة متوسطة'; }
    }
    
    // Factor 2: Inventory safety (20% weight)
    $total_items = $data['inventory']['total_items'] ?? 1;
    $below_safety = $data['inventory']['items_below_safety'] ?? 0;
    if ($total_items > 0) {
        $pct_below = ($below_safety / $total_items) * 100;
        if ($pct_below > 50) { $score -= 20; $factors[] = 'أكثر من نصف الأصناف تحت حد الأمان'; }
        elseif ($pct_below > 25) { $score -= 12; $factors[] = 'ربع الأصناف تحت حد الأمان'; }
        elseif ($pct_below > 10) { $score -= 5; $factors[] = 'بعض الأصناف تحت حد الأمان'; }
    }
    
    // Factor 3: Debt concentration (20% weight)
    $top3_conc = $data['debt_concentration']['top3_concentration_pct'] ?? 0;
    if ($top3_conc > 80) { $score -= 20; $factors[] = 'تركز المديونيات خطير'; }
    elseif ($top3_conc > 60) { $score -= 12; $factors[] = 'تركز مديونيات مرتفع'; }
    elseif ($top3_conc > 40) { $score -= 5; $factors[] = 'تركز مديونيات متوسط'; }
    
    // Factor 4: Deadstock (15% weight)
    $deadstock_count = count($data['inventory']['deadstock'] ?? []);
    if ($deadstock_count > 5) { $score -= 15; $factors[] = 'بضاعة راكدة كثيرة'; }
    elseif ($deadstock_count > 2) { $score -= 8; $factors[] = 'بضاعة راكدة'; }
    
    // Factor 5: Sales momentum (20% weight)
    $today_sales = $data['sales']['today_total'] ?? 0;
    if ($today_sales <= 0) { $score -= 10; $factors[] = 'لا مبيعات اليوم'; }
    
    if ($score < 0) $score = 0;
    
    $label = 'ممتاز';
    if ($score < 30) $label = 'حرج';
    elseif ($score < 50) $label = 'ضعيف';
    elseif ($score < 70) $label = 'متوسط';
    elseif ($score < 85) $label = 'جيد';
    
    return ['score' => $score, 'label' => $label, 'factors' => $factors];
}
?>
