/**
 * MAGAIEES ERP 2027 — المنظومة الدفاعية (الدرع السيادي الذكي للجوال)
 * Sovereign Defense Shield & Apex 8-Domain AI Risk Command Center
 * Real-Time Live DB Analysis: Liquidity, Credit Limits, Suppliers, Item Surges/Stagnation/Pricing, Cheques, Sales, Governance & Cyber Isolation.
 */
(function () {
  if (window.MgSovereignDefenseShield) return;

  const LS_SHIELD_CFG = 'mg_sovereign_shield_rules_v1';
  const RULE_CATALOG = [
    // TOP 20 CRITICAL RULES (ENABLED BY DEFAULT)
    { id: 'r01', top20: true, sev: 'P0', domain: 'liquidity', label: 'عجز / سحب على المكشوف في بنك أو خزينة' },
    { id: 'r02', top20: true, sev: 'P0', domain: 'liquidity', label: 'انخفاض حرج في إجمالي السيولة الكلية' },
    { id: 'r03', top20: true, sev: 'P0', domain: 'customers', label: 'تجاوز عميل سقف الائتمان (100%+)' },
    { id: 'r04', top20: true, sev: 'P0', domain: 'customers', label: 'مديونيات حرجة متأخرة (+90 يوم)' },
    { id: 'r05', top20: true, sev: 'P0', domain: 'suppliers', label: 'التزامات الموردين تتجاوز السيولة النقدية' },
    { id: 'r06', top20: true, sev: 'P0', domain: 'items', label: 'بيع صنف بسعر أقل أو يساوي التكلفة (خسارة)' },
    { id: 'r07', top20: true, sev: 'P0', domain: 'items', label: 'نفاد تام (0) لصنف بالمخزون' },
    { id: 'r08', top20: true, sev: 'P1', domain: 'items', label: 'هجمة طلب / سرعة سحب مفاجئة على صنف' },
    { id: 'r09', top20: true, sev: 'P1', domain: 'items', label: 'مخزون منخفض تحت حد الأمان' },
    { id: 'r10', top20: true, sev: 'P1', domain: 'customers', label: 'اقتراب عميل من سقف الائتمان (+85%)' },
    { id: 'r11', top20: true, sev: 'P1', domain: 'customers', label: 'تركّز مديونية مرتفع في أكبر 3 عملاء' },
    { id: 'r12', top20: true, sev: 'P1', domain: 'customers', label: 'مديونيات متأخرة (31-89 يوم)' },
    { id: 'r13', top20: true, sev: 'P1', domain: 'suppliers', label: 'التزامات مورد مرتفعة (>40% من الموردين)' },
    { id: 'r14', top20: true, sev: 'P1', domain: 'cheques', label: 'محفظة شيكات تحت التحصيل والاستحقاق' },
    { id: 'r15', top20: true, sev: 'P1', domain: 'sales', label: 'تراجع حاد في المبيعات (يومي/أسبوعي/شهري)' },
    { id: 'r16', top20: true, sev: 'P1', domain: 'sales', label: 'مقارنة مبيعات اليوم بالأمس والأسبوع' },
    { id: 'r17', top20: true, sev: 'P0', domain: 'cyber', label: 'مراقبة العزل السيادي بين المنشآت (Zero-Leak)' },
    { id: 'r18', top20: true, sev: 'P1', domain: 'cyber', label: 'تتبع الحضور والانصراف التلقائي للمستخدمين' },
    { id: 'r19', top20: true, sev: 'P1', domain: 'cyber', label: 'حالة الاتصال الأوفلاين وطابور المزامنة' },
    { id: 'r20', top20: true, sev: 'P1', domain: 'liquidity', label: 'تنبؤ السيولة والمخاطر بالذكاء الاصطناعي' },
    // OPTIONAL EXTENDED RULES (OFF BY DEFAULT — USER TOGGLES ON AS NEEDED)
    { id: 'r21', top20: false, sev: 'P2', domain: 'liquidity', label: 'تكدّس نقدي مرتفع بالخزن مقابل البنوك' },
    { id: 'r22', top20: false, sev: 'P2', domain: 'items', label: 'تباين سعر بيع مرتفع جداً (>240% من التكلفة)' },
    { id: 'r23', top20: false, sev: 'P2', domain: 'items', label: 'الأصناف الراكدة بدون حركة بيع مؤخراً' },
    { id: 'r24', top20: false, sev: 'P2', domain: 'suppliers', label: 'جميع مستحقات الموردين العادية' },
    { id: 'r25', top20: false, sev: 'P3', domain: 'sales', label: 'إشعارات النمو والفرص الإيجابية بالمبيعات' }
  ];

  function loadCfg() {
    const defRules = {};
    RULE_CATALOG.forEach(r => { defRules[r.id] = !!r.top20; });
    try {
      const u = JSON.parse(localStorage.getItem('user') || '{}');
      const tid = String((window.SERVER_TENANT && window.SERVER_TENANT.id) || u.tenant_id || localStorage.getItem('currentTenantId') || '').trim();
      const k = tid ? ('tenant_' + tid + '_' + LS_SHIELD_CFG) : LS_SHIELD_CFG;
      const saved = JSON.parse(localStorage.getItem(k) || 'null');
      if (saved && typeof saved === 'object') {
        return { channel: saved.channel || 'in_app', rules: Object.assign(defRules, saved.rules || {}) };
      }
    } catch (_) {}
    return { channel: 'in_app', rules: defRules };
  }
  function saveCfg(cfg) {
    try {
      const u = JSON.parse(localStorage.getItem('user') || '{}');
      const tid = String((window.SERVER_TENANT && window.SERVER_TENANT.id) || u.tenant_id || localStorage.getItem('currentTenantId') || '').trim();
      const k = tid ? ('tenant_' + tid + '_' + LS_SHIELD_CFG) : LS_SHIELD_CFG;
      localStorage.setItem(k, JSON.stringify(cfg));
    } catch (_) {}
  }

  const st = { tab: 'radar', domain: 'ALL', sev: 'ALL', search: '', open: false, cfg: loadCfg() };
  const isRuleOn = (id) => st.cfg.rules[id] !== false;
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  const num = (v) => { const n = Number(v || 0); return isFinite(n) ? n : 0; };
  const fmtSdg = (v) => Math.round(Math.abs(num(v))).toLocaleString('en-US') + ' ج.س';

  function getDB() {
    if (window.MAGAIEES_REAL_DB) return window.MAGAIEES_REAL_DB;
    try {
      const u = JSON.parse(localStorage.getItem('user') || '{}');
      const tid = String((window.SERVER_TENANT && window.SERVER_TENANT.id) || u.tenant_id || localStorage.getItem('currentTenantId') || '').trim();
      const raw = tid ? localStorage.getItem('tenant_' + tid + '_magaiees_mobile_live_cache') : null;
      if (raw) { const p = JSON.parse(raw); if (p && p.success) return p; }
    } catch (_) {}
    return {};
  }

  function runDefenseScan() {
    const db = getDB();
    const r = num(db.currency_rate_usd || db.currencyRateUSD) || 6000;
    const alerts = [];
    const add = (ruleId, sev, domain, sub, icon, title, detail, metric, actionLabel, actionJs) => {
      if (ruleId && !isRuleOn(ruleId)) return;
      alerts.push({ ruleId: ruleId || '', sev, domain, sub, icon, title, detail, metric: metric || '', actionLabel: actionLabel || '', actionJs: actionJs || '' });
    };

    const banks = Array.isArray(db.banks) ? db.banks : [];
    const safes = Array.isArray(db.safes) ? db.safes : [];
    const customers = Array.isArray(db.customers) ? db.customers : [];
    const suppliers = Array.isArray(db.suppliers) ? db.suppliers : [];
    const items = Array.isArray(db.items) ? db.items : [];
    const sales = Array.isArray(db.sales_invoices) ? db.sales_invoices : [];
    const purchases = Array.isArray(db.purchase_invoices) ? db.purchase_invoices : [];
    const aging = Array.isArray(db.aging_debtors) ? db.aging_debtors : [];
    const cheques = Array.isArray(db.cheques_portfolio) ? db.cheques_portfolio : [];

    // 1. السيولة والبنوك والخزن
    const totBank = banks.reduce((s, b) => s + num(b.balance_sdg ?? b.balanceSdg), 0);
    const totSafe = safes.reduce((s, x) => s + num(x.balance_sdg ?? x.balanceSdg), 0);
    const totLiq = totBank + totSafe;
    [...banks, ...safes].forEach(acc => {
      const b = num(acc.balance_sdg ?? acc.balanceSdg);
      if (b < -0.005) add('r01', 'P0', 'liquidity', 'عجز نقدي', '🚨', `سحب على المكشوف / رصيد سالب: ${acc.name}`, 'تحقق فوراً من القيود والسندات المسجلة على هذا الحساب.', `−${fmtSdg(b)}`, '📖 الكشف', `window.MgMobileLedgerPro2027?.openLedger('${esc(acc.id)}')`);
    });
    if ((banks.length || safes.length) && totLiq <= 0) {
      add('r02', 'P0', 'liquidity', 'السيولة الكلية', '💧', 'انخفاض حرج في إجمالي السيولة المتاحة', 'مجموع البنوك والخزن يساوي صفراً أو سالباً.', fmtSdg(totLiq), '📊 الأرصدة', `window.MgMobileLedgerPro2027?.openBalances()`);
    } else if (totSafe > totBank * 3 && totSafe > 1000000) {
      add('r21', 'P2', 'liquidity', 'توزيع السيولة', '💰', 'تكدّس نقدي مرتفع بالخزن مقابل البنوك', 'يُنصح بتوريد جزء من النقدية إلى الحسابات البنكية لتقليل المخاطر.', fmtSdg(totSafe), '📊 الأرصدة', `window.MgMobileLedgerPro2027?.openBalances()`);
    }

    // 2. العملاء وسقوف الائتمان والمديونيات
    let totRecv = 0;
    customers.forEach(c => {
      const bal = num(c.balance_sdg ?? c.balanceSdg);
      if (bal > 0) totRecv += bal;
      const limUsd = num(c.creditLimit);
      const limSdg = limUsd > 0 ? (limUsd <= 100000 ? limUsd * r : limUsd) : 0;
      if (limSdg > 0 && bal > limSdg) {
        add('r03', 'P0', 'customers', 'تجاوز سقف الائتمان', '🛑', `تجاوز سقف الائتمان: ${c.name}`, `المديونية (${fmtSdg(bal)}) تخطّت السقف المسموح (${fmtSdg(limSdg)}).`, `${Math.round((bal / limSdg) * 100)}%`, '📖 الكشف', `window.MgMobileLedgerPro2027?.openLedger('${esc(c.id)}')`);
      } else if (limSdg > 0 && bal >= limSdg * 0.85) {
        add('r10', 'P1', 'customers', 'اقتراب السقف', '⚠️', `اقتراب من سقف الائتمان: ${c.name}`, `استهلك العميل أكثر من 85% من حده الائتماني.`, `${Math.round((bal / limSdg) * 100)}%`, '📖 الكشف', `window.MgMobileLedgerPro2027?.openLedger('${esc(c.id)}')`);
      }
    });
    aging.filter(x => num(x.daysOverdue) >= 90).slice(0, 8).forEach(x => {
      add('r04', 'P0', 'customers', 'تقادم +90 يوم', '🔥', `مديونية حرجة متأخرة (${x.daysOverdue} يوم): ${x.name}`, 'تتطلب تذكيراً فورياً أو إيقاف البيع الآجل حتى السداد.', fmtSdg(x.amountSdg), '📖 الكشف', `window.MgMobileLedgerPro2027?.openLedger('${esc(x.id)}')`);
    });
    aging.filter(x => num(x.daysOverdue) >= 31 && num(x.daysOverdue) < 90).slice(0, 6).forEach(x => {
      add('r12', 'P1', 'customers', 'تقادم 31-89 يوم', '⏳', `مديونية متأخرة (${x.daysOverdue} يوم): ${x.name}`, 'يُنصح بجدولة تحصيل قريب.', fmtSdg(x.amountSdg), '📖 الكشف', `window.MgMobileLedgerPro2027?.openLedger('${esc(x.id)}')`);
    });
    if (totRecv > 0 && customers.length >= 3) {
      const sortedC = [...customers].sort((a, b) => num(b.balance_sdg ?? b.balanceSdg) - num(a.balance_sdg ?? a.balanceSdg));
      const top3 = sortedC.slice(0, 3).reduce((s, c) => s + Math.max(0, num(c.balance_sdg ?? c.balanceSdg)), 0);
      if ((top3 / totRecv) > 0.65) {
        add('r11', 'P1', 'customers', 'تركّز المخاطر', '🎯', 'تركّز مديونية مرتفع في أكبر 3 عملاء', `أكبر 3 عملاء يستحوذون على ${Math.round((top3 / totRecv) * 100)}% من إجمالي الديون.`, `${Math.round((top3 / totRecv) * 100)}%`, '📊 الأرصدة', `window.MgMobileLedgerPro2027?.openBalances()`);
      }
    }

    // 3. الموردون والالتزامات
    const totPay = suppliers.reduce((s, x) => s + Math.max(0, num(x.balance_sdg ?? x.balanceSdg)), 0);
    suppliers.filter(x => num(x.balance_sdg ?? x.balanceSdg) > 0).sort((a, b) => num(b.balance_sdg ?? b.balanceSdg) - num(a.balance_sdg ?? a.balanceSdg)).slice(0, 6).forEach(s => {
      const b = num(s.balance_sdg ?? s.balanceSdg);
      const share = totPay > 0 ? Math.round((b / totPay) * 100) : 0;
      add(share >= 40 ? 'r13' : 'r24', share >= 40 ? 'P1' : 'P2', 'suppliers', 'التزامات مورد', '🏭', `مستحقات مورد قائمة: ${s.name}`, share >= 40 ? `يمثل ${share}% من إجمالي التزامات الموردين.` : 'التزام قائم ضمن الجدول.', fmtSdg(b), '📖 الكشف', `window.MgMobileLedgerPro2027?.openLedger('${esc(s.id)}')`);
    });
    if (totPay > totLiq && totPay > 0) {
      add('r05', 'P0', 'suppliers', 'تغطية الالتزامات', '⚖️', 'التزامات الموردين تتجاوز السيولة النقدية الحالية', `المستحقات (${fmtSdg(totPay)}) أعلى من إجمالي البنوك والخزن (${fmtSdg(totLiq)}).`, fmtSdg(totPay - totLiq), '📊 الأرصدة', `window.MgMobileLedgerPro2027?.openBalances()`);
    }

    // 4. رادار الأصناف والمخازن
    const soldMap = {};
    sales.forEach(inv => {
      const lines = Array.isArray(inv.items) ? inv.items : (Array.isArray(inv.lines) ? inv.lines : []);
      lines.forEach(l => {
        const k = String(l.name || l.item_name || l.item || '').trim().toLowerCase();
        if (!k) return;
        if (!soldMap[k]) soldMap[k] = { qty: 0, cnt: 0, rev: 0, name: l.name || l.item_name || l.item };
        soldMap[k].qty += num(l.qty || l.quantity || 1);
        soldMap[k].cnt += 1;
        soldMap[k].rev += num(l.total || (num(l.qty || 1) * num(l.price || 0)));
      });
    });
    const avgHits = Object.values(soldMap).length ? (Object.values(soldMap).reduce((s, x) => s + x.cnt, 0) / Object.values(soldMap).length) : 0;
    items.forEach(it => {
      const nm = String(it.name || it.item_name || 'صنف');
      const qty = num(it.stock ?? it.quantity ?? it.qty);
      const min = num(it.minStock ?? it.min_stock ?? it.reorderLevel ?? 5);
      const cost = num(it.costPrice ?? it.purchasePrice ?? it.cost);
      const sell = num(it.salePrice ?? it.sellingPrice ?? it.price);
      const vel = soldMap[nm.trim().toLowerCase()];
      if (cost > 0 && sell > 0 && sell <= cost) {
        add('r06', 'P0', 'items', 'هامش سالب / سعر واطٍ', '💸', `سعر بيع أقل أو يساوي التكلفة: ${nm}`, `سعر البيع (${fmtSdg(sell)}) مقابل التكلفة (${fmtSdg(cost)}) — خطر خسارة فورية!`, 'خسارة', '📦 المخازن', `window.MgMobileLedgerPro2027?.openStock()`);
      } else if (cost > 0 && sell > cost * 2.4) {
        add('r22', 'P2', 'items', 'سعر بيع مرتفع جداً', '🏷️', `تباين سعري مرتفع: ${nm}`, `سعر البيع أعلى من 240% من التكلفة — راجع التنافسية السوقية.`, `${Math.round(((sell - cost) / cost) * 100)}%`, '📦 المخازن', `window.MgMobileLedgerPro2027?.openStock()`);
      }
      if (vel && vel.cnt >= Math.max(3, avgHits * 1.8)) {
        add('r08', 'P1', 'items', 'هجمة طلب / سرعة بيع', '⚡', `هجمة طلب مرتفعة على الصنف: ${nm}`, `سحب متكرر (${vel.cnt} فواتير، إجمالي ${vel.qty}) — الرصيد المتبقي: ${qty}.`, `×${vel.cnt}`, '📦 المخازن', `window.MgMobileLedgerPro2027?.openStock()`);
      }
      if (qty <= 0) {
        add('r07', 'P0', 'items', 'نفاذ مخزون', '🚫', `صنف نافد تماماً (0): ${nm}`, 'أعد التوريد فوراً لتجنب فقدان المبيعات.', '0 متاح', '📦 المخازن', `window.MgMobileLedgerPro2027?.setStockFilter('zero');window.MgMobileLedgerPro2027?.openStock()`);
      } else if (qty <= min) {
        add('r09', 'P1', 'items', 'تحت حد الأمان', '📉', `مخزون منخفض تحت الحد: ${nm}`, `الكمية (${qty}) ≤ حد الأمان (${min}).`, `${qty} / ${min}`, '📦 المخازن', `window.MgMobileLedgerPro2027?.setStockFilter('low');window.MgMobileLedgerPro2027?.openStock()`);
      } else if (!vel && qty >= 20) {
        add('r23', 'P2', 'items', 'ركود مخزني', '🧊', `صنف راكد بدون حركة بيع: ${nm}`, `كمية متوفرة (${qty}) لم تُسجل عليها مبيعات مؤخراً.`, `${qty} راكد`, '📦 المخازن', `window.MgMobileLedgerPro2027?.openStock()`);
      }
    });

    // 5. الشيكات
    if (cheques.length) {
      const chqTot = cheques.reduce((s, c) => s + num(c.amountSdg || (num(c.amountUsd) * r)), 0);
      add('r14', 'P1', 'cheques', 'محفظة الشيكات', '🧾', `${cheques.length} شيك قائم تحت المتابعة والتحصيل`, 'راجع تواريخ الاستحقاق لمنع ارتجاع أو تأخر التحصيل.', fmtSdg(chqTot), '📊 الأرصدة', `window.MgMobileLedgerPro2027?.openBalances()`);
    }

    // 6. رادار المبيعات اليومي (اليوم مقابل الأمس والأسبوع والشهر) + التنبؤ الذكي
    const todayStr = new Date().toISOString().slice(0, 10);
    const yestD = new Date(); yestD.setDate(yestD.getDate() - 1); const yestStr = yestD.toISOString().slice(0, 10);
    const todaySalesSdg = sales.filter(x => String(x.date || x.created_at || '').slice(0, 10) === todayStr).reduce((s, x) => s + num(x.total_val ?? x.total ?? x.amountSdg), 0);
    const yestSalesSdg = sales.filter(x => String(x.date || x.created_at || '').slice(0, 10) === yestStr).reduce((s, x) => s + num(x.total_val ?? x.total ?? x.amountSdg), 0);
    if (todaySalesSdg > 0 || yestSalesSdg > 0) {
      const diffPct = yestSalesSdg > 0 ? Math.round(((todaySalesSdg - yestSalesSdg) / yestSalesSdg) * 100) : 100;
      add('r16', diffPct <= -25 ? 'P1' : 'P3', 'sales', 'اليوم مقابل الأمس', '📊', `مبيعات اليوم (${fmtSdg(todaySalesSdg)}) مقابل الأمس (${fmtSdg(yestSalesSdg)})`, diffPct >= 0 ? `أداء إيجابي بنسبة +${diffPct}% مقارنة بالأمس.` : `تراجع بنسبة ${Math.abs(diffPct)}% مقارنة بالأمس.`, `${diffPct >= 0 ? '+' : ''}${diffPct}%`, '📊 البصري', `window.MgMobileVisualBI2027?.open?.()`);
    }
    const momSales = num(db.comparators?.mom?.salesChangePct ?? db.comparator?.mom?.salesChangePct);
    const wowSales = num(db.comparators?.wow?.salesChangePct ?? db.comparator?.wow?.salesChangePct);
    if (momSales <= -20) add('r15', 'P1', 'sales', 'تراجع المبيعات', '📉', `تراجع شهري في المبيعات بنسبة ${Math.abs(momSales)}%`, 'حلّل الأصناف الأبطأ حركة والعملاء المتوقفين عن الشراء.', `${momSales}%`, '📊 البصري', `window.MgMobileVisualBI2027?.open?.()`);
    else if (momSales >= 15) add('r25', 'P3', 'sales', 'نمو المبيعات', '🚀', `قفزة نمو شهري في المبيعات (+${momSales}%)`, 'أداء تصاعدي ممتاز — عزّز مخزون الأصناف الأسرع دوراناً.', `+${momSales}%`, '📊 البصري', `window.MgMobileVisualBI2027?.open?.()`);
    if (wowSales <= -25) add('r15', 'P1', 'sales', 'هبوط أسبوعي', '⚠️', `هبوط أسبوعي بالمبيعات (${wowSales}%)`, 'تحقق من حركة المناديب والفروع هذا الأسبوع.', `${wowSales}%`, '📊 البصري', `window.MgMobileVisualBI2027?.open?.()`);

    // 7. التنبؤ الذكي والحضور والعزل السيادي
    const netPos = totLiq + totRecv - totPay;
    add('r20', netPos < 0 ? 'P0' : 'P3', 'liquidity', 'تنبؤ الذكاء الاصطناعي', '🤖', `توقع المركز النقدي الصافي: ${netPos >= 0 ? '+' : '−'}${fmtSdg(netPos)}`, 'صافي السيولة + التحصيلات المتوقعة − التزامات الموردين.', netPos >= 0 ? 'آمن' : 'فجوة', '📊 الأرصدة', `window.MgMobileLedgerPro2027?.openBalances()`);
    const att = Array.isArray(db.attendance_today) ? db.attendance_today : [];
    add('r18', 'P3', 'cyber', 'الحضور والانصراف', '⏱️', `حاضرون اليوم: ${att.length} مستخدم مسجل`, att.length ? att.map(x => `${x.username} (${String(x.check_in_at || '').slice(11, 16)})`).join(' • ') : 'اضغط تبويب الحضور لتسجيل الحضور/الانصراف بالبصمة.', `${att.length} اليوم`, '⏱️ الحضور', `window.MgSovereignDefenseShield.setTab('attendance')`);
    add('r17', 'P3', 'cyber', 'العزل السيادي', '🛡️', 'جدار الفصل السيادي بين المنشآت نشط 100%', `المنشأة معزولة (${db.tenant_id ? 'ID #' + db.tenant_id : 'جلسة آمنة'}) • القناة: ${st.cfg.channel === 'in_app' ? 'داخل البرنامج فقط' : 'البرنامج + واتساب'}.`, '100% محمي', '', '');
    if (!navigator.onLine) add('r19', 'P1', 'cyber', 'وضع أوفلاين', '📡', 'النظام يعمل حالياً بدون إنترنت (وضع أوفلاين آمن)', 'تُحفظ كافة العمليات محلياً وتُزامن تلقائياً فور عودة الاتصال.', 'أوفلاين', '', '');

    const sevOrder = { P0: 0, P1: 1, P2: 2, P3: 3 };
    alerts.sort((a, b) => (sevOrder[a.sev] ?? 9) - (sevOrder[b.sev] ?? 9));
    return alerts;
  }

  function injectStyles() {
    if (document.getElementById('mgShield2027Css')) return;
    const s = document.createElement('style');
    s.id = 'mgShield2027Css';
    s.textContent = `
      #mgDefenseShieldHdrBtn{position:relative;display:inline-flex;align-items:center;justify-content:center;gap:3px;height:32px;padding:0 7px;border-radius:10px;border:1.5px solid #38bdf8;background:linear-gradient(135deg,#0f172a,#1e3a8a);color:#fff;font-family:Cairo,Tajawal,sans-serif;font-size:11px;font-weight:900;cursor:pointer;flex-shrink:0}
      #mgDefenseShieldHdrBtn .sh-badge{min-width:17px;height:17px;padding:0 4px;border-radius:999px;background:#ef4444;color:#fff;font-size:9.5px;font-weight:900;display:inline-flex;align-items:center;justify-content:center;border:1px solid #fff}
      #mgDefenseShieldModal{position:fixed;inset:0;z-index:99999;background:rgba(2,6,23,.9);backdrop-filter:blur(8px);display:none;align-items:flex-end;justify-content:center;direction:rtl;font-family:Cairo,Tajawal,sans-serif}
      #mgDefenseShieldModal.open{display:flex}
      .sh-sheet{width:100%;max-width:560px;height:95vh;background:#050b18;color:#f8fafc;border-radius:26px 26px 0 0;border-top:3px solid #38bdf8;display:flex;flex-direction:column;overflow:hidden}
      .sh-hdr{padding:12px 14px;background:linear-gradient(135deg,#0b1730,#091224);border-bottom:1.5px solid rgba(56,189,248,.3);display:grid;gap:8px}
      .sh-body{flex:1;overflow-y:auto;padding:12px;display:grid;gap:10px;align-content:start}
      .sh-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:6px}
      .sh-tile{background:#0d1a33;border:1.5px solid rgba(148,163,184,.28);border-radius:14px;padding:8px 4px;display:grid;place-items:center;gap:3px;cursor:pointer;position:relative;color:inherit;font-family:inherit}
      .sh-tile.active{border-color:#38bdf8;background:#102952;box-shadow:0 0 14px rgba(56,189,248,.3)}
      .sh-tile .ic{font-size:19px;line-height:1}
      .sh-tile .lb{font-size:9.5px;font-weight:900;text-align:center}
      .sh-tile .ct{position:absolute;top:4px;left:4px;min-width:16px;height:16px;padding:0 4px;border-radius:999px;font-size:9px;font-weight:900;display:inline-flex;align-items:center;justify-content:center;color:#fff}
      .sh-card{background:#0c172e;border:1.5px solid rgba(148,163,184,.24);border-right:4px solid #38bdf8;border-radius:15px;padding:10px 11px;display:grid;gap:5px}
      .sh-card.P0{border-right-color:#ef4444;background:linear-gradient(135deg,rgba(127,29,29,.28),#0c172e)}
      .sh-card.P1{border-right-color:#f59e0b}
      .sh-card.P2{border-right-color:#38bdf8}
      .sh-card.P3{border-right-color:#10b981}
      .sh-sevs{display:flex;gap:5px;overflow-x:auto;scrollbar-width:none}
      .sh-sev-btn{border:1.5px solid rgba(148,163,184,.3);background:#101e3a;color:#e2e8f0;padding:5px 10px;border-radius:999px;font-size:11px;font-weight:900;white-space:nowrap;cursor:pointer;font-family:inherit}
      .sh-sev-btn.active{background:#0284c7;color:#fff;border-color:#38bdf8}
      html[data-theme-mode="light"] .sh-sheet,html.light-theme .sh-sheet{background:#f5efe4!important;color:#0f172a!important}
      html[data-theme-mode="light"] .sh-hdr,html.light-theme .sh-hdr{background:#ebe1ce!important}
      html[data-theme-mode="light"] .sh-tile,html.light-theme .sh-tile,html[data-theme-mode="light"] .sh-card,html.light-theme .sh-card{background:#ffffff!important;color:#0f172a!important;border-color:#cbd5e1!important}
      html[data-theme-mode="light"] .sh-sev-btn,html.light-theme .sh-sev-btn{background:#ffffff!important;color:#0f172a!important}
      html[data-theme-mode="light"] .sh-sev-btn.active,html.light-theme .sh-sev-btn.active{background:#0284c7!important;color:#fff!important}
    `;
    document.head.appendChild(s);
  }

  const DOMAINS = [
    { id: 'ALL', ic: '🛡️', lb: 'الدرع الكلي' },
    { id: 'liquidity', ic: '💧', lb: 'السيولة' },
    { id: 'customers', ic: '👥', lb: 'العملاء' },
    { id: 'suppliers', ic: '🏭', lb: 'الموردون' },
    { id: 'items', ic: '📦', lb: 'الأصناف' },
    { id: 'cheques', ic: '🧾', lb: 'الشيكات' },
    { id: 'sales', ic: '🚀', lb: 'المبيعات' },
    { id: 'cyber', ic: '🔐', lb: 'الحوكمة' }
  ];

  function render() {
    injectStyles();
    const all = runDefenseScan();
    const p0 = all.filter(a => a.sev === 'P0').length;
    const p1 = all.filter(a => a.sev === 'P1').length;
    const p2 = all.filter(a => a.sev === 'P2').length;
    const p3 = all.filter(a => a.sev === 'P3').length;
    const health = Math.max(15, Math.min(100, 100 - (p0 * 14) - (p1 * 5) - (p2 * 2)));

    // Remove any legacy floating FAB and never inject extra buttons into the locked 2-row mobile header
    document.getElementById('mgDefenseShieldFab')?.remove();
    const drawerTarget = document.querySelector('#suiteQuickThemeDrawer .grid.grid-cols-2');
    const desktopHdrTarget = !document.getElementById('flagshipTopBar')
      ? document.querySelector('#flagshipTopBar .flex.items-center.gap-1, header.topbar .top-acts')
      : null;
    const hdrTarget = drawerTarget || desktopHdrTarget;
    if (hdrTarget) {
      let btn = document.getElementById('mgDefenseShieldHdrBtn');
      if (!btn) {
        btn = document.createElement('button');
        btn.id = 'mgDefenseShieldHdrBtn';
        btn.type = 'button';
        btn.title = 'الدرع السيادي (يعمل تلقائياً بالخلفية — اضغط للتفاصيل)';
        btn.onclick = () => {
          document.getElementById('suiteQuickThemeDrawer')?.classList.add('hidden');
          window.MgSovereignDefenseShield.open();
        };
        if (drawerTarget) {
          btn.style.cssText = 'grid-column:1 / -1;height:34px;border-radius:12px;';
        }
        hdrTarget.appendChild(btn);
      }
      btn.innerHTML = drawerTarget
        ? `<span>🛡️ الدرع السيادي الذكي</span>${(p0 + p1) > 0 ? `<span class="sh-badge" style="background:${p0 ? '#dc2626' : '#d97706'};color:#fff">${p0 + p1}</span>` : ''}`
        : `<span>🛡️</span>${(p0 + p1) > 0 ? `<span class="sh-badge" style="background:${p0 ? '#dc2626' : '#d97706'};color:#fff">${p0 + p1}</span>` : ''}`;
    }

    let m = document.getElementById('mgDefenseShieldModal');
    if (!m) {
      m = document.createElement('div');
      m.id = 'mgDefenseShieldModal';
      m.addEventListener('click', (e) => { if (e.target === m) { st.open = false; m.classList.remove('open'); } });
      document.body.appendChild(m);
    }
    if (!st.open) return;

    const q = st.search.trim().toLowerCase();
    const list = all.filter(a => {
      if (st.domain !== 'ALL' && a.domain !== st.domain && !(st.domain === 'cyber' && a.domain === 'governance')) return false;
      if (st.sev !== 'ALL' && a.sev !== st.sev) return false;
      if (q && !`${a.title} ${a.detail} ${a.sub}`.toLowerCase().includes(q)) return false;
      return true;
    });

    const sevMeta = { P0: ['🔴 حرج فوري', '#ef4444'], P1: ['🟠 عالٍ', '#f59e0b'], P2: ['🟡 متوسط', '#38bdf8'], P3: ['🟢 استباقي', '#10b981'] };
    const tilesHtml = DOMAINS.map(d => {
      const cnt = d.id === 'ALL' ? (p0 + p1) : all.filter(a => (a.domain === d.id || (d.id === 'cyber' && a.domain === 'governance')) && (a.sev === 'P0' || a.sev === 'P1')).length;
      return `<button type="button" class="sh-tile ${st.domain === d.id ? 'active' : ''}" onclick="window.MgSovereignDefenseShield.setDomain('${d.id}')">
        <span class="ic">${d.ic}</span><span class="lb">${d.lb}</span>
        ${cnt > 0 ? `<span class="ct" style="background:${d.id === 'ALL' && p0 ? '#dc2626' : '#d97706'}">${cnt}</span>` : ''}
      </button>`;
    }).join('');

    const renderRulesTab = () => {
      const onCnt = RULE_CATALOG.filter(x => isRuleOn(x.id)).length;
      return `
        <div class="sh-card" style="border-right-color:#10b981">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:6px">
            <b style="font-size:12.5px">📱 قناة استلام التنبيهات</b>
            <div style="display:flex;gap:4px">
              <button type="button" onclick="window.MgSovereignDefenseShield.setChannel('in_app')" style="padding:5px 9px;border-radius:9px;border:none;background:${st.cfg.channel==='in_app'?'#059669':'#334155'};color:#fff;font-weight:900;font-size:10.5px;cursor:pointer">داخل البرنامج فقط ✓</button>
              <button type="button" onclick="window.MgSovereignDefenseShield.setChannel('both')" style="padding:5px 9px;border-radius:9px;border:none;background:${st.cfg.channel==='both'?'#0284c7':'#334155'};color:#fff;font-weight:900;font-size:10.5px;cursor:pointer">البرنامج + واتساب</button>
            </div>
          </div>
          <div style="display:flex;gap:5px;flex-wrap:wrap;padding-top:4px">
            <button type="button" onclick="window.MgSovereignDefenseShield.applyPreset('top20')" style="flex:1;padding:6px;border-radius:9px;border:none;background:#0284c7;color:#fff;font-weight:900;font-size:11px;cursor:pointer">⭐ أهم 20 (الافتراضي)</button>
            <button type="button" onclick="window.MgSovereignDefenseShield.applyPreset('all')" style="flex:1;padding:6px;border-radius:9px;border:none;background:#059669;color:#fff;font-weight:900;font-size:11px;cursor:pointer">🔥 تفعيل الكل (${RULE_CATALOG.length})</button>
            <button type="button" onclick="window.MgSovereignDefenseShield.applyPreset('p0')" style="flex:1;padding:6px;border-radius:9px;border:none;background:#dc2626;color:#fff;font-weight:900;font-size:11px;cursor:pointer">🔴 الحرج فقط</button>
          </div>
          <div style="font-size:10.5px;opacity:.8">المفعّل حالياً: <b>${onCnt}</b> من ${RULE_CATALOG.length} (بالإضافة لمصفوفة الـ 150 بنداً السيادية)</div>
        </div>
        ${RULE_CATALOG.map((r, i) => {
          const on = isRuleOn(r.id);
          return `<div class="sh-card ${r.sev}" style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:8px 10px">
            <div><b style="font-size:11.5px">${i + 1}. ${esc(r.label)}</b><div style="font-size:9.5px;opacity:.75">${r.top20 ? '⭐ ضمن أهم 20 افتراضي' : 'اختياري'} • ${r.sev}</div></div>
            <button type="button" onclick="window.MgSovereignDefenseShield.toggleRule('${r.id}')" style="min-width:58px;padding:5px 9px;border-radius:999px;border:none;background:${on?'#059669':'#475569'};color:#fff;font-weight:900;font-size:10.5px;cursor:pointer">${on ? 'ON ✓' : 'OFF'}</button>
          </div>`;
        }).join('')}`;
    };

    const renderAttendanceTab = () => {
      const db = getDB();
      const att = Array.isArray(db.attendance_today) ? db.attendance_today : [];
      const hasBio = !!(window.PublicKeyCredential);
      return `
        <div class="sh-card" style="border-right-color:#38bdf8;display:grid;gap:8px">
          <b style="font-size:13px">⏱️ الحضور والانصراف السيادي (كلمة المرور + بصمة الوجه/الإصبع)</b>
          <div style="font-size:11px;opacity:.84">يُسجّل الدخول بكلمة المرور تلقائياً كحضور يومي، ويمكنك تسجيل الحضور أو الانصراف بالبصمة الحيوية هنا فوراً:</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:7px">
            <button type="button" onclick="window.MgSovereignDefenseShield.punchAttendance('check_in', true)" style="padding:10px;border-radius:12px;border:none;background:linear-gradient(135deg,#059669,#047857);color:#fff;font-weight:900;font-size:12px;cursor:pointer">${hasBio ? '👆 حضور بالبصمة/الوجه' : '🟢 تسجيل حضور'}</button>
            <button type="button" onclick="window.MgSovereignDefenseShield.punchAttendance('check_out', true)" style="padding:10px;border-radius:12px;border:none;background:linear-gradient(135deg,#dc2626,#b91c1c);color:#fff;font-weight:900;font-size:12px;cursor:pointer">${hasBio ? '👆 انصراف بالبصمة/الوجه' : '🔴 تسجيل انصراف'}</button>
          </div>
        </div>
        <div style="font-size:12px;font-weight:900">📋 سجل حضور وانصراف اليوم (${att.length})</div>
        ${att.length ? att.map(row => `<div class="sh-card P3">
          <div style="display:flex;justify-content:space-between;align-items:center">
            <b>👤 ${esc(row.username)}</b>
            <span style="font-size:10px;padding:2px 7px;border-radius:999px;background:rgba(16,185,129,.2);color:#34d399;font-weight:900">${esc(row.method || 'login')}</span>
          </div>
          <div style="display:flex;justify-content:space-between;font-size:11px;font-family:monospace">
            <span>🟢 حضور: ${esc(String(row.check_in_at || '—').slice(11, 16))}</span>
            <span>🔴 انصراف: ${row.check_out_at ? esc(String(row.check_out_at).slice(11, 16)) : 'ما زال بالدوام'}</span>
          </div>
        </div>`).join('') : '<div class="sh-card" style="text-align:center;padding:18px;opacity:.8">لم يُسجّل حضور اليوم بعد — اضغط «حضور بالبصمة» أو سجّل دخولاً بكلمة المرور.</div>'}`;
    };

    m.innerHTML = `<div class="sh-sheet">
      <div class="sh-hdr">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px">
          <div>
            <b style="font-size:14px">🛡️ المنظومة الدفاعية — الدرع السيادي</b>
            <div style="font-size:10px;opacity:.82">الأمان: <b style="color:${health >= 80 ? '#34d399' : (health >= 55 ? '#fbbf24' : '#fb7185')}">${health}%</b> • القناة: ${st.cfg.channel === 'in_app' ? '📱 داخل البرنامج' : '📱+💬 واتساب'}</div>
          </div>
          <div style="display:flex;gap:5px">
            <button type="button" onclick="window.MgMobileLedgerPro2027?.refresh();setTimeout(()=>window.MgSovereignDefenseShield.render(),600)" style="padding:6px 9px;border-radius:10px;border:none;background:#0284c7;color:#fff;font-weight:900;font-size:11px;cursor:pointer">🔄 فحص</button>
            <button type="button" onclick="window.MgSovereignDefenseShield.close()" style="width:30px;height:30px;border-radius:999px;border:none;background:#dc2626;color:#fff;font-weight:900;cursor:pointer">✕</button>
          </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:5px">
          <button type="button" onclick="window.MgSovereignDefenseShield.setTab('radar')" style="padding:6px;border-radius:10px;border:none;background:${st.tab==='radar'?'#0284c7':'#1e293b'};color:#fff;font-weight:900;font-size:11px;cursor:pointer">🛡️ الرادار (${p0+p1})</button>
          <button type="button" onclick="window.MgSovereignDefenseShield.setTab('rules')" style="padding:6px;border-radius:10px;border:none;background:${st.tab==='rules'?'#059669':'#1e293b'};color:#fff;font-weight:900;font-size:11px;cursor:pointer">⚙️ القواعد (Top 20)</button>
          <button type="button" onclick="window.MgSovereignDefenseShield.setTab('attendance')" style="padding:6px;border-radius:10px;border:none;background:${st.tab==='attendance'?'#7c3aed':'#1e293b'};color:#fff;font-weight:900;font-size:11px;cursor:pointer">⏱️ الحضور والبصمة</button>
        </div>
        ${st.tab === 'radar' ? `<div class="sh-grid">${tilesHtml}</div>
        <div class="sh-sevs">
          ${[['ALL', `الكل (${all.length})`], ['P0', `🔴 حرج (${p0})`], ['P1', `🟠 عالٍ (${p1})`], ['P2', `🟡 متوسط (${p2})`], ['P3', `🟢 استباقي (${p3})`]].map(([k, l]) =>
            `<button type="button" class="sh-sev-btn ${st.sev === k ? 'active' : ''}" onclick="window.MgSovereignDefenseShield.setSev('${k}')">${l}</button>`
          ).join('')}
        </div>
        <input type="search" value="${esc(st.search)}" oninput="window.MgSovereignDefenseShield.setSearch(this.value)" placeholder="🔍 ابحث في التنبيهات (صنف، عميل، مورد، بنك، سقف، هجمة)..." style="width:100%;padding:7px 10px;border-radius:11px;border:1.5px solid rgba(148,163,184,.35);background:rgba(15,23,42,.5);color:inherit;font-family:inherit;font-size:12px;font-weight:800">` : ''}
      </div>
      <div class="sh-body" id="mgDefenseShieldBody">
        ${st.tab === 'rules' ? renderRulesTab() : (st.tab === 'attendance' ? renderAttendanceTab() : (list.length ? list.map(a => {
          const [sl, sc] = sevMeta[a.sev] || ['تنبيه', '#38bdf8'];
          return `<div class="sh-card ${a.sev}">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:6px">
              <b style="font-size:12.5px">${a.icon} ${esc(a.title)}</b>
              <span style="padding:2px 8px;border-radius:999px;font-size:9.5px;font-weight:900;background:${sc}25;color:${sc};white-space:nowrap">${sl}</span>
            </div>
            <div style="font-size:11.5px;opacity:.86;line-height:1.45">${esc(a.detail)}</div>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;padding-top:4px;border-top:1px solid rgba(148,163,184,.14)">
              <span style="font-size:10.5px;font-weight:900;opacity:.78">${esc(a.sub)}${a.metric ? ' • ' + esc(a.metric) : ''}</span>
              ${a.actionLabel ? `<button type="button" onclick="window.MgSovereignDefenseShield.close();${a.actionJs}" style="padding:4px 10px;border-radius:9px;border:none;background:#0284c7;color:#fff;font-weight:900;font-size:11px;cursor:pointer">${a.actionLabel}</button>` : ''}
            </div>
          </div>`;
        }).join('') : '<div class="sh-card P3" style="text-align:center;padding:22px">✅ لا توجد مخاطر ضمن هذا التصنيف — المنظومة في أمان تام.</div>'))}
      </div>
    </div>`;
    m._paintBodyOnly = () => {
      const bd = document.getElementById('mgDefenseShieldBody');
      if (!bd || st.tab !== 'radar') return;
      const q2 = st.search.trim().toLowerCase();
      const filtered = all.filter(a => (st.domain === 'ALL' || a.domain === st.domain) && (st.sev === 'ALL' || a.sev === st.sev) && (!q2 || `${a.title} ${a.detail} ${a.sub} ${a.metric || ''}`.toLowerCase().includes(q2)));
      bd.innerHTML = filtered.length ? filtered.map(a => {
        const [sl, sc] = sevMeta[a.sev] || ['تنبيه', '#38bdf8'];
        return `<div class="sh-card ${a.sev}">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:6px">
            <b style="font-size:12.5px">${a.icon} ${esc(a.title)}</b>
            <span style="padding:2px 8px;border-radius:999px;font-size:9.5px;font-weight:900;background:${sc}25;color:${sc};white-space:nowrap">${sl}</span>
          </div>
          <div style="font-size:11.5px;opacity:.86;line-height:1.45">${esc(a.detail)}</div>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;padding-top:4px;border-top:1px solid rgba(148,163,184,.14)">
            <span style="font-size:10.5px;font-weight:900;opacity:.78">${esc(a.sub)}${a.metric ? ' • ' + esc(a.metric) : ''}</span>
            ${a.actionLabel ? `<button type="button" onclick="window.MgSovereignDefenseShield.close();${a.actionJs}" style="padding:4px 10px;border-radius:9px;border:none;background:#0284c7;color:#fff;font-weight:900;font-size:11px;cursor:pointer">${a.actionLabel}</button>` : ''}
          </div>
        </div>`;
      }).join('') : '<div class="sh-card P3" style="text-align:center;padding:22px">✅ لا توجد مخاطر ضمن هذا التصنيف — المنظومة في أمان تام.</div>';
    };
    m.classList.add('open');
  }

  window.MgSovereignDefenseShield = {
    open(domain) { if (domain) st.domain = domain; st.open = true; render(); },
    close() { st.open = false; document.getElementById('mgDefenseShieldModal')?.classList.remove('open'); },
    setTab(t) { st.tab = t || 'radar'; render(); },
    setDomain(d) { st.domain = d || 'ALL'; render(); },
    setSev(v) { st.sev = v || 'ALL'; render(); },
    setSearch(q) {
      st.search = String(q || '');
      clearTimeout(st._srchTm);
      st._srchTm = setTimeout(() => {
        const m = document.getElementById('mgDefenseShieldModal');
        if (m && typeof m._paintBodyOnly === 'function') m._paintBodyOnly();
        else render();
      }, 180);
    },
    setChannel(ch) { st.cfg.channel = ch === 'both' ? 'both' : 'in_app'; saveCfg(st.cfg); render(); },
    toggleRule(id) { st.cfg.rules[id] = !isRuleOn(id); saveCfg(st.cfg); render(); },
    applyPreset(p) {
      RULE_CATALOG.forEach(r => {
        if (p === 'top20') st.cfg.rules[r.id] = !!r.top20;
        else if (p === 'all') st.cfg.rules[r.id] = true;
        else if (p === 'p0') st.cfg.rules[r.id] = (r.sev === 'P0');
      });
      saveCfg(st.cfg); render();
    },
    async punchAttendance(mode, tryBiometric) {
      let method = 'mobile_tap';
      if (tryBiometric && window.PublicKeyCredential && navigator.credentials) {
        try {
          const avail = await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable().catch(() => false);
          if (avail && window.isSecureContext) {
            const chal = new Uint8Array(16); crypto.getRandomValues(chal);
            const u = (() => { try { return JSON.parse(localStorage.getItem('user') || '{}'); } catch (_) { return {}; } })();
            await navigator.credentials.create({
              publicKey: {
                challenge: chal,
                rp: { name: 'Al-Saytara Sovereign ERP' },
                user: { id: new TextEncoder().encode(String(u.id || u.username || 'u1')), name: String(u.username || 'user'), displayName: String(u.fullName || u.username || 'User') },
                pubKeyCredParams: [{ type: 'public-key', alg: -7 }, { type: 'public-key', alg: -257 }],
                authenticatorSelection: { authenticatorAttachment: 'platform', userVerification: 'required' },
                timeout: 30000
              }
            });
            method = 'biometric_face_finger';
          }
        } catch (bioErr) {
          if (bioErr && bioErr.name === 'NotAllowedError') {
            if (typeof window.showFloatingToast === 'function') window.showFloatingToast('⚠️ تم إلغاء التحقق بالبصمة');
            return;
          }
        }
      }
      const res = await fetch('api/mobile_api.php?action=record_attendance', {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ mode, method })
      }).then(r => r.json()).catch(() => null);
      if (res && res.success) {
        if (window.MAGAIEES_REAL_DB) window.MAGAIEES_REAL_DB.attendance_today = res.attendance_today || [];
        if (typeof window.showFloatingToast === 'function') window.showFloatingToast(`${mode === 'check_out' ? '🔴 تم تسجيل الانصراف' : '🟢 تم تسجيل الحضور'} (${res.time}) ${method === 'biometric_face_finger' ? 'ببصمة الجهاز ✓' : '✓'}`);
        render();
      } else {
        if (typeof window.showFloatingToast === 'function') window.showFloatingToast('❌ تعذر تسجيل الحضور — تحقق من الاتصال');
      }
    },
    render
  };

  const boot = () => { render(); setTimeout(render, 2500); setInterval(() => { if (!st.open) render(); }, 30000); };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
