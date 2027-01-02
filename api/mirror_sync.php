<?php
/**
 * ═════════════════════════════════════════════════════════════════════
 * 🪞 MAGAIEES ERP 2026 - REAL-TIME MIRROR ENGINE (نظام المرآة الموحد الفوري)
 * ═════════════════════════════════════════════════════════════════════
 * يضمن تطابق تام 100% بين نسخة اللابتوب ونسخة الجوال أو التابلت:
 * 1. صرف مالي / حركة مالية (Single Payments)
 * 2. المبيعات (Sales Invoices)
 * 3. تسليم المبيعات (Sales Delivery)
 * 4. تقسيم المبيعات (Sales Split)
 * 5. المشتريات (Purchase Invoices)
 * 6. تسليم واستلام المشتريات (Purchase Receipts / GRN)
 * 7. تقسيم المشتريات (Purchase Split)
 * ═════════════════════════════════════════════════════════════════════
 */

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Auth-Token, X-Tenant-Id');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    exit(0);
}

if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }

require_once __DIR__ . '/../db_bridge.php';
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$pdo = getDBConnection();
$tenantId = (int)$GLOBAL_TENANT_ID;
if ($tenantId <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized: active tenant context required', 'data' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawBodyString = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') ? file_get_contents('php://input') : '';
$rawInput = !empty($rawBodyString) ? json_decode($rawBodyString, true) : null;

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
if (empty($action) && is_array($rawInput) && !empty($rawInput['action'])) {
    $action = $rawInput['action'];
}

// ═══ SOVEREIGN ATOMIC PANIC KILL-SWITCH + PRE-COMMIT ZERO-DEFECT FIREWALL ═══
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (file_exists(__DIR__ . '/atomic_governance_core.php')) {
        require_once __DIR__ . '/atomic_governance_core.php';
        if (function_exists('agEnforcePanicLockOnPost')) {
            agEnforcePanicLockOnPost($pdo, $tenantId, 'POST', (string)$action, ['save_voucher', 'save_single_payment', 'save_single_receipt', 'save_expense', 'save_payment', 'save_purchase'], ['delete', 'void', 'cancel'], ['get_all', 'fetch', 'list', 'ping']);
        }
    }
    if (is_array($rawInput) && file_exists(__DIR__ . '/autonomous_immunity_core.php')) {
        require_once __DIR__ . '/autonomous_immunity_core.php';
        $msAct = strtolower((string)$action);
        $msRes = null;
        if (strpos($msAct, 'journal') !== false || strpos($msAct, 'jv') !== false) $msRes = 'journal_vouchers';
        elseif (strpos($msAct, 'purchase') !== false) $msRes = 'purchase_invoices';
        elseif (strpos($msAct, 'sale') !== false) $msRes = 'sales_invoices';
        elseif (strpos($msAct, 'voucher') !== false || strpos($msAct, 'payment') !== false) $msRes = 'single_payments';
        elseif (strpos($msAct, 'receipt') !== false) $msRes = 'receipts';
        if ($msRes && function_exists('runZeroDefectPreCommitFirewall')) {
            $msFwErr = runZeroDefectPreCommitFirewall($pdo, $msRes, 'POST', $rawInput);
            if (is_array($msFwErr)) {
                http_response_code(422);
                echo json_encode($msFwErr, JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    }
}

// ═══ GLOBAL GOVERNANCE GATE: Fiscal Lock (#4), Smart Credit Hold (#18), 2-Currency FX History (#6), Forensic Audit (#22) ═══
require_once __DIR__ . '/erp_governance_lib.php';
try { ensureGovernanceTables($pdo); } catch (Throwable $eGt) {} // DDL outside any transaction (avoids implicit commit inside atomic handlers)
erpGovEnsureAuditImmutability($pdo);
/** Per-document write gate (edit/delete of existing governed docs). Blocks with HTTP 403; persists the forensic BLOCKED entry before exit. */
function __msZeroAllInvoicePaymentFields(array &$doc): void {
    $gt = (float)($doc['grandTotal'] ?? $doc['total'] ?? $doc['netTotal'] ?? 0);
    foreach (['paidAmount', 'downPayment', 'cashAmount', 'paid', 'totalPaid', 'paidCash', 'paidBank', 'paidCheque', 'cash', 'bankAmount', 'chequeAmount', 'paymentAmount', 'overpaidAmount'] as $pk) {
        $doc[$pk] = 0;
    }
    $doc['bankTransfers'] = [];
    $doc['cheques'] = [];
    $doc['transfers'] = [];
    $doc['linkedFinancialVoucherNo'] = '';
    $doc['paymentMethod'] = 'credit';
    $doc['creditAmount'] = $gt;
    $doc['remaining'] = $gt;
    $doc['remainingAmount'] = $gt;
    $doc['remainingBalance'] = $gt;
    $doc['updatedAt'] = date('Y-m-d H:i:s');
    $doc['updatedAtMs'] = (int)round(microtime(true) * 1000);
}
function __msGovGate(PDO $pdo, int $tenantId, string $table, ?array $old, ?array $new, string $id): void {
    $g = erpGovernDocWrite($pdo, $tenantId, $table, $old, $new, $id);
    if (!empty($g['ok'])) return;
    try { if ($pdo->inTransaction()) $pdo->commit(); } catch (Throwable $e) {}
    http_response_code(403);
    echo json_encode(['success' => false, 'governance_blocked' => true, 'kind' => $g['kind'], 'table' => $table, 'id' => $id, 'error' => $g['reason'], 'linked_docs' => $g['linked_docs'] ?? []], JSON_UNESCAPED_UNICODE);
    exit;
}
function __msDispatchTransactionWhatsApp(PDO $pdo, int $tenantId, string $resource, string $docId, array $record, ?array $oldRecord = null): void {
    if (!empty($_SERVER['HTTP_X_FORWARDED_FROM_LOCAL'])) return;
    if (!empty($record['deleted']) || !empty($record['isDeleted'])) return;
    $notifierPath = __DIR__ . '/inbound/transaction_notifier.php';
    if (!is_file($notifierPath)) return;
    try {
        require_once $notifierPath;
        if (function_exists('dispatchSovereignTransactionWhatsApp')) {
            $opts = ['async_shutdown' => true];
            if (is_array($oldRecord)) $opts['old_record'] = $oldRecord;
            dispatchSovereignTransactionWhatsApp($pdo, $tenantId, $resource, $docId, $record, $opts);
        }
    } catch (Throwable $eWaMs) {}
}
if (is_string($action) && preg_match('/^(save_|delete_|update_|post_|reverse_|atomic_unlink_|unlink_)/', $action)) {
    try {
        $__gPayload = is_array($rawInput) ? $rawInput : $_POST;
        $__gDocDate = (string)($__gPayload['date'] ?? $__gPayload['invoiceDate'] ?? $__gPayload['voucherDate'] ?? ($__gPayload['record']['date'] ?? ''));
        if ($__gDocDate !== '') {
            assertFiscalPeriodOpen($pdo, (int)$tenantId, $__gDocDate);
        }
        if ($action === 'save_sales_invoice' && empty($__gPayload['isEdit']) && empty($__gPayload['deleted']) && empty($__gPayload['isDeleted']) && !in_array(strtolower(trim((string)($__gPayload['status'] ?? ''))), ['draft', 'preliminary', 'proforma', 'cancelled'], true) && strtolower(trim((string)($__gPayload['saleType'] ?? ''))) !== 'preliminary') {
            $__gCustId = $__gPayload['customerId'] ?? ($__gPayload['customer_id'] ?? ($__gPayload['customerName'] ?? null));
            $__gCustName = $__gPayload['customerName'] ?? ($__gPayload['customer_name'] ?? null);
            $__gRate = (float)($__gPayload['exchangeRate'] ?? 1);
            $__gCur = strtoupper((string)($__gPayload['currency'] ?? 'SDG'));
            $__gPayMethod = strtolower(trim((string)($__gPayload['paymentMethod'] ?? '')));
            $__gCalcRem = in_array($__gPayMethod, ['credit', 'آجل', 'اجل', 'deferred'], true)
                ? max(0.0, (float)($__gPayload['grandTotal'] ?? $__gPayload['total'] ?? 0) - (float)($__gPayload['paidAmount'] ?? $__gPayload['downPayment'] ?? 0))
                : 0.0;
            $__gCredit = (float)($__gPayload['remaining'] ?? $__gPayload['remainingBalance'] ?? $__gPayload['creditAmount'] ?? $__gPayload['credit'] ?? $__gCalcRem);
            if ($__gCredit > 0 && ($__gCustId || $__gCustName)) {
                $__gCreditSdg = ($__gCur !== 'SDG' && $__gRate > 1) ? ($__gCredit * $__gRate) : $__gCredit;
                $__gHold = checkSmartCreditHold($pdo, (int)$tenantId, $__gCustId, $__gCreditSdg, $__gPayload['approvalCode'] ?? null, $__gCustName);
                if (empty($__gHold['allowed'])) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'credit_hold' => true, 'error' => $__gHold['reason'], 'details' => $__gHold], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
        }
        // Server-Side RBAC: block unauthorized non-admin deletions of invoices/vouchers/GRNs
        $__gIsDeleting = !empty($__gPayload['deleted']) || !empty($__gPayload['isDeleted']) || strpos($action, 'delete_') === 0 || strpos($action, 'atomic_unlink_') === 0 || strpos($action, 'unlink_') === 0;
        if ($__gIsDeleting) {
            $__gAuth = resolveAuthenticatedErpActor($pdo, (int)$tenantId);
            if (!empty($__gAuth['authenticated']) && empty($__gAuth['is_admin'])) {
                $__gCanDel = false;
                try {
                    $stUp = $pdo->prepare("SELECT data FROM users WHERE tenant_id = ? AND LOWER(TRIM(username)) = LOWER(TRIM(?)) LIMIT 1");
                    $stUp->execute([(int)$tenantId, (string)$__gAuth['actor']]);
                    $uPerms = (json_decode((string)$stUp->fetchColumn(), true) ?: [])['permissions'] ?? [];
                    if (is_array($uPerms) && (!empty($uPerms['all']['delete']) || !empty($uPerms['sales']['delete']) || !empty($uPerms['finance']['delete']))) {
                        $__gCanDel = true;
                    }
                } catch (Throwable $eP) {}
                if (!$__gCanDel) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'rbac_denied' => true, 'error' => 'صلاحية الحذف محجوبة خادمياً لهذا المستخدم — يلزم اعتماد مدير النظام.'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
        }
        // Peak Liquidity Guard: prevent physical cash safe overdraft (< 0) on outgoing payments unless explicitly overridden by an authenticated Admin
        $__gWho = resolveAuthenticatedErpActor($pdo, (int)$tenantId);
        $__gAdminOverdraft = !empty($__gPayload['allowOverdraft']) && !empty($__gWho['is_admin']);
        if ($action === 'save_voucher' && !$__gIsDeleting && !$__gAdminOverdraft) {
            $__vType = strtolower(trim((string)($__gPayload['type'] ?? $__gPayload['voucherType'] ?? 'payment')));
            $__vAmt = (float)($__gPayload['amountLocal'] ?? $__gPayload['sdg'] ?? $__gPayload['amount'] ?? $__gPayload['totalAmount'] ?? 0);
            $__fromSafe = trim((string)($__gPayload['fromAccountName'] ?? $__gPayload['from'] ?? $__gPayload['fromAccount'] ?? $__gPayload['mainAccount'] ?? ''));
            if ($__vAmt > 0 && $__fromSafe !== '' && ($__vType === 'payment' || strpos($__vType, 'صرف') !== false)) {
                $__stSafe = $pdo->prepare("SELECT id, data FROM safes WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?) LIMIT 1");
                $__stSafe->execute([(int)$tenantId, $__fromSafe, $__fromSafe, $__fromSafe]);
                if ($__sRow = $__stSafe->fetch(PDO::FETCH_ASSOC)) {
                    $__sObj = json_decode((string)$__sRow['data'], true) ?: [];
                    $__avail = (float)($__sObj['currentBalance'] ?? $__sObj['balance'] ?? $__sObj['openingBalance'] ?? 0);
                    // Account for old amount if editing existing voucher
                    $__oldCreditBack = 0.0;
                    if (!empty($__gPayload['isEdit'])) {
                        $__vNoEdit = trim((string)($__gPayload['voucherNo'] ?? $__gPayload['id'] ?? ''));
                        if ($__vNoEdit !== '') {
                            $__stOldV = $pdo->prepare("SELECT data FROM single_payments WHERE tenant_id = ? AND (JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                            $__stOldV->execute([(int)$tenantId, $__vNoEdit, $__vNoEdit]);
                            $__oldVObj = json_decode((string)$__stOldV->fetchColumn(), true) ?: [];
                            foreach (($__oldVObj['_ledgerPosted']['financeDeltas'] ?? []) as $__ofd) {
                                if (($__ofd['table'] ?? '') === 'safes' && (int)($__ofd['rowId'] ?? 0) === (int)$__sRow['id'] && (float)($__ofd['delta'] ?? 0) < 0) {
                                    $__oldCreditBack += abs((float)$__ofd['delta']);
                                }
                            }
                        }
                    }
                    if (($__avail + $__oldCreditBack - $__vAmt) < -0.01) {
                        http_response_code(422);
                        echo json_encode([
                            'success' => false,
                            'safe_overdraft' => true,
                            'available_balance' => round($__avail + $__oldCreditBack, 2),
                            'requested_amount' => $__vAmt,
                            'error' => "حارس السيولة الفوري: رصيد الخزينة (" . ($__sObj['name'] ?? $__fromSafe) . ") المتاح (" . number_format($__avail + $__oldCreditBack, 0) . " ج.س) لا يغطي مبلغ الصرف (" . number_format($__vAmt, 0) . " ج.س) — ممنوع كسر الخزينة للسالب."
                        ], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                }
            }
            // حارس البنوك: نفس المنع للبنك المباشر أو لكل بنك داخل «بنوكي» (bank-group) حسب أسطر التحويلات والشيكات
            $__fromAccId = trim((string)($__gPayload['fromAccount'] ?? ''));
            if ($__vAmt > 0 && ($__vType === 'payment' || strpos($__vType, 'صرف') !== false) && stripos($__fromAccId, 'bank-') === 0 && empty($__gPayload['isEdit'])) {
                $__bankNeeds = [];
                if ($__fromAccId === 'bank-group') {
                    foreach (array_merge((array)($__gPayload['bankTransfers'] ?? []), (array)($__gPayload['cheques'] ?? [])) as $__ln) {
                        $__bid = trim((string)($__ln['fromBankAccountId'] ?? ''));
                        $__amt = (float)str_replace(',', '', (string)($__ln['amount'] ?? 0));
                        if ($__bid !== '' && $__amt > 0) $__bankNeeds[$__bid] = ($__bankNeeds[$__bid] ?? 0) + $__amt;
                    }
                } else $__bankNeeds[$__fromAccId] = $__vAmt;
                $__stBank = $pdo->prepare("SELECT id, data FROM banks WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (frontend_id IN (?, ?) OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) IN (?, ?)) LIMIT 1");
                foreach ($__bankNeeds as $__bid => $__need) {
                    $__bare = preg_replace('/^bank-/i', '', $__bid);
                    $__stBank->execute([(int)$tenantId, $__bid, $__bare, $__bid, $__bare]);
                    if (!($__bRow = $__stBank->fetch(PDO::FETCH_ASSOC))) continue;
                    $__bObj = json_decode((string)$__bRow['data'], true) ?: [];
                    $__bAvail = (float)($__bObj['currentBalance'] ?? $__bObj['balance'] ?? $__bObj['openingBalance'] ?? 0);
                    if (($__bAvail - $__need) < -0.01) {
                        http_response_code(422);
                        echo json_encode(['success' => false, 'bank_overdraft' => true, 'available_balance' => round($__bAvail, 2), 'requested_amount' => $__need,
                            'error' => "حارس السيولة: رصيد البنك (" . ($__bObj['name'] ?? $__bid) . ") المتاح (" . number_format($__bAvail, 0) . " ج.س) لا يغطي (" . number_format($__need, 0) . " ج.س) — السحب على المكشوف يتطلب اعتماد المدير."], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                }
            }
        }
        if ($action === 'save_currency_rate' && !empty($__gPayload['rate'])) {
            recordTwoCurrencyRate($pdo, (int)$tenantId, (float)$__gPayload['rate'], (string)($__gPayload['primary'] ?? 'SDG'), (string)($__gPayload['secondary'] ?? 'USD'), (string)($__gPayload['user'] ?? 'system'));
        }
        $__gActor = (string)(($__gWho['actor'] ?? '') ?: ($__gPayload['user'] ?? $__gPayload['createdBy'] ?? $_SESSION['user']['username'] ?? 'system'));
        $__gRecId = (string)($__gPayload['id'] ?? $__gPayload['invoiceNo'] ?? $__gPayload['voucherNo'] ?? 'batch');
        logForensicAudit($pdo, (int)$tenantId, $__gActor, $action, 'mirror_sync', $__gRecId, null, ['date' => $__gDocDate, 'total' => $__gPayload['total'] ?? $__gPayload['amount'] ?? null]);
    } catch (PDOException $__gPdoSoft) {
        // Non-blocking if auxiliary governance table schema differs
    } catch (RuntimeException $__gEx) {
        http_response_code(423);
        echo json_encode(['success' => false, 'fiscal_locked' => true, 'error' => $__gEx->getMessage()], JSON_UNESCAPED_UNICODE);
        exit;
    } catch (Throwable $__gSoft) {}
}

// Mirror mutating POST operations from Local Laptop to 24/7 Cloud Server (https://elsajana.com)
$__mirrorHost = strtolower($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
$__isLocalMirrorEnv = (strpos($__mirrorHost, 'elsajana.com') === false) && (strpos($__mirrorHost, 'localhost') !== false || strpos($__mirrorHost, '127.0.0.1') !== false || strpos($__mirrorHost, '192.168.') === 0 || (bool)stristr(PHP_OS, 'WIN'));
if ($__isLocalMirrorEnv && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && empty($_SERVER['HTTP_X_FORWARDED_FROM_LOCAL'])) {
    $__mutatingActions = ['save_', 'delete_', 'update_', 'sync_', 'post_', 'approve_', 'flash_'];
    $__shouldForward = false;
    foreach ($__mutatingActions as $__prefix) {
        if (strpos($action, $__prefix) === 0) {
            $__shouldForward = true;
            break;
        }
    }
    if (getenv('MAGAIEES_ALLOW_LOCAL_CLOUD_MIRROR') === '1' && $__shouldForward && (int)$tenantId === 12) {
        register_shutdown_function(function() use ($action, $tenantId, $rawBodyString) {
            try {
                if (function_exists('finishClientResponseEarly')) {
                    finishClientResponseEarly();
                } elseif (function_exists('fastcgi_finish_request')) {
                    @fastcgi_finish_request();
                }
                $qs = $_SERVER['QUERY_STRING'] ?? '';
                if (strpos($qs, 'action=') === false && !empty($action)) {
                    $qs = ($qs ? $qs . '&' : '') . 'action=' . urlencode($action);
                }
                if (strpos($qs, 'tenant_id=') === false && $tenantId) {
                    $qs = ($qs ? $qs . '&' : '') . 'tenant_id=' . (int)$tenantId;
                }
                $cloudUrl = 'https://elsajana.com/api/mirror_sync.php' . ($qs ? '?' . $qs : '');
                $ch = curl_init($cloudUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                if (!empty($rawBodyString)) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $rawBodyString);
                    curl_setopt($ch, CURLOPT_HTTPHEADER, [
                        'Content-Type: application/json',
                        'X-Forwarded-From-Local: 1',
                        'X-Tenant-Id: ' . (int)$tenantId
                    ]);
                } else {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($_POST));
                    curl_setopt($ch, CURLOPT_HTTPHEADER, [
                        'X-Forwarded-From-Local: 1',
                        'X-Tenant-Id: ' . (int)$tenantId
                    ]);
                }
                curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
                curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                curl_exec($ch);
                curl_close($ch);
            } catch (Throwable $e) {}
        });
    }
}

// ─────────────────────────────────────────────────────────────
// Helper Functions: Universal Sequential Number Generators (SQL-Optimized)
// ─────────────────────────────────────────────────────────────

function extractUniversalDocSeq($rawNo, $letter, $currentPrefix) {
    $rawNo = trim((string)$rawNo);
    if ($rawNo === '' || $rawNo === 'new' || $rawNo === 'SAL-NEW' || $rawNo === '---') return 0;
    if (strpos($rawNo, '/') !== false) {
        $rawNo = trim(explode('/', $rawNo)[0]);
    }
    if (strpos($rawNo, '-') !== false && preg_match('/^([A-Za-z]*\d+)-\d+$/', $rawNo, $mDash)) {
        $rawNo = $mDash[1];
    }
    if (strpos($rawNo, 'أوفلاين') !== false || strpos($rawNo, 'OFF-') !== false || strpos($rawNo, 'offline') !== false) return 0;
    if (stripos($rawNo, 'PRE-') === 0 || stripos($rawNo, 'GRN') === 0 || stripos($rawNo, 'DEL') === 0 || stripos($rawNo, 'Z') === 0) return 0;
    if (preg_match('/\d{10,}/', $rawNo)) return 0;
    if (preg_match('/^' . preg_quote($letter, '/') . '\d{4}(\d{5,})$/i', $rawNo, $mRand)) {
        if ((int)$mRand[1] >= 10000) return 0;
    }

    // Strict sequential prefix ONLY (S-1..∞, P-1..∞, E-1..∞) — prevents legacy YYMM numbers like S26111336 or E26110099 from jumping the clean sequence
    if (stripos($rawNo, $currentPrefix) === 0) {
        $rem = substr($rawNo, strlen($currentPrefix));
        if (preg_match('/^\d{1,5}$/', $rem)) {
            $v = (int)$rem;
            if ($v > 0 && $v < 100000) return $v;
        }
    }
    return 0;
}

function getFinanceSequence($pdo, $tenantId, $includeLast = false) {
    $prefix = 'E-';
    $maxSeq = 0;
    $lastVoucher = null;
    $lastRowId = 0;
    $lastVoucherNo = '';
    $totalCount = 0;

    try {
        $stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM single_payments WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $stmtCnt->execute([$tenantId]);
        $totalCount = (int)$stmtCnt->fetchColumn();
    } catch (Exception $e) {}

    $stmt = $pdo->prepare("SELECT id, is_deleted, COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherNo')), JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')), '') AS v_no, COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data, '$.deleted')), JSON_UNQUOTE(JSON_EXTRACT(data, '$.isDeleted')), '0') AS is_del FROM single_payments WHERE tenant_id = ? ORDER BY id DESC LIMIT 1000");
    $stmt->execute([$tenantId]);
    $takenFinNos = [];
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $id = (string)($r['v_no'] ?? '');
        if ($id !== '' && $id !== 'null') {
            $takenFinNos[strtoupper($id)] = true;
            $s = extractUniversalDocSeq($id, 'E', $prefix);
            if ($s > $maxSeq) $maxSeq = $s;
        }
        $isDel = strtolower((string)($r['is_del'] ?? '0'));
        if (!empty($r['is_deleted']) || $isDel === 'true' || $isDel === '1') continue;
        if ($lastRowId === 0) {
            $lastRowId = (int)$r['id'];
        }
        if ($lastVoucherNo === '' && $id !== '' && $id !== 'null') {
            $lastVoucherNo = $id;
        }
    }
    $candFinSeq = $maxSeq + 1;
    while (isset($takenFinNos['E-' . $candFinSeq]) || isset($takenFinNos[(string)$candFinSeq])) {
        $candFinSeq++;
    }
    $maxSeq = $candFinSeq - 1;

    if ($includeLast && $lastRowId > 0) {
        $stLast = $pdo->prepare("SELECT data FROM single_payments WHERE id = ? AND tenant_id = ? LIMIT 1");
        $stLast->execute([$lastRowId, $tenantId]);
        $rawLast = $stLast->fetchColumn();
        if ($rawLast) $lastVoucher = json_decode($rawLast, true);
    }

    $nextVNo = 'E-' . ($maxSeq + 1);
    $res = [
        'prefix' => 'E-',
        'maxSeq' => $maxSeq,
        'lastVoucherNo' => $lastVoucherNo,
        'nextVoucherNo' => $nextVNo,
        'totalCount' => $totalCount
    ];
    if ($includeLast) $res['lastRecord'] = $lastVoucher;
    return $res;
}

function getSalesSequence($pdo, $tenantId, $includeLast = false) {
    $prefix = 'S-';
    $maxSeq = 0;
    $lastSale = null;
    $lastRowId = 0;
    $lastInvoiceNo = '';
    $totalCount = 0;
    $candidates = [];

    try {
        $stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM sales_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $stmtCnt->execute([$tenantId]);
        $totalCount = (int)$stmtCnt->fetchColumn();
    } catch (Exception $e) {}

    $stmt = $pdo->prepare("SELECT id, invoice_no, is_deleted, COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')), JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')), '') AS j_no, COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data, '$.isDeleted')), JSON_UNQUOTE(JSON_EXTRACT(data, '$.deleted')), '0') AS is_del FROM sales_invoices WHERE tenant_id = ? ORDER BY id DESC LIMIT 1000");
    $stmt->execute([$tenantId]);
    $takenSalesNos = [];
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $jNo = ($r['j_no'] !== 'null') ? $r['j_no'] : '';
        $invNo = (string)($r['invoice_no'] ?: $jNo);
        if ($invNo !== '') $takenSalesNos[strtoupper($invNo)] = true;
        $s = extractUniversalDocSeq($invNo, 'S', $prefix);
        if ($s > 0) {
            $candidates[] = ['no' => $invNo, 'seq' => $s];
        }
        $isDel = strtolower((string)($r['is_del'] ?? '0'));
        if (!empty($r['is_deleted']) || $isDel === 'true' || $isDel === '1') continue;
        if ($lastRowId === 0) {
            $lastRowId = (int)$r['id'];
        }
        if ($lastInvoiceNo === '' && $invNo !== '') {
            $lastInvoiceNo = $invNo;
        }
    }

    foreach ($candidates as $c) {
        if ($c['no'] === 'S26101012' && $totalCount < 900) continue;
        if ($c['seq'] > $maxSeq) $maxSeq = $c['seq'];
    }
    $candSeq = $maxSeq + 1;
    while (isset($takenSalesNos['S-' . $candSeq]) || isset($takenSalesNos[(string)$candSeq])) {
        $candSeq++;
    }
    $maxSeq = $candSeq - 1;

    if ($includeLast && $lastRowId > 0) {
        $stLast = $pdo->prepare("SELECT invoice_no, total_val, data FROM sales_invoices WHERE id = ? AND tenant_id = ? LIMIT 1");
        $stLast->execute([$lastRowId, $tenantId]);
        $rL = $stLast->fetch(PDO::FETCH_ASSOC);
        if ($rL) {
            $d = json_decode($rL['data'], true) ?: [];
            $invNo = (string)($rL['invoice_no'] ?: ($d['invoiceNo'] ?? ($d['id'] ?? '')));
            $d['invoiceNo'] = $invNo;
            $d['id'] = $invNo;
            $d['total'] = (float)($rL['total_val'] ?? ($d['grandTotal'] ?? ($d['total'] ?? 0)));
            $lastSale = $d;
        }
    }

    $nextInvNo = 'S-' . ($maxSeq + 1);
    $res = [
        'prefix' => 'S-',
        'maxSeq' => $maxSeq,
        'lastInvoiceNo' => $lastInvoiceNo,
        'nextInvoiceNo' => $nextInvNo,
        'totalCount' => $totalCount
    ];
    if ($includeLast) $res['lastRecord'] = $lastSale;
    return $res;
}

function getPurchaseSequence($pdo, $tenantId, $includeLast = false) {
    $prefix = 'P-';
    $maxSeq = 0;
    $lastPur = null;
    $lastRowId = 0;
    $lastInvoiceNo = '';
    $totalCount = 0;
    $candidates = [];

    try {
        $stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM purchase_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (invoice_no IS NULL OR (invoice_no NOT LIKE 'GRN%' AND invoice_no NOT LIKE 'Z%'))");
        $stmtCnt->execute([$tenantId]);
        $totalCount = (int)$stmtCnt->fetchColumn();
    } catch (Exception $e) {}

    $stmt = $pdo->prepare("SELECT id, invoice_no, is_deleted, COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')), JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')), '') AS j_no, COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data, '$.isDeleted')), JSON_UNQUOTE(JSON_EXTRACT(data, '$.deleted')), '0') AS is_del, COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data, '$.isGRN')), '0') AS is_grn FROM purchase_invoices WHERE tenant_id = ? ORDER BY id DESC LIMIT 1000");
    $stmt->execute([$tenantId]);
    $takenPurNos = [];
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $jNo = ($r['j_no'] !== 'null') ? $r['j_no'] : '';
        $invNo = (string)($r['invoice_no'] ?: $jNo);
        if ($invNo !== '') $takenPurNos[strtoupper($invNo)] = true;
        $isGrn = strtolower((string)($r['is_grn'] ?? '0'));
        if ($isGrn === 'true' || $isGrn === '1' || stripos($invNo, 'GRN') === 0 || stripos($invNo, 'Z') === 0) continue;
        $s = extractUniversalDocSeq($invNo, 'P', $prefix);
        if ($s > 0) {
            $candidates[] = ['no' => $invNo, 'seq' => $s];
        }
        $isDel = strtolower((string)($r['is_del'] ?? '0'));
        if (!empty($r['is_deleted']) || $isDel === 'true' || $isDel === '1') continue;
        if ($lastRowId === 0) {
            $lastRowId = (int)$r['id'];
        }
        if ($lastInvoiceNo === '' && $invNo !== '') {
            $lastInvoiceNo = $invNo;
        }
    }

    foreach ($candidates as $c) {
        if ($c['no'] === 'P26100045' && $totalCount < 40) continue;
        if ($c['seq'] > $maxSeq) $maxSeq = $c['seq'];
    }
    $candPurSeq = $maxSeq + 1;
    while (isset($takenPurNos['P-' . $candPurSeq]) || isset($takenPurNos[(string)$candPurSeq])) {
        $candPurSeq++;
    }
    $maxSeq = $candPurSeq - 1;

    if ($includeLast && $lastRowId > 0) {
        $stLast = $pdo->prepare("SELECT invoice_no, data FROM purchase_invoices WHERE id = ? AND tenant_id = ? LIMIT 1");
        $stLast->execute([$lastRowId, $tenantId]);
        $rL = $stLast->fetch(PDO::FETCH_ASSOC);
        if ($rL) {
            $d = json_decode($rL['data'], true) ?: [];
            $invNo = (string)($rL['invoice_no'] ?: ($d['invoiceNo'] ?? ($d['id'] ?? '')));
            $d['invoiceNo'] = $invNo;
            $d['id'] = $invNo;
            $lastPur = $d;
        }
    }

    $nextPurNo = 'P-' . ($maxSeq + 1);
    $res = [
        'prefix' => 'P-',
        'maxSeq' => $maxSeq,
        'lastInvoiceNo' => $lastInvoiceNo,
        'nextPurchaseNo' => $nextPurNo,
        'totalCount' => $totalCount
    ];
    if ($includeLast) $res['lastRecord'] = $lastPur;
    return $res;
}

function getDeliverySequence($pdo, $tenantId, $includeLast = false) {
    $prefix = 'DLV-';
    $maxSeq = 0;
    $lastDel = null;
    $lastRowId = 0;
    $totalCount = 0;

    try {
        $stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM delivery_notes WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $stmtCnt->execute([$tenantId]);
        $totalCount = (int)$stmtCnt->fetchColumn();

        $stmt = $pdo->prepare("SELECT id, is_deleted, frontend_id, COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data, '$.deliveryNo')), JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')), '') AS j_no FROM delivery_notes WHERE tenant_id = ? ORDER BY id DESC LIMIT 1000");
        $stmt->execute([$tenantId]);
        $takenDelNos = [];
        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $jNo = ($r['j_no'] !== 'null') ? $r['j_no'] : '';
            $dNo = (string)($jNo ?: ($r['frontend_id'] ?? ''));
            if ($dNo !== '') $takenDelNos[strtoupper($dNo)] = true;
            $dBase = trim(explode('/', $dNo)[0]);
            if (preg_match('/^DLV-(\d{1,5})$/i', $dBase, $m)) {
                $s = (int)$m[1];
                if ($s > $maxSeq && $s < 100000) $maxSeq = $s;
            }
            if (empty($r['is_deleted']) && $lastRowId === 0) {
                $lastRowId = (int)$r['id'];
            }
        }
        $candDelSeq = $maxSeq + 1;
        while (isset($takenDelNos['DLV-' . $candDelSeq])) $candDelSeq++;
        $maxSeq = $candDelSeq - 1;
        if ($includeLast && $lastRowId > 0) {
            $stLast = $pdo->prepare("SELECT data FROM delivery_notes WHERE id = ? AND tenant_id = ? LIMIT 1");
            $stLast->execute([$lastRowId, $tenantId]);
            $rawLast = $stLast->fetchColumn();
            if ($rawLast) $lastDel = json_decode($rawLast, true);
        }
    } catch (Exception $e) {}

    $nextDelNo = 'DLV-' . ($maxSeq + 1);
    $res = [
        'prefix' => 'DLV-',
        'maxSeq' => $maxSeq,
        'nextDeliveryNo' => $nextDelNo,
        'totalCount' => $totalCount
    ];
    if ($includeLast) $res['lastRecord'] = $lastDel;
    return $res;
}

function getReceiptSequence($pdo, $tenantId, $includeLast = false) {
    $prefix = 'GRN-';
    $maxSeq = 0;
    $lastRec = null;
    $lastRowId = 0;
    $totalCount = 0;

    try {
        $stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM purchase_invoices WHERE tenant_id = ? AND (JSON_EXTRACT(data, '$.isGRN') = true OR invoice_no LIKE 'Z%' OR invoice_no LIKE 'GRN%')");
        $stmtCnt->execute([$tenantId]);
        $totalCount = (int)$stmtCnt->fetchColumn();

        $stmt = $pdo->prepare("SELECT id, invoice_no, COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')), '') AS j_no FROM purchase_invoices WHERE tenant_id = ? AND (JSON_EXTRACT(data, '$.isGRN') = true OR invoice_no LIKE 'Z%' OR invoice_no LIKE 'GRN%') ORDER BY id DESC LIMIT 300");
        $stmt->execute([$tenantId]);
        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($lastRowId === 0) {
                $lastRowId = (int)$r['id'];
            }
            $jNo = ($r['j_no'] !== 'null') ? $r['j_no'] : '';
            $rNo = (string)($r['invoice_no'] ?: $jNo);
            $rBase = trim(explode('/', $rNo)[0]);
            if (preg_match('/^GRN-(\d{1,5})$/i', $rBase, $m)) {
                $s = (int)$m[1];
                if ($s > $maxSeq && $s < 100000) $maxSeq = $s;
            }
        }
        if ($includeLast && $lastRowId > 0) {
            $stLast = $pdo->prepare("SELECT data FROM purchase_invoices WHERE id = ? AND tenant_id = ? LIMIT 1");
            $stLast->execute([$lastRowId, $tenantId]);
            $rawLast = $stLast->fetchColumn();
            if ($rawLast) $lastRec = json_decode($rawLast, true);
        }
    } catch (Exception $e) {}

    $nextRecNo = 'GRN-' . ($maxSeq + 1);
    $res = [
        'prefix' => 'GRN-',
        'maxSeq' => $maxSeq,
        'nextReceiptNo' => $nextRecNo,
        'totalCount' => $totalCount
    ];
    if ($includeLast) $res['lastRecord'] = $lastRec;
    return $res;
}

function getJournalSequence($pdo, $tenantId, $includeLast = false) {
    $prefix = 'JV-';
    $maxSeq = 0;
    $lastRec = null;
    $totalCount = 0;

    try {
        $stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM journal_vouchers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $stmtCnt->execute([$tenantId]);
        $totalCount = (int)$stmtCnt->fetchColumn();
        if ($totalCount > $maxSeq) $maxSeq = $totalCount;

        $stmt = $pdo->prepare("SELECT id, frontend_id, data, created_at FROM journal_vouchers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 300");
        $stmt->execute([$tenantId]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($row['data'], true);
            if (!$d || !empty($d['deleted'])) continue;
            $rawNo = trim($row['frontend_id'] ?? ($d['voucherNo'] ?? ($d['id'] ?? '')));
            $seq = extractUniversalDocSeq($rawNo, 'J', $prefix);
            if ($seq > $maxSeq) $maxSeq = $seq;
            if ($includeLast && $lastRec === null) {
                $lastRec = $d;
                $lastRec['_db_id'] = $row['id'];
            }
        }
    } catch (Exception $e) {}

    $nextSeq = $maxSeq + 1;
    $nextJournalNo = 'JV-' . $nextSeq;
    $res = [
        'prefix' => 'JV-',
        'maxSeq' => $maxSeq,
        'nextJournalNo' => $nextJournalNo,
        'totalCount' => $totalCount
    ];
    if ($includeLast) $res['lastRecord'] = $lastRec;
    return $res;
}

function getInventorySequence($pdo, $tenantId, $prefixLetter = 'I', $includeLast = false) {
    $letter = strtoupper(substr(trim($prefixLetter ?: 'I'), 0, 1));
    $prefix = $letter . '-';
    $maxSeq = 0;
    $lastRec = null;
    $totalCount = 0;

    try {
        $stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM inventory WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $stmtCnt->execute([$tenantId]);
        $totalCount = (int)$stmtCnt->fetchColumn();
        if ($totalCount > $maxSeq) $maxSeq = $totalCount;

        $stmt = $pdo->prepare("SELECT id, frontend_id, data, created_at FROM inventory WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 300");
        $stmt->execute([$tenantId]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($row['data'], true);
            if (!$d || !empty($d['deleted'])) continue;
            $rawNo = trim($row['frontend_id'] ?? ($d['docNo'] ?? ($d['id'] ?? '')));
            $seq = extractUniversalDocSeq($rawNo, $letter, $prefix);
            if ($seq > $maxSeq) $maxSeq = $seq;
            if ($includeLast && $lastRec === null) {
                $lastRec = $d;
                $lastRec['_db_id'] = $row['id'];
            }
        }
    } catch (Exception $e) {}

    $nextSeq = $maxSeq + 1;
    $nextDocNo = $letter . '-' . $nextSeq;
    $res = [
        'prefix' => $prefix,
        'maxSeq' => $maxSeq,
        'nextDocNo' => $nextDocNo,
        'totalCount' => $totalCount
    ];
    if ($includeLast) $res['lastRecord'] = $lastRec;
    return $res;
}

/**
 * ─────────────────────────────────────────────────────────────
 * IMMEDIATE LEDGER & STOCK POSTING ENGINE IN MYSQL
 * يرحّل أرصدة (العميل / المورد / المخزون / آخر تكلفة شراء / الجرد / المناقلات / القيود اليدوية) فوراً في MySQL
 * مع حماية كاملة ضد التكرار (Idempotent Delta Reversal عند التعديل)
 * ─────────────────────────────────────────────────────────────
 */
function recordImmutableAccountingAudit($pdo, $tenantId, $docType, $actionType, $data, $oldData = null) {
    try {
        if (!$pdo) return;
        $docNo = (string)($data['invoiceNo'] ?? ($data['voucherNo'] ?? ($data['docNo'] ?? ($data['deliveryNo'] ?? ($data['id'] ?? 'UNKNOWN')))));
        $newAmt = (float)($data['grandTotal'] ?? ($data['total'] ?? ($data['amount'] ?? ($data['totalDebit'] ?? 0))));
        $oldAmt = is_array($oldData) ? (float)($oldData['grandTotal'] ?? ($oldData['total'] ?? ($oldData['amount'] ?? ($oldData['totalDebit'] ?? 0)))) : null;
        $docDate = (string)($data['date'] ?? date('Y-m-d'));
        $actor = (string)($data['updatedBy'] ?? ($data['createdBy'] ?? ($data['user'] ?? ($_SESSION['user']['username'] ?? 'system'))));
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $ts = round(microtime(true) * 1000);
        $fid = 'audit_' . $docType . '_' . preg_replace('/[^A-Za-z0-9_-]/', '', $docNo) . '_' . $ts;

        $auditPayload = [
            'id' => $fid,
            'timestamp' => $ts,
            'isoDate' => date('c'),
            'immutable' => true,
            'category' => 'ACCOUNTING_CORE',
            'actionType' => $actionType,
            'docType' => $docType,
            'docNo' => $docNo,
            'docDate' => $docDate,
            'oldAmount' => $oldAmt,
            'newAmount' => $newAmt,
            'deltaAmount' => ($oldAmt !== null) ? round($newAmt - $oldAmt, 2) : $newAmt,
            'actor' => $actor,
            'ip' => $ip,
            'integrityHash' => hash('sha256', $tenantId . '|' . $docType . '|' . $actionType . '|' . $docNo . '|' . $oldAmt . '|' . $newAmt . '|' . $ts)
        ];

        $auditPayload['id'] = $fid;
        $stAudit = $pdo->prepare("INSERT INTO audit_logs (tenant_id, data) VALUES (?, ?)");
        $stAudit->execute([(int)$tenantId, json_encode($auditPayload, JSON_UNESCAPED_UNICODE)]);
    } catch (Throwable $eAudit) {}
}

/** Unified multi-unit factor & base-quantity resolver across ALL sales, purchases, splits, receipts, deliveries, returns & transfers. */
function msResolveItemFactorAndBase(array $line, ?array $itemObj = null): array {
    $qty = (float)($line['receivedQty'] ?? $line['receiveQty'] ?? $line['qtyReceived'] ?? $line['deliveredQty'] ?? $line['qty'] ?? $line['quantity'] ?? 0);
    $factor = (float)($line['customFactor'] ?? $line['factor'] ?? $line['unitFactor'] ?? $line['conversionFactor'] ?? $line['equiv'] ?? 0);
    $rawUnit = trim((string)($line['selectedUnit'] ?? $line['unitName'] ?? $line['unit'] ?? ''));
    if (($factor <= 0 || abs($factor - 1.0) < 0.0001) && is_array($itemObj) && $rawUnit !== '') {
        $normU = static fn(string $s): string => str_replace(['أ', 'إ', 'آ', 'ة', 'ى', 'الطن'], ['ا', 'ا', 'ا', 'ه', 'ي', 'طن'], mb_strtolower(trim($s), 'UTF-8'));
        $uKey = $normU($rawUnit);
        $baseKey = $normU((string)($itemObj['baseUnit'] ?? $itemObj['unit'] ?? ''));
        if ($baseKey !== '' && $uKey === $baseKey) {
            $factor = 1.0;
        } else {
            $uList = array_merge(
                is_array($itemObj['unitsArray'] ?? null) ? $itemObj['unitsArray'] : [],
                is_array($itemObj['units'] ?? null) ? $itemObj['units'] : [],
                is_array($itemObj['unitConversions'] ?? null) ? $itemObj['unitConversions'] : []
            );
            foreach ($uList as $u) {
                if (!is_array($u)) continue;
                $cKey = $normU((string)($u['name'] ?? $u['unitName'] ?? $u['unit'] ?? ''));
                $uf = (float)($u['factor'] ?? $u['equiv'] ?? $u['conversionFactor'] ?? $u['ratio'] ?? 0);
                if ($cKey !== '' && $cKey === $uKey && $uf > 0) { $factor = $uf; break; }
            }
        }
    }
    if ($factor <= 1.0 && $rawUnit !== '') {
        if (mb_strpos($rawUnit, 'طن عددي', 0, 'UTF-8') !== false) $factor = 135.0;
        elseif ($rawUnit === 'طن' || mb_strpos($rawUnit, 'طن وزني', 0, 'UTF-8') !== false) {
            $nmCheck = (string)($line['name'] ?? $line['itemName'] ?? ($itemObj['name'] ?? ''));
            if (preg_match('/(سيخ|حديد|تسليح|steel|rebar)/iu', $nmCheck)) $factor = 140.0;
        } elseif (mb_strpos($rawUnit, 'شيلة', 0, 'UTF-8') !== false) $factor = 15.0;
    }
    if ($factor <= 0) $factor = 1.0;
    $rawCbq = isset($line['customBaseQty']) && is_numeric($line['customBaseQty']) ? (float)$line['customBaseQty'] : 0.0;
    $baseQty = ($rawCbq > 0 && $qty >= 0) ? round($rawCbq, 4) : round(abs($qty) * $factor, 4);
    return [$factor, $baseQty, $qty];
}

/** Preventive Automation: force instant stock_ledger rebuild right after any stock mutation so reports never show stale balances. */
function __msTouchStockLedger(PDO $pdo, int $tenantId): void {
    try {
        $pdo->prepare("UPDATE stock_ledger_meta SET src_sig = '' WHERE tenant_id = ?")->execute([$tenantId]);
        if (is_file(__DIR__ . '/stock_ledger_lib.php')) {
            require_once __DIR__ . '/stock_ledger_lib.php';
            if (function_exists('sl_rebuild')) sl_rebuild($pdo, $tenantId);
            if (function_exists('sl_sync_item_cards_from_ledger')) sl_sync_item_cards_from_ledger($pdo, $tenantId);
        }
    } catch (Throwable $e) {}
}

/** Preventive Governance: validate GRN/GDN quantities in base units against parent invoice & warehouse stock, and return server-authoritative completion status. */
function __msPreventiveLogisticsGate(PDO $pdo, int $tenantId, string $mode, string $parentNo, string $curDocNo, array $newDoc, array $whMap): array {
    $normKey = static fn(string $s): string => mb_strtolower(trim($s), 'UTF-8');
    $itemsByKey = [];
    try {
        $stItAll = $pdo->prepare("SELECT frontend_id, data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $stItAll->execute([$tenantId]);
        foreach ($stItAll->fetchAll(PDO::FETCH_ASSOC) as $rI) {
            $oI = json_decode((string)$rI['data'], true); if (!is_array($oI)) continue;
            $k1 = trim((string)($oI['id'] ?? $rI['frontend_id'] ?? ''));
            $k2 = $normKey((string)($oI['name'] ?? ''));
            if ($k1 !== '') $itemsByKey[$k1] = $oI;
            if ($k2 !== '') $itemsByKey['nm:' . $k2] = $oI;
        }
    } catch (Throwable $eI) {}
    $findItem = static function(array $ln) use ($itemsByKey, $normKey): array {
        $id = trim((string)($ln['itemId'] ?? $ln['id'] ?? ''));
        $nm = $normKey((string)($ln['name'] ?? $ln['itemName'] ?? ''));
        $obj = ($id !== '' && isset($itemsByKey[$id])) ? $itemsByKey[$id] : (($nm !== '' && isset($itemsByKey['nm:' . $nm])) ? $itemsByKey['nm:' . $nm] : null);
        $key = $obj ? trim((string)($obj['id'] ?? $id ?: $nm)) : ($id !== '' ? $id : $nm);
        $label = $obj ? trim((string)($obj['name'] ?? $id)) : trim((string)($ln['name'] ?? $ln['itemName'] ?? $id));
        return [$key, $label, $obj];
    };
    $newReqByKey = []; $newByWhItem = [];
    $defWh = trim((string)($newDoc['targetWarehouseId'] ?? $newDoc['warehouseId'] ?? $newDoc['warehouse'] ?? ''));
    foreach (($newDoc['items'] ?? []) as $ln) {
        if (!is_array($ln)) continue;
        $rawWh = trim((string)($ln['targetWarehouseId'] ?? $ln['warehouseId'] ?? $ln['warehouse'] ?? ''));
        if ($mode === 'grn' && ($rawWh === 'PENDING_RECEIPT' || strpos($rawWh, 'قيد الاستلام') !== false)) continue;
        $rawQ = (float)($ln['receivedQty'] ?? $ln['receiveQty'] ?? $ln['qtyReceived'] ?? $ln['deliveredQty'] ?? $ln['qty'] ?? $ln['quantity'] ?? 0);
        if ($rawQ < 0) continue;
        [$k, $lbl, $obj] = $findItem($ln);
        if ($k === '') continue;
        [$fNew, $bQty] = msResolveItemFactorAndBase($ln, $obj);
        if ($bQty <= 0) continue;
        if (!isset($newReqByKey[$k])) $newReqByKey[$k] = ['base' => 0.0, 'label' => $lbl, 'obj' => $obj, 'factor' => $fNew, 'unit' => trim((string)($ln['selectedUnit'] ?? $ln['unitName'] ?? $ln['unit'] ?? ''))];
        $newReqByKey[$k]['base'] += $bQty;
        if ($fNew > ($newReqByKey[$k]['factor'] ?? 1.0)) $newReqByKey[$k]['factor'] = $fNew;
        $wId = $whMap[$rawWh ?: $defWh] ?? ($rawWh ?: $defWh ?: 'wh-001');
        $wk = $k . '@@' . $wId;
        if (!isset($newByWhItem[$wk])) $newByWhItem[$wk] = ['base' => 0.0, 'label' => $lbl, 'wh' => $wId, 'obj' => $obj];
        $newByWhItem[$wk]['base'] += $bQty;
    }

    // Rule 1: Preventive Zero-Negative-Stock Gate on Outbound Delivery (GDN)
    if ($mode === 'gdn' && empty($newDoc['allowNegativeStock'])) {
        $allowNegGlobal = false;
        try {
            $stNs = $pdo->prepare("SELECT setting_value FROM global_settings WHERE tenant_id = ? AND setting_key IN ('allowNegativeStock','allow_negative_stock') LIMIT 1");
            $stNs->execute([$tenantId]);
            $vNs = strtolower(trim((string)($stNs->fetchColumn() ?: '')));
            if (in_array($vNs, ['1', 'true', 'yes'], true)) $allowNegGlobal = true;
        } catch (Throwable $eNs) {}
        if (!$allowNegGlobal) {
            // Credit back old delivery quantities if editing an existing GDN
            $editCreditByWhItem = [];
            if ($curDocNo !== '') {
                try {
                    $stOldD = $pdo->prepare("SELECT data FROM delivery_notes WHERE tenant_id = ? AND frontend_id = ? LIMIT 1");
                    $stOldD->execute([$tenantId, $curDocNo]);
                    if ($oDj = $stOldD->fetchColumn()) {
                        $oDo = json_decode((string)$oDj, true);
                        $oDefW = trim((string)($oDo['warehouseId'] ?? $oDo['warehouse'] ?? ''));
                        foreach (($oDo['items'] ?? []) as $ol) {
                            if (!is_array($ol)) continue;
                            [$ok, , $oObj] = $findItem($ol); if ($ok === '') continue;
                            [, $obq] = msResolveItemFactorAndBase($ol, $oObj);
                            $ow = trim((string)($ol['warehouseId'] ?? $ol['warehouse'] ?? $oDefW));
                            $owId = $whMap[$ow] ?? ($ow ?: 'wh-001');
                            $editCreditByWhItem[$ok . '@@' . $owId] = ($editCreditByWhItem[$ok . '@@' . $owId] ?? 0.0) + $obq;
                        }
                    }
                } catch (Throwable $eOd) {}
            }
            foreach ($newByWhItem as $wk => $req) {
                $obj = $req['obj']; if (!is_array($obj)) continue;
                $wId = $req['wh'];
                $avail = (isset($obj['stock']) && is_array($obj['stock']) && array_keys($obj['stock']) !== range(0, count($obj['stock']) - 1))
                    ? (float)($obj['stock'][$wId] ?? 0) : (float)($obj['currentStock'] ?? $obj['quantity'] ?? $obj['stock'] ?? 0);
                $avail += (float)($editCreditByWhItem[$wk] ?? 0.0);
                if (($avail - $req['base']) < -0.01) {
                    return ['ok' => false, 'code' => 409, 'kind' => 'negative_stock_blocked', 'error' => "مرفوض (حوكمة وقائية — منع الرصيد السالب): رصيد ({$req['label']}) المتاح في المخزن ({$avail}) أقل من الكمية المطلوبة للتسليم ({$req['base']}) بالوحدة الأساسية!"];
                }
            }
        }
    }

    // Rule 2: Preventive Over-Receipt / Over-Delivery Gate + Authoritative Completion Computation
    $isFullyDone = null;
    if ($parentNo !== '') {
        $parentTbl = ($mode === 'grn') ? 'purchase_invoices' : 'sales_invoices';
        try {
            $extraWhere = ($mode === 'grn') ? "AND (JSON_EXTRACT(data, '$.isGRN') IS NULL OR JSON_EXTRACT(data, '$.isGRN') = false)" : "";
            $stPar = $pdo->prepare("SELECT data FROM `$parentTbl` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (invoice_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ?) $extraWhere LIMIT 1");
            $stPar->execute([$tenantId, $parentNo, $parentNo]);
            if ($pJson = $stPar->fetchColumn()) {
                $pObj = json_decode((string)$pJson, true) ?: [];
                $ordByKey = [];
                foreach (($pObj['items'] ?? $pObj['lines'] ?? []) as $pl) {
                    if (!is_array($pl)) continue;
                    [$pk, $plbl, $pIt] = $findItem($pl); if ($pk === '') continue;
                    [$pf, $obq, $pRawQ] = msResolveItemFactorAndBase($pl, $pIt);
                    // Legacy invoice alignment: if parent invoice was saved with factor=1 in same unit while receipt uses resolved factor>1, align parent base qty so valid steel/unit receipts are never falsely blocked
                    if ($pf <= 1.0 && isset($newReqByKey[$pk]) && ($newReqByKey[$pk]['factor'] ?? 1.0) > 1.0) {
                        $pUnit = trim((string)($pl['selectedUnit'] ?? $pl['unitName'] ?? $pl['unit'] ?? ''));
                        $rUnit = (string)($newReqByKey[$pk]['unit'] ?? '');
                        if ($pUnit !== '' && ($pUnit === $rUnit || mb_strpos($pUnit, 'طن', 0, 'UTF-8') !== false || mb_strpos($pUnit, 'شيلة', 0, 'UTF-8') !== false)) {
                            $obq = round(abs($pRawQ) * (float)$newReqByKey[$pk]['factor'], 4);
                        }
                    }
                    if (!isset($ordByKey[$pk])) $ordByKey[$pk] = ['base' => 0.0, 'label' => $plbl];
                    $ordByKey[$pk]['base'] += $obq;
                }
                if ($ordByKey) {
                    $prevByKey = [];
                    if ($mode === 'grn') {
                        $stPrev = $pdo->prepare("SELECT frontend_id, invoice_no, data FROM purchase_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND JSON_EXTRACT(data, '$.isGRN') = true AND (JSON_UNQUOTE(JSON_EXTRACT(data, '$.originalInvoiceId')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.parentInvoiceNo')) = ?)");
                        $stPrev->execute([$tenantId, $parentNo, $parentNo]);
                    } else {
                        $stPrev = $pdo->prepare("SELECT frontend_id, frontend_id AS invoice_no, data FROM delivery_notes WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.relatedInvoice')) = ?)");
                        $stPrev->execute([$tenantId, $parentNo, $parentNo]);
                    }
                    $curIds = array_values(array_unique(array_filter([
                        trim($curDocNo),
                        trim((string)($newDoc['id'] ?? '')),
                        trim((string)($newDoc['invoiceNo'] ?? '')),
                        trim((string)($newDoc['grnNo'] ?? '')),
                        trim((string)($newDoc['deliveryNo'] ?? ''))
                    ])));
                    foreach ($stPrev->fetchAll(PDO::FETCH_ASSOC) as $prRow) {
                        $prD = json_decode((string)$prRow['data'], true); if (!is_array($prD)) continue;
                        $rowIds = array_filter([
                            trim((string)($prRow['invoice_no'] ?? '')),
                            trim((string)($prRow['frontend_id'] ?? '')),
                            trim((string)($prD['id'] ?? '')),
                            trim((string)($prD['invoiceNo'] ?? '')),
                            trim((string)($prD['grnNo'] ?? '')),
                            trim((string)($prD['deliveryNo'] ?? ''))
                        ]);
                        if ($curIds && array_intersect($curIds, $rowIds)) continue;
                        $prSt = strtolower(trim((string)($prD['status'] ?? $prD['receiveStatus'] ?? '')));
                        if (in_array($prSt, ['pending', 'pending_receipt', 'unreceived', 'draft', 'cancelled', 'canceled', 'void', 'voided'], true)) continue;
                        $docWh = trim((string)($prD['targetWarehouseId'] ?? $prD['warehouseId'] ?? $prD['warehouse'] ?? ''));
                        if ($mode === 'grn' && ($docWh === 'PENDING_RECEIPT' || strpos($docWh, 'قيد الاستلام') !== false)) continue;
                        foreach (($prD['items'] ?? $prD['lines'] ?? []) as $pl2) {
                            if (!is_array($pl2)) continue;
                            $rw2 = trim((string)($pl2['warehouseId'] ?? ''));
                            if ($mode === 'grn' && $rw2 === 'PENDING_RECEIPT') continue;
                            $rq2 = (float)($pl2['receivedQty'] ?? $pl2['receiveQty'] ?? $pl2['qtyReceived'] ?? $pl2['deliveredQty'] ?? $pl2['qty'] ?? $pl2['quantity'] ?? 0);
                            if ($rq2 < 0) continue;
                            [$pk2, , $pIt2] = $findItem($pl2); if ($pk2 === '') continue;
                            [, $pbq] = msResolveItemFactorAndBase($pl2, $pIt2);
                            $prevByKey[$pk2] = ($prevByKey[$pk2] ?? 0.0) + $pbq;
                        }
                    }
                    $allowOver = ($mode === 'grn') ? !empty($newDoc['overReceiptAuthorized']) : !empty($newDoc['overDeliveryAuthorized']);
                    if (!$allowOver) {
                        foreach ($newReqByKey as $rk => $rqInfo) {
                            if (!isset($ordByKey[$rk])) continue;
                            $totBase = round(($prevByKey[$rk] ?? 0.0) + $rqInfo['base'], 4);
                            $ordBase = round($ordByKey[$rk]['base'], 4);
                            if ($totBase > ($ordBase + 0.05)) {
                                $opLbl = ($mode === 'grn') ? 'الاستلام' : 'التسليم';
                                return ['ok' => false, 'code' => 409, 'kind' => 'over_quantity_blocked', 'error' => "مرفوض (حوكمة وقائية — منع تجاوز {$opLbl}): إجمالي {$opLbl} للصنف ({$rqInfo['label']}) يبلغ ({$totBase}) ويتجاوز كمية الفاتورة الأصلية ({$ordBase}) بالوحدة الأساسية!"];
                            }
                        }
                    }
                    $isFullyDone = true;
                    foreach ($ordByKey as $okKey => $ordInfo) {
                        $doneBase = ($prevByKey[$okKey] ?? 0.0) + ($newReqByKey[$okKey]['base'] ?? 0.0);
                        if ($doneBase < ($ordInfo['base'] - 0.05)) { $isFullyDone = false; break; }
                    }
                }
            }
        } catch (Throwable $ePar) {}
    }
    return ['ok' => true, 'is_fully_done' => $isFullyDone];
}

function applyInvoiceEffectsInDB($pdo, $tenantId, $docType, &$data, $oldData = null) {
    try {
        // 0. توثيق رقابي محاسبي غير قابل للمسح (Immutable Audit Trail) لكل عملية إنشاء أو تعديل أو حذف مالي
        $isDeleteOp = !empty($data['deleted']) || !empty($data['isDeleted']);
        $auditAction = $isDeleteOp ? 'DELETE' : (is_array($oldData) ? 'UPDATE' : 'CREATE');
        recordImmutableAccountingAudit($pdo, $tenantId, $docType, $auditAction, $data, $oldData);

        // 1. إذا كان هذا تعديلاً لفاتورة سابقة سبق ترحيل أثرها، نعكس الأثر القديم أولاً بدقة
        if (is_array($oldData) && !empty($oldData['_ledgerPosted']) && is_array($oldData['_ledgerPosted'])) {
            $prev = $oldData['_ledgerPosted'];
            if (!empty($prev['partnerTable']) && !empty($prev['partnerRowId']) && !empty($prev['partnerDelta'])) {
                $pTbl = in_array($prev['partnerTable'], ['suppliers', 'customers', 'safes', 'banks', 'accounts'], true) ? $prev['partnerTable'] : 'customers';
                $stRevP = $pdo->prepare("SELECT id, data FROM `$pTbl` WHERE id = ? AND tenant_id = ? LIMIT 1");
                $stRevP->execute([(int)$prev['partnerRowId'], $tenantId]);
                $rRevP = $stRevP->fetch(PDO::FETCH_ASSOC);
                if ($rRevP) {
                    $pObj = json_decode($rRevP['data'], true) ?: [];
                    $curBal = (float)($pObj['currentBalance'] ?? ($pObj['balance'] ?? ($pObj['openingBalance'] ?? 0)));
                    $pObj['currentBalance'] = round($curBal - (float)$prev['partnerDelta'], 2);
                    if (isset($pObj['balance'])) $pObj['balance'] = $pObj['currentBalance'];
                    $upRevP = $pdo->prepare("UPDATE `$pTbl` SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                    $upRevP->execute([json_encode($pObj, JSON_UNESCAPED_UNICODE), $rRevP['id'], $tenantId]);
                }
            }
            if (!empty($prev['stockDeltas']) && is_array($prev['stockDeltas'])) {
                foreach ($prev['stockDeltas'] as $sd) {
                    $itRowId = (int)($sd['itemRowId'] ?? 0);
                    $deltaVal = (float)($sd['delta'] ?? 0);
                    $whName = trim((string)($sd['warehouse'] ?? 'المستودع الرئيسي'));
                    if ($itRowId > 0 && $deltaVal != 0) {
                        $stRevIt = $pdo->prepare("SELECT id, data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
                        $stRevIt->execute([$itRowId, $tenantId]);
                        $rRevIt = $stRevIt->fetch(PDO::FETCH_ASSOC);
                        if ($rRevIt) {
                            $itObj = json_decode($rRevIt['data'], true) ?: [];
                            if (isset($itObj['stock']) && is_array($itObj['stock'])) {
                                $isAssoc = count($itObj['stock']) > 0 && (array_keys($itObj['stock']) !== range(0, count($itObj['stock']) - 1));
                                if ($isAssoc) {
                                    $itObj['stock'][$whName] = round((float)($itObj['stock'][$whName] ?? 0) - $deltaVal, 4);
                                    $realTot = 0.0;
                                    foreach ($itObj['stock'] as $sk => $sv) if ($sk !== 'PENDING_RECEIPT' && is_numeric($sv)) $realTot += (float)$sv;
                                    $itObj['currentStock'] = round($realTot, 4);
                                    $itObj['quantity'] = $itObj['currentStock'];
                                } elseif (isset($itObj['stock'][0]['qty'])) {
                                    $itObj['stock'][0]['qty'] = round((float)$itObj['stock'][0]['qty'] - $deltaVal, 4);
                                    $itObj['currentStock'] = $itObj['stock'][0]['qty'];
                                    $itObj['quantity'] = $itObj['currentStock'];
                                }
                            } else {
                                $itObj['stock'] = round((float)($itObj['stock'] ?? ($itObj['quantity'] ?? 0)) - $deltaVal, 4);
                                $itObj['currentStock'] = $itObj['stock'];
                                $itObj['quantity'] = $itObj['stock'];
                            }
                            $upRevIt = $pdo->prepare("UPDATE items SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                            $upRevIt->execute([json_encode($itObj, JSON_UNESCAPED_UNICODE), $rRevIt['id'], $tenantId]);
                        }
                    }
                }
            }
            if (!empty($prev['financeDeltas']) && is_array($prev['financeDeltas'])) {
                foreach ($prev['financeDeltas'] as $fd) {
                    $fTbl = in_array($fd['table'] ?? '', ['suppliers', 'customers', 'safes', 'banks', 'accounts'], true) ? $fd['table'] : '';
                    $fRowId = (int)($fd['rowId'] ?? 0);
                    $fDelta = (float)($fd['delta'] ?? 0);
                    if ($fTbl !== '' && $fRowId > 0 && abs($fDelta) > 0.0001) {
                        $stRevF = $pdo->prepare("SELECT id, data FROM `$fTbl` WHERE id = ? AND tenant_id = ? LIMIT 1");
                        $stRevF->execute([$fRowId, $tenantId]);
                        if ($rRevF = $stRevF->fetch(PDO::FETCH_ASSOC)) {
                            $fObj = json_decode($rRevF['data'], true) ?: [];
                            $curB = (float)($fObj['currentBalance'] ?? ($fObj['balance'] ?? ($fObj['openingBalance'] ?? 0)));
                            $fObj['currentBalance'] = round($curB - $fDelta, 2);
                            if (isset($fObj['balance'])) $fObj['balance'] = $fObj['currentBalance'];
                            $pdo->prepare("UPDATE `$fTbl` SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([json_encode($fObj, JSON_UNESCAPED_UNICODE), $rRevF['id'], $tenantId]);
                        }
                    }
                }
            }
        }

        // إذا تم حذف الفاتورة أو تقسيمها (أرشفة الأصل بعد التقسيم)، نكتفي بعكس أثرها القديم ولا نرحل أثراً جديداً لها منعاً لازدواجية المديونية والمخزون
        if (!empty($data['deleted']) || !empty($data['isDeleted']) || !empty($data['wasSplit'])) {
            $data['_ledgerPosted'] = [
                'postedAt' => date('Y-m-d H:i:s'),
                'docType' => $docType,
                'reversed' => true,
                'reason' => !empty($data['wasSplit']) ? 'split_archived' : 'deleted',
                'partnerTable' => null,
                'partnerRowId' => null,
                'partnerDelta' => 0,
                'stockDeltas' => []
            ];
            return;
        }

        $postedMeta = [
            'postedAt' => date('Y-m-d H:i:s'),
            'docType' => $docType,
            'partnerTable' => null,
            'partnerRowId' => null,
            'partnerDelta' => 0,
            'stockDeltas' => []
        ];

        // 2. تحديث رصيد العميل أو المورد في جدول customers / suppliers
        if (in_array($docType, ['sales', 'sales_split', 'purchase', 'purchase_split'], true)) {
            $invStatusLow = strtolower(trim((string)($data['status'] ?? '')));
            $invSaleTypeLow = strtolower(trim((string)($data['saleType'] ?? '')));
            if (!empty($data['isCancelled']) || !empty($data['wasSplit']) || !empty($data['isGDN']) || !empty($data['isGRN']) || in_array($invStatusLow, ['draft', 'preliminary', 'proforma', 'cancelled'], true) || $invSaleTypeLow === 'preliminary') {
                return $postedMeta;
            }
            $isSales = ($docType === 'sales' || $docType === 'sales_split');
            $invCurr = strtoupper(trim((string)($data['currency'] ?? 'SDG')));
            $invRate = (float)($data['exchangeRate'] ?? ($data['rate'] ?? 1));
            $fxMult = ($invCurr !== 'SDG' && $invRate > 1) ? $invRate : 1.0;
            $partnerTable = $isSales ? 'customers' : 'suppliers';
            $partnerName = trim((string)($isSales
                ? ($data['customerName'] ?? ($data['customer_name'] ?? ''))
                : ($data['supplierName'] ?? ($data['supplier_name'] ?? ''))
            ));
            $partnerId = trim((string)($isSales
                ? ($data['customerId'] ?? ($data['customer'] ?? ''))
                : ($data['supplierId'] ?? ($data['supplier'] ?? ''))
            ));

            $totalVal = (float)($data['grandTotal'] ?? ($data['total'] ?? ($data['subTotal'] ?? 0)));
            $paidVal = (float)($data['paidAmount'] ?? ($data['downPayment'] ?? 0));
            $payMethod = strtolower(trim((string)($data['paymentMethod'] ?? 'cash')));
            $isSplitDoc = ($docType === 'sales_split' || $docType === 'purchase_split' || !empty($data['isSplit']));

            $partnerDelta = 0.0;
            if ($isSplitDoc) {
                $partnerDelta = isset($data['remainingBalance']) ? (float)$data['remainingBalance'] : max(0.0, $totalVal - $paidVal);
            } elseif (in_array($payMethod, ['credit', 'آجل', 'اجل', 'deferred'], true)) {
                $partnerDelta = max(0.0, $totalVal - $paidVal);
            } elseif (isset($data['remainingBalance']) && (float)$data['remainingBalance'] > 0) {
                $partnerDelta = (float)$data['remainingBalance'];
            }
            $partnerDelta = round($partnerDelta * $fxMult, 2);

            $isGenericCashPartner = in_array($partnerName, ['عميل نقدي', 'عميل نقدي عام', 'مورد نقدي', 'مورد نقدي عام'], true);
            if ($partnerDelta != 0 && (!$isGenericCashPartner || $partnerId !== '')) {
                $partnerWhere = ($partnerTable === 'customers')
                    ? "(frontend_id = ? OR customer_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?)"
                    : "(frontend_id = ? OR supplier_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?)";
                $stmtP = $pdo->prepare("SELECT id, data FROM `$partnerTable` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND $partnerWhere LIMIT 1 FOR UPDATE");
                $stmtP->execute([$tenantId, $partnerId ?: $partnerName, $partnerId ?: $partnerName, $partnerName]);
                $rowP = $stmtP->fetch(PDO::FETCH_ASSOC);
                $effectiveTbl = $partnerTable;
                $effectiveDelta = $partnerDelta;
                if (!$rowP) {
                    // Fallback for Dual Partner (`عميل مزدوج`) stored in opposite table (`customers` <-> `suppliers`)
                    $altTbl = ($partnerTable === 'customers') ? 'suppliers' : 'customers';
                    $altWhere = ($altTbl === 'customers')
                        ? "(frontend_id = ? OR customer_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?)"
                        : "(frontend_id = ? OR supplier_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?)";
                    $stmtAlt = $pdo->prepare("SELECT id, data FROM `$altTbl` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND $altWhere LIMIT 1 FOR UPDATE");
                    $stmtAlt->execute([$tenantId, $partnerId ?: $partnerName, $partnerId ?: $partnerName, $partnerName]);
                    $candAlt = $stmtAlt->fetch(PDO::FETCH_ASSOC);
                    if ($candAlt) {
                        $candData = json_decode($candAlt['data'], true) ?: [];
                        if (!empty($candData['isDualPartner'])) {
                            $rowP = $candAlt;
                            $effectiveTbl = $altTbl;
                            $effectiveDelta = -$partnerDelta;
                        }
                    }
                }
                if ($rowP) {
                    $pData = json_decode($rowP['data'], true) ?: [];
                    $curBal = (float)($pData['currentBalance'] ?? ($pData['openingBalance'] ?? 0));
                    $pData['currentBalance'] = round($curBal + $effectiveDelta, 2);
                    if (isset($pData['balance'])) $pData['balance'] = $pData['currentBalance'];
                    $upP = $pdo->prepare("UPDATE `$effectiveTbl` SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                    $upP->execute([json_encode($pData, JSON_UNESCAPED_UNICODE), $rowP['id'], $tenantId]);
                    $postedMeta['partnerTable'] = $effectiveTbl;
                    $postedMeta['partnerRowId'] = (int)$rowP['id'];
                    $postedMeta['partnerDelta'] = $effectiveDelta;
                }
            }

            // 2B. تحديث رصيد الخزينة أو البنك عند وجود دفعة نقدية/بنكية مباشرة على الفاتورة (بدون سند مالي منفصل)
            $hasLinkedVoucher = !empty($data['linkedFinancialVoucherNo']) || !empty($data['linkedVoucherNo']);
            if (!$hasLinkedVoucher) {
                $paidNowSdg = round(max(0.0, ($paidVal > 0 ? $paidVal : (in_array($payMethod, ['cash', 'نقدي', 'كاش', 'bank', 'transfer', 'بنك', 'تحويل'], true) ? $totalVal : 0.0))) * $fxMult, 2);
                $cashSdg = isset($data['cashAmount']) ? round((float)$data['cashAmount'] * $fxMult, 2) : 0.0;
                $bankSdg = isset($data['bankAmount']) ? round((float)$data['bankAmount'] * $fxMult, 2) : 0.0;
                $treasSign = $isSales ? 1.0 : -1.0;
                $postTreas = function(string $tbl, string $refKey, float $amtSdg) use ($pdo, $tenantId, $treasSign, &$postedMeta) {
                    if ($amtSdg <= 0.009) return;
                    try {
                        if ($refKey !== '') {
                            $stT = $pdo->prepare("SELECT id, data FROM `$tbl` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?) LIMIT 1 FOR UPDATE");
                            $stT->execute([$tenantId, $refKey, $refKey, $refKey]);
                        } else {
                            $stT = $pdo->prepare("SELECT id, data FROM `$tbl` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id ASC LIMIT 1 FOR UPDATE");
                            $stT->execute([$tenantId]);
                        }
                        if ($rT = $stT->fetch(PDO::FETCH_ASSOC)) {
                            $tObj = json_decode((string)$rT['data'], true) ?: [];
                            $curT = (float)($tObj['currentBalance'] ?? $tObj['balance'] ?? $tObj['openingBalance'] ?? 0);
                            $tDelta = round($treasSign * $amtSdg, 2);
                            $tObj['currentBalance'] = round($curT + $tDelta, 2);
                            if (isset($tObj['balance'])) $tObj['balance'] = $tObj['currentBalance'];
                            $pdo->prepare("UPDATE `$tbl` SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([json_encode($tObj, JSON_UNESCAPED_UNICODE), $rT['id'], $tenantId]);
                            if (!isset($postedMeta['financeDeltas'])) $postedMeta['financeDeltas'] = [];
                            $postedMeta['financeDeltas'][] = ['table' => $tbl, 'rowId' => (int)$rT['id'], 'delta' => $tDelta];
                        }
                    } catch (Throwable $eT) {}
                };
                if ($cashSdg > 0 || $bankSdg > 0) {
                    if ($cashSdg > 0) $postTreas('safes', trim((string)($data['safeId'] ?? $data['safeName'] ?? $data['safe'] ?? '')), $cashSdg);
                    if ($bankSdg > 0) $postTreas('banks', trim((string)($data['bankId'] ?? $data['bankName'] ?? $data['bank'] ?? '')), $bankSdg);
                } elseif ($paidNowSdg > 0) {
                    $isBankPay = in_array($payMethod, ['bank', 'transfer', 'mobile', 'بنك', 'تحويل'], true) || !empty($data['bankId']) || !empty($data['bankName']);
                    $postTreas($isBankPay ? 'banks' : 'safes', trim((string)($isBankPay ? ($data['bankId'] ?? $data['bankName'] ?? '') : ($data['safeId'] ?? $data['safeName'] ?? ''))), $paidNowSdg);
                }
            }

            // 3. تحديث كمية المخزون وآخر سعر شراء في جدول items (بمعرّف المخزن والوحدة الأساسية بدون ازدواجية)
            $whNameToId = [];
            try {
                $stW = $pdo->prepare("SELECT data FROM warehouses WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stW->execute([$tenantId]);
                foreach ($stW->fetchAll(PDO::FETCH_COLUMN) as $wj) {
                    $wd = json_decode($wj, true);
                    if (is_array($wd) && !empty($wd['id'])) {
                        $whNameToId[trim((string)($wd['name'] ?? ''))] = (string)$wd['id'];
                        $whNameToId[(string)$wd['id']] = (string)$wd['id'];
                    }
                }
            } catch (Throwable $e) {}
            $resolveWhId = function ($rawWh) use ($whNameToId) {
                $w = trim((string)$rawWh);
                if ($w === '' || $w === 'PENDING_RECEIPT' || strpos($w, 'قيد الاستلام') !== false) return $w === '' ? '' : 'PENDING_RECEIPT';
                return $whNameToId[$w] ?? $w;
            };
            $invDeliveryStatus = strtolower(trim((string)($data['deliveryStatus'] ?? '')));
            $hasExistingGdn = false;
            if ($isSales && !empty($data['invoiceNo'])) {
                try {
                    $stChkD = $pdo->prepare("SELECT id FROM delivery_notes WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.relatedInvoice')) = ?) LIMIT 1");
                    $stChkD->execute([$tenantId, (string)$data['invoiceNo'], (string)$data['invoiceNo']]);
                    $hasExistingGdn = (bool)$stChkD->fetchColumn();
                } catch (Throwable $eCd) {}
            }
            $skipSalesActual = $isSales && ($hasExistingGdn || (empty($data['isDelivered']) && !in_array($invDeliveryStatus, ['delivered', 'delivered_pending_admin', 'admin_closed'], true)));
            $invRecStatus = strtolower(trim((string)($data['receiptStatus'] ?? '')));
            $isPurPendingRec = !$isSales && (in_array($invRecStatus, ['pending_receipt', 'pending', 'partially_received', 'partial_received'], true) || (!empty($data['isSplit']) && empty($data['isReceived']) && $invRecStatus !== 'received'));
            $defaultWhId = $resolveWhId($data['warehouseId'] ?? ($data['deliveredWarehouse'] ?? ($data['warehouse'] ?? ($data['warehouseName'] ?? ''))));
            $lines = (isset($data['items']) && is_array($data['items'])) ? $data['items'] : [];
            foreach ($lines as $line) {
                if (!is_array($line)) continue;
                $itName = trim((string)($line['name'] ?? ($line['itemName'] ?? '')));
                $itId = trim((string)($line['itemId'] ?? ($line['id'] ?? '')));
                $qty = (float)($line['qty'] ?? ($line['quantity'] ?? 0));
                $lineWhId = $isPurPendingRec ? 'PENDING_RECEIPT' : $resolveWhId($line['warehouseId'] ?? ($line['warehouse'] ?? $defaultWhId));
                $linePrice = (float)($line['price'] ?? 0);

                if ($qty <= 0 || ($itName === '' && $itId === '')) continue;

                $stmtIt = $pdo->prepare("SELECT id, data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?) LIMIT 1 FOR UPDATE");
                $stmtIt->execute([$tenantId, $itId ?: $itName, $itId ?: $itName, $itName]);
                $rowIt = $stmtIt->fetch(PDO::FETCH_ASSOC);
                if ($rowIt) {
                    $itData = json_decode($rowIt['data'], true) ?: [];
                    [$factor, $baseQtyAbs] = msResolveItemFactorAndBase($line, $itData);
                    $baseQtyDelta = ($isSales ? -1.0 : 1.0) * $baseQtyAbs;
                    $shouldPostStock = !$skipSalesActual && ($lineWhId !== '');
                    if ($shouldPostStock) {
                        if (!isset($itData['stock']) || !is_array($itData['stock'])) $itData['stock'] = [];
                        $itData['stock'][$lineWhId] = round((float)($itData['stock'][$lineWhId] ?? 0) + $baseQtyDelta, 4);
                        $realTot = 0.0;
                        foreach ($itData['stock'] as $sk => $sv) if ($sk !== 'PENDING_RECEIPT' && is_numeric($sv)) $realTot += (float)$sv;
                        $itData['currentStock'] = round($realTot, 4);
                        $itData['quantity'] = $itData['currentStock'];
                    }

                    // في حالة المشتريات: حفظ آخر سعر شراء وتكلفة الوحدة الأساسية بدقة (محولة للجنيه)
                    if (!$isSales && $linePrice > 0) {
                        $unitCostBase = $factor > 0 ? round(($linePrice * $fxMult) / $factor, 4) : round($linePrice * $fxMult, 4);
                        $itData['lastPurchaseCost'] = $unitCostBase;
                        $itData['lastPurchaseUnit'] = trim((string)($line['selectedUnit'] ?? ($line['unit'] ?? '')));
                        $itData['lastPurchaseSupplier'] = $partnerName;
                        $itData['lastPurchaseDate'] = $data['date'] ?? date('Y-m-d');
                        if (empty($itData['costPrice']) || $unitCostBase > 0) {
                            $itData['costPrice'] = $unitCostBase;
                        }
                    }

                    $upIt = $pdo->prepare("UPDATE items SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                    $upIt->execute([json_encode($itData, JSON_UNESCAPED_UNICODE), $rowIt['id'], $tenantId]);

                    if ($shouldPostStock) {
                        $postedMeta['stockDeltas'][] = [
                            'itemRowId' => (int)$rowIt['id'],
                            'warehouse' => $lineWhId,
                            'delta' => $baseQtyDelta
                        ];
                    }
                }
            }
        } elseif ($docType === 'finance') {
            // السندات المالية المحفوظة عبر save_voucher أو أوفلاين (سندات فردية أو مجمعة)
            $vAmount = (float)($data['amountLocal'] ?? ($data['sdg'] ?? ($data['amount'] ?? ($data['totalAmount'] ?? ($data['total'] ?? 0)))));
            $vType = strtolower(trim((string)($data['type'] ?? ($data['voucherType'] ?? 'payment'))));
            $fromAcc = trim((string)($data['fromAccountName'] ?? ($data['from'] ?? ($data['fromAccount'] ?? ''))));
            $toAcc = trim((string)($data['toAccountName'] ?? ($data['to'] ?? ($data['toAccount'] ?? ($data['beneficiaryName'] ?? ($data['accountName'] ?? ($data['customerName'] ?? ($data['supplierName'] ?? ''))))))));

            $adjustPartyOrTreasury = function($accIdentifier, $signedEffectForDebitNormal, $signedEffectForSupplier) use ($pdo, $tenantId, &$postedMeta) {
                if ($accIdentifier === '' || $accIdentifier === 'حسابات فرعية متعددة') return;
                $cleanId = preg_replace('/^(cust|supp|bank|safe|exp)-/', '', $accIdentifier);
                $tables = ['safes', 'banks', 'customers', 'suppliers', 'accounts'];
                foreach ($tables as $tbl) {
                    $where = ($tbl === 'customers')
                        ? "(frontend_id = ? OR customer_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?)"
                        : (($tbl === 'suppliers')
                            ? "(frontend_id = ? OR supplier_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?)"
                            : "(frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?)");
                    try {
                        $st = $pdo->prepare("SELECT id, data FROM `$tbl` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND $where LIMIT 1 FOR UPDATE");
                        $st->execute([$tenantId, $cleanId, $cleanId, $accIdentifier]);
                        $row = $st->fetch(PDO::FETCH_ASSOC);
                        if ($row) {
                            $obj = json_decode($row['data'], true) ?: [];
                            $cur = (float)($obj['currentBalance'] ?? ($obj['balance'] ?? ($obj['openingBalance'] ?? 0)));
                            $delta = ($tbl === 'suppliers') ? $signedEffectForSupplier : $signedEffectForDebitNormal;
                            $newBal = round($cur + $delta, 2);
                            $obj['currentBalance'] = $newBal;
                            if (isset($obj['balance'])) $obj['balance'] = $newBal;
                            $up = $pdo->prepare("UPDATE `$tbl` SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                            $up->execute([json_encode($obj, JSON_UNESCAPED_UNICODE), $row['id'], $tenantId]);
                            if (!isset($postedMeta['financeDeltas'])) $postedMeta['financeDeltas'] = [];
                            $postedMeta['financeDeltas'][] = ['table' => $tbl, 'rowId' => (int)$row['id'], 'delta' => $delta];
                            return;
                        }
                    } catch (Throwable $e) {}
                }
            };

            if (!empty($data['isGrouped']) && !empty($data['items']) && is_array($data['items'])) {
                $isPay = ($vType === 'payment' || strpos($vType, 'صرف') !== false);
                $mainAcc = trim((string)($data['mainAccount'] ?? ($isPay ? $fromAcc : $toAcc)));
                if ($vAmount > 0 && $mainAcc !== '') {
                    // في الصرف: الحساب الرئيسي (خزنة/بنك) ينقص (-)، وفي القبض يزيد (+)
                    $mainEffect = $isPay ? -$vAmount : $vAmount;
                    $adjustPartyOrTreasury($mainAcc, $mainEffect, -$mainEffect);
                }
                foreach ($data['items'] as $subItem) {
                    if (!is_array($subItem)) continue;
                    $subAcc = trim((string)($subItem['accountName'] ?? ($subItem['account'] ?? '')));
                    $subAmt = (float)($subItem['amount'] ?? 0);
                    if ($subAmt > 0 && $subAcc !== '') {
                        if ($isPay) {
                            // صرف لمورد يخفض التزام المورد (-)، ولعميل/مصروف يزيد رصيده المدين (+)
                            $adjustPartyOrTreasury($subAcc, $subAmt, -$subAmt);
                        } else {
                            // قبض من عميل يخفض مديونية العميل (-)، ومن مورد يزيد التزام المورد (+)
                            $adjustPartyOrTreasury($subAcc, -$subAmt, $subAmt);
                        }
                    }
                }
            } elseif ($vAmount > 0) {
                if ($fromAcc !== '' && $toAcc !== '') {
                    // قيد مزدوج: الدافع (من حساب) دائن (- للمدين، + للمورد)، والمستلم (إلى حساب) مدين (+ للمدين، - للمورد)
                    $adjustPartyOrTreasury($fromAcc, -$vAmount, $vAmount);
                    $adjustPartyOrTreasury($toAcc, $vAmount, -$vAmount);
                } elseif ($toAcc !== '') {
                    $isReceipt = (strpos($vType, 'receipt') !== false || strpos($vType, 'قبض') !== false);
                    $adjustPartyOrTreasury($toAcc, -$vAmount, -$vAmount);
                }
            }
        } elseif ($docType === 'purchase_receipt') {
            // نقل الكمية المستلمة فعلياً من PENDING_RECEIPT إلى المخزن المستلم وتحديث currentStock
            $whMap = [];
            try {
                $stW = $pdo->prepare("SELECT data FROM warehouses WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stW->execute([$tenantId]);
                foreach ($stW->fetchAll(PDO::FETCH_COLUMN) as $wj) {
                    $wd = json_decode($wj, true);
                    if (is_array($wd) && !empty($wd['id'])) {
                        $whMap[trim((string)($wd['name'] ?? ''))] = (string)$wd['id'];
                        $whMap[(string)$wd['id']] = (string)$wd['id'];
                    }
                }
            } catch (Throwable $eW) {}
            $defWhRaw = trim((string)($data['targetWarehouseId'] ?? $data['warehouseId'] ?? $data['warehouse'] ?? $data['warehouseName'] ?? ''));
            $defWhId = $whMap[$defWhRaw] ?? $defWhRaw;
            $grnLines = (isset($data['items']) && is_array($data['items'])) ? $data['items'] : [];
            foreach ($grnLines as $gl) {
                if (!is_array($gl)) continue;
                $itName = trim((string)($gl['name'] ?? $gl['itemName'] ?? ''));
                $itId = trim((string)($gl['itemId'] ?? $gl['id'] ?? ''));
                $lnWhRaw = trim((string)($gl['targetWarehouseId'] ?? $gl['warehouseId'] ?? $gl['warehouse'] ?? $gl['warehouseName'] ?? ''));
                if ($lnWhRaw === 'PENDING_RECEIPT' || strpos($lnWhRaw, 'قيد الاستلام') !== false) continue;
                if ($lnWhRaw === '') $lnWhRaw = $defWhId;
                $lnWhId = $whMap[$lnWhRaw] ?? $lnWhRaw;
                $rawQtyChk = (float)($gl['receivedQty'] ?? $gl['receiveQty'] ?? $gl['qtyReceived'] ?? $gl['qty'] ?? $gl['quantity'] ?? 0);
                if ($rawQtyChk < 0 || $lnWhId === '' || $lnWhId === 'PENDING_RECEIPT' || ($itName === '' && $itId === '')) continue;
                $stIt = $pdo->prepare("SELECT id, data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?) LIMIT 1 FOR UPDATE");
                $stIt->execute([$tenantId, $itId ?: $itName, $itId ?: $itName, $itName]);
                if ($rIt = $stIt->fetch(PDO::FETCH_ASSOC)) {
                    $itD = json_decode((string)$rIt['data'], true) ?: [];
                    [, $baseQty] = msResolveItemFactorAndBase($gl, $itD);
                    if ($baseQty <= 0) continue;
                    if (!isset($itD['stock']) || !is_array($itD['stock'])) $itD['stock'] = [];
                    $itD['stock'][$lnWhId] = round((float)($itD['stock'][$lnWhId] ?? 0) + $baseQty, 4);
                    $pendingBefore = (float)($itD['stock']['PENDING_RECEIPT'] ?? 0);
                    $pendingDeduct = ($pendingBefore > 0) ? min($pendingBefore, $baseQty) : 0.0;
                    if ($pendingDeduct > 0) {
                        $itD['stock']['PENDING_RECEIPT'] = round($pendingBefore - $pendingDeduct, 4);
                    }
                    $realTot = 0.0;
                    foreach ($itD['stock'] as $sk => $sv) if ($sk !== 'PENDING_RECEIPT' && is_numeric($sv)) $realTot += (float)$sv;
                    $itD['currentStock'] = round($realTot, 4);
                    $itD['quantity'] = $itD['currentStock'];
                    $pdo->prepare("UPDATE items SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([json_encode($itD, JSON_UNESCAPED_UNICODE), $rIt['id'], $tenantId]);
                    $postedMeta['stockDeltas'][] = ['itemRowId' => (int)$rIt['id'], 'warehouse' => $lnWhId, 'delta' => $baseQty];
                    if ($pendingDeduct > 0) {
                        $postedMeta['stockDeltas'][] = ['itemRowId' => (int)$rIt['id'], 'warehouse' => 'PENDING_RECEIPT', 'delta' => -$pendingDeduct];
                    }
                }
            }
        } elseif ($docType === 'stock_adjustment') {
            // تسوية الجرد المخزني وفروقات التالف (بمعرّف المخزن الموحد وتحديث currentStock)
            $whMapAdj = [];
            try {
                $stWa = $pdo->prepare("SELECT data FROM warehouses WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stWa->execute([$tenantId]);
                foreach ($stWa->fetchAll(PDO::FETCH_COLUMN) as $wj) {
                    $wd = json_decode($wj, true);
                    if (is_array($wd) && !empty($wd['id'])) {
                        $whMapAdj[trim((string)($wd['name'] ?? ''))] = (string)$wd['id'];
                        $whMapAdj[(string)$wd['id']] = (string)$wd['id'];
                    }
                }
            } catch (Throwable $eWa) {}
            $whRaw = trim((string)($data['warehouseId'] ?? ($data['warehouse'] ?? ($data['warehouseName'] ?? 'المستودع الرئيسي')))) ?: 'المستودع الرئيسي';
            $whKey = $whMapAdj[$whRaw] ?? $whRaw;
            $itName = trim((string)($data['itemName'] ?? ($data['name'] ?? '')));
            $itId = trim((string)($data['itemId'] ?? ($data['id_item'] ?? '')));
            $actualQty = isset($data['actualQty']) ? (float)$data['actualQty'] : null;
            $bookQty = isset($data['bookQty']) ? (float)$data['bookQty'] : null;
            $varianceQty = isset($data['varianceDelta']) ? (float)$data['varianceDelta'] : (($actualQty !== null && $bookQty !== null) ? ($actualQty - $bookQty) : 0.0);

            if ($itName !== '' || $itId !== '') {
                $stmtIt = $pdo->prepare("SELECT id, data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?) LIMIT 1 FOR UPDATE");
                $stmtIt->execute([$tenantId, $itId ?: $itName, $itId ?: $itName, $itName]);
                $rowIt = $stmtIt->fetch(PDO::FETCH_ASSOC);
                if ($rowIt) {
                    $itData = json_decode($rowIt['data'], true) ?: [];
                    if (!isset($itData['stock']) || !is_array($itData['stock'])) {
                        $prevNum = is_numeric($itData['stock'] ?? null) ? (float)$itData['stock'] : (float)($itData['quantity'] ?? 0);
                        $itData['stock'] = [$whKey => $prevNum];
                    }
                    $curW = (float)($itData['stock'][$whKey] ?? 0);
                    $itData['stock'][$whKey] = ($actualQty !== null) ? round($actualQty, 4) : round($curW + $varianceQty, 4);
                    $realTot = 0.0;
                    foreach ($itData['stock'] as $sk => $sv) if ($sk !== 'PENDING_RECEIPT' && is_numeric($sv)) $realTot += (float)$sv;
                    $itData['currentStock'] = round($realTot, 4);
                    $itData['quantity'] = $itData['currentStock'];
                    $upIt = $pdo->prepare("UPDATE items SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                    $upIt->execute([json_encode($itData, JSON_UNESCAPED_UNICODE), $rowIt['id'], $tenantId]);
                    $postedMeta['stockDeltas'][] = [
                        'itemRowId' => (int)$rowIt['id'],
                        'warehouse' => $whKey,
                        'delta' => $varianceQty
                    ];
                }
            }
        } elseif ($docType === 'warehouse_transfer') {
            // تحويل ومناقلة بين المستودعات (بمعرّف المخزن الموحد وتحديث currentStock + FOR UPDATE)
            $whMapTr = [];
            try {
                $stWt = $pdo->prepare("SELECT data FROM warehouses WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stWt->execute([$tenantId]);
                foreach ($stWt->fetchAll(PDO::FETCH_COLUMN) as $wj) {
                    $wd = json_decode($wj, true);
                    if (is_array($wd) && !empty($wd['id'])) {
                        $whMapTr[trim((string)($wd['name'] ?? ''))] = (string)$wd['id'];
                        $whMapTr[(string)$wd['id']] = (string)$wd['id'];
                    }
                }
            } catch (Throwable $eWt) {}
            $fromRaw = trim((string)($data['fromWarehouseId'] ?? $data['fromWarehouse'] ?? 'المستودع الرئيسي'));
            $toRaw = trim((string)($data['toWarehouseId'] ?? $data['toWarehouse'] ?? 'مخزن صالة المعرض'));
            $fromWh = $whMapTr[$fromRaw] ?? $fromRaw;
            $toWh = $whMapTr[$toRaw] ?? $toRaw;
            $trLines = (!empty($data['items']) && is_array($data['items'])) ? $data['items'] : [$data];
            if ($fromWh !== $toWh) {
                foreach ($trLines as $tl) {
                    if (!is_array($tl)) continue;
                    $itName = trim((string)($tl['itemName'] ?? ($tl['name'] ?? '')));
                    $itId = trim((string)($tl['itemId'] ?? ($tl['id'] ?? '')));
                    $rawQ = (float)($tl['qty'] ?? ($tl['quantity'] ?? 0));
                    $fac = (float)($tl['customFactor'] ?? ($tl['factor'] ?? ($tl['unitFactor'] ?? 1)));
                    if ($fac <= 0) $fac = 1.0;
                    $qty = (isset($tl['customBaseQty']) && (float)$tl['customBaseQty'] > 0) ? (float)$tl['customBaseQty'] : ($rawQ * $fac);
                    if ($qty <= 0 || ($itName === '' && $itId === '')) continue;
                    $stmtIt = $pdo->prepare("SELECT id, data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?) LIMIT 1 FOR UPDATE");
                    $stmtIt->execute([$tenantId, $itId ?: $itName, $itId ?: $itName, $itName]);
                    $rowIt = $stmtIt->fetch(PDO::FETCH_ASSOC);
                    if ($rowIt) {
                        $itData = json_decode($rowIt['data'], true) ?: [];
                        if (!isset($itData['stock']) || !is_array($itData['stock'])) {
                            $itData['stock'] = [$fromWh => (float)($itData['stock'] ?? $itData['currentStock'] ?? 0)];
                        }
                        $itData['stock'][$fromWh] = round((float)($itData['stock'][$fromWh] ?? 0) - $qty, 4);
                        $itData['stock'][$toWh] = round((float)($itData['stock'][$toWh] ?? 0) + $qty, 4);
                        $realTot = 0.0;
                        foreach ($itData['stock'] as $sk => $sv) if ($sk !== 'PENDING_RECEIPT' && is_numeric($sv)) $realTot += (float)$sv;
                        $itData['currentStock'] = round($realTot, 4);
                        $itData['quantity'] = $itData['currentStock'];
                        $upIt = $pdo->prepare("UPDATE items SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                        $upIt->execute([json_encode($itData, JSON_UNESCAPED_UNICODE), $rowIt['id'], $tenantId]);
                        $postedMeta['stockDeltas'][] = ['itemRowId' => (int)$rowIt['id'], 'warehouse' => $fromWh, 'delta' => -$qty];
                        $postedMeta['stockDeltas'][] = ['itemRowId' => (int)$rowIt['id'], 'warehouse' => $toWh, 'delta' => $qty];
                    }
                }
            }
        } elseif ($docType === 'journal_entry') {
            // قيود اليومية اليدوية وتسوية الحسابات
            $amount = (float)($data['amount'] ?? ($data['totalDebit'] ?? 0));
            $debitName = trim((string)($data['debitAccountName'] ?? ''));
            $creditName = trim((string)($data['creditAccountName'] ?? ''));
            $updatePartyByName = function($accName, $deltaSign) use ($pdo, $tenantId, $amount, &$postedMeta) {
                if ($accName === '' || $amount <= 0) return;
                // تنظيف الاسم في حال كان يحتوي على الرصيد بين قوسين
                $cleanName = trim(preg_replace('/\s*\(.*$/u', '', $accName));
                foreach (['customers', 'suppliers', 'safes', 'banks', 'accounts'] as $tbl) {
                    try {
                        $st = $pdo->prepare("SELECT id, data FROM `$tbl` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?) LIMIT 1 FOR UPDATE");
                        $st->execute([$tenantId, $cleanName, $cleanName]);
                        $r = $st->fetch(PDO::FETCH_ASSOC);
                        if ($r) {
                            $obj = json_decode($r['data'], true) ?: [];
                            $cur = (float)($obj['currentBalance'] ?? ($obj['balance'] ?? ($obj['openingBalance'] ?? 0)));
                            // بالنسبة للموردين: المدين يخفض مديونيتهم والدائن يزيدها، وللعملاء والخزائن: المدين يزيد والدائن ينقص
                            $effectiveSign = ($tbl === 'suppliers') ? (-1.0 * $deltaSign) : $deltaSign;
                            $delta = round($effectiveSign * $amount, 2);
                            $obj['currentBalance'] = round($cur + $delta, 2);
                            if (isset($obj['balance'])) $obj['balance'] = $obj['currentBalance'];
                            $up = $pdo->prepare("UPDATE `$tbl` SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                            $up->execute([json_encode($obj, JSON_UNESCAPED_UNICODE), $r['id'], $tenantId]);
                            if (!isset($postedMeta['financeDeltas'])) $postedMeta['financeDeltas'] = [];
                            $postedMeta['financeDeltas'][] = ['table' => $tbl, 'rowId' => (int)$r['id'], 'delta' => $delta];
                            return;
                        }
                    } catch (Throwable $e) {}
                }
            };
            $updatePartyByName($debitName, 1.0);
            $updatePartyByName($creditName, -1.0);
        }

        $data['_ledgerPosted'] = $postedMeta;
    } catch (Throwable $e) {
        // Non-blocking ledger hook
    }
}

/**
 * توحيد واستكمال كافة حقول السند المالي (حركة مالية) لضمان عدم ضياع أي بيان بين الأوفلاين والأونلاين والجوال وسطح المكتب
 */
function normalizeVoucherRecord(array $d, string $fallbackId = ''): array {
    $vNo = trim((string)($d['voucherNo'] ?? ($d['id'] ?? $fallbackId)));
    if ($vNo !== '') {
        $d['voucherNo'] = $vNo;
        $d['id'] = $vNo;
    }
    $rawDate = trim((string)($d['date'] ?? ($d['createdAt'] ?? ($d['savedAt'] ?? date('Y-m-d')))));
    $d['date'] = substr($rawDate, 0, 10) ?: date('Y-m-d');

    $rate = (float)($d['rate'] ?? ($d['exchangeRate'] ?? ($d['usdRate'] ?? 5999)));
    if ($rate <= 0) $rate = 5999.0;

    $sdg = (float)($d['sdg'] ?? ($d['amountLocal'] ?? ($d['amountSdg'] ?? ($d['amount'] ?? ($d['totalAmount'] ?? 0)))));
    $usd = (float)($d['usd'] ?? ($d['amountForeign'] ?? ($d['amountUsd'] ?? ($d['foreignAmt'] ?? 0))));
    if ($usd <= 0 && $sdg > 0 && $rate > 0) {
        $usd = round($sdg / $rate, 2);
    } elseif ($sdg <= 0 && $usd > 0 && $rate > 0) {
        $sdg = round($usd * $rate, 2);
    }

    $scalarStr = static function ($val): string {
        if (is_array($val)) {
            foreach (['accountName', 'name', 'label', 'title', 'account', 'code', 'id'] as $k) {
                if (isset($val[$k]) && !is_array($val[$k]) && trim((string)$val[$k]) !== '') {
                    return trim((string)$val[$k]);
                }
            }
            foreach ($val as $item) {
                if (is_scalar($item) && trim((string)$item) !== '') {
                    return trim((string)$item);
                }
            }
            return '';
        }
        return is_scalar($val) ? trim((string)$val) : '';
    };

    $fromName = $scalarStr($d['fromAccountName'] ?? ($d['fromName'] ?? ($d['from'] ?? ($d['fromAccount'] ?? ''))));
    $toName   = $scalarStr($d['toAccountName'] ?? ($d['toName'] ?? ($d['to'] ?? ($d['toAccount'] ?? ($d['beneficiaryName'] ?? '')))));
    $fromAcc  = $scalarStr($d['fromAccount'] ?? '') ?: $fromName;
    $toAcc    = $scalarStr($d['toAccount'] ?? '') ?: $toName;

    $transfers = (isset($d['bankTransfers']) && is_array($d['bankTransfers'])) ? $d['bankTransfers'] : [];
    $firstTr   = (!empty($transfers[0]) && is_array($transfers[0])) ? $transfers[0] : [];

    $refNo = $scalarStr($d['refNo'] ?? ($d['mobileTransferNo'] ?? ($d['transferNo'] ?? ($d['transferRef'] ?? ($firstTr['transferNo'] ?? ($d['checkNo'] ?? ''))))));
    $bankName = $scalarStr($d['bankName'] ?? ($d['bank'] ?? ($d['mobileNote'] ?? ($firstTr['note'] ?? ($firstTr['bankName'] ?? '')))));
    $notes = $scalarStr($d['notes'] ?? ($d['toStatement'] ?? ($d['fromStatement'] ?? ($d['statement'] ?? ($d['description'] ?? ($firstTr['statement'] ?? ''))))));

    $payMethod = $scalarStr($d['paymentMethod'] ?? ($d['payType'] ?? ($d['method'] ?? (($refNo !== '' || $bankName !== '') ? 'mobile' : 'cash'))));
    if ($payMethod === '') $payMethod = ($refNo !== '' || $bankName !== '') ? 'mobile' : 'cash';

    if (empty($transfers) && ($refNo !== '' || $bankName !== '' || $payMethod === 'mobile' || $payMethod === 'transfer')) {
        $transfers = [[
            'id' => 1,
            'transferNo' => $refNo,
            'note' => $bankName,
            'bankName' => $bankName,
            'amount' => $sdg,
            'statement' => $notes
        ]];
    } elseif (!empty($transfers)) {
        if ($refNo === '' && !empty($transfers[0]['transferNo'])) $refNo = trim((string)$transfers[0]['transferNo']);
        if ($bankName === '' && !empty($transfers[0]['note'])) $bankName = trim((string)$transfers[0]['note']);
        if ($notes === '' && !empty($transfers[0]['statement'])) $notes = trim((string)$transfers[0]['statement']);
    }

    $d['rate'] = $rate;
    $d['exchangeRate'] = $rate;
    $d['currency'] = $d['currency'] ?? 'SDG';
    $d['costCenter'] = $d['costCenter'] ?? ($d['jobId'] ?? 'المركز الرئيسي');
    $d['sdg'] = $sdg;
    $d['amountLocal'] = $sdg;
    $d['amountSdg'] = $sdg;
    $d['amount'] = $sdg;
    $d['usd'] = $usd;
    $d['amountForeign'] = $usd;
    $d['amountUsd'] = $usd;
    $d['foreignAmt'] = $usd;
    $d['fromAccount'] = $fromAcc;
    $d['fromAccountName'] = $fromName !== '' ? $fromName : $fromAcc;
    $d['from'] = $d['fromAccountName'];
    $d['fromName'] = $d['fromAccountName'];
    $d['toAccount'] = $toAcc;
    $d['toAccountName'] = $toName !== '' ? $toName : $toAcc;
    $d['to'] = $d['toAccountName'];
    $d['toName'] = $d['toAccountName'];
    $d['refNo'] = $refNo;
    $d['mobileTransferNo'] = $refNo;
    $d['transferNo'] = $refNo;
    $d['bankName'] = $bankName;
    $d['bank'] = $bankName;
    $d['mobileNote'] = $bankName;
    $d['notes'] = $notes;
    $d['toStatement'] = !empty($d['toStatement']) ? $d['toStatement'] : $notes;
    $d['fromStatement'] = !empty($d['fromStatement']) ? $d['fromStatement'] : $notes;
    $d['statement'] = $notes;
    $d['description'] = $notes;
    $d['paymentMethod'] = $payMethod;
    $d['payType'] = ($payMethod === 'mobile') ? 'transfer' : $payMethod;
    $d['bankTransfers'] = $transfers;
    if (!isset($d['cheques']) || !is_array($d['cheques'])) $d['cheques'] = [];

    return $d;
}

/**
 * توحيد واستكمال كافة حقول فاتورة المبيعات أو المشتريات وأصنافها ووحداتها ومستودعاتها وملاحظاتها
 */
function normalizeInvoiceRecord(array $d, string $docKind = 'sales', string $fallbackId = ''): array {
    $invNo = trim((string)($d['invoiceNo'] ?? ($d['id'] ?? $fallbackId)));
    if ($invNo !== '') {
        $d['invoiceNo'] = $invNo;
        $d['id'] = $invNo;
    }
    $rawDate = trim((string)($d['date'] ?? ($d['createdAt'] ?? ($d['savedAt'] ?? date('Y-m-d')))));
    $d['date'] = substr($rawDate, 0, 10) ?: date('Y-m-d');

    $items = (isset($d['items']) && is_array($d['items'])) ? $d['items'] : [];
    $firstItem = (!empty($items[0]) && is_array($items[0])) ? $items[0] : [];

    $rawWhId = trim((string)($d['warehouseId'] ?? ($firstItem['warehouseId'] ?? '')));
    $warehouse = ($rawWhId === 'PENDING_RECEIPT') ? 'PENDING_RECEIPT' : trim((string)($d['warehouse'] ?? ($d['warehouseName'] ?? ($firstItem['warehouse'] ?? ($firstItem['warehouseName'] ?? 'المخزن الرئيسي')))));
    if ($warehouse === '') $warehouse = 'المخزن الرئيسي';
    $d['warehouse'] = $warehouse;
    $d['warehouseName'] = ($warehouse === 'PENDING_RECEIPT') ? 'قيد الاستلام' : $warehouse;
    $d['costCenter'] = $d['costCenter'] ?? ($d['costCenterName'] ?? 'المركز الرئيسي');

    $generalNotes = trim((string)($d['notes'] ?? ($d['note'] ?? ($d['generalNote'] ?? ($firstItem['notes'] ?? ($firstItem['note'] ?? ''))))));
    $d['notes'] = $generalNotes;
    $d['note'] = $generalNotes;

    if ($docKind === 'purchase') {
        $party = trim((string)($d['supplierName'] ?? ($d['supplier'] ?? ($d['supplier_name'] ?? ($d['customerName'] ?? ($d['supplierId'] ?? 'مورد نقدي'))))));
        if ($party === '') $party = 'مورد نقدي';
        $d['supplierName'] = $party;
        $d['supplier'] = $party;
        $d['supplierId'] = $d['supplierId'] ?? $party;
        $d['customerName'] = $d['customerName'] ?? $party;
    } else {
        $party = trim((string)($d['customerName'] ?? ($d['customer'] ?? ($d['customer_name'] ?? ($d['customerId'] ?? 'عميل نقدي')))));
        if ($party === '') $party = 'عميل نقدي';
        $d['customerName'] = $party;
        $d['customer'] = $party;
        $d['customerId'] = $d['customerId'] ?? $party;
    }

    $computedSubTotal = 0.0;
    $normalizedItems = [];
    foreach ($items as $it) {
        if (!is_array($it)) continue;
        $itName = trim((string)($it['name'] ?? ($it['itemName'] ?? ($it['productName'] ?? ''))));
        $itUnit = trim((string)($it['unit'] ?? ($it['selectedUnit'] ?? ($it['unitName'] ?? 'قطعة'))));
        if ($itUnit === '') $itUnit = 'قطعة';
        $itQty = (float)($it['qty'] ?? ($it['quantity'] ?? 1));
        $itPrice = (float)($it['price'] ?? ($it['unitPrice'] ?? 0));
        $itGross = (float)($it['grossTotal'] ?? ($it['subtotal'] ?? ($it['total'] ?? ($itQty * $itPrice))));
        if ($itGross <= 0 && $itQty > 0 && $itPrice > 0) {
            $itGross = round($itQty * $itPrice, 2);
        }
        $itWh = trim((string)($it['warehouse'] ?? ($it['warehouseName'] ?? $warehouse)));
        $itNote = trim((string)($it['notes'] ?? ($it['note'] ?? $generalNotes)));

        $it['name'] = $itName;
        $it['itemName'] = $itName;
        $it['unit'] = $itUnit;
        $it['selectedUnit'] = $itUnit;
        $it['unitName'] = $itUnit;
        $it['qty'] = $itQty;
        $it['quantity'] = $itQty;
        $itFactor = (float)($it['customFactor'] ?? ($it['factor'] ?? ($it['unitFactor'] ?? ($it['conversionFactor'] ?? 1))));
        if ($itFactor <= 0) $itFactor = 1.0;
        $it['factor'] = $itFactor;
        $it['customFactor'] = $itFactor;
        if (!isset($it['customBaseQty']) || !is_numeric($it['customBaseQty']) || (float)$it['customBaseQty'] <= 0) {
            $it['customBaseQty'] = round($itQty * $itFactor, 4);
        }
        $it['price'] = $itPrice;
        $it['grossTotal'] = $itGross;
        $it['subtotal'] = $itGross;
        $it['total'] = $itGross;
        $it['warehouse'] = $itWh;
        $it['warehouseName'] = $itWh;
        $it['notes'] = $itNote;
        $it['note'] = $itNote;

        $computedSubTotal += $itGross;
        $normalizedItems[] = $it;
    }
    $d['items'] = $normalizedItems;

    $subTotal = (float)($d['subTotal'] ?? ($d['subtotal'] ?? $computedSubTotal));
    if ($subTotal <= 0 && $computedSubTotal > 0) $subTotal = $computedSubTotal;
    $discount = (float)($d['discount'] ?? 0);
    $tax = (float)($d['tax'] ?? ($d['taxAmount'] ?? 0));
    $labor = (float)($d['labor'] ?? ($d['shipping'] ?? 0));
    $grandTotal = (float)($d['grandTotal'] ?? ($d['total'] ?? ($d['netTotal'] ?? ($subTotal - $discount + $tax + $labor))));
    if ($grandTotal <= 0 && $subTotal > 0) {
        $grandTotal = max(0, $subTotal - $discount + $tax + $labor);
    }

    $d['subTotal'] = $subTotal;
    $d['discount'] = $discount;
    $d['tax'] = $tax;
    $d['labor'] = $labor;
    $d['grandTotal'] = $grandTotal;
    $d['total'] = $grandTotal;
    $d['netTotal'] = $grandTotal;
    $d['currency'] = $d['currency'] ?? 'SDG';
    $d['exchangeRate'] = (float)($d['exchangeRate'] ?? ($d['rate'] ?? 1.0));

    return $d;
}

// ─────────────────────────────────────────────────────────────
// MAIN DISPATCHER
// ─────────────────────────────────────────────────────────────

try {
    $__isAtomicWriteAction = in_array($action, [
        'save_sales_invoice', 'save_sales_split', 'save_purchase_invoice', 'save_purchase_split',
        'save_delivery_note', 'save_purchase_receipt', 'delete_purchase_receipt',
        'save_voucher', 'sync_offline_batch', 'save_journal_entry',
        'save_stock_adjustment', 'save_warehouse_transfer',
        'unlink_invoice_payments', 'unlink_invoice_warehouse', 'atomic_unlink_and_delete_invoice', 'unsplit_invoice'
    ], true);
    if ($__isAtomicWriteAction && $pdo instanceof PDO && !$pdo->inTransaction()) {
        $pdo->beginTransaction();
        register_shutdown_function(function () use (&$pdo) {
            try {
                if ($pdo instanceof PDO && $pdo->inTransaction()) {
                    $code = http_response_code();
                    if ($code >= 200 && $code < 300) { $pdo->commit(); } else { $pdo->rollBack(); }
                }
            } catch (Throwable $eTx) {}
        });
    }
    switch ($action) {
        case 'unsplit_invoice':
            $reqUs = is_array($rawInput) ? $rawInput : (json_decode($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'), true) ?: $_POST);
            $isSalesUs = !empty($reqUs['isSales']);
            $tblUs = $isSalesUs ? 'sales_invoices' : 'purchase_invoices';
            $parentNoUs = trim((string)($reqUs['parentNo'] ?? ''));
            $childNosUs = is_array($reqUs['childNos'] ?? null) ? array_values(array_filter(array_map('strval', $reqUs['childNos']))) : [];
            if ($parentNoUs === '') { echo json_encode(['success' => false, 'error' => 'رقم الفاتورة الأم مطلوب'], JSON_UNESCAPED_UNICODE); exit; }
            foreach ($childNosUs as $cNo) {
                $pdo->prepare("UPDATE `$tblUs` SET is_deleted = 1, updated_at = NOW() WHERE tenant_id = ? AND (invoice_no = ? OR frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?)")
                    ->execute([$tenantId, $cNo, $cNo, $cNo, $cNo]);
                if ($isSalesUs) {
                    $pdo->prepare("UPDATE delivery_notes SET is_deleted = 1, updated_at = NOW() WHERE tenant_id = ? AND (JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.relatedInvoice')) = ?)")
                        ->execute([$tenantId, $cNo, $cNo]);
                } else {
                    $pdo->prepare("UPDATE purchase_invoices SET is_deleted = 1, updated_at = NOW() WHERE tenant_id = ? AND JSON_EXTRACT(data, '$.isGRN') = true AND (JSON_UNQUOTE(JSON_EXTRACT(data, '$.originalInvoiceId')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.parentInvoiceNo')) = ?)")
                        ->execute([$tenantId, $cNo, $cNo]);
                }
            }
            $stParUs = $pdo->prepare("SELECT id, data FROM `$tblUs` WHERE tenant_id = ? AND (invoice_no = ? OR frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) ORDER BY id DESC LIMIT 1");
            $stParUs->execute([$tenantId, $parentNoUs, $parentNoUs, $parentNoUs, $parentNoUs]);
            if ($pRowUs = $stParUs->fetch(PDO::FETCH_ASSOC)) {
                $pDat = json_decode((string)$pRowUs['data'], true) ?: [];
                $pDat['wasSplit'] = false; $pDat['isSplit'] = false;
                unset($pDat['splitChildren'], $pDat['splitAt'], $pDat['grnNo'], $pDat['deliveryNo']);
                if ($isSalesUs) { $pDat['status'] = 'pending_delivery'; $pDat['deliveryStatus'] = 'pending_delivery'; $pDat['isDelivered'] = false; }
                else { $pDat['status'] = 'pending_receipt'; $pDat['receiptStatus'] = 'pending_receipt'; $pDat['isReceived'] = false; $pDat['warehouseId'] = 'PENDING_RECEIPT'; $pDat['warehouse'] = '⏳ قيد الاستلام'; }
                foreach (['items', 'lines', 'rows'] as $ik) {
                    if (!empty($pDat[$ik]) && is_array($pDat[$ik])) {
                        foreach ($pDat[$ik] as &$lnU) { if (is_array($lnU)) { unset($lnU['receivedQty'], $lnU['deliveredQty'], $lnU['remainingQty']); if (!$isSalesUs) $lnU['warehouseId'] = 'PENDING_RECEIPT'; } }
                        unset($lnU);
                    }
                }
                $pdo->prepare("UPDATE `$tblUs` SET is_deleted = 0, data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([json_encode($pDat, JSON_UNESCAPED_UNICODE), $pRowUs['id'], $tenantId]);
            }
            __msTouchStockLedger($pdo, (int)$tenantId);
            echo json_encode(['success' => true, 'parentNo' => $parentNoUs], JSON_UNESCAPED_UNICODE);
            exit;

        case 'unlink_invoice_payments':
            $reqU = is_array($rawInput) ? $rawInput : (json_decode($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'), true) ?: $_POST);
            $tbU = (($reqU['table'] ?? '') === 'purchase_invoices') ? 'purchase_invoices' : 'sales_invoices';
            $invU = trim((string)($reqU['invoiceNo'] ?? $reqU['id'] ?? ''));
            if ($invU === '') { echo json_encode(['success' => false, 'error' => 'رقم الفاتورة مطلوب'], JSON_UNESCAPED_UNICODE); exit; }
            $whoU = resolveAuthenticatedErpActor($pdo, (int)$tenantId);
            $actorU = (string)($whoU['actor'] ?? 'anonymous');
            if (empty($whoU['authenticated']) || (empty($whoU['is_admin']) && !erpGovUserHasGrant($pdo, (int)$tenantId, $actorU, $tbU, 'edit'))) {
                http_response_code(403);
                echo json_encode(['success' => false, 'governance_blocked' => true, 'error' => 'مرفوض: فك ارتباط الدفعيات يتطلب صلاحية التعديل أو المدير.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $stIU = $pdo->prepare("SELECT id, data FROM `{$tbU}` WHERE tenant_id = ? AND (invoice_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
            $stIU->execute([$tenantId, $invU, $invU, $invU]);
            $rowIU = $stIU->fetch(PDO::FETCH_ASSOC);
            $oldIU = $rowIU ? (json_decode((string)$rowIU['data'], true) ?: []) : [];
            $oldLvU = trim((string)($oldIU['linkedFinancialVoucherNo'] ?? ''));
            $delVNos = [];
            foreach (['single_receipts', 'single_payments', 'receipts', 'payments'] as $ftU) {
                try {
                    $stFU = $pdo->prepare("SELECT id, frontend_id, data FROM `{$ftU}` WHERE tenant_id = ?");
                    $stFU->execute([$tenantId]);
                    while ($rFU = $stFU->fetch(PDO::FETCH_ASSOC)) {
                        $dFU = json_decode((string)$rFU['data'], true);
                        if (!is_array($dFU)) continue;
                        $vNoU = trim((string)($rFU['frontend_id'] ?: ($dFU['voucherNo'] ?? $dFU['id'] ?? '')));
                        $refsU = [trim((string)($dFU['refInvoice'] ?? '')), trim((string)($dFU['againstInvoice'] ?? '')), trim((string)($dFU['linkedInvoice'] ?? ''))];
                        $stmtTxt = trim((string)($dFU['statement'] ?? ''));
                        if (in_array($invU, $refsU, true) || ($oldLvU !== '' && $vNoU === $oldLvU) || ($stmtTxt !== '' && strpos($stmtTxt, '#' . $invU) !== false)) {
                            if (!erpGovIsDeleted($dFU)) {
                                try { applyInvoiceEffectsInDB($pdo, $tenantId, 'finance', ['deleted' => 1, 'id' => $vNoU], $dFU); } catch (Throwable $eEf) {}
                            }
                            $pdo->prepare("DELETE FROM `{$ftU}` WHERE id = ? AND tenant_id = ?")->execute([$rFU['id'], $tenantId]);
                            if ($vNoU !== '') {
                                $delVNos[] = $vNoU;
                                try { $pdo->prepare("DELETE FROM gl_entries WHERE tenant_id = ? AND (ref_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.ref')) = ?)")->execute([$tenantId, $vNoU, $vNoU]); } catch (Throwable $eGl) {}
                            }
                        }
                    }
                } catch (Throwable $eFtU) {}
            }
            try {
                $stChU = $pdo->prepare("SELECT id, data FROM checks WHERE tenant_id = ?");
                $stChU->execute([$tenantId]);
                while ($rChU = $stChU->fetch(PDO::FETCH_ASSOC)) {
                    $dChU = json_decode((string)$rChU['data'], true);
                    if (!is_array($dChU)) continue;
                    if (in_array($invU, [trim((string)($dChU['refInvoice'] ?? '')), trim((string)($dChU['sourceRef'] ?? '')), trim((string)($dChU['invoiceNo'] ?? ''))], true)) {
                        $stValC = strtolower(trim((string)($dChU['status'] ?? '')));
                        if (in_array($stValC, ['', 'issued', 'pending', 'in_portfolio', 'في الخزينة', 'في الخزنة', 'تحت التحصيل', 'برسم التحصيل'], true)) {
                            $pdo->prepare("DELETE FROM checks WHERE id = ? AND tenant_id = ?")->execute([$rChU['id'], $tenantId]);
                        }
                    }
                }
            } catch (Throwable $eChU) {}
            $newIU = $oldIU;
            if ($rowIU) {
                __msZeroAllInvoicePaymentFields($newIU);
                try { applyInvoiceEffectsInDB($pdo, $tenantId, $tbU === 'purchase_invoices' ? 'purchase' : 'sales', $newIU, $oldIU); } catch (Throwable $eInvEf) {}
                $jsonU = json_encode($newIU, JSON_UNESCAPED_UNICODE);
                $pdo->prepare("UPDATE `{$tbU}` SET data = ?, updated_at = NOW() WHERE tenant_id = ? AND (id = ? OR invoice_no = ?)")->execute([$jsonU, $tenantId, $rowIU['id'], $invU]);
                try { $pdo->prepare("INSERT INTO sync_queue (id, entity_name, record_id, operation, payload, status, created_at, synced_at) VALUES (?, ?, ?, 'UPDATE', ?, 'SYNCED', NOW(), NOW())")->execute(['unlink-' . bin2hex(random_bytes(5)), $tbU, $invU, $jsonU]); } catch (Throwable $eSq) {}
                logForensicAudit($pdo, (int)$tenantId, $actorU, 'UNLINK_PAYMENTS', $tbU, $invU, $oldIU, $newIU);
            }
            echo json_encode(['success' => true, 'invoiceNo' => $invU, 'deletedVouchers' => array_values(array_unique($delVNos)), 'record' => $newIU], JSON_UNESCAPED_UNICODE);
            break;

        case 'preflight_delete_grn':
            $reqG = is_array($rawInput) ? $rawInput : (json_decode($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'), true) ?: $_POST);
            $gIdPF = trim((string)($reqG['id'] ?? ($reqG['grnNo'] ?? ($reqG['receiptNo'] ?? ''))));
            if ($gIdPF === '') { echo json_encode(['success' => true, 'ok' => true, 'linked_docs' => []], JSON_UNESCAPED_UNICODE); break; }
            $stGPF2 = $pdo->prepare("SELECT id, data FROM purchase_invoices WHERE tenant_id = ? AND (invoice_no = ? OR frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
            $stGPF2->execute([$tenantId, $gIdPF, $gIdPF, $gIdPF]);
            $rGPF2 = $stGPF2->fetch(PDO::FETCH_ASSOC);
            $oldGPF2 = $rGPF2 ? (json_decode((string)$rGPF2['data'], true) ?: []) : [];
            $dGPF2 = trim((string)($oldGPF2['date'] ?? ($reqG['date'] ?? '')));
            if ($dGPF2 !== '') {
                $dIsoG = substr($dGPF2, 0, 10);
                try {
                    $stFpG = $pdo->prepare("SELECT period_key FROM fiscal_periods WHERE tenant_id = ? AND status IN ('locked', 'closed') AND ? BETWEEN start_date AND end_date LIMIT 1");
                    $stFpG->execute([(int)$tenantId, $dIsoG]);
                    if ($fpG = $stFpG->fetch(PDO::FETCH_ASSOC)) {
                        echo json_encode(['success' => true, 'ok' => false, 'kind' => 'fiscal_period_closed', 'reason' => "مرفوض: تاريخ إذن الاستلام ({$dIsoG}) يقع ضمن فترة مالية مغلقة ({$fpG['period_key']}).", 'linked_docs' => []], JSON_UNESCAPED_UNICODE);
                        break;
                    }
                } catch (Throwable $eFpG) {}
            }
            $linksGPF = [];
            if (!empty($oldGPF2['items']) && is_array($oldGPF2['items'])) {
                $hWhG = trim((string)($oldGPF2['targetWarehouseId'] ?? $oldGPF2['warehouseId'] ?? $oldGPF2['warehouse'] ?? ''));
                $allItG = $pdo->prepare("SELECT frontend_id, data FROM items WHERE tenant_id = ?");
                $allItG->execute([$tenantId]);
                $itRowsG = $allItG->fetchAll(PDO::FETCH_ASSOC);
                foreach ($oldGPF2['items'] as $lnG) {
                    $fG = (float)($lnG['customFactor'] ?? $lnG['factor'] ?? $lnG['unitFactor'] ?? 1); if ($fG <= 0) $fG = 1.0;
                    $qG = (float)($lnG['receivedBaseQty'] ?? $lnG['customBaseQty'] ?? 0);
                    if ($qG <= 0) $qG = round((float)($lnG['receivedQty'] ?? $lnG['receiveQty'] ?? $lnG['qtyReceived'] ?? $lnG['qty'] ?? $lnG['quantity'] ?? 0) * $fG, 4);
                    if ($qG <= 0) continue;
                    $whG = trim((string)($lnG['targetWarehouseId'] ?? $lnG['warehouseId'] ?? $hWhG)) ?: 'المستودع الرئيسي';
                    $idG = trim((string)($lnG['itemId'] ?? $lnG['id'] ?? ''));
                    $nmG = trim((string)($lnG['name'] ?? $lnG['itemName'] ?? ''));
                    foreach ($itRowsG as $irG) {
                        $idObjG = json_decode((string)$irG['data'], true); if (!is_array($idObjG)) continue;
                        $m1 = ($idG !== '' && ((string)$irG['frontend_id'] === $idG || (string)($idObjG['id'] ?? '') === $idG));
                        $m2 = ($nmG !== '' && trim((string)($idObjG['name'] ?? '')) === $nmG);
                        if (!$m1 && !$m2) continue;
                        $availG = (isset($idObjG['stock']) && is_array($idObjG['stock']) && array_keys($idObjG['stock']) !== range(0, count($idObjG['stock']) - 1))
                            ? (float)($idObjG['stock'][$whG] ?? 0) : (float)($idObjG['quantity'] ?? $idObjG['stock'] ?? 0);
                        if (($availG - $qG) < -0.0001) {
                            $linksGPF[] = ['type' => 'عجز مخزني (بضاعة مباعة)', 'no' => $nmG ?: $idG, 'date' => '', 'detail' => "الرصيد الحالي ({$availG}) في ({$whG}) أقل من المستلم ({$qG}) — ممنوع السحب بالسالب.", 'action_type' => 'hard_block'];
                        }
                        break;
                    }
                }
            }
            echo json_encode(['success' => true, 'ok' => empty($linksGPF), 'kind' => empty($linksGPF) ? 'ok' : 'hard_block', 'linked_docs' => $linksGPF], JSON_UNESCAPED_UNICODE);
            break;

        case 'preflight_delete_journal':
            $reqJ = is_array($rawInput) ? $rawInput : (json_decode($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'), true) ?: $_POST);
            $jvPF = trim((string)($reqJ['voucherNo'] ?? ($reqJ['id'] ?? '')));
            if ($jvPF === '') { echo json_encode(['success' => true, 'ok' => true, 'linked_docs' => []], JSON_UNESCAPED_UNICODE); break; }
            $oldJPF = [];
            try {
                $stJPF = $pdo->prepare("SELECT data FROM journal_vouchers WHERE tenant_id = ? AND (jv_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) ORDER BY id DESC LIMIT 1");
                $stJPF->execute([$tenantId, $jvPF, $jvPF, $jvPF]);
                $rawJPF = $stJPF->fetchColumn();
                if ($rawJPF) $oldJPF = json_decode((string)$rawJPF, true) ?: [];
            } catch (Throwable $eJpf) {}
            $dJPF = trim((string)($oldJPF['date'] ?? ($reqJ['date'] ?? '')));
            if ($dJPF !== '') {
                $dIsoJ = substr($dJPF, 0, 10);
                try {
                    $stFpJ = $pdo->prepare("SELECT period_key FROM fiscal_periods WHERE tenant_id = ? AND status IN ('locked', 'closed') AND ? BETWEEN start_date AND end_date LIMIT 1");
                    $stFpJ->execute([(int)$tenantId, $dIsoJ]);
                    if ($fpJ = $stFpJ->fetch(PDO::FETCH_ASSOC)) {
                        echo json_encode(['success' => true, 'ok' => false, 'kind' => 'fiscal_period_closed', 'reason' => "مرفوض: تاريخ القيد ({$dIsoJ}) يقع ضمن فترة مالية مغلقة ({$fpJ['period_key']}).", 'linked_docs' => []], JSON_UNESCAPED_UNICODE);
                        break;
                    }
                } catch (Throwable $eFpJ) {}
            }
            $linksJPF = [];
            $refJ = trim((string)($oldJPF['ref'] ?? ($oldJPF['refNo'] ?? '')));
            if ($refJ !== '') $linksJPF[] = ['type' => 'مستند مرجعي مرتبط بالقيد', 'no' => $refJ, 'date' => $dJPF, 'detail' => 'القيد مرتبط بمستند مرجعي — سيتم حذفه من دفتر الأستاذ.', 'action_type' => 'linked_doc'];
            echo json_encode(['success' => true, 'ok' => empty($linksJPF), 'kind' => empty($linksJPF) ? 'ok' : 'linked_dependencies', 'linked_docs' => $linksJPF], JSON_UNESCAPED_UNICODE);
            break;

        case 'preflight_delete_voucher':
            $reqPFV = is_array($rawInput) ? $rawInput : (json_decode($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'), true) ?: $_POST);
            $vPF = trim((string)($reqPFV['voucherNo'] ?? $reqPFV['id'] ?? ''));
            if ($vPF === '') { echo json_encode(['success' => true, 'ok' => true, 'linked_docs' => []], JSON_UNESCAPED_UNICODE); break; }
            $foundTbV = null; $oldPFV = [];
            foreach (['single_payments', 'single_receipts', 'payments', 'receipts'] as $tbPV) {
                try {
                    $stPV = $pdo->prepare("SELECT id, data FROM `{$tbPV}` WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                    $stPV->execute([$tenantId, $vPF, $vPF, $vPF]);
                    if ($rPV = $stPV->fetch(PDO::FETCH_ASSOC)) { $foundTbV = $tbPV; $oldPFV = json_decode((string)$rPV['data'], true) ?: []; break; }
                } catch (Throwable $ePV) {}
            }
            $dVPF = trim((string)($oldPFV['date'] ?? $reqPFV['date'] ?? ''));
            if ($dVPF !== '') {
                $dIsoV = substr($dVPF, 0, 10);
                try {
                    $stFpV = $pdo->prepare("SELECT period_key FROM fiscal_periods WHERE tenant_id = ? AND status IN ('locked', 'closed') AND ? BETWEEN start_date AND end_date LIMIT 1");
                    $stFpV->execute([(int)$tenantId, $dIsoV]);
                    if ($fpV = $stFpV->fetch(PDO::FETCH_ASSOC)) {
                        echo json_encode(['success' => true, 'ok' => false, 'kind' => 'fiscal_period_closed', 'reason' => "مرفوض: تاريخ السند ({$dIsoV}) يقع ضمن فترة مالية مغلقة ({$fpV['period_key']}).", 'linked_docs' => []], JSON_UNESCAPED_UNICODE);
                        break;
                    }
                } catch (Throwable $eFpV) {}
            }
            $depVPF = ($foundTbV && !empty($oldPFV)) ? erpGovCheckLinkedDependencies($pdo, (int)$tenantId, $foundTbV, $vPF, 'delete', $oldPFV) : null;
            $linksVPF = $depVPF['linked_docs'] ?? [];
            echo json_encode(['success' => true, 'ok' => empty($linksVPF), 'kind' => empty($linksVPF) ? 'ok' : 'linked_dependencies', 'reason' => $depVPF['reason'] ?? '', 'linked_docs' => $linksVPF], JSON_UNESCAPED_UNICODE);
            break;

        case 'preflight_delete_invoice':
            $reqPF = is_array($rawInput) ? $rawInput : (json_decode($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'), true) ?: $_POST);
            $tbPF = (($reqPF['table'] ?? '') === 'purchase_invoices') ? 'purchase_invoices' : 'sales_invoices';
            $invPF = trim((string)($reqPF['invoiceNo'] ?? $reqPF['id'] ?? ''));
            if ($invPF === '') { echo json_encode(['success' => true, 'ok' => true, 'linked_docs' => []], JSON_UNESCAPED_UNICODE); break; }
            $stPF = $pdo->prepare("SELECT id, data FROM `{$tbPF}` WHERE tenant_id = ? AND (invoice_no = ? OR frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
            $stPF->execute([$tenantId, $invPF, $invPF, $invPF, $invPF]);
            $rowPF = $stPF->fetch(PDO::FETCH_ASSOC);
            $oldPF = $rowPF ? (json_decode((string)$rowPF['data'], true) ?: []) : [];
            // 1. Read-only Fiscal Period check (no audit noise)
            $oldDatePF = trim((string)($oldPF['date'] ?? $oldPF['invoiceDate'] ?? ''));
            if ($oldDatePF !== '') {
                $dIsoPF = substr($oldDatePF, 0, 10);
                try {
                    $stFpPF = $pdo->prepare("SELECT period_key, start_date, end_date FROM fiscal_periods WHERE tenant_id = ? AND status IN ('locked', 'closed') AND ? BETWEEN start_date AND end_date LIMIT 1");
                    $stFpPF->execute([(int)$tenantId, $dIsoPF]);
                    if ($fpPF = $stFpPF->fetch(PDO::FETCH_ASSOC)) {
                        echo json_encode(['success' => true, 'ok' => false, 'kind' => 'fiscal_period_closed', 'reason' => "مرفوض: تاريخ الفاتورة ({$dIsoPF}) يقع ضمن فترة مالية مغلقة ({$fpPF['period_key']}).", 'linked_docs' => []], JSON_UNESCAPED_UNICODE);
                        break;
                    }
                } catch (Throwable $eFpPF) {}
            }
            // 2. Pure read-only dependency scan (Financial + Warehouse + Returns + Checks + Splits)
            $depPF = !empty($oldPF) ? erpGovCheckLinkedDependencies($pdo, (int)$tenantId, $tbPF, $invPF, 'delete', $oldPF) : null;
            $linksPF = $depPF['linked_docs'] ?? [];
            // 3. Read-only Negative Warehouse Stock Pre-flight for Purchase GRNs
            if ($tbPF === 'purchase_invoices' && !empty($linksPF)) {
                try {
                    $stGPF = $pdo->prepare("SELECT invoice_no, data FROM purchase_invoices WHERE tenant_id = ? AND COALESCE(invoice_no, frontend_id, '') <> ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (COALESCE(invoice_no, frontend_id, '') LIKE 'GRN%' OR COALESCE(invoice_no, frontend_id, '') LIKE 'Z%' OR JSON_EXTRACT(data, '$.isGRN') = true)");
                    $stGPF->execute([$tenantId, $invPF]);
                    $needByKey = [];
                    while ($rGPF = $stGPF->fetch(PDO::FETCH_ASSOC)) {
                        $dGPF = json_decode((string)$rGPF['data'], true);
                        if (!is_array($dGPF) || erpGovIsDeleted($dGPF) || strtolower((string)($dGPF['status'] ?? '')) === 'cancelled') continue;
                        if (!in_array($invPF, [trim((string)($dGPF['originalInvoiceId'] ?? '')), trim((string)($dGPF['originalInvoiceNo'] ?? '')), trim((string)($dGPF['relatedInvoice'] ?? '')), trim((string)($dGPF['parentInvoiceId'] ?? '')), trim((string)($dGPF['purchaseInvoiceNo'] ?? ''))], true)) continue;
                        $hWhPF = trim((string)($dGPF['targetWarehouseId'] ?? $dGPF['warehouseId'] ?? $dGPF['warehouse'] ?? ''));
                        foreach (($dGPF['items'] ?? []) as $lnPF) {
                            $fPF = (float)($lnPF['customFactor'] ?? $lnPF['factor'] ?? $lnPF['unitFactor'] ?? 1);
                            if ($fPF <= 0) $fPF = 1.0;
                            $qPF = (float)($lnPF['receivedBaseQty'] ?? $lnPF['customBaseQty'] ?? 0);
                            if ($qPF <= 0) $qPF = round((float)($lnPF['receivedQty'] ?? $lnPF['receiveQty'] ?? $lnPF['qtyReceived'] ?? $lnPF['qty'] ?? $lnPF['quantity'] ?? 0) * $fPF, 4);
                            if ($qPF <= 0) continue;
                            $whPF = trim((string)($lnPF['targetWarehouseId'] ?? $lnPF['warehouseId'] ?? $hWhPF)) ?: 'المستودع الرئيسي';
                            $idPF = trim((string)($lnPF['itemId'] ?? $lnPF['id'] ?? ''));
                            $nmPF = trim((string)($lnPF['name'] ?? $lnPF['itemName'] ?? ''));
                            $kPF = ($idPF !== '' ? $idPF : $nmPF) . '|' . $whPF;
                            if (!isset($needByKey[$kPF])) $needByKey[$kPF] = ['itemId' => $idPF, 'name' => $nmPF, 'wh' => $whPF, 'qty' => 0.0];
                            $needByKey[$kPF]['qty'] = round($needByKey[$kPF]['qty'] + $qPF, 4);
                        }
                    }
                    if (!empty($needByKey)) {
                        $allItPF = $pdo->prepare("SELECT frontend_id, data FROM items WHERE tenant_id = ?");
                        $allItPF->execute([$tenantId]);
                        $itemsPF = $allItPF->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($needByKey as $nd) {
                            foreach ($itemsPF as $ir) {
                                $idObj = json_decode((string)$ir['data'], true);
                                if (!is_array($idObj)) continue;
                                $m1 = ($nd['itemId'] !== '' && ((string)$ir['frontend_id'] === $nd['itemId'] || (string)($idObj['id'] ?? '') === $nd['itemId']));
                                $m2 = ($nd['name'] !== '' && trim((string)($idObj['name'] ?? '')) === $nd['name']);
                                if (!$m1 && !$m2) continue;
                                $avail = (isset($idObj['stock']) && is_array($idObj['stock']) && array_keys($idObj['stock']) !== range(0, count($idObj['stock']) - 1))
                                    ? (float)($idObj['stock'][$nd['wh']] ?? 0)
                                    : (float)($idObj['quantity'] ?? $idObj['stock'] ?? 0);
                                if (($avail - $nd['qty']) < -0.0001) {
                                    $linksPF[] = ['type' => 'عجز مخزني (بضاعة مباعة)', 'no' => $nd['name'] ?: $nd['itemId'], 'date' => '', 'detail' => "الرصيد الحالي ({$avail}) في ({$nd['wh']}) أقل من المستلم ({$nd['qty']}) — لا يمكن السحب بالسالب.", 'action_type' => 'hard_block'];
                                }
                                break;
                            }
                        }
                    }
                } catch (Throwable $eNegPF) {}
            }
            echo json_encode(['success' => true, 'ok' => empty($linksPF), 'kind' => empty($linksPF) ? 'ok' : 'linked_dependencies', 'reason' => $depPF['reason'] ?? '', 'linked_docs' => $linksPF], JSON_UNESCAPED_UNICODE);
            break;

        case 'atomic_unlink_and_delete_invoice':
            $reqA = is_array($rawInput) ? $rawInput : (json_decode($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'), true) ?: $_POST);
            $tbA = (($reqA['table'] ?? '') === 'purchase_invoices') ? 'purchase_invoices' : 'sales_invoices';
            $invA = trim((string)($reqA['invoiceNo'] ?? $reqA['id'] ?? ''));
            if ($invA === '') { echo json_encode(['success' => false, 'error' => 'رقم الفاتورة مطلوب'], JSON_UNESCAPED_UNICODE); exit; }
            $whoA = resolveAuthenticatedErpActor($pdo, (int)$tenantId);
            $actorA = (string)($whoA['actor'] ?? 'anonymous');
            if (empty($whoA['authenticated']) || (empty($whoA['is_admin']) && !erpGovUserHasGrant($pdo, (int)$tenantId, $actorA, $tbA, 'delete'))) {
                http_response_code(403);
                echo json_encode(['success' => false, 'governance_blocked' => true, 'error' => 'مرفوض: الحذف الذري وفك الارتباط يتطلب صلاحية الحذف أو المدير.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $stIA = $pdo->prepare("SELECT id, data FROM `{$tbA}` WHERE tenant_id = ? AND (invoice_no = ? OR frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
            $stIA->execute([$tenantId, $invA, $invA, $invA, $invA]);
            $rowIA = $stIA->fetch(PDO::FETCH_ASSOC);
            $oldIA = $rowIA ? (json_decode((string)$rowIA['data'], true) ?: []) : [];
            // 🛡️ Guard 1: Enforce Fiscal Period Lock on atomic delete (HTTP 403 clean JSON)
            $oldDateA = trim((string)($oldIA['date'] ?? $oldIA['invoiceDate'] ?? ''));
            if ($oldDateA !== '') {
                try {
                    assertFiscalPeriodOpen($pdo, (int)$tenantId, $oldDateA);
                } catch (Throwable $eFpA) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    http_response_code(403);
                    echo json_encode(['success' => false, 'governance_blocked' => true, 'kind' => 'fiscal_period_closed', 'error' => $eFpA->getMessage()], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
            // 🛡️ Guard 2: Hard-block if an active Sales/Purchase Return references this invoice (dedicated table + global_settings)
            $retTblA = ($tbA === 'purchase_invoices') ? 'purchase_returns' : 'sales_returns';
            $retKeyA = ($tbA === 'purchase_invoices') ? 'erp_purchase_returns_v1' : 'erp_sales_returns_v1';
            $blockIfReturn = function($dRetA, string $fallbackId) use ($invA) {
                if (!is_array($dRetA) || erpGovIsDeleted($dRetA) || !empty($dRetA['reversed'])) return;
                if (in_array($invA, [trim((string)($dRetA['originalInvoiceNo'] ?? '')), trim((string)($dRetA['originalInvoiceId'] ?? '')), trim((string)($dRetA['refInvoice'] ?? '')), trim((string)($dRetA['invoiceNo'] ?? ''))], true)) {
                    $retNoA = (string)($fallbackId ?: ($dRetA['returnNo'] ?? $dRetA['id'] ?? 'RET'));
                    http_response_code(403);
                    echo json_encode(['success' => false, 'governance_blocked' => true, 'error' => "مرفوض: يوجد مرتجع فعّال ({$retNoA}) مرتبط بالفاتورة — احذف المرتجع أولاً."], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            };
            try {
                $stRetA = $pdo->prepare("SELECT frontend_id, data FROM `{$retTblA}` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stRetA->execute([$tenantId]);
                while ($rRetA = $stRetA->fetch(PDO::FETCH_ASSOC)) $blockIfReturn(json_decode((string)$rRetA['data'], true), (string)$rRetA['frontend_id']);
            } catch (Throwable $eRetA) {}
            try {
                $gsKeysRetA = ((int)$tenantId === 1) ? ["t1_{$retKeyA}", $retKeyA] : ["t{$tenantId}_{$retKeyA}"];
                $phRetA = implode(',', array_fill(0, count($gsKeysRetA), '?'));
                $stGsRetA = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN ({$phRetA})");
                $stGsRetA->execute($gsKeysRetA);
                while ($gRetRow = $stGsRetA->fetch(PDO::FETCH_ASSOC)) {
                    $arrR = json_decode((string)$gRetRow['setting_value'], true);
                    if (is_array($arrR)) foreach ($arrR as $dRetA) $blockIfReturn($dRetA, (string)($dRetA['returnNo'] ?? $dRetA['id'] ?? ''));
                }
            } catch (Throwable $eGsRetA) {}
            // Block ONLY if a cheque is already cashed/collected
            try {
                $stChA = $pdo->prepare("SELECT id, frontend_id, data FROM checks WHERE tenant_id = ?");
                $stChA->execute([$tenantId]);
                while ($rChA = $stChA->fetch(PDO::FETCH_ASSOC)) {
                    $dChA = json_decode((string)$rChA['data'], true);
                    if (!is_array($dChA) || erpGovIsDeleted($dChA)) continue;
                    if (in_array($invA, [trim((string)($dChA['refInvoice'] ?? '')), trim((string)($dChA['sourceRef'] ?? '')), trim((string)($dChA['invoiceNo'] ?? ''))], true)) {
                        $stValA = strtolower(trim((string)($dChA['status'] ?? '')));
                        if (!in_array($stValA, ['', 'issued', 'pending', 'in_portfolio', 'في الخزينة', 'في الخزنة', 'تحت التحصيل', 'برسم التحصيل'], true)) {
                            http_response_code(403);
                            echo json_encode(['success' => false, 'governance_blocked' => true, 'error' => "مرفوض: يوجد شيك معالج/محصّل ({$dChA['status']}) مرتبط بالفاتورة — اعكس الشيك من دورة الشيكات أولاً."], JSON_UNESCAPED_UNICODE);
                            exit;
                        }
                        $pdo->prepare("DELETE FROM checks WHERE id = ? AND tenant_id = ?")->execute([$rChA['id'], $tenantId]);
                    }
                }
            } catch (Throwable $eChA) {}
            // Step 1 (LIFO): Reverse & delete all linked payment vouchers
            $oldLvA = trim((string)($oldIA['linkedFinancialVoucherNo'] ?? ''));
            $delVNosA = [];
            foreach (['single_receipts', 'single_payments', 'receipts', 'payments'] as $ftA) {
                try {
                    $stFA = $pdo->prepare("SELECT id, frontend_id, data FROM `{$ftA}` WHERE tenant_id = ?");
                    $stFA->execute([$tenantId]);
                    while ($rFA = $stFA->fetch(PDO::FETCH_ASSOC)) {
                        $dFA = json_decode((string)$rFA['data'], true);
                        if (!is_array($dFA)) continue;
                        $vNoA = trim((string)($rFA['frontend_id'] ?: ($dFA['voucherNo'] ?? $dFA['id'] ?? '')));
                        $refsA = [trim((string)($dFA['refInvoice'] ?? '')), trim((string)($dFA['againstInvoice'] ?? '')), trim((string)($dFA['linkedInvoice'] ?? ''))];
                        $stmtTxtA = trim((string)($dFA['statement'] ?? ''));
                        if (in_array($invA, $refsA, true) || ($oldLvA !== '' && $vNoA === $oldLvA) || ($stmtTxtA !== '' && strpos($stmtTxtA, '#' . $invA) !== false)) {
                            if (!erpGovIsDeleted($dFA)) {
                                try { applyInvoiceEffectsInDB($pdo, $tenantId, 'finance', ['deleted' => 1, 'id' => $vNoA], $dFA); } catch (Throwable $eEfA) {}
                            }
                            $pdo->prepare("DELETE FROM `{$ftA}` WHERE id = ? AND tenant_id = ?")->execute([$rFA['id'], $tenantId]);
                            if ($vNoA !== '') {
                                $delVNosA[] = $vNoA;
                                try { $pdo->prepare("DELETE FROM gl_entries WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.ref')) = ?)")->execute([$tenantId, $vNoA, $vNoA]); } catch (Throwable $eGlA) {}
                                try { $pdo->prepare("DELETE FROM sync_queue WHERE record_id = ?")->execute([$vNoA]); } catch (Throwable $eSqA) {}
                            }
                        }
                    }
                } catch (Throwable $eFtA) {}
            }
            // Step 2 (LIFO): Reverse & delete all linked warehouse GDNs / GRNs
            $delNotesA = []; $revItemsA = [];
            if ($tbA === 'sales_invoices') {
                $stGA = $pdo->prepare("SELECT id, frontend_id, data FROM delivery_notes WHERE tenant_id = ?");
                $stGA->execute([$tenantId]);
                while ($rGA = $stGA->fetch(PDO::FETCH_ASSOC)) {
                    $dGA = json_decode((string)$rGA['data'], true);
                    if (!is_array($dGA)) continue;
                    if (in_array($invA, [trim((string)($dGA['invoiceNo'] ?? '')), trim((string)($dGA['relatedInvoice'] ?? '')), trim((string)($dGA['sourceDocNo'] ?? '')), trim((string)($dGA['originalInvoiceId'] ?? ''))], true)) {
                        if (!erpGovIsDeleted($dGA) && strtolower((string)($dGA['status'] ?? '')) !== 'voided') {
                            foreach (($dGA['items'] ?? []) as $lnA) {
                                $qA = (float)($lnA['customBaseQty'] ?? $lnA['qty'] ?? $lnA['quantity'] ?? 0);
                                if ($qA > 0) $revItemsA[] = ['itemId' => (string)($lnA['itemId'] ?? $lnA['id'] ?? ''), 'name' => (string)($lnA['name'] ?? $lnA['itemName'] ?? ''), 'warehouseId' => (string)($lnA['warehouseId'] ?? ''), 'delta' => $qA];
                            }
                        }
                        $delNotesA[] = (string)($rGA['frontend_id'] ?: ($dGA['deliveryNo'] ?? $dGA['id'] ?? ''));
                        $pdo->prepare("DELETE FROM delivery_notes WHERE id = ? AND tenant_id = ?")->execute([$rGA['id'], $tenantId]);
                    }
                }
            } else {
                $stGRA = $pdo->prepare("SELECT id, invoice_no, frontend_id, data FROM purchase_invoices WHERE tenant_id = ? AND COALESCE(invoice_no, frontend_id, '') <> ? AND (COALESCE(invoice_no, frontend_id, '') LIKE 'GRN%' OR COALESCE(invoice_no, frontend_id, '') LIKE 'Z%' OR JSON_EXTRACT(data, '$.isGRN') = true)");
                $stGRA->execute([$tenantId, $invA]);
                while ($rGRA = $stGRA->fetch(PDO::FETCH_ASSOC)) {
                    $dGRA = json_decode((string)$rGRA['data'], true);
                    if (!is_array($dGRA)) continue;
                    if (in_array($invA, [trim((string)($dGRA['originalInvoiceId'] ?? '')), trim((string)($dGRA['originalInvoiceNo'] ?? '')), trim((string)($dGRA['relatedInvoice'] ?? '')), trim((string)($dGRA['parentInvoiceId'] ?? '')), trim((string)($dGRA['purchaseInvoiceNo'] ?? ''))], true)) {
                        if (!erpGovIsDeleted($dGRA) && strtolower((string)($dGRA['status'] ?? '')) !== 'cancelled') {
                            $hdrWhA = trim((string)($dGRA['targetWarehouseId'] ?? $dGRA['warehouseId'] ?? $dGRA['warehouse'] ?? ''));
                            foreach (($dGRA['items'] ?? []) as $lnA) {
                                $facA = (float)($lnA['customFactor'] ?? $lnA['factor'] ?? $lnA['unitFactor'] ?? 1);
                                if ($facA <= 0) $facA = 1.0;
                                $qA = (float)($lnA['receivedBaseQty'] ?? $lnA['customBaseQty'] ?? 0);
                                if ($qA <= 0) $qA = round((float)($lnA['receivedQty'] ?? $lnA['receiveQty'] ?? $lnA['qtyReceived'] ?? $lnA['qty'] ?? $lnA['quantity'] ?? 0) * $facA, 4);
                                $lnWhA = trim((string)($lnA['targetWarehouseId'] ?? $lnA['warehouseId'] ?? $hdrWhA));
                                if ($qA > 0) $revItemsA[] = ['itemId' => (string)($lnA['itemId'] ?? $lnA['id'] ?? ''), 'name' => (string)($lnA['name'] ?? $lnA['itemName'] ?? ''), 'warehouseId' => $lnWhA, 'delta' => -$qA];
                            }
                        }
                        $delNotesA[] = (string)($rGRA['invoice_no'] ?: ($dGRA['receiptNo'] ?? $dGRA['id'] ?? ''));
                        $pdo->prepare("DELETE FROM purchase_invoices WHERE id = ? AND tenant_id = ?")->execute([$rGRA['id'], $tenantId]);
                    }
                }
            }
            if (!empty($revItemsA)) {
                try {
                    $stItA = $pdo->prepare("SELECT id, frontend_id, data FROM items WHERE tenant_id = ?");
                    $stItA->execute([$tenantId]);
                    $allItA = $stItA->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($revItemsA as $rvA) {
                        foreach ($allItA as &$itRowA) {
                            $itDA = json_decode((string)$itRowA['data'], true);
                            if (!is_array($itDA)) continue;
                            $mIdA = ($rvA['itemId'] !== '' && ((string)$itRowA['frontend_id'] === $rvA['itemId'] || (string)($itDA['id'] ?? '') === $rvA['itemId']));
                            $mNmA = ($rvA['name'] !== '' && trim((string)($itDA['name'] ?? '')) === trim($rvA['name']));
                            if (!$mIdA && !$mNmA) continue;
                            if (isset($itDA['stock']) && is_array($itDA['stock'])) {
                                $isAssocA = count($itDA['stock']) > 0 && (array_keys($itDA['stock']) !== range(0, count($itDA['stock']) - 1));
                                $whKeyA = $rvA['warehouseId'] !== '' ? $rvA['warehouseId'] : 'المستودع الرئيسي';
                                if ($isAssocA) {
                                    $curWhQtyA = (float)($itDA['stock'][$whKeyA] ?? 0);
                                    if ($tbA === 'purchase_invoices' && (float)$rvA['delta'] < 0 && ($curWhQtyA + (float)$rvA['delta']) < -0.0001) {
                                        if ($pdo->inTransaction()) $pdo->rollBack();
                                        http_response_code(409);
                                        echo json_encode(['success' => false, 'governance_blocked' => true, 'error' => "مرفوض: لا يمكن سحب كمية (" . abs((float)$rvA['delta']) . ") من الصنف ({$rvA['name']}) في المخزن ({$whKeyA}) لأن الرصيد الحالي ({$curWhQtyA}) تم بيعه أو صرفه بالفعل!"], JSON_UNESCAPED_UNICODE);
                                        exit;
                                    }
                                    $itDA['stock'][$whKeyA] = round($curWhQtyA + (float)$rvA['delta'], 4);
                                    $totA = 0.0;
                                    foreach ($itDA['stock'] as $skA => $svA) if ($skA !== 'PENDING_RECEIPT' && is_numeric($svA)) $totA += (float)$svA;
                                    $itDA['currentStock'] = round($totA, 4);
                                    $itDA['quantity'] = $itDA['currentStock'];
                                } else {
                                    $itDA['quantity'] = round((float)($itDA['quantity'] ?? $itDA['currentStock'] ?? 0) + (float)$rvA['delta'], 4);
                                    $itDA['currentStock'] = $itDA['quantity'];
                                }
                            } else {
                                $curScQtyA = (float)($itDA['quantity'] ?? $itDA['stock'] ?? 0);
                                if ($tbA === 'purchase_invoices' && (float)$rvA['delta'] < 0 && ($curScQtyA + (float)$rvA['delta']) < -0.0001) {
                                    if ($pdo->inTransaction()) $pdo->rollBack();
                                    http_response_code(409);
                                    echo json_encode(['success' => false, 'governance_blocked' => true, 'error' => "مرفوض: لا يمكن سحب كمية (" . abs((float)$rvA['delta']) . ") من الصنف ({$rvA['name']}) لأن الرصيد الحالي ({$curScQtyA}) تم بيعه أو صرفه بالفعل!"], JSON_UNESCAPED_UNICODE);
                                    exit;
                                }
                                $itDA['quantity'] = round($curScQtyA + (float)$rvA['delta'], 4);
                                $itDA['stock'] = $itDA['quantity'];
                                $itDA['currentStock'] = $itDA['quantity'];
                            }
                            if ($rvA['warehouseId'] !== '') {
                                if (!isset($itDA['warehouseStock']) || !is_array($itDA['warehouseStock'])) $itDA['warehouseStock'] = [];
                                $itDA['warehouseStock'][$rvA['warehouseId']] = round((float)($itDA['warehouseStock'][$rvA['warehouseId']] ?? 0) + (float)$rvA['delta'], 4);
                            }
                            $itRowA['data'] = json_encode($itDA, JSON_UNESCAPED_UNICODE);
                            $pdo->prepare("UPDATE items SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([$itRowA['data'], $itRowA['id'], $tenantId]);
                            break;
                        }
                        unset($itRowA);
                    }
                } catch (Throwable $eRvA) {}
            }
            foreach ($delNotesA as $dnA) {
                if ($dnA === '') continue;
                try { $pdo->prepare("DELETE FROM stock_movements WHERE tenant_id = ? AND doc_no = ?")->execute([$tenantId, $dnA]); } catch (Throwable $eSmA) {}
            }
            // Step 3 (LIFO): Reverse invoice financial balance effects & permanently delete invoice
            if ($rowIA) {
                $delDocA = $oldIA; $delDocA['deleted'] = 1; $delDocA['isDeleted'] = true;
                try { applyInvoiceEffectsInDB($pdo, $tenantId, $tbA === 'purchase_invoices' ? 'purchase' : 'sales', $delDocA, $oldIA); } catch (Throwable $eDelA) {}
                $pdo->prepare("DELETE FROM `{$tbA}` WHERE tenant_id = ? AND (id = ? OR invoice_no = ? OR frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?)")->execute([$tenantId, $rowIA['id'], $invA, $invA, $invA, $invA]);
            } else {
                $pdo->prepare("DELETE FROM `{$tbA}` WHERE tenant_id = ? AND (invoice_no = ? OR frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?)")->execute([$tenantId, $invA, $invA, $invA, $invA]);
            }
            try {
                $pdo->prepare("DELETE FROM sync_queue WHERE entity_name = ? AND record_id = ?")->execute([$tbA, $invA]);
                $pdo->prepare("DELETE FROM stock_movements WHERE tenant_id = ? AND (doc_no = ? OR parent_no = ?)")->execute([$tenantId, $invA, $invA]);
                $pdo->prepare("DELETE FROM gl_entries WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.ref')) = ?)")->execute([$tenantId, $invA, $invA]);
            } catch (Throwable $eClA) {}
            logForensicAudit($pdo, (int)$tenantId, $actorA, 'ATOMIC_UNLINK_DELETE', $tbA, $invA, $oldIA, ['deleted' => true, 'deletedVouchers' => $delVNosA, 'deletedNotes' => $delNotesA]);
            echo json_encode(['success' => true, 'invoiceNo' => $invA, 'deletedVouchers' => array_values(array_unique($delVNosA)), 'deletedNotes' => array_values(array_unique($delNotesA))], JSON_UNESCAPED_UNICODE);
            break;

        case 'unlink_invoice_warehouse':
            $reqW = is_array($rawInput) ? $rawInput : (json_decode($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'), true) ?: $_POST);
            $tbW = (($reqW['table'] ?? '') === 'purchase_invoices') ? 'purchase_invoices' : 'sales_invoices';
            $invW = trim((string)($reqW['invoiceNo'] ?? $reqW['id'] ?? ''));
            if ($invW === '') { echo json_encode(['success' => false, 'error' => 'رقم الفاتورة مطلوب'], JSON_UNESCAPED_UNICODE); exit; }
            $whoW = resolveAuthenticatedErpActor($pdo, (int)$tenantId);
            $actorW = (string)($whoW['actor'] ?? 'anonymous');
            if (empty($whoW['authenticated']) || (empty($whoW['is_admin']) && !erpGovUserHasGrant($pdo, (int)$tenantId, $actorW, $tbW, 'edit'))) {
                http_response_code(403);
                echo json_encode(['success' => false, 'governance_blocked' => true, 'error' => 'مرفوض: إرجاع حركة المخزن يتطلب صلاحية التعديل أو المدير.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $delNotesW = []; $revItemsW = [];
            if ($tbW === 'sales_invoices') {
                $stGD = $pdo->prepare("SELECT id, frontend_id, data FROM delivery_notes WHERE tenant_id = ?");
                $stGD->execute([$tenantId]);
                while ($rGD = $stGD->fetch(PDO::FETCH_ASSOC)) {
                    $dGD = json_decode((string)$rGD['data'], true);
                    if (!is_array($dGD)) continue;
                    if (in_array($invW, [trim((string)($dGD['invoiceNo'] ?? '')), trim((string)($dGD['relatedInvoice'] ?? '')), trim((string)($dGD['sourceDocNo'] ?? '')), trim((string)($dGD['originalInvoiceId'] ?? ''))], true)) {
                        if (!erpGovIsDeleted($dGD) && strtolower((string)($dGD['status'] ?? '')) !== 'voided') {
                            foreach (($dGD['items'] ?? []) as $lnW) {
                                $qW = (float)($lnW['customBaseQty'] ?? $lnW['qty'] ?? $lnW['quantity'] ?? 0);
                                if ($qW > 0) $revItemsW[] = ['itemId' => (string)($lnW['itemId'] ?? $lnW['id'] ?? ''), 'name' => (string)($lnW['name'] ?? $lnW['itemName'] ?? ''), 'warehouseId' => (string)($lnW['warehouseId'] ?? ''), 'delta' => $qW];
                            }
                        }
                        $delNotesW[] = (string)($rGD['frontend_id'] ?: ($dGD['deliveryNo'] ?? $dGD['id'] ?? ''));
                        $pdo->prepare("DELETE FROM delivery_notes WHERE id = ? AND tenant_id = ?")->execute([$rGD['id'], $tenantId]);
                    }
                }
            } else {
                $stGR = $pdo->prepare("SELECT id, invoice_no, frontend_id, data FROM purchase_invoices WHERE tenant_id = ? AND COALESCE(invoice_no, frontend_id, '') <> ? AND (COALESCE(invoice_no, frontend_id, '') LIKE 'GRN%' OR COALESCE(invoice_no, frontend_id, '') LIKE 'Z%' OR JSON_EXTRACT(data, '$.isGRN') = true)");
                $stGR->execute([$tenantId, $invW]);
                while ($rGR = $stGR->fetch(PDO::FETCH_ASSOC)) {
                    $dGR = json_decode((string)$rGR['data'], true);
                    if (!is_array($dGR)) continue;
                    if (in_array($invW, [trim((string)($dGR['originalInvoiceId'] ?? '')), trim((string)($dGR['originalInvoiceNo'] ?? '')), trim((string)($dGR['relatedInvoice'] ?? '')), trim((string)($dGR['parentInvoiceId'] ?? '')), trim((string)($dGR['purchaseInvoiceNo'] ?? ''))], true)) {
                        if (!erpGovIsDeleted($dGR) && strtolower((string)($dGR['status'] ?? '')) !== 'cancelled') {
                            foreach (($dGR['items'] ?? []) as $lnW) {
                                $qW = (float)($lnW['customBaseQty'] ?? $lnW['quantity'] ?? $lnW['qty'] ?? 0);
                                if ($qW > 0) $revItemsW[] = ['itemId' => (string)($lnW['itemId'] ?? $lnW['id'] ?? ''), 'name' => (string)($lnW['name'] ?? $lnW['itemName'] ?? ''), 'warehouseId' => (string)($lnW['warehouseId'] ?? ''), 'delta' => -$qW];
                            }
                        }
                        $delNotesW[] = (string)($rGR['invoice_no'] ?: ($dGR['receiptNo'] ?? $dGR['id'] ?? ''));
                        $pdo->prepare("DELETE FROM purchase_invoices WHERE id = ? AND tenant_id = ?")->execute([$rGR['id'], $tenantId]);
                    }
                }
            }
            foreach ($revItemsW as $rvW) {
                try {
                    $stItW = $pdo->prepare("SELECT id, data FROM items WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?) LIMIT 1");
                    $stItW->execute([$tenantId, $rvW['itemId'], $rvW['name']]);
                    if ($rItW = $stItW->fetch(PDO::FETCH_ASSOC)) {
                        $itDW = json_decode((string)$rItW['data'], true) ?: [];
                        $whKeyW = $rvW['warehouseId'] ?: 'wh-001';
                        if (isset($itDW['stock']) && is_array($itDW['stock'])) {
                            $itDW['stock'][$whKeyW] = max(0, (float)($itDW['stock'][$whKeyW] ?? 0) + (float)$rvW['delta']);
                            $totStW = 0.0; foreach ($itDW['stock'] as $kSt => $vSt) { if ($kSt !== 'PENDING_RECEIPT') $totStW += (float)$vSt; }
                            $itDW['currentStock'] = $totStW; $itDW['quantity'] = $totStW;
                        }
                        $pdo->prepare("UPDATE items SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([json_encode($itDW, JSON_UNESCAPED_UNICODE), $rItW['id'], $tenantId]);
                    }
                } catch (Throwable $eItW) {}
            }
            $stIW = $pdo->prepare("SELECT id, data FROM `{$tbW}` WHERE tenant_id = ? AND (invoice_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
            $stIW->execute([$tenantId, $invW, $invW, $invW]);
            $rowIW = $stIW->fetch(PDO::FETCH_ASSOC);
            $newIW = $rowIW ? (json_decode((string)$rowIW['data'], true) ?: []) : [];
            if ($rowIW) {
                $oldIW = $newIW;
                if ($tbW === 'sales_invoices') {
                    $newIW['isDelivered'] = false; $newIW['deliveryStatus'] = 'pending'; $newIW['status'] = 'pending_delivery';
                    if (!empty($newIW['items']) && is_array($newIW['items'])) { foreach ($newIW['items'] as &$itLW) { $itLW['deliveredQty'] = 0; } unset($itLW); }
                } else {
                    $newIW['isReceived'] = false; $newIW['receiptStatus'] = 'pending';
                    if (!empty($newIW['items']) && is_array($newIW['items'])) { foreach ($newIW['items'] as &$itLW) { $itLW['receivedQty'] = 0; } unset($itLW); }
                }
                $pdo->prepare("UPDATE `{$tbW}` SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([json_encode($newIW, JSON_UNESCAPED_UNICODE), $rowIW['id'], $tenantId]);
                logForensicAudit($pdo, (int)$tenantId, $actorW, 'UNLINK_WAREHOUSE', $tbW, $invW, $oldIW, $newIW);
            }
            echo json_encode(['success' => true, 'invoiceNo' => $invW, 'deletedNotes' => array_values(array_unique(array_filter($delNotesW))), 'reversedItems' => $revItemsW, 'record' => $newIW], JSON_UNESCAPED_UNICODE);
            break;

        case 'check_git_version':
            $gitHead = trim(@shell_exec('git rev-parse HEAD') ?: 'unknown');
            $gitLog = trim(@shell_exec('git log -n 1 --oneline') ?: 'unknown');
            $suitePath = __DIR__ . '/../mobile_erp_global_suite.html';
            $suiteContent = file_exists($suitePath) ? file_get_contents($suitePath) : '';
            echo json_encode([
                'success' => true,
                'git_head' => $gitHead,
                'git_log' => $gitLog,
                'suite_exists' => file_exists($suitePath),
                'suite_size' => strlen($suiteContent),
                'suite_has_pos' => strpos($suiteContent, 'SuiteSalesPOS') !== false,
                'suite_has_calc' => strpos($suiteContent, 'suiteSmartCalcModal') !== false,
                'has_cost_center_top' => strpos($suiteContent, 'suiteCostCenterDisplayName') !== false,
                'has_cost_center_search' => strpos($suiteContent, 'suiteCostCenterSearchModal') !== false,
                'has_customer_search' => strpos($suiteContent, 'suiteCustomerSearchModal') !== false,
                'has_warehouse_search' => strpos($suiteContent, 'suiteWarehouseSearchModal') !== false,
                'has_item_search' => strpos($suiteContent, 'suiteItemSearchModal') !== false,
                'has_dual_balance' => strpos($suiteContent, 'suiteCustBalForeign') !== false,
                'has_statement_btn' => strpos($suiteContent, 'btnCustStatementDirect') !== false,
                'has_checks_payment' => strpos($suiteContent, 'suitePayBtnCheck') !== false,
                'server_time' => date('Y-m-d H:i:s')
            ], JSON_UNESCAPED_UNICODE);
            exit;

        // ═════════════════════════════════════════════════════════
        // 1A. ULTRA-LIGHTWEIGHT 2G NEXT NUMBERS (~350 bytes)
        // ═════════════════════════════════════════════════════════
        case 'get_next_numbers':
            echo json_encode([
                'success' => true,
                'tenant_id' => $tenantId,
                'server_time' => date('Y-m-d H:i:s'),
                'finance' => getFinanceSequence($pdo, $tenantId, false),
                'sales' => getSalesSequence($pdo, $tenantId, false),
                'purchase' => getPurchaseSequence($pdo, $tenantId, false),
                'delivery' => getDeliverySequence($pdo, $tenantId, false),
                'receipt' => getReceiptSequence($pdo, $tenantId, false),
                'journal' => getJournalSequence($pdo, $tenantId, false),
                'inventory' => getInventorySequence($pdo, $tenantId, 'I', false)
            ], JSON_UNESCAPED_UNICODE);
            break;

        // ═════════════════════════════════════════════════════════
        // 1B. FULL MIRROR STATUS & LATEST RECORDS
        // ═════════════════════════════════════════════════════════
        case 'get_mirror_status':
        default:
            $finSeq = getFinanceSequence($pdo, $tenantId, true);
            $salesSeq = getSalesSequence($pdo, $tenantId, true);
            $purSeq = getPurchaseSequence($pdo, $tenantId, true);
            $delSeq = getDeliverySequence($pdo, $tenantId, true);
            $recSeq = getReceiptSequence($pdo, $tenantId, true);
            $jvSeq = getJournalSequence($pdo, $tenantId, true);
            $invSeq = getInventorySequence($pdo, $tenantId, 'I', true);

            $rawItems = $pdo->query("SELECT data FROM items WHERE tenant_id = " . (int)$tenantId . " AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 100")->fetchAll(PDO::FETCH_COLUMN);
            $rawCusts = $pdo->query("SELECT data FROM customers WHERE tenant_id = " . (int)$tenantId . " AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 100")->fetchAll(PDO::FETCH_COLUMN);
            $rawWhs = $pdo->query("SELECT data FROM warehouses WHERE tenant_id = " . (int)$tenantId . " AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 50")->fetchAll(PDO::FETCH_COLUMN);

            $dbItems = array_values(array_filter(array_map('json_decode', $rawItems)));
            $dbCusts = array_values(array_filter(array_map('json_decode', $rawCusts)));
            $dbWhs = array_values(array_filter(array_map('json_decode', $rawWhs)));

            echo json_encode([
                'success' => true,
                'tenant_id' => $tenantId,
                'server_time' => date('Y-m-d H:i:s'),
                'finance' => $finSeq,
                'sales' => $salesSeq,
                'purchase' => $purSeq,
                'delivery' => $delSeq,
                'receipt' => $recSeq,
                'journal' => $jvSeq,
                'inventory' => $invSeq,
                'items' => $dbItems,
                'customers' => $dbCusts,
                'warehouses' => $dbWhs
            ], JSON_UNESCAPED_UNICODE);
            break;

        // ═════════════════════════════════════════════════════════
        // 2. SAVE SALES INVOICE (FROM MOBILE OR DESKTOP)
        // ═════════════════════════════════════════════════════════
        case 'save_sales_invoice':
            $data = is_array($rawInput) ? $rawInput : (json_decode($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'), true) ?: $_POST);
            if (!$data) {
                echo json_encode(['success' => false, 'error' => 'بيانات الفاتورة فارغة'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $isEdit = !empty($data['isEdit']) || !empty($data['deleted']) || !empty($data['isDeleted']);
            $isPureDelete = (!empty($data['deleted']) || !empty($data['isDeleted'])) && empty($data['wasSplit']);
            $idemKey = $isEdit ? '' : trim((string)($data['idempotencyKey'] ?? ($data['idempotency_key'] ?? ($data['client_draft_id'] ?? ''))));
            if ($idemKey !== '' && !$isEdit) {
                try {
                    $stmtIdem = $pdo->prepare("SELECT invoice_no, data FROM sales_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.idempotencyKey')) = ? LIMIT 1");
                    $stmtIdem->execute([$tenantId, $idemKey]);
                    $rowIdem = $stmtIdem->fetch(PDO::FETCH_ASSOC);
                    if ($rowIdem) {
                        $existRec = json_decode($rowIdem['data'], true) ?: [];
                        $existNo = $rowIdem['invoice_no'] ?: ($existRec['invoiceNo'] ?? '');
                        $updatedSeq = getSalesSequence($pdo, $tenantId);
                        echo json_encode([
                            'success' => true,
                            'idempotent' => true,
                            'message' => 'تم حفظ الفاتورة مسبقاً (منع التكرار)',
                            'invoiceNo' => $existNo,
                            'nextInvoiceNo' => $updatedSeq['nextInvoiceNo'],
                            'record' => $existRec
                        ], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                } catch (Exception $e) {}
            }

            $salesSeq = getSalesSequence($pdo, $tenantId);
            $invNo = trim($data['invoiceNo'] ?? ($data['id'] ?? ''));
            $originalOfflineId = '';
            if (!$isEdit && !$isPureDelete) {
                if (strpos($invNo, 'أوفلاين') !== false || strpos($invNo, 'OFF-') !== false || strpos($invNo, 'offline') !== false) {
                    $originalOfflineId = $invNo;
                    $data['offline_id'] = $invNo;
                    $invNo = $salesSeq['nextInvoiceNo'];
                } elseif (empty($invNo) || strpos($invNo, 'undefined') !== false || $invNo === 'new' || $invNo === 'SAL-NEW' || $invNo === 'S26101012' || preg_match('/^S\d{4}\d{5,}$/i', $invNo) || preg_match('/^S\d{10,}$/i', $invNo)) {
                    $invNo = $salesSeq['nextInvoiceNo'];
                }
            }

            // Check if exists
            $stmtCheck = $pdo->prepare("SELECT id, data FROM sales_invoices WHERE tenant_id = ? AND (invoice_no = ? OR frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
            $stmtCheck->execute([$tenantId, $invNo, $invNo, $invNo, $invNo]);
            $existingRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            $existingId = $existingRow ? $existingRow['id'] : false;
            $oldData = ($existingRow && !empty($existingRow['data'])) ? (json_decode($existingRow['data'], true) ?: null) : null;

            // If this is a new invoice (not an explicit edit or split) and the number was already taken by another device (e.g. Laptop), assign the next sequential number
            if ($existingId && !$isEdit && empty($data['isSplit']) && empty($data['wasSplit']) && strpos((string)$invNo, '/') === false) {
                $invNo = function_exists('nextAtomicDocNumber') ? nextAtomicDocNumber($pdo, (int)$tenantId, 'sale', (int)($salesSeq['maxSeq'] ?? 0)) : $salesSeq['nextInvoiceNo'];
                $existingId = false;
                $oldData = null;
            }
            if (!$isPureDelete && function_exists('syncAtomicDocSeq')) syncAtomicDocSeq($pdo, (int)$tenantId, 'sale', (string)$invNo);

            $data['invoiceNo'] = $invNo;
            $data['id'] = $invNo;
            if ($idemKey !== '') $data['idempotencyKey'] = $idemKey;
            $data['updatedAt'] = date('Y-m-d H:i:s');
            if (empty($data['date'])) $data['date'] = date('Y-m-d');
            $data = normalizeInvoiceRecord($data, 'sales', $invNo);
            $dateVal = $data['date'];

            $custName = $data['customerName'] ?? ($data['customer_name'] ?? 'عميل نقدي');
            $totalVal = (float)($data['grandTotal'] ?? ($data['total'] ?? ($data['netTotal'] ?? ($data['subTotal'] ?? 0))));
            $statusVal = $data['status'] ?? ($data['saleType'] ?? 'completed');
            $currencyVal = $data['currency'] ?? 'SDG';
            $rateVal = (float)($data['exchangeRate'] ?? ($data['rate'] ?? 1.0));
            $userVal = $data['createdBy'] ?? 'user';

            $data['customerId'] = $data['customerId'] ?? $custName;
            $data['customerName'] = $custName;
            $data['netTotal'] = $totalVal;
            $data['total'] = $totalVal;
            $data['grandTotal'] = $totalVal;
            $data['status'] = $statusVal;
            $data['currency'] = $currencyVal;
            $data['exchangeRate'] = $rateVal;
            $data['createdBy'] = $userVal;
            $data['deleted'] = (!empty($data['deleted']) || !empty($data['isDeleted']) || !empty($data['wasSplit'])) ? 1 : 0;

            if ($existingId) {
                $oldSDate = trim((string)($oldData['date'] ?? ($oldData['invoiceDate'] ?? '')));
                if ($oldSDate !== '') {
                    try { assertFiscalPeriodOpen($pdo, (int)$tenantId, $oldSDate); } catch (Throwable $eFpS) {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                        http_response_code(403);
                        echo json_encode(['success' => false, 'governance_blocked' => true, 'kind' => 'fiscal_period_closed', 'error' => $eFpS->getMessage()], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                }
                __msGovGate($pdo, (int)$tenantId, 'sales_invoices', $oldData, $data, (string)$invNo);
            }
            if ($existingId || !$isPureDelete) applyInvoiceEffectsInDB($pdo, $tenantId, 'sales', $data, $oldData);
            $jsonRecord = json_encode($data, JSON_UNESCAPED_UNICODE);

            $deletedCount = 0;
            if ($isPureDelete) {
                $stDelAllS = $pdo->prepare("DELETE FROM sales_invoices WHERE tenant_id = ? AND (id = ? OR invoice_no = ? OR frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?)");
                $stDelAllS->execute([$tenantId, $existingId ?: 0, $invNo, $invNo, $invNo, $invNo]);
                $deletedCount = $stDelAllS->rowCount();
                try {
                    $pdo->prepare("DELETE FROM sync_queue WHERE entity_name = 'sales_invoices' AND record_id = ?")->execute([$invNo]);
                    $pdo->prepare("DELETE FROM single_receipts WHERE tenant_id = ? AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.refInvoice')) = ?")->execute([$tenantId, $invNo]);
                    $pdo->prepare("DELETE FROM single_payments WHERE tenant_id = ? AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.refInvoice')) = ?")->execute([$tenantId, $invNo]);
                    $pdo->prepare("DELETE FROM checks WHERE tenant_id = ? AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.refInvoice')) = ?")->execute([$tenantId, $invNo]);
                    $pdo->prepare("DELETE FROM stock_movements WHERE tenant_id = ? AND (doc_no = ? OR parent_no = ?)")->execute([$tenantId, $invNo, $invNo]);
                    $pdo->prepare("DELETE FROM gl_entries WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.ref')) = ?)")->execute([$tenantId, $invNo, $invNo]);
                } catch (Throwable $eDelClean) {}
            } elseif ($existingId) {
                $newPaidS = (float)($data['paidAmount'] ?? $data['downPayment'] ?? 0) + (float)($data['cashAmount'] ?? 0);
                $hasBtS = !empty($data['bankTransfers']) && is_array($data['bankTransfers']) && array_sum(array_map(static fn($b) => (float)($b['amount'] ?? 0), $data['bankTransfers'])) > 0.001;
                $hasChS = !empty($data['cheques']) && is_array($data['cheques']) && array_sum(array_map(static fn($c) => (float)($c['amount'] ?? 0), $data['cheques'])) > 0.001;
                if ($newPaidS <= 0.001 && !$hasBtS && !$hasChS) {
                    $oldLvS = trim((string)($oldData['linkedFinancialVoucherNo'] ?? ''));
                    foreach (['single_receipts', 'single_payments', 'receipts', 'payments'] as $ftZeroS) {
                        try {
                            $stZS = $pdo->prepare("SELECT id, frontend_id, data FROM `{$ftZeroS}` WHERE tenant_id = ?");
                            $stZS->execute([$tenantId]);
                            while ($rZS = $stZS->fetch(PDO::FETCH_ASSOC)) {
                                $dZS = json_decode((string)$rZS['data'], true);
                                if (!is_array($dZS)) continue;
                                $vZS = trim((string)($rZS['frontend_id'] ?: ($dZS['voucherNo'] ?? $dZS['id'] ?? '')));
                                $refsZS = [trim((string)($dZS['refInvoice'] ?? '')), trim((string)($dZS['againstInvoice'] ?? '')), trim((string)($dZS['linkedInvoice'] ?? ''))];
                                $stTxtZS = trim((string)($dZS['statement'] ?? ''));
                                if (in_array($invNo, $refsZS, true) || ($oldLvS !== '' && $vZS === $oldLvS) || ($stTxtZS !== '' && strpos($stTxtZS, '#' . $invNo) !== false)) {
                                    $pdo->prepare("DELETE FROM `{$ftZeroS}` WHERE id = ? AND tenant_id = ?")->execute([$rZS['id'], $tenantId]);
                                    if ($vZS !== '') { try { $pdo->prepare("DELETE FROM gl_entries WHERE tenant_id = ? AND (ref_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.ref')) = ?)")->execute([$tenantId, $vZS, $vZS]); } catch (Throwable $eGlZ) {} }
                                }
                            }
                        } catch (Throwable $eZeroS) {}
                    }
                    try { $pdo->prepare("DELETE FROM checks WHERE tenant_id = ? AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.refInvoice')) = ?")->execute([$tenantId, $invNo]); } catch (Throwable $eZeroCS) {}
                    __msZeroAllInvoicePaymentFields($data);
                    $jsonRecord = json_encode($data, JSON_UNESCAPED_UNICODE);
                }
                $stmtUp = $pdo->prepare("UPDATE sales_invoices SET invoice_no = ?, data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                $stmtUp->execute([$invNo, $jsonRecord, $existingId, $tenantId]);
            } else {
                $stmtIns = $pdo->prepare("INSERT INTO sales_invoices (tenant_id, invoice_no, data, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                $stmtIns->execute([$tenantId, $invNo, $jsonRecord]);
            }

            // Sync queue (NEVER write a phantom sync_queue entry for pure deletes!)
            if (!$isPureDelete) {
                try {
                    $syncId = $idemKey !== '' ? $idemKey : ('sync-' . bin2hex(random_bytes(6)));
                    $stmtSync = $pdo->prepare("INSERT INTO sync_queue (id, entity_name, record_id, operation, payload, status, created_at, synced_at) VALUES (?, 'sales_invoices', ?, ?, ?, 'SYNCED', NOW(), NOW()) ON DUPLICATE KEY UPDATE record_id = VALUES(record_id), status = 'SYNCED', synced_at = NOW()");
                    $stmtSync->execute([$syncId, $invNo, $existingId ? 'UPDATE' : 'INSERT', $jsonRecord]);
                } catch (Throwable $e) {}
            }

            __msTouchStockLedger($pdo, (int)$tenantId);
            if (!$isPureDelete) {
                __msDispatchTransactionWhatsApp($pdo, (int)$tenantId, 'sales_invoices', (string)$invNo, $data, is_array($oldData ?? null) ? $oldData : null);
            }
            $updatedSeq = getSalesSequence($pdo, $tenantId);
            echo json_encode([
                'success' => true,
                'deleted' => $isPureDelete,
                'deletedCount' => $deletedCount,
                'message' => $isPureDelete ? 'تم حذف فاتورة المبيعات نهائياً من قاعدة البيانات' : 'تم حفظ فاتورة المبيعات في قاعدة البيانات بنجاح',
                'invoiceNo' => $invNo,
                'original_offline_id' => $originalOfflineId,
                'nextInvoiceNo' => $updatedSeq['nextInvoiceNo'],
                'record' => $data
            ], JSON_UNESCAPED_UNICODE);
            break;

        // ═════════════════════════════════════════════════════════
        // 3. SAVE SALES SPLIT / INSTALLMENTS (تقسيم مبيعات وجدولة أقساط)
        // ═════════════════════════════════════════════════════════
        case 'save_sales_split':
            $raw = ($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'));
            $data = json_decode($raw, true) ?: $_POST;
            if (!$data) {
                echo json_encode(['success' => false, 'error' => 'بيانات تقسيم المبيعات فارغة'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $idemKey = trim((string)($data['idempotencyKey'] ?? ($data['idempotency_key'] ?? '')));
            if ($idemKey !== '') {
                $stIdem = $pdo->prepare("SELECT invoice_no, data FROM sales_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.idempotencyKey')) = ? LIMIT 1");
                $stIdem->execute([$tenantId, $idemKey]);
                if ($rId = $stIdem->fetch(PDO::FETCH_ASSOC)) {
                    echo json_encode(['success' => true, 'idempotent' => true, 'invoiceNo' => $rId['invoice_no'], 'record' => json_decode((string)$rId['data'], true)], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                $data['idempotencyKey'] = $idemKey;
            }

            $salesSeq = getSalesSequence($pdo, $tenantId);
            $invNo = trim($data['invoiceNo'] ?? ($data['id'] ?? ''));
            if (empty($invNo) || $invNo === 'new' || strpos($invNo, 'أوفلاين') !== false || strpos($invNo, 'OFF-') !== false) {
                $invNo = $salesSeq['nextInvoiceNo'];
            }
            $data['invoiceNo'] = $invNo;
            $data['id'] = $invNo;
            $data['isSplit'] = true;
            $data['saleType'] = 'split';
            $data['status'] = $data['status'] ?? 'split';
            $data['deliveryStatus'] = $data['deliveryStatus'] ?? (!empty($data['isDelivered']) ? 'delivered' : 'pending_delivery');
            $data['date'] = $data['date'] ?? date('Y-m-d');
            $data['updatedAt'] = date('Y-m-d H:i:s');
            $data = normalizeInvoiceRecord($data, 'sales', $invNo);

            $custName = $data['customerName'] ?? ($data['customer_name'] ?? 'عميل تجزئة');
            $totalVal = (float)($data['grandTotal'] ?? ($data['total'] ?? ($data['netTotal'] ?? 0)));
            $paidVal = (float)($data['paidAmount'] ?? ($data['downPayment'] ?? 0));
            $remainingVal = $totalVal - $paidVal;
            $data['remainingBalance'] = $remainingVal;
            $data['customerId'] = $data['customerId'] ?? $custName;
            $data['customerName'] = $custName;
            $data['netTotal'] = $totalVal;
            $data['total'] = $totalVal;
            $data['grandTotal'] = $totalVal;
            $data['deleted'] = 0;

            $stmtCheck = $pdo->prepare("SELECT id, data FROM sales_invoices WHERE tenant_id = ? AND (invoice_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ?) LIMIT 1");
            $stmtCheck->execute([$tenantId, $invNo, $invNo]);
            $existingRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            $existingId = $existingRow ? $existingRow['id'] : false;
            $oldData = ($existingRow && !empty($existingRow['data'])) ? (json_decode($existingRow['data'], true) ?: null) : null;

            if ($existingId) __msGovGate($pdo, (int)$tenantId, 'sales_invoices', $oldData, $data, (string)$invNo);
            applyInvoiceEffectsInDB($pdo, $tenantId, 'sales_split', $data, $oldData);
            $jsonRecord = json_encode($data, JSON_UNESCAPED_UNICODE);

            if ($existingId) {
                $stmtUp = $pdo->prepare("UPDATE sales_invoices SET invoice_no = ?, data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                $stmtUp->execute([$invNo, $jsonRecord, $existingId, $tenantId]);
            } else {
                $stmtIns = $pdo->prepare("INSERT INTO sales_invoices (tenant_id, invoice_no, data, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                $stmtIns->execute([$tenantId, $invNo, $jsonRecord]);
            }

            __msTouchStockLedger($pdo, (int)$tenantId);
            __msDispatchTransactionWhatsApp($pdo, (int)$tenantId, 'sales_invoices', (string)$invNo, $data, is_array($oldData ?? null) ? $oldData : null);
            $updatedSeq = getSalesSequence($pdo, $tenantId);
            echo json_encode([
                'success' => true,
                'message' => 'تم حفظ واعتماد فاتورة تقسيم المبيعات وجدولة الأقساط بنجاح',
                'invoiceNo' => $invNo,
                'nextInvoiceNo' => $updatedSeq['nextInvoiceNo'],
                'remaining' => $remainingVal,
                'record' => $data
            ], JSON_UNESCAPED_UNICODE);
            break;

        // ═════════════════════════════════════════════════════════
        // 4. SAVE PURCHASE INVOICE (FROM MOBILE OR DESKTOP)
        // ═════════════════════════════════════════════════════════
        case 'save_purchase_invoice':
            $data = is_array($rawInput) ? $rawInput : (json_decode($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'), true) ?: $_POST);
            if (!$data) {
                echo json_encode(['success' => false, 'error' => 'بيانات فاتورة الشراء فارغة'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $isEdit = !empty($data['isEdit']) || !empty($data['deleted']) || !empty($data['isDeleted']);
            $isPureDelete = (!empty($data['deleted']) || !empty($data['isDeleted'])) && empty($data['wasSplit']);
            $idemKey = $isEdit ? '' : trim((string)($data['idempotencyKey'] ?? ($data['idempotency_key'] ?? ($data['client_draft_id'] ?? ''))));
            if ($idemKey !== '' && !$isEdit) {
                try {
                    $stmtIdem = $pdo->prepare("SELECT invoice_no, data FROM purchase_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.idempotencyKey')) = ? LIMIT 1");
                    $stmtIdem->execute([$tenantId, $idemKey]);
                    $rowIdem = $stmtIdem->fetch(PDO::FETCH_ASSOC);
                    if ($rowIdem) {
                        $existRec = json_decode($rowIdem['data'], true) ?: [];
                        $existNo = $rowIdem['invoice_no'] ?: ($existRec['invoiceNo'] ?? '');
                        $existRec = normalizeInvoiceRecord($existRec, 'purchase', $existNo);
                        $updatedSeq = getPurchaseSequence($pdo, $tenantId);
                        echo json_encode([
                            'success' => true,
                            'idempotent' => true,
                            'message' => 'تم حفظ فاتورة المشتريات مسبقاً (منع التكرار)',
                            'invoiceNo' => $existNo,
                            'nextPurchaseNo' => $updatedSeq['nextPurchaseNo'],
                            'record' => $existRec
                        ], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                } catch (Throwable $e) {}
            }

            $purSeq = getPurchaseSequence($pdo, $tenantId);
            $purNo = trim($data['invoiceNo'] ?? ($data['id'] ?? ''));
            $isEdit = !empty($data['isEdit']) || !empty($data['deleted']) || !empty($data['isDeleted']);
            $originalOfflineId = '';
            if (!$isEdit && !$isPureDelete) {
                if (strpos($purNo, 'أوفلاين') !== false || strpos($purNo, 'OFF-') !== false || strpos($purNo, 'offline') !== false) {
                    $originalOfflineId = $purNo;
                    $data['offline_id'] = $purNo;
                    $purNo = $purSeq['nextPurchaseNo'];
                } elseif (empty($purNo) || strpos($purNo, 'undefined') !== false || $purNo === 'new' || $purNo === 'P26100045' || preg_match('/^P\d{4}\d{5,}$/i', $purNo) || preg_match('/^P\d{10,}$/i', $purNo)) {
                    $purNo = $purSeq['nextPurchaseNo'];
                }
            }

            $stmtCheck = $pdo->prepare("SELECT id, data FROM purchase_invoices WHERE tenant_id = ? AND (invoice_no = ? OR frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
            $stmtCheck->execute([$tenantId, $purNo, $purNo, $purNo, $purNo]);
            $existingRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            $existingId = $existingRow ? $existingRow['id'] : false;
            $oldData = ($existingRow && !empty($existingRow['data'])) ? (json_decode($existingRow['data'], true) ?: null) : null;

            if ($existingId && !$isEdit) {
                $purNo = $purSeq['nextPurchaseNo'];
                $existingId = false;
                $oldData = null;
            }

            $data['invoiceNo'] = $purNo;
            $data['id'] = $purNo;
            if ($idemKey !== '') $data['idempotencyKey'] = $idemKey;
            $data['updatedAt'] = date('Y-m-d H:i:s');
            if (empty($data['date'])) $data['date'] = date('Y-m-d');
            $data = normalizeInvoiceRecord($data, 'purchase', $purNo);
            $dateVal = $data['date'];

            $suppName = $data['supplierName'] ?? ($data['supplier_name'] ?? 'مورد نقدي');
            $totalVal = (float)($data['grandTotal'] ?? ($data['total'] ?? ($data['netTotal'] ?? 0)));
            $statusVal = $data['status'] ?? 'completed';
            $currencyVal = $data['currency'] ?? 'SDG';
            $rateVal = (float)($data['exchangeRate'] ?? 1.0);
            $userVal = $data['createdBy'] ?? 'user';

            $data['supplierId'] = $data['supplierId'] ?? $suppName;
            $data['supplierName'] = $suppName;
            $data['netTotal'] = $totalVal;
            $data['total'] = $totalVal;
            $data['grandTotal'] = $totalVal;
            $data['status'] = $statusVal;
            $data['currency'] = $currencyVal;
            $data['exchangeRate'] = $rateVal;
            $data['createdBy'] = $userVal;
            $data['deleted'] = (!empty($data['deleted']) || !empty($data['isDeleted']) || !empty($data['wasSplit'])) ? 1 : 0;

            if ($existingId) {
                $oldPDate = trim((string)($oldData['date'] ?? ''));
                if ($oldPDate !== '') {
                    try { assertFiscalPeriodOpen($pdo, (int)$tenantId, $oldPDate); } catch (Throwable $eFpP) {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                        http_response_code(403);
                        echo json_encode(['success' => false, 'governance_blocked' => true, 'kind' => 'fiscal_period_closed', 'error' => $eFpP->getMessage()], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                }
                __msGovGate($pdo, (int)$tenantId, 'purchase_invoices', $oldData, $data, (string)$purNo);
            }
            if ($existingId || !$isPureDelete) applyInvoiceEffectsInDB($pdo, $tenantId, 'purchase', $data, $oldData);
            $jsonRecord = json_encode($data, JSON_UNESCAPED_UNICODE);

            $deletedCountP = 0;
            if ($isPureDelete) {
                $stDelAllP = $pdo->prepare("DELETE FROM purchase_invoices WHERE tenant_id = ? AND (id = ? OR invoice_no = ? OR frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?)");
                $stDelAllP->execute([$tenantId, $existingId ?: 0, $purNo, $purNo, $purNo, $purNo]);
                $deletedCountP = $stDelAllP->rowCount();
                try {
                    $pdo->prepare("DELETE FROM sync_queue WHERE entity_name = 'purchase_invoices' AND record_id = ?")->execute([$purNo]);
                    $pdo->prepare("DELETE FROM single_payments WHERE tenant_id = ? AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.refInvoice')) = ?")->execute([$tenantId, $purNo]);
                    $pdo->prepare("DELETE FROM single_receipts WHERE tenant_id = ? AND (JSON_UNQUOTE(JSON_EXTRACT(data, '$.refInvoice')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.originalReturnId')) = ?)")->execute([$tenantId, $purNo, $purNo]);
                    $pdo->prepare("DELETE FROM checks WHERE tenant_id = ? AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.refInvoice')) = ?")->execute([$tenantId, $purNo]);
                    $pdo->prepare("DELETE FROM stock_movements WHERE tenant_id = ? AND (doc_no = ? OR parent_no = ?)")->execute([$tenantId, $purNo, $purNo]);
                    $pdo->prepare("DELETE FROM gl_entries WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.ref')) = ?)")->execute([$tenantId, $purNo, $purNo]);
                    if (!empty($oldData['isReturn']) || !empty($data['isReturn'])) {
                        $pdo->prepare("DELETE FROM journal_vouchers WHERE tenant_id = ? AND (JSON_UNQUOTE(JSON_EXTRACT(data, '$.refNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.refId')) = ?)")->execute([$tenantId, $purNo, $purNo]);
                    }
                } catch (Throwable $eDelClean) {}
            } elseif ($existingId) {
                $newPaidP = (float)($data['paidAmount'] ?? $data['downPayment'] ?? 0) + (float)($data['cashAmount'] ?? 0);
                $hasBtP = !empty($data['bankTransfers']) && is_array($data['bankTransfers']) && array_sum(array_map(static fn($b) => (float)($b['amount'] ?? 0), $data['bankTransfers'])) > 0.001;
                $hasChP = !empty($data['cheques']) && is_array($data['cheques']) && array_sum(array_map(static fn($c) => (float)($c['amount'] ?? 0), $data['cheques'])) > 0.001;
                if ($newPaidP <= 0.001 && !$hasBtP && !$hasChP) {
                    $oldLvP = trim((string)($oldData['linkedFinancialVoucherNo'] ?? ''));
                    foreach (['single_payments', 'single_receipts', 'payments', 'receipts'] as $ftZeroP) {
                        try {
                            $stZP = $pdo->prepare("SELECT id, frontend_id, data FROM `{$ftZeroP}` WHERE tenant_id = ?");
                            $stZP->execute([$tenantId]);
                            while ($rZP = $stZP->fetch(PDO::FETCH_ASSOC)) {
                                $dZP = json_decode((string)$rZP['data'], true);
                                if (!is_array($dZP)) continue;
                                $vZP = trim((string)($rZP['frontend_id'] ?: ($dZP['voucherNo'] ?? $dZP['id'] ?? '')));
                                $refsZP = [trim((string)($dZP['refInvoice'] ?? '')), trim((string)($dZP['againstInvoice'] ?? '')), trim((string)($dZP['linkedInvoice'] ?? ''))];
                                $stTxtZP = trim((string)($dZP['statement'] ?? ''));
                                if (in_array($purNo, $refsZP, true) || ($oldLvP !== '' && $vZP === $oldLvP) || ($stTxtZP !== '' && strpos($stTxtZP, '#' . $purNo) !== false)) {
                                    $pdo->prepare("DELETE FROM `{$ftZeroP}` WHERE id = ? AND tenant_id = ?")->execute([$rZP['id'], $tenantId]);
                                    if ($vZP !== '') { try { $pdo->prepare("DELETE FROM gl_entries WHERE tenant_id = ? AND (ref_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.ref')) = ?)")->execute([$tenantId, $vZP, $vZP]); } catch (Throwable $eGlZP) {} }
                                }
                            }
                        } catch (Throwable $eZeroP) {}
                    }
                    try { $pdo->prepare("DELETE FROM checks WHERE tenant_id = ? AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.refInvoice')) = ?")->execute([$tenantId, $purNo]); } catch (Throwable $eZeroCP) {}
                    __msZeroAllInvoicePaymentFields($data);
                    $jsonRecord = json_encode($data, JSON_UNESCAPED_UNICODE);
                }
                $stmtUp = $pdo->prepare("UPDATE purchase_invoices SET invoice_no = ?, data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                $stmtUp->execute([$purNo, $jsonRecord, $existingId, $tenantId]);
            } else {
                $stmtIns = $pdo->prepare("INSERT INTO purchase_invoices (tenant_id, invoice_no, data, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                $stmtIns->execute([$tenantId, $purNo, $jsonRecord]);
            }

            if (!$isPureDelete) {
                try {
                    $syncId = $idemKey !== '' ? $idemKey : ('sync-' . bin2hex(random_bytes(6)));
                    $stmtSync = $pdo->prepare("INSERT INTO sync_queue (id, entity_name, record_id, operation, payload, status, created_at, synced_at) VALUES (?, 'purchase_invoices', ?, ?, ?, 'SYNCED', NOW(), NOW()) ON DUPLICATE KEY UPDATE record_id = VALUES(record_id), status = 'SYNCED', synced_at = NOW()");
                    $stmtSync->execute([$syncId, $purNo, $existingId ? 'UPDATE' : 'INSERT', $jsonRecord]);
                } catch (Throwable $e) {}
                if (function_exists('syncAtomicDocSeq')) syncAtomicDocSeq($pdo, (int)$tenantId, 'purchase', (string)$purNo);
            }
            __msTouchStockLedger($pdo, (int)$tenantId);
            if (!$isPureDelete) {
                __msDispatchTransactionWhatsApp($pdo, (int)$tenantId, 'purchase_invoices', (string)$purNo, $data, is_array($oldData ?? null) ? $oldData : null);
            }
            $updatedSeq = getPurchaseSequence($pdo, $tenantId);
            echo json_encode([
                'success' => true,
                'deleted' => $isPureDelete,
                'deletedCount' => $deletedCountP,
                'message' => $isPureDelete ? 'تم حذف فاتورة المشتريات نهائياً من قاعدة البيانات' : 'تم حفظ فاتورة المشتريات في قاعدة البيانات بنجاح',
                'invoiceNo' => $purNo,
                'original_offline_id' => $originalOfflineId,
                'nextPurchaseNo' => $updatedSeq['nextPurchaseNo'],
                'record' => $data
            ], JSON_UNESCAPED_UNICODE);
            break;

        // ═════════════════════════════════════════════════════════
        // 4B. SAVE PURCHASE SPLIT / INSTALLMENTS (تقسيم مشتريات وجدولة دفعات المورد)
        // ═════════════════════════════════════════════════════════
        case 'save_purchase_split':
            $raw = ($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'));
            $data = json_decode($raw, true) ?: $_POST;
            if (!$data) {
                echo json_encode(['success' => false, 'error' => 'بيانات تقسيم المشتريات فارغة'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $idemKey = trim((string)($data['idempotencyKey'] ?? ($data['idempotency_key'] ?? '')));
            if ($idemKey !== '') {
                $stIdem = $pdo->prepare("SELECT invoice_no, data FROM purchase_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.idempotencyKey')) = ? LIMIT 1");
                $stIdem->execute([$tenantId, $idemKey]);
                if ($rId = $stIdem->fetch(PDO::FETCH_ASSOC)) {
                    echo json_encode(['success' => true, 'idempotent' => true, 'invoiceNo' => $rId['invoice_no'], 'record' => json_decode((string)$rId['data'], true)], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                $data['idempotencyKey'] = $idemKey;
            }

            $purSeq = getPurchaseSequence($pdo, $tenantId);
            $purNo = trim($data['invoiceNo'] ?? ($data['id'] ?? ''));
            if (empty($purNo) || $purNo === 'new' || strpos($purNo, 'أوفلاين') !== false || strpos($purNo, 'OFF-') !== false) {
                $purNo = $purSeq['nextPurchaseNo'];
            }
            $data['invoiceNo'] = $purNo;
            $data['id'] = $purNo;
            $data['isSplit'] = true;
            $data['purchaseType'] = 'split';
            $data['status'] = $data['status'] ?? 'split';
            $data['receiptStatus'] = $data['receiptStatus'] ?? (!empty($data['isReceived']) ? 'received' : 'pending_receipt');
            $data['date'] = $data['date'] ?? date('Y-m-d');
            $data['updatedAt'] = date('Y-m-d H:i:s');
            $data = normalizeInvoiceRecord($data, 'purchase', $purNo);

            $suppName = $data['supplierName'] ?? ($data['supplier_name'] ?? 'مورد تجزئة');
            $totalVal = (float)($data['grandTotal'] ?? ($data['total'] ?? ($data['netTotal'] ?? 0)));
            $paidVal = (float)($data['paidAmount'] ?? ($data['downPayment'] ?? 0));
            $remainingVal = $totalVal - $paidVal;
            $data['remainingBalance'] = $remainingVal;
            $data['supplierId'] = $data['supplierId'] ?? $suppName;
            $data['supplierName'] = $suppName;
            $data['netTotal'] = $totalVal;
            $data['total'] = $totalVal;
            $data['grandTotal'] = $totalVal;
            $data['deleted'] = 0;

            $stmtCheck = $pdo->prepare("SELECT id, data FROM purchase_invoices WHERE tenant_id = ? AND (invoice_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ?) LIMIT 1");
            $stmtCheck->execute([$tenantId, $purNo, $purNo]);
            $existingRow = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            $existingId = $existingRow ? $existingRow['id'] : false;
            $oldData = ($existingRow && !empty($existingRow['data'])) ? (json_decode($existingRow['data'], true) ?: null) : null;

            if ($existingId) __msGovGate($pdo, (int)$tenantId, 'purchase_invoices', $oldData, $data, (string)$purNo);
            applyInvoiceEffectsInDB($pdo, $tenantId, 'purchase_split', $data, $oldData);
            $jsonRecord = json_encode($data, JSON_UNESCAPED_UNICODE);

            if ($existingId) {
                $stmtUp = $pdo->prepare("UPDATE purchase_invoices SET invoice_no = ?, data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                $stmtUp->execute([$purNo, $jsonRecord, $existingId, $tenantId]);
            } else {
                $stmtIns = $pdo->prepare("INSERT INTO purchase_invoices (tenant_id, invoice_no, data, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                $stmtIns->execute([$tenantId, $purNo, $jsonRecord]);
            }

            if (function_exists('syncAtomicDocSeq')) syncAtomicDocSeq($pdo, (int)$tenantId, 'purchase', (string)$purNo);
            __msTouchStockLedger($pdo, (int)$tenantId);
            __msDispatchTransactionWhatsApp($pdo, (int)$tenantId, 'purchase_invoices', (string)$purNo, $data, is_array($oldData ?? null) ? $oldData : null);
            $updatedSeq = getPurchaseSequence($pdo, $tenantId);
            echo json_encode([
                'success' => true,
                'message' => 'تم حفظ واعتماد فاتورة تقسيم المشتريات وجدولة دفعات المورد بنجاح',
                'invoiceNo' => $purNo,
                'nextPurchaseNo' => $updatedSeq['nextPurchaseNo'],
                'remaining' => $remainingVal,
                'record' => $data
            ], JSON_UNESCAPED_UNICODE);
            break;

        // ═════════════════════════════════════════════════════════
        // 5. SAVE SALES DELIVERY NOTE (تسليم مبيعات)
        // ═════════════════════════════════════════════════════════
        case 'save_delivery_note':
            $raw = ($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'));
            $data = json_decode($raw, true) ?: $_POST;
            if (!$data) {
                echo json_encode(['success' => false, 'error' => 'بيانات إذن التسليم فارغة'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $isVoided = !empty($data['voided']) || !empty($data['deleted']) || !empty($data['isDeleted']);
            $idemKey = trim((string)($data['idempotencyKey'] ?? ($data['idempotency_key'] ?? '')));
            if ($idemKey !== '' && !$isVoided) {
                try {
                    $stIdD = $pdo->prepare("SELECT data FROM delivery_notes WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.idempotencyKey')) = ? LIMIT 1");
                    $stIdD->execute([$tenantId, $idemKey]);
                    if ($rD = $stIdD->fetch(PDO::FETCH_ASSOC)) {
                        $dRec = json_decode((string)$rD['data'], true) ?: [];
                        echo json_encode(['success' => true, 'idempotent' => true, 'deliveryNo' => $dRec['deliveryNo'] ?? $dRec['id'] ?? '', 'record' => $dRec], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                } catch (Throwable $eD) {}
                $data['idempotencyKey'] = $idemKey;
            }

            $delSeq = getDeliverySequence($pdo, $tenantId);
            $delNo = trim($data['deliveryNo'] ?? ($data['id'] ?? ''));
            if (!$isVoided && (empty($delNo) || $delNo === 'new' || strpos($delNo, 'أوفلاين') !== false || strpos($delNo, 'OFF-') !== false)) {
                $delNo = $delSeq['nextDeliveryNo'];
            }
            $data['deliveryNo'] = $delNo;
            $data['id'] = $delNo;
            $data['date'] = $data['date'] ?? date('Y-m-d');
            $data['status'] = $isVoided ? 'voided' : 'delivered';
            $data['deleted'] = $isVoided ? 1 : 0;
            $jsonRecord = json_encode($data, JSON_UNESCAPED_UNICODE);
            $relatedInvNo = trim($data['invoiceNo'] ?? ($data['relatedInvoice'] ?? ''));

            $whMapDel = [];
            try {
                $stWD = $pdo->prepare("SELECT data FROM warehouses WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stWD->execute([$tenantId]);
                foreach ($stWD->fetchAll(PDO::FETCH_COLUMN) as $wj) {
                    $wd = json_decode($wj, true);
                    if (is_array($wd) && !empty($wd['id'])) { $whMapDel[trim((string)($wd['name'] ?? ''))] = (string)$wd['id']; $whMapDel[(string)$wd['id']] = (string)$wd['id']; }
                }
                foreach (($data['items'] ?? []) as $diW) {
                    if (!is_array($diW)) continue;
                    $dwId = trim((string)($diW['warehouseId'] ?? '')); $dwNm = trim((string)($diW['warehouseName'] ?? ''));
                    if ($dwId !== '' && $dwNm !== '' && !isset($whMapDel[$dwId])) {
                        $wJ = json_encode(['id' => $dwId, 'name' => $dwNm, 'status' => 'active', 'deleted' => 0], JSON_UNESCAPED_UNICODE);
                        $pdo->prepare("INSERT INTO warehouses (tenant_id, data, created_at, updated_at) VALUES (?, ?, NOW(), NOW())")->execute([$tenantId, $wJ]);
                        $whMapDel[$dwId] = $dwId; $whMapDel[$dwNm] = $dwId;
                    }
                }
            } catch (Throwable $eWD) {}
            $applyGdnItemsStock = function(array $gdnItems, float $sign, string $defWh) use ($pdo, $tenantId, $whMapDel) {
                foreach ($gdnItems as $dLn) {
                    if (!is_array($dLn)) continue;
                    $dItId = trim((string)($dLn['itemId'] ?? $dLn['id'] ?? ''));
                    $dItNm = trim((string)($dLn['name'] ?? $dLn['itemName'] ?? ''));
                    $rawWh = trim((string)($dLn['warehouseId'] ?? $dLn['warehouse'] ?? $defWh ?: 'wh-001'));
                    $dWhId = $whMapDel[$rawWh] ?? $rawWh;
                    if ($dItId === '' && $dItNm === '') continue;
                    try {
                        $stDI = $pdo->prepare("SELECT id, data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?) LIMIT 1 FOR UPDATE");
                        $stDI->execute([$tenantId, $dItId ?: $dItNm, $dItId ?: $dItNm, $dItNm ?: $dItId]);
                        if ($rDI = $stDI->fetch(PDO::FETCH_ASSOC)) {
                            $itD = json_decode((string)$rDI['data'], true) ?: [];
                            [, $dQty] = msResolveItemFactorAndBase($dLn, $itD);
                            if ($dQty <= 0) continue;
                            if (!isset($itD['stock']) || !is_array($itD['stock'])) $itD['stock'] = [];
                            $itD['stock'][$dWhId] = round((float)($itD['stock'][$dWhId] ?? 0) + ($sign * $dQty), 4);
                            $totS = 0.0; foreach ($itD['stock'] as $ks => $vs) { if ($ks !== 'PENDING_RECEIPT' && is_numeric($vs)) $totS += (float)$vs; }
                            $itD['currentStock'] = round($totS, 4); $itD['quantity'] = $itD['currentStock'];
                            $pdo->prepare("UPDATE items SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([json_encode($itD, JSON_UNESCAPED_UNICODE), $rDI['id'], $tenantId]);
                        }
                    } catch (Throwable $eDI) {}
                }
            };
            try {
                if ($isVoided) {
                    $stPrevD = !empty($data['voidAllForInvoice']) && $relatedInvNo !== ''
                        ? $pdo->prepare("SELECT data FROM delivery_notes WHERE tenant_id = ? AND (JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.relatedInvoice')) = ?)")
                        : $pdo->prepare("SELECT data FROM delivery_notes WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.deliveryNo')) = ?)");
                    $stPrevD->execute(!empty($data['voidAllForInvoice']) && $relatedInvNo !== '' ? [$tenantId, $relatedInvNo, $relatedInvNo] : [$tenantId, $delNo, $delNo]);
                    foreach ($stPrevD->fetchAll(PDO::FETCH_COLUMN) as $prevDj) {
                        $prevDo = json_decode((string)$prevDj, true);
                        if (is_array($prevDo) && !empty($prevDo['items'])) $applyGdnItemsStock($prevDo['items'], 1.0, (string)($prevDo['warehouseId'] ?? 'wh-001'));
                    }
                    if (!empty($data['voidAllForInvoice']) && $relatedInvNo !== '') {
                        $pdo->prepare("DELETE FROM delivery_notes WHERE tenant_id = ? AND (JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.relatedInvoice')) = ?)")->execute([$tenantId, $relatedInvNo, $relatedInvNo]);
                        try { $pdo->prepare("DELETE FROM stock_movements WHERE tenant_id = ? AND mv_type = 'gdn' AND parent_no = ?")->execute([$tenantId, $relatedInvNo]); } catch (Throwable $eMd) {}
                    } elseif ($delNo !== '') {
                        $pdo->prepare("DELETE FROM delivery_notes WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.deliveryNo')) = ?)")->execute([$tenantId, $delNo, $delNo]);
                        try { $pdo->prepare("DELETE FROM stock_movements WHERE tenant_id = ? AND doc_no = ?")->execute([$tenantId, $delNo]); } catch (Throwable $eMd) {}
                    }
                } else {
                    $stmtFind = $pdo->prepare("SELECT id, data FROM delivery_notes WHERE tenant_id = ? AND frontend_id = ? LIMIT 1");
                    $stmtFind->execute([$tenantId, $delNo]);
                    $existDelRow = $stmtFind->fetch(PDO::FETCH_ASSOC) ?: null;
                    $existingDelId = $existDelRow ? $existDelRow['id'] : false;
                    $oldDelTmp = ($existDelRow && !empty($existDelRow['data'])) ? (json_decode((string)$existDelRow['data'], true) ?: null) : null;
                    $oldDelInv = is_array($oldDelTmp) ? trim((string)($oldDelTmp['invoiceNo'] ?? $oldDelTmp['relatedInvoice'] ?? '')) : '';
                    if ($existingDelId && empty($data['isEdit']) && $relatedInvNo !== '' && $oldDelInv !== '' && $oldDelInv !== $relatedInvNo) {
                        $delNo = $delSeq['nextDeliveryNo'];
                        for ($tryD = 0; $tryD < 25; $tryD++) {
                            $stCd = $pdo->prepare("SELECT id FROM delivery_notes WHERE tenant_id = ? AND frontend_id = ? LIMIT 1");
                            $stCd->execute([$tenantId, $delNo]);
                            if (!$stCd->fetchColumn()) break;
                            $delNo = 'DLV-' . ((int)preg_replace('/\D+/', '', $delNo) + 1);
                        }
                        $data['deliveryNo'] = $delNo;
                        $data['id'] = $delNo;
                        $jsonRecord = json_encode($data, JSON_UNESCAPED_UNICODE);
                        $existingDelId = false;
                        $existDelRow = null;
                    }
                    $gdnGov = __msPreventiveLogisticsGate($pdo, (int)$tenantId, 'gdn', $relatedInvNo, $existingDelId ? $delNo : '', $data, $whMapDel);
                    if (empty($gdnGov['ok'])) {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                        http_response_code((int)($gdnGov['code'] ?? 409));
                        echo json_encode(['success' => false, 'governance_blocked' => true, 'kind' => $gdnGov['kind'] ?? 'governance_blocked', 'error' => $gdnGov['error']], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                    if ($gdnGov['is_fully_done'] !== null) {
                        $data['isPartialDelivery'] = !$gdnGov['is_fully_done'];
                        $jsonRecord = json_encode($data, JSON_UNESCAPED_UNICODE);
                    }
                    if ($existingDelId) {
                        $oldDelData = json_decode((string)$existDelRow['data'], true) ?: null;
                        __msGovGate($pdo, (int)$tenantId, 'delivery_notes', $oldDelData, $data, (string)$delNo);
                        if (is_array($oldDelData) && !empty($oldDelData['items'])) $applyGdnItemsStock($oldDelData['items'], 1.0, (string)($oldDelData['warehouseId'] ?? 'wh-001'));
                        $applyGdnItemsStock($data['items'] ?? [], -1.0, (string)($data['warehouseId'] ?? 'wh-001'));
                        $pdo->prepare("UPDATE delivery_notes SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([$jsonRecord, $existingDelId, $tenantId]);
                    } else {
                        $pdo->prepare("INSERT INTO delivery_notes (tenant_id, data, created_at, updated_at) VALUES (?, ?, NOW(), NOW())")->execute([$tenantId, $jsonRecord]);
                        $applyGdnItemsStock($data['items'] ?? [], -1.0, (string)($data['warehouseId'] ?? 'wh-001'));
                    }
                }
            } catch (Throwable $e) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'فشل حفظ إذن تسليم المبيعات في قاعدة البيانات: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
                exit;
            }

            // Update associated sales invoice if provided
            if (!empty($relatedInvNo)) {
                try {
                    $stmtInv = $pdo->prepare("SELECT id, data FROM sales_invoices WHERE tenant_id = ? AND (invoice_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ?)");
                    $stmtInv->execute([$tenantId, $relatedInvNo, $relatedInvNo]);
                    $row = $stmtInv->fetch(PDO::FETCH_ASSOC);
                    if ($row) {
                        $invD = json_decode($row['data'], true) ?: [];
                        $isPartialDel = !empty($data['isPartialDelivery']);
                        if (!empty($data['updatedInvoiceItems']) && is_array($data['updatedInvoiceItems'])) {
                            $invD['items'] = $data['updatedInvoiceItems'];
                        } elseif ($isVoided && !empty($invD['items']) && is_array($invD['items'])) {
                            foreach ($invD['items'] as &$itL) { $itL['deliveredQty'] = 0; }
                            unset($itL);
                        }
                        if ($isVoided) {
                            $stillDelivered = array_sum(array_map(fn($l) => (float)($l['deliveredQty'] ?? 0), $invD['items'] ?? [])) > 0.0001;
                            $invD['deliveryStatus'] = $stillDelivered ? 'partial' : 'pending';
                            $invD['status'] = $stillDelivered ? 'partial' : 'pending_delivery';
                            $invD['isDelivered'] = false;
                        } else {
                            $invD['deliveryStatus'] = $isPartialDel ? 'partial' : 'delivered';
                            $invD['isDelivered'] = !$isPartialDel;
                            $invD['status'] = $isPartialDel ? 'partial' : 'delivered';
                            $invD['deliveryNo'] = $delNo;
                            $invD['deliveredAt'] = date('Y-m-d H:i:s');
                        }
                        $upStmt = $pdo->prepare("UPDATE sales_invoices SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                        $upStmt->execute([json_encode($invD, JSON_UNESCAPED_UNICODE), $row['id'], $tenantId]);
                    }
                } catch (Throwable $e) {}
            }

            if (function_exists('syncAtomicDocSeq')) syncAtomicDocSeq($pdo, (int)$tenantId, 'delivery', (string)$delNo);
            __msTouchStockLedger($pdo, (int)$tenantId);
            __msDispatchTransactionWhatsApp($pdo, (int)$tenantId, 'delivery_notes', (string)$delNo, $data, is_array($oldDelData ?? null) ? $oldDelData : null);
            $updatedDelSeq = getDeliverySequence($pdo, $tenantId);
            echo json_encode([
                'success' => true,
                'message' => 'تم تسجيل وتوثيق تسليم المبيعات وخصم المخزون بنجاح',
                'deliveryNo' => $delNo,
                'governance_blocked' => isset($governanceBlockedNote) ? [['table' => 'sales_invoices', 'id' => $relatedInvNo, 'error' => $governanceBlockedNote]] : [],
                'nextDeliveryNo' => $updatedDelSeq['nextDeliveryNo'],
                'record' => $data
            ], JSON_UNESCAPED_UNICODE);
            break;

        // ═════════════════════════════════════════════════════════
        // 6. SAVE PURCHASE RECEIPT / GRN (تسليم واستلام المشتريات)
        // ═════════════════════════════════════════════════════════
        case 'save_purchase_receipt':
            $raw = ($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'));
            $data = json_decode($raw, true) ?: $_POST;
            if (!$data) {
                echo json_encode(['success' => false, 'error' => 'بيانات استلام المشتريات فارغة'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $idemKey = trim((string)($data['idempotencyKey'] ?? ($data['idempotency_key'] ?? ($data['client_draft_id'] ?? ''))));
            if ($idemKey !== '') {
                try {
                    $stIdemG = $pdo->prepare("SELECT invoice_no, data FROM purchase_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.idempotencyKey')) = ? LIMIT 1");
                    $stIdemG->execute([$tenantId, $idemKey]);
                    if ($rIg = $stIdemG->fetch(PDO::FETCH_ASSOC)) {
                        $exRec = json_decode((string)$rIg['data'], true) ?: [];
                        echo json_encode(['success' => true, 'idempotent' => true, 'receiptNo' => $rIg['invoice_no'], 'record' => $exRec], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                } catch (Throwable $eIg) {}
            }

            $recSeq = getReceiptSequence($pdo, $tenantId);
            $recNo = trim($data['receiptNo'] ?? ($data['grnNo'] ?? ($data['id'] ?? '')));
            if (empty($recNo) || $recNo === 'new' || strpos($recNo, 'أوفلاين') !== false || strpos($recNo, 'OFF-') !== false) {
                $recNo = function_exists('nextAtomicDocNumber') ? nextAtomicDocNumber($pdo, (int)$tenantId, 'grn', (int)($recSeq['maxSeq'] ?? 0)) : $recSeq['nextReceiptNo'];
            }
            if (function_exists('syncAtomicDocSeq')) syncAtomicDocSeq($pdo, (int)$tenantId, 'grn', (string)$recNo);
            $data['receiptNo'] = $recNo;
            $data['id'] = $recNo;
            if ($idemKey !== '') $data['idempotencyKey'] = $idemKey;
            $data['isGRN'] = true;
            $data['type'] = 'purchase_receipt';
            $data['date'] = $data['date'] ?? date('Y-m-d');
            $data['status'] = 'received';
            $data['supplierId'] = $data['supplierId'] ?? ($data['supplierName'] ?? 'مورد');
            $data['netTotal'] = 0;
            $data['deleted'] = (!empty($data['deleted']) || !empty($data['isDeleted'])) ? 1 : 0;

            $relatedPurNo = trim($data['originalInvoiceId'] ?? ($data['invoiceNo'] ?? ''));

            // Auto-ensure referenced GRN warehouse exists in MySQL `warehouses` so reports always list it
            try {
                $whPairs = [];
                $gWId = trim((string)($data['warehouseId'] ?? $data['warehouse'] ?? ''));
                $gWNm = trim((string)($data['warehouseName'] ?? ''));
                if ($gWId !== '' && $gWId !== 'PENDING_RECEIPT' && $gWNm !== '') $whPairs[$gWId] = $gWNm;
                foreach (($data['items'] ?? []) as $giW) {
                    if (!is_array($giW)) continue;
                    $iwId = trim((string)($giW['warehouseId'] ?? $giW['warehouse'] ?? ''));
                    $iwNm = trim((string)($giW['warehouseName'] ?? ''));
                    if ($iwId !== '' && $iwId !== 'PENDING_RECEIPT' && $iwNm !== '') $whPairs[$iwId] = $iwNm;
                }
                foreach ($whPairs as $wId => $wNm) {
                    $stWE = $pdo->prepare("SELECT id FROM warehouses WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data,'$.id')) = ?) LIMIT 1");
                    $stWE->execute([$tenantId, $wId, $wId]);
                    if (!$stWE->fetchColumn()) {
                        $wJson = json_encode(['id' => $wId, 'name' => $wNm, 'status' => 'active', 'deleted' => 0], JSON_UNESCAPED_UNICODE);
                        $pdo->prepare("INSERT INTO warehouses (tenant_id, data, created_at, updated_at) VALUES (?, ?, NOW(), NOW())")->execute([$tenantId, $wJson]);
                    }
                }
            } catch (Throwable $eWhEnsure) {}

            try {
                $stmtChkGrn = $pdo->prepare("SELECT id, data FROM purchase_invoices WHERE tenant_id = ? AND (invoice_no = ? OR frontend_id = ?) LIMIT 1");
                $stmtChkGrn->execute([$tenantId, $recNo, $recNo]);
                $existGrnRow = $stmtChkGrn->fetch(PDO::FETCH_ASSOC);
                $existGrnRowId = $existGrnRow ? $existGrnRow['id'] : false;
                $oldGrnData = ($existGrnRow && !empty($existGrnRow['data'])) ? (json_decode((string)$existGrnRow['data'], true) ?: null) : null;

                // Auto-resolve stale client GRN number collisions (e.g. client sent GRN-1 for a brand new receipt while GRN-1 already exists for another invoice or was deleted)
                $isExplicitGrnEdit = !empty($data['isEdit']) || !empty($data['editingGRNId']);
                $oldOrigInv = is_array($oldGrnData) ? trim((string)($oldGrnData['originalInvoiceId'] ?? $oldGrnData['parentInvoiceNo'] ?? '')) : '';
                $oldWasDeleted = is_array($oldGrnData) && (!empty($oldGrnData['deleted']) || !empty($oldGrnData['isDeleted']));
                if ($existGrnRowId && !$isExplicitGrnEdit && ($oldWasDeleted || ($relatedPurNo !== '' && $oldOrigInv !== '' && $oldOrigInv !== $relatedPurNo) || empty($oldGrnData['isGRN']))) {
                    $recNo = function_exists('nextAtomicDocNumber') ? nextAtomicDocNumber($pdo, (int)$tenantId, 'grn', (int)($recSeq['maxSeq'] ?? 0)) : $recSeq['nextReceiptNo'];
                    // Guarantee allocated number is truly unused in purchase_invoices
                    for ($tryN = 0; $tryN < 25; $tryN++) {
                        $stC2 = $pdo->prepare("SELECT id FROM purchase_invoices WHERE tenant_id = ? AND (invoice_no = ? OR frontend_id = ?) LIMIT 1");
                        $stC2->execute([$tenantId, $recNo, $recNo]);
                        if (!$stC2->fetchColumn()) break;
                        $recNo = 'GRN-' . ((int)preg_replace('/\D+/', '', $recNo) + 1);
                    }
                    if (function_exists('syncAtomicDocSeq')) syncAtomicDocSeq($pdo, (int)$tenantId, 'grn', (string)$recNo);
                    $data['receiptNo'] = $recNo;
                    $data['id'] = $recNo;
                    $existGrnRowId = false;
                    $oldGrnData = null;
                }

                $grnGov = __msPreventiveLogisticsGate($pdo, (int)$tenantId, 'grn', $relatedPurNo, $existGrnRowId ? $recNo : '', $data, []);
                if (empty($grnGov['ok'])) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    http_response_code((int)($grnGov['code'] ?? 409));
                    echo json_encode(['success' => false, 'governance_blocked' => true, 'kind' => $grnGov['kind'] ?? 'over_quantity_blocked', 'error' => $grnGov['error']], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                if ($grnGov['is_fully_done'] !== null) {
                    $data['isFullyReceived'] = (bool)$grnGov['is_fully_done'];
                }
                if ($existGrnRowId) __msGovGate($pdo, (int)$tenantId, 'purchase_invoices', $oldGrnData, $data, (string)$recNo);
                applyInvoiceEffectsInDB($pdo, $tenantId, 'purchase_receipt', $data, $oldGrnData);
                $jsonRecord = json_encode($data, JSON_UNESCAPED_UNICODE);

                if ($existGrnRowId) {
                    $stmtUpGrn = $pdo->prepare("UPDATE purchase_invoices SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                    $stmtUpGrn->execute([$jsonRecord, $existGrnRowId, $tenantId]);
                } else {
                    $stmtIns = $pdo->prepare("INSERT INTO purchase_invoices (tenant_id, invoice_no, data, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                    $stmtIns->execute([$tenantId, $recNo, $jsonRecord]);
                }
            } catch (Throwable $e) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'فشل حفظ إذن الاستلام في قاعدة البيانات: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
                exit;
            }

            // Update parent purchase invoice if provided (preserving receiptNos history)
            if (!empty($relatedPurNo)) {
                try {
                    $stmtPur = $pdo->prepare("SELECT id, data FROM purchase_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (invoice_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ?) AND (JSON_EXTRACT(data, '$.isGRN') IS NULL OR JSON_EXTRACT(data, '$.isGRN') = false) LIMIT 1");
                    $stmtPur->execute([$tenantId, $relatedPurNo, $relatedPurNo]);
                    $row = $stmtPur->fetch(PDO::FETCH_ASSOC);
                    if ($row) {
                        $pD = json_decode($row['data'], true) ?: [];
                        $isFull = !isset($data['isFullyReceived']) || !empty($data['isFullyReceived']);
                        $pD['receiptStatus'] = $isFull ? 'received' : 'partially_received';
                        if (!empty($isFull)) { $pD['status'] = 'received'; }
                        $pD['receiptNo'] = $recNo;
                        $recList = is_array($pD['receiptNos'] ?? null) ? $pD['receiptNos'] : [];
                        if (!in_array($recNo, $recList, true)) $recList[] = $recNo;
                        $pD['receiptNos'] = $recList;
                        $pD['receivedAt'] = date('Y-m-d H:i:s');
                        $upStmt = $pdo->prepare("UPDATE purchase_invoices SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                        $upStmt->execute([json_encode($pD, JSON_UNESCAPED_UNICODE), $row['id'], $tenantId]);
                    }
                } catch (Throwable $e) {}
            }

            __msTouchStockLedger($pdo, (int)$tenantId);
            __msDispatchTransactionWhatsApp($pdo, (int)$tenantId, 'purchase_invoices', (string)$recNo, $data, null);
            $updatedRecSeq = getReceiptSequence($pdo, $tenantId);
            echo json_encode([
                'success' => true,
                'message' => 'تم فحص واستلام بضاعة المشتريات وإضافتها للمخزن بنجاح',
                'receiptNo' => $recNo,
                'nextReceiptNo' => $updatedRecSeq['nextReceiptNo'],
                'record' => $data
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'delete_purchase_receipt':
            $raw = ($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'));
            $data = json_decode($raw, true) ?: $_POST;
            $grnIdToDel = trim((string)($data['id'] ?? ($data['grnNo'] ?? ($data['receiptNo'] ?? ''))));
            $origInvNo  = trim((string)($data['originalInvoiceId'] ?? ($data['invoiceNo'] ?? '')));
            $voidAllForInv = !empty($data['voidAllForInvoice']) || ($grnIdToDel === '' && $origInvNo !== '') || strtoupper($grnIdToDel) === 'ALL';
            $whMapDelG = [];
            try {
                $stWg = $pdo->prepare("SELECT data FROM warehouses WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stWg->execute([$tenantId]);
                foreach ($stWg->fetchAll(PDO::FETCH_COLUMN) as $wj) {
                    $wd = json_decode($wj, true);
                    if (is_array($wd) && !empty($wd['id'])) { $whMapDelG[trim((string)($wd['name'] ?? ''))] = (string)$wd['id']; $whMapDelG[(string)$wd['id']] = (string)$wd['id']; }
                }
            } catch (Throwable $eWg) {}
            $grnRowsToDelete = [];
            if ($voidAllForInv && $origInvNo !== '') {
                $stAllG = $pdo->prepare("SELECT id, invoice_no, data FROM purchase_invoices WHERE tenant_id = ? AND JSON_EXTRACT(data, '$.isGRN') = true AND (JSON_UNQUOTE(JSON_EXTRACT(data, '$.originalInvoiceId')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.parentInvoiceNo')) = ?)");
                $stAllG->execute([$tenantId, $origInvNo, $origInvNo]);
                $grnRowsToDelete = $stAllG->fetchAll(PDO::FETCH_ASSOC);
            } elseif ($grnIdToDel !== '') {
                $stOldG = $pdo->prepare("SELECT id, invoice_no, data FROM purchase_invoices WHERE tenant_id = ? AND (invoice_no = ? OR frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                $stOldG->execute([$tenantId, $grnIdToDel, $grnIdToDel, $grnIdToDel]);
                if ($r1g = $stOldG->fetch(PDO::FETCH_ASSOC)) $grnRowsToDelete[] = $r1g;
            }
            foreach ($grnRowsToDelete as $oldGRow) {
                $delDocId = trim((string)($oldGRow['invoice_no'] ?? $grnIdToDel));
                $oldGObj = json_decode((string)$oldGRow['data'], true) ?: null;
                $gDate = trim((string)($oldGObj['date'] ?? ''));
                if ($gDate !== '') {
                    try { assertFiscalPeriodOpen($pdo, (int)$tenantId, $gDate); } catch (Throwable $eFpGrn) {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                        http_response_code(403);
                        echo json_encode(['success' => false, 'governance_blocked' => true, 'kind' => 'fiscal_period_closed', 'error' => $eFpGrn->getMessage()], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                }
                __msGovGate($pdo, (int)$tenantId, 'purchase_invoices', $oldGObj, null, (string)$delDocId);
                $revGrnLines = [];
                if (is_array($oldGObj) && !empty($oldGObj['items']) && is_array($oldGObj['items'])) {
                    $hWhRaw = trim((string)($oldGObj['targetWarehouseId'] ?? $oldGObj['warehouseId'] ?? $oldGObj['warehouse'] ?? ''));
                    $hWhGrn = $whMapDelG[$hWhRaw] ?? $hWhRaw;
                    $stItChk = $pdo->prepare("SELECT id, frontend_id, data FROM items WHERE tenant_id = ?");
                    $stItChk->execute([$tenantId]);
                    $itRowsChk = $stItChk->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($oldGObj['items'] as $lnGrn) {
                        if (!is_array($lnGrn)) continue;
                        $whRawG = trim((string)($lnGrn['targetWarehouseId'] ?? $lnGrn['warehouseId'] ?? $lnGrn['warehouse'] ?? ''));
                        if ($whRawG === 'PENDING_RECEIPT' || strpos($whRawG, 'قيد الاستلام') !== false) continue;
                        $rawQg = (float)($lnGrn['receivedQty'] ?? $lnGrn['receiveQty'] ?? $lnGrn['qtyReceived'] ?? $lnGrn['qty'] ?? $lnGrn['quantity'] ?? 0);
                        if ($rawQg < 0) continue;
                        $whGrn = $whMapDelG[$whRawG] ?? ($whRawG ?: ($hWhGrn ?: 'المستودع الرئيسي'));
                        $idGrn = trim((string)($lnGrn['itemId'] ?? $lnGrn['id'] ?? ''));
                        $nmGrn = trim((string)($lnGrn['name'] ?? $lnGrn['itemName'] ?? ''));
                        foreach ($itRowsChk as $irChk) {
                            $idObjChk = json_decode((string)$irChk['data'], true); if (!is_array($idObjChk)) continue;
                            if (!(($idGrn !== '' && ((string)$irChk['frontend_id'] === $idGrn || (string)($idObjChk['id'] ?? '') === $idGrn)) || ($nmGrn !== '' && trim((string)($idObjChk['name'] ?? '')) === $nmGrn))) continue;
                            [, $qGrn] = msResolveItemFactorAndBase($lnGrn, $idObjChk);
                            if ($qGrn <= 0) break;
                            $availChk = (isset($idObjChk['stock']) && is_array($idObjChk['stock']) && array_keys($idObjChk['stock']) !== range(0, count($idObjChk['stock']) - 1))
                                ? (float)($idObjChk['stock'][$whGrn] ?? ($idObjChk['stock'][$whRawG] ?? 0)) : (float)($idObjChk['quantity'] ?? $idObjChk['stock'] ?? 0);
                            if (($availChk - $qGrn) < -0.01 && !empty($oldGObj['_ledgerPosted']['stockDeltas'])) {
                                if ($pdo->inTransaction()) $pdo->rollBack();
                                http_response_code(409);
                                echo json_encode(['success' => false, 'governance_blocked' => true, 'error' => "مرفوض: لا يمكن إلغاء إذن الاستلام ({$delDocId}) لأن رصيد ({$nmGrn}) الحالي ({$availChk}) في ({$whGrn}) أقل من المستلم ({$qGrn})!"], JSON_UNESCAPED_UNICODE);
                                exit;
                            }
                            $revGrnLines[] = ['rowId' => (int)$irChk['id'], 'wh' => $whGrn, 'qty' => $qGrn];
                            break;
                        }
                    }
                }
                $revData = ['deleted' => 1, 'isDeleted' => true];
                applyInvoiceEffectsInDB($pdo, $tenantId, 'purchase_receipt', $revData, $oldGObj);
                if (empty($oldGObj['_ledgerPosted']['stockDeltas']) && !empty($revGrnLines)) {
                    foreach ($revGrnLines as $rgl) {
                        $stRu = $pdo->prepare("SELECT id, data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
                        $stRu->execute([$rgl['rowId'], $tenantId]);
                        if ($rrU = $stRu->fetch(PDO::FETCH_ASSOC)) {
                            $uObj = json_decode((string)$rrU['data'], true) ?: [];
                            if (isset($uObj['stock']) && is_array($uObj['stock']) && array_keys($uObj['stock']) !== range(0, count($uObj['stock']) - 1)) {
                                $uObj['stock'][$rgl['wh']] = max(0.0, round((float)($uObj['stock'][$rgl['wh']] ?? 0) - $rgl['qty'], 4));
                                $totU = 0.0;
                                foreach ($uObj['stock'] as $skU => $svU) if ($skU !== 'PENDING_RECEIPT' && is_numeric($svU)) $totU += (float)$svU;
                                $uObj['currentStock'] = round($totU, 4);
                                $uObj['quantity'] = $uObj['currentStock'];
                            } else {
                                $uObj['quantity'] = max(0.0, round((float)($uObj['quantity'] ?? $uObj['stock'] ?? 0) - $rgl['qty'], 4));
                                $uObj['stock'] = $uObj['quantity'];
                                $uObj['currentStock'] = $uObj['quantity'];
                            }
                            $pdo->prepare("UPDATE items SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([json_encode($uObj, JSON_UNESCAPED_UNICODE), $rrU['id'], $tenantId]);
                        }
                    }
                }
                $pdo->prepare("DELETE FROM purchase_invoices WHERE id = ? AND tenant_id = ?")->execute([$oldGRow['id'], $tenantId]);
                try {
                    $pdo->prepare("DELETE FROM purchase_receipts WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.receiptNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.grnNo')) = ?)")->execute([$tenantId, $delDocId, $delDocId, $delDocId, $delDocId]);
                } catch (Throwable $ePrTbl) {}
                try {
                    $pdo->prepare("DELETE FROM stock_movements WHERE tenant_id = ? AND doc_no = ?")->execute([$tenantId, $delDocId]);
                    $pdo->prepare("DELETE FROM sync_queue WHERE record_id = ?")->execute([$delDocId]);
                } catch (Throwable $eClGrn) {}
                $whoGrn = resolveAuthenticatedErpActor($pdo, (int)$tenantId);
                logForensicAudit($pdo, (int)$tenantId, (string)($whoGrn['actor'] ?? 'anonymous'), 'DELETE_GRN', 'purchase_invoices', (string)$delDocId, $oldGObj, ['deleted' => true]);
            }
            if ($origInvNo !== '') {
                if ($voidAllForInv) {
                    try {
                        $pdo->prepare("DELETE FROM purchase_receipts WHERE tenant_id = ? AND (JSON_UNQUOTE(JSON_EXTRACT(data, '$.originalInvoiceId')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.parentInvoiceNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ?)")->execute([$tenantId, $origInvNo, $origInvNo, $origInvNo]);
                    } catch (Throwable $ePrAll) {}
                }
                try {
                    $stRemG = $pdo->prepare("SELECT invoice_no FROM purchase_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND JSON_EXTRACT(data, '$.isGRN') = true AND (JSON_UNQUOTE(JSON_EXTRACT(data, '$.originalInvoiceId')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.parentInvoiceNo')) = ?)");
                    $stRemG->execute([$tenantId, $origInvNo, $origInvNo]);
                    $remGrnNos = $stRemG->fetchAll(PDO::FETCH_COLUMN);
                    $hasRemNow = count($remGrnNos) > 0;
                    $stmtPur = $pdo->prepare("SELECT id, data FROM purchase_invoices WHERE tenant_id = ? AND (invoice_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ?) AND (JSON_EXTRACT(data, '$.isGRN') IS NULL OR JSON_EXTRACT(data, '$.isGRN') = false)");
                    $stmtPur->execute([$tenantId, $origInvNo, $origInvNo]);
                    foreach ($stmtPur->fetchAll(PDO::FETCH_ASSOC) as $row) {
                        $pD = json_decode($row['data'], true) ?: [];
                        $pD['receiptStatus'] = $hasRemNow ? 'partially_received' : 'pending_receipt';
                        if (!$hasRemNow) {
                            if (($pD['status'] ?? '') === 'received') $pD['status'] = 'pending_receipt';
                            unset($pD['receiptNo'], $pD['receiptNos'], $pD['receivedAt'], $pD['grnNo'], $pD['deliveredWarehouse'], $pD['deliveredWarehouseName']);
                        } else {
                            $pD['receiptNos'] = $remGrnNos;
                            $pD['receiptNo'] = end($remGrnNos);
                            if (($pD['status'] ?? '') === 'received') $pD['status'] = 'completed';
                        }
                        $upStmt = $pdo->prepare("UPDATE purchase_invoices SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                        $upStmt->execute([json_encode($pD, JSON_UNESCAPED_UNICODE), $row['id'], $tenantId]);
                    }
                } catch (Throwable $e) {}
            }
            __msTouchStockLedger($pdo, (int)$tenantId);
            echo json_encode(['success' => true, 'deletedId' => $grnIdToDel, 'deletedCount' => count($grnRowsToDelete)], JSON_UNESCAPED_UNICODE);
            break;

        // ═════════════════════════════════════════════════════════
        // 6.5 SAVE FINANCIAL VOUCHER / CASH PAYMENT (حركة مالية)
        // ═════════════════════════════════════════════════════════
        case 'save_voucher':
            $raw = ($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'));
            $data = json_decode($raw, true) ?: $_POST;
            if (!$data) {
                echo json_encode(['success' => false, 'error' => 'بيانات السند فارغة'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $isPureDeleteV = !empty($data['deleted']) || !empty($data['isDeleted']);
            $isEdit = !empty($data['isEdit']) || $isPureDeleteV;
            $isReceiptV = (strtolower(trim((string)($data['type'] ?? $data['voucherType'] ?? ''))) === 'receipt') || (stripos(trim((string)($data['voucherNo'] ?? $data['id'] ?? '')), 'R') === 0);
            $vTable = $isReceiptV ? 'single_receipts' : 'single_payments';
            $idemKey = trim((string)($data['idempotencyKey'] ?? ($data['idempotency_key'] ?? ($data['client_draft_id'] ?? ''))));
            if ($idemKey !== '' && !$isEdit) {
                try {
                    $stmtIdem = $pdo->prepare("SELECT data FROM `{$vTable}` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.idempotencyKey')) = ? LIMIT 1");
                    $stmtIdem->execute([$tenantId, $idemKey]);
                    $rowIdem = $stmtIdem->fetch(PDO::FETCH_ASSOC);
                    if ($rowIdem) {
                        $existRec = json_decode($rowIdem['data'], true) ?: [];
                        $existNo = $existRec['voucherNo'] ?? ($existRec['id'] ?? '');
                        $existRec = normalizeVoucherRecord($existRec, $existNo);
                        $updatedFinSeq = getFinanceSequence($pdo, $tenantId);
                        echo json_encode([
                            'success' => true,
                            'idempotent' => true,
                            'message' => 'تم حفظ السند المالي مسبقاً (منع التكرار)',
                            'voucherNo' => $existNo,
                            'id' => $existNo,
                            'nextVoucherNo' => $updatedFinSeq['nextVoucherNo'],
                            'record' => $existRec
                        ], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                } catch (Exception $e) {}
            }

            $finSeq = getFinanceSequence($pdo, $tenantId);
            $vNo = trim($data['voucherNo'] ?? ($data['id'] ?? ''));
            $originalOfflineId = '';
            $isOffline = (strpos($vNo, 'أوفلاين') !== false || strpos($vNo, 'OFF-') !== false || strpos($vNo, 'offline') !== false);
            if ($isOffline && !$isPureDeleteV) {
                $originalOfflineId = $vNo;
                $data['offline_id'] = $vNo;
                $vNo = $finSeq['nextVoucherNo'];
            } elseif (!$isPureDeleteV && (empty($vNo) || $vNo === 'new' || strpos($vNo, 'undefined') !== false || preg_match('/^E\d{10,}$/i', $vNo))) {
                $vNo = $finSeq['nextVoucherNo'];
            }

            $existingRow = null;
            $foundTable = $vTable;
            foreach (array_values(array_unique([$vTable, 'single_receipts', 'single_payments', 'payments', 'receipts'])) as $tbTry) {
                try {
                    $stmtCheck = $pdo->prepare("SELECT id, data FROM `{$tbTry}` WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                    $stmtCheck->execute([$tenantId, $vNo, $vNo, $vNo]);
                    $rTry = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                    if ($rTry) { $existingRow = $rTry; $foundTable = $tbTry; break; }
                } catch (Throwable $eTb) {}
            }
            $existingId = $existingRow ? $existingRow['id'] : false;
            $oldData = ($existingRow && !empty($existingRow['data'])) ? (json_decode($existingRow['data'], true) ?: null) : null;
            if ($existingId && $isEdit) {
                $oldVDate = trim((string)($oldData['date'] ?? ''));
                if ($oldVDate !== '') {
                    try { assertFiscalPeriodOpen($pdo, (int)$tenantId, $oldVDate); } catch (Throwable $eFpV) {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                        http_response_code(403);
                        echo json_encode(['success' => false, 'governance_blocked' => true, 'kind' => 'fiscal_period_closed', 'error' => $eFpV->getMessage()], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                }
            }
            if ($isPureDeleteV && $existingId && is_array($oldData)) {
                $depDelV = erpGovCheckLinkedDependencies($pdo, (int)$tenantId, $foundTable, (string)$vNo, 'delete', $oldData);
                foreach (($depDelV['linked_docs'] ?? []) as $ldV) {
                    if (($ldV['action_type'] ?? '') === 'hard_block') {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                        http_response_code(403);
                        echo json_encode(['success' => false, 'governance_blocked' => true, 'kind' => 'hard_block', 'error' => ($ldV['type'] . ' (' . $ldV['no'] . '): ' . $ldV['detail'])], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                }
            }

            if ($existingId && !$isEdit) {
                $vNo = function_exists('nextAtomicDocNumber') ? nextAtomicDocNumber($pdo, (int)$tenantId, $isReceiptV ? 'receipt' : 'payment', (int)($finSeq['maxSeq'] ?? 0)) : $finSeq['nextVoucherNo'];
                $existingId = false;
                $oldData = null;
            }
            if (!$isPureDeleteV && function_exists('syncAtomicDocSeq')) syncAtomicDocSeq($pdo, (int)$tenantId, $isReceiptV ? 'receipt' : 'payment', (string)$vNo);

            $data['voucherNo'] = $vNo;
            $data['id'] = $vNo;
            if ($idemKey !== '' && !$isPureDeleteV) $data['idempotencyKey'] = $idemKey;
            $data['updatedAt'] = date('Y-m-d H:i:s');
            if (empty($data['date'])) $data['date'] = date('Y-m-d');
            $data = normalizeVoucherRecord($data, $vNo);
            $data['isOffline'] = false;
            $data['synced'] = true;
            if ($existingId) __msGovGate($pdo, (int)$tenantId, $foundTable, $oldData, $data, (string)$vNo);
            if ($existingId || !$isPureDeleteV) applyInvoiceEffectsInDB($pdo, $tenantId, 'finance', $data, $oldData);
            $jsonRecord = json_encode($data, JSON_UNESCAPED_UNICODE);

            if ($isPureDeleteV) {
                foreach (['single_payments', 'single_receipts', 'payments', 'receipts'] as $tbDel) {
                    try {
                        $pdo->prepare("DELETE FROM `{$tbDel}` WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?)")->execute([$tenantId, $vNo, $vNo, $vNo]);
                    } catch (Throwable $eVd) {}
                }
                try {
                    $pdo->prepare("DELETE FROM gl_entries WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.ref')) = ?)")->execute([$tenantId, $vNo, $vNo]);
                    $pdo->prepare("DELETE FROM sync_queue WHERE record_id = ?")->execute([$vNo]);
                    $pdo->prepare("DELETE FROM checks WHERE tenant_id = ? AND (JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherId')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.sourceDocNo')) = ?)")->execute([$tenantId, $vNo, $vNo, $vNo]);
                } catch (Throwable $eGlV) {}
                $refInvLinked = trim((string)($oldData['refInvoice'] ?? $data['refInvoice'] ?? ''));
                if ($refInvLinked !== '') {
                    foreach (['sales_invoices', 'purchase_invoices'] as $invTb) {
                        try {
                            $stPI = $pdo->prepare("SELECT id, data FROM `{$invTb}` WHERE tenant_id = ? AND (invoice_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.invoiceNo')) = ?) LIMIT 1");
                            $stPI->execute([$tenantId, $refInvLinked, $refInvLinked]);
                            if ($rPI = $stPI->fetch(PDO::FETCH_ASSOC)) {
                                $piD = json_decode((string)$rPI['data'], true) ?: [];
                                if (!empty($oldData['autoFromSales']) || !empty($oldData['autoFromPurchase']) || !empty($data['autoFromSales']) || !empty($data['autoFromPurchase']) || trim((string)($piD['linkedFinancialVoucherNo'] ?? '')) === $vNo) {
                                    __msZeroAllInvoicePaymentFields($piD);
                                    $pdo->prepare("UPDATE `{$invTb}` SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([json_encode($piD, JSON_UNESCAPED_UNICODE), $rPI['id'], $tenantId]);
                                    $pdo->prepare("DELETE FROM checks WHERE tenant_id = ? AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.refInvoice')) = ?")->execute([$tenantId, $refInvLinked]);
                                }
                            }
                        } catch (Throwable $eUnl) {}
                    }
                }
                $whoDelV = resolveAuthenticatedErpActor($pdo, (int)$tenantId);
                logForensicAudit($pdo, (int)$tenantId, (string)($whoDelV['actor'] ?? 'anonymous'), 'DELETE_VOUCHER', $foundTable, (string)$vNo, $oldData, ['deleted' => true]);
            } elseif ($existingId) {
                $stmtUp = $pdo->prepare("UPDATE `{$foundTable}` SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?");
                $stmtUp->execute([$jsonRecord, $existingId, $tenantId]);
            } else {
                $stmtIns = $pdo->prepare("INSERT INTO `{$vTable}` (tenant_id, data, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
                $stmtIns->execute([$tenantId, $jsonRecord]);
            }

            if (!$isPureDeleteV) {
                try {
                    $syncId = $idemKey !== '' ? $idemKey : ('sync-' . bin2hex(random_bytes(6)));
                    $stmtSync = $pdo->prepare("INSERT INTO sync_queue (id, entity_name, record_id, operation, payload, status, created_at, synced_at) VALUES (?, ?, ?, ?, ?, 'SYNCED', NOW(), NOW()) ON DUPLICATE KEY UPDATE record_id = VALUES(record_id), status = 'SYNCED', synced_at = NOW()");
                    $stmtSync->execute([$syncId, $foundTable, $vNo, $existingId ? 'UPDATE' : 'INSERT', $jsonRecord]);
                } catch(Exception $e) {}
            }

            if (!$isPureDeleteV) {
                __msDispatchTransactionWhatsApp($pdo, (int)$tenantId, (string)$foundTable, (string)$vNo, $data, is_array($oldData ?? null) ? $oldData : null);
            }
            $updatedFinSeq = getFinanceSequence($pdo, $tenantId);
            echo json_encode([
                'success' => true,
                'message' => 'تم حفظ السند المالي بنجاح في قاعدة البيانات',
                'voucherNo' => $vNo,
                'id' => $vNo,
                'original_offline_id' => $originalOfflineId,
                'nextVoucherNo' => $updatedFinSeq['nextVoucherNo'],
                'record' => $data
            ], JSON_UNESCAPED_UNICODE);
            break;

        // ═════════════════════════════════════════════════════════
        // 6.6 ATOMIC BATCH OFFLINE SYNC (ترحيل دفعات الأوفلاين بطلب واحد)
        // ═════════════════════════════════════════════════════════
        case 'sync_offline_batch':
            $raw = ($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'));
            $req = json_decode($raw, true) ?: $_POST;
            $items = $req['items'] ?? [];
            if (!is_array($items) || empty($items)) {
                echo json_encode(['success' => false, 'error' => 'لا توجد عناصر للترحيل'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            // التحقق من هوية الشركة في الخلفية (الأولوية لتوكن الجلسة النشطة saas_token لمنع أي تداخل مع كوكي جهاز سابق)
            if ($tenantId <= 0 && (!empty($req['auth_token']) || !empty($_COOKIE['saas_token']) || !empty($_COOKIE['mg_device_auth']))) {
                $tok = trim((string)($_COOKIE['saas_token'] ?? ($req['auth_token'] ?? ($_COOKIE['mg_device_auth'] ?? ''))));
                if (strpos($tok, 'MGD1.') === 0) {
                    $parts = explode('.', $tok);
                    if (count($parts) === 3) {
                        $secret = (function_exists("mg_get_hmac_secret") ? mg_get_hmac_secret() : (function_exists("magaiees_offline_token_hmac_secret") ? magaiees_offline_token_hmac_secret() : (getenv("MAGAIEES_AUTH_HMAC_KEY") ?: hash("sha256", "MG_SOVEREIGN_HMAC_V2|" . (realpath(__DIR__ . (basename(__DIR__) === "api" || basename(__DIR__) === "includes" ? "/.." : "")) ?: __DIR__) . "|" . php_uname("n")))));
                        if (hash_equals(hash_hmac('sha256', $parts[1], $secret), $parts[2])) {
                            $dec = json_decode(base64_decode(strtr($parts[1], '-_', '+/')) ?: '', true);
                            if (!empty($dec['t'])) {
                                $tenantId = (int)$dec['t'];
                            }
                        }
                    }
                } elseif ($tok !== '') {
                    try {
                        $stTok = $pdo->prepare("SELECT tenant_id FROM users WHERE token = ? LIMIT 1");
                        $stTok->execute([$tok]);
                        $tokTenant = (int)$stTok->fetchColumn();
                        if ($tokTenant > 0) $tenantId = $tokTenant;
                    } catch (Throwable $e) {}
                }
            }
            if (!empty($req['tenant_id']) && is_numeric($req['tenant_id']) && (int)$req['tenant_id'] > 0 && !$tenantId) {
                $tenantId = (int)$req['tenant_id'];
            }
            if (!$tenantId) {
                http_response_code(401);
                echo json_encode(['status' => 'error', 'message' => 'Unauthorized: Tenant context required']);
                exit;
            }

            $syncedResults = [];
            foreach ($items as $item) {
                $rawType = strtolower(trim((string)($item['type'] ?? 'sales')));
                if ($rawType === 'sales_invoice' || $rawType === 'sale' || $rawType === 'pos') {
                    $type = 'sales';
                } elseif ($rawType === 'salessplit' || $rawType === 'sales_split' || $rawType === 'split_sales') {
                    $type = 'sales_split';
                } elseif ($rawType === 'purchase_invoice' || $rawType === 'purchases') {
                    $type = 'purchase';
                } elseif ($rawType === 'purchasesplit' || $rawType === 'purchase_split' || $rawType === 'split_purchase') {
                    $type = 'purchase_split';
                } elseif (in_array($rawType, ['delivery', 'delivery_order', 'sales_delivery', 'delivery_note', 'salesdelivery'], true)) {
                    $type = 'delivery';
                } elseif (in_array($rawType, ['purchase_receipt', 'purchasereceive', 'purchase_receive', 'grn'], true)) {
                    $type = 'purchase_receipt';
                } elseif (in_array($rawType, ['voucher', 'cash_payment', 'cash_receipt', 'single_payment', 'single_receipt', 'financial', 'finance'], true)) {
                    $type = 'finance';
                } elseif (in_array($rawType, ['sales_return', 'return_sales', 'sales_returns'], true)) {
                    $type = 'sales_return';
                } elseif (in_array($rawType, ['purchase_return', 'return_purchase', 'purchase_returns'], true)) {
                    $type = 'purchase_return';
                } elseif (in_array($rawType, ['save_item', 'item_master', 'new_item', 'save_master_data_item'], true)) {
                    $type = 'save_item';
                } elseif (strpos($rawType, 'save_master_data') !== false) {
                    $type = 'save_master_generic';
                } else {
                    $type = $rawType;
                }

                $payload = $item['payload'] ?? ($item['data'] ?? []);
                if (!is_array($payload)) $payload = [];
                $offlineId = $item['offline_id'] ?? ($item['tempId'] ?? ($payload['offline_id'] ?? ($payload['invoiceNo'] ?? ($payload['voucherNo'] ?? ($payload['id'] ?? '')))));
                $idemKey = trim((string)($item['idempotency_key'] ?? ($payload['idempotencyKey'] ?? ($item['id'] ?? ''))));
                $realId = '';

                // Idempotency Check: prevent duplicate numbering if connection dropped right after sync
                if ($idemKey !== '') {
                    try {
                        $stmtIdem = $pdo->prepare("SELECT record_id, payload FROM sync_queue WHERE id = ? AND status = 'SYNCED' LIMIT 1");
                        $stmtIdem->execute([$idemKey]);
                        $rowIdem = $stmtIdem->fetch(PDO::FETCH_ASSOC);
                        if ($rowIdem && !empty($rowIdem['record_id'])) {
                            $existingPayload = !empty($rowIdem['payload']) ? (json_decode($rowIdem['payload'], true) ?: $payload) : $payload;
                            $syncedResults[] = [
                                'type' => $type,
                                'offline_id' => $offlineId,
                                'real_id' => $rowIdem['record_id'],
                                'status' => 'synced',
                                'idempotent_hit' => true,
                                'synced_at' => date('Y-m-d H:i:s'),
                                'record' => $existingPayload
                            ];
                            continue;
                        }
                    } catch (Exception $e) {}
                }

                // فحص إضافي لمنع تكرار السند المالي في single_payments إذا تم رفعه عبر save_voucher مسبقاً
                if ($type === 'finance' && $idemKey !== '') {
                    try {
                        $stmtFinIdem = $pdo->prepare("SELECT data FROM single_payments WHERE tenant_id = ? AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.idempotencyKey')) = ? LIMIT 1");
                        $stmtFinIdem->execute([$tenantId, $idemKey]);
                        $rowFin = $stmtFinIdem->fetch(PDO::FETCH_ASSOC);
                        if ($rowFin && !empty($rowFin['data'])) {
                            $existingFin = json_decode($rowFin['data'], true) ?: $payload;
                            $existingNo = $existingFin['voucherNo'] ?? ($existingFin['id'] ?? $offlineId);
                            $syncedResults[] = [
                                'type' => 'finance',
                                'offline_id' => $offlineId,
                                'real_id' => $existingNo,
                                'status' => 'synced',
                                'idempotent_hit' => true,
                                'synced_at' => date('Y-m-d H:i:s'),
                                'record' => $existingFin
                            ];
                            continue;
                        }
                    } catch (Throwable $e) {}
                }

                // v228 Wave-1 Atomic Parity Gate: enforce Fiscal Period Lock before committing offline queued transaction
                $offDocDate = trim((string)($payload['date'] ?? date('Y-m-d')));
                if (function_exists('assertFiscalPeriodOpen') && in_array($type, ['sales','sales_split','purchase','purchase_split','delivery','purchase_receipt','finance','stock_adjustment','warehouse_transfer'], true)) {
                    try {
                        assertFiscalPeriodOpen($pdo, (int)$tenantId, $offDocDate);
                    } catch (Throwable $eFpOff) {
                        $syncedResults[] = [
                            'type' => $type,
                            'offline_id' => $offlineId,
                            'real_id' => '',
                            'status' => 'rejected_fiscal_lock',
                            'error' => $eFpOff->getMessage()
                        ];
                        continue;
                    }
                }

                if ($type === 'sales') {
                    $sSeq = getSalesSequence($pdo, $tenantId);
                    $realId = $sSeq['nextInvoiceNo'];
                    $payload['invoiceNo'] = $realId;
                    $payload['id'] = $realId;
                    $payload['offline_id'] = $offlineId;
                    $payload['synced_at'] = date('Y-m-d H:i:s');
                    $payload['isOffline'] = false;
                    $payload['synced'] = true;
                    $payload = normalizeInvoiceRecord($payload, 'sales', $realId);
                    $payload['status'] = $payload['status'] ?? 'completed';
                    $payload['deleted'] = 0;
                    applyInvoiceEffectsInDB($pdo, $tenantId, 'sales', $payload, null);
                    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
                    $stmt = $pdo->prepare("INSERT INTO sales_invoices (tenant_id, invoice_no, data, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                    $stmt->execute([$tenantId, $realId, $json]);
                } elseif ($type === 'sales_split') {
                    $sSeq = getSalesSequence($pdo, $tenantId);
                    $realId = $sSeq['nextInvoiceNo'];
                    $payload['invoiceNo'] = $realId;
                    $payload['id'] = $realId;
                    $payload['offline_id'] = $offlineId;
                    $payload['isSplit'] = true;
                    $payload['synced_at'] = date('Y-m-d H:i:s');
                    $payload['isOffline'] = false;
                    $payload['synced'] = true;
                    $payload = normalizeInvoiceRecord($payload, 'sales', $realId);
                    $payload['status'] = 'split';
                    $payload['deleted'] = 0;
                    applyInvoiceEffectsInDB($pdo, $tenantId, 'sales_split', $payload, null);
                    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
                    $stmt = $pdo->prepare("INSERT INTO sales_invoices (tenant_id, invoice_no, data, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                    $stmt->execute([$tenantId, $realId, $json]);
                } elseif ($type === 'sales_return') {
                    $sSeq = getSalesSequence($pdo, $tenantId);
                    $realId = $sSeq['nextInvoiceNo'];
                    $payload['invoiceNo'] = $realId;
                    $payload['returnNo'] = $realId;
                    $payload['id'] = $realId;
                    $payload['offline_id'] = $offlineId;
                    $payload['isReturn'] = true;
                    $payload['type'] = 'sales_return';
                    $payload['synced_at'] = date('Y-m-d H:i:s');
                    $payload['isOffline'] = false;
                    $payload['synced'] = true;
                    $payload = normalizeInvoiceRecord($payload, 'sales', $realId);
                    $payload['status'] = 'returned';
                    $payload['deleted'] = 0;
                    // عكس الأثر المخزني والمالي لمرتجع المبيعات (بدون تمرير null بالمرجع)
                    $delPlaceholder = ['deleted' => true, 'invoiceNo' => $realId];
                    applyInvoiceEffectsInDB($pdo, $tenantId, 'sales', $delPlaceholder, $payload);
                    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
                    $stmt = $pdo->prepare("INSERT INTO sales_invoices (tenant_id, invoice_no, data, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                    $stmt->execute([$tenantId, $realId, $json]);
                } elseif ($type === 'purchase') {
                    $pSeq = getPurchaseSequence($pdo, $tenantId);
                    $realId = $pSeq['nextPurchaseNo'];
                    $payload['invoiceNo'] = $realId;
                    $payload['id'] = $realId;
                    $payload['offline_id'] = $offlineId;
                    $payload['synced_at'] = date('Y-m-d H:i:s');
                    $payload['isOffline'] = false;
                    $payload['synced'] = true;
                    $payload = normalizeInvoiceRecord($payload, 'purchase', $realId);
                    $payload['status'] = $payload['status'] ?? 'completed';
                    $payload['deleted'] = 0;
                    applyInvoiceEffectsInDB($pdo, $tenantId, 'purchase', $payload, null);
                    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
                    $stmt = $pdo->prepare("INSERT INTO purchase_invoices (tenant_id, invoice_no, data, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                    $stmt->execute([$tenantId, $realId, $json]);
                } elseif ($type === 'purchase_split') {
                    $pSeq = getPurchaseSequence($pdo, $tenantId);
                    $realId = $pSeq['nextPurchaseNo'];
                    $payload['invoiceNo'] = $realId;
                    $payload['id'] = $realId;
                    $payload['offline_id'] = $offlineId;
                    $payload['isSplit'] = true;
                    $payload['purchaseType'] = 'split';
                    $payload['synced_at'] = date('Y-m-d H:i:s');
                    $payload['isOffline'] = false;
                    $payload['synced'] = true;
                    $payload = normalizeInvoiceRecord($payload, 'purchase', $realId);
                    $payload['status'] = 'split';
                    $payload['deleted'] = 0;
                    applyInvoiceEffectsInDB($pdo, $tenantId, 'purchase_split', $payload, null);
                    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
                    $stmt = $pdo->prepare("INSERT INTO purchase_invoices (tenant_id, invoice_no, data, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                    $stmt->execute([$tenantId, $realId, $json]);
                } elseif ($type === 'purchase_return') {
                    $pSeq = getPurchaseSequence($pdo, $tenantId);
                    $realId = $pSeq['nextPurchaseNo'];
                    $payload['invoiceNo'] = $realId;
                    $payload['returnNo'] = $realId;
                    $payload['id'] = $realId;
                    $payload['offline_id'] = $offlineId;
                    $payload['isReturn'] = true;
                    $payload['type'] = 'purchase_return';
                    $payload['synced_at'] = date('Y-m-d H:i:s');
                    $payload['isOffline'] = false;
                    $payload['synced'] = true;
                    $payload = normalizeInvoiceRecord($payload, 'purchase', $realId);
                    $payload['status'] = 'returned';
                    $payload['deleted'] = 0;
                    // عكس الأثر المخزني والمالي لمرتجع المشتريات (بدون تمرير null بالمرجع)
                    $delPurPlaceholder = ['deleted' => true, 'invoiceNo' => $realId];
                    applyInvoiceEffectsInDB($pdo, $tenantId, 'purchase', $delPurPlaceholder, $payload);
                    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
                    $stmt = $pdo->prepare("INSERT INTO purchase_invoices (tenant_id, invoice_no, data, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                    $stmt->execute([$tenantId, $realId, $json]);
                } elseif ($type === 'delivery') {
                    $dSeq = getDeliverySequence($pdo, $tenantId);
                    $realId = $dSeq['nextDeliveryNo'];
                    $payload['deliveryNo'] = $realId;
                    $payload['id'] = $realId;
                    $payload['offline_id'] = $offlineId;
                    $payload['synced_at'] = date('Y-m-d H:i:s');
                    $payload['isOffline'] = false;
                    $payload['synced'] = true;
                    $payload['deleted'] = 0;
                    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
                    $stmt = $pdo->prepare("INSERT INTO delivery_notes (tenant_id, data, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
                    $stmt->execute([$tenantId, $json]);
                } elseif ($type === 'purchase_receipt') {
                    $rSeq = getReceiptSequence($pdo, $tenantId);
                    $realId = $rSeq['nextReceiptNo'];
                    $payload['receiptNo'] = $realId;
                    $payload['id'] = $realId;
                    $payload['offline_id'] = $offlineId;
                    $payload['isGRN'] = true;
                    $payload['type'] = 'purchase_receipt';
                    $payload['synced_at'] = date('Y-m-d H:i:s');
                    $payload['isOffline'] = false;
                    $payload['synced'] = true;
                    $payload['supplierId'] = $payload['supplierId'] ?? ($payload['supplierName'] ?? 'مورد');
                    $payload['date'] = $payload['date'] ?? date('Y-m-d');
                    $payload['netTotal'] = 0;
                    $payload['status'] = 'received';
                    $payload['deleted'] = 0;
                    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
                    $stmt = $pdo->prepare("INSERT INTO purchase_invoices (tenant_id, invoice_no, data, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                    $stmt->execute([$tenantId, $realId, $json]);
                } elseif ($type === 'finance') {
                    $fSeq = getFinanceSequence($pdo, $tenantId);
                    $realId = (!empty($payload['isGrouped']) && !empty($payload['voucherNo']) && strpos((string)$payload['voucherNo'], 'M') === 0)
                        ? $payload['voucherNo']
                        : $fSeq['nextVoucherNo'];
                    $payload['voucherNo'] = $realId;
                    $payload['id'] = $realId;
                    $payload['offline_id'] = $offlineId;
                    $payload['synced_at'] = date('Y-m-d H:i:s');
                    $payload['isOffline'] = false;
                    $payload['synced'] = true;
                    if ($idemKey !== '' && empty($payload['idempotencyKey'])) {
                        $payload['idempotencyKey'] = $idemKey;
                    }
                    $payload = normalizeVoucherRecord($payload, $realId);
                    applyInvoiceEffectsInDB($pdo, $tenantId, 'finance', $payload, null);
                    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
                    if (!empty($payload['isGrouped'])) {
                        $targetTbl = (isset($payload['type']) && $payload['type'] === 'receipt') ? 'receipts' : 'payments';
                        $stmt = $pdo->prepare("INSERT INTO `$targetTbl` (tenant_id, data, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
                        $stmt->execute([$tenantId, $json]);
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO single_payments (tenant_id, data, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
                        $stmt->execute([$tenantId, $json]);
                    }
                } elseif ($type === 'journal_entry' || $type === 'journal_voucher') {
                    $jSeq = getJournalSequence($pdo, $tenantId);
                    $realId = $jSeq['nextJournalNo'];
                    $payload['voucherNo'] = $realId;
                    $payload['id'] = $realId;
                    $payload['offline_id'] = $offlineId;
                    $payload['synced_at'] = date('Y-m-d H:i:s');
                    $payload['isOffline'] = false;
                    $payload['synced'] = true;
                    $payload['deleted'] = 0;
                    applyInvoiceEffectsInDB($pdo, $tenantId, 'journal_entry', $payload, null);
                    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
                    try {
                        $stmt = $pdo->prepare("INSERT INTO journal_vouchers (tenant_id, jv_no, data, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                        $stmt->execute([$tenantId, $realId, $json]);
                    } catch (Throwable $e) {
                        $stmt = $pdo->prepare("INSERT INTO journal_vouchers (tenant_id, data) VALUES (?, ?)");
                        $stmt->execute([$tenantId, $json]);
                    }
                } elseif ($type === 'stock_adjustment') {
                    $iSeq = getInventorySequence($pdo, $tenantId, 'I');
                    $realId = $iSeq['nextDocNo'];
                    $payload['docNo'] = $realId;
                    $payload['id'] = $realId;
                    $payload['offline_id'] = $offlineId;
                    $payload['synced_at'] = date('Y-m-d H:i:s');
                    $payload['isOffline'] = false;
                    $payload['synced'] = true;
                    $payload['deleted'] = 0;
                    applyInvoiceEffectsInDB($pdo, $tenantId, 'stock_adjustment', $payload, null);
                    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
                    $stmt = $pdo->prepare("INSERT INTO inventory (tenant_id, data, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
                    $stmt->execute([$tenantId, $json]);
                } elseif ($type === 'warehouse_transfer') {
                    $tSeq = getInventorySequence($pdo, $tenantId, 'T');
                    $realId = $tSeq['nextDocNo'];
                    $payload['docNo'] = $realId;
                    $payload['id'] = $realId;
                    $payload['offline_id'] = $offlineId;
                    $payload['synced_at'] = date('Y-m-d H:i:s');
                    $payload['isOffline'] = false;
                    $payload['synced'] = true;
                    $payload['deleted'] = 0;
                    applyInvoiceEffectsInDB($pdo, $tenantId, 'warehouse_transfer', $payload, null);
                    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
                    $stmt = $pdo->prepare("INSERT INTO inventory (tenant_id, data, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
                    $stmt->execute([$tenantId, $json]);
                } elseif ($type === 'save_item') {
                    $itemRec = $payload['record'] ?? $payload;
                    $realId = trim((string)($itemRec['code'] ?? ($itemRec['id'] ?? ('ITM-' . time()))));
                    $itemRec['id'] = $realId;
                    $itemRec['code'] = $realId;
                    $itemRec['synced_at'] = date('Y-m-d H:i:s');
                    try {
                        $stmtItm = $pdo->prepare("INSERT INTO items (tenant_id, data, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
                        $stmtItm->execute([$tenantId, json_encode($itemRec, JSON_UNESCAPED_UNICODE)]);
                    } catch (Throwable $e) {}
                    $payload = $itemRec;
                }

                if ($idemKey !== '' && $realId !== '') {
                    try {
                        $stmtLog = $pdo->prepare("INSERT INTO sync_queue (id, entity_name, record_id, operation, payload, status, created_at, synced_at) VALUES (?, ?, ?, 'INSERT', ?, 'SYNCED', NOW(), NOW()) ON DUPLICATE KEY UPDATE record_id = VALUES(record_id), status = 'SYNCED', synced_at = NOW()");
                        $stmtLog->execute([$idemKey, $type, $realId, json_encode($payload, JSON_UNESCAPED_UNICODE)]);
                    } catch (Throwable $e) {}
                }

                // v228 Wave-1 Atomic Parity: Forensic Audit + Posted-Only WhatsApp Notifier for synced offline batch documents
                if ($realId !== '') {
                    try {
                        if (function_exists('logForensicAudit')) {
                            $whoOff = function_exists('erpResolveActor') ? erpResolveActor($pdo, (int)$tenantId) : ['actor' => 'mobile_offline'];
                            logForensicAudit($pdo, (int)$tenantId, (string)($whoOff['actor'] ?? 'mobile_offline'), 'OFFLINE_SYNC_' . strtoupper($type), 'mirror_sync', (string)$realId, null, ['offline_id' => $offlineId, 'date' => $payload['date'] ?? date('Y-m-d'), 'total' => $payload['total'] ?? $payload['amount'] ?? null]);
                        }
                        $waResMap = [
                            'sales' => 'sales_invoices',
                            'sales_split' => 'sales_invoices',
                            'purchase' => 'purchase_invoices',
                            'purchase_split' => 'purchase_invoices',
                            'delivery' => 'delivery_notes',
                            'purchase_receipt' => 'purchase_invoices',
                            'finance' => 'single_payments'
                        ];
                        if (isset($waResMap[$type])) {
                            __msDispatchTransactionWhatsApp($pdo, (int)$tenantId, $waResMap[$type], (string)$realId, $payload, null);
                        }
                    } catch (Throwable $eOffGov) {}
                }

                $syncedResults[] = [
                    'type' => $type,
                    'offline_id' => $offlineId,
                    'real_id' => $realId,
                    'status' => 'synced',
                    'synced_at' => date('Y-m-d H:i:s'),
                    'record' => $payload
                ];
            }

            echo json_encode([
                'success' => true,
                'message' => 'تم ترحيل الدفعة الأوفلاين بنجاح وتخصيص الأرقام الحقيقية في قاعدة البيانات',
                'count' => count($syncedResults),
                'synced' => $syncedResults
            ], JSON_UNESCAPED_UNICODE);
            break;

        // ═════════════════════════════════════════════════════════
        // 6.7 SAVE MANUAL JOURNAL ENTRY (تسوية قيود مالية / قيد يومية يدوي)
        // ═════════════════════════════════════════════════════════
        case 'save_journal_entry':
            $raw = ($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'));
            $data = json_decode($raw, true) ?: $_POST;
            if (!$data) {
                echo json_encode(['success' => false, 'error' => 'بيانات قيد التسوية فارغة'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $isPureDeleteJ = !empty($data['deleted']) || !empty($data['isDeleted']);
            $isEditJ = !empty($data['isEdit']) || $isPureDeleteJ;
            $idemKey = $isEditJ ? '' : trim((string)($data['idempotencyKey'] ?? ($data['idempotency_key'] ?? '')));
            if ($idemKey !== '' && !$isEditJ) {
                try {
                    $stIdJ = $pdo->prepare("SELECT data FROM journal_vouchers WHERE tenant_id = ? AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.idempotencyKey')) = ? LIMIT 1");
                    $stIdJ->execute([$tenantId, $idemKey]);
                    if ($rJ = $stIdJ->fetch(PDO::FETCH_ASSOC)) {
                        $jRec = json_decode((string)$rJ['data'], true) ?: [];
                        echo json_encode(['success' => true, 'idempotent' => true, 'voucherNo' => $jRec['voucherNo'] ?? $jRec['id'] ?? '', 'record' => $jRec], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                } catch (Throwable $eJ) {}
                $data['idempotencyKey'] = $idemKey;
            }

            $jSeq = getJournalSequence($pdo, $tenantId);
            $jvNo = trim($data['voucherNo'] ?? ($data['id'] ?? ''));
            if (!$isEditJ && (empty($jvNo) || $jvNo === 'new' || strpos($jvNo, 'JV-2026') === 0 || strpos($jvNo, 'أوفلاين') !== false)) {
                $jvNo = $jSeq['nextJournalNo'];
            }
            $data['voucherNo'] = $jvNo;
            $data['id'] = $jvNo;
            $data['date'] = $data['date'] ?? date('Y-m-d');
            $data['status'] = $isPureDeleteJ ? 'deleted' : 'posted';
            $data['deleted'] = $isPureDeleteJ ? 1 : 0;
            $data['updatedAt'] = date('Y-m-d H:i:s');

            $amount = (float)($data['amount'] ?? ($data['totalDebit'] ?? ($data['totalAmount'] ?? 0)));
            $debitAccName = trim((string)($data['debitAccountName'] ?? 'حساب مدين'));
            $creditAccName = trim((string)($data['creditAccountName'] ?? 'حساب دائن'));
            if (!$isPureDeleteJ && (empty($data['lines']) || !is_array($data['lines']))) {
                $data['lines'] = [
                    ['accountId' => $data['debitAccountId'] ?? 'debit', 'accountName' => $debitAccName, 'debit' => $amount, 'credit' => 0, 'notes' => $data['notes'] ?? ''],
                    ['accountId' => $data['creditAccountId'] ?? 'credit', 'accountName' => $creditAccName, 'debit' => 0, 'credit' => $amount, 'notes' => $data['notes'] ?? '']
                ];
            }

            $jvOldRow = null;
            try {
                $stJvOld = $pdo->prepare("SELECT id, data FROM journal_vouchers WHERE tenant_id = ? AND (jv_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) ORDER BY id DESC LIMIT 1");
                $stJvOld->execute([$tenantId, $jvNo, $jvNo, $jvNo]);
                $jvOldRow = $stJvOld->fetch(PDO::FETCH_ASSOC) ?: null;
            } catch (Throwable $eJv) {}
            $oldJvObj = ($jvOldRow && !empty($jvOldRow['data'])) ? (json_decode((string)$jvOldRow['data'], true) ?: null) : null;
            if ($jvOldRow && is_array($oldJvObj)) {
                $oldJvDate = trim((string)($oldJvObj['date'] ?? ''));
                if ($oldJvDate !== '') {
                    try { assertFiscalPeriodOpen($pdo, (int)$tenantId, $oldJvDate); } catch (Throwable $eFpJv) {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                        http_response_code(403);
                        echo json_encode(['success' => false, 'governance_blocked' => true, 'kind' => 'fiscal_period_closed', 'error' => $eFpJv->getMessage()], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                }
                __msGovGate($pdo, (int)$tenantId, 'journal_vouchers', $oldJvObj, $data, (string)$jvNo);
            }
            if ($jvOldRow || !$isPureDeleteJ) applyInvoiceEffectsInDB($pdo, $tenantId, 'journal_entry', $data, $oldJvObj);
            $jsonRecord = json_encode($data, JSON_UNESCAPED_UNICODE);

            if ($isPureDeleteJ) {
                try {
                    $pdo->prepare("DELETE FROM journal_vouchers WHERE tenant_id = ? AND (jv_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?)")->execute([$tenantId, $jvNo, $jvNo, $jvNo]);
                    $pdo->prepare("DELETE FROM gl_entries WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherId')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.ref')) = ?)")->execute([$tenantId, $jvNo, $jvNo, $jvNo, $jvNo]);
                    $pdo->prepare("DELETE FROM sync_queue WHERE record_id = ?")->execute([$jvNo]);
                } catch (Throwable $eJdel) {}
                $whoJv = resolveAuthenticatedErpActor($pdo, (int)$tenantId);
                logForensicAudit($pdo, (int)$tenantId, (string)($whoJv['actor'] ?? 'anonymous'), 'DELETE_JOURNAL', 'journal_vouchers', (string)$jvNo, $oldJvObj, ['deleted' => true]);
                echo json_encode(['success' => true, 'deleted' => true, 'voucherNo' => $jvNo], JSON_UNESCAPED_UNICODE);
                break;
            }
            if ($jvOldRow) {
                try {
                    $pdo->prepare("UPDATE journal_vouchers SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([$jsonRecord, $jvOldRow['id'], $tenantId]);
                    $pdo->prepare("DELETE FROM gl_entries WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherId')) = ?)")->execute([$tenantId, $jvNo, $jvNo, $jvNo]);
                } catch (Throwable $eJu) {}
            } else {
                try {
                    $stmtIns = $pdo->prepare("INSERT INTO journal_vouchers (tenant_id, jv_no, data, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                    $stmtIns->execute([$tenantId, $jvNo, $jsonRecord]);
                } catch (Throwable $e) {
                    $stmtIns = $pdo->prepare("INSERT INTO journal_vouchers (tenant_id, data) VALUES (?, ?)");
                    $stmtIns->execute([$tenantId, $jsonRecord]);
                }
            }

            // أيضاً نسجّل القيود في gl_entries للتوافق مع دفتر الأستاذ العام باللابتوب
            try {
                foreach ($data['lines'] as $idx => $line) {
                    $glEntry = [
                        'id' => $jvNo . '-' . ($idx + 1),
                        'voucherId' => $jvNo,
                        'voucherNo' => $jvNo,
                        'date' => $data['date'],
                        'accountId' => $line['accountId'] ?? '',
                        'accountName' => $line['accountName'] ?? '',
                        'debit' => (float)($line['debit'] ?? 0),
                        'credit' => (float)($line['credit'] ?? 0),
                        'description' => $data['notes'] ?? 'قيد تسوية يومية',
                        'source' => 'mobile_journal',
                        'deleted' => 0
                    ];
                    $stmtGl = $pdo->prepare("INSERT INTO gl_entries (tenant_id, data, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
                    $stmtGl->execute([$tenantId, json_encode($glEntry, JSON_UNESCAPED_UNICODE)]);
                }
            } catch (Throwable $e) {}

            $updatedJSeq = getJournalSequence($pdo, $tenantId);
            echo json_encode([
                'success' => true,
                'message' => 'تم اعتماد وترحيل قيد التسوية المحاسبي وتحديث الأرصدة في قاعدة البيانات فوراً',
                'voucherNo' => $jvNo,
                'nextJournalNo' => $updatedJSeq['nextJournalNo'],
                'record' => $data
            ], JSON_UNESCAPED_UNICODE);
            break;

        // ═════════════════════════════════════════════════════════
        // 6.8 SAVE STOCK ADJUSTMENT (تسوية الجرد المخزني وفروقات التالف)
        // ═════════════════════════════════════════════════════════
        case 'save_stock_adjustment':
            $raw = ($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'));
            $data = json_decode($raw, true) ?: $_POST;
            if (!$data) {
                echo json_encode(['success' => false, 'error' => 'بيانات تسوية الجرد فارغة'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $iSeq = getInventorySequence($pdo, $tenantId, 'I');
            $docNo = trim($data['docNo'] ?? ($data['id'] ?? ''));
            if (empty($docNo) || $docNo === 'new' || strpos($docNo, 'ADJ-2026') === 0 || strpos($docNo, 'أوفلاين') !== false) {
                $docNo = $iSeq['nextDocNo'];
            }
            $data['docNo'] = $docNo;
            $data['id'] = $docNo;
            $data['type'] = 'stock_adjustment';
            $data['date'] = $data['date'] ?? date('Y-m-d');
            if (function_exists('assertFiscalPeriodOpen')) {
                try { assertFiscalPeriodOpen($pdo, (int)$tenantId, (string)$data['date']); } catch (Throwable $eFpAdj) {
                    http_response_code(423);
                    echo json_encode(['success' => false, 'error' => $eFpAdj->getMessage(), 'code' => 'FISCAL_PERIOD_LOCKED'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
            $data['status'] = 'approved';
            $data['deleted'] = 0;
            $data['updatedAt'] = date('Y-m-d H:i:s');

            applyInvoiceEffectsInDB($pdo, $tenantId, 'stock_adjustment', $data, null);
            $jsonRecord = json_encode($data, JSON_UNESCAPED_UNICODE);

            $stmtIns = $pdo->prepare("INSERT INTO inventory (tenant_id, data, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
            $stmtIns->execute([$tenantId, $jsonRecord]);

            if (function_exists('logForensicAudit')) {
                try {
                    $whoAdj = function_exists('erpResolveActor') ? erpResolveActor($pdo, (int)$tenantId) : ['actor' => 'mobile'];
                    logForensicAudit($pdo, (int)$tenantId, (string)($whoAdj['actor'] ?? 'mobile'), 'STOCK_ADJUSTMENT', 'inventory', (string)$docNo, null, $data);
                } catch (Throwable $eAudAdj) {}
            }

            __msTouchStockLedger($pdo, (int)$tenantId);
            $updatedISeq = getInventorySequence($pdo, $tenantId, 'I');
            echo json_encode([
                'success' => true,
                'message' => 'تم اعتماد تسوية الجرد وتحديث رصيد الصنف في قاعدة البيانات فوراً',
                'docNo' => $docNo,
                'nextDocNo' => $updatedISeq['nextDocNo'],
                'record' => $data
            ], JSON_UNESCAPED_UNICODE);
            break;

        // ═════════════════════════════════════════════════════════
        // 6.9 SAVE WAREHOUSE TRANSFER (تحويل ومناقلة بين المخازن)
        // ═════════════════════════════════════════════════════════
        case 'save_warehouse_transfer':
            $raw = ($rawBodyString !== '' ? $rawBodyString : file_get_contents('php://input'));
            $data = json_decode($raw, true) ?: $_POST;
            if (!$data) {
                echo json_encode(['success' => false, 'error' => 'بيانات التحويل المخزني فارغة'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $trDate = trim((string)($data['date'] ?? date('Y-m-d')));
            if ($trDate !== '') {
                try { assertFiscalPeriodOpen($pdo, (int)$tenantId, $trDate); } catch (Throwable $eFpTr) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    http_response_code(403);
                    echo json_encode(['success' => false, 'governance_blocked' => true, 'kind' => 'fiscal_period_closed', 'error' => $eFpTr->getMessage()], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
            $whMapTrG = [];
            try {
                $stWtg = $pdo->prepare("SELECT data FROM warehouses WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stWtg->execute([$tenantId]);
                foreach ($stWtg->fetchAll(PDO::FETCH_COLUMN) as $wj) {
                    $wd = json_decode($wj, true);
                    if (is_array($wd) && !empty($wd['id'])) { $whMapTrG[trim((string)($wd['name'] ?? ''))] = (string)$wd['id']; $whMapTrG[(string)$wd['id']] = (string)$wd['id']; }
                }
            } catch (Throwable $eWtg) {}
            $fromRawG = trim((string)($data['fromWarehouseId'] ?? $data['fromWarehouse'] ?? ''));
            $toRawG = trim((string)($data['toWarehouseId'] ?? $data['toWarehouse'] ?? ''));
            $fromWhG = $whMapTrG[$fromRawG] ?? $fromRawG;
            $toWhG = $whMapTrG[$toRawG] ?? $toRawG;
            if ($fromWhG === '' || $toWhG === '' || $fromWhG === $toWhG) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                http_response_code(400);
                echo json_encode(['success' => false, 'governance_blocked' => true, 'error' => 'مرفوض (حوكمة وقائية): يجب تحديد مخزن مصدر ومخزن وجهة مختلفين للتحويل.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $trLinesG = (!empty($data['items']) && is_array($data['items'])) ? $data['items'] : [$data];
            foreach ($trLinesG as $tlG) {
                $fTrG = (float)($tlG['customFactor'] ?? $tlG['factor'] ?? $tlG['unitFactor'] ?? 1); if ($fTrG <= 0) $fTrG = 1.0;
                $qTrG = (float)($tlG['customBaseQty'] ?? 0);
                if ($qTrG <= 0) $qTrG = round((float)($tlG['qty'] ?? $tlG['quantity'] ?? 0) * $fTrG, 4);
                $iNmG = trim((string)($tlG['itemName'] ?? $tlG['name'] ?? ''));
                $iIdG = trim((string)($tlG['itemId'] ?? $tlG['id'] ?? ''));
                if ($qTrG <= 0 || ($iNmG === '' && $iIdG === '')) continue;
                $stTrIt = $pdo->prepare("SELECT id, data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?) LIMIT 1 FOR UPDATE");
                $stTrIt->execute([$tenantId, $iIdG ?: $iNmG, $iIdG ?: $iNmG, $iNmG]);
                if ($rTrIt = $stTrIt->fetch(PDO::FETCH_ASSOC)) {
                    $itDG = json_decode((string)$rTrIt['data'], true) ?: [];
                    $availTr = (isset($itDG['stock']) && is_array($itDG['stock']) && array_keys($itDG['stock']) !== range(0, count($itDG['stock']) - 1))
                        ? (float)($itDG['stock'][$fromWhG] ?? 0) : (float)($itDG['quantity'] ?? $itDG['stock'] ?? 0);
                    if (($availTr - $qTrG) < -0.0001) {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                        http_response_code(409);
                        echo json_encode(['success' => false, 'governance_blocked' => true, 'error' => "مرفوض (منع الرصيد السالب): رصيد ({$iNmG}) في المخزن المصدر ({$availTr}) لا يكفي لتحويل ({$qTrG})!"], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                }
            }

            $tSeq = getInventorySequence($pdo, $tenantId, 'T');
            $docNo = trim($data['docNo'] ?? ($data['id'] ?? ''));
            if (empty($docNo) || $docNo === 'new' || strpos($docNo, 'TR-2026') === 0 || strpos($docNo, 'أوفلاين') !== false) {
                $docNo = $tSeq['nextDocNo'];
            }
            $data['docNo'] = $docNo;
            $data['id'] = $docNo;
            $data['type'] = 'warehouse_transfer';
            $data['date'] = $trDate;
            $data['status'] = 'completed';
            $data['deleted'] = 0;
            $data['updatedAt'] = date('Y-m-d H:i:s');

            applyInvoiceEffectsInDB($pdo, $tenantId, 'warehouse_transfer', $data, null);
            $jsonRecord = json_encode($data, JSON_UNESCAPED_UNICODE);

            $stmtIns = $pdo->prepare("INSERT INTO inventory (tenant_id, data, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
            $stmtIns->execute([$tenantId, $jsonRecord]);
            $whoTr = resolveAuthenticatedErpActor($pdo, (int)$tenantId);
            logForensicAudit($pdo, (int)$tenantId, (string)($whoTr['actor'] ?? 'anonymous'), 'WAREHOUSE_TRANSFER', 'stock_transfers', (string)$docNo, null, $data);

            __msTouchStockLedger($pdo, (int)$tenantId);
            $updatedTSeq = getInventorySequence($pdo, $tenantId);
            echo json_encode([
                'success' => true,
                'message' => 'تم اعتماد أمر التحويل المخزني وتحديث أرصدة المستودعات في قاعدة البيانات فوراً',
                'docNo' => $docNo,
                'nextDocNo' => $updatedTSeq['nextDocNo'],
                'record' => $data
            ], JSON_UNESCAPED_UNICODE);
            break;

        // ═════════════════════════════════════════════════════════
        // 7. GET RECENT TRANSACTIONS FOR MIRROR SYNC ON DEVICES
        // ═════════════════════════════════════════════════════════
        case 'get_recent_sales':
            $salesLim = min(2000, max(60, (int)($_GET['limit'] ?? 500)));
            try {
                $stmt = $pdo->prepare("SELECT id, invoice_no, data, created_at FROM sales_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT $salesLim");
                $stmt->execute([$tenantId]);
            } catch (Throwable $e) {
                $stmt = $pdo->prepare("SELECT id, data, created_at FROM sales_invoices WHERE tenant_id = ? ORDER BY id DESC LIMIT $salesLim");
                $stmt->execute([$tenantId]);
            }
            $list = [];
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'] ?? '', true) ?: [];
                if (!empty($d['deleted']) && empty($d['wasSplit'])) continue;
                $invNo = ($r['invoice_no'] ?? '') ?: ($d['invoiceNo'] ?? ($d['id'] ?? ('S-' . $r['id'])));
                if (empty($d['date']) && !empty($r['created_at'])) {
                    $d['date'] = date('Y-m-d', strtotime($r['created_at']));
                }
                $d = normalizeInvoiceRecord($d, 'sales', (string)$invNo);
                $list[] = $d;
            }
            $salesSeq = getSalesSequence($pdo, $tenantId);
            echo json_encode(['success' => true, 'sales' => $list, 'nextInvoiceNo' => $salesSeq['nextInvoiceNo']], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_recent_purchases':
            $purLim = min(2000, max(60, (int)($_GET['limit'] ?? 500)));
            try {
                $stmt = $pdo->prepare("SELECT id, invoice_no, data, created_at FROM purchase_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT $purLim");
                $stmt->execute([$tenantId]);
            } catch (Throwable $e) {
                $stmt = $pdo->prepare("SELECT id, data, created_at FROM purchase_invoices WHERE tenant_id = ? ORDER BY id DESC LIMIT $purLim");
                $stmt->execute([$tenantId]);
            }
            $list = [];
            $receipts = [];
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'] ?? '', true) ?: [];
                if (!empty($d['deleted'])) continue;
                $purNo = ($r['invoice_no'] ?? '') ?: ($d['invoiceNo'] ?? ($d['receiptNo'] ?? ($d['id'] ?? ('P-' . $r['id']))));
                if (!empty($d['isGRN']) || ($d['type'] ?? '') === 'purchase_receipt' || strpos((string)$purNo, 'REC-') === 0) {
                    $d['receiptNo'] = $d['receiptNo'] ?? $purNo;
                    $d['id'] = $d['receiptNo'];
                    $receipts[] = $d;
                    continue;
                }
                if (empty($d['date']) && !empty($r['created_at'])) {
                    $d['date'] = date('Y-m-d', strtotime($r['created_at']));
                }
                $d = normalizeInvoiceRecord($d, 'purchase', (string)$purNo);
                $list[] = $d;
            }
            $purSeq = getPurchaseSequence($pdo, $tenantId);
            echo json_encode(['success' => true, 'purchases' => $list, 'receipts' => $receipts, 'nextPurchaseNo' => $purSeq['nextPurchaseNo']], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_recent_vouchers':
            try {
                $stmt = $pdo->prepare("SELECT id, data, created_at FROM single_payments WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 60");
                $stmt->execute([$tenantId]);
            } catch (Throwable $e) {
                $stmt = $pdo->prepare("SELECT id, data, created_at FROM single_payments WHERE tenant_id = ? ORDER BY id DESC LIMIT 60");
                $stmt->execute([$tenantId]);
            }
            $list = [];
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'] ?? '', true) ?: [];
                if (!empty($d['deleted'])) continue;
                $vNo = $d['voucherNo'] ?? ($d['id'] ?? ('E-' . $r['id']));
                if (empty($d['date']) && !empty($r['created_at'])) {
                    $d['date'] = date('Y-m-d', strtotime($r['created_at']));
                }
                $d = normalizeVoucherRecord($d, (string)$vNo);
                $list[] = $d;
            }
            $finSeq = getFinanceSequence($pdo, $tenantId);
            echo json_encode(['success' => true, 'vouchers' => $list, 'nextVoucherNo' => $finSeq['nextVoucherNo']], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_recent_deliveries':
            $stmt = $pdo->prepare("SELECT id, data, frontend_id, created_at FROM delivery_notes WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 50");
            $stmt->execute([$tenantId]);
            $list = [];
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'], true) ?: [];
                $dNo = $r['frontend_id'] ?: ($d['deliveryNo'] ?? ($d['id'] ?? ('DEL-' . $r['id'])));
                $d['deliveryNo'] = $dNo;
                $d['id'] = $dNo;
                $list[] = $d;
            }
            $delSeq = getDeliverySequence($pdo, $tenantId);
            echo json_encode(['success' => true, 'deliveries' => $list, 'nextDeliveryNo' => $delSeq['nextDeliveryNo']], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_recent_journals':
            $stmt = $pdo->prepare("SELECT id, data, frontend_id, created_at FROM journal_vouchers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 50");
            $stmt->execute([$tenantId]);
            $list = [];
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'], true) ?: [];
                $jNo = $r['frontend_id'] ?: ($d['voucherNo'] ?? ($d['id'] ?? ('J-' . $r['id'])));
                $d['voucherNo'] = $jNo;
                $d['id'] = $jNo;
                $list[] = $d;
            }
            $jSeq = getJournalSequence($pdo, $tenantId);
            echo json_encode(['success' => true, 'journals' => $list, 'nextJournalNo' => $jSeq['nextJournalNo']], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_recent_inventory_docs':
            $stmt = $pdo->prepare("SELECT id, data, frontend_id, created_at FROM inventory WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 50");
            $stmt->execute([$tenantId]);
            $list = [];
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'], true) ?: [];
                $docNo = $r['frontend_id'] ?: ($d['docNo'] ?? ($d['id'] ?? ('I-' . $r['id'])));
                $d['docNo'] = $docNo;
                $d['id'] = $docNo;
                $list[] = $d;
            }
            $iSeq = getInventorySequence($pdo, $tenantId, 'I');
            echo json_encode(['success' => true, 'inventory_docs' => $list, 'nextDocNo' => $iSeq['nextDocNo']], JSON_UNESCAPED_UNICODE);
            break;

        // ═════════════════════════════════════════════════════════
        // 8. REAL-TIME CURRENCY EXCHANGE RATE (SYSTEM-WIDE)
        // ═════════════════════════════════════════════════════════
        case 'get_currency_rate':
            $rate = 0;
            $details = [];
            $tidCur = intval($tenantId);
            $tKey = 'tenant_rate_' . $tidCur;
            $tCrKey = 'tenant_' . $tidCur . '_erp_currency_rates_v1';
            $tUsdKey = 'tenant_' . $tidCur . '_erp_rate_usd';
            $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN (?, ?, ?, 'exchange_rate', 'erp_rate_usd', 'erp_currency_rates_v1')");
            $stmt->execute([$tKey, $tCrKey, $tUsdKey]);
            $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

            if ($tidCur > 0 && !empty($rows[$tKey])) {
                $val = $rows[$tKey];
                if (is_numeric($val) && (float)$val > 1) {
                    $rate = (float)$val;
                } else {
                    $d = json_decode($val, true);
                    if (is_array($d)) {
                        $details = $d;
                        if (!empty($d['current']) && (float)$d['current'] > 1) $rate = (float)$d['current'];
                        elseif (!empty($d['rate']) && (float)$d['rate'] > 1) $rate = (float)$d['rate'];
                        elseif (!empty($d['rateUSD']) && (float)$d['rateUSD'] > 1) $rate = (float)$d['rateUSD'];
                    }
                }
            }
            if ($tidCur > 0 && $rate <= 1 && !empty($rows[$tCrKey])) {
                $ratesObjT = json_decode($rows[$tCrKey], true);
                if (is_array($ratesObjT) && !empty($ratesObjT['USD']) && (float)$ratesObjT['USD'] > 1) {
                    $rate = (float)$ratesObjT['USD'];
                }
            }
            if ($tidCur > 0 && $rate <= 1 && !empty($rows[$tUsdKey]) && is_numeric($rows[$tUsdKey]) && (float)$rows[$tUsdKey] > 1) {
                $rate = (float)$rows[$tUsdKey];
            }
            if ($rate <= 1 && !empty($rows['exchange_rate'])) {
                $val = $rows['exchange_rate'];
                if (is_numeric($val) && (float)$val > 1) {
                    $rate = (float)$val;
                } else {
                    $d = json_decode($val, true);
                    if (is_array($d)) {
                        if (empty($details)) $details = $d;
                        if (!empty($d['rate']) && (float)$d['rate'] > 1) $rate = (float)$d['rate'];
                        elseif (!empty($d['current']) && (float)$d['current'] > 1) $rate = (float)$d['current'];
                        elseif (!empty($d['USD']) && (float)$d['USD'] > 1) $rate = (float)$d['USD'];
                    }
                }
            }
            if ($rate <= 1 && !empty($rows['erp_rate_usd']) && is_numeric($rows['erp_rate_usd'])) {
                $rate = (float)$rows['erp_rate_usd'];
            }
            if ($rate <= 1 && !empty($rows['erp_currency_rates_v1'])) {
                $ratesObj = json_decode($rows['erp_currency_rates_v1'], true);
                if (!empty($ratesObj['USD'])) $rate = (float)$ratesObj['USD'];
            }
            if ($rate <= 1) {
                $rate = 5999.0;
            }

            echo json_encode([
                'success' => true,
                'rate' => $rate,
                'currency' => 'USD',
                'tenant_id' => $tidCur,
                'details' => $details
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'save_currency_rate':
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                throw new Exception('يجب استخدام طلب POST مصادق عليه لتعديل سعر الصرف');
            }
            $isLocalEnvRate = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'], true) || strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost:') === 0;
            if (!$isLocalEnvRate) {
                $rateActor = resolveAuthenticatedErpActor($pdo, (int)$tenantId);
                if (empty($rateActor['authenticated'])) {
                    throw new Exception('غير مصرح بتعديل سعر الصرف بدون تسجيل دخول');
                }
            }
            $newRate = 0;
            if (isset($_POST['rate'])) {
                $newRate = (float)$_POST['rate'];
            } elseif (isset($rawInput['rate'])) {
                $newRate = (float)$rawInput['rate'];
            }
            if ($newRate <= 0) {
                throw new Exception('القيمة المدخلة لسعر الصرف غير صالحة');
            }

            $activeTidSync = intval($tenantId ?: 0);
            if ($activeTidSync <= 0) {
                http_response_code(401);
                echo json_encode(['status' => 'error', 'message' => 'Unauthorized: Tenant context required']);
                exit;
            }
            $tKeySync = 'tenant_rate_' . $activeTidSync;
            $tCrKeySync = 'tenant_' . $activeTidSync . '_erp_currency_rates_v1';

            // 1. Load existing tenant history
            $stmt = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'exchange_rate') ORDER BY (setting_key = ?) DESC LIMIT 1");
            $stmt->execute([$tKeySync, $tKeySync]);
            $curVal = $stmt->fetchColumn();
            $d = $curVal ? json_decode($curVal, true) : null;
            $oldRate = 0;
            if (is_array($d)) {
                $oldRate = (float)($d['rate'] ?? ($d['current'] ?? 0));
                $d['rate'] = $newRate;
                $d['current'] = $newRate;
                $trend = ($newRate >= $oldRate) ? 'up' : 'down';
                $d['trend'] = $trend;
                if (!isset($d['history']) || !is_array($d['history'])) $d['history'] = [];
                $d['history'][] = [
                    'date' => date('Y-m-d'),
                    'time' => date('H:i'),
                    'rate' => $newRate,
                    'old_rate' => $oldRate,
                    'trend' => $trend,
                    'source' => 'system_sync'
                ];
                if (count($d['history']) > 50) $d['history'] = array_slice($d['history'], -50);
            } else {
                $d = ['rate' => $newRate, 'current' => $newRate, 'trend' => 'up', 'history' => [['date' => date('Y-m-d'), 'rate' => $newRate, 'source' => 'system_sync']]];
            }

            // 2. Save tenant-isolated rate and currency rates
            $tenantPayload = json_encode([
                'current' => $newRate,
                'rate' => $newRate,
                'rateUSD' => $newRate,
                'exchangeMode' => 'manual',
                'visible' => true,
                'history' => $d['history'] ?? [],
                'updatedAt' => round(microtime(true) * 1000)
            ], JSON_UNESCAPED_UNICODE);
            $stmtUpTen = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
            $stmtUpTen->execute([$tKeySync, $tenantPayload]);
            $stmtUpTen->execute(['tenant_' . $activeTidSync . '_erp_rate_usd', (string)$newRate]);

            $stmtCr = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'erp_currency_rates_v1') ORDER BY (setting_key = ?) DESC LIMIT 1");
            $stmtCr->execute([$tCrKeySync, $tCrKeySync]);
            $crVal = $stmtCr->fetchColumn();
            $rates = $crVal ? json_decode($crVal, true) : [];
            if (!is_array($rates)) $rates = [];
            $rates['USD'] = $newRate;
            $rates['SDG'] = 1;
            $stmtUpTen->execute([$tCrKeySync, json_encode($rates, JSON_UNESCAPED_UNICODE)]);

            // Only update global fallback keys if saving on the primary tenant (12)
            if ($activeTidSync === 12) {
                $stmtUpTen->execute(['exchange_rate', json_encode($d, JSON_UNESCAPED_UNICODE)]);
                $stmtUpTen->execute(['erp_currency_rates_v1', json_encode($rates, JSON_UNESCAPED_UNICODE)]);
                $stmtUpTen->execute(['erp_rate_usd', (string)$newRate]);
            }

            echo json_encode([
                'success' => true,
                'rate' => $newRate,
                'old_rate' => $oldRate,
                'message' => 'تم حفظ وتحديث سعر صرف الدولار بنجاح في قاعدة البيانات وعلى مستوى السيستم بالكامل'
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'receive_cloud_aux_sync':
            $inSettings = $rawInput['global_settings'] ?? [];
            $inReceipts = $rawInput['inbound_bank_receipts'] ?? [];
            $upSet = 0;
            $upInb = 0;
            if (is_array($inSettings)) {
                $stSet = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");
                foreach ($inSettings as $k => $v) {
                    if ($k !== '') {
                        $stSet->execute([(string)$k, (string)$v]);
                        $upSet++;
                    }
                }
            }
            if (is_array($inReceipts)) {
                foreach ($inReceipts as $r) {
                    if (!is_array($r) || empty($r['id'])) continue;
                    $stInb = $pdo->prepare("INSERT INTO inbound_bank_receipts (id, tenant_id, customer_id, customer_name, customer_phone, receipt_image, bank_name, bank_code, transfer_no, amount, currency, status, issue_reason, voucher_no, source, notes, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE customer_id=VALUES(customer_id), customer_name=VALUES(customer_name), bank_name=VALUES(bank_name), bank_code=VALUES(bank_code), transfer_no=VALUES(transfer_no), amount=VALUES(amount), status=VALUES(status), voucher_no=VALUES(voucher_no), notes=VALUES(notes)");
                    $stInb->execute([
                        (int)$r['id'],
                        (string)($r['tenant_id'] ?? $tenantId),
                        $r['customer_id'] ?? null,
                        (string)($r['customer_name'] ?? ''),
                        $r['customer_phone'] ?? null,
                        $r['receipt_image'] ?? null,
                        (string)($r['bank_name'] ?? 'بنك الخرطوم (بنكك)'),
                        (string)($r['bank_code'] ?? '170'),
                        $r['transfer_no'] ?? null,
                        (float)($r['amount'] ?? 0),
                        (string)($r['currency'] ?? 'SDG'),
                        (string)($r['status'] ?? 'verified'),
                        $r['issue_reason'] ?? null,
                        $r['voucher_no'] ?? null,
                        (string)($r['source'] ?? 'whatsapp'),
                        $r['notes'] ?? null,
                        $r['created_at'] ?? date('Y-m-d H:i:s')
                    ]);
                    $upInb++;
                }
            }
            echo json_encode(['success' => true, 'updated_settings' => $upSet, 'updated_inbound' => $upInb], JSON_UNESCAPED_UNICODE);
            break;

        case 'push_all_local_to_cloud':
            $tables = ['customers', 'suppliers', 'banks', 'safes', 'accounts', 'receipts', 'payments', 'single_receipts', 'single_payments', 'sales_invoices', 'purchase_invoices', 'journal_vouchers'];
            $syncedSummary = [];
            foreach ($tables as $t) {
                try {
                    $stmt = $pdo->prepare("SELECT data FROM `$t` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id ASC");
                    $stmt->execute([$tenantId]);
                    $rows = [];
                    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $d = json_decode($r['data'] ?? '', true);
                        if (is_array($d)) {
                            if (empty($d['id'])) {
                                $d['id'] = $d['voucherNo'] ?? $d['invoiceNo'] ?? $d['receiptNo'] ?? $d['paymentNo'] ?? $d['jvNo'] ?? ('ROW-' . uniqid());
                            }
                            $rows[] = $d;
                        }
                    }
                    if (empty($rows)) {
                        $syncedSummary[$t] = 0;
                        continue;
                    }
                    $batches = array_chunk($rows, 35);
                    $pushedCount = 0;
                    $erpKey = 'erp_' . $t . '_v1';
                    foreach ($batches as $batch) {
                        $payload = json_encode([$erpKey => $batch], JSON_UNESCAPED_UNICODE);
                        $ch = curl_init('https://elsajana.com/api_index.php/sync/push');
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($ch, CURLOPT_POST, true);
                        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
                        curl_setopt($ch, CURLOPT_HTTPHEADER, [
                            'Content-Type: application/json',
                            'Authorization: Bearer offline_token_fallback',
                            'X-Tenant-Id: ' . (int)$tenantId,
                            'X-Forwarded-From-Local: 1'
                        ]);
                        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
                        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
                        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
                        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                        $resp = curl_exec($ch);
                        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                        curl_close($ch);
                        if ($code === 200) {
                            $pushedCount += count($batch);
                        }
                    }
                    $syncedSummary[$t] = $pushedCount;
                } catch (Throwable $te) {
                    $syncedSummary[$t] = 'err: ' . $te->getMessage();
                }
            }

            // Also sync global_settings (exchange rates, WhatsApp policies) and inbound_bank_receipts
            try {
                $gsStmt = $pdo->query("SELECT setting_key, setting_value FROM global_settings");
                $gsMap = $gsStmt ? $gsStmt->fetchAll(PDO::FETCH_KEY_PAIR) : [];
                $inbStmt = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE tenant_id = ? ORDER BY id ASC");
                $inbStmt->execute([(string)$tenantId]);
                $inbRows = $inbStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                $auxPayload = json_encode([
                    'global_settings' => $gsMap,
                    'inbound_bank_receipts' => $inbRows
                ], JSON_UNESCAPED_UNICODE);
                $chAux = curl_init('https://elsajana.com/api/mirror_sync.php?action=receive_cloud_aux_sync&tenant_id=' . (int)$tenantId);
                curl_setopt($chAux, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($chAux, CURLOPT_POST, true);
                curl_setopt($chAux, CURLOPT_POSTFIELDS, $auxPayload);
                curl_setopt($chAux, CURLOPT_HTTPHEADER, [
                    'Content-Type: application/json',
                    'X-Forwarded-From-Local: 1'
                ]);
                curl_setopt($chAux, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
                curl_setopt($chAux, CURLOPT_CONNECTTIMEOUT, 3);
                curl_setopt($chAux, CURLOPT_TIMEOUT, 15);
                curl_setopt($chAux, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($chAux, CURLOPT_SSL_VERIFYHOST, false);
                $auxResp = curl_exec($chAux);
                curl_close($chAux);
                $syncedSummary['aux'] = json_decode((string)$auxResp, true);
            } catch (Throwable $ae) {
                $syncedSummary['aux'] = 'err: ' . $ae->getMessage();
            }

            echo json_encode(['success' => true, 'synced' => $syncedSummary], JSON_UNESCAPED_UNICODE);
            break;
    }
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->commit();
    }
} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage(), 'rolled_back' => true], JSON_UNESCAPED_UNICODE);
}
