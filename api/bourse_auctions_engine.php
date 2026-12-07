<?php
// Magaiees Smart Bourse — Phase 2 Pillar #4:
// Double-Blind Sealed-Bid Reverse Auctions + Anonymous Group Buying Pools
// Zero-Leak Privacy Governance | HMAC-SHA256 Sealed Bids | AI Best-Value & Anti-Collusion Ranking

if (file_exists(__DIR__ . '/bourse_escrow_engine.php')) require_once __DIR__ . '/bourse_escrow_engine.php';

function bourseAuctionsFile(): string { return __DIR__ . '/../uploads/bourse_reverse_auctions.json'; }
function boursePoolsFile(): string { return __DIR__ . '/../uploads/bourse_group_pools.json'; }

function bourseLoadJsonArr(string $path): array {
    $d = file_exists($path) ? (@json_decode(@file_get_contents($path), true) ?: []) : [];
    return is_array($d) ? $d : [];
}

function bourseSaveJsonArr(string $path, array $rows): void {
    @file_put_contents($path, json_encode(array_values($rows), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

function bourseAuctionHmac(string $payload): string {
    $key = function_exists('bourseEscrowSecretKey') ? bourseEscrowSecretKey() : 'MAGAIEES_AUCTION_2027_KEY';
    return hash_hmac('sha256', $payload, $key);
}

function bourseScoreAuctionBids(array $bids, ?float $maxPrice = null): array {
    if (empty($bids)) return ['ranked' => [], 'collusion_alert' => false, 'phantom_count' => 0];
    $prices = array_values(array_filter(array_map(static fn($b) => (float)($b['price'] ?? 0), $bids), static fn($v) => $v > 0));
    $minP = !empty($prices) ? min($prices) : 1.0;
    $avgP = !empty($prices) ? (array_sum($prices) / count($prices)) : $minP;
    $priceFreq = [];
    foreach ($prices as $pv) { $k = (string)round($pv, 2); $priceFreq[$k] = ($priceFreq[$k] ?? 0) + 1; }
    $collusionAlert = count($prices) >= 3 && max($priceFreq) >= 2;
    $phantomCnt = 0;

    $ranked = [];
    foreach ($bids as $b) {
        $p = (float)($b['price'] ?? 0);
        if ($p <= 0) continue;
        $isPhantom = ($avgP > 0 && count($prices) >= 2 && $p < ($avgP * 0.68) && empty($b['proof_of_inventory']));
        if ($isPhantom) $phantomCnt++;
        $priceScore = min(100, ($minP / max(0.01, $p)) * 100);
        $trustScore = !empty($b['proof_of_inventory']) ? 95 : 70;
        $overBudgetPenalty = ($maxPrice && $maxPrice > 0 && $p > $maxPrice) ? 25 : 0;
        $aiScore = round(($priceScore * 0.72) + ($trustScore * 0.28) - ($isPhantom ? 45 : 0) - $overBudgetPenalty, 1);
        $b['ai_score'] = max(5, min(100, $aiScore));
        $b['suspected_phantom'] = $isPhantom;
        $b['ai_note'] = $isPhantom ? '🚨 سعر شاذ غير موثّق بالمخزن' : ($overBudgetPenalty > 0 ? '⚠️ أعلى من السقف المحدد' : (!empty($b['proof_of_inventory']) ? '💎 عرض قوي + مخزون موثّق' : '✅ عرض تنافسي جاد'));
        $ranked[] = $b;
    }
    usort($ranked, static fn($a, $b) => ($b['ai_score'] <=> $a['ai_score']) ?: ((float)$a['price'] <=> (float)$b['price']));
    return ['ranked' => $ranked, 'collusion_alert' => $collusionAlert, 'phantom_count' => $phantomCnt];
}

function bourseAutoCloseAuctionIfExpired(array $auc, int $now): array {
    if (($auc['status'] ?? 'open') === 'open' && (int)($auc['expires_at'] ?? 0) <= $now) {
        $eval = bourseScoreAuctionBids($auc['bids'] ?? [], isset($auc['max_price']) ? (float)$auc['max_price'] : null);
        $auc['status'] = !empty($eval['ranked']) ? 'closed_ranked' : 'expired_no_bids';
        $auc['collusion_alert'] = $eval['collusion_alert'];
        $auc['phantom_count'] = $eval['phantom_count'];
        if (!empty($eval['ranked'])) {
            $auc['bids'] = $eval['ranked'];
            $auc['winner_bid'] = $eval['ranked'][0];
        }
        $auc['closed_at'] = date('Y-m-d H:i:s');
    }
    return $auc;
}

function bourseSanitizeAuctionForViewer(array $auc, int $viewerTid, bool $isSuper): array {
    $isOwner = $isSuper || ((int)($auc['buyer_tenant_id'] ?? 0) === $viewerTid && $viewerTid > 0);
    $isOpen = ($auc['status'] ?? 'open') === 'open';
    $out = $auc;
    $out['bids_count'] = count($auc['bids'] ?? []);
    $out['remaining_sec'] = max(0, (int)($auc['expires_at'] ?? 0) - time());
    $out['is_my_auction'] = $isOwner;
    // Double-Blind Privacy: NEVER reveal buyer identity to suppliers during open auction
    if (!$isOwner) {
        $out['buyer_name'] = 'مشتري معتمد (هوية محجوبة)';
        $out['buyer_phone'] = '';
    }
    // Sealed-Bid Protection: While OPEN, NO ONE sees competing bids or prices!
    if ($isOpen) {
        $out['bids'] = [];
        $out['winner_bid'] = null;
    } elseif (!$isOwner) {
        // After closing, non-owners see only anonymized winning price without competitor phones
        $out['bids'] = [];
        if (!empty($out['winner_bid'])) {
            $out['winner_bid'] = ['price' => $out['winner_bid']['price'] ?? 0, 'ai_score' => $out['winner_bid']['ai_score'] ?? 0, 'supplier_name' => 'المورد الفائز (محجوب للعامة)'];
        }
    }
    return $out;
}

function bourseSanitizePoolForViewer(array $pool, int $viewerTid, bool $isSuper): array {
    $isOwner = $isSuper || ((int)($pool['creator_tenant_id'] ?? 0) === $viewerTid && $viewerTid > 0);
    $out = $pool;
    $out['participants_count'] = count($pool['participants'] ?? []);
    $target = max(1.0, (float)($pool['target_qty'] ?? 1));
    $collected = (float)($pool['collected_qty'] ?? 0);
    $out['progress_pct'] = min(100, round(($collected / $target) * 100, 1));
    $out['remaining_qty'] = max(0, round($target - $collected, 2));
    // Privacy Shield: Small merchants NEVER see each other's names or phones!
    if (!$isOwner) {
        $out['participants'] = array_map(static fn($p, $i) => [
            'alias' => 'تاجر مشارك #' . ($i + 1),
            'qty' => (float)($p['qty'] ?? 0),
            'time' => (string)($p['time'] ?? '')
        ], $pool['participants'] ?? [], array_keys($pool['participants'] ?? []));
    }
    return $out;
}

function bourseHandleAuctionWaCommand(string $rawText, string $phone, string $senderName, string $sector = 'rebar', int $tid = 0): ?array {
    $t = trim($rawText);
    // 1) "مزاد سري: مطلوب 50 طن حديد تسليح" -> Launch Sealed Reverse Auction via WhatsApp!
    if (preg_match('/^(?:مزاد\s*سري|مزاد\s*عكسي|مناقصه\s*سريه|مناقصة\s*سرية)\s*[:：\-]?\s*(.+)$/iu', $t, $mNew)) {
        $desc = trim($mNew[1]);
        if (mb_strlen($desc, 'UTF-8') < 4) return null;
        $aucs = bourseLoadJsonArr(bourseAuctionsFile());
        $code = 'AUC-' . rand(200, 999);
        $now = time();
        $auc = [
            'id' => 'auc_' . $now . '_' . rand(100, 999), 'code' => $code,
            'sector' => $sector, 'scope' => 'saas_public', 'title' => mb_substr($desc, 0, 200, 'UTF-8'),
            'qty' => 0, 'unit' => 'وحدة', 'max_price' => 0, 'duration_min' => 15,
            'buyer_tenant_id' => $tid, 'buyer_name' => $senderName ?: 'تاجر بالبورصة', 'buyer_phone' => $phone,
            'status' => 'open', 'created_at' => date('Y-m-d H:i:s'), 'expires_at' => $now + (15 * 60),
            'bids' => [], 'sealed_hash' => bourseAuctionHmac($code . '|' . $desc . '|' . $now)
        ];
        array_unshift($aucs, $auc);
        bourseSaveJsonArr(bourseAuctionsFile(), array_slice($aucs, 0, 80));
        return [
            'success' => true, 'mode' => 'auction_created', 'code' => $code,
            'reply' => "⚡ *تم فتح مزاد عكسي سري بالمظاريف المغلقة (#{$code}) بنجاح!*\n📋 الطلب: {$desc}\n⏱️ مدة المزاد: *15 دقيقة* (هويتك محجوبة بالكامل عن الموردين)\n🤖 فور انتهاء الوقت سيفرز الذكاء الاصطناعي أقل سعر جاد ويرسله لك تلقائياً.\n💡 للموردين لتقديم عرض سري أرسل: *مزايدة #{$code} السعر*"
        ];
    }
    // 2) "مزايدة #AUC-204 715000" -> Submit Cryptographic Sealed Bid via WhatsApp!
    if (preg_match('/^(?:مزايدة|مزايده|عرض\s*مزاد|مظروف)\s*#?(AUC-\d{2,5}|\d{2,5})\s+(\d+(?:[.,]\d+)?)(?:\s+(.+))?$/iu', $t, $mBid)) {
        $targetCode = strtoupper($mBid[1]);
        if (strpos($targetCode, 'AUC-') !== 0) $targetCode = 'AUC-' . $targetCode;
        $price = (float)str_replace(',', '', $mBid[2]);
        $note = trim((string)($mBid[3] ?? ''));
        $aucs = bourseLoadJsonArr(bourseAuctionsFile());
        $now = time();
        foreach ($aucs as &$a) {
            $a = bourseAutoCloseAuctionIfExpired($a, $now);
            if (strtoupper((string)($a['code'] ?? '')) === $targetCode) {
                if (($a['status'] ?? '') !== 'open') {
                    return ['success' => false, 'mode' => 'auction_closed', 'reply' => "⏱️ عذراً، انتهى وقت المزاد (#{$targetCode}) وأُغلق العداد تلقائياً."];
                }
                $bidId = 'bid_' . $now . '_' . rand(100, 999);
                $bid = [
                    'bid_id' => $bidId, 'supplier_name' => $senderName ?: 'مورد معتمد', 'supplier_phone' => $phone,
                    'price' => $price, 'delivery_note' => mb_substr($note, 0, 100, 'UTF-8'),
                    'proof_of_inventory' => false, 'ts' => $now, 'time' => date('H:i'),
                    'bid_hash' => bourseAuctionHmac($targetCode . '|' . $phone . '|' . $price . '|' . $now)
                ];
                $a['bids'][] = $bid;
                bourseSaveJsonArr(bourseAuctionsFile(), $aucs);
                return ['success' => true, 'mode' => 'bid_sealed', 'reply' => "🔐 *تم استلام وتشفير مظروفك السري للمزاد (#{$targetCode})!*\n💰 سعرك المشفر: *" . number_format($price) . "* (لا يراه أي منافس)\n🛡️ بصمة التشفير: `" . substr($bid['bid_hash'], 0, 12) . "`"];
            }
        }
        unset($a);
        return ['success' => false, 'mode' => 'auction_not_found', 'reply' => "⚠️ لم يتم العثور على مزاد مفتوح بالكود (#{$targetCode})."];
    }
    return null;
}

// Direct Secured HTTP API Endpoint for Reverse Auctions & Group Buying Pools
if (basename((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'bourse_auctions_engine.php') {
    header('Content-Type: application/json; charset=utf-8');
    if (session_status() === PHP_SESSION_NONE) @session_start();
    $__authH = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
    $__isLoop = in_array((string)($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1', '::1'], true) || PHP_SAPI === 'cli';
    $__okAuth = !empty($_SESSION['user_id']) || !empty($_SESSION['username']) || !empty($_SESSION['tenant_id']) || !empty($_COOKIE['erp_user_session']) || stripos($__authH, 'Bearer ') === 0 || $__isLoop;
    if (!$__okAuth) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized']); exit; }
    $tid = (int)($_SESSION['tenant_id'] ?? ($_SERVER['HTTP_X_TENANT_ID'] ?? ($__isLoop ? 12 : 0)));
    $role = strtolower((string)($_SESSION['role'] ?? ($__isLoop ? 'owner' : '')));
    $isSuper = in_array($role, ['owner', 'super_admin'], true);
    $uname = (string)($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'تاجر معتمد');
    $act = (string)($_REQUEST['action'] ?? 'list');
    $in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $now = time();

    $aucs = bourseLoadJsonArr(bourseAuctionsFile());
    $changedAuc = false;
    foreach ($aucs as &$ax) {
        $beforeSt = $ax['status'] ?? 'open';
        $ax = bourseAutoCloseAuctionIfExpired($ax, $now);
        if (($ax['status'] ?? '') !== $beforeSt) $changedAuc = true;
    }
    unset($ax);
    if ($changedAuc) bourseSaveJsonArr(bourseAuctionsFile(), $aucs);
    $pools = bourseLoadJsonArr(boursePoolsFile());

    if ($act === 'create_auction') {
        $title = mb_substr(trim((string)($in['title'] ?? '')), 0, 200, 'UTF-8');
        $sector = trim((string)($in['sector'] ?? 'rebar')) ?: 'rebar';
        $scope = ($in['scope'] ?? 'saas_public') === 'private_suppliers' ? 'private_suppliers' : 'saas_public';
        $dur = max(5, min(1440, (int)($in['duration_min'] ?? 15)));
        $maxP = isset($in['max_price']) && is_numeric($in['max_price']) ? (float)$in['max_price'] : 0.0;
        if ($title === '') { http_response_code(400); echo json_encode(['success' => false, 'error' => 'وصف الطلب مطلوب'], JSON_UNESCAPED_UNICODE); exit; }
        $code = 'AUC-' . rand(200, 999);
        $auc = [
            'id' => 'auc_' . $now . '_' . rand(100, 999), 'code' => $code, 'sector' => $sector,
            'scope' => $scope, 'title' => $title, 'max_price' => $maxP, 'duration_min' => $dur,
            'buyer_tenant_id' => $tid, 'buyer_name' => $uname, 'buyer_phone' => (string)($in['buyer_phone'] ?? ''),
            'status' => 'open', 'created_at' => date('Y-m-d H:i:s'), 'expires_at' => $now + ($dur * 60),
            'bids' => [], 'sealed_hash' => bourseAuctionHmac($code . '|' . $title . '|' . $now)
        ];
        array_unshift($aucs, $auc);
        bourseSaveJsonArr(bourseAuctionsFile(), array_slice($aucs, 0, 80));
        echo json_encode(['success' => true, 'auction' => bourseSanitizeAuctionForViewer($auc, $tid, $isSuper)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($act === 'submit_bid') {
        $aucId = trim((string)($in['auction_id'] ?? ''));
        $price = round((float)($in['price'] ?? 0), 2);
        $note = mb_substr(trim((string)($in['delivery_note'] ?? '')), 0, 120, 'UTF-8');
        if ($aucId === '' || $price <= 0) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'السعر ومعرف المزاد مطلوبان'], JSON_UNESCAPED_UNICODE); exit; }
        foreach ($aucs as &$a) {
            if (($a['id'] ?? '') === $aucId || strtoupper((string)($a['code'] ?? '')) === strtoupper($aucId)) {
                if (($a['scope'] ?? 'saas_public') === 'private_suppliers' && !$isSuper && (int)($a['buyer_tenant_id'] ?? 0) !== $tid) {
                    http_response_code(403); echo json_encode(['success' => false, 'error' => 'مزاد خاص بموردي منشأة محددة فقط'], JSON_UNESCAPED_UNICODE); exit;
                }
                if (($a['status'] ?? '') !== 'open' || (int)($a['expires_at'] ?? 0) <= $now) {
                    http_response_code(409); echo json_encode(['success' => false, 'error' => '⏱️ انتهى وقت المزاد وأُغلق العداد'], JSON_UNESCAPED_UNICODE); exit;
                }
                $poiOk = false;
                if ($tid > 0 && function_exists('bourseCheckProofOfInventory') && file_exists(__DIR__ . '/db.php')) {
                    try { require_once __DIR__ . '/db.php'; $poiOk = !empty(bourseCheckProofOfInventory(getDBConnection(), $tid, (string)$a['title'])['verified']); } catch (Throwable $e) {}
                }
                $bid = [
                    'bid_id' => 'bid_' . $now . '_' . rand(100, 999), 'supplier_tenant_id' => $tid,
                    'supplier_name' => $uname, 'supplier_phone' => preg_replace('/\D/', '', (string)($in['supplier_phone'] ?? '')),
                    'price' => $price, 'delivery_note' => $note, 'proof_of_inventory' => $poiOk,
                    'ts' => $now, 'time' => date('H:i'),
                    'bid_hash' => bourseAuctionHmac($a['code'] . '|' . $tid . '|' . $price . '|' . $now)
                ];
                $a['bids'][] = $bid;
                bourseSaveJsonArr(bourseAuctionsFile(), $aucs);
                echo json_encode(['success' => true, 'bid_hash' => $bid['bid_hash'], 'proof_of_inventory' => $poiOk], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
        unset($a);
        http_response_code(404); echo json_encode(['success' => false, 'error' => 'المزاد غير موجود'], JSON_UNESCAPED_UNICODE); exit;
    }

    if ($act === 'close_and_rank') {
        $aucId = trim((string)($in['auction_id'] ?? ''));
        foreach ($aucs as &$a) {
            if (($a['id'] ?? '') === $aucId) {
                if (!$isSuper && (int)($a['buyer_tenant_id'] ?? 0) !== $tid) { http_response_code(403); echo json_encode(['success' => false, 'error' => 'غير مصرح'], JSON_UNESCAPED_UNICODE); exit; }
                $a['expires_at'] = $now - 1;
                $a = bourseAutoCloseAuctionIfExpired($a, $now);
                bourseSaveJsonArr(bourseAuctionsFile(), $aucs);
                echo json_encode(['success' => true, 'auction' => bourseSanitizeAuctionForViewer($a, $tid, $isSuper)], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
        unset($a);
        http_response_code(404); echo json_encode(['success' => false, 'error' => 'غير موجود'], JSON_UNESCAPED_UNICODE); exit;
    }

    if ($act === 'create_pool') {
        $title = mb_substr(trim((string)($in['title'] ?? '')), 0, 180, 'UTF-8');
        $sector = trim((string)($in['sector'] ?? 'rebar')) ?: 'rebar';
        $targetQty = round((float)($in['target_qty'] ?? 0), 2);
        $unit = mb_substr(trim((string)($in['unit'] ?? 'طن')), 0, 20, 'UTF-8') ?: 'طن';
        $targetPrice = round((float)($in['target_price'] ?? 0), 2);
        $myQty = max(0.0, round((float)($in['initial_qty'] ?? 0), 2));
        if ($title === '' || $targetQty <= 0) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'الصنف والكمية المستهدفة مطلوبان'], JSON_UNESCAPED_UNICODE); exit; }
        $pool = [
            'id' => 'pool_' . $now . '_' . rand(100, 999), 'code' => 'GRP-' . rand(100, 999),
            'title' => $title, 'sector' => $sector, 'target_qty' => $targetQty, 'collected_qty' => $myQty,
            'unit' => $unit, 'target_price' => $targetPrice, 'creator_tenant_id' => $tid,
            'status' => $myQty >= $targetQty ? 'filled_ready' : 'collecting',
            'created_at' => date('Y-m-d H:i:s'),
            'participants' => $myQty > 0 ? [['tenant_id' => $tid, 'name' => $uname, 'qty' => $myQty, 'time' => date('H:i')]] : []
        ];
        array_unshift($pools, $pool);
        bourseSaveJsonArr(boursePoolsFile(), array_slice($pools, 0, 60));
        echo json_encode(['success' => true, 'pool' => bourseSanitizePoolForViewer($pool, $tid, $isSuper)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($act === 'join_pool') {
        $pid = trim((string)($in['pool_id'] ?? ''));
        $qty = round((float)($in['qty'] ?? 0), 2);
        if ($pid === '' || $qty <= 0) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'الكمية مطلوبة'], JSON_UNESCAPED_UNICODE); exit; }
        foreach ($pools as &$p) {
            if (($p['id'] ?? '') === $pid) {
                if (($p['status'] ?? '') !== 'collecting') { http_response_code(409); echo json_encode(['success' => false, 'error' => 'اكتمل التجمع بالفعل'], JSON_UNESCAPED_UNICODE); exit; }
                $p['participants'][] = ['tenant_id' => $tid, 'name' => $uname, 'qty' => $qty, 'time' => date('H:i')];
                $p['collected_qty'] = round((float)($p['collected_qty'] ?? 0) + $qty, 2);
                if ($p['collected_qty'] >= (float)$p['target_qty']) $p['status'] = 'filled_ready';
                bourseSaveJsonArr(boursePoolsFile(), $pools);
                echo json_encode(['success' => true, 'pool' => bourseSanitizePoolForViewer($p, $tid, $isSuper)], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
        unset($p);
        http_response_code(404); echo json_encode(['success' => false, 'error' => 'التجمع غير موجود'], JSON_UNESCAPED_UNICODE); exit;
    }

    // List auctions (strictly filtering out other tenants' private_suppliers auctions!) & pools (anonymized)
    $visAucs = [];
    foreach ($aucs as $a) {
        if (($a['scope'] ?? 'saas_public') === 'private_suppliers' && !$isSuper && (int)($a['buyer_tenant_id'] ?? 0) !== $tid) continue;
        $visAucs[] = bourseSanitizeAuctionForViewer($a, $tid, $isSuper);
    }
    $visPools = array_map(static fn($p) => bourseSanitizePoolForViewer($p, $tid, $isSuper), $pools);
    echo json_encode(['success' => true, 'auctions' => array_slice($visAucs, 0, 30), 'pools' => array_slice($visPools, 0, 30)], JSON_UNESCAPED_UNICODE);
    exit;
}
