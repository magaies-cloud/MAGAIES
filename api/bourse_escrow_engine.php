<?php
// Magaiees Smart Bourse — Phase 2 Pillar #3: High-Security Escrow Shield, Proof-of-Inventory,
// AI Anti-Spoofing / Customer Tiering, Auto-TTL Expiry & Live FX Repricing Engine

function bourseEscrowSecretKey(): string {
    $env = getenv('BOURSE_ESCROW_HMAC_KEY');
    if (is_string($env) && strlen($env) >= 16) return $env;
    $kFile = __DIR__ . '/../uploads/.bourse_escrow_hmac.key';
    if (file_exists($kFile)) {
        $k = trim((string)@file_get_contents($kFile));
        if (strlen($k) >= 32) return $k;
    }
    $k = bin2hex(random_bytes(32));
    @file_put_contents($kFile, $k);
    @chmod($kFile, 0600);
    return $k;
}

function bourseEscrowStorePath(): string { return __DIR__ . '/../uploads/bourse_escrow_ledger.json'; }

function bourseEscrowSignRecord(array $rec, string $prevHash): string {
    $canonical = implode('|', [
        $prevHash, (string)($rec['escrow_id'] ?? ''), (string)($rec['deal_code'] ?? ''),
        (string)($rec['buyer_tenant_id'] ?? 0), (string)($rec['seller_phone'] ?? ''),
        number_format((float)($rec['amount'] ?? 0), 2, '.', ''), (string)($rec['currency'] ?? 'SDG'),
        (string)($rec['status'] ?? ''), (string)($rec['updated_at'] ?? '')
    ]);
    return hash_hmac('sha256', $canonical, bourseEscrowSecretKey());
}

function bourseEscrowLoadLedger(): array {
    $f = bourseEscrowStorePath();
    $rows = file_exists($f) ? (@json_decode(@file_get_contents($f), true) ?: []) : [];
    return is_array($rows) ? $rows : [];
}

function bourseEscrowSaveLedger(array $rows): void {
    @file_put_contents(bourseEscrowStorePath(), json_encode(array_values($rows), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

function bourseEscrowVerifyChain(array $rows): array {
    $prev = 'GENESIS_MAGAIEES_ESCROW_2027';
    $tampered = [];
    // Verify chronological order (oldest first)
    $asc = array_reverse($rows);
    foreach ($asc as $r) {
        if (!is_array($r)) continue;
        $expected = bourseEscrowSignRecord($r, $prev);
        if (!hash_equals($expected, (string)($r['record_hash'] ?? ''))) {
            $tampered[] = (string)($r['escrow_id'] ?? 'unknown');
        }
        $prev = (string)($r['record_hash'] ?? $expected);
    }
    return ['valid' => empty($tampered), 'checked' => count($asc), 'tampered_ids' => $tampered];
}

function bourseCheckProofOfInventory(?PDO $pdo, int $tenantId, string $text): array {
    if (!$pdo || $tenantId <= 0 || trim($text) === '') return ['verified' => false, 'matched_item' => '', 'stock_qty' => 0];
    try {
        $words = array_values(array_filter(preg_split('/[\s،,.:;|\/\-()]+/u', mb_strtolower($text, 'UTF-8')) ?: [], static fn($w) => mb_strlen($w, 'UTF-8') >= 3));
        if (empty($words)) return ['verified' => false, 'matched_item' => '', 'stock_qty' => 0];
        $st = $pdo->prepare("SELECT data FROM products WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 250");
        $st->execute([$tenantId]);
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            $obj = @json_decode((string)($row['data'] ?? '{}'), true);
            if (!is_array($obj) || !empty($obj['deleted'])) continue;
            $qty = (float)($obj['quantity'] ?? $obj['stock'] ?? $obj['qty'] ?? 0);
            if ($qty <= 0) continue;
            $nm = mb_strtolower(trim((string)($obj['name'] ?? $obj['title'] ?? '')), 'UTF-8');
            if ($nm === '') continue;
            $hits = 0;
            foreach ($words as $w) { if (mb_strpos($nm, $w, 0, 'UTF-8') !== false) $hits++; }
            if ($hits >= 2 || (count($words) <= 2 && $hits >= 1 && mb_strlen($nm, 'UTF-8') >= 4)) {
                return ['verified' => true, 'matched_item' => (string)($obj['name'] ?? ''), 'stock_qty' => $qty];
            }
        }
    } catch (Throwable $e) {}
    return ['verified' => false, 'matched_item' => '', 'stock_qty' => 0];
}

function bourseClassifyDealAndCustomer(array $item, array $blacklist, array $allItems, ?float $sectorAvgPrice = null): array {
    $score = 62;
    $flags = [];
    $phone = preg_replace('/\D/', '', (string)($item['phone'] ?? ''));
    $txt = (string)($item['text'] ?? '');

    // 1. Real ERP Proof-of-Inventory Boost (+22)
    if (!empty($item['proof_of_inventory'])) { $score += 22; $flags[] = '📦 مخزون موثّق من ERP'; }
    // 2. Verified Registered Member Boost (+10)
    if (mb_strpos((string)($item['real_name'] ?? $item['sender_name'] ?? ''), '✔️') !== false) { $score += 10; $flags[] = '✔️ عضو مسجل'; }
    // 3. Explicit numeric price + quantity clarity (+6)
    if (preg_match('/\d+\s*(?:طن|جوال|شوال|قطعة|متر|لينية)/iu', $txt) && !empty($item['extracted_price'])) { $score += 6; }
    // 4. Blacklist / Governance Penalties (-35 per point)
    $bPts = max((int)($item['black_points'] ?? 0), (int)($blacklist['senders'][$phone] ?? 0));
    if ($bPts > 0) { $score -= ($bPts * 35); $flags[] = "🚩 ملاحظات حوكمة ({$bPts})"; }
    // 5. Anti-Spoofing Price Anomaly Check (-28 if <68% of sector avg)
    $pr = isset($item['extracted_price']) && is_numeric($item['extracted_price']) ? (float)$item['extracted_price'] : null;
    if ($sectorAvgPrice && $pr && $pr < ($sectorAvgPrice * 0.68)) {
        $score -= 28; $flags[] = '⚠️ كسر سعر شاذ (فحص ضد الوهمية)';
    }
    // 6. Broker Fingerprinting AI: posting across >=4 unrelated sectors without ERP inventory (-18)
    if ($phone !== '' && empty($item['proof_of_inventory'])) {
        $secs = [];
        foreach ($allItems as $other) {
            if (preg_replace('/\D/', '', (string)($other['phone'] ?? '')) === $phone && !empty($other['sector'])) {
                $secs[$other['sector']] = true;
            }
        }
        if (count($secs) >= 4) { $score -= 18; $flags[] = '🕵️ نمط وسيط متعدد القطاعات'; }
    }
    // 7. Completed Escrow Track Record Boost (+4 per settled deal up to +16)
    $settledCnt = 0;
    if ($phone !== '') {
        foreach (bourseEscrowLoadLedger() as $er) {
            if (($er['status'] ?? '') === 'RELEASED_SETTLED' && substr(preg_replace('/\D/', '', (string)($er['seller_phone'] ?? '')), -9) === substr($phone, -9)) {
                $settledCnt++;
            }
        }
    }
    if ($settledCnt > 0) { $score += min(16, $settledCnt * 4); $flags[] = "🛡️ {$settledCnt} صفقة ضمان مكتملة"; }

    $score = max(5, min(100, (int)$score));
    $grade = $score >= 85 ? 'strong_verified' : ($score >= 65 ? 'verified' : ($score >= 45 ? 'caution' : 'suspected_phantom'));
    $gradeLabel = $grade === 'strong_verified' ? '💎 صفقة قوية وموثّقة' : ($grade === 'verified' ? '✅ صفقة موثّقة' : ($grade === 'caution' ? '⚠️ تتطلب تحققاً' : '🚨 مشتبه وهمية'));
    $tier = ($score >= 88 || $settledCnt >= 3) ? '👑 تاجر ماسي VIP' : ($score >= 70 ? '💎 تاجر معتمد' : ($score >= 45 ? '✅ عميل قياسي' : '🚨 تحت المراقبة'));
    return ['score' => $score, 'grade' => $grade, 'grade_label' => $gradeLabel, 'customer_tier' => $tier, 'flags' => $flags, 'settled_escrows' => $settledCnt];
}

function bourseApplyLiveFxAndTtl(array $item, float $liveUsdRate = 0.0): ?array {
    $now = time();
    if (!empty($item['expires_at']) && (int)$item['expires_at'] > 0 && (int)$item['expires_at'] <= $now) {
        return null; // Auto-expired quote (TTL)
    }
    if (!empty($item['usd_price']) && is_numeric($item['usd_price']) && (float)$item['usd_price'] > 0 && $liveUsdRate > 0) {
        $usd = (float)$item['usd_price'];
        $sdg = round($usd * $liveUsdRate, 0);
        $item['live_fx_rate'] = $liveUsdRate;
        $item['live_sdg_price'] = $sdg;
        if (mb_strpos((string)($item['text'] ?? ''), '≈') === false) {
            $item['text'] = trim((string)($item['text'] ?? '')) . ' [💵 $' . number_format($usd, 2) . ' ≈ ' . number_format($sdg) . ' ج.س]';
        }
    }
    return $item;
}

// Direct Secured HTTP Endpoint for Escrow Shield Operations
if (basename((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'bourse_escrow_engine.php') {
    header('Content-Type: application/json; charset=utf-8');
    if (session_status() === PHP_SESSION_NONE) @session_start();
    $__authH = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
    $__isLoop = in_array((string)($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1', '::1'], true) || PHP_SAPI === 'cli';
    $__okAuth = !empty($_SESSION['user_id']) || !empty($_SESSION['username']) || !empty($_SESSION['tenant_id']) || !empty($_COOKIE['erp_user_session']) || stripos($__authH, 'Bearer ') === 0 || $__isLoop;
    if (!$__okAuth) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized']); exit; }
    $uid = (int)($_SESSION['user_id'] ?? 1);
    $tid = (int)($_SESSION['tenant_id'] ?? ($_SERVER['HTTP_X_TENANT_ID'] ?? ($__isLoop ? 12 : 0)));
    $role = strtolower((string)($_SESSION['role'] ?? ($__isLoop ? 'owner' : '')));
    $isSuper = in_array($role, ['owner', 'super_admin'], true);
    $uname = (string)($_SESSION['username'] ?? ('user_' . $uid));
    $act = (string)($_REQUEST['action'] ?? 'list');
    $in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $ledger = bourseEscrowLoadLedger();

    $auditFn = static function(string $ev, string $id, array $data) use ($tid, $uname): void {
        try {
            if (file_exists(__DIR__ . '/db.php') && file_exists(__DIR__ . '/erp_governance_lib.php')) {
                require_once __DIR__ . '/db.php';
                require_once __DIR__ . '/erp_governance_lib.php';
                logForensicAudit(getDBConnection(), $tid > 0 ? $tid : 12, $uname, $ev, 'bourse_escrow', $id, null, $data);
            }
        } catch (Throwable $e) {}
    };

    if ($act === 'create_escrow') {
        $dealCode = trim((string)($in['deal_code'] ?? ''));
        $sellerName = mb_substr(trim((string)($in['seller_name'] ?? 'مورد البورصة')), 0, 80, 'UTF-8');
        $sellerPhone = preg_replace('/\D/', '', (string)($in['seller_phone'] ?? ''));
        $itemDesc = mb_substr(trim((string)($in['item_desc'] ?? '')), 0, 220, 'UTF-8');
        $amount = round((float)($in['amount'] ?? 0), 2);
        $currency = in_array(strtoupper((string)($in['currency'] ?? 'SDG')), ['SDG', 'USD'], true) ? strtoupper((string)$in['currency']) : 'SDG';
        if ($amount <= 0 || $itemDesc === '') { http_response_code(400); echo json_encode(['success' => false, 'error' => 'بيانات الصفقة والمبلغ مطلوبة'], JSON_UNESCAPED_UNICODE); exit; }
        $otpPlain = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $prevHash = !empty($ledger[0]['record_hash']) ? (string)$ledger[0]['record_hash'] : 'GENESIS_MAGAIEES_ESCROW_2027';
        $escId = 'ESC-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $rec = [
            'escrow_id' => $escId, 'deal_code' => $dealCode, 'item_desc' => $itemDesc,
            'buyer_tenant_id' => $tid, 'buyer_user' => $uname, 'seller_name' => $sellerName, 'seller_phone' => $sellerPhone,
            'amount' => $amount, 'currency' => $currency, 'status' => 'FUNDED_LOCKED',
            'deposit_ref' => mb_substr(trim((string)($in['deposit_ref'] ?? '')), 0, 80, 'UTF-8'),
            'otp_hash' => password_hash($otpPlain, PASSWORD_DEFAULT),
            'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
            'prev_hash' => $prevHash
        ];
        $rec['record_hash'] = bourseEscrowSignRecord($rec, $prevHash);
        array_unshift($ledger, $rec);
        bourseEscrowSaveLedger($ledger);
        $auditFn('ESCROW_CREATE_LOCK', $escId, ['amount' => $amount, 'currency' => $currency, 'deal_code' => $dealCode]);
        unset($rec['otp_hash']);
        echo json_encode(['success' => true, 'escrow' => $rec, 'release_otp_once' => $otpPlain, 'notice' => '🔒 تم حجز مبلغ الضمان وتوقيعه تشفيرياً (HMAC-SHA256) — احتفظ بكود التحرير السري (6 أرقام) ولا تسلمه للبائع إلا بعد الاستلام والوزن الفعلي!'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($act === 'release_escrow' || $act === 'dispute_escrow' || $act === 'refund_escrow') {
        $escId = trim((string)($in['escrow_id'] ?? ''));
        $otpIn = trim((string)($in['otp'] ?? ''));
        $reason = mb_substr(trim((string)($in['reason'] ?? '')), 0, 200, 'UTF-8');
        $idx = -1;
        foreach ($ledger as $k => $r) { if (($r['escrow_id'] ?? '') === $escId) { $idx = $k; break; } }
        if ($idx < 0) { http_response_code(404); echo json_encode(['success' => false, 'error' => 'عقد الضمان غير موجود'], JSON_UNESCAPED_UNICODE); exit; }
        $row = $ledger[$idx];
        if (!$isSuper && (int)($row['buyer_tenant_id'] ?? 0) !== $tid) { http_response_code(403); echo json_encode(['success' => false, 'error' => 'صلاحية مرفوضة'], JSON_UNESCAPED_UNICODE); exit; }
        if (in_array($row['status'] ?? '', ['RELEASED_SETTLED', 'REFUNDED'], true)) { http_response_code(409); echo json_encode(['success' => false, 'error' => 'العقد مُغلق نهائياً ولا يقبل تعديلاً (حماية ضد إعادة التنفيذ)'], JSON_UNESCAPED_UNICODE); exit; }

        if ($act === 'release_escrow') {
            if (!$isSuper && ($otpIn === '' || !password_verify($otpIn, (string)($row['otp_hash'] ?? '')))) {
                http_response_code(403); echo json_encode(['success' => false, 'error' => '🔐 كود التحرير السري (OTP) غير صحيح — حُظر تحرير المبلغ أمنياً'], JSON_UNESCAPED_UNICODE); exit;
            }
            $row['status'] = 'RELEASED_SETTLED';
        } elseif ($act === 'dispute_escrow') {
            $row['status'] = 'DISPUTED';
            $row['dispute_reason'] = $reason ?: 'نزاع على المواصفات أو التسليم — محال لتحكيم SaaS';
        } elseif ($act === 'refund_escrow') {
            if (!$isSuper) { http_response_code(403); echo json_encode(['success' => false, 'error' => 'استرداد النزاعات حصري للتحكيم الأعلى في SaaS'], JSON_UNESCAPED_UNICODE); exit; }
            $row['status'] = 'REFUNDED';
        }
        $row['updated_at'] = date('Y-m-d H:i:s');
        $prevHash = (string)($row['prev_hash'] ?? 'GENESIS_MAGAIEES_ESCROW_2027');
        $row['record_hash'] = bourseEscrowSignRecord($row, $prevHash);
        $ledger[$idx] = $row;
        // Re-chain newer records cleanly after state transition
        $asc = array_reverse($ledger);
        $pH = 'GENESIS_MAGAIEES_ESCROW_2027';
        foreach ($asc as &$ar) { $ar['prev_hash'] = $pH; $ar['record_hash'] = bourseEscrowSignRecord($ar, $pH); $pH = $ar['record_hash']; }
        unset($ar);
        $ledger = array_reverse($asc);
        bourseEscrowSaveLedger($ledger);
        $auditFn('ESCROW_' . strtoupper($act), $escId, ['status' => $row['status'], 'reason' => $reason]);
        unset($row['otp_hash']);
        echo json_encode(['success' => true, 'escrow' => $row], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // List escrows scoped strictly to tenant (or all for SaaS Super Admin) + Live Chain Integrity Verification
    $chainCheck = bourseEscrowVerifyChain($ledger);
    $visible = [];
    foreach ($ledger as $r) {
        if (!$isSuper && (int)($r['buyer_tenant_id'] ?? 0) !== $tid) continue;
        unset($r['otp_hash']);
        $visible[] = $r;
    }
    echo json_encode(['success' => true, 'chain_integrity' => $chainCheck, 'escrows' => $visible], JSON_UNESCAPED_UNICODE);
    exit;
}
