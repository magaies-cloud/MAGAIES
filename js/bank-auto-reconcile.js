(function (root) {
  'use strict';
  const LEGACY_ACC = ['1234567', '2345678', '3456789', '4567890', '5678901', '6789012'];
  const CONFIRM_KEY = 'erp_bank_recon_confirmed_v1';
  const DAY = 86400000;
  const num = (v) => { const n = parseFloat(String(v == null ? '' : v).replace(/[,\s]/g, '')); return isFinite(n) ? n : 0; };
  const LS = () => root.localStorage;

  function tenantId() {
    try { const u = JSON.parse(LS().getItem('user') || '{}'); return u.tenant_id || LS().getItem('currentTenantId') || ''; } catch (e) { return LS().getItem('currentTenantId') || ''; }
  }
  function tkey(base) {
    if (typeof root.getTenantKey === 'function') return root.getTenantKey(base);
    const t = tenantId();
    return t ? 'tenant_' + t + '_' + base : base;
  }
  function readArr(base) {
    try {
      const v = JSON.parse(LS().getItem(tkey(base)) || '[]');
      const a = Array.isArray(v) ? v : Object.values(v || {});
      return a.filter((x) => x && !x.deleted && !x.isDeleted && !x.is_deleted);
    } catch (e) { return []; }
  }
  function normRef(s) { const d = String(s == null ? '' : s).replace(/[٠-٩]/g, (c) => '٠١٢٣٤٥٦٧٨٩'.indexOf(c)).replace(/\D/g, '').replace(/^0+/, ''); return d; }
  function normName(s) {
    return String(s || '').toLowerCase().replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي')
      .replace(/\(.*?\)/g, '').replace(/بنك|bank|ال/g, '').replace(/[^a-z0-9\u0621-\u064a]/g, '');
  }
  function dayMs(d) { const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(d || '')); return m ? Date.UTC(+m[1], +m[2] - 1, +m[3]) : NaN; }

  function myBanks() {
    return readArr('erp_banks_v1').filter((b) => {
      const id = String(b.id || '');
      if (!id || id === 'bank-group' || String(b.type || '').toLowerCase() === 'safe') return false;
      if (/^bank-00[1-6]$/.test(id) && LEGACY_ACC.includes(String(b.accountNumber || '').trim())) return false;
      return true;
    }).map((b) => ({ id: String(b.id), name: b.name || b.bankName || id, accountNumber: b.accountNumber || '', _n: [normName(b.name), normName(b.bankName)].filter(Boolean) }));
  }
  function resolveBank(banks, id, name) {
    if (id != null && id !== '') { const hit = banks.find((b) => b.id === String(id)); if (hit) return hit; }
    const n = normName(name);
    if (!n) return null;
    const hits = banks.filter((b) => b._n.some((x) => x === n || (x.length > 2 && (x.includes(n) || n.includes(x)))));
    return hits.length === 1 ? hits[0] : null;
  }

  function collectSystem(banks, includeOutgoing) {
    const out = [];
    const singleRec = readArr('erp_single_receipts_v1');
    const singlePay = readArr('erp_single_payments_v1');
    const push = (o) => {
      const amt = num(o.amount);
      if (amt <= 0) return;
      const cur = o.currency || 'SDG';
      const rate = num(o.rate) || 1;
      const bank = resolveBank(banks, o.bankId, o.bankName);
      out.push(Object.assign(o, { amount: amt, currency: cur, amountLocal: cur === 'SDG' ? amt : amt * rate, refNorm: normRef(o.ref), bankId: bank ? bank.id : '', bankLabel: bank ? bank.name : (o.bankName || ''), key: o.source + '|' + o.voucherNo + '|' + o.idx }));
    };
    const singles = (list, dir, srcLabel, urlBase) => list.forEach((v) => {
      if (v.isPosted === false && v.status === 'draft') return;
      const vno = v.voucherNo || v.id;
      const base = { source: dir === 'in' ? 'single_receipt' : 'single_payment', sourceLabel: srcLabel, voucherNo: vno, url: urlBase + encodeURIComponent(vno), date: v.date, direction: dir, party: v.fromName || v.toName || v.accountName || v.customerName || v.supplierName || '', currency: v.currency, rate: v.rate || v.exchangeRate };
      const bts = Array.isArray(v.bankTransfers) ? v.bankTransfers.filter((b) => num(b.amount) > 0) : [];
      if (bts.length) bts.forEach((bt, i) => push(Object.assign({}, base, { idx: i, amount: bt.amount, ref: bt.transferNo || bt.reference || '', bankName: bt.bankName || bt.note || '',
        bankId: dir === 'in' ? (bt.toBankAccountId || bt.bankAccountId || bt.bankId || v.toAccount) : (bt.fromBankAccountId || bt.bankAccountId || bt.bankId || v.fromAccount) })));
      else if (v.transferNo || v.mobileTransferNo) push(Object.assign({}, base, { idx: 0, amount: v.amount != null ? v.amount : (v.amountLocal || v.amountForeign), ref: v.transferNo || v.mobileTransferNo, bankName: v.bankName || '', bankId: dir === 'in' ? v.toAccount : v.fromAccount }));
    });
    const multis = (base, dir, srcLabel, urlBase) => readArr(base).forEach((v) => {
      const vno = (v.voucherNo && !String(v.voucherNo).startsWith('MV-')) ? v.voucherNo : (v.id || v.voucherNo);
      (Array.isArray(v.items) ? v.items : []).forEach((it, ii) => {
        const bankAmt = num(it.bankAmount);
        const bts = (Array.isArray(it.bankTransfers) && it.bankTransfers.length) ? it.bankTransfers : (bankAmt > 0 ? [{ amount: bankAmt, bankName: it.bankName, transferNo: it.transferNo, bankAccountId: it.bankAccountId || it.bankId }] : []);
        bts.forEach((bt, i) => push({ source: dir === 'in' ? 'multi_receipt' : 'multi_payment', sourceLabel: srcLabel, voucherNo: vno, idx: ii + '.' + i, url: urlBase + encodeURIComponent(vno), date: v.date, direction: dir,
          party: it.accountName || it.name || it.account || '', currency: v.currency, rate: v.rate || v.exchangeRate, amount: num(bt.amount) || bankAmt, ref: bt.transferNo || bt.reference || '',
          bankName: bt.bankName || bt.note || '', bankId: bt.bankAccountId || bt.bankId || bt.toBankAccountId || bt.fromBankAccountId || '' }));
      });
    });
    const invoices = (base, kind, linkedList, urlBase) => readArr(base).forEach((inv) => {
      if (inv.status === 'draft' || inv.status === 'preliminary' || inv.saleType === 'preliminary' || inv.isGDN || inv.isGRN || inv.wasSplit) return;
      const ino = inv.invoiceNo || inv.id;
      const linked = String(inv.linkedFinancialVoucherNo || '').trim();
      if (linkedList.some((r) => (linked && (String(r.voucherNo || '').trim() === linked || String(r.id || '').trim() === linked)) || String(r.refInvoice || '').trim() === String(ino).trim())) return;
      const isRet = inv.type === 'return' || inv.isReturn === true;
      const dir = (kind === 'sales') !== isRet ? 'in' : 'out';
      (Array.isArray(inv.bankTransfers) ? inv.bankTransfers : []).forEach((bt, i) => push({ source: kind === 'sales' ? 'sales_invoice' : 'purchase_invoice', sourceLabel: kind === 'sales' ? (isRet ? 'مرتجع مبيعات' : 'فاتورة مبيعات') : (isRet ? 'مرتجع مشتريات' : 'فاتورة مشتريات'),
        voucherNo: ino, idx: i, url: urlBase + encodeURIComponent(inv.id || ino), date: inv.date, direction: dir, party: inv.customerName || inv.supplierName || inv.customer || inv.supplier || '',
        currency: inv.currency, rate: inv.exchangeRate, amount: bt.amount, ref: bt.reference || bt.transferNo || '', bankName: bt.bankName || '', bankId: bt.bankAccountId || bt.bankId || '' }));
    });
    singles(singleRec, 'in', 'سند قبض', 'single-cash-payment.php?type=receipt&id=');
    singles(singlePay, 'out', 'سند صرف', 'single-cash-payment.php?id=');
    multis('erp_receipts_v1', 'in', 'قبض مجمع', 'multi-cash-payment.php?type=receipt&id=');
    multis('erp_payments_v1', 'out', 'صرف مجمع', 'multi-cash-payment.php?id=');
    invoices('erp_sales_invoices_v1', 'sales', singleRec, 'direct-sales.php?id=');
    invoices('erp_purchase_invoices_v1', 'purchase', singlePay, 'purchase.php?id=');
    return includeOutgoing ? out : out.filter((e) => e.direction === 'in');
  }

  function normNotifs(rows, banks) {
    return (rows || []).filter((r) => r && num(r.amount) > 0 && r.status !== 'duplicate_rejected').map((r) => {
      const bank = resolveBank(banks, r.bank_code, r.bank_name);
      const date = r.date || (/^\d{4}-\d{2}-\d{2}$/.test(r.receipt_date || '') ? r.receipt_date : String(r.created_at || '').slice(0, 10));
      return { id: String(r.id), key: 'n|' + r.id, date, amount: num(r.amount), currency: r.currency || 'SDG', ref: r.transfer_no || '', refNorm: normRef(r.transfer_no), bankId: bank ? bank.id : '', bankLabel: bank ? bank.name : (r.bank_name || ''),
        bankName: r.bank_name || '', party: r.customer_name || '', voucherNo: r.voucher_no || '', status: r.status || '', url: r.voucher_no ? 'multi-cash-payment.php?type=receipt&id=' + encodeURIComponent(r.voucher_no) : '' };
    });
  }

  function loadConfirmed() { try { const a = JSON.parse(LS().getItem(tkey(CONFIRM_KEY)) || '[]'); return Array.isArray(a) ? a : []; } catch (e) { return []; } }
  function confirmPair(nKey, sKey) {
    const a = loadConfirmed().filter((p) => p.n !== nKey && p.s !== sKey);
    a.push({ n: nKey, s: sKey, at: new Date().toISOString() });
    LS().setItem(tkey(CONFIRM_KEY), JSON.stringify(a));
    return a;
  }
  function unconfirmPair(nKey) { const a = loadConfirmed().filter((p) => p.n !== nKey); LS().setItem(tkey(CONFIRM_KEY), JSON.stringify(a)); return a; }

  function sysAmt(n, s) { return n.currency === 'SDG' ? s.amountLocal : s.amount; }
  function bankOk(n, s) {
    if (n.bankId && s.bankId) return n.bankId === s.bankId;
    const a = normName(n.bankName), b = normName(s.bankName);
    if (!n.bankId && !s.bankId && a && b) return a === b || a.includes(b) || b.includes(a);
    return true;
  }

  function reconcile(rows, opts) {
    opts = opts || {};
    const banks = opts.banks || myBanks();
    const from = opts.from ? dayMs(opts.from) : -Infinity, to = opts.to ? dayMs(opts.to) : Infinity;
    const inRange = (d) => { const m = dayMs(d); return isNaN(m) ? !isFinite(from) && !isFinite(to) : (m >= from && m <= to); };
    const nearRange = (d) => { const m = dayMs(d); return isNaN(m) || (m >= from - 3 * DAY && m <= to + 3 * DAY); };
    const bankF = opts.bankId ? String(opts.bankId) : '';
    const byBank = (x) => !bankF || x.bankId === bankF;
    let sys = (opts.system || collectSystem(banks, !!opts.includeOutgoing)).filter((s) => nearRange(s.date) && byBank(s));
    let notes = normNotifs(rows, banks).filter((n) => nearRange(n.date) && byBank(n));
    const usedS = new Set(), usedN = new Set();
    const res = { matched: [], amountMismatch: [], missingInSystem: [], missingNotification: [], duplicates: [], banks };
    const tol = opts.tolerance != null ? opts.tolerance : 1;
    const pair = (n, s, how) => {
      usedN.add(n.key); usedS.add(s.key);
      const diff = Math.round((n.amount - sysAmt(n, s)) * 100) / 100;
      const row = { notification: n, system: s, how, diff, date: n.date || s.date };
      if (how === 'exact' && Math.abs(diff) > tol) res.amountMismatch.push(row); else res.matched.push(row);
    };
    const sysByRef = new Map();
    sys.forEach((s) => { if (s.refNorm) { if (!sysByRef.has(s.refNorm)) sysByRef.set(s.refNorm, []); sysByRef.get(s.refNorm).push(s); } });
    const sysByKey = new Map(sys.map((s) => [s.key, s]));
    loadConfirmed().forEach((p) => { const n = notes.find((x) => x.key === p.n), s = sysByKey.get(p.s); if (n && s && !usedN.has(n.key) && !usedS.has(s.key)) pair(n, s, 'confirmed'); });
    notes.forEach((n) => {
      if (usedN.has(n.key) || !n.refNorm) return;
      const c = (sysByRef.get(n.refNorm) || []).filter((s) => !usedS.has(s.key));
      if (!c.length) return;
      c.sort((a, b) => Math.abs(sysAmt(n, a) - n.amount) - Math.abs(sysAmt(n, b) - n.amount) || Math.abs(dayMs(a.date) - dayMs(n.date)) - Math.abs(dayMs(b.date) - dayMs(n.date)));
      pair(n, c[0], 'exact');
    });
    notes.forEach((n) => {
      if (usedN.has(n.key)) return;
      const nd = dayMs(n.date);
      const c = sys.filter((s) => !usedS.has(s.key) && Math.abs(sysAmt(n, s) - n.amount) <= tol && !isNaN(nd) && Math.abs(dayMs(s.date) - nd) <= 2 * DAY && bankOk(n, s));
      if (!c.length) return;
      c.sort((a, b) => (a.refNorm ? 1 : 0) - (b.refNorm ? 1 : 0) || Math.abs(dayMs(a.date) - nd) - Math.abs(dayMs(b.date) - nd));
      pair(n, c[0], 'probable');
    });
    const keep = (r) => inRange(r.notification.date) || inRange(r.system.date);
    res.matched = res.matched.filter(keep); res.amountMismatch = res.amountMismatch.filter(keep);
    res.missingInSystem = notes.filter((n) => !usedN.has(n.key) && inRange(n.date));
    res.missingNotification = sys.filter((s) => !usedS.has(s.key) && inRange(s.date));
    const dup = (list, side) => {
      const g = new Map();
      list.filter((x) => x.refNorm && inRange(x.date)).forEach((x) => { if (!g.has(x.refNorm)) g.set(x.refNorm, []); g.get(x.refNorm).push(x); });
      g.forEach((items, ref) => { if (items.length > 1) res.duplicates.push({ side, ref, count: items.length, total: items.reduce((t, x) => t + x.amount, 0), items }); });
    };
    dup(sys, 'system'); dup(notes, 'notification');
    res.probable = res.matched.filter((r) => r.how === 'probable');
    const sum = (a, f) => a.reduce((t, x) => t + f(x), 0);
    res.summary = {
      matched: { count: res.matched.length - res.probable.length, total: sum(res.matched.filter((r) => r.how !== 'probable'), (r) => r.notification.amount) },
      probable: { count: res.probable.length, total: sum(res.probable, (r) => r.notification.amount) },
      amountMismatch: { count: res.amountMismatch.length, total: sum(res.amountMismatch, (r) => Math.abs(r.diff)) },
      missingInSystem: { count: res.missingInSystem.length, total: sum(res.missingInSystem, (n) => n.amount) },
      missingNotification: { count: res.missingNotification.length, total: sum(res.missingNotification, (s) => s.amountLocal) },
      duplicates: { count: res.duplicates.length, total: sum(res.duplicates, (d) => d.total) }
    };
    return res;
  }

  async function fetchNotifications(o) {
    const q = new URLSearchParams();
    if (o.from) q.set('from', o.from);
    if (o.to) q.set('to', o.to);
    const h = { 'Accept': 'application/json' };
    const tok = LS().getItem('authToken') || LS().getItem('saas_token');
    if (tok) h.Authorization = 'Bearer ' + tok;
    const t = tenantId(); if (t) h['X-Tenant-Id'] = String(t);
    const r = await fetch((o.endpoint || 'api/bank_recon_notifications.php') + '?' + q.toString(), { headers: h, cache: 'no-store', credentials: 'same-origin' });
    const j = await r.json().catch(() => ({}));
    if (!r.ok || !j.success) throw new Error(j.error || ('HTTP ' + r.status));
    return j.data || [];
  }

  async function run(o) {
    o = o || {};
    const rows = Array.isArray(o.notifications) ? o.notifications : await fetchNotifications(o);
    return reconcile(rows, o);
  }

  root.MagaiesBankRecon = { run, reconcile, fetchNotifications, collectSystem, myBanks, normRef, normName, confirmPair, unconfirmPair, loadConfirmed, CONFIRM_KEY };
})(typeof window !== 'undefined' ? window : globalThis);
