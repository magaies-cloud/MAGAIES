/**
 * AL-SAYTARA ERP 2027 — Wave 3 Universal Voice-to-Action Executive Command Bar
 * ═══════════════════════════════════════════════════════════════════════════
 * Works from ANY mobile screen — even while the Top Header & Bourse are hidden!
 * - Floating ergonomic thumb FAB (#mgVoiceFab, respects Wave 1 hand_mode)
 * - Native Arabic SpeechRecognition + instant keyboard/chip fallback
 * - Structured 1-Tap Confirmation Preview Card with Arabic Tafqeet (zero blind posting)
 */
(function () {
  'use strict';
  if (window.MgVoiceCommand) return;

  // Never show staff voice command bar on public customer catalog / QR pages
  const qs = (location.search || '').toLowerCase();
  if (qs.includes('mode=catalog') || qs.includes('customer_qr=1')) return;

  const API_URL = 'api/sovereign_autonomous_v3_api.php';
  let recognition = null;
  let listening = false;
  let lastParsed = null;

  function injectStyles() {
    if (document.getElementById('mgVoiceCmdWave3Css')) return;
    const st = document.createElement('style');
    st.id = 'mgVoiceCmdWave3Css';
    st.textContent = `
      #mgVoiceFab {
        position: fixed;
        bottom: calc(66px + env(safe-area-inset-bottom, 0px));
        right: 12px;
        z-index: 62;
        width: 44px;
        height: 44px;
        border-radius: 999px;
        border: 2px solid #38bdf8;
        background: linear-gradient(135deg, #0284c7, #4f46e5);
        color: #ffffff;
        font-size: 19px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 8px 24px rgba(2, 132, 199, 0.45);
        cursor: pointer;
        opacity: 0.94;
        transition: transform 0.14s ease, opacity 0.14s ease;
      }
      html[data-mg-hand="left"] #mgVoiceFab {
        right: auto;
        left: 12px;
      }
      #mgVoiceFab:active { transform: scale(0.92); }
      #mgVoiceCmdOverlay {
        position: fixed;
        inset: 0;
        z-index: 2147483632;
        background: rgba(2, 6, 23, 0.82);
        display: none;
        align-items: flex-end;
        justify-content: center;
        padding: 10px;
        direction: rtl;
        font-family: 'Cairo', 'Tajawal', system-ui, sans-serif;
      }
      #mgVoiceCmdOverlay.open { display: flex; }
      .mg-vc-sheet {
        width: 100%;
        max-width: 500px;
        max-height: 85dvh;
        overflow-y: auto;
        background: #0f172a;
        color: #f8fafc;
        border: 2px solid #38bdf8;
        border-radius: 22px;
        padding: 15px;
        display: grid;
        gap: 10px;
        box-shadow: 0 22px 58px rgba(0, 0, 0, 0.68);
      }
      html[data-mode="light"] .mg-vc-sheet,
      html[data-theme-mode="light"] .mg-vc-sheet {
        background: #ffffff;
        color: #0f172a;
        border-color: #0284c7;
      }
      .mg-vc-chips { display: flex; gap: 6px; overflow-x: auto; padding-bottom: 2px; }
      .mg-vc-chip {
        white-space: nowrap;
        padding: 6px 10px;
        border-radius: 999px;
        border: 1.5px solid rgba(56, 189, 248, 0.5);
        background: rgba(2, 132, 199, 0.15);
        color: inherit;
        font-size: 0.74rem;
        font-weight: 900;
        cursor: pointer;
      }
      .mg-vc-preview {
        border-radius: 15px;
        border: 2px solid #10b981;
        background: rgba(16, 185, 129, 0.12);
        padding: 11px 12px;
        display: grid;
        gap: 6px;
        font-size: 0.82rem;
      }
      @media print {
        #mgVoiceFab, #mgVoiceCmdOverlay { display: none !important; }
      }
    `;
    document.head.appendChild(st);
  }

  function ensureFab() {
    if (document.getElementById('mgVoiceFab')) return;
    const btn = document.createElement('button');
    btn.id = 'mgVoiceFab';
    btn.type = 'button';
    btn.title = 'المايك القيادي الموحّد (سندات، فواتير، كشوفات، وفتح الشاشات صوتياً)';
    btn.setAttribute('aria-label', 'الأمر الصوتي التنفيذي الموحد');
    btn.textContent = '🎙️';
    btn.addEventListener('click', openModal);
    document.body.appendChild(btn);
  }

  function esc(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  }

  async function commitDirectOfflineAware(cmd) {
    const box = document.getElementById('mgVcPreviewBox');
    if (cmd && cmd._aiDraft && window.MgMobileAI2027 && typeof window.MgMobileAI2027.commitVoiceDraft === 'function') {
      await window.MgMobileAI2027.commitVoiceDraft();
      const ov = document.getElementById('mgVoiceCmdOverlay');
      if (ov) ov.classList.remove('open');
      return;
    }
    if (cmd && (cmd.intent === 'voucher_receipt' || cmd.intent === 'voucher_payment') && window.MgMobileAI2027 && typeof window.MgMobileAI2027.postOrQueue === 'function') {
      const r = await window.MgMobileAI2027.postOrQueue('save_voucher', {
        type: cmd.intent === 'voucher_receipt' ? 'receipt' : 'payment',
        amount: Number(cmd.amount || 0),
        partyName: cmd.party || '',
        paymentMethod: /بنك|تحويل/i.test(String(cmd.method || '')) ? 'bank' : 'cash',
        notes: 'سند صوتي قيادي موحّد'
      }, (cmd.intent === 'voucher_receipt' ? 'قبض صوتي ' : 'صرف صوتي ') + Number(cmd.amount || 0).toLocaleString('en-US'));
      if (box) {
        box.innerHTML = `<div class="mg-vc-preview" style="border-color:#10b981"><b>${r && r.queued_offline ? '📶 تم الحفظ أوفلاين بنجاح وسيُرحّل فور عودة الشبكة' : (r && r.success ? '✅ تم الترحيل المحاسبي الفوري بنجاح!' : '⚠️ ' + esc((r && r.error) || 'تعذر الترحيل المباشر — يمكنك الفتح في شاشة السند'))}</b></div>`;
      }
      return;
    }
    executeParsed(cmd);
  }

  function renderPreview(cmd) {
    lastParsed = cmd;
    const box = document.getElementById('mgVcPreviewBox');
    if (!box) return;
    if (!cmd || cmd.intent === 'unknown') {
      box.innerHTML = `<div style="padding:10px;border-radius:12px;border:1.5px solid #f59e0b;font-size:.8rem;color:#fbbf24">⚠️ ${esc((cmd && cmd.label) || 'لم يُفهم الأمر بعد — جرّب مثالاً من الأعلى')}</div>`;
      return;
    }

    let bodyHtml = `<div style="display:flex;justify-content:space-between;align-items:center;gap:6px">
      <b>${esc(cmd.label)}</b>
      <span style="font-size:.72rem;padding:2px 8px;border-radius:999px;background:#059669;color:#fff">دقة ${cmd.confidence || 90}%</span>
    </div>`;

    if (cmd.intent === 'voucher_receipt' || cmd.intent === 'voucher_payment') {
      const taf = (typeof window.alsaytaraTafqeet === 'function' && cmd.amount > 0) ? window.alsaytaraTafqeet(cmd.amount) : '';
      bodyHtml += `
        <div>👤 الطرف: <b>${esc(cmd.party || 'غير محدد')}</b></div>
        <div>💰 المبلغ: <b style="font-family:monospace;font-size:1rem">${Number(cmd.amount || 0).toLocaleString('en-US')} ${esc(cmd.currency || 'SDG')}</b> ${taf ? ('<div style="font-size:.74rem;color:#38bdf8">' + esc(taf) + '</div>') : ''}</div>
        <div>🏦 الطريقة: <b>${esc(cmd.method || 'نقدي')}</b></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-top:4px">
          <button type="button" id="mgVcDirectPostBtn" style="padding:10px;border:none;border-radius:12px;background:linear-gradient(135deg,#059669,#047857);color:#fff;font-weight:900;font-size:.8rem;cursor:pointer">⚡ ترحيل فوري (أوفلاين/أونلاين)</button>
          <button type="button" id="mgVcExecBtn" style="padding:10px;border:1.5px solid #38bdf8;border-radius:12px;background:rgba(2,132,199,.2);color:inherit;font-weight:900;font-size:.8rem;cursor:pointer">📝 فتح بشاشة السند</button>
        </div>
      `;
    } else if (cmd.intent === 'ai_sales_draft') {
      const d = cmd._aiDraft || {};
      const taf = (typeof window.alsaytaraTafqeet === 'function' && Number(d.total || d.amount || 0) > 0) ? window.alsaytaraTafqeet(Number(d.total || d.amount)) : '';
      bodyHtml += `
        <div>🤖 ${esc(cmd.reply || 'مسودة عملية محاسبية جاهزة للاعتماد')}</div>
        ${d.partyName || d.customerName ? `<div>👤 الطرف: <b>${esc(d.partyName || d.customerName)}</b></div>` : ''}
        ${(d.total || d.amount) ? `<div>💰 القيمة: <b style="font-family:monospace;font-size:1rem">${Number(d.total || d.amount).toLocaleString('en-US')} ج.س</b>${taf ? ('<div style="font-size:.74rem;color:#38bdf8">' + esc(taf) + '</div>') : ''}</div>` : ''}
        <button type="button" id="mgVcDirectPostBtn" style="margin-top:4px;padding:11px;border:none;border-radius:12px;background:linear-gradient(135deg,#10b981,#047857);color:#fff;font-weight:900;font-size:.86rem;cursor:pointer">✅ اعتماد وترحيل المسودة الآن (يدعم الأوفلاين)</button>
      `;
    } else if (cmd.intent === 'navigate_screen') {
      bodyHtml += `<button type="button" id="mgVcExecBtn" style="margin-top:4px;padding:10px;border:none;border-radius:12px;background:linear-gradient(135deg,#0284c7,#2563eb);color:#fff;font-weight:900;cursor:pointer">🚀 فتح الشاشة فوراً</button>`;
    } else if (cmd.intent === 'account_statement') {
      const ms = cmd.live_matches || [];
      bodyHtml += ms.length
        ? ms.map((x) => `<div style="display:flex;justify-content:space-between;padding:5px 8px;border-radius:9px;background:rgba(15,23,42,.45)"><span>${esc(x.name)}</span><b style="font-family:monospace">${Number(x.balance || 0).toLocaleString('en-US')}</b></div>`).join('')
        : '<div style="opacity:.8">لا توجد مطابقة مباشرة — يمكنك فتح دفتر الأستاذ العام.</div>';
    } else if (cmd.intent === 'overdue_debtors') {
      const ds = cmd.live_debtors || [];
      bodyHtml += ds.length
        ? ds.map((x) => `<div style="display:flex;justify-content:space-between;padding:5px 8px;border-radius:9px;background:rgba(15,23,42,.45)"><span>${esc(x.name)}</span><b style="font-family:monospace;color:#f87171">${Number(x.balance || 0).toLocaleString('en-US')}</b></div>`).join('')
        : '<div style="color:#10b981">✅ لا توجد ديون متأخرة حالياً!</div>';
    } else if (cmd.intent === 'daily_summary') {
      const m = cmd.live_summary || {};
      bodyHtml += `
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
          <div style="padding:7px;border-radius:10px;background:rgba(15,23,42,.5)">🛒 المبيعات<br><b style="font-family:monospace;color:#38bdf8">${Number(m.sales_total || 0).toLocaleString('en-US')}</b></div>
          <div style="padding:7px;border-radius:10px;background:rgba(15,23,42,.5)">💧 صافي التدفق<br><b style="font-family:monospace;color:#10b981">${Number(m.net_cashflow || 0).toLocaleString('en-US')}</b></div>
        </div>
        <button type="button" id="mgVcExecBtn" style="margin-top:4px;padding:10px;border:none;border-radius:12px;background:linear-gradient(135deg,#f59e0b,#d97706);color:#020617;font-weight:900;cursor:pointer">🌙 فتح الإغلاق اليومي وغرفة الحوكمة</button>
      `;
    }

    box.innerHTML = `<div class="mg-vc-preview">${bodyHtml}</div>`;
    const execBtn = document.getElementById('mgVcExecBtn');
    if (execBtn) execBtn.onclick = () => executeParsed(cmd);
    const directBtn = document.getElementById('mgVcDirectPostBtn');
    if (directBtn) directBtn.onclick = () => commitDirectOfflineAware(cmd);
  }

  function executeParsed(cmd) {
    if (!cmd) return;
    const ov = document.getElementById('mgVoiceCmdOverlay');
    if (ov) ov.classList.remove('open');
    if (cmd.target_url) {
      window.location.href = cmd.target_url;
    } else if (cmd.intent === 'daily_summary') {
      window.location.href = 'mobile-governance-center.php';
    }
  }

  async function parseText(text) {
    const clean = String(text || '').trim();
    if (!clean) return;
    const box = document.getElementById('mgVcPreviewBox');
    if (box) box.innerHTML = '<div style="font-size:.8rem;color:#38bdf8">🤖 جاري تحليل الأمر بالذكاء المالي الموحّد...</div>';
    try {
      const r = await fetch(API_URL, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'parse_voice_command', text: clean })
      });
      const j = await r.json();
      if (j && j.success && j.command && j.command.intent !== 'unknown') {
        renderPreview(j.command);
        return;
      }
      // Seamless Dual-Engine Fallback for Sales Invoice / Complex ERP Voice Dictation (Zero Raw JSON!)
      if (window.MgMobileAI2027 && typeof window.MgMobileAI2027.parseVoiceText === 'function') {
        const aiRes = await window.MgMobileAI2027.parseVoiceText(clean);
        if (aiRes && aiRes.intent && aiRes.intent !== 'unknown') {
          renderPreview({
            intent: aiRes.draft ? 'ai_sales_draft' : 'unknown',
            label: aiRes.intent === 'create_sales_invoice' ? '🧾 مسودة فاتورة مبيعات صوتية' : '💵 مسودة عملية مالية صوتية',
            reply: aiRes.reply || '',
            confidence: Math.round((aiRes.confidence || 0.88) * 100),
            _aiDraft: aiRes.draft || null
          });
          return;
        }
      }
      renderPreview((j && j.command) || { intent: 'unknown', label: 'لم يُفهم الأمر بعد — جرّب مثالاً من الأعلى' });
    } catch (_) {
      if (box) box.innerHTML = '<div style="color:#f87171;font-size:.8rem">⚠️ تعذر الاتصال بالخادم — تحقق من الإنترنت.</div>';
    }
  }

  function toggleMic() {
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    const micBtn = document.getElementById('mgVcMicBtn');
    if (!SR) {
      if (micBtn) micBtn.textContent = '⌨️ اكتب الأمر بالأسفل';
      return;
    }
    if (listening && recognition) {
      try { recognition.stop(); } catch (_) {}
      listening = false;
      if (micBtn) micBtn.textContent = '🎙️ ابدأ التحدث الآن';
      return;
    }
    recognition = new SR();
    recognition.lang = 'ar-SD';
    recognition.interimResults = true;
    recognition.maxAlternatives = 1;
    listening = true;
    if (micBtn) micBtn.textContent = '🔴 جارٍ الاستماع... (اضغط للإيقاف)';

    recognition.onresult = (ev) => {
      const transcript = Array.from(ev.results).map((r) => r[0].transcript).join(' ').trim();
      const inp = document.getElementById('mgVcInput');
      if (inp) inp.value = transcript;
      if (ev.results[ev.results.length - 1].isFinal) {
        listening = false;
        if (micBtn) micBtn.textContent = '🎙️ ابدأ التحدث الآن';
        parseText(transcript);
      }
    };
    recognition.onerror = () => {
      listening = false;
      if (micBtn) micBtn.textContent = '🎙️ ابدأ التحدث الآن';
    };
    recognition.onend = () => {
      listening = false;
      if (micBtn) micBtn.textContent = '🎙️ ابدأ التحدث الآن';
    };
    try { recognition.start(); } catch (_) { listening = false; }
  }

  function openModal() {
    let ov = document.getElementById('mgVoiceCmdOverlay');
    if (!ov) {
      ov = document.createElement('div');
      ov.id = 'mgVoiceCmdOverlay';
      ov.addEventListener('click', (e) => { if (e.target === ov) ov.classList.remove('open'); });
      document.body.appendChild(ov);
    }
    ov.innerHTML = `
      <div class="mg-vc-sheet">
        <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid rgba(148,163,184,.28);padding-bottom:8px">
          <div>
            <div style="font-size:.96rem;font-weight:900">🎙️ الأمر الصوتي التنفيذي الشامل (AI)</div>
            <div style="font-size:.72rem;opacity:.75">يعمل من أي شاشة مع معاينة وتأكيد قبل التنفيذ</div>
          </div>
          <button type="button" id="mgVcCloseBtn" style="width:32px;height:32px;border-radius:10px;border:1.5px solid rgba(239,68,68,.55);background:rgba(239,68,68,.16);color:#f87171;font-weight:900;cursor:pointer">✕</button>
        </div>

        <button type="button" id="mgVcMicBtn" style="padding:12px;border:none;border-radius:14px;background:linear-gradient(135deg,#0284c7,#4f46e5);color:#fff;font-weight:900;font-size:.92rem;cursor:pointer">🎙️ ابدأ التحدث الآن</button>

        <div style="display:flex;gap:6px">
          <input id="mgVcInput" type="text" placeholder="مثال: سند قبض من محمد أحمد 500 ألف بنكك" style="flex:1;padding:9px 11px;border-radius:12px;border:1.8px solid rgba(56,189,248,.5);background:rgba(15,23,42,.55);color:inherit;font-weight:800;font-size:.84rem">
          <button type="button" id="mgVcGoBtn" style="padding:0 14px;border:none;border-radius:12px;background:#10b981;color:#022c22;font-weight:900;cursor:pointer">تحليل</button>
        </div>

        <div class="mg-vc-chips">
          <button type="button" class="mg-vc-chip" data-cmd="سند قبض من شركة النيل 500 ألف بنكك">📥 مثال سند قبض</button>
          <button type="button" class="mg-vc-chip" data-cmd="تقرير اليوم">📊 تقرير اليوم</button>
          <button type="button" class="mg-vc-chip" data-cmd="أظهر العملاء المتأخرين فوق 30 يوم">⏳ متأخرين +30 يوم</button>
          <button type="button" class="mg-vc-chip" data-cmd="افتح الكاشير">🛒 افتح الكاشير</button>
        </div>

        <div id="mgVcPreviewBox"></div>
      </div>
    `;
    ov.querySelector('#mgVcCloseBtn').onclick = () => ov.classList.remove('open');
    ov.querySelector('#mgVcMicBtn').onclick = toggleMic;
    const inp = ov.querySelector('#mgVcInput');
    ov.querySelector('#mgVcGoBtn').onclick = () => parseText(inp.value);
    inp.addEventListener('keydown', (e) => { if (e.key === 'Enter') parseText(inp.value); });
    ov.querySelectorAll('[data-cmd]').forEach((c) => {
      c.onclick = () => {
        inp.value = c.getAttribute('data-cmd');
        parseText(inp.value);
      };
    });
    ov.classList.add('open');
  }

  function init() {
    injectStyles();
    ensureFab();
  }

  window.MgVoiceCommand = {
    open: openModal,
    parseText,
    getLastParsed: () => lastParsed
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
  else init();
})();
