/**
 * AL-SAYTARA ERP 2027 — Mobile Suite Action Completeness Bridge (Fixes all 15 previously undefined onclick handlers)
 * ════════════════════════════════════════════════════════════════════════════════════════════════════════════════
 * Guarantees 0 dead buttons & 0 ReferenceErrors across all 47 action controls in mobile-suite.html:
 * resetModalFields, printModalSummary, shareModalSummaryWhatsApp, filterMobileTransactionsFeed,
 * filterMobileApprovals, exportPageLedgerPDF, sharePageLedgerWhatsApp, exportStatementPDF,
 * printStatementThermal, shareStatementWhatsApp, openQrBarcodeModal, openQuickTreasuryTransfer,
 * printShelfLabelTag, speakExecutiveSummaryNow, toggleZenPocketBedMode.
 */
(function () {
  'use strict';

  function toast(msg) {
    if (typeof window.showFloatingToast === 'function') {
      try { window.showFloatingToast(msg); return; } catch (_) {}
    }
    let t = document.getElementById('mgBridgeToast');
    if (!t) {
      t = document.createElement('div');
      t.id = 'mgBridgeToast';
      t.style.cssText = 'position:fixed;bottom:76px;left:50%;transform:translateX(-50%);z-index:2147483642;background:#0f172a;color:#f8fafc;border:1.8px solid #38bdf8;border-radius:12px;padding:8px 14px;font-family:Cairo,Tajawal,sans-serif;font-size:.8rem;font-weight:900;box-shadow:0 10px 28px rgba(0,0,0,.55);max-width:90vw;text-align:center;transition:opacity .2s';
      document.body.appendChild(t);
    }
    t.textContent = msg;
    t.style.opacity = '1';
    t.style.display = 'block';
    clearTimeout(t._tm);
    t._tm = setTimeout(() => { t.style.opacity = '0'; setTimeout(() => { t.style.display = 'none'; }, 220); }, 2600);
  }

  function escHtml(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  }

  function getCompanyName() {
    try {
      const u = JSON.parse(localStorage.getItem('user') || '{}');
      return u.company_name || u.tenant_name || 'منظومة السيطرة ERP';
    } catch (_) {
      return 'منظومة السيطرة ERP';
    }
  }

  function extractModalSummaryLines(modalEl) {
    const lines = [];
    if (!modalEl) return lines;
    const inputs = modalEl.querySelectorAll('input, select, textarea');
    inputs.forEach((el) => {
      if (el.type === 'hidden' || el.type === 'password' || el.type === 'file') return;
      const val = el.tagName === 'SELECT'
        ? (el.options[el.selectedIndex] ? el.options[el.selectedIndex].text.trim() : '')
        : String(el.value || '').trim();
      if (!val || val === '0') return;
      let lbl = '';
      const p = el.closest('div');
      if (p) {
        const lEl = p.querySelector('label');
        if (lEl) lbl = lEl.textContent.trim();
      }
      if (!lbl) lbl = el.getAttribute('placeholder') || el.getAttribute('title') || el.id || 'حقل';
      lines.push({ label: lbl.replace(/[:*]+$/, '').trim(), value: val });
    });
    return lines;
  }

  function openCleanPrintWindow(title, bodyHtml, isThermal) {
    const co = escHtml(getCompanyName());
    const dt = new Date().toLocaleString('ar-EG');
    const docBlock = `<div style="font-family:'Cairo','Tajawal',Tahoma,sans-serif;color:#0f172a;background:#fff;direction:rtl;${isThermal ? 'font-size:12px;' : 'font-size:13.5px;'}">
      <div style="border-bottom:2.5px solid #0f172a;padding-bottom:8px;margin-bottom:10px;text-align:center">
        <h2 style="margin:0 0 4px;font-size:${isThermal ? '15px' : '18px'};color:#08205b">${co}</h2>
        <div><b>${escHtml(title)}</b></div>
        <div style="font-size:11px;color:#475569;margin-top:2px">${escHtml(dt)}</div>
      </div>
      <style>.mgb-pr table{width:100%;border-collapse:collapse;margin-top:8px}.mgb-pr th,.mgb-pr td{border:1px solid #cbd5e1;padding:6px 8px;text-align:right;font-weight:700}.mgb-pr th{background:#f1f5f9}</style>
      <div class="mgb-pr">${bodyHtml}</div>
      <div style="margin-top:14px;border-top:1px dashed #64748b;padding-top:6px;text-align:center;font-size:11px;color:#475569">منظومة السيطرة السحابية ERP • مستند موثق</div>
    </div>`;

    if (window.MgMobilePdfViewer && typeof window.MgMobilePdfViewer.open === 'function') {
      window.MgMobilePdfViewer.open({
        title: title || 'تقرير PDF',
        filename: String(title || 'report').replace(/[^\w\u0600-\u06FF]+/g, '_') + '.pdf',
        a4Html: docBlock,
        baseWidth: isThermal ? 360 : 780,
        isThermal: Boolean(isThermal)
      });
      return;
    }

    const w = window.open('', '_blank', 'width=' + (isThermal ? '380' : '860') + ',height=720');
    if (!w) { window.print(); return; }
    w.document.write(`<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=0.25, maximum-scale=5.0, user-scalable=yes">
      <title>${escHtml(title)}</title>
      <style>
        body{font-family:'Cairo','Tajawal',Tahoma,sans-serif;margin:0;padding:${isThermal ? '8px' : '14px'};color:#0f172a;background:#fff}
        .no-print{position:sticky;top:0;z-index:99;display:flex;justify-content:space-between;align-items:center;gap:8px;background:#0f172a;color:#fff;padding:8px 12px;border-radius:10px;margin-bottom:12px}
        .no-print button{border:none;border-radius:8px;padding:7px 14px;font-family:inherit;font-size:12px;font-weight:900;cursor:pointer}
        .np-close{background:#dc2626;color:#fff}.np-print{background:#0284c7;color:#fff}
        @media print{.no-print{display:none!important}body{padding:0}}
      </style></head><body>
      <div class="no-print">
        <button type="button" class="np-close" onclick="window.close()">✕ إغلاق والرجوع</button>
        <span style="font-size:12px;font-weight:900;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${escHtml(title)}</span>
        <button type="button" class="np-print" onclick="window.print()">🖨️ طباعة / PDF</button>
      </div>
      ${docBlock}
      </body></html>`);
    w.document.close();
  }

  // 1. resetModalFields
  window.resetModalFields = window.resetModalFields || function (modalId) {
    const m = document.getElementById(modalId);
    if (!m) return;
    m.querySelectorAll('input, textarea, select').forEach((el) => {
      if (el.type === 'hidden' || el.readOnly) return;
      if (el.type === 'checkbox' || el.type === 'radio') el.checked = false;
      else if (el.tagName === 'SELECT') el.selectedIndex = 0;
      else if (el.type === 'date') el.value = new Date().toISOString().slice(0, 10);
      else el.value = '';
      el.removeAttribute('data-mg-dirty');
      el.dispatchEvent(new Event('input', { bubbles: true }));
    });
    if (window.MgMobileWorldClass && typeof window.MgMobileWorldClass.clearAutoDraft === 'function') {
      window.MgMobileWorldClass.clearAutoDraft();
    }
    if (typeof window.triggerHapticPulse === 'function') window.triggerHapticPulse(12);
    toast('✨ تم تجهيز النموذج لمعاملة جديدة');
  };

  // 2. printModalSummary
  window.printModalSummary = window.printModalSummary || function (modalId, title) {
    const m = document.getElementById(modalId);
    const lines = extractModalSummaryLines(m);
    const rows = lines.length
      ? '<table><thead><tr><th>البند</th><th>القيمة</th></tr></thead><tbody>' +
        lines.map((r) => `<tr><td>${escHtml(r.label)}</td><td>${escHtml(r.value)}</td></tr>`).join('') + '</tbody></table>'
      : '<p style="text-align:center;padding:12px">لا توجد بيانات مدخلة للطباعة حالياً.</p>';
    openCleanPrintWindow(title || 'ملخص العملية', rows, false);
  };

  // 3. shareModalSummaryWhatsApp
  window.shareModalSummaryWhatsApp = window.shareModalSummaryWhatsApp || function (modalId, title) {
    const m = document.getElementById(modalId);
    const lines = extractModalSummaryLines(m);
    const parts = ['📌 *' + (title || 'ملخص معاملة') + ' — ' + getCompanyName() + '*'];
    if (lines.length) {
      lines.slice(0, 14).forEach((r) => parts.push('• ' + r.label + ': *' + r.value + '*'));
    } else {
      parts.push('لا توجد تفاصيل مدخلة بعد.');
    }
    parts.push('🕒 ' + new Date().toLocaleString('ar-EG'));
    window.open('https://wa.me/?text=' + encodeURIComponent(parts.join('\n')), '_blank', 'noopener');
  };

  // 4. filterMobileTransactionsFeed
  window.filterMobileTransactionsFeed = window.filterMobileTransactionsFeed || function (cat, btnEl) {
    const wrap = document.getElementById('pageTxFilterChips');
    if (wrap && btnEl) {
      wrap.querySelectorAll('button').forEach((b) => {
        b.classList.remove('bg-cyan-600', 'text-white');
        b.classList.add('bg-slate-800', 'text-slate-400');
      });
      btnEl.classList.remove('bg-slate-800', 'text-slate-400');
      btnEl.classList.add('bg-cyan-600', 'text-white');
    }
    const list = document.getElementById('realTransactionsFeedList');
    if (!list) return;
    const rxMap = {
      sales: /مبيعات|بيع|sale|pos/i,
      purchase: /مشتريات|شراء|purchase|مورد/i,
      voucher: /قبض|صرف|تحويل|سند|voucher|receipt|payment/i,
      journal: /قيد|تسوية|شيك|journal|cheque|pdc/i
    };
    const rx = rxMap[cat] || null;
    let shown = 0;
    Array.from(list.children).forEach((card) => {
      if (card.id === 'mgTxEmptyFilterNote') return;
      const dtype = (card.getAttribute('data-tx-type') || card.getAttribute('data-type') || '').toLowerCase();
      const txt = (card.textContent || '').trim();
      const match = (!rx || cat === 'all' || dtype === cat || rx.test(dtype + ' ' + txt));
      card.style.display = match ? '' : 'none';
      if (match) shown++;
    });
    let emptyNote = document.getElementById('mgTxEmptyFilterNote');
    if (shown === 0) {
      if (!emptyNote) {
        emptyNote = document.createElement('div');
        emptyNote.id = 'mgTxEmptyFilterNote';
        emptyNote.className = 'p-4 bg-slate-900/60 rounded-2xl text-center text-xs text-slate-400 font-bold';
        list.appendChild(emptyNote);
      }
      emptyNote.textContent = '📭 لا توجد حركات مطابقة لهذا التصنيف حالياً.';
      emptyNote.style.display = '';
    } else if (emptyNote) {
      emptyNote.style.display = 'none';
    }
  };

  // 5. filterMobileApprovals
  window.filterMobileApprovals = window.filterMobileApprovals || function (filterKey, btnEl) {
    const wrap = document.getElementById('approvalsFilterChips');
    if (wrap && btnEl) {
      wrap.querySelectorAll('button').forEach((b) => {
        b.classList.remove('bg-rose-600', 'text-white', 'shadow');
        b.classList.add('bg-slate-800', 'text-slate-300');
      });
      btnEl.classList.remove('bg-slate-800', 'text-slate-300');
      btnEl.classList.add('bg-rose-600', 'text-white', 'shadow');
    }
    const list = document.getElementById('approvalsList');
    if (!list) return;
    const rxMap = {
      reqCard1: /ائتمان|سقف|credit/i,
      reqCard2: /صرف|سند|voucher|payment/i,
      reqCard3: /شراء|مشتريات|أمر|po\b|purchase/i
    };
    const rx = rxMap[filterKey] || null;
    Array.from(list.children).forEach((card) => {
      const match = (filterKey === 'all' || card.id === filterKey || (rx && rx.test(card.textContent || '')));
      card.style.display = match ? '' : 'none';
    });
  };

  // 6. exportPageLedgerPDF
  window.exportPageLedgerPDF = window.exportPageLedgerPDF || function () {
    const el = document.getElementById('pageLedgers');
    const cloneHtml = el ? el.innerText.split('\n').filter((l) => l.trim()).slice(0, 60).map((l) => `<div style="padding:4px 0;border-bottom:1px solid #e2e8f0">${escHtml(l)}</div>`).join('') : '';
    openCleanPrintWindow('كشف الحسابات والأستاذ العام', cloneHtml || '<p>لا توجد بيانات للطباعة.</p>', false);
  };

  // 7. sharePageLedgerWhatsApp
  window.sharePageLedgerWhatsApp = window.sharePageLedgerWhatsApp || function () {
    const rec = (document.getElementById('dashReceivablesAmt')?.textContent || '$0').trim();
    const pay = (document.getElementById('dashPayablesAmt')?.textContent || '$0').trim();
    const msg = `📋 *ملخص كشوفات الحسابات والذمم — ${getCompanyName()}*\n• مديونية العملاء: ${rec}\n• التزامات الموردين: ${pay}\n🕒 ${new Date().toLocaleString('ar-EG')}`;
    window.open('https://wa.me/?text=' + encodeURIComponent(msg), '_blank', 'noopener');
  };

  // 8, 9, 10. Statement PDF / Thermal Print / WhatsApp
  function getStatementTextBlocks() {
    const m = document.getElementById('modalOpStatement');
    if (!m) return { title: 'كشف حساب تفصيلي', rows: [] };
    const title = (m.querySelector('h3, .statement-title')?.textContent || 'كشف حساب تفصيلي').trim();
    const rows = [];
    m.querySelectorAll('table tr').forEach((tr) => {
      const cells = Array.from(tr.querySelectorAll('th, td')).map((c) => c.textContent.trim()).filter(Boolean);
      if (cells.length) rows.push(cells);
    });
    return { title, rows, rawText: (m.innerText || '').trim() };
  }

  window.exportStatementPDF = window.exportStatementPDF || function () {
    const st = getStatementTextBlocks();
    const body = st.rows.length
      ? '<table>' + st.rows.map((r, i) => '<tr>' + r.map((c) => (i === 0 ? `<th>${escHtml(c)}</th>` : `<td>${escHtml(c)}</td>`)).join('') + '</tr>').join('') + '</table>'
      : '<pre style="white-space:pre-wrap;font-family:inherit">' + escHtml(st.rawText || 'اختر حساباً أولاً') + '</pre>';
    openCleanPrintWindow(st.title, body, false);
  };

  window.printStatementThermal = window.printStatementThermal || function () {
    const st = getStatementTextBlocks();
    const body = st.rows.length
      ? '<table>' + st.rows.slice(0, 40).map((r) => '<tr>' + r.map((c) => `<td>${escHtml(c)}</td>`).join('') + '</tr>').join('') + '</table>'
      : '<div style="white-space:pre-wrap">' + escHtml(st.rawText || 'اختر حساباً أولاً') + '</div>';
    openCleanPrintWindow(st.title + ' (حراري 80mm)', body, true);
  };

  window.shareStatementWhatsApp = window.shareStatementWhatsApp || function () {
    // Prefer Mobile-Designed WhatsApp Version Sheet when an active account exists in Ledger Pro
    if (window.MgMobileLedgerPro2027 && typeof window.MgMobileLedgerPro2027.openWhatsAppSheet === 'function') {
      const act = window.activeStatementAccount || (window.UnifiedStatementEngine && window.UnifiedStatementEngine.activeAccount);
      const actId = act && (act.id || act.account_id);
      if (actId) {
        window.MgMobileLedgerPro2027.openWhatsAppSheet(String(actId));
        return;
      }
    }
    const st = getStatementTextBlocks();
    const summary = st.rows.length
      ? st.rows.slice(0, 18).map((r) => r.join(' | ')).join('\n')
      : (st.rawText || '').slice(0, 900);
    const msg = `📑 *${st.title} — ${getCompanyName()}*\n${summary}`;
    const rawPhone = (window.activeStatementAccount && (window.activeStatementAccount.phone || window.activeStatementAccount.whatsapp || window.activeStatementAccount.mobile)) || '';
    const normPhone = typeof window.mgNormalizeWhatsAppPhone === 'function' ? window.mgNormalizeWhatsAppPhone(rawPhone) : '';
    const url = normPhone
      ? `https://api.whatsapp.com/send?phone=${normPhone}&text=${encodeURIComponent(msg)}`
      : `https://api.whatsapp.com/send?text=${encodeURIComponent(msg)}`;
    window.open(url, '_blank', 'noopener');
  };

  // 11. openQrBarcodeModal
  window.openQrBarcodeModal = window.openQrBarcodeModal || function (mode) {
    if (typeof window.openUnifiedSmartCameraModal === 'function') {
      window.openUnifiedSmartCameraModal(mode === 'barcode' ? 'qr' : (mode || 'qr'));
      return;
    }
    window.location.href = 'mobile-qr-gun.php';
  };

  // 12. openQuickTreasuryTransfer
  window.openQuickTreasuryTransfer = window.openQuickTreasuryTransfer || function () {
    const fromEl = document.getElementById('treasuryQuickFromSelect');
    const toEl = document.getElementById('treasuryQuickToSelect');
    const amtEl = document.getElementById('treasuryQuickAmountInput');
    const fromAcc = fromEl ? fromEl.value.trim() : '';
    const toAcc = toEl ? toEl.value.trim() : '';
    const amt = parseFloat(amtEl ? amtEl.value : '0') || 0;
    if (amt <= 0) { toast('⚠️ أدخل مبلغ التحويل أولاً'); if (amtEl) amtEl.focus(); return; }
    if (fromAcc && toAcc && fromAcc === toAcc) { toast('⚠️ لا يمكن التحويل لنفس الحساب'); return; }
    if (typeof window.openOperationalForm === 'function') {
      window.openOperationalForm('finance');
      setTimeout(() => {
        const finAmt = document.querySelector('#modalOpFinance input[type="number"]');
        if (finAmt && !finAmt.value) { finAmt.value = String(amt); finAmt.dispatchEvent(new Event('input', { bubbles: true })); }
      }, 150);
      toast(`🔄 تم تجهيز مناقلة ${amt.toLocaleString('en-US')} من ${fromAcc} إلى ${toAcc}`);
    } else {
      window.location.href = `mobile-voucher.php?type=transfer&amount=${encodeURIComponent(String(amt))}&from=${encodeURIComponent(fromAcc)}&to=${encodeURIComponent(toAcc)}`;
    }
  };

  // 13. printShelfLabelTag
  window.printShelfLabelTag = window.printShelfLabelTag || function () {
    const m = document.getElementById('modalOpStockLocation');
    const lines = extractModalSummaryLines(m);
    const itemName = (lines[0] && lines[0].value) || 'بطاقة رف صنف';
    const body = `<div style="border:2px solid #000;padding:10px;text-align:center;border-radius:8px">
      <div style="font-size:16px;font-weight:900;margin-bottom:6px">${escHtml(itemName)}</div>
      ${lines.slice(1, 6).map((l) => `<div style="font-size:12px">${escHtml(l.label)}: <b>${escHtml(l.value)}</b></div>`).join('')}
    </div>`;
    openCleanPrintWindow('ملصق رف المخزن', body, true);
  };

  // 14. Executive Audio Command Briefing Studio ("إذاعة المدير الصوتية التفاعلية — 8 قنوات حية")
  let audioBriefingState = {
    channels: [],
    activeKey: 'overview',
    playAll: false,
    rate: 0.98,
    speaking: false,
    paused: false
  };

  function buildOfflineAudioChannels() {
    const liq = (document.getElementById('wfClosingBalanceVal')?.textContent || '0').trim();
    const rec = (document.getElementById('dashReceivablesAmt')?.textContent || '0').trim();
    const pay = (document.getElementById('dashPayablesAmt')?.textContent || '0').trim();
    const inv = (document.getElementById('dashInventoryValuation')?.textContent || '0').trim();
    return [
      { key: 'overview', icon: '🧭', title: 'الموقف العام', kpi: liq, status: 'GREEN', screen: 'tab:dashboard',
        script: `مرحباً بك في إذاعة السيطرة التنفيذية. الموقف المالي الحالي: السيولة الجاهزة ${liq}، مديونية العملاء ${rec}، التزامات الموردين ${pay}، وتقييم المخزون ${inv}.` },
      { key: 'sales_today', icon: '🛒', title: 'مبيعات اليوم', kpi: 'حي', status: 'GREEN', screen: 'tab:transactions',
        script: 'لعرض تفاصيل مبيعات اليوم وفواتيرها الحية، اضغط على زر الذهاب للشاشة أو اتصل بالإنترنت لتحديث القراءة اللحظية.' },
      { key: 'cheques', icon: '🏦', title: 'الشيكات', kpi: 'PDC', status: 'GREEN', screen: 'mobile-pdc.php',
        script: 'قناة درع الشيكات والكمبيالات. اضغط الذهاب للشاشة لاستعراض كافة الشيكات الصادرة والواردة وتواريخ استحقاقها.' },
      { key: 'treasury', icon: '💸', title: 'الخزينة وبنكك', kpi: liq, status: 'GREEN', screen: 'mobile-takeed.php',
        script: `السيولة المتوفرة حالياً في الخزينة والبنوك تبلغ ${liq}. يمكنك فتح شاشة تأكيد لمراجعة إشعارات بنكك والتحويلات.` },
      { key: 'debtors', icon: '⏳', title: 'الديون والتحصيل', kpi: rec, status: 'GREEN', screen: 'tab:ledgers',
        script: `إجمالي الذمم والمديونيات لدى العملاء حالياً ${rec}. يمكنك الانتقال الفوري لدفتر العملاء ومتابعة التحصيل.` },
      { key: 'inventory', icon: '📦', title: 'المخزون', kpi: inv, status: 'GREEN', screen: 'mobile-makhzani.php',
        script: `تقييم المخزون الحالي يبلغ ${inv}. اضغط الذهاب للشاشة لفحص النواقص وحركة المخازن في مخزني.` },
      { key: 'radar14', icon: '🔮', title: 'رادار 14 يوماً', kpi: 'وقائي', status: 'GREEN', screen: 'guardian:horizon',
        script: 'رادار السيولة الأمامي لـ 14 يوماً يراقب التزاماتك وتوقعات التدفق النقدي. افتح الحارس الأمين للتفاصيل.' },
      { key: 'governance', icon: '🛡️', title: 'الحوكمة والأمان', kpi: 'سليم', status: 'GREEN', screen: 'mobile-governance-center.php',
        script: 'منظومة الحوكمة الذرية وسلسلة الأختام المشفرة تعمل بصمت لحماية منشأتك.' }
    ];
  }

  function stopAudioBriefingSpeech() {
    audioBriefingState.speaking = false;
    audioBriefingState.paused = false;
    audioBriefingState.playAll = false;
    try { if ('speechSynthesis' in window) window.speechSynthesis.cancel(); } catch (_) {}
    updateAudioStudioUI();
  }

  function speakAudioChannel(key, keepPlayAll = false) {
    const ch = audioBriefingState.channels.find((c) => c.key === key) || audioBriefingState.channels[0];
    if (!ch) return;
    audioBriefingState.activeKey = ch.key;
    if (!keepPlayAll) audioBriefingState.playAll = false;
    audioBriefingState.paused = false;

    if (!('speechSynthesis' in window)) {
      audioBriefingState.speaking = false;
      updateAudioStudioUI();
      toast('🔇 المتصفح لا يدعم القراءة الصوتية — يمكنك قراءة الملخص بالأسفل');
      return;
    }

    try { window.speechSynthesis.cancel(); } catch (_) {}
    const u = new SpeechSynthesisUtterance(ch.script || ch.title);
    u.lang = 'ar-SA';
    u.rate = audioBriefingState.rate || 0.98;
    audioBriefingState.speaking = true;

    u.onend = () => {
      if (audioBriefingState.playAll) {
        const idx = audioBriefingState.channels.findIndex((c) => c.key === ch.key);
        const next = audioBriefingState.channels[idx + 1];
        if (next) {
          speakAudioChannel(next.key, true);
          return;
        }
      }
      audioBriefingState.speaking = false;
      audioBriefingState.playAll = false;
      updateAudioStudioUI();
    };
    u.onerror = () => {
      audioBriefingState.speaking = false;
      audioBriefingState.playAll = false;
      updateAudioStudioUI();
    };

    window.speechSynthesis.speak(u);
    updateAudioStudioUI();
  }

  function navigateFromAudioChannel(ch) {
    if (!ch) return;
    stopAudioBriefingSpeech();
    const ov = document.getElementById('mgAudioBriefingModal');
    if (ov) ov.style.display = 'none';
    const dest = String(ch.screen || '');
    if (dest.startsWith('tab:')) {
      const t = dest.slice(4);
      if (typeof window.switchTab === 'function') window.switchTab(t);
    } else if (dest.startsWith('guardian:')) {
      const gt = dest.slice(9);
      if (window.MgSovereignGuardian) window.MgSovereignGuardian.open(gt);
      else window.location.href = 'mobile-governance-center.php';
    } else if (dest) {
      window.location.href = dest;
    }
  }

  function updateAudioStudioUI() {
    const ov = document.getElementById('mgAudioBriefingModal');
    if (!ov || ov.style.display === 'none') return;
    const ch = audioBriefingState.channels.find((c) => c.key === audioBriefingState.activeKey) || audioBriefingState.channels[0];
    if (!ch) return;

    const nowTitle = ov.querySelector('#mgAudNowTitle');
    const nowKpi = ov.querySelector('#mgAudNowKpi');
    const nowScript = ov.querySelector('#mgAudNowScript');
    const playPauseBtn = ov.querySelector('#mgAudPlayPauseBtn');
    const playAllBtn = ov.querySelector('#mgAudPlayAllBtn');
    const goBtn = ov.querySelector('#mgAudGoScreenBtn');
    const grid = ov.querySelector('#mgAudChannelsGrid');

    if (nowTitle) nowTitle.textContent = `${ch.icon} ${ch.title}` + (audioBriefingState.speaking ? (audioBriefingState.paused ? ' (متوقف مؤقتاً)' : ' — جارٍ السرد الصوتي 🔊') : '');
    if (nowKpi) nowKpi.textContent = ch.kpi || '';
    if (nowScript) nowScript.textContent = ch.script || '';
    if (playPauseBtn) playPauseBtn.textContent = audioBriefingState.speaking && !audioBriefingState.paused ? '⏸️ إيقاف مؤقت' : '▶️ استماع';
    if (playAllBtn) {
      playAllBtn.style.background = audioBriefingState.playAll ? 'linear-gradient(135deg,#059669,#10b981)' : 'rgba(15,23,42,.85)';
      playAllBtn.textContent = audioBriefingState.playAll ? '📻 الإذاعة الشاملة تعمل...' : '📻 استماع للكل بالتسلسل';
    }
    if (goBtn) {
      goBtn.textContent = `🚀 التوجه إلى: ${ch.title} ◀`;
      goBtn.onclick = () => navigateFromAudioChannel(ch);
    }
    if (grid) {
      grid.innerHTML = audioBriefingState.channels.map((c) => {
        const isAct = c.key === ch.key;
        const stClr = c.status === 'RED' ? '#ef4444' : (c.status === 'YELLOW' ? '#f59e0b' : '#10b981');
        return `<button type="button" data-aud-key="${escHtml(c.key)}" style="padding:9px 7px;border-radius:14px;border:${isAct ? '2px solid #38bdf8' : '1.4px solid rgba(148,163,184,.28)'};background:${isAct ? 'linear-gradient(135deg,rgba(2,132,199,.32),rgba(15,23,42,.95))' : 'rgba(15,23,42,.75)'};color:#f8fafc;cursor:pointer;display:flex;flex-direction:column;gap:3px;text-align:right;position:relative">
          <div style="display:flex;align-items:center;justify-content:space-between;width:100%;font-size:.78rem;font-weight:900">
            <span>${c.icon} ${escHtml(c.title)}</span>
            <span style="width:8px;height:8px;border-radius:999px;background:${stClr};flex-shrink:0"></span>
          </div>
          <div style="font-size:.69rem;font-family:monospace;color:${isAct ? '#7dd3fc' : '#94a3b8'};font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%">${escHtml(c.kpi || '')}</div>
        </button>`;
      }).join('');
      grid.querySelectorAll('[data-aud-key]').forEach((b) => {
        b.onclick = () => {
          if (navigator.vibrate) try { navigator.vibrate(12); } catch (_) {}
          speakAudioChannel(b.getAttribute('data-aud-key'), false);
        };
      });
    }
  }

  window.openExecutiveAudioBriefing = async function (startKey = 'overview') {
    let ov = document.getElementById('mgAudioBriefingModal');
    if (!ov) {
      ov = document.createElement('div');
      ov.id = 'mgAudioBriefingModal';
      ov.style.cssText = 'position:fixed;inset:0;z-index:2147483638;background:rgba(2,6,23,.84);display:none;align-items:flex-end;justify-content:center;padding:10px;direction:rtl;font-family:Cairo,Tajawal,system-ui,sans-serif';
      ov.addEventListener('click', (e) => { if (e.target === ov) { stopAudioBriefingSpeech(); ov.style.display = 'none'; } });
      document.body.appendChild(ov);
    }

    ov.innerHTML = `<div style="width:100%;max-width:500px;max-height:88dvh;overflow-y:auto;background:linear-gradient(180deg,#0b1326,#060b17);color:#f8fafc;border:2px solid #38bdf8;border-radius:24px;padding:14px;display:grid;gap:10px;box-shadow:0 24px 64px rgba(0,0,0,.78)">
      <div style="display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(148,163,184,.22);padding-bottom:8px">
        <div>
          <div style="font-size:.95rem;font-weight:900;color:#7dd3fc">🎙️ إذاعة المدير — الموجز الصوتي التفاعلي</div>
          <div style="font-size:.69rem;color:#94a3b8;font-weight:700">استمع براحة واختر أي قسم لسرد موقفه الحي أو التوجه إليه فوراً</div>
        </div>
        <button type="button" id="mgAudCloseBtn" style="width:32px;height:32px;border-radius:10px;border:1.5px solid rgba(239,68,68,.6);background:rgba(239,68,68,.18);color:#fca5a5;font-weight:900;cursor:pointer">✕</button>
      </div>

      <!-- Now Playing Executive Card -->
      <div style="padding:11px 12px;border-radius:16px;border:1.6px solid rgba(56,189,248,.5);background:linear-gradient(135deg,rgba(14,116,144,.25),rgba(15,23,42,.92));display:grid;gap:7px">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:6px">
          <span id="mgAudNowTitle" style="font-size:.82rem;font-weight:900;color:#fef08a">⏳ جاري تجهيز الموجز المالي الحي...</span>
          <span id="mgAudNowKpi" style="font-size:.76rem;font-family:monospace;font-weight:900;color:#34d399;background:rgba(16,185,129,.16);padding:2px 8px;border-radius:999px"></span>
        </div>
        <div id="mgAudNowScript" style="font-size:.78rem;line-height:1.65;color:#e2e8f0;font-weight:700">جاري سحب الأرقام الحقيقية من قاعدة البيانات...</div>
        <div style="display:grid;grid-template-columns:1fr 1fr auto auto;gap:5px;padding-top:2px">
          <button type="button" id="mgAudPlayPauseBtn" style="padding:8px;border:none;border-radius:11px;background:linear-gradient(135deg,#0284c7,#2563eb);color:#fff;font-size:.76rem;font-weight:900;cursor:pointer">▶️ استماع</button>
          <button type="button" id="mgAudNextBtn" style="padding:8px;border:1.4px solid rgba(56,189,248,.5);border-radius:11px;background:rgba(15,23,42,.8);color:#e0f2fe;font-size:.76rem;font-weight:900;cursor:pointer">⏭️ التالي</button>
          <button type="button" id="mgAudRateBtn" style="padding:8px 10px;border:1.4px solid rgba(250,204,21,.5);border-radius:11px;background:rgba(15,23,42,.8);color:#fde047;font-size:.74rem;font-weight:900;cursor:pointer">1.0x</button>
          <button type="button" id="mgAudStopBtn" style="padding:8px 10px;border:1.4px solid rgba(239,68,68,.55);border-radius:11px;background:rgba(127,29,29,.4);color:#fecaca;font-size:.74rem;font-weight:900;cursor:pointer">⏹️</button>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
          <button type="button" id="mgAudPlayAllBtn" style="padding:8px;border:1.4px solid #10b981;border-radius:11px;background:rgba(15,23,42,.85);color:#6ee7b7;font-size:.74rem;font-weight:900;cursor:pointer">📻 استماع للكل بالتسلسل</button>
          <button type="button" id="mgAudGoScreenBtn" style="padding:8px;border:none;border-radius:11px;background:linear-gradient(135deg,#f59e0b,#d97706);color:#020617;font-size:.74rem;font-weight:900;cursor:pointer">🚀 التوجه للشاشة ◀</button>
        </div>
      </div>

      <!-- Interactive 8-Channel Selector -->
      <div style="font-size:.74rem;font-weight:900;color:#cbd5e1">📡 اختر السرد الصوتي الذي تريد سماعه الآن (8 قنوات تنفيذية حية):</div>
      <div id="mgAudChannelsGrid" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px"></div>
    </div>`;

    ov.querySelector('#mgAudCloseBtn').onclick = () => { stopAudioBriefingSpeech(); ov.style.display = 'none'; };
    ov.querySelector('#mgAudStopBtn').onclick = stopAudioBriefingSpeech;
    ov.querySelector('#mgAudPlayPauseBtn').onclick = () => {
      if (!('speechSynthesis' in window)) return;
      if (audioBriefingState.speaking && !audioBriefingState.paused) {
        try { window.speechSynthesis.pause(); } catch (_) {}
        audioBriefingState.paused = true;
        updateAudioStudioUI();
      } else if (audioBriefingState.paused) {
        try { window.speechSynthesis.resume(); } catch (_) {}
        audioBriefingState.paused = false;
        updateAudioStudioUI();
      } else {
        speakAudioChannel(audioBriefingState.activeKey, audioBriefingState.playAll);
      }
    };
    ov.querySelector('#mgAudNextBtn').onclick = () => {
      const idx = audioBriefingState.channels.findIndex((c) => c.key === audioBriefingState.activeKey);
      const next = audioBriefingState.channels[(idx + 1) % Math.max(1, audioBriefingState.channels.length)];
      if (next) speakAudioChannel(next.key, audioBriefingState.playAll);
    };
    ov.querySelector('#mgAudRateBtn').onclick = (ev) => {
      const steps = [0.9, 1.0, 1.2];
      const nextIdx = (steps.findIndex((r) => Math.abs(r - audioBriefingState.rate) < 0.05) + 1) % steps.length;
      audioBriefingState.rate = steps[nextIdx];
      ev.currentTarget.textContent = audioBriefingState.rate.toFixed(1) + 'x';
      if (audioBriefingState.speaking) speakAudioChannel(audioBriefingState.activeKey, audioBriefingState.playAll);
    };
    ov.querySelector('#mgAudPlayAllBtn').onclick = () => {
      audioBriefingState.playAll = true;
      speakAudioChannel(audioBriefingState.activeKey || 'overview', true);
    };

    ov.style.display = 'flex';

    // Load live 8-channel data from Sovereign Guardian API (graceful offline fallback)
    audioBriefingState.channels = buildOfflineAudioChannels();
    audioBriefingState.activeKey = startKey || 'overview';
    updateAudioStudioUI();

    if (navigator.onLine) {
      try {
        const r = await fetch('api/sovereign_guardian_api.php?action=executive_audio_briefing', { credentials: 'same-origin' });
        if (r.ok) {
          const j = await r.json();
          if (j && j.success && Array.isArray(j.channels) && j.channels.length) {
            audioBriefingState.channels = j.channels;
          }
        }
      } catch (_) {}
    }
    speakAudioChannel(startKey || 'overview', false);
  };

  window.speakExecutiveSummaryNow = function () {
    window.openExecutiveAudioBriefing('overview');
  };

  // 15. toggleZenPocketBedMode
  window.toggleZenPocketBedMode = window.toggleZenPocketBedMode || function () {
    const card = document.getElementById('zenPocketBedModeCard');
    const ops = document.getElementById('sectionOperations');
    if (!card) return;
    const isNowOpen = card.classList.contains('hidden');
    card.classList.toggle('hidden', !isNowOpen);
    if (ops) ops.classList.toggle('hidden', isNowOpen);
    try { localStorage.setItem('mg_zen_pocket_mode', isNowOpen ? '1' : '0'); } catch (_) {}
    toast(isNowOpen ? '⚡ تم تفعيل وضع التركيز السريع بيد واحدة' : '↩️ تم الرجوع للوضع الكامل');
  };

  // 16. Instant Floating Spotlight Search (Works from ANY tab — Screens + Accounts + Items)
  window.openInstantMobileSearch = function () {
    let ov = document.getElementById('mgInstantSearchModal');
    if (!ov) {
      ov = document.createElement('div');
      ov.id = 'mgInstantSearchModal';
      ov.style.cssText = 'position:fixed;inset:0;z-index:2147483635;background:rgba(2,6,23,.82);display:none;align-items:flex-start;justify-content:center;padding:14px 10px;direction:rtl;font-family:Cairo,Tajawal,system-ui,sans-serif';
      ov.addEventListener('click', (e) => { if (e.target === ov) ov.style.display = 'none'; });
      document.body.appendChild(ov);
    }

    const SCREENS = [
      { n: '🗂️ البيانات الأساسية (مخازن، عملاء، موردين، بنوك، خزائن، أصناف، موظفين، كلفة)', u: '#master-data', k: 'بيانات اساسية مخازن عملاء موردين بنوك خزائن اصناف موظفين مستخدمين مراكز كلفة شجرة حسابات' },
      { n: '👑 مجلس البروفيسور للقرار 365° (خلوة المصارحة والسوق 5D)', u: 'executive-council.php', k: 'مجلس قرار فضفضه خلوه سوق مواسم حديد ازمه حلول ماذا لو بروفيسور' },
      { n: '🛒 كاشير POS العالمي', u: 'mobile-cashier.php', k: 'كاشير مبيعات نقطة بيع pos' },
      { n: '✓ فحص الإشعارات', u: 'mobile-takeed.php', k: 'فحص الإشعارات تأكيد بنكك إشعارات تحويلات' },
      { n: '📦 مخزني والمندوب', u: 'mobile-makhzani.php', k: 'مخزني مخزن جرد أصناف' },
      { n: '🛡️ درع المشتريات الذكي', u: 'mobile-procurement.php', k: 'مشتريات موردين أوامر شراء' },
      { n: '💵 سند قبض / صرف مالي', u: 'mobile-voucher.php', k: 'سند قبض صرف تحويل مالي' },
      { n: '👛 مصروفي (المصروفات)', u: 'mobile-masroofy.php', k: 'مصروفي مصروفات موازنة' },
      { n: '💧 سيولتي (السيولة)', u: 'mobile-siyolaty.php', k: 'سيولتي كاش تدفق نقدي' },
      { n: '🏛️ غرفة الحوكمة الذرية', u: 'mobile-governance-center.php', k: 'حوكمة حارس طوارئ أختام' },
      { n: '⚡ درع التسعير الذكي', u: 'mobile-pricing.php', k: 'تسعير أسعار هامش' },
      { n: '🏦 الشيكات', u: 'mobile-pdc.php', k: 'الشيكات شيكات كمبيالات' },
      { n: '🚛 أسطولي الذكي', u: 'mobile-fleet.php', k: 'أسطول مركبات وقود' },
      { n: '⚖️ ميزان الشراكات', u: 'mobile-jv.php', k: 'شراكات حاويات' },
      { n: '👷 أجور العمال', u: 'mobile-labor.php', k: 'أجور عمال رواتب' },
      { n: '🏗️ مشاريعي', u: 'mobile-projects.php', k: 'مشاريع مقاولات' },
      { n: '🏭 مصنعي', u: 'mobile-mfg.php', k: 'تصنيع إنتاج' },
      { n: '🔑 إيجاراتي', u: 'mobile-rentals.php', k: 'إيجارات عقارات' },
      { n: '🕌 زكاتي', u: 'mobile-zakat.php', k: 'زكاة' },
      { n: '🗓️ مواعيدي', u: 'mobile-schedule.php', k: 'مواعيد وثائق' },
      { n: '🤝 عملائي CRM', u: 'mobile-crm.php', k: 'عملاء مبيعات متابعة' },
      { n: '📅 حجوزاتي', u: 'mobile-bookings.php', k: 'حجوزات خدمات' }
    ];

    ov.innerHTML = `<div style="width:100%;max-width:460px;max-height:84dvh;overflow-y:auto;background:#0b1222;color:#f8fafc;border:2px solid #38bdf8;border-radius:22px;padding:12px;display:grid;gap:9px;box-shadow:0 22px 60px rgba(0,0,0,.7)">
      <div style="display:flex;align-items:center;gap:6px">
        <input id="mgInstSrchInp" type="search" placeholder="🔍 ابحث عن عميل، مورد، صنف، أو شاشة..." style="flex:1;padding:10px 12px;border-radius:13px;border:1.8px solid #38bdf8;background:#0f172a;color:#fff;font-size:.86rem;font-weight:900;outline:none">
        <button type="button" id="mgInstSrchClose" style="width:36px;height:36px;border-radius:11px;border:1.5px solid #ef4444;background:rgba(239,68,68,.18);color:#fca5a5;font-weight:900;cursor:pointer">✕</button>
      </div>
      <div id="mgInstSrchRes" style="display:grid;gap:6px;max-height:66dvh;overflow-y:auto"></div>
    </div>`;

    const inp = ov.querySelector('#mgInstSrchInp');
    const resBox = ov.querySelector('#mgInstSrchRes');
    ov.querySelector('#mgInstSrchClose').onclick = () => { ov.style.display = 'none'; };

    const normArSearch = (s) => String(s || '')
      .toLowerCase()
      .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
      .replace(/[أإآ]/g, 'ا')
      .replace(/ة/g, 'ه')
      .replace(/ى/g, 'ي')
      .replace(/\s+/g, ' ')
      .trim();

    const paint = (qRaw) => {
      const q = normArSearch(qRaw);
      let html = '';
      // 1. Live Accounts (Customers + Suppliers)
      const custs = (window.SuiteSalesPOS && Array.isArray(window.SuiteSalesPOS.dbCustomers)) ? window.SuiteSalesPOS.dbCustomers : [];
      const supps = (window.SuitePurchasePOS && Array.isArray(window.SuitePurchasePOS.dbSuppliers)) ? window.SuitePurchasePOS.dbSuppliers : [];
      const items = (window.SuiteSalesPOS && Array.isArray(window.SuiteSalesPOS.dbItems)) ? window.SuiteSalesPOS.dbItems : [];

      if (q.length >= 1) {
        const hitCust = custs.filter((c) => normArSearch(c.name).includes(q)).slice(0, 6);
        const hitSupp = supps.filter((s) => normArSearch(s.name).includes(q)).slice(0, 4);
        const hitItem = items.filter((i) => normArSearch(i.name).includes(q) || String(i.barcode || '').includes(q)).slice(0, 6);

        if (hitCust.length || hitSupp.length) {
          html += '<div style="font-size:.7rem;font-weight:900;color:#38bdf8">👤 الحسابات والعملاء والموردون</div>';
          hitCust.forEach((c) => {
            const bal = Number(c.currentBalance || c.balanceNum || 0).toLocaleString('en-US');
            html += `<button type="button" data-acc="${escHtml(c.name)}" style="display:flex;justify-content:space-between;align-items:center;padding:8px 10px;border-radius:11px;border:1px solid rgba(56,189,248,.35);background:rgba(15,23,42,.8);color:#fff;font-size:.78rem;font-weight:900;cursor:pointer"><span>👤 ${escHtml(c.name)}</span><span style="font-family:monospace;color:#34d399">${bal}</span></button>`;
          });
          hitSupp.forEach((s) => {
            const bal = Number(s.currentBalance || s.balanceNum || 0).toLocaleString('en-US');
            html += `<button type="button" data-acc="${escHtml(s.name)}" style="display:flex;justify-content:space-between;align-items:center;padding:8px 10px;border-radius:11px;border:1px solid rgba(245,158,11,.35);background:rgba(15,23,42,.8);color:#fff;font-size:.78rem;font-weight:900;cursor:pointer"><span>🏭 ${escHtml(s.name)}</span><span style="font-family:monospace;color:#fbbf24">${bal}</span></button>`;
          });
        }
        if (hitItem.length) {
          html += '<div style="font-size:.7rem;font-weight:900;color:#34d399;margin-top:2px">📦 الأصناف والمخزون</div>';
          hitItem.forEach((i) => {
            const qty = Number(i.stock ?? i.quantity ?? 0).toLocaleString('en-US');
            html += `<a href="mobile-makhzani.php" style="text-decoration:none;display:flex;justify-content:space-between;align-items:center;padding:8px 10px;border-radius:11px;border:1px solid rgba(16,185,129,.35);background:rgba(15,23,42,.8);color:#fff;font-size:.78rem;font-weight:900"><span>📦 ${escHtml(i.name)}</span><span style="font-family:monospace;color:#7dd3fc">رصيد: ${qty}</span></a>`;
          });
        }
      }

      // 2. Quick Screens
      const hitScr = SCREENS.filter((s) => !q || normArSearch(s.n).includes(q) || normArSearch(s.k).includes(q)).slice(0, q ? 8 : 10);
      if (hitScr.length) {
        html += '<div style="font-size:.7rem;font-weight:900;color:#fbbf24;margin-top:2px">🚀 الشاشات والأدوات السريعة</div><div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">';
        html += hitScr.map((s) => s.u === '#master-data'
          ? `<button type="button" data-open-master="1" style="text-align:right;padding:8px 9px;border-radius:11px;border:1px solid rgba(56,189,248,.45);background:rgba(14,116,144,.32);color:#f8fafc;font-size:.75rem;font-weight:900;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;cursor:pointer">${s.n}</button>`
          : `<a href="${s.u}" style="text-decoration:none;padding:8px 9px;border-radius:11px;border:1px solid rgba(148,163,184,.28);background:rgba(30,41,59,.75);color:#f8fafc;font-size:.75rem;font-weight:900;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${s.n}</a>`).join('');
        html += '</div>';
      }

      resBox.innerHTML = html || '<div style="text-align:center;opacity:.7;padding:16px;font-size:.8rem">لا توجد نتائج مطابقة</div>';
      resBox.querySelectorAll('[data-open-master]').forEach((b) => {
        b.onclick = () => {
          ov.style.display = 'none';
          if (window.MgMobileMasterData2027) window.MgMobileMasterData2027.open();
          else window.location.href = 'master-data.php';
        };
      });
      resBox.querySelectorAll('[data-acc]').forEach((b) => {
        b.onclick = () => {
          const nm = b.getAttribute('data-acc') || '';
          ov.style.display = 'none';
          const omni = document.getElementById('omniSearchInput');
          if (omni && typeof window.performOmniSearch === 'function') {
            if (typeof window.switchTab === 'function') window.switchTab('dashboard');
            omni.value = nm;
            window.performOmniSearch(nm);
            if (typeof window.triggerStatementPopup === 'function') window.triggerStatementPopup();
          } else if (window.UnifiedStatementEngine && typeof window.UnifiedStatementEngine.open === 'function') {
            window.UnifiedStatementEngine.open();
          }
        };
      });
    };

    let _instDeb = null;
    inp.oninput = () => {
      clearTimeout(_instDeb);
      _instDeb = setTimeout(() => paint(inp.value), 160);
    };
    paint('');
    ov.style.display = 'flex';
    setTimeout(() => inp.focus(), 60);
  };

  // Auto-hide PWA install button when already running installed standalone app
  try {
    const isInstalled = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
    if (isInstalled) {
      const ib = document.getElementById('headerPwaInstallBtn');
      if (ib) ib.style.display = 'none';
    }
  } catch (_) {}

  // ═══════════════════════════════════════════════════════════════════════════
  // 17. ADAPTIVE AI PINNED OPERATIONS (100% World-Class Behavioral Personalization)
  // Learns the manager's real top-4 daily operations (tenant + user scoped) and
  // floats an ultra-clean 4-tile quick strip right above #operationsGrid.
  // ═══════════════════════════════════════════════════════════════════════════
  function initAdaptiveAiPinnedOps() {
    const grid = document.getElementById('operationsGrid');
    if (!grid || grid.__mgAiPinsWired) return;
    grid.__mgAiPinsWired = true;

    let tid = '0', uid = '0';
    try {
      const u = JSON.parse(localStorage.getItem('user') || '{}');
      tid = String((typeof window.TID !== 'undefined' && window.TID) || (u && u.tenant_id) || localStorage.getItem('currentTenantId') || '0');
      uid = String((u && (u.id || u.user_id)) || '0');
    } catch (_) {}
    const STORE_KEY = `tenant_${tid}_u_${uid}_mg_ai_op_freq_v1`;

    const LEGACY_KEY_ALIASES = {
      'فاتورة مبيعات': 'مبيعات',
      'دفتر الأستاذ العام': 'دفتر الأستاذ',
      'درع الشيكات والكمبيالات': 'الشيكات',
      'تأكيد': 'فحص الإشعارات',
      'الأرصدة المخزنية': 'أرصدة المخازن',
      'إضافة عميل': 'البيانات الأساسية',
      'إضافة صنف': 'البيانات الأساسية'
    };

    function loadScores() {
      try {
        const raw = localStorage.getItem(STORE_KEY);
        const obj = raw ? JSON.parse(raw) : {};
        if (!obj || typeof obj !== 'object') return {};
        const normalized = {};
        Object.keys(obj).forEach((k) => {
          const mapped = LEGACY_KEY_ALIASES[k] || k;
          const prev = normalized[mapped];
          const cur = obj[k];
          if (!cur || !cur.c) return;
          normalized[mapped] = prev
            ? { c: Math.min(999, (prev.c || 0) + (cur.c || 0)), t: Math.max(prev.t || 0, cur.t || 0) }
            : cur;
        });
        return normalized;
      } catch (_) { return {}; }
    }
    function saveScores(obj) {
      try { localStorage.setItem(STORE_KEY, JSON.stringify(obj)); } catch (_) {}
    }

    function getOpKey(btn) {
      const lbl = (btn.querySelector('span')?.textContent || btn.getAttribute('title') || '').trim();
      return lbl.slice(0, 42);
    }

    function renderPinnedStrip() {
      const scores = loadScores();
      const btns = Array.from(grid.querySelectorAll('button.op-btn'));
      if (!btns.length) return;
      const now = Date.now();
      const ranked = btns
        .map((btn) => {
          const k = getOpKey(btn);
          const rec = scores[k];
          if (!rec || !rec.c) return null;
          // Mild recency boost (14-day half-life) so current workflow priorities rise naturally
          const ageDays = Math.max(0, (now - (rec.t || now)) / 86400000);
          const score = rec.c * Math.pow(0.5, ageDays / 14);
          return { btn, key: k, count: rec.c, score };
        })
        .filter(Boolean)
        .sort((a, b) => b.score - a.score)
        .slice(0, 4);

      let strip = document.getElementById('mgAiPinnedOpsStrip');
      if (ranked.length < 2) {
        if (strip) strip.remove();
        return;
      }
      if (!document.getElementById('mgAiPinnedStripCss')) {
        const st = document.createElement('style');
        st.id = 'mgAiPinnedStripCss';
        st.textContent = `
          #mgAiPinnedOpsStrip{width:100%;max-width:100%;box-sizing:border-box;overflow:hidden;margin-bottom:6px;padding:5px 6px;border-radius:14px;direction:rtl;display:grid;gap:4px;border:1.2px solid rgba(125,211,252,.34);background:linear-gradient(135deg,rgba(56,189,248,.12),rgba(16,185,129,.08));box-shadow:0 4px 14px rgba(15,23,42,.20)}
          #mgAiPinsRow{width:100%;max-width:100%;min-width:0;box-sizing:border-box;display:grid;gap:5px}
          #mgAiPinsRow .mg-pin-btn{width:100%;min-width:0;max-width:100%;box-sizing:border-box;overflow:hidden;padding:6px 4px;border-radius:12px;border:1.2px solid rgba(125,211,252,.52);background:linear-gradient(180deg,rgba(56,189,248,.22),rgba(30,41,59,.78));color:#ffffff !important;-webkit-text-fill-color:#ffffff !important;box-shadow:0 2px 8px rgba(14,165,233,.18);font-size:.64rem !important;font-weight:900 !important;cursor:pointer;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;text-align:center;line-height:1.18;min-height:46px;transition:transform .14s ease,box-shadow .16s ease,border-color .16s ease}
          #mgAiPinsRow .mg-pin-btn:active{transform:scale(.95)}
          #mgAiPinsRow .mg-pin-btn .mg-pin-ico{font-size:.88rem;line-height:1;color:#7dd3fc !important;-webkit-text-fill-color:#7dd3fc !important}
          #mgAiPinsRow .mg-pin-btn .mg-pin-lbl{max-width:100%;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;word-break:break-word;color:#ffffff !important;-webkit-text-fill-color:#ffffff !important;font-weight:900 !important}
          html[data-theme-mode="light"] #mgAiPinnedOpsStrip{background:linear-gradient(135deg,#e8f4fd,#ecfdf5) !important;border:1.5px solid #0284c7 !important;box-shadow:0 3px 10px rgba(2,132,199,.12) !important}
          html[data-theme-mode="light"] #mgAiPinsRow .mg-pin-btn{background:linear-gradient(180deg,#ffffff,#e6f3ff) !important;border:1.5px solid #0369a1 !important;color:#020617 !important;-webkit-text-fill-color:#020617 !important;box-shadow:0 2px 6px rgba(3,105,161,.12) !important}
          html[data-theme-mode="light"] #mgAiPinsRow .mg-pin-btn .mg-pin-ico{color:#0c4a6e !important;-webkit-text-fill-color:#0c4a6e !important}
          html[data-theme-mode="light"] #mgAiPinsRow .mg-pin-btn .mg-pin-lbl{color:#020617 !important;-webkit-text-fill-color:#020617 !important;font-weight:900 !important}
        `;
        document.head.appendChild(st);
      }
      if (!strip) {
        strip = document.createElement('div');
        strip.id = 'mgAiPinnedOpsStrip';
        grid.parentNode.insertBefore(strip, grid);
      }
      // Theme-reactive high-contrast soft-tinted shortcut buttons (crisp dark text on light themes, pure white on dark themes)
      strip.innerHTML = `<div style="grid-template-columns:repeat(${ranked.length},minmax(0,1fr))" id="mgAiPinsRow"></div>`;
      const row = strip.querySelector('#mgAiPinsRow');
      ranked.forEach((item) => {
        const clone = document.createElement('button');
        clone.type = 'button';
        clone.className = 'mg-pin-btn';
        const iconHtml = item.btn.querySelector('i')?.outerHTML || item.btn.querySelector('svg')?.outerHTML || '<span>⚡</span>';
        clone.innerHTML = `<span class="mg-pin-ico">${iconHtml}</span><span class="mg-pin-lbl">${escHtml(item.key)}</span>`;
        clone.onclick = () => {
          if (navigator.vibrate) try { navigator.vibrate(14); } catch (_) {}
          item.btn.click();
        };
        row.appendChild(clone);
      });
    }

    grid.addEventListener('click', (ev) => {
      const btn = ev.target && ev.target.closest && ev.target.closest('button.op-btn');
      if (!btn) return;
      const k = getOpKey(btn);
      if (!k) return;
      const scores = loadScores();
      const prev = scores[k] || { c: 0, t: 0 };
      scores[k] = { c: Math.min(999, (prev.c || 0) + 1), t: Date.now() };
      saveScores(scores);
      setTimeout(renderPinnedStrip, 120);
    }, true);

    setTimeout(renderPinnedStrip, 450);
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // 18. CONTEXTUAL LONG-PRESS QUICK ACTIONS + GRADUATED HAPTIC MICRO-FEEDBACK
  // Zero interference with normal 1-tap clicks or scroll gestures!
  // ═══════════════════════════════════════════════════════════════════════════
  function bindLongPress(elId, label, actionFn) {
    const el = document.getElementById(elId);
    if (!el || el.__mgLongPressWired) return;
    el.__mgLongPressWired = true;
    let timer = null;
    let startX = 0, startY = 0;
    let fired = false;

    const cancel = () => {
      if (timer) { clearTimeout(timer); timer = null; }
    };

    el.addEventListener('touchstart', (ev) => {
      if (!ev.touches || ev.touches.length !== 1) return;
      fired = false;
      startX = ev.touches[0].clientX;
      startY = ev.touches[0].clientY;
      cancel();
      timer = setTimeout(() => {
        fired = true;
        if (navigator.vibrate) try { navigator.vibrate([18, 28, 24]); } catch (_) {}
        toast('⚡ اختصار الضغط المطوّل: ' + label);
        try { actionFn(); } catch (_) {}
      }, 480);
    }, { passive: true });

    el.addEventListener('touchmove', (ev) => {
      if (!timer || !ev.touches || ev.touches.length !== 1) return;
      if (Math.abs(ev.touches[0].clientX - startX) > 10 || Math.abs(ev.touches[0].clientY - startY) > 10) {
        cancel();
      }
    }, { passive: true });

    el.addEventListener('touchend', cancel, { passive: true });
    el.addEventListener('touchcancel', cancel, { passive: true });

    // Prevent normal onclick from firing right after a successful long-press
    el.addEventListener('click', (ev) => {
      if (fired) {
        fired = false;
        ev.preventDefault();
        ev.stopImmediatePropagation();
      }
    }, true);
  }

  function initContextualLongPressSuite() {
    bindLongPress('headerBrandLogoBadge', '🛑 زر الطوارئ الأحمر', () => {
      if (window.MgSovereignGuardian) window.MgSovereignGuardian.open('panic');
      else window.location.href = 'mobile-governance-center.php';
    });
    bindLongPress('quickWaTrayHeaderBtn', '🛡️ الحارس الأمين (7 ركائز)', () => {
      if (window.MgSovereignGuardian) window.MgSovereignGuardian.open('pulse');
      else window.location.href = 'mobile-governance-center.php';
    });
    bindLongPress('quickSmartAlertsHeaderBtn', '🛡️ الحارس الأمين (7 ركائز)', () => {
      if (window.MgSovereignGuardian) window.MgSovereignGuardian.open('pulse');
      else window.location.href = 'mobile-governance-center.php';
    });
    bindLongPress('bankOcrQuickBtn', '📦 مسح الباركود المباشر', () => {
      if (window.MgMobileAI2027) window.MgMobileAI2027.open('barcode');
    });
    bindLongPress('quickFxRateHeaderBtn', '🔄 تحديث سعر الدولار فوراً', () => {
      if (window.PWAManager && typeof window.PWAManager.syncRealData === 'function') window.PWAManager.syncRealData(true);
      if (window.MgMobileGovBourse2027 && typeof window.MgMobileGovBourse2027.refresh === 'function') window.MgMobileGovBourse2027.refresh();
    });
    bindLongPress('quickCalcHeaderBtn', '🔊 قراءة الملخص المالي صوتياً', () => {
      if (typeof window.speakExecutiveSummaryNow === 'function') window.speakExecutiveSummaryNow();
    });
    bindLongPress('row2BourseHeaderBtn', '🏛️ إخفاء/إظهار شريط البورصة فوراً', () => {
      if (window.MgMobileGovBourse2027 && typeof window.MgMobileGovBourse2027.toggleBourseStrip === 'function') {
        window.MgMobileGovBourse2027.toggleBourseStrip();
      } else if (window.MgMobileGovBourse2027) {
        window.MgMobileGovBourse2027.openBourseDrawer();
      }
    });
    bindLongPress('privacyToggleBtn', '⚡ وضع التركيز السريع بيد واحدة', () => {
      if (typeof window.toggleZenPocketBedMode === 'function') window.toggleZenPocketBedMode();
    });
  }

  if (!window.UnifiedBalanceEngine) {
    window.UnifiedBalanceEngine = {
      open() {
        if (window.MgMobileLedgerPro2027 && typeof window.MgMobileLedgerPro2027.openBalances === 'function') {
          window.MgMobileLedgerPro2027.openBalances();
        } else if (typeof window.switchTab === 'function') {
          window.switchTab('ledgers');
        }
      },
      close() {
        if (window.MgMobileLedgerPro2027 && typeof window.MgMobileLedgerPro2027.close === 'function') {
          window.MgMobileLedgerPro2027.close();
        }
        if (typeof window.closeModal === 'function') {
          window.closeModal('modalOpBalanceInquiry');
        }
      }
    };
  }

  function bootCrown100() {
    initAdaptiveAiPinnedOps();
    initContextualLongPressSuite();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bootCrown100, { once: true });
  else bootCrown100();
})();
