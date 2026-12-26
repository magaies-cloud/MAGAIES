/**
 * AL-SAYTARA ERP 2027 — Wave 2 Sovereign Biometric Guard (WebAuthn FaceID / Fingerprint)
 * & Real-Time AI Anomaly Radar Client
 * ═══════════════════════════════════════════════════════════════════════════════════════
 * - Native 1-second FaceID / Fingerprint approval via WebAuthn Platform Authenticator
 * - Seamless Manager PIN fallback when hardware biometrics are unavailable
 * - Single-use cryptographic challenges & 60s HMAC-SHA256 approval tokens
 * - Integrates with Wave 1 Idle Lock Shield & Governance Command Center
 */
(function () {
  'use strict';
  if (window.MgBiometricGuard) return;

  const API_URL = 'api/sovereign_governance_v2_api.php';
  let enrolledCache = false;
  let statusLoaded = false;

  function b64UrlToBuf(b64url) {
    const s = String(b64url || '').replace(/-/g, '+').replace(/_/g, '/');
    const pad = s.length % 4 ? '='.repeat(4 - (s.length % 4)) : '';
    const bin = atob(s + pad);
    const out = new Uint8Array(bin.length);
    for (let i = 0; i < bin.length; i++) out[i] = bin.charCodeAt(i);
    return out.buffer;
  }

  function bufToB64Url(buf) {
    const bytes = new Uint8Array(buf);
    let bin = '';
    for (let i = 0; i < bytes.length; i++) bin += String.fromCharCode(bytes[i]);
    return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
  }

  function isWebAuthnSupported() {
    return Boolean(window.PublicKeyCredential && navigator.credentials && window.isSecureContext);
  }

  async function refreshStatus() {
    try {
      const r = await fetch(API_URL + '?action=status', { credentials: 'same-origin' });
      if (!r.ok) return null;
      const j = await r.json();
      if (j && j.success) {
        enrolledCache = Boolean(j.biometric_enrolled);
        statusLoaded = true;
      }
      return j;
    } catch (_) {
      return null;
    }
  }

  async function enroll(deviceLabel) {
    if (!isWebAuthnSupported()) {
      return { success: false, error: 'متصفح هذا الجهاز لا يدعم البصمة الحيوية WebAuthn أو الاتصال غير مشفر HTTPS.' };
    }
    const optRes = await fetch(API_URL + '?action=biometric_register_options', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'biometric_register_options' })
    });
    const optJson = await optRes.json();
    if (!optJson || !optJson.success || !optJson.options) {
      return { success: false, error: (optJson && optJson.error) || 'تعذر تهيئة تسجيل البصمة' };
    }

    const opts = optJson.options;
    const publicKey = {
      challenge: b64UrlToBuf(opts.challenge),
      rp: opts.rp,
      user: {
        id: b64UrlToBuf(opts.user.id),
        name: opts.user.name,
        displayName: opts.user.displayName
      },
      pubKeyCredParams: opts.pubKeyCredParams,
      timeout: opts.timeout || 60000,
      attestation: opts.attestation || 'none',
      authenticatorSelection: opts.authenticatorSelection,
      excludeCredentials: (opts.excludeCredentials || []).map((c) => ({ type: 'public-key', id: b64UrlToBuf(c.id) }))
    };

    let cred;
    try {
      cred = await navigator.credentials.create({ publicKey });
    } catch (err) {
      return { success: false, error: 'تم إلغاء قراءة البصمة أو تعذر الوصول لمستشعر الجهاز.' };
    }
    if (!cred) return { success: false, error: 'لم تُستلم بيانات البصمة' };

    const spki = (cred.response && typeof cred.response.getPublicKey === 'function' && cred.response.getPublicKey())
      ? bufToB64Url(cred.response.getPublicKey()) : '';

    const verRes = await fetch(API_URL, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'biometric_register_verify',
        credential_id: bufToB64Url(cred.rawId),
        client_data_json: bufToB64Url(cred.response.clientDataJSON),
        attestation_object: cred.response.attestationObject ? bufToB64Url(cred.response.attestationObject) : '',
        public_key_spki: spki,
        device_label: deviceLabel || (/iPhone|iPad/i.test(navigator.userAgent) ? 'آيفون المدير (FaceID/TouchID)' : (/Android/i.test(navigator.userAgent) ? 'جوال أندرويد المدير (بصمة)' : 'جهاز المدير'))
      })
    });
    const verJson = await verRes.json();
    if (verJson && verJson.success) {
      enrolledCache = true;
      statusLoaded = true;
    }
    return verJson || { success: false, error: 'فشل حفظ البصمة' };
  }

  async function authenticateBiometric(actionCode, summary, amountSdg) {
    if (!isWebAuthnSupported()) return { success: false, fallbackPin: true };
    const optRes = await fetch(API_URL, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'biometric_auth_options',
        action_code: actionCode || 'critical_approval',
        amount_sdg: Number(amountSdg || 0)
      })
    });
    const optJson = await optRes.json();
    if (!optJson || !optJson.success || !optJson.options) {
      return { success: false, fallbackPin: true, error: optJson && optJson.error };
    }

    const opts = optJson.options;
    const publicKey = {
      challenge: b64UrlToBuf(opts.challenge),
      rpId: opts.rpId,
      timeout: opts.timeout || 60000,
      userVerification: 'required',
      allowCredentials: (opts.allowCredentials || []).map((c) => ({ type: 'public-key', id: b64UrlToBuf(c.id) }))
    };

    let assertion;
    try {
      assertion = await navigator.credentials.get({ publicKey });
    } catch (_) {
      return { success: false, canceled: true, error: 'تم إلغاء التحقق بالبصمة' };
    }
    if (!assertion) return { success: false, error: 'لم يتم التحقق من البصمة' };

    const verRes = await fetch(API_URL, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'biometric_auth_verify',
        credential_id: bufToB64Url(assertion.rawId),
        client_data_json: bufToB64Url(assertion.response.clientDataJSON),
        authenticator_data: bufToB64Url(assertion.response.authenticatorData),
        signature: bufToB64Url(assertion.response.signature),
        summary: summary || 'اعتماد عملية حساسة'
      })
    });
    return await verRes.json();
  }

  function promptPinFallback(label, actionCode, amountSdg) {
    return new Promise((resolve) => {
      let ov = document.getElementById('mgPinApprovalOverlay');
      if (!ov) {
        ov = document.createElement('div');
        ov.id = 'mgPinApprovalOverlay';
        ov.style.cssText = 'position:fixed;inset:0;z-index:2147483635;background:rgba(2,6,23,.82);display:flex;align-items:center;justify-content:center;padding:14px;direction:rtl;font-family:Cairo,Tajawal,sans-serif';
        document.body.appendChild(ov);
      }
      ov.style.display = 'flex';
      ov.innerHTML = `
        <div style="width:100%;max-width:370px;background:#0f172a;color:#f8fafc;border:2px solid #f59e0b;border-radius:20px;padding:18px;display:grid;gap:10px;box-shadow:0 20px 50px rgba(0,0,0,.65)">
          <div style="font-size:.96rem;font-weight:900;color:#fbbf24">🔐 اعتماد المدير السري (حوكمة حساسة)</div>
          <div style="font-size:.8rem;color:#cbd5e1;line-height:1.5">${label || 'يلزم اعتماد المدير لإتمام هذه العملية.'}</div>
          <input id="mgPinFallbackInp" type="password" inputmode="numeric" maxlength="8" dir="ltr" placeholder="أدخل رمز المدير (4-8 أرقام)" style="width:100%;padding:10px;border-radius:12px;border:2px solid #38bdf8;background:#020617;color:#fff;font-size:1.1rem;font-weight:900;text-align:center">
          <div id="mgPinErrBox" style="font-size:.76rem;color:#f87171;display:none"></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <button type="button" id="mgPinOkBtn" style="padding:10px;border:none;border-radius:12px;background:linear-gradient(135deg,#10b981,#047857);color:#fff;font-weight:900;cursor:pointer">✅ اعتماد</button>
            <button type="button" id="mgPinCancelBtn" style="padding:10px;border:1.5px solid #475569;border-radius:12px;background:#1e293b;color:#e2e8f0;font-weight:900;cursor:pointer">إلغاء</button>
          </div>
        </div>
      `;
      const closeWith = (val) => { ov.style.display = 'none'; resolve(val); };
      ov.querySelector('#mgPinCancelBtn').onclick = () => closeWith({ success: false, approved: false, canceled: true });
      ov.querySelector('#mgPinOkBtn').onclick = async () => {
        const pin = (ov.querySelector('#mgPinFallbackInp').value || '').trim();
        if (!pin) return;
        const r = await fetch(API_URL, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'verify_approval', manager_pin: pin, action_code: actionCode, summary: label, amount_sdg: Number(amountSdg || 0) })
        });
        const j = await r.json();
        if (j && j.approved) {
          closeWith(j);
        } else {
          const eb = ov.querySelector('#mgPinErrBox');
          eb.textContent = (j && j.error) || 'رمز المدير غير صحيح';
          eb.style.display = 'block';
        }
      };
      setTimeout(() => { const i = ov.querySelector('#mgPinFallbackInp'); if (i) i.focus(); }, 60);
    });
  }

  async function requireApproval(cfg) {
    const opts = cfg || {};
    const actionCode = opts.actionCode || 'critical_approval';
    const label = opts.label || 'اعتماد عملية مالية حساسة';
    const amountSdg = Number(opts.amountSdg || 0);

    if (!statusLoaded) await refreshStatus();

    if (enrolledCache && isWebAuthnSupported()) {
      const bioRes = await authenticateBiometric(actionCode, label, amountSdg);
      if (bioRes && bioRes.approved) {
        if (typeof opts.onApproved === 'function') opts.onApproved(bioRes);
        return bioRes;
      }
      if (bioRes && bioRes.canceled) return bioRes;
    }

    const pinRes = await promptPinFallback(label, actionCode, amountSdg);
    if (pinRes && pinRes.approved && typeof opts.onApproved === 'function') {
      opts.onApproved(pinRes);
    }
    return pinRes;
  }

  async function verifyQuickUnlock() {
    const res = await authenticateBiometric('idle_unlock', 'فتح قفل الخمول الآمن', 0);
    return Boolean(res && res.approved);
  }

  async function runAnomalyScan(escalateWa, days) {
    const r = await fetch(API_URL, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'anomaly_radar_scan', escalate_wa: Boolean(escalateWa), days: Number(days || 14) })
    });
    return await r.json();
  }

  window.MgBiometricGuard = {
    isSupported: isWebAuthnSupported,
    isEnrolled: () => enrolledCache,
    refreshStatus,
    enroll,
    requireApproval,
    verifyQuickUnlock,
    runAnomalyScan,
    b64UrlToBuf,
    bufToB64Url
  };

  setTimeout(() => { if (navigator.onLine) refreshStatus(); }, 900);
})();
