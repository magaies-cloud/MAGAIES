/**
 * MAGAIEES ERP 2027 — Consolidated Executive Royal, VIP & Crystal White Ledger Suite (Models #2, #3, #4)
 * ═══════════════════════════════════════════════════════════════════════════════════════════════════════
 * Professor-Audited Zero-Redundancy Suite (Consolidated from redundant #4/#5/#6/#7/#8/#9/#10):
 *  - Model #2 (tpl_02): 👑 الملكي الكحلي الشامل الموحّد (يدمج أفضل ما في #4 + #5 + #6 + #7)
 *  - Model #3 (tpl_03): 🖤 الأسود والذهبي VIP (الفخامة التنفيذية)
 *  - Model #4 (tpl_04): 🤍 الأبيض النهاري الرسمي فائق الوضوح
 *
 * Strictly WCAG AAA Ultra-High Contrast:
 *  - Contrast locks apply EVERYWHERE (modal, PDF viewer, HD WhatsApp screenshot — NEVER limited to #mgLedgerProModal!)
 *  - ZERO faded text (no opacity < 0.95 on data, headings, dates, or labels)
 *  - Tap-to-Drill-Down on every ledger row
 */
(function () {
  function injectRoyalTemplateStyles() {
    const old = document.getElementById('mgLedgerRoyalTemplatesCss');
    if (old) old.remove();
    const s = document.createElement('style');
    s.id = 'mgLedgerRoyalTemplatesCss';
    s.textContent = `
      /* ═══ ROYAL BANKING SHEET SHELL (ULTRA-HIGH CONTRAST EVERYWHERE) ═══ */
      .mgl-r-sheet{background:#f0f6ff!important;color:#091533!important;border-radius:16px;border:2px solid #1d4ed8;overflow:visible;box-shadow:0 8px 24px rgba(0,0,0,.28);display:flex;flex-direction:column;gap:8px;padding-bottom:10px;width:100%;min-width:0;max-width:100%;box-sizing:border-box}
      .mgl-r-hdr{background:linear-gradient(135deg,#061844,#0d3b9e 58%,#061844)!important;color:#ffffff!important;padding:10px 11px;border-radius:14px 14px 0 0;border-bottom:3px solid #f59e0b;display:flex;align-items:center;justify-content:space-between;gap:8px;position:relative}
      .mgl-r-hdr h4{margin:0;font-size:14px;font-weight:900;color:#fde047!important;text-shadow:0 1px 4px rgba(0,0,0,.45)}
      .mgl-r-hdr small{display:block;font-size:10.5px;color:#f1f5f9!important;font-weight:800;margin-top:2px}
      .mgl-r-pad{padding:0 8px;display:flex;flex-direction:column;gap:7px;width:100%;min-width:0;box-sizing:border-box}
      .mgl-r-pad > *{width:100%;min-width:0;max-width:100%;box-sizing:border-box}
      .mgl-r-datebar{background:#dbeafe!important;border:1.5px solid #2563eb;border-radius:11px;padding:6px 9px;display:flex;align-items:center;justify-content:space-between;gap:6px;font-size:10.8px;font-weight:900;color:#091533!important;flex-wrap:wrap}
      .mgl-r-accbar{background:linear-gradient(135deg,#071d54,#10378f)!important;border:1.5px solid #38bdf8;border-radius:12px;padding:7px 10px;color:#ffffff!important;display:flex;align-items:center;justify-content:space-between;gap:6px;font-size:12.2px;font-weight:900;flex-wrap:wrap}
      .mgl-r-accbar .mgl-r-acnm{color:#fde047!important}
      .mgl-r-accno{background:linear-gradient(135deg,#fde047,#f59e0b)!important;color:#090d16!important;padding:2.5px 8px;border-radius:9px;font-size:10.2px;font-weight:900;font-family:Outfit,monospace;white-space:nowrap}

      /* Twin Top Balance Bars + Coded Metric Cards */
      .mgl-r-g2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px;width:100%;min-width:0}
      .mgl-r-g4{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:5px;width:100%;min-width:0}
      @media(min-width:460px){.mgl-r-g4{grid-template-columns:repeat(4,minmax(0,1fr))}}
      .mgl-r5-bal{border-radius:12px;overflow:hidden;border:1.8px solid #1d4ed8;background:#ffffff!important;text-align:center;min-width:0}
      .mgl-r5-bal .top{background:linear-gradient(135deg,#071e54,#123ea1)!important;color:#ffffff!important;padding:4.5px 8px;font-size:10.2px;font-weight:900;display:flex;align-items:center;justify-content:center;gap:5px}
      .mgl-r5-bal .val{padding:6px;font-size:clamp(12px,3.6vw,15px);font-weight:900;font-family:Outfit,monospace;font-variant-numeric:tabular-nums;color:#091533!important;word-break:break-word}
      .mgl-r-card{border-radius:12px;padding:7px 8px;display:flex;align-items:center;justify-content:space-between;gap:5px;border:1.8px solid;min-width:0;overflow:hidden}
      .mgl-r-card > div{min-width:0;flex:1}
      .mgl-r-card .mgl-rc-l{font-size:10px;font-weight:900;display:block;line-height:1.25}
      .mgl-r-card .mgl-rc-v{font-size:clamp(10.8px,3.2vw,13.5px);font-weight:900;font-family:Outfit,Cairo,monospace;font-variant-numeric:tabular-nums;line-height:1.22;display:block;word-break:break-word}
      .mgl-r-card.sky{background:#e0f2fe!important;border-color:#2563eb!important;color:#091533!important}
      .mgl-r-card.mint{background:#dcfce7!important;border-color:#16a34a!important;color:#052e16!important}
      .mgl-r-card.aqua{background:#cffafe!important;border-color:#0891b2!important;color:#083344!important}
      .mgl-r-card.lav{background:#f3e8ff!important;border-color:#7e22ce!important;color:#3b0764!important}
      .mgl-r-card.goldcream{background:#fef3c7!important;border-color:#d97706!important;color:#451a03!important}
      .mgl-r-card.navy{background:linear-gradient(135deg,#071e54,#0e3588)!important;border-color:#38bdf8!important;color:#ffffff!important}
      .mgl-r-card.navy .mgl-rc-l{color:#f1f5f9!important}
      .mgl-r-card.navy .mgl-rc-v{color:#fde047!important}
      .mgl-r-card.full{grid-column:1 / -1}
      .mgl-r-ico{width:26px;height:26px;border-radius:999px;display:grid;place-items:center;font-size:13px;flex-shrink:0;background:rgba(255,255,255,.7)}
      .mgl-r-card.navy .mgl-r-ico{background:rgba(255,255,255,.16)}
      .mgl-r7-fxbar{background:linear-gradient(135deg,#071e54,#11378f)!important;border:1.8px solid #fbbf24;border-radius:12px;padding:7px 11px;display:flex;align-items:center;justify-content:space-between;gap:6px;color:#ffffff!important;font-weight:900;font-size:11.2px;flex-wrap:wrap}
      .mgl-r7-fxbar .rate{font-size:14px;color:#fde047!important;font-family:Outfit,monospace}

      /* Royal Table (Serial + Gold FX Column + Tap-to-Drill-Down) */
      .mgl-r-secbar{background:linear-gradient(135deg,#08205b,#123ea1)!important;color:#ffffff!important;padding:6.5px 10px;border-radius:12px 12px 0 0;border-top:2.5px solid #f59e0b;font-size:11.2px;font-weight:900;display:flex;align-items:center;justify-content:space-between;gap:6px}
      .mgl-r-tblwrap{width:100%;max-width:100%;min-width:0;overflow-x:auto;-webkit-overflow-scrolling:touch;touch-action:pan-x pan-y;background:#ffffff!important;border:1.8px solid #3b82f6;border-radius:0 0 12px 12px}
      .mgl-r-tbl{width:100%;min-width:560px;border-collapse:collapse;font-size:10.6px;text-align:center;color:#090d16!important}
      .mgl-r-tbl.single-cur{min-width:100%}
      .mgl-r-tbl thead th{background:#08205b!important;color:#ffffff!important;padding:6.5px 4.5px;font-weight:900;border:1px solid #1d4ed8;white-space:nowrap}
      .mgl-r-tbl tbody tr{cursor:pointer}
      .mgl-r-tbl tbody tr:nth-child(odd){background:#ffffff!important}
      .mgl-r-tbl tbody tr:nth-child(even){background:#eff6ff!important}
      .mgl-r-tbl tbody td{padding:6px 4.5px;border:1px solid #cbd5e1;font-weight:900;font-family:Outfit,Cairo,monospace;font-variant-numeric:tabular-nums;vertical-align:middle;color:#090d16!important}
      .mgl-r-tbl .td-b{text-align:right;font-family:Cairo,sans-serif;font-weight:900;min-width:112px;white-space:normal;line-height:1.38;color:#090d16!important}
      .mgl-r-tbl .td-dr{color:#b91c1c!important;font-weight:900}
      .mgl-r-tbl .td-cr{color:#047857!important;font-weight:900}
      .mgl-r-tbl .td-neg{color:#b91c1c!important;font-weight:900}
      .mgl-r-tbl .td-pos{color:#08205b!important;font-weight:900}
      .mgl-r-tbl .th-goldcol{background:linear-gradient(180deg,#fde047,#f59e0b)!important;color:#090d16!important;border-color:#d97706!important}
      .mgl-r-tbl .td-goldcol{background:#fef3c7!important;color:#451a03!important;font-weight:900!important;border-left:1.5px solid #d97706!important;border-right:1.5px solid #d97706!important}

      /* Bottom Gold & Navy Totals Ribbon */
      .mgl-r-foot{background:linear-gradient(135deg,#071e54,#0f3485)!important;border:2px solid #f59e0b;border-radius:13px;overflow:hidden;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));text-align:center;color:#ffffff!important;width:100%;min-width:0}
      .mgl-r-foot.single-cur{grid-template-columns:repeat(3,minmax(0,1fr))}
      .mgl-r-foot > div{padding:6.5px 5px;border-left:1px solid rgba(255,255,255,.2);border-bottom:1px solid rgba(255,255,255,.18);display:grid;gap:2px;align-content:center;min-width:0}
      .mgl-r-foot small{font-size:9.3px;color:#f1f5f9!important;font-weight:900}
      .mgl-r-foot b{font-size:clamp(10.5px,3vw,12.4px);color:#fde047!important;font-family:Outfit,monospace;font-variant-numeric:tabular-nums;font-weight:900;word-break:break-word}
      .mgl-r-foot .mgl-rf-gold{grid-column:1 / -1;background:linear-gradient(135deg,#fde047,#f59e0b)!important;color:#090d16!important;border-bottom:none;padding:7.5px 8px;display:flex;align-items:center;justify-content:space-around;gap:8px;flex-wrap:wrap}
      .mgl-r-foot.single-cur .mgl-rf-gold{grid-column:auto;display:grid}
      .mgl-r-foot .mgl-rf-gold small{color:#090d16!important;font-weight:900;font-size:9.8px}
      .mgl-r-foot .mgl-rf-gold b{color:#090d16!important;font-size:clamp(11.5px,3.2vw,13.5px)}

      /* MODEL #3: Obsidian & Gold VIP Luxury (Crisp White & Gold on Obsidian) */
      .mgl-vip-sheet{background:radial-gradient(circle at top,#111827,#050811 72%)!important;color:#ffffff!important;border-radius:16px;border:2px solid #f59e0b;overflow:visible;box-shadow:0 12px 30px rgba(0,0,0,.55);display:flex;flex-direction:column;gap:8px;padding:10px 9px;width:100%;min-width:0;max-width:100%;box-sizing:border-box}
      .mgl-vip-hdr{display:flex;align-items:center;justify-content:space-between;gap:6px;padding-bottom:6px;border-bottom:1.5px solid rgba(251,191,36,.55)}
      .mgl-vip-hdr h4{margin:0;font-size:14.5px;font-weight:900;color:#fde047!important}
      .mgl-vip-pill{border:1.5px solid #f59e0b;border-radius:999px;padding:5px 10px;text-align:center;font-size:11.2px;font-weight:900;color:#fef08a!important;background:rgba(245,158,11,.14)}
      .mgl-vip-goldbar{background:linear-gradient(135deg,#fde047,#f59e0b)!important;color:#090d16!important;border-radius:12px;padding:7.5px 10px;text-align:center;font-weight:900;display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap;font-size:11.8px}
      .mgl-vip-goldbar *{color:#090d16!important}
      .mgl-vip-kvbox{border:1.5px solid rgba(251,191,36,.55);border-radius:13px;overflow:hidden;background:#0b1222!important}
      .mgl-vip-kv{display:grid;grid-template-columns:1fr 1fr;border-bottom:1px solid rgba(251,191,36,.3);padding:7px 10px;font-size:11.4px;font-weight:900;gap:6px;align-items:center}
      .mgl-vip-kv:last-child{border-bottom:none}
      .mgl-vip-kv .v{text-align:left;font-family:Outfit,monospace;font-variant-numeric:tabular-nums;color:#ffffff!important;font-size:12.4px}
      .mgl-vip-balpill{border:1.8px solid #fbbf24;border-radius:999px;padding:6.5px 11px;display:flex;align-items:center;justify-content:space-between;background:rgba(245,158,11,.16);font-weight:900;font-size:11.6px;color:#ffffff!important}
      .mgl-vip-balpill b{color:#fde047!important;font-family:Outfit,monospace;font-variant-numeric:tabular-nums;font-size:13.5px}
      .mgl-vip-tblwrap{width:100%;max-width:100%;min-width:0;overflow-x:auto;-webkit-overflow-scrolling:touch;touch-action:pan-x pan-y;border:1.8px solid #f59e0b;border-radius:12px;background:#070c18!important}
      .mgl-vip-tbl{width:100%;min-width:560px;border-collapse:collapse;font-size:10.6px;text-align:center;color:#ffffff!important}
      .mgl-vip-tbl.single-cur{min-width:100%}
      .mgl-vip-tbl th{background:#1c1917!important;color:#fde047!important;padding:6.5px 4.5px;border:1px solid rgba(251,191,36,.55);white-space:nowrap;font-weight:900}
      .mgl-vip-tbl tbody tr{cursor:pointer}
      .mgl-vip-tbl tbody tr:nth-child(odd){background:#080e1c!important}
      .mgl-vip-tbl tbody tr:nth-child(even){background:#111b30!important}
      .mgl-vip-tbl td{padding:6px 4.5px;border:1px solid rgba(251,191,36,.28);font-family:Outfit,Cairo,monospace;font-variant-numeric:tabular-nums;font-weight:900;color:#ffffff!important}
      .mgl-vip-tbl td.td-dr{color:#fb7185!important}
      .mgl-vip-tbl td.td-cr{color:#34d399!important}
      .mgl-vip-tbl td.td-bal-s{color:#fde047!important}
      .mgl-vip-tbl td.td-bal-u{color:#38bdf8!important}
      .mgl-vip-tbl td.fx{background:rgba(245,158,11,.24)!important;color:#fde047!important;font-weight:900}

      /* MODEL #4: Crystal Clarity White Daylight Official Sheet */
      .mgl-c10-sheet{background:#ffffff!important;color:#090d16!important;border-radius:16px;border:2px solid #0284c7;overflow:visible;box-shadow:0 8px 24px rgba(15,23,42,.18);display:flex;flex-direction:column;gap:8px;padding-bottom:10px;width:100%;min-width:0;max-width:100%;box-sizing:border-box}
      .mgl-c10-hdr{background:linear-gradient(135deg,#08205b,#0284c7)!important;color:#ffffff!important;padding:10px 11px;border-radius:14px 14px 0 0;display:flex;align-items:center;justify-content:space-between;gap:8px}
      .mgl-c10-hdr *{color:#ffffff!important}
      .mgl-c10-badge{width:36px;height:36px;border-radius:999px;background:#ffffff!important;color:#08205b!important;display:grid;place-items:center;font-size:17px;box-shadow:0 3px 10px rgba(0,0,0,.22);flex-shrink:0}
      .mgl-c10-dualbar{background:#e0f2fe!important;border:1.8px solid #0284c7;border-radius:12px;padding:7.5px 10px;display:grid;gap:4.5px}
      .mgl-c10-dualrow{display:flex;align-items:center;justify-content:space-between;font-size:12px;font-weight:900;color:#091533!important}
      .mgl-c10-dualrow b{font-family:Outfit,monospace;font-variant-numeric:tabular-nums;font-size:13.4px;color:#08205b!important}
      .mgl-c10-fxfoot{background:linear-gradient(135deg,#08205b,#0d3b9e)!important;color:#ffffff!important;border-radius:12px;padding:7.5px 11px;display:flex;align-items:center;justify-content:space-between;font-weight:900;font-size:11.2px}
      .mgl-c10-fxfoot b{color:#fde047!important;font-size:14px;font-family:Outfit,monospace}
    `;
    document.head.appendChild(s);
  }

  function registerAllRoyalTemplates() {
    const api = window.MgMobileLedgerPro2027;
    if (!api || typeof api.registerTemplate !== 'function') return false;
    injectRoyalTemplateStyles();

    const rangeText = (ctx) => {
      const rows = ctx.rows || [];
      const dates = rows.map(r => r.rawDate).filter(d => d && d !== '0000-00-00');
      const dFrom = ctx.dateFrom || dates[0] || new Date().toISOString().slice(0, 10);
      const dTo = ctx.dateTo || dates[dates.length - 1] || new Date().toISOString().slice(0, 10);
      return { dFrom, dTo };
    };

    const curFlags = (ctx) => {
      const c = ctx.currency || 'BOTH';
      return { cur: c, showSdg: c !== 'USD', showUsd: c !== 'SDG', isBoth: c === 'BOTH' };
    };

    const tplActions = (accId) => {
      if (window.MgMobileLedgerPro2027 && typeof window.MgMobileLedgerPro2027.actionButtonsHtml === 'function') {
        return window.MgMobileLedgerPro2027.actionButtonsHtml(accId);
      }
      return '';
    };

    const sealHtml = (ctx) => (typeof ctx.sealFooterHtml === 'function' ? ctx.sealFooterHtml() : '');

    const renderRoyalTable = (ctx, opts) => {
      const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
      const { showSdg, showUsd, isBoth } = curFlags(ctx);
      const labels = opts.formal
        ? { dL: 'مدين محلي', cL: 'دائن محلي', bL: 'رصيد محلي', dF: 'مدين أجنبي', cF: 'دائن أجنبي', bF: 'رصيد أجنبي' }
        : { dL: 'عليه محلي', cL: 'له محلي', bL: 'رصيد محلي', dF: 'عليه أجنبي', cF: 'له أجنبي', bF: 'رصيد أجنبي' };

      return `
        <div class="mgl-r-secbar">
          <span>📋 ${esc(opts.title || 'سجل الحركات التفصيلي (مسلسل 1..N)')}</span>
          <span style="font-size:10px;color:#fde047">${isBoth ? '↔️ اسحب الجدول • ' : ''}${ctx.rows.length} قيد</span>
        </div>
        <div class="mgl-r-tblwrap">
          <table class="mgl-r-tbl ${isBoth ? '' : 'single-cur'}">
            <thead>
              <tr>
                <th>م</th>
                <th>التاريخ</th>
                <th>البيان والمرجع</th>
                ${showSdg ? `<th>${labels.dL}</th><th>${labels.cL}</th><th>${labels.bL}</th>` : ''}
                ${isBoth ? '<th class="th-goldcol">💱 سعر $</th>' : ''}
                ${showUsd ? `<th>${labels.dF}</th><th>${labels.cF}</th><th>${labels.bF}</th>` : ''}
              </tr>
            </thead>
            <tbody>
              ${ctx.rows.length ? ctx.rows.map((row, idx) => `<tr onclick="window.MgMobileLedgerPro2027.openRowDrillDown(${idx})">
                <td><b>${idx + 1}</b></td>
                <td style="white-space:nowrap">${esc(row.date)}</td>
                <td class="td-b">${esc(row.desc)}${row.ref ? ` <span style="color:#0369a1;font-size:9.5px;font-family:Outfit,monospace">#${esc(row.ref)}</span>` : ''}</td>
                ${showSdg ? `<td class="td-dr">${row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—'}</td>
                <td class="td-cr">${row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—'}</td>
                <td class="${row.runningSdg < -0.005 ? 'td-neg' : 'td-pos'}">${fmtSignedSdg(row.runningSdg)}</td>` : ''}
                ${isBoth ? `<td class="td-goldcol">${Math.round(row.rate).toLocaleString('en-US')}</td>` : ''}
                ${showUsd ? `<td class="td-dr">${row.debitUsd > 0.005 ? ('$' + fmtNumUsd(row.debitUsd)) : '—'}</td>
                <td class="td-cr">${row.creditUsd > 0.005 ? ('$' + fmtNumUsd(row.creditUsd)) : '—'}</td>
                <td class="${row.runningUsd < -0.005 ? 'td-neg' : 'td-pos'}">${fmtSignedUsd(row.runningUsd)}</td>` : ''}
              </tr>`).join('') : `<tr><td colspan="10" style="padding:14px;color:#090d16">لا توجد حركات مسجلة في هذه الفترة</td></tr>`}
            </tbody>
          </table>
        </div>`;
    };

    const renderRoyalFooter = (ctx, lbls) => {
      const { fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
      const { showSdg, showUsd, isBoth } = curFlags(ctx);
      const s = ctx.summary;
      if (!isBoth) {
        return `<div class="mgl-r-foot single-cur">
          <div><small>${showSdg ? lbls.dL : lbls.dF}</small><b>${showSdg ? fmtNumSdg(s.totDebitSdg) : ('$' + fmtNumUsd(s.totDebitUsd))}</b></div>
          <div><small>${showSdg ? lbls.cL : lbls.cF}</small><b>${showSdg ? fmtNumSdg(s.totCreditSdg) : ('$' + fmtNumUsd(s.totCreditUsd))}</b></div>
          <div class="mgl-rf-gold"><small>صافي الرصيد</small><b>${showSdg ? fmtSignedSdg(ctx.acc.signedSdg) : fmtSignedUsd(ctx.acc.signedUsd)}</b></div>
        </div>`;
      }
      return `<div class="mgl-r-foot">
        <div><small>${lbls.dL}</small><b>${fmtNumSdg(s.totDebitSdg)}</b></div>
        <div><small>${lbls.cL}</small><b>${fmtNumSdg(s.totCreditSdg)}</b></div>
        <div><small>${lbls.dF}</small><b>$${fmtNumUsd(s.totDebitUsd)}</b></div>
        <div><small>${lbls.cF}</small><b>$${fmtNumUsd(s.totCreditUsd)}</b></div>
        <div class="mgl-rf-gold">
          <div><small>صافي محلي (ج.س)</small><b>${fmtSignedSdg(ctx.acc.signedSdg)}</b></div>
          <div><small>صافي أجنبي ($)</small><b>${fmtSignedUsd(ctx.acc.signedUsd)}</b></div>
        </div>
      </div>`;
    };

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL #2 (tpl_02): الملكي الكحلي الشامل الموحّد (يدمج #4 + #5 + #6 + #7)
    // ═══════════════════════════════════════════════════════════════════════
    api.registerTemplate({
      id: 'royal_comprehensive',
      codeId: 'tpl_02',
      num: 2,
      group: 'core',
      icon: '👑',
      shortName: 'الملكي الكحلي الشامل',
      name: 'التقرير الثاني: الملكي الكحلي الشامل الموحّد (أرصدة علوية + عمود الدولار الذهبي)',
      school: 'المدرسة المصرفية الملكية — يجمع الأرصدة العلوية والتسلسل الرقمي وعمود الدولار الذهبي',
      badge: 'ملكي موحّد',
      subtitle: 'كحلي وذهبي + أرصدة علوية + جدول مسلسل',
      swatch: ['#08205b', '#fde047', '#bfdbfe', '#bbf7d0'],
      hasOwnHero: true,
      printTheme: 'royal_navy',
      render(ctx) {
        const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
        const { showSdg, showUsd, isBoth } = curFlags(ctx);
        const { dFrom, dTo } = rangeText(ctx);
        const s = ctx.summary;
        const curLbl = isBoth ? 'العملتان (ج.س + $)' : (showSdg ? 'ج.س (محلي)' : 'USD (دولار)');
        return `
          <div class="mgl-r-sheet">
            <div class="mgl-r-hdr">
              <div><h4>👑 التقرير الملكي الشامل الموحّد</h4><small>${curLbl} • ${esc(ctx.periodLabel)}</small></div>
              ${tplActions(ctx.acc.id)}
            </div>
            <div class="mgl-r-pad">
              <div class="mgl-r-datebar"><span>📅 من: ${esc(dFrom)} ⇄ إلى: ${esc(dTo)}</span><span>${ctx.rows.length} حركة</span></div>
              <div class="mgl-r-accbar"><span>👤 الحساب: <span class="mgl-r-acnm">${esc(ctx.acc.name)}</span></span><span class="mgl-r-accno">#${esc(ctx.acc.code)}</span></div>
              <div class="${isBoth ? 'mgl-r-g2' : ''}">
                ${showSdg ? `<div class="mgl-r5-bal"><div class="top">🇸🇩 الرصيد المحلي (ج.س)</div><div class="val">${fmtSignedSdg(ctx.acc.signedSdg)} ج.س</div></div>` : ''}
                ${showUsd ? `<div class="mgl-r5-bal"><div class="top">🌐 الرصيد الأجنبي ($)</div><div class="val">${fmtSignedUsd(ctx.acc.signedUsd)}</div></div>` : ''}
              </div>
              <div class="mgl-r-g2">
                ${showSdg ? `
                <div class="mgl-r-card sky"><div><span class="mgl-rc-l">▼ مدين / عليه محلي</span><span class="mgl-rc-v">${fmtNumSdg(s.totDebitSdg)}</span></div><span class="mgl-r-ico">🪙</span></div>
                <div class="mgl-r-card mint"><div><span class="mgl-rc-l">▲ دائن / له محلي</span><span class="mgl-rc-v">${fmtNumSdg(s.totCreditSdg)}</span></div><span class="mgl-r-ico">💵</span></div>` : ''}
                ${showUsd ? `
                <div class="mgl-r-card aqua"><div><span class="mgl-rc-l">▼ مدين / عليه أجنبي</span><span class="mgl-rc-v">$${fmtNumUsd(s.totDebitUsd)}</span></div><span class="mgl-r-ico">💲</span></div>
                <div class="mgl-r-card lav"><div><span class="mgl-rc-l">▲ دائن / له أجنبي</span><span class="mgl-rc-v">$${fmtNumUsd(s.totCreditUsd)}</span></div><span class="mgl-r-ico">💲</span></div>` : ''}
              </div>
              <div class="mgl-r7-fxbar">
                <span>💱 سعر الدولار السائد اليوم</span>
                <span class="rate">${Math.round(ctx.rate).toLocaleString('en-US')} ج.س</span>
              </div>
              <div>${renderRoyalTable(ctx, { title: 'جدول حركات الأستاذ العام (مسلسل + عمود الدولار الذهبي)', formal: false })}</div>
              ${renderRoyalFooter(ctx, { dL: 'إجمالي عليه محلي', cL: 'إجمالي له محلي', dF: 'إجمالي عليه أجنبي', cF: 'إجمالي له أجنبي' })}
              ${sealHtml(ctx)}
            </div>
          </div>`;
      }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL #3 (tpl_03): الأسود والذهبي VIP (الفخامة التنفيذية)
    // ═══════════════════════════════════════════════════════════════════════
    api.registerTemplate({
      id: 'obsidian_gold_vip',
      codeId: 'tpl_03',
      num: 3,
      group: 'core',
      icon: '🖤',
      shortName: 'الأسود والذهبي VIP',
      name: 'التقرير الثالث: الأسود والذهبي VIP (الفخامة التنفيذية)',
      school: 'مدرسة البطاقات السوداء التنفيذية — تباين ناصع مطلق على خلفية فحمية وإطار ذهبي',
      badge: 'VIP تنفيذي',
      subtitle: 'أسود ملكي + نصوص بيضاء وذهبية ناصعة',
      swatch: ['#050811', '#f59e0b', '#fde047', '#34d399'],
      hasOwnHero: true,
      printTheme: 'obsidian_gold',
      render(ctx) {
        const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
        const { showSdg, showUsd, isBoth } = curFlags(ctx);
        const { dFrom, dTo } = rangeText(ctx);
        const s = ctx.summary;
        return `
          <div class="mgl-vip-sheet">
            <div class="mgl-vip-hdr">
              <div><h4>🖤 التقرير الذهبي VIP</h4><div style="font-size:10.5px;color:#fef08a;font-weight:900">${esc(ctx.periodLabel)} • ${ctx.rows.length} حركة</div></div>
              ${tplActions(ctx.acc.id)}
            </div>
            <div class="mgl-vip-pill">📅 الفترة: ${esc(dFrom)} ⇄ ${esc(dTo)}</div>
            <div class="mgl-vip-goldbar">
              <span>👤 الحساب: ${esc(ctx.acc.name)}</span>
              <span style="font-family:Outfit,monospace;font-size:11.5px">#${esc(ctx.acc.code)}</span>
            </div>
            <div class="mgl-vip-kvbox">
              ${showSdg ? `
              <div class="mgl-vip-kv"><span style="color:#fb7185">▼ مدين / عليه محلي</span><span class="v">${fmtNumSdg(s.totDebitSdg)} ج.س</span></div>
              <div class="mgl-vip-kv"><span style="color:#34d399">▲ دائن / له محلي</span><span class="v">${fmtNumSdg(s.totCreditSdg)} ج.س</span></div>` : ''}
              ${showUsd ? `
              <div class="mgl-vip-kv"><span style="color:#fb7185">▼ مدين / عليه أجنبي</span><span class="v">$${fmtNumUsd(s.totDebitUsd)}</span></div>
              <div class="mgl-vip-kv"><span style="color:#34d399">▲ دائن / له أجنبي</span><span class="v">$${fmtNumUsd(s.totCreditUsd)}</span></div>` : ''}
            </div>
            ${showSdg ? `<div class="mgl-vip-balpill"><span>🇸🇩 الرصيد المحلي</span><b>${fmtSignedSdg(ctx.acc.signedSdg)} ج.س</b></div>` : ''}
            ${showUsd ? `<div class="mgl-vip-balpill"><span>🌐 الرصيد الأجنبي</span><b>${fmtSignedUsd(ctx.acc.signedUsd)}</b></div>` : ''}
            <div class="mgl-vip-goldbar">
              <span>💱 سعر الدولار السائد</span>
              <span style="font-family:Outfit,monospace;font-size:14px">${Math.round(ctx.rate).toLocaleString('en-US')} ج.س</span>
            </div>
            <div class="mgl-vip-tblwrap">
              <table class="mgl-vip-tbl ${isBoth ? '' : 'single-cur'}">
                <thead>
                  <tr>
                    <th>م</th><th>التاريخ</th><th>البيان</th>
                    ${showSdg ? '<th>عليه م</th><th>له م</th><th>رصيد م</th>' : ''}
                    ${isBoth ? '<th class="fx">سعر $</th>' : ''}
                    ${showUsd ? '<th>عليه أ</th><th>له أ</th><th>رصيد أ</th>' : ''}
                  </tr>
                </thead>
                <tbody>
                  ${ctx.rows.length ? ctx.rows.map((row, idx) => `<tr onclick="window.MgMobileLedgerPro2027.openRowDrillDown(${idx})">
                    <td>${idx + 1}</td>
                    <td style="white-space:nowrap">${esc(row.date)}</td>
                    <td style="text-align:right;font-family:Cairo,sans-serif;min-width:110px;white-space:normal">${esc(row.desc)}</td>
                    ${showSdg ? `<td class="td-dr">${row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—'}</td>
                    <td class="td-cr">${row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—'}</td>
                    <td class="td-bal-s">${fmtSignedSdg(row.runningSdg)}</td>` : ''}
                    ${isBoth ? `<td class="fx">${Math.round(row.rate).toLocaleString('en-US')}</td>` : ''}
                    ${showUsd ? `<td class="td-dr">${row.debitUsd > 0.005 ? ('$' + fmtNumUsd(row.debitUsd)) : '—'}</td>
                    <td class="td-cr">${row.creditUsd > 0.005 ? ('$' + fmtNumUsd(row.creditUsd)) : '—'}</td>
                    <td class="td-bal-u">${fmtSignedUsd(row.runningUsd)}</td>` : ''}
                  </tr>`).join('') : `<tr><td colspan="10" style="padding:14px;color:#ffffff">لا توجد حركات مسجلة</td></tr>`}
                </tbody>
              </table>
            </div>
            ${sealHtml(ctx)}
          </div>`;
      }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL #4 (tpl_04): الأبيض النهاري الرسمي فائق الوضوح
    // ═══════════════════════════════════════════════════════════════════════
    api.registerTemplate({
      id: 'crystal_clarity_white',
      codeId: 'tpl_04',
      num: 4,
      group: 'core',
      icon: '🤍',
      shortName: 'الأبيض النهاري الرسمي',
      name: 'التقرير الرابع: الأبيض النهاري الرسمي فائق الوضوح',
      school: 'مدرسة الطباعة الرسمية والتدقيق النهاري — أبيض ناصع وتباين حاد للعيون',
      badge: 'أبيض رسمي',
      subtitle: 'أبيض ناصع مثالي للطباعة والعملاء',
      swatch: ['#ffffff', '#08205b', '#0284c7', '#16a34a'],
      hasOwnHero: true,
      printTheme: 'crystal_white',
      render(ctx) {
        const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
        const { showSdg, showUsd } = curFlags(ctx);
        const { dFrom, dTo } = rangeText(ctx);
        const s = ctx.summary;
        return `
          <div class="mgl-c10-sheet">
            <div class="mgl-c10-hdr">
              <div style="display:flex;align-items:center;gap:8px">
                <div class="mgl-c10-badge">🧮</div>
                <div>
                  <div style="font-size:14.2px;font-weight:900">التقرير الأبيض الرسمي فائق الوضوح</div>
                  <div style="font-size:10.4px;font-weight:800">تفاصيل دقيقة • ${esc(ctx.periodLabel)}</div>
                </div>
              </div>
              ${tplActions(ctx.acc.id)}
            </div>
            <div class="mgl-r-pad">
              <div class="mgl-r-datebar" style="background:#f8fafc!important;border-color:#64748b;color:#090d16!important"><span>📅 ${esc(dFrom)} — ${esc(dTo)}</span><span>#${esc(ctx.acc.code)}</span></div>
              <div class="mgl-r-accbar" style="justify-content:center"><span>👤 <span class="mgl-r-acnm">${esc(ctx.acc.name)}</span></span></div>
              <div class="mgl-r-g2">
                ${showSdg ? `
                <div class="mgl-r-card sky"><div><span class="mgl-rc-l">▼ مدين محلي</span><span class="mgl-rc-v">${fmtNumSdg(s.totDebitSdg)}</span></div><span class="mgl-r-ico">🔵</span></div>
                <div class="mgl-r-card mint"><div><span class="mgl-rc-l">▲ دائن محلي</span><span class="mgl-rc-v">${fmtNumSdg(s.totCreditSdg)}</span></div><span class="mgl-r-ico">🟢</span></div>` : ''}
                ${showUsd ? `
                <div class="mgl-r-card aqua"><div><span class="mgl-rc-l">▼ مدين أجنبي</span><span class="mgl-rc-v">$${fmtNumUsd(s.totDebitUsd)}</span></div><span class="mgl-r-ico">💲</span></div>
                <div class="mgl-r-card lav"><div><span class="mgl-rc-l">▲ دائن أجنبي</span><span class="mgl-rc-v">$${fmtNumUsd(s.totCreditUsd)}</span></div><span class="mgl-r-ico">💲</span></div>` : ''}
              </div>
              <div class="mgl-c10-dualbar">
                ${showSdg ? `<div class="mgl-c10-dualrow"><span>🇸🇩 الرصيد المحلي:</span><b>${fmtSignedSdg(ctx.acc.signedSdg)} ج.س</b></div>` : ''}
                ${showUsd ? `<div class="mgl-c10-dualrow" style="${showSdg ? 'border-top:1.5px dashed #0284c7;padding-top:4px' : ''}"><span>🌐 الرصيد الأجنبي:</span><b>${fmtSignedUsd(ctx.acc.signedUsd)}</b></div>` : ''}
              </div>
              <div class="mgl-c10-fxfoot"><span>💱 سعر الدولار السائد</span><b>${Math.round(ctx.rate).toLocaleString('en-US')} ج.س</b></div>
              <div>${renderRoyalTable(ctx, { title: 'سجل الحركات التفصيلي (صيغة الطباعة الرسمية)', formal: true })}</div>
              ${sealHtml(ctx)}
            </div>
          </div>`;
      }
    });

    return true;
  }

  if (!registerAllRoyalTemplates()) {
    window.addEventListener('DOMContentLoaded', registerAllRoyalTemplates, { once: true });
    setTimeout(registerAllRoyalTemplates, 350);
  }
})();
