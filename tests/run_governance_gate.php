<?php
declare(strict_types=1);

/**
 * =============================================================================
 * MAGAIEES ERP — Unified 1-Command WhatsApp Governance Regression Gate
 * =============================================================================
 * Mandatory pre-deploy / post-edit verification gate enforcing all 6 Pillars:
 *  1. Syntax validation (`php -l` & `node --check`) on ALL governed files
 *  2. Backend Governance, Accounting, CQRS, PIN & Outbox Suite
 *  3. WhatsApp Microservice, Baileys Stability & Frontend UI Governance Suite
 *
 * Usage: php tests/run_governance_gate.php
 */

$root = dirname(__DIR__);

$phpFiles = [
    'api/inbound/governance_core.php',
    'api/inbound_receipts.php',
    'api/ocr-financial.php',
    'includes/inbound-bankak-drawer.php',
    'whatsapp-governance.php',
    'send-receipt.php',
    'tests/verify_whatsapp_receipts_governance.php',
    'tests/run_governance_gate.php'
];

$jsFiles = [
    'whatsapp-service.mjs',
    'js/inbound-bankak-drawer-core.js',
    'js/single-cash-payment.js',
    'js/master-data-core.js',
    'tests/verify_whatsapp_service_governance.mjs'
];

function runStep(string $label, string $cmd, string $cwd): bool {
    echo "\n>>> {$label}\n";
    $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = proc_open($cmd, $descriptors, $pipes, $cwd);
    if (!is_resource($proc)) {
        echo "[FAIL] Could not spawn process: {$cmd}\n";
        return false;
    }
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($proc);
    if (trim((string)$out) !== '') echo trim((string)$out) . "\n";
    if (trim((string)$err) !== '') fwrite(STDERR, trim((string)$err) . "\n");
    return ($code === 0);
}

echo "=================================================================\n";
echo "  MAGAIEES ERP — ENTERPRISE WHATSAPP GOVERNANCE GATE (v2026.2)\n";
echo "=================================================================\n";

$allOk = true;

foreach ($phpFiles as $f) {
    if (!runStep("PHP Lint: {$f}", 'php -l ' . escapeshellarg($f), $root)) {
        $allOk = false;
    }
}

foreach ($jsFiles as $f) {
    if (!runStep("Node Syntax Check: {$f}", 'node --check ' . escapeshellarg($f), $root)) {
        $allOk = false;
    }
}

if (!runStep('Suite 1: Backend Governance, PIN, CQRS, Accounting & Outbox', 'php tests/verify_whatsapp_receipts_governance.php', $root)) {
    $allOk = false;
}

if (!runStep('Suite 2: WhatsApp Microservice, Baileys Stability & Frontend UI', 'node tests/verify_whatsapp_service_governance.mjs', $root)) {
    $allOk = false;
}

echo "\n=================================================================\n";
if ($allOk) {
    echo "  ✅ GOVERNANCE GATE PASSED — ZERO SYNTAX OR REGRESSION DEFECTS\n";
    echo "=================================================================\n";
    exit(0);
} else {
    fwrite(STDERR, "  ❌ GOVERNANCE GATE FAILED — FIX ISSUES BEFORE DEPLOYMENT\n");
    fwrite(STDERR, "=================================================================\n");
    exit(1);
}
