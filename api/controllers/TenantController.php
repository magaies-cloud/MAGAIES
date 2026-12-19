<?php
class TenantController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    private function initAuditLogsTable() {
        try {
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS `saas_audit_logs` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `action` VARCHAR(255) NOT NULL,
                `details` TEXT NULL,
                `ip_address` VARCHAR(45) NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
            
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS `saas_tickets` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT NOT NULL,
                `subject` VARCHAR(255) NOT NULL,
                `status` VARCHAR(50) DEFAULT 'open',
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
            
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS `saas_ticket_replies` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `ticket_id` INT NOT NULL,
                `sender` VARCHAR(50) NOT NULL,
                `message` TEXT NOT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
            
            try {
                $this->pdo->exec("ALTER TABLE `tenants` ADD COLUMN `max_storage` INT(11) DEFAULT NULL;");
            } catch (Exception $ex) {}
            try {
                $this->pdo->exec("ALTER TABLE `tenants` ADD COLUMN `last_login_at` DATETIME DEFAULT NULL;");
            } catch (Exception $ex) {}

            $this->pdo->exec("CREATE TABLE IF NOT EXISTS `saas_payments` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT NOT NULL,
                `amount` DECIMAL(12,2) NOT NULL DEFAULT 0,
                `description` TEXT NULL,
                `payment_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_tenant` (`tenant_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        } catch (Exception $e) {
            error_log("Failed to create tables: " . $e->getMessage());
        }
    }

    private function logSaaSAction($action, $details) {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $stmt = $this->pdo->prepare("INSERT INTO `saas_audit_logs` (action, details, ip_address) VALUES (?, ?, ?)");
            $stmt->execute([$action, $details, $ip]);
        } catch (Exception $e) {
            error_log("Failed to log SaaS action: " . $e->getMessage());
        }
    }

    public function handleRequest($action, $method, $input, $requestUri, $base_index) {
        $this->initAuditLogsTable();

        // --- GET AUDIT LOGS ---
        if ($method === 'GET' && $action === 'audit-logs') {
            try {
                $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
                $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
                $search = isset($_GET['search']) ? trim($_GET['search']) : '';
                
                if ($search !== '') {
                    $stmt = $this->pdo->prepare("SELECT * FROM `saas_audit_logs` WHERE action LIKE ? OR details LIKE ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
                    $stmt->execute(["%$search%", "%$search%", $limit, $offset]);
                    $logs = $stmt->fetchAll();
                    
                    $stmtCount = $this->pdo->prepare("SELECT COUNT(*) FROM `saas_audit_logs` WHERE action LIKE ? OR details LIKE ?");
                    $stmtCount->execute(["%$search%", "%$search%"]);
                    $total = $stmtCount->fetchColumn();
                } else {
                    $stmt = $this->pdo->prepare("SELECT * FROM `saas_audit_logs` ORDER BY created_at DESC LIMIT ? OFFSET ?");
                    $stmt->execute([$limit, $offset]);
                    $logs = $stmt->fetchAll();
                    
                    $total = $this->pdo->query("SELECT COUNT(*) FROM `saas_audit_logs`")->fetchColumn();
                }
                
                jsonResponse(['success' => true, 'logs' => $logs, 'total' => intval($total)]);
            } catch (Exception $e) {
                jsonResponse(['error' => 'Database error: ' . $e->getMessage()], 500);
            }
        }

        if ($method === 'GET' && $action === 'tenants' && !isset($requestUri[$base_index + 3])) {
            $limit = isset($_GET['limit']) ? max(1, (int)$_GET['limit']) : 50;
            $offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0;
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            $status = isset($_GET['status']) ? trim($_GET['status']) : 'all';
            
            $whereConditions = [];
            $params = [];
            
            if ($search !== '') {
                $whereConditions[] = "(t.company_name LIKE :search OR t.subdomain LIKE :search OR t.owner_name LIKE :search OR t.owner_phone LIKE :search)";
                $params[':search'] = '%' . $search . '%';
            }
            
            $activityFilter = null;
            if ($status !== 'all') {
                if (in_array($status, ['active_live', 'moderate', 'stagnant'], true)) {
                    $activityFilter = $status;
                } elseif ($status === 'expiring') {
                    // Expires within 7 days and not already expired
                    $whereConditions[] = "t.valid_until IS NOT NULL AND t.valid_until > NOW() AND t.valid_until <= DATE_ADD(NOW(), INTERVAL 7 DAY)";
                } elseif ($status === 'expired') {
                    $whereConditions[] = "t.valid_until IS NOT NULL AND t.valid_until <= NOW()";
                } else {
                    $whereConditions[] = "t.status = :status";
                    $params[':status'] = $status;
                }
            }
            
            $whereClause = "";
            if (count($whereConditions) > 0) {
                $whereClause = "WHERE " . implode(" AND ", $whereConditions);
            }
            
            try {
                // Get total count
                $countSql = "SELECT COUNT(*) FROM tenants t $whereClause";
                $countStmt = $this->pdo->prepare($countSql);
                $countStmt->execute($params);
                $totalCount = $countStmt->fetchColumn();

                // Get paginated tenants
                $sql = "SELECT t.id, t.company_name, t.subdomain, t.owner_name, t.owner_phone, t.phone2, t.owner_email, t.status, t.receipt_path, t.valid_until, t.max_users, t.max_storage, t.plan_id, t.created_at, t.last_login_at, t.base_currency, t.foreign_currency, (SELECT username FROM users WHERE tenant_id = t.id AND role = 'admin' LIMIT 1) AS admin_username, (SELECT COUNT(*) FROM users WHERE tenant_id = t.id) AS users_count FROM tenants t $whereClause ORDER BY t.created_at DESC LIMIT $limit OFFSET $offset";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params);
                $tenants = $stmt->fetchAll(PDO::FETCH_ASSOC);
                // Load per-tenant AI key & OCR credit quota + 3-tier package matrix & device lock
                require_once __DIR__ . '/../ai-config.php';
                $aiQuotaMap = [];
                $pkgMatrixMap = [];
                if (ensureTenantAiQuotaTable($this->pdo)) {
                    try {
                        $stAi = $this->pdo->query("SELECT tenant_id, ai_mode, gemini_api_key, ocr_quota_limit, ocr_quota_used FROM tenant_ai_quotas");
                        foreach ($stAi->fetchAll(PDO::FETCH_ASSOC) as $aq) {
                            $aiQuotaMap[(int)$aq['tenant_id']] = $aq;
                        }
                    } catch (Throwable $eAq) {}
                }
                if (ensureTenantPackageMatrixTable($this->pdo)) {
                    try {
                        $stPm = $this->pdo->query("SELECT tenant_id, device_access, reports_level, reports_ai, ops_level, ops_ai, alerts_level, alerts_ai FROM tenant_package_matrix");
                        foreach ($stPm->fetchAll(PDO::FETCH_ASSOC) as $pm) {
                            $pkgMatrixMap[(int)$pm['tenant_id']] = $pm;
                        }
                    } catch (Throwable $ePm) {}
                }
            } catch (PDOException $e) {
                jsonResponse(['error' => 'DB Error in tenants GET: ' . $e->getMessage()], 500);
                exit;
            }
            
            // Calculate storage size for each tenant (sum of LENGTH(data) across all tenant-aware tables)
            $tables = ["users", "customers", "suppliers", "items", "inventory", "sales_invoices", "purchase_invoices", "receipts", "payments", "journal_vouchers", "warehouses", "banks", "categories", "roles", "checks", "gl_entries", "single_receipts", "single_payments", "partners", "employees", "payroll", "reserved_sales", "delivery_notes", "accounts", "safes", "audit_logs", "financial_periods"];
            $unionQueries = [];
            foreach ($tables as $t) {
                $unionQueries[] = "SELECT tenant_id, IFNULL(SUM(LENGTH(data)), 0) as sz FROM `$t` GROUP BY tenant_id";
            }
            try {
                $sql = "SELECT tenant_id, SUM(sz) as total_size FROM (" . implode(" UNION ALL ", $unionQueries) . ") as all_sizes GROUP BY tenant_id";
                $sizeStmt = $this->pdo->query($sql);
                $sizes = $sizeStmt->fetchAll(PDO::FETCH_KEY_PAIR);
            } catch (Exception $e) {
                $sizes = [];
            }
            
            // Compute latest activity timestamp, operational volume & financial flow per tenant (Bourse-grade Analytics)
            $actTables = ['sales_invoices', 'purchase_invoices', 'gl_entries', 'single_receipts', 'single_payments', 'journal_vouchers'];
            $actMap = [];
            foreach ($actTables as $at) {
                try {
                    $hasTotalVal = in_array($at, ['sales_invoices', 'purchase_invoices'], true);
                    $volSql = $hasTotalVal ? ", IFNULL(SUM(IFNULL(total_val,0)),0) AS vol" : ", 0 AS vol";
                    $stA = $this->pdo->query("SELECT tenant_id, COUNT(*) AS cnt{$volSql}, MAX(GREATEST(IFNULL(created_at,'1970-01-01'), IFNULL(updated_at,'1970-01-01'))) AS last_ts FROM `$at` WHERE IFNULL(is_deleted,0)=0 GROUP BY tenant_id");
                    foreach ($stA->fetchAll(PDO::FETCH_ASSOC) as $ar) {
                        $atid = (int)$ar['tenant_id'];
                        if (!isset($actMap[$atid])) $actMap[$atid] = ['ops' => 0, 'last_ts' => null, 'sales_vol' => 0.0, 'pur_vol' => 0.0];
                        $actMap[$atid]['ops'] += (int)$ar['cnt'];
                        if ($at === 'sales_invoices') $actMap[$atid]['sales_vol'] += (float)$ar['vol'];
                        if ($at === 'purchase_invoices') $actMap[$atid]['pur_vol'] += (float)$ar['vol'];
                        if (!empty($ar['last_ts']) && $ar['last_ts'] !== '1970-01-01' && (!$actMap[$atid]['last_ts'] || $ar['last_ts'] > $actMap[$atid]['last_ts'])) {
                            $actMap[$atid]['last_ts'] = $ar['last_ts'];
                        }
                    }
                } catch (Throwable $eAct) {}
            }
            try {
                $stU = $this->pdo->query("SELECT tenant_id, MAX(last_active) AS last_u FROM users WHERE last_active IS NOT NULL GROUP BY tenant_id");
                foreach ($stU->fetchAll(PDO::FETCH_ASSOC) as $ur) {
                    $utid = (int)$ur['tenant_id'];
                    if (!isset($actMap[$utid])) $actMap[$utid] = ['ops' => 0, 'last_ts' => null, 'sales_vol' => 0.0, 'pur_vol' => 0.0];
                    if (!empty($ur['last_u']) && (!$actMap[$utid]['last_ts'] || $ur['last_u'] > $actMap[$utid]['last_ts'])) {
                        $actMap[$utid]['last_ts'] = $ur['last_u'];
                    }
                }
            } catch (Throwable $eU) {}

            $nowTs = time();
            $actSummary = ['active_live' => 0, 'moderate' => 0, 'stagnant' => 0];
            foreach ($tenants as &$tenant) {
                $tidInt = (int)$tenant['id'];
                $tenant['storage_used'] = isset($sizes[$tidInt]) ? (int)$sizes[$tidInt] : 0;
                $ops = $actMap[$tidInt]['ops'] ?? 0;
                $salesVol = round($actMap[$tidInt]['sales_vol'] ?? 0.0, 2);
                $purVol   = round($actMap[$tidInt]['pur_vol'] ?? 0.0, 2);
                $lastOp = $actMap[$tidInt]['last_ts'] ?? null;
                $lastLogin = !empty($tenant['last_login_at']) ? $tenant['last_login_at'] : null;
                $lastAny = $lastLogin;
                if ($lastOp && (!$lastAny || $lastOp > $lastAny)) $lastAny = $lastOp;
                $tenant['ops_count'] = $ops;
                $tenant['sales_volume'] = $salesVol;
                $tenant['purchase_volume'] = $purVol;
                $tenant['net_flow'] = round($salesVol - $purVol, 2);
                $tenant['last_activity_at'] = $lastAny;
                $daysIdle = $lastAny ? (int)floor(max(0, $nowTs - strtotime($lastAny)) / 86400) : 9999;
                $tenant['days_idle'] = $daysIdle;
                if ($lastAny && $daysIdle <= 7) {
                    $tier = 'active_live';
                } elseif ($lastAny && $daysIdle <= 30) {
                    $tier = 'moderate';
                } else {
                    $tier = 'stagnant';
                }
                $tenant['activity_tier'] = $tier;
                // AI Composite Health Score (0-100): Recency(40) + Ops(25) + Users(15) + Subscription Health(20)
                $scoreRec = $daysIdle <= 1 ? 40 : ($daysIdle <= 7 ? 32 : ($daysIdle <= 30 ? 18 : 0));
                $scoreOps = $ops >= 100 ? 25 : ($ops >= 20 ? 18 : ($ops > 0 ? 10 : 0));
                $scoreUsr = ((int)($tenant['users_count'] ?? 0)) >= 3 ? 15 : (((int)($tenant['users_count'] ?? 0)) >= 1 ? 8 : 0);
                $remDays  = !empty($tenant['valid_until']) ? (int)ceil((strtotime($tenant['valid_until']) - $nowTs) / 86400) : 0;
                $scoreSub = ($tenant['status'] === 'active' && $remDays > 7) ? 20 : (($tenant['status'] === 'active' && $remDays > 0) ? 10 : 0);
                $tenant['health_score'] = min(100, $scoreRec + $scoreOps + $scoreUsr + $scoreSub);
                $tenant['renewal_risk'] = ($remDays <= 7 || $tier === 'stagnant') ? 'high' : ($tier === 'moderate' ? 'medium' : 'low');
                $aqRow = $aiQuotaMap[$tidInt] ?? null;
                $tenant['ai_mode'] = $aqRow['ai_mode'] ?? 'hybrid';
                $tenant['gemini_api_key'] = $aqRow['gemini_api_key'] ?? '';
                $tenant['ocr_quota_limit'] = isset($aqRow['ocr_quota_limit']) ? (int)$aqRow['ocr_quota_limit'] : -1;
                $tenant['ocr_quota_used'] = isset($aqRow['ocr_quota_used']) ? (int)$aqRow['ocr_quota_used'] : 0;
                $pmRow = $pkgMatrixMap[$tidInt] ?? null;
                $tenant['device_access'] = $pmRow['device_access'] ?? 'both';
                $tenant['reports_level'] = isset($pmRow['reports_level']) ? (int)$pmRow['reports_level'] : 3;
                $tenant['reports_ai'] = isset($pmRow['reports_ai']) ? (int)$pmRow['reports_ai'] : 1;
                $tenant['ops_level'] = isset($pmRow['ops_level']) ? (int)$pmRow['ops_level'] : 3;
                $tenant['ops_ai'] = isset($pmRow['ops_ai']) ? (int)$pmRow['ops_ai'] : 1;
                $tenant['alerts_level'] = isset($pmRow['alerts_level']) ? (int)$pmRow['alerts_level'] : 3;
                $tenant['alerts_ai'] = isset($pmRow['alerts_ai']) ? (int)$pmRow['alerts_ai'] : 1;
                $tenant['allowed_modules'] = (!empty($pmRow['allowed_modules']) && is_array(json_decode($pmRow['allowed_modules'], true))) ? json_decode($pmRow['allowed_modules'], true) : ['dashboard', 'sales', 'purchase', 'inventory', 'accounting', 'reports', 'whatsapp_ocr', 'ai_governance', 'customer_portal'];
                $actSummary[$tier]++;
            }
            unset($tenant);

            if ($activityFilter !== null) {
                $tenants = array_values(array_filter($tenants, fn($x) => ($x['activity_tier'] ?? 'stagnant') === $activityFilter));
                $totalCount = count($tenants);
            }

            jsonResponse(['success' => true, 'total' => (int)$totalCount, 'activity_summary' => $actSummary, 'data' => $tenants]);
        }
        
        if ($method === 'POST' && $action === 'tenants' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'update') {
            $tenantId = intval($input['id'] ?? 0);
            $newStatus = $input['status'] ?? 'active';
            $maxUsers = isset($input['max_users']) && $input['max_users'] !== '' ? intval($input['max_users']) : null;
            $maxStorage = isset($input['max_storage']) && $input['max_storage'] !== '' ? intval($input['max_storage']) : null;
            $planId = isset($input['plan_id']) && $input['plan_id'] !== '' ? intval($input['plan_id']) : null;
            if (!$tenantId) jsonResponse(['error' => 'معرّف الشركة مطلوب'], 400);
            
            $baseCurrency = isset($input['base_currency']) ? $input['base_currency'] : null;
            $foreignCurrency = isset($input['foreign_currency']) ? $input['foreign_currency'] : null;
            
            if ($baseCurrency && $foreignCurrency) {
                if (array_key_exists('valid_until', $input)) {
                    $this->pdo->prepare("UPDATE tenants SET status = ?, valid_until = ?, max_users = ?, max_storage = ?, plan_id = ?, base_currency = ?, foreign_currency = ? WHERE id = ?")->execute([$newStatus, $input['valid_until'], $maxUsers, $maxStorage, $planId, $baseCurrency, $foreignCurrency, $tenantId]);
                } else {
                    $this->pdo->prepare("UPDATE tenants SET status = ?, max_users = ?, max_storage = ?, plan_id = ?, base_currency = ?, foreign_currency = ? WHERE id = ?")->execute([$newStatus, $maxUsers, $maxStorage, $planId, $baseCurrency, $foreignCurrency, $tenantId]);
                }
            } else {
                if (array_key_exists('valid_until', $input)) {
                    $this->pdo->prepare("UPDATE tenants SET status = ?, valid_until = ?, max_users = ?, max_storage = ?, plan_id = ? WHERE id = ?")->execute([$newStatus, $input['valid_until'], $maxUsers, $maxStorage, $planId, $tenantId]);
                } else {
                    $this->pdo->prepare("UPDATE tenants SET status = ?, max_users = ?, max_storage = ?, plan_id = ? WHERE id = ?")->execute([$newStatus, $maxUsers, $maxStorage, $planId, $tenantId]);
                }
            }
            // Cascade subscription status, expiry date, and plan tier atomically to all child branches of this organization
            try {
                if (array_key_exists('valid_until', $input)) {
                    $this->pdo->prepare("UPDATE tenants SET status = ?, valid_until = ?, plan_id = ? WHERE parent_tenant_id = ?")->execute([$newStatus, $input['valid_until'], $planId, $tenantId]);
                } else {
                    $this->pdo->prepare("UPDATE tenants SET status = ?, plan_id = ? WHERE parent_tenant_id = ?")->execute([$newStatus, $planId, $tenantId]);
                }
            } catch (\Throwable $eBrCascade) {}
            $this->logSaaSAction('تعديل خطة المشترك', 'تعديل الباقة والحدود للمشترك معرّف ' . $tenantId . ' للحالة ' . $newStatus);

            if (array_key_exists('ai_mode', $input) || array_key_exists('gemini_api_key', $input) || array_key_exists('ocr_quota_limit', $input) || array_key_exists('ocr_quota_used', $input)) {
                require_once __DIR__ . '/../ai-config.php';
                if (ensureTenantAiQuotaTable($this->pdo)) {
                    $curAi = getTenantAiConfig($this->pdo, $tenantId);
                    $aiMode = in_array(($input['ai_mode'] ?? $curAi['ai_mode']), ['saas_quota', 'own_key', 'hybrid'], true) ? ($input['ai_mode'] ?? $curAi['ai_mode']) : 'hybrid';
                    $aiKey = array_key_exists('gemini_api_key', $input) ? trim((string)$input['gemini_api_key']) : $curAi['gemini_api_key'];
                    $aiLimit = array_key_exists('ocr_quota_limit', $input) && $input['ocr_quota_limit'] !== '' ? (int)$input['ocr_quota_limit'] : (int)$curAi['ocr_quota_limit'];
                    $aiUsed = array_key_exists('ocr_quota_used', $input) && $input['ocr_quota_used'] !== '' ? max(0, (int)$input['ocr_quota_used']) : (int)$curAi['ocr_quota_used'];
                    $this->pdo->prepare("INSERT INTO tenant_ai_quotas (tenant_id, ai_mode, gemini_api_key, ocr_quota_limit, ocr_quota_used) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE ai_mode = VALUES(ai_mode), gemini_api_key = VALUES(gemini_api_key), ocr_quota_limit = VALUES(ocr_quota_limit), ocr_quota_used = VALUES(ocr_quota_used)")->execute([$tenantId, $aiMode, $aiKey, $aiLimit, $aiUsed]);
                }
            }
            if (array_key_exists('device_access', $input) || array_key_exists('reports_level', $input) || array_key_exists('ops_level', $input) || array_key_exists('alerts_level', $input) || array_key_exists('allowed_modules', $input)) {
                require_once __DIR__ . '/../ai-config.php';
                saveTenantPackageMatrix($this->pdo, $tenantId, $input);
            }

            $paymentAmount = isset($input['payment_amount']) && $input['payment_amount'] !== '' ? floatval($input['payment_amount']) : 0;
            $paymentDesc = $input['payment_desc'] ?? '';
            if ($paymentAmount > 0) {
                $this->pdo->prepare("INSERT INTO saas_payments (tenant_id, amount, description) VALUES (?, ?, ?)")->execute([$tenantId, $paymentAmount, $paymentDesc]);
                $this->logSaaSAction('تسجيل دفعة', "تم استلام دفعة بقيمة $paymentAmount للمشترك معرّف $tenantId. البيان: $paymentDesc");
            }
            
            jsonResponse(['success' => true]);
        }
        if ($method === 'GET' && $action === 'tenants' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'payments') {
            try {
                $tenantId = intval($_GET['id'] ?? 0);
                if (!$tenantId) {
                    $limit = isset($_GET['limit']) ? max(1, (int)$_GET['limit']) : 50;
                    $offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0;
                    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
                    
                    $whereClause = "";
                    $params = [];
                    if ($search !== '') {
                        $whereClause = "WHERE t.company_name LIKE :search OR p.description LIKE :search";
                        $params[':search'] = '%' . $search . '%';
                    }
                    
                    $countSql = "SELECT COUNT(*) FROM saas_payments p JOIN tenants t ON p.tenant_id = t.id $whereClause";
                    $countStmt = $this->pdo->prepare($countSql);
                    $countStmt->execute($params);
                    $totalCount = $countStmt->fetchColumn();

                    $sql = "SELECT p.*, t.company_name, t.subdomain FROM saas_payments p JOIN tenants t ON p.tenant_id = t.id $whereClause ORDER BY p.payment_date DESC LIMIT $limit OFFSET $offset";
                    $stmt = $this->pdo->prepare($sql);
                    $stmt->execute($params);
                    jsonResponse(['success' => true, 'total' => (int)$totalCount, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
                } else {
                    $stmt = $this->pdo->prepare("SELECT p.*, t.company_name FROM saas_payments p JOIN tenants t ON p.tenant_id = t.id WHERE p.tenant_id = ? ORDER BY p.payment_date DESC");
                    $stmt->execute([$tenantId]);
                    jsonResponse($stmt->fetchAll());
                }
            } catch (Exception $e) {
                jsonResponse(['success' => true, 'total' => 0, 'data' => [], 'note' => 'Payments table initialized']);
            }
        }
        
        if ($method === 'POST' && $action === 'tenants' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'activate') {
            $tenantId = intval($input['id'] ?? 0);
            if (!$tenantId) jsonResponse(['error' => 'معرّف الشركة مطلوب'], 400);
            $this->pdo->prepare("UPDATE tenants SET status = 'active' WHERE id = ?")->execute([$tenantId]);
            $this->logSaaSAction('تفعيل مشترك', 'تفعيل الحساب للمشترك معرّف ' . $tenantId);
            jsonResponse(['success' => true]);
        }
        
        if ($method === 'POST' && $action === 'tenants' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'sync-passwords') {
            $usersList = $input['users'] ?? [];
            $count = 0;
            foreach ($usersList as $entry) {
                $subdomain = trim($entry['subdomain'] ?? '');
                $username = trim($entry['username'] ?? '');
                $plainPassword = trim($entry['password'] ?? '');
                if (empty($subdomain) || empty($username) || empty($plainPassword)) continue;

                // Find tenant
                $tenantId = null;
                if (strpos($subdomain, 'tenant_') === 0) {
                    $tenantId = intval(substr($subdomain, 7));
                } else {
                    $tStmt = $this->pdo->prepare("SELECT id FROM tenants WHERE subdomain = ?");
                    $tStmt->execute([$subdomain]);
                    $tenant = $tStmt->fetch();
                    if ($tenant) {
                        $tenantId = $tenant['id'];
                    }
                }
                if (!$tenantId && !empty($entry['company_name'])) {
                    $insT = $this->pdo->prepare("INSERT INTO tenants (company_name, subdomain, owner_name, owner_phone, owner_email, valid_until, status, plan_id, created_at) VALUES (?, ?, ?, ?, ?, '2035-12-31 23:59:59', 'active', 1, DATE_SUB(NOW(), INTERVAL 1 DAY))");
                    $insT->execute([$entry['company_name'], $subdomain, $entry['owner_name'] ?? $username, $entry['owner_phone'] ?? '000', $entry['owner_email'] ?? ($subdomain . '@magaiees.com')]);
                    $tenantId = (int)$this->pdo->lastInsertId();
                }
                if (!$tenantId) continue;

                // Find user
                $uStmt = $this->pdo->prepare("SELECT id, data FROM users WHERE tenant_id = ? AND username = ?");
                $uStmt->execute([$tenantId, $username]);
                $user = $uStmt->fetch();
                if (!$user) {
                    $hPass = password_hash($plainPassword, PASSWORD_DEFAULT);
                    $uData = json_encode(['id' => 'u_admin_default', 'username' => $username, 'fullName' => $entry['owner_name'] ?? $username, 'password' => $plainPassword, 'role' => 'admin', 'userType' => 'admin', 'securityLevel' => 10, 'status' => 'active'], JSON_UNESCAPED_UNICODE);
                    $this->pdo->prepare("INSERT INTO users (tenant_id, username, password, role, status, data, created_at) VALUES (?, ?, ?, 'admin', 'active', ?, DATE_SUB(NOW(), INTERVAL 1 DAY))")->execute([$tenantId, $username, $hPass, $uData]);
                    $count++;
                    continue;
                }

                $dataArr = json_decode($user['data'], true) ?: [];
                $dataArr['password'] = $plainPassword;
                $updatedDataJson = json_encode($dataArr, JSON_UNESCAPED_UNICODE);

                $this->pdo->prepare("UPDATE tenants SET created_at = DATE_SUB(NOW(), INTERVAL 1 DAY), status = 'active' WHERE id = ?")->execute([$tenantId]);
                $this->pdo->prepare("UPDATE users SET password = ?, data = ?, status = 'active', created_at = DATE_SUB(NOW(), INTERVAL 1 DAY) WHERE id = ?")->execute([password_hash($plainPassword, PASSWORD_DEFAULT), $updatedDataJson, $user['id']]);
                $count++;
            }
            jsonResponse(['success' => true, 'updated_count' => $count]);
        }

        if ($method === 'POST' && $action === 'tenants' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'password') {
            $tenantId = intval($input['id'] ?? 0);
            $newPassword = $input['password'] ?? '';
            if (!$tenantId || empty($newPassword)) jsonResponse(['error' => 'معرّف الشركة وكلمة المرور مطلوبان'], 400);
            if (strlen($newPassword) < 6) jsonResponse(['error' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل'], 400);
            
            $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
            
            // Get admin user of this tenant to sync plain password in data column JSON
            $stmtAdmin = $this->pdo->prepare("SELECT id, data FROM users WHERE tenant_id = ? AND role = 'admin' LIMIT 1");
            $stmtAdmin->execute([$tenantId]);
            $adminUser = $stmtAdmin->fetch();
            if ($adminUser) {
                $dataArr = json_decode($adminUser['data'], true) ?: [];
                $dataArr['password'] = $newPassword;
                $updatedDataJson = json_encode($dataArr, JSON_UNESCAPED_UNICODE);
                $this->pdo->prepare("UPDATE users SET password = ?, data = ? WHERE id = ?")->execute([$hashed, $updatedDataJson, $adminUser['id']]);
            } else {
                $this->pdo->prepare("UPDATE users SET password = ? WHERE tenant_id = ? AND role = 'admin' LIMIT 1")->execute([$hashed, $tenantId]);
            }
            $this->logSaaSAction('تغيير كلمة مرور المشترك', 'تغيير كلمة مرور مدير الحساب للمشترك معرّف ' . $tenantId);
            jsonResponse(['success' => true]);
        }
        
        if ($method === 'GET' && $action === 'users') {
            $tenantId = intval($_GET['tenant_id'] ?? 0);
            if (!$tenantId) jsonResponse(['error' => 'معرّف الشركة مطلوب'], 400);
            $stmt = $this->pdo->prepare("SELECT id, username, password, JSON_UNQUOTE(JSON_EXTRACT(data, '$.password')) as plain_password, JSON_UNQUOTE(JSON_EXTRACT(data, '$.fullName')) as fullName, JSON_UNQUOTE(JSON_EXTRACT(data, '$.phone')) as phone, JSON_UNQUOTE(JSON_EXTRACT(data, '$.email')) as email, role, status, last_active, created_at FROM users WHERE tenant_id = ? ORDER BY FIELD(role, 'admin', 'manager', 'employee', 'user'), username ASC");
            $stmt->execute([$tenantId]);
            jsonResponse($stmt->fetchAll());
        }
        
        if ($method === 'POST' && $action === 'users' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'add') {
            $tenantId = intval($input['tenant_id'] ?? 0);
            $username = trim($input['username'] ?? '');
            $fullName = trim($input['fullName'] ?? '');
            $password = $input['password'] ?? '';
            $role = $input['role'] ?? 'user';
            if (!$tenantId || !$username || !$password) jsonResponse(['error' => 'البيانات غير مكتملة'], 400);
            
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $frontend_id = 'u_' . uniqid();
            $data = json_encode([
                'id' => $frontend_id,
                'username' => $username,
                'fullName' => $fullName,
                'password' => $password,
                'roleId' => $role === 'admin' ? 'role_admin_default' : 'role_user_default',
                'status' => 'active'
            ], JSON_UNESCAPED_UNICODE);
            
            $stmt = $this->pdo->prepare("INSERT INTO users (tenant_id, username, password, role, frontend_id, data) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$tenantId, $username, $hashed, $role, $frontend_id, $data]);
            $this->logSaaSAction('إضافة مستخدم لشركة', 'إضافة مستخدم جديد باسم ' . $username . ' للشركة معرّف ' . $tenantId);
            jsonResponse(['success' => true]);
        }
        
        if ($method === 'POST' && $action === 'users' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'password') {
            $userId = intval($input['user_id'] ?? 0);
            $newPassword = $input['password'] ?? '';
            if (!$userId || empty($newPassword)) jsonResponse(['error' => 'المستخدم وكلمة المرور مطلوبان'], 400);
            if (strlen($newPassword) < 6) jsonResponse(['error' => 'كلمة المرور يجب أن تكون 6 أحرف على الأقل'], 400);
            $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
            
            // Sync plain password inside data column JSON
            $stmtEx = $this->pdo->prepare("SELECT data FROM users WHERE id = ?");
            $stmtEx->execute([$userId]);
            $dataJson = $stmtEx->fetchColumn();
            $dataArr = json_decode($dataJson, true) ?: [];
            $dataArr['password'] = $newPassword;
            $updatedDataJson = json_encode($dataArr, JSON_UNESCAPED_UNICODE);
            
            $this->pdo->prepare("UPDATE users SET password = ?, data = ? WHERE id = ?")->execute([$hashed, $updatedDataJson, $userId]);
            $this->logSaaSAction('تغيير كلمة مرور مستخدم', 'تغيير كلمة مرور المستخدم معرّف ' . $userId);
            jsonResponse(['success' => true]);
        }
        
        // --- GLOBAL SETTINGS ---
        if ($method === 'GET' && $action === 'settings' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'exchange-rate') {
            try {
                $stmt = $this->pdo->query("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN ('exchange_rate', 'activation_delay_hours', 'auto_logout_value', 'auto_logout_unit', 'registration_otp_enabled')");
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $res = ['rate' => 1.0, 'visible' => false, 'activation_delay_hours' => 12, 'auto_logout_value' => 30, 'auto_logout_unit' => 'minutes', 'registration_otp_enabled' => true];
                foreach ($rows as $row) {
                    if ($row['setting_key'] === 'exchange_rate') {
                        $ex = json_decode($row['setting_value'], true);
                        if ($ex) {
                            $res['rate'] = $ex['rate'] ?? 1.0;
                            $res['visible'] = $ex['visible'] ?? false;
                        }
                    }
                    if ($row['setting_key'] === 'activation_delay_hours') {
                        $res['activation_delay_hours'] = (int)$row['setting_value'];
                    }
                    if ($row['setting_key'] === 'auto_logout_value') {
                        $res['auto_logout_value'] = (int)$row['setting_value'];
                    }
                    if ($row['setting_key'] === 'auto_logout_unit') {
                        $res['auto_logout_unit'] = $row['setting_value'];
                    }
                    if ($row['setting_key'] === 'registration_otp_enabled') {
                        $res['registration_otp_enabled'] = ($row['setting_value'] !== '0' && strtolower((string)$row['setting_value']) !== 'false');
                    }
                }
                jsonResponse($res);
            } catch (Exception $e) {
                jsonResponse(['rate' => 1.0, 'visible' => false, 'activation_delay_hours' => 12, 'auto_logout_value' => 30, 'auto_logout_unit' => 'minutes', 'registration_otp_enabled' => true]);
            }
        }
        
        if ($method === 'GET' && $action === 'settings' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'backup-db') {
            try {
                $tenantIdsStr = $_GET['tenant_ids'] ?? null;
                $selectedTenantIds = [];
                if ($tenantIdsStr !== null && trim($tenantIdsStr) !== '') {
                    $selectedTenantIds = array_filter(array_map('intval', explode(',', $tenantIdsStr)));
                }

                if (!empty($selectedTenantIds)) {
                    $this->logSaaSAction('تصدير قاعدة البيانات', 'قام المشرف بتصدير نسخة احتياطية مخصصة للشركات ذات المعرفات: ' . implode(', ', $selectedTenantIds));
                } else {
                    $this->logSaaSAction('تصدير قاعدة البيانات', 'قام المشرف بتصدير نسخة احتياطية كاملة لقاعدة بيانات SaaS');
                }
                
                $tablesStmt = $this->pdo->query("SHOW TABLES");
                $tables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);
                
                $sqlDump = "-- Sajana ERP SaaS Backup\n";
                $sqlDump .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
                if (!empty($selectedTenantIds)) {
                    $sqlDump .= "-- Filtered Tenants: " . implode(', ', $selectedTenantIds) . "\n";
                }
                $sqlDump .= "\nSET FOREIGN_KEY_CHECKS=0;\n\n";
                
                foreach ($tables as $table) {
                    $createStmt = $this->pdo->query("SHOW CREATE TABLE `$table`");
                    $createRow = $createStmt->fetch(PDO::FETCH_NUM);
                    $sqlDump .= "DROP TABLE IF EXISTS `$table`;\n";
                    $sqlDump .= $createRow[1] . ";\n\n";
                    
                    // Determine if table has tenant_id column
                    $hasTenantId = false;
                    try {
                        $colCheck = $this->pdo->query("SHOW COLUMNS FROM `$table` LIKE 'tenant_id'")->fetch();
                        if ($colCheck) {
                            $hasTenantId = true;
                        }
                    } catch (Exception $colEx) {}

                    // Fetch rows with filtering
                    $skipDataTables = ['saas_audit_logs', 'otp_verifications'];
                    if (in_array($table, $skipDataTables) && !empty($selectedTenantIds)) {
                        $rows = [];
                    } elseif ($hasTenantId && !empty($selectedTenantIds)) {
                        $placeholders = implode(',', array_fill(0, count($selectedTenantIds), '?'));
                        $rowsStmt = $this->pdo->prepare("SELECT * FROM `$table` WHERE tenant_id IN ($placeholders)");
                        $rowsStmt->execute($selectedTenantIds);
                        $rows = $rowsStmt->fetchAll(PDO::FETCH_ASSOC);
                    } elseif ($table === 'tenants' && !empty($selectedTenantIds)) {
                        $placeholders = implode(',', array_fill(0, count($selectedTenantIds), '?'));
                        $rowsStmt = $this->pdo->prepare("SELECT * FROM `tenants` WHERE id IN ($placeholders)");
                        $rowsStmt->execute($selectedTenantIds);
                        $rows = $rowsStmt->fetchAll(PDO::FETCH_ASSOC);
                    } else {
                        $rowsStmt = $this->pdo->query("SELECT * FROM `$table`");
                        $rows = $rowsStmt->fetchAll(PDO::FETCH_ASSOC);
                    }
                    
                    if (count($rows) > 0) {
                        $sqlDump .= "INSERT INTO `$table` (";
                        $cols = array_keys($rows[0]);
                        $sqlDump .= implode(", ", array_map(function($c) { return "`$c`"; }, $cols));
                        $sqlDump .= ") VALUES\n";
                        
                        $insertValues = [];
                        foreach ($rows as $row) {
                            $escapedValues = array_map(function($val) {
                                if ($val === null) return "NULL";
                                return $this->pdo->quote($val);
                            }, array_values($row));
                            $insertValues[] = "(" . implode(", ", $escapedValues) . ")";
                        }
                        $sqlDump .= implode(",\n", $insertValues) . ";\n\n";
                    }
                }
                
                $sqlDump .= "SET FOREIGN_KEY_CHECKS=1;\n";
                
                $filename = 'sajana_erp_backup_' . date('Y-m-d_H-i-s') . '.sql';
                if (!empty($selectedTenantIds)) {
                    $placeholders = implode(',', array_fill(0, count($selectedTenantIds), '?'));
                    $subdomainsStmt = $this->pdo->prepare("SELECT subdomain FROM tenants WHERE id IN ($placeholders)");
                    $subdomainsStmt->execute($selectedTenantIds);
                    $subdomains = $subdomainsStmt->fetchAll(PDO::FETCH_COLUMN);
                    $filename = 'sajana_backup_tenants_' . implode('_', $subdomains) . '_' . date('Y-m-d') . '.sql';
                }

                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Content-Length: ' . strlen($sqlDump));
                echo $sqlDump;
                exit;
            } catch (Exception $e) {
                jsonResponse(['error' => 'Failed to generate backup: ' . $e->getMessage()], 500);
            }
        }

        if ($method === 'POST' && $action === 'settings' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'exchange-rate') {
            if (!$input || !isset($input['rate'])) {
                jsonResponse(['error' => 'Invalid JSON payload received.'], 400);
            }
            $rate = floatval($input['rate'] ?? 1.0);
            $visible = isset($input['visible']) ? (bool)$input['visible'] : false;
            $activation_delay_hours = isset($input['activation_delay_hours']) ? (int)$input['activation_delay_hours'] : 12;
            $auto_logout_value = isset($input['auto_logout_value']) ? (int)$input['auto_logout_value'] : 30;
            $auto_logout_unit = isset($input['auto_logout_unit']) ? $input['auto_logout_unit'] : 'minutes';
            $other_rates = isset($input['other_rates']) ? $input['other_rates'] : [];
            $pricing_method = isset($input['pricing_method']) ? $input['pricing_method'] : 'central_bank';
            
            // --- Exchange Rate History Logic ---
            $history = [];
            $trend = 'same';
            try {
                $stmt = $this->pdo->query("SELECT setting_value FROM global_settings WHERE setting_key = 'exchange_rate'");
                if ($row = $stmt->fetchColumn()) {
                    $currentVal = json_decode($row, true);
                    if ($currentVal && isset($currentVal['rate'])) {
                        $oldRate = floatval($currentVal['rate']);
                        if ($rate > $oldRate) $trend = 'up';
                        elseif ($rate < $oldRate) $trend = 'down';
                        else $trend = $currentVal['trend'] ?? 'same';
                        
                        $history = $currentVal['history'] ?? [];
                        
                        // Add to history only if rate actually changed
                        if ($rate !== $oldRate) {
                            array_unshift($history, [
                                'date' => date('Y-m-d'),
                                'time' => date('H:i'),
                                'rate' => $rate,
                                'old_rate' => $oldRate,
                                'trend' => $trend
                            ]);
                            if (count($history) > 50) $history = array_slice($history, 0, 50);
                        }
                    }
                }
            } catch (Exception $e) {}
            
            if (empty($history)) {
                // initial fallback
                $history = [['date' => date('Y-m-d'), 'time' => date('H:i'), 'rate' => $rate, 'old_rate' => 0, 'trend' => 'up']];
                $trend = 'up';
            }

            $val = json_encode(['rate' => $rate, 'other_rates' => $other_rates, 'pricing_method' => $pricing_method, 'visible' => $visible, 'trend' => $trend, 'history' => $history]);
            // --- End Exchange Rate History Logic ---
            
            try {
                $this->pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('exchange_rate', ?) ON DUPLICATE KEY UPDATE setting_value = ?")->execute([$val, $val]);
                $this->pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('activation_delay_hours', ?) ON DUPLICATE KEY UPDATE setting_value = ?")->execute([(string)$activation_delay_hours, (string)$activation_delay_hours]);
                $this->pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('auto_logout_value', ?) ON DUPLICATE KEY UPDATE setting_value = ?")->execute([(string)$auto_logout_value, (string)$auto_logout_value]);
                $this->pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('auto_logout_unit', ?) ON DUPLICATE KEY UPDATE setting_value = ?")->execute([$auto_logout_unit, $auto_logout_unit]);
                if (array_key_exists('registration_otp_enabled', $input)) {
                    $otpFlag = !empty($input['registration_otp_enabled']) ? '1' : '0';
                    $this->pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('registration_otp_enabled', ?) ON DUPLICATE KEY UPDATE setting_value = ?")->execute([$otpFlag, $otpFlag]);
                }
                $this->logSaaSAction('تعديل الإعدادات العامة', 'تعديل سعر الصرف، زمن التفعيل، حالة الـ OTP، أو مدة الخروج التلقائي');
                jsonResponse(['success' => true]);
            } catch (Exception $e) {
                jsonResponse(['error' => 'Database error: ' . $e->getMessage()], 500);
            }
        }

        if ($method === 'GET' && $action === 'settings' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'sms-config') {
            require_once __DIR__ . '/../services/SmsService.php';
            jsonResponse(['success' => true, 'config' => SmsService::getAdminConfig($this->pdo)]);
        }

        if ($method === 'POST' && $action === 'settings' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'sms-config') {
            require_once __DIR__ . '/../services/SmsService.php';
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) $payload = [];
            try {
                $saved = SmsService::saveConfig($this->pdo, $payload);
                $this->logSaaSAction('إعدادات بوابة SMS OTP', 'تحديث بوابة الرسائل النصية: ' . ($saved['provider'] ?? 'datasoft') . ' | احتياطي: ' . ($saved['backup_provider'] ?? 'none') . ' | مفعّل: ' . (!empty($saved['enabled']) ? 'نعم' : 'لا'));
                jsonResponse(['success' => true, 'config' => $saved]);
            } catch (Exception $e) {
                jsonResponse(['error' => 'Database error: ' . $e->getMessage()], 500);
            }
        }

        if ($method === 'POST' && $action === 'settings' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'sms-test') {
            require_once __DIR__ . '/../services/SmsService.php';
            $payload = json_decode(file_get_contents('php://input'), true);
            if (!is_array($payload)) $payload = [];
            $phone = trim((string)($payload['phone'] ?? ''));
            if ($phone === '') {
                jsonResponse(['success' => false, 'error' => 'يرجى إدخال رقم الهاتف المراد إرسال رسالة التجربة إليه.'], 400);
            }
            $override = isset($payload['config']) && is_array($payload['config']) ? $payload['config'] : null;
            if (!empty($payload['test_provider']) && is_array($override)) {
                $override['provider'] = (string)$payload['test_provider'];
                $override['skip_backup'] = true;
            } elseif (!empty($payload['test_provider'])) {
                $override = ['provider' => (string)$payload['test_provider'], 'skip_backup' => true];
            }
            $testOtp = sprintf('%06d', random_int(100000, 999999));
            $res = SmsService::sendOTP($this->pdo, $phone, $testOtp, 'اختبار بوابة SMS', $override, true);
            $res['test_logs'] = SmsService::getTestLogs($this->pdo);
            jsonResponse($res, !empty($res['success']) ? 200 : 400);
        }

        if ($method === 'POST' && $action === 'settings' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'otp-toggle') {
            $input = json_decode(file_get_contents('php://input'), true);
            $enabled = isset($input['enabled']) ? (bool)$input['enabled'] : true;
            $val = $enabled ? '1' : '0';
            try {
                $this->pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('registration_otp_enabled', ?) ON DUPLICATE KEY UPDATE setting_value = ?")->execute([$val, $val]);
                $this->logSaaSAction('التحكم في OTP التسجيل', $enabled ? 'تم تفعيل التحقق الإلزامي بـ OTP عند إنشاء المنشآت' : 'تم إيقاف التحقق بـ OTP مؤقتاً (دخول مباشر عند التسجيل)');
                jsonResponse(['success' => true, 'registration_otp_enabled' => $enabled]);
            } catch (Exception $e) {
                jsonResponse(['error' => 'Database error: ' . $e->getMessage()], 500);
            }
        }
        
        if ($method === 'POST' && $action === 'settings' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'plans') {
            $val = json_encode($input['plans'] ?? []);
            $this->pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('saas_plans', ?) ON DUPLICATE KEY UPDATE setting_value = ?")->execute([$val, $val]);
            $this->logSaaSAction('تعديل الباقات العامة', 'تعديل الباقات والأسعار المتاحة للمشتركين الجدد');
            jsonResponse(['success' => true]);
        }
        
        if ($method === 'POST' && $action === 'settings' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'billing') {
            $val = json_encode($input['billing'] ?? [], JSON_UNESCAPED_UNICODE);
            $this->pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('saas_billing', ?) ON DUPLICATE KEY UPDATE setting_value = ?")->execute([$val, $val]);
            jsonResponse(['success' => true]);
        }

        if ($method === 'POST' && $action === 'settings' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'partners') {
            $val = json_encode($input['partners'] ?? []);
            $this->pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('saas_partners', ?) ON DUPLICATE KEY UPDATE setting_value = ?")->execute([$val, $val]);
            if (isset($input['partners_enabled'])) {
                $enabled = $input['partners_enabled'] ? '1' : '0';
                $this->pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('saas_partners_enabled', ?) ON DUPLICATE KEY UPDATE setting_value = ?")->execute([$enabled, $enabled]);
            }
            $this->logSaaSAction('تحديث الشركاء', 'تحديث قائمة الشركاء المعروضة في الشاشة الرئيسية');
            jsonResponse(['success' => true]);
        }
        
        // --- ADS ---
        if ($method === 'POST' && $action === 'settings' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'ads') {
            $val = json_encode($input['ads'] ?? []);
            $this->pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('saas_ads', ?) ON DUPLICATE KEY UPDATE setting_value = ?")->execute([$val, $val]);
            $this->logSaaSAction('تحديث الإعلانات', 'تحديث قائمة الإعلانات المدفوعة المعروضة للمستخدمين');
            jsonResponse(['success' => true]);
        }
        
        if ($method === 'POST' && $action === 'upload-ad') {
            if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                jsonResponse(['error' => 'No file uploaded or upload error'], 400);
            }
            $file = $_FILES['image'];
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (!in_array(strtolower($ext), $allowed)) {
                jsonResponse(['error' => 'Invalid file type'], 400);
            }
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($file['tmp_name']);
            $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($mimeType, $allowedMimes)) {
                jsonResponse(['error' => 'Invalid file type'], 400);
            }
            if ($file['size'] > 5 * 1024 * 1024) {
                jsonResponse(['error' => 'File too large (max 5MB)'], 400);
            }
            
            $dir = __DIR__ . '/../../uploads/ads/';
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            
            $filename = 'ad_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $filepath = $dir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                chmod($filepath, 0644); // Ensure file is readable by the web server
                chmod($dir, 0755); // Ensure directory is readable
                jsonResponse(['success' => true, 'url' => 'uploads/ads/' . $filename]);
            } else {
                jsonResponse(['error' => 'Failed to save file'], 500);
            }
        }
        
        // --- UPLOAD PARTNER LOGO ---
        if ($method === 'POST' && $action === 'upload-partner') {
            if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                jsonResponse(['error' => 'No file uploaded or upload error'], 400);
            }
            $file = $_FILES['image'];
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (!in_array(strtolower($ext), $allowed)) {
                jsonResponse(['error' => 'Invalid file type'], 400);
            }
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($file['tmp_name']);
            $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($mimeType, $allowedMimes)) {
                jsonResponse(['error' => 'Invalid file type'], 400);
            }
            if ($file['size'] > 5 * 1024 * 1024) {
                jsonResponse(['error' => 'File too large (max 5MB)'], 400);
            }
            
            $dir = __DIR__ . '/../../uploads/partners/';
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            
            $filename = 'partner_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $filepath = $dir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                jsonResponse(['success' => true, 'url' => 'uploads/partners/' . $filename]);
            } else {
                jsonResponse(['error' => 'Failed to save file'], 500);
            }
        }
        
        // Get global settings (public)
        if ($method === 'GET' && $action === 'settings') {
            $stmt = $this->pdo->query("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN ('saas_ads', 'saas_partners', 'saas_partners_enabled')");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $settings = ['ads' => [], 'partners' => [], 'partners_enabled' => true];
            foreach ($rows as $row) {
                if ($row['setting_key'] === 'saas_ads') {
                    $settings['ads'] = json_decode($row['setting_value'], true) ?: [];
                }
                if ($row['setting_key'] === 'saas_partners') {
                    $settings['partners'] = json_decode($row['setting_value'], true) ?: [];
                }
                if ($row['setting_key'] === 'saas_partners_enabled') {
                    $settings['partners_enabled'] = ($row['setting_value'] === '1');
                }
            }
            jsonResponse(['success' => true, 'settings' => $settings]);
        }
        
        // --- BROADCAST MESSAGES ---
        if ($method === 'GET' && $action === 'messages') {
            try {
                $stmt = $this->pdo->query("SELECT * FROM broadcast_messages ORDER BY created_at DESC");
                jsonResponse($stmt->fetchAll());
            } catch (Exception $e) {
                jsonResponse(['error' => $e->getMessage()], 500);
            }
        }
        
        if ($method === 'DELETE' && $action === 'messages') {
            $msgId = intval($input['id'] ?? 0);
            try {
                $this->pdo->prepare("DELETE FROM broadcast_messages WHERE id = ?")->execute([$msgId]);
                $this->pdo->prepare("DELETE FROM user_message_views WHERE message_id = ?")->execute([$msgId]);
                $this->logSaaSAction('حذف رسالة نظامية', 'حذف رسالة البث العام معرّف ' . $msgId);
                jsonResponse(['success' => true]);
            } catch (Exception $e) {
                jsonResponse(['error' => $e->getMessage()], 500);
            }
        }
        
        if ($method === 'POST' && $action === 'messages') {
            if (isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'toggle') {
                $msgId = intval($input['id'] ?? 0);
                $isActive = isset($input['is_active']) ? (int)$input['is_active'] : 0;
                $this->pdo->prepare("UPDATE broadcast_messages SET is_active = ? WHERE id = ?")->execute([$isActive, $msgId]);
                $this->logSaaSAction('تعديل حالة بث رسالة', 'تغيير حالة تفعيل رسالة البث معرّف ' . $msgId . ' إلى ' . $isActive);
                jsonResponse(['success' => true]);
            } else {
                $msgId = isset($input['id']) ? intval($input['id']) : 0;
                $title = $input['title'] ?? '';
                $message = $input['message'] ?? '';
                $targets = json_encode($input['target_tenants'] ?? ['all']);
                $showOnce = isset($input['show_once']) ? (int)$input['show_once'] : 1;
                $theme = $input['theme'] ?? 'info';
                
                try {
                    if ($msgId > 0) {
                        $this->pdo->prepare("UPDATE broadcast_messages SET title=?, message=?, target_tenants=?, show_once=?, theme=? WHERE id=?")
                            ->execute([$title, $message, $targets, $showOnce, $theme, $msgId]);
                        $this->logSaaSAction('تعديل رسالة بث', 'تعديل بيانات رسالة البث معرّف ' . $msgId);
                    } else {
                        $this->pdo->prepare("INSERT INTO broadcast_messages (title, message, target_tenants, show_once, theme, is_active) VALUES (?, ?, ?, ?, ?, 1)")
                            ->execute([$title, $message, $targets, $showOnce, $theme]);
                        $this->logSaaSAction('إنشاء رسالة بث', 'إنشاء رسالة بث عام جديدة للمشتركين');
                    }
                    jsonResponse(['success' => true]);
                } catch (Exception $e) {
                    jsonResponse(['error' => $e->getMessage()], 500);
                }
            }
        }

        // --- SUPPORT TICKETS ---
        if ($method === 'GET' && $action === 'tickets' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'replies') {
            $ticketId = intval($_GET['id'] ?? 0);
            if (!$ticketId) jsonResponse(['error' => 'Ticket ID required'], 400);
            
            try {
                $stmt = $this->pdo->prepare("SELECT * FROM saas_ticket_replies WHERE ticket_id = ? ORDER BY created_at ASC");
                $stmt->execute([$ticketId]);
                jsonResponse(['success' => true, 'replies' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            } catch (Exception $e) {
                jsonResponse(['error' => $e->getMessage()], 500);
            }
        }

        if ($method === 'GET' && $action === 'tickets' && !isset($requestUri[$base_index + 3])) {
            $status = isset($_GET['status']) ? trim($_GET['status']) : 'all';
            
            $whereClause = "";
            $params = [];
            if ($status !== 'all') {
                $whereClause = "WHERE tk.status = ?";
                $params[] = $status;
            }
            
            try {
                $sql = "SELECT tk.id, tk.subject, tk.status, tk.created_at, t.company_name, t.subdomain 
                        FROM saas_tickets tk 
                        JOIN tenants t ON tk.tenant_id = t.id 
                        $whereClause 
                        ORDER BY tk.created_at DESC";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params);
                jsonResponse(['success' => true, 'tickets' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            } catch (Exception $e) {
                jsonResponse(['error' => $e->getMessage()], 500);
            }
        }
        
        if ($method === 'POST' && $action === 'tickets' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'status') {
            $ticketId = intval($input['id'] ?? 0);
            $newStatus = trim($input['status'] ?? '');
            if (!$ticketId || empty($newStatus)) jsonResponse(['error' => 'Invalid data'], 400);
            
            try {
                $this->pdo->prepare("UPDATE saas_tickets SET status = ? WHERE id = ?")->execute([$newStatus, $ticketId]);
                $this->logSaaSAction('تغيير حالة تذكرة', "تغيير حالة التذكرة رقم $ticketId إلى $newStatus");
                jsonResponse(['success' => true]);
            } catch (Exception $e) {
                jsonResponse(['error' => $e->getMessage()], 500);
            }
        }
        

        
        if ($method === 'POST' && $action === 'tickets' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'reply') {
            $ticketId = intval($input['ticket_id'] ?? 0);
            $message = trim($input['message'] ?? '');
            if (!$ticketId || empty($message)) jsonResponse(['error' => 'Invalid data'], 400);
            
            try {
                $this->pdo->prepare("INSERT INTO saas_ticket_replies (ticket_id, sender, message) VALUES (?, 'admin', ?)")->execute([$ticketId, $message]);
                $this->pdo->prepare("UPDATE saas_tickets SET status = 'in_progress' WHERE id = ? AND status = 'open'")->execute([$ticketId]);
                $this->logSaaSAction('رد على تذكرة', "تم الرد على التذكرة رقم $ticketId");
                jsonResponse(['success' => true]);
            } catch (Exception $e) {
                jsonResponse(['error' => $e->getMessage()], 500);
            }
        }

        // --- UPDATE MASTER TOKEN ---
        if ($method === 'POST' && $action === 'master-token') {
            $oldMasterToken = trim($input['oldToken'] ?? '');
            $newMasterToken = trim($input['token'] ?? '');
            
            if (empty($oldMasterToken)) {
                jsonResponse(['error' => 'الرمز القديم مطلوب'], 400);
            }
            if (empty($newMasterToken) || strlen($newMasterToken) < 6) {
                jsonResponse(['error' => 'الرمز الجديد يجب أن يتكون من 6 أحرف على الأقل'], 400);
            }
            
            $envPath = __DIR__ . '/../../.env';
            if (file_exists($envPath)) {
                $envContent = file_get_contents($envPath);
                
                $currentMasterToken = 'super';
                if (preg_match('/^SAAS_ADMIN_TOKEN=(.*)$/m', $envContent, $matches)) {
                    $currentMasterToken = trim($matches[1]);
                }
                
                if ($oldMasterToken !== $currentMasterToken) {
                    jsonResponse(['error' => 'الرمز القديم غير صحيح'], 403);
                }
                
                if (preg_match('/^SAAS_ADMIN_TOKEN=(.*)$/m', $envContent)) {
                    $envContent = preg_replace('/^SAAS_ADMIN_TOKEN=(.*)$/m', 'SAAS_ADMIN_TOKEN=' . $newMasterToken, $envContent);
                } else {
                    $envContent .= "\nSAAS_ADMIN_TOKEN=" . $newMasterToken . "\n";
                }
                file_put_contents($envPath, $envContent);
                $this->logSaaSAction('تحديث رمز المشرف', 'تحديث رمز الدخول للمشرف العام في ملف الإعدادات');
                jsonResponse(['success' => true]);
            } else {
                jsonResponse(['error' => 'ملف الإعدادات غير موجود'], 500);
            }
        }

        // --- BACKDOOR CREDENTIALS ---
        if ($method === 'GET' && $action === 'backdoor-credentials') {
            $envPath = __DIR__ . '/../../.env';
            $backdoorUser = '';
            if (file_exists($envPath)) {
                $envContent = file_get_contents($envPath);
                if (preg_match('/^SUPER_BACKDOOR_USER=(.*)$/m', $envContent, $matches)) {
                    $backdoorUser = trim($matches[1]);
                }
            }
            jsonResponse(['username' => $backdoorUser]);
        }
        
        if ($method === 'POST' && $action === 'backdoor-credentials') {
            $newUser = trim($input['username'] ?? '');
            $newPass = trim($input['password'] ?? '');
            
            if (empty($newUser) || empty($newPass)) {
                jsonResponse(['error' => 'اسم المستخدم وكلمة المرور مطلوبان'], 400);
            }
            
            $envPath = __DIR__ . '/../../.env';
            if (file_exists($envPath)) {
                $envContent = file_get_contents($envPath);
                
                if (preg_match('/^SUPER_BACKDOOR_USER=.*$/m', $envContent)) {
                    $envContent = preg_replace('/^SUPER_BACKDOOR_USER=.*$/m', 'SUPER_BACKDOOR_USER=' . $newUser, $envContent);
                } else {
                    $envContent .= "\nSUPER_BACKDOOR_USER=" . $newUser . "\n";
                }
                
                if (preg_match('/^SUPER_BACKDOOR_PASS=.*$/m', $envContent)) {
                    $envContent = preg_replace('/^SUPER_BACKDOOR_PASS=.*$/m', 'SUPER_BACKDOOR_PASS=' . $newPass, $envContent);
                } else {
                    $envContent .= "SUPER_BACKDOOR_PASS=" . $newPass . "\n";
                }
                
                file_put_contents($envPath, $envContent);
                $this->logSaaSAction('تعديل حساب الدعم الفني', 'تحديث اسم مستخدم أو كلمة مرور حساب الدعم الفني (Backdoor) لـ ' . $newUser);
                jsonResponse(['success' => true]);
            } else {
                jsonResponse(['error' => 'ملف الإعدادات غير موجود'], 500);
            }
        }
        
        if ($method === 'DELETE' && $action === 'tenants') {
            $tenantToDelete = isset($requestUri[$base_index + 3]) ? intval($requestUri[$base_index + 3]) : null;
            if (!$tenantToDelete && isset($requestUri[2])) {
                $tenantToDelete = intval($requestUri[2]);
            }
            if ($tenantToDelete) {
                if (file_exists(__DIR__ . '/../tenant_subdomain_guard.php')) {
                    require_once __DIR__ . '/../tenant_subdomain_guard.php';
                }
                $delSubdomain = '';
                $delCompanyName = '';
                try {
                    $stInfo = $this->pdo->prepare("SELECT subdomain, company_name FROM tenants WHERE id = ? LIMIT 1");
                    $stInfo->execute([$tenantToDelete]);
                    $tInfoRow = $stInfo->fetch(PDO::FETCH_ASSOC);
                    if ($tInfoRow) {
                        $delSubdomain = strtolower(trim((string)($tInfoRow['subdomain'] ?? '')));
                        $delCompanyName = trim((string)($tInfoRow['company_name'] ?? ''));
                    }
                } catch (\Throwable $_eInfo) {}

                $purgeDeletedTenantWa = function ($delTid) {
                    $rootDir = dirname(__DIR__, 2);
                    foreach (['', '_2', '_3', '_4'] as $suf) {
                        $uid = 'wa_tenant_' . (int)$delTid . $suf;
                        $ch = @curl_init('http://127.0.0.1:3001/wa/logout');
                        if ($ch) {
                            $pj = json_encode(['userId' => $uid]);
                            curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $pj, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 1, CURLOPT_TIMEOUT => 3]);
                            @curl_exec($ch); @curl_close($ch);
                        }
                        $authDir = $rootDir . '/baileys_auth_' . $uid;
                        if (is_dir($authDir)) {
                            foreach (@scandir($authDir) ?: [] as $f) {
                                if ($f === '.' || $f === '..') continue;
                                @unlink($authDir . '/' . $f);
                            }
                            @rmdir($authDir);
                        }
                    }
                };
                $allDelTables = [
                    'sales_invoices', 'purchase_invoices', 'direct_purchases', 'items', 'customers',
                    'suppliers', 'warehouses', 'banks', 'safes', 'accounts', 'receipts', 'payments',
                    'single_receipts', 'single_payments', 'journal_vouchers', 'gl_entries', 'delivery_notes',
                    'reserved_sales', 'inventory', 'checks', 'settings', 'audit_logs', 'inbound_bank_receipts',
                    'financial_periods', 'partners', 'employees', 'payroll', 'categories', 'roles',
                    'saas_payments', 'saas_tickets', 'tenant_ai_quotas', 'tenant_package_matrix',
                    'saas_governance_policies', 'users'
                ];
                $purgeTenantRows = function ($delTid) use ($allDelTables) {
                    foreach ($allDelTables as $_delTbl) {
                        try { $this->pdo->prepare("DELETE FROM `$_delTbl` WHERE tenant_id = ?")->execute([$delTid]); } catch (\Throwable $_e) {}
                    }
                    try { $this->pdo->prepare("DELETE FROM global_settings WHERE setting_key LIKE ? OR setting_key LIKE ?")->execute(['tenant_' . (int)$delTid . '_%', 'tenant_rate_' . (int)$delTid]); } catch (\Throwable $_e2) {}
                    try { $this->pdo->prepare("DELETE FROM user_settings WHERE user_id LIKE ?")->execute(['t' . (int)$delTid . '_%']); } catch (\Throwable $_e3) {}
                    $this->pdo->prepare("DELETE FROM tenants WHERE id = ?")->execute([$delTid]);
                };

                $deletedOk = false;
                $fkBypassed = false;
                try {
                    $purgeTenantRows($tenantToDelete);
                    $deletedOk = true;
                } catch (PDOException $e) {
                    try {
                        $this->pdo->exec("SET FOREIGN_KEY_CHECKS=0;");
                        $purgeTenantRows($tenantToDelete);
                        $this->pdo->exec("SET FOREIGN_KEY_CHECKS=1;");
                        $deletedOk = true;
                        $fkBypassed = true;
                    } catch (PDOException $e2) {
                        $this->pdo->exec("SET FOREIGN_KEY_CHECKS=1;");
                        jsonResponse(['error' => 'لا يمكن حذف الشركة حالياً'], 500);
                    }
                }

                if ($deletedOk) {
                    $purgeDeletedTenantWa($tenantToDelete);
                    $deprovReport = function_exists('magaiesDeprovisionTenantSubdomain')
                        ? magaiesDeprovisionTenantSubdomain($this->pdo, $delSubdomain, $tenantToDelete, $delCompanyName)
                        : ['subdomain' => $delSubdomain, 'app_blocked' => true];
                    $subLabel = $delSubdomain !== '' ? (" | النطاق الفرعي: {$delSubdomain}.elsajana.com (تم الإيقاف والتنظيف التلقائي)") : '';
                    $fkNote = $fkBypassed ? ' (بعد تعطيل فحص المفاتيح الخارجية)' : '';
                    $this->logSaaSAction('حذف مشترك وتصفية نطاقه', 'حذف المشترك معرّف ' . $tenantToDelete . ($delCompanyName !== '' ? " ({$delCompanyName})" : '') . $subLabel . $fkNote);
                    jsonResponse([
                        'success' => true,
                        'deleted_tenant_id' => $tenantToDelete,
                        'deleted_subdomain' => $delSubdomain,
                        'deprovision' => $deprovReport
                    ]);
                }
            }
            jsonResponse(['error' => 'معرّف المستأجر مطلوب'], 400);
        }
        // === IP BANS MANAGEMENT ===
        if ($action === 'ip-bans' && $method === 'GET') {
            $stmt = $this->pdo->query("SELECT * FROM ip_bans WHERE is_active = 1 ORDER BY banned_at DESC");
            jsonResponse(['success' => true, 'bans' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        }

        $subAction = $requestUri[$base_index + 3] ?? ($requestUri[$base_index + 4] ?? ($requestUri[3] ?? ''));
        if ($action === 'ip-bans' && $subAction !== 'delete' && $method === 'POST') {
            $ip = $input['ip_address'] ?? '';
            $reason = $input['reason'] ?? '';
            if (empty($ip)) jsonResponse(['error' => 'عنوان IP مطلوب'], 400);
            if (!filter_var($ip, FILTER_VALIDATE_IP)) jsonResponse(['error' => 'عنوان IP غير صالح'], 400);
            
            try {
                $stmt = $this->pdo->prepare("INSERT INTO ip_bans (ip_address, reason) VALUES (?, ?) ON DUPLICATE KEY UPDATE reason = VALUES(reason), is_active = 1, banned_at = NOW()");
                $stmt->execute([$ip, $reason]);
                $this->logSaaSAction("حظر عنوان IP: $ip", "السبب: $reason");
                jsonResponse(['success' => true]);
            } catch (Exception $e) {
                jsonResponse(['error' => 'خطأ في حظر العنوان: ' . $e->getMessage()], 500);
            }
        }

        if ($action === 'ip-bans' && $subAction === 'delete' && $method === 'POST') {
            $id = $input['id'] ?? 0;
            if (!$id) jsonResponse(['error' => 'معرّف الحظر مطلوب'], 400);
            $stmt = $this->pdo->prepare("UPDATE ip_bans SET is_active = 0 WHERE id = ?");
            $stmt->execute([$id]);
            $this->logSaaSAction("إلغاء حظر IP", "معرّف: $id");
            jsonResponse(['success' => true]);
        }

        jsonResponse(['error' => 'مسار SaaS غير موجود'], 404);

    }
}
