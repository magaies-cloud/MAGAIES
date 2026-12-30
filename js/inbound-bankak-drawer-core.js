// =============================================================
// InboundBankakManager - Client-Side Controller
// =============================================================
window.InboundBankakManager = {
    receipts: [],
    banks: [],
    policy: {},
    selectedBankId: '',
    knownReceiptIds: new Set(),
    syncedVoucherNos: new Set(),
    _hasInitialLoaded: false,
    activeFilter: 'all',
    activeCustomerKey: 'all',
    currentReceiptForAlert: null,

    getActiveTenantId: function() {
        return String(
            (window.SERVER_TENANT && window.SERVER_TENANT.id)
            || (JSON.parse(localStorage.getItem('user') || '{}').tenant_id)
            || localStorage.getItem('currentTenantId')
            || (window.INBOUND_ACTIVE_TENANT || '')
        ).trim();
    },

    _restoreFastListSnap: function() {
        try {
            const snap = JSON.parse(sessionStorage.getItem('mg_inb_snap_v1_' + this.getActiveTenantId()) || 'null');
            if (snap && Array.isArray(snap.data) && snap.data.length) {
                if (!this.receipts.length) this.receipts = snap.data;
                if (snap.stats) this.updateStats(snap.stats);
                return true;
            }
        } catch (_) {}
        return false;
    },

    init: function() {
        this._restoreFastListSnap();
        const mKey = 'mg_inb_msync_' + this.getActiveTenantId();
        if ((Date.now() - Number(sessionStorage.getItem(mKey) || 0)) > 180000) {
            sessionStorage.setItem(mKey, String(Date.now()));
            setTimeout(() => this.syncMasterDataFromServer(), 600);
        }
        this.refreshReceipts();
        try {
            if (new URLSearchParams(window.location.search).get('open_platform') === '1') {
                setTimeout(() => { if (typeof this.openDrawer === 'function') this.openDrawer(); }, 180);
            }
        } catch (_) {}
        
        // Real-Time Ultra-Fast Polling every 2.5 seconds for live detection
        setInterval(() => {
            if (document.hidden) return;
            const ov = document.getElementById('inbound-bankak-drawer-overlay');
            const isOpen = ov && ov.style.display && ov.style.display !== 'none';
            const conn = navigator.connection || {}; const slow = Boolean(conn.saveData || /2g/i.test(conn.effectiveType || ''));
            const bgWait = slow ? 120000 : 45000;
            if (navigator.onLine !== false && (isOpen || !this._lastBgPoll || (Date.now() - this._lastBgPoll > bgWait))) {
                this._lastBgPoll = Date.now();
                this.refreshReceipts(true);
            }
        }, 3000);

        // Check URL parameters for Deep Linking (e.g. ?action=inspect_receipt&receipt_id=123)
        const params = new URLSearchParams(window.location.search);
        if (params.get('open_platform') === '1') {
            setTimeout(() => this.openDrawer(), 220);
        }
        if (params.get('action') === 'inspect_receipt' || params.get('receipt_id')) {
            const rId = params.get('receipt_id');
            setTimeout(() => {
                this.inspectById(rId);
            }, 800);
        }

        // Check if a batch of WhatsApp receipts was queued to load into multi-cash-payment.php
        try {
            const pendingBatchJson = sessionStorage.getItem('erp_wa_batch_to_load');
            if (pendingBatchJson && document.getElementById('accounts-blocks-container')) {
                sessionStorage.removeItem('erp_wa_batch_to_load');
                const batchIds = JSON.parse(pendingBatchJson);
                if (Array.isArray(batchIds) && batchIds.length > 0) {
                    setTimeout(() => {
                        this._populateBatchIntoCurrentMultiVoucher(batchIds);
                    }, 900);
                }
            }
        } catch (e) {}
    },

    getAvailableBanks: function() {
        if (Array.isArray(this.banks) && this.banks.length > 0) return this.banks;
        try {
            const getTenantKey = window.getTenantKey || ((k) => k);
            const raw = JSON.parse(localStorage.getItem(getTenantKey('erp_banks_v1')) || localStorage.getItem('erp_banks_v1') || '[]');
            if (Array.isArray(raw)) {
                return raw.filter(b => b && !b.deleted && !b.isDeactivated && b.type !== 'safe');
            }
        } catch (e) {}
        return [];
    },

    getAllReceivingAccounts: function() {
        const getTK = window.getTenantKey || ((k) => k);
        const rd = (k) => { try { const a = JSON.parse(localStorage.getItem(getTK(k)) || localStorage.getItem(k) || '[]'); return Array.isArray(a) ? a.filter(x => x && !x.deleted && !x.isDeactivated) : []; } catch (_) { return []; } };
        const banks = this.getAvailableBanks().map(b => ({ val: 'bank-' + String(b.id).replace(/^bank-/, ''), rawId: String(b.id), name: b.name || b.bankName || '', grp: 'البنوك', icon: '' }));
        const sups  = rd('erp_suppliers_v1').map(s => ({ val: 'supp-' + String(s.id).replace(/^supp-/, ''), rawId: String(s.id), name: s.name || s.supplierName || '', grp: 'الموردين', icon: '' }));
        const custs = rd('erp_customers_v1').map(c => ({ val: 'cust-' + String(c.id).replace(/^cust-/, ''), rawId: String(c.id), name: c.name || c.customerName || '', grp: 'العملاء', icon: '' }));
        const safes = rd('erp_safes_v1').map(s => ({ val: 'safe-' + String(s.id).replace(/^safe-/, ''), rawId: String(s.id), name: s.name || s.safeName || '', grp: 'الخزن', icon: '' }));
        const whs   = rd('erp_warehouses_v1').map(w => ({ val: 'wh-' + String(w.id).replace(/^wh-/, ''), rawId: String(w.id), name: w.name || w.warehouseName || '', grp: 'المخازن', icon: '' }));
        const exps  = rd('erp_accounts_v1').map(e => ({ val: 'exp-' + String(e.id).replace(/^exp-/, ''), rawId: String(e.id), name: e.name || e.accountName || '', grp: 'المصاريف والحسابات', icon: '' }));
        const emps  = [...rd('erp_employees_v1'), ...rd('erp_users_v1')].map(u => ({ val: 'emp-' + String(u.id).replace(/^emp-/, ''), rawId: String(u.id), name: u.name || u.fullName || u.username || '', grp: 'الموظفين', icon: '' }));
        const seen = new Set();
        return [...banks, ...sups, ...custs, ...safes, ...whs, ...exps, ...emps].filter(x => x.name && !seen.has(x.val) && seen.add(x.val));
    },

    syncHeaderBankFromRows: function() {
        const hid = document.getElementById('drawer-target-bank-select'), inp = document.getElementById('drawer-target-acc-filter');
        if (!hid || !inp) return;
        const rows = (this.receipts || []).filter(r => r.status !== 'duplicate_rejected');
        if (!rows.length) return;
        const allAccs = this.getAllReceivingAccounts();
        const normRowAcc = (r) => {
            const c = String(r.bank_code || '').trim(), n = String(r.bank_name || '').trim();
            const hit = allAccs.find(x => (c && c !== '170' && (x.val === c || x.rawId === c.replace(/^(bank|supp|cust|safe|wh|exp|emp)-/, ''))) || (n && x.name === n));
            return hit ? { val: hit.val, lbl: hit.name } : { val: c || 'default-bok', lbl: n || 'بنك الخرطوم' };
        };
        const first = normRowAcc(rows[0]);
        const allSame = rows.every(r => normRowAcc(r).lbl === first.lbl);
        if (allSame) {
            hid.value = first.val === 'default-bok' ? '' : first.val;
            this.selectedBankId = hid.value;
            if (document.activeElement !== inp) { inp.value = first.lbl; inp.dataset.curLabel = first.lbl; }
        } else {
            hid.value = '';
            this.selectedBankId = '';
            if (document.activeElement !== inp) { inp.value = ''; inp.dataset.curLabel = ''; }
        }
    },

    populateHeaderBankDropdown: function() {
        this.syncHeaderBankFromRows();
    },
    toggleAccountSearchMenu: function(inputEl, target) {
        const m = document.getElementById('inbound-acc-live-menu');
        if (m && m.style.display === 'block' && m._owner === inputEl) { m.style.display = 'none'; return; }
        if (inputEl) inputEl.focus();
        this.openAccountSearchMenu(inputEl, target, true);
    },
    openAccountSearchMenu: function(inputEl, target, showAllNow) {
        if (!inputEl) return;
        let m = document.getElementById('inbound-acc-live-menu');
        if (!m) {
            m = document.createElement('div'); m.id = 'inbound-acc-live-menu';
            m.style.cssText = 'position:fixed;z-index:2147483647;background:#0f172a;border:2px solid #38bdf8;border-radius:12px;box-shadow:0 20px 50px rgba(0,0,0,0.92);max-height:320px;overflow-y:auto;direction:rtl;font-family:Cairo,Tajawal,sans-serif;padding:6px;';
            document.body.appendChild(m);
            document.addEventListener('mousedown', (ev) => { if (m.style.display === 'block' && !m.contains(ev.target) && ev.target !== m._owner && !ev.target.closest?.('.inbound-acc-dd-arrow')) m.style.display = 'none'; });
        }
        m._owner = inputEl;
        const raw = String(inputEl.value || '').replace(/^[🏦🚚👥🗄️🏬💸👔🔍]\s*/, '').trim().toLowerCase();
        const q = (showAllNow || (inputEl.dataset.curLabel && String(inputEl.value || '').trim() === inputEl.dataset.curLabel)) ? '' : raw;
        const curVal = String(inputEl.dataset.accVal || '');
        const all = this.getAllReceivingAccounts().filter(x => !q || x.name.toLowerCase().includes(q) || x.rawId.toLowerCase().includes(q) || x.grp.toLowerCase().includes(q));
        const r = inputEl.getBoundingClientRect(), w = Math.max(290, r.width);
        m.style.width = w + 'px'; m.style.top = Math.min(window.innerHeight - 330, r.bottom + 4) + 'px'; m.style.left = Math.max(8, Math.min(window.innerWidth - w - 8, r.left)) + 'px';
        m.innerHTML = (all.length ? all.slice(0, 180).map(x => {
            const isSel = curVal && x.val === curVal;
            return `<div data-rc-account-id="${escapeHtml(x.val)}" data-rc-account-name="${escapeHtml(x.name)}" data-val="${escapeHtml(x.val)}" data-name="${escapeHtml(x.name)}" data-lbl="${escapeHtml(x.name)}" style="padding:7px 10px;border-radius:8px;cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:8px;border-bottom:1px solid rgba(148,163,184,0.12);background:${isSel ? 'rgba(16,185,129,0.22)' : 'transparent'};"><span style="font-size:0.90rem;font-weight:900;color:${isSel ? '#6ee7b7' : '#fff'};">${isSel ? '✓ ' : ''}${escapeHtml(x.name)}</span><span style="font-size:0.72rem;font-weight:800;color:#7dd3fc;background:rgba(56,189,248,0.14);padding:2px 7px;border-radius:99px;white-space:nowrap;">${escapeHtml(x.grp)}</span></div>`;
        }).join('') : `<div style="padding:12px;text-align:center;color:#94a3b8;font-weight:800;">لا يوجد حساب مطابق</div>`);
        m.querySelectorAll('[data-val]').forEach(el => {
            el.onmouseenter = () => { el.style.background = 'rgba(56,189,248,0.22)'; }; el.onmouseleave = () => { el.style.background = 'transparent'; };
            el.onmousedown = (ev) => {
                ev.preventDefault();
                const v = el.getAttribute('data-val') || '', nm = el.getAttribute('data-name') || '', lbl = el.getAttribute('data-lbl') || '';
                inputEl.value = lbl; inputEl.dataset.curLabel = lbl; inputEl.dataset.accVal = v; inputEl.dataset.accName = nm; m.style.display = 'none';
                if (target === 'header') {
                    const h = document.getElementById('drawer-target-bank-select'); if (h) h.value = v;
                    this.onDefaultDrawerBankChange(v, nm, lbl);
                } else {
                    const rid = Number(target);
                    if (this._editingRows && this._editingRows[rid]) {
                        this._editingRows[rid].newRecId = v;
                        this._editingRows[rid].newRecName = nm;
                        this._editingRows[rid].dirty = (nm !== this._editingRows[rid].origRecName || v !== this._editingRows[rid].origRecId || !!this._editingRows[rid].newCustName);
                        this.renderList();
                    } else {
                        this.changeTargetBank(rid, v, nm);
                    }
                }
            };
        });
        m.style.display = 'block';
    },

    dockPlatform: function(pos) {
        const ov = document.getElementById('inbound-bankak-drawer-overlay'), pn = document.getElementById('inbound-bankak-drawer-panel');
        if (!ov || !pn) return;
        pn.style.transform = 'none'; pn.dataset.dx = '0'; pn.dataset.dy = '0';
        ov.style.justifyContent = pos === 'right' ? 'flex-start' : (pos === 'left' ? 'flex-end' : 'center');
    },

    startDragPlatform: function(ev) {
        if (ev.button !== 0 || ev.target.closest('button, a, input, select')) return;
        const pn = document.getElementById('inbound-bankak-drawer-panel');
        if (!pn) return;
        const sx = ev.clientX, sy = ev.clientY, ox = parseFloat(pn.dataset.dx || '0') || 0, oy = parseFloat(pn.dataset.dy || '0') || 0;
        const mv = (e) => { const nx = ox + (e.clientX - sx), ny = oy + (e.clientY - sy); pn.dataset.dx = String(nx); pn.dataset.dy = String(ny); pn.style.transform = `translate(${nx}px, ${ny}px)`; };
        const up = () => { window.removeEventListener('mousemove', mv); window.removeEventListener('mouseup', up); };
        window.addEventListener('mousemove', mv); window.addEventListener('mouseup', up);
    },

    onDefaultDrawerBankChange: async function(bankId, bankName = '', fullLabel = '') {
        this.selectedBankId = bankId || '';
        const hit = this.getAllReceivingAccounts().find(x => x.val === bankId);
        const resolvedName = bankName || (hit ? hit.name : '');
        const resolvedLbl = fullLabel || (hit ? `${hit.icon} ${hit.name}` : resolvedName);
        try {
            const pol = JSON.parse(localStorage.getItem('erp_whatsapp_statement_policy_v1') || '{}');
            pol.defaultReceiptBankId = this.selectedBankId;
            pol.defaultReceiptBankName = resolvedName;
            localStorage.setItem('erp_whatsapp_statement_policy_v1', JSON.stringify(pol));
            if (typeof window.syncToBackend === 'function') window.syncToBackend('whatsapp_statement_policy', pol);
        } catch (e) {}

        // تعميم الحساب المختار في الأعلى فوراً على جميع الأسطر بالأسفل
        const targetRows = (this.receipts || []).filter(r => r.status !== 'duplicate_rejected');
        targetRows.forEach(r => { r.bank_code = bankId; r.bank_name = resolvedName; });
        document.querySelectorAll('.inbound-row-rec-input').forEach(inp => {
            inp.value = resolvedLbl; inp.dataset.curLabel = resolvedLbl; inp.dataset.accVal = bankId; inp.dataset.accName = resolvedName;
        });

        const unpostedIds = targetRows.filter(r => !r.voucher_no || (r.status !== 'verified' && r.status !== 'reconciled')).map(r => Number(r.id));
        if (unpostedIds.length && bankId) {
            try {
                const tId = this.getActiveTenantId();
                await fetch('api/inbound_receipts.php?action=bulk_change_target_bank&tenant_id=' + encodeURIComponent(tId), {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'bulk_change_target_bank', tenant_id: tId, ids: unpostedIds, bank_id: bankId, bank_name: resolvedName })
                });
            } catch (_) {}
        }
        if (typeof showToast === 'function' && resolvedName) {
            showToast(`✅ تم تعميم الحساب المستلم (${resolvedName}) على جميع الأسطر`, 'success');
        }
    },

    _ensureSidebarAboveDrawer: function(overlay) {
        if (overlay) {
            overlay.style.setProperty('z-index', '2147483620', 'important');
            overlay.style.setProperty('right', 'var(--sb-collapsed, 62px)', 'important');
            overlay.style.setProperty('width', 'calc(100% - var(--sb-collapsed, 62px))', 'important');
        }
        document.querySelectorAll('.global-sidebar, #global-sidebar, aside.sidebar').forEach(sb => {
            if (sb.parentElement !== document.body) document.body.appendChild(sb);
            sb.style.setProperty('z-index', '2147483630', 'important');
            sb.style.setProperty('visibility', 'visible', 'important');
            sb.style.setProperty('opacity', '1', 'important');
        });
    },

    openDrawer: function() {
        const overlay = document.getElementById('inbound-bankak-drawer-overlay');
        if (!overlay) return;
        if (overlay.parentElement !== document.body) document.body.appendChild(overlay);
        this._ensureSidebarAboveDrawer(overlay);
        overlay.style.display = 'flex';
        this._lastRenderedSig = '';
        if (this.receipts.length || this._restoreFastListSnap()) this.renderList();
        this.refreshReceipts(true);
    },

    toggleDrawer: function() {
        const overlay = document.getElementById('inbound-bankak-drawer-overlay');
        if (!overlay) return;
        const isShown = overlay.style.display === 'flex';
        if (isShown) {
            this.closeDrawer();
        } else {
            this.openDrawer();
        }
    },

    closeDrawer: function() {
        const overlay = document.getElementById('inbound-bankak-drawer-overlay');
        if (overlay) overlay.style.display = 'none';
    },

    // Sync a posted or staged inbound receipt into localStorage (erp_receipts_v1, erp_customers_v1, erp_banks_v1) and General Ledger
    syncPostedReceiptToLocalErp: function(r, postingData = null, options = {}) {
        if (!r || (!r.voucher_no && !(postingData && postingData.voucher_no))) return false;
        const vNo = (postingData && postingData.voucher_no) ? postingData.voucher_no : r.voucher_no;
        if (!vNo) return false;

        const isAwaitingApproval = (postingData && postingData.approval_mode === 'review_first') ||
            (postingData && postingData.voucher && postingData.voucher.isPosted === false) ||
            (r.issue_reason === 'awaiting_posting_approval' && r.status === 'pending' && !(postingData && postingData.status === 'verified'));
        const isActuallyPosted = !isAwaitingApproval;

        if (this.syncedVoucherNos.has(vNo) && !postingData) {
            return false;
        }

        const getTenantKey = window.getTenantKey || ((k) => k);
        const isOutbound = String(r.direction || (postingData && postingData.direction) || '').toLowerCase() === 'outbound'
            || (postingData && postingData.voucher && String(postingData.voucher.type || '').toLowerCase() === 'payment')
            || /^P-/i.test(String(vNo || ''));
        const voucherStoreName = isOutbound ? 'erp_single_payments_v1' : 'erp_single_receipts_v1';
        const rKey = getTenantKey(voucherStoreName);
        let storedReceipts = [];
        try {
            storedReceipts = JSON.parse(localStorage.getItem(rKey) || '[]');
            if (!Array.isArray(storedReceipts)) storedReceipts = [];
        } catch (e) { storedReceipts = []; }

        const rawPartyIdFull = String((postingData && postingData.customer_id) ? postingData.customer_id : (r.customer_id || '')).trim();
        const isSupplier = /^supp-/i.test(rawPartyIdFull) || String((postingData && postingData.entity_type) || '').toLowerCase() === 'supplier';
        let rawCustId = rawPartyIdFull.replace(/^(cust|supp)-/i, '');
        const partyPrefix = isSupplier ? 'supp-' : 'cust-';
        const custName = (postingData && postingData.customer_name) ? postingData.customer_name : (r.customer_name || 'عميل بنكك');
        const amt = parseFloat(r.amount || (postingData && postingData.voucher && postingData.voucher.totalAmount) || 0) || 0;

        const existingLocalVoucher = storedReceipts.find(v => v && (v.voucherNo === vNo || v.id === vNo));
        const alreadyInLocal = Boolean(existingLocalVoucher);
        const wasAlreadyPostedInLocal = Boolean(existingLocalVoucher && existingLocalVoucher.isPosted);
        if (alreadyInLocal && !postingData && wasAlreadyPostedInLocal === isActuallyPosted) {
            const existingItem = existingLocalVoucher.items && existingLocalVoucher.items[0];
            const existingPartyVal = isOutbound
                ? (existingLocalVoucher.toAccount || (existingItem && (existingItem.accountId || existingItem.account)) || '')
                : (existingLocalVoucher.fromAccount || (existingItem && (existingItem.accountId || existingItem.account)) || '');
            const existingCustMatch = !rawCustId || (String(existingPartyVal).replace(/^(cust|supp)-/i, '') === rawCustId);
            const existingAmtMatch = Math.abs((parseFloat(existingLocalVoucher.totalAmount || existingLocalVoucher.amountLocal) || 0) - amt) < 0.01;
            if (existingCustMatch && existingAmtMatch) {
                this.syncedVoucherNos.add(vNo);
                return false;
            }
        }
        this.syncedVoucherNos.add(vNo);

        // 1. Sync Customer or Supplier in local ERP store with exact double-entry signs
        const partyStoreBase = isSupplier ? 'erp_suppliers_v1' : 'erp_customers_v1';
        const cKey = getTenantKey(partyStoreBase);
        let custs = [];
        try {
            custs = JSON.parse(localStorage.getItem(cKey) || '[]');
            if (!Array.isArray(custs)) custs = [];
        } catch (e) { custs = []; }

        // Customer debit-normal: inbound -= amt, outbound += amt
        // Supplier credit-normal: inbound += amt, outbound -= amt
        const partyDelta = isSupplier ? (isOutbound ? -amt : amt) : (isOutbound ? amt : -amt);
        let cIdx = custs.findIndex(c => c && (String(c.id).replace(/^(cust|supp)-/i, '') === rawCustId || (c.name && c.name.trim() === custName.trim())));
        if (cIdx > -1) {
            rawCustId = String(custs[cIdx].id).replace(/^(cust|supp)-/i, '');
            if (isActuallyPosted) {
                if (postingData && postingData.customer && postingData.customer.currentBalance !== undefined) {
                    custs[cIdx].currentBalance = parseFloat(postingData.customer.currentBalance) || 0;
                    custs[cIdx].balance = custs[cIdx].currentBalance;
                } else if (!wasAlreadyPostedInLocal && amt > 0) {
                    custs[cIdx].currentBalance = (parseFloat(custs[cIdx].currentBalance) || 0) + partyDelta;
                    custs[cIdx].balance = custs[cIdx].currentBalance;
                }
            }
        } else if (postingData && postingData.customer) {
            rawCustId = String(postingData.customer.id || rawCustId || ((isSupplier ? 'SUP-' : 'CUST-') + Date.now())).replace(/^(cust|supp)-/i, '');
            custs.push(postingData.customer);
        } else if (custName) {
            rawCustId = rawCustId || ((isSupplier ? 'SUP-' : 'CUST-') + Date.now());
            custs.push({
                id: rawCustId,
                name: custName,
                phone: r.customer_phone || '',
                whatsapp: r.customer_phone || '',
                currentBalance: isActuallyPosted ? partyDelta : 0,
                balance: isActuallyPosted ? partyDelta : 0,
                status: 'active'
            });
        }
        try {
            localStorage.setItem(cKey, JSON.stringify(custs));
            localStorage.setItem(partyStoreBase, JSON.stringify(custs));
        } catch (e) {}

        // 2. Sync Bank in erp_banks_v1 (inbound += amt, outbound -= amt)
        const bKey = getTenantKey('erp_banks_v1');
        let banks = [];
        try {
            banks = JSON.parse(localStorage.getItem(bKey) || '[]');
            if (!Array.isArray(banks)) banks = [];
        } catch (e) { banks = []; }

        let rawBankId = (postingData && postingData.bank_id) ? postingData.bank_id : (r.bank_code || '');
        rawBankId = String(rawBankId).replace(/^bank-/, '');
        let bIdx = banks.findIndex(b => b && ((rawBankId && String(b.id) === rawBankId) || (b.type !== 'safe' && b.name && ((r.bank_name && r.bank_name.includes(b.name)) || b.name.includes('الخرطوم')))));
        if (bIdx === -1) {
            bIdx = banks.findIndex(b => b && b.type !== 'safe');
        }
        let resolvedBankName = (postingData && postingData.bank_name) || r.bank_name || 'بنك الخرطوم';
        const bankDelta = isOutbound ? -amt : amt;
        if (bIdx > -1) {
            rawBankId = String(banks[bIdx].id);
            resolvedBankName = banks[bIdx].name || resolvedBankName;
            if (isActuallyPosted) {
                if (postingData && postingData.bank && postingData.bank.currentBalance !== undefined) {
                    banks[bIdx].currentBalance = parseFloat(postingData.bank.currentBalance) || 0;
                } else if (!wasAlreadyPostedInLocal && amt > 0) {
                    banks[bIdx].currentBalance = (parseFloat(banks[bIdx].currentBalance) || 0) + bankDelta;
                }
            }
            try {
                localStorage.setItem(bKey, JSON.stringify(banks));
                localStorage.setItem('erp_banks_v1', JSON.stringify(banks));
            } catch (e) {}
        } else if (postingData && postingData.bank) {
            rawBankId = String(postingData.bank.id || 'B-1700000000001');
            resolvedBankName = postingData.bank.name || resolvedBankName;
            banks.push(postingData.bank);
            try {
                localStorage.setItem(bKey, JSON.stringify(banks));
                localStorage.setItem('erp_banks_v1', JSON.stringify(banks));
            } catch (e) {}
        }

        // 3. Sync Voucher in erp_single_receipts_v1 (inbound) or erp_single_payments_v1 (outbound)
        const sysRate = (typeof window.getSystemUsdRate === 'function' ? window.getSystemUsdRate() : 5999) || 5999;
        const bankAccFull = 'bank-' + (rawBankId || 'B-1700000000001');
        const partyAccFull = partyPrefix + rawCustId;
        const voucherDesc = isOutbound
            ? `صرف/تحويل صادر (${resolvedBankName}) رقم العملية: ${r.transfer_no || ''} - إلى: ${custName}`
            : `سداد إشعار تحويل بنكي (${resolvedBankName}) رقم العملية: ${r.transfer_no || ''} - العميل: ${custName}`;
        const voucherObj = (postingData && postingData.voucher) ? postingData.voucher : {
            id: vNo,
            voucherNo: vNo,
            type: isOutbound ? 'payment' : 'receipt',
            direction: isOutbound ? 'outbound' : 'inbound',
            source: isOutbound ? 'whatsapp_outbound' : 'whatsapp_inbound',
            isWhatsAppInbound: !isOutbound,
            isWhatsAppOutbound: isOutbound,
            isGrouped: false,
            mainAccount: bankAccFull,
            fromAccount: isOutbound ? bankAccFull : partyAccFull,
            fromAccountName: isOutbound ? resolvedBankName : custName,
            toAccount: isOutbound ? partyAccFull : bankAccFull,
            toAccountName: isOutbound ? custName : resolvedBankName,
            customerName: custName,
            date: (r.created_at ? r.created_at.substring(0, 10) : new Date().toISOString().substring(0, 10)),
            time: new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' }),
            statement: voucherDesc,
            description: voucherDesc,
            notes: voucherDesc,
            amount: amt,
            totalAmount: amt,
            amountLocal: amt,
            foreignAmount: +(amt / sysRate).toFixed(2),
            amountForeign: +(amt / sysRate).toFixed(2),
            currency: r.currency || 'SDG',
            rate: sysRate,
            exchangeRate: sysRate,
            systemExchangeRate: sysRate,
            paymentMethod: 'bank',
            transferNo: r.transfer_no || '',
            bankName: resolvedBankName,
            inboundReceiptId: Number(r.id),
            receiptImage: r.receipt_image || '',
            bankTransfers: [{ amount: amt, bankId: rawBankId, bankAccountId: bankAccFull, bankName: resolvedBankName, transferNo: r.transfer_no || '', reference: r.transfer_no || '', statement: `${isOutbound ? 'إشعار صادر' : 'إشعار وارد'} #${r.id} - ${custName}` }],
            items: [
                {
                    account: partyAccFull,
                    accountId: partyAccFull,
                    accountName: custName,
                    amount: amt,
                    statement: `إشعار تحويل ${resolvedBankName} رقم ${r.transfer_no || ''}`,
                    costCenter: '',
                    costCenterId: '',
                    costCenterName: '',
                    paymentMethods: ['bank'],
                    paymentMethod: 'bank',
                    cashAmount: 0,
                    cashSafe: '',
                    cashStatement: '',
                    bankAmount: amt,
                    bankId: rawBankId,
                    bankTransfers: [
                        {
                            amount: amt,
                            bankId: rawBankId,
                            bankName: resolvedBankName,
                            transferNo: r.transfer_no || '',
                            statement: `${isOutbound ? 'إشعار صادر' : 'إشعار وارد'} #${r.id} - ${custName}`
                        }
                    ],
                    chequeAmount: 0,
                    cheques: [],
                    bankName: resolvedBankName,
                    transferNo: r.transfer_no || '',
                    chequeBank: '',
                    chequeNo: '',
                    chequeDate: '',
                    chequeDueDate: ''
                }
            ],
            isPosted: isActuallyPosted,
            createdAt: new Date().toISOString()
        };

        // Remove any older voucher that was previously created for the same inboundReceiptId before reassignment
        if (r.id) {
            for (let i = storedReceipts.length - 1; i >= 0; i--) {
                const sv = storedReceipts[i];
                if (sv && Number(sv.inboundReceiptId) === Number(r.id) && sv.id !== vNo && sv.voucherNo !== vNo) {
                    storedReceipts.splice(i, 1);
                }
            }
        }

        const vIdx = storedReceipts.findIndex(v => v && (v.voucherNo === vNo || v.id === vNo));
        if (vIdx > -1) {
            storedReceipts[vIdx] = voucherObj;
        } else {
            storedReceipts.push(voucherObj);
        }
        try {
            localStorage.setItem(rKey, JSON.stringify(storedReceipts));
            if (rKey !== voucherStoreName) localStorage.setItem(voucherStoreName, JSON.stringify(storedReceipts));
        } catch (e) {}

        // 4. Rebuild Accounts Dropdown & General Ledger (unless batched via options.skipRebuild)
        if (!options || !options.skipRebuild) {
            if (typeof window.buildAccountsArray === 'function') {
                try { window.buildAccountsArray(); } catch (e) {}
            }
            if (isActuallyPosted && typeof window.rebuildGLFromAllTables === 'function') {
                try { window.rebuildGLFromAllTables(false); } catch (e) {}
            }
            if (typeof window.refreshVoucherNavigationList === 'function') {
                try { window.refreshVoucherNavigationList(); } catch (e) {}
            }
            if (typeof window.runReport === 'function' || typeof window.applyLedgerFilters === 'function') {
                try {
                    if (typeof window.buildAccountsList === 'function') window.buildAccountsList();
                    if (typeof window.extractFilters === 'function') window.extractFilters();
                    if (typeof window.runReport === 'function') window.runReport();
                    else if (typeof window.applyLedgerFilters === 'function') window.applyLedgerFilters();
                } catch (e) {}
            }
        }
        return true;
    },

    pruneOrphanedInboundVouchers: function(activeVoucherNos, deletedVoucherNo = '', deletedReceiptId = 0) {
        try {
            const getTenantKey = window.getTenantKey || ((k) => k);
            const gKey = getTenantKey('erp_gl_v1');
            const activeSet = Array.isArray(activeVoucherNos) ? new Set(activeVoucherNos.map(v => String(v).trim())) : null;

            [getTenantKey('erp_single_receipts_v1'), getTenantKey('erp_single_payments_v1'), getTenantKey('erp_receipts_v1')].forEach(rKey => {
                let storedReceipts = JSON.parse(localStorage.getItem(rKey) || '[]');
                if (Array.isArray(storedReceipts)) {
                    const beforeLen = storedReceipts.length;
                    storedReceipts = storedReceipts.filter(v => {
                        if (!v) return false;
                        if (rKey.endsWith('erp_receipts_v1') && (v.source === 'whatsapp_inbound' || v.isWhatsAppInbound || v.inboundReceiptId)) return false;
                        const vid = String(v.id || v.voucherNo || '').trim();
                        if (deletedVoucherNo && vid === String(deletedVoucherNo).trim()) return false;
                        if (deletedReceiptId && Number(v.inboundReceiptId) === Number(deletedReceiptId)) return false;
                        if (activeSet && (v.source === 'whatsapp_inbound' || v.source === 'whatsapp_outbound' || v.isWhatsAppOutbound || v.inboundReceiptId)) {
                            return activeSet.has(vid);
                        }
                        return true;
                    });
                    if (storedReceipts.length !== beforeLen) {
                        localStorage.setItem(rKey, JSON.stringify(storedReceipts));
                    }
                }
            });

            let storedGl = JSON.parse(localStorage.getItem(gKey) || '[]');
            if (Array.isArray(storedGl)) {
                const beforeGlLen = storedGl.length;
                storedGl = storedGl.filter(g => {
                    if (!g) return false;
                    const gid = String(g.id || '').trim();
                    const vno = String(g.voucherNo || g.refNo || g.voucherId || '').trim();
                    if (deletedVoucherNo && (vno === String(deletedVoucherNo).trim() || gid.includes(String(deletedVoucherNo).trim()))) {
                        return false;
                    }
                    if (activeSet && /^GL-M\d+/i.test(gid) && vno) {
                        return activeSet.has(vno);
                    }
                    return true;
                });
                if (storedGl.length !== beforeGlLen) {
                    localStorage.setItem(gKey, JSON.stringify(storedGl));
                    localStorage.setItem('erp_gl_v1', JSON.stringify(storedGl));
                }
            }
        } catch (e) {}
    },

    _isBatchScanning: false,

    refreshReceipts: function(isSilent = false, force = false) {
        const tId = this.getActiveTenantId();
        window.__mgFetchInboundListShared = window.__mgFetchInboundListShared || function(tidArg, forceArg = false) {
            const c = window.__mgInboundListCache || (window.__mgInboundListCache = { ts: 0, json: null, promise: null, tid: '' });
            const keyTid = String(tidArg || (window.SERVER_TENANT && window.SERVER_TENANT.id) || window.INBOUND_ACTIVE_TENANT || c.tid || '').trim();
            if (!forceArg && c.promise && (!keyTid || !c.tid || c.tid === keyTid)) return c.promise;
            if (!forceArg && c.ts && (Date.now() - c.ts) < 8000 && (!keyTid || !c.tid || c.tid === keyTid)) return Promise.resolve(c.json);
            c.tid = keyTid;
            const url = 'api/inbound_receipts.php?action=list' + (keyTid ? ('&tenant_id=' + encodeURIComponent(keyTid)) : '');
            c.promise = fetch(url, { credentials: 'same-origin' })
                .then(r => r.ok ? r.json() : null)
                .then(j => { c.ts = Date.now(); c.json = j; return j; })
                .catch(() => { c.ts = Date.now(); return null; })
                .finally(() => { c.promise = null; });
            return c.promise;
        };
        const sharedFetch = window.__mgFetchInboundListShared(tId, force);
        return Promise.resolve(sharedFetch)
            .then(res => {
                if (!res) return;
                if (res.success && Array.isArray(res.data)) {
                    if (Array.isArray(res.banks) && res.banks.length > 0) {
                        this.banks = res.banks;
                    }
                    if (res.policy && typeof res.policy === 'object') {
                        this.policy = res.policy;
                        try {
                            const locPol = JSON.parse(localStorage.getItem('erp_whatsapp_statement_policy_v1') || '{}') || {};
                            const needStampSync = locPol.voucherStampImage && String(locPol.voucherStampImage).length >= 150 && (!res.policy.voucherStampImage || String(res.policy.voucherStampImage).length < 150);
                            const needLogoSync = locPol.voucherLogoImage && String(locPol.voucherLogoImage).length >= 100 && (!res.policy.voucherLogoImage || String(res.policy.voucherLogoImage).length < 100);
                            if (needStampSync || needLogoSync) {
                                const patchObj = {};
                                if (needStampSync) patchObj.voucherStampImage = locPol.voucherStampImage;
                                if (needLogoSync) patchObj.voucherLogoImage = locPol.voucherLogoImage;
                                const mergedSyncPol = Object.assign({}, res.policy, locPol, patchObj);
                                this.policy = mergedSyncPol;
                                localStorage.setItem('erp_whatsapp_statement_policy_v1', JSON.stringify(mergedSyncPol));
                                fetch('api/save_master_data.php?tenant_id=' + encodeURIComponent(tId), {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json', 'X-Tenant-Id': String(tId) },
                                    body: JSON.stringify({ type: 'whatsapp_statement_policy', data: mergedSyncPol })
                                }).catch(() => {});
                            }
                        } catch (e) {}
                    }
                    this.populateHeaderBankDropdown();
                    this.receipts = res.data;
                    this.updateStats(res.stats);
                    try { sessionStorage.setItem('mg_inb_snap_v1_' + tId, JSON.stringify({ data: res.data.slice(0, 80), stats: res.stats, ts: Date.now() })); } catch (_) {}
                    const newSig = this.activeFilter + '|' + JSON.stringify((res.data || []).map(x => [x.id, x.status, x.issue_reason, x.voucher_no, x.amount, x.transfer_no, x.customer_name, x.bank_code, x.bank_name]));
                    const activeEl = document.activeElement;
                    const userTypingInDrawer = activeEl && activeEl.closest && activeEl.closest('#inbound-bankak-drawer-overlay') && activeEl.tagName === 'INPUT';
                    if (!isSilent || newSig !== this._lastRenderedSig) {
                        if (!isSilent || !userTypingInDrawer) {
                            this._lastRenderedSig = newSig;
                            this.renderList();
                        }
                    }

                    // Run localStorage ERP & GL synchronization non-blockingly AFTER instant table render
                    setTimeout(() => {
                        if (Array.isArray(res.active_voucher_nos)) {
                            this.pruneOrphanedInboundVouchers(res.active_voucher_nos);
                        }
                        let anySynced = false;
                        res.data.forEach(r => {
                            if (r.voucher_no && (r.status === 'verified' || r.status === 'reconciled' || r.issue_reason === 'awaiting_posting_approval')) {
                                if (this.syncPostedReceiptToLocalErp(r, null, { skipRebuild: true })) anySynced = true;
                            }
                        });
                        if (anySynced) {
                            if (typeof window.buildAccountsArray === 'function') { try { window.buildAccountsArray(); } catch (e) {} }
                            if (typeof window.rebuildGLFromAllTables === 'function') { try { window.rebuildGLFromAllTables(false); } catch (e) {} }
                            if (typeof window.refreshVoucherNavigationList === 'function') { try { window.refreshVoucherNavigationList(); } catch (e) {} }
                            if (typeof window.runReport === 'function' || typeof window.applyLedgerFilters === 'function') {
                                try {
                                    if (typeof window.buildAccountsList === 'function') window.buildAccountsList();
                                    if (typeof window.extractFilters === 'function') window.extractFilters();
                                    if (typeof window.runReport === 'function') window.runReport();
                                    else if (typeof window.applyLedgerFilters === 'function') window.applyLedgerFilters();
                                } catch (e) {}
                            }
                        }
                    }, 90);

                    // Auto-scan any pending receipts in batch (excluding forgery check)
                    const pendingWithImg = res.data.filter(r => r.status === 'pending' && r.issue_reason !== 'awaiting_posting_approval' && r.receipt_image && (!r.amount || parseFloat(r.amount) <= 0 || !r.transfer_no));
                    if (pendingWithImg.length > 0 && !this._isBatchScanning) {
                        this._isBatchScanning = true;
                        fetch('api/inbound_receipts.php?action=scan_pending_batch&tenant_id=' + encodeURIComponent(tId))
                            .then(r2 => r2.json())
                            .then(batchRes => {
                                this._isBatchScanning = false;
                                if (batchRes && batchRes.success && Number(batchRes.processed_count || batchRes.scanned_count || 0) > 0) {
                                    this.refreshReceipts(true);
                                }
                            })
                            .catch(() => { this._isBatchScanning = false; });
                    }

                    // Check if new receipts arrived in real-time
                    if (this._hasInitialLoaded) {
                        const newReceipts = res.data.filter(r => !this.knownReceiptIds.has(Number(r.id)));
                        if (newReceipts.length > 0) {
                            newReceipts.forEach(r => this.knownReceiptIds.add(Number(r.id)));
                            this.playNotificationChime();
                            if (newReceipts.length === 1) {
                                this.showLiveInboundToast(newReceipts[0]);
                            } else {
                                this.showAdminBatchNotification(newReceipts);
                            }
                        }
                    } else {
                        res.data.forEach(r => this.knownReceiptIds.add(Number(r.id)));
                        this._hasInitialLoaded = true;
                    }
                }
            })
            .catch(err => {
                if (!isSilent) console.error('Failed to load inbound receipts:', err);
            });
    },

    showAdminBatchNotification: function(batchReceipts) {
        if (!Array.isArray(batchReceipts) || batchReceipts.length === 0) return;
        const verifiedList = batchReceipts.filter(r => r.status === 'verified' || r.voucher_no);
        const awaitingList = batchReceipts.filter(r => r.issue_reason === 'awaiting_posting_approval');
        const custName = batchReceipts[0].customer_name || 'عميل واتساب';
        const custId = batchReceipts[0].customer_id || '';
        const bankName = batchReceipts[0].bank_name || 'بنك الخرطوم';
        const totalAmt = verifiedList.reduce((acc, r) => acc + (parseFloat(r.amount) || 0), 0);
        const toastId = 'admin-batch-toast-' + Date.now();
        const div = document.createElement('div');
        div.id = toastId;
        div.style.cssText = `
            position: fixed; top: 24px; right: 24px;
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.98) 0%, rgba(30, 41, 59, 0.98) 100%);
            border: 2px solid ${awaitingList.length > 0 ? '#f59e0b' : '#10b981'}; border-radius: 16px; padding: 16px 20px; color: #fff;
            box-shadow: 0 15px 40px rgba(0,0,0,0.85), 0 0 25px rgba(16,185,129,0.5);
            z-index: 99999999; display: flex; flex-direction: column; gap: 8px;
            font-family: 'Tajawal', sans-serif; direction: rtl; max-width: 450px;
            animation: slideInRightToast 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        `;
        div.innerHTML = `
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <strong style="color:${awaitingList.length > 0 ? '#fcd34d' : '#34d399'}; font-size:1rem;">🔔 ${awaitingList.length > 0 ? 'إشعارات واتساب بانتظار المراجعة والتمرير' : 'إشعار مدير النظام — إضافة إشعارات بالحسابات'}</strong>
                <button type="button" onclick="this.parentElement.parentElement.remove()" style="background:none; border:none; color:#94a3b8; font-size:1.1rem; cursor:pointer;">✕</button>
            </div>
            <div style="font-size:0.86rem; color:#f8fafc; line-height:1.5;">
                تم استلام وفحص <strong>(${verifiedList.length || batchReceipts.length}) إشعار بنكي</strong> من حساب:
                <strong style="color:#ffd700;">${escapeHtml(custName)}</strong> (${escapeHtml(bankName)})
                بإجمالي <strong style="color:#34d399;">${totalAmt.toLocaleString('en-US')} SDG</strong>.
            </div>
            <div style="display:flex; gap:8px; margin-top:4px;">
                ${awaitingList.length > 0
                    ? `<a href="posting-accounts.php?filter=whatsapp" style="flex:1; text-align:center; padding:6px 10px; border-radius:8px; background:#f59e0b; color:#0f172a; font-weight:900; font-size:0.8rem; text-decoration:none;">👁️ مراجعة وتمرير في الترحيل</a>`
                    : `<a href="general-ledger.php?accountId=${encodeURIComponent(custId ? ('cust-' + String(custId).replace(/^cust-/, '')) : '')}&name=${encodeURIComponent(custName)}" style="flex:1; text-align:center; padding:6px 10px; border-radius:8px; background:#10b981; color:#fff; font-weight:900; font-size:0.8rem; text-decoration:none;">📊 فتح كشف حساب ${escapeHtml(custName)}</a>`
                }
                <button type="button" onclick="InboundBankakManager.toggleDrawer(); this.parentElement.parentElement.remove();" style="padding:6px 12px; border-radius:8px; background:rgba(56,189,248,0.2); border:1px solid #38bdf8; color:#e0f2fe; font-weight:800; font-size:0.8rem; cursor:pointer;">📥 صينية الاستلام</button>
            </div>
        `;
        document.body.appendChild(div);
        setTimeout(() => { if (div.parentElement) div.remove(); }, 18000);
    },

    playNotificationChime: function() {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ctx = new AudioCtx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.type = 'sine';
            // Two-tone cheerful bank chime: 880Hz then 1320Hz
            osc.frequency.setValueAtTime(880, ctx.currentTime);
            osc.frequency.setValueAtTime(1320, ctx.currentTime + 0.12);
            gain.gain.setValueAtTime(0.3, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.5);
            osc.start(ctx.currentTime);
            osc.stop(ctx.currentTime + 0.5);
        } catch(e) {}
    },

    showLiveInboundToast: function(receipt) {
        if (!receipt) return;
        const isAwaiting = receipt.issue_reason === 'awaiting_posting_approval';
        const toastId = 'inbound-toast-' + Date.now();
        const div = document.createElement('div');
        div.id = toastId;
        div.style.cssText = `
            position: fixed;
            top: 24px;
            right: 24px;
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.98) 0%, rgba(30, 41, 59, 0.98) 100%);
            border: 2px solid ${isAwaiting ? '#f59e0b' : '#10b981'};
            border-radius: 16px;
            padding: 14px 18px;
            color: #fff;
            box-shadow: 0 15px 40px rgba(0,0,0,0.8), 0 0 25px rgba(16,185,129,0.5);
            z-index: 99999999;
            display: flex;
            align-items: center;
            gap: 12px;
            font-family: 'Tajawal', sans-serif;
            direction: rtl;
            animation: slideInRightToast 0.35s cubic-bezier(0.16, 1, 0.3, 1);
            cursor: pointer;
        `;
        const vBadge = isAwaiting
            ? `<span style="font-size:0.75rem; background:rgba(245,158,11,0.25); border:1px solid #f59e0b; color:#fde047; padding:1px 6px; border-radius:6px;">👁️ بانتظار التمرير (${escapeHtml(receipt.voucher_no || '')})</span>`
            : (receipt.voucher_no ? `<span style="font-size:0.75rem; background:rgba(16,185,129,0.25); border:1px solid #10b981; color:#6ee7b7; padding:1px 6px; border-radius:6px;">نزل بالحسابات (${escapeHtml(receipt.voucher_no)})</span>` : `<span style="font-size:0.75rem; background:rgba(56,189,248,0.2); color:#7dd3fc; padding:1px 6px; border-radius:6px;">بنكك</span>`);
        div.innerHTML = `
            <div style="width:44px; height:44px; border-radius:12px; background:rgba(16,185,129,0.25); border:1.8px solid #34d399; display:flex; align-items:center; justify-content:center; font-size:1.5rem; flex-shrink:0;">
                📥
            </div>
            <div style="display:flex; flex-direction:column; gap:2px;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <strong style="color:#34d399; font-size:0.95rem;">⚡ إشعار بنكك جديد تم فحصه!</strong>
                    ${vBadge}
                </div>
                <span style="font-size:0.86rem; color:#f8fafc; font-weight:800;">من: ${escapeHtml(receipt.customer_name)}</span>
                <span style="font-size:0.80rem; color:#cbd5e1;">المبلغ: <strong style="color:#fef08a;">${Number(receipt.amount||0).toLocaleString()} SDG</strong> | انقر للمراجعة 🚀</span>
            </div>
            <button type="button" onclick="event.stopPropagation(); this.parentElement.remove()" style="background:none; border:none; color:#94a3b8; font-size:1.2rem; cursor:pointer; padding:0 4px;">✕</button>
        `;
        div.onclick = () => {
            div.remove();
            this.toggleDrawer();
        };
        document.body.appendChild(div);
        setTimeout(() => { if (div.parentElement) div.remove(); }, 12000);
    },

    _buildLiveDuplicateMap: function() {
        const map = {};
        const normDigits = (v) => {
            const s = String(v || '').trim();
            if (!s || /^(OUT-OFF-|IN-OFF-|OFF-|WA\d|AUTO-|TEMP-|null|none|n\/a|---)/i.test(s)) return '';
            const d = s.replace(/[٠-٩]/g, c => String(c.charCodeAt(0) - 1632)).replace(/[۰-۹]/g, c => String(c.charCodeAt(0) - 1776)).replace(/\D+/g, '');
            if (d.length < 7) return '';
            if (d.length === 14 && d[0] === '0' && /000[1-9]$/.test(d)) return '';
            if (d.length === 21 && d.startsWith('02')) return '';
            return d;
        };
        const refsMatch = (a, b) => {
            if (!a || !b) return false;
            if (a === b) return true;
            if (Math.min(a.length, b.length) < 7) return false;
            return a.slice(-7) === b.slice(-7);
        };
        // 1) Collect already-posted voucher transfer refs in tenant localStorage (receipts only)
        const erpRefs = [];
        try {
            const getTK = window.getTenantKey || (k => k);
            ['erp_receipts_v1', 'erp_single_receipts_v1'].forEach(k => {
                const arr = JSON.parse(localStorage.getItem(getTK(k)) || '[]');
                if (!Array.isArray(arr)) return;
                arr.forEach(v => {
                    if (!v || v.deleted) return;
                    const vno = String(v.voucherNo || v.id || '').trim();
                    const pushRef = (x) => { const nd = normDigits(x); if (nd) erpRefs.push({ digits: nd, vno }); };
                    pushRef(v.transferNo || v.transfer_no || v.transactionRef);
                    if (Array.isArray(v.transferLines)) v.transferLines.forEach(l => pushRef(l?.transferNo || l?.ref));
                    if (Array.isArray(v.rows)) v.rows.forEach(l => pushRef(l?.transferNo || l?.ref));
                });
            });
        } catch (_) {}
        // 2) Sort oldest/posted first so original stays clean and every subsequent match turns RED مكرر
        const list = (this.receipts || []).filter(Boolean).slice().sort((a, b) => {
            const ap = (a.status === 'verified' || a.status === 'reconciled') && !!a.voucher_no ? 0 : 1;
            const bp = (b.status === 'verified' || b.status === 'reconciled') && !!b.voucher_no ? 0 : 1;
            if (ap !== bp) return ap - bp;
            return (Number(a.id) || 0) - (Number(b.id) || 0);
        });
        const seen = [];
        list.forEach(r => {
            const rid = Number(r.id);
            if (r.status === 'duplicate_rejected' || r.issue_reason === 'duplicate') {
                map[rid] = 'مكرر مسجل بقاعدة البيانات';
                return;
            }
            const nd = normDigits(r.transfer_no);
            if (!nd) return;
            const isPosted = (r.status === 'verified' || r.status === 'reconciled') && !!r.voucher_no;
            const ownVno = String(r.voucher_no || '').trim();
            const dupInBatch = seen.find(s => refsMatch(nd, s.digits));
            if (dupInBatch) {
                map[rid] = `مكرر مع إشعار #${dupInBatch.id}${dupInBatch.vno ? ' (' + dupInBatch.vno + ')' : ''}`;
                return;
            }
            if (!isPosted) {
                const dupInErp = erpRefs.find(e => e.vno !== ownVno && refsMatch(nd, e.digits));
                if (dupInErp) {
                    map[rid] = `مكرر مع سند مرحّل (${dupInErp.vno})`;
                    return;
                }
            }
            seen.push({ id: rid, digits: nd, vno: ownVno });
        });
        return map;
    },

    updateStats: function(stats) {
        if (!stats) return;
        const allReceipts = (this.receipts || []).filter(Boolean);
        const liveDupMap = this._buildLiveDuplicateMap();
        const isPostedRec = (r) => (r.status === 'verified' || r.status === 'reconciled') && !!(r.voucher_no);
        const isDupRec = (r) => r.status === 'duplicate_rejected' || r.issue_reason === 'duplicate' || !!liveDupMap[Number(r.id)];
        const verifiedList = allReceipts.filter(isPostedRec);
        const awaitingList = allReceipts.filter(r => !isPostedRec(r));
        const dupList = allReceipts.filter(isDupRec);
        const verified = verifiedList.length;
        const awaiting = awaitingList.length;
        const pending = 0;
        const total = allReceipts.length;
        const dup = dupList.length;
        const sumAmt = (arr) => arr.filter(r => !isDupRec(r)).reduce((a, r) => a + (Number(r.amount) || 0), 0);
        const fmtSum = (n) => n.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
        const allSum = sumAmt(allReceipts);
        const awaitingSum = sumAmt(awaitingList);
        const verifiedSum = sumAmt(verifiedList);

        // Top bar badge (إشعارات الانتظار فقط)
        const badge = document.getElementById('inbound-receipts-badge-count');
        if (badge) {
            badge.textContent = awaiting;
            badge.style.display = awaiting > 0 ? 'inline-block' : 'none';
            if (dup > 0) {
                badge.style.background = '#ef4444';
            } else if (awaiting > 0) {
                badge.style.background = '#f59e0b';
            } else {
                badge.style.background = '#10b981';
            }
        }
        if (window.MagaiesGlobalBadges && typeof window.MagaiesGlobalBadges.syncInboundCount === 'function') {
            window.MagaiesGlobalBadges.syncInboundCount(awaiting);
        }

        // Header Drawer stats
        const elVer = document.getElementById('stat-verified-count');
        if (elVer) elVer.textContent = verified;
        const elAw = document.getElementById('stat-awaiting-count');
        if (elAw) elAw.textContent = awaiting;
        const elTabAw = document.getElementById('tab-awaiting-count');
        if (elTabAw) elTabAw.textContent = awaiting;
        const elPaWaPending = document.getElementById('pa-wa-pending-count');
        if (elPaWaPending) elPaWaPending.textContent = awaiting;
        const elDup = document.getElementById('stat-duplicate-count');
        if (elDup) elDup.textContent = dup;
        const elPen = document.getElementById('stat-pending-count');
        if (elPen) elPen.textContent = pending;
        const elAll = document.getElementById('tab-all-count');
        if (elAll) elAll.textContent = total;
        const elAllSum = document.getElementById('tab-all-sum');
        if (elAllSum) elAllSum.textContent = fmtSum(allSum) + ' ج.س';
        const elAwSum = document.getElementById('stat-awaiting-sum');
        if (elAwSum) elAwSum.textContent = fmtSum(awaitingSum) + ' ج.س';
        const elVerSum = document.getElementById('stat-verified-sum');
        if (elVerSum) elVerSum.textContent = fmtSum(verifiedSum) + ' ج.س';
    },

    filterTab: function(filter, btn) {
        this.activeFilter = filter;
        const tabPalette = {
            all: { bd: '#38bdf8', bg: 'rgba(2,132,199,0.22)', fg: '#e0f2fe', actBg: 'rgba(2,132,199,0.42)' },
            awaiting_approval: { bd: '#c084fc', bg: 'rgba(124,58,237,0.24)', fg: '#f3e8ff', actBg: 'rgba(124,58,237,0.48)' },
            pending_scan: { bd: '#facc15', bg: 'rgba(202,138,4,0.18)', fg: '#fef08a', actBg: 'rgba(202,138,4,0.40)' },
            verified: { bd: '#34d399', bg: 'rgba(5,150,105,0.20)', fg: '#a7f3d0', actBg: 'rgba(5,150,105,0.42)' },
            duplicate_rejected: { bd: '#f87171', bg: 'rgba(220,38,38,0.18)', fg: '#fecaca', actBg: 'rgba(220,38,38,0.40)' }
        };
        document.querySelectorAll('.drawer-tab-btn').forEach(b => {
            const f = b.getAttribute('data-filter') || 'all', c = tabPalette[f] || tabPalette.all;
            const isAct = (b === btn);
            b.classList.toggle('active', isAct);
            b.style.borderColor = c.bd;
            b.style.background = isAct ? c.actBg : c.bg;
            b.style.color = isAct ? '#ffffff' : c.fg;
            b.style.boxShadow = isAct ? `0 0 0 2px ${c.bd}55` : 'none';
        });
        this.renderList();
    },

    renderList: function() {
        const container = document.getElementById('inbound-receipts-list-container');
        if (!container) return;
        this.syncHeaderBankFromRows();

        // إظهار كافة الإشعارات المرسلة من العميل (السليم + المقطوع + غير الواضح + المكرر + التزوير) دون إخفاء أي إشعار
        let filtered = (this.receipts || []).filter(Boolean);
        const isPostedRec = (r) => (r.status === 'verified' || r.status === 'reconciled') && !!(r.voucher_no);
        if (this.activeFilter !== 'all') {
            if (this.activeFilter === 'verified') {
                filtered = filtered.filter(isPostedRec);
            } else if (this.activeFilter === 'awaiting_approval' || this.activeFilter === 'pending_scan') {
                filtered = filtered.filter(r => !isPostedRec(r));
            } else {
                filtered = filtered.filter(r => r.status === this.activeFilter);
            }
        } else {
            filtered.sort((a, b) => {
                const pa = isPostedRec(a) ? 1 : 0, pb = isPostedRec(b) ? 1 : 0;
                return pa !== pb ? pa - pb : ((Number(b.id) || 0) - (Number(a.id) || 0));
            });
        }
        this.renderCustomerFilterBar(filtered);
        if (this.activeCustomerKey && this.activeCustomerKey !== 'all') {
            filtered = filtered.filter(r => this._getCustomerGroupKey(r).key === this.activeCustomerKey);
        }

        if (filtered.length === 0) {
            container.innerHTML = `<div style="text-align:center; padding:40px 10px; color:#94a3b8;"><strong style="font-size:0.98rem; color:#f8fafc; display:block;">لا توجد إشعارات في هذا التصنيف</strong></div>`;
            return;
        }

        const allAccs = this.getAllReceivingAccounts();
        const resolveAcc = (curCode, curName) => {
            const c = String(curCode || '').trim(), n = String(curName || '').trim();
            const hit = allAccs.find(x => (c && c !== '170' && (x.val === c || x.rawId === c.replace(/^(bank|supp|cust|safe|wh|exp|emp)-/, ''))) || (n && x.name === n));
            return hit ? { val: hit.val, name: hit.name, lbl: `${hit.icon} ${hit.name}` } : { val: c || '', name: n || 'بنك الخرطوم', lbl: `🏦 ${n || 'بنك الخرطوم'}` };
        };
        const sep = 'border-left:1px solid rgba(148,163,184,0.25);';
        const liveDupMap = this._buildLiveDuplicateMap();
        const rowsHtml = filtered.map((r, idx) => {
            const dupReasonTxt = liveDupMap[Number(r.id)] || '';
            const isDup = r.status === 'duplicate_rejected' || r.issue_reason === 'duplicate' || !!dupReasonTxt;
            const isFailed = !isDup && (r.status === 'rejected' || r.issue_reason === 'failed_bank_transaction');
            const isOutbound = String(r.direction || '').toLowerCase() === 'outbound' || /^P-/i.test(String(r.voucher_no || ''));
            const isVer = r.status === 'verified' || r.status === 'reconciled';
            const isPosted = isVer && !!(r.voucher_no), amtNum = parseFloat(r.amount || 0);
            const fraudScore = parseInt(r.forgery_score || r.tampering_score || 0) || 0;
            const refCleanAlnum = String(r.transfer_no || '').replace(/[^A-Za-z0-9]+/g, '');
            const notesRawAll = String(r.notes || '') + ' ' + String(r.issue_reason || '');
            let dtShort = String(r.receipt_date || r.transfer_date || '').trim();
            if (!dtShort && r.notes) { const dm = String(r.notes).match(/\b(20\d{2}[-/]\d{2}[-/]\d{2}(?:\s+\d{1,2}:\d{2}(?::\d{2})?)?)\b/); if (dm) dtShort = dm[1].replace(/\//g, '-'); }
            const isMissingDate = !dtShort;
            if (!dtShort) dtShort = '—';
            const isFraudSusp = !isDup && !isFailed && (fraudScore >= 35 || r.issue_reason === 'suspicious_forgery');
            const isUnclear = !isDup && !isFailed && !isFraudSusp && (amtNum <= 0 || r.issue_reason === 'zero_amount' || r.issue_reason === 'non_financial_image' || r.issue_reason === 'blurry');
            const isCropped = !isDup && !isFailed && !isFraudSusp && !isUnclear && (r.issue_reason === 'cropped_missing_ref' || r.issue_reason === 'invalid_transfer_no_under_6_digits' || refCleanAlnum.length < 7);
            const isNoDateWarn = !isDup && !isFailed && !isFraudSusp && !isUnclear && !isCropped && !isPosted && isMissingDate;
            const isFuchsiaMov = !isDup && !isFailed && !isFraudSusp && !isUnclear && !isCropped && !isNoDateWarn && /تفاصيل\s*الحركة|movement\s*details/i.test(notesRawAll);
            const isCopperPaper = !isDup && !isFailed && !isFraudSusp && !isUnclear && !isCropped && !isNoDateWarn && !isFuchsiaMov && /إيصال\s*ورقي|ورقي|paper/i.test(notesRawAll);
            const isReviewed = !isDup && !isFailed && !isPosted && !isCropped && !isNoDateWarn && (r.reviewed === true || r.status === 'reviewed' || Number(this._reviewedReceiptIds?.[r.id] || 0) === 1);
            // 10-state unified status box: never marks failed, cropped/missing-ref, or missing-date as سليم
            let stLbl = isPosted ? (isOutbound ? 'مخصوم' : 'مرحّل') : (isOutbound ? 'صادر' : 'سليم');
            let stCss = isPosted
                ? (isOutbound
                    ? 'background:linear-gradient(135deg,#c2410c,#9a3412);border:1.2px solid #fdba74;color:#ffffff;'
                    : 'background:linear-gradient(135deg,#059669,#047857);border:1.2px solid #6ee7b7;color:#ffffff;')
                : (isOutbound
                    ? 'background:linear-gradient(135deg,#ea580c,#c2410c);border:1.2px solid #fed7aa;color:#ffffff;'
                    : 'background:linear-gradient(135deg,#0284c7,#0369a1);border:1.2px solid #7dd3fc;color:#ffffff;');
            let stTitle = isPosted
                ? (isOutbound ? 'إشعار تحويل صادر مرحّل ومخصوم من الحساب' : 'إشعار سليم ومرحّل في الحسابات')
                : (isOutbound ? 'إشعار تحويل صادر من المؤسسة (جاهز للخصم)' : 'إشعار سليم ومكتمل جاهز للترحيل');
            if (isDup) {
                stLbl = 'مكرر'; stCss = 'background:linear-gradient(135deg,#dc2626,#ef4444);border:1.1px solid #fca5a5;color:#ffffff;'; stTitle = dupReasonTxt ? ('إشعار مكرر — ' + dupReasonTxt) : 'إشعار مكرر — تم استخدام رقم العملية مسبقاً';
            } else if (isFailed) {
                stLbl = '🚫 فاشلة'; stCss = 'background:linear-gradient(135deg,#991b1b,#7f1d1d);border:1.2px solid #f87171;color:#ffffff;'; stTitle = 'عملية بنكية فاشلة / مرفوضة من البنك — غير معتمدة للترحيل';
            } else if (isFraudSusp) {
                stLbl = 'تزوير'; stCss = 'background:linear-gradient(135deg,#7c3aed,#a855f7);border:1.1px solid #e9d5ff;color:#ffffff;'; stTitle = 'اشتباه تزوير وتلاعب في الصورة';
            } else if (isUnclear) {
                stLbl = 'غير واضح'; stCss = 'background:linear-gradient(135deg,#d97706,#f59e0b);border:1.1px solid #fde68a;color:#0f172a;'; stTitle = 'صورة غير واضحة أو المبلغ غير ظاهر — تحت التدقيق اليدوي';
            } else if (isCropped) {
                stLbl = 'مقطوع'; stCss = 'background:linear-gradient(135deg,#0284c7,#0ea5e9);border:1.1px solid #7dd3fc;color:#ffffff;'; stTitle = 'إشعار مقطوع أو ينقصه رقم العملية الصحيح';
            } else if (isNoDateWarn) {
                stLbl = 'بلا تاريخ'; stCss = 'background:linear-gradient(135deg,#b45309,#f59e0b);border:1.1px solid #fde68a;color:#ffffff;'; stTitle = 'ينقصه تاريخ الإشعار — اضغط 🔄 لإعادة القراءة أو دقّق الصورة';
            } else if (isFuchsiaMov) {
                stLbl = 'حركة'; stCss = 'background:linear-gradient(135deg,#db2777,#ec4899);border:1.1px solid #fbcfe8;color:#ffffff;'; stTitle = 'إشعار تفاصيل حركة';
            } else if (isCopperPaper) {
                stLbl = 'ورقي'; stCss = 'background:linear-gradient(135deg,#c2410c,#ea580c);border:1.1px solid #fdba74;color:#ffffff;'; stTitle = 'إيصال ورقي';
            } else if (isReviewed) {
                stLbl = 'تمت المراجعة'; stCss = 'background:linear-gradient(135deg,#020617,#1e293b);border:1.2px solid #94a3b8;color:#ffffff;'; stTitle = 'تمت معاينة ومراجعة الإشعار';
            }
            const editDraft = (this._editingRows && this._editingRows[Number(r.id)]) || null;
            const isUnlocked = !isPosted || !!editDraft;
            const canEditFrom = !!editDraft;
            const rowBg = (isDup || isFailed) ? 'rgba(127,29,29,0.28)' : (isFraudSusp ? 'rgba(88,28,135,0.28)' : (isOutbound ? 'rgba(154,52,18,0.22)' : (isUnclear ? 'rgba(120,53,15,0.24)' : (isCropped ? 'rgba(7,89,133,0.24)' : (isPosted ? 'rgba(6,78,59,0.18)' : 'rgba(6,78,59,0.12)')))));
            const isPrevActive = Number(this._previewingReceiptId || 0) === Number(r.id);
            const effRowBg = isPrevActive ? 'rgba(245,158,11,0.30)' : rowBg;
            const effRowOutline = isPrevActive ? 'outline:2px solid #fbbf24;outline-offset:-2px;' : '';
            const numBg = stCss;
            const numTitle = stLbl;
            const fmtAmt = amtNum.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
            const recAcc = editDraft && editDraft.newRecName ? { val: editDraft.newRecId, name: editDraft.newRecName } : resolveAcc(r.bank_code, r.bank_name);
            const curLbl = escapeHtml(recAcc.name || 'بنك الخرطوم');
            const phoneTxt = String((editDraft && editDraft.newCustPhone) || r.customer_phone || '').trim();
            const dispCustRaw = (editDraft && editDraft.newCustName) ? editDraft.newCustName : r.customer_name;
            const rawCustName = String(dispCustRaw || 'غير محدد').replace(/^[🏦🚚👥🗄️🏬💸👔👤]+\s*/, '').replace(/\s*[-•|]\s*تحويل.*$/i, '').trim() || 'غير محدد';
            const cleanName = escapeHtml(rawCustName);
            const delegateLbl = String(r.delegate_label || '').trim();
            const waSlotNum = parseInt(r.wa_slot || 0, 10) || 0;
            const metaTagsHtml = [
                isOutbound ? `<span style="display:inline-block;padding:0 4px;border-radius:4px;background:rgba(234,88,12,0.32);border:1px solid #fb923c;color:#fed7aa;font-size:0.60rem;font-weight:900;">📤 صادر (خصم)</span>` : '',
                delegateLbl ? `<span style="display:inline-block;padding:0 4px;border-radius:4px;background:rgba(56,189,248,0.22);border:1px solid #38bdf8;color:#bae6fd;font-size:0.60rem;font-weight:800;">👤 مندوب: ${escapeHtml(delegateLbl)}</span>` : '',
                waSlotNum > 1 ? `<span style="display:inline-block;padding:0 4px;border-radius:4px;background:rgba(148,163,184,0.2);color:#cbd5e1;font-size:0.58rem;font-weight:800;">واتساب #${waSlotNum}</span>` : ''
            ].filter(Boolean).join(' ');
            const dynFs = (len, s1, s2, s3, s4) => (len > 30 ? s4 : (len > 22 ? s3 : (len > 15 ? s2 : s1)));
            const nameFs = dynFs(rawCustName.length, '0.90rem', '0.80rem', '0.72rem', '0.64rem');
            const recFs = dynFs((recAcc.name || '').length, '0.85rem', '0.76rem', '0.68rem', '0.60rem');
            const refStr = String(r.transfer_no || '---');
            const refFs = refStr.length > 15 ? '0.76rem' : (refStr.length > 11 ? '0.86rem' : '0.95rem');
            const amtFs = fmtAmt.length > 11 ? '0.86rem' : (fmtAmt.length > 8 ? '0.96rem' : '1.06rem');
            const btnCss = 'height:22px;padding:0 4.5px;border-radius:5px;font-size:0.65rem;font-family:inherit;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;white-space:nowrap;text-decoration:none;flex-shrink:0;';
            const rawCidStr = String(r.customer_id || '').trim();
            const isSupplierRow = /^supp-/i.test(rawCidStr);
            const rcCustId = rawCidStr ? (isSupplierRow ? rawCidStr : ('cust-' + rawCidStr.replace(/^cust-/i, ''))) : '';
            const rcAccType = isSupplierRow ? 'supplier' : 'customer';
            const rawNotesStr = String(r.notes || '').replace(/\s*\|\s*/g, ' • ').trim();
            const commentClean = rawNotesStr
                .replace(/إشعار تحويل وارد من واتساب\s*/gi, '')
                .replace(/تم الترحيل تلقائياً[^\•\|]*/gi, '')
                .trim();
            const tipComment = escapeHtml(commentClean || 'لا يوجد تعليق مسجل في هذا الإشعار');
            const receiverRaw = String(r.receiver_name || r.receiver_account || r.beneficiary_name || r.to_account_name || r.bank_name || recAcc.name || 'غير محدد في الإشعار').trim();
            const receiverBankExtra = (r.bank_name && !receiverRaw.includes(r.bank_name)) ? (' — ' + r.bank_name) : '';
            const tipReceiver = escapeHtml(receiverRaw + receiverBankExtra);
            const cellsMap = {
                idx: `<td data-col="idx" style="padding:5px 4px;box-sizing:border-box;text-align:center;overflow:hidden;${sep}" title="${numTitle}"><span style="display:inline-flex;align-items:center;justify-content:center;min-width:26px;height:22px;padding:0 4px;border-radius:6px;color:#ffffff;font-weight:900;font-size:0.78rem;font-variant-numeric:tabular-nums;${numBg}">${idx + 1}</span></td>`,
                from: `<td data-col="from" class="inbound-name-cell" data-rc-account-id="${escapeHtml(rcCustId)}" data-rc-account-name="${cleanName}" data-rc-account-phone="${escapeHtml(phoneTxt)}" data-rc-account-type="${rcAccType}" title="${cleanName}${delegateLbl ? ' (مندوب: ' + escapeHtml(delegateLbl) + ')' : ''}${waSlotNum ? ' [واتساب #' + waSlotNum + ']' : ''} — كليك يمين للخيارات" style="padding:5px 5px;box-sizing:border-box;text-align:center;cursor:context-menu;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;${sep}"><span style="font-family:'Cairo','Tajawal',sans-serif;font-weight:800;color:#ffffff;font-size:${nameFs};display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${cleanName}</span>${metaTagsHtml ? `<div style="display:flex;align-items:center;justify-content:center;gap:3px;margin-top:2px;flex-wrap:wrap;">${metaTagsHtml}</div>` : ''}</td>`,
                to: `<td data-col="to" data-hover-label="الحساب المرسل إليه في الإشعار" data-hover-text="${tipReceiver}" onmouseenter="InboundBankakManager.showSmartHoverTip(this)" onmouseleave="InboundBankakManager.hideSmartHoverTip()" style="padding:5px 5px;box-sizing:border-box;overflow:hidden;${sep}"><div style="position:relative;width:100%;"><input type="text" class="inbound-row-rec-input" data-row-id="${r.id}" data-rc-account-id="${escapeHtml(recAcc.val)}" data-rc-account-name="${escapeHtml(recAcc.name)}" data-acc-val="${escapeHtml(recAcc.val)}" data-acc-name="${escapeHtml(recAcc.name)}" value="${curLbl}" data-cur-label="${curLbl}" autocomplete="off" ${isUnlocked ? `onclick="InboundBankakManager.openAccountSearchMenu(this, ${r.id}, true)" onfocus="this.select();InboundBankakManager.openAccountSearchMenu(this, ${r.id}, true)" oninput="InboundBankakManager.openAccountSearchMenu(this, ${r.id}, false)"` : 'readonly'} placeholder="اختر إلى حساب..." style="width:100%;height:26px;box-sizing:border-box;background:${isUnlocked ? '#0f172a' : 'rgba(100,116,139,0.42)'};color:${isUnlocked ? '#fde047' : '#cbd5e1'};border:${isUnlocked ? '1.4px solid rgba(245,158,11,0.68)' : '1px solid rgba(148,163,184,0.48)'};border-radius:7px;padding:0 5px 0 22px;font-family:'Cairo','Tajawal',sans-serif;font-size:${recFs};font-weight:${isUnlocked ? '900' : '700'};text-align:center;outline:none;cursor:${isUnlocked ? 'pointer' : 'not-allowed'};overflow:hidden;text-overflow:ellipsis;">${isUnlocked ? `<button type="button" class="inbound-acc-dd-arrow" tabindex="-1" onclick="event.stopPropagation();InboundBankakManager.toggleAccountSearchMenu(this.previousElementSibling, ${r.id})" title="فتح القائمة المنسدلة" style="position:absolute;left:2px;top:50%;transform:translateY(-50%);width:19px;height:20px;border:none;border-radius:5px;background:rgba(245,158,11,0.22);color:#fde047;font-size:0.72rem;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;padding:0;">▾</button>` : `<span style="position:absolute;left:5px;top:50%;transform:translateY(-50%);font-size:0.70rem;color:#94a3b8;pointer-events:none;">🔒</span>`}</div></td>`,
                ref: `<td data-col="ref" data-hover-label="التعليق في الإشعار" data-hover-text="${tipComment}" onmouseenter="InboundBankakManager.showSmartHoverTip(this)" onmouseleave="InboundBankakManager.hideSmartHoverTip()" style="padding:5px 5px;box-sizing:border-box;text-align:center;direction:ltr;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;cursor:help;${sep}"><div style="color:#7dd3fc;font-family:'Inter','Cairo',sans-serif;font-variant-numeric:tabular-nums;font-weight:900;font-size:${refFs};overflow:hidden;text-overflow:ellipsis;">${escapeHtml(refStr)}</div><div style="font-size:0.69rem;color:${isMissingDate ? '#fbbf24' : '#cbd5e1'};font-weight:800;font-variant-numeric:tabular-nums;">${escapeHtml(dtShort)}</div></td>`,
                amt: `<td data-col="amt" style="padding:5px 5px;box-sizing:border-box;text-align:center;direction:ltr;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;${sep}"><strong style="color:${isOutbound ? '#fb923c' : '#fde047'};font-size:${amtFs};font-family:'Inter','Cairo',sans-serif;font-variant-numeric:tabular-nums;font-weight:900;">${isOutbound ? '-' : ''}${fmtAmt}</strong></td>`,
                act: `<td data-col="act" style="padding:5px 4px;box-sizing:border-box;overflow:visible;"><div style="display:flex;align-items:center;justify-content:center;gap:2.5px;flex-wrap:nowrap;overflow:visible;"><button type="button" onclick="InboundBankakManager.openSidePreviewById(${r.id})" style="width:21px;height:22px;padding:0;border-radius:5px;background:rgba(14,165,233,0.28);border:1.2px solid #38bdf8;color:#ffffff;cursor:pointer;font-size:0.72rem;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;" title="معاينة فورية للمقارنة">👁</button><span title="${stTitle}" style="${btnCss}min-width:44px;cursor:default;${stCss}">${stLbl}</span>${(!isPosted && !isDup && !isFailed) ? `<button type="button" class="inb-btn-post" onclick="InboundBankakManager.postToAccountsDirect(${r.id}, this)" title="${isOutbound ? 'ترحيل وخصم الإشعار الصادر من الحساب' : 'ترحيل الإشعار في الحسابات'}" style="${btnCss}padding:0 6px;gap:2px;background:linear-gradient(135deg,${isOutbound ? '#ea580c,#c2410c' : '#10b981,#047857'}) !important;border:1.4px solid ${isOutbound ? '#fdba74' : '#6ee7b7'} !important;color:#ffffff !important;box-shadow:0 0 8px rgba(16,185,129,0.40);">${isOutbound ? '✔ خصم' : '✔ ترحيل'}</button>` : ''}${isPosted ? ((editDraft && editDraft.dirty) ? `<button type="button" class="inb-btn-save-edit" onclick="InboundBankakManager.confirmSaveEditedRow(${r.id}, this)" style="${btnCss}padding:0 6px;gap:2px;background:linear-gradient(135deg,#0284c7,#0369a1) !important;border:1.4px solid #7dd3fc !important;color:#ffffff !important;">💾 حفظ</button>` : `<button type="button" class="inb-btn-edit" onclick="InboundBankakManager.unlockOrEditRow(${r.id})" title="تعديل وإعادة توجيه الإشعار المرحّل" style="${btnCss}padding:0 6px;gap:2px;background:linear-gradient(135deg,#ea580c,#c2410c) !important;border:1.4px solid #fdba74 !important;color:#ffffff !important;box-shadow:0 0 8px rgba(234,88,12,0.42);">✎ تعديل</button>`) : ''}<button type="button" onclick="InboundBankakManager.inspectInVoucher(${r.id})" style="${btnCss}background:rgba(59,130,246,0.22);border:1px solid #60a5fa;color:#dbeafe;">السند</button><button type="button" onclick="InboundBankakManager.checkForgeryOnDemand(${r.id}, this)" style="${btnCss}background:rgba(168,85,247,0.22);border:1px solid #c084fc;color:#f3e8ff;">تزوير</button><button type="button" onclick="InboundBankakManager.rescanReceiptById(${r.id}, this)" style="width:20px;height:22px;padding:0;border-radius:5px;background:rgba(250,204,21,0.18);border:1.1px solid #facc15;color:#fef08a;cursor:pointer;font-size:0.66rem;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;" title="إعادة قراءة الإشعار (تحديث البيانات)">🔄</button><button type="button" onclick="InboundBankakManager.dismissReceipt(${r.id})" style="width:20px;height:22px;padding:0;border-radius:5px;background:rgba(239,68,68,0.18);border:1px solid rgba(239,68,68,0.45);color:#fca5a5;cursor:pointer;font-weight:900;font-size:0.70rem;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;" title="حذف">✕</button></div></td>`
            };
            const activeCols = this._getColConfig().filter(c => c.visible);
            return `<tr data-row-id="${r.id}" data-orig-bg="${rowBg}" style="background:${effRowBg};border-bottom:1px solid rgba(148,163,184,0.22);${effRowOutline}" onmouseenter="if(Number(InboundBankakManager._previewingReceiptId||0)!==${r.id})this.style.background='rgba(56,189,248,0.13)'" onmouseleave="if(Number(InboundBankakManager._previewingReceiptId||0)!==${r.id})this.style.background='${rowBg}'">${activeCols.map(c => cellsMap[c.id] || '').join('')}</tr>`;
        }).join('');
        const filteredTotalAmt = filtered.reduce((acc, r) => acc + (Number(r.amount) || 0), 0);
        const fmtFilteredTotal = filteredTotalAmt.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
        const tabFootLbl = this.activeFilter === 'verified' ? 'إجمالي الإشعارات المرحّلة' : (this.activeFilter === 'awaiting_approval' ? 'إجمالي إشعارات الانتظار' : 'الإجمالي العام للإشعارات');
        const visCols = this._getColConfig().filter(c => c.visible);
        const totW = visCols.reduce((s, c) => s + (Number(c.width) || 10), 0) || 100;
        const colgroupHtml = visCols.map(c => `<col style="width:${((Number(c.width) || 10) / totW * 100).toFixed(2)}%;">`).join('');
        const thHtml = visCols.map((c, ci) => {
            const isLast = ci === visCols.length - 1;
            if (c.id === 'act') {
                return `<th style="padding:6px 5px;text-align:center;${isLast ? '' : sep}"><div style="display:flex;align-items:center;justify-content:space-between;gap:4px;"><span style="flex:1;text-align:center;">خيارات الإجراء</span><button type="button" onclick="InboundBankakManager.deleteAllVisibleReceipts(this)" title="حذف جميع الإشعارات الظاهرة في هذا التبويب" style="height:22px;padding:0 7px;border-radius:6px;background:linear-gradient(135deg,#dc2626,#991b1b);border:1.2px solid #fca5a5;color:#ffffff;font-family:inherit;font-size:0.68rem;font-weight:900;cursor:pointer;white-space:nowrap;flex-shrink:0;">🗑️ حذف الكل</button></div></th>`;
            }
            return `<th style="padding:8px 5px;text-align:center;${isLast ? '' : sep}">${escapeHtml(c.label)}</th>`;
        }).join('');
        container.innerHTML = `<div style="border:1.5px solid rgba(56,189,248,0.38);border-radius:10px;overflow-y:auto;overflow-x:hidden;background:rgba(2,6,23,0.78);width:100%;box-sizing:border-box;">
            <table style="width:100%;table-layout:fixed;border-collapse:collapse;text-align:center;">
                <colgroup>${colgroupHtml}</colgroup>
                <thead><tr style="background:linear-gradient(90deg,#0f172a,#1e293b);border-bottom:2px solid #38bdf8;color:#7dd3fc;font-family:'Cairo','Tajawal',sans-serif;font-size:0.85rem;font-weight:900;position:sticky;top:0;z-index:5;">${thHtml}</tr></thead>
                <tbody>${rowsHtml}</tbody>
                <tfoot><tr style="background:linear-gradient(90deg,#0f172a,#1e293b);border-top:2px solid #38bdf8;color:#f8fafc;font-family:'Cairo','Tajawal',sans-serif;font-weight:900;position:sticky;bottom:0;z-index:5;">
                    <td colspan="${Math.max(1, visCols.length - 1)}" style="padding:9px 10px;text-align:right;font-size:0.88rem;color:#e0f2fe;${sep}">∑ ${tabFootLbl} <span style="display:inline-block;margin-right:6px;padding:1px 8px;border-radius:999px;background:rgba(56,189,248,0.22);border:1px solid rgba(125,211,252,0.45);color:#7dd3fc;font-size:0.80rem;font-variant-numeric:tabular-nums;">${filtered.length} إشعار</span> — <strong style="color:#fde047;font-size:1.05rem;font-family:'Inter','Cairo',sans-serif;font-variant-numeric:tabular-nums;direction:ltr;display:inline-block;">${fmtFilteredTotal}</strong> ج.س</td>
                    <td style="padding:9px 8px;text-align:center;font-size:0.80rem;color:#34d399;">التوتال النهائي</td>
                </tr></tfoot>
            </table>
        </div>`;
    },

    _defaultCols: function() {
        return [
            { id: 'idx', label: '#', width: 4, visible: true },
            { id: 'from', label: 'من حساب', width: 19.5, visible: true },
            { id: 'to', label: 'إلى حساب', width: 20.5, visible: true },
            { id: 'ref', label: 'رقم العملية والتاريخ', width: 14.5, visible: true },
            { id: 'amt', label: 'المبلغ', width: 12, visible: true },
            { id: 'act', label: 'خيارات الإجراء', width: 29.5, visible: true }
        ];
    },
    _getColConfig: function() {
        const defs = this._defaultCols();
        try {
            const raw = localStorage.getItem('mg_inbound_cols_v1');
            if (!raw) return defs;
            const saved = JSON.parse(raw);
            if (!Array.isArray(saved) || !saved.length) return defs;
            const byId = Object.fromEntries(defs.map(d => [d.id, d]));
            const out = [];
            saved.forEach(s => { if (s && byId[s.id]) out.push({ id: s.id, label: byId[s.id].label, width: Math.max(4, Math.min(60, Number(s.width) || byId[s.id].width)), visible: s.visible !== false }); });
            defs.forEach(d => { if (!out.some(x => x.id === d.id)) out.push(d); });
            return out.some(x => x.visible) ? out : defs;
        } catch (_) { return defs; }
    },
    openColumnCustomizerModal: function() {
        const mid = 'inbound-col-customizer-modal';
        if (document.getElementById(mid)) document.getElementById(mid).remove();
        let cols = this._getColConfig().map(c => ({ ...c }));
        const ov = document.createElement('div');
        ov.id = mid;
        ov.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.78);display:flex;align-items:center;justify-content:center;padding:12px;font-family:Cairo,Tajawal,sans-serif;direction:rtl;';
        ov.onclick = (e) => { if (e.target === ov) ov.remove(); };
        const renderBox = () => {
            ov.innerHTML = `<div style="width:min(94vw,430px);background:#0f172a;border:2px solid #818cf8;border-radius:16px;padding:14px 16px;color:#fff;box-shadow:0 20px 50px rgba(0,0,0,0.8);">
                <div style="display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(148,163,184,0.25);padding-bottom:8px;margin-bottom:10px;">
                    <strong style="font-size:1rem;color:#c7d2fe;">⚙️ تخصيص أعمدة ترحيل الإشعارات</strong>
                    <button type="button" id="inb-cc-close" style="background:none;border:none;color:#94a3b8;font-size:1.15rem;cursor:pointer;font-weight:900;">✕</button>
                </div>
                <div style="display:flex;flex-direction:column;gap:6px;max-height:55vh;overflow:auto;">
                    ${cols.map((c, i) => `<div style="display:flex;align-items:center;gap:6px;background:rgba(30,41,59,0.78);border:1px solid rgba(129,140,248,0.35);border-radius:9px;padding:6px 8px;">
                        <input type="checkbox" data-vis="${i}" ${c.visible ? 'checked' : ''} style="width:16px;height:16px;cursor:pointer;">
                        <span style="flex:1;font-size:0.84rem;font-weight:900;color:#f8fafc;">${escapeHtml(c.label)}</span>
                        <input type="number" data-w="${i}" value="${c.width}" min="4" max="55" step="0.5" title="العرض %" style="width:58px;height:26px;background:#020617;color:#fde047;border:1px solid #475569;border-radius:6px;text-align:center;font-weight:900;font-size:0.82rem;">
                        <span style="font-size:0.72rem;color:#94a3b8;">%</span>
                        <button type="button" data-mv="${i}:-1" ${i === 0 ? 'disabled' : ''} style="width:24px;height:24px;border-radius:6px;border:1px solid #475569;background:#1e293b;color:#fff;cursor:pointer;font-size:0.72rem;">▲</button>
                        <button type="button" data-mv="${i}:1" ${i === cols.length - 1 ? 'disabled' : ''} style="width:24px;height:24px;border-radius:6px;border:1px solid #475569;background:#1e293b;color:#fff;cursor:pointer;font-size:0.72rem;">▼</button>
                    </div>`).join('')}
                </div>
                <div style="display:flex;gap:8px;margin-top:12px;">
                    <button type="button" id="inb-cc-save" style="flex:1.4;height:36px;border-radius:9px;background:linear-gradient(135deg,#059669,#10b981);border:1.5px solid #6ee7b7;color:#fff;font-family:inherit;font-weight:900;font-size:0.86rem;cursor:pointer;">💾 حفظ التخصيص نهائياً</button>
                    <button type="button" id="inb-cc-reset" style="flex:0.8;height:36px;border-radius:9px;background:rgba(245,158,11,0.2);border:1.2px solid #f59e0b;color:#fde68a;font-family:inherit;font-weight:900;font-size:0.80rem;cursor:pointer;">↺ افتراضي</button>
                </div>
            </div>`;
            ov.querySelector('#inb-cc-close').onclick = () => ov.remove();
            ov.querySelectorAll('[data-vis]').forEach(el => { el.onchange = () => { cols[Number(el.dataset.vis)].visible = el.checked; }; });
            ov.querySelectorAll('[data-w]').forEach(el => { el.oninput = () => { cols[Number(el.dataset.w)].width = Math.max(4, Math.min(55, parseFloat(el.value) || 10)); }; });
            ov.querySelectorAll('[data-mv]').forEach(el => {
                el.onclick = () => {
                    const [idxStr, dirStr] = el.dataset.mv.split(':');
                    const i = Number(idxStr), j = i + Number(dirStr);
                    if (j >= 0 && j < cols.length) { const t = cols[i]; cols[i] = cols[j]; cols[j] = t; renderBox(); }
                };
            });
            ov.querySelector('#inb-cc-reset').onclick = () => { localStorage.removeItem('mg_inbound_cols_v1'); ov.remove(); this.renderList(); if (typeof showToast === 'function') showToast('↺ تم استعادة المقاسات الافتراضية للأعمدة', 'info'); };
            ov.querySelector('#inb-cc-save').onclick = () => { localStorage.setItem('mg_inbound_cols_v1', JSON.stringify(cols)); ov.remove(); this.renderList(); if (typeof showToast === 'function') showToast('✅ تم حفظ مقاسات وترتيب الأعمدة نهائياً', 'success'); };
        };
        document.body.appendChild(ov);
        renderBox();
    },
    deleteAllVisibleReceipts: async function(btnEl) {
        const list = (this.receipts || []).filter(r => {
            const isPosted = (r.status === 'verified' || r.status === 'reconciled') && !!r.voucher_no;
            if (this.activeFilter === 'verified') return isPosted;
            if (this.activeFilter === 'awaiting_approval') return !isPosted;
            return true;
        });
        if (!list.length) { if (typeof showToast === 'function') showToast('لا توجد إشعارات للحذف في هذا التبويب', 'info'); return; }
        const confirmed = await new Promise((resolve) => {
            const isLight = document.documentElement.classList.contains('light-theme');
            const ov = document.createElement('div');
            ov.id = 'mg-elegant-del-confirm-ov';
            ov.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.72);backdrop-filter:blur(6px);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
            const cardBg = isLight ? 'linear-gradient(145deg,#ffffff,#fff5f5)' : 'linear-gradient(145deg,#0f172a,#1e1b2e)';
            const txtMain = isLight ? '#0f172a' : '#f8fafc';
            const txtSub = isLight ? '#475569' : '#cbd5e1';
            ov.innerHTML = `<div style="width:min(92vw,410px);background:${cardBg};border:2px solid rgba(239,68,68,0.65);border-radius:18px;padding:22px 20px 18px;box-shadow:0 24px 60px rgba(0,0,0,0.65),0 0 28px rgba(239,68,68,0.22);text-align:center;">
                <div style="width:56px;height:56px;margin:0 auto 12px;border-radius:999px;background:linear-gradient(135deg,rgba(239,68,68,0.22),rgba(185,28,28,0.35));border:2px solid #f87171;display:flex;align-items:center;justify-content:center;font-size:1.65rem;box-shadow:0 0 18px rgba(239,68,68,0.35);">🗑️</div>
                <div style="font-size:1.08rem;font-weight:900;color:${txtMain};margin-bottom:8px;">تأكيد حذف الإشعارات الظاهرة</div>
                <div style="font-size:0.88rem;font-weight:700;color:${txtSub};line-height:1.65;margin-bottom:14px;">هل أنت متأكد من حذف جميع الإشعارات المعروضة في هذا التبويب دفعة واحدة؟</div>
                <div style="display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border-radius:999px;background:rgba(239,68,68,0.16);border:1.5px solid rgba(248,113,113,0.6);color:#ef4444;font-weight:900;font-size:0.92rem;margin-bottom:18px;"><span>⚠️ العدد المحدد للحذف:</span><span style="background:#dc2626;color:#fff;padding:1px 10px;border-radius:999px;">${list.length} إشعار</span></div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <button type="button" id="mg-del-ok" style="height:40px;border-radius:11px;background:linear-gradient(135deg,#ef4444,#b91c1c);border:1.5px solid #fca5a5;color:#fff;font-family:inherit;font-size:0.92rem;font-weight:900;cursor:pointer;box-shadow:0 6px 18px rgba(220,38,38,0.42);">🗑️ نعم، احذف الكل</button>
                    <button type="button" id="mg-del-cancel" style="height:40px;border-radius:11px;background:${isLight ? '#e2e8f0' : 'rgba(148,163,184,0.18)'};border:1.5px solid ${isLight ? '#94a3b8' : 'rgba(148,163,184,0.45)'};color:${txtMain};font-family:inherit;font-size:0.92rem;font-weight:900;cursor:pointer;">إلغاء وتراجع</button>
                </div>
            </div>`;
            const close = (val) => { document.removeEventListener('keydown', onKey); ov.remove(); resolve(val); };
            const onKey = (e) => { if (e.key === 'Escape') close(false); };
            document.addEventListener('keydown', onKey);
            ov.onclick = (e) => { if (e.target === ov) close(false); };
            ov.querySelector('#mg-del-ok').onclick = () => close(true);
            ov.querySelector('#mg-del-cancel').onclick = () => close(false);
            document.body.appendChild(ov);
        });
        if (!confirmed) return;
        const orig = btnEl ? btnEl.innerHTML : '';
        if (btnEl) { btnEl.disabled = true; btnEl.innerHTML = '⏳ جاري الحذف...'; }
        try {
            const tId = this.getActiveTenantId();
            let done = 0;
            for (const r of list) {
                try {
                    const res = await fetch(`api/inbound_receipts.php?action=delete&id=${r.id}&tenant_id=${encodeURIComponent(tId)}`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: r.id, tenant_id: tId }) });
                    const d = await res.json().catch(() => null);
                    if (d && d.success) done++;
                } catch (_) {}
            }
            await this.refreshReceipts();
            if (typeof showToast === 'function') showToast(`🗑️ تم حذف (${done}) إشعار بنجاح`, 'success');
        } finally {
            if (btnEl) { btnEl.disabled = false; btnEl.innerHTML = orig || '🗑️ حذف الكل'; }
        }
    },

    showSmartHoverTip: function(cellEl) {
        if (!cellEl) return;
        const lbl = cellEl.getAttribute('data-hover-label') || '';
        const txt = cellEl.getAttribute('data-hover-text') || '';
        if (!txt) return;
        let tip = document.getElementById('inbound-smart-hover-tip');
        if (!tip) {
            tip = document.createElement('div');
            tip.id = 'inbound-smart-hover-tip';
            tip.style.cssText = 'position:fixed;z-index:2147483647;pointer-events:none;max-width:340px;padding:8px 12px;border-radius:10px;background:#0b1224;border:1.8px solid #38bdf8;color:#ffffff;font-family:Cairo,Tajawal,sans-serif;direction:rtl;text-align:right;box-shadow:0 12px 28px rgba(0,0,0,0.75);line-height:1.45;';
            document.body.appendChild(tip);
        }
        tip.innerHTML = `<div style="font-size:0.74rem;color:#7dd3fc;font-weight:900;margin-bottom:3px;">${lbl}</div><div style="font-size:0.88rem;color:#ffffff;font-weight:800;word-break:break-word;">${txt}</div>`;
        tip.style.display = 'block';
        const r = cellEl.getBoundingClientRect();
        const th = tip.offsetHeight || 58;
        const tw = tip.offsetWidth || 240;
        // Position strictly above or below so it never covers the date, transfer number, or target account box
        const topPos = (r.top - th - 10 > 8) ? (r.top - th - 10) : (r.bottom + 10);
        const leftPos = Math.max(10, Math.min(window.innerWidth - tw - 10, r.left + (r.width - tw) / 2));
        tip.style.top = topPos + 'px';
        tip.style.left = leftPos + 'px';
    },
    hideSmartHoverTip: function() {
        const tip = document.getElementById('inbound-smart-hover-tip');
        if (tip) tip.style.display = 'none';
    },

    openAssignCustomerById: function(receiptId) {
        const r = (this.receipts || []).find(x => Number(x.id) === Number(receiptId));
        if (!r) return;
        const m = document.getElementById('inbound-assign-customer-modal');
        if (m && m.parentElement !== document.body) document.body.appendChild(m);
        if (typeof this.openAssignCustomerModal === 'function') {
            this.openAssignCustomerModal(r.id, r.customer_name || '', r.customer_phone || '', r.amount || 0, r.transfer_no || '');
        }
    },

    unlockOrEditRow: function(receiptId) {
        const rid = Number(receiptId);
        if (!this._editingRows) this._editingRows = {};
        if (this._editingRows[rid] && !this._editingRows[rid].dirty) { delete this._editingRows[rid]; this.renderList(); return; }
        const r = (this.receipts || []).find(x => Number(x.id) === rid) || {};
        const fmtAmt = parseFloat(r.amount || 0).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
        const origCust = String(r.customer_name || 'غير محدد').replace(/^[🏦🚚👥🗄️🏬💸👔👤]+\s*/, '').replace(/\s*[-•|]\s*تحويل.*$/i, '').trim() || 'غير محدد';
        const hit = this.getAllReceivingAccounts().find(x => (r.bank_code && r.bank_code !== '170' && x.val === r.bank_code) || (r.bank_name && x.name === r.bank_name));
        const origRecId = hit ? hit.val : (r.bank_code || '');
        const origRecName = hit ? hit.name : (r.bank_name || 'بنك الخرطوم');
        const mid = 'inbound-edit-warn-modal'; if (document.getElementById(mid)) document.getElementById(mid).remove();
        const d = document.createElement('div'); d.id = mid;
        d.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.88);display:flex;align-items:center;justify-content:center;padding:16px;font-family:Cairo,Tajawal,sans-serif;direction:rtl;';
        d.innerHTML = `<div style="width:min(490px,94vw);background:linear-gradient(155deg,#450a0a,#1a0508);border:2.2px solid #ef4444;border-radius:16px;padding:20px 22px;color:#fff;box-shadow:0 28px 70px rgba(0,0,0,0.95);text-align:center;"><h3 style="margin:0 0 10px;font-size:1.15rem;font-weight:900;color:#fca5a5;">تنبيه هام قبل التعديل</h3><div style="font-size:0.94rem;color:#fee2e2;line-height:1.75;margin-bottom:18px;font-weight:800;background:rgba(220,38,38,0.22);padding:12px;border-radius:10px;border:1.4px solid rgba(248,113,113,0.55);">تنبيه هام: سوف يتم حذف الرصيد (<strong style="color:#fde047;">${fmtAmt}</strong>) من حساب (<strong style="color:#ffffff;">${escapeHtml(origRecName)}</strong>) وإضافته في الحساب الجديد فور الحفظ.</div><div style="display:flex;justify-content:center;gap:10px;"><button type="button" id="inbound-warn-cancel" style="height:38px;padding:0 22px;border-radius:9px;background:rgba(148,163,184,0.18);border:1.4px solid rgba(148,163,184,0.45);color:#e2e8f0;font-family:inherit;font-weight:900;font-size:0.9rem;cursor:pointer;">إلغاء</button><button type="button" id="inbound-warn-ok" style="height:38px;padding:0 26px;border-radius:9px;background:linear-gradient(135deg,#dc2626,#991b1b);border:1.5px solid #fca5a5;color:#ffffff;font-family:inherit;font-weight:900;font-size:0.92rem;cursor:pointer;">موافق ومتابعة التعديل</button></div></div>`;
        document.body.appendChild(d);
        d.querySelector('#inbound-warn-cancel').onclick = () => d.remove();
        d.querySelector('#inbound-warn-ok').onclick = async () => {
            const okBtn = d.querySelector('#inbound-warn-ok');
            if (okBtn) { okBtn.disabled = true; okBtn.textContent = 'جاري التحويل للانتظار...'; }
            const tId = this.getActiveTenantId();
            try {
                const res = await fetch('api/inbound_receipts.php?action=unpost_to_pending&tenant_id=' + encodeURIComponent(tId), {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'unpost_to_pending', tenant_id: tId, id: rid })
                });
                const data = await res.json();
                if (data && data.success) {
                    const prevVNo = data.old_voucher_no || r.voucher_no || '';
                    if (prevVNo) {
                        try {
                            const getTK = window.getTenantKey || ((k) => k);
                            ['erp_single_receipts_v1', getTK('erp_single_receipts_v1'), 'erp_receipts_v1', getTK('erp_receipts_v1')].forEach(k => {
                                const arr = JSON.parse(localStorage.getItem(k) || '[]');
                                if (Array.isArray(arr)) localStorage.setItem(k, JSON.stringify(arr.filter(v => v && String(v.id) !== String(prevVNo) && String(v.voucherNo) !== String(prevVNo) && String(v.receiptNo) !== String(prevVNo))));
                            });
                        } catch (_) {}
                    }
                    r.status = 'pending';
                    r.issue_reason = 'manual_edit_pending';
                    r.voucher_no = null;
                    delete this._editingRows[rid];
                    d.remove();
                    this.updateStats(this.stats || {});
                    this.renderList();
                    if (typeof showToast === 'function') showToast('تم نقل الإشعار من (مرحّل) إلى (انتظار) وحفظ الحالة بنجاح — اختر الحساب ثم اضغط ترحيل', 'warning');
                    setTimeout(() => { const inp = document.querySelector(`.inbound-row-rec-input[data-row-id="${rid}"]`); if (inp) { inp.focus(); inp.select(); } }, 40);
                    return;
                }
            } catch (_) {}
            d.remove();
            this._editingRows[rid] = { origCustName: origCust, origRecId, origRecName, newRecId: origRecId, newRecName: origRecName, dirty: false };
            this.renderList();
            setTimeout(() => { const inp = document.querySelector(`.inbound-row-rec-input[data-row-id="${rid}"]`); if (inp) { inp.focus(); inp.select(); } }, 30);
        };
    },

    confirmSaveEditedRow: async function(receiptId, btnEl) {
        const rid = Number(receiptId), ed = this._editingRows && this._editingRows[rid];
        const r = (this.receipts || []).find(x => Number(x.id) === rid);
        if (!ed || !r) return;
        const fmtAmt = parseFloat(r.amount || 0).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
        const summaryLines = [];
        if (ed.newCustName && ed.newCustName !== ed.origCustName) summaryLines.push(`تم نقل (من حساب) من <strong>${escapeHtml(ed.origCustName)}</strong> إلى <strong>${escapeHtml(ed.newCustName)}</strong>`);
        if (ed.newRecName && ed.newRecName !== ed.origRecName) summaryLines.push(`تم نقل (إلى حساب) من <strong>${escapeHtml(ed.origRecName)}</strong> إلى <strong>${escapeHtml(ed.newRecName)}</strong>`);
        if (!summaryLines.length) { delete this._editingRows[rid]; this.renderList(); return; }
        if (btnEl) { btnEl.disabled = true; btnEl.innerHTML = 'جاري...'; }
        if (ed.newCustPayload) await this._execAssignCustomerPayload(ed.newCustPayload);
        if (ed.newRecName && ed.newRecName !== ed.origRecName) await this.changeTargetBank(rid, ed.newRecId, ed.newRecName);
        delete this._editingRows[rid];
        await this.refreshReceipts();
        const sid = 'inbound-edit-done-modal'; if (document.getElementById(sid)) document.getElementById(sid).remove();
        const sd = document.createElement('div'); sd.id = sid;
        sd.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.82);display:flex;align-items:center;justify-content:center;padding:16px;font-family:Cairo,Tajawal,sans-serif;direction:rtl;';
        sd.innerHTML = `<div style="width:min(470px,94vw);background:linear-gradient(155deg,#064e3b,#022c22);border:2px solid #34d399;border-radius:16px;padding:20px 22px;color:#fff;box-shadow:0 28px 70px rgba(0,0,0,0.95);text-align:center;"><h3 style="margin:0 0 10px;font-size:1.12rem;font-weight:900;color:#6ee7b7;">تم حفظ ونقل الحساب بنجاح</h3><div style="font-size:0.93rem;color:#ecfdf5;line-height:1.75;margin-bottom:16px;font-weight:800;background:rgba(16,185,129,0.18);padding:12px;border-radius:10px;border:1px solid rgba(110,231,183,0.45);">المبلغ: <strong style="color:#fde047;">${fmtAmt}</strong><br>${summaryLines.join('<br>')}</div><button type="button" onclick="document.getElementById('${sid}').remove()" style="height:36px;padding:0 28px;border-radius:9px;background:#10b981;border:1.4px solid #a7f3d0;color:#fff;font-family:inherit;font-weight:900;font-size:0.92rem;cursor:pointer;">موافق</button></div>`;
        document.body.appendChild(sd);
    },

    _highlightPreviewRow: function(receiptId) {
        this._previewingReceiptId = receiptId ? Number(receiptId) : 0;
        document.querySelectorAll('#inbound-receipts-list-container tr[data-row-id]').forEach(tr => {
            const isHit = Number(tr.getAttribute('data-row-id')) === this._previewingReceiptId && this._previewingReceiptId > 0;
            tr.style.background = isHit ? 'rgba(245,158,11,0.32)' : (tr.getAttribute('data-orig-bg') || '');
            tr.style.outline = isHit ? '2px solid #fbbf24' : 'none';
            tr.style.outlineOffset = isHit ? '-2px' : '';
            if (isHit) tr.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    },

    _loadSidePreviewState: function() {
        try { return JSON.parse(localStorage.getItem('magaies_inbound_side_preview_v2') || 'null') || {}; } catch (_) { return {}; }
    },
    _saveSidePreviewState: function(patch) {
        const cur = Object.assign(this._loadSidePreviewState(), patch || {});
        this._sidePreviewPos = cur;
        try { localStorage.setItem('magaies_inbound_side_preview_v2', JSON.stringify(cur)); } catch (_) {}
    },
    openSidePreviewById: function(receiptId) {
        const list = (this.receipts || []).filter(Boolean);
        const idx = list.findIndex(x => Number(x.id) === Number(receiptId));
        const r = idx >= 0 ? list[idx] : null;
        if (!r || !r.receipt_image) {
            if (typeof showToast === 'function') showToast('لا توجد صورة مرفقة لهذا الإشعار', 'warning');
            return;
        }
        this._highlightPreviewRow(r.id);
        const pid = 'inbound-side-preview-panel';
        if (document.getElementById(pid)) document.getElementById(pid).remove();
        const imgUrl = r.receipt_image;
        const cloudFallback = imgUrl.startsWith('http') ? imgUrl : ('https://elsajana.com/' + String(imgUrl).replace(/^\/+/, ''));
        const rawCust = String(r.customer_name || 'غير محدد').replace(/^[🏦🚚👥🗄️🏬💸👔👤]+\s*/, '').replace(/\s*[-•|]\s*تحويل.*$/i, '').trim() || 'غير محدد';
        const fmtAmt = parseFloat(r.amount || 0).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
        const prevId = idx > 0 ? list[idx - 1].id : null;
        const nextId = (idx >= 0 && idx < list.length - 1) ? list[idx + 1].id : null;
        const st = this._loadSidePreviewState();
        const initZoom = Number(st.zoom || this._sidePreviewZoom || 1);
        const initW = Math.max(220, Math.min(window.innerWidth - 16, Number(st.width || 360)));
        const initH = Math.max(220, Math.min(window.innerHeight - 16, Number(st.height || Math.min(680, window.innerHeight - 36))));
        const posCss = (st.left !== null && st.left !== undefined && isFinite(st.left))
            ? `left:${Math.max(4, Math.min(window.innerWidth - 160, Number(st.left)))}px; top:${Math.max(4, Math.min(window.innerHeight - 120, Number(st.top || 8)))}px;`
            : (st.dock === 'left' ? 'left:8px; top:8px;' : 'right:8px; top:8px;');
        const panel = document.createElement('div');
        panel.id = pid;
        panel.style.cssText = `position:fixed; ${posCss} width:${initW}px; height:${initH}px; min-width:220px; min-height:200px; max-width:98vw; max-height:98vh; z-index:2147483646; background:#0b1222; border:2px solid #38bdf8; border-radius:11px; padding:6px 7px; display:flex; flex-direction:column; gap:5px; box-shadow:0 12px 34px rgba(0,0,0,0.86); font-family:Cairo,Tajawal,sans-serif; direction:rtl; box-sizing:border-box; overflow:hidden;`;
        panel.innerHTML = `
            <div id="inbound-sp-drag-hdr" title="اسحب المربع لتحريكه في أي مكان" style="display:flex; flex-direction:column; gap:4px; border-bottom:1px solid rgba(56,189,248,0.26); padding-bottom:5px; flex-shrink:0; cursor:grab; user-select:none;">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:5px;">
                    <strong style="color:#f8fafc; font-size:0.80rem; font-weight:900; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; flex:1; min-width:0;">✋ #${idx + 1} ${escapeHtml(rawCust)}</strong>
                    <div style="display:flex; align-items:center; gap:3px; flex-shrink:0;">
                        <button type="button" onclick="InboundBankakManager.dockSidePreview('right')" title="يمين" style="height:22px; padding:0 5px; border-radius:5px; background:rgba(56,189,248,0.16); border:1px solid #38bdf8; color:#e0f2fe; font-weight:900; font-size:0.68rem; cursor:pointer;">يمين</button>
                        <button type="button" onclick="InboundBankakManager.dockSidePreview('left')" title="يسار" style="height:22px; padding:0 5px; border-radius:5px; background:rgba(56,189,248,0.16); border:1px solid #38bdf8; color:#e0f2fe; font-weight:900; font-size:0.68rem; cursor:pointer;">يسار</button>
                        <button type="button" id="inbound-sp-save-btn" title="حفظ الموقع والمقاس والتكبير نهائياً" style="height:22px; padding:0 6px; border-radius:5px; background:linear-gradient(135deg,#059669,#10b981); border:1px solid #6ee7b7; color:#ffffff; font-weight:900; font-size:0.68rem; cursor:pointer;">💾 حفظ</button>
                        <button type="button" onclick="document.getElementById('${pid}').remove();InboundBankakManager._highlightPreviewRow(0)" style="width:22px; height:22px; border-radius:5px; background:rgba(239,68,68,0.28); border:1.1px solid #ef4444; color:#fecaca; font-weight:900; font-size:0.75rem; cursor:pointer; padding:0;">✕</button>
                    </div>
                </div>
                <div style="display:flex; align-items:center; justify-content:space-between; gap:4px; flex-wrap:nowrap;">
                    <span style="color:#fde047; font-size:0.72rem; font-weight:900; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${fmtAmt} | ${escapeHtml(r.transfer_no || '---')}</span>
                    <div style="display:flex; align-items:center; gap:3px; flex-shrink:0;">
                        <button type="button" onclick="InboundBankakManager.zoomSidePreview(-0.18)" title="تصغير" style="width:22px; height:22px; padding:0; border-radius:5px; background:rgba(148,163,184,0.2); border:1px solid #94a3b8; color:#fff; font-weight:900; font-size:0.82rem; cursor:pointer;">−</button>
                        <button type="button" id="inbound-sp-zoom-lbl" onclick="InboundBankakManager.zoomSidePreview(0)" title="حجم تلقائي" style="height:22px; padding:0 5px; border-radius:5px; background:rgba(15,23,42,0.9); border:1px solid #475569; color:#7dd3fc; font-weight:900; font-size:0.68rem; cursor:pointer;">${Math.round(initZoom * 100)}%</button>
                        <button type="button" onclick="InboundBankakManager.zoomSidePreview(0.18)" title="تكبير" style="width:22px; height:22px; padding:0; border-radius:5px; background:rgba(16,185,129,0.24); border:1px solid #34d399; color:#d1fae5; font-weight:900; font-size:0.82rem; cursor:pointer;">+</button>
                        <button type="button" ${prevId ? `onclick="InboundBankakManager.openSidePreviewById(${prevId})"` : 'disabled'} title="السابق" style="height:22px; padding:0 6px; border-radius:5px; background:rgba(56,189,248,0.18); border:1px solid #38bdf8; color:#e0f2fe; font-weight:900; font-size:0.68rem; cursor:${prevId ? 'pointer' : 'not-allowed'}; opacity:${prevId ? '1' : '0.4'};">◀</button>
                        <button type="button" ${nextId ? `onclick="InboundBankakManager.openSidePreviewById(${nextId})"` : 'disabled'} title="التالي" style="height:22px; padding:0 6px; border-radius:5px; background:rgba(56,189,248,0.18); border:1px solid #38bdf8; color:#e0f2fe; font-weight:900; font-size:0.68rem; cursor:${nextId ? 'pointer' : 'not-allowed'}; opacity:${nextId ? '1' : '0.4'};">▶</button>
                    </div>
                </div>
            </div>
            <div id="inbound-sp-img-wrap" style="flex:1; min-height:0; overflow:auto; background:#020617; border-radius:8px; padding:4px; display:flex; justify-content:center; align-items:flex-start; scrollbar-width:thin;">
                <img id="inbound-sp-img" src="${escapeHtml(imgUrl)}" onerror="if(this.src!=='${escapeHtml(cloudFallback)}'){this.src='${escapeHtml(cloudFallback)}';}" alt="Receipt" style="display:block; width:${Math.round(initZoom * 100)}%; height:auto; max-width:none; border-radius:6px; object-fit:contain;">
            </div>
            <div data-rs="e" style="position:absolute;top:10px;bottom:10px;right:0;width:7px;cursor:ew-resize;z-index:5;"></div>
            <div data-rs="w" style="position:absolute;top:10px;bottom:10px;left:0;width:7px;cursor:ew-resize;z-index:5;"></div>
            <div data-rs="s" style="position:absolute;left:10px;right:10px;bottom:0;height:7px;cursor:ns-resize;z-index:5;"></div>
            <div data-rs="se" title="اسحب لتغيير العرض والطول بحرية" style="position:absolute;right:0;bottom:0;width:16px;height:16px;cursor:nwse-resize;z-index:6;background:linear-gradient(135deg,transparent 50%,#38bdf8 50%);border-radius:0 0 9px 0;opacity:0.75;"></div>
            <div data-rs="sw" title="اسحب لتغيير العرض والطول بحرية" style="position:absolute;left:0;bottom:0;width:16px;height:16px;cursor:nesw-resize;z-index:6;background:linear-gradient(225deg,transparent 50%,#38bdf8 50%);border-radius:0 0 0 9px;opacity:0.75;"></div>
        `;
        document.body.appendChild(panel);
        const imgEl = panel.querySelector('#inbound-sp-img');
        if (imgEl) {
            imgEl.addEventListener('wheel', (ev) => { ev.preventDefault(); this.zoomSidePreview(ev.deltaY < 0 ? 0.14 : -0.14); }, { passive: false });
        }
        const saveBox = (notify = false) => {
            const rc = panel.getBoundingClientRect();
            this._saveSidePreviewState({ width: Math.round(rc.width), height: Math.round(rc.height), left: Math.round(rc.left), top: Math.round(rc.top), dock: 'free', zoom: this._sidePreviewZoom || initZoom });
            if (notify && typeof showToast === 'function') showToast('✅ تم حفظ موقع ومقاس وتكبير شاشة المعاينة نهائياً', 'success');
        };
        const spSaveBtn = panel.querySelector('#inbound-sp-save-btn');
        if (spSaveBtn) spSaveBtn.onclick = () => saveBox(true);
        const hdr = panel.querySelector('#inbound-sp-drag-hdr');
        if (hdr) {
            hdr.addEventListener('mousedown', (ev) => {
                if (ev.button !== 0 || ev.target.closest('button')) return;
                ev.preventDefault();
                hdr.style.cursor = 'grabbing';
                const rect = panel.getBoundingClientRect();
                panel.style.right = 'auto'; panel.style.left = rect.left + 'px'; panel.style.top = rect.top + 'px';
                const dx = ev.clientX - rect.left, dy = ev.clientY - rect.top;
                const onMove = (e) => {
                    panel.style.left = Math.max(4, Math.min(window.innerWidth - 120, e.clientX - dx)) + 'px';
                    panel.style.top = Math.max(4, Math.min(window.innerHeight - 60, e.clientY - dy)) + 'px';
                };
                const onUp = () => { hdr.style.cursor = 'grab'; window.removeEventListener('mousemove', onMove); window.removeEventListener('mouseup', onUp); saveBox(); };
                window.addEventListener('mousemove', onMove);
                window.addEventListener('mouseup', onUp);
            });
        }
        panel.querySelectorAll('[data-rs]').forEach(handle => {
            handle.addEventListener('mousedown', (ev) => {
                ev.preventDefault(); ev.stopPropagation();
                const dir = handle.getAttribute('data-rs');
                const r0 = panel.getBoundingClientRect();
                panel.style.right = 'auto'; panel.style.left = r0.left + 'px'; panel.style.top = r0.top + 'px';
                const sx = ev.clientX, sy = ev.clientY;
                const onMove = (e) => {
                    const dx = e.clientX - sx, dy = e.clientY - sy;
                    if (dir.includes('e')) panel.style.width = Math.max(220, Math.min(window.innerWidth - r0.left - 6, r0.width + dx)) + 'px';
                    if (dir.includes('w')) {
                        const nw = Math.max(220, Math.min(r0.right - 6, r0.width - dx));
                        panel.style.width = nw + 'px';
                        panel.style.left = (r0.right - nw) + 'px';
                    }
                    if (dir.includes('s')) panel.style.height = Math.max(200, Math.min(window.innerHeight - r0.top - 6, r0.height + dy)) + 'px';
                };
                const onUp = () => { window.removeEventListener('mousemove', onMove); window.removeEventListener('mouseup', onUp); saveBox(); };
                window.addEventListener('mousemove', onMove);
                window.addEventListener('mouseup', onUp);
            });
        });
    },

    dockSidePreview: function(side) {
        const panel = document.getElementById('inbound-side-preview-panel');
        if (!panel) return;
        panel.style.top = '8px';
        if (side === 'left') { panel.style.right = 'auto'; panel.style.left = '8px'; }
        else { panel.style.left = 'auto'; panel.style.right = '8px'; }
        const rc = panel.getBoundingClientRect();
        this._saveSidePreviewState({ dock: side === 'left' ? 'left' : 'right', left: null, top: 8, width: Math.round(rc.width), height: Math.round(rc.height) });
    },

    _applySidePreviewZoom: function(z) {
        const imgEl = document.getElementById('inbound-sp-img');
        const lbl = document.getElementById('inbound-sp-zoom-lbl');
        if (!imgEl) return;
        const clamped = Math.max(0.5, Math.min(4.0, Number(z) || 1));
        this._sidePreviewZoom = clamped;
        imgEl.style.width = Math.round(clamped * 100) + '%';
        if (lbl) lbl.textContent = Math.round(clamped * 100) + '%';
        this._saveSidePreviewState({ zoom: clamped });
    },

    zoomSidePreview: function(delta) {
        const cur = Number(this._sidePreviewZoom || 1);
        this._applySidePreviewZoom(delta === 0 ? 1 : (cur + delta));
    },

    rescanReceiptById: async function(receiptId, btnEl) {
        const origHtml = btnEl ? btnEl.innerHTML : '🔄';
        if (btnEl) { btnEl.disabled = true; btnEl.innerHTML = '⏳'; }
        try {
            const tId = this.getActiveTenantId();
            const res = await fetch(`api/inbound_receipts.php?action=scan_receipt&id=${receiptId}&force_rescan=1&tenant_id=${encodeURIComponent(tId)}`, { method: 'POST' });
            const data = await res.json();
            if (data && data.success) {
                const newAmt = parseFloat(data.data?.amount || 0).toLocaleString('en-US');
                const newRef = data.data?.transfer_no || '---';
                if (typeof showToast === 'function') showToast(`✅ تم تحديث قراءة الإشعار: المبلغ ${newAmt} | رقم العملية ${newRef}`, 'success');
                await this.refreshReceipts(true);
            } else {
                if (typeof showToast === 'function') showToast(`⚠️ تعذر إعادة القراءة: ${data?.error || 'خطأ غير معروف'}`, 'warning');
            }
        } catch (e) {
            if (typeof showToast === 'function') showToast('❌ خطأ أثناء إعادة قراءة الإشعار', 'error');
        } finally {
            if (btnEl) { btnEl.disabled = false; btnEl.innerHTML = origHtml; }
        }
    },

    previewReceiptById: function(receiptId) {
        const r = (this.receipts || []).find(x => Number(x.id) === Number(receiptId));
        if (!r || !r.receipt_image) {
            if (typeof showToast === 'function') showToast('لا توجد صورة مرفقة لهذا الإشعار', 'warning');
            return;
        }
        const rawCustName = String(r.customer_name || 'غير محدد').replace(/^[🏦🚚👥🗄️🏬💸👔👤]+\s*/, '').replace(/\s*[-•|]\s*تحويل.*$/i, '').trim() || 'غير محدد';
        const fmtAmt = parseFloat(r.amount || 0).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
        this.previewReceiptImage(r.receipt_image, `إشعار #${r.id} — ${rawCustName} (${fmtAmt})`);
    },

    previewReceiptImage: function(imgUrl, title) {
        if (!imgUrl) return;
        const modalId = 'inbound-receipt-img-preview-modal';
        if (document.getElementById(modalId)) document.getElementById(modalId).remove();
        const cloudFallback = imgUrl.startsWith('http') ? imgUrl : ('https://elsajana.com/' + String(imgUrl).replace(/^\/+/, ''));
        const div = document.createElement('div');
        div.id = modalId;
        div.style.cssText = 'position:fixed; inset:0; background:rgba(2,6,23,0.90); z-index:2147483647; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:14px; font-family:Cairo,Tajawal,sans-serif; direction:rtl;';
        div.onclick = (e) => { if (e.target === div) div.remove(); };
        div.innerHTML = `
            <div style="background:#0f172a; border:2px solid #38bdf8; border-radius:16px; padding:14px 18px; width:min(968px, 96vw); max-height:94vh; display:flex; flex-direction:column; gap:10px; box-shadow:0 28px 70px rgba(0,0,0,0.95);">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; border-bottom:1px solid rgba(255,255,255,0.14); padding-bottom:8px;">
                    <strong style="color:#f8fafc; font-size:1.05rem; font-weight:900;">${escapeHtml(title || 'صورة الإشعار البنكي')}</strong>
                    <button type="button" onclick="document.getElementById('${modalId}').remove()" style="background:rgba(239,68,68,0.24); border:1.4px solid #ef4444; color:#fecaca; border-radius:8px; width:34px; height:34px; cursor:pointer; font-weight:900; font-size:1rem;">✕</button>
                </div>
                <div style="flex:1; min-height:0; overflow:hidden; display:flex; justify-content:center; align-items:center; background:#020617; border-radius:12px; padding:8px;">
                    <img src="${escapeHtml(imgUrl)}" onerror="if(this.src!=='${escapeHtml(cloudFallback)}'){this.src='${escapeHtml(cloudFallback)}';}" alt="Receipt" style="max-width:91%; max-height:84vh; width:auto; height:84vh; border-radius:10px; object-fit:contain; display:block; transform:scaleX(1.10); transform-origin:center;">
                </div>
            </div>
        `;
        document.body.appendChild(div);
    },

    changeTargetBank: async function(receiptId, bankId, bankName = '') {
        if (!bankId) return;
        const hit = this.getAllReceivingAccounts().find(x => x.val === bankId);
        const resolvedName = bankName || (hit ? hit.name : '');
        const rLocal = this.receipts.find(x => Number(x.id) === Number(receiptId));
        if (rLocal) { rLocal.bank_code = bankId; rLocal.bank_name = resolvedName; }
        this.syncHeaderBankFromRows();
        const tId = this.getActiveTenantId();
        const isCurrentlyPending = !rLocal || !rLocal.voucher_no || (rLocal.status !== 'verified' && rLocal.status !== 'reconciled');
        try {
            const res = await fetch('api/inbound_receipts.php?action=change_target_bank&tenant_id=' + encodeURIComponent(tId), {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'change_target_bank', tenant_id: tId, id: receiptId, bank_id: bankId, bank_name: resolvedName, keep_pending: isCurrentlyPending })
            });
            const data = await res.json();
            if (data && data.success) {
                if (rLocal) {
                    const prevVNo = rLocal.voucher_no || '';
                    rLocal.bank_code = data.bank_id || bankId;
                    rLocal.bank_name = data.bank_name || resolvedName;
                    if (isCurrentlyPending) {
                        rLocal.status = 'pending';
                        rLocal.issue_reason = 'manual_edit_pending';
                        rLocal.voucher_no = null;
                    } else if (data.posting && data.posting.voucher_no) {
                        rLocal.voucher_no = data.posting.voucher_no;
                        if (prevVNo && prevVNo !== rLocal.voucher_no) {
                            try {
                                const getTK = window.getTenantKey || ((k) => k);
                                ['erp_single_receipts_v1', getTK('erp_single_receipts_v1'), 'erp_receipts_v1', getTK('erp_receipts_v1')].forEach(k => {
                                    const arr = JSON.parse(localStorage.getItem(k) || '[]');
                                    if (Array.isArray(arr)) localStorage.setItem(k, JSON.stringify(arr.filter(v => v && String(v.id) !== String(prevVNo) && String(v.voucherNo) !== String(prevVNo) && String(v.receiptNo) !== String(prevVNo))));
                                });
                            } catch (_) {}
                        }
                    }
                    if (rLocal.voucher_no) this.syncPostedReceiptToLocalErp(rLocal, data.posting || null);
                }
                this.updateStats(this.stats || {});
                this.syncHeaderBankFromRows();
                if (typeof showToast === 'function') showToast(`تم حفظ الحساب المستلم (${data.bank_name || resolvedName}) في قائمة الانتظار بنجاح`, 'success');
            }
        } catch (e) {}
    },

    onAwaitingTabClick: function(btnEl) {
        this.filterTab('awaiting_approval', btnEl);
        const pending = this.getPending3ColCandidates();
        if (pending.length > 0) this.openPendingIn3ColReview();
    },

    getPending3ColCandidates: function() {
        const liveDupMap = this._buildLiveDuplicateMap();
        return (this.receipts || []).filter(r =>
            r && r.status !== 'duplicate_rejected' && r.issue_reason !== 'duplicate' && !liveDupMap[Number(r.id)] &&
            !((r.status === 'verified' || r.status === 'reconciled') && !!r.voucher_no)
        );
    },

    _launchRowsIn3ColReview: function(rows, custMeta = {}) {
        if (!Array.isArray(rows) || !rows.length) return;
        const launch = () => {
            window.FinancialOCR.openInboundPendingBatch(rows.slice(0, 100), {
                tenantId: this.getActiveTenantId(),
                customerId: custMeta.customerId || '',
                customerName: custMeta.customerName || custMeta.displayName || '',
                uniformBankId: document.getElementById('drawer-target-bank-select')?.value || '',
                uniformBankName: (document.getElementById('drawer-target-acc-filter')?.value || '').replace(/^[🏦🚚👥🗄️🏬💸👔🔍]\s*/, '').trim()
            });
        };
        if (window.FinancialOCR && typeof window.FinancialOCR.openInboundPendingBatch === 'function') { launch(); return; }
        const existing = document.querySelector('script[src*="js/financial-ocr.js"]');
        const sc = existing || Object.assign(document.createElement('script'), { src: 'js/financial-ocr.js?v=' + Date.now() });
        sc.addEventListener('load', () => { if (window.FinancialOCR && typeof window.FinancialOCR.openInboundPendingBatch === 'function') launch(); }, { once: true });
        if (!existing) document.head.appendChild(sc);
    },

    openPendingIn3ColReview: function() {
        let pending = this.getPending3ColCandidates();
        if (this.activeCustomerKey && this.activeCustomerKey !== 'all') {
            pending = pending.filter(r => this._getCustomerGroupKey(r).key === this.activeCustomerKey);
        }
        if (!pending.length) {
            if (typeof showToast === 'function') showToast('✅ لا توجد إشعارات في الانتظار حالياً للمراجعة.', 'info');
            return;
        }
        const byCust = new Map();
        pending.forEach(r => {
            const cg = this._getCustomerGroupKey(r);
            if (!byCust.has(cg.key)) byCust.set(cg.key, { ...cg, rows: [], sum: 0, banks: new Set() });
            const g = byCust.get(cg.key);
            g.rows.push(r); g.sum += (parseFloat(r.amount || 0) || 0);
            const inp = r.id ? document.querySelector(`.inbound-row-rec-input[data-row-id="${r.id}"]`) : null;
            const bn = (inp && inp.dataset.accName) || r.bank_name || (document.getElementById('drawer-target-acc-filter')?.value || '').replace(/^[🏦🚚👥🗄️🏬💸👔🔍]\s*/, '').trim() || 'بنك الخرطوم';
            if (bn) g.banks.add(bn);
        });
        this.openCustomerBulkPickerModal(Array.from(byCust.values()), '3col');
    },

    _getCustomerGroupKey: function(r) {
        const getTK = window.getTenantKey || ((k) => k);
        let custs = [], sups = [];
        try { custs = JSON.parse(localStorage.getItem(getTK('erp_customers_v1')) || '[]') || []; } catch (_) {}
        try { sups = JSON.parse(localStorage.getItem(getTK('erp_suppliers_v1')) || '[]') || []; } catch (_) {}
        let cId = String(r?.customer_id || '').trim();
        let cName = String(r?.customer_name || '').replace(/^[🏦🚚👥🗄️🏬💸👔👤]+\s*/, '').replace(/\s*[-•|]\s*تحويل.*$/i, '').trim();
        const ph = String(r?.customer_phone || '').replace(/\D/g, '').slice(-9);
        const isSuppHint = /^supp-/i.test(cId);
        let hit = null;
        let hitIsSupp = isSuppHint;
        if (isSuppHint) {
            const rawSid = cId.replace(/^supp-/i, '');
            hit = sups.find(s => s && !s.deleted && (String(s.id) === cId || String(s.id).replace(/^supp-/i, '') === rawSid));
            if (hit) { cId = String(hit.id).startsWith('supp-') ? String(hit.id) : ('supp-' + String(hit.id)); cName = String(hit.name || cName).trim(); }
        } else {
            hit = cId ? custs.find(c => c && !c.deleted && (String(c.id) === cId || String(c.id).replace(/^cust-/i, '') === cId.replace(/^cust-/i, ''))) : null;
            if (!hit && ph.length >= 9) hit = custs.find(c => c && !c.deleted && [c.phone, c.mobile, c.whatsapp, c.phone2].some(p => String(p || '').replace(/\D/g, '').slice(-9) === ph));
            if (!hit && cName) hit = custs.find(c => c && !c.deleted && String(c.name || '').trim() === cName);
            if (hit) { cId = String(hit.id); cName = String(hit.name || cName).trim(); }
            else {
                const sHit = (ph.length >= 9 ? sups.find(s => s && !s.deleted && [s.phone, s.mobile, s.whatsapp, s.phone2].some(p => String(p || '').replace(/\D/g, '').slice(-9) === ph)) : null)
                    || (cName ? sups.find(s => s && !s.deleted && String(s.name || '').trim() === cName) : null);
                if (sHit) {
                    hitIsSupp = true;
                    cId = String(sHit.id).startsWith('supp-') ? String(sHit.id) : ('supp-' + String(sHit.id));
                    cName = String(sHit.name || cName).trim();
                }
            }
        }
        const disp = cName || (ph ? ('عميل واتساب ' + ph) : 'عميل غير محدد');
        const key = cId
            ? ((hitIsSupp ? 'sup:' : 'id:') + cId.replace(/^(cust|supp)-/i, '').toLowerCase())
            : ('nm:' + disp.toLowerCase());
        return { key, customerId: cId, customerName: cName, displayName: disp, isSupplier: hitIsSupp };
    },

    setCustomerFilter: function(key, labelTxt = '') {
        this.activeCustomerKey = key || 'all';
        const inp = document.getElementById('drawer-customer-search-input');
        const clr = document.getElementById('drawer-customer-clear-btn');
        if (inp) inp.value = (this.activeCustomerKey === 'all') ? '' : (labelTxt || inp.value || '');
        if (clr) clr.style.display = (this.activeCustomerKey === 'all') ? 'none' : 'inline-flex';
        const dd = document.getElementById('inbound-customer-dropdown-menu');
        if (dd) dd.style.display = 'none';
        this.renderList();
    },

    renderCustomerFilterBar: function(baseList) {
        const map = new Map();
        (baseList || []).forEach(r => {
            const g = this._getCustomerGroupKey(r);
            if (!map.has(g.key)) map.set(g.key, { ...g, phone: String(r.customer_phone || ''), count: 0, sum: 0 });
            const o = map.get(g.key); o.count++; o.sum += (parseFloat(r.amount || 0) || 0);
        });
        this._cachedCustomerStats = Array.from(map.values()).sort((a, b) => b.count - a.count || b.sum - a.sum);
        if (this.activeCustomerKey !== 'all' && !map.has(this.activeCustomerKey)) this.activeCustomerKey = 'all';
        const inp = document.getElementById('drawer-customer-search-input');
        const clr = document.getElementById('drawer-customer-clear-btn');
        if (inp && document.activeElement !== inp) {
            const cur = map.get(this.activeCustomerKey);
            inp.value = cur ? `👤 ${cur.displayName} (${cur.count})` : '';
            inp.placeholder = `كل العملاء (${this._cachedCustomerStats.length} عميل — ابحث بالاسم أو الهاتف)...`;
        }
        if (clr) clr.style.display = (this.activeCustomerKey === 'all') ? 'none' : 'inline-flex';
    },

    toggleCustomerSearchDropdown: function() {
        const inp = document.getElementById('drawer-customer-search-input');
        const dd = document.getElementById('inbound-customer-dropdown-menu');
        if (dd && dd.style.display === 'block') { dd.style.display = 'none'; return; }
        if (inp) this.openCustomerSearchDropdown(inp, true);
    },

    openCustomerSearchDropdown: function(inpEl, showAll = false) {
        if (!inpEl) return;
        let dd = document.getElementById('inbound-customer-dropdown-menu');
        if (!dd) {
            dd = document.createElement('div');
            dd.id = 'inbound-customer-dropdown-menu';
            dd.style.cssText = 'position:fixed;z-index:2147483646;background:#0b1222;border:1.8px solid #38bdf8;border-radius:10px;box-shadow:0 18px 45px rgba(0,0,0,0.88);max-height:320px;overflow-y:auto;direction:rtl;font-family:Cairo,Tajawal,sans-serif;display:none;scrollbar-width:thin;';
            document.body.appendChild(dd);
            document.addEventListener('mousedown', (ev) => { if (dd.style.display === 'block' && !dd.contains(ev.target) && ev.target !== inpEl) dd.style.display = 'none'; });
        }
        const rect = inpEl.getBoundingClientRect();
        dd.style.top = (rect.bottom + 4) + 'px';
        dd.style.left = Math.max(8, rect.left) + 'px';
        dd.style.width = Math.max(300, rect.width) + 'px';
        if ((!this._cachedCustomerStats || !this._cachedCustomerStats.length) && Array.isArray(this.receipts) && this.receipts.length) {
            this.renderCustomerFilterBar(this.receipts.filter(Boolean));
        }
        const q = showAll ? '' : String(inpEl.value || '').replace(/^👤\s*/, '').replace(/\(\d+\)\s*$/, '').trim().toLowerCase();
        const stats = this._cachedCustomerStats || [];
        const matches = q ? stats.filter(c => c.displayName.toLowerCase().includes(q) || String(c.customerId || '').toLowerCase().includes(q) || String(c.phone || '').includes(q)) : stats;
        const totAll = stats.reduce((s, x) => s + x.count, 0);
        let html = `<div onmousedown="InboundBankakManager.setCustomerFilter('all','')" style="padding:8px 12px;border-bottom:1px solid rgba(148,163,184,0.18);cursor:pointer;display:flex;justify-content:space-between;align-items:center;background:${this.activeCustomerKey === 'all' ? 'rgba(2,132,199,0.28)' : 'transparent'};color:#7dd3fc;font-weight:900;font-size:0.84rem;"><span>👥 عرض كل العملاء</span><span style="color:#fde047;font-size:0.78rem;">${totAll} إشعار</span></div>`;
        html += matches.slice(0, 120).map(c => {
            const lbl = `👤 ${c.displayName} (${c.count})`.replace(/'/g, "\\'");
            const act = this.activeCustomerKey === c.key;
            return `<div onmousedown="InboundBankakManager.setCustomerFilter('${c.key.replace(/'/g, "\\'")}','${lbl}')" style="padding:7px 12px;border-bottom:1px solid rgba(148,163,184,0.12);cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:8px;background:${act ? 'rgba(16,185,129,0.24)' : 'transparent'};" onmouseover="this.style.background='rgba(56,189,248,0.18)'" onmouseout="this.style.background='${act ? 'rgba(16,185,129,0.24)' : 'transparent'}'"><span style="color:#f8fafc;font-weight:800;font-size:0.84rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">👤 ${c.displayName}</span><span style="display:inline-flex;align-items:center;gap:6px;flex-shrink:0;"><strong style="padding:1px 7px;border-radius:999px;background:rgba(16,185,129,0.22);color:#6ee7b7;font-size:0.75rem;">${c.count}</strong><strong style="color:#fde047;font-size:0.78rem;direction:ltr;">${Math.round(c.sum).toLocaleString('en-US')}</strong></span></div>`;
        }).join('') || `<div style="padding:14px;text-align:center;color:#94a3b8;font-size:0.83rem;font-weight:800;">لا يوجد عميل مطابق للبحث</div>`;
        dd.innerHTML = html;
        dd.style.display = 'block';
    },

    routeReceiptsToFinancialMovement: function(rawRows) {
        const list = (Array.isArray(rawRows) ? rawRows : []).filter(r => r && parseFloat(r.amount || 0) > 0 && r.status !== 'rejected' && r.issue_reason !== 'failed_bank_transaction');
        if (!list.length) {
            if (typeof showToast === 'function') showToast('⚠️ لا توجد إشعارات سليمة مكتملة المبلغ لنقلها إلى الحركة المالية.', 'warning');
            return;
        }
        const uniformBankId = document.getElementById('drawer-target-bank-select')?.value || '';
        const uniformBankName = (document.getElementById('drawer-target-acc-filter')?.value || '').replace(/^[🏦🚚👥🗄️🏬💸👔🔍]\s*/, '').trim();
        const groupsMap = new Map();
        list.forEach(r => {
            const inp = r.id ? document.querySelector(`.inbound-row-rec-input[data-row-id="${r.id}"]`) : null;
            const bId = (inp && inp.dataset.accVal) || (r.bank_code && r.bank_code !== '170' ? r.bank_code : '') || uniformBankId || '';
            const bName = (inp && inp.dataset.accName) || r.bank_name || uniformBankName || 'بنك الخرطوم';
            const cg = this._getCustomerGroupKey(r);
            const rowDir = (String(r.direction || '').toLowerCase() === 'outbound' || /^P-/i.test(String(r.voucher_no || ''))) ? 'outbound' : 'inbound';
            const grpKey = cg.key + '|' + rowDir;
            let fullDt = String(r.receipt_date || r.transfer_date || '').trim();
            if (!fullDt && r.notes) { const dm = String(r.notes).match(/\b(20\d{2}[-/]\d{2}[-/]\d{2}(?:\s+\d{1,2}:\d{2}(?::\d{2})?)?)\b/); if (dm) fullDt = dm[1].replace(/\//g, '-'); }
            if (fullDt && !/\d{1,2}:\d{2}/.test(fullDt) && r.created_at) { const tm = String(r.created_at).match(/\b(\d{2}:\d{2}(?::\d{2})?)\b/); if (tm) fullDt += ' ' + tm[1]; }
            if (!fullDt && r.created_at) fullDt = String(r.created_at).trim();
            if (!groupsMap.has(grpKey)) groupsMap.set(grpKey, { key: grpKey, customerId: cg.customerId, customerName: cg.customerName, displayName: cg.displayName, direction: rowDir, bankId: bId, bankName: bName, items: [] });
            groupsMap.get(grpKey).items.push({
                id: Number(r.id || 0), amount: parseFloat(r.amount || 0) || 0, transfer_no: String(r.transfer_no || '').trim(),
                direction: rowDir, bank_name: bName, bank_id: bId, from_bank: String(r.sender_bank || '').trim(),
                customer_id: cg.customerId, customer_name: cg.customerName, receipt_date: fullDt,
                notes: String(r.notes || '').trim(), receipt_image: String(r.receipt_image || '').trim()
            });
        });
        const queue = Array.from(groupsMap.values());
        sessionStorage.setItem('magaies_scp_inbound_queue_v1', JSON.stringify({ step: 0, total: queue.length, groups: queue, ts: Date.now() }));
        if (typeof this.closeDrawer === 'function') this.closeDrawer();
        if (/single-cash-payment\.php/i.test(window.location.pathname || '') && typeof window.hydrateInboundQueueInSingleVoucher === 'function') {
            window.hydrateInboundQueueInSingleVoucher();
            return;
        }
        const firstType = (queue[0] && queue[0].direction === 'outbound') ? 'payment' : 'receipt';
        window.location.href = `single-cash-payment.php?type=${firstType}&from_inbound=1`;
    },

    routeOrPickCustomerForMovement: function(rawRows, isSingleDirect = false) {
        const list = (Array.isArray(rawRows) ? rawRows : []).filter(r => r && parseFloat(r.amount || 0) > 0);
        if (!list.length) {
            if (typeof showToast === 'function') showToast('⚠️ لا توجد إشعارات مكتملة المبلغ لنقلها إلى الحركة المالية.', 'warning');
            return;
        }
        if (isSingleDirect || list.length === 1) { this.routeReceiptsToFinancialMovement(list); return; }
        const byCust = new Map();
        list.forEach(r => {
            const cg = this._getCustomerGroupKey(r);
            if (!byCust.has(cg.key)) byCust.set(cg.key, { ...cg, rows: [], sum: 0, banks: new Set() });
            const g = byCust.get(cg.key);
            g.rows.push(r); g.sum += (parseFloat(r.amount || 0) || 0);
            const inp = r.id ? document.querySelector(`.inbound-row-rec-input[data-row-id="${r.id}"]`) : null;
            const bn = (inp && inp.dataset.accName) || r.bank_name || (document.getElementById('drawer-target-acc-filter')?.value || '').replace(/^[🏦🚚👥🗄️🏬💸👔🔍]\s*/, '').trim() || 'بنك الخرطوم';
            if (bn) g.banks.add(bn);
        });
        if (byCust.size === 1) { this.routeReceiptsToFinancialMovement(list); return; }
        this.openCustomerBulkPickerModal(Array.from(byCust.values()));
    },

    openCustomerBulkPickerModal: function(custGroups, mode = 'movement') {
        this._pendingCustomerBulkMode = mode === '3col' ? '3col' : 'movement';
        this._pendingCustomerBulkGroups = (custGroups || []).slice().sort((a, b) => b.rows.length - a.rows.length || b.sum - a.sum);
        let m = document.getElementById('inbound-customer-bulk-picker-modal');
        if (!m) {
            m = document.createElement('div');
            m.id = 'inbound-customer-bulk-picker-modal';
            m.style.cssText = 'position:fixed;inset:0;z-index:2147483645;background:rgba(2,6,23,0.86);backdrop-filter:blur(8px);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
            m.onclick = (e) => { if (e.target === m) m.style.display = 'none'; };
            document.body.appendChild(m);
        }
        const is3Col = this._pendingCustomerBulkMode === '3col';
        const brdClr = is3Col ? '#a78bfa' : '#34d399';
        const ttlTxt = is3Col ? '🔍 اختيار العميل للترحيل الجماعي إلى الفحص الثلاثي' : '👥 اختر العميل للترحيل الجماعي إلى الحركة المالية';
        const ttlClr = is3Col ? '#ddd6fe' : '#6ee7b7';
        const totRecs = this._pendingCustomerBulkGroups.reduce((s, g) => s + g.rows.length, 0);
        m.innerHTML = `<div style="width:100%;max-width:720px;max-height:86vh;background:linear-gradient(155deg,#0b1222,#0f172a 60%,#060b16);border:2px solid ${brdClr};border-radius:16px;box-shadow:0 25px 60px rgba(0,0,0,0.92);padding:16px 18px;color:#fff;display:flex;flex-direction:column;gap:10px;"><div style="display:flex;align-items:center;justify-content:space-between;border-bottom:1.5px solid rgba(148,163,184,0.22);padding-bottom:8px;"><div><h3 style="margin:0;font-size:1.08rem;font-weight:900;color:${ttlClr};">${ttlTxt}</h3><div style="font-size:0.78rem;color:#cbd5e1;font-weight:800;margin-top:2px;">إجمالي (${totRecs}) إشعار لـ (${this._pendingCustomerBulkGroups.length}) عميل — ابحث بالاسم أو الكود أو الهاتف أو اختر العميل مباشرة:</div></div><button type="button" onclick="document.getElementById('inbound-customer-bulk-picker-modal').style.display='none'" style="width:30px;height:30px;border-radius:8px;background:rgba(239,68,68,0.22);border:1px solid #ef4444;color:#fecaca;font-size:1rem;font-weight:900;cursor:pointer;">✕</button></div><input type="text" id="inbound-bulk-cust-filter-inp" autocomplete="off" oninput="InboundBankakManager.filterBulkCustomerPickerRows(this.value)" onkeydown="if(event.key==='Enter'){const b=document.querySelector('#inbound-bulk-cust-tbody tr[data-idx]');if(b)InboundBankakManager.pickCustomerForBulkMovement(Number(b.dataset.idx));}" placeholder="🔍 ابحث فوراً باسم العميل أو رقم الحساب أو الهاتف (اضغط Enter لاختيار أول عميل)..." style="width:100%;height:38px;box-sizing:border-box;background:#060b16;color:#ffffff;border:1.6px solid #38bdf8;border-radius:9px;padding:0 12px;font-family:inherit;font-size:0.88rem;font-weight:900;outline:none;"><div style="overflow-y:auto;max-height:56vh;border:1px solid rgba(148,163,184,0.22);border-radius:10px;"><table style="width:100%;border-collapse:collapse;font-size:0.84rem;"><thead style="position:sticky;top:0;background:#1e293b;color:#93c5fd;font-weight:900;"><tr><th style="padding:8px 10px;text-align:right;">العميل (من حساب)</th><th style="padding:8px 8px;text-align:center;">الإشعارات</th><th style="padding:8px 8px;text-align:right;">إلى حساب</th><th style="padding:8px 10px;text-align:left;">الإجمالي (SDG)</th><th style="padding:8px 10px;text-align:center;">إجراء</th></tr></thead><tbody id="inbound-bulk-cust-tbody"></tbody></table></div></div>`;
        m.style.display = 'flex';
        this.filterBulkCustomerPickerRows('');
        setTimeout(() => document.getElementById('inbound-bulk-cust-filter-inp')?.focus(), 40);
    },

    filterBulkCustomerPickerRows: function(query) {
        const tb = document.getElementById('inbound-bulk-cust-tbody');
        if (!tb) return;
        const is3Col = this._pendingCustomerBulkMode === '3col';
        const btnBg = is3Col ? 'linear-gradient(135deg,#7c3aed,#4338ca)' : 'linear-gradient(135deg,#10b981,#047857)';
        const btnBrd = is3Col ? '#c4b5fd' : '#6ee7b7';
        const btnLbl = is3Col ? '🔍 للفحص الثلاثي ⬅' : '⚡ ترحيل ⬅';
        const q = String(query || '').trim().toLowerCase();
        const list = (this._pendingCustomerBulkGroups || []).map((g, i) => ({ g, i })).filter(({ g }) => !q || g.displayName.toLowerCase().includes(q) || String(g.customerId || '').toLowerCase().includes(q) || g.rows.some(r => String(r.customer_phone || '').includes(q)));
        tb.innerHTML = list.map(({ g, i }) => {
            const bTxt = Array.from(g.banks).join(' ، ') || 'بنك الخرطوم';
            return `<tr data-idx="${i}" onclick="InboundBankakManager.pickCustomerForBulkMovement(${i})" style="border-bottom:1px solid rgba(148,163,184,0.14);cursor:pointer;background:rgba(15,23,42,0.75);" onmouseover="this.style.background='rgba(124,58,237,0.18)'" onmouseout="this.style.background='rgba(15,23,42,0.75)'"><td style="padding:8px 10px;font-weight:900;color:#fff;">👤 ${g.displayName}</td><td style="padding:8px 8px;text-align:center;"><span style="padding:2px 8px;border-radius:999px;background:rgba(16,185,129,0.22);border:1px solid #34d399;color:#6ee7b7;font-weight:900;font-size:0.77rem;">${g.rows.length}</span></td><td style="padding:8px 8px;color:#cbd5e1;font-weight:800;font-size:0.80rem;">${bTxt}</td><td style="padding:8px 10px;text-align:left;direction:ltr;color:#fde047;font-weight:900;">${Math.round(g.sum).toLocaleString('en-US')}</td><td style="padding:6px 10px;text-align:center;"><button type="button" style="height:30px;padding:0 11px;border-radius:7px;background:${btnBg};border:1px solid ${btnBrd};color:#fff;font-family:inherit;font-size:0.78rem;font-weight:900;cursor:pointer;white-space:nowrap;">${btnLbl}</button></td></tr>`;
        }).join('') || `<tr><td colspan="5" style="padding:18px;text-align:center;color:#94a3b8;font-weight:800;">لا يوجد عميل مطابق للبحث</td></tr>`;
    },

    pickCustomerForBulkMovement: function(idx) {
        const g = (this._pendingCustomerBulkGroups || [])[idx];
        const m = document.getElementById('inbound-customer-bulk-picker-modal');
        if (m) m.style.display = 'none';
        if (!g || !Array.isArray(g.rows) || !g.rows.length) return;
        if (this._pendingCustomerBulkMode === '3col') this._launchRowsIn3ColReview(g.rows, g);
        else this.routeReceiptsToFinancialMovement(g.rows);
    },

    approveAllPendingReceipts: async function(btnEl) {
        const liveDupMap = this._buildLiveDuplicateMap();
        let candidates = this.receipts.filter(r => {
            if (!r) return false;
            if (r.status === 'duplicate_rejected' || r.issue_reason === 'duplicate' || !!liveDupMap[Number(r.id)]) return false;
            if ((r.status === 'verified' || r.status === 'reconciled') && !!r.voucher_no) return false;
            const amt = parseFloat(r.amount || 0);
            const refClean = String(r.transfer_no || '').replace(/[^A-Za-z0-9]+/g, '');
            const fraudScore = parseInt(r.forgery_score || r.tampering_score || 0) || 0;
            if (amt <= 0 || refClean.length < 7 || fraudScore >= 35 || r.issue_reason === 'cropped_missing_ref' || r.issue_reason === 'zero_amount' || r.issue_reason === 'suspicious_forgery') return false;
            return true;
        });
        if (this.activeCustomerKey && this.activeCustomerKey !== 'all') {
            candidates = candidates.filter(r => this._getCustomerGroupKey(r).key === this.activeCustomerKey);
        }
        if (candidates.length === 0) {
            if (typeof showToast === 'function') showToast('✅ جميع الإشعارات السليمة مرحّلة بالفعل!', 'info');
            return;
        }
        this.routeOrPickCustomerForMovement(candidates, false);
    },

    loadBatchIntoMultiVoucher: function() {
        let candidates = this.receipts.filter(r =>
            r.status !== 'duplicate_rejected' &&
            (parseFloat(r.amount || 0) > 0 || !!r.receipt_image) &&
            (this.activeFilter === 'all' ? (r.issue_reason === 'awaiting_posting_approval' || r.status === 'pending' || r.status === 'verified') : true)
        );
        const awaitingOnly = candidates.filter(r => r.issue_reason === 'awaiting_posting_approval' || r.status === 'pending');
        if (awaitingOnly.length > 0) {
            candidates = awaitingOnly;
        } else {
            candidates = candidates.slice(0, 100);
        }

        if (candidates.length === 0) {
            alert('لا توجد إشعارات صالحة لإدراجها في شاشة الحركة المالية المجمعة.');
            return;
        }

        const ids = candidates.map(r => Number(r.id));
        if (!document.getElementById('accounts-blocks-container')) {
            sessionStorage.setItem('erp_wa_batch_to_load', JSON.stringify(ids));
            window.location.href = 'multi-cash-payment.php?from_wa_batch=1';
            return;
        }

        this.closeDrawer();
        this._populateBatchIntoCurrentMultiVoucher(ids);
    },

    _populateBatchIntoCurrentMultiVoucher: function(receiptIds) {
        if (!Array.isArray(receiptIds) || receiptIds.length === 0) return;
        const list = receiptIds.map(id => this.receipts.find(r => Number(r.id) === Number(id))).filter(Boolean);
        if (list.length === 0) return;

        if (typeof window.setVoucherType === 'function') {
            window.setVoucherType('receipt');
        }
        if (typeof window.buildAccountsArray === 'function') {
            try { window.buildAccountsArray(); } catch (e) {}
        }

        // Set Main Receiving Bank
        const chosenBankId = document.getElementById('drawer-target-bank-select')?.value || this.selectedBankId || list[0].bank_code || '';
        const mainAccInput = document.getElementById('main-account');
        const mainAccSearch = document.getElementById('main-account-search');
        if (typeof ACCOUNTS !== 'undefined' && Array.isArray(ACCOUNTS)) {
            let bankAcc = ACCOUNTS.find(a => a.id && a.id.startsWith('bank-') && (
                (chosenBankId && a.id === ('bank-' + String(chosenBankId).replace(/^bank-/, ''))) ||
                (list[0].bank_name && a.name && list[0].bank_name.includes(a.name)) ||
                (a.name && a.name.includes('الخرطوم'))
            )) || ACCOUNTS.find(a => a.id && a.id.startsWith('bank-'));

            if (bankAcc) {
                if (mainAccInput) {
                    mainAccInput.value = bankAcc.id;
                    mainAccInput.setAttribute('data-id', bankAcc.id);
                }
                if (mainAccSearch) {
                    mainAccSearch.value = bankAcc.name;
                }
            }
        }

        const container = document.getElementById('accounts-blocks-container');
        if (!container) return;

        // Ensure we have enough account blocks for each receipt in the batch
        list.forEach((r, idx) => {
            let blocks = container.querySelectorAll('.account-block');
            if (idx >= blocks.length && typeof window.addAccountBlock === 'function') {
                window.addAccountBlock();
                blocks = container.querySelectorAll('.account-block');
            }
            const targetBlock = blocks[idx];
            if (!targetBlock) return;
            const blockId = targetBlock.getAttribute('data-block-id');

            const rawPartyStr = String(r.customer_id || '').trim();
            const isSuppParty = /^supp-/i.test(rawPartyStr);
            const rawCustId = rawPartyStr.replace(/^(cust|supp)-/i, '');
            let fullCustAccId = rawCustId ? ((isSuppParty ? 'supp-' : 'cust-') + rawCustId) : '';
            if (typeof ACCOUNTS !== 'undefined' && Array.isArray(ACCOUNTS)) {
                const matchedCustAcc = ACCOUNTS.find(a =>
                    (fullCustAccId && String(a.id) === fullCustAccId) ||
                    (r.customer_name && a.name && a.name.trim() === r.customer_name.trim())
                );
                if (matchedCustAcc) fullCustAccId = matchedCustAcc.id;
            }

            const accSearch = document.getElementById(`account-${blockId}-search`);
            const accHidden = document.getElementById(`account-${blockId}`);
            const accId = document.getElementById(`account-${blockId}-id`);
            if (accSearch) accSearch.value = r.customer_name || '';
            if (accHidden) accHidden.value = fullCustAccId || r.customer_name || '';
            if (accId) accId.value = fullCustAccId || r.customer_name || '';

            const btnCash = document.getElementById(`pm-cash-${blockId}`);
            const btnBank = document.getElementById(`pm-bank-${blockId}`);
            if (btnCash && btnCash.classList.contains('active') && typeof window.toggleBlockPayment === 'function') {
                window.toggleBlockPayment(blockId, 'cash');
            }
            if (btnBank && !btnBank.classList.contains('active') && typeof window.toggleBlockPayment === 'function') {
                window.toggleBlockPayment(blockId, 'bank');
            }

            const subFields = document.getElementById(`sub-fields-${blockId}`);
            const subBank = document.getElementById(`sub-bank-${blockId}`);
            if (subFields) subFields.style.display = 'block';
            if (subBank) subBank.style.display = 'block';

            let bankRow = targetBlock.querySelector('.bank-row');
            if (!bankRow && typeof window.addBankRow === 'function') {
                window.addBankRow(blockId);
                bankRow = targetBlock.querySelector('.bank-row');
            }
            const cleanAmt = parseFloat(r.amount || 0) || 0;
            const formattedAmtStr = (typeof fmtNum === 'function') ? fmtNum(cleanAmt) : cleanAmt.toLocaleString('en-US');

            if (bankRow) {
                const bAmt = bankRow.querySelector('.block-bank-amount');
                if (bAmt) {
                    bAmt.value = formattedAmtStr;
                    bAmt.dispatchEvent(new Event('input', { bubbles: true }));
                }
                const bTransfer = bankRow.querySelector('.block-transfer-no-input');
                if (bTransfer) {
                    bTransfer.value = r.transfer_no || '';
                    bTransfer.dispatchEvent(new Event('input', { bubbles: true }));
                }
                const bName = bankRow.querySelector('.block-bank-name-input');
                if (bName) {
                    bName.value = r.bank_name || 'بنك الخرطوم (بنكك)';
                }
                const bDesc = bankRow.querySelector('.block-bank-desc-input');
                if (bDesc) {
                    bDesc.value = `إشعار واتساب #${r.id} - ${r.customer_name || ''}`;
                }
            }

            const mainBlockAmt = document.getElementById(`amount-${blockId}`);
            if (mainBlockAmt) mainBlockAmt.value = formattedAmtStr;

            const stmtInput = document.getElementById(`statement-${blockId}`);
            if (stmtInput) stmtInput.value = `إشعار واتساب (${r.bank_name || 'بنكك'}) رقم العملية ${r.transfer_no || ''}`;

            if (typeof window.recalcBlockTotal === 'function') window.recalcBlockTotal(blockId);
            if (typeof window.updateBlockTafqeetAndTier === 'function') window.updateBlockTafqeetAndTier(blockId);
        });

        const vDescInput = document.getElementById('voucher-desc');
        if (vDescInput) {
            vDescInput.value = `دفعة إشعارات واتساب مجمعة (${list.length} إشعار)`;
        }
        if (typeof window.calcTotal === 'function') window.calcTotal();
        if (typeof showToast === 'function') {
            showToast(`📥 تم إدراج (${list.length}) إشعار واتساب داخل شاشة الحركة المالية المجمعة بنجاح!`, 'success', 6000);
        }
    },

    syncMasterDataFromServer: async function() {
        try {
            const tId = this.getActiveTenantId();
            let data = null;
            if (typeof window.__mgFetchMasterDataShared === 'function') {
                data = await window.__mgFetchMasterDataShared(false);
            } else {
                const c = window.__mgMasterDataCache || (window.__mgMasterDataCache = { ts: 0, json: null, promise: null });
                if (c.promise) {
                    data = await c.promise;
                } else if (c.ts && (Date.now() - c.ts) < 30000) {
                    data = c.json;
                } else {
                    const hdrs = {};
                    const tok = localStorage.getItem('authToken') || localStorage.getItem('erp_token') || localStorage.getItem('token') || '';
                    if (tok) hdrs['Authorization'] = 'Bearer ' + tok;
                    if (tId) hdrs['X-Tenant-Id'] = String(tId);
                    c.promise = fetch('api/get_master_data.php', { headers: hdrs, credentials: 'same-origin' })
                        .then(r => (r && r.ok) ? r.json() : null)
                        .then(j => { c.ts = Date.now(); c.json = j; return j; })
                        .catch(() => { c.ts = Date.now(); return null; })
                        .finally(() => { c.promise = null; });
                    data = await c.promise;
                }
            }
            const payload = (data && data.data) ? data.data : data;
            if (data && (data.status === 'success' || data.success) && payload) {
                const getTenantKey = window.getTenantKey || ((k) => k);
                if (Array.isArray(payload.customers)) {
                    localStorage.setItem(getTenantKey('erp_customers_v1'), JSON.stringify(payload.customers));
                    localStorage.setItem('erp_customers_v1', JSON.stringify(payload.customers));
                }
                if (Array.isArray(payload.suppliers)) {
                    localStorage.setItem(getTenantKey('erp_suppliers_v1'), JSON.stringify(payload.suppliers));
                    localStorage.setItem('erp_suppliers_v1', JSON.stringify(payload.suppliers));
                }
                if (typeof window.buildAccountsArray === 'function') {
                    try { window.buildAccountsArray(); } catch (e) {}
                }
                if (typeof window.buildAccountsList === 'function') {
                    try { window.buildAccountsList(); } catch (e) {}
                }
            }
        } catch (e) {
            console.warn('syncMasterDataFromServer warning:', e);
        }
    },

    normalizeDigitsAndArabic: function(str) {
        if (!str) return '';
        const ar = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        const fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        let q = String(str).trim();
        for (let i = 0; i < 10; i++) {
            q = q.replace(new RegExp(ar[i], 'g'), String(i)).replace(new RegExp(fa[i], 'g'), String(i));
        }
        return q.toLowerCase()
            .replace(/[أإآ]/g, 'ا')
            .replace(/ة/g, 'ه')
            .replace(/ى/g, 'ي')
            .replace(/^#/, '')
            .trim();
    },

    getAllActiveCustomersAndSuppliers: function() {
        const getTenantKey = window.getTenantKey || ((k) => k);
        let custs = [];
        try {
            custs = JSON.parse(localStorage.getItem(getTenantKey('erp_customers_v1')) || localStorage.getItem('erp_customers_v1') || '[]');
            if (!Array.isArray(custs)) custs = [];
        } catch(e) { custs = []; }
        let sups = [];
        try {
            sups = JSON.parse(localStorage.getItem(getTenantKey('erp_suppliers_v1')) || localStorage.getItem('erp_suppliers_v1') || '[]');
            if (!Array.isArray(sups)) sups = [];
        } catch(e) { sups = []; }
        const list = [];
        custs.filter(c => c && !c.deleted).forEach(c => list.push(Object.assign({}, c, { _entityType: 'customer' })));
        sups.filter(s => s && !s.deleted).forEach(s => list.push(Object.assign({}, s, { _entityType: 'supplier' })));
        return list;
    },

    searchCustomersByCodeOrName: function(rawQuery) {
        const qNorm = this.normalizeDigitsAndArabic(rawQuery);
        const all = this.getAllActiveCustomersAndSuppliers();
        if (!qNorm) return all.slice(0, 30);

        const qCleanCode = qNorm.replace(/^(كود|باسورد|رمز|الرمز|كلمه السر|كشف|رصيد)\s+/i, '').trim();
        const scored = [];

        for (const c of all) {
            const cPin = this.normalizeDigitsAndArabic(c.statementPin || '');
            const cNum = this.normalizeDigitsAndArabic(c.receiptCodeNum || '');
            const cWord = this.normalizeDigitsAndArabic(c.receiptCodeWord || '');
            const cName = this.normalizeDigitsAndArabic(c.name || '');
            const cPhone = String(c.whatsapp || c.phone || '').replace(/\D/g, '');
            const qDigits = qCleanCode.replace(/\D/g, '');

            let score = 0;
            if (cPin && (cPin === qCleanCode || cPin === qNorm)) score = 1000;
            else if (cNum && (cNum === qCleanCode || cNum === qNorm)) score = 950;
            else if (cWord && (cWord === qCleanCode || cWord === qNorm)) score = 920;
            else if (cName && cName === qNorm) score = 900;
            else if (cName && cName.startsWith(qNorm)) score = 800;
            else if (cPin && qCleanCode && cPin.startsWith(qCleanCode)) score = 750;
            else if (cNum && qCleanCode && cNum.startsWith(qCleanCode)) score = 700;
            else if (cName && qNorm.split(/\s+/).every(tok => cName.includes(tok))) score = 650;
            else if (qDigits.length >= 4 && cPhone.includes(qDigits)) score = 600;

            if (score > 0) {
                scored.push({ item: c, score });
            }
        }
        scored.sort((a, b) => b.score - a.score);
        return scored.map(x => x.item).slice(0, 25);
    },

    findCustomerByCodeOrName: function(rawQuery) {
        if (!rawQuery) return null;
        const matches = this.searchCustomersByCodeOrName(rawQuery);
        return matches.length > 0 ? matches[0] : null;
    },

    saveCustomerPhoneToBackend: async function(customerId, newPhone, customerName = '') {
        if (!newPhone) return;
        const cleanRaw = String(newPhone).trim();
        if (!cleanRaw) return;
        const getTenantKey = window.getTenantKey || ((k) => k);
        const cKey = getTenantKey('erp_customers_v1');
        let custs = [];
        try {
            custs = JSON.parse(localStorage.getItem(cKey) || '[]');
            if (!Array.isArray(custs)) custs = [];
        } catch(e) { custs = []; }

        const cleanId = String(customerId || '').replace(/^cust-/, '').trim();
        const normName = this.normalizeDigitsAndArabic(customerName);
        let idx = custs.findIndex(c => c && !c.deleted && (
            (cleanId && String(c.id) === cleanId) ||
            (normName && this.normalizeDigitsAndArabic(c.name) === normName)
        ));

        if (idx > -1) {
            custs[idx].whatsapp = cleanRaw;
            if (!custs[idx].phone) custs[idx].phone = cleanRaw;
            try {
                localStorage.setItem(cKey, JSON.stringify(custs));
                localStorage.setItem('erp_customers_v1', JSON.stringify(custs));
            } catch (e) {}

            try {
                const tId = this.getActiveTenantId();
                await fetch('api/save_master_data.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'save_customer',
                        tenant_id: tId,
                        data: custs[idx]
                    })
                });
            } catch (err) {
                console.warn('Auto-save customer WhatsApp phone warning:', err);
            }
        }
    },

    onManualCodeOrNameInput: function(val) {
        const hintEl = document.getElementById('manualCustCodeHint');
        if (!hintEl) return;
        const matched = this.findCustomerByCodeOrName(val);
        if (matched) {
            hintEl.style.display = 'block';
            const pinBadge = matched.statementPin ? ` | 🔐 الباسورد: ${escapeHtml(String(matched.statementPin))}` : '';
            hintEl.innerHTML = `✅ تم التعرف على الحساب: <strong>${escapeHtml(matched.name)}</strong> (كود #${matched.receiptCodeNum || '-'}${pinBadge})`;
            const phoneEl = document.getElementById('manualCustPhone');
            if (phoneEl && (matched.whatsapp || matched.phone)) {
                phoneEl.value = matched.whatsapp || matched.phone;
            }
        } else {
            hintEl.style.display = 'none';
            hintEl.innerHTML = '';
        }
    },

    lookupCustomerForAlertByCode: function(val) {
        const dropdown = document.getElementById('cust-alert-autocomplete');
        const q = String(val || '').trim();
        if (!q) {
            if (dropdown) dropdown.style.display = 'none';
            return;
        }
        const matches = this.searchCustomersByCodeOrName(q);
        if (dropdown) {
            if (matches.length > 0) {
                dropdown.innerHTML = matches.slice(0, 12).map(c => {
                    const pinText = c.statementPin ? `<span style="background:rgba(16,185,129,0.2); color:#34d399; padding:1px 6px; border-radius:4px; font-family:monospace; font-size:0.75rem;">🔐 ${escapeHtml(String(c.statementPin))}</span>` : '';
                    const codeText = c.receiptCodeNum ? `<span style="background:rgba(56,189,248,0.18); color:#38bdf8; padding:1px 6px; border-radius:4px; font-family:monospace; font-size:0.75rem;">#${escapeHtml(String(c.receiptCodeNum))}</span>` : '';
                    const phText = escapeHtml(c.whatsapp || c.phone || 'بدون رقم');
                    return `<div onclick="InboundBankakManager.selectAlertCustomer('${escapeHtml(String(c.id))}')" style="padding:8px 12px; cursor:pointer; border-bottom:1px solid rgba(255,255,255,0.06); display:flex; justify-content:space-between; align-items:center; gap:8px;" onmouseover="this.style.background='rgba(16,185,129,0.15)'" onmouseout="this.style.background='transparent'">
                        <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                            <strong style="color:#fff; font-size:0.86rem;">${escapeHtml(c.name || '')}</strong>
                            ${pinText}
                            ${codeText}
                        </div>
                        <span style="color:#94a3b8; font-size:0.75rem; font-family:monospace;" dir="ltr">${phText}</span>
                    </div>`;
                }).join('');
                dropdown.style.display = 'block';
            } else {
                dropdown.style.display = 'none';
            }
        }
        if (matches.length > 0) {
            this.applyAlertCustomerToFields(matches[0]);
        }
    },

    selectAlertCustomer: function(custId) {
        const all = this.getAllActiveCustomersAndSuppliers();
        const found = all.find(c => String(c.id) === String(custId));
        const dropdown = document.getElementById('cust-alert-autocomplete');
        if (dropdown) dropdown.style.display = 'none';
        if (found) {
            const input = document.getElementById('cust-alert-code-lookup');
            if (input) input.value = found.name;
            this.applyAlertCustomerToFields(found);
        }
    },

    applyAlertCustomerToFields: function(matched) {
        if (!matched) return;
        const targetPhone = matched.whatsapp || matched.phone || '';
        const nameEl = document.getElementById('cust-alert-name');
        const phoneInput = document.getElementById('cust-alert-phone');
        const phoneDisp = document.getElementById('cust-alert-phone-display');
        const custIdHidden = document.getElementById('cust-alert-customer-id');
        const pinLabel = matched.statementPin ? ` | باسورد: ${matched.statementPin}` : '';
        if (nameEl) nameEl.textContent = `${matched.name} (#${matched.receiptCodeNum || '-'}${pinLabel})`;
        if (phoneInput && targetPhone) phoneInput.value = targetPhone;
        if (phoneDisp) phoneDisp.textContent = targetPhone || 'يمكنك كتابته بالأسفل';
        if (custIdHidden) custIdHidden.value = matched.id || '';
        if (this.currentReceiptForAlert) {
            this.currentReceiptForAlert.customer_name = matched.name;
            this.currentReceiptForAlert.customer_id = matched.id;
            if (targetPhone) this.currentReceiptForAlert.customer_phone = targetPhone;
            const activeBtn = document.querySelector('.alert-type-btn.active');
            const activeType = activeBtn ? activeBtn.getAttribute('data-type') : 'reconciled';
            this.selectAlertTemplate(activeType, activeBtn);
        }
    },

    promptAssignByCode: function(receiptId) {
        const r = this.receipts.find(x => Number(x.id) === Number(receiptId));
        if (!r) return;
        this.syncMasterDataFromServer();

        const modal = document.getElementById('inbound-assign-customer-modal');
        if (!modal) return;

        document.getElementById('assign-cust-receipt-id').value = r.id;
        document.getElementById('assign-cust-selected-id').value = '';
        document.getElementById('assign-cust-selected-code').value = '';

        const subtitle = document.getElementById('assign-cust-receipt-subtitle');
        if (subtitle) {
            const amtTxt = r.amount ? `${parseFloat(r.amount).toLocaleString('en-US')} ${r.currency || 'SDG'}` : 'قيد الفحص';
            subtitle.textContent = `إشعار #${r.id} — رقم العملية: ${r.transfer_no || '---'} — المبلغ: ${amtTxt}`;
        }

        const searchInput = document.getElementById('assign-cust-search-input');
        if (searchInput) {
            searchInput.value = (r.customer_name && r.customer_name !== 'عميل واتساب' && r.customer_name !== 'عميل بنكك') ? r.customer_name : '';
        }

        const phoneInput = document.getElementById('assign-cust-phone-input');
        if (phoneInput) {
            phoneInput.value = r.customer_phone || '';
        }

        const matchedCard = document.getElementById('assign-cust-matched-card');
        if (matchedCard) matchedCard.style.display = 'none';

        modal.style.display = 'flex';
        this.onAssignCustomerSearch(searchInput ? searchInput.value : '');
        setTimeout(() => { if (searchInput) searchInput.focus(); }, 80);
    },

    closeAssignCustomerModal: function() {
        const modal = document.getElementById('inbound-assign-customer-modal');
        if (modal) modal.style.display = 'none';
    },

    onAssignCustomerSearch: function(val) {
        const dropdown = document.getElementById('assign-cust-autocomplete');
        if (!dropdown) return;
        const matches = this.searchCustomersByCodeOrName(val);
        if (matches.length === 0) {
            dropdown.innerHTML = `<div style="padding:10px 14px; color:#fca5a5; font-size:0.82rem; font-weight:700;">لا يوجد عميل مطابق في القائمة — يمكنك كتابة اسم العميل الجديد مباشرة وسيتم إنشاؤه وتوجيه الإشعار له فوراً.</div>`;
            dropdown.style.display = 'block';
            return;
        }
        dropdown.innerHTML = matches.map(c => {
            const pinBadge = c.statementPin ? `<span style="background:rgba(16,185,129,0.22); color:#34d399; border:1px solid rgba(16,185,129,0.4); padding:1px 7px; border-radius:5px; font-family:monospace; font-size:0.76rem; font-weight:900;">🔐 باسورد: ${escapeHtml(String(c.statementPin))}</span>` : '';
            const codeBadge = c.receiptCodeNum ? `<span style="background:rgba(56,189,248,0.18); color:#38bdf8; padding:1px 7px; border-radius:5px; font-family:monospace; font-size:0.75rem;">#${escapeHtml(String(c.receiptCodeNum))}</span>` : '';
            const ph = escapeHtml(c.whatsapp || c.phone || 'بدون رقم');
            return `<div onclick="InboundBankakManager.selectAssignCustomerItem('${escapeHtml(String(c.id))}')" style="padding:9px 12px; cursor:pointer; border-bottom:1px solid rgba(255,255,255,0.07); display:flex; justify-content:space-between; align-items:center; gap:8px;" onmouseover="this.style.background='rgba(56,189,248,0.15)'" onmouseout="this.style.background='transparent'">
                <div style="display:flex; align-items:center; gap:7px; flex-wrap:wrap;">
                    <span style="font-size:1rem;">👤</span>
                    <strong style="color:#fff; font-size:0.9rem;">${escapeHtml(c.name || '')}</strong>
                    ${pinBadge}
                    ${codeBadge}
                </div>
                <span style="color:#94a3b8; font-size:0.76rem; font-family:monospace;" dir="ltr">${ph}</span>
            </div>`;
        }).join('');
        dropdown.style.display = 'block';

        // If exact match on PIN or code or name, highlight in card immediately
        const qNorm = this.normalizeDigitsAndArabic(val);
        if (qNorm) {
            const top = matches[0];
            const topPin = this.normalizeDigitsAndArabic(top.statementPin || '');
            const topCode = this.normalizeDigitsAndArabic(top.receiptCodeNum || '');
            const topName = this.normalizeDigitsAndArabic(top.name || '');
            if (qNorm === topPin || qNorm === topCode || qNorm === topName) {
                this.applySelectedAssignCustomer(top, false);
            }
        }
    },

    selectAssignCustomerItem: function(custId) {
        const all = this.getAllActiveCustomersAndSuppliers();
        const found = all.find(c => String(c.id) === String(custId));
        if (!found) return;
        this.applySelectedAssignCustomer(found, true);
    },

    applySelectedAssignCustomer: function(cust, hideDropdown = true) {
        if (!cust) return;
        document.getElementById('assign-cust-selected-id').value = cust.id || '';
        document.getElementById('assign-cust-selected-code').value = cust.statementPin || cust.receiptCodeNum || cust.name || '';
        const searchInput = document.getElementById('assign-cust-search-input');
        if (searchInput && hideDropdown) {
            searchInput.value = cust.name || '';
        }
        const dropdown = document.getElementById('assign-cust-autocomplete');
        if (dropdown && hideDropdown) dropdown.style.display = 'none';

        const card = document.getElementById('assign-cust-matched-card');
        const nameEl = document.getElementById('assign-cust-matched-name');
        const metaEl = document.getElementById('assign-cust-matched-meta');
        if (card && nameEl && metaEl) {
            nameEl.textContent = `✅ ${cust.name}`;
            metaEl.textContent = `🔐 الباسورد: ${cust.statementPin || 'غير محدد'} | 🔢 الكود: #${cust.receiptCodeNum || '-'} | 📱 واتساب: ${cust.whatsapp || cust.phone || 'غير مسجل'}`;
            card.style.display = 'block';
        }
        const phoneInput = document.getElementById('assign-cust-phone-input');
        if (phoneInput && (cust.whatsapp || cust.phone)) {
            phoneInput.value = cust.whatsapp || cust.phone;
        }
    },

    confirmAssignCustomerModal: async function() {
        const receiptId = document.getElementById('assign-cust-receipt-id')?.value;
        const selectedId = document.getElementById('assign-cust-selected-id')?.value || '';
        const selectedCode = document.getElementById('assign-cust-selected-code')?.value || '';
        const rawSearch = document.getElementById('assign-cust-search-input')?.value?.trim() || '';
        const phoneVal = document.getElementById('assign-cust-phone-input')?.value?.trim() || '';
        const linkPhone = Boolean(document.getElementById('assign-cust-link-phone')?.checked);

        const codeOrName = selectedCode || rawSearch;
        if (!codeOrName && !selectedId) {
            if (typeof showToast === 'function') showToast('⚠️ يرجى اختيار العميل أو كتابة اسمه أو الباسورد أولاً', 'warning');
            else alert('يرجى اختيار العميل أو كتابة اسمه أو الباسورد أولاً');
            return;
        }

        const btn = document.getElementById('btn-confirm-assign-cust');
        const origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span>⏳ جاري التوجيه والتنزيل الفوري في كشف الحساب...</span>';
        }

        const tId = this.getActiveTenantId();
        const bankSel = document.getElementById('drawer-target-bank-select');
        const bankId = (bankSel && bankSel.value) ? bankSel.value : (this.selectedBankId || '');
        const payload = { action: 'assign_customer_by_code', tenant_id: tId, id: receiptId, customer_id: selectedId, customer_code: codeOrName, customer_phone: phoneVal, bank_id: bankId, link_sender_phone: linkPhone };
        const ridNum = Number(receiptId);
        if (this._editingRows && this._editingRows[ridNum]) {
            this._editingRows[ridNum].newCustName = rawSearch || codeOrName;
            this._editingRows[ridNum].newCustPhone = phoneVal;
            this._editingRows[ridNum].newCustPayload = payload;
            this._editingRows[ridNum].dirty = true;
            if (btn) { btn.disabled = false; btn.innerHTML = origHtml; }
            this.closeAssignCustomerModal();
            this.renderList();
            return;
        }
        await this._execAssignCustomerPayload(payload, btn, origHtml);
    },

    _execAssignCustomerPayload: async function(payload, btn = null, origHtml = '') {
        const tId = payload.tenant_id || this.getActiveTenantId(), receiptId = payload.id, phoneVal = payload.customer_phone || '';
        try {
            const res = await fetch('api/inbound_receipts.php?action=assign_customer_by_code&tenant_id=' + encodeURIComponent(tId), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data && data.success) {
                const getTenantKey = window.getTenantKey || ((k) => k);
                if (data.customer && data.customer.id) {
                    try {
                        const cKey = getTenantKey('erp_customers_v1');
                        let custs = JSON.parse(localStorage.getItem(cKey) || '[]');
                        if (!Array.isArray(custs)) custs = [];
                        const idx = custs.findIndex(c => c && String(c.id) === String(data.customer.id));
                        if (idx > -1) custs[idx] = data.customer;
                        else custs.push(data.customer);
                        localStorage.setItem(cKey, JSON.stringify(custs));
                        localStorage.setItem('erp_customers_v1', JSON.stringify(custs));
                    } catch(e) {}
                }
                const r = this.receipts.find(x => Number(x.id) === Number(receiptId)) || { id: receiptId };
                if (data.customer) {
                    r.customer_id = data.customer.id;
                    r.customer_name = data.customer.name;
                    if (phoneVal) r.customer_phone = phoneVal;
                }
                if (data.posting && data.posting.voucher_no) {
                    r.voucher_no = data.posting.voucher_no;
                    r.status = 'verified';
                    this.syncPostedReceiptToLocalErp(r, data.posting);
                }
                this.closeAssignCustomerModal();
                this.refreshReceipts();
                if (typeof window.applyLedgerFilters === 'function') {
                    try { window.buildAccountsList(); window.extractFilters(); window.applyLedgerFilters(); } catch (e) {}
                }
                if (typeof showToast === 'function') {
                    showToast(data.message || '✅ تم توجيه الإشعار وتنزيله في كشف حساب العميل بنجاح!', 'success', 6500);
                } else {
                    alert(data.message);
                }
            } else {
                if (typeof showToast === 'function') {
                    showToast('⚠️ ' + (data?.error || 'تعذر العثور على العميل بهذا الكود أو الاسم'), 'error', 6000);
                } else {
                    alert('⚠️ ' + (data?.error || 'تعذر العثور على العميل بهذا الكود أو الاسم'));
                }
            }
        } catch (err) {
            alert('خطأ في الاتصال: ' + err.message);
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    },

    // ═══ فحص التزوير والتلاعب الجنائي عند الطلب فقط (On-Demand Forgery Inspection) ═══
    checkForgeryOnDemand: async function(receiptId, btnElement) {
        const origHtml = btnElement ? btnElement.innerHTML : '';
        if (btnElement) {
            btnElement.disabled = true;
            btnElement.innerHTML = '<span>⏳</span> <span>جاري الفحص الجنائي...</span>';
        }
        try {
            const tId = this.getActiveTenantId();
            const res = await fetch(`api/inbound_receipts.php?action=check_forgery&id=${receiptId}&tenant_id=${encodeURIComponent(tId)}`);
            const data = await res.json();
            if (data.success && data.forgery_check) {
                const fc = data.forgery_check;
                const isSusp = fc.is_suspicious || Number(fc.tampering_score || 0) >= 50;
                const reasonsHtml = (Array.isArray(fc.tampering_reasons) && fc.tampering_reasons.length > 0)
                    ? fc.tampering_reasons.map(x => `<li style="margin-bottom:4px;">${escapeHtml(x)}</li>`).join('')
                    : '<li>لم يتم رصد أي آثار تعديل برمجي (Photoshop / Canva) في بيانات الصورة.</li><li>بنية الخطوط والأرقام متطابقة مع القالب القياسي للبنك.</li>';

                const modalId = 'forgery-report-modal';
                if (document.getElementById(modalId)) document.getElementById(modalId).remove();
                const div = document.createElement('div');
                div.id = modalId;
                div.style.cssText = 'position:fixed; inset:0; background:rgba(2,6,23,0.88); backdrop-filter:blur(8px); z-index:2147483647; display:flex; align-items:center; justify-content:center; padding:16px; font-family:Cairo,Tajawal,sans-serif; direction:rtl;';
                div.onclick = (ev) => { if (ev.target === div) div.remove(); };
                div.innerHTML = `
                    <div style="width:100%; max-width:480px; background:linear-gradient(145deg, #0f172a, #1e293b); border:2px solid ${isSusp ? '#ef4444' : '#10b981'}; border-radius:18px; padding:20px 22px; color:#fff; box-shadow:0 25px 60px rgba(0,0,0,0.9);">
                        <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid rgba(255,255,255,0.12); padding-bottom:10px; margin-bottom:12px;">
                            <div style="display:flex; align-items:center; gap:8px;">
                                <span style="font-size:1.6rem;">${isSusp ? '🚨' : '🛡️'}</span>
                                <div>
                                    <h3 style="margin:0; font-size:1.1rem; font-weight:900; color:${isSusp ? '#fca5a5' : '#34d399'};">تقرير فحص التزوير الجنائي (عند الطلب)</h3>
                                    <span style="font-size:0.75rem; color:#94a3b8;">إشعار رقم #${receiptId} — ${escapeHtml(data.data?.customer_name || '')}</span>
                                </div>
                            </div>
                            <button type="button" onclick="document.getElementById('${modalId}').remove()" style="background:none; border:none; color:#94a3b8; font-size:1.2rem; cursor:pointer;">✕</button>
                        </div>
                        <div style="background:rgba(0,0,0,0.35); border-radius:10px; padding:10px 14px; margin-bottom:12px; display:flex; justify-content:space-between; align-items:center;">
                            <span style="font-size:0.85rem; color:#cbd5e1; font-weight:700;">درجة الاشتباه بالتلاعب:</span>
                            <strong style="font-size:1.15rem; color:${isSusp ? '#ef4444' : '#10b981'}; font-family:Consolas,monospace;">${Number(fc.tampering_score || 0)}% (${isSusp ? 'اشتباه تزوير' : 'سليم وأصلي'})</strong>
                        </div>
                        <div style="font-size:0.85rem; color:#e2e8f0; line-height:1.6; margin-bottom:16px;">
                            <strong style="color:#38bdf8; display:block; margin-bottom:4px;">نتائج الفحص الجنائي للصورة:</strong>
                            <ul style="margin:0; padding-right:18px;">${reasonsHtml}</ul>
                        </div>
                        <div style="display:flex; justify-content:flex-end;">
                            <button type="button" onclick="document.getElementById('${modalId}').remove()" style="height:36px; padding:0 20px; border-radius:8px; background:${isSusp ? '#ef4444' : '#10b981'}; border:none; color:#fff; font-weight:900; cursor:pointer;">إغلاق التقرير</button>
                        </div>
                    </div>
                `;
                document.body.appendChild(div);
                this.refreshReceipts(true);
            } else {
                alert(data.error || 'تعذر إجراء فحص التزوير');
            }
        } catch (e) {
            alert('خطأ أثناء فحص التزوير: ' + e.message);
        } finally {
            if (btnElement) {
                btnElement.disabled = false;
                btnElement.innerHTML = origHtml || 'تزوير';
            }
        }
    },

    postToAccountsDirect: async function(receiptId, btnElement) {
        const rowObj = this.receipts.find(x => Number(x.id) === Number(receiptId));
        if (!rowObj) return;
        if (parseFloat(rowObj.amount || 0) <= 0) {
            const entered = prompt('أدخل مبلغ الإشعار لنقله إلى الحركة المالية:', '');
            if (!entered || parseFloat(entered.replace(/,/g, '')) <= 0) return;
            rowObj.amount = parseFloat(entered.replace(/,/g, ''));
        }
        this.routeReceiptsToFinancialMovement([rowObj]);
    },

    // ═══ فحص سريع بالذكاء الاصطناعي من داخل الصينية ═══
    triggerOCR: async function(receiptId, btnElement) {
        if (btnElement) {
            btnElement.disabled = true;
            btnElement.innerHTML = '<span>🔄</span> <span>جاري الفحص...</span>';
        }
        try {
            const tId = this.getActiveTenantId();
            const res = await fetch(`api/inbound_receipts.php?action=scan_receipt&id=${receiptId}&tenant_id=${encodeURIComponent(tId)}`);
            const data = await res.json();
            if (data.success && data.data) {
                if (data.data.posting && data.data.posting.voucher_no) {
                    this.syncPostedReceiptToLocalErp(data.data, data.data.posting);
                }
                if (typeof showToast === 'function') {
                    const vMsg = data.data.voucher_no ? ` وتم تنزيله في الحسابات بالسند (${data.data.voucher_no})` : '';
                    showToast(`✅ تم فحص الإشعار بالـ AI: المبلغ (${parseFloat(data.data.amount||0).toLocaleString()} SDG) برقم (${data.data.transfer_no})${vMsg}`, 'success');
                }
                this.refreshReceipts();
            } else {
                alert(data.error || 'فشل فحص الإشعار بالذكاء الاصطناعي');
                if (btnElement) {
                    btnElement.disabled = false;
                    btnElement.innerHTML = '<span>⚡</span> <span>فحص AI</span>';
                }
            }
        } catch(e) {
            alert('خطأ في الاتصال بالذكاء الاصطناعي: ' + e.message);
            if (btnElement) {
                btnElement.disabled = false;
                btnElement.innerHTML = '<span>⚡</span> <span>فحص AI</span>';
            }
        }
    },

    // ═══ الفحص الذكي والتنزيل في السند المتعدد والحسابات (Deep Link & Auto-Fill in Multi-Cash-Payment) ═══
    inspectInVoucher: async function(receiptId) {
        let r = this.receipts.find(x => x.id == receiptId);
        if (!r) return;

        const tId = this.getActiveTenantId();

        // 1. If amount is 0 or transfer_no is missing, scan it now via API
        if ((!r.amount || parseFloat(r.amount) <= 0 || !r.transfer_no) && r.receipt_image) {
            if (typeof showToast === 'function') {
                showToast('⏳ جاري فحص الإشعار بالذكاء الاصطناعي واستخراج المبلغ وتنزيله بالحسابات...', 'info');
            }
            try {
                const scanRes = await fetch(`api/inbound_receipts.php?action=scan_receipt&id=${r.id}&tenant_id=${encodeURIComponent(tId)}`);
                const scanData = await scanRes.json();
                if (scanData.success && scanData.data) {
                    r = Object.assign(r, scanData.data);
                    if (scanData.data.posting && scanData.data.posting.voucher_no) {
                        this.syncPostedReceiptToLocalErp(r, scanData.data.posting);
                    }
                    this.refreshReceipts(true);
                }
            } catch (e) {
                console.warn('Scan receipt failed:', e);
            }
        }

        // 2. If receipt is valid and not yet posted to accounts, post it now!
        let postDetails = null;
        if (r.status !== 'duplicate_rejected' && parseFloat(r.amount || 0) > 0 && !r.voucher_no) {
            try {
                const postRes = await fetch(`api/inbound_receipts.php?action=post_to_accounts&id=${r.id}&tenant_id=${encodeURIComponent(tId)}`);
                const postData = await postRes.json();
                if (postData && postData.success && postData.voucher_no) {
                    r.voucher_no = postData.voucher_no;
                    r.customer_id = postData.customer_id || r.customer_id;
                    r.customer_name = postData.customer_name || r.customer_name;
                    postDetails = postData;
                    this.syncPostedReceiptToLocalErp(r, postData);
                    this.refreshReceipts(true);
                }
            } catch (e) {
                console.warn('Auto post to accounts warning:', e);
            }
        } else if (r.voucher_no) {
            this.syncPostedReceiptToLocalErp(r);
        }

        // 3. Close drawer & remember active inbound receipt ID
        this.closeDrawer();
        window._activeInboundReceiptId = r.id;

        // 4. Set Voucher Type to Payment (سند صرف / خصم) for outbound or Receipt (سند قبض) for inbound
        const isOutboundRec = String(r.direction || '').toLowerCase() === 'outbound' || /^P-/i.test(String(r.voucher_no || ''));
        const targetVType = isOutboundRec ? 'payment' : 'receipt';
        if (typeof window.setVoucherType === 'function') {
            window.setVoucherType(targetVType);
        } else {
            const vTypeEl = document.getElementById('voucher-type');
            if (vTypeEl) vTypeEl.value = targetVType;
        }

        // 5. Support BOTH single-cash-payment.php (حركة مالية) AND multi-cash-payment.php (سند متعدد)
        let syncDate = String(r.receipt_date || r.transfer_date || '').split(' ')[0] || '';
        if (!syncDate && r.notes) { const dm = String(r.notes).match(/\b(20\d{2}[-/]\d{2}[-/]\d{2})\b/); if (dm) syncDate = dm[1].replace(/\//g, '-'); }
        if (!syncDate) syncDate = String(r.created_at || '').split(' ')[0] || '';

        const scpFromSearch = document.getElementById('from-account-search');
        const scpToSearch = document.getElementById('to-account-search');
        if (scpFromSearch && scpToSearch && !document.getElementById('accounts-blocks-container')) {
            setTimeout(() => {
                const rawPartyFull = String(r.customer_id || '').trim();
                const isSuppRec = /^supp-/i.test(rawPartyFull);
                const rawCustId = rawPartyFull.replace(/^(cust|supp)-/i, '');
                const partyAccId = rawCustId ? ((isSuppRec ? 'supp-' : 'cust-') + rawCustId) : '';
                const partyName = String(r.customer_name || '').trim();
                const allAccs = this.getAllReceivingAccounts();
                const recHit = allAccs.find(x => (r.bank_code && r.bank_code !== '170' && (x.val === r.bank_code || x.rawId === String(r.bank_code).replace(/^(bank|supp|cust|safe|wh|exp|emp)-/, ''))) || (r.bank_name && x.name === r.bank_name));
                const bankAccId = recHit ? recHit.val : (r.bank_code && r.bank_code !== '170' ? r.bank_code : '');
                const bankAccName = recHit ? recHit.name : (r.bank_name || 'بنك الخرطوم');
                const fHid = document.getElementById('from-account');
                const tHid = document.getElementById('to-account');
                if (isOutboundRec) {
                    if (fHid) fHid.value = bankAccId || bankAccName;
                    scpFromSearch.value = bankAccName;
                    scpFromSearch.dispatchEvent(new Event('change', { bubbles: true }));
                    if (tHid) tHid.value = partyAccId || partyName;
                    scpToSearch.value = partyName;
                    scpToSearch.dispatchEvent(new Event('change', { bubbles: true }));
                } else {
                    if (fHid) fHid.value = partyAccId || partyName;
                    scpFromSearch.value = partyName;
                    scpFromSearch.dispatchEvent(new Event('change', { bubbles: true }));
                    if (tHid) tHid.value = bankAccId || bankAccName;
                    scpToSearch.value = bankAccName;
                    scpToSearch.dispatchEvent(new Event('change', { bubbles: true }));
                }
                const vDateEl = document.getElementById('voucher-date');
                if (vDateEl && syncDate) vDateEl.value = syncDate;
                if (r.voucher_no) {
                    const vNumScp = document.getElementById('voucher-number') || document.getElementById('voucher-no');
                    if (vNumScp) { vNumScp.textContent = r.voucher_no; if ('value' in vNumScp) vNumScp.value = r.voucher_no; }
                }
                const cleanAmt = parseFloat(r.amount || 0) || 0;
                const fmtStr = cleanAmt > 0 ? Math.round(cleanAmt).toLocaleString('en-US') : '';
                const amtLoc = document.getElementById('amount-local');
                if (amtLoc && cleanAmt > 0) { amtLoc.value = fmtStr; amtLoc.dispatchEvent(new Event('input', { bubbles: true })); }
                const rateEl = document.getElementById('exchange-rate');
                const effRate = parseFloat(String(rateEl?.value || '').replace(/,/g, '')) || parseFloat(window.globalExchangeRate || 0) || parseFloat(r.exchangeRate || r.systemExchangeRate || 0) || 5999;
                const amtFor = document.getElementById('amount-foreign');
                if (amtFor && cleanAmt > 0 && effRate > 0) {
                    const usdVal = +(cleanAmt / effRate).toFixed(2);
                    amtFor.value = usdVal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    amtFor.dispatchEvent(new Event('input', { bubbles: true }));
                }
                if (typeof window.calcEquiv === 'function') { try { window.calcEquiv('local'); } catch (_) {} }
                if (typeof window.autoFitVoucherSerial === 'function') { try { window.autoFitVoucherSerial(); } catch (_) {} }
                const btnBank = document.getElementById('toggle-bank');
                if (btnBank && !btnBank.classList.contains('active')) btnBank.click();
                setTimeout(() => {
                    const trCont = document.getElementById('transfers-container');
                    if (trCont) {
                        if (!trCont.querySelector('.transfer-row') && typeof window.addTransferRow === 'function') window.addTransferRow('', '', 0);
                        const trRow = trCont.querySelector('.transfer-row');
                        if (trRow) {
                            const tAmt = trRow.querySelector('.transfer-amount'), tNote = trRow.querySelector('.transfer-note'), tNo = trRow.querySelector('.transfer-no'), tSt = trRow.querySelector('.transfer-statement');
                            if (tAmt && cleanAmt > 0) { tAmt.value = fmtStr; tAmt.dispatchEvent(new Event('input', { bubbles: true })); }
                            if (tNote) tNote.value = bankAccName;
                            if (tNo) tNo.value = r.transfer_no || '';
                            if (tSt) tSt.value = `${isOutboundRec ? 'إشعار صادر (خصم)' : 'إشعار وارد'} #${r.id} - ${partyName}`;
                        }
                    }
                    const vDesc = document.getElementById('voucher-desc') || document.getElementById('statement');
                    if (vDesc) vDesc.value = isOutboundRec
                        ? `صرف/تحويل صادر (${bankAccName}) رقم العملية: ${r.transfer_no || ''} - إلى: ${partyName}`
                        : `سداد إشعار (${bankAccName}) رقم العملية: ${r.transfer_no || ''} - ${partyName}`;
                    if (typeof window.recalcPaymentSummary === 'function') window.recalcPaymentSummary();
                }, 120);
            }, 80);
            return;
        }

        if (!document.getElementById('accounts-blocks-container') && !document.querySelector('.account-block')) {
            if (r.voucher_no) {
                const isMultiV = /^M/i.test(String(r.voucher_no));
                window.location.href = (isMultiV ? 'multi-cash-payment.php' : 'single-cash-payment.php') + '?type=' + targetVType + '&id=' + encodeURIComponent(r.voucher_no);
            }
            return;
        }
        // Dynamically resolve the real .account-block data-block-id on multi-cash-payment.php
        setTimeout(() => {
            const vDateMulti = document.getElementById('voucher-date');
            if (vDateMulti && syncDate) vDateMulti.value = syncDate;
            const container = document.getElementById('accounts-blocks-container');
            let targetBlock = container ? container.querySelector('.account-block') : document.querySelector('.account-block');
            if (!targetBlock && typeof window.addAccountBlock === 'function') {
                window.addAccountBlock();
                targetBlock = container ? container.querySelector('.account-block') : document.querySelector('.account-block');
            }
            if (!targetBlock) return;

            const blockId = targetBlock.getAttribute('data-block-id');

            // Set voucher number if already assigned in DB so saving updates the same voucher
            if (r.voucher_no) {
                const vNoEl = document.getElementById('voucher-no-display');
                if (vNoEl) vNoEl.value = r.voucher_no;
            }

            // Rebuild ACCOUNTS so newly matched/created customer & bank are available
            if (typeof window.buildAccountsArray === 'function') {
                try { window.buildAccountsArray(); } catch (e) {}
            }

            // 6. Populate Main Account (Receiving Bank)
            const mainAccInput = document.getElementById('main-account');
            const mainAccSearch = document.getElementById('main-account-search');
            if (typeof ACCOUNTS !== 'undefined' && Array.isArray(ACCOUNTS)) {
                let bankAcc = ACCOUNTS.find(a => a.id && a.id.startsWith('bank-') && (
                    (r.bank_name && a.name && r.bank_name.includes(a.name)) ||
                    (a.name && a.name.includes('الخرطوم'))
                ));
                if (!bankAcc) {
                    bankAcc = ACCOUNTS.find(a => a.id && a.id.startsWith('bank-'));
                }
                if (bankAcc) {
                    if (mainAccInput) {
                        mainAccInput.value = bankAcc.id;
                        mainAccInput.setAttribute('data-id', bankAcc.id);
                    }
                    if (mainAccSearch) {
                        mainAccSearch.value = bankAcc.name;
                    }
                }
            }

            // 7. Populate Customer Account in Block
            const rawCustId = String(r.customer_id || '').replace(/^cust-/, '');
            let fullCustAccId = rawCustId ? ('cust-' + rawCustId) : '';
            if (typeof ACCOUNTS !== 'undefined' && Array.isArray(ACCOUNTS)) {
                const matchedCustAcc = ACCOUNTS.find(a =>
                    (fullCustAccId && String(a.id) === fullCustAccId) ||
                    (r.customer_name && a.name && a.name.trim() === r.customer_name.trim())
                );
                if (matchedCustAcc) {
                    fullCustAccId = matchedCustAcc.id;
                }
            }

            const accSearch = document.getElementById(`account-${blockId}-search`);
            const accHidden = document.getElementById(`account-${blockId}`);
            const accId = document.getElementById(`account-${blockId}-id`);
            if (accSearch) {
                accSearch.value = r.customer_name || '';
            }
            if (accHidden) {
                accHidden.value = fullCustAccId || r.customer_name || '';
            }
            if (accId) {
                accId.value = fullCustAccId || r.customer_name || '';
            }

            // 8. Activate Bank Payment Method in targetBlock (and deactivate Cash if active)
            const btnCash = document.getElementById(`pm-cash-${blockId}`);
            const btnBank = document.getElementById(`pm-bank-${blockId}`);
            if (btnCash && btnCash.classList.contains('active') && typeof window.toggleBlockPayment === 'function') {
                window.toggleBlockPayment(blockId, 'cash');
            }
            if (btnBank && !btnBank.classList.contains('active')) {
                if (typeof window.toggleBlockPayment === 'function') {
                    window.toggleBlockPayment(blockId, 'bank');
                } else {
                    btnBank.click();
                }
            }

            // Ensure sub-fields and sub-bank containers are visible
            const subFields = document.getElementById(`sub-fields-${blockId}`);
            const subBank = document.getElementById(`sub-bank-${blockId}`);
            if (subFields) subFields.style.display = 'block';
            if (subBank) subBank.style.display = 'block';

            // 9. Fill Bank Transfer Row Details & Totals
            setTimeout(() => {
                let bankRow = targetBlock.querySelector('.bank-row');
                if (!bankRow && typeof window.addBankRow === 'function') {
                    window.addBankRow(blockId);
                    bankRow = targetBlock.querySelector('.bank-row');
                }

                const cleanAmt = parseFloat(r.amount || 0) || 0;
                const formattedAmtStr = (typeof fmtNum === 'function') ? fmtNum(cleanAmt) : cleanAmt.toLocaleString('en-US');

                if (bankRow) {
                    const bAmt = bankRow.querySelector('.block-bank-amount');
                    if (bAmt && cleanAmt > 0) {
                        bAmt.value = formattedAmtStr;
                        bAmt.dispatchEvent(new Event('input', { bubbles: true }));
                        bAmt.dispatchEvent(new Event('change', { bubbles: true }));
                    }

                    const bTransfer = bankRow.querySelector('.block-transfer-no-input');
                    if (bTransfer) {
                        bTransfer.value = r.transfer_no || '';
                        bTransfer.dispatchEvent(new Event('input', { bubbles: true }));
                        bTransfer.dispatchEvent(new Event('change', { bubbles: true }));
                    }

                    const bName = bankRow.querySelector('.block-bank-name-input');
                    if (bName) {
                        bName.value = r.bank_name || 'بنك الخرطوم (بنكك)';
                        bName.dispatchEvent(new Event('input', { bubbles: true }));
                    }

                    const bDesc = bankRow.querySelector('.block-bank-desc-input');
                    if (bDesc) {
                        bDesc.value = `إشعار وارد #${r.id} - ${r.customer_name || ''}`;
                    }
                }

                const mainBlockAmt = document.getElementById(`amount-${blockId}`);
                if (mainBlockAmt && cleanAmt > 0) {
                    mainBlockAmt.value = formattedAmtStr;
                }

                const stmtInput = document.getElementById(`statement-${blockId}`);
                if (stmtInput) {
                    stmtInput.value = `سداد إشعار ${r.bank_name || 'بنكك'} رقم العملية ${r.transfer_no || ''}`;
                }

                const vDescInput = document.getElementById('voucher-desc');
                if (vDescInput) {
                    vDescInput.value = `إشعار تحويل بنكي (${r.bank_name || 'بنكك'}) رقم العملية: ${r.transfer_no || ''} - العميل: ${r.customer_name || ''}`;
                }

                if (typeof window.recalcBlockTotal === 'function') {
                    window.recalcBlockTotal(blockId);
                }
                if (typeof window.updateBlockTafqeetAndTier === 'function') {
                    window.updateBlockTafqeetAndTier(blockId);
                }
                if (typeof window.calcTotal === 'function') {
                    window.calcTotal();
                }

                // If duplicate, show alert banner
                if (r.status === 'duplicate_rejected') {
                    if (typeof showCenterError === 'function') {
                        showCenterError(`⚠️ تنبيه رقابي صارم: إشعار التحويل برقم ( ${r.transfer_no} ) للعميل ( ${r.customer_name} ) تم صرفه مسبقاً!<br><br>استخدم زر (إشعار الزبون) لإبلاغه فورياً عبر واتساب.`, 'duplicate');
                    }
                } else if (typeof showToast === 'function') {
                    const vInfo = r.voucher_no ? ` وتم تنزيله في الحسابات بالسند (${r.voucher_no})` : '';
                    showToast(`✅ تم فحص إشعار (${r.customer_name}) بمبلغ (${cleanAmt.toLocaleString()} SDG) وتفريغه بالسند${vInfo}!`, 'success');
                }
            }, 200);
        }, 120);
    },

    inspectById: function(rId) {
        if (!rId) return;
        const tId = this.getActiveTenantId();
        fetch('api/inbound_receipts.php?action=list&tenant_id=' + encodeURIComponent(tId))
            .then(res => res.json())
            .then(res => {
                if (res.success && res.data) {
                    this.receipts = res.data;
                    this.inspectInVoucher(rId);
                }
            });
    },

    // ═══ نافذة إخطار الزبون عبر واتساب (Customer Feedback Loop) ═══
    openCustomerAlertModal: function(receiptId) {
        const r = this.receipts.find(x => x.id == receiptId);
        if (!r) return;
        this.syncMasterDataFromServer();
        this.currentReceiptForAlert = Object.assign({}, r);

        let phoneToUse = r.customer_phone || '';
        let matchedCust = null;
        if (r.customer_id || r.customer_name) {
            matchedCust = this.findCustomerByCodeOrName(r.customer_id || r.customer_name);
            if (matchedCust && !phoneToUse) {
                phoneToUse = matchedCust.whatsapp || matchedCust.phone || '';
            }
        }

        document.getElementById('cust-alert-receipt-id').value = r.id;
        const custIdEl = document.getElementById('cust-alert-customer-id');
        if (custIdEl) custIdEl.value = (matchedCust && matchedCust.id) ? matchedCust.id : (r.customer_id || '');
        const lookupEl = document.getElementById('cust-alert-code-lookup');
        if (lookupEl) lookupEl.value = '';
        const dropEl = document.getElementById('cust-alert-autocomplete');
        if (dropEl) dropEl.style.display = 'none';

        document.getElementById('cust-alert-phone').value = phoneToUse;
        document.getElementById('cust-alert-name').textContent = r.customer_name || (matchedCust ? matchedCust.name : 'عميل واتساب');
        document.getElementById('cust-alert-phone-display').textContent = phoneToUse || 'أدخل الرقم بالأسفل ليتم حفظه وإرساله';

        // Select initial template based on receipt status
        const initType = (r.status === 'duplicate_rejected') ? 'duplicate' : ((r.status === 'verified' || r.status === 'reconciled') ? 'reconciled' : 'unclear');
        const activeBtn = document.querySelector(`.alert-type-btn[data-type="${initType}"]`) || document.querySelector('.alert-type-btn');
        this.selectAlertTemplate(initType, activeBtn);

        const modal = document.getElementById('inbound-customer-alert-modal');
        if (modal) modal.style.display = 'flex';
    },

    closeCustomerAlertModal: function() {
        const modal = document.getElementById('inbound-customer-alert-modal');
        if (modal) modal.style.display = 'none';
        this.currentReceiptForAlert = null;
    },

    selectAlertTemplate: function(type, btn) {
        document.querySelectorAll('.alert-type-btn').forEach(b => {
            b.classList.remove('active');
            b.style.borderColor = 'rgba(255,255,255,0.15)';
            b.style.background = 'rgba(255,255,255,0.04)';
            b.style.color = '#94a3b8';
        });
        if (btn) {
            btn.classList.add('active');
            if (type === 'duplicate') {
                btn.style.borderColor = '#ef4444';
                btn.style.background = 'rgba(239,68,68,0.2)';
                btn.style.color = '#fca5a5';
            } else if (type === 'reconciled') {
                btn.style.borderColor = '#10b981';
                btn.style.background = 'rgba(16,185,129,0.2)';
                btn.style.color = '#a7f3d0';
            } else {
                btn.style.borderColor = '#f59e0b';
                btn.style.background = 'rgba(245,158,11,0.2)';
                btn.style.color = '#fde047';
            }
        }

        const r = this.currentReceiptForAlert || {};
        const custName = r.customer_name || 'عزيزنا العميل';
        const tNo = r.transfer_no || '---';
        const amt = r.amount ? parseFloat(r.amount).toLocaleString('en-US') : '0.00';
        const curr = r.currency || 'SDG';
        const vNoLine = r.voucher_no ? `\n• رقم سند القبض: *${r.voucher_no}*` : '';

        let msg = '';
        if (type === 'duplicate') {
            msg = `السلام عليكم ورحمة الله وبركاته،\nعزيزنا العميل: *${custName}*\n\nنود إحاطتكم بأن إشعار التحويل البنكي المرسل برقم العملية: *(${tNo})*\n⚠️ *مكرر وسبق تسجيله واعتماده في نظامنا المالي مسبقاً*.\n\nيرجى التكرم بمراجعة حسابك البنكي وإرسال إشعار التحويل الصحيح حتى نتمكن من قيد المبلغ في حسابكم.\n\nشاكرين ومقدرين حسن تعاونكم،\n*إدارة الحسابات والمالية* 🏢`;
        } else if (type === 'unclear') {
            msg = `السلام عليكم ورحمة الله وبركاته،\nعزيزنا العميل: *${custName}*\n\nبخصوص إشعار التحويل البنكي الأخير، تعذر على نظام الفحص المالي قراءة البيانات بدقة لعدم وضوح الصورة أو اقتصاص رقم العملية أو المبلغ.\n\nيرجى التكرم بإعادة إرسال لقطة شاشة واضحة وكاملة للإشعار ليتسنى لنا اعتمادها فوراً.\n\nشكراً لتعاملكم الراقي،\n*إدارة الحسابات والمالية* 🏢`;
        } else if (type === 'amount_mismatch') {
            msg = `السلام عليكم ورحمة الله وبركاته،\nعزيزنا العميل: *${custName}*\n\nنود إعلامكم بأن المبلغ الوارد في إشعار التحويل هو: *(${amt} ${curr})* برقم عملية *(${tNo})*، ويوجد تباين مع الرصيد المطلوب للمطابقة.\n\nيرجى مراجعة الإدارة المالية لتسوية الفاتورة.\n\nمع فائق الاحترام والتقدير،\n*إدارة الحسابات* 🏢`;
        } else if (type === 'reconciled') {
            msg = `السلام عليكم ورحمة الله وبركاته،\nعزيزنا العميل: *${custName}*\n\n✅ *تم بنجاح استلام وفحص وتنزيل تحويلكم البنكي في الحسابات*:\n• رقم العملية: *${tNo}*\n• المبلغ المقيد: *${amt} ${curr}*${vNoLine}\n• تم قيد المبلغ بحسابكم وإصدار سند القبض الرسمي.\n\nسعداء دائماً بخدمتكم،\n*إدارة الحسابات والمالية* 🏢✨`;
        }

        const txtArea = document.getElementById('cust-alert-message-text');
        if (txtArea) txtArea.value = msg;
    },

    dispatchWhatsAppAlert: async function() {
        const phone = document.getElementById('cust-alert-phone')?.value?.trim() || '';
        const msg = document.getElementById('cust-alert-message-text')?.value || '';
        const custId = document.getElementById('cust-alert-customer-id')?.value || (this.currentReceiptForAlert && this.currentReceiptForAlert.customer_id) || '';
        const custName = (this.currentReceiptForAlert && this.currentReceiptForAlert.customer_name) || '';

        if (!phone) {
            if (typeof showToast === 'function') showToast('⚠️ يرجى إدخال رقم هاتف الواتساب للعميل أولاً!', 'warning');
            else alert('رقم هاتف العميل غير مسجل! يرجى إدخال رقم الهاتف أولاً.');
            const phEl = document.getElementById('cust-alert-phone');
            if (phEl) phEl.focus();
            return;
        }

        // Persist the entered/updated WhatsApp phone to the customer's record in MySQL & localStorage (non-blocking)
        this.saveCustomerPhoneToBackend(custId, phone, custName);

        // Clean and format phone for WhatsApp (preserve @lid if present, otherwise Sudan 249)
        let cleanPhone = phone.trim();
        if (!cleanPhone.includes('@')) {
            cleanPhone = cleanPhone.replace(/\D/g, '');
            if (cleanPhone.startsWith('00')) cleanPhone = cleanPhone.substring(2);
            if (cleanPhone.startsWith('0') && cleanPhone.length === 10) {
                cleanPhone = '249' + cleanPhone.substring(1);
            } else if (cleanPhone.length === 9 && (cleanPhone.startsWith('9') || cleanPhone.startsWith('1'))) {
                cleanPhone = '249' + cleanPhone;
            }
        }

        const sendBtn = document.getElementById('btn-cust-alert-send-wa');
        const origBtnText = sendBtn ? sendBtn.innerHTML : '';
        if (sendBtn) {
            sendBtn.disabled = true;
            sendBtn.innerHTML = '<span>⏳ جاري حفظ الرقم والإرسال المباشر عبر الواتساب...</span>';
        }

        const userId = typeof getWAUserId === 'function' ? getWAUserId() : (window.getWAUserId ? window.getWAUserId() : (localStorage.getItem('erp_wa_user_id') || 'wa_tenant_12'));

        try {
            const formData = new FormData();
            formData.append('userId', userId);
            formData.append('phone', cleanPhone);
            formData.append('message', msg);

            const res = await fetch(`api_index.php?r=wa-tenant&endpoint=send&userId=${encodeURIComponent(userId)}`, {
                method: 'POST',
                body: formData
            });
            const data = await res.json();

            if (data && data.success) {
                this.closeCustomerAlertModal();
                if (typeof showToast === 'function') {
                    showToast(`⚡ تم حفظ الرقم وإرسال الإشعار مباشرة للعميل (${cleanPhone}) عبر واتساب بنجاح!`, 'success', 6500);
                }
            } else {
                throw new Error(data?.error || 'فشل إرسال الرسالة من خادم الواتساب');
            }
        } catch (err) {
            console.error('WA Direct Alert Error:', err);
            if (typeof showToast === 'function') {
                showToast(`⚠️ تعذر الإرسال المباشر (${err.message}) — جاري فتح واتساب ويب كبديل...`, 'warning', 5000);
            }
            const waUrl = `https://api.whatsapp.com/send?phone=${encodeURIComponent(cleanPhone.replace(/\D/g, ''))}&text=${encodeURIComponent(msg)}`;
            window.open(waUrl, '_blank');
            this.closeCustomerAlertModal();
        } finally {
            if (sendBtn) {
                sendBtn.disabled = false;
                sendBtn.innerHTML = origBtnText;
            }
        }
    },

    openGovernanceCommandCenter: function() {
        let tId = '';
        try {
            if (typeof this.getTenantId === 'function') tId = this.getTenantId();
        } catch (_) {}
        if (!tId) {
            try {
                tId = (window.SERVER_TENANT && window.SERVER_TENANT.id)
                    || (JSON.parse(localStorage.getItem('user') || '{}').tenant_id)
                    || localStorage.getItem('currentTenantId')
                    || localStorage.getItem('erp_tenant_id')
                    || '';
            } catch (_) {}
        }
        const qs = tId ? ('&tenant_id=' + encodeURIComponent(String(tId))) : '';
        const embedUrl = 'whatsapp-governance.php?embed=1' + qs;
        const fullUrl = 'whatsapp-governance.php' + (tId ? ('?tenant_id=' + encodeURIComponent(String(tId))) : '');

        let modal = document.getElementById('inbound-governance-center-modal');
        if (modal) modal.remove();
        modal = document.createElement('div');
        modal.id = 'inbound-governance-center-modal';
        modal.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.88);backdrop-filter:blur(8px);display:flex;align-items:center;justify-content:center;padding:12px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
        modal.innerHTML = `<div style="width:100%;max-width:1360px;height:94vh;background:#070d1a;border:1.5px solid rgba(56,189,248,0.45);border-radius:18px;box-shadow:0 30px 90px rgba(0,0,0,0.9),0 0 40px rgba(14,165,233,0.22);display:flex;flex-direction:column;overflow:hidden;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 16px;background:linear-gradient(90deg,#0f172a,#1e1b4b,#064e3b);border-bottom:1px solid rgba(56,189,248,0.25);">
                <div style="display:flex;align-items:center;gap:10px;">
                    <span style="font-size:1.25rem;">🛡️</span>
                    <strong style="color:#f8fafc;font-size:0.96rem;font-weight:900;">غرفة عمليات الحوكمة الذرية وصحة الواتساب</strong>
                </div>
                <div style="display:flex;align-items:center;gap:8px;">
                    <button type="button" id="inb-gov-open-full" style="padding:5px 12px;border-radius:8px;border:1px solid rgba(56,189,248,0.5);background:rgba(14,165,233,0.18);color:#bae6fd;font-family:inherit;font-size:0.78rem;font-weight:800;cursor:pointer;">↗ فتح في شاشة كاملة</button>
                    <button type="button" id="inb-gov-close-modal" style="width:32px;height:32px;border-radius:8px;border:1px solid rgba(248,113,113,0.45);background:rgba(244,63,94,0.18);color:#fecdd3;font-size:1rem;font-weight:900;cursor:pointer;">✕</button>
                </div>
            </div>
            <iframe src="${embedUrl}" title="غرفة عمليات الحوكمة وصحة الواتساب" style="flex:1;width:100%;border:none;background:#070d1a;"></iframe>
        </div>`;
        document.body.appendChild(modal);

        const closeModal = () => {
            if (modal && modal.parentNode) modal.remove();
            document.removeEventListener('keydown', onKey);
        };
        const onKey = (ev) => { if (ev.key === 'Escape') closeModal(); };
        document.addEventListener('keydown', onKey);
        modal.addEventListener('click', (ev) => { if (ev.target === modal) closeModal(); });
        const btnClose = document.getElementById('inb-gov-close-modal');
        if (btnClose) btnClose.addEventListener('click', closeModal);
        const btnFull = document.getElementById('inb-gov-open-full');
        if (btnFull) btnFull.addEventListener('click', () => window.open(fullUrl, '_blank'));
    },

    dismissReceipt: function(id) {
        const r = (this.receipts || []).find(x => Number(x.id) === Number(id)) || {};
        const cName = String(r.customer_name || 'غير محدد').trim();
        const amtTxt = Number(r.amount || 0).toLocaleString('en-US');
        const trNo = r.transfer_no || '---';
        let dlg = document.getElementById('inbound-luxury-dismiss-modal');
        if (dlg) dlg.remove();
        dlg = document.createElement('div');
        dlg.id = 'inbound-luxury-dismiss-modal';
        dlg.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.82);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
        dlg.innerHTML = `<div style="width:100%;max-width:460px;background:linear-gradient(160deg,#0f172a 0%,#1e1b4b 55%,#090d16 100%);border:2px solid #f43f5e;border-radius:18px;box-shadow:0 25px 60px rgba(0,0,0,0.92),0 0 30px rgba(244,63,94,0.28);padding:22px 24px;color:#fff;text-align:center;">
            <div style="width:54px;height:54px;margin:0 auto 12px;border-radius:50%;background:rgba(244,63,94,0.18);border:2px solid #fb7185;display:flex;align-items:center;justify-content:center;font-size:1.6rem;">🛡️</div>
            <h3 style="margin:0 0 8px;font-size:1.15rem;font-weight:900;color:#fecdd3;">رفض أو حذف الإشعار البنكي</h3>
            <p style="margin:0 0 12px;font-size:0.86rem;color:#cbd5e1;font-weight:700;line-height:1.55;">يمكنك <b>رفض الإشعار رسمياً وإخطار العميل برسالة رقيقة برصيده المحدّث</b>، أو حذفه وتجاهله فقط:</p>
            <div style="background:rgba(2,6,23,0.65);border:1px solid rgba(148,163,184,0.25);border-radius:11px;padding:10px 12px;margin-bottom:12px;display:flex;justify-content:space-between;align-items:center;font-size:0.86rem;font-weight:900;">
                <span style="color:#f8fafc;">${escapeHtml(cName)}</span>
                <span style="color:#fde047;direction:ltr;">${escapeHtml(amtTxt)} SDG</span>
                <span style="color:#7dd3fc;direction:ltr;">#${escapeHtml(trNo)}</span>
            </div>
            <input type="text" id="inb-reject-reason-inp" placeholder="سبب الرفض (مثال: التحويل لم يظهر في كشف البنك / إشعار غير مطابق)" style="width:100%;box-sizing:border-box;height:38px;margin-bottom:14px;padding:0 12px;border-radius:9px;border:1.5px solid rgba(251,146,60,0.55);background:rgba(2,6,23,0.75);color:#fff;font-family:inherit;font-size:0.83rem;font-weight:700;outline:none;">
            <div style="display:grid;grid-template-columns:1fr;gap:8px;margin-bottom:8px;">
                <button type="button" id="inb-reject-notify-confirm" style="height:40px;border-radius:10px;border:1.5px solid #fdba74;background:linear-gradient(135deg,#ea580c,#c2410c);color:#ffffff;font-family:inherit;font-size:0.90rem;font-weight:900;cursor:pointer;box-shadow:0 6px 18px rgba(234,88,12,0.42);">🚫 رفض رسمي + إخطار العميل عبر واتساب بالرصيد</button>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <button type="button" id="inb-dismiss-cancel" style="height:38px;border-radius:10px;border:1.5px solid rgba(148,163,184,0.4);background:rgba(30,41,59,0.8);color:#e2e8f0;font-family:inherit;font-size:0.88rem;font-weight:900;cursor:pointer;">تراجع وإلغاء</button>
                <button type="button" id="inb-dismiss-confirm" style="height:38px;border-radius:10px;border:1.5px solid #fda4af;background:linear-gradient(135deg,#e11d48,#be123c);color:#ffffff;font-family:inherit;font-size:0.88rem;font-weight:900;cursor:pointer;box-shadow:0 6px 18px rgba(225,29,72,0.38);">🗑️ حذف وتجاهل فقط</button>
            </div>
        </div>`;
        document.body.appendChild(dlg);
        const closeDlg = () => { if (dlg && dlg.parentNode) dlg.remove(); };
        dlg.onclick = (e) => { if (e.target === dlg) closeDlg(); };
        dlg.querySelector('#inb-dismiss-cancel').onclick = closeDlg;
        dlg.querySelector('#inb-reject-notify-confirm').onclick = () => {
            const btnR = dlg.querySelector('#inb-reject-notify-confirm');
            const reasonTxt = (dlg.querySelector('#inb-reject-reason-inp')?.value || '').trim() || 'لم يطابق شروط الاعتماد المالي';
            btnR.disabled = true; btnR.textContent = '⏳ جاري الرفض وإخطار العميل...';
            const tId = this.getActiveTenantId();
            fetch('api/inbound_receipts.php?action=reject_receipt&tenant_id=' + encodeURIComponent(tId), {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id, tenant_id: tId, reason: reasonTxt, notify_customer: true })
            })
            .then(res => res.json())
            .then(res => {
                closeDlg();
                if (res.success) {
                    this.pruneOrphanedInboundVouchers(null, '', id);
                    this._lastRenderedSig = '';
                    this.refreshReceipts();
                    if (typeof showToast === 'function') showToast('🚫 تم رفض الإشعار وإرسال إشعار رقيق للعميل برصيده المحدّث.', 'warning');
                } else if (typeof showToast === 'function') {
                    showToast('⚠️ ' + (res.error || 'تعذر رفض الإشعار'), 'error');
                }
            })
            .catch(() => { closeDlg(); });
        };
        dlg.querySelector('#inb-dismiss-confirm').onclick = () => {
            const btn = dlg.querySelector('#inb-dismiss-confirm');
            btn.disabled = true; btn.textContent = '⏳ جاري الحذف...';
            const tId = this.getActiveTenantId();
            fetch('api/inbound_receipts.php?action=dismiss&tenant_id=' + encodeURIComponent(tId), {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id, tenant_id: tId })
            })
            .then(res => res.json())
            .then(res => {
                closeDlg();
                if (res.success) {
                    this.pruneOrphanedInboundVouchers(null, res.deleted_voucher_no || '', id);
                    this._lastRenderedSig = '';
                    this.refreshReceipts();
                    if (typeof showToast === 'function') showToast('🗑️ تم حذف وتجاهل الإشعار بنجاح', 'info');
                }
            }).catch(() => closeDlg());
        };
    },

    openDirectUploadModal: function() {
        const modal = document.getElementById('inbound-manual-upload-modal');
        if (modal) modal.style.display = 'flex';
    },

    closeManualUploadModal: function() {
        const modal = document.getElementById('inbound-manual-upload-modal');
        if (modal) modal.style.display = 'none';
    },

    handleManualUploadSubmit: async function(e) {
        e.preventDefault();
        const fileInput = document.getElementById('manualReceiptFile');
        const amtVal = document.getElementById('manualAmount').value.trim();
        const tnoVal = document.getElementById('manualTransferNo').value.trim();
        const hasFile = fileInput && fileInput.files && fileInput.files[0];

        if (!hasFile && (!amtVal || !tnoVal)) {
            alert('يرجى إما اختيار صورة الإشعار لفحصها بالذكاء الاصطناعي أو إدخال المبلغ ورقم العملية.');
            return;
        }

        const btn = document.getElementById('btnSubmitManualUpload');
        btn.disabled = true;
        btn.innerHTML = 'جاري الفحص والتنزيل في الحسابات... ⏳';

        const tId = this.getActiveTenantId();
        const formData = new FormData();
        formData.append('action', 'upload');
        formData.append('tenant_id', tId);
        formData.append('customer_name', document.getElementById('manualCustName').value.trim());
        formData.append('amount', amtVal);
        formData.append('transfer_no', tnoVal);
        formData.append('customer_phone', document.getElementById('manualCustPhone').value.trim());

        if (hasFile) {
            formData.append('receipt_file', fileInput.files[0]);
        }

        try {
            const res = await fetch('api/inbound_receipts.php?action=upload', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            if (data.success) {
                if (data.posting && data.posting.voucher_no) {
                    this.syncPostedReceiptToLocalErp(data.receipt || data, data.posting);
                }
                this.closeManualUploadModal();
                this.refreshReceipts();
                this.playNotificationChime();
                if (typeof showToast === 'function') {
                    const msg = data.voucher_no
                        ? `✅ تم فحص الإشعار وتنزيله في الحسابات بنجاح بالسند رقم (${data.voucher_no})!`
                        : '✅ تم حفظ الإشعار بنجاح ونزل في صندوق العمليات!';
                    showToast(msg, 'success');
                }
                // Also populate into current voucher screen immediately
                if (data.id) {
                    setTimeout(() => this.inspectInVoucher(data.id), 300);
                }
            } else {
                alert('خطأ: ' + (data.error || 'فشل الحفظ'));
            }
        } catch(err) {
            alert('حدث خطأ في الاتصال: ' + err.message);
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'فحص وتنزيل في الحسابات 🚀';
        }
    },

    // Zero-Demo Constitution: simulation disabled to guarantee 100% pure live tenant data
    simulateIncomingReceipt: async function() {
        if (window.showToast) window.showToast('🛡️ محاكاة الإشعارات التجريبية معطّلة دستورياً لضمان صفرية ونقاء بيانات المنشأة.', 'info');
        return false;
    }
};

// Global Helper to toggle drawer
window.toggleInboundReceiptsDrawer = function() {
    window.InboundBankakManager.toggleDrawer();
};

function escapeHtml(text) {
    if (!text) return '';
    return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

// Auto-initialize when document is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => window.InboundBankakManager.init());
} else {
    window.InboundBankakManager.init();
}