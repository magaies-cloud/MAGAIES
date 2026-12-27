/**
 * MAGAIEES ERP 2027 — Royal & Executive General Ledger Template Suite (Models #4 – #10)
 * إضافة 7 نماذج عالمية وملكية بتصميم متجاوب 100% للجوال (بدون قص أو هبوط تحت الشاشة + تباين ناصع في الوضعين النهاري والليلي + دعم تبديل العملة):
 *  4. 👑 الملكي الكحلي الشامل (عليه / له)                — royal_comprehensive
 *  5. 🏆 الملكي بشريط الأرصدة العلوي (4 بطاقات)          — royal_top_balance
 *  6. 🌟 التفصيلي المسلسل (عمود الدولار الذهبي)          — royal_gold_column
 *  7. 🇸🇩 الكشف السوداني الرسمي (شريط الدولار)           — sudan_official
 *  8. 🖤 الأسود والذهبي VIP (الفخامة التنفيذية)          — obsidian_gold_vip
 *  9. 📁 بطاقة التقرير التفصيلي المكدّس                  — royal_stacked_report
 * 10. 🤍 الأبيض فائق الوضوح (تفاصيل دقيقة)              — crystal_clarity_white
 */
(function () {
  function injectRoyalTemplateStyles() {
    if (document.getElementById('mgLedgerRoyalTemplatesCss')) return;
    const s = document.createElement('style');
    s.id = 'mgLedgerRoyalTemplatesCss';
    s.textContent = `
      /* ═══ SHARED ROYAL BANKING SHEET SHELL (ZERO SCROLL-TRAPPING & ZERO CLIPPING) ═══ */
      .mgl-r-sheet{background:#f0f6ff;color:#0b1f4d;border-radius:18px;border:2px solid #1d4ed8;overflow:visible;box-shadow:0 8px 24px rgba(0,0,0,.28);display:flex;flex-direction:column;gap:8px;padding-bottom:10px;width:100%;min-width:0;max-width:100%;box-sizing:border-box}
      .mgl-r-hdr{background:linear-gradient(135deg,#071d54,#0d3b9e 58%,#061844);color:#fff;padding:10px 11px 11px;border-radius:16px 16px 0 0;border-bottom:3px solid #f59e0b;display:flex;align-items:center;justify-content:space-between;gap:8px;position:relative}
      .mgl-r-hdr h4{margin:0;font-size:14px;font-weight:900;color:#fde047;text-shadow:0 1px 4px rgba(0,0,0,.4)}
      .mgl-r-hdr small{display:block;font-size:10px;color:#e2e8f0;font-weight:800;margin-top:1px}
      .mgl-r-pad{padding:0 8px;display:flex;flex-direction:column;gap:7px;width:100%;min-width:0;box-sizing:border-box}
      .mgl-r-pad > *{width:100%;min-width:0;max-width:100%;box-sizing:border-box}
      .mgl-r-datebar{background:#dbeafe;border:1.5px solid #60a5fa;border-radius:11px;padding:6px 9px;display:flex;align-items:center;justify-content:space-between;gap:6px;font-size:10.5px;font-weight:900;color:#0f2a66;flex-wrap:wrap}
      .mgl-r-accbar{background:linear-gradient(135deg,#08205b,#10378f);border:1.5px solid #38bdf8;border-radius:12px;padding:7px 10px;color:#fff;display:flex;align-items:center;justify-content:space-between;gap:6px;font-size:12px;font-weight:900;flex-wrap:wrap}
      .mgl-r-accbar .mgl-r-acnm{color:#fde047}
      .mgl-r-accno{background:linear-gradient(135deg,#facc15,#d97706);color:#091533;padding:2.5px 8px;border-radius:9px;font-size:10px;font-weight:900;font-family:Outfit,monospace;white-space:nowrap}

      /* Responsive Pastel Coded Metric Cards (Zero Number Collision) */
      .mgl-r-g2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px;width:100%;min-width:0}
      .mgl-r-g3{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:5px;width:100%;min-width:0}
      .mgl-r-g4{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:5px;width:100%;min-width:0}
      @media(min-width:460px){.mgl-r-g3{grid-template-columns:repeat(3,minmax(0,1fr))}.mgl-r-g4{grid-template-columns:repeat(4,minmax(0,1fr))}}
      .mgl-r-card{border-radius:12px;padding:7px 8px;display:flex;align-items:center;justify-content:space-between;gap:5px;border:1.6px solid;min-width:0;overflow:hidden}
      .mgl-r-card > div{min-width:0;flex:1}
      .mgl-r-card .mgl-rc-l{font-size:9.6px;font-weight:900;display:block;opacity:.9;line-height:1.25}
      .mgl-r-card .mgl-rc-v{font-size:clamp(10.5px,3.2vw,13.5px);font-weight:900;font-family:Outfit,Cairo,monospace;font-variant-numeric:tabular-nums;line-height:1.2;display:block;word-break:break-word}
      .mgl-r-card.sky{background:linear-gradient(135deg,#e0f2fe,#bfdbfe);border-color:#3b82f6;color:#0c2d6b}
      .mgl-r-card.mint{background:linear-gradient(135deg,#dcfce7,#bbf7d0);border-color:#22c55e;color:#14532d}
      .mgl-r-card.aqua{background:linear-gradient(135deg,#cffafe,#a5f3fc);border-color:#06b6d4;color:#155e75}
      .mgl-r-card.lav{background:linear-gradient(135deg,#f3e8ff,#e9d5ff);border-color:#9333ea;color:#581c87}
      .mgl-r-card.goldcream{background:linear-gradient(135deg,#fef9c3,#fde68a);border-color:#d97706;color:#78350f}
      .mgl-r-card.navy{background:linear-gradient(135deg,#071e54,#0e3588);border-color:#38bdf8;color:#fff}
      .mgl-r-card.navy .mgl-rc-v{color:#fde047}
      .mgl-r-card.indigo{background:linear-gradient(135deg,#1e1b4b,#312e81);border-color:#818cf8;color:#fff}
      .mgl-r-card.indigo .mgl-rc-v{color:#fde047}
      .mgl-r-card.full{grid-column:1 / -1}
      .mgl-r-ico{width:26px;height:26px;border-radius:999px;display:grid;place-items:center;font-size:13px;flex-shrink:0;background:rgba(255,255,255,.45)}
      .mgl-r-card.navy .mgl-r-ico,.mgl-r-card.indigo .mgl-r-ico{background:rgba(255,255,255,.14)}

      /* Royal Table (Smooth Inner Horizontal Scroll, Never Locks Vertical Page Scroll) */
      .mgl-r-secbar{background:linear-gradient(135deg,#08205b,#123ea1);color:#fff;padding:6px 10px;border-radius:12px 12px 0 0;border-top:2.5px solid #f59e0b;font-size:11px;font-weight:900;display:flex;align-items:center;justify-content:space-between;gap:6px}
      .mgl-r-tblwrap{width:100%;max-width:100%;min-width:0;overflow-x:auto;-webkit-overflow-scrolling:touch;touch-action:pan-x pan-y;background:#fff;border:1.5px solid #93c5fd;border-radius:0 0 12px 12px}
      .mgl-r-tbl{width:100%;min-width:560px;border-collapse:collapse;font-size:10.3px;text-align:center;color:#0f172a}
      .mgl-r-tbl.single-cur{min-width:100%}
      .mgl-r-tbl thead th{background:#0b2b74;color:#fff;padding:6px 4px;font-weight:900;border:1px solid #1d4ed8;white-space:nowrap}
      .mgl-r-tbl tbody td{padding:5.5px 4px;border:1px solid #cbd5e1;font-weight:800;font-family:Outfit,Cairo,monospace;font-variant-numeric:tabular-nums;vertical-align:middle}
      .mgl-r-tbl tbody tr:nth-child(even){background:#eff6ff}
      .mgl-r-tbl .td-b{text-align:right;font-family:Cairo,sans-serif;font-weight:900;min-width:105px;white-space:normal;line-height:1.35}
      .mgl-r-tbl .td-dr{color:#be123c;font-weight:900}
      .mgl-r-tbl .td-cr{color:#047857;font-weight:900}
      .mgl-r-tbl .td-fxcol{color:#92400e;font-weight:900}
      .mgl-r-tbl .td-neg{color:#dc2626!important;font-weight:900}
      .mgl-r-tbl .td-pos{color:#0b2b74;font-weight:900}
      .mgl-r-tbl .th-goldcol{background:linear-gradient(180deg,#fde047,#f59e0b)!important;color:#0f172a!important;border-color:#d97706!important}
      .mgl-r-tbl .td-goldcol{background:#fef3c7!important;color:#78350f!important;font-weight:900!important;border-left:1.5px solid #f59e0b!important;border-right:1.5px solid #f59e0b!important}

      /* Clean Balanced Bottom Gold & Navy Totals Ribbon (Zero 5-Col Cramping!) */
      .mgl-r-foot{background:linear-gradient(135deg,#071e54,#0f3485);border:1.8px solid #f59e0b;border-radius:13px;overflow:hidden;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));text-align:center;color:#fff;width:100%;min-width:0}
      .mgl-r-foot.single-cur{grid-template-columns:repeat(3,minmax(0,1fr))}
      .mgl-r-foot > div{padding:6px 5px;border-left:1px solid rgba(255,255,255,.16);border-bottom:1px solid rgba(255,255,255,.14);display:grid;gap:2px;align-content:center;min-width:0}
      .mgl-r-foot small{font-size:8.8px;color:#cbd5e1;font-weight:800}
      .mgl-r-foot b{font-size:clamp(10px,3vw,12px);color:#fde047;font-family:Outfit,monospace;font-variant-numeric:tabular-nums;font-weight:900;word-break:break-word}
      .mgl-r-foot .mgl-rf-gold{grid-column:1 / -1;background:linear-gradient(135deg,#fde047,#f59e0b);color:#091533;border-bottom:none;padding:7px 8px;display:flex;align-items:center;justify-content:space-around;gap:8px;flex-wrap:wrap}
      .mgl-r-foot.single-cur .mgl-rf-gold{grid-column:auto;display:grid}
      .mgl-r-foot .mgl-rf-gold small{color:#1e293b;font-weight:900;font-size:9.3px}
      .mgl-r-foot .mgl-rf-gold b{color:#091533;font-size:clamp(11px,3.2vw,13px)}

      /* Model 5 Top Twin Balance Bars */
      .mgl-r5-bal{border-radius:12px;overflow:hidden;border:1.6px solid #1d4ed8;background:#dbeafe;text-align:center;min-width:0}
      .mgl-r5-bal .top{background:linear-gradient(135deg,#08205b,#123ea1);color:#fff;padding:4px 8px;font-size:10px;font-weight:900;display:flex;align-items:center;justify-content:center;gap:5px}
      .mgl-r5-bal .val{padding:6px;font-size:clamp(12px,3.6vw,15px);font-weight:900;font-family:Outfit,monospace;font-variant-numeric:tabular-nums;color:#091d4f;word-break:break-word}
      .mgl-r5-mini{border-radius:11px;padding:6px 5px;text-align:center;border:1.5px solid;display:grid;gap:2px;min-width:0;overflow:hidden}
      .mgl-r5-mini small{font-size:9px;font-weight:900}
      .mgl-r5-mini b{font-size:clamp(10px,3vw,11.8px);font-family:Outfit,monospace;font-variant-numeric:tabular-nums;font-weight:900;word-break:break-word}

      /* Model 7 Sudan Official FX Ribbon */
      .mgl-r7-fxbar{background:linear-gradient(135deg,#071e54,#11378f);border:1.8px solid #fbbf24;border-radius:13px;padding:7px 11px;display:flex;align-items:center;justify-content:space-between;gap:6px;color:#fff;font-weight:900;font-size:11px;flex-wrap:wrap}
      .mgl-r7-fxbar .rate{font-size:14px;color:#fde047;font-family:Outfit,monospace}

      /* Model 8 Obsidian & Gold VIP Luxury */
      .mgl-vip-sheet{background:radial-gradient(circle at top,#111827,#050811 72%);color:#f8fafc;border-radius:18px;border:2px solid #f59e0b;overflow:visible;box-shadow:0 12px 30px rgba(0,0,0,.55);display:flex;flex-direction:column;gap:8px;padding:10px 9px;width:100%;min-width:0;max-width:100%;box-sizing:border-box}
      .mgl-vip-hdr{display:flex;align-items:center;justify-content:space-between;gap:6px;padding-bottom:6px;border-bottom:1.5px solid rgba(251,191,36,.4)}
      .mgl-vip-hdr h4{margin:0;font-size:14.5px;font-weight:900;color:#fde047}
      .mgl-vip-pill{border:1.5px solid #f59e0b;border-radius:999px;padding:5px 10px;text-align:center;font-size:11px;font-weight:900;color:#fde68a;background:rgba(245,158,11,.08)}
      .mgl-vip-goldbar{background:linear-gradient(135deg,#fde047,#d97706);color:#090d16;border-radius:12px;padding:7px 10px;text-align:center;font-weight:900;display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap;font-size:11.5px}
      .mgl-vip-kvbox{border:1.5px solid rgba(251,191,36,.42);border-radius:13px;overflow:hidden;background:rgba(15,23,42,.82)}
      .mgl-vip-kv{display:grid;grid-template-columns:1fr 1fr;border-bottom:1px solid rgba(251,191,36,.25);padding:6.5px 10px;font-size:11px;font-weight:900;gap:6px;align-items:center}
      .mgl-vip-kv:last-child{border-bottom:none}
      .mgl-vip-kv .v{text-align:left;font-family:Outfit,monospace;font-variant-numeric:tabular-nums;color:#fff;font-size:12px}
      .mgl-vip-balpill{border:1.6px solid #fbbf24;border-radius:999px;padding:6px 11px;display:flex;align-items:center;justify-content:space-between;background:rgba(245,158,11,.1);font-weight:900;font-size:11.2px}
      .mgl-vip-balpill b{color:#fde047;font-family:Outfit,monospace;font-variant-numeric:tabular-nums;font-size:13px}
      .mgl-vip-tblwrap{width:100%;max-width:100%;min-width:0;overflow-x:auto;-webkit-overflow-scrolling:touch;touch-action:pan-x pan-y;border:1.5px solid rgba(251,191,36,.45);border-radius:12px}
      .mgl-vip-tbl{width:100%;min-width:560px;border-collapse:collapse;font-size:10.3px;text-align:center;color:#f8fafc}
      .mgl-vip-tbl.single-cur{min-width:100%}
      .mgl-vip-tbl th{background:#1c1917;color:#fde047;padding:6px 4px;border:1px solid rgba(251,191,36,.45);white-space:nowrap}
      .mgl-vip-tbl td{padding:5.5px 4px;border:1px solid rgba(251,191,36,.22);font-family:Outfit,Cairo,monospace;font-variant-numeric:tabular-nums;font-weight:800}
      .mgl-vip-tbl .fx{background:rgba(245,158,11,.2);color:#fde047;font-weight:900}

      /* Model 9 Stacked Detailed Report + Model 10 Crystal Clarity White */
      .mgl-c10-sheet{background:#ffffff;color:#0f172a;border-radius:18px;border:2px solid #0284c7;overflow:visible;box-shadow:0 8px 24px rgba(15,23,42,.18);display:flex;flex-direction:column;gap:8px;padding-bottom:10px;width:100%;min-width:0;max-width:100%;box-sizing:border-box}
      .mgl-c10-hdr{background:linear-gradient(135deg,#0f4c81,#0284c7);color:#fff;padding:10px 11px;border-radius:16px 16px 0 0;display:flex;align-items:center;justify-content:space-between;gap:8px}
      .mgl-c10-badge{width:36px;height:36px;border-radius:999px;background:#fff;color:#0284c7;display:grid;place-items:center;font-size:17px;box-shadow:0 3px 10px rgba(0,0,0,.2);flex-shrink:0}
      .mgl-c10-dualbar{background:#e0f2fe;border:1.5px solid #38bdf8;border-radius:12px;padding:7px 10px;display:grid;gap:4px}
      .mgl-c10-dualrow{display:flex;align-items:center;justify-content:space-between;font-size:11.8px;font-weight:900;color:#0c4a6e}
      .mgl-c10-dualrow b{font-family:Outfit,monospace;font-variant-numeric:tabular-nums;font-size:13px}
      .mgl-c10-fxfoot{background:linear-gradient(135deg,#08205b,#0d3b9e);color:#fff;border-radius:12px;padding:7px 11px;display:flex;align-items:center;justify-content:space-between;font-weight:900;font-size:11px}
      .mgl-c10-fxfoot b{color:#fde047;font-size:14px;font-family:Outfit,monospace}

      /* Compact Mobile-Friendly Ledger Card List used inside Model 9 */
      .mgl-day-list{display:flex;flex-direction:column;gap:6px;width:100%;min-width:0}
      .mgl-day-item{background:#f8fafc;border:1.4px solid #cbd5e1;border-right:4px solid #0284c7;border-radius:12px;padding:7px 9px;display:grid;gap:4px;color:#0f172a;min-width:0}
      .mgl-day-item.dr{border-right-color:#dc2626}.mgl-day-item.cr{border-right-color:#059669}
      .mgl-day-grid{display:grid;grid-template-columns:1fr 56px 1fr;gap:4px;align-items:center;font-size:10px;font-weight:800;border-top:1px dashed #cbd5e1;padding-top:4px}
      .mgl-day-grid.single-cur{grid-template-columns:1fr auto}
      .mgl-day-fx{background:#fef3c7;color:#92400e;border:1px solid #f59e0b;border-radius:8px;padding:3px 2px;text-align:center;font-family:Outfit,monospace;font-weight:900;font-size:10px}

      /* ═══ BULLETPROOF HIGH-CONTRAST LOCKS (PREVENT LIGHT/DARK THEME LEAKS ON WHITE & ROYAL REPORTS) ═══ */
      #mgLedgerProModal .mgl-r-sheet{background:#f0f6ff!important;color:#0b1f4d!important}
      #mgLedgerProModal .mgl-c10-sheet{background:#ffffff!important;color:#0f172a!important}
      #mgLedgerProModal .mgl-vip-sheet{background:radial-gradient(circle at top,#111827,#050811 72%)!important;color:#f8fafc!important}
      #mgLedgerProModal .mgl-r-hdr,#mgLedgerProModal .mgl-r-hdr *{color:#ffffff!important}
      #mgLedgerProModal .mgl-r-hdr h4{color:#fde047!important}
      #mgLedgerProModal .mgl-r-hdr small{color:#e2e8f0!important}
      #mgLedgerProModal .mgl-r-accbar{color:#ffffff!important}
      #mgLedgerProModal .mgl-r-accbar .mgl-r-acnm{color:#fde047!important}
      #mgLedgerProModal .mgl-r-accno{color:#091533!important}
      #mgLedgerProModal .mgl-r-secbar{color:#ffffff!important}
      #mgLedgerProModal .mgl-r-card.navy,#mgLedgerProModal .mgl-r-card.navy .mgl-rc-l,
      #mgLedgerProModal .mgl-r-card.indigo,#mgLedgerProModal .mgl-r-card.indigo .mgl-rc-l{color:#ffffff!important}
      #mgLedgerProModal .mgl-r-card.navy .mgl-rc-v,#mgLedgerProModal .mgl-r-card.indigo .mgl-rc-v{color:#fde047!important}
      #mgLedgerProModal .mgl-r-tbl thead th{background:#0b2b74!important;color:#ffffff!important}
      #mgLedgerProModal .mgl-r-tbl thead th.th-goldcol{color:#0f172a!important}
      #mgLedgerProModal .mgl-r-tbl tbody td{color:#0f172a!important}
      #mgLedgerProModal .mgl-r-tbl tbody td.td-dr{color:#be123c!important}
      #mgLedgerProModal .mgl-r-tbl tbody td.td-cr{color:#047857!important}
      #mgLedgerProModal .mgl-r-tbl tbody td.td-pos{color:#0b2b74!important}
      #mgLedgerProModal .mgl-r-tbl tbody td.td-neg{color:#dc2626!important}
      #mgLedgerProModal .mgl-r-tbl tbody td.td-fxcol{color:#92400e!important}
      #mgLedgerProModal .mgl-r-foot small{color:#cbd5e1!important}
      #mgLedgerProModal .mgl-r-foot b{color:#fde047!important}
      #mgLedgerProModal .mgl-r-foot .mgl-rf-gold small,#mgLedgerProModal .mgl-r-foot .mgl-rf-gold b{color:#091533!important}
      #mgLedgerProModal .mgl-r5-bal .top{color:#ffffff!important}
      #mgLedgerProModal .mgl-r5-bal .val{color:#091d4f!important}
      #mgLedgerProModal .mgl-r7-fxbar,#mgLedgerProModal .mgl-r7-fxbar span{color:#ffffff!important}
      #mgLedgerProModal .mgl-r7-fxbar .rate{color:#fde047!important}
      #mgLedgerProModal .mgl-c10-hdr,#mgLedgerProModal .mgl-c10-hdr *{color:#ffffff!important}
      #mgLedgerProModal .mgl-c10-hdr .mgl-c10-badge{color:#0284c7!important}
      #mgLedgerProModal .mgl-c10-fxfoot,#mgLedgerProModal .mgl-c10-fxfoot span{color:#ffffff!important}
      #mgLedgerProModal .mgl-c10-fxfoot b{color:#fde047!important}
      #mgLedgerProModal .mgl-vip-hdr h4{color:#fde047!important}
      #mgLedgerProModal .mgl-vip-goldbar,#mgLedgerProModal .mgl-vip-goldbar *{color:#090d16!important}
      #mgLedgerProModal .mgl-vip-kv .v{color:#ffffff!important}
      #mgLedgerProModal .mgl-vip-balpill{color:#f8fafc!important}
      #mgLedgerProModal .mgl-vip-balpill b{color:#fde047!important}
      #mgLedgerProModal .mgl-vip-tbl th{background:#1c1917!important;color:#fde047!important}
      #mgLedgerProModal .mgl-vip-tbl td{color:#f8fafc!important}
      #mgLedgerProModal .mgl-vip-tbl td.td-dr{color:#fb7185!important}
      #mgLedgerProModal .mgl-vip-tbl td.td-cr{color:#34d399!important}
      #mgLedgerProModal .mgl-vip-tbl td.td-bal-s{color:#fde047!important}
      #mgLedgerProModal .mgl-vip-tbl td.td-bal-u{color:#38bdf8!important}
      #mgLedgerProModal .mgl-vip-tbl td.fx{color:#fde047!important}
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

    const renderRoyalTable = (ctx, opts) => {
      const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
      const { showSdg, showUsd, isBoth } = curFlags(ctx);
      const serial = !!opts.serial;
      const goldCol = !!opts.goldCol;
      const labels = opts.formal ? { dL: 'مدين محلي', cL: 'دائن محلي', bL: 'رصيد محلي', dF: 'مدين أجنبي', cF: 'دائن أجنبي', bF: 'رصيد أجنبي' }
        : (opts.shortCols ? { dL: 'عليه م', cL: 'له م', bL: 'رصيد م', dF: 'عليه أ', cF: 'له أ', bF: 'رصيد أ' }
        : { dL: 'عليه محلي', cL: 'له محلي', bL: 'رصيد محلي', dF: 'عليه أجنبي', cF: 'له أجنبي', bF: 'رصيد أجنبي' });

      return `
        <div class="mgl-r-secbar">
          <span>📋 ${esc(opts.title || 'تفاصيل الحركة')}</span>
          <span style="font-size:9.5px;color:#fde68a">${isBoth ? '↔️ اسحب الجدول • ' : ''}${ctx.rows.length} قيد</span>
        </div>
        <div class="mgl-r-tblwrap">
          <table class="mgl-r-tbl ${isBoth ? '' : 'single-cur'}">
            <thead>
              <tr>
                ${serial ? '<th>م</th>' : ''}
                <th>التاريخ</th>
                <th>البيان</th>
                ${showSdg ? `<th>${labels.dL}</th><th>${labels.cL}</th><th>${labels.bL}</th>` : ''}
                ${isBoth ? `<th class="${goldCol ? 'th-goldcol' : ''}">${goldCol ? 'سعر $' : 'سعر الدولار'}</th>` : ''}
                ${showUsd ? `<th>${labels.dF}</th><th>${labels.cF}</th><th>${labels.bF}</th>` : ''}
              </tr>
            </thead>
            <tbody>
              ${ctx.rows.length ? ctx.rows.map((row, idx) => `<tr>
                ${serial ? `<td><b>${idx + 1}</b></td>` : ''}
                <td style="white-space:nowrap">${esc(row.date)}</td>
                <td class="td-b">${esc(row.desc)}${row.ref ? ` <span style="opacity:.65;font-size:9px">#${esc(row.ref)}</span>` : ''}</td>
                ${showSdg ? `<td class="td-dr">${row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—'}</td>
                <td class="td-cr">${row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—'}</td>
                <td class="${row.runningSdg < -0.005 ? 'td-neg' : 'td-pos'}">${fmtSignedSdg(row.runningSdg)}</td>` : ''}
                ${isBoth ? `<td class="${goldCol ? 'td-goldcol' : 'td-fxcol'}">${Math.round(row.rate).toLocaleString('en-US')}</td>` : ''}
                ${showUsd ? `<td class="td-dr">${row.debitUsd > 0.005 ? fmtNumUsd(row.debitUsd) : '—'}</td>
                <td class="td-cr">${row.creditUsd > 0.005 ? fmtNumUsd(row.creditUsd) : '—'}</td>
                <td class="${row.runningUsd < -0.005 ? 'td-neg' : 'td-pos'}">${fmtSignedUsd(row.runningUsd)}</td>` : ''}
              </tr>`).join('') : `<tr><td colspan="10" style="padding:14px;opacity:.75">لا توجد حركات مسجلة في هذه الفترة</td></tr>`}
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

    const tplActions = (accId) => {
      if (window.MgMobileLedgerPro2027 && typeof window.MgMobileLedgerPro2027.actionButtonsHtml === 'function') {
        return window.MgMobileLedgerPro2027.actionButtonsHtml(accId);
      }
      return '';
    };

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL #4: الملكي الكحلي الشامل (عليه / له)
    // ═══════════════════════════════════════════════════════════════════════
    api.registerTemplate({
      id: 'royal_comprehensive',
      icon: '👑',
      shortName: '4. الملكي الكحلي الشامل',
      name: 'التقرير الرابع: الملكي الكحلي الشامل (عليه / له)',
      school: 'المدرسة المصرفية الملكية — 6 بطاقات + جدول متكامل',
      subtitle: 'كحلي وذهبي + بطاقات شاملة',
      swatch: ['#08205b', '#fde047', '#bfdbfe', '#bbf7d0'],
      hasOwnHero: true,
      printTheme: 'royal_navy',
      render(ctx) {
        const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
        const { showSdg, showUsd, isBoth } = curFlags(ctx);
        const { dFrom, dTo } = rangeText(ctx);
        const s = ctx.summary;
        const curLbl = isBoth ? 'جميع العملات' : (showSdg ? 'ج.س (محلي)' : 'USD (دولار)');
        return `
          <div class="mgl-r-sheet">
            <div class="mgl-r-hdr">
              <div><h4>👑 التقرير الملكي الشامل</h4><small>${curLbl} • ${esc(ctx.periodLabel)}</small></div>
              ${tplActions(ctx.acc.id)}
            </div>
            <div class="mgl-r-pad">
              <div class="mgl-r-datebar"><span>📅 من: ${esc(dFrom)}</span><span>⇄</span><span>إلى: ${esc(dTo)}</span></div>
              <div class="mgl-r-accbar"><span>👤 الحساب: <span class="mgl-r-acnm">${esc(ctx.acc.name)}</span></span><span class="mgl-r-accno">${esc(ctx.acc.code)}</span></div>
              <div class="mgl-r-g2">
                ${showSdg ? `
                <div class="mgl-r-card sky"><div><span class="mgl-rc-l">عليه محلي</span><span class="mgl-rc-v">${fmtNumSdg(s.totDebitSdg)}</span></div><span class="mgl-r-ico">🪙</span></div>
                <div class="mgl-r-card mint"><div><span class="mgl-rc-l">له محلي</span><span class="mgl-rc-v">${fmtNumSdg(s.totCreditSdg)}</span></div><span class="mgl-r-ico">💵</span></div>` : ''}
                ${showUsd ? `
                <div class="mgl-r-card aqua"><div><span class="mgl-rc-l">عليه أجنبي</span><span class="mgl-rc-v">$${fmtNumUsd(s.totDebitUsd)}</span></div><span class="mgl-r-ico">💲</span></div>
                <div class="mgl-r-card lav"><div><span class="mgl-rc-l">له أجنبي</span><span class="mgl-rc-v">$${fmtNumUsd(s.totCreditUsd)}</span></div><span class="mgl-r-ico">💲</span></div>` : ''}
                ${showSdg ? `<div class="mgl-r-card navy ${!isBoth ? 'full' : ''}"><div><span class="mgl-rc-l">الرصيد محلي (ج.س)</span><span class="mgl-rc-v">${fmtSignedSdg(ctx.acc.signedSdg)}</span></div><span class="mgl-r-ico">🏛️</span></div>` : ''}
                ${showUsd ? `<div class="mgl-r-card navy ${!isBoth ? 'full' : ''}"><div><span class="mgl-rc-l">الرصيد أجنبي ($)</span><span class="mgl-rc-v">${fmtSignedUsd(ctx.acc.signedUsd)}</span></div><span class="mgl-r-ico">🌐</span></div>` : ''}
              </div>
              <div>${renderRoyalTable(ctx, { title: 'تفاصيل الحركات المالية', serial: false, goldCol: false })}</div>
              ${renderRoyalFooter(ctx, { dL: 'إجمالي عليه محلي', cL: 'إجمالي له محلي', dF: 'إجمالي عليه أجنبي', cF: 'إجمالي له أجنبي' })}
            </div>
          </div>`;
      }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL #5: الملكي بشريط الأرصدة العلوي
    // ═══════════════════════════════════════════════════════════════════════
    api.registerTemplate({
      id: 'royal_top_balance',
      icon: '🏆',
      shortName: '5. الملكي بشريط الأرصدة',
      name: 'التقرير الخامس: الملكي بشريط الأرصدة العلوي',
      school: 'المدرسة الملكية التنفيذية — شريط رصيدين + 4 بطاقات متجاورة',
      subtitle: 'رصيدين علويين + 4 بطاقات',
      swatch: ['#0d3b9e', '#38bdf8', '#fde047', '#dcfce7'],
      hasOwnHero: true,
      printTheme: 'royal_navy',
      render(ctx) {
        const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
        const { showSdg, showUsd, isBoth } = curFlags(ctx);
        const s = ctx.summary;
        return `
          <div class="mgl-r-sheet">
            <div class="mgl-r-hdr">
              <div><h4>🏆 دفتر الأستاذ — الأرصدة العلوية</h4><small>${esc(ctx.periodLabel)}</small></div>
              ${tplActions(ctx.acc.id)}
            </div>
            <div class="mgl-r-pad">
              <div class="mgl-r-accbar">
                <span class="mgl-r-accno">رقم: ${esc(ctx.acc.code)}</span>
                <span>الحساب: <span class="mgl-r-acnm">${esc(ctx.acc.name)}</span></span>
                <span>👤</span>
              </div>
              <div class="${isBoth ? 'mgl-r-g2' : ''}">
                ${showSdg ? `<div class="mgl-r5-bal"><div class="top">🪙 الرصيد محلي (ج.س)</div><div class="val">${fmtSignedSdg(ctx.acc.signedSdg)}</div></div>` : ''}
                ${showUsd ? `<div class="mgl-r5-bal"><div class="top">🌐 الرصيد أجنبي ($)</div><div class="val">${fmtSignedUsd(ctx.acc.signedUsd)}</div></div>` : ''}
              </div>
              <div class="${isBoth ? 'mgl-r-g4' : 'mgl-r-g2'}">
                ${showSdg ? `
                <div class="mgl-r5-mini" style="background:#dcfce7;border-color:#22c55e;color:#14532d"><small>⬆️ له محلي</small><b>${fmtNumSdg(s.totCreditSdg)}</b></div>
                <div class="mgl-r5-mini" style="background:#dbeafe;border-color:#3b82f6;color:#0c2d6b"><small>⬇️ عليه محلي</small><b>${fmtNumSdg(s.totDebitSdg)}</b></div>` : ''}
                ${showUsd ? `
                <div class="mgl-r5-mini" style="background:#f3e8ff;border-color:#9333ea;color:#581c87"><small>⬆️ له أجنبي</small><b>$${fmtNumUsd(s.totCreditUsd)}</b></div>
                <div class="mgl-r5-mini" style="background:#cffafe;border-color:#06b6d4;color:#155e75"><small>⬇️ عليه أجنبي</small><b>$${fmtNumUsd(s.totDebitUsd)}</b></div>` : ''}
              </div>
              <div>${renderRoyalTable(ctx, { title: 'جدول حركات الأستاذ العام', serial: false, goldCol: false })}</div>
              ${renderRoyalFooter(ctx, { dL: 'عليه محلي', cL: 'له محلي', dF: 'عليه أجنبي', cF: 'له أجنبي' })}
            </div>
          </div>`;
      }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL #6: التفصيلي المسلسل — عمود الدولار الذهبي الكامل
    // ═══════════════════════════════════════════════════════════════════════
    api.registerTemplate({
      id: 'royal_gold_column',
      icon: '🌟',
      shortName: '6. التفصيلي (عمود الدولار)',
      name: 'التقرير السادس: التفصيلي المسلسل (عمود الدولار الذهبي)',
      school: 'مدرسة التسلسل الرقمي — بطاقات أرصدة + عمود سعر $ ذهبي',
      subtitle: 'مسلسل + عمود $ ذهبي',
      swatch: ['#071e54', '#f59e0b', '#fef08a', '#312e81'],
      hasOwnHero: true,
      printTheme: 'royal_gold',
      render(ctx) {
        const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
        const { showSdg, showUsd, isBoth } = curFlags(ctx);
        const s = ctx.summary;
        return `
          <div class="mgl-r-sheet">
            <div class="mgl-r-hdr">
              <div><h4>🌟 التفصيلي المسلسل</h4><small>${esc(ctx.acc.name)} • ${esc(ctx.periodLabel)}</small></div>
              ${tplActions(ctx.acc.id)}
            </div>
            <div class="mgl-r-pad">
              <div class="${isBoth ? 'mgl-r-g3' : 'mgl-r-g2'}">
                ${showSdg ? `
                <div class="mgl-r-card sky" style="padding:6px"><div><span class="mgl-rc-l">↓ عليه محلي</span><span class="mgl-rc-v">${fmtNumSdg(s.totDebitSdg)}</span></div></div>
                <div class="mgl-r-card mint" style="padding:6px"><div><span class="mgl-rc-l">↑ له محلي</span><span class="mgl-rc-v">${fmtNumSdg(s.totCreditSdg)}</span></div></div>
                <div class="mgl-r-card navy ${!isBoth ? 'full' : ''}" style="padding:6px"><div><span class="mgl-rc-l">🪙 رصيد محلي</span><span class="mgl-rc-v">${fmtSignedSdg(ctx.acc.signedSdg)}</span></div></div>` : ''}
                ${showUsd ? `
                <div class="mgl-r-card aqua" style="padding:6px"><div><span class="mgl-rc-l">↓ عليه أجنبي</span><span class="mgl-rc-v">$${fmtNumUsd(s.totDebitUsd)}</span></div></div>
                <div class="mgl-r-card lav" style="padding:6px"><div><span class="mgl-rc-l">↑ له أجنبي</span><span class="mgl-rc-v">$${fmtNumUsd(s.totCreditUsd)}</span></div></div>
                <div class="mgl-r-card indigo ${!isBoth ? 'full' : ''}" style="padding:6px"><div><span class="mgl-rc-l">🌐 رصيد أجنبي</span><span class="mgl-rc-v">${fmtSignedUsd(ctx.acc.signedUsd)}</span></div></div>` : ''}
              </div>
              <div>${renderRoyalTable(ctx, { title: 'تفاصيل حركات الفترة (مسلسل 1..N)', serial: true, goldCol: true, shortCols: true })}</div>
              ${renderRoyalFooter(ctx, { dL: 'مدين محلي', cL: 'دائن محلي', dF: 'مدين أجنبي', cF: 'دائن أجنبي' })}
            </div>
          </div>`;
      }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL #7: الكشف السوداني الرسمي — مدين/دائن + شريط الدولار
    // ═══════════════════════════════════════════════════════════════════════
    api.registerTemplate({
      id: 'sudan_official',
      icon: '🇸🇩',
      shortName: '7. الكشف السوداني الرسمي',
      name: 'التقرير السابع: الكشف السوداني الرسمي (شريط الدولار)',
      school: 'المدرسة المصرفية السودانية — مدين/دائن + شريط الدولار البارز',
      subtitle: 'مدين/دائن + شريط الدولار',
      swatch: ['#08205b', '#16a34a', '#fde68a', '#3b82f6'],
      hasOwnHero: true,
      printTheme: 'royal_navy',
      render(ctx) {
        const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
        const { showSdg, showUsd, isBoth } = curFlags(ctx);
        const s = ctx.summary;
        return `
          <div class="mgl-r-sheet">
            <div class="mgl-r-hdr">
              <div><h4>🇸🇩 الكشف السوداني الرسمي</h4><small>الصيغة المحاسبية الرسمية • ${esc(ctx.periodLabel)}</small></div>
              ${tplActions(ctx.acc.id)}
            </div>
            <div class="mgl-r-pad">
              <div class="mgl-r-accbar">
                <span class="mgl-r-accno">حساب #${esc(ctx.acc.code)}</span>
                <span class="mgl-r-acnm">${esc(ctx.acc.name)}</span>
                <span>👤</span>
              </div>
              <div class="mgl-r-g2">
                ${showSdg ? `
                <div class="mgl-r-card sky"><div><span class="mgl-rc-l">مدين محلي</span><span class="mgl-rc-v">${fmtNumSdg(s.totDebitSdg)}</span></div><span class="mgl-r-ico">🪙</span></div>
                <div class="mgl-r-card mint"><div><span class="mgl-rc-l">دائن محلي</span><span class="mgl-rc-v">${fmtNumSdg(s.totCreditSdg)}</span></div><span class="mgl-r-ico">💵</span></div>` : ''}
                ${showUsd ? `
                <div class="mgl-r-card aqua"><div><span class="mgl-rc-l">مدين أجنبي</span><span class="mgl-rc-v">$${fmtNumUsd(s.totDebitUsd)}</span></div><span class="mgl-r-ico">💲</span></div>
                <div class="mgl-r-card lav"><div><span class="mgl-rc-l">دائن أجنبي</span><span class="mgl-rc-v">$${fmtNumUsd(s.totCreditUsd)}</span></div><span class="mgl-r-ico">💲</span></div>` : ''}
                ${showSdg ? `<div class="mgl-r-card sky ${!isBoth ? 'full' : ''}"><div><span class="mgl-rc-l">الرصيد محلي (ج.س)</span><span class="mgl-rc-v">${fmtSignedSdg(ctx.acc.signedSdg)}</span></div><span class="mgl-r-ico">🇸🇩</span></div>` : ''}
                ${showUsd ? `<div class="mgl-r-card goldcream ${!isBoth ? 'full' : ''}"><div><span class="mgl-rc-l">الرصيد أجنبي ($)</span><span class="mgl-rc-v">${fmtSignedUsd(ctx.acc.signedUsd)}</span></div><span class="mgl-r-ico">🌐</span></div>` : ''}
              </div>
              <div class="mgl-r7-fxbar">
                <span>💲 سعر الدولار السائد</span>
                <span class="rate">${Math.round(ctx.rate).toLocaleString('en-US')} ج.س</span>
              </div>
              <div>${renderRoyalTable(ctx, { title: 'تفاصيل الحركات (مدين / دائن)', serial: false, goldCol: true, formal: true })}</div>
            </div>
          </div>`;
      }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL #8: الأسود والذهبي VIP
    // ═══════════════════════════════════════════════════════════════════════
    api.registerTemplate({
      id: 'obsidian_gold_vip',
      icon: '🖤',
      shortName: '8. الأسود والذهبي VIP',
      name: 'التقرير الثامن: الأسود والذهبي VIP (الفخامة التنفيذية)',
      school: 'مدرسة البطاقات السوداء التنفيذية — أسود فحمي وإطار ذهبي',
      subtitle: 'أسود ملكي + إطار ذهبي',
      swatch: ['#050811', '#f59e0b', '#fde047', '#1e293b'],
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
              <div><h4>🖤 التقرير الذهبي VIP</h4><div style="font-size:10px;color:#fcd34d">${esc(ctx.periodLabel)}</div></div>
              ${tplActions(ctx.acc.id)}
            </div>
            <div class="mgl-vip-pill">📅 الفترة: ${esc(dFrom)} ⇄ ${esc(dTo)}</div>
            <div class="mgl-vip-goldbar">
              <span>👤 الحساب: ${esc(ctx.acc.name)}</span>
              <span style="font-family:Outfit,monospace;font-size:11px">#${esc(ctx.acc.code)}</span>
            </div>
            <div class="mgl-vip-kvbox">
              ${showSdg ? `
              <div class="mgl-vip-kv"><span style="color:#fde68a">🪙 مدين محلي</span><span class="v">${fmtNumSdg(s.totDebitSdg)} ج.س</span></div>
              <div class="mgl-vip-kv"><span style="color:#fde68a">🪙 دائن محلي</span><span class="v">${fmtNumSdg(s.totCreditSdg)} ج.س</span></div>` : ''}
              ${showUsd ? `
              <div class="mgl-vip-kv"><span style="color:#7dd3fc">💲 مدين أجنبي</span><span class="v">$${fmtNumUsd(s.totDebitUsd)}</span></div>
              <div class="mgl-vip-kv"><span style="color:#7dd3fc">💲 دائن أجنبي</span><span class="v">$${fmtNumUsd(s.totCreditUsd)}</span></div>` : ''}
            </div>
            ${showSdg ? `<div class="mgl-vip-balpill"><span>🪙 الرصيد محلي</span><b>${fmtSignedSdg(ctx.acc.signedSdg)} ج.س</b></div>` : ''}
            ${showUsd ? `<div class="mgl-vip-balpill"><span>🌐 الرصيد أجنبي</span><b>${fmtSignedUsd(ctx.acc.signedUsd)}</b></div>` : ''}
            <div class="mgl-vip-goldbar">
              <span>💲 سعر الدولار السائد</span>
              <span style="font-family:Outfit,monospace;font-size:14px">${Math.round(ctx.rate).toLocaleString('en-US')} ج.س</span>
            </div>
            <div class="mgl-vip-tblwrap">
              <table class="mgl-vip-tbl ${isBoth ? '' : 'single-cur'}">
                <thead>
                  <tr>
                    <th>التاريخ</th><th>البيان</th>
                    ${showSdg ? '<th>مدين م</th><th>دائن م</th><th>رصيد م</th>' : ''}
                    ${isBoth ? '<th class="fx">سعر $</th>' : ''}
                    ${showUsd ? '<th>مدين أ</th><th>دائن أ</th><th>رصيد أ</th>' : ''}
                  </tr>
                </thead>
                <tbody>
                  ${ctx.rows.length ? ctx.rows.map(row => `<tr>
                    <td style="white-space:nowrap">${esc(row.date)}</td>
                    <td style="text-align:right;font-family:Cairo,sans-serif;min-width:105px;white-space:normal">${esc(row.desc)}</td>
                    ${showSdg ? `<td class="td-dr">${row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—'}</td>
                    <td class="td-cr">${row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—'}</td>
                    <td class="td-bal-s" style="font-weight:900">${fmtSignedSdg(row.runningSdg)}</td>` : ''}
                    ${isBoth ? `<td class="fx">${Math.round(row.rate).toLocaleString('en-US')}</td>` : ''}
                    ${showUsd ? `<td class="td-dr">${row.debitUsd > 0.005 ? fmtNumUsd(row.debitUsd) : '—'}</td>
                    <td class="td-cr">${row.creditUsd > 0.005 ? fmtNumUsd(row.creditUsd) : '—'}</td>
                    <td class="td-bal-u" style="font-weight:900">${fmtSignedUsd(row.runningUsd)}</td>` : ''}
                  </tr>`).join('') : `<tr><td colspan="9" style="padding:14px;opacity:.75">لا توجد حركات مسجلة</td></tr>`}
                </tbody>
              </table>
            </div>
          </div>`;
      }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL #9: بطاقة التقرير التفصيلي المكدّس
    // ═══════════════════════════════════════════════════════════════════════
    api.registerTemplate({
      id: 'royal_stacked_report',
      icon: '📁',
      shortName: '9. التقرير المكدّس',
      name: 'التقرير التاسع: بطاقة التقرير التفصيلي المكدّس',
      school: 'مدرسة الأشرطة المكدّسة للجوال — قراءة فائقة بلا سكرول أفقي',
      subtitle: 'بطاقات يومية بلا سكرول أفقي',
      swatch: ['#071e54', '#38bdf8', '#fde68a', '#dcfce7'],
      hasOwnHero: true,
      printTheme: 'royal_navy',
      render(ctx) {
        const { esc, fmtNumSdg, fmtNumUsd, fmtSignedSdg, fmtSignedUsd } = ctx.h;
        const { showSdg, showUsd, isBoth } = curFlags(ctx);
        const { dFrom, dTo } = rangeText(ctx);
        const s = ctx.summary;
        return `
          <div class="mgl-r-sheet">
            <div class="mgl-r-hdr">
              <div><h4>📁 التقرير التفصيلي المكدّس</h4><small>عرض مكدّس فائق الوضوح للجوال</small></div>
              ${tplActions(ctx.acc.id)}
            </div>
            <div class="mgl-r-pad">
              <div class="mgl-r-datebar"><span>📅 ${esc(dFrom)} ⇄ ${esc(dTo)}</span><span>${ctx.rows.length} حركة</span></div>
              <div class="mgl-r-accbar" style="justify-content:center;flex-direction:column;gap:2px;text-align:center">
                <span style="font-size:10px;color:#cbd5e1">👤 الحساب (${esc(ctx.acc.code)})</span>
                <span class="mgl-r-acnm" style="font-size:13.5px">${esc(ctx.acc.name)}</span>
              </div>
              <div class="mgl-r-g2">
                ${showSdg ? `
                <div class="mgl-r-card sky"><div><span class="mgl-rc-l">مدين محلي</span><span class="mgl-rc-v">${fmtNumSdg(s.totDebitSdg)}</span></div><span class="mgl-r-ico">🪙</span></div>
                <div class="mgl-r-card mint"><div><span class="mgl-rc-l">دائن محلي</span><span class="mgl-rc-v">${fmtNumSdg(s.totCreditSdg)}</span></div><span class="mgl-r-ico">💵</span></div>` : ''}
                ${showUsd ? `
                <div class="mgl-r-card aqua"><div><span class="mgl-rc-l">مدين أجنبي</span><span class="mgl-rc-v">$${fmtNumUsd(s.totDebitUsd)}</span></div><span class="mgl-r-ico">💲</span></div>
                <div class="mgl-r-card lav"><div><span class="mgl-rc-l">دائن أجنبي</span><span class="mgl-rc-v">$${fmtNumUsd(s.totCreditUsd)}</span></div><span class="mgl-r-ico">💲</span></div>` : ''}
              </div>
              ${showSdg ? `<div class="mgl-r-card sky" style="justify-content:center;gap:10px"><span style="font-size:18px">🇸🇩</span><div style="text-align:center;flex:0 1 auto"><span class="mgl-rc-l">الرصيد محلي (ج.س)</span><span class="mgl-rc-v" style="font-size:15px">${fmtSignedSdg(ctx.acc.signedSdg)}</span></div></div>` : ''}
              ${showUsd ? `<div class="mgl-r-card goldcream" style="justify-content:center;gap:10px"><span style="font-size:18px">🌐</span><div style="text-align:center;flex:0 1 auto"><span class="mgl-rc-l">الرصيد أجنبي (USD)</span><span class="mgl-rc-v" style="font-size:15px">${fmtSignedUsd(ctx.acc.signedUsd)}</span></div></div>` : ''}
              <div class="mgl-c10-fxfoot"><span>💲 سعر الدولار اليوم</span><b>${Math.round(ctx.rate).toLocaleString('en-US')} ج.س</b></div>
              <div class="mgl-day-list">
                ${ctx.rows.length ? ctx.rows.map((row) => `
                  <div class="mgl-day-item ${row.debitSdg >= row.creditSdg ? 'dr' : 'cr'}">
                    <div style="display:flex;justify-content:space-between;font-size:10px;color:#475569;font-weight:900">
                      <span>📅 ${esc(row.date)}${row.ref ? ' • #' + esc(row.ref) : ''}</span>
                      <span>${esc(row.typeLabel)}</span>
                    </div>
                    <div style="font-size:11.5px;font-weight:900;color:#0f172a">${esc(row.desc)}</div>
                    <div class="mgl-day-grid ${isBoth ? '' : 'single-cur'}">
                      ${showSdg ? `<div>
                        <div style="color:#be123c">مدين م: <b>${row.debitSdg > 0.005 ? fmtNumSdg(row.debitSdg) : '—'}</b></div>
                        <div style="color:#047857">دائن م: <b>${row.creditSdg > 0.005 ? fmtNumSdg(row.creditSdg) : '—'}</b></div>
                        <div style="color:#0369a1">رصيد م: <b>${fmtSignedSdg(row.runningSdg)}</b></div>
                      </div>` : ''}
                      ${isBoth ? `<div class="mgl-day-fx">💱<br>${Math.round(row.rate).toLocaleString('en-US')}</div>` : ''}
                      ${showUsd ? `<div style="${isBoth ? 'text-align:left' : ''}">
                        <div style="color:#be123c">مدين أ: <b>${row.debitUsd > 0.005 ? ('$' + fmtNumUsd(row.debitUsd)) : '—'}</b></div>
                        <div style="color:#047857">دائن أ: <b>${row.creditUsd > 0.005 ? ('$' + fmtNumUsd(row.creditUsd)) : '—'}</b></div>
                        <div style="color:#0369a1">رصيد أ: <b>${fmtSignedUsd(row.runningUsd)}</b></div>
                      </div>` : ''}
                      ${!isBoth ? `<div class="mgl-day-fx">💱 ${Math.round(row.rate).toLocaleString('en-US')}</div>` : ''}
                    </div>
                  </div>`).join('') : '<div style="text-align:center;padding:16px;color:#475569;font-weight:900">لا توجد حركات في هذه الفترة</div>'}
              </div>
            </div>
          </div>`;
      }
    });

    // ═══════════════════════════════════════════════════════════════════════
    // MODEL #10: الأبيض فائق الوضوح — تفاصيل دقيقة بوضوح أكبر
    // ═══════════════════════════════════════════════════════════════════════
    api.registerTemplate({
      id: 'crystal_clarity_white',
      icon: '🤍',
      shortName: '10. الأبيض فائق الوضوح',
      name: 'التقرير العاشر: الأبيض الفائق الوضوح (تفاصيل دقيقة)',
      school: 'مدرسة القراءة النهارية عالية التباين — أبيض ناصع للأرقام',
      subtitle: 'أبيض نهاري فائق الوضوح',
      swatch: ['#ffffff', '#0284c7', '#bbf7d0', '#08205b'],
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
                  <div style="font-size:14.5px;font-weight:900">التقرير الأبيض فائق الوضوح</div>
                  <div style="font-size:10px;opacity:.92">تفاصيل دقيقة • ${esc(ctx.periodLabel)}</div>
                </div>
              </div>
              ${tplActions(ctx.acc.id)}
            </div>
            <div class="mgl-r-pad">
              <div class="mgl-r-datebar" style="background:#f1f5f9;border-color:#94a3b8;color:#0f172a"><span>📅 ${esc(dFrom)} — ${esc(dTo)}</span><span>#${esc(ctx.acc.code)}</span></div>
              <div class="mgl-r-accbar" style="justify-content:center"><span>👤 <span class="mgl-r-acnm">${esc(ctx.acc.name)}</span></span></div>
              <div class="mgl-r-g2">
                ${showSdg ? `
                <div class="mgl-r-card sky"><div><span class="mgl-rc-l">مدين محلي</span><span class="mgl-rc-v">${fmtNumSdg(s.totDebitSdg)}</span></div><span class="mgl-r-ico">🔵</span></div>
                <div class="mgl-r-card mint"><div><span class="mgl-rc-l">دائن محلي</span><span class="mgl-rc-v">${fmtNumSdg(s.totCreditSdg)}</span></div><span class="mgl-r-ico">🟢</span></div>` : ''}
                ${showUsd ? `
                <div class="mgl-r-card aqua"><div><span class="mgl-rc-l">مدين أجنبي</span><span class="mgl-rc-v">$${fmtNumUsd(s.totDebitUsd)}</span></div><span class="mgl-r-ico">💲</span></div>
                <div class="mgl-r-card lav"><div><span class="mgl-rc-l">دائن أجنبي</span><span class="mgl-rc-v">$${fmtNumUsd(s.totCreditUsd)}</span></div><span class="mgl-r-ico">💲</span></div>` : ''}
              </div>
              <div class="mgl-c10-dualbar">
                ${showSdg ? `<div class="mgl-c10-dualrow"><span>🇸🇩 الرصيد محلي:</span><b>${fmtSignedSdg(ctx.acc.signedSdg)} ج.س</b></div>` : ''}
                ${showUsd ? `<div class="mgl-c10-dualrow" style="${showSdg ? 'border-top:1px dashed #7dd3fc;padding-top:4px' : ''}"><span>🌐 الرصيد أجنبي:</span><b>${fmtSignedUsd(ctx.acc.signedUsd)}</b></div>` : ''}
              </div>
              <div class="mgl-c10-fxfoot"><span>💲 سعر الدولار السائد</span><b>${Math.round(ctx.rate).toLocaleString('en-US')} ج.س</b></div>
              <div>${renderRoyalTable(ctx, { title: 'سجل الحركات التفصيلي فائق الوضوح', serial: true, goldCol: true, formal: true })}</div>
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
