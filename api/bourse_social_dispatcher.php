<?php
// Magaiees Smart Bourse — Phase 2 Pillar #1: Multi-Channel Social Auto-Broadcast Engine
// Supports up to 10 Facebook Pages, 10 Instagram Accounts, 10 TikTok Accounts, 10 WhatsApp Groups (Auto), and 10 Facebook Groups (1-Click Safe Share Queue)

function bourseSocialCfgPath(): string { return __DIR__ . '/../uploads/bourse_social_channels.json'; }
function bourseSocialLogPath(): string { return __DIR__ . '/../uploads/bourse_social_log.json'; }

function bourseSocialDefaultCfg(): array {
    return [
        'enabled' => false,
        'exclude_secret' => true,
        'auto_post_orders' => false,
        'facebook_pages' => [],     // max 10: [{name, page_id, token, sector}]
        'instagram_accounts' => [], // max 10: [{name, ig_user_id, token, sector}]
        'tiktok_accounts' => [],    // max 10: [{name, access_token, sector}]
        'whatsapp_groups' => [],    // max 10: [{name, group_jid, sector}]
        'facebook_groups' => [],    // max 10: [{name, group_url, sector}] (1-click safe share)
        'updated_at' => ''
    ];
}

function bourseSocialLoadCfg(): array {
    $f = bourseSocialCfgPath();
    $d = file_exists($f) ? (@json_decode(@file_get_contents($f), true) ?: []) : [];
    return array_merge(bourseSocialDefaultCfg(), is_array($d) ? $d : []);
}

function bourseSocialCleanList($arr, array $fields, int $max = 10): array {
    if (!is_array($arr)) return [];
    $out = [];
    foreach ($arr as $row) {
        if (!is_array($row)) continue;
        $clean = [];
        $hasVal = false;
        foreach ($fields as $fk) {
            $v = trim((string)($row[$fk] ?? ''));
            $clean[$fk] = $v;
            if ($fk !== 'sector' && $fk !== 'name' && $v !== '') $hasVal = true;
        }
        if (!$hasVal) continue;
        if (empty($clean['sector'])) $clean['sector'] = 'all';
        $out[] = $clean;
        if (count($out) >= $max) break;
    }
    return $out;
}

function bourseSocialCurlPost(string $url, array $payload, array $headers = [], bool $asJson = false): array {
    if (!function_exists('curl_init')) return ['ok' => false, 'code' => 0, 'err' => 'no_curl'];
    $ch = curl_init($url);
    $body = $asJson ? json_encode($payload, JSON_UNESCAPED_UNICODE) : http_build_query($payload);
    if ($asJson) $headers[] = 'Content-Type: application/json';
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => false, CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => $headers
    ]);
    $res = @curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $dec = $res ? @json_decode((string)$res, true) : null;
    $ok = $code >= 200 && $code < 300 && !(is_array($dec) && !empty($dec['error']));
    return ['ok' => $ok, 'code' => $code, 'resp' => is_array($dec) ? $dec : substr((string)$res, 0, 120)];
}

function bourseSocialBuildPostText(array $item): string {
    $isOrder = ($item['type'] ?? 'offer') === 'order';
    $hdr = $isOrder ? '🟠 طلب شراء — بورصة السيطرة التجارية' : '🟢 عرض بيع حي — بورصة السيطرة التجارية';
    $code = !empty($item['deal_code']) ? (' #' . $item['deal_code']) : '';
    $contact = (($item['privacy'] ?? 'public') === 'public' && !empty($item['phone']))
        ? ("\n📲 للتواصل المباشر: https://wa.me/" . preg_replace('/\D/', '', (string)$item['phone']))
        : "\n🔒 صفقة مضمونة عبر بورصة السيطرة التجارية";
    return "{$hdr}{$code}\n📋 " . trim((string)($item['text'] ?? '')) . $contact . "\n🏛️ أرسل عرضك مجاناً عبر واتساب البورصة ليُبث فوراً للتجار!";
}

function bourseSocialDispatchItem(array $item, string $imageUrl = ''): array {
    $cfg = bourseSocialLoadCfg();
    if (empty($cfg['enabled'])) return ['skipped' => true, 'reason' => 'disabled'];
    if (!empty($cfg['exclude_secret']) && (($item['privacy'] ?? 'public') === 'masked')) {
        return ['skipped' => true, 'reason' => 'secret_offer_protected'];
    }
    if (($item['type'] ?? 'offer') === 'order' && empty($cfg['auto_post_orders'])) {
        return ['skipped' => true, 'reason' => 'orders_autopost_off'];
    }
    $sec = (string)($item['sector'] ?? 'general');
    $msg = bourseSocialBuildPostText($item);
    $secOk = static fn(array $ch): bool => (($ch['sector'] ?? 'all') === 'all' || ($ch['sector'] ?? '') === $sec);
    $stats = ['fb_pages' => 0, 'ig_accounts' => 0, 'tiktok_accounts' => 0, 'wa_groups' => 0, 'fb_groups_queued' => 0, 'errors' => 0];

    // 1. Facebook Pages (up to 10 — 100% Auto via Meta Graph API)
    foreach (array_slice($cfg['facebook_pages'], 0, 10) as $fp) {
        if (!$secOk($fp) || empty($fp['page_id']) || empty($fp['token'])) continue;
        $url = $imageUrl !== ''
            ? "https://graph.facebook.com/v20.0/{$fp['page_id']}/photos"
            : "https://graph.facebook.com/v20.0/{$fp['page_id']}/feed";
        $pl = $imageUrl !== ''
            ? ['url' => $imageUrl, 'caption' => $msg, 'access_token' => $fp['token']]
            : ['message' => $msg, 'access_token' => $fp['token']];
        $r = bourseSocialCurlPost($url, $pl);
        if ($r['ok']) $stats['fb_pages']++; else $stats['errors']++;
    }

    // 2. Instagram Professional Accounts (up to 10 — Auto via Instagram Graph API when image provided)
    if ($imageUrl !== '') {
        foreach (array_slice($cfg['instagram_accounts'], 0, 10) as $ig) {
            if (!$secOk($ig) || empty($ig['ig_user_id']) || empty($ig['token'])) continue;
            $c = bourseSocialCurlPost("https://graph.facebook.com/v20.0/{$ig['ig_user_id']}/media", ['image_url' => $imageUrl, 'caption' => $msg, 'access_token' => $ig['token']]);
            $cid = $c['resp']['id'] ?? '';
            if ($c['ok'] && $cid !== '') {
                $p = bourseSocialCurlPost("https://graph.facebook.com/v20.0/{$ig['ig_user_id']}/media_publish", ['creation_id' => $cid, 'access_token' => $ig['token']]);
                if ($p['ok']) $stats['ig_accounts']++; else $stats['errors']++;
            } else { $stats['errors']++; }
        }
    }

    // 3. TikTok Accounts (up to 10 — Auto Photo/Draft Post via TikTok Content Posting API)
    if ($imageUrl !== '') {
        foreach (array_slice($cfg['tiktok_accounts'], 0, 10) as $tk) {
            if (!$secOk($tk) || empty($tk['access_token'])) continue;
            $tkPl = [
                'post_info' => ['title' => mb_substr($msg, 0, 90, 'UTF-8'), 'description' => mb_substr($msg, 0, 2000, 'UTF-8')],
                'source_info' => ['source' => 'PULL_FROM_URL', 'photo_cover_index' => 0, 'photo_images' => [$imageUrl]],
                'post_mode' => 'MEDIA_UPLOAD', 'media_type' => 'PHOTO'
            ];
            $r = bourseSocialCurlPost('https://open.tiktokapis.com/v2/post/publish/content/init/', $tkPl, ['Authorization: Bearer ' . $tk['access_token']], true);
            if ($r['ok']) $stats['tiktok_accounts']++; else $stats['errors']++;
        }
    }

    // 4. WhatsApp Groups (up to 10 — 100% Auto via local Baileys Engine)
    foreach (array_slice($cfg['whatsapp_groups'], 0, 10) as $wg) {
        if (!$secOk($wg) || empty($wg['group_jid'])) continue;
        $sentWa = false;
        foreach (['default-saas-admin', 'saas_admin', 'wa_tenant_12'] as $wUid) {
            $r = bourseSocialCurlPost('http://127.0.0.1:3001/wa/send', ['userId' => $wUid, 'phone' => $wg['group_jid'], 'message' => $msg], [], true);
            if ($r['ok'] && !empty($r['resp']['success'])) { $sentWa = true; break; }
        }
        if ($sentWa) $stats['wa_groups']++; else $stats['errors']++;
    }

    // 5. Facebook Groups (up to 10 — Safe 1-Click Share Queue since Meta retired Groups API in Apr 2024)
    $fbGroupCards = [];
    foreach (array_slice($cfg['facebook_groups'], 0, 10) as $fg) {
        if (!$secOk($fg) || empty($fg['group_url'])) continue;
        $fbGroupCards[] = ['name' => $fg['name'] ?: 'مجموعة فيسبوك', 'url' => $fg['group_url']];
        $stats['fb_groups_queued']++;
    }

    $logF = bourseSocialLogPath();
    $logs = file_exists($logF) ? (@json_decode(@file_get_contents($logF), true) ?: []) : [];
    if (!is_array($logs)) $logs = [];
    array_unshift($logs, [
        'id' => 'soc_' . time() . '_' . rand(100, 999),
        'deal_code' => $item['deal_code'] ?? '', 'sector' => $sec,
        'text' => $msg, 'stats' => $stats, 'fb_groups' => $fbGroupCards,
        'time' => date('Y-m-d H:i')
    ]);
    @file_put_contents($logF, json_encode(array_slice($logs, 0, 30), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    return ['success' => true, 'stats' => $stats];
}

// Direct HTTP Endpoint for SaaS Admin (get_cfg / save_cfg / log / test_dispatch)
if (basename((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'bourse_social_dispatcher.php') {
    header('Content-Type: application/json; charset=utf-8');
    if (session_status() === PHP_SESSION_NONE) @session_start();
    $role = strtolower((string)($_SESSION['role'] ?? ''));
    $isAdm = !empty($_SESSION['user_id']) && in_array($role, ['owner', 'super_admin'], true);
    if (!$isAdm) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized']); exit; }

    $act = (string)($_REQUEST['action'] ?? 'get_cfg');
    if ($act === 'save_cfg') {
        $in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $cfg = [
            'enabled' => !empty($in['enabled']),
            'exclude_secret' => array_key_exists('exclude_secret', $in) ? !empty($in['exclude_secret']) : true,
            'auto_post_orders' => !empty($in['auto_post_orders']),
            'facebook_pages' => bourseSocialCleanList($in['facebook_pages'] ?? [], ['name', 'page_id', 'token', 'sector'], 10),
            'instagram_accounts' => bourseSocialCleanList($in['instagram_accounts'] ?? [], ['name', 'ig_user_id', 'token', 'sector'], 10),
            'tiktok_accounts' => bourseSocialCleanList($in['tiktok_accounts'] ?? [], ['name', 'access_token', 'sector'], 10),
            'whatsapp_groups' => bourseSocialCleanList($in['whatsapp_groups'] ?? [], ['name', 'group_jid', 'sector'], 10),
            'facebook_groups' => bourseSocialCleanList($in['facebook_groups'] ?? [], ['name', 'group_url', 'sector'], 10),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        @file_put_contents(bourseSocialCfgPath(), json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        echo json_encode(['success' => true, 'cfg' => $cfg], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $logs = file_exists(bourseSocialLogPath()) ? (@json_decode(@file_get_contents(bourseSocialLogPath()), true) ?: []) : [];
    echo json_encode(['success' => true, 'cfg' => bourseSocialLoadCfg(), 'logs' => is_array($logs) ? $logs : []], JSON_UNESCAPED_UNICODE);
    exit;
}
