/* جسر التزامن الموحد — Unified Stock Ledger Bridge across ALL ERP screens */
(function () {
  if (window.__UNIFIED_LEDGER_BRIDGE_LOADED) return;
  window.__UNIFIED_LEDGER_BRIDGE_LOADED = true;

  const page = (location.pathname.split('/').pop() || '').toLowerCase();
  const API = 'api/stock_ledger.php';
  const LEGACY_REPORT_PAGES = [
    'item-ledger.php', 'warehouse-ledger.php', 'inventory-movement.php', 'inventory-report.php',
    'inventory-summary.php', 'inventory.php', 'inventory-analytics.php', 'inventory-stocktake.php',
    'inventory-adjustment.php', 'annual_inventory_zakat_report.php', 'ai_goods_advisor.php',
    'commercial-reports-suite.php', 'smart_inventory_report.php', 'inventory_turnover.php',
    'warehouse-inventory.php', 'preview-inventory-report.php', 'preview-item-ledger.php'
  ];
  const isLegacyReport = LEGACY_REPORT_PAGES.includes(page) || /^inv_rep\d+/i.test(page);

  window.refreshUnifiedStockLedger = function (force) {
    return fetch(API + '?action=' + (force ? 'rebuild' : 'analytics'), { cache: 'no-store' })
      .then(r => r.json())
      .then(d => {
        if (d && d.success) {
          window.UNIFIED_LEDGER_ANALYTICS = d.analytics || null;
          window.UNIFIED_LEDGER_META = d.ledger || null;
          window.dispatchEvent(new CustomEvent('unifiedLedgerReady', { detail: d }));
        }
        return d;
      }).catch(() => null);
  };

  // Auto-notify unified ledger whenever any purchase/sales/GRN/GDN/return/adjustment saves via mirror_sync
  const origFetch = window.fetch;
  if (typeof origFetch === 'function') {
    window.fetch = function (input, init) {
      const p = origFetch.apply(this, arguments);
      try {
        const url = typeof input === 'string' ? input : (input && input.url) || '';
        if (url.includes('mirror_sync.php') && /save_sales|save_purchase|save_delivery|delete_purchase|save_return|save_transfer|save_adjustment/i.test(url)) {
          p.then(() => { setTimeout(() => fetch(API + '?action=summary', { cache: 'no-store' }).catch(() => {}), 350); }).catch(() => {});
        }
      } catch (e) {}
      return p;
    };
  }

  // On legacy inventory/ledger/valuation/stocktake/AI reports: show a sleek live Unified Ledger Sync Ribbon
  if (isLegacyReport && page !== 'stock-ledger.php') {
    const mountRibbon = () => {
      if (document.getElementById('ulb-sync-ribbon')) return;
      window.refreshUnifiedStockLedger(false).then(d => {
        if (!d || !d.success || !d.analytics || !d.analytics.totals) return;
        const t = d.analytics.totals;
        const fmt = v => (+v || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
        const bar = document.createElement('div');
        bar.id = 'ulb-sync-ribbon';
        bar.dir = 'rtl';
        bar.style.cssText = 'position:fixed;bottom:10px;left:50%;transform:translateX(-50%);z-index:9500;background:linear-gradient(135deg,#0f172a,#1e3a5f);color:#f8fafc;border:1.8px solid #38bdf8;border-radius:999px;padding:6px 14px;display:flex;align-items:center;gap:12px;flex-wrap:wrap;font-family:Cairo,Tajawal,sans-serif;font-size:.78rem;font-weight:900;box-shadow:0 8px 24px rgba(0,0,0,.38);max-width:94vw';
        bar.innerHTML =
          `<span style="color:#7dd3fc">📒 متزامن مع السجل الموحد:</span>` +
          `<span>فعلي: <b style="color:#34d399">${fmt(t.actual_base)}</b></span>` +
          `<span>قيد الاستلام: <b style="color:#fbbf24">${fmt(t.pending_in_base)}</b></span>` +
          `<span>محجوز: <b style="color:#fb923c">${fmt(t.reserved_base)}</b></span>` +
          `<span>متاح: <b style="color:#38bdf8">${fmt(t.available_base)}</b></span>` +
          `<span>القيمة: <b style="color:#a7f3d0">${fmt(t.cost_value)} ج.س</b></span>` +
          `<a href="stock-ledger.php" style="background:#0284c7;color:#fff;padding:3px 10px;border-radius:999px;text-decoration:none;border:1px solid #7dd3fc">فتح السجل الموحد ↗</a>` +
          `<button type="button" onclick="this.parentElement.remove()" style="background:transparent;border:none;color:#cbd5e1;cursor:pointer;font-weight:900;font-size:.82rem" title="إخفاء الشريط">✕</button>`;
        document.body.appendChild(bar);
      });
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mountRibbon);
    else mountRibbon();
  }
})();
