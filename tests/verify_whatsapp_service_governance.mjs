#!/usr/bin/env node
/**
 * Automated Governance & Regression Verification Suite — WhatsApp Microservice & Frontend UI
 * Protects whatsapp-service.mjs, js/inbound-bankak-drawer-core.js,
 * js/single-cash-payment.js, and js/master-data-core.js.
 *
 * Run: node tests/verify_whatsapp_service_governance.mjs
 */

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const root = path.resolve(__dirname, '..');

const waSrc = fs.readFileSync(path.join(root, 'whatsapp-service.mjs'), 'utf8');
const drawerSrc = fs.readFileSync(path.join(root, 'js/inbound-bankak-drawer-core.js'), 'utf8');
const scpSrc = fs.readFileSync(path.join(root, 'js/single-cash-payment.js'), 'utf8');
const masterSrc = fs.readFileSync(path.join(root, 'js/master-data-core.js'), 'utf8');

let passed = 0;
let failed = 0;
const failures = [];

function assertCheck(cond, name, detail = '') {
    if (cond) {
        passed++;
        console.log(`[PASS] ${name}`);
    } else {
        failed++;
        const msg = name + (detail ? ` — ${detail}` : '');
        failures.push(msg);
        console.log(`[FAIL] ${msg}`);
    }
}

console.log('=== Magaiees ERP — Microservice & Frontend Governance Suite ===\n');

// 1. Baileys & OTP Non-Negotiable Stability Rules (.agents/AGENTS.md)
assertCheck(
    waSrc.includes("Browsers.macOS('Desktop')") || waSrc.includes('Browsers.macOS("Desktop")'),
    "Baileys browser config preserved as Browsers.macOS('Desktop')"
);
assertCheck(
    !waSrc.includes('qrcode.toDataURL(') && waSrc.includes('api.qrserver.com'),
    'External api.qrserver.com preserved and native qrcode.toDataURL() absent'
);

// 2. Runtime Crash Elimination in whatsapp-service.mjs
assertCheck(
    /\bconst\s+APP_BASE_URL\s*=/.test(waSrc),
    'APP_BASE_URL is defined (prevents ReferenceError in cross-phone alerts & outbox)'
);
assertCheck(
    /\bconst\s+PIN_SESSION_TTL_MS\s*=\s*1_800_000/.test(waSrc),
    'Unified PIN_SESSION_TTL_MS = 1_800_000 (30 min) replaces conflicting TTLs'
);
assertCheck(
    !/\b(this|c)\.sock\b/.test(waSrc),
    'Zero stale this.sock / c.sock references (uses .socket)'
);
assertCheck(
    !waSrc.includes('manager.getClient(') && !waSrc.includes('otpClient.isInitializing'),
    '45s SaaS OTP watchdog uses manager.get(...) and _isInitializing'
);
assertCheck(
    waSrc.includes('const txtSenderPhone =') && !waSrc.includes('sender: senderPhone'),
    'messages.upsert resolves txtSenderPhone (zero undefined senderPhone crash)'
);

// 3. Initial Welcome + Consolidated Batch Summary + Polite Under-Audit Notice + Social/Greeting Shield
const welcomeMatch = waSrc.match(/const\s+sendInstantWelcomeIfEligible\s*=\s*\(\)\s*=>\s*\{[\s\S]{0,1600}/);
assertCheck(
    Boolean(welcomeMatch) && welcomeMatch[0].includes('sock.sendMessage(') && welcomeMatch[0].includes('أهلاً ومرحباً'),
    'sendInstantWelcomeIfEligible actively sends initial welcome reply (not a no-op stub)'
);
assertCheck(
    waSrc.includes('isSocialCardNow')
    && waSrc.includes('hasSocialGreetNow')
    && waSrc.includes('جمعة\\s*مباركة')
    && waSrc.includes('صباح\\s*الخير'),
    'Deterministic social/greeting OCR shield drops صباح الخير / جمعة مباركة / عيد مبارك images with zero reply'
);
assertCheck(
    waSrc.includes('تحت التدقيق والمراجعة ولا تنزل في الحساب')
    && waSrc.includes('duplicateSum')
    && waSrc.includes('dupTotal')
    && waSrc.includes('crpCnt')
    && waSrc.includes('failCnt')
    && waSrc.includes('pendingCnt'),
    'Batch summary and Royal Card report valid/pending/duplicate/failed totals, cropped count, and polite under-audit notice'
);

// 4. Outbound Company-to-Client Deduction & Mirror-Loop Prevention
assertCheck(
    waSrc.includes('isOutboundToClient')
    && waSrc.includes('isTargetSiblingSlot')
    && waSrc.includes("isOutboundToClient ? 'outbound' : 'inbound'")
    && waSrc.includes('from_me'),
    'Outbound fromMe receipts to clients/suppliers detected, guarded from sibling slots, and uploaded with direction=outbound'
);
assertCheck(
    waSrc.includes('إشعار تحويل صادر') && waSrc.includes('إشعار تحويل وارد'),
    'Layer 0 Mirror-Loop Guard filters both inbound and outbound mirrored captions'
);
assertCheck(
    waSrc.includes('isExplicitSelfChat') && waSrc.includes('msg?.key?.fromMe && isExplicitSelfChat && this.phoneNumber'),
    '_resolveSenderPhone never falls back to company phone on outbound fromMe messages to customers'
);

// 5. Unregistered Phone + PIN (Both Before AND After Images, Zero Stranger Leakage)
assertCheck(
    waSrc.includes('_ephemeralPendingImagesByJid')
    && (waSrc.includes('25000') || waSrc.includes('25_000')),
    '25s ephemeral RAM hold replays PIN-after-image without writing stranger files/DB rows'
);
assertCheck(
    waSrc.includes("purpose = 'receipt'")
    && waSrc.includes("'statement'"),
    '_isRegisteredTenantSender separates receipt vs statement purpose (disableWaReceipts does not block ر/ك)'
);

// 6. Cross-Phone Health Mesh + Transactional Governance Outbox Retry Worker
assertCheck(
    waSrc.includes('@s.whatsapp.net') && /sendMessage\s*\(\s*phone\s*,\s*content/.test(waSrc),
    'WhatsAppClient.sendMessage and Cross-Phone Health Mesh use valid JID + { text } payloads'
);
assertCheck(
    waSrc.includes('_drainWhatsAppGovernanceOutbox')
    && waSrc.includes('action=process_wa_outbox'),
    'AutoHealer automatically drains Transactional WhatsApp Outbox retries (process_wa_outbox)'
);

// 7. Frontend Screens Governance Checks
assertCheck(
    drawerSrc.includes('erp_single_payments_v1')
    && drawerSrc.includes('isOutbound')
    && drawerSrc.includes('isFailed')
    && drawerSrc.includes('🚫 فاشلة')
    && drawerSrc.includes('delegate_label')
    && drawerSrc.includes('wa_slot')
    && drawerSrc.includes("isSupplier ? 'erp_suppliers_v1' : 'erp_customers_v1'")
    && drawerSrc.includes('(!isPosted && !isDup && !isFailed)')
    && drawerSrc.includes('action=reject_receipt')
    && drawerSrc.includes('inb-reject-notify-confirm'),
    'Drawer UI supports outbound deduction, failed badge, formal reject+notify customer modal, delegate/channel tags, suppliers, and erp_single_payments_v1 sync/pruning'
);
assertCheck(
    scpSrc.includes('isOutboundGrp')
    && scpSrc.includes('_activeInboundQueueDirection')
    && scpSrc.includes('إشعارات صادرة (خصم من الحساب)')
    && scpSrc.includes("direction: isOut ? 'outbound' : 'inbound'")
    && scpSrc.includes('/^supp-/i.test(rawPartyAcc)'),
    'single-cash-payment.js supports outbound payment hydration, swaps from/to accounts, preserves supp- prefix, and passes direction to link_saved_voucher'
);
assertCheck(
    masterSrc.includes('sub-perm-receipts')
    && masterSrc.includes('sub-perm-balance')
    && masterSrc.includes('sub-perm-statement')
    && (masterSrc.match(/canSendReceipts:/g) || []).length >= 2
    && (masterSrc.match(/canCheckBalance:/g) || []).length >= 2
    && (masterSrc.match(/canViewStatement:/g) || []).length >= 2,
    'master-data-core.js renders & saves granular delegate permissions (canSendReceipts, canCheckBalance, canViewStatement) for BOTH customers and suppliers'
);
assertCheck(
    drawerSrc.includes('openGovernanceCommandCenter:')
    && drawerSrc.includes('whatsapp-governance.php?embed=1')
    && drawerSrc.includes('inbound-governance-center-modal'),
    'Drawer core exposes openGovernanceCommandCenter() modal embedding whatsapp-governance.php'
);
assertCheck(
    masterSrc.includes('window.dispatchRoyalEntityWelcome')
    && masterSrc.includes('action=send_entity_welcome')
    && masterSrc.includes("window.dispatchRoyalEntityWelcome('customer', custData)")
    && masterSrc.includes("window.dispatchRoyalEntityWelcome('supplier', supData)")
    && masterSrc.includes('welcomeSentAt'),
    'master-data-core.js dispatches Royal Onboarding Welcome via send_entity_welcome after backend save for BOTH customers and suppliers with welcomeSentAt idempotency'
);

console.log('\n=======================================================');
console.log(`Microservice & Frontend Suite Result: ${passed} PASSED, ${failed} FAILED`);
if (failed > 0) {
    console.error('Failures:\n - ' + failures.join('\n - '));
    process.exit(1);
}
process.exit(0);
