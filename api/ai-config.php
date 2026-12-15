<?php
// =============================================================
// MAGAIEES ERP - Centralized AI Engine Configuration & Keys
// إدارة وتهيئة مفاتيح ونماذج الذكاء الاصطناعي المركزية
// =============================================================

if (!function_exists('isValidGeminiApiKeyFormat')) {
    function isValidGeminiApiKeyFormat($key) {
        $k = trim((string)$key);
        return ((strpos($k, 'AIza') === 0 || strpos($k, 'AQ.') === 0) && strlen($k) >= 30);
    }
}

if (!function_exists('getGeminiApiKey')) {
    function getGeminiApiKey($clientKey = null) {
        if (!empty($clientKey) && isValidGeminiApiKeyFormat($clientKey)) {
            return trim($clientKey);
        }

        $envKey = $_ENV['GEMINI_API_KEY'] ?? getenv('GEMINI_API_KEY');
        if (empty($envKey)) {
            foreach ([__DIR__ . '/../.env', __DIR__ . '/../../.env'] as $envFile) {
                if (!file_exists($envFile)) continue;
                $lines = @file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
                foreach ($lines as $line) {
                    $line = trim($line);
                    if (strpos($line, 'GEMINI_API_KEY=') === 0) {
                        $envKey = trim(substr($line, strlen('GEMINI_API_KEY=')));
                        $_ENV['GEMINI_API_KEY'] = $envKey;
                        @putenv('GEMINI_API_KEY=' . $envKey);
                        break 2;
                    }
                }
            }
        }
        if (empty($envKey) && file_exists(__DIR__ . '/config/secrets.local.php')) {
            $locSec = @include __DIR__ . '/config/secrets.local.php';
            if (is_array($locSec) && !empty($locSec['GEMINI_API_KEY'])) {
                $envKey = trim((string)$locSec['GEMINI_API_KEY']);
            }
        }
        if (!empty($envKey) && isValidGeminiApiKeyFormat($envKey)) {
            return trim($envKey);
        }

        if (!empty($clientKey)) return trim($clientKey);
        if (!empty($envKey)) return trim($envKey);
        return '';
    }
}

if (!function_exists('getGeminiModel')) {
    function getGeminiModel() {
        return 'gemini-3.8-flash';
    }
}

if (!function_exists('getGeminiFallbackModels')) {
    function getGeminiFallbackModels() {
        // Maximum-accuracy FREE-tier Vision model FIRST (`gemini-3.8-flash`), seamlessly falling back to `3.6-flash` and lite models on 429/503
        return ['gemini-3.8-flash', 'gemini-3.6-flash', 'gemini-3.5-flash-lite', 'gemini-3.1-flash-lite'];
    }
}
