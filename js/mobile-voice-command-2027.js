/**
 * AL-SAYTARA ERP 2027 — Sovereign Voice CFO 365° Executive Duplex Interface
 * ═══════════════════════════════════════════════════════════════════════════
 * "البروفيسور الصوتي التنفيذي 365° — محاورة بشرية حية بذكاء 100% صفر-هلوسة"
 *
 * Works across ALL 22 mobile screens (even while Top Chrome & Bourse are hidden!):
 *  - Short Tap 🎙️: Full Duplex Live Voice + Text Chat Studio with Multi-Turn Memory
 *  - Long-Press (Hold >= 380ms) 🎙️: Walkie-Talkie instant listen + floating executive card
 *  - Hands-Free Call Mode 📞: Speak -> Human Neural Male Reply (tts_male.php) -> Auto-Listen
 *  - Polite Barge-In: Tapping mic or speaking immediately interrupts ongoing speech
 *  - Automatic Privacy Shield 👁️: Silences spoken numbers when Privacy Mode is ON
 *  - 3-Horizon Behavioral Habit Memory 🧠: Daily / Weekly / Annual adaptive suggestions
 *  - Safe Voice-to-Action Bridge: 1-Tap Confirmation Preview Card + Arabic Tafqeet (Zero Blind Posting)
 */
(function () {
  'use strict';
  if (window.MgVoiceCommand && window.MgVoiceCommand.__v365) return;

  // Never show staff Voice CFO on public customer catalog / QR pages
  const qs = (location.search || '').toLowerCase();
  if (qs.includes('mode=catalog') || qs.includes('customer_qr=1')) return;

  const CFO_API_URL = 'api/sovereign_voice_cfo_api.php';
  const TTS_URL = 'api/tts_male.php';

  let recognition = null;
  let listening = false;
  let isSpeaking = false;
  let activeAudio = null;
  let lastParsed = null;
  let duplexCallMode = false;
  let manualMuted = false;
  let dialect = 'warm_professor'; // warm_professor | sudanese | gulf | egyptian
  let activeEntity = null;
  let lastTopic = '';
  let chatHistory = []; // [{ role: 'user'|'assistant', text: string, meta?: object }]
  let behaviorProfile = null;
  let behaviorPanelOpen = false;
  let walkieMode = false;
  let walkieFinalText = '';

  function getTenantId() {
    try {
      const u = JSON.parse(localStorage.getItem('user') || '{}');
      return String((typeof window.TID !== 'undefined' && window.TID) || (u && u.tenant_id) || localStorage.getItem('currentTenantId') || '0');
    } catch (_) { return '0'; }
  }

  function getAuthToken() {
    try {
      return String(localStorage.getItem('authToken') || localStorage.getItem('saas_token') || localStorage.getItem('token') || '');
    } catch (_) { return ''; }
  }

  function loadPrefs() {
    try {
      const tid = getTenantId();
      const raw = localStorage.getItem('tenant_' + tid + '_vcfo_prefs_v1');
      if (raw) {
        const p = JSON.parse(raw);
        if (p && typeof p.dialect === 'string') dialect = p.dialect;
        if (p && typeof p.manualMuted === 'boolean') manualMuted = p.manualMuted;
        if (p && typeof p.duplexCallMode === 'boolean') duplexCallMode = p.duplexCallMode;
      }
      const bRaw = localStorage.getItem('tenant_' + tid + '_vcfo_behavior_v1');
      if (bRaw) behaviorProfile = JSON.parse(bRaw);
    } catch (_) {}
  }

  function savePrefs() {
    try {
      const tid = getTenantId();
      localStorage.setItem('tenant_' + tid + '_vcfo_prefs_v1', JSON.stringify({ dialect, manualMuted, duplexCallMode }));
    } catch (_) {}
  }

  function saveLocalBehavior(bh) {
    if (!bh || typeof bh !== 'object') return;
    behaviorProfile = bh;
    try {
      localStorage.setItem('tenant_' + getTenantId() + '_vcfo_behavior_v1', JSON.stringify(bh));
    } catch (_) {}
  }

  function isPrivacyShieldActive() {
    if (manualMuted) return true;
    try {
      if (window.MgPrivacyShield && typeof window.MgPrivacyShield.isActive === 'function' && window.MgPrivacyShield.isActive()) return true;
      const tid = getTenantId();
      if (document.documentElement && (document.documentElement.classList.contains('v14-privacy-on') || document.documentElement.classList.contains('privacy-mode'))) return true;
      if (document.body && document.body.classList.contains('privacy-mode')) return true;
      if (localStorage.getItem('tenant_' + tid + '_v14_privacy') === '1' || localStorage.getItem('privacyMode') === 'true' || localStorage.getItem('suitePrivacyMode') === '1') return true;
    } catch (_) {}
    return false;
  }

  function esc(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function formatReplyHtml(raw) {
    return esc(raw)
      .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
      .replace(/\n/g, '<br>');
  }

  function injectStyles() {
    const old = document.getElementById('mgVoiceCmdWave3Css');
    if (old) old.remove();
    const st = document.createElement('style');
    st.id = 'mgVoiceCmdWave3Css';
    st.textContent = `
      #mgVoiceFab {
        position: fixed;
        bottom: calc(66px + env(safe-area-inset-bottom, 0px));
        right: 12px;
        z-index: 62;
        width: 48px;
        height: 48px;
        border-radius: 999px;
        border: 2px solid #38bdf8;
        background: linear-gradient(135deg, #0284c7, #4f46e5);
        color: #ffffff;
        font-size: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 10px 26px rgba(2, 132, 199, 0.5);
        cursor: pointer;
        opacity: 0.96;
        user-select: none;
        -webkit-user-select: none;
        touch-action: manipulation;
        transition: transform 0.14s ease, box-shadow 0.16s ease, background 0.16s ease;
      }
      html[data-mg-hand="left"] #mgVoiceFab { right: auto; left: 12px; }
      #mgVoiceFab:active { transform: scale(0.92); }
      #mgVoiceFab.is-charging {
        background: linear-gradient(135deg, #059669, #0284c7);
        border-color: #6ee7b7;
        transform: scale(1.1);
        box-shadow: 0 0 0 8px rgba(16, 185, 129, 0.34), 0 12px 30px rgba(16, 185, 129, 0.55);
      }
      #mgVoiceFab.is-walkie {
        background: linear-gradient(135deg, #059669, #10b981);
        border-color: #a7f3d0;
        transform: scale(1.16);
        box-shadow: 0 0 0 12px rgba(16, 185, 129, 0.32), 0 12px 32px rgba(16, 185, 129, 0.65);
      }
      #mgVoiceFab.is-speaking {
        background: linear-gradient(135deg, #d97706, #0284c7);
        border-color: #fcd34d;
        animation: mgVcPulse 1.2s ease-in-out infinite;
      }
      @keyframes mgVcPulse {
        0%, 100% { box-shadow: 0 0 0 0 rgba(56, 189, 248, 0.55); }
        50% { box-shadow: 0 0 0 10px rgba(56, 189, 248, 0); }
      }
      #mgVcLiveCallBar {
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 9px 12px;
        border-radius: 15px;
        background: linear-gradient(135deg, #065f46, #0369a1);
        border: 1.5px solid #6ee7b7;
        color: #ffffff;
        font-size: 0.78rem;
        font-weight: 900;
        cursor: pointer;
      }
      #mgVcLiveCallBar.active { display: flex; }
      .mg-vc-waves { display: inline-flex; align-items: center; gap: 3px; height: 16px; }
      .mg-vc-waves i {
        display: block; width: 3px; height: 6px; border-radius: 99px; background: #6ee7b7;
        animation: mgVcWave 0.75s ease-in-out infinite alternate;
      }
      .mg-vc-waves i:nth-child(2) { animation-delay: 0.15s; height: 13px; }
      .mg-vc-waves i:nth-child(3) { animation-delay: 0.3s; height: 10px; }
      .mg-vc-waves i:nth-child(4) { animation-delay: 0.45s; height: 15px; }
      @keyframes mgVcWave {
        from { transform: scaleY(0.35); opacity: 0.6; }
        to { transform: scaleY(1.15); opacity: 1; }
      }
      #mgVcPrewarmBar {
        display: none;
        gap: 6px;
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
      #mgVcPrewarmBar.open { display: grid; }
      .mg-vc-prewarm-card {
        text-align: right;
        padding: 7px 10px;
        border-radius: 12px;
        border: 1.5px solid rgba(16, 185, 129, 0.45);
        background: rgba(6, 78, 59, 0.24);
        color: inherit;
        font-size: 0.73rem;
        font-weight: 800;
        cursor: pointer;
      }
      html[data-mode="light"] .mg-vc-prewarm-card,
      html[data-theme-mode="light"] .mg-vc-prewarm-card {
        background: #ecfdf5;
        color: #065f46;
      }

      /* Walkie-Talkie / Quick Status Floating Pill */
      #mgVoiceWalkieBar {
        position: fixed;
        bottom: calc(124px + env(safe-area-inset-bottom, 0px));
        left: 12px;
        right: 12px;
        max-width: 480px;
        margin: 0 auto;
        z-index: 2147483635;
        background: rgba(15, 23, 42, 0.96);
        color: #f8fafc;
        border: 2px solid #10b981;
        border-radius: 18px;
        padding: 12px 14px;
        box-shadow: 0 18px 44px rgba(0, 0, 0, 0.55);
        direction: rtl;
        font-family: 'Cairo', 'Tajawal', system-ui, sans-serif;
        display: none;
      }
      #mgVoiceWalkieBar.open { display: block; }
      html[data-mode="light"] #mgVoiceWalkieBar,
      html[data-theme-mode="light"] #mgVoiceWalkieBar {
        background: #ffffff;
        color: #0f172a;
      }

      /* Full Duplex Executive Chat Sheet */
      #mgVoiceCmdOverlay {
        position: fixed;
        inset: 0;
        z-index: 2147483636;
        background: rgba(2, 6, 23, 0.84);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        display: none;
        align-items: flex-end;
        justify-content: center;
        padding: 8px;
        direction: rtl;
        font-family: 'Cairo', 'Tajawal', system-ui, sans-serif;
      }
      #mgVoiceCmdOverlay.open { display: flex; }
      .mg-vc-sheet {
        width: 100%;
        max-width: 520px;
        height: min(88dvh, 720px);
        background: #0b1224;
        color: #f8fafc;
        border: 2px solid rgba(56, 189, 248, 0.72);
        border-radius: 24px;
        padding: 12px;
        display: flex;
        flex-direction: column;
        gap: 8px;
        box-shadow: 0 24px 64px rgba(0, 0, 0, 0.72);
      }
      html[data-mode="light"] .mg-vc-sheet,
      html[data-theme-mode="light"] .mg-vc-sheet {
        background: #f8fafc;
        color: #0f172a;
        border-color: #0284c7;
      }
      .mg-vc-hdr {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        border-bottom: 1px solid rgba(148, 163, 184, 0.25);
        padding-bottom: 8px;
      }
      .mg-vc-ctrlbar {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
      }
      .mg-vc-pillbtn {
        padding: 5px 9px;
        border-radius: 999px;
        border: 1.5px solid rgba(148, 163, 184, 0.35);
        background: rgba(30, 41, 59, 0.65);
        color: inherit;
        font-size: 0.72rem;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 4px;
      }
      html[data-mode="light"] .mg-vc-pillbtn,
      html[data-theme-mode="light"] .mg-vc-pillbtn {
        background: #e2e8f0;
      }
      .mg-vc-pillbtn.active {
        background: linear-gradient(135deg, #059669, #0284c7);
        border-color: #6ee7b7;
        color: #ffffff;
      }
      .mg-vc-pillbtn.warn {
        background: rgba(245, 158, 11, 0.2);
        border-color: #f59e0b;
        color: #fbbf24;
      }
      html[data-mode="light"] .mg-vc-pillbtn.warn,
      html[data-theme-mode="light"] .mg-vc-pillbtn.warn {
        color: #92400e;
      }
      .mg-vc-thread {
        flex: 1;
        min-height: 160px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 9px;
        padding: 4px 2px;
      }
      .mg-vc-msg {
        max-width: 94%;
        padding: 10px 12px;
        border-radius: 16px;
        font-size: 0.82rem;
        line-height: 1.62;
        word-break: break-word;
      }
      .mg-vc-msg.user {
        align-self: flex-start;
        background: linear-gradient(135deg, #0284c7, #3730a3);
        color: #ffffff;
        border-bottom-right-radius: 4px;
        font-weight: 800;
      }
      .mg-vc-msg.ai {
        align-self: flex-end;
        width: 96%;
        background: rgba(30, 41, 59, 0.82);
        border: 1.5px solid rgba(56, 189, 248, 0.35);
        border-bottom-left-radius: 4px;
      }
      html[data-mode="light"] .mg-vc-msg.ai,
      html[data-theme-mode="light"] .mg-vc-msg.ai {
        background: #ffffff;
        border-color: #cbd5e1;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
      }
      .mg-vc-kpis {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 6px;
        margin-top: 8px;
      }
      .mg-vc-kpi {
        padding: 7px 9px;
        border-radius: 11px;
        background: rgba(15, 23, 42, 0.55);
        border: 1px solid rgba(148, 163, 184, 0.22);
      }
      html[data-mode="light"] .mg-vc-kpi,
      html[data-theme-mode="light"] .mg-vc-kpi {
        background: #f1f5f9;
        border-color: #cbd5e1;
      }
      .mg-vc-kpi-l { font-size: 0.67rem; opacity: 0.78; font-weight: 700; }
      .mg-vc-kpi-v { font-size: 0.86rem; font-weight: 900; font-family: monospace; margin-top: 2px; }
      .mg-vc-insight {
        margin-top: 8px;
        padding: 7px 9px;
        border-radius: 11px;
        background: rgba(245, 158, 11, 0.14);
        border: 1px solid rgba(245, 158, 11, 0.45);
        font-size: 0.75rem;
        font-weight: 800;
      }
      .mg-vc-acts {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 8px;
      }
      .mg-vc-actbtn {
        padding: 6px 10px;
        border-radius: 10px;
        border: 1.5px solid rgba(56, 189, 248, 0.6);
        background: rgba(2, 132, 199, 0.22);
        color: inherit;
        font-size: 0.74rem;
        font-weight: 900;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 4px;
      }
      .mg-vc-chips {
        display: flex;
        gap: 6px;
        overflow-x: auto;
        padding: 2px 0;
        scrollbar-width: none;
      }
      .mg-vc-chips::-webkit-scrollbar { display: none; }
      .mg-vc-chip {
        white-space: nowrap;
        padding: 6px 11px;
        border-radius: 999px;
        border: 1.5px solid rgba(56, 189, 248, 0.48);
        background: rgba(2, 132, 199, 0.14);
        color: inherit;
        font-size: 0.73rem;
        font-weight: 800;
        cursor: pointer;
        flex-shrink: 0;
      }
      .mg-vc-composer {
        display: flex;
        align-items: center;
        gap: 6px;
        padding-top: 4px;
      }
      .mg-vc-input {
        flex: 1;
        min-width: 0;
        padding: 10px 12px;
        border-radius: 14px;
        border: 1.8px solid rgba(56, 189, 248, 0.55);
        background: rgba(15, 23, 42, 0.7);
        color: inherit;
        font-weight: 800;
        font-size: 0.84rem;
        outline: none;
      }
      html[data-mode="light"] .mg-vc-input,
      html[data-theme-mode="light"] .mg-vc-input {
        background: #ffffff;
        color: #0f172a;
      }
      .mg-vc-micmain {
        width: 44px;
        height: 44px;
        border-radius: 14px;
        border: none;
        background: linear-gradient(135deg, #0284c7, #4f46e5);
        color: #ffffff;
        font-size: 18px;
        font-weight: 900;
        cursor: pointer;
        flex-shrink: 0;
      }
      .mg-vc-micmain.listening {
        background: linear-gradient(135deg, #dc2626, #f97316);
        animation: mgVcPulse 1s infinite;
      }
      .mg-vc-send {
        height: 44px;
        padding: 0 13px;
        border-radius: 14px;
        border: none;
        background: linear-gradient(135deg, #059669, #10b981);
        color: #ffffff;
        font-size: 0.82rem;
        font-weight: 900;
        cursor: pointer;
        flex-shrink: 0;
      }
      .mg-vc-bhpanel {
        border-radius: 14px;
        border: 1.5px solid rgba(16, 185, 129, 0.5);
        background: rgba(6, 78, 59, 0.22);
        padding: 9px 11px;
        font-size: 0.75rem;
        display: none;
      }
      .mg-vc-bhpanel.open { display: block; }
      html[data-mode="light"] .mg-vc-bhpanel,
      html[data-theme-mode="light"] .mg-vc-bhpanel {
        background: #ecfdf5;
        color: #064e3b;
      }
      .mg-vc-preview {
        margin-top: 8px;
        border-radius: 13px;
        border: 2px solid #10b981;
        background: rgba(16, 185, 129, 0.14);
        padding: 10px;
        display: grid;
        gap: 6px;
        font-size: 0.8rem;
      }
      @media print {
        #mgVoiceFab, #mgVoiceCmdOverlay, #mgVoiceWalkieBar { display: none !important; }
      }
    `;
    document.head.appendChild(st);
  }

  // ── Human Studio-HD Male Voice Engine (api/tts_male.php + WebSpeech Fallback + Barge-In) ──
  function stopSpeech() {
    isSpeaking = false;
    if (activeAudio) {
      try { activeAudio.pause(); activeAudio.src = ''; } catch (_) {}
      activeAudio = null;
    }
    if (window.speechSynthesis) {
      try { window.speechSynthesis.cancel(); } catch (_) {}
    }
    const fab = document.getElementById('mgVoiceFab');
    if (fab) fab.classList.remove('is-speaking');
  }

  let studioAudioCtx = null;
  function attachStudioSafetyChain(audioEl) {
    try {
      if (!audioEl) return;
      audioEl.volume = 1.0;
      if (audioEl.__mgStudioAttached) return;
      const AC = window.AudioContext || window.webkitAudioContext;
      if (!AC) return;
      if (!studioAudioCtx) studioAudioCtx = new AC({ latencyHint: 'interactive' });
      if (studioAudioCtx.state === 'suspended') studioAudioCtx.resume().catch(() => {});
      const src = studioAudioCtx.createMediaElementSource(audioEl);
      audioEl.__mgStudioAttached = true;

      // Mathematical Studio Mastering Chain (v214):
      // 1. 80Hz Butterworth High-Pass (prevents phone micro-speaker cone excursion/distortion at max volume)
      const hp = studioAudioCtx.createBiquadFilter();
      hp.type = 'highpass'; hp.frequency.value = 80; hp.Q.value = 0.7071;
      // 2. 300Hz De-Mud (-3.0 dB, Q=1.25) for crystal-clear vocal separation
      const deMud = studioAudioCtx.createBiquadFilter();
      deMud.type = 'peaking'; deMud.frequency.value = 300; deMud.Q.value = 1.25; deMud.gain.value = -3.0;
      // 3. 3150Hz Vocal Formant Presence (+4.4 dB, Q=1.05) for maximum speech intelligibility
      const presence = studioAudioCtx.createBiquadFilter();
      presence.type = 'peaking'; presence.frequency.value = 3150; presence.Q.value = 1.05; presence.gain.value = 4.4;
      // 4. 5800Hz Air Crispness Shelf (+2.6 dB) for studio HD consonant clarity
      const air = studioAudioCtx.createBiquadFilter();
      air.type = 'highshelf'; air.frequency.value = 5800; air.gain.value = 2.6;
      // 5. +3.5 dB Clean Makeup Gain (1.50x linear boost) -> True-Peak Brickwall Safety Limiter (-1.2 dB, 16:1)
      const makeup = studioAudioCtx.createGain();
      makeup.gain.value = 1.50;
      const limiter = studioAudioCtx.createDynamicsCompressor();
      limiter.threshold.value = -1.2; limiter.knee.value = 3; limiter.ratio.value = 16; limiter.attack.value = 0.0015; limiter.release.value = 0.09;

      src.connect(hp);
      hp.connect(deMud);
      deMud.connect(presence);
      presence.connect(air);
      air.connect(makeup);
      makeup.connect(limiter);
      limiter.connect(studioAudioCtx.destination);
    } catch (_) {}
  }

  function splitSpeechChunks(clean, maxLen) {
    const limit = maxLen || 420;
    if (clean.length <= limit) return [clean];
    const sentences = clean.split(/(?<=[.!؟،\n])\s+/);
    const out = [];
    let buf = '';
    for (const s of sentences) {
      if ((buf + ' ' + s).trim().length <= limit) {
        buf = (buf + ' ' + s).trim();
      } else {
        if (buf) out.push(buf);
        buf = s.slice(0, limit);
      }
    }
    if (buf) out.push(buf);
    return out.length ? out : [clean.slice(0, limit)];
  }

  function speakHumanArabic(text, onDone) {
    stopSpeech();
    const clean = String(text || '').replace(/[*#`_]/g, '').replace(/\s+/g, ' ').trim();
    if (!clean || isPrivacyShieldActive()) {
      if (typeof onDone === 'function') onDone();
      return;
    }

    const fab = document.getElementById('mgVoiceFab');
    const finish = () => {
      isSpeaking = false;
      if (fab) fab.classList.remove('is-speaking');
      if (typeof onDone === 'function') onDone();
    };

    isSpeaking = true;
    if (fab) fab.classList.add('is-speaking');

    // Try Studio-HD Neural Male Voice in clean sentence chunks (VOICE_CONSTITUTION safety-limited)
    if (navigator.onLine !== false) {
      const chunks = splitSpeechChunks(clean, 420);
      let idx = 0;
      const playNext = () => {
        if (!isSpeaking || idx >= chunks.length) { activeAudio = null; finish(); return; }
        const piece = chunks[idx++];
        try {
          const audio = new Audio(TTS_URL + '?dialect=' + encodeURIComponent(dialect) + '&text=' + encodeURIComponent(piece));
          audio.crossOrigin = 'anonymous';
          attachStudioSafetyChain(audio);
          activeAudio = audio;
          let fellBack = false;
          const doFallback = () => {
            if (fellBack || !isSpeaking) return;
            fellBack = true;
            activeAudio = null;
            speakBrowserFallback(chunks.slice(idx - 1).join(' '), finish);
          };
          audio.onended = playNext;
          audio.onerror = doFallback;
          const playPromise = audio.play();
          if (playPromise && typeof playPromise.catch === 'function') {
            playPromise.catch(doFallback);
          }
        } catch (_) {
          speakBrowserFallback(chunks.slice(idx - 1).join(' '), finish);
        }
      };
      playNext();
      return;
    }
    speakBrowserFallback(clean, finish);
  }

  function speakBrowserFallback(clean, finish) {
    if (!window.speechSynthesis) { finish(); return; }
    try {
      const ut = new SpeechSynthesisUtterance(clean);
      ut.lang = dialect === 'sudanese' ? 'ar-SD' : (dialect === 'egyptian' ? 'ar-EG' : 'ar-SA');
      ut.rate = 1.03;
      ut.onend = finish;
      ut.onerror = finish;
      window.speechSynthesis.speak(ut);
    } catch (_) { finish(); }
  }

  // ── Safe 1-Tap Action Commit (Unified Sovereign WAL Outbox across ALL 31 Mobile Screens) ──
  async function commitDirectOfflineAware(cmd, statusEl) {
    if (!cmd) return;
    if (cmd.intent === 'dual_currency_setup' && window.MgDualCurrency && typeof window.MgDualCurrency.openPicker === 'function') {
      window.MgDualCurrency.openPicker();
      return;
    }
    if (cmd._aiDraft && window.MgMobileAI2027 && typeof window.MgMobileAI2027.commitVoiceDraft === 'function') {
      await window.MgMobileAI2027.commitVoiceDraft();
      if (statusEl) statusEl.innerHTML = '<b>✅ تم اعتماد وترحيل المسودة بنجاح!</b>';
      return;
    }
    if (cmd.intent === 'voucher_receipt' || cmd.intent === 'voucher_payment') {
      const poster = (window.MgSovereignWAL && typeof window.MgSovereignWAL.postOrQueue === 'function')
        ? window.MgSovereignWAL.postOrQueue
        : ((window.MgMobileAI2027 && typeof window.MgMobileAI2027.postOrQueue === 'function') ? window.MgMobileAI2027.postOrQueue : null);
      if (poster) {
        const dc = window.MgDualCurrency && window.MgDualCurrency.getActive ? window.MgDualCurrency.getActive() : null;
        const curCode = cmd.currency || (dc && dc.primary && dc.primary.code) || 'SDG';
        const r = await poster('save_voucher', {
          type: cmd.intent === 'voucher_receipt' ? 'receipt' : 'payment',
          amount: Number(cmd.amount || 0),
          currency: curCode,
          partyName: cmd.party || '',
          paymentMethod: /بنك|تحويل/i.test(String(cmd.method || '')) ? 'bank' : 'cash',
          notes: 'سند صوتي عبر البروفيسور التنفيذي 365°'
        }, (cmd.intent === 'voucher_receipt' ? 'قبض صوتي ' : 'صرف صوتي ') + Number(cmd.amount || 0).toLocaleString('en-US') + ' ' + curCode);
        if (statusEl) {
          statusEl.innerHTML = `<b>${r && r.queued_offline ? '📶 تم الحفظ في السجل الذري الموحّد (WAL) وسيُرحّل تلقائياً فور عودة الشبكة' : (r && r.success ? '✅ تم الترحيل المحاسبي الفوري بنجاح!' : '⚠️ ' + esc((r && r.error) || 'افتح شاشة السند لإكمال الحفظ'))}</b>`;
        }
        return;
      }
    }
    if (cmd.target_url) window.location.href = cmd.target_url;
  }

  function renderActionPreviewHtml(cmd) {
    if (!cmd || !cmd.intent || cmd.intent === 'unknown') return '';
    if (cmd.intent === 'voucher_receipt' || cmd.intent === 'voucher_payment') {
      const taf = (typeof window.alsaytaraTafqeet === 'function' && cmd.amount > 0) ? window.alsaytaraTafqeet(cmd.amount) : '';
      return `
        <div class="mg-vc-preview" data-vc-cmd="1">
          <div style="display:flex;justify-content:space-between;align-items:center">
            <b>${esc(cmd.label)}</b>
            <span style="font-size:.68rem;padding:2px 8px;border-radius:999px;background:#059669;color:#fff">دقة ${cmd.confidence || 92}%</span>
          </div>
          <div>👤 الطرف: <b>${esc(cmd.party || 'غير محدد')}</b> | 🏦 <b>${esc(cmd.method || 'نقدي')}</b></div>
          <div>💰 المبلغ: <b style="font-family:monospace;font-size:.96rem">${Number(cmd.amount || 0).toLocaleString('en-US')} ${esc(cmd.currency || 'SDG')}</b>${taf ? `<div style="font-size:.72rem;color:#38bdf8">${esc(taf)}</div>` : ''}</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-top:3px">
            <button type="button" class="mg-vc-commit-btn" style="padding:9px;border:none;border-radius:11px;background:linear-gradient(135deg,#059669,#047857);color:#fff;font-weight:900;font-size:.76rem;cursor:pointer">⚡ ترحيل فوري (أونلاين/أوفلاين)</button>
            <button type="button" class="mg-vc-open-btn" style="padding:9px;border:1.5px solid #38bdf8;border-radius:11px;background:rgba(2,132,199,.22);color:inherit;font-weight:900;font-size:.76rem;cursor:pointer">📝 فتح بشاشة السند</button>
          </div>
          <div class="mg-vc-commit-status"></div>
        </div>
      `;
    }
    return '';
  }

  function toneColor(tone) {
    if (tone === 'emerald') return '#34d399';
    if (tone === 'rose') return '#fb7185';
    if (tone === 'amber') return '#fbbf24';
    if (tone === 'indigo') return '#a5b4fc';
    return '#38bdf8';
  }

  function appendAiBubble(data) {
    const thread = document.getElementById('mgVcThread');
    if (!thread) return;
    const msgEl = document.createElement('div');
    msgEl.className = 'mg-vc-msg ai';

    const badge = data.rbac_blocked
      ? '<span style="font-size:.66rem;padding:2px 7px;border-radius:999px;background:rgba(239,68,68,.25);color:#fca5a5;font-weight:900">🔒 حوكمة الصلاحيات</span>'
      : (data.frontier_model === 'gemini-4-carbon' || data.engine === 'gemini_4_carbon_365'
          ? '<span style="font-size:.66rem;padding:2px 7px;border-radius:999px;background:linear-gradient(135deg,rgba(168,85,247,.38),rgba(14,165,233,.32));color:#f5d0fe;font-weight:900">💎 Gemini 4 Carbon</span>'
          : (data.frontier_model === 'gemini-4-neon' || data.engine === 'gemini_4_neon_365'
              ? '<span style="font-size:.66rem;padding:2px 7px;border-radius:999px;background:rgba(16,185,129,.26);color:#6ee7b7;font-weight:900">⚡ Gemini 4 Neon</span>'
              : (data.frontier_model === 'gemini-helium' || data.engine === 'gemini_helium_365'
                  ? '<span style="font-size:.66rem;padding:2px 7px;border-radius:999px;background:rgba(56,189,248,.24);color:#7dd3fc;font-weight:900">🚀 Gemini Helium</span>'
                  : (data.prewarmed
                      ? '<span style="font-size:.66rem;padding:2px 7px;border-radius:999px;background:rgba(16,185,129,.25);color:#6ee7b7;font-weight:900">⚡ جاهز مسبقاً 0ms</span>'
                      : '<span style="font-size:.66rem;padding:2px 7px;border-radius:999px;background:rgba(56,189,248,.22);color:#7dd3fc;font-weight:900">⚡ محرك السيطرة الحي</span>'))));

    const corefTag = data.used_coreference
      ? ' <span style="font-size:.65rem;padding:2px 6px;border-radius:999px;background:rgba(168,85,247,.25);color:#d8b4fe;font-weight:800">🧠 ربط سياقي</span>'
      : '';
    const unmetTag = data.unmet_demand_logged
      ? ' <span style="font-size:.65rem;padding:2px 6px;border-radius:999px;background:rgba(245,158,11,.28);color:#fde68a;font-weight:900">🚀 أُرسل لتطوير البرنامج</span>'
      : '';

    const kpisHtml = (Array.isArray(data.kpis) && data.kpis.length)
      ? '<div class="mg-vc-kpis">' + data.kpis.map((k) =>
          `<div class="mg-vc-kpi"><div class="mg-vc-kpi-l">${esc(k.label)}</div><div class="mg-vc-kpi-v" style="color:${toneColor(k.tone)}">${esc(k.value)}</div></div>`
        ).join('') + '</div>'
      : '';

    const insightHtml = data.executive_insight
      ? `<div class="mg-vc-insight">${esc(data.executive_insight)}</div>`
      : '';

    const previewHtml = data.action_cmd ? renderActionPreviewHtml(data.action_cmd) : '';

    const actsHtml = (Array.isArray(data.actions) && data.actions.length)
      ? '<div class="mg-vc-acts">' + data.actions.map((a) =>
          `<a class="mg-vc-actbtn" href="${esc(a.url)}" ${a.external ? 'target="_blank" rel="noopener"' : ''}>${esc(a.label)}</a>`
        ).join('') + '</div>'
      : '';

    msgEl.innerHTML = `
      <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:5px">
        <div style="display:flex;align-items:center;gap:4px;flex-wrap:wrap"><b style="font-size:.76rem">🎩 البروفيسور التنفيذي</b> ${badge}${corefTag}${unmetTag}</div>
        <button type="button" class="mg-vc-replay-btn" title="إعادة الاستماع" style="background:transparent;border:none;color:#38bdf8;font-size:.9rem;cursor:pointer;padding:0 4px">🔊</button>
      </div>
      <div>${formatReplyHtml(data.display_reply || '')}</div>
      ${kpisHtml}
      ${insightHtml}
      ${previewHtml}
      ${actsHtml}
    `;

    const replayBtn = msgEl.querySelector('.mg-vc-replay-btn');
    if (replayBtn) replayBtn.onclick = () => speakHumanArabic(data.spoken_reply || data.display_reply || '');

    if (data.action_cmd) {
      const cBtn = msgEl.querySelector('.mg-vc-commit-btn');
      const oBtn = msgEl.querySelector('.mg-vc-open-btn');
      const stEl = msgEl.querySelector('.mg-vc-commit-status');
      if (cBtn) cBtn.onclick = () => commitDirectOfflineAware(data.action_cmd, stEl);
      if (oBtn) oBtn.onclick = () => { if (data.action_cmd.target_url) window.location.href = data.action_cmd.target_url; };
    }

    thread.appendChild(msgEl);
    thread.scrollTop = thread.scrollHeight;
  }

  function appendUserBubble(text) {
    const thread = document.getElementById('mgVcThread');
    if (!thread) return;
    const el = document.createElement('div');
    el.className = 'mg-vc-msg user';
    el.textContent = text;
    thread.appendChild(el);
    thread.scrollTop = thread.scrollHeight;
  }

  let prewarmedCards = [];

  function renderPrewarmBar() {
    const bar = document.getElementById('mgVcPrewarmBar');
    if (!bar) return;
    if (!Array.isArray(prewarmedCards) || prewarmedCards.length === 0) {
      bar.classList.remove('open');
      bar.innerHTML = '';
      return;
    }
    bar.innerHTML = prewarmedCards.slice(0, 2).map((c, idx) =>
      `<button type="button" class="mg-vc-prewarm-card" data-pw-idx="${idx}">⚡ رد جاهز لك (0ms):<br><b>${esc(c.question)}</b></button>`
    ).join('');
    bar.classList.add('open');
    bar.querySelectorAll('.mg-vc-prewarm-card').forEach((btn) => {
      btn.onclick = () => {
        const card = prewarmedCards[Number(btn.getAttribute('data-pw-idx'))];
        if (!card || !card.reply) return;
        stopSpeech();
        appendUserBubble(card.question);
        appendAiBubble(card.reply);
        renderChips(card.reply.follow_ups);
        if (card.topic) lastTopic = card.topic;
        speakHumanArabic(card.reply.spoken_reply || card.reply.display_reply || '', () => {
          scheduleNextLiveTurn();
        });
      };
    });
  }

  function renderChips(list) {
    const box = document.getElementById('mgVcChipsBar');
    if (!box) return;
    const defaults = [
      'كم السيولة اليوم وإلى الغد؟',
      'ما هي مبيعات اليوم مقابل الأمس؟',
      'ما تسليم بضائع وإذونات اليوم؟',
      'من أكبر عميل وأصغر عميل؟',
      'ما موقف المخزن والنواقص؟',
      'ما هي مشتريات اليوم؟',
      'حلل سلوكي واهتماماتي'
    ];
    const items = (Array.isArray(list) && list.length) ? list : (
      (behaviorProfile && Array.isArray(behaviorProfile.personalized_suggestions) && behaviorProfile.personalized_suggestions.length)
        ? behaviorProfile.personalized_suggestions
        : defaults
    );
    box.innerHTML = items.map((q) => {
      const cleanQ = String(q).replace(/^[^:]+:\s*/u, '');
      return `<button type="button" class="mg-vc-chip" data-q="${esc(cleanQ)}">${esc(q)}</button>`;
    }).join('');
    box.querySelectorAll('.mg-vc-chip').forEach((b) => {
      b.onclick = () => askVoiceCfo(b.getAttribute('data-q'), false);
    });
  }

  function renderBehaviorPanel() {
    const panel = document.getElementById('mgVcBehaviorPanel');
    if (!panel) return;
    panel.classList.toggle('open', behaviorPanelOpen);
    if (!behaviorPanelOpen) return;
    const bh = behaviorProfile || {};
    const tot = bh.totals || { daily: 0, weekly: 0, annual: 0 };
    const dTop = (bh.daily_top && bh.daily_top[0]) ? `${bh.daily_top[0].label} (${bh.daily_top[0].share_pct}%)` : 'قيد التعلم';
    const wTop = (bh.weekly_top && bh.weekly_top[0]) ? `${bh.weekly_top[0].label} (${bh.weekly_top[0].share_pct}%)` : 'قيد التعلم';
    const aTop = (bh.annual_top && bh.annual_top[0]) ? `${bh.annual_top[0].label} (${bh.annual_top[0].share_pct}%)` : 'قيد التعلم';
    const ents = (bh.top_watched_entities || []).map((e) => `${e.name} (${e.count})`).join(' • ') || 'لم تتكرر جهات محددة بعد';
    const unmets = Array.isArray(bh.unmet_demands) ? bh.unmet_demands : [];
    const unmetHtml = unmets.length
      ? '<div style="margin-top:5px;padding-top:5px;border-top:1px dashed rgba(16,185,129,.4)"><b>🚀 مقترحات تطوير البرنامج المرفوعة من أسئلتك:</b>' +
        unmets.slice(0, 3).map((u) => `<div>• ${esc(u.demand_summary)} <span style="opacity:.75">(تكرر ${u.frequency_count}×)</span></div>`).join('') +
        '</div>'
      : '<div style="margin-top:4px;opacity:.85">💡 أي ميزة غير موجودة تسأل عنها تُوثّق وتُرسل تلقائياً لتطوير البرنامج.</div>';

    panel.innerHTML = `
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px">
        <b>🧠 بصمة اهتماماتك: ${esc(bh.focus_style || 'قيادي متوازن 360°')}</b>
        <span style="font-size:.68rem;opacity:.8">يومي ${tot.daily} | أسبوعي ${tot.weekly} | سنوي ${tot.annual}</span>
      </div>
      <div>• <b>اليومي:</b> ${esc(dTop)} &nbsp;|&nbsp; <b>الأسبوعي:</b> ${esc(wTop)}</div>
      <div>• <b>السنوي:</b> ${esc(aTop)}</div>
      <div>• <b>أكثر جهات تتابعها:</b> ${esc(ents)}</div>
      ${unmetHtml}
    `;
  }

  function showChargeHint(text) {
    let bar = document.getElementById('mgVoiceWalkieBar');
    if (!bar) {
      bar = document.createElement('div');
      bar.id = 'mgVoiceWalkieBar';
      document.body.appendChild(bar);
    }
    bar.innerHTML = `<div style="display:flex;align-items:center;justify-content:center;gap:8px;font-size:.82rem;font-weight:900;color:#6ee7b7">${esc(text)}</div>`;
    bar.classList.add('open');
  }

  function hideChargeHint() {
    const bar = document.getElementById('mgVoiceWalkieBar');
    if (bar) bar.classList.remove('open');
  }

  let liveCallActive = false;
  let liveRetryTimer = null;

  function updateLiveCallBanner(statusText) {
    const bar = document.getElementById('mgVcLiveCallBar');
    const dupBtn = document.getElementById('mgVcDuplexBtn');
    if (dupBtn) dupBtn.classList.toggle('active', liveCallActive || duplexCallMode);
    if (!bar) return;
    bar.classList.toggle('active', liveCallActive);
    const lbl = bar.querySelector('.mg-vc-live-status');
    if (lbl && statusText) lbl.textContent = statusText;
  }

  function startHandsFreeCall() {
    liveCallActive = true;
    duplexCallMode = true;
    savePrefs();
    openModal(false);
    updateLiveCallBanner('🟢 الحوار الصوتي المباشر نشط — تحدث الآن بلا لمس...');
    setTimeout(() => {
      if (liveCallActive && !listening) startListening(false);
    }, 240);
  }

  function stopHandsFreeCall() {
    liveCallActive = false;
    clearTimeout(liveRetryTimer);
    stopSpeech();
    stopListening();
    updateLiveCallBanner('');
  }

  function scheduleNextLiveTurn() {
    clearTimeout(liveRetryTimer);
    const ov = document.getElementById('mgVoiceCmdOverlay');
    if ((liveCallActive || duplexCallMode) && ov && ov.classList.contains('open') && !listening && !isSpeaking) {
      updateLiveCallBanner('🎙️ تفضل بسؤالك التالي — أنا أستمع لك...');
      liveRetryTimer = setTimeout(() => {
        const ovNow = document.getElementById('mgVoiceCmdOverlay');
        if ((liveCallActive || duplexCallMode) && ovNow && ovNow.classList.contains('open') && !listening && !isSpeaking) {
          startListening(false);
        }
      }, 420);
    }
  }

  // ── Core Ask Brain Function (Frontier Gemini 4 Carbon/Neon + Zero-Fail Fallback) ──
  async function askVoiceCfo(rawText) {
    const clean = String(rawText || '').trim();
    if (!clean) return;
    clearTimeout(liveRetryTimer);
    stopSpeech(); // Polite Barge-In

    const inp = document.getElementById('mgVcInput');
    if (inp) inp.value = '';

    chatHistory.push({ role: 'user', text: clean });
    if (chatHistory.length > 20) chatHistory = chatHistory.slice(-20);

    appendUserBubble(clean);
    if (liveCallActive) updateLiveCallBanner('🧠 البروفيسور يفكر ويحلل القاعدة الحية (Gemini 4)...');

    let thinkingEl = null;
    const thread = document.getElementById('mgVcThread');
    if (thread) {
      thinkingEl = document.createElement('div');
      thinkingEl.className = 'mg-vc-msg ai';
      thinkingEl.innerHTML = '<div style="color:#38bdf8;font-weight:800">💎 جاري التحليل الفلسفي والمحاسبي الحي (Gemini 4 Frontier)...</div>';
      thread.appendChild(thinkingEl);
      thread.scrollTop = thread.scrollHeight;
    }

    let data = null;
    try {
      if (navigator.onLine === false) throw new Error('offline');
      const headers = { 'Content-Type': 'application/json' };
      const tok = getAuthToken();
      if (tok) headers['X-Auth-Token'] = tok;

      const resp = await fetch(CFO_API_URL, {
        method: 'POST',
        credentials: 'same-origin',
        headers,
        body: JSON.stringify({
          action: 'ask',
          message: clean,
          history: chatHistory.slice(-8).map((h) => ({ role: h.role, text: h.text })),
          active_entity: activeEntity || {},
          last_topic: lastTopic,
          token: tok
        })
      });
      data = await resp.json();
    } catch (_) {
      data = buildOfflineFallbackReply(clean);
    }

    if (thinkingEl) thinkingEl.remove();

    if (!data || !data.success) {
      data = {
        success: true,
        display_reply: '⚠️ ' + ((data && data.error) || 'تعذر الوصول للخادم حالياً — تأكد من تسجيل الدخول والاتصال.'),
        spoken_reply: 'تعذر الوصول للخادم حالياً. تأكد من الاتصال بالإنترنت.',
        kpis: [],
        actions: [],
        follow_ups: ['كم السيولة اليوم؟', 'ما هي مبيعات اليوم؟', 'أعطني الموقف العام']
      };
    }

    if (data.resolved_entity && data.resolved_entity.name) activeEntity = data.resolved_entity;
    if (data.topic) lastTopic = data.topic;
    if (data.action_cmd) lastParsed = data.action_cmd;
    if (data.behavior) saveLocalBehavior(data.behavior);

    chatHistory.push({ role: 'assistant', text: data.display_reply || '', meta: data });
    if (chatHistory.length > 20) chatHistory = chatHistory.slice(-20);

    appendAiBubble(data);
    renderChips(data.follow_ups);
    renderBehaviorPanel();

    if (liveCallActive) {
      updateLiveCallBanner(isPrivacyShieldActive() ? '🔇 رد نصي صامت (وضع الخصوصية) — المس للتحدث' : '🔊 البروفيسور يتحدث الآن... (المس هنا للمقاطعة)');
    }

    // Speak Studio-HD Gemini 3.8 TTS voice (unless Privacy Shield is active), then auto-listen in Live Call Mode!
    speakHumanArabic(data.spoken_reply || data.display_reply || '', () => {
      scheduleNextLiveTurn();
    });
  }

  function buildOfflineFallbackReply(clean) {
    let salesToday = '—';
    let cashBal = '—';
    try {
      const sc = document.getElementById('dashSalesTodayVal') || document.getElementById('todaySalesValue');
      if (sc && sc.textContent) salesToday = sc.textContent.trim();
      const cb = document.getElementById('dashCashBalanceVal') || document.getElementById('cashBalanceValue');
      if (cb && cb.textContent) cashBal = cb.textContent.trim();
    } catch (_) {}
    return {
      success: true,
      topic: 'offline',
      display_reply: `📡 **وضع عدم الاتصال (أوفلاين الآمن):**\nسؤالك: «${clean}».\nالبيانات الحية تحتاج اتصالاً بالسيرفر، لكن آخر أرقام ظاهرة على شاشتك محفوظة بأمان (المبيعات: **${salesToday}** | السيولة: **${cashBal}**)، ويمكنك إصدار سندات صوتية وستُحفظ أوفلاين وتُرحّل تلقائياً فور عودة الشبكة.`,
      spoken_reply: 'الجهاز بدون إنترنت حالياً. بياناتك المحلية محفوظة بأمان، وسأجلب أحدث الأرقام من السيرفر فور عودة الاتصال.',
      executive_insight: '📶 الصمود الأوفلاين نشط: لا توجد أي بيانات مفقودة.',
      kpis: [
        { label: 'آخر سيولة محفوظة', value: cashBal, tone: 'emerald' },
        { label: 'آخر مبيعات محفوظة', value: salesToday, tone: 'sky' }
      ],
      actions: [],
      follow_ups: ['كم السيولة اليوم؟', 'ما هي مبيعات اليوم؟'],
      engine: 'offline_safe_guard'
    };
  }

  // ── Continuous Arabic SpeechRecognition Engine (Hands-Free Duplex + Barge-In) ──
  function stopListening() {
    listening = false;
    if (recognition) {
      try { recognition.stop(); } catch (_) {}
    }
    updateMicUi();
  }

  function updateMicUi() {
    const micBtn = document.getElementById('mgVcMicBtn');
    if (micBtn) {
      micBtn.classList.toggle('listening', listening);
      micBtn.textContent = listening ? '⏹️' : '🎙️';
    }
  }

  function hasForeignLanguageDrift(txt) {
    const clean = String(txt || '').trim();
    if (!clean) return false;
    const arChars = (clean.match(/[\u0600-\u06FF]/g) || []).length;
    const latWords = (clean.match(/[A-Za-z]{3,}/g) || []).length;
    // Detect classic Web Speech API drift into foreign gibberish (e.g. Dutch/English sentences during Arabic dictation)
    return latWords >= 4 && arChars < (clean.length * 0.35);
  }

  let activeMediaRec = null;
  function buildInlineHighGainMicGraph(rawStream) {
    if (window.MgMathematicalVoiceDSP && typeof window.MgMathematicalVoiceDSP.createStudioMicGraph === 'function') {
      return window.MgMathematicalVoiceDSP.createStudioMicGraph(rawStream);
    }
    const AC = window.AudioContext || window.webkitAudioContext;
    if (!AC || !rawStream) return { processedStream: rawStream, stop: () => {} };
    try {
      const ctx = new AC({ latencyHint: 'interactive' });
      if (ctx.state === 'suspended') ctx.resume().catch(() => {});
      const src = ctx.createMediaStreamSource(rawStream);
      const hp = ctx.createBiquadFilter(); hp.type = 'highpass'; hp.frequency.value = 85; hp.Q.value = 0.7071;
      const deMud = ctx.createBiquadFilter(); deMud.type = 'peaking'; deMud.frequency.value = 280; deMud.Q.value = 1.35; deMud.gain.value = -3.2;
      const formant = ctx.createBiquadFilter(); formant.type = 'peaking'; formant.frequency.value = 2650; formant.Q.value = 1.10; formant.gain.value = 5.2;
      const preEmp = ctx.createBiquadFilter(); preEmp.type = 'highshelf'; preEmp.frequency.value = 4200; preEmp.gain.value = 3.8;
      const lp = ctx.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.value = 7800; lp.Q.value = 0.7071;
      const gain = ctx.createGain(); gain.gain.value = 2.25;
      const comp = ctx.createDynamicsCompressor(); comp.threshold.value = -16; comp.knee.value = 8; comp.ratio.value = 5; comp.attack.value = 0.002; comp.release.value = 0.14;
      const dest = ctx.createMediaStreamDestination();
      src.connect(hp); hp.connect(deMud); deMud.connect(formant); formant.connect(preEmp); preEmp.connect(lp); lp.connect(gain); gain.connect(comp); comp.connect(dest);
      return {
        processedStream: (dest.stream && dest.stream.getAudioTracks().length > 0) ? dest.stream : rawStream,
        stop: () => { try { ctx.close(); } catch (_) {} }
      };
    } catch (_) {
      return { processedStream: rawStream, stop: () => {} };
    }
  }

  async function startZeroDriftAudioRecorder() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof window.MediaRecorder === 'undefined') {
      const inp = document.getElementById('mgVcInput');
      if (inp) { inp.placeholder = '⌨️ اكتب سؤالك هنا واضغط إرسال...'; inp.focus(); }
      return;
    }
    if (activeMediaRec && activeMediaRec.state === 'recording') {
      try { activeMediaRec.stop(); } catch (_) {}
      return;
    }
    try {
      const stream = await navigator.mediaDevices.getUserMedia({
        audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true, channelCount: 1, sampleRate: 48000, sampleSize: 24 }
      });
      const dsp = buildInlineHighGainMicGraph(stream);
      const mime = MediaRecorder.isTypeSupported('audio/webm;codecs=opus') ? 'audio/webm;codecs=opus'
        : (MediaRecorder.isTypeSupported('audio/mp4') ? 'audio/mp4' : 'audio/webm');
      const chunks = [];
      const rec = new MediaRecorder(dsp.processedStream, { mimeType: mime, audioBitsPerSecond: 128000 });
      activeMediaRec = rec;
      listening = true;
      updateMicUi();
      if (liveCallActive) updateLiveCallBanner('🎙️ تسجيل استوديو نقي بالذكاء الرياضي ضد الضوضاء (اضغط ⏹️ للإرسال)...');
      rec.ondataavailable = (e) => { if (e.data && e.data.size > 0) chunks.push(e.data); };
      rec.onstop = async () => {
        listening = false;
        activeMediaRec = null;
        updateMicUi();
        dsp.stop();
        stream.getTracks().forEach((t) => { try { t.stop(); } catch (_) {} });
        const blob = new Blob(chunks, { type: mime.split(';')[0] });
        if (blob.size < 400) return;
        const b64 = await new Promise((res) => {
          const fr = new FileReader();
          fr.onloadend = () => res(String(fr.result || '').split(',')[1] || '');
          fr.onerror = () => res('');
          fr.readAsDataURL(blob);
        });
        if (!b64) return;
        try {
          const r = await fetch(CFO_API_URL, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', ...(getAuthToken() ? { 'X-Auth-Token': getAuthToken() } : {}) },
            body: JSON.stringify({ action: 'transcribe_audio', audio_b64: b64, mime_type: mime.split(';')[0], token: getAuthToken() })
          });
          const j = await r.json();
          if (j && j.success && j.transcript) {
            askVoiceCfo(j.transcript);
          }
        } catch (_) {}
      };
      rec.start();
      setTimeout(() => { if (rec.state === 'recording') try { rec.stop(); } catch (_) {} }, 14000);
    } catch (_) {
      listening = false;
      updateMicUi();
    }
  }

  function pickBestCfoAlternative(resItem) {
    if (!resItem || !resItem.length) return '';
    if (window.MgMathematicalVoiceDSP && typeof window.MgMathematicalVoiceDSP.selectBestHypothesis === 'function') {
      return window.MgMathematicalVoiceDSP.selectBestHypothesis(resItem, null, Boolean(resItem.isFinal)).transcript;
    }
    let bestTxt = (resItem[0] && resItem[0].transcript) ? resItem[0].transcript : '';
    let bestSc = -1;
    for (let k = 0; k < Math.min(resItem.length, 5); k++) {
      const tr = (resItem[k] && resItem[k].transcript) ? String(resItem[k].transcript).trim() : '';
      if (!tr) continue;
      const cHat = (typeof resItem[k].confidence === 'number' && resItem[k].confidence > 0) ? resItem[k].confidence : Math.exp(-0.11 * k);
      const arChars = (tr.match(/[\u0600-\u06FF0-9]/g) || []).length;
      const arRatio = arChars / Math.max(1, tr.replace(/\s+/g, '').length);
      const driftPen = hasForeignLanguageDrift(tr) ? 0.5 : 0;
      const sc = (0.45 * cHat) + (0.40 * arRatio) - driftPen;
      if (sc > bestSc) { bestSc = sc; bestTxt = tr; }
    }
    return bestTxt;
  }

  function startListening() {
    clearTimeout(liveRetryTimer);
    stopSpeech(); // Polite Barge-In immediately silences ongoing AI voice!
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SR) {
      startZeroDriftAudioRecorder();
      return;
    }
    if (listening && recognition) {
      stopListening();
      return;
    }

    let gotFinal = false;
    recognition = new SR();
    recognition.lang = dialect === 'egyptian' ? 'ar-EG' : (dialect === 'gulf' ? 'ar-SA' : 'ar-SD');
    recognition.interimResults = true;
    recognition.continuous = false;
    recognition.maxAlternatives = 5;
    listening = true;
    updateMicUi();
    if (liveCallActive) updateLiveCallBanner('🎙️ أستمع لك الآن بأعلى نقاء صوتي — تحدث بحرية بلا لمس...');

    if (navigator.vibrate) {
      try { navigator.vibrate(14); } catch (_) {}
    }

    recognition.onresult = (ev) => {
      const transcript = Array.from(ev.results).map((r) => pickBestCfoAlternative(r)).join(' ').trim();
      const inp = document.getElementById('mgVcInput');
      if (inp) inp.value = transcript;
      if (liveCallActive && transcript) updateLiveCallBanner('🎙️ «' + transcript.slice(0, 44) + '»');
      if (ev.results[ev.results.length - 1].isFinal) {
        gotFinal = true;
        listening = false;
        updateMicUi();
        if (hasForeignLanguageDrift(transcript)) {
          // Strip non-Arabic drift tokens if Arabic lead exists; otherwise notify user calmly without executing corrupted text
          const arOnly = transcript.replace(/[A-Za-z][A-Za-z0-9'\-., ]{6,}/g, '').trim();
          if (arOnly.length >= 4) {
            askVoiceCfo(arOnly);
          } else {
            appendAiBubble({
              display_reply: '🎙️ تم رصد انحراف في التعرّف الصوتي للغة أجنبية بسبب الضوضاء وتم تجاهله لحماية الدقة. أعد التحدث بوضوح أو اضغط 🎙️ للتسجيل عالي الدقة.',
              spoken_reply: 'تم تجاهل ضوضاء غير عربية لحماية الدقة، تفضل بإعادة الأمر.',
              kpis: [], actions: [], follow_ups: ['كم السيولة اليوم؟', 'افتح إعداد العملتين']
            });
          }
          return;
        }
        askVoiceCfo(transcript);
      }
    };

    recognition.onerror = (err) => {
      const code = err && err.error ? String(err.error) : '';
      if (code === 'language-not-supported' && recognition && recognition.lang !== 'ar-SA') {
        recognition.lang = 'ar-SA';
        try { recognition.start(); return; } catch (_) {}
      }
      listening = false;
      updateMicUi();
      // During Hands-Free Live Call, smoothly re-arm mic on silence timeout so conversation never drops!
      if (liveCallActive && (code === 'no-speech' || code === 'aborted') && !isSpeaking) {
        scheduleNextLiveTurn();
      } else if (code === 'not-allowed' || code === 'service-not-allowed') {
        liveCallActive = false;
        updateLiveCallBanner('');
      }
    };

    recognition.onend = () => {
      listening = false;
      updateMicUi();
      if (liveCallActive && !gotFinal && !isSpeaking) {
        scheduleNextLiveTurn();
      }
    };

    try { recognition.start(); } catch (_) { listening = false; updateMicUi(); startZeroDriftAudioRecorder(); }
  }

  // ── EXACT User-Requested FAB Ergonomics:
  //    • Short Tap (< 1.2s): Opens Executive Chat Window
  //    • Hold ~1.2s -> Release: Launches Continuous Hands-Free Live Voice Call (Ask <-> Answer with ZERO tapping!)
  const HOLD_TO_LIVE_CALL_MS = 1200;

  function ensureFab() {
    const existing = document.getElementById('mgVoiceFab');
    if (existing) existing.remove();
    const btn = document.createElement('button');
    btn.id = 'mgVoiceFab';
    btn.type = 'button';
    btn.title = 'ضغطة سريعة: نافذة الحوار | ضغط 1.2 ثانية ثم رفع اليد: حوار صوتي حي متواصل بلا لمس!';
    btn.setAttribute('aria-label', 'البروفيسور الصوتي التنفيذي 365');
    btn.textContent = '🎙️';

    let chargeTimer = null;
    let liveReadyTimer = null;
    let readyForLiveCall = false;
    let suppressNextClickUntil = 0;

    const onPressStart = () => {
      readyForLiveCall = false;
      clearTimeout(chargeTimer);
      clearTimeout(liveReadyTimer);
      chargeTimer = setTimeout(() => {
        btn.classList.add('is-charging');
        showChargeHint('⏳ استمر بالضغط لحظة لبدء الحوار الصوتي المتواصل...');
      }, 280);
      liveReadyTimer = setTimeout(() => {
        readyForLiveCall = true;
        btn.classList.remove('is-charging');
        btn.classList.add('is-walkie');
        if (navigator.vibrate) { try { navigator.vibrate([22, 45, 38]); } catch (_) {} }
        showChargeHint('🟢 جاهز! ارفع إصبعك الآن لبدء الحوار الصوتي المباشر بلا لمس');
      }, HOLD_TO_LIVE_CALL_MS);
    };

    const onPressCancel = () => {
      clearTimeout(chargeTimer);
      clearTimeout(liveReadyTimer);
      btn.classList.remove('is-charging', 'is-walkie');
      hideChargeHint();
      readyForLiveCall = false;
    };

    const onPressEnd = () => {
      clearTimeout(chargeTimer);
      clearTimeout(liveReadyTimer);
      btn.classList.remove('is-charging', 'is-walkie');
      hideChargeHint();
      if (readyForLiveCall) {
        readyForLiveCall = false;
        suppressNextClickUntil = Date.now() + 650;
        // User held >= 1.2s and lifted finger -> launch Continuous Hands-Free Live Call!
        startHandsFreeCall();
      }
    };

    btn.addEventListener('touchstart', onPressStart, { passive: true });
    btn.addEventListener('touchend', onPressEnd, { passive: true });
    btn.addEventListener('touchcancel', onPressCancel, { passive: true });
    btn.addEventListener('mousedown', onPressStart);
    btn.addEventListener('mouseup', onPressEnd);
    btn.addEventListener('mouseleave', onPressCancel);
    btn.addEventListener('click', (e) => {
      if (Date.now() < suppressNextClickUntil || readyForLiveCall) {
        e.preventDefault();
        readyForLiveCall = false;
        return;
      }
      openModal(false);
    });
    document.body.appendChild(btn);
  }

  async function fetchBehaviorQuietly() {
    if (navigator.onLine === false) return;
    try {
      const headers = { 'Content-Type': 'application/json' };
      const tok = getAuthToken();
      if (tok) headers['X-Auth-Token'] = tok;
      const r = await fetch(CFO_API_URL, {
        method: 'POST',
        credentials: 'same-origin',
        headers,
        body: JSON.stringify({ action: 'behavior_profile', token: tok })
      });
      const j = await r.json();
      if (j && j.success && j.behavior) {
        saveLocalBehavior(j.behavior);
        if (Array.isArray(j.prewarmed_cards)) prewarmedCards = j.prewarmed_cards;
        renderPrewarmBar();
        renderChips(null);
        renderBehaviorPanel();
      }
    } catch (_) {}
  }

  function openModal(autoListenOnFirstOpen) {
    hideChargeHint();

    let ov = document.getElementById('mgVoiceCmdOverlay');
    if (!ov) {
      ov = document.createElement('div');
      ov.id = 'mgVoiceCmdOverlay';
      ov.addEventListener('click', (e) => {
        if (e.target === ov) { stopHandsFreeCall(); ov.classList.remove('open'); }
      });
      document.body.appendChild(ov);
    }

    if (!ov.querySelector('.mg-vc-sheet')) {
      const privOn = isPrivacyShieldActive();
      ov.innerHTML = `
        <div class="mg-vc-sheet">
          <div class="mg-vc-hdr">
            <div>
              <div style="font-size:.94rem;font-weight:900">🎩 البروفيسور الصوتي التنفيذي 365°</div>
              <div style="font-size:.69rem;opacity:.78">Gemini 4 Neon (xhigh) • صوت 3.8 أنفاس بشرية • حوكمة ورادار تطوير</div>
            </div>
            <button type="button" id="mgVcCloseBtn" data-close="1" style="width:32px;height:32px;border-radius:10px;border:1.5px solid rgba(239,68,68,.55);background:rgba(239,68,68,.16);color:#f87171;font-weight:900;cursor:pointer">✕</button>
          </div>

          <div id="mgVcLiveCallBar" title="المس هنا للمقاطعة والتحدث فوراً">
            <div style="display:flex;align-items:center;gap:8px;min-width:0">
              <span class="mg-vc-waves"><i></i><i></i><i></i><i></i></span>
              <span class="mg-vc-live-status" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">🟢 الحوار المباشر نشط — تحدث الآن...</span>
            </div>
            <button type="button" id="mgVcEndLiveBtn" style="padding:5px 10px;border:none;border-radius:10px;background:#dc2626;color:#fff;font-size:.72rem;font-weight:900;cursor:pointer;flex-shrink:0">⏹️ إنهاء</button>
          </div>

          <div class="mg-vc-ctrlbar">
            <button type="button" id="mgVcDuplexBtn" class="mg-vc-pillbtn ${liveCallActive || duplexCallMode ? 'active' : ''}">📞 حوار مباشر بلا لمس</button>
            <button type="button" id="mgVcMuteBtn" class="mg-vc-pillbtn ${privOn ? 'warn' : ''}">${privOn ? '🔇 صامت (خصوصية)' : '🔊 ناطق 3.8 HD'}</button>
            <button type="button" id="mgVcBehaviorBtn" class="mg-vc-pillbtn">🧠 سلوكك والتطوير</button>
            <a href="executive-council.php" class="mg-vc-pillbtn" style="text-decoration:none;border-color:rgba(56,189,248,.65)">👑 مجلس القرار 5D</a>
            <select id="mgVcDialectSel" class="mg-vc-pillbtn" style="padding:4px 8px">
              <option value="warm_professor" ${dialect === 'warm_professor' ? 'selected' : ''}>🇴🇲 البروفيسور الدافئ</option>
              <option value="sudanese" ${dialect === 'sudanese' ? 'selected' : ''}>🇸🇩 سوداني (معاوية)</option>
              <option value="gulf" ${dialect === 'gulf' ? 'selected' : ''}>🇸🇦 خليجي (حامد)</option>
              <option value="egyptian" ${dialect === 'egyptian' ? 'selected' : ''}>🇪🇬 مصري (شاكر)</option>
            </select>
          </div>

          <div id="mgVcBehaviorPanel" class="mg-vc-bhpanel"></div>

          <div id="mgVcPrewarmBar"></div>

          <div id="mgVcThread" class="mg-vc-thread"></div>

          <div id="mgVcChipsBar" class="mg-vc-chips"></div>

          <div class="mg-vc-composer">
            <button type="button" id="mgVcMicBtn" class="mg-vc-micmain" title="تحدث الآن (يقاطع الكلام فوراً)">🎙️</button>
            <input id="mgVcInput" class="mg-vc-input" type="text" placeholder="اسألني عن السيولة، الغد، رصيد فلان، المبيعات، الإذونات...">
            <button type="button" id="mgVcGoBtn" class="mg-vc-send">إرسال</button>
          </div>
        </div>
      `;

      ov.querySelector('#mgVcCloseBtn').onclick = () => { stopHandsFreeCall(); ov.classList.remove('open'); };
      ov.querySelector('#mgVcEndLiveBtn').onclick = (e) => { e.stopPropagation(); stopHandsFreeCall(); };
      ov.querySelector('#mgVcLiveCallBar').onclick = () => {
        if (liveCallActive) startListening(); // Instant polite barge-in!
      };
      ov.querySelector('#mgVcMicBtn').onclick = () => startListening();
      ov.querySelector('#mgVcDuplexBtn').onclick = () => {
        if (liveCallActive) {
          duplexCallMode = false;
          savePrefs();
          stopHandsFreeCall();
        } else {
          startHandsFreeCall();
        }
      };
      ov.querySelector('#mgVcMuteBtn').onclick = (e) => {
        manualMuted = !manualMuted;
        if (manualMuted) stopSpeech();
        const mutedNow = isPrivacyShieldActive();
        e.currentTarget.classList.toggle('warn', mutedNow);
        e.currentTarget.textContent = mutedNow ? '🔇 صامت (خصوصية)' : '🔊 ناطق 3.8 HD';
        savePrefs();
      };
      ov.querySelector('#mgVcBehaviorBtn').onclick = (e) => {
        behaviorPanelOpen = !behaviorPanelOpen;
        e.currentTarget.classList.toggle('active', behaviorPanelOpen);
        renderBehaviorPanel();
        if (behaviorPanelOpen && !behaviorProfile) fetchBehaviorQuietly();
      };
      ov.querySelector('#mgVcDialectSel').onchange = (e) => {
        dialect = e.target.value;
        savePrefs();
      };

      const inp = ov.querySelector('#mgVcInput');
      ov.querySelector('#mgVcGoBtn').onclick = () => askVoiceCfo(inp.value);
      inp.addEventListener('keydown', (e) => { if (e.key === 'Enter') askVoiceCfo(inp.value); });

      if (chatHistory.length === 0) {
        appendAiBubble({
          display_reply: 'أهلاً بك يا سيدي المدير 🎩\nأنا **البروفيسور الصوتي التنفيذي 365°** — يعمل بعقل **Gemini 4 Carbon/Neon** وصوت **Gemini 3.8 Studio HD**.\n• **ضغطة سريعة 🎙️:** تفتح نافذة الحوار والأرقام.\n• **اضغط 1.2 ثانية وارفع يدك:** يبدأ **حوار صوتي حي متواصل بلا لمس** (تسأل ← أجيب ← أستمع تلقائياً للسؤال التالي)!',
          spoken_reply: 'أهلاً بك يا سيدي المدير. أنا البروفيسور الصوتي التنفيذي. اسألني أي سؤال عن السيولة أو المبيعات أو العملاء وسأتحاور معك مباشرة.',
          executive_insight: privOn
            ? '🔒 وضع الخصوصية نشط: سأعرض جميع الأرقام كتابياً بصمت تام لحماية سريتك.'
            : '💎 نصيحة: أي ميزة تطلبها وغير موجودة في النظام أُوثّقها وأرفعها تلقائياً لفريق التطوير!',
          kpis: [],
          actions: [],
          engine: 'gemini_4_neon_365'
        });
      }
    }

    const muteBtn = ov.querySelector('#mgVcMuteBtn');
    if (muteBtn) {
      const mutedNow = isPrivacyShieldActive();
      muteBtn.classList.toggle('warn', mutedNow);
      muteBtn.textContent = mutedNow ? '🔇 صامت (خصوصية)' : '🔊 ناطق 3.8 HD';
    }

    updateLiveCallBanner(liveCallActive ? '🟢 الحوار الصوتي المباشر نشط — تحدث الآن بلا لمس...' : '');
    renderPrewarmBar();
    renderChips(null);
    renderBehaviorPanel();
    fetchBehaviorQuietly();
    ov.classList.add('open');

    if (autoListenOnFirstOpen && (liveCallActive || duplexCallMode) && !listening) {
      setTimeout(() => startListening(), 260);
    }
  }

  function init() {
    loadPrefs();
    injectStyles();
    ensureFab();
  }

  window.MgVoiceCommand = {
    __v365: true,
    open: () => openModal(false),
    startLiveCall: startHandsFreeCall,
    stopLiveCall: stopHandsFreeCall,
    ask: (txt) => { openModal(false); return askVoiceCfo(txt); },
    parseText: (txt) => askVoiceCfo(txt),
    stopSpeech,
    isPrivacyShieldActive,
    getLastParsed: () => lastParsed,
    getState: () => ({ activeEntity, lastTopic, liveCallActive, duplexCallMode, dialect, historyLen: chatHistory.length, prewarmedCount: prewarmedCards.length, behaviorProfile })
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
  else init();
})();
