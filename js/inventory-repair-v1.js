/* One-time inventory data repair (v1) — runs inside the app so the browser (the sync source of truth) holds the corrected data
   and the normal sync carries it to the server. Approved rules only. Pure core: MagaiesInvRepair.run(data) → { data, changedKeys, log } */
(function (root) {
    'use strict';
    const VERSION = 'v1';
    const LAMAB_WH = 'WH-1782504163835'; // دره اللاماب (approved target for closed warehouses)
    const CLOSED_WH_NAMES = ['مخزن السجانة', 'المستودع الرئيسي'];
    const isSim = (s) => /^SIM-/.test(String(s || ''));
    const num = (v) => parseFloat(v) || 0;
    const q = (l) => num(l && (l.quantity ?? l.qty));
    const key = (l) => String((l && (l.itemId ?? l.id ?? l.name ?? l.itemName)) ?? '');
    const alive = (r) => r && !r.deleted && !r.isDeleted;
    const r4 = (v) => Math.round(v * 10000) / 10000;

    function run(data) {
        const log = {}; const changed = new Set();
        const add = (code, msg) => { (log[code] = log[code] || []).push(msg); };
        const items = data.erp_items_v1 || [], whs = data.erp_warehouses_v1 || [], inv = data.erp_inventory_v1 || [];
        const pur = data.erp_purchase_invoices_v1 || [], sales = data.erp_sales_invoices_v1 || [], gdns = data.erp_delivery_notes_v1 || [];

        // R0: remove simulation test records (soft delete so the deletion syncs)
        const kill = (arr, k, test) => arr.forEach(r => { if (r && !r.deleted && test(r)) { r.deleted = 1; r.isDeleted = true; changed.add(k); add('R0', k + ':' + (r.id || r.invoiceNo)); } });
        kill(items, 'erp_items_v1', r => isSim(r.id));
        kill(whs, 'erp_warehouses_v1', r => isSim(r.id));
        kill(inv, 'erp_inventory_v1', r => isSim(r.itemId) || isSim(r.warehouseId));
        kill(pur, 'erp_purchase_invoices_v1', r => isSim(r.invoiceNo) || isSim(r.originalInvoiceId) || r.supplierId === 'SIM-SUP');
        kill(sales, 'erp_sales_invoices_v1', r => isSim(r.invoiceNo) || r.customer === 'SIM-CUS');
        kill(gdns, 'erp_delivery_notes_v1', r => isSim(r.invoiceNo || r.relatedInvoice));

        // R1: stock keyed by warehouse NAME → warehouse ID (closed warehouses → دره اللاماب)
        const liveWhs = whs.filter(alive); const whIds = new Set(liveWhs.map(w => String(w.id)));
        const whByName = {}; liveWhs.forEach(w => { whByName[String(w.name || '').trim()] = String(w.id); });
        const lamabOk = whIds.has(LAMAB_WH);
        const targetFor = (k) => {
            if (whIds.has(k) || k === 'PENDING_RECEIPT') return null;
            if (whByName[k.trim()]) return whByName[k.trim()];
            if (k.includes('قيد الاستلام')) return 'PENDING_RECEIPT';
            if (lamabOk && CLOSED_WH_NAMES.includes(k.trim())) return LAMAB_WH;
            return null;
        };
        items.filter(alive).forEach(it => ['stock', 'actualStock'].forEach(f => {
            const st = it[f]; if (!st || typeof st !== 'object') return;
            Object.keys(st).forEach(k => { const t = targetFor(k); if (!t) return;
                st[t] = r4(num(st[t]) + num(st[k])); if (f === 'stock') add('R1', `${it.name}: ${k} → ${t} (${st[k]})`); delete st[k]; changed.add('erp_items_v1'); });
        }));

        // R6: inventory rows without item/warehouse ids
        const itemByName = {}; items.filter(alive).forEach(i => { itemByName[String(i.name || '').trim()] = i.id; });
        inv.filter(alive).forEach(r => {
            if (!r.itemId && itemByName[String(r.name || '').trim()]) { r.itemId = itemByName[String(r.name || '').trim()]; changed.add('erp_inventory_v1'); add('R6', `${r.name} → ${r.itemId}`); }
            const w = String(r.warehouseId || ''); if ((!w || !whIds.has(w)) && whByName[String(r.warehouse || w).trim()]) { r.warehouseId = whByName[String(r.warehouse || w).trim()]; changed.add('erp_inventory_v1'); add('R6', `${r.name} wh → ${r.warehouseId}`); }
        });

        // R7: stale duplicate GRNs (reversed in browser, never on server) — void only when the newest set fits the order EXACTLY
        const purInv = {}; pur.filter(r => alive(r) && !r.isGRN && !r.isReturn).forEach(p => { purInv[String(p.invoiceNo || p.id)] = p; });
        const grnBy = {}; pur.filter(r => alive(r) && r.isGRN).forEach(g => { (grnBy[String(g.originalInvoiceId || '')] = grnBy[String(g.originalInvoiceId || '')] || []).push(g); });
        const deletedGrns = data.erp_deleted_grns_v1 || [];
        Object.keys(grnBy).forEach(no => {
            const list = grnBy[no], p = purInv[no]; if (!no || !p || list.length < 2) return;
            const ord = {}; (p.items || []).forEach(l => { ord[key(l)] = (ord[key(l)] || 0) + q(l); });
            const lines = g => (g.items || []).filter(l => l.warehouseId !== 'PENDING_RECEIPT');
            const all = {}; let unknown = false; list.forEach(g => lines(g).forEach(l => { all[key(l)] = (all[key(l)] || 0) + q(l); if (!(key(l) in ord)) unknown = true; }));
            if (unknown || !Object.keys(all).some(k => all[k] > ord[k] + 0.0001)) return;
            const sorted = list.slice().sort((a, b) => String(b.savedAt || b.date || '').localeCompare(String(a.savedAt || a.date || '')));
            const acc = {}; const voids = [];
            sorted.forEach(g => { const ls = lines(g); const fits = ls.every(l => (acc[key(l)] || 0) + q(l) <= (ord[key(l)] || 0) + 0.0001);
                if (fits) ls.forEach(l => { acc[key(l)] = (acc[key(l)] || 0) + q(l); }); else voids.push(g); });
            const exact = Object.keys(ord).every(k => Math.abs((acc[k] || 0) - ord[k]) < 0.0001);
            if (!exact) { add('R7-review', no); return; }
            voids.forEach(g => { g.deleted = true; g.isDeleted = true; g.voidReason = 'stale_duplicate_grn'; if (!deletedGrns.includes(String(g.id))) deletedGrns.push(String(g.id)); add('R7', `${no}: ${g.id}`); });
            if (voids.length) { changed.add('erp_purchase_invoices_v1'); changed.add('erp_deleted_grns_v1'); }
        });
        data.erp_deleted_grns_v1 = deletedGrns;

        // R2: exact duplicate delivery notes that push delivered above sold
        const soldBy = {}; sales.filter(alive).forEach(s => (s.items || []).forEach(l => { const n = String(s.invoiceNo || s.id); soldBy[n] = soldBy[n] || {}; soldBy[n][key(l)] = (soldBy[n][key(l)] || 0) + q(l); }));
        const gdnByInv = () => { const m = {}; gdns.filter(alive).forEach(g => { const n = String(g.invoiceNo || g.relatedInvoice || ''); (m[n] = m[n] || []).push(g); }); return m; };
        const sig = g => (g.items || []).map(l => key(l) + ':' + r4(q(l)) + '@' + (l.warehouseId || '')).sort().join('|');
        Object.entries(gdnByInv()).forEach(([n, list]) => {
            if (!n || list.length < 2) return; const sum = {}; list.forEach(g => (g.items || []).forEach(l => { sum[key(l)] = (sum[key(l)] || 0) + q(l); }));
            if (!Object.keys(sum).some(k => sum[k] > ((soldBy[n] || {})[k] || 0) + 0.0001)) return;
            const seen = {}; list.slice().sort((a, b) => String(a.createdAt || a.date || '').localeCompare(String(b.createdAt || b.date || ''))).forEach(g => {
                const s = sig(g); if (seen[s]) { g.deleted = 1; g.status = 'voided_duplicate'; changed.add('erp_delivery_notes_v1'); add('R2', `${n}: ${g.id} (نسخة من ${seen[s]})`); } else seen[s] = g.id; });
        });

        // R3: sales delivered qty & delivery status from the (de-duplicated) delivery notes
        const DONE = ['delivered', 'Delivered_Pending_Admin', 'Admin_Closed', 'completed'];
        const byInv = gdnByInv();
        sales.filter(alive).forEach(s => {
            const n = String(s.invoiceNo || s.id); if (!byInv[n] || ['draft', 'proforma'].includes(s.status)) return;
            const del = {}; byInv[n].forEach(g => (g.items || []).forEach(l => { del[key(l)] = (del[key(l)] || 0) + q(l); }));
            let tO = 0, tD = 0, ch = false;
            (s.items || []).forEach(l => { const o = q(l), k = key(l), use = Math.min(o, del[k] || 0); del[k] = (del[k] || 0) - use; tO += o; tD += use;
                if (Math.abs(num(l.deliveredQty) - use) > 0.0001) { l.deliveredQty = use; l.remainingQty = r4(o - use); ch = true; } });
            const newSt = tD <= 0.0001 ? 'pending' : (tD + 0.0001 >= tO ? 'Delivered_Pending_Admin' : 'partial');
            const cur = s.deliveryStatus || s.status || ''; const curN = DONE.includes(cur) ? 'Delivered_Pending_Admin' : (cur === 'partial' ? 'partial' : 'pending');
            if (curN !== newSt) { s.deliveryStatus = newSt; s.isDelivered = newSt === 'Delivered_Pending_Admin'; ch = true; }
            if (ch) { if (Array.isArray(s.rows)) s.rows = s.items; changed.add('erp_sales_invoices_v1'); add('R3', `${n}: ${cur || '—'} → ${s.deliveryStatus || cur} (${r4(tD)}/${r4(tO)})`); }
        });

        // R4: raise (never lower) purchase receipt status from live GRNs
        const rank = { pending: 0, pending_receipt: 0, confirmed: 0, posted: 0, partial_received: 1, partially_received: 1, received: 2, completed: 2 };
        const grnLive = {}; pur.filter(r => alive(r) && r.isGRN).forEach(g => { (grnLive[String(g.originalInvoiceId || '')] = grnLive[String(g.originalInvoiceId || '')] || []).push(g); });
        Object.values(purInv).forEach(p => {
            const no = String(p.invoiceNo || p.id); if (['draft', 'proforma'].includes(p.status)) return;
            const hasPending = (p.items || []).some(l => l.warehouseId === 'PENDING_RECEIPT'); if (!hasPending && !grnLive[no]) return;
            const ord = {}; (p.items || []).forEach(l => { ord[key(l)] = (ord[key(l)] || 0) + q(l); });
            const rcv = {}; (grnLive[no] || []).forEach(g => (g.items || []).forEach(l => { if (l.warehouseId !== 'PENDING_RECEIPT') rcv[key(l)] = (rcv[key(l)] || 0) + q(l); }));
            let tO = 0, tR = 0; Object.keys(ord).forEach(k => { tO += ord[k]; tR += Math.min(ord[k], rcv[k] || 0); });
            const calc = tR <= 0.0001 ? 'pending' : (tR + 0.0001 >= tO ? 'received' : 'partial_received');
            const cur = p.receiptStatus || ''; const curRank = rank[cur || p.status] ?? 0;
            if (calc !== 'pending' && cur !== calc && rank[calc] >= curRank) {
                p.receiptStatus = calc; if (['confirmed', 'partial_received', 'partially_received', 'received', 'pending_receipt', 'posted', ''].includes(p.status || '')) p.status = calc;
                changed.add('erp_purchase_invoices_v1'); add('R4', `${no}: ${cur || p.status} → ${calc} (${r4(tR)}/${r4(tO)})`);
            }
        });
        return { data, changedKeys: Array.from(changed), log };
    }

    // Guard mode: the app merges data from the live site and the local server on every load, which can bring old copies back.
    // So the (idempotent) repair re-runs after every merge; once all copies are corrected it finds nothing to change.
    function runInApp() {
        try {
            const tid = String(localStorage.getItem('currentTenantId') || localStorage.getItem('tenant_id') || 'default');
            const keys = ['erp_items_v1', 'erp_warehouses_v1', 'erp_inventory_v1', 'erp_purchase_invoices_v1', 'erp_sales_invoices_v1', 'erp_delivery_notes_v1', 'erp_deleted_grns_v1'];
            const data = {}; keys.forEach(k => { try { const v = JSON.parse(localStorage.getItem(k) || '[]'); data[k] = Array.isArray(v) ? v : []; } catch (_) { data[k] = []; } });
            if (!data.erp_items_v1.length && !data.erp_sales_invoices_v1.length) return; // nothing loaded yet
            const res = run(data);
            if (!res.changedKeys.length) return;
            res.changedKeys.forEach(k => localStorage.setItem(k, JSON.stringify(res.data[k]))); // app-wrapped setItem → marks dirty → normal sync push
            const summary = {}; Object.keys(res.log).forEach(c => { if (c !== 'R7-review') summary[c] = res.log[c].length; });
            const histKey = 'magaies_inv_repair_' + VERSION + '_history_' + tid;
            let hist = []; try { hist = JSON.parse(localStorage.getItem(histKey) || '[]'); } catch (_) {}
            hist.push({ at: new Date().toISOString(), summary }); localStorage.setItem(histKey, JSON.stringify(hist.slice(-30)));
            localStorage.setItem('magaies_inv_repair_' + VERSION + '_log_' + tid, JSON.stringify(res.log).slice(0, 200000));
            if (typeof root.pushToCloud === 'function') setTimeout(() => root.pushToCloud(true), 1200);
            console.info('[inventory-repair ' + VERSION + '] corrected', summary);
        } catch (e) { console.warn('[inventory-repair] skipped:', e && e.message); }
    }
    let _t = null;
    const schedule = () => { if (_t) clearTimeout(_t); _t = setTimeout(runInApp, 900); };

    root.MagaiesInvRepair = { run, runInApp, VERSION };
    if (typeof document !== 'undefined' && !root.__MAGAIES_INV_REPAIR_NO_AUTO) {
        if (root.APP_READY) schedule(); else document.addEventListener('DBReady', schedule, { once: true });
        ['cloudDataRestored', 'strictDataReady', 'magaiesDataUpdated'].forEach(ev => root.addEventListener(ev, schedule));
    }
})(typeof window !== 'undefined' ? window : globalThis);
