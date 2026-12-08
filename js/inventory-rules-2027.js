/* Unified Inventory Rules 2027 — Authoritative `api/stock_ledger.php` client + exact offline parity fallback */
(function (global) {
    'use strict';

    const EXCL_STATUS = new Set(['draft', 'proforma', 'preliminary', 'cancelled', 'canceled', 'voided', 'void']);
    const EXCL_TYPE = new Set(['preliminary', 'draft', 'proforma']);
    const CLOSED_RES = new Set(['cancelled', 'converted', 'completed', 'closed', 'delivered', 'admin_closed']);

    function str(v) { return v == null ? '' : String(v).trim(); }
    function num(v) { const n = parseFloat(v); return Number.isFinite(n) ? n : 0; }
    function r4(v) { return Math.round((num(v) + Number.EPSILON) * 10000) / 10000; }

    function isDocExcluded(d) {
        if (!d || typeof d !== 'object') return true;
        if (d.deleted || d.isDeleted || d.is_deleted || d.isCancelled || d.isVoided || d.wasSplit) return true;
        const st = str(d.status).toLowerCase();
        if (EXCL_STATUS.has(st)) return true;
        const tp = str(d.saleType || d.type).toLowerCase();
        return EXCL_TYPE.has(tp);
    }

    function getOpeningQty(it) {
        if (!it || typeof it !== 'object') return 0;
        const keys = ['openingQty', 'opening_qty', 'openingBalance', 'opening_balance', 'openBalance', 'initialBalance', 'openingStock'];
        for (let i = 0; i < keys.length; i++) {
            const v = it[keys[i]];
            if (v !== undefined && v !== null && v !== '' && Math.abs(num(v)) > 0.00001) return num(v);
        }
        return 0;
    }

    function readStorageList(key) {
        const parseVal = (raw) => {
            if (!raw) return null;
            try {
                const p = typeof raw === 'string' ? JSON.parse(raw) : raw;
                if (Array.isArray(p)) return p;
                if (p && typeof p === 'object') return Object.values(p);
            } catch (e) {}
            return null;
        };
        const tk = typeof global.getTenantKey === 'function' ? global.getTenantKey(key) : null;
        if (global.DB_STORE) {
            if (tk && global.DB_STORE[tk]) { const r = parseVal(global.DB_STORE[tk]); if (r) return r; }
            if (global.DB_STORE[key]) { const r = parseVal(global.DB_STORE[key]); if (r) return r; }
        }
        try {
            if (tk) { const r = parseVal(localStorage.getItem(tk)); if (r) return r; }
            const r = parseVal(localStorage.getItem(key));
            if (r) return r;
        } catch (e) {}
        return [];
    }

    function resolveUnitFactor(line, item) {
        const cf = num(line.customFactor || line.factor);
        if (cf > 0) return cf;
        const un = str(line.selectedUnit || line.unitName || line.unit);
        if (item && un) {
            const list = []
                .concat(Array.isArray(item.unitsArray) ? item.unitsArray : [])
                .concat(Array.isArray(item.units) ? item.units : []);
            for (let i = 0; i < list.length; i++) {
                const u = list[i];
                if (u && str(u.name || u.unitName) === un) {
                    const f = num(u.factor || u.equiv || u.conversionFactor);
                    if (f > 0) return f;
                }
            }
        }
        return 1;
    }

    function toBaseQty(line, qty, item) {
        const lq = num(line.quantity !== undefined ? line.quantity : line.qty);
        if (line.customBaseQty !== undefined && line.customBaseQty !== null && line.customBaseQty !== '' && Math.abs(qty - lq) < 0.0001) {
            return num(line.customBaseQty);
        }
        return qty * resolveUnitFactor(line, item);
    }

    function docDate(d) {
        const raw = str(d.date || d.receiveDate || d.invoiceDate || d.savedAt || d.createdAt);
        return raw ? raw.slice(0, 10) : null;
    }

    function loadTransfersOffline() {
        const out = [];
        const seen = new Set();
        ['erp_stock_transfers_v1', 'erp_warehouse_transfers_v1'].forEach((k) => {
            readStorageList(k).forEach((tr) => {
                if (!tr || typeof tr !== 'object') return;
                const keys = [str(tr.id), str(tr.transferNo)].filter(Boolean);
                if (keys.some((x) => seen.has(x))) return;
                keys.forEach((x) => seen.add(x));
                out.push(tr);
            });
        });
        return out;
    }

    function deriveMovementsOffline() {
        const items = readStorageList('erp_items_v1').filter((x) => x && !x.deleted && !x.isDeleted && !x.is_deleted);
        const whs = readStorageList('erp_warehouses_v1').filter((x) => x && !x.deleted);
        let pur = readStorageList('erp_purchase_invoices_v1').filter((x) => x && typeof x === 'object');
        const seenPur = new Set();
        pur.forEach((p) => { [str(p.id), str(p.invoiceNo)].filter(Boolean).forEach((k) => seenPur.add(k)); });
        readStorageList('erp_purchase_receipts_v1').forEach((gr) => {
            if (!gr || gr.deleted || isDocExcluded(gr)) return;
            const gid = str(gr.id || gr.receiptNo || gr.invoiceNo);
            if (gid && !seenPur.has(gid)) { seenPur.add(gid); pur.push(Object.assign({}, gr, { id: gid, isGRN: true })); }
        });
        readStorageList('erp_purchase_returns_v1').forEach((pr) => {
            if (!pr || pr.deleted || pr.reversed || isDocExcluded(pr)) return;
            const rid = str(pr.id || pr.returnNo || pr.invoiceNo);
            if (rid && !seenPur.has(rid)) { seenPur.add(rid); pur.push(Object.assign({}, pr, { id: rid, invoiceNo: rid, isReturn: true })); }
        });
        const sales = readStorageList('erp_sales_invoices_v1').filter((x) => x && typeof x === 'object');
        const seenSal = new Set();
        sales.forEach((s) => { [str(s.id), str(s.invoiceNo)].filter(Boolean).forEach((k) => seenSal.add(k)); });
        readStorageList('erp_sales_returns_v1').forEach((sr) => {
            if (!sr || sr.deleted || sr.reversed || isDocExcluded(sr)) return;
            const rid = str(sr.id || sr.returnNo || sr.invoiceNo);
            if (rid && !seenSal.has(rid)) { seenSal.add(rid); sales.push(Object.assign({}, sr, { id: rid, invoiceNo: rid, isReturn: true })); }
        });
        const gdns = readStorageList('erp_delivery_notes_v1').filter((x) => x && typeof x === 'object');
        const resSales = readStorageList('erp_reserved_sales_v1').filter((x) => x && typeof x === 'object');
        const transfers = loadTransfersOffline();
        const invRows = readStorageList('erp_inventory_v1').filter((x) => x && typeof x === 'object');

        const byId = {}, byName = {};
        items.forEach((it) => { byId[str(it.id)] = it; byName[str(it.name)] = it; });
        const whIds = new Set(), whByName = {}, whNames = { PENDING_RECEIPT: 'قيد الاستلام' };
        whs.forEach((w) => {
            const id = str(w.id), nm = str(w.name) || id;
            if (id) { whIds.add(id); whNames[id] = nm; whByName[nm] = id; }
        });
        const whNorm = (w) => {
            const s = str(w);
            if (!s || whIds.has(s) || s === 'PENDING_RECEIPT') return s;
            if (s.indexOf('قيد الاستلام') !== -1) return 'PENDING_RECEIPT';
            return whByName[s] || s;
        };
        const itemOf = (l) => byId[str(l.itemId || l.productId)] || byName[str(l.name || l.itemName)] || null;
        const qOf = (l) => num(l.quantity !== undefined ? l.quantity : l.qty);
        const unitOf = (l) => str(l.selectedUnit || l.unitName || l.unit);
        const keyOf = (l) => { const it = itemOf(l); return str((it && it.id) || l.itemId || l.productId || l.name); };
        const defaultWh = whs[0] && whs[0].id ? str(whs[0].id) : 'UNKNOWN';

        const mv = [];
        let seq = 1;
        const push = (bucket, type, docNo, parentNo, dt, l, qty, wh, sign, party, notes, fallbackPrice) => {
            if (Math.abs(qty) < 0.00001) return;
            const it = itemOf(l);
            const f = resolveUnitFactor(l, it);
            const qb = toBaseQty(l, qty, it);
            const rawP = l.price !== undefined && l.price !== null && l.price !== '' ? num(l.price)
                : (l.unitPrice !== undefined && l.unitPrice !== null && l.unitPrice !== '' ? num(l.unitPrice) : num(fallbackPrice));
            const baseCost = rawP > 0 && f > 0 ? Math.round((rawP / f) * 1e6) / 1e6 : null;
            const wid = whNorm(wh) || 'UNKNOWN';
            mv.push({
                id: seq++, bucket, mv_type: type, doc_no: str(docNo), parent_no: parentNo ? str(parentNo) : null, mv_date: dt || null,
                item_id: str((it && it.id) || l.itemId || l.productId || l.name),
                item_name: str((it && it.name) || l.name || l.itemName),
                warehouse_id: wid, warehouse_name: whNames[wid] || (wid === 'UNKNOWN' ? 'مخزن غير محدد' : wid),
                qty: r4(sign * qty), unit: unitOf(l), factor: f,
                qty_base: r4(sign * qb), base_unit: str((it && (it.baseUnit || it.unit)) || ''),
                unit_cost: rawP > 0 ? rawP : null, base_unit_cost: baseCost,
                line_value: baseCost !== null ? Math.round(Math.abs(qb) * baseCost * 10000) / 10000 : null,
                party: str(party), notes: notes ? String(notes).slice(0, 250) : null
            });
        };

        // 0. Item Opening Balances
        items.forEach((it) => {
            const iid = str(it.id); if (!iid) return;
            const opQty = getOpeningQty(it);
            if (Math.abs(opQty) <= 0.00001) return;
            let opWh = str(it.openingBalanceWarehouseId || it.warehouseId || it.warehouse || it.defaultWarehouse || defaultWh);
            if (opWh.toUpperCase() === 'PENDING_RECEIPT') opWh = defaultWh;
            const opCost = num(it.costPrice || it.averageCost || it.purchasePrice) || (opQty > 0 && num(it.openingValue) > 0 ? num(it.openingValue) / opQty : 0);
            const opDt = str(it.openingDate || it.createdAt || it.created_at || '2000-01-01').slice(0, 10) || null;
            push('actual', 'opening', 'OPEN-' + iid, null, opDt, {
                itemId: iid, name: it.name, quantity: Math.abs(opQty), customBaseQty: Math.abs(opQty), customFactor: 1, unit: it.baseUnit || it.unit || '', price: opCost || null
            }, Math.abs(opQty), opWh, opQty >= 0 ? 1 : -1, 'رصيد افتتاحي', 'رصيد أول المدة لبطاقة الصنف', opCost || null);
        });

        const seenAdjDocs = new Set();

        // 1. Purchases, GRNs, Returns, Adjustments
        const grnBy = {};
        pur.forEach((p, gi) => {
            if (!p.isGRN || isDocExcluded(p)) return;
            const refs = [...new Set([p.originalInvoiceId, p.originalInvoiceNo, p.relatedInvoice, p.invoiceId, p.parentInvoiceId].map(str).filter(Boolean))];
            refs.forEach((ref) => { if (!grnBy[ref]) grnBy[ref] = {}; grnBy[ref][gi] = p; });
        });
        pur.forEach((p) => {
            if (p.isGRN || isDocExcluded(p)) return;
            const no = str(p.invoiceNo || p.id), party = str(p.supplierName || p.vendorName || p.supplier);
            const lines = p.items || p.lines || [];
            if (p.isReturn) {
                lines.forEach((l) => {
                    const wh = l.warehouseId || p.warehouseId || p.warehouse || '';
                    if (whNorm(wh) === 'PENDING_RECEIPT') return;
                    push('actual', 'pur_return', no, p.originalInvoiceId || null, docDate(p), l, Math.abs(qOf(l)), wh, -1, party, 'مرتجع مشتريات');
                });
                return;
            }
            if (p.isAdjustment || p.type === 'stocktake_adjustment') {
                if (no) seenAdjDocs.add(no);
                lines.forEach((l) => {
                    const qv = qOf(l);
                    push('actual', 'adjustment', no, null, docDate(p), l, Math.abs(qv), l.warehouseId || p.warehouseId || p.warehouse || '', qv >= 0 ? 1 : -1, party || 'تسوية جردية', p.notes || 'تسوية جردية');
                });
                return;
            }
            const parentPrices = {};
            lines.forEach((pl) => { const pk = keyOf(pl); if (!parentPrices[pk] && num(pl.price) > 0) parentPrices[pk] = num(pl.price); });
            const matchedMap = Object.assign({}, str(p.invoiceNo) ? (grnBy[str(p.invoiceNo)] || {}) : {}, str(p.id) ? (grnBy[str(p.id)] || {}) : {});
            const grns = Object.values(matchedMap);
            const recSt = str(p.receiptStatus).toLowerCase();
            const isDocPendingRec = ['pending_receipt', 'pending', 'partially_received', 'partial_received'].includes(recSt);
            if (!grns.length) {
                lines.forEach((l) => {
                    const wh = l.warehouseId || p.warehouseId || p.warehouse || '';
                    const nWh = whNorm(wh);
                    if (!nWh || nWh === 'PENDING_RECEIPT' || isDocPendingRec || /(قيد الاستلام|بالطريق|تحت الاستلام)/.test(String(wh))) {
                        push('pending_in', 'pending_in', no, null, docDate(p), l, qOf(l), 'PENDING_RECEIPT', 1, party, 'مطلوب كاملاً: ' + r4(qOf(l)));
                    } else {
                        push('actual', 'purchase', no, null, docDate(p), l, qOf(l), wh, 1, party, 'شراء مباشر للمخزن');
                    }
                });
                return;
            }
            const rcvBase = {};
            grns.forEach((g) => {
                (g.items || g.lines || []).forEach((l) => {
                    if ((l.warehouseId || '') === 'PENDING_RECEIPT' || qOf(l) <= 0) return;
                    const k = keyOf(l);
                    push('actual', 'grn', str(g.id), no, docDate(g), l, qOf(l), l.warehouseId || g.warehouse || '', 1, party, 'استلام من فاتورة ' + no, parentPrices[k] || null);
                    rcvBase[k] = (rcvBase[k] || 0) + toBaseQty(l, qOf(l), itemOf(l));
                });
            });
            lines.forEach((l) => {
                const it = itemOf(l), ordB = toBaseQty(l, qOf(l), it), k = keyOf(l);
                const use = Math.min(ordB, rcvBase[k] || 0); rcvBase[k] = (rcvBase[k] || 0) - use;
                const remB = ordB - use;
                if (remB > 0.0001) {
                    const f = resolveUnitFactor(l, it) || 1;
                    push('pending_in', 'pending_in', no, null, docDate(p), l, remB / f, 'PENDING_RECEIPT', 1, party, 'متبقي قيد الاستلام من فاتورة ' + no);
                }
            });
        });

        // 2. Sales, GDNs, Returns
        const gdnBy = {};
        gdns.forEach((g, gi) => {
            if (isDocExcluded(g)) return;
            const refs = [...new Set([g.invoiceNo, g.relatedInvoice, g.invoiceId, g.originalInvoiceId].map(str).filter(Boolean))];
            refs.forEach((ref) => { if (!gdnBy[ref]) gdnBy[ref] = {}; gdnBy[ref][gi] = g; });
        });
        const salesWh = (s, l) => str((l && l.deliveredWarehouseId) || s.deliveredWarehouse || (l && l.warehouseId) || s.warehouseId || s.warehouse);
        sales.forEach((s) => {
            if (isDocExcluded(s)) return;
            const no = str(s.invoiceNo || s.id), party = str(s.customerName || s.customer), invWh = salesWh(s, {});
            const lines = s.items || [];
            if (s.isReturn || s.type === 'sales_return') {
                lines.forEach((l) => push('actual', 'sale_return', no, s.originalInvoiceId || null, docDate(s), l, Math.abs(qOf(l)), salesWh(s, l), 1, party, 'مرتجع مبيعات'));
                return;
            }
            if (s.status === 'reserved') {
                lines.forEach((l) => push('reserved', 'reserved', no, null, docDate(s), l, Math.abs(qOf(l)), salesWh(s, l), -1, party, 'فاتورة حجز مبيعات'));
                return;
            }
            const parentPrices = {};
            lines.forEach((sl) => { const sk = keyOf(sl), pr = num(sl.price || sl.unitPrice); if (!parentPrices[sk] && pr > 0) parentPrices[sk] = pr; });
            const notes = Object.values(Object.assign({}, str(s.invoiceNo) ? (gdnBy[str(s.invoiceNo)] || {}) : {}, str(s.id) ? (gdnBy[str(s.id)] || {}) : {}));
            if (notes.length) {
                const delB = {};
                notes.forEach((g) => {
                    (g.items || []).forEach((l) => {
                        if (qOf(l) <= 0) return;
                        const k = keyOf(l);
                        push('actual', 'gdn', str(g.id || g.deliveryNo), no, docDate(g), l, qOf(l), l.warehouseId || g.warehouseId || invWh, -1, party, 'تسليم لفاتورة ' + no, parentPrices[k] || null);
                        delB[k] = (delB[k] || 0) + toBaseQty(l, qOf(l), itemOf(l));
                    });
                });
                lines.forEach((l) => {
                    const it = itemOf(l), ordB = toBaseQty(l, qOf(l), it), k = keyOf(l);
                    const use = Math.min(ordB, delB[k] || 0); delB[k] = (delB[k] || 0) - use;
                    const remB = ordB - use;
                    if (remB > 0.0001) {
                        const f = resolveUnitFactor(l, it) || 1;
                        push('reserved', 'reserved', no, null, docDate(s), l, remB / f, salesWh(s, l), -1, party, 'متبقي محجوز قيد التسليم');
                    }
                });
                return;
            }
            const st = str(s.deliveryStatus || s.status).toLowerCase();
            const isPendingSplit = ['pending_delivery', 'pending', 'split_pending', 'awaiting_delivery', 'undelivered'].includes(st)
                || (!!s.isSplit && !s.isDelivered && st === '');
            const isPartialDel = ['partial', 'partial_delivery', 'partially_delivered'].includes(st);
            lines.forEach((l) => {
                const wh = salesWh(s, l), o = qOf(l);
                if (isPendingSplit) {
                    push('reserved', 'reserved', no, null, docDate(s), l, o, wh, -1, party, 'حجز كامل قيد التسليم/التقسيم');
                } else if (isPartialDel) {
                    const d = Math.min(o, num(l.deliveredQty));
                    push('actual', 'sale', no, null, docDate(s), l, d, wh, -1, party, 'تسليم جزئي من فاتورة ' + no);
                    if (o - d > 0.0001) push('reserved', 'reserved', no, null, docDate(s), l, o - d, wh, -1, party, 'متبقي محجوز قيد التسليم');
                } else {
                    push('actual', 'sale', no, null, docDate(s), l, o, wh, -1, party, 'بيع مباشر وتسليم فوري');
                }
            });
        });

        // 3. Dedicated Reserved Sales
        resSales.forEach((rs) => {
            if (isDocExcluded(rs) || CLOSED_RES.has(str(rs.status || 'active').toLowerCase())) return;
            const no = str(rs.reservationNo || rs.invoiceNo || rs.id || 'RES'), party = str(rs.customerName || rs.customer), rWh = rs.warehouseId || rs.warehouse || '';
            (rs.items || []).forEach((l) => {
                const rem = l.remainingQty !== undefined ? num(l.remainingQty) : Math.max(0, qOf(l) - num(l.deliveredQty));
                if (rem > 0.0001) push('reserved', 'reserved', no, null, docDate(rs), l, rem, l.warehouseId || rWh, -1, party, 'حجز مبيعات نشط');
            });
        });

        // 4. Warehouse Transfers (stock_transfers + warehouse_transfers)
        transfers.forEach((tr) => {
            if (isDocExcluded(tr)) return;
            const no = str(tr.transferNo || tr.id || 'TRF');
            if (no) seenAdjDocs.add(no);
            const fromWh = str(tr.fromWarehouseId || tr.fromWarehouse || tr.fromName);
            const toWh = str(tr.toWarehouseId || tr.toWarehouse || tr.toName);
            const trItems = Array.isArray(tr.items) && tr.items.length ? tr.items : ((tr.itemId || tr.itemName || tr.name) ? [tr] : []);
            trItems.forEach((l) => {
                const qv = Math.abs(qOf(l)); if (qv <= 0.0001) return;
                if (fromWh) push('actual', 'transfer_out', no, null, docDate(tr), l, qv, fromWh, -1, 'تحويل مخزني', 'تحويل صادر إلى ' + (whNames[whNorm(toWh)] || toWh));
                if (toWh) push('actual', 'transfer_in', no, null, docDate(tr), l, qv, toWh, 1, 'تحويل مخزني', 'تحويل وارد من ' + (whNames[whNorm(fromWh)] || fromWh));
            });
        });

        // 5. Inventory table adjustments / transfers
        invRows.forEach((ir) => {
            if (isDocExcluded(ir)) return;
            const t = str(ir.type || ir.movementType || ir.mv_type).toLowerCase();
            const isAdj = !!ir.isAdjustment || ['adjustment', 'stocktake_adjustment', 'stock_adjustment', 'damage', 'shrinkage'].includes(t);
            const isTrf = !!ir.isTransfer || ['transfer', 'transfer_in', 'transfer_out', 'warehouse_transfer'].includes(t);
            if (!isAdj && !isTrf) return;
            const docNo = str(ir.voucherNo || ir.refNo || ir.transferNo || ir.docNo || ir.id);
            if (docNo && seenAdjDocs.has(docNo)) return;
            if (docNo) seenAdjDocs.add(docNo);
            const dtIr = docDate(ir);
            if (Array.isArray(ir.items) && ir.items.length) {
                ir.items.forEach((l) => {
                    const qv = qOf(l); if (Math.abs(qv) <= 0.00001) return;
                    if (isTrf) {
                        const fW = ir.fromWarehouseId || ir.fromWarehouse || '', tW = ir.toWarehouseId || ir.toWarehouse || '';
                        if (fW) push('actual', 'transfer_out', docNo || 'TRF-INV', null, dtIr, l, Math.abs(qv), fW, -1, 'تحويل مخزني', 'تحويل صادر');
                        if (tW) push('actual', 'transfer_in', docNo || 'TRF-INV', null, dtIr, l, Math.abs(qv), tW, 1, 'تحويل مخزني', 'تحويل وارد');
                    } else {
                        push('actual', 'adjustment', docNo || 'ADJ-INV', null, dtIr, l, Math.abs(qv), l.warehouseId || ir.warehouseId || ir.warehouse || defaultWh, qv >= 0 ? 1 : -1, 'تسوية جردية', ir.notes || 'تسوية جردية');
                    }
                });
            } else {
                const qv = num(ir.diff !== undefined ? ir.diff : (ir.delta !== undefined ? ir.delta : (ir.quantity !== undefined ? ir.quantity : ir.qty)));
                if (Math.abs(qv) <= 0.00001) return;
                const ln = { itemId: ir.itemId || ir.productId || '', name: ir.itemName || ir.name || '', quantity: Math.abs(qv), factor: num(ir.factor) || 1, price: ir.costPrice };
                if (isTrf) {
                    const fW = ir.fromWarehouseId || ir.fromWarehouse || (t === 'transfer_out' ? (ir.warehouseId || ir.warehouse || '') : '');
                    const tW = ir.toWarehouseId || ir.toWarehouse || (t === 'transfer_in' ? (ir.warehouseId || ir.warehouse || '') : '');
                    if (fW) push('actual', 'transfer_out', docNo || 'TRF-INV', null, dtIr, ln, Math.abs(qv), fW, -1, 'تحويل مخزني', 'تحويل صادر');
                    if (tW) push('actual', 'transfer_in', docNo || 'TRF-INV', null, dtIr, ln, Math.abs(qv), tW, 1, 'تحويل مخزني', 'تحويل وارد');
                } else {
                    push('actual', 'adjustment', docNo || 'ADJ-INV', null, dtIr, ln, Math.abs(qv), ir.warehouseId || ir.warehouse || defaultWh, qv >= 0 ? 1 : -1, 'تسوية جردية', ir.notes || 'تسوية مخزنية');
                }
            }
        });

        mv.sort((a, b) => (a.mv_date || '0000-00-00').localeCompare(b.mv_date || '0000-00-00') || (a.id - b.id));
        return { movements: mv, warehouses: whNames, itemsById: byId };
    }

    function computeBalancesOffline(opts) {
        opts = opts || {};
        const { movements, warehouses, itemsById } = deriveMovementsOffline();
        const from = str(opts.from), to = str(opts.to), itemF = str(opts.item), whF = str(opts.wh);
        const costAcc = {};
        movements.forEach((m) => {
            if (m.bucket === 'actual' && (m.mv_type === 'purchase' || m.mv_type === 'grn') && m.base_unit_cost > 0 && m.base_unit_cost < 1e8) {
                if (!costAcc[m.item_id]) costAcc[m.item_id] = { v: 0, q: 0 };
                costAcc[m.item_id].v += Math.abs(m.qty_base) * m.base_unit_cost;
                costAcc[m.item_id].q += Math.abs(m.qty_base);
            }
        });
        const map = {};
        movements.forEach((m) => {
            if (itemF && m.item_id !== itemF) return;
            if (whF && m.warehouse_id !== whF) return;
            if (to && m.mv_date && m.mv_date > to) return;
            const k = m.item_id + '|' + m.warehouse_id;
            if (!map[k]) {
                const it = itemsById[m.item_id] || {};
                const ca = costAcc[m.item_id];
                const avgC = (ca && ca.q > 0) ? (ca.v / ca.q) : num(it.averageCost || it.costPrice || it.purchasePrice);
                map[k] = {
                    item_id: m.item_id, item_name: m.item_name || it.name || '', warehouse_id: m.warehouse_id,
                    base_unit: m.base_unit || it.baseUnit || it.unit || '',
                    actual: 0, opening_base: 0, pending_in: 0, reserved: 0, total_in: 0, total_out: 0,
                    avg_cost_base: r4(avgC), sell_price_base: num(it.sellingPrice || it.salePrice || it.price),
                    min_limit: num(it.minLimit || it.reorderLevel)
                };
            }
            const r = map[k];
            const inPeriod = !from || !m.mv_date || m.mv_date >= from;
            if (m.bucket === 'actual') {
                r.actual += m.qty_base;
                if (!inPeriod) r.opening_base += m.qty_base;
                else if (m.qty_base > 0) r.total_in += m.qty_base;
                else r.total_out += Math.abs(m.qty_base);
            } else if (m.bucket === 'pending_in') {
                r.pending_in += m.qty_base;
            } else if (m.bucket === 'reserved') {
                r.reserved += -m.qty_base;
            }
        });
        const rows = Object.values(map).map((r) => {
            r.actual = r4(r.actual); r.opening_base = r4(r.opening_base);
            r.pending_in = r4(r.pending_in); r.reserved = r4(r.reserved);
            r.total_in = r4(r.total_in); r.total_out = r4(r.total_out);
            r.opening_qty = r.opening_base; r.period_in = r.total_in; r.period_out = r.total_out;
            r.closing_qty = r.actual;
            r.actual_qty = r.actual;
            r.reserved_qty = r.reserved;
            r.available = r4(r.actual - r.reserved);
            r.available_to_sell = r.available;
            return r;
        });
        return { source: 'offline', rows, warehouses };
    }

    function computeItemCardOffline(opts) {
        opts = opts || {};
        const { movements, warehouses } = deriveMovementsOffline();
        const itemF = str(opts.item), whF = str(opts.wh), from = str(opts.from), to = str(opts.to);
        let run = 0, opening = 0;
        const out = [];
        movements.forEach((m) => {
            if (m.bucket !== 'actual' || m.item_id !== itemF) return;
            if (whF && m.warehouse_id !== whF) return;
            if (from && m.mv_date && m.mv_date < from) { opening += m.qty_base; run += m.qty_base; return; }
            if (to && m.mv_date && m.mv_date > to) return;
            run += m.qty_base;
            out.push(Object.assign({}, m, { running_base: r4(run) }));
        });
        return { source: 'offline', card: { opening_base: r4(opening), closing_base: r4(run), movements: out }, warehouses };
    }

    function computeDrilldownOffline(opts) {
        opts = opts || {};
        const { movements, warehouses } = deriveMovementsOffline();
        const mode = str(opts.mode || 'all'), itemF = str(opts.item), whF = str(opts.wh), from = str(opts.from), to = str(opts.to);
        let openAct = 0, openRes = 0, openPend = 0, sumIn = 0, sumOut = 0, sumRes = 0, sumPend = 0;
        movements.forEach((m) => {
            if (itemF && m.item_id !== itemF) return;
            if (whF && mode !== 'pending_in' && m.warehouse_id !== whF) return;
            if (from && m.mv_date && m.mv_date < from) {
                if (m.bucket === 'actual') openAct += m.qty_base;
                else if (m.bucket === 'reserved') openRes += m.qty_base;
                else if (m.bucket === 'pending_in') openPend += m.qty_base;
            }
        });
        let run = (mode === 'in' || mode === 'out') ? 0 : (mode === 'reserved' ? openRes : (mode === 'pending_in' ? openPend : (mode === 'available' ? openAct + openRes : openAct)));
        const openingRun = run;
        const rows = [];
        movements.forEach((m) => {
            if (itemF && m.item_id !== itemF) return;
            if (whF && mode !== 'pending_in' && m.warehouse_id !== whF) return;
            if (from && m.mv_date && m.mv_date < from) return;
            if (to && m.mv_date && m.mv_date > to) return;
            if (mode === 'actual' && m.bucket !== 'actual') return;
            if (mode === 'in' && !(m.bucket === 'actual' && m.qty_base > 0)) return;
            if (mode === 'out' && !(m.bucket === 'actual' && m.qty_base < 0)) return;
            if (mode === 'reserved' && m.bucket !== 'reserved') return;
            if (mode === 'pending_in' && m.bucket !== 'pending_in') return;
            if (mode === 'available' && m.bucket !== 'actual' && m.bucket !== 'reserved') return;
            if (m.bucket === 'actual') { if (m.qty_base > 0) sumIn += m.qty_base; else sumOut += Math.abs(m.qty_base); run += m.qty_base; }
            else if (m.bucket === 'reserved') { sumRes += Math.abs(m.qty_base); if (mode === 'available' || mode === 'reserved') run += m.qty_base; }
            else if (m.bucket === 'pending_in') { sumPend += m.qty_base; if (mode === 'pending_in') run += m.qty_base; }
            rows.push(Object.assign({}, m, { running_base: r4(run) }));
        });
        const actualNet = r4(openAct + sumIn - sumOut);
        const cumRes = r4(Math.abs(openRes) + sumRes);
        const cumPend = r4(openPend + sumPend);
        return {
            source: 'offline', warehouses,
            drill: {
                mode, movements: rows,
                totals: {
                    count: rows.length, opening_base: r4(openingRun), opening_qty: r4(openingRun),
                    in_base: r4(sumIn), period_in: r4(sumIn), out_base: r4(sumOut), period_out: r4(sumOut),
                    closing_qty: r4(run), actual_base: actualNet, reserved_base: cumRes,
                    pending_in_base: cumPend, available_base: r4(actualNet - cumRes)
                }
            }
        };
    }

    async function fetchApiJson(params) {
        const qs = new URLSearchParams();
        Object.keys(params || {}).forEach((k) => { if (params[k] !== undefined && params[k] !== null && params[k] !== '') qs.set(k, params[k]); });
        const ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
        const timer = ctrl ? setTimeout(() => ctrl.abort(), 8000) : null;
        try {
            const resp = await fetch('api/stock_ledger.php?' + qs.toString(), {
                credentials: 'same-origin', cache: 'no-store', signal: ctrl ? ctrl.signal : undefined
            });
            if (!resp.ok) throw new Error('HTTP ' + resp.status);
            const data = await resp.json();
            if (!data || !data.success) throw new Error((data && data.error) || 'Ledger API error');
            return data;
        } finally {
            if (timer) clearTimeout(timer);
        }
    }

    const _cache = { balances: null, itemCards: {}, drilldowns: {} };

    function getAvailableToSell(itemId, whId) {
        const iid = str(itemId);
        const wid = str(whId);
        const offline = computeBalancesOffline({ item: iid, wh: wid || undefined });
        const matched = (offline.rows || []).filter((r) => r.warehouse_id !== 'PENDING_RECEIPT' && (!wid || str(r.warehouse_id) === wid));
        if (matched.length > 0) {
            const actual_qty = r4(matched.reduce((s, r) => s + num(r.actual_qty !== undefined ? r.actual_qty : r.actual), 0));
            const reserved_qty = r4(matched.reduce((s, r) => s + num(r.reserved_qty !== undefined ? r.reserved_qty : r.reserved), 0));
            const pending_in = r4(matched.reduce((s, r) => s + num(r.pending_in), 0));
            return { item_id: iid, warehouse_id: wid, actual_qty, reserved_qty, available_to_sell: r4(actual_qty - reserved_qty), pending_in, source: 'ledger' };
        }
        if (_cache.balances && Array.isArray(_cache.balances.rows)) {
            const cRows = _cache.balances.rows.filter((r) => str(r.item_id) === iid && r.warehouse_id !== 'PENDING_RECEIPT' && (!wid || str(r.warehouse_id) === wid));
            if (cRows.length > 0) {
                const actual_qty = r4(cRows.reduce((s, r) => s + num(r.actual_qty !== undefined ? r.actual_qty : r.actual), 0));
                const reserved_qty = r4(cRows.reduce((s, r) => s + num(r.reserved_qty !== undefined ? r.reserved_qty : r.reserved), 0));
                return { item_id: iid, warehouse_id: wid, actual_qty, reserved_qty, available_to_sell: r4(actual_qty - reserved_qty), pending_in: 0, source: 'cache' };
            }
        }
        const items = readStorageList('erp_items_v1');
        const it = items.find((x) => x && str(x.id) === iid);
        let cardAct = 0, cardRes = 0;
        if (it) {
            if (wid && it.actualStock && it.actualStock[wid] !== undefined) cardAct = num(it.actualStock[wid]);
            else if (wid && it.stock && it.stock[wid] !== undefined) cardAct = num(it.stock[wid]);
            else if (!wid && it.stock && typeof it.stock === 'object') cardAct = Object.keys(it.stock).reduce((s, k) => k === 'PENDING_RECEIPT' ? s : s + num(it.stock[k]), 0);
            if (wid && it.reservedStock && it.reservedStock[wid] !== undefined) cardRes = num(it.reservedStock[wid]);
        }
        return { item_id: iid, warehouse_id: wid, actual_qty: r4(cardAct), reserved_qty: r4(cardRes), available_to_sell: r4(cardAct - cardRes), pending_in: 0, source: 'card' };
    }

    async function fetchLedgerBalances(opts) {
        opts = opts || {};
        try {
            const data = await fetchApiJson({ action: 'balances', item: opts.item, wh: opts.wh, cat: opts.cat, from: opts.from, to: opts.to });
            const normRows = (data.rows || []).map((r) => {
                const act = r4(r.actual_qty !== undefined ? r.actual_qty : r.actual);
                const resv = r4(r.reserved_qty !== undefined ? r.reserved_qty : r.reserved);
                const ats = r4(r.available_to_sell !== undefined ? r.available_to_sell : (act - resv));
                return Object.assign({}, r, { actual_qty: act, reserved_qty: resv, available_to_sell: ats, available: ats });
            });
            const res = { source: 'server', rows: normRows, warehouses: data.warehouses || {}, usd_rate: data.usd_rate || 1 };
            _cache.balances = res;
            return res;
        } catch (e) {
            const res = computeBalancesOffline(opts);
            _cache.balances = res;
            return res;
        }
    }

    async function fetchLedgerItemCard(opts) {
        opts = opts || {};
        const ck = [str(opts.item), str(opts.wh), str(opts.from), str(opts.to)].join('|');
        try {
            const data = await fetchApiJson({ action: 'item_card', item: opts.item, wh: opts.wh, from: opts.from, to: opts.to });
            const res = { source: 'server', card: data.card || { opening_base: 0, closing_base: 0, movements: [] }, warehouses: data.warehouses || {} };
            _cache.itemCards[ck] = res;
            return res;
        } catch (e) {
            const res = computeItemCardOffline(opts);
            _cache.itemCards[ck] = res;
            return res;
        }
    }

    async function fetchLedgerDrilldown(opts) {
        opts = opts || {};
        const ck = [str(opts.mode || 'all'), str(opts.item), str(opts.wh), str(opts.from), str(opts.to)].join('|');
        try {
            const data = await fetchApiJson({ action: 'drilldown', mode: opts.mode || 'all', item: opts.item, wh: opts.wh, cat: opts.cat, from: opts.from, to: opts.to });
            const res = { source: 'server', drill: data.drill || { movements: [], totals: {} }, warehouses: data.warehouses || {} };
            _cache.drilldowns[ck] = res;
            return res;
        } catch (e) {
            const res = computeDrilldownOffline(opts);
            _cache.drilldowns[ck] = res;
            return res;
        }
    }

    function mvTypeMeta(mv) {
        const t = str(mv.mv_type).toLowerCase();
        const doc = str(mv.doc_no), par = str(mv.parent_no);
        const qb = num(mv.qty_base);
        switch (t) {
            case 'opening': return { code: 'OPEN', dir: 'open', label: 'رصيد افتتاحي (أول المدة)', color: '#6366f1', url: 'item-ledger.php?item=' + encodeURIComponent(mv.item_id || '') };
            case 'purchase': return { code: 'PURCHASE', dir: 'in', label: 'فاتورة مشتريات', color: '#10b981', url: 'purchase.php?id=' + encodeURIComponent(doc) };
            case 'grn': return { code: 'PURCHASE', dir: 'in', label: 'مذكرة استلام مخزني (GRN)', color: '#10b981', url: 'purchase-receipt.php?id=' + encodeURIComponent(doc), isGRN: true };
            case 'pur_return': return { code: 'RETURN', dir: 'out', label: 'مردودات مشتريات', color: '#f43f5e', url: 'purchase-return.php?id=' + encodeURIComponent(doc) };
            case 'sale': return { code: 'SALE', dir: 'out', label: 'فاتورة مبيعات', color: '#ef4444', url: 'direct-sales.php?id=' + encodeURIComponent(doc) };
            case 'gdn': return { code: 'SALE', dir: 'out', label: 'إذن تسليم مبيعات (GDN)', color: '#ef4444', url: 'direct-sales.php?id=' + encodeURIComponent(par || doc) };
            case 'sale_return': return { code: 'RETURN', dir: 'in', label: 'مردودات مبيعات', color: '#38bdf8', url: 'sales-invoice.php?id=' + encodeURIComponent(doc) };
            case 'transfer_out': return { code: 'TRANSFER', dir: 'out', label: 'تحويل مخزني (صادر)', color: '#a855f7', url: 'inventory-adjustment.php?tab=transfer&id=' + encodeURIComponent(doc) };
            case 'transfer_in': return { code: 'TRANSFER', dir: 'in', label: 'تحويل مخزني (وارد)', color: '#22d3ee', url: 'inventory-adjustment.php?tab=transfer&id=' + encodeURIComponent(doc) };
            case 'adjustment': return { code: 'ADJUST', dir: qb >= 0 ? 'in' : 'out', label: qb >= 0 ? 'تسوية جردية (زيادة)' : 'تسوية جردية (عجز)', color: '#f97316', url: 'inventory-adjustment.php?tab=history' };
            case 'pending_in': return { code: 'PENDING_GRN', dir: 'in', label: '⏳ بضاعة قيد الاستلام', color: '#f59e0b', url: 'smart-logistics.php?mode=purchases&inv=' + encodeURIComponent(doc) };
            case 'reserved': return { code: 'RESERVED', dir: 'out', label: '🔒 محجوز قيد التسليم', color: '#fbbf24', url: 'direct-sales.php?id=' + encodeURIComponent(doc) };
            default: return { code: 'OTHER', dir: qb >= 0 ? 'in' : 'out', label: t || 'حركة مخزنية', color: '#94a3b8', url: '' };
        }
    }

    global.InventoryRules2027 = {
        VERSION: '2027.2',
        isDocExcluded, getOpeningQty, readStorageList, resolveUnitFactor, toBaseQty,
        deriveMovementsOffline, computeBalancesOffline, computeItemCardOffline, computeDrilldownOffline,
        getAvailableToSell, fetchLedgerBalances, fetchLedgerItemCard, fetchLedgerDrilldown, mvTypeMeta,
        cache: _cache
    };
})(window);
