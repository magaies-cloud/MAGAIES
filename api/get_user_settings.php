<?php
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

$tenantId = resolveCurrentTenantId($pdo);
$rawUserId = isset($_GET['user_id']) ? trim((string)$_GET['user_id']) : 'default_user';
$scopedUserId = (strpos($rawUserId, 't' . $tenantId . '_') === 0) ? $rawUserId : ('t' . $tenantId . '_' . $rawUserId);

try {
    $tableExists = $pdo->query("SHOW TABLES LIKE 'user_settings'")->rowCount() > 0;
    
    if (!$tableExists) {
        echo json_encode(['status' => 'success', 'data' => []]);
        exit;
    }

    $defaultScopedUserId = 't' . $tenantId . '_default_user';
    $stmt = $pdo->prepare("SELECT user_id, setting_key, setting_value FROM user_settings WHERE user_id IN (?, ?)");
    $stmt->execute([$defaultScopedUserId, $scopedUserId]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $defaultSettings = [];
    $userSettings = [];
    foreach ($results as $row) {
        $decoded = json_decode($row['setting_value'], true);
        $val = (json_last_error() === JSON_ERROR_NONE) ? $decoded : $row['setting_value'];
        if ($row['user_id'] === $scopedUserId) {
            $userSettings[$row['setting_key']] = $val;
        } else {
            $defaultSettings[$row['setting_key']] = $val;
        }
    }
    $settings = array_merge($defaultSettings, $userSettings);
    if (isset($defaultSettings['magaiees_display_settings_v1']) && isset($userSettings['magaiees_display_settings_v1'])
        && is_array($defaultSettings['magaiees_display_settings_v1']) && is_array($userSettings['magaiees_display_settings_v1'])) {
        $defTs = (int)($defaultSettings['magaiees_display_settings_v1']['updatedAt'] ?? 0);
        $usrTs = (int)($userSettings['magaiees_display_settings_v1']['updatedAt'] ?? 0);
        if ($defTs > $usrTs) {
            $settings['magaiees_display_settings_v1'] = $defaultSettings['magaiees_display_settings_v1'];
        }
    }

    echo json_encode(['status' => 'success', 'data' => $settings], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log("Error fetching user settings: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database error.', 'data' => []]);
}
