<?php
declare(strict_types=1);

/**
 * Automated Verification Suite — Dual-Currency Opening Balance Sovereign Parity
 * Proves:
 *  1. Foreign Currency (USD): 6,000 USD @ 13,330 => 6,000 USD foreign AND 79,980,000 SDG local (NEVER 6,000 / 13,330 = $0.45!).
 *  2. Local Currency (SDG): 60,000 SDG @ system rate 13,000 => 60,000 SDG local AND $4.62 USD foreign.
 *  3. Legacy v1 DB records (where openingDebit stored FC=6000 while openingBalance stored SDG=79,980,000) auto-heal cleanly.
 *  4. Supplier credit/debit sign parity + Banks & Safes USD conversion parity.
 *  5. Edit idempotency: updating customer phone/name NEVER double-multiplies openingBalance or currentBalance.
 *  6. WhatsApp Welcome message + Canonical GL Engine + Mobile API + Desktop/Mobile JS parity.
 */

$root = dirname(__DIR__);
$passed = 0;
$failed = 0;

function ok(bool $cond, string $label): void {
    global $passed, $failed;
    if ($cond) {
        echo "[PASS] {$label}\n";
        $passed++;
    } else {
        echo "[FAIL] {$label}\n";
        $failed++;
    }
}

function near(float $a, float $b, float $tol = 0.02): bool {
    return abs($a - $b) <= $tol;
}

// Extract helper functions cleanly without triggering API HTTP side-effects
$saveSrc = (string)file_get_contents($root . '/api/save_master_data.php');
ok(strpos($saveSrc, 'function mgResolveMasterOpeningDualPHP') !== false, 'api/save_master_data.php defines mgResolveMasterOpeningDualPHP');
ok(strpos($saveSrc, 'function mgNormalizeMasterOpeningForSave') !== false, 'api/save_master_data.php defines mgNormalizeMasterOpeningForSave');

// Load governance_core.php (pure library) and canonical_gl_engine.php (pure library)
require_once $root . '/api/inbound/governance_core.php';
require_once $root . '/api/canonical_gl_engine.php';

// Evaluate pure opening-balance helper definitions from api/save_master_data.php in isolation
$fnMatch = preg_match('#function mgGetTenantUsdRateForMaster.*?return \$data;\s*\}#s', $saveSrc, $fm);
ok($fnMatch === 1, 'Extracted pure PHP opening-balance helpers from api/save_master_data.php');
if ($fnMatch === 1) {
    eval($fm[0]);
}

// --- 1. Pure Unit Tests (Always Run Locally & in Headless CI) ---
if (function_exists('mgResolveMasterOpeningDualPHP')) {
    // Case 1A: V2 USD Customer K (6,000 USD @ 13,330 => 79,980,000 SDG)
    $v2CustUsd = [
        'currency' => 'USD', 'exRate' => 13330, 'exchangeRate' => 13330,
        'openingDebit' => 79980000, 'openingCredit' => 0,
        'openingDebitFc' => 6000, 'openingCreditFc' => 0,
        'openingBalanceFc' => 6000, 'openingBalance' => 79980000,
        '_openingBaseVersion' => 2
    ];
    $r1 = mgResolveMasterOpeningDualPHP($v2CustUsd, 'customer', 13000.0);
    ok(near($r1['baseDebitSdg'], 79980000.0) && near($r1['baseSdgSigned'], 79980000.0) && near($r1['enteredSigned'], 6000.0) && near($r1['exRate'], 13330.0),
        "V2 USD Customer K: 6,000 USD @ 13,330 => {$r1['baseSdgSigned']} SDG / {$r1['enteredSigned']} USD");

    // Case 1B: Legacy v1 USD Customer K ALREADY in DB (openingDebit=6000 FC, openingBalance=79,980,000 SDG)
    $v1CustUsd = [
        'currency' => 'USD', 'exRate' => 13330,
        'openingDebit' => 6000, 'openingCredit' => 0,
        'openingBalanceFc' => 6000, 'openingBalance' => 79980000
    ];
    $r1Legacy = mgResolveMasterOpeningDualPHP($v1CustUsd, 'customer', 13000.0);
    ok(near($r1Legacy['baseDebitSdg'], 79980000.0) && near($r1Legacy['enteredSigned'], 6000.0),
        "Legacy v1 USD Customer K auto-healed: {$r1Legacy['baseSdgSigned']} SDG / {$r1Legacy['enteredSigned']} USD");

    // Case 2: V2 SDG Customer M (60,000 SDG @ sys rate 13,000 => $4.62 USD)
    $v2CustSdg = [
        'currency' => 'SDG', 'exRate' => 1,
        'openingDebit' => 60000, 'openingCredit' => 0,
        'openingDebitFc' => 60000, 'openingCreditFc' => 0,
        'openingBalanceFc' => 60000, 'openingBalance' => 60000,
        '_openingBaseVersion' => 2
    ];
    $r2 = mgResolveMasterOpeningDualPHP($v2CustSdg, 'customer', 13000.0);
    $r2Usd = round($r2['baseSdgSigned'] / 13000.0, 2);
    ok(near($r2['baseSdgSigned'], 60000.0) && near($r2Usd, 4.62),
        "V2 SDG Customer M: 60,000 SDG => {$r2['baseSdgSigned']} SDG / \${$r2Usd} USD @ 13,000");

    // Case 3: Supplier S (6,000 USD @ 13,330 Credit Normal)
    $v2SupUsd = [
        'currency' => 'USD', 'exRate' => 13330,
        'openingDebit' => 0, 'openingCredit' => 79980000,
        'openingDebitFc' => 0, 'openingCreditFc' => 6000,
        'openingBalanceFc' => 6000, 'openingBalance' => 79980000,
        'balance_type' => 'credit', '_openingBaseVersion' => 2
    ];
    $r3 = mgResolveMasterOpeningDualPHP($v2SupUsd, 'supplier', 13000.0);
    ok(near($r3['baseCreditSdg'], 79980000.0) && near($r3['baseSdgSigned'], 79980000.0) && near($r3['enteredSigned'], 6000.0),
        "V2 USD Supplier S: 6,000 USD @ 13,330 Credit => {$r3['baseCreditSdg']} SDG / {$r3['enteredSigned']} USD");

    // Case 4: Bank USD (10,000 USD @ 13,330)
    $v2BankUsd = [
        'currency' => 'USD', 'exRate' => 13330,
        'openingDebit' => 133300000, 'openingCredit' => 0,
        'openingDebitFc' => 10000, 'openingCreditFc' => 0,
        'openingBalanceFc' => 10000, 'openingBalance' => 133300000,
        '_openingBaseVersion' => 2
    ];
    $r4 = mgResolveMasterOpeningDualPHP($v2BankUsd, 'bank', 13000.0);
    ok(near($r4['baseSdgSigned'], 133300000.0) && near($r4['enteredSigned'], 10000.0),
        "V2 USD Bank: 10,000 USD @ 13,330 => {$r4['baseSdgSigned']} SDG / {$r4['enteredSigned']} USD");
}

// --- 2. WhatsApp Royal Onboarding Welcome Message Dual-Currency Proof ---
$wUsd = buildRoyalEntityOnboardingWelcomeMessage([
    'company_name' => 'مؤسسة الاختبار',
    'entity_name' => 'K',
    'entity_type' => 'customer',
    'phone' => '249912345678',
    'statement_pin' => '321',
    'opening_debit' => 79980000,
    'opening_credit' => 0,
    'opening_balance' => 79980000,
    'opening_debit_fc' => 6000,
    'opening_credit_fc' => 0,
    'opening_balance_fc' => 6000,
    'opening_base_version' => 2,
    'currency' => 'USD',
    'exchange_rate' => 13330
]);
ok(strpos($wUsd, '6,000.00 USD') !== false && strpos($wUsd, '79,980,000 ج.س @ 13,330') !== false,
    'WhatsApp Welcome (USD Customer K) shows 6,000.00 USD AND 79,980,000 ج.س @ 13,330');

$wSdg = buildRoyalEntityOnboardingWelcomeMessage([
    'company_name' => 'مؤسسة الاختبار',
    'entity_name' => 'M',
    'entity_type' => 'customer',
    'phone' => '249912345679',
    'statement_pin' => '322',
    'opening_debit' => 60000,
    'opening_credit' => 0,
    'opening_balance' => 60000,
    'opening_base_version' => 2,
    'currency' => 'SDG',
    'exchange_rate' => 1,
    'system_usd_rate' => 13000
]);
ok(strpos($wSdg, '60,000 ج.س') !== false && strpos($wSdg, '$4.62 USD') !== false,
    'WhatsApp Welcome (SDG Customer M) shows 60,000 ج.س AND $4.62 USD');

// --- 3. Static Cross-Layer Wiring & JS Syntax Balance Checks ---
$checks = [
    ['js/master-data-core.js', 'window.resolveMdOpeningDual'],
    ['js/master-data-core.js', 'window.updateMdOpeningFxPreview'],
    ['js/master-data-core.js', '_openingBaseVersion: 2'],
    ['master-data.php', 'cust-op-fx-preview'],
    ['master-data.php', 'sup-op-fx-preview'],
    ['master-data.php', 'bank-op-fx-preview'],
    ['master-data.php', 'safe-op-fx-preview'],
    ['js/mobile-master-data-2027.js', 'mgmdF_opFxPreview'],
    ['js/mobile-master-data-2027.js', 'mgmdF_exRate'],
    ['js/mobile-master-data-2027.js', '_openingBaseVersion: 2'],
    ['js/general-ledger.js', 'hasExactForeignOp'],
    ['js/mainbalances-report.js', 'hasExactFcMb'],
    ['js/preview-ledger.js', 'hasExactFcPl'],
    ['js/dashboard-zero-demo-live-2027.js', '_openingBaseVersion'],
    ['api/canonical_gl_engine.php', 'openingFcByCanon'],
    ['api/mobile_api.php', '$isAlreadyBase'],
    ['api/inbound_receipts.php', 'opening_debit_fc'],
];
foreach ($checks as [$rel, $needle]) {
    $c = (string)file_get_contents($root . '/' . $rel);
    ok(strpos($c, $needle) !== false, "{$rel} contains {$needle}");
}

// Balanced JS delimiters check on all edited JS files
$jsFiles = [
    'js/master-data-core.js',
    'js/mobile-master-data-2027.js',
    'js/general-ledger.js',
    'js/mainbalances-report.js',
    'js/preview-ledger.js',
    'js/dashboard-zero-demo-live-2027.js',
    'js/mobile-ai-automation-2027.js',
];
foreach ($jsFiles as $jf) {
    $src = (string)file_get_contents($root . '/' . $jf);
    $len = strlen($src);
    $stack = [];
    $modes = ['code'];
    $inS = false; $inD = false; $inLC = false; $inBC = false; $inRx = false; $inRxCls = false;
    $lastSig = '';
    $err = '';
    for ($i = 0; $i < $len; $i++) {
        $ch = $src[$i];
        $nx = ($i + 1 < $len) ? $src[$i + 1] : '';
        $mode = $modes[count($modes) - 1];
        if ($inLC) { if ($ch === "\n") $inLC = false; continue; }
        if ($inBC) { if ($ch === '*' && $nx === '/') { $inBC = false; $i++; } continue; }
        if ($inS) { if ($ch === '\\') { $i++; continue; } if ($ch === "'") { $inS = false; $lastSig = "'"; } continue; }
        if ($inD) { if ($ch === '\\') { $i++; continue; } if ($ch === '"') { $inD = false; $lastSig = '"'; } continue; }
        if ($inRx) {
            if ($ch === '\\') { $i++; continue; }
            if ($ch === '[') { $inRxCls = true; continue; }
            if ($ch === ']') { $inRxCls = false; continue; }
            if ($ch === '/' && !$inRxCls) { $inRx = false; $lastSig = 'R'; }
            continue;
        }
        if ($mode === 'tmpl') {
            if ($ch === '\\') { $i++; continue; }
            if ($ch === '`') { array_pop($modes); $lastSig = '`'; continue; }
            if ($ch === '$' && $nx === '{') { $modes[] = 'expr'; $stack[] = '${'; $i++; $lastSig = '{'; continue; }
            continue;
        }
        if ($ch === '/' && $nx === '/') { $inLC = true; $i++; continue; }
        if ($ch === '/' && $nx === '*') { $inBC = true; $i++; continue; }
        if ($ch === "'") { $inS = true; continue; }
        if ($ch === '"') { $inD = true; continue; }
        if ($ch === '`') { $modes[] = 'tmpl'; continue; }
        if ($ch === '/' && in_array($lastSig, ['', '(', '[', '{', ',', ';', ':', '=', '!', '?', '&', '|', 'r'], true)) {
            $inRx = true; $inRxCls = false; continue;
        }
        if ($ch === '{' || $ch === '(' || $ch === '[') { $stack[] = $ch; $lastSig = $ch; continue; }
        if ($ch === '}' || $ch === ')' || $ch === ']') {
            $top = array_pop($stack);
            if ($ch === '}' && $top === '${') { array_pop($modes); $lastSig = '}'; continue; }
            $map = ['}' => '{', ')' => '(', ']' => '['];
            if ($top !== $map[$ch]) { $err = "mismatch {$ch} vs " . ($top ?? 'EMPTY') . " at offset {$i}"; break; }
            $lastSig = $ch; continue;
        }
        if (!ctype_space($ch)) {
            if (ctype_alnum($ch) || $ch === '_' || $ch === '$') {
                $prev = ($i > 0) ? $src[$i - 1] : '';
                if (!ctype_alnum($prev) && $prev !== '_') {
                    $tail = substr($src, $i, 7);
                    if (preg_match('/^(return|typeof|case)\b/', $tail)) { $lastSig = 'r'; continue; }
                }
                $lastSig = 'id';
            } else {
                $lastSig = $ch;
            }
        }
    }
    ok($err === '' && empty($stack) && count($modes) === 1, "JS syntax balanced: {$jf}" . ($err ? " ({$err})" : (!empty($stack) ? ' (unclosed ' . count($stack) . ')' : '')));
}

// --- 4. Live MySQL Sandbox End-to-End Proof (Auto-Skips Safely on Headless CI without MySQL) ---
$hasLiveMySQL = false;
$pdo = null;
try {
    if (file_exists($root . '/api/db.php')) {
        require_once $root . '/api/db.php';
        if (file_exists($root . '/db_bridge.php')) require_once $root . '/db_bridge.php';
        if (function_exists('getDBConnection')) {
            $ret = getDBConnection();
            if ($ret instanceof PDO) $pdo = $ret;
        }
        if (!($pdo instanceof PDO) && isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
            $pdo = $GLOBALS['pdo'];
        }
        if ($pdo instanceof PDO && $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $pdo->query('SELECT 1 FROM customers LIMIT 0');
            $hasLiveMySQL = true;
        }
    }
} catch (Throwable $e) {
    $hasLiveMySQL = false;
}

if ($hasLiveMySQL && $pdo instanceof PDO && function_exists('mgNormalizeMasterOpeningForSave')) {
    $testTid = 999712;
    try {
        // Ensure clean sandbox tenant
        try {
            $pdo->prepare("INSERT IGNORE INTO tenants (id, company_name, status) VALUES (?, 'DualFX Sandbox', 'active')")->execute([$testTid]);
        } catch (Throwable $eTen) {
            try { $pdo->prepare("INSERT IGNORE INTO tenants (id, company_name) VALUES (?, 'DualFX Sandbox')")->execute([$testTid]); } catch (Throwable $eTen2) {}
        }
        foreach (['customers', 'suppliers', 'banks', 'safes'] as $t) {
            $pdo->prepare("DELETE FROM `{$t}` WHERE tenant_id = ?")->execute([$testTid]);
        }
        $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, '13000') ON DUPLICATE KEY UPDATE setting_value = '13000'")->execute(['tenant_rate_' . $testTid]);

        // Save 1: Customer K (6,000 USD @ 13,330) — raw legacy/mobile style without _openingBaseVersion
        $cK = mgNormalizeMasterOpeningForSave([
            'id' => 'CUST-K-FX', 'name' => 'Customer K USD',
            'currency' => 'USD', 'exRate' => 13330,
            'openingBalance' => 6000
        ], 'customer', $pdo, $testTid, null);
        ok(near((float)$cK['openingBalance'], 79980000.0) && near((float)$cK['openingDebit'], 79980000.0) && near((float)$cK['openingBalanceFc'], 6000.0),
            "Live Sandbox Save Customer K (raw 6,000 USD @ 13,330) => {$cK['openingBalance']} SDG & {$cK['openingBalanceFc']} USD");

        $pdo->prepare("INSERT INTO customers (tenant_id, customer_id, data) VALUES (?, ?, ?)")
            ->execute([$testTid, $cK['id'], json_encode($cK, JSON_UNESCAPED_UNICODE)]);

        // Save 1B: Edit Idempotency — re-save Customer K changing phone ONLY (must NEVER double-multiply!)
        $cKEdit = mgNormalizeMasterOpeningForSave(array_merge($cK, ['phone' => '249911111111']), 'customer', $pdo, $testTid, $cK);
        ok(near((float)$cKEdit['openingBalance'], 79980000.0) && near((float)$cKEdit['currentBalance'], 79980000.0) && near((float)$cKEdit['openingBalanceFc'], 6000.0),
            "Edit Idempotency Customer K: stays {$cKEdit['currentBalance']} SDG & {$cKEdit['openingBalanceFc']} USD (zero double-multiply)");

        // Save 2: Legacy v1 USD Customer ALREADY in DB (openingDebit=6000, openingBalanceFc=6000, openingBalance=79,980,000)
        $cLegacy = [
            'id' => 'CUST-K-LEG', 'name' => 'Customer K Legacy',
            'currency' => 'USD', 'exRate' => 13330,
            'openingDebit' => 6000, 'openingCredit' => 0,
            'openingBalanceFc' => 6000, 'openingBalance' => 79980000, 'currentBalance' => 79980000
        ];
        $pdo->prepare("INSERT INTO customers (tenant_id, customer_id, data) VALUES (?, ?, ?)")
            ->execute([$testTid, $cLegacy['id'], json_encode($cLegacy, JSON_UNESCAPED_UNICODE)]);

        // Save 3: SDG Customer M (60,000 SDG)
        $cM = mgNormalizeMasterOpeningForSave([
            'id' => 'CUST-M-SDG', 'name' => 'Customer M SDG',
            'currency' => 'SDG', 'exRate' => 1,
            'openingDebit' => 60000, 'openingCredit' => 0,
            'openingDebitFc' => 60000, 'openingCreditFc' => 0,
            'openingBalanceFc' => 60000, 'openingBalance' => 60000,
            '_openingBaseVersion' => 2
        ], 'customer', $pdo, $testTid, null);
        $pdo->prepare("INSERT INTO customers (tenant_id, customer_id, data) VALUES (?, ?, ?)")
            ->execute([$testTid, $cM['id'], json_encode($cM, JSON_UNESCAPED_UNICODE)]);

        // Save 4: USD Supplier S (6,000 USD @ 13,330 Credit)
        $sUsd = mgNormalizeMasterOpeningForSave([
            'id' => 'SUP-S-USD', 'name' => 'Supplier S USD',
            'currency' => 'USD', 'exRate' => 13330,
            'openingDebit' => 0, 'openingCredit' => 79980000,
            'openingDebitFc' => 0, 'openingCreditFc' => 6000,
            'openingBalanceFc' => 6000, 'openingBalance' => 79980000,
            'balance_type' => 'credit', '_openingBaseVersion' => 2
        ], 'supplier', $pdo, $testTid, null);
        $pdo->prepare("INSERT INTO suppliers (tenant_id, supplier_id, data) VALUES (?, ?, ?)")
            ->execute([$testTid, $sUsd['id'], json_encode($sUsd, JSON_UNESCAPED_UNICODE)]);

        // Save 5: USD Bank B (10,000 USD @ 13,330)
        $bUsd = mgNormalizeMasterOpeningForSave([
            'id' => 'BANK-B-USD', 'name' => 'Bank B USD',
            'currency' => 'USD', 'exRate' => 13330,
            'openingBalance' => 10000
        ], 'bank', $pdo, $testTid, null);
        $pdo->prepare("INSERT INTO banks (tenant_id, data) VALUES (?, ?)")
            ->execute([$testTid, json_encode($bUsd, JSON_UNESCAPED_UNICODE)]);

        // Run Canonical GL Engine against live MySQL sandbox with system USD rate = 13,000
        $gl = mgBuildCanonicalTenantGL($pdo, $testTid, 13000.0);
        $accs = $gl['accounts'] ?? [];

        $aK = $accs['cust-CUST-K-FX'] ?? null;
        ok($aK && near((float)$aK['openingSdg'], 79980000.0) && near((float)$aK['openingUsd'], 6000.0) && near((float)$aK['endingUsd'], 6000.0),
            'Canonical GL Customer K (v2 USD): ' . ($aK ? "{$aK['endingSdg']} SDG / \${$aK['endingUsd']} USD" : 'MISSING'));

        $aLeg = $accs['cust-CUST-K-LEG'] ?? null;
        ok($aLeg && near((float)$aLeg['openingSdg'], 79980000.0) && near((float)$aLeg['openingUsd'], 6000.0) && near((float)$aLeg['endingUsd'], 6000.0),
            'Canonical GL Customer K Legacy v1: ' . ($aLeg ? "{$aLeg['endingSdg']} SDG / \${$aLeg['endingUsd']} USD" : 'MISSING'));

        $aM = $accs['cust-CUST-M-SDG'] ?? null;
        ok($aM && near((float)$aM['openingSdg'], 60000.0) && near((float)$aM['openingUsd'], 4.62) && near((float)$aM['endingUsd'], 4.62),
            'Canonical GL Customer M (60,000 SDG @ 13,000): ' . ($aM ? "{$aM['endingSdg']} SDG / \${$aM['endingUsd']} USD" : 'MISSING'));

        $aS = $accs['supp-SUP-S-USD'] ?? null;
        ok($aS && near((float)$aS['openingSdg'], -79980000.0) && near((float)$aS['openingUsd'], -6000.0),
            'Canonical GL Supplier S (6,000 USD @ 13,330 Credit): ' . ($aS ? "{$aS['endingSdg']} SDG / \${$aS['endingUsd']} USD" : 'MISSING'));

        $aB = $accs['bank-BANK-B-USD'] ?? null;
        ok($aB && near((float)$aB['openingSdg'], 133300000.0) && near((float)$aB['openingUsd'], 10000.0),
            'Canonical GL Bank B (10,000 USD @ 13,330): ' . ($aB ? "{$aB['endingSdg']} SDG / \${$aB['endingUsd']} USD" : 'MISSING'));
    } finally {
        foreach (['customers', 'suppliers', 'banks', 'safes'] as $t) {
            try { $pdo->prepare("DELETE FROM `{$t}` WHERE tenant_id = ?")->execute([$testTid]); } catch (Throwable $e) {}
        }
        try { $pdo->prepare("DELETE FROM global_settings WHERE setting_key = ?")->execute(['tenant_rate_' . $testTid]); } catch (Throwable $e) {}
        try { $pdo->prepare("DELETE FROM tenants WHERE id = ?")->execute([$testTid]); } catch (Throwable $e) {}
    }
} else {
    echo "[INFO] Headless CI mode (no MySQL): pure dual-currency & static parity checks executed.\n";
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
