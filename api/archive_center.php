<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/db.php';
if (session_status() === PHP_SESSION_NONE) @session_start();

$isAuthed = !empty($_SESSION['user_id']);
$role = strtolower((string)($_SESSION['role'] ?? ''));
// Strict Multi-Tenant Isolation: ONLY true SaaS Superadmins get global `saas` scope (never tenant-level admin/owner)
$isSaas = !empty($_SESSION['saas_admin_id']) || !empty($_SESSION['saas_admin_auth']) || !empty($_SESSION['is_super_admin']) || in_array($role, ['super_admin', 'saas_admin'], true);
if (!$isAuthed && !$isSaas) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
}

$tid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo ?? null) : (int)($_SESSION['tenant_id'] ?? 0);
if ($tid <= 0 && !$isSaas) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized: Tenant context required'], JSON_UNESCAPED_UNICODE);
    exit;
}
$scope = strtolower(trim((string)($_GET['scope'] ?? $_POST['scope'] ?? 'tenant')));
if ($scope === 'saas' && !$isSaas) $scope = 'tenant';
$action = strtolower(trim((string)($_GET['action'] ?? $_POST['action'] ?? 'list')));
$in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
if (!empty($in['scope']) && $isSaas) $scope = strtolower(trim((string)$in['scope']));

$upDir = realpath(__DIR__ . '/../uploads') ?: (__DIR__ . '/../uploads');
$readJson = static fn(string $p): array => file_exists($p) ? (json_decode(@file_get_contents($p), true) ?: []) : [];
$fSizeKb = static fn(string $p): float => file_exists($p) ? round(((int)@filesize($p)) / 1024, 1) : 0.0;

$pubFiles = $scope === 'saas'
    ? (glob($upDir . '/market_broker_offers*.json') ?: [])
    : array_values(array_filter([
        $upDir . '/market_broker_offers_global.json',
        $upDir . '/market_broker_offers_' . $tid . '.json',
        $upDir . '/market_broker_offers.json'
    ], 'file_exists'));

$intFiles = $scope === 'saas'
    ? (glob($upDir . '/market_broker_internal_items_t*.json') ?: [])
    : (file_exists($upDir . '/market_broker_internal_items_t' . $tid . '.json') ? [$upDir . '/market_broker_internal_items_t' . $tid . '.json'] : []);

$histFile = $upDir . '/market_broker_price_history.json';
$extraFiles = [
    'auctions' => $upDir . '/bourse_auctions.json',
    'escrows'  => $upDir . '/bourse_escrows.json',
    'ads'      => $upDir . '/market_broker_ads.json',
];

$tableExists = static function(?PDO $p, string $tbl): bool {
    if (!$p) return false;
    try { return (bool)$p->query("SHOW TABLES LIKE " . $p->quote($tbl))->fetchColumn(); } catch (Throwable $e) { return false; }
};
$hasCol = static function(?PDO $p, string $tbl, string $col): bool {
    if (!$p) return false;
    try { return (bool)$p->query("SHOW COLUMNS FROM `{$tbl}` LIKE " . $p->quote($col))->fetchColumn(); } catch (Throwable $e) { return false; }
};

$pdoObj = isset($pdo) && $pdo instanceof PDO ? $pdo : null;
$notifTables = ['notifications', 'system_broadcasts', 'activity_logs', 'audit_logs'];
$policyFile = $upDir . '/archive_policy_' . ($scope === 'saas' ? 'saas' : ('t' . $tid)) . '.json';
$defaultPolicy = ['archive_enabled' => true, 'auto_clean_days' => 0, 'auto_clean_max_mb' => 0.0, 'last_auto_clean_at' => ''];
$loadPolicy = static function() use ($policyFile, $defaultPolicy, $readJson): array {
    return array_merge($defaultPolicy, $readJson($policyFile));
};
$policy = $loadPolicy();

if ($action === 'save_policy') {
    $policy = [
        'archive_enabled'   => array_key_exists('archive_enabled', $in) ? (bool)$in['archive_enabled'] : true,
        'auto_clean_days'   => max(0, min(365, (int)($in['auto_clean_days'] ?? 0))),
        'auto_clean_max_mb' => max(0.0, min(51200.0, round((float)($in['auto_clean_max_mb'] ?? 0), 2))),
        'last_auto_clean_at'=> (string)($policy['last_auto_clean_at'] ?? ''),
        'updated_at'        => date('Y-m-d H:i:s')
    ];
    @file_put_contents($policyFile, json_encode($policy, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    echo json_encode(['success' => true, 'policy' => $policy], JSON_UNESCAPED_UNICODE);
    exit;
}

$deleteNotifDb = static function(?PDO $p, array $tbls, string $scope, int $tid, ?string $singleKey = null) use ($tableExists, $hasCol): int {
    if (!$p) return 0;
    $runDelete = static function() use ($p, $tbls, $scope, $tid, $singleKey, $tableExists, $hasCol): int {
        $removed = 0;
        foreach ($tbls as $tb) {
            if (!$tableExists($p, $tb)) continue;
            $hasTid = $hasCol($p, $tb, 'tenant_id');
            if ($singleKey !== null) {
                if (strpos($singleKey, $tb . ':') !== 0) continue;
                $rid = (int)substr($singleKey, strlen($tb) + 1);
                if ($rid <= 0) continue;
                $sql = "DELETE FROM `{$tb}` WHERE id = ?" . ($scope !== 'saas' && $hasTid ? " AND tenant_id = ?" : "");
                $st = $p->prepare($sql);
                $st->execute($scope !== 'saas' && $hasTid ? [$rid, $tid] : [$rid]);
                $removed += $st->rowCount();
            } else {
                if ($scope !== 'saas' && !$hasTid) continue;
                $sql = "DELETE FROM `{$tb}`" . ($scope !== 'saas' && $hasTid ? " WHERE tenant_id = ?" : "");
                $st = $p->prepare($sql);
                $st->execute($scope !== 'saas' && $hasTid ? [$tid] : []);
                $removed += $st->rowCount();
            }
        }
        return $removed;
    };
    if ($scope === 'saas' && function_exists('magaiesWithSystemDbScope')) {
        return (int)magaiesWithSystemDbScope($runDelete);
    }
    return $runDelete();
};

if ($action === 'delete_item' || $action === 'restore_item') {
    $cat = (string)($in['category'] ?? '');
    $id  = (string)($in['id'] ?? '');
    $done = false;
    if ($cat === 'bourse_public') {
        foreach ($pubFiles as $pf) {
            $arr = $readJson($pf); $chg = false;
            if ($action === 'restore_item') {
                foreach ($arr as &$it) {
                    if ((string)($it['id'] ?? '') === $id || (string)($it['deal_code'] ?? '') === $id) {
                        $it['status'] = 'active'; $it['ts'] = time(); $chg = true; $done = true;
                    }
                }
                unset($it);
            } else {
                $new = array_values(array_filter($arr, static fn($it) => (string)($it['id'] ?? '') !== $id && (string)($it['deal_code'] ?? '') !== $id));
                if (count($new) !== count($arr)) { $arr = $new; $chg = true; $done = true; }
            }
            if ($chg) @file_put_contents($pf, json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        }
    } elseif ($cat === 'bourse_internal') {
        foreach ($intFiles as $if) {
            $arr = $readJson($if);
            $new = array_values(array_filter($arr, static fn($it) => (string)($it['id'] ?? '') !== $id && (string)($it['code'] ?? '') !== $id));
            if (count($new) !== count($arr)) {
                @file_put_contents($if, json_encode($new, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                $done = true;
            }
        }
    } elseif ($cat === 'bourse_history' && file_exists($histFile)) {
        $h = $readJson($histFile);
        if (isset($h[$id])) { unset($h[$id]); @file_put_contents($histFile, json_encode($h, JSON_UNESCAPED_UNICODE)); $done = true; }
    } elseif ($cat === 'bourse_extras') {
        foreach ($extraFiles as $ek => $ef) {
            if (strpos($id, $ek . ':') !== 0 || !file_exists($ef)) continue;
            $rawId = substr($id, strlen($ek) + 1);
            $arr = $readJson($ef);
            $new = array_values(array_filter($arr, static fn($it) => (string)($it['id'] ?? $it['code'] ?? '') !== $rawId));
            if (count($new) !== count($arr)) {
                @file_put_contents($ef, json_encode($new, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                $done = true;
            }
        }
    } elseif ($cat === 'notifications') {
        $done = $deleteNotifDb($pdoObj, $notifTables, $scope, $tid, $id) > 0;
    }
    echo json_encode(['success' => true, 'changed' => $done], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'clear_category' || $action === 'clear_all') {
    $cats = $action === 'clear_all'
        ? ['bourse_public', 'bourse_internal', 'bourse_history', 'bourse_extras', 'notifications']
        : [(string)($in['category'] ?? '')];
    $cleared = 0;
    foreach ($cats as $cat) {
        if ($cat === 'bourse_public') {
            $onlyClosed = !empty($in['only_archived']);
            foreach ($pubFiles as $pf) {
                $arr = $readJson($pf);
                if ($onlyClosed) {
                    $keep = array_values(array_filter($arr, static fn($it) => is_array($it) && ($it['status'] ?? 'active') !== 'closed'));
                    $cleared += count($arr) - count($keep);
                    @file_put_contents($pf, json_encode($keep, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                } else {
                    $cleared += count($arr);
                    @file_put_contents($pf, '[]');
                }
            }
        } elseif ($cat === 'bourse_internal') {
            foreach ($intFiles as $if) {
                $cleared += count($readJson($if));
                @file_put_contents($if, '[]');
            }
        } elseif ($cat === 'bourse_history' && file_exists($histFile)) {
            $cleared += count($readJson($histFile));
            @file_put_contents($histFile, '{}');
        } elseif ($cat === 'bourse_extras') {
            foreach ($extraFiles as $ef) {
                if (!file_exists($ef)) continue;
                $cleared += count($readJson($ef));
                @file_put_contents($ef, '[]');
            }
        } elseif ($cat === 'notifications') {
            $cleared += $deleteNotifDb($pdoObj, $notifTables, $scope, $tid, null);
        }
    }
    echo json_encode(['success' => true, 'cleared_count' => $cleared], JSON_UNESCAPED_UNICODE);
    exit;
}

// Default: LIST unified archive + real storage usage
$pubItems = []; $pubKb = 0.0; $seenPub = [];
foreach ($pubFiles as $pf) {
    $pubKb += $fSizeKb($pf);
    foreach ($readJson($pf) as $it) {
        if (!is_array($it)) continue;
        $iid = (string)($it['id'] ?? $it['deal_code'] ?? md5(json_encode($it)));
        if (isset($seenPub[$iid])) continue;
        $seenPub[$iid] = true;
        $st = (string)($it['status'] ?? 'active');
        $pubItems[] = [
            'id' => $iid,
            'code' => (string)($it['deal_code'] ?? ''),
            'title' => mb_substr((string)($it['text'] ?? 'عرض/طلب'), 0, 140, 'UTF-8'),
            'badge' => $st === 'closed' ? 'مغلق (تم)' : ($st === 'paused' ? 'موقوف' : (($it['type'] ?? 'offer') === 'order' ? 'طلب' : 'عرض')),
            'status' => $st,
            'meta' => trim((string)($it['sender_name'] ?? '') . ' ' . (string)($it['phone'] ?? '')),
            'time' => (string)($it['time'] ?? (!empty($it['ts']) ? date('Y-m-d H:i', (int)$it['ts']) : ''))
        ];
    }
}

$intItems = []; $intKb = 0.0;
foreach ($intFiles as $if) {
    $intKb += $fSizeKb($if);
    foreach ($readJson($if) as $it) {
        if (!is_array($it)) continue;
        $intItems[] = [
            'id' => (string)($it['id'] ?? $it['code'] ?? ''),
            'code' => (string)($it['code'] ?? ''),
            'title' => mb_substr((string)($it['text'] ?? 'تعميم داخلي'), 0, 140, 'UTF-8'),
            'badge' => 'داخلي',
            'meta' => (string)($it['sender'] ?? 'الإدارة'),
            'time' => (string)($it['time'] ?? '')
        ];
    }
}

$histItems = []; $histKb = $fSizeKb($histFile);
if (file_exists($histFile)) {
    foreach ($readJson($histFile) as $secK => $pts) {
        $cnt = is_array($pts) ? count($pts) : 0;
        $histItems[] = [
            'id' => (string)$secK,
            'code' => (string)$secK,
            'title' => "سجل أسعار قطاع ({$secK}) — {$cnt} نقطة تاريخية",
            'badge' => 'سجل أسعار',
            'meta' => $cnt . ' قراءة مسجلة',
            'time' => ''
        ];
    }
}

$extraItems = []; $extraKb = 0.0;
$extraLabels = ['auctions' => 'مزاد سري', 'escrows' => 'ضمان مالي', 'ads' => 'إعلان/خبر'];
foreach ($extraFiles as $ek => $ef) {
    $extraKb += $fSizeKb($ef);
    foreach ($readJson($ef) as $it) {
        if (!is_array($it)) continue;
        $rid = (string)($it['id'] ?? $it['code'] ?? '');
        $extraItems[] = [
            'id' => $ek . ':' . $rid,
            'code' => (string)($it['code'] ?? $rid),
            'title' => mb_substr((string)($it['text'] ?? $it['description'] ?? $it['item'] ?? $extraLabels[$ek]), 0, 140, 'UTF-8'),
            'badge' => $extraLabels[$ek],
            'meta' => (string)($it['status'] ?? ''),
            'time' => (string)($it['created_at'] ?? (!empty($it['ts']) ? date('Y-m-d H:i', (int)$it['ts']) : ''))
        ];
    }
}

$notifItems = []; $notifKb = 0.0;
if ($pdoObj) {
    foreach ($notifTables as $tb) {
        if (!$tableExists($pdoObj, $tb)) continue;
        $hasTid = $hasCol($pdoObj, $tb, 'tenant_id');
        if ($scope !== 'saas' && !$hasTid) continue;
        try {
            $sql = "SELECT * FROM `{$tb}`" . ($scope !== 'saas' && $hasTid ? " WHERE tenant_id = ?" : "") . " ORDER BY id DESC LIMIT 40";
            $st = $pdoObj->prepare($sql);
            $st->execute($scope !== 'saas' && $hasTid ? [$tid] : []);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $txt = (string)($r['message'] ?? $r['title'] ?? $r['body'] ?? $r['action'] ?? $r['details'] ?? $tb);
                $notifItems[] = [
                    'id' => $tb . ':' . ($r['id'] ?? ''),
                    'code' => $tb . '#' . ($r['id'] ?? ''),
                    'title' => mb_substr($txt, 0, 140, 'UTF-8'),
                    'badge' => $tb === 'system_broadcasts' ? 'رسالة نظام' : ($tb === 'notifications' ? 'إشعار' : 'سجل عمليات'),
                    'meta' => (string)($r['username'] ?? $r['type'] ?? $tb),
                    'time' => (string)($r['created_at'] ?? $r['timestamp'] ?? '')
                ];
            }
            $stSz = $pdoObj->query("SELECT ROUND((data_length + index_length)/1024, 1) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = " . $pdoObj->quote($tb));
            $notifKb += (float)($stSz ? $stSz->fetchColumn() : 0);
        } catch (Throwable $eN) {}
    }
}

$categories = [
    ['key' => 'bourse_public',   'icon' => '📈', 'label' => 'أرشيف البورصة العامة (عروض وطلبات)',       'count' => count($pubItems),   'size_kb' => round($pubKb, 1),   'items' => array_slice(array_reverse($pubItems), 0, 80)],
    ['key' => 'bourse_internal', 'icon' => '🏢', 'label' => 'أرشيف البورصة الداخلية (التعاميم)',         'count' => count($intItems),   'size_kb' => round($intKb, 1),   'items' => array_slice(array_reverse($intItems), 0, 80)],
    ['key' => 'notifications',   'icon' => '🔔', 'label' => 'أرشيف الإشعارات ورسائل النظام والسجلات',     'count' => count($notifItems), 'size_kb' => round($notifKb, 1), 'items' => $notifItems],
    ['key' => 'bourse_extras',   'icon' => '⚡', 'label' => 'أرشيف المزادات والضمان المالي والإعلانات',   'count' => count($extraItems), 'size_kb' => round($extraKb, 1), 'items' => array_slice(array_reverse($extraItems), 0, 80)],
    ['key' => 'bourse_history',  'icon' => '📊', 'label' => 'أرشيف سجل الأسعار التاريخي',                 'count' => count($histItems),  'size_kb' => round($histKb, 1),  'items' => $histItems],
];
$totalKb = round($pubKb + $intKb + $notifKb + $extraKb + $histKb, 1);
$totalCount = array_sum(array_column($categories, 'count'));

// تنفيذ التنظيف التلقائي الذكي حسب السياسة (بالزمن أو بالحجم أو عند إيقاف الأرشفة)
$autoCleanedReason = '';
$daysLim = (int)($policy['auto_clean_days'] ?? 0);
$maxMbLim = (float)($policy['auto_clean_max_mb'] ?? 0.0);
$lastCleanTs = !empty($policy['last_auto_clean_at']) ? (int)@strtotime((string)$policy['last_auto_clean_at']) : 0;
$needSizeClean = ($maxMbLim > 0 && ($totalKb / 1024.0) >= $maxMbLim);
$needTimeClean = ($daysLim > 0 && $totalCount > 0 && ($lastCleanTs === 0 || (time() - $lastCleanTs) >= ($daysLim * 86400)));
$needOffClean  = (empty($policy['archive_enabled']) && $totalCount > 0);
if ($needSizeClean || $needTimeClean || $needOffClean) {
    foreach ($pubFiles as $pf) {
        $arr = $readJson($pf);
        $keep = array_values(array_filter($arr, static fn($it) => is_array($it) && ($it['status'] ?? 'active') !== 'closed'));
        @file_put_contents($pf, json_encode($keep, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }
    foreach ($intFiles as $if) @file_put_contents($if, '[]');
    if (file_exists($histFile)) @file_put_contents($histFile, '{}');
    foreach ($extraFiles as $ef) if (file_exists($ef)) @file_put_contents($ef, '[]');
    if ($needSizeClean || $needOffClean) $deleteNotifDb($pdoObj, $notifTables, $scope, $tid, null);
    $autoCleanedReason = $needOffClean ? 'disabled' : ($needSizeClean ? 'size_limit' : 'time_limit');
    $policy['last_auto_clean_at'] = date('Y-m-d H:i:s');
    @file_put_contents($policyFile, json_encode($policy, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

echo json_encode([
    'success' => true,
    'scope' => $scope,
    'policy' => $policy,
    'auto_cleaned_reason' => $autoCleanedReason,
    'total_count' => $totalCount,
    'total_size_kb' => $totalKb,
    'categories' => $categories
], JSON_UNESCAPED_UNICODE);
