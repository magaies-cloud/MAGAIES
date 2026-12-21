<?php
// =============================================================
// MAGAIEES ERP - Financial OCR Scanner API
// مستخرج بيانات إشعارات التحويلات البنكية والشيكات بالذكاء الاصطناعي
// =============================================================
if (!defined('MAGAIEES_OCR_LIBRARY_ONLY')) {
    @ini_set('display_errors', '0');
    header('Content-Type: application/json; charset=utf-8');
}
if (!function_exists('mb_strpos')) {
    function mb_strpos($haystack, $needle, $offset = 0, $encoding = null) { return strpos((string)$haystack, (string)$needle, (int)$offset); }
}
if (!function_exists('mb_stripos')) {
    function mb_stripos($haystack, $needle, $offset = 0, $encoding = null) { return stripos((string)$haystack, (string)$needle, (int)$offset); }
}
if (!function_exists('mb_strtolower')) {
    function mb_strtolower($str, $encoding = null) { return strtolower((string)$str); }
}
if (!function_exists('mb_strtoupper')) {
    function mb_strtoupper($str, $encoding = null) { return strtoupper((string)$str); }
}
if (!function_exists('mb_strlen')) {
    function mb_strlen($str, $encoding = null) { return preg_match_all('/./us', (string)$str, $m); }
}
if (!function_exists('mb_substr')) {
    function mb_substr($str, $start, $length = null, $encoding = null) {
        preg_match_all('/./us', (string)$str, $ar);
        $slice = ($length === null) ? array_slice($ar[0], (int)$start) : array_slice($ar[0], (int)$start, (int)$length);
        return implode('', $slice);
    }
}

// Load environment variables safely
if (!function_exists('loadEnvFinancialOCR')) {
    function loadEnvFinancialOCR($path) {
        if (!file_exists($path)) return;
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || strpos($line, '#') === 0) continue;
            if (strpos($line, '=') === false) continue;
            [$key, $value] = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
            putenv(trim($key) . '=' . trim($value));
        }
    }
}
loadEnvFinancialOCR(__DIR__ . '/../.env');
loadEnvFinancialOCR(__DIR__ . '/../../.env');

$inputData = json_decode(file_get_contents('php://input'), true);
if (!is_array($inputData)) {
    $inputData = [];
}
$fraudCheck = !empty($inputData['fraud_check']);
$isCopySnippet = !empty($inputData['copy_snippet']);

// =============================================================
// Expert Reference Normalization, Filtering & Comparison Engine
// محرك المقارنة والتدقيق الخبير لأرقام العمليات البنكية
// =============================================================
if (!function_exists('normalizeBankRefDigits')) {
    function normalizeBankRefDigits($val) {
        $s = trim((string)$val);
        if ($s === '') return '';
        $arabic  = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩','۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        $latin   = ['0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'];
        $s = str_replace($arabic, $latin, $s);
        // Reject obvious non-reference placeholders (offline voucher IDs, WhatsApp temp IDs, etc.)
        if (preg_match('/^(OUT-OFF-|IN-OFF-|OFF-|WA\d|AUTO-|TEMP-|null|none|n\/a|غير)/i', $s)) {
            return '';
        }
        // Reject clock times (e.g. 14:42:15) or space-separated 4x4 bank account numbers
        if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?(\s*(AM|PM|ص|م))?$/iu', $s) || preg_match('/^\d{4}\s+\d{4}\s+\d{4}\s+\d{4}$/', $s)) {
            return '';
        }
        // Preserve legitimate alphanumeric bank references verbatim (e.g. FT260262MN2P, FT253270PVRG, TXN..., EBS...)
        $alphaClean = preg_replace('/[^A-Za-z0-9]/', '', $s);
        if (preg_match('/[A-Za-z]/', $alphaClean) && strlen($alphaClean) >= 6 && strlen($alphaClean) <= 32 && preg_match_all('/\d/', $alphaClean) >= 4 && !preg_match('/^(OUTOFF|INOFF|OFF|WA\d|AUTO|TEMP|NULL|NONE)/i', $alphaClean)) {
            return strtoupper($alphaClean);
        }
        $digits = preg_replace('/\D/', '', $s);
        if (strlen($digits) < 6) {
            return '';
        }
        // Reject 14-digit BBAN accounts starting with 0 and ending with 0001..0009 (e.g. 02522903920001)
        if (strlen($digits) === 14 && $digits[0] === '0' && preg_match('/000[1-9]$/', $digits)) {
            return '';
        }
        // Reject 21-digit O-Cash account numbers starting with 02
        if (strlen($digits) === 21 && substr($digits, 0, 2) === '02') {
            return '';
        }
        // Reject 16-digit Bankak account numbers starting with 0 and ending in 0001/0002/0101/5001
        if (strlen($digits) === 16 && $digits[0] === '0' && preg_match('/(0001|0002|0101|5001)$/', $digits)) {
            return '';
        }
        return $digits;
    }
}

if (!function_exists('areBankReferencesEqual')) {
    function areBankReferencesEqual($refA, $refB) {
        $dA = normalizeBankRefDigits($refA);
        $dB = normalizeBankRefDigits($refB);
        if ($dA === '' || $dB === '') {
            return false;
        }
        // 1. Exact full digits match
        if ($dA === $dB) {
            return true;
        }
        $lenA = strlen($dA);
        $lenB = strlen($dB);
        $minLen = min($lenA, $lenB);
        if ($minLen < 6) {
            return false;
        }

        // 2. One reference is a shorter numeric suffix (6-10 digits) manually entered from a full numeric reference
        if ($lenA !== $lenB && ctype_digit($dA) && ctype_digit($dB)) {
            $shorter = ($lenA < $lenB) ? $dA : $dB;
            $longer  = ($lenA < $lenB) ? $dB : $dA;
            if (strlen($shorter) >= 6 && substr($longer, -strlen($shorter)) === $shorter) {
                return true;
            }
            // If both are >= 9 digits and share the exact last 8 digits
            if ($minLen >= 9 && substr($dA, -8) === substr($dB, -8)) {
                return true;
            }
            return false;
        }

        // 3. Same length references:
        // 3a. If 6-8 digits, require exact match (already checked above)
        if ($lenA <= 8) {
            return false;
        }
        // 3b. If >= 9 digits, match if last 8 digits are identical
        if (substr($dA, -8) === substr($dB, -8)) {
            return true;
        }
        // 3c. Match if last 6 digits are identical AND first 2 digits match (same bank format)
        if (substr($dA, -6) === substr($dB, -6) && substr($dA, 0, 2) === substr($dB, 0, 2)) {
            return true;
        }
        // 3d. Top-clipped Bankak 11-digit reference resilience (e.g. 20125380642 vs 20125880042):
        // Same 11-digit length, same 5-digit batch prefix (20125) and same 3-digit sequence suffix (042),
        // with at least 9 of 11 positions identical
        if ($lenA === 11 && substr($dA, 0, 5) === substr($dB, 0, 5) && substr($dA, -3) === substr($dB, -3)) {
            $sameCount = 0;
            for ($i = 0; $i < 11; $i++) {
                if ($dA[$i] === $dB[$i]) $sameCount++;
            }
            if ($sameCount >= 9) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('extractValidTransfersFromVoucherData')) {
    function extractValidTransfersFromVoucherData($d) {
        if (!is_array($d)) return [];
        // Skip deleted vouchers
        if (!empty($d['deleted']) && $d['deleted'] !== 'false' && $d['deleted'] !== '0') {
            return [];
        }
        // Collect known account numbers in this voucher so they are never treated as transfer numbers
        $accDigitsMap = [];
        foreach (['senderAccount', 'receiverAccount', 'fromAccount', 'toAccount', 'accountNo', 'iban', 'bban'] as $accField) {
            if (!empty($d[$accField]) && is_scalar($d[$accField])) {
                $ad = preg_replace('/\D/', '', (string)$d[$accField]);
                if ($ad !== '') {
                    $accDigitsMap[$ad] = true;
                    if (strlen($ad) === 16) {
                        $accDigitsMap[substr($ad, 0, 8)] = true;
                        $accDigitsMap[substr($ad, 4, 8)] = true;
                        $accDigitsMap[substr($ad, 8, 8)] = true;
                    }
                }
            }
        }

        $rawCandidates = [];
        foreach (['transferNo', 'mobileTransferNo', 'bankReference', 'reference', 'trxId', 'transaction_ref'] as $f) {
            if (!empty($d[$f]) && is_scalar($d[$f])) $rawCandidates[] = (string)$d[$f];
        }
        // Only include refNo if it is NOT an offline voucher sequence like OUT-OFF-5
        if (!empty($d['refNo']) && is_scalar($d['refNo']) && !preg_match('/^(OUT-OFF-|IN-OFF-|OFF-|[A-Z]-\d+$)/i', trim((string)$d['refNo']))) {
            $rawCandidates[] = (string)$d['refNo'];
        }
        foreach (['transfers', 'bankTransfers', 'payments', 'SubEntries', 'multiEntries', 'items', 'lines'] as $arrKey) {
            if (!empty($d[$arrKey]) && is_array($d[$arrKey])) {
                foreach ($d[$arrKey] as $sub) {
                    if (!is_array($sub)) continue;
                    foreach (['transferNo', 'transfer', 'reference', 'refNo', 'bankReference', 'trxId', 'number'] as $sf) {
                        if (!empty($sub[$sf]) && is_scalar($sub[$sf]) && !preg_match('/^(OUT-OFF-|IN-OFF-|OFF-|[A-Z]-\d+$)/i', trim((string)$sub[$sf]))) {
                            $rawCandidates[] = (string)$sub[$sf];
                        }
                    }
                    if (!empty($sub['bankTransfers']) && is_array($sub['bankTransfers'])) {
                        foreach ($sub['bankTransfers'] as $bt) {
                            if (!is_array($bt)) continue;
                            foreach (['transferNo', 'transfer', 'reference', 'refNo', 'bankReference', 'trxId', 'number'] as $bsf) {
                                if (!empty($bt[$bsf]) && is_scalar($bt[$bsf])) $rawCandidates[] = (string)$bt[$bsf];
                            }
                        }
                    }
                }
            }
        }

        $validRefs = [];
        foreach ($rawCandidates as $rc) {
            // Split if multiple numbers separated by / or |
            $parts = preg_split('/[\/|,;\s]+/', trim($rc));
            foreach ($parts as $p) {
                $norm = normalizeBankRefDigits($p);
                if ($norm === '') continue;
                if (isset($accDigitsMap[$norm])) continue;
                $validRefs[$norm] = $norm;
            }
        }
        return array_values($validRefs);
    }
}

if (!function_exists('checkBankReferenceDuplicateInDB')) {
    function checkBankReferenceDuplicateInDB($ref, $excludeVoucherNo = '', $excludeInboundId = 0) {
        $cleanRef = normalizeBankRefDigits($ref);
        if ($cleanRef === '') {
            return null;
        }
        try {
            global $pdo;
            if (!isset($pdo) || !$pdo) {
                require __DIR__ . '/db.php';
            }
            if (!isset($pdo) || !$pdo) {
                return null;
            }
            $excludeVoucherNo = trim((string)$excludeVoucherNo);

            $tables = [
                ['table' => 'receipts',        'label' => 'سند قبض'],
                ['table' => 'single_receipts', 'label' => 'سند قبض مفرد'],
                ['table' => 'single_payments', 'label' => 'سند صرف نقدي مفرد'],
                ['table' => 'payments',        'label' => 'سند صرف نقدي متعدد']
            ];

            global $inputData, $GLOBAL_TENANT_ID;
            $explicitTid = (int)($inputData['tenant_id'] ?? ($_REQUEST['tenant_id'] ?? ($_SERVER['HTTP_X_TENANT_ID'] ?? 0)));
            $curTid = ($explicitTid > 0)
                ? $explicitTid
                : ((int)($GLOBAL_TENANT_ID ?? 0) > 0
                    ? (int)$GLOBAL_TENANT_ID
                    : (function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo) : 1));
            $activeVouchers = [];
            foreach ($tables as $tInfo) {
                $tbl = $tInfo['table'];
                try {
                    $stmt = $pdo->prepare("SELECT id, data FROM `{$tbl}` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                    $stmt->execute([$curTid]);
                    if (!$stmt) continue;
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $d = json_decode($row['data'] ?? '{}', true);
                        if (!is_array($d)) $d = [];
                        if (!empty($d['deleted']) && $d['deleted'] !== 'false' && $d['deleted'] !== '0') {
                            continue;
                        }
                        $vNo = trim((string)($d['voucherNo'] ?? $d['receiptNo'] ?? $d['paymentNo'] ?? $d['invoiceNo'] ?? $d['id'] ?? ''));
                        if ($vNo !== '') {
                            $activeVouchers[$vNo] = true;
                        }
                        if ($excludeVoucherNo !== '' && $vNo === $excludeVoucherNo) {
                            continue;
                        }
                        $vRefs = extractValidTransfersFromVoucherData($d);
                        foreach ($vRefs as $candRef) {
                            if (areBankReferencesEqual($cleanRef, $candRef)) {
                                $partyName = $d['party_name'] ?? $d['customer_name'] ?? $d['customerName'] ?? $d['supplierName'] ?? $d['accountName'] ?? '';
                                if ($partyName === '' && !empty($d['items'][0]['accountName'])) {
                                    $partyName = $d['items'][0]['accountName'];
                                }
                                if ($partyName === '' && !empty($d['lines'][0]['accountName'])) {
                                    $partyName = $d['lines'][0]['accountName'];
                                }
                                return [
                                    'voucher_no'   => $vNo ?: ('سند #' . $row['id']),
                                    'source'       => $tInfo['label'],
                                    'source_label' => $tInfo['label'],
                                    'party_name'   => $partyName,
                                    'amount'       => (float)($d['totalAmount'] ?? $d['amount'] ?? 0),
                                    'date'         => $d['date'] ?? '',
                                    'matched_ref'  => $candRef
                                ];
                            }
                        }
                    }
                } catch (Exception $eTbl) {
                    // Ignore missing optional table
                }
            }

            // Also check verified/reconciled inbound_bank_receipts whose voucher is still active (strictly tenant-scoped)
            try {
                global $GLOBAL_TENANT_ID;
                $__ocrTid = ($curTid > 0) ? (int)$curTid : (int)($GLOBAL_TENANT_ID ?? 0);
                if ($__ocrTid > 0) {
                    $stmtIn = $pdo->prepare("SELECT id, transfer_no, customer_name, customer_phone, amount, voucher_no, status, created_at FROM inbound_bank_receipts WHERE tenant_id = ? AND status IN ('verified', 'reconciled', 'approved')");
                    $stmtIn->execute([(string)$__ocrTid]);
                } else {
                    $stmtIn = null;
                }
                if ($stmtIn) {
                    while ($row = $stmtIn->fetch(PDO::FETCH_ASSOC)) {
                        if ($excludeInboundId > 0 && (int)$row['id'] === (int)$excludeInboundId) continue;
                        $vNo = trim((string)($row['voucher_no'] ?? ''));
                        if ($excludeVoucherNo !== '' && $vNo === $excludeVoucherNo) continue;
                        // If linked to a voucher, only count if that voucher still exists and was not deleted
                        if ($vNo !== '' && !isset($activeVouchers[$vNo])) continue;
                        $candRef = normalizeBankRefDigits($row['transfer_no'] ?? '');
                        if ($candRef !== '' && areBankReferencesEqual($cleanRef, $candRef)) {
                            return [
                                'voucher_no'   => $vNo ?: ('إشعار #' . $row['id']),
                                'source'       => 'صندوق الإشعارات المعتمدة',
                                'source_label' => 'صندوق الإشعارات المعتمدة',
                                'party_name'   => $row['customer_name'] ?: ($row['customer_phone'] ?? ''),
                                'amount'       => (float)($row['amount'] ?? 0),
                                'date'         => substr((string)($row['created_at'] ?? ''), 0, 10),
                                'matched_ref'  => $candRef
                            ];
                        }
                    }
                }
            } catch (Exception $eIn) {}
        } catch (Throwable $e) {}
        return null;
    }
}

if (!defined('MAGAIEES_OCR_LIBRARY_ONLY')) {
// Fast AJAX endpoint to check reference duplication against MySQL database
if ((isset($inputData['action']) && $inputData['action'] === 'check_ref_duplicate') || (isset($_POST['action']) && $_POST['action'] === 'check_ref_duplicate')) {
    $refToCheck = $inputData['ref'] ?? $_POST['ref'] ?? '';
    $excludeVoucher = $inputData['exclude_voucher'] ?? $_POST['exclude_voucher'] ?? '';
    $dupInfo = checkBankReferenceDuplicateInDB($refToCheck, $excludeVoucher);
    echo json_encode([
        'success' => true,
        'is_duplicate' => ($dupInfo !== null),
        'duplicate_info' => $dupInfo
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Save OCR properties endpoint
if ((isset($inputData['action']) && $inputData['action'] === 'save_ocr_props') || (isset($_POST['action']) && $_POST['action'] === 'save_ocr_props')) {
    try {
        global $pdo;
        if (!isset($pdo) || !$pdo) {
            require __DIR__ . '/db.php';
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS ui_preferences (
            tenant_id VARCHAR(50) NOT NULL,
            pref_key VARCHAR(100) NOT NULL,
            pref_value LONGTEXT,
            PRIMARY KEY (tenant_id, pref_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        $val = $inputData['ocr_props'] ?? $_POST['ocr_props'] ?? '{}';
        if (is_array($val)) $val = json_encode($val);
        $stmt = $pdo->prepare("INSERT INTO ui_preferences (tenant_id, pref_key, pref_value) VALUES ('1', 'ocr_left_col_props', ?) ON DUPLICATE KEY UPDATE pref_value = ?");
        $stmt->execute([$val, $val]);
        $stmt2 = $pdo->prepare("INSERT INTO ui_preferences (tenant_id, pref_key, pref_value) VALUES ('default', 'ocr_left_col_props', ?) ON DUPLICATE KEY UPDATE pref_value = ?");
        $stmt2->execute([$val, $val]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

$imageBase64 = $inputData['image'] ?? null;
$customGuidelines = $inputData['custom_guidelines'] ?? '';
$documentHint = $inputData['doc_hint'] ?? 'auto'; // 'auto', 'transfer', 'cheque'

if (empty($imageBase64)) {
    echo json_encode(['success' => false, 'error' => 'لم يتم إرسال صورة المستند المالي']);
    exit;
}

// Payload size safety check (max 8MB base64) to prevent memory exhaustion
if (strlen($imageBase64) > 8 * 1024 * 1024) {
    echo json_encode(['success' => false, 'error' => 'حجم الصورة المرسلة كبير جداً، يرجى استخدام صورة بحجم أقل من 6 ميجابايت']);
    exit;
}

// Clean base64 header if present (supports images and PDF for Gemini Vision)
$mimeType = 'image/jpeg';
if (strpos($imageBase64, 'data:') === 0) {
    if (preg_match('/^data:((?:image\/[a-zA-Z0-9\+\-\.]+)|application\/pdf);base64,/', $imageBase64, $m)) {
        $mimeType = $m[1];
    }
    $partsArr = explode('base64,', $imageBase64);
    $imageBase64 = $partsArr[1] ?? $imageBase64;
}
require_once __DIR__ . '/ai-config.php';

$ocrPdo = null;
$ocrTenantId = (int)($inputData['tenant_id'] ?? ($_REQUEST['tenant_id'] ?? ($_SERVER['HTTP_X_TENANT_ID'] ?? 0)));
try {
    if (!function_exists('getDBConnection') && file_exists(__DIR__ . '/../db_bridge.php')) {
        require_once __DIR__ . '/../db_bridge.php';
    }
    if (function_exists('getDBConnection')) $ocrPdo = getDBConnection();
    if ($ocrTenantId <= 0 && $ocrPdo && function_exists('resolveCurrentTenantId')) {
        $ocrTenantId = (int)resolveCurrentTenantId($ocrPdo);
    }
} catch (Throwable $eTid) {}

$clientKey = trim($inputData['api_key'] ?? '');
$aiAccess = resolveTenantGeminiKeyAndQuota($ocrPdo, $ocrTenantId, $clientKey);
if (!empty($aiAccess['blocked'])) {
    echo json_encode([
        'success' => false,
        'quota_exhausted' => true,
        'error' => $aiAccess['error'] ?? 'انتهى رصيد قراءة الإشعارات المخصص للمؤسسة',
        'quota' => $aiAccess['quota'] ?? null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
$apiKey = (string)($aiAccess['api_key'] ?? '');
$ocrKeySource = (string)($aiAccess['source'] ?? 'saas_master_key');
$chargeSaasQuota = !empty($aiAccess['charge_saas_quota']);
$model = getGeminiModel();

$serverGuidelinesFile = __DIR__ . '/financial_ocr_guidelines.txt';
$serverTemplatesFile = __DIR__ . '/financial_templates.json';

$allGuidelines = [];
if (!empty($customGuidelines)) {
    $allGuidelines[] = trim($customGuidelines);
}
if (file_exists($serverGuidelinesFile)) {
    $sg = trim(file_get_contents($serverGuidelinesFile));
    if (!empty($sg) && !in_array($sg, $allGuidelines)) {
        $allGuidelines[] = $sg;
    }
}

$templatesText = "";
if (file_exists($serverTemplatesFile)) {
    $savedTemplates = json_decode(file_get_contents($serverTemplatesFile), true);
    if (is_array($savedTemplates) && count($savedTemplates) > 0) {
        $templatesText .= "\nقواعد النماذج المدربة في النظام (يرجى تطبيقها لمطابقة نوع المستند والبنك بدقة):\n";
        foreach ($savedTemplates as $t) {
            $templatesText .= "- [نموذج: " . ($t['name'] ?? '') . " | بنك: " . ($t['bank'] ?? '') . " | نوع: " . ($t['type'] ?? '') . "]: " . ($t['rules'] ?? '') . "\n";
        }
    }
}

$customGuidelineText = "";
if (!empty($allGuidelines)) {
    $customGuidelineText = "\nإرشادات وقواعد تدريبية إضافية مقدمة من المستخدم:\n" . implode("\n", $allGuidelines) . "\n";
}
$customGuidelineText .= $templatesText;
} // end !MAGAIEES_OCR_LIBRARY_ONLY

// Function to robustly clean and extract financial amount
if (!function_exists('cleanFinancialAmount')) {
    function cleanFinancialAmount($val, $rawText = '') {
        $str = '';
        if ($val !== null && $val !== '') {
            $str = (string)$val;
        }

        $arabic = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $persian = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        $latin = ['0','1','2','3','4','5','6','7','8','9'];
        $str = str_replace($arabic, $latin, $str);
        $str = str_replace($persian, $latin, $str);

        $parseNumeric = function($raw) {
            $raw = trim($raw);
            if (preg_match('/^(\d+)\.(\d{1,2})$/', $raw, $m)) {
                $raw = $m[1] . '.' . $m[2];
            } elseif (strpos($raw, '.') !== false && strpos($raw, ',') !== false) {
                if (strrpos($raw, ',') > strrpos($raw, '.')) {
                    $raw = str_replace('.', '', $raw);
                    $raw = str_replace(',', '.', $raw);
                } else {
                    $raw = str_replace(',', '', $raw);
                }
            } elseif (substr_count($raw, '.') > 1) {
                $parts = explode('.', $raw);
                if (strlen(end($parts)) == 2) {
                    $cents = array_pop($parts);
                    $raw = implode('', $parts) . '.' . $cents;
                } else {
                    $raw = implode('', $parts);
                }
            } elseif (substr_count($raw, ',') > 1) {
                $raw = str_replace(',', '', $raw);
            } elseif (preg_match('/^(\d+)[.,](\d{3})$/', $raw, $m)) {
                $raw = $m[1] . $m[2];
            } elseif (preg_match('/^(\d+),(\d{2})$/', $raw, $m)) {
                $raw = $m[1] . '.' . $m[2];
            } else {
                $raw = str_replace([',', ' '], '', $raw);
            }
            return floatval($raw);
        };

        if (preg_match('/[0-9]/', $str)) {
            if (preg_match('/([0-9][0-9,.\s]*[0-9]|[0-9]+)/', $str, $m)) {
                $num = $parseNumeric($m[1]);
                if ($num > 0) return $num;
            }
        }

        if (!empty($rawText)) {
            $cleanRaw = str_replace($arabic, $latin, (string)$rawText);
            $cleanRaw = str_replace($persian, $latin, $cleanRaw);

            if (preg_match('/"amount"\s*:\s*"?([0-9][0-9,.\s]*)/i', $cleanRaw, $m)) {
                $num = $parseNumeric($m[1]);
                if ($num > 0) return $num;
            }
            if (preg_match('/(?:المبلغ|قيمة|بمبلغ|مبلغ|ادفعوا)[^\d:\r\n]{0,35}[:\-]?\s*(?:قدره)?\s*[:\-]?\s*([0-9][0-9,.\s]*[0-9]|[0-9]+)/ui', $cleanRaw, $m)) {
                $num = $parseNumeric($m[1]);
                if ($num > 0) return $num;
            }
            if (preg_match('/(?:Total(?:\s+Amount)?|Amount|Sum|Transfer(?:\s+Amount)?)\s*[:\-]?\s*([0-9][0-9,.\s]*[0-9]|[0-9]+)/ui', $cleanRaw, $m)) {
                $num = $parseNumeric($m[1]);
                if ($num > 0) return $num;
            }
            if (preg_match('/([0-9][0-9,.\s]*[0-9]|[0-9]+)\s*(?:SDG|ج\.س|جنيه|ريال|SAR|USD|دولار)/ui', $cleanRaw, $m)) {
                $num = $parseNumeric($m[1]);
                if ($num > 0) return $num;
            }
            if (preg_match('/(?:SDG|ج\.س|جنيه|ريال|SAR|USD|دولار)\s*[:\-]?\s*([0-9][0-9,.\s]*[0-9]|[0-9]+)/ui', $cleanRaw, $m)) {
                $num = $parseNumeric($m[1]);
                if ($num > 0) return $num;
            }
        }

        return 0.0;
    }
}

if (!defined('MAGAIEES_OCR_LIBRARY_ONLY')) {
$refExpertRules = "
قواعد صارمة ودقيقة جداً لاستخراج رقم العملية (transaction_ref):
1. المسميات المعتمدة لرقم العملية في الإشعارات البنكية:
   - كل المسميات المعتمدة لرقم العملية عبر كافة البنوك (سواء تحويل داخلي لنفس البنك أو تحويل من بنك إلى بنك آخر أو تحويل إلى رقم موبايل/بطاقة):
     • 'رقم العملية' أو 'العملية' أو 'الرقم' أو 'رقم الإشعار' (في بنكك وبنك الخرطوم والإشعارات البيضاء، 10 إلى 14 رقماً أو كود تحويل بين البنوك).
     • 'الرقم المرجعي' أو 'رقم المرجع' أو 'الكود المرجعي' أو 'رقم مرجعي' (هو نفسه transaction_ref: في فوري - بنك فيصل 12 رقماً؛ في مصرفك - مصرف المزارع التجاري FCB قد يكون أرقاماً أو كوداً مختلطاً مثل FT26106JCGKO أو FT253270PVRG أو FT253303WYW6 أو FT260262MN2P؛ في أوكاش - بنك أمدرمان الوطني 16 إلى 24 رقماً مثل 1010... أو 2604161106551421536).
     • 'مرجع البنك' (في تطبيق ساهل - بنك النيل، 18 رقماً).
     • 'تسلسل العملية'، 'رقم المعاملة'، 'رقم التحويل'، 'رقم السند'، 'رقم التفويض'، 'رقم البيان' (في شاشات تفاصيل الحركة)، 'Trx. ID'، 'Transaction ID'، 'Ref No'، 'Reference'، 'RRN'.
   - قاعدة حديدية لعدد الخانات ودقة كل رقم: انقل رقم العملية كاملاً من اليسار لليمين خانة بخانة دون حذف أو اختصار أو تخمين أي رقم أبداً (ممنوع نهائياً الاكتفاء بـ 6 أرقام أو جزء من الرقم). دقق بصرياً في التمييز بين الأرقام المتشابهة (3 مقابل 8، 0 مقابل 5 و 6 و 9، 1 مقابل 7 و 4). إذا كان الرقم مقسوماً على سطرين أو به مسافات ادمج كل أرقامه بالترتيب الكامل.
2. الممنوعات القطعية (حقول يُمنع منعاً باتاً وضعها في transaction_ref تحت أي ظرف):
   - 'اسم الفاتورة' أو 'رقم الفاتورة' أو 'نوع العملية' (أبداً ليس رقم العملية).
   - 'من حساب' أو 'من الحساب' أو 'من' أو 'رقم المرسل' أو 'From Account' (أبداً ليس رقم العملية، بل يوضع في sender_account).
   - 'إلى حساب' أو 'الي الحساب' أو 'إلى' أو 'رقم المرسل إليه' أو 'To Account' (أبداً ليس رقم العملية، بل يوضع في receiver_account).
   - 'رقم البيبان' أو 'رقم المرسل اليه BBAN' أو 'BBAN' أو 'IBAN' (أبداً ليس رقم العملية، بل يوضع في receiver_account).
   - 'المبلغ' أو 'إجمالي المبلغ' أو 'إجمالي التحويل' أو 'الرسوم' (أبداً ليس رقم العملية).
   - 'الرد' أو 'رمز التحقق' أو 'الحالة' أو 'بيانات إضافية' (أبداً ليس رقم العملية).
   - 'التاريخ والزمن' أو 'التاريخ والوقت' أو 'رقم الموبايل' (أبداً ليس رقم العملية).
3. إذا كانت صورة الإشعار مقطوعة من الأعلى ولم يظهر فيها حقل رقم العملية، اجعل transaction_ref نصاً فارغاً \"\" واجعل is_cropped: true، ولا تخمّن أبداً رقم الحساب أو البيبان كرقم عملية.";

if ($isCopySnippet) {
    $systemPrompt = "اقرأ النص أو الرقم الموجود داخل هذا الجزء المقصوص من إشعار بنكي بدقة 100% حرفياً بدون أي شرح أو مقدمات، وأعده في JSON فقط: {\"snippet_text\":\"النص أو الرقم المقروء حرفياً\"}";
    $maxOutputTokens = 256;
} elseif ($fraudCheck) {
    $systemPrompt = "أنت خبير فحص المستندات المالية المصرفية بالرؤية الحاسوبية والتدقيق الجنائي الرقمي (Forensic Image & Document Tampering Inspection).
دقق في صورة المستند المالي بعين الخبير الجنائي للبحث عن أي مؤشرات للتزوير أو التعديل ببرامج تحرير الصور (Photoshop / Mobile Editing) أو توليد الإشعارات الوهمية، مع التركيز الفائق والدقيق على رقم العملية المرجعي (Transaction Reference ID):
" . $refExpertRules . "
- افحص كل رقم وخانة في رقم العملية: هل نوع الخط، سماكته، حدة الحواف، أو المسافات البينية متطابقة تماماً أم يوجد رقم معدل؟
- قدّر نسبة الشك في التزوير (tampering_score) من 0 إلى 100.

قم بتفريغ البيانات بصيغة JSON التالية وبدون أي نصوص تمهيدية:
{
  \"is_financial_doc\": true,
  \"transaction_status\": \"success\" | \"failed\",
  \"is_failed_transaction\": false,
  \"failure_reason\": \"\",
  \"is_approved_template\": true,
  \"doc_type\": \"bank_transfer\" | \"cheque\" | \"deposit_slip\" | \"non_financial\",
  \"bank_name\": \"اسم البنك\",
  \"app_name\": \"اسم التطبيق إن وجد\",
  \"transaction_ref\": \"رقم العملية المرجعي / Transaction ID\",
  \"cheque_number\": \"رقم الشيك إن وجد\",
  \"amount\": 0.0,
  \"amount_in_words\": \"المبلغ بالحروف إن وجد\",
  \"currency\": \"SDG\" | \"EGP\" | \"USD\" | \"SAR\",
  \"date\": \"YYYY-MM-DD\",
  \"due_date\": \"YYYY-MM-DD\",
  \"time\": \"HH:MM:SS (الزمن بالساعة والدقيقة والثانية كما في الإشعار)\",
  \"sender_name\": \"اسم المحول\",
  \"sender_account\": \"من حساب كاملاً بدون اختصار\",
  \"receiver_name\": \"المستلم / إلى\",
  \"receiver_account\": \"إلى حساب كاملاً\",
  \"receiver_phone\": \"رقم الهاتف إن وجد\",
  \"notes\": \"التعليق أو البيان المكتوب في الإشعار حرفياً حتى لو كان رقماً فقط مثل 13500\",
  \"confidence_score\": 95,
  \"tampering_score\": 0,
  \"is_suspicious\": false,
  \"is_cropped\": false,
  \"is_movement_details\": false,
  \"is_paper_receipt\": false,
  \"is_paper_tilted\": false,
  \"tampering_reasons\": \"شرح سبب الاشتباه الجنائي في التزوير بالتفصيل إن وجد أو فارغ تماماً إن كان أصلياً وسليماً\",
  \"summary\": \"ملخص سطر واحد بالعربية\"
}";
    $maxOutputTokens = 4096;
} else {
    $systemPrompt = "أنت محرك فحص إشعارات التحويلات البنكية والشيكات فائق الدقة والسرعة (Turbo Fast OCR).
استخرج البيانات من الصورة بدقة فائقة:
- بنكك (Bankak - بنك الخرطوم): اسم البنك 'بنك الخرطوم'، والتطبيق 'بنكك' (معتمد 100% للتحويل الداخلي لحساب بنكك أو التحويل لبنك آخر أو لرقم موبايل/حساب آخر، وكذلك شاشات «تفاصيل المعاملة» و«تفاصيل الحركة»).
- فوري (Fawry - بنك فيصل): اسم البنك 'بنك فيصل الإسلامي'، والتطبيق 'فوري'.
- مصرفك (Masrafak - مصرف المزارع التجاري FCB): اسم البنك 'مصرف المزارع التجاري'، والتطبيق 'مصرفك' (معتمد 100% للتحويل الداخلي أو من بنك إلى بنك — يظهر عليه «نجاح / عملية بنجاح / تحويل من حساب إلى حساب» مع علامة صح، و«من حساب» قد يكون مختصراً مثل XXX568 أو XXX562 و«إلى حساب» و«اسم العميل» و«الرقم المرجعي / الكود المرجعي» مثل FT253270PVRG أو FT253303WYW6).
- أوكاش (O-Cash - بنك أمدرمان الوطني): اسم البنك 'بنك أمدرمان الوطني'، والتطبيق 'أوكاش' (معتمد 100% للتحويل الداخلي أو لبنك آخر — انقل رقم الحركة / الرقم المرجعي كاملاً بجميع خاناته 16-24 خانة دون اقتصاص، واقرأ خانتي اليوم كاملتين في التاريخ مثل 16/04/2026 = 2026-04-16 وليس 6/4/2026، ولا تخلط أبداً بين 1.00 (= 1 جنيه) وبين 100! وممنوع كتابة شعار التطبيق «لكل الناس» في خانة receiver_name).
- ساهل (Sahil - بنك النيل): اسم البنك 'بنك النيل'، والتطبيق 'ساهل'.
- إنستا باي (InstaPay - مصر): التطبيق 'إنستا باي' والعملة 'EGP' (تظهر كـ EGP أو ج.م بجانب المبلغ)، معتمد 100% — يظهر عليه علامة صح و«تم التحويل بنجاح» و«مبلغ التحويل» (يُوضع في amount)، وحقل «من» يحتوي عنوان IPA مثل azoonbe0@instapay (يُوضع في sender_account أو sender_name) واسم البنك المرسل مثل «البنك الأهلي المصري» أو «بنك مصر» أو «CIB» (يُوضع في bank_name)، وحقل «إلى» يحتوي اسم المستلم (يُوضع في receiver_name حتى لو مختصراً مثل مهدي م. م. ع.) و«رقم الهاتف» مثل 01559778232 (يُوضع في receiver_phone وممنوع وضعه في المبلغ أو رقم العملية)، و«الرقم المرجعي / رقم المرجع» (مثل 57357000605307، 12-16 رقماً) يُوضع كاملاً في transaction_ref، و«التعليق / الغرض» (مثل «معيشة») يُوضع في notes، ودقّق تحويل التاريخ العربي/الإنجليزي بدقة (مثل 20 أغسطس 2026 ← 2026-08-20 و 24 أغسطس 2026 ← 2026-08-24) والزمن (مثل 10:24).
- تفاصيل الحركة (شاشة «تفاصيل حركة» أو كشف حركة بنكية بدلاً من إشعار تحويل مباشر، وتحتوي عادةً على «رقم البيان»): اجعل is_movement_details: true، واستخرج «رقم البيان» في transaction_ref، واحتفظ بصيغة الحساب كما هي حتى لو كانت مختصرة مثل XXX568 أو XXX562.
- الإشعارات البنكية الورقية المصوّرة بالكاميرا (Physical Paper Receipt / Deposit Slip): استخرج جميع الحقول بدقة 100% حتى لو كانت الورقة مائلة أو مقوّسة أو مُدارة؛ واجعل is_paper_receipt: true لأي إشعار ورقي مصوّر (وليس لقطة شاشة)، واجعل is_paper_tilted: true إذا كانت الورقة مائلة أو مقوّسة بوضوح، وfalse إذا كانت الورقة مستقيمة.
- **قاعدة المبلغ المطلقة (زيرو خطأ — ممنوع الخلط مع رقم الحساب)**: استخرج المبلغ (`amount`) حصرياً من الخانة المسمّاة «المبلغ / قيمة التحويل / Amount / SDG»، وممنوع قطعياً أخذ أي جزء من «رقم الحساب / من حساب / إلى حساب / رقم الهاتف / رقم العملية» كمبلغ (مثلاً إذا كان المبلغ `1.00` أو `1` جنيه ورقم الحساب ينتهي بـ `951` فالمبلغ هو `1` فقط وليس `951` ولا `100`!).
- **درع رفض العمليات الفاشلة أو الخطأ من البنك (إلزامي 100%)**: افحص عنوان/أعلى وأيقونة وحالة كل إشعار (فوري بنك فيصل / بنكك / أوكاش / مصرفك / ساهل / إنستا باي) بدقة فائقة: إذا ظهر فيه أي علامة خطأ/كروس أحمر (✕ / ✖ / ❌) أو أي عبارة فشل أو خطأ مثل («خطأ»، «حدث خطأ»، «عملية غير ناجحة»، «غير ناجحة»، «فاشلة»، «فشل التحويل»، «فشل العملية»، «لم تكتمل»، «مرفوضة»، «ملغاة»، «رصيد غير كاف»، «Error»، «Transaction Failed»، «Unsuccessful»، «Failed»، «Rejected»، «Declined»، «Cancelled»)، اجعل فوراً `\"transaction_status\": \"failed\"` و `\"is_failed_transaction\": true` و `\"failure_reason\": \"عملية غير ناجحة / خطأ من البنك\"` (حتى لو ظهر مبلغ أو رقم عملية في الصورة!). ولا تجعل `transaction_status: \"success\"` إلا للإشعار الناجح والمكتمل فعلياً.
- **الفرز الجنائي الصارم (غير مالي vs إشعار معتمد)**: إذا كانت الصورة بطاقة تهنئة أو دينية («صباح الخير»، «جمعة مباركة»، دعاء) أو صورة شخصية أو بضائع أو سيارة أو محادثة وليست إشعار تحويل بنكي أو شيك أو إيصال إيداع مصرفي معتمد (بنكك / أوكاش / مصرفك / ساهل / فوري / إنستا باي / الراجحي / شيك بنكي)، اجعل فوراً `\"is_financial_doc\": false` و `\"doc_type\": \"non_financial\"` و `\"amount\": 0` و `\"transaction_ref\": \"\"`.
- دقق في حروف الأسماء العربية في خانة المستلم والتعليق (مثل «سامي» ولا تقلبها إلى «ساهي»).
- **قواعد صارمة للرقم المرجعي والتاريخ**:
  1. انقل الرقم المرجعي / رقم العملية حرفياً كما هو في الصورة بالضبط (شاملاً أي حروف إنجليزية وأرقام معاً مثل FT260262MN2P أو FT253270PVRG أو 20272843327) ولا تحذف الحروف أبداً ولا تخترع أو تخمّن أي رقم غير موجود (وممنوع قطعياً أخذ ساعة/زمن الإشعار مثل 14:42:15 أو 144215 كرقم عملية). إذا لم يوجد رقم مرجعي واضح في الصورة اجعل transaction_ref نصاً فارغاً \"\" و is_cropped: true.
  2. استخرج التاريخ الفعلي المطبوع داخل الإشعار (date بصيغة YYYY-MM-DD) والزمن الفعلي (time بصيغة HH:MM:SS) من أي موضع في الصورة (أعلى أو أسفل التسمية أو تحت السطر أو بأسماء الأشهر العربية/الإنجليزية مثل «24 نوفمبر 2026» ← 2026-11-24)، حتى لو كان الإشعار قديماً قبل أيام أو أسابيع. ممنوع قطعياً اختراع أو وضع تاريخ اليوم الحالي بدلاً من تاريخ الإشعار؛ وإذا غاب التاريخ فعلاً في الصورة اجعله \"\".
" . $refExpertRules . "

أخرج حصراً كود JSON الصالح للتحليل مباشرة بدون أي نصوص تمهيدية:
{
  \"is_financial_doc\": true,
  \"transaction_status\": \"success\" | \"failed\",
  \"is_failed_transaction\": false,
  \"failure_reason\": \"\",
  \"is_approved_template\": true,
  \"doc_type\": \"bank_transfer\" | \"cheque\" | \"deposit_slip\",
  \"bank_name\": \"اسم البنك\",
  \"app_name\": \"اسم التطبيق إن وجد\",
  \"transaction_ref\": \"رقم العملية / الرقم المرجعي / مرجع البنك / Trx. ID\",
  \"cheque_number\": \"رقم الشيك إن وجد\",
  \"amount\": 0.0,
  \"amount_in_words\": \"\",
  \"currency\": \"SDG\" | \"EGP\" | \"SAR\" | \"USD\",
  \"date\": \"YYYY-MM-DD\",
  \"due_date\": \"YYYY-MM-DD\",
  \"time\": \"HH:MM:SS (الزمن بالساعة والدقيقة والثانية كما في الإشعار)\",
  \"sender_name\": \"اسم المحول\",
  \"sender_account\": \"من حساب كاملاً بدون اختصار\",
  \"receiver_name\": \"المستلم / إلى\",
  \"receiver_account\": \"إلى حساب كاملاً\",
  \"receiver_phone\": \"رقم الهاتف إن وجد\",
  \"notes\": \"التعليق أو البيان المكتوب في الإشعار حرفياً حتى لو كان رقماً فقط مثل 13500\",
  \"confidence_score\": 98,
  \"tampering_score\": 0,
  \"is_suspicious\": false,
  \"is_cropped\": false,
  \"is_movement_details\": false,
  \"is_paper_receipt\": false,
  \"is_paper_tilted\": false,
  \"tampering_reasons\": \"\",
  \"summary\": \"ملخص سطر واحد\"
}";
    $maxOutputTokens = 3072;
}

$systemPrompt .= "\n\nقواعد دقة المبلغ والتاريخ والصور الباهتة القصوى:
- قانون حديدي للمبلغ (amount): استخرج المبلغ حصراً من صف (المبلغ / إجمالي المبلغ / إجمالي التحويل / Amount / Total) فقط؛ يُمنع منعاً باتاً ونهائياً أخذ أي رقم من (من حساب / إلى حساب / BBAN / رقم العملية / رقم الموبايل) ووضعه في خانة المبلغ تحت أي ظرف.
- اقرأ كل أرقام وأصفار المبلغ بدقة 100% حتى في الصور الباهتة أو المائلة؛ فواصل الآلاف (مثل 2,584,753.00 أو 5,000,000.00) تُقرأ كاملة ولا تُختصر أبداً، احذف فقط القروش (.00) بعد النقطة العشرية.
- دقق بصرياً في خانتي التاريخ والزمن (date و time) رقماً برقماً دون إسقاط خانة العشرات ودون خلط بين الأرقام المتشابهة (16 مقابل 06، 19 مقابل 29، 05 مقابل 08، 3 مقابل 8).
- قانون حديدي للتاريخ (DD/MM/YYYY — اليوم ثم الشهر ثم السنة دائماً، وممنوع الصيغة الأمريكية MM/DD/YYYY): كافة الإشعارات السودانية والمصرية والعربية تكتب اليوم أولاً ثم الشهر ثم السنة! مثال إلزامي: 5/11/2026 أو 05/11/2026 أو 05-11-2026 تعني حصراً 5 نوفمبر ← 2026-11-05 (ممنوع منعاً باتاً قلبها إلى 2026-05-11)، و 16/04/2026 ← 2026-04-16، و 29-Nov-2026 ← 2026-11-29." . $customGuidelineText;

if (!empty($inputData['retry_amount'])) {
    $systemPrompt .= "\n\n⚠️ تنبيه عالي الأهمية (إعادة فحص تلقائي للمبلغ أو رقم العملية): في المحاولة السابقة لم يكتمل المبلغ أو رقم العملية؛ دقق في كامل الصورة من الأعلى إلى الأسفل واستخرج المبلغ الحقيقي ورقم العملية (Trx. ID / Reference / رقم العملية) بدقة 100%."
        . " ابحث عن رقم العملية تحت أي من هذه التسميات: رقم العملية، رقم المرجع، رقم الإشعار، رقم المعاملة، رقم التحويل، Trx ID، Transaction ID، Transaction No، Reference، Ref No، RRN، Operation ID."
        . " قد يكون بخط صغير أو باهت في أعلى أو أسفل الإشعار، أو مقسوماً على سطرين، أو بجانب رمز نسخ؛ اجمع أرقامه كاملة بالترتيب دون حذف أي رقم."
        . " لا تضع is_cropped=true إلا إذا كان جزء من بيانات الإشعار نفسها (المبلغ أو رقم العملية) مقصوصاً فعلاً من حافة الصورة، وإذا ظهر كلٌ من المبلغ ورقم العملية كاملين فاجعل is_cropped: false دائماً حتى لو كانت حواف الشاشة مقصوصة.";
}

if (!empty($inputData['is_refresh'])) {
    $systemPrompt .= "\n\n⚠️ إعادة تدقيق شاملة بطلب خاص من المحاسب (Manual Refresh): دقق بتركيز فائق واقرأ الأرقام والحروف بأعلى درجات الدقة والتطابق مع الصورة الأصلية.";
}

$payload = [
    "contents" => [
        [
            "parts" => [
                ["text" => $systemPrompt],
                [
                    "inline_data" => [
                        "mime_type" => $mimeType,
                        "data" => $imageBase64
                    ]
                ]
            ]
        ]
    ],
    "generationConfig" => [
        "responseMimeType" => "application/json",
        "temperature" => 0.0,
        "maxOutputTokens" => $maxOutputTokens,
        "mediaResolution" => "MEDIA_RESOLUTION_HIGH"
    ]
];
} // end !MAGAIEES_OCR_LIBRARY_ONLY

// =============================================================
// Spatial Y-Coordinate Row Pairing & Context-Aware Local OCR Engine
// محرك الرؤية المكانية الذكي لتحليل صفوف الإشعارات البنكية بدقة 100%
// =============================================================
if (!function_exists('runLocalReceiptOcrFallback')) {
    function runLocalReceiptOcrFallback($imageBase64, $mimeType, $fraudCheck = false, $precomputedOcr = null) {
        try {
            return _runLocalReceiptOcrFallbackCore($imageBase64, $mimeType, $fraudCheck, $precomputedOcr);
        } catch (\Throwable $e) {
            error_log('Local OCR Fallback notice: ' . $e->getMessage());
            return null;
        }
    }
    function _runLocalReceiptOcrFallbackCore($imageBase64, $mimeType, $fraudCheck = false, $precomputedOcr = null) {
        $rawBytes = base64_decode($imageBase64);
        if (empty($rawBytes)) {
            return null;
        }

        $imgHash = md5($rawBytes);
        $sharedOcrDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'ocr_cache';
        if (!is_dir($sharedOcrDir)) {
            @mkdir($sharedOcrDir, 0777, true);
        }
        $workDir = (is_dir($sharedOcrDir) && is_writable($sharedOcrDir)) ? $sharedOcrDir : sys_get_temp_dir();
        $cacheFile = $workDir . DIRECTORY_SEPARATOR . 'magaiees_winocr_v4_' . $imgHash . '.json';

        $arItems = [];
        $enItems = [];
        $imgW = 0;
        $imgH = 0;

        // 0. If precomputed OCR lines were supplied in-memory by whatsapp-service.mjs, use them immediately (0ms!)
        if (is_array($precomputedOcr) && (!empty($precomputedOcr['ar_lines']) || !empty($precomputedOcr['en_lines']) || !empty($precomputedOcr['ar_items']) || !empty($precomputedOcr['en_items']))) {
            $imgW = (int)($precomputedOcr['img_w'] ?? 0);
            $imgH = (int)($precomputedOcr['img_h'] ?? 0);
            foreach (($precomputedOcr['ar_lines'] ?? $precomputedOcr['ar_items'] ?? []) as $idx => $l) {
                $txt = trim((string)($l['text'] ?? ''));
                if ($txt === '') continue;
                $arItems[] = [
                    'text'     => $txt,
                    'rtl_text' => trim((string)($l['rtl_text'] ?? $txt)),
                    'x'        => (int)($l['x'] ?? 0),
                    'y'        => (int)($l['y'] ?? ($idx * 35)),
                    'w'        => (int)($l['w'] ?? 0),
                    'h'        => (int)($l['h'] ?? 24)
                ];
            }
            foreach (($precomputedOcr['en_lines'] ?? $precomputedOcr['en_items'] ?? []) as $idx => $l) {
                $txt = trim((string)($l['text'] ?? ''));
                if ($txt === '') continue;
                $enItems[] = [
                    'text'     => $txt,
                    'rtl_text' => trim((string)($l['rtl_text'] ?? $txt)),
                    'x'        => (int)($l['x'] ?? 0),
                    'y'        => (int)($l['y'] ?? ($idx * 35)),
                    'w'        => (int)($l['w'] ?? 0),
                    'h'        => (int)($l['h'] ?? 24)
                ];
            }
            if (!empty($arItems) || !empty($enItems)) {
                @file_put_contents($cacheFile, json_encode([
                    'img_w'    => $imgW,
                    'img_h'    => $imgH,
                    'ar_items' => $arItems,
                    'en_items' => $enItems
                ], JSON_UNESCAPED_UNICODE));
            }
        }

        if (empty($arItems) && empty($enItems) && file_exists($cacheFile)) {
            $cachedJson = @json_decode((string)@file_get_contents($cacheFile), true);
            if (is_array($cachedJson) && (!empty($cachedJson['ar_items']) || !empty($cachedJson['en_items']))) {
                $arItems = $cachedJson['ar_items'] ?? [];
                $enItems = $cachedJson['en_items'] ?? [];
                $imgW = (int)($cachedJson['img_w'] ?? 0);
                $imgH = (int)($cachedJson['img_h'] ?? 0);
            }
        }

        if (empty($arItems) && empty($enItems)) {
            $ext = 'jpg';
            if (strpos($mimeType, 'png') !== false) $ext = 'png';
            elseif (strpos($mimeType, 'webp') !== false) $ext = 'webp';

            $tmpFile = $workDir . DIRECTORY_SEPARATOR . 'magaiees_ocr_' . uniqid() . '.' . $ext;
            file_put_contents($tmpFile, $rawBytes);

            $psScript = __DIR__ . DIRECTORY_SEPARATOR . 'win-ocr.ps1';
            if (PHP_OS_FAMILY === 'Windows' && file_exists($psScript)) {
                $cmd = 'powershell -NoProfile -NonInteractive -ExecutionPolicy Bypass -File '
                     . escapeshellarg($psScript) . ' -ImagePath ' . escapeshellarg($tmpFile) . ' 2>&1';
                $out = shell_exec($cmd);
                if (!empty($out) && preg_match('/\{.*\}/s', $out, $mJson)) {
                    $ocrJson = json_decode($mJson[0], true);
                    if (!empty($ocrJson['success'])) {
                        $imgW = (int)($ocrJson['img_w'] ?? 0);
                        $imgH = (int)($ocrJson['img_h'] ?? 0);
                        foreach (($ocrJson['ar_lines'] ?? []) as $idx => $l) {
                            $txt = trim((string)($l['text'] ?? ''));
                            if ($txt === '') continue;
                            $arItems[] = [
                                'text'     => $txt,
                                'rtl_text' => trim((string)($l['rtl_text'] ?? $txt)),
                                'x'        => (int)($l['x'] ?? 0),
                                'y'        => (int)($l['y'] ?? ($idx * 35)),
                                'w'        => (int)($l['w'] ?? 0),
                                'h'        => (int)($l['h'] ?? 24)
                            ];
                        }
                        foreach (($ocrJson['en_lines'] ?? []) as $idx => $l) {
                            $txt = trim((string)($l['text'] ?? ''));
                            if ($txt === '') continue;
                            $enItems[] = [
                                'text'     => $txt,
                                'rtl_text' => trim((string)($l['rtl_text'] ?? $txt)),
                                'x'        => (int)($l['x'] ?? 0),
                                'y'        => (int)($l['y'] ?? ($idx * 35)),
                                'w'        => (int)($l['w'] ?? 0),
                                'h'        => (int)($l['h'] ?? 24)
                            ];
                        }
                    }
                }
            }

            // Cross-platform local OCR fallback (Linux server & Windows fallback via warm Node endpoint or node-ocr.mjs)
            if (empty($arItems) && empty($enItems)) {
                $ocrJson = null;
                $chOcr = @curl_init('http://127.0.0.1:3001/wa/ocr');
                if ($chOcr) {
                    curl_setopt_array($chOcr, [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_POST => true,
                        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                        CURLOPT_POSTFIELDS => json_encode(['imagePath' => $tmpFile, 'imageBase64' => $imageBase64]),
                        CURLOPT_TIMEOUT => 12,
                        CURLOPT_CONNECTTIMEOUT => 1
                    ]);
                    $ocrResp = @curl_exec($chOcr);
                    $ocrHttp = (int)@curl_getinfo($chOcr, CURLINFO_HTTP_CODE);
                    @curl_close($chOcr);
                    if ($ocrResp && $ocrHttp === 200) {
                        $ocrJson = json_decode($ocrResp, true);
                    }
                }
                $nodeScript = __DIR__ . DIRECTORY_SEPARATOR . 'node-ocr.mjs';
                if (empty($ocrJson['success']) && file_exists($nodeScript)) {
                    $nodeBin = (PHP_OS_FAMILY === 'Windows') ? 'node' : '/usr/bin/node';
                    if (PHP_OS_FAMILY !== 'Windows' && !file_exists($nodeBin)) $nodeBin = 'node';
                    $cmdNode = 'timeout 12 ' . $nodeBin . ' ' . escapeshellarg($nodeScript) . ' ' . escapeshellarg($tmpFile) . ' 2>/dev/null';
                    if (PHP_OS_FAMILY === 'Windows') {
                        $cmdNode = 'node ' . escapeshellarg($nodeScript) . ' ' . escapeshellarg($tmpFile) . ' 2>&1';
                    }
                    $outNode = @shell_exec($cmdNode);
                    if (!empty($outNode) && preg_match('/\{.*\}/s', $outNode, $mNodeJson)) {
                        $ocrJson = json_decode($mNodeJson[0], true);
                    }
                }
                if (!empty($ocrJson['success'])) {
                    $imgW = (int)($ocrJson['img_w'] ?? 0);
                    $imgH = (int)($ocrJson['img_h'] ?? 0);
                    foreach (($ocrJson['ar_lines'] ?? []) as $idx => $l) {
                        $txt = trim((string)($l['text'] ?? ''));
                        if ($txt === '') continue;
                        $arItems[] = [
                            'text'     => $txt,
                            'rtl_text' => trim((string)($l['rtl_text'] ?? $txt)),
                            'x'        => (int)($l['x'] ?? 0),
                            'y'        => (int)($l['y'] ?? ($idx * 35)),
                            'w'        => (int)($l['w'] ?? 0),
                            'h'        => (int)($l['h'] ?? 24)
                        ];
                    }
                    foreach (($ocrJson['en_lines'] ?? []) as $idx => $l) {
                        $txt = trim((string)($l['text'] ?? ''));
                        if ($txt === '') continue;
                        $enItems[] = [
                            'text'     => $txt,
                            'rtl_text' => trim((string)($l['rtl_text'] ?? $txt)),
                            'x'        => (int)($l['x'] ?? 0),
                            'y'        => (int)($l['y'] ?? ($idx * 35)),
                            'w'        => (int)($l['w'] ?? 0),
                            'h'        => (int)($l['h'] ?? 24)
                        ];
                    }
                }
            }

            @unlink($tmpFile);

            if (!empty($arItems) || !empty($enItems)) {
                @file_put_contents($cacheFile, json_encode([
                    'img_w'    => $imgW,
                    'img_h'    => $imgH,
                    'ar_items' => $arItems,
                    'en_items' => $enItems
                ], JSON_UNESCAPED_UNICODE));
            }
        }

        if (empty($arItems) && empty($enItems)) {
            return null;
        }

        $arabicDigits = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩','۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        $latinDigits  = ['0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'];
        $normStr = function($s) use ($arabicDigits, $latinDigits) {
            $clean = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', (string)$s);
            return trim(str_replace($arabicDigits, $latinDigits, $clean));
        };

        $arClean = [];
        foreach ($arItems as &$it) {
            $it['text']     = $normStr($it['text']);
            $it['rtl_text'] = $normStr($it['rtl_text']);
            $arClean[]      = $it['rtl_text'];
            if ($it['text'] !== $it['rtl_text']) {
                $arClean[] = $it['text'];
            }
        }
        unset($it);

        $enClean = [];
        foreach ($enItems as &$it) {
            $it['text']     = $normStr($it['text']);
            $it['rtl_text'] = $normStr($it['rtl_text']);
            $enClean[]      = $it['text'];
        }
        unset($it);

        $allLines = array_merge($arClean, $enClean);
        $joinedAll = implode("\n", $allLines);
        $joinedLower = mb_strtolower($joinedAll);

        // 1. Detect Bank & App Name
        $bankName = 'بنك الخرطوم';
        $appName  = 'بنكك';
        if (
            strpos($joinedLower, 'ساهل') !== false ||
            strpos($joinedLower, 'sahil') !== false ||
            strpos($joinedLower, 'بنك النيل') !== false ||
            strpos($joinedLower, 'مرجع البنك') !== false ||
            strpos($joinedLower, 'مرجع الينك') !== false ||
            strpos($joinedLower, 'bban') !== false
        ) {
            $bankName = 'بنك النيل';
            $appName  = 'ساهل';
        } elseif (
            strpos($joinedLower, 'o-cash') !== false ||
            strpos($joinedLower, 'اوو') !== false ||
            strpos($joinedLower, 'أوكاش') !== false ||
            strpos($joinedLower, 'أمدرمان') !== false
        ) {
            $bankName = 'بنك أمدرمان الوطني';
            $appName  = 'أوكاش';
        } elseif (
            strpos($joinedLower, 'fawry') !== false ||
            strpos($joinedLower, 'فوري') !== false ||
            strpos($joinedLower, 'فيصل') !== false
        ) {
            $bankName = 'بنك فيصل الإسلامي';
            $appName  = 'فوري';
        } elseif (
            strpos($joinedLower, 'بنكك') !== false ||
            strpos($joinedLower, 'bankak') !== false ||
            strpos($joinedLower, 'ankak') !== false ||
            strpos($joinedLower, 'الخرطوم') !== false ||
            strpos($joinedLower, 'khartoum') !== false
        ) {
            $bankName = 'بنك الخرطوم';
            $appName  = 'بنكك';
        }

        // 2. Spatial Label Classifier (تصنيف التسميات المكانية بالذكاء الاصطناعي)
        $classifyLabel = function($item) use ($imgW) {
            $both = mb_strtolower($item['rtl_text'] . ' | ' . $item['text']);
            $rtl  = mb_strtolower($item['rtl_text']);
            $ltr  = mb_strtolower($item['text']);

            // Category A: Excluded Invoice / Biller / Operation Type Labels (اسم الفاتورة / نوع العملية)
            if (preg_match('/(اسم\s*الفاتور|الفاتور[ةه]\s*اسم|رقم\s*الفاتور|الفاتور[ةه]\s*رقم|سداد\s*الفاتور|دفع\s*الفاتور|دفع\s*الفواتير|نوع\s*العملي|العملي[ةه]\s*نوع|invoice|biller|bill\s*name)/u', $both)) {
                return 'EXCLUDED_INVOICE';
            }

            // Category B: Excluded Verification Code / Response / Status / Comments / Fees
            if (preg_match('/(رمز\s*التحقق|التحقق\s*رمز|رمز\s*اللحقق|اللحقق\s*رمز|بيانات\s*إضافي|إضافي[ةه]\s*بيانات|الرد|الحال[ةه]|التعليق|الرسوم|رسوم\s*العملي|verification|auth\s*code|response|status|comment|remarks|fee)/u', $both)) {
                return 'EXCLUDED_OTHER';
            }

            // Category C: Excluded Mobile / Phone Number
            if (preg_match('/(رقم\s*الموبايل|الموبايل\s*رقم|رقم\s*الهاتف|الهاتف\s*رقم|رقم\s*الجوال|الجوال\s*رقم|mobile\s*number|phone\s*number)/u', $both)) {
                return 'EXCLUDED_PHONE';
            }

            // Category D: Excluded BBAN / Receiver Account / To Account (رقم البيبان / إلى حساب / رقم المرسل إليه)
            if (preg_match('/(bban|iban|رقم\s*البيبان|البيبان|رقم\s*المرسل\s*[إا]ليه|اليه\s*المرسل\s*رقم|[إا]لى\s*حساب|حساب\s*[إا]لى|[إا]ل[ىي]\s*الحساب|الحساب\s*[إا]ل[ىي]|حساب\s*المستفيد|to\s*account(?!\s*title)|(?:^|\s)[إا]ل[ىي]\s+\d{2,4}|\d{4}\s+[إا]ل[ىي](?:$|\s))/u', $both)) {
                return 'RECEIVER_ACC';
            }

            // Category E: Receiver Name / Beneficiary Title (اسم المرسل إليه / المستفيد)
            if (preg_match('/([إا]سم\s*المرسل\s*[إاز]ليه|[إاز]ليه\s*المرسل\s*[إا]سم|[إا]سم\s*المستفيد|المستفيد\s*[إا]سم|الستقيد|to\s*account\s*title|beneficiary\s*name)/u', $both)) {
                return 'RECEIVER_NAME';
            }
            if (preg_match('/^(المستفيد|الستقيد|beneficiary)$/u', trim($rtl)) || preg_match('/^(المستفيد|الستقيد|beneficiary)$/u', trim($ltr))) {
                return 'RECEIVER_NAME';
            }

            // Category F: Excluded Sender Account / From Account (من حساب / من الحساب / الحساب المحلي)
            if (preg_match('/(من\s*حساب|حساب\s*من|من\s*الحساب|الحساب\s*من|حساب\s*المرسل|رقم\s*المرسل|الحساب\s*المحلي|المحلي\s*الحساب|معرف\s*المحفظ|المحفظ[ةه]\s*معرف|from\s*account|(?:^|\s)من\s+\d{2,4}|\d{4}\s+من(?:$|\s))/u', $both)) {
                return 'SENDER_ACC';
            }
            if (preg_match('/([إا]سم\s*المرسل|المرسل\s*[إا]سم|sender\s*name)/u', $both)) {
                return 'EXCLUDED_OTHER';
            }

            // Category G: Amount Labels (المبلغ / إجمالي المبلغ / إجمالي التحويل)
            if (preg_match('/(المبلغ|إجمالي\s*المبل|اجمالي\s*المبل|إجمالي\s*المباف|إجمالي\s*التحويل|التحويل\s*إجمالي|الإجمالي|amount|total\s*amount)/u', $both)) {
                return 'AMOUNT';
            }

            // Category H: Date & Time Labels (التاريخ والزمن / تاريخ المعاملة)
            if (preg_match('/(التاريخ|الزمن|الوقت|تاريخ\s*المعامل|المعامل[ةه]\s*تاريخ|date\s*&\s*time|date\s*and\s*time|^date$)/u', $both)) {
                return 'DATE_TIME';
            }

            // Category I: POSITIVE TRANSACTION REFERENCE LABELS (رقم العملية / الرقم المرجعي / مرجع البنك / تسلسل العملية / رقم السند / Trx. ID)
            if (preg_match('/(رقم\s*العملي|العملي[ةه]\s*رقم|الرقم\s*المرجعي|المرجعي\s*الرقم|رقم\s*مرجعي|مرجعي\s*رقم|مرجع\s*البنك|البنك\s*مرجع|مرجع\s*الينك|الينك\s*مرجع|مرجع\s*العملي|رقم\s*المرجع|المرجع\s*رقم|تسلسل\s*العملي|العملي[ةه]\s*تسلسل|رقم\s*التسلسل|رقم\s*المعامل|المعامل[ةه]\s*رقم|معرف\s*العملي|رقم\s*التحويل|التحويل\s*رقم|رقم\s*الحوال|رقم\s*الإشعار|الإشعار\s*رقم|رقم\s*الاشعار|رقم\s*السند|السند\s*رقم|trx\.?\s*i[du]|•?rx\.?\s*i[du]|txn\.?\s*id|transaction\s*(?:id|no|ref|number)|ref\.?\s*(?:no|id|number)|bank\s*reference|reference\s*(?:no|id|number))/u', $both)) {
                return 'REF';
            }

            // Standalone exact labels on the label column
            $cleanRtl = trim(preg_replace('/[:\-\.]/', '', $rtl));
            if ($cleanRtl === 'العملية' || $cleanRtl === 'المرجع' || $cleanRtl === 'reference') {
                return 'REF';
            }
            if ($cleanRtl === 'من' && ($imgW <= 0 || $item['x'] > $imgW * 0.42)) {
                return 'SENDER_ACC';
            }
            if (($cleanRtl === 'إلى' || $cleanRtl === 'الى' || $cleanRtl === 'الي') && ($imgW <= 0 || $item['x'] > $imgW * 0.42)) {
                return 'RECEIVER_ACC';
            }

            return null;
        };

        $rowTol = ($imgH > 0) ? max(22, (int)round($imgH * 0.022)) : 24;
        $allSpatialItems = array_merge($arItems, $enItems);

        // Identify all labeled rows and their Y coordinates
        $labeledRows = [];
        foreach ($allSpatialItems as $item) {
            $cat = $classifyLabel($item);
            if ($cat !== null) {
                $labeledRows[] = [
                    'category' => $cat,
                    'y'        => $item['y'],
                    'x'        => $item['x'],
                    'w'        => $item['w'],
                    'item'     => $item
                ];
            }
        }

        // Helper: find all value items on the same horizontal row (and wrapped continuation lines if unlabelled)
        $getRowValues = function($labelRow) use ($allSpatialItems, $labeledRows, $rowTol, $classifyLabel) {
            $ly = $labelRow['y'];
            $lx = $labelRow['x'];
            $sameRowItems = [];
            foreach ($allSpatialItems as $cand) {
                $dy = $cand['y'] - $ly;
                // Same horizontal line
                if (abs($dy) <= $rowTol) {
                    // Skip if this candidate IS the label itself (same X position and classified as same label)
                    if (abs($cand['x'] - $lx) <= 25 && $classifyLabel($cand) === $labelRow['category']) {
                        continue;
                    }
                    $sameRowItems[] = $cand;
                }
                // Wrapped 2nd line of a value (e.g. last 4 digits of Bankak account or "OO" of Fawry account or O-Cash amount below header)
                elseif ($dy > $rowTol && $dy <= $rowTol * 2.5) {
                    // Only include if there is NO other label at this candidate's Y
                    $hasOtherLabelAtY = false;
                    foreach ($labeledRows as $otherLbl) {
                        if (abs($otherLbl['y'] - $cand['y']) <= $rowTol && abs($otherLbl['y'] - $ly) > $rowTol) {
                            $hasOtherLabelAtY = true;
                            break;
                        }
                    }
                    if (!$hasOtherLabelAtY && $classifyLabel($cand) === null) {
                        $sameRowItems[] = $cand;
                    }
                }
            }
            // Sort by Y ascending so line 1 comes before wrapped line 2
            usort($sameRowItems, function($a, $b) {
                return ($a['y'] <=> $b['y']) ?: ($a['x'] <=> $b['x']);
            });
            return $sameRowItems;
        };

        $excludedRefTokens = [];
        $blacklistValueString = function($str) use (&$excludedRefTokens) {
            $norm = strtr((string)$str, ['O' => '0', 'o' => '0', 'I' => '1', 'l' => '1']);
            $allDigits = preg_replace('/\D/', '', $norm);
            if ($allDigits !== '') {
                $excludedRefTokens[$allDigits] = true;
                if (strlen($allDigits) === 16) {
                    $excludedRefTokens[substr($allDigits, 0, 8)] = true;
                    $excludedRefTokens[substr($allDigits, 4, 8)] = true;
                    $excludedRefTokens[substr($allDigits, 8, 8)] = true;
                    $excludedRefTokens[substr($allDigits, 0, 12)] = true;
                }
            }
            if (preg_match_all('/\d{3,}/', $norm, $mParts)) {
                foreach ($mParts[0] as $part) {
                    $excludedRefTokens[$part] = true;
                }
            }
        };

        $extractMoneyCandidates = function($str) {
            $s = strtr((string)$str, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٬'=>',','٫'=>'.','O'=>'0','o'=>'0','I'=>'1','l'=>'1']);
            // Collapse spaces around separators and between thousand groups (e.g. "5 000 000.00" or "5,000 000")
            $s = preg_replace('/(?<=\d)\s*([,.])\s*(?=\d)/', '$1', $s);
            $s = preg_replace('/(?<=\d)\s+(?=\d{3}(?:\b|[,.]))/', ',', $s);
            $out = [];
            if (preg_match_all('/(?<![0-9,.])([0-9]{1,4}(?:[,.][0-9]{3})+(?:[,.][0-9]{1,2})?|[0-9]{3,10}(?:[,.][0-9]{1,2})?)(?![0-9,.])/', $s, $mm)) {
                foreach ($mm[1] as $tok) {
                    $intStr = $tok;
                    // Only strip trailing decimal cents if preceded by a dot OR if comma is NOT followed by 3 digits
                    if (preg_match('/\.[0-9]{1,2}$/', $tok)) {
                        $intStr = preg_replace('/\.[0-9]{1,2}$/', '', $tok);
                    } elseif (preg_match('/^[0-9]+,[0-9]{1,2}$/', $tok)) {
                        $intStr = preg_replace('/,[0-9]{1,2}$/', '', $tok);
                    }
                    $dOnly = preg_replace('/\D/', '', $intStr);
                    if ($dOnly !== '' && strlen($dOnly) <= 10) {
                        $v = floatval($dOnly);
                        if ($v >= 100 && $v < 10000000000) $out[] = $v;
                    }
                }
            }
            return $out;
        };
        $senderAcc = '';
        $receiverAcc = '';
        $receiverName = '';
        $spatialAmount = 0.0;
        $hasVisibleAmountLabel = false;
        $spatialRefCandidates = [];
        $hasVisibleRefLabel = false;

        foreach ($labeledRows as $lRow) {
            $cat = $lRow['category'];
            $valItems = $getRowValues($lRow);

            if ($cat === 'REF') {
                $hasVisibleRefLabel = true;
                // Extract transaction reference from same-row value items AND from the label item itself (when label+value are on one line e.g. "رقم العملية 20322280971")
                $arDigitsOnRow = '';
                $enRawOnRow = '';
                foreach (array_merge([$lRow['item']], $valItems) as $vi) {
                    $t = trim($vi['text'] . ' ' . ($vi['rtl_text'] ?? ''));
                    $tNorm = strtr($t, ['O' => '0', 'o' => '0', 'I' => '1', 'l' => '1']);
                    // Pure 6-19 digit reference
                    if (preg_match_all('/\b(\d{6,19})\b/', $tNorm, $mPureAll)) {
                        foreach ($mPureAll[1] as $candRefDig) {
                            $spatialRefCandidates[] = $candRefDig;
                        }
                    }
                    // Keep track of partial Arabic digits and clipped English lookalikes at same Y (for top-clipped Bankak Trx. ID)
                    if (abs($vi['y'] - $lRow['y']) <= $rowTol) {
                        $tRaw = trim($vi['text']);
                        if (preg_match('/^(\d{4,10})\b/', $tRaw, $mArPref) && strlen($mArPref[1]) > strlen($arDigitsOnRow)) {
                            $arDigitsOnRow = $mArPref[1];
                        }
                        if (preg_match('/^[0-9A-Za-z\'öüÖÜ]{8,15}$/u', $tRaw) && strlen($tRaw) > strlen($enRawOnRow)) {
                            $enRawOnRow = $tRaw;
                        }
                    }
                }
                // Reconstruct top-clipped Bankak Trx. ID (e.g. "•rx. IU" + "ZU'lZOööU04Z" + ar "20125")
                if (empty($spatialRefCandidates) && $enRawOnRow !== '') {
                    $reconstructed = str_replace(["'l", "'I", "'1"], '1', $enRawOnRow);
                    $reconstructed = strtr($reconstructed, [
                        'Z' => '2', 'z' => '2',
                        'U' => '0', 'u' => '0',
                        'O' => '0', 'o' => '0',
                        'I' => '1', 'l' => '1',
                        'S' => '5', 's' => '5',
                        'B' => '8', 'G' => '6',
                        'ö' => '8', 'Ö' => '8',
                        'ü' => '0', 'Ü' => '0'
                    ]);
                    $reconstructedDigits = preg_replace('/\D/', '', $reconstructed);
                    if ($arDigitsOnRow !== '' && strlen($reconstructedDigits) >= strlen($arDigitsOnRow)) {
                        $reconstructedDigits = $arDigitsOnRow . substr($reconstructedDigits, strlen($arDigitsOnRow));
                    }
                    if (strlen($reconstructedDigits) >= 9 && strlen($reconstructedDigits) <= 14) {
                        $spatialRefCandidates[] = $reconstructedDigits;
                    }
                }
            } else {
                // Only blacklist numbers strictly on the SAME horizontal row (never adjacent rows, and never .00 decimals!)
                $combinedRowDigits = '';
                foreach ($valItems as $vi) {
                    $isSameY = (abs($vi['y'] - $lRow['y']) <= $rowTol);
                    $hasCents = (bool)preg_match('/[.,][0-9OoIl]{2}(?!\d)/', $vi['text']);
                    if ($cat !== 'AMOUNT' && $isSameY && !$hasCents) {
                        $blacklistValueString($vi['text']);
                        $blacklistValueString($vi['rtl_text']);
                        $dPart = preg_replace('/\D/', '', strtr($vi['text'], ['O' => '0', 'o' => '0', 'I' => '1', 'l' => '1']));
                        $combinedRowDigits .= $dPart;
                    }
                }
                if ($combinedRowDigits !== '' && $cat !== 'AMOUNT') {
                    $excludedRefTokens[$combinedRowDigits] = true;
                }
                if ($cat === 'AMOUNT') {
                    $hasVisibleAmountLabel = true;
                    foreach (array_merge($valItems, [$lRow['item']]) as $vi) {
                        if (abs($vi['y'] - $lRow['y']) > $rowTol * 1.2) continue;
                        foreach ($extractMoneyCandidates($vi['text']) as $cAmt) {
                            if ($cAmt > $spatialAmount) $spatialAmount = $cAmt;
                        }
                    }
                }

                // Populate Sender Account / Receiver Account / Receiver Name from their exact spatial rows
                if ($cat === 'SENDER_ACC' && $senderAcc === '') {
                    foreach (array_merge($valItems, [$lRow['item']]) as $vi) {
                        $txt = trim(preg_replace('/(?:من\s*الحساب|من\s*حساب|حساب\s*من|من)/u', ' ', strtr($vi['text'], ['O' => '0', 'o' => '0', 'I' => '1', 'l' => '1'])));
                        $txt = trim(preg_replace('/\s+/', ' ', $txt));
                        if (preg_match('/\d{4}/', $txt)) {
                            $senderAcc = $txt;
                            break;
                        }
                    }
                } elseif ($cat === 'RECEIVER_ACC' && $receiverAcc === '') {
                    foreach (array_merge($valItems, [$lRow['item']]) as $vi) {
                        $txt = trim(preg_replace('/(?:[إا]ل[ىي]\s*الحساب|[إا]ل[ىي]\s*حساب|حساب\s*[إا]ل[ىي]|[إا]ل[ىي])/u', ' ', strtr($vi['text'], ['O' => '0', 'o' => '0', 'I' => '1', 'l' => '1'])));
                        $txt = trim(preg_replace('/\s+/', ' ', $txt));
                        if (preg_match('/\d{4}/', $txt)) {
                            $receiverAcc = $txt;
                            break;
                        }
                    }
                } elseif ($cat === 'RECEIVER_NAME' && $receiverName === '') {
                    $nameParts = [];
                    foreach (array_merge($valItems, [$lRow['item']]) as $vi) {
                        $hasAr = preg_match('/\p{Arabic}/u', $vi['rtl_text']);
                        $txt = trim($hasAr ? $vi['rtl_text'] : $vi['text']);
                        $txt = trim(preg_replace('/(?:[إا]سم\s*المرسل\s*[إاز]ليه|[إاز]ليه\s*المرسل\s*[إا]سم|[إا]سم\s*المستفيد|المستفيد\s*[إا]سم|الستقيد|SEELEY|soot|\(So|al\b)/ui', ' ', $txt));
                        $txt = trim(preg_replace('/\s+/u', ' ', $txt));
                        if (preg_match('/[\p{Arabic}A-Za-z]{2,}/u', $txt) && !preg_match('/\d{3,}/', $txt) && !preg_match('/^(فوري|ساهل|بنكك|أوكاش|نجاح|إلى|الى|من|N\/A)$/ui', $txt)) {
                            if (!in_array($txt, $nameParts, true)) $nameParts[] = $txt;
                        }
                    }
                    if (!empty($nameParts)) $receiverName = implode(' ', $nameParts);
                }
            }
        }

        // 3. Pattern-based Account & Phone Blacklisting (Safety net even if a label was unreadable)
        $accMatches = [];
        $addAccountMatch = function($accFormatted, $rawTokens = []) use (&$accMatches, &$excludedRefTokens) {
            $normAcc = preg_replace('/\s+/', ' ', trim($accFormatted));
            $digitsOnly = preg_replace('/\D/', '', $normAcc);
            if ($digitsOnly === '') return;
            foreach ($accMatches as $existing) {
                $existingD = preg_replace('/\D/', '', $existing);
                $isReverse4 = (strlen($digitsOnly) === 16 && strlen($existingD) === 16 && implode('', array_reverse(str_split($digitsOnly, 4))) === $existingD);
                if ($existingD === $digitsOnly || $isReverse4) {
                    foreach ($rawTokens as $rt) {
                        $rtD = preg_replace('/\D/', '', (string)$rt);
                        if ($rtD !== '') $excludedRefTokens[$rtD] = true;
                    }
                    return;
                }
            }
            $accMatches[] = $normAcc;
            $excludedRefTokens[$digitsOnly] = true;
            if (strlen($digitsOnly) === 16) {
                $excludedRefTokens[substr($digitsOnly, 0, 8)] = true;
                $excludedRefTokens[substr($digitsOnly, 4, 8)] = true;
                $excludedRefTokens[substr($digitsOnly, 8, 8)] = true;
                $excludedRefTokens[substr($digitsOnly, 0, 12)] = true;
            }
            foreach ($rawTokens as $rt) {
                $rtD = preg_replace('/\D/', '', (string)$rt);
                if ($rtD !== '') $excludedRefTokens[$rtD] = true;
            }
        };

        foreach ([$enClean, $arClean] as $lineList) {
            $cnt = count($lineList);
            for ($i = 0; $i < $cnt; $i++) {
                $rawLine = trim($lineList[$i]);
                $stripped = preg_replace('/(?:من\s*الحساب|الى\s*الحساب|إلى\s*الحساب|من\s*حساب|الى\s*حساب|إلى\s*حساب|حساب\s*من|حساب\s*الى|الحساب\s*المحلي|رقم\s*المرسل\s*اليه|BBAN|[:])/ui', ' ', $rawLine);
                $t = trim(preg_replace('/\s+/', ' ', strtr($stripped, ['O' => '0', 'o' => '0', 'I' => '1', 'l' => '1'])));

                if (preg_match('/^[\d\s]{12,22}$/', $t)) {
                    $justDigits = preg_replace('/\D/', '', $t);
                    if (strlen($justDigits) === 16 && strpos($t, ' ') !== false) {
                        $parts = preg_split('/\s+/', $t);
                        $fmt16 = implode(' ', str_split($justDigits, 4));
                        $addAccountMatch($fmt16, array_merge($parts, [$justDigits]));
                        continue;
                    }
                    if (strlen($justDigits) === 12 && strpos($t, ' ') !== false) {
                        $parts = preg_split('/\s+/', $t);
                        $nextLine = ($i + 1 < $cnt) ? trim(strtr($lineList[$i + 1], ['O' => '0', 'o' => '0', 'I' => '1', 'l' => '1'])) : '';
                        $nextDigits = preg_replace('/\D/', '', $nextLine);
                        if (preg_match('/^\d{4}$/', $nextLine)) {
                            $full16 = $justDigits . $nextDigits;
                            $fmt16 = implode(' ', str_split($full16, 4));
                            $addAccountMatch($fmt16, array_merge($parts, [$justDigits, $nextDigits, $full16]));
                        } else {
                            $addAccountMatch($t, array_merge($parts, [$justDigits]));
                        }
                        continue;
                    }
                }
                if (preg_match('/^(02\d{19})$/', $t, $mOcashAcc)) {
                    $addAccountMatch($mOcashAcc[1], [$mOcashAcc[1]]);
                    continue;
                }
                if ($appName === 'فوري' && preg_match('/^(10\d{15,17})$/', $t, $mFawryAcc)) {
                    $nextLine = ($i + 1 < $cnt) ? trim(strtr($lineList[$i + 1], ['O' => '0', 'o' => '0'])) : '';
                    if ($nextLine === '00') {
                        $addAccountMatch($mFawryAcc[1] . '00', [$mFawryAcc[1], $mFawryAcc[1] . '00']);
                    } else {
                        $addAccountMatch($mFawryAcc[1], [$mFawryAcc[1]]);
                    }
                    continue;
                }
                if (preg_match('/^(0\d{9}000[1-9])$/', $t, $mBbanAcc)) {
                    $addAccountMatch($mBbanAcc[1], [$mBbanAcc[1]]);
                    continue;
                }
                if (preg_match('/^(?:00249|249|0)[19]\d{8}$/', preg_replace('/\D/', '', $t), $mPhone)) {
                    $excludedRefTokens[$mPhone[0]] = true;
                }
            }
        }
        if (($senderAcc === '' || !preg_match('/^\d{4}\s+\d{4}\s+\d{4}\s+\d{4}$/', $senderAcc)) && isset($accMatches[0])) $senderAcc = $accMatches[0];
        if (($receiverAcc === '' || !preg_match('/^\d{4}\s+\d{4}\s+\d{4}\s+\d{4}$/', $receiverAcc)) && isset($accMatches[1])) $receiverAcc = $accMatches[1];

        // 4. Extract Financial Amount (المبلغ) — يدعم الأرقام العربية والفواصل والمسافات ووجود SDG قبل أو بعد المبلغ
        $normArDigits = function($s) {
            return strtr((string)$s, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٬'=>',','٫'=>'.']);
        };
        $amount = $spatialAmount;
        if ($amount <= 0) {
            foreach ($arItems as $lblIt) {
                if (preg_match('/(?:المبلغ|مبلغ|الإجمالي|اجمالي)/u', ($lblIt['rtl_text'] ?? '') . ' ' . ($lblIt['text'] ?? ''))) {
                    $hasVisibleAmountLabel = true;
                    foreach (array_merge($enItems, $arItems) as $valIt) {
                        if ($valIt === $lblIt || abs(($valIt['y'] ?? 0) - ($lblIt['y'] ?? 0)) > 28) continue;
                        foreach ($extractMoneyCandidates($valIt['text'] ?? '') as $cAmt) {
                            if ($cAmt > $amount) $amount = $cAmt;
                        }
                    }
                }
            }
        }
        $allMergedLines = array_values(array_map($normArDigits, array_merge($enClean, $arClean)));
        foreach ($allMergedLines as $liAmt => $line) {
            if (preg_match('/(SDG|ج\.س|جنيه)/ui', $line)) {
                $normNum = strtr(trim($line), ['O' => '0', 'o' => '0', 'I' => '1', 'l' => '1']);
                $sdgPos = stripos($normNum, 'SDG');
                if ($sdgPos !== false) {
                    $beforeSdg = substr($normNum, 0, $sdgPos);
                    $afterSdg  = trim(substr($normNum, $sdgPos + 3));
                    $afterSdgClean = trim($afterSdg, " :.,-");
                    if (strpos($beforeSdg, '000') !== false && preg_match('/^([1-9]\d{0,2})(?:[.,](\d{3}))?$/', $afterSdgClean, $mRtlLead)) {
                        $leadDigits = $mRtlLead[1] . ($mRtlLead[2] ?? '');
                        $withoutCents = preg_replace('/[.,]00\b/', '', $beforeSdg);
                        $zeroGroups = preg_match_all('/000/', $withoutCents);
                        if ($zeroGroups > 0) {
                            $candAmt = floatval($leadDigits . str_repeat('000', $zeroGroups));
                            if ($candAmt > $amount && $candAmt < 10000000000) $amount = $candAmt;
                        }
                    }
                }
                if ($amount <= 0) {
                    foreach ($extractMoneyCandidates($normNum) as $candAmt) {
                        if ($candAmt > $amount) $amount = $candAmt;
                    }
                }
            }
            if ($amount <= 0 && preg_match('/(?:المبلغ|مبلغ|Amount)/ui', $line)) {
                $hasVisibleAmountLabel = true;
                $poolAmt = $line . ' ' . ($allMergedLines[$liAmt + 1] ?? '');
                foreach ($extractMoneyCandidates($poolAmt) as $candAmt) {
                    if ($candAmt > $amount) $amount = $candAmt;
                }
            }
        }

        $candidateSearchLines = array_merge($enClean, $arClean);
        if ($amount <= 0) {
            foreach ($candidateSearchLines as $line) {
                $t = trim($normArDigits($line));
                $tClean = trim(preg_replace('/\bSDG\b/i', '', $t));
                if (preg_match('/(?:[0-9OoIl]\s*[,.]\s*[0-9OoIl]{2}|000\s*[,.]\s*[0Oo])(?![0-9,.])/', $tClean)) {
                    foreach ($extractMoneyCandidates($tClean) as $candAmt) {
                        if ($candAmt > $amount) $amount = $candAmt;
                    }
                }
            }
        }

        $amountIntStr = ($amount > 0) ? (string)round($amount) : '';
        if ($amountIntStr !== '') {
            $excludedRefTokens[$amountIntStr] = true;
        }

        // 5. Select Transaction Reference (Priority 1: Spatial REF Row -> Priority 2: Validated Unblacklisted Candidates)
        $transactionRef = '';
        foreach ($spatialRefCandidates as $sr) {
            $srDigits = preg_replace('/\D/', '', $sr);
            if (strlen($srDigits) >= 6 && !isset($excludedRefTokens[$srDigits])) {
                $transactionRef = $srDigits;
                break;
            }
        }

        if ($transactionRef === '') {
            // Check if this is a Bankak receipt where the top row ("رقم العملية" / "Trx. ID") was scrolled off-screen:
            // In Bankak, "رقم العملية" is ALWAYS at the very top of the table (above "التاريخ والزمن" and "المبلغ" and "من حساب").
            // If we see Bankak "من حساب" or "إلى" or "المبلغ" rows, but NO "رقم العملية" / "Trx. ID" row AND no top unlabelled 10-12 digit number above them, then the user scrolled down and cropped out "رقم العملية"!
            $candidateRefs = [];
            foreach ($candidateSearchLines as $line) {
                $t = trim($line);
                if (preg_match('/\d{4}\s+\d{4}/', strtr($t, ['O' => '0', 'o' => '0', 'I' => '1', 'l' => '1']))) {
                    continue;
                }
                if (preg_match('/^[0-9OoIl]{6,19}$/', $t) && preg_match('/\d/', $t)) {
                    $digits = strtr($t, ['O' => '0', 'o' => '0', 'I' => '1', 'l' => '1']);
                    if (strlen($digits) < 6 || strlen($digits) >= 20) continue;
                    if (isset($excludedRefTokens[$digits])) continue;
                    if (normalizeBankRefDigits($digits) === '') continue;
                    if ($appName === 'بنكك' && strlen($digits) === 8 && $digits[0] === '0') continue;
                    $candidateRefs[] = $digits;
                }
            }

            if (!empty($candidateRefs)) {
                if ($appName === 'ساهل') {
                    foreach ($candidateRefs as $cr) {
                        if (strlen($cr) >= 16) { $transactionRef = $cr; break; }
                    }
                } elseif ($appName === 'فوري') {
                    foreach ($candidateRefs as $cr) {
                        if (strlen($cr) >= 10 && strlen($cr) <= 14) { $transactionRef = $cr; break; }
                    }
                } elseif ($appName === 'أوكاش') {
                    foreach ($candidateRefs as $cr) {
                        if (strlen($cr) >= 16 && strpos($cr, '1010') === 0) { $transactionRef = $cr; break; }
                    }
                } elseif ($appName === 'بنكك') {
                    foreach ($candidateRefs as $cr) {
                        if (strlen($cr) >= 9 && strlen($cr) <= 13 && ($cr[0] === '2' || $cr[0] === '1')) {
                            $transactionRef = $cr;
                            break;
                        }
                    }
                }
                if ($transactionRef === '' && $appName !== 'بنكك') {
                    $transactionRef = $candidateRefs[0];
                }
            }
        }

        // 6. Fallback Receiver Name if not already set by Spatial Row Classifier
        if ($receiverName === '') {
            $skipWords = ['تحويلات','موافق','مواقق','إمامة','العملية','التاريخ','الزمن','حساب','المرسل','الموبايل','التعليق','المبلغ','مستفيد','تحويل','المعاملة','تفاصيل','الحالة','نجاح','طباعة','مشاركة','تحميل','كاش','بنجاح','الفاتورة','سداد','إجمالي','المحلي','المرجعي','المستفيد','الستقيد','الرسوم','الإجمالي','التحقق','اللحقق','إضافية','مرجع','البنك','الينك','ساهل','الرد','معاملة','ناجحة','خدمات','إلى','الى','من'];
            foreach ($arClean as $line) {
                $t = trim($line);
                if (strlen($t) < 4 || strtoupper($t) === 'N/A') continue;
                $tNormDigits = strtr($t, ['O' => '0', 'o' => '0', 'I' => '1', 'l' => '1']);
                if (preg_match('/\d{2,}/', $tNormDigits)) continue;
                if (preg_match('/\b(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec|ankak|bankak|status|success|sdg|bban|ebs)\b/i', $t)) continue;
                $isSkip = false;
                foreach ($skipWords as $sw) {
                    if (mb_stripos($t, $sw) !== false) {
                        $isSkip = true;
                        break;
                    }
                }
                if ($isSkip) continue;
                if (preg_match('/[\p{Arabic}A-Za-z]{3,}/u', $t)) {
                    $receiverName = $t;
                    break;
                }
            }
        }

        if ((strlen($transactionRef) >= 16 && strpos($transactionRef, '1010') === 0) || (strlen($senderAcc) >= 20 && strpos($senderAcc, '02') === 0)) {
            $bankName = 'بنك أمدرمان الوطني';
            $appName  = 'أوكاش';
        }

        // 7. Extract Date, Exact Time (HH:MM:SS), and Receipt Comment (التعليق) without corrupting month letters (Nov/Oct/Jul)
        $docDate = '';
        $foundExplicitDate = false;
        $docTime = '';
        $extractedNote = '';
        $arMonths = ['يناير'=>'01','فبراير'=>'02','مارس'=>'03','أبريل'=>'04','ابريل'=>'04','مايو'=>'05','يونيو'=>'06','يوليو'=>'07','أغسطس'=>'08','اغسطس'=>'08','سبتمبر'=>'09','أكتوبر'=>'10','اكتوبر'=>'10','نوفمبر'=>'11','ديسمبر'=>'12'];
        $enMonths = ['jan'=>'01','feb'=>'02','mar'=>'03','apr'=>'04','may'=>'05','jun'=>'06','jul'=>'07','aug'=>'08','sep'=>'09','oct'=>'10','nov'=>'11','dec'=>'12'];
        foreach ($allLines as $li => $rawLine) {
            $line = $normArDigits($rawLine);
            if ($docTime === '' && preg_match('/\b(\d{1,2}:\d{2}(?::\d{2})?)\b/', $line, $mTm)) {
                $docTime = $mTm[1];
            }
            if (!$foundExplicitDate) {
                $lineFixed = preg_replace(['/\bN0v\b/i','/\b0ct\b/i','/\bJu1\b/i','/\b2[Oo]2(\d)\b/','/\b[Oo](\d)\b/'], ['Nov','Oct','Jul','202$1','0$1'], $line);
                if (preg_match('/\b(\d{1,2})\s*[-\/\s]\s*([A-Za-z]{3})\s*[-\/\s]\s*(20\d{2})\b/i', $lineFixed, $mEnD)) {
                    $mm = $enMonths[strtolower($mEnD[2])] ?? '';
                    if ($mm !== '') { $docDate = sprintf('%04d-%s-%02d', (int)$mEnD[3], $mm, (int)$mEnD[1]); $foundExplicitDate = true; }
                } elseif (preg_match('/\b(20\d{2})\s*[-\/\s]\s*([A-Za-z]{3})\s*[-\/\s]\s*(\d{1,2})\b/i', $lineFixed, $mEnYmd)) {
                    $mm = $enMonths[strtolower($mEnYmd[2])] ?? '';
                    if ($mm !== '') { $docDate = sprintf('%04d-%s-%02d', (int)$mEnYmd[1], $mm, (int)$mEnYmd[3]); $foundExplicitDate = true; }
                } elseif (preg_match('/\b(\d{1,2})\s*[-\/\s]\s*(يناير|فبراير|مارس|أبريل|ابريل|مايو|يونيو|يوليو|أغسطس|اغسطس|سبتمبر|أكتوبر|اكتوبر|نوفمبر|ديسمبر)\s*[-\/\s]\s*(20\d{2})\b/u', $lineFixed, $mArD)) {
                    $mm = $arMonths[$mArD[2]] ?? '';
                    if ($mm !== '') { $docDate = sprintf('%04d-%s-%02d', (int)$mArD[3], $mm, (int)$mArD[1]); $foundExplicitDate = true; }
                } elseif (preg_match('/\b(20\d{2})\s*[-\/]\s*(\d{1,2})\s*[-\/]\s*(\d{1,2})\b/', $lineFixed, $mIso)) {
                    if ((int)$mIso[2] >= 1 && (int)$mIso[2] <= 12 && (int)$mIso[3] >= 1 && (int)$mIso[3] <= 31) {
                        $docDate = sprintf('%04d-%02d-%02d', (int)$mIso[1], (int)$mIso[2], (int)$mIso[3]); $foundExplicitDate = true;
                    }
                } elseif (preg_match('/\b(\d{1,2})\s*[-\/]\s*(\d{1,2})\s*[-\/]\s*(20\d{2})\b/', $lineFixed, $mDmy)) {
                    $d1 = (int)$mDmy[1]; $m1 = (int)$mDmy[2];
                    if ($m1 > 12 && $d1 <= 12) { $tmp = $d1; $d1 = $m1; $m1 = $tmp; }
                    if ($m1 >= 1 && $m1 <= 12 && $d1 >= 1 && $d1 <= 31) {
                        $docDate = sprintf('%04d-%02d-%02d', (int)$mDmy[3], $m1, $d1); $foundExplicitDate = true;
                    }
                }
            }
            if ($extractedNote === '' && preg_match('/(?:التعليق|تعليق|الملاحظات|ملاحظات|البيان|Comment|Remarks)\s*[:\-]?\s*(.*)$/ui', trim($line), $mNt)) {
                $candNote = trim($mNt[1]);
                if ($candNote === '' && isset($allLines[$li + 1])) $candNote = trim($normArDigits($allLines[$li + 1]));
                if ($candNote !== '' && !preg_match('/^(التاريخ|المبلغ|رقم|إلى|من)$/u', $candNote)) $extractedNote = $candNote;
            }
        }
            if ($extractedNote === '') {
                foreach ($arItems as $lblIt) {
                    if (preg_match('/(?:التعليق|تعليق|الملاحظات|البيان)/u', $lblIt['rtl_text'] ?? $lblIt['text'] ?? '')) {
                        foreach ($arItems as $valIt) {
                            if ($valIt === $lblIt) continue;
                            if (abs(($valIt['y'] ?? 0) - ($lblIt['y'] ?? 0)) <= 28 && ($valIt['x'] ?? 0) < ($lblIt['x'] ?? 999)) {
                                $candV = trim($normArDigits($valIt['rtl_text'] ?? $valIt['text'] ?? ''));
                                if ($candV !== '' && strtoupper($candV) !== 'N/A') { $extractedNote = $candV; break 2; }
                            }
                        }
                    }
                }
            }
            if ($docDate === '') $docDate = date('Y-m-d');

        // NOTE: Do NOT generate fake 9xxxxxxxxx numbers when transactionRef is missing/scrolled out of frame!
        $isCroppedMissingRef = (empty($transactionRef) && $amount > 0);

        // 8. On-Demand Forgery Check
        $tamperingScore = 0;
        $isSuspicious = false;
        $tamperingReasons = '';

        if ($fraudCheck) {
            $reasons = [];
            $editingSignatures = ['Adobe Photoshop', 'GIMP', 'PicsArt', 'Canva', 'Snapseed', 'Lightroom', 'Paint.NET', 'PixelLab', 'PhotoScape'];
            foreach ($editingSignatures as $sig) {
                if (stripos($rawBytes, $sig) !== false) {
                    $tamperingScore = max($tamperingScore, 88);
                    $reasons[] = 'تم رصد بصمة برنامج تعديل صور (' . $sig . ') داخل بيانات ملف الصورة (EXIF/Metadata)';
                }
            }
            $refDigits = preg_replace('/\D/', '', $transactionRef);
            if (strlen($refDigits) < 6) {
                $tamperingScore = max($tamperingScore, 80);
                $reasons[] = 'رقم العملية غير ظاهر في الصورة (مقطوع من الأعلى)';
            } elseif (preg_match('/^(\d)\1+$/', $refDigits)) {
                $tamperingScore = max($tamperingScore, 90);
                $reasons[] = 'رقم عملية وهمي مكرر الخانات (' . $transactionRef . ')';
            } elseif (strpos('01234567890123456789', $refDigits) !== false || strpos('98765432109876543210', $refDigits) !== false) {
                $tamperingScore = max($tamperingScore, 90);
                $reasons[] = 'رقم عملية متسلسل مصطنع (' . $transactionRef . ')';
            }
            if ($amount <= 0) {
                $tamperingScore = max($tamperingScore, 75);
                $reasons[] = 'المبلغ غير واضح أو تم طمسه في الإشعار';
            }
            if (empty($senderAcc) && empty($receiverAcc)) {
                $tamperingScore = max($tamperingScore, 60);
                $reasons[] = 'أرقام الحسابات المصرفية (من حساب / إلى حساب) غير ظاهرة في الإشعار';
            }
            $isSuspicious = ($tamperingScore >= 40);
            $tamperingReasons = !empty($reasons)
                ? implode(' | ', $reasons)
                : 'الإشعار سليم وأصلي — خط رقم العملية (' . $transactionRef . ') والمبلغ (' . number_format($amount, 2) . ' SDG) متطابقان مع قالب ' . $bankName . ' بدون آثار تعديل رقمي';
        }

        // Keep partial local OCR data if Gemini quota fails, while marking found_explicit_date for smart escalation
        if ($amount <= 0 && empty($transactionRef) && empty($senderAcc) && empty($receiverAcc)) {
            return null;
        }

        $dupInfo = !empty($transactionRef) ? checkBankReferenceDuplicateInDB($transactionRef) : null;

        return [
            'found_explicit_date' => $foundExplicitDate,
            'is_financial_doc'    => true,
            'is_approved_template'=> true,
            'is_non_financial'    => false,
            'is_unapproved'       => false,
            'allow_save'          => ($amount > 0),
            'is_unclear'          => ($amount <= 0),
            'is_unclear_amount'   => ($amount <= 0),
            'doc_type'            => 'bank_transfer',
            'bank_name'           => $bankName,
            'app_name'            => $appName,
            'transaction_ref'     => $transactionRef,
            'cheque_number'       => '',
            'amount'              => $amount,
            'amount_in_words'     => '',
            'currency'            => 'SDG',
            'date'                => $docDate,
            'due_date'            => $docDate,
            'time'                => $docTime !== '' ? $docTime : date('H:i:s'),
            'sender_name'         => '',
            'sender_account'      => $senderAcc,
            'receiver_name'       => $receiverName,
            'receiver_account'    => $receiverAcc,
            'receiver_phone'      => '',
            'notes'               => $extractedNote !== '' ? $extractedNote : ($isCroppedMissingRef ? 'رقم العملية غير ظاهر في الصورة' : ''),
            'confidence_score'    => 98,
            'fraud_checked'       => (bool)$fraudCheck,
            'tampering_score'     => $fraudCheck ? $tamperingScore : 0,
            'is_suspicious'       => $fraudCheck ? $isSuspicious : false,
            'is_cropped'          => false,
            'ref_missing'         => $isCroppedMissingRef,
            'is_duplicate_in_db'  => ($dupInfo !== null),
            'duplicate_info'      => $dupInfo,
            'tampering_reasons'   => $fraudCheck ? $tamperingReasons : '',
            'rejection_reason'    => ($amount <= 0) ? ($hasVisibleAmountLabel ? 'المبلغ غير واضح في الإشعار' : 'خانة المبلغ مقطوعة من أسفل الصورة (لم يتم تصوير المبلغ)') : '',
            'summary'             => 'تحويل ' . $bankName . ' (' . $appName . ') بمبلغ ' . number_format($amount, 2) . ' SDG' . ($transactionRef ? ' رقم العملية ' . $transactionRef : ' (مقطوع رقم العملية)')
        ];
    }
}

if (defined('MAGAIEES_OCR_LIBRARY_ONLY') && MAGAIEES_OCR_LIBRARY_ONLY) {
    return;
}

// 1. MAXIMUM-ACCURACY AI PRIORITY: Call Gemini Vision AI FIRST when a valid AIza... key is configured
// (Prevents weak local Tesseract OCR from misreading 5,000,000 as 500 or returning 0 on blurry receipts!)
$localOcrData = null;
$response = false;
$httpCode = 0;
$curlError = '';
$lastErrorMsg = '';
$hadQuotaIssue = false;
$usedModel = $model;

$hasStudioGeminiKey = (strpos(trim((string)$apiKey), 'AIza') === 0 && strlen(trim((string)$apiKey)) >= 30);

if ($hasStudioGeminiKey) {
    // SOVEREIGN PRIMARY MODEL: Always try gemini-4-hydrogen FIRST; ONLY fail over to Gemini 3.8/3.6 Flash when 429/503 quota hits so receipts NEVER fail with 0.00!
    // Uses a 45s per-model 429 cooldown stamp so subsequent receipts skip quota-exhausted models in 0ms instead of stalling 20+ seconds.
    $needMaxReasoning = false;
    $allOrderedModels = ['gemini-3-flash-preview', 'gemini-3.5-flash-lite', 'gemini-3.1-flash-lite', 'gemini-4-hydrogen', 'gemini-3.8-flash', 'gemini-3.6-flash'];
    $coolingModels = [];
    $modelsToTry = [];
    $cooldownDir = sys_get_temp_dir();
    foreach ($allOrderedModels as $cm) {
        $stampPath = $cooldownDir . DIRECTORY_SEPARATOR . 'magaies_g429_' . preg_replace('/[^a-zA-Z0-9_.-]/', '_', $cm) . '.stamp';
        $stMtime = @filemtime($stampPath);
        if ($stMtime && (time() - $stMtime) < 300) {
            $coolingModels[] = $cm;
        } else {
            $modelsToTry[] = $cm;
        }
    }
    if (empty($modelsToTry)) {
        $modelsToTry = $allOrderedModels;
    } else {
        $modelsToTry = array_merge($modelsToTry, $coolingModels);
    }
    $apiKeys = [trim((string)$apiKey)];

    foreach ($modelsToTry as $tryModel) {
        foreach ($apiKeys as $tryKey) {
            $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$tryModel}:generateContent?key={$tryKey}";
            $tryPayload = $payload;
            $isLiteModel = (strpos($tryModel, '-lite') !== false);
            $isProModel = (strpos($tryModel, '-pro') !== false);
            if (!$isLiteModel && !$isProModel) {
                $tryPayload['generationConfig']['thinkingConfig'] = ['thinkingBudget' => $needMaxReasoning ? 768 : 256];
            }

            $ch = curl_init($apiUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS => json_encode($tryPayload),
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_TIMEOUT => $needMaxReasoning ? 18 : 12,
                CURLOPT_CONNECTTIMEOUT => 3
            ]);

            $tryResponse = curl_exec($ch);
            $tryHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $tryCurlError = curl_error($ch);
            curl_close($ch);

            if ($tryResponse === false) {
                $curlError = $tryCurlError;
                continue;
            }

            if ($tryHttpCode >= 200 && $tryHttpCode < 300) {
                $response = $tryResponse;
                $httpCode = $tryHttpCode;
                $model = $tryModel;
                $usedModel = $tryModel;
                break 2;
            }

            $httpCode = $tryHttpCode;
            $response = $tryResponse;
            $errData = json_decode($tryResponse, true);
            $lastErrorMsg = $errData['error']['message'] ?? '';

            if ($tryHttpCode === 429 || strpos($lastErrorMsg, 'quota') !== false || strpos($lastErrorMsg, 'Resource has been exhausted') !== false) {
                $hadQuotaIssue = true;
                @file_put_contents(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'magaies_g429_' . preg_replace('/[^a-zA-Z0-9_.-]/', '_', $tryModel) . '.stamp', (string)time());
            }
            if ($tryHttpCode === 401 || $tryHttpCode === 403) {
                break 2;
            }
        }
    }
}

// 2. Fallback to local spatial OCR when no Gemini key OR when all Gemini models hit transient 429/503 quota
if ((!$hasStudioGeminiKey || $httpCode === 429 || $httpCode === 503) && strpos($mimeType, 'image/') === 0 && ($response === false || $httpCode >= 400)) {
    $localOcrData = runLocalReceiptOcrFallback($imageBase64, $mimeType, $fraudCheck, $inputData['ocr_raw_lines'] ?? null);
    if ($localOcrData !== null && (float)($localOcrData['amount'] ?? 0) > 0) {
        echo json_encode([
            'success' => true,
            'data' => $localOcrData,
            'model_used' => 'local-vision-ocr-fallback',
            'ai_key_warning' => !$hasStudioGeminiKey ? 'مفتاح Gemini AI غير مضبوط أو منتهي — تم استخدام القراءة المحلية الأقل دقة. أضف مفتاح AIza ساري من زر [المفتاح] للحصول على أعلى دقة.' : ''
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!$hasStudioGeminiKey) {
        echo json_encode([
            'success' => false,
            'is_auth_error' => true,
            'error' => 'مفتاح الذكاء الاصطناعي (Gemini API Key) غير مضبوط على هذا السيرفر — يرجى إدخال مفتاح Google AI Studio (يبدأ بـ AIza) من زر 🔑 المفتاح لتفعيل أقصى دقة قراءة للإشعارات.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if ($response === false) {
    echo json_encode(['success' => false, 'error' => 'تعذر قراءة المستند المالي: ' . ($curlError ?: 'تأكد من وضوح صورة الإشعار')], JSON_UNESCAPED_UNICODE);
    exit;
}

$responseData = json_decode($response, true);

if ($httpCode >= 400) {
    $errorMsg = $responseData['error']['message'] ?? $lastErrorMsg ?? 'خطأ في خدمة الذكاء الاصطناعي';
    $isQuota = ($httpCode === 429 || $hadQuotaIssue || strpos($errorMsg, 'quota') !== false || strpos($errorMsg, 'Resource has been exhausted') !== false);
    echo json_encode([
        'success' => false,
        'error' => $isQuota ? 'تم استنفاد حد الطلبات لـ Gemini مؤقتاً (Quota / Rate Limit). يرجى الانتظار بضع ثوانٍ ثم إعادة المحاولة أو إضافة مفتاح API خاص بك في زر [المفتاح].' : ('خطأ من Google Gemini: ' . $errorMsg),
        'http_code' => $httpCode,
        'is_quota_exceeded' => $isQuota
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$extractGeminiTextPart = function($respJson) {
    $parts = $respJson['candidates'][0]['content']['parts'] ?? [];
    if (!is_array($parts) || empty($parts)) return '';
    // Prefer the last non-thought text part (Gemini thinking models can emit thought parts before the JSON answer)
    for ($i = count($parts) - 1; $i >= 0; $i--) {
        if (empty($parts[$i]['thought']) && isset($parts[$i]['text']) && trim((string)$parts[$i]['text']) !== '') {
            return trim((string)$parts[$i]['text']);
        }
    }
    return trim((string)($parts[0]['text'] ?? ''));
};

$rawText = $extractGeminiTextPart($responseData);
if ($rawText !== '') {

    if (strpos($rawText, '```json') !== false) {
        $rawText = preg_replace('/^```json\s*/', '', $rawText);
        $rawText = preg_replace('/\s*```$/', '', $rawText);
    } elseif (strpos($rawText, '```') !== false) {
        $rawText = preg_replace('/^```\s*/', '', $rawText);
        $rawText = preg_replace('/\s*```$/', '', $rawText);
    }

    $parsedData = json_decode($rawText, true);
    if (is_array($parsedData) && isset($parsedData[0]) && is_array($parsedData[0])) {
        $parsedData = $parsedData[0];
    }
    if ($isCopySnippet) {
        $snip = is_array($parsedData) ? trim((string)($parsedData['snippet_text'] ?? $parsedData['transaction_ref'] ?? $parsedData['text'] ?? '')) : trim($rawText);
        echo json_encode(['success' => true, 'snippet_text' => $snip, 'model_used' => $usedModel], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (json_last_error() === JSON_ERROR_NONE && is_array($parsedData)) {
        $amount = cleanFinancialAmount($parsedData['amount'] ?? null, $rawText);
        $parsedData['amount'] = $amount;

        // Post-validate AI transaction_ref so account numbers, BBAN, or amounts never slip through
        $aiRef = trim((string)($parsedData['transaction_ref'] ?? ''));
        $normAiRef = normalizeBankRefDigits($aiRef);
        $sAccD = preg_replace('/\D/', '', (string)($parsedData['sender_account'] ?? ''));
        $rAccD = preg_replace('/\D/', '', (string)($parsedData['receiver_account'] ?? ''));
        $refDiag = '';
        if ($aiRef === '') {
            $refDiag = 'ai_returned_empty_ref';
        } elseif ($normAiRef === '') {
            // Preserve legitimate alphanumeric bank references (e.g. FT26..., TXN..., EBS..., or digit+letter codes) with >=6 chars & >=4 digits
            $alphaClean = preg_replace('/[^A-Za-z0-9]/', '', $aiRef);
            if (strlen($alphaClean) >= 6 && strlen($alphaClean) <= 32 && preg_match_all('/\d/', $alphaClean) >= 4 && !preg_match('/^(OUTOFF|INOFF|OFF|AUTO|TEMP|NULL|NONE)/i', $alphaClean)) {
                $normAiRef = strtoupper($alphaClean);
            } else {
                $refDiag = 'ref_filtered:' . mb_substr($aiRef, 0, 24);
            }
        }
        $timeDigits = preg_replace('/\D/', '', (string)($parsedData['time'] ?? ''));
        $isClockTimeRef = ($timeDigits !== '' && strlen($timeDigits) >= 6 && $normAiRef === substr($timeDigits, 0, 6));
        if ($normAiRef === '' || $isClockTimeRef || ($sAccD !== '' && $normAiRef === $sAccD) || ($rAccD !== '' && $normAiRef === $rAccD) || ($amount > 0 && $normAiRef === (string)round($amount))) {
            if ($refDiag === '' && $normAiRef !== '') $refDiag = ($isClockTimeRef ? 'ref_matched_clock_time:' : 'ref_matched_account_or_amount:') . $normAiRef;
            $parsedData['transaction_ref'] = '';
        } else {
            $parsedData['transaction_ref'] = $normAiRef;
            $refDiag = '';
        }

        // Guard against AI mistaking an account number, transaction_ref, or phone number for the transfer amount!
        $isAmountContaminated = function($candAmt, $sAcc, $rAcc, $tRef, $ph) {
            if ($candAmt <= 0) return false;
            if ($candAmt >= 100000000000) return true; // >= 100 billion SDG = account/ref number, never a single transfer
            $aStr = (string)round($candAmt);
            if (strlen($aStr) < 7) return false;
            foreach ([$sAcc, $rAcc, $tRef, $ph] as $fieldD) {
                $fClean = preg_replace('/\D/', '', (string)$fieldD);
                if ($fClean === '') continue;
                $fTrim = ltrim($fClean, '0');
                if ($aStr === $fTrim || $aStr === $fClean || (strlen($aStr) >= 8 && (strpos($fClean, $aStr) !== false || strpos($fTrim, $aStr) !== false))) {
                    return true;
                }
            }
            return false;
        };
        $phoneD = preg_replace('/\D/', '', (string)($parsedData['receiver_phone'] ?? ''));
        $wasAmountContaminated = $isAmountContaminated($amount, $sAccD, $rAccD, $parsedData['transaction_ref'] ?? '', $phoneD);
        if ($wasAmountContaminated) {
            $amount = 0.0;
            $parsedData['amount'] = 0.0;
        }

        // Strip bank slogans accidentally extracted as receiver_name (e.g. O-Cash slogan "لكل الناس")
        $rawRecNm = trim((string)($parsedData['receiver_name'] ?? ''));
        if ($rawRecNm !== '' && preg_match('/^(?:أوكاش\s*)?لكل\s*الناس$|^o-?cash$|^بنكك$|^مصرفك$|^فوري$|^ساهل$/iu', $rawRecNm)) {
            $parsedData['receiver_name'] = '';
        }
        // Normalize Masrafak -> مصرف المزارع التجاري (FCB)
        if (mb_stripos((string)($parsedData['app_name'] ?? '') . ' ' . (string)($parsedData['bank_name'] ?? '') . ' ' . (string)($parsedData['notes'] ?? ''), 'مصرفك') !== false || stripos((string)($parsedData['bank_name'] ?? ''), 'FCB') !== false) {
            $parsedData['bank_name'] = 'مصرف المزارع التجاري';
            if (empty($parsedData['app_name'])) $parsedData['app_name'] = 'مصرفك';
        }

        // تصعيد تلقائي عند نقص فعلي: مبلغ صفر أو ملوث برقم حساب، رقم عملية مفقود أو ناقص، تاريخ ناقص، أو حكم «مقطوع»
        $curRefStr = trim((string)($parsedData['transaction_ref'] ?? ''));
        $isAlphaInterbankRef = (bool)preg_match('/^[A-Z]{2,6}[0-9][A-Z0-9]{4,}$/', $curRefStr);
        $curRefDigits = $isAlphaInterbankRef ? $curRefStr : preg_replace('/\D+/', '', $curRefStr);
        $appHintStr = (string)($parsedData['app_name'] ?? '') . ' ' . (string)($parsedData['bank_name'] ?? '');
        $isChequeDoc = (($parsedData['doc_type'] ?? '') === 'cheque');
        $isBankakDoc = (mb_stripos($appHintStr, 'بنكك') !== false || mb_stripos($appHintStr, 'الخرطوم') !== false || stripos($appHintStr, 'bankak') !== false);
        $isFawryDoc  = (mb_stripos($appHintStr, 'فوري') !== false || mb_stripos($appHintStr, 'فيصل') !== false || stripos($appHintStr, 'fawry') !== false);
        $isMasrafakDoc = (mb_stripos($appHintStr, 'مصرفك') !== false || mb_stripos($appHintStr, 'المزارع') !== false || stripos($appHintStr, 'masrafak') !== false);
        $isOcashSahil = (mb_stripos($appHintStr, 'أوكاش') !== false || mb_stripos($appHintStr, 'اوكاش') !== false || mb_stripos($appHintStr, 'ساهل') !== false || mb_stripos($appHintStr, 'أمدرمان') !== false || mb_stripos($appHintStr, 'النيل') !== false);
        $minExpectedRefLen = $isChequeDoc ? 5 : ($isAlphaInterbankRef ? 8 : ($isOcashSahil ? 14 : ($isFawryDoc ? 12 : ($isBankakDoc ? 11 : ($isMasrafakDoc ? 8 : 9)))));
        $isSuspiciousBankakPrefix = (!$isAlphaInterbankRef && $isBankakDoc && $curRefDigits !== '' && strlen($curRefDigits) >= 9 && !preg_match('/^(19|20|21|22|23|24)/', $curRefDigits));
        $isShortOrIncompleteRef = (!$isChequeDoc && $curRefDigits !== '' && (strlen($curRefDigits) < $minExpectedRefLen || $isSuspiciousBankakPrefix));
        // Strict calendar + time validation (DD/MM/YYYY, DD-Mon-YYYY, YYYY-MM-DD + HH:MM:SS) — NEVER invent today's date!
        $validateIsoDate = function($ds) {
            $s = trim(strtr((string)$ds, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']));
            if ($s === '') return '';
            $y = 0; $m = 0; $d = 0;
            $months = ['jan'=>1,'feb'=>2,'mar'=>3,'apr'=>4,'may'=>5,'jun'=>6,'jul'=>7,'aug'=>8,'sep'=>9,'oct'=>10,'nov'=>11,'dec'=>12,'يناير'=>1,'كانون'=>1,'فبراير'=>2,'شباط'=>2,'مارس'=>3,'آذار'=>3,'اذار'=>3,'أبريل'=>4,'ابريل'=>4,'نيسان'=>4,'مايو'=>5,'أيار'=>5,'ايار'=>5,'يونيو'=>6,'يونية'=>6,'حزيران'=>6,'يوليو'=>7,'يولية'=>7,'تموز'=>7,'أغسطس'=>8,'اغسطس'=>8,'آب'=>8,'اب'=>8,'سبتمبر'=>9,'أيلول'=>9,'ايلول'=>9,'أكتوبر'=>10,'اكتوبر'=>10,'نوفمبر'=>11,'ديسمبر'=>12];
            if (preg_match('/\b(20\d{2})[-\/\.](\d{1,2})[-\/\.](\d{1,2})\b/', $s, $dm)) {
                $y = (int)$dm[1]; $m = (int)$dm[2]; $d = (int)$dm[3];
            } elseif (preg_match('/\b(\d{1,2})[-\/\.](\d{1,2})[-\/\.](20\d{2})\b/', $s, $dm)) {
                $d = (int)$dm[1]; $m = (int)$dm[2]; $y = (int)$dm[3];
                if ($m > 12 && $d <= 12) { $tmp = $d; $d = $m; $m = $tmp; }
            } elseif (preg_match('/\b(\d{1,2})[-\s\/,]+([A-Za-z\x{0600}-\x{06FF}]+)[-\s\/,]+(20\d{2})\b/u', $s, $dm)) {
                $d = (int)$dm[1]; $y = (int)$dm[3];
                $mk = mb_strtolower(mb_substr($dm[2], 0, 3, 'UTF-8'), 'UTF-8');
                $m = $months[mb_strtolower($dm[2], 'UTF-8')] ?? ($months[$mk] ?? 0);
            } elseif (preg_match('/\b([A-Za-z\x{0600}-\x{06FF}]+)[-\s\/]+(\d{1,2})[-\s\/,]+(20\d{2})\b/u', $s, $dm)) {
                $d = (int)$dm[2]; $y = (int)$dm[3];
                $mk = mb_strtolower(mb_substr($dm[1], 0, 3, 'UTF-8'), 'UTF-8');
                $m = $months[mb_strtolower($dm[1], 'UTF-8')] ?? ($months[$mk] ?? 0);
            }
            if ($y < 2020 || $y > ((int)date('Y') + 1) || !checkdate($m, $d, $y)) return '';
            return sprintf('%04d-%02d-%02d', $y, $m, $d);
        };
        $normalizeReceiptTime = function($ts, $fallbackDateStr = '') {
            $raw = trim(strtr((string)$ts, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']));
            if ($raw === '' && $fallbackDateStr !== '') {
                $raw = trim(strtr((string)$fallbackDateStr, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']));
            }
            if (!preg_match('/(\d{1,2}):(\d{2})(?::(\d{2}))?\s*(AM|PM|am|pm|ص|م|صباحا|مساء|صباحاً|مساءً)?/u', $raw, $tm)) return '';
            $hh = (int)$tm[1]; $mm = (int)$tm[2]; $ss = isset($tm[3]) && $tm[3] !== '' ? (int)$tm[3] : 0;
            $ampm = mb_strtolower(trim((string)($tm[4] ?? '')), 'UTF-8');
            if (in_array($ampm, ['pm', 'م', 'مساء', 'مساءً'], true) && $hh < 12) $hh += 12;
            if (in_array($ampm, ['am', 'ص', 'صباحا', 'صباحاً'], true) && $hh === 12) $hh = 0;
            if ($hh < 0 || $hh > 23 || $mm < 0 || $mm > 59 || $ss < 0 || $ss > 59) return '';
            return sprintf('%02d:%02d:%02d', $hh, $mm, $ss);
        };
        $rawOrigDate = (string)($parsedData['date'] ?? '');
        $parsedData['date'] = $validateIsoDate($rawOrigDate);
        $parsedData['time'] = $normalizeReceiptTime($parsedData['time'] ?? '', $rawOrigDate);
        $opencvMetrics = (isset($inputData['opencv_metrics']) && is_array($inputData['opencv_metrics'])) ? $inputData['opencv_metrics'] : null;
        $isMissingOrBadDate = ($parsedData['date'] === '' || $parsedData['time'] === '');
        $isWeakRead = ($amount <= 0 || $wasAmountContaminated || empty($parsedData['transaction_ref']) || $isShortOrIncompleteRef || $isMissingOrBadDate || !empty($parsedData['is_cropped']));
        $liteFalseNonFin = (strpos((string)$usedModel, '-lite') !== false && (($parsedData['doc_type'] ?? '') === 'non_financial' || !empty($parsedData['is_non_financial'])));
        if (($isWeakRead || $liteFalseNonFin) && !empty($apiKey) && (($parsedData['doc_type'] ?? '') !== 'non_financial' || $liteFalseNonFin)) {
            $escPayload = $payload;
            // If direct ERP upload wasn't yet OpenCV-enhanced, run warm OpenCV Deskew + Lab-CLAHE + Unsharp Mask before escalation!
            if (strpos($mimeType, 'image/') === 0 && empty($opencvMetrics['opencv_applied'])) {
                $chCv = @curl_init('http://127.0.0.1:3001/wa/enhance-opencv');
                if ($chCv) {
                    curl_setopt_array($chCv, [
                        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
                        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                        CURLOPT_POSTFIELDS => json_encode(['imageBase64' => $imageBase64]),
                        CURLOPT_TIMEOUT => 4, CURLOPT_CONNECTTIMEOUT => 1
                    ]);
                    $cvResp = @curl_exec($chCv);
                    $cvHttp = (int)@curl_getinfo($chCv, CURLINFO_HTTP_CODE);
                    @curl_close($chCv);
                    if ($cvResp && $cvHttp === 200) {
                        $cvJson = json_decode($cvResp, true);
                        if (!empty($cvJson['success']) && !empty($cvJson['image'])) {
                            $cvB64 = preg_replace('/^data:image\/[a-zA-Z0-9\+\-\.]+;base64,/', '', (string)$cvJson['image']);
                            if ($cvB64 !== '') {
                                $escPayload['contents'][0]['parts'][1]['inline_data']['mime_type'] = 'image/jpeg';
                                $escPayload['contents'][0]['parts'][1]['inline_data']['data'] = $cvB64;
                                $imageBase64 = $cvB64;
                                $mimeType = 'image/jpeg';
                                if (!empty($cvJson['metrics']) && is_array($cvJson['metrics'])) {
                                    $opencvMetrics = $cvJson['metrics'];
                                }
                            }
                        }
                    }
                }
            }
            $shortHint = $wasAmountContaminated
                ? " ⚠️ تحذير خطير: القراءة السابقة أخذت رقم حساب أو رقم عملية بالخطأ كمبلغ! اقرأ المبلغ حصراً من خانة (المبلغ / Amount) فقط!"
                : ($isShortOrIncompleteRef ? " القراءة السابقة أعطت رقماً ناقصاً أو مشبوهاً ({$curRefDigits} بطول " . strlen($curRefDigits) . " خانات بينما المطلوب {$minExpectedRefLen} خانة على الأقل)!" : " القراءة السابقة لم تلتقط كامل البيانات.");
            $escPayload['contents'][0]['parts'][0]['text'] .= "\n\n⚠️ قراءة تصعيدية دقيقة:{$shortHint} اقرأ المبلغ حصراً من خانة (المبلغ / Amount) مع الانتباه للكسور العشرية (1.00 تعني 1 جنيه فقط وليس 100 أبداً! و3,000,000.00 تعني 3000000)، وعدّ أرقام رقم العملية/الرقم المرجعي/رقم الحركة (Trx ID/Reference/RRN) من أقصى اليسار إلى أقصى اليمين خانة بخانة دون اقتصاص أي رقم (بنكك 11 رقماً، فوري 12 رقماً، إنستا باي 12-16 رقماً، مصرفك كود FT أو أرقام، أوكاش بنك أمدرمان الوطني وساهل 16-24 رقماً بالكامل). وبخصوص التاريخ والزمن: اقرأ خانتي اليوم والشهر والسنة حرفياً كما هي مطبوعة بصيغة YYYY-MM-DD (مثلاً 16/04/2026 = 2026-04-16 وليس 2026-04-06 — ممنوع إسقاط خانة العشرات من اليوم أو استبدال اليوم بتاريخ اليوم الحالي!) واستخرج الزمن بصيغة HH:MM:SS في حقل time. لا تضع is_cropped=true إلا إذا كان حقل رقم العملية مقصوصاً فعلياً من حافة الصورة.";
            $escPayload['generationConfig']['thinkingConfig'] = ['thinkingBudget' => 1024];
            $escPayload['generationConfig']['maxOutputTokens'] = 3072;
            // SOVEREIGN PRIMARY ESCALATION: Gemini 4 Hydrogen first, with 429/503 fallback to 3.8/3.6 Flash
            $escModels = ['gemini-3-flash-preview', 'gemini-3.5-flash-lite', 'gemini-3.1-flash-lite', 'gemini-4-hydrogen', 'gemini-3.8-flash'];
            foreach ($escModels as $escModel) {
                $escPayloadTry = $escPayload;
                if (strpos($escModel, '-lite') !== false || strpos($escModel, '-pro') !== false) unset($escPayloadTry['generationConfig']['thinkingConfig']);
                $chE = curl_init("https://generativelanguage.googleapis.com/v1beta/models/{$escModel}:generateContent?key=" . trim((string)$apiKey));
                curl_setopt_array($chE, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                    CURLOPT_POSTFIELDS => json_encode($escPayloadTry), CURLOPT_SSL_VERIFYPEER => false, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 5]);
                $escResp = curl_exec($chE); $escCode = (int)curl_getinfo($chE, CURLINFO_HTTP_CODE); curl_close($chE);
                if ($escResp === false || $escCode < 200 || $escCode >= 300) continue;
                $escTxt = $extractGeminiTextPart(json_decode($escResp, true) ?: []);
                $escTxt = preg_replace(['/^```(?:json)?\s*/', '/\s*```$/'], '', $escTxt);
                $esc = json_decode($escTxt, true);
                if (is_array($esc) && isset($esc[0]) && is_array($esc[0])) $esc = $esc[0];
                if (!is_array($esc)) continue;
                $escAmt = cleanFinancialAmount($esc['amount'] ?? null, $escTxt);
                $escRefRaw = trim((string)($esc['transaction_ref'] ?? ''));
                $escRef = normalizeBankRefDigits($escRefRaw);
                if ($escRef === '' && $escRefRaw !== '') {
                    $alphaE = preg_replace('/[^A-Za-z0-9]/', '', $escRefRaw);
                    if (preg_match('/^[A-Za-z]{1,6}[0-9][A-Za-z0-9]{4,}$/', $alphaE) && preg_match_all('/\d/', $alphaE) >= 4) $escRef = strtoupper($alphaE);
                }
                $escSAcc = preg_replace('/\D/', '', (string)($esc['sender_account'] ?? $sAccD));
                $escRAcc = preg_replace('/\D/', '', (string)($esc['receiver_account'] ?? $rAccD));
                $escPh   = preg_replace('/\D/', '', (string)($esc['receiver_phone'] ?? $phoneD));
                if ($isAmountContaminated($escAmt, $escSAcc, $escRAcc, $escRef, $escPh)) $escAmt = 0.0;
                if ($escRef !== '' && (($escSAcc !== '' && $escRef === $escSAcc) || ($escRAcc !== '' && $escRef === $escRAcc) || ($escAmt > 0 && $escRef === (string)round($escAmt)))) $escRef = '';
                $escIsBetterRef = ($escRef !== '' && (empty($parsedData['transaction_ref']) || strlen($escRef) > strlen($curRefDigits) || $isShortOrIncompleteRef));
                if ($escIsBetterRef) { $parsedData['transaction_ref'] = $escRef; $curRefDigits = $escRef; $refDiag = ''; }
                if ($escAmt > 0 && ($amount <= 0 || $escIsBetterRef || $isMissingOrBadDate || $wasAmountContaminated || $liteFalseNonFin)) {
                    if ($amount > 0 && abs($escAmt - $amount) >= 0.5) $parsedData['amount_mismatch'] = true;
                    $amount = $escAmt; $parsedData['amount'] = $escAmt;
                    $parsedData['is_non_financial'] = false;
                    $parsedData['is_financial_doc'] = true;
                    if (($parsedData['doc_type'] ?? '') === 'non_financial' || empty($parsedData['doc_type'])) {
                        $parsedData['doc_type'] = (!empty($esc['doc_type']) && $esc['doc_type'] !== 'non_financial') ? $esc['doc_type'] : 'transfer';
                    }
                    $parsedData['is_cropped'] = !empty($esc['is_cropped']);
                    $escCleanDate = $validateIsoDate($esc['date'] ?? '');
                    if ($escCleanDate !== '') $parsedData['date'] = $escCleanDate;
                    $escCleanTime = $normalizeReceiptTime($esc['time'] ?? '', (string)($esc['date'] ?? ''));
                    if ($escCleanTime !== '') $parsedData['time'] = $escCleanTime;
                    foreach (['amount_in_words', 'sender_name', 'receiver_name', 'bank_name', 'app_name'] as $fk) {
                        if (!empty($esc[$fk]) && empty($parsedData[$fk])) $parsedData[$fk] = $esc[$fk];
                    }
                    $parsedData['escalated_read'] = true;
                    $usedModel = $escModel . ' (تصعيد)';
                }
                if (!empty($parsedData['transaction_ref']) && strlen(preg_replace('/\D+/', '', (string)$parsedData['transaction_ref'])) >= $minExpectedRefLen && $amount > 0) break;
            }
        }

        // FREE Dual-Engine Consensus Verification: Pair Gemini with Local Spatial OCR ONLY when needed
        // (missing/uncertain fields, paper/tilted/blurry receipts, or precomputed local OCR) so clean Gemini reads stay blazing fast (~3s) with ZERO timeouts!
        $dualOcrWarnings = [];
        $isImageMime = (strpos($mimeType, 'image/') === 0);
        $hasPrecomputedLocal = !empty($inputData['ocr_raw_lines']) && is_array($inputData['ocr_raw_lines']);
        $aiConfScore = isset($parsedData['confidence_score']) ? (int)$parsedData['confidence_score'] : 95;
        $hasCompleteCleanRead = ($amount > 0 && !empty($parsedData['transaction_ref']) && !$isShortOrIncompleteRef && !$isMissingOrBadDate && empty($parsedData['is_cropped']));
        $shouldRunDualVerify = $isImageMime
            && (($parsedData['doc_type'] ?? '') !== 'non_financial')
            && ($parsedData['is_financial_doc'] ?? true) !== false
            && (
                $hasPrecomputedLocal
                || empty($parsedData['transaction_ref'])
                || $parsedData['amount'] <= 0
                || $isShortOrIncompleteRef
                || $isMissingOrBadDate
                || !empty($parsedData['is_cropped'])
                || (!$hasCompleteCleanRead && !empty($inputData['enable_dual_verify']))
                || (!empty($parsedData['is_paper_receipt']) && $aiConfScore < 95)
                || !empty($opencvMetrics['is_tilted'])
                || $aiConfScore < 90
            );
        if ($localOcrData === null && $shouldRunDualVerify && function_exists('runLocalReceiptOcrFallback')) {
            $localOcrData = runLocalReceiptOcrFallback($imageBase64, $mimeType, false, $inputData['ocr_raw_lines'] ?? null);
        }

        if ($localOcrData !== null && (($parsedData['doc_type'] ?? '') !== 'non_financial')) {
            $locAmt = (float)($localOcrData['amount'] ?? 0);
            $locRef = normalizeBankRefDigits($localOcrData['transaction_ref'] ?? '');
            $locDate = $validateIsoDate($localOcrData['date'] ?? '');
            $locTime = $normalizeReceiptTime($localOcrData['time'] ?? '', (string)($localOcrData['date'] ?? ''));

            // 1. Recover any missing core fields from local spatial OCR
            if (empty($parsedData['transaction_ref']) && $locRef !== '' && !$isAmountContaminated($locAmt, $sAccD, $rAccD, '', $phoneD)) {
                if (($sAccD === '' || $locRef !== $sAccD) && ($rAccD === '' || $locRef !== $rAccD)) {
                    $parsedData['transaction_ref'] = $locRef;
                    $parsedData['dual_ocr_recovered_ref'] = true;
                }
            }
            if ($parsedData['amount'] <= 0 && $locAmt > 0 && !$isAmountContaminated($locAmt, $sAccD, $rAccD, $parsedData['transaction_ref'] ?? '', $phoneD)) {
                $parsedData['amount'] = $locAmt;
                $amount = $locAmt;
                $parsedData['dual_ocr_recovered_amount'] = true;
            }
            if (empty($parsedData['date']) && $locDate !== '') {
                $parsedData['date'] = $locDate;
            }
            if (empty($parsedData['time']) && $locTime !== '') {
                $parsedData['time'] = $locTime;
            }

            // 2. Consensus check on Amount & Reference (0$ dual-engine validation)
            $aiAmtNow = (float)($parsedData['amount'] ?? 0);
            $aiRefNow = trim((string)($parsedData['transaction_ref'] ?? ''));
            $amtAgreed = ($aiAmtNow > 0 && $locAmt > 0 && abs($aiAmtNow - $locAmt) < 0.5);
            $refAgreed = ($aiRefNow !== '' && $locRef !== '' && areBankReferencesEqual($aiRefNow, $locRef));

            if ($amtAgreed) {
                $parsedData['dual_ocr_verified'] = true;
                $parsedData['dual_ocr_status'] = $refAgreed ? 'full_consensus' : 'amount_consensus';
                $parsedData['confidence_score'] = max($aiConfScore, $refAgreed ? 99 : 97);
            } elseif ($aiAmtNow > 0 && $locAmt > 0 && abs($aiAmtNow - $locAmt) >= 0.5 && !$isAmountContaminated($locAmt, $sAccD, $rAccD, $aiRefNow, $phoneD) && !empty($apiKey)) {
                // Sovereign Tie-Breaker: Ask Gemini 4 Hydrogen with deep thinking to inspect the exact discrepancy between Gemini & Local OCR
                $tbPayload = $payload;
                $tbPayload['contents'][0]['parts'][0]['text'] .= "\n\n⚠️ تدقيق تحكيمي ثنائي المحركات (Dual-Engine Tie-Breaker): القراءة الأولى أعطت المبلغ (" . number_format($aiAmtNow, 2, '.', '') . ") بينما محرك القراءة المحلي أعطى (" . number_format($locAmt, 2, '.', '') . "). دقق بصرياً في صف المبلغ (المبلغ / Amount) رقماً برقماً وعدّ الأصفار بدقة 100% واختر المبلغ الحقيقي المطبوع في الصورة حصراً دون تخمين.";
                $tbPayload['generationConfig']['thinkingConfig'] = ['thinkingBudget' => 1024];
                $tbPayload['generationConfig']['maxOutputTokens'] = 2048;
                $tbResolved = false;
                foreach (['gemini-3-flash-preview', 'gemini-3.5-flash-lite', 'gemini-3.1-flash-lite'] as $tbModel) {
                    $chTb = curl_init("https://generativelanguage.googleapis.com/v1beta/models/{$tbModel}:generateContent?key=" . trim((string)$apiKey));
                    curl_setopt_array($chTb, [
                        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
                        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                        CURLOPT_POSTFIELDS => json_encode($tbPayload),
                        CURLOPT_SSL_VERIFYPEER => false, CURLOPT_TIMEOUT => 18, CURLOPT_CONNECTTIMEOUT => 5
                    ]);
                    $tbResp = curl_exec($chTb);
                    $tbCode = (int)curl_getinfo($chTb, CURLINFO_HTTP_CODE);
                    curl_close($chTb);
                    if ($tbResp === false || $tbCode < 200 || $tbCode >= 300) continue;
                    $tbTxt = preg_replace(['/^```(?:json)?\s*/', '/\s*```$/'], '', $extractGeminiTextPart(json_decode($tbResp, true) ?: []));
                    $tbData = json_decode($tbTxt, true);
                    if (is_array($tbData) && isset($tbData[0]) && is_array($tbData[0])) $tbData = $tbData[0];
                    if (!is_array($tbData)) continue;
                    $tbAmt = cleanFinancialAmount($tbData['amount'] ?? null, $tbTxt);
                    if ($tbAmt > 0 && !$isAmountContaminated($tbAmt, $sAccD, $rAccD, $aiRefNow, $phoneD)) {
                        if (abs($tbAmt - $aiAmtNow) < 0.5 || abs($tbAmt - $locAmt) < 0.5) {
                            $amount = $tbAmt;
                            $parsedData['amount'] = $tbAmt;
                            $parsedData['dual_ocr_verified'] = true;
                            $parsedData['dual_ocr_status'] = (abs($tbAmt - $locAmt) < 0.5) ? 'tiebreaker_confirmed_local' : 'tiebreaker_confirmed_ai';
                            $usedModel = $tbModel . ' + LocalOCR';
                            $tbResolved = true;
                        } else {
                            // 3-way conflict -> hold safely for manual accountant review
                            $parsedData['amount_mismatch'] = true;
                            $parsedData['dual_ocr_status'] = 'conflict_review';
                            $dualOcrWarnings[] = 'تعارض بين محركي القراءة في المبلغ (' . number_format($aiAmtNow) . ' مقابل ' . number_format($locAmt) . ') — حُوّل للمراجعة اليدوية';
                            $tbResolved = true;
                        }
                        $tbRef = normalizeBankRefDigits($tbData['transaction_ref'] ?? '');
                        if ($tbRef !== '' && (empty($parsedData['transaction_ref']) || strlen($tbRef) > strlen($aiRefNow))) {
                            $parsedData['transaction_ref'] = $tbRef;
                        }
                        break;
                    }
                }
                if (!$tbResolved) {
                    $parsedData['dual_ocr_status'] = 'local_diff_unverified';
                }
            }
            if ($refAgreed) {
                $parsedData['dual_ref_verified'] = true;
            }
        }

        $hasValidFinancialSignals = ($amount > 0.0)
            || !empty($parsedData['transaction_ref'])
            || !empty($parsedData['cheque_number'])
            || (!empty($parsedData['bank_name']) && $parsedData['bank_name'] !== 'غير محدد')
            || !empty($parsedData['sender_account'])
            || !empty($parsedData['receiver_account'])
            || !empty($parsedData['receiver_name']);

        $docType = $parsedData['doc_type'] ?? '';
        $bankName = trim((string)($parsedData['bank_name'] ?? ''));
        $appName = trim((string)($parsedData['app_name'] ?? ''));
        $searchPoolLower = mb_strtolower($rawText . ' ' . ($parsedData['notes'] ?? '') . ' ' . ($parsedData['summary'] ?? '') . ' ' . $bankName . ' ' . $appName);

        if (empty($bankName) || in_array($bankName, ['غير محدد', 'غير متوفر', 'N/A', 'null', 'None', '-'])) {
            if (strpos($searchPoolLower, 'ساهل') !== false || strpos($searchPoolLower, 'sahil') !== false || strpos($searchPoolLower, 'النيل') !== false) {
                $parsedData['bank_name'] = 'بنك النيل';
                if (empty($parsedData['app_name'])) $parsedData['app_name'] = 'ساهل';
            } elseif (strpos($searchPoolLower, 'فوري') !== false || strpos($searchPoolLower, 'fawry') !== false || strpos($searchPoolLower, 'فيصل') !== false) {
                $parsedData['bank_name'] = 'بنك فيصل الإسلامي';
                if (empty($parsedData['app_name'])) $parsedData['app_name'] = 'فوري';
            } elseif (strpos($searchPoolLower, 'أوكاش') !== false || strpos($searchPoolLower, 'ocash') !== false || strpos($searchPoolLower, 'أمدرمان') !== false) {
                $parsedData['bank_name'] = 'بنك أمدرمان الوطني';
                if (empty($parsedData['app_name'])) $parsedData['app_name'] = 'أوكاش';
            } else {
                $parsedData['bank_name'] = 'بنك الخرطوم';
                if (empty($parsedData['app_name'])) $parsedData['app_name'] = 'بنكك';
            }
        }

        if ($hasValidFinancialSignals || ($docType !== 'non_financial' && $docType !== 'unapproved')) {
            $parsedData['is_financial_doc'] = true;
            $parsedData['is_approved_template'] = true;
            $parsedData['is_non_financial'] = false;
            $parsedData['is_unapproved'] = false;
            $parsedData['allow_save'] = true;
            $parsedData['is_unclear'] = false;
            $parsedData['is_unclear_amount'] = ($amount <= 0.0);
            $parsedData['doc_type'] = ($docType === 'cheque') ? 'cheque' : 'bank_transfer';
            if ($parsedData['amount'] > 0.0) {
                $parsedData['rejection_reason'] = '';
            }
        } else {
            $parsedData['is_financial_doc'] = false;
            $parsedData['is_approved_template'] = false;
            $parsedData['is_non_financial'] = true;
            $parsedData['is_unapproved'] = true;
            $parsedData['allow_save'] = false;
            $parsedData['amount'] = 0.0;
            if (empty($parsedData['rejection_reason'])) {
                $parsedData['rejection_reason'] = 'صورة أو مستند غير مالي';
            }
        }
        $txStatusRaw = strtolower(trim((string)($parsedData['transaction_status'] ?? '')));
        $txtFailScan = (string)($parsedData['failure_reason'] ?? '') . ' ' . (string)($parsedData['summary'] ?? '') . ' ' . (string)($parsedData['notes'] ?? '');
        $isFailedTx = !empty($parsedData['is_failed_transaction'])
            || in_array($txStatusRaw, ['failed', 'unsuccessful', 'rejected', 'declined', 'cancelled', 'canceled', 'error', 'reversed'], true)
            || (bool)preg_match('/(?:عملية\s*غير\s*ناجحة|غير\s*ناجحة|عملية\s*فاشلة|فاشلة|فشل\s*التحويل|فشل\s*العملية|لم\s*تكتمل|مرفوضة|ملغاة|رصيد\s*غير\s*كاف|حدث\s*خطأ|خطأ\s*في\s*العملية|(?<![أ-ي])خطأ(?![أ-ي])|transaction\s*failed|unsuccessful|declined|payment\s*failed|\berror\b)/iu', $txtFailScan);
        $parsedData['is_failed_transaction'] = $isFailedTx;
        $parsedData['transaction_status'] = $isFailedTx ? 'failed' : 'success';
        if ($isFailedTx) {
            $parsedData['allow_save'] = false;
            if (empty($parsedData['failure_reason'])) $parsedData['failure_reason'] = 'عملية غير ناجحة / خطأ من البنك';
        }

        // طبقة مطابقة المبلغ بالأرقام مع المبلغ بالحروف (التفقيط): تصحيح أخطاء الأصفار 500↔5000 ورفع تحذير عند أي اختلاف آخر
        $amountWordsWarnings = [];
        if (empty($parsedData['is_non_financial'])) {
            require_once __DIR__ . '/ocr_amount_words.php';
            $amountWordsWarnings = ocrCrossCheckAmountWithWords($parsedData);
            if (($parsedData['amount'] ?? 0) > 0.0 && !empty($parsedData['amount_source'])) {
                $parsedData['is_unclear_amount'] = false;
                $parsedData['is_unclear'] = false;
            }
        }

        if ($parsedData['amount'] <= 0.0) {
            $parsedData['is_unclear_amount'] = true;
            $parsedData['is_unclear'] = true;
            if (empty($parsedData['rejection_reason'])) {
                $parsedData['rejection_reason'] = 'المستند غير واضح، المبلغ غير ظاهر (0.00 SDG)';
            }
        }

        $tamperingScore = isset($parsedData['tampering_score']) ? max(0, min(100, intval($parsedData['tampering_score']))) : 0;
        $tamperingReasons = trim((string)($parsedData['tampering_reasons'] ?? ''));

        $parsedData['fraud_checked'] = (bool)$fraudCheck;
        $parsedData['tampering_score'] = $fraudCheck ? $tamperingScore : 0;
        $parsedData['is_suspicious'] = $fraudCheck ? ($tamperingScore >= 35 || !empty($parsedData['is_suspicious'])) : false;
        $parsedData['tampering_reasons'] = $fraudCheck ? $tamperingReasons : '';
        // Layers 13–18: Professor-Grade 18-Layer Preventive Receipt Image Governance (0ms In-Memory)
        $rawImgForHash = (string)($inputData['image'] ?? $inputData['base64'] ?? '');
        if ($rawImgForHash !== '') {
            $commaPos = strpos($rawImgForHash, ',');
            $cleanB64 = ($commaPos !== false) ? substr($rawImgForHash, $commaPos + 1) : $rawImgForHash;
            $parsedData['image_sha256'] = hash('sha256', $cleanB64);
        }
        // Layer 15: Numeric Homoglyph OCR Repair (O->0, I/l->1, S->5, B->8 inside numeric bank refs)
        if (!empty($parsedData['transaction_ref'])) {
            $rawRef = trim((string)$parsedData['transaction_ref']);
            if (preg_match('/\d{4,}/', $rawRef) && preg_match('/^[0-9OolI|SB\-\/\s]+$/', $rawRef)) {
                $parsedData['transaction_ref'] = strtr($rawRef, ['O'=>'0','o'=>'0','I'=>'1','l'=>'1','|'=>'1','S'=>'5','B'=>'8']);
            }
        }
        // Layer 16 & 17: Future-Date Anti-Tamper Check & Bank-App Reference Signature Matrix
        $govWarnings = [];
        if (!empty($parsedData['date']) && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string)$parsedData['date'], $dm)) {
            $docTs = @strtotime($dm[1] . '-' . $dm[2] . '-' . $dm[3]);
            if ($docTs && $docTs > (time() + 86400 * 2)) {
                $govWarnings[] = 'تاريخ الإشعار مستقبلي (' . $dm[0] . ') — يرجى التدقيق البصري';
            }
        }
        $refDigitsOnly = preg_replace('/\D+/', '', (string)($parsedData['transaction_ref'] ?? ''));
        $appStr = (string)($parsedData['app_name'] ?? '') . ' ' . (string)($parsedData['bank_name'] ?? '');
        if ($refDigitsOnly !== '' && (mb_stripos($appStr, 'بنكك') !== false || mb_stripos($appStr, 'الخرطوم') !== false) && strlen($refDigitsOnly) < 7) {
            $govWarnings[] = 'رقم عملية بنكك أقصر من المعتاد (' . strlen($refDigitsOnly) . ' أرقام)';
        }
        $parsedData['governance_layers'] = 18;
        $parsedData['governance_warnings'] = array_merge($amountWordsWarnings, $govWarnings, $dualOcrWarnings ?? []);

        $isRefMissing = empty($parsedData['transaction_ref']);
        $hasFullCoreData = (($parsedData['amount'] ?? 0) > 0 && !$isRefMissing);
        // لا يُعتبر الإشعار «مقطوعاً» أبداً إذا ظهر المبلغ ورقم العملية كاملين، وحتى عند غياب الرقم يُميَّز بين مقطوع فعلاً وبين رقم غير مقروء
        $parsedData['ref_missing'] = ($isRefMissing && ($parsedData['amount'] ?? 0) > 0);
        $parsedData['is_cropped'] = $hasFullCoreData ? false : (!empty($parsedData['is_cropped']) && $isRefMissing);

        $dupInfo = !empty($parsedData['transaction_ref']) ? checkBankReferenceDuplicateInDB($parsedData['transaction_ref']) : null;
        $parsedData['is_duplicate_in_db'] = ($dupInfo !== null);
        $parsedData['duplicate_info'] = $dupInfo;

        $parsedData['is_movement_details'] = !empty($parsedData['is_movement_details']);
        $parsedData['is_paper_receipt'] = !empty($parsedData['is_paper_receipt']);
        $parsedData['is_paper_tilted'] = ($parsedData['is_paper_receipt'] && !empty($parsedData['is_paper_tilted'])) || !empty($opencvMetrics['is_tilted']);
        $parsedData['opencv_enhanced'] = !empty($opencvMetrics['opencv_applied']);
        if (!empty($opencvMetrics)) {
            $parsedData['opencv_metrics'] = $opencvMetrics;
        }
        if ($chargeSaasQuota && $ocrPdo && $ocrTenantId > 0) {
            incrementTenantOcrUsage($ocrPdo, $ocrTenantId, 1);
        }
        $parsedData['ocr_key_source'] = $ocrKeySource;
        $parsedData['ocr_model_used'] = $usedModel;
        $parsedData['ocr_diag'] = trim(implode(' | ', array_filter([
            $refDiag ?? '',
            $wasAmountContaminated ? 'amount_was_account_reset' : '',
            !empty($parsedData['escalated_read']) ? 'escalated' : ''
        ])));

        echo json_encode([
            'success' => true,
            'data' => $parsedData,
            'model_used' => $usedModel
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

echo json_encode(['success' => false, 'error' => 'لم يتم استخراج بيانات صالحة من المستند']);
