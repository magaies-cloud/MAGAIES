/**
 * MAGAIEES ERP 2027 — 6 World-Class Multi-Currency Mobile General Ledger Models (tpl_11 .. tpl_16)
 * Non-Destructive Additive Extension for LedgerTemplateRegistry (bringing total models to 16).
 * Strict Mobile Engineering (360px–412px):
 *  - Zero Truncation on Parties (من ⬅ إلى) & Full Description (البيان / السبب)
 *  - Auto-Fit Tabular Figures (tabular-nums + dynamic length-aware clamp sizing)
 *  - Daily FX Rate Crown Badge per transaction (never crammed into a narrow numeric column)
 *  - Full Reconciliation Summary Footer + IFRS Currency Revaluation Difference (فرق تقييم العملة)
 *  - Crisp Dark & Light High-Contrast Modes (Emerald = له, Crimson = عليه, Navy/Gold = الرصيد & الصرف)
 */
(function () {
  function injectFxModelsStyles() {
    if (document.getElementById('mgLedgerFx6ModelsCss')) return;
    const s = document.createElement('style');
    s.id = 'mgLedgerFx6ModelsCss';
    s.textContent = `
      /* ═══ SHARED ZERO-TRUNCATION & AUTO-FIT TABULAR NUMBER PRIMITIVES (tpl_11 .. tpl_16) ═══ */
      .mfx-wrap{display:flex;flex-direction:column;gap:9px;direction:rtl;font-family:Cairo,Tajawal,system-ui,sans-serif;width:100%;min-width:0;max-width:100%}
      .mfx-card{background:#0b1426;color:#f8fafc;border:1.8px solid #2a3e66;border-radius:16px;overflow:hidden;display:grid;box-shadow:0 6px 18px rgba(0,0,0,.28);width:100%;min-width:0}
      .mfx-card.op{border-color:#d97706}
      .mfx-crown{background:linear-gradient(135deg,#0f2042,#0b1730);border-bottom:1.5px solid #263a60;padding:6px 9px;display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap}
      .mfx-dt-grp{display:flex;align-items:center;gap:5px;flex-wrap:wrap;font-size:10.5px;font-weight:900;color:#e2e8f0}
      .mfx-ref{background:rgba(56,189,248,.16);color:#7dd3fc;border:1px solid rgba(56,189,248,.4);padding:1.5px 7px;border-radius:999px;font-size:9.8px;font-family:Outfit,monospace;font-weight:900}
      .mfx-fx-badge{background:linear-gradient(135deg,#422006,#78350f);color:#fef08a;border:1.5px solid #f59e0b;border-radius:999px;padding:2px 9px;font-size:10px;font-weight:900;font-variant-numeric:tabular-nums;font-feature-settings:"tnum" 1;display:inline-flex;align-items:center;gap:4px;white-space:nowrap}

      /* ZERO TRUNCATION: Parties (من ⬅ إلى) & Full Multi-Line Description */
      .mfx-narrative{padding:7px 9px;display:grid;gap:4px;border-bottom:1.4px solid #1e3154}
      .mfx-parties{font-size:10.8px;font-weight:900;color:#93c5fd;line-height:1.48;white-space:normal!important;overflow:visible!important;text-overflow:clip!important;overflow-wrap:anywhere;word-break:break-word}
      .mfx-parties .arr{color:#fbbf24;padding:0 3px;font-weight:900}
      .mfx-parties b{color:#f8fafc}
      .mfx-desc{font-size:11.6px;font-weight:800;color:#f1f5f9;line-height:1.52;white-space:normal!important;overflow:visible!important;text-overflow:clip!important;overflow-wrap:anywhere;word-break:break-word}

      /* AUTO-FIT TABULAR NUMBERS (never overflow cells even for billions!) */
      .mfx-num{display:block;font-family:Outfit,Cairo,monospace;font-variant-numeric:tabular-nums;font-feature-settings:"tnum" 1;font-weight:900;line-height:1.18;max-width:100%;word-break:keep-all;white-space:nowrap;text-align:center}
      .mfx-num.sz-s{font-size:clamp(11px,3.1vw,13px)}
      .mfx-num.sz-m{font-size:clamp(9.8px,2.75vw,11.8px)}
      .mfx-num.sz-l{font-size:clamp(8.8px,2.4vw,10.6px);letter-spacing:-.02em}
      .mfx-num.sz-xl{font-size:clamp(7.8px,2.1vw,9.4px);letter-spacing:-.03em}
      .mfx-cr{color:#34d399}.mfx-dr{color:#fb7185}.mfx-bl{color:#fde047}.mfx-usd{color:#7dd3fc}.mfx-mut{color:#94a3b8}

      /* MODEL 11: Stacked Dual-Currency 3-Column Matrix */
      .mfx-m11-grid{display:grid;grid-template-columns:1fr 1fr 1.08fr;border-top:0}
      .mfx-m11-col{padding:6px 4px;border-left:1.4px solid #263a60;display:grid;gap:3px;text-align:center;min-width:0;overflow:hidden}
      .mfx-m11-col:last-child{border-left:none}
      .mfx-m11-col.bal{background:linear-gradient(180deg,rgba(14,165,233,.13),rgba(30,58,138,.22))}
      .mfx-m11-chd{font-size:9.3px;font-weight:900;opacity:.88;padding-bottom:2px;border-bottom:1px dashed rgba(148,163,184,.25)}
      .mfx-m11-sub{font-size:8px;opacity:.72;display:block;margin-top:1px}

      /* MODEL 12: Instant Currency-Toggle Classic */
      .mfx-m12-bar{display:grid;grid-template-columns:repeat(3,1fr);gap:5px;background:#0d1a33;border:1.6px solid #38bdf8;border-radius:14px;padding:4px}
      .mfx-m12-btn{border:none;border-radius:10px;padding:7px 4px;font-family:inherit;font-size:11px;font-weight:900;cursor:pointer;background:transparent;color:#cbd5e1;transition:.14s}
      .mfx-m12-btn.active{background:linear-gradient(135deg,#0284c7,#059669);color:#fff;box-shadow:0 3px 10px rgba(2,132,199,.4)}
      .mfx-m12-cols{display:grid;grid-template-columns:1fr 1fr 1.08fr}
      .mfx-m12-cell{padding:7px 4px;border-left:1.4px solid #263a60;display:grid;gap:2px;text-align:center;min-width:0;overflow:hidden}
      .mfx-m12-cell:last-child{border-left:none}
      .mfx-m12-cell.bal{background:rgba(30,58,138,.24)}

      /* MODEL 13: Executive Audit Cards */
      .mfx-m13-card{background:#0b1528;color:#f8fafc;border:1.8px solid #2e436c;border-right:5.5px solid #10b981;border-radius:17px;overflow:hidden;display:grid;box-shadow:0 8px 20px rgba(0,0,0,.3)}
      .mfx-m13-card.debit{border-right-color:#e11d48}
      .mfx-m13-card.opening{border-right-color:#f59e0b}
      .mfx-m13-box{margin:7px 9px;background:rgba(30,58,138,.22);border:1.4px solid rgba(56,189,248,.32);border-radius:12px;padding:7px 9px;display:grid;gap:4px}
      .mfx-m13-wings{display:grid;grid-template-columns:1fr 1fr;border-top:1.6px solid #263a60}
      .mfx-m13-wings.single-cur{grid-template-columns:1fr}
      .mfx-m13-wing{padding:8px 7px;display:grid;gap:5px;min-width:0;overflow:hidden}
      .mfx-m13-wing:first-child{border-left:1.8px solid #334e7d;background:rgba(245,158,11,.05)}
      .mfx-m13-wings.single-cur .mfx-m13-wing:first-child{border-left:none}
      .mfx-m13-wing:last-child{background:rgba(56,189,248,.05)}
      .mfx-m13-wrow{display:flex;justify-content:space-between;align-items:center;gap:4px;font-size:9.8px;font-weight:900}
      .mfx-m13-wbal{background:rgba(15,23,42,.72);border:1.3px solid rgba(251,191,36,.42);border-radius:10px;padding:4px 6px;display:grid;gap:1px;text-align:center}

      /* MODEL 14: Two-Story Zebra ERP Grid */
      .mfx-m14-wrap{border:1.8px solid #2e436c;border-radius:16px;overflow:hidden;display:grid}
      .mfx-m14-row{display:grid;border-bottom:2px solid #2b4068;background:#0a1324}
      .mfx-m14-row:nth-child(even){background:#111f3b}
      .mfx-m14-row:last-child{border-bottom:none}
      .mfx-m14-f2{display:grid;gap:0;border-top:1.4px solid #263a60}
      .mfx-m14-line{display:grid;grid-template-columns:44px 1fr 1fr 1.06fr;align-items:center;border-bottom:1px dashed rgba(148,163,184,.22)}
      .mfx-m14-line:last-child{border-bottom:none;background:rgba(56,189,248,.06)}
      .mfx-m14-tag{font-size:9px;font-weight:900;text-align:center;padding:5px 2px;border-left:1.4px solid #263a60;height:100%;display:grid;place-items:center}
      .mfx-m14-cell{padding:5px 3px;border-left:1.2px solid rgba(148,163,184,.18);text-align:center;min-width:0;overflow:hidden}
      .mfx-m14-cell:last-child{border-left:none;background:rgba(30,58,138,.2)}
      .mfx-m14-headbar{display:grid;grid-template-columns:44px 1fr 1fr 1.06fr;background:#162a50;color:#e2e8f0;font-size:9.6px;font-weight:900;text-align:center;padding:6px 0;border-bottom:2px solid #38bdf8}

      /* MODEL 15: Dual-Currency Timeline Stream */
      .mfx-m15-wrap{position:relative;padding-right:18px;display:flex;flex-direction:column;gap:10px}
      .mfx-m15-wrap::before{content:'';position:absolute;top:8px;bottom:8px;right:6px;width:3px;border-radius:999px;background:linear-gradient(180deg,#38bdf8,#10b981,#f59e0b)}
      .mfx-m15-node{position:relative;background:#0c172c;border:1.7px solid #2d446e;border-radius:16px;overflow:hidden;display:grid}
      .mfx-m15-dot{position:absolute;top:11px;right:-17px;width:13px;height:13px;border-radius:999px;border:2.5px solid #070e1d;background:#10b981;box-shadow:0 0 0 2px #10b981}
      .mfx-m15-node.debit .mfx-m15-dot{background:#e11d48;box-shadow:0 0 0 2px #e11d48}
      .mfx-m15-node.opening .mfx-m15-dot{background:#f59e0b;box-shadow:0 0 0 2px #f59e0b}
      .mfx-m15-pills{display:grid;grid-template-columns:1fr 1fr;gap:6px;padding:7px 8px;background:rgba(15,23,42,.55)}
      .mfx-m15-pbox{border-radius:12px;padding:6px;border:1.4px solid #2a3e66;background:#091224;display:grid;gap:3px;text-align:center;min-width:0;overflow:hidden}
      .mfx-m15-pbox.bal{border-color:rgba(251,191,36,.5);background:rgba(30,58,138,.22)}

      /* MODEL 16: Executive FX-Audit Revaluation Sheet */
      .mfx-m16-delta{font-size:9.3px;font-weight:900;padding:2px 7px;border-radius:999px;border:1px solid}
      .mfx-m16-delta.pos{background:rgba(16,185,129,.16);color:#34d399;border-color:rgba(16,185,129,.45)}
      .mfx-m16-delta.neg{background:rgba(244,63,94,.16);color:#fb7185;border-color:rgba(244,63,94,.45)}
      .mfx-m16-delta.neu{background:rgba(148,163,184,.16);color:#cbd5e1;border-color:rgba(148,163,184,.35)}

      /* SHARED RECONCILIATION SUMMARY FOOTER + FX REVALUATION DIFFERENCE */
      .mfx-footer{background:linear-gradient(135deg,#081938,#0f2754);border:2px solid #f59e0b;border-radius:17px;overflow:hidden;color:#f8fafc;display:grid}
      .mfx-ft-hd{background:linear-gradient(135deg,#0c285e,#11387d);padding:7px 10px;border-bottom:1.5px solid rgba(251,191,36,.5);display:flex;align-items:center;justify-content:space-between;font-size:11px;font-weight:900;color:#fde047}
      .mfx-ft-grid{display:grid;grid-template-columns:1fr 1fr;gap:0}
      .mfx-ft-grid.single-cur{grid-template-columns:1fr}
      .mfx-ft-col{padding:8px 9px;display:grid;gap:4px;min-width:0;overflow:hidden}
      .mfx-ft-col:first-child{border-left:1.6px solid rgba(251,191,36,.35)}
      .mfx-ft-grid.single-cur .mfx-ft-col:first-child{border-left:none}
      .mfx-ft-row{display:flex;justify-content:space-between;align-items:center;gap:4px;font-size:10px;font-weight:800}
      .mfx-ft-net{margin-top:2px;padding-top:4px;border-top:1.4px dashed rgba(251,191,36,.45);display:flex;justify-content:space-between;align-items:center;gap:4px;font-size:10.5px;font-weight:900}
      .mfx-ft-reval{background:rgba(245,158,11,.15);border-top:1.5px solid rgba(251,191,36,.55);padding:7px 10px;display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap;font-size:10.5px;font-weight:900;color:#fef08a}

      /* HIGH-CONTRAST LIGHT MODE OVERRIDES FOR ALL 6 MODELS */
      html[data-theme-mode="light"] .mfx-card,html[data-mode="light"] .mfx-card,html.light-theme .mfx-card,
      html[data-theme-mode="light"] .mfx-m13-card,html[data-mode="light"] .mfx-m13-card,html.light-theme .mfx-m13-card,
      html[data-theme-mode="light"] .mfx-m15-node,html[data-mode="light"] .mfx-m15-node,html.light-theme .mfx-m15-node{background:#ffffff!important;color:#0f172a!important;border-color:#94a3b8!important}
      html[data-theme-mode="light"] .mfx-crown,html[data-mode="light"] .mfx-crown,html.light-theme .mfx-crown{background:#f1f5f9!important;border-bottom-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mfx-dt-grp,html[data-mode="light"] .mfx-dt-grp,html.light-theme .mfx-dt-grp{color:#0f172a!important}
      html[data-theme-mode="light"] .mfx-ref,html[data-mode="light"] .mfx-ref,html.light-theme .mfx-ref{background:#e0f2fe!important;color:#0369a1!important;border-color:#38bdf8!important}
      html[data-theme-mode="light"] .mfx-fx-badge,html[data-mode="light"] .mfx-fx-badge,html.light-theme .mfx-fx-badge{background:#fef3c7!important;color:#78350f!important;border-color:#d97706!important}
      html[data-theme-mode="light"] .mfx-narrative,html[data-mode="light"] .mfx-narrative,html.light-theme .mfx-narrative{border-bottom-color:#e2e8f0!important}
      html[data-theme-mode="light"] .mfx-parties,html[data-mode="light"] .mfx-parties,html.light-theme .mfx-parties{color:#0369a1!important}
      html[data-theme-mode="light"] .mfx-parties b,html[data-mode="light"] .mfx-parties b,html.light-theme .mfx-parties b,
      html[data-theme-mode="light"] .mfx-desc,html[data-mode="light"] .mfx-desc,html.light-theme .mfx-desc{color:#0f172a!important}
      html[data-theme-mode="light"] .mfx-cr,html[data-mode="light"] .mfx-cr,html.light-theme .mfx-cr{color:#047857!important}
      html[data-theme-mode="light"] .mfx-dr,html[data-mode="light"] .mfx-dr,html.light-theme .mfx-dr{color:#be123c!important}
      html[data-theme-mode="light"] .mfx-bl,html[data-mode="light"] .mfx-bl,html.light-theme .mfx-bl{color:#0c2d6b!important}
      html[data-theme-mode="light"] .mfx-usd,html[data-mode="light"] .mfx-usd,html.light-theme .mfx-usd{color:#0369a1!important}
      html[data-theme-mode="light"] .mfx-m11-col,html[data-mode="light"] .mfx-m11-col,html.light-theme .mfx-m11-col,
      html[data-theme-mode="light"] .mfx-m12-cell,html[data-mode="light"] .mfx-m12-cell,html.light-theme .mfx-m12-cell,
      html[data-theme-mode="light"] .mfx-m13-wings,html[data-mode="light"] .mfx-m13-wings,html.light-theme .mfx-m13-wings,
      html[data-theme-mode="light"] .mfx-m13-wing:first-child,html[data-mode="light"] .mfx-m13-wing:first-child,html.light-theme .mfx-m13-wing:first-child{border-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mfx-m11-col.bal,html[data-mode="light"] .mfx-m11-col.bal,html.light-theme .mfx-m11-col.bal,
      html[data-theme-mode="light"] .mfx-m12-cell.bal,html[data-mode="light"] .mfx-m12-cell.bal,html.light-theme .mfx-m12-cell.bal{background:#eff6ff!important}
      html[data-theme-mode="light"] .mfx-m12-bar,html[data-mode="light"] .mfx-m12-bar,html.light-theme .mfx-m12-bar{background:#e2e8f0!important;border-color:#0284c7!important}
      html[data-theme-mode="light"] .mfx-m12-btn,html[data-mode="light"] .mfx-m12-btn,html.light-theme .mfx-m12-btn{color:#1e293b!important}
      html[data-theme-mode="light"] .mfx-m12-btn.active,html[data-mode="light"] .mfx-m12-btn.active,html.light-theme .mfx-m12-btn.active{color:#ffffff!important}
      html[data-theme-mode="light"] .mfx-m13-box,html[data-mode="light"] .mfx-m13-box,html.light-theme .mfx-m13-box{background:#f8fafc!important;border-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mfx-m13-wbal,html[data-mode="light"] .mfx-m13-wbal,html.light-theme .mfx-m13-wbal{background:#eff6ff!important;border-color:#93c5fd!important}
      html[data-theme-mode="light"] .mfx-m14-wrap,html[data-mode="light"] .mfx-m14-wrap,html.light-theme .mfx-m14-wrap{border-color:#94a3b8!important}
      html[data-theme-mode="light"] .mfx-m14-row,html[data-mode="light"] .mfx-m14-row,html.light-theme .mfx-m14-row{background:#ffffff!important;color:#0f172a!important;border-bottom-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mfx-m14-row:nth-child(even),html[data-mode="light"] .mfx-m14-row:nth-child(even),html.light-theme .mfx-m14-row:nth-child(even){background:#f1f5f9!important}
      html[data-theme-mode="light"] .mfx-m14-cell:last-child,html[data-mode="light"] .mfx-m14-cell:last-child,html.light-theme .mfx-m14-cell:last-child{background:#e0f2fe!important}
      html[data-theme-mode="light"] .mfx-m15-pills,html[data-mode="light"] .mfx-m15-pills,html.light-theme .mfx-m15-pills{background:#f8fafc!important}
      html[data-theme-mode="light"] .mfx-m15-pbox,html[data-mode="light"] .mfx-m15-pbox,html.light-theme .mfx-m15-pbox{background:#ffffff!important;border-color:#cbd5e1!important}
      html[data-theme-mode="light"] .mfx-m15-pbox.bal,html[data-mode="light"] .mfx-m15-pbox.bal,html.light-theme .mfx-m15-pbox.bal{background:#eff6ff!important;border-color:#3b82f6!important}
      html[data-theme-mode="light"] .mfx-footer,html[data-mode="light"] .mfx-footer,html.light-theme .mfx-footer{background:#ffffff!important;color:#0f172a!important;border-color:#08205b!important}
      html[data-theme-mode="light"] .mfx-ft-reval,html[data-mode="light"] .mfx-ft-reval,html.light-theme .mfx-ft-reval{background:#fef3c7!important;color:#78350f!important}
    `;
    document.head.appendChild(s);
  }

  /**
   * Length-aware Auto-Fit class selector so huge figures (millions / billions) never overflow narrow 360px cells.
   */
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
          <span class="mfx-fx-badge">💱 سعر الصرف: ${rateTxt}</span>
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
            <div style="font-size:9.5px;font-weight:900;color:#fde68a">🇸🇩 ملخص المحلي (ج.س)</div>
            <div class="mfx-ft-row"><span>إجمالي له محلي</span>${fitNum(fmtNumSdg(s.totCreditSdg), 'mfx-cr')}</div>
            <div class="mfx-ft-row"><span>إجمالي عليه محلي</span>${fitNum(fmtNumSdg(s.totDebitSdg), 'mfx-dr')}</div>
            <div class="mfx-ft-net"><span>صافي المحلي</span>${fitNum(fmtSignedSdg(s.closeSdg), 'mfx-bl')}</div>
          </div>` : ''}
          ${showUsd ? `<div class="mfx-ft-col">
            <div style="font-size:9.5px;font-weight:900;color:#7dd3fc">🇺🇸 ملخص الأجنبي ($)</div>
            <div class="mfx-ft-row"><span>إجمالي له أجنبي</span>${fitNum('$' + fmtNumUsd(s.totCreditUsd), 'mfx-cr')}</div>
            <div class="mfx-ft-row"><span>إجمالي عليه أجنبي</span>${fitNum('$' + fmtNumUsd(s.totDebitUsd), 'mfx-dr')}</div>
            <div class="mfx-ft-net"><span>صافي الأجنبي</span>${fitNum(fmtSignedUsd(s.closeUsd), 'mfx-usd')}</div>
          </div>` : ''}
        </div>
        <div class="mfx-ft-reval">
          <span>⚖️ فرق تقييم العملة (مقابل سعر ${Math.round(ctx.rate).toLocaleString('en-US')}):</span>
          <span style="font-family:Outfit,Cairo,monospace">${esc(diffLabel)}</span>
        </div>
      </div>`;
  }

  function registerAllSixMobileFxModels() {
    const reg = window.LedgerTemplateRegistry || window.MgMobileLedgerPro2027;
    if (!reg || typeof reg.registerTemplate !== 'function' && typeof reg.register !== 'function') return false;
    injectFxModelsStyles();
    const registerFn = (tpl) => (window.LedgerTemplateRegistry && typeof window.LedgerTemplateRegistry.register === 'function')
      ? window.LedgerTemplateRegistry.register(tpl)
      : window.MgMobileLedgerPro2027.registerTemplate(tpl);

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL (11) — tpl_11: الدمج الطباقي المزدوج بتاج الصرف العلوي
    // ═══════════════════════════════════════════════════════════════════════
    registerFn({
      id: 'tpl_11',
      codeId: 'tpl_11',
      num: 11,
      group: 'mobile_fx',
      icon: '🧱',
      shortName: 'الدمج الطباقي المزدوج',
      name: 'نموذج (11): الدمج الطباقي المزدوج بتاج الصرف العلوي',
      school: 'Stacked Dual-Currency Matrix — 3 أعمدة طباقية للجوال',
      badge: 'طباقي مزدوج',
      subtitle: 'تاج صرف + 3 أعمدة طباقية',
      swatch: ['#0f2042', '#10b981', '#e11d48', '#f59e0b'],
      hasOwnHero: false,
      printTheme: 'royal_navy',
      render(ctx) {
        const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
        const cur = ctx.currency || 'BOTH';
        const showSdg = cur !== 'USD';
        const showUsd = cur !== 'SDG';
        const items = ctx.rows.map((row) => `
          <div class="mfx-card ${row.type === 'opening' ? 'op' : ''}">
            ${renderCrown(row, esc)}
            ${renderNarrative(row, esc, false)}
            <div class="mfx-m11-grid">
              <div class="mfx-m11-col">
                <div class="mfx-m11-chd mfx-cr">له (دائن)</div>
                ${showSdg ? `<div>${fitNum(row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—', 'mfx-cr')}<span class="mfx-m11-sub">محلي</span></div>` : ''}
                ${showUsd ? `<div>${fitNum(row.creditUsd > 0.005 ? ('$' + fmtNumUsd(row.creditUsd)) : '—', 'mfx-usd')}<span class="mfx-m11-sub">أجنبي $</span></div>` : ''}
              </div>
              <div class="mfx-m11-col">
                <div class="mfx-m11-chd mfx-dr">عليه (مدين)</div>
                ${showSdg ? `<div>${fitNum(row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—', 'mfx-dr')}<span class="mfx-m11-sub">محلي</span></div>` : ''}
                ${showUsd ? `<div>${fitNum(row.debitUsd > 0.005 ? ('$' + fmtNumUsd(row.debitUsd)) : '—', 'mfx-usd')}<span class="mfx-m11-sub">أجنبي $</span></div>` : ''}
              </div>
              <div class="mfx-m11-col bal">
                <div class="mfx-m11-chd mfx-bl">الرصيد التراكمي</div>
                ${showSdg ? `<div>${fitNum(fmtSignedSdg(row.runningSdg), 'mfx-bl')}<span class="mfx-m11-sub">رصيد محلي</span></div>` : ''}
                ${showUsd ? `<div>${fitNum(fmtSignedUsd(row.runningUsd), 'mfx-usd')}<span class="mfx-m11-sub">رصيد أجنبي</span></div>` : ''}
              </div>
            </div>
          </div>`).join('');
        return `<div class="mfx-wrap">${items}${renderReconciliationFooter(ctx)}</div>`;
      }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL (12) — tpl_12: الكلاسيكي ذو مبدّل العملة الفوري
    // ═══════════════════════════════════════════════════════════════════════
    registerFn({
      id: 'tpl_12',
      codeId: 'tpl_12',
      num: 12,
      group: 'mobile_fx',
      icon: '🔀',
      shortName: 'الكلاسيكي بمبدّل فوري',
      name: 'التقرير الثاني عشر: الكلاسيكي ذو مبدّل العملة الفوري',
      school: 'Instant Currency-Toggle Classic — قلب فوري (محلي / أجنبي / مزدوج)',
      badge: 'مبدّل عملة فوري',
      subtitle: 'أعمدة واسعة + مبدّل لحظي',
      swatch: ['#0284c7', '#059669', '#f59e0b', '#0f172a'],
      hasOwnHero: false,
      printTheme: 'royal_navy',
      render(ctx) {
        const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
        const m12 = ctx.m12Mode || 'both';
        const toggleBar = `
          <div class="mfx-m12-bar" role="tablist" aria-label="تبديل عملة النموذج الكلاسيكي">
            <button type="button" class="mfx-m12-btn ${m12 === 'local' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setModel12Currency('local')">🇸🇩 المحلي (ج.س)</button>
            <button type="button" class="mfx-m12-btn ${m12 === 'foreign' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setModel12Currency('foreign')">🇺🇸 الأجنبي ($)</button>
            <button type="button" class="mfx-m12-btn ${m12 === 'both' ? 'active' : ''}" onclick="window.MgMobileLedgerPro2027.setModel12Currency('both')">💱 مزدوج</button>
          </div>`;

        const items = ctx.rows.map((row) => {
          const crLocal = row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—';
          const drLocal = row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—';
          const crUsd   = row.creditUsd > 0.005 ? ('$' + fmtNumUsd(row.creditUsd)) : '—';
          const drUsd   = row.debitUsd > 0.005 ? ('$' + fmtNumUsd(row.debitUsd)) : '—';

          const crHtml = m12 === 'local' ? fitNum(crLocal, 'mfx-cr')
            : (m12 === 'foreign' ? fitNum(crUsd, 'mfx-cr') : (fitNum(crLocal, 'mfx-cr') + fitNum(crUsd, 'mfx-usd')));
          const drHtml = m12 === 'local' ? fitNum(drLocal, 'mfx-dr')
            : (m12 === 'foreign' ? fitNum(drUsd, 'mfx-dr') : (fitNum(drLocal, 'mfx-dr') + fitNum(drUsd, 'mfx-usd')));
          const blHtml = m12 === 'local' ? fitNum(fmtSignedSdg(row.runningSdg), 'mfx-bl')
            : (m12 === 'foreign' ? fitNum(fmtSignedUsd(row.runningUsd), 'mfx-usd') : (fitNum(fmtSignedSdg(row.runningSdg), 'mfx-bl') + fitNum(fmtSignedUsd(row.runningUsd), 'mfx-usd')));

          return `
            <div class="mfx-card ${row.type === 'opening' ? 'op' : ''}">
              ${renderCrown(row, esc)}
              ${renderNarrative(row, esc, false)}
              <div class="mfx-m12-cols">
                <div class="mfx-m12-cell"><div class="mfx-m11-chd mfx-cr">له</div>${crHtml}</div>
                <div class="mfx-m12-cell"><div class="mfx-m11-chd mfx-dr">عليه</div>${drHtml}</div>
                <div class="mfx-m12-cell bal"><div class="mfx-m11-chd mfx-bl">الرصيد</div>${blHtml}</div>
              </div>
            </div>`;
        }).join('');
        return `<div class="mfx-wrap">${toggleBar}${items}${renderReconciliationFooter(ctx)}</div>`;
      }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL (13) — tpl_13: بطاقات التدقيق المظللة
    // ═══════════════════════════════════════════════════════════════════════
    registerFn({
      id: 'tpl_13',
      codeId: 'tpl_13',
      num: 13,
      group: 'mobile_fx',
      icon: '🛡️',
      shortName: 'بطاقات التدقيق المظللة',
      name: 'التقرير الثالث عشر: بطاقات التدقيق المظللة (Executive Audit Cards)',
      school: 'Executive Audit Cards — شريط جانبي ملون + جناحا المحلي والأجنبي',
      badge: 'بطاقات تدقيق',
      subtitle: 'شريط ملون + جناحا عملتين',
      swatch: ['#10b981', '#e11d48', '#1e3a8a', '#fbbf24'],
      hasOwnHero: false,
      printTheme: 'royal_navy',
      render(ctx) {
        const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
        const cur = ctx.currency || 'BOTH';
        const showSdg = cur !== 'USD';
        const showUsd = cur !== 'SDG';
        const items = ctx.rows.map((row) => {
          const isDeb = row.debitSdg >= row.creditSdg;
          const cls = row.type === 'opening' ? 'opening' : (isDeb ? 'debit' : 'credit');
          return `
            <div class="mfx-m13-card ${cls}">
              ${renderCrown(row, esc)}
              ${renderNarrative(row, esc, true)}
              <div class="mfx-m13-wings ${showSdg && showUsd ? '' : 'single-cur'}">
                ${showSdg ? `<div class="mfx-m13-wing">
                  <div style="font-size:9.3px;font-weight:900;color:#fbbf24">🇸🇩 العملة المحلية (ج.س)</div>
                  <div class="mfx-m13-wrow"><span class="mfx-cr">له محلي</span>${fitNum(row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—', 'mfx-cr')}</div>
                  <div class="mfx-m13-wrow"><span class="mfx-dr">عليه محلي</span>${fitNum(row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—', 'mfx-dr')}</div>
                  <div class="mfx-m13-wbal"><span style="font-size:8.5px;opacity:.8">الرصيد المحلي</span>${fitNum(fmtSignedSdg(row.runningSdg), 'mfx-bl')}</div>
                </div>` : ''}
                ${showUsd ? `<div class="mfx-m13-wing">
                  <div style="font-size:9.3px;font-weight:900;color:#7dd3fc">🇺🇸 العملة الأجنبية ($)</div>
                  <div class="mfx-m13-wrow"><span class="mfx-cr">له أجنبي</span>${fitNum(row.creditUsd > 0.005 ? ('$' + fmtNumUsd(row.creditUsd)) : '—', 'mfx-cr')}</div>
                  <div class="mfx-m13-wrow"><span class="mfx-dr">عليه أجنبي</span>${fitNum(row.debitUsd > 0.005 ? ('$' + fmtNumUsd(row.debitUsd)) : '—', 'mfx-dr')}</div>
                  <div class="mfx-m13-wbal"><span style="font-size:8.5px;opacity:.8">الرصيد الأجنبي</span>${fitNum(fmtSignedUsd(row.runningUsd), 'mfx-usd')}</div>
                </div>` : ''}
              </div>
            </div>`;
        }).join('');
        return `<div class="mfx-wrap">${items}${renderReconciliationFooter(ctx)}</div>`;
      }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL (14) — tpl_14: جدول الطابقين الزيبرا الاحترافي
    // ═══════════════════════════════════════════════════════════════════════
    registerFn({
      id: 'tpl_14',
      codeId: 'tpl_14',
      num: 14,
      group: 'mobile_fx',
      icon: '🦓',
      shortName: 'الزيبرا المزدوج',
      name: 'التقرير الرابع عشر: جدول الطابقين الزيبرا الاحترافي',
      school: 'Two-Story Zebra ERP Grid — تظليل متناوب + طابق بيان وطابق صفّين رقميين',
      badge: 'زيبرا طابقين',
      subtitle: 'تظليل متناوب + صفّان للعملتين',
      swatch: ['#162a50', '#1e3a8a', '#38bdf8', '#f59e0b'],
      hasOwnHero: false,
      printTheme: 'royal_navy',
      render(ctx) {
        const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
        const cur = ctx.currency || 'BOTH';
        const showSdg = cur !== 'USD';
        const showUsd = cur !== 'SDG';
        const rowsHtml = ctx.rows.map((row) => `
          <div class="mfx-m14-row">
            ${renderCrown(row, esc)}
            ${renderNarrative(row, esc, false)}
            <div class="mfx-m14-f2">
              ${showSdg ? `<div class="mfx-m14-line">
                <div class="mfx-m14-tag" style="color:#fbbf24">ج.س</div>
                <div class="mfx-m14-cell">${fitNum(row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—', 'mfx-cr')}</div>
                <div class="mfx-m14-cell">${fitNum(row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—', 'mfx-dr')}</div>
                <div class="mfx-m14-cell">${fitNum(fmtSignedSdg(row.runningSdg), 'mfx-bl')}</div>
              </div>` : ''}
              ${showUsd ? `<div class="mfx-m14-line">
                <div class="mfx-m14-tag" style="color:#7dd3fc">USD $</div>
                <div class="mfx-m14-cell">${fitNum(row.creditUsd > 0.005 ? ('$' + fmtNumUsd(row.creditUsd)) : '—', 'mfx-cr')}</div>
                <div class="mfx-m14-cell">${fitNum(row.debitUsd > 0.005 ? ('$' + fmtNumUsd(row.debitUsd)) : '—', 'mfx-dr')}</div>
                <div class="mfx-m14-cell">${fitNum(fmtSignedUsd(row.runningUsd), 'mfx-usd')}</div>
              </div>` : ''}
            </div>
          </div>`).join('');

        return `
          <div class="mfx-wrap">
            <div class="mfx-m14-wrap">
              <div class="mfx-m14-headbar"><div>العملة</div><div>له (دائن)</div><div>عليه (مدين)</div><div>الرصيد التراكمي</div></div>
              ${rowsHtml}
            </div>
            ${renderReconciliationFooter(ctx)}
          </div>`;
      }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL (15) — tpl_15: الخط الزمني المصرفي المزدوج
    // ═══════════════════════════════════════════════════════════════════════
    registerFn({
      id: 'tpl_15',
      codeId: 'tpl_15',
      num: 15,
      group: 'mobile_fx',
      icon: '⏱️',
      shortName: 'الخط الزمني المصرفي',
      name: 'التقرير الخامس عشر: الخط الزمني المصرفي المزدوج',
      school: 'Dual-Currency Timeline — مسار زمني متصل لكشف تسلسل الحركات والأرصدة',
      badge: 'خط زمني',
      subtitle: 'مسار زمني + كبسولات حركة ورصيد',
      swatch: ['#38bdf8', '#10b981', '#f59e0b', '#0c172c'],
      hasOwnHero: false,
      printTheme: 'royal_navy',
      render(ctx) {
        const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
        const cur = ctx.currency || 'BOTH';
        const showSdg = cur !== 'USD';
        const showUsd = cur !== 'SDG';
        const nodes = ctx.rows.map((row) => {
          const isDeb = row.debitSdg >= row.creditSdg;
          const cls = row.type === 'opening' ? 'opening' : (isDeb ? 'debit' : 'credit');
          const mvTag = isDeb ? 'عليه (مدين)' : 'له (دائن)';
          const mvSdg = isDeb ? (row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—') : (row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—');
          const mvUsd = isDeb ? (row.debitUsd > 0.005 ? ('$' + fmtNumUsd(row.debitUsd)) : '—') : (row.creditUsd > 0.005 ? ('$' + fmtNumUsd(row.creditUsd)) : '—');
          const mvCls = isDeb ? 'mfx-dr' : 'mfx-cr';
          return `
            <div class="mfx-m15-node ${cls}">
              <span class="mfx-m15-dot"></span>
              ${renderCrown(row, esc)}
              ${renderNarrative(row, esc, false)}
              <div class="mfx-m15-pills">
                <div class="mfx-m15-pbox">
                  <span style="font-size:9px;font-weight:900" class="${mvCls}">${mvTag}</span>
                  ${showSdg ? fitNum(mvSdg + (mvSdg !== '—' ? ' ج.س' : ''), mvCls) : ''}
                  ${showUsd ? fitNum(mvUsd, 'mfx-usd') : ''}
                </div>
                <div class="mfx-m15-pbox bal">
                  <span style="font-size:9px;font-weight:900;color:#fde68a">الرصيد التراكمي</span>
                  ${showSdg ? fitNum(fmtSignedSdg(row.runningSdg) + ' ج.س', 'mfx-bl') : ''}
                  ${showUsd ? fitNum(fmtSignedUsd(row.runningUsd), 'mfx-usd') : ''}
                </div>
              </div>
            </div>`;
        }).join('');
        return `<div class="mfx-wrap"><div class="mfx-m15-wrap">${nodes}</div>${renderReconciliationFooter(ctx)}</div>`;
      }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL (16) — tpl_16: الميزان التنفيذي لتدقيق فروقات الصرف
    // ═══════════════════════════════════════════════════════════════════════
    registerFn({
      id: 'tpl_16',
      codeId: 'tpl_16',
      num: 16,
      group: 'mobile_fx',
      icon: '📐',
      shortName: 'مدقّق فروقات الصرف',
      name: 'التقرير السادس عشر: الميزان التنفيذي لتدقيق فروقات الصرف',
      school: 'Executive FX-Audit Ledger — يعرض فرق سعر صرف كل حركة مقابل اليوم',
      badge: 'تدقيق فروقات $',
      subtitle: 'فرق صرف كل حركة + تقييم ختامي',
      swatch: ['#081938', '#f59e0b', '#34d399', '#fb7185'],
      hasOwnHero: false,
      printTheme: 'royal_gold',
      render(ctx) {
        const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
        const cur = ctx.currency || 'BOTH';
        const showSdg = cur !== 'USD';
        const showUsd = cur !== 'SDG';
        const curRate = ctx.rate;
        const items = ctx.rows.map((row) => {
          const netUsd = row.debitUsd - row.creditUsd;
          const netSdg = row.debitSdg - row.creditSdg;
          const rowReval = Math.round((netUsd * curRate) - netSdg);
          const dCls = rowReval > 50 ? 'pos' : (rowReval < -50 ? 'neg' : 'neu');
          const dTxt = Math.abs(rowReval) >= 50
            ? `فرق تقييم: ${rowReval > 0 ? '+' : '−'}${fmtNumSdg(Math.abs(rowReval))}`
            : 'فرق تقييم: 0';
          const deltaPill = `<span class="mfx-m16-delta ${dCls}">${dTxt}</span>`;

          return `
            <div class="mfx-card ${row.type === 'opening' ? 'op' : ''}" style="border-color:rgba(245,158,11,.55)">
              ${renderCrown(row, esc, deltaPill)}
              ${renderNarrative(row, esc, false)}
              <div class="mfx-m11-grid">
                <div class="mfx-m11-col">
                  <div class="mfx-m11-chd mfx-cr">له</div>
                  ${showSdg ? fitNum(row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—', 'mfx-cr') : ''}
                  ${showUsd ? fitNum(row.creditUsd > 0.005 ? ('$' + fmtNumUsd(row.creditUsd)) : '—', 'mfx-usd') : ''}
                </div>
                <div class="mfx-m11-col">
                  <div class="mfx-m11-chd mfx-dr">عليه</div>
                  ${showSdg ? fitNum(row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—', 'mfx-dr') : ''}
                  ${showUsd ? fitNum(row.debitUsd > 0.005 ? ('$' + fmtNumUsd(row.debitUsd)) : '—', 'mfx-usd') : ''}
                </div>
                <div class="mfx-m11-col bal">
                  <div class="mfx-m11-chd mfx-bl">الرصيد</div>
                  ${showSdg ? fitNum(fmtSignedSdg(row.runningSdg), 'mfx-bl') : ''}
                  ${showUsd ? fitNum(fmtSignedUsd(row.runningUsd), 'mfx-usd') : ''}
                </div>
              </div>
            </div>`;
        }).join('');
        return `<div class="mfx-wrap">${items}${renderReconciliationFooter(ctx)}</div>`;
      }
    });

    return true;
  }

  if (!registerAllSixMobileFxModels()) {
    window.addEventListener('DOMContentLoaded', registerAllSixMobileFxModels, { once: true });
    setTimeout(registerAllSixMobileFxModels, 350);
  }
})();
