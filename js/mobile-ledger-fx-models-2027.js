/**
 * MAGAIEES ERP 2027 — Consolidated Executive Multi-Currency Audit & Zebra Models (Models #5 & #6)
 * ═══════════════════════════════════════════════════════════════════════════════════════════════
 * Professor-Audited Zero-Redundancy Extension (bringing total curated flagship models to 6):
 *  - Model #5 (tpl_05): 🛡️ بطاقات التدقيق التنفيذي وفروقات الصرف (يدمج أفضل ما في #1 + #2 + #9 + #13 + #16)
 *  - Model #6 (tpl_06): 🦓 الزيبرا المحاسبي المضغوط (طابقان بالتظليل المتناوب الكثيف #14)
 *
 * Strictly WCAG AAA Ultra-High Contrast:
 *  - ZERO pale yellow/cyan text on white backgrounds in Light Mode (all colors switched via semantic CSS tokens!)
 *  - ZERO faded opacity (< 0.95) on labels, amounts, or dates
 *  - Tap-to-Drill-Down on every transaction + Full IFRS FX Revaluation Reconciliation Footer + Digital Seal
 */
(function () {
  function injectFxModelsStyles() {
    const old = document.getElementById('mgLedgerFx6ModelsCss');
    if (old) old.remove();
    const s = document.createElement('style');
    s.id = 'mgLedgerFx6ModelsCss';
    s.textContent = `
      /* ═══ ZERO-TRUNCATION, AUTO-FIT TABULAR & ULTRA-HIGH CONTRAST PRIMITIVES (tpl_05 & tpl_06) ═══ */
      .mfx-wrap{display:flex;flex-direction:column;gap:9px;direction:rtl;font-family:Cairo,Tajawal,system-ui,sans-serif;width:100%;min-width:0;max-width:100%}
      .mfx-crown{background:linear-gradient(135deg,#0f2347,#0a1730);border-bottom:1.5px solid #2d4672;padding:6.5px 9px;display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap}
      .mfx-dt-grp{display:flex;align-items:center;gap:5px;flex-wrap:wrap;font-size:11px;font-weight:900;color:#ffffff}
      .mfx-ref{background:rgba(56,189,248,.22);color:#bae6fd;border:1.2px solid #38bdf8;padding:1.5px 7px;border-radius:999px;font-size:10px;font-family:Outfit,monospace;font-weight:900}
      .mfx-fx-badge{background:linear-gradient(135deg,#78350f,#b45309);color:#ffffff;border:1.5px solid #fde047;border-radius:999px;padding:2px 9px;font-size:10.2px;font-weight:900;font-variant-numeric:tabular-nums;display:inline-flex;align-items:center;gap:4px;white-space:nowrap}

      /* ZERO TRUNCATION NARRATIVE (CRISP CONTRAST) */
      .mfx-narrative{padding:7px 9px;display:grid;gap:4px;border-bottom:1.4px solid #233a62}
      .mfx-parties{font-size:11px;font-weight:900;color:#93c5fd;line-height:1.48;white-space:normal!important;overflow:visible!important;overflow-wrap:anywhere;word-break:break-word}
      .mfx-parties .arr{color:#fde047;padding:0 4px;font-weight:900}
      .mfx-parties b{color:#ffffff}
      .mfx-desc{font-size:12px;font-weight:900;color:#ffffff;line-height:1.5;white-space:normal!important;overflow:visible!important;overflow-wrap:anywhere;word-break:break-word}

      /* AUTO-FIT TABULAR NUMBERS */
      .mfx-num{display:block;font-family:Outfit,Cairo,monospace;font-variant-numeric:tabular-nums;font-feature-settings:"tnum" 1;font-weight:900;line-height:1.2;max-width:100%;word-break:keep-all;white-space:nowrap;text-align:center}
      .mfx-num.sz-s{font-size:clamp(11.2px,3.1vw,13.2px)}
      .mfx-num.sz-m{font-size:clamp(10px,2.75vw,12px)}
      .mfx-num.sz-l{font-size:clamp(9px,2.4vw,10.8px);letter-spacing:-.02em}
      .mfx-num.sz-xl{font-size:clamp(8px,2.1vw,9.6px);letter-spacing:-.03em}

      /* SEMANTIC HIGH-CONTRAST TOKENS (DARK DEFAULT -> LIGHT OVERRIDDEN BELOW) */
      .mfx-cr{color:#34d399!important}
      .mfx-dr{color:#fb7185!important}
      .mfx-bl{color:#fde047!important}
      .mfx-usd{color:#38bdf8!important}
      .mfx-lbl-sdg{color:#fde047!important;font-size:9.8px;font-weight:900}
      .mfx-lbl-usd{color:#7dd3fc!important;font-size:9.8px;font-weight:900}
      .mfx-lbl-bal{color:#e2e8f0!important;font-size:9px;font-weight:900}
      .mfx-row-lbl{color:#e2e8f0!important;font-weight:900}

      /* MODEL #5 (tpl_05): Executive Audit Cards + FX Revaluation Delta */
      .mfx-m13-card{background:#0b1528;color:#ffffff;border:1.8px solid #355080;border-right:5.5px solid #10b981;border-radius:16px;overflow:hidden;display:grid;box-shadow:0 8px 20px rgba(0,0,0,.32);cursor:pointer}
      .mfx-m13-card.debit{border-right-color:#f43f5e}
      .mfx-m13-card.opening{border-right-color:#f59e0b}
      .mfx-m13-box{margin:7px 9px;background:#102242;border:1.5px solid #38bdf8;border-radius:11px;padding:7px 9px;display:grid;gap:4px}
      .mfx-m13-wings{display:grid;grid-template-columns:1fr 1fr;border-top:1.6px solid #2d4672}
      .mfx-m13-wings.single-cur{grid-template-columns:1fr}
      .mfx-m13-wing{padding:8px 7px;display:grid;gap:5px;min-width:0;overflow:hidden}
      .mfx-m13-wing:first-child{border-left:1.8px solid #334e7d;background:rgba(245,158,11,.08)}
      .mfx-m13-wings.single-cur .mfx-m13-wing:first-child{border-left:none}
      .mfx-m13-wing:last-child{background:rgba(56,189,248,.08)}
      .mfx-m13-wrow{display:flex;justify-content:space-between;align-items:center;gap:4px;font-size:10.2px;font-weight:900}
      .mfx-m13-wbal{background:#091326;border:1.5px solid #f59e0b;border-radius:10px;padding:5px 6px;display:grid;gap:1.5px;text-align:center}
      .mfx-m16-delta{font-size:9.6px;font-weight:900;padding:2px 8px;border-radius:999px;border:1.2px solid}
      .mfx-m16-delta.pos{background:#064e3b;color:#6ee7b7;border-color:#10b981}
      .mfx-m16-delta.neg{background:#7f1d1d;color:#fecaca;border-color:#f43f5e}
      .mfx-m16-delta.neu{background:#1e293b;color:#f1f5f9;border-color:#64748b}

      /* MODEL #6 (tpl_06): Two-Story Zebra ERP Grid */
      .mfx-m14-wrap{border:1.8px solid #38bdf8;border-radius:16px;overflow:hidden;display:grid}
      .mfx-m14-row{display:grid;border-bottom:2px solid #2b4068;background:#0a1324;color:#ffffff;cursor:pointer}
      .mfx-m14-row:nth-child(even){background:#132344}
      .mfx-m14-row:last-child{border-bottom:none}
      .mfx-m14-f2{display:grid;gap:0;border-top:1.5px solid #2d4672}
      .mfx-m14-line{display:grid;grid-template-columns:46px 1fr 1fr 1.06fr;align-items:center;border-bottom:1px dashed rgba(148,163,184,.35)}
      .mfx-m14-line:last-child{border-bottom:none;background:rgba(56,189,248,.08)}
      .mfx-m14-tag{font-size:9.8px;font-weight:900;text-align:center;padding:6px 2px;border-left:1.5px solid #2d4672;height:100%;display:grid;place-items:center}
      .mfx-m14-cell{padding:6px 3px;border-left:1.2px solid rgba(148,163,184,.28);text-align:center;min-width:0;overflow:hidden}
      .mfx-m14-cell:last-child{border-left:none;background:rgba(30,58,138,.28)}
      .mfx-m14-headbar{display:grid;grid-template-columns:46px 1fr 1fr 1.06fr;background:#08205b;color:#ffffff;font-size:10px;font-weight:900;text-align:center;padding:7px 0;border-bottom:2px solid #fde047}

      /* SHARED RECONCILIATION SUMMARY FOOTER + IFRS FX REVALUATION */
      .mfx-footer{background:#091733;border:2px solid #f59e0b;border-radius:16px;overflow:hidden;color:#ffffff;display:grid}
      .mfx-ft-hd{background:linear-gradient(135deg,#08205b,#0e3880);padding:7.5px 10px;border-bottom:1.5px solid #f59e0b;display:flex;align-items:center;justify-content:space-between;font-size:11.2px;font-weight:900;color:#fde047}
      .mfx-ft-grid{display:grid;grid-template-columns:1fr 1fr;gap:0}
      .mfx-ft-grid.single-cur{grid-template-columns:1fr}
      .mfx-ft-col{padding:8px 9px;display:grid;gap:5px;min-width:0;overflow:hidden}
      .mfx-ft-col:first-child{border-left:1.6px solid rgba(251,191,36,.42)}
      .mfx-ft-grid.single-cur .mfx-ft-col:first-child{border-left:none}
      .mfx-ft-row{display:flex;justify-content:space-between;align-items:center;gap:4px;font-size:10.4px;font-weight:900}
      .mfx-ft-net{margin-top:2px;padding-top:5px;border-top:1.5px dashed rgba(251,191,36,.55);display:flex;justify-content:space-between;align-items:center;gap:4px;font-size:11px;font-weight:900}
      .mfx-ft-reval{background:rgba(245,158,11,.2);border-top:1.5px solid #f59e0b;padding:7.5px 10px;display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap;font-size:10.8px;font-weight:900;color:#fef08a}

      /* ═══ WCAG AAA LIGHT MODE OVERRIDES (ZERO WASHED-OUT COLORS ON WHITE!) ═══ */
      html[data-theme-mode="light"] .mfx-m13-card,html[data-mode="light"] .mfx-m13-card,html.light-theme .mfx-m13-card{background:#ffffff!important;color:#090d16!important;border-color:#64748b!important}
      html[data-theme-mode="light"] .mfx-crown,html[data-mode="light"] .mfx-crown,html.light-theme .mfx-crown{background:#edf2fb!important;border-bottom-color:#94a3b8!important}
      html[data-theme-mode="light"] .mfx-dt-grp,html[data-mode="light"] .mfx-dt-grp,html.light-theme .mfx-dt-grp{color:#090d16!important}
      html[data-theme-mode="light"] .mfx-ref,html[data-mode="light"] .mfx-ref,html.light-theme .mfx-ref{background:#dbeafe!important;color:#08205b!important;border-color:#2563eb!important}
      html[data-theme-mode="light"] .mfx-fx-badge,html[data-mode="light"] .mfx-fx-badge,html.light-theme .mfx-fx-badge{background:#fef3c7!important;color:#451a03!important;border-color:#b45309!important}
      html[data-theme-mode="light"] .mfx-narrative,html[data-mode="light"] .mfx-narrative,html.light-theme .mfx-narrative{border-bottom-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mfx-parties,html[data-mode="light"] .mfx-parties,html.light-theme .mfx-parties{color:#0369a1!important}
      html[data-theme-mode="light"] .mfx-parties .arr,html[data-mode="light"] .mfx-parties .arr,html.light-theme .mfx-parties .arr{color:#b45309!important}
      html[data-theme-mode="light"] .mfx-parties b,html[data-mode="light"] .mfx-parties b,html.light-theme .mfx-parties b,
      html[data-theme-mode="light"] .mfx-desc,html[data-mode="light"] .mfx-desc,html.light-theme .mfx-desc{color:#090d16!important}
      html[data-theme-mode="light"] .mfx-cr,html[data-mode="light"] .mfx-cr,html.light-theme .mfx-cr{color:#047857!important}
      html[data-theme-mode="light"] .mfx-dr,html[data-mode="light"] .mfx-dr,html.light-theme .mfx-dr{color:#b91c1c!important}
      html[data-theme-mode="light"] .mfx-bl,html[data-mode="light"] .mfx-bl,html.light-theme .mfx-bl{color:#08205b!important}
      html[data-theme-mode="light"] .mfx-usd,html[data-mode="light"] .mfx-usd,html.light-theme .mfx-usd{color:#0369a1!important}
      html[data-theme-mode="light"] .mfx-lbl-sdg,html[data-mode="light"] .mfx-lbl-sdg,html.light-theme .mfx-lbl-sdg{color:#78350f!important}
      html[data-theme-mode="light"] .mfx-lbl-usd,html[data-mode="light"] .mfx-lbl-usd,html.light-theme .mfx-lbl-usd{color:#0369a1!important}
      html[data-theme-mode="light"] .mfx-lbl-bal,html[data-mode="light"] .mfx-lbl-bal,html.light-theme .mfx-lbl-bal,
      html[data-theme-mode="light"] .mfx-row-lbl,html[data-mode="light"] .mfx-row-lbl,html.light-theme .mfx-row-lbl{color:#090d16!important}
      html[data-theme-mode="light"] .mfx-m13-box,html[data-mode="light"] .mfx-m13-box,html.light-theme .mfx-m13-box{background:#f8fafc!important;border-color:#2563eb!important}
      html[data-theme-mode="light"] .mfx-m13-wings,html[data-mode="light"] .mfx-m13-wings,html.light-theme .mfx-m13-wings,
      html[data-theme-mode="light"] .mfx-m13-wing:first-child,html[data-mode="light"] .mfx-m13-wing:first-child,html.light-theme .mfx-m13-wing:first-child{border-color:#94a3b8!important}
      html[data-theme-mode="light"] .mfx-m13-wing:first-child,html[data-mode="light"] .mfx-m13-wing:first-child,html.light-theme .mfx-m13-wing:first-child{background:#fffbeb!important}
      html[data-theme-mode="light"] .mfx-m13-wing:last-child,html[data-mode="light"] .mfx-m13-wing:last-child,html.light-theme .mfx-m13-wing:last-child{background:#f0f9ff!important}
      html[data-theme-mode="light"] .mfx-m13-wbal,html[data-mode="light"] .mfx-m13-wbal,html.light-theme .mfx-m13-wbal{background:#ffffff!important;border-color:#08205b!important}
      html[data-theme-mode="light"] .mfx-m16-delta.pos,html[data-mode="light"] .mfx-m16-delta.pos,html.light-theme .mfx-m16-delta.pos{background:#dcfce7!important;color:#065f46!important;border-color:#16a34a!important}
      html[data-theme-mode="light"] .mfx-m16-delta.neg,html[data-mode="light"] .mfx-m16-delta.neg,html.light-theme .mfx-m16-delta.neg{background:#fee2e2!important;color:#991b1b!important;border-color:#dc2626!important}
      html[data-theme-mode="light"] .mfx-m16-delta.neu,html[data-mode="light"] .mfx-m16-delta.neu,html.light-theme .mfx-m16-delta.neu{background:#e2e8f0!important;color:#0f172a!important;border-color:#64748b!important}
      html[data-theme-mode="light"] .mfx-m14-wrap,html[data-mode="light"] .mfx-m14-wrap,html.light-theme .mfx-m14-wrap{border-color:#08205b!important}
      html[data-theme-mode="light"] .mfx-m14-row,html[data-mode="light"] .mfx-m14-row,html.light-theme .mfx-m14-row{background:#ffffff!important;color:#090d16!important;border-bottom-color:#94a3b8!important}
      html[data-theme-mode="light"] .mfx-m14-row:nth-child(even),html[data-mode="light"] .mfx-m14-row:nth-child(even),html.light-theme .mfx-m14-row:nth-child(even){background:#f6efe0!important}
      html[data-theme-mode="light"] .mfx-m14-f2,html[data-mode="light"] .mfx-m14-f2,html.light-theme .mfx-m14-f2,
      html[data-theme-mode="light"] .mfx-m14-tag,html[data-mode="light"] .mfx-m14-tag,html.light-theme .mfx-m14-tag{border-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mfx-m14-cell:last-child,html[data-mode="light"] .mfx-m14-cell:last-child,html.light-theme .mfx-m14-cell:last-child{background:#e0f2fe!important}
      html[data-theme-mode="light"] .mfx-footer,html[data-mode="light"] .mfx-footer,html.light-theme .mfx-footer{background:#ffffff!important;color:#090d16!important;border-color:#08205b!important}
      html[data-theme-mode="light"] .mfx-ft-col:first-child,html[data-mode="light"] .mfx-ft-col:first-child,html.light-theme .mfx-ft-col:first-child{border-left-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mfx-ft-reval,html[data-mode="light"] .mfx-ft-reval,html.light-theme .mfx-ft-reval{background:#fef3c7!important;color:#451a03!important;border-top-color:#d97706!important}
    `;
    document.head.appendChild(s);
  }

  function fitNum(text, extraCls) {
    const s = String(text ?? '—');
    const len = s.length;
    const sz = len >= 14 ? 'sz-xl' : (len >= 11 ? 'sz-l' : (len >= 8 ? 'sz-m' : 'sz-s'));
    return `<span class="mfx-num ${sz} ${extraCls || ''}">${s}</span>`;
  }

  function renderCrown(row, esc, extraRightHtml) {
    const rateTxt = Math.round(row.rate).toLocaleString('en-US');
    return `
      <div class="mfx-crown">
        <div class="mfx-dt-grp">
          <span>📅 ${esc(row.date)}</span>
          ${row.ref ? `<span class="mfx-ref">#${esc(row.ref)}</span>` : `<span class="mfx-ref">${esc(row.typeLabel)}</span>`}
        </div>
        <div style="display:flex;align-items:center;gap:4px;flex-wrap:wrap">
          ${extraRightHtml || ''}
          <span class="mfx-fx-badge">💱 الصرف: ${rateTxt}</span>
        </div>
      </div>`;
  }

  function renderNarrative(row, esc, wrappedBox) {
    const inner = `
      <div class="mfx-parties">من: <b>${esc(row.fromParty)}</b> <span class="arr">⬅</span> إلى: <b>${esc(row.toParty)}</b></div>
      <div class="mfx-desc">${esc(row.desc)}</div>`;
    return wrappedBox ? `<div class="mfx-m13-box">${inner}</div>` : `<div class="mfx-narrative">${inner}</div>`;
  }

  function renderReconciliationFooter(ctx) {
    const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
    const cur = ctx.currency || 'BOTH';
    const showSdg = cur !== 'USD';
    const showUsd = cur !== 'SDG';
    const s = ctx.summary;
    const diff = Number(s.fxRevalDiffSdg || 0);
    const diffSign = diff > 0.5 ? '+' : (diff < -0.5 ? '−' : '');
    const diffLabel = Math.abs(diff) >= 1
      ? `${diffSign}${fmtNumSdg(Math.abs(diff))} ج.س (${diff > 0 ? 'فارق ارتفاع صرف' : 'فارق انخفاض صرف'})`
      : '0 ج.س (متطابق تماماً عند سعر الصرف الحالي)';

    return `
      <div class="mfx-footer">
        <div class="mfx-ft-hd">
          <span>🏁 تذييل المطابقة الختامية (${ctx.rows.length} حركة)</span>
          <span>💱 السعر الحالي: ${Math.round(ctx.rate).toLocaleString('en-US')}</span>
        </div>
        <div class="mfx-ft-grid ${showSdg && showUsd ? '' : 'single-cur'}">
          ${showSdg ? `<div class="mfx-ft-col">
            <div class="mfx-lbl-sdg">🇸🇩 ملخص المحلي (ج.س)</div>
            <div class="mfx-ft-row"><span class="mfx-row-lbl">▲ إجمالي له محلي</span>${fitNum(fmtNumSdg(s.totCreditSdg), 'mfx-cr')}</div>
            <div class="mfx-ft-row"><span class="mfx-row-lbl">▼ إجمالي عليه محلي</span>${fitNum(fmtNumSdg(s.totDebitSdg), 'mfx-dr')}</div>
            <div class="mfx-ft-net"><span class="mfx-row-lbl">صافي المحلي</span>${fitNum(fmtSignedSdg(s.closeSdg), 'mfx-bl')}</div>
          </div>` : ''}
          ${showUsd ? `<div class="mfx-ft-col">
            <div class="mfx-lbl-usd">🇺🇸 ملخص الأجنبي ($)</div>
            <div class="mfx-ft-row"><span class="mfx-row-lbl">▲ إجمالي له أجنبي</span>${fitNum('$' + fmtNumUsd(s.totCreditUsd), 'mfx-cr')}</div>
            <div class="mfx-ft-row"><span class="mfx-row-lbl">▼ إجمالي عليه أجنبي</span>${fitNum('$' + fmtNumUsd(s.totDebitUsd), 'mfx-dr')}</div>
            <div class="mfx-ft-net"><span class="mfx-row-lbl">صافي الأجنبي</span>${fitNum(fmtSignedUsd(s.closeUsd), 'mfx-usd')}</div>
          </div>` : ''}
        </div>
        <div class="mfx-ft-reval">
          <span>⚖️ فرق تقييم العملة IFRS (مقابل ${Math.round(ctx.rate).toLocaleString('en-US')}):</span>
          <span style="font-family:Outfit,Cairo,monospace">${esc(diffLabel)}</span>
        </div>
      </div>`;
  }

  function registerConsolidatedFxModels() {
    const reg = window.LedgerTemplateRegistry || window.MgMobileLedgerPro2027;
    if (!reg || (typeof reg.registerTemplate !== 'function' && typeof reg.register !== 'function')) return false;
    injectFxModelsStyles();
    const registerFn = (tpl) => (window.LedgerTemplateRegistry && typeof window.LedgerTemplateRegistry.register === 'function')
      ? window.LedgerTemplateRegistry.register(tpl)
      : window.MgMobileLedgerPro2027.registerTemplate(tpl);
    const sealHtml = (ctx) => (typeof ctx.sealFooterHtml === 'function' ? ctx.sealFooterHtml() : '');

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL #5 (tpl_05): بطاقات التدقيق التنفيذي وفروقات الصرف (يدمج #1+#2+#9+#13+#16)
    // ═══════════════════════════════════════════════════════════════════════
    registerFn({
      id: 'executive_fx_audit',
      codeId: 'tpl_05',
      num: 5,
      group: 'mobile_fx',
      icon: '🛡️',
      shortName: 'التدقيق التنفيذي وفروقات $',
      name: 'التقرير الخامس: بطاقات التدقيق التنفيذي وفروقات الصرف',
      school: 'Executive Audit + FX Delta — جناحا المحلي والأجنبي + الأطراف + فرق تقييم الدولار لكل حركة',
      badge: 'تدقيق وفروقات $',
      subtitle: 'الأطراف (من ⬅ إلى) + فرق صرف كل حركة',
      swatch: ['#10b981', '#e11d48', '#1e3a8a', '#fbbf24'],
      hasOwnHero: false,
      printTheme: 'royal_navy',
      render(ctx) {
        const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
        const cur = ctx.currency || 'BOTH';
        const showSdg = cur !== 'USD';
        const showUsd = cur !== 'SDG';
        const curRate = ctx.rate;
        const items = ctx.rows.map((row, idx) => {
          const isDeb = row.debitSdg >= row.creditSdg;
          const cls = row.type === 'opening' ? 'opening' : (isDeb ? 'debit' : 'credit');
          const netUsd = row.debitUsd - row.creditUsd;
          const netSdg = row.debitSdg - row.creditSdg;
          const rowReval = Math.round((netUsd * curRate) - netSdg);
          const dCls = rowReval > 50 ? 'pos' : (rowReval < -50 ? 'neg' : 'neu');
          const dTxt = Math.abs(rowReval) >= 50
            ? `فرق تقييم: ${rowReval > 0 ? '+' : '−'}${fmtNumSdg(Math.abs(rowReval))}`
            : 'تقييم متطابق';
          const deltaPill = `<span class="mfx-m16-delta ${dCls}">${dTxt}</span>`;

          return `
            <div class="mfx-m13-card ${cls}" onclick="window.MgMobileLedgerPro2027.openRowDrillDown(${idx})">
              ${renderCrown(row, esc, deltaPill)}
              ${renderNarrative(row, esc, true)}
              <div class="mfx-m13-wings ${showSdg && showUsd ? '' : 'single-cur'}">
                ${showSdg ? `<div class="mfx-m13-wing">
                  <div class="mfx-lbl-sdg">🇸🇩 العملة المحلية (ج.س)</div>
                  <div class="mfx-m13-wrow"><span class="mfx-cr">▲ له محلي</span>${fitNum(row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—', 'mfx-cr')}</div>
                  <div class="mfx-m13-wrow"><span class="mfx-dr">▼ عليه محلي</span>${fitNum(row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—', 'mfx-dr')}</div>
                  <div class="mfx-m13-wbal"><span class="mfx-lbl-bal">الرصيد المحلي</span>${fitNum(fmtSignedSdg(row.runningSdg), 'mfx-bl')}</div>
                </div>` : ''}
                ${showUsd ? `<div class="mfx-m13-wing">
                  <div class="mfx-lbl-usd">🇺🇸 العملة الأجنبية ($)</div>
                  <div class="mfx-m13-wrow"><span class="mfx-cr">▲ له أجنبي</span>${fitNum(row.creditUsd > 0.005 ? ('$' + fmtNumUsd(row.creditUsd)) : '—', 'mfx-cr')}</div>
                  <div class="mfx-m13-wrow"><span class="mfx-dr">▼ عليه أجنبي</span>${fitNum(row.debitUsd > 0.005 ? ('$' + fmtNumUsd(row.debitUsd)) : '—', 'mfx-dr')}</div>
                  <div class="mfx-m13-wbal"><span class="mfx-lbl-bal">الرصيد الأجنبي</span>${fitNum(fmtSignedUsd(row.runningUsd), 'mfx-usd')}</div>
                </div>` : ''}
              </div>
            </div>`;
        }).join('');
        return `<div class="mfx-wrap">${items}${renderReconciliationFooter(ctx)}${sealHtml(ctx)}</div>`;
      }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL #6 (tpl_06): الزيبرا المحاسبي المضغوط (طابقان بالتظليل المتناوب)
    // ═══════════════════════════════════════════════════════════════════════
    registerFn({
      id: 'zebra_erp_grid',
      codeId: 'tpl_06',
      num: 6,
      group: 'mobile_fx',
      icon: '🦓',
      shortName: 'الزيبرا المحاسبي المضغوط',
      name: 'التقرير السادس: الزيبرا المحاسبي المضغوط (طابقان)',
      school: 'Two-Story Zebra ERP Grid — تظليل متناوب كثيف لاستيعاب أكبر عدد حركات في الشاشة',
      badge: 'زيبرا مضغوط',
      subtitle: 'تظليل متناوب + صفّان للعملتين بلا سكرول',
      swatch: ['#08205b', '#f6efe0', '#38bdf8', '#f59e0b'],
      hasOwnHero: false,
      printTheme: 'royal_navy',
      render(ctx) {
        const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
        const cur = ctx.currency || 'BOTH';
        const showSdg = cur !== 'USD';
        const showUsd = cur !== 'SDG';
        const rowsHtml = ctx.rows.map((row, idx) => `
          <div class="mfx-m14-row" onclick="window.MgMobileLedgerPro2027.openRowDrillDown(${idx})">
            ${renderCrown(row, esc)}
            ${renderNarrative(row, esc, false)}
            <div class="mfx-m14-f2">
              ${showSdg ? `<div class="mfx-m14-line">
                <div class="mfx-m14-tag mfx-lbl-sdg">ج.س</div>
                <div class="mfx-m14-cell">${fitNum(row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—', 'mfx-cr')}</div>
                <div class="mfx-m14-cell">${fitNum(row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—', 'mfx-dr')}</div>
                <div class="mfx-m14-cell">${fitNum(fmtSignedSdg(row.runningSdg), 'mfx-bl')}</div>
              </div>` : ''}
              ${showUsd ? `<div class="mfx-m14-line">
                <div class="mfx-m14-tag mfx-lbl-usd">USD $</div>
                <div class="mfx-m14-cell">${fitNum(row.creditUsd > 0.005 ? ('$' + fmtNumUsd(row.creditUsd)) : '—', 'mfx-cr')}</div>
                <div class="mfx-m14-cell">${fitNum(row.debitUsd > 0.005 ? ('$' + fmtNumUsd(row.debitUsd)) : '—', 'mfx-dr')}</div>
                <div class="mfx-m14-cell">${fitNum(fmtSignedUsd(row.runningUsd), 'mfx-usd')}</div>
              </div>` : ''}
            </div>
          </div>`).join('');

        return `
          <div class="mfx-wrap">
            <div class="mfx-m14-wrap">
              <div class="mfx-m14-headbar"><div>العملة</div><div>▲ له (دائن)</div><div>▼ عليه (مدين)</div><div>الرصيد التراكمي</div></div>
              ${rowsHtml}
            </div>
            ${renderReconciliationFooter(ctx)}
            ${sealHtml(ctx)}
          </div>`;
      }
    });

    return true;
  }

  if (!registerConsolidatedFxModels()) {
    window.addEventListener('DOMContentLoaded', registerConsolidatedFxModels, { once: true });
    setTimeout(registerConsolidatedFxModels, 350);
  }
})();
