<?php
/**
 * Automated Multi-Tenant Cryptographic & Isolation Invariant Verification Suite.
 * Run via CLI: php tests/verify_tenant_isolation_invariants.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/../api/crypto_tenant_isolation.php';

$failures = [];
$checks = 0;

function assertInvariant(bool $cond, string $name, array &$failures, int &$checks): void {
    $checks++;
    if (!$cond) $failures[] = "FAILED: {$name}";
}

// 1. Property-based Cryptographic Isolation Proof (25 distinct tenant pairs)
for ($i = 1; $i <= 25; $i++) {
    $tidA = 100 + $i;
    $tidB = 200 + $i;
    $secret = 'LEDGER_BALANCE_' . bin2hex(random_bytes(8));
    $ct = mg_tenant_encrypt($tidA, $secret, 'ledger');
    assertInvariant(mg_tenant_decrypt($tidA, $ct, 'ledger') === $secret, "Decrypt own ciphertext T#{$tidA}", $failures, $checks);
    assertInvariant(mg_tenant_decrypt($tidB, $ct, 'ledger') === null, "Cross-tenant decrypt MUST fail T#{$tidA}->T#{$tidB}", $failures, $checks);
    assertInvariant(mg_tenant_decrypt($tidA, $ct, 'other_ctx') === null, "Cross-context AAD decrypt MUST fail T#{$tidA}", $failures, $checks);
    assertInvariant(mg_tenant_derive_key($tidA, 'ledger') !== mg_tenant_derive_key($tidB, 'ledger'), "Distinct HKDF keys T#{$tidA} vs T#{$tidB}", $failures, $checks);
}

// 2. Token Forgery & Cross-Tenant Tampering Proof
$tok = mg_tenant_sign_token(12, 1, 3600);
$ver = mg_tenant_verify_token($tok);
assertInvariant($ver !== null && (int)$ver['t'] === 12, 'Valid token verifies to exact tenant 12', $failures, $checks);
$parts = explode('.', $tok);
$forgedBody = rtrim(strtr(base64_encode(json_encode(['t' => 99, 'u' => 1, 'exp' => time() + 3600])), '+/', '-_'), '=');
$forgedTok = 'MGD1.' . $forgedBody . '.' . $parts[2];
assertInvariant(mg_tenant_verify_token($forgedTok) === null, 'Tampered tenant_id token MUST be rejected', $failures, $checks);

// 3. Zero-Demo Source Invariant Proof
$root = dirname(__DIR__);
$mustClean = ['js/app.js', 'js/master-banks-helper.js', 'js/master-data-core.js', 'js/multi-cash-payment.js', 'js/accounting_reconciliation.js', 'js/inbound-bankak-drawer-core.js', 'api_index.php', 'api/services/EmailService.php'];
$banned = ['شركة مصنع الأسعد للحديد والصلب', 'آية مهدي', 'همس مهدي', 'مهدي مصر', 'محمد عمار', 'fallback_otp'];
foreach ($mustClean as $rel) {
    $txt = @file_get_contents($root . '/' . $rel);
    assertInvariant($txt !== false, "File readable: {$rel}", $failures, $checks);
    if ($txt !== false) {
        foreach ($banned as $needle) {
            assertInvariant(strpos($txt, $needle) === false, "Zero-demo invariant ({$needle}) in {$rel}", $failures, $checks);
        }
        assertInvariant(!preg_match('/xkeysib-[a-f0-9]{24,}/i', $txt), "No hardcoded Brevo API key in {$rel}", $failures, $checks);
    }
}

if (!empty($failures)) {
    fwrite(STDERR, "INVARIANT VERIFICATION FAILED (" . count($failures) . "/{$checks}):\n" . implode("\n", $failures) . "\n");
    exit(1);
}
echo "VERIFIED: {$checks}/{$checks} Cryptographic & Multi-Tenant Isolation Invariants PASSED (100%).\n";
exit(0);
